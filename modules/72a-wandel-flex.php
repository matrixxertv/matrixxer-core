<?php
/**
 * Wandel-Weg flexibel: Der Plan bleibt das Rückgrat, Alma darf aber springen.
 *
 * - Alma schlägt Themen vor (Knopf "Was passt heute?", Ergebnis gilt für den Tag)
 * - Alma kann mitten im Gespräch ein anderes Thema vorziehen: Marke [[SPRUNG:id]] am Ende der Antwort wird zu einem Knopf,
 *   die laufende Sitzung bleibt geparkt (Sitzungen laufen schon einzeln weiter)
 * - "Heute nicht greifbar": Thema wird 7 Tage zurückgestellt, die Reihenfolge läuft weiter
 * - Vor jeder Sitzung fragt Alma, ob das Thema gerade spürbar ist
 * Alle Funktionen haben das Präfix mxfx_ (siehe tests/modulnamen-test.php). Ohne dieses Modul bleibt alles wie vorher.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

// Wie lange ein zurückgestelltes Thema in der Reihenfolge übersprungen wird
function mxfx_park_tage() { return 7; }

// Alle wählbaren Themen als kompakte Liste "id = Titel", nach Oberthema gruppiert (konstant, damit der Prompt-Cache greift)
function mxfx_liste() {
	if ( ! function_exists( 'mxtf_programm' ) ) { return ''; }
	$o = '';
	foreach ( mxtf_programm() as $m ) {
		$z = array();
		foreach ( $m['sitzungen'] as $s ) { if ( in_array( $s['typ'], array( 'sitzung', 'positiv' ), true ) ) { $z[] = $s['id'] . ' = ' . $s['titel']; } }
		if ( $z ) { $o .= $m['titel'] . ': ' . implode( '; ', $z ) . "\n"; }
	}
	return $o;
}

// Die Anweisung an Alma: Plan als Rückgrat, Sprünge nach Intuition, Marke [[SPRUNG:id]]
function mxfx_prompt() {
	static $t = null; if ( null !== $t ) { return $t; }
	$l = mxfx_liste(); if ( '' === $l ) { return $t = ''; }
	return $t = "FLEXIBLER WEG: Der Plan der Academy ist das Rückgrat, aber du bist nicht starr. Nicht jedes Thema ist jederzeit akut oder greifbar. Folge ihrer Intuition und dem, was bei {{NAME}} gerade lebendig ist.\n"
		. "- Sagt {{NAME}}, das Thema sei gerade nicht greifbar, spürt sie nichts dazu oder kommt im Gespräch ein anderes Thema deutlich stärker hoch (ein Trigger, ein Gefühl, ein Satz), dann beharre nicht auf dem Plan. Sprich es an und biete ihr zwei Wege an: das andere Thema in diesem Gespräch mit anzuschauen (dann arbeitest du einfach ein Stück daran mit, ohne etwas zu verschieben) oder es vorzuziehen.\n"
		. "- Zum Vorziehen setzt du GANZ AM ENDE deiner Antwort die Marke [[SPRUNG:id]] mit einer id aus der Liste unten. Daraus wird für sie ein Knopf. Die aktuelle Sitzung bleibt geparkt, sie kann jederzeit zurückkehren. Höchstens eine Marke pro Antwort, nur wenn dein Text das Vorziehen anbietet, nie über ihren Kopf hinweg, und nur ids aus der Liste.\n"
		. "- Kehre später zum geplanten Thema zurück, wenn es passt. Das Programm bleibt der rote Faden, nur der Weg dahin darf sich bewegen.\n"
		. "Themen (id = Titel):\n" . $l . "\n";
}

// Zieht die Marke [[SPRUNG:id]] aus einer Antwort. Gibt array( id, titel, url ) zurück, oder null. Alle Sprung-Marken werden entfernt.
function mxfx_sprung_extrahieren( &$reply ) {
	if ( false === stripos( $reply, '[[' ) || ! function_exists( 'mxtf_sitzungen' ) ) { return null; }
	$alle = mxtf_sitzungen(); $sp = null;
	if ( preg_match_all( '/\[\[\s*SPRUNG\s*:\s*([A-Za-z0-9_\-]+)\s*\]\]/u', $reply, $m ) ) {
		foreach ( $m[1] as $id ) { $id = strtolower( $id ); if ( ! $sp && isset( $alle[ $id ] ) && in_array( $alle[ $id ]['typ'], array( 'sitzung', 'positiv' ), true ) ) { $sp = array( 'id' => $id, 'titel' => $alle[ $id ]['titel'], 'url' => mxtf_url_sitzung( $id ) ); } }
		$reply = trim( preg_replace( '/\s*\[\[\s*SPRUNG\s*:[^\]]*\]\]/u', '', $reply ) );
	}
	return $sp;
}
// Der Knopf unter einer Antwort (auch beim erneuten Öffnen des Gesprächs)
function mxfx_sprung_html( $sp ) {
	if ( empty( $sp['id'] ) || ! function_exists( 'mxtf_sitzungen' ) ) { return ''; }
	$alle = mxtf_sitzungen(); if ( ! isset( $alle[ $sp['id'] ] ) ) { return ''; }
	return '<p class="mxfx-sp" style="margin:6px 0 10px 38px"><a class="mxk-btn" href="' . esc_url( mxtf_url_sitzung( $sp['id'] ) ) . '">➜ ' . esc_html( $alle[ $sp['id'] ]['titel'] ) . ' jetzt öffnen</a><br><span class="mxk-small">Dieses Gespräch bleibt gespeichert, du kannst jederzeit zurück.</span></p>';
}

// Zurückstellen ("Heute nicht greifbar")
function mxfx_ist_geparkt( $p, $id ) { return ! isset( $p['done'][ $id ] ) && ! empty( $p['park'][ $id ] ) && (int) $p['park'][ $id ] > current_time( 'timestamp' ) - mxfx_park_tage() * DAY_IN_SECONDS; }
function mxfx_entparken( $id ) { $p = mxtf_prog(); if ( isset( $p['park'][ $id ] ) ) { unset( $p['park'][ $id ] ); mxtf_prog_save( $p ); } }
add_action( 'admin_post_mxfx_park', function () {
	mxtf_post_ok(); $id = sanitize_key( $_POST['s'] ?? '' ); $alle = mxtf_sitzungen();
	if ( isset( $alle[ $id ] ) ) { $p = mxtf_prog(); $p['park'][ $id ] = current_time( 'timestamp' ); mxtf_prog_save( $p ); }
	mxtf_back( array( 'tm' => 'park', 'vorschlag' => 1 ) );
} );
// Block auf dem Startbildschirm einer Sitzung: Alma fragt, ob das Thema gerade spürbar ist
function mxfx_start_html( $id ) {
	if ( 'ankommen' === $id ) { return ''; }
	return '<div class="mxtf-fa" style="background:#fff7ea"><small>🦋 Alma fragt</small><p>Ist dieses Thema gerade spürbar oder greifbar für dich? Wenn nicht, ist das völlig in Ordnung. Dann schauen wir, was heute lebendiger ist.</p></div>';
}
function mxfx_start_knoepfe( $id ) {
	if ( 'ankommen' === $id ) { return ''; }
	return '<div style="display:flex;flex-wrap:wrap;justify-content:center;align-items:center;gap:10px;margin:12px 0 0;text-align:center"><span style="display:block;margin:0">' . mxtf_form( 'mxfx_park', array( 's' => $id ), 'Gerade nicht greifbar, später', 'mxk-btn mxk-btn2' ) . '</span><a class="mxk-btn mxk-btn2" style="margin:0" href="' . esc_url( mxtf_url( array( 'vorschlag' => 1 ) ) ) . '">Alma, was passt heute?</a></div>';
}
// Kleine Zeile in der laufenden Sitzung
function mxfx_park_zeile( $id ) {
	if ( 'ankommen' === $id ) { return ''; }
	return '<div class="mxk-small" style="display:flex;flex-wrap:wrap;justify-content:center;align-items:center;gap:10px;text-align:center;margin:4px 0 12px"><span>Gerade nicht greifbar?</span><span style="display:block;margin:0">' . mxtf_form( 'mxfx_park', array( 's' => $id ), 'Thema zurückstellen', 'mxk-btn mxk-btn2' ) . '</span><a href="' . esc_url( mxtf_url( array( 'vorschlag' => 1 ) ) ) . '">Etwas anderes vorschlagen lassen</a></div>';
}

// Vorschläge von Alma für heute (ein KI-Aufruf pro Tag und Klick, das Ergebnis bleibt für den Tag gespeichert)
function mxfx_vorschlag_gespeichert() {
	$v = get_user_meta( get_current_user_id(), 'mxfx_vorschlag', true );
	return ( is_array( $v ) && ( $v['tag'] ?? '' ) === current_time( 'Y-m-d' ) && ! empty( $v['items'] ) ) ? $v['items'] : array();
}
function mxfx_vorschlag_erzeugen() {
	if ( ! function_exists( 'mxw_claude' ) ) { return array( false, 'Die KI-Verbindung ist nicht aktiv.' ); }
	$alle = mxtf_sitzungen(); $p = mxtf_prog(); $jetzt = current_time( 'timestamp' );
	$nx = mxtf_naechste(); $plan = $nx ? $nx[0]['id'] . ' = ' . $nx[0]['titel'] : '(alles geschafft)';
	$fertig = array(); $d = $p['done']; uasort( $d, function ( $a, $b ) { return (int) ( $b['ts'] ?? 0 ) <=> (int) ( $a['ts'] ?? 0 ); } );
	foreach ( array_slice( array_keys( $d ), 0, 8 ) as $i ) { if ( isset( $alle[ $i ] ) ) { $fertig[] = $alle[ $i ]['titel']; } }
	$geparkt = array(); foreach ( $alle as $i => $s ) { if ( mxfx_ist_geparkt( $p, $i ) ) { $geparkt[] = $i . ' = ' . $s['titel']; } }
	$heute = ''; if ( function_exists( 'mxwt_eingetragen' ) ) { foreach ( (array) mxwt_eingetragen( 3 ) as $w => $z ) { $heute .= $w . ":\n- " . implode( "\n- ", array_slice( (array) $z, 0, 6 ) ) . "\n"; } }
	$ged = function_exists( 'mxtf_gedaechtnis' ) ? mb_substr( trim( mxtf_gedaechtnis() ), 0, 2500 ) : '';
	$sys = 'Du bist Alma, die Begleiterin von {{NAME}} in der Matrixxer Academy. Wähle aus der Themenliste bis zu drei Themen, die für {{NAME}} heute am besten passen. Der Plan (Rückgrat) schlägt als Nächstes vor: ' . $plan . '. Nimm es als erstes Thema, wenn es zu ihr heute passen kann; sonst nimm, was in ihren letzten Einträgen, Triggern und in deinem Gedächtnis gerade lebendig ist, und sag in einem Satz, warum. Nicht jedes Thema ist jederzeit akut oder greifbar. Wähle keine zurückgestellten Themen und nichts, was gerade erst geschafft wurde, außer es ist jetzt wirklich dran. Nutze nur ids aus der Liste. Schreibe jeden Grund als einen Satz in Du-Form, höchstens 18 Wörter. Antworte NUR mit JSON in genau dieser Form: {"items":[{"id":"…","grund":"…"}]}' . "\n\nThemen (id = Titel):\n" . mxfx_liste()
		. ( function_exists( 'mxam_prompt' ) ? "\n" . mxam_prompt( 'alma', true ) : '' );
	$u = "Zuletzt geschafft: " . ( $fertig ? implode( ', ', $fertig ) : 'noch nichts' ) . "\nZurückgestellt: " . ( $geparkt ? implode( '; ', $geparkt ) : 'nichts' ) . "\n\nEinträge der letzten Tage:\n" . ( '' !== $heute ? $heute : '(keine)' ) . "\nDein Gedächtnis:\n" . ( '' !== $ged ? $ged : '(leer)' );
	$r = mxw_claude( $sys, array( array( 'role' => 'user', 'content' => $u ) ), 700, 'wandel' );
	if ( empty( $r[0] ) ) { return array( false, (string) $r[1] ); }
	$t = (string) $r[1]; $a = strpos( $t, '{' ); $b = strrpos( $t, '}' ); $j = ( false !== $a && $b > $a ) ? json_decode( substr( $t, $a, $b - $a + 1 ), true ) : null;
	$items = array();
	foreach ( (array) ( $j['items'] ?? array() ) as $x ) {
		$id = sanitize_key( $x['id'] ?? '' ); if ( ! isset( $alle[ $id ] ) || ! in_array( $alle[ $id ]['typ'], array( 'sitzung', 'positiv' ), true ) || isset( $items[ $id ] ) ) { continue; }
		$items[ $id ] = array( 'id' => $id, 'grund' => mb_substr( trim( wp_strip_all_tags( (string) ( $x['grund'] ?? '' ) ) ), 0, 200 ) );
		if ( count( $items ) >= 3 ) { break; }
	}
	if ( ! $items ) { return array( false, 'Alma konnte gerade nichts vorschlagen. Versuch es gleich noch einmal.' ); }
	$items = array_values( $items ); update_user_meta( get_current_user_id(), 'mxfx_vorschlag', array( 'tag' => current_time( 'Y-m-d' ), 'items' => $items ) );
	return array( true, $items );
}
add_action( 'wp_ajax_mxfx_vorschlag', function () {
	check_ajax_referer( 'mxtf_chat' ); if ( ! mxtf_ok() ) { wp_send_json_error( 'Kein Zugriff.' ); }
	$items = empty( $_POST['neu'] ) ? mxfx_vorschlag_gespeichert() : array();
	if ( ! $items ) { $r = mxfx_vorschlag_erzeugen(); if ( ! $r[0] ) { wp_send_json_error( $r[1] ); } $items = $r[1]; }
	wp_send_json_success( mxfx_vorschlag_karten( $items ) );
} );
function mxfx_vorschlag_karten( $items ) {
	$alle = mxtf_sitzungen(); $h = '';
	foreach ( $items as $x ) {
		if ( ! isset( $alle[ $x['id'] ] ) ) { continue; }
		$h .= '<div class="mxtf-z" style="display:block;text-align:left;margin:8px 0;padding:12px 14px;background:#efeaff"><small>' . esc_html( $alle[ $x['id'] ]['modul'] ) . '</small><b style="display:block;margin:2px 0 4px">' . esc_html( $alle[ $x['id'] ]['titel'] ) . '</b>' . ( '' !== $x['grund'] ? '<span class="mxk-small" style="display:block;margin-bottom:8px">' . esc_html( $x['grund'] ) . '</span>' : '' ) . '<a class="mxk-btn" href="' . esc_url( mxtf_url_sitzung( $x['id'] ) ) . '">Öffnen</a></div>';
	}
	return $h;
}
// Karte auf "Mein Weg": Vorschläge, dazu die zurückgestellten Themen
function mxfx_vorschlag_html() {
	if ( ! function_exists( 'mxtf_sitzungen' ) ) { return ''; }
	$alle = mxtf_sitzungen(); $p = mxtf_prog(); $n = wp_create_nonce( 'mxtf_chat' ); $ajax = admin_url( 'admin-ajax.php' ); $auto = ! empty( $_GET['vorschlag'] );
	$h = '<div class="mxk-card" id="mxfx-karte"><h3>🦋 Was passt heute?</h3><p class="mxk-small" style="line-height:1.5">Du musst nicht immer der Reihe nach vorgehen. Tippe auf den Knopf: ' . esc_html( function_exists( 'mxtf_name' ) ? mxtf_name() : 'Alma' ) . ' schaut, was bei dir heute gerade lebendig ist, und schlägt dir passende Sitzungen vor. Der Kurs bleibt dein roter Faden, du kannst jederzeit zur nächsten Sitzung zurück.</p><div id="mxfx-v">' . mxfx_vorschlag_karten( mxfx_vorschlag_gespeichert() ) . '</div>'
		. '<p><button type="button" class="mxk-btn mxk-btn2" id="mxfx-b">' . ( mxfx_vorschlag_gespeichert() ? 'Neu vorschlagen' : 'Alma, was passt heute?' ) . '</button></p>';
	$g = array(); foreach ( $alle as $id => $s ) { if ( mxfx_ist_geparkt( $p, $id ) ) { $g[] = '<a href="' . esc_url( mxtf_url_sitzung( $id ) ) . '">' . esc_html( $s['titel'] ) . '</a>'; } }
	if ( $g ) { $h .= '<p class="mxk-small">⏸ Zurückgestellt (gerade nicht greifbar): ' . implode( ', ', $g ) . '</p>'; }
	$h .= '</div><script>(function(){var b=document.getElementById("mxfx-b"),v=document.getElementById("mxfx-v"),busy=false;if(!b)return;function go(neu){if(busy)return;busy=true;b.textContent="Alma schaut …";var f=new FormData();f.append("action","mxfx_vorschlag");f.append("_ajax_nonce",' . wp_json_encode( $n ) . ');if(neu)f.append("neu","1");fetch(' . wp_json_encode( $ajax ) . ',{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){busy=false;if(j&&j.success){v.innerHTML=j.data;b.textContent="Neu vorschlagen"}else{b.textContent="Alma, was passt heute?";var m=document.createElement("p");m.className="mxk-small";m.textContent=(j&&j.data)||"Das hat gerade nicht geklappt.";v.innerHTML="";v.appendChild(m)}}).catch(function(){busy=false;b.textContent="Alma, was passt heute?"})}b.addEventListener("click",function(){go(v.children.length>0)});' . ( $auto ? 'if(!v.children.length)go(false);' : '' ) . '})();</script>';
	return $h;
}
