<?php
/**
 * Matrixxer Core – Modul: Nachtlabor (kostenlose Community-Version, ohne KI).
 * Ansicht ?ansicht=nachtlabor mit Unterseiten ?n=heute|lehrplan|zeichen|kurve.
 * Enthaelt: Tages-Checkliste, Reality-Check- und Austrittszaehler (aus dem Zaehler-Modul), Wecker-Plan,
 * Traumzeichen, 28-Tage-Kurve und einen Mini-Lehrplan mit einer Lektion + Uebung (8 Lektionen).
 * Das grosse Nachtlabor mit Luna bleibt im Portal (79-klartraum-labor.php).
 */
defined( 'ABSPATH' ) || exit;

function mxnl_url( $n = '' ) { return mxco_url( array( 'ansicht' => 'nachtlabor' ) + ( $n && 'heute' !== $n ? array( 'n' => $n ) : array() ) ); }

// ---------------------------------------------------------------------------
// Tages-Checkliste. EINE Quelle (user_meta mxnl_tag) für Nachtlabor und Klartraum-Unterricht im Portal:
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
function mxnl_post_ok() { if ( ! is_user_logged_in() ) { wp_die( 'Bitte melde dich an.' ); } check_admin_referer( 'mxnl' ); }
add_action( 'admin_post_mxnl_tag', function () {
	mxnl_post_ok(); mxnl_ticks_setzen( array_keys( mxnl_plan() ), (array) ( $_POST['t'] ?? array() ) );
	wp_safe_redirect( add_query_arg( 'ok', '1', mxnl_url() ) ); exit;
} );

