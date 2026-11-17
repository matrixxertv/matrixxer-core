<?php
/* Matrixxer Core – Modul: Einstieg für Neue (Präfix mxon_).
   Karten-Strecke beim ersten Start: erst eine kurze Einführung ins Portal (jede Seite eine Karte, immer „Weiter“),
   dann Fragen, die die Einstellungen durchgehen (Mein Tag, Logbuch, Nachtlabor, Mails, Privatsphäre).
   Am Ende werden die Antworten gespeichert. Aufruf: mxa_willkommen_html() (neue Mitglieder) und ?willkommen=1 (wiederholen). */
if ( ! defined( 'ABSPATH' ) ) { exit; }

// Die Fragen. Jede: id, g (Gruppe), i (Symbol), t (Frage), x (kurze Erklärung), k (Kurzname für die Zusammenfassung),
// re (Muster für Punkte in „Mein Tag“), bs (Logbuch-Baustein), typ (ja oder wahl), wenn (nur zeigen, wenn diese Frage mit Ja beantwortet wurde)
function mxon_fragen( $uid ) {
	$it = function_exists( 'mxht_items_roh' ) ? (array) mxht_items_roh( $uid ) : array();
	$hat = function ( $re ) use ( $it ) { foreach ( $it as $x ) { if ( ! empty( $x['sid'] ) && preg_match( $re, ( $x['sl'] ?? '' ) . ' ' . ( $x['t'] ?? '' ) ) ) { return true; } } return false; };
	$f = array(); $P = 'Tägliche Praxis'; $N = 'Nacht & Träume'; $L = 'Logbuch'; $M = 'Mails & Privatsphäre';
	$add = function ( $a ) use ( &$f ) { $f[] = $a + array( 'typ' => 'ja', 're' => '', 'bs' => '', 'wenn' => '' ); };
	if ( $hat( '/meditier/iu' ) ) { $add( array( 'id' => 'med', 'g' => $P, 'i' => '🧘', 't' => 'Hast du Lust auf Meditieren?', 'x' => 'Wenn ja, steht es jeden Tag in deiner Liste „Mein Tag“.', 'k' => 'Meditieren', 're' => '/meditier/iu' ) ); }
	if ( $hat( '/atm(en|ung)|geatmet/iu' ) ) { $add( array( 'id' => 'atem', 'g' => $P, 'i' => '🌬', 't' => 'Möchtest du bewusst atmen?', 'x' => 'Kurze Atemübungen, die dich zur Ruhe bringen.', 'k' => 'Atmen', 're' => '/atm(en|ung)|geatmet/iu' ) ); }
	if ( $hat( '/lichtblick|dankbar/iu' ) || function_exists( 'mxtb_ok' ) ) { $add( array( 'id' => 'dank', 'g' => $P, 'i' => '🌟', 't' => 'Magst du Lichtblicke sammeln?', 'x' => 'Jeden Tag ein paar schöne Momente und Dankbarkeit festhalten.', 'k' => 'Lichtblicke', 're' => '/lichtblick|dankbar/iu', 'bs' => 'dank' ) ); }
	if ( $hat( '/reality check|realitätscheck/iu' ) ) { $add( array( 'id' => 'reality', 'g' => $P, 'i' => '👁', 't' => 'Reality Checks im Alltag?', 'x' => 'Mehrmals am Tag fragen: Träume ich gerade? Das trainiert Klarträume.', 'k' => 'Reality Checks', 're' => '/reality check|realitätscheck/iu' ) ); }
	if ( function_exists( 'mxnn_ok' ) && mxnn_ok() ) {
		if ( $hat( '/traumzeichen|traum eingetragen/iu' ) ) { $add( array( 'id' => 'traum', 'g' => $N, 'i' => '🌙', 't' => 'Willst du deine Träume festhalten?', 'x' => 'Morgens kurz aufschreiben, was du geträumt hast.', 'k' => 'Träume festhalten', 're' => '/traumzeichen|traum eingetragen/iu' ) ); }
		if ( $hat( '/intention/iu' ) ) { $add( array( 'id' => 'intention', 'g' => $N, 'i' => '🎯', 't' => 'Eine Intention für die Nacht setzen?', 'x' => 'Abends dem Traum eine Richtung geben.', 'k' => 'Intention für die Nacht', 're' => '/intention/iu' ) ); }
		$add( array( 'id' => 'wecker', 'g' => $N, 'i' => '⏰', 't' => 'Möchtest du einen Wecker-Plan fürs Traumfenster?', 'x' => 'Er weckt dich zur besten Zeit, um dich an Träume zu erinnern.', 'k' => 'Wecker-Plan', 're' => '/wecker/iu' ) );
		$add( array( 'id' => 'bett', 'g' => $N, 'i' => '🛏', 't' => 'Wann gehst du meist ins Bett?', 'x' => 'Danach richtet sich dein Wecker-Plan. Du kannst es später ändern.', 'k' => 'Bettzeit', 'typ' => 'wahl', 'wenn' => 'wecker',
			'opt' => array( '21:30' => '21:30 Uhr', '22:00' => '22:00 Uhr', '22:30' => '22:30 Uhr', '23:00' => '23:00 Uhr', '23:30' => '23:30 Uhr', '00:00' => '00:00 Uhr', '01:00' => '01:00 Uhr' ) ) );
	}
	if ( function_exists( 'mxtb_ok' ) && mxtb_ok() ) {
		$add( array( 'id' => 'tagebuch', 'g' => $L, 'i' => '📓', 't' => 'Schreibst du gern Tagebuch?', 'x' => 'Ein ruhiger Ort für deine Gedanken, nur für dich.', 'k' => 'Tagebuch', 're' => '/tagebuch geschrieben/iu' ) );
		$add( array( 'id' => 'ern', 'g' => $L, 'i' => '🥗', 't' => 'Möchtest du deine Ernährung festhalten?', 'x' => 'Was du isst und wie es dir damit geht.', 'k' => 'Ernährung', 're' => '/ernährung eingetragen/iu', 'bs' => 'ernaehrung' ) );
		$add( array( 'id' => 'zyklus', 'g' => $L, 'i' => '🌸', 't' => 'Möchtest du deinen Zyklus begleiten?', 'x' => 'Zyklustag und Phase werden für dich mitgerechnet.', 'k' => 'Zyklus', 're' => '/zyklus eingetragen/iu', 'bs' => 'zyklus' ) );
	}
	$add( array( 'id' => 'mails', 'g' => $M, 'i' => '✉️', 't' => 'Dürfen wir dir kleine Hinweise mailen?', 'x' => 'Zum Beispiel, wenn jemand antwortet oder FLUX deine Frage beantwortet hat. Wichtige Mails zu Bestellungen kommen immer.', 'k' => 'Hinweise per Mail' ) );
	$add( array( 'id' => 'anon', 'g' => $M, 'i' => '🎭', 't' => 'Wie sollen wir dich zeigen, wenn du etwas teilst?', 'x' => 'Nur die Voreinstellung. Bei jedem Beitrag kannst du es ändern. Alles andere bleibt privat.', 'k' => 'Anzeige beim Teilen', 'typ' => 'wahl',
		'opt' => array( '0' => '👤 Mit meinem Vornamen', '1' => '🎭 Anonym' ) ) );
	return $f;
}

