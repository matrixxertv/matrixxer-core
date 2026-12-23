// Browser-Prüfung: Nachtlabor-Seite und Traumdeutung mit Luna, Handy und Desktop (Stand 1.998.0).
// Aufruf: NODE_PATH=$(npm root -g) node tests/nachtlabor-heute-browser.js   (braucht Playwright und PHP; Bilder mit SHOTS=ordner)
const { chromium } = require('playwright'); const fs = require('fs'), os = require('os'), path = require('path');
const tmp = fs.mkdtempSync(path.join(os.tmpdir(), 'mxnn-')); require('child_process').execFileSync('php', [path.join(__dirname, 'nachtlabor-heute-seite.php'), tmp]);
const html = fs.readFileSync(path.join(tmp, 'page.html'), 'utf8'), SH = process.env.SHOTS || '', errs = []; let n = 0;
const chk = (c, t) => { n++; if (!c) errs.push(t); };
const TR = [...Array(26)].map((_, i) => ({ id: 100 - i, tag: i < 15 ? `2026-11-${String(28 - i).padStart(2, '0')}` : `2026-10-${String(40 - i).padStart(2, '0')}`, lab: 'Fr', em: '🌙', art: 'traum', artl: 'Traum', kl: 0, titel: i ? '' : 'Altes Haus', sn: 'Traum ' + i, nichts: false }));
(async () => {
  const b = await chromium.launch();
  for (const [name, w, h] of [['handy', 390, 844], ['desktop', 1366, 850]]) {
    const p = await (await b.newContext({ viewport: { width: w, height: h } })).newPage(), posts = [];
    p.on('pageerror', e => errs.push(name + ': ' + e.message));
    await p.route('http://x.test/**', async r => {
      const u = r.request().url(), d = r.request().postData() || '', g = k => { const m = d.match(new RegExp('name="' + k + '"\\r\\n\\r\\n([^\\r]*)')); return m ? m[1] : ''; }, ok = x => r.fulfill({ contentType: 'application/json', body: JSON.stringify({ success: true, data: x }) });
      if (u.endsWith('/page')) return r.fulfill({ contentType: 'text/html; charset=utf-8', body: html });
      if (g('action') === 'mxtd_frage') { posts.push({ ids: g('ids'), modus: g('modus'), q: g('q'), kurz: g('kurz') }); return ok({ job: 'j1' }); }
      if (g('action') === 'mxtd_ergebnis') return ok({ a: '**Teil 1**\nEine Antwort, die lang genug für den Melde-Knopf ist.', info: '', aid: 'x', html: '<details class="mxtd-an" data-id="x"><summary><b>D</b></summary></details>' });
      if (g('o') === 'liste') { if (g('nurids')) return ok({ ids: TR.map(x => x.id), total: 26 }); const o = +g('off'); return ok({ rows: TR.slice(o, o + 20), total: 26, more: o + 20 < 26, jahre: [2026], mon: { '2026-11': 15, '2026-10': 11 } }); }
      if (g('o') === 'tget') { const t = TR.find(x => String(x.id) === g('id')); return ok({ t: Object.assign({}, t, { voll: 'Nacht', text: 'Text. '.repeat(900), gf: [], bi: [], tz: [], orte: [], personen: [], info: [] }) }); }
      return ok({});
    });
    const antwort = async () => { await p.waitForTimeout(400); await p.waitForSelector('#mxtd .mxtd-a:not(.typ)', { timeout: 9000 }); }, s = async x => { if (SH) await p.screenshot({ path: path.join(SH, name + '-' + x + '.png') }); }, zu = async () => { if (name === 'handy') await p.click('.mxnn-sh .mxnn-x'); };
    await p.goto('http://x.test/page'); chk(await p.locator('.mxnn-pane').innerText() !== '', name + ': Nachtlabor zeigt Inhalt');
    await p.evaluate(() => document.querySelector('.mxnn-tabs [data-t=traeume]').click()); await p.waitForSelector('.mxnn-mh');
    chk((await p.locator('.mxnn-mh').allInnerTexts()).join('|').includes('Oktober 2026 · 11 Träume'), name + ': echte Zahl je Monat');
    chk(await p.locator('.mxnn-dkx').count() === 4 && await p.evaluate(() => document.documentElement.scrollWidth <= innerWidth), name + ': vier Wege, nichts ragt heraus'); await s('1');
    await p.click('text=✍️ Traum erzählen'); await p.fill('#mxtd-q', 'Ein Elefant'); await p.click('#mxtd-go'); await antwort();
    chk(posts[0].modus === 'traum' && posts[0].q === 'Ein Elefant', name + ': erzählter Traum geht direkt an Luna'); chk(await p.isVisible('#mxtd-kurz') && !(await p.isVisible('#mxtd-mo')), name + ': nach der Antwort Kurzfassung und Neue Deutung'); await s('2');
    await p.click('#mxtd-kurz'); await p.waitForTimeout(3600); chk(posts[1].kurz === '1', name + ': Kurzfassung'); await zu();
    await p.click('.mxnn-mh >> nth=0'); await p.click('.mxnn-tr >> nth=0'); await p.waitForSelector('.mxnn-dtbtn'); await p.waitForTimeout(400);
    chk(await p.evaluate(() => { const r = document.querySelector('.mxnn-dtbtn').getBoundingClientRect(); return r.bottom <= innerHeight; }), name + ': Deuten-Knopf ohne Scrollen sichtbar'); await s('3');
    await p.click('.mxnn-dtbtn'); await antwort(); chk(posts[2].ids === '100' && posts[2].q === '', name + ': genau dieser Traum, ein Tipp genügt'); await zu();
    await p.click('text=📖 Traum auswählen'); await p.click('text="Alle"'); await p.waitForTimeout(500); chk((await p.innerText('.mxnn-abi')).startsWith('26 '), name + ': Alle wählt wirklich alle');
    await p.evaluate(() => { const r = document.querySelectorAll('.mxnn-tr'); r[5].scrollIntoView({ block: 'center' }); }); await p.waitForTimeout(500);
    chk(await p.evaluate(() => { const r = document.querySelector('.mxnn-zbar').getBoundingClientRect(); return r.top > 0 && r.bottom <= innerHeight; }), name + ': Auswahl-Leiste bleibt sichtbar'); await s('4');
    await p.click('.mxnn-agl'); await antwort(); chk(posts[3].ids.split(',').length === 26, name + ': alle gewählten Träume werden gedeutet');
  }
  await b.close(); console.log(errs.length ? 'FEHLER:\n - ' + errs.join('\n - ') : `ALLES OK (${n} Prüfungen im Browser)`); process.exit(errs.length ? 1 : 0);
})();
