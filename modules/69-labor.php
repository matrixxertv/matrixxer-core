<?php
/**
 * Matrixxer Core: Praxis-Labor (Praefix mxlb_).
 * Wach / Nacht / Feld oben auf Community-Start und App. Kacheln bleiben darunter.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
if ( ! function_exists( 'mxco_url' ) ) { return; }

function mxlb_chips() {
	return array( 'vibration' => 'Vibration', 'klang' => 'Klang', 'schweben' => 'Schweben', 'licht' => 'Licht', 'waerme' => 'Wärme', 'bilder' => 'Bilder', 'druck' => 'Druck' );
}
function mxlb_woche( $uid ) {
	$s = function_exists( 'mxco_stand' ) ? mxco_stand( $uid ) : array();
	return $s ? count( $s ) : 0;
}
function mxlb_profil( $w ) {
	$w = (int) $w;
	$p = array( 'fl' => 'wach', 'z' => 'bewusst', 'v' => 'erinnern', 'titel' => 'Heute wach bleiben', 'satz' => 'Hol dich aus dem Autopilot. Ein Moment reicht.', 'nacht' => 'Abends eine Intention, morgens der Traum.', 'austritt' => false, 'dunkel' => false, 'glitch' => true );
	if ( $w >= 6 && $w <= 11 ) { $p = array( 'fl' => 'wach', 'z' => 'reality', 'v' => 'klar', 'titel' => 'Heute: wirklich prüfen', 'satz' => 'Kein Abhaken. Frag ernsthaft: Träume ich?', 'nacht' => 'Intention auf Klartraum. Hypnagoge Bilder kurz festhalten.', 'austritt' => false, 'dunkel' => false, 'glitch' => true ); }
	elseif ( $w >= 12 && $w <= 17 ) { $p = array( 'fl' => 'wach', 'z' => 'bewusst', 'v' => 'erinnern', 'titel' => 'Muster im Alltag', 'satz' => 'Wenn das Ego laut wird: benennen, nicht mitgehen.', 'nacht' => 'Intention: ich erinnere mich.', 'austritt' => false, 'dunkel' => false, 'glitch' => true ); }
	elseif ( $w >= 18 && $w <= 23 ) { $p = array( 'fl' => 'wach', 'z' => 'bewusst', 'v' => 'erinnern', 'titel' => 'Kleine Schritte, nicht die Wand', 'satz' => 'Ein Nein, fünf Minuten, ein mutiger Schritt.', 'nacht' => 'Intention: ich erinnere mich.', 'austritt' => false, 'dunkel' => false, 'glitch' => false ); }
	elseif ( $w >= 24 && $w <= 29 ) { $p = array( 'fl' => 'wach', 'z' => 'atem', 'v' => 'einschlafen', 'titel' => 'Sicherheit im Körper', 'satz' => 'Länger ausatmen. Füße auf dem Boden. Dann weiter.', 'nacht' => 'Ruhig einschlafen. Du kannst jederzeit zurück.', 'austritt' => false, 'dunkel' => false, 'glitch' => false ); }
	elseif ( $w >= 30 && $w <= 35 ) { $p = array( 'fl' => 'nacht', 'z' => 'austritte', 'v' => 'astral', 'titel' => 'Wach bleiben, Körper schwer', 'satz' => 'Nicht erzwingen. Beobachten. Du kommst zurück, sobald du dich bewegst.', 'nacht' => 'Hypnagog, Vibration, Versuch. Morgens: was war es?', 'austritt' => true, 'dunkel' => true, 'glitch' => false ); }
	elseif ( $w >= 36 && $w <= 41 ) { $p = array( 'fl' => 'nacht', 'z' => 'meditation', 'v' => 'zirbel', 'titel' => 'Nach innen, weniger Licht', 'satz' => 'Stirn, innere Bilder, Klang oder Stille. Bildschirm runter vor dem Schlafen.', 'nacht' => 'Dunkelheit ist die Technik. Intention auf innere Wahrnehmung.', 'austritt' => false, 'dunkel' => true, 'glitch' => false ); }
	elseif ( $w >= 42 && $w <= 47 ) { $p = array( 'fl' => 'wach', 'z' => 'bewusst', 'v' => 'erinnern', 'titel' => 'Die Matrix im Alltag', 'satz' => 'Was tust du, weil „man das so macht“? Einmal merken reicht.', 'nacht' => 'Intention: ich erkenne das Programm.', 'austritt' => false, 'dunkel' => false, 'glitch' => true ); }
	elseif ( $w >= 48 ) { $p = array( 'fl' => 'wach', 'z' => 'meditation', 'v' => 'einschlafen', 'titel' => 'Was gibt Kraft, was nimmt sie', 'satz' => 'Spüren, nicht bewerten. Dann bewusst dosieren.', 'nacht' => 'Intention und nachspüren.', 'austritt' => false, 'dunkel' => false, 'glitch' => false ); }
	elseif ( $w >= 1 ) { $p['z'] = 'bewusst'; }
	return $p;
}
function mxlb_slot() {
	$h = (int) current_time( 'G' );
	if ( $h < 5 || $h >= 17 ) { return 'nacht'; }
	return 'wach';
}
function mxlb_dunkel_an() {
	$h = (int) current_time( 'G' );
	return ( $h >= 21 || $h < 5 );
}
function mxlb_daten( $uid ) {
	$d = get_user_meta( $uid, 'mxlb_d', true );
	return is_array( $d ) ? $d : array();
}
function mxlb_speichern( $uid, $d ) {
	krsort( $d ); update_user_meta( $uid, 'mxlb_d', array_slice( $d, 0, 60, true ) );
}
function mxlb_heute( $uid ) {
	$d = mxlb_daten( $uid ); $t = current_time( 'Y-m-d' );
	return isset( $d[ $t ] ) && is_array( $d[ $t ] ) ? $d[ $t ] : array( 'hypno' => array() );
}
function mxlb_ping( $uid ) {
	$tag = current_time( 'Y-m-d' ); $h = (int) current_time( 'G' );
	if ( $h < 17 && $h >= 5 ) { return; }
	if ( get_user_meta( $uid, 'mxlb_ping', true ) === $tag ) { return; }
	update_user_meta( $uid, 'mxlb_ping', $tag );
	$key = 'mxlb_live_' . $tag; $a = get_transient( $key ); if ( ! is_array( $a ) ) { $a = array(); }
	$a[ $uid ] = 1; $a = array_slice( $a, -800, null, true );
	set_transient( $key, $a, DAY_IN_SECONDS );
}
function mxlb_live() {
	$a = get_transient( 'mxlb_live_' . current_time( 'Y-m-d' ) );
	return is_array( $a ) ? count( $a ) : 0;
}
function mxlb_feld() {
	$key = 'mxlb_feld_' . gmdate( 'oW', strtotime( current_time( 'Y-m-d' ) ) ); $c = get_transient( $key );
	if ( is_array( $c ) ) { return $c; }
	$c = array( 'arten' => array(), 'chips' => array(), 'n' => 0 );
	if ( ! function_exists( 'mxtr_t' ) ) { set_transient( $key, $c, 10 * MINUTE_IN_SECONDS ); return $c; }
	global $wpdb; $von = gmdate( 'Y-m-d', strtotime( current_time( 'Y-m-d' ) . ' -6 day' ) );
	$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT art, tags FROM ' . mxtr_t( 'eintrag' ) . ' WHERE tag>=%s AND art<>%s LIMIT 4000', $von, 'nichts' ) );
	$arten = array(); $chips = array();
	foreach ( (array) $rows as $r ) {
		$c['n']++; $arten[ $r->art ] = ( $arten[ $r->art ] ?? 0 ) + 1;
		foreach ( array_filter( explode( ',', (string) $r->tags ) ) as $t ) {
			$p = explode( ':', $t, 2 ); $k = $p[1] ?? $p[0]; if ( $k ) { $chips[ $k ] = ( $chips[ $k ] ?? 0 ) + 1; }
		}
	}
	arsort( $arten ); arsort( $chips );
	$c['arten'] = array_slice( $arten, 0, 6, true ); $c['chips'] = array_slice( $chips, 0, 8, true );
	set_transient( $key, $c, 10 * MINUTE_IN_SECONDS );
	return $c;
}
function mxlb_back() {
	$z = wp_get_raw_referer();
	if ( ! $z ) { $z = ( function_exists( 'mxa_ist_app' ) && mxa_ist_app() && function_exists( 'mxa_start_url' ) ) ? mxa_start_url() : mxco_url(); }
	$z = remove_query_arg( array( 'mxlb', 'meld' ), $z );
	wp_safe_redirect( add_query_arg( 'mxlb', '1', $z ) ); exit;
}
function mxlb_z_plus( $slug, $art = 'a' ) {
	if ( ! function_exists( 'mxz_c' ) || ! function_exists( 'mxz_t' ) ) { return; }
	$c = mxz_c( $slug ); if ( ! $c ) { return; }
	$uid = get_current_user_id(); $heute = current_time( 'Y-m-d' ); global $wpdb;
	$wpdb->insert( mxz_t(), array( 'user_id' => $uid, 'zaehler' => $slug, 'tag' => $heute, 'zeit' => current_time( 'mysql' ), 'art' => $art, 'wert' => 1 ) );
	delete_transient( 'mxz_g_' . $slug . '_' . $heute );
}
function mxlb_traum_teilen( $uid, $text ) {
	if ( ! function_exists( 'mxco_t' ) || ! function_exists( 'mxco_stand' ) ) { return false; }
	$s = mxco_stand( $uid ); if ( ! $s ) { return false; }
	$w = count( $s ); $satz = function_exists( 'mb_substr' ) ? mb_substr( trim( $text ), 0, 280 ) : substr( trim( $text ), 0, 280 );
	if ( '' === $satz ) { return false; }
	global $wpdb; $tag = current_time( 'Y-m-d' ); $t = mxco_t( 'eintrag' );
	$id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $t WHERE user_id=%d AND woche=%d AND tag=%s", $uid, $w, $tag ) );
	if ( $id ) {
		$alt = (string) $wpdb->get_var( $wpdb->prepare( "SELECT text FROM $t WHERE id=%d", $id ) );
		if ( '' !== trim( $alt ) ) { return false; }
		$wpdb->update( $t, array( 'text' => $satz, 'geteilt' => 1 ), array( 'id' => $id ) );
	} else {
		$wpdb->insert( $t, array( 'user_id' => $uid, 'woche' => $w, 'tag' => $tag, 'text' => $satz, 'geteilt' => 1, 'datum' => current_time( 'mysql' ) ) );
	}
	do_action( 'mxco_gespeichert', $uid );
	return true;
}

add_action( 'init', function () {
	if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || empty( $_POST['mxlb_fe'] ) || is_admin() ) { return; }
	if ( ! is_user_logged_in() ) { return; }
	if ( ! isset( $_POST['_mxlb'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_mxlb'] ) ), 'mxlb' ) ) { return; }
	$uid = get_current_user_id(); $a = sanitize_key( $_POST['mxlb_a'] ?? '' ); $heute = current_time( 'Y-m-d' );
	if ( ! function_exists( 'mxco_stand' ) || ! mxco_stand( $uid ) ) { mxlb_back(); }
	if ( 'hypno' === $a ) {
		$text = trim( sanitize_text_field( wp_unslash( $_POST['text'] ?? '' ) ) ); $text = function_exists( 'mb_substr' ) ? mb_substr( $text, 0, 200 ) : substr( $text, 0, 200 );
		$chips = array();
		foreach ( (array) ( $_POST['chip'] ?? array() ) as $k ) { $k = sanitize_key( $k ); if ( isset( mxlb_chips()[ $k ] ) ) { $chips[] = $k; } }
		if ( '' === $text && ! $chips ) { mxlb_back(); }
		$d = mxlb_daten( $uid ); $e = $d[ $heute ] ?? array( 'hypno' => array() );
		$hyp = isset( $e['hypno'] ) && is_array( $e['hypno'] ) ? $e['hypno'] : array();
		$hyp[] = array( 'zeit' => current_time( 'H:i' ), 'text' => $text, 'c' => $chips );
		$e['hypno'] = array_slice( $hyp, -12 ); $d[ $heute ] = $e; mxlb_speichern( $uid, $d );
		mxlb_ping( $uid );
		if ( in_array( 'vibration', $chips, true ) ) { $e['vib'] = 1; $d[ $heute ] = $e; mxlb_speichern( $uid, $d ); }
	} elseif ( 'glitch' === $a ) {
		mxlb_z_plus( 'reality', 'c' ); mxlb_z_plus( 'bewusst', 'a' );
	} elseif ( 'versuch' === $a ) {
		mxlb_z_plus( 'austritte', 'a' );
	} elseif ( 'geklappt' === $a ) {
		mxlb_z_plus( 'austritte', 'b' );
		$d = mxlb_daten( $uid ); $e = $d[ $heute ] ?? array(); $e['ok'] = 1; $d[ $heute ] = $e; mxlb_speichern( $uid, $d );
	} elseif ( 'vorsatz' === $a && function_exists( 'mxtr_t' ) && function_exists( 'mxtr_vtypen' ) ) {
		global $wpdb; $art = sanitize_key( $_POST['vart'] ?? '' ); if ( ! isset( mxtr_vtypen()[ $art ] ) ) { $art = 'erinnern'; }
		$text = trim( sanitize_text_field( wp_unslash( $_POST['vtext'] ?? '' ) ) ); $text = function_exists( 'mb_substr' ) ? mb_substr( $text, 0, 400 ) : substr( $text, 0, 400 );
		if ( '' === $text ) { $text = 'Ich bin sicher und kann jederzeit zurück.'; }
		$tag = function_exists( 'mxtr_vorsatz_abend' ) ? mxtr_vorsatz_abend() : $heute;
		$id = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . mxtr_t( 'vorsatz' ) . ' WHERE user_id=%d AND tag=%s', $uid, $tag ) );
		if ( $id ) { $wpdb->update( mxtr_t( 'vorsatz' ), array( 'art' => $art, 'text' => $text ), array( 'id' => $id ) ); }
		else { $wpdb->insert( mxtr_t( 'vorsatz' ), array( 'user_id' => $uid, 'tag' => $tag, 'art' => $art, 'text' => $text, 'datum' => current_time( 'mysql' ) ) ); }
		if ( function_exists( 'mxz_t' ) ) {
			$da = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . mxz_t() . " WHERE user_id=%d AND zaehler='einschlafen' AND tag=%s AND art='a' LIMIT 1", $uid, $tag ) );
			if ( ! $da ) { $wpdb->insert( mxz_t(), array( 'user_id' => $uid, 'zaehler' => 'einschlafen', 'tag' => $tag, 'zeit' => current_time( 'mysql' ), 'art' => 'a', 'wert' => 1 ) ); }
		}
		mxlb_ping( $uid );
	} elseif ( 'ueber' === $a && function_exists( 'mxtr_t' ) ) {
		$e = mxlb_heute( $uid ); $hyp = $e['hypno'] ?? array();
		if ( $hyp ) {
			$zeilen = array();
			foreach ( $hyp as $x ) {
				$lab = array(); foreach ( (array) ( $x['c'] ?? array() ) as $k ) { if ( isset( mxlb_chips()[ $k ] ) ) { $lab[] = mxlb_chips()[ $k ]; } }
				$zeilen[] = trim( ( $x['zeit'] ?? '' ) . ' ' . implode( ', ', $lab ) . ( ! empty( $x['text'] ) ? ': ' . $x['text'] : '' ) );
			}
			$block = "Hypnagog:\n" . implode( "\n", array_filter( $zeilen ) );
			global $wpdb; $row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . mxtr_t( 'eintrag' ) . ' WHERE user_id=%d AND tag=%s', $uid, $heute ) );
			if ( $row ) {
				$neu = '' !== trim( (string) $row->text ) ? $row->text . "\n\n" . $block : $block;
				$art = ( 'nichts' === $row->art ) ? 'hypno' : $row->art;
				$wpdb->update( mxtr_t( 'eintrag' ), array( 'text' => $neu, 'art' => $art ), array( 'id' => (int) $row->id ) );
			} else {
				$wpdb->insert( mxtr_t( 'eintrag' ), array( 'user_id' => $uid, 'tag' => $heute, 'art' => 'hypno', 'klarheit' => 0, 'stimmung' => 0, 'tags' => '', 'essenz' => '', 'text' => $block, 'eindruck' => '', 'datum' => current_time( 'mysql' ) ) );
			}
		}
	}
	mxlb_back();
}, 2 );

function mxlb_btn( $a, $label, $extra = array(), $cls = 'mxk-btn' ) {
	$h = '<form method="post" class="mxlb-f" action="' . esc_url( home_url( add_query_arg( null, null ) ) ) . '"><input type="hidden" name="mxlb_fe" value="1"><input type="hidden" name="mxlb_a" value="' . esc_attr( $a ) . '">' . wp_nonce_field( 'mxlb', '_mxlb', true, false );
	foreach ( $extra as $k => $v ) { $h .= '<input type="hidden" name="' . esc_attr( $k ) . '" value="' . esc_attr( $v ) . '">'; }
	return $h . '<button class="' . esc_attr( $cls ) . '">' . esc_html( $label ) . '</button></form>';
}
function mxlb_css() {
	static $d = false; if ( $d ) { return ''; } $d = true;
	return '<style>'
	. '.mxlb{margin:0 0 16px;padding:14px;border-radius:18px;border:2px solid #5b34d1;background:#f4f0ff;color:#14112b}'
	. '.mxlb h3{margin:0 0 6px;font-size:17px;color:#14112b}'
	. '.mxlb p{margin:0 0 10px}'
	. '.mxlb-nav{display:flex;gap:6px;margin:0 0 12px}'
	. '.mxlb-nav button{flex:1;padding:10px 6px;border-radius:12px;border:1px solid #cdbfff;background:#fff;color:#14112b;font-weight:700;font-size:13px;cursor:pointer}'
	. '.mxlb[data-p=wach] .mxlb-nav [data-p=wach],.mxlb[data-p=nacht] .mxlb-nav [data-p=nacht],.mxlb[data-p=feld] .mxlb-nav [data-p=feld]{background:#5b34d1;color:#fff;border-color:#5b34d1}'
	. '.mxlb-w{display:none}.mxlb[data-p=wach] .mxlb-w[data-p=wach],.mxlb[data-p=nacht] .mxlb-w[data-p=nacht],.mxlb[data-p=feld] .mxlb-w[data-p=feld]{display:block}'
	. '.mxlb-akt{display:flex;flex-wrap:wrap;gap:8px;margin:8px 0}'
	. '.mxlb-f{margin:0;display:inline}'
	. '.mxlb-chips{display:flex;flex-wrap:wrap;gap:6px;margin:0 0 8px}'
	. '.mxlb-chips label{display:inline-flex;align-items:center;gap:4px;padding:8px 10px;border-radius:99px;background:#fff;border:1px solid #cdbfff;font-size:13px}'
	. '.mxlb input[type=text],.mxlb textarea{width:100%;box-sizing:border-box;padding:10px 12px;border-radius:12px;border:1px solid #cdbfff;font-size:16px}'
	. '.mxlb-heat{display:flex;flex-wrap:wrap;gap:6px}.mxlb-heat span{padding:6px 10px;border-radius:99px;background:#e8e0ff;font-size:13px}'
	. '.mxlb-hin{margin:10px 0 0!important;font-size:12.5px;opacity:.75}'
	. '.mxlb-hyp{margin:0 0 6px;font-size:13.5px}'
	. '.mxa .mxlb,html.mxapp .mxa .mxlb{background:#120c2e;border-color:#7c4dff;color:#e6e1ff}'
	. '.mxa .mxlb h3,.mxa .mxlb p{color:#e6e1ff}'
	. '.mxa .mxlb-nav button{background:#1a1240;color:#e6e1ff;border-color:#5b34d1}'
	. '.mxa .mxlb[data-p=wach] .mxlb-nav [data-p=wach],.mxa .mxlb[data-p=nacht] .mxlb-nav [data-p=nacht],.mxa .mxlb[data-p=feld] .mxlb-nav [data-p=feld]{background:#7c4dff;color:#fff}'
	. '.mxa .mxlb-chips label{background:#1a1240;border-color:#5b34d1;color:#e6e1ff}'
	. '.mxa .mxlb input[type=text],.mxa .mxlb textarea{background:#0b0720;border-color:#5b34d1;color:#fff}'
	. '.mxa .mxlb-heat span{background:#1a1240;color:#e6e1ff}'
	. 'html.mxlb-nacht::after{content:"";position:fixed;inset:0;background:rgba(90,45,0,.16);pointer-events:none;z-index:9997}'
	. '</style>';
}
function mxlb_js() {
	return '<script>(function(){document.querySelectorAll(".mxlb-nav button").forEach(function(b){b.addEventListener("click",function(){var p=this.getAttribute("data-p");var box=this.closest(".mxlb");if(box)box.setAttribute("data-p",p)})});})();</script>';
}
function mxlb_html( $uid, $app = false ) {
	$uid = (int) $uid; if ( ! $uid || ! function_exists( 'mxco_stand' ) || ! mxco_stand( $uid ) ) { return ''; }
	mxlb_ping( $uid );
	$w = mxlb_woche( $uid ); $pr = mxlb_profil( $w ); $def = mxlb_slot();
	if ( 'nacht' === $pr['fl'] && (int) current_time( 'G' ) >= 17 ) { $def = 'nacht'; }
	$weeks = function_exists( 'mxco_weeks' ) ? mxco_weeks() : array(); $wk = $weeks[ $w ] ?? array();
	$heute = mxlb_heute( $uid ); $hyp = $heute['hypno'] ?? array();
	$lesen = mxco_url( array( 'ansicht' => 'lesen' ) );
	$traum = mxco_url( array( 'ansicht' => 'traum' ) ) . '#traumschnell';
	$int = mxco_url( array( 'ansicht' => 'traum' ) ) . '#traumritual';
	$zurl = $pr['z'] && function_exists( 'mxz_c' ) && mxz_c( $pr['z'] ) ? mxco_url( array( 'ansicht' => ( 'atem' === $pr['z'] ? 'atmen' : 'zaehler' ), 'z' => $pr['z'] ) ) : mxco_url( array( 'ansicht' => 'zaehler' ) );
	$h = mxlb_css() . '<div class="mxlb" data-p="' . esc_attr( $def ) . '"><div class="mxlb-nav" role="tablist">'
		. '<button type="button" data-p="wach">Wach</button><button type="button" data-p="nacht">Nacht</button><button type="button" data-p="feld">Feld</button></div>';

	$h .= '<div class="mxlb-w" data-p="wach"><h3>' . esc_html( $pr['titel'] ) . ( $w ? ' · Woche ' . (int) $w : '' ) . '</h3><p>' . esc_html( $pr['satz'] ) . '</p>';
	if ( ! empty( $wk['aufgabe'] ) ) { $h .= '<p class="mxk-small">' . esc_html( wp_trim_words( wp_strip_all_tags( $wk['aufgabe'] ), 28 ) ) . '</p>'; }
	$h .= '<div class="mxlb-akt">';
	if ( $pr['glitch'] ) { $h .= mxlb_btn( 'glitch', 'Gerade war ich im Programm' ); }
	if ( 'reality' === $pr['z'] && function_exists( 'mxz_c' ) && mxz_c( 'reality' ) ) { $h .= '<a class="mxk-btn mxk-btn2" href="' . esc_url( mxco_url( array( 'ansicht' => 'zaehler', 'z' => 'reality' ) ) ) . '">Reality Check</a>'; }
	elseif ( 'atem' === $pr['z'] ) { $h .= '<a class="mxk-btn mxk-btn2" href="' . esc_url( mxco_url( array( 'ansicht' => 'atmen' ) ) ) . '">Atmen</a>'; }
	else { $h .= '<a class="mxk-btn mxk-btn2" href="' . esc_url( $zurl ) . '">Übung der Woche</a>'; }
	$h .= '<a class="mxk-btn mxk-btn2" href="' . esc_url( $lesen ) . '">Was andere geschrieben haben</a></div></div>';

	$h .= '<div class="mxlb-w" data-p="nacht"><h3>Nachtlabor</h3><p>' . esc_html( $pr['nacht'] ) . '</p>';
	$h .= '<p class="mxk-small">Ich bin sicher. Ich kann jederzeit zurück, sobald ich mich bewege oder den Körper spüre.</p>';
	$vda = false;
	if ( function_exists( 'mxtr_vorsatz_abend' ) ) {
		global $wpdb; $vda = (bool) $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . mxtr_t( 'vorsatz' ) . ' WHERE user_id=%d AND tag=%s', $uid, mxtr_vorsatz_abend() ) );
	}
	if ( ! $vda ) {
		$h .= '<form method="post" action="' . esc_url( home_url( add_query_arg( null, null ) ) ) . '"><input type="hidden" name="mxlb_fe" value="1"><input type="hidden" name="mxlb_a" value="vorsatz">' . wp_nonce_field( 'mxlb', '_mxlb', true, false )
			. '<input type="hidden" name="vart" value="' . esc_attr( $pr['v'] ) . '">'
			. '<p><input type="text" name="vtext" maxlength="400" placeholder="Intention für heute Nacht" value="' . esc_attr( $pr['austritt'] ? 'Ich bin sicher und kann jederzeit zurück.' : '' ) . '"></p>'
			. '<p><button class="mxk-btn">Intention setzen</button> <a class="mxk-btn mxk-btn2" href="' . esc_url( $int ) . '">Mehr im Traumprotokoll</a></p></form>';
	} else { $h .= '<p class="mxk-small">Intention für heute Nacht ist gesetzt. <a href="' . esc_url( $int ) . '">Ändern</a></p>'; }
	$h .= '<p class="mxk-small" style="margin-top:12px"><b>Hypnagog, 20 Sekunden</b> — tippen, was auftaucht. Kein Formular für später.</p>';
	$h .= '<form method="post" action="' . esc_url( home_url( add_query_arg( null, null ) ) ) . '"><input type="hidden" name="mxlb_fe" value="1"><input type="hidden" name="mxlb_a" value="hypno">' . wp_nonce_field( 'mxlb', '_mxlb', true, false )
		. '<div class="mxlb-chips">';
	foreach ( mxlb_chips() as $k => $l ) { $h .= '<label><input type="checkbox" name="chip[]" value="' . esc_attr( $k ) . '"> ' . esc_html( $l ) . '</label>'; }
	$h .= '</div><p><input type="text" name="text" maxlength="200" placeholder="Ein Satz. Oder nur die Punkte oben."></p><p><button class="mxk-btn">Festhalten</button></p></form>';
	if ( $hyp ) {
		foreach ( array_reverse( $hyp ) as $x ) {
			$lab = array(); foreach ( (array) ( $x['c'] ?? array() ) as $k ) { if ( isset( mxlb_chips()[ $k ] ) ) { $lab[] = mxlb_chips()[ $k ]; } }
			$h .= '<p class="mxlb-hyp">' . esc_html( ( $x['zeit'] ?? '' ) . ' · ' . implode( ', ', $lab ) . ( ! empty( $x['text'] ) ? ' — ' . $x['text'] : '' ) ) . '</p>';
		}
		$h .= mxlb_btn( 'ueber', 'Ins Traumprotokoll übernehmen', array(), 'mxk-btn mxk-btn2' );
	}
	if ( $pr['austritt'] ) {
		$h .= '<div class="mxlb-akt" style="margin-top:10px">' . mxlb_btn( 'versuch', 'Versuch gemacht' ) . mxlb_btn( 'geklappt', 'Hat geklappt', array(), 'mxk-btn mxk-btn2' ) . '<a class="mxk-btn mxk-btn2" href="' . esc_url( $traum ) . '">Morgens eintragen</a></div>';
	} else { $h .= '<p><a class="mxk-btn mxk-btn2" href="' . esc_url( $traum ) . '">Zum Traumprotokoll</a></p>'; }
	if ( function_exists( 'mxtr_vlinks_html' ) ) { $h .= mxtr_vlinks_html( $pr['v'] ); }
	if ( function_exists( 'mxfq_aktiv' ) && mxfq_aktiv() ) { $h .= '<p><a class="mxk-btn mxk-btn2" href="' . esc_url( mxco_url( array( 'ansicht' => 'frequenzen' ) ) ) . '">Frequenzen</a></p>'; }
	$h .= '</div>';

	$feld = mxlb_feld(); $live = mxlb_live(); $arten = function_exists( 'mxtr_arten' ) ? mxtr_arten() : array();
	$h .= '<div class="mxlb-w" data-p="feld"><h3>Feld dieser Woche</h3>';
	if ( $live >= 2 ) { $h .= '<p>' . (int) $live . ' sind heute Abend im Labor.</p>'; }
	else { $h .= '<p class="mxk-small">Abends siehst du hier, wie viele gerade üben. Keine Namen.</p>'; }
	if ( $feld['n'] >= 5 ) {
		$h .= '<p class="mxk-small">Muster der letzten Tage (anonym, nur Zahlen):</p><p class="mxlb-heat">';
		foreach ( $feld['arten'] as $k => $n ) { if ( $n < 2 ) { continue; } $h .= '<span>' . esc_html( ( $arten[ $k ] ?? $k ) . ' · ' . $n ) . '</span>'; }
		$labs = mxlb_chips();
		if ( function_exists( 'mxtr_tag_label' ) ) { /* Traum-Chips als Klartext, sonst Rohschlüssel */ }
		foreach ( $feld['chips'] as $k => $n ) {
			if ( $n < 3 ) { continue; }
			$lab = $labs[ $k ] ?? ( function_exists( 'mxtr_tag_label' ) ? mxtr_tag_label( 'bild:' . $k ) : '' );
			if ( ! $lab && function_exists( 'mxtr_tag_label' ) ) { $lab = mxtr_tag_label( 'gefuehl:' . $k ) ?: mxtr_tag_label( 'sinne:' . $k ); }
			$h .= '<span>' . esc_html( ( $lab ?: $k ) . ' · ' . $n ) . '</span>';
		}
		$h .= '</p>';
	} else { $h .= '<p class="mxk-small">Sobald genug eingetragen haben, erscheinen hier die häufigsten Eindrücke. Ohne Texte.</p>'; }
	$h .= '<div class="mxlb-akt"><a class="mxk-btn" href="' . esc_url( $lesen ) . '">Beiträge lesen</a><a class="mxk-btn mxk-btn2" href="' . esc_url( mxco_url() ) . '">Deine Woche</a>';
	if ( function_exists( 'mxbd_modus' ) && 'aus' !== mxbd_modus() ) { $h .= '<a class="mxk-btn mxk-btn2" href="' . esc_url( mxco_url( array( 'ansicht' => 'buddy' ) ) ) . '">Buddy</a>'; }
	$h .= '</div></div>';

	$h .= '<p class="mxlb-hin">Darunter bleiben alle Kacheln wie bisher. Du kannst beides nutzen.</p></div>' . mxlb_js();
	return $h;
}

add_filter( 'mxco_oben', function ( $h, $uid ) {
	$ans = isset( $_GET['ansicht'] ) ? sanitize_key( wp_unslash( $_GET['ansicht'] ) ) : '';
	if ( $ans ) { return $h; }
	return $h . mxlb_html( $uid, false );
}, 26, 2 );

add_action( 'wp_footer', function () {
	if ( is_admin() || ! mxlb_dunkel_an() ) { return; }
	$ok = ( function_exists( 'mxco_is_page' ) && mxco_is_page() ) || ( function_exists( 'mxa_seite_hat' ) && mxa_seite_hat() );
	if ( ! $ok ) { return; }
	$uid = get_current_user_id(); $pr = $uid ? mxlb_profil( mxlb_woche( $uid ) ) : array();
	if ( $uid && empty( $pr['dunkel'] ) && (int) current_time( 'G' ) < 22 ) { return; }
	echo '<script>document.documentElement.className+=(document.documentElement.className?" ":"")+"mxlb-nacht";</script>';
}, 30 );
