// Browser-Prüfung: neues „Heute“ im Nachtlabor (Fokus, Nacht-Kreis, Experiment, Intention, Wecker, Hypnose als Karte), Handy und Desktop.
// Aufruf: NODE_PATH=$(npm root -g) node tests/nachtlabor-heute-browser.js   (braucht Playwright und PHP; Bilder mit SHOTS=ordner)
const { chromium } = require('playwright'); const fs = require('fs'); const os = require('os'); const path = require('path');
const tmp = fs.mkdtempSync(path.join(os.tmpdir(), 'mxnn-')); require('child_process').execFileSync('php', [path.join(__dirname, 'nachtlabor-heute-seite.php'), tmp]);
const html = fs.readFileSync(path.join(tmp, 'page.html'), 'utf8'), hyp = fs.readFileSync(path.join(tmp, 'hyp.html'), 'utf8'), SH = process.env.SHOTS || '';
const cfg = JSON.parse(html.match(/data-c="([^"]*)"/)[1].replace(/&quot;/g, '"').replace(/&amp;/g, '&').replace(/&#039;/g, "'").replace(/&lt;/g, '<').replace(/&gt;/g, '>'));
(async () => {
  const b = await chromium.launch(); const errs = [];
  const run = async (name, vp, ph, steps) => {
    const ctx = await b.newContext({ viewport: vp, deviceScaleFactor: 1 }); const p = await ctx.newPage(); let H = JSON.parse(JSON.stringify(cfg.h)); H.ph = ph === 'nacht' ? 'abend' : ph; H.ph2 = ph; const posts = [];
    p.on('pageerror', e => errs.push(name + ': ' + e.message)); p.on('console', m => { if (m.type() === 'error') errs.push(name + ' console: ' + m.text()); });
    await p.route('http://x.test/page', r => r.fulfill({ contentType: 'text/html; charset=utf-8', body: html.replace(/data-c="[^"]*"/, 'data-c="' + JSON.stringify(Object.assign({}, cfg, { h: H })).replace(/&/g, '&amp;').replace(/"/g, '&quot;') + '"') }));
    await p.route('http://x.test/ajax', async r => {
      const d = r.request().postData() || ''; const g = k => { const m = d.match(new RegExp('name="' + k + '"\\r\\n\\r\\n([^\\r]*)')); return m ? m[1] : ''; }; const o = g('o'); posts.push(o + ':' + g('v') + g('an'));
      if (o === 'hyp') return r.fulfill({ contentType: 'application/json', body: JSON.stringify({ success: true, data: { html: hyp } }) });
      if (o === 'fokus') { H.x.f = g('v'); H.x.tid = cfg.te[H.x.f][0].id; H.x.n = 0; H.x.an = false; }
      if (o === 'tech') { H.x.tid = g('v'); H.x.n = 0; H.x.an = false; }
      if (o === 'exp') { const an = g('an') === '1'; if (g('mi') === '1') H.x.mi = an; else H.x.an = an; H.x.n += an ? 1 : -1; }
      if (o === 'wach') H.x.wach = g('an') === '1';
      if (o === 'int') H.int = { art: g('vart'), text: g('vtext') };
      if (o === 'bett') return r.fulfill({ contentType: 'application/json', body: JSON.stringify({ success: true, data: {} }) });
      r.fulfill({ contentType: 'application/json', body: JSON.stringify({ success: true, data: { h: H } }) });
    });
    await p.route('http://x.test/academy', r => r.fulfill({ contentType: 'text/html', body: 'academy' }));
    await p.goto('http://x.test/page'); await p.waitForSelector('.mxnn-h2, .mxnn-nk');
    await steps(p, async n => { await p.waitForTimeout(250); if (SH) await p.screenshot({ path: path.join(SH, name + '-' + n + '.png'), fullPage: true }); }, posts, () => H);
    await ctx.close();
  };
  const M = { width: 390, height: 844 }, D = { width: 1280, height: 860 };
  const chk = (c, t) => { if (!c) errs.push('PRÜFUNG: ' + t); };
  await run('m-abend', M, 'abend', async (p, s, posts) => {
    await s('1');
    chk(await p.locator('.mxnn-jd .mxnn-kt span').first().textContent() === 'Jetzt dran: 🌆 Abend', 'Titel Abend');
    chk((await p.locator('.mxnn-exs').textContent()).includes('Nacht 3 von 14'), 'Nacht 3 von 14: ' + await p.locator('.mxnn-exs').textContent());
    await p.click('.mxnn-ja'); await p.waitForSelector('.mxnn-ja.on'); chk(posts.includes('exp:1'), 'exp gesendet');
    await p.click('text=So geht\'s'); await p.waitForSelector('.mxnn-sh'); await s('2-sogehts'); await p.click('.mxnn-sh .mxnn-pr'); await p.waitForSelector('.mxnn-sh', { state: 'detached' });
    await p.click('text=Andere Technik'); await p.waitForSelector('.mxnn-tq'); chk(await p.locator('.mxnn-tq').count() === 10, '10 Techniken: ' + await p.locator('.mxnn-tq').count()); await s('3-liste');
    await p.locator('.mxnn-tq').nth(3).click(); await p.waitForSelector('.mxnn-sh .mxnn-pr'); await p.click('.mxnn-sh .mxnn-pr'); await p.waitForSelector('.mxnn-sh', { state: 'detached' });
    chk((await p.locator('.mxnn-exn').textContent()).includes('SSILD'), 'Technik gewechselt: ' + await p.locator('.mxnn-exn').textContent());
    chk(await p.evaluate(() => !document.documentElement.classList.contains('mxnn-lock')), 'Sperre nach Fenster weg');
    await p.click('.mxnn-vi .mxnn-gh'); await s('4-intention'); await p.locator('.mxnn-jd .mxnn-chip', { hasText: 'Astralreise' }).click(); await p.locator('.mxnn-jd .mxnn-opt').first().click(); await p.waitForSelector('.mxnn-vi');
    chk((await p.locator('.mxnn-vi b').textContent()).includes('Körper schläft'), 'Intention Astral gespeichert');
    await p.locator('.mxnn-wk .mxnn-chip').click(); await p.locator('.mxnn-g33 .mxnn-opt', { hasText: '22:00' }).click(); chk((await p.locator('.mxnn-wk small').textContent()).includes('02:45'), 'Wecker neu: ' + await p.locator('.mxnn-wk small').textContent());
    await p.locator('.mxnn-wk .mxnn-chip').click();
    await p.locator('.mxnn-plus', { hasText: 'Hypnose' }).click(); await p.waitForSelector('.mxnn-sh #mxe-start'); await s('5-hypnose');
    chk(await p.locator('.mxnn-sh select[name=modus]').inputValue() === 'abend' && await p.locator('.mxnn-sh select[name=dauer]').inputValue() === '10', 'Hypnose Abend voreingestellt');
    chk((await p.locator('#mxe-satz').inputValue()).includes('Körper schläft'), 'Hypnose nimmt die Intention: ' + await p.locator('#mxe-satz').inputValue());
    chk(await p.evaluate(() => document.getElementById('mxe-buehne').parentNode.className === 'mxnn-sh'), 'Bühne hängt am Fenster');
    await p.click('#mxe-start'); await p.waitForTimeout(700); chk(await p.evaluate(() => { const b = document.getElementById('mxe-buehne'), r = b.getBoundingClientRect(); return b.classList.contains('an') && r.width >= innerWidth && r.height >= innerHeight && document.elementFromPoint(innerWidth / 2, innerHeight / 2).closest('#mxe-buehne') !== null; }), 'Hypnose läuft im Vollbild über dem Fenster');
    await p.click('#mxe-x'); await p.waitForTimeout(300); await p.click('.mxnn-sh .mxnn-x'); await p.waitForSelector('.mxnn-sh', { state: 'detached' }); chk(await p.locator('#mxe-buehne').count() === 0, 'Bühne nach Schließen weg');
    await p.waitForTimeout(1200); chk(posts.includes('heute:'), 'Stand nach Hypnose neu geladen');
    await p.locator('.mxnn-row').first().click(); await p.waitForTimeout(500); await s('7-morgen');
    await p.locator('.mxnn-stn').nth(1).click(); await s('8-tag'); await p.locator('.mxnn-stn').nth(3).click(); await s('9-nacht');
    await p.locator('.mxnn-plus', { hasText: 'Traumfenster' }).click(); await p.waitForSelector('.mxnn-stn.ok >> text=Nacht');
    await p.locator('.mxnn-fk').nth(3).click(); await p.waitForSelector('.mxnn-fk.on >> text=Astral'); await p.locator('.mxnn-stn').nth(1).click(); await s('10-astral-tag');
    chk(await p.locator('.mxnn-ex').count() === 1 && (await p.locator('.mxnn-ex .mxnn-lb2').textContent()).includes('Mittagsruhe'), 'Astral: Experiment mittags');
    chk(await p.evaluate(() => document.documentElement.scrollWidth <= innerWidth), 'Handy: nichts ragt über den Rand');
  });
  for (const ph of ['morgen', 'tag', 'abend', 'nacht']) await run('d-' + ph, D, ph, async (p, s) => { await s('1'); chk(await p.evaluate(() => document.documentElement.scrollWidth <= innerWidth), 'Desktop ' + ph + ': Breite'); });
  await run('m-morgen', M, 'morgen', async (p, s) => { await s('1'); });
  await b.close(); console.log(errs.length ? errs.length + ' FEHLER:\n - ' + errs.join('\n - ') : 'ALLES OK (Nachtlabor Heute im Browser)'); process.exit(errs.length ? 1 : 0);
})();
