// Browser-Test für das Tippfeld (seit 1.538.0): startet die Test-Bühne tests/tippfeld-seite.php und tippt in Logbuch, Zyklus, Traum, Formular und Admin.
//   NODE_PATH=$(npm root -g) node tests/tippfeld-browser.js      (mit SHOTS=/ordner entstehen Bildschirmfotos)
const { chromium } = require( 'playwright' ); const { spawn } = require( 'child_process' ); const path = require( 'path' );
const PORT = 8799, B = 'http://127.0.0.1:' + PORT, SH = process.env.SHOTS || ''; let fehler = 0; function ok( n, v ) { if ( process.env.V ) console.log( '  .. ' + n + ' => ' + !! v ); if ( ! v ) { console.log( 'FEHLER: ' + n ); fehler++; } }
( async () => {
	const srv = spawn( 'php', [ '-S', '127.0.0.1:' + PORT, path.join( __dirname, 'tippfeld-seite.php' ) ], { stdio: 'ignore' } ); await new Promise( r => setTimeout( r, 900 ) );
	const b = await chromium.launch(); const errs = [];
	try {
		for ( const [ name, w, hh ] of [ [ 'desktop', 1280, 900 ], [ 'handy', 390, 800 ] ] ) {
			const p = await b.newPage( { viewport: { width: w, height: hh } } ); p.on( 'pageerror', e => errs.push( name + ': ' + e.message ) ); p.on( 'dialog', d => d.accept() );
			const t = s => p.evaluate( s ), foto = async n => { if ( SH ) { await p.waitForTimeout( 300 ); await p.screenshot( { path: path.join( SH, 'tp-' + name + '-' + n + '.png' ) } ); } };
			const aus = i => t( '[].map.call(document.querySelectorAll(".mxtp")[' + i + '].querySelectorAll(".mxtp-e"),function(x){return x.textContent}).join(" | ")' );
			const wart = ( i, re ) => p.waitForFunction( a => new RegExp( a[1] ).test( ( document.querySelectorAll( '.mxtp' )[ a[0] ] || {} ).textContent || '' ), [ i, re ] );

			// Logbuch, „Wie geht es mir?“: zwei Felder zum Tippen, keine Liste, kein Fenster mehr
			await p.goto( B + '/?reset=1&seite=lo' ); await p.waitForSelector( '.mxln-kc' ); await p.click( '.mxln-kc:has-text("Wie geht es mir?")' ); await p.waitForSelector( '.mxtp' );
			ok( name + ': Gefühle und Körper sind Tippfelder', 2 === await t( 'document.querySelectorAll(".mxtp").length' ) ); ok( name + ': keine Auswahlliste und kein Fenster-Knopf mehr', 0 === await t( 'document.querySelectorAll(".mxln-ddk,.mxln-ddl,.mxln-dd,.mxln-gk").length' ) );
			const gf = p.locator( '.mxtp input' ).nth( 0 ); await gf.scrollIntoViewIfNeeded(); await gf.type( 'ger' ); await p.waitForSelector( '.mxtp-v' );
			const vs = await t( '[].map.call(document.querySelectorAll(".mxtp-v"),function(x){return x.textContent})' ); ok( name + ': nach „ger“ kommen höchstens vier Vorschläge, „Gereizt“ ist dabei', vs.length <= 4 && vs.indexOf( 'Gereizt' ) > -1 ); await foto( '1-vorschlag' );
			await p.click( '.mxtp-v:has-text("Gereizt")' ); await wart( 0, 'Gereizt' ); ok( name + ': Gereizt steht mit Kategorie und Oberaspekt da', /Gereizt.*Gereizt und wütend · Oberaspekt: Der Wütende/.test( await aus( 0 ) ) );
			ok( name + ': nach dem Antippen bleibt das Feld bereit', 'INPUT' === await t( 'document.activeElement.tagName' ) && '' === await gf.inputValue() );
			// mehrere mit Komma: unbekanntes Wort (KI), Tippfehler, gleichbedeutendes Wort, Dopplung
			await gf.type( 'zappelig, erschöpt, Müdigkeit, gereizt' ); await gf.press( 'Enter' ); await wart( 0, 'Zappelig.*Der Ängstliche' ); await wart( 0, 'Erschöpft' ); await wart( 0, 'Müde[^r]' ); const a1 = await aus( 0 );
			ok( name + ': unbekanntes Wort wird einsortiert (Kategorie und Oberaspekt)', /Zappelig.*Unruhig und angespannt · Oberaspekt: Der Ängstliche/.test( a1 ) ); ok( name + ': Tippfehler wird zum richtigen Wort', /Erschöpft/.test( a1 ) && ! /Erschöpt/.test( a1 ) );
			ok( name + ': „Müdigkeit“ wird zu „Müde“', /Müde.*Der Müde/.test( a1 ) && ! /Müdigkeit/.test( a1 ) ); ok( name + ': nichts doppelt', 4 === a1.split( ' | ' ).length ); await foto( '2-gefuehle' );
			// Enter mit angefangenem Wort nimmt den Vorschlag; entfernen mit ✕
			const ko = p.locator( '.mxtp input' ).nth( 1 ); await ko.scrollIntoViewIfNeeded(); await ko.type( 'kopfs' ); await ko.press( 'Enter' ); await wart( 1, 'Kopfschmerz' ); ok( name + ': Körper: Kopfschmerz mit Kategorie, ohne Oberaspekt', /Kopfschmerz.*Kopf und Nerven/.test( await aus( 1 ) ) && ! /Oberaspekt/.test( await aus( 1 ) ) );
			await p.click( '.mxtp >> nth=0 >> .mxtp-x >> nth=0' ); await p.waitForFunction( () => ! /Gereizt/.test( document.querySelectorAll( '.mxtp' )[0].textContent ) ); await p.waitForTimeout( 500 );
			// gespeichert: nach dem Neuladen steht alles wieder da
			await p.goto( B + '/?seite=lo' ); await p.waitForSelector( '.mxln-kc' ); await p.click( '.mxln-kc:has-text("Wie geht es mir?")' ); await p.waitForSelector( '.mxtp-e' ); const a2 = await aus( 0 );
			ok( name + ': Gefühle sind gespeichert (ohne das entfernte)', /Zappelig/.test( a2 ) && /Erschöpft/.test( a2 ) && /Müde/.test( a2 ) && ! /Gereizt/.test( a2 ) ); ok( name + ': Körper ist gespeichert', /Kopfschmerz/.test( await aus( 1 ) ) );

			// Zyklus (seit 1.540.0): die Karte hat nur noch die vier Knöpfe; was typisch ist, Stärke und Gegenpol stehen bei den Gefühlen in „Wie geht es mir?“
			await p.goto( B + '/?seite=lo' ); await p.waitForSelector( '.mxln-kc' ); await p.click( '.mxln-kc:has-text("Zyklus")' ); await p.waitForSelector( '.mxln-zkn' ); await p.click( '.mxln-zkn:has-text("Periode gestartet")' ); await p.waitForFunction( () => /Zyklustag 1/.test( ( document.querySelector( '.mxln-zyk' ) || {} ).textContent || '' ) );
			ok( name + ': Zyklus-Karte ohne Stimmung, Symptome, Lust (nur Knöpfe und Hinweis)', 0 === await t( 'document.querySelectorAll(".mxln-zyk .mxtp,.mxln-zyk select,.mxln-zyk .mxln-f5,.mxln-zyk .mxln-zq-j").length' ) && /Wie geht es mir/.test( await p.textContent( '.mxln-zyk' ) ) );
			await p.goto( B + '/?seite=lo' ); await p.waitForSelector( '.mxln-kc' ); await p.click( '.mxln-kc:has-text("Wie geht es mir?")' ); await p.waitForSelector( '.mxln-gzv .mxln-zq-typ' );
			ok( name + ': bei den Gefühlen steht, was für Zyklustag 1 typisch ist', /Zyklustag 1/.test( await p.textContent( '.mxln-gzv' ) ) && /traurig.*müde/.test( await p.textContent( '.mxln-gzv' ) ) ); ok( name + ': Lust steht bei Beziehung', /Beziehung und Verbundenheit[\s\S]*Lust auf Sex/.test( await t( '[].map.call(document.querySelectorAll(".mxln-lb"),function(x){return x.textContent}).join(" | ")' ) ) );
			ok( name + ': eigene Gefühle vom Tag zählen schon als Stimmung (Stärke wählbar)', 1 <= await t( 'document.querySelectorAll(".mxln-gzn select").length' ) );
			await p.click( '.mxln-gzv .mxln-zq-j' ); await p.waitForFunction( () => /✔ Passt bei mir/.test( ( document.querySelector( '.mxln-gzv .mxln-zq-j' ) || {} ).textContent || '' ) ); const zg = await aus( 0 );
			ok( name + ': „Passt bei mir“ trägt Traurig und Müde als Gefühle ein', /Traurig/.test( zg ) && /Müde/.test( zg ) ); await p.waitForSelector( '.mxln-gzn .mxln-zq-g' ); ok( name + ': Gegenpol mit Erklärung zum Oberaspekt', /Oberaspekt \(der innere Anteil dahinter\): Der Pessimist\. Sein Gegenpol/.test( await p.textContent( '.mxln-gzn .mxln-zq-o' ) ) );
			await p.selectOption( '.mxln-gzn select >> nth=0', 'Mittel' ); await p.waitForTimeout( 400 ); await p.click( '.mxln-gzn .mxln-zq-g .mxln-zq-j' ); await p.waitForTimeout( 500 ); await foto( '3-zyklus' );
			await p.goto( B + '/?seite=lo' ); await p.waitForSelector( '.mxln-kc' ); await p.click( '.mxln-kc:has-text("Wie geht es mir?")' ); await p.waitForSelector( '.mxln-gzn .mxln-zq-g' );
			ok( name + ': Stärke und Gegenpol sind gespeichert', 'Mittel' === await t( 'document.querySelector(".mxln-gzn select").value' ) && await t( 'document.querySelector(".mxln-gzn .mxln-zq-g .mxln-zq-j").classList.contains("on")' ) );
			const kz = p.locator( '.mxtp input' ).nth( 1 ); await kz.scrollIntoViewIfNeeded(); await kz.type( 'brustsp' ); await kz.press( 'Enter' ); await wart( 1, 'Brustspannen' ); ok( name + ': Zyklus-Beschwerde bei „Was meldet dein Körper?“', true ); await p.waitForTimeout( 400 );

			// Traum: Wort der Liste wird Schlagwort, anderes bleibt in eigenen Worten (auch ohne Enter, direkt vor „Speichern“)
			await p.goto( B + '/?seite=nl' ); await p.waitForSelector( 'button:has-text("+ Traum eintragen")' ); await p.click( 'button:has-text("+ Traum eintragen")' ); await p.waitForSelector( '.mxnn-breit textarea' ); await p.fill( '.mxnn-breit textarea >> nth=0', 'Ich flog über ein Meer.' );
			await p.click( 'button:has-text("Gefühle & Bilder")' ); await p.waitForSelector( '.mxnn-breit .mxtp' ); ok( name + ': Traum: Gefühle ohne Liste', 0 === await t( '[].filter.call(document.querySelectorAll(".mxnn-breit select"),function(s){return /Gefühl/.test(s.options[0].textContent)}).length' ) );
			const tg = p.locator( '.mxnn-breit .mxtp input' ); await tg.type( 'ängst' ); await tg.press( 'Enter' ); await p.waitForFunction( () => /Ängstlich/.test( document.querySelector( '.mxnn-breit .mxtp-aus' ).textContent ) ); await tg.type( 'schwebend frei' ); await foto( '4-traum' );
			await p.click( '.mxnn-breit button:has-text("Speichern")' ); await p.waitForTimeout( 1200 );
			const tr = await ( await p.request.get( B + '/?seite=nl&roh=1' ) ).json(); ok( name + ': Traum gespeichert: Schlagwort und eigene Worte', tr.some( x => /gefuehl:aengstlich/.test( x.tags ) && /Schwebend frei/.test( x.eindruck ) ) );

			// Formulare: Reaktion aufs Essen (versteckte Felder) und Auslöser (ein Feld mit „ · “)
			await p.goto( B + '/?seite=form' ); await p.waitForSelector( '.mxtp' ); ok( name + ': Formular: Vorhandenes steht da', /Blähbauch/.test( await aus( 0 ) ) && /Kritik/.test( await aus( 1 ) ) );
			const e1 = p.locator( '.mxtp input' ).nth( 0 ); await e1.type( 'übel' ); await e1.press( 'Enter' ); const e2 = p.locator( '.mxtp input' ).nth( 1 ); await e2.type( 'chef' ); await e2.press( 'Enter' ); await p.waitForTimeout( 300 );
			const hf = await t( '[].map.call(document.querySelectorAll("#f input[type=hidden]"),function(i){return (i.name||i.id)+"="+i.value}).join(";")' );
			ok( name + ': Formular: Felder tragen die Wörter', /ml\[0\]\[r\]\[\]=Blähbauch;ml\[0\]\[r\]\[\]=Übelkeit/.test( hf ) && /mxbo-t-a=Kritik · Chef \/ Vorgesetzte/.test( hf ) );
			await t( 'document.getElementById("mxbo-t-a").value=""' ); ok( name + ': Formular: wird das Feld geleert, leert sich die Anzeige', 0 === await t( 'document.querySelectorAll(".mxtp")[1].querySelectorAll(".mxtp-e").length' ) );

			// Farbteppich nach Monaten (seit 1.539.0): ein Monat mit vier Bereichen untereinander, darunter je Bereich die letzten Monate; Im Überblick ohne abgeschnittene Wörter
			await p.goto( B + '/?demo=1&seite=lo' ); await p.waitForSelector( '.mxln-ubg .mxln-uk' ); ok( name + ': Im Überblick: kein Titel abgeschnitten', await t( '[].every.call(document.querySelectorAll(".mxln-ubg>.mxln-uk b,.mxln-ubg>.mxln-uk small"),function(x){return x.scrollWidth<=x.clientWidth+1})' ) );
			await p.click( '.mxln-uk:has-text("Mein Farbteppich")' ); await p.waitForSelector( '.mxln-mg.o' ); const fm = await t( '(function(){var g=document.querySelector(".mxln-mg.o"),s=g.querySelectorAll(".mxln-ms:not(.mxln-mz)"),x=[].map.call(s,function(r){return Math.round(r.children[9].getBoundingClientRect().left)});return {z:s.length,k:s[0].children.length,gleich:x.every(function(v){return v===x[0]}),lab:[].map.call(g.querySelectorAll(".mxln-ml"),function(l){return l.textContent}).join("|"),farbe:g.querySelectorAll(".mxln-ms i[style]").length,bl:document.querySelectorAll(".mxln-mk").length,mo:document.querySelectorAll(".mxln-mk")[0].querySelectorAll(".mxln-mb").length,breit:g.scrollWidth<=g.clientWidth+1}})()' );
			ok( name + ': Farbteppich: vier Bereiche, 31 Kästchen, Tag für Tag untereinander', 7 === fm.z && 31 === fm.k && fm.gleich && '|Stimmung|Energie|Körper|Schlaf|Beziehung|Lust|Zyklus' === fm.lab && fm.farbe > 20 && fm.breit ); ok( name + ': Farbteppich: Vergleich je Bereich zum Aufklappen, sieben Monate', 7 === fm.bl && 7 === fm.mo );
			const fs = await p.locator( '.mxln-mg.o .mxln-ms' ).nth( 1 ).boundingBox(); await p.mouse.click( fs.x + fs.width * ( 9.5 / 31 ), fs.y + 5 ); await p.waitForFunction( () => /^10\. /.test( document.querySelector( '.mxln-md' ).textContent ) );
			ok( name + ': Farbteppich: Tag antippen zeigt alle vier Werte', /Zyklustag \d+/.test( await p.textContent( '.mxln-md' ) ) && /Stimmung .* · Energie .* · Körper .* · Schlaf .* · Beziehung .* · Lust /.test( await p.textContent( '.mxln-md' ) ) && 7 === await t( 'document.querySelectorAll(".mxln-mg.o .mxln-ms i.s").length' ) ); await foto( '6-farbteppich' );
			const m1 = await p.textContent( '.mxln-mn b' ); await p.click( '.mxln-mk summary >> nth=0' ); await p.click( '.mxln-mk .mxln-mb >> nth=2' ); await p.waitForFunction( a => document.querySelector( '.mxln-mn b' ).textContent !== a, m1 ); ok( name + ': Farbteppich: Monat aus dem Vergleich steht oben', await t( 'document.querySelectorAll(".mxln-mk")[0].open' ) && await t( 'document.querySelectorAll(".mxln-mk")[0].querySelectorAll(".mxln-mb")[2].classList.contains("on")' ) );
			// Admin: „Neu, bitte prüfen“, übernehmen -> Vorschlag für alle
			if ( 'desktop' === name ) {
				await p.goto( B + '/?seite=admin' ); ok( 'Admin: Zappelig steht zur Prüfung', /Neu, bitte prüfen/.test( await p.textContent( 'body' ) ) && /Zappelig/.test( await p.textContent( 'details[open]' ) ) ); await foto( '5-admin' );
				const z = await t( '(function(){var r=[].filter.call(document.querySelectorAll("details[open] .mxap-f"),function(x){return /Zappelig/.test(x.textContent)})[0],s=r.querySelectorAll("select");return {g:s[0].value,a:s[1].value}})()' ); ok( 'Admin: Kategorie und Oberaspekt der KI sind vorgewählt', 'Unruhig und angespannt' === z.g && 'Der Ängstliche' === z.a );
				await t( '(function(){var r=[].filter.call(document.querySelectorAll("details[open] .mxap-f"),function(x){return /Zappelig/.test(x.textContent)})[0];r.querySelectorAll("select")[2].value="ja"})()' ); await Promise.all( [ p.waitForNavigation(), p.click( 'details[open] button[type=submit]' ) ] );
				ok( 'Admin: übernommen', /1 Wort übernommen/.test( await p.textContent( '#meld' ) ) && ! /Zappelig/.test( await p.textContent( 'details[open]' ) ) );
				await p.goto( B + '/?seite=form' ); ok( 'danach ist Zappelig ein Vorschlag für alle', await t( '(window.mxTippD.a.gf||[]).some(function(g){return g[1].indexOf("Zappelig")>-1})' ) );
			}
			await p.close();
		}
	} catch ( e ) { console.log( 'FEHLER: Ablauf bricht ab: ' + e.message.split( '\n' )[0] ); fehler++; }
	errs.forEach( e => { console.log( 'FEHLER im Skript: ' + e ); fehler++; } );
	await b.close(); srv.kill();
	console.log( fehler ? fehler + ' Fehler' : 'Tippfeld im Browser: alles in Ordnung' ); process.exit( fehler ? 1 : 0 );
} )();
