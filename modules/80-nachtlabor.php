<?php
/**
 * Matrixxer Core – Modul: Nachtlabor (kostenlose BaseCamp-Version, ohne KI).
 * Ansicht ?ansicht=nachtlabor mit Unterseiten ?n=heute|traum|tools|kurve.
 * Enthaelt: Tages-Checkliste, Reality-Check- und Austrittszaehler (aus dem Zaehler-Modul), Wecker-Plan,
 * Traumzeichen und 28-Tage-Kurve. Die frueheren Lehrplan-Lektionen stehen in der Academy (90a-academy-traeume.php).
 * Das grosse Nachtlabor mit Luna bleibt im Mentor Portal (79-klartraum-labor.php).
 */
defined( 'ABSPATH' ) || exit;

// Das alte Traumjournal (n=traum) gibt es seit 1.1014.0 nicht mehr: überall öffnet sich das Traum-Formular im neuen Nachtlabor
function mxnl_url( $n = '' ) { if ( 'traum' === $n ) { return mxco_url( array( 'ansicht' => 'nachtlabor', 'nn' => 'neu' ) ); } return mxco_url( array( 'ansicht' => 'nachtlabor' ) + ( $n && 'heute' !== $n ? array( 'n' => $n ) : array() ) ); }

// ---------------------------------------------------------------------------
// Tages-Checkliste. EINE Quelle (user_meta mxnl_tag) für Nachtlabor und Klartraum-Unterricht im Mentor Portal:
// Das Nachtlabor zeigt die 5 Kernschritte, der Unterricht den ganzen Tagesplan (gleiche Schlüssel, z. B. m1, a5).
// ---------------------------------------------------------------------------
function mxnl_plan() {
	return array(
		'm1' => '🌅 Morgens still aufgewacht und nicht bewegt: Was war gerade?',
		'm2' => '📓 Traum oder Stichwort aufgeschrieben (auch „nichts erinnert“ zählt)',
		't1' => '☀️ Tagsüber Reality Checks gemacht, mit echter Erwartung',
		'a5' => '🌆 Abends Absicht gesetzt: „Heute Nacht erkenne ich, dass ich träume.“',
		'n1' => '🌙 Nachts Wecker fürs Traumfenster gestellt oder beim Aufwachen ein Stichwort notiert',
	);
}
function mxnl_ticks( $uid = 0 ) {
	$uid = (int) ( $uid ?: get_current_user_id() ); $t = get_user_meta( $uid, 'mxnl_tag', true ); $t = is_array( $t ) ? $t : array();
	if ( $uid && ! get_user_meta( $uid, 'mxnl_tag_eins', true ) ) {
		// Einmalig: altes „a1“ (Absicht) heißt jetzt „a5“, und die Häkchen aus dem Klartraum-Unterricht (mxkl_tag) kommen dazu
		foreach ( $t as $d => $l ) { $t[ $d ] = array_values( array_unique( array_map( function ( $k ) { return 'a1' === $k ? 'a5' : $k; }, (array) $l ) ) ); }
		foreach ( (array) get_user_meta( $uid, 'mxkl_tag', true ) as $d => $l ) { if ( is_array( $l ) ) { $t[ $d ] = array_values( array_unique( array_merge( (array) ( $t[ $d ] ?? array() ), $l ) ) ); } }
		ksort( $t ); update_user_meta( $uid, 'mxnl_tag', array_slice( $t, -150, null, true ) ); update_user_meta( $uid, 'mxnl_tag_eins', 1 );
	}
	return $t;
}
function mxnl_ticks_heute() { return array_values( array_intersect( (array) ( mxnl_ticks()[ current_time( 'Y-m-d' ) ] ?? array() ), array_keys( mxnl_plan() ) ) ); } // nur die 5 Kernschritte
// Speichert die Häkchen eines Formulars: nur die dort gezeigten Schritte ändern sich, alle anderen bleiben.
function mxnl_ticks_setzen( $sichtbar, $angehakt ) {
	$t = mxnl_ticks(); $d = current_time( 'Y-m-d' ); $sichtbar = array_map( 'strval', (array) $sichtbar );
	$an = array_intersect( array_map( 'sanitize_key', (array) $angehakt ), $sichtbar );
	$t[ $d ] = array_values( array_unique( array_merge( array_diff( (array) ( $t[ $d ] ?? array() ), $sichtbar ), $an ) ) );
	ksort( $t ); update_user_meta( get_current_user_id(), 'mxnl_tag', array_slice( $t, -150, null, true ) );
}
// Stilles Aufwachen (m1, seit 1.1018.0): „Wie war es heute?“ mit Grund. Nur „Geklappt“ setzt das Häkchen m1 (zählt in Fortschritt, Nachtjournal und
// Klartraum-Training als geübt), „Nicht geklappt“ nimmt es weg und merkt den Grund. In „Mein Tag“ gilt beides als erledigt.
// Speicher: user_meta mxnl_aufw (Tag => array( 'w' => Schlüssel, 'g' => eigener Grund bei „anderer Grund“, 'x' => Stichwort „Was war gerade?“ )).
// Schlüssel => array( Text im Dropdown, kurze Erklärung, Kurzname für Zeile und Überblick )
function mxnl_aufw_wahl() {
	return array(
		'ja' => array( 'Geklappt', 'Ich bin still liegen geblieben und habe nachgespürt, was gerade war. Das zählt, auch wenn nichts da war.', 'Geklappt' ),
		'vergessen' => array( 'Nicht geklappt: vergessen', 'Ich habe beim Aufwachen nicht daran gedacht.', 'vergessen' ),
		'unterbrochen' => array( 'Nicht geklappt: unterbrochen', 'Wecker, Kind, Tier oder jemand anderes hat mich herausgeholt.', 'unterbrochen' ),
		'aufstehen' => array( 'Nicht geklappt: sofort aufstehen müssen', 'Ich musste gleich raus und konnte nicht liegen bleiben.', 'sofort aufstehen müssen' ),
		'eingeschlafen' => array( 'Nicht geklappt: wieder eingeschlafen', 'Beim Stillliegen bin ich wieder weggedämmert.', 'wieder eingeschlafen' ),
		'sonst' => array( 'Nicht geklappt: anderer Grund', 'Schreib kurz dazu, was los war (freiwillig).', 'anderer Grund' ),
	);
}
function mxnl_aufw_alle( $uid ) { $m = get_user_meta( (int) $uid, 'mxnl_aufw', true ); return is_array( $m ) ? $m : array(); }
// Eintrag von heute oder null. „Geklappt“ gilt nur, solange das Häkchen m1 noch steht (wurde es an anderer Stelle wieder weggenommen, ist der Punkt offen).
function mxnl_aufw_heute( $uid ) {
	$tag = current_time( 'Y-m-d' ); $d = mxnl_aufw_alle( $uid )[ $tag ] ?? null; if ( ! is_array( $d ) || ! isset( mxnl_aufw_wahl()[ (string) ( $d['w'] ?? '' ) ] ) ) { return null; }
	if ( 'ja' === $d['w'] && ! in_array( 'm1', (array) ( mxnl_ticks( $uid )[ $tag ] ?? array() ), true ) ) { return null; }
	return $d;
}
// $w = '' löscht den Eintrag von heute
function mxnl_aufw_setzen( $uid, $w, $g = '', $x = '' ) {
	$uid = (int) $uid; $w = (string) $w; if ( '' !== $w && ! isset( mxnl_aufw_wahl()[ $w ] ) ) { return; }
	$tag = current_time( 'Y-m-d' ); $m = mxnl_aufw_alle( $uid );
	if ( '' === $w ) { unset( $m[ $tag ] ); } else {
		$e = array( 'w' => $w ); $g = trim( (string) $g ); $x = trim( (string) $x );
		if ( 'sonst' === $w && '' !== $g ) { $e['g'] = mb_substr( $g, 0, 120 ); }
		if ( 'ja' === $w && '' !== $x ) { $e['x'] = mb_substr( $x, 0, 300 ); }
		$m[ $tag ] = $e;
	}
	krsort( $m ); update_user_meta( $uid, 'mxnl_aufw', array_slice( $m, 0, 400, true ) );
	if ( get_current_user_id() === $uid ) { mxnl_ticks_setzen( array( 'm1' ), 'ja' === $w ? array( 'm1' ) : array() ); }
}
// Eine Zeile für das Nachtjournal („Im Überblick“): wie oft es in den letzten 14 Tagen geklappt hat und der häufigste Grund, wenn nicht. '' = noch nichts eingetragen
function mxnl_aufw_bilanz( $uid, $tage = 14 ) {
	$ab = wp_date( 'Y-m-d', current_time( 'timestamp' ) - ( $tage - 1 ) * DAY_IN_SECONDS ); $t = mxnl_ticks( $uid ); $a = mxnl_aufw_alle( $uid ); $wahl = mxnl_aufw_wahl();
	$ja = 0; $nein = 0; $gr = array();
	foreach ( array_unique( array_merge( array_keys( $t ), array_keys( $a ) ) ) as $d ) {
		if ( (string) $d < $ab ) { continue; } $w = (string) ( $a[ $d ]['w'] ?? '' );
		if ( in_array( 'm1', (array) ( $t[ $d ] ?? array() ), true ) ) { $ja++; }
		elseif ( '' !== $w && 'ja' !== $w && isset( $wahl[ $w ] ) ) { $nein++; $gr[ $w ] = ( $gr[ $w ] ?? 0 ) + 1; }
	}
	if ( ! $ja && ! $nein ) { return ''; }
	$s = '🌅 Stilles Aufwachen, letzte ' . (int) $tage . ' Tage: ' . $ja . ' Mal geklappt';
	if ( $nein ) { arsort( $gr ); $s .= ', ' . $nein . ' Mal nicht (meist ' . $wahl[ (string) array_key_first( $gr ) ][2] . ')'; }
	return $s;
}
function mxnl_post_ok() { if ( ! is_user_logged_in() ) { wp_die( 'Bitte melde dich an.' ); } check_admin_referer( 'mxnl' ); }
add_action( 'admin_post_mxnl_tag', function () {
	mxnl_post_ok(); mxnl_ticks_setzen( array_keys( mxnl_plan() ), (array) ( $_POST['t'] ?? array() ) );
	wp_safe_redirect( add_query_arg( 'ok', '1', mxnl_url() ) ); exit;
} );

// ---------------------------------------------------------------------------
// Traumzeichen
// ---------------------------------------------------------------------------
// Gemeinsame Liste mit Traumjournal und Klartraum-Unterricht (siehe mxtr_zeichen_liste im Traumjournal)
function mxnl_zeichen() {
	if ( function_exists( 'mxtr_zeichen_liste' ) ) { return mxtr_zeichen_liste(); }
	$z = get_user_meta( get_current_user_id(), 'mxnl_zeichen', true ); return is_array( $z ) ? $z : array();
}
function mxnl_zeichen_post() {
	$was = sanitize_key( $_POST['was'] ?? '' );
	$n = mb_substr( sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) ), 0, 60 ); $b = mb_substr( sanitize_textarea_field( wp_unslash( $_POST['note'] ?? '' ) ), 0, 300 );
	if ( function_exists( 'mxtr_zeichen_aendern' ) ) { mxtr_zeichen_aendern( get_current_user_id(), $was, $n, $b, (int) ( $_POST['i'] ?? -1 ) ); }
}
add_action( 'admin_post_mxnl_zeichen', function () {
	mxnl_post_ok(); mxnl_zeichen_post();
	wp_safe_redirect( mxnl_url( 'zeichen' ) ); exit;
} );
function mxnl_traeume( $tage = 70 ) {
	if ( ! function_exists( 'mxtr_t' ) ) { return array(); }
	global $wpdb; $ab = wp_date( 'Y-m-d', current_time( 'timestamp' ) - $tage * DAY_IN_SECONDS );
	$r = $wpdb->get_results( $wpdb->prepare( 'SELECT tag, art, klarheit, text FROM ' . mxtr_t( 'eintrag' ) . ' WHERE user_id=%d AND tag>=%s ORDER BY tag ASC', get_current_user_id(), $ab ) );
	$o = array(); foreach ( (array) $r as $x ) { $o[ $x->tag ] = array( 'art' => $x->art, 'kl' => (int) $x->klarheit, 'tx' => (string) $x->text ); }
	return $o;
}

