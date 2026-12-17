<?php
/**
 * Matrixxer BaseCamp: 52 Wochen mit Impuls, Aufgabe und Frage, Tagebuch (privat oder geteilt), Antworten.
 * Jedes Mitglied startet mit Woche 1 an seinem eigenen Tag. Die naechste Woche oeffnet sich fruehestens nach 3, spaetestens nach 7 Tagen.
 * Schlank gehalten: eigene kleine Tabellen, nur auf der BaseCamp-Seite aktiv, keine zusaetzlichen Skripte.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

define( 'MXCO_DB_VERSION', '1' );

function mxco_t( $name ) { global $wpdb; return $wpdb->prefix . 'mxco_' . $name; }
function mxco_page_id() { return (int) get_option( 'mxco_page' ); }
function mxco_url( $args = array() ) {
	$id = mxco_page_id();
	$u  = $id && get_post_status( $id ) ? get_permalink( $id ) : home_url( '/community/' );
	return $args ? add_query_arg( $args, $u ) : $u;
}
function mxco_is_page() { $id = mxco_page_id(); return $id && is_singular( 'page' ) && (int) get_queried_object_id() === $id; }

// ===========================================================================
// 1) Datenbank
// ===========================================================================
add_action( 'init', function () {
	if ( get_option( 'mxco_db_version' ) === MXCO_DB_VERSION ) { return; }
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$charset = $wpdb->get_charset_collate();
	dbDelta( "CREATE TABLE " . mxco_t( 'eintrag' ) . " (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		user_id bigint(20) unsigned NOT NULL,
		woche smallint(5) unsigned NOT NULL,
		tag date NOT NULL,
		text mediumtext NOT NULL,
		geteilt tinyint(1) NOT NULL DEFAULT 0,
		datum datetime NOT NULL,
		PRIMARY KEY  (id),
		UNIQUE KEY user_woche_tag (user_id,woche,tag),
		KEY woche_geteilt (woche,geteilt,datum),
		KEY user_tag (user_id,tag)
	) $charset;" );
	dbDelta( "CREATE TABLE " . mxco_t( 'antwort' ) . " (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		eintrag_id bigint(20) unsigned NOT NULL,
		user_id bigint(20) unsigned NOT NULL,
		text text NOT NULL,
		datum datetime NOT NULL,
		PRIMARY KEY  (id),
		KEY eintrag (eintrag_id)
	) $charset;" );
	update_option( 'mxco_db_version', MXCO_DB_VERSION, false );
}, 6 );

// ===========================================================================
// 2) Wochen als Inhaltstyp (im Admin bearbeitbar, nicht oeffentlich)
// ===========================================================================
add_action( 'init', function () {
	register_post_type( 'mx_woche', array(
		'labels' => array( 'name' => 'Wochen', 'singular_name' => 'Woche', 'menu_name' => 'BaseCamp', 'add_new' => 'Neue Woche', 'add_new_item' => 'Neue Woche anlegen', 'edit_item' => 'Woche bearbeiten', 'all_items' => 'Alle Wochen' ),
		'public' => false, 'show_ui' => true, 'show_in_menu' => true, 'menu_icon' => 'dashicons-groups', 'menu_position' => 27,
		'supports' => array( 'title' ), 'capability_type' => 'post', 'map_meta_cap' => true, 'has_archive' => false,
	) );
}, 5 );

add_action( 'add_meta_boxes_mx_woche', function () {
	add_meta_box( 'mxco_woche', 'Inhalt der Woche', 'mxco_box_woche', 'mx_woche', 'normal', 'high' );
} );
function mxco_box_woche( $post ) {
	wp_nonce_field( 'mxco_woche_save', 'mxco_woche_nonce' );
	$g = function ( $k ) use ( $post ) { return (string) get_post_meta( $post->ID, '_mxco_' . $k, true ); };
	echo '<p><label><b>Nummer der Woche (1 bis 52)</b><br><input type="number" name="mxco_nr" min="1" max="99" value="' . esc_attr( $g( 'nr' ) ) . '" style="width:90px"></label></p>';
	echo '<p><label><b>Pfad (Nummer)</b><br><input type="number" name="mxco_pfad_nr" min="1" max="99" value="' . esc_attr( $g( 'pfad_nr' ) ) . '" style="width:90px"></label> &nbsp; <label><b>Pfad (Name)</b><br><input type="text" name="mxco_pfad" value="' . esc_attr( $g( 'pfad' ) ) . '" style="width:420px;max-width:100%"></label></p>';
	foreach ( array( 'impuls' => 'Impuls (ausführlicher Absatz)', 'aufgabe' => 'Aufgabe (1 bis 2 Sätze, Links erlaubt)', 'frage' => 'Frage zum Austausch' ) as $k => $l ) {
		echo '<p><label><b>' . esc_html( $l ) . '</b><br><textarea name="mxco_' . esc_attr( $k ) . '" rows="' . ( 'impuls' === $k ? 8 : 3 ) . '" style="width:100%">' . esc_textarea( $g( $k ) ) . '</textarea></label></p>';
	}
}
add_action( 'save_post_mx_woche', function ( $id ) {
	if ( ! isset( $_POST['mxco_woche_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['mxco_woche_nonce'] ) ), 'mxco_woche_save' ) ) { return; }
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) { return; }
	if ( ! current_user_can( 'edit_post', $id ) ) { return; }
	update_post_meta( $id, '_mxco_nr', (int) ( $_POST['mxco_nr'] ?? 0 ) );
	update_post_meta( $id, '_mxco_pfad_nr', (int) ( $_POST['mxco_pfad_nr'] ?? 0 ) );
	update_post_meta( $id, '_mxco_pfad', sanitize_text_field( wp_unslash( $_POST['mxco_pfad'] ?? '' ) ) );
	foreach ( array( 'impuls', 'aufgabe', 'frage' ) as $k ) { update_post_meta( $id, '_mxco_' . $k, wp_kses_post( wp_unslash( $_POST[ 'mxco_' . $k ] ?? '' ) ) ); }
} );
add_filter( 'manage_mx_woche_posts_columns', function ( $c ) { return array( 'cb' => $c['cb'], 'title' => 'Titel', 'mxco_nr' => 'Woche', 'mxco_pfad' => 'Pfad' ); } );
add_action( 'manage_mx_woche_posts_custom_column', function ( $col, $id ) {
	if ( 'mxco_nr' === $col ) { echo (int) get_post_meta( $id, '_mxco_nr', true ); }
	if ( 'mxco_pfad' === $col ) { echo esc_html( get_post_meta( $id, '_mxco_pfad_nr', true ) . ' · ' . get_post_meta( $id, '_mxco_pfad', true ) ); }
}, 10, 2 );
add_action( 'pre_get_posts', function ( $q ) {
	if ( is_admin() && $q->is_main_query() && 'mx_woche' === $q->get( 'post_type' ) && ! $q->get( 'orderby' ) ) {
		$q->set( 'meta_key', '_mxco_nr' ); $q->set( 'orderby', 'meta_value_num' ); $q->set( 'order', 'ASC' );
	}
} );

function mxco_weeks() {
	static $w = null;
	if ( null !== $w ) { return $w; }
	$w = array();
	$posts = get_posts( array( 'post_type' => 'mx_woche', 'post_status' => 'publish', 'numberposts' => -1, 'suppress_filters' => true ) );
	foreach ( $posts as $p ) {
		$n = (int) get_post_meta( $p->ID, '_mxco_nr', true );
		if ( $n < 1 ) { continue; }
		$w[ $n ] = array(
			'id' => $p->ID, 'titel' => $p->post_title, 'pfad' => (string) get_post_meta( $p->ID, '_mxco_pfad', true ), 'pfad_nr' => (int) get_post_meta( $p->ID, '_mxco_pfad_nr', true ),
			'impuls' => (string) get_post_meta( $p->ID, '_mxco_impuls', true ), 'aufgabe' => (string) get_post_meta( $p->ID, '_mxco_aufgabe', true ), 'frage' => (string) get_post_meta( $p->ID, '_mxco_frage', true ),
		);
	}
	ksort( $w );
	return $w;
}

// ===========================================================================
// 3) Stand je Mitglied: Zeitpunkte, an denen die Wochen freigeschaltet wurden
// ===========================================================================
function mxco_min_sek() { return (int) apply_filters( 'mxco_min_tage', 3 ) * DAY_IN_SECONDS; }
function mxco_max_sek() { return (int) apply_filters( 'mxco_max_tage', 7 ) * DAY_IN_SECONDS; }
function mxco_stand( $uid ) {
	// Nur lesen: Beim Ansehen der Seite wird nichts mehr veraendert. Die Woche wechselt nur, wenn die Person es selbst bestaetigt.
	$s = get_user_meta( $uid, 'mxco_stand', true );
	if ( ! is_array( $s ) || ! $s ) { return array(); }
	return array_values( array_map( 'intval', $s ) );
}
// Ab wann wird der Wechsel in die naechste Woche vorgeschlagen? (nach der Frist, oder nach "Ich bleibe in dieser Woche" erst wieder nach der Frist)
function mxco_vorschlag_ab( $s, $uid = 0 ) {
	if ( ! $s || count( $s ) >= count( mxco_weeks() ) ) { return 0; }
	$ab = (int) $s[ count( $s ) - 1 ] + mxco_max_sek();
	$b = $uid ? (int) get_user_meta( $uid, 'mxco_bleib', true ) : 0;
	return max( $ab, $b );
}
function mxco_vorschlag( $s, $uid = 0 ) { $ab = mxco_vorschlag_ab( $s, $uid ); return $ab > 0 && time() >= $ab; }
// Wie viele Personen stehen gerade in welcher Woche? Zaehlt die Wochen, die die Personen wirklich erreicht haben, 10 Minuten zwischengespeichert
function mxco_wochen_zaehler() {
	$c = get_transient( 'mxco_wz' ); if ( is_array( $c ) ) { return $c; }
	global $wpdb; $max = count( mxco_weeks() ); $gap = max( 1, mxco_max_sek() ); $z = array(); $jetzt = time();
	foreach ( (array) $wpdb->get_col( "SELECT meta_value FROM {$wpdb->usermeta} WHERE meta_key='mxco_stand'" ) as $v ) {
		$a = maybe_unserialize( $v ); if ( ! is_array( $a ) || ! $a ) { continue; } $a = array_values( array_map( 'intval', $a ) ); $n = count( $a );
		if ( $n < $max && $jetzt >= $a[ $n - 1 ] + $gap ) { $n = min( $max, $n + (int) floor( ( $jetzt - $a[ $n - 1 ] ) / $gap ) ); }
		$z[ $n ] = ( $z[ $n ] ?? 0 ) + 1;
	}
	set_transient( 'mxco_wz', $z, 10 * MINUTE_IN_SECONDS ); return $z;
}
function mxco_kann_weiter( $s, $uid = 0 ) { return mxco_vorschlag( $s, $uid ); }
function mxco_datum( $ts ) { return date_i18n( 'j. F', $ts ); }
// Anzeigename, den das Mitglied selbst unter Einstellungen → Konto gewählt hat (leer = nicht gesetzt)
function mxco_anzeige( $uid ) { $n = trim( (string) get_user_meta( (int) $uid, 'mx_anzeigename', true ) ); return '' !== $n && false === strpos( $n, '@' ) ? mb_substr( $n, 0, 30 ) : ''; }
function mxco_name( $uid ) {
	$u = get_userdata( $uid );
	if ( ! $u ) { return 'Mitglied'; }
	$an = mxco_anzeige( $uid ); if ( '' !== $an ) { return $an; }
	$n = trim( (string) $u->first_name );
	if ( '' === $n ) { $parts = preg_split( '/\s+/', trim( (string) $u->display_name ) ); $n = $parts ? (string) $parts[0] : ''; }
	return '' !== $n && false === strpos( $n, '@' ) ? $n : 'Mitglied';
}
function mxco_streak( $uid ) {
	global $wpdb;
	$days = $wpdb->get_col( $wpdb->prepare( 'SELECT DISTINCT tag FROM ' . mxco_t( 'eintrag' ) . ' WHERE user_id=%d ORDER BY tag DESC LIMIT 400', $uid ) );
	if ( ! $days ) { return 0; }
	$today = current_time( 'Y-m-d' ); $yest = gmdate( 'Y-m-d', strtotime( $today . ' -1 day' ) );
	if ( $days[0] !== $today && $days[0] !== $yest ) { return 0; }
	$n = 0; $cur = $days[0];
	foreach ( $days as $d ) { if ( $d === $cur ) { $n++; $cur = gmdate( 'Y-m-d', strtotime( $cur . ' -1 day' ) ); } else { break; } }
	return $n;
}

// ===========================================================================
// 4) Aktionen (Start, weiter, Eintrag, Antwort)
// ===========================================================================
function mxco_zurueck( $url ) { if ( ! empty( $GLOBALS['mxfrag'] ) ) { return ''; } return '<p class="mxco-zurueck" style="margin:0 0 14px"><a href="' . esc_url( $url ) . '" style="display:inline-flex;align-items:center;gap:6px;min-height:46px;padding:0 18px;border-radius:14px;border:1.5px solid rgba(128,128,128,.55);font-weight:700;font-size:15px;text-decoration:none;color:inherit;box-sizing:border-box">&larr; Zurück</a></p>'; }
function mxco_back( $args = array(), $anchor = '' ) { wp_safe_redirect( mxco_url( $args ) . $anchor ); exit; }
function mxco_limit( $uid, $max = 40 ) {
	$k = 'mxco_rl_' . $uid; $n = (int) get_transient( $k );
	if ( $n >= $max ) { return false; }
	set_transient( $k, $n + 1, HOUR_IN_SECONDS );
	return true;
}
function mxco_need_login() { if ( ! is_user_logged_in() ) { mxco_back(); } }

add_action( 'admin_post_mxco_start', function () {
	mxco_need_login(); check_admin_referer( 'mxco_start' );
	$uid = get_current_user_id();
	if ( ! mxco_stand( $uid ) && mxco_weeks() ) { update_user_meta( $uid, 'mxco_stand', array( time() ) ); }
	if ( ! empty( $_POST['mxcx_mail'] ) ) { update_user_meta( $uid, 'mxcx_mail', '1' ); }
	mxco_back( array( 'z' => time() ) );
} );
add_action( 'admin_post_mxco_weiter', function () {
	mxco_need_login(); check_admin_referer( 'mxco_weiter' );
	$uid = get_current_user_id(); $s = mxco_stand( $uid );
	// Nur auf ausdruecklichen Wunsch und erst, wenn der Vorschlag faellig ist: die naechste Woche beginnt jetzt
	if ( $s && mxco_vorschlag( $s, $uid ) ) {
		$s[] = time(); update_user_meta( $uid, 'mxco_stand', $s ); delete_user_meta( $uid, 'mxco_bleib' ); delete_transient( 'mxco_wz' );
		do_action( 'mxco_woche_weiter', $uid, count( $s ) );
		mxco_back( array( 'z' => time(), 'meld' => 'weiter' ) );
	}
	mxco_back( array( 'z' => time() ) );
} );
add_action( 'admin_post_mxco_bleib', function () {
	mxco_need_login(); check_admin_referer( 'mxco_bleib' );
	$uid = get_current_user_id(); $s = mxco_stand( $uid );
	if ( $s ) { update_user_meta( $uid, 'mxco_bleib', time() + mxco_max_sek() ); }
	mxco_back( array( 'z' => time(), 'meld' => 'bleib' ) );
} );
add_action( 'admin_post_mxco_save', function () {
	mxco_need_login(); check_admin_referer( 'mxco_save' );
	global $wpdb;
	$uid = get_current_user_id(); $s = mxco_stand( $uid ); $w = (int) ( $_POST['woche'] ?? 0 );
	if ( ! $s || $w < 1 || $w > count( $s ) ) { mxco_back(); }
	$text = trim( sanitize_textarea_field( wp_unslash( $_POST['text'] ?? '' ) ) );
	if ( function_exists( 'mb_substr' ) ) { $text = mb_substr( $text, 0, 5000 ); } else { $text = substr( $text, 0, 5000 ); }
	$mxco_tb = isset( $_POST['ansicht'] ) && 'tagebuch' === $_POST['ansicht'] ? array( 'ansicht' => 'tagebuch' ) : array( 'woche' => $w );
	if ( '' === $text ) { mxco_back( $mxco_tb + array( 'meld' => 'leer' ), '#tagebuch' ); }
	if ( ! mxco_limit( $uid ) ) { mxco_back( $mxco_tb + array( 'meld' => 'zuviel' ), '#tagebuch' ); }
	$geteilt = empty( $_POST['geteilt'] ) ? 0 : 1; $tag = mxco_heute( $uid ); $t = mxco_t( 'eintrag' );
	$id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $t WHERE user_id=%d AND woche=%d AND tag=%s", $uid, $w, $tag ) );
	if ( $id ) { $wpdb->update( $t, array( 'text' => $text, 'geteilt' => $geteilt ), array( 'id' => $id ), array( '%s', '%d' ), array( '%d' ) ); }
	else { $wpdb->insert( $t, array( 'user_id' => $uid, 'woche' => $w, 'tag' => $tag, 'text' => $text, 'geteilt' => $geteilt, 'datum' => current_time( 'mysql' ) ), array( '%d', '%d', '%s', '%s', '%d', '%s' ) ); }
	do_action( 'mxco_gespeichert', $uid );
	if ( isset( $_POST['ansicht'] ) && 'tagebuch' === $_POST['ansicht'] ) { mxco_back( array( 'ansicht' => 'tagebuch', 'meld' => $geteilt ? 'geteilt' : 'privat', 'z' => time() ), '#tagebuch2' ); }
	mxco_back( array( 'woche' => $w, 'meld' => $geteilt ? 'geteilt' : 'privat', 'z' => time() ), '#tagebuch' );
} );
add_action( 'admin_post_mxco_act', function () {
	mxco_need_login(); check_admin_referer( 'mxco_act' );
	global $wpdb;
	$uid = get_current_user_id(); $do = sanitize_key( $_POST['do'] ?? '' ); $id = (int) ( $_POST['id'] ?? 0 ); $w = (int) ( $_POST['woche'] ?? 0 );
	$ansicht = isset( $_POST['ansicht'] ) && 'tagebuch' === $_POST['ansicht'] ? array( 'ansicht' => 'tagebuch' ) : ( isset( $_POST['zurueck'] ) && 'feed' === $_POST['zurueck'] ? array( 'ansicht' => 'austausch', 'thema' => 'woche52' ) : ( isset( $_POST['zurueck'] ) && 'lesen' === $_POST['zurueck'] ? array( 'ansicht' => 'lesen', 'lw' => $w ) : array( 'woche' => $w ) ) );
	$te = mxco_t( 'eintrag' ); $ta = mxco_t( 'antwort' );
	$e = $id && in_array( $do, array( 'del', 'toggle', 'reply' ), true ) ? $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $te WHERE id=%d", $id ) ) : null;
	if ( 'del' === $do && $e && (int) $e->user_id === $uid ) {
		$wpdb->delete( $ta, array( 'eintrag_id' => $id ) ); $wpdb->delete( $te, array( 'id' => $id ) );
	} elseif ( 'toggle' === $do && $e && (int) $e->user_id === $uid ) {
		$wpdb->update( $te, array( 'geteilt' => $e->geteilt ? 0 : 1 ), array( 'id' => $id ) );
	} elseif ( 'reply' === $do && $e && $e->geteilt ) {
		$text = trim( sanitize_textarea_field( wp_unslash( $_POST['text'] ?? '' ) ) ); $text = function_exists( 'mb_substr' ) ? mb_substr( $text, 0, 1500 ) : substr( $text, 0, 1500 );
		if ( '' !== $text && mxco_limit( $uid ) ) {
			$wpdb->insert( $ta, array( 'eintrag_id' => $id, 'user_id' => $uid, 'text' => $text, 'datum' => current_time( 'mysql' ) ), array( '%d', '%d', '%s', '%s' ) );
			mxco_antwort_mail( (int) $e->user_id, $uid, 'w' . $id, $text, mxco_url( array( 'woche' => (int) $e->woche ) ) . '#e' . $id );
		}
		$ansicht = array( 'woche' => (int) $e->woche );
		if ( isset( $_POST['zurueck'] ) && 'lesen' === $_POST['zurueck'] ) { $ansicht = array( 'ansicht' => 'lesen', 'lw' => (int) $e->woche ); }
		if ( isset( $_POST['zurueck'] ) && 'feed' === $_POST['zurueck'] ) { $ansicht = array( 'ansicht' => 'austausch', 'thema' => 'woche52' ); }
		mxco_back( $ansicht + array( 'z' => time() ), '#e' . $id );
	} elseif ( 'replydel' === $do ) {
		$a = $wpdb->get_row( $wpdb->prepare( "SELECT a.*, e.user_id AS eu FROM $ta a JOIN $te e ON e.id=a.eintrag_id WHERE a.id=%d", $id ) );
		if ( $a && ( (int) $a->user_id === $uid || (int) $a->eu === $uid || current_user_can( 'manage_options' ) ) ) { $wpdb->delete( $ta, array( 'id' => $id ) ); }
	}
	mxco_back( $ansicht + array( 'z' => time() ) );
} );

// ===========================================================================
// 5) Anzeige
// ===========================================================================
// Speichern ohne Neuladen: schickt das Formular im Hintergrund ab und tauscht nur die Journal-Kacheln aus. Klappt etwas nicht, wird ganz normal gespeichert.
function mxco_ajax_js() {
	return '<script>(function(){if(window.mxcoAj)return;window.mxcoAj=1;document.addEventListener("submit",function(ev){var f=ev.target;if(!f||!f.classList||!f.classList.contains("mxco-ajax")||!window.fetch||!window.DOMParser)return;ev.preventDefault();var b=f.querySelector("button"),old=b?b.textContent:"";if(b){b.disabled=true;b.textContent="Speichert …"}'
		. 'fetch(f.getAttribute("action"),{method:"POST",body:new FormData(f),credentials:"same-origin"}).then(function(r){return r.text()}).then(function(x){var d=new DOMParser().parseFromString(x,"text/html"),ok=false;["tagebuch","tagebuch2"].forEach(function(i){var n=d.getElementById(i),o=document.getElementById(i);if(n&&o){o.outerHTML=n.outerHTML;ok=true}});if(!ok)throw 0;var m=document.querySelector(".mxk-msg,.mxk-fehler");if(m&&m.scrollIntoView)m.scrollIntoView({block:"nearest",behavior:"smooth"})}).catch(function(){f.classList.remove("mxco-ajax");if(b){b.disabled=false;b.textContent=old}f.submit()})},true)})();</script>';
}
function mxco_meldung( $m ) {
	$t = array( 'geteilt' => 'Gespeichert und mit dem BaseCamp geteilt.', 'privat' => 'Gespeichert, nur du siehst diesen Eintrag.', 'weiter' => 'Du bist jetzt in der nächsten Woche. Viel Freude damit!', 'bleib' => 'Alles klar, du bleibst in dieser Woche. Ich frage in ein paar Tagen wieder.', 'leer' => 'Bitte schreibe zuerst etwas auf.', 'zuviel' => 'Das waren gerade sehr viele Einträge. Bitte versuche es später noch einmal.' );
	if ( ! isset( $t[ $m ] ) ) { return ''; }
	return '<p class="' . ( in_array( $m, array( 'leer', 'zuviel' ), true ) ? 'mxk-fehler' : 'mxk-msg' ) . '">' . esc_html( $t[ $m ] ) . '</p>';
}
// Vorschlag fuer den Wechsel in die naechste Woche: erst nach der Frist, nur als Angebot, nie automatisch
function mxco_vorschlag_html( $uid, $s, $max ) {
	$cur = count( $s ); if ( $cur >= $max ) { return ''; }
	$ab = mxco_vorschlag_ab( $s, $uid ); $meld = isset( $_GET['meld'] ) ? sanitize_key( wp_unslash( $_GET['meld'] ) ) : '';
	$m = in_array( $meld, array( 'weiter', 'bleib' ), true ) ? mxco_meldung( $meld ) : '';
	if ( time() < $ab ) { return $m; }
	$weeks = mxco_weeks(); $nx = $weeks[ $cur + 1 ]['titel'] ?? '';
	return $m . '<div class="mxk-card mxco-vs" style="margin:0 0 12px;padding:12px 16px"><p style="margin:0 0 8px"><b>Bereit für Woche ' . ( $cur + 1 ) . '?</b>' . ( $nx ? ' <span class="mxk-small">' . esc_html( $nx ) . '</span>' : '' ) . '</p><p class="mxk-small" style="margin:0 0 10px">Du entscheidest. Wenn du Woche ' . (int) $cur . ' noch nicht fertig hast, bleibe einfach hier.</p><div style="display:flex;gap:8px;flex-wrap:wrap">'
		. mxco_form( 'mxco_weiter', array(), 'Weiter zu Woche ' . ( $cur + 1 ), 'mxk-btn' ) . mxco_form( 'mxco_bleib', array(), 'Ich bleibe in dieser Woche', 'mxk-btn mxk-btn2' ) . mxco_neustart_form() . '</div></div>';
}
// seit 1.899.15: Programm neu beginnen (Woche 1 von vorn); deine Journal-Einträge bleiben erhalten
function mxco_neustart_form() {
	return '<form class="mxco-mini" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" onsubmit="return confirm(\'Das 52-Wochen-Programm neu beginnen? Du startest wieder in Woche 1. Deine bisherigen Journal-Einträge bleiben erhalten.\')"><input type="hidden" name="action" value="mxco_neustart">' . wp_nonce_field( 'mxco_neustart', '_wpnonce', true, false ) . '<button class="mxk-btn mxk-btn2">Programm neu beginnen</button></form>';
}
add_action( 'admin_post_mxco_neustart', function () {
	mxco_need_login(); check_admin_referer( 'mxco_neustart' );
	$uid = get_current_user_id();
	if ( mxco_stand( $uid ) && mxco_weeks() ) { update_user_meta( $uid, 'mxco_stand', array( time() ) ); delete_user_meta( $uid, 'mxco_bleib' ); delete_transient( 'mxco_wz' ); }
	mxco_back( array( 'z' => time() ) );
} );
function mxco_form( $action, $fields, $btn, $cls = 'mxk-btn mxk-btn2', $extra = '' ) {
	$h = '<form class="mxco-mini" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="' . esc_attr( $action ) . '">' . wp_nonce_field( 'mxco_' . ( 'mxco_act' === $action ? 'act' : substr( $action, 5 ) ), '_wpnonce', true, false );
	foreach ( $fields as $k => $v ) { $h .= '<input type="hidden" name="' . esc_attr( $k ) . '" value="' . esc_attr( $v ) . '">'; }
	return $h . $extra . '<button class="' . esc_attr( $cls ) . '">' . esc_html( $btn ) . '</button></form>';
}

function mxco_pfad_blurb( $nr ) {
	$b = array(
		1 => 'Wach werden für den Moment: Autopilot, Atem, Körper und Gedanken beobachten.',
		2 => 'Reality Checks, Traumtagebuch und der Weg zum luziden Träumen.',
		3 => 'Das Ego verstehen, den inneren Kritiker, Muster und Glaubenssätze erkennen und verändern.',
		4 => 'Aufschieben, Stress, Grenzen und Mut: Blockaden im Alltag Schritt für Schritt lösen.',
		5 => 'Ängste, Schatten und Selbstmitgefühl: ehrlich hinschauen und sich sicher fühlen.',
		6 => 'Tiefe Entspannung, Vibrationen, die Angst vor dem Loslassen und Geduld auf dem Weg.',
		7 => 'Innere Wahrnehmung, Schlaf, Visualisierung, Klang und Stille rund ums dritte Auge.',
		8 => 'Prägungen und Gewohnheiten erkennen, die eigene Wahrheit finden und den eigenen Weg gehen.',
		9 => 'Energie wahrnehmen, die Essenz Change Now und der kostenlose FLUX Light Reset.',
	);
	return (string) apply_filters( 'mxco_pfad_blurb', isset( $b[ $nr ] ) ? $b[ $nr ] : '', $nr );
}
function mxco_pfade( $weeks ) {
	$p = array();
	foreach ( $weeks as $n => $x ) {
		$k = $x['pfad_nr'];
		if ( ! isset( $p[ $k ] ) ) { $p[ $k ] = array( 'nr' => $k, 'name' => $x['pfad'], 'von' => $n, 'bis' => $n, 'wochen' => array() ); }
		$p[ $k ]['bis'] = $n; $p[ $k ]['wochen'][] = $n;
	}
	ksort( $p );
	return $p;
}
function mxco_warum_html() {
	return '<div class="mxco-warum"><h3>Warum dieser Weg? Auch wenn dich nicht alles gleich stark interessiert</h3><p>Dieser Jahresweg ist so aufgebaut, dass du die bestmögliche Grundlage für Fortschritt und echte Ergebnisse bekommst. Ein Thema baut auf dem anderen auf. Wir wissen, dass sich manche von euch vor allem für einen Bereich interessieren, zum Beispiel nur für Astralreisen. Gerade dafür ist die Vorbereitung wichtig: Wer im Alltag wach ist, seine Träume erinnert und innere Blockaden löst, erlebt Astralreisen leichter, klarer und tiefer.</p><p>Wenn dir ein Thema mal weniger liegt, mach trotzdem mit. Nimm dir mit, was dich weiterbringt, und geh in deinem Tempo weiter. Alle Wochen kannst du jederzeit nachlesen.</p></div>';
}

function mxco_info_html( $weeks, $mit_warum = true, $aus = false, $rahmen = false, $nur_css = false ) {
	static $css = false; $h = '';
	if ( ! $css ) {
		$css = true;
		$h .= '<style>.mxco-kg{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:14px;margin:16px 0 22px}.mxco-kt{padding:18px 18px 16px;border-radius:18px;background:#fff;border:1px solid #d9cffa;box-shadow:0 3px 14px rgba(60,40,140,.08);color:#14112b}.mxco-kt *{color:#14112b}'
			. '.mxco-kt .ki{display:block;font-size:30px;line-height:1;margin:0 0 10px}.mxco-kt b{display:block;font-size:17px;line-height:1.3;margin:0 0 4px}.mxco-kt p,.mxco-kt span.t{margin:0;font-size:15px;line-height:1.45;opacity:.9}.mxco-kt .nr{display:inline-flex;align-items:center;justify-content:center;width:34px;height:34px;border-radius:50%;background:#5b34d1;color:#fff!important;font-weight:800;margin:0 0 10px}'
			. '.mxco-kt .wo{display:inline-block;margin:0 0 6px;padding:2px 10px;border-radius:999px;background:#efe9ff;font-size:12.5px;font-weight:700}.mxco-info h2.mxco-h{margin:30px 0 4px}.mxco-info h3.mxco-h3{margin:26px 0 4px}'
			. '.mxco-aus{margin:20px 0;border-radius:18px;border:2px solid rgba(124,77,255,.55);background:rgba(124,77,255,.10)}.mxco-aus>summary{cursor:pointer;list-style:none;display:flex;justify-content:space-between;align-items:center;gap:10px;padding:18px 22px;font-weight:700;font-size:20px}.mxco-aus>summary::-webkit-details-marker{display:none}.mxco-aus>summary::after{content:"\25BE";transition:transform .2s}.mxco-aus[open]>summary::after{transform:rotate(180deg)}.mxco-aus>.mxco-aus-in{padding:0 20px 8px}'
			. '@media(max-width:560px){.mxco-kg{grid-template-columns:1fr 1fr;gap:10px}.mxco-kt{padding:14px 12px}.mxco-kt p,.mxco-kt span.t{font-size:14px}.mxco-aus>summary{font-size:18px;padding:14px 16px}}</style>';
	}
	if ( $nur_css ) { return $h; }
	if ( $rahmen ) {
		$h .= '<style>.mxco-jp{margin:40px 0;border-radius:30px;border:3px solid #7c4dff;background:linear-gradient(180deg,#f6f2ff,#fff 160px);box-shadow:0 14px 44px rgba(91,52,209,.20);overflow:hidden}'
			. '.mxco-jp-kopf{padding:30px 34px;background:linear-gradient(135deg,#3a1c9c,#6a3fe0 60%,#8a5cf0);color:#fff}.mxco-jp-kopf h2{margin:0 0 6px!important;color:#fff!important;font-size:clamp(26px,3.6vw,36px)!important}.mxco-jp-kopf p{margin:0;color:#e8e0ff!important;font-size:17px}'
			. '.mxco-jp-in{padding:10px 34px 30px}.mxco-jp-in>.mxco-info>h2.mxco-h{display:none}.mxco-jp-ende{padding:18px 34px;background:linear-gradient(135deg,#f3d27a,#e0a93a);color:#2a1c00;font-weight:700;font-size:17px;text-align:center}'
			. '@media(max-width:560px){.mxco-jp{border-radius:22px;margin:28px 0}.mxco-jp-kopf{padding:22px 18px}.mxco-jp-in{padding:6px 16px 22px}.mxco-jp-ende{padding:14px 16px;font-size:15.5px}}</style>'
			. '<section class="mxco-jp" aria-label="Dein Jahresprogramm"><div class="mxco-jp-kopf"><h2>&#128197; Dein Jahresprogramm</h2><p>52 Wochen, Schritt für Schritt, in deinem Tempo. Hier beginnt dein Weg.</p></div><div class="mxco-jp-in">';
	}
	$h .= '<div class="mxco-info"><h2 class="mxco-h">Dein Jahresprogramm</h2>';
	$h .= '<p>Jede Woche bekommst du einen <b>Impuls</b>, eine kleine <b>Aufgabe</b> und eine <b>Frage</b>. Du schreibst auf, was du erlebst, entweder nur für dich in deinem Journal oder zum Austausch mit anderen. Du gehst in deinem eigenen Tempo und fängst mit Woche 1 an, wann immer du dazukommst. Es ist kostenlos.</p>';
	$h .= '<div class="mxco-kg"><div class="mxco-kt"><span class="ki">&#128161;</span><b>Impuls</b><p>Ein Gedanke, der dich durch die Woche trägt.</p></div><div class="mxco-kt"><span class="ki">&#9997;&#65039;</span><b>Aufgabe</b><p>Eine kleine Übung für deinen Alltag.</p></div><div class="mxco-kt"><span class="ki">&#10067;</span><b>Frage</b><p>Zum Nachdenken und Aufschreiben.</p></div></div>';
	$h .= ( $mit_warum ? mxco_warum_html() : '' );
	$grid = '<div class="mxco-kg">';
	foreach ( mxco_pfade( $weeks ) as $p ) {
		$grid .= '<div class="mxco-kt"><span class="nr">' . (int) $p['nr'] . '</span><br><span class="wo">Woche ' . (int) $p['von'] . ' bis ' . (int) $p['bis'] . '</span><b>' . esc_html( $p['name'] ) . '</b><span class="t">' . esc_html( mxco_pfad_blurb( $p['nr'] ) ) . '</span></div>';
	}
	$grid .= '</div>';
	if ( $aus ) { $h .= '<details class="mxco-aus"><summary><span>Diese Themen erwarten dich<small style="display:block;margin-top:3px;font-size:14.5px;font-weight:400;opacity:.85">Anklicken, um die Themen zu sehen</small></span></summary><div class="mxco-aus-in">' . $grid . '</div></details>'; }
	else { $h .= '<h3 class="mxco-h3">Diese Themen erwarten dich</h3>' . $grid; }
	$h .= '<h3 class="mxco-h3">So funktioniert es</h3><div class="mxco-kg"><div class="mxco-kt"><span class="ki">&#128275;</span><b>Jede Woche neu</b><p>Nach ' . (int) ( mxco_max_sek() / DAY_IN_SECONDS ) . ' Tagen schlägt die App dir die nächste Woche vor. Du entscheidest, ob du weitergehst oder noch in der Woche bleibst.</p></div><div class="mxco-kt"><span class="ki">&#128274;</span><b>Dein Journal ist privat</b><p>Es bleibt privat, wenn du es nicht ausdrücklich teilst.</p></div><div class="mxco-kt"><span class="ki">&#128172;</span><b>Austausch</b><p>Du kannst geteilte Beiträge aller Wochen lesen und in den Wochen antworten, in denen du schon bist.</p></div></div></div>';
	if ( $rahmen ) { $h .= '</div><div class="mxco-jp-ende">&#127881; Das ist dein Jahresprogramm. Und jetzt du: Melde dich unten kostenlos an und starte mit Woche 1.</div></section>'; }
	return $h;
}

// Ganz oben auf Woche & Journal: bisherige Wochen (nochmal machen oder weiterschreiben), aktuelle Woche, kommende Wochen gesperrt
function mxco_wochen_block( $weeks, $cur, $w ) {
	$css = '<style>.mxco-wb{display:block;width:auto;box-sizing:border-box;margin:10px 0 0 auto;cursor:pointer;border-radius:999px;border:1.5px solid rgba(124,77,255,.55);background:rgba(124,77,255,.12);padding:8px 16px;font:inherit;font-weight:800;font-size:14.5px;color:#2a1670;line-height:1.3}.mxco-wb::after{content:" \25BE"}'
		. '.mxco-wbo{position:fixed;inset:0;z-index:2147482000;background:rgba(10,7,30,.72);display:none;align-items:center;justify-content:center;padding:16px}.mxco-wbo.on{display:flex}.mxco-wbc{position:relative;width:100%;max-width:760px;max-height:92vh;overflow:auto;background:#f6f4ff;border-radius:22px;padding:46px 16px 16px;line-height:1.5;color:#14112b}.mxco-wbx{position:absolute;top:8px;right:8px;width:36px;height:36px;border-radius:50%;border:1px solid #cdbfff;background:#fff;color:#2a1670;font-size:16px;cursor:pointer}'
		. '.mxco-wbc .wb-in>p{margin:0 0 8px;font-size:14.5px}.mxco-wbc h4{margin:12px 0 6px!important;font-size:14px!important;opacity:.85}.mxco-wbc h3{margin:0 0 8px!important;font-size:20px!important;font-weight:800}'
		. '.mxco-wbc .wk{display:flex;align-items:center;gap:10px;margin:0 0 6px;padding:10px 12px;border-radius:12px;border:1.5px solid #cfc3f5;background:#fff;color:#14112b!important;text-decoration:none!important;font-size:15px;line-height:1.3}.mxco-wbc .wk b{flex:none}.mxco-wbc .wk em{flex:1;font-style:normal;min-width:0}.mxco-wbc .wk i{flex:none;font-style:normal;font-size:12.5px;font-weight:800;padding:2px 10px;border-radius:999px}'
		. '.mxco-wbc .wk.ok{border-color:#9fd8a9;background:#f0faf2}.mxco-wbc .wk.ok i{background:#d8f0dc;color:#17652f}.mxco-wbc .wk.an{border-color:#5b34d1;background:#5b34d1;color:#fff!important}.mxco-wbc .wk.an *{color:#fff!important}.mxco-wbc .wk.an i{background:rgba(255,255,255,.22)}.mxco-wbc .wk.sel{box-shadow:0 0 0 2px #5b34d1 inset}'
		. '.mxco-wbc .wk.zu{background:#f1f0f6;border-color:#d6d3e4;color:#6b6786!important;cursor:default}.mxco-wbc .wk.zu *{color:#6b6786!important}'
		. '.mxco-kz{display:grid;grid-template-columns:1fr 1fr;gap:12px;margin:0 0 12px;align-items:stretch}.mxco-kz>.mxco-head{margin:0!important;grid-column:1;grid-row:1}.mxco-kz>.mxco-wb{grid-column:2;grid-row:1}@media(max-width:640px){.mxco-kz{grid-template-columns:1fr}.mxco-kz>.mxco-head{grid-column:1;grid-row:1}.mxco-kz>.mxco-wb{grid-column:1;grid-row:2}}</style>';
	$ob = max( 1, count( (array) $weeks ) );
	$h = $css . '<button type="button" class="mxco-wb" id="wochen" onclick="var o=document.getElementById(\'mxco-wbo\');document.body.appendChild(o);o.classList.add(\'on\')">&#128197; Alle Wochen</button><div class="mxco-wbo" id="mxco-wbo" onclick="if(event.target===this)this.classList.remove(\'on\')"><div class="mxco-wbc"><button type="button" class="mxco-wbx" aria-label="Schließen" onclick="document.getElementById(\'mxco-wbo\').classList.remove(\'on\')">&#10005;</button><h3>Bisherige &amp; kommende Wochen</h3><div class="wb-in"><p>Frühere Wochen kannst du jederzeit nochmal machen oder weiterschreiben. Kommende Wochen öffnen sich automatisch und bleiben bis dahin gesperrt.</p>';
	$last = -1;
	foreach ( (array) $weeks as $n => $x ) {
		if ( $x['pfad_nr'] !== $last ) { $h .= '<h4>Thema ' . (int) $x['pfad_nr'] . ': ' . esc_html( $x['pfad'] ) . '</h4>'; $last = $x['pfad_nr']; }
		$t = '<b>' . (int) $n . '</b><em>' . esc_html( $x['titel'] ) . '</em>';
		if ( $n > $cur ) { $h .= '<span class="wk zu" aria-disabled="true">' . $t . '<i>&#128274;</i></span>'; continue; }
		$h .= '<a class="wk ' . ( $n === $cur ? 'an' : 'ok' ) . ( $n === $w && $w !== $cur ? ' sel' : '' ) . '" href="' . esc_url( mxco_url( array( 'woche' => $n ) ) ) . '">' . $t . '<i>' . ( $n === $cur ? 'du bist hier' : '&#10003; Öffnen' ) . '</i></a>';
	}
	return $h . '</div></div></div><script>document.addEventListener("keydown",function(e){if(e.key==="Escape"){var o=document.getElementById("mxco-wbo");if(o)o.classList.remove("on")}})</script>';
}
// Zwei Spalten zum Ausklappen ganz unten auf Woche & Journal: Ueber das Programm / Das Programm im Detail
function mxco_programm_spalten( $weeks, $cur, $w ) {
	return mxco_info_html( $weeks, true, false, false, true ); // Das Feld "Über das Programm" ist entfernt, nur die Kachel-Gestaltung bleibt erhalten
	$css = '<style>.mxco-psp{display:block;margin:18px 0 0}'
		. '.mxco-psp>details{border-radius:16px;border:1px solid rgba(124,77,255,.45);background:rgba(124,77,255,.10);line-height:1.5}'
		. '.mxco-psp>details>summary{cursor:pointer;list-style:none;display:flex;justify-content:space-between;align-items:center;gap:10px;padding:14px 18px;font-weight:700;font-size:17px}'
		. '.mxco-psp>details>summary::-webkit-details-marker{display:none}.mxco-psp>details>summary::after{content:"\25BE";transition:transform .2s}.mxco-psp>details[open]>summary::after{transform:rotate(180deg)}'
		. '.mxco-psp .mxco-psp-in{padding:0 18px 16px}.mxco-psp .mxco-psp-in .mxco-info{margin:0;padding:0;border:0;background:none;box-shadow:none}.mxco-psp .mxco-psp-in h4{margin:14px 0 6px}.mxco-psp .mxco-psp-in ul{margin:0;padding-left:20px}.mxco-psp .mxco-psp-in li{margin:0 0 5px}.mxco-psp li.mxco-zu a{opacity:.65}.mxco-psp li.mxco-an a{font-weight:800}</style>';
	$h = mxco_info_html( $weeks, true, false, false, true ) . $css . '<div class="mxco-psp" id="programm"><details><summary><span>&#128214; Über das Programm</span></summary><div class="mxco-psp-in">'
		. '<p>Jede Woche bekommst du einen <b>Impuls</b>, eine kleine <b>Aufgabe</b> und eine <b>Frage</b>. Du schreibst auf, was du erlebst, entweder nur für dich in deinem Journal oder zum Austausch mit anderen. Du gehst in deinem eigenen Tempo.</p>'
		. '<h4>So funktioniert es</h4><div class="mxco-kg"><div class="mxco-kt"><span class="ki">&#128275;</span><b>Jede Woche neu</b><p>Nach ' . (int) ( mxco_max_sek() / DAY_IN_SECONDS ) . ' Tagen schlägt die App dir die nächste Woche vor. Du entscheidest, ob du weitergehst oder noch in der Woche bleibst.</p></div><div class="mxco-kt"><span class="ki">&#128274;</span><b>Dein Journal ist privat</b><p>Es bleibt privat, wenn du es nicht ausdrücklich teilst.</p></div><div class="mxco-kt"><span class="ki">&#128172;</span><b>Austausch</b><p>Du kannst geteilte Beiträge aller Wochen lesen und in den Wochen antworten, in denen du schon bist.</p></div></div>';
	return $h . '</div></details></div>';
}

function mxco_lp_css() {
	return '<style>.mxlp-hero{max-width:none;margin:10px 0 30px;padding:44px 40px 30px;border-radius:30px;border:1px solid #d9cffa;background:radial-gradient(420px 220px at 100% 0,rgba(243,210,122,.45),transparent 70%),radial-gradient(420px 260px at 0 100%,rgba(124,77,255,.22),transparent 70%),linear-gradient(180deg,#faf7ff,#f1ebff);box-shadow:0 14px 40px rgba(60,40,140,.14);text-align:center;color:#14112b}'
		. '.mxlp-hero .ey{display:inline-block;margin:0 0 14px;padding:4px 14px;border-radius:999px;background:#fff;border:1px solid #e4d9ff;color:#4b2fd0;font-weight:800;font-size:13px;letter-spacing:.06em;text-transform:uppercase}'
		. '.mxlp-hero h2{font-size:clamp(28px,4.6vw,44px)!important;line-height:1.15!important;margin:0 0 12px!important;color:#1a1048!important}.mxlp-hero .su{font-size:clamp(17px,2.2vw,21px);line-height:1.5;color:#3b2d86!important;margin:0 auto 22px;max-width:640px}'
		. '.mxlp-cta{display:inline-block;padding:16px 34px;border-radius:999px;background:linear-gradient(135deg,#f3d27a,#e0a93a);color:#2a1c00!important;font-weight:800;font-size:19px;text-decoration:none!important;box-shadow:0 8px 24px rgba(224,169,58,.45)}.mxlp-cta:hover{filter:brightness(1.05)}'
		. '.mxlp-hero .kl{margin:12px 0 0;font-size:14.5px;color:#4b3f94!important}'
		. '.mxlp-hero .ein{margin:28px auto 0;max-width:720px;padding:22px 0 0;border-top:1px solid #d9cffa;text-align:center;font-size:16px;line-height:1.55;color:#14112b!important}.mxlp-hero .ein *{color:#14112b!important}.mxlp-hero .ein small{display:block;margin-top:8px;font-size:14px;opacity:.8}.mxlp-foto{position:relative;margin:28px auto 0;max-width:560px}.mxlp-foto img{display:block;width:100%;aspect-ratio:16/10;object-fit:cover;object-position:50% 30%;border-radius:22px;box-shadow:0 10px 30px rgba(60,40,140,.25);border:3px solid #fff}.mxlp-foto span{position:absolute;left:14px;bottom:12px;padding:4px 12px;border-radius:999px;background:rgba(20,12,50,.78);color:#fff;font-weight:700;font-size:14px}.mxlp-foto+.ein{margin-top:22px}.mxlp-app{font-weight:800;background:linear-gradient(transparent 58%,#f3d27a 58%);padding:0 3px;color:#1a1048!important}.mxlp-hero .ro{margin:34px 0 0;padding:26px 0 0;border-top:1px solid #d9cffa}.mxlp-hero .ro h3{margin:0 0 8px!important;font-size:clamp(22px,3vw,28px)!important;color:#1a1048!important}.mxlp-hero .ro p{margin:0 auto 16px;max-width:720px;line-height:1.55;color:#14112b!important}.mxlp-hero .ro .mxco-kg{margin:8px 0 0;text-align:left}.mxlp-hero .ro .mxco-kt{box-shadow:none}'
		. '.mxnw2{text-align:center}.mxnw2 .mxnw2-k,.mxnw2 .mxnw2-s{text-align:left}'
		. '.mxlp-anm .mxlp-chk{display:flex!important;gap:10px;align-items:flex-start;text-align:left;line-height:1.45}.mxlp-anm .mxlp-chk input{width:20px!important;height:20px!important;min-width:20px;flex:0 0 20px;margin:2px 0 0!important;padding:0!important}.mxlp-anm .mxlp-chk span{flex:1}'
		. '.mxlp-priv{margin:10px 0 0;padding:10px 14px;border-radius:12px;background:#efe9ff;color:#14112b!important;font-size:14.5px}'
		. '.mxlp-ap{margin:30px 0 0;text-align:center}.mxlp-ap h2{margin:0 0 6px}.mxlp-ap>p{margin:0 0 16px}.mxlp-aps{display:flex;gap:16px;overflow-x:auto;scroll-snap-type:x mandatory;padding:6px 4px 14px;-webkit-overflow-scrolling:touch;justify-content:flex-start}@media(min-width:1000px){.mxlp-aps{justify-content:safe center}}.mxlp-aps figure{flex:0 0 196px;margin:0;scroll-snap-align:center}.mxlp-aps img{display:block;width:100%;height:auto;border-radius:22px;border:4px solid #1a1048;box-shadow:0 10px 26px rgba(26,16,72,.3);background:#fff}.mxlp-aps figcaption{margin-top:8px;font-weight:800;font-size:15px;color:#14112b}@media(max-width:560px){.mxlp-aps figure{flex-basis:62%}}.mxlp-alle{margin:22px 0 0;border-radius:20px;border:2px solid #e0a93a;background:linear-gradient(135deg,#fbe9b4,#f3d27a);color:#2a1c00;box-shadow:0 8px 24px rgba(224,169,58,.35)}.mxlp-alle>summary{cursor:pointer;list-style:none;display:flex;justify-content:space-between;align-items:center;gap:12px;padding:18px 22px;font-weight:800;font-size:clamp(18px,2.4vw,22px);color:#2a1c00!important}.mxlp-alle>summary small{display:block;margin-top:4px;font-size:15px;font-weight:500}.mxlp-alle>summary::-webkit-details-marker{display:none}.mxlp-alle>summary::after{content:"\25BE";font-size:26px;transition:transform .2s}.mxlp-alle[open]>summary::after{transform:rotate(180deg)}.mxlp-alle .in{padding:6px 22px 16px;background:#fffaf0;border-radius:0 0 18px 18px}.mxlp-alle .in .mxnw-f{border-color:#ecd9a8}.mxlp-alle .in .mxnw-f b,.mxlp-alle .in .mxnw-f small{color:#14112b!important}.mxlp-fq{margin:28px 0 0}.mxlp-fq>h2{margin:0 0 10px}.mxlp-fq details{margin:0 0 10px;border-radius:16px;border:1px solid rgba(124,77,255,.45);background:#efe9ff;color:#14112b}.mxlp-fq summary{cursor:pointer;list-style:none;display:flex;justify-content:space-between;gap:10px;align-items:center;padding:15px 18px;font-weight:700;font-size:17px;color:#14112b!important}.mxlp-fq summary::-webkit-details-marker{display:none}.mxlp-fq summary::after{content:"\25BE";transition:transform .2s}.mxlp-fq details[open]>summary::after{transform:rotate(180deg)}.mxlp-fq .in{padding:0 18px 14px;line-height:1.55}.mxlp-fq .in *{color:#14112b}.mxlp-fq .in .mxnw-f small,.mxlp-fq .in .mxnw-f b{color:#14112b!important}'
		. '.mxlp-bar{display:none}@media(max-width:560px){.mxlp-hero .ro .mxco-kg{grid-template-columns:repeat(3,minmax(0,1fr))!important;gap:8px!important}.mxlp-hero .ro .mxco-kt{padding:12px 8px!important}.mxlp-hero .ro .mxco-kt b{font-size:15px!important}.mxlp-hero .ro .mxco-kt p{font-size:12.5px!important}.mxlp-hero .ro .mxco-kt .ki{font-size:24px!important}.mxlp-hero .ey{font-size:11px;padding:4px 10px}}@media(max-width:700px){.mxlp-hero{padding:26px 16px 20px;border-radius:22px}.mxlp-cta{display:block;padding:15px 18px;font-size:18px}.mxlp-bar{display:block;position:fixed;left:0;right:0;bottom:0;z-index:9999;padding:10px 14px calc(10px + env(safe-area-inset-bottom));background:rgba(20,12,50,.96);box-shadow:0 -6px 22px rgba(0,0,0,.3);transition:transform .25s}.mxlp-bar.weg{transform:translateY(120%)}.mxlp-bar a{display:block;text-align:center;padding:13px;border-radius:999px;background:linear-gradient(135deg,#f3d27a,#e0a93a);color:#2a1c00!important;font-weight:800;font-size:17px;text-decoration:none!important}.mxlp-pad{height:76px}}</style>';
}
function mxco_gate( $weeks = array() ) {
	if ( function_exists( 'mxgast_html' ) ) { return mxgast_html( $weeks ); } // neue Besucherseite (Modul besucher), sonst die alte unten
	$pid = mxco_page_id();
	$h = mxco_info_html( $weeks, true, false, false, true ) . mxco_lp_css();
	// 1. Versprechen mit Knopf
	$h .= '<div class="mxlp-hero"><h2>Ein Jahr, das dich verändert: kostenlos, in deinem Tempo</h2>'
		. '<p class="su">Lernen, üben, erzählen und sich austauschen: Alles an einem Ort, Schritt für Schritt, gemeinsam mit anderen, und mit der <span class="mxlp-app">Matrixxer App auf deinem Handy</span>.</p>'
		. '<a class="mxlp-cta" href="#anmelden">Kostenlos dabei sein</a>'
		. '<div class="mxlp-foto"><img src="' . esc_url( home_url( '/wp-content/uploads/2024/03/barnsteine4_v1.jpg' ) ) . '" alt="Nicki und Jonathan von der Matrixxer Academy" loading="lazy" decoding="async"><span>Nicki &amp; Jonathan</span></div>'
		. '<p class="ein"><b>Nicki &amp; Jonathan laden dich ein.</b> Wir wünschen uns, dass wir hier alle an einem Ort zusammenkommen, uns gegenseitig inspirieren und nicht mehr jeder für sich unterwegs ist.<small>Nicki &amp; Jonathan sind gemeinsam seit über 20 Jahren in der Bewusstseinsforschung tätig und haben viele Menschen auf ihrem Weg begleitet.</small></p>'
		. '<div class="ro"><h3>So läuft dein Jahr</h3><p>Jede Woche bekommst du einen <b>Impuls</b>, eine kleine <b>Aufgabe</b> und eine <b>Frage</b>. Du schreibst auf, was du erlebst, privat im Journal oder zum Austausch mit anderen. Du startest mit Woche 1, wann immer du dazukommst, und gehst in deinem Tempo.</p>'
		. '<div class="mxco-kg"><div class="mxco-kt"><span class="ki">&#128161;</span><b>Impuls</b><p>Ein Gedanke, der dich durch die Woche trägt.</p></div><div class="mxco-kt"><span class="ki">&#9997;&#65039;</span><b>Aufgabe</b><p>Eine kleine Übung für deinen Alltag.</p></div><div class="mxco-kt"><span class="ki">&#10067;</span><b>Frage</b><p>Zum Nachdenken und Aufschreiben.</p></div></div></div></div>';
	// 3. Die vier Hauptbereiche
	$h .= function_exists( 'mxnw_gate_html' ) ? mxnw_gate_html( true ) : '';
	if ( function_exists( 'mxnw_funktionen_liste' ) ) { $h .= '<details class="mxlp-alle"><summary><span>&#128269; Alle Funktionen auf einen Blick<small>Antippen: zu jeder Kachel siehst du, was sie kann.</small></span></summary><div class="in">' . mxnw_funktionen_liste() . '</div></details>'; }
	// 3b. Ein Blick in die App
	$ib = plugins_url( 'img/', MXC_FILE ); $ap = '';
	foreach ( array( 'start' => 'Deine Startseite', 'beobachter' => 'Beobachter', 'nachtlabor' => 'Nachtlabor', 'logbuch' => 'Logbuch', 'relax' => 'Relax' ) as $k => $t ) { $ap .= '<figure><img src="' . esc_url( $ib . 'app-' . $k . '.jpg' ) . '" alt="' . esc_attr( 'Matrixxer App: ' . $t ) . '" width="420" height="871" loading="lazy" decoding="async"><figcaption>' . esc_html( $t ) . '</figcaption></figure>'; }
	$h .= '<section class="mxlp-ap" aria-label="Ein Blick in die App"><h2>Ein Blick in die App</h2><p>So sieht das BaseCamp auf deinem Handy aus. Wische zur Seite.</p><div class="mxlp-aps">' . $ap . '</div><p style="text-align:center;margin:16px 0 0"><a class="mxk-btn" href="https://matrixxer.com/matrixxer-mobile-app/">&#128242; Matrixxer App herunterladen</a><br><span class="mxk-small">Die App aufs Handy holen und das BaseCamp immer dabei haben.</span></p></section>';
	// 4. Die Geschenke
	$h .= function_exists( 'mxcx_banner_html' ) ? mxcx_banner_html() : '';
	// 5. Das Formular
	$h .= '<div class="mxk-card mxco-gate mxco-anm mxlp-anm" id="anmelden" style="max-width:none;margin-top:22px"><h3>Kostenlos dabei sein</h3>';
	$msgs = array( 'name' => 'Bitte gib deinen Vornamen ein.', 'email' => 'Bitte gib eine gültige E-Mail-Adresse ein.', 'passwort' => 'Das Passwort braucht mindestens 8 Zeichen.', 'vorhanden' => 'Zu dieser E-Mail-Adresse gibt es schon ein Konto. Bitte logge dich ein.', 'zuviel' => 'Zu viele Versuche. Bitte versuche es später noch einmal.', 'fehler' => 'Das hat leider nicht geklappt. Bitte versuche es noch einmal.' );
	$err = isset( $_GET['mxk_fehler'] ) ? sanitize_key( wp_unslash( $_GET['mxk_fehler'] ) ) : '';
	if ( $err && isset( $msgs[ $err ] ) ) { $h .= '<p class="mxk-fehler">' . esc_html( $msgs[ $err ] ) . '</p>';  $h .= mxk_vorhanden_knoepfe( $err, (int) $pid ); }
	$h .= '<form class="mxk-reg" style="max-width:560px" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxk_register"><input type="hidden" name="kurs" value="' . (int) $pid . '">';
	$h .= '<p><label>Vorname<br><input type="text" name="mxk_vorname" required autocomplete="given-name"></label></p>';
	$h .= '<p><label>E-Mail-Adresse<br><input type="email" name="mxk_email" required autocomplete="email"></label></p>';
	$h .= '<p><label>Passwort (mindestens 8 Zeichen)<br><input type="password" name="mxk_pass" required minlength="8" autocomplete="new-password"></label></p>';
	$h .= '<p style="position:absolute;left:-9999px" aria-hidden="true"><label>Website<input type="text" name="mxk_website" tabindex="-1" autocomplete="off"></label></p>';
	$h .= '<p class="mxk-small"><label class="mxlp-chk"><input type="checkbox" name="mx_newsletter_optin" value="yes"><span>Ich möchte den kostenlosen Newsletter erhalten (jederzeit abbestellbar).</span></label></p>';
	$h .= '<p><button class="mxk-btn">Kostenlos dabei sein</button></p><p class="mxlp-priv">&#128274; Dein Journal und dein Logbuch bleiben privat. Nur du siehst sie, es sei denn, du teilst etwas ausdrücklich.</p></form>';
	$h .= mxk_konto_box( (int) $pid ) . '</div>';
	// 6. Fragen und Antworten zum Aufklappen
	$grid = '<div class="mxco-kg">';
	foreach ( mxco_pfade( $weeks ) as $p ) { $grid .= '<div class="mxco-kt"><span class="nr">' . (int) $p['nr'] . '</span><br><span class="wo">Woche ' . (int) $p['von'] . ' bis ' . (int) $p['bis'] . '</span><b>' . esc_html( $p['name'] ) . '</b><span class="t">' . esc_html( mxco_pfad_blurb( $p['nr'] ) ) . '</span></div>'; }
	$grid .= '</div>';
	$h .= '<section class="mxlp-fq" aria-label="Fragen und Antworten"><h2>Fragen und Antworten</h2>'
		. '<details><summary>Was kostet das BaseCamp?</summary><div class="in"><p>Nichts. Das BaseCamp und das Jahresprogramm sind kostenlos.</p></div></details>'
		. '<details><summary>Ist mein Journal wirklich privat?</summary><div class="in"><p>Ja. Dein Journal und dein Logbuch bleiben privat, wenn du sie nicht ausdrücklich teilst.</p></div></details>'
		. '<details><summary>Wie läuft das Jahr ab, und welche Themen erwarten mich?</summary><div class="in"><p>Nach ' . (int) ( mxco_max_sek() / DAY_IN_SECONDS ) . ' Tagen schlägt die App dir die nächste Woche vor. Du entscheidest, ob du weitergehst oder noch in der Woche bleibst. Du kannst alle Wochen jederzeit nachlesen und in den Wochen antworten, in denen du schon bist.</p>' . $grid . '</div></details>'
		. '<details><summary>Muss mich jedes Thema interessieren?</summary><div class="in"><p>Der Jahresweg baut aufeinander auf: Wer im Alltag wach ist, seine Träume erinnert und innere Blockaden löst, erlebt zum Beispiel Astralreisen leichter, klarer und tiefer. Wenn dir ein Thema mal weniger liegt, mach trotzdem mit, nimm mit, was dich weiterbringt, und geh in deinem Tempo weiter.</p></div></details>'
		. '</section>';
	$h .= function_exists( 'mxnw_portal_html' ) ? mxnw_portal_html() : '';
	// Handy: schmale Leiste unten, verschwindet am Formular
	$h .= '<div class="mxlp-pad"></div><div class="mxlp-bar" id="mxlp-bar"><a href="#anmelden">Kostenlos dabei sein</a></div><script>(function(){var b=document.getElementById("mxlp-bar"),f=document.getElementById("anmelden"),k=document.querySelector(".mxlp-cta");if(!b||!f||!("IntersectionObserver"in window))return;var s={a:false,c:false};function u(){b.classList.toggle("weg",s.a||s.c)}new IntersectionObserver(function(e){s.a=e[0].isIntersecting;u()}).observe(f);if(k)new IntersectionObserver(function(e){s.c=e[0].isIntersecting;u()}).observe(k)})();</script>';
	return $h;
}

function mxco_weekbox( $titel, $inhalt, $cls = '' ) {
	if ( '' === trim( $inhalt ) ) { return ''; }
	return '<div class="mxk-card mxco-box ' . esc_attr( $cls ) . '"><h3>' . esc_html( $titel ) . '</h3>' . wpautop( wp_kses_post( $inhalt ) ) . '</div>';
}

function mxco_fmt_text( $t ) { return nl2br( esc_html( $t ) ); }

function mxco_entry_forms( $e, $ansicht_tagebuch = false, $extra = array() ) {
	$f = array( 'id' => (int) $e->id, 'woche' => (int) $e->woche ) + $extra; if ( $ansicht_tagebuch ) { $f['ansicht'] = 'tagebuch'; }
	return '<div class="mxco-actions">' . mxco_form( 'mxco_act', $f + array( 'do' => 'toggle' ), $e->geteilt ? 'Nicht mehr teilen' : 'Mit BaseCamp teilen', 'mxk-btn mxk-btn2 mxco-sm' )
		. mxco_form( 'mxco_act', $f + array( 'do' => 'del' ), 'Löschen', 'mxk-btn mxk-btn2 mxco-sm' ) . '</div>';
}

// Heutiges Datum nach der Ortszeit der Person (Zeitzone vom Handy), damit der Tag zur richtigen Uhrzeit wechselt
function mxco_heute( $uid = 0 ) { try { return ( new DateTime( 'now', new DateTimeZone( mxzt_tz( $uid ) ) ) )->format( 'Y-m-d' ); } catch ( Exception $e ) { return current_time( 'Y-m-d' ); } }
function mxco_tb_erledigt( $ganz = true ) { return '<div style="margin:6px 0 12px;padding:16px;border-radius:16px;background:#e8f7ee;border:2px solid #2e9e5b;text-align:center"><div style="font-size:42px;line-height:1">✅</div><p style="margin:8px 0 0;font-size:18px;font-weight:800;color:#1a7a3d">Für heute erledigt</p><p class="mxk-small" style="margin:6px 0 0">Dein Eintrag ist gespeichert. Morgen kannst du einen neuen schreiben. Ansehen und ändern kannst du ihn unten unter „Meine bisherigen Einträge“.</p></div>'; }
function mxco_tb_form_oben( $uid, $weeks ) {
	global $wpdb;
	$s = mxco_stand( $uid ); $w = min( count( $s ), count( $weeks ) ); if ( $w < 1 || ! isset( $weeks[ $w ] ) ) { return ''; }
	$heute = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . mxco_t( 'eintrag' ) . ' WHERE user_id=%d AND woche=%d AND tag=%s', $uid, $w, mxco_heute( $uid ) ) );
	$meld = isset( $_GET['meld'] ) ? sanitize_key( wp_unslash( $_GET['meld'] ) ) : '';
	$h = '<div class="mxk-card" id="tagebuch"><h3>Dein Journal zu Woche ' . (int) $w . ': ' . esc_html( $weeks[ $w ]['titel'] ) . '</h3><p>Hier hältst du fest, was du in dieser Woche übst und erlebst. Jeder Eintrag gehört zu deiner aktuellen Woche. Unten findest du alle bisherigen Einträge.</p>' . mxco_meldung( $meld );
	if ( $heute ) { return $h . mxco_tb_erledigt() . '</div>'; }
	$h .= '<form class="mxco-ajax" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxco_save"><input type="hidden" name="ansicht" value="tagebuch">' . wp_nonce_field( 'mxco_save', '_wpnonce', true, false ) . '<input type="hidden" name="woche" value="' . (int) $w . '">';
	$h .= '<textarea name="text" rows="5" maxlength="5000" placeholder="Was hast du heute geübt oder erlebt? Wie fühlst du dich? Was war dein Aha-Moment?">' . '' . '</textarea>';
	$h .= apply_filters( 'mxco_form_extra', '', $uid, $heute );
	$h .= '<p class="mxk-small"><label><input type="checkbox" name="geteilt" value="1"' . ( $heute ? ( $heute->geteilt ? ' checked' : '' ) : ( mxco_teilen_std() ? ' checked' : '' ) ) . '> Mit dem BaseCamp teilen (sonst sieht nur du den Eintrag)</label></p>';
	$h .= '<p><button class="mxk-btn">' . 'Eintrag speichern' . '</button></p></form>' . mxco_ajax_js() . '</div>';
	return $h;
}
function mxco_tagebuch_kachel( $uid, $weeks, $teil = 'beide' ) {
	$x = mxco_tagebuch( $uid, $weeks, 'kachel' ); if ( '' === $x ) { return ''; }
	$css = '<style>.mxco-tbb{display:flex;justify-content:space-between;align-items:center;gap:10px;width:100%;box-sizing:border-box;margin:14px 0 0;padding:14px 18px;border-radius:16px;border:1.5px solid rgba(124,77,255,.45);background:rgba(124,77,255,.10);color:#14112b;font:inherit;font-weight:700;font-size:17px;text-align:left;cursor:pointer}.mxco-tbb::after{content:"\25BE"}.mxco-tbb.on::after{content:"\25B4"}.mxco-tbp{display:none;margin:14px 0 0;padding:14px;border-radius:16px;border:1.5px solid rgba(124,77,255,.45);background:rgba(124,77,255,.10)}.mxco-tbp.on{display:block}.mxco-tbp>h3{margin:0 0 8px!important;font-size:20px!important}</style>';
	$knopf = '<button type="button" class="mxco-tbb" onclick="var p=document.getElementById(\'tagebuch2\');if(!p)return;var on=p.classList.toggle(\'on\');this.classList.toggle(\'on\',on);if(on)try{p.scrollIntoView({behavior:\'smooth\',block:\'nearest\'})}catch(e){}"><span>&#128211; Bisherige Einträge</span></button>';
	$feld = '<div class="mxco-tbp" id="tagebuch2"><h3>&#128211; Meine bisherigen Einträge</h3>' . $x . '</div>';
	if ( 'knopf' === $teil ) { return $css . $knopf; }
	if ( 'feld' === $teil ) { return $feld; }
	return $css . $knopf . $feld;
}
function mxco_tagebuch( $uid, $weeks, $ohne_form = false ) {
	global $wpdb;
	$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . mxco_t( 'eintrag' ) . ' WHERE user_id=%d ORDER BY tag DESC, id DESC LIMIT 400', $uid ) );
	if ( 'kachel' === $ohne_form ) {
		if ( ! $rows ) { return '<p class="mxk-small">Hier erscheinen deine Einträge, sobald du den ersten geschrieben hast.</p>'; }
		$h = '<p class="mxk-small">Nur du siehst deine privaten Einträge. Geteilte Einträge sind in der jeweiligen Woche für das BaseCamp sichtbar. Hier kannst du Einträge auch ändern.</p>';
	} else {
	$h = ( $ohne_form ? '' : mxco_tb_form_oben( $uid, $weeks ) ) . '<div class="mxk-card" id="tagebuch2"><h3>Meine bisherigen Einträge</h3>';
	if ( ! $rows ) { return $h . '<p>Hier erscheinen deine Einträge, sobald du den ersten geschrieben hast.</p></div>'; }
	$h .= '<p class="mxk-small">Nur du siehst deine privaten Einträge. Geteilte Einträge sind in der jeweiligen Woche für das BaseCamp sichtbar.</p></div>';
	}
	$liste = array(); $vl = array(); $wopts = array();
	foreach ( $rows as $e ) {
		$wt = isset( $weeks[ $e->woche ] ) ? $weeks[ $e->woche ]['titel'] : '';
		$h2 = '<div class="mxk-card mxco-entry"><div class="mxco-meta"><b>' . esc_html( date_i18n( 'j. F Y', strtotime( $e->tag ) ) ) . '</b> · <a href="' . esc_url( mxco_url( array( 'woche' => (int) $e->woche ) ) ) . '">Woche ' . (int) $e->woche . ( $wt ? ': ' . esc_html( $wt ) : '' ) . '</a> · ' . ( $e->geteilt ? 'geteilt' : 'privat' ) . '</div><p>' . mxco_fmt_text( $e->text ) . '</p>' . apply_filters( 'mxco_eintrag_extra', '', $e ) . mxco_entry_forms( $e, true ) . '</div>';
		$liste[] = array( 'tag' => $e->tag, 'html' => $h2 );
		$wopts[ (int) $e->woche ] = 'Woche ' . (int) $e->woche . ( $wt ? ': ' . $wt : '' );
		$vl[] = array( 'ts' => strtotime( $e->tag . ' 12:00:00' ), 'k' => $e->geteilt ? 'g' : 'p', 'g' => (int) $e->woche, 'ic' => $e->geteilt ? '🌍' : '🔒', 'titel' => 'Woche ' . (int) $e->woche . ( $wt ? ': ' . $wt : '' ),
			'unter' => date_i18n( 'j. F Y', strtotime( $e->tag ) ) . ' · ' . ( $e->geteilt ? 'geteilt' : 'privat' ), 'text' => trim( wp_strip_all_tags( (string) $e->text ) ),
			'detail' => str_replace( 'mxk-card mxco-entry', 'mxco-entry', $h2 ) );
	}
	if ( function_exists( 'mxvl_html' ) && $vl ) {
		krsort( $wopts );
		return $h . mxvl_html( $vl, array( 'pills' => array( 'g' => '🌍 Geteilt', 'p' => '🔒 Privat' ), 'suche' => 'In meinen Einträgen suchen …', 'auswahl' => array( 'alle' => 'Alle Wochen', 'opts' => $wopts ) ) );
	}
	return $h . mxco_gruppiert( $liste );
}

function mxco_beitraege_kachel() {
	return '<a class="mxk-card mxco-allebeitr" href="' . esc_url( mxco_url( array( 'ansicht' => 'lesen', 'p' => 'community' ) ) ) . '"><span class="mxco-ab-i">&#128214;</span><span><b>Alle Beiträge des BaseCamps ansehen</b><small>Was andere in dieser und den anderen Wochen geteilt haben</small></span><span class="mxco-ab-p">&rsaquo;</span></a>';
}
function mxco_feed( $uid, $w, $cur, $mini = false ) {
	global $wpdb;
	$te = mxco_t( 'eintrag' ); $ta = mxco_t( 'antwort' );
	$n = max( 1, min( 8, (int) ( $_GET['seite'] ?? 1 ) ) ); $per = 10;
	$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $te WHERE woche=%d AND geteilt=1 ORDER BY datum DESC LIMIT %d", $w, $per * $n + 1 ) );
	$more = count( $rows ) > $per * $n; $rows = array_slice( $rows, 0, $per * $n );
	$h = $mini ? '' : '<h3 class="mxco-h" id="community">Vom BaseCamp</h3>';
	if ( ! $rows ) { return $h . '<div class="mxk-card"><p>Noch hat niemand etwas geteilt. ' . ( $w > $cur ? '' : 'Sei die oder der Erste: Schreibe oben in dein Journal und setze den Haken bei „Mit dem BaseCamp teilen“.' ) . '</p></div>'; }
	$ids = array_map( function ( $r ) { return (int) $r->id; }, $rows );
	$ans = $wpdb->get_results( 'SELECT * FROM ' . $ta . ' WHERE eintrag_id IN (' . implode( ',', $ids ) . ') ORDER BY datum ASC' );
	$by = array(); foreach ( $ans as $a ) { $by[ $a->eintrag_id ][] = $a; }
	$lk = function_exists( 'mxlk_btn' ); if ( $lk ) { $neuE = array(); foreach ( $rows as $e0 ) { $neuE[ (int) $e0->id ] = mxlk_ist_neu_w( $e0, $uid, $w ); } mxlk_markiere( 'w', array( (int) $w ) ); }
	foreach ( $rows as $e ) {
		$mine = (int) $e->user_id === $uid;
		$zu = $mini ? array( 'zurueck' => 'lesen' ) : array();
		$h .= $mini
			? '<details class="mxk-card mxco-bz" id="e' . (int) $e->id . '"' . ( isset( $_GET['z'] ) && false ? ' open' : '' ) . '><summary><b>' . esc_html( $mine ? 'Du' : mxco_name( $e->user_id ) ) . '</b> · ' . esc_html( date_i18n( 'j. F', strtotime( $e->tag ) ) ) . ( ! empty( $neuE[ (int) $e->id ] ) ? mxlk_neu_label( 1 ) : '' ) . '<span class="mxco-bz-p">&#9660;</span></summary><p>' . mxco_fmt_text( $e->text ) . '</p>'
			: '<div class="mxk-card mxco-entry" id="e' . (int) $e->id . '"><div class="mxco-meta"><b>' . esc_html( $mine ? 'Du' : mxco_name( $e->user_id ) ) . '</b> · ' . esc_html( date_i18n( 'j. F', strtotime( $e->tag ) ) ) . ( ! empty( $neuE[ (int) $e->id ] ) ? mxlk_neu_label( 1 ) : '' ) . '</div><p>' . mxco_fmt_text( $e->text ) . '</p>';
		if ( $lk ) { $h .= mxlk_btn( 'e', $e->id, $e->user_id, $uid ); }
		if ( $mine ) { $h .= mxco_entry_forms( $e, false, $zu ); }
		foreach ( (array) ( $by[ $e->id ] ?? array() ) as $a ) {
			$h .= '<div class="mxco-reply"><div class="mxco-meta"><b>' . esc_html( (int) $a->user_id === $uid ? 'Du' : mxco_name( $a->user_id ) ) . '</b> · ' . esc_html( date_i18n( 'j. F', strtotime( $a->datum ) ) ) . '</div><p>' . mxco_fmt_text( $a->text ) . '</p>' . ( $lk ? mxlk_btn( 'ea', $a->id, $a->user_id, $uid ) : '' );
			if ( (int) $a->user_id === $uid || $mine || current_user_can( 'manage_options' ) ) { $h .= mxco_form( 'mxco_act', array( 'do' => 'replydel', 'id' => (int) $a->id, 'woche' => $w ) + $zu, 'Antwort löschen', 'mxk-btn mxk-btn2 mxco-sm' ); }
			$h .= '</div>';
		}
		if ( $w > $cur ) { $h .= $mini ? '</details>' : '</div>'; continue; }
		$h .= '<details class="mxco-antwort"><summary>Antworten</summary><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxco_act">' . wp_nonce_field( 'mxco_act', '_wpnonce', true, false ) . '<input type="hidden" name="do" value="reply">' . ( $mini ? '<input type="hidden" name="zurueck" value="lesen">' : '' ) . '<input type="hidden" name="id" value="' . (int) $e->id . '"><textarea name="text" rows="3" maxlength="1500" required placeholder="Deine Antwort ..."></textarea><button class="mxk-btn mxco-sm">Antwort senden</button></form></details>' . ( $mini ? '</details>' : '</div>' );
	}
	if ( $more ) { $h .= '<p><a class="mxk-btn mxk-btn2" style="display:inline-block" href="' . esc_url( mxco_url( array( 'woche' => $w, 'seite' => $n + 1 ) ) . '#community' ) . '">Mehr anzeigen</a></p>'; }
	return $h;
}

function mxco_counts() {
	global $wpdb;
	$out = array();
	foreach ( (array) $wpdb->get_results( 'SELECT woche, COUNT(*) AS n FROM ' . mxco_t( 'eintrag' ) . ' WHERE geteilt=1 GROUP BY woche' ) as $r ) { $out[ (int) $r->woche ] = (int) $r->n; }
	return $out;
}

function mxco_lesen( $uid, $weeks, $cur ) {
	$cnt = mxco_counts();
	$w = isset( $_GET['lw'] ) ? (int) $_GET['lw'] : 0;
	if ( $w && isset( $weeks[ $w ] ) ) {
		$h = mxco_zurueck( mxco_url( array( 'ansicht' => 'lesen' ) ) ) . '<h3 class="mxco-h">Beiträge zu Woche ' . (int) $w . ': ' . esc_html( $weeks[ $w ]['titel'] ) . '</h3>';
		if ( $w > $cur ) { $h .= '<p class="mxk-small">Diese Woche ist für dich noch nicht geöffnet. Du kannst lesen und antworten; eigene Beiträge schreibst du, sobald du dort bist.</p>'; }
		return $h . mxco_feed( $uid, $w, $cur, true );
	}
	if ( function_exists( 'mxfd_feed52' ) ) { return mxfd_feed52( $uid, $weeks, $cur ); }
	$h = '<h3 class="mxco-h">Nach Themen</h3>'; $neu = function_exists( 'mxlk_neu_wochen' ) ? mxlk_neu_wochen( $uid ) : array(); if ( $neu ) { $h = mxlk_css() . $h; }
	foreach ( mxco_pfade( $weeks ) as $p ) {
		$sum = 0; $hat = false; $sn = 0;
		foreach ( $p['wochen'] as $n ) { $sum += (int) ( $cnt[ $n ] ?? 0 ); $sn += (int) ( $neu[ $n ] ?? 0 ); if ( $n === $cur ) { $hat = true; } }
		$h .= '<details class="mxco-liste mxco-pfad"' . ( $hat || $sn ? ' open' : '' ) . '><summary>Pfad ' . (int) $p['nr'] . ': ' . esc_html( $p['name'] ) . ' <span class="mxk-small">· ' . $sum . ' Beiträge</span>' . ( $sn ? mxlk_neu_badge( $sn ) : '' ) . '</summary><p class="mxk-small">' . esc_html( mxco_pfad_blurb( $p['nr'] ) ) . '</p><ul>';
		foreach ( $p['wochen'] as $n ) {
			$h .= '<li class="' . ( $n > $cur ? 'mxco-zu' : ( $n === $cur ? 'mxco-an' : '' ) ) . '"><a href="' . esc_url( mxco_url( array( 'ansicht' => 'lesen', 'lw' => $n ) ) ) . '">Woche ' . $n . ': ' . esc_html( $weeks[ $n ]['titel'] ) . '</a> <span class="mxk-small">· ' . (int) ( $cnt[ $n ] ?? 0 ) . ' Beiträge' . ( $n === $cur ? ' · du bist hier' : ( $n > $cur ? ' · nur lesen' : '' ) ) . '</span>' . ( ! empty( $neu[ $n ] ) ? mxlk_neu_badge( (int) $neu[ $n ] ) : '' ) . '</li>';
		}
		$h .= '</ul></details>';
	}
	return $h;
}

function mxco_shortcode() {
	// ?woche=N ohne ansicht ist die Seite Meine Woche; die Startseite (ohne alles) ist nur noch die Uebersicht
	if ( empty( $_GET['ansicht'] ) && isset( $_GET['woche'] ) ) { $_GET['ansicht'] = 'woche'; }
	$weeks = mxco_weeks();
	if ( ! $weeks ) { return '<p>Das BaseCamp wird gerade vorbereitet.</p>'; }
	if ( ! is_user_logged_in() ) { return '<div class="mxk mxco">' . mxco_gate( $weeks ) . '</div>'; }
	if ( empty( $_GET['ansicht'] ) && empty( $_GET['woche'] ) && function_exists( 'mxa_mobil' ) && function_exists( 'mxa_shortcode' ) && mxa_mobil() && ( ! isset( $_GET['app'] ) || '0' !== $_GET['app'] ) && ! preg_match( '/wpmobile|wpmobileapp|; wv\\)/i', (string) ( $_SERVER['HTTP_USER_AGENT'] ?? '' ) ) && false !== stripos( (string) ( $_SERVER['HTTP_USER_AGENT'] ?? '' ), 'Safari' ) ) { return mxa_shortcode(); } // Handy-Browser: dieselbe Übersicht wie in der App
	$redir = '<style>.entry-header,h1.entry-title,.ast-page-title,.page-title{display:none!important}</style>'; // Seitenüberschrift „BaseCamp“ ausblenden
	// schmaler Bildschirm im Browser (nicht in der App): die Startseite ist die App-Übersicht
	if ( empty( $_GET['ansicht'] ) && empty( $_GET['woche'] ) && function_exists( 'mxa_start_url' ) && ( ! isset( $_GET['app'] ) || '0' !== $_GET['app'] ) ) {
		$redir .= '<script>(function(){try{if(innerWidth<900&&!/(^|\\s)mxapp(\\s|$)/.test(document.documentElement.className)&&!/[?&]app=0/.test(location.search)){location.replace(' . wp_json_encode( mxa_start_url() ) . ')}}catch(e){}})();</script>';
	}
	// Computer: die Übersicht ist dieselbe Startseite wie in App und Handy (ohne ansicht)
	if ( empty( $_GET['ansicht'] ) && empty( $_GET['woche'] ) && function_exists( 'mxa_start_neu' ) && function_exists( 'mxa_ist_app' ) && ! mxa_ist_app() ) { return $redir . mxa_start_neu( get_current_user_id() ); }
	$uid = get_current_user_id(); $s = mxco_stand( $uid ); $max = count( $weeks );
	$h = $redir . '<div class="mxk mxco">' . apply_filters( 'mxco_oben', '', $uid );
	$ans0 = isset( $_GET['ansicht'] ) ? sanitize_key( wp_unslash( $_GET['ansicht'] ) ) : '';
	if ( ! $s && '' !== $ans0 && ! in_array( $ans0, array( 'woche', 'tagebuch', 'lesen', 'geschenke' ), true ) ) {
		$fx0 = apply_filters( 'mxco_ansicht', null, $ans0, $uid ); // Bereiche wie Träume, Atmen, Wandel gehören nicht zum Wochenprogramm: kein Startkasten davor
		if ( is_string( $fx0 ) ) { return $h . mxco_tabs( $ans0 ) . $fx0 . '</div>'; }
	}
	// Austausch & Beiträge (Neueste Beiträge) darf jede angemeldete Person lesen, auch ohne gestartetes 52-Wochen-Programm
	if ( ! $s && 'lesen' === $ans0 && ! isset( $_GET['lw'] ) ) { return mxco_panes( $h, '', 'lesen', $uid, $weeks, 1, '' ); }
	if ( ! $s ) {
		$h .= function_exists( 'mxcx_banner_html' ) ? mxcx_banner_html() : '';
		$h .= '<div class="mxco-zwei">' . mxco_info_html( $weeks ) . '<div class="mxk-card mxco-gate mxco-anm"><h3>Schön, dass du da bist, ' . esc_html( mxco_name( $uid ) ) . '</h3><p>Du startest mit Woche 1 und gehst in deinem eigenen Tempo weiter.</p>' . mxco_form( 'mxco_start', array(), 'Mit Woche 1 starten', 'mxk-btn', '<p class="mxk-small"><label><input type="checkbox" name="mxcx_mail" value="1"> Ich möchte einmal pro Woche eine Erinnerung per E-Mail mit meiner aktuellen Woche (jederzeit abbestellbar).</label></p>' ) . '</div></div></div>';
		return $h;
	}
	$cur = count( $s );
	if ( (int) get_user_meta( $uid, 'mxco_aktuell', true ) !== $cur ) { update_user_meta( $uid, 'mxco_aktuell', $cur ); }
	$ans = isset( $_GET['ansicht'] ) ? sanitize_key( wp_unslash( $_GET['ansicht'] ) ) : '';
	if ( '' === $ans && ! ( function_exists( 'mxa_ist_app' ) && mxa_ist_app() ) ) { return $h . mxco_tabs( 'uebersicht' ) . '</div>'; }
	if ( 'lesen' === $ans && isset( $_GET['lw'] ) ) { return $h . mxco_tabs( 'lesen' ) . mxco_lesen( $uid, $weeks, $cur ) . '</div>'; }
	if ( 'geschenke' === $ans && function_exists( 'mxcx_geschenke_tab' ) ) { return $h . mxco_tabs( 'geschenke' ) . mxcx_geschenke_tab( $uid ) . '</div>'; }
	$fx = apply_filters( 'mxco_ansicht', null, $ans, $uid );
	if ( is_string( $fx ) ) { return $h . mxco_tabs( $ans ) . $fx . '</div>'; }
	// seit 1.899.15: wird ein Bereich nicht geladen, landet niemand mehr still im 52-Wochen-Programm, sondern bekommt einen Hinweis
	if ( '' !== $ans && ! in_array( $ans, array_merge( array( 'woche', 'programm', 'tagebuch', 'lesen' ), array_keys( apply_filters( 'mxco_panes_namen', array() ) ) ), true ) ) { return $h . mxco_tabs( $ans ) . '<div class="mxk-card"><h3>Diese Seite kann gerade nicht geladen werden</h3><p>Bitte melde es dem Administrator oder versuche es später noch einmal.</p></div></div>'; }
	$w = isset( $_GET['woche'] ) ? max( 1, min( $max, (int) $_GET['woche'] ) ) : $cur;
	if ( ! isset( $weeks[ $w ] ) ) { $w = $cur; }
	$wk = $weeks[ $w ]; $streak = mxco_streak( $uid );
	$aktiv = in_array( $ans, array_merge( array( 'tagebuch', 'lesen' ), array_keys( apply_filters( 'mxco_panes_namen', array() ) ) ), true ) ? $ans : 'woche'; $kopf = '';
	// Kopf: auch wann die nächste Woche aufgeht und wie viele gerade in dieser Woche sind
	global $wpdb; $kz = '';
	$anz = (int) ( mxco_wochen_zaehler()[ $w ] ?? 0 );
	if ( $anz >= 2 ) { $kz .= '<p class="mxk-small" style="margin:4px 0 0">' . ( $w === $cur ? 'Du und ' . ( $anz - 1 ) . ( 2 === $anz ? ' weitere Person sind' : ' weitere Personen sind' ) . ' gerade in dieser Woche.' : $anz . ' Personen sind gerade in dieser Woche.' ) . '</p>'; }
	$vab = $cur < $max ? mxco_vorschlag_ab( $s, $uid ) : 0;
	$nxt = $vab && time() < $vab ? '<b>Woche ' . ( $cur + 1 ) . '</b> kannst du ab ' . esc_html( mxco_datum( $vab ) ) . ' beginnen' : '';
	$zeile = array_filter( array( $streak >= 2 ? '&#128293; ' . (int) $streak . ' Tage dabei' : '', $nxt ) );
	$kopf .= '<style>.mxco .mxco-hk .mxco-wb{margin:0!important;background:#fff!important;color:#7a2a20!important;border:2px solid #fff!important}.mxco .mxco-hk{padding:0!important;overflow:hidden;border:3px solid #b5483a!important;border-radius:20px!important;background:#fbf1ef!important}.mxco-hk .mxco-hb{display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;padding:10px 16px;background:#b5483a;color:#fff;font-weight:800;font-size:16px}.mxco-hk .mxco-hb .mxk-small{color:rgba(255,255,255,.92)!important;font-weight:600}.mxco-hk .mxco-hbd{padding:12px 16px 16px}.mxco-hk .mxco-hkt{font-size:24px!important;margin:0 0 8px!important}.mxco-hk .mxk-bar{height:10px!important;margin:6px 0 0!important;background:#f1d4cf!important;border-radius:99px;overflow:hidden}.mxco-hk .mxk-bar>*{background:#b5483a!important;border-radius:99px}
.mxco .mxco-3{padding:0!important;overflow:hidden;border:3px solid #2a7f6f!important;border-radius:20px!important;background:#f0f8f6!important}.mxco-3 .mxco-ch,.mxco .mxco-zwei2 .mxco-bh{display:block;margin:0!important;padding:11px 16px;background:#2a7f6f;color:#fff!important;font-size:16px!important;font-weight:800;line-height:1.3}.mxco-3 .mxco-3t{display:flex;gap:8px;flex-wrap:wrap;padding:14px 16px 4px}.mxco-3 .mxco-3t button{border:2px solid #2a7f6f!important;background:#fff!important;color:#1f5f53!important;border-radius:999px!important;padding:8px 18px!important;font-weight:800!important}.mxco-3 .mxco-3t button.is-on{background:#2a7f6f!important;color:#fff!important}.mxco-3 .mxco-3p{padding:6px 18px 18px;font-size:16px;line-height:1.65}.mxco-3 .mxco-3p>h3{display:none}
.mxco .mxco-zwei2>div:last-child>.mxk-card{padding:0!important;overflow:hidden;border:3px solid #a8741a!important;border-radius:20px!important;background:#fdf8ec!important}.mxco .mxco-zwei2 .mxco-bh{background:#a8741a}.mxco .mxco-zwei2>div:last-child>.mxk-card>*:not(.mxco-bh){margin-left:16px;margin-right:16px}.mxco .mxco-zwei2>div:last-child>.mxk-card>.mxco-bh+*{margin-top:14px}.mxco .mxco-zwei2>div:last-child>.mxk-card>*:last-child{margin-bottom:16px}.mxco .mxco-zwei2 .mxk-btn{background:#a8741a!important;border-color:#a8741a!important;color:#fff!important}.mxco .mxco-tbb{width:auto!important;max-width:100%;box-sizing:border-box!important;padding:10px 16px!important;font-size:15px!important;border:2px solid #a8741a!important;background:#fdf8ec!important;color:#14112b!important;border-radius:14px!important}.mxco .mxco-tbb:hover,.mxco .mxco-tbb:focus,.mxco .mxco-tbb:active,.mxco .mxco-tbb.on{background:#f6e9c8!important;color:#14112b!important;border-color:#a8741a!important}.mxco .mxco-tbb span{color:inherit!important}.mxco .mxco-btnrow{display:flex;gap:12px;flex-wrap:wrap;margin:6px 0 0}.mxco .mxco-btnrow .mxk-btn,.mxco .mxco-btnrow .mxco-tbb{flex:1 1 0;min-width:0;width:auto!important;max-width:none;margin:0!important;white-space:nowrap}@media(max-width:699px){.mxco .mxco-btnrow{flex-direction:column}.mxco .mxco-btnrow .mxk-btn,.mxco .mxco-btnrow .mxco-tbb{flex:none;width:100%!important}}@media(min-width:700px){.mxco .mxco-btnrow .mxk-btn,.mxco .mxco-btnrow .mxco-tbb{max-width:300px;width:auto!important;padding:0 14px!important;font-size:15px!important}}.mxco .mxco-zwei2 .mxk-btn,.mxco .mxco-tbb{display:flex!important;align-items:center;justify-content:center!important;gap:8px;box-sizing:border-box!important;width:100%!important;min-height:52px;padding:0 20px!important;font-size:16px!important;font-weight:800!important;line-height:1.2;text-align:center;border-radius:999px!important}.mxco .mxco-tbb{border-radius:999px!important;width:calc(100% - 32px)!important;margin-top:14px!important}@media(min-width:700px){.mxco .mxco-zwei2 .mxk-btn,.mxco .mxco-tbb{width:270px!important;max-width:100%;justify-content:center!important}.mxco .mxco-zwei2 .mxco-tbb{margin-left:16px;margin-right:auto}}.mxco .mxco-tbp{border:3px solid #a8741a!important;background:#fdf8ec!important}
.mxco-hk{padding:12px 16px!important;margin:0 0 12px!important}.mxco-hk .mxk-bar{height:6px;margin:6px 0}.mxco-hk p{margin:0}.mxco-hk .mxco-hr{display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap}.mxco-hk .mxco-wb{margin:0;flex:none;padding:6px 14px}.mxco-hk .mxco-hkt{font-size:20px;font-weight:800;line-height:1.25;margin:4px 0 0;color:#14112b}</style><div class="mxk-card mxco-head mxco-hk"><div class="mxco-hb"><span>&#128197; Woche ' . $w . ' von ' . $max . ( $zeile ? ' <span class="mxk-small">&nbsp;' . implode( ' · ', $zeile ) . '</span>' : '' ) . '</span>' . mxco_wochen_block( $weeks, $cur, $w ) . '</div><div class="mxco-hbd"><div class="mxco-hkt">' . esc_html( $wk['titel'] ) . '</div>' . mxk_bar( (int) round( 100 * $cur / $max ) ) . '</div></div>';
	if ( $w === $cur ) { $kopf .= mxco_vorschlag_html( $uid, $s, $max ); }
	// Wochenliste (Seitenspalte)
	$cnt = mxco_counts();
	$liste = '<details class="mxco-liste"><summary>Alle Wochen</summary>';
	$last = -1;
	foreach ( $weeks as $n => $x ) {
		if ( $x['pfad_nr'] !== $last ) { $liste .= ( $last >= 0 ? '</ul>' : '' ) . '<h4>Pfad ' . (int) $x['pfad_nr'] . ': ' . esc_html( $x['pfad'] ) . '</h4><ul>'; $last = $x['pfad_nr']; }
		$liste .= '<li class="' . ( $n > $cur ? 'mxco-zu' : ( $n === $w ? 'mxco-an' : '' ) ) . '"><a href="' . esc_url( mxco_url( array( 'woche' => $n ) ) ) . '">Woche ' . $n . ': ' . esc_html( $x['titel'] ) . '</a>' . ( $n > $cur ? ' <span class="mxk-small">(nur lesen)</span>' : '' ) . ( ! empty( $cnt[ $n ] ) ? ' <span class="mxk-small">· ' . (int) $cnt[ $n ] . ' Beitr.</span>' : '' ) . '</li>';
	}
	$liste .= '</ul></details>';
	$aside = ''; // Geschenke, Erinnerung, Abzeichen und Wochenliste stehen jetzt in Mein Fortschritt
	// Hauptspalte
	$main = ''; // Die Überschrift der Woche steht jetzt in der Kopfkarte oben
	if ( $w > $cur ) {
		$main .= '<div class="mxk-card mxco-weiter"><p>Diese Woche ist für dich noch nicht geöffnet. Du kannst schon lesen, was andere geteilt haben, und darauf antworten. Eigene Beiträge schreibst du, sobald du in dieser Woche bist.</p><p><a class="mxk-btn mxk-btn2" href="' . esc_url( mxco_url( array( 'ansicht' => 'woche' ) ) ) . '">Zurück zu deiner Woche ' . (int) $cur . '</a></p></div>';
		$main .= mxco_weekbox( 'Frage dieser Woche', $wk['frage'], 'mxco-frage' );
		$main .= mxco_beitraege_kachel();
		return mxco_panes( $h, $kopf, $aktiv, $uid, $weeks, $cur, '<div class="mxco-lay mxco-solo"><div class="mxco-main">' . $main . '</div>' . $aside . '</div>' . mxco_programm_spalten( $weeks, $cur, $w ) );
	}
	if ( $w <= 1 ) { $main .= mxco_warum_html(); }
	$zwei_a = mxco_dreier( $wk );
	// Tagebuch heute
	global $wpdb;
	$heute = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . mxco_t( 'eintrag' ) . ' WHERE user_id=%d AND woche=%d AND tag=%s', $uid, $w, mxco_heute( $uid ) ) );
	$meld = isset( $_GET['meld'] ) ? sanitize_key( wp_unslash( $_GET['meld'] ) ) : '';
	$main = isset( $main ) ? $main : '';
	$tb = '<div class="mxk-card" id="tagebuch"><h3 class="mxco-bh">&#9997;&#65039; Dein Journal für heute</h3>' . mxco_meldung( $meld );
	if ( $heute ) { $tb .= mxco_tb_erledigt(); } else {
	$tb .= '<form class="mxco-ajax" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxco_save">' . wp_nonce_field( 'mxco_save', '_wpnonce', true, false ) . '<input type="hidden" name="woche" value="' . $w . '">';
	$tb .= '<textarea name="text" rows="5" maxlength="5000" placeholder="Was hast du heute geübt oder erlebt? Wie fühlst du dich? Was war dein Aha-Moment?">' . '' . '</textarea>';
	$tb .= apply_filters( 'mxco_form_extra', '', $uid, $heute );
	$tb .= '<p class="mxk-small"><label><input type="checkbox" name="geteilt" value="1"' . ( $heute ? ( $heute->geteilt ? ' checked' : '' ) : ( mxco_teilen_std() ? ' checked' : '' ) ) . '> Mit dem BaseCamp teilen (sonst sieht nur du den Eintrag)</label></p>';
	$tb .= '<div class="mxco-btnrow"><button class="mxk-btn">' . 'Eintrag speichern' . '</button><!--MXCO_TB--></div></form>' . mxco_ajax_js();
	}
	$tb .= $heute ? '<!--MXCO_TB--></div>' : '</div>';
	$main .= '<div class="mxco-zwei2"><div>' . $zwei_a . '</div><div>' . $tb . '</div></div>';
	$nach = '';
	if ( function_exists( 'mxem_karte' ) ) { $nach .= mxem_karte( 'woche' ); }
	return mxco_panes( $h, $kopf, $aktiv, $uid, $weeks, $cur, '<div class="mxco-lay mxco-solo"><div class="mxco-main">' . $main . '</div>' . $aside . '</div><!--MXCO_TBP-->' . mxco_programm_spalten( $weeks, $cur, $w ) . $nach );
}


// Reiter auf einer Seite: Meine Woche | Mein Journal | BaseCamp-Beiträge (ohne Seitenwechsel)
function mxco_neueste_html( $uid ) {
	global $wpdb; $items = array();
	foreach ( (array) $wpdb->get_results( 'SELECT id, user_id, woche, text, datum FROM ' . mxco_t( 'eintrag' ) . ' WHERE geteilt=1 ORDER BY datum DESC LIMIT 3' ) as $e ) {
		$items[] = array( 'ts' => strtotime( $e->datum ), 'name' => (int) $e->user_id === $uid ? 'Du' : mxco_name( $e->user_id ), 'quelle' => 'woche', 'label' => 'Woche ' . (int) $e->woche, 'text' => (string) $e->text, 'url' => mxco_url( array( 'ansicht' => 'lesen', 'lw' => (int) $e->woche ) ) . '#e' . (int) $e->id );
	}
	$items = apply_filters( 'mxco_neueste_items', $items, $uid );
	usort( $items, function ( $a, $b ) { return $b['ts'] <=> $a['ts']; } );
	$grp = array( 'austausch' => array(), 'woche' => array() );
	foreach ( $items as $x ) { $g = 'woche' === ( $x['quelle'] ?? '' ) ? 'woche' : 'austausch'; if ( count( $grp[ $g ] ) < 3 ) { $grp[ $g ][] = $x; } }
	$css = '<style>.mxnb{display:block;margin:0 0 16px;padding:18px 16px 16px;border-radius:22px;color:#fff}.mxnb h3{margin:0 0 2px!important;color:inherit!important;font-size:20px!important}.mxnb .mxnb-s{margin:0 0 12px;font-size:14px;opacity:.85}'
		. '.mxnb-a{background:linear-gradient(135deg,#2a1670,#5b34d1);box-shadow:0 6px 18px rgba(43,22,112,.35)}.mxnb-c{background:linear-gradient(135deg,#8a6414,#c9a13b);color:#1d1400;box-shadow:0 6px 18px rgba(138,100,20,.3)}'
		. '.mxnb-i{display:block;margin:0 0 8px;padding:12px 14px;border-radius:14px;background:rgba(255,255,255,.16);text-decoration:none!important;color:inherit!important}.mxnb-c .mxnb-i{background:rgba(255,255,255,.4)}.mxnb-i b{display:block;font-size:14px}.mxnb-i small{opacity:.8;font-weight:400}.mxnb-i span{display:block;margin-top:3px;font-size:15px;line-height:1.35}'
		. '.mxnb-m{display:block;text-align:center;margin-top:6px;padding:13px 14px;border-radius:999px;background:#fff;color:#241800!important;font-weight:800;text-decoration:none!important}.mxnb-a .mxnb-m{color:#2a1670!important}</style>';
	$blk = function ( $cls, $icon, $titel, $sub, $liste, $go, $url, $leer ) {
		$h = '<div class="mxnb ' . $cls . '"><h3>' . $icon . ' ' . esc_html( $titel ) . '</h3><p class="mxnb-s">' . esc_html( $sub ) . '</p>';
		if ( ! $liste ) { $h .= '<p style="margin:0 0 8px">' . esc_html( $leer ) . '</p>'; }
		foreach ( $liste as $x ) {
			$t = function_exists( 'mb_strimwidth' ) ? mb_strimwidth( preg_replace( '/\s+/u', ' ', $x['text'] ), 0, 140, '…' ) : substr( $x['text'], 0, 140 );
			$h .= '<a class="mxnb-i" href="' . esc_url( $x['url'] ) . '"><b>' . esc_html( $x['name'] ) . ' <small>· ' . esc_html( date_i18n( 'j. F', $x['ts'] ) ) . ' · ' . esc_html( $x['label'] ) . '</small></b><span>' . esc_html( $t ) . '</span></a>';
		}
		return $h . '<a class="mxnb-m" data-go="' . esc_attr( $go ) . '" href="' . esc_url( $url ) . '">Mehr anzeigen</a></div>';
	};
	return $css . $blk( 'mxnb-a', '💬', 'Austausch', 'Die 3 neuesten Beiträge aus dem freien Austausch', $grp['austausch'], 'austausch', mxco_url( array( 'ansicht' => 'austausch' ) ), 'Noch nichts hier. Schreib den ersten Beitrag!' )
		. $blk( 'mxnb-c', '📅', 'BaseCamp', 'Die 3 neuesten geteilten Einträge aus dem 52-Wochen-Programm', $grp['woche'], 'lesen', mxco_url( array( 'ansicht' => 'lesen', 'p' => 'community' ) ), 'Noch hat niemand etwas geteilt.' );
}
function mxco_panes( $h, $kopf, $aktiv, $uid, $weeks, $cur, $woche_html ) {
	if ( 'tagebuch' === $aktiv ) { $aktiv = 'woche'; } // Meine Woche und Mein Journal sind jetzt eine Seite
	$wochen = in_array( $aktiv, array( 'woche', 'tagebuch' ), true );
	if ( $wochen ) { $namen = array( 'woche' => 'Meine Woche' ); }
	else {
		$namen = apply_filters( 'mxco_panes_namen', array( 'neueste' => 'Neueste Beiträge', 'lesen' => 'BaseCamp-Beiträge' ) );
		if ( isset( $namen['austausch'] ) ) { $namen = array( 'austausch' => 'Austausch' ); } // Alles und Austausch sind eine Seite (Themen-Kacheln filtern)
		else { $namen = array( 'neueste' => 'Alles' ) + $namen; unset( $namen['lesen'] ); }
		if ( 'lesen' === $aktiv && isset( $_GET['p'] ) && 'community' === $_GET['p'] && isset( $namen['austausch'] ) ) { $aktiv = 'austausch'; $_GET['thema'] = 'woche52'; }
		if ( 'lesen' === $aktiv ) { $aktiv = isset( $namen['austausch'] ) ? 'austausch' : 'neueste'; }
	}
	$tabs = '<style>.mxco-pt{display:flex;gap:6px;margin:0 0 14px;padding:8px;border-radius:20px;background:linear-gradient(135deg,#2a1670,#5b34d1);box-shadow:0 4px 14px rgba(43,22,112,.35)}.mxco-pt a{flex:1 1 0;min-width:0;min-height:46px;box-sizing:border-box;display:flex;align-items:center;justify-content:center;text-align:center;padding:8px 6px;border-radius:999px;border:1px solid rgba(255,255,255,.28)!important;background:rgba(255,255,255,.12)!important;color:#fff!important;text-decoration:none!important;font-weight:800;font-size:15px;line-height:1.15}.mxco-pt a.on{background:linear-gradient(135deg,#e9cf86,#b88a2e)!important;border-color:#e9cf86!important;color:#241800!important}</style><div class="mxco-pt" id="mxco-pt">';
	foreach ( $namen as $k => $n ) { $tabs .= '<a href="' . esc_url( mxco_url( 'neueste' === $k ? array( 'ansicht' => 'lesen' ) : ( 'lesen' === $k ? array( 'ansicht' => 'lesen', 'p' => 'community' ) : array( 'ansicht' => $k ) ) ) ) . '" data-p="' . $k . '" class="' . ( $k === $aktiv ? 'on' : '' ) . '">' . esc_html( $n ) . '</a>'; }
	$tabs .= '</div>';
	if ( count( $namen ) < 2 ) { $tabs = ''; }
	$p = array();
	foreach ( $namen as $k => $n ) {
		if ( 'woche' === $k ) { $p[ $k ] = $kopf . ( function_exists( 'mxfn_ek' ) ? mxfn_ek( $uid, 'woche', '', 'mxco-fo' ) : '' ) . ( false !== strpos( $woche_html, '<!--MXCO_TB-->' ) ? str_replace( array( '<!--MXCO_TB-->', '<!--MXCO_TBP-->' ), array( mxco_tagebuch_kachel( $uid, $weeks, 'knopf' ), mxco_tagebuch_kachel( $uid, $weeks, 'feld' ) ), $woche_html ) : $woche_html . mxco_tagebuch_kachel( $uid, $weeks ) ); }
		elseif ( 'tagebuch' === $k ) { $p[ $k ] = str_replace( 'id="tagebuch"', 'id="tagebuch2"', mxco_tagebuch( $uid, $weeks ) ); }
		elseif ( 'neueste' === $k ) { $p[ $k ] = function_exists( 'mxfd_alles' ) ? mxfd_alles( $uid ) : mxco_neueste_html( $uid ); }
		elseif ( 'lesen' === $k ) { $p[ $k ] = mxco_lesen( $uid, $weeks, $cur ); }
		else { $p[ $k ] = apply_filters( 'mxco_pane_inhalt', '', $k, $uid ); }
	}
	$o = $h . ( function_exists( 'mxa_ist_app' ) && mxa_ist_app() ? '' : mxco_tabs( $wochen ? 'woche' : 'lesen' ) ) . $tabs;
	foreach ( $p as $k => $x ) { $o .= '<div class="mxco-pn" data-p="' . $k . '" style="display:' . ( $k === $aktiv ? 'block' : 'none' ) . '">' . $x . '</div>'; }
	$o .= '<script>(function(){var t=document.getElementById("mxco-pt");if(!t)return;function go(p){t.querySelectorAll("a").forEach(function(x){x.classList.toggle("on",x.getAttribute("data-p")===p)});document.querySelectorAll(".mxco-pn").forEach(function(x){x.style.display=x.getAttribute("data-p")===p?"block":"none"});t.scrollIntoView({block:"start"})}t.addEventListener("click",function(e){var a=e.target.closest("a[data-p]");if(!a)return;e.preventDefault();go(a.getAttribute("data-p"))});document.addEventListener("click",function(e){var a=e.target.closest("a[data-go]");if(!a)return;e.preventDefault();go(a.getAttribute("data-go"))})})();</script></div>';
	return $o;
}
// Reiter oben: Meine Woche, Beitraege lesen, Mein Tagebuch, Geschenke
// Die Liste der Reiter/Kacheln (gleich fuer Computer, Handy und App)
function mxco_tabs_liste() {
	$t = array( 'woche' => array( 'Meine Woche', mxco_url( array( 'ansicht' => 'woche' ) ) ), 'tagebuch' => array( 'Mein Journal', mxco_url( array( 'ansicht' => 'tagebuch' ) ) ), 'lesen' => array( 'BaseCamp-Beiträge', mxco_url( array( 'ansicht' => 'lesen' ) ) ) );
	if ( function_exists( 'mxcx_aktiv' ) && mxcx_aktiv() ) { $t['geschenke'] = array( 'Geschenke', mxco_url( array( 'ansicht' => 'geschenke' ) ) ); }
	return apply_filters( 'mxco_tabs', $t );
}
function mxco_tabs( $aktiv ) {
	$t = mxco_tabs_liste();
	$h = '<nav class="mxco-tabs" aria-label="BaseCamp">';
	$fx = apply_filters( 'mxco_tabs_html', null, $aktiv, $t ); if ( is_string( $fx ) ) { return $fx; }
	foreach ( $t as $k => $x ) { $h .= '<a class="' . ( $k === $aktiv ? 'is-on' : '' ) . '" href="' . esc_url( $x[1] ) . '"' . ( $k === $aktiv ? ' aria-current="page"' : '' ) . '>' . esc_html( $x[0] ) . '</a>'; }
	return $h . '</nav>';
}

// Impuls, Aufgabe, Frage als drei Reiter (ohne JavaScript stehen alle drei untereinander)
function mxco_dreier( $wk ) {
	$p = array( array( 'Impuls', $wk['impuls'], '' ), array( 'Aufgabe', $wk['aufgabe'], 'mxco-aufgabe' ), array( 'Frage', $wk['frage'], 'mxco-frage' ) );
	$h = '<div class="mxk-card mxco-3" id="mxco3"><div class="mxco-ch">&#127807; Diese Woche</div><div class="mxco-3t" role="tablist">';
	foreach ( $p as $i => $x ) { if ( '' === trim( $x[1] ) ) { continue; } $h .= '<button type="button" role="tab" data-t="' . $i . '" class="' . ( 0 === $i ? 'is-on' : '' ) . '">' . esc_html( $x[0] ) . '</button>'; }
	$h .= '</div>';
	foreach ( $p as $i => $x ) { if ( '' === trim( $x[1] ) ) { continue; } $h .= '<div class="mxco-3p ' . esc_attr( $x[2] ) . ( 0 === $i ? ' is-on' : '' ) . '" data-t="' . $i . '"><h3>' . esc_html( $x[0] ) . '</h3>' . wpautop( wp_kses_post( $x[1] ) ) . '</div>'; }
	$h .= '</div><script>(function(){var c=document.getElementById("mxco3");if(!c)return;c.className+=" js";var b=c.querySelectorAll(".mxco-3t button"),p=c.querySelectorAll(".mxco-3p");function s(t){for(var i=0;i<b.length;i++){b[i].classList.toggle("is-on",b[i].getAttribute("data-t")===t)}for(var j=0;j<p.length;j++){p[j].classList.toggle("is-on",p[j].getAttribute("data-t")===t)}}for(var i=0;i<b.length;i++){b[i].addEventListener("click",function(){s(this.getAttribute("data-t"))})}})();</script>';
	return $h;
}
add_shortcode( 'mx_community', 'mxco_shortcode' );

// BaseCamp-Seite: kein Cache fuer Eingeloggte, kein Index, Seitenleiste weg
add_action( 'template_redirect', function () {
	if ( ! mxco_is_page() || ! is_user_logged_in() ) { return; }
	if ( ! defined( 'DONOTCACHEPAGE' ) ) { define( 'DONOTCACHEPAGE', true ); }
	nocache_headers();
	if ( ! headers_sent() ) { header( 'X-LiteSpeed-Cache-Control: no-cache' ); }
	do_action( 'litespeed_control_set_nocache', 'Matrixxer Core: BaseCamp' );
}, 0 );
add_filter( 'wp_robots', function ( $r ) { if ( mxco_is_page() ) { $r['noindex'] = true; $r['nofollow'] = true; } return $r; } );
add_filter( 'body_class', function ( $c ) { if ( mxco_is_page() ) { $c[] = 'mxk-seite'; $c[] = 'mxco-seite'; } return $c; } );

// ===========================================================================
// 6) Admin: Einrichtung und Beitraege
// ===========================================================================
add_action( 'admin_menu', function () {
	add_submenu_page( 'edit.php?post_type=mx_woche', 'Einrichtung', 'Einrichtung & Beiträge', 'manage_options', 'mxco-admin', 'mxco_admin_page' );
} );
function mxco_admin_back( $msg ) { set_transient( 'mxco_msg_' . get_current_user_id(), $msg, 300 ); wp_safe_redirect( admin_url( 'edit.php?post_type=mx_woche&page=mxco-admin' ) ); exit; }
function mxco_import_wochen() {
	$f = MXC_DIR . 'data/community-wochen.json';
	$d = is_readable( $f ) ? json_decode( (string) file_get_contents( $f ), true ) : null;
	if ( ! is_array( $d ) || empty( $d['wochen'] ) ) { return array( 0, 0 ); }
	$neu = 0; $da = 0; $pf = (array) $d['pfade'];
	foreach ( $d['wochen'] as $r ) {
		list( $nr, $pi, $titel, $impuls, $aufgabe, $frage ) = $r;
		$ex = get_posts( array( 'post_type' => 'mx_woche', 'post_status' => 'any', 'numberposts' => 1, 'meta_key' => '_mxco_nr', 'meta_value' => (int) $nr, 'fields' => 'ids', 'suppress_filters' => true ) );
		if ( $ex ) { $da++; continue; }
		$id = wp_insert_post( array( 'post_type' => 'mx_woche', 'post_status' => 'publish', 'post_title' => $titel ) );
		if ( ! $id || is_wp_error( $id ) ) { continue; }
		update_post_meta( $id, '_mxco_nr', (int) $nr ); update_post_meta( $id, '_mxco_pfad_nr', (int) $pi + 1 ); update_post_meta( $id, '_mxco_pfad', (string) ( $pf[ $pi ] ?? '' ) );
		update_post_meta( $id, '_mxco_impuls', $impuls ); update_post_meta( $id, '_mxco_aufgabe', $aufgabe ); update_post_meta( $id, '_mxco_frage', $frage );
		$neu++;
	}
	return array( $neu, $da );
}
add_action( 'admin_post_mxco_import', function () {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Keine Berechtigung.' ); } check_admin_referer( 'mxco_import' );
	list( $neu, $da ) = mxco_import_wochen();
	mxco_admin_back( $neu ? $neu . ' Wochen angelegt' . ( $da ? ', ' . $da . ' waren schon da und blieben unverändert.' : '.' ) : ( $da ? 'Alle ' . $da . ' Wochen waren schon da. Es wurde nichts verändert.' : 'Die Datei mit den Wochen wurde nicht gefunden.' ) );
} );
add_action( 'admin_post_mxco_page', function () {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Keine Berechtigung.' ); } check_admin_referer( 'mxco_page' );
	$id = mxco_page_id();
	if ( ! $id || ! get_post( $id ) ) {
		$ex = get_page_by_path( 'community' );
		if ( $ex && false !== strpos( (string) $ex->post_content, '[mx_community]' ) ) { $id = $ex->ID; }
		elseif ( $ex ) { mxco_admin_back( 'Es gibt schon eine Seite mit der Adresse /community/, die nicht von diesem Modul stammt. Bitte benenne sie um oder lösche sie und klicke dann noch einmal.' ); }
		else { $id = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Community', 'post_name' => 'community', 'post_content' => '[mx_community]' ) ); }
	}
	if ( ! $id || is_wp_error( $id ) ) { mxco_admin_back( 'Die Seite konnte nicht angelegt werden.' ); }
	update_option( 'mxco_page', (int) $id, false ); update_post_meta( $id, '_mxk_zugang', 'frei' );
	mxco_admin_back( 'Die Seite „BaseCamp“ ist angelegt: ' . get_permalink( $id ) );
} );
add_action( 'admin_post_mxco_admin_del', function () {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Keine Berechtigung.' ); } check_admin_referer( 'mxco_admin_del' );
	global $wpdb; $id = (int) ( $_POST['id'] ?? 0 );
	if ( $id ) { $wpdb->delete( mxco_t( 'antwort' ), array( 'eintrag_id' => $id ) ); $wpdb->delete( mxco_t( 'eintrag' ), array( 'id' => $id ) ); }
	mxco_admin_back( 'Beitrag gelöscht.' );
} );
function mxco_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) { return; }
	global $wpdb;
	$msg = get_transient( 'mxco_msg_' . get_current_user_id() ); delete_transient( 'mxco_msg_' . get_current_user_id() );
	$wn = count( mxco_weeks() ); $pid = mxco_page_id(); $te = mxco_t( 'eintrag' );
	$mitgl = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->usermeta} WHERE meta_key='mxco_stand'" );
	$eint = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $te" ); $gtl = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $te WHERE geteilt=1" );
	echo '<div class="wrap"><h1>BaseCamp: Einrichtung und Beiträge</h1>';
	if ( $msg ) { echo '<div class="notice notice-success"><p>' . esc_html( $msg ) . '</p></div>'; }
	echo '<h2>Schritt 1: Die 52 Wochen anlegen</h2><p>Aktuell vorhanden: <b>' . $wn . '</b> Wochen. Die Texte kannst du danach unter „BaseCamp → Alle Wochen“ jederzeit ändern. Wochen, die es schon gibt, werden beim Anlegen nie überschrieben.</p>';
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxco_import">' . wp_nonce_field( 'mxco_import', '_wpnonce', true, false ) . '<button class="button button-primary">52 Wochen anlegen</button></form>';
	echo '<h2>Schritt 2: Die Seite „BaseCamp“ anlegen</h2>';
	if ( $pid && get_post( $pid ) ) { echo '<p>Die Seite ist angelegt: <a href="' . esc_url( get_permalink( $pid ) ) . '" target="_blank">' . esc_html( get_permalink( $pid ) ) . '</a></p>'; }
	else { echo '<p>Legt die Seite mit der Adresse /community/ an. Danach kannst du sie in dein Menü einfügen.</p>'; }
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxco_page">' . wp_nonce_field( 'mxco_page', '_wpnonce', true, false ) . '<button class="button button-primary">' . ( $pid ? 'Seite prüfen' : 'Seite anlegen' ) . '</button></form>';
	echo '<h2>Zahlen</h2><p>Gestartete Mitglieder: <b>' . $mitgl . '</b> · Einträge insgesamt: <b>' . $eint . '</b> · davon geteilt: <b>' . $gtl . '</b></p>';
	echo '<h2>Geteilte Beiträge (neueste zuerst)</h2>';
	$rows = $wpdb->get_results( "SELECT * FROM $te WHERE geteilt=1 ORDER BY datum DESC LIMIT 50" );
	if ( ! $rows ) { echo '<p>Noch nichts geteilt.</p>'; }
	else {
		echo '<table class="widefat striped"><thead><tr><th>Datum</th><th>Woche</th><th>Von</th><th>Text</th><th></th></tr></thead><tbody>';
		foreach ( $rows as $r ) {
			echo '<tr><td>' . esc_html( $r->datum ) . '</td><td>' . (int) $r->woche . '</td><td>' . esc_html( mxco_name( $r->user_id ) ) . '</td><td>' . esc_html( wp_trim_words( $r->text, 40 ) ) . '</td><td><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" onsubmit="return confirm(\'Beitrag wirklich löschen?\')"><input type="hidden" name="action" value="mxco_admin_del"><input type="hidden" name="id" value="' . (int) $r->id . '">' . wp_nonce_field( 'mxco_admin_del', '_wpnonce', true, false ) . '<button class="button">Löschen</button></form></td></tr>';
		}
		echo '</tbody></table>';
	}
	echo '</div>';
}

// Nächster Schritt je Tageszeit: Leute über den Tag zurück in das BaseCamp holen, ohne Extra-Kachel.


// Gruppiert Eintraege nach Jahr > Monat > Woche (aufklappbar). $items: array( array( 'tag' => 'Y-m-d', 'html' => '...' ), ... ), neueste zuerst.
// Seit 1.637.0: links Liste (nach Monat), rechts Anzeige; am Handy Dropdown. $alt = true behält die alten Aufklapp-Zeilen (Suche).
function mxco_gruppiert( $items, $alt = false ) {
	if ( ! $items ) { return ''; }
	if ( ! $alt && function_exists( 'mxen_md' ) ) {
		$mi = array(); $heute = current_time( 'Y-m-d' );
		foreach ( $items as $it ) {
			$ts = strtotime( $it['tag'] . ' 12:00:00' ); $sn = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( preg_replace( '/<(script|style)\b.*?<\/\1>/is', '', (string) $it['html'] ) ) ) );
			$mi[] = array( 't' => $it['tag'] === $heute ? 'Heute' : wp_date( 'D, j. F', $ts ), 's' => mb_strimwidth( $sn, 0, 48, ' …' ), 'g' => wp_date( 'F Y', $ts ), 'h' => $it['html'] );
		}
		return mxen_md( $mi );
	}
	$g = array();
	foreach ( $items as $it ) {
		$ts = strtotime( $it['tag'] . ' 12:00:00' );
		$mo = (int) gmdate( 'n', $ts ) . '-' . gmdate( 'Y', $ts );
		$mon = strtotime( 'monday this week', $ts );
		$g[ gmdate( 'Y', $ts ) ][ gmdate( 'Y-m', $ts ) ][ gmdate( 'Y-m-d', $mon ) ][] = $it['html'];
	}
	$h = '<div class="mxco-grp">'; $ersteJ = true;
	foreach ( $g as $j => $ms ) {
		$n = 0; foreach ( $ms as $ws ) { foreach ( $ws as $l ) { $n += count( $l ); } }
		$h .= '<details class="mxgr-j"' . ( $ersteJ ? ' open' : '' ) . '><summary><span>' . esc_html( $j ) . '</span><small>' . $n . '</small></summary>'; $ersteM = $ersteJ;
		foreach ( $ms as $m => $ws ) {
			$n = 0; foreach ( $ws as $l ) { $n += count( $l ); }
			$h .= '<details class="mxgr-m"' . ( $ersteM ? ' open' : '' ) . '><summary><span>' . esc_html( wp_date( 'F', strtotime( $m . '-15 12:00:00' ) ) ) . '</span><small>' . $n . '</small></summary>'; $ersteW = $ersteM;
			foreach ( $ws as $mo => $l ) {
				$so = strtotime( $mo . ' +6 days' );
				$h .= '<details class="mxgr-w"' . ( $ersteW ? ' open' : '' ) . '><summary><span>Woche vom ' . esc_html( wp_date( 'j.n.', strtotime( $mo . ' 12:00:00' ) ) ) . ' bis ' . esc_html( wp_date( 'j.n.', $so ) ) . '</span><small>' . count( $l ) . '</small></summary>' . implode( '', $l ) . '</details>';
				$ersteW = false;
			}
			$h .= '</details>'; $ersteM = false;
		}
		$h .= '</details>'; $ersteJ = false;
	}
	return $h . '</div>';
}

// ---------------------------------------------------------------------------
// Kacheln, die darunter aufklappen (Mein Fortschritt, Einstellungen, Logbuch-Einstellungen)
// $items: array( array( 'k' => key, 'i' => Icon, 't' => Titel, 's' => Untertitel, 'h' => Inhalt ) ). Mit ?k=key in der Adresse ist die Kachel offen.
// ---------------------------------------------------------------------------
// Mail an die Person, deren Beitrag beantwortet wurde (in den Einstellungen abschaltbar; höchstens eine Mail pro Beitrag und Stunde)
function mxco_antwort_mail_an( $uid ) { return '0' !== (string) get_user_meta( $uid, 'mxse_antwort_mail', true ); }
function mxco_antwort_mail( $an, $von, $schluessel, $text, $url ) {
	if ( ! $an || $an === (int) $von || ! mxco_antwort_mail_an( $an ) ) { return; }
	$t = 'mxam_' . $an . '_' . $schluessel; if ( get_transient( $t ) ) { return; } set_transient( $t, 1, HOUR_IN_SECONDS );
	$u = get_userdata( $an ); if ( ! $u || ! $u->user_email ) { return; }
	$kurz = function_exists( 'mb_substr' ) ? mb_substr( $text, 0, 300 ) : substr( $text, 0, 300 );
	wp_mail( $u->user_email, 'Neue Antwort auf deinen Beitrag', 'Hallo ' . mxco_name( $an ) . ",\n\n" . mxco_name( $von ) . " hat auf deinen Beitrag geantwortet:\n\n„" . $kurz . "“\n\nHier liest du die Antwort und kannst zurückschreiben:\n" . $url . "\n\nDiese Mail kannst du unter Einstellungen → E-Mails abschalten.\n\n--\nMatrixxer · matrixxer.com" );
}
// ---------------------------------------------------------------------------
// Zeit für Alma und Luna: Ortszeit der Person (Browser-Zeitzone), Zeitstempel der Nachrichten, Abstand zur letzten Nachricht
// ---------------------------------------------------------------------------
add_action( 'wp_footer', function () {
	if ( is_admin() || ! is_user_logged_in() ) { return; }
	echo '<script>(function(){try{var z=Intl.DateTimeFormat().resolvedOptions().timeZone;if(z&&document.cookie.indexOf("mx_tz="+encodeURIComponent(z))<0){document.cookie="mx_tz="+encodeURIComponent(z)+";path=/;max-age=31536000;SameSite=Lax"}}catch(e){}})();</script>';
}, 99 );
function mxzt_ok( $z ) { if ( '' === (string) $z || ! preg_match( '#^[A-Za-z_]+(/[A-Za-z_+\-0-9]+){0,2}$#', (string) $z ) ) { return false; } try { new DateTimeZone( (string) $z ); return true; } catch ( Exception $e ) { return false; } }
// Vorname der Person (leer, wenn keiner bekannt ist oder nur eine E-Mail-Adresse vorliegt)
function mxzt_name( $uid = 0 ) {
	$u = get_userdata( (int) ( $uid ?: get_current_user_id() ) ); if ( ! $u ) { return ''; }
	if ( function_exists( 'mxco_anzeige' ) && '' !== mxco_anzeige( $u->ID ) ) { return mxco_anzeige( $u->ID ); }
	$n = trim( (string) get_user_meta( $u->ID, 'first_name', true ) ); if ( '' === $n ) { $n = trim( (string) strtok( (string) $u->display_name, ' ' ) ); }
	return ( '' === $n || false !== strpos( $n, '@' ) ) ? '' : mb_substr( $n, 0, 30 );
}
function mxzt_alias( $z ) {
	$m = array( 'Asia/Saigon' => 'Asia/Ho_Chi_Minh', 'Asia/Calcutta' => 'Asia/Kolkata', 'Asia/Katmandu' => 'Asia/Kathmandu', 'Asia/Rangoon' => 'Asia/Yangon', 'Asia/Dacca' => 'Asia/Dhaka', 'Europe/Kiev' => 'Europe/Kyiv',
		'America/Buenos_Aires' => 'America/Argentina/Buenos_Aires', 'America/Indianapolis' => 'America/Indiana/Indianapolis', 'America/Godthab' => 'America/Nuuk', 'Atlantic/Faeroe' => 'Atlantic/Faroe' );
	return $m[ (string) $z ] ?? (string) $z;
}
function mxzt_tz( $uid = 0 ) {
	$uid = (int) ( $uid ?: get_current_user_id() );
	$z = isset( $_COOKIE['mx_tz'] ) ? sanitize_text_field( rawurldecode( wp_unslash( $_COOKIE['mx_tz'] ) ) ) : '';
	if ( '' !== $z && ! mxzt_ok( $z ) ) { $z = mxzt_alias( $z ); } // Browser melden teils alte Namen (zum Beispiel Asia/Saigon), die nicht jeder Server kennt
	if ( mxzt_ok( $z ) ) { if ( $uid && get_user_meta( $uid, 'mx_tz', true ) !== $z ) { update_user_meta( $uid, 'mx_tz', $z ); } return $z; }
	$m = $uid ? (string) get_user_meta( $uid, 'mx_tz', true ) : ''; if ( mxzt_ok( $m ) ) { return $m; }
	return wp_timezone_string();
}
// ---------------------------------------------------------------------------
// Gerätezeit zentral (seit 1.526.0): In BaseCamp, App und Mentor Portal gilt für alle Uhrzeiten und Tagesgrenzen die Zeitzone des Geräts.
// Dazu liefert WordPress für diese Aufrufe die Zeitzone der Person statt der Website (wp_date, current_time, wp_timezone rechnen dann von selbst richtig).
// Gilt nur für angemeldete Personen auf Seiten des Plugins und bei dessen Aufrufen (admin-ajax und admin-post mit „mx…“), nicht für Shop, Blog, WordPress-Admin oder Automatik (Cron).
// ---------------------------------------------------------------------------
function mxzt_geraet_tz() { // Zeitzone des Geräts ohne Rückgriff auf die Website-Zeit: Cookie des Browsers, sonst die zuletzt gemerkte; '' = unbekannt
	static $c = null; if ( null !== $c ) { return $c; } $c = ''; $uid = function_exists( 'get_current_user_id' ) ? (int) get_current_user_id() : 0; if ( ! $uid ) { return $c; }
	$z = isset( $_COOKIE['mx_tz'] ) ? sanitize_text_field( rawurldecode( wp_unslash( $_COOKIE['mx_tz'] ) ) ) : ''; if ( '' !== $z && ! mxzt_ok( $z ) ) { $z = mxzt_alias( $z ); }
	if ( mxzt_ok( $z ) ) { if ( get_user_meta( $uid, 'mx_tz', true ) !== $z ) { update_user_meta( $uid, 'mx_tz', $z ); } return $c = $z; }
	$m = (string) get_user_meta( $uid, 'mx_tz', true ); return $c = ( mxzt_ok( $m ) ? $m : '' );
}
function mxzt_geraet_f_tz() { return (string) $GLOBALS['mxzt_geraet']; }
function mxzt_geraet_f_off() { try { return ( new DateTime( 'now', new DateTimeZone( (string) $GLOBALS['mxzt_geraet'] ) ) )->getOffset() / 3600; } catch ( Exception $e ) { return false; } }
function mxzt_geraet_an() { // einschalten (einmal je Aufruf); ohne bekannte Zeitzone bleibt alles bei der Website-Zeit
	if ( ! empty( $GLOBALS['mxzt_geraet'] ) || ( function_exists( 'wp_doing_cron' ) && wp_doing_cron() ) ) { return ! empty( $GLOBALS['mxzt_geraet'] ); }
	$z = mxzt_geraet_tz(); if ( '' === $z ) { return false; } $GLOBALS['mxzt_geraet'] = $z;
	add_filter( 'pre_option_timezone_string', 'mxzt_geraet_f_tz' ); add_filter( 'pre_option_gmt_offset', 'mxzt_geraet_f_off' ); return true;
}
function mxzt_geraet_codes() { return array( 'mx_community', 'mx_app', 'mx_einstieg', 'mx_entdecken', 'mx_ruhepol_check' ); } // Seiten des Plugins für Mitglieder
add_action( 'init', function () { // Aufrufe des Plugins: admin-ajax und admin-post mit einer „mx…“-Aktion
	if ( ! is_admin() ) { return; } $a = isset( $_REQUEST['action'] ) ? (string) wp_unslash( $_REQUEST['action'] ) : ''; if ( 0 !== strpos( $a, 'mx' ) ) { return; }
	if ( ( function_exists( 'wp_doing_ajax' ) && wp_doing_ajax() ) || 'admin-post.php' === ( $GLOBALS['pagenow'] ?? '' ) ) { mxzt_geraet_an(); }
}, 0 );
add_action( 'wp', function () { // Seiten mit einem Bereich des Plugins
	if ( is_admin() || ! is_singular() ) { return; } $p = get_post(); $in = $p ? (string) $p->post_content : '';
	foreach ( mxzt_geraet_codes() as $c ) { if ( false !== strpos( $in, '[' . $c ) ) { mxzt_geraet_an(); return; } }
}, 0 );
add_filter( 'pre_do_shortcode_tag', function ( $r, $tag ) { if ( in_array( $tag, mxzt_geraet_codes(), true ) ) { mxzt_geraet_an(); } return $r; }, 1, 2 ); // auch wenn der Bereich über einen Seiten-Baukasten eingebunden ist
function mxzt_tag( $ts, $uid = 0 ) { $w = array( 1 => 'Montag', 2 => 'Dienstag', 3 => 'Mittwoch', 4 => 'Donnerstag', 5 => 'Freitag', 6 => 'Samstag', 7 => 'Sonntag' ); return $w[ (int) wp_date( 'N', (int) $ts, new DateTimeZone( mxzt_tz( $uid ) ) ) ]; }
function mxzt_fmt( $ts, $uid = 0 ) { return mxzt_tag( $ts, $uid ) . ', ' . wp_date( 'j.n., H:i', (int) $ts, new DateTimeZone( mxzt_tz( $uid ) ) ) . ' Uhr'; }
function mxzt_vor( $sek ) {
	$sek = max( 0, (int) $sek ); $min = (int) round( $sek / 60 ); $h = (int) round( $sek / 3600 ); $t = (int) round( $sek / 86400 );
	if ( $sek < 90 ) { return 'gerade eben'; } if ( $min < 60 ) { return 'vor ' . $min . ' Minuten'; }
	if ( $h < 24 ) { return 'vor ' . $h . ( 1 === $h ? ' Stunde' : ' Stunden' ); }
	return 'vor ' . $t . ( 1 === $t ? ' Tag' : ' Tagen' );
}
// Verlauf -> Nachrichtenliste für die KI. Ihre Nachrichten bekommen den Zeitpunkt vorangestellt (nur für die KI).
function mxzt_msgs( $h, $n, $uid = 0 ) {
	$m = array();
	// Fenster rutscht in Schritten von 8 Nachrichten statt bei jeder Antwort: so bleibt der Anfang gleich und der Zwischenspeicher greift
	$h = (array) $h; $t = count( $h ); $st = $t > $n ? (int) ( ceil( ( $t - $n ) / 8 ) * 8 ) : 0;
	foreach ( array_slice( $h, $st ) as $x ) {
		if ( ! isset( $x['r'], $x['t'] ) || ! in_array( $x['r'], array( 'u', 'a' ), true ) ) { continue; }
		$t = (string) $x['t']; if ( 'u' === $x['r'] && ! empty( $x['ts'] ) ) { $t = '[' . mxzt_fmt( $x['ts'], $uid ) . '] ' . $t; }
		$m[] = array( 'role' => 'u' === $x['r'] ? 'user' : 'assistant', 'content' => $t );
	}
	return $m;
}
// Hinweis für den System-Text: jetzige Ortszeit, wie lange die letzte Nachricht her ist, ob pausiert wurde
function mxzt_system( $h, $uid = 0, $pause = 0 ) {
	$jetzt = time(); $o = "\n\nZEIT: Jetzt ist " . mxzt_tag( $jetzt, $uid ) . ', ' . wp_date( 'j.n.Y, H:i', $jetzt, new DateTimeZone( mxzt_tz( $uid ) ) ) . ' Uhr in der Zeitzone ' . mxzt_tz( $uid ) . ' (Ortszeit von {{NAME}}).';
	$letzte = 0; foreach ( array_reverse( (array) $h ) as $x ) { if ( ! empty( $x['ts'] ) ) { $letzte = (int) $x['ts']; break; } }
	if ( $letzte ) { $o .= ' Ihre vorige Nachricht in diesem Gespräch war ' . mxzt_vor( $jetzt - $letzte ) . ' (' . mxzt_fmt( $letzte, $uid ) . ').'; }
	if ( $pause ) { $o .= ' Sie hatte das Gespräch am ' . mxzt_fmt( $pause, $uid ) . ' auf Pause gesetzt und kehrt jetzt zurück.'; }
	return $o . ' Zeitangaben in eckigen Klammern vor ihren Nachrichten sind nur für dich: schreibe sie nie in deine Antwort. Sprich nur dann von „eben“, „vorhin“ oder „gerade“, wenn es höchstens etwa zwei Stunden her ist. Liegt mehr Zeit dazwischen, sage zum Beispiel „gestern“, „am Samstag“ oder „vor ein paar Tagen“ und frag kurz, wie es ihr damit jetzt geht, statt so zu tun, als wäre das Gespräch nie unterbrochen worden.' . "\n";
}
// Voreinstellung aus den Einstellungen: Wochen-Journal grundsätzlich teilen (Häkchen schon gesetzt) oder jedes Mal selbst entscheiden
function mxco_teilen_std() { $s = get_user_meta( get_current_user_id(), 'mxse_std', true ); return is_array( $s ) && ! empty( $s['woche'] ); }
function mxco_kacheln( $id, $items ) {
	static $css = false; $o = '';
	if ( ! $css ) {
		$css = true;
		$o .= '<style>.mxkf{margin:0 0 16px}.mxkf-g{display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:10px}@media(min-width:900px){.mxkf-g{grid-template-columns:repeat(auto-fill,minmax(210px,240px))}}'
			. '.mxkf-g button.mxkf-k,.mxkf-g button.mxkf-k:hover,.mxkf-g button.mxkf-k:focus{position:relative;display:flex;flex-direction:column;align-items:flex-start;gap:3px;min-height:96px;padding:12px 38px 12px 14px;border-radius:16px;border:2px solid #e3defa!important;background:#fff!important;color:#14112b!important;text-align:left;cursor:pointer;font-family:inherit;box-shadow:none!important;-webkit-tap-highlight-color:transparent;width:100%}'
			. '.mxkf-k .i{font-size:24px;line-height:1}.mxkf-k b{font-size:15px;line-height:1.25;color:#14112b}.mxkf-k small{font-size:12.5px;line-height:1.3;color:#5a567a}'
			. '.mxkf-k .pf{position:absolute;top:10px;right:10px;width:24px;height:24px;border-radius:50%;background:#efe9ff;display:flex;align-items:center;justify-content:center;transition:transform .2s}.mxkf-k .pf:before{content:"";width:7px;height:7px;border-right:2.5px solid #5b34d1;border-bottom:2.5px solid #5b34d1;transform:rotate(45deg);margin-top:-3px}'
			. '.mxkf-g a.mxkf-k,.mxkf-g a.mxkf-k:hover{position:relative;display:flex;flex-direction:column;align-items:flex-start;gap:3px;min-height:96px;padding:12px 38px 12px 14px;border-radius:16px;border:2px solid #e3defa!important;background:#fff!important;color:#14112b!important;text-decoration:none!important;box-sizing:border-box;width:100%}.mxkf-k .pfa:before{transform:rotate(-45deg)!important;margin:0 3px 0 0!important}.mxkf-g button.mxkf-k.on{border-color:#7c4dff!important;background:#f3efff!important}.mxkf-k.on .pf{transform:rotate(180deg);background:#7c4dff}.mxkf-k.on .pf:before{border-color:#fff}'
			. '.mxkf-gt{margin:18px 0 8px;padding:0 0 4px;font-size:15px;line-height:1.3}.mxkf-gt:first-child{margin-top:0}.mxkf-p{margin:12px 0 0}.mxkf-p[hidden]{display:none!important}.mxkf-p>.mxkf-zu{display:block;margin:6px auto 0;padding:8px 16px;border-radius:12px;border:1px solid #cfc3f5;background:#fff;color:#4b2fd0;font-weight:700;font-family:inherit;cursor:pointer}</style>';
	}
	$auf = isset( $_GET['k'] ) ? sanitize_key( wp_unslash( $_GET['k'] ) ) : '';
	$gr = array(); $cur = -1; $letzt = null;
	foreach ( $items as $x ) {
		$gt = isset( $x['g'] ) ? (string) $x['g'] : ''; $fc = ! empty( $x['c'] ) && preg_match( '/^#[0-9a-fA-F]{3,8}$/', (string) $x['c'] ) ? (string) $x['c'] : '';
		if ( $cur < 0 || $gt !== $letzt ) { $gr[] = array( 't' => $gt, 'c' => $fc, 'g' => '', 'p' => '' ); $cur = count( $gr ) - 1; $letzt = $gt; }
		$st = '' !== $fc ? ' style="border-color:' . $fc . '!important;border-top-width:6px!important"' : '';
		if ( ! empty( $x['u'] ) ) { $gr[ $cur ]['g'] .= '<a class="mxkf-k"' . $st . ' href="' . esc_url( $x['u'] ) . '"><span class="i">' . $x['i'] . '</span><b>' . esc_html( $x['t'] ) . '</b>' . ( ! empty( $x['s'] ) ? '<small>' . esc_html( $x['s'] ) . '</small>' : '' ) . '<span class="pf pfa" aria-hidden="true"></span></a>'; continue; }
		if ( '' === trim( (string) $x['h'] ) ) { continue; }
		$on = $auf === $x['k'];
		$gr[ $cur ]['g'] .= '<button type="button"' . $st . ' class="mxkf-k' . ( $on ? ' on' : '' ) . '" data-k="' . esc_attr( $x['k'] ) . '" aria-expanded="' . ( $on ? 'true' : 'false' ) . '"><span class="i">' . $x['i'] . '</span><b>' . esc_html( $x['t'] ) . '</b>' . ( ! empty( $x['s'] ) ? '<small>' . esc_html( $x['s'] ) . '</small>' : '' ) . '<span class="pf" aria-hidden="true"></span></button>';
		$gr[ $cur ]['p'] .= '<div class="mxkf-p"' . ( '' !== $fc ? ' style="border-left:5px solid ' . $fc . ';padding-left:10px"' : '' ) . ' data-k="' . esc_attr( $x['k'] ) . '"' . ( $on ? '' : ' hidden' ) . '>' . $x['h'] . '<button type="button" class="mxkf-zu">▴ Zuklappen</button></div>';
	}
	$js = '<script>(function(){var w=document.getElementById(' . wp_json_encode( $id ) . ');if(!w)return;function zu(){w.querySelectorAll(".mxkf-k").forEach(function(b){b.classList.remove("on");b.setAttribute("aria-expanded","false")});w.querySelectorAll(".mxkf-p").forEach(function(p){p.hidden=true})}w.addEventListener("click",function(e){var z=e.target.closest(".mxkf-zu");if(z&&z.parentNode.parentNode===w){zu();w.scrollIntoView({block:"start",behavior:"smooth"});return}var b=e.target.closest(".mxkf-k");if(!b||b.parentNode.parentNode!==w)return;var k=b.getAttribute("data-k"),offen=b.classList.contains("on");zu();if(offen)return;b.classList.add("on");b.setAttribute("aria-expanded","true");var p=w.querySelector(".mxkf-p[data-k=\""+k+"\"]");if(p){p.hidden=false;setTimeout(function(){p.scrollIntoView({block:"start",behavior:"smooth"})},60)}})})();</script>';
	$out = ''; $gg = ''; $pp = '';
	foreach ( $gr as $q ) { $gg .= $q['g']; $pp .= $q['p']; }
	if ( '' !== $gg ) { $out = '<div class="mxkf-g">' . $gg . '</div>' . $pp; }
	return $o . '<div class="mxkf" id="' . esc_attr( $id ) . '">' . $out . '</div>' . $js;
}
