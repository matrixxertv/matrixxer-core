<?php
/**
 * Matrixxer Core: Konto & Einstellungen (?ansicht=einstellungen).
 * Drei Bereiche mit farbigem Rahmen: Mein Konto, BaseCamp und Mentor Portal (nur für Mitglieder mit Zugang), dazu Admin.
 * Jede Kachel öffnet eine Karte. Formulare, die nur aus Schaltern bestehen, speichern sofort.
 */
defined( 'ABSPATH' ) || exit;

function mxse_url( $a = array() ) { return mxco_url( array( 'ansicht' => 'einstellungen' ) + $a ); }

// Kachel bei den anderen (vor Admin)
add_filter( 'mxco_tabs', function ( $t ) {
	if ( ! is_user_logged_in() ) { return $t; }
	$e = array( 'Einstellungen', mxse_url() ); $n = array(); $drin = false;
	foreach ( $t as $k => $x ) { if ( 'admin' === $k && ! $drin ) { $n['einstellungen'] = $e; $drin = true; } $n[ $k ] = $x; }
	if ( ! $drin ) { $n['einstellungen'] = $e; }
	return $n;
}, 102 );
add_filter( 'mxco_ansicht', function ( $x, $ans, $uid ) { return 'einstellungen' === $ans ? mxse_html( $uid ) : $x; }, 10, 3 );

// Formulare aus den Einstellungen kommen nach dem Speichern hierher zurück (mit der offenen Kachel)
add_filter( 'wp_redirect', function ( $loc ) {
	if ( ! is_admin() || ! isset( $_POST['zurueck'] ) || 'einstellungen' !== $_POST['zurueck'] || ! function_exists( 'mxco_url' ) ) { return $loc; }
	$k = sanitize_key( wp_unslash( $_POST['k'] ?? '' ) );
	return mxse_url( array_filter( array( 'k' => $k, 'gespeichert' => 1 ) ) );
}, 99 );

// Voreinstellungen fürs Teilen: Wochen-Journal mit dem BaseCamp, und für Alma und Luna je Traum, Tagebuch und Trigger
function mxse_typen() { return array( 'traum' => 'Träume', 'tagebuch' => 'Tagebucheinträge', 'trigger' => 'Trigger' ); }
// Standard fürs Zeigen von Erlebnissen und FLUX-Fragen: anonym statt mit Vornamen
function mxse_anon_std() { $s = get_user_meta( get_current_user_id(), 'mxse_std', true ); return is_array( $s ) && ! empty( $s['anon'] ); }
function mxse_zu_teilen() { wp_safe_redirect( mxse_url( array( 'k' => 'teilen', 'gespeichert' => 1 ) ) ); exit; }
add_action( 'admin_post_mxse_teilen', function () {
	if ( ! is_user_logged_in() ) { wp_die( 'Bitte melde dich an.' ); } check_admin_referer( 'mxse_teilen' );
	$uid = get_current_user_id(); $s = get_user_meta( $uid, 'mxse_std', true ); $s = is_array( $s ) ? $s : array(); $blk = sanitize_key( wp_unslash( $_POST['block'] ?? '' ) );
	if ( 'alma' !== $blk ) { $s['woche'] = empty( $_POST['woche'] ) ? 0 : 1; $s['anon'] = empty( $_POST['anon'] ) ? 0 : 1; }
	if ( 'community' !== $blk ) { foreach ( array( 'alma', 'luna' ) as $w ) { foreach ( array_keys( mxse_typen() ) as $t ) { $s[ $w . '_' . $t ] = empty( $_POST[ $w . '_' . $t ] ) ? 0 : 1; } } }
	update_user_meta( $uid, 'mxse_std', $s );
	if ( 'alma' === $blk ) { wp_safe_redirect( mxse_url( array( 'k' => 'ki', 's' => 'al', 'gespeichert' => 1 ) ) ); exit; }
	mxse_zu_teilen();
} );

// Buddy: Zähler, Namensanzeige und Hinweis-Mail aus den Einstellungen
add_action( 'admin_post_mxse_buddy', function () {
	if ( ! is_user_logged_in() ) { wp_die( 'Bitte melde dich an.' ); } check_admin_referer( 'mxse_buddy' ); $uid = get_current_user_id();
	if ( ! function_exists( 'mxbd_modus' ) || 'aus' === mxbd_modus() ) { mxse_zu_teilen(); }
	$gueltig = function_exists( 'mxz_liste' ) ? array_keys( mxz_liste() ) : array();
	if ( $gueltig ) { $w = array(); foreach ( (array) ( $_POST['teilen'] ?? array() ) as $x ) { $x = sanitize_key( $x ); if ( in_array( $x, $gueltig, true ) ) { $w[] = $x; } } update_user_meta( $uid, 'mxbd_teilen', $w ); }
	update_user_meta( $uid, 'mxbd_name', 'vorname' === ( $_POST['anzeige'] ?? '' ) ? 'vorname' : 'anonym' );
	update_user_meta( $uid, 'mxbd_mail', empty( $_POST['mail'] ) ? '0' : '1' );
	mxse_zu_teilen();
} );

// Geteiltes zurücknehmen (nur eigene Einträge)
add_action( 'admin_post_mxse_zurueck', function () {
	if ( ! is_user_logged_in() ) { wp_die( 'Bitte melde dich an.' ); } check_admin_referer( 'mxse_zurueck' ); global $wpdb;
	$uid = get_current_user_id(); $typ = sanitize_key( wp_unslash( $_POST['typ'] ?? '' ) ); $id = (int) ( $_POST['id'] ?? 0 ); if ( ! $id ) { mxse_zu_teilen(); }
	if ( 'woche' === $typ && function_exists( 'mxco_t' ) ) { $wpdb->update( mxco_t( 'eintrag' ), array( 'geteilt' => 0 ), array( 'id' => $id, 'user_id' => $uid ) ); }
	elseif ( 'erleb' === $typ && function_exists( 'mxer_t' ) && function_exists( 'mxax_t' ) ) {
		$z = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . mxer_t( 'teil' ) . ' WHERE id=%d AND user_id=%d', $id, $uid ) );
		if ( $z ) { $wpdb->update( mxax_t( 'post' ), array( 'geloescht' => current_time( 'mysql' ) ), array( 'id' => (int) $z->post_id, 'user_id' => $uid ) ); $wpdb->delete( mxer_t( 'teil' ), array( 'id' => (int) $z->id ) ); }
	} elseif ( 'frage' === $typ ) { $p = get_post( $id ); if ( $p && 'mx_flux_woche' === $p->post_type && (int) $p->post_author === $uid ) { update_post_meta( $id, 'mxcb_fq_pub', 0 ); } }
	elseif ( 'beitrag' === $typ && function_exists( 'mxax_t' ) ) { $wpdb->update( mxax_t( 'post' ), array( 'geloescht' => current_time( 'mysql' ) ), array( 'id' => $id, 'user_id' => $uid ) ); }
	mxse_zu_teilen();
} );

add_action( 'admin_post_mxse_amail', function () {
	if ( ! is_user_logged_in() ) { wp_die( 'Bitte melde dich an.' ); } check_admin_referer( 'mxse_amail' );
	update_user_meta( get_current_user_id(), 'mxse_antwort_mail', empty( $_POST['an'] ) ? '0' : '1' );
	wp_safe_redirect( mxse_url( array( 'k' => 'mail', 'gespeichert' => 1 ) ) ); exit;
} );
function mxse_versteckt( $k ) { return '<input type="hidden" name="zurueck" value="einstellungen"><input type="hidden" name="k" value="' . esc_attr( $k ) . '">'; }
// Formulare anderer Bereiche auf diese Seite zurückleiten
function mxse_umleiten( $html, $k ) {
	$html = str_replace( 'name="zurueck" value="bereich"', 'name="zurueck" value="einstellungen"', $html );
	return preg_replace( '#(<form\b[^>]*>)#', '$1' . mxse_versteckt( $k ), $html );
}

