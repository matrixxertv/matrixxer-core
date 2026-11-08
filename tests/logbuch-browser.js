// Browser-Prüfung: Speichern, Bearbeiten und Löschen im Logbuch ohne Seitenwechsel.
// Aufruf: NODE_PATH=$(npm root -g) node tests/logbuch-browser.js   (braucht Playwright)
const { chromium } = require('playwright'); const fs = require('fs'); const path = require('path');
const php = fs.readFileSync(path.join(__dirname, '../modules/75-tagebuch-privat.php'), 'utf8');
const i = php.indexOf("'document.addEventListener(\"submit\""), j = php.indexOf("'document.addEventListener(\"change\",function(e){var w=e.target.closest?e.target.closest(\".mxtb-dd\")");
if (i < 0 || j < i) { console.log('FEHLER: Skript im Logbuch nicht gefunden'); process.exit(1); }
const js = '(function(){' + (php.slice(i, j).match(/'((?:[^'\\]|\\.)*)'/g) || []).map(x => x.slice(1, -1)).join('') + '})();';
const html = `<!doctype html><meta charset=utf-8><div class="mxtb"><form id="mxtb-form" action="http://x.test/save" method="post"><textarea id="mxtb-tx" name="txn">Neu</textarea><input type="checkbox" name="alma_tx" checked><p id="mxtb-save"><button>Speichern</button></p></form><div id="mxtb-tl"><form id="fe" method="post" action="http://x.test/edit"><textarea name="tx">alt</textarea><button>Speichern</button></form></div></div><script>${js}</script>`;
(async () => {
  const f = []; const b = await chromium.launch(); const p = await b.newPage(); let nav = 0, mode = 'ok';
  await p.route('http://x.test/page', r => r.fulfill({ contentType: 'text/html', body: html }));
  await p.route('http://x.test/save', r => r.fulfill({ contentType: 'application/json', body: JSON.stringify({ tm: 'ok', tl: '<div id="mxtb-tl"><p>Neuer Eintrag</p></div>' }) }));
  await p.route('http://x.test/edit', r => r.fulfill({ contentType: 'application/json', body: JSON.stringify(mode === 'leer' ? { tm: 'leer' } : { tm: 'txedit', tl: '<div id="mxtb-tl"><p>geändert</p></div>' }) }));
  await p.goto('http://x.test/page'); p.on('framenavigated', () => nav++);
  await p.click('#mxtb-save button'); await p.waitForSelector('#mxtb-ok');
  if (!(await p.textContent('#mxtb-tl')).includes('Neuer Eintrag')) f.push('Liste nach Speichern nicht aktualisiert');
  if ((await p.inputValue('#mxtb-tx')) !== '') f.push('Schreibfeld nicht geleert');
  if (await p.isChecked('[name=alma_tx]')) f.push('Teilen-Haken nicht zurückgesetzt');
  await p.evaluate(() => { document.getElementById('mxtb-tl').innerHTML = '<form id="fe" method="post" action="http://x.test/edit"><textarea name="tx">alt</textarea><button>Speichern</button></form>'; document.getElementById('mxtb-tx').value = 'Entwurf'; });
  mode = 'leer'; await p.click('#fe button'); await p.waitForFunction(() => document.getElementById('mxtb-ok').textContent.includes('trage'));
  if (!(await p.locator('#fe').count())) f.push('Bearbeiten-Maske bei "leer" verschwunden');
  mode = 'ok'; await p.click('#fe button'); await p.waitForFunction(() => document.getElementById('mxtb-tl').textContent.includes('geändert'));
  if ((await p.inputValue('#mxtb-tx')) !== 'Entwurf') f.push('Ungespeicherter Entwurf ging beim Bearbeiten verloren');
  if (nav) f.push('Seite wurde neu geladen (' + nav + ')');
  await b.close();
  if (f.length) { console.log(f.length + ' Fehler:\n - ' + f.join('\n - ')); process.exit(1); }
  console.log('ALLES OK (Browser)');
})();
