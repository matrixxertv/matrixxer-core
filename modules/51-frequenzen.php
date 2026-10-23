<?php
/**
 * Matrixxer Core: Lieblingsfrequenzen (Praefix mxfq_).
 * Eigene Eintraege im Admin unter "Frequenzen". Einsenden durch Mitglieder (Weg B) ist vorbereitet, aber standardmaessig AUS.
 * Nur Links zu oeffentlichen Videos/Audios, keine Gesundheitsversprechen.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function mxfq_kats() { return array( 'delta' => 'Delta', 'theta' => 'Theta', 'zirbel' => 'Zirbeldrüse', 'luzid' => 'Luzides Träumen', 'sonst' => 'Sonstiges' ); }
function mxfq_aktiv() { return (bool) get_option( 'mxfq_aktiv', 0 ); }
function mxfq_einsenden_an() { return (bool) get_option( 'mxfq_einsenden', 0 ); }
function mxfq_hosts() { return array( 'youtube.com', 'youtu.be', 'vimeo.com', 'soundcloud.com', 'gehirnkicker.de', 'matrixxer.com' ); }
function mxfq_link_ok( $url ) {
	$u = esc_url_raw( trim( (string) $url ), array( 'https' ) ); if ( ! $u ) { return ''; }
	$h = strtolower( (string) wp_parse_url( $u, PHP_URL_HOST ) ); $h = preg_replace( '~^(www|m|music)\.~', '', $h );
	foreach ( mxfq_hosts() as $ok ) { if ( $h === $ok || substr( $h, -strlen( '.' . $ok ) ) === '.' . $ok ) { return $u; } }
	return '';
}
function mxfq_heilwort( $s ) { return (bool) preg_match( '~\b(heil\w*|therap\w*|kur\b|krebs\w*|depress\w*|angststörung\w*|schmerz\w*|gegen\s+krankheit\w*|diagnos\w*|medikament\w*|garantiert\w*|beweis\w*)~iu', $s ); }

add_action( 'init', function () {
	register_post_type( 'mx_freq', array( 'labels' => array( 'name' => 'Frequenzen', 'singular_name' => 'Frequenz', 'menu_name' => 'Frequenzen', 'add_new' => 'Neue Frequenz', 'add_new_item' => 'Neue Frequenz', 'edit_item' => 'Frequenz bearbeiten', 'all_items' => 'Alle Frequenzen' ),
		'public' => false, 'show_ui' => true, 'show_in_menu' => true, 'menu_icon' => 'dashicons-format-audio', 'menu_position' => 59, 'supports' => array( 'title', 'excerpt' ), 'capability_type' => 'post', 'capabilities' => array( 'create_posts' => 'manage_options' ), 'map_meta_cap' => true ) );
} );
add_filter( 'manage_mx_freq_posts_columns', function ( $c ) { return array( 'cb' => $c['cb'] ?? '', 'title' => 'Titel', 'mxfq_kat' => 'Kategorie', 'mxfq_von' => 'Von', 'mxfq_herz' => '♥', 'date' => 'Datum' ); } );
add_action( 'manage_mx_freq_posts_custom_column', function ( $col, $id ) {
	if ( 'mxfq_kat' === $col ) { $k = mxfq_kats(); $v = get_post_meta( $id, 'mxfq_kat', true ); echo esc_html( $k[ $v ] ?? '' ); }
	if ( 'mxfq_von' === $col ) { echo 'wir' === get_post_meta( $id, 'mxfq_von', true ) || ! get_post_meta( $id, 'mxfq_uid', true ) ? 'Matrixxer' : esc_html( (string) get_the_author_meta( 'display_name', (int) get_post_meta( $id, 'mxfq_uid', true ) ) ) . ' (Mitglied)'; }
	if ( 'mxfq_herz' === $col ) { echo (int) get_post_meta( $id, 'mxfq_herzen', true ); }
}, 10, 2 );
add_action( 'add_meta_boxes', function () {
	add_meta_box( 'mxfq_box', 'Details', function ( $p ) {
		wp_nonce_field( 'mxfq_box', 'mxfq_n' ); $l = get_post_meta( $p->ID, 'mxfq_link', true ); $k = get_post_meta( $p->ID, 'mxfq_kat', true ); $v = get_post_meta( $p->ID, 'mxfq_von', true ) ?: 'wir';
		echo '<p><label><b>Link</b> (öffentliches Video, https)<br><input type="url" name="mxfq_link" value="' . esc_attr( $l ) . '" style="width:100%"></label></p><p><label><b>Kategorie</b> <select name="mxfq_kat">';
		foreach ( mxfq_kats() as $s => $n ) { echo '<option value="' . esc_attr( $s ) . '"' . selected( $k, $s, false ) . '>' . esc_html( $n ) . '</option>'; }
		echo '</select></label> &nbsp; <label><b>Herkunft</b> <select name="mxfq_von"><option value="wir"' . selected( $v, 'wir', false ) . '>Von Matrixxer</option><option value="mitglied"' . selected( $v, 'mitglied', false ) . '>Von der Community</option></select></label></p>';
		echo '<p class="description">Ein Satz dazu kommt in das Feld „Textauszug“. Zum Freigeben einer Einsendung oben rechts auf „Veröffentlichen“ klicken.</p>';
	}, 'mx_freq', 'normal', 'high' );
} );
add_action( 'save_post_mx_freq', function ( $id ) {
	if ( ! isset( $_POST['mxfq_n'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['mxfq_n'] ) ), 'mxfq_box' ) || ! current_user_can( 'edit_post', $id ) ) { return; }
	update_post_meta( $id, 'mxfq_link', mxfq_link_ok( wp_unslash( $_POST['mxfq_link'] ?? '' ) ) );
	$k = sanitize_key( $_POST['mxfq_kat'] ?? '' ); update_post_meta( $id, 'mxfq_kat', isset( mxfq_kats()[ $k ] ) ? $k : 'sonst' );
	update_post_meta( $id, 'mxfq_von', 'mitglied' === ( $_POST['mxfq_von'] ?? '' ) ? 'mitglied' : 'wir' );
} );
add_action( 'admin_menu', function () {
	add_submenu_page( 'edit.php?post_type=mx_freq', 'Einstellungen', 'Einstellungen', 'manage_options', 'mxfq-einst', function () {
		if ( isset( $_POST['mxfq_s'] ) && check_admin_referer( 'mxfq_s' ) ) { update_option( 'mxfq_aktiv', empty( $_POST['aktiv'] ) ? 0 : 1 ); update_option( 'mxfq_einsenden', empty( $_POST['einsenden'] ) ? 0 : 1 ); echo '<div class="updated"><p>Gespeichert.</p></div>'; }
		echo '<div class="wrap"><h1>Frequenzen: Einstellungen</h1><form method="post">'; wp_nonce_field( 'mxfq_s' );
		echo '<p><label><input type="checkbox" name="aktiv" value="1"' . checked( mxfq_aktiv(), true, false ) . '> Rubrik „Lieblingsfrequenzen“ für alle Mitglieder zeigen (aus = nur du siehst sie als Vorschau)</label></p>';
		echo '<p><label><input type="checkbox" name="einsenden" value="1"' . checked( mxfq_einsenden_an(), true, false ) . '> Mitglieder dürfen eigene Frequenzen einsenden (kommen zuerst zu dir zur Freigabe)</label></p><p><button class="button button-primary" name="mxfq_s" value="1">Speichern</button></p></form></div>';
	} );
} );

// Aktionen (Herz, Einsenden) laufen ueber die normale Seite, wie bei den anderen Modulen
add_action( 'init', function () {
	if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || empty( $_POST['mxfq_fe'] ) || is_admin() || ! is_user_logged_in() ) { return; }
	$uid = get_current_user_id(); $ziel = wp_get_raw_referer() ?: home_url( '/' ); $ziel = remove_query_arg( 'mxfq_m', $ziel );
	if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), 'mxfq' ) ) { wp_safe_redirect( add_query_arg( 'mxfq_m', 'abgelaufen', $ziel ) ); exit; }
	$akt = sanitize_key( $_POST['mxfq_akt'] ?? '' );
	if ( 'herz' === $akt ) {
		$id = (int) ( $_POST['id'] ?? 0 ); $p = $id ? get_post( $id ) : null;
		if ( $p && 'mx_freq' === $p->post_type && 'publish' === $p->post_status ) {
			$mine = (array) get_user_meta( $uid, 'mxfq_herz', true ); $n = (int) get_post_meta( $id, 'mxfq_herzen', true );
			if ( in_array( $id, $mine, true ) ) { $mine = array_values( array_diff( $mine, array( $id ) ) ); $n = max( 0, $n - 1 ); } else { $mine[] = $id; $n++; }
			update_user_meta( $uid, 'mxfq_herz', $mine ); update_post_meta( $id, 'mxfq_herzen', $n );
		}
		wp_safe_redirect( $ziel . '#mxfq-' . $id ); exit;
	}
	if ( 'senden' === $akt ) {
		$m = 'fehler';
		if ( mxfq_einsenden_an() && ! empty( $_POST['ok'] ) && '' === trim( (string) ( $_POST['website'] ?? '' ) ) ) {
			$titel = mb_substr( sanitize_text_field( wp_unslash( $_POST['titel'] ?? '' ) ), 0, 80 ); $satz = mb_substr( sanitize_text_field( wp_unslash( $_POST['satz'] ?? '' ) ), 0, 200 );
			$link = mxfq_link_ok( wp_unslash( $_POST['link'] ?? '' ) ); $kat = sanitize_key( $_POST['kat'] ?? '' ); $kat = isset( mxfq_kats()[ $kat ] ) ? $kat : 'sonst';
			$key = 'mxfq_rate_' . $uid; $n = (int) get_transient( $key );
			if ( $n >= 3 ) { $m = 'zuoft'; }
			elseif ( '' === $titel || '' === $satz || '' === $link ) { $m = 'link'; }
			elseif ( mxfq_heilwort( $titel . ' ' . $satz ) ) { $m = 'heil'; }
			else {
				$id = wp_insert_post( array( 'post_type' => 'mx_freq', 'post_status' => 'pending', 'post_title' => $titel, 'post_excerpt' => $satz, 'post_author' => $uid ) );
				if ( $id && ! is_wp_error( $id ) ) {
					update_post_meta( $id, 'mxfq_link', $link ); update_post_meta( $id, 'mxfq_kat', $kat ); update_post_meta( $id, 'mxfq_von', 'mitglied' ); update_post_meta( $id, 'mxfq_uid', $uid );
					set_transient( $key, $n + 1, DAY_IN_SECONDS ); $m = 'ok';
					wp_mail( function_exists( 'mxsp_empfaenger' ) ? mxsp_empfaenger() : get_option( 'admin_email' ), 'Neue Frequenz zur Freigabe: ' . $titel, "Titel: $titel\nLink: $link\nSatz: $satz\n\nFreigeben unter: " . admin_url( 'edit.php?post_status=pending&post_type=mx_freq' ) );
				}
			}
		}
		wp_safe_redirect( add_query_arg( 'mxfq_m', $m, $ziel ) . '#mxfq-form' ); exit;
	}
}, 1 );

function mxfq_url( $a = array() ) {
	if ( ! empty( $GLOBALS['mxfq_public'] ) && function_exists( 'mxmd_basis_url' ) ) { return add_query_arg( array_merge( array( 'teil' => 'frequenzen' ), $a ), mxmd_basis_url() ); }
	return mxco_url( array_merge( array( 'ansicht' => 'frequenzen' ), $a ) );
}
function mxfq_html( $uid ) {
	$kats = mxfq_kats(); $fk = isset( $_GET['kat'] ) ? sanitize_key( wp_unslash( $_GET['kat'] ) ) : ''; if ( ! isset( $kats[ $fk ] ) ) { $fk = ''; }
	$css = '<style>.mxfq-chips{display:flex;flex-wrap:wrap;gap:8px;margin:0 0 14px}.mxfq-chips a{padding:7px 14px;border-radius:99px;background:rgba(124,77,255,.12);color:inherit;text-decoration:none;font-size:14px}.mxfq-chips a.an{background:#6a3df0;color:#fff}'
		. '.mxfq-k{display:flex;gap:14px;align-items:center;justify-content:space-between;flex-wrap:wrap}.mxfq-k h3{margin:0 0 4px}.mxfq-k .von{font-size:12px;opacity:.7}.mxfq-akt{display:flex;gap:8px;align-items:center}.mxfq-herz{border:0;background:rgba(124,77,255,.12);border-radius:99px;padding:8px 14px;cursor:pointer;font-size:15px;color:inherit}.mxfq-herz.an{background:#ffe3ec}'
		. '.mxfq-form input[type=text],.mxfq-form input[type=url],.mxfq-form select{width:100%;margin:4px 0 10px;padding:9px;border-radius:10px;border:1px solid rgba(0,0,0,.2)}.mxfq-hp{position:absolute;left:-9999px}</style>';
	$h = $css . '<div class="mxk-card"><h3>Unsere Lieblingsfrequenzen</h3><p>Töne und Klänge zum Entspannen und Ausprobieren, zum Beispiel für Delta, Theta, Zirbeldrüse oder luzides Träumen. Die Links führen zu öffentlichen Videos.</p>'
		. '<p class="mxk-small"><b>Bitte beachte:</b> Das sind Anregungen, keine Therapie und keine Heilversprechen. Höre sie nicht beim Autofahren und nur in Ruhe. Wenn es dir nicht guttut, hör einfach auf.</p></div>';
	$m = isset( $_GET['mxfq_m'] ) ? sanitize_key( wp_unslash( $_GET['mxfq_m'] ) ) : '';
	$meld = array( 'ok' => 'Danke! Wir schauen es uns an und schalten es frei.', 'zuoft' => 'Für heute hast du schon genug eingesendet. Morgen gern wieder.', 'link' => 'Bitte Titel, einen Satz und einen Link zu einem öffentlichen Video (YouTube, Vimeo oder SoundCloud) angeben.', 'heil' => 'Bitte ohne Heil- oder Gesundheitsversprechen formulieren, zum Beispiel „fühlt sich für mich entspannend an“.', 'abgelaufen' => 'Die Seite war zu lange offen. Bitte lade sie neu.', 'fehler' => 'Das hat nicht geklappt. Bitte versuche es noch einmal.' );
	if ( isset( $meld[ $m ] ) ) { $h .= '<div class="mxk-card"><p style="margin:0"><b>' . esc_html( $meld[ $m ] ) . '</b></p></div>'; }
	$h .= '<div class="mxfq-chips"><a href="' . esc_url( mxfq_url() ) . '" class="' . ( '' === $fk ? 'an' : '' ) . '">Alle</a>';
	foreach ( $kats as $s => $n ) { $h .= '<a href="' . esc_url( mxfq_url( array( 'kat' => $s ) ) ) . '" class="' . ( $s === $fk ? 'an' : '' ) . '">' . esc_html( $n ) . '</a>'; }
	$h .= '</div>';
	$args = array( 'post_type' => 'mx_freq', 'post_status' => 'publish', 'posts_per_page' => 100, 'meta_key' => 'mxfq_herzen', 'orderby' => array( 'date' => 'DESC' ), 'no_found_rows' => true );
	unset( $args['meta_key'] ); if ( $fk ) { $args['meta_query'] = array( array( 'key' => 'mxfq_kat', 'value' => $fk ) ); }
	$q = get_posts( $args ); $mine = (array) get_user_meta( $uid, 'mxfq_herz', true ); $n = wp_create_nonce( 'mxfq' );
	if ( ! $q ) { $h .= '<div class="mxk-card"><p class="mxk-small" style="margin:0">Hier kommen bald die ersten Frequenzen. Schau bald wieder vorbei.</p></div>'; }
	foreach ( $q as $p ) {
		$l = get_post_meta( $p->ID, 'mxfq_link', true ); $c = (int) get_post_meta( $p->ID, 'mxfq_herzen', true ); $an = in_array( $p->ID, $mine, true ); $kn = $kats[ get_post_meta( $p->ID, 'mxfq_kat', true ) ] ?? '';
		$von = 'mitglied' === get_post_meta( $p->ID, 'mxfq_von', true ) ? 'Von der Community' : 'Von Matrixxer'; $mp3 = $l && (bool) preg_match( '~\.mp3$~i', (string) wp_parse_url( $l, PHP_URL_PATH ) );
		$h .= '<div class="mxk-card mxfq-k" id="mxfq-' . (int) $p->ID . '"><div><h3>' . esc_html( $p->post_title ) . '</h3><p class="mxk-small" style="margin:0">' . esc_html( $p->post_excerpt ) . '</p><span class="von">' . esc_html( $kn . ' · ' . $von ) . '</span></div><div class="mxfq-akt">'
			. ( $l && ! $mp3 ? '<a class="mxk-btn" href="' . esc_url( $l ) . '" target="_blank" rel="noopener nofollow ugc">Anhören</a>' : '' )
			. ( ! is_user_logged_in() ? '<span class="mxfq-herz">🤍 ' . $c . '</span></div>' . ( $mp3 ? '<audio controls preload="none" style="width:100%;flex-basis:100%" src="' . esc_url( $l ) . '"></audio>' : '' ) . '</div>' : '<form method="post" style="margin:0"><input type="hidden" name="mxfq_fe" value="1"><input type="hidden" name="mxfq_akt" value="herz"><input type="hidden" name="id" value="' . (int) $p->ID . '"><input type="hidden" name="_wpnonce" value="' . esc_attr( $n ) . '"><button class="mxfq-herz' . ( $an ? ' an' : '' ) . '" title="Gefällt mir">' . ( $an ? '❤️' : '🤍' ) . ' ' . $c . '</button></form></div>' . ( $mp3 ? '<audio controls preload="none" style="width:100%;flex-basis:100%" src="' . esc_url( $l ) . '"></audio>' : '' ) . '</div>' );
	}
	if ( mxfq_einsenden_an() && is_user_logged_in() ) {
		$h .= '<div class="mxk-card mxfq-form" id="mxfq-form"><h3>Deine Lieblingsfrequenz teilen</h3><p class="mxk-small">Wir schauen jede Einsendung an, bevor sie erscheint.</p><form method="post"><input type="hidden" name="mxfq_fe" value="1"><input type="hidden" name="mxfq_akt" value="senden"><input type="hidden" name="_wpnonce" value="' . esc_attr( $n ) . '">'
			. '<label>Titel<input type="text" name="titel" maxlength="80" required></label><label>Link zu einem öffentlichen Video (YouTube, Vimeo, SoundCloud)<input type="url" name="link" placeholder="https://" required></label>'
			. '<label>Ein Satz dazu (ohne Heil- oder Gesundheitsversprechen)<input type="text" name="satz" maxlength="200" required></label><label>Kategorie<select name="kat">';
		foreach ( $kats as $s => $nn ) { $h .= '<option value="' . esc_attr( $s ) . '">' . esc_html( $nn ) . '</option>'; }
		$h .= '</select></label><div class="mxfq-hp"><input type="text" name="website" tabindex="-1" autocomplete="off"></div><p class="mxk-small"><label><input type="checkbox" name="ok" value="1" required> Das Video ist öffentlich zugänglich, ich habe das Recht, es zu teilen, und es enthält keine Gesundheitsversprechen.</label></p><button class="mxk-btn">Einsenden</button></form></div>';
	}
	return $h;
}
// Frequenzen liegen in der Mediathek (drei Kacheln). Direkte Links ?ansicht=frequenzen bleiben gültig.
add_filter( 'mxco_ansicht', function ( $x, $ans, $uid ) { return 'frequenzen' === $ans && ( mxfq_aktiv() || current_user_can( 'manage_options' ) ) ? mxfq_html( $uid ) : $x; }, 10, 3 );

// Erste eigene Frequenz einmalig anlegen (Luzides Träumen, Gehirnkicker)
add_action( 'init', function () {
	if ( get_option( 'mxfq_seed1' ) || ! post_type_exists( 'mx_freq' ) ) { return; }
	update_option( 'mxfq_seed1', 1 );
	$id = wp_insert_post( array( 'post_type' => 'mx_freq', 'post_status' => 'publish', 'post_title' => 'Klartraum-Frequenz von Gehirnkicker', 'post_excerpt' => 'Ein ruhiger Klang zum Einschlafen und Ausprobieren, wenn du luzides Träumen üben möchtest. Am besten mit Kopfhörern.' ) );
	if ( $id && ! is_wp_error( $id ) ) { update_post_meta( $id, 'mxfq_link', 'https://gehirnkicker.de/Gehirnkicker_Klartraeumen-320kb.mp3' ); update_post_meta( $id, 'mxfq_kat', 'luzid' ); update_post_meta( $id, 'mxfq_von', 'wir' ); }
}, 20 );
