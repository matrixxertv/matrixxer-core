<?php
/**
 * Matrixxer Core: Dein erster Astralreise-Test in 7 Tagen (Praefix mxe_).
 * Kostenloser Mini-Einstieg per E-Mail, ohne Konto. Doppelte Bestaetigung, ein Tag pro Mail, Tagesseiten per persoenlichem Link.
 * Shortcode: [mx_einstieg]
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function mxe_t() { global $wpdb; return $wpdb->prefix . 'mxe_abo'; }
function mxe_len( $s, $n ) { return function_exists( 'mb_substr' ) ? mb_substr( $s, 0, $n ) : substr( $s, 0, $n ); }
function mxe_page_id() { return (int) get_option( 'mxe_page' ); }
function mxe_url( $args = array() ) {
	$id = mxe_page_id();
	$u  = $id && get_post_status( $id ) ? get_permalink( $id ) : home_url( '/astralreise-test/' );
	return $args ? add_query_arg( $args, $u ) : $u;
}

function mxe_tage_standard() {
	return array(
		1 => array( 'Ankommen', "Heute geht es nur um eines: zur Ruhe kommen. Leg dich bequem hin oder setz dich, schließe die Augen und gehe deinen Körper einmal von den Füßen bis zum Kopf durch. Du musst nichts verändern, nur wahrnehmen.\n\nNimm dir dann einen Zettel und schreibe einen Satz auf: „Ich möchte in dieser Woche erleben …“. Das ist deine Absicht für die sieben Tage.\n\nDauer: etwa 10 Minuten." ),
		2 => array( 'Atmung und Körpergefühl', "Atme heute fünf Minuten lang bewusst: vier Sekunden ein, sechs Sekunden aus. Spüre bei jedem Ausatmen, wie dein Körper ein Stück schwerer wird.\n\nAchte darauf, wo du den Körper am stärksten spürst, und wo kaum. Diese Wahrnehmung ist die Grundlage für alles Weitere.\n\nDauer: 5 bis 10 Minuten, am besten abends." ),
		3 => array( 'Traumerinnerung', "Lege dir heute Abend Stift und Zettel oder dein Handy neben das Bett. Wenn du aufwachst, bleib noch einen Moment still liegen und frage dich: Was war gerade? Auch Fetzen, Gefühle oder ein einzelnes Bild zählen.\n\nSchreibe es sofort auf, bevor du aufstehst. Wenn du nichts weißt, schreib genau das auf. Auch das ist ein Ergebnis.\n\nTipp: Im Traumprotokoll der Community kannst du das mit wenigen Klicks festhalten.\n\nDauer: 3 Minuten am Morgen." ),
		4 => array( 'Der Zwischenzustand', "Zwischen Wachsein und Schlaf gibt es einen Bereich, in dem Bilder, Geräusche oder ein leichtes Kribbeln auftauchen können. Heute beobachtest du ihn nur.\n\nLeg dich zum Einschlafen oder für eine kurze Ruhepause hin und schau, was auftaucht, ohne einzugreifen. Du musst nichts herbeiführen. Wenn du dabei einschläfst, ist das in Ordnung.\n\nSchreibe danach kurz auf, was dir aufgefallen ist.\n\nDauer: 15 bis 20 Minuten." ),
		5 => array( 'Absicht und Realitätscheck', "Heute baust du zwei kleine Gewohnheiten auf. Erstens: Stelle dir drei Mal am Tag die Frage „Träume ich gerade?“ und schau dabei bewusst auf deine Hände. Im Alltag ist die Antwort Nein. Mit der Zeit nimmst du die Frage mit in den Traum.\n\nZweitens: Sage dir beim Einschlafen dreimal einen Satz, zum Beispiel „Heute Nacht erinnere ich mich an meine Träume und bin mir bewusst, dass ich träume“.\n\nDauer: wenige Minuten, verteilt über den Tag." ),
		6 => array( 'Dein Testabend', "Heute ist dein Testabend. Mach dir einen ruhigen Abend, ohne Alkohol und ohne schweres Essen. Gehe die Übungen von Tag 2 bis 5 noch einmal in kurzer Form durch: Atmung, Absicht, Satz beim Einschlafen.\n\nWenn du magst, stelle dir einen Wecker nach etwa fünf bis sechs Stunden. Bleibe dann zehn Minuten wach, wiederhole deine Absicht und lege dich wieder hin.\n\nSchreibe morgen früh sofort auf, was du erinnerst.\n\nDauer: etwa 20 Minuten am Abend." ),
		7 => array( 'Rückblick und nächster Schritt', "Du hast sieben Tage geübt. Schau dir deine Notizen an: Woran hast du dich erinnert? Was ist dir aufgefallen, in den Träumen, im Alltag oder beim Einschlafen? Es zählt jede Kleinigkeit.\n\nWas hat dir am meisten geholfen? Das üben wir weiter. Wenn du magst, mache aus dieser Woche eine Gewohnheit: ein paar Minuten am Abend und ein Eintrag am Morgen.\n\nIn der Matrixxer Community findest du dafür Wochenübungen, ein Tagebuch und Menschen, die denselben Weg gehen.\n\nDauer: 10 Minuten." ),
	);
}
function mxe_tage() {
	$t = mxe_tage_standard(); $o = get_option( 'mxe_tage' );
	if ( is_array( $o ) ) { foreach ( $t as $i => $x ) { if ( isset( $o[ $i ] ) && is_array( $o[ $i ] ) && '' !== trim( (string) ( $o[ $i ][0] ?? '' ) ) ) { $t[ $i ] = array( (string) $o[ $i ][0], (string) ( $o[ $i ][1] ?? '' ) ); } } }
	return $t;
}
function mxe_intro() {
	$o = trim( (string) get_option( 'mxe_intro', '' ) );
	return '' !== $o ? $o : "Sieben Tage, jeden Tag eine kleine Übung von 5 bis 20 Minuten. Du lernst, dich an deine Träume zu erinnern, den Zwischenzustand vor dem Einschlafen wahrzunehmen und dir eine klare Absicht zu setzen. Am Ende hast du deinen ersten eigenen Test hinter dir.\n\nKostenlos, ohne Konto. Du bekommst jeden Morgen eine kurze Mail mit der Aufgabe des Tages.";
}

add_action( 'init', function () {
	if ( get_option( 'mxe_db_version' ) === '1' ) { return; }
	global $wpdb; require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	dbDelta( 'CREATE TABLE ' . mxe_t() . " (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		email varchar(190) NOT NULL,
		vorname varchar(80) NOT NULL DEFAULT '',
		token varchar(40) NOT NULL,
		status varchar(10) NOT NULL DEFAULT 'pending',
		newsletter tinyint(1) NOT NULL DEFAULT 0,
		start date DEFAULT NULL,
		mail_tag tinyint(2) NOT NULL DEFAULT 0,
		erledigt varchar(20) NOT NULL DEFAULT '',
		erstellt datetime NOT NULL,
		PRIMARY KEY  (id),
		UNIQUE KEY email (email),
		UNIQUE KEY token (token),
		KEY status (status)
	) " . $wpdb->get_charset_collate() . ';' );
	update_option( 'mxe_db_version', '1', false );
}, 8 );

// ---------------------------------------------------------------------------
// Hilfen
// ---------------------------------------------------------------------------
function mxe_abo( $token ) {
	global $wpdb; $token = preg_replace( '/[^A-Za-z0-9]/', '', (string) $token );
	return strlen( $token ) >= 16 ? $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . mxe_t() . ' WHERE token=%s', $token ) ) : null;
}
function mxe_erlaubt( $a ) {
	if ( 'pending' === $a->status || ! $a->start ) { return 0; }
	$d = (int) floor( ( strtotime( current_time( 'Y-m-d' ) ) - strtotime( $a->start ) ) / DAY_IN_SECONDS );
	return max( 1, min( 7, $d + 1 ) );
}
function mxe_erledigt( $a ) { return array_values( array_filter( array_map( 'intval', explode( ',', (string) $a->erledigt ) ) ) ); }
function mxe_mail( $a, $betreff, $text ) {
	$gruss = '' !== $a->vorname ? 'Hallo ' . $a->vorname : 'Hallo';
	return wp_mail( $a->email, $betreff, $gruss . ",\n\n" . $text . "\n\n--\nMatrixxer · matrixxer.com\nKeine Mails mehr? Hier abmelden: " . mxe_url( array( 'mxe_ab' => $a->token ) ) );
}
function mxe_tagesmail( $a, $n ) {
	$tage = mxe_tage(); if ( ! isset( $tage[ $n ] ) ) { return false; }
	$teaser = wp_strip_all_tags( strtok( $tage[ $n ][1], "\n" ) );
	return mxe_mail( $a, 'Tag ' . $n . ' von 7: ' . $tage[ $n ][0], "dein Tag " . $n . " im Astralreise-Test: " . $tage[ $n ][0] . "\n\n" . $teaser . "\n\nDie ganze Aufgabe findest du hier:\n" . mxe_url( array( 'mxe' => $a->token, 'tag' => $n ) ) . "\n\nSolltest du etwas als belastend erleben, hör einfach auf. Die Übungen sind keine Therapie und kein Ersatz für ärztliche Hilfe." );
}
function mxe_rate( $max = 6 ) {
	$k = 'mxe_rl_' . md5( (string) ( $_SERVER['REMOTE_ADDR'] ?? '' ) ); $n = (int) get_transient( $k );
	if ( $n >= $max ) { return false; } set_transient( $k, $n + 1, HOUR_IN_SECONDS ); return true;
}
function mxe_back( $args = array() ) { wp_safe_redirect( mxe_url( $args ) ); exit; }

// ---------------------------------------------------------------------------
// Handler
// ---------------------------------------------------------------------------
function mxe_anmelden() {
	global $wpdb;
	if ( ! empty( $_POST['mxe_website'] ) ) { mxe_back( array( 'mxe_msg' => 'gesendet' ) ); }
	$email = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) ); $vor = mxe_len( sanitize_text_field( wp_unslash( $_POST['vorname'] ?? '' ) ), 80 );
	if ( ! is_email( $email ) ) { mxe_back( array( 'mxe_msg' => 'mail' ) ); }
	if ( empty( $_POST['einverstanden'] ) ) { mxe_back( array( 'mxe_msg' => 'zustimmung' ) ); }
	if ( ! mxe_rate() ) { mxe_back( array( 'mxe_msg' => 'zuviel' ) ); }
	$nl = empty( $_POST['newsletter'] ) ? 0 : 1;
	$a = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . mxe_t() . ' WHERE email=%s', $email ) );
	if ( $a && 'pending' !== $a->status ) {
		mxe_mail( $a, 'Dein Link zum Astralreise-Test', "du bist schon beim Astralreise-Test dabei. Hier ist dein persönlicher Link zu allen Tagen:\n\n" . mxe_url( array( 'mxe' => $a->token ) ) );
		mxe_back( array( 'mxe_msg' => 'gesendet' ) );
	}
	if ( ! $a ) {
		$wpdb->insert( mxe_t(), array( 'email' => $email, 'vorname' => $vor, 'token' => wp_generate_password( 24, false ), 'status' => 'pending', 'newsletter' => $nl, 'erstellt' => current_time( 'mysql' ) ) );
		$a = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . mxe_t() . ' WHERE email=%s', $email ) );
	} else {
		$wpdb->update( mxe_t(), array( 'vorname' => $vor, 'newsletter' => $nl ), array( 'id' => $a->id ) ); $a->vorname = $vor;
	}
	if ( $a ) { mxe_mail( $a, 'Bitte bestätige deine Anmeldung', "schön, dass du den Astralreise-Test in 7 Tagen machen möchtest. Bitte bestätige deine Anmeldung mit diesem Link:\n\n" . mxe_url( array( 'mxe_ok' => $a->token ) ) . "\n\nErst danach schicken wir dir die erste Aufgabe. Wenn du dich nicht angemeldet hast, ignoriere diese Mail einfach." ); }
	mxe_back( array( 'mxe_msg' => 'gesendet' ) );
}
add_action( 'admin_post_nopriv_mxe_anmelden', 'mxe_anmelden' );
add_action( 'admin_post_mxe_anmelden', 'mxe_anmelden' );
function mxe_fertig() {
	global $wpdb; $a = mxe_abo( wp_unslash( $_POST['t'] ?? '' ) ); $n = (int) ( $_POST['tag'] ?? 0 );
	if ( ! $a || $n < 1 || $n > mxe_erlaubt( $a ) ) { mxe_back(); }
	$e = mxe_erledigt( $a ); if ( ! in_array( $n, $e, true ) ) { $e[] = $n; sort( $e ); }
	$wpdb->update( mxe_t(), array( 'erledigt' => implode( ',', $e ) ), array( 'id' => $a->id ) );
	if ( 7 === $n ) {
		$u = get_user_by( 'email', $a->email );
		if ( $u ) { update_user_meta( $u->ID, 'mxe_fertig', 1 ); if ( function_exists( 'mxcb_pruefe' ) ) { mxcb_pruefe( $u->ID ); } }
	}
	mxe_back( array( 'mxe' => $a->token, 'tag' => $n, 'mxe_msg' => 'erledigt' ) );
}
add_action( 'admin_post_nopriv_mxe_fertig', 'mxe_fertig' );
add_action( 'admin_post_mxe_fertig', 'mxe_fertig' );

// ---------------------------------------------------------------------------
// Taegliche Mails
// ---------------------------------------------------------------------------
add_action( 'init', function () { if ( ! wp_next_scheduled( 'mxe_cron' ) ) { wp_schedule_event( time() + 600, 'hourly', 'mxe_cron' ); } } );
add_action( 'mxe_cron', 'mxe_versand' );
function mxe_versand( $stunde = null ) {
	global $wpdb; $h = null === $stunde ? (int) current_time( 'G' ) : (int) $stunde; $n = 0;
	$wpdb->query( $wpdb->prepare( 'DELETE FROM ' . mxe_t() . " WHERE status='pending' AND erstellt < %s", gmdate( 'Y-m-d H:i:s', time() - 7 * DAY_IN_SECONDS ) ) );
	if ( $h < 7 || $h > 20 ) { return 0; }
	$rows = $wpdb->get_results( "SELECT * FROM " . mxe_t() . " WHERE status='aktiv' AND mail_tag < 7 LIMIT 300" );
	foreach ( $rows as $a ) {
		$soll = mxe_erlaubt( $a ); $next = (int) $a->mail_tag + 1;
		if ( $next > $soll ) { continue; }
		if ( mxe_tagesmail( $a, $next ) ) {
			$wpdb->update( mxe_t(), array( 'mail_tag' => $next, 'status' => 7 === $next ? 'fertig' : 'aktiv' ), array( 'id' => $a->id ) ); $n++;
		}
	}
	return $n;
}

// ---------------------------------------------------------------------------
// Seite
// ---------------------------------------------------------------------------
function mxe_hinweis() { return '<p class="mxk-small">Hinweis: Die Übungen sind keine Therapie und ersetzen keine ärztliche oder psychologische Hilfe. Wenn du etwas als belastend erlebst, höre einfach auf.</p>'; }
function mxe_shortcode() {
	if ( ! defined( 'DONOTCACHEPAGE' ) && ( isset( $_GET['mxe'] ) || isset( $_GET['mxe_ok'] ) || isset( $_GET['mxe_ab'] ) ) ) { define( 'DONOTCACHEPAGE', true ); }
	global $wpdb;
	$msg = array( 'gesendet' => 'Fast geschafft! Bitte schau in dein Postfach und bestätige deine Anmeldung. Schau auch im Spam-Ordner nach.', 'mail' => 'Bitte gib eine gültige E-Mail-Adresse ein.', 'zustimmung' => 'Bitte setze das Häkchen, damit wir dir die Mails schicken dürfen.', 'zuviel' => 'Zu viele Versuche. Bitte versuche es später noch einmal.', 'erledigt' => 'Super, das hast du geschafft.' );
	$m = isset( $_GET['mxe_msg'] ) ? sanitize_key( wp_unslash( $_GET['mxe_msg'] ) ) : '';
	$h = '<div class="mxk mxco mxe">';
	if ( isset( $msg[ $m ] ) ) { $h .= '<div class="mxk-card mxcb-meld ' . ( in_array( $m, array( 'gesendet', 'erledigt' ), true ) ? 'ok' : 'fehl' ) . '"><p>' . esc_html( $msg[ $m ] ) . '</p></div>'; }
	// Abmelden
	if ( isset( $_GET['mxe_ab'] ) ) {
		$a = mxe_abo( wp_unslash( $_GET['mxe_ab'] ) );
		if ( $a ) { $wpdb->delete( mxe_t(), array( 'id' => $a->id ) ); }
		return $h . '<div class="mxk-card"><h3>Du bist abgemeldet</h3><p>Wir haben deine Daten gelöscht und schicken dir keine Mails mehr zum Astralreise-Test.</p></div></div>';
	}
	// Bestaetigen
	if ( isset( $_GET['mxe_ok'] ) ) {
		$a = mxe_abo( wp_unslash( $_GET['mxe_ok'] ) );
		if ( ! $a ) { return $h . '<div class="mxk-card"><h3>Link nicht gültig</h3><p>Dieser Link ist abgelaufen oder bereits benutzt. Du kannst dich unten neu anmelden.</p></div></div>'; }
		if ( 'pending' === $a->status ) {
			$wpdb->update( mxe_t(), array( 'status' => 'aktiv', 'start' => current_time( 'Y-m-d' ), 'mail_tag' => 1 ), array( 'id' => $a->id ) ); $a->status = 'aktiv'; $a->start = current_time( 'Y-m-d' );
			if ( $a->newsletter && function_exists( 'matrixxer_reach_add_contact' ) && defined( 'MATRIXXER_REACH_TAG_WEBSITE_SUBSCRIBER' ) ) { matrixxer_reach_add_contact( $a->email, $a->vorname, '', array( MATRIXXER_REACH_TAG_WEBSITE_SUBSCRIBER ), 'mxe_reach_last_response' ); }
			mxe_tagesmail( $a, 1 );
		}
		return $h . '<div class="mxk-card"><h3>Du bist dabei!</h3><p>Danke, deine Anmeldung ist bestätigt. Die Aufgabe für Tag 1 findest du jetzt hier und in deinem Postfach.</p><p><a class="mxk-btn" href="' . esc_url( mxe_url( array( 'mxe' => $a->token, 'tag' => 1 ) ) ) . '">Zu Tag 1</a></p></div></div>';
	}
	// Persoenlicher Bereich
	if ( isset( $_GET['mxe'] ) ) {
		$a = mxe_abo( wp_unslash( $_GET['mxe'] ) );
		if ( ! $a || 'pending' === $a->status ) { return $h . '<div class="mxk-card"><h3>Link nicht gültig</h3><p>Bitte nutze den Link aus deiner Mail oder melde dich unten neu an.</p></div>' . mxe_form_html() . '</div>'; }
		$tage = mxe_tage(); $erl = mxe_erledigt( $a ); $ok = mxe_erlaubt( $a ); $n = isset( $_GET['tag'] ) ? (int) $_GET['tag'] : 0;
		$pct = (int) round( 100 * count( $erl ) / 7 );
		$bar = function_exists( 'mxk_bar' ) ? mxk_bar( $pct ) : '';
		if ( $n >= 1 && $n <= 7 ) {
			if ( $n > $ok ) { return $h . '<div class="mxk-card"><h3>Noch nicht dran</h3><p>Dieser Tag ist ab ' . esc_html( date_i18n( 'j. F', strtotime( $a->start . ' +' . ( $n - 1 ) . ' days' ) ) ) . ' für dich offen.</p><p><a class="mxk-btn mxk-btn2" href="' . esc_url( mxe_url( array( 'mxe' => $a->token ) ) ) . '">Zur Übersicht</a></p></div></div>'; }
			$done = in_array( $n, $erl, true );
			$h .= '<div class="mxk-card mxe-tag"><p class="mxk-small">Tag ' . $n . ' von 7</p><h3>' . esc_html( $tage[ $n ][0] ) . '</h3>' . wpautop( wp_kses_post( $tage[ $n ][1] ) ) . mxe_hinweis();
			if ( $done ) { $h .= '<p><b>&#10003; Erledigt</b></p>'; }
			else { $h .= '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxe_fertig"><input type="hidden" name="t" value="' . esc_attr( $a->token ) . '"><input type="hidden" name="tag" value="' . $n . '"><button class="mxk-btn">Heute gemacht</button></form>'; }
			$h .= '</div>';
			if ( 7 === $n && $done ) { $h .= mxe_abschluss_html(); }
			$h .= '<p class="mxe-nav">';
			if ( $n > 1 ) { $h .= '<a class="mxk-btn mxk-btn2" href="' . esc_url( mxe_url( array( 'mxe' => $a->token, 'tag' => $n - 1 ) ) ) . '">Zurück</a> '; }
			$h .= '<a class="mxk-btn mxk-btn2" href="' . esc_url( mxe_url( array( 'mxe' => $a->token ) ) ) . '">Übersicht</a>';
			if ( $n < 7 && $n + 1 <= $ok ) { $h .= ' <a class="mxk-btn" href="' . esc_url( mxe_url( array( 'mxe' => $a->token, 'tag' => $n + 1 ) ) ) . '">Weiter</a>'; }
			return $h . '</p></div>';
		}
		$h .= '<div class="mxk-card"><h3>Dein Astralreise-Test' . ( '' !== $a->vorname ? ', ' . esc_html( $a->vorname ) : '' ) . '</h3><p>' . (int) count( $erl ) . ' von 7 Tagen geschafft.</p>' . $bar . '</div>';
		for ( $i = 1; $i <= 7; $i++ ) {
			$off = $i <= $ok;
			$h .= '<div class="mxk-card mxe-zeile' . ( $off ? '' : ' mxe-zu' ) . '"><div><b>Tag ' . $i . ': ' . esc_html( $tage[ $i ][0] ) . '</b>' . ( in_array( $i, $erl, true ) ? ' <span class="mxk-small">&#10003; erledigt</span>' : '' ) . ( $off ? '' : '<br><span class="mxk-small">ab ' . esc_html( date_i18n( 'j. F', strtotime( $a->start . ' +' . ( $i - 1 ) . ' days' ) ) ) . '</span>' ) . '</div>' . ( $off ? '<a class="mxk-btn mxk-btn2" href="' . esc_url( mxe_url( array( 'mxe' => $a->token, 'tag' => $i ) ) ) . '">Öffnen</a>' : '' ) . '</div>';
		}
		return $h . '</div>';
	}
	// Startseite mit Anmeldung
	return $h . '<div class="mxk-card mxe-kopf"><h2>Dein erster Astralreise-Test in 7 Tagen</h2>' . wpautop( esc_html( mxe_intro() ) ) . '</div>' . mxe_form_html() . '</div>';
}
add_shortcode( 'mx_einstieg', 'mxe_shortcode' );
function mxe_form_html() {
	return '<div class="mxk-card"><h3>Jetzt kostenlos starten</h3><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="mxe-form"><input type="hidden" name="action" value="mxe_anmelden">'
		. '<p><label>Vorname<br><input type="text" name="vorname" maxlength="80" autocomplete="given-name"></label></p>'
		. '<p><label>E-Mail-Adresse<br><input type="email" name="email" required autocomplete="email"></label></p>'
		. '<p style="position:absolute;left:-9999px" aria-hidden="true"><label>Website<input type="text" name="mxe_website" tabindex="-1" autocomplete="off"></label></p>'
		. '<p class="mxk-small"><label><input type="checkbox" name="einverstanden" value="1" required> Ich möchte die 7 E-Mails zum Astralreise-Test bekommen. Meine Daten (Vorname, E-Mail) werden dafür gespeichert und nach der Abmeldung gelöscht. Abmelden geht jederzeit über den Link in jeder Mail.</label></p>'
		. '<p class="mxk-small"><label><input type="checkbox" name="newsletter" value="1"> Zusätzlich möchte ich gelegentlich den Matrixxer-Newsletter erhalten (freiwillig).</label></p>'
		. '<p><button class="mxk-btn">Test starten</button></p></form>' . mxe_hinweis() . '</div>';
}
function mxe_abschluss_html() {
	$link = function_exists( 'mxco_url' ) ? mxco_url() : home_url( '/community/' );
	return '<div class="mxk-card mxe-ende"><h3>Dein erster Test ist geschafft</h3><p>Das war ein echter Anfang. Mach daraus eine Gewohnheit: In der Matrixxer Community findest du Wochenübungen, ein Tagebuch, das Traumprotokoll und Menschen, die denselben Weg gehen.</p><p><a class="mxk-btn" href="' . esc_url( $link ) . '">Zur Community</a></p></div>';
}

// ---------------------------------------------------------------------------
// Admin
// ---------------------------------------------------------------------------
add_action( 'admin_menu', function () {
	if ( ! post_type_exists( 'mx_woche' ) ) { add_menu_page( 'Astralreise-Test', 'Astralreise-Test', 'manage_options', 'mxe-admin', 'mxe_admin_page', 'dashicons-star-filled', 58 ); return; }
	add_submenu_page( 'edit.php?post_type=mx_woche', 'Astralreise-Test', 'Astralreise-Test', 'manage_options', 'mxe-admin', 'mxe_admin_page' );
} );
add_action( 'admin_post_mxe_admin', function () {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Keine Berechtigung.' ); }
	check_admin_referer( 'mxe_admin' ); $was = sanitize_key( $_POST['was'] ?? '' ); global $wpdb;
	if ( 'texte' === $was ) {
		$t = array(); foreach ( range( 1, 7 ) as $i ) { $t[ $i ] = array( sanitize_text_field( wp_unslash( $_POST['titel'][ $i ] ?? '' ) ), wp_kses_post( wp_unslash( $_POST['text'][ $i ] ?? '' ) ) ); }
		update_option( 'mxe_tage', $t, false ); update_option( 'mxe_intro', sanitize_textarea_field( wp_unslash( $_POST['intro'] ?? '' ) ), false );
	} elseif ( 'seite' === $was ) {
		$id = mxe_page_id();
		if ( ! $id || ! get_post( $id ) ) {
			$ex = get_page_by_path( 'astralreise-test' );
			if ( $ex && false === strpos( (string) $ex->post_content, '[mx_einstieg]' ) ) { wp_safe_redirect( admin_url( 'admin.php?page=mxe-admin&fehler=1' ) ); exit; }
			$id = $ex ? $ex->ID : wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Dein erster Astralreise-Test in 7 Tagen', 'post_name' => 'astralreise-test', 'post_content' => '[mx_einstieg]' ) );
		}
		if ( $id && ! is_wp_error( $id ) ) { update_option( 'mxe_page', (int) $id, false ); }
	} elseif ( 'loeschen' === $was ) {
		$wpdb->delete( mxe_t(), array( 'id' => (int) ( $_POST['id'] ?? 0 ) ) );
	} elseif ( 'testmail' === $was ) {
		$a = (object) array( 'email' => get_option( 'admin_email' ), 'vorname' => 'Test', 'token' => 'testtokentesttokentest' );
		mxe_tagesmail( $a, max( 1, min( 7, (int) ( $_POST['tag'] ?? 1 ) ) ) );
	}
	wp_safe_redirect( admin_url( 'edit.php?post_type=mx_woche&page=mxe-admin&ok=1' ) ); exit;
} );
function mxe_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) { return; }
	global $wpdb; $pid = mxe_page_id(); $tage = mxe_tage();
	$cnt = $wpdb->get_results( 'SELECT status, COUNT(*) n FROM ' . mxe_t() . ' GROUP BY status', OBJECT_K );
	$f = function ( $was, $inner ) { return '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxe_admin"><input type="hidden" name="was" value="' . esc_attr( $was ) . '">' . wp_nonce_field( 'mxe_admin', '_wpnonce', true, false ) . $inner . '</form>'; };
	echo '<div class="wrap"><h1>Astralreise-Test in 7 Tagen</h1>';
	if ( isset( $_GET['ok'] ) ) { echo '<div class="notice notice-success"><p>Gespeichert.</p></div>'; }
	if ( isset( $_GET['fehler'] ) ) { echo '<div class="notice notice-error"><p>Es gibt schon eine Seite mit der Adresse /astralreise-test/, die nicht von diesem Modul stammt. Bitte umbenennen oder löschen.</p></div>'; }
	echo '<h2>Seite</h2><p>' . ( $pid && get_post( $pid ) ? 'Die Seite ist angelegt: <a href="' . esc_url( get_permalink( $pid ) ) . '" target="_blank">' . esc_html( get_permalink( $pid ) ) . '</a>' : 'Es gibt noch keine Seite.' ) . '</p>' . $f( 'seite', '<button class="button button-primary">' . ( $pid ? 'Seite prüfen' : 'Seite anlegen' ) . '</button>' );
	echo '<p style="margin-top:14px">Angemeldet und bestätigt: <b>' . (int) ( ( $cnt['aktiv']->n ?? 0 ) + ( $cnt['fertig']->n ?? 0 ) ) . '</b> (davon durch: <b>' . (int) ( $cnt['fertig']->n ?? 0 ) . '</b>) · Warten auf Bestätigung: <b>' . (int) ( $cnt['pending']->n ?? 0 ) . '</b></p>';
	echo '<h2>Texte</h2><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxe_admin"><input type="hidden" name="was" value="texte">'; wp_nonce_field( 'mxe_admin' );
	echo '<p><b>Einleitung auf der Seite</b><br><textarea name="intro" rows="5" class="large-text" style="max-width:800px">' . esc_textarea( mxe_intro() ) . '</textarea></p>';
	foreach ( $tage as $i => $x ) { echo '<div style="background:#fff;border:1px solid #ccd0d4;padding:10px 14px;margin:8px 0;max-width:820px"><p><b>Tag ' . (int) $i . '</b> <input type="text" name="titel[' . (int) $i . ']" value="' . esc_attr( $x[0] ) . '" class="regular-text"></p><textarea name="text[' . (int) $i . ']" rows="9" class="large-text">' . esc_textarea( $x[1] ) . '</textarea></div>'; }
	echo '<p><button class="button button-primary">Texte speichern</button></p></form>';
	echo '<h2>Testmail an dich</h2>' . $f( 'testmail', '<select name="tag">' . implode( '', array_map( function ( $i ) { return '<option value="' . $i . '">Tag ' . $i . '</option>'; }, range( 1, 7 ) ) ) . '</select> <button class="button">An ' . esc_html( get_option( 'admin_email' ) ) . ' senden</button>' );
	$rows = $wpdb->get_results( 'SELECT * FROM ' . mxe_t() . ' ORDER BY id DESC LIMIT 50' );
	if ( $rows ) {
		echo '<h2>Teilnehmer (die letzten 50)</h2><table class="widefat striped" style="max-width:900px"><thead><tr><th>E-Mail</th><th>Status</th><th>Start</th><th>Mails</th><th>Erledigt</th><th></th></tr></thead><tbody>';
		foreach ( $rows as $r ) { echo '<tr><td>' . esc_html( $r->email ) . ( $r->vorname ? ' (' . esc_html( $r->vorname ) . ')' : '' ) . '</td><td>' . esc_html( $r->status ) . '</td><td>' . esc_html( $r->start ?: '' ) . '</td><td>' . (int) $r->mail_tag . '</td><td>' . (int) count( mxe_erledigt( $r ) ) . '/7</td><td>' . $f( 'loeschen', '<input type="hidden" name="id" value="' . (int) $r->id . '"><button class="button button-small">Löschen</button>' ) . '</td></tr>'; }
		echo '</tbody></table>';
	}
	echo '</div>';
}
