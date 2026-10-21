<?php
/**
 * Matrixxer Core: Praxis-Labor (Praefix mxlb_).
 * Wach / Nachtlabor / Gemeinsam oben auf Community-Start und App. Standard zugeklappt (nur Reiter + Pfeil).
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
	$p = array( 'z' => 'bewusst', 'v' => 'erinnern', 'titel' => 'Heute wach bleiben', 'satz' => 'Hol dich aus dem Autopilot. Ein Moment reicht.', 'nacht' => 'Vor dem Schlafen eine Intention. Nach dem Aufwachen den Traum.', 'austritt' => false, 'glitch' => true );
	if ( $w >= 6 && $w <= 11 ) { $p = array( 'z' => 'reality', 'v' => 'klar', 'titel' => 'Heute: wirklich prüfen', 'satz' => 'Kein Abhaken. Frag ernsthaft: Träume ich?', 'nacht' => 'Intention auf Klartraum. Den Traum direkt nach dem Aufwachen festhalten.', 'austritt' => false, 'glitch' => true ); }
	elseif ( $w >= 12 && $w <= 17 ) { $p = array( 'z' => 'bewusst', 'v' => 'erinnern', 'titel' => 'Muster im Alltag', 'satz' => 'Wenn das Ego laut wird: benennen, nicht mitgehen.', 'nacht' => 'Intention: ich erinnere mich. Morgens eintragen.', 'austritt' => false, 'glitch' => true ); }
	elseif ( $w >= 18 && $w <= 23 ) { $p = array( 'z' => 'bewusst', 'v' => 'erinnern', 'titel' => 'Kleine Schritte, nicht die Wand', 'satz' => 'Ein Nein, fünf Minuten, ein mutiger Schritt.', 'nacht' => 'Intention und morgens den Traum.', 'austritt' => false, 'glitch' => false ); }
	elseif ( $w >= 24 && $w <= 29 ) { $p = array( 'z' => 'atem', 'v' => 'einschlafen', 'titel' => 'Sicherheit im Körper', 'satz' => 'Länger ausatmen. Füße auf dem Boden. Dann weiter.', 'nacht' => 'Ruhig einschlafen. Du kannst jederzeit zurück.', 'austritt' => false, 'glitch' => false ); }
	elseif ( $w >= 30 && $w <= 35 ) { $p = array( 'z' => 'austritte', 'v' => 'astral', 'titel' => 'Wach bleiben, Körper schwer', 'satz' => 'Nicht erzwingen. Beobachten. Du kommst zurück, sobald du dich bewegst.', 'nacht' => 'Intention. Beim Einschlafen merken, was kommt. Morgens eintragen.', 'austritt' => true, 'glitch' => false ); }
	elseif ( $w >= 36 && $w <= 41 ) { $p = array( 'z' => 'meditation', 'v' => 'zirbel', 'titel' => 'Nach innen, weniger Licht', 'satz' => 'Stirn, innere Bilder, Klang oder Stille. Bildschirm runter vor dem Schlafen.', 'nacht' => 'Intention auf innere Wahrnehmung. Morgens den Traum.', 'austritt' => false, 'glitch' => false ); }
	elseif ( $w >= 42 && $w <= 47 ) { $p = array( 'z' => 'bewusst', 'v' => 'erinnern', 'titel' => 'Die Matrix im Alltag', 'satz' => 'Was tust du, weil „man das so macht“? Einmal merken reicht.', 'nacht' => 'Intention: ich erkenne das Programm.', 'austritt' => false, 'glitch' => true ); }
	elseif ( $w >= 48 ) { $p = array( 'z' => 'meditation', 'v' => 'einschlafen', 'titel' => 'Was gibt Kraft, was nimmt sie', 'satz' => 'Spüren, nicht bewerten. Dann bewusst dosieren.', 'nacht' => 'Intention und nachspüren.', 'austritt' => false, 'glitch' => false ); }
	return $p;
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
	return isset( $d[ $t ] ) && is_array( $d[ $t ] ) ? $d[ $t ] : array();
}
function mxlb_uebt_key() { return 'mxlb_uebt'; }
function mxlb_uebt_setzen( $uid ) {
	$a = get_transient( mxlb_uebt_key() ); if ( ! is_array( $a ) ) { $a = array(); }
	$a[ (int) $uid ] = time();
	foreach ( $a as $u => $ts ) { if ( time() - (int) $ts > 3 * HOUR_IN_SECONDS ) { unset( $a[ $u ] ); } }
	set_transient( mxlb_uebt_key(), $a, 4 * HOUR_IN_SECONDS );
}
function mxlb_uebt_zahl() {
	$a = get_transient( mxlb_uebt_key() ); if ( ! is_array( $a ) ) { return 0; }
	$n = 0; foreach ( $a as $ts ) { if ( time() - (int) $ts <= 3 * HOUR_IN_SECONDS ) { $n++; } }
	return $n;
}
function mxlb_uebt_ich( $uid ) {
	$a = get_transient( mxlb_uebt_key() );
	return is_array( $a ) && ! empty( $a[ (int) $uid ] ) && ( time() - (int) $a[ (int) $uid ] ) <= 3 * HOUR_IN_SECONDS;
}
function mxlb_tab() {
	$t = isset( $_GET['mxlb'] ) ? sanitize_key( wp_unslash( $_GET['mxlb'] ) ) : '';
	return in_array( $t, array( 'wach', 'nacht', 'gemeinsam' ), true ) ? $t : 'wach';
}
function mxlb_back( $tab = '', $ok = '' ) {
	$z = wp_get_raw_referer();
	if ( ! $z ) { $z = ( function_exists( 'mxa_ist_app' ) && mxa_ist_app() && function_exists( 'mxa_start_url' ) ) ? mxa_start_url() : mxco_url(); }
	$tab = $tab ?: sanitize_key( wp_unslash( $_POST['mxlb_tab'] ?? 'wach' ) );
	if ( ! in_array( $tab, array( 'wach', 'nacht', 'gemeinsam' ), true ) ) { $tab = 'wach'; }
	$z = remove_query_arg( array( 'mxlb', 'mxlb_ok' ), $z );
	$args = array( 'mxlb' => $tab ); if ( $ok ) { $args['mxlb_ok'] = $ok; }
	wp_safe_redirect( add_query_arg( $args, $z ) ); exit;
}
function mxlb_z_plus( $slug, $art = 'a' ) {
	if ( ! function_exists( 'mxz_t' ) ) { return false; }
	$uid = get_current_user_id(); $heute = current_time( 'Y-m-d' ); global $wpdb;
	$ok = false !== $wpdb->insert( mxz_t(), array( 'user_id' => $uid, 'zaehler' => $slug, 'tag' => $heute, 'zeit' => current_time( 'mysql' ), 'art' => $art, 'wert' => 1 ) );
	delete_transient( 'mxz_g_' . $slug . '_' . $heute );
	return $ok;
}

add_action( 'init', function () {
	if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || empty( $_POST['mxlb_fe'] ) || is_admin() ) { return; }
	if ( ! is_user_logged_in() ) { return; }
	if ( ! isset( $_POST['_mxlb'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_mxlb'] ) ), 'mxlb' ) ) { mxlb_back( '', 'nonce' ); }
	$uid = get_current_user_id(); $a = sanitize_key( $_POST['mxlb_a'] ?? '' ); $heute = current_time( 'Y-m-d' );
	if ( ! function_exists( 'mxco_stand' ) || ! mxco_stand( $uid ) ) { mxlb_back(); }
	$tab = sanitize_key( wp_unslash( $_POST['mxlb_tab'] ?? 'wach' ) );
	if ( 'glitch' === $a ) {
		mxlb_z_plus( 'bewusst', 'a' ); mxlb_z_plus( 'reality', 'c' );
		$d = mxlb_daten( $uid ); $e = $d[ $heute ] ?? array(); $e['g'] = (int) ( $e['g'] ?? 0 ) + 1; $d[ $heute ] = $e; mxlb_speichern( $uid, $d );
		mxlb_back( 'wach', 'glitch' );
	} elseif ( 'uebt' === $a ) {
		mxlb_uebt_setzen( $uid ); mxlb_back( 'gemeinsam', 'uebt' );
	} elseif ( 'traum' === $a && function_exists( 'mxtr_t' ) ) {
		$text = trim( sanitize_textarea_field( wp_unslash( $_POST['traum'] ?? '' ) ) );
		$text = function_exists( 'mb_substr' ) ? mb_substr( $text, 0, 2000 ) : substr( $text, 0, 2000 );
		if ( '' === $text ) { mxlb_back( 'nacht', 'leer' ); }
		global $wpdb; $row = $wpdb->get_row( $wpdb->prepare( 'SELECT id,text,art FROM ' . mxtr_t( 'eintrag' ) . ' WHERE user_id=%d AND tag=%s', $uid, $heute ) );
		if ( $row ) {
			$neu = '' !== trim( (string) $row->text ) ? $row->text . "\n\n" . $text : $text;
			$art = ( 'nichts' === $row->art ) ? 'traum' : $row->art;
			$wpdb->update( mxtr_t( 'eintrag' ), array( 'text' => $neu, 'art' => $art ), array( 'id' => (int) $row->id ) );
		} else {
			$wpdb->insert( mxtr_t( 'eintrag' ), array( 'user_id' => $uid, 'tag' => $heute, 'art' => 'traum', 'klarheit' => 0, 'stimmung' => 0, 'tags' => '', 'essenz' => '', 'text' => $text, 'eindruck' => '', 'datum' => current_time( 'mysql' ) ) );
		}
		if ( function_exists( 'mxcb_pruefe' ) ) { mxcb_pruefe( $uid ); }
		mxlb_back( 'nacht', 'traum' );
	} elseif ( 'hypno' === $a ) {
		$text = trim( sanitize_text_field( wp_unslash( $_POST['text'] ?? '' ) ) ); $text = function_exists( 'mb_substr' ) ? mb_substr( $text, 0, 200 ) : substr( $text, 0, 200 );
		$chips = array();
		foreach ( (array) ( $_POST['chip'] ?? array() ) as $k ) { $k = sanitize_key( $k ); if ( isset( mxlb_chips()[ $k ] ) ) { $chips[] = $k; } }
		if ( '' === $text && ! $chips ) { mxlb_back( 'nacht', 'leer' ); }
		$d = mxlb_daten( $uid ); $e = $d[ $heute ] ?? array();
		$hyp = isset( $e['hypno'] ) && is_array( $e['hypno'] ) ? $e['hypno'] : array();
		$hyp[] = array( 'zeit' => current_time( 'H:i' ), 'text' => $text, 'c' => $chips );
		$e['hypno'] = array_slice( $hyp, -12 ); $d[ $heute ] = $e; mxlb_speichern( $uid, $d );
		mxlb_back( 'nacht', 'hypno' );
	} elseif ( 'versuch' === $a ) {
		mxlb_z_plus( 'austritte', 'a' ); mxlb_back( 'nacht', 'versuch' );
	} elseif ( 'geklappt' === $a ) {
		mxlb_z_plus( 'austritte', 'b' ); mxlb_back( 'nacht', 'ok' );
	} elseif ( 'vorsatz' === $a && function_exists( 'mxtr_t' ) && function_exists( 'mxtr_vtypen' ) ) {
		global $wpdb; $art = sanitize_key( $_POST['vart'] ?? '' ); if ( ! isset( mxtr_vtypen()[ $art ] ) ) { $art = 'erinnern'; }
		$text = trim( sanitize_text_field( wp_unslash( $_POST['vtext'] ?? '' ) ) ); $text = function_exists( 'mb_substr' ) ? mb_substr( $text, 0, 400 ) : substr( $text, 0, 400 );
		if ( '' === $text ) { mxlb_back( 'nacht', 'leer' ); }
		$tag = function_exists( 'mxtr_vorsatz_abend' ) ? mxtr_vorsatz_abend() : $heute;
		$id = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . mxtr_t( 'vorsatz' ) . ' WHERE user_id=%d AND tag=%s', $uid, $tag ) );
		if ( $id ) { $wpdb->update( mxtr_t( 'vorsatz' ), array( 'art' => $art, 'text' => $text ), array( 'id' => $id ) ); }
		else { $wpdb->insert( mxtr_t( 'vorsatz' ), array( 'user_id' => $uid, 'tag' => $tag, 'art' => $art, 'text' => $text, 'datum' => current_time( 'mysql' ) ) ); }
		if ( function_exists( 'mxz_t' ) ) {
			$da = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . mxz_t() . " WHERE user_id=%d AND zaehler='einschlafen' AND tag=%s AND art='a' LIMIT 1", $uid, $tag ) );
			if ( ! $da ) { $wpdb->insert( mxz_t(), array( 'user_id' => $uid, 'zaehler' => 'einschlafen', 'tag' => $tag, 'zeit' => current_time( 'mysql' ), 'art' => 'a', 'wert' => 1 ) ); }
		}
		mxlb_back( 'nacht', 'vorsatz' );
	} elseif ( 'ueber' === $a && function_exists( 'mxtr_t' ) ) {
		$e = mxlb_heute( $uid ); $hyp = $e['hypno'] ?? array();
		if ( $hyp ) {
			$zeilen = array();
			foreach ( $hyp as $x ) {
				$lab = array(); foreach ( (array) ( $x['c'] ?? array() ) as $k ) { if ( isset( mxlb_chips()[ $k ] ) ) { $lab[] = mxlb_chips()[ $k ]; } }
				$zeilen[] = trim( ( $x['zeit'] ?? '' ) . ' ' . implode( ', ', $lab ) . ( ! empty( $x['text'] ) ? ': ' . $x['text'] : '' ) );
			}
			$block = implode( "\n", array_filter( $zeilen ) );
			global $wpdb; $row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . mxtr_t( 'eintrag' ) . ' WHERE user_id=%d AND tag=%s', $uid, $heute ) );
			if ( $row ) {
				$neu = '' !== trim( (string) $row->text ) ? $row->text . "\n\nBeim Einschlafen:\n" . $block : "Beim Einschlafen:\n" . $block;
				$wpdb->update( mxtr_t( 'eintrag' ), array( 'text' => $neu ), array( 'id' => (int) $row->id ) );
			} else {
				$wpdb->insert( mxtr_t( 'eintrag' ), array( 'user_id' => $uid, 'tag' => $heute, 'art' => 'hypno', 'klarheit' => 0, 'stimmung' => 0, 'tags' => '', 'essenz' => '', 'text' => "Beim Einschlafen:\n" . $block, 'eindruck' => '', 'datum' => current_time( 'mysql' ) ) );
			}
		}
		mxlb_back( 'nacht', 'ueber' );
	}
	mxlb_back( $tab );
}, 2 );

function mxlb_form_start( $a, $tab ) {
	return '<form method="post" class="mxlb-f" action=""><input type="hidden" name="mxlb_fe" value="1"><input type="hidden" name="mxlb_a" value="' . esc_attr( $a ) . '"><input type="hidden" name="mxlb_tab" value="' . esc_attr( $tab ) . '">' . wp_nonce_field( 'mxlb', '_mxlb', true, false );
}
function mxlb_btn( $a, $label, $tab, $cls = 'mxk-btn' ) {
	return mxlb_form_start( $a, $tab ) . '<button class="' . esc_attr( $cls ) . '">' . esc_html( $label ) . '</button></form>';
}
function mxlb_meld() {
	$m = isset( $_GET['mxlb_ok'] ) ? sanitize_key( wp_unslash( $_GET['mxlb_ok'] ) ) : '';
	$t = array(
		'glitch' => 'Gemerkt. Du warst gerade im Autopilot — das zählt.',
		'uebt' => 'Du übst jetzt. Andere sehen für etwa 3 Stunden, dass jemand dabei ist. Kein Name.',
		'traum' => 'Traum gespeichert. Nur du siehst ihn.',
		'hypno' => 'Festgehalten.',
		'vorsatz' => 'Intention steht. Die siehst du hier groß, bis du sie änderst.',
		'versuch' => 'Versuch gezählt.',
		'ok' => 'Geklappt — morgens kannst du es im Traum ergänzen.',
		'ueber' => 'Steht jetzt in deinem Traumprotokoll.',
		'leer' => 'Schreib kurz etwas, oder tippe mindestens einen Punkt an.',
		'nonce' => 'Die Seite war zu lange offen. Bitte noch einmal tippen.',
	);
	if ( ! isset( $t[ $m ] ) ) { return ''; }
	$fehl = in_array( $m, array( 'leer', 'nonce' ), true );
	return '<p class="mxlb-ok' . ( $fehl ? ' fehl' : '' ) . '">' . esc_html( $t[ $m ] ) . '</p>';
}
function mxlb_css() {
	static $d = false; if ( $d ) { return ''; } $d = true;
	return '<style>'
	. '.mxlb{margin:0 0 16px;padding:14px;border-radius:18px;border:2px solid #5b34d1;background:#efe8ff;color:#14112b}'
	. '.mxlb h3{margin:0 0 8px;font-size:18px;color:#14112b}'
	. '.mxlb p,.mxlb .mxk-small,.mxlb-hin,.mxlb-hyp,.mxlb-live{color:#14112b}'
	. '.mxlb a{color:#3b1fa8!important;font-weight:700;text-decoration:underline}'
	. '.mxlb a.mxk-btn,.mxlb button.mxk-btn{text-decoration:none!important;background:#5b34d1!important;color:#fff!important;border:0!important;box-shadow:none}'
	. '.mxlb a.mxk-btn2,.mxlb button.mxk-btn2{text-decoration:none!important;background:#fff!important;color:#14112b!important;border:2px solid #5b34d1!important}'
	. '.mxlb-top{display:flex;align-items:stretch;gap:6px;margin:0 0 0}'
	. '.mxlb-nav{display:flex;gap:6px;flex:1;min-width:0;margin:0}'
	. '.mxlb-nav button{flex:1;padding:11px 6px;border-radius:12px;border:2px solid #5b34d1;background:#fff;color:#14112b;font-weight:800;font-size:13px;cursor:pointer}'
	. '.mxlb-toggle{flex:0 0 44px;border-radius:12px;border:2px solid #5b34d1;background:#fff;color:#14112b;font-size:18px;line-height:1;cursor:pointer;font-weight:800}'
	. '.mxlb.is-zu{padding-bottom:12px}.mxlb.is-zu .mxlb-top{margin:0}.mxlb.is-zu .mxlb-body{display:none}'
	. '.mxlb:not(.is-zu) .mxlb-top{margin:0 0 12px}.mxlb-toggle .mxlb-pfeil{display:inline-block;transition:transform .15s ease}.mxlb:not(.is-zu) .mxlb-toggle .mxlb-pfeil{transform:rotate(180deg)}'
	. '.mxlb[data-p=wach] .mxlb-nav [data-p=wach],.mxlb[data-p=nacht] .mxlb-nav [data-p=nacht],.mxlb[data-p=gemeinsam] .mxlb-nav [data-p=gemeinsam]{background:#5b34d1;color:#fff}'
	. '.mxlb-w{display:none}.mxlb[data-p=wach] .mxlb-w[data-p=wach],.mxlb[data-p=nacht] .mxlb-w[data-p=nacht],.mxlb[data-p=gemeinsam] .mxlb-w[data-p=gemeinsam]{display:block}'
	. '.mxlb-box{margin:0 0 12px;padding:14px;border-radius:16px;background:#fff;border:2px solid #5b34d1}'
	. '.mxlb-box h4{margin:0 0 6px;font-size:16px;color:#14112b}'
	. '.mxlb-box p,.mxlb-box .mxk-small{display:block;margin:0 0 10px;color:#14112b}'
	. '.mxlb-nr{display:inline-block;width:22px;height:22px;line-height:22px;text-align:center;border-radius:50%;background:#5b34d1;color:#fff;font-size:12px;margin-right:6px}'
	. '.mxlb-akt{display:flex;flex-wrap:wrap;gap:8px;margin:8px 0 0}'
	. '.mxlb-f{margin:0;display:inline}'
	. '.mxlb-int{margin:0;padding:16px 16px 14px;border-radius:16px;background:#fff4c4;border:2px solid #c9a95a;color:#241800}'
	. '.mxlb-int p{margin:0;color:#241800}'
	. '.mxlb-int b{font-size:20px;line-height:1.35;display:block;margin-top:6px}'
	. '.mxlb-chips{display:flex;flex-wrap:wrap;gap:6px;margin:0 0 8px}'
	. '.mxlb-chips label{display:inline-flex;align-items:center;gap:4px;padding:8px 10px;border-radius:99px;background:#f4f0ff;border:1px solid #cdbfff;font-size:13px;color:#14112b}'
	. '.mxlb input[type=text],.mxlb textarea{width:100%;box-sizing:border-box;padding:12px;border-radius:12px;border:2px solid #5b34d1;font-size:16px;background:#fff;color:#14112b}'
	. '.mxlb textarea{min-height:88px}'
	. '.mxlb-ok{margin:0 0 12px;padding:10px 12px;border-radius:12px;background:#f3efff;color:#14112b;font-weight:700;border:2px solid #5b34d1}'
	. '.mxlb-ok.fehl{background:#fdeaea;color:#14112b;border-color:#a62523}'
	. '.mxlb-hyp{margin:0 0 6px;font-size:13.5px}'
	. '.mxlb-live{font-size:28px;font-weight:800;line-height:1.1;margin:0 0 6px}'
	. '.mxa .mxlb{background:#efe8ff;border-color:#5b34d1;color:#14112b}'
	. '.mxa .mxlb h3,.mxa .mxlb h4,.mxa .mxlb p,.mxa .mxlb .mxk-small,.mxa .mxlb-live{color:#14112b}'
	. '.mxa .mxlb-box{background:#fff;border-color:#5b34d1}'
	. '.mxa .mxlb-ok{background:#f3efff;color:#14112b;border:2px solid #5b34d1}'
	. '</style>';
}
function mxlb_js() {
	return '<script>(function(){var box=document.querySelector(".mxlb");if(!box)return;var k="mxlb_tab",kz="mxlb_zu";'
	. 'try{var s=localStorage.getItem(k);if(s&&!/mxlb=/.test(location.search))box.setAttribute("data-p",s)}catch(e){}'
	. 'var offen=/mxlb_ok=/.test(location.search);try{if(!offen&&localStorage.getItem(kz)!=="0")box.classList.add("is-zu")}catch(e){if(!offen)box.classList.add("is-zu")}'
	. 'if(offen){box.classList.remove("is-zu");try{localStorage.setItem(kz,"0")}catch(e){}}'
	. 'var tog=box.querySelector(".mxlb-toggle");if(tog)tog.addEventListener("click",function(){var zu=box.classList.toggle("is-zu");try{localStorage.setItem(kz,zu?"1":"0")}catch(e){}tog.setAttribute("aria-expanded",zu?"false":"true")});'
	. 'box.querySelectorAll(".mxlb-nav button").forEach(function(b){b.addEventListener("click",function(){var p=this.getAttribute("data-p");box.setAttribute("data-p",p);box.classList.remove("is-zu");try{localStorage.setItem(k,p);localStorage.setItem(kz,"0")}catch(e){}if(tog)tog.setAttribute("aria-expanded","true")})});'
	. 'box.querySelectorAll("form.mxlb-f, .mxlb-w form").forEach(function(f){f.addEventListener("submit",function(){var t=document.createElement("input");t.type="hidden";t.name="mxlb_tab";t.value=box.getAttribute("data-p")||"wach";if(!f.querySelector("[name=mxlb_tab]"))f.appendChild(t)})});})();</script>';
}
function mxlb_html( $uid, $app = false ) {
	return ''; // Labor-Zeile (Wach, Nachtlabor, Gemeinsam) ist vorerst abgeschaltet
	$uid = (int) $uid; if ( ! $uid || ! function_exists( 'mxco_stand' ) || ! mxco_stand( $uid ) ) { return ''; }
	$w = mxlb_woche( $uid ); $pr = mxlb_profil( $w ); $def = mxlb_tab();
	$weeks = function_exists( 'mxco_weeks' ) ? mxco_weeks() : array(); $wk = $weeks[ $w ] ?? array();
	$heute = mxlb_heute( $uid ); $hyp = $heute['hypno'] ?? array(); $g = (int) ( $heute['g'] ?? 0 );
	$lesen = mxco_url( array( 'ansicht' => 'lesen' ) );
	$int = mxco_url( array( 'ansicht' => 'traum' ) ) . '#traumritual';
	$zurl = ( 'atem' === $pr['z'] ) ? mxco_url( array( 'ansicht' => 'atmen' ) ) : mxco_url( array( 'ansicht' => 'zaehler', 'z' => $pr['z'] ) );
	$akt = null;
	if ( function_exists( 'mxtr_vorsatz_abend' ) ) {
		global $wpdb; $akt = $wpdb->get_row( $wpdb->prepare( 'SELECT art, text FROM ' . mxtr_t( 'vorsatz' ) . ' WHERE user_id=%d AND tag=%s', $uid, mxtr_vorsatz_abend() ) );
	}
	$typen = function_exists( 'mxtr_vtypen' ) ? mxtr_vtypen() : array();
	$h = mxlb_css() . '<div class="mxlb is-zu" data-p="' . esc_attr( $def ) . '"><div class="mxlb-top">'
		. '<div class="mxlb-nav" role="tablist">'
		. '<button type="button" data-p="wach">Wach</button><button type="button" data-p="nacht">Nachtlabor</button><button type="button" data-p="gemeinsam">Gemeinsam</button></div>'
		. '<button type="button" class="mxlb-toggle" aria-expanded="false" aria-label="Praxis-Labor aufklappen"><span class="mxlb-pfeil" aria-hidden="true">▼</span></button></div>'
		. '<div class="mxlb-body">' . mxlb_meld();

	$h .= '<div class="mxlb-w" data-p="wach"><h3>' . esc_html( $pr['titel'] ) . ( $w ? ' · Woche ' . (int) $w : '' ) . '</h3><p>' . esc_html( $pr['satz'] ) . '</p>';
	if ( ! empty( $wk['aufgabe'] ) ) { $h .= '<p class="mxk-small">' . esc_html( wp_trim_words( wp_strip_all_tags( $wk['aufgabe'] ), 28 ) ) . '</p>'; }
	if ( $pr['glitch'] ) {
		$h .= '<div class="mxlb-box"><h4>Gerade im Autopilot gewesen?</h4><p class="mxk-small">Tippe, wenn du merkst: eben war ich im Programm, nicht bei mir. Dann zählt das. Heute: <b>' . $g . '</b>.</p>'
			. mxlb_btn( 'glitch', 'Ja — ich war gerade im Programm', 'wach' ) . '</div>';
	}
	$h .= '<div class="mxlb-akt"><a class="mxk-btn mxk-btn2" href="' . esc_url( $zurl ) . '">Übung der Woche</a><a class="mxk-btn mxk-btn2" href="' . esc_url( $lesen ) . '">Was andere geschrieben haben</a></div></div>';

	$h .= '<div class="mxlb-w" data-p="nacht"><h3>Nachtlabor</h3><p>' . esc_html( $pr['nacht'] ) . '</p>';

	$h .= '<div class="mxlb-box"><h4><span class="mxlb-nr">1</span> Traum aufschreiben</h4><p class="mxk-small">Morgens, noch im Bett: ein paar Worte reichen. Nur du siehst das.</p>'
		. mxlb_form_start( 'traum', 'nacht' ) . '<textarea name="traum" maxlength="2000" placeholder="Was hast du erlebt? Stichworte reichen."></textarea><p class="mxlb-akt"><button class="mxk-btn">Traum speichern</button></p></form></div>';

	$h .= '<div class="mxlb-box"><h4><span class="mxlb-nr">2</span> Intention für die Nacht</h4>';
	if ( $akt && '' !== trim( (string) $akt->text ) ) {
		$h .= '<div class="mxlb-int"><p class="mxk-small">Deine Intention' . ( isset( $typen[ $akt->art ] ) ? ' · ' . esc_html( $typen[ $akt->art ] ) : '' ) . '</p><b>„' . esc_html( $akt->text ) . '“</b></div>'
			. '<p class="mxk-small" style="margin-top:10px"><a href="' . esc_url( $int ) . '">Ändern</a></p>';
	} else {
		$h .= '<p class="mxk-small">Ein Satz, bevor du einschläfst. Den siehst du danach hier groß.</p>'
			. mxlb_form_start( 'vorsatz', 'nacht' ) . '<input type="hidden" name="vart" value="' . esc_attr( $pr['v'] ) . '">'
			. '<p><input type="text" name="vtext" maxlength="400" placeholder="z. B. Ich merke, dass ich träume."></p><p class="mxlb-akt"><button class="mxk-btn">Intention setzen</button></p></form>';
	}
	$h .= '</div>';

	$h .= '<div class="mxlb-box"><h4><span class="mxlb-nr">3</span> Beim Einschlafen (optional)</h4>'
		. '<p class="mxk-small">Der Moment kurz bevor du wegfällst: Bilder, ein Summen, Vibration, Schweben. Wenn das kommt — einmal tippen. Kein Extra-Kurs, nur festhalten, damit du es nicht vergisst.</p>'
		. mxlb_form_start( 'hypno', 'nacht' ) . '<div class="mxlb-chips">';
	foreach ( mxlb_chips() as $k => $l ) { $h .= '<label><input type="checkbox" name="chip[]" value="' . esc_attr( $k ) . '"> ' . esc_html( $l ) . '</label>'; }
	$h .= '</div><p><input type="text" name="text" maxlength="200" placeholder="Oder ein Satz."></p><p class="mxlb-akt"><button class="mxk-btn">Festhalten</button></p></form>';
	if ( $hyp ) {
		foreach ( array_reverse( $hyp ) as $x ) {
			$lab = array(); foreach ( (array) ( $x['c'] ?? array() ) as $k ) { if ( isset( mxlb_chips()[ $k ] ) ) { $lab[] = mxlb_chips()[ $k ]; } }
			$h .= '<p class="mxlb-hyp">' . esc_html( ( $x['zeit'] ?? '' ) . ' · ' . implode( ', ', $lab ) . ( ! empty( $x['text'] ) ? ' — ' . $x['text'] : '' ) ) . '</p>';
		}
		$h .= mxlb_btn( 'ueber', 'Zum Traum dazu packen', 'nacht', 'mxk-btn mxk-btn2' );
	}
	$h .= '</div>';

	if ( $pr['austritt'] ) {
		$h .= '<div class="mxlb-box"><h4>Versuch</h4><p class="mxk-small">Du bist sicher. Sobald du dich bewegst oder den Körper spürst, bist du zurück.</p><div class="mxlb-akt">'
			. mxlb_btn( 'versuch', 'Versuch gemacht', 'nacht' ) . mxlb_btn( 'geklappt', 'Hat geklappt', 'nacht', 'mxk-btn mxk-btn2' ) . '</div></div>';
	}
	if ( function_exists( 'mxtr_vlinks' ) ) {
		$l = mxtr_vlinks( $pr['v'] );
		if ( $l ) {
			$h .= '<div class="mxlb-box"><h4>Passender Klang</h4><p class="mxk-small">Von uns, zum Einschlafen.</p><div class="mxlb-akt">';
			foreach ( $l as $x ) { $h .= '<a class="mxk-btn mxk-btn2" href="' . esc_url( $x[1] ) . '" target="_blank" rel="noopener">' . esc_html( $x[0] ) . '</a>'; }
			$h .= '</div></div>';
		}
	}
	$h .= '</div>';

	$n = mxlb_uebt_zahl(); $ich = mxlb_uebt_ich( $uid );
	$h .= '<div class="mxlb-w" data-p="gemeinsam"><h3>Wer übt gerade</h3>'
		. '<p>Kein Abend, keine Zeitzone. Wer jetzt übt — Einschlafen, Traum, Reality Check — tippt hier. Das bleibt etwa 3 Stunden stehen. Ohne Namen.</p>'
		. '<p class="mxlb-live">' . (int) $n . '</p><p class="mxk-small">' . ( 1 === $n ? 'Person übt gerade.' : 'Personen üben gerade.' ) . '</p>'
		. '<div class="mxlb-box">' . ( $ich ? '<p><b>Du bist dabei.</b> In ein paar Stunden läuft das von selbst aus.</p>' : '<p class="mxk-small">Tippe, wenn du jetzt übst. Nicht den ganzen Tag — nur diese Runde.</p>' )
		. mxlb_btn( 'uebt', $ich ? 'Immer noch dabei' : 'Ich übe gerade', 'gemeinsam' ) . '</div>'
		. '<div class="mxlb-akt"><a class="mxk-btn" href="' . esc_url( $lesen ) . '">Beiträge lesen</a><a class="mxk-btn mxk-btn2" href="' . esc_url( mxco_url() ) . '">Deine Woche</a>';
	if ( function_exists( 'mxbd_modus' ) && 'aus' !== mxbd_modus() ) { $h .= '<a class="mxk-btn mxk-btn2" href="' . esc_url( mxco_url( array( 'ansicht' => 'buddy' ) ) ) . '">Buddy</a>'; }
	$h .= '</div></div>';

	$h .= '</div></div>' . mxlb_js();
	return $h;
}

add_filter( 'mxco_oben', function ( $h, $uid ) {
	$ans = isset( $_GET['ansicht'] ) ? sanitize_key( wp_unslash( $_GET['ansicht'] ) ) : '';
	if ( $ans ) { return $h; }
	return $h . mxlb_html( $uid, false );
}, 26, 2 );
