// Browser-Prüfung: neues Nachtlabor, Handy und Desktop. Heute (Fokus, Nacht-Kreis, Experiment, Intention, Wecker, Hypnose als Karte)
// Träume (Umschalter Liste/Atlas, Filter, ein Formular mit allen Angaben, Protokoll für Astral und Hypnagog, Tag und Zeit ändern)
// und Mein Weg (vier Wege mit Stufen, 28 Nächte, Zahlen, welche Technik wirkt).
// Aufruf: NODE_PATH=$(npm root -g) node tests/nachtlabor-heute-browser.js   (braucht Playwright und PHP; Bilder mit SHOTS=ordner)
const { chromium } = require('playwright'); const fs = require('fs'); const os = require('os'); const path = require('path');
const tmp = fs.mkdtempSync(path.join(os.tmpdir(), 'mxnn-')); require('child_process').execFileSync('php', [path.join(__dirname, 'nachtlabor-heute-seite.php'), tmp]);
const html = fs.readFileSync(path.join(tmp, 'page.html'), 'utf8'), hyp = fs.readFileSync(path.join(tmp, 'hyp.html'), 'utf8'), WEG = JSON.parse(fs.readFileSync(path.join(tmp, 'weg.json'), 'utf8')), SH = process.env.SHOTS || '';
const cfg = JSON.parse(html.match(/data-c="([^"]*)"/)[1].replace(/&quot;/g, '"').replace(/&amp;/g, '&').replace(/&#039;/g, "'").replace(/&lt;/g, '<').replace(/&gt;/g, '>'));
const TR = [{ id: 7, tag: '2026-11-13', lab: 'Fr, 13.11.', em: '🌙', art: 'traum', artl: 'Traum', kl: 3, titel: '', sn: 'Ich laufe durch ein altes Haus, überall steht Wasser.', nichts: false },
  { id: 6, tag: '2026-11-12', lab: 'Do, 12.11. · Mittagsschlaf', em: '🚀', art: 'astral_v', artl: 'Astral-Übung', kl: 0, titel: 'Schwere und Vibrationen', sn: 'Nach zehn Minuten wurde der Körper schwer.', nichts: false },
  { id: 5, tag: '2026-11-10', lab: 'Di, 10.11.', em: '✨', art: 'klar', artl: 'Klartraum', kl: 5, titel: 'Fliegen über dem Meer', sn: 'Ich merke, dass ich träume, und hebe ab.', nichts: false }];
const voll = t => Object.assign({}, t, { voll: 'Nacht auf den ' + t.tag, text: t.sn, gf: ['ruhe'], bi: [], tz: [], orte: [], personen: [], url: '#alt', vi: null, fig: '', wann: t.id === 6 ? 'mittag' : 'nacht', uhr: t.id === 6 ? '13:30' : '', int: 2, si: [], zfrei: 'Der Boden war weich',
  ess: 'PsychicPower', ew: { bilder: '', duft: '', ton: 'Rauschen', gefuehl: '' }, pr: t.id === 6 ? ['a_schwere', 'a_vibration'] : [], tk: t.id === 6 ? 'seil' : '', sl: { dauer: '7' }, tei: [0, 1], info: t.id === 6 ? [['Erlebt', 'Schwere, Wärme, Kribbeln, Vibrationen'], ['Technik', 'Seil']] : [['Gefühle', 'Ruhe']] });
