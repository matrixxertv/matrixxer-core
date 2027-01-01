// Karte in Konto & Settings/Admin: Hochscrollen geht, die Bewegung kommt nie bei der Seite an (sonst lädt die App neu). Aufruf: CHROME=… node tests/einstellungen-scroll-browser.js
const fs = require('fs'), path = require('path'), { chromium } = require('playwright');
const q = fs.readFileSync(path.join(__dirname, '../modules/87-einstellungen.php'), 'utf8');
const i = q.indexOf('var shb=w.querySelector(".mxse-shb")'), j = q.indexOf('w.querySelectorAll(".mxse-shk .mxse-x")', i); const js = q.slice(i, j);
const html = `<meta name=viewport content="width=device-width"><style>html{overflow:hidden}body{margin:0;height:3000px}.mxse-ov{position:fixed;inset:0;display:flex;align-items:flex-end;touch-action:pan-y;overscroll-behavior:contain}.mxse-sh{width:100%;height:80%;display:flex;flex-direction:column;background:#eee}.mxse-shk{height:60px}.mxse-shb{flex:1;overflow:auto;overscroll-behavior:contain}#in{height:2500px}</style>
<div id=mxse-w><div class=mxse-ov><div class=mxse-sh><div class=mxse-shk>Admin</div><div class=mxse-shb><div id=in>Inhalt</div></div></div></div></div>
<script>var w=document.getElementById("mxse-w"),ov=w.querySelector(".mxse-ov");function breit(){return false}${js}
window.P=[];document.addEventListener("touchmove",function(e){P.push(e.defaultPrevented)});</script>`;
(async () => {
  const b = await chromium.launch({ executablePath: process.env.CHROME, args: ['--no-sandbox'] }), c = await b.newContext({ viewport: { width: 390, height: 800 }, hasTouch: true, isMobile: true }), p = await c.newPage(), f = [];
  await p.setContent(html); const cdp = await c.newCDPSession(p), t = (type, y) => cdp.send('Input.dispatchTouchEvent', { type, touchPoints: type === 'touchEnd' ? [] : [{ x: 200, y }] });
  const zieh = async (von, bis) => { await p.evaluate(() => { P = []; }); await t('touchStart', von); for (let k = 1; k <= 10; k++) { await t('touchMove', von + (bis - von) * k / 10); await p.waitForTimeout(16); } await t('touchEnd'); await p.waitForTimeout(500); return p.evaluate(() => ({ s: document.querySelector('.mxse-shb').scrollTop, seite: document.scrollingElement.scrollTop, p: P })); };
  let r = await zieh(700, 300); if (r.s < 200) f.push('Runterscrollen geht nicht: ' + r.s); const s1 = r.s;
  r = await zieh(400, 550); if (!(r.s < s1 - 50) || r.p[0]) f.push('Hochscrollen in der Mitte muss gehen: ' + JSON.stringify(r)); if (r.seite < 2) f.push('Die Seite dahinter darf nicht ganz oben stehen');
  await p.evaluate(() => { document.querySelector('.mxse-shb').scrollTop = 0; }); r = await zieh(400, 700); if (!r.p.length || r.p.some(x => !x)) f.push('Ganz oben muss die Bewegung angehalten werden: ' + JSON.stringify(r));
  r = await zieh(190, 500); if (!r.p.length || r.p.some(x => !x)) f.push('Auf dem Kopf der Karte muss die Bewegung angehalten werden');
  r = await zieh(700, 300); if (r.s < 200) f.push('Nach dem Anhalten muss Runterscrollen wieder gehen');
  await b.close(); console.log(f.length ? 'FEHLER:\n' + f.join('\n') : 'ALLES OK (Karte scrollt, ohne dass die Seite neu lädt)'); process.exit(f.length ? 1 : 0);
})();
