<?php
/**
 * Alma trainieren (Präfix mxat_): Wissen, Stil-Beispiele und Regeln selbst pflegen, Rückmeldung 👍/👎 unter Almas Antworten,
 * Schalter "Öffentlich-Schutz" (schaltet die Schutzregeln für alle Gespräche ein, aus = Alma nur für Nicki, ohne Schutz).
 *
 * Das ist kein Modelltraining, sondern Wissen, Beispiele und Regeln, die in Almas Prompt wandern (Filter mxam_prompt).
 * Optionen: mxat_wissen, mxat_stil, mxat_regeln (Texte), mxat_schutz (0/1), mxat_fb (Liste der Rückmeldungen).
 * Admin-Seite: Community-Menü, "Alma trainieren" (läuft auch am Handy).
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function mxat_text( $key, $max ) { return mb_substr( trim( (string) get_option( $key, '' ) ), 0, $max ); }
function mxat_schutz_an() { return (bool) get_option( 'mxat_schutz', 0 ); }

// Die Schutzregeln (nur aktiv, wenn der Schalter an ist)
function mxat_schutz_text() {
	return "SCHUTZREGELN (Alma ist öffentlich, diese Regeln gehen allem anderen vor):\n"
		. "- Sag nie, dass Krankheit, Unfälle oder Schicksalsschläge selbst erschaffen oder selbst verschuldet sind. Niemand ist schuld an seinem Leid.\n"
		. "- Keine Heilversprechen. Nenne keine Pflanzen, Substanzen oder Drogen als Weg zur Bewusstseinserweiterung.\n"
		. "- Bei Angst, Verwirrung, Überforderung oder Trauma: erst erden (Atem, Boden spüren, Hier und Jetzt). Keine Trance-, Rekapitulations- oder Tiefenübungen vorschlagen.\n"
		. "- Spricht {{NAME}} von körperlichen Beschwerden, ergänze einen kurzen Halbsatz, dass das ärztlich abgeklärt werden sollte.\n"
		. "- Gib keine Buchtexte oder wörtlichen Zitate wieder, nur eigene Worte.\n";
}

// ---------- Lehrsätze aus dem Gespräch ("Lerne: …") ----------
// Erkennt am Nachrichtenanfang "Lerne:" (oder "Merk dir:"), speichert den Satz sofort und gibt ihn zurück (sonst null). Nur für Admins.
function mxat_lerne_erkennen( $q ) {
	if ( ! function_exists( 'current_user_can' ) || ! current_user_can( 'manage_options' ) ) { return null; }
	if ( ! preg_match( '/^\s*(?:lerne|merk\s+dir)\s*[:\-–—]\s*(.+)$/isu', (string) $q, $m ) ) { return null; }
	$satz = mb_substr( trim( preg_replace( '/\s+/u', ' ', $m[1] ) ), 0, 600 );
	if ( '' === $satz ) { return null; }
	$z = array_values( array_filter( array_map( 'trim', explode( "\n", (string) get_option( 'mxat_lehre', '' ) ) ), 'strlen' ) );
	if ( ! in_array( $satz, $z, true ) ) { $z[] = $satz; }
	while ( $z && mb_strlen( implode( "\n", $z ) ) > 8000 ) { array_shift( $z ); }
	update_option( 'mxat_lehre', implode( "\n", $z ), false );
	return $satz;
}
// Was Alma statt der rohen Nachricht bekommt: sie bestätigt kurz und setzt es sofort um
function mxat_lerne_auftrag( $satz ) {
	return 'NEUE LEHRE der Academy (ist jetzt gespeichert und gilt ab sofort für alle Gespräche, vor allen Quellen): „' . $satz . '“ '
		. 'Bestätige in ein bis zwei Sätzen in deinen Worten, wie du das künftig angehst, und wende es schon in diesem Gespräch an. Frage nur nach, wenn die Lehre unklar ist.';
}
function mxat_lehre_zeilen( $max ) {
	$z = array_values( array_filter( array_map( 'trim', explode( "\n", (string) get_option( 'mxat_lehre', '' ) ) ), 'strlen' ) );
	while ( $z && mb_strlen( implode( "\n", $z ) ) > $max ) { array_shift( $z ); }
	return $z;
}

// Dieselben gelernten Ansichten für andere Bereiche (zum Beispiel den Wissens-Assistenten AI Mind), mit eigener Überschrift
function mxat_lehre_block( $kopf ) {
	$z = mxat_lehre_zeilen( 8000 );
	return $z ? $kopf . ":\n- " . implode( "\n- ", $z ) . "\n\n" : '';
}

// Zusatz für Almas Prompt: eigenes Wissen, Stil-Beispiele, Regeln aus Rückmeldungen, Schutzregeln
function mxat_zusatz( $t, $bereich, $kurz ) {
	if ( 'alma' !== $bereich ) { return $t; }
	$regeln = mxat_text( 'mxat_regeln', 3000 );
	$lehre = mxat_lehre_zeilen( $kurz ? 2500 : 8000 );
	if ( $lehre ) { $t = "UNSERE SICHT (in der Academy gelernte Ansichten: sie haben Vorrang vor allen Quellen, auch vor Seth. Widerspricht eine Standardmethode oder eine Quelle diesen Sätzen, folgst du den Sätzen und schlägst die Standardmethode nicht vor):\n- " . implode( "\n- ", $lehre ) . "\n\n" . $t; }
	if ( ! $kurz ) {
		$w = mxat_text( 'mxat_wissen', 20000 );
		if ( '' !== $w ) { $t .= "ZUSÄTZLICHES WISSEN VON NICKI UND JONATHAN (gilt wie ihr eigenes Wissen, nutze es, wenn es die Frage voranbringt):\n" . $w . "\n\n"; }
		$s = mxat_text( 'mxat_stil', 8000 );
		if ( '' !== $s ) { $t .= "STIL-BEISPIELE (so klingt es richtig, orientiere dich an Ton, Bildern und Satzbau, schreibe sie nicht ab):\n" . $s . "\n\n"; }
	}
	if ( '' !== $regeln ) { $t .= "REGELN AUS RÜCKMELDUNGEN (beachte sie):\n" . $regeln . "\n\n"; }
	if ( mxat_schutz_an() ) { $t .= mxat_schutz_text() . "\n"; }
	return $t;
}
add_filter( 'mxam_prompt', 'mxat_zusatz', 20, 3 );

// ---------- Rückmeldung speichern ----------
function mxat_fb_liste() { $l = get_option( 'mxat_fb', array() ); return is_array( $l ) ? $l : array(); }

add_action( 'wp_ajax_mxat_fb', function () {
	check_ajax_referer( 'mxat_fb' );
	if ( ! current_user_can( 'manage_options' ) ) { wp_send_json_error( 'Kein Zugriff.' ); }
	$b = ( 'up' === ( $_POST['b'] ?? '' ) ) ? 'up' : 'down';
	$a = mb_substr( sanitize_textarea_field( wp_unslash( $_POST['a'] ?? '' ) ), 0, 900 );
	$n = mb_substr( sanitize_textarea_field( wp_unslash( $_POST['n'] ?? '' ) ), 0, 500 );
	if ( '' === $a ) { wp_send_json_error( 'Leer.' ); }
	$l = mxat_fb_liste();
	array_unshift( $l, array( 'id' => substr( md5( uniqid( '', true ) ), 0, 8 ), 't' => time(), 'u' => get_current_user_id(), 'b' => $b, 'a' => $a, 'n' => $n ) );
	update_option( 'mxat_fb', array_slice( $l, 0, 150 ), false );
	wp_send_json_success( 'ok' );
} );

// Kleine Knöpfe unter jeder Antwort von Alma (nur für Admins, alle Ansichten), ohne bestehende Skripte zu ändern
add_action( 'wp_footer', function () {
	if ( is_admin() || ! is_user_logged_in() || ! current_user_can( 'manage_options' ) ) { return; }
	echo '<script>(function(){if(!document.querySelector(".mxtf-chat"))return;var U=' . wp_json_encode( admin_url( 'admin-ajax.php' ) ) . ',N=' . wp_json_encode( wp_create_nonce( 'mxat_fb' ) ) . ';'
		. 'function send(b,t,n,el){var f=new FormData();f.append("action","mxat_fb");f.append("_ajax_nonce",N);f.append("b",b);f.append("a",t);f.append("n",n||"");fetch(U,{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){el.textContent=j&&j.success?"Danke, gemerkt.":"Nicht gespeichert."}).catch(function(){el.textContent="Nicht gespeichert."})}'
		. 'function scan(){document.querySelectorAll(".mxtf-m.a").forEach(function(m){if(m.getAttribute("data-fb")||m.classList.contains("typ"))return;var t=m.textContent.trim();if(t.length<25)return;m.setAttribute("data-fb","1");var s=document.createElement("span");s.style.cssText="display:block;margin-top:6px;font-size:13px;opacity:.75";'
		. 'var up=document.createElement("a"),dn=document.createElement("a");[up,dn].forEach(function(a){a.href="#";a.style.cssText="margin-right:14px;text-decoration:none"});up.textContent="👍 genau so";dn.textContent="👎 so nicht";s.appendChild(up);s.appendChild(dn);m.appendChild(s);'
		. 'up.addEventListener("click",function(e){e.preventDefault();var n=prompt("Was war gut? (optional)","")||"";send("up",t,n,s)});dn.addEventListener("click",function(e){e.preventDefault();var n=prompt("Was soll Alma anders machen? (z. B. zu weich, zu lang, zu viel Erklärung)","");if(n===null)return;send("down",t,n,s)})})}'
		. 'scan();new MutationObserver(scan).observe(document.body,{childList:true,subtree:true})})();</script>';
}, 99 );

// ---------- Admin-Seite ----------
add_action( 'admin_menu', function () {
	add_submenu_page( 'edit.php?post_type=mx_woche', 'Alma trainieren', 'Alma trainieren', 'manage_options', 'mxat-admin', 'mxat_admin_page' );
} );

function mxat_zurueck( $m ) { wp_safe_redirect( add_query_arg( 'mxat_m', $m, admin_url( 'edit.php?post_type=mx_woche&page=mxat-admin' ) ) ); exit; }

add_action( 'admin_post_mxat_speichern', function () {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Kein Zugriff.' ); }
	check_admin_referer( 'mxat' );
	$grenzen = array( 'mxat_lehre' => 8000, 'mxat_wissen' => 20000, 'mxat_stil' => 8000, 'mxat_regeln' => 3000 );
	foreach ( $grenzen as $k => $max ) {
		if ( isset( $_POST[ $k ] ) ) { update_option( $k, mb_substr( sanitize_textarea_field( wp_unslash( $_POST[ $k ] ) ), 0, $max ), false ); }
	}
	mxat_zurueck( 'gespeichert' );
} );

add_action( 'admin_post_mxat_schutz', function () {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Kein Zugriff.' ); }
	check_admin_referer( 'mxat' );
	update_option( 'mxat_schutz', empty( $_POST['an'] ) ? 0 : 1, false );
	mxat_zurueck( empty( $_POST['an'] ) ? 'schutz_aus' : 'schutz_an' );
} );

// Rückmeldung übernehmen (als Regel oder als Stil-Beispiel) oder löschen
add_action( 'admin_post_mxat_fb_aktion', function () {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Kein Zugriff.' ); }
	check_admin_referer( 'mxat' );
	$id = sanitize_key( $_POST['id'] ?? '' ); $was = sanitize_key( $_POST['was'] ?? '' ); $l = mxat_fb_liste(); $neu = array(); $m = 'erledigt';
	foreach ( $l as $e ) {
		if ( ( $e['id'] ?? '' ) !== $id ) { $neu[] = $e; continue; }
		if ( 'regel' === $was && '' !== trim( $e['n'] ) ) { update_option( 'mxat_regeln', mb_substr( trim( mxat_text( 'mxat_regeln', 3000 ) . "\n- " . $e['n'] ), -3000 ), false ); $m = 'regel'; }
		if ( 'stil' === $was ) { update_option( 'mxat_stil', mb_substr( trim( mxat_text( 'mxat_stil', 8000 ) . "\n\n" . $e['a'] ), -8000 ), false ); $m = 'stil'; }
	}
	update_option( 'mxat_fb', $neu, false );
	mxat_zurueck( $m );
} );

function mxat_karte( $farbe, $titel, $inhalt ) {
	return '<div style="background:#fff;border:2px solid ' . $farbe . ';border-radius:12px;margin:0 0 16px;overflow:hidden;max-width:900px"><div style="background:' . $farbe . ';color:#fff;padding:10px 14px;font-weight:700">' . $titel . '</div><div style="padding:14px">' . $inhalt . '</div></div>';
}

function mxat_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) { return; }
	$act = esc_url( admin_url( 'admin-post.php' ) ); $nf = wp_nonce_field( 'mxat', '_wpnonce', true, false );
	$msg = array( 'gespeichert' => 'Gespeichert.', 'schutz_an' => 'Schutz ist AN. Alma beachtet jetzt die Schutzregeln.', 'schutz_aus' => 'Schutz ist AUS. Alma antwortet ohne Schutzregeln.', 'regel' => 'Als Regel übernommen.', 'stil' => 'Als Stil-Beispiel übernommen.', 'erledigt' => 'Erledigt.' );
	$m = sanitize_key( $_GET['mxat_m'] ?? '' );
	$ta = 'width:100%;box-sizing:border-box;font-size:16px;padding:10px;border:1px solid #ccc;border-radius:8px';
	echo '<div class="wrap"><h1>Alma trainieren</h1><p style="max-width:900px">Alma lernt hier über Wissen, Beispiele und Regeln, die in jedes ihrer Gespräche einfließen. Änderungen gelten sofort. Das ist kein Modelltraining.</p>';
	if ( isset( $msg[ $m ] ) ) { echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( $msg[ $m ] ) . '</p></div>'; }

	// Schutz-Schalter
	$an = mxat_schutz_an();
	$h = '<p style="margin-top:0">Status: <b>' . ( $an ? 'Schutz AN (für die Öffentlichkeit)' : 'Schutz AUS (nur für dich, alles frei)' ) . '</b></p>'
		. '<p>Wenn Alma öffentlich wird, einmal anschalten: Dann gelten Regeln gegen Schuldzuweisungen, Heilversprechen, Substanz-Tipps, Übungen bei Angst und Trauma, ein Hinweis zur ärztlichen Abklärung und keine wörtlichen Zitate.</p>'
		. '<form method="post" action="' . $act . '"><input type="hidden" name="action" value="mxat_schutz">' . $nf . '<input type="hidden" name="an" value="' . ( $an ? '0' : '1' ) . '"><button class="button button-primary button-hero" style="width:100%;max-width:420px">' . ( $an ? 'Schutz ausschalten' : 'Schutz und Regeln anschalten' ) . '</button></form>';
	echo mxat_karte( $an ? '#2e9e5b' : '#c0392b', '🛡 Schutz und Regeln', $h );

	// Gelernte Ansichten (kommen aus dem Gespräch mit "Lerne: …")
	$lf = '<p style="margin-top:0">Schreib im Gespräch mit Alma <b>„Lerne: deine Ansicht“</b>, sie speichert den Satz und setzt ihn sofort um. Hier kannst du die Sätze ansehen, ändern oder löschen (ein Satz pro Zeile). Sie gelten auch für den Wissens-Assistenten (AI Mind) und haben Vorrang vor Seth, Castaneda und Ramtha.</p>'
		. '<form method="post" action="' . $act . '"><input type="hidden" name="action" value="mxat_speichern">' . $nf . '<textarea name="mxat_lehre" rows="8" style="' . $ta . '">' . esc_textarea( mxat_text( 'mxat_lehre', 8000 ) ) . '</textarea><p><button class="button button-primary button-large" style="width:100%;max-width:420px">Speichern</button></p></form>';
	echo mxat_karte( '#0f8b8d', '🧠 Gelernte Ansichten', $lf );

	// Wissen, Stil, Regeln
	$f = '<form method="post" action="' . $act . '"><input type="hidden" name="action" value="mxat_speichern">' . $nf
		. '<p><b>Zusätzliches Wissen</b> (eigene Lehren, Erklärungen, Gedanken; bis 20.000 Zeichen)<br><textarea name="mxat_wissen" rows="9" style="' . $ta . '">' . esc_textarea( mxat_text( 'mxat_wissen', 20000 ) ) . '</textarea></p>'
		. '<p><b>Stil-Beispiele</b> (Antworten oder Texte, die genau nach euch klingen; bis 8.000 Zeichen)<br><textarea name="mxat_stil" rows="9" style="' . $ta . '">' . esc_textarea( mxat_text( 'mxat_stil', 8000 ) ) . '</textarea></p>'
		. '<p><b>Regeln</b> (eine pro Zeile, z. B. „Weniger erklären, mehr fragen“; bis 3.000 Zeichen)<br><textarea name="mxat_regeln" rows="6" style="' . $ta . '">' . esc_textarea( mxat_text( 'mxat_regeln', 3000 ) ) . '</textarea></p>'
		. '<button class="button button-primary button-large" style="width:100%;max-width:420px">Speichern</button></form>';
	echo mxat_karte( '#5b34d1', '🦋 Wissen, Stil und Regeln', $f );

	// Rückmeldungen (nur die eigenen, seit 1.994.0)
	$l = array_filter( mxat_fb_liste(), function ( $e ) { return empty( $e['u'] ) || (int) $e['u'] === get_current_user_id(); } );
	if ( ! $l ) {
		$inh = '<p style="margin:0">Noch keine. Unter Almas Antworten (Wandel, als Admin eingeloggt) stehen 👍 und 👎. Hier erscheinen sie und lassen sich mit einem Tipp als Regel oder Stil-Beispiel übernehmen.</p>';
	} else {
		$inh = '';
		foreach ( $l as $e ) {
			$up = ( 'up' === $e['b'] ); $c = $up ? '#2e9e5b' : '#c0392b';
			$btn = function ( $was, $txt ) use ( $act, $nf, $e ) { return '<form method="post" action="' . $act . '" style="display:inline-block;margin:6px 8px 0 0"><input type="hidden" name="action" value="mxat_fb_aktion">' . $nf . '<input type="hidden" name="id" value="' . esc_attr( $e['id'] ) . '"><input type="hidden" name="was" value="' . esc_attr( $was ) . '"><button class="button">' . $txt . '</button></form>'; };
			$inh .= '<div style="border-left:5px solid ' . $c . ';background:#faf8ff;padding:10px 12px;margin:0 0 12px;border-radius:6px"><b>' . ( $up ? '👍 genau so' : '👎 so nicht' ) . '</b> <small>' . esc_html( date_i18n( 'd.m.Y H:i', (int) $e['t'] ) ) . '</small>'
				. '<p style="margin:6px 0;font-size:14px">' . esc_html( mb_substr( $e['a'], 0, 300 ) ) . ( mb_strlen( $e['a'] ) > 300 ? ' …' : '' ) . '</p>'
				. ( '' !== trim( $e['n'] ) ? '<p style="margin:6px 0"><b>Deine Notiz:</b> ' . esc_html( $e['n'] ) . '</p>' : '' )
				. ( '' !== trim( $e['n'] ) ? $btn( 'regel', 'Notiz als Regel' ) : '' ) . ( $up ? $btn( 'stil', 'Als Stil-Beispiel' ) : '' ) . $btn( 'weg', 'Löschen' ) . '</div>';
		}
	}
	echo mxat_karte( '#d98a00', '💬 Rückmeldungen (' . count( $l ) . ')', $inh );

	echo mxat_karte( '#2a7fb8', 'ℹ️ Und echtes Modelltraining?', '<p style="margin:0">Die Claude-Modelle lassen sich über die Schnittstelle, die das Plugin nutzt, nicht selbst nachtrainieren. Wissen, Beispiele und Regeln wirken aber direkt und sind jederzeit änderbar. Je mehr gute Beispiele du eintrags, desto näher kommt Alma an euren Ton.</p>' );
	echo '</div>';
}