(async () => {
  const b = await chromium.launch(); const errs = [];
  const run = async (name, vp, ph, steps, noDeu) => {
    const ctx = await b.newContext({ viewport: vp, deviceScaleFactor: 1 }); const p = await ctx.newPage(); let H = JSON.parse(JSON.stringify(cfg.h)); H.ph = ph === 'nacht' ? 'abend' : ph; H.ph2 = ph; const posts = []; let last = null;
    p.on('pageerror', e => errs.push(name + ': ' + e.message)); p.on('console', m => { if (m.type() === 'error') errs.push(name + ' console: ' + m.text()); });
    await p.route('http://x.test/page', r => r.fulfill({ contentType: 'text/html; charset=utf-8', body: (noDeu ? html.replace('id="mxnn-deu"', 'id="mxnn-deux"') : html).replace(/data-c="[^"]*"/, 'data-c="' + JSON.stringify(Object.assign({}, cfg, { h: H })).replace(/&/g, '&amp;').replace(/"/g, '&quot;') + '"') }));
    await p.route('http://x.test/ajax', async r => {
      const d = r.request().postData() || ''; const g = k => { const m = d.match(new RegExp('name="' + k.replace(/[\[\]]/g, '\\$&') + '"\\r\\n\\r\\n([^\\r]*)')); return m ? m[1] : ''; }; const o = g('o'); posts.push(o + ':' + g('v') + g('an'));
      const alleF = n => [...d.matchAll(new RegExp('name="' + n.replace(/[\[\]]/g, '\\$&') + '"\\r\\n\\r\\n([^\\r]*)', 'g'))].map(m => m[1]); if (o === 'tsave') last = { o, g, alleF };
      if (o === 'weg') return r.fulfill({ contentType: 'application/json', body: JSON.stringify({ success: true, data: { weg: WEG } }) });
      if (o === 'liste') { let rows = TR.slice(); if (g('art') === 'astral') rows = rows.filter(x => x.art.indexOf('astral') === 0); if (g('q')) rows = rows.filter(x => (x.sn + x.titel).toLowerCase().includes(g('q').toLowerCase())); return r.fulfill({ contentType: 'application/json', body: JSON.stringify({ success: true, data: { rows, total: rows.length, more: false, jahre: [2026, 2025] } }) }); }
      if (o === 'atlas') return r.fulfill({ contentType: 'application/json', body: JSON.stringify({ success: true, data: { atl: { zeichen: [['Wasser', 4]], orte: [['Altes Haus', 3], ['Meer', 2]], personen: [['Oma', 2]], gefuehle: [['Ruhe', 5]], bilder: [], n: 9 } } }) });
      if (o === 'tget') { const t = TR.find(x => String(x.id) === g('id')); return r.fulfill({ contentType: 'application/json', body: JSON.stringify(t ? { success: true, data: { t: voll(t) } } : { success: false, data: 'Der Traum wurde nicht gefunden.' }) }); }
      if (o === 'tsave') return r.fulfill({ contentType: 'application/json', body: JSON.stringify({ success: true, data: { id: 9, h: H } }) });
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
    await steps(p, async n => { await p.waitForTimeout(250); if (SH) await p.screenshot({ path: path.join(SH, name + '-' + n + '.png'), fullPage: true }); }, posts, () => last);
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
    await p.locator('.mxnn-wk .mxnn-chip').click(); await p.locator('.mxnn-g33 .mxnn-opt', { hasText: '22:00' }).click(); chk((await p.locator('.mxnn-wk b').textContent()).includes('02:45'), 'Wecker neu: ' + await p.locator('.mxnn-wk b').textContent());
    await p.locator('.mxnn-wk .mxnn-chip').click();
    chk(await p.locator('.mxnn-ah .mxnn-hb').count() === 2 && await p.locator('.mxnn-row').count() === 0, 'Hypnose-Karte mit zwei Knöpfen, keine wechselnde Liste darunter');
    await p.locator('.mxnn-hb', { hasText: 'Abends' }).click(); await p.waitForSelector('.mxnn-sh #mxe-start'); await s('5-hypnose');
    chk(await p.locator('.mxnn-sh select[name=modus]').inputValue() === 'abend' && await p.locator('.mxnn-sh select[name=dauer]').inputValue() === '10', 'Hypnose Abend voreingestellt');
    chk((await p.locator('#mxe-satz').inputValue()).includes('Körper schläft'), 'Hypnose nimmt die Intention: ' + await p.locator('#mxe-satz').inputValue());
    chk(await p.evaluate(() => document.getElementById('mxe-buehne').parentNode.className === 'mxnn-sh'), 'Bühne hängt am Fenster');
    await p.click('#mxe-start'); await p.waitForTimeout(700); chk(await p.evaluate(() => { const b = document.getElementById('mxe-buehne'), r = b.getBoundingClientRect(); return b.classList.contains('an') && r.width >= innerWidth && r.height >= innerHeight && document.elementFromPoint(innerWidth / 2, innerHeight / 2).closest('#mxe-buehne') !== null; }), 'Hypnose läuft im Vollbild über dem Fenster');
    await p.click('#mxe-x'); await p.waitForTimeout(300); await p.click('.mxnn-sh .mxnn-x'); await p.waitForSelector('.mxnn-sh', { state: 'detached' }); chk(await p.locator('#mxe-buehne').count() === 0, 'Bühne nach Schließen weg');
    await p.waitForTimeout(1200); chk(posts.includes('heute:'), 'Stand nach Hypnose neu geladen');
    const oben = () => p.evaluate(() => ['.mxnn-af', '.mxnn-ak'].map(c => Math.round(document.querySelector(c).getBoundingClientRect().top + scrollY)).join(',') + '|' + [...document.querySelectorAll('.mxnn-h2 > *')].map(x => x.className.split(' ')[1]).join(','));
    const o1 = await oben(); await p.locator('.mxnn-stn').nth(0).click(); await p.waitForTimeout(300); await s('7-morgen');
    chk(await oben() === o1 && o1.endsWith('mxnn-ak,mxnn-zb,mxnn-af,mxnn-aj,mxnn-ah'), 'Beim Umschalten bleiben Nacht-Kreis ganz oben, + Traum, Fokus, Tageszeit-Karte und Hypnose unten stehen: ' + o1 + ' / ' + await oben());
    chk(await p.locator('.mxnn-jb > .mxnn-bx').count() === 2 && (await p.locator('.mxnn-jb .mxnn-bt').allTextContents()).join('|') === '📓 Traum festhalten|🔎 Rückblick auf die Nacht', 'Morgen: zwei Blöcke: ' + (await p.locator('.mxnn-jb .mxnn-bt').allTextContents()).join('|'));
    await p.locator('.mxnn-stn').nth(1).click(); await s('8-tag'); const tagKl = (await p.locator('.mxnn-jb .mxnn-bt').allTextContents()).join('|');
    chk(await p.locator('.mxnn-kh').count() === 1, 'Hinweis unter dem Nacht-Kreis'); chk(await p.locator('.mxnn-af .mxnn-zk').count() === 1, 'Traumzeichen-Knopf in Mein Fokus'); await p.locator('.mxnn-zk').click(); await p.waitForSelector('.mxnn-sh .mxnn-in'); chk((await p.locator('.mxnn-sh').textContent()).includes('Meine Traumzeichen'), 'Traumzeichen-Liste öffnet'); await p.click('.mxnn-sh .mxnn-x'); await p.waitForSelector('.mxnn-sh', { state: 'detached' });
    await p.locator('.mxnn-stn').nth(3).click(); await s('9-nacht'); chk(await p.locator('.mxnn-jb > .mxnn-bx').count() === 3, 'Nacht: drei Blöcke');
    await p.locator('.mxnn-plus', { hasText: 'Traumfenster' }).click(); await p.waitForSelector('.mxnn-stn.ok >> text=Nacht');
    await p.locator('.mxnn-fk').nth(3).click(); await p.waitForSelector('.mxnn-fk.on >> text=Astral'); await p.locator('.mxnn-stn').nth(1).click(); await s('10-astral-tag');
    chk(await p.locator('.mxnn-ex').count() === 1 && (await p.locator('.mxnn-jb .mxnn-bt').allTextContents()).join('|') === tagKl && tagKl === '☀️ Wach üben|💤 Mittagsschlaf|🧪 Experiment in der Mittagsruhe', 'Tag ist bei jedem Fokus gleich aufgebaut: ' + tagKl);
    await p.locator('.mxnn-fk').nth(0).click(); await p.waitForSelector('.mxnn-fk.on >> text=Erinnern'); chk((await p.locator('.mxnn-jb .mxnn-bt').allTextContents()).join('|') === tagKl && (await p.locator('.mxnn-exn').textContent()) === 'Still liegen bleiben', 'Fokus Erinnern: gleicher Aufbau, andere Technik');
    await p.locator('.mxnn-stn').nth(2).click(); chk(await p.locator('.mxnn-jb > .mxnn-bx').count() === 3, 'Abend bei Erinnern: drei Blöcke');
    chk(await p.evaluate(() => document.documentElement.scrollWidth <= innerWidth), 'Handy: nichts ragt über den Rand');
  });
  for (const ph of ['morgen', 'tag', 'abend', 'nacht']) await run('d-' + ph, D, ph, async (p, s) => { await s('1'); chk(await p.evaluate(() => document.documentElement.scrollWidth <= innerWidth), 'Desktop ' + ph + ': Breite');
    chk(await p.evaluate(() => { const r = c => document.querySelector(c).getBoundingClientRect(); const a = r('.mxnn-af'), k = r('.mxnn-ak'), h = r('.mxnn-ah'), j = r('.mxnn-aj'); return Math.abs(a.top - k.top) < 2 && Math.abs(k.top - h.top) < 2 && Math.abs(a.height - k.height) < 2 && Math.abs(k.height - h.height) < 2 && j.top > a.bottom && Math.abs(j.left - a.left) < 2 && Math.abs(j.right - h.right) < 2; }), 'Desktop ' + ph + ': Fokus, Nacht-Kreis, Hypnose gleich hoch in einer Reihe, Karte darunter in voller Breite'); });
  await run('m-morgen', M, 'morgen', async (p, s) => { await s('1'); });
  // Ohne Admin-Zugang (keine Deutung auf der Seite): Karte steht oben, sagt Bald verfügbar und öffnet nur einen Hinweis
  await run('m-bald', M, 'abend', async (p, s) => {
    await p.locator('.mxnn-tabs button', { hasText: 'Träume' }).click(); await p.waitForSelector('.mxnn-liste .mxnn-tr'); await s('1');
    chk(await p.locator('.mxnn-deub small').textContent() === 'Bald verfügbar' && await p.locator('.mxnn-deub.mxnn-soon').count() === 1, 'Ohne Deutung steht dort Bald verfügbar');
    await p.click('.mxnn-deub'); await p.waitForSelector('.mxnn-sh'); chk((await p.locator('.mxnn-sh').textContent()).includes('Hier kannst du bald') && await p.locator('.mxnn-sh #mxtd-q').count() === 0, 'Klick zeigt den Hinweis, keine Deutung'); await s('2');
  }, true);
  await run('m-traeume', M, 'abend', async (p, s, posts, last) => {
    await p.locator('.mxnn-tabs button', { hasText: 'Träume' }).click(); await p.waitForSelector('.mxnn-liste .mxnn-tr'); await s('1');
    chk(await p.locator('.mxnn-seg').count() === 0 && await p.locator('.mxnn-liste .mxnn-tr').count() === 3 && (await p.locator('.mxnn-tabs button.on').textContent()) === 'Träume & Deutung', 'Kein Umschalter mehr, drei Träume, Reiter heißt Träume & Deutung');
    chk(await p.evaluate(() => { const k = [...document.getElementById('mxnn-pane').children].map(x => x.className.split(' ')[0]); return k.join(','); }) === 'mxnn-deub,mxnn-such,mxnn-dz,mxnn-md,mxnn-lk', 'Reihenfolge: Deutung ganz oben, Suche, Zeitraum und Art als Auswahlfelder, Liste, Verweis: ' + await p.evaluate(() => [...document.getElementById('mxnn-pane').children].map(x => x.className.split(' ')[0]).join(',')));
    await p.click('.mxnn-deub'); await p.waitForSelector('.mxnn-sh #mxtd-q'); await s('1b-deutung'); await p.click('.mxnn-sh .mxnn-x'); await p.waitForSelector('.mxnn-sh', { state: 'detached' });
    await p.click('.mxnn-deub'); await p.waitForSelector('.mxnn-sh #mxtd-q'); chk(await p.locator('#mxtd-q').count() === 1, 'Deutung öffnet am Handy als Karte, auch ein zweites Mal'); await p.click('.mxnn-sh .mxnn-x'); await p.waitForSelector('.mxnn-sh', { state: 'detached' });
    chk(await p.locator('#mxnn-pane select.mxnn-sel').count() === 4 && (await p.locator('#mxnn-pane select.mxnn-sel').first().locator('option').count()) === 3 && (await p.locator('#mxnn-pane select.mxnn-sel').nth(3).locator('option').count()) === 6, 'Jahr, Monat, Woche mit Jahren und Art mit sechs Einträgen');
    chk((await p.locator('a.mxnn-lk').getAttribute('href')).includes('settings') , 'Verweis zu Import und Export in den Settings');
    await p.click('.mxnn-such .mxnn-pr'); await p.waitForSelector('.mxnn-sh .mxnn-ft'); chk(await p.locator('.mxnn-sh .mxnn-prb').count() === 0 && await p.locator('.mxnn-ft .mxnn-fz').count() === 4 && (await p.locator('.mxnn-fz.on b').textContent()) === 'Traum', 'Formular: vier Bereiche, Traum zuerst, kein Protokoll beim normalen Traum');
    chk((await p.locator('.mxnn-fs .mxnn-bt').allTextContents()).join('|') === '🗓️ Wann war es?|📓 Was ist noch da?|🌙 Was war es?', 'Bereich Traum: drei Gruppen: ' + (await p.locator('.mxnn-fs .mxnn-bt').allTextContents()).join('|'));
    chk(await p.evaluate(() => new Set([...document.querySelectorAll('.mxnn-fz')].map(x => Math.round(x.getBoundingClientRect().width) + 'x' + Math.round(x.getBoundingClientRect().height))).size === 1), 'Die vier Kacheln im Formular sind gleich groß');
    await p.locator('.mxnn-sh .mxnn-chip', { hasText: 'Astral-Übung' }).click(); await p.waitForSelector('.mxnn-sh .mxnn-prb'); chk(await p.locator('.mxnn-prb .mxnn-ch').first().locator('.mxnn-chip').count() === 5, 'Astral-Protokoll mit fünf Stufen');
    await p.locator('.mxnn-prb .mxnn-chip', { hasText: 'Schwere' }).click(); await p.locator('.mxnn-prb .mxnn-chip', { hasText: 'Vibrationen' }).click();
    await p.locator('.mxnn-sh .mxnn-sqw .mxnn-ta').first().fill('Nach zehn Minuten wurde der Körper schwer.'); await s('2-traum');
    await p.locator('.mxnn-fz', { hasText: 'Gefühle' }).click(); await p.waitForSelector('.mxnn-fs-gef'); await p.locator('.mxnn-sh .mxnn-f5').nth(1).locator('.mxnn-fc').nth(3).click(); await p.locator('.mxnn-sh input[aria-label="Geräusche in deinen Worten"]').fill('Summen'); await s('3-gefuehle');
    chk(await p.locator('.mxnn-fs .mxnn-fq').count() === 5 && await p.locator('.mxnn-sh .mxnn-sqw').count() === 0, 'Bereich Gefühle zeigt nur seine fünf Gruppen');
    await p.locator('.mxnn-fz', { hasText: 'Schlaf' }).click(); await p.waitForSelector('.mxnn-fs-schlaf'); await p.locator('.mxnn-sh .mxnn-chip', { hasText: '6 bis 7 Std' }).click(); await p.locator('.mxnn-sh .mxnn-chip', { hasText: 'OffMatrix' }).click(); await s('4-schlaf');
    await p.locator('.mxnn-fz', { hasText: 'Zeichen' }).click(); await p.waitForSelector('.mxnn-fs-orte'); await s('5-orte');
    chk((await p.locator('.mxnn-fz small').allTextContents()).join('|') === '✓ notiert|2 Angaben|freiwillig|2 Angaben', 'Kacheln zeigen, was ausgefüllt ist: ' + (await p.locator('.mxnn-fz small').allTextContents()).join('|'));
    await p.locator('.mxnn-fz', { hasText: 'Traum' }).first().click(); chk(await p.locator('.mxnn-sh .mxnn-sqw .mxnn-ta').first().inputValue() === 'Nach zehn Minuten wurde der Körper schwer.' && await p.locator('.mxnn-prb .mxnn-chip.on').count() >= 2, 'Angaben bleiben beim Wechsel der Bereiche');
    chk(await p.evaluate(() => { const b = document.querySelector('.mxnn-sb'); return b.scrollWidth <= b.clientWidth + 1; }), 'Formular: nichts ragt über den Rand');
    await p.locator('.mxnn-sf .mxnn-pr').click(); await p.waitForSelector('.mxnn-sh', { state: 'detached' }); let L = last();
    chk(L.o === 'tsave' && L.g('art') === 'astral_v' && L.alleF('pr[]').join() === 'a_schwere,a_vibration' && L.g('prda') === '1' && L.g('intens') === '4' && L.g('sl[dauer]') === '6' && L.g('essenz') === 'OffMatrix' && L.g('e_ton') === 'Summen' && L.g('teda') === '1' && L.g('luna') === '1' && L.g('alma') === '', 'Neuer Eintrag: alle Angaben und Protokoll werden gesendet: ' + [L.g('art'), L.alleF('pr[]').join(), L.g('intens'), L.g('sl[dauer]'), L.g('essenz'), L.g('e_ton'), L.g('teda'), L.g('luna'), L.g('alma')].join('|'));
    await p.waitForSelector('.mxnn-liste .mxnn-tr'); await p.locator('.mxnn-dz select[aria-label="Art"]').selectOption({ label: '🕊️ Astral' }); await p.waitForFunction(() => document.querySelectorAll('.mxnn-liste .mxnn-tr').length === 1);
    await p.locator('.mxnn-liste .mxnn-tr').first().click(); await p.waitForSelector('.mxnn-sh .mxnn-pz'); await s('6-lesen');
    chk((await p.locator('.mxnn-sh .mxnn-sb').textContent()).includes('Erlebt') && await p.locator('.mxnn-sh a.mxnn-lk').count() === 0, 'Lesen: Protokoll steht da, kein Verweis aufs alte Formular');
    await p.locator('.mxnn-sh .mxnn-gh', { hasText: 'Diesen Traum deuten' }).click(); await p.waitForSelector('.mxnn-sh #mxtd-q');
    chk(await p.locator('#mxtd-q').inputValue() === 'Deute bitte meinen Traum vom 12.11.2026 („Schwere und Vibrationen“).', 'Diesen Traum deuten: Frage ist vorbereitet: ' + await p.locator('#mxtd-q').inputValue());
    await p.click('.mxnn-sh .mxnn-x'); await p.waitForSelector('.mxnn-sh', { state: 'detached' }); await p.locator('.mxnn-liste .mxnn-tr').first().click(); await p.waitForSelector('.mxnn-sh .mxnn-pz');
    await p.locator('.mxnn-sf .mxnn-pr').click(); await p.waitForSelector('.mxnn-sh input[type=date]');
    chk(await p.locator('.mxnn-sh input[type=date]').inputValue() === '2026-11-12' && await p.locator('.mxnn-sh input[type=time]').inputValue() === '13:30' && await p.locator('.mxnn-prb .mxnn-chip.on').count() === 3, 'Bearbeiten: Tag, Uhrzeit, Protokoll und Technik vorbelegt: ' + await p.locator('.mxnn-prb .mxnn-chip.on').count());
    await p.locator('.mxnn-fz', { hasText: 'Zeichen' }).click(); const zf = await p.locator('.mxnn-fs-orte textarea').inputValue(); await p.locator('.mxnn-fz', { hasText: 'Gefühle' }).click();
    chk(zf === 'Der Boden war weich' && await p.locator('.mxnn-sh input[aria-label="Geräusche in deinen Worten"]').inputValue() === 'Rauschen', 'Bearbeiten: eigene Worte vorbelegt');
    await p.locator('.mxnn-fz', { hasText: 'Traum' }).first().click(); await p.locator('.mxnn-sh .mxnn-chip', { hasText: 'Hypnagog mittags' }).click(); await p.locator('.mxnn-sh input[type=date]').fill('2026-11-11'); await p.locator('.mxnn-sf .mxnn-pr').click(); await p.waitForSelector('.mxnn-sh', { state: 'detached' }); L = last();
    chk(L.o === 'tsave' && L.g('id') === '6' && L.g('wada') === '1' && L.g('tag') === '2026-11-11' && L.g('wann') === 'hyp_mittag' && L.g('uhr') === '13:30' && L.g('essenz') === 'PsychicPower' && L.g('zfrei') === 'Der Boden war weich' && L.g('sl[dauer]') === '7', 'Bearbeiten: Tag und Zeit geändert, übrige Angaben bleiben: ' + [L.g('id'), L.g('wada'), L.g('tag'), L.g('wann'), L.g('uhr'), L.g('essenz'), L.g('zfrei'), L.g('sl[dauer]')].join('|'));
    await p.waitForSelector('.mxnn-such');
    chk(await p.evaluate(() => document.documentElement.scrollWidth <= innerWidth), 'Handy Träume: nichts ragt über den Rand');
  });
  await run('m-weg', M, 'abend', async (p, s) => {
    await p.locator('.mxnn-tabs button', { hasText: 'Mein Weg' }).click(); await p.waitForSelector('.mxnn-pf'); await s('1');
    chk(await p.locator('.mxnn-pf').count() === 4 && (await p.locator('.mxnn-pf.on b').textContent()) === 'Klartraum' && (await p.locator('.mxnn-pf.on small').textContent()) === 'Stufe 5 von 7', 'Vier Wege, der Fokus ist gewählt: ' + await p.locator('.mxnn-pf.on').textContent());
    chk(await p.locator('.mxnn-p1 .mxnn-ls').count() === 7 && await p.locator('.mxnn-p1 .mxnn-ls.ok').count() === 5 && (await p.locator('.mxnn-p1 .mxnn-ls.dran b').textContent()) === 'Bei einer Technik bleiben' && (await p.locator('.mxnn-p1 .mxnn-ls.dran em').textContent()) === '6 von 14', 'Klartraum-Stufen: ' + await p.locator('.mxnn-p1 .mxnn-ls.dran').textContent());
    chk(await p.evaluate(() => { const b = [...document.querySelectorAll('.mxnn-pf')].map(x => Math.round(x.getBoundingClientRect().height) + 'x' + Math.round(x.getBoundingClientRect().width)); return new Set(b).size === 1; }), 'Die vier Kacheln sind gleich groß');
    await p.locator('.mxnn-pf', { hasText: 'Astral' }).click(); await p.waitForSelector('.mxnn-pf.on >> text=Astral'); await s('2-astral');
    chk(await p.locator('.mxnn-p1 .mxnn-ls').count() === 6 && await p.locator('.mxnn-p1 .mxnn-ls.ok').count() === 2 && (await p.locator('.mxnn-p1 .mxnn-info').textContent()).includes('in Stufen') && (await p.locator('.mxnn-p1 .mxnn-ls.dran em').textContent()) === '2 von 5', 'Astral-Stufen: ' + await p.locator('.mxnn-p1 .mxnn-ls.dran').textContent());
    chk(await p.locator('.mxnn-band i').count() === 28 && await p.locator('.mxnn-band i.ka').count() === 2 && await p.locator('.mxnn-band i.hy').count() === 3 && await p.locator('.mxnn-band i.kk').count() === 2, '28 Nächte mit Klartraum, Astral und Hypnagog');
    chk(await p.locator('.mxnn-p4 .mxnn-ir').count() === 3 && (await p.locator('.mxnn-p4 .mxnn-ir em').first().textContent()) === '2 von 6 Nächten' && await p.locator('.mxnn-p5 .mxnn-ir').count() === 2, 'Welche Technik und welche Intention wirkt');
    chk((await p.locator('.mxnn-p3 .mxnn-zk').textContent()).includes('Astral-Übungen'), 'Zahlen mit Astral-Übungen');
    chk(await p.locator('.mxnn-p6 .mxnn-chip').count() === 5 && (await p.locator('.mxnn-p6 .mxnn-kt').textContent()).includes('Traumatlas'), 'Traumatlas steht als Karte in Mein Weg: ' + await p.locator('.mxnn-p6 .mxnn-chip').count());
    await p.locator('.mxnn-p6 .mxnn-chip', { hasText: 'Altes Haus' }).click(); await p.waitForSelector('.mxnn-such'); chk(await p.locator('.mxnn-such input').inputValue() === 'Altes Haus' && (await p.locator('.mxnn-tabs button.on').textContent()) === 'Träume & Deutung', 'Atlas führt zu den Träumen mit Suche');
    await p.locator('.mxnn-tabs button', { hasText: 'Mein Weg' }).click(); await p.waitForSelector('.mxnn-pf');
    chk(await p.evaluate(() => document.documentElement.scrollWidth <= innerWidth), 'Handy Mein Weg: nichts ragt über den Rand');
  });
  await run('d-weg', D, 'abend', async (p, s) => {
    await p.locator('.mxnn-tabs button', { hasText: 'Mein Weg' }).click(); await p.waitForSelector('.mxnn-pf'); await s('1');
    chk(await p.evaluate(() => { const r = c => document.querySelector(c).getBoundingClientRect(); return Math.abs(r('.mxnn-p1').bottom - r('.mxnn-p3').bottom) < 2 && Math.abs(r('.mxnn-p4').bottom - r('.mxnn-p5').bottom) < 2 && r('.mxnn-p1').left < r('.mxnn-p2').left; }), 'Desktop Mein Weg: zwei Spalten, unten bündig');
    chk(await p.evaluate(() => document.documentElement.scrollWidth <= innerWidth), 'Desktop Mein Weg: Breite');
    chk(await p.evaluate(() => new Set([...document.querySelectorAll('.mxnn-atg > div')].map(x => Math.round(x.getBoundingClientRect().top))).size === 1), 'Desktop: Atlas-Gruppen stehen nebeneinander');
  });
  await run('d-traeume', D, 'abend', async (p, s) => {
    await p.locator('.mxnn-tabs button', { hasText: 'Träume' }).click(); await p.waitForSelector('.mxnn-liste .mxnn-tr'); await s('0');
    chk(await p.locator('.mxnn-dt #mxtd-q').count() === 1 && await p.locator('.mxnn-deub').count() === 0, 'Desktop: Deutung steht rechts neben der Liste');
    await p.locator('.mxnn-liste .mxnn-tr').nth(1).click(); await p.waitForSelector('.mxnn-dt .mxnn-pz'); await s('1');
    chk(await p.locator('.mxnn-dt #mxtd-q').count() === 1 && await p.locator('.mxnn-dt .mxnn-pz').count() >= 1 && await p.locator('.mxnn-dt .mxnn-chip', { hasText: 'Zur Deutung' }).count() === 0, 'Desktop: Traum und Deutung stehen gemeinsam rechts');
    await p.locator('.mxnn-dt .mxnn-gh', { hasText: 'Diesen Traum deuten' }).click(); await p.waitForSelector('.mxnn-dt #mxtd-q'); chk((await p.locator('#mxtd-q').inputValue()).startsWith('Deute bitte meinen Traum vom 12.11.2026'), 'Desktop: Diesen Traum deuten füllt die Frage');
    await p.locator('.mxnn-liste .mxnn-tr').nth(1).click(); await p.waitForSelector('.mxnn-dt .mxnn-pz');
    chk(await p.locator('.mxnn-sh').count() === 0 && (await p.locator('.mxnn-dt').textContent()).includes('Technik'), 'Desktop: Traum steht rechts neben der Liste');
    chk(await p.evaluate(() => document.documentElement.scrollWidth <= innerWidth), 'Desktop Träume: Breite');
    await p.click('.mxnn-such .mxnn-pr'); await p.waitForSelector('.mxnn-sh .mxnn-ft'); await p.locator('.mxnn-sh .mxnn-chip', { hasText: 'Astral-Übung' }).click(); await p.waitForTimeout(300); await p.screenshot({ path: SH ? path.join(SH, 'd-form-1.png') : undefined });
    chk(await p.evaluate(() => { const c = document.querySelector('.mxnn-sc').getBoundingClientRect(), r = k => document.querySelector(k).getBoundingClientRect(); return c.width >= 900 && r('.mxnn-t2').left > r('.mxnn-t1').right && r('.mxnn-t3').top >= r('.mxnn-t1').bottom && Math.abs(r('.mxnn-t2').bottom - r('.mxnn-t3').bottom) < 3; }), 'Desktop: Formular breit, Text rechts neben Wann und Art');
    await p.locator('.mxnn-fz', { hasText: 'Schlaf' }).click(); await p.waitForSelector('.mxnn-fs-schlaf'); await p.screenshot({ path: SH ? path.join(SH, 'd-form-2.png') : undefined });
    chk(await p.evaluate(() => { const g = [...document.querySelectorAll('.mxnn-fs-schlaf > .mxnn-fq')].map(x => x.getBoundingClientRect()); const l = new Set(g.map(r => Math.round(r.left))), t = new Set(g.map(r => Math.round(r.top))), h1 = new Set(g.slice(0, 3).map(r => Math.round(r.height))), h2 = new Set(g.slice(3).map(r => Math.round(r.height))); const cw = [...document.querySelectorAll('.mxnn-fs-schlaf > .mxnn-fq')].map(q => new Set([...q.querySelectorAll('.mxnn-cg:first-of-type .mxnn-chip')].map(c => Math.round(c.getBoundingClientRect().width))).size); return g.length === 6 && l.size === 3 && t.size === 2 && h1.size === 1 && h2.size === 1 && cw.every(n => n <= 1) && document.querySelectorAll('.mxnn-fs-schlaf .mxnn-mehr').length === 0; }), 'Desktop: Schlaf & mehr als 3 mal 2 gleich hohe Gruppen, Auswahl im gleichmäßigen Raster, kein „Mehr“');
    chk(await p.evaluate(() => { const b = document.querySelector('.mxnn-sb'); b.scrollTop = 200; const f = document.querySelector('.mxnn-ft').getBoundingClientRect(), s = b.getBoundingClientRect(); const ok = Math.abs(f.top - s.top) < 2; b.scrollTop = 0; return ok; }), 'Kachelreihe schließt beim Scrollen oben bündig ab');
  });
  await b.close(); console.log(errs.length ? errs.length + ' FEHLER:\n - ' + errs.join('\n - ') : 'ALLES OK (Nachtlabor Heute im Browser)'); process.exit(errs.length ? 1 : 0);
})();
