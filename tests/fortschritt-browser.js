// Browser-Prüfung für „Mein Fortschritt“: Kacheln öffnen ihre Karte (Handy von unten, Desktop rechts), jede Karte lädt erst beim Antippen,
// nichts ragt aus der Karte oder aus der Seite, die Karte schließt am Handy wieder. Geprüft mit vollem und mit leerem Konto.
// Aufruf: NODE_PATH=$(npm root -g) node tests/fortschritt-browser.js   (braucht Playwright und PHP; Bilder mit BILDER=/ordner)
const { chromium } = require('playwright'); const { execFileSync } = require('child_process'); const path = require('path'); const os = require('os'); const fs = require('fs');
(async () => {
  const f = []; const b = await chromium.launch(process.env.CHROME ? { executablePath: process.env.CHROME } : {});
  for (const konto of ['voll', 'leer']) {
    const datei = path.join(os.tmpdir(), 'mxfn-' + konto + '.html');
    execFileSync('php', [path.join(__dirname, 'fortschritt-test.php'), datei].concat('leer' === konto ? ['leer'] : []));
    const html = fs.readFileSync(datei, 'utf8'); const karten = JSON.parse(fs.readFileSync(datei + '.json', 'utf8'));
    for (const breit of [false, true]) {
      const p = await b.newPage({ viewport: breit ? { width: 1280, height: 900 } : { width: 390, height: 844 } }); const n = konto + (breit ? ', Desktop' : ', Handy'); let posts = 0;
      p.on('pageerror', e => f.push(n + ': JS-Fehler: ' + e.message));
      await p.route('http://x.test/**', r => { const q = r.request(); if ('POST' === q.method()) { posts++; const m = /name="mxfn_k"\r\n\r\n(\w+)/.exec(q.postData() || ''); const k = m ? m[1] : ''; return r.fulfill({ contentType: 'application/json', body: JSON.stringify(karten[k] ? { success: true, data: { html: karten[k] } } : { success: false }) }); } return r.fulfill({ contentType: 'text/html', body: html }); });
      await p.goto('http://x.test/community/?ansicht=bereich'); await p.waitForTimeout(300);
      const offen = () => p.evaluate(() => { const o = document.querySelector('.mxfn-ov'); if (!o || 'none' === getComputedStyle(o).display) return ''; const x = document.querySelector('.mxfn-k.on'); return x ? x.getAttribute('data-k') : ''; });
      if ((await offen()) !== (breit ? 'tag' : '')) f.push(n + ': beim Öffnen ' + (breit ? 'muss rechts die erste Karte stehen' : 'darf keine Karte offen sein'));
      if (posts !== (breit ? 1 : 0)) f.push(n + ': beim Öffnen der Seite darf nur die sichtbare Karte geladen werden');
      for (const k of Object.keys(karten)) {
        await p.click('.mxfn-k[data-k="' + k + '"]'); await p.waitForTimeout(200); if ((await offen()) !== k) f.push(n + ': Karte ' + k + ' öffnet nicht');
        const m = await p.evaluate(() => { const s = document.querySelector('.mxfn-shb'), w = document.documentElement, r = s.getBoundingClientRect(); return { text: s.innerText.trim().length, ueber: w.scrollWidth > w.clientWidth + 1, raus: [...s.querySelectorAll('*')].filter(e => e.getBoundingClientRect().right > r.right + 2).length, farbe: getComputedStyle(document.querySelector('.mxfn-shk')).backgroundColor === getComputedStyle(document.querySelector('.mxfn-k.on')).borderTopColor }; });
        if (m.text < 20) f.push(n + ': Karte ' + k + ' ist leer'); if (m.ueber) f.push(n + ': Seite läuft bei ' + k + ' seitlich über'); if (m.raus) f.push(n + ': bei ' + k + ' ragt etwas rechts aus der Karte'); if (!m.farbe) f.push(n + ': Karte ' + k + ' hat nicht die Farbe ihrer Kachel');
        if (process.env.BILDER) await p.screenshot({ path: path.join(process.env.BILDER, konto + (breit ? '-desktop-' : '-handy-') + k + '.png') });
        if (!breit) { await p.click('.mxfn-x'); await p.waitForTimeout(80); if ((await offen()) !== '') f.push(n + ': Karte ' + k + ' schließt nicht'); }
      }
      // Reiter in Mein Tag & Serie
      await p.click('.mxfn-k[data-k="tag"]'); await p.waitForTimeout(150); await p.click('.mxfn-tabs button[data-t="alle"]');
      if (!(await p.evaluate(() => { const a = document.querySelector('.mxfn-tp[data-t="alle"]'), h = document.querySelector('.mxfn-tp[data-t="heute"]'); return a && !a.hidden && h.hidden; }))) f.push(n + ': Reiter Insgesamt wechselt nicht');
      if (posts > Object.keys(karten).length) f.push(n + ': eine schon geladene Karte wurde noch einmal geladen');
      await p.close();
    }
  }
  await b.close(); console.log(f.length ? 'FEHLER (' + f.length + '):\n - ' + f.join('\n - ') : 'ALLES OK (Mein Fortschritt im Browser)'); process.exit(f.length ? 1 : 0);
})();
