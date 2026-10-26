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
	$uid = get_current_user_id(); $A = mxal_arten(); $filter = isset( $_GET['art'] ) ? sanitize_key( wp_unslash( $_GET['art'] ) ) : '';
	$h = '<div class="mxk-card"><h3>💬 Mit ' . esc_html( mxtf_name() ) . ' über ein Thema sprechen</h3><p>Such dir einen Eintrag aus. ' . esc_html( mxtf_name() ) . ' bekommt genau diesen Eintrag mit allen Feldern und beginnt dort. Der Text geht für die Antwort an die KI.</p>';
	$h .= '<p class="mxk-small" style="margin:0">So geht es: 1. Tippe auf eine Kachel, zum Beispiel Trigger. 2. Such den Eintrag. 3. Tippe auf „Darüber sprechen“.</p></div>';
	$grp = array();
	foreach ( mxal_eintraege( $uid ) as $e ) {
		$grp[ $e['art'] ][] = array( 'tag' => $e['tag'], 'html' => '<div class="mxbo-not" style="padding:10px 0;border-top:1px solid #e6e0fa"><small><b>' . esc_html( $A[ $e['art'] ][0] . ' ' . $A[ $e['art'] ][1] . ' · ' . wp_date( 'j. F', strtotime( $e['tag'] . ' 12:00:00' ) ) ) . '</b></small><p style="margin:4px 0 8px">' . esc_html( $e['titel'] ) . '</p>' . mxtf_form( 'mxal_start', array( 'w' => $e['key'] ), 'Darüber sprechen', 'mxk-btn' ) . '</div>' );
	}
	foreach ( $A as $k => $a ) {
		$n = count( $grp[ $k ] ?? array() );
		$h .= '<details class="mxtf-b"><summary>' . $a[0] . ' ' . esc_html( $a[1] . ( 'trigger' === $k ? '' : '' ) ) . ' <small>(' . $n . ')</small></summary><div style="padding:0 12px 12px">'
			. ( $n ? mxco_gruppiert( $grp[ $k ] ) : '<p class="mxk-small">Hier gibt es noch nichts. Trage zuerst etwas ein.</p>' ) . '</div></details>';
	}
	if ( function_exists( 'mxtf_gespraeche_html' ) ) { $h .= '<details class="mxtf-b"><summary>🗂 Frühere Gespräche</summary><div style="padding:0 12px 12px">' . preg_replace( '/^<div class="mxk-card"><h3>Meine Gespräche<\/h3>.*?<\/div>/s', '', mxtf_gespraeche_html(), 1 ) . '</div></details>'; }
	return $h;
}
add_action( 'admin_post_mxal_start', function () {
	mxtf_post_ok(); $uid = get_current_user_id(); $key = sanitize_text_field( wp_unslash( $_POST['w'] ?? '' ) );
	$e = mxal_finden( $uid, $key ); if ( ! $e ) { mxtf_back( array( 'v' => 'thema' ) ); }
	$c = mxtf_chat_lesen(); if ( $c ) { mxtf_gespr_speichern( $c ); }
	delete_user_meta( $uid, 'mxtf_chat' ); delete_user_meta( $uid, 'mxtf_chat_id' ); delete_user_meta( $uid, 'mxtf_chat_mem' );
	update_user_meta( $uid, 'mxal_thema', array( 'key' => $key, 'art' => $e['art'], 'tag' => $e['tag'], 'text' => mxal_kurz_zeilen( $e['text'], 2500 ), 'ts' => time() ) );
	mxtf_back( array( 'v' => 'begleiter' ) );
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
