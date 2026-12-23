// Browser-Test (seit 1.988.0): Startseite, „Mein Tag“ und „Meine Liste“ zeigen immer dieselbe Zahl.
//   NODE_PATH=$(npm root -g) node tests/meintag-zahl-browser.js
const { chromium } = require( 'playwright' ), { spawn } = require( 'child_process' ), path = require( 'path' ), crypto = require( 'crypto' );
const PORT = 8812, B = 'http://127.0.0.1:' + PORT; let f = 0; const ok = ( n, v, z = '' ) => { if ( ! v ) { f++; console.log( 'FEHLER: ' + n + ' ' + z ); } };
const tr = t => 'tr_' + crypto.createHash( 'md5' ).update( t ).digest( 'hex' ).slice( 0, 6 ), heute = new Date().toISOString().slice( 0, 10 );
( async () => {
	const srv = spawn( 'php', [ '-S', '127.0.0.1:' + PORT, path.join( __dirname, 'meintag-zahl-seite.php' ) ], { stdio: 'ignore' } ); await new Promise( r => setTimeout( r, 900 ) );
	const b = await chromium.launch(), p = await b.newPage( { viewport: { width: 390, height: 800 } } ), errs = []; p.on( 'pageerror', e => errs.push( e.message ) );
	const json = async u => JSON.parse( await ( await p.request.get( B + u ) ).text() );
	const gleich = async name => {
		const s = await json( '/?seite=zahl' ); await p.goto( B + '/?seite=tag' ); await p.waitForTimeout( 150 );
		const seite = await p.evaluate( () => { const R = document.getElementById( 'mxdd' ); if ( ! R || ! R.querySelector( '.mxdd-n' ) ) { return null; } const k = [ ...R.querySelectorAll( '.mxdd-k' ) ], e = ( window.mxci && window.mxci.zahlE ) || [ 0, 0 ]; return { js: [ k.filter( x => x.classList.contains( 'ok' ) ).length + e[0], k.length + e[1] ], text: R.querySelector( '.mxdd-n' ).textContent, k: k.map( x => x.getAttribute( 'data-ti' ) ), z: [ ...R.querySelectorAll( '.mxci-r' ) ].map( x => x.getAttribute( 'data-k' ) ) }; } );
		if ( seite ) { // Abzeichen im Menü: vom Server und nach dem Zählen im Browser gleich den offenen Punkten
			const abz = await p.evaluate( () => { const e = document.querySelector( '#abz em' ); return [ document.getElementById( 'abz' ).getAttribute( 'data-php' ), e.textContent, e.classList.contains( 'ok' ) ]; } ), o = s.start[1] - s.start[0], w = o ? String( o ) : '✓';
			ok( name + ': Abzeichen im Menü', abz[0].replace( '&#10003;', '✓' ) === w && abz[1] === w && abz[2] === ! o, JSON.stringify( { abz, w } ) );
			const live = await p.evaluate( () => { const h = document.querySelector( '#mxdd .mxdd-n' ), k = document.querySelector( '#mxdd .mxdd-k:not(.ok)' ); if ( ! k ) { return null; } const v = document.querySelector( '#abz em' ).textContent; k.classList.add( 'ok' ); document.dispatchEvent( new CustomEvent( 'mxci:zahl' ) ); const n = document.querySelector( '#abz em' ).textContent; return [ +v - 1, '✓' === n ? 0 : +n ]; } );
			ok( name + ': Abzeichen geht beim Abhaken mit', ! live || live[0] === live[1], JSON.stringify( live ) );
		}
		await p.goto( B + '/?seite=einst' ); const liste = await p.evaluate( () => [ document.querySelector( '.mxht-lz' ).textContent, document.querySelector( '.st' ).textContent, document.querySelectorAll( '.mxht-ein input:checked:not([data-z="0"])' ).length ] );
		const n = s.start[1]; ok( name + ': Startseite = Mein Tag = Meine Liste', !! seite && s.start[0] === seite.js[0] && n === seite.js[1] && n === s.liste && n === liste[2] && liste[0] === n + ( 1 === n ? ' Punkt' : ' Punkte' ) + ' ausgewählt' && liste[1] === liste[0], JSON.stringify( { start: s.start, seite, liste, s: s.liste } ) );
		if ( process.env.V ) { console.log( name, s.start, seite && seite.text, liste[0] ); } return s;
	};
	const setze = async d => { await p.request.get( B + '/?reset=1' ); await p.request.get( B + '/?setze=' + encodeURIComponent( JSON.stringify( d ) ) ); };
	const alle = Object.keys( ( await json( '/?reset=1' ) ).punkte ), wahl = ( an, mehr = {} ) => ( { s: { ...Object.fromEntries( alle.map( k => [ k, an ? 1 : 0 ] ) ), ...mehr }, g: {}, d: {} } );
	try {
		await setze( {} ); await gleich( 'Neu, nie gewählt' );
		await setze( { mxht_sel: wahl( 0, { [ tr( 'Reality Check gemacht' ) ]: 1, [ tr( 'Bewusst geworden' ) ]: 1, [ tr( 'Logbuch geführt' ) ]: 1, [ tr( 'Traum eingetragen' ) ]: 1, lb_lichtblick: 1, lb_zyklus: 1, as_start: 1, as_wechsel: 1, nl_a5: 1, ci_st: 1, ci_stab: 1, ci_frage: 1, ci_schlaf: 1 } ) } );
		const s = await gleich( 'Zähler an, stehen nur in der Leiste' ); ok( 'Reality Check zählt nicht als Punkt', ! s.punkte[ tr( 'Reality Check gemacht' ) ] );
		await setze( { mxht_sel: wahl( 0 ) } ); ok( 'Alles aus: 0', 0 === ( await json( '/?seite=zahl' ) ).start[1] );
		await setze( { mxht_sel: wahl( 1, { as_wechsel: 1, lb_tagebuch: 1 } ) } ); await gleich( 'Alles an, mit Tagebuch' );
		await setze( { mxa_zk_aus: [ 'reality', 'bewusst', 'atem', 'meditation' ] } ); await gleich( 'Zähler aus der Leiste ausgeblendet' );
		await setze( { mxtb_s: { sz: 'mittag' } } ); await gleich( 'Stimmung nur einmal am Tag' );
		await setze( { mxci_hn: { d: heute, k: [ 'st', 'frage', 'schlaf' ] } } ); const h = await gleich( '„Heute nicht“ tagsüber' ); ok( 'drei „Heute nicht“ zählen als drei', 3 === h.start[0], JSON.stringify( h.start ) );
		// Schalten in „Meine Liste“: Zahl läuft sofort mit, wird gespeichert und gilt überall
		await setze( {} ); const v = ( await json( '/?seite=zahl' ) ).start[1]; await p.goto( B + '/?seite=einst' );
		for ( const k of [ 'ci_schlaf', 'ci_frage', 'ci_stab', 'ci_jetzt' ] ) { await p.locator( `input[value="${ k }"]` ).click(); }
		ok( 'Zahl läuft beim Schalten mit', ( await p.textContent( '.mxht-lz' ) ) === ( v - 2 ) + ' Punkte ausgewählt', await p.textContent( '.mxht-lz' ) ); await p.waitForTimeout( 900 );
		const g = await gleich( 'Nach dem Speichern' ); ok( 'gespeichert', v - 2 === g.start[1] && ! g.zeilen.schlaf && ! g.zeilen.frage && ! g.zeilen.stimmung && g.zeilen.st && g.zeilen.jetzt, JSON.stringify( g.zeilen ) );
		await p.goto( B + '/?seite=einst' ); await p.getByText( 'Alle aus' ).click(); await p.waitForTimeout( 900 ); ok( '„Alle aus“', 0 === ( await json( '/?seite=zahl' ) ).start[1] );
		await p.getByText( 'Alle an' ).click(); await p.waitForTimeout( 900 ); await gleich( '„Alle an“' );
		ok( 'keine Fehler im Skript', ! errs.length, errs.join( ' | ' ) );
	} catch ( e ) { f++; console.log( 'ABBRUCH', e.message ); }
	await b.close(); srv.kill(); console.log( f ? f + ' FEHLER' : 'ALLES OK (eine Zahl überall)' ); process.exit( f ? 1 : 0 );
} )();
