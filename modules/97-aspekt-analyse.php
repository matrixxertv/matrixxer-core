<?php
/**
 * Matrixxer Core: Aspekt-Analyse (Präfix mxoa_). Zunächst nur für die Administratorin (Test).
 * Eigene Aspekt-Namen aus dem Beobachter werden Hauptaspekten zugeordnet (Vorschlag der KI, die Person bestätigt).
 * Die eigenen Namen bleiben unverändert in den Einträgen stehen, die Zuordnung liegt getrennt daneben.
 * Auswertung nach Hauptaspekten (Häufigkeit, Tageszeit, Situationen, Wechsel) und KI-Analyse im Stil der Trigger-KI.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function mxoa_ok() { return is_user_logged_in() && current_user_can( 'manage_options' ) && function_exists( 'mxbo_alle' ) && function_exists( 'mxbo_aspekte' ); }
function mxoa_map( $uid ) { $m = get_user_meta( $uid, 'mxoa_map', true ); return is_array( $m ) ? $m : array(); }
// Schreibweise vereinheitlichen (Gross-/Kleinschreibung, Leerzeichen)
function mxoa_norm( $w ) { return mb_strtolower( trim( preg_replace( '/\s+/u', ' ', (string) $w ) ) ); }
// Der Beobachter steht über allen Aspekten und wird nie einem Aspekt zugeordnet
function mxoa_ist_beobachter( $w ) { $n = mxoa_norm( $w ); return false !== mb_strpos( $n, 'beobachter' ) || false !== mb_strpos( $n, 'wahres selbst' ); }
// Eigene Namen (Aspektwechsel) mit Häufigkeit, die nicht schon einem Standard-Aspekt entsprechen (Schreibweisen zusammengefasst)
function mxoa_namen( $uid ) {
	$std = array_map( 'mxoa_norm', mxbo_aspekte() ); $n = array(); $anz = array(); $disp = array();
	foreach ( mxbo_alle( $uid ) as $x ) {
		if ( 'a' !== ( $x['k'] ?? '' ) ) { continue; } $w = trim( (string) ( $x['w'] ?? '' ) ); $k = mxoa_norm( $w );
		if ( '' === $w || in_array( $k, $std, true ) || mxoa_ist_beobachter( $w ) ) { continue; }
		$anz[ $k ] = ( $anz[ $k ] ?? 0 ) + 1; if ( ! isset( $disp[ $k ] ) ) { $disp[ $k ] = $w; }
	}
	arsort( $anz ); foreach ( $anz as $k => $c ) { $n[ $disp[ $k ] ] = $c; }
	return $n;
}
function mxoa_ober( $w, $map ) {
	$w = trim( (string) $w ); if ( '' === $w ) { return ''; } $k = mxoa_norm( $w );
	if ( mxoa_ist_beobachter( $w ) ) { return 'Beobachter (Hauptaspekt)'; }
	foreach ( mxbo_aspekte() as $a ) { if ( mxoa_norm( $a ) === $k ) { return $a; } }
	foreach ( $map as $mk => $mv ) { if ( mxoa_norm( $mk ) === $k ) { return (string) $mv; } }
	return '';
}

// Zahlen für Auswertung und KI
function mxoa_zahlen( $uid ) {
	$map = mxoa_map( $uid ); $von = time() - 90 * DAY_IN_SECONDS; $E = array();
	foreach ( mxbo_alle( $uid ) as $x ) { if ( 'a' === ( $x['k'] ?? '' ) && (int) $x['ts'] >= $von && '' !== trim( (string) ( $x['w'] ?? '' ) ) ) { $E[] = $x; } }
	usort( $E, function ( $a, $b ) { return (int) $a['ts'] <=> (int) $b['ts']; } );
	$z = array( 'n' => count( $E ), 'ober' => array(), 'eigen' => array(), 'zeit' => array( 'Morgens' => 0, 'Mittags' => 0, 'Nachmittags' => 0, 'Abends' => 0, 'Nachts' => 0 ), 'sit' => array(), 'wechsel' => array(), 'offen' => 0, 'notiz' => array() );
	$vor = null;
	foreach ( $E as $x ) {
		$o = mxoa_ober( $x['w'], $map ); $name = trim( (string) $x['w'] ); $lab = '' === $o ? 'Noch nicht zugeordnet' : $o;
		if ( '' === $o ) { $z['offen']++; }
		$z['ober'][ $lab ] = ( $z['ober'][ $lab ] ?? 0 ) + 1; $z['eigen'][ $lab ][ $name ] = ( $z['eigen'][ $lab ][ $name ] ?? 0 ) + 1;
		$h = (int) wp_date( 'G', (int) $x['ts'] ); $zk = $h >= 5 && $h < 11 ? 'Morgens' : ( $h < 14 && $h >= 11 ? 'Mittags' : ( $h >= 14 && $h < 18 ? 'Nachmittags' : ( $h >= 18 && $h < 23 ? 'Abends' : 'Nachts' ) ) ); $z['zeit'][ $zk ]++;
		$nt = trim( (string) ( $x['t'] ?? '' ) ); if ( '' !== $nt ) { $z['notiz'][] = array( 'ts' => (int) $x['ts'], 'w' => $name, 'o' => $o, 't' => mb_substr( $nt, 0, 300 ) ); }
		foreach ( mxbo_sit_teile( $x['o'] ?? '' ) as $sq ) { $z['sit'][ $sq ] = ( $z['sit'][ $sq ] ?? 0 ) + 1; }
		if ( $vor && wp_date( 'Y-m-d', (int) $vor['ts'] ) === wp_date( 'Y-m-d', (int) $x['ts'] ) && '' !== $o && '' !== $vor['o'] && $vor['o'] !== $o ) { $k = $vor['o'] . ' → ' . $o; $z['wechsel'][ $k ] = ( $z['wechsel'][ $k ] ?? 0 ) + 1; }
		$vor = array( 'ts' => $x['ts'], 'o' => $o );
	}
	arsort( $z['ober'] ); arsort( $z['sit'] ); arsort( $z['wechsel'] );
	foreach ( $z['eigen'] as $k => $v ) { arsort( $v ); $z['eigen'][ $k ] = $v; }
	return $z;
}

// Zerlegt die KI-Antwort anhand der Labels (mehrzeilig, Markdown wird entfernt)
function mxoa_parse( $out ) {
	$out = preg_replace( '/[*#_`]+/u', '', $out ); $labels = 'MUSTER|ERKENNTNIS|ASPEKT\s*\d|WECHSEL|UEBUNG|ÜBUNG|VERSTEHEN|DEINE SICHT|WAHRES SELBST';
	$parts = preg_split( '/(?:^|\n)\s*(' . $labels . ')\s*:\s*/u', "\n" . $out, -1, PREG_SPLIT_DELIM_CAPTURE ); $k = function ( $x ) { return mb_substr( trim( preg_replace( '/\s*\n\s*/u', ' ', (string) $x ) ), 0, 1200 ); };
	$r = array( 'muster' => '', 'erkenntnis' => '', 'aspekte' => array(), 'wechsel' => '', 'uebung' => '' ); $cur = null;
	for ( $i = 1; $i + 1 < count( $parts ); $i += 2 ) {
		$l = mb_strtoupper( preg_replace( '/\s+/u', ' ', $parts[ $i ] ) ); $v = $k( $parts[ $i + 1 ] );
		if ( 'MUSTER' === $l ) { $r['muster'] = $v; } elseif ( 'ERKENNTNIS' === $l ) { $r['erkenntnis'] = $v; } elseif ( 'WECHSEL' === $l ) { $r['wechsel'] = $v; } elseif ( 'UEBUNG' === $l || 'ÜBUNG' === $l ) { $r['uebung'] = $v; }
		elseif ( 0 === strpos( $l, 'ASPEKT' ) ) { $r['aspekte'][] = array( 'n' => $v, 'v' => '', 'd' => '', 'w' => '' ); $cur = count( $r['aspekte'] ) - 1; }
		elseif ( null !== $cur ) { $f = 'VERSTEHEN' === $l ? 'v' : ( 'DEINE SICHT' === $l ? 'd' : 'w' ); $r['aspekte'][ $cur ][ $f ] = $v; }
	}
	return $r;
}
function mxoa_stat_html( $uid ) {
	$z = mxoa_zahlen( $uid ); if ( ! $z['n'] ) { return '<p class="mxbo-q">In den letzten 90 Tagen gibt es noch keine Aspektwechsel mit Namen.</p>'; }
	$h = '<h4>Nach Hauptaspekten (90 Tage, ' . (int) $z['n'] . ' Wechsel)</h4>' . mxbo_balken( $z['ober'] );
	foreach ( array_slice( $z['ober'], 0, 5, true ) as $o => $n ) {
		$e = array_slice( $z['eigen'][ $o ] ?? array(), 0, 6, true ); $t = array(); foreach ( $e as $nm => $c ) { $t[] = esc_html( $nm ) . ' (' . (int) $c . ')'; }
		if ( $t && 'Noch nicht zugeordnet' !== $o ) { $h .= '<p class="mxbo-q" style="margin:2px 0 8px"><b>' . esc_html( $o ) . ':</b> ' . implode( ', ', $t ) . '</p>'; }
	}
	if ( $z['offen'] ) { $h .= '<p class="mxbo-q">' . (int) $z['offen'] . ( 1 === (int) $z['offen'] ? ' Wechsel ist' : ' Wechsel sind' ) . ' noch keinem Hauptaspekt zugeordnet.</p>'; }
	$h .= '<h4>Tageszeit</h4>' . mxbo_balken( array_filter( $z['zeit'] ) );
	if ( $z['sit'] ) { $h .= '<h4>Situationen</h4>' . mxbo_balken( array_slice( $z['sit'], 0, 6, true ) ); }
	if ( $z['wechsel'] ) { $h .= '<h4>Häufige Wechsel (am selben Tag, von → nach)</h4>' . mxbo_balken( array_slice( $z['wechsel'], 0, 6, true ) ); }
	return $h;
}
function mxoa_zuordnung_html( $uid ) {
	$n = mxoa_namen( $uid ); $map = mxoa_map( $uid ); if ( ! $n ) { return '<p class="mxbo-q">Alle deine Aspekt-Namen stammen aus der Liste. Eigene Namen erscheinen hier, sobald du welche einträgst.</p>'; }
	$h = '<p class="mxbo-q">Deine Benennungen bleiben unverändert in deinen Einträgen stehen. Hier ordnest du sie nur einem Standardaspekt zu, damit die Auswertung zusammenfassen kann. Der Beobachter steht über allen Aspekten und wird nie zugeordnet. Den KI-Vorschlag für die Zuordnung findest du direkt beim Eintragen eines eigenen Aspekts.</p><div id="mxoa-liste">';
	foreach ( $n as $nm => $c ) {
		$cur = (string) ( $map[ $nm ] ?? '' ); $o = '<option value="">– noch nicht zugeordnet –</option>'; foreach ( mxbo_aspekte() as $a ) { $o .= '<option value="' . esc_attr( $a ) . '"' . ( $a === $cur ? ' selected' : '' ) . '>' . esc_html( $a ) . '</option>'; }
		$h .= '<div style="display:flex;gap:8px;align-items:center;margin:0 0 6px;flex-wrap:wrap"><span style="flex:1 1 140px"><b>' . esc_html( $nm ) . '</b> <small>(' . (int) $c . '×)</small></span><select data-mxoa-n="' . esc_attr( $nm ) . '" style="flex:1 1 170px;max-width:100%">' . $o . '</select></div>';
	}
	return $h . '</div><p style="margin:10px 0 0"><button type="button" class="mxoa-b" data-mxoa="speichern" style="width:auto;padding:8px 14px">Zuordnung speichern</button></p><p class="mxbo-q" id="mxoa-m" style="margin:6px 0 0"></p>';
}
function mxoa_ki_html( $uid ) {
	$k = get_user_meta( $uid, 'mxoa_ki', true ); if ( ! is_array( $k ) || empty( $k['z'] ) ) { return '<p class="mxbo-q">Noch keine Analyse erstellt.</p>'; }
	$h = '<p class="mxbo-q">Erstellt am ' . esc_html( wp_date( 'j.n.Y, H:i', (int) $k['ts'] ) ) . ' Uhr. Das ist eine Einordnung zum Ausprobieren, keine Wahrheit.</p>';
	$z = $k['z'];
	if ( ! empty( $z['roh'] ) ) { $h .= '<div class="mxbo-not" style="white-space:pre-wrap">' . esc_html( $z['roh'] ) . '</div>'; }
	if ( ! empty( $z['muster'] ) ) { $h .= '<div class="mxbo-not"><b>🔎 Muster</b><div>' . esc_html( $z['muster'] ) . '</div></div>'; }
	if ( ! empty( $z['erkenntnis'] ) ) { $h .= '<div class="mxbo-not"><b>💡 Was du über dich erkennen kannst</b><div>' . esc_html( $z['erkenntnis'] ) . '</div></div>'; }
	foreach ( (array) ( $z['aspekte'] ?? array() ) as $a ) { $h .= '<div class="mxbo-not"><b>🎭 ' . esc_html( $a['n'] ) . '</b>' . ( $a['v'] ? '<div><b>Verstehen:</b> ' . esc_html( $a['v'] ) . '</div>' : '' ) . ( $a['d'] ? '<div><b>Deine Sicht:</b> ' . esc_html( $a['d'] ) . '</div>' : '' ) . ( $a['w'] ? '<div><b>Wahres Selbst:</b> ' . esc_html( $a['w'] ) . '</div>' : '' ) . '</div>'; }
	if ( ! empty( $z['wechsel'] ) ) { $h .= '<div class="mxbo-not"><b>🔀 Wechsel</b><div>' . esc_html( $z['wechsel'] ) . '</div></div>'; }
	if ( ! empty( $z['uebung'] ) ) { $h .= '<div class="mxbo-not"><b>🌱 Übung für die nächste Woche</b><div>' . esc_html( $z['uebung'] ) . '</div></div>'; }
	return $h;
}
function mxoa_inner( $uid ) {
	return '<style>.mxoa-b{border:0;border-radius:12px;background:linear-gradient(135deg,#7c4dff,#4b2fd0);color:#fff;font-size:15px;font-weight:700;cursor:pointer;margin:0 6px 6px 0}.mxoa-b:disabled{opacity:.6}</style><h3>🧭 Aspekt-Analyse <small style="font-weight:400">(Test, nur für dich als Admin)</small></h3>'
		. '<details open><summary><b>1. Auswertung nach Hauptaspekten</b></summary>' . mxoa_stat_html( $uid ) . '</details>'
		. '<details open style="margin-top:10px"><summary><b>2. KI-Analyse mit Vorschlägen</b></summary><div id="mxoa-ki">' . mxoa_ki_html( $uid ) . '</div><p style="margin:10px 0 0"><button type="button" class="mxoa-b" data-mxoa="analyse" style="width:auto;padding:8px 14px">✨ Analyse erstellen</button></p><p class="mxbo-q" id="mxoa-m2" style="margin:6px 0 0"></p></details>';
}
// Karte unter der Aspekt-Auswertung (nur Admin)
function mxoa_karte( $uid ) {
	if ( ! mxoa_ok() ) { return ''; }
	$js = <<<'JS'
<script>(function(){if(window.mxoaJ)return;window.mxoaJ=1;
function post(a,card,extra,cb){var f=new FormData();f.append("action","mxoa_"+a);f.append("n",card.getAttribute("data-n"));for(var k in extra)f.append(k,extra[k]);fetch(card.getAttribute("data-u"),{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()}).then(cb).catch(function(){cb({success:false,data:"Das hat nicht geklappt. Bitte versuche es noch einmal."})})}
function sel(card){var m={};card.querySelectorAll("select[data-mxoa-n]").forEach(function(s){if(s.value)m[s.getAttribute("data-mxoa-n")]=s.value});return m}
document.addEventListener("click",function(e){var b=e.target.closest?e.target.closest("[data-mxoa]"):null;if(!b)return;var card=b.closest("#mxoa");if(!card)return;var a=b.getAttribute("data-mxoa"),m=card.querySelector("#mxoa-m"),m2=card.querySelector("#mxoa-m2");b.disabled=true;
 if(a==="vorschlag"){if(m)m.textContent="Die KI überlegt …";var n=[];card.querySelectorAll("select[data-mxoa-n]").forEach(function(s){n.push(s.getAttribute("data-mxoa-n"))});post("vorschlag",card,{namen:JSON.stringify(n)},function(j){b.disabled=false;if(!j.success){if(m)m.textContent=j.data||"Fehler";return}card.querySelectorAll("select[data-mxoa-n]").forEach(function(s){var v=j.data[s.getAttribute("data-mxoa-n")];if(v)s.value=v});if(m)m.textContent="Das ist ein Vorschlag. Bitte prüfen, ändern und dann „Zuordnung speichern“ tippen."})}
 else if(a==="speichern"){post("speichern",card,{map:JSON.stringify(sel(card))},function(j){b.disabled=false;if(j.success){card.innerHTML=j.data.html}else if(m)m.textContent=j.data||"Fehler"})}
 else if(a==="analyse"){if(m2)m2.textContent="Die KI wertet aus, das dauert einen Moment …";post("analyse",card,{},function(j){b.disabled=false;if(j.success){card.innerHTML=j.data.html}else if(m2)m2.textContent=j.data||"Fehler"})}
});})();</script>
JS;
	return '<div id="mxoa" class="mxbo-card" data-n="' . esc_attr( wp_create_nonce( 'mxoa' ) ) . '" data-u="' . esc_url( admin_url( 'admin-ajax.php' ) ) . '" style="margin-top:14px">' . mxoa_inner( $uid ) . '</div>' . $js;
}

