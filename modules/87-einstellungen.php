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

// Voreinstellungen fürs Teilen: Wochen-Journal mit der Community, und für Alma und Luna je Traum, Tagebuch und Trigger
function mxse_typen() { return array( 'traum' => 'Träume', 'tagebuch' => 'Tagebucheinträge', 'trigger' => 'Trigger' ); }
add_action( 'admin_post_mxse_teilen', function () {
	if ( ! is_user_logged_in() ) { wp_die( 'Bitte melde dich an.' ); } check_admin_referer( 'mxse_teilen' );
	$s = array( 'woche' => empty( $_POST['woche'] ) ? 0 : 1 );
	foreach ( array( 'alma', 'luna' ) as $w ) { foreach ( array_keys( mxse_typen() ) as $t ) { $s[ $w . '_' . $t ] = empty( $_POST[ $w . '_' . $t ] ) ? 0 : 1; } }
	update_user_meta( get_current_user_id(), 'mxse_std', $s );
	wp_safe_redirect( mxse_url( array( 'k' => 'teilen', 'gespeichert' => 1 ) ) ); exit;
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
	return mxse_umleiten( '<p class="mxk-small" style="margin:0 0 10px">Wähle, welche E-Mails du von uns bekommen möchtest. Wichtige Mails zu Bestellungen und deinem Konto kommen immer.</p>' . $h, 'mail' );
}

function mxse_teilen( $uid ) {
	$hatA = function_exists( 'mxtr_alma_ok' ) && mxtr_alma_ok(); $hatL = function_exists( 'mxtr_luna_ok' ) && mxtr_luna_ok();
	$std = function ( $w, $t ) { return function_exists( 'mxtr_teilen_std' ) ? mxtr_teilen_std( $w, $t ) : 'luna' === $w; };
	$name = function_exists( 'mxco_name' ) ? mxco_name( $uid ) : wp_get_current_user()->display_name; $wo = function_exists( 'mxco_teilen_std' ) && mxco_teilen_std();
	$h = '<div class="mxk-card"><h3 style="margin-top:0">Was ist privat, was sehen andere?</h3><ul class="mxse-ul">'
		. '<li>🔒 <b>Nur du:</b> Traumjournal, Logbuch und Tagebuch, Zähler, Intentionen und deine Auswertung.</li>'
		. '<li>👥 <b>Die Community:</b> Beiträge und Antworten im Austausch, und Wochen-Journal-Einträge, die du teilst. Sie erscheinen mit deinem Namen „' . esc_html( $name ) . '“.</li>'
		. '<li>🤝 <b>Dein Buddy:</b> nur das, was du im Buddy-Bereich teilst.</li></ul></div>';
	$h .= '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxse_teilen">' . wp_nonce_field( 'mxse_teilen', '_wpnonce', true, false );
	$h .= '<div class="mxk-card"><h3 style="margin-top:0">📅 52 Wochen Programm: dein Journal</h3><p class="mxk-small">Unter jedem Journal-Eintrag steht „Mit der Community teilen“. Wie soll es sein, wenn du einen neuen Eintrag schreibst?</p>'
		. '<label class="mxse-c"><input type="radio" name="woche" value="0"' . ( $wo ? '' : ' checked' ) . '> Jedes Mal selbst entscheiden (Häkchen ist aus)</label>'
		. '<label class="mxse-c"><input type="radio" name="woche" value="1"' . ( $wo ? ' checked' : '' ) . '> Grundsätzlich teilen (Häkchen ist schon gesetzt, du kannst es abwählen)</label></div>';
	foreach ( array( 'alma' => array( '🦋 Alma', 'begleitet dich im Wandel', $hatA ), 'luna' => array( '🌙 Luna', 'begleitet dich beim Klarträumen', $hatL ) ) as $w => $x ) {
		$h .= '<div class="mxk-card"><h3 style="margin-top:0">' . $x[0] . '</h3><p class="mxk-small">' . esc_html( mb_substr( $x[0], 2 ) ) . ' ' . $x[1] . ' und sieht nur, was du bei einem Eintrag angeklickt hast.' . ( $x[2] ? '' : ' ' . esc_html( mb_substr( $x[0], 2 ) ) . ' gibt es im Portal ab 2027.' ) . ' Hier legst du fest, was bei neuen Einträgen schon angehakt ist:</p>';
		foreach ( mxse_typen() as $t => $l ) { $h .= '<label class="mxse-c"><input type="checkbox" name="' . $w . '_' . $t . '" value="1"' . ( $std( $w, $t ) ? ' checked' : '' ) . '> ' . esc_html( $l ) . ' mit ' . esc_html( mb_substr( $x[0], 2 ) ) . ' teilen</label>'; }
		$h .= '</div>';
	}
	return $h . '<p style="margin:12px 0 0"><button class="mxk-btn">Speichern</button></p></form>';
}

function mxse_logbuch() {
	if ( ! function_exists( 'mxtb_einstellungen' ) || ! function_exists( 'mxtb_ok' ) || ! mxtb_ok() ) { return ''; }
	$GLOBALS['mxtb_einst_zurueck'] = 'einstellungen';
	$h = ( function_exists( 'mxtb_css' ) ? mxtb_css() : '' ) . '<div class="mxtb">' . mxtb_einstellungen() . '</div>';
	unset( $GLOBALS['mxtb_einst_zurueck'] );
	return $h;
}

function mxse_konto() {
	$k = function_exists( 'mxa_konto_url' ) ? mxa_konto_url() : home_url( '/mein-konto/' );
	$ed = function_exists( 'wc_get_account_endpoint_url' ) ? wc_get_account_endpoint_url( 'edit-account' ) : $k;
	return '<div class="mxk-card"><p class="mxk-small" style="margin-top:0">Name, E-Mail-Adresse und Passwort änderst du in deinem Konto.</p><div class="mxse-b">'
		. '<a class="mxk-btn" href="' . esc_url( $ed ) . '">Name und E-Mail ändern</a>'
		. '<a class="mxk-btn mxk-btn2" href="' . esc_url( $ed ) . '#password_current">Passwort ändern</a>'
		. '<a class="mxk-btn mxk-btn2" href="' . esc_url( $k ) . '">Mein Konto</a>'
		. '<a class="mxk-btn mxk-btn2" href="' . esc_url( wp_logout_url( home_url( '/' ) ) ) . '">Abmelden</a></div></div>';
}

function mxse_html( $uid ) {
	$h = '<style>.mxse-ul{margin:6px 0 0;padding-left:0;list-style:none}.mxse-ul li{margin:0 0 8px;line-height:1.45}.mxse-c{display:flex;gap:10px;align-items:center;margin:8px 0;padding:12px;border-radius:12px;background:#f3efff;border:1px solid #d9cffb;font-weight:600;cursor:pointer}.mxse-c input{width:20px;height:20px;margin:0;flex:none}.mxse-c small{font-weight:400;opacity:.75;margin-left:4px}.mxse-b{display:flex;flex-wrap:wrap;gap:8px}</style>'
		. '<h2 style="margin:0 0 4px">⚙️ Einstellungen</h2><p class="mxk-small" style="margin:0 0 14px">Alles an einem Ort: E-Mails, Teilen und Privatsphäre, Logbuch und Konto. Tippe eine Kachel an.</p>'
		. ( isset( $_GET['gespeichert'] ) ? '<p class="mxk-msg">Gespeichert.</p>' : '' );
	return $h . mxco_kacheln( 'mxse-k', array(
		array( 'k' => 'mail', 'i' => '✉️', 't' => 'E-Mails', 's' => 'Welche Mails du bekommst', 'h' => mxse_mails( $uid ) ),
		array( 'k' => 'teilen', 'i' => '🔒', 't' => 'Teilen und Privatsphäre', 's' => 'Privat, Community, Alma, Luna', 'h' => mxse_teilen( $uid ) ),
		array( 'k' => 'logbuch', 'i' => '📓', 't' => 'Logbuch', 's' => 'Bausteine, Listen, Zyklus', 'h' => mxse_logbuch() ),
		array( 'k' => 'konto', 'i' => '👤', 't' => 'Konto', 's' => 'Name, E-Mail, Passwort', 'h' => mxse_konto() ),
	) );
}
