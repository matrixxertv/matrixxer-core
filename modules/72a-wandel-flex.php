<?php
/**
 * Wandel flexibel: Alma schlägt Themen vor und darf mitten im Gespräch ein anderes anbieten.
 *
 * - Knopf "Alma fragen" auf der Seite Meine Themen (Ergebnis gilt für den Tag)
 * - Marke [[SPRUNG:id]] am Ende einer Antwort wird zu einem Knopf, das laufende Gespräch bleibt gespeichert
 * Alle Funktionen haben das Präfix mxfx_ (siehe tests/modulnamen-test.php). Ohne dieses Modul bleibt alles wie vorher.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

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
	return $t = "FREIE THEMENWAHL: Es gibt keinen Kurs und keine Reihenfolge. {{NAME}} sucht sich selbst aus, woran sie arbeitet. Folge ihrer Intuition und dem, was bei ihr gerade lebendig ist.\n"
		. "- Kommt im Gespräch ein anderes Thema deutlich stärker hoch (ein Trigger, ein Gefühl, ein Satz), sprich es an und biete ihr zwei Wege an: es in diesem Gespräch mit anzuschauen oder ein eigenes Thema daraus zu machen.\n"
		. "- Für das eigene Thema setzt du GANZ AM ENDE deiner Antwort die Marke [[SPRUNG:id]] mit einer id aus der Liste unten. Daraus wird für sie ein Knopf. Das jetzige Gespräch bleibt gespeichert, sie kann jederzeit zurückkehren. Höchstens eine Marke pro Antwort, nur wenn dein Text es anbietet, nie über ihren Kopf hinweg, und nur ids aus der Liste.\n"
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

// Vorschläge von Alma für heute (ein KI-Aufruf pro Tag und Klick, das Ergebnis bleibt für den Tag gespeichert)
function mxfx_vorschlag_gespeichert() {
	$v = get_user_meta( get_current_user_id(), 'mxfx_vorschlag', true );
	return ( is_array( $v ) && ( $v['tag'] ?? '' ) === current_time( 'Y-m-d' ) && ! empty( $v['items'] ) ) ? $v['items'] : array();
}
function mxfx_vorschlag_erzeugen() {
	if ( ! function_exists( 'mxw_claude' ) ) { return array( false, 'Die KI-Verbindung ist nicht aktiv.' ); }
	$alle = mxtf_sitzungen(); $p = mxtf_prog(); $jetzt = current_time( 'timestamp' );
	$fertig = array(); $d = $p['done']; uasort( $d, function ( $a, $b ) { return (int) ( $b['ts'] ?? 0 ) <=> (int) ( $a['ts'] ?? 0 ); } );
	foreach ( array_slice( array_keys( $d ), 0, 8 ) as $i ) { if ( isset( $alle[ $i ] ) ) { $fertig[] = $alle[ $i ]['titel']; } }
	$heute = ''; if ( function_exists( 'mxwt_eingetragen' ) ) { foreach ( (array) mxwt_eingetragen( 3 ) as $w => $z ) { $heute .= $w . ":\n- " . implode( "\n- ", array_slice( (array) $z, 0, 6 ) ) . "\n"; } }
	$ged = function_exists( 'mxtf_gedaechtnis' ) ? mb_substr( trim( mxtf_gedaechtnis() ), 0, 2500 ) : '';
	$sys = 'Du bist Alma, die Begleiterin von {{NAME}} in der Matrixxer Academy. Wähle aus der Themenliste bis zu drei Themen, die für {{NAME}} heute am besten passen. Es gibt keine Reihenfolge. Nimm, was in ihren letzten Einträgen, Triggern und in deinem Gedächtnis gerade lebendig ist, und sag in einem Satz, warum. Nicht jedes Thema ist jederzeit akut oder greifbar. Wähle nichts, was gerade erst geschafft wurde, außer es ist jetzt wirklich dran. Nutze nur ids aus der Liste. Schreibe jeden Grund als einen Satz in Du-Form, höchstens 18 Wörter. Antworte NUR mit JSON in genau dieser Form: {"items":[{"id":"…","grund":"…"}]}' . "\n\nThemen (id = Titel):\n" . mxfx_liste()
		. ( function_exists( 'mxam_prompt' ) ? "\n" . mxam_prompt( 'alma', true ) : '' );
	$u = "Zuletzt geschafft: " . ( $fertig ? implode( ', ', $fertig ) : 'noch nichts' ) . "\n\nEinträge der letzten Tage:\n" . ( '' !== $heute ? $heute : '(keine)' ) . "\nDein Gedächtnis:\n" . ( '' !== $ged ? $ged : '(leer)' );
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
	$h = '<div class="mxk-card" id="mxfx-karte"><h3>🦋 Welches Thema passt heute?</h3><p class="mxk-small" style="line-height:1.5">Du weißt nicht, womit du anfangen sollst? ' . esc_html( function_exists( 'mxtf_name' ) ? mxtf_name() : 'Alma' ) . ' schaut, was bei dir heute gerade lebendig ist, und schlägt dir passende Themen vor.</p><div id="mxfx-v">' . mxfx_vorschlag_karten( mxfx_vorschlag_gespeichert() ) . '</div>'
		. '<p><button type="button" class="mxk-btn mxk-btn2" id="mxfx-b">' . ( mxfx_vorschlag_gespeichert() ? 'Neu vorschlagen' : 'Alma fragen' ) . '</button></p>';
	$h .= '</div><script>(function(){var b=document.getElementById("mxfx-b"),v=document.getElementById("mxfx-v"),busy=false;if(!b)return;function go(neu){if(busy)return;busy=true;b.textContent="Alma schaut …";var f=new FormData();f.append("action","mxfx_vorschlag");f.append("_ajax_nonce",' . wp_json_encode( $n ) . ');if(neu)f.append("neu","1");fetch(' . wp_json_encode( $ajax ) . ',{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){busy=false;if(j&&j.success){v.innerHTML=j.data;b.textContent="Neu vorschlagen"}else{b.textContent="Alma fragen";var m=document.createElement("p");m.className="mxk-small";m.textContent=(j&&j.data)||"Das hat gerade nicht geklappt.";v.innerHTML="";v.appendChild(m)}}).catch(function(){busy=false;b.textContent="Alma fragen"})}b.addEventListener("click",function(){go(v.children.length>0)});' . ( $auto ? 'if(!v.children.length)go(false);' : '' ) . '})();</script>';
	return $h;
}
