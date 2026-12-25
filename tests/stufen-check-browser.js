// Browser-Test für den Stufen-Check, „Zwei Aspekte versöhnen“ und das Profil nach Stufen (seit 1.1027.0): startet tests/stufen-check-seite.php und klickt alles durch.
//   NODE_PATH=$(npm root -g) node tests/stufen-check-browser.js      (mit SHOTS=/ordner entstehen Bildschirmfotos)
const { chromium } = require( 'playwright' ); const { spawn } = require( 'child_process' ); const path = require( 'path' );
const PORT = 8795, B = 'http://127.0.0.1:' + PORT, SH = process.env.SHOTS || ''; let fehler = 0; function ok( n, v ) { if ( process.env.V ) console.log( '  .. ' + n + ' => ' + !! v ); if ( ! v ) { console.log( 'FEHLER: ' + n ); fehler++; } }
( async () => {
	const srv = spawn( 'php', [ '-S', '127.0.0.1:' + PORT, path.join( __dirname, 'stufen-check-seite.php' ) ], { stdio: 'ignore' } ); await new Promise( r => setTimeout( r, 900 ) );
	const b = await chromium.launch(); const errs = [];
	try {
		for ( const [ name, w, hh ] of [ [ 'desktop', 1280, 900 ], [ 'handy', 390, 800 ] ] ) {
			const p = await b.newPage( { viewport: { width: w, height: hh } } ); p.on( 'pageerror', e => errs.push( name + ': ' + e.message ) );
			const t = s => p.evaluate( s ), foto = async n => { if ( SH ) { await p.waitForTimeout( 300 ); await p.screenshot( { path: path.join( SH, 'sc-' + name + '-' + n + '.png' ) } ); } };
			const blatt = '.mxbn-sh:not([style*="hidden"])';
			const breit = async () => t( '(function(){var s=document.querySelector(".mxbn-sh:not([style*=hidden]) .mxbn-sb");if(!s)return false;return [].some.call(s.querySelectorAll("*"),function(x){var r=x.getBoundingClientRect();return r.width>0&&r.right>s.getBoundingClientRect().right+2})})()' );
			// 1) BaseCamp: Stufe frei anklickbar, Formular nach Stufen, kein Stufen-Check
			await p.goto( B + '/?reset=1' ); await p.waitForSelector( '.mxbn-stk.bg-rad' ); await p.click( '.mxbn-stk.bg-rad' ); await p.waitForSelector( '.mxbn-scard button.mxbn-ar' );
			await p.evaluate( () => { var x = [].filter.call( document.querySelectorAll( '.mxbn-scard button.mxbn-ar' ), function ( y ) { return ! y.hidden; } )[0]; x.click(); } );
			await p.waitForSelector( blatt + ' .mxbn-gs' );
			const bc = await t( '(function(){var s=document.querySelector(".mxbn-sh:not([style*=hidden])");var g=s.querySelectorAll(".mxbn-gs");return {g:g.length,offen:[].filter.call(g,function(x){return x.open}).map(function(x){return x.querySelector("summary b").textContent}),fest:s.querySelectorAll(".mxbn-sl .mxbn-sls").length,check:s.querySelectorAll(".mxsc-st").length,felder:s.querySelectorAll(".mxbn-gs textarea").length,erkannt:/Wann er auftaucht/.test(g[0].textContent)}})()' );
			ok( name + ': BaseCamp: vier Stufen im Formular, genau die nächste offen (' + bc.offen.join( ',' ) + ')', 4 === bc.g && 1 === bc.offen.length && /^2 · Versöhnt/.test( bc.offen[0] ) );
			ok( name + ': BaseCamp: alle 14 Felder da, „Wann er auftaucht“ in Erkannt', 14 === bc.felder && bc.erkannt );
			ok( name + ': BaseCamp: Stufe frei anklickbar, kein Stufen-Check (kein Link ins Mentor Portal)', 0 === bc.fest && 0 === bc.check );
			ok( name + ': BaseCamp: nichts ragt aus dem Profil', ! await breit() ); await foto( '1-basecamp-profil' );
			// 2) Mentor Portal: Stufe nur Anzeige, Stufen-Check mit Alma
			await p.goto( B + '/?mp=1' ); await p.waitForSelector( '.mxbn button.mxbn-ar' ); await p.waitForTimeout( 300 );
			await p.evaluate( () => { var x = [].filter.call( document.querySelectorAll( '.mxbn button.mxbn-ar' ), function ( y ) { return ! y.hidden; } )[0]; x.click(); } );
			await p.waitForSelector( blatt + ' .mxsc-st' );
			const mp = await t( '(function(){var s=document.querySelector(".mxbn-sh:not([style*=hidden])");return {fest:s.querySelectorAll(".mxbn-sl .mxbn-sls").length+s.querySelectorAll(".mxbn-st4 button").length*10,txt:s.querySelector(".mxsc-st").textContent,knopf:(s.querySelector(".mxsc-st .mxsc-b")||{}).textContent||""}})()' );
			ok( name + ': Mentor Portal: fünf Stufen nur zur Anzeige', 5 === mp.fest ); ok( name + ': Mentor Portal: „Noch nicht mit Alma geprüft“ und Knopf „Nächste Stufe prüfen: versöhnt“ (' + mp.knopf + ')', /Noch nicht mit Alma geprüft/.test( mp.txt ) && /Nächste Stufe prüfen: versöhnt/.test( mp.knopf ) );
			ok( name + ': Mentor Portal: nichts ragt aus dem Profil', ! await breit() ); await foto( '2-mp-profil' );
			await p.click( blatt + ' .mxsc-st .mxsc-b' ); await p.waitForSelector( blatt + ' .mxsc-chat .mxsc-m.a:not(.w)' );
			ok( name + ': Check beginnt mit Alma und bietet Antworten zum Antippen', /Stufen-Check mit Alma/.test( await p.textContent( blatt + ' .mxsc-kopf' ) ) && ( await p.$$( blatt + ' .mxsc-vs button' ) ).length > 0 ); await foto( '3-check' );
			await p.click( blatt + ' .mxsc-vs button' ); await p.waitForFunction( () => document.querySelectorAll( '.mxsc-m.u' ).length === 1 && ! document.querySelector( '.mxsc-m.w' ) );
			for ( const a of [ 'Gestern beim Telefonat mit meiner Mutter', 'Ich habe es danach gemerkt' ] ) { await p.fill( blatt + ' .mxsc-in textarea', a ); await p.click( blatt + ' .mxsc-in .mxsc-b' ); await p.waitForFunction( n => document.querySelectorAll( '.mxsc-m.u' ).length === n && ! document.querySelector( '.mxsc-m.w' ), ( await p.$$( '.mxsc-m.u' ) ).length + 1 ).catch( () => {} ); await p.waitForTimeout( 200 ); }
			await p.waitForSelector( blatt + ' .mxsc-end' );
			ok( name + ': nach drei Antworten: „✓ Geprüft: versöhnt“, Eingabe verschwindet', /Geprüft: „versöhnt“/.test( await p.textContent( blatt + ' .mxsc-end' ) ) && await t( 'document.querySelector(".mxbn-sh:not([style*=hidden]) .mxsc-in").hidden' ) );
			ok( name + ': im Gespräch ragt nichts heraus', ! await breit() ); await foto( '4-ergebnis' );
			await p.click( blatt + ' .mxsc-end .mxsc-b' ); await p.waitForFunction( () => { var s = document.querySelector( '.mxbn-sh:not([style*="hidden"]) .mxsc-st' ); return s && /Mit Alma geprüft am/.test( s.textContent ); } );
			const nach = await t( '(function(){var s=document.querySelector(".mxbn-sh:not([style*=hidden])");var on=s.querySelector(".mxbn-sw.on");var g=s.querySelectorAll(".mxbn-gs");return {on:on?on.textContent:"",knopf:(s.querySelector(".mxsc-st .mxsc-b")||{}).textContent||"",ok:[].filter.call(g,function(x){return x.classList.contains("ok")}).length,zeigt:(s.querySelector(".mxbn-gs textarea")||{}).value||"",hist:/Bisherige Prüfungen/.test(s.textContent)}})()' );
			ok( name + ': zurück im Profil: versöhnt markiert, nächster Knopf „geführt“, zwei Stufen mit Häkchen (' + JSON.stringify( nach ) + ')', 'versöhnt' === nach.on && /geführt/.test( nach.knopf ) && 2 === nach.ok && nach.hist );
			ok( name + ': was Alma gehört hat, steht im leeren Feld „Wie er sich zeigt“', /Enge im Bauch/.test( nach.zeigt ) ); await foto( '5-profil-geprueft' );
			await p.click( blatt + ' .mxbn-x' ).catch( () => {} ); await p.waitForTimeout( 300 );
			// 3) Zwei Aspekte versöhnen
			await p.click( '[data-mxsc-vers] .mxsc-b' ); await p.waitForSelector( '.mxsc-ov select' );
			const sel = await p.$$( '.mxsc-ov select' ); const opts = await sel[0].$$eval( 'option', o => o.map( x => x.value ).filter( Boolean ) );
			await p.click( '.mxsc-ov .mxsc-vw .mxsc-b' ); ok( name + ': ohne Auswahl kommt ein Hinweis', /beide Aspekte/.test( await p.textContent( '.mxsc-ov .mxsc-er' ) ) );
			await sel[0].selectOption( opts[2] ); await sel[1].selectOption( opts[3] ); ok( name + ': unter jeder Auswahl steht eine kurze Erklärung', ( await p.textContent( '.mxsc-ov .mxsc-vw small' ) ).length > 10 ); await foto( '6-vers-wahl' );
			await p.click( '.mxsc-ov .mxsc-vw .mxsc-b' ); await p.waitForSelector( '.mxsc-ov .mxsc-m.a:not(.w)' );
			for ( let i = 0; i < 8; i++ ) { if ( await p.$( '.mxsc-ov .mxsc-end' ) ) { break; } const n = ( await p.$$( '.mxsc-ov .mxsc-m.u' ) ).length; await p.fill( '.mxsc-ov .mxsc-in textarea', 'Antwort ' + ( i + 1 ) ); await p.click( '.mxsc-ov .mxsc-in .mxsc-b' ); await p.waitForFunction( k => document.querySelectorAll( '.mxsc-ov .mxsc-m.u' ).length === k + 1 && ! document.querySelector( '.mxsc-ov .mxsc-m.w' ), n ); }
			await p.waitForSelector( '.mxsc-ov .mxsc-end' );
			const ov = await t( '(function(){var o=document.querySelector(".mxsc-pn"),r=o.getBoundingClientRect(),bg=getComputedStyle(o).backgroundColor;return {passt:r.left>=-1&&r.right<=innerWidth+1,deckend:!/rgba\\(.*, 0\\.[0-8]\\)/.test(bg),satz:/Ich darf leisten und spielen/.test(o.textContent)}})()' );
			ok( name + ': Versöhnung festgehalten mit Satz für beide, Fenster passt und ist deckend', ov.passt && ov.deckend && ov.satz ); await foto( '7-vers-ende' );
			await p.click( '.mxsc-ov .mxsc-end .mxsc-b' ); await p.waitForFunction( () => ! document.querySelector( '.mxsc-ov' ) && /Deine Versöhnungen/.test( document.querySelector( '[data-mxsc-vers]' ).textContent ) );
			ok( name + ': danach steht sie unter „Deine Versöhnungen“', true ); await foto( '8-liste' );
			await p.close();
		}
	} catch ( e ) { console.log( 'FEHLER: Ablauf bricht ab: ' + e.message.split( '\n' )[0] ); fehler++; }
	errs.forEach( e => { console.log( 'FEHLER (Skript): ' + e ); fehler++; } );
	await b.close(); srv.kill();
	console.log( fehler ? fehler + ' Fehler' : 'ALLES OK (Stufen-Check im Browser)' ); process.exit( fehler ? 1 : 0 );
} )();
