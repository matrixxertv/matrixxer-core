// Browser-Test für Talk & Austausch (modules/116-talk.php): startet die Test-Bühne tests/talk-seite.php und klickt alles durch.
//   NODE_PATH=/pfad/zu/node_modules node tests/talk-browser.js
const { chromium } = require( 'playwright' ); const { spawn } = require( 'child_process' ); const path = require( 'path' );
const PORT = 8792, B = 'http://127.0.0.1:' + PORT; let fehler = 0; function ok( n, v ) { if(process.env.V)console.log("  .. "+n+" => "+!!v); if ( ! v ) { console.log( 'FEHLER: ' + n ); fehler++; } }
( async () => {
	const srv = spawn( 'php', [ '-S', '127.0.0.1:' + PORT, path.join( __dirname, 'talk-seite.php' ) ], { stdio: 'ignore' } ); await new Promise( r => setTimeout( r, 900 ) );
	const b = await chromium.launch(); const errs = [];
	try {
		// ---- Computer, als Admin (Nicki) ----
		let c = await b.newContext( { viewport: { width: 1280, height: 900 } } ); let p = await c.newPage(); p.on( 'pageerror', e => errs.push( e.message ) );
		let nav = 0; p.on( 'framenavigated', () => nav++ );
		await p.goto( B + '/?reset=1&als=1' ); await p.goto( B + '/?als=1' ); await p.waitForSelector( '.mxtk-box .mxtk-d' ); nav = 0;
		const t = s => p.evaluate( s ); const txt = s => p.textContent( s );
		ok( 'Drei Monate, nur der neueste ist offen und zeigt 6 Karten', 3 === await t( 'document.querySelectorAll(".mxtk-mo").length' ) && 1 === await t( 'document.querySelectorAll(".mxtk-mo.auf").length' ) && 6 === await t( 'document.querySelectorAll(".mxtk-c").length' ) );
		ok( 'Monat zeigt seine Anzahl', '26' === await txt( '.mxtk-mo[data-m="2026-11"] .mxtk-oz' ) && '2' === await txt( '.mxtk-mo[data-m="2026-10"] .mxtk-oz' ) && '1' === await txt( '.mxtk-mo[data-m="2026-09"] .mxtk-oz' ) );
		ok( 'Gesamtzahl 29 (ohne Gelöschtes und Privates)', '29 Beiträge' === await txt( '.mxtk-ddz' ) );
		ok( 'Computer öffnet den ersten Beitrag rechts', 1 === await t( 'document.querySelectorAll(".mxtk-c.on").length' ) );
		ok( 'Beitrag mit neuer Antwort steht oben', ( await txt( '.mxtk-c >> nth=0' ) ).includes( 'Beitrag 9.' ) );
		ok( 'Privater Eintrag erscheint nicht', ! ( await txt( '.mxtk-liste' ) ).includes( 'Privater Eintrag' ) );
		ok( 'Mehr anzeigen nennt den Rest', ( await txt( '.mxtk-mehr' ) ).includes( '20 weitere' ) ); await p.click( '.mxtk-mehr' ); await p.waitForFunction( 'document.querySelectorAll(".mxtk-c").length===12' );
		await p.click( '.mxtk-mo[data-m="2026-10"] .mxtk-mh' ); await p.waitForFunction( 'document.querySelectorAll(".mxtk-mo[data-m=\\"2026-10\\"] .mxtk-c").length===2' ); ok( 'Älterer Monat klappt auf, der offene bleibt', 14 === await t( 'document.querySelectorAll(".mxtk-c").length' ) );
		await p.click( '.mxtk-mo[data-m="2026-10"] .mxtk-mh' ); ok( 'Monat klappt wieder zu', await t( 'getComputedStyle(document.querySelector(".mxtk-mo[data-m=\\"2026-10\\"] .mxtk-mb")).display==="none"' ) );
		// Themen-Auswahl mit Anzahl
		await p.click( '.mxtk-ddb' ); ok( 'Auswahl hat 6 Einträge', 6 === await t( 'document.querySelectorAll(".mxtk-o").length' ) );
		ok( 'Träume & Astral sammelt Klarträume und Astralreisen: 12', '12' === await txt( '.mxtk-o[data-f=traum] .mxtk-oz' ) ); ok( 'Klarträume gibt es nicht mehr', await t( '!document.querySelector(".mxtk-o[data-f=klartraum]")' ) ); ok( 'Fragen und Erfolge gibt es nicht mehr', await t( '!document.querySelector(".mxtk-o[data-f=frage]")&&!document.querySelector(".mxtk-o[data-f=erfolg]")' ) ); ok( 'Selbsterkenntnis hat die Erfolge: 4', '4' === await txt( '.mxtk-o[data-f=aspekt] .mxtk-oz' ) ); ok( 'Fragen & Sonstiges zählt Fragen, Meditation und altes Thema mit: 9', '9' === await txt( '.mxtk-o[data-f=sonst] .mxtk-oz' ) ); ok( '52 Wochen: 2', '2' === await txt( '.mxtk-o[data-f=woche52] .mxtk-oz' ) );
		await p.click( '.mxtk-o[data-f=traum]' ); await p.waitForFunction( 'document.querySelector(".mxtk-ddn b").textContent==="Träume & Astral"&&document.querySelectorAll(".mxtk-c").length===6' ); ok( 'Thema: November 10, Oktober 2', '10' === await txt( '.mxtk-mo[data-m="2026-11"] .mxtk-oz' ) && '2' === await txt( '.mxtk-mo[data-m="2026-10"] .mxtk-oz' ) && 2 === await t( 'document.querySelectorAll(".mxtk-mo").length' ) ); ok( 'Auswahl zeigt das Thema', ( await txt( '.mxtk-ddn b' ) ) === 'Träume & Astral' ); ok( 'Selbsterkenntnis statt Aspekte', ( await txt( '.mxtk-o[data-f=aspekt] .mxtk-on' ) ) === 'Selbsterkenntnis' );
		await p.click( '.mxtk-ddb' ); await p.click( '.mxtk-o[data-f=sonst]' ); await p.waitForFunction( 'document.querySelector(".mxtk-ddn b").textContent==="Fragen & Sonstiges"&&document.querySelectorAll(".mxtk-c").length===6' );
		await p.click( '.mxtk-ddb' ); await p.click( '.mxtk-o[data-f=woche52]' ); await p.waitForFunction( 'document.querySelectorAll(".mxtk-c").length===2' );
		// 52 Wochen: fremder Eintrag aus Woche 3 (Nicki ist in Woche 3, darf antworten), eigener Eintrag mit Menü
		await p.click( '.mxtk-c[data-k=w1]' ); await p.waitForSelector( '.mxtk-d[data-k=w1]' ); ok( 'Wochentitel steht im Kopf', ( await txt( '.mxtk-d .mxtk-dt' ) ).includes( 'Woche 3: Träumen' ) );
		await p.fill( '.mxtk-ax', 'Antwort auf den Wocheneintrag' ); await p.click( '[data-akt=antwort]' ); await p.waitForSelector( '.mxtk-d[data-k=w1] .mxtk-r' ); ok( 'Antwort bei 52 Wochen gespeichert', ( await txt( '.mxtk-d .mxtk-ah' ) ) === '1 Antwort' );
		await p.click( '.mxtk-c[data-k=w2]' ); await p.waitForSelector( '.mxtk-d[data-k=w2]' ); await p.click( '.mxtk-me' ); ok( 'Eigener Wocheneintrag: Nicht mehr teilen', ( await txt( '.mxtk-mn' ) ).includes( 'Nicht mehr teilen' ) );
		await p.click( '[data-akt=frage-teilen]' ); await p.click( '[data-akt=teilen]' ); await p.waitForFunction( '!document.querySelector(".mxtk-c[data-k=w2]")' ); ok( 'Nicht mehr geteilt: Karte weg', '1 Beitrag' === await txt( '.mxtk-ddz' ) );
		// Neuer Beitrag
		await p.click( '.mxtk-ddb' ); await p.click( '.mxtk-o[data-f=""]' ); await p.waitForFunction( 'document.querySelector(".mxtk-ddn b").textContent==="Alle Themen"&&document.querySelectorAll(".mxtk-c").length===6' );
		await p.click( '.mxtk-nb' ); await p.click( '[data-akt=neu]' ); ok( 'Leerer Beitrag wird abgelehnt', ( await txt( '.mxtk-msg' ) ).includes( 'zuerst etwas' ) );
		await p.selectOption( '.mxtk-nt', 'erlebt' ); await p.fill( '.mxtk-nx', 'Ganz neuer Beitrag\nmit zweiter Zeile' ); await p.click( '[data-akt=neu]' ); await p.waitForSelector( '.mxtk-box .mxtk-d[data-k=a29]' );
		ok( 'Neuer Beitrag steht oben in der Liste und ist offen', await t( '[].slice.call(document.querySelectorAll(".mxtk-c"),0,2).some(function(c){return c.getAttribute("data-k")==="a29"&&c.classList.contains("on")})' ) ); ok( 'Gesamtzahl jetzt 29', '29 Beiträge' === await txt( '.mxtk-ddz' ) );
		// Bearbeiten, Thema wechseln
		await p.click( '.mxtk-me' ); await p.click( '[data-akt=bearb-auf]' ); await p.fill( '.mxtk-db>.mxtk-ef .mxtk-ex', 'Geänderter Beitrag' ); await p.selectOption( '.mxtk-et', 'aspekt' ); await p.click( '[data-akt=bearb]' );
		await p.waitForFunction( 'document.querySelector(".mxtk-d .mxtk-tx").textContent==="Geänderter Beitrag"' ); ok( 'Bearbeitet: Thema und Hinweis', ( await txt( '.mxtk-d .mxtk-dt' ) ).includes( 'Selbsterkenntnis' ) && ( await txt( '.mxtk-d .mxtk-m' ) ).includes( 'bearbeitet' ) );
		// Antworten, Antwort bearbeiten und löschen
		await p.fill( '.mxtk-ax', 'Meine Antwort' ); await p.click( '[data-akt=antwort]' ); await p.waitForSelector( '.mxtk-d[data-k=a29] .mxtk-r' ); ok( 'Karte zählt die Antwort', ( await txt( '.mxtk-c[data-k=a29] .mxtk-c3' ) ).includes( '💬 1' ) );
		await p.click( '[data-akt=a-bearb-auf]' ); await p.fill( '.mxtk-r .mxtk-ex', 'Antwort geändert' ); await p.click( '[data-akt=abearb]' ); await p.waitForFunction( 'document.querySelector(".mxtk-r .mxtk-tx").textContent==="Antwort geändert"' );
		await p.click( '[data-akt=a-frage]' ); await p.click( '[data-akt=aloeschen]' ); await p.waitForFunction( '!document.querySelector(".mxtk-d .mxtk-r")' ); ok( 'Antwort gelöscht', ( await txt( '.mxtk-d .mxtk-ah' ) ) === 'Noch keine Antwort' );
		// Liken (fremder Beitrag), Melden gibt es beim eigenen nicht
		ok( 'Eigener Beitrag: kein Melden', ! ( await t( 'document.querySelector(".mxtk-mn").textContent' ) ).includes( 'Melden' ) );
		await p.click( '.mxtk-mehr' ); await p.waitForSelector( '.mxtk-c[data-k=a3]' ); await p.click( '.mxtk-c[data-k=a2]' ); await p.waitForSelector( '.mxtk-d[data-k=a2]' ); await p.click( '.mxtk-d .mxtk-lb' ); await p.waitForFunction( 'document.querySelector(".mxtk-d .mxtk-lb").classList.contains("on")' ); ok( 'Like zählt und nennt den Namen', ( await txt( '.mxtk-d .mxtk-ln' ) ) === 'Gefällt dir' );
		ok( 'Anonym geteilter Beitrag zeigt keinen Namen', ( await txt( '.mxtk-c[data-k=a3] .mxtk-c1 b' ) ) === 'Anonym' );
		// Löschen (Admin, fremder Beitrag) und Papierkorb
		await p.click( '.mxtk-me' ); await p.click( '[data-akt=frage-loeschen]' ); await p.click( '[data-akt=loeschen]' ); await p.waitForFunction( '!document.querySelector(".mxtk-c[data-k=a2]")' ); ok( 'Gelöscht: Zahl sinkt', '28 Beiträge' === await txt( '.mxtk-ddz' ) );
		await p.waitForSelector( '.mxtk-box .mxtk-d' ); ok( 'Nach dem Löschen ist wieder ein Beitrag offen', 1 === await t( 'document.querySelectorAll(".mxtk-c.on").length' ) );
		await p.click( '[data-akt=papierkorb]' ); await p.waitForFunction( 'document.querySelectorAll("[data-akt=wieder]").length===3' ); await p.click( '[data-akt=wieder][data-art=p][data-id="2"]' ); await p.waitForSelector( '.mxtk-c[data-k=a2]' ); ok( 'Wiederhergestellt', '29 Beiträge' === await txt( '.mxtk-ddz' ) );
		// Alles gelesen
		ok( 'Vorher gibt es Neues', await t( '!!document.querySelector(".mxtk-c.n")' ) ); await p.click( '[data-akt=gelesen]' ); await p.waitForFunction( '!document.querySelector(".mxtk-c.n")' ); ok( 'Alles gelesen: Knopf weg', await t( '!document.querySelector("[data-akt=gelesen]")' ) );
		ok( 'Am Computer wurde die Seite nie neu geladen', 0 === nav );
		await p.reload(); await p.waitForSelector( '.mxtk-box .mxtk-d' ); ok( 'Gelesen bleibt nach dem Neuladen', await t( '!document.querySelector(".mxtk-c.n")' ) );
		// Direktlink aus der Antwort-Mail
		await p.goto( B + '/?ansicht=austausch#p5' ); await p.waitForSelector( '.mxtk-box .mxtk-d[data-k=a5]' ); ok( 'Direktlink öffnet den Beitrag', true );
		await p.goto( B + '/?ansicht=austausch&thema=woche52' ); await p.waitForSelector( '.mxtk-c' ); ok( 'Alter Link auf 52 Wochen', '52 Wochen' === await txt( '.mxtk-ddn b' ) );
		await c.close();
		// ---- Handy, als Mitglied (Maria, Woche 1) ----
		c = await b.newContext( { viewport: { width: 390, height: 800 }, isMobile: true, hasTouch: true } ); p = await c.newPage(); p.on( 'pageerror', e => errs.push( e.message ) );
		await p.goto( B + '/?als=2' ); await p.waitForSelector( '.mxtk-c' ); const t2 = s => p.evaluate( s );
		ok( 'Handy: nichts offen, Liste sichtbar', await t2( '!document.querySelector(".mxtk").classList.contains("offen")&&getComputedStyle(document.querySelector(".mxtk-de")).display==="none"' ) );
		ok( 'Handy: Überschrift einzeilig', await t2( 'document.querySelector(".mxtk-kopf h2").offsetHeight<30' ) ); ok( 'Handy: nichts ragt über den Rand', await t2( 'document.documentElement.scrollWidth<=document.documentElement.clientWidth' ) );
		ok( 'Mitglied sieht keinen Papierkorb', await t2( '!document.querySelector("[data-akt=papierkorb]")' ) );
		await p.evaluate( 'document.querySelector(".mxtk-c[data-k=a29]").scrollIntoView({block:"center"})' ); const y0 = await t2( 'window.pageYOffset' ); await p.click( '.mxtk-c[data-k=a29]' ); await p.waitForSelector( '.mxtk-box .mxtk-d[data-k=a29]' );
		ok( 'Handy: Karte ersetzt die Liste', await t2( 'getComputedStyle(document.querySelector(".mxtk-li")).display==="none"&&getComputedStyle(document.querySelector(".mxtk-de")).display==="block"' ) ); ok( 'Handy: Karte liegt in der Seite (nicht fest)', 'static' === await t2( 'getComputedStyle(document.querySelector(".mxtk-de")).position' ) );
		await p.click( '.mxtk-me' ); ok( 'Fremder Beitrag: nur Melden', ( await p.textContent( '.mxtk-mn' ) ).trim() === '⚑ Melden' ); await p.click( '[data-akt=melden]' ); await p.waitForFunction( 'document.querySelector(".mxtk-msg").textContent.includes("Danke")' );
		await p.goBack(); await p.waitForFunction( '!document.querySelector(".mxtk").classList.contains("offen")' ); ok( 'Handy: Zurück-Taste schließt die Karte, Seite bleibt', ( await t2( 'location.search' ) ).includes( 'als=2' ) ); ok( 'Handy: Liste steht wieder an der alten Stelle', Math.abs( y0 - await t2( 'window.pageYOffset' ) ) < 40 );
		await p.click( '.mxtk-c[data-k=w1]' ); await p.waitForSelector( '.mxtk-d[data-k=w1]' ); ok( 'Woche noch nicht offen: kein Antwortfeld', await t2( '!document.querySelector(".mxtk-d .mxtk-ax")&&document.querySelector(".mxtk-d .mxtk-hinw").textContent.includes("noch nicht geöffnet")' ) );
		await p.click( '.mxtk-zu' ); await p.waitForFunction( '!document.querySelector(".mxtk").classList.contains("offen")' );
		await p.click( '.mxtk-nb' ); ok( 'Handy: Schreiben öffnet als Karte', await t2( '!document.querySelector(".mxtk-sf").hidden&&document.querySelector(".mxtk").classList.contains("offen")' ) );
		await c.close();
		// ---- Admin sieht die Meldung ----
		c = await b.newContext( { viewport: { width: 1280, height: 900 } } ); p = await c.newPage(); p.on( 'pageerror', e => errs.push( e.message ) ); await p.goto( B + '/?als=1' ); await p.waitForSelector( '.mxtk-box .mxtk-d' );
		ok( 'Admin sieht gemeldet', ( await p.textContent( '.mxtk-c[data-k=a29]' ) ).includes( 'gemeldet' ) ); await p.click( '.mxtk-c[data-k=a29]' ); await p.waitForSelector( '.mxtk-d[data-k=a29]' ); await p.click( '.mxtk-me' ); await p.click( '[data-akt=frei]' ); await p.waitForFunction( '!document.querySelector(".mxtk-c[data-k=a29]").textContent.includes("gemeldet")' );
		await c.close();
	} catch ( e ) { console.log( 'FEHLER (Abbruch): ' + e.message.split( '\n' )[0] ); fehler++; }
	ok( 'keine JavaScript-Fehler: ' + errs.join( ' | ' ), 0 === errs.length );
	await b.close(); srv.kill();
	console.log( fehler ? 'FEHLER (' + fehler + ')' : 'ALLES OK (Talk & Austausch im Browser)' ); process.exit( fehler ? 1 : 0 );
} )();
