<?php
/**
 * Matrixxer Core: Einstellungen (?ansicht=einstellungen) als Kacheln, die darunter aufklappen.
 * E-Mails, Teilen und Privatsphäre (Alma, Luna), Logbuch-Einstellungen und Konto an einem Ort.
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
function mxse_mails( $uid ) {
	$h = function_exists( 'mxa_bereich_mails_html' ) ? mxa_bereich_mails_html( $uid ) : '';
	if ( function_exists( 'mxbd_pruefe_zugang' ) && get_user_meta( $uid, 'mxbd_opt', true ) ) {
		$an = '0' !== (string) get_user_meta( $uid, 'mxbd_mail', true );
		$h .= '<div class="mxk-card"><form method="post" class="mxm-r" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxbd_mail">' . wp_nonce_field( 'mxbd_mail', '_wpnonce', true, false ) . ( $an ? '' : '<input type="hidden" name="mail" value="1">' )
			. '<div><b>🤝 Nachricht von deinem Buddy</b><span class="mxk-small">Eine kurze Mail, wenn dein Buddy dir schreibt.</span></div><button class="mxk-btn' . ( $an ? ' mxk-btn2' : '' ) . '">' . ( $an ? 'Ist an · ausschalten' : 'Einschalten' ) . '</button></form></div>';
	}
	$an = function_exists( 'mxco_antwort_mail_an' ) ? mxco_antwort_mail_an( $uid ) : true;
	$h .= '<div class="mxk-card"><form method="post" class="mxm-r" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxse_amail">' . wp_nonce_field( 'mxse_amail', '_wpnonce', true, false ) . ( $an ? '' : '<input type="hidden" name="an" value="1">' )
		. '<div><b>💬 Antwort auf meinen Beitrag</b><span class="mxk-small">Eine Mail, sobald jemand auf deinen Beitrag im Austausch oder auf deinen geteilten Wochen-Eintrag antwortet.</span></div><button class="mxk-btn' . ( $an ? ' mxk-btn2' : '' ) . '">' . ( $an ? 'Ist an · ausschalten' : 'Einschalten' ) . '</button></form></div>';
	foreach ( mxse_mailsw() as $w => $x ) {
		if ( ! function_exists( $x[0] ) ) { continue; } $an = mxse_mail_an( $uid, $w );
		$h .= '<div class="mxk-card"><form method="post" class="mxm-r" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxse_mailsw"><input type="hidden" name="w" value="' . esc_attr( $w ) . '">' . wp_nonce_field( 'mxse_mailsw', '_wpnonce', true, false ) . ( $an ? '' : '<input type="hidden" name="an" value="1">' )
			. '<div><b>' . esc_html( $x[1] ) . '</b><span class="mxk-small">' . esc_html( $x[2] ) . '</span></div><button class="mxk-btn' . ( $an ? ' mxk-btn2' : '' ) . '">' . ( $an ? 'Ist an · ausschalten' : 'Einschalten' ) . '</button></form></div>';
	}
	return mxse_umleiten( '<p class="mxk-small" style="margin:0 0 10px">Wähle, welche E-Mails du von uns bekommen möchtest. Wichtige Mails zu Bestellungen und deinem Konto kommen immer.</p>' . $h, 'mail' );
}

function mxse_teilen( $uid ) {
	$hatA = function_exists( 'mxtr_alma_ok' ) && mxtr_alma_ok(); $hatL = function_exists( 'mxtr_luna_ok' ) && mxtr_luna_ok();
	$std = function ( $w, $t ) { return function_exists( 'mxtr_teilen_std' ) ? mxtr_teilen_std( $w, $t ) : 'luna' === $w; };
	$name = function_exists( 'mxco_name' ) ? mxco_name( $uid ) : wp_get_current_user()->display_name; $wo = function_exists( 'mxco_teilen_std' ) && mxco_teilen_std(); $an = mxse_anon_std();
	$buddy = function_exists( 'mxbd_modus' ) && 'aus' !== mxbd_modus();
	$af = '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxse_teilen">' . wp_nonce_field( 'mxse_teilen', '_wpnonce', true, false );
	$h = '<div class="mxk-card"><h3 style="margin-top:0">Was ist privat, was sehen andere?</h3><ul class="mxse-ul">'
		. '<li>🔒 <b>Nur du:</b> Traumjournal, Logbuch, Tagebuch, Intentionen, Auswertung' . ( $buddy ? ' und deine Zähler, solange du sie nicht deinem Buddy freigibst' : ' und deine Zähler' ) . '.</li>'
		. '<li>👥 <b>BaseCamp:</b> Beiträge im Austausch und alles, was du selbst teilst (Wochen-Journal, Erlebnisse, FLUX-Fragen), mit „' . esc_html( $name ) . '“ oder anonym.</li>'
		. ( $buddy ? '<li>🤝 <b>Dein Buddy:</b> nur, was du unten freigibst.</li>' : '' )
		. '<li>🦋 🌙 <b>Alma und Luna:</b> nur, was du anhakst.</li></ul></div>';
	// 1) BaseCamp
	$h .= $af . '<input type="hidden" name="block" value="community"><div class="mxk-card mxse-b1"><h3 style="margin-top:0">👥 BaseCamp</h3>'
		. '<p class="mxk-small"><b>📅 52-Wochen-Journal:</b> Bei einem neuen Eintrag ist „Mit dem BaseCamp teilen“</p>'
		. '<label class="mxse-c"><input type="radio" name="woche" value="0"' . ( $wo ? '' : ' checked' ) . '> Aus, ich entscheide jedes Mal selbst</label>'
		. '<label class="mxse-c"><input type="radio" name="woche" value="1"' . ( $wo ? ' checked' : '' ) . '> Schon angehakt, ich kann es abwählen</label>'
		. '<p class="mxk-small" style="margin-top:12px"><b>🌍 Erlebnisse und FLUX-Fragen:</b> Wie sollen wir dich zeigen?</p>'
		. '<label class="mxse-c"><input type="radio" name="anon" value="0"' . ( $an ? '' : ' checked' ) . '> 👤 Mit Vornamen (' . esc_html( $name ) . ')</label>'
		. '<label class="mxse-c"><input type="radio" name="anon" value="1"' . ( $an ? ' checked' : '' ) . '> 🎭 Anonym</label>'
		. '<p class="mxk-small">Das ist nur die Voreinstellung. Bei jedem Beitrag kannst du es ändern.</p><button class="mxk-btn">Speichern</button></div></form>';
	// 2) Buddy
	if ( $buddy ) {
		$er = function_exists( 'mxbd_teilen_liste' ) ? mxbd_teilen_liste( $uid ) : array(); $bn = 'vorname' === get_user_meta( $uid, 'mxbd_name', true ); $bm = '0' !== (string) get_user_meta( $uid, 'mxbd_mail', true );
		$h .= '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxse_buddy">' . wp_nonce_field( 'mxse_buddy', '_wpnonce', true, false )
			. '<div class="mxk-card mxse-b2"><h3 style="margin-top:0">🤝 Buddy</h3><p class="mxk-small">Dein Buddy sieht immer deine Woche und wann du zuletzt aktiv warst. Dein Traumprotokoll bleibt privat.</p>';
		if ( function_exists( 'mxz_liste' ) ) {
			$h .= '<p class="mxk-small"><b>Diese Zähler sieht er mit dem Stand von heute:</b></p><div class="mxse-gr">';
			foreach ( mxz_liste() as $c ) { $h .= '<label class="mxse-ck2"><input type="checkbox" name="teilen[]" value="' . esc_attr( $c['slug'] ) . '"' . ( in_array( $c['slug'], $er, true ) ? ' checked' : '' ) . '><span>' . esc_html( $c['icon'] . ' ' . $c['titel'] ) . '</span></label>'; }
			$h .= '</div>';
		}
		$h .= '<p class="mxk-small" style="margin-top:12px"><b>Wie soll er dich sehen?</b></p>'
			. '<label class="mxse-c"><input type="radio" name="anzeige" value="vorname"' . ( $bn ? ' checked' : '' ) . '> 👤 Mit Vornamen (' . esc_html( $name ) . ')</label>'
			. '<label class="mxse-c"><input type="radio" name="anzeige" value="anonym"' . ( $bn ? '' : ' checked' ) . '> 🎭 Anonym (als „Dein Buddy“)</label>'
			. '<label class="mxse-c"><input type="checkbox" name="mail" value="1"' . ( $bm ? ' checked' : '' ) . '> ✉️ Hinweis-Mail, wenn mein Buddy mir schreibt</label>'
			. '<button class="mxk-btn" style="margin-top:8px">Speichern</button></div></form>';
	}
	// 3) Alma und Luna
	$sp = array( 'alma' => array( '🦋', 'Alma', $hatA ), 'luna' => array( '🌙', 'Luna', $hatL ) );
	$h .= $af . '<input type="hidden" name="block" value="alma"><div class="mxk-card mxse-b3"><h3 style="margin-top:0">🦋 🌙 Alma und Luna: einzelne Einträge</h3><p class="mxk-small">Bei einem neuen Eintrag ist das schon angehakt. Du kannst es bei jedem Eintrag ändern.</p>'
		. '<table class="mxse-t"><thead><tr><th></th>';
	foreach ( $sp as $x ) { $h .= '<th>' . $x[0] . ' ' . $x[1] . '</th>'; }
	$h .= '</tr></thead><tbody>';
	foreach ( mxse_typen() as $t => $l ) {
		$h .= '<tr><th scope="row">' . esc_html( $l ) . '</th>';
		foreach ( $sp as $w => $x ) { $h .= '<td><label class="mxse-ck"><input type="checkbox" name="' . $w . '_' . $t . '" value="1"' . ( $std( $w, $t ) ? ' checked' : '' ) . ' aria-label="' . esc_attr( $l . ' mit ' . $x[1] . ' teilen' ) . '"><span>teilen</span></label></td>'; }
		$h .= '</tr>';
	}
	$h .= '</tbody></table>';
	foreach ( $sp as $w => $x ) { if ( ! $x[2] ) { $h .= '<p class="mxk-small" style="margin:6px 0 0">' . esc_html( $x[1] ) . ' gibt es im Mentor Portal.</p>'; } }
	$h .= '<button class="mxk-btn" style="margin-top:8px">Speichern</button></div></form>';
	if ( function_exists( 'mxan_al_html' ) && function_exists( 'mxan_ok' ) && mxan_ok() ) { $h .= '<div class="mxse-b3w">' . mxan_al_html( $uid ) . '</div>'; }
	// 4) Übersicht
	return $h . mxse_geteilt_html( $uid );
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
	$z = array();
	if ( function_exists( 'mxbd_modus' ) && 'aus' !== mxbd_modus() && function_exists( 'mxbd_teilen_liste' ) && function_exists( 'mxz_liste' ) ) {
		$na = array(); $er = mxbd_teilen_liste( $uid ); foreach ( mxz_liste() as $c ) { if ( in_array( $c['slug'], $er, true ) ) { $na[] = $c['titel']; } }
		$z[] = '🤝 <b>Buddy</b> sieht: ' . ( $na ? esc_html( implode( ', ', $na ) ) : 'keine Zähler' );
	}
	if ( function_exists( 'mxan_al_einst' ) && function_exists( 'mxan_ok' ) && mxan_ok() ) { $n = count( mxan_al_einst( $uid ) ); $z[] = '🦋 🌙 <b>Alma und Luna</b> sehen: ' . ( $n ? $n . ' freigegebene Bereiche' : 'keine Bereiche' ) . ' (Einträge nur, wenn du sie einzeln anhakst)'; }
	if ( $z ) { $h .= '<ul class="mxse-ul">'; foreach ( $z as $x ) { $h .= '<li>' . $x . '</li>'; } $h .= '</ul>'; }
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
	$uid = get_current_user_id(); $an = function_exists( 'mxco_anzeige' ) ? mxco_anzeige( $uid ) : '';
	$nm = '<div class="mxk-card"><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxse_name">' . wp_nonce_field( 'mxse_name', '_wpnonce', true, false )
		. '<p style="margin:0 0 6px"><b>👋 Wie sollen wir dich nennen?</b></p><p class="mxk-small" style="margin:0 0 8px">So erscheinst du in der Community, im Austausch, in der App und in den Mails, zum Beispiel nur mit dem Vornamen. Leer lassen = dein Vorname aus dem Konto.</p>'
		. '<input type="text" name="anzeige" maxlength="30" value="' . esc_attr( $an ) . '" placeholder="' . esc_attr( function_exists( 'mxco_name' ) ? mxco_name( $uid ) : '' ) . '" style="width:100%;box-sizing:border-box;margin:0 0 8px"><button class="mxk-btn">Speichern</button></form></div>';
	return $nm . '<div class="mxk-card"><p class="mxk-small" style="margin-top:0">E-Mail-Adresse und Passwort änderst du in deinem Konto.</p><div class="mxse-b">'
		. '<a class="mxk-btn" href="' . esc_url( $ed ) . '">Name und E-Mail ändern</a>'
		. '<a class="mxk-btn mxk-btn2" href="' . esc_url( $ed ) . '#password_current">Passwort ändern</a>'
		. '<a class="mxk-btn mxk-btn2" href="' . esc_url( $k ) . '">Mein Konto</a>'
		. '<a class="mxk-btn mxk-btn2" href="' . esc_url( wp_logout_url( home_url( '/' ) ) ) . '">Abmelden</a></div></div>';
}

// Träume: Import, Export und Erinnerungs-Mail (früher im Nachtlabor unter „Meine Träume“)
function mxse_traeume( $uid ) {
	$h = '';
	if ( function_exists( 'mxti_panel' ) ) {
		$im = (string) mxti_panel( $uid );
		if ( '' !== $im ) { $im = preg_replace( '#(<form\b[^>]*>)#', '$1<input type="hidden" name="mxti_ziel" value="einstellungen">', $im ); $h .= preg_replace( '#<details id="mxti"(?![^>]* open)#', '<details id="mxti" open', $im, 1 ); }
	}
	if ( function_exists( 'mxtr_fuss_html' ) ) { $h .= '<div class="mxk-card"><h3 style="margin-top:0">📤 Exportieren und Erinnerung</h3>' . mxse_umleiten( mxtr_fuss_html( $uid ), 'traeume' ) . '</div>'; }
	if ( '' === $h ) { return ''; }
	return '<style>.mxse-tr #mxti .mxti-h,.mxse-tr #mxti .mxti-pf{display:none}.mxse-tr #mxti>summary{pointer-events:none;list-style:none}.mxse-tr #mxti>summary::-webkit-details-marker{display:none}.mxse-tr .mxbd-fuss{display:block;background:none;border:0;padding:0;margin:0}.mxse-tr .mxbd-aktionen{display:grid;grid-template-columns:1fr 1fr;gap:8px;margin:10px 0 0}.mxse-tr .mxbd-aktionen form{margin:0}.mxse-tr .mxbd-aktionen .mxk-btn{width:100%;min-height:46px}</style><div class="mxse-tr">' . $h . '</div>';
}

function mxse_html( $uid ) {
	$h = '<style>.mxse-ul{margin:6px 0 0;padding-left:0;list-style:none}.mxse-ul li{margin:0 0 8px;line-height:1.45}.mxse-c{display:flex;gap:10px;align-items:center;margin:8px 0;padding:12px;border-radius:12px;background:#f3efff;border:1px solid #d9cffb;font-weight:600;cursor:pointer}.mxse-c input{width:20px;height:20px;margin:0;flex:none}.mxse-c small{font-weight:400;opacity:.75;margin-left:4px}.mxse-b{display:flex;flex-wrap:wrap;gap:8px}.mxse-t{width:100%;border-collapse:separate;border-spacing:0 8px}.mxse-t{table-layout:fixed}.mxse-t th{text-align:center;font-size:14px;padding:4px}.mxse-t thead th:first-child,.mxse-t tbody th{width:38%}.mxse-t tbody th{text-align:left;font-weight:700}.mxse-t td{text-align:center}.mxse-ck{display:inline-flex;flex-direction:column;align-items:center;gap:4px;padding:8px 6px;border-radius:12px;background:#f3efff;border:1px solid #d9cffb;font-size:12px;cursor:pointer;width:100%;box-sizing:border-box}.mxse-ck input{width:24px;height:24px;margin:0}.mxk-card.mxse-b1{border-left:6px solid #7c5cff}.mxk-card.mxse-b2{border-left:6px solid #2fb37a}.mxk-card.mxse-b3,.mxse-b3w .mxk-card{border-left:6px solid #e0709a}.mxk-card.mxse-b4{border-left:6px solid #d9a441}.mxse-gr{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:8px}.mxse-ck2{display:flex;gap:8px;align-items:center;padding:10px 12px;border-radius:12px;background:#f3efff;border:1px solid #d9cffb;font-size:14px;cursor:pointer}.mxse-ck2 input{width:20px;height:20px;margin:0;flex:none}.mxse-gt{margin:14px 0 4px;font-weight:700}.mxse-gt span{font-weight:400;opacity:.65;font-size:13px}.mxse-gl{list-style:none;margin:0;padding:0}.mxse-gl li{display:flex;gap:10px;align-items:center;justify-content:space-between;padding:9px 0;border-top:1px solid #ece8fb;line-height:1.35}.mxse-gl li>div{min-width:0;overflow-wrap:anywhere}.mxse-gl small{opacity:.7}.mxse-gf{margin:0;flex:none}.mxan-c{display:flex;gap:10px;align-items:flex-start;margin:6px 0;padding:11px 12px;border-radius:12px;background:#f3efff;border:1px solid #d9cffb;cursor:pointer;line-height:1.35}.mxan-c input{width:20px;height:20px;margin:1px 0 0;flex:none}.mxan-c small{display:block;font-weight:400;opacity:.75}.mxan-c b{font-weight:600}</style>'
		. '<h2 style="margin:0 0 4px">⚙️ Einstellungen</h2><p class="mxk-small" style="margin:0 0 14px">Alles an einem Ort: E-Mails, Teilen und Privatsphäre, Logbuch und Konto. Tippe eine Kachel an.</p>'
		. ( isset( $_GET['gespeichert'] ) ? '<p class="mxk-msg">Gespeichert.</p>' : '' );
	$F = function_exists( 'mxfz_farben' ) ? mxfz_farben() : array_fill_keys( array( 'ueber', 'tag', 'logbuch', 'nacht', 'relax', 'admin' ), '#7c5cff' );
	$g = function ( $grp, $key, $liste ) use ( $F ) { $o = array(); foreach ( array_filter( $liste ) as $x ) { $x['g'] = $grp; $x['c'] = $F[ $key ]; $o[] = $x; } return $o; };
	$nl = function_exists( 'mxfz_nachtlabor_einst' ) ? mxfz_nachtlabor_einst( $uid ) : ''; $tr = mxse_traeume( $uid ); $rp = function_exists( 'mxfz_ruhepol_datenschutz' ) ? mxfz_ruhepol_datenschutz( $uid ) : ''; $rl = function_exists( 'mxfz_relax_einst' ) ? mxfz_relax_einst( $uid, mxse_url( array( 'k' => 'relax', 'gespeichert' => 1 ) ) ) : '';
	$k = array_merge(
		$g( 'Allgemein', 'ueber', array(
			array( 'k' => 'mail', 'i' => '✉️', 't' => 'E-Mails', 's' => 'Welche Mails du bekommst', 'h' => mxse_mails( $uid ) ),
			array( 'k' => 'teilen', 'i' => '🔒', 't' => 'Teilen & Privatsphäre', 's' => 'BaseCamp, Buddy, Alma, Luna', 'h' => mxse_teilen( $uid ) ),
			( function_exists( 'mxan_ok' ) && mxan_ok() ? array( 'k' => 'analyse', 'i' => '🧠', 't' => 'KI-Analyse', 's' => 'Was die KI lesen darf', 'h' => mxan_einst_html( $uid ) ) : null ),
			( function_exists( 'mxlb_ok' ) && mxlb_ok() ? array( 'k' => 'lebensbild', 'i' => '🔗', 't' => 'Lebensbild', 's' => 'Was Deep Dive und Traumdeutung sehen', 'h' => mxlb_einst_html( $uid ) ) : null ),
			array( 'k' => 'konto', 'i' => '👤', 't' => 'Konto', 's' => 'Anzeigename, E-Mail, Passwort', 'h' => mxse_konto() ),
		) ),
		$g( 'Dein Tag', 'tag', array(
			( function_exists( 'mxht_einst_html' ) ? array( 'k' => 'heute', 'i' => '✅', 't' => 'Heute für dich', 's' => 'Was in deiner Liste steht', 'h' => mxht_einst_html( $uid ) ) : null ),
		) ),
		$g( 'Logbuch', 'logbuch', array(
			array( 'k' => 'logbuch', 'i' => '📓', 't' => 'Logbuch', 's' => 'Bausteine, Listen, Zyklus', 'h' => mxse_logbuch() ),
		) ),
		$g( 'Nachtlabor', 'nacht', array(
			'' !== $nl ? array( 'k' => 'nachtlabor', 'i' => '🌙', 't' => 'Nachtlabor', 's' => 'Bettzeit, Wecker-Plan', 'h' => $nl ) : null,
			'' !== $tr ? array( 'k' => 'traeume', 'i' => '📥', 't' => 'Träume: Import & Export', 's' => 'Einfügen, herunterladen, Erinnerung', 'h' => $tr ) : null,
		) ),
		$g( 'Relax & Ruhepol', 'relax', array(
			'' !== $rp ? array( 'k' => 'ruhepol', 'i' => '🕊', 't' => 'Ruhepol', 's' => 'Datenschutz', 'h' => $rp ) : null,
			'' !== $rl ? array( 'k' => 'relax', 'i' => '🎯', 't' => 'Zähler-Ziele', 's' => 'Tagesziel je Zähler', 'h' => $rl ) : null,
		) ),
		$g( 'Admin', 'admin', array(
			( function_exists( 'mxap_ok' ) && mxap_ok() && function_exists( 'mxap_url' ) ? array( 'k' => 'admin', 'i' => '🛠', 't' => 'Admin', 's' => 'Fragen, Support, Freigaben', 'h' => function_exists( 'mxap_html' ) ? mxap_html( $uid ) : '' ) : null ),
		) )
	);
	return $h . mxco_kacheln( 'mxse-k', $k );
}
