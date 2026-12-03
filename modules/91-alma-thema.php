<?php
/**
 * Alma: Thema wählen und darüber sprechen
 * Die Person wählt einen Trigger, Glaubenssatz, Logbuch-Tag, Tagebucheintrag oder Traum.
 * Alma bekommt genau diesen Eintrag mit allen Feldern und beginnt dort.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function mxal_kurz( $t, $n ) { $t = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( (string) $t ) ) ); return function_exists( 'mb_substr' ) ? mb_substr( $t, 0, $n ) : substr( $t, 0, $n ); }
function mxal_arten() { return array( 'trigger' => array( '⚡', 'Trigger' ), 'glaub' => array( '💭', 'Glaubenssatz' ), 'logbuch' => array( '🔒', 'Logbuch' ), 'tagebuch' => array( '📓', 'Tagebuch' ), 'traum' => array( '🌙', 'Traum' ) ); }

// Alle wählbaren Einträge der Person: array( art, tag (Y-m-d), key, titel, text )
function mxal_eintraege( $uid ) {
	$o = array();
	// Trigger und Logbuch
	if ( function_exists( 'mxtb_eintraege' ) && function_exists( 'mxbo_t_id' ) ) {
		foreach ( mxtb_eintraege() as $d => $x ) {
			foreach ( (array) ( $x['trig'] ?? array() ) as $t ) {
				if ( ! is_array( $t ) ) { continue; } $t += array( 'z' => '', 'a' => array(), 'was' => '', 're' => '', 'da' => '', 'st' => 0, 'asp' => '', 'wu' => '' );
				$tx = 'Was hat getriggert: ' . $t['was'] . ( $t['a'] ? "\nAuslöser: " . implode( ', ', (array) $t['a'] ) : '' ) . ( '' !== $t['re'] ? "\nMeine Reaktion: " . $t['re'] : '' ) . ( '' !== $t['da'] ? "\nDarunter lag: " . $t['da'] : '' ) . ( '' !== (string) $t['asp'] ? "\nReagiert hat der Aspekt: " . $t['asp'] : '' ) . ( ! empty( $t['st'] ) ? "\nStärke: " . (int) $t['st'] . ' von 5' : '' ) . ( '' !== $t['wu'] ? "\nSo wäre ich als wahres Selbst: " . $t['wu'] : '' );
				$o[] = array( 'art' => 'trigger', 'tag' => (string) $d, 'key' => 'trigger|' . $d . '|' . mxbo_t_id( $d, $t ), 'titel' => mxal_kurz( $t['was'] ?: implode( ', ', (array) $t['a'] ), 90 ), 'text' => $tx );
			}
			$lb = array(); if ( ! empty( $x['st'] ) ) { $lb[] = 'Stimmung ' . (int) $x['st'] . ' von 5'; } if ( ! empty( $x['en'] ) ) { $lb[] = 'Energie ' . (int) $x['en'] . ' von 5'; }
			$txt = trim( (string) ( $x['tx'] ?? '' ) );
			if ( $txt || $lb ) { $o[] = array( 'art' => 'logbuch', 'tag' => (string) $d, 'key' => 'logbuch|' . $d, 'titel' => mxal_kurz( $txt ?: implode( ', ', $lb ), 90 ), 'text' => ( $lb ? implode( ', ', $lb ) . "\n" : '' ) . $txt ); }
		}
	}
	// Glaubenssätze
	if ( function_exists( 'mxbo_liste_von' ) ) {
		foreach ( mxbo_liste_von( $uid, 'mxbo_gs' ) as $g ) {
			if ( empty( $g['id'] ) ) { continue; }
			$tx = 'Glaubenssatz: ' . ( $g['t'] ?? '' ) . ( ! empty( $g['th'] ) ? "\nThema: " . $g['th'] : '' ) . ( ! empty( $g['w'] ) ? "\nAspekt, der das glaubt: " . $g['w'] : '' ) . ( ! empty( $g['q'] ) ? "\nHerkunft: " . $g['q'] : '' ) . ( ! empty( $g['s'] ) ? "\nStärke: " . $g['s'] . ' von 5' : '' ) . ( ! empty( $g['n'] ) ? "\nNeuer Satz: " . $g['n'] : '' );
			$o[] = array( 'art' => 'glaub', 'tag' => wp_date( 'Y-m-d', (int) ( $g['ts'] ?? time() ) ), 'key' => 'glaub|' . $g['id'], 'titel' => mxal_kurz( ( $g['t'] ?? '' ), 90 ), 'text' => $tx );
		}
	}
	global $wpdb;
	// Tagebuch (Wochen-Journal)
	if ( function_exists( 'mxco_t' ) ) {
		foreach ( (array) $wpdb->get_results( $wpdb->prepare( 'SELECT id, tag, text FROM ' . mxco_t( 'eintrag' ) . ' WHERE user_id=%d ORDER BY tag DESC LIMIT 200', $uid ), ARRAY_A ) as $r ) {
			$o[] = array( 'art' => 'tagebuch', 'tag' => (string) $r['tag'], 'key' => 'tagebuch|' . (int) $r['id'], 'titel' => mxal_kurz( $r['text'], 90 ), 'text' => (string) $r['text'] );
		}
	}
	// Träume
	if ( function_exists( 'mxtr_t' ) ) {
		$arten = function_exists( 'mxtr_arten' ) ? mxtr_arten() : array();
		foreach ( (array) $wpdb->get_results( $wpdb->prepare( 'SELECT id, tag, art, text FROM ' . mxtr_t( 'eintrag' ) . ' WHERE user_id=%d ORDER BY tag DESC LIMIT 200', $uid ), ARRAY_A ) as $r ) {
			$o[] = array( 'art' => 'traum', 'tag' => (string) $r['tag'], 'key' => 'traum|' . (int) $r['id'], 'titel' => mxal_kurz( $r['text'], 90 ), 'text' => ( $arten[ $r['art'] ] ?? 'Traum' ) . ":\n" . $r['text'] );
		}
	}
	usort( $o, function ( $a, $b ) { return strcmp( $b['tag'], $a['tag'] ); } );
	return $o;
}
function mxal_finden( $uid, $key ) { foreach ( mxal_eintraege( $uid ) as $e ) { if ( $e['key'] === $key ) { return $e; } } return null; }

function mxal_html() {
	// Seit 1.663.0: kompakte Auswahl statt langer Listen: 1. Art wählen, 2. Eintrag wählen (mit Suche), 3. Vorschau und "Darüber sprechen"
	$uid = get_current_user_id(); $A = mxal_arten(); $nm = esc_html( mxtf_name() );
	$hint = array( 'trigger' => 'Situationen, die dich getriggert haben', 'glaub' => 'Alte und neue Sätze über dich', 'logbuch' => 'Dein privates Tageslogbuch', 'tagebuch' => 'Deine Journal-Einträge', 'traum' => 'Träume aus deinem Traumjournal' );
	$n = array(); $daten = array();
	foreach ( mxal_eintraege( $uid ) as $e ) {
		$n[ $e['art'] ] = ( $n[ $e['art'] ] ?? 0 ) + 1;
		$daten[] = array( 'k' => $e['key'], 'a' => $e['art'], 'd' => wp_date( 'j.n.Y', strtotime( $e['tag'] . ' 12:00:00' ) ), 't' => mxal_kurz( $e['titel'], 80 ), 'v' => mxal_kurz_zeilen( trim( wp_strip_all_tags( (string) $e['text'] ) ), 700 ) );
	}
	$st = 'width:100%;box-sizing:border-box;padding:12px 14px;font-size:1rem;border-radius:12px;border:1px solid #cdbfff;background:#fff;color:#14112b';
	$h = '<div class="mxk-card"><h3>💬 Über einen Eintrag mit ' . $nm . ' sprechen</h3><p class="mxk-small" style="margin:0">Wähle, was du besprechen möchtest. ' . $nm . ' bekommt genau diesen Eintrag mit allen Feldern und beginnt dort. Der Text geht für die Antwort an die KI.</p></div>';
	$h .= '<div class="mxk-card" id="mxal-w"><p style="margin:0 0 6px"><b>1. Was möchtest du besprechen?</b></p><select id="mxal-art" style="' . $st . '"><option value="">Alle Einträge durchsuchen …</option>';
	foreach ( $A as $k => $a ) { $c = (int) ( $n[ $k ] ?? 0 ); $h .= '<option value="' . esc_attr( $k ) . '"' . ( $c ? '' : ' disabled' ) . '>' . esc_html( $a[0] . ' ' . $a[1] . ' (' . $c . ') · ' . ( $hint[ $k ] ?? '' ) ) . '</option>'; }
	$h .= '</select>'
		. '<p style="margin:14px 0 6px"><b>2. Welcher Eintrag?</b></p><input type="search" id="mxal-q" placeholder="🔍 Stichwort suchen …" autocomplete="off" maxlength="80" style="' . $st . ';margin:0 0 8px"><select id="mxal-e" style="' . $st . '"></select>'
		. '<div id="mxal-v" style="display:none;margin:14px 0 0;padding:12px 14px;border-radius:12px;background:#f6f3ff;border:1px solid #e0d9fa"><small id="mxal-vk" style="display:block;font-weight:700;margin:0 0 4px"></small><div id="mxal-vt" style="white-space:pre-wrap;line-height:1.5;max-height:200px;overflow:auto"></div></div>'
		. '<div style="margin:14px 0 0">' . str_replace( 'name="w"', 'name="w" id="mxal-key"', mxtf_form( 'mxal_start', array( 'w' => '' ), 'Darüber sprechen', 'mxk-btn' ) ) . '</div></div>';
	$h .= '<script>(function(){var D=' . wp_json_encode( $daten, JSON_HEX_TAG | JSON_HEX_AMP ) . ',A=' . wp_json_encode( $A, JSON_HEX_TAG | JSON_HEX_AMP ) . ',art=document.getElementById("mxal-art"),q=document.getElementById("mxal-q"),e=document.getElementById("mxal-e"),v=document.getElementById("mxal-v"),vk=document.getElementById("mxal-vk"),vt=document.getElementById("mxal-vt"),kf=document.getElementById("mxal-key"),bt=kf?kf.form.querySelector("button"):null;if(!art||!e)return;'
		. 'function pick(){var d=null;for(var i=0;i<D.length;i++){if(D[i].k===e.value){d=D[i];break}}if(!d){v.style.display="none";if(kf)kf.value="";if(bt)bt.disabled=true;return}vk.textContent=A[d.a][0]+" "+A[d.a][1]+" · "+d.d;vt.textContent=d.v;v.style.display="";kf.value=d.k;bt.disabled=false}'
		. 'function fill(){var t=q.value.trim().toLowerCase(),a=art.value,r=[];D.forEach(function(d){if(a&&d.a!==a)return;if(t&&(d.t+" "+d.v).toLowerCase().indexOf(t)<0)return;r.push(d)});e.innerHTML="";var o=document.createElement("option");o.value="";o.textContent=r.length?"Eintrag auswählen … ("+r.length+")":"Nichts gefunden";e.appendChild(o);r.slice(0,100).forEach(function(d){var p=document.createElement("option");p.value=d.k;p.textContent=d.d+" · "+(a?"":A[d.a][0]+" ")+d.t;e.appendChild(p)});if(r.length>100){var m=document.createElement("option");m.disabled=true;m.textContent="… weitere: bitte mit der Suche eingrenzen";e.appendChild(m)}e.value="";pick()}'
		. 'art.addEventListener("change",fill);q.addEventListener("input",fill);e.addEventListener("change",pick);fill();})();</script>';
	if ( function_exists( 'mxtf_gespraeche_html' ) ) { $h .= '<details class="mxtf-b"><summary>🗂 Frühere Gespräche</summary><div style="padding:0 12px 12px">' . preg_replace( '/^<div class="mxk-card"><h3>Meine Gespräche<\/h3>.*?<\/div>/s', '', mxtf_gespraeche_html(), 1 ) . '</div></details>'; }
	return $h;
}
add_action( 'admin_post_mxal_start', function () {
	mxtf_post_ok(); $uid = get_current_user_id(); $key = sanitize_text_field( wp_unslash( $_POST['w'] ?? '' ) );
	$e = mxal_finden( $uid, $key ); if ( ! $e ) { mxtf_back( array( 'v' => 'thema' ) ); }
	$c = mxtf_chat_lesen(); if ( $c ) { mxtf_gespr_speichern( $c ); }
	delete_user_meta( $uid, 'mxtf_chat' ); delete_user_meta( $uid, 'mxtf_chat_id' ); delete_user_meta( $uid, 'mxtf_chat_mem' );
	update_user_meta( $uid, 'mxal_thema', array( 'key' => $key, 'art' => $e['art'], 'tag' => $e['tag'], 'text' => mxal_kurz_zeilen( $e['text'], 2500 ), 'ts' => time() ) );
	mxtf_back( array( 'v' => 'thema' ) );
} );
function mxal_kurz_zeilen( $t, $n ) { $t = trim( (string) $t ); return function_exists( 'mb_substr' ) ? mb_substr( $t, 0, $n ) : substr( $t, 0, $n ); }
function mxal_thema() { $t = get_user_meta( get_current_user_id(), 'mxal_thema', true ); return is_array( $t ) && ! empty( $t['text'] ) ? $t : null; }
// Zusatz für Almas Anweisung
function mxal_prompt() {
	$t = mxal_thema(); if ( ! $t ) { return ''; } $A = mxal_arten();
	if ( 'zukunft' === $t['art'] && function_exists( 'mxen_prompt' ) ) { return mxen_prompt( $t ); }
	return "\n\nTHEMA DIESES GESPRÄCHS: {{NAME}} hat für dieses Gespräch bewusst einen Eintrag gewählt (" . ( $A[ $t['art'] ][1] ?? 'Eintrag' ) . ' vom ' . wp_date( 'j.n.Y', strtotime( $t['tag'] . ' 12:00:00' ) ) . "). Der Eintrag mit allen Feldern:\n" . $t['text'] . "\n\nBeginne bei diesem Eintrag und bleibe bei diesem Thema, solange {{NAME}} nicht selbst wechselt. Nimm nichts hinzu, was nicht im Eintrag oder in deinem Gedächtnis steht. Stelle weiterhin nur EINE Frage auf einmal.";
}
// Erste Sprechblase, wenn ein Thema gewählt wurde
function mxal_opener() {
	$t = mxal_thema(); if ( ! $t ) { return ''; } $A = mxal_arten();
	if ( 'zukunft' === $t['art'] && function_exists( 'mxen_opener' ) ) { return mxen_opener( $t ); }
	$n = function_exists( 'mxzt_name' ) ? mxzt_name() : '';
	return ( '' !== $n ? 'Hallo ' . $n . '.' : 'Hallo.' ) . ' Du hast ' . ( 'glaub' === $t['art'] ? 'diesen Glaubenssatz' : ( 'trigger' === $t['art'] ? 'diesen Trigger' : 'diesen Eintrag' ) ) . ' mitgebracht (' . ( $A[ $t['art'] ][1] ?? '' ) . ', ' . wp_date( 'j. F', strtotime( $t['tag'] . ' 12:00:00' ) ) . '):' . "\n\n„" . mxal_kurz( $t['text'], 400 ) . "“\n\nWas daran beschäftigt dich gerade am meisten?";
}
