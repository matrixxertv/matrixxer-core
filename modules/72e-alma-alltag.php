<?php
/* Matrixxer Core – Modul: Alma im Alltag (seit 1.751.0)
   1. Fenster-Schleife: Nach einem Trigger öffnet sich ein Fenster von etwa fünf Stunden. Alma erinnert an einen kleinen, bewussten Wechsel
      (eine kleine Handlung aus dem Gegenpol). Danach hält man fest, wie lange die Erholung gedauert hat.
   2. Bemerken-Kurve: Man markiert, ob der Wechsel bewusst gewählt, beim Wechsel oder erst danach bemerkt wurde.
      Die Kurve zeigt über die Wochen, ob das Bemerken früher kommt.
   3. Muster-Radar: zählt Tageszeit, Wochentag und wiederkehrende Wörter in den eigenen Einträgen (ohne KI).
   4. Nachtschicht: kleine Abendrunde mit Satz, Anker und Ruhe von 0 bis 10, mit Serie der letzten Nächte.
   5. Persönliches Audio: Alma schreibt auf Knopfdruck ein Skript (etwa drei Minuten), die Sprachausgabe des Geräts liest es vor (höchstens fünf pro Tag).
   Alles läuft als Karten auf der Wandel-Startseite, ohne neue Seite. Speicher: Nutzer-Meta 'mxfa_fenster' (offenes Fenster) und 'mxfa_log' (Einträge).
   Alle Texte sind neutral formuliert. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function mxfa_dauer() { return 5 * HOUR_IN_SECONDS; }

// Arten des Bemerkens: Wert 2 = bewusst gewählt, 1 = beim Wechsel, 0 = erst danach
function mxfa_arten() {
	return array(
		'bewusst' => array( 2, 'Bewusst gewählt', 'vor dem Wechsel' ),
		'beim'    => array( 1, 'Beim Wechsel bemerkt', 'mittendrin' ),
		'danach'  => array( 0, 'Erst danach bemerkt', 'später, zählt auch' ),
	);
}

// Erholungszeit in Minuten (Mittelwert je Stufe, nur zum Vergleichen)
function mxfa_erholung() {
	return array(
		''     => array( null, 'Keine Angabe' ),
		'5'    => array( 5, 'Unter 5 Minuten' ),
		'30'   => array( 30, '5 bis 30 Minuten' ),
		'120'  => array( 120, '30 Minuten bis 2 Stunden' ),
		'360'  => array( 360, 'Mehrere Stunden' ),
		'1440' => array( 1440, 'Bis zum nächsten Tag oder länger' ),
	);
}

// Kleine Handlungen aus dem Gegenpol. Sie sind bewusst winzig und gehen in unter zwei Minuten.
function mxfa_aktionen() {
	return array(
		'Lege eine Hand auf den Bauch und atme dreimal lang aus.',
		'Stelle beide Füße fest auf den Boden und spüre, wo sie Kontakt haben.',
		'Trinke ein Glas Wasser, ganz langsam, und schmecke den ersten Schluck.',
		'Gehe kurz ans Fenster oder vor die Tür und sieh dir drei Dinge in der Ferne an.',
		'Sage dir in der dritten Person mit deinem Vornamen: „[Name] ist gerade aufgewühlt, und [Name] ist hier.“',
		'Drücke beide Handflächen fest gegeneinander, zähle bis zehn und lass los.',
		'Strecke dich einmal, so weit es geht, und lass die Schultern fallen.',
		'Schreibe einen Satz auf, was gerade da ist, ohne es zu bewerten.',
		'Wasche dir Hände und Gesicht mit kühlem Wasser.',
		'Suche in deinem Raum fünf Dinge einer Farbe und benenne sie leise.',
		'Gehe zwei Minuten langsam durch den Raum und spüre jeden Schritt.',
		'Nimm deinen Anker (Wort, Bild oder Berührung) und bleib eine Minute dabei.',
	);
}

function mxfa_fenster_get( $uid = 0 ) {
	$uid = $uid ?: get_current_user_id(); $f = get_user_meta( $uid, 'mxfa_fenster', true );
	if ( ! is_array( $f ) || empty( $f['bis'] ) ) { return array(); }
	return $f;
}
function mxfa_log_get( $uid = 0 ) {
	$uid = $uid ?: get_current_user_id(); $l = get_user_meta( $uid, 'mxfa_log', true );
	return is_array( $l ) ? $l : array();
}
function mxfa_log_add( $uid, $art, $trigger, $erh, $off ) {
	$arten = mxfa_arten(); if ( ! isset( $arten[ $art ] ) ) { return false; }
	$er = mxfa_erholung(); $erh = isset( $er[ $erh ] ) ? $erh : '';
	$l = mxfa_log_get( $uid );
	$l[] = array( 't' => time(), 'o' => (int) $off, 'a' => $art, 'x' => mb_substr( trim( $trigger ), 0, 160 ), 'e' => $erh );
	update_user_meta( $uid, 'mxfa_log', array_slice( $l, -400 ) );
	return true;
}

// Wochenwerte der Kurve: je Woche der Durchschnitt (0 bis 2) und die Anzahl, nach Gerätezeit (o = Minuten Versatz zu UTC)
function mxfa_wochen( $log, $n = 8, $jetzt = 0 ) {
	$jetzt = $jetzt ?: time(); $w = array();
	foreach ( $log as $e ) {
		$arten = mxfa_arten(); if ( ! isset( $arten[ $e['a'] ] ) ) { continue; }
		$lokal = (int) $e['t'] + 60 * (int) ( $e['o'] ?? 0 ); $wk = (int) floor( ( $lokal / 86400 + 3 ) / 7 ); // Montag als Wochenanfang
		$w[ $wk ][] = $arten[ $e['a'] ][0];
	}
	if ( ! $w ) { return array(); }
	ksort( $w ); $w = array_slice( $w, -$n, null, true ); $o = array();
	foreach ( $w as $k => $v ) { $o[] = array( 'woche' => $k, 'mittel' => array_sum( $v ) / count( $v ), 'n' => count( $v ) ); }
	return $o;
}

// Ein Satz zur Entwicklung, ruhig und ohne Druck
function mxfa_trend_text( $log ) {
	$n = count( $log ); if ( $n < 3 ) { return 'Nach den ersten Einträgen zeigt sich hier, ob das Bemerken früher kommt.'; }
	$arten = mxfa_arten(); $w = array_map( function ( $e ) use ( $arten ) { return $arten[ $e['a'] ][0] ?? 0; }, $log );
	$h = (int) floor( $n / 2 ); $a = array_sum( array_slice( $w, 0, $h ) ) / max( 1, $h ); $b = array_sum( array_slice( $w, $h ) ) / max( 1, $n - $h );
	if ( $b - $a >= 0.3 ) { return 'Du bemerkst den Wechsel inzwischen früher als am Anfang.'; }
	if ( $a - $b >= 0.3 ) { return 'Gerade kommt das Bemerken später. Das gehört zum Weg und sagt nichts über dich.'; }
	return 'Das Bemerken hält sich gerade auf einem Niveau. Jeder Eintrag zählt.';
}

// Erholungszeiten: Verlauf der letzten Einträge mit Angabe
function mxfa_erh_text( $log ) {
	$er = mxfa_erholung(); $m = array();
	foreach ( $log as $e ) { if ( '' !== ( $e['e'] ?? '' ) && isset( $er[ $e['e'] ] ) ) { $m[] = $er[ $e['e'] ][0]; } }
	if ( count( $m ) < 2 ) { return ''; }
	$l = array_slice( $m, -6 ); $h = (int) floor( count( $l ) / 2 );
	$a = array_sum( array_slice( $l, 0, $h ) ) / max( 1, $h ); $b = array_sum( array_slice( $l, $h ) ) / max( 1, count( $l ) - $h );
	if ( $b < $a * 0.8 ) { return 'Die Erholung dauert zuletzt kürzer.'; }
	if ( $b > $a * 1.25 ) { return 'Die Erholung dauert zuletzt länger. Gönne dir mehr Pausen.'; }
	return 'Die Erholungszeit bleibt ähnlich.';
}

function mxfa_kurve_svg( $wochen ) {
	if ( count( $wochen ) < 2 ) { return ''; }
	$bw = 300; $bh = 70; $n = count( $wochen ); $pts = array(); $pt = '';
	foreach ( $wochen as $i => $w ) {
		$x = 14 + ( $bw - 28 ) * ( $i / max( 1, $n - 1 ) ); $y = 8 + ( $bh - 16 ) * ( 1 - $w['mittel'] / 2 );
		$pts[] = round( $x, 1 ) . ',' . round( $y, 1 ); $pt .= '<circle cx="' . round( $x, 1 ) . '" cy="' . round( $y, 1 ) . '" r="3.5" fill="#d9b95f"/>';
	}
	return '<svg class="mxfa-svg" viewBox="0 0 ' . $bw . ' ' . $bh . '" role="img" aria-label="Kurve des Bemerkens über die Wochen"><line x1="14" y1="8" x2="' . ( $bw - 14 ) . '" y2="8" stroke="currentColor" stroke-opacity=".2"/><line x1="14" y1="' . ( $bh - 8 ) . '" x2="' . ( $bw - 14 ) . '" y2="' . ( $bh - 8 ) . '" stroke="currentColor" stroke-opacity=".2"/><polyline points="' . implode( ' ', $pts ) . '" fill="none" stroke="#d9b95f" stroke-width="2"/>' . $pt . '</svg>'
		. '<div class="mxfa-ax"><span>früher</span><span>später</span></div>';
}

// Die Alma-Hinweise im Gespräch
function mxfa_kontext() {
	$uid = get_current_user_id(); if ( ! $uid ) { return ''; }
	$log = mxfa_log_get( $uid ); if ( ! $log ) { return ''; }
	$arten = mxfa_arten(); $z = array_slice( $log, -8 ); $s = array();
	foreach ( $z as $e ) { $s[] = $arten[ $e['a'] ][1] . ( '' !== ( $e['x'] ?? '' ) ? ' (' . $e['x'] . ')' : '' ); }
	return "\n\nALLTAG VON {{NAME}} (letzte Wechsel, bewusst oder später bemerkt; nutze es nur, wenn es passt, ohne Druck): " . implode( '; ', $s ) . '. ' . mxfa_trend_text( $log );
}

// Die Karte (innen), wird auch von den Aktionen neu geliefert
function mxfa_karte_inner() {
	$f = mxfa_fenster_get(); $log = mxfa_log_get(); $arten = mxfa_arten(); $er = mxfa_erholung(); $jetzt = time();
	$h = '';
	$offen = $f && (int) $f['bis'] > $jetzt;
	if ( $offen ) {
		$h .= '<div class="mxfa-f"><b>Dein Fenster ist offen</b><span class="mxfa-z" data-bis="' . (int) $f['bis'] . '">noch ' . esc_html( human_time_diff( $jetzt, (int) $f['bis'] ) ) . '</span></div>'
			. '<p class="mxfa-a">' . esc_html( (string) ( $f['aktion'] ?? '' ) ) . '</p>'
			. ( ! empty( $f['trigger'] ) ? '<p class="mxfa-t">Anlass: ' . esc_html( $f['trigger'] ) . '</p>' : '' )
			. '<button type="button" class="mxfa-b" data-mxfa="zu">Fenster schließen</button>';
	} else {
		$h .= '<p class="mxfa-t">Nach einem Trigger öffnet sich ein Fenster von fünf Stunden. ' . esc_html( function_exists( 'mxtf_name' ) ? mxtf_name() : 'Alma' ) . ' schlägt dir eine kleine Handlung vor, mit der du bewusst wechselst.</p>'
			. '<input type="text" class="mxfa-in" data-f="trigger" maxlength="160" placeholder="Was hat dich getroffen? (kurz, freiwillig)">'
			. '<button type="button" class="mxfa-b mxfa-g" data-mxfa="auf">Fenster öffnen</button>';
	}
	$h .= '<hr class="mxfa-hr"><b class="mxfa-k">Wechsel festhalten</b>'
		. '<select class="mxfa-art" data-f="art" aria-label="Wie hast du den Wechsel bemerkt?">';
	foreach ( $arten as $k => $a ) { $h .= '<option value="' . esc_attr( $k ) . '">' . esc_html( $a[1] . ': ' . $a[2] ) . '</option>'; }
	$h .= '</select><select class="mxfa-erh" data-f="erh" aria-label="Wie lange hat die Erholung gedauert?">';
	foreach ( $er as $k => $a ) { $h .= '<option value="' . esc_attr( (string) $k ) . '">' . esc_html( ( '' === $k ? 'Erholungszeit: ' : 'Erholung: ' ) . $a[1] ) . '</option>'; }
	$h .= '</select><button type="button" class="mxfa-b" data-mxfa="log">Festhalten</button>';
	if ( $log ) {
		$w = mxfa_wochen( $log );
		$h .= '<hr class="mxfa-hr"><b class="mxfa-k">Deine Bemerken-Kurve</b>' . mxfa_kurve_svg( $w ) . '<p class="mxfa-t">' . esc_html( mxfa_trend_text( $log ) ) . ' ' . esc_html( mxfa_erh_text( $log ) ) . '</p>'
			. '<p class="mxfa-t">' . (int) count( $log ) . ' Einträge, davon ' . (int) count( array_filter( $log, function ( $e ) { return 'danach' !== $e['a']; } ) ) . ' schon beim oder vor dem Wechsel.</p>';
	}
	return $h;
}

function mxfa_css() {
	static $da = false; if ( $da ) { return ''; } $da = true;
	return '<style>.mxfa{margin:0}.mxfa .mxfa-f{display:flex;justify-content:space-between;gap:8px;align-items:baseline}.mxfa .mxfa-z{font-weight:700;color:#d9b95f}.mxfa .mxfa-a{margin:6px 0;font-weight:600}.mxfa .mxfa-t{margin:6px 0;font-size:.92rem;opacity:.9}.mxfa .mxfa-k{display:block;margin:2px 0 6px}.mxfa .mxfa-hr{border:0;border-top:1px solid currentColor;opacity:.18;margin:12px 0}.mxfa input,.mxfa select{width:100%;box-sizing:border-box;margin:0 0 8px;padding:9px 10px;border-radius:12px;border:1px solid rgba(217,185,95,.6);background:#fff;color:#241800!important;-webkit-text-fill-color:#241800;font:inherit}.mxfa select option{color:#241800;background:#fff}.mxfa .mxfa-b{display:block;width:100%;padding:10px 12px;border-radius:999px;border:1px solid #d9b95f;background:transparent;color:inherit;font:inherit;font-weight:700;cursor:pointer}.mxfa .mxfa-g{background:linear-gradient(135deg,#f6e2a0,#d9b95f);color:#241800}.mxfa .mxfa-svg{width:100%;height:auto;display:block}.mxfa .mxfa-ul{margin:0 0 6px;padding-left:18px}.mxfa .mxfa-ul li{margin:0 0 6px}.mxfa .mxfa-pts{display:flex;gap:8px;margin:10px 0 2px}.mxfa .mxfa-pt{width:14px;height:14px;border-radius:50%;border:1px solid #d9b95f;display:inline-block}.mxfa .mxfa-pt.an{background:#d9b95f}.mxfa-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px}.mxfa-tile{min-height:0!important;padding:10px 12px!important}.mxfa-tile.an{border-color:#d9b95f!important;background:rgba(217,185,95,.18)!important}.mxfa-pop{display:none;position:fixed;inset:0;z-index:99999;background:rgba(5,4,15,.72);align-items:center;justify-content:center;padding:14px}.mxfa-pop.on{display:flex}.mxfa-pb{position:relative;width:min(560px,100%);max-height:88vh;overflow:auto;border-radius:18px;background:#17132f;border:1px solid #d9b95f;padding:14px 16px;color:#f3ecd8;box-shadow:0 0 30px rgba(217,185,95,.3)}.mxfa-pb h3{margin:0 28px 8px 0;color:#d9b95f!important;-webkit-text-fill-color:#d9b95f!important}.mxfa-px{position:absolute;top:8px;right:10px;border:0;background:transparent;color:#f3ecd8;font-size:1.1rem;cursor:pointer}.mxfa-pb .mxfa{padding:0}@media(max-width:700px){.mxfa-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}.mxfa details summary{cursor:pointer;font-size:.9rem}.mxfa .mxfa-ax{display:flex;justify-content:space-between;font-size:.75rem;opacity:.7}</style>';
}

function mxfa_js() {
	static $da = false; if ( $da ) { return ''; } $da = true;
	$d = array( 'u' => admin_url( 'admin-ajax.php' ), 'n' => wp_create_nonce( 'mxtf_chat' ) );
	return '<script>(function(){if(window.mxfaInit)return;window.mxfaInit=1;var D=' . wp_json_encode( $d ) . ';'
		. 'function tick(){document.querySelectorAll(".mxfa-z[data-bis]").forEach(function(e){var s=parseInt(e.getAttribute("data-bis"),10)-Math.floor(Date.now()/1000);if(s<=0){e.textContent="abgelaufen";return}var h=Math.floor(s/3600),m=Math.floor(s%3600/60);e.textContent="noch "+(h?h+" Std ":"")+m+" Min"})}setInterval(tick,30000);tick();'
		. 'document.addEventListener("click",function(ev){var b=ev.target.closest&&ev.target.closest("[data-mxfa]");if(!b)return;var box=b.closest(".mxfa");if(!box)return;var f=new FormData();f.append("action","mxfa_aktion");f.append("_ajax_nonce",D.n);f.append("op",b.getAttribute("data-mxfa"));f.append("off",String(-new Date().getTimezoneOffset()));box.querySelectorAll("[data-f]").forEach(function(x){f.append(x.getAttribute("data-f"),x.value)});var d=new Date();f.append("tag",d.getFullYear()+"-"+("0"+(d.getMonth()+1)).slice(-2)+"-"+("0"+d.getDate()).slice(-2));var tx=b.textContent;b.disabled=true;if(b.getAttribute("data-mxfa")==="audio")b.textContent="Alma schreibt dein Audio …";fetch(D.u,{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){if(j&&j.success){box.querySelector(".mxfa-in-h").innerHTML=j.data.html;if(j.data.st){for(var k in j.data.st){document.querySelectorAll("[data-st=\""+k+"\"]").forEach(function(e){e.textContent=j.data.st[k][0];if(j.data.st[k][2]!==undefined)e.setAttribute("data-nd",j.data.st[k][2]);var t=e.closest(".mxfa-tile");if(t)t.classList.toggle("an",!!j.data.st[k][1])})}if(window.mxfaFix)window.mxfaFix()}if(j.data.rad){var r=document.querySelector(".mxfa-pop[data-k=radar] .mxfa-in-h");if(r)r.innerHTML=j.data.rad}tick()}else{b.disabled=false;b.textContent=tx;alert(j&&j.data&&typeof j.data==="string"?j.data:"Das hat leider nicht geklappt. Bitte noch einmal.")}}).catch(function(){b.disabled=false;b.textContent=tx;alert("Keine Verbindung. Bitte noch einmal.")})});'
		. '})();</script>';
}


// ---------------------------------------------------------------------------
// Muster-Radar: findet Wiederkehrendes in den eigenen Einträgen (ohne KI, nur Zählen)
// ---------------------------------------------------------------------------
function mxfa_tageszeit( $h ) { return $h < 5 ? 'nachts' : ( $h < 11 ? 'morgens' : ( $h < 14 ? 'mittags' : ( $h < 18 ? 'nachmittags' : ( $h < 22 ? 'abends' : 'nachts' ) ) ) ); }
function mxfa_radar_aus( $log, $texte = array() ) {
	$z = array(); $n = count( $log ); $tage = array( 'sonntags', 'montags', 'dienstags', 'mittwochs', 'donnerstags', 'freitags', 'samstags' );
	if ( $n >= 4 ) {
		$tz = array(); $wt = array(); $spaet = array();
		foreach ( $log as $e ) {
			$l = (int) $e['t'] + 60 * (int) ( $e['o'] ?? 0 ); $zt = mxfa_tageszeit( (int) gmdate( 'G', $l ) ); $d = (int) gmdate( 'w', $l );
			$tz[ $zt ] = ( $tz[ $zt ] ?? 0 ) + 1; $wt[ $d ] = ( $wt[ $d ] ?? 0 ) + 1;
			if ( 'danach' === $e['a'] ) { $spaet[ $zt ] = ( $spaet[ $zt ] ?? 0 ) + 1; }
		}
		arsort( $tz ); $k = key( $tz ); if ( $tz[ $k ] / $n >= 0.4 ) { $z[] = 'Deine Wechsel passieren am häufigsten ' . $k . ' (' . (int) $tz[ $k ] . ' von ' . $n . ').'; }
		arsort( $wt ); $k = key( $wt ); if ( $wt[ $k ] >= 3 && $wt[ $k ] / $n >= 0.4 ) { $z[] = 'Auffällig oft ' . $tage[ $k ] . '.'; }
		if ( $spaet ) { arsort( $spaet ); $k = key( $spaet ); if ( $spaet[ $k ] >= 2 ) { $z[] = 'Erst danach bemerkst du es am ehesten ' . $k . '. Dort hilft eine Erinnerung am meisten.'; } }
	}
	$sw = array( 'nicht', 'nichts', 'wieder', 'schon', 'wenn', 'dass', 'weil', 'aber', 'oder', 'immer', 'mich', 'mein', 'meine', 'meinen', 'sich', 'habe', 'hatte', 'wurde', 'wird', 'sind', 'dann', 'noch', 'einfach', 'mehr', 'sehr', 'diese', 'dieser', 'einen', 'einem', 'eine', 'jetzt', 'heute', 'hat', 'ist', 'war', 'und', 'der', 'die', 'das', 'ich', 'mit', 'von', 'für', 'auf', 'bei' );
	$w = array();
	foreach ( $texte as $t ) {
		$g = array_unique( preg_split( '/[^\p{L}]+/u', mb_strtolower( (string) $t ), -1, PREG_SPLIT_NO_EMPTY ) );
		foreach ( $g as $x ) { if ( mb_strlen( $x ) >= 4 && ! in_array( $x, $sw, true ) ) { $w[ $x ] = ( $w[ $x ] ?? 0 ) + 1; } }
	}
	$w = array_filter( $w, function ( $c ) { return $c >= 2; } ); arsort( $w );
	if ( $w ) { $z[] = 'Diese Wörter kehren in deinen Triggern wieder: ' . implode( ', ', array_map( function ( $x ) { return '„' . mb_strtoupper( mb_substr( $x, 0, 1 ) ) . mb_substr( $x, 1 ) . '“'; }, array_slice( array_keys( $w ), 0, 3 ) ) ) . '.'; }
	return $z;
}
function mxfa_radar_liste() {
	$log = mxfa_log_get(); $texte = array_filter( array_map( function ( $e ) { return $e['x'] ?? ''; }, $log ) );
	if ( function_exists( 'mxwt_tage' ) ) { foreach ( mxwt_tage() as $d ) { foreach ( (array) ( $d['trigger'] ?? array() ) as $e ) { $t = trim( (string) ( $e['t'] ?? '' ) ); if ( '' !== $t ) { $texte[] = $t; } } } }
	return mxfa_radar_aus( $log, $texte );
}
function mxfa_radar_html() {
	$z = mxfa_radar_liste();
	if ( ! $z ) { return '<p class="mxfa-t">Zeigt ab vier Einträgen, was sich wiederholt: Tageszeit, Wochentag, Wörter.</p>'; }
	return '<ul class="mxfa-ul"><li>' . implode( '</li><li>', array_map( 'esc_html', $z ) ) . '</li></ul><p class="mxfa-t">Beobachtungen, keine Urteile.</p>';
}

// ---------------------------------------------------------------------------
// Nachtschicht: kleine Abendrunde vor dem Schlafen (Satz, Anker, Ruhe 0 bis 10)
// ---------------------------------------------------------------------------
function mxfa_nacht_get( $uid = 0 ) { $l = get_user_meta( $uid ?: get_current_user_id(), 'mxfa_nacht', true ); return is_array( $l ) ? $l : array(); }
function mxfa_nacht_add( $uid, $tag, $satz, $anker, $ruhe ) {
	if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $tag ) ) { return false; }
	$l = array_values( array_filter( mxfa_nacht_get( $uid ), function ( $e ) use ( $tag ) { return ( $e['d'] ?? '' ) !== $tag; } ) );
	$l[] = array( 'd' => $tag, 's' => mb_substr( trim( $satz ), 0, 200 ), 'a' => mb_substr( trim( $anker ), 0, 120 ), 'r' => max( 0, min( 10, (int) $ruhe ) ) );
	update_user_meta( $uid, 'mxfa_nacht', array_slice( $l, -120 ) );
	return true;
}
// Zahl der Nächte in Folge bis einschließlich heute (oder gestern, wenn heute noch offen ist)
function mxfa_nacht_serie( $l, $heute ) {
	$d = array_flip( array_column( $l, 'd' ) ); $t = strtotime( $heute . ' 12:00:00 UTC' ); if ( ! $t ) { return 0; }
	if ( ! isset( $d[ gmdate( 'Y-m-d', $t ) ] ) ) { $t -= 86400; } $n = 0;
	while ( isset( $d[ gmdate( 'Y-m-d', $t ) ] ) ) { $n++; $t -= 86400; }
	return $n;
}
function mxfa_nacht_html() {
	$l = mxfa_nacht_get(); $letzte = $l ? end( $l ) : array(); $satz = (string) ( $letzte['s'] ?? '' ); $anker = (string) ( $letzte['a'] ?? '' );
	if ( '' === $satz && function_exists( 'mxen_aktuell' ) ) { $a = mxen_aktuell( 'tragsatz' ); if ( $a ) { $satz = trim( strtok( str_replace( "\r", '', (string) $a['t'] ), "\n" ) ); } }
	$h = '<p class="mxfa-t">Zwei Minuten vor dem Schlafen: Satz, Anker, Ruhe.</p>'
		. '<input type="text" class="mxfa-ns" data-f="satz" maxlength="200" placeholder="Dein Satz für die Nacht (gern in der dritten Person)" value="' . esc_attr( $satz ) . '">'
		. '<input type="text" class="mxfa-na" data-f="anker" maxlength="120" placeholder="Dein Anker (Wort, Bild oder Berührung)" value="' . esc_attr( $anker ) . '">'
		. '<select data-f="ruhe" aria-label="Wie ruhig bist du jetzt?">';
	for ( $i = 0; $i <= 10; $i++ ) { $h .= '<option value="' . $i . '"' . ( 6 === $i ? ' selected' : '' ) . '>Ruhe ' . $i . ' von 10' . ( 0 === $i ? ' (gar nicht)' : ( 10 === $i ? ' (ganz ruhig)' : '' ) ) . '</option>'; }
	$h .= '</select><button type="button" class="mxfa-b mxfa-g" data-mxfa="nacht">Nachtschicht abschließen</button>';
	if ( $l ) {
		$dots = ''; $heute = array_flip( array_column( $l, 'd' ) ); $t = time();
		for ( $i = 6; $i >= 0; $i-- ) { $dots .= '<i class="mxfa-pt' . ( isset( $heute[ gmdate( 'Y-m-d', $t - $i * 86400 ) ] ) ? ' an' : '' ) . '"></i>'; }
		$h .= '<div class="mxfa-pts" aria-label="Letzte sieben Nächte">' . $dots . '</div><p class="mxfa-t">' . (int) count( $l ) . ' Nachtschichten bisher.</p>';
	}
	return $h;
}


// ---------------------------------------------------------------------------
// Persönliches Audio: Alma schreibt aus Anker, neuem Satz und Wenn-Dann ein Skript (2 bis 4 Minuten),
// das die Handystimme (Sprachausgabe des Geräts) vorliest. Es entsteht nur auf Knopfdruck, höchstens fünfmal am Tag.
// ---------------------------------------------------------------------------
function mxfa_audio_get( $uid = 0 ) { $a = get_user_meta( $uid ?: get_current_user_id(), 'mxfa_audio', true ); return is_array( $a ) ? $a : array(); }
function mxfa_audio_prompt( $vn, $anker, $satz, $wd ) {
	return "Du schreibst ein persönliches Audio-Skript, das " . $vn . " sich selbst vorlesen lässt, ruhig und warm. Länge: 380 bis 520 Wörter (etwa drei Minuten Sprechzeit).\n"
		. "AUFBAU in dieser Reihenfolge, jeweils ein kurzer Absatz, Absätze durch eine Leerzeile getrennt:\n"
		. "1. Ankommen: ein paar langsame Atemzüge, lange ausatmen, den Körper spüren.\n"
		. "2. Anker: " . ( '' !== $anker ? 'der Anker ist „' . $anker . '“. Lade ihn ein, bleibe eine Weile dabei.' : 'lade einen Anker ein (ein Ort im Körper, an dem es sich sicher anfühlt).' ) . "\n"
		. "3. Alles darf da sein: was auch kommt, Gefühle, Gedanken, alte Muster, es darf da sein, ohne dass " . $vn . " es steuern, wegmachen oder bewerten muss. Nichts soll sich auflösen, alles darf dazugehören.\n"
		. "4. Der neue Satz in der dritten Person: " . ( '' !== $satz ? 'Der Satz ist „' . $satz . '“. Sprich ihn als „' . $vn . '“ in der dritten Person und wiederhole ihn dreimal, mit Pausen dazwischen.' : 'formuliere einen kurzen, stimmigen Satz in der dritten Person über ' . $vn . ' und wiederhole ihn dreimal.' ) . "\n"
		. "5. Wenn-Dann: " . ( '' !== $wd ? 'Der Plan ist „' . $wd . '“. Gehe ihn in Gedanken einmal durch, so als würde es gerade geschehen.' : 'lade ein, sich einen kleinen Moment im Alltag vorzustellen, in dem ' . $vn . ' bewusst wechselt.' ) . "\n"
		. "6. Rückkehr: Körper spüren, Füße, Raum, ruhig wieder da sein.\n"
		. "STIL: kurze Sätze, Du-Form nur in Atem- und Körperanleitungen, sonst dritte Person mit dem Namen. Pausen als „…“ am Satzende. Keine Hinweise auf Ärzte oder Therapie, keine Versprechen, keine Diagnosen, nichts erfinden, keine Details aus dem Leben, die nicht genannt wurden. Gib nur den Sprechtext aus, ohne Titel, Überschriften oder Anmerkungen.";
}
function mxfa_audio_html() {
	$a = mxfa_audio_get(); $n = mxfa_nacht_get(); $l = $n ? end( $n ) : array();
	$u = wp_get_current_user(); $vn = trim( (string) $u->first_name );
	$anker = (string) ( $a['anker'] ?? ( $l['a'] ?? '' ) ); $satz = (string) ( $a['satz'] ?? ( $l['s'] ?? '' ) ); $wd = (string) ( $a['wd'] ?? '' );
	if ( '' === $satz && function_exists( 'mxen_aktuell' ) ) { $t = mxen_aktuell( 'tragsatz' ); if ( $t ) { $satz = trim( strtok( str_replace( "\r", '', (string) $t['t'] ), "\n" ) ); } }
	$h = '';
	if ( ! empty( $a['text'] ) ) {
		$h .= '<div class="mxfa-au" data-text="' . esc_attr( wp_json_encode( preg_split( '/\n\s*\n/u', trim( (string) $a['text'] ) ) ) ) . '">'
			. '<select class="mxfa-tempo" aria-label="Sprechtempo"><option value="0.85">Tempo: langsam</option><option value="0.95" selected>Tempo: ruhig</option><option value="1.05">Tempo: normal</option></select>'
			. '<button type="button" class="mxfa-b mxfa-g" data-mxau="play">▶ Audio abspielen</button><button type="button" class="mxfa-b" data-mxau="stop" style="margin-top:8px">■ Stopp</button>'
			. '<details style="margin-top:8px"><summary>Text ansehen</summary><p class="mxfa-t" style="white-space:pre-line">' . esc_html( (string) $a['text'] ) . '</p></details></div><hr class="mxfa-hr"><b class="mxfa-k">Neu erstellen</b>';
	} else {
		$h .= '<p class="mxfa-t">Ein Audio von etwa drei Minuten aus Anker, Satz und Wenn-Dann, vorgelesen von deinem Handy.</p>';
	}
	$h .= '<input type="text" data-f="anker" maxlength="120" placeholder="Dein Anker (Wort, Bild oder Berührung)" value="' . esc_attr( $anker ) . '">'
		. '<input type="text" data-f="satz" maxlength="200" placeholder="Dein neuer Satz" value="' . esc_attr( $satz ) . '">'
		. '<input type="text" data-f="wd" maxlength="240" placeholder="Dein Wenn-Dann (Wenn …, dann …)" value="' . esc_attr( $wd ) . '">'
		. '<button type="button" class="mxfa-b" data-mxfa="audio">' . ( ! empty( $a['text'] ) ? 'Neues Audio schreiben' : 'Audio schreiben lassen' ) . '</button>';
	return $h;
}
function mxfa_audio_erzeugen( $uid, $anker, $satz, $wd ) {
	$u = get_userdata( $uid ); $vn = trim( (string) ( $u ? $u->first_name : '' ) ); if ( '' === $vn ) { $vn = 'du'; }
	$heute = gmdate( 'Y-m-d' ); $z = get_user_meta( $uid, 'mxfa_audio_n', true ); $z = is_array( $z ) && ( $z['d'] ?? '' ) === $heute ? $z : array( 'd' => $heute, 'n' => 0 );
	if ( (int) $z['n'] >= 5 ) { return array( false, 'Heute hast du schon fünf Audios geschrieben. Morgen geht es wieder.' ); }
	if ( ! function_exists( 'mxw_claude' ) ) { return array( false, 'Das Audio ist gerade nicht verfügbar.' ); }
	$r = mxw_claude( mxfa_audio_prompt( $vn, $anker, $satz, $wd ), array( array( 'role' => 'user', 'content' => 'Schreibe das Audio jetzt.' ) ), 1400, 'wandel' );
	if ( empty( $r[0] ) || '' === trim( (string) $r[1] ) ) { return array( false, is_string( $r[1] ?? null ) && '' !== $r[1] ? $r[1] : 'Das hat gerade nicht geklappt. Bitte noch einmal.' ); }
	$z['n']++; update_user_meta( $uid, 'mxfa_audio_n', $z );
	update_user_meta( $uid, 'mxfa_audio', array( 'text' => mb_substr( trim( (string) $r[1] ), 0, 4000 ), 'anker' => $anker, 'satz' => $satz, 'wd' => $wd, 't' => time() ) );
	return array( true, '' );
}
function mxfa_audio_js() {
	static $da = false; if ( $da ) { return ''; } $da = true;
	return '<script>(function(){if(window.mxauInit)return;window.mxauInit=1;var run=0;'
		. 'function stop(){run++;try{speechSynthesis.cancel()}catch(e){}}'
		. 'window.addEventListener("pagehide",stop);'
		. 'function voice(){var v=speechSynthesis.getVoices()||[];for(var i=0;i<v.length;i++){if(/^de/i.test(v[i].lang))return v[i]}return null}'
		. 'document.addEventListener("click",function(ev){var b=ev.target.closest&&ev.target.closest("[data-mxau]");if(!b)return;var box=b.closest(".mxfa-au");if(!box)return;'
		. 'if(b.getAttribute("data-mxau")==="stop"){stop();return}'
		. 'if(!window.speechSynthesis){alert("Dein Gerät kann leider nicht vorlesen.");return}stop();var my=run,P=[];try{P=JSON.parse(box.getAttribute("data-text"))}catch(e){}var r=parseFloat((box.querySelector(".mxfa-tempo")||{}).value)||0.95,i=0;'
		. 'function next(){if(my!==run||i>=P.length)return;var u=new SpeechSynthesisUtterance(P[i++]);u.lang="de-DE";u.rate=r;var v=voice();if(v)u.voice=v;u.onend=function(){setTimeout(next,1800)};u.onerror=function(){};speechSynthesis.speak(u)}next()});'
		. '})();</script>';
}

// Kurze Statuszeilen der Kacheln (Nachtschicht wird im Browser mit der Gerätezeit nachgezogen)
function mxfa_status() {
	$f = mxfa_fenster_get(); $offen = $f && (int) $f['bis'] > time();
	$n = mxfa_nacht_get(); $nd = $n ? (string) end( $n )['d'] : '';
	$r = count( mxfa_radar_liste() ); $a = mxfa_audio_get();
	return array(
		'fenster' => array( $offen ? 'offen, noch ' . human_time_diff( time(), (int) $f['bis'] ) : 'Bereit', $offen ),
		'nacht'   => array( 'heute offen', false, $nd ),
		'radar'   => array( $r ? $r . ( 1 === $r ? ' Muster' : ' Muster' ) . ' gefunden' : 'ab 4 Einträgen', $r > 0 ),
		'audio'   => array( ! empty( $a['text'] ) ? 'bereit zum Abspielen' : 'noch keins', ! empty( $a['text'] ) ),
	);
}
function mxfa_kachel( $k, $ic, $t, $st, $an, $nd = '' ) {
	return '<button type="button" class="mxg-hk mxfa-tile' . ( $an ? ' an' : '' ) . '" data-pop="' . esc_attr( $k ) . '"><i>' . $ic . '</i><span><b>' . esc_html( $t ) . '</b><small data-st="' . esc_attr( $k ) . '"' . ( '' !== $nd ? ' data-nd="' . esc_attr( $nd ) . '"' : '' ) . '>' . esc_html( $st ) . '</small></span></button>';
}
function mxfa_pop( $k, $t, $in ) {
	return '<div class="mxfa-pop" data-k="' . esc_attr( $k ) . '" role="dialog" aria-label="' . esc_attr( $t ) . '"><div class="mxfa-pb"><button type="button" class="mxfa-px" data-mxpx aria-label="Schließen">✕</button><section class="mxfa"><h3>' . esc_html( $t ) . '</h3><div class="mxfa-in-h">' . $in . '</div></section></div></div>';
}
function mxfa_popjs() {
	static $da = false; if ( $da ) { return ''; } $da = true;
	return '<script>(function(){if(window.mxpopInit)return;window.mxpopInit=1;'
		. 'function fixNd(){var d=new Date(),h=d.getFullYear()+"-"+("0"+(d.getMonth()+1)).slice(-2)+"-"+("0"+d.getDate()).slice(-2);document.querySelectorAll("[data-nd]").forEach(function(e){var ok=e.getAttribute("data-nd")===h;e.textContent=ok?"heute erledigt ✓":"heute offen";var t=e.closest(".mxfa-tile");if(t)t.classList.toggle("an",ok)})}fixNd();window.mxfaFix=fixNd;'
		. 'function zu(){document.querySelectorAll(".mxfa-pop.on").forEach(function(p){p.classList.remove("on")})}'
		. 'document.addEventListener("click",function(ev){var t=ev.target.closest&&ev.target.closest("[data-pop]");if(t){var w=t.closest(".mxfa-wrap");if(!w)return;var k=t.getAttribute("data-pop");w.__p=w.__p||{};var p=w.__p[k];if(!p){p=w.querySelector(".mxfa-pop[data-k=\\""+k+"\\"]");if(!p)return;document.body.appendChild(p);w.__p[k]=p}zu();p.classList.add("on");return}'
		. 'if(ev.target.closest&&ev.target.closest("[data-mxpx]")||(ev.target.classList&&ev.target.classList.contains("mxfa-pop"))){zu()}});'
		. 'document.addEventListener("keydown",function(e){if(e.key==="Escape")zu()});'
		. '})();</script>';
}

// Die Kacheln für die Wandel-Startseite: sechs kleine Kacheln, jede öffnet als Karte. $extra: weitere Kacheln (id, ic, t, st, an, html) von der Startseite
function mxfa_kacheln_html( $extra = array() ) {
	if ( ! function_exists( 'mxtf_ok' ) || ! mxtf_ok() ) { return ''; }
	$st = mxfa_status(); $k = ''; $p = '';
	foreach ( $extra as $e ) { $k .= mxfa_kachel( $e['id'], $e['ic'], $e['t'], $e['st'], ! empty( $e['an'] ) ); $p .= mxfa_pop( $e['id'], $e['t'], $e['html'] ); }
	$k .= mxfa_kachel( 'fenster', '⚡', 'Fenster', $st['fenster'][0], $st['fenster'][1] ) . mxfa_kachel( 'nacht', '🌙', 'Nachtschicht', $st['nacht'][0], false, $st['nacht'][2] )
		. mxfa_kachel( 'radar', '🧭', 'Muster-Radar', $st['radar'][0], $st['radar'][1] ) . mxfa_kachel( 'audio', '🎧', 'Mein Audio', $st['audio'][0], $st['audio'][1] );
	$p .= mxfa_pop( 'fenster', 'Alma im Alltag', mxfa_karte_inner() ) . mxfa_pop( 'nacht', 'Nachtschicht', mxfa_nacht_html() ) . mxfa_pop( 'radar', 'Muster-Radar', mxfa_radar_html() ) . mxfa_pop( 'audio', 'Mein Audio', mxfa_audio_html() );
	return mxfa_css() . '<div class="mxfa-wrap"><div class="mxfa-grid">' . $k . '</div>' . $p . '</div>' . mxfa_js() . mxfa_audio_js() . mxfa_popjs();
}

add_action( 'wp_ajax_mxfa_aktion', function () {
	check_ajax_referer( 'mxtf_chat' );
	if ( ! function_exists( 'mxtf_ok' ) || ! mxtf_ok() ) { wp_send_json_error( 'Kein Zugriff.' ); }
	$uid = get_current_user_id(); $op = sanitize_key( wp_unslash( $_POST['op'] ?? '' ) ); $off = max( -840, min( 840, (int) ( $_POST['off'] ?? 0 ) ) );
	$trigger = sanitize_text_field( wp_unslash( $_POST['trigger'] ?? '' ) );
	if ( 'auf' === $op ) {
		$ak = mxfa_aktionen(); $a = $ak[ abs( crc32( $uid . '|' . time() ) ) % count( $ak ) ];
		$u = wp_get_current_user(); $vn = trim( (string) $u->first_name ); $a = str_replace( '[Name]', '' !== $vn ? $vn : 'dein Name', $a );
		update_user_meta( $uid, 'mxfa_fenster', array( 'start' => time(), 'bis' => time() + mxfa_dauer(), 'trigger' => mb_substr( $trigger, 0, 160 ), 'aktion' => $a ) );
		if ( '' !== $trigger && function_exists( 'mxwt_add' ) ) { mxwt_add( 'trigger', $trigger, '', 'alltag' ); }
	} elseif ( 'zu' === $op ) {
		delete_user_meta( $uid, 'mxfa_fenster' );
	} elseif ( 'log' === $op ) {
		$f = mxfa_fenster_get( $uid ); $tg = $trigger ?: (string) ( $f['trigger'] ?? '' );
		if ( ! mxfa_log_add( $uid, sanitize_key( wp_unslash( $_POST['art'] ?? '' ) ), $tg, sanitize_key( wp_unslash( $_POST['erh'] ?? '' ) ), $off ) ) { wp_send_json_error( 'Ungültige Auswahl.' ); }
	} elseif ( 'audio' === $op ) {
		$r = mxfa_audio_erzeugen( $uid, mb_substr( sanitize_text_field( wp_unslash( $_POST['anker'] ?? '' ) ), 0, 120 ), mb_substr( sanitize_text_field( wp_unslash( $_POST['satz'] ?? '' ) ), 0, 200 ), mb_substr( sanitize_text_field( wp_unslash( $_POST['wd'] ?? '' ) ), 0, 240 ) );
		if ( ! $r[0] ) { wp_send_json_error( $r[1] ); }
		wp_send_json_success( array( 'html' => mxfa_audio_html(), 'st' => mxfa_status() ) );
	} elseif ( 'nacht' === $op ) {
		if ( ! mxfa_nacht_add( $uid, sanitize_text_field( wp_unslash( $_POST['tag'] ?? '' ) ), sanitize_text_field( wp_unslash( $_POST['satz'] ?? '' ) ), sanitize_text_field( wp_unslash( $_POST['anker'] ?? '' ) ), (int) ( $_POST['ruhe'] ?? 0 ) ) ) { wp_send_json_error( 'Ungültiges Datum.' ); }
		wp_send_json_success( array( 'html' => mxfa_nacht_html(), 'st' => mxfa_status() ) );
	} else { wp_send_json_error( 'Unbekannte Aktion.' ); }
	wp_send_json_success( array( 'html' => mxfa_karte_inner(), 'st' => mxfa_status(), 'rad' => mxfa_radar_html() ) );
} );