// ---------------------------------------------------------------------------
// Mini-Lehrplan: 8 Lektionen mit je einer Uebung (alle offen)
// ---------------------------------------------------------------------------
function mxnl_lehrplan() {
	return array(
		1 => array( 'Traumerinnerung', "Wer sich nicht an Träume erinnert, kann sie auch nicht erkennen. Darum beginnt alles hier.\nDie ersten Sekunden nach dem Aufwachen sind entscheidend: Bleib liegen, bewege dich nicht und frage dich eine Minute lang: Was war gerade?", 'Jeden Morgen 60 Sekunden still liegen und ein Stichwort oder einen Satz aufschreiben. Auch „nichts erinnert“ eintragen. Der Reiter „Traumjournal“ hilft dir dabei.' ),
		2 => array( 'Reality Checks', "Ein Reality Check ist eine ernst gemeinte Frage: Träume ich gerade? Und dann wirklich prüfen.\nHände anschauen, einen Text zweimal lesen, Nase zuhalten und atmen. Im Traum verhält sich das oft anders.\nWichtig ist die echte Erwartung. Nur wenn du es wirklich wissen willst, wird der Check zur Gewohnheit, die auch im Traum auftaucht.", 'Such dir einen Anker (zum Beispiel Toilette, Türklinke, Spiegel). Immer dort machst du einen Check. Ziel: zehn echte Checks am Tag, getippt im Zähler Reality Check.' ),
		3 => array( 'Die Absicht vor dem Einschlafen', "Der Kopf nimmt mit in die Nacht, was zuletzt in ihm war. Ein klarer Satz vor dem Einschlafen lenkt die Aufmerksamkeit.\nSprich ihn ruhig und ohne Druck, zum Beispiel: „Heute Nacht erkenne ich, dass ich träume.“ Stell dir dabei kurz vor, wie du im Traum einen Check machst.", 'Jeden Abend deinen Satz sprechen, dir die Szene kurz vorstellen und unter „Intention“ eintragen. Morgens im Reiter „Traumjournal“ schauen, was passiert ist.' ),
		4 => array( 'Traumzeichen finden', "Viele Träume haben Wiederholungen: dieselben Orte, Menschen, Dinge oder Gefühle. Das sind deine Traumzeichen.\nWenn du sie kennst, kannst du sie tagsüber üben: Immer wenn du so etwas siehst, machst du einen Check. Dasselbe Zeichen im Traum wird dann zum Weckruf.", 'Lies dein Traumprotokoll der letzten Zeit und trag mindestens drei Traumzeichen unter „Traumzeichen“ ein. Achte in den nächsten Tagen auf sie im Alltag.' ),
		5 => array( 'Das Traumfenster', "Gegen Ende der Nacht werden die Träume länger und lebendiger. Wer dann kurz wach wird, hat die besten Chancen auf einen Klartraum.\nDer Wecker-Plan rechnet dir aus, wann das Fenster ist. Nach dem Aufwachen bleibst du kurz wach, wiederholst deine Absicht und schläfst mit dem Gedanken wieder ein: Beim nächsten Traum erkenne ich es.", 'Rechne dir mit dem Wecker-Plan zwei Weckzeiten aus und probiere eine davon aus. Danach Stichwort aufschreiben. Wenn die Nacht zu kurz wird, lass es lieber, Schlaf geht vor.' ),
		6 => array( 'Bewusst bleiben', "Klarträume werden stabiler, wenn du tagsüber öfter bewusst bist. Wer im Alltag spürt, wo er ist und was er fühlt, tut das auch im Traum leichter.\nBei jedem Check: kurz anhalten, Körper spüren, Atem bemerken, schauen, was um dich ist.", 'Tippe jeden Tag mindestens fünf Mal „Bewusst geworden“ und mach dazu eine kleine Atempause. Atmen findest du in der Community.' ),
		7 => array( 'Im Traum stabil bleiben', "Wenn du im Traum erkennst, dass du träumst, ist die größte Herausforderung, ruhig zu bleiben. Aufregung weckt dich oft auf.\nMit diesen Dingen bleibst du dran: Hände aneinander reiben, den Boden spüren, in Ruhe schauen, dem Traum etwas Zeit geben. Und du musst nichts erreichen. Schauen und staunen reicht.", 'Stell dir jeden Abend vor, wie du im Traum erkennst, dass du träumst, ruhig atmest und die Hände reibst. Wenn es passiert, trage es im Zähler unter „Klartraum“ ein.' ),
		8 => array( 'Rückblick und nächster Schritt', "Schau dir an, was seit deinem Start passiert ist. Die Kurve zeigt dir, wie sich deine Traumerinnerung entwickelt hat, und die Zähler, wie oft du dran warst.\nFrag dich: Was hat bei mir am meisten gewirkt? Was lasse ich bleiben, was mache ich weiter?", 'Sieh dir die Kurve an und schreib auf, welche zwei Gewohnheiten du behältst. Wenn du tiefer gehen willst: Das Portal (ab 2027) bietet persönlichen Einzelunterricht mit Luna.' ),
	);
}
function mxnl_start() {
	$u = get_current_user_id(); $s = (string) get_user_meta( $u, 'mxnl_start', true );
	if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $s ) ) { $s = current_time( 'Y-m-d' ); update_user_meta( $u, 'mxnl_start', $s ); }
	return $s;
}
// Lektionen: alle sind offen. "Jetzt" ist die erste, die du noch nicht als erledigt markiert hast.
function mxnl_erledigt() { $d = get_user_meta( get_current_user_id(), 'mxnl_done', true ); return is_array( $d ) ? array_map( 'intval', $d ) : array(); }
function mxnl_woche_jetzt() { $e = mxnl_erledigt(); $n = count( mxnl_lehrplan() ); for ( $i = 1; $i <= $n; $i++ ) { if ( ! in_array( $i, $e, true ) ) { return $i; } } return $n; }
add_action( 'admin_post_mxnl_lekt', function () {
	mxnl_post_ok(); $nr = (int) ( $_POST['nr'] ?? 0 ); $e = mxnl_erledigt();
	if ( $nr >= 1 && $nr <= count( mxnl_lehrplan() ) ) { $e = in_array( $nr, $e, true ) ? array_values( array_diff( $e, array( $nr ) ) ) : array_merge( $e, array( $nr ) ); update_user_meta( get_current_user_id(), 'mxnl_done', array_values( array_unique( $e ) ) ); }
	wp_safe_redirect( mxnl_url( 'lehrplan' ) ); exit;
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
	return '<style>.mxnl-nav{display:flex;gap:8px;flex-wrap:wrap;margin:0 0 14px;padding:10px;border-radius:20px;background:linear-gradient(135deg,#2a1670,#5b34d1);box-shadow:0 4px 14px rgba(43,22,112,.35)}.mxnl-nav a{flex:1 1 auto;text-align:center;padding:10px 14px;border-radius:999px;border:1px solid rgba(255,255,255,.28);background:rgba(255,255,255,.12);color:#fff!important;font-weight:800;font-size:15px;text-decoration:none!important}.mxnl-nav a.on{background:linear-gradient(135deg,#e9cf86,#b88a2e);border-color:#e9cf86;color:#241800!important}@media(max-width:560px){.mxnl-nav{gap:6px;margin:0 0 12px;padding:8px}.mxnl-nav a{flex:1 1 auto;padding:13px 6px!important;font-size:14px!important;line-height:1.1!important;min-height:44px;white-space:nowrap;display:flex;align-items:center;justify-content:center;box-sizing:border-box}.mxnl-nav a .e{display:none}}'
		. '.mxnl-chk label{display:flex;gap:10px;align-items:flex-start;padding:10px 0;border-top:1px solid #e6e0fa;cursor:pointer;text-align:left}.mxnl-chk label:first-child{border-top:0}.mxnl-chk input{margin-top:3px;width:20px;height:20px;flex:0 0 auto}.mxnl-chk span{line-height:1.4}'
		. '.mxnl-zl{display:flex;justify-content:space-between;gap:10px;align-items:center;padding:9px 0;border-top:1px solid #e6e0fa}.mxnl-zaehl{display:grid;grid-template-columns:1fr 1fr;gap:12px;margin:0 0 14px}@media(max-width:560px){.mxnl-zaehl{grid-template-columns:1fr}}'
		. '.mxnl-w{display:flex;gap:12px;align-items:flex-start}.mxnl-wn{flex:0 0 auto;width:38px;height:38px;border-radius:50%;background:#efe9ff;color:#5b34d1;font-weight:800;display:flex;align-items:center;justify-content:center}.mxnl-w.jetzt .mxnl-wn{background:#5b34d1;color:#fff}.mxnl-w.zu{opacity:.6}'
		. '.mxnl-ue{margin:10px 0 0;padding:12px 14px;border-radius:14px;background:#fdf6df;border-left:5px solid #e0a93a}</style>';
}
function mxnl_nav( $n ) {
	$t = array( 'heute' => '🌙 Heute', 'traum' => '✍️ Traumjournal', 'training' => '🎯 Training', 'kurve' => '📈 Auswertung' ); $h = '<nav class="mxnl-nav" aria-label="Nachtlabor">';
	foreach ( $t as $k => $l ) { $p = explode( ' ', $l, 2 ); $h .= '<a class="' . ( $k === $n ? 'on' : '' ) . '" href="' . esc_url( mxnl_url( $k ) ) . '"><span class="e">' . esc_html( $p[0] ) . '</span> ' . esc_html( $p[1] ) . '</a>'; }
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
		'int' => array( '🌙', 'Intention für die Nacht', ! empty( $r['vors'] ), mxnl_url() . '#traumritual', 'abend' ),
		'ent' => array( '🌀', 'Entspannt / geübt', $ent, mxnl_url( 'training' ), 'abend' ),
		'tra' => array( '✍️', 'Traum aufgeschrieben', ! empty( $r['traum'] ), mxnl_url( 'traum' ), 'morgen' ),
	);
	$abend = mxnl_stunde() >= 15; $reihe = $abend ? array( 'int', 'ent', 'tra' ) : array( 'tra', 'int', 'ent' ); $jetzt = false; $h = '';
	foreach ( $reihe as $k ) {
		$z = $zeilen[ $k ]; $dran = ! $z[2] && ! $jetzt && ( ( $abend && 'abend' === $z[4] ) || ( ! $abend && 'morgen' === $z[4] ) ); if ( $dran ) { $jetzt = true; }
		$h .= '<a class="mxnl-sz' . ( $z[2] ? ' ok' : '' ) . ( $dran ? ' dran' : '' ) . '" href="' . esc_url( $z[3] ) . '"><span class="ic">' . $z[0] . '</span><span class="tx">' . esc_html( $z[1] ) . '</span><span class="st">' . ( $z[2] ? '✅' : ( $dran ? 'Jetzt dran' : '○' ) ) . '</span></a>';
	}
	return '<style>.mxnl-st2{padding:12px 14px;border-radius:18px;background:linear-gradient(135deg,#1c1250,#3b2a9a);color:#fff;margin:0 0 14px}.mxnl-st2 h3{margin:0;color:#fff;font-size:18px;display:inline}.mxnl-st2 p{margin:0 0 8px;font-size:13px;color:#d9d2ff}.mxnl-sr{display:grid;grid-template-columns:repeat(3,1fr);gap:8px}@media(max-width:700px){.mxnl-sr{grid-template-columns:1fr;gap:5px}.mxnl-st2{padding:10px 12px}}.mxnl-duo{display:grid;grid-template-columns:1fr 1fr;gap:14px;align-items:start;margin:0 0 14px}.mxnl-duo>.mxk-card,.mxnl-duo .mxk-card{margin:0}@media(max-width:860px){.mxnl-duo{grid-template-columns:1fr}}.mxnl-sz{display:flex;align-items:center;gap:8px;padding:8px 11px;margin:0;border-radius:12px;background:rgba(255,255,255,.1);color:#fff!important;text-decoration:none!important;font-weight:700}.mxnl-sz .tx{flex:1}.mxnl-sz .st{font-size:13.5px;opacity:.9}.mxnl-sz.ok{background:rgba(70,200,120,.28)}.mxnl-sz.dran{background:#e9cf86;color:#241800!important}.mxnl-sz.dran .st{font-weight:800;opacity:1}</style>'
		. '<div class="mxk-card mxnl-i mxnl-st2"><h3>🌙 Dein Nachtlabor heute</h3> <span style="font-size:13px;color:#d9d2ff">· abends Intention und Entspannen, morgens Traum</span><div class="mxnl-sr" style="margin-top:8px">' . $h . '</div></div>';
}
// Training = Praxis (Entspannen, Traumzeichen) und Theorie (Lehrplan) in einem Reiter
// Intention-Karte für Heute: nur Setzen, der Verlauf und die Auswertung wohnen in der Auswertung
function mxnl_intention_karte( $uid ) {
	if ( ! function_exists( 'mxtr_vorsatz_html' ) ) { return ''; } $GLOBALS['mxtr_ohne_verlauf'] = 1; $h = mxtr_vorsatz_html( $uid ); unset( $GLOBALS['mxtr_ohne_verlauf'] ); return $h;
}
function mxnl_training_html( $offen = 'entspannen' ) {
	$sec = function ( $id, $kopf, $sub, $inner, $farbe ) use ( $offen ) { return '<details class="mxnl-ts" id="mxnl-' . $id . '" style="--c:' . $farbe . '"' . ( $offen === $id ? ' open' : '' ) . '><summary><span><b>' . $kopf . '</b><small>' . esc_html( $sub ) . '</small></span></summary><div class="in">' . $inner . '</div></details>'; };
	$h = '<style>.mxnl-ts{margin:0 0 14px;border-radius:18px;border:2px solid var(--c);background:#fff;overflow:hidden}.mxnl-ts>summary{cursor:pointer;list-style:none;padding:14px 16px;background:var(--c);color:#fff}.mxnl-ts>summary::-webkit-details-marker{display:none}.mxnl-ts>summary span{display:block}.mxnl-ts>summary b{display:block;font-size:18px}.mxnl-ts>summary small{display:block;font-size:13.5px;opacity:.92;margin-top:2px}.mxnl-ts .in{padding:12px}.mxnl-ts .in>.mxk-card:first-child{margin-top:0}</style>';
	$h .= '<div class="mxk-card"><h3 style="margin:0 0 4px">🎯 Training</h3><p class="mxk-small" style="margin:0">Praxis und Theorie an einem Ort: Entspannen üben und der Lehrplan.</p></div>';
	$h .= $sec( 'entspannen', '🌀 Praxis: Entspannen', 'Abends trainieren, tagsüber üben', mxnl_entspannen_html(), '#4b2fd0' );
	$h .= $sec( 'lehrplan', '📚 Theorie: Lehrplan', 'Kurze Lektionen mit je einer Übung', mxnl_lehrplan_html(), '#c2417d' );
	return $h;
}
// Klartraum (Knopf im Reality-Check-Zaehler) traegt den Tag auch im Traumjournal als Klartraum ein
add_action( 'mxz_klartraum_moment', function ( $uid, $tag ) {
	if ( ! function_exists( 'mxtr_t' ) ) { return; }
	global $wpdb; $n = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . mxtr_t( 'seq' ) . " WHERE user_id=%d AND tag=%s AND art='klar'", $uid, $tag ) );
	if ( ! $n ) { mxtr_seq_add( $uid, $tag, array( 'art' => 'klar' ) ); }
	if ( function_exists( 'mxcb_pruefe' ) ) { mxcb_pruefe( $uid ); }
}, 10, 2 );
function mxnl_zaehler_karte( $slug, $icon ) {
	if ( ! function_exists( 'mxz_c' ) ) { return ''; }
	$c = mxz_c( $slug ); if ( ! $c ) { return ''; }
	$s = mxz_stand( get_current_user_id(), $c ); $zur = home_url( add_query_arg( null, null ) );
	$h = '<div class="mxk-card mxnl-zk"><div class="mxnl-zh" style="display:flex;gap:12px;align-items:center"><div class="mxnl-zi" style="font-size:26px;line-height:1">' . $icon . '</div><div><b style="font-size:16px">' . esc_html( $c['titel'] ) . ': heute ' . esc_html( $s['heute_txt'] ) . '</b><br><span class="mxk-small mxnl-st">' . (int) $s['woche'] . ' in 7 Tagen · ' . (int) $s['serie'] . ' Tage in Folge · ' . (int) $s['gesamt'] . ' insgesamt</span>' . ( 'reality' === $slug ? mxnl_klar_zeile() : '' ) . '</div></div><div class="mxnl-zb" style="display:flex;gap:8px;flex-wrap:wrap;margin-top:8px">';
	$h .= mxz_form( 'mxz_plus', $c, 'austritte' === $slug ? 'Versuch, hat nicht geklappt' : $c['knopf'], 'mxk-btn', array( 'art' => 'a', 'zurueck' => $zur ) );
	if ( '' !== $c['knopf2'] ) { $h .= mxz_form( 'mxz_plus', $c, 'austritte' === $slug ? 'Versuch, hat geklappt' : $c['knopf2'], 'mxk-btn mxk-btn2', array( 'art' => 'b', 'zurueck' => $zur ) ); }
	if ( 'reality' === $slug ) { foreach ( array_slice( mxnl_klar_arten(), 1, null, true ) as $a => $t ) { $h .= mxz_form( 'mxz_plus', $c, $t[0], 'mxk-btn mxk-btn2 mxnl-mini', array( 'art' => $a, 'zurueck' => $zur ) ); } }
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
add_action( 'wp_ajax_mxnl_qe', function () {
	check_ajax_referer( 'mxnl_qe', 'n' ); $uid = get_current_user_id();
	if ( ! $uid || ! function_exists( 'mxtr_seq_add' ) ) { wp_send_json_error( 'nein' ); }
	if ( function_exists( 'mxco_stand' ) && ! mxco_stand( $uid ) ) { wp_send_json_error( 'nein' ); }
	$nichts = ! empty( $_POST['nichts'] ); $t = trim( sanitize_textarea_field( wp_unslash( $_POST['t'] ?? '' ) ) ); $t = function_exists( 'mxtr_len' ) ? mxtr_len( $t, 5000 ) : mb_substr( $t, 0, 5000 );
	if ( ! $nichts && '' === $t ) { wp_send_json_error( 'leer' ); }
	mxtr_seq_add( $uid, current_time( 'Y-m-d' ), $nichts ? array( 'art' => 'nichts', 'wann' => 'nacht' ) : array( 'art' => 'traum', 'wann' => 'nacht', 'text' => $t ) );
	wp_send_json_success( array( 'msg' => $nichts ? 'Eingetragen: nichts erinnert.' : 'Eingetragen. Danke!' ) );
} );
function mxnl_heute() {
	$ticks = mxnl_ticks_heute(); $plan = mxnl_plan(); $n = count( $ticks );
	$w = mxnl_woche_jetzt(); $lp = mxnl_lehrplan();
	$intro = mxnl_status_karte( get_current_user_id() ); $jetzt = '';
	if ( false ) { $okk = mxa_nl_ok( get_current_user_id(), true ); if ( is_array( $okk ) && empty( $okk['vors'] ) ) { $jetzt = '<div class="mxnl-jetzt" style="margin:0 0 14px">' . mxtr_vorsatz_html( get_current_user_id() ) . (string) ( $GLOBALS['mxtr_va'] ?? '' ) . '</div>'; } }
	$qe = '<div class="mxk-card mxnl-qe"><h4 style="margin:0 0 8px;font-size:16px;line-height:1.25">📓 Schnell notieren</h4><textarea id="mxnl-qt" rows="3" maxlength="2000" placeholder="Stichworte reichen …" aria-label="Traum" style="width:100%;box-sizing:border-box;font-size:16px;min-height:74px"></textarea><p style="margin:8px 0 0;display:flex;gap:8px;flex-wrap:wrap"><button type="button" class="mxk-btn" id="mxnl-qb" style="padding:9px 16px;min-height:0">Speichern</button><button type="button" class="mxk-btn mxk-btn2" id="mxnl-qn" style="padding:9px 14px;min-height:0">Nichts erinnert</button></p><p class="mxk-small" id="mxnl-qm" style="margin:8px 0 0;font-size:13px;line-height:1.3;white-space:nowrap"><style>#mxnl-qm a{color:#4b2fd0!important;font-weight:700;text-decoration:underline}</style><a href="' . esc_url( function_exists( 'mxco_url' ) ? mxco_url( array( 'ansicht' => 'traum' ) ) : '#' ) . '">Zum Traumjournal &rsaquo;</a></p>'
		. '<script>(function(){var b=document.getElementById("mxnl-qb"),n=document.getElementById("mxnl-qn"),t=document.getElementById("mxnl-qt"),m=document.getElementById("mxnl-qm");if(!b||b.getAttribute("data-js"))return;b.setAttribute("data-js","1");function go(x){var d=new FormData();d.append("action","mxnl_qe");d.append("n",' . wp_json_encode( wp_create_nonce( 'mxnl_qe' ) ) . ');d.append("t",t.value);if(x)d.append("nichts","1");fetch(' . wp_json_encode( admin_url( 'admin-ajax.php' ) ) . ',{method:"POST",body:d,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){if(j&&j.success){t.value="";m.textContent="✅ "+j.data.msg}else{m.textContent="Bitte erst etwas schreiben."}})["catch"](function(){m.textContent="Das hat nicht geklappt. Bitte noch einmal."})}b.addEventListener("click",function(){go(false)});n.addEventListener("click",function(){go(true)})})();</script></div>';
	$lehr = '<div class="mxk-card mxnl-le"><h4 style="margin:0 0 4px">📚 Lehrplan: Lektion ' . (int) $w . ', ' . esc_html( $lp[ $w ][0] ) . '</h4><p class="mxk-small" style="margin:0 0 10px">' . esc_html( $lp[ $w ][2] ) . '</p><a class="mxk-btn mxk-btn2" href="' . esc_url( mxnl_url( 'lehrplan' ) ) . '">Zur Lektion</a></div>';
	$meintag = '<form style="display:contents" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxnl_tag">' . wp_nonce_field( 'mxnl', '_wpnonce', true, false )
		. '<div class="mxk-card mxnl-tj"><h4 style="margin:0 0 4px">☀️ Mein Tag im Nachtlabor</h4><p class="mxk-small" style="margin:0 0 6px"><b>' . (int) $n . ' von ' . count( $plan ) . '</b> Schritten heute. Du musst nicht alles schaffen, es zählt die Richtung.</p><div class="mxnl-chk">';
	foreach ( $plan as $k => $l ) { $meintag .= '<label><input type="checkbox" name="t[]" value="' . esc_attr( $k ) . '"' . ( in_array( $k, $ticks, true ) ? ' checked' : '' ) . '><span>' . esc_html( $l ) . '</span></label>'; }
	$meintag .= '</div><p style="margin:10px 0 0"><button class="mxk-btn">Speichern</button>' . ( isset( $_GET['ok'] ) ? ' <span class="mxk-small">Gespeichert.</span>' : '' ) . '</p></div></form>';
	$h = '<style>.mxnl-top{display:grid;grid-template-columns:1fr 1fr;gap:14px;align-items:stretch;margin:0 0 14px}.mxnl-top .mxk-card{margin:0}.mxnl-top .mxnl-l{display:flex;flex-direction:column;gap:14px}.mxnl-top .mxnl-l .mxk-card:last-child{flex:1}.mxnl-i{margin:0 0 14px}'
		. '.mxnl-tj{display:flex;flex-direction:column}.mxnl-tj form{flex:1;display:flex;flex-direction:column}.mxnl-tj textarea{flex:1;min-height:150px;width:100%;box-sizing:border-box;font-size:16px}'
		. '.mxnl-cz{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:14px}.mxnl-l .mxnl-cz .mxk-card{flex:none!important}.mxnl-cz .mxk-card{margin:0;padding:14px 16px}.mxnl-cz .mxnl-mini{padding:5px 10px!important;font-size:12.5px!important}.mxnl-cz .mxk-btn{padding:8px 13px!important;font-size:14px!important;min-height:0!important;margin:0!important}.mxnl-cz form{margin:0}'
		. '@media(max-width:860px){.mxnl-top{display:grid;grid-template-columns:1fr 1fr;gap:10px}.mxnl-top .mxnl-l{display:contents}.mxnl-i{order:1}.mxnl-cz{display:contents}.mxnl-cz .mxk-card,.mxnl-qe{order:2}.mxnl-tj{order:3;grid-column:1/-1}.mxnl-le{order:4;grid-column:1/-1}.mxnl-i h3{font-size:17px}.mxnl-tj textarea{min-height:120px}.mxnl-cz .mxk-card{padding:10px!important}.mxnl-zh{gap:8px!important;align-items:flex-start!important}.mxnl-zi{font-size:20px!important}.mxnl-zh b{font-size:14px!important;line-height:1.25;display:block}.mxnl-st,.mxnl-lk{display:none!important}.mxnl-zb{flex-direction:column;gap:6px!important;margin-top:8px!important}.mxnl-zb form{width:100%}.mxnl-zb .mxk-btn{width:100%!important;font-size:12.5px!important;line-height:1.2!important;padding:8px 6px!important;box-sizing:border-box;white-space:normal}}</style>'
		. $intro . '<div class="mxnl-duo">' . mxnl_zeichen_html() . mxnl_intention_karte( get_current_user_id() ) . '</div><div class="mxnl-top"><div class="mxnl-l">' . $qe . '<div class="mxnl-cz">' . mxnl_zaehler_karte( 'reality', '👁' ) . mxnl_zaehler_karte( 'austritte', '🚀' ) . '</div></div><div class="mxnl-l">' . $lehr . '</div></div>';
	$h .= '<div class="mxk-card"><h4 style="margin:0 0 6px">🌀 Entspannen: abends trainieren, tagsüber üben</h4><p class="mxk-small" style="margin:0 0 6px">🌙 <b>Abends trainieren:</b> dunkel und langsam, zum Einschlafen mit deinem Satz.<br>☀️ <b>Tagsüber üben:</b> kurz und hell, mit der Frage „Träume ich?“.</p><a class="mxk-btn" href="' . esc_url( mxnl_url( 'entspannen' ) ) . '">Bildschirm starten</a></div>';
	$h .= '<div class="mxk-card"><h4 style="margin:0 0 6px">⏰ Wecker-Plan für das Traumfenster</h4><p class="mxk-small">Gegen Ende der Nacht sind Träume am längsten und lebendigsten. Gib ein, wann du ins Bett gehst, dann siehst du gute Weckzeiten (15 Minuten Einschlafen sind eingerechnet).</p>'
		. '<label class="mxkt-l" for="mxnl-bett">Ich gehe ins Bett um</label><input type="time" id="mxnl-bett" value="23:00" style="max-width:160px;padding:10px 12px;border-radius:12px;border:1px solid #b9a6f5;font:inherit"><div id="mxnl-wz" style="margin-top:10px"></div>'
		. '<script>(function(){var i=document.getElementById("mxnl-bett"),o=document.getElementById("mxnl-wz");function p(n){return(n<10?"0":"")+n}function r(){var v=i.value.split(":");if(v.length<2){o.textContent="";return}var m=parseInt(v[0],10)*60+parseInt(v[1],10)+15,t=[[4.5,"nach 3 Zyklen: kurzer Weckversuch, gut für ein Stichwort"],[6,"nach 4 Zyklen: gutes Fenster, um die Absicht zu wiederholen"],[7.5,"nach 5 Zyklen: lange Träume, sanft aufwachen"]],h="";t.forEach(function(x){var u=(m+x[0]*60)%1440;h+="<div style=\\"margin:4px 0\\"><b>"+p(Math.floor(u/60))+":"+p(Math.round(u%60)%60)+" Uhr</b> <span class=\\"mxk-small\\">· "+x[1]+"</span></div>"});o.innerHTML=h}i.addEventListener("input",r);r()})();</script></div>';
	return $h;
}
function mxnl_lehrplan_html() {
	$lp = mxnl_lehrplan(); $jetzt = mxnl_woche_jetzt(); $er = mxnl_erledigt();
	$h = '<div class="mxk-card"><h3>📚 Dein Lehrplan: ' . count( $lp ) . ' Lektionen</h3><p class="mxk-small">Kurze Lektionen mit je einer Übung. Alle Lektionen sind gleich offen, du suchst dir aus, womit du anfängst, und gehst in deinem Tempo. Wenn du eine als erledigt markierst, schlägt dir das Nachtlabor unter „Heute“ die nächste vor.</p></div>';
	foreach ( $lp as $nr => $x ) {
		$ok = in_array( $nr, $er, true );
		$h .= '<div class="mxk-card"><div class="mxnl-w"><div class="mxnl-wn">' . ( $ok ? '✓' : (int) $nr ) . '</div><div style="flex:1">';
		$h .= '<details><summary style="cursor:pointer;font-weight:800;font-size:17px">Lektion ' . (int) $nr . ': ' . esc_html( $x[0] ) . ( $ok ? ' <span class="mxk-small">· erledigt</span>' : '' ) . '</summary>';
		foreach ( explode( "\n", $x[1] ) as $p ) { $h .= '<p>' . esc_html( $p ) . '</p>'; }
		$h .= '<div class="mxnl-ue"><b>🎯 Übung zu dieser Lektion</b><br>' . esc_html( $x[2] ) . '</div>'
			. '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="margin:10px 0 0"><input type="hidden" name="action" value="mxnl_lekt"><input type="hidden" name="nr" value="' . (int) $nr . '">' . wp_nonce_field( 'mxnl', '_wpnonce', true, false ) . '<button class="mxk-btn' . ( $ok ? ' mxk-btn2' : '' ) . '">' . ( $ok ? 'Wieder als offen markieren' : 'Als erledigt markieren' ) . '</button></form></details>';
		$h .= '</div></div></div>';
	}
	return $h;
}
function mxnl_zeichen_html() {
	$z = mxnl_zeichen(); $tr = mxnl_traeume( 400 );
	$h = '<div class="mxk-card"><h3>🗝 Meine Traumzeichen</h3><p class="mxk-small">Dinge, Orte, Menschen oder Gefühle, die in deinen Träumen oft wiederkommen. Sie werden deine besten Auslöser für einen Reality Check. Die Zahl zeigt, in wie vielen Einträgen deines Traumprotokolls das Wort vorkommt.</p>';
	if ( ! $z ) { $h .= '<p class="mxk-small">Noch keine Traumzeichen. Trag unten das erste ein.</p>'; }
	foreach ( $z as $i => $x ) {
		$n = 0; foreach ( $tr as $e ) { if ( '' !== $x['n'] && false !== mb_stripos( $e['tx'], $x['n'] ) ) { $n++; } }
		$h .= '<div class="mxnl-zl"><div><b>' . esc_html( $x['n'] ) . '</b> <span class="mxk-small">· in ' . (int) $n . ( 1 === $n ? ' Traum' : ' Träumen' ) . '</span>' . ( '' !== $x['b'] ? '<br><span class="mxk-small">' . esc_html( $x['b'] ) . '</span>' : '' ) . '</div>'
			. '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxnl_zeichen"><input type="hidden" name="was" value="del"><input type="hidden" name="i" value="' . (int) $i . '">' . wp_nonce_field( 'mxnl', '_wpnonce', true, false ) . '<button class="mxk-btn mxk-btn2">Entfernen</button></form></div>';
	}
	$h .= '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="margin-top:12px"><input type="hidden" name="action" value="mxnl_zeichen"><input type="hidden" name="was" value="add">' . wp_nonce_field( 'mxnl', '_wpnonce', true, false )
		. '<label class="mxkt-l" for="mxnl-zn">Neues Traumzeichen</label><input type="text" id="mxnl-zn" name="name" maxlength="60" placeholder="zum Beispiel Wasser, eine Treppe, Fliegen">'
		. '<label class="mxkt-l" for="mxnl-zb">Was daran ist besonders? (freiwillig)</label><textarea id="mxnl-zb" name="note" maxlength="300" style="min-height:70px"></textarea><p style="margin-top:10px"><button class="mxk-btn">Hinzufügen</button></p></form></div>';
	return $h;
}
// Die 28-Tage-Kurve als Karte (auch im Klartraum-Unterricht im Portal), Quelle: Traumjournal
function mxnl_kurve_karte( $tr = null ) {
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
	return '<div class="mxk-card"><h3>📈 Deine Traumkurve</h3><p>Letzte 28 Tage: Traum erinnert an <b>' . (int) $r28 . ' Tagen</b>. ' . esc_html( $vgl ) . ' Klarträume: <b>' . (int) $k28 . '</b>.</p>' . $svg
		. '<p class="mxk-small" style="margin:6px 0 0">Lila Säulen: Klarheit des Traums (1 bis 5) · Gold mit ★: Klartraum · graue Striche: nichts erinnert oder nichts eingetragen · rote Linie: Anteil der Tage mit Traum in den letzten 7 Tagen. Alles stammt aus deinem Traumprotokoll.</p></div>';
}
function mxnl_kurve_html() {
	$tr = mxnl_traeume( 70 ); $h = mxnl_kurve_karte( $tr );
	if ( function_exists( 'mxtr_auswertung' ) ) { if ( empty( $GLOBALS['mxtr_aus_base'] ) ) { $GLOBALS['mxtr_aus_base'] = mxnl_url( 'kurve' ); } $h .= mxtr_auswertung( get_current_user_id() ); } // Auswertung aus dem Traumjournal
	if ( function_exists( 'mxtr_vorsaetze' ) && function_exists( 'mxtr_vorsatz_verlauf' ) ) { $uid = get_current_user_id(); $vv = mxtr_vorsaetze( $uid, 400 ); if ( $vv ) { $h .= '<div class="mxk-card"><h3>🌙 Meine Intentionen</h3>' . mxtr_vorsatz_verlauf( $vv ) . '</div>' . mxtr_vorsatz_auswertung( $vv ); } else { $h .= '<div class="mxk-card"><h3>🌙 Meine Intentionen</h3><p class="mxk-small" style="margin:0">Sobald du Intentionen setzt, siehst du hier den Verlauf und welche bei dir wirkt.</p></div>'; } }
	if ( ! $tr ) { $h .= '<div class="mxk-card"><p class="mxk-small" style="margin:0">Noch keine Einträge: Schreib im Reiter „Traumjournal“ auf, was du geträumt hast, dann füllt sich die Kurve.</p><p style="margin:10px 0 0"><a class="mxk-btn" href="' . esc_url( mxnl_url( 'traum' ) ) . '">Zum Traumjournal</a></p></div>'; }
	foreach ( array( 'reality', 'austritte' ) as $s ) {
		if ( ! function_exists( 'mxz_c' ) || ! ( $c = mxz_c( $s ) ) ) { continue; } $st = mxz_stand( get_current_user_id(), $c );
		$h .= '<div class="mxk-card"><b>' . esc_html( $c['icon'] . ' ' . $c['titel'] ) . '</b><br><span class="mxk-small">' . (int) $st['woche'] . ' in den letzten 7 Tagen · ' . (int) $st['serie'] . ' Tage in Folge · ' . (int) $st['gesamt'] . ' insgesamt</span></div>';
	}
	if ( function_exists( 'mxkt_faktoren_html' ) && function_exists( 'mxkt_ok' ) && mxkt_ok() ) { $h .= ( function_exists( 'mxkt_css' ) ? mxkt_css() : '' ) . '<div class="mxkt">' . mxkt_faktoren_html() . '</div>'; }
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
function mxnl_entspannen_html() {
	$opt = ''; foreach ( array_merge( mxnl_saetze_abend(), mxnl_eigene_saetze() ) as $i => $t ) { $opt .= '<option value="' . esc_attr( $t ) . '"' . ( 0 === $i ? ' selected' : '' ) . '>' . esc_html( $t ) . '</option>'; }
	$chip = function ( $name, $val, $lab, $on = false ) { return '<label class="mxe-chip"><input type="radio" name="' . $name . '" value="' . $val . '"' . ( $on ? ' checked' : '' ) . '><span>' . $lab . '</span></label>'; };
	$h = '<style>.mxe-chips{display:flex;gap:8px;flex-wrap:wrap;margin:6px 0 14px}.mxe-chip input{position:absolute;opacity:0;pointer-events:none}.mxe-chip span{display:inline-block;padding:10px 16px;border-radius:999px;border:1px solid #b9a6f5;background:#fff;color:#14112b;font-weight:700;cursor:pointer}.mxe-chip input:checked+span{background:#5b34d1;border-color:#5b34d1;color:#fff}.mxe-chip input:focus-visible+span{outline:3px solid #e0a93a}'
		. '@media(min-width:620px){.mxe-kach{grid-template-columns:repeat(3,1fr)!important}.mxe-kw{grid-column:auto!important}}.mxe-kach{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin:0 0 14px}.mxe-kw{grid-column:1/-1}.mxe-k{display:block;padding:10px 12px 6px;border-radius:16px;background:#fff;border:1px solid #e3defa;box-shadow:0 1px 4px rgba(27,21,51,.06)}.mxe-k span{display:block;font-size:12px;font-weight:700;color:#6a3df0;margin-bottom:2px}.mxe-k select{display:block;width:100%;border:0!important;background:transparent!important;font-size:17px!important;font-weight:700;color:#14112b;padding:6px 0!important;margin:0!important;box-shadow:none!important}#mxe-eigen,#mxe-satz{display:block;width:100%!important;max-width:none!important;box-sizing:border-box;padding:12px;border-radius:12px;border:1px solid #b9a6f5;font:inherit;font-size:16px}#mxe-buehne{position:fixed;inset:0;z-index:2147483000;background:#05030f;display:none;overflow:hidden}#mxe-buehne.an{display:block}#mxe-cv{position:absolute;inset:0;width:100%;height:100%;transition:opacity 4s}#mxe-tx{position:absolute;left:0;right:0;top:50%;transform:translateY(-50%);padding:0 9%;text-align:center;color:#fff;font-size:clamp(24px,5.4vw,46px);line-height:1.35;font-weight:300;letter-spacing:.02em;text-shadow:0 0 22px rgba(0,0,0,.8),0 0 40px rgba(124,77,255,.6);opacity:0;transition:opacity 2.6s ease-in-out}#mxe-tx.s{opacity:1}'
		. '#mxe-x{position:absolute;top:14px;right:14px;padding:10px 16px;border-radius:999px;border:1px solid rgba(255,255,255,.35);background:rgba(0,0,0,.35);color:#fff;font:inherit;font-size:15px;cursor:pointer;opacity:.75}#mxe-z{position:absolute;left:0;right:0;bottom:16px;text-align:center;color:rgba(255,255,255,.55);font-size:14px}</style>'
		. '<div class="mxk-card"><h3>🌀 Entspannen: abends trainieren, tagsüber üben</h3><p style="margin:0 0 8px">Sanfte Bilder, ruhiger Klang und dein Satz, der langsam erscheint. Wiederhole ihn innerlich mit. Es gibt zwei Modi:</p><p style="margin:0 0 6px">🌙 <b>Abends trainieren:</b> dunkel, langsam, mit Ausblenden. Du schläfst mit dem Satz ein.</p><p style="margin:0">☀️ <b>Tagsüber üben:</b> hell und kurz, mit der Frage „Träume ich?“. Ein bewusster Moment im Alltag.</p>'
		. '<p class="mxk-small">Tipp: Stell dein Handy auf Flugmodus oder „Bitte nicht stören“ und die Lautstärke leise.</p></div>'
		. '<div class="mxk-card"><form id="mxe-f" onsubmit="return false">'
		. '<div class="mxe-kach"><label class="mxe-k mxe-kw"><span>🌗 Welcher Modus?</span><select name="modus"><option value="abend" selected>🌙 Abends trainieren</option><option value="tag">☀️ Tagsüber üben</option></select></label><label class="mxe-k"><span>🖼 Bilder</span><select name="bild"><option value="spirale" selected>🌀 Spirale</option><option value="lichter">✨ Lichtpunkte</option><option value="farbe">🌈 Farbfließen</option></select></label><label class="mxe-k"><span>⏱ Dauer</span><select name="dauer"><option value="3">3 Minuten</option><option value="5">5 Minuten</option><option value="10" selected>10 Minuten</option></select></label></div>'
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
function size(){var d=Math.min(2,window.devicePixelRatio||1);C.width=Math.round(innerWidth*d);C.height=Math.round(innerHeight*d)}
var bilder={
spirale:function(t,w,h,tag){var cx=w/2,cy=h/2,R=Math.min(w,h)*0.46,n=150;for(var i=0;i<n;i++){var u=i/n,a=u*Math.PI*10+t*0.25*(tag?1.4:1),r=R*u*(0.85+0.15*Math.sin(t*0.4+i*0.1));X.beginPath();X.fillStyle="hsla("+((t*8+u*220)%360)+",80%,"+(tag?66:58)+"%,"+(0.15+0.5*u)+")";X.arc(cx+Math.cos(a)*r,cy+Math.sin(a)*r,2+u*7,0,7);X.fill()}},
lichter:function(t,w,h,tag){if(!this.p){this.p=[];for(var i=0;i<70;i++)this.p.push({x:Math.random(),y:Math.random(),s:0.01+Math.random()*0.03,r:2+Math.random()*7,h:200+Math.random()*120,o:Math.random()*6})}this.p.forEach(function(p){p.y-=p.s*0.012*(tag?1.5:1);if(p.y<-0.05){p.y=1.05;p.x=Math.random()}var x=(p.x+Math.sin(t*0.3+p.o)*0.04)*w,y=p.y*h,r=p.r*(w>600?2:1.4)*(0.8+0.3*Math.sin(t+p.o)),gr=X.createRadialGradient(x,y,0,x,y,r*4);gr.addColorStop(0,"hsla("+p.h+",90%,80%,.9)");gr.addColorStop(1,"hsla("+p.h+",90%,60%,0)");X.fillStyle=gr;X.beginPath();X.arc(x,y,r*4,0,7);X.fill()})},
farbe:function(t,w,h,tag){X.globalCompositeOperation="lighter";for(var i=0;i<5;i++){var x=w*(0.5+0.38*Math.sin(t*0.13+i*1.7)),y=h*(0.5+0.38*Math.cos(t*0.11+i*2.3)),r=Math.min(w,h)*(0.45+0.12*Math.sin(t*0.2+i)),gr=X.createRadialGradient(x,y,0,x,y,r);gr.addColorStop(0,"hsla("+((t*6+i*60)%360)+",85%,"+(tag?40:30)+"%,.5)");gr.addColorStop(1,"hsla("+((t*6+i*60)%360)+",85%,30%,0)");X.fillStyle=gr;X.fillRect(0,0,w,h)}X.globalCompositeOperation="source-over"}};
function ende(r,still){if(!r||r.zu)return;r.zu=true;if(performance.now()-r.t0>=60000&&window.mxnlEnt){var fd=new FormData();fd.append("action","mxnl_ent");fd.append("min",Math.max(1,Math.round((performance.now()-r.t0)/60000)));fd.append("_ajax_nonce",window.mxnlEnt.n);fetch(window.mxnlEnt.u,{method:"POST",body:fd,credentials:"same-origin"}).catch(function(){})}clearInterval(r.iv);clearTimeout(r.tm);cancelAnimationFrame(r.raf);removeEventListener("resize",size);document.removeEventListener("keydown",r.key);document.removeEventListener("visibilitychange",r.vis);
if(r.wl){try{r.wl.release()}catch(e){}}
if(document.fullscreenElement&&document.exitFullscreen){try{document.exitFullscreen()}catch(e){}}
if(r.a){try{r.a.m.gain.setTargetAtTime(0,r.a.c.currentTime,0.6);setTimeout(function(){r.a.c.close()},3000)}catch(e){}}
B.classList.remove("an");T.classList.remove("s");run=null;bilder.p=null}
$("mxe-x").onclick=function(){ende(run)};
document.querySelectorAll('input[name="modus"]').forEach(function(e){e.addEventListener("change",function(){var d=document.querySelector('input[name="dauer"][value="'+(e.value==="tag"?"3":"10")+'"]');if(d)d.checked=true;var L=(window.mxeSaetze||{})[e.value==="tag"?"tag":"nacht"],S=document.getElementById("mxe-satz");if(L&&S){S.innerHTML="";L.forEach(function(t,i){var o=document.createElement("option");o.value=t;o.textContent=t;S.appendChild(o)})}})});
$("mxe-start").onclick=function(){
if(run)return;var modus=val("modus"),tag=modus==="tag",bild=val("bild"),min=parseInt(val("dauer"),10)||5,satz=($("mxe-eigen").value||"").trim()||$("mxe-satz").value;
try{localStorage.setItem("mxe_eigen",$("mxe-eigen").value)}catch(e){}
var r={zu:false,a:$("mxe-ton").checked?audio():null,t0:performance.now(),dauer:min*60000};run=r;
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
r.z=setInterval(function(){var rest=Math.max(0,Math.round((r.dauer-(performance.now()-r.t0))/1000));Z.textContent=Math.floor(rest/60)+":"+("0"+rest%60).slice(-2);if(rest<=0){clearInterval(r.z);abschluss()}},500);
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
// Alte Adresse ?ansicht=traum leitet ins Nachtlabor (oder in den Klartraum-Unterricht) um, damit alle Links und Formulare weiter passen
add_action( 'template_redirect', function () {
	if ( ! is_user_logged_in() || ! function_exists( 'mxco_is_page' ) || ! mxco_is_page() || 'traum' !== sanitize_key( wp_unslash( $_GET['ansicht'] ?? '' ) ) ) { return; }
	$m = sanitize_key( wp_unslash( $_GET['meld'] ?? '' ) ); $teil = in_array( $m, array( 'vorsatz', 'vgeloescht', 'vart', 'vleer' ), true ) ? 'intention' : 'traum';
	$rest = array(); foreach ( $_GET as $k => $v ) { if ( ! in_array( $k, array( 'ansicht', 'n', 'v' ), true ) && is_scalar( $v ) ) { $rest[ sanitize_key( $k ) ] = sanitize_text_field( wp_unslash( $v ) ); } }
	$ziel = 'kt' === mxnl_von() ? mxkt_url( array( 'v' => $teil ) ) : mxnl_url( $teil );
	wp_safe_redirect( add_query_arg( $rest, $ziel ) ); exit;
} );
add_filter( 'mxco_tabs', function ( $t ) { unset( $t['traum'] ); return $t; }, 30 );

function mxnl_html() {
	$n0 = isset( $_GET['n'] ) ? sanitize_key( wp_unslash( $_GET['n'] ) ) : 'heute'; $offen = 'entspannen';
	// Alte Adressen bleiben gültig: Intention und Traumzeichen wohnen jetzt auf Heute, Entspannen und Lehrplan im Training
	if ( in_array( $n0, array( 'intention', 'zeichen' ), true ) ) { $n = 'heute'; }
	elseif ( in_array( $n0, array( 'entspannen', 'lehrplan' ), true ) ) { $offen = $n0; $n = 'training'; }
	else { $n = in_array( $n0, array( 'heute', 'traum', 'training', 'kurve' ), true ) ? $n0 : 'heute'; }
	$in = 'traum' === $n ? mxnl_traum_teil( 'traum', 'nl' ) : ( 'training' === $n ? mxnl_training_html( $offen ) : ( 'kurve' === $n ? mxnl_kurve_html() : mxnl_heute() ) );
	// Reiter laden den Inhalt darunter nach (keine neue Seite); ohne JavaScript bleiben es normale Links
	$js = '<script>(function(){var nv=document.querySelector(".mxnl-nav"),pn=document.getElementById("mxnl-panel");if(!nv||!pn||!window.fetch||!window.DOMParser)return;nv.addEventListener("click",function(e){var a=e.target.closest("a");if(!a||e.metaKey||e.ctrlKey)return;e.preventDefault();var u=a.getAttribute("href");nv.querySelectorAll("a").forEach(function(x){x.classList.toggle("on",x===a)});pn.innerHTML="<p class=\"mxk-small\" style=\"text-align:center;padding:18px 0\">Lädt …</p>";fetch(u,{credentials:"same-origin"}).then(function(r){return r.text()}).then(function(t){var d=new DOMParser().parseFromString(t,"text/html"),n=d.getElementById("mxnl-panel");if(!n){location.href=u;return}pn.innerHTML=n.innerHTML;pn.querySelectorAll("script").forEach(function(s){var c=document.createElement("script");c.text=s.text;s.replaceWith(c)})}).catch(function(){location.href=u})})})();</script>';
	$sp = array( 'heute' => 'nachtlabor', 'kurve' => 'nachtlabor', 'traum' => 'traumjournal', 'training' => 'entspannen' );
	if ( function_exists( 'mxem_karte' ) ) { $in .= mxem_karte( $sp[ $n ] ); }
	if ( 'traum' === $n ) { $in .= (string) ( $GLOBALS['mxtr_fuss'] ?? '' ); }
	return mxnl_css() . ( function_exists( 'mxz_css_js' ) ? mxz_css_js() : '' ) . mxnl_nav( $n ) . '<div id="mxnl-panel">' . $in . '</div>' . $js
		. '<p class="mxk-small" style="text-align:center;margin:18px 0 4px">🔒 Nur du siehst deine Einträge.</p>';
}

add_filter( 'mxco_tabs', function ( $t ) {
	$e = array( 'Nachtlabor', mxnl_url() ); $n = array();
	foreach ( $t as $k => $x ) { $n[ $k ] = $x; if ( 'zaehler' === $k ) { $n['nachtlabor'] = $e; } }
	return isset( $n['nachtlabor'] ) ? $n : $t + array( 'nachtlabor' => $e );
}, 20 );
add_filter( 'mxco_ansicht', function ( $x, $ans, $uid ) { return 'nachtlabor' === $ans ? mxnl_html() : $x; }, 10, 3 );

// Auch im Klartraum-Unterricht (Portal) nutzbar
add_filter( 'mxkt_hub_extra', function ( $h ) {
	return $h . '<a href="' . esc_url( mxkt_url( array( 'v' => 'traum' ) ) ) . '">✍️ Traumjournal<small>Traum eintragen, Details, letzte Einträge</small></a>'
		. '<a href="' . esc_url( mxkt_url( array( 'v' => 'intention' ) ) ) . '">🌙 Intention für die Nacht<small>Absicht setzen und auswerten</small></a>'
		. '<a href="' . esc_url( mxkt_url( array( 'v' => 'entspannen' ) ) ) . '">🌀 Entspannen<small>Abends trainieren, tagsüber üben</small></a>';
} );
add_filter( 'mxkt_view', function ( $x, $v ) {
	if ( 'entspannen' === $v ) { return mxnl_css() . mxnl_entspannen_html(); }
	if ( 'traum' === $v || 'intention' === $v ) { return mxnl_traum_teil( $v, 'kt' ) . ( 'traum' === $v ? (string) ( $GLOBALS['mxtr_fuss'] ?? '' ) : '' ); }
	return $x;
}, 10, 2 );
