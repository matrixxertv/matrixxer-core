<?php
/**
 * Matrixxer Core: Austausch (Praefix mxax_). Freie Beitraege mit Thema und Antworten
 * als vierter Reiter bei "Beitraege" (Meine Woche, Mein Journal, BaseCamp-Beitraege, Austausch).
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function mxax_t( $n ) { global $wpdb; return $wpdb->prefix . 'mxax_' . $n; }
function mxax_themen() { return array( 'traum' => 'Träume & Astral', 'aspekt' => 'Selbsterkenntnis', 'erlebt' => 'Matrix & Realität', 'sonst' => 'Fragen & Sonstiges' ); }
// Themen zusammengelegt (18. Nov 2026): Klarträume und Astralreisen gehören zu "Träume & Astral", Erfolge zu "Selbsterkenntnis", Fragen sowie Meditation und Atmen zu "Fragen & Sonstiges". Vorhandene Beiträge ziehen einmalig mit um.
function mxax_themen_umzug() {
	global $wpdb;
	$wpdb->query( 'UPDATE ' . mxax_t( 'post' ) . " SET thema='traum' WHERE thema IN ('klartraum','astral')" );
	$wpdb->query( 'UPDATE ' . mxax_t( 'post' ) . " SET thema='sonst' WHERE thema IN ('meditation','frage')" );
	$wpdb->query( 'UPDATE ' . mxax_t( 'post' ) . " SET thema='aspekt' WHERE thema='erfolg'" );
}
add_action( 'init', function () { if ( get_option( 'mxax_db' ) !== '2' || get_option( 'mxax_th' ) === '3' ) { return; } mxax_themen_umzug(); update_option( 'mxax_th', '3', false ); }, 9 );
function mxax_url( $a = array() ) { return mxco_url( array( 'ansicht' => 'austausch' ) + $a ); }

add_action( 'init', function () {
	if ( get_option( 'mxax_db' ) === '2' ) { return; }
	global $wpdb; require_once ABSPATH . 'wp-admin/includes/upgrade.php'; $c = $wpdb->get_charset_collate();
	dbDelta( 'CREATE TABLE ' . mxax_t( 'post' ) . " (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		user_id bigint(20) unsigned NOT NULL,
		thema varchar(20) NOT NULL DEFAULT 'sonst',
		text text NOT NULL,
		gemeldet tinyint(1) NOT NULL DEFAULT 0,
		datum datetime NOT NULL,
		geloescht datetime DEFAULT NULL,
		bearbeitet datetime DEFAULT NULL,
		PRIMARY KEY  (id),
		KEY thema_datum (thema,datum)
	) $c;" );
	dbDelta( 'CREATE TABLE ' . mxax_t( 'antw' ) . " (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		post_id bigint(20) unsigned NOT NULL,
		user_id bigint(20) unsigned NOT NULL,
		text text NOT NULL,
		datum datetime NOT NULL,
		geloescht datetime DEFAULT NULL,
		bearbeitet datetime DEFAULT NULL,
		PRIMARY KEY  (id),
		KEY post (post_id)
	) $c;" );
	update_option( 'mxax_db', '2', false );
}, 7 );

// Papierkorb: gelöschte Beiträge und Antworten bleiben 30 Tage erhalten, dann werden sie endgültig entfernt
add_action( 'init', function () { if ( ! wp_next_scheduled( 'mxax_aufraeumen' ) ) { wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'mxax_aufraeumen' ); } } );
add_action( 'mxax_aufraeumen', function () {
	global $wpdb; if ( get_option( 'mxax_db' ) !== '2' ) { return; }
	$grenze = gmdate( 'Y-m-d H:i:s', current_time( 'timestamp' ) - 30 * DAY_IN_SECONDS );
	$ids = $wpdb->get_col( $wpdb->prepare( 'SELECT id FROM ' . mxax_t( 'post' ) . ' WHERE geloescht IS NOT NULL AND geloescht<%s', $grenze ) );
	if ( $ids ) { $in = implode( ',', array_map( 'intval', $ids ) ); $wpdb->query( 'DELETE FROM ' . mxax_t( 'antw' ) . " WHERE post_id IN ($in)" ); $wpdb->query( 'DELETE FROM ' . mxax_t( 'post' ) . " WHERE id IN ($in)" ); }
	$wpdb->query( $wpdb->prepare( 'DELETE FROM ' . mxax_t( 'antw' ) . ' WHERE geloescht IS NOT NULL AND geloescht<%s', $grenze ) );
} );

add_filter( 'mxco_neueste_items', function ( $items, $uid ) {
	global $wpdb; $th = mxax_themen();
	foreach ( (array) $wpdb->get_results( 'SELECT * FROM ' . mxax_t( 'post' ) . ' WHERE geloescht IS NULL ORDER BY datum DESC LIMIT 3' ) as $e ) {
		$items[] = array( 'ts' => strtotime( $e->datum ), 'name' => (int) $e->user_id === $uid ? 'Du' : ( function_exists( 'mxer_ist_anon' ) && mxer_ist_anon( $e->id ) ? 'Anonym' : mxco_name( $e->user_id ) ), 'quelle' => 'austausch', 'label' => $th[ $e->thema ] ?? 'Sonstiges', 'text' => (string) $e->text, 'url' => mxax_url() . '#p' . (int) $e->id, 'btn' => 'Lesen und antworten' );
	}
	return $items;
}, 10, 2 );
add_filter( 'mxco_panes_namen', function ( $n ) { $n['austausch'] = 'Austausch'; return $n; } );
add_filter( 'mxco_pane_inhalt', function ( $h, $k, $uid ) { return 'austausch' === $k ? mxax_html( $uid ) : $h; }, 10, 3 );

function mxax_text( $key, $max ) {
	$t = isset( $_POST[ $key ] ) ? sanitize_textarea_field( wp_unslash( $_POST[ $key ] ) ) : '';
	$t = trim( $t );
	return function_exists( 'mb_substr' ) ? mb_substr( $t, 0, $max ) : substr( $t, 0, $max );
}
add_action( 'admin_post_mxax_act', function () {
	mxco_need_login(); check_admin_referer( 'mxax_act' ); global $wpdb;
	$uid = get_current_user_id(); $do = sanitize_key( $_POST['do'] ?? '' ); $admin = current_user_can( 'manage_options' );
	$th = sanitize_key( $_POST['thema'] ?? '' ); $keep = isset( mxax_themen()[ $th ] ) ? array( 'thema' => $th ) : array();
	$back = function ( $m = '', $anker = '' ) use ( $keep ) { wp_safe_redirect( mxax_url( $keep + ( $m ? array( 'ameld' => $m ) : array() ) ) . $anker ); exit; };
	if ( 'neu' === $do ) {
		$t = mxax_text( 'text', 2000 ); $nt = sanitize_key( $_POST['neuthema'] ?? 'sonst' ); if ( ! isset( mxax_themen()[ $nt ] ) ) { $nt = 'sonst'; }
		if ( '' === $t ) { $back( 'leer' ); }
		if ( ! mxco_limit( $uid, 20 ) ) { $back( 'zuviel' ); }
		$wpdb->insert( mxax_t( 'post' ), array( 'user_id' => $uid, 'thema' => $nt, 'text' => $t, 'datum' => current_time( 'mysql' ) ) );
		wp_safe_redirect( mxax_url( array( 'ameld' => 'ok' ) ) . '#mxax' ); exit;
	}
	$id = (int) ( $_POST['id'] ?? 0 );
	if ( 'antwort' === $do ) {
		$t = mxax_text( 'text', 1000 ); if ( '' === $t || ! $id ) { $back( 'leer', '#mxax' ); }
		if ( ! mxco_limit( $uid, 40 ) ) { $back( 'zuviel', '#mxax' ); }
		$own = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT user_id FROM ' . mxax_t( 'post' ) . ' WHERE id=%d AND geloescht IS NULL', $id ) );
		if ( $own ) { $wpdb->insert( mxax_t( 'antw' ), array( 'post_id' => $id, 'user_id' => $uid, 'text' => $t, 'datum' => current_time( 'mysql' ) ) ); if ( function_exists( 'mxco_antwort_mail' ) ) { mxco_antwort_mail( $own, $uid, 'a' . $id, $t, mxax_url() . '#p' . $id ); } }
		$back( 'ok', '#p' . $id );
	}
	if ( 'loeschen' === $do && $id ) {
		$own = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT user_id FROM ' . mxax_t( 'post' ) . ' WHERE id=%d', $id ) );
		if ( $admin || ( $own && $own === $uid ) ) { $wpdb->update( mxax_t( 'post' ), array( 'geloescht' => current_time( 'mysql' ) ), array( 'id' => $id ) ); $back( 'geloescht', '#mxax' ); }
		$back( '', '#mxax' );
	}
	if ( 'aloeschen' === $do && $id ) {
		$r = $wpdb->get_row( $wpdb->prepare( 'SELECT user_id, post_id FROM ' . mxax_t( 'antw' ) . ' WHERE id=%d', $id ) );
		if ( $r && ( $admin || (int) $r->user_id === $uid ) ) { $wpdb->update( mxax_t( 'antw' ), array( 'geloescht' => current_time( 'mysql' ) ), array( 'id' => $id ) ); $back( 'geloescht', '#p' . (int) $r->post_id ); }
		$back( '', $r ? '#p' . (int) $r->post_id : '' );
	}
	if ( 'bearb' === $do && $id ) { // eigenen Beitrag bearbeiten
		$r = $wpdb->get_row( $wpdb->prepare( 'SELECT user_id FROM ' . mxax_t( 'post' ) . ' WHERE id=%d AND geloescht IS NULL', $id ) ); $t = mxax_text( 'text', 2000 );
		if ( $r && (int) $r->user_id === $uid ) {
			if ( '' === $t ) { $back( 'leer', '#p' . $id ); }
			$nt = sanitize_key( $_POST['neuthema'] ?? '' ); $d = array( 'text' => $t, 'bearbeitet' => current_time( 'mysql' ) ); if ( isset( mxax_themen()[ $nt ] ) ) { $d['thema'] = $nt; }
			$wpdb->update( mxax_t( 'post' ), $d, array( 'id' => $id ) ); $back( 'ok', '#p' . $id );
		}
		$back( '', '#p' . $id );
	}
	if ( 'abearb' === $do && $id ) { // eigene Antwort bearbeiten
		$r = $wpdb->get_row( $wpdb->prepare( 'SELECT user_id, post_id FROM ' . mxax_t( 'antw' ) . ' WHERE id=%d AND geloescht IS NULL', $id ) ); $t = mxax_text( 'text', 1000 );
		if ( $r && (int) $r->user_id === $uid ) {
			if ( '' === $t ) { $back( 'leer', '#p' . (int) $r->post_id ); }
			$wpdb->update( mxax_t( 'antw' ), array( 'text' => $t, 'bearbeitet' => current_time( 'mysql' ) ), array( 'id' => $id ) ); $back( 'ok', '#p' . (int) $r->post_id );
		}
		$back( '', $r ? '#p' . (int) $r->post_id : '' );
	}
	if ( 'wieder' === $do && $id && $admin ) { // aus dem Papierkorb zurückholen
		$k = 'a' === sanitize_key( $_POST['art'] ?? '' ) ? 'antw' : 'post';
		$wpdb->query( $wpdb->prepare( 'UPDATE ' . mxax_t( $k ) . ' SET geloescht=NULL WHERE id=%d', $id ) );
		$back( 'wieder', '#mxax' );
	}
	if ( 'melden' === $do && $id ) {
		$wpdb->update( mxax_t( 'post' ), array( 'gemeldet' => 1 ), array( 'id' => $id ) );
		if ( ! get_transient( 'mxax_mail' ) ) { set_transient( 'mxax_mail', 1, HOUR_IN_SECONDS ); wp_mail( get_option( 'admin_email' ), 'Beitrag im Austausch gemeldet', "Ein Mitglied hat einen Beitrag im Austausch gemeldet:\n" . mxax_url() . '#p' . $id ); }
		$back( 'gemeldet', '#p' . $id );
	}
	if ( 'frei' === $do && $id && $admin ) { $wpdb->update( mxax_t( 'post' ), array( 'gemeldet' => 0 ), array( 'id' => $id ) ); }
	$back( '', '#p' . $id );
} );

function mxax_form( $do, $felder, $btn, $cls = 'mxk-btn mxk-btn2 mxco-sm', $frage = '' ) {
	$h = '<form class="mxco-mini"' . ( '' !== $frage ? ' onsubmit="return confirm(' . esc_attr( wp_json_encode( $frage ) ) . ')"' : '' ) . ' method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxax_act"><input type="hidden" name="do" value="' . esc_attr( $do ) . '">' . wp_nonce_field( 'mxax_act', '_wpnonce', true, false );
	foreach ( $felder as $k => $v ) { $h .= '<input type="hidden" name="' . esc_attr( $k ) . '" value="' . esc_attr( $v ) . '">'; }
	return $h . '<button class="' . esc_attr( $cls ) . '">' . esc_html( $btn ) . '</button></form>';
}
function mxax_edit( $do, $id, $text, $max, $keep, $thema = null ) {
	$h = '<details class="mxax-ed"><summary class="mxk-btn mxk-btn2 mxco-sm">Bearbeiten</summary><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxax_act"><input type="hidden" name="do" value="' . esc_attr( $do ) . '"><input type="hidden" name="id" value="' . (int) $id . '">' . wp_nonce_field( 'mxax_act', '_wpnonce', true, false );
	foreach ( $keep as $k => $v ) { $h .= '<input type="hidden" name="' . esc_attr( $k ) . '" value="' . esc_attr( $v ) . '">'; }
	if ( null !== $thema ) { $h .= '<label class="mxk-small">Thema <select name="neuthema">'; foreach ( mxax_themen() as $k => $n ) { $h .= '<option value="' . esc_attr( $k ) . '"' . selected( $thema, $k, false ) . '>' . esc_html( $n ) . '</option>'; } $h .= '</select></label>'; }
	return $h . '<textarea name="text" rows="4" maxlength="' . (int) $max . '" required>' . esc_textarea( $text ) . '</textarea><button class="mxk-btn">Änderung speichern</button></form></details>';
}
function mxax_papierkorb() {
	global $wpdb; $th = mxax_themen();
	$p = (array) $wpdb->get_results( 'SELECT * FROM ' . mxax_t( 'post' ) . ' WHERE geloescht IS NOT NULL ORDER BY geloescht DESC LIMIT 30' );
	$a = (array) $wpdb->get_results( 'SELECT a.* FROM ' . mxax_t( 'antw' ) . ' a JOIN ' . mxax_t( 'post' ) . ' p ON p.id=a.post_id WHERE a.geloescht IS NOT NULL AND p.geloescht IS NULL ORDER BY a.geloescht DESC LIMIT 30' );
	$n = count( $p ) + count( $a ); if ( ! $n ) { return ''; }
	$kz = function ( $t ) { $t = wp_strip_all_tags( (string) $t ); return function_exists( 'mb_substr' ) ? mb_substr( $t, 0, 140 ) . ( mb_strlen( $t ) > 140 ? ' …' : '' ) : substr( $t, 0, 140 ); };
	$h = '<details class="mxk-card mxax-trash"><summary><b>🗑 Papierkorb (' . (int) $n . ')</b> <span class="mxk-small">· Nur für dich sichtbar, nach 30 Tagen endgültig weg</span></summary>';
	foreach ( $p as $e ) { $h .= '<div class="mxax-tr"><div class="mxco-meta"><b>Beitrag von ' . esc_html( mxco_name( $e->user_id ) ) . '</b> · ' . esc_html( $th[ $e->thema ] ?? '' ) . ' · gelöscht ' . esc_html( date_i18n( 'j. F, H:i', strtotime( $e->geloescht ) ) ) . '</div><p>' . esc_html( $kz( $e->text ) ) . '</p>' . mxax_form( 'wieder', array( 'id' => (int) $e->id, 'art' => 'p' ), 'Wiederherstellen', 'mxk-btn mxco-sm' ) . '</div>'; }
	foreach ( $a as $e ) { $h .= '<div class="mxax-tr"><div class="mxco-meta"><b>Antwort von ' . esc_html( mxco_name( $e->user_id ) ) . '</b> · gelöscht ' . esc_html( date_i18n( 'j. F, H:i', strtotime( $e->geloescht ) ) ) . '</div><p>' . esc_html( $kz( $e->text ) ) . '</p>' . mxax_form( 'wieder', array( 'id' => (int) $e->id, 'art' => 'a' ), 'Wiederherstellen', 'mxk-btn mxco-sm' ) . '</div>'; }
	return $h . '</details>';
}
function mxax_css() {
	return '<style>.mxax-k{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin:0 0 10px}.mxax-k label{display:block;padding:10px 12px 6px;border-radius:16px;background:#fff;border:1px solid #e3defa;font-size:12px;font-weight:700;color:#6a3df0}.mxax-k select{display:block;width:100%;border:0!important;background:transparent!important;font-size:17px!important;font-weight:700;color:#14112b;padding:6px 0!important;margin:0!important;box-shadow:none!important}'
		. '.mxax textarea{display:block;width:100%!important;max-width:none!important;box-sizing:border-box;padding:12px;border-radius:12px;border:1px solid #b9a6f5;font:inherit;font-size:16px;margin:0 0 10px}'
		. '.mxax-p{margin:0 0 14px}.mxax-th{display:inline-block;padding:3px 10px;border-radius:999px;background:#efe9ff;color:#4b2fd0;font-size:12px;font-weight:700;margin-left:6px}.mxax-m{border-left:4px solid #e0a93a}.mxax-ak{display:flex;gap:8px;flex-wrap:wrap;margin-top:8px;align-items:flex-start}.mxax-ed{margin:0}.mxax-ed summary{display:inline-block;cursor:pointer;list-style:none;padding:7px 14px;border-radius:999px;border:1px solid #cfc3f5;background:#fff;color:#4b2fd0;font-size:13px;font-weight:700;line-height:1.2}.mxax-ed summary::-webkit-details-marker{display:none}.mxax-ed form{margin:8px 0 0;min-width:min(520px,80vw)}.mxax-tr{padding:10px 0;border-top:1px solid #e3defa}.mxax-trash summary{cursor:pointer}.mxax-be{font-size:12px;color:#6b6585;margin-left:6px}.mxax-ak form{margin:0}'
		. '@media(max-width:560px){.mxax-k{grid-template-columns:1fr}}</style>';
}
function mxax_html( $uid ) {
	if ( function_exists( 'mxtk_html' ) ) { return mxtk_html( $uid ); } // neue Ansicht (modules/116-talk.php); das hier darunter bleibt als Ersatz, falls das Modul aus ist
	global $wpdb; $admin = current_user_can( 'manage_options' ); $themen = mxax_themen();
	$f = isset( $_GET['thema'] ) ? sanitize_key( wp_unslash( $_GET['thema'] ) ) : ''; $w52 = ( 'woche52' === $f && function_exists( 'mxfd_feed52' ) ); if ( ! isset( $themen[ $f ] ) ) { $f = ''; }
	$msg = array( 'leer' => 'Bitte schreibe zuerst etwas.', 'zuviel' => 'Das waren gerade sehr viele Beiträge. Bitte versuche es später noch einmal.', 'ok' => 'Gespeichert.', 'gemeldet' => 'Danke, wir schauen uns den Beitrag an.', 'geloescht' => 'Gelöscht. Falls das ein Versehen war, kann die Administratorin es 30 Tage lang wiederherstellen.', 'wieder' => 'Wiederhergestellt.' );
	$am = isset( $_GET['ameld'] ) ? sanitize_key( wp_unslash( $_GET['ameld'] ) ) : '';
	$h = mxax_css() . '<div class="mxax" id="mxax">' . ( isset( $msg[ $am ] ) ? '<p class="' . ( in_array( $am, array( 'leer', 'zuviel' ), true ) ? 'mxk-fehler' : 'mxk-msg' ) . '">' . esc_html( $msg[ $am ] ) . '</p>' : '' );
	if ( $admin ) { $h .= mxax_papierkorb(); }
	$o = ''; foreach ( $themen as $k => $n ) { $o .= '<option value="' . esc_attr( $k ) . '">' . esc_html( $n ) . '</option>'; }
	$h .= '<details class="mxk-card mxlk-nf"' . ( isset( $_GET['neu'] ) ? ' open' : '' ) . '><summary style="cursor:pointer;font-weight:800;font-size:17px">✍ Neuen Beitrag schreiben</summary><p class="mxk-small" style="margin-top:8px">Frag etwas, erzähl von einem Erlebnis oder teile, was dir gerade hilft. Alle im BaseCamp können lesen und antworten. Bitte bleib freundlich.</p>'
		. '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxax_act"><input type="hidden" name="do" value="neu">' . wp_nonce_field( 'mxax_act', '_wpnonce', true, false )
		. '<div class="mxax-k"><label>Thema<select name="neuthema">' . $o . '</select></label></div><textarea name="text" rows="4" maxlength="2000" placeholder="Was möchtest du teilen oder fragen?" required></textarea><button class="mxk-btn">Veröffentlichen</button></form></details>';
	if ( function_exists( 'mxlk_themen_reihe' ) ) { $h .= mxlk_themen_reihe( $w52 ? 'woche52' : $f, $uid ); }
	if ( $w52 ) { $ws = function_exists( 'mxco_weeks' ) ? mxco_weeks() : array(); return $h . mxfd_feed52( $uid, $ws, count( (array) mxco_stand( $uid ) ) ) . '</div>'; }
	if ( function_exists( 'mxem_karte' ) ) { $h .= mxem_karte( 'austausch' ); }
	// "Alle Themen": ein gemeinsamer Feed aus Austausch und 52 Wochen (früher der Reiter "Alles")
	if ( '' === $f && function_exists( 'mxfd_alles' ) ) { return $h . mxfd_alles( $uid, false ) . '</div>'; }
	if ( $f ) { $h .= '<div class="mxfd-kopf" style="margin:0 0 12px"><h3 style="margin:0 0 2px;font-size:22px">' . esc_html( $themen[ $f ] ) . '</h3><p style="margin:0;font-size:14px;color:#6a6585">Beiträge zu diesem Thema, neueste zuerst</p></div>'; }
	$n = max( 1, min( 10, (int) ( $_GET['aseite'] ?? 1 ) ) ); $per = 10;
	$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . mxax_t( 'post' ) . ( $f ? ' WHERE geloescht IS NULL AND thema=%s' : ' WHERE geloescht IS NULL AND %s=%s' ) . ' ORDER BY datum DESC LIMIT %d', $f ? array( $f, $per * $n + 1 ) : array( '1', '1', $per * $n + 1 ) ) );
	$more = count( $rows ) > $per * $n; $rows = array_slice( $rows, 0, $per * $n ); $lk = function_exists( 'mxlk_btn' );
	$neu_s = array(); if ( $lk ) { foreach ( $rows as $e0 ) { $neu_s[ (int) $e0->id ] = mxlk_ist_neu_a( $e0, $e0->thema, $uid ); } mxlk_markiere( 'a', $f ? array( $f ) : array_keys( $themen ) ); }
	if ( ! $rows ) { return $h . '<div class="mxk-card"><p>Noch nichts hier. Sei die oder der Erste!</p></div></div>'; }
	$ids = array_map( function ( $r ) { return (int) $r->id; }, $rows ); $by = array();
	foreach ( (array) $wpdb->get_results( 'SELECT * FROM ' . mxax_t( 'antw' ) . ' WHERE geloescht IS NULL AND post_id IN (' . implode( ',', $ids ) . ') ORDER BY datum ASC' ) as $a ) { $by[ $a->post_id ][] = $a; }
	$keep = $f ? array( 'thema' => $f ) : array();
	foreach ( $rows as $e ) {
		$mine = (int) $e->user_id === $uid;
		$h .= '<div class="mxk-card mxax-p' . ( $e->gemeldet && $admin ? ' mxax-m' : '' ) . '" id="p' . (int) $e->id . '"><div class="mxco-meta"><b>' . esc_html( $mine ? 'Du' : ( function_exists( 'mxer_ist_anon' ) && mxer_ist_anon( $e->id ) ? 'Anonym' : mxco_name( $e->user_id ) ) ) . '</b> · ' . esc_html( date_i18n( 'j. F', strtotime( $e->datum ) ) ) . ( $e->bearbeitet ? '<span class="mxax-be">(bearbeitet)</span>' : '' ) . '<span class="mxax-th">' . esc_html( $themen[ $e->thema ] ?? 'Sonstiges' ) . '</span>' . ( ! empty( $neu_s[ (int) $e->id ] ) ? mxlk_neu_label( 1 ) : '' ) . ( $e->gemeldet && $admin ? ' <b>⚠ gemeldet</b>' : '' ) . '</div><p>' . mxco_fmt_text( $e->text ) . '</p>' . ( $lk ? mxlk_btn( 'ap', $e->id, $e->user_id, $uid ) : '' );
		foreach ( (array) ( $by[ $e->id ] ?? array() ) as $a ) {
			$h .= '<div class="mxco-reply"><div class="mxco-meta"><b>' . esc_html( (int) $a->user_id === $uid ? 'Du' : ( function_exists( 'mxer_ist_anon' ) && (int) $a->user_id === (int) $e->user_id && mxer_ist_anon( $e->id ) ? 'Anonym' : mxco_name( $a->user_id ) ) ) . '</b> · ' . esc_html( date_i18n( 'j. F', strtotime( $a->datum ) ) ) . ( $a->bearbeitet ? '<span class="mxax-be">(bearbeitet)</span>' : '' ) . ( $lk && mxlk_ist_neu_a( $a, $e->thema, $uid ) ? mxlk_neu_label( 1 ) : '' ) . '</div><p>' . mxco_fmt_text( $a->text ) . '</p>' . ( $lk ? mxlk_btn( 'aa', $a->id, $a->user_id, $uid ) : '' ) . '<div class="mxax-ak">' . ( (int) $a->user_id === $uid ? mxax_edit( 'abearb', $a->id, $a->text, 1000, $keep ) : '' ) . ( ( (int) $a->user_id === $uid || $admin ) ? mxax_form( 'aloeschen', array( 'id' => (int) $a->id ) + $keep, 'Antwort löschen', 'mxk-btn mxk-btn2 mxco-sm', 'Diese Antwort wirklich löschen?' ) : '' ) . '</div></div>';
		}
		$h .= '<details class="mxco-antwort"><summary>Antworten</summary><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxax_act"><input type="hidden" name="do" value="antwort"><input type="hidden" name="id" value="' . (int) $e->id . '">' . wp_nonce_field( 'mxax_act', '_wpnonce', true, false ) . ( $f ? '<input type="hidden" name="thema" value="' . esc_attr( $f ) . '">' : '' ) . '<textarea name="text" rows="3" maxlength="1000" required></textarea><button class="mxk-btn mxk-btn2">Antwort senden</button></form></details>';
		$h .= '<div class="mxax-ak">';
		if ( $mine ) { $h .= mxax_edit( 'bearb', $e->id, $e->text, 2000, $keep, $e->thema ); }
		if ( $mine || $admin ) { $h .= mxax_form( 'loeschen', array( 'id' => (int) $e->id ) + $keep, 'Beitrag löschen', 'mxk-btn mxk-btn2 mxco-sm', 'Diesen Beitrag wirklich löschen? Alle Antworten darunter verschwinden dann auch.' ); }
		if ( ! $mine ) { $h .= mxax_form( 'melden', array( 'id' => (int) $e->id ) + $keep, 'Melden' ); }
		if ( $admin && $e->gemeldet ) { $h .= mxax_form( 'frei', array( 'id' => (int) $e->id ) + $keep, 'Meldung aufheben' ); }
		$h .= '</div></div>';
	}
	if ( $more ) { $h .= '<p><a class="mxk-btn mxk-btn2" style="display:inline-block" href="' . esc_url( mxax_url( $keep + array( 'aseite' => $n + 1 ) ) . '#mxax' ) . '">Mehr anzeigen</a></p>'; }
	return $h . '</div>';
}