// Weitere Mail-Schalter (standardmäßig an): Funktion, die es geben muss, Titel, Text
function mxse_mailsw() { return array(
	'geschenk' => array( 'mxcx_geschenk_mail', '🎁 Geschenk zum Meilenstein', 'Eine Mail, wenn du 3, 6 oder 12 Monate im BaseCamp geschafft hast.' ),
	'flux'     => array( 'mxcb_fq_mail_antwort', '🔮 FLUX hat deine Frage beantwortet', 'Eine Mail, sobald FLUX auf deine Frage der Woche geantwortet hat.' ),
); }
function mxse_mail_an( $uid, $w ) { return '0' !== (string) get_user_meta( $uid, 'mxse_mail_' . $w, true ); }
add_action( 'admin_post_mxse_mailsw', function () {
	if ( ! is_user_logged_in() ) { wp_die( 'Bitte melde dich an.' ); } check_admin_referer( 'mxse_mailsw' ); $w = sanitize_key( wp_unslash( $_POST['w'] ?? '' ) );
	if ( isset( mxse_mailsw()[ $w ] ) ) { update_user_meta( get_current_user_id(), 'mxse_mail_' . $w, empty( $_POST['an'] ) ? '0' : '1' ); }
	wp_safe_redirect( mxse_url( array( 'k' => 'mail', 'gespeichert' => 1 ) ) ); exit;
} );
// Eine Mail-Zeile als Schalter (speichert sofort): Text links, Schalter rechts
function mxse_schalter( $form ) {
	$an = false !== strpos( $form, 'Ist an' ); $feld = false !== strpos( $form, 'value="mxtr_einst"' ) ? 'mail' : 'an';
	$form = str_replace( '<input type="hidden" name="' . $feld . '" value="1">', '', $form );
	$form = preg_replace( '#<button\b[^>]*>.*?</button>#s', '<label class="mxse-sw"><input type="checkbox" name="' . $feld . '" value="1"' . ( $an ? ' checked' : '' ) . '><span class="screen-reader-text"></span></label><button class="mxk-btn">Speichern</button>', $form, 1 );
	return $form;
}
function mxse_mails( $uid ) {
	$h = function_exists( 'mxa_bereich_mails_html' ) ? mxa_bereich_mails_html( $uid ) : ''; $z = array();
	if ( preg_match_all( '#<form\b.*?</form>#s', $h, $m ) ) { foreach ( $m[0] as $f ) { $z[] = mxse_schalter( $f ); } }
	$an = function_exists( 'mxco_antwort_mail_an' ) ? mxco_antwort_mail_an( $uid ) : true;
	$z[] = mxse_schalter( '<form method="post" class="mxm-r" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxse_amail">' . wp_nonce_field( 'mxse_amail', '_wpnonce', true, false ) . ( $an ? '' : '<input type="hidden" name="an" value="1">' )
		. '<div><b>💬 Antwort auf meinen Beitrag</b><span class="mxk-small">Wenn jemand auf deinen Beitrag oder Wochen-Eintrag antwortet.</span></div><button class="mxk-btn">' . ( $an ? 'Ist an' : 'Einschalten' ) . '</button></form>' );
	foreach ( mxse_mailsw() as $w => $x ) {
		if ( ! function_exists( $x[0] ) ) { continue; } $an = mxse_mail_an( $uid, $w );
		$z[] = mxse_schalter( '<form method="post" class="mxm-r" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxse_mailsw"><input type="hidden" name="w" value="' . esc_attr( $w ) . '">' . wp_nonce_field( 'mxse_mailsw', '_wpnonce', true, false ) . ( $an ? '' : '<input type="hidden" name="an" value="1">' )
			. '<div><b>' . esc_html( $x[1] ) . '</b><span class="mxk-small">' . esc_html( $x[2] ) . '</span></div><button class="mxk-btn">' . ( $an ? 'Ist an' : 'Einschalten' ) . '</button></form>' );
	}
	return mxse_umleiten( '<p class="mxk-small" style="margin:0 0 10px">Wichtige Mails zu Bestellungen und deinem Konto kommen immer.</p><div class="mxk-card mxse-mz">' . implode( '', $z ) . '</div>', 'mail' );
}

// BaseCamp: was andere Mitglieder sehen (Voreinstellungen fürs Teilen) und was gerade geteilt ist
function mxse_teilen( $uid ) {
	$name = function_exists( 'mxco_name' ) ? mxco_name( $uid ) : wp_get_current_user()->display_name; $wo = function_exists( 'mxco_teilen_std' ) && mxco_teilen_std(); $an = mxse_anon_std();
	$h = '<div class="mxk-card mxse-info"><p>🔒 <b>Nur du:</b> Träume, Logbuch, Tagebuch, Intentionen, Zähler, Auswertungen.</p><p>👥 <b>BaseCamp:</b> nur, was du selbst teilst.</p></div>';
	$h .= '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxse_teilen">' . wp_nonce_field( 'mxse_teilen', '_wpnonce', true, false )
		. '<input type="hidden" name="block" value="community"><div class="mxk-card"><p class="mxse-fh">📅 52-Wochen-Journal: neuer Eintrag</p>'
		. '<label class="mxse-c"><input type="radio" name="woche" value="0"' . ( $wo ? '' : ' checked' ) . '> <span>Nicht geteilt, ich entscheide selbst</span></label>'
		. '<label class="mxse-c"><input type="radio" name="woche" value="1"' . ( $wo ? ' checked' : '' ) . '> <span>Zum Teilen vorgehakt</span></label>'
		. '<p class="mxse-fh" style="margin-top:16px">🌍 Erlebnisse &amp; FLUX-Fragen: so zeigen wir dich</p>'
		. '<label class="mxse-c"><input type="radio" name="anon" value="0"' . ( $an ? '' : ' checked' ) . '> <span>👤 Mit Vornamen (' . esc_html( $name ) . ')</span></label>'
		. '<label class="mxse-c"><input type="radio" name="anon" value="1"' . ( $an ? ' checked' : '' ) . '> <span>🎭 Anonym</span></label>'
		. '<p class="mxk-small" style="margin:8px 0 0">Nur die Voreinstellung, bei jedem Beitrag änderbar.</p><button class="mxk-btn">Speichern</button></div></form>';
	return $h . mxse_geteilt_html( $uid );
}