// Die Einführung: jede Seite eine Karte
function mxon_intro() {
	return array(
		array( 'i' => '🌌', 't' => 'Willkommen', 'x' => 'Das ist dein Portal für Bewusstsein, Träume und Alltag. In ein paar Minuten richten wir es gemeinsam für dich ein.' ),
		array( 'i' => '🏕', 't' => 'BaseCamp', 'x' => 'Dein Alltag: Mein Tag, Logbuch, Nachtlabor und Zähler. Alles, was du täglich nutzt, an einem Ort.' ),
		array( 'i' => '🧭', 't' => 'Mentor Portal', 'x' => 'Deine KI-Begleiter und die Selbsterkenntnis. Was sie von dir lesen dürfen, bestimmst nur du.' ),
		array( 'i' => '☀️', 't' => 'Mein Tag', 'x' => 'Deine Liste mit kleinen Schritten für jeden Tag. Gleich legst du fest, was darauf stehen soll.' ),
		array( 'i' => '🔒', 't' => 'Deine Daten', 'x' => 'Träume, Logbuch und Tagebuch sieht nur du. Geteilt wird nur, was du selbst teilst.' ),
		array( 'i' => '✨', 't' => 'Kurz einrichten', 'x' => 'Jetzt kommen ein paar einfache Fragen. Du kannst alles später in den Einstellungen ändern.' ),
	);
}

