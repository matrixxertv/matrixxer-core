// Browser-Test der gemeinsamen Verlaufsliste (Suche, Filter, Karten/Liste, Detailansicht, Blättern, Handy-Vollbild)
const { chromium } = require( 'playwright' ); const { execSync } = require( 'child_process' ); const fs = require( 'fs' ); const os = require( 'os' ); const path = require( 'path' );
const html = path.join( os.tmpdir(), 'mxvl-test.html' ); fs.writeFileSync( html, execSync( 'php ' + path.join( __dirname, 'verlauf-seite.php' ) ) );
let fehler = 0; function ok( n, v ) { if ( ! v ) { console.log( 'FEHLER: ' + n ); fehler++; } }
( async () => { const b = await chromium.launch(); const errs = [];
	let p = await b.newPage( { viewport: { width: 1100, height: 900 } } ); p.on( 'pageerror', e => errs.push( e.message ) ); await p.goto( 'file://' + html );
	const t = s => p.evaluate( s );
	ok( 'Desktop wählt den ersten Eintrag', await t( '1===document.querySelectorAll(".mxvl-c.on").length' ) );
	ok( 'nur 30 sichtbar', 30 === await t( 'document.querySelectorAll(".mxvl-i:not([hidden])").length' ) );
	await p.click( '.mxvl-nx' ); ok( 'Blättern', '2 von 30' === await p.textContent( '.mxvl-pos' ) );
	await p.fill( '.mxvl-q', 'eintrag 7:' ); ok( 'Suche', '1 Eintrag' === await p.textContent( '.mxvl-info' ) );
	await p.click( '.mxvl-rs' ); await p.click( '.mxvl-kt button[data-k=t]' ); ok( 'Filter', '11 Einträge' === await p.textContent( '.mxvl-info' ) );
	await p.click( '.mxvl-rs' ); await p.selectOption( '.mxvl-sel[data-f=g]', '2' ); ok( 'Auswahl', '15 Einträge' === await p.textContent( '.mxvl-info' ) );
	await p.click( '.mxvl-rs' ); await p.selectOption( '.mxvl-sel[data-f=j]', '2026' ); await p.selectOption( '.mxvl-sel[data-f=m]', '10' ); ok( 'Jahr und Monat', '11 Einträge' === await p.textContent( '.mxvl-info' ) );
	await p.click( '.mxvl-rs' ); await p.click( '.mxvl-ans button[data-a=liste]' ); ok( 'Liste', await t( 'document.querySelector(".mxvl").classList.contains("l")' ) );
	await p.click( '.mxvl-mehr button' ); ok( 'Ältere anzeigen', '45 Einträge' === await p.textContent( '.mxvl-info' ) );
	p = await b.newPage( { viewport: { width: 390, height: 800 } } ); p.on( 'pageerror', e => errs.push( e.message ) ); await p.goto( 'file://' + html );
	ok( 'Handy: nichts offen', 0 === await p.evaluate( 'document.querySelectorAll(".mxvl-rd.on").length' ) );
	await p.click( '.mxvl-i:nth-child(1) .mxvl-c' ); ok( 'Handy: Vollbild', 1 === await p.evaluate( 'document.querySelectorAll(".mxvl-rd.on").length' ) );
	ok( 'Handy: Detail liegt in der Seite (nicht fest, damit App-Leisten nichts verdecken)', 'static' === await p.evaluate( 'getComputedStyle(document.querySelector(".mxvl-rd")).position' ) );
	ok( 'Handy: Seite bleibt scrollbar', 'hidden' !== await p.evaluate( 'getComputedStyle(document.documentElement).overflow' ) );
	await p.click( '.mxvl-x0' ); ok( 'Handy: zurück', 0 === await p.evaluate( 'document.querySelectorAll(".mxvl-rd.on").length' ) && ! await p.evaluate( 'document.documentElement.classList.contains("mxvl-lock")' ) );
	ok( 'keine Skriptfehler', 0 === errs.length );
	await b.close(); console.log( fehler ? 'FEHLER (' + fehler + ')' : 'ALLES OK (Verlaufsliste)' ); process.exit( fehler ? 1 : 0 ); } )();
