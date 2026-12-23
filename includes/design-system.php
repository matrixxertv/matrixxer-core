<?php
/**
 * Matrixxer Core: Design-System (Funktionen mxds_). Feste Gestaltung statt nachträglicher Berechnung per Skript.
 *
 * Es gilt DESIGN-VORGABE.md. Die Themenfarbe (BaseCamp leuchtendes Blau, Mentor Portal leuchtendes Lila) steckt in den Variablen
 * --mxd-w (Farbe der Welt) und --mxd-bg (tiefes Dunkel). Etappe 1 (seit 1.571.0 vorbereitet): Logbuch-Fenster und Ernährung/Supplemente.
 * Die Regeln stehen im Kopf der Seite (wp_head), damit schon das erste Zeichnen dunkel ist und nichts mehr aufblitzt.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function mxds_css() {
	return <<<'CSS'

:root{--mxd-w:76,195,255;--mxd-bg:14,18,32;--mxd-t:#fff;--mxd-t2:#d6e8fb}
body.mxum-mp,body:has(.mxa.mxn[data-v="m"]){--mxd-w:179,136,255;--mxd-bg:15,10,34;--mxd-t2:#e6dcff}
/* Etappe 1: Logbuch-Fenster (mxln-sh) und Ernaehrung/Supplemente (mxes) fest als dunkles Glas, schon beim ersten Zeichnen */
html body .mxln-sh .mxln-karte,html body .mxln-sh .mxln-karte.mxln-ci{background:rgb(var(--mxd-bg))!important;border:1.5px solid rgb(var(--mxd-w))!important;box-shadow:0 0 0 1px rgba(var(--mxd-w),.28),0 0 16px rgba(var(--mxd-w),.45),inset 0 1px 0 rgba(255,255,255,.25)!important;color:var(--mxd-t)!important}
html body .mxln-sh .mxln-karte.mxln-ci>.mxln-kt{background:linear-gradient(135deg,rgba(var(--mxd-w),.5),rgba(var(--mxd-w),.18))!important;color:#fff!important}
html body .mxln-sh .mxln-kt,html body .mxln-sh .mxln-kt span,html body .mxln-sh .mxln-karte :is(p,h2,h3,h4,label,li,summary){color:var(--mxd-t)!important}
html body .mxln-sh .mxln-kt small{color:rgb(var(--mxd-w))!important}
html body .mxln-sh :is(.mxln-opt,.mxln-gk,.mxln-chip){background:rgba(255,255,255,.06)!important;border:1px solid rgba(var(--mxd-w),.55)!important;color:#fff!important}
html body .mxln-sh :is(.mxln-opt,.mxln-gk,.mxln-chip).on{background:rgba(var(--mxd-w),.32)!important;border-color:rgb(var(--mxd-w))!important;box-shadow:0 0 10px rgba(var(--mxd-w),.5)!important}
html body .mxln-sh .mxln-gk em{background:rgb(var(--mxd-w))!important;color:#04202f!important}
html body .mxln-sh .mxln-gc{background:rgba(255,255,255,.05)!important}
html body .mxln-sh .mxln-dn b{color:#fff!important}
html body .mxln-sh :is(.mxln-dnb,button.mxln-dnb){background:rgb(var(--mxd-bg))!important;border:1px solid rgba(var(--mxd-w),.7)!important;color:#fff!important}
html body .mxes{color:var(--mxd-t)}
html body .mxes-top{background:linear-gradient(135deg,rgba(var(--mxd-w),.32),rgba(var(--mxd-bg),.96))!important;border:1px solid rgba(var(--mxd-w),.6);box-shadow:0 0 12px rgba(var(--mxd-w),.35)!important}
html body .mxes-tabs{background:rgba(255,255,255,.06)!important;border:1px solid rgba(var(--mxd-w),.35)}
html body .mxes-tabs button{color:#fff!important}
html body .mxes-tabs button.on{background:rgba(var(--mxd-w),.3)!important;color:#fff!important;box-shadow:0 0 10px rgba(var(--mxd-w),.5)!important}
html body :is(.mxes-c,.mxes-ak){background:rgb(var(--mxd-bg))!important;border-color:rgba(var(--mxd-w),.55)!important;box-shadow:inset 0 1px 0 rgba(255,255,255,.12)!important;color:var(--mxd-t)!important}
html body .mxes-ak>summary b,html body .mxes-ak>summary .tx b{color:#fff!important}
html body .mxes-az{color:var(--mxd-t2)!important}
html body .mxes-ak>summary::after,html body .mxes-ch::after{color:rgb(var(--mxd-w))!important}
html body :is(.mxes-ak>summary .ic,.mxes-ch .ic){background:rgba(var(--mxd-w),.2)!important}
html body .mxes-bz span{background:rgba(255,255,255,.06)!important}
html body .mxes-bz b,html body .mxes-bt1,html body .mxes-bf span{color:#fff!important}
html body .mxes-bz small{color:var(--mxd-t2)!important}
html body .mxes-bm,html body .mxes-st2{color:rgb(var(--mxd-w))!important}
html body .mxes :is(input,select,textarea){background:rgba(255,255,255,.07)!important;border:1px solid rgba(var(--mxd-w),.55)!important;color:#fff!important}
html body .mxes :is(input,textarea)::placeholder{color:#a9c4de!important}

/* Etappe 1b: Rest des Ernaehrungs-Fensters (Schliessen-Knopf, Datum, Mein-Fortschritt-Zeile, Reiter) und die Unterseite Ernaehrung */
html body :is(.mxln,.mxln-sh) :is(.mxln-gh,.mxln-zur,.mxln-sg,.mxln-lnk,.mxln-x,.mxln-ekx){background:rgba(var(--mxd-w),.14)!important;border:1px solid rgba(var(--mxd-w),.75)!important;color:#fff!important;box-shadow:0 0 10px rgba(var(--mxd-w),.35)!important}
html body :is(.mxln,.mxln-sh) .mxln-di{background:rgba(255,255,255,.07)!important;border:1px solid rgba(var(--mxd-w),.7)!important;color:#fff!important;color-scheme:dark;box-shadow:0 0 8px rgba(var(--mxd-w),.3)!important}
html body :is(.mxln,.mxln-sh) :is(.mxln-dnb,a.mxln-dnb,button.mxln-dnb){background:rgb(var(--mxd-bg))!important;border:1px solid rgba(var(--mxd-w),.7)!important;color:#fff!important}
html body :is(.mxln,.mxln-sh) .mxln-dn b{color:#fff!important}
html body .mxfn-ek,html body .mxfn-ek:hover,html body .mxfn-ek:focus{background:linear-gradient(135deg,rgba(var(--mxd-w),.22),rgba(var(--mxd-bg),.96))!important;border:1px solid rgba(var(--mxd-w),.7)!important;box-shadow:0 0 12px rgba(var(--mxd-w),.35)!important;color:#fff!important}
html body .mxfn-ek :is(.tx b,.kz,.ch,.kz em){color:#fff!important}
html body .mxfn-ek .tx small{color:var(--mxd-t2)!important}
html body .mxes .mxes-tabs.mxes-tabs button,html body .mxes .mxes-tabs.mxes-tabs button span{color:#fff!important;background:transparent!important}
html body .mxes .mxes-tabs.mxes-tabs button.on{background:rgba(var(--mxd-w),.3)!important;box-shadow:0 0 10px rgba(var(--mxd-w),.5)!important}
html body .mxes-ki .mxes-kib,html body .mxes :is(.mxes-b2,.mxes-bdb,.mxes-neu,.mxes-sn,.mxes-vt,.mxes-all){background:rgba(var(--mxd-w),.14)!important;border:1px solid rgba(var(--mxd-w),.7)!important;color:#fff!important}
html body .mxes .mxes-b1{background:rgba(var(--mxd-w),.55)!important;border:1px solid rgb(var(--mxd-w))!important;color:#fff!important}
html body .mxln-sub{color:var(--mxd-t)!important}
html body .mxln-sub .mxln-kopf{display:flex;flex-direction:column;align-items:flex-start;gap:6px}
html body .mxln-sub .mxln-kopf h2{color:#fff!important;font-size:22px;line-height:1.2}
html:has(.mxln-sub),html:has(.mxln-sh){background:#020203}

/* Etappe 1c: Lebensmittel-Zeilen, Plus-Knoepfe, Nährwert-Kästen, Mahlzeit-Karten (vorher Violett/Tuerkis) */
html body .mxes :is(.mxlm-r,.mxes-p,.mxes-ml){background:rgba(255,255,255,.05)!important;border:1px solid rgba(var(--mxd-w),.4)!important;box-shadow:none!important;color:#fff!important}
html body .mxes .mxlm-r :is(b,span,small,.kc){color:#fff!important}
html body .mxes .mxlm-r .kc{color:var(--mxd-t2)!important}
html body .mxes :is(.mxlm-add,.mxk-btn,.mxlm-s,.mxes-pm,.mxes-pp,.mxes-zm,.mxes-zp){background:rgba(var(--mxd-w),.22)!important;border:1px solid rgba(var(--mxd-w),.75)!important;color:#fff!important;box-shadow:0 0 8px rgba(var(--mxd-w),.35)!important}
html body .mxes :is(.mxlm-x,.mxes-mlx){background:rgba(255,255,255,.1)!important;border:1px solid rgba(var(--mxd-w),.5)!important;color:#fff!important}
html body .mxes :is(.mxes-p button,.mxes-pn,.mxes-pn b){color:#fff!important}
html body .mxes .mxlm-r :is(input,select){background:rgba(255,255,255,.07)!important;border:1px solid rgba(var(--mxd-w),.55)!important;color:#fff!important}
html body .mxes .mxlm-mn label{background:rgba(255,255,255,.06)!important;color:#fff!important}
html body .mxes .mxlm-mn p,html body .mxes .mxes-ml-t{color:rgb(var(--mxd-w))!important}
html body .mxes .mxlm-zn{background:rgba(255,255,255,.06)!important;color:var(--mxd-t2)!important}
html body .mxes details.mxlm-tag{background:rgb(var(--mxd-bg))!important;border:1px solid rgba(var(--mxd-w),.5)!important;box-shadow:none!important}
html body .mxes details.mxlm-tag>summary{background:linear-gradient(135deg,rgba(var(--mxd-w),.45),rgba(var(--mxd-w),.15))!important}
html body .mxes .mxes-mehr>summary,html body .mxes :is(.mxes-mi,.mxes-mh) b{color:#fff!important}

/* Admin: Antwort-Knoepfe (FLUX, Wochenfragen): gewaehlt = leuchtend in der Weltfarbe, damit man den Klick sieht */
html body .mxap-opt span{background:rgba(255,255,255,.07)!important;border:1px solid rgba(var(--mxd-w),.55)!important;color:#fff!important;cursor:pointer}
html body .mxap-opt input:checked+span{background:rgba(var(--mxd-w),.55)!important;border:1px solid rgb(var(--mxd-w))!important;color:#fff!important;box-shadow:0 0 14px rgba(var(--mxd-w),.7)!important}

/* Sanfte Kacheln (seit 1.571.1): Konto & Settings und Admin. Dunkler Weltraum dahinter, Kacheln in warmem Cremeweiss (aeussere Flaeche --mxw-1, Kacheln darin --mxw-2) mit dunkler Schrift, fein gerandet, kein Balken. Akzent ist das Gold vom Zurueck-Knopf (dunkle Schrift darauf), nur fuer aktive Reiter, Hauptknopf und Schalter. */
body.mxum-w{--wa:184,144,47;--mxw-g:linear-gradient(180deg,#f6dc8c,#dcb04a);--mxw-1:#f1ede4;--mxw-2:#faf8f3;--mxw-r:rgba(60,50,30,.16)}
html body.mxum-w :is(.mxse-g,.mxse-start,.mxse-k,.mxse-d,.mxse-sh,.mxse-ov,.mxse-p,.mxse-tabs,.mxse-zt,.mxse-aus,.mxap-gk,.mxap-tabs,.mxap-k,.mxap-upd,.mxap){--c:rgb(var(--wa))!important;--kc:rgb(var(--wa))!important;--p:#faf8f3!important;--bg:#faf8f3!important}
html body.mxum-w .mxse-g{border:1px solid var(--mxw-r)!important;background:var(--mxw-1)!important;box-shadow:0 4px 16px rgba(0,0,0,.22)!important}
html body.mxum-w .mxse-g>header{background:transparent!important;border-bottom:1px solid var(--mxw-r)}
html body.mxum-w .mxse-g>header b{color:#14112b!important}
html body.mxum-w .mxse-g>header small{color:#5a567a!important;opacity:1!important}
html body.mxum-w .mxse-ks .mxse-k,html body.mxum-w .mxse-w .mxse-start,html body.mxum-w .mxse-d{border:1px solid var(--mxw-r)!important;background:var(--mxw-2)!important;box-shadow:none!important}
html body.mxum-w .mxse-d>summary{background:transparent!important}
html body.mxum-w .mxse-ks .mxse-k.on,html body.mxum-w .mxse-w .mxse-aus.on{box-shadow:0 0 0 2px rgb(var(--wa))!important}
html body.mxum-w .mxse-w .mxse-aus{border:1px solid var(--mxw-r)!important;background:var(--mxw-2)!important}
html body.mxum-w .mxse-aus .mxse-ch{color:rgb(var(--wa))!important}
html body.mxum-w .mxse-w .mxse-tabs,html body.mxum-w .mxse-w .mxse-zt{background:rgba(255,255,255,.1)!important}
html body.mxum-w .mxse-w .mxse-tabs button:not(.on),html body.mxum-w .mxse-w .mxse-tabs button:not(.on):hover,html body.mxum-w .mxse-w .mxse-tabs button:not(.on):focus,html body.mxum-w .mxse-w .mxse-zt button:not(.on),html body.mxum-w .mxse-w .mxse-zt button:not(.on):hover,html body.mxum-w .mxse-w .mxse-zt button:not(.on):focus{background:var(--mxw-1)!important;color:#14112b!important;border:1px solid var(--mxw-r)!important}
html body.mxum-w .mxse-w .mxse-tabs button.on,html body.mxum-w .mxse-w .mxse-zt button.on{background:var(--mxw-g)!important;color:#2a1c00!important;border:1px solid #b8902f!important}
html body.mxum-w .mxse-sh{border:1px solid var(--mxw-r)!important;background:var(--mxw-1)!important;box-shadow:0 12px 40px rgba(0,0,0,.45)}
html body.mxum-w .mxse-shk{background:transparent!important;border-bottom:1px solid var(--mxw-r)}
html body.mxum-w .mxse-shk b{color:#14112b!important}
html body.mxum-w .mxse-shk .mxse-x,html body.mxum-w .mxse-shk .mxse-x:hover,html body.mxum-w .mxse-shk .mxse-x:focus{background:rgba(20,17,43,.08)!important;color:#14112b!important}
html body.mxum-w .mxse-ov{background:rgba(2,6,17,.82)!important}
html body.mxum-w .mxse-fl input,html body.mxum-w .mxse-fl select{background:var(--mxw-2)!important}
html body.mxum-w .mxse-p.sw input[type=checkbox]:checked{background:#dcb04a!important}
html body.mxum-w .mxap .mxk-card,html body.mxum-w .mxap-k{background:var(--mxw-2)!important;border:1px solid var(--mxw-r)!important;box-shadow:none!important}
html body.mxum-w .mxap-gk{border:1px solid var(--mxw-r)!important;background:var(--mxw-2)!important}
html body.mxum-w .mxap-gk b{color:#14112b!important}
html body.mxum-w .mxap-gk.on,html body.mxum-w .mxap-k.on{background:var(--mxw-g)!important;border-color:#b8902f!important;box-shadow:none!important}
html body.mxum-w .mxap-gk.on b,html body.mxum-w .mxap-gk.on small,html body.mxum-w .mxap-gk.on i{color:#2a1c00!important}
html body.mxum-w .mxap-tabs a{background:var(--mxw-1)!important;border:1px solid var(--mxw-r)!important;color:#14112b!important}
html body.mxum-w .mxap-tabs a.on{background:var(--mxw-g)!important;border-color:#b8902f!important;color:#2a1c00!important}
html body.mxum-w .mxap-tabs a.on .mxap-b{background:#2a1c00!important;color:#f6dc8c!important}
html body.mxum-w .mxap a.mxap-z{color:#7a5c10!important}
html body.mxum-w .mxap-btn{background:var(--mxw-g)!important;color:#2a1c00!important;border:1px solid #b8902f!important}
html body.mxum-w .mxap-btn.zw{background:var(--mxw-2)!important;border:1px solid #b8902f!important;color:#2a1c00!important}
html body.mxum-w .mxap-btn.rot{background:#b8302f!important;color:#fff!important}
html body.mxum-w .mxap-opt span{background:var(--mxw-2)!important;border:1px solid var(--mxw-r)!important;color:#14112b!important;box-shadow:none!important}
html body.mxum-w .mxap-opt input:checked+span{background:var(--mxw-g)!important;border-color:#b8902f!important;color:#2a1c00!important;box-shadow:none!important}

/* 1.571.3: goldene leuchtende Raender. Aeussere Ebene (Kachel, Fenster) mit duennem Goldrand und sanftem Schein, Kacheln darin nur feine Goldkante. */
body.mxum-w{--mxw-r:rgba(184,144,47,.38)}
html body.mxum-w :is(.mxse-g,.mxse-sh){border:1px solid #dcb04a!important;box-shadow:0 0 16px rgba(220,176,74,.5),0 0 44px rgba(220,176,74,.18)!important}
html body.mxum-w :is(.mxse-g>header,.mxse-shk){border-bottom:1px solid rgba(184,144,47,.35)!important}
html body.mxum-w .mxse-w .mxse-tabs{background:rgba(220,176,74,.08)!important;border:1px solid rgba(220,176,74,.45)}

/* 1.571.4: Flieder raus. Karten, Kurskarten, Fortschrittsbalken und Knoepfe in den aufgehenden Fenstern: Creme, Gold, neutral. */
html body.mxum-w :is(.mxse-sh,.mxse-w) *{--p:#faf8f3!important}
html body.mxum-w :is(.mxse-sh,.mxse-p,.mxse-w) :is(.mxk-card,.mxk-account .mxk-card,[style*="#f3efff" i],[style*="#f5f3fb" i],[style*="#ece8fa" i],[style*="#f0eaff" i]){background:var(--mxw-2)!important;border-color:var(--mxw-r)!important;box-shadow:none!important}
html body.mxum-w :is(.mxse-sh,.mxse-w) .mxk-bar{background:rgba(60,50,30,.12)!important}
html body.mxum-w :is(.mxse-sh,.mxse-w) .mxk-bar>*{background:var(--mxw-g)!important}
html body.mxum-w :is(.mxse-sh,.mxse-w) :is(.mxk-btn,button.mxk-btn,a.mxk-btn):not(.mxk-btn2):not(.rot):not(.mxse-db){background:var(--mxw-g)!important;color:#2a1c00!important;border:1px solid #b8902f!important;box-shadow:none!important}
html body.mxum-w :is(.mxse-sh,.mxse-w) .mxk-btn.mxk-btn2{background:var(--mxw-2)!important;color:#2a1c00!important;border:1px solid #b8902f!important}
html body.mxum-w :is(.mxse-sh,.mxse-w) :is(.mxse-c,.mxan-c){background:var(--mxw-2)!important;border:1px solid var(--mxw-r)!important}

/* 1.571.7: Hauptkachel (.mxse-g) tief glanzschwarz, die Leiste oben (Admin) und die Kacheln darin bleiben Creme. Nur Flaeche, kein Weichzeichner. */
html body.mxum-w .mxse-g{background:linear-gradient(165deg,rgba(255,255,255,.07),rgba(255,255,255,0) 32%),linear-gradient(180deg,#0b0b0f,#020203)!important}
html body.mxum-w .mxse-g>header{background:var(--mxw-1)!important}

/* 1.571.8: Kacheln in der Hauptkachel (links) haben dasselbe Creme wie die Kopfleiste (--mxw-1). Nur .mxse-g, die rechte Karte bleibt vorerst. */
html body.mxum-w .mxse-g :is(.mxse-ks .mxse-k,.mxse-start,.mxse-d,.mxse-aus){background:var(--mxw-1)!important}
html body.mxum-w .mxse-g .mxse-w .mxse-start,html body.mxum-w .mxse-g .mxse-w .mxse-aus{background:var(--mxw-1)!important}

/* 1.571.10: Linie heller (Champagner) mit weisslichem Schein; Admin-Kacheln (.mxap-gk) im Creme der Kopfleiste. */
html body.mxum-w :is(.mxse-g,.mxse-sh){border:1px solid #ecd9a6!important;box-shadow:0 0 12px rgba(252,232,176,.38),0 0 36px rgba(252,232,176,.12)!important}
html body.mxum-w :is(.mxse-g>header,.mxse-shk){border-bottom:1px solid rgba(190,160,90,.3)!important}
html body.mxum-w .mxse-g :is(.mxap-gk:not(.on),.mxap-k:not(.on)){background:var(--mxw-1)!important}

/* 1.572.0 Menue + rechte Karte: Creme/Gold/Schwarz, kein Blau/Lila mehr als Themenfarbe */
html body.mxum-an .mxum.mxum{background:linear-gradient(165deg,rgba(255,255,255,.07),rgba(255,255,255,0) 32%),linear-gradient(180deg,#0b0b0f,#020203)!important;border:1px solid #ecd9a6!important;box-shadow:0 0 8px rgba(252,232,176,.3),0 0 20px rgba(252,232,176,.08)!important}
html body.mxum-an .mxum.mxum .mxum-nm{background:linear-gradient(180deg,#f6dc8c,#dcb04a)!important;color:#2a1c00!important;box-shadow:none!important}
html body.mxum-an .mxum.mxum.mxum .mxum-i.mxum-i.mxum-i{--c:#b8902f!important;background:transparent!important;border:1px solid transparent!important;box-shadow:none!important;color:#f1ede4!important}
html body.mxum-an .mxum.mxum.mxum .mxum-i.mxum-i.mxum-i:not(.on):is(:hover,:active){background:rgba(236,217,166,.1)!important}
html body.mxum-an .mxum.mxum.mxum .mxum-i.mxum-i.mxum-i span{color:#f1ede4!important}
html body.mxum-an .mxum.mxum.mxum .mxum-i.mxum-i.mxum-i.on span{color:#2a1c00!important}
html body.mxum-an .mxum.mxum.mxum .mxum-i.mxum-i.mxum-i i{background:#f1ede4!important;border:0!important;color:#2a1c00!important}
html body.mxum-an .mxum.mxum.mxum .mxum-i.mxum-i.mxum-i.on{background:linear-gradient(180deg,#f6dc8c,#dcb04a)!important;border:1px solid #b8902f!important;box-shadow:none!important}
html body.mxum-an .mxum.mxum.mxum .mxum-i.mxum-i.mxum-i.on i{background:#f1ede4!important}
html body.mxum-an .mxum.mxum .mxum-i em{background:#2a1c00!important;color:#f6dc8c!important;border:1px solid #dcb04a!important}
html body.mxum-w .mxse-sh{background:linear-gradient(165deg,rgba(255,255,255,.07),rgba(255,255,255,0) 32%),linear-gradient(180deg,#0b0b0f,#020203)!important;color:#f1ede4!important}
html body.mxum-w .mxse-shk{background:var(--mxw-1)!important}
html body.mxum-w .mxse-sh .mxse-shb{background:transparent!important;color:#f1ede4}
html body.mxum-w .mxse-sh .mxse-shb :is(.mxk-card,.mxse-c,.mxan-c,.mxap-upd,.mxap-k:not(.on)){background:var(--mxw-1)!important;color:#14112b}
/* 1.572.6 Menue als Sternbild: goldene Zeichen ohne Kreise, aktiv = heller + Stern-Punkt */
html body.mxum-an .mxum.mxum.mxum .mxum-i.mxum-i.mxum-i{min-height:62px!important;padding:4px 2px 13px!important}
html body.mxum-an .mxum.mxum.mxum .mxum-i.mxum-i.mxum-i i{width:36px!important;height:36px!important;font-size:22px!important;background:transparent!important;border:0!important;color:#dcb04a!important;filter:grayscale(1) sepia(1) saturate(2.6) brightness(1.08)}
html body.mxum-an .mxum.mxum.mxum .mxum-i.mxum-i.mxum-i i svg{width:22px!important;height:22px!important}
html body.mxum-an .mxum.mxum.mxum .mxum-i.mxum-i.mxum-i i svg path{fill:#dcb04a!important}
html body.mxum-an .mxum.mxum.mxum .mxum-i.mxum-i.mxum-i span{color:rgba(241,237,228,.8)!important;font-size:12px!important;font-weight:600!important}
html body.mxum-an .mxum.mxum.mxum .mxum-i.mxum-i.mxum-i.on{background:transparent!important;border:1px solid transparent!important;box-shadow:none!important}
html body.mxum-an .mxum.mxum.mxum .mxum-i.mxum-i.mxum-i.on i{background:transparent!important;filter:grayscale(1) sepia(1) saturate(3) brightness(1.4) drop-shadow(0 0 6px rgba(246,220,140,.75))}
html body.mxum-an .mxum.mxum.mxum .mxum-i.mxum-i.mxum-i.on span{color:#fff!important}
html body.mxum-an .mxum.mxum.mxum .mxum-i.mxum-i.mxum-i.on::after{content:"";position:absolute;left:50%;bottom:4px;width:5px;height:5px;margin-left:-2.5px;border-radius:50%;background:#f6dc8c;box-shadow:0 0 8px 1px rgba(246,220,140,.9)}
/* 1.584.4 Menue liegt ueber der nach oben gezogenen Mentor-Portal-Startseite (Handy) und Gespraechszeit dort als eigener Bereich ganz unten */
html body .mxum.mxum{z-index:60}
@media(max-width:700px){html body .mxpm{display:flex!important;flex-direction:column}html body .mxpm>.mxp-budw{order:9;margin:22px 0 0}html body .mxpm>.mxp-budw .mxp-bud{margin:0}}
/* 1.572.7 Desktop: Beschriftung als goldenes Schild im unteren Rand (wie BaseCamp oben) */
@media(min-width:701px){
html body.mxum-an .mxum.mxum{margin-bottom:26px!important}
html body.mxum-an .mxum.mxum.mxum .mxum-i.mxum-i.mxum-i{min-height:56px!important;padding:4px 2px 4px!important}
html body.mxum-an .mxum.mxum.mxum .mxum-i.mxum-i.mxum-i span,html body.mxum-an .mxum.mxum.mxum .mxum-i.mxum-i.mxum-i.on span{position:absolute!important;left:50%;bottom:-19px;transform:translateX(-50%);width:auto!important;max-width:none!important;white-space:nowrap;padding:0 12px 1px;border-radius:999px;background:linear-gradient(180deg,#f6dc8c,#dcb04a)!important;color:#2a1c00!important;font-size:12px!important;font-weight:800!important;line-height:19px;box-shadow:0 1px 4px rgba(0,0,0,.3);z-index:1}
html body.mxum-an .mxum.mxum.mxum .mxum-i.mxum-i.mxum-i.on span{box-shadow:0 0 10px 1px rgba(246,220,140,.85),0 1px 4px rgba(0,0,0,.3)}
html body.mxum-an .mxum.mxum.mxum .mxum-i.mxum-i.mxum-i.on::after{content:none!important}
}
/* 1.572.8 Menue-Symbole groesser */
html body.mxum-an .mxum.mxum.mxum .mxum-i.mxum-i.mxum-i i{width:40px!important;height:40px!important;font-size:27px!important}
html body.mxum-an .mxum.mxum.mxum .mxum-i.mxum-i.mxum-i i svg{width:27px!important;height:27px!important}
@media(min-width:701px){
html body.mxum-an .mxum.mxum.mxum .mxum-i.mxum-i.mxum-i{min-height:70px!important}
html body.mxum-an .mxum.mxum.mxum .mxum-i.mxum-i.mxum-i i{width:50px!important;height:50px!important;font-size:34px!important}
html body.mxum-an .mxum.mxum.mxum .mxum-i.mxum-i.mxum-i i svg{width:34px!important;height:34px!important}
}
/* 1.572.9 Zurueck im Schild, Handy: hellere Schrift, Zeilen enger mit duenner Goldlinie */
html body.mxum-zok .mxco-zt-wrap,html body.mxum-zok .mxco-zt{display:none!important}
html body.mxum-an .mxum.mxum .mxum-nm[data-z]{cursor:pointer;display:inline-flex;align-items:center;gap:4px;-webkit-tap-highlight-color:transparent}
html body.mxum-an .mxum.mxum .mxum-nm .mxum-za{font-size:20px;line-height:14px;font-weight:800;margin-top:-2px}
html body.mxum-an .mxum.mxum .mxum-nm[data-z]:hover{filter:brightness(1.1)}
@media(max-width:700px){
html body.mxum-an .mxum.mxum{gap:0 5px!important;padding-bottom:3px!important}
html body.mxum-an .mxum.mxum:after{content:"";position:absolute;left:14px;right:14px;top:calc(50% + 4px);height:1px;background:linear-gradient(90deg,transparent,rgba(236,217,166,.55),transparent);pointer-events:none}
html body.mxum-an .mxum.mxum.mxum .mxum-i.mxum-i.mxum-i{min-height:58px!important;padding:2px 2px 4px!important}
html body.mxum-an .mxum.mxum.mxum .mxum-i.mxum-i.mxum-i span{color:#fff!important;font-weight:700!important;font-size:12.5px!important}
html body.mxum-an .mxum.mxum .mxum-nm[data-z]{min-height:24px;padding:0 14px 1px!important;font-size:13px!important;top:-14px!important}
}
/* 1.572.10 Variante B: Leisten und Reiter wie das Menue (schwarz + Gold), Creme nur fuer Inhalte */
html body.mxum-w .mxse-g.mxse-g>header{background:transparent!important;border-bottom:1px solid rgba(236,217,166,.28)!important}
html body.mxum-w .mxse-g.mxse-g>header b{color:#f6dc8c!important}
html body.mxum-w .mxse-g.mxse-g>header small{color:rgba(241,237,228,.78)!important}
html body.mxum-w .mxse-sh .mxse-shk.mxse-shk{background:transparent!important;border-bottom:1px solid rgba(236,217,166,.28)!important}
html body.mxum-w .mxse-sh .mxse-shk.mxse-shk b{color:#f6dc8c!important}
html body.mxum-w .mxse-sh .mxse-shk .mxse-x.mxse-x{background:rgba(241,237,228,.12)!important;color:#f1ede4!important}
html body.mxum-w .mxse-w.mxse-w .mxse-tabs.mxse-tabs,html body.mxum-w .mxse-w.mxse-w .mxse-zt.mxse-zt{background:transparent!important;border:0!important;box-shadow:none!important}
html body.mxum-w .mxse-w.mxse-w .mxse-tabs.mxse-tabs button:not(.on),html body.mxum-w .mxse-w.mxse-w .mxse-zt.mxse-zt button:not(.on){background:transparent!important;border:1px solid transparent!important;color:#f1ede4!important;box-shadow:none!important}
html body.mxum-w .mxse-w.mxse-w .mxse-tabs.mxse-tabs button:not(.on):hover,html body.mxum-w .mxse-w.mxse-w .mxse-zt.mxse-zt button:not(.on):hover{background:rgba(236,217,166,.1)!important}
/* 1.572.11 Reiter mit feiner Goldlinie, Kachel-Symbole einfarbig dunkelgold */
html body.mxum-w .mxse-w.mxse-w .mxse-tabs.mxse-tabs button:not(.on),html body.mxum-w .mxse-w.mxse-w .mxse-zt.mxse-zt button:not(.on){border:1px solid rgba(236,217,166,.4)!important}
html body.mxum-w .mxse-w.mxse-w .mxse-tabs.mxse-tabs button:not(.on):hover,html body.mxum-w .mxse-w.mxse-w .mxse-zt.mxse-zt button:not(.on):hover{border-color:rgba(236,217,166,.7)!important}
html body.mxum-w :is(.mxse-k .i,.mxse-d>summary .i,.mxse-start .i,.mxap-gk>i){filter:grayscale(1) sepia(1) saturate(2.4) brightness(.62) contrast(1.1)}
/* 1.572.12 Weg 1: Kacheln links dunkel (glanzschwarz, zarte Goldkante, Weiss + Goldsymbole); Creme nur fuer Inhalt */
html body.mxum-w .mxse-g.mxse-g :is(.mxse-ks .mxse-k,.mxap-gk:not(.on),.mxap-k:not(.on)){background:linear-gradient(165deg,rgba(255,255,255,.08),rgba(255,255,255,0) 40%),linear-gradient(180deg,#15161c,#08090c)!important;border:1px solid rgba(236,217,166,.3)!important;box-shadow:none!important;color:#fff!important}
html body.mxum-w .mxse-g.mxse-g :is(.mxse-ks .mxse-k,.mxap-gk:not(.on),.mxap-k:not(.on)):hover{border-color:rgba(236,217,166,.65)!important}
html body.mxum-w .mxse-g.mxse-g :is(.mxse-ks .mxse-k,.mxap-gk:not(.on),.mxap-k:not(.on)) :is(b,strong){color:#fff!important}
html body.mxum-w .mxse-g.mxse-g :is(.mxse-ks .mxse-k,.mxap-gk:not(.on),.mxap-k:not(.on)) small{color:rgba(241,237,228,.78)!important}
html body.mxum-w .mxse-g.mxse-g :is(.mxse-k .i,.mxap-gk>i){filter:grayscale(1) sepia(1) saturate(2.6) brightness(1.08)}
/* 1.572.13 Weg 2 rechts: Inhaltsflaechen in ruhigem Sandton statt hellem Creme */
html body.mxum-w .mxse-sh.mxse-sh .mxse-shb.mxse-shb :is(.mxk-card,.mxse-c,.mxan-c,.mxap-upd,.mxap-k:not(.on)){background:#e2dac6!important;border:1px solid rgba(184,144,47,.35)!important;box-shadow:none!important}
/* 1.573.0 Konto lesbar (BaseCamp + Mentor Portal): dunkle Schrift auf hellen Flaechen, schwarze Hauptkachel */
html body .mxse-g.mxse-g{background:linear-gradient(165deg,rgba(255,255,255,.07),rgba(255,255,255,0) 32%),linear-gradient(180deg,#0b0b0f,#020203)!important;border:1px solid #ecd9a6!important;box-shadow:0 0 8px rgba(252,232,176,.3),0 0 20px rgba(252,232,176,.08)!important}
html body .mxse-g.mxse-g>header,html body .mxse-g.mxse-g>header *{background:transparent!important}
html body .mxse-g.mxse-g>header b{color:#f6dc8c!important}
html body .mxse-g.mxse-g>header small{color:rgba(241,237,228,.85)!important;opacity:1!important}
html body .mxse-sh.mxse-sh{background:linear-gradient(165deg,rgba(255,255,255,.07),rgba(255,255,255,0) 32%),linear-gradient(180deg,#0b0b0f,#020203)!important;border:1px solid #ecd9a6!important}
html body .mxse-sh.mxse-sh .mxse-shk,html body .mxse-sh.mxse-sh .mxse-shk *{background:transparent!important}
html body .mxse-sh.mxse-sh .mxse-shk{color:#f6dc8c!important}
html body .mxse-sh.mxse-sh .mxse-shb{background:transparent!important;color:#f1ede4!important}
html body .mxse-sh.mxse-sh .mxse-shb :is(.mxse-d,.mxk-card,.mxse-c,.mxan-c,.mxap-upd,.mxap-k:not(.on)){background:#e2dac6!important;border:1px solid rgba(184,144,47,.35)!important;color:#1a1530!important}
html body .mxse-sh.mxse-sh .mxse-shb :is(.mxse-d,.mxk-card,.mxse-c,.mxan-c,.mxap-upd,.mxap-k:not(.on)) :is(summary,b,strong,h1,h2,h3,h4,h5,p,span,small,li,div,label,em,td,th,a:not(.mxk-btn)){color:#1a1530!important;opacity:1!important;text-shadow:none!important}
html body .mxse-sh.mxse-sh .mxse-shb :is(.mxse-d,.mxk-card,.mxse-c,.mxan-c) :is(.mxk-btn,button.mxk-btn,a.mxk-btn){color:#2a1c00!important}
html body .mxse-sh.mxse-sh .mxse-shb>:is(p,h3,h4,h5,label,div:not([class])){color:#f1ede4}
/* 1.573.0 Mein Tag (Fenster) */
html body .mxci-ovs.mxci-ovs{background:linear-gradient(165deg,rgba(255,255,255,.07),rgba(255,255,255,0) 32%),linear-gradient(180deg,#0b0b0f,#020203)!important;border:1px solid #ecd9a6!important;box-shadow:0 0 8px rgba(252,232,176,.3),0 0 24px rgba(252,232,176,.1)!important}
html body .mxci-ovs.mxci-ovs .mxci-ovk{background:transparent!important;border-bottom:1px solid rgba(236,217,166,.35)!important;color:#f6dc8c!important}
html body .mxci-ovs.mxci-ovs .mxci-ovk *{color:#f6dc8c!important}
html body .mxci-ov.mxci-ov .mxci-ovx{background:transparent!important;border:1px solid rgba(236,217,166,.5)!important;color:#f1ede4!important}
html body .mxci-ovs.mxci-ovs .mxci-ovf{background:transparent!important;border:0!important;box-shadow:none!important}
body.mxum-s,body.mxum-s #page,body.mxum-s .site,body.mxum-s main{background:transparent!important}
body.mxum-s .mxdd{background:transparent!important;border:0!important;box-shadow:none!important;color:#f1ede4}
body.mxum-s .mxdd-top,body.mxum-s .mxdd-top b{color:#f6dc8c!important}
body.mxum-s .mxdd-n{color:#f1ede4!important}
body.mxum-s .mxdd-bar{background:rgba(241,237,228,.2)!important}
body.mxum-s .mxdd-bar>*{background:linear-gradient(180deg,#f6dc8c,#dcb04a)!important}
body.mxum-s .mxdd-tabs button{background:transparent!important;color:#f1ede4!important;border:1px solid rgba(236,217,166,.4)!important;box-shadow:none!important}
body.mxum-s .mxdd-tabs button.on{background:linear-gradient(180deg,#f6dc8c,#dcb04a)!important;color:#2a1c00!important;border-color:#b8902f!important}
body.mxum-s .mxdd-g h5{color:#f6dc8c!important}
body.mxum-s .mxdd-k,body.mxum-s .mxdd-zl{background:#e2dac6!important;border:1px solid rgba(184,144,47,.35)!important;box-shadow:none!important}
body.mxum-s :is(.mxdd-k,.mxdd-zl) :is(b,span,small,em,i){color:#1a1530!important;opacity:1!important}
body.mxum-s .mxsn-t{background:linear-gradient(180deg,#15161c,#08090c)!important;border:1px solid rgba(236,217,166,.3)!important;color:#fff!important;box-shadow:none!important}
body.mxum-s .mxsn-t *{color:#fff!important}
body.mxum-s .mxsn-t.on,body.mxum-s .mxsn-t.on *{background:linear-gradient(180deg,#f6dc8c,#dcb04a)!important;color:#2a1c00!important}
body.mxum-s .mxsn-pk{background:transparent!important;color:#f6dc8c!important;border-bottom:1px solid rgba(236,217,166,.35)!important}
body.mxum-s .mxsn-pk *{color:#f6dc8c!important}
body.mxum-s .mxsn-p{background:linear-gradient(180deg,#0b0b0f,#020203)!important;border:1px solid #ecd9a6!important}
/* 1.573.1 Mischung aus Sandgold und hellem Gold */
body.mxum-w{--wa:184,144,47;--mxw-g:linear-gradient(180deg,#ebd38f,#d1ab56);--mxw-1:#f1ede4;--mxw-2:#faf8f3;--mxw-r:rgba(60,50,30,.16)}
html body.mxum-w .mxse-w .mxse-tabs button.on,html body.mxum-w .mxse-w .mxse-zt button.on{background:var(--mxw-g)!important;color:#2a1c00!important;border:1px solid #af8e3f!important}
html body.mxum-w .mxse-p.sw input[type=checkbox]:checked{background:#d1ab56!important}
html body.mxum-w .mxap-gk.on,html body.mxum-w .mxap-k.on{background:var(--mxw-g)!important;border-color:#af8e3f!important;box-shadow:none!important}
html body.mxum-w .mxap-tabs a.on{background:var(--mxw-g)!important;border-color:#af8e3f!important;color:#2a1c00!important}
html body.mxum-w .mxap-tabs a.on .mxap-b{background:#2a1c00!important;color:#ebd38f!important}
html body.mxum-w .mxap-btn{background:var(--mxw-g)!important;color:#2a1c00!important;border:1px solid #af8e3f!important}
html body.mxum-w .mxap-btn.zw{background:var(--mxw-2)!important;border:1px solid #af8e3f!important;color:#2a1c00!important}
html body.mxum-w .mxap-opt input:checked+span{background:var(--mxw-g)!important;border-color:#af8e3f!important;color:#2a1c00!important;box-shadow:none!important}
html body.mxum-w :is(.mxse-g,.mxse-sh){border:1px solid #d1ab56!important;box-shadow:0 0 16px rgba(220,176,74,.5),0 0 44px rgba(220,176,74,.18)!important}
html body.mxum-w :is(.mxse-sh,.mxse-w) :is(.mxk-btn,button.mxk-btn,a.mxk-btn):not(.mxk-btn2):not(.rot):not(.mxse-db){background:var(--mxw-g)!important;color:#2a1c00!important;border:1px solid #af8e3f!important;box-shadow:none!important}
html body.mxum-w :is(.mxse-sh,.mxse-w) .mxk-btn.mxk-btn2{background:var(--mxw-2)!important;color:#2a1c00!important;border:1px solid #af8e3f!important}
html body.mxum-w :is(.mxse-g,.mxse-sh){border:1px solid #dec892!important;box-shadow:0 0 12px rgba(222,200,146,.38),0 0 36px rgba(222,200,146,.12)!important}
html body.mxum-an .mxum.mxum{background:linear-gradient(165deg,rgba(255,255,255,.07),rgba(255,255,255,0) 32%),linear-gradient(180deg,#0b0b0f,#020203)!important;border:1px solid #dec892!important;box-shadow:0 0 8px rgba(222,200,146,.3),0 0 20px rgba(222,200,146,.08)!important}
html body.mxum-an .mxum.mxum .mxum-nm{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#2a1c00!important;box-shadow:none!important}
html body.mxum-an .mxum.mxum.mxum .mxum-i.mxum-i.mxum-i{--c:#af8e3f!important;background:transparent!important;border:1px solid transparent!important;box-shadow:none!important;color:#f1ede4!important}
html body.mxum-an .mxum.mxum.mxum .mxum-i.mxum-i.mxum-i:not(.on):is(:hover,:active){background:rgba(222,200,146,.1)!important}
html body.mxum-an .mxum.mxum.mxum .mxum-i.mxum-i.mxum-i.on{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;border:1px solid #af8e3f!important;box-shadow:none!important}
html body.mxum-an .mxum.mxum .mxum-i em{background:#2a1c00!important;color:#ebd38f!important;border:1px solid #d1ab56!important}
html body.mxum-an .mxum.mxum.mxum .mxum-i.mxum-i.mxum-i i{width:36px!important;height:36px!important;font-size:22px!important;background:transparent!important;border:0!important;color:#d1ab56!important;filter:grayscale(1) sepia(1) saturate(2.6) brightness(1.08)}
html body.mxum-an .mxum.mxum.mxum .mxum-i.mxum-i.mxum-i i svg path{fill:#d1ab56!important}
html body.mxum-an .mxum.mxum.mxum .mxum-i.mxum-i.mxum-i.on::after{content:"";position:absolute;left:50%;bottom:4px;width:5px;height:5px;margin-left:-2.5px;border-radius:50%;background:#ebd38f;box-shadow:0 0 8px 1px rgba(246,220,140,.9)}
html body.mxum-an .mxum.mxum.mxum .mxum-i.mxum-i.mxum-i span,html body.mxum-an .mxum.mxum.mxum .mxum-i.mxum-i.mxum-i.on span{position:absolute!important;left:50%;bottom:-19px;transform:translateX(-50%);width:auto!important;max-width:none!important;white-space:nowrap;padding:0 12px 1px;border-radius:999px;background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#2a1c00!important;font-size:12px!important;font-weight:800!important;line-height:19px;box-shadow:0 1px 4px rgba(0,0,0,.3);z-index:1}
html body.mxum-an .mxum.mxum:after{content:"";position:absolute;left:14px;right:14px;top:calc(50% + 4px);height:1px;background:linear-gradient(90deg,transparent,rgba(222,200,146,.55),transparent);pointer-events:none}
html body.mxum-w .mxse-g.mxse-g>header{background:transparent!important;border-bottom:1px solid rgba(222,200,146,.28)!important}
html body.mxum-w .mxse-g.mxse-g>header b{color:#ebd38f!important}
html body.mxum-w .mxse-sh .mxse-shk.mxse-shk{background:transparent!important;border-bottom:1px solid rgba(222,200,146,.28)!important}
html body.mxum-w .mxse-sh .mxse-shk.mxse-shk b{color:#ebd38f!important}
html body.mxum-w .mxse-w.mxse-w .mxse-tabs.mxse-tabs button:not(.on):hover,html body.mxum-w .mxse-w.mxse-w .mxse-zt.mxse-zt button:not(.on):hover{background:rgba(222,200,146,.1)!important}
html body.mxum-w .mxse-w.mxse-w .mxse-tabs.mxse-tabs button:not(.on),html body.mxum-w .mxse-w.mxse-w .mxse-zt.mxse-zt button:not(.on){border:1px solid rgba(222,200,146,.4)!important}
html body.mxum-w .mxse-w.mxse-w .mxse-tabs.mxse-tabs button:not(.on):hover,html body.mxum-w .mxse-w.mxse-w .mxse-zt.mxse-zt button:not(.on):hover{border-color:rgba(222,200,146,.7)!important}
html body.mxum-w .mxse-g.mxse-g :is(.mxse-ks .mxse-k,.mxap-gk:not(.on),.mxap-k:not(.on)){background:linear-gradient(165deg,rgba(255,255,255,.08),rgba(255,255,255,0) 40%),linear-gradient(180deg,#15161c,#08090c)!important;border:1px solid rgba(222,200,146,.3)!important;box-shadow:none!important;color:#fff!important}
html body.mxum-w .mxse-g.mxse-g :is(.mxse-ks .mxse-k,.mxap-gk:not(.on),.mxap-k:not(.on)):hover{border-color:rgba(222,200,146,.65)!important}
html body .mxse-g.mxse-g{background:linear-gradient(165deg,rgba(255,255,255,.07),rgba(255,255,255,0) 32%),linear-gradient(180deg,#0b0b0f,#020203)!important;border:1px solid #dec892!important;box-shadow:0 0 8px rgba(222,200,146,.3),0 0 20px rgba(222,200,146,.08)!important}
html body .mxse-g.mxse-g>header b{color:#ebd38f!important}
html body .mxse-sh.mxse-sh{background:linear-gradient(165deg,rgba(255,255,255,.07),rgba(255,255,255,0) 32%),linear-gradient(180deg,#0b0b0f,#020203)!important;border:1px solid #dec892!important}
html body .mxse-sh.mxse-sh .mxse-shk{color:#ebd38f!important}
body.mxum-s .mxdd-top,body.mxum-s .mxdd-top b{color:#ebd38f!important}
body.mxum-s .mxdd-bar>*{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important}
body.mxum-s .mxdd-tabs button{background:transparent!important;color:#f1ede4!important;border:1px solid rgba(222,200,146,.4)!important;box-shadow:none!important}
body.mxum-s .mxdd-tabs button.on{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#2a1c00!important;border-color:#af8e3f!important}
body.mxum-s .mxdd-g h5{color:#ebd38f!important}
body.mxum-s .mxsn-t{background:linear-gradient(180deg,#15161c,#08090c)!important;border:1px solid rgba(222,200,146,.3)!important;color:#fff!important;box-shadow:none!important}
body.mxum-s .mxsn-t.on,body.mxum-s .mxsn-t.on *{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#2a1c00!important}
body.mxum-s .mxsn-pk{background:transparent!important;color:#ebd38f!important;border-bottom:1px solid rgba(222,200,146,.35)!important}
body.mxum-s .mxsn-pk *{color:#ebd38f!important}
body.mxum-s .mxsn-p{background:linear-gradient(180deg,#0b0b0f,#020203)!important;border:1px solid #dec892!important}
/* 1.573.3 Symbole im Mischgold: weniger gelb, mehr Sandgold */
html body.mxum-an .mxum.mxum.mxum .mxum-i.mxum-i.mxum-i i{filter:grayscale(1) sepia(1) saturate(1.45) hue-rotate(-4deg) brightness(1.3)!important}
html body.mxum-an .mxum.mxum.mxum .mxum-i.mxum-i.mxum-i.on i{filter:grayscale(1) sepia(1) saturate(1.7) hue-rotate(-4deg) brightness(1.55) drop-shadow(0 0 6px rgba(222,200,146,.7))!important}
html body.mxum-w .mxse-g.mxse-g :is(.mxse-k .i,.mxap-gk>i){filter:grayscale(1) sepia(1) saturate(1.45) hue-rotate(-4deg) brightness(1.3)!important}
html body.mxum-w .mxse-g.mxse-g :is(.mxap-gk.on>i,.mxap-k.on>i){filter:grayscale(1) sepia(1) saturate(1.6) brightness(.55)!important}
/* 1.573.4 Aktiv im Menue: keine Kachel, nur Stern-Punkt unter dem Symbol */
html body.mxum-an .mxum.mxum.mxum .mxum-i.mxum-i.mxum-i.on{background:transparent!important;border:1px solid transparent!important;box-shadow:none!important}
html body.mxum-an .mxum.mxum.mxum .mxum-i.mxum-i.mxum-i.on i{background:transparent!important}
html body.mxum-an .mxum.mxum.mxum .mxum-i.mxum-i.mxum-i.on::after{content:""!important;position:absolute;left:50%;bottom:3px;width:6px;height:6px;margin-left:-3px;border-radius:50%;background:#ebd38f;box-shadow:0 0 8px 2px rgba(235,211,143,.85)}
/* 1.573.5 Konto & Settings komplett (BaseCamp + Mentor Portal) */
html body .mxse-g.mxse-g :is(.mxse-start,.mxse-aus){background:linear-gradient(180deg,#15161c,#08090c)!important;border:1px solid rgba(222,200,146,.3)!important;color:#fff!important;box-shadow:none!important}
html body .mxse-g.mxse-g :is(.mxse-start,.mxse-aus) :is(b,strong,span,small,em,p,div){color:#fff!important;opacity:1!important}
html body .mxse-g.mxse-g :is(.mxse-start,.mxse-aus) small,html body .mxse-g.mxse-g :is(.mxse-start,.mxse-aus) p{color:rgba(241,237,228,.85)!important}
html body .mxse-g.mxse-g :is(.mxse-start,.mxse-aus) :is(.i,i){filter:grayscale(1) sepia(1) saturate(1.45) hue-rotate(-4deg) brightness(1.3)!important}
html body .mxse-g.mxse-g :is(.mxse-start,.mxse-aus):after,html body .mxse-g.mxse-g :is(.mxse-start,.mxse-aus) :is(em,u){color:#ebd38f!important;border-color:#ebd38f!important}
html body .mxse-g.mxse-g :is(.mxse-k,.mxse-start,.mxse-aus):is(:hover,:focus-visible){border-color:#dec892!important}
/* Formulare auf Sand/Creme */
html body .mxse-sh.mxse-sh .mxse-shb :is(input:not([type=checkbox]):not([type=radio]):not([type=range]),select,textarea){background:#faf8f3!important;color:#1a1530!important;border:1px solid rgba(175,142,63,.55)!important;border-radius:10px!important;box-shadow:none!important}
html body .mxse-sh.mxse-sh .mxse-shb :is(input,select,textarea):focus{outline:2px solid #dec892!important;outline-offset:1px;border-color:#af8e3f!important}
html body .mxse-sh.mxse-sh .mxse-shb :is(input,select,textarea)::placeholder{color:rgba(26,21,48,.55)!important}
html body .mxse-sh.mxse-sh .mxse-shb :is(input[type=checkbox],input[type=radio],input[type=range]){accent-color:#c2a05a}
html body .mxse-sh.mxse-sh .mxse-shb .mxse-p.sw input[type=checkbox]:checked{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important}
html body .mxse-sh.mxse-sh .mxse-shb :is(button,.mxk-btn,a.mxk-btn):not(.mxk-btn2):not(.mxse-db):not(.rot){background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#2a1c00!important;border:1px solid #af8e3f!important;box-shadow:none!important}
html body .mxse-sh.mxse-sh .mxse-shb :is(.mxk-btn2,button.mxk-btn2){background:transparent!important;color:#1a1530!important;border:1px solid rgba(175,142,63,.7)!important}
html body .mxse-sh.mxse-sh .mxse-shb :is(.mxse-d,.mxk-card,.mxse-c,.mxan-c) a:not(.mxk-btn){color:#7a5a12!important;text-decoration:underline}
html body .mxse-sh.mxse-sh .mxse-shb .mxse-d>summary:after{border-color:#af8e3f!important}
html body .mxse-sh.mxse-sh .mxse-shb :is(.mxse-d,.mxk-card,.mxse-c,.mxan-c) :is(hr,table,td,th){border-color:rgba(175,142,63,.35)!important}
html body .mxse-sh.mxse-sh .mxse-shb :is(.mxse-d,.mxk-card,.mxse-c,.mxan-c) :is(.mxk-pill,.mxk-badge,.bd){background:#faf8f3!important;color:#1a1530!important;border:1px solid rgba(175,142,63,.5)!important}
/* Meldungen bleiben lesbar */
html body .mxse-sh.mxse-sh .mxse-md{background:#fbe9e7!important;color:#8f2218!important;border-color:#e3a59c!important}
html body .mxse-sh.mxse-sh .mxse-md.ok{background:#e8f6ee!important;color:#17663a!important;border-color:#9fd3b3!important}
html body .mxse-sh.mxse-sh .mxse-md :is(b,span,p,div,a){color:inherit!important}
/* freie Texte direkt auf dem schwarzen Karten-Koerper */
html body .mxse-sh.mxse-sh .mxse-shb>:is(h3,h4,h5,p,label,small,span){color:#f1ede4!important}
/* 1.726.11 (Ausnahmen nur innerhalb von .mxap, vorher schloss ein Eltern-Element mit Inline-Hintergrund alles aus); 1.726.10: Admin (Handy): Text direkt auf dem schwarzen Körper (Überschriften, Beschriftungen, Listenzeilen) hell statt dunkelblau; Text in hellen Kacheln bleibt dunkel */
html body .mxse-sh.mxse-sh .mxse-shb .mxap :is(h1,h2,h3,h4,h5,p,label,b,strong,small,li,em,code,div:not([class]),span:not([class])):not(.mxap :is(.mxk-card,.mxap-k,.mxap-gk,.mxap-upd,.mxap-meld,.mxap-opt,.mxap-tabs,.mxap-btn,.mxap-b,.mxap-ul,.mxse-c,.mxse-d,.mxan-c,details,[style*=background]) *){color:#f1ede4!important}
html body .mxse-sh.mxse-sh .mxse-shb .mxap .mxk-small:not(.mxap :is(.mxk-card,.mxap-k,.mxap-gk,.mxap-upd,.mxap-meld,.mxap-opt,.mxap-ul,.mxse-c,.mxse-d,.mxan-c,details,[style*=background]) *){color:#d9d0b8!important}
html body .mxse-sh.mxse-sh .mxse-shb>:is(h3,h4,h5){color:#ebd38f!important}
/* 1.573.7 Mein Fortschritt / Level & Abzeichen (alle Fortschritt-Fenster) */
html body .mxfn-ov.mxfn-ov{background:rgba(2,4,12,.78)}
html body .mxfn-ov .mxfn-sh.mxfn-sh,html body .mxfn-sh.mxfn-sh{--c:#af8e3f!important;--p:#e2dac6!important;background:linear-gradient(165deg,rgba(255,255,255,.07),rgba(255,255,255,0) 32%),linear-gradient(180deg,#0b0b0f,#020203)!important;border:1px solid #dec892!important;box-shadow:0 0 10px rgba(222,200,146,.3),0 0 26px rgba(222,200,146,.1)!important}
html body .mxfn-sh.mxfn-sh .mxfn-shk{background:transparent!important;border-bottom:1px solid rgba(222,200,146,.35)!important;color:#ebd38f!important}
html body .mxfn-sh.mxfn-sh .mxfn-shk,html body .mxfn-sh.mxfn-sh .mxfn-shk *{background-color:transparent!important}
html body .mxfn-sh.mxfn-sh .mxfn-shk b{color:#ebd38f!important}
html body .mxfn-sh.mxfn-sh .mxfn-shk .mxfn-x{background:transparent!important;border:1px solid rgba(222,200,146,.5)!important;color:#f1ede4!important}
html body .mxfn-sh.mxfn-sh .mxfn-shb{background:#ece6d6!important;color:#1a1530!important;border-radius:0 0 20px 20px}
html body .mxfn-sh.mxfn-sh .mxfn-shb :is(b,span,small,p,li,td,th,h4,h5,div,em,a:not(.mxk-btn)){color:#1a1530}
html body .mxfn-sh.mxfn-sh .mxfn-shb :is(small,.mxfn-h,.mxfn-s>small,.mxfn-zy){color:#4a4560}
html body .mxfn-sh.mxfn-sh .mxfn-shb :is(.mxfn-z>div,.mxfn-ab .an,.mxfn-zk,.mxfn-d,.mxfn-ez>div,.mxfn-zb,.mxfn-zy,.mxfn-vg){background:#e2dac6!important;border:1px solid rgba(175,142,63,.35)!important;box-shadow:none!important}
html body .mxfn-sh.mxfn-sh .mxfn-shb :is(.mxfn-fort i,.mxfn-zb i,.mxfn-b i,.mxfn-br span,.mxfn-brs){background:rgba(26,21,48,.14)!important}
html body .mxfn-sh.mxfn-sh .mxfn-shb :is(.mxfn-fort u,.mxfn-zb u,.mxfn-b u,.mxfn-br span u,.mxfn-sa u){background:linear-gradient(180deg,#ebd38f,#d1ab56)!important}
html body .mxfn-sh.mxfn-sh .mxfn-shb .mxfn-s>b,html body .mxfn-sh.mxfn-sh .mxfn-shb .mxfn-s>h4{border-left-color:#af8e3f!important}
html body .mxfn-sh.mxfn-sh .mxfn-shb .mxfn-tabs{background:transparent!important;border:0!important;padding:0!important;gap:8px}
html body .mxfn-sh.mxfn-sh .mxfn-shb .mxfn-tabs button{background:transparent!important;color:#1a1530!important;border:1px solid rgba(175,142,63,.6)!important;box-shadow:none!important}
html body .mxfn-sh.mxfn-sh .mxfn-shb .mxfn-tabs button.on{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#2a1c00!important;border-color:#af8e3f!important}
html body .mxfn-sh.mxfn-sh .mxfn-shb :is(.mxfn-lv li.am){background:#e2dac6!important;box-shadow:inset 0 0 0 1.5px #af8e3f!important}
html body .mxfn-sh.mxfn-sh .mxfn-shb :is(.mxk-btn,a.mxk-btn){background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#2a1c00!important;border:1px solid #af8e3f!important}
html body .mxfn-sh.mxfn-sh .mxfn-shb :is(.mxfn-z em,.mxfn-z i,.mxfn-ab em){filter:grayscale(1) sepia(1) saturate(2) brightness(.7)}
html body .mxfn-sh.mxfn-sh .mxfn-shb .mxfn-t :is(th){background:#e2dac6!important}
/* 1.573.8 Abmelden + Schnell einrichten: dunkle Kachel gewinnt gegen aeltere Creme-Regeln */
html body.mxum-w .mxse-g.mxse-g.mxse-g.mxse-g :is(.mxse-start,.mxse-aus,.mxse-w .mxse-start,.mxse-w .mxse-aus){background:linear-gradient(180deg,#15161c,#08090c)!important;border:1px solid rgba(222,200,146,.3)!important;color:#fff!important;box-shadow:none!important}
html body.mxum-w .mxse-g.mxse-g.mxse-g.mxse-g :is(.mxse-start,.mxse-aus,.mxse-w .mxse-start,.mxse-w .mxse-aus) :is(b,strong,span,small,em,p,div,i,u,.mxse-ch){color:#fff!important;opacity:1!important}
html body.mxum-w .mxse-g.mxse-g.mxse-g.mxse-g :is(.mxse-start,.mxse-aus,.mxse-w .mxse-start,.mxse-w .mxse-aus) :is(small,p){color:rgba(241,237,228,.85)!important}
html body.mxum-w .mxse-g.mxse-g.mxse-g.mxse-g :is(.mxse-start,.mxse-aus,.mxse-w .mxse-start,.mxse-w .mxse-aus) .mxse-ch,html body.mxum-w .mxse-g.mxse-g.mxse-g.mxse-g :is(.mxse-start,.mxse-aus,.mxse-w .mxse-start,.mxse-w .mxse-aus):after{color:#ebd38f!important;border-color:#ebd38f!important}
/* 1.573.9 Kopfleiste Fortschritt wirklich schwarz, Satz-Kachel Sand */
html body .mxfn-sh.mxfn-sh .mxfn-shk.mxfn-shk{background:transparent!important;background-image:none!important;box-shadow:none!important}
html body .mxfn-sh.mxfn-sh .mxfn-shb .mxfn-satz{background:#e2dac6!important;border:1px solid rgba(175,142,63,.35)!important;border-left:4px solid #af8e3f!important;color:#1a1530!important;box-shadow:none!important}
/* 1.573.10 Fenster Zaehler, Schnell, Durchlauf: schwarz/gold statt blau */
html body :is(.mxzk-sh,.mxqe-sh,.mxdl-ovs).mxzk-sh,html body .mxzk-sh.mxzk-sh,html body .mxqe-sh.mxqe-sh,html body .mxdl-ovs.mxdl-ovs{background:linear-gradient(165deg,rgba(255,255,255,.07),rgba(255,255,255,0) 32%),linear-gradient(180deg,#0b0b0f,#020203)!important;border:1px solid #dec892!important;box-shadow:0 0 10px rgba(222,200,146,.3),0 0 26px rgba(222,200,146,.1)!important}
html body .mxqe-sh .mxqe-kp{border-bottom:1px solid rgba(222,200,146,.35)!important}
html body .mxqe-sh .mxqe-kp b{color:#ebd38f!important}
html body .mxqe-sh .mxqe-x,html body .mxqe-sh .mxqe-zb{background:transparent!important;border:1px solid rgba(222,200,146,.5)!important;color:#f1ede4!important}
html body .mxqe-sh .mxqe-bd{background:#ece6d6!important;color:#1a1530!important}
/* 1.573.11 Handy: keine Schilder (kamen durch ein Kopier-Versehen zurueck), Beschriftung weiss unter dem Symbol, mehr Platz unter dem Menue */
@media(max-width:700px){
html body.mxum-an .mxum.mxum.mxum .mxum-i.mxum-i.mxum-i span,html body.mxum-an .mxum.mxum.mxum .mxum-i.mxum-i.mxum-i.on span{position:static!important;left:auto!important;bottom:auto!important;transform:none!important;padding:0!important;border-radius:0!important;background:transparent!important;box-shadow:none!important;color:#fff!important;font-size:12.5px!important;font-weight:700!important;line-height:1.2!important}
html body.mxum-an .mxum.mxum{margin-bottom:22px!important}
}
@media(min-width:701px){html body.mxum-an .mxum.mxum{margin-bottom:34px!important}}
/* 1.573.12 Hintergrund: tiefes Schwarz mit zartem Champagner-Schimmer und Sternen, kein Blau/Violett mehr */
html:has(body.mxum-dk),html:has(body.mxum-dk) body,html:has(.mxn),html:has(.mxn) body{background-color:#020611!important}
html body.mxum-dk.mxum-dk:before,html body.mxum-dk.mxum-dk:has(.mxn):before,html body.mxum-dk.mxum-mp:before,html body.mxum-dk.mxum-bc:before,html body:has(.mxn):before{background:radial-gradient(ellipse 90% 45% at 50% -8%,rgba(222,200,146,.2),transparent 70%),radial-gradient(ellipse 110% 30% at 50% 112%,rgba(222,200,146,.09),transparent 70%),radial-gradient(1.6px 1.6px at 9% 12%,rgba(255,255,255,.75),transparent),radial-gradient(1.6px 1.6px at 27% 7%,rgba(255,255,255,.75),transparent),radial-gradient(1.6px 1.6px at 46% 15%,rgba(255,255,255,.75),transparent),radial-gradient(1.6px 1.6px at 71% 9%,rgba(255,255,255,.75),transparent),radial-gradient(1.6px 1.6px at 90% 18%,rgba(255,255,255,.75),transparent),radial-gradient(1.6px 1.6px at 14% 34%,rgba(255,255,255,.75),transparent),radial-gradient(1.6px 1.6px at 58% 28%,rgba(255,255,255,.75),transparent),radial-gradient(1.6px 1.6px at 83% 38%,rgba(255,255,255,.75),transparent),radial-gradient(1.6px 1.6px at 33% 52%,rgba(255,255,255,.75),transparent),radial-gradient(1.6px 1.6px at 94% 57%,rgba(255,255,255,.75),transparent),radial-gradient(1.6px 1.6px at 7% 66%,rgba(255,255,255,.75),transparent),radial-gradient(1.6px 1.6px at 49% 71%,rgba(255,255,255,.75),transparent),radial-gradient(1.6px 1.6px at 76% 76%,rgba(255,255,255,.75),transparent),radial-gradient(1.6px 1.6px at 21% 88%,rgba(255,255,255,.75),transparent),radial-gradient(1.6px 1.6px at 64% 92%,rgba(255,255,255,.75),transparent),radial-gradient(1.6px 1.6px at 88% 86%,rgba(255,255,255,.75),transparent)!important}
/* 1.573.13 Fortschritt-Fenster am Handy (mxfg): Kopf schwarz/gold, Inhalt Sand */
html body .mxfg .mxfg-sh.mxfg-sh{--c:#af8e3f!important;--p:#e2dac6!important;background:linear-gradient(165deg,rgba(255,255,255,.07),rgba(255,255,255,0) 32%),linear-gradient(180deg,#0b0b0f,#020203)!important;border:1px solid #dec892!important;border-bottom:0!important;box-shadow:0 0 10px rgba(222,200,146,.3),0 0 26px rgba(222,200,146,.1)!important}
html body .mxfg .mxfg-sh .mxfg-k.mxfg-k{background:transparent!important;background-image:none!important;border-bottom:1px solid rgba(222,200,146,.35)!important}
html body .mxfg .mxfg-sh .mxfg-k b{color:#ebd38f!important}
html body .mxfg .mxfg-sh .mxfg-k .mxfg-x{background:transparent!important;border:1px solid rgba(222,200,146,.5)!important;color:#f1ede4!important}
html body .mxfg .mxfg-sh .mxfg-b.mxfg-b{background:#ece6d6!important;color:#1a1530!important;border-radius:0 0 0 0}
html body .mxfg .mxfg-sh .mxfg-b :is(b,span,small,p,li,td,th,h4,h5,div,em,.mxfn-s>b){color:#1a1530}
html body .mxfg .mxfg-sh .mxfg-b :is(small,.mxfn-h,.mxfn-s>small,.mxfn-zy){color:#4a4560}
html body .mxfg .mxfg-sh .mxfg-b :is(.mxfn-z>div,.mxfn-ab .an,.mxfn-zk,.mxfn-d,.mxfn-ez>div,.mxfn-zb,.mxfn-zy,.mxfn-vg,.mxfn-satz){background:#e2dac6!important;border:1px solid rgba(175,142,63,.35)!important;box-shadow:none!important}
@media(min-width:700px){html body .mxfg .mxfg-sh.mxfg-sh{border-bottom:1px solid #dec892!important}}
/* 1.573.14 Fortschritt: ruhiger. Rahmen und Koerper tief schwarz, nur die Kacheln in Sand */
html body .mxfn-sh.mxfn-sh .mxfn-shb.mxfn-shb,html body .mxfg .mxfg-sh .mxfg-b.mxfg-b{background:transparent!important;color:#f1ede4!important}
html body .mxfn-sh.mxfn-sh .mxfn-shb :is(b,span,p,li,td,th,h4,h5,div,em,a:not(.mxk-btn)),html body .mxfg .mxfg-sh .mxfg-b :is(b,span,p,li,td,th,h4,h5,div,em,a:not(.mxk-btn)){color:#f1ede4}
html body .mxfn-sh.mxfn-sh .mxfn-shb :is(small,.mxfn-h,.mxfn-s>small),html body .mxfg .mxfg-sh .mxfg-b :is(small,.mxfn-h,.mxfn-s>small){color:rgba(241,237,228,.75)}
html body .mxfn-sh.mxfn-sh .mxfn-shb .mxfn-s>b,html body .mxfg .mxfg-sh .mxfg-b .mxfn-s>b{color:#ebd38f}
html body .mxfn-sh.mxfn-sh .mxfn-shb :is(.mxfn-z>div,.mxfn-ab .an,.mxfn-zk,.mxfn-d,.mxfn-ez>div,.mxfn-zb,.mxfn-zy,.mxfn-vg,.mxfn-satz,.mxfn-t,.mxfn-wo,.mxfn-tep),html body .mxfg .mxfg-sh .mxfg-b :is(.mxfn-z>div,.mxfn-ab .an,.mxfn-zk,.mxfn-d,.mxfn-ez>div,.mxfn-zb,.mxfn-zy,.mxfn-vg,.mxfn-satz,.mxfn-t,.mxfn-wo,.mxfn-tep){background:#e2dac6!important;border:1px solid rgba(175,142,63,.35)!important;box-shadow:none!important}
html body .mxfn-sh.mxfn-sh .mxfn-shb :is(.mxfn-z>div,.mxfn-ab .an,.mxfn-zk,.mxfn-d,.mxfn-ez>div,.mxfn-zb,.mxfn-zy,.mxfn-vg,.mxfn-satz,.mxfn-t,.mxfn-wo,.mxfn-tep) :is(b,span,p,li,td,th,h4,h5,div,em,small,i),html body .mxfg .mxfg-sh .mxfg-b :is(.mxfn-z>div,.mxfn-ab .an,.mxfn-zk,.mxfn-d,.mxfn-ez>div,.mxfn-zb,.mxfn-zy,.mxfn-vg,.mxfn-satz,.mxfn-t,.mxfn-wo,.mxfn-tep) :is(b,span,p,li,td,th,h4,h5,div,em,small,i){color:#1a1530}
html body .mxfn-sh.mxfn-sh .mxfn-shb :is(.mxfn-z>div,.mxfn-ab .an,.mxfn-zk,.mxfn-d,.mxfn-ez>div,.mxfn-zb,.mxfn-zy,.mxfn-vg,.mxfn-satz,.mxfn-t,.mxfn-wo,.mxfn-tep) small,html body .mxfg .mxfg-sh .mxfg-b :is(.mxfn-z>div,.mxfn-ab .an,.mxfn-zk,.mxfn-d,.mxfn-ez>div,.mxfn-zb,.mxfn-zy,.mxfn-vg,.mxfn-satz,.mxfn-t,.mxfn-wo,.mxfn-tep) small{color:#4a4560}
html body .mxfn-sh.mxfn-sh .mxfn-shb :is(.mxfn-fort i,.mxfn-b i,.mxfn-br span,.mxfn-brs),html body .mxfg .mxfg-sh .mxfg-b :is(.mxfn-fort i,.mxfn-b i,.mxfn-br span,.mxfn-brs){background:rgba(241,237,228,.2)!important}
html body .mxfn-sh.mxfn-sh .mxfn-shb .mxfn-zb i,html body .mxfg .mxfg-sh .mxfg-b .mxfn-zb i{background:rgba(26,21,48,.14)!important}
html body .mxfn-sh.mxfn-sh .mxfn-shb .mxfn-tabs button,html body .mxfg .mxfg-sh .mxfg-b .mxfn-tabs button{color:#f1ede4!important;border:1px solid rgba(222,200,146,.5)!important}
html body .mxfn-sh.mxfn-sh .mxfn-shb .mxfn-tabs button.on,html body .mxfg .mxfg-sh .mxfg-b .mxfn-tabs button.on{color:#2a1c00!important}
html body .mxfn-sh.mxfn-sh .mxfn-shb :is(.mxfn-z em,.mxfn-ab em),html body .mxfg .mxfg-sh .mxfg-b :is(.mxfn-z em,.mxfn-ab em){filter:grayscale(1) sepia(1) saturate(2) brightness(.7)}
html body .mxfn-sh.mxfn-sh .mxfn-shb .mxfn-lv li.am,html body .mxfg .mxfg-sh .mxfg-b .mxfn-lv li.am{background:linear-gradient(180deg,#15161c,#08090c)!important;box-shadow:inset 0 0 0 1.5px #dec892!important}
html body .mxfn-sh.mxfn-sh .mxfn-shb .mxfn-lv li.am span,html body .mxfg .mxfg-sh .mxfg-b .mxfn-lv li.am span{color:#fff}
html body .mxfn-sh.mxfn-sh .mxfn-shb .mxfn-lv li.ok,html body .mxfg .mxfg-sh .mxfg-b .mxfn-lv li.ok{color:rgba(241,237,228,.7)}
/* 1.573.15 Fortschritt: alle Schrift ausserhalb der Sand-Kacheln hell */
html body .mxfn-sh.mxfn-sh .mxfn-shb.mxfn-shb *,html body .mxfg .mxfg-sh.mxfg-sh .mxfg-b.mxfg-b *{color:#f1ede4;-webkit-text-fill-color:currentColor}
html body .mxfn-sh.mxfn-sh .mxfn-shb.mxfn-shb :is(small,.mxfn-h,.mxfn-s>small,.mxfn-s>p) ,html body .mxfg .mxfg-sh.mxfg-sh .mxfg-b.mxfg-b :is(small,.mxfn-h,.mxfn-s>small,.mxfn-s>p){color:rgba(241,237,228,.8)}
html body .mxfn-sh.mxfn-sh .mxfn-shb.mxfn-shb .mxfn-s>b,html body .mxfg .mxfg-sh.mxfg-sh .mxfg-b.mxfg-b .mxfn-s>b,html body .mxfn-sh.mxfn-sh .mxfn-shb.mxfn-shb .mxfn-s>h4,html body .mxfg .mxfg-sh.mxfg-sh .mxfg-b.mxfg-b .mxfn-s>h4{color:#ebd38f}
html body .mxfn-sh.mxfn-sh .mxfn-shb.mxfn-shb :is(.mxfn-z>div,.mxfn-ab .an,.mxfn-zk,.mxfn-d,.mxfn-ez>div,.mxfn-zb,.mxfn-zy,.mxfn-vg,.mxfn-satz,.mxfn-t,.mxfn-wo,.mxfn-tep) *,html body .mxfg .mxfg-sh.mxfg-sh .mxfg-b.mxfg-b :is(.mxfn-z>div,.mxfn-ab .an,.mxfn-zk,.mxfn-d,.mxfn-ez>div,.mxfn-zb,.mxfn-zy,.mxfn-vg,.mxfn-satz,.mxfn-t,.mxfn-wo,.mxfn-tep) *{color:#1a1530;-webkit-text-fill-color:currentColor}
html body .mxfn-sh.mxfn-sh .mxfn-shb.mxfn-shb :is(.mxfn-z>div,.mxfn-ab .an,.mxfn-zk,.mxfn-d,.mxfn-ez>div,.mxfn-zb,.mxfn-zy,.mxfn-vg,.mxfn-satz,.mxfn-t,.mxfn-wo,.mxfn-tep) small,html body .mxfg .mxfg-sh.mxfg-sh .mxfg-b.mxfg-b :is(.mxfn-z>div,.mxfn-ab .an,.mxfn-zk,.mxfn-d,.mxfn-ez>div,.mxfn-zb,.mxfn-zy,.mxfn-vg,.mxfn-satz,.mxfn-t,.mxfn-wo,.mxfn-tep) small{color:#4a4560}
html body .mxfn-sh.mxfn-sh .mxfn-shb.mxfn-shb .mxfn-lv li.am *,html body .mxfg .mxfg-sh.mxfg-sh .mxfg-b.mxfg-b .mxfn-lv li.am *{color:#fff}
html body .mxfn-sh.mxfn-sh .mxfn-shb.mxfn-shb .mxfn-tabs button.on,html body .mxfg .mxfg-sh.mxfg-sh .mxfg-b.mxfg-b .mxfn-tabs button.on{color:#2a1c00;-webkit-text-fill-color:#2a1c00}
html body .mxfn-sh.mxfn-sh .mxfn-shb.mxfn-shb :is(.mxk-btn,a.mxk-btn),html body .mxfg .mxfg-sh.mxfg-sh .mxfg-b.mxfg-b :is(.mxk-btn,a.mxk-btn){color:#2a1c00;-webkit-text-fill-color:#2a1c00}
/* 1.573.16 Fortschritt: harte dunkle Schriftfarben (!important) uebersteuern */
html body .mxfn-sh.mxfn-sh .mxfn-shb.mxfn-shb .mxfn-s>h4,html body .mxfg .mxfg-sh.mxfg-sh .mxfg-b.mxfg-b .mxfn-s>h4{color:#ebd38f!important;border-left-color:#dec892!important}
html body .mxfn-sh.mxfn-sh .mxfn-shb.mxfn-shb :is(.mxfn-h,.mxfn-leg,.mxfn-nx,.mxfn-tkl),html body .mxfg .mxfg-sh.mxfg-sh .mxfg-b.mxfg-b :is(.mxfn-h,.mxfn-leg,.mxfn-nx,.mxfn-tkl){color:rgba(241,237,228,.8)!important}
html body .mxfn-sh.mxfn-sh .mxfn-shb.mxfn-shb .mxfn-s>.mxfn-h,html body .mxfg .mxfg-sh.mxfg-sh .mxfg-b.mxfg-b .mxfn-s>.mxfn-h{color:rgba(241,237,228,.8)!important}
html body .mxfn-sh.mxfn-sh .mxfn-shb.mxfn-shb .mxfb-erkl,html body .mxfg .mxfg-sh.mxfg-sh .mxfg-b.mxfg-b .mxfb-erkl{background:#e2dac6!important;color:#1a1530!important;border:1px solid rgba(175,142,63,.35)}
html body .mxfn-sh.mxfn-sh .mxfn-shb.mxfn-shb .mxfb-erkl b,html body .mxfg .mxfg-sh.mxfg-sh .mxfg-b.mxfg-b .mxfb-erkl b{color:#1a1530!important}
html body .mxfn-sh.mxfn-sh .mxfn-shb.mxfn-shb :is(.mxfn-zk,.mxfn-zy,.mxfn-vg) :is(h4,b,span,small,p),html body .mxfg .mxfg-sh.mxfg-sh .mxfg-b.mxfg-b :is(.mxfn-zk,.mxfn-zy,.mxfn-vg) :is(h4,b,span,small,p){color:#1a1530!important}
html body .mxfn-sh.mxfn-sh .mxfn-shb.mxfn-shb .mxfn-lv li:not(.am),html body .mxfg .mxfg-sh.mxfg-sh .mxfg-b.mxfg-b .mxfn-lv li:not(.am){color:#f1ede4!important}
/* 1.573.17 Mentor Portal im Konto: gleiche Regeln mit hoeherer Spezifitaet (Karten blieben creme) */
html body .mxse-w .mxse-gs .mxse-g.mxse-g.mxse-g[data-tab]{background:linear-gradient(165deg,rgba(255,255,255,.07),rgba(255,255,255,0) 32%),linear-gradient(180deg,#0b0b0f,#020203)!important;border:1px solid #dec892!important;box-shadow:0 0 8px rgba(222,200,146,.3),0 0 20px rgba(222,200,146,.08)!important;--c:#af8e3f!important}
html body .mxse-w .mxse-gs .mxse-g.mxse-g.mxse-g[data-tab]>header,html body .mxse-w .mxse-gs .mxse-g.mxse-g.mxse-g[data-tab]>header *{background:transparent!important}
html body .mxse-w .mxse-gs .mxse-g.mxse-g.mxse-g[data-tab]>header{border-bottom:1px solid rgba(222,200,146,.28)!important}
html body .mxse-w .mxse-gs .mxse-g.mxse-g.mxse-g[data-tab]>header b{color:#ebd38f!important}
html body .mxse-w .mxse-gs .mxse-g.mxse-g.mxse-g[data-tab]>header small{color:rgba(241,237,228,.8)!important;opacity:1!important}
html body .mxse-w .mxse-ov .mxse-sh.mxse-sh[role=dialog]{background:linear-gradient(165deg,rgba(255,255,255,.07),rgba(255,255,255,0) 32%),linear-gradient(180deg,#0b0b0f,#020203)!important;border:1px solid #dec892!important;box-shadow:0 0 10px rgba(222,200,146,.3),0 0 26px rgba(222,200,146,.1)!important}
html body .mxse-w .mxse-ov .mxse-sh.mxse-sh[role=dialog] .mxse-shk,html body .mxse-w .mxse-ov .mxse-sh.mxse-sh[role=dialog] .mxse-shk *{background:transparent!important}
html body .mxse-w .mxse-ov .mxse-sh.mxse-sh[role=dialog] .mxse-shk{border-bottom:1px solid rgba(222,200,146,.35)!important}
html body .mxse-w .mxse-ov .mxse-sh.mxse-sh[role=dialog] .mxse-shk b{color:#ebd38f!important}
html body .mxse-w .mxse-ov .mxse-sh.mxse-sh[role=dialog] .mxse-shb.mxse-shb{background:transparent!important;color:#f1ede4!important}
html body .mxse-w .mxse-ov .mxse-sh.mxse-sh[role=dialog] .mxse-shb>:is(p,h3,h4,h5,label,small,span){color:#f1ede4!important}
html body .mxse-w .mxse-ov .mxse-sh.mxse-sh[role=dialog] .mxse-shb :is(.mxse-d,.mxk-card,.mxse-c,.mxan-c){background:#e2dac6!important;border:1px solid rgba(175,142,63,.35)!important;color:#1a1530!important}
/* 1.573.18 Konto rechte Karte: Einleitungstexte hell */
html body .mxse-w .mxse-ov .mxse-sh.mxse-sh[role=dialog] .mxse-shb .mxk-small:not(:is(.mxse-d,.mxk-card,.mxse-c,.mxan-c) *),html body .mxse-w .mxse-ov .mxse-sh.mxse-sh[role=dialog] .mxse-shb>.mxse-p>:is(p,small,.mxk-small),html body .mxse-w .mxse-ov .mxse-sh.mxse-sh[role=dialog] .mxse-shb>:is(p,small,.mxk-small){color:#f1ede4!important;opacity:1!important}
/* 1.573.19 Uebersicht (Orbit-Startseite): Schwarz/Gold, Orbit bleibt */
html body .mxa.mxn.mxn-t .mxn-kopf{background:linear-gradient(165deg,rgba(255,255,255,.07),rgba(255,255,255,0) 32%),linear-gradient(180deg,#0b0b0f,#020203)!important;border:1px solid #dec892!important;box-shadow:0 0 8px rgba(222,200,146,.3),0 0 20px rgba(222,200,146,.08)!important}
html body .mxa.mxn.mxn-t .mxn-kopf>b,html body .mxa.mxn.mxn-t .mxn-kopf>b .n{color:#f1ede4!important}
html body .mxa.mxn.mxn-t .mxn-kopf>b .g,html body .mxa.mxn.mxn-t .mxn-kopf>b .g *{color:#dec892!important}
html body .mxa.mxn.mxn-t .mxn-kopf .mxn-lv.mxn-lv{background:linear-gradient(180deg,#15161c,#08090c)!important;border:1px solid #dec892!important;color:#ebd38f!important}
html body .mxa.mxn.mxn-t .mxn-kopf .mxn-bm button.mxn-bm button,html body .mxa.mxn.mxn-t .mxn-kopf .mxn-bm button[data-v]{background:linear-gradient(180deg,#15161c,#08090c)!important;border:1px solid #dec892!important;color:#ebd38f!important;box-shadow:0 0 8px rgba(222,200,146,.25)!important}
html body .mxa.mxn.mxn-t .mxn-kopf .mxn-bm button[data-v].on{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#2a1c00!important;border-color:#dec892!important}
html body .mxa.mxn.mxn-t .mxn-zs>.mxn-zw,html body .mxa.mxn.mxn-t .mxn-zs a.mxn-z,html body .mxa.mxn.mxn-t .mxn-zs a.mxn-chz,html body .mxa.mxn.mxn-t .mxn-zs .mxn-chw{background:linear-gradient(165deg,rgba(255,255,255,.07),rgba(255,255,255,0) 32%),linear-gradient(180deg,#0b0b0f,#020203)!important;border:1px solid #dec892!important;box-shadow:0 0 8px rgba(222,200,146,.22)!important;color:#f1ede4!important}
html body .mxa.mxn.mxn-t .mxn-zs>.mxn-zw:has(>a){border:0!important;box-shadow:none!important;background:none!important}
html body .mxa.mxn.mxn-t .mxn-zs :is(.mxn-pl,.mxn-zf button,.mxn-zf input[type=submit]){background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#2a1c00!important;border-color:#dec892!important;box-shadow:none!important}
html body .mxa.mxn.mxn-t .mxn-zs :is(b,em,small,span,i):not(.mxn-pl){color:#f1ede4!important}
html body .mxa.mxn.mxn-t .mxn-zs .rg{background:conic-gradient(#dec892 calc(var(--p)*1%),rgba(255,255,255,.14) 0)!important}
html body .mxa.mxn.mxn-t .mxn-zs .rg span{background:#08090c!important;color:#ebd38f!important}
html body .mxa.mxn.mxn-t .mxn-zs small{color:#ebd38f!important}
html body .mxa.mxn.mxn-t .mxt-r div.mxn-dock{--dc:#dec892!important}
html body .mxa.mxn.mxn-t .mxt-r div.mxn-dock .dkg,html body .mxa.mxn.mxn-t .mxt-r div.mxn-dock .dkg1,html body .mxa.mxn.mxn-t .mxt-r div.mxn-dock .dkg2{--g:#dec892!important;--dc:#dec892!important;border:1px solid #dec892!important;background:linear-gradient(165deg,rgba(255,255,255,.07),rgba(255,255,255,0) 32%),linear-gradient(180deg,#0b0b0f,#020203)!important;box-shadow:0 0 8px rgba(222,200,146,.3),0 0 20px rgba(222,200,146,.08)!important}
html body .mxa.mxn.mxn-t .mxt-r div.mxn-dock .dkg .dkh,html body .mxa.mxn.mxn-t .mxt-r div.mxn-dock .dkh,html body .mxa.mxn.mxn-t .mxt-r div.mxn-dock .dkh~.dkh{background:transparent!important;color:#ebd38f!important;border-bottom:1px solid rgba(222,200,146,.35)!important;box-shadow:none!important}
html body .mxa.mxn.mxn-t .mxt-r div.mxn-dock .dkg a.dk,html body .mxa.mxn.mxn-t .mxt-r div.mxn-dock a.dk,html body .mxa.mxn.mxn-t .mxt-r div.mxn-dock .dkg1 a.dk,html body .mxa.mxn.mxn-t .mxt-r div.mxn-dock .dkg2 a.dk{--dc:#dec892!important;background:linear-gradient(180deg,#15161c,#08090c)!important;border:1px solid rgba(222,200,146,.45)!important;box-shadow:none!important;color:#f1ede4!important}
html body .mxa.mxn.mxn-t .mxt-r div.mxn-dock a.dk::before{display:none!important}
html body .mxa.mxn.mxn-t .mxt-r div.mxn-dock a.dk .dkt,html body .mxa.mxn.mxn-t .mxt-r div.mxn-dock a.dk .dkt small{color:#f1ede4!important}
html body .mxa.mxn.mxn-t .mxt-r div.mxn-dock a.dkmi{background:linear-gradient(180deg,#15161c,#08090c)!important;border:1px solid rgba(222,200,146,.45)!important;color:#f1ede4!important;box-shadow:none!important}
html body .mxa.mxn.mxn-t .mxt-r div.mxn-dock a.dk .dkb{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#2a1c00!important}
html body .mxn .mxa-bar{background:linear-gradient(165deg,rgba(255,255,255,.07),rgba(255,255,255,0) 32%),linear-gradient(180deg,#0b0b0f,#020203)!important;border:1px solid #dec892!important;box-shadow:0 0 8px rgba(222,200,146,.25)!important}
/* 1.573.20 Uebersicht: blaue/lila Farbvariablen auf Gold (Rahmen, Ring, Plus) */
html body .mxa.mxn.mxn-t.mxn-t,html body .mxa.mxn.mxn-t.mxn-t[data-v="m"],html body .mxa.mxn.mxn-t.mxn-t[data-v="b"]{--wg:222,200,146;--w1:235,211,143;--w2:209,171,86;--wb:6,10,22}
html body .mxa.mxn.mxn-t.mxn-t .mxn-kopf,html body .mxa.mxn.mxn-t.mxn-t .mxt-ch,html body .mxa.mxn.mxn-t.mxn-t .mxzk-bar{background:linear-gradient(165deg,rgba(255,255,255,.07),rgba(255,255,255,0) 32%),linear-gradient(180deg,#0b0b0f,#020203)!important;border:1px solid #dec892!important;box-shadow:0 0 8px rgba(222,200,146,.3),0 0 20px rgba(222,200,146,.08)!important;outline:0!important}
html body .mxa.mxn.mxn-t.mxn-t .mxn-kopf::before,html body .mxa.mxn.mxn-t.mxn-t .mxn-kopf::after{box-shadow:none!important;border-color:transparent!important;background:none!important}
html body .mxa.mxn.mxn-t.mxn-t .mxn-bm button[data-v]{border:1px solid #dec892!important;box-shadow:0 0 8px rgba(222,200,146,.25)!important;color:#ebd38f!important}
html body .mxa.mxn.mxn-t.mxn-t .mxn-bm button[data-v].on{color:#2a1c00!important}
html body .mxa.mxn.mxn-t.mxn-t .mxt-ch .rg,html body .mxa.mxn.mxn-t.mxn-t .mxn-zs .rg{background:conic-gradient(#dec892 calc(var(--p)*1%),rgba(255,255,255,.14) 0)!important}
/* 1.573.21 Spruch unter dem Namen: Sandgold */
html body .mxa.mxn.mxn-t.mxn-t .mxn-ew,html body .mxa.mxn.mxn-t.mxn-t[data-v] .mxn-ew,html body .mxa.mxn.mxn-t.mxn-t .mxn-kopf .mxn-ew{color:#dec892!important;-webkit-text-fill-color:#dec892!important;text-shadow:0 0 10px rgba(222,200,146,.3)!important}
/* 1.573.24 Zaehler-Fenster: Glanzschwarz ohne Blau, Hintergrund abgedunkelt */
html body #mxzk-ov{background:rgba(0,0,0,.92)!important}
html body #mxzk-ov .mxzk-sh.mxzk-sh{background:linear-gradient(165deg,rgba(255,255,255,.06),rgba(255,255,255,0) 32%),linear-gradient(180deg,#0b0b0f,#020203)!important;border:1px solid #dec892!important}
html body #mxzk-ov .mxn-zw.mxn-zw,html body #mxzk-ov a.mxn-z,html body #mxzk-ov .mxbo-mt,html body #mxzk-ov .mxzk-sh>a,html body #mxzk-ov .mxzk-sh :is(.mxzk-fb,.mxzk-fn,.mxfn-kt){background:linear-gradient(180deg,#15161c,#08090c)!important;border:1px solid rgba(222,200,146,.4)!important}
/* 1.573.25 Academy: Schwarz/Gold, Inhalt in Sand */
html body .mxac a.mxac-pk,html body .mxac .mxac-p,html body .mxac button.mxac-gk,html body .mxac .mxac-w,html body .mxac .mxac-n,html body .mxac details.mxac-l,html body .mxac .mxac-bar{--c:#af8e3f!important}
html body .mxac.mxac .mxac-in{background:linear-gradient(165deg,rgba(255,255,255,.07),rgba(255,255,255,0) 32%),linear-gradient(180deg,#0b0b0f,#020203)!important;border:1px solid #dec892!important;box-shadow:0 0 8px rgba(222,200,146,.3),0 0 20px rgba(222,200,146,.08)!important}
html body .mxac.mxac .mxac-in h2{color:#ebd38f!important}
html body .mxac.mxac .mxac-in .mxac-sub,html body .mxac.mxac .mxac-in .mxac-is small,html body .mxac.mxac .mxac-in .mxac-st{color:#f1ede4!important}
html body .mxac.mxac .mxac-in p.mxac-tx,html body .mxac.mxac .mxac-in .mxac-is b{color:#f1ede4!important}
html body .mxac.mxac .mxac-in .mxac-ew{color:#ebd38f!important}
html body .mxac.mxac .mxac-in .mxac-is>div{background:linear-gradient(180deg,#15161c,#08090c)!important;border:1px solid rgba(222,200,146,.4)!important}
html body .mxac.mxac .mxac-in .mxac-is i{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#2a1c00!important}
html body .mxac.mxac .mxac-in .mxac-bar{background:rgba(255,255,255,.16)!important}
html body .mxac.mxac .mxac-in .mxac-bar i,html body .mxac.mxac .mxac-bar i{background:#dec892!important}
html body .mxac.mxac .mxac-ie{background:linear-gradient(180deg,#15161c,#08090c)!important;border:1px solid rgba(222,200,146,.5)!important;color:#ebd38f!important}
html body .mxac.mxac a.mxac-pk{background:#e2dac6!important;border:1px solid #dec892!important;box-shadow:0 0 0 1px rgba(222,200,146,.15)!important;color:#1a1530!important}
html body .mxac.mxac a.mxac-pk .mxac-pi{background-color:#0b0b0f!important}
html body .mxac.mxac a.mxac-pk b{color:#1a1530!important}
html body .mxac.mxac a.mxac-pk small,html body .mxac.mxac a.mxac-pk .mxac-st{color:#4a4630!important}
html body .mxac.mxac a.mxac-pk .mxac-bar{background:rgba(26,21,48,.15)!important}
html body .mxac.mxac a.mxac-pk.on{background:#e2dac6!important;box-shadow:0 0 0 2px #af8e3f!important}
html body .mxac.mxac a.mxac-pk.on::after{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#2a1c00!important}
html body .mxac.mxac .mxac-p{background:linear-gradient(165deg,rgba(255,255,255,.07),rgba(255,255,255,0) 32%),linear-gradient(180deg,#0b0b0f,#020203)!important;border:1px solid #dec892!important;box-shadow:0 0 8px rgba(222,200,146,.3)!important}
html body .mxac.mxac .mxac-ph{background:transparent!important;color:#ebd38f!important;border-bottom:1px solid rgba(222,200,146,.35)}
html body .mxac.mxac .mxac-p>.mxk-card,html body .mxac.mxac .mxac-p>.mxk-card :is(p,b,small){color:#f1ede4!important}
html body .mxac.mxac .mxac-gr,html body .mxac.mxac .mxac-p .mxac-gr{color:#ebd38f!important}
html body .mxac.mxac button.mxac-gk{background:linear-gradient(180deg,#15161c,#08090c)!important;border:1px solid rgba(222,200,146,.5)!important;color:#f1ede4!important}
html body .mxac.mxac button.mxac-gk small,html body .mxac.mxac button.mxac-gk em,html body .mxac.mxac button.mxac-gk:after{color:#ebd38f!important}
html body .mxac.mxac button.mxac-gk .mxac-gb{background:rgba(255,255,255,.16)!important}
html body .mxac.mxac button.mxac-gk .mxac-gb i{background:#dec892!important}
html body .mxac.mxac button.mxac-gk.on,html body .mxac.mxac button.mxac-gk.on:hover,html body .mxac.mxac button.mxac-gk.on:focus{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#2a1c00!important}
html body .mxac.mxac button.mxac-gk.on small,html body .mxac.mxac button.mxac-gk.on em,html body .mxac.mxac button.mxac-gk.on:after{color:#2a1c00!important}
html body .mxac.mxac details.mxac-l{background:#e2dac6!important;border:1px solid rgba(175,142,63,.4)!important;color:#1a1530!important}
html body .mxac.mxac details.mxac-l.ok{background:#dfe3cf!important}
html body .mxac.mxac details.mxac-l>summary,html body .mxac.mxac details.mxac-l .mxac-lt{color:#1a1530!important}
html body .mxac.mxac .mxac-n{background:#1a1530!important;color:#ebd38f!important}
html body .mxac.mxac .mxac-w{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#2a1c00!important}
/* Academy: Inhalt der Lektionen in Sand und Gold (statt Flieder, Mint und Grün) */
html body .mxac.mxac .mxac-p>.mxk-card .mxac-st{color:#ebd38f!important}
html body .mxac.mxac details.mxac-l>summary:after{color:#6b4e12!important}
html body .mxac.mxac .mxac-tc{background:#f0eada!important;border:1px solid rgba(175,142,63,.45)!important;color:#1a1530!important}
html body .mxac.mxac .mxac-tc h4{color:#1a1530!important}
html body .mxac.mxac .mxac-tc .tp{color:#6b4e12!important}
html body .mxac.mxac .mxac-ue{background:#f0eada!important;border:1px solid #af8e3f!important;border-left-width:5px!important;color:#1a1530!important}
html body .mxac.mxac .mxac-ue b{color:#6b4e12!important}
html body .mxac.mxac .mxac-fe button{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;border:1px solid #af8e3f!important;color:#2a1c00!important}
html body .mxac.mxac .mxac-fe button.und{background:transparent!important;border:1px solid #6b4e12!important;color:#4a3300!important}
html body .mxac.mxac .mxac-nv a{background:transparent!important;border:1px solid rgba(107,78,18,.55)!important;color:#4a3300!important}
html body .mxac.mxac .mxac-ach{background:#e2dac6!important;border-color:rgba(175,142,63,.5)!important;color:#1a1530!important}
html body .mxfn-ek.mxfn-ek,html body .mxfn-ek.mxfn-ek:hover,html body .mxfn-ek.mxfn-ek:focus{background:linear-gradient(165deg,rgba(255,255,255,.07),rgba(255,255,255,0) 32%),linear-gradient(180deg,#0b0b0f,#020203)!important;border:1px solid #dec892!important;color:#f1ede4!important;box-shadow:0 0 8px rgba(222,200,146,.25)!important}
html body .mxfn-ek.mxfn-ek .tx b,html body .mxfn-ek.mxfn-ek .kz{color:#ebd38f!important}
html body .mxfn-ek.mxfn-ek .tx small{color:#f1ede4!important}
html body .mxfn-ek.mxfn-ek .ch,html body .mxfn-ek.mxfn-ek .kz em{color:#dec892!important}
/* 1.573.27 Schnelleintrag: ohne Blau/Bunt, Sand + Gold */
html body .mxqe-sh.mxqe-sh .mxqe-k,html body .mxqe-sh.mxqe-sh .mxqe-b,html body .mxqe-sh.mxqe-sh .mxqe-r,html body .mxqe-sh.mxqe-sh .mxqe-rk{--c:#af8e3f!important}
html body .mxqe-sh.mxqe-sh .mxqe-k{background:#e2dac6!important;border:1px solid rgba(175,142,63,.55)!important;color:#1a1530!important}
html body .mxqe-sh.mxqe-sh .mxqe-k b{color:#1a1530!important}
html body .mxqe-sh.mxqe-sh .mxqe-k:hover,html body .mxqe-sh.mxqe-sh .mxqe-k:focus,html body .mxqe-sh.mxqe-sh .mxqe-k:active,html body .mxqe-sh.mxqe-sh .mxqe-k.on{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#2a1c00!important;border-color:#dec892!important}
html body .mxqe-sh.mxqe-sh .mxqe-k:hover b,html body .mxqe-sh.mxqe-sh .mxqe-k:focus b,html body .mxqe-sh.mxqe-sh .mxqe-k:active b,html body .mxqe-sh.mxqe-sh .mxqe-k.on b{color:#2a1c00!important}
html body .mxqe-sh.mxqe-sh .mxqe-ek,html body .mxqe-sh.mxqe-sh .mxqe-hz{background:#e2dac6!important;border:1px solid rgba(175,142,63,.55)!important;color:#1a1530!important}
html body .mxqe-sh.mxqe-sh .mxqe-ek :is(b,span){color:#1a1530!important}
html body .mxqe-sh.mxqe-sh .mxqe-bd{background:#ece6d6!important}
html body .mxqe-sh.mxqe-sh .mxqe-fu{background:#e2dac6!important;border-top:1px solid rgba(175,142,63,.4)!important}
html body .mxqe-sh.mxqe-sh .mxqe-gh,html body .mxqe-sh.mxqe-sh .mxqe-sel,html body .mxqe-sh.mxqe-sh .mxqe-fd,html body .mxqe-sh.mxqe-sh .mxqe-rk .p{background:#e2dac6!important;border:1px solid rgba(175,142,63,.55)!important;color:#1a1530!important}
html body .mxqe-sh.mxqe-sh .mxqe-fd>summary,html body .mxqe-sh.mxqe-sh .mxqe-lb{color:#1a1530!important}
html body .mxqe-sh.mxqe-sh .mxqe-pr,html body .mxqe-sh.mxqe-sh .mxqe-rk .e{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#2a1c00!important}
html body .mxqe-sh.mxqe-sh .mxqe-b{background:#e2dac6!important;border:1px solid rgba(175,142,63,.55)!important}
html body .mxqe-sh.mxqe-sh .mxqe-b>h4{background:linear-gradient(180deg,#15161c,#08090c)!important;color:#ebd38f!important}
html body .mxqe-sh.mxqe-sh .mxqe-r{border-top:1px solid rgba(175,142,63,.3)!important}
/* 1.573.28 Entdecken (Seite + Fenster): Schwarz/Gold, Inhalt in Sand */
html body #mxe-ov{background:rgba(0,0,0,.92)!important}
html body #mxe-ov .mxe-c.mxe-c{background:linear-gradient(165deg,rgba(255,255,255,.06),rgba(255,255,255,0) 32%),linear-gradient(180deg,#0b0b0f,#020203)!important;border:1px solid #dec892!important;box-shadow:0 0 10px rgba(222,200,146,.3)!important}
html body #mxe-ov .mxe-c h3{color:#ebd38f!important}
html body #mxe-ov .mxe-x{background:linear-gradient(180deg,#15161c,#08090c)!important;border:1px solid rgba(222,200,146,.5)!important;color:#ebd38f!important}
html body #mxe-ov .mxe-t.mxe-t{--dc:#dec892!important;background:linear-gradient(180deg,#15161c,#08090c)!important;border:1px solid rgba(222,200,146,.45)!important;color:#f1ede4!important}
html body #mxe-ov .mxe-t small{color:#f1ede4!important}
html body #mxe-ov .mxe-all{color:#ebd38f!important}
html body .mxen.mxen .mxen-bu,html body .mxen.mxen .mxen-rg,html body .mxen.mxen .mxen-ls,html body .mxen.mxen .mxen-kopf,html body .mxen.mxen .mxen-ch,html body .mxen.mxen .mxen-c,html body .mxen.mxen .mxen-wt,html body .mxen.mxen .mxen-li,html body .mxen.mxen .mxen-ci,html body .mxen.mxen .mxen-wi,html body .mxen.mxen .mxen-nb,html body .mxen.mxen .mxen-pf button,html body .mxen.mxen .mxen-bar span{--f:#af8e3f!important;--p:#e2dac6!important}
html body .mxen.mxen .mxen-bu{background:linear-gradient(165deg,rgba(255,255,255,.06),rgba(255,255,255,0) 32%),linear-gradient(180deg,#0b0b0f,#020203)!important;border:1px solid #dec892!important;box-shadow:0 0 8px rgba(222,200,146,.3),0 0 20px rgba(222,200,146,.08)!important}
html body .mxen.mxen .mxen-po h2{color:#ebd38f!important}
html body .mxen.mxen .mxen-po p,html body .mxen.mxen .mxen-pz{color:#f1ede4!important}
html body .mxen a.mxen-btn.mxen-btn{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#2a1c00!important}
html body .mxen.mxen .mxen-pi i{color:#af8e3f!important}
html body .mxen.mxen .mxen-kopf{background:linear-gradient(165deg,rgba(255,255,255,.06),rgba(255,255,255,0) 32%),linear-gradient(180deg,#0b0b0f,#020203)!important;color:#f1ede4!important;border-bottom:1px solid rgba(222,200,146,.35)}
html body .mxen.mxen .mxen-kopf b{color:#ebd38f!important}
html body .mxen.mxen .mxen-kopf span{color:#f1ede4!important}
html body .mxen.mxen .mxen button.mxen-x{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#2a1c00!important}
html body .mxen.mxen .mxen-b{background:#ece6d6!important}
html body .mxen.mxen .mxen-rg{background:linear-gradient(165deg,rgba(255,255,255,.06),rgba(255,255,255,0) 32%),linear-gradient(180deg,#0b0b0f,#020203)!important;border:1px solid #dec892!important;box-shadow:0 0 8px rgba(222,200,146,.25)!important}
html body .mxen.mxen .mxen-rh{background:transparent!important;border-bottom:1px solid rgba(222,200,146,.35)}
html body .mxen.mxen .mxen-rh h3,html body .mxen.mxen .mxen-rh em{color:#ebd38f!important}
html body .mxen.mxen .mxen-rh .mxen-rs{border-color:#dec892!important;color:#ebd38f!important}
html body .mxen.mxen .mxen-pf button{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#2a1c00!important}
html body .mxen.mxen a.mxen-c,html body .mxen.mxen a.mxen-wt,html body .mxen.mxen a.mxen-li{background:#e2dac6!important;border:1px solid rgba(175,142,63,.55)!important;color:#1a1530!important}
html body .mxen.mxen a.mxen-c b,html body .mxen.mxen .mxen-wx b,html body .mxen.mxen a.mxen-li{color:#1a1530!important}
html body .mxen.mxen a.mxen-c small,html body .mxen.mxen .mxen-wx small{color:#4a4630!important}
html body .mxen.mxen a.mxen-li.cur{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#2a1c00!important}
html body .mxen.mxen a.mxen-li.done i{background:#af8e3f!important;color:#fff!important}
html body .mxen.mxen button.mxen-ch{background:#e2dac6!important;border:1px solid rgba(175,142,63,.55)!important;color:#1a1530!important}
html body .mxen.mxen button.mxen-ch.an{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#2a1c00!important}
html body .mxen.mxen .mxen-ls{background:#ece6d6!important;border:1px solid rgba(175,142,63,.55)!important}
html body .mxen.mxen .mxen-nb{background:#e2dac6!important;border:1px solid rgba(175,142,63,.55)!important;color:#1a1530!important}
html body .mxen.mxen .mxen-nb.mxen-pr{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#2a1c00!important}
html body .mxen.mxen .mxen-meld{background:#e2dac6!important;border-color:rgba(175,142,63,.55)!important;color:#1a1530!important}
/* 1.829.0 Entdecken: zwei klar getrennte Bereiche, Mediathek in Gold, Geschenke von FLUX in Grün-Türkis, Weiter ansehen als schmale Leiste */
html body .mxen.mxen .mxen-wl>b{color:#ebd38f!important}
html body .mxen.mxen .mxen-sk{color:#f1ede4!important}
html body .mxen.mxen .mxen-sk b{color:#ebd38f!important}
html body .mxen.mxen .mxen-sk .mxen-rs{border-color:#dec892!important;color:#ebd38f!important}
html body .mxen.mxen #mxen-med{border-top:6px solid #dec892!important}
html body .mxen.mxen #mxen-ges{border:1px solid #6fd0c4!important;border-top:6px solid #6fd0c4!important;box-shadow:0 0 8px rgba(111,208,196,.3)!important}
html body .mxen.mxen #mxen-ges .mxen-rh{border-bottom-color:rgba(111,208,196,.4)!important}
html body .mxen.mxen #mxen-ges .mxen-rh h3{color:#9fe5da!important}
html body .mxen.mxen #mxen-ges a.mxen-c{border-color:rgba(111,208,196,.6)!important}
/* 1.832.0 Entdecken: Kopfleiste dunkel, Inhalt hell (dunkel = Navigation, hell = Inhalt) */
html body .mxen.mxen #mxen-med{background:#f3ecdc!important;border:1px solid #dec892!important;border-top:6px solid #dec892!important;box-shadow:0 0 8px rgba(222,200,146,.3)!important}
html body .mxen.mxen #mxen-ges{background:#e6f3f0!important}
html body .mxen.mxen #mxen-med .mxen-rh,html body .mxen.mxen #mxen-ges .mxen-rh{background:linear-gradient(180deg,#15161c,#08090c)!important}
html body .mxen.mxen #mxen-med .mxen-sk,html body .mxen.mxen #mxen-med .mxen-sk b{color:#3d3420!important}
html body .mxen.mxen #mxen-med .mxen-sk .mxen-rs{border-color:#b98f2e!important;color:#6b5217!important}
html body .mxen.mxen #mxen-med a.mxen-c,html body .mxen.mxen #mxen-ges a.mxen-c{background:#fffdf8!important}
html body .mxen.mxen #mxen-ges a.mxen-c{background:#f9fffd!important}
/* 1.846.1 Entdecken: alle Regale mit goldenem Rand, goldene Überschriftenleiste, keine blauen/türkisen Töne */
html body .mxen.mxen .mxen-rg{background:#f3ecdc!important;border:2px solid #af8e3f!important;box-shadow:0 0 8px rgba(222,200,146,.35)!important}
html body .mxen.mxen .mxen-rg .mxen-rh{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;border-bottom:1px solid #af8e3f!important}
html body .mxen.mxen .mxen-rg .mxen-rh h3,html body .mxen.mxen .mxen-rg .mxen-rh em,html body .mxen.mxen .mxen-rg .mxen-rh h3 i{color:#1a1200!important;-webkit-text-fill-color:#1a1200!important}
html body .mxen.mxen .mxen-rg .mxen-rh .mxen-rs{border-color:#6b5217!important;color:#1a1200!important;-webkit-text-fill-color:#1a1200!important}
html body .mxen.mxen #mxen-ges,html body .mxen.mxen #mxen-med{border:2px solid #af8e3f!important;border-top:2px solid #af8e3f!important;box-shadow:0 0 8px rgba(222,200,146,.35)!important}
html body .mxen.mxen #mxen-ges .mxen-rh,html body .mxen.mxen #mxen-med .mxen-rh{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;border-bottom:1px solid #af8e3f!important}
html body .mxen.mxen #mxen-ges .mxen-rh h3{color:#1a1200!important;-webkit-text-fill-color:#1a1200!important}
html body .mxen.mxen #mxen-ges{background:#f3ecdc!important}
html body .mxen.mxen #mxen-ges a.mxen-c,html body .mxen.mxen .mxen-rg a.mxen-c{background:#fffdf8!important;border:1px solid #af8e3f!important}
/* 1.847.0 Entdecken: links kleine Kacheln nach Bereichen, rechts der Inhalt */
html body .mxen.mxen a.mxen-nt{background:#fffdf8!important;border:1px solid #af8e3f!important;color:#1a1530!important;-webkit-text-fill-color:#1a1530!important}
html body .mxen.mxen a.mxen-nt b,html body .mxen.mxen a.mxen-nt small{color:#1a1530!important;-webkit-text-fill-color:#1a1530!important}
html body .mxen.mxen a.mxen-nt i{background:#f3ecdc!important;color:#1a1530!important}
html body .mxen.mxen a.mxen-nt.an{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;border-color:#6b5217!important}
html body .mxen.mxen button.mxen-rs2{background:#f3ecdc!important;color:#1a1530!important;-webkit-text-fill-color:#1a1530!important;border:1px dashed #af8e3f!important}
html body .mxen.mxen .mxen-ri{background:#f3ecdc!important}
/* 1.573.29 Frage an FLUX + Funktionen & Neues: Schwarz/Gold, Inhalt in Sand */
html body .mxfq.mxfq .mxfq-kopf{background:linear-gradient(165deg,rgba(255,255,255,.06),rgba(255,255,255,0) 32%),linear-gradient(180deg,#0b0b0f,#020203)!important;border:1px solid #dec892!important;box-shadow:0 0 8px rgba(222,200,146,.3)!important}
html body .mxfq.mxfq .mxfq-kopf h3{color:#ebd38f!important}
html body .mxfq.mxfq .mxfq-kopf p,html body .mxfq.mxfq .mxfq-kopf p.mxfq-nicht,html body .mxfq.mxfq .mxfq-kach b{color:#f1ede4!important}
html body .mxfq.mxfq .mxfq-kach>div{background:linear-gradient(180deg,#15161c,#08090c)!important;border:1px solid rgba(222,200,146,.45)!important}
html body .mxfq.mxfq .mxfq-sec,html body .mxfq.mxfq .mxfq-sec.s-fr,html body .mxfq.mxfq .mxfq-sec.s-eig,html body .mxfq.mxfq .mxfq-sec.s-com{--c1:#ebd38f;--c2:rgba(222,200,146,.55);--c3:transparent;background:linear-gradient(165deg,rgba(255,255,255,.06),rgba(255,255,255,0) 32%),linear-gradient(180deg,#0b0b0f,#020203)!important;border:1px solid #dec892!important;box-shadow:0 0 8px rgba(222,200,146,.25)!important}
html body .mxfq.mxfq .mxfq-sec .sh{background:transparent!important;color:#ebd38f!important;border-bottom:1px solid rgba(222,200,146,.35)!important}
html body .mxfq.mxfq .mxfq-sec .sb{background:#ece6d6!important;color:#1a1530!important;border-radius:0 0 21px 21px}
html body .mxfq.mxfq .mxfq-lab,html body .mxfq.mxfq .mxfq-an .mxfq-ant{color:#1a1530!important}
html body .mxfq.mxfq textarea.mxfq-ta{background:#f1ede4!important;border:1px solid rgba(175,142,63,.6)!important;color:#1a1530!important}
html body .mxfq.mxfq .mxfq-z{color:#4a4630!important}
html body .mxfq.mxfq .mxfq-ck span,html body .mxfq.mxfq .mxfq-rt span{background:#e2dac6!important;border:1px solid rgba(175,142,63,.6)!important;color:#1a1530!important}
html body .mxfq.mxfq .mxfq-ck small{color:#4a4630!important}
html body .mxfq.mxfq .mxfq-ck span::before{border-color:#af8e3f!important;background:#f1ede4!important}
html body .mxfq.mxfq .mxfq-ck input:checked+span{border-color:#af8e3f!important;background:#dccf9f!important}
html body .mxfq.mxfq .mxfq-ck input:checked+span::before{background:#af8e3f!important;box-shadow:inset 0 0 0 4px #f1ede4!important}
html body .mxfq.mxfq .mxfq-rt input:checked+span{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#2a1c00!important;border-color:#dec892!important}
html body .mxfq.mxfq .mxfq-send,html body .mxfq.mxfq .mxfq-send.mxk-btn{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#2a1c00!important;border:0!important}
html body .mxfq.mxfq .mxfq-q{background:#e2dac6!important;border:1px solid rgba(175,142,63,.5)!important;color:#1a1530!important}
html body .mxfq.mxfq .mxfq-done{color:#1a1530!important}
html body #mxnw-p#mxnw-p:not([hidden]){background:linear-gradient(165deg,rgba(255,255,255,.06),rgba(255,255,255,0) 32%),linear-gradient(180deg,#0b0b0f,#020203)!important;border:1px solid #dec892!important;box-shadow:0 0 0 100vmax rgba(0,0,0,.9),0 0 10px rgba(222,200,146,.3)!important;color:#1a1530}
html body #mxnw-p#mxnw-p:not([hidden]) .mxnw-in{background:#ece6d6!important;border-radius:16px;padding:14px}
html body #mxnw-p#mxnw-p:not([hidden]) .mxnw-in .mxnw-zu{background:linear-gradient(165deg,rgba(255,255,255,.06),rgba(255,255,255,0) 32%),linear-gradient(180deg,#0b0b0f,#020203)!important;border:1px solid #dec892!important;color:#ebd38f!important}
html body #mxnw-p#mxnw-p:not([hidden]) .mxnw-tabs button{background:#e2dac6!important;border:1px solid rgba(175,142,63,.6)!important;color:#1a1530!important}
html body #mxnw-p#mxnw-p:not([hidden]) .mxnw-tabs button[aria-selected=true],html body #mxnw-p#mxnw-p:not([hidden]) .mxnw-in .mxnw-tabs button[aria-selected=true]{background:linear-gradient(165deg,rgba(255,255,255,.06),rgba(255,255,255,0) 32%),linear-gradient(180deg,#0b0b0f,#020203)!important;border-color:#dec892!important;color:#ebd38f!important}
html body #mxnw-p#mxnw-p:not([hidden]) .mxnw-in .mxnw-neu{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#2a1c00!important}
html body #mxnw-p#mxnw-p:not([hidden]) .mxnw-in .mxnw-st,html body #mxnw-p#mxnw-p:not([hidden]) .mxnw-in .mxnw-st.neu,html body #mxnw-p#mxnw-p:not([hidden]) .mxnw-in .mxnw-st.bald{background:#dccf9f!important}
html body #mxnw-p#mxnw-p:not([hidden]) .mxnw-f{border-top:1px solid rgba(175,142,63,.35)!important}
/* 1.573.30 Fortschritt: Bereichs-Zeilen lesbar (Sand + dunkle Schrift) */
html body .mxfn-sh.mxfn-sh .mxfn-shb.mxfn-shb .mxfn-brs .mxfn-br.mxfn-br,html body .mxfn-sh.mxfn-sh .mxfn-shb.mxfn-shb .mxfn-brs .mxfn-br.mxfn-br:hover,html body .mxfn-sh.mxfn-sh .mxfn-shb.mxfn-shb .mxfn-brs .mxfn-br.mxfn-br:focus{background:#e2dac6!important;border:1px solid rgba(175,142,63,.55)!important;color:#1a1530!important}
html body .mxfn-sh.mxfn-sh .mxfn-shb.mxfn-shb .mxfn-brs .mxfn-br.mxfn-br :is(span,b,em,small,i):not(i):not(u){color:#1a1530!important}
html body .mxfn-sh.mxfn-sh .mxfn-shb.mxfn-shb .mxfn-brs .mxfn-br.mxfn-br i{background:rgba(26,21,48,.18)!important}
html body .mxfg .mxfg-sh.mxfg-sh .mxfg-b.mxfg-b .mxfn-brs .mxfn-br.mxfn-br,html body .mxfg .mxfg-sh.mxfg-sh .mxfg-b.mxfg-b .mxfn-brs .mxfn-br.mxfn-br:hover,html body .mxfg .mxfg-sh.mxfg-sh .mxfg-b.mxfg-b .mxfn-brs .mxfn-br.mxfn-br:focus{background:#e2dac6!important;border:1px solid rgba(175,142,63,.55)!important;color:#1a1530!important}
html body .mxfg .mxfg-sh.mxfg-sh .mxfg-b.mxfg-b .mxfn-brs .mxfn-br.mxfn-br :is(span,b,em,small,i):not(i):not(u){color:#1a1530!important}
html body .mxfg .mxfg-sh.mxfg-sh .mxfg-b.mxfg-b .mxfn-brs .mxfn-br.mxfn-br i{background:rgba(26,21,48,.18)!important}
/* 1.573.31 Meine Woche / Fortschritt: alle Reiter und Kacheln lesbar */
html body .mxfn-sh.mxfn-sh .mxfn-shb.mxfn-shb .mxfn-mw,html body .mxfn-sh.mxfn-sh .mxfn-shb.mxfn-shb .mxfn-tipp,html body .mxfn-sh.mxfn-sh .mxfn-shb.mxfn-shb .mxfn-leer,html body .mxfn-sh.mxfn-sh .mxfn-shb.mxfn-shb .mxfn-auf button,html body .mxfn-sh.mxfn-sh .mxfn-shb.mxfn-shb .mxfn-auf li.leer,html body .mxfn-sh.mxfn-sh .mxfn-shb.mxfn-shb .mxfn-gs.acht li,html body .mxfn-sh.mxfn-sh .mxfn-shb.mxfn-shb .mxfn-glas .mxfn-l li,html body .mxfn-sh.mxfn-sh .mxfn-shb.mxfn-shb .mxfn-ab>div,html body .mxfn-sh.mxfn-sh .mxfn-shb.mxfn-shb .mxfn-alt .mxk-card,html body .mxfn-sh.mxfn-sh .mxfn-shb.mxfn-shb .mxfn-alt .mxbo-card,html body .mxfn-sh.mxfn-sh .mxfn-shb.mxfn-shb .mxfn-alt .mxst-card,html body .mxfn-sh.mxfn-sh .mxfn-shb.mxfn-shb .mxfn-alt .mxa-ber-sec,html body .mxfn-sh.mxfn-sh .mxfn-shb.mxfn-shb .mxfn-d>summary,html body .mxfn-sh.mxfn-sh .mxfn-shb.mxfn-shb .mxfn-wo .c{background:#e2dac6!important;border:1px solid rgba(175,142,63,.55)!important;color:#1a1530!important}
html body .mxfn-sh.mxfn-sh .mxfn-shb.mxfn-shb .mxfn-mw *,html body .mxfn-sh.mxfn-sh .mxfn-shb.mxfn-shb .mxfn-tipp *,html body .mxfn-sh.mxfn-sh .mxfn-shb.mxfn-shb .mxfn-leer *,html body .mxfn-sh.mxfn-sh .mxfn-shb.mxfn-shb .mxfn-auf button *,html body .mxfn-sh.mxfn-sh .mxfn-shb.mxfn-shb .mxfn-auf li.leer *,html body .mxfn-sh.mxfn-sh .mxfn-shb.mxfn-shb .mxfn-gs.acht li *,html body .mxfn-sh.mxfn-sh .mxfn-shb.mxfn-shb .mxfn-glas .mxfn-l li *,html body .mxfn-sh.mxfn-sh .mxfn-shb.mxfn-shb .mxfn-ab>div *,html body .mxfn-sh.mxfn-sh .mxfn-shb.mxfn-shb .mxfn-alt .mxk-card *,html body .mxfn-sh.mxfn-sh .mxfn-shb.mxfn-shb .mxfn-alt .mxbo-card *,html body .mxfn-sh.mxfn-sh .mxfn-shb.mxfn-shb .mxfn-alt .mxst-card *,html body .mxfn-sh.mxfn-sh .mxfn-shb.mxfn-shb .mxfn-alt .mxa-ber-sec *,html body .mxfn-sh.mxfn-sh .mxfn-shb.mxfn-shb .mxfn-d>summary *,html body .mxfn-sh.mxfn-sh .mxfn-shb.mxfn-shb .mxfn-wo .c *{color:#1a1530!important}
html body .mxfn-sh.mxfn-sh .mxfn-shb.mxfn-shb .mxfn-tabs{background:transparent!important;border-bottom:1px solid rgba(222,200,146,.35)!important;border-radius:0!important}
html body .mxfn-sh.mxfn-sh .mxfn-shb.mxfn-shb .mxfn-tabs button,html body .mxfn-sh.mxfn-sh .mxfn-shb.mxfn-shb .mxfn-tabs button:hover,html body .mxfn-sh.mxfn-sh .mxfn-shb.mxfn-shb .mxfn-tabs button:focus{background:linear-gradient(180deg,#15161c,#08090c)!important;border:1px solid rgba(222,200,146,.5)!important;color:#ebd38f!important}
html body .mxfn-sh.mxfn-sh .mxfn-shb.mxfn-shb .mxfn-tabs button.on,html body .mxfn-sh.mxfn-sh .mxfn-shb.mxfn-shb .mxfn-tabs button.on:hover,html body .mxfn-sh.mxfn-sh .mxfn-shb.mxfn-shb .mxfn-tabs button.on:focus{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#2a1c00!important;border-color:#dec892!important}
html body .mxfg .mxfg-sh.mxfg-sh .mxfg-b.mxfg-b .mxfn-mw,html body .mxfg .mxfg-sh.mxfg-sh .mxfg-b.mxfg-b .mxfn-tipp,html body .mxfg .mxfg-sh.mxfg-sh .mxfg-b.mxfg-b .mxfn-leer,html body .mxfg .mxfg-sh.mxfg-sh .mxfg-b.mxfg-b .mxfn-auf button,html body .mxfg .mxfg-sh.mxfg-sh .mxfg-b.mxfg-b .mxfn-auf li.leer,html body .mxfg .mxfg-sh.mxfg-sh .mxfg-b.mxfg-b .mxfn-gs.acht li,html body .mxfg .mxfg-sh.mxfg-sh .mxfg-b.mxfg-b .mxfn-glas .mxfn-l li,html body .mxfg .mxfg-sh.mxfg-sh .mxfg-b.mxfg-b .mxfn-ab>div,html body .mxfg .mxfg-sh.mxfg-sh .mxfg-b.mxfg-b .mxfn-alt .mxk-card,html body .mxfg .mxfg-sh.mxfg-sh .mxfg-b.mxfg-b .mxfn-alt .mxbo-card,html body .mxfg .mxfg-sh.mxfg-sh .mxfg-b.mxfg-b .mxfn-alt .mxst-card,html body .mxfg .mxfg-sh.mxfg-sh .mxfg-b.mxfg-b .mxfn-alt .mxa-ber-sec,html body .mxfg .mxfg-sh.mxfg-sh .mxfg-b.mxfg-b .mxfn-d>summary,html body .mxfg .mxfg-sh.mxfg-sh .mxfg-b.mxfg-b .mxfn-wo .c{background:#e2dac6!important;border:1px solid rgba(175,142,63,.55)!important;color:#1a1530!important}
html body .mxfg .mxfg-sh.mxfg-sh .mxfg-b.mxfg-b .mxfn-mw *,html body .mxfg .mxfg-sh.mxfg-sh .mxfg-b.mxfg-b .mxfn-tipp *,html body .mxfg .mxfg-sh.mxfg-sh .mxfg-b.mxfg-b .mxfn-leer *,html body .mxfg .mxfg-sh.mxfg-sh .mxfg-b.mxfg-b .mxfn-auf button *,html body .mxfg .mxfg-sh.mxfg-sh .mxfg-b.mxfg-b .mxfn-auf li.leer *,html body .mxfg .mxfg-sh.mxfg-sh .mxfg-b.mxfg-b .mxfn-gs.acht li *,html body .mxfg .mxfg-sh.mxfg-sh .mxfg-b.mxfg-b .mxfn-glas .mxfn-l li *,html body .mxfg .mxfg-sh.mxfg-sh .mxfg-b.mxfg-b .mxfn-ab>div *,html body .mxfg .mxfg-sh.mxfg-sh .mxfg-b.mxfg-b .mxfn-alt .mxk-card *,html body .mxfg .mxfg-sh.mxfg-sh .mxfg-b.mxfg-b .mxfn-alt .mxbo-card *,html body .mxfg .mxfg-sh.mxfg-sh .mxfg-b.mxfg-b .mxfn-alt .mxst-card *,html body .mxfg .mxfg-sh.mxfg-sh .mxfg-b.mxfg-b .mxfn-alt .mxa-ber-sec *,html body .mxfg .mxfg-sh.mxfg-sh .mxfg-b.mxfg-b .mxfn-d>summary *,html body .mxfg .mxfg-sh.mxfg-sh .mxfg-b.mxfg-b .mxfn-wo .c *{color:#1a1530!important}
html body .mxfg .mxfg-sh.mxfg-sh .mxfg-b.mxfg-b .mxfn-tabs{background:transparent!important;border-bottom:1px solid rgba(222,200,146,.35)!important;border-radius:0!important}
html body .mxfg .mxfg-sh.mxfg-sh .mxfg-b.mxfg-b .mxfn-tabs button,html body .mxfg .mxfg-sh.mxfg-sh .mxfg-b.mxfg-b .mxfn-tabs button:hover,html body .mxfg .mxfg-sh.mxfg-sh .mxfg-b.mxfg-b .mxfn-tabs button:focus{background:linear-gradient(180deg,#15161c,#08090c)!important;border:1px solid rgba(222,200,146,.5)!important;color:#ebd38f!important}
html body .mxfg .mxfg-sh.mxfg-sh .mxfg-b.mxfg-b .mxfn-tabs button.on,html body .mxfg .mxfg-sh.mxfg-sh .mxfg-b.mxfg-b .mxfn-tabs button.on:hover,html body .mxfg .mxfg-sh.mxfg-sh .mxfg-b.mxfg-b .mxfn-tabs button.on:focus{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#2a1c00!important;border-color:#dec892!important}
/* 1.573.32 Fortschritt/Meine Woche: Abschnitte als Sand-Karten, groessere Schrift, Zusammenhaenge lesbar */
html body .mxfn-sh.mxfn-sh .mxfn-shb.mxfn-shb .mxfn-gs.gut li{background:#e2dac6!important;border:1px solid rgba(175,142,63,.55)!important;border-left:5px solid #af8e3f!important;color:#1a1530!important}
html body .mxfn-sh.mxfn-sh .mxfn-shb.mxfn-shb .mxfn-gs li *{color:#1a1530!important}
html body .mxfn-sh.mxfn-sh .mxfn-shb.mxfn-shb .mxfn-s.mxfn-s{background:#e2dac6!important;border:1px solid rgba(175,142,63,.5)!important;border-radius:16px;padding:14px 16px!important;margin:0 0 14px!important}
html body .mxfn-sh.mxfn-sh .mxfn-shb.mxfn-shb .mxfn-s.mxfn-s *{color:#1a1530!important}
html body .mxfn-sh.mxfn-sh .mxfn-shb.mxfn-shb .mxfn-s.mxfn-s>h4{font-size:17px!important;border-left:5px solid #af8e3f!important;margin:0 0 10px!important}
html body .mxfn-sh.mxfn-sh .mxfn-shb.mxfn-shb .mxfn-s.mxfn-s .mxfn-h,html body .mxfn-sh.mxfn-sh .mxfn-shb.mxfn-shb .mxfn-s.mxfn-s small{color:#4a4630!important;font-size:14px!important}
html body .mxfn-sh.mxfn-sh .mxfn-shb.mxfn-shb .mxfn-s.mxfn-s .mxfn-b,html body .mxfn-sh.mxfn-sh .mxfn-shb.mxfn-shb .mxfn-s.mxfn-s .mxfn-zb b,html body .mxfn-sh.mxfn-sh .mxfn-shb.mxfn-shb .mxfn-s.mxfn-s .mxfn-fort b{font-size:15px!important}
html body .mxfn-sh.mxfn-sh .mxfn-shb.mxfn-shb .mxfn-s.mxfn-s .mxfn-z>div,html body .mxfn-sh.mxfn-sh .mxfn-shb.mxfn-shb .mxfn-s.mxfn-s .mxfn-zk,html body .mxfn-sh.mxfn-sh .mxfn-shb.mxfn-shb .mxfn-s.mxfn-s .mxfn-zy,html body .mxfn-sh.mxfn-sh .mxfn-shb.mxfn-shb .mxfn-s.mxfn-s .mxfn-d,html body .mxfn-sh.mxfn-sh .mxfn-shb.mxfn-shb .mxfn-s.mxfn-s .mxfn-ez>div,html body .mxfn-sh.mxfn-sh .mxfn-shb.mxfn-shb .mxfn-s.mxfn-s .mxfn-zb,html body .mxfn-sh.mxfn-sh .mxfn-shb.mxfn-shb .mxfn-s.mxfn-s .mxfn-gs li,html body .mxfn-sh.mxfn-sh .mxfn-shb.mxfn-shb .mxfn-s.mxfn-s .mxfn-ab>div,html body .mxfn-sh.mxfn-sh .mxfn-shb.mxfn-shb .mxfn-s.mxfn-s .mxfn-mw,html body .mxfn-sh.mxfn-sh .mxfn-shb.mxfn-shb .mxfn-s.mxfn-s .mxfn-tipp,html body .mxfn-sh.mxfn-sh .mxfn-shb.mxfn-shb .mxfn-s.mxfn-s .mxfn-br,html body .mxfn-sh.mxfn-sh .mxfn-shb.mxfn-shb .mxfn-s.mxfn-s .mxfn-satz,html body .mxfn-sh.mxfn-sh .mxfn-shb.mxfn-shb .mxfn-s.mxfn-s .mxfn-t,html body .mxfn-sh.mxfn-sh .mxfn-shb.mxfn-shb .mxfn-s.mxfn-s .mxfn-wo .c,html body .mxfn-sh.mxfn-sh .mxfn-shb.mxfn-shb .mxfn-s.mxfn-s .mxfn-vg,html body .mxfn-sh.mxfn-sh .mxfn-shb.mxfn-shb .mxfn-s.mxfn-s .mxfn-d>summary{background:#f1ede4!important;border-color:rgba(175,142,63,.4)!important}
html body .mxfn-sh.mxfn-sh .mxfn-shb.mxfn-shb .mxfn-s.mxfn-s .mxfn-sa u{background:linear-gradient(180deg,#c49a3a,#8a6a1e)!important}
html body .mxfn-sh.mxfn-sh .mxfn-shb.mxfn-shb .mxfn-s.mxfn-s .mxfn-sa i,html body .mxfn-sh.mxfn-sh .mxfn-shb.mxfn-shb .mxfn-s.mxfn-s .mxfn-fort i,html body .mxfn-sh.mxfn-sh .mxfn-shb.mxfn-shb .mxfn-s.mxfn-s .mxfn-zb i,html body .mxfn-sh.mxfn-sh .mxfn-shb.mxfn-shb .mxfn-s.mxfn-s .mxfn-b i{background:rgba(26,21,48,.12)!important}
html body .mxfg .mxfg-sh.mxfg-sh .mxfg-b.mxfg-b .mxfn-gs.gut li{background:#e2dac6!important;border:1px solid rgba(175,142,63,.55)!important;border-left:5px solid #af8e3f!important;color:#1a1530!important}
html body .mxfg .mxfg-sh.mxfg-sh .mxfg-b.mxfg-b .mxfn-gs li *{color:#1a1530!important}
html body .mxfg .mxfg-sh.mxfg-sh .mxfg-b.mxfg-b .mxfn-s.mxfn-s{background:#e2dac6!important;border:1px solid rgba(175,142,63,.5)!important;border-radius:16px;padding:14px 16px!important;margin:0 0 14px!important}
html body .mxfg .mxfg-sh.mxfg-sh .mxfg-b.mxfg-b .mxfn-s.mxfn-s *{color:#1a1530!important}
html body .mxfg .mxfg-sh.mxfg-sh .mxfg-b.mxfg-b .mxfn-s.mxfn-s>h4{font-size:17px!important;border-left:5px solid #af8e3f!important;margin:0 0 10px!important}
html body .mxfg .mxfg-sh.mxfg-sh .mxfg-b.mxfg-b .mxfn-s.mxfn-s .mxfn-h,html body .mxfg .mxfg-sh.mxfg-sh .mxfg-b.mxfg-b .mxfn-s.mxfn-s small{color:#4a4630!important;font-size:14px!important}
html body .mxfg .mxfg-sh.mxfg-sh .mxfg-b.mxfg-b .mxfn-s.mxfn-s .mxfn-b,html body .mxfg .mxfg-sh.mxfg-sh .mxfg-b.mxfg-b .mxfn-s.mxfn-s .mxfn-zb b,html body .mxfg .mxfg-sh.mxfg-sh .mxfg-b.mxfg-b .mxfn-s.mxfn-s .mxfn-fort b{font-size:15px!important}
html body .mxfg .mxfg-sh.mxfg-sh .mxfg-b.mxfg-b .mxfn-s.mxfn-s .mxfn-z>div,html body .mxfg .mxfg-sh.mxfg-sh .mxfg-b.mxfg-b .mxfn-s.mxfn-s .mxfn-zk,html body .mxfg .mxfg-sh.mxfg-sh .mxfg-b.mxfg-b .mxfn-s.mxfn-s .mxfn-zy,html body .mxfg .mxfg-sh.mxfg-sh .mxfg-b.mxfg-b .mxfn-s.mxfn-s .mxfn-d,html body .mxfg .mxfg-sh.mxfg-sh .mxfg-b.mxfg-b .mxfn-s.mxfn-s .mxfn-ez>div,html body .mxfg .mxfg-sh.mxfg-sh .mxfg-b.mxfg-b .mxfn-s.mxfn-s .mxfn-zb,html body .mxfg .mxfg-sh.mxfg-sh .mxfg-b.mxfg-b .mxfn-s.mxfn-s .mxfn-gs li,html body .mxfg .mxfg-sh.mxfg-sh .mxfg-b.mxfg-b .mxfn-s.mxfn-s .mxfn-ab>div,html body .mxfg .mxfg-sh.mxfg-sh .mxfg-b.mxfg-b .mxfn-s.mxfn-s .mxfn-mw,html body .mxfg .mxfg-sh.mxfg-sh .mxfg-b.mxfg-b .mxfn-s.mxfn-s .mxfn-tipp,html body .mxfg .mxfg-sh.mxfg-sh .mxfg-b.mxfg-b .mxfn-s.mxfn-s .mxfn-br,html body .mxfg .mxfg-sh.mxfg-sh .mxfg-b.mxfg-b .mxfn-s.mxfn-s .mxfn-satz,html body .mxfg .mxfg-sh.mxfg-sh .mxfg-b.mxfg-b .mxfn-s.mxfn-s .mxfn-t,html body .mxfg .mxfg-sh.mxfg-sh .mxfg-b.mxfg-b .mxfn-s.mxfn-s .mxfn-wo .c,html body .mxfg .mxfg-sh.mxfg-sh .mxfg-b.mxfg-b .mxfn-s.mxfn-s .mxfn-vg,html body .mxfg .mxfg-sh.mxfg-sh .mxfg-b.mxfg-b .mxfn-s.mxfn-s .mxfn-d>summary{background:#f1ede4!important;border-color:rgba(175,142,63,.4)!important}
html body .mxfg .mxfg-sh.mxfg-sh .mxfg-b.mxfg-b .mxfn-s.mxfn-s .mxfn-sa u{background:linear-gradient(180deg,#c49a3a,#8a6a1e)!important}
html body .mxfg .mxfg-sh.mxfg-sh .mxfg-b.mxfg-b .mxfn-s.mxfn-s .mxfn-sa i,html body .mxfg .mxfg-sh.mxfg-sh .mxfg-b.mxfg-b .mxfn-s.mxfn-s .mxfn-fort i,html body .mxfg .mxfg-sh.mxfg-sh .mxfg-b.mxfg-b .mxfn-s.mxfn-s .mxfn-zb i,html body .mxfg .mxfg-sh.mxfg-sh .mxfg-b.mxfg-b .mxfn-s.mxfn-s .mxfn-b i{background:rgba(26,21,48,.12)!important}
/* 1.573.33 Fortschritt-Fenster: Zurueck-Knopf */
html body .mxfg .mxfg-k .mxfg-zr{flex:none;padding:7px 12px;border-radius:999px;border:1px solid #dec892;background:linear-gradient(180deg,#ebd38f,#d1ab56);color:#2a1c00;font:800 13.5px/1.2 inherit;cursor:pointer;white-space:nowrap}
html body .mxfg .mxfg-k .mxfg-zr[hidden]{display:none}
html body .mxfg .mxfg-k b{flex:1;min-width:0}
/* 1.573.34 Talk & Austausch: Schwarz/Gold, Inhalt in Sand */
html body .mxtk.mxtk{--tk:#af8e3f;--tkd:#1a1530;--tkp:#e2dac6;--tkm:rgba(175,142,63,.5);background:linear-gradient(165deg,rgba(255,255,255,.06),rgba(255,255,255,0) 32%),linear-gradient(180deg,#0b0b0f,#020203)!important;border:1px solid #dec892!important;box-shadow:0 0 8px rgba(222,200,146,.3),0 0 20px rgba(222,200,146,.08)!important;color:#f1ede4}
html body .mxtk.mxtk .mxtk-kopf{background:transparent!important;border-bottom:1px solid rgba(222,200,146,.35)}
html body .mxtk.mxtk .mxtk-kopf h2{color:#ebd38f!important}
html body .mxtk.mxtk .mxtk-nb{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#2a1c00!important}
html body .mxtk.mxtk .mxtk-ddb,html body .mxtk.mxtk .mxtk-zu,html body .mxtk.mxtk .mxtk-me,html body .mxtk.mxtk .mxtk-b2,html body .mxtk.mxtk .mxtk-lb,html body .mxtk.mxtk .mxtk-o,html body .mxtk.mxtk .mxtk-ddl{background:#e2dac6!important;border:1px solid rgba(175,142,63,.6)!important;color:#1a1530!important}
html body .mxtk.mxtk .mxtk-ddn small{color:#7a5a12!important}
html body .mxtk.mxtk .mxtk-ddn b,html body .mxtk.mxtk .mxtk-on{color:#1a1530!important}
html body .mxtk.mxtk .mxtk-lb.on{background:#dccf9f!important;border-color:#af8e3f!important;color:#1a1530!important}
html body .mxtk.mxtk .mxtk-mh,html body .mxtk.mxtk .mxtk-mo>.mxtk-mh{background:linear-gradient(180deg,#15161c,#08090c)!important;border:1px solid rgba(222,200,146,.5)!important;color:#ebd38f!important}
html body .mxtk.mxtk .mxtk-mo.auf>.mxtk-mh{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#2a1c00!important;border-color:#dec892!important}
html body .mxtk.mxtk .mxtk-mo.auf>.mxtk-mh .mxtk-ddp{border-color:#2a1c00!important}
html body .mxtk.mxtk .mxtk-mh *{color:inherit}
html body .mxtk.mxtk .mxtk-mh .mxtk-oz{color:#1a1530!important}
html body .mxtk.mxtk .mxtk-b1:not(.rot){background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#2a1c00!important}
html body .mxtk.mxtk .mxtk-c{background:#e2dac6!important;border:1px solid rgba(175,142,63,.6)!important;color:#1a1530!important}
html body .mxtk.mxtk .mxtk-c.on{background:#dccf9f!important;border:2px solid #af8e3f!important}
html body .mxtk.mxtk .mxtk-c.n{border-color:#d1ab56!important;box-shadow:0 0 0 1px #d1ab56}
html body .mxtk.mxtk .mxtk-c1,html body .mxtk.mxtk .mxtk-c3,html body .mxtk.mxtk .mxtk-c1 em{color:#4a4630!important}
html body .mxtk.mxtk .mxtk-c1 b,html body .mxtk.mxtk .mxtk-c2{color:#1a1530!important}
html body .mxtk.mxtk .mxtk-neu{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#2a1c00!important}
html body .mxtk.mxtk .mxtk-d{background:#ece6d6!important;border:1px solid rgba(175,142,63,.6)!important;color:#1a1530}
html body .mxtk.mxtk .mxtk-dh,html body .mxtk.mxtk .mxtk-mn{background:#e2dac6!important;border-color:rgba(175,142,63,.4)!important}
html body .mxtk.mxtk .mxtk-dt,html body .mxtk.mxtk .mxtk-m,html body .mxtk.mxtk .mxtk-m b,html body .mxtk.mxtk .mxtk-tx,html body .mxtk.mxtk .mxtk-ah{color:#1a1530!important}
html body .mxtk.mxtk .mxtk-r{background:#e2dac6!important;color:#1a1530}
html body .mxtk.mxtk .mxtk-lab{color:#7a5a12!important}
html body .mxtk.mxtk .mxtk textarea,html body .mxtk.mxtk .mxtk select{background:#f1ede4!important;border:1px solid rgba(175,142,63,.6)!important;color:#1a1530!important}
html body .mxtk.mxtk .mxtk-msg,html body .mxtk.mxtk .mxtk-msg.f,html body .mxtk.mxtk .mxtk-fr{background:#e2dac6!important;border:1px solid rgba(175,142,63,.6)!important;color:#1a1530!important}
html body .mxtk.mxtk .mxtk-fr p{color:#1a1530!important}
html body .mxtk.mxtk .mxtk-leer,html body .mxtk.mxtk .mxtk-hint{color:#f1ede4!important;border-color:rgba(222,200,146,.5)!important}
/* 1.573.35 Mein Tag (Check In): Schwarz/Gold, Inhalt in Sand */
html body.mxum-s .mxdd-tabs{background:transparent!important;padding:0!important;border:0!important}
html body.mxum-s .mxdd-tabs button{background:linear-gradient(180deg,#15161c,#08090c)!important;color:#ebd38f!important;border:1px solid rgba(222,200,146,.5)!important}
html body.mxum-s .mxdd-tabs button.on{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#2a1c00!important;border-color:#dec892!important}
html body.mxum-s .mxln-bisher{background:linear-gradient(165deg,rgba(255,255,255,.06),rgba(255,255,255,0) 32%),linear-gradient(180deg,#0b0b0f,#020203)!important;border:1px solid #dec892!important;box-shadow:0 0 8px rgba(222,200,146,.25)!important;color:#f1ede4!important}
html body.mxum-s .mxln-bisher>summary b{color:#ebd38f!important}
html body.mxum-s .mxln-bisher>summary small,html body.mxum-s .mxln-bisher>summary>em{color:#f1ede4!important}
html body.mxum-s .mxci-r{background:#e2dac6!important;border:1px solid rgba(175,142,63,.6)!important;box-shadow:none!important}
html body.mxum-s .mxci-r.ok,html body.mxum-s .mxci-r.halb{background:#e2dac6!important}
html body.mxum-s .mxci-r.halb>.mxci-rk{background:linear-gradient(90deg,#dccf9f 0,#dccf9f 50%,transparent 50%)!important}
html body.mxum-s .mxci-r.auf{border-color:#af8e3f!important;box-shadow:0 0 0 1px #af8e3f!important}
html body.mxum-s .mxci-rk,html body.mxum-s .mxci-rt,html body.mxum-s .mxci-rt *,html body.mxum-s .mxci-r small{color:#1a1530!important}
html body.mxum-s .mxci-r small{color:#4a4630!important}
html body.mxum-s .mxci-ri,html body.mxum-s .mxci-r.halb .mxci-ri{background:#1a1530!important;color:#ebd38f!important}
html body.mxum-s .mxci-r.ok .mxci-ri{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#2a1c00!important}
html body.mxum-s .mxdd-zk{background:linear-gradient(165deg,rgba(255,255,255,.06),rgba(255,255,255,0) 32%),linear-gradient(180deg,#0b0b0f,#020203)!important;border:1px solid #dec892!important}
html body.mxum-s .mxdd-zk>h4{background:transparent!important;color:#ebd38f!important;border-bottom:1px solid rgba(222,200,146,.35)}
html body.mxum-s .mxdd-zc{background:#e2dac6!important;border:1px solid rgba(175,142,63,.6)!important;color:#1a1530!important}
html body.mxum-s .mxdd-zc .zn em{color:#1a1530!important}
html body.mxum-s .mxdd-zc .zs b{color:#7a5a12!important}
html body.mxum-s .mxdd-zc .zs small{color:#4a4630!important}
html body.mxum-s .mxdd-zc .zp{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#2a1c00!important}
html body.mxum-s .mxdd-zc .zg{color:#7a5a12!important}
html body.mxum-s .mxdd-next{background:linear-gradient(165deg,rgba(255,255,255,.06),rgba(255,255,255,0) 32%),linear-gradient(180deg,#0b0b0f,#020203)!important;border:1px solid #dec892!important;color:#f1ede4!important}
html body.mxum-s .mxdd-next small{color:#ebd38f!important}
html body.mxum-s .mxdd-pz{background:#e2dac6!important;border:1px solid rgba(175,142,63,.6)!important;color:#1a1530!important}
html body.mxum-s .mxdd-pz.on,html body.mxum-s .mxdd-pzi{background:#dccf9f!important;border-color:#af8e3f!important;color:#1a1530!important}
html body.mxum-s .mxdd-ft a{color:#ebd38f!important}
html body.mxum-s .mxdd-ft button.mxdd-zkb{background:linear-gradient(180deg,#15161c,#08090c)!important;border:1px solid #dec892!important;color:#ebd38f!important}
html body.mxum-s .mxdd-sb{background:linear-gradient(165deg,rgba(255,255,255,.06),rgba(255,255,255,0) 32%),linear-gradient(180deg,#0b0b0f,#020203)!important;border-bottom:1px solid rgba(222,200,146,.35)!important}
html body.mxum-s .mxdd-sb b{color:#ebd38f!important}
html body.mxum-s .mxdd-sb button{background:linear-gradient(180deg,#15161c,#08090c)!important;border:1px solid rgba(222,200,146,.5)!important;color:#ebd38f!important}
html body.mxum-s .mxdd-sb button.p{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#2a1c00!important}
html body.mxum-s .mxdd-zks,html body.mxum-s .mxdd-jb{background:linear-gradient(165deg,rgba(255,255,255,.06),rgba(255,255,255,0) 32%),linear-gradient(180deg,#0b0b0f,#020203)!important;border:1px solid #dec892!important;color:#f1ede4!important}
html body.mxum-s .mxdd-zkh{background:transparent!important;border-bottom:1px solid rgba(222,200,146,.35)}
html body.mxum-s .mxdd-zkh b,html body.mxum-s .mxdd-jb b{color:#ebd38f!important}
html body.mxum-s .mxdd-jb label{color:#f1ede4!important}
html body.mxum-s .mxdd-jb textarea{background:#f1ede4!important;border:1px solid rgba(175,142,63,.6)!important;color:#1a1530!important}
html body.mxum-s .mxdd-zko,html body.mxum-s .mxdd-jm{background:rgba(0,0,0,.9)!important}
/* 1.573.36 Zaehler einstellen (Fenster aus Mein Tag): Schwarz/Gold, Inhalt in Sand */
html body .mxdd-zko{background:rgba(0,0,0,.9)!important}
html body .mxdd-zko .mxdd-zks.mxdd-zks{background:linear-gradient(165deg,rgba(255,255,255,.06),rgba(255,255,255,0) 32%),linear-gradient(180deg,#0b0b0f,#020203)!important;border:1px solid #dec892!important;color:#f1ede4!important}
html body .mxdd-zko .mxdd-zks.mxdd-zks .mxdd-zkh{background:transparent!important;border-bottom:1px solid rgba(222,200,146,.35)!important}
html body .mxdd-zko .mxdd-zks.mxdd-zks .mxdd-zkh b{color:#ebd38f!important}
html body .mxdd-zko .mxdd-zks.mxdd-zks .mxdd-zkh button{background:linear-gradient(180deg,#15161c,#08090c)!important;border:1px solid rgba(222,200,146,.5)!important;color:#ebd38f!important}
html body .mxdd-zko .mxdd-zks.mxdd-zks .mxdd-zkb2{background:#ece6d6!important;margin:12px;border-radius:16px;color:#1a1530!important}
html body .mxdd-zko .mxdd-zks.mxdd-zks .mxdd-zkb2 :is(p,span,b,small,label,h3,h4,li,em){color:#1a1530!important}
html body .mxdd-zko .mxdd-zks.mxdd-zks .mxdd-zkb2 .mxk-card,html body .mxdd-zko .mxdd-zks.mxdd-zks .mxdd-zkb2 .mxse-d{background:#f1ede4!important;border:1px solid rgba(175,142,63,.5)!important}
html body .mxdd-zko .mxdd-zks.mxdd-zks .mxse-zt,html body .mxdd-zko .mxdd-zks.mxdd-zks .mxse-tabs{background:transparent!important;padding:0!important}
html body .mxdd-zko .mxdd-zks.mxdd-zks .mxse-zt button,html body .mxdd-zko .mxdd-zks.mxdd-zks .mxse-tabs button{background:linear-gradient(180deg,#15161c,#08090c)!important;border:1px solid rgba(222,200,146,.5)!important;color:#ebd38f!important}
html body .mxdd-zko .mxdd-zks.mxdd-zks .mxse-zt button.on,html body .mxdd-zko .mxdd-zks.mxdd-zks .mxse-tabs button.on{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#2a1c00!important;border-color:#dec892!important}
html body .mxdd-zko .mxdd-zks.mxdd-zks .mxse-zp .mxfz-zf label{background:#f1ede4!important;border:1px solid rgba(175,142,63,.5)!important;color:#1a1530!important}
html body .mxdd-zko .mxdd-zks.mxdd-zks .mxdd-zkm{color:#1a1530!important}
/* 1.573.37 Link Zaehler einstellen (Konto) */
html body .mxdd .mxdd-ft a.mxdd-zkb{display:inline-flex;align-items:center;min-height:44px;padding:0 16px;border-radius:999px;border:1px solid #dec892!important;background:linear-gradient(180deg,#15161c,#08090c)!important;color:#ebd38f!important;font-weight:800;text-decoration:none}
/* 1.573.39 Finden & Verstehen (Suche + Fragen): Schwarz/Gold, Formulare und Treffer in Sand */
html body #mxfv-ov#mxfv-ov{--fc:#dec892;background:rgba(0,0,0,.88)!important}
html body #mxfv-ov#mxfv-ov .mxfv-c{background:linear-gradient(165deg,rgba(255,255,255,.06),rgba(255,255,255,0) 32%),linear-gradient(180deg,#0b0b0f,#020203)!important;border:1px solid #dec892!important;color:#f1ede4!important}
html body #mxfv-ov#mxfv-ov .mxfv-k{background:transparent!important;border-bottom:1px solid rgba(222,200,146,.35)!important;color:#ebd38f!important}
html body #mxfv-ov#mxfv-ov .mxfv-k b{color:#ebd38f!important}html body #mxfv-ov#mxfv-ov .mxfv-k small{color:#f1ede4!important}
html body #mxfv-ov#mxfv-ov .mxfv-cl{background:linear-gradient(180deg,#15161c,#08090c)!important;border:1px solid rgba(222,200,146,.5)!important;color:#ebd38f!important}
html body #mxfv-ov#mxfv-ov .mxfv-tabs button{background:linear-gradient(180deg,#15161c,#08090c)!important;border:1px solid rgba(222,200,146,.5)!important;color:#ebd38f!important}
html body #mxfv-ov#mxfv-ov .mxfv-tabs button.on{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#2a1c00!important;border-color:#dec892!important}
html body #mxfv-ov#mxfv-ov form.mxfv-f input.mxfv-q,html body #mxfv-ov#mxfv-ov .mxfv-fq,html body #mxfv-ov#mxfv-ov .mxfv-fl select,html body #mxfv-ov#mxfv-ov .mxfv-dr input,html body #mxfv-ov#mxfv-ov .mxfv-p textarea,html body #mxfv-ov#mxfv-ov .mxfv-p input[type=text]{background:#f1ede4!important;border:1px solid #af8e3f!important;color:#1a1530!important}
html body #mxfv-ov#mxfv-ov .mxfv-q::placeholder,html body #mxfv-ov#mxfv-ov .mxfv-fq::placeholder{color:#6b6450!important}
html body #mxfv-ov#mxfv-ov form.mxfv-f button.mxfv-go,html body #mxfv-ov#mxfv-ov .mxfv-fgo{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#2a1c00!important;border:0!important}
html body #mxfv-ov#mxfv-ov .mxfv-fl span,html body #mxfv-ov#mxfv-ov .mxfv-dr span,html body #mxfv-ov#mxfv-ov .mxfv-st p,html body #mxfv-ov#mxfv-ov .mxfv-v,html body #mxfv-ov#mxfv-ov .mxfv-fh,html body #mxfv-ov#mxfv-ov .mxfv-n span{color:#ebd38f!important}
html body #mxfv-ov#mxfv-ov .mxfv-v b,html body #mxfv-ov#mxfv-ov .mxfv-fh b{color:#f1ede4!important}
html body #mxfv-ov#mxfv-ov .mxfv-ch{background:#e2dac6!important;border:1px solid #af8e3f!important;color:#1a1530!important}
html body #mxfv-ov#mxfv-ov .mxfv-g{background:linear-gradient(180deg,#15161c,#08090c)!important;border:1px solid rgba(222,200,146,.6)!important}
html body #mxfv-ov#mxfv-ov .mxfv-g h4{background:transparent!important;color:#ebd38f!important;border-bottom:1px solid rgba(222,200,146,.35)}
html body #mxfv-ov#mxfv-ov .mxfv-g h4 em{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#2a1c00!important}
html body #mxfv-ov#mxfv-ov .mxfv-i,html body #mxfv-ov#mxfv-ov .mxfv-ak{background:#e2dac6!important;border:1px solid rgba(175,142,63,.6)!important}
html body #mxfv-ov#mxfv-ov .mxfv-i *,html body #mxfv-ov#mxfv-ov .mxfv-ak *{color:#1a1530!important}
html body #mxfv-ov#mxfv-ov .mxfv-i .mxfv-d,html body #mxfv-ov#mxfv-ov .mxfv-i a.mxfv-o{color:#7a5a12!important}
html body #mxfv-ov#mxfv-ov .mxfv-t{background:#dccf9f!important;border:1px solid #af8e3f!important}
html body #mxfv-ov#mxfv-ov .mxfv-mb{border:1px dashed #dec892!important;color:#ebd38f!important}
html body #mxfv-ov#mxfv-ov .mxfv-leg{border:1px dashed rgba(222,200,146,.6)!important;color:#f1ede4!important}
html body #mxfv-ov#mxfv-ov .mxfv-fr{color:#f1ede4!important}
/* 1.574.1 Kopf-Knoepfe BaseCamp / Mentor Portal: kein Blau/Lila mehr */
html body .mxa.mxn.mxn-t.mxn-t .mxn-kopf .mxn-bm button[data-v]:not(.on),html body .mxa.mxn.mxn-t.mxn-t .mxn-kopf .mxn-bm button[data-v="b"]:not(.on),html body .mxa.mxn.mxn-t.mxn-t .mxn-kopf .mxn-bm button[data-v="m"]:not(.on){background:linear-gradient(180deg,#15161c,#08090c)!important;border:1px solid #dec892!important;color:#ebd38f!important;box-shadow:0 0 8px rgba(222,200,146,.25)!important}
html body .mxa.mxn.mxn-t.mxn-t .mxn-kopf .mxn-bm button[data-v].on,html body .mxa.mxn.mxn-t.mxn-t .mxn-kopf .mxn-bm button[data-v="b"].on,html body .mxa.mxn.mxn-t.mxn-t .mxn-kopf .mxn-bm button[data-v="m"].on{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#2a1c00!important;border:1px solid #dec892!important;box-shadow:0 0 8px rgba(222,200,146,.3)!important}
/* 1.574.2 Menue-Fenster BaseCamp / Atlas / Tools / Mentor Portal und Labor: Schwarz/Gold */
html body .mxum-ov .mxum-bg,html body .mxl-ov .mxl-bg{background:rgba(0,0,0,.82)!important}
html body .mxum-ov .mxum-sh.mxum-sh{background:linear-gradient(165deg,rgba(255,255,255,.06),rgba(255,255,255,0) 32%),linear-gradient(180deg,#0b0b0f,#020203)!important;border:1px solid #dec892!important;box-shadow:0 0 8px rgba(222,200,146,.3),0 0 24px rgba(0,0,0,.6)!important;color:#f1ede4!important}
html body .mxum-ov .mxum-sh.mxum-sh h3{background:transparent!important;color:#ebd38f!important;border-bottom:1px solid rgba(222,200,146,.35)!important}
html body .mxum-ov .mxum-sh.mxum-sh .mxum-x{background:linear-gradient(180deg,#15161c,#08090c)!important;border:1px solid rgba(222,200,146,.5)!important;color:#ebd38f!important}
html body .mxum-ov .mxum-sh.mxum-sh .mxum-zur{border:1px solid #dec892!important;color:#ebd38f!important}
html body .mxum-ov .mxum-sh.mxum-sh .mxum-t.mxum-t{background:linear-gradient(180deg,#15161c,#08090c)!important;border:1px solid rgba(222,200,146,.5)!important;box-shadow:none!important}
html body .mxum-ov .mxum-sh.mxum-sh .mxum-t b{color:#f1ede4!important}html body .mxum-ov .mxum-sh.mxum-sh .mxum-t small{color:#d6cdb4!important}html body .mxum-ov .mxum-sh.mxum-sh .mxum-t u{color:#ebd38f!important}
html body .mxum-ov .mxum-sh.mxum-sh .mxum-t i{filter:none}
html body .mxl-ov .mxl-sh.mxl-sh{background:linear-gradient(165deg,rgba(255,255,255,.06),rgba(255,255,255,0) 32%),linear-gradient(180deg,#0b0b0f,#020203)!important;border:1px solid #dec892!important;box-shadow:0 0 8px rgba(222,200,146,.3),0 0 24px rgba(0,0,0,.6)!important;color:#f1ede4!important}
html body .mxl-ov .mxl-sh.mxl-sh h3{color:#ebd38f!important}html body .mxl-ov .mxl-sh.mxl-sh p{color:#d6cdb4!important}
html body .mxl-ov .mxl-sh.mxl-sh .mxl-x{background:linear-gradient(180deg,#15161c,#08090c)!important;border:1px solid rgba(222,200,146,.5)!important;color:#ebd38f!important}
html body .mxl-ov .mxl-sh.mxl-sh .mxl-t.mxl-t{background:linear-gradient(180deg,#15161c,#08090c)!important;border:1px solid rgba(222,200,146,.55)!important;box-shadow:none!important}
html body .mxl-ov .mxl-sh.mxl-sh .mxl-ta b{background:transparent!important;color:#ebd38f!important;border-bottom:1px solid rgba(222,200,146,.3)!important}
html body .mxl-ov .mxl-sh.mxl-sh .mxl-in,html body .mxl-ov .mxl-sh.mxl-sh .mxl-in span{background:transparent!important;color:#f1ede4!important}
html body .mxl-ov .mxl-sh.mxl-sh .mxl-in small{color:#d6cdb4!important}html body .mxl-ov .mxl-sh.mxl-sh .mxl-in small.ok{color:#ebd38f!important}
html body .mxl-ov .mxl-sh.mxl-sh .mxl-p.mxl-p{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#2a1c00!important;border:0!important}
/* 1.574.3 Labor: goldene Balken */
html body .mxl-ov .mxl-sh.mxl-sh .mxl-ta b{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#2a1c00!important;border-bottom:0!important;border-radius:14px 14px 0 0!important}
html body .mxl-ov .mxl-sh.mxl-sh .mxl-t.mxl-t{overflow:hidden!important;border-color:#dec892!important}
html body .mxl-ov .mxl-sh.mxl-sh .mxl-x{display:flex!important;align-items:center;justify-content:center;padding:0!important;line-height:1!important}
/* 1.574.4 52 Wochen + Relax: Schwarz/Gold, Inhalt in Sand */
html body .mxco .mxco-hk.mxco-hk{background:linear-gradient(165deg,rgba(255,255,255,.06),rgba(255,255,255,0) 32%),linear-gradient(180deg,#0b0b0f,#020203)!important;border:1px solid #dec892!important;box-shadow:0 0 8px rgba(222,200,146,.25)!important}
html body .mxco .mxco-hk .mxco-hb{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#2a1c00!important}
html body .mxco .mxco-hk .mxco-hb .mxk-small,html body .mxco .mxco-hk .mxco-hb b{color:#2a1c00!important}
html body .mxco .mxco-hk .mxco-wb{background:linear-gradient(180deg,#15161c,#08090c)!important;color:#ebd38f!important;border:1px solid #2a1c00!important}
html body .mxco .mxco-hk .mxco-hbd,html body .mxco .mxco-hk .mxco-hkt{background:transparent!important;color:#f1ede4!important}
html body .mxco .mxco-hk .mxk-bar{background:rgba(255,255,255,.14)!important}
html body .mxco .mxco-hk .mxk-bar>*{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important}
html body .mxco .mxco-3.mxco-3{background:#ece6d6!important;border:1px solid #af8e3f!important;color:#1a1530!important}
html body .mxco .mxco-3 .mxco-ch,html body .mxco .mxco .mxco-zwei2 .mxco-bh,html body .mxco .mxco-zwei2 .mxco-bh{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#2a1c00!important}
html body .mxco .mxco-3 .mxco-3p,html body .mxco .mxco-3 .mxco-3p *{color:#1a1530!important}
html body .mxco .mxco-3 .mxco-3t button{background:linear-gradient(180deg,#15161c,#08090c)!important;border:1px solid #dec892!important;color:#ebd38f!important}
html body .mxco .mxco-3 .mxco-3t button.is-on{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#2a1c00!important}
html body .mxco .mxco-zwei2>div:last-child>.mxk-card{background:#ece6d6!important;border:1px solid #af8e3f!important}
html body .mxco .mxco-zwei2>div:last-child>.mxk-card :is(p,label,span,small){color:#1a1530!important}
html body .mxco .mxco-zwei2 textarea{background:#f1ede4!important;border:1px solid #af8e3f!important;color:#1a1530!important}
html body .mxco .mxco-zwei2 .mxk-btn:not(.mxk-btn2){background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;border-color:#dec892!important;color:#2a1c00!important}
html body .mxco .mxco-zwei2 .mxk-btn.mxk-btn2,html body .mxco .mxco-zwei2 .mxco-tbb{background:linear-gradient(180deg,#15161c,#08090c)!important;border:1px solid #dec892!important;color:#ebd38f!important}
html body .mxco .mxco-vs.mxco-vs,html body .mxco .mxco-weiter.mxco-weiter{background:#ece6d6!important;border:1px solid #af8e3f!important}
html body .mxco .mxco-vs :is(p,b,small,span),html body .mxco .mxco-weiter :is(p,b,small,span){color:#1a1530!important}
html body .mxco .mxco-vs .mxk-btn:not(.mxk-btn2){background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#2a1c00!important;border-color:#dec892!important}
html body .mxco .mxco-vs .mxk-btn.mxk-btn2{background:linear-gradient(180deg,#15161c,#08090c)!important;color:#ebd38f!important;border:1px solid #dec892!important}
html body .mxrx .mxrx-in.mxrx-in{background:linear-gradient(165deg,rgba(255,255,255,.06),rgba(255,255,255,0) 32%),linear-gradient(180deg,#0b0b0f,#020203)!important;border:1px solid #dec892!important;box-shadow:0 0 8px rgba(222,200,146,.25)!important}
html body .mxrx .mxrx-in .mxrx-ew,html body .mxrx .mxrx-in h2{color:#ebd38f!important}html body .mxrx .mxrx-in .mxrx-sub,html body .mxrx .mxrx-in p.mxrx-tx{color:#f1ede4!important}
html body .mxrx .mxrx-is>div{background:linear-gradient(180deg,#15161c,#08090c)!important;border:1px solid rgba(222,200,146,.5)!important}
html body .mxrx .mxrx-is i{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#2a1c00!important}html body .mxrx .mxrx-is b{color:#f1ede4!important}html body .mxrx .mxrx-is small{color:#d6cdb4!important}
html body .mxrx a.mxrx-pk.mxrx-pk{background:linear-gradient(180deg,#15161c,#08090c)!important;border:1px solid #dec892!important}
html body .mxrx a.mxrx-pk b,html body .mxrx a.mxrx-pk .mxrx-tt b{color:#ebd38f!important;-webkit-text-fill-color:#ebd38f!important}
html body .mxrx a.mxrx-pk small,html body .mxrx a.mxrx-pk .mxrx-tt small{color:#f1ede4!important;-webkit-text-fill-color:#f1ede4!important}
html body .mxrx a.mxrx-pk.on{box-shadow:0 0 0 1px #dec892!important}
html body .mxrx a.mxrx-pk.on:after{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#2a1c00!important}
html body .mxrx .mxrx-p.mxrx-p{background:#ece6d6!important;border:1px solid #af8e3f!important}
html body .mxrx .mxrx-ph{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#2a1c00!important}
html body .mxrx .mxrx-pb .mxk-card{background:#f1ede4!important;border:1px solid rgba(175,142,63,.5)!important;color:#1a1530!important}
html body .mxrx .mxrx-pb .mxk-card>h3,html body .mxrx .mxrx .mxrx-pb .mxk-card>h3.mxz-wl{color:#7a5a12!important}
html body .mxrx .mxrx-pb .mxk-card :is(p,b,span,label,small,li){color:#1a1530!important}
html body .mxrx .mxrx-p .mxk-btn:not(.mxk-btn2){background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;border-color:#dec892!important;color:#2a1c00!important}
html body .mxrx .mxrx-p .mxk-btn.mxk-btn2{background:linear-gradient(180deg,#15161c,#08090c)!important;border:1px solid #dec892!important;color:#ebd38f!important}
html body .mxrx .mxrx-modi button{background:#f1ede4!important;border:1px solid #af8e3f!important;color:#1a1530!important}
html body .mxrx .mxrx-p[data-p=atem] .mxat-bx{background:#f1ede4!important;border-color:#af8e3f!important}
/* 1.574.5 Bisherige-Eintraege-Knopf lesbar, Empfehlung (Dazu passt) in Sand */
html body .mxco .mxco-zwei2 .mxco-tbb.mxco-tbb,html body .mxco .mxco-zwei2 .mxco-tbb *{color:#ebd38f!important;-webkit-text-fill-color:#ebd38f!important}
html body .mxem-k.mxem-k{background:#ece6d6!important;border:1px solid #af8e3f!important;box-shadow:none!important;color:#1a1530!important}
html body .mxem-k .la{color:#7a5a12!important}html body .mxem-k .na,html body .mxem-k .sa{color:#1a1530!important}
html body .mxem-k a.kn,html body .mxem-b a.kn{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#2a1c00!important}
html body p.mxem-z.mxem-z{background:#ece6d6!important;color:#1a1530!important}
/* 1.574.6 Meine bisherigen Eintraege (Verlauf-Liste): Schwarz/Gold, Inhalt in Sand */
html body .mxco-tbp.mxco-tbp{background:#ece6d6!important;border:1px solid #af8e3f!important;color:#1a1530!important}
html body .mxco-tbp>h3,html body .mxco-tbp .mxk-small{color:#1a1530!important}
html body .mxvl.mxvl{color:#1a1530!important}
html body .mxvl.mxvl .mxvl-kt button{background:linear-gradient(180deg,#15161c,#08090c)!important;border:1px solid #dec892!important;color:#ebd38f!important}
html body .mxvl.mxvl .mxvl-kt button.on{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#2a1c00!important;border-color:#dec892!important}
html body .mxvl.mxvl .mxvl-s input,html body .mxvl.mxvl .mxvl-sel{background:#f1ede4!important;border:1px solid #af8e3f!important;color:#1a1530!important}
html body .mxvl.mxvl .mxvl-s input:focus{border-color:#7a5a12!important}
html body .mxvl.mxvl .mxvl-rs{color:#7a5a12!important}
html body .mxvl.mxvl .mxvl-ans{border:1px solid #dec892!important;background:linear-gradient(180deg,#15161c,#08090c)!important}
html body .mxvl.mxvl .mxvl-ans button{background:transparent!important;color:#ebd38f!important}
html body .mxvl.mxvl .mxvl-ans button.on{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#2a1c00!important}
html body .mxvl.mxvl .mxvl-c{background:#f1ede4!important;border:1px solid rgba(175,142,63,.6)!important;color:#1a1530!important}
html body .mxvl.mxvl .mxvl-c:hover,html body .mxvl.mxvl .mxvl-c.on{border-color:#af8e3f!important}
html body .mxvl.mxvl .mxvl-c.on{background:#dccf9f!important;box-shadow:0 0 0 1px #af8e3f}
html body .mxvl.mxvl .mxvl-c2,html body .mxvl.mxvl .mxvl-hint,html body .mxvl.mxvl .mxvl-leer,html body .mxvl.mxvl .mxvl-pos,html body .mxvl.mxvl .mxvl-meta{color:#4a4630!important}
html body .mxvl.mxvl .mxvl-leer{background:#f1ede4!important;border:1px dashed #af8e3f!important}
html body .mxvl.mxvl .mxvl-rd.on{background:#f1ede4!important;border:1px solid #af8e3f!important}
html body .mxvl.mxvl .mxvl-rh{background:linear-gradient(180deg,#15161c,#08090c)!important;border-bottom:1px solid rgba(222,200,146,.4)!important}
html body .mxvl.mxvl .mxvl-rh .mxvl-pos{color:#ebd38f!important}
html body .mxvl.mxvl .mxvl-rh button{background:linear-gradient(180deg,#15161c,#08090c)!important;border:1px solid #dec892!important;color:#ebd38f!important}
html body .mxvl.mxvl .mxvl-rb,html body .mxvl.mxvl .mxvl-rb h3,html body .mxvl.mxvl .mxvl-tx{color:#1a1530!important}
html body .mxvl.mxvl .mxvl-rb a{color:#7a5a12!important}
html body .mxvl.mxvl .mxvl-d .mxco-actions button,html body .mxvl.mxvl .mxvl-d .mxco-actions a,html body .mxvl.mxvl .mxvl-d .mxco-actions .mxk-btn{background:linear-gradient(180deg,#15161c,#08090c)!important;border:1px solid #dec892!important;color:#ebd38f!important}
html body .mxvl.mxvl .mxvl-m,html body .mxvl.mxvl .mxvl-info{color:#1a1530!important}
/* 1.574.7 Medialitaet: Schwarz/Gold */
html body .mxme .mxme-ek.mxme-ek{background:linear-gradient(165deg,rgba(255,255,255,.06),rgba(255,255,255,0) 32%),linear-gradient(180deg,#0b0b0f,#020203)!important;border:1px solid #dec892!important;box-shadow:0 0 8px rgba(222,200,146,.25)!important}
html body .mxme .mxme-ek h2,html body .mxme .mxme-ra>h3.x{color:#ebd38f!important}
html body .mxme .mxme-ek .ut{color:#d6cdb4!important}html body .mxme .mxme-ek p,html body .mxme .mxme-ek li,html body .mxme .mxme-ek li *{color:#f1ede4!important}
html body .mxme .mxme-erf.mxme-erf{background:linear-gradient(180deg,#15161c,#08090c)!important;border:1px solid rgba(222,200,146,.5)!important}
html body .mxme .mxme-erf summary b{color:#ebd38f!important}html body .mxme .mxme-erf summary small,html body .mxme .mxme-erf .er b{color:#d6cdb4!important}
html body .mxme .mxme-erf .er,html body .mxme .mxme-erf .er span,html body .mxme .mxme-erf .le{color:#f1ede4!important}
html body .mxme .mxme-ht.mxme-ht{background:linear-gradient(180deg,#15161c,#08090c)!important;border:1px solid #dec892!important}
html body .mxme .mxme-ht small{color:#d6cdb4!important}html body .mxme .mxme-ht b,html body .mxme .mxme-ht em{color:#ebd38f!important}
html body .mxme .mxme-ra.mxme-ra{background:linear-gradient(165deg,rgba(255,255,255,.06),rgba(255,255,255,0) 32%),linear-gradient(180deg,#0b0b0f,#020203)!important;border:1px solid #dec892!important}
html body .mxme .mxme-ra>h3{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#2a1c00!important}
html body .mxme a.mxme-bk.mxme-bk,html body .mxme button.mxme-bk.mxme-bk,html body .mxme .mxme-bk.mxme-bk{background:linear-gradient(to right,rgba(222,200,146,.28) var(--p,0%),transparent var(--p,0%)),linear-gradient(180deg,#15161c,#08090c)!important;border:1px solid rgba(222,200,146,.6)!important}
html body .mxme .mxme-bk b{color:#ebd38f!important}html body .mxme .mxme-bk small{color:#f1ede4!important}html body .mxme .mxme-bk small.st{color:#ebd38f!important}
html body .mxme .mxme-bk .ok{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#2a1c00!important;box-shadow:0 0 0 2px #08090c!important}
html body .mxme .mxme-ut.mxme-ut{background:linear-gradient(180deg,#15161c,#08090c)!important;border:1px solid rgba(222,200,146,.5)!important;color:#f1ede4!important}
html body .mxme .mxme-ut b{color:#ebd38f!important}html body .mxme .mxme-ut :is(small,span,em){color:#f1ede4!important}
/* 1.574.8 Medialitaet: Karten (Popups) Schwarz/Gold, Inhalt in Sand */
html body .mxme-ov{background:rgba(0,0,0,.85)!important}
html body .mxme-ov .mxme-sh.mxme-sh{background:linear-gradient(165deg,rgba(255,255,255,.06),rgba(255,255,255,0) 32%),linear-gradient(180deg,#0b0b0f,#020203)!important;border:1px solid #dec892!important;box-shadow:0 0 8px rgba(222,200,146,.3)!important;color:#f1ede4!important}
html body .mxme-ov .mxme-sh.mxme-sh .mxme-kh{background:transparent!important;border-bottom:1px solid rgba(222,200,146,.35)!important}
html body .mxme-ov .mxme-sh.mxme-sh .mxme-kh b{color:#ebd38f!important}
html body .mxme-ov .mxme-sh.mxme-sh button.mxme-x,html body .mxme-ov .mxme-sh.mxme-sh button.mxme-zur{background:linear-gradient(180deg,#15161c,#08090c)!important;border:1px solid rgba(222,200,146,.5)!important;color:#ebd38f!important}
html body .mxme-ov .mxme-sh.mxme-sh .mxme-kb{background:#ece6d6!important;margin:12px;border-radius:16px;color:#1a1530!important}
html body .mxme-ov .mxme-sh.mxme-sh .mxme-kb :is(p,b,span,small,label,h4,h5,li,strong,summary,em){color:#1a1530!important}
html body .mxme-ov .mxme-sh.mxme-sh .mxme-meta span{background:#dccf9f!important;color:#2a1c00!important}
html body .mxme-ov .mxme-sh.mxme-sh .mxme-box,html body .mxme-ov .mxme-sh.mxme-sh .mxme-vf,html body .mxme-ov .mxme-sh.mxme-sh .mxme-qz,html body .mxme-ov .mxme-sh.mxme-sh button.mxme-ve{background:#f1ede4!important;border:1px solid rgba(175,142,63,.6)!important}
html body .mxme-ov .mxme-sh.mxme-sh .mxme-lb{background:#f1ede4!important;border:1px solid #af8e3f!important}
html body .mxme-ov .mxme-sh.mxme-sh .mxme-lb>h4{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#2a1c00!important}
html body .mxme-ov .mxme-sh.mxme-sh .mxme-lb>h4 span,html body .mxme-ov .mxme-sh.mxme-sh .mxme-lb>h4 *{color:#2a1c00!important}
html body .mxme-ov .mxme-sh.mxme-sh .mxme-lb summary,html body .mxme-ov .mxme-sh.mxme-sh .mxme-ve .k em,html body .mxme-ov .mxme-sh.mxme-sh .mxme-qz .z strong{color:#7a5a12!important}
html body .mxme-ov .mxme-sh.mxme-sh .mxme-lb details{border-bottom:1px solid rgba(175,142,63,.35)!important}
html body .mxme-ov .mxme-sh.mxme-sh button.mxme-ul{background:#f1ede4!important;border-top:1px solid rgba(175,142,63,.35)!important;color:#1a1530!important}
html body .mxme-ov .mxme-sh.mxme-sh .mxme-stu{color:#7a5a12!important}
html body .mxme-ov .mxme-sh.mxme-sh button.mxme-btn{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#2a1c00!important;border:0!important}
html body .mxme-ov .mxme-sh.mxme-sh button.mxme-b2{background:linear-gradient(180deg,#15161c,#08090c)!important;border:1px solid #dec892!important;color:#ebd38f!important}
html body .mxme-ov .mxme-sh.mxme-sh button.mxme-opt,html body .mxme-ov .mxme-sh.mxme-sh button.mxme-r{background:#f1ede4!important;border:1px solid #af8e3f!important;color:#1a1530!important}
html body .mxme-ov .mxme-sh.mxme-sh button.mxme-r.on{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#2a1c00!important;border-color:#dec892!important}
html body .mxme-ov .mxme-sh.mxme-sh textarea,html body .mxme-ov .mxme-sh.mxme-sh select,html body .mxme-ov .mxme-sh.mxme-sh input[type=search]{background:#f1ede4!important;border:1px solid #af8e3f!important;color:#1a1530!important}
html body .mxme-ov .mxme-sh.mxme-sh .mxme-bar{background:rgba(26,21,48,.15)!important}html body .mxme-ov .mxme-sh.mxme-sh .mxme-bar i{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important}html body .mxme-ov .mxme-sh.mxme-sh .mxme-bar u{background:#1a1530!important}
html body .mxme-ov .mxme-sh.mxme-sh .mxme-leer{background:#f1ede4!important;color:#4a4630!important}
html body .mxme-ov .mxme-sh.mxme-sh .mxme-msg{color:#8a1f17!important}html body .mxme-ov .mxme-sh.mxme-sh .mxme-msg.ok{color:#1f6a3a!important}
/* 1.574.9 Admin/Settings: aufklappbare Zeilen (details/summary) auf Schwarz lesbar */
html body .mxse-w details.mxap-ul>summary,html body .mxse-p details:not(.mxk-card details)>summary{display:list-item;padding:11px 14px!important;margin:0 0 8px;border-radius:12px;border:1px solid rgba(222,200,146,.5)!important;background:linear-gradient(180deg,#15161c,#08090c)!important;color:#ebd38f!important;font-weight:800;cursor:pointer}
html body .mxse-w details.mxap-ul>summary *,html body .mxse-p details:not(.mxk-card details)>summary *{color:#ebd38f!important}
/* 1.574.10 Medialitaet: Bildflaechen der Karten in Gold statt Gruen */
html body .mxme .mxme-bk .mxme-pi.mxme-pi{background-color:#9a7a2c!important}
/* 1.574.11 aufklappbare Zeilen im Admin: Goldschrift gegen die Sand-Regel durchsetzen */
html body .mxse-sh.mxse-sh.mxse-sh .mxse-shb.mxse-shb.mxse-shb details.mxap-ul>summary,html body .mxse-sh.mxse-sh.mxse-sh .mxse-shb.mxse-shb.mxse-shb details:not(.mxk-card details)>summary,html body .mxse-sh.mxse-sh.mxse-sh .mxse-shb.mxse-shb.mxse-shb details.mxap-ul>summary *,html body .mxse-sh.mxse-sh.mxse-sh .mxse-shb.mxse-shb.mxse-shb details:not(.mxk-card details)>summary *{color:#ebd38f!important;-webkit-text-fill-color:#ebd38f!important}
/* 1.574.13 Nachtlabor (alle Reiter, Karten, Popups): dunkel = Navigation, hell = Inhalt; Bildkarten (.mxnn-fp) behalten ihre Farben */
html body .mxnn.mxnn .mxnn-tabs button,html body .mxnl-nav a{background:linear-gradient(180deg,#15161c,#08090c)!important;color:#f1ede4!important;border:1px solid rgba(222,200,146,.6)!important;box-shadow:none!important}
html body .mxnn.mxnn .mxnn-tabs button.on,html body .mxnl-nav a.on{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#2a1c00!important;border-color:#af8e3f!important}
html body .mxnn.mxnn .mxnn-intro.mxnn-intro{background:linear-gradient(165deg,rgba(255,255,255,.06),rgba(255,255,255,0) 32%),linear-gradient(180deg,#0b0b0f,#020203)!important;border:1px solid #dec892!important;box-shadow:0 0 8px rgba(222,200,146,.25)!important;color:#f1ede4!important}
html body .mxnn .mxnn-it b{color:#ebd38f!important}html body .mxnn .mxnn-it small{color:#d6cdb4!important}
html body .mxnn .mxnn-ik .mxnn-ie{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#2a1c00!important;box-shadow:none!important}
html body .mxnn .mxnn-il{color:#ebd38f!important}html body .mxnn .mxnn-ip{color:#f1ede4!important}
html body .mxnn .mxnn-is>div{background:linear-gradient(180deg,#15161c,#08090c)!important;border:1px solid rgba(222,200,146,.5)!important}
html body .mxnn .mxnn-is i{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#2a1c00!important}
html body .mxnn .mxnn-is b{color:#ebd38f!important}html body .mxnn .mxnn-is small{color:#d6cdb4!important}
html body .mxnn .mxnn-zn:not(.mxnn-zl),html body .mxnn .mxnn-pr.mxnn-zn:not(.mxnn-zl){background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#2a1c00!important;border:0!important}
html body .mxnn .mxnn-zn:not(.mxnn-zl) :is(b,small,span){color:#2a1c00!important}
html body .mxnn .mxnn-zn.mxnn-zl{background:linear-gradient(180deg,#15161c,#08090c)!important;color:#ebd38f!important;border:1px solid rgba(222,200,146,.6)!important}
html body .mxnn .mxnn-zn.mxnn-zl :is(b,small,span){color:#ebd38f!important}
html body .mxnn .mxnn-rs>.mxnn-fw.mxnn-fw{background:linear-gradient(165deg,rgba(255,255,255,.06),rgba(255,255,255,0) 32%),linear-gradient(180deg,#0b0b0f,#020203)!important;border:1px solid #dec892!important;box-shadow:0 0 8px rgba(222,200,146,.25)!important}
html body .mxnn .mxnn-fwh{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#2a1c00!important}
html body .mxnn .mxnn-fhz.mxnn-fhz{background:#ece6d6!important;border:1px solid #af8e3f!important}
html body .mxnn .mxnn-fhz small{color:#4a4630!important}html body .mxnn .mxnn-fhz b{color:#1a1530!important}
html body .mxnn .mxnn-fhb.mxnn-fhb,html body .mxnn .mxnn-fhb:hover{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#2a1c00!important}
html body .mxnn .mxnn-karte.mxnn-fo.mxnn-fo{background:linear-gradient(165deg,rgba(255,255,255,.06),rgba(255,255,255,0) 32%),linear-gradient(180deg,#0b0b0f,#020203)!important;border:1px solid #dec892!important;box-shadow:0 0 8px rgba(222,200,146,.25)!important}
html body .mxnn .mxnn-fo .mxnn-foh,html body .mxnn .mxnn-fo>.mxnn-foh{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#2a1c00!important}
html body .mxnn .mxnn-foh :is(b,span){color:#2a1c00!important}
html body .mxnn .mxnn-fo .mxnn-fsatz,html body .mxnn .mxnn-fo .mxnn-fhin,html body .mxnn .mxnn-fo>p{color:#f1ede4!important}
html body .mxnn .mxnn-fo .mxnn-fsub{color:#ebd38f!important;border-left:5px solid #d1ab56!important}
html body .mxnn .mxnn-pf.mxnn-pf{background:linear-gradient(180deg,#15161c,#08090c)!important;border:1px solid rgba(222,200,146,.6)!important;color:#f1ede4!important}
html body .mxnn .mxnn-pf.mxnn-pfp.mxnn-pfp{background:linear-gradient(to right,rgba(222,200,146,.28) var(--p,0%),transparent var(--p,0%)),linear-gradient(180deg,#15161c,#08090c)!important}
html body .mxnn .mxnn-pf b{color:#ebd38f!important}html body .mxnn .mxnn-pf small{color:#f1ede4!important}
html body .mxnn .mxnn-pf.on.on{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;border-color:#af8e3f!important}
html body .mxnn .mxnn-pf.on :is(b,small){color:#2a1c00!important}
html body .mxnn .mxnn-pf .mxnn-fb{background:rgba(222,200,146,.25)!important}html body .mxnn .mxnn-pf .mxnn-fb u{background:#ebd38f!important}
html body .mxnn .mxnn-pf.mxnn-dg{opacity:.78}
/* 1.897.1 Abschnitt Heute ueben und eintragen: Creme, damit man sieht, hier ist etwas zu tun (dunkle Schrift, Gold-Rand) */
html body .mxnn .mxnn-fo .mxnn-cr .mxnn-pf.mxnn-pf{background:linear-gradient(180deg,#f9f0da,#efe0b8)!important;border:1px solid #c9a24a!important}
html body .mxnn .mxnn-fo .mxnn-cr .mxnn-pf.mxnn-pfp.mxnn-pfp{background:linear-gradient(to right,rgba(201,138,11,.30) var(--p,0%),transparent var(--p,0%)),linear-gradient(180deg,#f9f0da,#efe0b8)!important}
html body .mxnn .mxnn-fo .mxnn-cr .mxnn-pf b,html body .mxnn .mxnn-fo .mxnn-cr .mxnn-pf small{color:#2a1c00!important;-webkit-text-fill-color:#2a1c00!important}
html body .mxnn .mxnn-fo .mxnn-cr .mxnn-pf>em{color:#a8741a!important;-webkit-text-fill-color:#a8741a!important}
html body .mxnn .mxnn-fo .mxnn-cr .mxnn-pf .mxnn-fb{background:rgba(120,84,10,.22)!important}html body .mxnn .mxnn-fo .mxnn-cr .mxnn-pf .mxnn-fb u{background:#b07a14!important}

html body .mxnn .mxfn-ek.mxfn-ek{background:linear-gradient(180deg,#15161c,#08090c)!important;border:1px solid rgba(222,200,146,.6)!important;box-shadow:none!important}
html body .mxnn .mxfn-ek :is(.tx b){color:#ebd38f!important}html body .mxnn .mxfn-ek .tx small{color:#f1ede4!important}
html body .mxnn .mxnn-rh.mxnn-rh{background:linear-gradient(165deg,rgba(255,255,255,.06),rgba(255,255,255,0) 32%),linear-gradient(180deg,#0b0b0f,#020203)!important;border:1px solid #dec892!important;box-shadow:0 0 8px rgba(222,200,146,.25)!important}
html body .mxnn .mxnn-sh2.mxnn-sh2{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#2a1c00!important}
html body .mxnn .mxnn-rh .mxnn-info{color:#f1ede4!important}
/* Seite Träume & Deutung + Karten allgemein: Sand */
html body .mxnn .mxnn-karte:not(.mxnn-fo),html body .mxnn-sh .mxnn-karte,html body .mxnn-ov .mxnn-karte{background:#ece6d6!important;border:1px solid #af8e3f!important;color:#1a1530!important}
html body .mxnn .mxnn-sek,html body .mxnn-sh .mxnn-sek,html body .mxnn .mxnn-prb,html body .mxnn-sh .mxnn-prb,html body .mxnn-sh .mxnn-fc,html body .mxnn .mxnn-fc,html body .mxnn-sh .mxnn-fs,html body .mxnn .mxnn-fs,html body .mxnn .mxnn-atk,html body .mxnn-sh .mxnn-atk{background:#f1ede4!important;border:1px solid #af8e3f!important;color:#1a1530!important}
html body .mxnn .mxnn-bl,html body .mxnn-sh .mxnn-bl,html body .mxnn .mxnn-bx,html body .mxnn-sh .mxnn-bx,html body .mxnn-sh .mxnn-zk div,html body .mxnn .mxnn-zk div,html body .mxnn-wz div{background:#e2dac6!important}
html body .mxnn .mxnn-kt,html body .mxnn-sh .mxnn-kt,html body .mxnn-ov .mxnn-kt{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;border-left:0!important;border-radius:10px!important;color:#2a1c00!important}
html body .mxnn .mxnn-kt small,html body .mxnn-sh .mxnn-kt small{color:#4a3a10!important}
html body .mxnn .mxnn-atkh,html body .mxnn-sh .mxnn-atkh{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;border-left:0!important;color:#2a1c00!important}
html body .mxnn-sk2 i,html body .mxnn-tr i,html body .mxnn-tq i{background:#e2dac6!important}html body .mxnn-tr.klar i{background:#efd98f!important}
html body .mxnn .mxnn-tr,html body .mxnn-sh .mxnn-tr,html body .mxnn-sh .mxnn-tq,html body .mxnn .mxnn-weg,html body .mxnn .mxnn-pz,html body .mxnn-sh .mxnn-pz,html body .mxnn-sh .mxnn-tx,html body .mxnn .mxnn-tx{background:#f1ede4!important;border:1px solid #c9b684!important;color:#1a1530!important}
html body .mxnn .mxnn-tr.sel,html body .mxnn .mxnn-tr.chk,html body .mxnn-sh .mxnn-tq.sel{background:#e9dfbf!important;border:1px solid #af8e3f!important}
html body .mxnn .mxnn-plus{background:#f1ede4!important;border:1px solid #af8e3f!important}
html body .mxnn-plus i,html body .mxnn-dran i{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#2a1c00!important}
html body .mxnn .mxnn-dran{background:#f1ede4!important;border:1px solid #af8e3f!important}
html body .mxnn .mxnn-ls.dran i,html body .mxnn-ls.dran i{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#2a1c00!important}
html body .mxnn-ls{border-top-color:#d8cba3!important}
html body .mxnn .mxnn-chip,html body .mxnn-sh .mxnn-chip,html body .mxnn .mxnn-opt,html body .mxnn-sh .mxnn-opt,html body .mxnn .mxnn-fk,html body .mxnn-sh .mxnn-fk,html body .mxnn button.mxnn-fc,html body .mxnn-sh button.mxnn-fc,html body .mxnn-tk i,html body .mxnn-stn i{background:#f1ede4!important;border:1px solid #af8e3f!important;color:#1a1530!important}
html body .mxnn .mxnn-chip.on,html body .mxnn-sh .mxnn-chip.on,html body .mxnn .mxnn-opt.on,html body .mxnn-sh .mxnn-opt.on,html body .mxnn .mxnn-fk.on,html body .mxnn button.mxnn-fc.on,html body .mxnn-sh button.mxnn-fc.on{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;border-color:#af8e3f!important;color:#2a1c00!important}
html body .mxnn-chip small,html body .mxnn-chip.on small{color:#7a5a12!important}
html body .mxnn-tk.on i,html body .mxnn-stn.ok i{background:#e3f0d8!important;border-color:#5a8a3a!important}
html body .mxnn-stn.on i{box-shadow:0 0 0 3px #af8e3f!important}
html body .mxnn .mxnn-in,html body .mxnn-sh .mxnn-in,html body .mxnn .mxnn-ta,html body .mxnn-sh .mxnn-ta,html body .mxnn-sel,html body .mxnn .mxnn-ma .mxnn-mab,html body .mxnn-sh .mxtr-sn textarea,html body .mxnn-sh .mxtr-pg input,html body .mxnn-sh .mxtr-pg select{background:#faf7ef!important;border:1px solid #af8e3f!important;color:#1a1530!important}
html body .mxnn-map{background:#f1ede4!important;border:1px solid #af8e3f!important}html body .mxnn-mal:hover{background:#e2dac6!important}html body .mxnn-mal input{accent-color:#af8e3f!important}
html body .mxnn .mxnn-pr,html body .mxnn-sh .mxnn-pr,html body .mxnn .mxk-btn,html body .mxnn-sh .mxk-btn,html body .mxnn-ov .mxk-btn{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#2a1c00!important;border:0!important;box-shadow:none!important}
html body .mxnn .mxnn-gh,html body .mxnn-sh .mxnn-gh,html body .mxnn a.mxnn-fvl,html body .mxnn-sh a.mxnn-fvl{background:linear-gradient(180deg,#15161c,#08090c)!important;color:#ebd38f!important;border:1px solid rgba(222,200,146,.6)!important}
html body .mxnn .mxnn-vi .mxnn-gh{color:#ebd38f!important}
html body .mxnn .mxnn-rot,html body .mxnn-sh .mxnn-rot{background:linear-gradient(180deg,#15161c,#08090c)!important;color:#ffb3c0!important;border:1px solid rgba(255,179,192,.55)!important}
html body .mxnn .mxnn-nk,html body .mxnn-vi,html body .mxnn .mxnn-vi{background:linear-gradient(165deg,rgba(255,255,255,.06),rgba(255,255,255,0) 32%),linear-gradient(180deg,#0b0b0f,#020203)!important;border:1px solid #dec892!important}
html body .mxnn-nk small,html body .mxnn-vi small{color:#ebd38f!important}html body .mxnn-nk b,html body .mxnn-vi b{color:#f1ede4!important}
html body .mxnn-pill{background:rgba(222,200,146,.18)!important;color:#f1ede4!important}html body .mxnn-pill.ok{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#2a1c00!important}
html body .mxnn-vi .mxnn-opt{background:transparent!important;border:1px solid rgba(222,200,146,.5)!important;color:#f1ede4!important}html body .mxnn-vi .mxnn-opt.on{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#2a1c00!important}
html body .mxnn-pl{background:#e9dfbf!important;color:#7a5a12!important}html body .mxnn-pl.gold{background:#efd98f!important;color:#5a420a!important}
html body .mxnn :is(.mxnn-kt small,.mxnn-ir em,.mxnn-ls em,.mxnn-zk b,.mxnn-wz b,.mxnn-zt b,.mxnn-fuss a,.mxnn-lk,.mxnn-auf span,.mxnn-wk small,.mxnn-ab .mxnn-abi,.mxnn-tr .mxnn-ck,.mxnn-tq em,.mxnn-weg span,.mxnn-sk2 em),html body .mxnn-sh :is(.mxnn-ir em,.mxnn-zk b,.mxnn-wz b,.mxnn-lk,.mxnn-tq em,.mxnn-ls em){color:#7a5a12!important}
html body .mxnn .mxnn-fb,html body .mxnn-sh .mxnn-fb{background:#d8cba3!important}html body .mxnn .mxnn-fb u,html body .mxnn-sh .mxnn-fb u{background:linear-gradient(90deg,#af8e3f,#ebd38f)!important}
html body .mxnn-band i.e,html body .mxnn-band i.cn{background:#af8e3f!important}html body .mxnn-band i.cnm{background:linear-gradient(90deg,#af8e3f 50%,#f08a24 50%)!important}
html body .mxnn-leg span:nth-child(1) i{background:#af8e3f!important}html body .mxnn-leg span:nth-child(3) i{background:linear-gradient(90deg,#af8e3f 50%,#f08a24 50%)!important}
html body .mxnn-tbl{border-top-color:rgba(175,142,63,.4)!important}
html body .mxnn .mxnn-tr.sm .mxnn-ck{color:#7a5a12!important}
/* Popups (Karten, die aufgehen): schwarzer Rahmen, Inhalt in Sand */
html body .mxnn-ov,html body .mxnn-sh{background:rgba(0,0,0,.85)!important}
html body .mxnn-ov .mxnn-ovc.mxnn-ovc{background:#e2dac6!important;border:1px solid #dec892!important;box-shadow:0 0 8px rgba(222,200,146,.3)!important;color:#1a1530!important}
html body .mxnn-ov .mxnn-ovc :is(.mxnn-karte,.mxnn-sek){background:#f1ede4!important}
html body .mxnn-ov .mxnn-ovc :is(.mxnn-lb,.mxnn-info,.mxnn-fuss,p){color:#1a1530}
html body .mxnn-sh .mxnn-sc.mxnn-sc{background:linear-gradient(165deg,rgba(255,255,255,.06),rgba(255,255,255,0) 32%),linear-gradient(180deg,#0b0b0f,#020203)!important;border:1px solid #dec892!important;box-shadow:0 0 8px rgba(222,200,146,.3)!important;color:#f1ede4!important}
html body .mxnn-sh .mxnn-sk{background:transparent!important;border-bottom:1px solid rgba(222,200,146,.35)!important}
html body .mxnn-sh .mxnn-sk b{color:#ebd38f!important}html body .mxnn-sh .mxnn-sk small{color:#d6cdb4!important}
html body .mxnn-sh button.mxnn-x,html body .mxnn .mxnn-ovx{background:linear-gradient(180deg,#15161c,#08090c)!important;border:1px solid rgba(222,200,146,.5)!important;color:#ebd38f!important}
html body .mxnn-sh .mxnn-sb.mxnn-sb{background:#ece6d6!important;margin:12px 12px 4px;border-radius:16px;padding:14px 14px 10px!important;color:#1a1530!important}
html body .mxnn-sh .mxnn-sb :is(p,b,span,small,label,h3,h4,li,strong,summary,em):not(.mxnn-pr *):not(.mxnn-chip.on *):not(.mxnn-kt *):not(.mxnn-atkh):not(.mxnn-pf *):not(.mxnn-fz.on *):not(.mxnn-pf.on *){color:#1a1530}
html body .mxnn-sh .mxnn-sb :is(small,.mxnn-lb,.mxnn-lb2,.mxnn-lb3){color:#4a4630!important}
html body .mxnn-sh .mxnn-ft{background:#ece6d6!important}
html body .mxnn-sh .mxnn-sf{background:transparent!important;border-top:1px solid rgba(222,200,146,.35)!important}
html body .mxnn-sh .mxnn-fz,html body .mxnn-sh .mxnn-fp-x{background:#f1ede4!important;border:1px solid #af8e3f!important;color:#1a1530!important}
html body .mxnn-sh .mxnn-fz.on{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important}html body .mxnn-sh .mxnn-fz.on :is(b,small,i){color:#2a1c00!important}
html body .mxnn-ov .mxnn-ovc :is(.mxnn-sek,.mxnn-karte) :is(p,b,span,small,li,strong,em){color:#1a1530}
/* Karten aus den anderen Nachtlabor-Modulen (Traum eintragen, Deutung, Intention) */
html body .mxnn-sh :is(.mxtr-sum,.mxtr-z>summary,.mxtr-eind>summary,.mxtr-pg,.mxal-c label),html body .mxnn :is(.mxtr-sum,.mxtr-z>summary,.mxtr-pg){background:#f1ede4!important;border:1px solid #af8e3f!important;color:#1a1530!important}
html body .mxnn-sh .mxtr-tl .mxtr-tb,html body .mxnn-sh .mxtr-sqadd,html body .mxnn-sh .mxtr-kt button{background:#f1ede4!important;border:1px solid #af8e3f!important;color:#1a1530!important}
html body .mxnn-sh .mxtr-tl .mxtr-tb.on,html body .mxnn-sh .mxtr-kt button.on{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#2a1c00!important}
html body .mxnn-sh .mxtr-sum i,html body .mxnn-sh .mxtr-eind>summary b{border-color:#af8e3f!important}html body .mxnn-sh .mxtr-eind>summary b{background:#af8e3f!important}
html body .mxnn-sh .mxtr-z.mxtr-le[open]{background:#e2dac6!important;border:1px solid #af8e3f!important}
html body .mxnn :is(.mxtr-sum i){border-color:#af8e3f!important}
/* 1.574.14 Nachtlabor: Fortschritt-Zeile dunkel, Fortschritt-Karten (Bloecke) lesbar in Gold/Sand */
html body .mxnn .mxnn-rh .mxnn-wt5>.mxfn-ek.rd.rd.rd{background:linear-gradient(180deg,#15161c,#08090c)!important;border:1px solid rgba(222,200,146,.6)!important}
html body .mxnn .mxnn-rh .mxnn-wt5>.mxfn-ek.rd.rd .tx b{color:#ebd38f!important}html body .mxnn .mxnn-rh .mxnn-wt5>.mxfn-ek.rd.rd .tx small{color:#f1ede4!important}
html body .mxfn-sh.mxfn-sh .mxfb-blk.mxfb-blk,html body .mxfg-sh.mxfg-sh .mxfb-blk.mxfb-blk{--c:#af8e3f!important;--p:#e2dac6!important;background:#f1ede4!important;border:1px solid #af8e3f!important;box-shadow:none!important}
html body .mxfn-sh.mxfn-sh .mxfb-blk .mxfb-h.mxfb-h,html body .mxfg-sh.mxfg-sh .mxfb-blk .mxfb-h.mxfb-h{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#2a1c00!important}
html body .mxfn-sh.mxfn-sh .mxfb-h :is(b,span,small,i),html body .mxfg-sh.mxfg-sh .mxfb-h :is(b,span,small,i){color:#2a1c00!important}
html body .mxfn-sh.mxfn-sh .mxfb-in.mxfb-in,html body .mxfg-sh.mxfg-sh .mxfb-in.mxfb-in{background:#f1ede4!important;color:#1a1530!important}
html body .mxfn-sh.mxfn-sh .mxfb-in.mxfb-in :is(b,span,p,em,div,li,td,th,h4,h5,strong,label,summary),html body .mxfg-sh.mxfg-sh .mxfb-in.mxfb-in :is(b,span,p,em,div,li,td,th,h4,h5,strong,label,summary){color:#1a1530!important}
html body .mxfn-sh.mxfn-sh .mxfb-in.mxfb-in :is(small,.mxfn-gh2,.mxfn-st small),html body .mxfg-sh.mxfg-sh .mxfb-in.mxfb-in :is(small,.mxfn-gh2){color:#4a4630!important}
html body .mxfn-sh.mxfn-sh .mxfb-in .mxfn-st span,html body .mxfn-sh.mxfn-sh .mxfb-in .mxfn-zy{background:#e2dac6!important}
html body .mxfn-sh.mxfn-sh .mxfb-in :is(.mxfn-fort i){background:rgba(26,21,48,.14)!important}
html body .mxfn-sh.mxfn-sh .mxfb-in :is(.mxfn-fort u){background:linear-gradient(90deg,#af8e3f,#ebd38f)!important}
/* 1.574.15 Selbsterkenntnis (Seite, Karten, Popups): dunkel = Navigation, hell = Inhalt; Bildkarten behalten ihre Farben */
html body .mxbn.mxbn.mxbn .mxbn-tabs button{background:linear-gradient(180deg,#15161c,#08090c)!important;color:#f1ede4!important;border:1px solid rgba(222,200,146,.6)!important}
html body .mxbn.mxbn.mxbn .mxbn-tabs button.on{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#2a1c00!important;border-color:#af8e3f!important}
html body .mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane .mxbn-eh{background:linear-gradient(165deg,rgba(255,255,255,.06),rgba(255,255,255,0) 32%),linear-gradient(180deg,#0b0b0f,#020203)!important;border:1px solid #dec892!important;box-shadow:0 0 8px rgba(222,200,146,.25)!important}
html body .mxbn.mxbn.mxbn .mxbn-eh .mxbn-ekt b,html body .mxbn.mxbn.mxbn .mxbn-eh .mxbn-ehl{color:#ebd38f!important;-webkit-text-fill-color:#ebd38f!important;opacity:1}
html body .mxbn.mxbn.mxbn .mxbn-eh .mxbn-ekt small{color:#d6cdb4!important;-webkit-text-fill-color:#d6cdb4!important}
html body .mxbn.mxbn.mxbn .mxbn-eh .mxbn-ehp,html body .mxbn.mxbn.mxbn .mxbn-eh p{color:#f1ede4!important;-webkit-text-fill-color:#f1ede4!important}
html body .mxbn.mxbn.mxbn .mxbn-ekp .mxbn-eke{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#2a1c00!important}
html body .mxbn.mxbn.mxbn .mxbn-ekp .mxbn-eke *{color:#2a1c00!important;-webkit-text-fill-color:#2a1c00!important}
html body .mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane .mxbn-ehs i{background:rgba(222,200,146,.15)!important;border:1px solid #dec892!important;color:#ebd38f!important;-webkit-text-fill-color:#ebd38f!important}
html body .mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane .mxbn-ehs b{color:#ebd38f!important;-webkit-text-fill-color:#ebd38f!important}
html body .mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane .mxbn-ehs span,html body .mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane .mxbn-ehs small{color:#d6cdb4!important;-webkit-text-fill-color:#d6cdb4!important}
html body .mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane .mxbn-sgold{border-top:1px solid rgba(222,200,146,.4)!important;background:transparent!important}
html body .mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane .mxbn-sgold *{color:#ebd38f!important;-webkit-text-fill-color:#ebd38f!important}
html body .mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane .mxbn-eha,html body .mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane .mxbn-eha:hover{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;border:1px solid #af8e3f!important;box-shadow:none!important}
html body .mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane .mxbn-eha *,html body .mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane .mxbn-eha:hover *{color:#2a1c00!important;-webkit-text-fill-color:#2a1c00!important}
/* Bildkarten: Farben bleiben, Rahmen und Beschriftung schwarz/Gold */
html body .mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane .mxbn-stk,html body .mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane .mxbn-stk:not(.on),html body .mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane .mxbn-stk.breit{background:linear-gradient(to right,rgba(222,200,146,.26) var(--p,0%),transparent var(--p,0%)),linear-gradient(180deg,#15161c,#08090c)!important;border:1px solid rgba(222,200,146,.7)!important;box-shadow:none!important}
html body .mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane .mxbn-stk:is(:hover,:focus,:active){background:linear-gradient(180deg,#1d1e26,#0c0d11)!important;border-color:#ebd38f!important;box-shadow:0 0 8px rgba(222,200,146,.35)!important}
html body .mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane .mxbn-stk::after{background:#ebd38f!important;box-shadow:none!important}
html body .mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane .mxbn-stk .mxbn-pi{box-shadow:inset 0 -36px 30px -18px rgba(2,2,3,.85)!important}
html body .mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane .mxbn-stk b{color:#ebd38f!important;-webkit-text-fill-color:#ebd38f!important}
html body .mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane .mxbn-stk small{color:#f1ede4!important;-webkit-text-fill-color:#f1ede4!important}
/* "Wer war heute am Steuer" und Auswahl */
html body .mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane .mxbn-vbk,html body .mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane .mxbn-sq{background:linear-gradient(180deg,#15161c,#08090c)!important;border:1px solid rgba(222,200,146,.6)!important;box-shadow:none!important}
html body .mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane .mxbn-vbk *,html body .mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane .mxbn-sq *{color:#f1ede4!important;-webkit-text-fill-color:#f1ede4!important}
html body .mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane .mxbn-vbk :is(.mxbn-vbt,b){color:#ebd38f!important;-webkit-text-fill-color:#ebd38f!important}
html body .mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane .mxbn-vbk .mxbn-bar{background:rgba(222,200,146,.22)!important}
html body .mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane .mxbn-vbk .mxbn-bar *{background:linear-gradient(90deg,#af8e3f,#ebd38f)!important}
html body .mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane .mxbn-vbk .mxbn-sel,html body .mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane .mxbn-sq .mxbn-sel{background:#15161c!important;border:1px solid rgba(222,200,146,.7)!important}
/* Im Ueberblick */
html body .mxbn.mxbn.mxbn .mxbn-rh{background:linear-gradient(165deg,rgba(255,255,255,.06),rgba(255,255,255,0) 32%),linear-gradient(180deg,#0b0b0f,#020203)!important;border:1px solid #dec892!important;box-shadow:0 0 8px rgba(222,200,146,.25)!important}
html body .mxbn.mxbn.mxbn .mxbn-rh>.mxbn-ubar,html body .mxbn.mxbn.mxbn .mxbn-ubar.mxbn-ubar{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#2a1c00!important}
html body .mxbn.mxbn.mxbn .mxbn-ubar :is(b,span,small){color:#2a1c00!important}
html body .mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane .mxbn-ueb .mxbn-ut,html body .mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane .mxbn-ug .mxfn-ek.rd.rd.rd,html body .mxbn.mxbn.mxbn .mxbn-ug .mxfn-ek.rd.rd.rd{background:linear-gradient(180deg,#15161c,#08090c)!important;border:1px solid rgba(222,200,146,.6)!important;box-shadow:none!important}
html body .mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane .mxbn-ueb .mxbn-ut.mxbn-dg{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;border:1px solid #af8e3f!important;box-shadow:none!important}
html body .mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane .mxbn-ueb .mxbn-ut b,html body .mxbn.mxbn.mxbn .mxbn-ug .mxfn-ek.rd.rd .tx b{color:#ebd38f!important;-webkit-text-fill-color:#ebd38f!important}
html body .mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane .mxbn-ueb .mxbn-ut small,html body .mxbn.mxbn.mxbn .mxbn-ug .mxfn-ek.rd.rd .tx small{color:#f1ede4!important;-webkit-text-fill-color:#f1ede4!important}
html body .mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane .mxbn-ueb .mxbn-ut.mxbn-dg :is(b,small,span,em){color:#2a1c00!important;-webkit-text-fill-color:#2a1c00!important}
html body .mxbn.mxbn.mxbn .mxbn-rh .mxbn-info{color:#f1ede4!important}
/* Sand-Karten (Inhalt) */
html body .mxbn.mxbn.mxbn .mxbn-karte,html body .mxbn-sh .mxbn-karte{background:#ece6d6!important;border:1px solid #af8e3f!important;color:#1a1530!important}
html body .mxbn.mxbn.mxbn .mxbn-kt,html body .mxbn-sh .mxbn-kt{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#2a1c00!important;border-radius:10px;padding:6px 10px}
html body .mxbn .mxbn-kt small,html body .mxbn-sh .mxbn-kt small{color:#4a3a10!important}
html body .mxbn .mxbn-z,html body .mxbn-sh .mxbn-z,html body .mxbn-sh .mxbn-rz,html body .mxbn .mxbn-rz,html body .mxbn-sh .mxbn-rd,html body .mxbn .mxbn-rd,html body .mxbn-sh .mxbn-stz,html body .mxbn .mxbn-stz,html body .mxbn-sh .mxbn-mz div,html body .mxbn-mz{background:#f1ede4!important;border:1px solid #c9b684!important;color:#1a1530!important}
html body .mxbn .mxbn-wegk,html body .mxbn-sh .mxbn-wegk,html body .mxbn-sh .mxbn-mz div.pol{background:#e2dac6!important;border:1px solid #af8e3f!important}
html body .mxbn :is(.mxbn-kt small,.mxbn-leit,.mxbn-lk,.mxbn-rdl,.mxbn-kl),html body .mxbn-sh :is(.mxbn-lk,.mxbn-rdl,.mxbn-kl,.mxbn-mz i){color:#7a5a12!important}
html body .mxbn-pl,html body .mxbn-pl.davor,html body .mxbn-pl.mitten{background:#e9dfbf!important;color:#7a5a12!important}
html body .mxbn .mxbn-bildk,html body .mxbn .mxbn-dd{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;border:1px solid #af8e3f!important;box-shadow:none!important;color:#2a1c00!important}
html body .mxbn .mxbn-dd b,html body .mxbn .mxbn-dd small,html body .mxbn .mxbn-bildk{color:#2a1c00!important}
html body .mxbn .mxbn-kn.mxbn-aw,html body .mxbn .mxbn-steuer{background:linear-gradient(165deg,rgba(255,255,255,.06),rgba(255,255,255,0) 32%),linear-gradient(180deg,#0b0b0f,#020203)!important;border:1px solid #dec892!important}
html body .mxbn .mxbn-steuer b,html body .mxbn .mxbn-aw b{color:#ebd38f!important}html body .mxbn .mxbn-steuer small,html body .mxbn .mxbn-aw small{color:#d6cdb4!important}html body .mxbn .mxbn-steuer span span{color:#f1ede4!important}
html body .mxbn .mxbn-steuer i{background:rgba(222,200,146,.18)!important}
/* Bedienelemente */
html body .mxbn .mxbn-chip,html body .mxbn-sh .mxbn-chip,html body .mxbn-sh .mxbn-opt,html body .mxbn .mxbn-opt,html body .mxbn-sh .mxbn-sw,html body .mxbn-ak i,html body .mxbn-sh .mxbn-ak i{background:#f1ede4!important;border:1px solid #af8e3f!important;color:#1a1530!important}
html body .mxbn .mxbn-chip.on,html body .mxbn-sh .mxbn-chip.on,html body .mxbn-sh .mxbn-opt.on,html body .mxbn .mxbn-opt.on,html body .mxbn-sh .mxbn-sw.on,html body .mxbn-ak.on i,html body .mxbn-sh .mxbn-ak.on i{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;border-color:#af8e3f!important;color:#2a1c00!important}
html body .mxbn .mxbn-in,html body .mxbn-sh .mxbn-in,html body .mxbn .mxbn-ta,html body .mxbn-sh .mxbn-ta,html body .mxbn-sh .mxbn-sel,html body .mxbn-sh select{background:#faf7ef!important;border:1px solid #af8e3f!important;color:#1a1530!important}
html body .mxbn .mxbn-pr,html body .mxbn-sh .mxbn-pr,html body .mxbn-sh .mxk-btn{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#2a1c00!important;border:0!important;box-shadow:none!important}
html body .mxbn .mxbn-gh,html body .mxbn-sh .mxbn-gh{background:linear-gradient(180deg,#15161c,#08090c)!important;color:#ebd38f!important;border:1px solid rgba(222,200,146,.6)!important}
html body .mxbn .mxbn-rot,html body .mxbn-sh .mxbn-rot{background:linear-gradient(180deg,#15161c,#08090c)!important;color:#ffb3c0!important;border:1px solid rgba(255,179,192,.55)!important}
html body .mxbn .mxbn-buch{background:linear-gradient(180deg,#15161c,#08090c)!important;border:1px solid rgba(222,200,146,.6)!important}
html body .mxbn .mxbn-bar,html body .mxbn-sh .mxbn-sbar{background:#d8cba3!important}
/* Popups */
html body .mxbn-sh.mxbn-sh{background:rgba(0,0,0,.85)!important}
html body .mxbn-sh .mxbn-sc.mxbn-sc{background:linear-gradient(165deg,rgba(255,255,255,.06),rgba(255,255,255,0) 32%),linear-gradient(180deg,#0b0b0f,#020203)!important;border:1px solid #dec892!important;box-shadow:0 0 8px rgba(222,200,146,.3)!important;color:#f1ede4!important}
html body .mxbn-sh .mxbn-kp2{background:transparent!important}
html body .mxbn-sh .mxbn-kp2 b{color:#ebd38f!important}html body .mxbn-sh .mxbn-kp2 small{color:#d6cdb4!important}
html body .mxbn-sh button.mxbn-x{background:linear-gradient(180deg,#15161c,#08090c)!important;border:1px solid rgba(222,200,146,.5)!important;color:#ebd38f!important}
html body .mxbn-sh .mxbn-sb.mxbn-sb{background:#ece6d6!important;margin:6px 12px 4px;border-radius:16px;padding:14px 14px 10px!important;color:#1a1530!important}
html body .mxbn-sh .mxbn-sb :is(p,b,span,small,label,h3,h4,li,strong,summary,em,div):not(.mxbn-pr *):not(.mxbn-chip.on *):not(.mxbn-kt *):not(.mxbn-sw.on *):not(.mxbn-opt.on *){color:#1a1530}
html body .mxbn-sh .mxbn-sb :is(small,.mxbn-lb,.mxbn-rdk){color:#4a4630!important}
html body .mxbn-sh .mxbn-sf{background:transparent!important;border-top:1px solid rgba(222,200,146,.35)!important}
/* gruene Verlaufs-Bloecke im Popup -> Sand/Gold */
html body .mxbn-sh .mxbn-dom,html body .mxbn-sh .mxbn-mg,html body .mxbn-sh .mxbn-dk,html body .mxbn-sh .mxbn-di em{background:#f1ede4!important;border:1px solid #af8e3f!important;color:#1a1530!important}
html body .mxbn-sh .mxbn-mk{background:#e2dac6!important;color:#1a1530!important}
html body .mxbn-sh .mxbn-mgb{background:transparent!important}
html body .mxbn-sh .mxbn-dml,html body .mxbn-sh .mxbn-dk small{color:#7a5a12!important}
html body .mxbn-sh .mxbn-dmb{background:#d8cba3!important}html body .mxbn-sh .mxbn-dmb i{background:#c9aa5a!important}html body .mxbn-sh .mxbn-dmr.top .mxbn-dmb i{background:#af8e3f!important}
html body .mxbn-sh .mxbn-dmn .up{color:#7a5a12!important}html body .mxbn-sh .mxbn-dmn .dn{color:#8a3a06!important}
html body .mxbn-sh .mxbo-sec{--c1:#af8e3f!important;--c2:#af8e3f!important;--c3:#f1ede4!important}
html body .mxbn-sh .mxbo-sec .sh{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#2a1c00!important}
/* 1.574.16 Menue im Mentor Portal: eigene Zeile mit den Portalen, Umschalten ueber BaseCamp/Mentor Portal */
html body .mxum.mxum.mxum-aus{display:none!important}
@media(min-width:701px){html body .mxum.mxum.mxum-pw{grid-template-columns:repeat(var(--mxn,11),minmax(0,1fr))!important}html body .mxum.mxum.mxum-pw .mxum-i{font-size:12.5px!important}}
/* 1.574.17 Deep-Dive-Karte: Auswahlzeilen im Popup als Sand-Karten mit dunkler Schrift */
html body .mxbn-sh .mxbn-sb a.mxbn-gh.mxbn-gh.mxbn-gh{display:block!important;border-radius:14px!important;min-height:0!important;padding:12px 16px!important;background:linear-gradient(180deg,#f4efe2,#e2dac6)!important;border:1.5px solid #dec892!important;border-left:5px solid #af8e3f!important;box-shadow:none!important}
html body .mxbn-sh .mxbn-sb a.mxbn-gh.mxbn-gh.mxbn-gh b{display:block!important;color:#1a1530!important;font-size:16px!important;font-weight:800!important}
html body .mxbn-sh .mxbn-sb a.mxbn-gh.mxbn-gh.mxbn-gh small{display:block!important;color:#4a4630!important;font-size:13px!important;font-weight:600!important;margin-top:2px}
html body .mxbn-sh .mxbn-sb a.mxbn-gh.mxbn-gh.mxbn-gh:hover{background:linear-gradient(180deg,#faf7ef,#ece6d6)!important;border-color:#af8e3f!important}
/* 1.574.18 Menue im Mentor Portal: leuchtendes Lila statt Gold (Rand, Schild, Symbole, Punkt) */
html body.mxum-an .mxum.mxum.mp{border:1px solid #b890ff!important;box-shadow:0 0 10px rgba(184,144,255,.6),0 0 26px rgba(160,110,255,.25)!important}
html body.mxum-an .mxum.mxum.mp:after{background:linear-gradient(90deg,transparent,rgba(184,144,255,.6),transparent)!important}
html body.mxum-an .mxum.mxum.mp .mxum-nm{background:linear-gradient(180deg,#cfb3ff,#9a68ee)!important;color:#1d0a40!important}
html body.mxum-an .mxum.mxum.mxum.mp .mxum-i.mxum-i.mxum-i{--c:#b890ff!important}
html body.mxum-an .mxum.mxum.mxum.mp .mxum-i.mxum-i.mxum-i:not(.on):is(:hover,:active){background:rgba(184,144,255,.14)!important}
html body.mxum-an .mxum.mxum.mxum.mp .mxum-i.mxum-i.mxum-i i{color:#b890ff!important;filter:grayscale(1) sepia(1) saturate(3) hue-rotate(232deg) brightness(1.3)!important}
html body.mxum-an .mxum.mxum.mxum.mp .mxum-i.mxum-i.mxum-i.on i{filter:grayscale(1) sepia(1) saturate(3.4) hue-rotate(232deg) brightness(1.6) drop-shadow(0 0 7px rgba(184,144,255,.85))!important}
html body.mxum-an .mxum.mxum.mxum.mp .mxum-i.mxum-i.mxum-i i svg path{fill:#b890ff!important}
html body.mxum-an .mxum.mxum.mxum.mp .mxum-i.mxum-i.mxum-i.on::after{background:#d9c2ff!important;box-shadow:0 0 9px 2px rgba(184,144,255,.9)!important}
html body.mxum-an .mxum.mxum.mp .mxum-i em{background:#1d0a40!important;color:#d9c2ff!important;border:1px solid #b890ff!important}
/* 1.574.19 Mentor-Menue: Schilder schmaler, damit nichts ueberlappt */
@media(min-width:701px){html body.mxum-an .mxum.mxum.mxum.mxum-pw .mxum-i.mxum-i.mxum-i span,html body.mxum-an .mxum.mxum.mxum.mxum-pw .mxum-i.mxum-i.mxum-i.on span{font-size:11px!important;padding:0 6px 1px!important;letter-spacing:-.1px;max-width:100%!important;overflow:hidden;text-overflow:ellipsis}}
@media(max-width:1100px) and (min-width:701px){html body.mxum-an .mxum.mxum.mxum.mxum-pw .mxum-i.mxum-i.mxum-i span{font-size:10px!important;padding:0 4px 1px!important}}
/* 1.574.20 Mentor Portal in Lila: Menue-Schilder und Kopfleiste der Startseite beim Wechsel */
html body.mxum-an .mxum.mxum.mxum.mp .mxum-i.mxum-i.mxum-i span,html body.mxum-an .mxum.mxum.mxum.mp .mxum-i.mxum-i.mxum-i.on span{background:linear-gradient(180deg,#cfb3ff,#9a68ee)!important;color:#1d0a40!important;box-shadow:0 1px 6px rgba(120,70,220,.55)!important}
html body.mxum-an .mxum.mxum.mxum.mp .mxum-i.mxum-i.mxum-i.on span{box-shadow:0 0 10px 1px rgba(184,144,255,.85)!important}
html body .mxa.mxn.mxn-t.mxn-t[data-v="m"] .mxn-kopf{border:1px solid #b890ff!important;box-shadow:0 0 10px rgba(184,144,255,.6),0 0 26px rgba(160,110,255,.25)!important}
html body .mxa.mxn.mxn-t.mxn-t[data-v="m"] .mxn-kopf .mxn-bm button[data-v]:not(.on){border:1px solid #b890ff!important;color:#d9c2ff!important;box-shadow:0 0 8px rgba(184,144,255,.3)!important}
html body .mxa.mxn.mxn-t.mxn-t[data-v="m"] .mxn-kopf .mxn-bm button[data-v].on{background:linear-gradient(180deg,#cfb3ff,#9a68ee)!important;color:#1d0a40!important;border:1px solid #b890ff!important;box-shadow:0 0 10px rgba(184,144,255,.55)!important}
html body .mxa.mxn.mxn-t.mxn-t[data-v="m"] .mxn-kopf :is(h1,h2,.mxn-hl,.mxn-nm){color:#d9c2ff!important}
/* 1.574.22 Logbuch und Bereiche: dunkel = Rahmen/Kopfleisten/Ueberblick, hell = Inhalt; Bildkarten behalten ihre Farben */
html body .mxln.mxln.mxln .mxln-nk{background:linear-gradient(165deg,rgba(255,255,255,.06),rgba(255,255,255,0) 32%),linear-gradient(180deg,#0b0b0f,#020203)!important;border:1px solid #dec892!important;box-shadow:0 0 8px rgba(222,200,146,.25)!important;color:#f1ede4!important}
html body .mxln.mxln.mxln .mxln-nk :is(b,.mxln-it b){color:#ebd38f!important;-webkit-text-fill-color:#ebd38f!important}
html body .mxln.mxln.mxln .mxln-nk :is(small,.mxln-it small,.mxln-nke){color:#d6cdb4!important;-webkit-text-fill-color:#d6cdb4!important}
html body .mxln.mxln.mxln .mxln-nk .mxln-fb{background:rgba(222,200,146,.22)!important}
html body .mxln.mxln.mxln .mxln-nk .mxln-fb u{background:linear-gradient(90deg,#af8e3f,#ebd38f)!important}
html body .mxln.mxln.mxln .mxln-nk .mxln-ie{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#2a1c00!important}
html body .mxln.mxln.mxln .mxln-nk .mxln-ie *{color:#2a1c00!important}
html body .mxln.mxln.mxln .mxln-nk :is(.mxln-pills button,.mxln-pills a,.mxln-pill){background:linear-gradient(180deg,#15161c,#08090c)!important;border:1px solid rgba(222,200,146,.6)!important;color:#ebd38f!important}
html body .mxln.mxln.mxln .mxln-fr{background:linear-gradient(165deg,rgba(255,255,255,.06),rgba(255,255,255,0) 32%),linear-gradient(180deg,#0b0b0f,#020203)!important;border:1px solid #dec892!important;box-shadow:0 0 8px rgba(222,200,146,.25)!important}
html body .mxln.mxln.mxln .mxln-fr>.mxln-grp,html body .mxln.mxln.mxln .mxln-fr>.mxln-ubh,html body .mxln.mxln.mxln .mxln-fr>.mxln-grp *,html body .mxln.mxln.mxln .mxln-fr>.mxln-ubh *{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#2a1c00!important;-webkit-text-fill-color:#2a1c00!important}
html body .mxln.mxln.mxln .mxln-fr>.mxln-grp *,html body .mxln.mxln.mxln .mxln-fr>.mxln-ubh *{background:transparent!important}
html body .mxln.mxln.mxln .mxln-grp{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#2a1c00!important}
html body .mxln.mxln.mxln .mxln-fr .mxln-kg1{background:transparent!important}
/* Ueberblick-Kacheln dunkel */
html body .mxln.mxln.mxln .mxln-ubg>.mxln-uk,html body .mxln.mxln.mxln .mxln-fr .mxln-kc.mxln-uk{background:linear-gradient(180deg,#15161c,#08090c)!important;border:1px solid rgba(222,200,146,.6)!important;box-shadow:none!important}
html body .mxln.mxln.mxln .mxln-uk b{color:#ebd38f!important;-webkit-text-fill-color:#ebd38f!important}
html body .mxln.mxln.mxln .mxln-uk small{color:#f1ede4!important;-webkit-text-fill-color:#f1ede4!important}
html body .mxln.mxln.mxln .mxln-uk:is(:hover,:focus,:active){background:linear-gradient(180deg,#1d1e26,#0c0d11)!important;border-color:#ebd38f!important}
/* Karten mit Inhalt (Mein Tag bisher u. a.): Sand, Titelleiste Gold */
html body .mxln.mxln.mxln .mxln-karte,html body .mxln.mxln.mxln .mxln-karte.mxln-ci,html body .mxln-sh .mxln-karte{background:#ece6d6!important;border:1px solid #af8e3f!important;color:#1a1530!important}
html body .mxln.mxln.mxln .mxln-karte>.mxln-kt,html body .mxln.mxln.mxln .mxln-karte.mxln-ci>.mxln-kt,html body .mxln-sh .mxln-karte>.mxln-kt{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;border-left:0!important;border-radius:10px!important;color:#2a1c00!important;-webkit-text-fill-color:#2a1c00!important}
html body .mxln.mxln.mxln .mxln-kt :is(small,span,em,b,i),html body .mxln-sh .mxln-kt :is(small,span,em,b,i){color:#2a1c00!important;-webkit-text-fill-color:#2a1c00!important}
html body .mxln.mxln.mxln .mxln-zi b,html body .mxln.mxln.mxln .mxln-zi time{color:#7a5a12!important}
html body .mxln.mxln.mxln .mxln-zi,html body .mxln.mxln.mxln .mxln-zi *{color:#1a1530}
html body .mxln.mxln.mxln .mxln-zi b{color:#7a5a12!important}
html body .mxln.mxln.mxln .mxln-zs .mxln-zi i{background:#f1ede4!important}
/* Eingaben, Chips, Knoepfe */
html body .mxln .mxln-chip,html body .mxln-sh .mxln-chip,html body .mxln .mxln-opt,html body .mxln-sh .mxln-opt,html body .mxln .mxln-gk,html body .mxln-sh .mxln-gk,html body .mxln .mxln-dd,html body .mxln-sh .mxln-dd{background:#f1ede4!important;border:1px solid #af8e3f!important;color:#1a1530!important}
html body .mxln .mxln-chip.on,html body .mxln-sh .mxln-chip.on,html body .mxln .mxln-opt.on,html body .mxln-sh .mxln-opt.on,html body .mxln .mxln-gk.on,html body .mxln-sh .mxln-gk.on,html body .mxln .mxln-dd.on,html body .mxln-sh .mxln-dd.on{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;border-color:#af8e3f!important;color:#2a1c00!important}
html body .mxln .mxln-gk.on *,html body .mxln-sh .mxln-gk.on *{color:#2a1c00!important}
html body .mxln .mxln-gc,html body .mxln-sh .mxln-gc,html body .mxln-cs,html body .mxln-sh .mxln-cs{background:#e2dac6!important;border:1px solid #af8e3f!important;border-left:5px solid #af8e3f!important}
html body .mxln .mxln-in,html body .mxln-sh .mxln-in,html body .mxln .mxln-ta,html body .mxln-sh .mxln-ta,html body .mxln-sh .mxln-sel,html body .mxln-sh select,html body .mxln-sh input[type=text],html body .mxln-sh textarea{background:#faf7ef!important;border:1px solid #af8e3f!important;color:#1a1530!important}
html body .mxln .mxln-pr,html body .mxln-sh .mxln-pr{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#2a1c00!important;border:0!important;box-shadow:none!important}
html body .mxln .mxln-gh,html body .mxln-sh .mxln-gh{background:linear-gradient(180deg,#15161c,#08090c)!important;color:#ebd38f!important;border:1px solid rgba(222,200,146,.6)!important}
html body .mxln .mxln-lb,html body .mxln-sh .mxln-lb,html body .mxln-sh .mxln-lk,html body .mxln .mxln-lk{color:#7a5a12!important}
html body .mxln .mxln-fb,html body .mxln-sh .mxln-fb{background:#d8cba3!important}
html body .mxln .mxln-fb u,html body .mxln-sh .mxln-fb u{background:linear-gradient(90deg,#af8e3f,#ebd38f)!important}
/* Popups: schwarzer Koerper, goldene Kopfleiste, Inhalt Sand */
html body .mxln-sh.mxln-sh{background:rgba(0,0,0,.85)!important}
html body .mxln-sh .mxln-sc.mxln-sc{background:linear-gradient(165deg,rgba(255,255,255,.06),rgba(255,255,255,0) 32%),linear-gradient(180deg,#0b0b0f,#020203)!important;border:1px solid #dec892!important;box-shadow:0 0 8px rgba(222,200,146,.3)!important;color:#f1ede4!important}
html body .mxln-sh .mxln-sk b{color:#ebd38f!important;-webkit-text-fill-color:#ebd38f!important}
html body .mxln-sh .mxln-sk small{color:#d6cdb4!important;-webkit-text-fill-color:#d6cdb4!important}
html body .mxln-sh .mxln-sb{background:#e2dac6!important;margin:0 10px;border-radius:14px;padding:12px 14px!important;color:#1a1530!important}
html body .mxln-sh .mxln-sf{border-top:1px solid rgba(222,200,146,.4)!important;background:transparent!important}
html body .mxln-sh .mxln-x{background:rgba(222,200,146,.15)!important;border:1px solid #dec892!important;color:#ebd38f!important}
html body .mxln-sh .mxln-ek{background:#e2dac6!important;border:1px solid #af8e3f!important;color:#1a1530!important}
html body .mxln-sh .mxln-info,html body .mxln .mxln-info{color:#4a4630!important}
/* 1.574.23 Logbuch: Schrift lesbar, Mein Tag bisher in Creme, helle Flaechen statt Mint/Blau */
html body .mxln.mxln.mxln .mxln-mt.mxln-mt,html body .mxln.mxln.mxln .mxln-karte.mxln-mt,html body .mxln.mxln.mxln .mxln-h2r .mxln-karte,html body .mxln.mxln.mxln .mxln-hz .mxln-karte{background:#f1ede4!important;background-color:#f1ede4!important;border:1px solid #af8e3f!important;border-top:1px solid #af8e3f!important;color:#1a1530!important;box-shadow:0 0 8px rgba(222,200,146,.25)!important}
html body .mxln.mxln.mxln .mxln-mt.mxln-mt>.mxln-kt,html body .mxln.mxln.mxln .mxln-karte.mxln-mt>.mxln-kt{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#2a1c00!important;border:0!important;border-radius:10px!important;padding:6px 12px!important}
html body .mxln.mxln.mxln .mxln-mt.mxln-mt>.mxln-kt *{color:#2a1c00!important;-webkit-text-fill-color:#2a1c00!important}
html body .mxln.mxln.mxln .mxln-mt.mxln-mt :is(.mxln-info,p){color:#4a4630!important;-webkit-text-fill-color:#4a4630!important}
html body .mxln.mxln.mxln .mxln-mt.mxln-mt .mxln-zi{color:#1a1530!important}
html body .mxln.mxln.mxln .mxln-mt.mxln-mt .mxln-zi *{color:#1a1530!important}
html body .mxln.mxln.mxln .mxln-mt.mxln-mt .mxln-zi b{color:#7a5a12!important}
html body .mxln.mxln.mxln .mxln-mt.mxln-mt .mxln-zi time{color:#4a4630!important}
/* Text in Karten und Fenstern dunkel auf Sand */
html body .mxln-sh.mxln-sh.mxln-sh .mxln-sb :is(p,label,li,small,summary,h2,h3,h4,.mxln-info,.mxln-lb,.mxln-fbk,.mxln-mw,.mxln-fq):not(.mxln-kt):not(.mxln-kt *):not(.mxln-pr):not(.mxln-pr *):not(button *){color:#1a1530!important;-webkit-text-fill-color:#1a1530!important}
html body .mxln-sh.mxln-sh.mxln-sh .mxln-sb .mxln-karte :is(p,label,li,span,small,div,summary,h2,h3,h4):not(.mxln-kt):not(.mxln-kt *):not(button *):not(.mxln-pr){color:#1a1530!important;-webkit-text-fill-color:#1a1530!important}
html body .mxln-sh.mxln-sh.mxln-sh .mxln-sb .mxln-karte .mxln-kt,html body .mxln-sh.mxln-sh.mxln-sh .mxln-sb .mxln-karte .mxln-kt *{color:#2a1c00!important;-webkit-text-fill-color:#2a1c00!important}
html body .mxln-sh.mxln-sh.mxln-sh .mxln-sb :is(.mxln-lb,.mxln-lk,.mxln-zyl){color:#7a5a12!important;-webkit-text-fill-color:#7a5a12!important}
html body .mxln-sh.mxln-sh.mxln-sh .mxln-sb small{color:#4a4630!important;-webkit-text-fill-color:#4a4630!important}
/* Eingaben, Datum, Knoepfe lesbar */
html body :is(.mxln,.mxln-sh).mxln-sh .mxln-di,html body .mxln.mxln .mxln-di,html body .mxln-sh .mxln-sb input,html body .mxln-sh .mxln-sb textarea,html body .mxln-sh .mxln-sb select{background:#faf7ef!important;border:1px solid #af8e3f!important;color:#1a1530!important;-webkit-text-fill-color:#1a1530!important;color-scheme:light!important;box-shadow:none!important}
html body .mxln-sh .mxln-sb input::placeholder,html body .mxln-sh .mxln-sb textarea::placeholder{color:#7d7660!important;-webkit-text-fill-color:#7d7660!important}
html body :is(.mxln,.mxln-sh) :is(.mxln-gh,.mxln-zur,.mxln-sg,.mxln-lnk){background:linear-gradient(180deg,#15161c,#08090c)!important;border:1px solid rgba(222,200,146,.6)!important;color:#ebd38f!important;box-shadow:none!important}
html body .mxln-sh .mxln-sb :is(.mxln-gh,.mxln-zur,.mxln-sg,.mxln-lnk) *{color:#ebd38f!important;-webkit-text-fill-color:#ebd38f!important}
html body .mxln-sh .mxln-sb :is(.mxln-opt,.mxln-gk,.mxln-chip,.mxln-fc):not(.on){background:#f1ede4!important;border:1px solid #af8e3f!important;color:#1a1530!important;-webkit-text-fill-color:#1a1530!important;box-shadow:none!important}
html body .mxln-sh .mxln-sb :is(.mxln-opt,.mxln-gk,.mxln-chip,.mxln-fc):not(.on) *{color:#1a1530!important;-webkit-text-fill-color:#1a1530!important}
html body .mxln-sh .mxln-sb :is(.mxln-opt,.mxln-gk,.mxln-chip,.mxln-fc).on,html body .mxln-sh .mxln-sb :is(.mxln-opt,.mxln-gk,.mxln-chip,.mxln-fc).on *{color:#2a1c00!important;-webkit-text-fill-color:#2a1c00!important}
/* Mint/Blau-Tints in Zahlen, Auswertung, Hinweisen -> Creme */
html body .mxln-sh .mxln-zk.rz div{background:#f1ede4!important;border:1px solid #af8e3f!important}
html body .mxln-sh .mxln-zk.rz b{background:#e2dac6!important;color:#7a5a12!important}
html body .mxln-sh .mxln-zk.rz small{background:#f1ede4!important;color:#4a4630!important;border-top:1px solid #c9b684!important}
html body .mxln-sh :is(.mxln-erg div,.mxln-zk div,.mxln-leg,.mxln-warn){background:#f1ede4!important;border-color:#c9b684!important}
html body .mxln-sh .mxln-sb :is(.mxln-tr,.mxln-fz,.mxln-dy,.mxln-ez,.mxln-weg,.mxln-wege){background:#f1ede4!important;border-color:#c9b684!important;color:#1a1530!important}
html body .mxln-sh .mxln-sb :is(.mxln-tr,.mxln-fz,.mxln-dy,.mxln-ez,.mxln-weg,.mxln-wege) *{color:#1a1530!important;-webkit-text-fill-color:#1a1530!important}
html body .mxln-sh .mxln-sb :is(.mxln-tr,.mxln-fz) :is(b,em){color:#7a5a12!important;-webkit-text-fill-color:#7a5a12!important}
/* 1.574.24 Mein Tag bisher: ohne Abhaengigkeit vom Elternelement */
html body .mxln-karte.mxln-karte.mxln-karte.mxln-mt,html body div.mxln-mt.mxln-mt.mxln-mt{background:#f1ede4!important;background-image:none!important;border:1px solid #af8e3f!important;color:#1a1530!important;box-shadow:0 0 8px rgba(222,200,146,.25)!important}
html body .mxln-karte.mxln-karte.mxln-mt>.mxln-kt,html body .mxln-mt.mxln-mt.mxln-mt>.mxln-kt{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;background-color:#d9bd70!important;border:0!important;border-radius:10px!important;padding:6px 12px!important;color:#2a1c00!important}
html body .mxln-mt.mxln-mt.mxln-mt>.mxln-kt :is(span,small,em,b,i){color:#2a1c00!important;-webkit-text-fill-color:#2a1c00!important}
html body .mxln-mt.mxln-mt.mxln-mt .mxln-zi{color:#1a1530!important;background:transparent!important}
html body .mxln-mt.mxln-mt.mxln-mt .mxln-zi :is(span,small,div,p,time,em){color:#1a1530!important;-webkit-text-fill-color:#1a1530!important}
html body .mxln-mt.mxln-mt.mxln-mt .mxln-zi b{color:#7a5a12!important;-webkit-text-fill-color:#7a5a12!important}
html body .mxln-mt.mxln-mt.mxln-mt .mxln-zi i{background:#e2dac6!important}
html body .mxln-mt.mxln-mt.mxln-mt .mxln-info{color:#4a4630!important;-webkit-text-fill-color:#4a4630!important}
/* 1.574.25 Logbuch-Fenster: Luft statt gequetschter Rand, Ernaehrung/Supplemente in Creme und Gold */
html body .mxln-sh .mxln-sb .mxln-karte.mxln-nackt,html body .mxln-sh .mxln-sb .mxln-karte.mxln-nackt.mxln-nackt{background:transparent!important;border:0!important;box-shadow:none!important;padding:0!important}
html body .mxln-sh .mxln-sb{padding:16px 18px!important;margin:0 12px!important}
html body .mxln-sh .mxln-sb .mxln-karte:not(.mxln-nackt){padding:12px 14px!important}
html body .mxln-sh .mxln-sb :is(.mxln-glb,.mxln-zug,.mxln-glas){background:#f1ede4!important;border:1px solid #c9b684!important;color:#1a1530!important}
html body .mxln-sh .mxln-sb :is(.mxln-glb,.mxln-zug,.mxln-glas) :is(b,p,small,span){color:#1a1530!important;-webkit-text-fill-color:#1a1530!important}
html body :is(.mxln,.mxln-sh) :is(.mxln-dnb,a.mxln-dnb,button.mxln-dnb){background:linear-gradient(180deg,#15161c,#08090c)!important;border:1px solid rgba(222,200,146,.7)!important;color:#ebd38f!important;-webkit-text-fill-color:#ebd38f!important}
html body :is(.mxln,.mxln-sh) :is(.mxln-dnb,button.mxln-dnb) *{color:#ebd38f!important;-webkit-text-fill-color:#ebd38f!important}
html body :is(.mxln,.mxln-sh) :is(.mxln-x,.mxln-ekx),html body :is(.mxln,.mxln-sh) :is(.mxln-x,.mxln-ekx) *{background:linear-gradient(180deg,#15161c,#08090c)!important;color:#ebd38f!important;-webkit-text-fill-color:#ebd38f!important;border-color:rgba(222,200,146,.7)!important}
/* Ernaehrung und Supplemente */
html body .mxln-sh .mxes.mxes.mxes{color:#1a1530!important}
html body .mxes.mxes.mxes .mxes-top{background:linear-gradient(165deg,rgba(255,255,255,.06),rgba(255,255,255,0) 32%),linear-gradient(180deg,#0b0b0f,#020203)!important;border:1px solid #dec892!important;box-shadow:0 0 8px rgba(222,200,146,.25)!important;color:#f1ede4!important}
html body .mxes.mxes.mxes .mxes-top :is(b,span,small,div,em,p){color:#f1ede4!important;-webkit-text-fill-color:#f1ede4!important}
html body .mxes.mxes.mxes .mxes-top :is(.mxes-bm,.mxes-st2,b){color:#ebd38f!important;-webkit-text-fill-color:#ebd38f!important}
html body .mxes.mxes.mxes .mxes-tabs{background:linear-gradient(180deg,#15161c,#08090c)!important;border:1px solid rgba(222,200,146,.6)!important}
html body .mxes.mxes.mxes .mxes-tabs.mxes-tabs button,html body .mxes.mxes.mxes .mxes-tabs.mxes-tabs button span{color:#f1ede4!important;-webkit-text-fill-color:#f1ede4!important;background:transparent!important}
html body .mxes.mxes.mxes .mxes-tabs.mxes-tabs button.on{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;box-shadow:none!important}
html body .mxes.mxes.mxes .mxes-tabs.mxes-tabs button.on,html body .mxes.mxes.mxes .mxes-tabs.mxes-tabs button.on span{color:#2a1c00!important;-webkit-text-fill-color:#2a1c00!important}
html body .mxes.mxes.mxes :is(.mxes-c,.mxes-ak){background:#f1ede4!important;border:1px solid #af8e3f!important;box-shadow:none!important;color:#1a1530!important}
html body .mxes.mxes.mxes :is(.mxes-c,.mxes-ak) :is(summary b,.tx b,b,span,p,label,small,li,h3,h4){color:#1a1530!important;-webkit-text-fill-color:#1a1530!important}
html body .mxes.mxes.mxes .mxes-ak>summary{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;border-radius:10px}
html body .mxes.mxes.mxes .mxes-ak>summary :is(b,.tx b,span,small,.tx){color:#2a1c00!important;-webkit-text-fill-color:#2a1c00!important}
html body .mxes.mxes.mxes :is(.mxes-az,.mxlm-zn){color:#4a4630!important;-webkit-text-fill-color:#4a4630!important;background:transparent!important}
html body .mxes.mxes.mxes :is(.mxes-ak>summary .ic,.mxes-ch .ic){background:rgba(42,28,0,.12)!important}
html body .mxes.mxes.mxes :is(input,select,textarea){background:#faf7ef!important;border:1px solid #af8e3f!important;color:#1a1530!important;-webkit-text-fill-color:#1a1530!important;color-scheme:light!important}
html body .mxes.mxes.mxes :is(input,textarea)::placeholder{color:#7d7660!important;-webkit-text-fill-color:#7d7660!important}
html body .mxes.mxes.mxes :is(.mxes-ki .mxes-kib,.mxes-b2,.mxes-bdb,.mxes-neu,.mxes-sn,.mxes-vt,.mxes-all){background:linear-gradient(180deg,#15161c,#08090c)!important;border:1px solid rgba(222,200,146,.7)!important;color:#ebd38f!important;-webkit-text-fill-color:#ebd38f!important}
html body .mxes.mxes.mxes .mxes-b1{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;border:1px solid #af8e3f!important;color:#2a1c00!important;-webkit-text-fill-color:#2a1c00!important}
html body .mxes.mxes.mxes :is(.mxlm-r,.mxes-p,.mxes-ml){background:#e2dac6!important;border:1px solid #c9b684!important;box-shadow:none!important;color:#1a1530!important}
html body .mxes.mxes.mxes .mxlm-r :is(b,span,small,.kc,div){color:#1a1530!important;-webkit-text-fill-color:#1a1530!important}
html body .mxes.mxes.mxes .mxlm-r .kc{color:#4a4630!important;-webkit-text-fill-color:#4a4630!important}
html body .mxes.mxes.mxes :is(.mxlm-add,.mxk-btn,.mxlm-s,.mxes-pm,.mxes-pp,.mxes-zm,.mxes-zp){background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;border:1px solid #af8e3f!important;color:#2a1c00!important;-webkit-text-fill-color:#2a1c00!important;box-shadow:none!important}
html body .mxes.mxes.mxes :is(.mxlm-x,.mxes-mlx){background:linear-gradient(180deg,#15161c,#08090c)!important;border:1px solid rgba(222,200,146,.6)!important;color:#ebd38f!important;-webkit-text-fill-color:#ebd38f!important}
html body .mxes.mxes.mxes :is(.mxes-p button,.mxes-pn,.mxes-pn b){color:#1a1530!important;-webkit-text-fill-color:#1a1530!important}
html body .mxes.mxes.mxes .mxlm-mn label{background:#f1ede4!important;color:#1a1530!important;-webkit-text-fill-color:#1a1530!important}
html body .mxes.mxes.mxes :is(.mxlm-mn p,.mxes-ml-t){color:#7a5a12!important;-webkit-text-fill-color:#7a5a12!important}
html body .mxes.mxes.mxes details.mxlm-tag{background:#f1ede4!important;border:1px solid #af8e3f!important}
html body .mxes.mxes.mxes details.mxlm-tag>summary{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#2a1c00!important}
html body .mxes.mxes.mxes details.mxlm-tag>summary *{color:#2a1c00!important;-webkit-text-fill-color:#2a1c00!important}
html body .mxes.mxes.mxes :is(.mxes-mehr>summary,.mxes-mi b,.mxes-mh b){color:#1a1530!important;-webkit-text-fill-color:#1a1530!important}
html body .mxes.mxes.mxes :is(.mxes-bz span){background:#e2dac6!important}
html body .mxes.mxes.mxes :is(.mxes-bz b,.mxes-bt1,.mxes-bf span){color:#1a1530!important;-webkit-text-fill-color:#1a1530!important}
html body .mxes.mxes.mxes .mxes-bz small{color:#4a4630!important;-webkit-text-fill-color:#4a4630!important}
/* 1.574.26 Mein Tag bisher (Seite Mein Tag): Kopf dunkel mit Gold, Liste Creme */
html body details.mxln-bisher.mxln-bisher{background:linear-gradient(165deg,rgba(255,255,255,.06),rgba(255,255,255,0) 32%),linear-gradient(180deg,#0b0b0f,#020203)!important;border:1px solid #dec892!important;box-shadow:0 0 8px rgba(222,200,146,.25)!important;color:#f1ede4!important}
html body details.mxln-bisher.mxln-bisher>summary b{color:#ebd38f!important;-webkit-text-fill-color:#ebd38f!important}
html body details.mxln-bisher.mxln-bisher>summary small,html body details.mxln-bisher.mxln-bisher>summary>em{color:#d6cdb4!important;-webkit-text-fill-color:#d6cdb4!important}
html body details.mxln-bisher.mxln-bisher>ul{background:#f1ede4!important;color:#1a1530!important}
html body details.mxln-bisher.mxln-bisher li{border-top:1px solid #c9b684!important}
html body details.mxln-bisher.mxln-bisher time{color:#4a4630!important}
html body details.mxln-bisher.mxln-bisher li b{color:#7a5a12!important}
html body details.mxln-bisher.mxln-bisher li small,html body details.mxln-bisher.mxln-bisher .leer{color:#1a1530!important;-webkit-text-fill-color:#1a1530!important}
/* 1.574.27 Mein Tag bisher: Karte ueber ihren Inhalt (Liste) erkannt, unabhaengig von Klassennamen */
html body .mxln div:has(>.mxln-zs),html body .mxln section:has(>.mxln-zs){background:#f1ede4!important;background-image:none!important;border:1px solid #af8e3f!important;outline:0!important;box-shadow:0 0 8px rgba(222,200,146,.25)!important;color:#1a1530!important}
html body .mxln div:has(>.mxln-zs)>.mxln-kt,html body .mxln div:has(>.mxln-zs)>div:first-child:has(span):not(.mxln-zs){background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;border:0!important;border-radius:10px!important;padding:6px 12px!important}
html body .mxln div:has(>.mxln-zs)>.mxln-kt *,html body .mxln div:has(>.mxln-zs)>.mxln-kt{color:#2a1c00!important;-webkit-text-fill-color:#2a1c00!important}
html body .mxln div:has(>.mxln-zs) .mxln-kt em,html body .mxln div:has(>.mxln-zs) .mxln-kt small{color:#4a3a10!important;-webkit-text-fill-color:#4a3a10!important}
/* 1.574.28 Logbuch: gruene Schrift in Karten dunkel */
html body .mxln div:has(>.mxln-zs)>:not(.mxln-zs):not(.mxln-info),html body .mxln div:has(>.mxln-zs)>:not(.mxln-zs):not(.mxln-info) *{color:#2a1c00!important;-webkit-text-fill-color:#2a1c00!important}
html body .mxln div:has(>.mxln-zs)>.mxln-info{color:#4a4630!important;-webkit-text-fill-color:#4a4630!important}
html body .mxln div:has(>.mxln-zs) .mxln-zs :is(time,small,span,b,em,div){-webkit-text-fill-color:currentColor!important}
html body .mxln.mxln .mxln-fr .mxln-kc small,html body .mxln.mxln .mxln-fr .mxln-kc small *{color:#3b3626!important;-webkit-text-fill-color:#3b3626!important}
html body .mxln.mxln .mxln-fr .mxln-kc :is(b,strong){color:#14112b!important;-webkit-text-fill-color:#14112b!important}
html body .mxln.mxln .mxln-fr .mxln-kc.mxln-uk b{color:#ebd38f!important;-webkit-text-fill-color:#ebd38f!important}
html body .mxln.mxln .mxln-fr .mxln-kc.mxln-uk small{color:#f1ede4!important;-webkit-text-fill-color:#f1ede4!important}
/* 1.574.29 volle Breite: alle Huellen um die App-Inhalte ohne seitlichen Rand (Handy/Tablet) */
@media(max-width:900px){
html body:not(:has(.mxa.mxn)) :is(div,section,main,article,figure,header):not([class*="mx"]):has(.mxum,.mxa,.mxln,.mxpm,.mxk,.mxbn,.mxnl){padding-left:0!important;padding-right:0!important;margin-left:0!important;margin-right:0!important;max-width:none!important;width:100%!important;border-left-width:0!important;border-right-width:0!important}
html body .site-content,html body .site-content .ast-container,html body #primary,html body .entry-content{padding-left:0!important;padding-right:0!important}
html body .site-content{padding-left:3px!important;padding-right:3px!important}
html body:not(:has(.mxa.mxn)) .mxa,html body:not(:has(.mxa.mxn)) .mxln,html body:not(:has(.mxa.mxn)) .mxpm{max-width:none!important;width:100%!important;margin-left:0!important;margin-right:0!important;left:0!important}
html body:not(:has(.mxa.mxn)) .mxa{padding-left:0!important;padding-right:0!important}
}
/* 1.574.33 Mein Tag: schwarzer Rahmen mit Gold, Reiter gold, Inhalte in Sand, Zaehler in Sand */
html body .mxdd.mxdd.mxdd{background:linear-gradient(165deg,rgba(255,255,255,.06),rgba(255,255,255,0) 32%),linear-gradient(180deg,#0b0b0f,#020203)!important;border:1px solid #dec892!important;color:#f1ede4!important;box-shadow:0 0 0 1px rgba(222,200,146,.12)!important}
html body .mxdd.mxdd .mxdd-top b,html body .mxdd.mxdd .mxdd-top>b{color:#ebd38f!important}
html body .mxdd.mxdd .mxdd-n{color:#ebd38f!important}
html body .mxdd.mxdd .mxdd-top .mxdd-pz.mxdd-pz{background:linear-gradient(180deg,#15161c,#08090c)!important;border:1px solid #dec892!important;color:#f1ede4!important;box-shadow:none!important}
html body .mxdd.mxdd .mxdd-top .mxdd-pz.mxdd-pz.on{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#2a1c00!important;border-color:#af8e3f!important}
html body .mxdd.mxdd .mxdd-pzi{color:#1a1530!important;-webkit-text-fill-color:#1a1530!important;font-weight:600}
html body .mxdd.mxdd .mxdd-fertig{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#2a1c00!important}
html body .mxdd.mxdd .mxdd-next{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#2a1c00!important;box-shadow:none!important}
html body .mxdd.mxdd .mxdd-next small,html body .mxdd.mxdd .mxdd-next span{color:#2a1c00!important}
html body .mxdd-w .mxdd-tabs.mxdd-tabs{background:linear-gradient(165deg,rgba(255,255,255,.06),rgba(255,255,255,0) 32%),linear-gradient(180deg,#0b0b0f,#020203)!important;border:1px solid #dec892!important;padding:5px!important}
html body .mxdd-w .mxdd-tabs.mxdd-tabs button{background:transparent!important;color:#f1ede4!important;border:1px solid rgba(222,200,146,.35)!important;box-shadow:none!important}
html body .mxdd-w .mxdd-tabs.mxdd-tabs button.on{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#2a1c00!important;border-color:#af8e3f!important}
html body .mxdd.mxdd .mxdd-ft a{color:#ebd38f!important}
/* geoeffnete Station: Kopf gold, Inhalt Sand */
html body .mxdd.mxdd .mxsn-p.mxsn-p{background:#e2dac6!important;border:1px solid #c9b684!important}
html body .mxdd.mxdd .mxsn-pk.mxsn-pk{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#2a1c00!important}
html body .mxdd.mxdd .mxsn-pk.mxsn-pk :is(b,i,small){color:#2a1c00!important}
html body .mxdd.mxdd .mxsn-x.mxsn-x{background:linear-gradient(180deg,#15161c,#08090c)!important;color:#ebd38f!important;border:1px solid #dec892!important}
/* Zaehler */
html body .mxdd-zk.mxdd-zk{background:#e2dac6!important;border:1px solid #c9b684!important}
html body .mxdd-zk.mxdd-zk>h4{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#2a1c00!important}
html body .mxdd-zk .mxdd-zc.mxdd-zc{background:#f1ede4!important;border:1px solid #c9b684!important;color:#1a1530!important}
html body .mxdd-zk .mxdd-zc .zn em{color:#1a1530!important}
html body .mxdd-zk .mxdd-zc .zs b{color:#7a5a12!important}html body .mxdd-zk .mxdd-zc .zs small{color:#4a4630!important}
html body .mxdd-zk .mxdd-zc .zp.zp{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#2a1c00!important}
html body .mxdd-zk .mxdd-zc .zp.zg{background:transparent!important;color:#7a5a12!important}
html body .mxdd-zk .mxdd-zc.zk{border-color:#af8e3f!important;background:#ece6d6!important}
/* 1.574.34 Frage an FLUX: Chips und Texte lesbar, Frage nicht mehr riesig */
html body .mxfq.mxfq .mxfq-p.mxfq-p{background:#f1ede4!important;color:#2a1c00!important;border:1px solid #c9b684!important;font-weight:700!important}
html body .mxfq.mxfq .mxfq-p.ok{background:#e9efdf!important;color:#2a1c00!important}
html body .mxfq.mxfq .mxfq-p.wait{background:#f6e7bd!important;color:#2a1c00!important;border-color:#af8e3f!important}
html body .mxfq.mxfq .mxfq-fq.mxfq-fq,html body .mxfq.mxfq .mxfq-fq b{font-size:1.02rem!important;line-height:1.45!important;font-weight:700!important;color:#1a1530!important}
html body .mxfq.mxfq .mxfq-wait.mxfq-wait{color:#4a4630!important;font-size:.95rem!important}
html body .mxfq.mxfq .mxfq-intro{color:#4a4630!important}
html body .mxfq.mxfq .mxcb-wkk>summary small{color:#4a4630!important}
html body .mxfq.mxfq .mxcb-wkk>summary em{background:#f1e2b4!important;color:#2a1c00!important}
html body .mxfq.mxfq .mxfq-a,html body .mxfq.mxfq .mxfq-a *{color:#1a1530!important}
html body .mxfq.mxfq .mxcb-fl{color:#4a4630!important}
/* 1.574.35 Traumdeutung: kein lila Rahmen, Luft am Rand, ruhige Ueberschriften, Eingaben und Analysen in Creme */
/* 1.581.2 Traumdeutung: Mentor-Portal-Optik (dunkles Violett, Lila-Rand, helle Schrift), ueberall gleich lesbar */
html body #mxtd.mxk-card{border:1.5px solid rgba(179,136,255,.75)!important;background:linear-gradient(180deg,#1b1048,#0e0a26)!important;box-shadow:0 0 22px rgba(150,100,255,.25)!important;margin:0!important;padding:18px!important;border-radius:20px!important;color:#fff!important}
html body #mxtd h3{margin:0 0 6px!important;font-family:Georgia,"Times New Roman",serif!important;font-size:22px!important;font-weight:700!important;line-height:1.25!important;color:#fff!important}
html body #mxtd h3 .mxk-small{font-family:inherit!important;font-size:12.5px!important;font-weight:700!important;color:#cfc6ff!important}
html body #mxtd h4{margin:18px 0 8px!important;font-size:16px!important;font-weight:800!important;color:#f0c862!important}
html body #mxtd .mxk-small,html body #mxtd p{color:#cfc6ff!important;font-size:14px!important;line-height:1.45!important}
html body #mxtd textarea{background:#0e0a26!important;border:1px solid rgba(179,136,255,.6)!important;border-radius:14px!important;padding:12px 14px!important;color:#fff!important;font-size:16px!important;box-shadow:0 0 10px rgba(150,100,255,.2)!important}
html body #mxtd textarea::placeholder{color:#a99fd6!important}
html body #mxtd .mxtd-bs{gap:10px!important;margin:12px 0 4px!important}
html body #mxtd .mxtd-bs .mxk-btn{border-radius:999px!important;background:linear-gradient(180deg,#f6dc8c,#dcb04a)!important;color:#2a1c00!important;border:0!important}
html body #mxtd .mxtd-bs .mxk-btn.mxk-btn2{background:transparent!important;color:#fff!important;border:1px solid rgba(179,136,255,.7)!important}
html body #mxtd .mxtd-u,html body .mxnn #mxtd .mxtd-u{background:linear-gradient(135deg,#7c4dff,#5b35d6)!important;border:0!important;color:#fff!important}
html body #mxtd .mxtd-a,html body .mxnn #mxtd .mxtd-a{background:#1b1442!important;border:1px solid rgba(179,136,255,.4)!important;color:#fff!important}
html body #mxtd .mxtd-i{color:#a99fd6!important}
html body #mxtd details.mxtd-an{background:#120c2e!important;border:1px solid rgba(255,255,255,.18)!important;color:#fff!important}
html body #mxtd details.mxtd-an>summary,html body #mxtd details.mxtd-an>summary *{color:#fff!important;font-size:15px!important;font-weight:700!important;line-height:1.4!important}
html body #mxtd details>summary{color:#f0c862!important}
html body #mxtd a{color:#f0c862!important}
/* 1.581.3 Knopf "Diesen Traum deuten": Lila (Mentor Portal), weisse Schrift, auch bei Maus drueber und Fokus gut lesbar */
html body .mxnn .mxnn-gh.mxnn-dtbtn,html body .mxnn-sh .mxnn-gh.mxnn-dtbtn,html body .mxnn-dt .mxnn-gh.mxnn-dtbtn{background:linear-gradient(135deg,#7c4dff,#5b35d6)!important;color:#fff!important;-webkit-text-fill-color:#fff!important;border:1px solid rgba(255,255,255,.35)!important;box-shadow:0 0 14px rgba(150,100,255,.35)!important}
html body .mxnn .mxnn-gh.mxnn-dtbtn:is(:hover,:focus,:active),html body .mxnn-sh .mxnn-gh.mxnn-dtbtn:is(:hover,:focus,:active),html body .mxnn-dt .mxnn-gh.mxnn-dtbtn:is(:hover,:focus,:active){background:linear-gradient(135deg,#9468ff,#6a45ea)!important;color:#fff!important;-webkit-text-fill-color:#fff!important;border-color:#f0c862!important}
/* 1.575.6: Logbuch – Knopf „Loslassen“ (Tragender Satz) lesbar; Kachel „Mein tragender Satz“ in der Farbe der Nachbar-Kacheln (Türkis) */
html body .mxln-gh.mxln-gh.mxln-gh,html body .mxln-sh .mxln-gh.mxln-gh{background:linear-gradient(180deg,#15161c,#08090c)!important;border:1px solid rgba(222,200,146,.6)!important;color:#ebd38f!important;-webkit-text-fill-color:#ebd38f!important;opacity:1!important}
html body .mxln-gh.mxln-gh.mxln-gh:disabled{color:#ebd38f!important;-webkit-text-fill-color:#ebd38f!important;opacity:.7!important}
html body .mxln.mxln.mxln .mxln-ubg>.mxln-uk.bg-satz,html body .mxln.mxln.mxln .mxln-fr .mxln-kc.mxln-uk.bg-satz,html body .mxln.mxln.mxln .mxln-kc.mxln-uk.bg-satz{background:color-mix(in srgb,#1a9a9a 16%,#f7fbfa)!important;border:2px solid color-mix(in srgb,#1a9a9a 55%,#fff)!important;box-shadow:none!important}
html body .mxln.mxln.mxln .mxln-uk.bg-satz b{color:#1a1530!important;-webkit-text-fill-color:#1a1530!important}
html body .mxln.mxln.mxln .mxln-uk.bg-satz small{color:#3d4a49!important;-webkit-text-fill-color:#3d4a49!important}
html body .mxln.mxln.mxln .mxln-uk.bg-satz:is(:hover,:focus,:active){background:color-mix(in srgb,#1a9a9a 24%,#f7fbfa)!important;border-color:#1a9a9a!important}
/* 1.575.10: Mein Glas glitzert und leuchtet; Zyklus-Kopfleiste liegt im Bild (gleiche Trennlinie wie Ernährung); Kacheln füllen die Rahmen bis unten gleich hoch */
html body .mxln.mxln.mxln .mxln-fr>.mxln-grp{display:flex!important;align-items:center;justify-content:space-between;gap:8px}
html body .mxln.mxln.mxln .mxln-fr>.mxln-grp .mxln-glasb.mxln-glasb{position:relative;overflow:visible;flex:none;display:inline-flex;align-items:center;gap:7px;height:36px;min-height:36px;margin:-6px 4px -6px 0;padding:0 16px 0 12px;border-radius:999px;border:2px solid #fff!important;background:linear-gradient(110deg,#0b0b0f 0%,#0b0b0f 36%,#5a4a1e 50%,#0b0b0f 64%,#0b0b0f 100%)!important;background-size:260% 100%!important;color:#fff!important;-webkit-text-fill-color:#fff!important;font-size:15px;font-weight:800;cursor:pointer;animation:mxlnshine 3s linear infinite,mxlnglow 2.2s ease-in-out infinite}
html body .mxln.mxln.mxln .mxln-fr>.mxln-grp .mxln-glasb.mxln-glasb *{background:transparent!important;color:#fff!important;-webkit-text-fill-color:#fff!important}
html body .mxln .mxln-glasb:before,html body .mxln .mxln-glasb:after,html body .mxln .mxln-glasb span:before,html body .mxln .mxln-glasb span:after{content:"✦";position:absolute;color:#fff;-webkit-text-fill-color:#fff;text-shadow:0 0 2px #000,0 0 3px #000,0 0 8px #fff;pointer-events:none;opacity:0;animation:mxlntwinkle 2.2s ease-in-out infinite}
html body .mxln .mxln-glasb:before{top:-12px;right:14px;font-size:20px}
html body .mxln .mxln-glasb:after{bottom:-11px;left:30px;font-size:16px;animation-delay:1.1s}
html body .mxln .mxln-glasb span{display:inline-block;position:relative;font-size:20px;line-height:1;transform-origin:50% 90%;animation:mxlnglas 6s ease-in-out infinite}
html body .mxln .mxln-glasb span:before{top:-10px;left:-9px;font-size:14px;animation-delay:.55s}
html body .mxln .mxln-glasb span:after{bottom:-7px;right:-11px;font-size:13px;animation-delay:1.65s}
@keyframes mxlnshine{0%{background-position:130% 0}100%{background-position:-130% 0}}
@keyframes mxlnglow{0%,100%{box-shadow:0 0 0 1px #000,0 0 8px 2px rgba(255,255,255,.7),0 0 16px 4px rgba(255,255,255,.35)}50%{box-shadow:0 0 0 1px #000,0 0 14px 5px rgba(255,255,255,1),0 0 28px 10px rgba(255,255,255,.65)}}
@keyframes mxlntwinkle{0%,100%{opacity:0;transform:scale(.3) rotate(0)}50%{opacity:1;transform:scale(1.3) rotate(40deg)}}
@keyframes mxlnglas{0%,70%,100%{transform:rotate(0)}76%{transform:rotate(-16deg)}82%{transform:rotate(13deg)}88%{transform:rotate(-8deg)}94%{transform:rotate(4deg)}}
@media(prefers-reduced-motion:reduce){html body .mxln .mxln-glasb,html body .mxln .mxln-glasb span,html body .mxln .mxln-glasb:before,html body .mxln .mxln-glasb:after,html body .mxln .mxln-glasb span:before,html body .mxln .mxln-glasb span:after{animation:none!important}html body .mxln .mxln-glasb:before,html body .mxln .mxln-glasb:after,html body .mxln .mxln-glasb span:before,html body .mxln .mxln-glasb span:after{opacity:1}}
html body .mxln.mxln.mxln .mxln-zyw{position:relative}
html body .mxln.mxln.mxln .mxln-zyw>.mxln-zyinf{position:absolute!important;top:auto!important;bottom:10px;left:10px;right:10px;width:auto!important;height:36px!important;min-height:36px!important;box-sizing:border-box!important;padding:0 8px 0 14px!important;border:2px solid #fff!important;border-radius:999px!important;background:linear-gradient(180deg,#d65f8c,#a63866)!important;color:#fff!important;-webkit-text-fill-color:#fff!important;font-size:13.5px!important;font-weight:800;gap:6px;z-index:3;animation:mxlnglowp 2.8s ease-in-out infinite}
html body .mxln.mxln.mxln .mxln-zyw>.mxln-zyinf{justify-content:center!important;flex-wrap:nowrap!important;white-space:nowrap!important;overflow:hidden;padding:0 10px!important;font-size:13px!important;gap:5px!important}
html body .mxln.mxln.mxln .mxln-zyw>.mxln-zyinf:after{content:"›"!important;display:inline!important;width:auto!important;height:auto!important;margin:0!important;padding:0!important;border-radius:0!important;background:transparent!important;color:#fff!important;-webkit-text-fill-color:#fff!important;font-size:20px!important;line-height:1!important}
html body .mxln.mxln.mxln .mxln-zyw>.mxln-pk{padding-bottom:54px!important}
html body .mxln.mxln.mxln .mxln-zyib{display:flex;align-items:center;justify-content:center;gap:8px;width:100%;box-sizing:border-box;min-height:46px;margin:12px 0;padding:0 18px;border:2px solid #fff!important;border-radius:999px;background:linear-gradient(180deg,#d65f8c,#a63866)!important;color:#fff!important;-webkit-text-fill-color:#fff!important;font-size:15.5px;font-weight:800;cursor:pointer;animation:mxlnglowp 2.8s ease-in-out infinite}
html body .mxln.mxln.mxln .mxln-zyib *{color:#fff!important;-webkit-text-fill-color:#fff!important;background:transparent!important}
html body .mxln.mxln.mxln .mxln-zyib b{font-size:22px;line-height:1}
@keyframes mxlnglowp{0%,100%{box-shadow:0 0 0 1px #7a2547,0 0 6px 1px rgba(255,255,255,.5)}50%{box-shadow:0 0 0 1px #7a2547,0 0 14px 4px rgba(255,255,255,.9),0 0 22px 6px rgba(214,95,140,.6)}}
@media(prefers-reduced-motion:reduce){html body .mxln .mxln-zyinf,html body .mxln .mxln-zyib{animation:none!important}}
html body .mxln.mxln.mxln .mxln-zyw>.mxln-pk>i,html body .mxln.mxln.mxln .mxln-pk[data-k="essen"]>i{display:flex!important}
html body .mxln.mxln.mxln .mxln-zyw>.mxln-pk:not(.ok)>i,html body .mxln.mxln.mxln .mxln-pk[data-k="essen"]:not(.ok)>i{display:none!important}
html body .mxln.mxln.mxln .mxln-zyw>.mxln-kc{border-radius:18px!important}
html body .mxln.mxln.mxln .mxln-zyw>.mxln-pk .mxln-pi{height:92px!important;border-radius:15px 15px 0 0!important}
html body .mxln.mxln.mxln .mxln-fr{display:flex;flex-direction:column}
html body .mxln.mxln.mxln .mxln-fr>.mxln-kg{flex:1 1 auto;grid-auto-rows:1fr;align-content:stretch}
html body .mxln.mxln.mxln .mxln-kc.mxln-pk>b{display:block;line-height:1.25;min-height:2.5em}
html body .mxln .mxln-kc.bg-satz small{display:-webkit-box;-webkit-line-clamp:3;-webkit-box-orient:vertical;overflow:hidden}
/* 1.575.15: Selbsterkenntnis – Bild-Karten wieder in ihren echten Farben (kein Abdunkeln/Entsättigen mehr, nur noch ein feiner Schatten unten) */
html body .mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane :is(.mxbn-stk,.mxbn-ueb .mxbn-ut) .mxbn-pi{filter:none!important;background-blend-mode:normal!important;box-shadow:inset 0 -18px 16px -14px rgba(2,2,3,.5)!important}
/* 1.575.24: Im Überblick (Logbuch und Selbsterkenntnis): Desktop 3 Kacheln je Reihe, Handy/App 2 je Reihe; bei 5 Kacheln füllt die letzte die Reihe */
@media(min-width:760px){html body .mxln.mxln .mxln-kg.mxln-ubg>.mxln-uk:last-child:nth-child(3n+2){grid-column:span 2!important}}
/* 1.575.28 Menue im Mentor Portal: Labor-Bereiche, BaseCamp und Tools bleiben Gold, nur die Portale sind lila */
html body.mxum-an .mxum.mxum.mxum.mp .mxum-i.mxum-i.mxum-i.mxum-g.mxum-g{--c:#dcb04a!important}
html body.mxum-an .mxum.mxum.mxum.mp .mxum-i.mxum-i.mxum-i.mxum-g.mxum-g:not(.on):is(:hover,:active){background:rgba(236,217,166,.1)!important}
html body.mxum-an .mxum.mxum.mxum.mp .mxum-i.mxum-i.mxum-i.mxum-g.mxum-g i{color:#dcb04a!important;filter:grayscale(1) sepia(1) saturate(2.6) brightness(1.08)!important}
html body.mxum-an .mxum.mxum.mxum.mp .mxum-i.mxum-i.mxum-i.mxum-g.mxum-g.on i{filter:grayscale(1) sepia(1) saturate(3) brightness(1.4) drop-shadow(0 0 6px rgba(246,220,140,.75))!important}
html body.mxum-an .mxum.mxum.mxum.mp .mxum-i.mxum-i.mxum-i.mxum-g.mxum-g span,html body.mxum-an .mxum.mxum.mxum.mp .mxum-i.mxum-i.mxum-i.mxum-g.mxum-g.on span{background:linear-gradient(180deg,#f6dc8c,#dcb04a)!important;color:#2a1c00!important;box-shadow:0 1px 6px rgba(150,110,20,.45)!important}
html body.mxum-an .mxum.mxum.mxum.mp .mxum-i.mxum-i.mxum-i.mxum-g.mxum-g.on span{box-shadow:0 0 10px 1px rgba(246,220,140,.85)!important}
html body.mxum-an .mxum.mxum.mxum.mp .mxum-i.mxum-i.mxum-i.mxum-g.mxum-g.on::after{background:#f6dc8c!important;box-shadow:0 0 9px 2px rgba(246,220,140,.9)!important}
/* 1.575.31 Ein Menue fuer beide Welten: nur der Knopf Mentor Portal ist immer lila, auch im BaseCamp */
html body.mxum-an .mxum.mxum.mxum .mxum-i.mxum-i.mxum-i.mxum-m.mxum-m{--c:#b890ff!important}
html body.mxum-an .mxum.mxum.mxum .mxum-i.mxum-i.mxum-i.mxum-m.mxum-m i{color:#b890ff!important;filter:grayscale(1) sepia(1) saturate(3) hue-rotate(232deg) brightness(1.3)!important}
html body.mxum-an .mxum.mxum.mxum .mxum-i.mxum-i.mxum-i.mxum-m.mxum-m.on i{filter:grayscale(1) sepia(1) saturate(3.4) hue-rotate(232deg) brightness(1.6) drop-shadow(0 0 7px rgba(184,144,255,.85))!important}
html body.mxum-an .mxum.mxum.mxum .mxum-i.mxum-i.mxum-i.mxum-m.mxum-m span,html body.mxum-an .mxum.mxum.mxum .mxum-i.mxum-i.mxum-i.mxum-m.mxum-m.on span{background:linear-gradient(180deg,#cfb3ff,#9a68ee)!important;color:#1d0a40!important;box-shadow:0 1px 6px rgba(120,70,220,.55)!important}
/* 1.575.32 Zwei feste Schilder auf jeder Seite: links BaseCamp (Gold), rechts Mentor Portal (Lila) */
html body.mxum-an .mxum.mxum.mxum .mxum-nm.mxum-nm{display:inline-flex!important;align-items:center;gap:4px;margin:0!important;padding:0 14px 1px!important;min-height:24px;font-size:13px!important;font-weight:800;text-decoration:none!important;cursor:pointer;border:0;top:-14px!important;-webkit-tap-highlight-color:transparent}
html body.mxum-an .mxum.mxum.mxum .mxum-nm.mxum-nl{left:16px!important;right:auto!important;background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#2a1c00!important}
html body.mxum-an .mxum.mxum.mxum .mxum-nm.mxum-nr{left:auto!important;right:16px!important;background:linear-gradient(180deg,#cfb3ff,#9a68ee)!important;color:#1d0a40!important}
html body.mxum-an .mxum.mxum.mxum .mxum-nm.mxum-nl.akt{box-shadow:0 0 10px 1px rgba(246,220,140,.85)!important}
html body.mxum-an .mxum.mxum.mxum .mxum-nm.mxum-nr.akt{box-shadow:0 0 10px 1px rgba(184,144,255,.85)!important}
html body.mxum-an .mxum.mxum.mxum .mxum-nm.mxum-nm:hover{filter:brightness(1.08)}
/* 1.575.33 Ein Rahmen fuer das Menue in beiden Welten: Gold, der zum Mentor-Portal-Bereich rechts hin in Lila uebergeht */
html body.mxum-an .mxum.mxum.mxum.mxum{border-color:transparent!important;box-shadow:-5px 0 14px rgba(236,217,166,.22),5px 0 14px rgba(184,144,255,.3),0 0 10px rgba(236,217,166,.12)!important}
html body.mxum-an .mxum.mxum.mxum.mxum::before{content:"";position:absolute;inset:-1px;padding:1px;border-radius:inherit;background:linear-gradient(90deg,#ecd9a6 0%,#dcb04a 58%,#b890ff 86%,#b890ff 100%);-webkit-mask:linear-gradient(#000 0 0) content-box,linear-gradient(#000 0 0);-webkit-mask-composite:xor;mask:linear-gradient(#000 0 0) content-box exclude,linear-gradient(#000 0 0);pointer-events:none}
html body.mxum-an .mxum.mxum.mxum.mxum::after{background:linear-gradient(90deg,transparent,rgba(236,217,166,.55) 30%,rgba(184,144,255,.6) 85%,transparent)!important}
/* 1.575.34 Der Zurueck-Knopf oben entfaellt ueberall (die Schilder BaseCamp und Mentor Portal fuehren zurueck) */
html body.mxum-an .mxco-zt-wrap,html body.mxum-an .mxco-zt,html body.mxum-an .mxsb a.mxco-zt{display:none!important}
/* 1.576.1 Leuchtender Stern: kleiner, weisslicher, weicher, langsamer (16 Sekunden pro Runde) */
@property --mxsc{syntax:"<color>";inherits:true;initial-value:#fffaf0}
@keyframes mxumrun{0%{offset-distance:0%;--mxsc:#fffaf0}30%{--mxsc:#fffaf0}46%{--mxsc:#f7f2ff}58%{--mxsc:#f7f2ff}74%{--mxsc:#fffaf0}100%{offset-distance:100%;--mxsc:#fffaf0}}
html body.mxum-an .mxum.mxum .mxum-st{position:absolute;left:0;top:0;z-index:0;width:30px;height:1px;margin:0;border-radius:99px;pointer-events:none;background:linear-gradient(90deg,transparent 0%,color-mix(in srgb,var(--mxsc) 18%,transparent) 35%,color-mix(in srgb,var(--mxsc) 60%,transparent) 75%,#fff 100%);offset-path:inset(0 round 20px);offset-anchor:100% 50%;offset-rotate:auto;animation:mxumrun 26s linear infinite;filter:blur(.4px) drop-shadow(0 0 1.5px #fff) drop-shadow(0 0 3px #fff) drop-shadow(0 0 5px var(--mxsc))}
html body.mxum-an .mxum.mxum .mxum-st::after{content:"";position:absolute;right:-1px;top:50%;width:2.5px;height:2.5px;margin-top:-1.25px;border-radius:50%;background:radial-gradient(circle,#fff 0 55%,rgba(255,255,255,.7) 75%,transparent 90%);box-shadow:0 0 3px 1px #fff,0 0 6px 2px rgba(255,255,255,.7),0 0 10px 3px var(--mxsc)}
@media(prefers-reduced-motion:reduce){html body.mxum-an .mxum.mxum .mxum-st{animation:none;display:none}}
/* 1.576.6 Handy/App: Menue kleiner, 5 Punkte pro Reihe, damit es auf 2 Zeilen passt */
@media(max-width:700px){
html body .mxum.mxum.mxum-pw{display:flex!important;flex-wrap:wrap!important;justify-content:center!important;gap:4px 0!important;padding:6px 3px 7px!important}
html body .mxum.mxum.mxum-pw .mxum-i.mxum-i.mxum-i{flex:0 0 20%!important;max-width:20%!important;width:20%!important}
html body.mxum-an .mxum.mxum.mxum.mxum-pw .mxum-i.mxum-i.mxum-i{min-height:48px!important;padding:2px 0 2px!important}
html body.mxum-an .mxum.mxum.mxum.mxum-pw .mxum-i.mxum-i.mxum-i i{width:27px!important;height:27px!important;font-size:19px!important}
html body.mxum-an .mxum.mxum.mxum.mxum-pw .mxum-i.mxum-i.mxum-i i svg{width:22px!important;height:22px!important}
html body.mxum-an .mxum.mxum.mxum.mxum-pw .mxum-i.mxum-i.mxum-i span,html body.mxum-an .mxum.mxum.mxum.mxum-pw .mxum-i.mxum-i.mxum-i.on span{font-size:10.5px!important;letter-spacing:-.2px;padding:0 2px!important;max-width:100%!important;white-space:nowrap}
html body.mxum-an .mxum.mxum.mxum.mxum-pw .mxum-i.mxum-i.mxum-i em{top:-4px!important;right:-2px!important;min-width:16px!important;height:16px!important;font-size:10px!important}
}
/* 1.576.8 Eigene Symbole fuer Stargates (Portalring) und Seelenportal (Torbogen mit Seelenstern) in hellem Lila mit Schein */
html body.mxum-an .mxum.mxum.mxum .mxum-i.mxum-i.mxum-i.mxum-m.mxum-m i.mxum-sv.mxum-sv{filter:drop-shadow(0 0 3px rgba(207,179,255,.9)) drop-shadow(0 0 7px rgba(184,144,255,.6))!important;color:#d9c4ff!important}
html body.mxum-an .mxum.mxum.mxum .mxum-i.mxum-i.mxum-i.mxum-m.mxum-m i.mxum-sv.mxum-sv svg{width:24px!important;height:24px!important}
@media(max-width:700px){html body.mxum-an .mxum.mxum.mxum.mxum-pw .mxum-i.mxum-i.mxum-i.mxum-m.mxum-m i.mxum-sv.mxum-sv svg{width:21px!important;height:21px!important}}
/* 1.576.10 Labor-Karte: grosse Bild-Karten (2 pro Reihe, letzte breit) statt schmaler Kacheln, ohne Plus-Knopf */
html body .mxl-ov .mxl-sh.mxl-sh .mxl-g{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;margin:6px 0 0}
html body .mxl-ov .mxl-sh.mxl-sh .mxl-g>.mxl-k:last-child:nth-child(odd){grid-column:1/-1}
html body .mxl-ov .mxl-sh.mxl-sh a.mxl-k.mxl-k{position:relative;display:flex;flex-direction:column;align-items:center;justify-content:flex-start;gap:5px;min-height:176px;padding:16px 10px 14px;box-sizing:border-box;text-align:center;text-decoration:none!important;border-radius:20px;border:1px solid rgba(222,200,146,.6)!important;background:radial-gradient(120% 70% at 50% 0%,color-mix(in srgb,var(--c) 48%,transparent),transparent 78%),linear-gradient(180deg,#14151b,#07080b)!important;box-shadow:0 0 10px rgba(222,200,146,.2),inset 0 1px 0 rgba(255,255,255,.07);overflow:hidden}
html body .mxl-ov .mxl-sh.mxl-sh a.mxl-k.mxl-k::before{content:"";position:absolute;left:18%;right:18%;top:0;height:2px;border-radius:0 0 4px 4px;background:color-mix(in srgb,var(--c) 70%,#fff);box-shadow:0 0 14px var(--c),0 0 4px #fff}
html body .mxl-ov .mxl-sh.mxl-sh .mxl-k .mxl-ic{display:grid;place-items:center;width:68px;height:68px;margin:2px 0 4px;border-radius:50%;font-style:normal;font-size:38px;line-height:1;background:radial-gradient(circle at 50% 38%,color-mix(in srgb,var(--c) 62%,#14141a),color-mix(in srgb,var(--c) 18%,#0b0b10) 78%);border:1.5px solid color-mix(in srgb,var(--c) 65%,#fff);box-shadow:0 0 20px color-mix(in srgb,var(--c) 85%,transparent),0 0 6px color-mix(in srgb,var(--c) 70%,#fff),inset 0 0 14px color-mix(in srgb,var(--c) 45%,transparent)}
html body .mxl-ov .mxl-sh.mxl-sh .mxl-k b{display:block;background:none!important;border:0!important;padding:0!important;color:#f6e7b8!important;font-size:17px;font-weight:800;line-height:1.2}
html body .mxl-ov .mxl-sh.mxl-sh .mxl-k .mxl-ds{display:block;color:#d9d2c0!important;font-size:12.5px;line-height:1.35;font-weight:500}
html body .mxl-ov .mxl-sh.mxl-sh .mxl-k .mxl-st{display:inline-block;margin-top:auto;padding:3px 10px;border-radius:99px;font-size:11.5px;font-weight:700;color:#cfc8b4!important;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.12)}
html body .mxl-ov .mxl-sh.mxl-sh .mxl-k .mxl-st.ok{color:#2a1c00!important;background:linear-gradient(180deg,#ebd38f,#d1ab56);border-color:transparent}
@media(max-width:430px){html body .mxl-ov .mxl-sh.mxl-sh a.mxl-k.mxl-k{min-height:164px;padding:14px 8px 12px}html body .mxl-ov .mxl-sh.mxl-sh .mxl-k .mxl-ic{width:60px;height:60px;font-size:34px}html body .mxl-ov .mxl-sh.mxl-sh .mxl-k b{font-size:15.5px}html body .mxl-ov .mxl-sh.mxl-sh .mxl-k .mxl-ds{font-size:11.5px}}
@media(min-width:700px){html body .mxl-ov .mxl-sh.mxl-sh{max-width:640px!important}}
/* 1.576.11 Seelenportal-Karte: Auswertung als ganze Zeile */
html body .mxum-ov .mxum-sh .mxum-g .mxum-t.voll{grid-column:1/-1!important}
/* 1.576.13 Stargates und Seelenportal: grosse leuchtende Bild-Karten wie bei Labor (2 pro Reihe) */
html body .mxum-ov.gross .mxum-sh.mxum-sh .mxum-g{grid-template-columns:repeat(2,minmax(0,1fr))!important;gap:10px!important;margin-top:8px}
html body .mxum-ov.gross .mxum-sh.mxum-sh .mxum-g>.mxum-t:last-child:nth-child(odd){grid-column:1/-1!important}
html body .mxum-ov.gross .mxum-sh.mxum-sh .mxum-g>.mxum-t:nth-child(4n+1){--c:#c3a2ff}
html body .mxum-ov.gross .mxum-sh.mxum-sh .mxum-g>.mxum-t:nth-child(4n+2){--c:#8fb8ff}
html body .mxum-ov.gross .mxum-sh.mxum-sh .mxum-g>.mxum-t:nth-child(4n+3){--c:#ff9ad8}
html body .mxum-ov.gross .mxum-sh.mxum-sh .mxum-g>.mxum-t:nth-child(4n+4){--c:#86e6cc}
html body .mxum-ov.gross .mxum-sh.mxum-sh .mxum-t.mxum-t{position:relative!important;display:flex!important;flex-direction:column!important;align-items:center!important;justify-content:flex-start!important;gap:5px!important;min-height:170px!important;padding:16px 10px 14px!important;text-align:center;border-radius:20px!important;border:1px solid rgba(222,200,146,.6)!important;background:radial-gradient(120% 70% at 50% 0%,color-mix(in srgb,var(--c) 48%,transparent),transparent 78%),linear-gradient(180deg,#14151b,#07080b)!important;box-shadow:0 0 10px rgba(222,200,146,.2),inset 0 1px 0 rgba(255,255,255,.07)!important;overflow:hidden}
html body .mxum-ov.gross .mxum-sh.mxum-sh .mxum-t.mxum-t::before{content:"";position:absolute;left:18%;right:18%;top:0;height:2px;border-radius:0 0 4px 4px;background:color-mix(in srgb,var(--c) 70%,#fff);box-shadow:0 0 14px var(--c),0 0 4px #fff}
html body .mxum-ov.gross .mxum-sh.mxum-sh .mxum-t i{display:grid!important;place-items:center;flex:none;width:68px!important;height:68px;margin:2px 0 4px;border-radius:50%;font-size:36px!important;line-height:1;filter:none!important;background:radial-gradient(circle at 50% 38%,color-mix(in srgb,var(--c) 62%,#14141a),color-mix(in srgb,var(--c) 18%,#0b0b10) 78%);border:1.5px solid color-mix(in srgb,var(--c) 65%,#fff);box-shadow:0 0 20px color-mix(in srgb,var(--c) 85%,transparent),0 0 6px color-mix(in srgb,var(--c) 70%,#fff),inset 0 0 14px color-mix(in srgb,var(--c) 45%,transparent)}
html body .mxum-ov.gross .mxum-sh.mxum-sh .mxum-t span{align-items:center;text-align:center;gap:4px}
html body .mxum-ov.gross .mxum-sh.mxum-sh .mxum-t b{color:#f6e7b8!important;font-size:17px!important;font-weight:800;line-height:1.2}
html body .mxum-ov.gross .mxum-sh.mxum-sh .mxum-t small{color:#d9d2c0!important;font-size:12.5px!important;line-height:1.35;font-weight:500}
html body .mxum-ov.gross .mxum-sh.mxum-sh .mxum-t u{display:none!important}
@media(max-width:430px){html body .mxum-ov.gross .mxum-sh.mxum-sh .mxum-t.mxum-t{min-height:158px!important;padding:14px 8px 12px!important}html body .mxum-ov.gross .mxum-sh.mxum-sh .mxum-t i{width:60px!important;height:60px;font-size:32px!important}html body .mxum-ov.gross .mxum-sh.mxum-sh .mxum-t b{font-size:15.5px!important}html body .mxum-ov.gross .mxum-sh.mxum-sh .mxum-t small{font-size:11.5px!important}}
@media(min-width:700px){html body .mxum-ov.gross .mxum-sh.mxum-sh{max-width:640px!important}}
/* 1.576.16 Mein Tag / Check In, Kacheln unter Ueben: wie die Labor-Karten (glanzschwarz mit Goldrand, goldene Schrift), damit sie sich vom Sand-Hintergrund abheben */
html body.mxum-s .mxdd .mxdd-k{background:linear-gradient(180deg,#14151b,#07080b)!important;border:1px solid rgba(222,200,146,.65)!important;box-shadow:0 0 10px rgba(222,200,146,.22),inset 0 1px 0 rgba(255,255,255,.07)!important}
html body.mxum-s .mxdd .mxdd-k b{background:transparent!important;color:#f6e7b8!important;opacity:1!important}
html body.mxum-s .mxdd .mxdd-k small{background:transparent!important;color:#d9d2c0!important;opacity:1!important}
html body.mxum-s .mxdd .mxdd-k em{background:rgba(255,255,255,.14)!important;color:#fff!important}
html body.mxum-s .mxdd .mxdd-k .mxdd-hn{background:rgba(255,255,255,.96)!important;color:#3a2a80!important}
html body.mxum-s .mxdd .mxdd-k:not(.ok) span:not(.mxdd-sz){background:linear-gradient(160deg,#3a2a80,#241457)!important}
html body.mxum-s .mxdd .mxdd-k.ok{box-shadow:0 0 6px rgba(222,200,146,.15)!important}
html body.mxum-s .mxdd .mxdd-k.ok b,html body.mxum-s .mxdd .mxdd-k.ok small{color:#cfc8b4!important}
html body.mxum-s .mxdd .mxdd-k.ok span:not(.mxdd-sz){background:linear-gradient(160deg,#4a4858,#2c2b36)!important}
/* 1.576.15 Eigene Symbole in Stargates/Seelenportal-Karten: weiss mit Farbschein */
html body .mxum-ov.gross .mxum-sh.mxum-sh .mxum-t i svg{display:block;width:40px!important;height:40px!important;color:color-mix(in srgb,var(--c) 30%,#fff);filter:drop-shadow(0 0 4px color-mix(in srgb,var(--c) 80%,transparent))}
@media(max-width:430px){html body .mxum-ov.gross .mxum-sh.mxum-sh .mxum-t i svg{width:34px!important;height:34px!important}}
/* 1.730.1 Seelenportal mit Erklärpunkten: Karte am Computer breit, Kacheln kompakt, damit nichts gescrollt werden muss; am Handy nur Titel und Zeile */
@media(min-width:700px){html body .mxum-ov.gross .mxum-sh.mxum-sh:has(.mxum-vl){max-width:1000px!important;width:calc(100vw - 40px)!important}
html body .mxum-ov.gross .mxum-sh.mxum-sh:has(.mxum-vl) .mxum-g{gap:12px!important}
html body .mxum-ov.gross .mxum-sh.mxum-sh:has(.mxum-vl) .mxum-t.mxum-t{min-height:0!important;padding:12px 16px 12px!important;gap:3px!important}
html body .mxum-ov.gross .mxum-sh.mxum-sh:has(.mxum-vl) .mxum-t i{width:52px!important;height:52px;margin:0 0 2px}
html body .mxum-ov.gross .mxum-sh.mxum-sh:has(.mxum-vl) .mxum-t i svg{width:32px!important;height:32px!important}
html body .mxum-ov.gross .mxum-sh.mxum-sh:has(.mxum-vl) .mxum-t .mxum-vl{margin:8px 0 0;gap:4px}
html body .mxum-ov.gross .mxum-sh.mxum-sh:has(.mxum-vl) .mxum-t .mxum-vl li{font-size:.84rem;line-height:1.3}}
@media(max-width:699px){html body .mxum-ov .mxum-sh .mxum-g .mxum-t .mxum-vl{display:none!important}}
/* 1.576.17 Atmen: Bereiche (Wochenplan, BOLT) lassen sich mit sichtbarem Pfeil zuklappen */
html body .mxat .mxat-pc{display:flex;align-items:center;justify-content:center;gap:8px;width:100%;min-height:44px;margin:0 0 10px;padding:0 14px;border-radius:14px;border:1px solid rgba(222,200,146,.6);background:linear-gradient(180deg,#15161c,#08090c);color:#ebd38f;font:inherit;font-size:15px;font-weight:800;cursor:pointer}
html body .mxat .mxat-pan .mxat-pc:last-child{margin:10px 0 0}
html body .mxat .mxat-kt button::after{content:"\25BE";margin-left:6px;font-size:14px;opacity:.9}
html body .mxat .mxat-kt button.on::after{content:"\25B4"}
/* 1.578.0 Atmen: Dauer je Planeintrag */
html body .mxat .mxat-pz{flex-wrap:wrap}
html body .mxat .mxat-pz select.mxat-ds{flex:1 1 100%;min-height:44px;margin-top:6px;font-size:15px}
/* 1.578.1 Hypnose: aktive Knöpfe (z. B. Klang an) mit weißer Schrift */
html body .mxe-chip input:checked+span,html body .mxe-chip input:checked+span *{color:#fff!important;-webkit-text-fill-color:#fff!important}
/* 1.579.0 Atmen: Wochenplan als Tageskarten, Bereiche als klappbare Karten */
html body .mxat .mxat-uv{display:grid!important;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:10px;margin:8px 0 16px}
html body .mxat .mxat-uv>div{display:block!important;padding:0!important;border-radius:16px;overflow:hidden;background:#f6efe0;border:1px solid rgba(180,140,60,.45);color:#2a1c00}
html body .mxat .mxat-uv>div>b{display:block;padding:7px 12px;background:linear-gradient(180deg,#15161c,#08090c);color:#ebd38f;font-size:15px;letter-spacing:.04em}
html body .mxat .mxat-uv>div>div{padding:10px 12px;font-size:14.5px;line-height:1.45}
html body .mxat .mxat-uv>div>div span{color:#7a5a10;font-weight:700}
html body .mxat .mxat-uv>div.heute{border:2px solid #d1ab56;box-shadow:0 0 0 3px rgba(235,211,143,.45)}
html body .mxat .mxat-uv>div.heute>b::after{content:" · heute";color:#fff}
html body .mxat details.mxat-wk{margin:12px 0;border-radius:16px;border:1px solid rgba(222,200,146,.65);background:linear-gradient(180deg,#15161c,#08090c);overflow:hidden}
html body .mxat details.mxat-wk>summary{display:flex;align-items:center;gap:12px;padding:14px 16px;cursor:pointer;list-style:none;color:#f6e7b8}
html body .mxat details.mxat-wk>summary::-webkit-details-marker{display:none}
html body .mxat details.mxat-wk>summary::after{content:"\25BE";margin-left:auto;font-size:20px;color:#ebd38f}
html body .mxat details.mxat-wk[open]>summary::after{content:"\25B4"}
html body .mxat details.mxat-wk>summary i{font-style:normal;font-size:26px}
html body .mxat details.mxat-wk>summary span{display:flex;flex-direction:column}
html body .mxat details.mxat-wk>summary b{font-size:17px;color:#f6e7b8}
html body .mxat details.mxat-wk>summary small{font-size:13.5px;color:#e8dcc0}
html body .mxat details.mxat-wk[open]{background:#f6efe0;color:#2a1c00}
html body .mxat details.mxat-wk[open]>summary{background:linear-gradient(180deg,#15161c,#08090c)}
html body .mxat details.mxat-wk>:not(summary){margin-left:14px;margin-right:14px}
html body .mxat details.mxat-wk>:last-child{margin-bottom:14px}
/* 1.586.0 Atem-Wochenplan: Schrift auf den schwarzen Zeilen und in den Tageskoepfen lesbar (helle Schrift erzwungen) */
html body .mxat.mxat.mxat.mxat details.mxat-wk>summary,html body .mxat.mxat.mxat.mxat details.mxat-wk>summary span{color:#f6e7b8!important;-webkit-text-fill-color:#f6e7b8!important;opacity:1!important}
html body .mxat.mxat.mxat.mxat details.mxat-wk>summary b{color:#f6e7b8!important;-webkit-text-fill-color:#f6e7b8!important;opacity:1!important}
html body .mxat.mxat.mxat.mxat details.mxat-wk>summary small{color:#f1ede4!important;-webkit-text-fill-color:#f1ede4!important;opacity:1!important}
html body .mxat.mxat.mxat.mxat details.mxat-wk>summary::after{color:#ebd38f!important;-webkit-text-fill-color:#ebd38f!important}
html body .mxat.mxat.mxat.mxat .mxat-uv>div>b{color:#ebd38f!important;-webkit-text-fill-color:#ebd38f!important;opacity:1!important}
html body .mxat.mxat.mxat.mxat .mxat-uv>div.heute>b::after{color:#fff!important;-webkit-text-fill-color:#fff!important}
/* 1.579.2 Atmen: Dauer-Auswahl direkt auf der Kachel, "Mehr" bleibt in der Kachel */
html body .mxat .mxat-tdl{display:flex;align-items:center;gap:8px;margin:0 0 8px;color:#2a1c00;font-weight:800;font-size:14.5px}
html body .mxat select.mxat-td{flex:1;min-height:44px;font-size:15px;border-radius:12px;border:1.5px solid #d1ab56;background:#fffaf0;color:#2a1c00;padding:0 10px}
html body .mxat .mxat-t.auf{grid-column:auto!important;align-self:start}
html body .mxat .mxat-t .mxat-tp{margin-top:10px;padding:10px 12px;border-radius:12px;background:#f6efe0;border:1px solid rgba(180,140,60,.4);text-align:left}
html body .mxat .mxat-t .mxat-tp p{margin:0 0 8px;font-size:14px;line-height:1.5}
html body .mxat .mxat-t .mxat-tp p:last-child{margin-bottom:0}
/* 1.579.5 Mein Fortschritt: Kachel in Gold eingefärbt, geht nicht mehr unter */
html body .mxfn-ek.mxfn-ek.mxfn-ek,html body .mxnn .mxfn-ek.mxfn-ek.mxfn-ek,html body .mxbn.mxbn .mxfn-ek.mxfn-ek.mxfn-ek{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;border:1px solid #f6e7b8!important;box-shadow:0 0 14px rgba(235,211,143,.45)!important;color:#2a1c00!important}
html body .mxfn-ek.mxfn-ek.mxfn-ek :is(.tx b,.kz,.kz em,.ch,b,strong){color:#2a1c00!important;-webkit-text-fill-color:#2a1c00!important}
html body .mxfn-ek.mxfn-ek.mxfn-ek :is(.tx small,small,span){color:#4a3606!important;-webkit-text-fill-color:#4a3606!important}
/* Ruhe: kein Weichzeichnen hinter Flaechen (das ist der Hauptgrund fuers Blinken am Handy) */
html body *,html body *::before,html body *::after{-webkit-backdrop-filter:none!important;backdrop-filter:none!important}
/* 1.585.2 Auswertungs-Kachel lesbar (helle Schrift) und Bild-Karten in Nachtlabor, Logbuch und Selbsterkenntnis im Look der Labor-Karten */
html body .mxnn .mxnn-rh .mxnn-wt5>.mxfn-ek.mxfn-ek.mxfn-ek.mxfn-ek .tx b,html body .mxbn .mxbn-ug .mxfn-ek.mxfn-ek.mxfn-ek.mxfn-ek .tx b{color:#f6e7b8!important;-webkit-text-fill-color:#f6e7b8!important;opacity:1!important}
html body .mxnn .mxnn-rh .mxnn-wt5>.mxfn-ek.mxfn-ek.mxfn-ek.mxfn-ek .tx small,html body .mxbn .mxbn-ug .mxfn-ek.mxfn-ek.mxfn-ek.mxfn-ek .tx small{color:#f1ede4!important;-webkit-text-fill-color:#f1ede4!important;opacity:1!important}
html body .mxnn .mxnn-fo4 .mxnn-fp.mxnn-fp.mxnn-fp,html body .mxbn .mxbn-stk.mxbn-stk.mxbn-stk:not(.breit){position:relative!important;display:flex!important;flex-direction:column!important;align-items:center!important;justify-content:flex-start!important;gap:5px!important;min-height:164px!important;padding:16px 10px 14px!important;box-sizing:border-box!important;text-align:center!important;border-radius:20px!important;border:1px solid rgba(222,200,146,.6)!important;background:radial-gradient(120% 70% at 50% 0%,color-mix(in srgb,var(--cc) 48%,transparent),transparent 78%),linear-gradient(180deg,#14151b,#07080b)!important;box-shadow:0 0 10px rgba(222,200,146,.2),inset 0 1px 0 rgba(255,255,255,.07)!important;overflow:hidden!important;color:#f6e7b8!important}
html body .mxnn .mxnn-fo4 .mxnn-fp{--cc:var(--f,#7c5cff)}html body .mxbn .mxbn-stk{--cc:var(--tc,#7c5cff)}
html body .mxnn .mxnn-fp::before,html body .mxbn .mxbn-stk:not(.breit)::before{content:"";position:absolute;left:18%;right:18%;top:0;height:2px;border-radius:0 0 4px 4px;background:color-mix(in srgb,var(--cc) 70%,#fff);box-shadow:0 0 14px var(--cc),0 0 4px #fff}
html body .mxnn .mxnn-fp .mxnn-pi,html body .mxbn .mxbn-stk:not(.breit) .mxbn-pi{display:none!important}
html body .mxnn .mxnn-fp .mxnn-ic,html body .mxbn .mxbn-stk:not(.breit)>i{display:grid!important;place-items:center;position:static!important;width:68px!important;height:68px!important;margin:2px 0 4px!important;padding:0!important;border-radius:50%!important;font-style:normal;font-size:38px!important;line-height:1!important;background:radial-gradient(circle at 50% 38%,color-mix(in srgb,var(--cc) 62%,#14141a),color-mix(in srgb,var(--cc) 18%,#0b0b10) 78%)!important;border:1.5px solid color-mix(in srgb,var(--cc) 65%,#fff)!important;box-shadow:0 0 20px color-mix(in srgb,var(--cc) 85%,transparent),0 0 6px color-mix(in srgb,var(--cc) 70%,#fff),inset 0 0 14px color-mix(in srgb,var(--cc) 45%,transparent)!important;color:#fff!important}
html body .mxnn .mxnn-fp b,html body .mxbn .mxbn-stk:not(.breit) b{display:block!important;padding:0!important;background:none!important;border:0!important;color:#f6e7b8!important;font-size:17px!important;font-weight:800!important;line-height:1.2!important;text-align:center!important}
html body .mxnn .mxnn-fp small,html body .mxbn .mxbn-stk:not(.breit) small{display:block!important;padding:0!important;color:#d9d2c0!important;font-size:12.5px!important;line-height:1.35!important;font-weight:500!important;text-align:center!important}
html body .mxnn .mxnn-fp small.mxnn-fph{display:inline-block!important;padding:3px 10px!important;border-radius:99px;font-size:11.5px!important;font-weight:700!important;color:#2a1c00!important;background:linear-gradient(180deg,#ebd38f,#d1ab56)}
html body .mxnn .mxnn-fp::after,html body .mxbn .mxbn-stk:not(.breit)::after{content:"";position:absolute;left:16px;right:16px;bottom:8px;height:3px;border-radius:3px;background:linear-gradient(to right,color-mix(in srgb,var(--cc) 75%,#fff) var(--p,0%),rgba(255,255,255,.14) var(--p,0%))}
html body .mxnn .mxnn-fp.on,html body .mxbn .mxbn-stk.on{box-shadow:0 0 0 2px #f0c862,0 0 16px rgba(240,200,98,.45)!important}
html body .mxnn .mxnn-fp .mxnn-fpk{top:8px!important;right:8px!important}
@media(max-width:430px){html body .mxnn .mxnn-fo4 .mxnn-fp.mxnn-fp.mxnn-fp,html body .mxbn .mxbn-stk.mxbn-stk.mxbn-stk:not(.breit){min-height:156px!important;padding:14px 8px 14px!important}html body .mxnn .mxnn-fp .mxnn-ic,html body .mxbn .mxbn-stk:not(.breit)>i{width:60px!important;height:60px!important;font-size:34px!important}html body .mxnn .mxnn-fp b,html body .mxbn .mxbn-stk:not(.breit) b{font-size:15.5px!important}}
/* 1.585.5 Logbuch: Bild-Karten im Look der Labor-Karten, mit heller, gut lesbarer Schrift (Symbol statt Bild) */
html body .mxln.mxln.mxln .mxln-fr .mxln-kc.mxln-pk{position:relative!important;display:flex!important;flex-direction:column!important;align-items:center!important;justify-content:flex-start!important;gap:5px!important;min-height:158px!important;padding:14px 8px 14px!important;box-sizing:border-box!important;text-align:center!important;border-radius:20px!important;border:1.5px solid color-mix(in srgb,var(--c,#7c5cff) 78%,#fff)!important;background:radial-gradient(130% 95% at 50% 0%,color-mix(in srgb,var(--c,#7c5cff) 92%,transparent),color-mix(in srgb,var(--c,#7c5cff) 30%,transparent) 55%,transparent 88%),linear-gradient(180deg,#1a1b23,#08090c)!important;box-shadow:0 0 18px color-mix(in srgb,var(--c,#7c5cff) 60%,transparent),inset 0 1px 0 rgba(255,255,255,.12)!important;overflow:hidden!important}
html body .mxln.mxln.mxln .mxln-fr .mxln-kc.mxln-pk::before{content:"";position:absolute;left:18%;right:18%;top:0;height:3px;border-radius:0 0 4px 4px;background:color-mix(in srgb,var(--c,#7c5cff) 55%,#fff);box-shadow:0 0 18px var(--c,#7c5cff),0 0 6px #fff}
html body .mxln.mxln.mxln .mxln-fr .mxln-kc.mxln-pk .mxln-pi{display:none!important}
html body .mxln.mxln.mxln .mxln-fr .mxln-kc.mxln-pk>i,html body .mxln.mxln.mxln .mxln-fr .mxln-kc.mxln-pk.ok>i,html body .mxln.mxln.mxln .mxln-fr .mxln-kc.mxln-pk:not(.ok)>i{display:grid!important;place-items:center;position:static!important;width:58px!important;height:58px!important;margin:2px 0 3px!important;padding:0!important;border-radius:50%!important;font-style:normal;font-size:30px!important;line-height:1!important;background:radial-gradient(circle at 50% 38%,color-mix(in srgb,var(--c,#7c5cff) 62%,#14141a),color-mix(in srgb,var(--c,#7c5cff) 18%,#0b0b10) 78%)!important;border:1.5px solid color-mix(in srgb,var(--c,#7c5cff) 65%,#fff)!important;box-shadow:0 0 18px color-mix(in srgb,var(--c,#7c5cff) 85%,transparent),inset 0 0 12px color-mix(in srgb,var(--c,#7c5cff) 45%,transparent)!important;color:#fff!important;-webkit-text-fill-color:#fff!important}
html body .mxln.mxln.mxln .mxln-fr .mxln-kc.mxln-pk.ok>i{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#2a1c00!important;-webkit-text-fill-color:#2a1c00!important;border-color:#f6e7b8!important}
html body .mxln.mxln.mxln .mxln-fr .mxln-kc.mxln-pk>b,html body .mxln.mxln.mxln .mxln-fr .mxln-kc.mxln-pk>b *{display:block!important;min-height:0!important;padding:0 4px!important;background:none!important;border:0!important;color:#f6e7b8!important;-webkit-text-fill-color:#f6e7b8!important;font-size:15.5px!important;font-weight:800!important;line-height:1.2!important;text-align:center!important}
html body .mxln.mxln.mxln .mxln-fr .mxln-kc.mxln-pk>small,html body .mxln.mxln.mxln .mxln-fr .mxln-kc.mxln-pk>small *{display:block!important;padding:0 4px!important;color:#e6dfcc!important;-webkit-text-fill-color:#e6dfcc!important;font-size:12px!important;line-height:1.35!important;font-weight:500!important;text-align:center!important}
html body .mxln.mxln.mxln .mxln-fr .mxln-zyw>.mxln-kc.mxln-pk{padding-bottom:62px!important;border-radius:20px!important}
html body .mxln.mxln.mxln .mxln-fr .mxln-kc.mxln-pk.sel{box-shadow:0 0 0 2px #f0c862,0 0 16px rgba(240,200,98,.45)!important}
html body .mxln.mxln.mxln .mxln-fr .mxln-kc.mxln-pk.mxln-warn{border-color:#ff9a8a!important}
/* 1.587.0 Selbsterkenntnis ruhiger: "Wer war heute am Steuer?" ist wieder dunkel mit feinem Goldrand (die goldene Flaeche aus 1.585.6 entfaellt), nur der Knopf "Gerade am Steuer" leuchtet gold */
html body .mxbn.mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane .mxbn-vbk{background:linear-gradient(180deg,#15161c,#08090c)!important;border:1px solid rgba(222,200,146,.6)!important;box-shadow:none!important}
html body .mxbn.mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane .mxbn-vbk *{color:#f1ede4!important;-webkit-text-fill-color:#f1ede4!important}
html body .mxbn.mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane .mxbn-vbk :is(.mxbn-vbt,b){color:#ebd38f!important;-webkit-text-fill-color:#ebd38f!important}
html body .mxbn.mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane .mxbn-vbk .mxbn-bar{background:rgba(222,200,146,.22)!important;box-shadow:none}
html body .mxbn.mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane .mxbn-vbk .mxbn-bar *{background:linear-gradient(90deg,#af8e3f,#ebd38f)!important}
html body .mxbn.mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane .mxbn-vbk .mxbn-sel,html body .mxbn.mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane .mxbn-vbk .mxbn-sel *{background:#0b0b0f!important;border-color:rgba(222,200,146,.75)!important;color:#f6e7b8!important;-webkit-text-fill-color:#f6e7b8!important}
/* 1.587.0 Der Beobachter ist kein Aspekt, sondern die Ebene darueber: eigene Zeile in der Auswahl, eigene Linie ueber dem Tagesbalken, eigene Kachel */
html body .mxbn .mxbn-bbz.mxbn-bbz,html body .mxbn-sh.mxbn-sh .mxbn-bbz.mxbn-bbz,html body .mxbn .mxbn-bbz.mxbn-bbz:is(:hover,:focus,:active),html body .mxbn-sh.mxbn-sh .mxbn-bbz.mxbn-bbz:is(:hover,:focus,:active){display:flex!important;align-items:center!important;gap:12px!important;width:100%!important;min-height:66px!important;box-sizing:border-box!important;margin:0 0 14px!important;padding:10px 14px!important;border-radius:16px!important;border:1px solid #f6e7b8!important;background:linear-gradient(180deg,#15161c,#08090c)!important;box-shadow:0 0 14px rgba(235,211,143,.45)!important;text-align:left!important;cursor:pointer}
html body .mxbn .mxbn-bbz.mxbn-bbz>i,html body .mxbn-sh.mxbn-sh .mxbn-bbz.mxbn-bbz>i{flex:none;display:grid;place-items:center;width:46px;height:46px;border-radius:50%;border:1px solid #f6e7b8;background:rgba(222,200,146,.15);font-style:normal;font-size:24px;line-height:1}
html body .mxbn .mxbn-bbz.mxbn-bbz>span,html body .mxbn-sh.mxbn-sh .mxbn-bbz.mxbn-bbz>span{display:flex;flex-direction:column;gap:2px;min-width:0}
html body .mxbn .mxbn-bbz.mxbn-bbz b,html body .mxbn-sh.mxbn-sh .mxbn-bbz.mxbn-bbz b{font-size:17px;font-weight:800;line-height:1.2;color:#f6e7b8!important;-webkit-text-fill-color:#f6e7b8!important}
html body .mxbn .mxbn-bbz.mxbn-bbz small,html body .mxbn-sh.mxbn-sh .mxbn-bbz.mxbn-bbz small{font-size:12.5px;font-weight:600;line-height:1.3;color:#f1ede4!important;-webkit-text-fill-color:#f1ede4!important}
html body .mxbn .mxbn-bbz.mxbn-bbz.on,html body .mxbn-sh.mxbn-sh .mxbn-bbz.mxbn-bbz.on,html body .mxbn .mxbn-bbz.mxbn-bbz.on:is(:hover,:focus,:active),html body .mxbn-sh.mxbn-sh .mxbn-bbz.mxbn-bbz.on:is(:hover,:focus,:active){background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;border-color:#f6e7b8!important}
html body .mxbn .mxbn-bbz.mxbn-bbz.on :is(b,small),html body .mxbn-sh.mxbn-sh .mxbn-bbz.mxbn-bbz.on :is(b,small){color:#2a1c00!important;-webkit-text-fill-color:#2a1c00!important}
html body .mxbn .mxbn-bbz.mxbn-bbz.on>i,html body .mxbn-sh.mxbn-sh .mxbn-bbz.mxbn-bbz.on>i{background:#15161c;border-color:#15161c}
html body .mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane .mxbn-eha.beob.beob,html body .mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane .mxbn-eha.beob.beob:hover{background:linear-gradient(180deg,#15161c,#08090c)!important;border:1px solid #f6e7b8!important;box-shadow:0 0 14px rgba(235,211,143,.45)!important}
html body .mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane .mxbn-eha.beob.beob *,html body .mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane .mxbn-eha.beob.beob:hover *{color:#f6e7b8!important;-webkit-text-fill-color:#f6e7b8!important}
html body .mxbn .mxbn-bbl,html body .mxbn-sh .mxbn-bbl{display:flex;height:4px;margin:0 0 4px;border-radius:99px;overflow:hidden;background:rgba(222,200,146,.22)}
html body .mxbn .mxbn-bbl i,html body .mxbn-sh .mxbn-bbl i{display:block;height:100%;min-width:0;background:transparent}
html body .mxbn .mxbn-bbl i.on{min-width:6px;background:#fff;box-shadow:0 0 8px #f6e7b8}
html body .mxbn-sh .mxbn-bbl{background:rgba(175,142,63,.55)}html body .mxbn-sh .mxbn-bbl i.on{min-width:6px;background:#15161c}
html body .mxbn .mxbn-bbt.mxbn-bbt,html body .mxbn-sh .mxbn-bbt.mxbn-bbt{margin:0!important;font-size:12.5px!important;font-weight:700!important;line-height:1.3}
html body .mxbn.mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane .mxbn-vbk .mxbn-leg{align-items:center}
html body .mxbn.mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane .mxbn-vbk .mxbn-bbt{margin-left:auto!important;color:#f6e7b8!important;-webkit-text-fill-color:#f6e7b8!important}
html body .mxbn-sh .mxbn-bbt.mxbn-bbt{margin-top:8px!important;color:#2a1c00!important;-webkit-text-fill-color:#2a1c00!important}
html body .mxbn.mxbn.mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane .mxbn-vbk .mxbn-bar i.bo,html body .mxbn-sh .mxbn-bar i.bo{background:transparent!important}
/* 1.587.0 Fenster (Am Steuer, Trigger usw.): die weisse Karte mit farbigem Rand ist jetzt ruhiges helles Sand mit feinem Goldrand */
html body .mxbn-sh .mxbn-scard.mxbn-scard{background:#f4efe2!important;border:1px solid rgba(175,142,63,.55)!important;box-shadow:none!important}
/* 1.585.10 Selbsterkenntnis: die vier Karten tiefschwarz mit Farbschein, ohne grauen Streifen */
html body .mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane .mxbn-stk.mxbn-stk.mxbn-stk:not(.breit),html body .mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane .mxbn-stk.mxbn-stk.mxbn-stk:not(.breit):is(:hover,:focus,:active),html body .mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane .mxbn-stk.mxbn-stk.mxbn-stk:not(.breit).on{background:radial-gradient(130% 95% at 50% 0%,color-mix(in srgb,var(--tc,#7c5cff) 80%,transparent),color-mix(in srgb,var(--tc,#7c5cff) 26%,transparent) 55%,transparent 88%),linear-gradient(180deg,#1a1b23,#08090c)!important;border:1.5px solid color-mix(in srgb,var(--tc,#7c5cff) 75%,#fff)!important;box-shadow:0 0 16px color-mix(in srgb,var(--tc,#7c5cff) 50%,transparent),inset 0 1px 0 rgba(255,255,255,.1)!important}
html body .mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane .mxbn-stk.mxbn-stk.mxbn-stk:not(.breit).on{box-shadow:0 0 0 2px #f0c862,0 0 16px rgba(240,200,98,.45)!important}
html body .mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane .mxbn-stk.mxbn-stk.mxbn-stk:not(.breit)::after{background:linear-gradient(to right,color-mix(in srgb,var(--tc,#7c5cff) 75%,#fff) var(--p,0%),rgba(255,255,255,.14) var(--p,0%))!important;box-shadow:none!important}
/* 1.585.11 Mein Glas: Knopf kompakt und Text im Glas-Fenster lesbar */
html body .mxln.mxln.mxln.mxln .mxln-fr>.mxln-grp .mxln-glasb.mxln-glasb{width:auto!important;max-width:none!important;flex:0 0 auto!important;margin:-6px 0 -6px auto!important;white-space:nowrap!important;border:1.5px solid #f6e7b8!important;padding:0 16px 0 12px!important}
html body .mxln.mxln.mxln.mxln .mxln-fr>.mxln-grp>:first-child:not(.mxln-glasb){flex:1 1 auto;min-width:0}
html body .mxln-sh.mxln-sh.mxln-sh.mxln-sh.mxln-sh.mxln-sh p.mxln-gl-l.mxln-gl-l.mxln-gl-l.mxln-gl-l{color:#ebd38f!important;-webkit-text-fill-color:#ebd38f!important}
html body .mxln-sh.mxln-sh.mxln-sh.mxln-sh.mxln-sh.mxln-sh p.mxln-info.mxln-info.mxln-info.mxln-info:is(:has(~ .mxln-gl-l),.mxln-gl-l ~ .mxln-info){color:#e6dfcc!important;-webkit-text-fill-color:#e6dfcc!important}
/* 1.585.12 Matrix & Realitaet: Im Ueberblick vier Kacheln immer 2x2 */
html body .mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane .mxbn-ueb .mxbn-ug.mxbn-ug:has(>:nth-child(4):last-child){grid-template-columns:repeat(2,minmax(0,1fr))!important;gap:10px!important}
html body .mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane .mxbn-ueb .mxbn-ug.mxbn-ug:has(>:nth-child(4):last-child)>*{grid-column:auto!important;min-height:92px!important}
/* 1.585.13: Matrix Überblick – Untertitel in den vier Kacheln zentriert */
html body .mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane .mxbn-ueb .mxbn-ug.mxbn-ug>*{text-align:center!important;align-items:center!important}
html body .mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane .mxbn-ueb .mxbn-ug.mxbn-ug>* small,html body .mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane .mxbn-ueb .mxbn-ug.mxbn-ug>* .tx,html body .mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane .mxbn-ueb .mxbn-ug.mxbn-ug>* b{display:block!important;width:100%!important;text-align:center!important;margin-left:auto!important;margin-right:auto!important}
/* 1.585.15: In der App bleibt beim Oeffnen einer Karte die untere App-Leiste sichtbar */
html.mxapp:not(.mxapp-web) body .mxum-ov,html.mxapp:not(.mxapp-web) body .mxl-ov,html.mxapp:not(.mxapp-web) body .mxnn-ov,html.mxapp:not(.mxapp-web) body .mxci-ov,html.mxapp:not(.mxapp-web) body .mxfn-ov,html.mxapp:not(.mxapp-web) body .mxme-ov,html.mxapp:not(.mxapp-web) body .mxqe-ov,html.mxapp:not(.mxapp-web) body .mxg-ov,html.mxapp:not(.mxapp-web) body .mxdl-ov,html.mxapp:not(.mxapp-web) body #mxlr-ov,html.mxapp:not(.mxapp-web) body #mxmp-ov,html.mxapp:not(.mxapp-web) body #mxe-ov,html.mxapp:not(.mxapp-web) body #mxw-ov,html.mxapp:not(.mxapp-web) body #mxzk-ov,html.mxapp:not(.mxapp-web) body #mxbc-ov{bottom:66px!important}
html.mxapp:not(.mxapp-web) body .mxum-ov .mxum-sh.mxum-sh,html.mxapp:not(.mxapp-web) body .mxl-ov .mxl-sh{max-height:calc(100dvh - 106px)!important}
/* 1.585.16: Finden & Verstehen aufgeraeumt (dunkle Felder, Filter im Rahmen, kleine Chips); App-Leiste bleibt sichtbar */
html body #mxfv-ov#mxfv-ov#mxfv-ov .mxfv-p{gap:12px}
html body #mxfv-ov#mxfv-ov#mxfv-ov form.mxfv-f input.mxfv-q,html body #mxfv-ov#mxfv-ov#mxfv-ov .mxfv-fq,html body #mxfv-ov#mxfv-ov#mxfv-ov .mxfv-fb select,html body #mxfv-ov#mxfv-ov#mxfv-ov .mxfv-dr input{background:linear-gradient(180deg,#15161c,#08090c)!important;border:1px solid rgba(222,200,146,.6)!important;color:#f1ede4!important;-webkit-text-fill-color:#f1ede4!important;border-radius:12px!important}
html body #mxfv-ov#mxfv-ov#mxfv-ov .mxfv-q::placeholder,html body #mxfv-ov#mxfv-ov#mxfv-ov .mxfv-fq::placeholder{color:#a89f86!important;-webkit-text-fill-color:#a89f86!important}
html body #mxfv-ov#mxfv-ov#mxfv-ov .mxfv-fb{margin:0;padding:10px 12px 12px;border:1px solid rgba(222,200,146,.35);border-radius:16px;background:rgba(255,255,255,.03)}
html body #mxfv-ov#mxfv-ov#mxfv-ov .mxfv-fb .mxfv-fbt{margin:0 0 8px;font-size:.72rem;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:#ebd38f}
html body #mxfv-ov#mxfv-ov#mxfv-ov .mxfv-fb .mxfv-fl{margin:0 0 8px;gap:10px}html body #mxfv-ov#mxfv-ov#mxfv-ov .mxfv-fb .mxfv-fl:last-child{margin-bottom:0}
html body #mxfv-ov#mxfv-ov#mxfv-ov .mxfv-fb .mxfv-fl span{font-size:.72rem;font-weight:700;color:#d6cdb4!important}
html body #mxfv-ov#mxfv-ov#mxfv-ov .mxfv-fb select{height:44px;font-size:15px}
html body #mxfv-ov#mxfv-ov#mxfv-ov .mxfv-st{margin-top:4px}html body #mxfv-ov#mxfv-ov#mxfv-ov .mxfv-st p{margin:0 0 6px;font-size:.72rem;font-weight:800;letter-spacing:.08em;text-transform:uppercase}
html body #mxfv-ov#mxfv-ov#mxfv-ov .mxfv-chs{display:flex;flex-wrap:wrap;gap:8px}
html body #mxfv-ov#mxfv-ov#mxfv-ov .mxfv-ch{width:auto!important;min-height:0!important;padding:7px 14px!important;border-radius:999px!important;background:rgba(255,255,255,.05)!important;border:1px solid rgba(222,200,146,.5)!important;color:#f1ede4!important;-webkit-text-fill-color:#f1ede4!important;font-size:.88rem!important;font-weight:600}
html body #mxfv-ov#mxfv-ov#mxfv-ov .mxfv-fh{margin:10px 0 0;font-size:.85rem;line-height:1.45;color:#d6cdb4!important}
html.mxapp:not(.mxapp-web) body #mxfv-ov,html.mxapp:not(.mxapp-web) body .mxbn-sh,html.mxapp:not(.mxapp-web) body .mxln-sh,html.mxapp:not(.mxapp-web) body .mxnn-sh,html.mxapp:not(.mxapp-web) body .mxdd-ao,html.mxapp:not(.mxapp-web) body .mxdd-jm,html.mxapp:not(.mxapp-web) body .mxdd-sh,html.mxapp:not(.mxapp-web) body .mxdd-zko,html.mxapp:not(.mxapp-web) body .mxjz-sh,html.mxapp:not(.mxapp-web) body .mxmr-sh,html.mxapp:not(.mxapp-web) body #mxgp-karte,html.mxapp:not(.mxapp-web) body #mxlq{bottom:66px!important}
html.mxapp:not(.mxapp-web) body #mxfv-ov .mxfv-c{height:calc(100dvh - 66px - 5dvh)!important}
html body .mxnn-sh .mxnn-sb.mxnn-sb{background:#f3effd!important}
html body .mxnn-sh .mxnn-sb.mxnn-sb :is(p,small,.mxk-small,.mxnn-info):not(#mxtd *){color:#4a3a85!important;-webkit-text-fill-color:#4a3a85!important}
html body #mxtd#mxtd.mxk-card{background:#f8f5ff!important;border:1px solid #cfc3f2!important;box-shadow:none!important;color:#2a1a5c!important}
html body #mxtd#mxtd h3,html body #mxtd#mxtd h3 .mxk-small{color:#2a1a5c!important;-webkit-text-fill-color:#2a1a5c!important}
html body #mxtd#mxtd h4,html body #mxtd#mxtd details>summary,html body #mxtd#mxtd a{color:#5b3fc4!important;-webkit-text-fill-color:#5b3fc4!important}
html body #mxtd#mxtd .mxk-small,html body #mxtd#mxtd p{color:#4a3a85!important;-webkit-text-fill-color:#4a3a85!important}
html body #mxtd#mxtd textarea{background:#fff!important;border:1px solid #cfc3f2!important;box-shadow:none!important;color:#2a1a5c!important;-webkit-text-fill-color:#2a1a5c!important}
html body #mxtd#mxtd textarea::placeholder{color:#7a6fa8!important;-webkit-text-fill-color:#7a6fa8!important}
html body #mxtd#mxtd .mxtd-bs .mxk-btn{background:#6d4fd0!important;color:#fff!important;-webkit-text-fill-color:#fff!important}
html body #mxtd#mxtd .mxtd-bs .mxk-btn.mxk-btn2{background:#ddd3f7!important;color:#2a1a5c!important;-webkit-text-fill-color:#2a1a5c!important;border:0!important}
html body #mxtd#mxtd .mxtd-u,html body .mxnn #mxtd#mxtd .mxtd-u{background:#6d4fd0!important;color:#fff!important;-webkit-text-fill-color:#fff!important}
html body #mxtd#mxtd .mxtd-a,html body .mxnn #mxtd#mxtd .mxtd-a{background:#fff!important;border:0!important;color:#2a1a5c!important;-webkit-text-fill-color:#2a1a5c!important}
html body #mxtd#mxtd .mxtd-i{color:#7a6fa8!important}
html body #mxtd#mxtd details.mxtd-an{background:#fff!important;border:0!important;box-shadow:0 1px 0 #e4dcf8;color:#2a1a5c!important}
html body #mxtd#mxtd details.mxtd-an>summary,html body #mxtd#mxtd details.mxtd-an>summary *{color:#2a1a5c!important;-webkit-text-fill-color:#2a1a5c!important;font-size:15px!important;font-weight:700!important}
html body #mxtd#mxtd details.mxtd-an .mxk-small{color:#6a5fa0!important;-webkit-text-fill-color:#6a5fa0!important}
html body .mxum-ov .mxum-sh .mxum-g .mxum-t .mxum-vl{display:grid;gap:6px;margin:10px 0 0;padding:0;list-style:none;text-align:left}
html body .mxum-ov .mxum-sh .mxum-g .mxum-t .mxum-vl li{margin:0;padding:0;font-size:.8rem;font-weight:600;line-height:1.3;color:#ece6ff;-webkit-text-fill-color:#ece6ff}
/* 1.592.0 Atmen: Wochenplan selbst ändern ordentlich (eine Zeile je Tageszeit, Tage aufklappbar, Speichern immer sichtbar) */
html body .mxat .mxat-alle{margin:10px 0 12px;padding:12px;border-radius:14px;background:linear-gradient(180deg,#15161c,#08090c);border:1px solid rgba(222,200,146,.65)}
html body .mxat .mxat-alle>b{display:block;color:#f6e7b8!important;font-size:16px}
html body .mxat .mxat-alle>small{display:block;margin:2px 0 10px;color:#f1ede4!important;font-size:13px}
html body .mxat .mxat-alle .mxat-pr>span{color:#f6e7b8}
html body .mxat .mxat-tage{display:grid;gap:8px}
html body .mxat details.mxat-tag{border-radius:14px;border:1px solid rgba(180,140,60,.45);background:#fffaf0;color:#2a1c00;overflow:hidden}
html body .mxat details.mxat-tag>summary{display:flex;align-items:center;gap:10px;padding:11px 14px;cursor:pointer;list-style:none;color:#2a1c00}
html body .mxat details.mxat-tag>summary::-webkit-details-marker{display:none}
html body .mxat details.mxat-tag>summary::after{content:"\25BE";margin-left:auto;color:#8a6a1a;font-size:18px}
html body .mxat details.mxat-tag[open]>summary::after{content:"\25B4"}
html body .mxat details.mxat-tag>summary b{flex:0 0 auto;font-size:15.5px;color:#2a1c00}
html body .mxat details.mxat-tag>summary b em{font-style:normal;font-size:11.5px;font-weight:700;margin-left:6px;padding:2px 8px;border-radius:99px;background:#15161c;color:#ebd38f}
html body .mxat details.mxat-tag>summary small{min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;color:#6b5a30;font-size:13px}
html body .mxat details.mxat-tag[open]>summary{border-bottom:1px solid rgba(180,140,60,.3)}
html body .mxat details.mxat-tag[open]>summary small{display:none}
html body .mxat details.mxat-tag>.mxat-pr{margin:10px 12px 0}
html body .mxat details.mxat-tag>.mxat-pr:last-child{margin-bottom:12px}
html body .mxat .mxat-pr{display:grid;grid-template-columns:72px minmax(0,1fr) 118px;gap:8px;align-items:center}
html body .mxat .mxat-pr>span{font-size:14px;font-weight:700}
html body .mxat .mxat-pr select{width:100%;min-width:0;min-height:44px;font-size:15px;margin:0}
html body .mxat .mxat-pr select.mxat-ds{margin:0;font-size:13.5px}
@media(max-width:560px){html body .mxat .mxat-pr{grid-template-columns:64px minmax(0,1fr) 98px;gap:6px}html body .mxat .mxat-pr select.mxat-ds{font-size:12.5px}}
html body .mxat .mxat-alle .mxat-pr{margin:0 0 8px}
html body .mxat .mxat-sb{position:sticky;bottom:0;z-index:5;display:flex;gap:10px;align-items:center;margin:14px -14px 0;padding:10px 14px;background:#f6efe0;border-top:1px solid rgba(180,140,60,.45)}
html body .mxat .mxat-sb .mxk-btn{flex:1 1 auto}
html body .mxat .mxat-del{flex:0 0 auto;min-height:44px;padding:0 12px;border:0;background:none;color:#b42318;font:inherit;font-size:13.5px;font-weight:700;text-decoration:underline;cursor:pointer}
/* 1.593.0 Logbuch: „Mein Tag bisher“ wie die anderen Kacheln (goldener Kopfbalken, dunkler Körper, Einträge in Creme) */
html body .mxln.mxln.mxln .mxln-bt.mxln-bt{padding:0 0 10px!important;border:1px solid rgba(222,200,146,.65)!important;border-radius:16px!important;background:linear-gradient(180deg,#15161c,#08090c)!important;overflow:hidden}
html body .mxln.mxln.mxln .mxln-bt.mxln-bt>.mxln-bth{margin:0 0 10px!important;padding:11px 14px!important;align-items:center;background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;border-radius:0!important}
html body .mxln.mxln.mxln .mxln-bt.mxln-bt>.mxln-bth b{font-size:17px!important;color:#2a1c00!important;-webkit-text-fill-color:#2a1c00!important}
html body .mxln.mxln.mxln .mxln-bt.mxln-bt>.mxln-bth small{font-size:13px!important;color:#4a3a10!important;-webkit-text-fill-color:#4a3a10!important}
html body .mxln.mxln.mxln .mxln-bt.mxln-bt>.mxln-info{margin:auto!important;padding:14px 18px!important;text-align:center;font-size:14px!important;line-height:1.45;color:#e8dcc0!important;-webkit-text-fill-color:#e8dcc0!important;background:none!important}
html body .mxln.mxln.mxln .mxln-bt.mxln-bt .mxln-zs{padding:0 10px!important;gap:6px!important;background:none!important}
html body .mxln.mxln.mxln .mxln-bt.mxln-bt .mxln-zi{padding:7px 10px!important;border-radius:10px!important;background:rgba(255,255,255,.05)!important;border:1px solid rgba(222,200,146,.22)!important}
html body .mxln.mxln.mxln .mxln-bt.mxln-bt .mxln-zi time,html body .mxln.mxln.mxln .mxln-bt.mxln-bt .mxln-zi b{color:#ebd38f!important;-webkit-text-fill-color:#ebd38f!important}
html body .mxln.mxln.mxln .mxln-bt.mxln-bt .mxln-zi,html body .mxln.mxln.mxln .mxln-bt.mxln-bt .mxln-zi span,html body .mxln.mxln.mxln .mxln-bt.mxln-bt .mxln-zi span span{color:#f6efdc!important;-webkit-text-fill-color:#f6efdc!important}
html body .mxln.mxln.mxln .mxln-bt.mxln-bt .mxln-zi b{-webkit-text-fill-color:#ebd38f!important}
html body .mxln.mxln.mxln .mxln-bt.mxln-bt .mxln-zi i{background:#2a2417!important}
/* 1.593.1 Atmen: Schrift in der dunklen Kachel „Für alle 7 Tage“ hell, Dauer-Feld breit genug */
html body .mxat.mxat.mxat.mxat .mxat-alle>b{color:#f6e7b8!important;-webkit-text-fill-color:#f6e7b8!important}
html body .mxat.mxat.mxat.mxat .mxat-alle>small{color:#f1ede4!important;-webkit-text-fill-color:#f1ede4!important}
html body .mxat.mxat.mxat.mxat .mxat-alle .mxat-pr>span{color:#f6e7b8!important;-webkit-text-fill-color:#f6e7b8!important}
html body .mxat.mxat .mxat-pr{grid-template-columns:72px minmax(0,1fr) 156px}
@media(max-width:560px){html body .mxat.mxat .mxat-pr{grid-template-columns:62px minmax(0,1fr) 128px}}
/* 1.594.0 Atmen: Mein Wochenplan als Tabelle (Tage untereinander, Tageszeiten nebeneinander) */
html body .mxat .mxat-wp{margin:8px 0 16px;border-radius:16px;overflow:hidden;border:1px solid rgba(180,140,60,.55);background:#fffaf0}
html body .mxat .mxat-wk0,html body .mxat .mxat-wz{display:grid;grid-template-columns:130px repeat(3,minmax(0,1fr));align-items:center}
html body .mxat .mxat-wk0{background:linear-gradient(180deg,#15161c,#08090c)}
html body .mxat.mxat.mxat .mxat-wk0>span{padding:10px 12px;font-size:14px;font-weight:800;letter-spacing:.03em;color:#ebd38f!important;-webkit-text-fill-color:#ebd38f!important}
html body .mxat .mxat-wz{border-top:1px solid rgba(180,140,60,.28)}
html body .mxat .mxat-wz:nth-child(even){background:#fbf3e2}
html body .mxat.mxat.mxat .mxat-wz>b{padding:11px 12px;font-size:15px;color:#2a1c00!important;-webkit-text-fill-color:#2a1c00!important}
html body .mxat .mxat-wz>b em{display:inline-block;margin-left:7px;padding:2px 8px;border-radius:99px;background:#15161c;color:#ebd38f;font-size:11.5px;font-style:normal;font-weight:700}
html body .mxat.mxat.mxat .mxat-wz>.c{padding:11px 12px;font-size:14.5px;line-height:1.35;color:#2a1c00!important;-webkit-text-fill-color:#2a1c00!important;min-width:0;overflow-wrap:anywhere}
html body .mxat.mxat.mxat .mxat-wz>.c small{display:block;font-size:12px;color:#7a5a10!important;-webkit-text-fill-color:#7a5a10!important}
html body .mxat.mxat.mxat .mxat-wz>.c.leer{color:#b3a37c!important;-webkit-text-fill-color:#b3a37c!important}
html body .mxat .mxat-wz.heute{background:#f6e6b4;box-shadow:inset 0 0 0 2px #d1ab56}
@media(max-width:700px){html body .mxat .mxat-wk0{display:none}html body .mxat .mxat-wz{grid-template-columns:1fr;padding:0 0 8px}html body .mxat .mxat-wz>b{background:linear-gradient(180deg,#15161c,#08090c);margin:0 0 6px}html body .mxat.mxat.mxat .mxat-wz>b{color:#ebd38f!important;-webkit-text-fill-color:#ebd38f!important}html body .mxat .mxat-wz>.c{display:grid;grid-template-columns:78px minmax(0,1fr);gap:8px;padding:5px 12px}html body .mxat .mxat-wz>.c::before{content:attr(data-l);font-weight:800;color:#7a5a10}html body .mxat .mxat-wz>.c.leer{display:none}}
/* 1.594.1 Check-in: grauer Link „Tragenden Satz anpassen oder ändern“ unten in der Satz-Karte */
html body a.mxjz-sl.mxjz-sl{display:block;margin:12px 0 0;padding:4px 0;text-align:center;font-size:13px;font-weight:600;color:#7d7766!important;-webkit-text-fill-color:#7d7766!important;text-decoration:none!important;background:none!important;border:0!important}
html body a.mxjz-sl.mxjz-sl:hover{color:#5a5546!important;-webkit-text-fill-color:#5a5546!important;text-decoration:underline!important}
/* 1.594.2 Atmen Wochenplan: Schild „heute“ gold auf schwarz lesbar */
html body .mxat.mxat.mxat .mxat-wz>b em,html body .mxat.mxat.mxat .mxat-wz.heute>b em{background:#15161c!important;color:#ebd38f!important;-webkit-text-fill-color:#ebd38f!important}
@media(max-width:700px){html body .mxat.mxat.mxat .mxat-wz>b em{background:#ebd38f!important;color:#15161c!important;-webkit-text-fill-color:#15161c!important}}
/* 1.595.0 Atmen Wochenplan: ✏️ je Tag zum Ändern direkt in der Tabelle, „Alle Tage ändern“ oben */
html body .mxat [hidden]{display:none!important}
html body .mxat .mxat-wtop{display:flex;justify-content:flex-end;margin:0 0 6px}
html body .mxat .mxat-wk0,html body .mxat .mxat-wz{grid-template-columns:130px repeat(3,minmax(0,1fr)) 104px}
html body .mxat .mxat-wz>.ed{padding:6px 8px;text-align:right}
html body .mxat.mxat button.mxat-ed{display:inline-flex;align-items:center;gap:4px;min-height:38px;padding:0 12px;border-radius:99px;border:1px solid #af8e3f;background:linear-gradient(180deg,#15161c,#08090c);color:#ebd38f!important;-webkit-text-fill-color:#ebd38f!important;font:inherit;font-size:13.5px;font-weight:700;cursor:pointer}
html body .mxat.mxat button.mxat-ed[aria-expanded="true"]{background:#ebd38f;color:#15161c!important;-webkit-text-fill-color:#15161c!important}
html body .mxat .mxat-wz>.mxat-ep{grid-column:1/-1;padding:10px 14px 14px;border-top:1px solid rgba(180,140,60,.4);background:#fffaf0}
html body .mxat .mxat-ep .mxat-pr{margin:0 0 8px;max-width:820px}
html body .mxat .mxat-ep .mxat-pr>span{color:#2a1c00}
html body .mxat .mxat-eb{display:flex;gap:12px;align-items:center;margin:10px 0 0}
html body .mxat .mxat-eb .mxk-btn{flex:0 1 auto;min-width:150px}
html body .mxat .mxat-alle{margin:0 0 12px}
html body .mxat .mxat-alle .mxat-eb .mxat-del{color:#f1ede4;-webkit-text-fill-color:#f1ede4}
@media(max-width:700px){
html body .mxat .mxat-wz{position:relative}
html body .mxat .mxat-wz>.ed{position:absolute;top:2px;right:6px;padding:0}
html body .mxat.mxat button.mxat-ed{min-height:36px;padding:0 10px;font-size:13px}
html body .mxat .mxat-wz>.mxat-ep{padding:10px 12px 12px}
}
/* 1.595.0 Tippfelder (Gefühl, Körper u. a.) in Check-in und Logbuch: Knopf „Eintragen“ gold mit dunkler Schrift, überall lesbar */
html body .mxtp.mxtp.mxtp .mxtp-add.mxtp-add{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#2a1c00!important;-webkit-text-fill-color:#2a1c00!important;font-weight:800!important;opacity:1!important}
html body .mxtp.mxtp.mxtp .mxtp-add.mxtp-add:disabled{opacity:.6!important}
CSS;
}

add_action( 'wp_head', function () {
	if ( ! is_user_logged_in() || wp_doing_ajax() ) { return; }
	echo '<style id="mxds-css">' . mxds_css() . '</style>';
}, 99 );

/* 1.574.31 volle Breite: Huellen ueber dem Menue/den Inhalten ohne Seitenrand (misst selbst, egal welches Theme) */
add_action( 'wp_footer', function () {
	if ( ! is_user_logged_in() || wp_doing_ajax() ) { return; }
	echo '<script id="mxds-breit">(function(){function f(){if(innerWidth>900||document.querySelector(".mxa.mxn"))return;var s=[document.querySelector(".mxum"),document.querySelector(".mxln"),document.querySelector(".mxa"),document.querySelector(".mxpm"),document.querySelector(".mxbn")],d=[],i,e;for(i=0;i<s.length;i++){if(!s[i])continue;for(e=s[i].parentElement;e&&e!==document.body&&e!==document.documentElement;e=e.parentElement){if(d.indexOf(e)<0)d.push(e)}}d.forEach(function(e){if(/(^|\\s)mx/.test(e.className+""))return;var c=getComputedStyle(e);if(c.position==="fixed")return;var m=e.classList.contains("site-content")?"3px":"0";["paddingLeft","paddingRight","marginLeft","marginRight"].forEach(function(p){if((parseFloat(c[p])||0)>3)e.style.setProperty(p.replace(/([A-Z])/g,"-$1").toLowerCase(),m,"important")});var w=parseFloat(c.maxWidth);if(w>0&&w<innerWidth)e.style.setProperty("max-width","none","important")})}f();setTimeout(f,400);setTimeout(f,1500);addEventListener("load",f);addEventListener("resize",f)})();</script>';
}, 99 );

// 1.575.16: die drei roten Knöpfe der Website-Leiste (APP, Abonnieren, Basecamp) in unserem Gold – für alle Besucher
add_action( 'wp_head', function () {
	if ( is_admin() ) { return; }
	echo '<style id="mxds-kopf">'
		. 'html body #masthead .ast-header-button-1 .ast-custom-button,html body #masthead .ast-custom-button{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#000!important;border-color:#af8e3f!important;box-shadow:0 4px 14px rgba(209,171,86,.35)!important}'
		. 'html body #masthead .ast-custom-button *,html body #masthead a.ast-custom-button-link{color:#000!important}'
		. 'html body .ast-header-button-1 .ast-custom-button{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#2a1c00!important;border-color:#af8e3f!important;box-shadow:0 4px 14px rgba(209,171,86,.35)!important}'
		. 'html body .ast-header-button-1 a.ast-custom-button-link,html body .ast-header-button-1 .ast-custom-button *{color:#2a1c00!important}'
		. 'html body .main-header-menu a.menu-link[href*="/community"],html body #menu-item-38736>a.menu-link{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#2a1c00!important;border:1px solid #af8e3f!important;box-shadow:0 4px 14px rgba(209,171,86,.3)!important}'
		. 'html body #ast-desktop-header .main-header-menu li#menu-item-38736>a.menu-link,html body #ast-desktop-header .main-header-menu li#menu-item-38736>a.menu-link *,html body .main-header-menu li#menu-item-38736>a.menu-link:hover,html body .main-header-menu li#menu-item-38736>a.menu-link:focus,html body .main-header-menu li#menu-item-38736>a.menu-link:visited,html body li#menu-item-38736>a.menu-link span,html body .main-header-menu a.menu-link[href*="/community"],html body .main-header-menu a.menu-link[href*="/community"] *{color:#000!important;-webkit-text-fill-color:#000!important;text-shadow:none!important;font-weight:700!important}'
		. 'html body .main-header-menu a.menu-link[href*="/community"]:hover,html body .ast-header-button-1 .ast-custom-button:hover,html body .mxyp a.mxyp-s:hover{filter:brightness(1.08)}'
		. 'html body .mxyp a.mxyp-s,html body .mxyp a.mxyp-bc{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#000!important}@media(max-width:921px){html body .mxyp a.mxyp-bc{align-self:stretch!important;width:auto!important;height:auto!important;min-height:0!important;display:flex!important;flex-direction:row!important;align-items:center!important;justify-content:center!important;padding:0 16px!important;border-radius:16px!important;box-sizing:border-box!important}}'
		. 'html body .mxbn.mxbn.mxbn.mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane.mxbn-pane .mxbn-vbk{background:#f3ead2!important;border:1.5px solid #c9a44a!important;box-shadow:none!important}html body .mxbn.mxbn.mxbn.mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane.mxbn-pane .mxbn-vbk *{color:#241a0a!important;-webkit-text-fill-color:#241a0a!important}html body .mxbn.mxbn.mxbn.mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane.mxbn-pane .mxbn-vbk :is(.mxbn-vbt,b){color:#241a0a!important;-webkit-text-fill-color:#241a0a!important}html body .mxbn.mxbn.mxbn.mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane.mxbn-pane .mxbn-vbk .mxbn-bar{background:#ddd0aa!important}html body .mxbn.mxbn.mxbn.mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane.mxbn-pane .mxbn-vbk .mxbn-bar *{background:#b8932f!important}html body .mxbn.mxbn.mxbn.mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane.mxbn-pane .mxbn-vbk .mxbn-bar i.bo{background:#6b5a30!important}html body .mxbn.mxbn.mxbn.mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane.mxbn-pane .mxbn-vbk .mxbn-sel,html body .mxbn.mxbn.mxbn.mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane.mxbn-pane .mxbn-vbk .mxbn-sel *{background:#fffaf0!important;border-color:#c9a44a!important;color:#241a0a!important;-webkit-text-fill-color:#241a0a!important}'
		. 'html body .mxfg .mxfn-weg.mxfn-weg.mxfn-weg *{color:#241a52!important;-webkit-text-fill-color:#241a52!important;opacity:1!important}html body .mxfg .mxfn-weg.mxfn-weg.mxfn-weg :is(small,.mxbn-hin,.mxbn-lb,.mxbn-leg span,.mxbn-info){color:#5d5290!important;-webkit-text-fill-color:#5d5290!important}html body .mxfg .mxfn-weg.mxfn-weg.mxfn-weg :is(a,a *){color:#8a6a1c!important;-webkit-text-fill-color:#8a6a1c!important}'
		. 'html body .mxbn.mxbn.mxbn.mxbn.mxbn.mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane.mxbn-pane.mxbn-pane .mxbn-sg2 .mxbn-sgold.mxbn-sgold,html body .mxbn.mxbn.mxbn.mxbn.mxbn.mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane.mxbn-pane.mxbn-pane .mxbn-sg2 .mxbn-sgold.mxbn-sgold:hover,html body .mxbn.mxbn.mxbn.mxbn.mxbn.mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane.mxbn-pane.mxbn-pane .mxbn-sg2 .mxbn-sgold.mxbn-sgold:focus{background:#d9b95f!important;border:1px solid #ebd38f!important;border-radius:12px!important;box-shadow:0 0 12px rgba(217,185,95,.45)!important;padding:11px 12px!important}html body .mxbn.mxbn.mxbn.mxbn.mxbn.mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane.mxbn-pane.mxbn-pane .mxbn-sg2 .mxbn-sgold.mxbn-sgold *{color:#1a1405!important;-webkit-text-fill-color:#1a1405!important;font-weight:800!important}'
		. 'html body .mxnn.mxnn.mxnn.mxnn.mxnn button.mxnn-gh.mxnn-mehr.mxnn-mehr.mxnn-mehr.mxnn-mehr,html body .mxnn-sh.mxnn-sh.mxnn-sh button.mxnn-gh.mxnn-mehr.mxnn-mehr.mxnn-mehr.mxnn-mehr,html body button.mxnn-mehr.mxnn-mehr.mxnn-mehr.mxnn-mehr,html body .mxln.mxln.mxln.mxln.mxln button.mxln-gh.mxln-mehr.mxln-mehr.mxln-mehr.mxln-mehr,html body button.mxln-mehr.mxln-mehr.mxln-mehr.mxln-mehr,html body .mxtj-mehr.mxtj-mehr.mxtj-mehr button.mxk-btn.mxk-btn2,html body .mxnn.mxnn.mxnn.mxnn.mxnn button.mxnn-gh.mxnn-mehr.mxnn-mehr.mxnn-mehr.mxnn-mehr,html body .mxnn-sh.mxnn-sh.mxnn-sh button.mxnn-gh.mxnn-mehr.mxnn-mehr.mxnn-mehr.mxnn-mehr,html body button.mxnn-mehr.mxnn-mehr.mxnn-mehr.mxnn-mehr:hover,html body .mxln.mxln.mxln.mxln.mxln button.mxln-gh.mxln-mehr.mxln-mehr.mxln-mehr.mxln-mehr,html body button.mxln-mehr.mxln-mehr.mxln-mehr.mxln-mehr:hover,html body .mxtj-mehr.mxtj-mehr.mxtj-mehr button.mxk-btn.mxk-btn2:hover{background:#d9b95f!important;border:1px solid #ebd38f!important;color:#1a1405!important;-webkit-text-fill-color:#1a1405!important;font-weight:800!important;box-shadow:none!important}'
		. 'html body .mxln-sh.mxln-sh .mxln-sc.mxln-sc{background:#ece4d0!important;background-image:none!important;background-color:#ece4d0!important;opacity:1!important;border:1px solid #af8e3f!important;box-shadow:0 12px 44px rgba(0,0,0,.55)!important;overflow:hidden;color:#1a1530!important}'
		. 'html body .mxln-sh.mxln-sh .mxln-sc.mxln-sc .mxln-sk{background:linear-gradient(180deg,#1a1b22,#0b0c10)!important;margin:0!important;padding:14px 16px!important;border-bottom:1px solid #af8e3f!important}'
		. 'html body .mxln-sh.mxln-sh .mxln-sc.mxln-sc .mxln-sb{background:#ece4d0!important;background-color:#ece4d0!important;opacity:1!important;margin:0!important;border-radius:0!important}'
		. 'html body .mxln-sh.mxln-sh .mxln-sc.mxln-sc .mxln-sf{background:#e2dac6!important;border-top:1px solid #c9b684!important}'
		. 'html body .mxln-sh.mxln-sh .mxln-sc.mxln-sc{box-shadow:inset 0 0 0 9999px #ece4d0,0 12px 44px rgba(0,0,0,.55)!important;isolation:isolate}'
		. 'html body .mxln-sh.mxln-sh .mxln-sc.mxln-sc .mxln-sb.mxln-sb{box-shadow:inset 0 0 0 9999px #ece4d0!important;mix-blend-mode:normal!important;backdrop-filter:none!important}'
		. 'html body .mxln-sh.mxln-sh .mxln-szr.mxln-szr{display:flex!important;align-items:center!important;justify-content:space-between!important;flex-wrap:nowrap!important;gap:12px!important}'
		. 'html body .mxln-sh.mxln-sh .mxln-szr.mxln-szr .mxln-szt{flex:1 1 auto!important;min-width:0!important}'
		. 'html body .mxln-sh.mxln-sh .mxln-szr.mxln-szr button.mxln-szp.mxln-szp{flex:0 0 84px!important;width:84px!important;min-width:84px!important;max-width:84px!important;height:48px!important;min-height:48px!important;margin:0!important;padding:0!important;font-size:20px!important}'
		. 'html body .mxp-dd .mxp-bud.mxp-bud.mxp-bud.mxp-bud{margin:14px 0 0!important;padding:14px 16px!important;border:1px solid #8a7440!important;border-radius:18px!important;background:linear-gradient(165deg,#2e1d66,#1a1042)!important;box-shadow:inset 0 1px 0 rgba(255,255,255,.1)!important;gap:8px 12px!important}'
		. 'html body .mxp-dd .mxp-bud.mxp-bud.mxp-bud.mxp-bud>b{color:#f3ead2!important;-webkit-text-fill-color:#f3ead2!important;font-size:14px!important}'
		. 'html body .mxp-dd .mxp-bud.mxp-bud.mxp-bud.mxp-bud small{color:#d6cdf0!important;-webkit-text-fill-color:#d6cdf0!important}'
		. 'html body .mxp-dd .mxp-bud.mxp-bud.mxp-bud.mxp-bud .ba{background:rgba(255,255,255,.18)!important;height:6px!important;border-radius:6px!important}'
		. 'html body .mxbo-pane[data-t="durchlauf"]:not(.on)+.mxdl-budx{display:none!important}html body .mxdl-budx{display:block}'
		. 'html body:has(.mxkt) .mxp-bud.mxp-bud.mxp-bud.mxp-bud{margin:14px 0 0!important;padding:14px 16px!important;border:1px solid #8a7440!important;border-radius:18px!important;background:linear-gradient(165deg,#2e1d66,#1a1042)!important;box-shadow:inset 0 1px 0 rgba(255,255,255,.1)!important;gap:8px 12px!important}'
		. 'html body:has(.mxkt) .mxp-bud.mxp-bud.mxp-bud.mxp-bud>b{color:#f3ead2!important;-webkit-text-fill-color:#f3ead2!important;font-size:14px!important}'
		. 'html body:has(.mxkt) .mxp-bud.mxp-bud.mxp-bud.mxp-bud small{color:#d6cdf0!important;-webkit-text-fill-color:#d6cdf0!important}'
		. 'html body:has(.mxkt) .mxp-bud.mxp-bud.mxp-bud.mxp-bud .ba{background:rgba(255,255,255,.18)!important;height:6px!important;border-radius:6px!important}'
		. '</style>';
}, 100 );

// 1.840.0 Konto & Einstellungen: ruhiger. Links nur Kacheln mit einer Überschrift pro Bereich (keine schwarzen Gruppenrahmen), rechts die geöffnete Karte hell mit Gold-Linien statt Balken in Balken. Admin bleibt wie es war.
add_action( 'wp_head', function () {
	echo '<style id="mx-einst-ruhig">'
		. 'html body:is(.mxum-w,.mxum-an,body) .mxse-w.mxse-w.mxse-w .mxse-li .mxse-g.mxse-g{background:transparent!important;border:0!important;box-shadow:none!important;border-radius:0!important;overflow:visible!important}'
		. 'html body:is(.mxum-w,.mxum-an,body) .mxse-w.mxse-w.mxse-w .mxse-li .mxse-g.mxse-g>header{padding:8px 12px!important;margin:0!important;background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;border:1px solid #af8e3f!important;border-radius:12px!important}'
		. 'html body:is(.mxum-w,.mxum-an,body) .mxse-w.mxse-w.mxse-w .mxse-li .mxse-g.mxse-g>header b{color:#000!important;-webkit-text-fill-color:#000!important}'
		. 'html body:is(.mxum-w,.mxum-an,body) .mxse-w.mxse-w.mxse-w .mxse-li .mxse-g.mxse-g>header small{color:#1a1200!important;-webkit-text-fill-color:#1a1200!important}'
		. 'html body:is(.mxum-w,.mxum-an,body) .mxse-w.mxse-w.mxse-w .mxse-li .mxse-g.mxse-g:not(.mxse-gad) .mxse-ks{grid-template-columns:1fr!important;gap:6px!important;padding:8px 0 0!important}'
		. 'html body:is(.mxum-w,.mxum-an,body) .mxse-w.mxse-w.mxse-w .mxse-li .mxse-g.mxse-g:not(.mxse-gad) .mxse-ks .mxse-k{flex-direction:row!important;align-items:center!important;flex-wrap:wrap!important;gap:2px 10px!important;min-height:0!important;padding:8px 12px!important;border-radius:10px!important}'
		. 'html body:is(.mxum-w,.mxum-an,body) .mxse-w.mxse-w.mxse-w .mxse-li .mxse-g.mxse-g:not(.mxse-gad) .mxse-ks .mxse-k .i{font-size:18px!important}'
		. 'html body:is(.mxum-w,.mxum-an,body) .mxse-w.mxse-w.mxse-w .mxse-li .mxse-g.mxse-g:not(.mxse-gad) .mxse-ks .mxse-k small{font-size:12px!important;flex:1 1 100%;margin-left:28px}'
		. 'html body:is(.mxum-w,.mxum-an,body) .mxse-w.mxse-w.mxse-w .mxse-shb.mxse-shb>.mxse-p:not([data-k=admin]):not([data-k=abmelden]) .mxse-d>summary{padding:7px 34px 7px 2px!important;gap:8px!important;min-height:0!important}'
		. 'html body:is(.mxum-w,.mxum-an,body) .mxse-w.mxse-w.mxse-w .mxse-shb.mxse-shb>.mxse-p:not([data-k=admin]):not([data-k=abmelden]) .mxse-d>summary .i{font-size:16px!important}'
		. 'html body:is(.mxum-w,.mxum-an,body) .mxse-w.mxse-w.mxse-w .mxse-shb.mxse-shb>.mxse-p:not([data-k=admin]):not([data-k=abmelden]) .mxse-d>summary b{font-size:14.5px!important}'
		. 'html body:is(.mxum-w,.mxum-an,body) .mxse-w.mxse-w.mxse-w .mxse-shb.mxse-shb>.mxse-p:not([data-k=admin]):not([data-k=abmelden]) .mxse-d>summary small{font-size:12px!important;display:block}'
		. 'html body:is(.mxum-w,.mxum-an,body) .mxse-w.mxse-w.mxse-w .mxse-shb.mxse-shb>.mxse-p:not([data-k=admin]):not([data-k=abmelden]) .mxse-d>summary:after{right:6px!important;border-color:#a8883a!important}'
		. 'html body:is(.mxum-w,.mxum-an,body) .mxse-w.mxse-w.mxse-w .mxse-shb.mxse-shb>.mxse-p:not([data-k=admin]):not([data-k=abmelden]) .mxse-di{padding:4px 2px 10px!important}'
		. 'html body:is(.mxum-w,.mxum-an,body) .mxse-w.mxse-w.mxse-w .mxse-shb.mxse-shb>.mxse-p:not([data-k=admin]):not([data-k=abmelden]) :is(a:not(.mxk-btn),label,legend,option,select,input,textarea){color:#1a1530!important}'
		. 'html body:is(.mxum-w,.mxum-an,body) .mxse-w.mxse-w.mxse-w .mxse-li .mxse-g.mxse-g .mxse-ks{padding:10px 0 0!important}'
		. 'html body:is(.mxum-w,.mxum-an,body) .mxse-w.mxse-w.mxse-w .mxse-li .mxse-gs{gap:22px!important}'
		. 'html body:is(.mxum-w,.mxum-an,body) .mxse-w.mxse-w.mxse-w .mxse-ov .mxse-sh.mxse-sh .mxse-shb.mxse-shb:has(.mxse-p:not([hidden]):not([data-k=admin]):not([data-k=abmelden])){background:#f1ede4!important}'
		. 'html body:is(.mxum-w,.mxum-an,body) .mxse-w.mxse-w.mxse-w .mxse-shb.mxse-shb>.mxse-p:not([hidden]):not([data-k=admin]):not([data-k=abmelden]){background:#f1ede4!important;border-radius:14px;padding:4px 16px 14px;color:#1a1530!important}'
		. 'html body:is(.mxum-w,.mxum-an,body) .mxse-w.mxse-w.mxse-w .mxse-shb.mxse-shb>.mxse-p:not([data-k=admin]):not([data-k=abmelden]) :is(p,small,.mxk-small,h3,h4,label,b,strong,span,li,td,th,div,summary,em){color:#1a1530!important;opacity:1!important;text-shadow:none!important}'
		. 'html body:is(.mxum-w,.mxum-an,body) .mxse-w.mxse-w.mxse-w .mxse-shb.mxse-shb>.mxse-p:not([data-k=admin]):not([data-k=abmelden]) .mxk-small{color:#4a4566!important}'
		. 'html body:is(.mxum-w,.mxum-an,body) .mxse-w.mxse-w.mxse-w .mxse-shb.mxse-shb>.mxse-p:not([data-k=admin]):not([data-k=abmelden]) :is(p,small,.mxk-small,h3,h4,label,b,strong,span,li,td,th,div,summary,em,legend){-webkit-text-fill-color:currentColor!important}'
		. 'html body:is(.mxum-w,.mxum-an,body) .mxse-w.mxse-w.mxse-w .mxse-shb.mxse-shb>.mxse-p:not([data-k=admin]):not([data-k=abmelden]) .mxse-d>summary :is(b,span,small){color:#1a1530!important;-webkit-text-fill-color:#1a1530!important}'
		. 'html body:is(.mxum-w,.mxum-an,body) .mxse-w.mxse-w.mxse-w .mxse-shb.mxse-shb>.mxse-p:not([data-k=admin]):not([data-k=abmelden]) .mxse-d>summary small{color:#5a5578!important;-webkit-text-fill-color:#5a5578!important}'
		. 'html body:is(.mxum-w,.mxum-an,body) .mxse-w.mxse-w.mxse-w .mxse-shb.mxse-shb>.mxse-p:not([data-k=admin]):not([data-k=abmelden]) .mxse-d>summary{display:flex!important;flex-direction:row!important;align-items:center!important}'
		. 'html body:is(.mxum-w,.mxum-an,body) .mxse-w.mxse-w.mxse-w .mxse-shb.mxse-shb>.mxse-p:not([data-k=admin]):not([data-k=abmelden]) :is(.mxk-card,.mxse-c,.mxan-c,.mxse-d){background:transparent!important;border:0!important;border-top:1px solid rgba(175,142,63,.38)!important;border-radius:0!important;box-shadow:none!important;padding-left:0!important;padding-right:0!important}'
		. 'html body:is(.mxum-w,.mxum-an,body) .mxse-w.mxse-w.mxse-w .mxse-shb.mxse-shb>.mxse-p:not([data-k=admin]):not([data-k=abmelden])>:first-child:is(.mxk-card,.mxse-c,.mxan-c,.mxse-d){border-top:0!important}'
		. 'html body:is(.mxum-w,.mxum-an,body) .mxse-w.mxse-w.mxse-w .mxse-shb.mxse-shb>.mxse-p:not([data-k=admin]):not([data-k=abmelden]) .mxse-d>summary{background:transparent!important}'
		. 'html body:is(.mxum-w,.mxum-an,body) .mxse-w.mxse-w.mxse-w .mxse-shb.mxse-shb>.mxse-p:not([data-k=admin]):not([data-k=abmelden]) :is(.mxk-btn,button.mxk-btn,a.mxk-btn) :is(b,span,strong){color:#2a1c00!important}'
		. 'html body:is(.mxum-w,.mxum-an,body) .mxse-w.mxse-w.mxse-w .mxse-li .mxse-g.mxse-g.mxse-gad .mxap-g.mxap-g{grid-template-columns:1fr!important;gap:6px!important;margin:8px 0 0!important}'
		. 'html body:is(.mxum-w,.mxum-an,body) .mxse-w.mxse-w.mxse-w .mxse-li .mxse-g.mxse-g.mxse-gad a.mxap-gk.mxap-gk{display:flex!important;flex-wrap:wrap!important;align-items:center!important;gap:2px 10px!important;padding:8px 12px!important;border-radius:10px!important;min-height:0!important}'
		. 'html body:is(.mxum-w,.mxum-an,body) .mxse-w.mxse-w.mxse-w .mxse-li .mxse-g.mxse-g.mxse-gad .mxap-gk i{display:inline-block!important;font-size:18px!important;margin:0!important}'
		. 'html body:is(.mxum-w,.mxum-an,body) .mxse-w.mxse-w.mxse-w .mxse-li .mxse-g.mxse-g.mxse-gad .mxap-gk b{font-size:15px!important}'
		. 'html body:is(.mxum-w,.mxum-an,body) .mxse-w.mxse-w.mxse-w .mxse-li .mxse-g.mxse-g.mxse-gad .mxap-gk small{flex:1 1 100%!important;font-size:12px!important;margin-left:28px!important;line-height:1.25!important}'
		. '@media(min-width:1000px){html body:is(.mxum-w,.mxum-an,body) .mxse-w.mxse-w.mxse-w .mxse-2{align-items:stretch!important}html body:is(.mxum-w,.mxum-an,body) .mxse-w.mxse-w.mxse-w .mxse-2>.mxse-ov{position:relative!important;top:auto!important;min-height:440px;align-self:stretch}html body:is(.mxum-w,.mxum-an,body) .mxse-w.mxse-w.mxse-w .mxse-2>.mxse-ov .mxse-sh.mxse-sh{position:absolute!important;inset:0!important;max-height:none!important;height:auto!important;display:flex;flex-direction:column}html body:is(.mxum-w,.mxum-an,body) .mxse-w.mxse-w.mxse-w .mxse-2>.mxse-ov .mxse-shb.mxse-shb{flex:1 1 auto;min-height:0;overflow-y:auto!important}}'
		. 'html body:is(.mxum-w,.mxum-an,body) .mxse-w.mxse-w.mxse-w .mxse-tabs button{font-size:13.5px!important;padding:6px 4px!important;white-space:nowrap!important;word-break:keep-all!important;overflow-wrap:normal!important;hyphens:none!important}'
		. 'html body:is(.mxum-w,.mxum-an,body) .mxse-w.mxse-w.mxse-w .mxse-shb.mxse-shb>.mxse-p:not([data-k=admin]):not([data-k=abmelden]) .mxse-d.mxse-d{border:1px solid rgba(175,142,63,.55)!important;border-radius:12px!important;background:#ebe5d6!important;margin:0 0 10px!important;padding:0 10px!important;overflow:hidden}'
		. 'html body:is(.mxum-w,.mxum-an,body) .mxse-w.mxse-w.mxse-w .mxse-shb.mxse-shb>.mxse-p:not([data-k=admin]):not([data-k=abmelden]) .mxse-d.mxse-d[open]{background:#e6dfcc!important;border:2px solid #b08f3c!important;box-shadow:0 2px 10px rgba(80,60,10,.18)!important;padding:0 12px 4px!important}'
		. 'html body:is(.mxum-w,.mxum-an,body) .mxse-w.mxse-w.mxse-w .mxse-shb.mxse-shb>.mxse-p:not([data-k=admin]):not([data-k=abmelden]) .mxse-d.mxse-d[open]>summary{border-bottom:1px solid rgba(175,142,63,.6)!important;margin:0 -12px 8px!important;padding-left:12px!important;background:rgba(255,255,255,.35)!important}'
		. 'html body:is(.mxum-w,.mxum-an,body) .mxse-w.mxse-w.mxse-w .mxse-shb.mxse-shb>.mxse-p:not([data-k=admin]):not([data-k=abmelden]) .mxse-d.mxse-d:first-child{border-top:1px solid rgba(175,142,63,.55)!important}'
		. '@media(min-width:1000px){html body:is(.mxum-w,.mxum-an,body) .mxse-w.mxse-w.mxse-w:has(.mxse-tabs button.on:is([data-tab=mp],[data-tab=ad])) .mxse-2>.mxse-ov{min-height:880px!important}}'
		. '</style>';
}, 200 );

// 1.856.0: Admin ruhiger: hell mit Gold (Sand/Creme-Flächen, dunkle Schrift, goldene Ränder), nur der äußere Rahmen bleibt dunkel
add_action( 'wp_head', function () {
	$S = 'html body .mxse-sh.mxse-sh.mxse-sh.mxse-sh .mxse-shb.mxse-shb.mxse-shb.mxse-shb>.mxse-p[data-k=admin]';
	$T = 'html body .mxse-w.mxse-w.mxse-w .mxse-li .mxse-g.mxse-g.mxse-g.mxse-gad a.mxap-gk.mxap-gk.mxap-gk:not(.on)';
	echo '<style id="mx-admin-hell">'
		. $S . '{background:#f1ede4!important;border-radius:14px!important;padding:4px 16px 14px!important;color:#1a1530!important}'
		. $S . ' :is(h1,h2,h3,h4,h5,p,label,b,strong,small,li,em,code,div:not([class]),span:not([class]),summary,legend,td,th):not([style*="color"]){color:#1a1530!important;-webkit-text-fill-color:#1a1530!important;opacity:1!important;text-shadow:none!important}'
		. $S . ' [style*="color"]{-webkit-text-fill-color:currentColor!important}'
		. $S . ' .mxk-small{color:#5a4a20!important;-webkit-text-fill-color:#5a4a20!important}'
		. $S . ' :is(.mxk-card,.mxse-c,.mxan-c,.mxap-upd,.mxap-ul):not([style*="background"]){background:#fbf7ec!important;border:1px solid #af8e3f!important;box-shadow:none!important;border-radius:14px!important}'
		. $S . ' :is(details>summary,details.mxap-ul>summary):not([style*="background"]){background:#f3ecdc!important;border:1px solid #c9a24a!important;border-left:5px solid #af8e3f!important;border-radius:12px!important;box-shadow:none!important}'
		. $S . ' :is(details>summary,details.mxap-ul>summary):not([style*="background"]) *:not([style*="color"]){color:#1a1530!important;-webkit-text-fill-color:#1a1530!important}'
		. $S . ' :is(input[type=text],input[type=email],input[type=number],textarea,select){background:#fff!important;color:#1a1530!important;-webkit-text-fill-color:#1a1530!important;border:1px solid #af8e3f!important}'
		. $S . ' a.mxap-z{color:#7a5c10!important;-webkit-text-fill-color:#7a5c10!important}'
		. $T . '{background:#f3ecdc!important;border:1px solid #af8e3f!important;box-shadow:none!important}'
		. $T . ':hover{background:#f8f2e4!important}'
		. $T . ' :is(b,strong){color:#1a1530!important;-webkit-text-fill-color:#1a1530!important}'
		. $T . ' small{color:#5a4a20!important;-webkit-text-fill-color:#5a4a20!important}'
		. $T . ' i{filter:grayscale(1) sepia(1) saturate(1.6) brightness(.55)!important}'
		. $S . '.mxse-p details.mxk-card.mxk-card>summary{background:transparent!important;border:0!important;border-left:0!important;border-radius:0!important;box-shadow:none!important;padding:4px 2px!important;margin:0!important}'
		. $S . '.mxse-p details.mxk-card.mxk-card{padding:12px 16px!important}'
		. '</style>';
}, 300 );
