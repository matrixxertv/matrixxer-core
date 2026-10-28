<?php
/**
 * Matrixxer Core: Support- und Feedback-Formular (Praefix mxsp_).
 * Shortcode [mx_support] (englisch: [mx_support lang="en"]). Nachrichten landen im Admin unter "Support" und per E-Mail beim Empfaenger.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function mxsp_arten( $en = false ) {
	return $en ? array( 'frage' => 'Question', 'anregung' => 'Suggestion', 'problem' => 'Problem', 'lob' => 'Praise', 'sonst' => 'Something else' )
		: array( 'frage' => 'Frage', 'anregung' => 'Anregung', 'problem' => 'Problem', 'lob' => 'Lob', 'sonst' => 'Etwas anderes' );
}
function mxsp_empfaenger() { $e = sanitize_email( (string) get_option( 'mxsp_mail', '' ) ); return $e ?: get_option( 'admin_email' ); }
function mxsp_token() { $t = time(); return $t . '.' . hash_hmac( 'sha256', (string) $t, wp_salt( 'auth' ) ); }
function mxsp_token_ok( $tok ) {
	$p = explode( '.', (string) $tok ); if ( 2 !== count( $p ) ) { return false; }
	if ( ! hash_equals( hash_hmac( 'sha256', $p[0], wp_salt( 'auth' ) ), $p[1] ) ) { return false; }
	$alter = time() - (int) $p[0]; return $alter >= 4 && $alter <= 6 * HOUR_IN_SECONDS;
}

add_action( 'init', function () {
	register_post_type( 'mx_support', array( 'labels' => array( 'name' => 'Support', 'singular_name' => 'Nachricht', 'menu_name' => 'Support', 'all_items' => 'Alle Nachrichten', 'edit_item' => 'Nachricht ansehen' ),
		'public' => false, 'show_ui' => true, 'show_in_menu' => true, 'menu_icon' => 'dashicons-email-alt', 'menu_position' => 58, 'supports' => array( 'title', 'editor' ), 'capability_type' => 'post', 'capabilities' => array( 'create_posts' => 'do_not_allow' ), 'map_meta_cap' => true ) );
} );
add_filter( 'manage_mx_support_posts_columns', function ( $c ) { return array( 'cb' => $c['cb'] ?? '', 'title' => 'Nachricht', 'mxsp_art' => 'Art', 'mxsp_von' => 'Von', 'mxsp_st' => 'Status', 'date' => 'Datum' ); } );
add_action( 'manage_mx_support_posts_custom_column', function ( $col, $id ) {
	if ( 'mxsp_art' === $col ) { $a = mxsp_arten(); $k = get_post_meta( $id, 'mxsp_art', true ); echo esc_html( $a[ $k ] ?? $k ); }
	if ( 'mxsp_st' === $col ) { $b = 'beantwortet' === get_post_meta( $id, 'mxsp_status', true ); echo '<strong style="color:' . ( $b ? '#1a7f37' : '#b8302f' ) . '">' . ( $b ? 'beantwortet' : 'offen' ) . '</strong>'; }
	if ( 'mxsp_von' === $col ) { $m = get_post_meta( $id, 'mxsp_mail', true ); echo esc_html( get_post_meta( $id, 'mxsp_name', true ) ) . '<br><a href="mailto:' . esc_attr( $m ) . '?subject=' . rawurlencode( 'Re: ' . get_the_title( $id ) ) . '">' . esc_html( $m ) . '</a>' . ( get_post_meta( $id, 'mxsp_uid', true ) ? ' (Mitglied)' : '' ); }
}, 10, 2 );
add_action( 'add_meta_boxes', function () {
	add_meta_box( 'mxsp_box', 'Absender', function ( $p ) {
		$m = get_post_meta( $p->ID, 'mxsp_mail', true );
		echo '<p><b>' . esc_html( get_post_meta( $p->ID, 'mxsp_name', true ) ) . '</b><br>' . esc_html( $m ) . '</p><p><a class="button button-primary" href="mailto:' . esc_attr( $m ) . '?subject=' . rawurlencode( 'Re: ' . $p->post_title ) . '">Per E-Mail antworten</a> <a class="button" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=mxsp_kopie&id=' . (int) $p->ID ), 'mxsp_kopie_' . (int) $p->ID ) ) . '">Noch einmal an mich mailen</a></p><p class="description">Seite: ' . esc_html( get_post_meta( $p->ID, 'mxsp_seite', true ) ) . '</p>';
	}, 'mx_support', 'side' );
} );

// Gespeicherte Nachricht noch einmal per E-Mail an die Support-Adresse senden (falls die Mail versehentlich gelöscht wurde)
function mxsp_kopie_mailen( $id ) {
	$p = get_post( $id ); if ( ! $p || 'mx_support' !== $p->post_type ) { return false; }
	$arten = mxsp_arten(); $art = (string) get_post_meta( $id, 'mxsp_art', true ); $name = (string) get_post_meta( $id, 'mxsp_name', true ); $mail = (string) get_post_meta( $id, 'mxsp_mail', true ); $uid = (int) get_post_meta( $id, 'mxsp_uid', true ); $seite = (string) get_post_meta( $id, 'mxsp_seite', true );
	$body = "Noch einmal zugeschickt: Nachricht über das Support-Formular vom " . get_the_date( 'j. F Y, H:i', $p ) . "\n\nArt: " . ( $arten[ $art ] ?? $art ) . "\nName: $name\nE-Mail: $mail\n" . ( $uid ? "Mitglied: ja (ID $uid)\n" : '' ) . "Seite: $seite\n\n" . wp_strip_all_tags( (string) $p->post_content ) . "\n\n---\nAntworten kannst du direkt auf diese E-Mail.";
	$h = is_email( $mail ) ? array( 'Reply-To: ' . ( $name ?: $mail ) . ' <' . $mail . '>' ) : array();
	return (bool) wp_mail( mxsp_empfaenger(), '[Matrixxer Support] Kopie: ' . ( $arten[ $art ] ?? 'Nachricht' ) . ' von ' . $name, $body, $h );
}
add_action( 'admin_post_mxsp_kopie', function () {
	$id = (int) ( $_GET['id'] ?? 0 );
	if ( ! current_user_can( 'manage_options' ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ?? '' ) ), 'mxsp_kopie_' . $id ) ) { wp_die( 'Kein Zugriff.' ); }
	$ok = mxsp_kopie_mailen( $id );
	wp_safe_redirect( add_query_arg( 'mxsp_kopie', $ok ? 'ok' : 'fehler', get_edit_post_link( $id, 'url' ) ) ); exit;
} );
add_action( 'admin_notices', function () {
	if ( empty( $_GET['mxsp_kopie'] ) ) { return; }
	echo 'ok' === $_GET['mxsp_kopie'] ? '<div class="notice notice-success"><p>Die Nachricht wurde dir noch einmal per E-Mail geschickt.</p></div>' : '<div class="notice notice-error"><p>Die E-Mail konnte nicht gesendet werden.</p></div>';
} );

function mxsp_formular( $atts = array() ) {
	$a = shortcode_atts( array( 'lang' => 'de' ), $atts ); $en = 'en' === $a['lang'];
	$t = $en ? array( 'h' => 'Support and feedback', 'p' => 'Questions, ideas or a problem? Write to us, we read every message.', 'art' => 'What is it about?', 'name' => 'Your name', 'mail' => 'Your email', 'msg' => 'Your message', 'ds' => 'I agree that my details are used to answer my request. See the privacy policy.', 'send' => 'Send message', 'ok' => 'Thank you! Your message has arrived.', 'err' => 'Please fill in all fields, tick the box and avoid links in the message.', 'zu' => 'Too many messages. Please try again later.' )
		: array( 'h' => 'Support und Feedback', 'p' => 'Fragen, Anregungen oder ein Problem? Schreib uns, wir lesen jede Nachricht.', 'art' => 'Worum geht es?', 'name' => 'Dein Name', 'mail' => 'Deine E-Mail', 'msg' => 'Deine Nachricht', 'ds' => 'Ich bin einverstanden, dass meine Angaben zur Beantwortung meiner Anfrage verwendet werden. Siehe Datenschutzerklärung.', 'send' => 'Nachricht senden', 'ok' => 'Danke! Deine Nachricht ist angekommen.', 'err' => 'Bitte alle Felder ausfüllen, das Häkchen setzen und keine Links in die Nachricht schreiben.', 'zu' => 'Zu viele Nachrichten. Bitte versuche es später noch einmal.' );
	$u = wp_get_current_user(); $name = $u->ID ? $u->display_name : ''; $mail = $u->ID ? $u->user_email : '';
	$m = isset( $_GET['mxsp'] ) ? sanitize_key( wp_unslash( $_GET['mxsp'] ) ) : '';
	$h = '<style>.mxsp{max-width:640px;margin:20px auto;padding:22px;border-radius:18px;background:#f7f4ff;border:1px solid #cdbfff;color:#14112b;box-sizing:border-box}.mxsp *{box-sizing:border-box}.mxsp h3{margin:0 0 6px;color:#14112b}.mxsp p{margin:.4em 0 .9em;color:#14112b}.mxsp label{display:block;font-weight:700;margin:12px 0 4px;color:#14112b}.mxsp input[type=text],.mxsp input[type=email],.mxsp select,.mxsp textarea{width:100%;padding:11px 12px;border:1px solid #b9a9f2;border-radius:10px;background:#fff;color:#14112b;font-size:16px}.mxsp textarea{min-height:140px}.mxsp .ds{font-weight:400;display:flex;gap:8px;align-items:flex-start;font-size:14px}.mxsp .ds input{margin-top:4px}.mxsp button{margin-top:14px;padding:13px 24px;border:0;border-radius:12px;background:#6d4aff;color:#fff;font-weight:700;font-size:16px;cursor:pointer}.mxsp .ok,.mxsp .fehl{padding:12px 14px;border-radius:10px;margin:0 0 14px;font-weight:700}.mxsp .ok{background:#e1f6e4;color:#0f4a1a}.mxsp .fehl{background:#fde4e4;color:#7a1414}.mxsp .mxsp-hp{position:absolute;left:-9999px;height:0;overflow:hidden}</style>';
	$h .= '<div class="mxsp" id="mxsp"><h3>' . esc_html( $t['h'] ) . '</h3><p>' . esc_html( $t['p'] ) . '</p>';
	if ( 'ok' === $m ) { $h .= '<div class="ok">' . esc_html( $t['ok'] ) . '</div>'; } elseif ( 'fehler' === $m ) { $h .= '<div class="fehl">' . esc_html( $t['err'] ) . '</div>'; } elseif ( 'zuviel' === $m ) { $h .= '<div class="fehl">' . esc_html( $t['zu'] ) . '</div>'; }
	$h .= '<form method="post" action="' . esc_url( remove_query_arg( 'mxsp' ) . '#mxsp' ) . '"><input type="hidden" name="mxsp_fe" value="1"><input type="hidden" name="mxsp_tok" value="' . esc_attr( mxsp_token() ) . '"><input type="hidden" name="mxsp_en" value="' . ( $en ? 1 : 0 ) . '">';
	$h .= '<label for="mxsp-art">' . esc_html( $t['art'] ) . '</label><select id="mxsp-art" name="art">'; $vor = isset( $_GET['art'] ) ? sanitize_key( wp_unslash( $_GET['art'] ) ) : ''; foreach ( mxsp_arten( $en ) as $k => $n ) { $h .= '<option value="' . esc_attr( $k ) . '"' . ( $vor === $k ? ' selected' : '' ) . '>' . esc_html( $n ) . '</option>'; } $h .= '</select>';
	$h .= '<label for="mxsp-name">' . esc_html( $t['name'] ) . '</label><input type="text" id="mxsp-name" name="name" maxlength="80" required value="' . esc_attr( $name ) . '">';
	$h .= '<label for="mxsp-mail">' . esc_html( $t['mail'] ) . '</label><input type="email" id="mxsp-mail" name="email" maxlength="120" required value="' . esc_attr( $mail ) . '">';
	$h .= '<label for="mxsp-msg">' . esc_html( $t['msg'] ) . '</label><textarea id="mxsp-msg" name="nachricht" maxlength="3000" required></textarea>';
	$h .= '<div class="mxsp-hp" aria-hidden="true"><label>Website<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>';
	$h .= '<label class="ds"><input type="checkbox" name="ds" value="1" required><span>' . esc_html( $t['ds'] ) . '</span></label><button type="submit">' . esc_html( $t['send'] ) . '</button></form></div>';
	return $h;
}
add_shortcode( 'mx_support', 'mxsp_formular' );

add_action( 'init', function () {
	if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || empty( $_POST['mxsp_fe'] ) || is_admin() ) { return; }
	$ziel = remove_query_arg( 'mxsp', wp_get_raw_referer() ?: home_url( '/' ) );
	$zur = function ( $s ) use ( $ziel ) { wp_safe_redirect( add_query_arg( 'mxsp', $s, $ziel ) . '#mxsp' ); exit; };
	if ( ! empty( $_POST['website'] ) ) { $zur( 'ok' ); } // Spam-Falle: sieht fuer Bots nach Erfolg aus
	if ( ! mxsp_token_ok( sanitize_text_field( wp_unslash( $_POST['mxsp_tok'] ?? '' ) ) ) ) { $zur( 'fehler' ); }
	$ip = md5( (string) ( $_SERVER['REMOTE_ADDR'] ?? '' ) ); $key = 'mxsp_r_' . $ip; $n = (int) get_transient( $key );
	if ( $n >= 5 ) { $zur( 'zuviel' ); }
	$arten = mxsp_arten(); $art = sanitize_key( $_POST['art'] ?? '' ); $name = sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) ); $mail = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) ); $msg = sanitize_textarea_field( wp_unslash( $_POST['nachricht'] ?? '' ) );
	if ( ! isset( $arten[ $art ] ) || '' === $name || ! is_email( $mail ) || strlen( $msg ) < 5 || empty( $_POST['ds'] ) || preg_match_all( '~https?://|www\.~i', $msg ) > 1 ) { $zur( 'fehler' ); }
	set_transient( $key, $n + 1, HOUR_IN_SECONDS );
	$uid = get_current_user_id(); $seite = esc_url_raw( wp_get_raw_referer() ?: '' );
	$id = wp_insert_post( array( 'post_type' => 'mx_support', 'post_status' => 'private', 'post_title' => $arten[ $art ] . ': ' . wp_html_excerpt( $msg, 60, '…' ), 'post_content' => $msg ) );
	if ( $id && ! is_wp_error( $id ) ) { update_post_meta( $id, 'mxsp_art', $art ); update_post_meta( $id, 'mxsp_name', $name ); update_post_meta( $id, 'mxsp_mail', $mail ); update_post_meta( $id, 'mxsp_uid', $uid ); update_post_meta( $id, 'mxsp_seite', $seite ); }
	$body = "Neue Nachricht über das Support-Formular\n\nArt: " . $arten[ $art ] . "\nName: $name\nE-Mail: $mail\n" . ( $uid ? "Mitglied: ja (ID $uid)\n" : '' ) . "Seite: $seite\n\n$msg\n\n---\nAntworten kannst du direkt auf diese E-Mail.";
	wp_mail( mxsp_empfaenger(), '[Matrixxer Support] ' . $arten[ $art ] . ' von ' . $name, $body, array( 'Reply-To: ' . $name . ' <' . $mail . '>' ) );
	$zur( 'ok' );
}, 1 );

add_action( 'admin_menu', function () { add_submenu_page( 'edit.php?post_type=mx_support', 'Einstellungen', 'Einstellungen', 'manage_options', 'mxsp-einst', 'mxsp_einst' ); } );
add_action( 'admin_post_mxsp_einst', function () {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Keine Berechtigung.' ); } check_admin_referer( 'mxsp_einst' );
	update_option( 'mxsp_mail', sanitize_email( wp_unslash( $_POST['mail'] ?? '' ) ), false );
	update_option( 'mxsp_bausteine', sanitize_textarea_field( wp_unslash( $_POST['bausteine'] ?? '' ) ), false );
	wp_safe_redirect( admin_url( 'edit.php?post_type=mx_support&page=mxsp-einst&ok=1' ) ); exit;
} );
function mxsp_einst() {
	if ( ! current_user_can( 'manage_options' ) ) { return; }
	echo '<div class="wrap"><h1>Support: Einstellungen</h1>' . ( isset( $_GET['ok'] ) ? '<div class="notice notice-success"><p>Gespeichert.</p></div>' : '' );
	echo '<p style="max-width:700px">Füge das Formular auf einer Seite oder im Footer ein mit dem Kurzcode <code>[mx_support]</code> (englisch: <code>[mx_support lang="en"]</code>). Alle Nachrichten findest du links unter „Support“ und zusätzlich per E-Mail.</p>';
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxsp_einst">'; wp_nonce_field( 'mxsp_einst' );
	echo '<p><label><b>E-Mail-Adresse für neue Nachrichten</b><br><input type="email" name="mail" value="' . esc_attr( (string) get_option( 'mxsp_mail', '' ) ) . '" placeholder="' . esc_attr( get_option( 'admin_email' ) ) . '" style="width:340px"></label><br><span class="description">Leer lassen = Admin-E-Mail der Website (' . esc_html( get_option( 'admin_email' ) ) . ').</span></p><p><label><b>Textbausteine für Antworten</b> (eine Zeile pro Baustein: Titel | Text, <code>{name}</code> wird durch den Namen ersetzt)<br><textarea name="bausteine" rows="8" style="width:100%;max-width:700px">' . esc_textarea( mxsp_bausteine_roh() ) . '</textarea></label></p><p><button class="button button-primary">Speichern</button></p></form></div>';
}

// Ideen-Kasten ganz unten, nur auf der Startseite der Community (fuehrt zum Support-Formular, Art "Anregung" vorgewaehlt)
add_filter( 'the_content', function ( $c ) {
	if ( ! function_exists( 'mxco_is_page' ) || ! mxco_is_page() || ! in_the_loop() || ! is_main_query() || ! is_user_logged_in() ) { return $c; }
	if ( ! empty( $_GET['ansicht'] ) || ! empty( $_GET['bereich'] ) ) { return $c; } // nur auf der Startseite der Community, nicht auf den Unterseiten
	if ( function_exists( 'mxid_box_html' ) ) { return $c . mxid_box_html(); }
	$u = add_query_arg( 'art', 'anregung', home_url( '/support/' ) );
	return $c . '<div style="max-width:1040px;margin:26px auto 10px;padding:20px 22px;border-radius:18px;background:#f7f4ff;border:1px solid #cdbfff;color:#14112b;display:flex;gap:16px;align-items:center;justify-content:space-between;flex-wrap:wrap"><div><b style="font-size:18px;color:#14112b">&#128161; Deine Ideen für die Community</b><br><span style="color:#14112b">Hast du eine Idee für ein neues Feature oder eine Verbesserung? Schreib sie uns, wir lesen alles.</span></div><a href="' . esc_url( $u ) . '" style="display:inline-block;padding:12px 22px;border-radius:12px;background:#6d4aff;color:#fff!important;font-weight:700;text-decoration:none!important">Idee einreichen</a></div>';
}, 99 );

// Footer: Link "Support & Feedback" (Deutsch /support/, Englisch /support-en/) direkt unter dem Datenschutz-Link
function mxsp_footer( $html ) {
	if ( ! preg_match( '#<footer\b.*?</footer>#si', $html, $m, PREG_OFFSET_CAPTURE ) ) { return $html; }
	$f = $m[0][0]; $en = function_exists( 'mx_is_english_page' ) && mx_is_english_page();
	$url = home_url( $en ? '/support-en/' : '/support/' );
	if ( false !== strpos( $f, '/support/' ) || false !== strpos( $f, '/support-en/' ) ) { return $html; }
	$neu = preg_replace_callback( '#(<li\b[^>]*>\s*<a\b[^>]*href="([^"]*)"[^>]*>(.*?)</a>\s*</li>)#is', function ( $mm ) use ( $url, $en ) {
		static $fertig = false; if ( $fertig || ! preg_match( '#datenschutz|privacy-policy#i', $mm[2] ) || preg_match( '#app-privacy|app-datenschutz#i', $mm[2] ) ) { return $mm[0]; }
		$fertig = true; $kopie = str_replace( $mm[2], esc_url( $url ), $mm[1] ); $kopie = str_replace( $mm[3], esc_html( 'Support & Feedback' ), $kopie );
		return $mm[0] . $kopie;
	}, $f );
	if ( ! $neu || $neu === $f ) { return $html; }
	return substr_replace( $html, $neu, $m[0][1], strlen( $m[0][0] ) );
}
add_action( 'template_redirect', function () {
	if ( is_admin() || is_feed() || wp_doing_ajax() ) { return; }
	ob_start( 'mxsp_footer' );
}, 30 );

// ---------------------------------------------------------------------------
// Antworten direkt im Admin (Status offen/beantwortet, Textbausteine, Versand ueber WordPress)
// ---------------------------------------------------------------------------
function mxsp_bausteine_roh() {
	$r = get_option( 'mxsp_bausteine', null );
	if ( null === $r || '' === trim( (string) $r ) ) {
		$r = "Danke für deine Nachricht | Danke für deine Nachricht! Wir haben sie gelesen und melden uns, sobald wir mehr wissen.\n"
			. "Passwort vergessen | Du kannst dein Passwort selbst zurücksetzen: Öffne die Anmeldeseite und tippe auf „Passwort vergessen“. Du bekommst dann eine Mail mit einem Link.\n"
			. "App auf Android | Auf Android öffnest du matrixxer.com in Chrome, tippst oben rechts auf die drei Punkte und wählst „App installieren“. Auf dem iPhone findest du die App im Apple App Store.\n"
			. "Danke für die Idee | Danke für deine Idee! Wir haben sie notiert und schauen, ob wir sie in die Community einbauen können.";
	}
	return (string) $r;
}
function mxsp_bausteine() {
	$out = array(); foreach ( preg_split( '~\R~', mxsp_bausteine_roh() ) as $z ) { $p = explode( '|', $z, 2 ); if ( 2 === count( $p ) && '' !== trim( $p[0] ) && '' !== trim( $p[1] ) ) { $out[] = array( trim( $p[0] ), trim( $p[1] ) ); } }
	return $out;
}
add_action( 'add_meta_boxes', function () {
	add_meta_box( 'mxsp_antwort_box', 'Antworten', function ( $p ) {
		wp_nonce_field( 'mxsp_antwort', 'mxsp_an' ); $name = (string) get_post_meta( $p->ID, 'mxsp_name', true ); $m = (string) get_post_meta( $p->ID, 'mxsp_mail', true );
		$st = get_post_meta( $p->ID, 'mxsp_status', true ); $alt = (array) get_post_meta( $p->ID, 'mxsp_antworten', true );
		echo '<p>Status: <strong style="color:' . ( 'beantwortet' === $st ? '#1a7f37' : '#b8302f' ) . '">' . ( 'beantwortet' === $st ? 'beantwortet' : 'offen' ) . '</strong></p>';
		foreach ( $alt as $a ) { if ( is_array( $a ) ) { echo '<div style="background:#f6f7f7;border-left:4px solid #1a7f37;padding:8px 12px;margin:0 0 8px"><small>' . esc_html( (string) ( $a['zeit'] ?? '' ) ) . ' an ' . esc_html( (string) ( $a['an'] ?? '' ) ) . '</small><br>' . nl2br( esc_html( (string) ( $a['text'] ?? '' ) ) ) . '</div>'; } }
		if ( ! is_email( $m ) ) { echo '<p style="color:#b8302f">Keine gültige E-Mail-Adresse beim Absender, Antwort per Mail nicht möglich.</p>'; return; }
		$b = mxsp_bausteine();
		if ( $b ) { echo '<p><label>Textbaustein einfügen: <select id="mxsp-bs"><option value="">– wählen –</option>'; foreach ( $b as $i => $x ) { echo '<option value="' . (int) $i . '">' . esc_html( $x[0] ) . '</option>'; } echo '</select></label></p>'; }
		echo '<p><textarea name="mxsp_antwort" id="mxsp-antwort" rows="8" style="width:100%" placeholder="Deine Antwort an ' . esc_attr( $name ?: $m ) . '"></textarea></p>'
			. '<p><button type="submit" name="mxsp_senden" value="1" class="button button-primary button-large">Antwort jetzt senden</button> &nbsp; <label><input type="checkbox" name="mxsp_erledigt" value="1"' . checked( 'beantwortet', $st, false ) . '> Ohne Mail als beantwortet markieren</label></p>'
			. '<p class="description">Die Mail geht an ' . esc_html( $m ) . ' und wird hier gespeichert. Antworten auf diese Mail kommen bei ' . esc_html( mxsp_empfaenger() ) . ' an.</p>';
		echo '<script>(function(){var s=document.getElementById("mxsp-bs"),t=document.getElementById("mxsp-antwort"),B=' . wp_json_encode( array_column( $b, 1 ) ) . ',N=' . wp_json_encode( $name ) . ';if(!s||!t)return;s.addEventListener("change",function(){if(s.value==="")return;var x=(B[s.value]||"").replace(/\{name\}/g,N||"");t.value=(t.value?t.value+"\n\n":"")+x;s.value=""})})();</script>';
	}, 'mx_support', 'normal', 'high' );
} );
add_action( 'save_post_mx_support', function ( $id ) {
	if ( ! isset( $_POST['mxsp_an'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['mxsp_an'] ) ), 'mxsp_antwort' ) || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $id ) ) { return; }
	$uid = get_current_user_id(); $text = trim( sanitize_textarea_field( wp_unslash( $_POST['mxsp_antwort'] ?? '' ) ) );
	if ( ! empty( $_POST['mxsp_senden'] ) ) {
		$m = (string) get_post_meta( $id, 'mxsp_mail', true );
		if ( '' === $text ) { set_transient( 'mxsp_err_' . $uid, 'Nicht gesendet: Die Antwort ist leer.', 60 ); return; }
		if ( ! is_email( $m ) ) { set_transient( 'mxsp_err_' . $uid, 'Nicht gesendet: Keine gültige E-Mail-Adresse beim Absender.', 60 ); return; }
		$name = (string) get_post_meta( $id, 'mxsp_name', true ); $p = get_post( $id );
		$body = 'Hallo ' . ( $name ?: '' ) . ",\n\n" . $text . "\n\nLiebe Grüße\nNicki und Jonathan\nMatrixxer Academy\n\n---\nDeine Nachricht:\n" . wp_strip_all_tags( (string) $p->post_content );
		$fail = ''; $cb = function ( $e ) use ( &$fail ) { $fail = $e instanceof WP_Error ? $e->get_error_message() : ''; };
		add_action( 'wp_mail_failed', $cb );
		$ok = wp_mail( $m, 'Re: ' . $p->post_title, $body, array( 'Reply-To: ' . mxsp_empfaenger() ) );
		remove_action( 'wp_mail_failed', $cb );
		if ( $ok ) {
			$alt = (array) get_post_meta( $id, 'mxsp_antworten', true ); $alt[] = array( 'zeit' => current_time( 'd.m.Y H:i' ), 'an' => $m, 'text' => $text );
			update_post_meta( $id, 'mxsp_antworten', $alt ); update_post_meta( $id, 'mxsp_status', 'beantwortet' );
			set_transient( 'mxsp_ok_' . $uid, 'Antwort an ' . $m . ' gesendet.', 60 );
		} else { set_transient( 'mxsp_err_' . $uid, 'Die Mail konnte nicht gesendet werden.' . ( $fail ? ' Meldung des Mailservers: ' . $fail : '' ), 60 ); }
		return;
	}
	update_post_meta( $id, 'mxsp_status', ! empty( $_POST['mxsp_erledigt'] ) ? 'beantwortet' : 'offen' );
} );
add_action( 'admin_notices', function () {
	$u = get_current_user_id();
	foreach ( array( 'err' => 'error', 'ok' => 'success' ) as $k => $t ) { if ( $m = get_transient( 'mxsp_' . $k . '_' . $u ) ) { delete_transient( 'mxsp_' . $k . '_' . $u ); echo '<div class="notice notice-' . $t . '"><p>' . esc_html( $m ) . '</p></div>'; } }
} );