// Mentor Portal: Darf die Person die Karte „Was die KI lesen darf“ sehen? Mit Zugang immer; ohne Zugang nur, solange sie der KI-Analyse noch etwas freigegeben hat (damit sie es abwählen kann)
function mxse_ana_frei( $uid ) {
	if ( ! function_exists( 'mxan_ok' ) || ! mxan_ok() || ! function_exists( 'mxan_einst_html' ) ) { return false; }
	if ( function_exists( 'mxp_hat_zugang' ) && mxp_hat_zugang( '', (int) $uid ) ) { return true; }
	$e = get_user_meta( $uid, 'mxan_ok', true );
	return is_array( $e ) && ! empty( $e['q'] );
}
// Alles, was eine KI lesen darf, in einer Karte: Alma und Luna, Deep Dive und Traumdeutung, Meine Analyse. $s = Abschnitt, der offen sein soll
function mxse_ki( $uid, $s = '', $ana = false ) {
	$t = array();
	$al = ( function_exists( 'mxtr_alma_ok' ) && mxtr_alma_ok() ) || ( function_exists( 'mxtr_luna_ok' ) && mxtr_luna_ok() );
	if ( $al ) {
		$hatA = mxtr_alma_ok(); $hatL = mxtr_luna_ok(); $std = function ( $w, $x ) { return function_exists( 'mxtr_teilen_std' ) ? mxtr_teilen_std( $w, $x ) : 'luna' === $w; };
		$sp = array(); if ( $hatA ) { $sp['alma'] = array( '🦋', 'Alma' ); } if ( $hatL ) { $sp['luna'] = array( '🌙', 'Luna' ); }
		$a = function_exists( 'mxan_al_html' ) ? (string) mxan_al_html( $uid ) : '';
		$a .= '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxse_teilen">' . wp_nonce_field( 'mxse_teilen', '_wpnonce', true, false )
			. '<input type="hidden" name="block" value="alma"><div class="mxk-card"><h3 style="margin-top:0">Einzelne Einträge</h3><p class="mxk-small">Bei einem neuen Eintrag ist das schon angehakt. Du kannst es bei jedem Eintrag ändern.</p><table class="mxse-t"><thead><tr><th></th>';
		foreach ( $sp as $x ) { $a .= '<th>' . $x[0] . ' ' . $x[1] . '</th>'; }
		$a .= '</tr></thead><tbody>';
		foreach ( mxse_typen() as $ty => $l ) {
			$a .= '<tr><th scope="row">' . esc_html( $l ) . '</th>';
			foreach ( $sp as $w => $x ) { $a .= '<td><label class="mxse-ck"><input type="checkbox" name="' . $w . '_' . $ty . '" value="1"' . ( $std( $w, $ty ) ? ' checked' : '' ) . ' aria-label="' . esc_attr( $l . ' mit ' . $x[1] . ' teilen' ) . '"></label></td>'; }
			$a .= '</tr>';
		}
		// Wer nur eine der beiden hat, behält für die andere den bisherigen Wert
		foreach ( array( 'alma' => $hatA, 'luna' => $hatL ) as $w => $hat ) { if ( ! $hat ) { foreach ( array_keys( mxse_typen() ) as $ty ) { if ( $std( $w, $ty ) ) { $a .= '<input type="hidden" name="' . $w . '_' . $ty . '" value="1">'; } } } }
		$a .= '</tbody></table><button class="mxk-btn" style="margin-top:8px">Speichern</button></div></form>';
		$t['al'] = array( '🦋 🌙', 'Alma und Luna', 'Was sie von dir wissen dürfen', $a );
	}
	if ( function_exists( 'mxlb_ok' ) && mxlb_ok() && function_exists( 'mxlb_einst_html' ) ) { $t['lb'] = array( '🧭', 'Deep Dive und Traumdeutung', 'Kurzer Auszug aus deinen anderen Bereichen', '<div class="mxk-card">' . mxlb_einst_html( $uid ) . '</div>' ); }
	if ( $ana ) { $t['ana'] = array( '🧠', 'Meine Analyse', 'Welche Daten in die Auswertung einfließen', mxan_einst_html( $uid ) ); }
	if ( ! $t ) { return ''; }
	if ( ! isset( $t[ $s ] ) ) { $s = 1 === count( $t ) ? (string) key( $t ) : ''; }
	$h = '<p class="mxk-small" style="margin:0 0 10px">Hier legst du für jede KI fest, was sie von dir lesen darf. Ohne Freigabe liest sie nichts. Tippe einen Abschnitt an.</p>';
	foreach ( $t as $k => $x ) {
		$h .= '<details class="mxse-d" data-s="' . esc_attr( $k ) . '"' . ( $k === $s ? ' open' : '' ) . '><summary><span class="i">' . $x[0] . '</span><span><b>' . esc_html( $x[1] ) . '</b><small>' . esc_html( $x[2] ) . '</small></span></summary><div class="mxse-di">' . $x[3] . '</div></details>';
	}
	return $h;
}

// Hilfe und Ideen: Einführung noch einmal ansehen und eine Nachricht an uns (gleicher Weg wie „Deine Idee für die Community“)
function mxse_hilfe() {
	$st = function_exists( 'mxa_start_url' ) ? mxa_start_url() : ( function_exists( 'mxco_url' ) ? mxco_url() : home_url( '/community/' ) );
	$h = '<div class="mxk-card"><h3 style="margin-top:0">🧭 Einrichtung</h3><p class="mxk-small" style="margin:0 0 10px">Einführung und Fragen noch einmal durchgehen. Deine Antworten stellen Mein Tag, Logbuch und Mails neu ein.</p><a class="mxk-btn" href="' . esc_url( add_query_arg( 'willkommen', 1, $st ) ) . '">Einrichtung starten</a></div>';
	if ( ! function_exists( 'mxid_senden' ) ) { return $h; }
	return $h . '<div class="mxk-card" id="mxse-hf"><h3 style="margin-top:0">💬 Schreib uns</h3><p class="mxk-small" style="margin:0 0 10px">Du brauchst Hilfe, etwas funktioniert nicht oder du hast eine Idee? Schreib es uns hier.</p>'
		. '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxid_senden"><input type="hidden" name="_mxid" value="' . esc_attr( wp_create_nonce( 'mxid' ) ) . '">'
		. '<div class="mxse-art"><label class="mxse-c"><input type="radio" name="mxid_art" value="hilfe" checked> 🙋 Ich brauche Hilfe</label><label class="mxse-c"><input type="radio" name="mxid_art" value="idee"> 💡 Ich habe eine Idee</label></div>'
		. '<textarea name="mxid_text" rows="4" maxlength="1500" required placeholder="Schreib uns, worum es geht …" aria-label="Deine Nachricht" style="width:100%;box-sizing:border-box;min-height:110px;padding:10px 12px;border:1px solid #cdd5dc;border-radius:12px;background:#fff;color:#14112b;font:inherit;font-size:16px;resize:vertical"></textarea>'
		. '<input type="text" name="mxid_website" tabindex="-1" autocomplete="off" aria-hidden="true" style="position:absolute;left:-9999px">'
		. '<button type="submit" class="mxk-btn" style="margin-top:8px">Senden</button><p class="mxse-hm" style="margin:8px 0 0;font-weight:600;min-height:1.4em"></p></form></div>'
		. '<script>(function(){var w=document.getElementById("mxse-hf");if(!w||!window.fetch||!window.FormData)return;var f=w.querySelector("form"),m=w.querySelector(".mxse-hm");f.addEventListener("submit",function(e){e.preventDefault();var d=new FormData(f);d.append("ajax","1");var b=f.querySelector("button");b.disabled=true;fetch(f.getAttribute("action"),{method:"POST",body:d,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){var t={ok:"Danke! Deine Nachricht ist bei uns angekommen.",leer:"Bitte schreib ein paar Worte.",zuviel:"Für heute hast du schon mehrere Nachrichten geschickt. Morgen gerne wieder."};m.style.color=j.ok?"#1a7f37":"#b8302f";m.textContent=t[j.code]||"Das hat leider nicht geklappt. Bitte versuche es noch einmal.";if(j.ok)f.querySelector("textarea").value="";b.disabled=false}).catch(function(){b.disabled=false;m.style.color="#b8302f";m.textContent="Das hat leider nicht geklappt. Bitte versuche es noch einmal."})})})();</script>';
}

