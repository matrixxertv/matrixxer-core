<?php
/**
 * Matrixxer Core: gemeinsame Verlaufsliste (Präfix mxvl_)
 * Eine Liste wie im Nachtlabor, nur schlanker: Suche, Filter, Karten oder Liste, rechts (am Computer)
 * oder als Vollbild (am Handy) die Detailansicht zum Blättern. Alles läuft im Browser, ohne Nachladen.
 * Benutzt vom 52-Wochen-Programm (Meine bisherigen Einträge) und vom Beobachter (Reality Switch).
 */
defined( 'ABSPATH' ) || exit;

function mxvl_css() {
	return '<style>.mxvl{color:#14112b;line-height:1.5}.mxvl *{box-sizing:border-box}'
	. '.mxvl-s{position:relative;margin:0 0 10px}.mxvl-s span{position:absolute;left:14px;top:50%;transform:translateY(-50%);font-size:16px;pointer-events:none}'
	. '.mxvl .mxvl-s input{display:block;width:100%!important;max-width:none!important;margin:0!important;padding:12px 14px 12px 42px!important;border-radius:14px!important;border:2px solid #cfc3f5!important;background:#fff!important;font:inherit!important;font-size:16px!important;color:#14112b!important;box-shadow:none!important}.mxvl .mxvl-s input:focus{border-color:#5b34d1!important;outline:0}'
	. '.mxvl-kt{display:flex;flex-wrap:wrap;gap:6px;margin:0 0 10px}.mxvl .mxvl-kt button,.mxvl .mxvl-kt button:hover,.mxvl .mxvl-kt button:focus{flex:1 1 auto;width:auto;padding:8px 12px;border-radius:999px;border:2px solid #cfc3f5!important;background:#fff!important;color:#14112b!important;font-weight:700;font-size:14px;cursor:pointer;font-family:inherit;box-shadow:none!important}.mxvl .mxvl-kt button.on{background:#5b34d1!important;border-color:#5b34d1!important;color:#fff!important}.mxvl-kt small{font-weight:400;opacity:.8;margin-left:3px}'
	. '.mxvl-fl{display:grid;grid-template-columns:repeat(auto-fit,minmax(130px,1fr));gap:8px;margin:0 0 10px}.mxvl .mxvl-sel{display:block;width:100%!important;max-width:none!important;margin:0!important;padding:10px 10px!important;border-radius:12px!important;border:1px solid #cfc3f5!important;background:#fff!important;font:inherit!important;font-size:15px!important;color:#14112b!important;box-shadow:none!important}'
	. '.mxvl-zl{display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;margin:0 0 10px;font-size:14px}.mxvl-info{font-weight:700}.mxvl .mxvl-rs,.mxvl .mxvl-rs:hover{border:0!important;background:none!important;color:#4b2fd0!important;font:inherit;font-size:14px;text-decoration:underline;cursor:pointer;padding:4px 6px;box-shadow:none!important;width:auto}.mxvl .mxvl-rs[hidden]{display:none}'
	. '.mxvl-ans{display:inline-flex;border:2px solid #5b34d1;border-radius:999px;overflow:hidden;background:#fff}.mxvl .mxvl-ans button,.mxvl .mxvl-ans button:hover,.mxvl .mxvl-ans button:focus{width:auto;border:0!important;background:#fff!important;color:#4b2fd0!important;font:inherit;font-size:14px;font-weight:700;padding:7px 14px;cursor:pointer;box-shadow:none!important}.mxvl .mxvl-ans button.on{background:#5b34d1!important;color:#fff!important}'
	. '.mxvl-m{display:flex;justify-content:space-between;align-items:baseline;margin:12px 0 6px;padding:0 2px;font-size:15px;font-weight:700}.mxvl-m small{font-weight:400;opacity:.75}.mxvl-g[hidden],.mxvl-i[hidden]{display:none}.mxvl-res{max-height:70vh;overflow-y:auto;overscroll-behavior:contain;-webkit-overflow-scrolling:touch;padding-right:4px}.mxvl .mxco-grp{margin:0}.mxvl .mxvl-g>.mxvl-l{margin:8px 0}'
	. '.mxvl-l{list-style:none;margin:0 0 4px;padding:0;display:grid;grid-template-columns:1fr;gap:10px}@media(min-width:620px) and (max-width:979px){.mxvl:not(.l) .mxvl-l{grid-template-columns:1fr 1fr}}'
	. '.mxvl-i{margin:0;padding:0}.mxvl .mxvl-c{display:flex;flex-direction:column;gap:4px;text-align:left;width:100%;height:100%;padding:12px 14px;border-radius:16px;border:2px solid #e3defa;background:#fff;color:#14112b;cursor:pointer}.mxvl .mxvl-c:hover,.mxvl .mxvl-c.on{border-color:#5b34d1}.mxvl .mxvl-c.on{background:#f3efff}'
	. '.mxvl-c1{display:flex;gap:8px;align-items:baseline;font-weight:700;font-size:15px;line-height:1.3}.mxvl-c2{font-size:12.5px;color:#5a567a}.mxvl-c3{font-size:14.5px;line-height:1.45;display:-webkit-box;-webkit-line-clamp:3;-webkit-box-orient:vertical;overflow:hidden;overflow-wrap:anywhere}'
	. '.mxvl.l .mxvl-c{padding:9px 12px;border-radius:12px;border-width:1px}.mxvl.l .mxvl-c3{display:none}.mxvl.l .mxvl-c1{font-size:14.5px}'
	. '.mxvl-leer{margin:8px 0;padding:18px;text-align:center;border-radius:14px;background:#fff;border:1px dashed #cfc3f5;color:#5a567a}.mxvl-leer[hidden]{display:none}.mxvl-mehr{margin:12px 0 0;text-align:center}.mxvl-mehr[hidden]{display:none}'
	. '.mxvl-rd{display:none}.mxvl-rd.on{display:flex;flex-direction:column;position:fixed;inset:0;z-index:2147482000;background:#fff}'
	. '.mxvl-rh{flex:none;display:flex;align-items:center;gap:8px;padding:10px 12px;padding-top:max(10px,env(safe-area-inset-top));background:#f5f0ff;border-bottom:1px solid #e3defa}.mxvl-pos{flex:1;text-align:center;font-size:13px;color:#5a567a}'
	. '.mxvl .mxvl-rh button,.mxvl .mxvl-rh button:hover,.mxvl .mxvl-rh button:focus{width:auto;border:2px solid #5b34d1!important;background:#fff!important;color:#4b2fd0!important;font:inherit;font-size:15px;font-weight:700;padding:7px 14px;border-radius:999px;cursor:pointer;box-shadow:none!important;min-width:44px}.mxvl .mxvl-rh button:disabled{opacity:.35}'
	. '.mxvl-rb{flex:1;overflow:auto;padding:16px 16px calc(28px + env(safe-area-inset-bottom));-webkit-overflow-scrolling:touch;font-size:16px}.mxvl-rb h3{margin:0 0 4px;font-size:19px;line-height:1.3}.mxvl-rb .mxvl-d[hidden]{display:none}.mxvl-hint{color:#5a567a;text-align:center;padding:30px 10px}.mxvl-hint[hidden]{display:none}'
	. '.mxvl-d .mxvl-meta{margin:0 0 8px;color:#5a567a;font-size:13px}.mxvl-d .mxvl-tx{margin:0 0 12px;white-space:pre-wrap;overflow-wrap:anywhere}.mxvl-d .mxco-actions{display:flex;gap:8px;flex-wrap:wrap;margin-top:12px}'
	. 'html.mxvl-lock,html.mxvl-lock body{overflow:hidden!important}'
	. '@media(min-width:980px){.mxvl-grid{display:grid;grid-template-columns:minmax(0,.9fr) minmax(0,1.1fr);gap:16px;align-items:start}.mxvl-rd,.mxvl-rd.on{display:flex;flex-direction:column;position:sticky;inset:auto;top:12px;z-index:auto;max-height:calc(100vh - 24px);min-height:260px;border:2px solid #cfc3f5;border-radius:18px;background:#fff;overflow:hidden}.mxvl .mxvl-x0{display:none!important}}'
	. '</style>';
}

