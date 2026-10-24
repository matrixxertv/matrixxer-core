<?php
/**
 * Matrixxer Core: Austausch (Praefix mxax_). Freie Beitraege mit Thema und Antworten
 * als vierter Reiter bei "Beitraege" (Meine Woche, Mein Journal, Community-Beitraege, Austausch).
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function mxax_t( $n ) { global $wpdb; return $wpdb->prefix . 'mxax_' . $n; }
function mxax_themen() { return array( 'klartraum' => 'Klarträume', 'astral' => 'Astralreisen', 'meditation' => 'Meditation und Atmen', 'traum' => 'Träume', 'frage' => 'Fragen', 'erfolg' => 'Erfolge', 'sonst' => 'Sonstiges' ); }
function mxax_url( $a = array() ) { return mxco_url( array( 'ansicht' => 'austausch' ) + $a ); }

add_action( 'init', function () {
	if ( get_option( 'mxax_db' ) === '1' ) { return; }
	global $wpdb; require_once ABSPATH . 'wp-admin/includes/upgrade.php'; $c = $wpdb->get_charset_collate();
	dbDelta( 'CREATE TABLE ' . mxax_t( 'post' ) . " (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		user_id bigint(20) unsigned NOT NULL,
		thema varchar(20) NOT NULL DEFAULT 'sonst',
		text text NOT NULL,
		gemeldet tinyint(1) NOT NULL DEFAULT 0,
		datum datetime NOT NULL,
		PRIMARY KEY  (id),
		KEY thema_datum (thema,datum)
	) $c;" );
	dbDelta( 'CREATE TABLE ' . mxax_t( 'antw' ) . " (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		post_id bigint(20) unsigned NOT NULL,
		user_id bigint(20) unsigned NOT NULL,
		text text NOT NULL,
		datum datetime NOT NULL,
		PRIMARY KEY  (id),
		KEY post (post_id)
	) $c;" );
	update_option( 'mxax_db', '1', false );
}, 7 );

add_filter( 'mxco_neueste_items', function ( $items, $uid ) {
	global $wpdb; $th = mxax_themen();
	foreach ( (array) $wpdb->get_results( 'SELECT * FROM ' . mxax_t( 'post' ) . ' ORDER BY datum DESC LIMIT 3' ) as $e ) {
		$items[] = array( 'ts' => strtotime( $e->datum ), 'name' => (int) $e->user_id === $uid ? 'Du' : mxco_name( $e->user_id ), 'quelle' => 'austausch', 'label' => $th[ $e->thema ] ?? 'Sonstiges', 'text' => (string) $e->text, 'url' => mxax_url() . '#p' . (int) $e->id, 'btn' => 'Lesen und antworten' );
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
		if ( $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . mxax_t( 'post' ) . ' WHERE id=%d', $id ) ) ) { $wpdb->insert( mxax_t( 'antw' ), array( 'post_id' => $id, 'user_id' => $uid, 'text' => $t, 'datum' => current_time( 'mysql' ) ) ); }
		$back( 'ok', '#p' . $id );
	}
	if ( 'loeschen' === $do && $id ) {
		$own = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT user_id FROM ' . mxax_t( 'post' ) . ' WHERE id=%d', $id ) );
		if ( $admin || ( $own && $own === $uid ) ) { $wpdb->delete( mxax_t( 'post' ), array( 'id' => $id ) ); $wpdb->delete( mxax_t( 'antw' ), array( 'post_id' => $id ) ); }
		$back( '', '#mxax' );
	}
	if ( 'aloeschen' === $do && $id ) {
		$r = $wpdb->get_row( $wpdb->prepare( 'SELECT user_id, post_id FROM ' . mxax_t( 'antw' ) . ' WHERE id=%d', $id ) );
		if ( $r && ( $admin || (int) $r->user_id === $uid ) ) { $wpdb->delete( mxax_t( 'antw' ), array( 'id' => $id ) ); }
		$back( '', $r ? '#p' . (int) $r->post_id : '' );
	}
	if ( 'melden' === $do && $id ) {
		$wpdb->update( mxax_t( 'post' ), array( 'gemeldet' => 1 ), array( 'id' => $id ) );
		if ( ! get_transient( 'mxax_mail' ) ) { set_transient( 'mxax_mail', 1, HOUR_IN_SECONDS ); wp_mail( get_option( 'admin_email' ), 'Beitrag im Austausch gemeldet', "Ein Mitglied hat einen Beitrag im Austausch gemeldet:\n" . mxax_url() . '#p' . $id ); }
		$back( 'gemeldet', '#p' . $id );
	}
	if ( 'frei' === $do && $id && $admin ) { $wpdb->update( mxax_t( 'post' ), array( 'gemeldet' => 0 ), array( 'id' => $id ) ); }
	$back( '', '#p' . $id );
} );

function mxax_form( $do, $felder, $btn, $cls = 'mxk-btn mxk-btn2 mxco-sm' ) {
	$h = '<form class="mxco-mini" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxax_act"><input type="hidden" name="do" value="' . esc_attr( $do ) . '">' . wp_nonce_field( 'mxax_act', '_wpnonce', true, false );
	foreach ( $felder as $k => $v ) { $h .= '<input type="hidden" name="' . esc_attr( $k ) . '" value="' . esc_attr( $v ) . '">'; }
	return $h . '<button class="' . esc_attr( $cls ) . '">' . esc_html( $btn ) . '</button></form>';
}
function mxax_css() {
	return '<style>.mxax-k{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin:0 0 10px}.mxax-k label{display:block;padding:10px 12px 6px;border-radius:16px;background:#fff;border:1px solid #e3defa;font-size:12px;font-weight:700;color:#6a3df0}.mxax-k select{display:block;width:100%;border:0!important;background:transparent!important;font-size:17px!important;font-weight:700;color:#14112b;padding:6px 0!important;margin:0!important;box-shadow:none!important}'
		. '.mxax textarea{display:block;width:100%!important;max-width:none!important;box-sizing:border-box;padding:12px;border-radius:12px;border:1px solid #b9a6f5;font:inherit;font-size:16px;margin:0 0 10px}'
		. '.mxax-p{margin:0 0 14px}.mxax-th{display:inline-block;padding:3px 10px;border-radius:999px;background:#efe9ff;color:#4b2fd0;font-size:12px;font-weight:700;margin-left:6px}.mxax-m{border-left:4px solid #e0a93a}.mxax-ak{display:flex;gap:8px;flex-wrap:wrap;margin-top:8px}.mxax-ak form{margin:0}'
		. '@media(max-width:560px){.mxax-k{grid-template-columns:1fr}}</style>';
}
function mxax_html( $uid ) {
	global $wpdb; $admin = current_user_can( 'manage_options' ); $themen = mxax_themen();
	$f = isset( $_GET['thema'] ) ? sanitize_key( wp_unslash( $_GET['thema'] ) ) : ''; if ( ! isset( $themen[ $f ] ) ) { $f = ''; }
	$msg = array( 'leer' => 'Bitte schreibe zuerst etwas.', 'zuviel' => 'Das waren gerade sehr viele Beiträge. Bitte versuche es später noch einmal.', 'ok' => 'Gespeichert.', 'gemeldet' => 'Danke, wir schauen uns den Beitrag an.' );
	$am = isset( $_GET['ameld'] ) ? sanitize_key( wp_unslash( $_GET['ameld'] ) ) : '';
	$h = mxax_css() . '<div class="mxax" id="mxax">' . ( isset( $msg[ $am ] ) ? '<p class="' . ( in_array( $am, array( 'leer', 'zuviel' ), true ) ? 'mxk-fehler' : 'mxk-msg' ) . '">' . esc_html( $msg[ $am ] ) . '</p>' : '' );
	$o = ''; foreach ( $themen as $k => $n ) { $o .= '<option value="' . esc_attr( $k ) . '">' . esc_html( $n ) . '</option>'; }
	$h .= '<div class="mxk-card"><h3>Austausch</h3><p class="mxk-small">Frag etwas, erzähl von einem Erlebnis oder teile, was dir gerade hilft. Alle in der Community können lesen und antworten. Bitte bleib freundlich.</p>'
		. '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxax_act"><input type="hidden" name="do" value="neu">' . wp_nonce_field( 'mxax_act', '_wpnonce', true, false )
		. '<div class="mxax-k"><label>Thema<select name="neuthema">' . $o . '</select></label></div><textarea name="text" rows="4" maxlength="2000" placeholder="Was möchtest du teilen oder fragen?" required></textarea><button class="mxk-btn">Veröffentlichen</button></form></div>';
	$chips = '<p class="mxax-fl"><span class="mxk-small">Thema anzeigen: </span><select onchange="location.href=this.value"><option value="' . esc_url( mxax_url() . '#mxax' ) . '">Alle Themen</option>';
	foreach ( $themen as $k => $n ) { $chips .= '<option value="' . esc_url( mxax_url( array( 'thema' => $k ) ) . '#mxax' ) . '"' . selected( $f, $k, false ) . '>' . esc_html( $n ) . '</option>'; }
	$h .= $chips . '</select></p>';
	$n = max( 1, min( 10, (int) ( $_GET['aseite'] ?? 1 ) ) ); $per = 10;
	$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . mxax_t( 'post' ) . ( $f ? ' WHERE thema=%s' : ' WHERE %s=%s' ) . ' ORDER BY datum DESC LIMIT %d', $f ? array( $f, $per * $n + 1 ) : array( '1', '1', $per * $n + 1 ) ) );
	$more = count( $rows ) > $per * $n; $rows = array_slice( $rows, 0, $per * $n );
	if ( ! $rows ) { return $h . '<div class="mxk-card"><p>Noch nichts hier. Sei die oder der Erste!</p></div></div>'; }
	$ids = array_map( function ( $r ) { return (int) $r->id; }, $rows ); $by = array();
	foreach ( (array) $wpdb->get_results( 'SELECT * FROM ' . mxax_t( 'antw' ) . ' WHERE post_id IN (' . implode( ',', $ids ) . ') ORDER BY datum ASC' ) as $a ) { $by[ $a->post_id ][] = $a; }
	$keep = $f ? array( 'thema' => $f ) : array();
	foreach ( $rows as $e ) {
		$mine = (int) $e->user_id === $uid;
		$h .= '<div class="mxk-card mxax-p' . ( $e->gemeldet && $admin ? ' mxax-m' : '' ) . '" id="p' . (int) $e->id . '"><div class="mxco-meta"><b>' . esc_html( $mine ? 'Du' : mxco_name( $e->user_id ) ) . '</b> · ' . esc_html( date_i18n( 'j. F', strtotime( $e->datum ) ) ) . '<span class="mxax-th">' . esc_html( $themen[ $e->thema ] ?? 'Sonstiges' ) . '</span>' . ( $e->gemeldet && $admin ? ' <b>⚠ gemeldet</b>' : '' ) . '</div><p>' . mxco_fmt_text( $e->text ) . '</p>';
		foreach ( (array) ( $by[ $e->id ] ?? array() ) as $a ) {
			$h .= '<div class="mxco-reply"><div class="mxco-meta"><b>' . esc_html( (int) $a->user_id === $uid ? 'Du' : mxco_name( $a->user_id ) ) . '</b> · ' . esc_html( date_i18n( 'j. F', strtotime( $a->datum ) ) ) . '</div><p>' . mxco_fmt_text( $a->text ) . '</p>' . ( ( (int) $a->user_id === $uid || $admin ) ? mxax_form( 'aloeschen', array( 'id' => (int) $a->id ) + $keep, 'Antwort löschen' ) : '' ) . '</div>';
		}
		$h .= '<details class="mxco-antwort"><summary>Antworten</summary><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxax_act"><input type="hidden" name="do" value="antwort"><input type="hidden" name="id" value="' . (int) $e->id . '">' . wp_nonce_field( 'mxax_act', '_wpnonce', true, false ) . ( $f ? '<input type="hidden" name="thema" value="' . esc_attr( $f ) . '">' : '' ) . '<textarea name="text" rows="3" maxlength="1000" required></textarea><button class="mxk-btn mxk-btn2">Antwort senden</button></form></details>';
		$h .= '<div class="mxax-ak">';
		if ( $mine || $admin ) { $h .= mxax_form( 'loeschen', array( 'id' => (int) $e->id ) + $keep, 'Beitrag löschen' ); }
		if ( ! $mine ) { $h .= mxax_form( 'melden', array( 'id' => (int) $e->id ) + $keep, 'Melden' ); }
		if ( $admin && $e->gemeldet ) { $h .= mxax_form( 'frei', array( 'id' => (int) $e->id ) + $keep, 'Meldung aufheben' ); }
		$h .= '</div></div>';
	}
	if ( $more ) { $h .= '<p><a class="mxk-btn mxk-btn2" style="display:inline-block" href="' . esc_url( mxax_url( $keep + array( 'aseite' => $n + 1 ) ) . '#mxax' ) . '">Mehr anzeigen</a></p>'; }
	return $h . '</div>';
}