// Übersicht: was ist gerade geteilt, mit Zurücknehmen
function mxse_zu_form( $typ, $id, $btn, $conf ) {
	return '<form method="post" class="mxse-gf" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" onsubmit="return confirm(\'' . esc_js( $conf ) . '\')"><input type="hidden" name="action" value="mxse_zurueck"><input type="hidden" name="typ" value="' . esc_attr( $typ ) . '"><input type="hidden" name="id" value="' . (int) $id . '">' . wp_nonce_field( 'mxse_zurueck', '_wpnonce', true, false ) . '<button class="mxk-btn mxk-btn2 mxco-sm">' . esc_html( $btn ) . '</button></form>';
}
function mxse_kurz( $t ) { $t = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( (string) $t ) ) ); return function_exists( 'mb_strlen' ) && mb_strlen( $t ) > 90 ? mb_substr( $t, 0, 90 ) . '…' : $t; }
function mxse_geteilt_html( $uid ) {
	global $wpdb; $gr = array(); $max = 40;
	if ( function_exists( 'mxco_t' ) && $wpdb->get_var( "SHOW TABLES LIKE '" . esc_sql( mxco_t( 'eintrag' ) ) . "'" ) ) {
		foreach ( (array) $wpdb->get_results( $wpdb->prepare( 'SELECT id, woche, tag, text FROM ' . mxco_t( 'eintrag' ) . ' WHERE user_id=%d AND geteilt=1 ORDER BY datum DESC LIMIT ' . $max, $uid ) ) as $r ) {
			$gr['woche'][] = array( '<small>' . esc_html( date_i18n( 'j. M Y', strtotime( $r->tag ) ) ) . ' · Woche ' . (int) $r->woche . '</small>', mxse_kurz( $r->text ), mxse_zu_form( 'woche', $r->id, 'Nicht mehr teilen', 'Diesen Eintrag nicht mehr mit dem BaseCamp teilen? Er bleibt in deinem Journal.' ) );
		}
	}
	if ( function_exists( 'mxer_t' ) && function_exists( 'mxax_t' ) ) {
		foreach ( (array) $wpdb->get_results( $wpdb->prepare( 'SELECT t.id, t.anon, t.datum, p.text FROM ' . mxer_t( 'teil' ) . ' t JOIN ' . mxax_t( 'post' ) . ' p ON p.id=t.post_id WHERE t.user_id=%d AND p.geloescht IS NULL ORDER BY t.datum DESC LIMIT ' . $max, $uid ) ) as $r ) {
			$gr['erleb'][] = array( '<small>' . esc_html( date_i18n( 'j. M Y', strtotime( $r->datum ) ) ) . ( $r->anon ? ' · anonym' : '' ) . '</small>', mxse_kurz( $r->text ), mxse_zu_form( 'erleb', $r->id, 'Zurücknehmen', 'Den Beitrag im Austausch entfernen? Dein Eintrag im Beobachter bleibt.' ) );
		}
	}
	foreach ( (array) get_posts( array( 'post_type' => 'mx_flux_woche', 'post_status' => 'publish', 'author' => $uid, 'numberposts' => $max, 'meta_key' => 'mxcb_fq_pub', 'meta_value' => '1' ) ) as $p ) {
		$gr['frage'][] = array( '<small>' . esc_html( get_the_date( 'j. M Y', $p ) ) . ( 'vorname' === get_post_meta( $p->ID, 'mxcb_fq_name', true ) ? '' : ' · anonym' ) . '</small>', mxse_kurz( $p->post_title ), mxse_zu_form( 'frage', $p->ID, 'Wieder nur für mich', 'Frage und Antwort wieder nur für dich sichtbar machen?' ) );
	}
	if ( function_exists( 'mxax_t' ) && $wpdb->get_var( "SHOW TABLES LIKE '" . esc_sql( mxax_t( 'post' ) ) . "'" ) ) {
		$ohne = function_exists( 'mxer_t' ) ? ' AND id NOT IN (SELECT post_id FROM ' . mxer_t( 'teil' ) . ')' : '';
		$th = function_exists( 'mxax_themen' ) ? mxax_themen() : array();
		foreach ( (array) $wpdb->get_results( $wpdb->prepare( 'SELECT id, thema, text, datum FROM ' . mxax_t( 'post' ) . ' WHERE user_id=%d AND geloescht IS NULL' . $ohne . ' ORDER BY datum DESC LIMIT ' . $max, $uid ) ) as $r ) {
			$gr['beitrag'][] = array( '<small>' . esc_html( date_i18n( 'j. M Y', strtotime( $r->datum ) ) . ' · ' . ( $th[ $r->thema ] ?? 'Austausch' ) ) . '</small>', mxse_kurz( $r->text ), mxse_zu_form( 'beitrag', $r->id, 'Entfernen', 'Diesen Beitrag im Austausch löschen? Antworten darunter verschwinden auch.' ) );
		}
	}
	$tit = array( 'woche' => '📅 52-Wochen-Journal', 'erleb' => '🌍 Erlebnisse im Austausch', 'frage' => '🔮 FLUX-Fragen', 'beitrag' => '💬 Beiträge im Austausch' );
	$h = '<div class="mxk-card mxse-b4"><h3 style="margin-top:0">📋 Was habe ich geteilt?</h3>';
	if ( ! $gr ) { return $h . '<p class="mxk-small">Im BaseCamp ist von dir gerade nichts geteilt.</p></div>'; }
	foreach ( $tit as $k => $t ) {
		if ( empty( $gr[ $k ] ) ) { continue; }
		$h .= '<p class="mxse-gt">' . esc_html( $t ) . ' <span>' . count( $gr[ $k ] ) . ( count( $gr[ $k ] ) >= $max ? '+' : '' ) . '</span></p><ul class="mxse-gl">';
		foreach ( $gr[ $k ] as $r ) { $h .= '<li><div>' . $r[0] . '<br>' . esc_html( $r[1] ) . '</div>' . $r[2] . '</li>'; }
		$h .= '</ul>';
	}
	return $h . '</div>';
}

function mxse_logbuch() {
	if ( ! function_exists( 'mxtb_einstellungen' ) || ! function_exists( 'mxtb_ok' ) || ! mxtb_ok() ) { return ''; }
	$GLOBALS['mxtb_einst_zurueck'] = 'einstellungen';
	$h = ( function_exists( 'mxtb_css' ) ? mxtb_css() : '' ) . '<div class="mxtb">' . mxtb_einstellungen() . '</div>';
	unset( $GLOBALS['mxtb_einst_zurueck'] );
	return $h;
}

// Anzeigename: so heißt das Mitglied in Community, Austausch, App und Mails (der Name im Konto bleibt unverändert)
add_action( 'admin_post_mxse_name', function () {
	if ( ! is_user_logged_in() ) { wp_die( 'Bitte melde dich an.' ); } check_admin_referer( 'mxse_name' );
	$uid = get_current_user_id(); $n = trim( preg_replace( '/\s+/u', ' ', sanitize_text_field( wp_unslash( (string) ( $_POST['anzeige'] ?? '' ) ) ) ) ); $n = mb_substr( str_replace( '@', '', $n ), 0, 30 );
	if ( '' === $n ) { delete_user_meta( $uid, 'mx_anzeigename' ); } else { update_user_meta( $uid, 'mx_anzeigename', $n ); }
	if ( '' !== $n ) { wp_update_user( array( 'ID' => $uid, 'display_name' => $n ) ); } // überall, wo WordPress den Anzeigenamen nutzt
	wp_safe_redirect( mxse_url( array( 'k' => 'konto', 'gespeichert' => 1 ) ) ); exit;
} );
function mxse_konto() {
	$k = function_exists( 'mxa_konto_url' ) ? mxa_konto_url() : home_url( '/mein-konto/' );
	$ed = function_exists( 'wc_get_account_endpoint_url' ) ? wc_get_account_endpoint_url( 'edit-account' ) : $k;
	$del = function_exists( 'wc_get_account_endpoint_url' ) ? wc_get_account_endpoint_url( 'delete-account' ) : '';
	$uid = get_current_user_id(); $an = function_exists( 'mxco_anzeige' ) ? mxco_anzeige( $uid ) : '';
	$nm = '<div class="mxk-card"><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxse_name">' . wp_nonce_field( 'mxse_name', '_wpnonce', true, false )
		. '<p style="margin:0 0 2px"><b>👋 Wie sollen wir dich nennen?</b></p><p class="mxk-small" style="margin:0 0 8px">So siehst du im BaseCamp und in Mails aus. Leer = dein Vorname.</p>'
		. '<div class="mxse-nr"><input type="text" name="anzeige" maxlength="30" value="' . esc_attr( $an ) . '" placeholder="' . esc_attr( function_exists( 'mxco_name' ) ? mxco_name( $uid ) : '' ) . '"><button class="mxk-btn">Speichern</button></div></form></div>';
	$lr = function ( $i, $t, $u ) { return '<a class="mxse-lr" href="' . esc_url( $u ) . '"><span class="i">' . $i . '</span><b>' . esc_html( $t ) . '</b><span class="mxse-ch">›</span></a>'; };
	return $nm . '<div class="mxk-card mxse-lz"><p style="margin:0 0 4px"><b>🔑 Zugang</b> <span class="mxk-small">(öffnet dein Konto auf der Website)</span></p>'
		. $lr( '✉️', 'E-Mail ändern', $ed ) . $lr( '🔒', 'Passwort ändern', $ed . '#password_current' ) . $lr( '🧾', 'Bestellungen & Konto', $k ) . '</div>'
		;
}
// Abmelden: erst nachfragen
function mxse_abmelden() {
	return '<div class="mxk-card" style="text-align:center"><p style="margin:0 0 6px;font-size:18px"><b>Wirklich abmelden?</b></p><p class="mxk-small" style="margin:0 0 14px">Du wirst auf diesem Gerät abgemeldet. Deine Daten bleiben gespeichert, du kannst dich jederzeit wieder anmelden.</p>'
		. '<div class="mxse-ab"><a class="mxk-btn" href="' . esc_url( wp_logout_url( home_url( '/' ) ) ) . '">Ja, abmelden</a><button type="button" class="mxk-btn mxk-btn2 mxse-x">Abbrechen</button></div></div>';
}

