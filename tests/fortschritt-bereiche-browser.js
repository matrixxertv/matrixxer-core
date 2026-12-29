// Browser-Prüfung für „Mein Fortschritt in den Bereichen“ (seit 1.517.0): jede Zeile „Mein Fortschritt“ öffnet ihre Karte über der Seite (Handy von unten, Desktop in der Mitte),
// die Karte lädt erst beim Antippen, die Gestaltung nur einmal, nichts ragt aus Karte oder Seite, Schließen geht mit Knopf, Escape und Tipp daneben.
// Geprüft mit vollem und leerem Konto, auf hellem und dunklem Grund, mit einer vom Skript gezeichneten Zeile, Level neben dem Namen und der Wochenchallenge als Link.
// Aufruf: NODE_PATH=$(npm root -g) node tests/fortschritt-bereiche-browser.js   (braucht Playwright und PHP; Bilder mit BILDER=/ordner)
const { chromium } = require('playwright'); const { execFileSync } = require('child_process'); const path = require('path'); const os = require('os'); const fs = require('fs');
(async () => {
  const f = []; const b = await chromium.launch(process.env.CHROME ? { executablePath: process.env.CHROME } : {});
  for (const konto of ['voll', 'leer']) {
    const datei = path.join(os.tmpdir(), 'mxfnb-' + konto + '.html');
    execFileSync('php', [path.join(__dirname, 'fortschritt-test.php'), datei].concat('leer' === konto ? ['leer'] : []));
    const html = fs.readFileSync(datei + '.bereich.html', 'utf8'); const d = JSON.parse(fs.readFileSync(datei + '.bereich.json', 'utf8')); const karten = d.karten;
    for (const breit of [false, true]) {
      const p = await b.newPage({ viewport: breit ? { width: 1280, height: 900 } : { width: 390, height: 844 } }); const n = konto + (breit ? ', Desktop' : ', Handy'); let posts = 0, cssn = 0, weg = 0;
      p.on('pageerror', e => f.push(n + ': JS-Fehler: ' + e.message));
      await p.route('http://x.test/**', r => { const q = r.request(); if (/\/weg/.test(q.url())) { weg++; return r.fulfill({ contentType: 'text/html; charset=utf-8', body: 'weg' }); }
        if ('POST' === q.method()) { posts++; const pd = q.postData() || ''; const m = /name="mxfn_k"\r\n\r\n(\w+)/.exec(pd); const k = m ? m[1] : ''; const c = /name="c"\r\n\r\n1/.test(pd); if (c) cssn++;
          return r.fulfill({ contentType: 'application/json', body: JSON.stringify(karten[k] ? { success: true, data: c ? { html: karten[k], css: d.css } : { html: karten[k] } } : { success: false }) }); }
        return r.fulfill({ contentType: 'text/html; charset=utf-8', body: html }); });
      await p.goto('http://x.test/community/?ansicht=privat'); await p.waitForTimeout(300);
      const offen = () => p.evaluate(() => { const o = document.querySelector('.mxfg'); return !!o && !o.hidden && 'none' !== getComputedStyle(o).display; });
      if (await offen()) f.push(n + ': beim Öffnen der Seite darf keine Karte offen sein'); if (posts) f.push(n + ': beim Öffnen der Seite darf nichts geladen werden');
      const zeilen = await p.evaluate(() => { const w = document.documentElement; return { n: document.querySelectorAll('#hell .mxfn-ek').length, js: document.querySelectorAll('#rahmen .mxfn-ek.rd').length, ueber: w.scrollWidth > w.clientWidth + 1, hoch: [].map.call(document.querySelectorAll('.mxfn-ek'), x => Math.round(x.getBoundingClientRect().height)), raus: [].some.call(document.querySelectorAll('.mxfn-ek *'), x => { const r = x.getBoundingClientRect(), q = x.closest('.mxfn-ek').getBoundingClientRect(); return r.width > 0 && (r.right > q.right + 1 || r.left < q.left - 1); }) }; });
      if (zeilen.n !== Object.keys(karten).length) f.push(n + ': es fehlen Zeilen (' + zeilen.n + ' von ' + Object.keys(karten).length + ')'); if (1 !== zeilen.js) f.push(n + ': die vom Skript gezeichnete Zeile fehlt');
      if (zeilen.ueber) f.push(n + ': die Seite läuft seitlich über'); if (zeilen.raus) f.push(n + ': in einer Zeile ragt etwas heraus'); if (zeilen.hoch.some(h => h < 44 || h > 90)) f.push(n + ': eine Zeile ist zu niedrig oder zu hoch: ' + zeilen.hoch.join(','));
      if (process.env.BILDER) await p.screenshot({ path: path.join(process.env.BILDER, 'b-' + konto + (breit ? '-desktop' : '-handy') + '-zeilen.png'), fullPage: true });
      for (const k of Object.keys(karten)) {
        await p.click('#hell .mxfn-ek[data-mxfn="' + k + '"]'); await p.waitForTimeout(200); if (!(await offen())) { f.push(n + ': Karte ' + k + ' öffnet nicht'); continue; }
        const m = await p.evaluate(() => { const s = document.querySelector('.mxfg-b'), h = document.querySelector('.mxfg-sh'), w = document.documentElement, r = s.getBoundingClientRect(), hr = h.getBoundingClientRect(); return { text: s.innerText.trim().length, tt: document.getElementById('mxfg-tt').textContent, ueber: w.scrollWidth > w.clientWidth + 1, raus: [].some.call(s.querySelectorAll('*'), x => { const q = x.getBoundingClientRect(); return q.width > 0 && q.right > r.right + 1 && !x.closest('.mxfn-tw,.mxfn-sc,table'); }), imBild: hr.top >= 0 && hr.bottom <= innerHeight + 1 && hr.left >= 0 && hr.right <= innerWidth + 1, x: !!document.querySelector('.mxfg-x') && document.querySelector('.mxfg-x').getBoundingClientRect().width >= 40, c: h.style.getPropertyValue('--c') }; });
        if (m.text < 20) f.push(n + ': Karte ' + k + ' ist leer'); if (!m.tt) f.push(n + ': Karte ' + k + ' hat keinen Titel'); if (m.ueber) f.push(n + ': Seite läuft bei ' + k + ' seitlich über'); if (m.raus) f.push(n + ': bei ' + k + ' ragt etwas rechts aus der Karte'); if (!m.imBild) f.push(n + ': Karte ' + k + ' passt nicht ins Bild'); if (!m.x) f.push(n + ': Karte ' + k + ' hat keinen Schließen-Knopf'); if (!/^#[0-9a-f]{6}$/i.test(m.c)) f.push(n + ': Karte ' + k + ' hat keine Farbe');
        if (process.env.BILDER && ['tag', 'nacht', 'level', 'logbuch'].includes(k)) await p.screenshot({ path: path.join(process.env.BILDER, 'b-' + konto + (breit ? '-desktop-' : '-handy-') + k + '.png') });
        await p.click('.mxfg-x'); await p.waitForTimeout(80); if (await offen()) f.push(n + ': Karte ' + k + ' schließt nicht');
      }
      if (1 !== cssn) f.push(n + ': die Gestaltung der Karten darf nur einmal geladen werden (' + cssn + ')'); if (posts !== Object.keys(karten).length) f.push(n + ': jede Karte darf nur einmal geladen werden');
      // Dieselbe Karte ein zweites Mal: kommt aus dem Speicher
      await p.click('#hell .mxfn-ek[data-mxfn="tag"]'); await p.waitForTimeout(120); if (posts !== Object.keys(karten).length) f.push(n + ': eine schon geladene Karte darf nicht noch einmal geladen werden');
      if ('voll' === konto) {
        // Meine Woche: ein Bereich in der Liste öffnet seine Karte in derselben Karte
        const geh = await p.$('.mxfg-b [data-geh]'); if (geh) { const z = await geh.getAttribute('data-geh'); await geh.click(); await p.waitForTimeout(200); const t = await p.evaluate(() => document.getElementById('mxfg-tt').textContent); if (!(await offen()) || !t) f.push(n + ': Tipp auf einen Satz in Meine Woche öffnet die Karte ' + z + ' nicht'); } else f.push(n + ': Meine Woche hat keine Sätze zum Antippen');
        // Reiter: Zusammenhänge zeigt nur seinen Inhalt
        await p.keyboard.press('Escape'); await p.waitForTimeout(80); if (await offen()) f.push(n + ': Escape schließt die Karte nicht');
        await p.click('#hell .mxfn-ek[data-mxfn="logbuch"]'); await p.waitForTimeout(150); const tb = await p.$('.mxfg-b .mxfn-tabs button[data-t="z"]');
        if (tb) { await tb.click(); await p.waitForTimeout(80); const s = await p.evaluate(() => [].map.call(document.querySelectorAll('.mxfg-b .mxfn-tp'), x => x.getAttribute('data-t') + ':' + (x.hidden ? 0 : 1)).join(',')); if (!/z:1/.test(s) || /u:1/.test(s)) f.push(n + ': Reiter Zusammenhänge schaltet nicht um (' + s + ')'); } else f.push(n + ': Karte Logbuch hat keinen Reiter Zusammenhänge');
        // Tipp neben die Karte schließt
        await p.mouse.click(5, 5); await p.waitForTimeout(80); if (await offen()) f.push(n + ': Tipp neben die Karte schließt sie nicht');
      } else { await p.keyboard.press('Escape'); await p.waitForTimeout(80); }
      // Vom Skript gezeichnete Zeile: Karte in der Farbe des Bereichs
      await p.click('#rahmen .mxfn-ek'); await p.waitForTimeout(150); const fc = await p.evaluate(() => document.querySelector('.mxfg-sh').style.getPropertyValue('--c')); if (!(await offen()) || '#4f9a45' !== fc) f.push(n + ': die Karte übernimmt die Farbe des Bereichs nicht (' + fc + ')');
      await p.keyboard.press('Escape'); await p.waitForTimeout(80);
      // Level neben dem Namen, Zähler auf dunklem Grund, Wochenchallenge als Link (bleibt auf der Seite), unbekannter Schlüssel folgt dem Link
      for (const s of ['#lv', '#dunkel .mxfn-ek.dk']) { await p.click(s); await p.waitForTimeout(150); if (!(await offen())) f.push(n + ': ' + s + ' öffnet keine Karte'); await p.keyboard.press('Escape'); await p.waitForTimeout(80); }
      if (karten.challenge) { await p.click('#ch'); await p.waitForTimeout(200); if (!(await offen()) || weg) f.push(n + ': die Wochenchallenge muss ihre Karte öffnen und auf der Seite bleiben'); if (process.env.BILDER) await p.screenshot({ path: path.join(process.env.BILDER, 'challenge-' + n.replace(/\W+/g, '-') + '.png') }); if (await p.$('.mxfg .mxfn-mit')) { await p.click('.mxfg .mxfn-mit'); await p.waitForTimeout(100); if (await offen()) f.push(n + ': „Jetzt mitmachen“ muss die Karte schließen'); } await p.keyboard.press('Escape'); await p.waitForTimeout(80); }
      await p.click('#fremd'); await p.waitForTimeout(100); if (await offen()) f.push(n + ': ein unbekannter Schlüssel darf keine Karte öffnen');
      await p.close();
    }
    // Alter Link: ?mxfn=nacht öffnet die Karte von selbst
    const p2 = await b.newPage({ viewport: { width: 390, height: 844 } }); p2.on('pageerror', e => f.push(konto + ': JS-Fehler: ' + e.message));
    await p2.route('http://x.test/**', r => 'POST' === r.request().method() ? r.fulfill({ contentType: 'application/json', body: JSON.stringify({ success: true, data: { html: karten.nacht || karten.tag, css: d.css } }) }) : r.fulfill({ contentType: 'text/html; charset=utf-8', body: html }));
    await p2.goto('http://x.test/community/?ansicht=nachtlabor&mxfn=' + (karten.nacht ? 'nacht' : 'tag')); await p2.waitForTimeout(700);
    if (!(await p2.evaluate(() => { const o = document.querySelector('.mxfg'); return !!o && !o.hidden; }))) f.push(konto + ': ein alter Link mit ?mxfn= öffnet die Karte nicht von selbst'); await p2.close();
  }
  await b.close();
  console.log(f.length ? 'FEHLER (' + f.length + '):\n - ' + f.join('\n - ') : 'ALLES OK (Mein Fortschritt in den Bereichen, Browser)'); process.exit(f.length ? 1 : 0);
})();