function mxoa_pruefen() { check_ajax_referer( 'mxoa', 'n' ); if ( ! mxoa_ok() ) { wp_send_json_error( 'Kein Zugriff.' ); } return get_current_user_id(); }
// KI-Vorschlag: eigene Namen -> Hauptaspekt (nur Vorschlag, nichts wird gespeichert)
add_action( 'wp_ajax_mxoa_vorschlag', function () {
	$uid = mxoa_pruefen(); if ( ! function_exists( 'mxw_claude' ) ) { wp_send_json_error( 'Die KI ist gerade nicht verfügbar.' ); }
	$namen = json_decode( (string) wp_unslash( $_POST['namen'] ?? '[]' ), true ); $eig = array_keys( mxoa_namen( $uid ) );
	$namen = array_values( array_intersect( is_array( $namen ) ? $namen : array(), $eig ) ); if ( ! $namen ) { wp_send_json_error( 'Es gibt keine eigenen Namen zum Zuordnen.' ); }
	$ob = mxbo_aspekte();
	$sys = "Du hilfst einer Person, die ihr Bewusstsein erforscht (Aspekte, Beobachter, wahres Selbst). Sie hat eigene Namen für Aspekte vergeben. Ordne jeden Namen dem Standardaspekt aus der Liste zu, der am ehesten passt (Bedeutung, Gefühl, Rolle). Den Beobachter oder das wahre Selbst ordnest du NIE zu: Sie stehen über allen Aspekten. Erfinde keinen neuen Aspekt. Passt wirklich keiner, lass den Namen weg. Antworte NUR mit einem JSON-Objekt, Schlüssel = der Name exakt wie angegeben, Wert = ein Hauptaspekt exakt aus der Liste. Kein weiterer Text.\nHauptaspekte: " . implode( ' | ', $ob );
	list( $ok, $out ) = mxw_claude( $sys, array( array( 'role' => 'user', 'content' => "Namen:\n" . implode( "\n", array_map( function ( $x ) { return mb_substr( $x, 0, 80 ); }, $namen ) ) ) ), 1200, 'aspekte' );
	if ( ! $ok ) { wp_send_json_error( 'Das hat leider nicht geklappt. Bitte versuche es gleich noch einmal.' ); }
	if ( ! preg_match( '/\{.*\}/su', (string) $out, $m ) ) { wp_send_json_error( 'Der Vorschlag kam nicht richtig an. Bitte noch einmal versuchen.' ); }
	$j = json_decode( $m[0], true ); if ( ! is_array( $j ) ) { wp_send_json_error( 'Der Vorschlag kam nicht richtig an. Bitte noch einmal versuchen.' ); }
	$nz = function ( $x ) { return mb_strtolower( trim( preg_replace( '/\s+/u', ' ', (string) $x ) ) ); }; $jn = array(); foreach ( $j as $kk => $vv ) { $jn[ $nz( $kk ) ] = is_array( $vv ) ? (string) reset( $vv ) : (string) $vv; }
	$r = array(); foreach ( $namen as $nm ) { $v = trim( $jn[ $nz( $nm ) ] ?? '' ); if ( ! in_array( $v, $ob, true ) ) { foreach ( $ob as $o2 ) { if ( $nz( $o2 ) === $nz( $v ) ) { $v = $o2; } } } if ( in_array( $v, $ob, true ) ) { $r[ $nm ] = $v; } }
	wp_send_json_success( $r );
} );
add_action( 'wp_ajax_mxoa_speichern', function () {
	$uid = mxoa_pruefen(); $j = json_decode( (string) wp_unslash( $_POST['map'] ?? '{}' ), true ); $j = is_array( $j ) ? $j : array();
	$eig = mxoa_namen( $uid ); $ob = mxbo_aspekte(); $neu = array();
	foreach ( $j as $nm => $o ) { if ( isset( $eig[ $nm ] ) && in_array( $o, $ob, true ) ) { $neu[ (string) $nm ] = $o; } }
	update_user_meta( $uid, 'mxoa_map', $neu );
	wp_send_json_success( array( 'html' => mxoa_inner( $uid ) ) );
} );
add_action( 'wp_ajax_mxoa_analyse', function () {
	$uid = mxoa_pruefen(); if ( ! function_exists( 'mxw_claude' ) ) { wp_send_json_error( 'Die KI ist gerade nicht verfügbar.' ); }
	$z = mxoa_zahlen( $uid ); if ( $z['n'] < 5 ) { wp_send_json_error( 'Für eine Analyse brauche ich mindestens 5 Aspektwechsel mit Namen in den letzten 90 Tagen.' ); }
	$t = "Aspektwechsel der letzten 90 Tage: " . $z['n'] . "\n\nNach Hauptaspekten (in Klammern ihre eigenen Namen):\n";
	foreach ( array_slice( $z['ober'], 0, 8, true ) as $o => $n ) { $t .= '- ' . $o . ': ' . $n . '×'; $e = array_slice( $z['eigen'][ $o ] ?? array(), 0, 5, true ); if ( $e && 'Noch nicht zugeordnet' !== $o ) { $q = array(); foreach ( $e as $nm => $c ) { $q[] = mb_substr( $nm, 0, 50 ) . ' ' . $c . '×'; } $t .= ' (' . implode( ', ', $q ) . ')'; } $t .= "\n"; }
	$t .= "\nTageszeit: "; foreach ( $z['zeit'] as $k => $n ) { $t .= $k . ' ' . $n . ', '; }
	if ( $z['sit'] ) { $t .= "\nSituationen: "; foreach ( array_slice( $z['sit'], 0, 6, true ) as $k => $n ) { $t .= $k . ' ' . $n . ', '; } }
	if ( $z['wechsel'] ) { $t .= "\nHäufige Wechsel am selben Tag: "; foreach ( array_slice( $z['wechsel'], 0, 6, true ) as $k => $n ) { $t .= $k . ' ' . $n . '×, '; } }
	$no = array_slice( $z['notiz'], -40 ); if ( $no ) { $t .= "\n\nIhre eigenen Notizen zu den Wechseln (neueste zuletzt):\n"; foreach ( $no as $q ) { $t .= '- ' . wp_date( 'j.n. H:i', $q['ts'] ) . ' ' . mb_substr( $q['w'], 0, 50 ) . ( $q['o'] ? ' [' . $q['o'] . ']' : '' ) . ': ' . str_replace( array( "\r", "\n" ), ' ', $q['t'] ) . "\n"; } }
	$pn = array(); foreach ( (array) get_user_meta( $uid, 'mxbo_n', true ) as $q ) { if ( is_array( $q ) && 'a' === ( $q['g'] ?? '' ) && (int) ( $q['ts'] ?? 0 ) >= time() - 90 * DAY_IN_SECONDS && '' !== trim( (string) ( $q['t'] ?? '' ) ) ) { $pn[] = $q; } }
	$pn = array_slice( $pn, -10 ); if ( $pn ) { $t .= "\nPersönliche Gedanken zu Aspekten:\n"; foreach ( $pn as $q ) { $t .= '- ' . mb_substr( str_replace( array( "\r", "\n" ), ' ', (string) $q['t'] ), 0, 400 ) . "\n"; } }
	$sys = "Du begleitest eine Person, die sich selbst besser kennen und verstehen lernen will (Aspekte, Beobachter, wahres Selbst). Du bekommst ihre Aspektwechsel der letzten 90 Tage zusammengefasst, dazu ihre eigenen Notizen. Schreibe auf Deutsch, per Du, warm, konkret und ehrlich, ohne Diagnosen, ohne Warnhinweise, ohne Fragen am Ende. Beziehe die Notizen ausdrücklich ein: greife Inhalte, Auslöser, Gefühle und Formulierungen daraus auf. Stütze dich nur auf die Angaben und erfinde nichts. Namen anderer Personen nennst du nicht. Verwende kein Markdown (keine Sternchen, keine Rauten). " . ( function_exists( 'mxam_aspekt_sicht' ) ? mxam_aspekt_sicht( 'text' ) : '' ) . "Gib jeden Abschnitt mit genau diesem Label am Zeilenanfang aus, danach folgt der Text (gern mehrere Sätze):\n"
		. "MUSTER: <4 bis 6 Sätze: was zeigt sich über die Zeit, wann und in welchen Situationen wechselst du, was verbindet die Aspekte>\n"
		. "ERKENNTNIS: <3 bis 5 Sätze: was lernst du daraus über dich, über deine Bedürfnisse und deine Stärken>\n"
		. "ASPEKT 1: <Name des Hauptaspekts>\nVERSTEHEN: <3 bis 4 Sätze: was dieser Aspekt schützen oder erreichen will, was er in den Notizen zeigt, welche Angst dahinter liegen könnte und was sein Gegenpol wäre, also die andere Seite derselben Münze>\nDEINE SICHT: <1 bis 2 Sätze: eine gute, machbare Reaktion, wenn du ihn bemerkst>\nWAHRES SELBST: <1 bis 2 Sätze: was das wahre Selbst, ruhig, klar und liebevoll aus dem Beobachter heraus, hier tun würde>\n"
		. "ASPEKT 2: (gleiches Format)\nASPEKT 3: (gleiches Format)\nASPEKT 4: (gleiches Format)\n"
		. "WECHSEL: <2 bis 3 Sätze zu den häufigsten Wechseln und wo ein 3-Sekunden-Stopp helfen könnte>\n"
		. "UEBUNG: <ein konkreter kleiner Vorschlag für die nächste Woche>";
	list( $ok, $out ) = mxw_claude( $sys, array( array( 'role' => 'user', 'content' => $t ) ), 3000, 'aspekte' );
	if ( ! $ok ) { wp_send_json_error( 'Das hat leider nicht geklappt. Bitte versuche es gleich noch einmal.' ); }
	$r = mxoa_parse( (string) $out );
	if ( '' === $r['muster'] && ! $r['aspekte'] ) { $r['roh'] = mb_substr( trim( preg_replace( '/[*#]+/u', '', (string) $out ) ), 0, 6000 ); if ( '' === $r['roh'] ) { wp_send_json_error( 'Die Analyse kam nicht richtig an. Bitte noch einmal versuchen.' ); } }
	update_user_meta( $uid, 'mxoa_ki', array( 'ts' => time(), 'z' => $r ) );
	wp_send_json_success( array( 'html' => mxoa_inner( $uid ) ) );
} );