// Träume: Import und Export (die Erinnerungs-Mail steht nur noch unter „E-Mails“)
function mxse_traeume( $uid ) {
	$h = '';
	if ( function_exists( 'mxti_panel' ) ) {
		$im = (string) mxti_panel( $uid );
		if ( '' !== $im ) {
			$im = str_replace( array( 'border:2px solid #5b34d1;margin:16px 0', '#7c3aed', 'rows="10"' ), array( 'margin:0', 'var(--c,#d2694c)', 'rows="5"' ), $im );
			$im = preg_replace( '#<p class="mxk-small">Tabellen \(CSV.*?</p>#s', '<p class="mxk-small">CSV, Excel, JSON, Word, PDF oder Text. Spalten „Datum“ und „Text“.</p>', $im, 1 );
			$im = preg_replace( '#<p class="mxk-small" style="margin:6px 0">So wird gespeichert:.*?</p>#s', '<p class="mxk-small" style="margin:6px 0">Vor dem Speichern siehst du eine Vorschau.</p>', $im, 1 );
			$im = preg_replace( '#<p class="mxk-small" style="margin:8px 0 0">Möglich:.*?</p>#s', '<p class="mxk-small" style="margin:8px 0 0">Auch mehrere Dateien. PDF nur mit Text, keine Scans.</p>', $im, 1 );
			$im = preg_replace( '#(<form\b[^>]*>)#', '$1<input type="hidden" name="mxti_ziel" value="einstellungen">', $im ); $h .= preg_replace( '#<details id="mxti"(?![^>]* open)#', '<details id="mxti" open', $im, 1 ); }
	}
	if ( function_exists( 'mxtr_fuss_html' ) ) {
		$ex = (string) preg_replace( '#<form\b(?:(?!</form>).)*name="action" value="mxtr_einst"(?:(?!</form>).)*</form>#s', '', (string) mxtr_fuss_html( $uid ), 1 );
		$h .= '<div class="mxk-card"><h3 style="margin-top:0">📤 Exportieren</h3><p class="mxk-small" style="margin:0">Lade alle deine Träume als Datei herunter.</p>' . mxse_umleiten( $ex, 'traeume' ) . '</div>';
	}
	if ( '' === $h ) { return ''; }
	return '<style>.mxse-tr #mxti .mxti-h,.mxse-tr #mxti .mxti-pf{display:none}.mxse-tr #mxti>summary{pointer-events:none;list-style:none}.mxse-tr #mxti>summary::-webkit-details-marker{display:none}.mxse-tr .mxbd-fuss{display:block;background:none;border:0;padding:0;margin:0}.mxse-tr .mxbd-aktionen{display:grid;grid-template-columns:1fr 1fr;gap:8px;margin:10px 0 0}.mxse-tr .mxbd-aktionen form{margin:0}.mxse-tr .mxbd-aktionen .mxk-btn{width:100%;min-height:46px}</style><div class="mxse-tr">' . $h . '</div>';
}

// Farben der Bereiche: Rahmen und Balken kräftig, Kacheln in Super-Pastell derselben Farbe
function mxse_farben() { return array( 'konto' => array( '#0e8aa8', '#eef7fa' ), 'basecamp' => array( '#d2694c', '#fbf2ee' ), 'portal' => array( '#7c5cff', '#f3efff' ), 'admin' => array( '#64748b', '#f1f4f7' ) ); }
// Frühere Kachel-Namen (Links aus anderen Bereichen und gespeicherte Rücksprünge) auf die neuen Karten umleiten: array( Karte, Abschnitt )
function mxse_alias( $k, $s = '' ) {
	$a = array( 'analyse' => array( 'ki', 'ana' ), 'lebensbild' => array( 'ki', 'lb' ), 'ruhepol' => array( 'ki', 'ana' ) );
	return isset( $a[ $k ] ) ? $a[ $k ] : array( $k, $s );
}
// Die Bereiche mit ihren Kacheln. Jede Kachel: k, i (Symbol), t (Titel), s (Zeile), h (Inhalt der Karte) oder u (Link)
function mxse_bereiche( $uid, $auf = '', $s = '' ) {
	$nl = function_exists( 'mxfz_nachtlabor_einst' ) ? (string) mxfz_nachtlabor_einst( $uid ) : ''; $tr = (string) mxse_traeume( $uid );
	$rl = function_exists( 'mxfz_relax_einst' ) ? str_replace( '<h3 style="margin-top:0">🎯 Tagesziele der Zähler</h3><p class="mxk-small" style="margin:0 0 10px">Tippe ein Ziel an, es wird sofort gespeichert.</p>', '<p class="mxk-small" style="margin:0 0 6px">Tagesziel je Zähler, wird sofort gespeichert.</p>', (string) mxfz_relax_einst( $uid, mxse_url( array( 'k' => 'relax', 'gespeichert' => 1 ) ) ) ) : '';
	$ht = function_exists( 'mxht_einst_html' ) ? str_replace( array( 'in deiner Liste „Heute für dich“', ' Mit Haken steht es in der Liste, ohne Haken nicht. Punkte mit „neu“ sind erstmal aus. Alles, wo du etwas eintragen oder anklicken kannst, lässt sich hier wählen.' ), array( 'in „Mein Tag“', ' Schalter an = steht in der Liste. „neu“ ist erstmal aus.' ), (string) mxht_einst_html( $uid ) ) : '';
	$ki = mxse_ki( $uid, $s, mxse_ana_frei( $uid ) || ( 'ki' === $auf && 'ana' === $s && function_exists( 'mxan_ok' ) && mxan_ok() && function_exists( 'mxan_einst_html' ) ) );
	$adm = function_exists( 'mxap_ok' ) && mxap_ok() && function_exists( 'mxap_url' ) && function_exists( 'mxap_html' );
	$b = array(
		'konto' => array( 'Mein Konto', 'Name, Zugang, E-Mails und Hilfe', array(
			array( 'k' => 'konto', 'i' => '👤', 't' => 'Name & Zugang', 's' => 'Anzeigename, E-Mail, Passwort', 'h' => mxse_konto() ),
			array( 'k' => 'mail', 'i' => '✉️', 't' => 'E-Mails', 's' => 'Welche Mails du bekommst', 'h' => mxse_mails( $uid ) ),
			array( 'k' => 'hilfe', 'i' => '💬', 't' => 'Hilfe & Ideen', 's' => 'Einführung, Nachricht an uns', 'h' => mxse_hilfe() ),
			array( 'k' => 'daten', 'i' => '🛡️', 't' => 'Daten & Abmelden', 's' => 'Laden, Mails aus, löschen', 'h' => ( function_exists( 'mxds_html' ) ? mxds_html() : '' ) . '<details class="mxse-d" style="margin-top:12px"><summary><span class="i">🚪</span><span><b>Abmelden</b><small>Auf diesem Gerät</small></span></summary><div class="mxse-di">' . mxse_abmelden() . '</div></details>' ),
		) ),
		'basecamp' => array( 'BaseCamp', 'Passe deine Bereiche an', array(
			array( 'k' => 'heute', 'i' => '☀️', 't' => 'Mein Tag', 's' => 'Was in deiner Liste steht', 'h' => $ht ),
			array( 'k' => 'logbuch', 'i' => '📓', 't' => 'Logbuch', 's' => 'Bausteine, Listen, Zyklus', 'h' => (string) mxse_logbuch() ),
			array( 'k' => 'nachtlabor', 'i' => '🌙', 't' => 'Nachtlabor', 's' => 'Bettzeit, Wecker-Plan', 'h' => $nl ),
			array( 'k' => 'relax', 'i' => '🎯', 't' => 'Zähler-Ziele', 's' => 'Tagesziel je Zähler', 'h' => $rl ),
			array( 'k' => 'teilen', 'i' => '🔒', 't' => 'Was andere sehen', 's' => 'Teilen und Privatsphäre', 'h' => mxse_teilen( $uid ) ),
			array( 'k' => 'traeume', 'i' => '📥', 't' => 'Träume: Import & Export', 's' => 'Einfügen, herunterladen', 'h' => $tr ),
		) ),
		'portal' => array( 'Mentor Portal', 'Deine KI-Begleiter', array(
			array( 'k' => 'ki', 'i' => '🧠', 't' => 'Was die KI lesen darf', 's' => 'Alma, Luna, Deep Dive, Traumdeutung, Analyse', 'h' => $ki ),
		) ),
		'admin' => array( 'Admin', 'Nur für dich sichtbar', array(
			array( 'k' => 'admin', 'i' => '🛠', 't' => 'Admin', 's' => 'Fragen, Support, Freigaben', 'u' => $adm ? mxco_url( array( 'ansicht' => 'admin' ) ) : '' ),
		) ),
	);
	foreach ( $b as $bk => $x ) {
		$b[ $bk ][2] = array_values( array_filter( $x[2], function ( $q ) { return ! empty( $q['u'] ) || '' !== trim( (string) ( $q['h'] ?? '' ) ); } ) );
		if ( ! $b[ $bk ][2] ) { unset( $b[ $bk ] ); }
	}
	return $b;
}

