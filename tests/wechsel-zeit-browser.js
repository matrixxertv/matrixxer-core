// Browser-Test (seit 1.523.0): Datum und Uhrzeit eines Aspektwechsels nachtragen, der Eintrag sortiert sich von selbst ein.
//   NODE_PATH=$(npm root -g) node tests/wechsel-zeit-browser.js      (mit SHOTS=/ordner entstehen Bildschirmfotos)
const { chromium } = require( 'playwright' ); const { spawn } = require( 'child_process' ); const path = require( 'path' );
const PORT = 8795, B = 'http://127.0.0.1:' + PORT, SH = process.env.SHOTS || ''; let fehler = 0; function ok( n, v ) { if ( process.env.V ) console.log( '  .. ' + n + ' => ' + !! v ); if ( ! v ) { console.log( 'FEHLER: ' + n ); fehler++; } }
( async () => {
	const jetzt = new Date(); if ( jetzt.getUTCHours() < 4 ) { console.log( 'Wechsel-Zeit im Browser: übersprungen (kurz nach Mitternacht UTC reicht der Tag für den Test nicht)' ); process.exit( 0 ); }
	const srv = spawn( 'php', [ '-S', '127.0.0.1:' + PORT, path.join( __dirname, 'widerstaende-seite.php' ) ], { stdio: 'ignore' } ); await new Promise( r => setTimeout( r, 900 ) );
	const b = await chromium.launch(); const errs = []; const p2 = n => ( n < 10 ? '0' : '' ) + n, uhr = min => { const d = new Date( Date.now() - min * 60000 ); return p2( d.getUTCHours() ) + ':' + p2( d.getUTCMinutes() ); }, tag = t => { const d = new Date( Date.now() - t * 86400000 ); return d.getUTCFullYear() + '-' + p2( d.getUTCMonth() + 1 ) + '-' + p2( d.getUTCDate() ); };
	try {
		for ( const [ name, w, hh ] of [ [ 'desktop', 1280, 900 ], [ 'handy', 390, 800 ] ] ) {
			const p = await b.newPage( { viewport: { width: w, height: hh } } ); p.on( 'pageerror', e => errs.push( name + ': ' + e.message ) );
			const foto = async n => { if ( SH ) { await p.waitForTimeout( 300 ); await p.screenshot( { path: path.join( SH, 'wz-' + name + '-' + n + '.png' ) } ); } };
			const blatt = '.mxbn-sh:not([style*="hidden"])', liste = () => p.evaluate( () => [].map.call( document.querySelectorAll( '.mxbn-scard .mxbn-liste .mxbn-z' ), x => x.innerText.replace( /\s+/g, ' ' ) ) );
			const auf = async wer => { await p.evaluate( wer => { [].some.call( document.querySelectorAll( '.mxbn-scard .mxbn-liste .mxbn-z' ), x => x.innerText.indexOf( wer ) > -1 && ( x.click(), true ) ); }, wer ); await p.waitForSelector( blatt + ' input[type=time]' ); };
			const steuer = async () => { await p.waitForSelector( '.mxbn-stk.bg-steuer' ); await p.click( '.mxbn-stk.bg-steuer' ); await p.waitForSelector( '.mxbn-scard .mxbn-ak' ); };
			await p.goto( B + '/?reset=1' ); await steuer(); await ( await p.$$( '.mxbn-scard .mxbn-ak' ) )[0].click(); await p.waitForFunction( () => document.querySelectorAll( '.mxbn-scard .mxbn-liste .mxbn-z' ).length === 1 );
			await p.goto( B + '/?start=180' ); await steuer();
			for ( const i of [ 1, 2 ] ) { await ( await p.$$( '.mxbn-scard .mxbn-ak' ) )[ i ].click(); await p.waitForFunction( n => document.querySelectorAll( '.mxbn-scard .mxbn-liste .mxbn-z' ).length === n, i + 1 ); }
			ok( name + ': bei „Gezählt“ steht der Hinweis zur Uhrzeit', /Uhrzeit ändern/.test( await p.textContent( '.mxbn-nach .mxbn-zh' ) ) );
			let l = await liste(); ok( name + ': drei Einträge, der Optimist steht zuletzt', 3 === l.length && /Optimist/.test( l[2] ) && /Ängstlich/.test( l[1] ) );
			// Uhrzeit nachtragen: der Eintrag rutscht nach oben
			await auf( 'Optimist' ); ok( name + ': Fenster zeigt „Wann war es?“ mit Datum von heute und Uhrzeit', /Wann war es\?/.test( await p.textContent( blatt ) ) && tag( 0 ) === await p.inputValue( blatt + ' input[type=date]' ) && /^\d\d:\d\d$/.test( await p.inputValue( blatt + ' input[type=time]' ) ) ); await foto( '1-fenster' );
			await p.fill( blatt + ' input[type=time]', uhr( 60 ) ); await p.click( blatt + ' .mxbn-sf .mxbn-pr' ); await p.waitForFunction( () => { var a = document.querySelectorAll( '.mxbn-scard .mxbn-liste .mxbn-z' ); return a.length === 3 && /Optimist/.test( a[1].innerText ); } );
			l = await liste(); ok( name + ': nach dem Speichern steht der Optimist mit der neuen Uhrzeit vor dem Ängstlichen', l[1].indexOf( uhr( 60 ) ) === 0 && /Ängstlich/.test( l[2] ) ); await foto( '2-sortiert' );
			// vor dem Start-Aspekt und in der Zukunft geht nicht
			await auf( 'Optimist' ); await p.fill( blatt + ' input[type=time]', uhr( 200 ) ); await p.click( blatt + ' .mxbn-sf .mxbn-pr' ); await p.waitForFunction( () => { var e = document.querySelector( '.mxbn-sh:not([style*="hidden"]) .mxbn-je' ); return e && ! e.hidden; } );
			ok( name + ': vor dem Start-Aspekt wird abgelehnt, mit Hinweis', /vor deinem Start-Aspekt/.test( await p.textContent( blatt + ' .mxbn-je' ) ) ); await foto( '3-fehler' );
			if ( jetzt.getUTCHours() < 23 ) { await p.fill( blatt + ' input[type=time]', '23:59' ); await p.click( blatt + ' .mxbn-sf .mxbn-pr' ); await p.waitForFunction( () => /Zukunft/.test( ( document.querySelector( '.mxbn-sh:not([style*="hidden"]) .mxbn-je' ) || {} ).textContent || '' ) ); ok( name + ': Zukunft wird abgelehnt', true ); }
			// auf gestern nachtragen: verschwindet aus heute
			await p.fill( blatt + ' input[type=date]', tag( 1 ) ); await p.fill( blatt + ' input[type=time]', '21:30' ); await p.click( blatt + ' .mxbn-sf .mxbn-pr' ); await p.waitForFunction( () => document.querySelectorAll( '.mxbn-scard .mxbn-liste .mxbn-z' ).length === 2 );
			l = await liste(); ok( name + ': auf gestern nachgetragen steht er nicht mehr bei heute', 2 === l.length && ! /Optimist/.test( l.join( ' ' ) ) );
			// Seit 1.526.0: Uhrzeit des Start-Aspekts ändern (bei „Ändern“)
			const startZeile = () => p.evaluate( () => { var a = document.querySelectorAll( '.mxbn-scard .mxbn-liste .mxbn-z' ); return a.length ? a[0].innerText.replace( /\s+/g, ' ' ) : ''; } );
			await p.click( '.mxbn-scard .mxbn-stz .mxbn-gh' ); await p.waitForSelector( '.mxbn-scard .mxbn-stu input[type=time]' ); ok( name + ': bei „Ändern“ steht die Uhrzeit des Start-Aspekts zum Einstellen', uhr( 180 ) === await p.inputValue( '.mxbn-scard .mxbn-stu input[type=time]' ) ); await foto( '4-start' );
			await p.fill( '.mxbn-scard .mxbn-stu input[type=time]', uhr( 240 ) ); await p.click( '.mxbn-scard .mxbn-stu .mxbn-gh' ); await p.waitForFunction( z => { var a = document.querySelectorAll( '.mxbn-scard .mxbn-liste .mxbn-z' ); return a.length && a[0].innerText.indexOf( z ) === 0; }, uhr( 240 ) );
			ok( name + ': neue Startzeit steht in der Liste, der Start-Aspekt bleibt derselbe', /Start/.test( await startZeile() ) && /Wütend/.test( await startZeile() ) && ! await p.$( '.mxbn-scard .mxbn-stu' ) );
			await auf( 'Ängstlich' ); await p.fill( blatt + ' input[type=time]', uhr( 60 ) ); await p.click( blatt + ' .mxbn-sf .mxbn-pr' ); await p.waitForFunction( z => { var a = document.querySelectorAll( '.mxbn-scard .mxbn-liste .mxbn-z' ); return a.length === 2 && a[1].innerText.indexOf( z ) === 0; }, uhr( 60 ) );
			await p.click( '.mxbn-scard .mxbn-stz .mxbn-gh' ); await p.waitForSelector( '.mxbn-scard .mxbn-stu input[type=time]' ); await p.fill( '.mxbn-scard .mxbn-stu input[type=time]', uhr( 30 ) ); await p.click( '.mxbn-scard .mxbn-stu .mxbn-gh' );
			await p.waitForFunction( () => /ersten Wechsel/.test( ( document.querySelector( '.mxbn-ts' ) || {} ).textContent || '' ) ); ok( name + ': Startzeit nach dem ersten Wechsel wird abgelehnt', uhr( 240 ) === ( await startZeile() ).slice( 0, 5 ) );
			ok( name + ': nichts ragt über den Rand', await p.evaluate( () => document.documentElement.scrollWidth <= window.innerWidth ) );
			await p.close();
		}
	} catch ( e ) { console.log( 'FEHLER: Ablauf bricht ab: ' + e.message.split( '\n' )[0] ); fehler++; }
	finally { await b.close(); srv.kill(); }
	if ( errs.length ) { console.log( 'FEHLER: JS-Fehler: ' + errs.join( ' | ' ) ); fehler++; }
	console.log( fehler ? fehler + ' Fehler' : 'Wechsel-Zeit im Browser: alles in Ordnung' ); process.exit( fehler ? 1 : 0 );
} )();