function mxvl_js() {
	return <<<'JSX'
<script>(function(){if(window.mxvlJ)return;window.mxvlJ=1;
var BR=980;
function desk(){return window.innerWidth>=BR}
function alle(R){return[].slice.call(R.querySelectorAll(".mxvl-i"))}
function sicht(R){return alle(R).filter(function(i){return!i.hidden})}
function lock(an){document.documentElement.classList.toggle("mxvl-lock",an)}
function pfeile(R){var s=sicht(R),o=R.querySelector(".mxvl-c.on"),i=o?s.indexOf(o.parentNode):-1,pos=R.querySelector(".mxvl-pos"),pv=R.querySelector(".mxvl-pv"),nx=R.querySelector(".mxvl-nx");
 if(pos)pos.textContent=i>-1?(i+1)+" von "+s.length:"";if(pv)pv.disabled=i<1;if(nx)nx.disabled=i<0||i>=s.length-1}
function zu(R){var rd=R.querySelector(".mxvl-rd");rd.classList.remove("on");lock(false)}
function waehle(R,i,mob){var rb=R.querySelector(".mxvl-rb"),rd=R.querySelector(".mxvl-rd"),cur=rb.querySelector(".mxvl-d"),h=rb.querySelector(".mxvl-hint");
 if(cur&&cur._h){cur.hidden=true;cur._h.appendChild(cur)}
 R.querySelectorAll(".mxvl-c.on").forEach(function(c){c.classList.remove("on")});
 if(!i){if(h)h.hidden=false;pfeile(R);return}
 var d=i.querySelector(".mxvl-d");d._h=i;d.hidden=false;rb.appendChild(d);if(h)h.hidden=true;rb.scrollTop=0;
 i.querySelector(".mxvl-c").classList.add("on");for(var g=i.parentNode;g&&g!==R;g=g.parentNode){if(g.tagName==="DETAILS")g.open=true}
 if(mob){rd.classList.add("on");lock(true)}
 pfeile(R)}
function pruefe(R){var s=sicht(R),o=R.querySelector(".mxvl-c.on");
 if(desk()){if(!o||o.parentNode.hidden)waehle(R,s[0]||null,false)}else if(o&&o.parentNode.hidden){zu(R);waehle(R,null,false)}
 pfeile(R)}
function filtern(R){var kb=R.querySelector(".mxvl-kt button.on"),k=kb?kb.getAttribute("data-k"):"all",qi=R.querySelector(".mxvl-q"),q=qi?qi.value.trim().toLowerCase():"",sv=function(f){var e=R.querySelector(".mxvl-sel[data-f="+f+"]");return e?e.value:""},g=sv("g"),yj=sv("j"),mm=sv("m"),
 suche=k!=="all"||q!==""||g!==""||yj!==""||mm!=="",voll=suche||R.classList.contains("mxvl-allx"),n=0,extra=0;
 alle(R).forEach(function(i){var ok=(k==="all"||i.getAttribute("data-k")===k)&&(g===""||i.getAttribute("data-g")===g)&&(yj===""||i.getAttribute("data-y")===yj)&&(mm===""||i.getAttribute("data-mo")===mm)&&(q===""||i.getAttribute("data-q").indexOf(q)>-1);
  if(i.classList.contains("mxvl-x")){extra++;if(ok&&!voll)ok=false}i.hidden=!ok;if(ok)n++});
 R.querySelectorAll(".mxvl-g").forEach(function(m){var v=!!m.querySelector(".mxvl-i:not([hidden])");m.hidden=!v;if(suche&&v)m.open=true});
 var inf=R.querySelector(".mxvl-info");if(inf)inf.textContent=n+(n===1?" Eintrag":" Einträge");
 var rs=R.querySelector(".mxvl-rs");if(rs)rs.hidden=!suche;
 var me=R.querySelector(".mxvl-mehr");if(me)me.hidden=voll||!extra;
 var nx=R.querySelector(".mxvl-leer");if(nx)nx.hidden=n>0;
 pruefe(R)}
function init(){if(!document.querySelector(".mxvl-rd.on"))lock(false);document.querySelectorAll(".mxvl:not([data-i])").forEach(function(R){R.setAttribute("data-i","1");pruefe(R)})}
document.addEventListener("click",function(e){var t=e.target;if(!t.closest)return;var R=t.closest(".mxvl");if(!R)return;
 var b=t.closest(".mxvl-kt button");if(b){R.querySelectorAll(".mxvl-kt button").forEach(function(x){x.classList.toggle("on",x===b)});filtern(R);return}
 var a=t.closest(".mxvl-ans button");if(a){var l=a.getAttribute("data-a")==="liste";R.classList.toggle("l",l);R.querySelectorAll(".mxvl-ans button").forEach(function(x){x.classList.toggle("on",x===a)});return}
 if(t.closest(".mxvl-rs")){var q=R.querySelector(".mxvl-q");if(q)q.value="";R.querySelectorAll(".mxvl-sel").forEach(function(e){e.value=""});R.querySelectorAll(".mxvl-kt button").forEach(function(x){x.classList.toggle("on",x.getAttribute("data-k")==="all")});filtern(R);return}
 if(t.closest(".mxvl-mehr button")){R.classList.add("mxvl-allx");filtern(R);return}
 if(t.closest(".mxvl-x0")){zu(R);return}
 var pv=t.closest(".mxvl-pv"),nx=t.closest(".mxvl-nx");if(pv||nx){var s=sicht(R),o=R.querySelector(".mxvl-c.on"),i=o?s.indexOf(o.parentNode):-1,j=i+(pv?-1:1);if(s[j])waehle(R,s[j],true);return}
 var c=t.closest(".mxvl-c");if(c&&c.parentNode.classList.contains("mxvl-i"))waehle(R,c.parentNode,!desk())});
document.addEventListener("input",function(e){var t=e.target;if(t.classList&&t.classList.contains("mxvl-q")){var R=t.closest(".mxvl");if(R)filtern(R)}});
document.addEventListener("change",function(e){var t=e.target;if(t.classList&&t.classList.contains("mxvl-sel")){var R=t.closest(".mxvl");if(R)filtern(R)}});
document.addEventListener("keydown",function(e){if(e.key!=="Escape")return;var R=document.querySelector(".mxvl-rd.on");if(R)zu(R.closest(".mxvl"))});
window.addEventListener("resize",function(){document.querySelectorAll(".mxvl[data-i]").forEach(function(R){if(desk()){R.querySelector(".mxvl-rd").classList.remove("on");lock(false)}pruefe(R)})});
var mt=null;try{new MutationObserver(function(){clearTimeout(mt);mt=setTimeout(init,30)}).observe(document.body,{childList:true,subtree:true})}catch(x){}
if(document.readyState==="loading")document.addEventListener("DOMContentLoaded",init);else init();
})();</script>
JSX;
}

