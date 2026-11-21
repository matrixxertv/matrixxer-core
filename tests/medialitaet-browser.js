// Browser-Test für Medialität (modules/117-medialitaet.php): startet die Test-Bühne tests/medialitaet-seite.php und klickt alles durch.
//   NODE_PATH=/pfad/zu/node_modules node tests/medialitaet-browser.js      (mit SHOTS=/ordner entstehen Bildschirmfotos)
const { chromium } = require( 'playwright' ); const { spawn } = require( 'child_process' ); const path = require( 'path' );
const PORT = 8793, B = 'http://127.0.0.1:' + PORT, SH = process.env.SHOTS || ''; let fehler = 0; function ok( n, v ) { if ( process.env.V ) console.log( '  .. ' + n + ' => ' + !! v ); if ( ! v ) { console.log( 'FEHLER: ' + n ); fehler++; } }
( async () => {
	const srv = spawn( 'php', [ '-S', '127.0.0.1:' + PORT, path.join( __dirname, 'medialitaet-seite.php' ) ], { stdio: 'ignore' } ); await new Promise( r => setTimeout( r, 900 ) );
	const b = await chromium.launch(); const errs = [];
	try {
		for ( const [ name, w, hh ] of [ [ 'desktop', 1280, 900 ], [ 'handy', 390, 800 ] ] ) {
			const c = await b.newContext( { viewport: { width: w, height: hh } } ); const p = await c.newPage(); p.on( 'pageerror', e => errs.push( e.message ) );
			const t = s => p.evaluate( s ), txt = s => p.textContent( s ), foto = async n => { if ( SH ) { await p.waitForTimeout( 350 ); await p.screenshot( { path: path.join( SH, 'medial-' + name + '-' + n + '.png' ), fullPage: ! ( await t( '!!document.querySelector(".mxme-ov:not([hidden])")' ) ) } ); } };
			let nav = 0; await p.goto( B + '/?reset=1&tag=2026-11-20' ); await p.waitForSelector( '.mxme-bk' ); p.on( 'framenavigated', () => nav++ );
			// Leere Seite: Aufbau
			ok( name + ': Erklärkachel, breite Fundament-Karte, vier Bild-Karten, vier Überblick-Kacheln', 1 === await t( 'document.querySelectorAll(".mxme-ek").length' ) && 1 === await t( 'document.querySelectorAll(".mxme-bk.breit").length' ) && 4 === await t( 'document.querySelectorAll(".mxme-g .mxme-bk").length' ) && 4 === await t( 'document.querySelectorAll(".mxme-ut").length' ) );
			ok( name + ': Übung für heute ist die erste im Fundament', ( await txt( '.mxme-ht b' ) ) === 'Stirnmitte spüren' && ( await txt( '.mxme-ht small' ) ) === 'Deine Übung für heute' );
			ok( name + ': Bild-Karten sind gleich groß', await t( '(function(){var k=document.querySelectorAll(".mxme-g .mxme-bk"),h=k[0].offsetHeight,w=k[0].offsetWidth;for(var i=1;i<k.length;i++){if(Math.abs(k[i].offsetHeight-h)>1||Math.abs(k[i].offsetWidth-w)>1)return false}return true})()' ) );
			if ( 'desktop' === name ) { ok( 'desktop: Erklärkachel links, Karten rechts', await t( 'document.querySelector(".mxme-ek").getBoundingClientRect().right<document.querySelector(".mxme-re").getBoundingClientRect().left' ) ); }
			ok( name + ': nichts ragt über den Rand', await t( 'document.documentElement.scrollWidth<=window.innerWidth' ) ); await foto( '1-leer' );
			// Meine Erfolge (seit 1.519.0): in der Erklärkachel über der Übung für heute; am Desktop offen, am Handy zugeklappt; ohne Einträge steht ein Satz
			ok( name + ': Meine Erfolge steht in der Erklärkachel über der Übung für heute', await t( '(function(){var d=document.querySelector(".mxme-ek .mxme-erf"),h=document.querySelector(".mxme-ht");return !!d&&d.getBoundingClientRect().bottom<=h.getBoundingClientRect().top+1})()' ) );
			ok( name + ': Meine Erfolge ist am Desktop offen und am Handy zugeklappt', ( 'desktop' === name ) === await t( 'document.querySelector(".mxme-erf").open' ) );
			ok( name + ': Meine Erfolge ohne Einträge zeigt einen Satz und "Noch leer"', 0 === await t( 'document.querySelectorAll(".mxme-erf .er").length' ) && /Noch leer/.test( await txt( '.mxme-erf summary' ) ) && /sobald du die erste Übung festhältst/.test( await txt( '.mxme-erf .le' ) ) );
			// Übung ohne Zähler: Karte, Übung, speichern
			await p.click( '.mxme-ht' ); await p.waitForSelector( '.mxme-sh .mxme-an' ); ok( name + ': Übung öffnet als Karte', ( await txt( '.mxme-kh b' ) ) === 'Stirnmitte spüren' ); await foto( '2-uebung' );
			await p.click( '[data-akt=save]' ); await p.waitForFunction( 'document.getElementById("mxme-msg").textContent!==""' ); ok( name + ': leer speichern wird abgelehnt', ( await txt( '#mxme-msg' ) ).includes( 'Wähle aus' ) );
			await p.click( '.mxme-r[data-r=j]' ); await p.fill( '#mxme-t', 'Deutliches Kribbeln' ); await p.click( '[data-akt=save]' ); await p.waitForSelector( '.mxme-lb' );
			ok( name + ': nach dem Speichern die Karte Fundament, Übung abgehakt', ( await txt( '.mxme-kh b' ) ) === 'Fundament' && 1 === await t( 'document.querySelectorAll(".mxme-ul.ok").length' ) && 2 === await t( 'document.querySelectorAll(".mxme-lb").length' ) && 21 === await t( 'document.querySelectorAll(".mxme-ul").length' ) ); await foto( '3-karte' );
			await p.click( '.mxme-x' ); ok( name + ': Kachel zeigt Stand und Haken für heute', ( await txt( '.mxme-bk.breit .st' ) ).includes( '1 von 21 geübt' ) && 1 === await t( 'document.querySelectorAll(".mxme-bk.breit .ok").length' ) && ( await txt( '.mxme-ht small' ) ).includes( 'Heute schon geübt' ) );
			ok( name + ': Meine Erfolge füllt sich nach der ersten Übung ohne Neuladen (Geübt, Geschafft, Erstes Mal)', await t( '(function(){var z=[].map.call(document.querySelectorAll(".mxme-erf .er b"),function(x){return x.textContent});return z.indexOf("Geübt")>-1&&z.indexOf("Geschafft")>-1&&z.indexOf("Erstes Mal")>-1&&/1 Übung an 1 Tag/.test(document.querySelector(".mxme-erf").textContent)&&/Highlights/.test(document.querySelector(".mxme-erf summary").textContent)})()' ) );
			// Raten: Rot oder Schwarz, 20 Züge
			await p.click( '.mxme-bk[data-k=sehen]' ); await p.click( '.mxme-ul[data-b=sehen][data-u="5"]' ); await p.waitForSelector( '#mxme-wz .mxme-opt' );
			for ( let i = 0; i < 20; i++ ) { await p.click( '#mxme-wz .mxme-opt >> nth=0' ); }
			await p.waitForSelector( '#mxme-fo [data-akt=save]' ); ok( name + ': nach 20 Zügen steht das Ergebnis mit Zufallswert', ( await txt( '#mxme-fo .mxme-gr' ) ).includes( 'von 20' ) && ( await txt( '#mxme-fo .mxme-gr' ) ).includes( 'Zufall wäre 10' ) ); await foto( '4-raten' );
			await p.click( '[data-akt=save]' ); await p.waitForSelector( '.mxme-ul[data-b=sehen][data-u="5"].ok' );
			// Absicht: Würfel mit Auswahl als Dropdown (mehr als 3 Möglichkeiten)
			await p.click( '.mxme-x' ); await p.click( '.mxme-bk[data-k=geist]' ); await p.click( '.mxme-ul[data-b=kinese][data-u="8"]' ); await p.waitForSelector( '#mxme-sel' );
			ok( name + ': sechs Möglichkeiten stehen im Dropdown', 7 === await t( 'document.querySelectorAll("#mxme-sel option").length' ) && 0 === await t( 'document.querySelectorAll("#mxme-wz .mxme-opt").length' ) );
			await p.selectOption( '#mxme-sel', '3' ); await p.click( '[data-akt=will]' ); await p.waitForSelector( '#mxme-fo [data-akt=save]', { timeout: 15000 } ); ok( name + ': 30 Würfe, Zufall wäre 5', ( await txt( '#mxme-fo .mxme-gr' ) ).includes( 'von 30' ) && ( await txt( '#mxme-fo .mxme-gr' ) ).includes( 'Zufall wäre 5' ) );
			await p.click( '[data-akt=save]' ); await p.waitForSelector( '.mxme-ul[data-b=kinese][data-u="8"].ok' );
			// Für zwei: Farbe senden
			await p.click( '.mxme-x' ); await p.click( '.mxme-bk[data-k=verb]' ); await p.click( '.mxme-ul[data-b=tele][data-u="0"]' ); await p.waitForSelector( '[data-akt=send]' );
			ok( name + ': Sender sieht eine der vier Farben, Link zu Talk', [ 'Rot', 'Gelb', 'Grün', 'Blau' ].includes( await txt( '#mxme-wz .mxme-gr b' ) ) && ( await txt( '.mxme-kb' ) ).includes( 'Übungspartner' ) );
			for ( let i = 0; i < 10; i++ ) { await p.click( '[data-akt=send][data-j="' + ( i < 3 ? 1 : 0 ) + '"]' ); }
			await p.waitForSelector( '#mxme-fo [data-akt=save]' ); ok( name + ': 3 von 10, Zufall wäre 2,5', ( await txt( '#mxme-fo .mxme-gr' ) ).includes( '3 von 10' ) && ( await txt( '#mxme-fo .mxme-gr' ) ).includes( '2,5' ) ); await p.click( '[data-akt=save]' ); await p.waitForSelector( '.mxme-ul[data-b=tele][data-u="0"].ok' );
			// Zielbild: erst Eindruck, dann Bild
			await p.click( '.mxme-x' ); await p.click( '.mxme-bk[data-k=geist]' ); await p.click( '.mxme-ul[data-b=fern][data-u="4"]' ); await p.waitForSelector( '[data-akt=zielneu]' );
			ok( name + ': vor dem Eindruck ist kein Bild zu sehen', 0 === await t( 'document.querySelectorAll(".mxme-zb").length' ) );
			await p.click( '[data-akt=zielneu]' ); await p.waitForFunction( 'document.getElementById("mxme-msg").textContent!==""' ); ok( name + ': ohne Eindruck kein Bild', ( await txt( '#mxme-msg' ) ).includes( 'zuerst deinen Eindruck' ) );
			await p.fill( '#mxme-t', 'Etwas Hohes, Spitzes, kühl' ); await p.click( '[data-akt=zielneu]' ); await p.waitForSelector( '.mxme-zb' ); await foto( '5-zielbild' );
			await p.click( '.mxme-r[data-r=t]' ); await p.click( '[data-akt=save]' ); await p.waitForSelector( '.mxme-ul[data-b=fern][data-u="4"].ok' );
			// Ziel von morgen: heute gesperrt
			await p.click( '.mxme-ul[data-b=fern][data-u="9"]' ); await p.waitForSelector( '[data-akt=zielneu]' ); await p.fill( '#mxme-t', 'Rund und warm' ); await p.click( '[data-akt=zielneu]' ); await p.waitForFunction( 'document.querySelector("#mxme-zi").textContent.indexOf("Ab morgen")>-1' );
			ok( name + ': Ziel von morgen lässt sich heute nicht aufdecken', 0 === await t( 'document.querySelectorAll("[data-akt=zielauf]").length' ) && 0 === await t( 'document.querySelectorAll(".mxme-zb").length' ) );
			// Bild der Woche: am Freitag gesperrt
			await p.click( '.mxme-x' ); await p.click( '.mxme-bk[data-k=verb]' ); await p.click( '.mxme-ul[data-b=tele][data-u="9"]' ); await p.waitForSelector( '[data-akt=wochet]' ); await p.fill( '#mxme-t', 'Wasser, Bewegung' ); await p.click( '[data-akt=wochet]' ); await p.waitForFunction( 'document.querySelector("#mxme-zi").textContent.indexOf("am Sonntag")>-1' );
			ok( name + ': Bild der Woche bleibt bis Sonntag verdeckt', 0 === await t( 'document.querySelectorAll("[data-akt=wocheauf]").length' ) );
			// Im Überblick
			await p.click( '.mxme-x' ); ok( name + ': Überblick zählt mit', ( await txt( '.mxme-ut[data-ue=verlauf] small' ) ) === '5 Einträge' && ( await txt( '.mxme-ut[data-ue=weg] small' ) ) === '5 von 101 Übungen' && ( await txt( '.mxme-ut[data-ue=quote] small' ) ).includes( 'von 60 Treffern' ) ); await foto( '6-seite' );
			await p.click( '.mxme-ut[data-ue=quote]' ); await p.waitForSelector( '.mxme-qz' ); ok( name + ': Trefferquote zeigt drei Zähler-Übungen mit Zufallswert', 3 === await t( 'document.querySelectorAll(".mxme-qz .mxme-bar u").length' ) ); await foto( '7-quote' );
			await p.click( '.mxme-x' ); await p.click( '.mxme-ut[data-ue=weg]' ); await p.waitForSelector( '.mxme-qz' ); ok( name + ': Mein Weg zeigt zehn Lernbereiche', 10 === await t( 'document.querySelectorAll(".mxme-qz").length' ) ); await foto( '8-weg' );
			await p.click( '.mxme-x' ); await p.click( '.mxme-ut[data-ue=verlauf]' ); await p.waitForSelector( '.mxme-ve' ); ok( name + ': Verlauf hat Suche, Jahr und Monat in einer Zeile und 5 Einträge', 5 === await t( 'document.querySelectorAll(".mxme-ve").length' ) && await t( '(function(){var a=document.getElementById("mxme-fq").getBoundingClientRect(),b=document.getElementById("mxme-fm").getBoundingClientRect();return Math.abs(a.top-b.top)<3})()' ) ); await foto( '9-verlauf' );
			await p.fill( '#mxme-fq', 'kribbeln' ); ok( name + ': Suche findet die Notiz', 1 === await t( 'document.querySelectorAll(".mxme-ve").length' ) );
			await p.click( '.mxme-ve' ); await p.fill( '#mxme-et', 'Geänderte Notiz' ); await p.click( '[data-akt=edit]' ); await p.waitForFunction( '!document.getElementById("mxme-et")' ); await p.fill( '#mxme-fq', '' ); ok( name + ': Eintrag lässt sich ändern', ( await txt( '.mxme-vl, #mxme-vl' ) ).includes( 'Geänderte Notiz' ) );
			await p.click( '.mxme-ve >> nth=0' ); await p.click( '[data-akt=del]' ); ok( name + ': Löschen fragt nach', ( await txt( '[data-akt=del]' ) ) === 'Wirklich löschen?' ); await p.click( '[data-akt=del]' ); await p.waitForFunction( 'document.querySelectorAll(".mxme-ve").length===4' );
			await p.click( '.mxme-x' ); await p.click( '.mxme-ut[data-ue=journal]' ); await p.waitForSelector( '.mxme-kb' ); ok( name + ': Journal zeigt nur Einträge mit Notiz', await t( '[].every.call(document.querySelectorAll(".mxme-ve"),function(x){return !!x.querySelector("p")})' ) );
			await p.keyboard.press( 'Escape' ); ok( name + ': Escape schließt die Karte', await t( 'document.querySelector(".mxme-ov").hidden' ) );
			// Sonntag: Bild der Woche und Ziel von morgen lassen sich aufdecken
			nav = 0; await p.goto( B + '/?tag=2026-11-22' ); await p.waitForSelector( '.mxme-bk' ); await p.click( '.mxme-bk[data-k=verb]' ); await p.click( '.mxme-ul[data-b=tele][data-u="9"]' ); await p.waitForSelector( '[data-akt=wocheauf]' ); await p.click( '[data-akt=wocheauf]' ); await p.waitForSelector( '.mxme-zb' ); const wb = await txt( '.mxme-gr b' );
			await p.click( '.mxme-r[data-r=n]' ); await p.click( '[data-akt=save]' ); await p.waitForSelector( '.mxme-ul[data-b=tele][data-u="9"].ok' ); ok( name + ': Bild der Woche am Sonntag aufgedeckt und gespeichert (' + wb + ')', wb.length > 2 );
			await p.click( '.mxme-x' ); await p.click( '.mxme-bk[data-k=geist]' ); await p.click( '.mxme-ul[data-b=fern][data-u="9"]' ); await p.waitForSelector( '[data-akt=zielauf]' ); await p.click( '[data-akt=zielauf]' ); await p.waitForSelector( '.mxme-zb' ); ok( name + ': Ziel von morgen am nächsten Tag aufgedeckt', true );
			ok( name + ': die Seite wurde nie neu geladen', nav <= 1 );
			await c.close();
		}
		ok( 'Keine JavaScript-Fehler: ' + errs.join( ' | ' ), 0 === errs.length );
	} catch ( e ) { console.log( 'FEHLER (Abbruch): ' + e.message ); fehler++; }
	await b.close(); srv.kill(); console.log( fehler ? fehler + ' Fehler' : 'Medialität im Browser: alles in Ordnung' ); process.exit( fehler ? 1 : 0 );
} )();
