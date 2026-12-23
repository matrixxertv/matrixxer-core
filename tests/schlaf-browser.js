// Browser-Prüfung (seit 1.1001.0): „Wie geht es mir?“ öffnet eine Tageszeit, die es gibt, und das Traum-Formular hat den Schlaf der Nacht schon ausgefüllt.
// Aufruf: NODE_PATH=$(npm root -g) node tests/schlaf-browser.js   (Bilder mit SHOTS=ordner)
const { chromium } = require('playwright'), { spawn, execFileSync } = require('child_process'), fs = require('fs'), os = require('os'), path = require('path');
const PORT = 8814, B = 'http://127.0.0.1:' + PORT, SH = process.env.SHOTS || '', errs = []; let n = 0; const chk = (c, t) => { n++; if (!c) errs.push(t); };
(async () => {
  const srv = spawn('php', ['-S', '127.0.0.1:' + PORT, path.join(__dirname, 'meintag-zahl-seite.php')], { stdio: 'ignore' }); await new Promise(r => setTimeout(r, 900)); const b = await chromium.launch();
  try {
    const heute = new Date().toISOString().slice(0, 10);
    for (const [w, h] of [[390, 844], [1366, 850]]) for (const [sz, uhr, soll] of [['mittag', 18, 'mittag'], ['abend', 9, 'abend'], ['beide', 9, 'mittag'], ['beide', 18, 'abend']]) {
      const p = await (await b.newContext({ viewport: { width: w, height: h }, timezoneId: 'UTC' })).newPage(); p.on('pageerror', e => errs.push(sz + uhr + ': ' + e.message));
      await p.request.get(B + '/?reset=1'); await p.request.get(B + '/?setze=' + encodeURIComponent(JSON.stringify({ mxtb_s: { sz, an: ['koerper', 'beziehung'] }, mxtb_e: { [heute]: { st: 5, en: 4, tx: '', f: { en_mittag: 4, en_abend: 4, ko_dauer: 'Über 8 Stunden', ko_schlaf: 3, ko_gesamt: 5 } } } })));
      await p.addInitScript(u => { Date.prototype.getHours = function () { return u; }; }, uhr); await p.goto(B + '/?seite=lb'); await p.waitForTimeout(300);
      await p.evaluate(() => { const k = [...document.querySelectorAll('#mxln button, #mxln-pane button, button')].find(x => /Wie geht es mir/.test(x.textContent)); if (k) k.click(); }); await p.waitForTimeout(400);
      const r = await p.evaluate(() => ({ on: (document.querySelector('.mxln-opt.on') || { getAttribute() { return ''; } }).getAttribute('data-s'), en: [...document.querySelectorAll('[data-en].on')].map(x => x.getAttribute('data-en')).join(), d: ([...document.querySelectorAll('select.mxln-sel')].find(x => /Stunden/.test(x.textContent)) || {}).value, n: ([...document.querySelectorAll('select.mxln-sel')].find(x => /Stunden/.test(x.textContent)) || { options: [] }).options.length }));
      chk(r.on === soll && r.en === '4' && r.d === 'Über 8 Stunden' && r.n === 11, `Logbuch ${w} ${sz} ${uhr} Uhr: ` + JSON.stringify(r)); if (SH) await p.screenshot({ path: path.join(SH, `lb-${w}-${sz}-${uhr}.png`) }); await p.close();
    }
    const tmp = fs.mkdtempSync(path.join(os.tmpdir(), 'mxsz-')); execFileSync('php', [path.join(__dirname, 'nachtlabor-heute-seite.php'), tmp]);
    const d = new Date(), iso = x => x.getFullYear() + '-' + ('0' + (x.getMonth() + 1)).slice(-2) + '-' + ('0' + x.getDate()).slice(-2), g = iso(new Date(d - 864e5)), slt = JSON.stringify({ [iso(d)]: ['5', '2'], [g]: ['7', '4'] }).replace(/"/g, '&quot;');
    const html = fs.readFileSync(path.join(tmp, 'page.html'), 'utf8').replace('&quot;h&quot;:{', '&quot;h&quot;:{&quot;slt&quot;:' + slt + ',');
    for (const [w, h] of [[390, 844], [1366, 850]]) {
      const p = await (await b.newContext({ viewport: { width: w, height: h } })).newPage(), posts = []; p.on('pageerror', e => errs.push(e.message));
      await p.route('http://x.test/**', r => { if (r.request().url().endsWith('/page')) return r.fulfill({ contentType: 'text/html; charset=utf-8', body: html }); const t = r.request().postData() || ''; posts.push(t); return r.fulfill({ contentType: 'application/json', body: '{"success":true,"data":{"rows":[],"total":0,"more":false,"jahre":[],"mon":{}}}' }); });
      const auf = async () => { await p.goto('http://x.test/page'); await p.evaluate(() => document.querySelector('.mxnn-tabs [data-t=traeume]').click()); await p.waitForTimeout(400); await p.evaluate(() => { const l = [...document.querySelectorAll('button')], k = l.find(x => /Traum eintragen/.test(x.textContent)) || l.find(x => /Eintrag/.test(x.textContent)); k.click(); }); await p.waitForTimeout(200); await p.evaluate(() => { const k = [...document.querySelectorAll('button')].find(x => /Neuer Eintrag/.test(x.textContent)); if (k && !document.querySelector('.mxnn-fa')) k.click(); }); await p.waitForSelector('.mxnn-fa', { timeout: 5000 }); };
      const sel = () => p.evaluate(() => [...document.querySelectorAll('.mxnn-fs-schlaf select')].map(x => x.value)), feld = (t, k) => [...t.matchAll(new RegExp('name="' + k.replace(/[[\]]/g, '\\$&') + '"\\r\\n\\r\\n([^\\r]*)', 'g'))].map(m => m[1]);
      const speichern = async () => { await p.fill('.mxnn-fs-traum textarea', 'Wasser'); await p.evaluate(() => [...document.querySelectorAll('button')].filter(x => x.textContent === 'Speichern').pop().click()); await p.waitForTimeout(300); return posts.filter(x => /tsave/.test(x)).pop() || ''; };
      await auf(); let s = await sel(); chk(s[0] === '5' && s.includes('2'), w + ': vorausgefüllt ' + s); if (SH) { await p.click('.mxnn-fnb >> nth=3').catch(() => {}); await p.waitForTimeout(200); await p.screenshot({ path: path.join(SH, `traum-${w}.png`) }); await p.click('.mxnn-fnb >> nth=0').catch(() => {}); }
      let t = await speichern(); chk(feld(t, 'sldc')[0] === '1' && !/name="slc/.test(t), w + ': nichts geändert, nichts überschrieben');
      await auf(); await p.evaluate(g => { const i = document.querySelector('.mxnn-fa input[type=date]'); i.value = g; i.dispatchEvent(new Event('change')); }, g); s = await sel(); chk(s[0] === '7' && s.includes('4'), w + ': anderer Tag, anderer Schlaf ' + s);
      await p.evaluate(() => { const i = document.querySelector('.mxnn-fs-schlaf select'); i.value = '6'; i.dispatchEvent(new Event('change')); }); t = await speichern(); chk(feld(t, 'sl[dauer]')[0] === '6' && /name="slc/.test(t) && /dauer/.test((t.match(/name="slc[^]*?\r\n\r\n([^\r]*)/) || [])[1] || ''), w + ': Änderung wird gemeldet');
      await p.close();
    }
  } catch (e) { errs.push(e.message); }
  await b.close(); srv.kill(); console.log(errs.length ? 'FEHLER:\n - ' + errs.join('\n - ') : `ALLES OK (${n} Prüfungen, Schlaf im Browser)`); process.exit(errs.length ? 1 : 0);
})();