/**
 * Baut die Liste. $items: Eintraege mit id, ts, k (Filterschluessel), ic (Symbol), titel, unter (Zeile unter dem Titel),
 * text (Klartext fuer Vorschau und Suche), detail (fertiges HTML fuer die Detailansicht).
 * Optional g (Wert fuer die Auswahl). $opt: pills (k => Beschriftung), suche (Platzhalter), auswahl (array( 'alle' => 'Alle Wochen', 'opts' => g => Beschriftung )), sichtbar (Zahl).
 */
function mxvl_html( $items, $opt = array() ) {
	if ( ! $items ) { return ''; }
	usort( $items, function ( $a, $b ) { return (int) $b['ts'] - (int) $a['ts']; } );
	$pills = (array) ( $opt['pills'] ?? array() ); $max = (int) ( $opt['sichtbar'] ?? 30 );
	$n = array(); foreach ( $items as $x ) { $n[ $x['k'] ] = ( $n[ $x['k'] ] ?? 0 ) + 1; }
	$h = '<div class="mxvl">';
	$h .= '<div class="mxvl-s"><span aria-hidden="true">🔍</span><input type="search" class="mxvl-q" placeholder="' . esc_attr( $opt['suche'] ?? 'Im Verlauf suchen …' ) . '" autocomplete="off" maxlength="80" aria-label="Suchen"></div>';
	if ( count( $pills ) > 1 ) {
		$h .= '<div class="mxvl-kt" role="group" aria-label="Filter"><button type="button" class="on" data-k="all">Alle<small>(' . count( $items ) . ')</small></button>';
		foreach ( $pills as $k => $l ) { if ( ! empty( $n[ $k ] ) ) { $h .= '<button type="button" data-k="' . esc_attr( $k ) . '">' . esc_html( $l ) . '<small>(' . (int) $n[ $k ] . ')</small></button>'; } }
		$h .= '</div>';
	}
	// Auswahllisten wie im Nachtlabor: erst das Jahr, dann der Monat (und, wenn angegeben, eine eigene Auswahl wie die Woche)
	$jahre = array(); $monate = array();
	foreach ( $items as $x ) { $jahre[ wp_date( 'Y', (int) $x['ts'] ) ] = ( $jahre[ wp_date( 'Y', (int) $x['ts'] ) ] ?? 0 ) + 1; }
	krsort( $jahre );
	$h .= '<div class="mxvl-fl"><select class="mxvl-sel" data-f="j" aria-label="Jahr"><option value="">Alle Jahre</option>';
	foreach ( $jahre as $j => $c ) { $h .= '<option value="' . esc_attr( $j ) . '">' . esc_html( $j ) . ' (' . (int) $c . ')</option>'; }
	$h .= '</select><select class="mxvl-sel" data-f="m" aria-label="Monat"><option value="">Alle Monate</option>';
	for ( $i = 1; $i <= 12; $i++ ) { $h .= '<option value="' . $i . '">' . esc_html( wp_date( 'F', strtotime( '2026-' . sprintf( '%02d', $i ) . '-15 12:00:00' ) ) ) . '</option>'; }
	$h .= '</select>';
	if ( ! empty( $opt['auswahl']['opts'] ) ) {
		$h .= '<select class="mxvl-sel" data-f="g" aria-label="Auswahl"><option value="">' . esc_html( $opt['auswahl']['alle'] ?? 'Alle' ) . '</option>';
		foreach ( $opt['auswahl']['opts'] as $g => $l ) { $h .= '<option value="' . esc_attr( $g ) . '">' . esc_html( $l ) . '</option>'; }
		$h .= '</select>';
	}
	$h .= '</div>';
	$h .= '<div class="mxvl-zl"><span class="mxvl-info">' . count( $items ) . ( 1 === count( $items ) ? ' Eintrag' : ' Einträge' ) . '</span><button type="button" class="mxvl-rs" hidden>✕ Zurücksetzen</button><span class="mxvl-ans" role="group" aria-label="Ansicht"><button type="button" class="on" data-a="karten">Karten</button><button type="button" data-a="liste">Liste</button></span></div>';
	// Gruppiert wie im Nachtlabor: Jahr, Monat, Woche. Alles lässt sich einklappen, nur das Neueste ist offen.
	$gr = array();
	foreach ( $items as $x ) { $ts = (int) $x['ts']; $gr[ wp_date( 'Y', $ts ) ][ wp_date( 'Y-m', $ts ) ][ gmdate( 'Y-m-d', strtotime( 'monday this week', $ts ) ) ][] = $x; }
	$card = function ( $x, $cls ) {
		$txt = trim( (string) ( $x['text'] ?? '' ) ); $q = mb_strtolower( $x['titel'] . ' ' . $txt . ' ' . ( $x['unter'] ?? '' ) );
		return '<li class="mxvl-i' . $cls . '" data-k="' . esc_attr( $x['k'] ) . '" data-g="' . esc_attr( (string) ( $x['g'] ?? '' ) ) . '" data-y="' . esc_attr( wp_date( 'Y', (int) $x['ts'] ) ) . '" data-mo="' . esc_attr( (string) (int) wp_date( 'n', (int) $x['ts'] ) ) . '" data-q="' . esc_attr( $q ) . '"' . ( $cls ? ' hidden' : '' ) . '><div class="mxvl-c" role="button" tabindex="0"><span class="mxvl-c1"><span aria-hidden="true">' . $x['ic'] . '</span><span>' . esc_html( $x['titel'] ) . '</span></span><span class="mxvl-c2">' . esc_html( (string) ( $x['unter'] ?? '' ) ) . '</span>'
			. ( '' !== $txt ? '<span class="mxvl-c3">' . esc_html( $txt ) . '</span>' : '' ) . '</div><div class="mxvl-d" hidden>' . $x['detail'] . '</div></li>';
	};
	$h .= '<div class="mxvl-grid"><div class="mxvl-res"><div class="mxco-grp">'; $i = 0; $extra = 0; $ej = true;
	foreach ( $gr as $j => $ms ) {
		$n = 0; foreach ( $ms as $ws ) { foreach ( $ws as $l ) { $n += count( $l ); } }
		$h .= '<details class="mxgr-j mxvl-g"' . ( $ej ? ' open' : '' ) . '><summary><span>' . esc_html( $j ) . '</span><small>' . $n . '</small></summary>'; $em = $ej;
		foreach ( $ms as $m => $ws ) {
			$n = 0; foreach ( $ws as $l ) { $n += count( $l ); }
			$h .= '<details class="mxgr-m mxvl-g"' . ( $em ? ' open' : '' ) . '><summary><span>' . esc_html( wp_date( 'F', strtotime( $m . '-15 12:00:00' ) ) ) . '</span><small>' . $n . '</small></summary>'; $ew = $em;
			foreach ( $ws as $mo => $li ) {
				$h .= '<details class="mxgr-w mxvl-g"' . ( $ew ? ' open' : '' ) . '><summary><span>Woche vom ' . esc_html( wp_date( 'j.n.', strtotime( $mo . ' 12:00:00' ) ) ) . ' bis ' . esc_html( wp_date( 'j.n.', strtotime( $mo . ' +6 days 12:00:00' ) ) ) . '</span><small>' . count( $li ) . '</small></summary><ul class="mxvl-l">';
				foreach ( $li as $x ) { $i++; $cls = $i > $max ? ' mxvl-x' : ''; if ( $cls ) { $extra++; } $h .= $card( $x, $cls ); }
				$h .= '</ul></details>'; $ew = false;
			}
			$h .= '</details>'; $em = false;
		}
		$h .= '</details>'; $ej = false;
	}
	$h .= '</div>';
	$h .= '<div class="mxvl-leer" hidden>Nichts gefunden.</div><div class="mxvl-mehr"' . ( $extra ? '' : ' hidden' ) . '><button type="button" class="mxk-btn mxk-btn2">Ältere Einträge anzeigen (' . $extra . ')</button></div></div>';
	$h .= '<aside class="mxvl-rd" aria-label="Eintrag lesen"><div class="mxvl-rh"><button type="button" class="mxvl-x0">← Zurück</button><span class="mxvl-pos"></span><span><button type="button" class="mxvl-pv" aria-label="Vorheriger Eintrag">‹</button> <button type="button" class="mxvl-nx" aria-label="Nächster Eintrag">›</button></span></div><div class="mxvl-rb"><div class="mxvl-hint">Hier erscheint der Eintrag, den du links auswählst.</div></div></aside></div></div>';
	return mxvl_css() . $h . mxvl_js();
}
