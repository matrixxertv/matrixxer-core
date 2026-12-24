<?php
/* Matrixxer Core – Modul: Festlicher Kopf (Weihnachten, Silvester, Neujahr) */
if ( ! defined( 'ABSPATH' ) ) { exit; }
/**
 * Schmückt den Kopf der Website (Desktop und Handy-Browser) und in der App den Kopf der Startseite:
 *   24. bis 27. Dezember 2026  Tannengirlande mit Lichtern, Kugeln und Schnee
 *   28. bis 31. Dezember 2026  Feuerwerk
 *   1. bis 6. Januar 2027      Sonnenaufgang mit Funken
 * Es zählt die Zeit auf dem Gerät. Deshalb entscheidet der Browser, auch bei zwischengespeicherten Seiten und um Mitternacht.
 * Ab dem 7. Januar ist alles wieder normal. Der Schmuck fängt keine Klicks ab.
 * Bei „Bewegung reduzieren“ im Gerät steht das Bild still.
 * Vorschau: ?fest=weihnachten, ?fest=silvester oder ?fest=neujahr an die Adresse hängen (nur diese Ansicht, ändert nichts).
 */
function mxfe_laeuft( $t = null ) {
	$t = null === $t ? time() : (int) $t; // mit je einem Tag Spielraum für andere Zeitzonen
	return $t > gmmktime( 0, 0, 0, 12, 23, 2026 ) && $t < gmmktime( 0, 0, 0, 1, 8, 2027 );
}
function mxfe_texte( $en ) {
	return $en
		? array( 'weihnachten' => array( 'Merry Christmas', 'from Nicki & Jonathan' ), 'silvester' => array( 'Happy New Year’s Eve', 'See you in 2027' ), 'neujahr' => array( 'Welcome 2027', 'Happy New Year' ) )
		: array( 'weihnachten' => array( 'Frohe Weihnachten', 'von Nicki & Jonathan' ), 'silvester' => array( 'Guten Rutsch', 'ins Jahr 2027' ), 'neujahr' => array( 'Willkommen 2027', 'Frohes neues Jahr' ) );
}
function mxfe_css() {
	return '<style id="mxfe-css">'
	. '.mxfe{position:relative;height:84px;margin:12px 12px 0;border-radius:24px 24px 0 0;z-index:100001;pointer-events:none;background:radial-gradient(900px 260px at 85% -20%,rgba(124,77,255,.5),transparent 62%),#0b0720;box-sizing:border-box}'
	. 'body.mxfe-an #masthead{margin-top:0!important}body.mxfe-an #masthead #ast-mobile-header{border-top-left-radius:0!important;border-top-right-radius:0!important}body.mxfe-an #masthead #ast-desktop-header,body.mxfe-an #masthead #ast-desktop-header>:first-child,body.mxfe-an #masthead .ast-above-header-wrap,body.mxfe-an #masthead .ast-above-header-bar{border-top-left-radius:0!important;border-top-right-radius:0!important}'
	. '.mxfe[hidden]{display:none!important}'
	. '.mxfe canvas{border-radius:24px 24px 0 0}.mxfe canvas,.mxfe-k>canvas{position:absolute;left:0;top:0;width:100%;pointer-events:none;display:block}'
	. '.mxfe-t{position:absolute;left:0;right:0;bottom:8px;text-align:center;font:700 23px/1.15 Georgia,"Times New Roman",serif;color:#f6e3ab;text-shadow:0 0 14px rgba(235,200,120,.55),0 1px 3px #000,0 0 5px #000;padding:0 12px}'
	. '.mxfe-t span{white-space:nowrap}'
	. '@media(max-width:600px){.mxfe{height:78px}.mxfe-t{font-size:18px;bottom:6px}}'
	. 'html body .mxn-kopf.mxfe-k{position:relative!important;isolation:isolate}.mxfe-k>canvas{z-index:-1;height:100%;border-radius:inherit}'
	. '.mxfe-k>.mxfe-t{position:static;padding:38px 8px 3px;font-size:17px}'
	. '</style>';
}
function mxfe_js( $en ) {
	$t  = wp_json_encode( mxfe_texte( $en ) );
	$js = <<<'JS'
(function(){
var T=__T__,B=document.getElementById("mxfe");if(!B)return;
var P=(/[?&]fest=(weihnachten|silvester|neujahr)\b/.exec(location.search)||[])[1]||"";
function phase(){if(P)return P;var d=new Date(),n=d.getFullYear()*1e4+(d.getMonth()+1)*100+d.getDate();
 return n>=20261224&&n<=20261227?"weihnachten":n>=20261228&&n<=20261231?"silvester":n>=20270101&&n<=20270106?"neujahr":""}
var ruhig=window.matchMedia&&matchMedia("(prefers-reduced-motion: reduce)").matches;
var W=null,cv,cx,w=0,h=0,bh=0,F="",G=null,L=[],D=[],R=[],an=true,last=0;
function rnd(a,b){return a+Math.random()*(b-a)}
function glow(x,X,Y,r,f,a){if(a<=0||r<=0)return;var g=x.createRadialGradient(X,Y,0,X,Y,r);g.addColorStop(0,"rgba("+f+","+a+")");g.addColorStop(.25,"rgba("+f+","+a*.45+")");g.addColorStop(1,"rgba("+f+",0)");x.fillStyle=g;x.beginPath();x.arc(X,Y,r,0,7);x.fill()}
function text(el){var t=T[F];el.innerHTML="";var a=document.createElement("span"),b=document.createElement("span");a.textContent=t[0];b.textContent=t[1];el.appendChild(a);el.appendChild(document.createTextNode(F==="neujahr"?" · ":" "));el.appendChild(b)}
function start(){
 F=phase();
 var body=document.body.classList,app=body.contains("mxapp")&&!body.contains("mxapp-web"),k=app?document.querySelector(".mxn-kopf"):null;
 if(!F||(app&&!k)){weg();return}
 var t;
 if(app){B.hidden=true;W=k;k.classList.add("mxfe-k");t=k.querySelector(":scope>.mxfe-t");if(!t){t=document.createElement("div");t.className="mxfe-t";k.insertBefore(t,k.firstChild)}cv=k.querySelector(":scope>canvas");if(!cv){cv=document.createElement("canvas");cv.setAttribute("aria-hidden","true");k.insertBefore(cv,k.firstChild)}}
 else{B.hidden=false;document.body.classList.add("mxfe-an");W=B;t=B.querySelector(".mxfe-t");cv=B.querySelector("canvas")}
 text(t);mass(true)}
function weg(){B.hidden=true;document.body.classList.remove("mxfe-an");var k=document.querySelector(".mxfe-k");if(k){k.classList.remove("mxfe-k");[].slice.call(k.querySelectorAll(":scope>.mxfe-t,:scope>canvas")).forEach(function(e){e.remove()})}W=null}
function mass(neu){
 if(!W)return;var nw=W.clientWidth,nb=W.clientHeight,nh=nb;
 if(W===B){var m=document.getElementById("masthead");if(m&&m.offsetHeight){var o=m.querySelector("#ast-desktop-header .ast-above-header-bar");nh+=(o&&o.offsetHeight)?o.offsetHeight:Math.min(m.offsetHeight,120)}}
 if(!neu&&nw===w&&nh===h&&nb===bh)return;
 w=nw;bh=nb;h=nh;if(!w)return;var d=Math.min(2,window.devicePixelRatio||1);cv.width=w*d;cv.height=h*d;cv.style.height=h+"px";cx=cv.getContext("2d");cx.setTransform(d,0,0,d,0,0);bau(d);bild(performance.now())}
function bau(d){
 L=[];D=[];R=[];G=document.createElement("canvas");G.width=w*d;G.height=h*d;var x=G.getContext("2d");x.scale(d,d);var i,k,X;
 if(F==="weihnachten"){
  var kl=w<700||W!==B,n=Math.max(2,Math.round(w/(kl?165:215))),l=w/n,ti=kl?16:24,y=function(X){var t=((X%l)+l)%l/l;return 5+ti*4*t*(1-t)};
  for(k=0;k<3;k++)for(X=-6;X<w+6;X+=1.6){var a=rnd(0,6.28),r=kl?rnd(5,10):rnd(6,13),Y=y(X)+rnd(-3,3);x.strokeStyle=["#0f3b26","#17573a","#2a7a50"][k];x.lineWidth=1.1;x.beginPath();x.moveTo(X,Y);x.lineTo(X+Math.cos(a)*r,Y+Math.sin(a)*r*.7);x.stroke()}
  for(i=0;i<n;i++)[[.5,kl?6:9,0],[.28,kl?4.5:6.5,1],[.72,kl?4.5:6.5,1]].forEach(function(q){var X=(i+q[0])*l,r=q[1],Y=y(X)+r+(kl?4:6);x.strokeStyle="#d9bd78";x.lineWidth=1;x.beginPath();x.moveTo(X,Y-r-5);x.lineTo(X,Y-r);x.stroke();var g=x.createRadialGradient(X-r*.35,Y-r*.4,1,X,Y,r);(q[2]?["#ff9a8c","#b3262a","#4d0a10"]:["#fff6d2","#dcb04a","#6f4a10"]).forEach(function(f,j){g.addColorStop(j/2,f)});x.fillStyle=g;x.beginPath();x.arc(X,Y,r,0,7);x.fill()});
  for(X=10;X<w;X+=22)L.push([X,y(X)+rnd(-2,5),rnd(0,6.28),rnd(.0009,.0022)]);
  for(i=0;i<Math.min(110,w/11);i++)D.push([rnd(0,w),rnd(0,h),rnd(.6,1.8),rnd(5,13),rnd(0,6.28),rnd(.2,.75)])}
 if(F==="neujahr"){
  var Y0=bh-1;x.save();x.beginPath();x.rect(0,0,w,Y0);x.clip();x.save();x.translate(w/2,Y0);x.scale(Math.max(1,w/260),1);glow(x,0,0,95,"255,190,90",.55);x.restore();
  for(i=0;i<25;i++){var A=Math.PI+(i+.5)/25*Math.PI,s=w*.5,g=x.createLinearGradient(w/2,Y0,w/2+Math.cos(A)*w*.45,Y0+Math.sin(A)*w*.45);g.addColorStop(0,"rgba(255,220,150,.28)");g.addColorStop(1,"rgba(255,220,150,0)");x.fillStyle=g;x.beginPath();x.moveTo(w/2,Y0);x.lineTo(w/2+Math.cos(A-.025)*s,Y0+Math.sin(A-.025)*s);x.lineTo(w/2+Math.cos(A+.025)*s,Y0+Math.sin(A+.025)*s);x.fill()}x.restore();
  for(i=0;i<Math.min(100,w/11);i++)D.push([rnd(0,w),rnd(0,h),rnd(1.5,4.5),rnd(3,9),rnd(0,6.28),rnd(.35,1)])}
 if(W===B){var z=x.createLinearGradient(0,0,w,0);z.addColorStop(0,"rgba(255,215,130,0)");z.addColorStop(.5,F==="neujahr"?"#fff0c4":"rgba(255,226,160,.7)");z.addColorStop(1,"rgba(255,215,130,0)");x.fillStyle=z;x.fillRect(0,bh-2,w,1.5)}
 if(F==="silvester"){for(i=0;i<w/16;i++)glow(x,rnd(0,w),rnd(0,h),rnd(1.5,3.2),"245,206,120",rnd(.25,.8));var a0=w>700?5:3;for(i=0;i<a0;i++)R.push(rakete(i,a0,performance.now()-rnd(300,1900)))}}
var FA=["245,206,120","214,180,255","255,240,205"];
function rakete(i,n,t){var b=w/n,mi=W!==B||w<700;return{i:i,n:n,t:t,x:b*i+rnd(b*.2,b*.8),y:rnd(8,W===B?bh*(mi?.4:.5):22),r:mi?rnd(24,36):rnd(32,50),f:FA[Math.floor(rnd(0,3))],d:rnd(3000,4200),p:rnd(200,1500),a:rnd(0,1)}}
function feuer(o,t){var e=ruhig?.55:(t-o.t)/o.d;if(e<0)return;if(e>1){if(t>o.t+o.d+o.p){var q=rakete(o.i,o.n,t);R[o.i]=q}return}
 var s=1-Math.pow(1-Math.min(1,e*1.7),3),al=e<.6?1:Math.max(0,1-(e-.6)/.4),n=26;glow(cx,o.x,o.y,o.r*1.1,o.f,.55*al);
 for(var i=0;i<n;i++){var A=i/n*6.283+o.a,l=o.r*s*(.8+.2*Math.abs(Math.sin(i*7.3+o.a)));for(var u=.24;u<=1.001;u+=.065){cx.fillStyle="rgba("+o.f+","+Math.pow(u,1.1)*al+")";cx.beginPath();cx.arc(o.x+Math.cos(A)*l*u,o.y+Math.sin(A)*l*u+u*u*o.r*.22*e,.7+u*.9,0,7);cx.fill()}
  cx.fillStyle="rgba(255,250,225,"+al*(.65+.35*Math.sin(t*.012+i))+")";cx.beginPath();cx.arc(o.x+Math.cos(A)*l,o.y+Math.sin(A)*l+o.r*.22*e,2,0,7);cx.fill()}}
function bild(t){
 var dt=Math.min(.12,(t-last)/1000||0);last=t;cx.clearRect(0,0,w,h);var i,o;
 if(F==="weihnachten"){cx.fillStyle="#fff";for(i=0;i<D.length;i++){o=D[i];if(!ruhig){o[1]+=o[3]*dt;if(o[1]>h+3){o[1]=-3;o[0]=rnd(0,w)}}cx.globalAlpha=o[5];cx.beginPath();cx.arc(o[0]+Math.sin(t*.0007+o[4])*5,o[1],o[2],0,7);cx.fill()}cx.globalAlpha=1}
 cx.drawImage(G,0,0,w,h);
 if(F==="weihnachten")for(i=0;i<L.length;i++){o=L[i];var a=.55+.45*Math.sin(t*o[3]+o[2]);glow(cx,o[0],o[1],13,"255,196,92",.25+.55*a);cx.fillStyle="rgba(255,243,207,"+(.55+.45*a)+")";cx.beginPath();cx.arc(o[0],o[1],2,0,7);cx.fill()}
 if(F==="neujahr")for(i=0;i<D.length;i++){o=D[i];if(!ruhig){o[1]-=o[3]*dt;if(o[1]<-4){o[1]=h+4;o[0]=rnd(0,w)}}glow(cx,o[0]+Math.sin(t*.0005+o[4])*6,o[1],o[2],"255,220,140",o[5]*(.6+.4*Math.sin(t*.0016+o[4])))}
 if(F==="silvester"){for(i=0;i<R.length;i++)feuer(R[i],t);
  // hinter dem Gruß abdunkeln, damit er immer lesbar bleibt
  var q=W.querySelector(".mxfe-t"),a=q&&q.firstChild,b=q&&q.lastChild;if(a&&b){var c=cv.getBoundingClientRect(),m=a.getBoundingClientRect(),n=b.getBoundingClientRect(),X=(m.left+n.right)/2-c.left,Y=(m.top+n.bottom)/2-c.top,hb=(n.right-m.left)/2+30,ho=(n.bottom-m.top)/2+13;
   cx.save();cx.globalCompositeOperation="destination-out";cx.translate(X,Y);cx.scale(hb,ho);var v=cx.createRadialGradient(0,0,.55,0,0,1);v.addColorStop(0,"rgba(0,0,0,.88)");v.addColorStop(1,"rgba(0,0,0,0)");cx.fillStyle=v;cx.beginPath();cx.arc(0,0,1,0,7);cx.fill();cx.restore()}}}
function lauf(t){if(W&&an&&!document.hidden&&!ruhig&&t-last>45)bild(t);requestAnimationFrame(lauf)}
if(phase()&&!(document.body.classList.contains("mxapp")&&!document.body.classList.contains("mxapp-web")))start();
function fertig(){start();if(W===B){var m=document.getElementById("masthead");if(!m||!m.offsetHeight){weg();return}}
 if(W&&window.IntersectionObserver)new IntersectionObserver(function(e){an=e[e.length-1].isIntersecting}).observe(W);
 if(W&&window.ResizeObserver)new ResizeObserver(function(){mass()}).observe(W);
 if(W&&!ruhig)requestAnimationFrame(lauf);
 setInterval(function(){if(W&&phase()!==F)start()},15000)}
if(document.readyState==="loading")document.addEventListener("DOMContentLoaded",fertig);else fertig();
window.addEventListener("load",function(){mass()});window.addEventListener("resize",function(){mass()});
})();
JS;
	return '<script>' . str_replace( '__T__', $t, $js ) . '</script>';
}
function mxfe_html( $en ) {
	return mxfe_css() . '<div id="mxfe" class="mxfe" hidden><canvas aria-hidden="true"></canvas><div class="mxfe-t"></div></div>' . mxfe_js( $en );
}
add_action( 'wp_body_open', function () {
	if ( is_admin() || is_feed() || ! mxfe_laeuft() ) { return; }
	echo mxfe_html( function_exists( 'mx_is_english_page' ) && mx_is_english_page() );
}, 5 );
