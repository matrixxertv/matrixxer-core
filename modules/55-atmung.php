<?php
/**
 * Matrixxer Core: Atemuebungen (Praefix mxat_). Reiter "Atmen" in der Community und Kachel in der App.
 * Ein Ball waechst beim Einatmen und schrumpft beim Ausatmen. Vier Programme, Rekord der Atempause, Minuten fliessen in den Zaehler "Atemuebung".
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
if ( ! function_exists( 'mxco_url' ) ) { return; }

function mxat_prog() {
	return array(
		's46'    => array( 'Ruhige Atmung 4-6', '4 Sekunden ein, 6 Sekunden aus. Beruhigt und erdet. Läuft, bis du beendest.', false,
			'Beim längeren Ausatmen schaltet dein Körper in den Ruhemodus. Der Puls wird ruhiger, die Gedanken werden langsamer und Anspannung löst sich. Gut zum Runterkommen im Alltag, bei Stress, vor dem Einschlafen und als Einstieg vor Meditation oder Klartraum-Übungen.' ),
		's483'   => array( 'Tiefe Ruhe 4-8-3', '4 Sekunden ein, 8 Sekunden aus, 3 Sekunden Atem anhalten. Läuft, bis du beendest.', false,
			'Das Ausatmen ist doppelt so lang wie das Einatmen, dazu kommt eine kurze, angenehme Pause. Das führt in eine besonders tiefe Entspannung. Ideal im Liegen vor dem Einschlafen, zum Loslassen von Gedanken und um den Körper für Intentionen, Meditation oder Astralreisen zu beruhigen.' ),
		's48'    => array( 'Atempause nach 2 Minuten', 'Buteyko-Stil: 2 Minuten ganz sanft atmen und nur etwa 70 % einatmen (sonst 100 %), sodass eine ganz leichte Luftnot entsteht. Danach Atem anhalten, 30 Sekunden oder so lange du angenehm kannst.', true,
			'Das ist die Buteyko-Art zu atmen: Du atmest nur etwa 70 Prozent von dem ein, was du sonst einatmen würdest (statt 100 Prozent), ganz langsam und leicht, sodass der Atem fast unmerklich wird. Dabei darf eine ganz leichte Luftnot entstehen, ein leichtes Verlangen nach mehr Luft. Das ist der Kern der Übung. Ausatmen ebenfalls sanft. Danach hältst du den Atem entspannt an. Dabei steigt das CO2 im Blut leicht an. Das trainiert, ruhig und gelassen zu bleiben und beruhigt die Atmung. Deine Atempause zeigt dir über die Wochen deinen Fortschritt. Wichtig: Nie kämpfen und nicht nach Luft ringen. Nach der Pause soll die Atmung gleich wieder ruhig sein. Die Zeit schwankt von Tag zu Tag, das ist ganz normal.' ),
		'stufen'  => array( 'Stufen-Training 1: Einstieg', 'Erst 3 ruhige Atemzüge, dann Atem anhalten in 10 Stufen: 1, 3, 5, 8, 10, 13, 16, 20, 25, 30 Sekunden. Du machst nur so lange, wie es dir gut tut.', true,
			'Du atmest ruhig und hältst den Atem Stufe für Stufe etwas länger an. So gewöhnt sich dein Körper langsam an mehr CO2, du wirst gelassener und spürst deinen Körper besser. Die Stufen steigen am Anfang schneller, ein guter Start.' ),
		'stufen2' => array( 'Stufen-Training 2: Fein abgestuft', 'Wie Stufe 1, aber mit 12 kleineren Schritten (3, 5, 8, 10, 13, 15, 18, 20, 23, 25, 28, 30 Sekunden). Der Zähler steigt langsamer.', true,
			'Nach jeder Runde kommen nur 2 oder 3 Sekunden dazu. Dadurch ist der Anstieg sanfter und du hast mehr Zeit, dich an jede Stufe zu gewöhnen. Gut, wenn dir Stufe 1 zu sprunghaft ist.' ),
		'stufen3' => array( 'Stufen-Training 3: Wiederholen', 'Jede Stufe zweimal: 3 Atemzüge, 3 Sekunden Pause, nochmal 3 Atemzüge, 3 Sekunden Pause, dann 6 Sekunden, 9 Sekunden und so weiter bis 30.', true,
			'Die Intensivvariante: Jede Atempause machst du zweimal hintereinander, bevor es eine Stufe weitergeht (3, 3, 6, 6, 9, 9 … bis 30 Sekunden). Das gibt Sicherheit und trainiert Ausdauer und Ruhe. Es dauert am längsten, nimm dir also Zeit.' ),
	);
}
add_action( 'admin_post_mxat_ergebnis', function () {
	if ( ! is_user_logged_in() ) { wp_send_json_error(); }
	check_admin_referer( 'mxat' ); global $wpdb; $uid = get_current_user_id(); $p = sanitize_key( $_POST['prog'] ?? '' );
	if ( ! isset( mxat_prog()[ $p ] ) ) { wp_send_json_error(); }
	$hold = max( 0, min( 900, (int) ( $_POST['hold'] ?? 0 ) ) ); $dauer = max( 0, min( 7200, (int) ( $_POST['dauer'] ?? 0 ) ) );
	$best = (int) get_user_meta( $uid, 'mxat_best_' . $p, true ); if ( $hold > $best ) { $best = $hold; update_user_meta( $uid, 'mxat_best_' . $p, $best ); }
	if ( $dauer >= 30 && function_exists( 'mxz_c' ) && mxz_c( 'atem' ) ) {
		$titel = mxat_prog()[ $p ][0] ?? $p;
		$wpdb->insert( mxz_t(), array( 'user_id' => $uid, 'zaehler' => 'atem', 'tag' => current_time( 'Y-m-d' ), 'zeit' => current_time( 'mysql' ), 'art' => 'a', 'wert' => max( 1, (int) round( $dauer / 60 ) ), 'notiz' => $titel ) );
	}
	wp_send_json_success( array( 'best' => $best ) );
} );

function mxat_html( $uid ) {
	$css = '.mxat-wahl{display:grid;gap:12px}.mxat-wahl .mxk-card{display:flex;justify-content:space-between;align-items:center;gap:12px;margin:0!important}.mxat-wahl h3{margin:0 0 3px!important}.mxat-wahl p{margin:0!important}'
	. '.mxat-buehne{display:none;text-align:center;padding:22px 14px 18px;border-radius:24px;background:radial-gradient(420px 220px at 50% 25%,rgba(124,77,255,.4),transparent 70%),#0b0720;color:#fff;border:1px solid rgba(255,255,255,.14)}'
	. '.mxat-buehne.an{display:block}.mxat-name{margin:0 0 4px;font-size:14px;color:#bdb5f0}'
	. '.mxat-ballwrap{position:relative;width:min(78vw,300px);height:min(78vw,300px);margin:12px auto}'
	. '.mxat-ball{position:absolute;inset:0;border-radius:50%;background:radial-gradient(circle at 35% 30%,#c9b8ff,#7c4dff 55%,#3a22a8);box-shadow:0 0 60px rgba(124,77,255,.55);transform:scale(.5);transition:transform 4s ease-in-out}'
	. '.mxat-mitte{position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;pointer-events:none}'
	. '.mxat-wort{font-size:24px;font-weight:700;color:#fff}.mxat-zahl{font-size:46px;font-weight:800;line-height:1.1;color:#fff}'
	. '.mxat-info{min-height:1.5em;margin:6px 0 14px;font-size:15px;color:#e6e1ff}'
	. '.mxat-btn{display:inline-block;margin:4px;padding:13px 22px;border-radius:14px;border:0;font-size:16px;font-weight:700;cursor:pointer;background:linear-gradient(180deg,#7c4dff,#4b2fd0);color:#fff}.mxat-btn.zw{background:rgba(255,255,255,.14)}'
	. '.mxat-erg{display:none;margin-top:14px;padding:14px;border-radius:16px;background:rgba(255,255,255,.1);font-size:15px;line-height:1.5}.mxat-erg.an{display:block}'
	. '.mxat-warn{margin:8px 0 0!important;padding:8px 10px;border-radius:10px;background:#f3efff}.mxat-wozu{margin-top:8px}.mxat-wozu summary{cursor:pointer;font-weight:700;color:#5b34d1;font-size:.9rem}.mxat-wozu p{margin:6px 0 0!important}.mxat-opt{margin:0 0 12px;font-size:14px}.mxat-opt label{margin-right:14px}';
	$h = '<style>' . $css . '</style><div class="mxat" id="mxat" data-url="' . esc_url( admin_url( 'admin-post.php' ) ) . '" data-nonce="' . esc_attr( wp_create_nonce( 'mxat' ) ) . '">';
	$h .= '<div id="mxat-start"><div class="mxk-card"><h3>Atmen</h3><p>Ein Ball zeigt dir den Rhythmus: Er wird größer beim Einatmen und kleiner beim Ausatmen. Wähle eine Übung.</p>'
		. '<p class="mxat-opt"><b>Atem anhalten:</b> <label><input type="radio" name="mxat-pos" value="aus" checked> nach dem Ausatmen</label><label><input type="radio" name="mxat-pos" value="ein"> nach dem Einatmen</label></p>'
		. '<p class="mxat-opt" style="margin-bottom:0"><label style="display:flex;gap:8px;align-items:flex-start"><input type="checkbox" id="mxat-haptik" style="margin-top:4px"><span><b>&#128243; Haptik:</b> Das Handy gibt dir den Rhythmus mit Vibration vor (nur wenn du das hier anhakst).<br><span class="mxk-small">Android: sanftes Vibrieren beim Einatmen und Ausatmen. iPhone: leichte Tipp-Impulse, soweit dein Gerät sie zulässt. Beim Anhalten ist es still.</span></span></label></p></div><div class="mxat-wahl">';
	foreach ( mxat_prog() as $k => $p ) {
		$best = (int) get_user_meta( $uid, 'mxat_best_' . $k, true );
		$h .= '<div class="mxk-card"><div><h3>' . esc_html( $p[0] ) . '</h3><p class="mxk-small">' . esc_html( $p[1] ) . ( $p[2] && $best ? ' Dein Rekord: <b>' . $best . ' Sekunden</b>.' : '' ) . '</p>' . ( $p[2] ? '<p class="mxk-small mxat-warn">&#127807; Bei dieser Übung wird der Atem mehrmals angehalten. Wird dir schwindelig oder unwohl, hör bitte auf oder pausiere und atme ruhig normal weiter.</p>' : '' ) . '<details class="mxat-wozu"><summary>Wozu ist das? Was bewirkt es?</summary><p class="mxk-small">' . esc_html( $p[3] ) . '</p></details></div><button type="button" class="mxk-btn" data-mxat="' . esc_attr( $k ) . '" data-info="' . esc_attr( $p[1] ) . '">Zur Übung</button></div>';
	}
	$h .= '</div><div class="mxk-card"><p class="mxk-small"><b>Bitte beachte:</b> Übe im Sitzen oder Liegen, nie beim Autofahren, im Wasser oder im Stehen. Höre sofort auf, wenn dir schwindelig wird oder es sich nicht gut anfühlt. Atem anhalten ist nichts für Schwangere und für Menschen mit Herz-Kreislauf- oder Lungenproblemen ohne ärztliche Rücksprache. Es ist keine Therapie.</p></div></div>';
	$h .= '<div class="mxat-buehne" id="mxat-buehne"><p class="mxat-name" id="mxat-name"></p><div class="mxat-ballwrap"><div class="mxat-ball" id="mxat-ball"></div><div class="mxat-mitte"><span class="mxat-wort" id="mxat-wort"></span><span class="mxat-zahl" id="mxat-zahl"></span></div></div>'
		. '<p class="mxat-info" id="mxat-info"></p><div><button type="button" class="mxat-btn" id="mxat-go" style="display:none">Starten</button><button type="button" class="mxat-btn" id="mxat-nochmal" style="display:none">Übung noch einmal starten</button><button type="button" class="mxat-btn" id="mxat-weiter" style="display:none">Weiter</button><button type="button" class="mxat-btn zw" id="mxat-pause">Pause</button><button type="button" class="mxat-btn zw" id="mxat-ende">Beenden</button></div><div class="mxat-erg" id="mxat-erg"></div></div></div>';
	$js = <<<'JS'
(function(){var root=document.getElementById("mxat");if(!root)return;
var $=function(i){return document.getElementById(i)},ball=$("mxat-ball"),wort=$("mxat-wort"),zahl=$("mxat-zahl"),info=$("mxat-info"),weiter=$("mxat-weiter"),ende=$("mxat-ende"),go=$("mxat-go"),nochmal=$("mxat-nochmal"),lastP=null,vorP=null,pbtn=$("mxat-pause"),erg=$("mxat-erg");
var NAMEN={s46:"Ruhige Atmung 4-6",s483:"Tiefe Ruhe 4-8-3",s48:"Atempause nach 2 Minuten (Buteyko)",stufen:"Stufen-Training 1",stufen2:"Stufen-Training 2",stufen3:"Stufen-Training 3"};
var LISTEN={stufen:[1,3,5,8,10,13,16,20,25,30],stufen2:[3,5,8,10,13,15,18,20,23,25,28,30],stufen3:[3,3,6,6,9,9,12,12,15,15,18,18,21,21,24,24,27,27,30,30]};
function istStufen(p){return !!LISTEN[p]}
var FREI={stufen:6,stufen2:9,stufen3:16};
function mx_frei(p,i){if(p==="stufen3"&&S&&S.fr!==undefined)return i>=S.fr;return FREI[p]!==undefined&&i>=FREI[p]}
function mx_max(){return S&&S.prog==="s48"?.7:1}
function mx_rest(){if(!S||S.prog==="s46"||S.prog==="s483")return null;var ph=S.ph,t=(Date.now()-S.t0)/1000;
 if(S.prog==="s48"){if(ph.t==="hold")return null;return Math.max(0,120-S.atemzeit-(ph.t==="ready"?0:Math.min(t,ph.d)))}
 var r=0;if(ph.t==="hold")r+=Math.max(0,ph.ziel-t);else r+=Math.max(0,ph.d-t);
 S.queue.forEach(function(q){r+=q.t==="hold"?q.ziel:q.d});var L=LISTEN[S.prog];for(var i=S.runde;i<L.length;i++){r+=30+(mx_frei(S.prog,i)?30:0)+(mxPos()==="ein"?4:0)+L[i]}return r}
function mx_status(){var p=S.prog,ph=S.ph,a=[];
 if(istStufen(p)){a.push((p==="stufen3"?"Runde ":"Stufe ")+S.runde+" von "+LISTEN[p].length);if(ph.t==="ein"||ph.t==="aus")a.push("Atemzug "+Math.min(3,S.rz+1)+" von 3")}
 if(p==="s48")a.push("Runde "+((S.zyk||0)+1));a.push("Atemzüge gesamt: "+S.zug);var r=mx_rest();a.push(r===null?"Zeit "+mx_fmt(S.gesamt):"Noch "+mx_fmt(r));return a.join(" · ")}
function mx_info(){if(!S||pausiert)return;info.innerHTML=(S.hint?S.hint+"<br>":"")+mx_status()}
var S=null,timer=null,wl=null,pausiert=false,pStart=0;
function mxPos(){var r=document.querySelector("input[name=mxat-pos]:checked");return r?r.value:"aus"}
function mx_fmt(s){s=Math.max(0,Math.floor(s));return Math.floor(s/60)+":"+("0"+s%60).slice(-2)}
function mx_scale(v,dur){ball.style.transition="transform "+dur+"s ease-in-out";ball.style.transform="scale("+v+")"}
var HP=false,hT=null,hIos=null;
(function(){try{var l=document.createElement("label");l.setAttribute("aria-hidden","true");l.style.cssText="position:absolute;left:-9999px;opacity:0";var i=document.createElement("input");i.type="checkbox";i.setAttribute("switch","");l.appendChild(i);root.appendChild(l);hIos=l}catch(e){}
 var c=$("mxat-haptik");if(c){try{c.checked=localStorage.getItem("mxat_hap")==="1"}catch(e){}c.addEventListener("change",function(){try{localStorage.setItem("mxat_hap",c.checked?"1":"0")}catch(e){}if(c.checked&&navigator.vibrate)try{navigator.vibrate(60)}catch(e){}else if(c.checked&&hIos)try{hIos.click()}catch(e){}})}})();
function mx_h1(ms){if(!HP)return;if(navigator.vibrate){try{navigator.vibrate(ms)}catch(e){}}else if(hIos){try{hIos.click()}catch(e){}}}
function mx_hstop(){if(hT){clearInterval(hT);hT=null}if(HP&&navigator.vibrate)try{navigator.vibrate(0)}catch(e){}}
function mx_hphase(ph){mx_hstop();if(!HP||!ph)return;
 if(ph.t==="ein"){mx_h1(70);hT=setInterval(function(){mx_h1(35)},450)}
 else if(ph.t==="aus"){mx_h1(70);hT=setInterval(function(){mx_h1(18)},1000)}
 else{mx_h1(70)}}
function mx_nextPhase(){var p=S.prog,q=S.queue;
 if(!q.length){
  if(p==="s46"){q.push({t:"ein",d:4},{t:"aus",d:6})}
  else if(p==="s483"){q.push({t:"ein",d:4},{t:"aus",d:8},{t:"halt",d:3})}
  else if(p==="s48"){ if(S.atemzeit>=120){ if(mxPos()==="ein")q.push({t:"ein",d:4}); q.push({t:"hold",d:0,ziel:30}); } else {q.push({t:"ein",d:4},{t:"aus",d:8})} }
  else if(istStufen(p)){ var L=LISTEN[p]; if(S.runde>=L.length)return null;
   if(p==="stufen3"&&S.fr===undefined&&(Date.now()-S.start)/1000>=720)S.fr=S.runde;
   if(mx_frei(p,S.runde))q.push({t:"frei",d:30});
   for(var i=0;i<3;i++){q.push({t:"ein",d:4},{t:"aus",d:6})}
   if(mxPos()==="ein")q.push({t:"ein",d:4,extra:true});
   q.push({t:"hold",d:L[S.runde],ziel:L[S.runde],stufe:true});S.runde++;S.rz=0}
 }
 return q.shift()}
function mx_setPhase(ph){S.ph=ph;S.t0=Date.now();S.hint="";
 if(ph.t==="ready"){wort.textContent="Mach dich bereit";ball.style.transition="transform .5s";ball.style.transform="scale(.5)";weiter.style.display="none";return}
 mx_hphase(ph);
 var but=S.prog==="s48"?"<b>Atme nur etwa 70 % ein (sonst 100 %).</b><br><b>Es darf sich nach einer ganz leichten Luftnot anfühlen. Das ist der Kern der Übung.</b><br>Ganz leicht und langsam, der Atem darf fast unmerklich werden.":"";
 if(ph.t==="ein"){wort.textContent="Einatmen";mx_scale(mx_max(),ph.d);weiter.style.display="none";S.hint=but}
 else if(ph.t==="aus"){wort.textContent="Ausatmen";mx_scale(.5,ph.d);weiter.style.display="none";S.hint=but}
 else if(ph.t==="halt"){wort.textContent="Anhalten";weiter.style.display="none"}
 else if(ph.t==="frei"){wort.textContent="Normal atmen";mx_scale(.7,2);weiter.style.display="inline-block";weiter.textContent="Überspringen";S.hint="30 Sekunden ganz normal atmen, ohne zu zählen. Erhol dich in Ruhe."}
 else{wort.textContent="Atem anhalten";weiter.style.display="inline-block";weiter.textContent=(S.prog==="s48")?"Fertig":"Weiter";
  S.hint=(S.prog==="s48"?"<b>Halte den Atem so lange, wie du angenehm kannst.</b> Tippe dann auf „Fertig“. Es geht mit 2 Minuten sanftem Atmen weiter und wieder mit einer Atempause, bis du auf „Beenden“ tippst.":(ph.stufe?(ph.ziel+" Sekunden anhalten. Mit „Weiter“ geht es früher weiter."):"Ziel: "+ph.ziel+" Sekunden, danach gern weiter, solange es angenehm ist."))+" Wird dir schwindelig, atme normal weiter oder pausiere."}}
function mx_pause(){if(!S||pausiert)return;mx_hstop();pausiert=true;pStart=Date.now();var m=getComputedStyle(ball).transform;ball.style.transition="none";ball.style.transform=(m&&m!=="none")?m:"scale(.5)";pbtn.textContent="Fortsetzen";info.textContent="Pause. Nimm dir die Zeit, die du brauchst."}
function mx_resume(){if(!S||!pausiert)return;var dt=Date.now()-pStart;S.t0+=dt;S.start+=dt;pausiert=false;pbtn.textContent="Pause";info.textContent="";var ph=S.ph,rest=Math.max(.2,ph.d-(Date.now()-S.t0)/1000);void ball.offsetWidth;if(ph.t==="ein")mx_scale(mx_max(),rest);else if(ph.t==="aus")mx_scale(.5,rest);mx_hphase(ph)}
function mx_tick(){if(!S||pausiert)return;var now=Date.now(),ph=S.ph,t=(now-S.t0)/1000;
 if(ph.t==="ready"){zahl.textContent=Math.max(1,Math.ceil(ph.d-t));var r0=mx_rest();info.innerHTML=(r0===null?"":"Gesamtdauer etwa "+mx_fmt(r0)+"<br>")+(S.prog==="s46"||S.prog==="s483"?"":"Sanfter Hinweis: Wird dir schwindelig, hör bitte auf oder pausiere.");if(t>=ph.d){S.start=Date.now();var n0=mx_nextPhase();if(!n0){mx_finish();return}mx_setPhase(n0)}return}
 S.gesamt=(now-S.start)/1000;
 if(ph.t==="hold"){
  if(S.prog==="s48"){zahl.textContent=Math.floor(t)+" s";mx_info()}
  else{zahl.textContent=Math.max(0,Math.ceil(ph.d-t))+" s";mx_info();if(t>=ph.d){mx_haltEnde(ph.d);return}}
  return}
 zahl.textContent=Math.max(0,Math.ceil(ph.d-t));mx_info();
 if(t>=ph.d){if(ph.t==="ein"||ph.t==="aus")S.atemzeit+=ph.d;if(ph.t==="aus"){S.zug++;S.rz++}var n=mx_nextPhase();if(!n){mx_finish();return}mx_setPhase(n)}}
function mx_haltEnde(t){S.hold=Math.max(S.hold,Math.floor(t));if(S.prog==="s48"){(S.holds=S.holds||[]).push(Math.floor(t));S.zyk=(S.zyk||0)+1;S.atemzeit=0;S.queue=[];S.rz=0;var n8=mx_nextPhase();if(!n8){mx_finish();return}mx_setPhase(n8);return}var n=mx_nextPhase();if(!n){mx_finish();return}mx_setPhase(n)}
function mx_vor(p,inf){nochmal.style.display="none";vorP=p;S=null;$("mxat-start").style.display="none";$("mxat-buehne").classList.add("an");erg.classList.remove("an");erg.innerHTML="";$("mxat-name").textContent=NAMEN[p];ball.style.transition="none";ball.style.transform="scale(.5)";wort.textContent="Bereit?";zahl.textContent="";info.textContent=inf||"";weiter.style.display="none";pbtn.style.display="none";go.style.display="inline-block";ende.textContent="Zurück zur Auswahl"}
function mx_start(p){HP=!!($("mxat-haptik")&&$("mxat-haptik").checked);go.style.display="none";nochmal.style.display="none";lastP=p;S={prog:p,queue:[],zug:0,rz:0,hint:"",atemzeit:0,runde:0,hold:0,start:Date.now(),t0:Date.now(),ph:null,gesamt:0};
 $("mxat-start").style.display="none";$("mxat-buehne").classList.add("an");erg.classList.remove("an");erg.innerHTML="";ende.textContent="Beenden";pausiert=false;pbtn.textContent="Pause";pbtn.style.display="inline-block";
 $("mxat-name").textContent=NAMEN[p];ball.style.transition="none";ball.style.transform="scale(.5)";void ball.offsetWidth;
 try{if(navigator.wakeLock)navigator.wakeLock.request("screen").then(function(l){wl=l}).catch(function(){})}catch(e){}
 mx_setPhase({t:"ready",d:3});if(timer)clearInterval(timer);timer=setInterval(mx_tick,100)}
function mx_finish(){mx_hstop();if(!S)return;if(pausiert){var dt=Date.now()-pStart;S.t0+=dt;S.start+=dt;pausiert=false}pbtn.style.display="none";pbtn.textContent="Pause";clearInterval(timer);timer=null;
 if(S.ph&&S.ph.t==="hold"){S.hold=Math.max(S.hold,Math.floor((Date.now()-S.t0)/1000));if(S.prog==="s48"){var cur=Math.floor((Date.now()-S.t0)/1000);if(cur>=3)(S.holds=S.holds||[]).push(cur)}}
 var d=S.ph&&S.ph.t==="ready"?0:Math.round((Date.now()-S.start)/1000),p=S.prog,hold=S.hold,z=S.zug,hs=S.holds||[];S=null;nochmal.style.display="inline-block";
 if(wl){try{wl.release()}catch(e){}wl=null}
 ball.style.transition="transform 1s";ball.style.transform="scale(.5)";
 wort.textContent="Geschafft";zahl.textContent="";weiter.style.display="none";ende.textContent="Zurück zur Auswahl";info.textContent="";
 var t="<b>Gut gemacht.</b><br>Dauer: "+mx_fmt(d)+" · Atemzüge: "+z+(hold?"<br>Längste Atempause: <b>"+hold+" Sekunden</b>":"")+(hs.length>1?"<br>Alle Atempausen: "+hs.join(" s, ")+" s":"");
 erg.innerHTML=t;erg.classList.add("an");
 if(window.fetch&&d>=30){var f=new FormData();f.append("action","mxat_ergebnis");f.append("_wpnonce",root.getAttribute("data-nonce"));f.append("prog",p);f.append("hold",hold);f.append("dauer",d);
  fetch(root.getAttribute("data-url"),{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){if(j&&j.success&&hold){erg.innerHTML=t+(j.data.best===hold?"<br>&#127881; Neuer Rekord!":"<br>Dein Rekord: "+j.data.best+" Sekunden")}}).catch(function(){})}}
ende.addEventListener("click",function(){if(S){mx_finish()}else{nochmal.style.display="none";$("mxat-buehne").classList.remove("an");$("mxat-start").style.display="block";ball.style.transition="none";ball.style.transform="scale(.5)"}});
pbtn.addEventListener("click",function(){if(pausiert)mx_resume();else mx_pause()});
weiter.addEventListener("click",function(){if(S&&!pausiert&&S.ph&&S.ph.t==="hold"){mx_haltEnde((Date.now()-S.t0)/1000)}else if(S&&!pausiert&&S.ph&&S.ph.t==="frei"){var n=mx_nextPhase();if(!n){mx_finish();return}mx_setPhase(n)}});
root.addEventListener("click",function(e){var b=e.target.closest&&e.target.closest("[data-mxat]");if(b)mx_vor(b.getAttribute("data-mxat"),b.getAttribute("data-info"))});
go.addEventListener("click",function(){if(vorP&&!S)mx_start(vorP)});
nochmal.addEventListener("click",function(){if(lastP&&!S)mx_start(lastP)});
})();
JS;
	return $h . '<script>' . $js . '</script>';
}
add_filter( 'mxco_tabs', function ( $t ) {
	$n = array(); $e = array( 'Relax', mxco_url( array( 'ansicht' => 'zaehler', 'z' => 'atem' ) ) );
	foreach ( $t as $k => $x ) { $n[ $k ] = $x; if ( 'zaehler' === $k ) { $n['atmen'] = $e; } }
	return isset( $n['atmen'] ) ? $n : $t + array( 'atmen' => $e );
}, 30 );
add_filter( 'mxco_ansicht', function ( $x, $ans, $uid ) { if ( 'atmen' !== $ans ) { return $x; } if ( function_exists( 'mxz_ansicht' ) ) { $_GET['z'] = 'atem'; return mxz_ansicht( $uid ); } return mxat_html( $uid ); }, 10, 3 );