// ---------------------------------------------------------------------------
// Darstellung
// ---------------------------------------------------------------------------
function mxnl_css() {
	static $f = false; if ( $f ) { return ''; } $f = true;
	return '<style>.mxnl-nav{display:flex;gap:8px;flex-wrap:wrap;margin:0 0 14px;padding:10px;border-radius:20px;background:#efe9ff;border:1px solid #d9cffb}.mxnl-nav a{flex:1 1 auto;text-align:center;padding:10px 14px;border-radius:999px;border:1px solid #cfc4f7;background:#fff;color:#2a1670!important;font-weight:800;font-size:15px;text-decoration:none!important}.mxnl-nav a.on{background:linear-gradient(135deg,#e9cf86,#b88a2e);border-color:#e9cf86;color:#241800!important}@media(max-width:560px){.mxnl-nav{gap:6px;margin:0 0 12px;padding:8px}.mxnl-nav a{flex:1 1 auto;padding:13px 4px!important;font-size:13px!important;line-height:1.1!important;min-height:44px;white-space:normal;text-align:center;display:flex;align-items:center;justify-content:center;box-sizing:border-box}.mxnl-nav a .e{display:none}}'
		. '.mxnl-chk label{display:flex;gap:10px;align-items:flex-start;padding:10px 0;border-top:1px solid #e6e0fa;cursor:pointer;text-align:left}.mxnl-chk label:first-child{border-top:0}.mxnl-chk input{margin-top:3px;width:20px;height:20px;flex:0 0 auto}.mxnl-chk span{line-height:1.4}'
		. '.mxnl-zl{display:flex;justify-content:space-between;gap:10px;align-items:center;padding:9px 0;border-top:1px solid #e6e0fa}.mxnl-zaehl{display:grid;grid-template-columns:1fr 1fr;gap:12px;margin:0 0 14px}@media(max-width:560px){.mxnl-zaehl{grid-template-columns:1fr}}'
		. '.mxnl-w{display:flex;gap:12px;align-items:flex-start}.mxnl-wn{flex:0 0 auto;width:38px;height:38px;border-radius:50%;background:#efe9ff;color:#5b34d1;font-weight:800;display:flex;align-items:center;justify-content:center}.mxnl-w.jetzt .mxnl-wn{background:#5b34d1;color:#fff}.mxnl-w.zu{opacity:.6}'
		. '.mxnl-ue{margin:10px 0 0;padding:12px 14px;border-radius:14px;background:#fdf6df;border-left:5px solid #e0a93a}</style>';
}
function mxnl_nav( $n ) {
	$t = array( 'heute' => '🌙 Heute', 'tools' => '📚 Träume & Deutung' ); $h = '<nav class="mxnl-nav" aria-label="Nachtlabor">';
	$neu = function_exists( 'mxnn_ok' ) && mxnn_ok(); // wer die neue Ansicht hat, bleibt beim Reiter „Heute“ in der bisherigen
	foreach ( $t as $k => $l ) { $p = explode( ' ', $l, 2 ); $h .= '<a class="' . ( $k === $n ? 'on' : '' ) . '" href="' . esc_url( 'heute' === $k && $neu ? add_query_arg( 'alt', '1', mxnl_url( $k ) ) : mxnl_url( $k ) ) . '"><span class="e">' . esc_html( $p[0] ) . '</span> ' . esc_html( $p[1] ) . '</a>'; }
	return $h . '</nav>';
}
// Uhrzeit (Stunde) in der Zeitzone der Person, nicht des Servers
function mxnl_stunde() {
	try { if ( function_exists( 'mxzt_tz' ) ) { return (int) ( new DateTime( 'now', new DateTimeZone( mxzt_tz( get_current_user_id() ) ) ) )->format( 'G' ); } } catch ( Exception $e ) { }
	return (int) current_time( 'G' );
}
// Status für heute: Intention, Entspannen, Traum (haken sich von selbst ab)
function mxnl_status_karte( $uid ) {
	$r = function_exists( 'mxa_nl_ok' ) ? mxa_nl_ok( $uid, true ) : array( 'traum' => false, 'vors' => false ); if ( ! is_array( $r ) ) { $r = array( 'traum' => false, 'vors' => false ); }
	$em = get_user_meta( $uid, 'mxnl_ent', true ); $lokal = function_exists( 'mxco_heute' ) ? mxco_heute( $uid ) : current_time( 'Y-m-d' ); $ent = is_array( $em ) && ( ! empty( $em[ current_time( 'Y-m-d' ) ] ) || ! empty( $em[ $lokal ] ) );
	$zeilen = array(
		'int' => array( '🌙', 'Intention für die Nacht', ! empty( $r['vors'] ), mxnl_url( 'heute' ) . '#traumritual', 'abend' ),
		'ent' => array( '🌀', 'Hypnose', $ent, mxnl_url( 'heute' ) . '#mxnl-ent', 'abend' ),
		'tra' => array( '✍️', 'Traum aufgeschrieben', ! empty( $r['traum'] ), mxnl_url( 'traum' ), 'morgen' ),
	);
	$abend = mxnl_stunde() >= 15; $reihe = $abend ? array( 'int', 'ent', 'tra' ) : array( 'tra', 'int', 'ent' ); $jetzt = false; $h = '';
	foreach ( $reihe as $k ) {
		$z = $zeilen[ $k ]; $dran = ! $z[2] && ! $jetzt && ( ( $abend && 'abend' === $z[4] ) || ( ! $abend && 'morgen' === $z[4] ) ); if ( $dran ) { $jetzt = true; }
		$h .= '<a class="mxnl-sz' . ( $z[2] ? ' ok' : '' ) . ( $dran ? ' dran' : '' ) . '" href="' . esc_url( $z[3] ) . '"><span class="ic">' . $z[0] . '</span><span class="tx">' . esc_html( $z[1] ) . '</span><span class="st">' . ( $z[2] ? '✅' : ( $dran ? 'Jetzt dran' : '○' ) ) . '</span></a>';
	}
	return '<style>.mxnl-st2{padding:0;overflow:hidden;border-radius:18px;background:#f3efff;border:2px solid #cfc3f5;color:#14112b;margin:0 0 14px;box-shadow:none}.mxnl-st2 h3{margin:0;color:#fff;background:#6b46e5;font-size:17px;padding:13px 16px;display:block}.mxnl-st2 h3 .sub{font-size:13px;font-weight:400;color:#e6defc}.mxnl-st2 .mxnl-sr{padding:12px 14px}.mxnl-st2 p{margin:0 0 8px;font-size:13px;color:#5a567a}.mxnl-sr{display:grid;grid-template-columns:repeat(3,1fr);gap:8px}@media(max-width:700px){.mxnl-sr{grid-template-columns:repeat(3,1fr);gap:6px}.mxnl-st2 h3{font-size:16px;padding:11px 14px}.mxnl-st2 .mxnl-sr{padding:10px}.mxnl-st2 .sub{display:none}.mxnl-sz{flex-direction:column;text-align:center;gap:2px;padding:8px 4px;font-size:12.5px;line-height:1.2}.mxnl-sz .ic{font-size:18px}.mxnl-sz .tx{flex:none}.mxnl-sz .st{font-size:12px}}.mxnl-duo{display:grid;grid-template-columns:1fr 1fr;gap:14px;align-items:start;margin:0 0 14px}.mxnl-duo>.mxk-card,.mxnl-duo .mxk-card{margin:0}@media(max-width:860px){.mxnl-duo{grid-template-columns:1fr}}.mxnl-sz{display:flex;align-items:center;gap:8px;padding:8px 11px;margin:0;border-radius:12px;background:#fff;border:1.5px solid #e3defa;color:#2a1670!important;text-decoration:none!important;font-weight:700}.mxnl-sz .tx{flex:1}.mxnl-sz .st{font-size:13.5px;opacity:.9}.mxnl-sz.ok{background:#eaf7ee;border-color:#b6e0c7}.mxnl-sz.dran{background:#fff;border-color:#6b46e5;box-shadow:0 0 0 2px rgba(107,70,229,.18)}.mxnl-sz.dran .st{font-weight:800;opacity:1;color:#4b2fd0}</style>'
		. '<div class="mxk-card mxnl-i mxnl-st2"><h3>🌙 Dein Nachtlabor heute <span class="sub">· abends Intention und Entspannen, morgens Traum</span></h3><div class="mxnl-sr">' . $h . '</div></div>';
}
// Intention-Karte für Heute: nur Setzen, der Verlauf und die Auswertung wohnen in der Auswertung
function mxnl_intention_karte( $uid ) {
	if ( ! function_exists( 'mxtr_vorsatz_html' ) ) { return ''; } $GLOBALS['mxtr_ohne_verlauf'] = 1; $h = mxtr_vorsatz_html( $uid ); unset( $GLOBALS['mxtr_ohne_verlauf'] ); return $h;
}
function mxnl_training_html( $offen = 'entspannen' ) {
	$offen = 'entspannen';
	$kacheln = array( 'entspannen' => array( '🌀', 'Hypnose', 'Praxis: abends trainieren, tagsüber üben', '#4b2fd0', mxnl_entspannen_html() ) );
	$h = '<style>.mxnl-tk{display:grid;grid-template-columns:1fr 1fr;gap:12px;margin:0 0 14px}.mxnl-tk button{display:flex;flex-direction:column;align-items:flex-start;gap:4px;text-align:left;width:100%;padding:16px;border-radius:18px;border:3px solid var(--c)!important;background:#fff!important;color:#14112b!important;cursor:pointer;box-shadow:none!important;font:inherit;min-height:0}.mxnl-tk button .i{font-size:26px;line-height:1}.mxnl-tk button b{font-size:18px}.mxnl-tk button small{font-size:13.5px;opacity:.8;line-height:1.3}.mxnl-tk button.on{background:var(--c)!important;color:#fff!important}.mxnl-tp[hidden]{display:none}@media(max-width:560px){.mxnl-tk{gap:8px}.mxnl-tk button{padding:12px}.mxnl-tk button b{font-size:16px}.mxnl-tk button small{font-size:12.5px}}</style><div class="mxnl-tk" id="mxnl-tk">';
	foreach ( $kacheln as $k => $x ) { $h .= '<button type="button" data-k="' . $k . '" style="--c:' . $x[3] . '" class="' . ( $k === $offen ? 'on' : '' ) . '"><span class="i">' . $x[0] . '</span><b>' . esc_html( $x[1] ) . '</b><small>' . esc_html( $x[2] ) . '</small></button>'; }
	$h .= '</div>';
	foreach ( $kacheln as $k => $x ) { $h .= '<div class="mxnl-tp" id="mxnl-tp-' . $k . '"' . ( $k === $offen ? '' : ' hidden' ) . '>' . $x[4] . '</div>'; }
	$h .= '<script>(function(){var t=document.getElementById("mxnl-tk");if(!t)return;t.addEventListener("click",function(e){var b=e.target.closest("button[data-k]");if(!b)return;var on=b.classList.contains("on");t.querySelectorAll("button").forEach(function(x){var k=x.getAttribute("data-k"),p=document.getElementById("mxnl-tp-"+k),show=x===b&&!on;x.classList.toggle("on",show);if(p)p.hidden=!show})})})();</script>';
	return $h;
}
// Klartraum (Knopf im Reality-Check-Zaehler) traegt den Tag auch im Traumjournal als Klartraum ein
add_action( 'mxz_klartraum_moment', function ( $uid, $tag ) {
	if ( ! function_exists( 'mxtr_t' ) ) { return; }
	global $wpdb; $n = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . mxtr_t( 'seq' ) . " WHERE user_id=%d AND tag=%s AND art='klar'", $uid, $tag ) );
	if ( ! $n ) { mxtr_seq_add( $uid, $tag, array( 'art' => 'klar' ) ); }
	if ( function_exists( 'mxcb_pruefe' ) ) { mxcb_pruefe( $uid ); }
}, 10, 2 );
function mxnl_zaehler_karte( $slug, $icon, $schlank = false ) {
	if ( ! function_exists( 'mxz_c' ) ) { return ''; }
	$c = mxz_c( $slug ); if ( ! $c ) { return ''; }
	$s = mxz_stand( get_current_user_id(), $c ); $zur = home_url( add_query_arg( null, null ) );
	$h = '<div class="mxk-card mxnl-zk"><div class="mxnl-zh" style="display:flex;gap:12px;align-items:center"><div class="mxnl-zi" style="font-size:26px;line-height:1">' . $icon . '</div><div><b style="font-size:16px">' . esc_html( $c['titel'] ) . ': heute ' . esc_html( $s['heute_txt'] ) . '</b><br><span class="mxk-small mxnl-st">' . (int) $s['woche'] . ' in 7 Tagen · ' . (int) $s['serie'] . ' Tage in Folge · ' . (int) $s['gesamt'] . ' insgesamt</span>' . ( 'reality' === $slug && ! $schlank ? mxnl_klar_zeile() : '' ) . '</div></div><div class="mxnl-zb" style="display:flex;gap:8px;flex-wrap:wrap;margin-top:8px">';
	$h .= mxz_form( 'mxz_plus', $c, 'austritte' === $slug ? 'Versuch, hat nicht geklappt' : ( $schlank ? '+1' : $c['knopf'] ), 'mxk-btn', array( 'art' => 'a', 'zurueck' => $zur ) );
	if ( '' !== $c['knopf2'] && ! $schlank ) { $h .= mxz_form( 'mxz_plus', $c, 'austritte' === $slug ? 'Versuch, hat geklappt' : $c['knopf2'], 'mxk-btn mxk-btn2', array( 'art' => 'b', 'zurueck' => $zur ) ); }
	if ( 'reality' === $slug && ! $schlank ) { foreach ( array_slice( mxnl_klar_arten(), 1, null, true ) as $a => $t ) { $h .= mxz_form( 'mxz_plus', $c, $t[0], 'mxk-btn mxk-btn2 mxnl-mini', array( 'art' => $a, 'zurueck' => $zur ) ); } }
	if ( $schlank ) { return $h . '</div></div>'; }
	return $h . '</div><p class="mxk-small mxnl-lk" style="margin:6px 0 0"><a href="' . esc_url( mxz_url( $c ) ) . '">So geht das und alle Zahlen</a></p></div>';
}