// Antworten speichern
add_action( 'admin_post_mxon_fertig', function () {
	if ( ! is_user_logged_in() ) { wp_die( 'Bitte melde dich an.' ); } check_admin_referer( 'mxon' ); $uid = get_current_user_id();
	$a = isset( $_POST['a'] ) && is_array( $_POST['a'] ) ? array_map( 'sanitize_text_field', wp_unslash( $_POST['a'] ) ) : array();
	$F = mxon_fragen( $uid ); $ja = function ( $id ) use ( $a ) { return isset( $a[ $id ] ) && '1' === (string) $a[ $id ]; };
	$beantwortet = function ( $id ) use ( $a ) { return isset( $a[ $id ] ) && in_array( (string) $a[ $id ], array( '0', '1' ), true ); };
	// Mein Tag: Punkte an oder aus
	if ( function_exists( 'mxht_items_roh' ) ) {
		$alt = get_user_meta( $uid, 'mxht_sel', true ); $alt = is_array( $alt ) ? $alt : array();
		$s = (array) ( $alt['s'] ?? array() ); $g = (array) ( $alt['g'] ?? array() ); $d = (array) ( $alt['d'] ?? array() ); $ge = false;
		foreach ( mxht_items_roh( $uid ) as $x ) {
			$sid = (string) ( $x['sid'] ?? '' ); if ( '' === $sid || 'Geatmet oder meditiert' === ( $x['sl'] ?? '' ) ) { continue; }
			foreach ( $F as $q ) {
				if ( '' === $q['re'] || ! $beantwortet( $q['id'] ) || ! preg_match( $q['re'], ( $x['sl'] ?? '' ) . ' ' . ( $x['t'] ?? '' ) ) ) { continue; }
				$s[ $sid ] = $ja( $q['id'] ) ? 1 : 0; $g[ $sid ] = (string) ( $x['g'] ?? '' ); $d[ $sid ] = empty( $x['aus'] ) ? 1 : 0; $ge = true;
			}
		}
		if ( $ge ) { update_user_meta( $uid, 'mxht_sel', array( 's' => $s, 'g' => $g, 'd' => $d, 'ts' => time() ) ); }
	}
	// Logbuch: Bausteine
	if ( function_exists( 'mxtb_set' ) && function_exists( 'mxtb_bausteine' ) ) {
		$ls = mxtb_set(); $an = (array) $ls['an']; $ge = false;
		foreach ( $F as $q ) {
			if ( '' === $q['bs'] || ! $beantwortet( $q['id'] ) || ! isset( mxtb_bausteine()[ $q['bs'] ] ) ) { continue; }
			$an = array_values( array_diff( $an, array( $q['bs'] ) ) ); if ( $ja( $q['id'] ) ) { $an[] = $q['bs']; } $ge = true;
		}
		if ( $ge ) { $ls['an'] = array_values( array_unique( $an ) ); update_user_meta( $uid, 'mxtb_s', $ls ); }
	}
	// Bettzeit
	if ( $ja( 'wecker' ) && isset( $a['bett'] ) && preg_match( '/^([01]\d|2[0-3]):[0-5]\d$/', $a['bett'] ) ) { update_user_meta( $uid, 'mxnn_bett', $a['bett'] ); }
	// Mails
	if ( $beantwortet( 'mails' ) ) { $v = $ja( 'mails' ) ? '1' : '0'; foreach ( array( 'mxse_antwort_mail', 'mxse_mail_geschenk', 'mxse_mail_flux' ) as $k ) { update_user_meta( $uid, $k, $v ); } }
	// Anzeige beim Teilen
	if ( isset( $a['anon'] ) && in_array( $a['anon'], array( '0', '1' ), true ) ) { $st = get_user_meta( $uid, 'mxse_std', true ); $st = is_array( $st ) ? $st : array(); $st['anon'] = (int) $a['anon']; update_user_meta( $uid, 'mxse_std', $st ); }
	update_user_meta( $uid, 'mxa_willkommen', 1 ); update_user_meta( $uid, 'mxon_fertig', time() );
	wp_safe_redirect( function_exists( 'mxdl_url' ) ? mxdl_url() : home_url( '/' ) ); exit;
} );

