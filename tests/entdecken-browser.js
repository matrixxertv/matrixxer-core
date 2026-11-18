// Browser-Prüfung für „Entdecken“: alles bleibt auf einer Seite. Karten öffnen direkt auf der Bühne, Vor/Zurück/Erledigt/Schließen laden nichts neu,
// die Zurück-Taste schließt nur die Bühne, Formulare (Frage an FLUX) senden ohne Seitenwechsel, nichts läuft seitlich über. Handy und Desktop.
// Aufruf: NODE_PATH=$(npm root -g) node tests/entdecken-browser.js   (braucht Playwright und PHP; Bilder mit BILDER=/ordner)
const { chromium } = require('playwright'); const http = require('http'); const { execFileSync } = require('child_process'); const path = require('path'); const fs = require('fs');
const wurzel = path.join(__dirname, '..'); const css = ['css/css-community.css', 'css/css-kursbereich.css'].map(f => fs.existsSync(path.join(wurzel, f)) ? fs.readFileSync(path.join(wurzel, f), 'utf8') : '').join('\n');
(async () => {
  // Kleiner Server statt WordPress: liefert Seite, Bühnen-Daten, „Erledigt“ und eine echte Weiterleitung nach dem Absenden eines Formulars
  const zustandSrv = { erl: [] }; let basis = '';
  const php = (art, arg) => execFileSync('php', [path.join(__dirname, 'entdecken-test.php'), art].concat(arg), { env: Object.assign({}, process.env, { MXT_BASIS: basis }) }).toString();
  const srv = http.createServer((q, r) => { let pd = ''; q.on('data', c => { pd += c; }); q.on('end', () => {
    const u = new URL(q.url, basis), aus = (st, typ, body, kopf) => { r.writeHead(st, Object.assign({ 'Content-Type': typ }, kopf || {})); r.end(body); };
    if (u.pathname.startsWith('/wp-content/plugins/matrixxer-core/')) { const d = path.join(wurzel, u.pathname.replace('/wp-content/plugins/matrixxer-core/', '')); return fs.existsSync(d) ? aus(200, 'image/svg+xml', fs.readFileSync(d)) : aus(404, 'text/plain', ''); }
    if (u.pathname.endsWith('admin-ajax.php')) { const l = (/name="l"\r\n\r\n(\d+)/.exec(pd) || [])[1], undo = /name="undo"/.test(pd);
      const j = php('done', ['l=' + l, 'erl=' + zustandSrv.erl.join(',')].concat(undo ? ['undo=1'] : [])); if (undo) zustandSrv.erl = zustandSrv.erl.filter(x => x !== l); else zustandSrv.erl.push(l); return aus(200, 'application/json', j); }
    if (u.pathname.endsWith('admin-post.php')) return aus(302, 'text/plain', '', { Location: basis + '/community/?ansicht=flux&meld=gesendet' });
    const arg = ['erl=' + zustandSrv.erl.join(',')]; u.searchParams.forEach((v, k) => { if (['a', 'l', 'teil', 'kat', 'mxr', 'meld'].includes(k)) arg.push(k + '=' + v); });
    if (u.searchParams.get('mxb')) return aus(200, 'application/json', php('json', arg));
    aus(200, 'text/html; charset=utf-8', '<!doctype html><html lang="de"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><style>body{margin:0;font-family:system-ui,sans-serif;background:#fff}' + css + '</style></head><body class="mxk-seite mxco-seite"><div style="padding:12px"><div class="mxk mxco">' + ('entdecken' === u.searchParams.get('ansicht') ? php('seite', arg) : 'ANDERE SEITE') + '</div></div></body></html>');
  }); });
  await new Promise(o => srv.listen(0, '127.0.0.1', o)); basis = 'http://127.0.0.1:' + srv.address().port;
  const f = []; const b = await chromium.launch(process.env.CHROME ? { executablePath: process.env.CHROME } : {});
  for (const breit of [false, true]) {
    const n = breit ? 'Desktop' : 'Handy'; let seiten = 0;
    const p = await b.newPage({ viewport: breit ? { width: 1280, height: 900 } : { width: 390, height: 844 } });
    p.on('pageerror', e => f.push(n + ': JS-Fehler: ' + e.message));
    await p.route('**/*', r => new URL(r.request().url()).host === new URL(basis).host ? r.continue() : r.fulfill({ status: /youtube|vimeo/.test(r.request().url()) ? 200 : 404, contentType: 'text/html', body: '' }));
    p.on('request', q => { if (q.isNavigationRequest() && q.frame() === p.mainFrame()) seiten++; }); zustandSrv.erl = [];
    const B = basis + '/community/?ansicht=entdecken';
    const bild = async name => { if (process.env.BILDER) await p.screenshot({ path: path.join(process.env.BILDER, (breit ? 'desktop-' : 'handy-') + name + '.png'), fullPage: true }); };
    const zustand = () => p.evaluate(() => ({ offen: !document.getElementById('mxen-of').hidden, start: !document.getElementById('mxen-po').hidden, text: document.getElementById('mxen-b').innerText, kopf: document.getElementById('mxen-t').textContent + ' | ' + document.getElementById('mxen-s').textContent, url: location.href, da: window.mxBleibt === 1, ueber: document.documentElement.scrollWidth > window.innerWidth + 1 }));
    const pruef = async (was, test) => { const z = await zustand(); if (!z.da) f.push(n + ': ' + was + ': die Seite wurde neu geladen'); if (z.ueber) f.push(n + ': ' + was + ': Seite läuft seitlich über'); const m = test(z); if (m) f.push(n + ': ' + was + ': ' + m + ' (' + z.url + ' | ' + z.kopf + ')'); };
    await p.goto(B); await p.waitForTimeout(300); await p.evaluate(() => { window.mxBleibt = 1; }); const lang0 = await p.evaluate(() => history.length);
    await pruef('Start', z => z.offen || !z.start ? 'beim Öffnen muss das Startbild stehen' : '');
    await bild('1-start');
    // Seminar: Karte 4 öffnet direkt die Lektion, kein Seitenwechsel, Video startet
    await p.click('#mxen-sem .mxen-c:nth-child(4)'); await p.waitForTimeout(400);
    await pruef('Lektion öffnen', z => !z.offen || !z.text.includes('INHALT704') || !z.url.includes('l=704') ? 'Lektion 4 steht nicht auf der Bühne' : (z.kopf.includes('Lektion 4 von 6') ? '' : 'Kopfzeile fehlt'));
    if (!(await p.evaluate(() => { const i = document.querySelector('#mxen-b iframe'); return i && /autoplay=1/.test(i.src); }))) f.push(n + ': das Video startet beim Antippen nicht von selbst');
    await bild('2-lektion');
    await p.click('#mxen-b .mxen-nav a:last-child'); await p.waitForTimeout(400);
    await pruef('Nächste', z => z.text.includes('INHALT705') && z.url.includes('l=705') ? '' : 'Nächste wechselt nicht zu Lektion 5');
    await p.click('#mxen-b .mxen-li[href$="l=703"]'); await p.waitForTimeout(400);
    await pruef('Liste', z => z.text.includes('INHALT703') ? '' : 'Tipp in der Liste wechselt nicht');
    await p.click('#mxen-b [data-done]'); await p.waitForTimeout(400);
    await pruef('Erledigt', z => z.text.includes('INHALT704') && z.url.includes('l=704') ? '' : 'Erledigt geht nicht zur nächsten Lektion');
    if (!(await p.evaluate(() => /3 von 6 erledigt/.test(document.querySelector('#mxen-sem .mxen-rh').textContent)))) f.push(n + ': das Regal zeigt den neuen Stand nicht');
    if ((await p.evaluate(() => history.length)) !== lang0 + 1) f.push(n + ': Wechsel auf der Bühne dürfen nur einen Schritt im Verlauf anlegen');
    await p.click('.mxen-x'); await p.waitForTimeout(400);
    await pruef('Schließen', z => z.offen || !z.start || z.url !== B ? 'Schließen führt nicht zum Startbild zurück' : '');
    // Mediathek: Bereich wählen, Video öffnen, Zurück-Taste schließt nur die Bühne
    await p.click('#mxen-med .mxen-ch[data-t="interviews"]'); await p.waitForTimeout(100);
    if (!(await p.evaluate(() => { const r = document.querySelectorAll('#mxen-med .mxen-rw:not([hidden])'); return 1 === r.length && 'interviews' === r[0].getAttribute('data-t'); }))) f.push(n + ': Mediathek-Knopf zeigt den Bereich nicht');
    await bild('3-mediathek');
    await p.click('#mxen-med .mxen-rw[data-t="interviews"] .mxen-c:nth-child(2)'); await p.waitForTimeout(400);
    await pruef('Video', z => z.text.includes('INHALT812') && z.kopf.includes('Video 2 von 3 · Interviews') ? '' : 'Video steht nicht auf der Bühne');
    await bild('4-video');
    await p.goBack(); await p.waitForTimeout(400);
    await pruef('Zurück-Taste', z => z.offen || z.url !== B ? 'die Zurück-Taste muss nur die Bühne schließen' : '');
    if (!(await p.evaluate(() => { const r = document.querySelector('#mxen-med .mxen-rw:not([hidden])'); return r && 'interviews' === r.getAttribute('data-t'); }))) f.push(n + ': nach dem Schließen ist der gewählte Mediathek-Bereich weg');
    await p.goForward(); await p.waitForTimeout(400);
    await pruef('Vor-Taste', z => z.offen && z.text.includes('INHALT812') ? '' : 'Vor öffnet das Video nicht wieder');
    await p.click('.mxen-x'); await p.waitForTimeout(400);
    // Geschenke: Light Reset und FLUX auf der Bühne, Formular ohne Seitenwechsel, Tageskarte und Funktionen als Fenster
    await p.click('#mxen-ges .mxen-c:nth-child(1)'); await p.waitForTimeout(400);
    await pruef('Light Reset', z => z.offen && z.text.includes('BEREICH 502') ? '' : 'Light Reset steht nicht auf der Bühne');
    await bild('5-geschenk');
    await p.click('#mxen-ges .mxen-c:nth-child(3)'); await p.waitForTimeout(400);
    await pruef('FLUX', z => z.offen && z.text.includes('[FLUX]') ? '' : 'Frage an FLUX steht nicht auf der Bühne');
    await p.fill('#mxen-b textarea', 'Testfrage'); await p.click('#mxen-b form button'); await p.waitForTimeout(600);
    await pruef('FLUX senden', z => z.offen && z.text.includes('[MELD gesendet]') && z.url.includes('a=flux') ? '' : 'nach dem Senden fehlt die Meldung auf der Bühne');
    await p.click('.mxen-x'); await p.waitForTimeout(300);
    await p.click('#mxen-ges .mxen-c:nth-child(4)'); await p.click('#mxen-neu .mxen-wt:nth-child(1)'); await p.waitForTimeout(100);
    if (!(await p.evaluate(() => window.mxTK === 1 && window.mxNF === 1))) f.push(n + ': Tageskarte oder Funktionen öffnen ihr Fenster nicht');
    await pruef('Fenster', z => z.offen ? 'Tageskarte und Funktionen dürfen die Bühne nicht öffnen' : '');
    // Binaurale Beats: Filter bleibt auf der Bühne
    await p.click('#mxen-med .mxen-ch[data-t="frequenzen"]'); await p.click('#mxen-med .mxen-rw[data-t="frequenzen"] .mxen-c'); await p.waitForTimeout(400);
    await p.click('#mxen-b .mxfq-chips a'); await p.waitForTimeout(400);
    await pruef('Frequenzen', z => z.offen && z.text.includes('kat=theta') ? '' : 'Filter der Frequenzen verlässt die Bühne');
    if (seiten !== 1) f.push(n + ': es wurde ' + seiten + ' mal eine ganze Seite geladen, erlaubt ist nur das erste Mal');
    // Alter Link direkt auf ein Video: Seite öffnet mit dem Video, Schließen bleibt auf der Seite
    await p.goto(B + '&a=mediathek&l=803'); await p.waitForTimeout(300); await p.evaluate(() => { window.mxBleibt = 1; });
    await pruef('Direktlink', z => z.offen && z.text.includes('INHALT803') ? '' : 'Direktlink öffnet das Video nicht');
    if (!(await p.evaluate(() => { const r = document.querySelector('#mxen-med .mxen-rw:not([hidden])'); return r && 'kongress' === r.getAttribute('data-t'); }))) f.push(n + ': beim Direktlink ist der passende Mediathek-Bereich nicht gewählt');
    await bild('6-direktlink');
    await p.click('.mxen-x'); await p.waitForTimeout(400);
    await pruef('Direktlink schließen', z => z.offen || z.url !== B ? 'Schließen nach Direktlink' : '');
    await p.close();
  }
  await b.close(); srv.close();
  console.log(f.length ? 'FEHLER\n' + f.join('\n') : 'ALLES OK (Entdecken im Browser, Handy und Desktop)'); process.exit(f.length ? 1 : 0);
})();