function mxse_html( $uid ) {
	list( $auf, $s ) = mxse_alias( isset( $_GET['k'] ) ? sanitize_key( wp_unslash( $_GET['k'] ) ) : '', isset( $_GET['s'] ) ? sanitize_key( wp_unslash( $_GET['s'] ) ) : '' );
	$b = mxse_bereiche( $uid, $auf, $s ); $F = mxse_farben(); $gs = ''; $ps = '';
	foreach ( $b as $bk => $x ) {
		$f = $F[ $bk ]; $n = count( $x[2] ); $ks = '';
		foreach ( $x[2] as $i => $q ) {
			$in = '<span class="i" aria-hidden="true">' . $q['i'] . '</span><b>' . esc_html( $q['t'] ) . '</b><small>' . esc_html( $q['s'] ) . '</small>'; $br = ( $n % 2 && $i === $n - 1 ) ? ' br' : '';
			if ( ! empty( $q['u'] ) ) { $ks .= '<a class="mxse-k' . $br . '" href="' . esc_url( $q['u'] ) . '">' . $in . '</a>'; continue; }
			$ks .= '<button type="button" class="mxse-k' . $br . '" data-k="' . esc_attr( $q['k'] ) . '" aria-haspopup="dialog">' . $in . '</button>';
			$ps .= '<div class="mxse-p' . ( in_array( $q['k'], array( 'admin', 'traeume', 'konto', 'daten' ), true ) ? '' : ' sw' ) . '" data-k="' . esc_attr( $q['k'] ) . '" data-t="' . esc_attr( $q['i'] . ' ' . $q['t'] ) . '" data-c="' . esc_attr( $f[0] ) . '" data-p="' . esc_attr( $f[1] ) . '" hidden>' . $q['h'] . '</div>';
		}
		$gs .= '<section class="mxse-g" style="--c:' . $f[0] . ';--p:' . $f[1] . '"><header><b>' . esc_html( $x[0] ) . '</b><small>' . esc_html( $x[1] ) . '</small></header><div class="mxse-ks">' . $ks . '</div></section>';
	}
	return mxse_css() . '<div class="mxse-w" id="mxse-w" data-auf="' . esc_attr( $auf ) . '" data-ok="' . ( isset( $_GET['gespeichert'] ) ? '1' : '' ) . '">'
		. '<h2 class="mxse-h">⚙️ Konto &amp; Einstellungen</h2><p class="mxse-l">Tippe eine Kachel an, sie öffnet sich als Karte. Schalter speichern sofort.</p>'
		. '<div class="mxse-gs">' . $gs . '</div>'
		. '<div class="mxse-ov" hidden><div class="mxse-sh" role="dialog" aria-modal="true" aria-labelledby="mxse-tt"><div class="mxse-shk"><b id="mxse-tt"></b><button type="button" class="mxse-x" aria-label="Schließen">&#10005;</button></div><div class="mxse-shb">' . $ps . '</div></div></div>'
		. '<div class="mxse-toast" role="status" aria-live="polite" hidden></div></div>' . mxse_js();
}
function mxse_css() {
	return '<style>' . <<<'CSS'
.mxse-ul{margin:0;padding-left:0;list-style:none}.mxse-ul li{margin:0 0 8px;line-height:1.45}.mxse-ul li:last-child{margin:0}
.mxse-c{display:flex;gap:10px;align-items:center;margin:8px 0;padding:12px;border-radius:12px;background:var(--p,#f3efff);border:1px solid rgba(20,17,43,.12);font-weight:600;cursor:pointer}.mxse-c input{width:20px;height:20px;margin:0;flex:none}.mxse-c small{font-weight:400;opacity:.75;margin-left:4px}
.mxse-b{display:flex;flex-wrap:wrap;gap:8px}
.mxse-t{width:100%;border-collapse:separate;border-spacing:0 8px;table-layout:fixed}.mxse-t th{text-align:center;font-size:14px;padding:4px}.mxse-t thead th:first-child,.mxse-t tbody th{width:44%}.mxse-t tbody th{text-align:left;font-weight:700}.mxse-t td{text-align:center}.mxse-ck{display:inline-flex;align-items:center;justify-content:center;padding:6px;cursor:pointer}
.mxse-gt{margin:14px 0 4px;font-weight:700}.mxse-gt span{font-weight:400;opacity:.65;font-size:13px}.mxse-gl{list-style:none;margin:0;padding:0}.mxse-gl li{display:flex;gap:10px;align-items:center;justify-content:space-between;padding:9px 0;border-top:1px solid rgba(20,17,43,.1);line-height:1.35}.mxse-gl li>div{min-width:0;overflow-wrap:anywhere}.mxse-gl small{opacity:.7}.mxse-gf{margin:0;flex:none}
.mxan-c{display:flex;gap:10px;align-items:flex-start;margin:6px 0;padding:11px 12px;border-radius:12px;background:var(--p,#f3efff);border:1px solid rgba(20,17,43,.12);cursor:pointer;line-height:1.35}.mxan-c input{width:20px;height:20px;margin:1px 0 0;flex:none}.mxan-c small{display:block;font-weight:400;opacity:.75}.mxan-c b{font-weight:600}
.mxse-w{color:#14112b}.mxse-h{margin:0 0 4px;font-size:22px;line-height:1.2;color:#14112b}.mxse-l{margin:0 0 14px;font-size:14px;line-height:1.4;color:#5a567a}
.mxse-gs{display:grid;grid-template-columns:minmax(0,1fr);gap:14px;align-items:start}
@media(min-width:1000px){.mxse-gs{grid-template-columns:repeat(2,minmax(0,1fr));gap:18px;align-items:stretch}}
.mxse-g{margin:0;border:2px solid var(--c);border-radius:20px;background:#fff;overflow:hidden}
.mxse-g>header{display:flex;flex-direction:column;gap:1px;padding:9px 14px 10px;background:var(--c);color:#fff}.mxse-g>header b{font-size:17px;line-height:1.2;color:#fff}.mxse-g>header small{font-size:12.5px;line-height:1.25;color:#fff;opacity:.92}
.mxse-ks{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;padding:12px}
.mxse-ks .mxse-k,.mxse-ks .mxse-k:hover,.mxse-ks .mxse-k:focus{display:flex;flex-direction:column;align-items:flex-start;justify-content:flex-start;gap:3px;min-height:108px;width:100%;box-sizing:border-box;margin:0;padding:12px 12px 12px 14px;border-radius:16px!important;border:1.5px solid var(--c)!important;background:var(--p)!important;color:#14112b!important;text-align:left;text-decoration:none!important;font:inherit;cursor:pointer;box-shadow:none!important;-webkit-tap-highlight-color:transparent}
.mxse-ks .mxse-k:focus-visible{outline:3px solid var(--c);outline-offset:2px}
.mxse-k .i{font-size:26px;line-height:1.1}.mxse-k b{font-size:15.5px;line-height:1.2;color:#14112b}.mxse-k small{font-size:12.5px;line-height:1.3;color:#5a567a;font-weight:400}
.mxse-k.br{grid-column:1/-1;min-height:76px}
.mxse-ov{position:fixed;inset:0;z-index:99999;display:flex;align-items:flex-end;justify-content:center;background:rgba(10,8,28,.6)}.mxse-ov[hidden]{display:none!important}
.mxse-sh{display:flex;flex-direction:column;width:100%;max-width:820px;max-height:92vh;max-height:92dvh;box-sizing:border-box;border-radius:22px 22px 0 0;background:#fff;border:2px solid var(--c,#7c5cff);border-bottom:0;overflow:hidden;color:#14112b}
.mxse-shk{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:10px 10px 10px 16px;background:var(--c,#7c5cff);color:#fff;flex:none}.mxse-shk b{font-size:17px;line-height:1.25;color:#fff}
.mxse-shk .mxse-x,.mxse-shk .mxse-x:hover,.mxse-shk .mxse-x:focus{flex:none;width:40px;height:40px;padding:0;border-radius:50%!important;border:0!important;background:rgba(255,255,255,.22)!important;color:#fff!important;font-size:18px;line-height:1;cursor:pointer;box-shadow:none!important}
.mxse-shb{flex:1 1 auto;overflow:auto;-webkit-overflow-scrolling:touch;padding:14px 14px calc(18px + env(safe-area-inset-bottom))}
@media(max-width:699px){.mxse-sh{max-height:calc(100vh - 130px);max-height:calc(100dvh - 130px)}.mxse-shb{padding-bottom:calc(120px + env(safe-area-inset-bottom))}}
@media(min-width:700px){.mxse-ov{align-items:center;padding:20px}.mxse-sh{border-radius:22px;border-bottom:2px solid var(--c,#7c5cff);max-height:88vh}.mxse-shb{padding:18px 20px 20px}}
.mxse-p[hidden]{display:none!important}.mxse-p .mxk-card{margin:0 0 12px;border-radius:14px}.mxse-p .mxk-card:last-child{margin-bottom:0}.mxse-p h3{font-size:16px}
.mxse-p.sw input[type=checkbox]{-webkit-appearance:none;appearance:none;position:relative;flex:none;width:46px!important;height:26px!important;margin:0!important;border-radius:26px;border:0;background:#c9c6d6;cursor:pointer;transition:background .15s;vertical-align:middle}
.mxse-p.sw input[type=checkbox]:before{content:"";position:absolute;top:3px;left:3px;width:20px;height:20px;border-radius:50%;background:#fff;box-shadow:0 1px 2px rgba(0,0,0,.3);transition:transform .15s}
.mxse-p.sw input[type=checkbox]:checked{background:var(--c,#7c5cff)}.mxse-p.sw input[type=checkbox]:checked:before{transform:translateX(20px)}.mxse-p.sw input[type=checkbox]:disabled{opacity:.55}
.mxse-p.sw input[type=checkbox]:focus-visible{outline:3px solid var(--c,#7c5cff);outline-offset:2px}
.mxse-p.sw input[type=radio]{accent-color:var(--c,#7c5cff)}
.mxse-p form.mxse-auto button[type=submit],.mxse-p form.mxse-auto button:not([type]){display:none!important}
.mxse-d{margin:0 0 10px;border:1.5px solid var(--c,#7c5cff);border-radius:16px;background:#fff;overflow:hidden}.mxse-d:last-child{margin:0}
.mxse-d>summary{display:flex;align-items:center;gap:12px;padding:12px 40px 12px 14px;background:var(--p,#f3efff);cursor:pointer;list-style:none;position:relative}.mxse-d>summary::-webkit-details-marker{display:none}
.mxse-d>summary .i{font-size:22px;flex:none}.mxse-d>summary b{display:block;font-size:15.5px;line-height:1.2}.mxse-d>summary small{display:block;font-size:12.5px;line-height:1.3;color:#5a567a}
.mxse-d>summary:after{content:"";position:absolute;right:16px;top:50%;width:8px;height:8px;margin-top:-7px;border-right:2.5px solid var(--c,#7c5cff);border-bottom:2.5px solid var(--c,#7c5cff);transform:rotate(45deg);transition:transform .15s}.mxse-d[open]>summary:after{transform:rotate(225deg);margin-top:-2px}
.mxse-di{padding:12px}.mxse-di .mxk-card{box-shadow:none}
.mxse-art{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px;margin:0 0 8px}.mxse-art .mxse-c{margin:0;font-size:14px}
.mxse-nr{display:flex;gap:8px;align-items:stretch}.mxse-nr input{flex:1 1 auto;min-width:0;margin:0!important;font-size:16px;box-sizing:border-box}.mxse-nr .mxk-btn{flex:none;width:auto;margin:0}
.mxse-lz .mxse-lr{display:flex;align-items:center;gap:12px;padding:12px 2px;border-top:1px solid rgba(20,17,43,.1);color:#14112b!important;text-decoration:none!important;font-size:16px}.mxse-lz .mxse-lr:first-of-type{margin-top:4px}.mxse-lr .i{font-size:20px;flex:none}.mxse-lr b{flex:1 1 auto;font-weight:600}.mxse-ch{font-size:22px;color:var(--c,#0e8aa8);line-height:1}
.mxse-mz{padding-top:4px;padding-bottom:4px}.mxse-mz .mxm-r{display:flex;flex-wrap:nowrap;align-items:center;justify-content:space-between;gap:14px;margin:0;padding:12px 0;border-bottom:1px solid rgba(20,17,43,.1)}.mxse-mz .mxm-r:last-child{border:0}.mxse-mz .mxm-r>div{flex:1 1 auto;min-width:0}.mxse-mz .mxm-r b{display:block;font-size:15.5px;line-height:1.25}.mxse-mz .mxm-r .mxk-small{display:block;margin-top:2px;font-size:13px;line-height:1.35}.mxse-sw{flex:none;display:inline-flex;margin:0}
.mxse-ab{display:flex;flex-direction:column;gap:10px}.mxse-ab .mxk-btn{width:100%;margin:0;text-align:center;box-sizing:border-box}
.mxse-info p{margin:0 0 6px;font-size:14.5px;line-height:1.4}.mxse-info p:last-child{margin:0}.mxse-fh{margin:0 0 6px;font-weight:700;font-size:15px}
.mxse-c{padding:10px 12px;margin:6px 0;font-size:15px;font-weight:600}.mxse-c span{flex:1 1 auto}
.mxse-tr #mxti>summary{display:none}.mxse-tr #mxti{border:0!important;padding:0!important;background:none!important;box-shadow:none!important}.mxse-tr #mxti details>summary{font-size:15px}
.mxse-p .mxht-ein label{flex-direction:row-reverse!important;justify-content:space-between!important;align-items:center!important;margin:0!important;padding:9px 0!important;border-bottom:1px solid rgba(20,17,43,.08);font-size:15px!important}
.mxse-p .mxht-ein label>span{flex:1 1 auto}
.mxse-p.sw .mxht-ein input[type=checkbox]{position:relative!important;margin:0!important;flex:none!important}
.mxse-p .mxht-ein h4{margin:16px 0 2px;padding:0 0 4px;font-size:13px;letter-spacing:.05em;text-transform:uppercase;color:var(--c);border-bottom:2px solid var(--c)}
.mxse-p .mxht-ein .mxht-nb{margin:6px 0 4px}.mxse-p .mxht-ein .mxht-nb .mxk-btn{flex:1;width:auto;min-height:38px;padding:6px 12px;font-size:14px;margin:0}
.mxse-p .mxht-ein label.mxht-ziel select{min-height:38px;min-width:130px}
.mxse-p .mxfz-zf{margin:0}.mxse-p .mxfz-zf label{padding:8px 0;border:0;border-bottom:1px solid rgba(20,17,43,.08);border-radius:0;background:transparent;font-size:15px}.mxse-p .mxfz-zf select{min-width:96px;min-height:38px}
.mxse-p .mxse-er{display:flex;gap:8px;align-items:center;margin:0 0 8px}.mxse-p .mxse-er input[type=text]{flex:1 1 auto;min-width:0;height:44px!important;margin:0!important}.mxse-p .mxse-er input[type=number]{flex:0 0 74px;width:74px!important;max-width:74px!important;height:44px!important;margin:0!important;padding:0 8px!important;text-align:center}.mxse-p .mxse-del{flex:0 0 44px;width:44px;height:44px;display:flex!important;align-items:center;justify-content:center;border-radius:12px;border:1px solid rgba(20,17,43,.15)!important;background:#fff;cursor:pointer;margin:0!important;padding:0!important}.mxse-p .mxse-del input{display:none!important}.mxse-p .mxse-del:has(input:checked){background:#fbe3e0;border-color:#c0392b!important}.mxse-p .mxse-del span{font-size:18px}.mxse-p .mxse-zr{display:flex;align-items:center;justify-content:space-between;gap:12px;margin:0 0 8px}.mxse-p .mxse-zr label{margin:0!important;font-weight:600}.mxse-p .mxse-zr input{width:84px!important;max-width:84px!important;height:44px!important;margin:0!important;text-align:center}.mxse-p .mxse-di .mxtb-l{margin:10px 0 4px!important;font-size:14px!important}
.mxse-p .mxse-di .mxtb-chk{display:block!important;gap:0!important}.mxse-p .mxse-di .mxtb-chk small{display:none!important}.mxse-p .mxse-di .mxtb-chk label{display:flex!important;flex-direction:row-reverse!important;align-items:center!important;justify-content:space-between!important;gap:12px;width:100%!important;box-sizing:border-box;margin:0!important;padding:10px 2px!important;border:0!important;border-bottom:1px solid rgba(20,17,43,.08)!important;border-radius:0!important;background:transparent!important;box-shadow:none!important;font-size:15px}.mxse-p .mxse-di .mxtb-chk label>span{flex:1 1 auto;min-width:0}.mxse-p .mxse-di .mxtb-chk label b{font-weight:600}.mxse-p.sw .mxse-di .mxtb-chk input[type=checkbox]{position:relative!important;width:46px!important;min-width:46px!important;height:26px!important;flex:none!important;margin:0!important}
.mxse-toast{position:fixed;left:50%;bottom:calc(24px + env(safe-area-inset-bottom));transform:translateX(-50%);z-index:100000;padding:10px 18px;border-radius:999px;background:#14112b;color:#fff;font-weight:700;font-size:15px;box-shadow:0 6px 20px rgba(0,0,0,.25)}.mxse-toast[hidden]{display:none!important}.mxse-toast.f{background:#b8302f}
CSS
	. '</style>';
}
function mxse_js() {
	return '<script>' . <<<'JS'
(function(){var w=document.getElementById("mxse-w");if(!w)return;var ov=w.querySelector(".mxse-ov"),sh=w.querySelector(".mxse-sh"),tt=document.getElementById("mxse-tt"),to=w.querySelector(".mxse-toast"),von=null,tz=0;
function toast(t,f){to.textContent=t;to.classList.toggle("f",!!f);to.hidden=false;clearTimeout(tz);tz=setTimeout(function(){to.hidden=true},f?4000:1800)}
function auf(k,ohne){var p=w.querySelector('.mxse-p[data-k="'+k+'"]');if(!p)return;w.querySelectorAll(".mxse-p").forEach(function(x){x.hidden=x!==p});sh.style.setProperty("--c",p.getAttribute("data-c"));sh.style.setProperty("--p",p.getAttribute("data-p"));tt.textContent=p.getAttribute("data-t");ov.hidden=false;document.documentElement.style.overflow="hidden";w.querySelector(".mxse-shb").scrollTop=0;if(!ohne){von=w.querySelector('.mxse-k[data-k="'+k+'"]');w.querySelector(".mxse-x").focus()}}
function zu(){ov.hidden=true;document.documentElement.style.overflow="";if(von){von.focus();von=null}}
w.addEventListener("click",function(e){var b=e.target.closest("button.mxse-k");if(b){auf(b.getAttribute("data-k"));return}if(e.target.closest(".mxse-x")||e.target===ov){zu()}});
document.addEventListener("keydown",function(e){if("Escape"===e.key&&!ov.hidden)zu()});
// Formulare, die nur aus Schaltern bestehen, speichern sofort (ohne Knopf)
function senden(f){fetch(f.getAttribute("action"),{method:"POST",body:new FormData(f),credentials:"same-origin"}).then(function(r){if(!r.ok)throw 0;toast("✓ Gespeichert")}).catch(function(){toast("Das hat nicht geklappt. Bitte versuche es noch einmal.",1)})}
w.querySelectorAll(".mxse-p.sw form").forEach(function(f){if(f.hasAttribute("onsubmit")||f.closest("#mxse-hf"))return;var el=[].slice.call(f.elements),wahl=0,sub=0,ok=true;el.forEach(function(x){var t=(x.type||"").toLowerCase();if("checkbox"===t||"radio"===t){wahl++;if(x.hasAttribute("onchange"))ok=false}else if("submit"===t){sub++}else if("hidden"!==t&&"button"!==t&&"fieldset"!==t){ok=false}});if(!ok||!wahl||1!==sub)return;f.classList.add("mxse-auto");var z=0;function spaeter(){clearTimeout(z);z=setTimeout(function(){senden(f)},350)}f.addEventListener("change",spaeter);f.addEventListener("click",function(e){if(e.target.closest("a[onclick],button[type=button]"))setTimeout(spaeter,30)});});
// Logbuch: Schalter speichern sofort (das ganze Formular), Textfelder weiter mit „Speichern“
var lb=w.querySelector('.mxse-p[data-k="logbuch"] form');if(lb){var lz=0;lb.addEventListener("change",function(e){if(e.target.type!=="checkbox")return;clearTimeout(lz);lz=setTimeout(function(){senden(lb)},350)})}
w.querySelectorAll(".mxse-shk .mxse-x").forEach(function(x){x.addEventListener("click",function(e){e.stopPropagation();zu()})});
var k=w.getAttribute("data-auf");if(k)auf(k,true);if(w.getAttribute("data-ok"))toast("✓ Gespeichert");
})();
JS
	. '</script>';
}
