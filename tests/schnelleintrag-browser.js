// Browser-Test für den Schnelleintrag (seit 1.528.0): startet die Test-Bühne tests/schnelleintrag-seite.php und klickt alles durch.
//   NODE_PATH=$(npm root -g) node tests/schnelleintrag-browser.js      (mit SHOTS=/ordner entstehen Bildschirmfotos)
const { chromium } = require( 'playwright' ); const { spawn } = require( 'child_process' ); const path = require( 'path' );
const PORT = 8797, B = 'http://127.0.0.1:' + PORT, SH = process.env.SHOTS || ''; let fehler = 0; function ok( n, v ) { if ( process.env.V ) console.log( '  .. ' + n + ' => ' + !! v ); if ( ! v ) { console.log( 'FEHLER: ' + n ); fehler++; } }
( async () => {
	const srv = spawn( 'php', [ '-S', '127.0.0.1:' + PORT, path.join( __dirname, 'schnelleintrag-seite.php' ) ], { stdio: 'ignore' } ); await new Promise( r => setTimeout( r, 900 ) );
	const b = await chromium.launch(); const errs = [];
	try {
		for ( const [ name, w, hh ] of [ [ 'desktop', 1280, 900 ], [ 'handy', 390, 800 ] ] ) {
			const p = await b.newPage( { viewport: { width: w, height: hh } } ); p.on( 'pageerror', e => errs.push( name + ': ' + e.message ) ); p.on( 'dialog', d => d.accept() );
			const t = s => p.evaluate( s ), foto = async n => { if ( SH ) { await p.waitForTimeout( 300 ); await p.screenshot( { path: path.join( SH, 'qe-' + name + '-' + n + '.png' ) } ); } };
			const knopf = '[data-mxqe]:visible', zuWarten = () => p.waitForFunction( () => ! document.querySelector( '.mxqe-ov' ) );
			const schnell = async ( a, text, wahl ) => { await p.click( knopf ); await p.waitForSelector( '.mxqe-g4' ); await p.click( '.mxqe-k[data-a="' + a + '"]' ); await p.waitForSelector( '.mxqe-ta' ); if ( wahl ) { await p.selectOption( '.mxqe-bd .mxqe-sel', wahl ); } if ( text ) { await p.fill( '.mxqe-ta', text ); } await p.click( '.mxqe-fu .mxqe-pr' ); await zuWarten(); };
			await p.goto( B + '/?reset=1&seite=se' ); await p.waitForSelector( '.mxbn-stk.breit' ); await p.waitForTimeout( 600 );
			// Aufruf: am Desktop im Kreis-Menü vor „Mein Tag“, am Handy schwebend unten rechts
			if ( 'desktop' === name ) {
				ok( name + ': Knopf steht im Kreis-Menü direkt vor „Mein Tag“ und der schwebende Knopf ist weg', await t( '(function(){var a=document.querySelector(".mxa-mini .k-schnell");return !!a&&a.nextElementSibling.classList.contains("k-todo")&&getComputedStyle(document.querySelector(".mxqe-fab")).display==="none"})()' ) );
			} else {
				ok( name + ': schwebender Knopf unten rechts: kleiner runder Knopf ohne Text', await t( '(function(){var f=document.querySelector(".mxqe-fab"),r=f.getBoundingClientRect();return Math.round(r.width)===56&&Math.round(r.height)===56&&!f.querySelector("span")&&r.right>window.innerWidth-30&&r.bottom>window.innerHeight-40})()' ) );
			}
			// Karte: 16 gleich große Kacheln in 4×4
			await p.click( knopf ); await p.waitForSelector( '.mxqe-g4' ); await p.waitForTimeout( 350 ); // die Karte fährt kurz herein
			const g = await t( '(function(){var k=[].slice.call(document.querySelectorAll(".mxqe-k")),h=k.map(function(x){return Math.round(x.getBoundingClientRect().height)}),ww=k.map(function(x){return Math.round(x.getBoundingClientRect().width)}),tops={};k.forEach(function(x){tops[Math.round(x.getBoundingClientRect().top)]=1});var sh=document.querySelector(".mxqe-sh").getBoundingClientRect();return {n:k.length,gleich:Math.max.apply(null,h)-Math.min.apply(null,h)<=1&&Math.max.apply(null,ww)-Math.min.apply(null,ww)<=1,reihen:Object.keys(tops).length,ueber:k.some(function(x){return x.scrollWidth>x.clientWidth+1}),passt:sh.bottom<=window.innerHeight+1&&sh.top>=0}})()' );
			ok( name + ': 16 Kacheln, alle gleich groß, vier Reihen', 16 === g.n && g.gleich && 4 === g.reihen ); ok( name + ': oben steht die Erklärung „Du hast gerade keine Zeit?“', /Du hast gerade keine Zeit\?/.test( await p.textContent( '.mxqe-ek' ) ) && /in Ruhe durch/.test( await p.textContent( '.mxqe-ek' ) ) ); ok( name + ': kein Kachel-Text ragt über und die Karte passt auf den Bildschirm', ! g.ueber && g.passt ); await foto( '1-kacheln' );
			// Eingabe: Textfeld hat sofort den Fokus, ohne Text kommt ein Hinweis
			await p.click( '.mxqe-k[data-a="trig"]' ); await p.waitForSelector( '.mxqe-ta' ); ok( name + ': Textfeld hat sofort den Fokus', await t( 'document.activeElement===document.querySelector(".mxqe-ta")' ) );
			await p.click( '.mxqe-fu .mxqe-pr' ); ok( name + ': ohne Text wird nicht gespeichert', /schreib/.test( await p.textContent( '.mxqe-je' ) ) );
			await p.fill( '.mxqe-ta', 'Kollege übergeht mich' ); await foto( '2-eingabe' ); await p.click( '.mxqe-fu .mxqe-pr' ); await zuWarten();
			await p.waitForFunction( () => /1/.test( ( [].filter.call( document.querySelectorAll( '[data-mxqe-n]' ), x => x.offsetParent )[0] || {} ).textContent || '' ) ); ok( name + ': nach dem Speichern schließt die Karte und der Knopf zeigt die Zahl 1', true );
			// Aspekt braucht die Auswahl; Reality Switch hat die Art mit Erklärung
			await p.click( knopf ); await p.waitForSelector( '.mxqe-g4' ); await p.click( '.mxqe-k[data-a="asp"]' ); await p.waitForSelector( '.mxqe-bd .mxqe-sel' ); await p.click( '.mxqe-fu .mxqe-pr' ); ok( name + ': Aspekt ohne Auswahl wird nicht gespeichert', /am Steuer/.test( await p.textContent( '.mxqe-je' ) ) );
			ok( name + ': 16 Oberaspekte zur Auswahl', 17 === await t( 'document.querySelector(".mxqe-bd .mxqe-sel").options.length' ) ); await p.selectOption( '.mxqe-bd .mxqe-sel', 'Der Wütende' ); await p.click( '.mxqe-fu .mxqe-pr' ); await zuWarten();
			await p.click( knopf ); await p.waitForSelector( '.mxqe-g4' ); await p.click( '.mxqe-k[data-a="rs"]' ); await p.waitForSelector( '.mxqe-bd .mxqe-sel' ); await p.selectOption( '.mxqe-bd .mxqe-sel', 'b' ); ok( name + ': Reality Switch: drei Arten, je mit Erklärung', 3 === await t( 'document.querySelector(".mxqe-bd .mxqe-sel").options.length' ) && /Zeitlücke|reißt kurz ab/.test( await p.textContent( '.mxqe-er' ) ) );
			await p.fill( '.mxqe-ta', 'Plötzlich war eine Stunde weg' ); await foto( '3-reality-switch' ); await p.click( '.mxqe-fu .mxqe-pr' ); await zuWarten();
			for ( const x of [ [ 'gs', 'Ich muss alles allein schaffen' ], [ 'ws', 'Steuerunterlagen' ], [ 'traum', 'Ich fliege über ein Meer', 'klar|nacht' ], [ 'tz', 'Uhr zeigt Unsinn' ], [ 'erk', 'Ich weiche aus, wenn es still wird' ], [ 'wahr', 'Heller Blitz hinter der Stirn', 'Zirbeldrüsenflash' ], [ 'syn', 'Dreimal 11:11' ], [ 'notiz', 'Für später' ], [ 'erf', 'Ruhig geblieben' ], [ 'lb', 'Sonne am Morgen' ], [ 'gef', 'Grundlos traurig' ] ] ) { await schnell( x[0], x[1], x[2] ); }
			// Hinweiszeile im Bereich und der Widerstand in seiner Karte
			await p.waitForFunction( () => /1 heute erkannt/.test( ( document.querySelector( '.mxbn-stk.breit' ) || {} ).innerText || '' ) ); ok( name + ': die Karte Widerstände dahinter zeigt den neuen Eintrag ohne Neuladen', true );
			await p.waitForSelector( '.mxqe-hz' ); ok( name + ': Hinweiszeile nennt die vier offenen Einträge der Selbsterkenntnis', /4 Schnelleinträge hier noch zu ergänzen/.test( await p.textContent( '.mxqe-hz' ) ) ); await foto( '4-hinweis' );
			await p.click( '.mxbn-stk.breit' ); await p.waitForSelector( '.mxbn-scard .mxbn-wsl .mxbn-wsr' ); ok( name + ': der Widerstand steht in der Karte Widerstände mit dem Hinweis zum Ergänzen', /Steuerunterlagen/.test( await p.textContent( '.mxbn-scard .mxbn-wsl' ) ) && /noch ergänzen/.test( await p.textContent( '.mxbn-scard .mxbn-wsl' ) ) );
			await p.goto( B + '/?seite=se' ); await p.waitForSelector( '.mxqe-hz' );
			// Sammelstelle: nach Bereich gegliedert, Lichtblick ist schon fertig
			await p.click( '.mxqe-hz' ); await p.waitForSelector( '.mxqe-b' );
			const s = await t( '(function(){var b=[].map.call(document.querySelectorAll(".mxqe-sh .mxqe-b>h4 span"),function(x){return x.textContent.replace(/^\\S+\\s/,"")});return {b:b.join("|"),n:document.querySelectorAll(".mxqe-sh .mxqe-b .mxqe-r").length,fertig:(document.querySelector(".mxqe-fd summary")||{}).textContent||"",ueber:document.documentElement.scrollWidth>window.innerWidth}})()' );
			ok( name + ': Sammelstelle zeigt die Bereiche in fester Reihenfolge', 'Selbsterkenntnis|Nachtlabor|Matrix & Realität|Wahrnehmungen & Erkenntnisse|Logbuch|Noch ohne Bereich' === s.b ); ok( name + ': 13 offene Einträge, der Lichtblick steht bei „Heute schon fertig“', 13 === s.n && /Heute schon fertig \(1\)/.test( s.fertig ) ); ok( name + ': nichts ragt über den Rand', ! s.ueber ); await foto( '5-sammelstelle' );
			if ( 'desktop' === name ) { ok( name + ': Liste links, Felder zum Ergänzen rechts daneben', await t( '(function(){var l=document.querySelector(".mxqe-sp").getBoundingClientRect(),r=document.querySelector(".mxqe-sp.re").getBoundingClientRect();return r.left>l.right-2&&Math.abs(r.top-l.top)<4&&r.width>300})()' ) ); }
			// Ergänzen: Widerstand braucht Wogegen und Ausweich-Form, danach ist er fertig
			await p.click( '.mxqe-r:has-text("Steuerunterlagen") .e' ); await p.waitForFunction( () => [].some.call( document.querySelectorAll( '.mxqe-sh .mxqe-lb' ), x => /Wie weichst du aus/.test( x.textContent ) ) ); await foto( '6-ergaenzen' );
			await p.click( '.mxqe-fu .mxqe-pr' ); ok( name + ': Widerstand ohne „Wogegen?“ wird nicht ergänzt', /wogegen/.test( await p.textContent( '.mxqe-sh .mxqe-je' ) ) );
			const wsf = 'desktop' === name ? '.mxqe-sp.re' : '.mxqe-bd'; const sel = await p.$$( wsf + ' select.mxqe-sel' ); await sel[0].selectOption( 'aufgabe' ); await sel[1].selectOption( 'aufschieben' ); ok( name + ': zur Ausweich-Form steht die Erklärung', /später/.test( await t( '[].map.call(document.querySelectorAll(".mxqe-sh .mxqe-er"),function(x){return x.textContent}).join(" ")' ) ) );
			await p.click( '.mxqe-fu .mxqe-pr' ); await p.waitForFunction( () => ! /Steuerunterlagen/.test( document.querySelector( '.mxqe-sh' ).innerText ) || /Heute schon fertig \(2\)/.test( document.querySelector( '.mxqe-sh' ).innerText ) ); ok( name + ': nach dem Ergänzen ist der Widerstand fertig', /Heute schon fertig \(2\)/.test( await p.textContent( '.mxqe-fd summary' ) ) );
			// „Passt so“ und Notiz zuordnen
			await p.click( '.mxqe-r:has-text("Dreimal 11:11") .p' ); await p.waitForFunction( () => /Heute schon fertig \(3\)/.test( ( document.querySelector( '.mxqe-fd summary' ) || {} ).textContent || '' ) ); ok( name + ': „Passt so“ hakt ab', true );
			await p.click( '.mxqe-r:has-text("Für später") .e' ); await p.waitForFunction( () => [].some.call( document.querySelectorAll( '.mxqe-sh .mxqe-lb' ), x => /Wohin gehört sie/.test( x.textContent ) ) ); const zs = await p.$$( wsf + ' select.mxqe-sel' ); await zs[0].selectOption( 'erk' ); await p.click( '.mxqe-fu .mxqe-pr' );
			await p.waitForFunction( () => document.querySelector( '.mxqe-sh .mxqe-b' ) && ! /Noch ohne Bereich/.test( document.querySelector( '.mxqe-sh' ).innerText ) ); ok( name + ': die Notiz ist zugeordnet und steht jetzt bei Wahrnehmungen & Erkenntnisse', 3 === await t( '(function(){var b=[].filter.call(document.querySelectorAll(".mxqe-sh .mxqe-b"),function(x){return /Wahrnehmungen/.test(x.querySelector("h4").textContent)})[0];return b?b.querySelectorAll(".mxqe-r").length:0})()' ) );
			await p.keyboard.press( 'Escape' ); await zuWarten(); ok( name + ': Escape schließt die Karte', true );
			// Medialität: breite Kachel „Wahrnehmungen & Erkenntnisse“ unter den vier Kacheln, öffnet die Karte
			await p.goto( B + '/?seite=me' ); await p.waitForSelector( '.mxme-ug .mxqe-ut' );
			ok( name + ': Kachel steht als breite Zeile in „Im Überblick“ und nennt die Zahl', await t( '(function(){var k=document.querySelector(".mxme-ug .mxqe-ut"),g=document.querySelector(".mxme-ug").getBoundingClientRect(),r=k.getBoundingClientRect();return Math.abs(r.width-(g.width))<30&&/4 Einträge/.test(k.innerText)&&document.querySelectorAll(".mxme-ug .mxqe-ut").length===1})()' ) ); await foto( '7-medialitaet' );
			await p.click( '.mxme-ug .mxqe-ut' ); await p.waitForSelector( '.mxqe-fi' ); ok( name + ': Karte zeigt Suche, Jahr und Monat in einer Zeile und vier Einträge', await t( '(function(){var f=document.querySelector(".mxqe-fi"),k=f.children,y=k[0].getBoundingClientRect().top;return k.length===3&&Math.abs(k[1].getBoundingClientRect().top-y)<3&&Math.abs(k[2].getBoundingClientRect().top-y)<3&&f.nextElementSibling.querySelectorAll(".mxqe-r").length===4})()' ) ); await foto( '8-karte' );
			await p.fill( '.mxqe-fi input', 'Blitz' ); ok( name + ': Suche filtert, die Wahrnehmung trägt „Zirbeldrüsenflash“', 1 === await t( 'document.querySelectorAll(".mxqe-fi + .mxqe-b .mxqe-r").length' ) && /Zirbeldrüsenflash/.test( await p.textContent( '.mxqe-fi + .mxqe-b' ) ) ); await p.fill( '.mxqe-fi input', '' );
			await p.fill( '.mxqe-bd .mxqe-b .mxqe-ta', 'Direkt in der Karte' ); await p.click( '.mxqe-bd .mxqe-b .mxqe-el button' ); await p.waitForFunction( () => document.querySelectorAll( '.mxqe-fi + .mxqe-b .mxqe-r' ).length === 5 ); ok( name + ': neuer Eintrag direkt in der Karte', true );
			await p.click( '.mxqe-fi + .mxqe-b .mxqe-r .mxqe-el button:nth-child(2)' ); await p.waitForFunction( () => document.querySelectorAll( '.mxqe-fi + .mxqe-b .mxqe-r' ).length === 4 ); ok( name + ': Löschen in der Karte', true ); await p.keyboard.press( 'Escape' ); await zuWarten();
			ok( name + ': die Kachel bleibt einmal vorhanden, auch nach dem Neuzeichnen', 1 === await t( 'document.querySelectorAll(".mxme-ug .mxqe-ut").length' ) );
			// Logbuch: Kachel „Meine Erfolge“ in „Im Überblick“, gleich groß wie die anderen
			await p.goto( B + '/?seite=lo' ); await p.waitForSelector( '.mxln-ubg [data-mxqe-k="er"]' );
			ok( name + ': „Meine Erfolge“ steht als achte Kachel, gleich groß wie die anderen', await t( '(function(){var k=[].slice.call(document.querySelectorAll(".mxln-ubg .mxln-uk")),a=k[0].getBoundingClientRect(),z=k[k.length-1].getBoundingClientRect();return k.length===8&&Math.abs(a.width-z.width)<2&&Math.abs(a.height-z.height)<2&&/1 Erfolg/.test(k[7].innerText)})()' ) ); await foto( '9-logbuch' );
			await p.click( '.mxln-ubg [data-mxqe-k="er"]' ); await p.waitForSelector( '.mxqe-fi' ); ok( name + ': Karte Meine Erfolge zeigt den Erfolg', /Ruhig geblieben/.test( await p.textContent( '.mxqe-fi + .mxqe-b' ) ) ); await p.keyboard.press( 'Escape' ); await zuWarten();
			// Übersicht ohne Kreis-Menü: fester Knopf unten rechts, am Desktop mit Beschriftung
			await p.goto( B + '/?seite=start' ); await p.waitForSelector( '.mxqe-fab' );
			ok( name + ': auf der Übersicht steht der Knopf fest unten rechts als kleiner runder Knopf', await t( '(function(){var f=document.querySelector(".mxqe-fab"),r=f.getBoundingClientRect();return getComputedStyle(f).position==="fixed"&&r.right>window.innerWidth-40&&r.bottom>window.innerHeight-50&&' + 'Math.round(r.width)===56&&/Schnelleintrag/.test(f.title)' + '})()' ) ); await foto( '10-uebersicht' );
			if ( 'handy' === name ) { await t( 'document.documentElement.classList.add("mxapp")' ); ok( name + ': in der App sitzt der Knopf unten links über der unteren Leiste und lässt rechts Platz für den Plus-Knopf', await t( '(function(){var r=document.querySelector(".mxqe-fab").getBoundingClientRect();return r.left<20&&Math.round(r.width)===48&&Math.round(window.innerHeight-r.bottom)===66})()' ) ); await foto( '11-app' ); }
			await p.close();
		}
	} catch ( e ) { console.log( 'FEHLER: ' + e.message.split( '\n' )[0] ); fehler++; }
	await b.close(); srv.kill();
	if ( errs.length ) { console.log( 'FEHLER im Skript der Seite: ' + errs.join( ' | ' ) ); fehler++; }
	console.log( fehler ? 'FEHLER (' + fehler + ')' : 'ALLES OK (Schnelleintrag im Browser)' ); process.exit( fehler ? 1 : 0 );
} )();
