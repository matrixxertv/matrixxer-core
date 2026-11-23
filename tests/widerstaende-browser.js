// Browser-Test für die Karte „Widerstände“ in der Selbsterkenntnis (seit 1.520.0): startet die Test-Bühne tests/widerstaende-seite.php und klickt alles durch.
//   NODE_PATH=$(npm root -g) node tests/widerstaende-browser.js      (mit SHOTS=/ordner entstehen Bildschirmfotos)
const { chromium } = require( 'playwright' ); const { spawn } = require( 'child_process' ); const path = require( 'path' );
const PORT = 8796, B = 'http://127.0.0.1:' + PORT, SH = process.env.SHOTS || ''; let fehler = 0; function ok( n, v ) { if ( process.env.V ) console.log( '  .. ' + n + ' => ' + !! v ); if ( ! v ) { console.log( 'FEHLER: ' + n ); fehler++; } }
( async () => {
	const srv = spawn( 'php', [ '-S', '127.0.0.1:' + PORT, path.join( __dirname, 'widerstaende-seite.php' ) ], { stdio: 'ignore' } ); await new Promise( r => setTimeout( r, 900 ) );
	const b = await chromium.launch(); const errs = [];
	try {
		for ( const [ name, w, hh ] of [ [ 'desktop', 1280, 900 ], [ 'handy', 390, 800 ] ] ) {
			const p = await b.newPage( { viewport: { width: w, height: hh } } ); p.on( 'pageerror', e => errs.push( name + ': ' + e.message ) ); p.on( 'dialog', d => d.accept() );
			const t = s => p.evaluate( s ), foto = async n => { if ( SH ) { await p.waitForTimeout( 300 ); await p.screenshot( { path: path.join( SH, 'ws-' + name + '-' + n + '.png' ) } ); } };
			const oben = () => t( '(function(){var a=document.querySelectorAll(".mxbn-sh"),o=null;for(var i=0;i<a.length;i++){if(a[i].style.visibility!=="hidden")o=a[i]}return o?o.querySelector(".mxbn-kp2 b").textContent:""})()' );
			const blatt = '.mxbn-sh:not([style*="hidden"])';
			await p.goto( B + '/?reset=1' ); await p.waitForSelector( '.mxbn-stk.breit' );
			// Aufbau: vier Bild-Karten, darunter die breite Karte mit „NEU“
			const a = await t( '(function(){var k=[].slice.call(document.querySelectorAll(".mxbn-st .mxbn-stk:not(.breit)")),br=document.querySelector(".mxbn-st .mxbn-stk.breit"),g=document.querySelector(".mxbn-st").getBoundingClientRect(),r=br.getBoundingClientRect(),h=k.map(function(x){return Math.round(x.getBoundingClientRect().height)}),ww=k.map(function(x){return Math.round(x.getBoundingClientRect().width)});return {n:k.length,gleich:Math.max.apply(null,h)-Math.min.apply(null,h)<=1&&Math.max.apply(null,ww)-Math.min.apply(null,ww)<=1,unter:k.every(function(x){return x.getBoundingClientRect().bottom<=r.top+1}),breit:Math.abs(r.width-g.width)<=2,hoch:Math.round(r.height),h4:h[0],neu:(br.querySelector(".mxbn-neu")||{}).textContent||"",tx:br.querySelector(".tx").innerText,ueber:document.documentElement.scrollWidth>innerWidth,bild:getComputedStyle(br.querySelector(".mxbn-pi")).backgroundImage.indexOf("svg")>-1}})()' );
			ok( name + ': vier Bild-Karten, gleich groß', 4 === a.n && a.gleich ); ok( name + ': Widerstände steht als breite Zeile unter den vier Karten', a.unter && a.breit && a.hoch < a.h4 ); ok( name + ': Karte trägt „NEU“, Bild und den Einstiegssatz', 'NEU' === a.neu && a.bild && /Widerstände/.test( a.tx ) && /Wogegen wehrt sich etwas in dir\?/.test( a.tx ) ); ok( name + ': nichts ragt über den Rand', ! a.ueber ); await foto( '1-seite' );
			// Karte öffnen, festhalten: ohne Auswahl kommt ein Hinweis
			await p.click( '.mxbn-stk.breit' ); await p.waitForSelector( '.mxbn-scard .mxbn-erkl' ); ok( name + ': Karte zeigt den Leitsatz', /Nur wer seine inneren Widerstände kennt/.test( await p.textContent( '.mxbn-scard .mxbn-erkl' ) ) ); await foto( '2-karte' );
			await p.click( '.mxbn-scard .mxbn-pr' ); await p.waitForFunction( () => [].some.call( document.querySelectorAll( '.mxbn-sh .mxbn-kp2 b' ), x => /Widerstand festhalten/.test( x.textContent ) ) );
			await p.click( blatt + ' .mxbn-sf .mxbn-pr' ); ok( name + ': ohne „Wogegen?“ wird nicht gespeichert', /wogegen/.test( await p.textContent( blatt + ' .mxbn-je' ) ) );
			const sel = await p.$$( blatt + ' select.mxbn-sel' ); await sel[0].selectOption( 'gefuehl' );
			ok( name + ': bei „Ein Gefühl“ erscheint ein Feld zum Tippen, keine Liste mehr (seit 1.538.0)', await t( '(function(){var b=document.querySelector(\'.mxbn-sh:not([style*="hidden"])\'),f=b.querySelector(".mxtp");return !!f&&!f.parentNode.hidden&&b.querySelectorAll("select.mxbn-sel").length===3&&!b.querySelector("optgroup")})()' ) );
			await p.type( blatt + ' .mxtp input', 'trau' ); await p.waitForSelector( blatt + ' .mxtp-v' ); ok( name + ': beim Tippen kommen Vorschläge', /Traurig/.test( await p.textContent( blatt + ' .mxtp-vs' ) ) ); await p.click( blatt + ' .mxtp-v:has-text("Traurig")' );
			ok( name + ': das Gefühl steht mit Kategorie und Oberaspekt da', /Traurig.*Traurig und verletzlich.*Oberaspekt: Der Pessimist/.test( await p.textContent( blatt + ' .mxtp-aus' ) ) );
			await p.fill( blatt + ' input.mxbn-in', 'nach dem Telefonat' ); await p.click( blatt + ' .mxbn-sf .mxbn-pr' ); ok( name + ': ohne Ausweich-Form wird nicht gespeichert', /ausweichst/.test( await p.textContent( blatt + ' .mxbn-je' ) ) );
			ok( name + ': 14 Ausweich-Formen zur Auswahl', 15 === await t( 'document.querySelectorAll(\'.mxbn-sh:not([style*="hidden"]) select.mxbn-sel\')[1].options.length' ) );
			await sel[1].selectOption( 'ablenken' ); ok( name + ': zur Ausweich-Form steht die Erklärung', /Handy/.test( await p.textContent( blatt + ' .mxbn-wse' ) ) );
			await sel[2].selectOption( { index: 2 } ); await p.fill( blatt + ' textarea', 'Dass ich nicht genüge' ); await foto( '3-festhalten' );
			// Festhalten und auflösen: fünf Schritte, dann die Frage
			await p.click( blatt + ' .mxbn-sf .mxbn-pr' ); await p.waitForFunction( () => [].some.call( document.querySelectorAll( '.mxbn-sh .mxbn-kp2 b' ), x => /Widerstand auflösen/.test( x.textContent ) ) );
			ok( name + ': Auflösen beginnt mit Schritt 1 von 5 und dem Satz', /Schritt 1 von 5/.test( await p.textContent( blatt + ' .mxbn-wsn' ) ) && /Da ist ein Widerstand\. Ich nehme ihn bewusst wahr\./.test( await p.textContent( blatt + ' .mxbn-wsq' ) ) ); await foto( '4-schritt1' );
			const titel = [], saetze = [], texte = []; for ( let i = 0; i < 5; i++ ) { titel.push( await p.textContent( blatt + ' .mxbn-wst' ) ); texte.push( await p.textContent( blatt + ' .mxbn-wsq' ) ); saetze.push( await t( '(function(){var q=document.querySelector(\'.mxbn-sh:not([style*="hidden"]) .mxbn-wsq\'),l=document.querySelector(\'.mxbn-sh:not([style*="hidden"]) .mxbn-wsp\');return q&&/[a-zäöü]{3,}/i.test(q.textContent)&&/(Sag dir innerlich|Setze die Absicht):$/.test(l.textContent.trim())?1:0})()' ) ); await p.click( blatt + ' .mxbn-sf .mxbn-pr' ); await p.waitForTimeout( 60 ); }
			ok( name + ': jeder der fünf Schritte hat einen Satz zum innerlich Sagen', '1,1,1,1,1' === saetze.join( ',' ) );
			ok( name + ': Schritt 2 bis 4 tragen die vorgegebenen Sätze', /Mein Widerstand darf da sein\./.test( texte[1] ) && /Ich erkenne mich als Schöpfer des Widerstands\./.test( texte[2] ) && /um etwas zu lernen\./.test( texte[2] ) && /Ich entscheide mich für eine neue Realität\./.test( texte[3] ) && /Ich lasse den Widerstand frei\./.test( texte[3] ) );
			ok( name + ': die fünf Schritte in der Reihenfolge der Lektion', 'Bewusst machen|Fühlen|Verantwortung übernehmen|Loslassen|Herzöffnung' === titel.join( '|' ) );
			ok( name + ': am Ende die Frage mit drei Antworten', /Wie fühlt es sich jetzt an\?/.test( await p.textContent( blatt + ' .mxbn-wst' ) ) && 3 === await t( 'document.querySelectorAll(\'.mxbn-sh:not([style*="hidden"]) .mxbn-wso\').length' ) ); await foto( '5-frage' );
			await p.click( blatt + ' .mxbn-wso:nth-child(3)' ); await p.waitForFunction( () => /1 heute erkannt · 1 aufgelöst/.test( document.querySelector( '.mxbn-stk.breit .tx' ).innerText ) );
			ok( name + ': die Karte zeigt den Stand von heute', true );
			// Beispieldaten: offene Liste, Muster, Verlauf mit Suche, Detail, Löschen
			await p.goto( B + '/?reset=1&demo=1' ); await p.waitForSelector( '.mxbn-stk.breit' ); await p.click( '.mxbn-stk.breit' ); await p.waitForSelector( '.mxbn-scard .mxbn-wsm' );
			const m = await t( '(function(){var c=document.querySelector(".mxbn-scard");return {offen:c.querySelectorAll(".mxbn-wsl .mxbn-wsr").length,muster:c.querySelector(".mxbn-wsm").innerText,verl:c.querySelector(".mxbn-wsv").innerText}})()' );
			ok( name + ': drei noch nicht aufgelöste Widerstände stehen oben', 3 === m.offen ); ok( name + ': Meine Muster nennt häufigste Ausweich-Form und Aufgelöst', /Ablenken \(2×\)/.test( m.muster ) && /2 von 5/.test( m.muster ) ); ok( name + ': Verlauf ist benannt und zugeklappt', /Verlauf meiner Widerstände \(5\)/.test( m.verl ) && 0 === await t( 'document.querySelectorAll(".mxbn-scard .mxbn-wsfi").length' ) ); await foto( '6-muster' );
			await p.click( '.mxbn-scard .mxbn-wsv' ); await p.waitForSelector( '.mxbn-scard .mxbn-wsfi' ); ok( name + ': Verlauf zeigt Suche, Jahr und Monat in einer Zeile und alle Einträge', await t( '(function(){var f=document.querySelector(".mxbn-scard .mxbn-wsfi"),k=f.children,y=k[0].getBoundingClientRect().top;return k.length===3&&Math.abs(k[1].getBoundingClientRect().top-y)<3&&Math.abs(k[2].getBoundingClientRect().top-y)<3&&f.nextElementSibling.querySelectorAll(".mxbn-wsr").length===5})()' ) );
			ok( name + ': im Verlauf steht der Stand mit „Details“, „Auflösen“ steht nur oben', await t( '(function(){var c=document.querySelector(".mxbn-scard"),v=c.querySelector(".mxbn-wsfi").nextElementSibling,ob=c.querySelector(".mxbn-wsl");var vt=[].map.call(v.querySelectorAll(".mxbn-wsr em"),function(x){return x.innerText.replace(/\\s+/g," ")});return vt.length===5&&vt.every(function(x){return /Details ›/.test(x)&&!/Auflösen ›/.test(x)})&&vt.some(function(x){return /^Offen/.test(x)})&&vt.some(function(x){return /✓ Aufgelöst/.test(x)})&&/Auflösen ›/.test(ob.innerText)&&/Alle deine Widerstände, auch die aufgelösten\\./.test(c.innerText)})()' ) );
			await p.fill( '.mxbn-scard .mxbn-wsfi input', 'Steuer' ); ok( name + ': Suche filtert den Verlauf', 1 === await t( 'document.querySelector(".mxbn-scard .mxbn-wsfi").nextElementSibling.querySelectorAll(".mxbn-wsr").length' ) ); await foto( '7-verlauf' );
			await p.click( '.mxbn-scard .mxbn-wsfi + .mxbn-wsl .mxbn-wsr' ); await p.waitForFunction( () => [].some.call( document.querySelectorAll( '.mxbn-sh .mxbn-wsdl' ), x => /Aufschieben/.test( x.textContent ) ) ); await foto( '8-detail' );
			await p.click( blatt + ' .mxbn-sf .mxbn-wsk' ); await p.waitForFunction( () => /Verlauf meiner Widerstände \(4\)/.test( ( document.querySelector( '.mxbn-scard .mxbn-wsv' ) || {} ).innerText || '' ) ); ok( name + ': Löschen entfernt den Eintrag', true );
			ok( name + ': nichts ragt über den Rand (mit Karte)', await t( 'document.documentElement.scrollWidth<=window.innerWidth' ) );
			// Seit 1.522.0: nach einem Trigger führt „Da war Widerstand“ ins vorbelegte Formular
			await p.goto( B + '/?reset=1' ); await p.waitForSelector( '.mxbn-stk.bg-trigger' ); await p.click( '.mxbn-stk.bg-trigger' ); await p.waitForSelector( '.mxbn-scard .mxbn-pr' ); await p.click( '.mxbn-scard .mxbn-pr' );
			await p.waitForFunction( () => [].some.call( document.querySelectorAll( '.mxbn-sh .mxbn-kp2 b' ), x => /Trigger festhalten/.test( x.textContent ) ) );
			const tas = await p.$$( blatt + ' textarea.mxbn-ta' ); await tas[0].fill( 'Kollege hat mich übergangen' ); await tas[2].fill( 'Nicht gesehen zu werden' );
			await p.click( blatt + ' .mxbn-ak' ); const gew = await t( '(function(){var b=document.querySelector(\'.mxbn-sh:not([style*="hidden"]) .mxbn-ak.on\');return b?1:0})()' );
			await p.click( blatt + ' .mxbn-sf .mxbn-pr' ); await p.waitForSelector( blatt + ' .mxbn-wsk' ); ok( name + ': nach dem Trigger steht der Knopf „Da war Widerstand“', /Da war Widerstand/.test( await p.textContent( blatt + ' .mxbn-wsk' ) ) ); await foto( '9-trigger' );
			await p.click( blatt + ' .mxbn-wsk' ); await p.waitForFunction( () => [].some.call( document.querySelectorAll( '.mxbn-sh .mxbn-kp2 b' ), x => /Widerstand festhalten/.test( x.textContent ) ) );
			const vb = await t( '(function(){var s=document.querySelector(\'.mxbn-sh:not([style*="hidden"])\'),q=s.querySelectorAll("select.mxbn-sel");return{g:q[0].value,tx:s.querySelector("input.mxbn-in").value,as:q[2].value,an:s.querySelector("textarea").value,aw:q[1].value}})()' );
			ok( name + ': Formular ist vorbelegt (Situation, Text, Aspekt, Angst), die Ausweich-Form bleibt offen', 'situation' === vb.g && 'Kollege hat mich übergangen' === vb.tx && 'Nicht gesehen zu werden' === vb.an && '' === vb.aw && ( ! gew || '' !== vb.as ) ); await foto( '10-vorbelegt' );
			const s2 = await p.$$( blatt + ' select.mxbn-sel' ); await s2[1].selectOption( 'kaempfen' ); await p.click( blatt + ' .mxbn-sf .mxbn-wsk' );
			await p.waitForFunction( () => /1 heute erkannt/.test( ( document.querySelector( '.mxbn-stk.breit' ) || {} ).innerText || '' ) ); ok( name + ': der Widerstand aus dem Trigger ist gespeichert', true );
			// Aspekt-Profil: „Wogegen er sich wehrt“
			if ( vb.as ) {
				await p.goto( B + '/' ); await p.waitForSelector( '.mxbn-stk.bg-rad' ); await p.click( '.mxbn-stk.bg-rad' ); await p.waitForTimeout( 400 );
				const da = await p.evaluate( nm => { var b = document.querySelectorAll( '.mxbn-scard button.mxbn-ar, .mxbn-scard svg g[role=button]' ); for ( var i = 0; i < b.length; i++ ) { if ( ( b[i].getAttribute( 'aria-label' ) || b[i].textContent ).indexOf( nm ) > -1 ) { b[i].dispatchEvent( new MouseEvent( 'click', { bubbles: true } ) ); return 1; } } return 0; }, vb.as );
				if ( da ) { await p.waitForFunction( () => [].some.call( document.querySelectorAll( '.mxbn-sh .mxbn-lb' ), x => /Wogegen er sich wehrt/.test( x.textContent ) ), null, { timeout: 5000 } ).then( () => ok( name + ': im Aspekt-Profil steht „Wogegen er sich wehrt“', true ), () => ok( name + ': im Aspekt-Profil steht „Wogegen er sich wehrt“', false ) ); await foto( '11-profil' ); }
				else { ok( name + ': Aspekt im Rad gefunden', false ); }
			}
			await p.close();
		}
	} catch ( e ) { console.log( 'FEHLER: Ablauf bricht ab: ' + e.message.split( '\n' )[0] ); fehler++; }
	finally { await b.close(); srv.kill(); }
	if ( errs.length ) { console.log( 'FEHLER: JS-Fehler: ' + errs.join( ' | ' ) ); fehler++; }
	console.log( fehler ? fehler + ' Fehler' : 'Widerstände im Browser: alles in Ordnung' ); process.exit( fehler ? 1 : 0 );
} )();