// Die Karten-Strecke als Überlagerung
function mxon_html( $uid ) {
	$u = get_userdata( $uid ); $vn = $u ? trim( (string) $u->first_name ) : '';
	if ( '' === $vn && function_exists( 'mxco_name' ) ) { $vn = (string) mxco_name( $uid ); }
	$st = function_exists( 'mxa_start_url' ) ? mxa_start_url() : home_url( '/community/' );
	$d = array( 'name' => $vn, 'intro' => mxon_intro(), 'q' => mxon_fragen( $uid ), 'post' => admin_url( 'admin-post.php' ), 'nonce' => wp_create_nonce( 'mxon' ), 'skip' => add_query_arg( 'mxw', 2, $st ), 'nz' => 'Mails & Privatsphäre' );
	$css = '#mxon{position:fixed;inset:0;z-index:2147482500;background:rgba(5,3,15,.86);display:flex;align-items:center;justify-content:center;padding:14px;font-family:inherit}'
		. '#mxon .c{position:relative;width:100%;max-width:440px;max-height:94vh;overflow:auto;box-sizing:border-box;padding:22px 20px 18px;border-radius:24px;border:1.5px solid #f0c862;background:#120d33;color:#fff;text-align:center}'
		. '#mxon .pb{height:5px;border-radius:5px;background:rgba(255,255,255,.14);margin:0 36px 16px 0;overflow:hidden}#mxon .pb i{display:block;height:100%;background:#f0c862;border-radius:5px;transition:width .25s}'
		. '#mxon .x{position:absolute;top:10px;right:10px;width:34px;height:34px;border-radius:50%;border:1px solid rgba(255,255,255,.3);background:rgba(255,255,255,.08);color:#fff;font-size:15px;line-height:32px;text-align:center;text-decoration:none!important;cursor:pointer;padding:0}'
		. '#mxon .g{display:inline-block;margin:0 0 8px;padding:3px 12px;border-radius:99px;background:rgba(240,200,98,.16);color:#f0c862;font-size:.78rem;font-weight:700;letter-spacing:.03em}'
		. '#mxon .e{font-size:2.6rem;line-height:1.1;margin:4px 0 6px}#mxon h3{margin:0 0 10px;font-size:1.4rem;line-height:1.25;color:#fff}#mxon p{margin:0 0 16px;font-size:1rem;line-height:1.5;color:#e3defa}'
		. '#mxon .b{display:block;width:100%;box-sizing:border-box;margin:0 0 9px;padding:14px;border-radius:14px;border:1.5px solid rgba(240,200,98,.55);background:rgba(255,255,255,.05);color:#fff;font:inherit;font-weight:700;font-size:1.02rem;text-align:center;text-decoration:none!important;cursor:pointer}'
		. '#mxon .b.on,#mxon .go{background:#f0c862;border-color:#f0c862;color:#2a1c00!important}#mxon .go{display:block;width:100%;box-sizing:border-box;padding:14px;border-radius:14px;border:0;font:inherit;font-weight:800;font-size:1.05rem;cursor:pointer;text-align:center;text-decoration:none!important}'
		. '#mxon .zu{display:inline-block;margin-top:8px;background:none;border:0;color:#bdb2f0;font:inherit;font-size:.92rem;cursor:pointer;padding:6px 10px}#mxon .zu[hidden]{display:none}'
		. '#mxon ul{list-style:none;margin:0 0 16px;padding:0;text-align:left}#mxon li{padding:7px 12px;margin:0 0 6px;border-radius:12px;background:rgba(255,255,255,.07);color:#fff;font-size:.98rem}';
	return '<style>' . $css . '</style><div id="mxon"><div class="c" role="dialog" aria-label="Einrichtung"><div class="pb"><i></i></div><a class="x" href="' . esc_url( $d['skip'] ) . '" aria-label="Später">&#10005;</a><div id="mxon-k"></div></div></div>'
		. '<script>(function(){var D=' . wp_json_encode( $d ) . ',K=document.getElementById("mxon-k"),B=document.querySelector("#mxon .pb i"),A={},S=[],i=0,n,j;'
		. 'D.intro.forEach(function(x,ix){var y={t:"i",d:x};if(ix===0&&D.name){y.d={i:x.i,t:"Willkommen, "+D.name,x:x.x}}S.push(y)});'
		. 'D.q.forEach(function(q){S.push({t:"q",d:q})});S.push({t:"f"});'
		. 'function E(t,c,x){var e=document.createElement(t);if(c)e.className=c;if(x!==undefined)e.textContent=x;return e}'
		. 'function ok(s){return s.t!=="q"||!s.d.wenn||A[s.d.wenn]==="1"}'
		. 'function gehe(r){var k=i+r;while(k>=0&&k<S.length&&!ok(S[k]))k+=r;if(k>=0&&k<S.length){i=k;R()}}'
		. 'function R(){var s=S[i];K.innerHTML="";B.style.width=Math.round(i/(S.length-1)*100)+"%";'
		. 'if(s.t==="i"){K.appendChild(E("div","e",s.d.i));K.appendChild(E("h3","",s.d.t));K.appendChild(E("p","",s.d.x));var w=E("button","go","Weiter");w.type="button";w.onclick=function(){gehe(1)};K.appendChild(w)}'
		. 'else if(s.t==="q"){var q=s.d;K.appendChild(E("span","g",q.g));K.appendChild(E("div","e",q.i));K.appendChild(E("h3","",q.t));K.appendChild(E("p","",q.x));'
		. 'var o=q.typ==="wahl"?Object.keys(q.opt).map(function(v){return [v,q.opt[v]]}):[["1","Ja, gern"],["0","Eher nicht"]];o.forEach(function(p){var v=p[0],b=E("button","b"+(A[q.id]===v?" on":""),p[1]);b.type="button";b.onclick=function(){A[q.id]=v;b.className="b on";setTimeout(function(){gehe(1)},180)};K.appendChild(b)})}'
		. 'else{K.appendChild(E("div","e","🎉"));K.appendChild(E("h3","","Fertig"+(D.name?", "+D.name:"")+"!"));var l=E("ul");n=0;D.q.forEach(function(q){if(q.typ==="ja"&&q.g!==D.nz&&A[q.id]==="1"){n++;l.appendChild(E("li","","✓ "+q.k))}});'
		. 'if(!n){K.appendChild(E("p","","Du hast noch nichts ausgewählt. Das ist völlig in Ordnung, du kannst alles später in den Einstellungen anschalten."))}else{K.appendChild(E("p","","Das kommt in deinen Tag:"));K.appendChild(l)}'
		. 'var f=E("form");f.method="post";f.action=D.post;[["action","mxon_fertig"],["_wpnonce",D.nonce]].forEach(function(p){var h=E("input");h.type="hidden";h.name=p[0];h.value=p[1];f.appendChild(h)});'
		. 'Object.keys(A).forEach(function(k){var h=E("input");h.type="hidden";h.name="a["+k+"]";h.value=A[k];f.appendChild(h)});var g=E("button","go","Los geht’s");g.type="submit";f.appendChild(g);K.appendChild(f)}'
		. 'if(i>0){var z=E("button","zu","‹ Zurück");z.type="button";z.onclick=function(){gehe(-1)};K.appendChild(z)}}'
		. 'R()})();</script>';
}