// Klartraum-Momente: eigene Karte (getrennt vom Reality Check) mit drei Mini-Buttons
function mxnl_klar_arten() { return array( 'b' => array( 'Klartraum', 'Klarträume', 'Klartraum' ), 'p' => array( 'Präluzid', 'Präluzid', 'Präluzid (kurz davor)' ), 'z' => array( 'Traumzeichen', 'Traumzeichen', 'Traumzeichen aufgetaucht, aber nicht luzid geworden' ) ); }
function mxnl_klar_summen( $uid, $tage = 7 ) {
	$o = array( 'b' => 0, 'p' => 0, 'z' => 0 ); if ( ! function_exists( 'mxz_summen' ) ) { return $o; }
	$von = wp_date( 'Y-m-d', current_time( 'timestamp' ) - ( $tage - 1 ) * DAY_IN_SECONDS );
	foreach ( $o as $a => $x ) { $o[ $a ] = array_sum( mxz_summen( $uid, 'reality', $a, $von ) ); }
	return $o;
}
function mxnl_klar_zeile() {
	$n = mxnl_klar_summen( get_current_user_id() ); $teil = array(); if ( $n['p'] ) { $teil[] = $n['p'] . ' präluzid'; } if ( $n['z'] ) { $teil[] = $n['z'] . ' Traumzeichen'; }
	return '<span class="mxk-small mxnl-klz" style="display:block;margin-top:4px">✨ ' . (int) $n['b'] . ' ' . ( 1 === $n['b'] ? 'Klartraum' : 'Klarträume' ) . ' in 7 Tagen' . ( $teil ? ' · ' . esc_html( implode( ' · ', $teil ) ) : '' ) . '</span>';
}
// Luna bekommt die drei Ereignisarten
add_filter( 'mxkt_system_extra', function ( $s ) {
	$u = get_current_user_id(); if ( ! $u ) { return $s; }
	$a = mxnl_klar_summen( $u, 7 ); $b = mxnl_klar_summen( $u, 30 ); if ( ! array_sum( $b ) ) { return $s; }
	return $s . "\nIhre Traumereignisse aus dem Zähler (sie tippt sie nach dem Aufwachen ein): letzte 7 Tage: " . $a['b'] . ' Klarträume, ' . $a['p'] . ' präluzid (kurz davor), ' . $a['z'] . ' Mal ein Traumzeichen ist aufgetaucht, ohne dass sie luzid wurde. Letzte 30 Tage: ' . $b['b'] . ' / ' . $b['p'] . ' / ' . $b['z'] . ". Nutze das: Traumzeichen ohne Luzidität und präluzide Träume zeigen, dass die Methode greift und nur der letzte Schritt fehlt.\n";
}, 10, 1 );
/** Reiter Traumjournal: Formular fuer den neuen Eintrag (darunter die heutigen Eintraege). */
/** Traumjournal: einheitliche Optik wie "Heute" – jeder Bereich mit farbigem Kopfbalken, gleich große Kacheln, saubere Reihen (App, Handy, Desktop). */
function mxnl_traum_css() {
	static $f = false; if ( $f ) { return ''; } $f = true;
	$p = '#mxnl-panel ';
	// Karten mit Kopfbalken: Neuer Eintrag (violett), Heute eingetragen (grün)
	$k = $p . '#traumschnell,' . $p . '#traumform,' . $p . '#traumheute';
	return '<style>'
		. $k . '{padding:0!important;overflow:hidden;border-radius:18px!important;margin:0 0 14px!important;border:2px solid var(--c)!important;background:#fff}'
		. $p . '#traumschnell,' . $p . '#traumform{--c:#4b2fd0}' . $p . '#traumheute{--c:#0f8a7a}'
		. $p . '#traumschnell>h3,' . $p . '#traumform>h3,' . $p . '#traumheute>h3{margin:0!important;padding:11px 14px!important;background:var(--c);color:#fff!important;font-size:17px;line-height:1.25}'
		. $p . '#traumschnell>*:not(h3),' . $p . '#traumform>*:not(h3),' . $p . '#traumheute>*:not(h3){margin-left:14px!important;margin-right:14px!important}'
		. $p . '#traumschnell>h3+*,' . $p . '#traumform>h3+*,' . $p . '#traumheute>h3+*{margin-top:12px!important}'
		. $p . '#traumschnell>*:last-child,' . $p . '#traumform>*:last-child,' . $p . '#traumheute>*:last-child{margin-bottom:14px!important}'
		. $p . '.mxtr-priv{margin:0 0 10px!important}'
		// Eingabefelder: gleiche Höhe in einer Reihe
		. $p . '.mxtr-dz input,' . $p . '.mxtr-dz select{height:46px;line-height:1.2}'
		. $p . '.mxtr-dz input,' . $p . '.mxtr-dz select{-webkit-appearance:none;appearance:none;display:block;width:100%!important;min-width:0!important;max-width:100%!important;box-sizing:border-box!important;margin:0!important;background-color:#fff!important;border:1px solid #cfc3f5!important;border-radius:12px!important;color:#14112b!important}'
		. $p . '.mxtr-dz input[type=date],' . $p . '.mxtr-dz input[type=time]{min-height:46px;text-align:left;-webkit-min-logical-width:0}'
		. $p . '.mxtr-dz input::-webkit-date-and-time-value{text-align:left;min-height:1.2em}'
		. $p . '.mxtr-bt .mxk-btn{min-height:46px!important;display:flex;align-items:center;justify-content:center}'
		// Heute eingetragen: Einträge als gleich gestaltete, ruhige Kacheln
		. $p . '#traumheute .mxco-entry{margin:0 0 10px!important;border-radius:14px;box-shadow:none}'
		// Alle Träume: Filter als gleich große Kacheln, Karten gleich hoch
		. $p . '.mxtj-kt{display:grid!important;grid-template-columns:repeat(4,minmax(0,1fr));gap:8px}'
		. $p . '.mxtj .mxtj-kt button{display:flex;align-items:center;justify-content:center;gap:2px;flex-wrap:wrap;min-height:46px;padding:6px 8px;text-align:center;line-height:1.2;white-space:normal}'
		. $p . '.mxtj .mxtj-fl select{height:46px}'
		. $p . '.mxtj .mxtj-c,' . $p . '.mxtj .mxtj-c:hover,' . $p . '.mxtj .mxtj-c:focus{height:172px;min-height:172px}'
		. $p . '.mxtj-c3{flex:1 1 auto;min-height:0;-webkit-line-clamp:3!important}'
		. $p . '.mxtj-c4{margin-top:auto;flex-wrap:nowrap;overflow:hidden;min-height:22px}'
		. $p . '.mxtj-c1,' . $p . '.mxtj-c2{white-space:nowrap;overflow:hidden;text-overflow:ellipsis}'
		. '@media(max-width:700px){' . $p . '.mxtj-kt{grid-template-columns:1fr 1fr}}'
		// Desktop: Liste und Leseansicht gleich hoch nebeneinander, die Liste scrollt in sich (keine endlose Seite mit leerer rechter Hälfte)
		. '@media(min-width:980px){' . $p . '.mxtj-grid{align-items:stretch}' . $p . '.mxtj-res{height:min(76vh,860px);overflow-y:auto;padding:2px 6px 2px 2px}' . $p . '.mxtj .mxtj-rd,' . $p . '.mxtj .mxtj-rd.on{position:static;height:min(76vh,860px);max-height:none}}'
		// Nichts darf über den Rand laufen (Liste, Gruppen, Karten); Handy: Karten so hoch wie ihr Text
		. $p . '.mxtj,' . $p . '.mxtj-grid,' . $p . '.mxtj-res,' . $p . '.mxtj-cards,' . $p . '.mxco-grp{min-width:0;max-width:100%}' . $p . '.mxtj-res{overflow-x:hidden}'
		. $p . '.mxtj .mxtj-row{min-width:0;max-width:100%}' . $p . '.mxtj-r1,' . $p . '.mxtj-r2{display:block;min-width:0;max-width:100%;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}'
		. $p . '.mxtj .mxco-grp summary{min-width:0}' . $p . '.mxtj .mxco-grp details>details,' . $p . '.mxtj .mxco-grp details>.mxk-card,' . $p . '.mxtj .mxco-grp details>button{margin-left:0}'
		. '@media(max-width:979px){' . $p . '.mxtj .mxtj-c,' . $p . '.mxtj .mxtj-c:hover,' . $p . '.mxtj .mxtj-c:focus{height:auto;min-height:0}' . $p . '.mxtj-c3{flex:none}' . $p . '.mxtj-c4{margin-top:2px}}'
		// Wochenrückblick: Vorschläge als gleich große Kacheln (2 Spalten, Handy 1 Spalte), Auswahlfelder in einer Reihe
		. $p . '.mxnl-rbc{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px;margin:0 0 10px}'
		. $p . '.mxnl-rbf,' . $p . '.mxnl-rbd,' . $p . '.mxnl-rbd>div{min-width:0;max-width:100%}' . $p . '.mxnl-rbf *{box-sizing:border-box}' . $p . '.mxnl-rbf textarea,' . $p . '.mxnl-rbf select{width:100%!important;max-width:100%}' . $p . '.mxnl-rbc>*{min-width:0}' . $p . '.mxnl-rbc button{box-sizing:border-box;max-width:100%;white-space:normal;overflow-wrap:anywhere;width:100%;min-height:54px;display:flex;align-items:center;justify-content:center;text-align:center;border-radius:14px;padding:8px 10px}'
		. $p . '.mxnl-rbd{margin:0 0 10px}' . $p . '.mxnl-rbs{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px;margin:0 0 6px}' . $p . '.mxnl-rbs select{height:46px;margin:0}'
		. '@media(max-width:700px){' . $p . '.mxnl-rbc,' . $p . '.mxnl-rbs{grid-template-columns:1fr}}'
		// Träume importieren: gleicher Kopfbalken wie die anderen Bereiche
		. $p . '#mxti{padding:0!important;overflow:hidden;border-radius:18px!important;border:2px solid #0369a1!important;margin:16px 0!important;background:#f1f8fd}'
		. $p . '#mxti>summary{margin:0!important;padding:0!important;background:#f1f8fd;color:#fff;font-size:17px!important;font-weight:700!important;list-style:none;cursor:pointer}#mxnl-panel #mxti .mxti-t{display:flex;align-items:center;justify-content:space-between;padding:13px 16px;background:#0369a1}#mxnl-panel #mxti .mxti-pf{font-style:normal;font-size:20px;line-height:1;transition:transform .2s}#mxnl-panel #mxti[open] .mxti-pf{transform:rotate(180deg)}#mxnl-panel #mxti .mxti-h{display:block;padding:10px 16px;font-size:13.5px;font-weight:400;color:#075985}#mxnl-panel #mxti[open] .mxti-h{display:none}#mxnl-panel #mxti>summary::-webkit-details-marker{display:none}'
		. $p . '#mxti>div{margin-top:0!important;padding:14px 14px 6px}'
		// Erinnerung und Export: zwei gleich große Knöpfe
		. $p . '.mxbo-sec.s-ein .mxbd-aktionen{display:grid;grid-template-columns:1fr 1fr;gap:8px}' . $p . '.mxbo-sec.s-ein .mxbd-aktionen form{margin:0}' . $p . '.mxbo-sec.s-ein .mxbd-aktionen .mxk-btn{width:100%;min-height:46px;display:flex;align-items:center;justify-content:center}'
		. '</style>';
}
function mxnl_heute() {
	$u = get_current_user_id();
	// Weckzeiten: dritte Karte der Reihe, gleiche Höhe und Form wie Intention und Traumzeichen
	$wecker = '<div class="mxk-card"><div class="wk-h"><h3 style="margin:0">⏰ Wecker-Plan</h3><label class="mxk-small" for="mxnl-bett" style="display:flex;align-items:center;gap:8px;margin:0">Bett um <input type="time" id="mxnl-bett" value="23:00" style="width:auto;box-sizing:border-box;padding:6px 8px;border-radius:10px;border:1px solid #b9a6f5;font:inherit;font-size:16px"></label></div><div id="mxnl-wz" style="display:grid;grid-template-columns:repeat(3,1fr);gap:8px;text-align:center"></div></div>'
		. '<script>(function(){var i=document.getElementById("mxnl-bett"),o=document.getElementById("mxnl-wz");if(!i||!o)return;function p(n){return(n<10?"0":"")+n}function r(){var v=i.value.split(":");if(v.length<2){o.textContent="";return}var m=parseInt(v[0],10)*60+parseInt(v[1],10)+15,t=[[4.5,"3 Zyklen"],[6,"4 Zyklen"],[7.5,"5 Zyklen"]],h=[];t.forEach(function(x){var u=(m+x[0]*60)%1440;h.push("<div style=\\"background:#f3efff;border-radius:12px;padding:8px 4px\\"><b style=\\"font-size:17px\\">"+p(Math.floor(u/60))+":"+p(Math.round(u%60)%60)+"</b><br><span class=\\"mxk-small\\">"+x[1]+"</span></div>")});o.innerHTML=h.join("")}i.addEventListener("input",r);r()})();</script>';
	return mxnl_status_karte( $u ) . '<style>.mxnl-trio{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px;align-items:stretch;margin:0 0 14px}.mxnl-trio>.mxk-card:first-child{grid-row:1/span 2}.mxnl-trio>.mxk-card{margin:0;padding:14px 16px;box-sizing:border-box}.mxnl-trio>.mxk-card{padding:0!important;overflow:hidden;border:2px solid var(--c)!important}.mxnl-trio>.mxk-card:nth-of-type(1){--c:#4b2fd0}.mxnl-trio>.mxk-card:nth-of-type(2){--c:#0f8a7a}.mxnl-trio>.mxk-card:nth-of-type(3){--c:#c2417d}.mxnl-trio>.mxk-card>h3:first-child,.mxnl-trio>.mxk-card>.wk-h{margin:0!important;padding:11px 14px!important;background:var(--c);color:#fff!important;font-size:17px;line-height:1.25;display:flex;align-items:center;justify-content:space-between;gap:10px}.mxnl-trio>.mxk-card>h3:first-child{justify-content:flex-start!important;display:block!important}.mxnl-trio>.mxk-card>.wk-h h3{margin:0;color:#fff!important;font-size:17px}.mxnl-trio>.mxk-card>.wk-h label{color:#fff!important;margin:0}.mxnl-trio>.mxk-card>*:not(h3:first-child):not(.wk-h):not(style){margin-left:14px!important;margin-right:14px!important}.mxnl-trio>.mxk-card>*:nth-child(2){margin-top:12px!important}.mxnl-trio>.mxk-card>*:last-child{margin-bottom:14px!important}.mxnl-trio .mxtr-sum{padding:10px 12px!important;font-size:15px!important}@media(max-width:760px){.mxnl-trio{grid-template-columns:1fr;gap:10px}.mxnl-trio>.mxk-card:first-child{grid-row:auto}}.mxnl-trio>#mxnl-ent{--c:#0e7490;grid-column:1/-1}.mxnl-entb{display:grid;grid-template-columns:1fr 1fr;gap:10px}.mxnl-entb a.mxk-btn,.mxnl-entb a.mxk-btn:hover,.mxnl-entb a.mxk-btn:focus{background:#fff!important;color:#4b2fd0!important;border:1.5px solid #cfc3f5!important;box-shadow:none!important;font-size:14.5px;font-weight:700;border-radius:14px;display:flex;align-items:center;justify-content:center;min-height:40px;margin:0;text-align:center;text-decoration:none;box-sizing:border-box}.mxtr-sq:only-child>label{display:none}@media(max-width:600px){#mxnl-panel .mxk-card{padding:12px!important;margin-bottom:10px!important;border-radius:16px}#mxnl-panel .mxnl-trio>.mxk-card{padding:0!important;margin-bottom:0!important}#mxnl-panel .mxtr-sn h3{font-size:17px;margin:0 0 6px}#mxnl-panel .mxtr-sq textarea{min-height:84px!important;height:84px;font-size:16px}#mxnl-panel .mxtr-nachtint{padding:8px 10px!important;margin:0 0 8px!important}#mxnl-panel .mxtr-sqadd{padding:6px 12px;font-size:13.5px}#mxnl-panel .mxtr-bt .mxk-btn{padding:10px 6px!important;font-size:14.5px!important}#mxnl-panel .mxtr-tl{gap:6px;margin:10px 0 6px}#mxnl-panel .mxtr-tl .mxtr-tb{padding:6px 2px;font-size:12px}#mxnl-panel .mxnl-trio>.mxk-card>h3:first-child,#mxnl-panel .mxnl-trio>.mxk-card>.wk-h{padding:9px 12px!important;font-size:16px}#mxnl-panel .mxtr-rit .mxk-small{font-size:13px}#mxnl-panel #mxnl-wz b{font-size:15px!important}}</style><div class="mxnl-trio">' . mxnl_intention_karte( $u ) . mxnl_zeichen_html() . $wecker . mxnl_ent_karte( $u ) . '</div>';
}
function mxnl_zeichen_html() {
	$z = mxnl_zeichen(); $tr = mxnl_traeume( 400 ); $post = esc_url( admin_url( 'admin-post.php' ) ); $nonce = wp_nonce_field( 'mxnl', '_wpnonce', true, false );
	$h = '<style>.mxnl-zc{display:flex;flex-wrap:wrap;gap:6px;margin:10px 0 0}.mxnl-zc form{margin:0}.mxnl-zc span.c{display:inline-flex;align-items:center;gap:6px;padding:4px 6px 4px 12px;border-radius:999px;background:#e8f6f3;border:1px solid #9fd8cd;color:#0b5c50;font-weight:700;font-size:15px}.mxnl-zc button{border:0;background:#fff;color:#0b5c50;width:24px;height:24px;border-radius:50%;font-size:15px;line-height:1;cursor:pointer;padding:0;min-height:0;box-shadow:none}</style>';
	$h .= '<div class="mxk-card"><h3 style="margin:0 0 8px">🗝 Meine Traumzeichen</h3>'
		. '<form method="post" action="' . $post . '" style="display:flex;gap:6px;flex-wrap:wrap"><input type="hidden" name="action" value="mxnl_zeichen"><input type="hidden" name="was" value="add">' . $nonce
		. '<input type="text" id="mxnl-zn" name="name" maxlength="60" placeholder="Neues Traumzeichen, z. B. Wasser, Treppe" aria-label="Neues Traumzeichen" style="flex:1 1 180px;min-width:0"><button class="mxk-btn" style="padding:9px 16px;min-height:0">Hinzufügen</button></form>';
	if ( $z ) {
		$h .= '<div class="mxnl-zc">';
		foreach ( $z as $i => $x ) {
			$n = 0; foreach ( $tr as $e ) { if ( '' !== $x['n'] && false !== mb_stripos( $e['tx'], $x['n'] ) ) { $n++; } }
			$h .= '<form method="post" action="' . $post . '"><input type="hidden" name="action" value="mxnl_zeichen"><input type="hidden" name="was" value="del"><input type="hidden" name="i" value="' . (int) $i . '">' . $nonce . '<span class="c" title="' . esc_attr( 'in ' . $n . ( 1 === $n ? ' Traum' : ' Träumen' ) . ( '' !== $x['b'] ? ' · ' . $x['b'] : '' ) ) . '">' . esc_html( $x['n'] ) . '<button type="submit" aria-label="' . esc_attr( $x['n'] ) . ' entfernen">×</button></span></form>';
		}
		$h .= '</div>';
	}
	return $h . '</div>';
}
// Die 28-Tage-Kurve als Karte (auch im Klartraum-Unterricht im Mentor Portal), Quelle: Traumjournal
function mxnl_kurve_karte( $tr = null, $roh = false ) {
	if ( null === $tr ) { $tr = mxnl_traeume( 70 ); } $heute = current_time( 'timestamp' ); $tage = array();
	for ( $i = 55; $i >= 0; $i-- ) { $tage[] = wp_date( 'Y-m-d', $heute - $i * DAY_IN_SECONDS ); }
	$rec = array(); $kl = array(); foreach ( $tage as $d ) { $e = $tr[ $d ] ?? null; $rec[ $d ] = $e && 'nichts' !== $e['art'] ? 1 : 0; $kl[ $d ] = $e && 'klar' === $e['art'] ? 1 : 0; }
	$z28 = array_slice( $tage, -28 ); $v28 = array_slice( $tage, 0, 28 );
	$r28 = array_sum( array_intersect_key( $rec, array_flip( $z28 ) ) ); $rv = array_sum( array_intersect_key( $rec, array_flip( $v28 ) ) );
	$k28 = array_sum( array_intersect_key( $kl, array_flip( $z28 ) ) );
	$w = 560; $hh = 150; $bw = $w / 28; $svg = '<svg viewBox="0 0 ' . $w . ' ' . ( $hh + 22 ) . '" width="100%" role="img" aria-label="Traumerinnerung und Klarträume der letzten 28 Tage" style="max-width:640px"><line x1="0" y1="' . $hh . '" x2="' . $w . '" y2="' . $hh . '" stroke="#b9a6f5" stroke-width="1"/>';
	$pts = array();
	foreach ( $z28 as $i => $d ) {
		$e = $tr[ $d ] ?? null; $x = $i * $bw; $kg = $e && 'nichts' !== $e['art'] ? max( 1, (int) $e['kl'] ) : 0; $bh = round( $kg / 5 * ( $hh - 20 ) );
		if ( $e && 'nichts' !== $e['art'] ) { $svg .= '<rect x="' . round( $x + 3, 1 ) . '" y="' . ( $hh - $bh ) . '" width="' . round( $bw - 6, 1 ) . '" height="' . $bh . '" rx="4" fill="' . ( $kl[ $d ] ? '#e5b93c' : '#7c4dff' ) . '"/>'; }
		else { $svg .= '<rect x="' . round( $x + 3, 1 ) . '" y="' . ( $hh - 4 ) . '" width="' . round( $bw - 6, 1 ) . '" height="4" rx="2" fill="#d9d2f5"/>'; }
		if ( $kl[ $d ] ) { $svg .= '<text x="' . round( $x + $bw / 2, 1 ) . '" y="' . ( $hh - $bh - 4 ) . '" font-size="13" text-anchor="middle">★</text>'; }
		$von = max( 0, $i - 6 ); $s = 0; $n = 0; for ( $j = $von; $j <= $i; $j++ ) { $s += $rec[ $z28[ $j ] ]; $n++; }
		$pts[] = round( $x + $bw / 2, 1 ) . ',' . round( $hh - ( $s / max( 1, $n ) ) * ( $hh - 20 ), 1 );
	}
	$svg .= '<polyline points="' . implode( ' ', $pts ) . '" fill="none" stroke="#d03a38" stroke-width="2.5" stroke-linejoin="round"/><text x="0" y="' . ( $hh + 16 ) . '" font-size="11" fill="#5a567a">vor 28 Tagen</text><text x="' . $w . '" y="' . ( $hh + 16 ) . '" font-size="11" fill="#5a567a" text-anchor="end">heute</text></svg>';
	$vgl = $r28 > $rv ? 'Das sind mehr als in den 28 Tagen davor (' . $rv . ').' : ( $r28 < $rv ? 'In den 28 Tagen davor waren es ' . $rv . '.' : 'Genauso viele wie in den 28 Tagen davor.' );
	$ko = $roh ? '' : '<div class="mxk-card"><h3>📈 Deine Traumkurve</h3>'; $kc = $roh ? '' : '</div>';
	return $ko . '<p class="mxnl-s">Letzte 28 Tage: Traum erinnert an <b>' . (int) $r28 . ' Tagen</b>. ' . esc_html( $vgl ) . ' Klarträume: <b>' . (int) $k28 . '</b>.</p>' . $svg
		. '<p class="mxk-small" style="margin:6px 0 0">Lila Säulen: Klarheit des Traums (1 bis 5) · Gold mit ★: Klartraum · graue Striche: nichts erinnert oder nichts eingetragen · rote Linie: Anteil der Tage mit Traum in den letzten 7 Tagen. Alles stammt aus deinem Traumprotokoll.</p>' . $kc;
}
// Alle Intentionen, die je gesetzt wurden: kompakt, neueste zuerst, nach Art der Intention auswählbar.
// Das Filtern läuft im Browser (Auswahlfeld .mxnl-ifs, Skript in mxnl_kurve_html), darum gilt es für App, Handy-Browser und Desktop gleich.
function mxnl_intentionen_liste( $alle ) {
	$alle = array_values( (array) $alle ); if ( ! $alle ) { return ''; }
	$typen = function_exists( 'mxtr_vtypen' ) ? mxtr_vtypen() : array(); $arten = function_exists( 'mxtr_arten' ) ? mxtr_arten() : array();
	$post = esc_url( admin_url( 'admin-post.php' ) ); $nonce = wp_create_nonce( 'mxtr_vloeschen' );
	$cnt = array(); foreach ( $alle as $v ) { $cnt[ $v->art ] = ( $cnt[ $v->art ] ?? 0 ) + 1; }
	$opt = '<option value="">Alle Arten (' . count( $alle ) . ')</option>';
	foreach ( $typen as $k => $l ) { if ( ! empty( $cnt[ $k ] ) ) { $opt .= '<option value="' . esc_attr( $k ) . '">' . esc_html( $l ) . ' (' . (int) $cnt[ $k ] . ')</option>'; } }
	foreach ( $cnt as $k => $n ) { if ( ! isset( $typen[ $k ] ) ) { $opt .= '<option value="' . esc_attr( $k ) . '">' . esc_html( $k ) . ' (' . (int) $n . ')</option>'; } }
	$zeilen = '';
	foreach ( $alle as $v ) {
		$ic = null === $v->erfolg ? '<span class="ic" title="noch kein Eintrag am Morgen danach">&#9711;</span>' : ( $v->erfolg ? '<span class="ic ok" title="hat geklappt">&#10003;</span>' : '<span class="ic" title="diesmal nicht">&#8211;</span>' );
		$res = null === $v->erfolg ? 'offen' : ( $v->folge ? (string) ( $arten[ $v->folge ] ?? '' ) : '' );
		$zeilen .= '<div class="mxnl-ir" data-art="' . esc_attr( $v->art ) . '">' . $ic
			. '<span class="kopf"><b>' . esc_html( date_i18n( 'j.n.y', strtotime( $v->tag ) ) ) . '</b> · ' . esc_html( $typen[ $v->art ] ?? $v->art ) . '</span>'
			. '<span class="res">' . ( '' !== $res ? '→ ' . esc_html( $res ) : '' ) . '</span>'
			. '<span class="txt">„' . esc_html( $v->text ) . '“</span>'
			. '<form method="post" action="' . $post . '" onsubmit="return confirm(\'Intention löschen?\')"><input type="hidden" name="action" value="mxtr_vloeschen"><input type="hidden" name="datum" value="' . esc_attr( $v->tag ) . '"><input type="hidden" name="_wpnonce" value="' . esc_attr( $nonce ) . '"><button type="submit" aria-label="Intention löschen" title="Löschen">×</button></form></div>';
	}
	$css = '<style>.mxnl-ifs{display:block;width:100%;box-sizing:border-box;margin:0 0 8px;padding:10px 12px;border-radius:12px;border:1px solid var(--c2);background:#fff;color:#14112b;font:inherit;font-size:16px;font-weight:700}'
		. '.mxnl-il{max-height:440px;overflow-y:auto;-webkit-overflow-scrolling:touch;background:#fff;border:1px solid var(--c2);border-radius:14px;padding:0 12px;margin:0 0 6px}'
		. '.mxnl-ir{display:grid;grid-template-columns:20px minmax(0,1fr) auto;gap:1px 8px;align-items:baseline;padding:9px 0;border-bottom:1px solid #ece8fb}.mxnl-ir[hidden]{display:none}'
		. '.mxnl-ir .ic{grid-row:1/span 2;text-align:center;font-weight:800;color:#8a7fb5}.mxnl-ir .ic.ok{color:#1a9d5a}.mxnl-ir .kopf{font-size:14px;color:#2a1670}.mxnl-ir .res{font-size:13px;color:#5a567a;text-align:right}'
		. '.mxnl-ir .txt{grid-column:2;font-size:15px;line-height:1.35;color:#14112b;word-break:break-word}.mxnl-ir form{grid-column:3;grid-row:2;margin:0;justify-self:end}'
		. '.mxnl-ir form button{width:28px;height:28px;min-height:0!important;padding:0!important;border:0!important;background:transparent!important;color:#8a7fb5!important;font-size:18px;line-height:1;box-shadow:none!important;cursor:pointer}</style>';
	return $css . '<div class="mxnl-iwrap"><h4>Alle Intentionen <small style="font-weight:400">· unabhängig vom Zeitraum</small></h4><select class="mxnl-ifs" aria-label="Intentionen nach Art auswählen">' . $opt . '</select><div class="mxnl-il">' . $zeilen . '</div><p class="mxk-small" style="margin:0 0 10px">&#10003; geklappt · &#8211; diesmal nicht · &#9711; noch offen</p></div>';
}
// Kurze, einheitliche Namen der Traumarten für Auswertungen (ohne Klammerzusätze)
function mxnl_art_kurz( $k, $nm ) {
	$m = array( 'praeluzid' => 'Präluzider Traum', 'astral' => 'Astralreise', 'hypno' => 'Hypnagoger Zustand', 'nichts' => 'Nichts erinnert' );
	return $m[ $k ] ?? (string) $nm;
}
// Kurzer Name einer abgehakten Übung: Kernschritte mit festem Kurznamen, sonst der Anfang der Beschreibung
function mxnl_uebung_name( $k, $l ) {
	$kn = function_exists( 'mxnn_plan_kurz' ) ? mxnn_plan_kurz() : array();
	if ( isset( $kn[ $k ] ) ) { return $kn[ $k ][0] . ' ' . $kn[ $k ][1]; }
	$t = preg_split( '/[:(,]/u', (string) $l ); $t = trim( (string) $t[0] );
	return function_exists( 'mb_strimwidth' ) ? mb_strimwidth( $t, 0, 36, '…' ) : $t;
}
// Auswertung im selben Aufbau wie bei den Aspekten: Zeitraum wählbar (Woche, Monat, Jahr, Gesamt), farbige Bereiche, Sätze statt Tabellen
function mxnl_aus_html( $uid, $p = 'w', $o = 0, $huelle = true ) {
	global $wpdb; if ( ! function_exists( 'mxbo_zeitraum' ) || ! function_exists( 'mxtr_t' ) ) { return '<p class="mxk-small">Die Auswertung ist gerade nicht verfügbar.</p>'; }
	$p = in_array( $p, array( 'w', 'm', 'j', 'g' ), true ) ? $p : 'w'; $o = 'g' === $p ? 0 : max( 0, min( 120, (int) $o ) );
	list( $von, $bis, $lab, $kurz ) = mxbo_zeitraum( $p, $o ); $pv = 'g' === $p ? null : mxbo_zeitraum( $p, $o + 1 );
	$heute = current_time( 'Y-m-d' ); $arten = mxtr_arten(); $T = mxtr_t( 'seq' );
	$tage_er = function ( $v, $b ) use ( $wpdb, $uid, $T ) { return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(DISTINCT tag) FROM $T WHERE user_id=%d AND tag>=%s AND tag<=%s AND art<>'nichts'", $uid, $v, $b ) ); };
	$n1 = $tage_er( $von, $bis ); $n0 = $pv ? $tage_er( $pv[0], $pv[1] ) : 0;
	$rows = $wpdb->get_results( $wpdb->prepare( "SELECT tag, art, klarheit, text FROM $T WHERE user_id=%d AND tag>=%s AND tag<=%s LIMIT 2000", $uid, $von, $bis ) );
	// Gerechnet wird immer ab dem ersten Eintrag (nicht ab Zeitraumanfang), sonst wirken neue Nutzer mit lauter „nicht erinnert“
	$first = (string) $wpdb->get_var( $wpdb->prepare( "SELECT MIN(tag) FROM $T WHERE user_id=%d", $uid ) ); $ab = '' !== $first ? max( $von, $first ) : '';
	$bis_t = min( $bis, $heute ); $tn = $ab && $bis_t >= $ab ? (int) floor( ( strtotime( $bis_t . ' 12:00:00 UTC' ) - strtotime( $ab . ' 12:00:00 UTC' ) ) / DAY_IN_SECONDS ) + 1 : 0;
	$sec = function ( $cls, $kopf, $inner ) { return '<section class="mxbo-sec ' . $cls . '"><div class="sh">' . $kopf . '</div><div class="sb">' . $inner . '</div></section>'; };
	$css = '<style>.mxbo-sec{border-radius:20px;margin:0 0 16px;overflow:hidden;border:2px solid var(--c2)}.mxbo-sec .sh{padding:13px 16px;font-size:17px;font-weight:700;color:#fff;background:var(--c1)}.mxbo-sec .sb{padding:14px 14px 4px;background:var(--c3)}.mxbo-sec.s-heute{--c1:#6b46e5;--c2:#cfc3f5;--c3:#f3efff}.mxbo-sec.s-neu{--c1:#2f6fe4;--c2:#b9d0f7;--c3:#eef4ff}.mxbo-sec.s-trg{--c1:#d97706;--c2:#f5d199;--c3:#fff6e8}.mxbo-sec.s-int{--c1:#3b2a9a;--c2:#c5bdf0;--c3:#efecfb}.mxbo-sec.s-int .mxtr-aus{border:0!important;box-shadow:none!important;background:none!important;padding:0!important;margin:0 0 10px!important}.mxbo-sec.s-int .mxtr-aus h3{font-size:16px;margin:0 0 6px}.mxbo-sec.s-int h4{margin:12px 0 6px;font-size:16px}.mxbo-sec.s-zei{--c1:#0f8a7a;--c2:#9fd8cd;--c3:#e8f6f3}.mxnl-kp{display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin:0 0 12px}.mxnl-kp div{background:#fff;border:1px solid var(--c2);border-radius:14px;padding:12px 6px;text-align:center}.mxnl-kp b{display:block;font-size:28px;line-height:1.1;color:var(--c1)}.mxnl-kp small{font-size:13px;color:#5a567a}.mxnl-s{margin:0 0 12px;font-size:16px;line-height:1.5;color:#14112b}'
		. '.mxnl-ap{display:flex;gap:6px;margin:0 0 8px}.mxnl-ap button{flex:1;width:auto;border:1px solid #cfc3f5!important;background:#fff!important;color:#2a1670!important;border-radius:999px;padding:9px 6px;font-size:15px;font-weight:700;cursor:pointer;box-shadow:none!important;min-height:0}.mxnl-ap button.on{background:#7c4dff!important;border-color:#7c4dff!important;color:#fff!important}'
		. '.mxnl-an{display:flex;align-items:center;justify-content:space-between;gap:8px;margin:0 0 14px}.mxnl-an b{flex:1;text-align:center;font-size:16px;color:#2a1670}.mxnl-an button{width:44px;min-height:0;height:40px;border:1px solid #cfc3f5!important;background:#fff!important;color:#4b2fd0!important;border-radius:12px;font-size:20px;font-weight:800;cursor:pointer;box-shadow:none!important;padding:0}.mxnl-an button:disabled{opacity:.35;cursor:default}</style>';
	$sw = '<div class="mxnl-ap">'; foreach ( array( 'w' => 'Woche', 'm' => 'Monat', 'j' => 'Jahr', 'g' => 'Gesamt' ) as $k => $t ) { $sw .= '<button type="button" data-nap="' . $k . '" data-o="0"' . ( $k === $p ? ' class="on"' : '' ) . '>' . $t . '</button>'; } $sw .= '</div>';
	if ( 'g' !== $p ) { $sw .= '<div class="mxnl-an"><button type="button" data-nap="' . $p . '" data-o="' . ( $o + 1 ) . '" aria-label="Früher">‹</button><b>' . esc_html( $lab ) . '</b><button type="button" data-nap="' . $p . '" data-o="' . max( 0, $o - 1 ) . '"' . ( 0 === $o ? ' disabled' : '' ) . ' aria-label="Später">›</button></div>'; }
	// 1) Überblick
	$nein = max( 0, $tn - $n1 ); $qt = $tn ? (int) round( 100 * $n1 / $tn ) : null;
	$ue = '<div class="mxnl-kp"><div><b>' . $n1 . '</b><small>Tage erinnert</small></div><div><b>' . ( $tn ? $nein : '–' ) . '</b><small>Tage nicht erinnert</small></div><div><b>' . ( null !== $qt ? $qt . ' %' : '–' ) . '</b><small>Erinnerungsquote</small></div></div>'
		. '<p class="mxk-small" style="margin:0 0 10px">' . ( $tn ? 'Erinnerungsquote: erinnerte Tage von allen Tagen seit deinem ersten Eintrag.' : 'Für diesen Zeitraum gibt es noch keine Einträge.' ) . '</p>';
	$out = $css . $sw . $sec( 's-neu', '📊 Traumerinnerung', $ue );
	// 2) Träume
	// Alle Arten aus dem Traumjournal werden gezeigt, auch mit 0 (so sieht man, was man schon erreicht hat und was noch fehlt)
	$za = array(); foreach ( $arten as $k => $nm ) { if ( 'nichts' !== $k ) { $za[ mxnl_art_kurz( $k, $nm ) ] = 0; } }
	$ks = 0; $kn = 0; foreach ( $rows as $r ) { if ( 'nichts' === $r->art ) { continue; } $nm = mxnl_art_kurz( (string) $r->art, $arten[ $r->art ] ?? $r->art ); $za[ $nm ] = ( $za[ $nm ] ?? 0 ) + 1; if ( (int) $r->klarheit > 0 ) { $ks += (int) $r->klarheit; $kn++; } }
	$za['Nichts erinnert (Tage)'] = $tn ? $nein : 0; arsort( $za ); $tr = '<p class="mxk-small" style="margin:0 0 8px">Gezählt werden Träume, an einem Tag können es mehrere sein. „Nichts erinnert“ zählt Tage.</p>' . ( function_exists( 'mxbo_balken' ) ? mxbo_balken( $za ) : '' );
	if ( $kn ) { $tr .= '<p class="mxnl-s" style="margin-top:10px">Die Erinnerung war im Schnitt <b>' . number_format_i18n( $ks / $kn, 1 ) . ' von 5</b> klar.</p>'; }
	$out .= $sec( 's-heute', '✍️ Arten von Träumen', $tr );
	// 3) Intentionen
	$vall = function_exists( 'mxtr_vorsaetze' ) ? (array) mxtr_vorsaetze( $uid, 3000 ) : array(); $vf = array(); foreach ( $vall as $v ) { if ( $v->tag >= $von && $v->tag <= $bis ) { $vf[] = $v; } }
	$vn = count( $vf ); $ok = 0; $mit = 0; $byart = array(); $vt = function_exists( 'mxtr_vtypen' ) ? mxtr_vtypen() : array();
	foreach ( $vf as $v ) { if ( null !== $v->erfolg ) { $mit++; if ( $v->erfolg ) { $ok++; } $k = $vt[ $v->art ] ?? $v->art; $byart[ $k ] = $byart[ $k ] ?? array( 0, 0 ); $byart[ $k ][1]++; if ( $v->erfolg ) { $byart[ $k ][0]++; } } }
	$in = ''; $sa = array(); foreach ( $vf as $v ) { $k = $vt[ $v->art ] ?? $v->art; $sa[ $k ] = ( $sa[ $k ] ?? 0 ) + 1; } arsort( $sa );
	$in .= '<div class="mxnl-kp"><div><b>' . $vn . '</b><small>' . ( 1 === $vn ? 'Intention gesetzt' : 'Intentionen gesetzt' ) . '</small></div><div><b>' . ( $mit ? $ok : '–' ) . '</b><small>geklappt</small></div><div><b>' . ( $mit ? (int) round( 100 * $ok / $mit ) . ' %' : '–' ) . '</b><small>Trefferquote</small></div></div>' . ( $vn && ! $mit ? '<p class="mxk-small" style="margin:0 0 10px">Noch kein Ergebnis eingetragen, die Intentionen sind offen.</p>' : '' );
	if ( $vn ) {
		if ( function_exists( 'mxbo_balken' ) ) { $in .= '<p class="mxnl-s"><b>Arten der Intention</b></p>' . mxbo_balken( $sa ); }
		if ( $byart ) { uasort( $byart, function ( $a, $b ) { return array( $b[0] / $b[1], $b[1] ) <=> array( $a[0] / $a[1], $a[1] ); } ); $kb = key( $byart ); $in .= '<p class="mxnl-s">🏆 Am besten geklappt: <b>' . esc_html( $kb ) . '</b> (' . (int) $byart[ $kb ][0] . ' von ' . (int) $byart[ $kb ][1] . ')</p>'; }
	}
	$in .= mxnl_intentionen_liste( $vall ); // alle je gesetzten Intentionen, unabhängig vom Zeitraum
	$out .= $sec( 's-int', '🌙 Deine Intentionen', $in );
	// 4) Traumzeichen, Reality Checks, Austritte für Astralreisen
	$zeilen = array(); $zc = function ( $slug ) use ( $wpdb, $uid, $von, $bis ) { if ( ! function_exists( 'mxz_t' ) ) { return 0; } return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COALESCE(SUM(wert),0) FROM ' . mxz_t() . " WHERE user_id=%d AND zaehler=%s AND art='a' AND wert>0 AND tag>=%s AND tag<=%s", $uid, $slug, $von, $bis ) ); };
	$rc = $zc( 'reality' ); $au = $zc( 'austritte' ); // Astralreisen und Austrittsversuche stehen als eigene Traumarten oben, hier nichts doppelt
	// Träume, in denen Traumzeichen vorkamen: als "Traum mit Traumzeichen" eingetragen oder ein eigenes Traumzeichen steht im Text (0, wenn keiner)
	$zt = 0; $zliste = (array) mxnl_zeichen();
	foreach ( $rows as $r ) {
		if ( 'nichts' === $r->art ) { continue; } $treffer = 'tzeichen' === $r->art;
		if ( ! $treffer ) { foreach ( $zliste as $x ) { if ( '' !== $x['n'] && false !== mb_stripos( (string) $r->text, $x['n'] ) ) { $treffer = true; break; } } }
		if ( $treffer ) { $zt++; }
	}
	$zz = '<div class="mxnl-kp"><div><b>' . $zt . '</b><small>Träume mit Traumzeichen</small></div><div><b>' . $rc . '</b><small>Reality Checks</small></div><div><b>' . $au . '</b><small>Austritte</small></div></div>';
	$zn = array(); foreach ( (array) mxnl_zeichen() as $x ) { $c = 0; foreach ( $rows as $r ) { if ( '' !== $x['n'] && false !== mb_stripos( (string) $r->text, $x['n'] ) ) { $c++; } } if ( $c ) { $zn[ $x['n'] ] = $c; } }
	if ( $zn ) { arsort( $zn ); $zz .= '<p class="mxnl-s">🗝 In deinen Träumen kamen vor:</p>' . ( function_exists( 'mxbo_balken' ) ? mxbo_balken( $zn ) : '' ); }
	$out .= $sec( 's-zei', '🗝 Traumzeichen, Reality Checks und Austritte', $zz );
	// 5) Übungen: abgehakte Schritte im Nachtlabor (Kernschritte, Klartraum-Unterricht) und Hypnose
	$lab = (array) mxnl_plan(); if ( function_exists( 'mxkl_tag_alle' ) ) { $lab = (array) mxkl_tag_alle() + $lab; }
	$ub = array(); $ut = array();
	foreach ( (array) mxnl_ticks( $uid ) as $d => $l ) {
		if ( $d < $von || $d > $bis ) { continue; }
		foreach ( (array) $l as $k ) { if ( ! isset( $lab[ $k ] ) ) { continue; } $nm = mxnl_uebung_name( (string) $k, (string) $lab[ $k ] ); $ub[ $nm ] = ( $ub[ $nm ] ?? 0 ) + 1; $ut[ $d ] = 1; }
	}
	$em = get_user_meta( $uid, 'mxnl_ent', true ); $hy = 0; if ( is_array( $em ) ) { foreach ( $em as $d => $c ) { if ( $d >= $von && $d <= $bis && $c ) { $hy++; $ut[ $d ] = 1; } } }
	if ( $hy ) { $ub['🌀 Hypnose und geführte Meditation'] = $hy; }
	$un = array_sum( $ub ); $utn = count( $ut ); arsort( $ub );
	$ue2 = '<div class="mxnl-kp"><div><b>' . $utn . '</b><small>' . ( 1 === $utn ? 'Tag geübt' : 'Tage geübt' ) . '</small></div><div><b>' . $un . '</b><small>Übungen abgehakt</small></div><div><b>' . $hy . '</b><small>' . ( 1 === $hy ? 'Tag Hypnose' : 'Tage Hypnose' ) . '</small></div></div>';
	$ue2 .= $un ? ( function_exists( 'mxbo_balken' ) ? mxbo_balken( array_slice( $ub, 0, 8, true ) ) : '' ) : '<p class="mxnl-s">In diesem Zeitraum hast du noch keine Übung abgehakt.</p>';
	if ( $von < gmdate( 'Y-m-d', time() - 150 * DAY_IN_SECONDS ) ) { $ue2 .= '<p class="mxk-small" style="margin:6px 0 10px">Abgehakte Übungen werden für die letzten 150 Tage gespeichert.</p>'; }
	$out .= $sec( 's-trg', '🧘 Deine Übungen', $ue2 );
	return $huelle ? '<div id="mxnl-aus-in" class="mxbo">' . $out . '</div>' : $out;
}
add_action( 'wp_ajax_mxnl_aus', function () {
	check_ajax_referer( 'mxnl_aus', 'n' ); $uid = get_current_user_id(); if ( ! $uid ) { wp_send_json_error(); }
	wp_send_json_success( array( 'html' => mxnl_aus_html( $uid, sanitize_key( $_POST['p'] ?? 'w' ), (int) ( $_POST['o'] ?? 0 ), false ) ) );
} );
/** Liste aller Traeume (frueher unter Auswertung) – steht jetzt im Reiter Traumjournal, darunter Erinnerung und Export. */
function mxnl_liste_html( $uid ) {
	if ( ! function_exists( 'mxtr_html' ) ) { return ''; }
	$sec = function ( $cls, $kopf, $inner ) { return '<section class="mxbo-sec ' . $cls . '"><div class="sh">' . $kopf . '</div><div class="sb">' . $inner . '</div></section>'; };
	$h = ( function_exists( 'mxbo_css' ) ? mxbo_css() : '' ) . '<style>.mxbo-sec.s-kur{--c1:#0e7490;--c2:#a5dbe6;--c3:#e6f6fa}.mxbo-sec.s-lst{--c1:#6d28d9;--c2:#d4c4f5;--c3:#f5f0ff}.mxbo-sec.s-ein{--c1:#475569;--c2:#cbd5e1;--c3:#f1f5f9}.mxbo-sec.s-kur h4{margin:14px 0 6px;font-size:16px}.mxbo-sec.s-kur .mxkt-m{margin:0}.mxbo-sec.s-lst .mxtr-z.mxtr-le>summary{display:none}.mxbo-sec.s-lst .mxtr-z.mxtr-le,.mxbo-sec.s-lst .mxtr-z.mxtr-le[open]{background:none;border:0;padding:0;margin:0}.mxbo-sec.s-lst .mxtr-z.mxtr-le>.zin{margin-top:0}.mxbo-sec.s-ein .mxk-card{background:none;border:0;box-shadow:none;padding:0;margin:0 0 10px}.mxbo-sec.s-ein .mxbd-aktionen{display:flex;gap:8px;flex-wrap:wrap;margin-top:10px}</style>';
	$neu = function_exists( 'mxtj_panel' ); // neue Ansicht mit Suche, Karten und Leseansicht
	$GLOBALS['mxtr_nur_liste'] = 1; if ( $neu ) { $GLOBALS['mxtr_ohne_liste'] = 1; } $ls = mxtr_html( $uid, 'traum' ); unset( $GLOBALS['mxtr_nur_liste'], $GLOBALS['mxtr_ohne_liste'] );
	if ( $neu ) { $h .= mxtj_panel( $uid ); } else { $ls = str_replace( '<details class="mxtr-z mxtr-le">', '<details class="mxtr-z mxtr-le" open>', $ls ); $h .= $sec( 's-lst', '📖 Alle Träume und Einträge', $ls ); }
	$fuss = (string) ( $GLOBALS['mxtr_fuss'] ?? '' ); unset( $GLOBALS['mxtr_fuss'] );
	if ( '' !== $fuss ) { $GLOBALS['mxnl_fuss'] = $sec( 's-ein', '⚙️ Erinnerung und Export', $fuss ); }
	return $h;
}
function mxnl_kurve_html() {
	$uid = get_current_user_id(); $h = ( function_exists( 'mxbo_css' ) ? mxbo_css() : '' ) . mxnl_aus_html( $uid );
	$h .= '<script>(function(){if(window.mxnlAus)return;window.mxnlAus=1;document.addEventListener("click",function(e){var b=e.target.closest&&e.target.closest("button[data-nap]");if(!b||b.disabled)return;e.preventDefault();var d=new FormData();d.append("action","mxnl_aus");d.append("n",' . wp_json_encode( wp_create_nonce( 'mxnl_aus' ) ) . ');d.append("p",b.getAttribute("data-nap"));d.append("o",b.getAttribute("data-o"));fetch(' . wp_json_encode( admin_url( 'admin-ajax.php' ) ) . ',{method:"POST",body:d,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){var t=document.getElementById("mxnl-aus-in");if(j&&j.success&&t)t.innerHTML=j.data.html})});document.addEventListener("change",function(e){var s=e.target;if(!s||!s.classList||!s.classList.contains("mxnl-ifs"))return;var w=s.closest(".mxnl-iwrap");if(!w)return;var a=s.value;w.querySelectorAll(".mxnl-ir").forEach(function(r){r.hidden=a!==""&&r.getAttribute("data-art")!==a})})})();</script>';
	$sec = function ( $cls, $kopf, $inner ) { return '<section class="mxbo-sec ' . $cls . '"><div class="sh">' . $kopf . '</div><div class="sb">' . $inner . '</div></section>'; };
	$h .= '<style>.mxbo-sec.s-kur{--c1:#0e7490;--c2:#a5dbe6;--c3:#e6f6fa}.mxbo-sec.s-lst{--c1:#6d28d9;--c2:#d4c4f5;--c3:#f5f0ff}.mxbo-sec.s-ein{--c1:#475569;--c2:#cbd5e1;--c3:#f1f5f9}.mxbo-sec.s-kur h4{margin:14px 0 6px;font-size:16px}.mxbo-sec.s-kur .mxkt-m{margin:0}.mxbo-sec.s-lst .mxtr-z.mxtr-le>summary{display:none}.mxbo-sec.s-lst .mxtr-z.mxtr-le,.mxbo-sec.s-lst .mxtr-z.mxtr-le[open]{background:none;border:0;padding:0;margin:0}.mxbo-sec.s-lst .mxtr-z.mxtr-le>.zin{margin-top:0}.mxbo-sec.s-ein .mxk-card{background:none;border:0;box-shadow:none;padding:0;margin:0 0 10px}.mxbo-sec.s-ein .mxbd-aktionen{display:flex;gap:8px;flex-wrap:wrap;margin-top:10px}</style>';
	$kur = mxnl_kurve_karte( mxnl_traeume( 70 ), true );
	if ( function_exists( 'mxkt_faktoren_html' ) && function_exists( 'mxkt_ok' ) && mxkt_ok() ) { $fk = mxkt_faktoren_html(); $fk = preg_replace( '#<details class="mxkt-m"><summary>(.*?)</summary>#s', '<h4>$1</h4>', $fk ); $fk = str_replace( '</details>', '', $fk ); $kur .= ( function_exists( 'mxkt_css' ) ? mxkt_css() : '' ) . '<div class="mxkt">' . $fk . '</div>'; }
	$h .= $sec( 's-kur', '📈 Deine Traumkurve', $kur );
	$h .= mxnl_rb_html( $uid, 'stat' );
	return $h;
}

// ---------------------------------------------------------------------------
// Entspannungs-Bildschirm: Bilder, Klang und Suggestion (alles im Browser erzeugt, keine Dateien)
// ---------------------------------------------------------------------------

function mxnl_saetze_abend() {
	return array(
		'Heute Nacht erkenne ich, dass ich träume.',
		'Ich erinnere mich beim Aufwachen an meine Träume.',
		'Im Traum bleibe ich ruhig und klar.',
		'Wenn ich im Traum etwas Seltsames sehe, weiß ich: Ich träume.',
		'Mein Körper schläft, mein Bewusstsein bleibt wach.',
		'Ich lasse los und gleite in den Traum.',
	);
}
function mxnl_saetze_tag() {
	return array(
		'Träume ich gerade?',
		'Ich schaue auf meine Hände und prüfe: Bin ich wach?',
		'Ich bin jetzt ganz da: Was sehe, höre und spüre ich?',
		'Wenn ich etwas Besonderes sehe, mache ich einen Reality Check.',
		'Ich bemerke diesen Moment, so wie ich es im Traum tun werde.',
		'Alles Seltsame ist einen Check wert.',
	);
}
function mxnl_eigene_saetze() { $o = array(); if ( function_exists( 'mxkt_notizen' ) ) { foreach ( mxkt_notizen() as $x ) { if ( 'satz' === $x['typ'] ) { $o[] = $x['t']; } } } return array_slice( $o, 0, 15 ); }
function mxnl_ent_karte( $uid ) {
	$em = get_user_meta( $uid, 'mxnl_ent', true ); $em = is_array( $em ) ? $em : array(); $lokal = function_exists( 'mxco_heute' ) ? mxco_heute( $uid ) : current_time( 'Y-m-d' );
	$heute = ! empty( $em[ $lokal ] ) || ! empty( $em[ current_time( 'Y-m-d' ) ] ); $von = wp_date( 'Y-m-d', current_time( 'timestamp' ) - 6 * DAY_IN_SECONDS ); $w = 0;
	foreach ( $em as $d => $c ) { if ( $d >= $von && $c ) { $w++; } }
	$u = function ( $m ) { return mxco_url( array( 'ansicht' => 'zaehler', 'z' => 'entspannen', 'modus' => $m ) ); };
	return '<div class="mxk-card" id="mxnl-ent"><h3>🌀 Hypnose</h3><p class="mxk-small" style="margin:0 0 10px">' . ( $heute ? '✅ Heute geübt' : 'Heute noch nicht geübt' ) . ' · ' . (int) $w . ( 1 === $w ? ' Tag' : ' Tage' ) . ' in 7 Tagen</p>'
		. '<div class="mxnl-entb"><a class="mxk-btn" href="' . esc_url( $u( 'abend' ) ) . '">🌙 Abends trainieren</a><a class="mxk-btn mxk-btn2" href="' . esc_url( $u( 'tag' ) ) . '">☀️ Tagsüber üben</a></div></div>';
}
function mxnl_entspannen_html() {
	$tagm = isset( $_GET['modus'] ) && 'tag' === sanitize_key( wp_unslash( $_GET['modus'] ) );
	$opt = ''; foreach ( array_merge( $tagm ? mxnl_saetze_tag() : mxnl_saetze_abend(), mxnl_eigene_saetze() ) as $i => $t ) { $opt .= '<option value="' . esc_attr( $t ) . '"' . ( 0 === $i ? ' selected' : '' ) . '>' . esc_html( $t ) . '</option>'; }
	$chip = function ( $name, $val, $lab, $on = false ) { return '<label class="mxe-chip"><input type="radio" name="' . $name . '" value="' . $val . '"' . ( $on ? ' checked' : '' ) . '><span>' . $lab . '</span></label>'; };
	$h = '<style>.mxe-chips{display:flex;gap:8px;flex-wrap:wrap;margin:6px 0 14px}.mxe-chip input{position:absolute;opacity:0;pointer-events:none}.mxe-chip span{display:inline-block;padding:10px 16px;border-radius:999px;border:1px solid #b9a6f5;background:#fff;color:#14112b;font-weight:700;cursor:pointer}.mxe-chip input:checked+span{background:#5b34d1;border-color:#5b34d1;color:#fff}.mxe-chip input:focus-visible+span{outline:3px solid #e0a93a}'
		. '@media(min-width:620px){.mxe-kach{grid-template-columns:repeat(3,1fr)!important}.mxe-kw{grid-column:auto!important}}.mxe-kach{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin:0 0 14px}.mxe-kw{grid-column:1/-1}.mxe-k{display:block;padding:10px 12px 6px;border-radius:16px;background:#fff;border:1px solid #e3defa;box-shadow:0 1px 4px rgba(27,21,51,.06)}.mxe-k span{display:block;font-size:12px;font-weight:700;color:#6a3df0;margin-bottom:2px}.mxe-k select{display:block;width:100%;border:0!important;background:transparent!important;font-size:17px!important;font-weight:700;color:#14112b;padding:6px 0!important;margin:0!important;box-shadow:none!important}#mxe-eigen,#mxe-satz{display:block;width:100%!important;max-width:none!important;box-sizing:border-box;padding:12px;border-radius:12px;border:1px solid #b9a6f5;font:inherit;font-size:16px}#mxe-buehne{position:fixed;inset:0;z-index:2147483000;background:#05030f;display:none;overflow:hidden}#mxe-buehne.an{display:block}#mxe-cv{position:absolute;inset:0;width:100%;height:100%;transition:opacity 4s}#mxe-tx{position:absolute;left:0;right:0;top:50%;transform:translateY(-50%);padding:0 9%;text-align:center;color:#fff;font-size:clamp(24px,5.4vw,46px);line-height:1.35;font-weight:300;letter-spacing:.02em;text-shadow:0 0 22px rgba(0,0,0,.8),0 0 40px rgba(124,77,255,.6);opacity:0;transition:opacity 2.6s ease-in-out}#mxe-tx.s{opacity:1}'
		. '#mxe-x{position:absolute;top:14px;right:14px;padding:10px 16px;border-radius:999px;border:1px solid rgba(255,255,255,.35);background:rgba(0,0,0,.35);color:#fff;font:inherit;font-size:15px;cursor:pointer;opacity:.75}#mxe-z{position:absolute;left:0;right:0;bottom:16px;text-align:center;color:rgba(255,255,255,.55);font-size:14px}'
		// Fehlerbehebung: Die Bühne liegt beim Start direkt im body (siehe JS), über allen Fenstern und Leisten. Beenden sitzt oben mittig als kleiner Knopf
		// (Theme- und Fensterregeln dürfen ihn nicht auf volle Breite ziehen), der Timer unten bleibt sichtbar. In der App endet die Bühne über der App-Leiste (66px wie die anderen Fenster).
		. 'html body #mxe-buehne#mxe-buehne{position:fixed!important;top:0!important;left:0!important;right:0!important;bottom:0!important;width:auto!important;height:auto!important;max-width:none!important;margin:0!important;padding:0!important;transform:none!important;z-index:2147483646!important}'
		// In der App deckt die Bühne auch den unteren Rand ganz ab (sonst schaut dort ein Streifen der Seite dahinter hervor); Bild, Satz und Timer bleiben über der App-Leiste.
		. 'html.mxapp:not(.mxapp-web) body #mxe-buehne #mxe-cv#mxe-cv{top:0!important;left:0!important;right:0!important;bottom:66px!important;width:100%!important;height:calc(100% - 66px)!important}'
		. 'html.mxapp:not(.mxapp-web) body #mxe-buehne #mxe-tx#mxe-tx{top:calc(50% - 33px)!important}'
		. 'html.mxapp:not(.mxapp-web) body #mxe-buehne #mxe-z#mxe-z{bottom:84px!important}'
		. 'html body #mxe-buehne #mxe-x#mxe-x{position:absolute!important;top:calc(env(safe-area-inset-top,0px) + 14px)!important;left:50%!important;right:auto!important;bottom:auto!important;transform:translateX(-50%)!important;display:inline-block!important;width:auto!important;min-width:0!important;max-width:calc(100% - 28px)!important;height:auto!important;min-height:0!important;margin:0!important;padding:10px 22px!important;line-height:1.2!important;white-space:nowrap!important;z-index:2!important}'
		. 'html body #mxe-buehne #mxe-z#mxe-z{position:absolute!important;left:0!important;right:0!important;top:auto!important;bottom:calc(env(safe-area-inset-bottom,0px) + 18px)!important;margin:0!important;padding:0!important;z-index:2!important;font-size:16px!important;font-weight:600!important;color:rgba(255,255,255,.7)!important;text-shadow:0 0 10px rgba(0,0,0,.8)}'
		. 'html body #mxe-buehne #mxe-tx#mxe-tx{z-index:1}</style>'
		. '<div class="mxk-card"><h3>🌀 Hypnose: abends trainieren, tagsüber üben</h3><p style="margin:0 0 8px">Sanfte Bilder, ruhiger Klang und dein Satz, der langsam erscheint. Wiederhole ihn innerlich mit. Es gibt zwei Modi:</p><p style="margin:0 0 6px">🌙 <b>Abends trainieren:</b> dunkel, langsam, mit Ausblenden. Du schläfst mit dem Satz ein.</p><p style="margin:0">☀️ <b>Tagsüber üben:</b> hell und kurz, mit der Frage „Träume ich?“. Ein bewusster Moment im Alltag.</p>'
		. '<p class="mxk-small">Tipp: Stell dein Handy auf Flugmodus oder „Bitte nicht stören“ und die Lautstärke leise.</p></div>'
		. '<div class="mxk-card"><form id="mxe-f" onsubmit="return false">'
		. '<div class="mxe-kach"><label class="mxe-k mxe-kw"><span>🌗 Welcher Modus?</span><select name="modus"><option value="abend"' . ( $tagm ? '' : ' selected' ) . '>🌙 Abends trainieren</option><option value="tag"' . ( $tagm ? ' selected' : '' ) . '>☀️ Tagsüber üben</option></select></label><label class="mxe-k"><span>🖼 Bilder</span><select name="bild"><option value="spirale" selected>🌀 Spirale</option><option value="lichter">✨ Lichtpunkte</option><option value="farbe">🌈 Farbfließen</option></select></label><label class="mxe-k"><span>⏱ Dauer</span><select name="dauer"><option value="3"' . ( $tagm ? ' selected' : '' ) . '>3 Minuten</option><option value="5">5 Minuten</option><option value="10"' . ( $tagm ? '' : ' selected' ) . '>10 Minuten</option></select></label></div>'
		. '<label class="mxkt-l" for="mxe-satz">Dein Satz</label><select id="mxe-satz">' . $opt . '</select>'
		. '<label class="mxkt-l" for="mxe-eigen">Oder tippe deinen eigenen Satz</label><input type="text" id="mxe-eigen" maxlength="120" placeholder="zum Beispiel: Ich erwache im Traum.">'
		. '<div style="display:flex;gap:10px;align-items:center;flex-wrap:nowrap;margin-top:14px"><div class="mxe-chips" style="margin:0;flex:0 0 auto"><label class="mxe-chip" style="white-space:nowrap"><input type="checkbox" id="mxe-ton" checked><span style="white-space:nowrap">🔊 Klang an</span></label></div>'
		. '<button class="mxk-btn" id="mxe-start" type="button" style="margin:0;flex:0 1 150px;width:auto;min-width:0;padding-left:14px;padding-right:14px">▶ Starten</button></div></form></div>'
		. '<div id="mxe-buehne" role="dialog" aria-label="Entspannungs-Bildschirm"><canvas id="mxe-cv"></canvas><div id="mxe-tx" aria-live="polite"></div><button id="mxe-x" type="button">Beenden</button><div id="mxe-z"></div></div>';
	$js = <<<'JSX'
(function(){
var $=function(i){return document.getElementById(i)},B=$("mxe-buehne"),C=$("mxe-cv"),X=C.getContext("2d"),T=$("mxe-tx"),Z=$("mxe-z"),run=null;
function val(n){var e=document.querySelector('select[name="'+n+'"]')||document.querySelector('input[name="'+n+'"]:checked');return e?e.value:""}
try{var g=localStorage.getItem("mxe_eigen");if(g)$("mxe-eigen").value=g}catch(e){}
function audio(){var A=window.AudioContext||window.webkitAudioContext;if(!A)return null;var c=new A(),m=c.createGain();m.gain.value=0;var f=c.createBiquadFilter();f.type="lowpass";f.frequency.value=900;m.connect(f);f.connect(c.destination);
[[110,0],[164.81,3],[220,-4],[277.18,2],[329.63,-2]].forEach(function(p,i){var o=c.createOscillator(),g=c.createGain();o.type="sine";o.frequency.value=p[0];o.detune.value=p[1];g.gain.value=i<3?0.5:0.14;var l=c.createOscillator(),lg=c.createGain();l.frequency.value=0.05+i*0.017;lg.gain.value=0.25;l.connect(lg);lg.connect(g.gain);o.connect(g);g.connect(m);o.start();l.start()});
m.gain.setTargetAtTime(0.16,c.currentTime,3);return{c:c,m:m}}
function gong(a){if(!a)return;var c=a.c,t=c.currentTime,o=[[196,0.5,7],[196*2.76,0.18,5],[196*5.4,0.07,3]];o.forEach(function(p){var s=c.createOscillator(),g=c.createGain();s.type="sine";s.frequency.value=p[0];g.gain.setValueAtTime(0,t);g.gain.linearRampToValueAtTime(p[1]*0.5,t+0.03);g.gain.exponentialRampToValueAtTime(0.0001,t+p[2]);s.connect(g);g.connect(c.destination);s.start(t);s.stop(t+p[2]+0.2)})}
function size(){var d=Math.min(2,window.devicePixelRatio||1),w=C.clientWidth||B.clientWidth||innerWidth,h=C.clientHeight||B.clientHeight||innerHeight;C.width=Math.round(w*d);C.height=Math.round(h*d)}
var bilder={
spirale:function(t,w,h,tag){var cx=w/2,cy=h/2,R=Math.min(w,h)*0.46,n=150;for(var i=0;i<n;i++){var u=i/n,a=u*Math.PI*10+t*0.25*(tag?1.4:1),r=R*u*(0.85+0.15*Math.sin(t*0.4+i*0.1));X.beginPath();X.fillStyle="hsla("+((t*8+u*220)%360)+",80%,"+(tag?66:58)+"%,"+(0.15+0.5*u)+")";X.arc(cx+Math.cos(a)*r,cy+Math.sin(a)*r,2+u*7,0,7);X.fill()}},
lichter:function(t,w,h,tag){if(!this.p){this.p=[];for(var i=0;i<70;i++)this.p.push({x:Math.random(),y:Math.random(),s:0.01+Math.random()*0.03,r:2+Math.random()*7,h:200+Math.random()*120,o:Math.random()*6})}this.p.forEach(function(p){p.y-=p.s*0.012*(tag?1.5:1);if(p.y<-0.05){p.y=1.05;p.x=Math.random()}var x=(p.x+Math.sin(t*0.3+p.o)*0.04)*w,y=p.y*h,r=p.r*(w>600?2:1.4)*(0.8+0.3*Math.sin(t+p.o)),gr=X.createRadialGradient(x,y,0,x,y,r*4);gr.addColorStop(0,"hsla("+p.h+",90%,80%,.9)");gr.addColorStop(1,"hsla("+p.h+",90%,60%,0)");X.fillStyle=gr;X.beginPath();X.arc(x,y,r*4,0,7);X.fill()})},
farbe:function(t,w,h,tag){X.globalCompositeOperation="lighter";for(var i=0;i<5;i++){var x=w*(0.5+0.38*Math.sin(t*0.13+i*1.7)),y=h*(0.5+0.38*Math.cos(t*0.11+i*2.3)),r=Math.min(w,h)*(0.45+0.12*Math.sin(t*0.2+i)),gr=X.createRadialGradient(x,y,0,x,y,r);gr.addColorStop(0,"hsla("+((t*6+i*60)%360)+",85%,"+(tag?40:30)+"%,.5)");gr.addColorStop(1,"hsla("+((t*6+i*60)%360)+",85%,30%,0)");X.fillStyle=gr;X.fillRect(0,0,w,h)}X.globalCompositeOperation="source-over"}};
function ende(r,still){if(!r||r.zu)return;r.zu=true;if(performance.now()-r.t0>=60000&&window.mxnlEnt){var fd=new FormData();fd.append("action","mxnl_ent");fd.append("min",Math.max(1,Math.round((performance.now()-r.t0)/60000)));fd.append("_ajax_nonce",window.mxnlEnt.n);fetch(window.mxnlEnt.u,{method:"POST",body:fd,credentials:"same-origin"}).catch(function(){})}clearInterval(r.iv);clearInterval(r.z);clearTimeout(r.tm);cancelAnimationFrame(r.raf);removeEventListener("resize",size);document.removeEventListener("keydown",r.key);document.removeEventListener("visibilitychange",r.vis);
if(r.wl){try{r.wl.release()}catch(e){}}
if(document.fullscreenElement&&document.exitFullscreen){try{document.exitFullscreen()}catch(e){}}
if(r.a){try{r.a.m.gain.setTargetAtTime(0,r.a.c.currentTime,0.6);setTimeout(function(){r.a.c.close()},3000)}catch(e){}}
B.classList.remove("an");T.classList.remove("s");Z.textContent="";
// Bühne zurück an ihren Platz (oder weg, wenn ihr Fenster schon zu ist), damit beim nächsten Öffnen keine zweite Bühne mit derselben ID übrig bleibt
if(r.par&&r.par!==document.body){if(document.documentElement.contains(r.par)){try{r.par.insertBefore(B,r.nx&&r.nx.parentNode===r.par?r.nx:null)}catch(e){}}else if(B.parentNode){B.parentNode.removeChild(B)}}
run=null;bilder.p=null}
$("mxe-x").onclick=function(){ende(run)};
document.querySelectorAll('input[name="modus"]').forEach(function(e){e.addEventListener("change",function(){var d=document.querySelector('input[name="dauer"][value="'+(e.value==="tag"?"3":"10")+'"]');if(d)d.checked=true;var L=(window.mxeSaetze||{})[e.value==="tag"?"tag":"nacht"],S=document.getElementById("mxe-satz");if(L&&S){S.innerHTML="";L.forEach(function(t,i){var o=document.createElement("option");o.value=t;o.textContent=t;S.appendChild(o)})}})});
$("mxe-start").onclick=function(){
if(run)return;var modus=val("modus"),tag=modus==="tag",bild=val("bild"),min=parseInt(val("dauer"),10)||5,satz=($("mxe-eigen").value||"").trim()||$("mxe-satz").value;
try{localStorage.setItem("mxe_eigen",$("mxe-eigen").value)}catch(e){}
var r={zu:false,a:$("mxe-ton").checked?audio():null,t0:performance.now(),dauer:min*60000,par:B.parentNode,nx:B.nextSibling};run=r;
// Bühne direkt in den body: so hängt sie an keinem Fenster (Karte, Mein Tag, Nachtlabor), das sie verschieben, abschneiden oder verdecken könnte
if(B.parentNode!==document.body)document.body.appendChild(B);
B.classList.add("an");C.style.opacity=1;size();addEventListener("resize",size);
if(B.requestFullscreen){try{B.requestFullscreen().catch(function(){})}catch(e){}}
if(navigator.wakeLock){navigator.wakeLock.request("screen").then(function(l){r.wl=l}).catch(function(){})}
r.key=function(e){if(e.key==="Escape")ende(r)};document.addEventListener("keydown",r.key);
r.vis=function(){if(document.hidden&&r.a){try{r.a.c.suspend()}catch(e){}}else if(r.a){try{r.a.c.resume()}catch(e){}}};document.addEventListener("visibilitychange",r.vis);
document.addEventListener("fullscreenchange",function f(){if(!document.fullscreenElement){document.removeEventListener("fullscreenchange",f);if(run===r)ende(r)}});
X.fillStyle="#05030f";X.fillRect(0,0,C.width,C.height);
function frame(now){if(r.zu)return;var t=(now-r.t0)/1000;X.fillStyle=tag?"rgba(8,5,30,.16)":"rgba(5,3,15,.10)";X.fillRect(0,0,C.width,C.height);
X.save();bilder[bild].call(bilder,t*(tag?1:0.7),C.width,C.height,tag);X.restore();r.raf=requestAnimationFrame(frame)}
r.raf=requestAnimationFrame(frame);
var teile=tag?["Träume ich?",satz]:[satz],k=0,takt=tag?7000:10000;
function zeig(){var txt=teile[k++%teile.length];T.textContent=txt;T.classList.add("s");r.tm=setTimeout(function(){T.classList.remove("s")},takt*0.62)}
setTimeout(zeig,2500);r.iv=setInterval(zeig,takt);
Z.textContent=min+":00";r.z=setInterval(function(){var rest=Math.max(0,Math.round((r.dauer-(performance.now()-r.t0))/1000));Z.textContent=Math.floor(rest/60)+":"+("0"+rest%60).slice(-2);if(rest<=0){clearInterval(r.z);abschluss()}},500);
function abschluss(){clearInterval(r.iv);clearTimeout(r.tm);T.classList.remove("s");C.style.opacity=0;if(r.a){try{r.a.m.gain.setTargetAtTime(0.0,r.a.c.currentTime,2)}catch(e){}gong(r.a)}
setTimeout(function(){T.textContent=tag?"Schön. Bleib wach und neugierig.":"Gute Nacht. Schlaf gut und träume klar.";T.classList.add("s")},2500);
setTimeout(function(){ende(r)},tag?9000:14000)}
};
})();
JSX;
	return $h . '<script>window.mxeSaetze=' . wp_json_encode( array( 'nacht' => array_merge( mxnl_saetze_abend(), mxnl_eigene_saetze() ), 'tag' => array_merge( mxnl_saetze_tag(), mxnl_eigene_saetze() ) ) ) . ';window.mxnlEnt=' . wp_json_encode( array( 'u' => admin_url( 'admin-ajax.php' ), 'n' => wp_create_nonce( 'mxnl_ent' ) ) ) . ';' . $js . '</script>';
}
// Entspannungsuebung gemacht (mindestens eine Minute gelaufen): fuer den Check-in
add_action( 'wp_ajax_mxnl_ent', function () {
	check_ajax_referer( 'mxnl_ent' ); if ( ! is_user_logged_in() ) { wp_send_json_error(); }
	$u = get_current_user_id(); $m = get_user_meta( $u, 'mxnl_ent', true ); $m = is_array( $m ) ? $m : array(); $t = current_time( 'Y-m-d' ); $m[ $t ] = (int) ( $m[ $t ] ?? 0 ) + 1; krsort( $m );
	update_user_meta( $u, 'mxnl_ent', array_slice( $m, 0, 90, true ) );
	// welche gefuehrte Meditation (nur Zaehlung fuer die Statistik)
	$gk = isset( $_POST['k'] ) ? sanitize_key( wp_unslash( $_POST['k'] ) ) : '';
	if ( '' !== $gk && function_exists( 'mxz_gefuehrt_liste' ) && isset( mxz_gefuehrt_liste()[ $gk ] ) ) { $gn = get_user_meta( $u, 'mxg_nutz', true ); $gn = is_array( $gn ) ? $gn : array(); $gl = isset( $gn[ $gk ] ) && is_array( $gn[ $gk ] ) ? $gn[ $gk ] : array(); $gl[] = time(); $gn[ $gk ] = array_slice( $gl, -60 ); update_user_meta( $u, 'mxg_nutz', $gn ); }
	// Hörzeit der geführten Meditationen je Tag (für die Zeit-Leiste im Bereich Geführt, zählt ab 1.839.0)
	if ( '' !== $gk && function_exists( 'mxz_gefuehrt_liste' ) && isset( mxz_gefuehrt_liste()[ $gk ] ) ) { $gm = get_user_meta( $u, 'mxg_min', true ); $gm = is_array( $gm ) ? $gm : array(); $gm[ $t ] = (int) ( $gm[ $t ] ?? 0 ) + max( 1, min( 240, (int) ( $_POST['min'] ?? 1 ) ) ); krsort( $gm ); update_user_meta( $u, 'mxg_min', array_slice( $gm, 0, 800, true ) ); }
	// zaehlt auch als Meditationszeit
	if ( function_exists( 'mxz_t' ) ) { global $wpdb; $min = max( 1, min( 240, (int) ( $_POST['min'] ?? 1 ) ) ); $wpdb->insert( mxz_t(), array( 'user_id' => $u, 'zaehler' => 'meditation', 'tag' => $t, 'zeit' => current_time( 'mysql' ), 'art' => 'a', 'wert' => $min ) ); delete_transient( 'mxz_g_meditation_' . $t ); }
	wp_send_json_success();
} );

// ---------------------------------------------------------------------------
// Traumprotokoll und Intention: kommen aus dem Traum-Modul (43), liegen jetzt im Nachtlabor
// ---------------------------------------------------------------------------
function mxnl_von( $setzen = '' ) {
	$u = get_current_user_id();
	if ( '' !== $setzen ) { if ( get_user_meta( $u, 'mxnl_von', true ) !== $setzen ) { update_user_meta( $u, 'mxnl_von', $setzen ); } return $setzen; }
	return 'kt' === get_user_meta( $u, 'mxnl_von', true ) && function_exists( 'mxkt_url' ) ? 'kt' : 'nl';
}
function mxnl_traum_teil( $teil, $von ) {
	if ( ! function_exists( 'mxtr_html' ) ) { return '<div class="mxk-card"><p>Das Traumprotokoll ist gerade nicht verfügbar.</p></div>'; }
	mxnl_von( $von );
	return mxtr_html( get_current_user_id(), $teil );
}
// Alte Adressen ?ansicht=traum und ?ansicht=nachtlabor&n=traum: ein Traum öffnet sich zum Bearbeiten (qt), sonst das Traum-Formular im Nachtlabor.
// Wer im Klartraum-Unterricht (Mentor Portal) einträgt, kommt weiter dorthin zurück.
add_action( 'template_redirect', function () {
	if ( ! is_user_logged_in() || ! function_exists( 'mxco_is_page' ) || ! mxco_is_page() ) { return; }
	$ans = sanitize_key( wp_unslash( $_GET['ansicht'] ?? '' ) ); $alt = 'nachtlabor' === $ans && 'traum' === sanitize_key( wp_unslash( $_GET['n'] ?? '' ) );
	if ( 'traum' !== $ans && ! $alt ) { return; }
	$m = sanitize_key( wp_unslash( $_GET['meld'] ?? '' ) ); $teil = in_array( $m, array( 'vorsatz', 'vgeloescht', 'vart', 'vleer' ), true ) ? 'intention' : ( 'geloescht' === $m ? 'tools' : 'traum' );
	$kt = ! $alt && 'kt' === mxnl_von(); $sid = absint( $_GET['sid'] ?? 0 ); $app = isset( $_GET['app'] ) ? array( 'app' => sanitize_key( wp_unslash( $_GET['app'] ) ) ) : array();
	if ( ! $kt && 'traum' === $teil ) {
		$zu = $sid ? array( 'qt' => $sid ) : array( 'nn' => isset( $_GET['rb'] ) ? 'rb' : ( '' !== $m ? 'traeume' : 'neu' ) );
		wp_safe_redirect( mxco_url( array( 'ansicht' => 'nachtlabor' ) + $zu + $app ) ); exit;
	}
	$rest = array(); foreach ( $_GET as $k => $v ) { if ( ! in_array( $k, array( 'ansicht', 'n', 'v' ), true ) && is_scalar( $v ) ) { $rest[ sanitize_key( $k ) ] = sanitize_text_field( wp_unslash( $v ) ); } }
	wp_safe_redirect( add_query_arg( $rest, $kt ? mxkt_url( array( 'v' => $teil ) ) : mxnl_url( $teil ) ) ); exit;
} );
// Entfernte Seiten (1.1014.0): Meine Reise, Mein eigener Zähler und Geschenke. Alte Lesezeichen landen beim passenden Bereich.
add_action( 'template_redirect', function () {
	$z = array( 'reise' => 'woche', 'eigen' => 'zaehler', 'geschenke' => 'bereich' ); $a = sanitize_key( wp_unslash( $_GET['ansicht'] ?? '' ) );
	if ( isset( $z[ $a ] ) && is_user_logged_in() && function_exists( 'mxco_is_page' ) && mxco_is_page() ) { wp_safe_redirect( mxco_url( array( 'ansicht' => $z[ $a ] ) ) ); exit; }
} );
add_filter( 'mxco_tabs', function ( $t ) { unset( $t['traum'] ); return $t; }, 30 );

// Meine Träume: oben zwei Kacheln (Meine Träume, Deutung), die gewählte klappt darunter auf
function mxnl_traeume_html( $auf = '' ) {
	$u = get_current_user_id();
	$deu = function_exists( 'mxtd_ok' ) && mxtd_ok() && function_exists( 'mxtd_panel' ) ? mxtd_panel( $u ) : '<div class="mxk-card" style="text-align:center;padding:22px 16px"><h3 style="margin:0 0 6px">🔮 Traumdeutung</h3><p class="mxk-small" style="margin:0">Hier kannst du bald deine Träume befragen. Dieser Bereich ist noch nicht freigeschaltet.</p></div>';
	$trm = mxnl_liste_html( $u ) . ( function_exists( 'mxti_panel' ) ? mxti_panel( $u ) : '' ) . (string) ( $GLOBALS['mxnl_fuss'] ?? '' );
	$klick = "var w=this.parentNode.parentNode,k=this.getAttribute('data-k'),o=this.classList.contains('on');w.querySelectorAll('.mxnl-tk').forEach(function(b){b.classList.remove('on')});w.querySelectorAll('.mxnl-tp').forEach(function(p){p.hidden=true});if(!o){this.classList.add('on');w.querySelector('.mxnl-tp[data-k='+k+']').hidden=false}";
	$k = function ( $key, $ic, $t, $sub ) use ( $klick, $auf ) { return '<button type="button" class="mxnl-tk' . ( $auf === $key ? ' on' : '' ) . '" data-k="' . $key . '" onclick="' . esc_attr( $klick ) . '"><span class="ic">' . $ic . '</span><b>' . esc_html( $t ) . '</b><small>' . esc_html( $sub ) . '</small><i class="pf" aria-hidden="true">▾</i></button>'; };
	return mxnl_traum_css() . '<style>.mxnl-t2{margin:0 0 14px}.mxnl-tr{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin:0 0 12px}.mxnl-t2 .mxnl-tk,.mxnl-t2 .mxnl-tk:hover,.mxnl-t2 .mxnl-tk:focus{display:flex;flex-direction:column;align-items:center;gap:2px;padding:12px 8px;border-radius:16px;border:2px solid #cfc3f5;background:#fff;color:#2a1670;text-align:center;cursor:pointer;box-shadow:none;min-height:0;font:inherit}.mxnl-tk .ic{font-size:22px;line-height:1}.mxnl-tk b{font-size:15.5px}.mxnl-tk small{font-size:12.5px;color:#5a567a}.mxnl-tk .pf{font-style:normal;font-size:16px;line-height:1;transition:transform .2s}.mxnl-t2 .mxnl-tk.on{background:#6b46e5;border-color:#6b46e5;color:#fff}.mxnl-tk.on small{color:#e6defc}.mxnl-tk.on .pf{transform:rotate(180deg)}.mxnl-tp{border:2px solid #cfc3f5;border-radius:18px;background:#f3efff;padding:12px}.mxnl-tp[hidden]{display:none}</style>'
		. '<div class="mxnl-t2"><div class="mxnl-tr">' . $k( 't', '📚', 'Meine Träume', 'Liste, Import, Export' ) . $k( 'd', '🔮', 'Deutung', 'Träume befragen' ) . '</div>'
		. '<div class="mxnl-tp" data-k="t"' . ( 't' === $auf ? '' : ' hidden' ) . '>' . $trm . '</div><div class="mxnl-tp" data-k="d"' . ( 'd' === $auf ? '' : ' hidden' ) . '>' . $deu . '</div></div>';
}
function mxnl_html() {
	$n0 = isset( $_GET['n'] ) ? sanitize_key( wp_unslash( $_GET['n'] ) ) : 'heute'; $offen = 'entspannen';
	// Alte Adressen bleiben gültig: Intention und Traumzeichen wohnen jetzt auf Heute, Entspannen bei den Zählern
	if ( in_array( $n0, array( 'heute', 'intention', 'zeichen' ), true ) ) { $n = 'heute'; }
	elseif ( 'lehrplan' === $n0 && function_exists( 'mxacd_url' ) ) { wp_safe_redirect( mxacd_url( 'traeume' ) ); exit; } // den Lehrplan gibt es nicht mehr, die Lektionen stehen in der Academy
	elseif ( in_array( $n0, array( 'entspannen', 'training' ), true ) ) { wp_safe_redirect( mxco_url( array( 'ansicht' => 'zaehler', 'z' => 'entspannen' ) ) ); exit; }
	elseif ( 'lehrplan' === $n0 ) { $n = 'heute'; }
	else { $n = in_array( $n0, array( 'tools', 'kurve', 'deutung' ), true ) ? $n0 : 'heute'; }
	$auf = 'deutung' === $n ? 'd' : ( array_diff( array_keys( $_GET ), array( 'ansicht', 'n', 'v' ) ) ? 't' : '' ); if ( 'deutung' === $n ) { $n = 'tools'; }
	$in = 'tools' === $n ? mxnl_traeume_html( $auf ) : ( 'training' === $n ? mxnl_training_html( $offen ) : ( 'kurve' === $n ? mxnl_kurve_html() : mxnl_heute() ) );
	// Reiter laden den Inhalt darunter nach (keine neue Seite); ohne JavaScript bleiben es normale Links
	$js = '<script>(function(){var nv=document.querySelector(".mxnl-nav"),pn=document.getElementById("mxnl-panel");if(!nv||!pn||!window.fetch||!window.DOMParser)return;nv.addEventListener("click",function(e){var a=e.target.closest("a");if(!a||e.metaKey||e.ctrlKey)return;e.preventDefault();var u=a.getAttribute("href");nv.querySelectorAll("a").forEach(function(x){x.classList.toggle("on",x===a)});pn.innerHTML="<p class=\"mxk-small\" style=\"text-align:center;padding:18px 0\">Lädt …</p>";fetch(u,{credentials:"same-origin"}).then(function(r){return r.text()}).then(function(t){var d=new DOMParser().parseFromString(t,"text/html"),n=d.getElementById("mxnl-panel");if(!n){location.href=u;return}pn.innerHTML=n.innerHTML;pn.querySelectorAll("script").forEach(function(s){var c=document.createElement("script");c.text=s.text;s.replaceWith(c)})}).catch(function(){location.href=u})})})();</script>';
	$sp = array( 'heute' => 'nachtlabor', 'kurve' => 'nachtlabor', 'tools' => 'traumjournal', 'training' => 'entspannen', 'deutung' => 'traumjournal' );
	if ( function_exists( 'mxem_karte' ) ) { $in .= mxem_karte( $sp[ $n ] ); }
	return mxnl_css() . ( function_exists( 'mxz_css_js' ) ? mxz_css_js() : '' ) . mxnl_nav( $n ) . '<div id="mxnl-panel">' . $in . '</div>' . $js
		. '<p class="mxk-small" style="text-align:center;margin:18px 0 4px">🔒 Nur du siehst deine Einträge.</p>';
}

add_filter( 'mxco_tabs', function ( $t ) {
	$e = array( 'Nachtlabor', mxnl_url() ); $n = array();
	foreach ( $t as $k => $x ) { $n[ $k ] = $x; if ( 'zaehler' === $k ) { $n['nachtlabor'] = $e; } }
	return isset( $n['nachtlabor'] ) ? $n : $t + array( 'nachtlabor' => $e );
}, 20 );
// Neue Ansicht (modules/107-nachtlabor-neu.php) zuerst für Administratoren; die bisherige bleibt mit ?alt=1 und auf allen Unterseiten (?n=…)
add_filter( 'mxco_ansicht', function ( $x, $ans, $uid ) {
	if ( 'nachtlabor' !== $ans ) { return $x; }
	if ( function_exists( 'mxnn_aktiv' ) && mxnn_aktiv() ) { return mxnn_html(); }
	return ( function_exists( 'mxnn_ok' ) && mxnn_ok() ? mxnn_alt_leiste() : '' ) . mxnl_html();
}, 10, 3 );

// Auch im Klartraum-Unterricht (Mentor Portal) nutzbar
add_filter( 'mxkt_hub_extra', function ( $h ) {
	return $h . '<a href="' . esc_url( mxkt_url( array( 'v' => 'traum' ) ) ) . '">✍️ Traumjournal<small>Traum eintragen, Details, letzte Einträge</small></a>'
		. '<a href="' . esc_url( mxkt_url( array( 'v' => 'intention' ) ) ) . '">🌙 Intention für die Nacht<small>Absicht setzen und auswerten</small></a>'
		. '<a href="' . esc_url( mxkt_url( array( 'v' => 'entspannen' ) ) ) . '">🌀 Hypnose<small>Abends trainieren, tagsüber üben</small></a>';
} );
add_filter( 'mxkt_view', function ( $x, $v ) {
	if ( 'entspannen' === $v ) { return mxnl_css() . mxnl_entspannen_html(); }
	if ( 'traum' === $v || 'intention' === $v ) { return mxnl_traum_teil( $v, 'kt' ) . ( 'traum' === $v ? (string) ( $GLOBALS['mxtr_fuss'] ?? '' ) : '' ); }
	return $x;
}, 10, 2 );

// ---------------------------------------------------------------------------
// Rückblick: Woche (zum Ausfüllen), Monatsstatistik und Überblick über 16 Wochen
// ---------------------------------------------------------------------------
function mxnl_rb_montag( $tag ) { $t = strtotime( $tag . ' 12:00:00 UTC' ); return gmdate( 'Y-m-d', $t - ( (int) gmdate( 'N', $t ) - 1 ) * DAY_IN_SECONDS ); }
function mxnl_rb_name( $r ) {
	$ea = mxtr_eindruck_lesen( $r->eindruck ); $t = trim( (string) ( $ea['titel'] ?? '' ) ); $arten = mxtr_arten();
	if ( '' === $t ) { $x = trim( preg_replace( '/\s+/', ' ', (string) $r->text ) ); $t = '' !== $x ? mb_substr( $x, 0, 50 ) . ( mb_strlen( $x ) > 50 ? ' …' : '' ) : ( $arten[ $r->art ] ?? 'Traum' ); }
	return date_i18n( 'j.n.', strtotime( $r->tag . ' 12:00:00' ) ) . ' · ' . $t;
}
function mxnl_rb_html( $uid, $teil = 'woche' ) {
	global $wpdb; if ( ! $uid || ! function_exists( 'mxtr_t' ) ) { return ''; } $T = mxtr_t( 'seq' );
	$heute = current_time( 'Y-m-d' ); $mo = mxnl_rb_montag( $heute ); $so = gmdate( 'Y-m-d', strtotime( $mo . ' 12:00:00 UTC' ) + 6 * DAY_IN_SECONDS ); $wk = $mo;
	$alle = get_user_meta( $uid, 'mxnl_rueck', true ); $alle = is_array( $alle ) ? $alle : array(); $mein = isset( $alle[ $wk ] ) && is_array( $alle[ $wk ] ) ? $alle[ $wk ] : array();
	$wr = $wpdb->get_results( $wpdb->prepare( "SELECT id, tag, art, eindruck, text FROM $T WHERE user_id=%d AND tag>=%s AND tag<=%s AND art<>'nichts' ORDER BY tag ASC, id ASC LIMIT 60", $uid, $mo, $so ) );
	$opt = function ( $cur ) use ( $wr ) { $o = '<option value="">– auswählen –</option>'; foreach ( $wr as $r ) { $o .= '<option value="' . (int) $r->id . '"' . selected( (int) $cur, (int) $r->id, false ) . '>' . esc_html( mxnl_rb_name( $r ) ) . '</option>'; } return $o; };
	$b = isset( $mein['b'] ) && is_array( $mein['b'] ) ? $mein['b'] : array();
	$f = '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="mxnl-rbf"><input type="hidden" name="action" value="mxnl_rueck">' . wp_nonce_field( 'mxnl_rueck', '_wpnonce', true, false ) . '<input type="hidden" name="wk" value="' . esc_attr( $wk ) . '">';
	$f .= '<p class="mxk-small">Woche vom ' . esc_html( date_i18n( 'j.n.', strtotime( $mo . ' 12:00:00' ) ) ) . ' bis ' . esc_html( date_i18n( 'j.n.', strtotime( $so . ' 12:00:00' ) ) ) . '</p>';
	if ( $wr ) { $f .= '<label>Welche drei Träume waren am besten?</label>'; $f .= '<div class="mxnl-rbs">'; for ( $i = 0; $i < 3; $i++ ) { $f .= '<select name="best[]">' . $opt( $b[ $i ] ?? 0 ) . '</select>'; } $f .= '</div>'; }
	else { $f .= '<p class="mxk-small">Diese Woche gibt es noch keine Träume im Journal. Trag zuerst welche ein, dann kannst du die besten auswählen.</p>'; }
	// Vorschläge aus den Daten der Woche (zum Antippen, werden ins Feld übernommen)
	$tg = array(); $nk = 0; $np = 0; foreach ( $wr as $r ) { $tg[ $r->tag ] = 1; if ( 'klar' === $r->art ) { $nk++; } if ( 'praeluzid' === $r->art ) { $np++; } } $nt = count( $tg );
	$vf = array(); if ( $nt >= 1 ) { $vf[] = 'Ich habe an ' . $nt . ( 1 === $nt ? ' Tag' : ' Tagen' ) . ' einen Traum erinnert.'; } if ( $nt >= 5 ) { $vf[] = 'Ich schreibe fast jeden Tag auf.'; } if ( $nk >= 1 ) { $vf[] = 'Ich hatte ' . $nk . ( 1 === $nk ? ' Klartraum.' : ' Klarträume.' ); } if ( $np >= 1 ) { $vf[] = 'Ich war kurz davor, im Traum klar zu werden.'; }
	$vf[] = 'Ich nehme mir morgens Zeit zum Aufschreiben.'; $vf[] = 'Meine Reality Checks klappen im Alltag.';
	$vz = array(); if ( $nt < 3 ) { $vz[] = 'Jeden Morgen gleich nach dem Aufwachen aufschreiben, bevor ich aufstehe.'; $vz[] = 'Vor dem Einschlafen sagen: Ich erinnere mich an meine Träume.'; } if ( $nt >= 3 && 0 === $nk ) { $vz[] = 'Mehrmals am Tag einen Reality Check machen.'; $vz[] = 'Abends eine Intention für einen Klartraum setzen.'; } if ( $nk >= 1 ) { $vz[] = 'Den Klartraum länger stabil halten.'; $vz[] = 'Im nächsten Klartraum bewusst etwas ausprobieren.'; }
	$vz[] = 'Ein Traumzeichen wählen und im Alltag darauf achten.'; $vz[] = 'Jeden Abend eine feste Einschlaf-Routine machen.';
	$chips = function ( $liste, $ziel ) { $o = '<div class="mxnl-rbc" data-z="' . $ziel . '">'; foreach ( array_slice( $liste, 0, 4 ) as $t ) { $o .= '<button type="button" data-t="' . esc_attr( $t ) . '">+ ' . esc_html( $t ) . '</button>'; } return $o . '</div>'; };
	$f .= '<details class="mxnl-rbd mxnl-rbm"><summary>✍️ Was klappt, Ziel für nächste Woche</summary><div><label>Was funktioniert schon?</label><p class="mxk-small" style="margin:0 0 6px">Tippe auf einen Vorschlag.</p>' . $chips( $vf, 'funk' ) . '<textarea name="funk" rows="3" maxlength="600">' . esc_textarea( (string) ( $mein['f'] ?? '' ) ) . '</textarea>'
		. '<label>Welches Ziel setzt du für die nächste Woche?</label>' . $chips( $vz, 'ziel' ) . '<textarea name="ziel" rows="2" maxlength="400">' . esc_textarea( (string) ( $mein['z'] ?? '' ) ) . '</textarea>'
		. '<script>(function(){if(window.mxnlRbc)return;window.mxnlRbc=1;document.addEventListener("click",function(e){var b=e.target.closest(".mxnl-rbc button");if(!b)return;e.preventDefault();var f=b.closest("form"),t=f&&f.querySelector("textarea[name="+b.parentNode.getAttribute("data-z")+"]");if(!t)return;t.value=(t.value.trim()?t.value.trim()+" ":"")+b.getAttribute("data-t");t.focus()})})();</script>'
		. '</div></details><button class="mxk-btn">Rückblick speichern</button></form>';
	if ( isset( $_GET['rb'] ) ) { $f = '<p class="mxk-small" style="color:#0a7a3c;font-weight:700">✅ Gespeichert.</p>' . $f; }
	// frühere Rückblicke
	$fr = ''; $n = 0; krsort( $alle );
	foreach ( $alle as $k => $x ) { if ( $k === $wk || ! is_array( $x ) || ( '' === trim( (string) ( $x['f'] ?? '' ) ) && '' === trim( (string) ( $x['z'] ?? '' ) ) ) ) { continue; } if ( ++$n > 6 ) { break; } $fr .= '<div class="mxnl-rbp"><b>Woche ab ' . esc_html( date_i18n( 'j.n.Y', strtotime( $k . ' 12:00:00' ) ) ) . '</b>' . ( ! empty( $x['f'] ) ? '<br>Funktioniert: ' . esc_html( $x['f'] ) : '' ) . ( ! empty( $x['z'] ) ? '<br>Ziel: ' . esc_html( $x['z'] ) : '' ) . '</div>'; }
	if ( $fr ) { $f .= '<details class="mxnl-rbd"><summary>📚 Frühere Rückblicke</summary><div>' . $fr . '</div></details>'; }
	// Monatsstatistik
	$m1 = substr( $heute, 0, 8 ) . '01'; $rm = $wpdb->get_results( $wpdb->prepare( "SELECT tag, art, eindruck FROM $T WHERE user_id=%d AND tag>=%s AND tag<=%s AND art<>'nichts' LIMIT 2000", $uid, $m1, $heute ) );
	$klar = 0; $is = 0; $in = 0; $tage = array(); $pa = array(); $arten = mxtr_arten();
	foreach ( $rm as $r ) { $tage[ $r->tag ] = 1; if ( 'klar' === $r->art ) { $klar++; } $pa[ $r->art ] = ( $pa[ $r->art ] ?? 0 ) + 1; $ea = mxtr_eindruck_lesen( $r->eindruck ); if ( ! empty( $ea['int'] ) ) { $is += (int) $ea['int']; $in++; } }
	$mon = '<div class="mxnl-rbz"><div><b>' . count( $rm ) . '</b><span>Träume</span></div><div><b>' . $klar . '</b><span>davon klar</span></div><div><b>' . count( $tage ) . '</b><span>Tage mit Traum</span></div><div><b>' . ( $in ? number_format_i18n( $is / $in, 1 ) : '–' ) . '</b><span>Ø Gefühl (1–5)</span></div></div>';
	if ( $pa ) { arsort( $pa ); $mon .= '<ul class="mxnl-rbl">'; foreach ( $pa as $a => $c ) { $mon .= '<li>' . esc_html( $arten[ $a ] ?? $a ) . ': <b>' . (int) $c . '</b></li>'; } $mon .= '</ul>'; }
	else { $mon .= '<p class="mxk-small">Diesen Monat ist noch nichts eingetragen.</p>'; }
	// 16 Wochen
	$start = gmdate( 'Y-m-d', strtotime( $mo . ' 12:00:00 UTC' ) - 15 * 7 * DAY_IN_SECONDS ); $r16 = $wpdb->get_results( $wpdb->prepare( "SELECT tag, art FROM $T WHERE user_id=%d AND tag>=%s AND tag<=%s AND art<>'nichts' LIMIT 5000", $uid, $start, $so ) );
	$w = array_fill( 0, 16, array( 0, 0 ) ); $s0 = strtotime( $start . ' 12:00:00 UTC' );
	foreach ( $r16 as $r ) { $i = (int) floor( ( strtotime( $r->tag . ' 12:00:00 UTC' ) - $s0 ) / ( 7 * DAY_IN_SECONDS ) ); if ( $i >= 0 && $i < 16 ) { $w[ $i ][0]++; if ( 'klar' === $r->art ) { $w[ $i ][1]++; } } }
	$mx = 1; $gs = 0; $gk = 0; foreach ( $w as $x ) { $mx = max( $mx, $x[0] ); $gs += $x[0]; $gk += $x[1]; }
	$bar = '<div class="mxnl-rbb">'; foreach ( $w as $i => $x ) { $bar .= '<div title="Woche ' . ( $i + 1 ) . ': ' . $x[0] . ' Träume, ' . $x[1] . ' klar"><span class="v">' . ( $x[0] ?: '' ) . '</span><i style="height:' . (int) round( $x[0] / $mx * 70 ) . 'px"><u style="height:' . ( $x[0] ? (int) round( $x[1] / $x[0] * 100 ) : 0 ) . '%"></u></i></div>'; } $bar .= '</div>';
	$ue = $bar . '<p class="mxk-small">Die letzten 16 Wochen, links die älteste. Jede Säule zeigt die Träume der Woche, der dunkle Teil davon die Klarträume. Zusammen: <b>' . $gs . '</b> Träume, davon <b>' . $gk . '</b> klar.</p>';
	$css = '<style>.mxbo-sec{border-radius:20px;margin:16px 0;overflow:hidden;border:2px solid var(--c2)}.mxbo-sec .sh{padding:13px 16px;font-size:17px;font-weight:700;color:#fff;background:var(--c1)}.mxbo-sec .sb{padding:14px 14px 4px;background:var(--c3)}.mxbo-sec.s-rb{--c1:#b45309;--c2:#f1d3a4;--c3:#fff7ea}.mxnl-rbf label{display:block;font-weight:700;margin:12px 0 6px}.mxnl-rbf select,.mxnl-rbf textarea{width:100%;box-sizing:border-box;margin:0 0 6px;font-size:16px}.mxnl-rbf .mxk-btn{margin:8px 0 14px}.mxnl-rbc{display:flex;flex-wrap:wrap;gap:6px;margin:0 0 8px}.mxnl-rbc button{width:auto;min-height:0;padding:7px 12px;border-radius:999px;border:1px solid #e3b56d!important;background:#fff!important;color:#7a3d05!important;font-size:14px;font-weight:600;cursor:pointer;box-shadow:none!important;text-align:left;line-height:1.3}.mxnl-rbp{padding:8px 0;border-top:1px solid #f1d3a4;font-size:15px}'
		. '.mxnl-rbd{margin:0 0 12px;border-radius:14px;background:#fff;border:1px solid #f1d3a4}.mxnl-rbd>summary{cursor:pointer;padding:14px 16px;font-weight:800;font-size:16.5px;color:#14112b;list-style:none}.mxnl-rbd>summary::-webkit-details-marker{display:none}.mxnl-rbd>summary:after{content:"+";float:right;color:#b45309;font-size:20px;line-height:1}.mxnl-rbd[open]>summary:after{content:"\2212"}.mxnl-rbd>div{padding:0 16px 8px}'
		. '.mxnl-rbz{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:8px;margin:0 0 10px}.mxnl-rbz div{background:#fff7ea;border:1px solid #f1d3a4;border-radius:12px;padding:10px 4px;text-align:center}.mxnl-rbz b{display:block;font-size:22px;color:#14112b}.mxnl-rbz span{font-size:12.5px;color:#5c5775}@media(max-width:520px){.mxnl-rbz{grid-template-columns:repeat(2,minmax(0,1fr))}}.mxnl-rbl{margin:0 0 8px 18px}'
		. '.mxnl-rbb{display:grid;grid-template-columns:repeat(16,minmax(0,1fr));gap:4px;align-items:end;height:100px;margin:6px 0 6px}.mxnl-rbb>div{display:flex;flex-direction:column;justify-content:flex-end;align-items:center;height:100%}.mxnl-rbb .v{font-size:11px;color:#5c5775;line-height:1.2}.mxnl-rbb i{display:flex;flex-direction:column;justify-content:flex-end;width:100%;min-height:3px;background:#f1d3a4;border-radius:5px 5px 0 0;overflow:hidden}.mxnl-rbb u{display:block;background:#b45309;width:100%}</style>';
	if ( 'stat' === $teil ) {
		return $css . '<section class="mxbo-sec s-rb"><div class="sh">📅 Monat und 16 Wochen</div><div class="sb">'
			. '<details class="mxnl-rbd" open><summary>📅 Dieser Monat</summary><div>' . $mon . '</div></details>'
			. '<details class="mxnl-rbd" open><summary>📊 16 Wochen im Überblick</summary><div>' . $ue . '</div></details>'
			. '</div></section>';
	}
	return $css . '<section class="mxbo-sec s-rb"><div class="sh">📝 Wochenrückblick</div><div class="sb">' . $f . '</div></section>';
}
add_action( 'admin_post_mxnl_rueck', function () {
	if ( ! is_user_logged_in() ) { wp_die( 'Bitte melde dich an.' ); } check_admin_referer( 'mxnl_rueck' ); global $wpdb; $uid = get_current_user_id();
	$wk = sanitize_text_field( wp_unslash( $_POST['wk'] ?? '' ) ); if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $wk ) ) { wp_safe_redirect( mxco_url( array( 'ansicht' => 'nachtlabor', 'nn' => 'rb' ) ) ); exit; }
	$ids = array(); foreach ( (array) ( $_POST['best'] ?? array() ) as $i ) { $i = (int) $i; if ( $i > 0 && ! in_array( $i, $ids, true ) && $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . mxtr_t( 'seq' ) . ' WHERE id=%d AND user_id=%d', $i, $uid ) ) ) { $ids[] = $i; } }
	$alle = get_user_meta( $uid, 'mxnl_rueck', true ); $alle = is_array( $alle ) ? $alle : array();
	$alle[ $wk ] = array( 'b' => array_slice( $ids, 0, 3 ), 'f' => mb_substr( trim( sanitize_textarea_field( wp_unslash( $_POST['funk'] ?? '' ) ) ), 0, 600 ), 'z' => mb_substr( trim( sanitize_textarea_field( wp_unslash( $_POST['ziel'] ?? '' ) ) ), 0, 400 ) );
	krsort( $alle ); $alle = array_slice( $alle, 0, 80, true ); update_user_meta( $uid, 'mxnl_rueck', $alle );
	wp_safe_redirect( mxco_url( array( 'ansicht' => 'nachtlabor', 'rb' => '1', 'nn' => 'rb' ) ) ); exit;
} );
