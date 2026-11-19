// Browser-Prüfung für „Konto & Einstellungen“: Karten öffnen (Handy von unten, Desktop rechts), Schalter speichern sofort,
// der Stand auf der Kachel zieht mit, Tagesziele speichern ohne Neuladen, Zyklus-Datum per Datumswähler, Abmelden fragt nach.
// Aufruf: NODE_PATH=$(npm root -g) node tests/einstellungen-browser.js   (braucht Playwright und PHP)
const { chromium } = require('playwright'); const { execFileSync } = require('child_process'); const path = require('path'); const os = require('os'); const fs = require('fs');
const datei = path.join(os.tmpdir(), 'mxse-browser.html');
execFileSync('php', [path.join(__dirname, 'einstellungen-test.php'), datei, 'admin']);
const html = fs.readFileSync(datei, 'utf8');
(async () => {
  const f = []; const p_ = (ok, t) => { if (!ok) f.push(t); };
  const b = await chromium.launch(process.env.CHROME ? { executablePath: process.env.CHROME } : {});
  for (const breit of [false, true]) {
    const p = await b.newPage({ viewport: breit ? { width: 1280, height: 900 } : { width: 390, height: 844 } }); const posts = []; let nav = 0;
    p.on('pageerror', e => f.push('JS-Fehler: ' + e.message));
    await p.route('http://x.test/**', r => { const q = r.request(); if ('POST' === q.method()) { posts.push(q.postData() || ''); return r.fulfill({ status: 200, body: 'ok' }); } nav++; return r.fulfill({ contentType: 'text/html', body: html.replace('<head>', '<head><base href="http://x.test/">') }); });
    await p.goto('http://x.test/community/'); const n = breit ? 'Desktop' : 'Handy';
    const offen = () => p.evaluate(() => { const o = document.querySelector('.mxse-ov'); if (!o || 'none' === getComputedStyle(o).display) return ''; const x = document.querySelector('.mxse-p:not([hidden])'); return x ? x.getAttribute('data-k') : ''; });
    p_((await offen()) === (breit ? 'admin' : ''), n + ': beim Öffnen ' + (breit ? 'muss rechts die Admin-Karte stehen (Reiter Admin ist vorgewählt)' : 'darf keine Karte offen sein'));
    p_(await p.evaluate(() => document.querySelector('.mxse-tabs button').getAttribute('data-tab') === 'ad' && document.querySelector('.mxse-tabs button.on').getAttribute('data-tab') === 'ad'), n + ': Admin muss der erste Reiter und vorgewählt sein'); await p.click('.mxse-tabs button[data-tab="bc"]');
    // E-Mails: Schalter speichert sofort, Stand zieht mit
    await p.click('button.mxse-k[data-k="mail"]'); p_((await offen()) === 'mail', n + ': Karte E-Mails öffnet nicht');
    const vor = await p.textContent('button.mxse-k[data-k="mail"] small.st'); await p.click('.mxse-p[data-k="mail"] .mxse-sw input >> nth=0'); await p.waitForTimeout(700);
    p_(posts.length === 1, n + ': Mail-Schalter hat nicht sofort gespeichert (' + posts.length + ')'); p_((await p.textContent('button.mxse-k[data-k="mail"] small.st')) !== vor, n + ': Stand auf der Kachel E-Mails zieht nicht mit');
    if (!breit) { p_('hidden' === await p.evaluate(() => document.documentElement.style.overflow), 'Handy: Seite dahinter muss stehen bleiben'); await p.click('.mxse-x'); p_((await offen()) === '', 'Handy: Karte schließt nicht'); }
    // Mein Tag: Liste speichert sofort, Tagesziel speichert ohne Neuladen
    await p.click('button.mxse-k[data-k="heute"]'); posts.length = 0; await p.click('.mxse-p[data-k="heute"] .mxht-ein input[type=checkbox] >> nth=1'); await p.waitForTimeout(700);
    p_(posts.length === 1 && /2 von 2/.test(await p.textContent('button.mxse-k[data-k="heute"] small.st')), n + ': Mein Tag speichert nicht sofort oder der Stand stimmt nicht');
    if (!breit) await p.click('.mxse-x');
    // Zähler: Schalter speichert sofort und zieht den Stand mit, Tagesziel speichert ohne Neuladen
    await p.click('button.mxse-k[data-k="zaehler"]'); posts.length = 0; await p.click('.mxse-p[data-k="zaehler"] .mxse-sw input >> nth=0'); await p.waitForTimeout(700);
    p_(posts.length === 1 && /von \d+ angezeigt/.test(await p.textContent('button.mxse-k[data-k="zaehler"] small.st')), n + ': Zähler-Schalter speichert nicht sofort oder der Stand fehlt');
    await p.click('.mxse-p[data-k="zaehler"] .mxse-zt button[data-zt="tag"]'); p_('tag' === await p.evaluate(() => [...document.querySelectorAll('.mxse-p[data-k="zaehler"] .mxse-zp')].filter(x => !x.hidden).map(x => x.getAttribute('data-zt')).join(',')), n + ': der Reiter Mein Tag in der Kachel Zähler zeigt nicht nur seinen Inhalt');
    posts.length = 0; await p.click('.mxse-p[data-k="zaehler"] .mxse-zp[data-zt="tag"] .mxse-sw input >> nth=0'); await p.waitForTimeout(700); p_(posts.length === 1 && /mxse_zk_tag/.test(posts[0]), n + ': der Schalter im Reiter Mein Tag speichert nicht sofort');
    await p.click('.mxse-p[data-k="zaehler"] .mxse-zt button[data-zt="ziele"]'); posts.length = 0; const nv = nav; await p.selectOption('.mxse-p[data-k="zaehler"] .mxfz-zf select', '10'); await p.waitForTimeout(400);
    p_(posts.length === 1 && nav === nv, n + ': Tagesziel muss ohne Neuladen speichern');
    if (!breit) await p.click('.mxse-x');
    // Reiter: Mentor Portal zeigt nur den Bereich Mentor Portal, BaseCamp wieder alles andere
    if (await p.locator('.mxse-tabs').count()) {
      await p.click('.mxse-tabs button[data-tab="mp"]'); const s1 = await p.evaluate(() => [...document.querySelectorAll('.mxse-g')].filter(x => !x.hidden).map(x => x.getAttribute('data-tab')).join(','));
      await p.click('.mxse-tabs button[data-tab="bc"]'); const s2 = await p.evaluate(() => [...document.querySelectorAll('.mxse-g')].filter(x => !x.hidden).map(x => x.getAttribute('data-tab')).join(','));
      p_('mp' === s1 && 'bc,bc' === s2, n + ': die Reiter BaseCamp und Mentor Portal schalten nicht richtig um (' + s1 + ' / ' + s2 + ')');
    }
    // Logbuch: Zyklus-Datum mit Datumswähler, Textfeld bleibt die Quelle
    await p.click('button.mxse-k[data-k="logbuch"]'); posts.length = 0; await p.fill('.mxse-dl input[type=date]', '2026-11-01'); await p.click('.mxse-dl .zu button'); await p.waitForTimeout(300);
    p_('2026-10-03\n2026-11-01' === await p.inputValue('textarea[name=zyk_text]') && 2 === await p.locator('.mxse-dl li').count() && posts.length === 1, n + ': Datum hinzufügen klappt nicht');
    await p.click('.mxse-dl li button >> nth=0'); await p.waitForTimeout(300); p_('2026-10-03' === await p.inputValue('textarea[name=zyk_text]'), n + ': Datum entfernen klappt nicht');
    if (!breit) await p.click('.mxse-x');
    // Abmelden: eigene Zeile, erst Nachfrage
    await p.click('button.mxse-aus'); p_((await offen()) === 'abmelden' && await p.isVisible('text=Wirklich abmelden?'), n + ': Abmelden muss erst nachfragen');
    p_(await p.evaluate(() => !!document.querySelector('section.mxse-g .mxse-aus') && !!document.querySelector('section.mxse-g[data-tab="ad"][hidden] a.mxap-gk')), n + ': Abmelden gehört in den Bereich Mein Konto, Admin in den eigenen Reiter');
    if (!breit) { await p.click('.mxse-p[data-k="abmelden"] .mxse-x'); p_((await offen()) === '', 'Handy: „Abbrechen“ schließt die Karte nicht'); }
    else { const r = await p.evaluate(() => { const a = document.querySelector('.mxse-li').getBoundingClientRect(), o = document.querySelector('.mxse-sh').getBoundingClientRect(); return o.left >= a.right && o.width > 500; }); p_(r, 'Desktop: die Karte muss rechts neben den Kacheln stehen'); }
    await p.click('.mxse-tabs button[data-tab="ad"]'); p_((await offen()) === (breit ? 'admin' : '') && await p.evaluate(() => [...document.querySelectorAll('.mxse-g')].filter(x => !x.hidden).length === 1), n + ': der Reiter Admin zeigt nur den Admin-Bereich (am Desktop rechts die Admin-Karte)');
    await p.evaluate(() => document.addEventListener('click', e => { if (e.target.closest('a.mxap-gk')) e.preventDefault(); })); // im echten Plugin lädt der Admin-Bereich den Inhalt selbst nach
    await p.click('.mxse-gad a.mxap-gk >> nth=0'); await p.waitForTimeout(150); p_((await offen()) === 'admin', n + ': eine Admin-Kachel links öffnet die Admin-Karte');
    await p.close();
  }
  await b.close(); console.log(f.length ? 'FEHLER:\n - ' + f.join('\n - ') : 'ALLES OK (Konto & Einstellungen im Browser)'); process.exit(f.length ? 1 : 0);
})();
