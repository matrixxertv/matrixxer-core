<?php
/**
 * Alma: Thema wählen und darüber sprechen
 * Die Person wählt einen Trigger, Glaubenssatz, Logbuch-Tag, Tagebucheintrag oder Traum.
 * Alma bekommt genau diesen Eintrag mit allen Feldern und beginnt dort.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function mxal_kurz( $t, $n ) { $t = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( (string) $t ) ) ); return function_exists( 'mb_substr' ) ? mb_substr( $t, 0, $n ) : substr( $t, 0, $n ); }
function mxal_arten() { return array( 'trigger' => array( '⚡', 'Trigger' ), 'glaub' => array( '💭', 'Glaubenssatz' ), 'logbuch' => array( '🔒', 'Logbuch' ), 'tagebuch' => array( '📓', 'Tagebuch & 52 Wochen' ), 'traum' => array( '🌙', 'Traum' ), 'gespraech' => array( '🤝', 'Gespräch mit einem Aspekt' ), 'aspekt' => array( '🔄', 'Aspektwechsel & Reality Switch' ), 'widerstand' => array( '🧱', 'Widerstand' ), 'notiz' => array( '📝', 'Aspekt-Notiz' ), 'schnell' => array( '⚡', 'Schnelleintrag' ), 'deutung' => array( '🔮', 'Traumdeutung' ), 'zeichen' => array( '✨', 'Traumzeichen & Vorsatz' ) ); }
// Datum eines Eintrags (leer, wenn es keins gibt)
function mxal_datum( $tag, $fmt = 'j.n.Y' ) { return preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $tag ) ? wp_date( $fmt, strtotime( $tag . ' 12:00:00' ) ) : 'ohne Datum'; }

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
		foreach ( (array) $wpdb->get_results( $wpdb->prepare( 'SELECT id, tag, woche, text FROM ' . mxco_t( 'eintrag' ) . ' WHERE user_id=%d ORDER BY tag DESC LIMIT 200', $uid ), ARRAY_A ) as $r ) {
			$o[] = array( 'art' => 'tagebuch', 'tag' => (string) $r['tag'], 'key' => 'tagebuch|' . (int) $r['id'], 'titel' => mxal_kurz( $r['text'], 90 ), 'text' => ( ! empty( $r['woche'] ) ? '52 Wochen, Woche ' . (int) $r['woche'] . ":\n" : '' ) . (string) $r['text'] );
		}
	}
	// Träume
	if ( function_exists( 'mxtr_t' ) ) {
		$arten = function_exists( 'mxtr_arten' ) ? mxtr_arten() : array();
		foreach ( (array) $wpdb->get_results( $wpdb->prepare( 'SELECT id, tag, art, text FROM ' . mxtr_t( 'eintrag' ) . ' WHERE user_id=%d ORDER BY tag DESC LIMIT 200', $uid ), ARRAY_A ) as $r ) {
			$o[] = array( 'art' => 'traum', 'tag' => (string) $r['tag'], 'key' => 'traum|' . (int) $r['id'], 'titel' => mxal_kurz( $r['text'], 90 ), 'text' => ( $arten[ $r['art'] ] ?? 'Traum' ) . ":\n" . $r['text'] );
		}
	}
	// Seit 1.664.0: weitere Arten aus Beobachter, Schnelleintrag und Nachtlabor
	$ts_tag = function ( $ts ) { return wp_date( 'Y-m-d', (int) $ts ?: time() ); };
	if ( function_exists( 'mxbo_liste_von' ) ) {
		foreach ( mxbo_liste_von( $uid, 'mxbo_v' ) as $v ) {
			if ( ! is_array( $v ) ) { continue; } $id = (string) ( $v['id'] ?? ( $v['ts'] ?? '' ) ); if ( '' === $id ) { continue; }
			$f = array( 'w' => 'Gespräch mit dem Aspekt', 'was' => 'Was er blockiert', 'wann' => 'Wann er auftaucht', 'gef' => 'Gefühl dabei', 'a1' => 'Was willst du für mich erreichen?', 'a2' => 'Wovor hast du Angst?', 'a3' => 'Was brauchst du von mir?', 'ang' => 'Meine Vereinbarung mit ihm' ); $z = array();
			foreach ( $f as $k => $l ) { if ( '' !== trim( (string) ( $v[ $k ] ?? '' ) ) ) { $z[] = $l . ': ' . trim( (string) $v[ $k ] ); } }
			if ( $z ) { $o[] = array( 'art' => 'gespraech', 'tag' => $ts_tag( $v['ts'] ?? 0 ), 'key' => 'gespraech|' . $id, 'titel' => mxal_kurz( ( $v['w'] ?? '' ) . ( ! empty( $v['a1'] ) ? ': ' . $v['a1'] : '' ), 90 ), 'text' => implode( "\n", $z ) ); }
		}
		foreach ( mxbo_liste_von( $uid, 'mxbo_n' ) as $n ) {
			if ( ! is_array( $n ) || '' === trim( (string) ( $n['t'] ?? '' ) ) ) { continue; } $id = (string) ( $n['id'] ?? ( $n['ts'] ?? '' ) );
			$o[] = array( 'art' => 'notiz', 'tag' => $ts_tag( $n['ts'] ?? 0 ), 'key' => 'notiz|' . $id, 'titel' => mxal_kurz( $n['t'], 90 ), 'text' => ( 's' === ( $n['g'] ?? '' ) ? 'Notiz zum Reality Switch' : 'Notiz zu einem Aspekt' ) . ":\n" . trim( (string) $n['t'] ) );
		}
	}
	if ( function_exists( 'mxbo_alle' ) ) {
		$ba = function_exists( 'mxbo_arten' ) ? mxbo_arten() : array();
		foreach ( (array) mxbo_alle( $uid ) as $x ) {
			if ( ! is_array( $x ) ) { continue; } $k = (string) ( $x['k'] ?? '' ); $id = (string) ( $x['id'] ?? ( $x['ts'] ?? '' ) ); if ( '' === $id || ! in_array( $k, array( 'a', 's', 't' ), true ) ) { continue; }
			$typ = $ba[ $k ][1] ?? 'Eintrag'; $z = array( $typ . ( 'ausgeloest' === ( $x['art'] ?? '' ) ? ' (ausgelöst)' : '' ) );
			if ( '' !== trim( (string) ( $x['w'] ?? '' ) ) ) { $z[] = ( 'a' === $k ? 'Aspekt: ' : 'Was war: ' ) . trim( (string) $x['w'] ); }
			if ( '' !== trim( (string) ( $x['t'] ?? '' ) ) ) { $z[] = 'Beschreibung: ' . trim( (string) $x['t'] ); }
			if ( '' !== trim( (string) ( $x['o'] ?? '' ) ) ) { $z[] = 'Ort: ' . trim( (string) $x['o'] ); }
			if ( count( $z ) > 1 ) { $o[] = array( 'art' => 'aspekt', 'tag' => $ts_tag( $x['ts'] ?? 0 ), 'key' => 'aspekt|' . $id, 'titel' => mxal_kurz( $typ . ': ' . ( $x['w'] ?? '' ) . ' ' . ( $x['t'] ?? '' ), 90 ), 'text' => implode( "\n", $z ) ); }
		}
	}
	if ( function_exists( 'mxbn_ws_liste' ) ) {
		$ge = function_exists( 'mxbn_ws_gegen' ) ? mxbn_ws_gegen() : array(); $fo = function_exists( 'mxbn_ws_formen' ) ? mxbn_ws_formen() : array(); $st = function_exists( 'mxbn_ws_stand' ) ? mxbn_ws_stand() : array();
		foreach ( mxbn_ws_liste( $uid ) as $x ) {
			$id = (string) ( $x['id'] ?? ( $x['ts'] ?? '' ) ); if ( '' === $id ) { continue; } $z = array();
			if ( ! empty( $x['g'] ) ) { $z[] = 'Wogegen sich etwas wehrt: ' . ( $ge[ $x['g'] ] ?? $x['g'] ) . ( ! empty( $x['gf'] ) ? ' (' . $x['gf'] . ')' : '' ); }
			if ( '' !== trim( (string) ( $x['tx'] ?? '' ) ) ) { $z[] = 'Worum es geht: ' . trim( (string) $x['tx'] ); }
			if ( ! empty( $x['aw'] ) ) { $z[] = 'Wie ich ausweiche: ' . ( is_array( $fo[ $x['aw'] ] ?? null ) ? $fo[ $x['aw'] ][0] : (string) $x['aw'] ); }
			if ( ! empty( $x['as'] ) ) { $z[] = 'Aspekt: ' . $x['as']; }
			if ( '' !== trim( (string) ( $x['an'] ?? '' ) ) ) { $z[] = 'Meine Anmerkung: ' . trim( (string) $x['an'] ); }
			if ( ! empty( $x['st'] ) && isset( $st[ $x['st'] ] ) ) { $z[] = 'Stand: ' . $st[ $x['st'] ]; }
			if ( $z ) { $o[] = array( 'art' => 'widerstand', 'tag' => $ts_tag( $x['ts'] ?? 0 ), 'key' => 'widerstand|' . $id, 'titel' => mxal_kurz( ( $x['tx'] ?? '' ) ?: ( $ge[ $x['g'] ?? '' ] ?? 'Widerstand' ), 90 ), 'text' => "Widerstand:\n" . implode( "\n", $z ) ); }
		}
	}
	if ( function_exists( 'mxqe_eigene' ) ) {
		$qa = array( 'erk' => 'Erkenntnis', 'wahr' => 'Wahrnehmung', 'syn' => 'Synchronizität', 'erf' => 'Erfolg', 'notiz' => 'Notiz' );
		foreach ( mxqe_eigene( $uid ) as $x ) {
			if ( '' === trim( (string) ( $x['tx'] ?? '' ) ) ) { continue; } $id = (string) ( $x['id'] ?? ( $x['ts'] ?? '' ) );
			$o[] = array( 'art' => 'schnell', 'tag' => $ts_tag( $x['ts'] ?? 0 ), 'key' => 'schnell|' . $id, 'titel' => mxal_kurz( ( $qa[ $x['k'] ?? '' ] ?? 'Notiz' ) . ': ' . $x['tx'], 90 ), 'text' => ( $qa[ $x['k'] ?? '' ] ?? 'Notiz' ) . ":\n" . trim( (string) $x['tx'] ) );
		}
	}
	foreach ( (array) get_user_meta( $uid, 'mxtd_analysen', true ) as $x ) {
		if ( ! is_array( $x ) || '' === trim( (string) ( $x['text'] ?? '' ) ) ) { continue; } $t = is_string( $x['ts'] ?? null ) ? (int) strtotime( $x['ts'] ) : (int) ( $x['ts'] ?? 0 );
		$o[] = array( 'art' => 'deutung', 'tag' => $ts_tag( $t ), 'key' => 'deutung|' . (string) ( $x['id'] ?? $t ), 'titel' => mxal_kurz( $x['titel'] ?? 'Traumdeutung', 90 ), 'text' => 'Traumdeutung' . ( ! empty( $x['frage'] ) ? "\nMeine Frage: " . $x['frage'] : '' ) . "\nDeutung:\n" . trim( (string) $x['text'] ) );
	}
	if ( function_exists( 'mxtr_zeichen_liste' ) ) {
		foreach ( mxtr_zeichen_liste( $uid ) as $i => $x ) { $o[] = array( 'art' => 'zeichen', 'tag' => '', 'key' => 'zeichen|z' . md5( (string) $x['n'] ), 'titel' => mxal_kurz( 'Traumzeichen: ' . $x['n'], 90 ), 'text' => 'Traumzeichen: ' . $x['n'] . ( '' !== trim( (string) ( $x['b'] ?? '' ) ) ? "\nMeine Notiz: " . trim( (string) $x['b'] ) : '' ) ); }
	}
	if ( function_exists( 'mxtr_t' ) ) {
		foreach ( (array) $wpdb->get_results( $wpdb->prepare( 'SELECT id, tag, text FROM ' . mxtr_t( 'vorsatz' ) . ' WHERE user_id=%d ORDER BY tag DESC LIMIT 200', $uid ), ARRAY_A ) as $r ) {
			if ( '' === trim( (string) $r['text'] ) ) { continue; } $o[] = array( 'art' => 'zeichen', 'tag' => (string) $r['tag'], 'key' => 'zeichen|v' . (int) $r['id'], 'titel' => mxal_kurz( 'Vorsatz: ' . $r['text'], 90 ), 'text' => "Vorsatz für die Nacht:\n" . trim( (string) $r['text'] ) );
		}
	}
	usort( $o, function ( $a, $b ) { return strcmp( $b['tag'], $a['tag'] ); } );
	return $o;
}
function mxal_finden( $uid, $key ) { foreach ( mxal_eintraege( $uid ) as $e ) { if ( $e['key'] === $key ) { return $e; } } return null; }

function mxal_html() {
	// Seit 1.663.0: kompakte Auswahl statt langer Listen: 1. Art wählen, 2. Eintrag wählen (mit Suche), 3. Vorschau und "Darüber sprechen"
	$uid = get_current_user_id(); $A = mxal_arten(); $nm = esc_html( mxtf_name() );
	$hint = array( 'trigger' => 'Situationen, die dich getriggert haben', 'glaub' => 'Alte und neue Sätze über dich', 'logbuch' => 'Dein privates Tageslogbuch', 'tagebuch' => 'Deine Texte im Tagebuch und in den 52 Wochen', 'traum' => 'Träume aus deinem Traumjournal', 'gespraech' => 'Dein Gespräch mit einem Aspekt in dir', 'aspekt' => 'Wenn du die Rolle gewechselt hast oder die Wirklichkeit anders war', 'widerstand' => 'Wogegen sich etwas in dir wehrt und wie du ausweichst', 'notiz' => 'Eigene Beobachtungen zu Aspekten und Switches', 'schnell' => 'Erkenntnis, Wahrnehmung, Synchronizität, Erfolg, Notiz', 'deutung' => 'Deine gespeicherten Analysen im Nachtlabor', 'zeichen' => 'Deine Traumzeichen und Vorsätze für die Nacht' );
	$n = array(); $daten = array();
	foreach ( mxal_eintraege( $uid ) as $e ) {
		$n[ $e['art'] ] = ( $n[ $e['art'] ] ?? 0 ) + 1;
		$daten[] = array( 'k' => $e['key'], 'a' => $e['art'], 'd' => mxal_datum( $e['tag'] ), 't' => mxal_kurz( $e['titel'], 80 ), 'v' => mxal_kurz_zeilen( trim( wp_strip_all_tags( (string) $e['text'] ) ), 700 ) );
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
	// Seit 1.669.0: eigenes Thema anlegen (früher eigener Menüpunkt "Eigene Themen")
	if ( function_exists( 'mxtf_eigene' ) ) {
		$e = mxtf_eigene();
		$h .= '<details class="mxk-card mxtf-b" id="mxal-neu"><summary><b>✍️ Etwas anderes besprechen? Neues Thema anlegen</b></summary><p class="mxk-small">Gib deinem Thema einen Namen, zum Beispiel „Mein Umgang mit Ärger“ oder „Angst vor Ablehnung“. ' . $nm . ' arbeitet dann mit dir daran, und alles dazu sammelt sich unter diesem Namen.</p>';
		foreach ( $e as $slug => $name ) { $z = function_exists( 'mxtf_zahl' ) ? mxtf_zahl( $slug ) : 0; $h .= '<a class="mxtf-t" href="' . esc_url( mxtf_url( array( 't' => $slug ) ) ) . '"><span>' . esc_html( $name ) . '</span>' . ( $z ? '<em>' . (int) $z . '</em>' : '' ) . '</a>'; }
		$h .= '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="margin-top:10px"><input type="hidden" name="action" value="mxtf_eigen">' . wp_nonce_field( 'mxtf', '_wpnonce', true, false ) . '<input type="text" name="name" maxlength="80" placeholder="Neues Thema, zum Beispiel: Mein Umgang mit Ärger" style="' . $st . ';margin-bottom:8px"><button class="mxk-btn">Thema anlegen</button></form></details>';
	}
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
	return "\n\nTHEMA DIESES GESPRÄCHS: {{NAME}} hat für dieses Gespräch bewusst einen Eintrag gewählt (" . ( $A[ $t['art'] ][1] ?? 'Eintrag' ) . ( preg_match( '/^\d{4}/', (string) $t['tag'] ) ? ' vom ' . mxal_datum( $t['tag'] ) : '' ) . "). Der Eintrag mit allen Feldern:\n" . $t['text'] . "\n\nBeginne bei diesem Eintrag und bleibe bei diesem Thema, solange {{NAME}} nicht selbst wechselt. Nimm nichts hinzu, was nicht im Eintrag oder in deinem Gedächtnis steht. Stelle weiterhin nur EINE Frage auf einmal.";
}
// Erste Sprechblase, wenn ein Thema gewählt wurde
function mxal_opener() {
	$t = mxal_thema(); if ( ! $t ) { return ''; } $A = mxal_arten();
	if ( 'zukunft' === $t['art'] && function_exists( 'mxen_opener' ) ) { return mxen_opener( $t ); }
	$n = function_exists( 'mxzt_name' ) ? mxzt_name() : '';
	return ( '' !== $n ? 'Hallo ' . $n . '.' : 'Hallo.' ) . ' Du hast ' . ( 'glaub' === $t['art'] ? 'diesen Glaubenssatz' : ( 'trigger' === $t['art'] ? 'diesen Trigger' : 'diesen Eintrag' ) ) . ' mitgebracht (' . ( $A[ $t['art'] ][1] ?? '' ) . ( preg_match( '/^\d{4}/', (string) $t['tag'] ) ? ', ' . mxal_datum( $t['tag'], 'j. F' ) : '' ) . '):' . "\n\n„" . mxal_kurz( $t['text'], 400 ) . "“\n\nWas daran beschäftigt dich gerade am meisten?";
}
