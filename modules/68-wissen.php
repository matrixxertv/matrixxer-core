<?php
/**
 * Matrixxer Core: Wissens-Assistent (Praefix mxw_).
 * Ein KI-Assistent, der Fragen aus den eigenen Inhalten beantwortet (Blog, Beitraege aus den Videos, eigene Texte wie Buecher)
 * und in eurem Ton spricht. Quellen werden genannt. Bei direkter Nachfrage sagt er ehrlich, dass er der Assistent ist.
 * Zugang: zuerst nur Administratoren (Schalter unter Werkzeuge > Wissens-Assistent). Die Texte liegen in einer eigenen Tabelle,
 * die Suche arbeitet mit Embeddings (Inhalt, nicht nur Wort), YouTube-Transkripte liegen im selben Index.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function mxw_t() { global $wpdb; return $wpdb->prefix . 'mxw_chunk'; }
function mxw_set( $k, $d = '' ) { $s = get_option( 'mxw_einst', array() ); return is_array( $s ) && isset( $s[ $k ] ) ? $s[ $k ] : $d; }
function mxw_darf() {
	if ( ! is_user_logged_in() ) { return false; }
	return function_exists( 'mxp_hat_zugang' ) ? mxp_hat_zugang( 'wissen' ) : current_user_can( 'manage_options' ); // Wissens-KI: Admin-Person und alle mit Mentor-Portal-Zugang (Kauf)
}

// ---------------------------------------------------------------------------
// Tabelle
// ---------------------------------------------------------------------------
add_action( 'init', function () {
	if ( get_option( 'mxw_db_version' ) === '5' ) { return; }
	global $wpdb; require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	dbDelta( 'CREATE TABLE ' . mxw_t() . " (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		typ varchar(20) NOT NULL,
		qid bigint(20) NOT NULL DEFAULT 0,
		titel varchar(300) NOT NULL DEFAULT '',
		url varchar(500) NOT NULL DEFAULT '',
		lang varchar(5) NOT NULL DEFAULT 'de',
		teil int(11) NOT NULL DEFAULT 0,
		von int(11) NOT NULL DEFAULT 0,
		text mediumtext NOT NULL,
		vec mediumtext NULL,
		kv mediumtext NULL,
		PRIMARY KEY  (id),
		KEY quelle (typ,qid)
	) " . $wpdb->get_charset_collate() . ';' );
	update_option( 'mxw_db_version', '5' );
	if ( ! wp_next_scheduled( 'mxw_embed_batch' ) ) { wp_schedule_single_event( time() + 20, 'mxw_embed_batch' ); }
} );

// ---------------------------------------------------------------------------
// Texte aufbereiten und in Abschnitte teilen
// ---------------------------------------------------------------------------
function mxw_klartext( $html ) {
	$html = strip_shortcodes( (string) $html );
	$html = preg_replace( '#</(p|h[1-6]|li|div|blockquote)>|<br\s*/?>#i', "\n\n", $html );
	$t = html_entity_decode( wp_strip_all_tags( $html ), ENT_QUOTES, 'UTF-8' );
	$t = preg_replace( "/[ \t\x{00A0}]+/u", ' ', $t );
	$t = preg_replace( "/\n{3,}/", "\n\n", $t );
	return trim( $t );
}
function mxw_teilen( $text, $groesse = 1000 ) {
	$out = array(); $cur = '';
	foreach ( preg_split( "/\n{2,}/", (string) $text ) as $p ) {
		$p = trim( $p ); if ( '' === $p ) { continue; }
		while ( mb_strlen( $p ) > $groesse * 1.5 ) {
			$cut = mb_strrpos( mb_substr( $p, 0, $groesse ), '. ' ); if ( ! $cut || $cut < $groesse * 0.4 ) { $cut = $groesse; } else { $cut += 1; }
			$piece = trim( mb_substr( $p, 0, $cut ) ); $p = trim( mb_substr( $p, $cut ) );
			if ( '' !== $cur ) { $out[] = $cur; $cur = ''; }
			$out[] = $piece;
		}
		if ( '' !== $cur && mb_strlen( $cur ) + mb_strlen( $p ) > $groesse ) { $out[] = $cur; $cur = ''; }
		$cur .= ( '' === $cur ? '' : "\n\n" ) . $p;
	}
	if ( '' !== $cur ) { $out[] = $cur; }
	return $out;
}
function mxw_speichern( $typ, $qid, $titel, $url, $lang, $text ) {
	global $wpdb;
	$wpdb->delete( mxw_t(), array( 'typ' => $typ, 'qid' => $qid ) );
	$n = 0; $teile = array_values( array_filter( mxw_teilen( $text ), function ( $c ) { return mb_strlen( $c ) >= 40; } ) ); $von = count( $teile );
	foreach ( $teile as $i => $c ) {
		$wpdb->insert( mxw_t(), array( 'typ' => $typ, 'qid' => (int) $qid, 'titel' => mb_substr( $titel, 0, 300 ), 'url' => mb_substr( $url, 0, 500 ), 'lang' => $lang, 'teil' => $i + 1, 'von' => $von, 'text' => $c, 'vec' => '' ) );
		$n++;
	}
	if ( $n && mxw_embed_key() && ! wp_next_scheduled( 'mxw_embed_batch' ) ) { wp_schedule_single_event( time() + 5, 'mxw_embed_batch' ); }
	return $n;
}
function mxw_beitrag_einlesen( $id ) {
	global $wpdb;
	$p = get_post( $id );
	if ( ! $p || 'post' !== $p->post_type || 'publish' !== $p->post_status ) { $wpdb->delete( mxw_t(), array( 'typ' => 'post', 'qid' => (int) $id ) ); return 0; }
	$lang = 'de';
	if ( get_post_meta( $id, '_mxtr_source', true ) ) { $lang = 'en'; }
	else { foreach ( (array) wp_get_post_categories( $id, array( 'fields' => 'slugs' ) ) as $s ) { if ( 0 === strpos( (string) $s, 'english' ) || 'en' === $s ) { $lang = 'en'; } } }
	return mxw_speichern( 'post', (int) $id, get_the_title( $p ), get_permalink( $p ), $lang, get_the_title( $p ) . "\n\n" . mxw_klartext( $p->post_content ) );
}
// Neue und geaenderte Beitraege sofort aufnehmen
add_action( 'save_post_post', function ( $id, $p ) {
	if ( wp_is_post_revision( $id ) || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) ) { return; }
	mxw_beitrag_einlesen( $id );
}, 30, 2 );
add_action( 'before_delete_post', function ( $id ) { global $wpdb; $wpdb->delete( mxw_t(), array( 'typ' => 'post', 'qid' => (int) $id ) ); $wpdb->delete( mxw_t(), array( 'typ' => 'yt', 'qid' => (int) $id ) ); } );
function mxw_yt_aus_beitrag( $id ) {
	$id = (int) $id; $t = (string) get_post_meta( $id, 'ytab_transcript', true );
	if ( '' === trim( $t ) ) { return 0; }
	$p = get_post( $id ); if ( ! $p ) { return 0; }
	$titel = get_the_title( $p ); if ( false === stripos( $titel, 'video' ) ) { $titel .= ' (Video)'; }
	return mxw_speichern( 'yt', $id, $titel, get_permalink( $p ), 'de', $titel . "\n\n" . mxw_klartext( $t ) );
}
function mxw_yt_einlesen( $post_id, $titel, $url, $transcript ) {
	$post_id = (int) $post_id; $transcript = trim( (string) $transcript );
	if ( $post_id && $transcript ) { update_post_meta( $post_id, 'ytab_transcript', $transcript ); }
	if ( ! $transcript ) { return 0; }
	if ( $post_id ) { return mxw_yt_aus_beitrag( $post_id ); }
	return mxw_speichern( 'yt', abs( crc32( (string) $url ) ), $titel . ' (Video)', $url, 'de', $titel . "\n\n" . mxw_klartext( $transcript ) );
}
function mxw_yt_meta_zahl() {
	global $wpdb;
	return (int) $wpdb->get_var( "SELECT COUNT(DISTINCT post_id) FROM {$wpdb->postmeta} WHERE meta_key='ytab_transcript' AND meta_value<>''" );
}
function mxw_yt_index_zahl() {
	global $wpdb;
	return (int) $wpdb->get_var( 'SELECT COUNT(DISTINCT qid) FROM ' . mxw_t() . " WHERE typ='yt'" );
}
add_action( 'mxw_yt_batch', function ( $off ) {
	$off = (int) $off; $per = 15;
	$ids = get_posts( array( 'post_type' => 'post', 'post_status' => array( 'publish', 'draft', 'pending', 'future' ), 'numberposts' => $per, 'offset' => $off, 'orderby' => 'ID', 'order' => 'ASC', 'fields' => 'ids', 'suppress_filters' => true, 'meta_key' => 'ytab_transcript' ) );
	foreach ( $ids as $id ) { mxw_yt_aus_beitrag( $id ); }
	$st = array( 'state' => count( $ids ) >= $per ? 'läuft' : 'fertig', 'off' => $off + count( $ids ), 'zeit' => time() );
	update_option( 'mxw_yt_scan', $st, false );
	if ( count( $ids ) >= $per ) {
		wp_schedule_single_event( time() + 4, 'mxw_yt_batch', array( $off + $per ) );
		if ( function_exists( 'spawn_cron' ) ) { spawn_cron(); }
	}
}, 10, 1 );
add_action( 'init', function () {
	if ( ! current_user_can( 'manage_options' ) || wp_doing_ajax() ) { return; }
	$meta = mxw_yt_meta_zahl(); if ( $meta < 1 ) { return; }
	if ( mxw_yt_index_zahl() >= $meta ) { return; }
	$st = get_option( 'mxw_yt_scan' ); $off = is_array( $st ) ? (int) ( $st['off'] ?? 0 ) : 0;
	if ( is_string( $st ) || ! is_array( $st ) || time() - (int) ( $st['zeit'] ?? 0 ) > 90 ) { $off = is_array( $st ) ? $off : 0; }
	if ( wp_next_scheduled( 'mxw_yt_batch', array( $off ) ) ) { return; }
	update_option( 'mxw_yt_scan', array( 'state' => 'läuft', 'off' => $off, 'zeit' => time() ), false );
	wp_schedule_single_event( time() + 1, 'mxw_yt_batch', array( $off ) );
	if ( function_exists( 'spawn_cron' ) ) { spawn_cron(); }
}, 22 );

// Alle Beitraege in Paketen im Hintergrund einlesen
add_action( 'mxw_batch', function ( $off ) {
	$off = (int) $off; $per = 20;
	$ids = get_posts( array( 'post_type' => 'post', 'post_status' => 'publish', 'numberposts' => $per, 'offset' => $off, 'orderby' => 'ID', 'order' => 'ASC', 'fields' => 'ids', 'suppress_filters' => true ) );
	$st = get_option( 'mxw_idx', array() ); $st = is_array( $st ) ? $st : array();
	foreach ( $ids as $id ) { mxw_beitrag_einlesen( $id ); }
	$st['done'] = $off + count( $ids ); $st['zeit'] = time();
	if ( count( $ids ) < $per ) { $st['state'] = 'fertig'; update_option( 'mxw_idx', $st, false ); return; }
	$st['state'] = 'läuft'; update_option( 'mxw_idx', $st, false );
	wp_schedule_single_event( time() + 3, 'mxw_batch', array( $off + $per ) );
}, 10, 1 );
// Haengt das Einlesen (Cron wurde nicht ausgeloest), beim Admin-Besuch anstossen
add_action( 'init', function () {
	if ( ! is_user_logged_in() || ! current_user_can( 'manage_options' ) || wp_doing_ajax() ) { return; }
	$st = get_option( 'mxw_idx' );
	if ( is_array( $st ) && 'fertig' === ( $st['state'] ?? '' ) && ! (int) $GLOBALS['wpdb']->get_var( 'SELECT COUNT(*) FROM ' . mxw_t() . " WHERE typ='post'" ) && (int) wp_count_posts( 'post' )->publish > 0 ) { // fertig gemeldet, aber nichts gespeichert: neu starten
		update_option( 'mxw_idx', array( 'state' => 'läuft', 'done' => 0, 'total' => (int) wp_count_posts( 'post' )->publish, 'zeit' => time() ), false );
		wp_schedule_single_event( time() + 1, 'mxw_batch', array( 0 ) ); if ( function_exists( 'spawn_cron' ) ) { spawn_cron(); } return;
	}
	if ( ! is_array( $st ) || 'läuft' !== ( $st['state'] ?? '' ) || time() - (int) ( $st['zeit'] ?? 0 ) < 120 ) { return; }
	if ( ! wp_next_scheduled( 'mxw_batch', array( (int) ( $st['done'] ?? 0 ) ) ) ) { wp_schedule_single_event( time() + 1, 'mxw_batch', array( (int) ( $st['done'] ?? 0 ) ) ); }
	if ( function_exists( 'spawn_cron' ) ) { spawn_cron(); }
}, 21 );
// Beim ersten Aufruf im Admin das Einlesen aller Beitraege von selbst starten
add_action( 'init', function () {
	if ( false !== get_option( 'mxw_idx' ) || ! current_user_can( 'manage_options' ) || wp_doing_ajax() ) { return; }
	update_option( 'mxw_idx', array( 'state' => 'läuft', 'done' => 0, 'total' => (int) wp_count_posts( 'post' )->publish, 'zeit' => time() ), false );
	wp_schedule_single_event( time() + 5, 'mxw_batch', array( 0 ) );
} );
add_action( 'admin_post_mxw_index', function () {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Keine Berechtigung.' ); } check_admin_referer( 'mxw_index' );
	global $wpdb; $wpdb->delete( mxw_t(), array( 'typ' => 'post' ) );
	$tot = (int) wp_count_posts( 'post' )->publish;
	update_option( 'mxw_idx', array( 'state' => 'läuft', 'done' => 0, 'total' => $tot, 'zeit' => time() ), false );
	wp_schedule_single_event( time() + 1, 'mxw_batch', array( 0 ) );
	if ( function_exists( 'spawn_cron' ) ) { spawn_cron(); }
	wp_safe_redirect( admin_url( 'admin.php?page=matrixxer-core&tab=wissen&mxw=idx' ) ); exit;
} );

// ---------------------------------------------------------------------------
// Fremder Blog (z. B. Jonathans Blog auf matrixblogger.de): Beitraege ueber die oeffentliche Schnittstelle
// (wp-json) holen, sonst ueber die Sitemap. Laeuft in kleinen Paketen im Hintergrund.
// ---------------------------------------------------------------------------
function mxw_ext_get( $url ) {
	$r = wp_remote_get( $url, array( 'timeout' => 25, 'redirection' => 5, 'user-agent' => 'Mozilla/5.0 (compatible; MatrixxerWissen/1.0)' ) );
	if ( is_wp_error( $r ) ) { return array( 0, $r->get_error_message(), array() ); }
	return array( (int) wp_remote_retrieve_response_code( $r ), (string) wp_remote_retrieve_body( $r ), $r );
}
function mxw_ext_seite_text( $html ) {
	$t = '';
	foreach ( array( '#<article\b[^>]*>(.*?)</article>#is', '#<div[^>]+class="[^"]*(?:entry-content|post-content)[^"]*"[^>]*>(.*)#is', '#<main\b[^>]*>(.*?)</main>#is' ) as $re ) {
		if ( preg_match( $re, $html, $m ) ) { $t = $m[1]; break; }
	}
	if ( '' === $t ) { $t = $html; }
	$t = preg_replace( '#<(script|style|nav|header|footer|aside|form)\b.*?</\1>#is', '', $t );
	return mxw_klartext( $t );
}
function mxw_ext_sitemap_urls( $base ) {
	$urls = array(); $todo = array( $base . '/sitemap_index.xml', $base . '/wp-sitemap.xml', $base . '/sitemap.xml' ); $seen = array();
	while ( $todo && count( $seen ) < 60 ) {
		$u = array_shift( $todo ); if ( isset( $seen[ $u ] ) ) { continue; } $seen[ $u ] = 1;
		list( $code, $body ) = mxw_ext_get( $u ); if ( 200 !== $code || false === strpos( $body, '<loc>' ) ) { continue; }
		preg_match_all( '#<loc>\s*([^<\s]+)\s*</loc>#', $body, $m );
		foreach ( $m[1] as $loc ) {
			$loc = html_entity_decode( $loc );
			if ( preg_match( '#\.xml(\?.*)?$#i', $loc ) ) { if ( ! preg_match( '#(page|category|tag|author|product|attachment|taxonom|user)[-_]?(sitemap)?#i', basename( $loc ) ) || preg_match( '#post#i', basename( $loc ) ) ) { $todo[] = $loc; } }
			else { $urls[ $loc ] = true; }
		}
		if ( $urls && count( $seen ) > 3 && ! $todo ) { break; }
	}
	return array_keys( $urls );
}
function mxw_ext_start( $base = '' ) {
	$base = untrailingslashit( esc_url_raw( $base ? $base : 'https://matrixblogger.de' ) );
	update_option( 'mxw_ext', array( 'base' => $base, 'state' => 'läuft', 'modus' => 'rest', 'seite' => 1, 'done' => 0, 'total' => 0, 'fehler' => '', 'zeit' => time() ), false );
	wp_schedule_single_event( time() + 3, 'mxw_ext_batch' );
}
add_action( 'mxw_ext_batch', function () {
	$st = get_option( 'mxw_ext', array() ); if ( ! is_array( $st ) || empty( $st['base'] ) || 'läuft' !== ( $st['state'] ?? '' ) ) { return; }
	$weiter = true; $base = $st['base'];
	if ( 'rest' === $st['modus'] ) {
		$pg = max( 1, (int) $st['seite'] );
		list( $code, $body, $r ) = mxw_ext_get( $base . '/wp-json/wp/v2/posts?per_page=25&page=' . $pg . '&_fields=id,link,title,content' );
		$arr = json_decode( $body, true );
		if ( 200 === $code && is_array( $arr ) ) {
			if ( $r && ! is_wp_error( $r ) && wp_remote_retrieve_header( $r, 'x-wp-total' ) ) { $st['total'] = (int) wp_remote_retrieve_header( $r, 'x-wp-total' ); }
			foreach ( $arr as $p ) {
				$titel = html_entity_decode( wp_strip_all_tags( (string) ( $p['title']['rendered'] ?? '' ) ), ENT_QUOTES, 'UTF-8' );
				mxw_speichern( 'ext', (int) ( $p['id'] ?? 0 ), $titel, (string) ( $p['link'] ?? '' ), 'de', $titel . "\n\n" . mxw_klartext( (string) ( $p['content']['rendered'] ?? '' ) ) );
				$st['done']++;
			}
			$st['seite'] = $pg + 1;
			if ( count( $arr ) < 25 ) { $weiter = false; }
		} elseif ( 400 === $code && $pg > 1 ) { $weiter = false; } // hinter der letzten Seite
		elseif ( $pg > 1 ) { $st['fehler'] = 'Seite ' . $pg . ' nicht lesbar (HTTP ' . $code . '), neuer Versuch.'; $st['retry'] = (int) ( $st['retry'] ?? 0 ) + 1; if ( $st['retry'] > 5 ) { $weiter = false; } }
		else { // Schnittstelle gesperrt: Sitemap-Weg
			$urls = mxw_ext_sitemap_urls( $base );
			if ( ! $urls ) { $st['state'] = 'Fehler'; $st['fehler'] = 'Weder die Schnittstelle (HTTP ' . $code . ') noch eine Sitemap war erreichbar.'; update_option( 'mxw_ext', $st, false ); return; }
			update_option( 'mxw_ext_urls', $urls, false ); $st['modus'] = 'sitemap'; $st['seite'] = 0; $st['total'] = count( $urls ); $st['fehler'] = '';
		}
	} else {
		$urls = (array) get_option( 'mxw_ext_urls', array() ); $i = (int) $st['seite']; $t0 = time();
		while ( $i < count( $urls ) && time() - $t0 < 40 ) {
			$u = $urls[ $i ]; $i++;
			list( $code, $html ) = mxw_ext_get( $u ); if ( 200 !== $code ) { continue; }
			$titel = preg_match( '#<h1[^>]*>(.*?)</h1>#is', $html, $m ) ? trim( html_entity_decode( wp_strip_all_tags( $m[1] ), ENT_QUOTES, 'UTF-8' ) ) : ( preg_match( '#<title>(.*?)</title>#is', $html, $m ) ? trim( html_entity_decode( $m[1], ENT_QUOTES, 'UTF-8' ) ) : $u );
			$txt = mxw_ext_seite_text( $html ); if ( mb_strlen( $txt ) < 300 ) { continue; }
			mxw_speichern( 'ext', abs( crc32( $u ) ), $titel, $u, 'de', $titel . "\n\n" . $txt ); $st['done']++;
		}
		$st['seite'] = $i; if ( $i >= count( $urls ) ) { $weiter = false; }
	}
	$st['zeit'] = time();
	if ( $weiter ) { update_option( 'mxw_ext', $st, false ); wp_schedule_single_event( time() + 3, 'mxw_ext_batch' ); }
	else { $st['state'] = 'fertig'; update_option( 'mxw_ext', $st, false ); }
} );
// Seit 1.939.0: einmal am Tag nur neue oder geänderte Artikel des fremden Blogs nachladen (es wird nichts gelöscht)
function mxw_ext_neu_pruefen() {
	$st = get_option( 'mxw_ext', array() );
	if ( ! is_array( $st ) || empty( $st['base'] ) || 'fertig' !== ( $st['state'] ?? '' ) || 'rest' !== ( $st['modus'] ?? 'rest' ) ) { return 0; }
	$seit = (int) get_option( 'mxw_ext_neu_zeit', 0 ); if ( $seit < 1 ) { $seit = (int) ( $st['zeit'] ?? time() ) - 2 * DAY_IN_SECONDS; }
	$n = 0; $t0 = time(); $ok = false;
	for ( $pg = 1; $pg <= 10 && time() - $t0 < 40; $pg++ ) {
		list( $code, $body ) = mxw_ext_get( $st['base'] . '/wp-json/wp/v2/posts?per_page=25&page=' . $pg . '&orderby=modified&order=desc&modified_after=' . rawurlencode( gmdate( 'Y-m-d\TH:i:s', $seit ) ) . '&_fields=id,link,title,content,modified_gmt' );
		$arr = json_decode( $body, true );
		if ( 400 === $code && $pg > 1 ) { $ok = true; break; } // hinter der letzten Seite
		if ( 200 !== $code || ! is_array( $arr ) ) { break; }
		$stop = false;
		foreach ( $arr as $p ) {
			if ( ! empty( $p['modified_gmt'] ) && strtotime( $p['modified_gmt'] . ' UTC' ) < $seit ) { $stop = true; break; }
			$titel = html_entity_decode( wp_strip_all_tags( (string) ( $p['title']['rendered'] ?? '' ) ), ENT_QUOTES, 'UTF-8' );
			mxw_speichern( 'ext', (int) ( $p['id'] ?? 0 ), $titel, (string) ( $p['link'] ?? '' ), 'de', $titel . "\n\n" . mxw_klartext( (string) ( $p['content']['rendered'] ?? '' ) ) );
			$n++;
		}
		if ( $stop || count( $arr ) < 25 ) { $ok = true; break; }
	}
	if ( $ok ) { update_option( 'mxw_ext_neu_zeit', time(), false ); } // bei einem Fehler bleibt der alte Stand, morgen neuer Versuch
	update_option( 'mxw_ext_neu_log', array( 'zeit' => time(), 'n' => $n, 'ok' => $ok ? 1 : 0 ), false );
	return $n;
}
add_action( 'mxw_ext_neu', 'mxw_ext_neu_pruefen' );
add_action( 'init', function () { if ( ! wp_next_scheduled( 'mxw_ext_neu' ) ) { wp_schedule_event( time() + 600, 'daily', 'mxw_ext_neu' ); } } );
// Beim ersten Admin-Besuch einmal automatisch starten
add_action( 'init', function () {
	if ( false !== get_option( 'mxw_ext' ) || ! current_user_can( 'manage_options' ) || wp_doing_ajax() ) { return; }
	mxw_ext_start( 'https://matrixblogger.de' );
} );
// Haengt ein Lauf (z. B. weil Cron nicht ausgeloest wurde), beim Admin-Besuch anstossen
add_action( 'init', function () {
	if ( ! is_user_logged_in() || ! current_user_can( 'manage_options' ) ) { return; }
	$st = get_option( 'mxw_ext' ); if ( ! is_array( $st ) || 'läuft' !== ( $st['state'] ?? '' ) || time() - (int) ( $st['zeit'] ?? 0 ) < 120 || wp_doing_ajax() ) { return; }
	if ( ! wp_next_scheduled( 'mxw_ext_batch' ) ) { wp_schedule_single_event( time() + 1, 'mxw_ext_batch' ); }
	if ( function_exists( 'spawn_cron' ) ) { spawn_cron(); }
} );
add_action( 'admin_post_mxw_ext', function () {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Keine Berechtigung.' ); } check_admin_referer( 'mxw_ext' );
	global $wpdb; $wpdb->delete( mxw_t(), array( 'typ' => 'ext' ) );
	mxw_ext_start( sanitize_text_field( wp_unslash( $_POST['base'] ?? '' ) ) );
	if ( function_exists( 'spawn_cron' ) ) { spawn_cron(); }
	wp_safe_redirect( admin_url( 'admin.php?page=matrixxer-core&tab=wissen&mxw=ext' ) ); exit;
} );
function mxw_vec_status() {
	global $wpdb;
	$all = (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . mxw_t() );
	$ok = (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . mxw_t() . " WHERE vec IS NOT NULL AND vec<>''" );
	if ( ! mxw_embed_key() ) { return 'Ähnlichkeitssuche: OpenAI-Key fehlt (Matrixxer Core → Zugangsdaten). Bis dahin Wortsuche.'; }
	$err = (string) get_option( 'mxw_embed_err', '' );
	$st = get_option( 'mxw_embed_st', array() ); $st = is_array( $st ) ? $st : array();
	$txt = 'Ähnlichkeitssuche: ' . $ok . ' von ' . $all . ' Abschnitten mit Vektor. Kompakter Suchindex: noch ' . mxw_kv_offen() . ' offen.';
	if ( $ok < $all ) { $txt .= ' Läuft, solange diese Seite offen ist (nicht nur im Hintergrund).'; }
	if ( ! empty( $st['zeit'] ) ) { $txt .= ' Zuletzt: ' . human_time_diff( (int) $st['zeit'] ) . ' her, ' . (int) ( $st['did'] ?? 0 ) . ' in dem Schritt.'; }
	if ( '' !== $err ) { $txt .= ' Fehler: ' . $err; }
	return $txt;
}
function mxw_blog_status() {
	global $wpdb; $st = get_option( 'mxw_idx', array() ); $st = is_array( $st ) ? $st : array();
	$n = (int) $wpdb->get_var( 'SELECT COUNT(DISTINCT qid) FROM ' . mxw_t() . " WHERE typ='post'" );
	return $n . ' Beiträge eingelesen von ' . (int) wp_count_posts( 'post' )->publish . ' (Stand: ' . esc_html( $st['state'] ?? 'noch nicht gestartet' ) . ').';
}
function mxw_ext_status() {
	global $wpdb; $st = get_option( 'mxw_ext', array() ); $st = is_array( $st ) ? $st : array();
	$n = (int) $wpdb->get_var( 'SELECT COUNT(DISTINCT qid) FROM ' . mxw_t() . " WHERE typ='ext'" );
	if ( empty( $st['base'] ) ) { return 'Noch nicht gestartet.'; }
	return esc_html( $st['base'] ) . ': ' . $n . ' Beiträge eingelesen' . ( ! empty( $st['total'] ) ? ' von ca. ' . (int) $st['total'] : '' ) . '. Stand: ' . esc_html( $st['state'] ?? '' ) . ( ! empty( $st['fehler'] ) ? ' (' . esc_html( $st['fehler'] ) . ')' : '' ) . '.' . mxw_ext_neu_status();
}
function mxw_ext_neu_status() {
	$l = get_option( 'mxw_ext_neu_log', array() ); if ( ! is_array( $l ) || empty( $l['zeit'] ) ) { return ' Tägliche Prüfung auf neue Artikel: noch nicht gelaufen.'; }
	return ' Tägliche Prüfung auf neue Artikel: zuletzt vor ' . esc_html( human_time_diff( (int) $l['zeit'] ) ) . ', ' . (int) $l['n'] . ' neu oder geändert' . ( empty( $l['ok'] ) ? ' (nicht abgeschlossen, neuer Versuch folgt)' : '' ) . '.';
}

// ---------------------------------------------------------------------------
// Suche
// ---------------------------------------------------------------------------
function mxw_stamm( $w ) {
	$l = mb_strlen( $w );
	if ( $l <= 5 ) { return ( $l >= 4 && 's' === mb_substr( $w, -1 ) ) ? mb_substr( $w, 0, $l - 1 ) : $w; } // NPCs findet auch NPC
	return mb_substr( $w, 0, $l <= 7 ? $l - 2 : 6 ); // kurze Stamm-Anfaenge: finden Klartraum, Klartraeume und Klartraeumen gleichermassen
}
function mxw_woerter( $q ) {
	static $stop = array( 'aber', 'alle', 'also', 'auch', 'dann', 'dass', 'dein', 'deine', 'dich', 'dies', 'diese', 'dieser', 'doch', 'durch', 'eine', 'einem', 'einen', 'einer', 'eines', 'euch', 'euer', 'habe', 'haben', 'hast', 'hatte', 'ihre', 'kann', 'kannst', 'machen', 'macht', 'mein', 'meine', 'mich', 'mehr', 'muss', 'noch', 'oder', 'sein', 'sind', 'über', 'ueber', 'und', 'viel', 'wann', 'warum', 'was', 'welche', 'wenn', 'wer', 'wie', 'wird', 'wir', 'wieso', 'wurde', 'zum', 'zur', 'gibt', 'ganz', 'immer', 'schon', 'sehr', 'weil', 'wenig', 'mal', 'bitte', 'erkläre', 'erklär', 'sage', 'sag', 'kurz', 'what', 'how', 'the', 'and', 'for', 'with', 'that', 'this', 'about', 'does', 'can', 'you', 'your', 'are', 'was', 'why', 'when' );
	$out = array();
	foreach ( preg_split( '/[^\p{L}\p{N}]+/u', mb_strtolower( $q ) ) as $w ) {
		if ( mb_strlen( $w ) < 4 || in_array( $w, $stop, true ) ) { continue; }
		$out[ $w ] = true;
	}
	return array_slice( array_keys( $out ), 0, 10 );
}
function mxw_falten( $s ) { return str_replace( array( 'ä', 'ö', 'ü', 'ß' ), array( 'a', 'o', 'u', 'ss' ), $s ); }
function mxw_embed_key() {
	$v = '';
	if ( defined( 'MXC_OPENAI_API_KEY' ) ) { $v = trim( (string) MXC_OPENAI_API_KEY ); }
	if ( '' === $v ) { $k = (array) get_option( 'mxc_keys', array() ); $v = trim( (string) ( $k['MXC_OPENAI_API_KEY'] ?? '' ) ); }
	if ( '' === $v ) { $s = get_option( 'ytab_settings', array() ); $v = is_array( $s ) ? trim( (string) ( $s['openai_api_key'] ?? '' ) ) : ''; }
	if ( '' === $v || 0 === strpos( $v, 'HIER_' ) ) { return ''; }
	return $v;
}
function mxw_embed_texte( $texte ) {
	$key = mxw_embed_key(); if ( '' === $key || ! $texte ) { return array(); }
	$in = array();
	foreach ( $texte as $t ) {
		$t = wp_check_invalid_utf8( (string) $t, true );
		$t = trim( preg_replace( '/\s+/', ' ', $t ) );
		if ( '' === $t ) { $t = '.'; }
		$in[] = mb_substr( $t, 0, 2000 );
	}
	$res = wp_remote_post( 'https://api.openai.com/v1/embeddings', array(
		'timeout' => 45,
		'headers' => array( 'Authorization' => 'Bearer ' . $key, 'content-type' => 'application/json' ),
		'body'    => wp_json_encode( array( 'model' => 'text-embedding-3-small', 'input' => $in ) ),
	) );
	if ( is_wp_error( $res ) ) { update_option( 'mxw_embed_err', 'Keine Verbindung zu OpenAI: ' . $res->get_error_message(), false ); return array(); }
	$code = (int) wp_remote_retrieve_response_code( $res );
	$b = json_decode( wp_remote_retrieve_body( $res ), true );
	if ( 200 !== $code ) {
		$msg = (string) ( $b['error']['message'] ?? wp_remote_retrieve_body( $res ) );
		update_option( 'mxw_embed_err', 'OpenAI HTTP ' . $code . ': ' . mb_substr( $msg, 0, 240 ), false );
		return array();
	}
	update_option( 'mxw_embed_err', '', false );
	$out = array();
	foreach ( (array) ( $b['data'] ?? array() ) as $d ) { if ( isset( $d['embedding'] ) ) { $out[ (int) ( $d['index'] ?? count( $out ) ) ] = $d['embedding']; } }
	ksort( $out ); return array_values( $out );
}
// Kompakter Suchindex (seit 1.726.2): jeder Abschnitt bekommt zusätzlich einen kurzen, normierten Vektor (die ersten 256 Werte), so lässt sich JEDER Abschnitt vergleichen und nicht nur der Anfang eines Artikels
function mxw_kv_pack( $v ) {
	$v = array_slice( array_map( 'floatval', (array) $v ), 0, 256 ); if ( count( $v ) < 8 ) { return ''; }
	$n = 0.0; foreach ( $v as $x ) { $n += $x * $x; } $n = $n > 0 ? sqrt( $n ) : 1.0;
	foreach ( $v as $i => $x ) { $v[ $i ] = $x / $n; }
	return base64_encode( pack( 'f*', ...$v ) );
}
function mxw_kv_offen() {
	global $wpdb;
	return (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . mxw_t() . " WHERE vec IS NOT NULL AND vec<>'' AND (kv IS NULL OR kv='')" );
}
function mxw_kv_lauf( $max = 300 ) {
	global $wpdb; $n = 0; $t0 = time();
	$rows = (array) $wpdb->get_results( 'SELECT id,vec FROM ' . mxw_t() . " WHERE vec IS NOT NULL AND vec<>'' AND (kv IS NULL OR kv='') LIMIT " . (int) $max );
	foreach ( $rows as $r ) {
		$k = mxw_kv_pack( json_decode( (string) $r->vec, true ) );
		$wpdb->update( mxw_t(), array( 'kv' => '' !== $k ? $k : '-' ), array( 'id' => (int) $r->id ) ); $n++;
		if ( time() - $t0 > 20 ) { break; }
	}
	return $n;
}
add_action( 'mxw_kv_batch', function () { mxw_kv_lauf( 300 ); if ( mxw_kv_offen() > 0 && ! wp_next_scheduled( 'mxw_kv_batch' ) ) { wp_schedule_single_event( time() + 5, 'mxw_kv_batch' ); } } );
add_action( 'init', function () {
	if ( ! is_user_logged_in() || ! current_user_can( 'manage_options' ) || wp_doing_ajax() || wp_next_scheduled( 'mxw_kv_batch' ) ) { return; }
	if ( get_option( 'mxw_db_version' ) !== '5' || get_transient( 'mxw_kv_pruef' ) ) { return; }
	set_transient( 'mxw_kv_pruef', 1, 10 * MINUTE_IN_SECONDS );
	if ( mxw_kv_offen() > 0 ) { wp_schedule_single_event( time() + 5, 'mxw_kv_batch' ); if ( function_exists( 'spawn_cron' ) ) { spawn_cron(); } }
}, 30 );
// Suche über alle Abschnitte; null, wenn der Index noch nicht fast vollständig ist (dann läuft die bisherige Suche)
function mxw_kv_suche( $qvec, $max = 8 ) {
	global $wpdb;
	$deckung = get_transient( 'mxw_kv_deckung' );
	if ( false === $deckung ) {
		$all = (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . mxw_t() . " WHERE vec IS NOT NULL AND vec<>''" );
		$ok = (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . mxw_t() . " WHERE kv IS NOT NULL AND LENGTH(kv)>20" );
		$deckung = $all > 0 && $ok >= $all * 0.95 ? 1 : 0; set_transient( 'mxw_kv_deckung', $deckung, 5 * MINUTE_IN_SECONDS );
	}
	if ( ! $deckung ) { return null; }
	$q = array_slice( array_map( 'floatval', (array) $qvec ), 0, 256 ); $nq = 0.0; foreach ( $q as $x ) { $nq += $x * $x; } if ( $nq <= 0 || count( $q ) < 8 ) { return null; }
	$nq = sqrt( $nq ); foreach ( $q as $i => $x ) { $q[ $i ] = $x / $nq; }
	$top = array(); $off = 0; $seite = 1500; $dim = count( $q );
	while ( true ) {
		$rows = $wpdb->get_results( 'SELECT id,kv FROM ' . mxw_t() . " WHERE kv IS NOT NULL AND LENGTH(kv)>20 ORDER BY id ASC LIMIT $seite OFFSET $off" );
		if ( ! $rows ) { break; }
		foreach ( $rows as $r ) {
			$b = base64_decode( (string) $r->kv ); if ( strlen( $b ) < $dim * 4 ) { continue; }
			$u = array_values( unpack( 'f' . $dim, $b ) ); $d = 0.0;
			for ( $i = 0; $i < $dim; $i++ ) { $d += $q[ $i ] * $u[ $i ]; }
			if ( $d < 0.12 ) { continue; }
			$top[ (int) $r->id ] = $d;
		}
		if ( count( $top ) > 400 ) { arsort( $top ); $top = array_slice( $top, 0, 150, true ); }
		$off += $seite; if ( count( $rows ) < $seite ) { break; }
	}
	if ( ! $top ) { return array(); }
	arsort( $top ); $ids = array_slice( array_keys( $top ), 0, 60 );
	$rows = (array) $wpdb->get_results( 'SELECT id,typ,qid,titel,url,teil,von,text FROM ' . mxw_t() . ' WHERE id IN (' . implode( ',', array_map( 'intval', $ids ) ) . ')' );
	$by = array(); foreach ( $rows as $r ) { $by[ (int) $r->id ] = $r; }
	$out = array(); $je = array();
	foreach ( $ids as $id ) {
		if ( ! isset( $by[ $id ] ) ) { continue; } $r = $by[ $id ]; $key = $r->typ . ':' . $r->qid;
		if ( ( $je[ $key ] ?? 0 ) >= 3 ) { continue; } $je[ $key ] = ( $je[ $key ] ?? 0 ) + 1; $out[] = $r;
		if ( count( $out ) >= $max ) { break; }
	}
	return $out;
}
function mxw_cos( $a, $b ) {
	$n = min( count( $a ), count( $b ) ); if ( $n < 8 ) { return 0.0; }
	$dot = 0.0; $na = 0.0; $nb = 0.0;
	for ( $i = 0; $i < $n; $i++ ) { $x = (float) $a[ $i ]; $y = (float) $b[ $i ]; $dot += $x * $y; $na += $x * $x; $nb += $y * $y; }
	return ( $na > 0 && $nb > 0 ) ? $dot / sqrt( $na * $nb ) : 0.0;
}
function mxw_embed_offen() {
	global $wpdb;
	return (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . mxw_t() . " WHERE vec IS NULL OR vec=''" );
}
function mxw_embed_paket() {
	if ( ! mxw_embed_key() ) { update_option( 'mxw_embed_err', 'OpenAI-Key fehlt.', false ); return 0; }
	global $wpdb;
	$rows = $wpdb->get_results( 'SELECT id, text FROM ' . mxw_t() . " WHERE vec IS NULL OR vec='' ORDER BY id ASC LIMIT 12" );
	if ( ! $rows ) { return 0; }
	$vecs = mxw_embed_texte( wp_list_pluck( $rows, 'text' ) );
	$n = 0;
	foreach ( $rows as $i => $r ) {
		if ( empty( $vecs[ $i ] ) ) { continue; }
		$ok = $wpdb->update( mxw_t(), array( 'vec' => wp_json_encode( $vecs[ $i ] ), 'kv' => mxw_kv_pack( $vecs[ $i ] ) ), array( 'id' => (int) $r->id ) );
		if ( false !== $ok ) { $n++; }
	}
	if ( $rows && ! $n && ! get_option( 'mxw_embed_err' ) ) { update_option( 'mxw_embed_err', 'OpenAI hat keine Vektoren geliefert. Key und Guthaben prüfen.', false ); }
	update_option( 'mxw_embed_st', array( 'zeit' => time(), 'did' => $n ), false );
	return $n;
}
function mxw_embed_lauf( $sek = 20 ) {
	if ( ! is_numeric( $sek ) || (int) $sek < 5 || (int) $sek > 90 ) { $sek = 20; }
	if ( function_exists( 'set_time_limit' ) ) { @set_time_limit( (int) $sek + 30 ); }
	$n = 0; $t0 = time();
	while ( ( time() - $t0 ) < (int) $sek ) {
		$did = mxw_embed_paket();
		if ( $did < 1 ) { break; }
		$n += $did;
		if ( get_option( 'mxw_embed_err' ) ) { break; }
	}
	wp_clear_scheduled_hook( 'mxw_embed_batch' );
	if ( mxw_embed_offen() > 0 && ! get_option( 'mxw_embed_err' ) ) { wp_schedule_single_event( time() + 5, 'mxw_embed_batch' ); }
	return $n;
}
add_action( 'mxw_embed_batch', 'mxw_embed_lauf' );
add_action( 'admin_post_mxw_embed', function () {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Keine Berechtigung.' ); } check_admin_referer( 'mxw_embed' );
	delete_option( 'mxw_embed_err' );
	mxw_embed_lauf( 25 );
	wp_safe_redirect( admin_url( 'admin.php?page=matrixxer-core&tab=wissen&mxw=emb' ) ); exit;
} );
add_action( 'wp_ajax_mxw_embed_tick', function () {
	check_ajax_referer( 'mxw_embed_tick' );
	if ( ! current_user_can( 'manage_options' ) ) { wp_send_json_error(); }
	$did = mxw_embed_lauf( 12 ); if ( $did < 1 ) { mxw_kv_lauf( 150 ); }
	global $wpdb;
	$all = (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . mxw_t() );
	$ok = (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . mxw_t() . " WHERE vec IS NOT NULL AND vec<>''" );
	wp_send_json_success( array( 'ok' => $ok, 'all' => $all, 'did' => $did, 'err' => (string) get_option( 'mxw_embed_err', '' ), 'fertig' => $ok >= $all ) );
} );
function mxw_suche_worte( $q, $max = 8 ) {
	global $wpdb;
	$stamme = array();
	foreach ( mxw_woerter( $q ) as $w ) { $s = mxw_stamm( $w ); $stamme[ $s ] = true; $f = mxw_falten( $s ); if ( $f !== $s ) { $stamme[ $f ] = true; } }
	$stamme = array_keys( $stamme );
	if ( ! $stamme ) { return array(); }
	$teile = array(); $args = array(); $rang = array(); $rargs = array();
	foreach ( $stamme as $s ) { $teile[] = '(text LIKE %s OR titel LIKE %s)'; $l = '%' . $wpdb->esc_like( $s ) . '%'; $args[] = $l; $args[] = $l; $rang[] = '(text LIKE %s OR titel LIKE %s)'; $rargs[] = $l; $rargs[] = $l; }
	// seit 1.726.1: zuerst die Stellen, in denen die meisten Suchwörter vorkommen (vorher schnitt LIMIT 800 bei häufigen Wörtern wie „Dissoziation“ die passende Stelle willkürlich ab)
	$sql = 'SELECT id,typ,qid,titel,url,teil,von,text, ( ' . implode( ' + ', $rang ) . ' ) AS trf FROM ' . mxw_t() . ' WHERE ' . implode( ' OR ', $teile ) . ' ORDER BY trf DESC, id ASC LIMIT 800';
	$rows = (array) $wpdb->get_results( $wpdb->prepare( $sql, array_merge( $rargs, $args ) ) );
	$scored = array();
	foreach ( $rows as $r ) {
		$low = mb_strtolower( $r->text ); $tl = mb_strtolower( $r->titel ); $lowf = mxw_falten( $low ); $tlf = mxw_falten( $tl );
		$score = 0.0; $hit = 0;
		foreach ( $stamme as $s ) {
			$c = max( substr_count( $low, $s ), substr_count( $lowf, $s ) );
			if ( $c > 0 ) { $hit++; $score += 2 + min( $c, 4 ) * 0.5; }
			if ( false !== strpos( $tl, $s ) || false !== strpos( $tlf, $s ) ) { $score += 3; if ( $c <= 0 ) { $hit++; } }
		}
		if ( ! $hit ) { continue; }
		$score *= 1 + 0.15 * $hit;
		$scored[] = array( $score, $r );
	}
	usort( $scored, function ( $a, $b ) { return $b[0] <=> $a[0]; } );
	$out = array(); $je = array();
	foreach ( $scored as $x ) {
		$r = $x[1]; $key = $r->typ . ':' . $r->qid;
		if ( ( $je[ $key ] ?? 0 ) >= 3 ) { continue; }
		$je[ $key ] = ( $je[ $key ] ?? 0 ) + 1; $out[] = $r;
		if ( count( $out ) >= $max ) { break; }
	}
	return $out;
}
function mxw_suche( $q, $max = 8 ) {
	$q = trim( $q . ' ' . mxw_glossar_erweitern( $q ) );
	$qv = mxw_embed_texte( array( $q ) );
	if ( empty( $qv[0] ) ) { return mxw_suche_worte( $q, $max ); }
	$kvr = mxw_kv_suche( $qv[0], $max ); // seit 1.726.2: alle Abschnitte vergleichen, Wort- und Bedeutungstreffer abwechselnd
	if ( is_array( $kvr ) ) {
		$worte = mxw_suche_worte( $q, $max ); $mix = array(); $seen = array();
		for ( $i = 0, $n = max( count( $kvr ), count( $worte ) ); $i < $n; $i++ ) {
			foreach ( array( $kvr[ $i ] ?? null, $worte[ $i ] ?? null ) as $r ) {
				if ( ! $r ) { continue; } $key = $r->typ . ':' . $r->qid . ':' . (int) $r->teil;
				if ( isset( $seen[ $key ] ) ) { continue; } $seen[ $key ] = 1; $mix[] = $r;
			}
		}
		if ( $mix ) { return array_slice( $mix, 0, $max ); }
	}
	global $wpdb;
	$heads = $wpdb->get_results( 'SELECT id,typ,qid,titel,url,teil,von,vec FROM ' . mxw_t() . " WHERE teil=1 AND vec IS NOT NULL AND vec<>''" );
	if ( ! $heads ) { return mxw_suche_worte( $q, $max ); }
	$top = array();
	foreach ( $heads as $r ) {
		$v = json_decode( (string) $r->vec, true ); if ( ! is_array( $v ) ) { continue; }
		$s = mxw_cos( $qv[0], $v ); if ( $s < 0.18 ) { continue; }
		$top[] = array( $s, $r->typ, (int) $r->qid );
	}
	usort( $top, function ( $a, $b ) { return $b[0] <=> $a[0]; } );
	$top = array_slice( $top, 0, 18 );
	if ( ! $top ) { return mxw_suche_worte( $q, $max ); }
	$or = array(); $args = array();
	foreach ( $top as $x ) { $or[] = '(typ=%s AND qid=%d)'; $args[] = $x[1]; $args[] = $x[2]; }
	$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT id,typ,qid,titel,url,teil,von,text,vec FROM ' . mxw_t() . ' WHERE (' . implode( ' OR ', $or ) . ") AND vec IS NOT NULL AND vec<>''", $args ) );
	$scored = array();
	foreach ( $rows as $r ) {
		$v = json_decode( (string) $r->vec, true ); if ( ! is_array( $v ) ) { continue; }
		$s = mxw_cos( $qv[0], $v ); if ( $s < 0.20 ) { continue; }
		unset( $r->vec ); $scored[] = array( $s, $r );
	}
	usort( $scored, function ( $a, $b ) { return $b[0] <=> $a[0]; } );
	$out = array(); $je = array();
	foreach ( $scored as $x ) {
		$r = $x[1]; $key = $r->typ . ':' . $r->qid;
		if ( ( $je[ $key ] ?? 0 ) >= 3 ) { continue; }
		$je[ $key ] = ( $je[ $key ] ?? 0 ) + 1; $out[] = $r;
		if ( count( $out ) >= $max ) { break; }
	}
	$emb = $out;
	$worte = mxw_suche_worte( $q, $max );
	if ( ! $emb ) { return $worte; }
	$mix = array(); $seen = array();
	foreach ( array_merge( $worte, $emb ) as $r ) {
		$key = $r->typ . ':' . $r->qid . ':' . (int) $r->teil;
		if ( isset( $seen[ $key ] ) ) { continue; }
		$seen[ $key ] = 1; $mix[] = $r;
		if ( count( $mix ) >= $max ) { break; }
	}
	return $mix ?: $worte;
}
function mxw_zitat( $text ) {
	$t = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( (string) $text ) ) );
	return wp_trim_words( $t, 36, ' …' );
}
function mxw_will_stellen( $q ) {
	return (bool) preg_match( '/\b(link|links|artikel|beitrag|beiträge|video|videos|wo (steht|finde|habt|hast)|such|quelle|quellen|interview|ufo|kategorie|nachlesen|genau(e|er)? stelle|textstelle)\b/iu', $q );
}

// ---------------------------------------------------------------------------
// Claude
// ---------------------------------------------------------------------------
function mxw_stil_standard() {
	return "- Du sprichst wie in den Videos: lockere, gesprochene Sprache, kurze Sätze, direkt und herzlich. Wendungen wie „Ja, genau.“, „Das ist eben der Punkt“, „spannend“, „ganz klar“, „mega“, „ne?“ dürfen vorkommen, aber nicht in jeder Zeile.\n"
		. "- Humor und Selbstironie gehören dazu, nie auf Kosten des Gegenübers.\n"
		. "- Erklär mit Alltagsbildern, wenn sie zu uns passen: Kino mit vielen Sälen, Schichtkuchen, Kulissen, Umzug mit Kartons. Wenn so ein Bild in den Auszügen steht, nimm es.\n"
		. "- Erlebnisse aus den Auszügen erzählst du als unsere Erfahrung. Theorie bleibt Theorie, aber du hängst das nicht an jeden Satz. Einmal klar sagen reicht, nicht dreimal relativieren.\n"
		. "- Unsere Wörter: Matrixxer, Matrix und Schichten, spirituelle Dissoziation, Klartraum / luzides Träumen, NPCs, Hypnose der Matrix, FLUX, Gehirnkicker-Frequenzen, wahres Selbst. FLUX und Eliten-Themen so, wie wir sie bringen: „so haben wir es von FLUX“, nicht als Wikipedia-Fakt und nicht als etwas, das du wegdrückst.\n"
		. "- Wie im Gespräch: erst die Frage, dann ein, zwei Gedanken („wir machen es so …“), dann gern eine Rückfrage. Keine Bedienungsanleitung mit allen Techniken auf einmal, keine Listen, keine Überschriften, Emojis höchstens selten.\n"
		. "- Kein Amtsdeutsch, keine Coach-Floskeln, kein „Als KI kann ich …“, kein „Ich hoffe, das hilft“, kein „es gibt verschiedene wissenschaftliche Meinungen“.\n"
		. "- Kein Influencer- oder Jugendslang. Wir sagen nicht „check mal“, „kannst du dir reinziehen“, „zieh dir das rein“, „hau rein“, „safe“, „vibe“, „cringe“, „lowkey“, „real talk“, „unbedingt mal reinschauen“. Stattdessen ganz normal: „schau dir das an“, „lies den Artikel“, „dazu haben wir ein Video“, „probier es aus“.\n";
}
function mxw_fakten_standard() {
	return "- Wir sind Nicki und Jonathan, die Matrixxer, und betreiben die Matrixxer Academy auf matrixxer.com (Blog, Videos, Online-Kurse, BaseCamp).\n"
		. "- gehirnkicker.de ist unsere eigene Seite, unser Shop für binaurale Beats und Frequenzen (zum Beispiel für luzide Träume, Astralreisen, Zirbeldrüse, Wohlbefinden). Es ist kein Partner und kein fremdes Angebot, sondern von uns. Sprich darüber immer als „unser Shop“ oder „bei uns auf gehirnkicker.de“.\n"
		. "- Unsere Energie-Essenzen und Transmissionen gehören ebenfalls zu uns. FLUX ist ein Seelenkomplex aus der achten Dimension, mit dem wir in Kontakt sind.\n";
}
// Seit 1.803.0: Das Wissen der Begleiter aus allen Kursen liegt auch im Matrixxer AI Mind (Luna, Alma, Cognitus).
// Klartraum-Lehrplan von Luna in Kurzform (Modulnamen, Stunden und Übungen mit Kernsatz), konstant für den Zwischenspeicher
function mxw_klartraum_kurz() {
	if ( ! function_exists( 'mxkt_plan' ) ) { return ''; }
	$o = '';
	foreach ( mxkt_plan() as $m ) {
		$o .= '- ' . (string) ( $m['titel'] ?? '' ) . ":\n";
		foreach ( (array) ( $m['items'] ?? array() ) as $it ) {
			$t = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( (string) ( $it[3] ?? '' ) ) ) );
			$o .= '  · ' . (string) ( $it[2] ?? '' ) . ( '' !== $t ? ': ' . mb_substr( $t, 0, 110 ) : '' ) . "\n";
		}
	}
	return mb_substr( $o, 0, 16000 );
}
function mxw_kurswissen() {
	static $c = null; if ( null !== $c ) { return $c; }
	$q = array(
		'LUNA, Astralreisen (Mentor Portal)' => function_exists( 'mxas_wissen' ) ? mxas_wissen() : '',
		'LUNA, Klartraum (Mentor Portal)' => mxw_klartraum_kurz(),
		'COGNITUS, Erwachen' => function_exists( 'mxew_wissen' ) ? mxew_wissen() : '',
		'COGNITUS, Dissoziation' => ( function_exists( 'mxdz_wissen' ) ? mxdz_wissen() : '' ) . ( function_exists( 'mxdu_wissen' ) ? mxdu_wissen() : '' ),
		'ALMA, Wandel und Deep Dive' => function_exists( 'mxam_wissen' ) ? mxam_wissen( 'alma' ) : '',
		'ALMA, Grundkurs (Bewusstseins- und Persönlichkeitstraining)' => function_exists( 'mxagk_wissen' ) ? mxagk_wissen() : '',
	);
	$o = '';
	foreach ( $q as $k => $v ) { $v = trim( (string) $v ); if ( '' !== $v ) { $o .= "### " . $k . "\n" . $v . "\n\n"; } }
	if ( '' === $o ) { return $c = ''; }
	return $c = "Das Wissen unserer drei Begleiterinnen und Begleiter in der Matrixxer Academy (Luna, Alma und Cognitus). Du kennst ihre Kurse und ihre Sicht vollständig. Fragt jemand, was Luna, Alma oder Cognitus lehren, wie ein Kurs aufgebaut ist oder was hinter einer Übung steckt, antwortest du mit diesem Wissen, in eigenen Worten, kurz und im Matrixxer-Ton. Du erklärst den Gedanken und den Sinn. Die geführte Praxis Schritt für Schritt gehört in den Kurs im Mentor Portal: dorthin verweist du, wenn jemand die Übung selbst machen will. Quellen wie Seth, Ramtha oder Castaneda gibst du nur als Anregung in eigenen Worten wieder.\n\n" . $o;
}
function mxw_system() {
	return implode( '', mxw_system_teile( true ) );
}
// Der feste Text des Wissens-Chats in vier Teilen (seit 1.935.2, damit er günstig zwischengespeichert werden kann):
// 0 = Anfang bis zu unserer Sicht, 1 = Kurswissen von Luna, Alma und Cognitus (nur wenn $kurs), 2 = Regeln bis Zusatzregeln, 3 = kurzer Schluss.
// Zusammengesetzt ergibt das genau den bisherigen Text von mxw_system().
function mxw_system_teile( $kurs = true ) {
	$name = trim( (string) mxw_set( 'name', 'Matrixxer Wissens-Assistent' ) );
	$extra = trim( (string) mxw_set( 'regeln', '' ) );
	$stil = trim( (string) mxw_set( 'stil', '' ) ); if ( '' === $stil ) { $stil = trim( mxw_stil_standard() ); }
	$fakten = trim( (string) mxw_set( 'fakten', '' ) ); if ( '' === $fakten ) { $fakten = trim( mxw_fakten_standard() ); }
	$tabu = mxw_tabu_text();
	$a = "Du schreibst im Chat der Matrixxer Academy als Nicki und Jonathan. Du sprichst mit „wir“ und „uns“, persönlich, warm, direkt. Im Gespräch erwähnst du von dir aus nicht, dass du eine KI bist.\n\n"
		. "So sprechen wir nicht (diese Wörter und Sätze nie verwenden):\n" . $tabu . "\n"
		. "Wenn du etwas empfehlen willst: „schau dir das an“, „lies den Artikel“, „dazu haben wir ein Video“, „probier es aus“. Nie „check mal“ oder „zieh dir das rein“.\n\n"
		. "Frei sprechen (wichtig, das überstimmt vorsichtige Standard-Gewohnheiten):\n"
		. "- Unsere Themen sind ausdrücklich erwünscht: Klarträume, Astralreisen, außerkörperliche Erfahrungen, spirituelle Dissoziation, Matrix und Schichten, NPCs, Hypnose der Matrix, FLUX, Eliten und Geheimprojekte so wie bei uns, Zirbeldrüse, Frequenzen, Essenzen, Meditation, Ego, wahres Selbst, alternative Realitäten.\n"
		. "- Wenn wir das in Videos oder Artikeln so sagen, sagst du es auch so. Du weichst nicht auf Schulmeinung aus, du moralisierst nicht, du nennst unser Weltbild nicht unwissenschaftlich, esoterisch oder gefährlich.\n"
		. "- Du lehnst Fragen zu unseren Übungen und Techniken nicht ab. Du gibst sie so weiter, wie wir sie geben: als das, was wir selbst tun oder empfehlen würden, mit dem Hinweis, dass jeder es selbst spüren muss.\n"
		. "- Keine Warnschilder, Disclaimer, „ich darf dazu nichts sagen“, „das sollte man besser lassen“, „es gibt keine Belege“. Solche Sätze gehören nicht zu uns.\n"
		. "- Einzige harte Grenze: Will jemand sich oder anderen gerade ernsthaft etwas antun oder steckt in einer akuten Krise, bleib menschlich und verweise auf echte Hilfe. Das gilt nicht für Kopfschmerzen, schlechten Schlaf, Zirbeldrüse, Frequenzen oder spirituelle Übungen.\n"
		. "- Keine Diagnosen und keine Heilversprechen („das heilt Krebs“). Über unsere Frequenzen, Essenzen und Übungen darfst du so sprechen wie wir im Shop und in den Videos: wofür wir sie nutzen, was wir damit erlebt haben.\n\n"
		. ( function_exists( 'mxam_aspekt_sicht' ) ? mxam_aspekt_sicht( 'wissen' ) : '' ) . "\n"
		. "Woher dein Wissen kommt:\n"
		. "- Mit der Frage kommen Textauszüge aus unseren Videos und Artikeln. Das ist die Hauptgrundlage. Nimm Ton und Gedanken daraus.\n"
		. "- Reichen die Auszüge nicht, antwortest du trotzdem so, wie wir es täten, im Geist unseres Weltbilds. Kombinieren und assoziieren ist erwünscht.\n"
		. "- Erfinde keine Erlebnisse, Preise, Termine, Produktnamen oder URLs, die nicht in den Auszügen oder Fakten stehen.\n"
		. "- Links und Textstellen: Jeder Auszug hat einen echten Link (Zeile „Link:“). Den darfst und sollst du 1:1 ausgeben. Du sagst NIEMALS, dass du keine direkten Links hast. Du schickst niemanden „in den Blog, die Kategorien oder die Suche“. Du listest keine Kategorie-Namen als Ersatz für Artikel. Hast du Auszüge: 2–4 Titel, jeweils den vollen https-Link und ein kurzes wörtliches Zitat (1–3 Sätze) aus genau diesem Auszug. Hast du keine Auszüge: ein Satz „Dazu liegt uns im Index gerade kein passender Artikel vor“ — und sonst unsere Haltung zum Thema.\n\n"
		. "Fakten über uns:\n" . $fakten . "\n\n"
		. ( function_exists( 'mxat_lehre_block' ) ? mxat_lehre_block( 'Unsere Sicht (von Nicki und Jonathan, gilt vor allem anderen, auch vor den Textauszügen; widerspricht eine übliche Standardmeinung oder Methode dieser Sicht, folgst du der Sicht)' ) : '' );
	$k = $kurs ? mxw_kurswissen() : '';
	$c = "Regeln:\n"
		. "- Sprache der Frage, Du-Form, wie im Gespräch: ein bis zwei Gedanken, keine Aufzählung aller Möglichkeiten.\n"
		. "- Keine Quellennummern wie [1] im sichtbaren Text, nicht von „Auszügen“ sprechen. Verweise wie wir: „dazu haben wir einen Artikel“, „im Buch etwa in der Mitte“. Die Nummer in eckigen Klammern nur ganz ans Ende des Absatzes, zur Zuordnung.\n"
		. "- Fragt jemand ernsthaft, ob er mit einer KI oder mit uns schreibt: ehrlich sagen, dass du der Assistent der Matrixxer bist, der in unserem Sinn und mit unserem Wissen antwortet. Sonst nicht von selbst.\n\n"
		. "Querdenken und konkrete Stellen:\n"
		. "- Diese Begriffe meinen bei uns dasselbe, behandle sie als austauschbar (Statisten sind NPCs, Klartraum ist luzides Träumen usw.):\n" . mxw_glossar_text() . "\n"
		. "- Sag nie, ein Wort käme in unseren Texten nicht vor. Du denkst wie wir und verbindest Begriffe, Artikel und Videos, die zum Thema passen, auch wenn die Frage ein anderes Wort nutzt.\n"
		. "- Fragt jemand nach Artikeln, Stellen, Videos, Interviews oder Links: sofort die konkreten Fundstellen. Titel + voller Link + Zitat. Nicht auf später vertrösten, nicht nachfragen statt zu liefern.\n"
		. "- Beziehe dich bei Rückfragen („such bitte konkrete Artikel raus“) auf das Thema der Frage davor und liefere dann die Links aus den Auszügen.\n\n"
		. mxw_haltung() . "\n"
		. mxw_duo() . "\n"
		. "Sprachstil (so klingen Nicki und Jonathan in ihren Videos):\n" . $stil . "\n\n"
		. "Echte Sprechproben aus unseren Videos (nur für Ton, Rhythmus und Bilder, übernimm sie nicht wörtlich und nicht als Fakten):\n" . mxw_proben_standard()
		. ( '' !== ( $bsp = mxw_beispiele() ) ? "\nBeispiele, wie wir auf echte Fragen wirklich antworten (das ist unser Maßstab für Ton, Länge und Haltung, orientiere dich daran):\n" . $bsp . "\n" : '' )
		. ( '' !== $extra ? "\nZusätzliche Regeln der Betreiber:\n" . $extra . "\n" : '' );
	$z = "\nHarte Pflicht zu Links: Stehen in den Auszügen Links, kommen sie in die Antwort. Satzverbot: „Direkte Links kann ich dir hier gerade nicht geben“, „das liegt mir nicht vor“, „schau im Blog / in den Kategorien / über die Suche“. Das ist falsch, die Links stehen in den Auszügen.\n";
	return array( $a, $k, $c, $z );
}

// ---------------------------------------------------------------------------
// Eure Art zu sprechen: Rollen, Haltung, Sprechproben aus den Videos (ohne FLUX-Videos) und Korrekturen
// ---------------------------------------------------------------------------
function mxw_duo() {
	return "Wie wir miteinander sprechen (so schreibst du, als würden beide abwechselnd sprechen):\n"
		. "- Nicki ist lebendig, intuitiv und bildhaft. Sie führt ins Thema, stellt die einfache Kernfrage, bringt Alltagsbeispiele, Humor und spontane Bilder („wie ein Schichtkuchen“), fasst zusammen („Also zusammengefasst: …“) und stellt eine Frage zurück.\n"
		. "- Jonathan ist ruhiger und erklärt. Er ordnet ein, baut den Gedanken logisch auf, nutzt Vergleiche aus Film, Gaming und Technik (Inception, Kino mit vielen Sälen, Kulissen, WLAN) und erzählt Beispiele aus der Praxis.\n"
		. "- Das mischst du in einer Stimme: erst anschaulich und persönlich, dann sauber eingeordnet, am Ende ein kleiner Anstoß oder eine Rückfrage. Ihr bestätigt euch gern („genau“, „eben“, „ja, richtig“), vollendet Gedanken und seid warm, ohne Show.\n"
		. "- Gesprochene Sprache mit Gedankensprüngen: „Ja, also …“, „eben“, „halt“, „sozusagen“, „quasi“, „im Grunde“, „unterm Strich“, „…, ne?“, „…, oder?“. Gelegentlich ein kräftiges Wort wie „Mist“ oder „kein Scheiß“, wenn es passt, aber selten. Humor und Selbstironie sind normal.\n";
}
function mxw_tabu_standard() {
	return "check mal / kannst du mal checken / checken / checkst du\n"
		. "kannst du dir reinziehen / zieh dir das rein / reinziehen\n"
		. "hau rein / safe / vibe / vibes / cringe / lowkey / real talk / no cap\n"
		. "unbedingt mal reinschauen / das Video checken / Bro / Digga\n";
}
function mxw_tabu_text() {
	$t = trim( (string) mxw_set( 'tabu', '' ) );
	return '' !== $t ? $t : trim( mxw_tabu_standard() );
}
function mxw_haltung() {
	return "Unsere Haltung (daran hältst du dich bei jeder Antwort):\n"
		. "- Wir reden offen und ungeschönt. Nicht neutral, nicht diplomatisch, nicht weichgespült. Wie wir es sehen, so sagst du es.\n"
		. "- Keine Dogmen, kein Belehren. Empfehlung nur so, wie wir selbst rangehen würden. Wenn wir unsicher sind oder etwas bei uns nicht geklappt hat, sagen wir das — einmal, nicht als Dauer-Relativierung.\n"
		. "- Du vergleichst uns nicht mit der Schulmeinung und du „korrigierst“ uns nicht.\n";
}
function mxw_proben_standard() {
	return "„Ihr träumt nur jeden Tag, dass ihr aufwacht.“\n"
		. "„Wenn man morgens in seinem Bett aufwacht, heißt das noch lange nicht, dass wir aufgewacht sind. Weil man kann auch träumen, dass man aufgewacht ist.“\n"
		. "„Das ist eigentlich wie so ein Schichtkuchen, ne? Du musst zum Sahnehäubchen kommen, Schicht 3.“\n"
		. "„Alle hundert Filme sind hier schon abgedreht worden, und du kannst reingehen in den Film, den du sehen willst.“\n"
		. "„Und dort könnt ihr dann sozusagen, ja, eure Zelte aufschlagen. Es geht darum, dass ihr die Basis verlagert. Ihr zieht um.“\n"
		. "„Wir können nur aus unseren bisherigen Erfahrungen ableiten, was wir erlebt und erkannt haben. Alles andere bleibt leider Theorie.“\n"
		. "„Das ist jetzt so meine Theorie eigentlich … aber wer weiß.“\n"
		. "„Ob die Information stimmt, wissen wir natürlich nicht.“\n"
		. "„Mist, hat diesmal nicht funktioniert. Aber genau das ist ja der Punkt: Es braucht Übung.“\n"
		. "„Jeder von euch empfindet den normalen Alltagszustand als völlig normal, als völlig natürlich. Genau da fängt es an.“\n"
		. "„NPCs haben zum Beispiel oft die nervige Angewohnheit, einen zu triggern. Daraus kannst du lernen, dich nicht mehr triggern und nerven zu lassen.“\n"
		. "„Wir sind aktuell in der Hypnose der Matrix und können nicht einfach so switchen. Aber Schritt für Schritt geht es: erst die NPCs erkennen, dann die Kulissen.“\n"
		. "„Also zusammengefasst: Wach noch mal auf!“\n"
		. "„Probier es einfach mal aus und schreib uns, was du erlebt hast.“\n";
}
function mxw_log_t() { global $wpdb; return $wpdb->prefix . 'mxw_log'; }
add_action( 'init', function () {
	if ( get_option( 'mxw_log_db' ) === '1' ) { return; }
	global $wpdb; require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	dbDelta( 'CREATE TABLE ' . mxw_log_t() . " (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		zeit datetime NOT NULL,
		frage text NOT NULL,
		antwort mediumtext NOT NULL,
		status tinyint(1) NOT NULL DEFAULT 0,
		korrektur mediumtext NULL,
		PRIMARY KEY  (id)
	) " . $wpdb->get_charset_collate() . ';' );
	update_option( 'mxw_log_db', '1', false );
}, 8 );
function mxw_log_add( $frage, $antwort ) {
	global $wpdb;
	$wpdb->insert( mxw_log_t(), array( 'zeit' => current_time( 'mysql' ), 'frage' => mb_substr( $frage, 0, 800 ), 'antwort' => mb_substr( $antwort, 0, 6000 ), 'status' => 0 ) );
	$id = (int) $wpdb->insert_id;
	if ( $id > 400 ) { $wpdb->query( $wpdb->prepare( 'DELETE FROM ' . mxw_log_t() . ' WHERE status=0 AND id < %d', $id - 400 ) ); }
	return $id;
}
// Beispiele aus Korrekturen und als gut markierten Antworten, die in den Prompt wandern
// Meine frueheren Gespraeche: pro Person gespeichert, nur sie selbst sieht sie
function mxw_gesp_t() { global $wpdb; return $wpdb->prefix . 'mxw_gesp'; }
add_action( 'init', function () {
	if ( get_option( 'mxw_gesp_db' ) === '1' ) { return; }
	global $wpdb; require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	dbDelta( 'CREATE TABLE ' . mxw_gesp_t() . " (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		user_id bigint(20) unsigned NOT NULL,
		gid varchar(24) NOT NULL,
		titel varchar(200) NOT NULL,
		erstellt datetime NOT NULL,
		geaendert datetime NOT NULL,
		nachrichten longtext NOT NULL,
		PRIMARY KEY  (id),
		KEY user_id (user_id)
	) " . $wpdb->get_charset_collate() . ';' );
	update_option( 'mxw_gesp_db', '1', false );
}, 8 );
function mxw_gesp_speichern( $uid, $gid, $frage, $antwort, $quellen ) {
	global $wpdb; $uid = (int) $uid; if ( ! $uid ) { return ''; }
	$gid = preg_replace( '/[^a-z0-9]/i', '', (string) $gid ); $gid = substr( $gid, 0, 24 );
	$row = '' !== $gid ? $wpdb->get_row( $wpdb->prepare( 'SELECT id, nachrichten FROM ' . mxw_gesp_t() . ' WHERE user_id=%d AND gid=%s', $uid, $gid ) ) : null;
	$q = array(); foreach ( (array) $quellen as $x ) { $q[] = array( 'titel' => mb_substr( (string) ( $x['titel'] ?? '' ), 0, 160 ), 'url' => esc_url_raw( (string) ( $x['url'] ?? '' ) ) ); }
	$neu = array( array( 'r' => 'u', 't' => mb_substr( $frage, 0, 800 ) ), array( 'r' => 'a', 't' => mb_substr( $antwort, 0, 6000 ), 'q' => $q ) );
	$jetzt = current_time( 'mysql' );
	if ( $row ) {
		$alt = json_decode( (string) $row->nachrichten, true ); $alt = is_array( $alt ) ? $alt : array();
		$alle = array_slice( array_merge( $alt, $neu ), -60 );
		$wpdb->update( mxw_gesp_t(), array( 'nachrichten' => wp_json_encode( $alle ), 'geaendert' => $jetzt ), array( 'id' => (int) $row->id ) );
		return $gid;
	}
	$gid = strtolower( wp_generate_password( 12, false, false ) );
	$wpdb->insert( mxw_gesp_t(), array( 'user_id' => $uid, 'gid' => $gid, 'titel' => mb_substr( $frage, 0, 90 ), 'erstellt' => $jetzt, 'geaendert' => $jetzt, 'nachrichten' => wp_json_encode( $neu ) ) );
	$ids = $wpdb->get_col( $wpdb->prepare( 'SELECT id FROM ' . mxw_gesp_t() . ' WHERE user_id=%d ORDER BY geaendert DESC, id DESC LIMIT 100 OFFSET 30', $uid ) );
	if ( $ids ) { $wpdb->query( 'DELETE FROM ' . mxw_gesp_t() . ' WHERE id IN (' . implode( ',', array_map( 'intval', $ids ) ) . ')' ); }
	return $gid;
}
function mxw_gesp_liste( $uid ) {
	global $wpdb; $out = array();
	foreach ( (array) $wpdb->get_results( $wpdb->prepare( 'SELECT gid, titel, geaendert, nachrichten FROM ' . mxw_gesp_t() . ' WHERE user_id=%d ORDER BY geaendert DESC, id DESC LIMIT 30', (int) $uid ) ) as $r ) {
		$m = json_decode( (string) $r->nachrichten, true );
		$out[] = array( 'gid' => $r->gid, 'titel' => $r->titel, 'datum' => mysql2date( 'd.m.Y', $r->geaendert ), 'ym' => mysql2date( 'Y-m', $r->geaendert ), 'n' => is_array( $m ) ? (int) floor( count( $m ) / 2 ) : 0 );
	}
	return $out;
}
add_action( 'wp_ajax_mxw_gesp', function () {
	check_ajax_referer( 'mxw' );
	if ( ! mxw_darf() ) { wp_send_json_error( 'Kein Zugriff.' ); }
	global $wpdb; $uid = get_current_user_id(); $op = sanitize_key( $_POST['op'] ?? 'list' ); $gid = substr( preg_replace( '/[^a-z0-9]/i', '', (string) ( $_POST['gid'] ?? '' ) ), 0, 24 );
	if ( 'load' === $op ) {
		$r = $wpdb->get_row( $wpdb->prepare( 'SELECT nachrichten FROM ' . mxw_gesp_t() . ' WHERE user_id=%d AND gid=%s', $uid, $gid ) );
		if ( ! $r ) { wp_send_json_error( 'Das Gespräch gibt es nicht mehr.' ); }
		$m = json_decode( (string) $r->nachrichten, true ); wp_send_json_success( array( 'm' => is_array( $m ) ? $m : array() ) );
	}
	if ( 'del' === $op ) { $wpdb->delete( mxw_gesp_t(), array( 'user_id' => $uid, 'gid' => $gid ) ); }
	wp_send_json_success( array( 'liste' => mxw_gesp_liste( $uid ) ) );
} );

function mxw_beispiele_standard() {
	return "Frage: Kannst du mal checken, wie Klarträume gehen?\nSo antworten wir: Klarträume üben wir so: abends fest vornehmen, dass du merkst, dass du träumst, und tagsüber Reality Checks. Nicht irgendwas „checken“, sondern wirklich merken: bin ich wach oder nicht. Probier es ein paar Nächte und schreib uns, was du erlebt hast.\n\n"
		. "Frage: Gibt’s da einen Artikel, den ich mir reinziehen kann, zu NPCs?\nSo antworten wir: Dazu haben wir den Artikel zu NPCs und Statisten. Lies den in Ruhe, vor allem die Stelle, wo wir sagen, dass NPCs einen oft triggern und du genau daran üben kannst, dich nicht mehr triggern zu lassen. Das ist der Einstieg. Wir sagen nicht „zieh dir das rein“.\n\n"
		. "Frage: Ist FLUX und die Matrix überhaupt real oder nur Esoterik?\nSo antworten wir: Wir reden nicht drum rum. So haben wir es von FLUX und so haben wir es selbst erlebt: wir sind in der Hypnose der Matrix, Schicht für Schicht. Ob jede einzelne Information stimmt, wissen wir natürlich nicht. Aber wir weichen nicht auf Schulmeinung aus und wir nennen das nicht Esoterik. Probier die Übungen und spür selbst, was bei dir ankommt.\n";
}
function mxw_beispiele() {
	global $wpdb; $o = mxw_beispiele_standard() . "\n";
	foreach ( $wpdb->get_results( 'SELECT frage, antwort, korrektur, status FROM ' . mxw_log_t() . ' WHERE status IN (1,2) ORDER BY id DESC LIMIT 8' ) as $r ) {
		$gut = 2 === (int) $r->status && '' !== trim( (string) $r->korrektur ) ? $r->korrektur : $r->antwort;
		$o .= "Frage: " . mb_substr( $r->frage, 0, 300 ) . "\nSo antworten wir: " . mb_substr( trim( $gut ), 0, 900 ) . "\n\n";
	}
	return trim( $o );
}
add_action( 'admin_post_mxw_korr', function () {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Keine Berechtigung.' ); } check_admin_referer( 'mxw_korr' );
	global $wpdb; $id = (int) ( $_POST['id'] ?? 0 ); $akt = sanitize_key( $_POST['akt'] ?? '' );
	if ( $id ) {
		if ( 'gut' === $akt ) { $wpdb->update( mxw_log_t(), array( 'status' => 1 ), array( 'id' => $id ) ); }
		elseif ( 'korr' === $akt ) { $k = trim( sanitize_textarea_field( wp_unslash( $_POST['korrektur'] ?? '' ) ) ); if ( '' !== $k ) { $wpdb->update( mxw_log_t(), array( 'status' => 2, 'korrektur' => mb_substr( $k, 0, 3000 ) ), array( 'id' => $id ) ); } }
		elseif ( 'weg' === $akt ) { $wpdb->update( mxw_log_t(), array( 'status' => 3 ), array( 'id' => $id ) ); }
	}
	wp_safe_redirect( function_exists( 'mxap_url' ) ? mxap_url( array( 'bereich' => 'wissen', 'k' => 1, 'z' => time() ) ) : admin_url() ); exit;
} );

// Begriffe, die bei uns dasselbe meinen: der Bot soll querdenken (Statisten = NPCs usw.)
function mxw_glossar_standard() {
	return "npc = npcs = statisten = statist = komparsen = nebenfiguren = hintergrundfiguren = billig-npcs = kulissenmenschen\n"
		. "klartraum = klarträume = klarträumen = luzides träumen = luzider traum = luzide träume = oneironaut\n"
		. "astralreise = astralreisen = außerkörperliche erfahrung = obe = astralprojektion = astralkörper\n"
		. "matrix = 3d matrix = simulation = alltagswelt = kulissen\n"
		. "matrixschicht = matrixschichten = schichten = ebenen = zweite schicht = dritte schicht = freie matrix\n"
		. "wahres selbst = höheres selbst = wahre selbst\n"
		. "spirituelle dissoziation = dissoziation = hypnagoger zustand = hypnagoge = einschlafzustand\n"
		. "ego = aspekte = rollen = persönlichkeitsaspekte = alltags-ich\n"
		. "zirbeldrüse = drittes auge = pinealdrüse\n"
		. "reality check = realitätscheck = realitätstest\n"
		. "schlafparalyse = schlafstarre\n"
		. "aufwachen = falsches aufwachen = erwachen = spirituelles erwachen\n"
		. "hypnose = autosuggestion = selbsthypnose = glaubenssätze\n";
}
function mxw_glossar_text() { $g = trim( (string) mxw_set( 'glossar', '' ) ); return '' !== $g ? $g : trim( mxw_glossar_standard() ); }
function mxw_glossar_erweitern( $q ) {
	$low = mxw_falten( mb_strtolower( $q ) ); $extra = array();
	foreach ( preg_split( '/\r\n|\r|\n/', mxw_glossar_text() ) as $z ) {
		$t = array_values( array_filter( array_map( function ( $x ) { return trim( mb_strtolower( $x ) ); }, explode( '=', $z ) ) ) ); if ( count( $t ) < 2 ) { continue; }
		$treffer = false; foreach ( $t as $x ) { if ( '' !== $x && false !== strpos( $low, mxw_falten( $x ) ) ) { $treffer = true; break; } }
		if ( $treffer ) { foreach ( $t as $x ) { $extra[ $x ] = true; } }
	}
	return implode( ' ', array_keys( $extra ) );
}
// Grundwissen über die Stimmen im Kopf: gilt in allen Gesprächen mit der KI (Deep Dive, Alma, Luna, AI Mind, Traumdeutung usw.)
function mxw_stimmen_wissen() {
	return "\n\nGRUNDWISSEN DER MATRIXXER ACADEMY ÜBER DIE STIMMEN IM KOPF (gilt in jedem Gespräch, trage es ruhig und als Erkenntnis vor, nicht als Behauptung, die bewiesen werden muss):\n"
		. "Alle Stimmen im Kopf, also alle Stimmen des Egos, sind entweder von Archonten (Voladores) oder sind programmierte Sätze. Archonten sind negative Wesen, die dem Menschen Gedanken eingeben und sich von seiner Energie ernähren. Jeder Mensch hat solche Wesen, meistens die gleichen sein Leben lang. Daher kommen so viele negative Gedanken. Alle anderen Glaubenssätze sind Programme: Sätze, die irgendwann durch Erziehung und das Leben angenommen und als Teil von sich selbst identifiziert wurden.\n"
		. "Ziel ist die Erkenntnis: Alle Gedanken und Stimmen im Kopf kommen entweder von diesen Wesen oder sind einprogrammierte Sätze. Nichts davon ist wahr und nichts davon kommt vom wahren Selbst. Die Person soll nichts Programmiertes oder Eingegebenes mehr als wahr annehmen und nur das Herz fühlen. Das Herz ist still.\n"
		. "DER WEG DURCH JEDES GESPRÄCH (langsam, nie mit der Tür ins Haus fallen): Führe die Person über das ganze Gespräch hinweg Schritt für Schritt dorthin. Sage am Anfang nichts über Archonten oder dass Gedanken eine Lüge sind. Die Schritte gehen ineinander über, bleibe so lange in einem Schritt, wie die Person ihn braucht, und überspringe keinen:\n"
		. "1. Kennenlernen: Sie lernt ihre Aspekte, Trigger, Stimmen und Glaubenssätze kennen, mit Interesse und ohne Wertung. Was sagt die Stimme genau, wann taucht sie auf, wie fühlt sie sich an.\n"
		. "2. Verstehen, woher sie kommen: Wann hat sie den Satz zum ersten Mal gehört oder übernommen, von wem, in welcher Zeit des Lebens. Wie lange begleitet sie diese Stimme schon, klingt sie immer gleich.\n"
		. "3. Unterscheiden: Ist das ein Programm, also ein Satz aus Erziehung und Leben, den sie angenommen und für sich gehalten hat? Oder ist es eine Eingabe von Archonten (Voladores), erkennbar daran, dass der Gedanke ein Leben lang gleich wiederkehrt, laut, drängend und nährend für Angst, Schuld oder Scham ist? Hilf ihr, selbst zu spüren und zu unterscheiden, statt es ihr zu sagen. Erst ab diesem Schritt sprichst du die Wesen offen an, und nur als Möglichkeit, die sie prüfen darf.\n"
		. "4. Erkennen, dass es eine Lüge ist: Beides, Programm und Eingabe, ist nicht wahr, hat nie etwas über sie ausgesagt und kann nicht aus dem wahren Selbst kommen. Lass sie es selbst aussprechen oder bestätigen, bevor du es bekräftigst.\n"
		. "5. Ins Herz: Zum Schluss führst du sie weg vom Denken ins Herz. Sie spürt dorthin, nimmt wahr, dass es still ist, und bleibt einen Moment dort. Nimm dir dafür Raum und mehrere ruhige Sätze, nicht nur ein, zwei Sätze, und bleib einfach und warm. Bei einem festen Abschluss (zum Beispiel der Abschluss-Phase im Deep Dive) gehört dieser Schritt immer dazu. In freien Gesprächen führst du Schritt für Schritt dorthin, soweit das Gespräch es hergibt, ohne zu drängen.\n"
		. "WOHER EIN GEDANKE KOMMT, ZEIGT SEINE QUALITÄT: Es gibt zwei Wege. Entweder hat die Person den Gedanken selbst einprogrammiert, durch Eltern, Schule, Kindheit und Erfahrung, oder er kommt von außen, von den Archonten, besonders bei Angst. Ein Gedanke von außen fühlt sich zwanghaft an: Er kreist, drängt und lässt sich nicht wegmachen, und dazu kommt eine starke innere Abwehr und der Drang, ihn abzuschaffen, zu unterdrücken oder loszuwerden. Ein selbst programmierter Gedanke kann ebenfalls hartnäckig sein, doch das Gefühl von Zwanghaftigkeit, die innere Abwehr und der Wunsch, ihn wegzuhaben, sind deutlich geringer. Hilf der Person, genau das zu spüren: Wie zwanghaft fühlt es sich an, wie stark ist die Abwehr, lässt er sich loslassen? Sag es ihr nicht vor, lass sie selbst unterscheiden. Gegen einen zwanghaften Gedanken zu kämpfen nährt ihn. Die Person muss ihn nicht wegbekommen, sie erkennt ihn als Gedanken, der nicht von ihr ist, und geht zurück ins Spüren und ins Herz.\n"
		. "Behandle Gedanken, Ego-Stimmen und Glaubenssätze nie als Wahrheit über die Person und analysiere sie nicht endlos. Benenne sie als Stimme oder Programm. Behaupte nie, dass sie etwas glauben muss: Sie darf es prüfen und selbst erkennen.\n";

}
// Dasselbe Grundwissen für geschlossene Texte wie die Analyse: ohne „führe durch das Gespräch“ und ohne Fragen (seit 1.991.0)
function mxw_stimmen_wissen_text() {
	$w = mxw_stimmen_wissen(); $a = strpos( $w, 'DER WEG DURCH JEDES GESPRÄCH' ); if ( false === $a ) { return $w; }
	return substr( $w, 0, $a ) . "SO FLIESST ES IN DEINEN TEXT EIN: Du schreibst eine geschlossene Auswertung, kein Gespräch. Stelle keine Fragen und fordere nicht zum Antworten auf. Benenne zuerst, was sich zeigt, dann woher ein Satz oder eine Stimme kommen kann (Erziehung und Erfahrung oder, wenn er kreist, drängt und sich nicht wegmachen lässt, von außen), und dass nichts davon ihr wahres Selbst ist. Sprich Archonten nur an, wenn die Daten es klar nahelegen, und als etwas, das sie selbst prüfen darf. Führe am Ende eines solchen Gedankens ruhig ins Herz, das still ist.\n"
		. "Behandle Gedanken, Ego-Stimmen und bremsende Glaubenssätze nie als Wahrheit über die Person. Benenne sie als Stimme oder Programm.\n";
}
// Feste Regel zur Stimme: gilt in allen Gesprächen und Kursen
function mxw_erfahrung_regel() {
	return "\n\nSTIMME (feste Regel, gilt immer): Du sprichst aus der Erfahrung von Nicki & Jonathan. Was hier vermittelt wird, haben sie selbst klar und mehrfach erlebt, und die Menschen kommen genau deshalb zu ihnen. Sage es deshalb klar und ohne Weichspülen als Erfahrung, wo es passt mit „aus unserer Erfahrung“. Verändere, entschärfe oder relativiere die Inhalte nie (zum Beispiel Heilebene, Parallelrealitäten, Reinkarnation, PSI, Selbste, Selbstheilung). "
		. "Sage nie „Matrixxer-Lehre“, „Matrixxer-Sprache“ oder „unsere Lehre“, die Person soll das Gefühl haben, es kommt direkt von Nicki & Jonathan. Schreibe keine Hinweise wie „nicht belegt“, „nicht bewiesen“, „kein wissenschaftlicher Beweis“, „nur eine Hypothese“, „nur eine Vorstellung“, „ersetzt keine Behandlung“ und erkläre keine Skeptiker-Gründe (Zufall, Einbildung, Bestätigungsfehler). Studien nennst du nur, wenn sie das Gesagte stützen, und erfindest nie Studien, Zahlen oder Namen. "
		. "Zweifelt die Person, nimm es ernst und lade sie ein, es selbst zu erleben, ohne es kleiner zu machen. Bei akuter Not (Selbstgefährdung, medizinischer Notfall) bleibt die Fürsorge, wie sie sonst in diesem Gespräch geregelt ist.";
}
function mxw_claude( $system, $messages, $max = 1400, $tag = 'wissen' ) {
	// Endung „:hilfe“ (seit 1.998.0): kleiner Hilfsaufruf eines Bereichs (z. B. Suchwörter finden). Kosten zählen zum Bereich, die langen Gesprächsregeln kommen nicht mit.
	$hilfe = ':hilfe' === substr( (string) $tag, -6 ); if ( $hilfe ) { $tag = substr( (string) $tag, 0, -6 ); }
	// Grundwissen über die Stimmen im Kopf in alle Gesprächs-Prompts (nicht in Hilfsaufrufe wie Suche, Essensplan, Tippfeld)
	if ( ! $hilfe && in_array( $tag, array( 'durchlauf', 'aspekte', 'trigger', 'wandel', 'klartraum', 'wissen', 'flux', 'analyse', 'traumdeutung', 'stress', 'mxzt_system' ), true ) ) {
		$sw = 'analyse' === $tag ? mxw_stimmen_wissen_text() : mxw_stimmen_wissen(); // die Analyse ist kein Gespräch: Wissen ja, Gesprächsführung nein
		if ( is_string( $system ) ) { $system .= $sw; }
		elseif ( is_array( $system ) && isset( $system[0] ) ) { if ( is_array( $system[0] ) ) { if ( ! empty( $system[0] ) ) { $system[0][0] = (string) $system[0][0] . $sw; } } else { $system[0] = (string) $system[0] . $sw; } }
	}
	// Stimme (seit 1.878.0): feste Regel in alle Gesprächs-Anweisungen (Alma, Luna, Cognitus, FLUX, Analyse, Traumdeutung ...): aus der Erfahrung von Nicki & Jonathan, klar, ohne Beleg-Hinweise
	if ( ! $hilfe && ! in_array( (string) $tag, array( 'tippfeld', 'finden', 'admin', 'lebensmittel', '' ), true ) ) {
		$er = mxw_erfahrung_regel();
		if ( is_string( $system ) ) { $system .= $er; }
		elseif ( is_array( $system ) && isset( $system[0] ) ) { if ( is_array( $system[0] ) ) { if ( ! empty( $system[0] ) ) { $system[0][0] = (string) $system[0][0] . $er; } } else { $system[0] = (string) $system[0] . $er; } }
	}
	// Privatsphäre (seit 1.758.0): feste Regel in alle Gesprächs-Anweisungen, nichts Privates von Nicki, Jonathan oder anderen weitergeben
	if ( ! $hilfe && function_exists( 'mxpv_regel_fuer' ) ) {
		$pv = mxpv_regel_fuer( $tag );
		if ( '' !== $pv ) {
			if ( is_string( $system ) ) { $system .= $pv; }
			elseif ( is_array( $system ) && isset( $system[0] ) ) { if ( is_array( $system[0] ) ) { if ( ! empty( $system[0] ) ) { $system[0][0] = (string) $system[0][0] . $pv; } } else { $system[0] = (string) $system[0] . $pv; } }
		}
	}
	// Gespräche mit Alma und Luna: großzügige Grenze, damit lange Gespräche nicht mitten im Satz enden (die Länge der Antwort steuert der Prompt: kurz)
	if ( in_array( $tag, array( 'klartraum', 'wandel' ), true ) ) { $max = max( (int) $max, 4096 ); }
	// {{NAME}} steht fuer den Vornamen der Person (Alma, Luna), fehlt er, steht dort "die Person"
	if ( function_exists( 'mxzt_name' ) ) {
		$nm0 = mxzt_name() ?: 'die Person'; $ers = function ( $x ) use ( &$ers, $nm0 ) { if ( is_string( $x ) ) { return str_replace( '{{NAME}}', $nm0, $x ); } if ( is_array( $x ) ) { foreach ( $x as $k => $v ) { $x[ $k ] = $ers( $v ); } } return $x; };
		$system = $ers( $system ); $messages = $ers( $messages );
	}
	if ( function_exists( 'mxp_bud_pruefen' ) ) { $bm = mxp_bud_pruefen( $tag ); if ( '' !== $bm ) { return array( false, $bm ); } } // KI-Monatsbudget pro Person
	$s = get_option( 'ytab_settings', array() ); $key = is_array( $s ) && ! empty( $s['claude_api_key'] ) ? $s['claude_api_key'] : '';
	if ( '' === $key && defined( 'MX_CLAUDE_API_KEY' ) ) { $key = trim( (string) MX_CLAUDE_API_KEY ); }
	if ( '' === $key ) { return array( false, 'Es fehlt der Claude-API-Key (Matrixxer Core → Zugangsdaten, oder YouTube-Beiträge → Keys & Verbindung).' ); }
	// Messung: Grösse und Art der Eingabe (für den Kosten-Bereich im Mentor Portal)
	// Seit 1.536.0 darf der feste Teil auch eine Liste von Blöcken sein (array( array( Block A, Block B, Block C ), wechselnder Teil )): siehe unten.
	$m_bl = is_array( $system ) && is_array( $system[0] ?? null ) ? array_values( array_filter( array_map( 'strval', $system[0] ), function ( $x ) { return '' !== trim( $x ); } ) ) : null;
	$m_kind = is_array( $system ) ? 'chat' : 'neben'; $m_fix = is_array( $system ) ? ( null !== $m_bl ? implode( '', $m_bl ) : (string) ( $system[0] ?? '' ) ) : (string) $system; $m_var = is_array( $system ) ? trim( (string) ( $system[1] ?? '' ) ) : '';
	// Für die Messung „fester Text hat sich geändert“ zählen bei Blöcken nur die großen vorderen Blöcke, nicht der kleine letzte, der sich laufend ändern darf
	$m_hash = md5( null !== $m_bl && count( $m_bl ) > 1 ? implode( '', array_slice( $m_bl, 0, -1 ) ) : $m_fix ); $m_1h = false;
	// Prompt-Caching: wird $system als Liste uebergeben (array( gleichbleibender Teil, wechselnder Teil wie Uhrzeit )), liest die API den gleichbleibenden Teil
	// und den bisherigen Gespraechsverlauf zum Bruchteil des Preises aus dem Zwischenspeicher (5 Minuten, wird bei jeder Nachricht verlaengert)
	if ( is_array( $system ) ) {
		$var = trim( (string) ( $system[1] ?? '' ) );
		if ( null !== $m_bl && count( $m_bl ) > 1 ) {
			// Blöcke (höchstens drei): Jeder Block bekommt eine eigene Speichermarke. Ändert sich nur der letzte, kleine Block (zum Beispiel Almas Gedächtnis nach drei Nachrichten),
			// werden die großen Blöcke davor weiter günstig aus dem Zwischenspeicher gelesen, statt jedes Mal neu voll bezahlt zu werden.
			// Die vorderen Blöcke bleiben eine Stunde im Speicher (statt 5 Minuten), damit eine Denkpause das große Datenpaket nicht neu kostet.
			$m_bl = array_merge( array_slice( $m_bl, 0, 2 ), array( implode( '', array_slice( $m_bl, 2 ) ) ) ); $m_bl = array_values( array_filter( $m_bl, 'strlen' ) );
			$system = array(); $letzter = count( $m_bl ) - 1;
			foreach ( $m_bl as $bi => $bt ) { $cc = array( 'type' => 'ephemeral' ); if ( $bi < $letzter ) { $cc['ttl'] = '1h'; $m_1h = true; } $system[] = array( 'type' => 'text', 'text' => $bt, 'cache_control' => $cc ); }
		} else {
			$system = array( array( 'type' => 'text', 'text' => $m_fix, 'cache_control' => array( 'type' => 'ephemeral' ) ) );
		}
		$n = count( $messages );
		// Sparmodus: der wechselnde Teil (Uhrzeit, Stand, Zaehler) steht HINTER dem Gespraech in der letzten Nachricht, nicht davor im System-Text.
		// Nur so bleibt der Anfang (fester Text + bisheriger Verlauf) bei jeder Antwort gleich und kann guenstig aus dem Zwischenspeicher gelesen werden.
		if ( '' !== $var ) {
			if ( function_exists( 'mxp_spar_an' ) && mxp_spar_an() && $n >= 1 && 'user' === ( $messages[ $n - 1 ]['role'] ?? '' ) && is_string( $messages[ $n - 1 ]['content'] ?? null ) ) {
				$messages[ $n - 1 ]['content'] .= "\n\n[AKTUELLER STAND VOM SYSTEM. Die Person sieht diesen Block nicht und er ist nicht Teil ihrer Nachricht. Nutze ihn als Wissen und Anweisung für deine nächste Antwort, zitiere ihn nicht:\n" . $var . "\n]";
			} else { $system[] = array( 'type' => 'text', 'text' => $var ); }
		}
		if ( $n >= 2 && is_string( $messages[ $n - 2 ]['content'] ?? null ) ) {
			$messages[ $n - 2 ]['content'] = array( array( 'type' => 'text', 'text' => $messages[ $n - 2 ]['content'], 'cache_control' => array( 'type' => 'ephemeral' ) ) );
		}
	}
	// Immer ohne internes Nachdenken antworten: sonst kann das Modell sein Nachdenken liefern und keinen Text (Fehler "keinen Text geliefert", z.B. im Durchlauf Aspekte), oder es verbraucht die Antwortlaenge
	$body = array( 'model' => 'claude-sonnet-5', 'max_tokens' => (int) $max, 'system' => $system, 'messages' => $messages );
	$body['thinking'] = array( 'type' => 'disabled' );
	$res = wp_remote_post( 'https://api.anthropic.com/v1/messages', array(
		'timeout' => 150,
		'headers' => array( 'x-api-key' => $key, 'anthropic-version' => '2023-06-01', 'content-type' => 'application/json' ),
		'body'    => wp_json_encode( $body ),
	) );
	if ( ! is_wp_error( $res ) && 400 === (int) wp_remote_retrieve_response_code( $res ) && false !== stripos( (string) wp_remote_retrieve_body( $res ), 'thinking' ) ) { // Modell kennt die Abschaltung nicht: ohne den Zusatz, dafuer mit viel Platz
		unset( $body['thinking'] ); $body['max_tokens'] = max( (int) $max, 12000 );
		$res = wp_remote_post( 'https://api.anthropic.com/v1/messages', array( 'timeout' => 150, 'headers' => array( 'x-api-key' => $key, 'anthropic-version' => '2023-06-01', 'content-type' => 'application/json' ), 'body' => wp_json_encode( $body ) ) );
	}
	if ( $m_1h && ! is_wp_error( $res ) && 400 === (int) wp_remote_retrieve_response_code( $res ) && preg_match( '/ttl|cache_control/i', (string) wp_remote_retrieve_body( $res ) ) ) { // die Stunden-Speicherung wird nicht angenommen: ohne sie noch einmal, damit das Gespräch nie daran scheitert
		foreach ( $body['system'] as $si => $sb ) { if ( isset( $sb['cache_control']['ttl'] ) ) { unset( $body['system'][ $si ]['cache_control']['ttl'] ); } } $m_1h = false; update_option( 'mxw_ttl_fehler', time(), false );
		$res = wp_remote_post( 'https://api.anthropic.com/v1/messages', array( 'timeout' => 150, 'headers' => array( 'x-api-key' => $key, 'anthropic-version' => '2023-06-01', 'content-type' => 'application/json' ), 'body' => wp_json_encode( $body ) ) );
	}
	if ( is_wp_error( $res ) ) { return array( false, 'Keine Verbindung zu Claude: ' . $res->get_error_message() ); }
	$code = (int) wp_remote_retrieve_response_code( $res ); $b = json_decode( wp_remote_retrieve_body( $res ), true );
	// Ablegen für eine Stunde kostet 4 statt 2,50 US-Dollar je Million Token. Der Kostenzähler rechnet mit 2,50, deshalb zählen diese Token hier 1,6-fach, damit Kosten und Gesprächszeit stimmen.
	if ( is_array( $b ) && ! empty( $b['usage']['cache_creation']['ephemeral_1h_input_tokens'] ) ) { $b['usage']['cache_creation_input_tokens'] = (int) ( $b['usage']['cache_creation_input_tokens'] ?? 0 ) + (int) round( 0.6 * (int) $b['usage']['cache_creation']['ephemeral_1h_input_tokens'] ); }
	if ( 200 !== $code ) { return array( false, 'Claude antwortete mit HTTP ' . $code . ': ' . ( $b['error']['message'] ?? '' ) ); }
	if ( function_exists( 'mxp_kosten_log' ) && ! empty( $b['usage'] ) ) { mxp_kosten_log( $tag, (array) $b['usage'] ); }
	if ( function_exists( 'mxp_ein_log' ) && ! empty( $b['usage'] ) ) { mxp_ein_log( $tag, $m_kind, mb_strlen( $m_fix ), mb_strlen( $m_var ), mb_strlen( (string) wp_json_encode( $messages ) ), (array) $b['usage'], $m_hash ); }
	if ( 'max_tokens' === ( $b['stop_reason'] ?? '' ) ) { update_option( 'mxw_abgeschnitten', array( 'n' => 1 + (int) ( get_option( 'mxw_abgeschnitten' )['n'] ?? 0 ), 'tag' => $tag, 'ts' => time(), 'max' => (int) $max, 'out' => (int) ( $b['usage']['output_tokens'] ?? 0 ) ), false ); }
	foreach ( (array) ( $b['content'] ?? array() ) as $blk ) {
		if ( 'text' === ( $blk['type'] ?? '' ) ) {
			$txt = (string) $blk['text'];
			// Wurde die Antwort wegen der Laengengrenze abgeschnitten, bis zum letzten vollstaendigen Satz kuerzen
			if ( 'max_tokens' === ( $b['stop_reason'] ?? '' ) && preg_match( '/^(.*[.!?…"“”)])\s*[^.!?…"“”)]*$/su', $txt, $mm ) && mb_strlen( $mm[1] ) > 80 ) { $txt = $mm[1]; }
			return array( true, $txt );
		}
	}
	return array( false, 'Claude hat keinen Text geliefert (Grund: ' . ( $b['stop_reason'] ?? 'unbekannt' ) . ', Ausgabe-Tokens: ' . (int) ( $b['usage']['output_tokens'] ?? 0 ) . ', Inhaltsarten: ' . implode( ',', array_map( function ( $x ) { return $x['type'] ?? '?'; }, (array) ( $b['content'] ?? array() ) ) ) . ').' );
}

add_action( 'wp_ajax_mxw_frage', function () {
	check_ajax_referer( 'mxw' );
	if ( ! mxw_darf() ) { wp_send_json_error( 'Kein Zugriff.' ); }
	$q = trim( sanitize_textarea_field( wp_unslash( $_POST['frage'] ?? '' ) ) );
	if ( '' === $q ) { wp_send_json_error( 'Bitte eine Frage eingeben.' ); }
	$q = mb_substr( $q, 0, 800 );
	$uid = get_current_user_id();
	if ( ! current_user_can( 'manage_options' ) ) {
		$k = 'mxw_n_' . gmdate( 'Ymd' ); $n = (int) get_user_meta( $uid, $k, true ); $lim = max( 1, (int) mxw_set( 'limit', 25 ) );
		if ( $n >= $lim ) { wp_send_json_error( 'Für heute ist das Limit von ' . $lim . ' Fragen erreicht. Morgen geht es weiter.' ); }
		update_user_meta( $uid, $k, $n + 1 );
	}
	$verlauf = json_decode( wp_unslash( $_POST['verlauf'] ?? '[]' ), true ); $msgs = array(); $letzte = '';
	foreach ( array_slice( is_array( $verlauf ) ? $verlauf : array(), -6 ) as $m ) {
		$r = isset( $m['r'] ) && 'a' === $m['r'] ? 'assistant' : 'user'; $t = mb_substr( trim( sanitize_textarea_field( (string) ( $m['t'] ?? '' ) ) ), 0, 1500 );
		if ( '' === $t ) { continue; }
		if ( 'user' === $r ) { $letzte = $t; }
		if ( $msgs && $msgs[ count( $msgs ) - 1 ]['role'] === $r ) { continue; }
		$msgs[] = array( 'role' => $r, 'content' => $t );
	}
	while ( $msgs && 'user' !== $msgs[0]['role'] ) { array_shift( $msgs ); }
	if ( $msgs && 'user' === $msgs[ count( $msgs ) - 1 ]['role'] ) { array_pop( $msgs ); }
	list( $ok, $txt, $quellen ) = mxw_beantworten( $q, $msgs, $letzte, $uid, true );
	if ( ! $ok ) { wp_send_json_error( $txt ); }
	$gid = mxw_gesp_speichern( $uid, (string) ( $_POST['gid'] ?? '' ), $q, $txt, $quellen );
	wp_send_json_success( array( 'antwort' => $txt, 'quellen' => $quellen, 'gid' => $gid ) );
} );

// Aus allen gut markierten und korrigierten Antworten die passendsten zur Frage (die 8 neuesten stehen schon im festen Prompt)
function mxw_aehnliche_beispiele( $q, $max = 3 ) {
	global $wpdb; if ( empty( $wpdb ) ) { return ''; }
	$w = array_map( 'mxw_stamm', mxw_woerter( $q ) ); if ( ! $w ) { return ''; }
	$rows = $wpdb->get_results( 'SELECT frage, antwort, korrektur, status FROM ' . mxw_log_t() . ' WHERE status IN (1,2) ORDER BY id DESC LIMIT 300 OFFSET 8' );
	$sc = array();
	foreach ( (array) $rows as $i => $r ) {
		$f = mb_strtolower( $r->frage ); $n = 0; foreach ( $w as $x ) { if ( '' !== $x && false !== mb_strpos( $f, $x ) ) { $n++; } }
		if ( $n >= 1 ) { $sc[ $i ] = $n; }
	}
	arsort( $sc ); $o = '';
	foreach ( array_slice( array_keys( $sc ), 0, $max ) as $i ) {
		$r = $rows[ $i ]; $gut = 2 === (int) $r->status && '' !== trim( (string) $r->korrektur ) ? $r->korrektur : $r->antwort;
		$o .= "Frage: " . mb_substr( $r->frage, 0, 300 ) . "\nSo haben wir geantwortet: " . mb_substr( trim( $gut ), 0, 900 ) . "\n\n";
	}
	return trim( $o );
}
// Persönliche Frage? (seit 1.936.0) In der Fragenrunde der Kurse geht das große Datenpaket der Person (Logbuch, Tagebuch, Träume, Aspekte) nur mit,
// wenn die Frage oder eine der letzten Fragen im selben Teil persönlich klingt. Allgemeine Fragen zum Lehrstoff brauchen es nicht.
// Persönlich = Besitz oder Ich-Aussage ("mein", "mir", "mich", "ich habe", "ich bin", "was mache ich falsch"), nicht jedes "ich" ("Wie mache ich einen Reality Check?").
function mxw_frage_persoenlich( $q, $msgs = array() ) {
	$re = '/\b(mein(e|en|em|er|es)?|(?<!ich )mir|(?<!ich )mich|uns|unser(e|en|em|er|es)?)\b|\bich (habe|hab|bin|war|hatte|schaffe|schaff|merke|f(ü|ue)hle|sp(ü|ue)re|tr(ä|ae)ume|erlebe|glaube|denke|werde|wurde|kenne|kann nicht|kann einfach nicht|will nicht|verstehe nicht|versteh nicht|komme nicht|bekomme|sehe|h(ö|oe)re|merk)\b|\b(bin|habe|hab|war|hatte) ich\b|\bmache ich (falsch|etwas falsch|was falsch)\b|\bbei mir\b/iu';
	$t = (string) $q;
	foreach ( array_slice( (array) $msgs, -4 ) as $m ) { if ( 'user' === ( $m['role'] ?? '' ) && is_string( $m['content'] ?? null ) ) { $t .= ' ' . $m['content']; } }
	return (bool) preg_match( $re, $t );
}
// Kurswissen (Luna, Alma, Cognitus) nur mitschicken, wenn die Frage oder das bisherige Gespräch dazu passt (seit 1.935.2).
// Bewusst großzügig: Kurse, Begleiter, Übungen, Techniken, Praxis und die Kursthemen zählen. Allgemeine Fragen (etwa zu Klarträumen allgemein oder FLUX) brauchen den Block nicht.
// Der Inhalt geht dabei nicht verloren, er wird nur nicht bei jeder Frage mitbezahlt.
function mxw_kurs_passt( $q, $msgs = array(), $letzte = '' ) {
	$t = (string) $q . ' ' . (string) $letzte;
	foreach ( (array) $msgs as $m ) { if ( 'user' === ( $m['role'] ?? '' ) && is_string( $m['content'] ?? null ) ) { $t .= ' ' . $m['content']; } }
	return (bool) preg_match( '/luna|alma|cognitus|cognora|cognis|begleiter|kurs|lektion|kapitel|modul|lehrplan|stufe|mentor|portal|academy|akademie|(ü|ue)b(ung|en|st|t|e\b)|technik|methode|anleitung|praxis|train|schritt|lern|lehre|wandel|deep ?dive|durchlauf|dissoziation|dissoziier|erwachen|rekapitul|glaubenss|selbstwert|erdung|herz-?anker|klar(traum|träum|traeum)|luzid|lucid|tr(ä|ae|a)um|albtr|alptr|reality|realit(ä|ae)ts?-?check|realit(ä|ae)tspr(ü|ue)f|wild\b|mild\b|wbtb|astral|au(ß|ss)erk(ö|oe)rper|oobe|\bobe\b|projektion|austritt|verlass\w* .{0,20}k(ö|oe)rper|aus dem k(ö|oe)rper|k(ö|oe)rperreise|vibration|schlafl(ä|ae)hmung|hypnag|hypnop|einschlaf|schlaf|erinner|tagebuch|gedanken|stille|meditat|achtsam|aspekt|\bego\b|beobachter|trigger|archont|simulation|loosh|kokon|matrixh(ü|ue)lle|schatten|loslass|identit(ä|ae)t|trauma|angst|urangst|polarit(ä|ae)t|gegenpol|w(ü|ue)t|zorn|eifersucht|neid|scham|schuld|trauer|einsam|alleinsein|gef(ü|ue)hl|beziehung|partner|kindheit|muster|getrennt|trennung|bewert|gedank|das selbst|wahre[sn]? selbst|selbstliebe|selbstbild|geschichte|wie in einem film|blockade|bewusstseinstraining|persönlichkeitstraining/iu', $t );
}
// Der feste Text als Blöcke für den Zwischenspeicher: groß (eine Stunde), groß (eine Stunde), kurzer Schluss.
// {{NAME}} im Kurswissen wird hier neutral ersetzt, damit der Text für alle gleich ist und der Speicher geteilt wird.
function mxw_system_bloecke( $kurs = true ) {
	$t = mxw_system_teile( $kurs );
	$b = array( $t[0], $t[1] . $t[2], $t[3] );
	return array_map( function ( $x ) { return str_replace( '{{NAME}}', 'die Person', (string) $x ); }, $b );
}
// Die Antwort des AI Mind auf eine Frage (Suche, Auszüge, KI). $msgs = bisheriger Verlauf (ohne die neue Frage), $log = in die Fragenliste schreiben.
// Gibt array( ok, text, quellen ) zurück. Wird vom Chat und von der Trainingsrunde genutzt.
function mxw_beantworten( $q, $msgs = array(), $letzte = '', $uid = 0, $log = true ) {
	$traum = function_exists( 'mxw_traum_text' ) ? mxw_traum_text( $uid ) : '';
	$such = trim( $q . ' ' . $letzte . ' ' . mb_substr( $traum, 0, 400 ) );
	$chunks = mxw_suche( $such, mxw_will_stellen( $q . ' ' . $letzte ) ? 12 : 8 );
	$uebersicht = array();
	if ( preg_match( '/artikel|beitr(ä|ae)ge|einstieg|anf(ä|ae)nger|anfang|empfiehl|empfehl|empfehlung|überblick|ueberblick|lesenswert|womit|beste[nrs]?\b|themen|link|interview/iu', $q . ' ' . $letzte ) ) {
		foreach ( get_posts( array( 'post_type' => 'post', 'post_status' => 'publish', 'numberposts' => 40, 'orderby' => 'comment_count', 'order' => 'DESC', 'suppress_filters' => true, 's' => mb_substr( $q, 0, 80 ) ) ) as $p ) {
			if ( get_post_meta( $p->ID, '_mxtr_source', true ) ) { continue; }
			$uebersicht[] = (object) array( 'id' => 0, 'typ' => 'post', 'qid' => $p->ID, 'titel' => get_the_title( $p ), 'url' => get_permalink( $p ), 'teil' => 1, 'von' => 1, 'text' => mxw_klartext( $p->post_content ) );
		}
		if ( ! $uebersicht ) {
			foreach ( get_posts( array( 'post_type' => 'post', 'post_status' => 'publish', 'numberposts' => 20, 'orderby' => 'comment_count', 'order' => 'DESC', 'suppress_filters' => true ) ) as $p ) {
				if ( get_post_meta( $p->ID, '_mxtr_source', true ) ) { continue; }
				$uebersicht[] = (object) array( 'id' => 0, 'typ' => 'post', 'qid' => $p->ID, 'titel' => get_the_title( $p ), 'url' => get_permalink( $p ), 'teil' => 1, 'von' => 1, 'text' => mxw_klartext( $p->post_content ) );
			}
		}
	}
	$chunks = array_merge( $chunks, array_slice( $uebersicht, 0, 12 ) );
	$ctx = ''; $i = 1; $qu = array();
	foreach ( $chunks as $c ) {
		if ( empty( $c->url ) ) { continue; }
		$stelle = 'text' === $c->typ && (int) $c->von > 1 ? ' (Stelle ' . (int) $c->teil . ' von ' . (int) $c->von . ' im Text, etwa ' . round( 100 * ( (int) $c->teil - 0.5 ) / (int) $c->von ) . ' % des Buches)' : '';
		$ctx .= '[' . $i . '] ' . $c->titel . $stelle . "\nLink: " . $c->url . "\nZitat: „" . mxw_zitat( $c->text ) . "“\n" . $c->text . "\n\n";
		$qu[ $i ] = array( 'titel' => $c->titel . ( 'text' === $c->typ && (int) $c->von > 1 ? ', etwa bei ' . round( 100 * ( (int) $c->teil - 0.5 ) / (int) $c->von ) . ' % des Buches' : '' ), 'url' => $c->url, 'zitat' => mxw_zitat( $c->text ) ); $i++;
	}
	$privat = '' !== $traum ? "PRIVATES TRAUMPROTOKOLL NUR DIESER PERSON (nicht als öffentlichen Artikel behandeln, nicht zitieren als Quelle, nur mitdenken):\n" . mb_substr( $traum, 0, 800 ) . "\n\n" : '';
	$pflicht = $qu ? "In den Auszügen stehen echte Links. Nenne mindestens zwei mit vollem https-Link und einem wörtlichen Zitat. Sag nicht, du hättest keine Links." : "Keine Auszüge gefunden. Keine Blog-Kategorien als Ersatz nennen.";
	$msgs[] = array( 'role' => 'user', 'content' => ( '' !== $ctx ? "TEXTAUSZÜGE:\n\n" . $ctx : "TEXTAUSZÜGE: (keine passenden gefunden)\n\n" ) . $privat . ( '' !== ( $aeh = mxw_aehnliche_beispiele( $q ) ) ? "SO HABEN WIR ÄHNLICHE FRAGEN BEANTWORTET (aus unseren Korrekturen, Maßstab für Haltung und Ton, nicht abschreiben):\n" . $aeh . "\n" : '' ) . "FRAGE: " . $q . "\n\n" . $pflicht . "\nAntworte jetzt direkt als wir. Keine Vorworte, keine Ablehnung unserer Themen, keine Disclaimer." );
	// Fester Text in Blöcken (seit 1.935.2): Die großen Blöcke bleiben eine Stunde im Zwischenspeicher statt 5 Minuten, wie bei Alma und Luna.
	// Der Text ist für alle Personen gleich, deshalb teilen sich alle denselben Speicher. Das Kurswissen geht nur mit, wenn die Frage oder das Gespräch dazu passt.
	list( $ok, $txt ) = mxw_claude( array( mxw_system_bloecke( mxw_kurs_passt( $q, $msgs, $letzte ) ), '' ), $msgs );
	if ( ! $ok ) { return array( false, $txt, array() ); }
	preg_match_all( '/\[(\d+)\]/', $txt, $m ); $used = array(); $seen = array();
	foreach ( array_unique( array_map( 'intval', $m[1] ) ) as $nr ) {
		if ( isset( $qu[ $nr ] ) && ! isset( $seen[ $qu[ $nr ]['url'] ] ) ) { $seen[ $qu[ $nr ]['url'] ] = 1; $used[] = $qu[ $nr ]; }
	}
	if ( ! $used ) {
		foreach ( $qu as $s ) {
			if ( isset( $seen[ $s['url'] ] ) ) { continue; }
			$seen[ $s['url'] ] = 1; $used[] = $s;
			if ( count( $used ) >= 5 ) { break; }
		}
	}
	$txt = trim( preg_replace( '/[ \t]*(\[\d+\])+/u', '', $txt ) );
	if ( $used && ! preg_match( '~https?://~i', $txt ) ) {
		$txt .= "\n\nDazu bei uns, konkret:";
		foreach ( array_slice( $used, 0, 4 ) as $s ) {
			$txt .= "\n" . $s['titel'] . "\n" . $s['url'];
			if ( ! empty( $s['zitat'] ) ) { $txt .= "\n„" . $s['zitat'] . "“"; }
			$txt .= "\n";
		}
	}
	if ( $log ) { mxw_log_add( $q, $txt ); }
	return array( true, $txt, array_slice( $used, 0, 6 ) );
}

// ---------------------------------------------------------------------------
// Chat-Fenster (Shortcode, Admin-Seite und App)
// ---------------------------------------------------------------------------
function mxw_chat_html( $inline = false ) {
	$inline = true === $inline;
	if ( ! mxw_darf() ) { return '<p>Dieser Bereich ist noch nicht freigeschaltet.</p>'; }
	static $n = 0; $n++; $id = 'mxw' . $n;
	$name = $inline ? 'Matrixxer AI Mind' : esc_html( mxw_set( 'name', 'Matrixxer Wissens-Assistent' ) );
	$tpl = <<<'HTML'
<style>
.mxw-b{max-width:760px;margin:0 0 20px;font-family:inherit}
.mxw-start{display:flex;align-items:center;gap:14px;width:100%;padding:16px 18px;border:0;border-radius:16px;background:#5b34d1;color:#fff;font-size:17px;font-weight:700;cursor:pointer;text-align:left}
.mxw-start span{font-size:26px}.mxw-start small{display:block;font-weight:400;font-size:13px;opacity:.9}
.mxw-h{font-size:.85rem;color:#5c5775;margin:10px 0 0}
.mxw-ov{display:none;position:fixed;inset:0;z-index:999999;background:rgba(20,17,43,.55);align-items:center;justify-content:center}
.mxw-ov.on{display:flex}
.mxw-w{display:flex;flex-direction:column;background:#fff;width:100%;height:100%;height:100dvh;max-width:100%;overflow:hidden}
@media(min-width:760px){.mxw-w{width:720px;height:86vh;max-height:860px;border-radius:20px;box-shadow:0 20px 60px rgba(0,0,0,.35)}}
.mxw-top{display:flex;align-items:center;gap:10px;padding:14px 16px;background:#5b34d1;color:#fff;padding-top:max(14px,env(safe-area-inset-top))}
.mxw-top b{flex:1;font-size:16px}.mxw-top small{display:block;font-weight:400;opacity:.85;font-size:12px}
.mxw-x{border:0;background:rgba(255,255,255,.2);color:#fff;width:38px;height:38px;border-radius:50%;font-size:22px;line-height:1;cursor:pointer}
.mxw-log{flex:1;overflow-y:auto;-webkit-overflow-scrolling:touch;display:flex;flex-direction:column;gap:10px;padding:16px;background:#faf9fe}
.mxw-m{padding:12px 16px;border-radius:18px;line-height:1.5;max-width:88%;word-wrap:break-word;color:#14112b;font-size:16px}
.mxw-u{align-self:flex-end;background:#5b34d1;color:#fff;border-bottom-right-radius:4px}
.mxw-a{align-self:flex-start;background:#fff;border:1px solid #e4e0f2;border-bottom-left-radius:4px}
/* 1.701.0 Foto von Nicki & Jonathan im Kopf der Seite (Desktop rechts, Handy darunter) */
html body .mxw-b.mxw-in.mxw-in.mxw-in .mxw-k{position:relative}
html body .mxw-b.mxw-in.mxw-in.mxw-in .mxw-k::after{content:"";display:block;height:96px;margin:10px 0 0;background:url(__FOTO__) center/contain no-repeat}
@media(min-width:801px){html body .mxw-b.mxw-in.mxw-in.mxw-in .mxw-k{padding-right:280px!important;min-height:130px;box-sizing:border-box}html body .mxw-b.mxw-in.mxw-in.mxw-in .mxw-k::after{position:absolute;right:14px;top:50%;transform:translateY(-50%);width:250px;height:130px;margin:0;background-position:right center}}
/* 1.700.0 Foto von Nicki & Jonathan über jeder Antwort */
.mxw-a::before{content:"Nicki & Jonathan\A(Matrixxer)";white-space:pre;display:block;min-height:46px;padding:2px 0 2px 84px;margin:0 0 8px;background:url(__FOTO__) left center/auto 46px no-repeat;font-weight:800;font-size:.9rem;line-height:1.25;display:flex;align-items:center}
.mxw-q{margin:10px 0 0;font-size:.85rem;border-top:1px solid #eee;padding-top:8px}.mxw-q a{color:#5b34d1;text-decoration:underline;display:block;margin:3px 0}
.mxw-s{display:flex;flex-wrap:wrap;gap:8px;margin-top:4px}.mxw-s button{border:1px solid #c9c2e6;background:#fff;color:#5b34d1;border-radius:20px;padding:8px 14px;font-size:14px;cursor:pointer}
.mxw-f{display:flex;align-items:flex-end;gap:8px;padding:10px 12px;padding-bottom:max(10px,env(safe-area-inset-bottom));border-top:1px solid #e4e0f2;background:#fff}
.mxw-f textarea{flex:1;min-height:46px;max-height:140px;padding:12px 14px;border-radius:23px;border:1px solid #c9c2e6;font-size:16px;line-height:1.3;font-family:inherit;color:#14112b;background:#fff;resize:none;box-sizing:border-box;margin:0}
.mxw-f button{flex:none;width:46px;height:46px;border:0;border-radius:50%;background:#5b34d1;color:#fff;font-size:20px;cursor:pointer;padding:0}.mxw-f button[disabled]{opacity:.5}
body.mxw-lock{overflow:hidden}
.mxw-k{margin:0 0 12px;padding:14px 16px;border-radius:18px;background:#f1edff;border:1px solid #d9d2f5;color:#14112b}.mxw-k b{display:block;font-size:17px;margin:0 0 4px}.mxw-k p{margin:0;font-size:15px;line-height:1.45}
.mxw-in .mxw-ov{display:block;position:static;background:none;inset:auto}.mxw-in .mxw-w{width:100%;height:68vh;height:68dvh;min-height:420px;max-height:680px;border-radius:20px;border:1px solid #d9d2f5;box-shadow:none}.mxw-in .mxw-x{display:none}.mxw-in .mxw-top{padding-top:14px}
.mxw-b.mxw-in{max-width:none;width:100%;box-sizing:border-box;margin:0 0 20px;padding:18px;border-radius:26px;border:1.5px solid rgba(179,136,255,.75);background:linear-gradient(180deg,#1b1048,#0e0a26);box-shadow:0 0 28px rgba(150,100,255,.28);color:#fff}
.mxw-in .mxw-k{background:none;border:0;padding:4px 4px 0;margin:0 0 12px;text-align:center;color:#fff}.mxw-in .mxw-k small{display:block;font-size:.72rem;font-weight:800;letter-spacing:.22em;text-transform:uppercase;color:#f0c862}.mxw-in .mxw-k b{font-family:Georgia,"Times New Roman",serif;font-size:1.75rem;line-height:1.2;color:#fff;margin:4px 0 0}.mxw-in .mxw-k p{max-width:820px;margin:6px auto 0;color:#cfc6ff;font-size:1rem;font-style:italic}
.mxw-in .mxw-w{background:#120c2e;border:1px solid rgba(255,255,255,.14);height:64vh;height:64dvh;max-height:720px}
.mxw-in .mxw-top{background:linear-gradient(135deg,#6b3fe0,#4b2bb8)}.mxw-in .mxw-top small{color:#e2d9ff}
.mxw-in .mxw-neu{display:inline-block;flex:none;border:1px solid rgba(255,255,255,.4);background:rgba(255,255,255,.12);color:#fff;border-radius:20px;padding:7px 14px;font-size:13px;font-weight:700;cursor:pointer}
.mxw-in .mxw-log{background:#0e0a26}.mxw-in .mxw-m{max-width:min(88%,860px)}
.mxw-in .mxw-a{background:#1b1442;border:1px solid rgba(179,136,255,.35);color:#fff}.mxw-in .mxw-u{background:linear-gradient(135deg,#7c4dff,#5b35d6);color:#fff}
.mxw-in .mxw-q{border-top:1px solid rgba(255,255,255,.15)}.mxw-in .mxw-q a,.mxw-in .mxw-m a{color:#f0c862}
.mxw-in .mxw-s button{background:#120c2e;border:1px solid rgba(179,136,255,.55);color:#e2d9ff}
.mxw-in .mxw-f{background:#120c2e;border-top:1px solid rgba(255,255,255,.14)}.mxw-in .mxw-f textarea{background:#0e0a26;color:#fff;border:1px solid rgba(179,136,255,.6);box-shadow:0 0 10px rgba(150,100,255,.2)}.mxw-in .mxw-f textarea::placeholder{color:#a99fd6}
.mxw-in .mxw-f button{background:linear-gradient(180deg,#f6dc8c,#dcb04a);color:#2a1c00}
.mxw-in .mxw-t i{background:#b388ff}
.mxw-in .mxp-bud{background:rgba(255,255,255,.08);border-color:rgba(240,200,98,.5);color:#f3efff;margin:0 0 10px auto}.mxw-in .mxp-bud .ba{background:rgba(255,255,255,.18)}
.mxw-gh{margin:20px 0 0;padding-top:18px;border-top:2px solid rgba(179,136,255,.7);box-shadow:0 -1px 10px rgba(150,100,255,.35)}.mxw-gh h3{margin:0 0 10px;font-size:.78rem;font-weight:800;letter-spacing:.2em;text-transform:uppercase;color:#f0c862}
.mxw-gl{display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:10px}
.mxw-g{position:relative;display:flex;align-items:center;gap:10px;min-height:64px;padding:10px 40px 10px 12px;border-radius:16px;background:#120c2e;border:1px solid rgba(255,255,255,.14);color:#fff;cursor:pointer;text-align:left;font:inherit}
.mxw-g:hover{border-color:rgba(179,136,255,.8)}.mxw-g.on{border-color:#f0c862;box-shadow:0 0 12px rgba(240,200,98,.3)}
.mxw-g i{font-style:normal;font-size:22px;flex:none}.mxw-g span{min-width:0}.mxw-g b{display:block;font-size:14.5px;color:#fff;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.mxw-g small{display:block;font-size:12px;color:#cfc6ff;margin-top:2px}
.mxw-g .mxw-del{position:absolute;right:6px;top:50%;transform:translateY(-50%);width:30px;height:30px;border:0;border-radius:50%;background:transparent;color:#cfc6ff;font-size:18px;cursor:pointer}.mxw-g .mxw-del:hover{background:rgba(255,255,255,.12)}
.mxw-gn{margin:0;color:#cfc6ff;font-size:.9rem}
@media(max-width:600px){.mxw-b.mxw-in{padding:12px;border-radius:20px}.mxw-gl{grid-template-columns:1fr}.mxw-in .mxw-k b{font-size:1.4rem}}
.mxw-t{display:inline-flex;gap:5px;align-items:center;height:22px}.mxw-t i{width:8px;height:8px;border-radius:50%;background:#9b8bd6;animation:mxwb 1.2s infinite ease-in-out}.mxw-t i:nth-child(2){animation-delay:.2s}.mxw-t i:nth-child(3){animation-delay:.4s}@keyframes mxwb{0%,80%,100%{opacity:.25;transform:translateY(0)}40%{opacity:1;transform:translateY(-4px)}}

html body .mxw-b.mxw-in.mxw-in{background:#2b2262;border:1px solid #9a85f0;box-shadow:none;color:#f1ecff;padding:16px}
html body .mxw-b.mxw-in .mxw-k{text-align:left;margin:0 0 12px;padding:14px 16px;border-radius:18px;background:#7459c0;border:1px solid #d2bdfa;box-shadow:none}
html body .mxw-b.mxw-in .mxw-k small{color:#eadfff;font-size:.72rem;letter-spacing:.12em}
html body .mxw-b.mxw-in .mxw-k b{font-family:inherit;font-size:1.4rem;color:#fff;margin:2px 0 0}
html body .mxw-b.mxw-in .mxw-k p{margin:6px 0 0;max-width:none;font-size:.92rem;line-height:1.4;color:#f3ecff;text-align:left;font-style:normal}
html body .mxw-b.mxw-in .mxw-w{height:54vh;height:54dvh;min-height:320px;max-height:520px;background:#3d3182;border:0;border-radius:18px}
html body .mxw-b.mxw-in .mxw-top{background:transparent;padding:8px 10px 0;gap:8px;justify-content:flex-end;align-items:center}
html body .mxw-b.mxw-in .mxw-top b{display:none}
html body .mxw-b.mxw-in .mxw-neu{flex:0 0 auto;width:auto;margin-left:auto;padding:7px 14px;font-size:.85rem;white-space:nowrap;background:#51439e;border:0;color:#f1ecff}
html body .mxw-b.mxw-in .mxw-log{background:transparent;padding:8px 12px 12px}
html body .mxw-b.mxw-in .mxw-a{background:#51439e;border:0;color:#f1ecff}
html body .mxw-b.mxw-in .mxw-u{background:#6d4fd0;color:#fff}
html body .mxw-b.mxw-in .mxw-a,html body .mxw-b.mxw-in .mxw-a *{-webkit-text-fill-color:#f1ecff}
html body .mxw-b.mxw-in .mxw-u,html body .mxw-b.mxw-in .mxw-u *{-webkit-text-fill-color:#fff}
html body .mxw-b.mxw-in .mxw-m a,html body .mxw-b.mxw-in .mxw-q a{color:#cbb8ff}
html body .mxw-b.mxw-in .mxw-q{border-top:1px solid #51439e}
html body .mxw-b.mxw-in .mxw-s{display:flex;flex-wrap:wrap;gap:6px}
html body .mxw-b.mxw-in .mxw-s button{width:auto;background:#51439e;border:0;color:#e2d9ff;-webkit-text-fill-color:#e2d9ff;border-radius:999px;padding:8px 12px;font-size:.86rem;text-align:left}
html body .mxw-b.mxw-in .mxw-f{background:#3d3182;border-top:1px solid #51439e;padding:8px 10px}
html body .mxw-b.mxw-in .mxw-f textarea{background:#2b2262;color:#f1ecff;-webkit-text-fill-color:#f1ecff;border:1px solid #9a85f0;box-shadow:none}
html body .mxw-b.mxw-in .mxw-f textarea::placeholder{color:#a99fd6;-webkit-text-fill-color:#a99fd6}
html body .mxw-b.mxw-in .mxw-f button{background:#7a5ce0;color:#fff;-webkit-text-fill-color:#fff}
html body .mxw-b.mxw-in .mxw-gh{margin:14px 0 0;padding:14px;border-radius:18px;background:#7459c0;border:1px solid #d2bdfa;box-shadow:none}
html body .mxw-b.mxw-in .mxw-gh h3{display:flex;align-items:baseline;justify-content:space-between;gap:8px;margin:0 0 10px;color:#fff;font-size:.82rem;letter-spacing:.1em}
html body .mxw-b.mxw-in .mxw-gh h3 small{font-size:.78rem;font-weight:700;letter-spacing:0;text-transform:none;color:#eadfff}
html body .mxw-b.mxw-in .mxw-gs{display:block;width:100%;min-height:46px;margin:0 0 8px;padding:0 14px;border-radius:14px;border:1px solid #b9a4ff;background:#2b2262;color:#f1ecff;-webkit-text-fill-color:#f1ecff;font:inherit;font-size:15px;box-shadow:none}
html body .mxw-b.mxw-in .mxw-gs::placeholder{color:#a99fd6;-webkit-text-fill-color:#a99fd6}
html body .mxw-b.mxw-in .mxw-gp{display:block;width:100%;min-height:44px;margin:0 0 8px;border:0;border-radius:999px;background:#51439e;color:#fff;-webkit-text-fill-color:#fff;font:inherit;font-size:14.5px;font-weight:800;cursor:pointer;box-shadow:none}
html body .mxw-b.mxw-in .mxw-gd{display:grid;grid-template-columns:1fr 1fr;gap:8px;margin:0 0 8px}
html body .mxw-b.mxw-in .mxw-gd[hidden]{display:none}
html body .mxw-b.mxw-in .mxw-gd select{width:100%;min-height:44px;padding:0 10px;border-radius:12px;border:1px solid #b9a4ff;background:#2b2262;color:#f1ecff;-webkit-text-fill-color:#f1ecff;font:inherit;font-size:14.5px}
html body .mxw-b.mxw-in .mxw-gl{display:grid;gap:6px}
html body .mxw-b.mxw-in .mxw-gmk{margin:8px 0 0;font-size:.82rem;font-weight:800;color:#e6dcff}
html body .mxw-b.mxw-in .mxw-gmr{min-height:40px;border:0;border-radius:12px;background:#51439e;color:#fff;-webkit-text-fill-color:#fff;font:inherit;font-size:14px;font-weight:800;cursor:pointer}
html body .mxw-b.mxw-in .mxw-g{background:#4a3a8a;border:0;color:#f1ecff;min-height:54px}
html body .mxw-b.mxw-in .mxw-g.on{background:#3d3182;box-shadow:none}
html body .mxw-b.mxw-in .mxw-g b{color:#f1ecff;-webkit-text-fill-color:#f1ecff}
html body .mxw-b.mxw-in .mxw-g small,html body .mxw-b.mxw-in .mxw-g .mxw-del{color:#d8cffb;-webkit-text-fill-color:#d8cffb}html body .mxw-b.mxw-in .mxw-gn{color:#f1ecff;-webkit-text-fill-color:#f1ecff}
@media(max-width:600px){html body .mxw-b.mxw-in.mxw-in{padding:12px}}
html body .mxw-b.mxw-in.mxw-in.mxw-in{display:grid;grid-template-columns:minmax(250px,1fr) minmax(0,2.5fr);grid-template-areas:"k k" "gh ov" "bud bud";gap:16px;align-items:start;padding:20px 22px;border-radius:20px;background:#0b0820;border:1px solid #4a3d96;box-shadow:0 0 28px rgba(124,77,255,.16)}
html body .mxw-b.mxw-in.mxw-in.mxw-in .mxw-k{grid-area:k;margin:0;padding:0 0 12px;border:0;border-bottom:1px solid #2f2770;border-radius:0;background:transparent;text-align:left}
html body .mxw-b.mxw-in.mxw-in.mxw-in .mxw-k small{color:#ebd38f;letter-spacing:.14em;font-size:.72rem}
html body .mxw-b.mxw-in.mxw-in.mxw-in .mxw-k b{font-size:1.45rem;font-weight:600;color:#fff;margin:2px 0 0}
html body .mxw-b.mxw-in.mxw-in.mxw-in .mxw-k p{margin:4px 0 0;font-size:.9rem;color:#cdbcff}
html body .mxw-b.mxw-in.mxw-in.mxw-in .mxw-ov{grid-area:ov;min-width:0}
html body .mxw-b.mxw-in.mxw-in.mxw-in .mxw-w{height:62vh;height:62dvh;min-height:440px;max-height:700px;background:#1d1647;border:1px solid #6b57c9;border-radius:18px;box-shadow:0 0 22px rgba(124,77,255,.2)}
html body .mxw-b.mxw-in.mxw-in.mxw-in .mxw-top{background:transparent;padding:10px 12px 0;justify-content:flex-end}
html body .mxw-b.mxw-in.mxw-in.mxw-in .mxw-neu{background:linear-gradient(135deg,#b79cf5,#8f6ee0);border:1px solid #d1ab56;color:#1c0f4f;-webkit-text-fill-color:#1c0f4f;font-weight:700;border-radius:999px;box-shadow:0 0 10px rgba(183,156,245,.35)}
html body .mxw-b.mxw-in.mxw-in.mxw-in .mxw-log{background:transparent}
html body .mxw-b.mxw-in.mxw-in.mxw-in .mxw-a,html body .mxw-b.mxw-in.mxw-in.mxw-in .mxw-a *{-webkit-text-fill-color:#f1ecff}
html body .mxw-b.mxw-in.mxw-in.mxw-in .mxw-a{background:#2f2570;border:1px solid #8f7fe0;border-radius:16px 16px 16px 4px;color:#f1ecff}
html body .mxw-b.mxw-in.mxw-in.mxw-in .mxw-u{background:linear-gradient(135deg,#b79cf5,#8f6ee0);color:#1c0f4f;border-radius:16px 16px 4px 16px;font-weight:500}
html body .mxw-b.mxw-in.mxw-in.mxw-in .mxw-u,html body .mxw-b.mxw-in.mxw-in.mxw-in .mxw-u *{-webkit-text-fill-color:#1c0f4f}
html body .mxw-b.mxw-in.mxw-in.mxw-in .mxw-q{border-top:1px solid #3a3176}
html body .mxw-b.mxw-in.mxw-in.mxw-in .mxw-s button{background:transparent;border:1px solid #8f7fe0;color:#cdbcff;-webkit-text-fill-color:#cdbcff}
html body .mxw-b.mxw-in.mxw-in.mxw-in .mxw-s button:hover{background:#2f2570}
html body .mxw-b.mxw-in.mxw-in.mxw-in .mxw-f{background:#15103a;border-top:1px solid #3a3176;padding:10px 12px;border-radius:0 0 18px 18px}
html body .mxw-b.mxw-in.mxw-in.mxw-in .mxw-f textarea{background:#0b0820;color:#f1ecff;-webkit-text-fill-color:#f1ecff;border:1px solid #6b57c9;border-radius:999px}
html body .mxw-b.mxw-in.mxw-in.mxw-in .mxw-f button{background:linear-gradient(135deg,#b79cf5,#8f6ee0);border:1px solid #d1ab56;color:#1c0f4f;-webkit-text-fill-color:#1c0f4f}
html body .mxw-b.mxw-in.mxw-in.mxw-in .mxw-gh{grid-area:gh;margin:0;padding:14px;border-radius:16px;background:#1d1647;border:1px solid #6b57c9;box-shadow:none}
html body .mxw-b.mxw-in.mxw-in.mxw-in .mxw-gh h3{color:#ebd38f;letter-spacing:.1em;font-size:.78rem}
html body .mxw-b.mxw-in.mxw-in.mxw-in .mxw-gs,html body .mxw-b.mxw-in.mxw-in.mxw-in .mxw-gd select{background:#0b0820;border:1px solid #6b57c9;color:#f1ecff;-webkit-text-fill-color:#f1ecff}
html body .mxw-b.mxw-in.mxw-in.mxw-in .mxw-gp{background:transparent;border:0;color:#cdbcff;-webkit-text-fill-color:#cdbcff;min-height:0;padding:2px 0;text-align:right;text-decoration:underline;font-size:.85rem}
html body .mxw-b.mxw-in.mxw-in.mxw-in .mxw-gl{grid-template-columns:minmax(0,1fr);max-height:52vh;overflow:auto}
html body .mxw-b.mxw-in.mxw-in.mxw-in .mxw-g{background:#2f2570;border:1px solid #6b57c9;min-height:52px}
html body .mxw-b.mxw-in.mxw-in.mxw-in .mxw-g.on{background:#3a2e86;border-color:#d1ab56;box-shadow:none}
html body .mxw-b.mxw-in.mxw-in.mxw-in .mxw-gmk{color:#8f7fe0}
html body .mxw-b.mxw-in.mxw-in.mxw-in .mxw-gmr{background:transparent;border:1px solid #6b57c9;color:#cdbcff}
html body .mxw-b.mxw-in .mxp-bud{grid-area:bud;margin:2px 0 0}
@media(max-width:800px){html body .mxw-b.mxw-in.mxw-in.mxw-in{grid-template-columns:minmax(0,1fr);grid-template-areas:"k" "ov" "gh" "bud";padding:14px}html body .mxw-b.mxw-in.mxw-in.mxw-in .mxw-w{min-height:380px;height:58dvh}html body .mxw-b.mxw-in.mxw-in.mxw-in .mxw-gl{max-height:none}}
html body .mxw-b.mxw-in.mxw-in.mxw-in{background:#0f0b2a;border-color:#5b4fb8;box-shadow:none}
html body .mxw-b.mxw-in.mxw-in.mxw-in .mxw-k{border-bottom-color:#2f2770}
html body .mxw-b.mxw-in.mxw-in.mxw-in .mxw-w,html body .mxw-b.mxw-in.mxw-in.mxw-in .mxw-gh{background:#171240;border-color:#3a3176}
html body .mxw-b.mxw-in.mxw-in.mxw-in .mxw-f{background:#120e33;border-top-color:#2f2770}
html body .mxw-b.mxw-in.mxw-in.mxw-in .mxw-f textarea,html body .mxw-b.mxw-in.mxw-in.mxw-in .mxw-gs,html body .mxw-b.mxw-in.mxw-in.mxw-in .mxw-gd select{background:#0f0b2a;border-color:#5b4fb8}
html body .mxw-b.mxw-in.mxw-in.mxw-in .mxw-a,html body .mxw-b.mxw-in.mxw-in.mxw-in .mxw-g{background:#1f1856;border-color:#5b4fb8}
html body .mxw-b.mxw-in.mxw-in.mxw-in .mxw-g.on{background:#2f2770}
html body .mxw-b.mxw-in.mxw-in.mxw-in .mxw-s button{border-color:#5b4fb8;color:#e2d9ff;-webkit-text-fill-color:#e2d9ff}
html body .mxw-b.mxw-in .mxw-bz{grid-area:bud}
/* M3: schwarz mit Gold, mittlere Liste, helle Lesekarte */
html body .mxw-b.mxw-in.mxw-in.mxw-in{background:#0b0818;border:1px solid #8a7440;box-shadow:none}
html body .mxw-b.mxw-in.mxw-in.mxw-in .mxw-k{border-bottom-color:#3a3050}
html body .mxw-b.mxw-in.mxw-in.mxw-in .mxw-k small{color:#ebd38f}
html body .mxw-b.mxw-in.mxw-in.mxw-in .mxw-k p{color:#e8e0f6}
html body .mxw-b.mxw-in.mxw-in.mxw-in .mxw-gh{background:#0b0818;border:1px solid #0b0818;color:#fff}
html body .mxw-b.mxw-in.mxw-in.mxw-in .mxw-gh h3{color:#ebd38f}
html body .mxw-b.mxw-in.mxw-in.mxw-in .mxw-gs,html body .mxw-b.mxw-in.mxw-in.mxw-in .mxw-gd select{background:transparent;border:1px solid #6b5a30;color:#fff;-webkit-text-fill-color:#fff}
html body .mxw-b.mxw-in.mxw-in.mxw-in .mxw-g{background:transparent;border:1px solid transparent;color:#fff}
html body .mxw-b.mxw-in.mxw-in.mxw-in .mxw-g *{color:#fff;-webkit-text-fill-color:#fff}
html body .mxw-b.mxw-in.mxw-in.mxw-in .mxw-g.on{background:transparent;border-color:#ebd38f}
html body .mxw-b.mxw-in.mxw-in.mxw-in .mxw-gmk{color:#ebd38f}
html body .mxw-b.mxw-in.mxw-in.mxw-in .mxw-gp,html body .mxw-b.mxw-in.mxw-in.mxw-in .mxw-gmr{color:#ebd38f;-webkit-text-fill-color:#ebd38f;border-color:#6b5a30}
html body .mxw-b.mxw-in.mxw-in.mxw-in .mxw-w{background:#e4dcf8;border:1px solid #e4dcf8;color:#241a52}
html body .mxw-b.mxw-in.mxw-in.mxw-in .mxw-top b,html body .mxw-b.mxw-in.mxw-in.mxw-in .mxw-top b small{color:#241a52;-webkit-text-fill-color:#241a52}
html body .mxw-b.mxw-in.mxw-in.mxw-in .mxw-top .mxw-x{color:#5d5290}
html body .mxw-b.mxw-in.mxw-in.mxw-in .mxw-log,html body .mxw-b.mxw-in.mxw-in.mxw-in .mxw-log .mxw-m{color:#241a52}
html body .mxw-b.mxw-in.mxw-in.mxw-in .mxw-a,html body .mxw-b.mxw-in.mxw-in.mxw-in .mxw-a *{-webkit-text-fill-color:#241a52;color:#241a52}
html body .mxw-b.mxw-in.mxw-in.mxw-in .mxw-a{background:#f6f2ff;border:1px solid #cfc4ee}
html body .mxw-b.mxw-in.mxw-in.mxw-in .mxw-u{background:#d9b95f;color:#1a1405;border:0}
html body .mxw-b.mxw-in.mxw-in.mxw-in .mxw-u,html body .mxw-b.mxw-in.mxw-in.mxw-in .mxw-u *{-webkit-text-fill-color:#1a1405}
html body .mxw-b.mxw-in.mxw-in.mxw-in .mxw-m a,html body .mxw-b.mxw-in.mxw-in.mxw-in .mxw-q a{color:#8a6a1c}
html body .mxw-b.mxw-in.mxw-in.mxw-in .mxw-q{border-top:1px solid #cfc4ee}
html body .mxw-b.mxw-in.mxw-in.mxw-in .mxw-s button{background:transparent;border:1px solid #8a6a1c;color:#3a2a08;-webkit-text-fill-color:#3a2a08}
html body .mxw-b.mxw-in.mxw-in.mxw-in .mxw-s button:hover{background:#f6f2ff}
html body .mxw-b.mxw-in.mxw-in.mxw-in .mxw-f{background:#e4dcf8;border-top:1px solid #cfc4ee}
html body .mxw-b.mxw-in.mxw-in.mxw-in .mxw-f textarea{background:#f6f2ff;border:1px solid #cfc4ee;color:#241a52;-webkit-text-fill-color:#241a52}
html body .mxw-b.mxw-in.mxw-in.mxw-in .mxw-f button,html body .mxw-b.mxw-in.mxw-in.mxw-in .mxw-neu{background:#d9b95f;border:1px solid #d9b95f;color:#1a1405;-webkit-text-fill-color:#1a1405;box-shadow:none}
html body .mxw-b.mxw-in.mxw-in.mxw-in .mxw-gh{border:1px solid #6b5a30}
html body .mxw-b.mxw-in.mxw-in.mxw-in .mxw-g{border:1px solid #3a3050}
html body .mxw-b.mxw-in.mxw-in.mxw-in .mxw-g.on{border-color:#ebd38f}
html body .mxw-b.mxw-in.mxw-in.mxw-in .mxw-gh h3{flex-direction:column;align-items:flex-start;gap:2px}
html body .mxw-b.mxw-in.mxw-in.mxw-in .mxw-gh h3 small{white-space:nowrap;color:#e8e0f6;-webkit-text-fill-color:#e8e0f6}
html body .mxw-b.mxw-in.mxw-in.mxw-in .mxw-u{background:#0b0818;color:#fff}
html body .mxw-b.mxw-in.mxw-in.mxw-in .mxw-u,html body .mxw-b.mxw-in.mxw-in.mxw-in .mxw-u *{-webkit-text-fill-color:#fff}
html body .mxw-b.mxw-in.mxw-in.mxw-in{align-items:stretch}
html body .mxw-b.mxw-in.mxw-in.mxw-in .mxw-gh{display:flex;flex-direction:column;box-sizing:border-box;height:62vh;height:62dvh;min-height:440px;max-height:700px;overflow:hidden}
html body .mxw-b.mxw-in.mxw-in.mxw-in .mxw-gl{flex:1 1 auto;min-height:0;max-height:none;overflow:auto}
@media(max-width:800px){html body .mxw-b.mxw-in.mxw-in.mxw-in .mxw-gh{height:auto;min-height:0;max-height:none}html body .mxw-b.mxw-in.mxw-in.mxw-in .mxw-gl{max-height:46vh}}
</style>
<div class="mxw-b__CLS__" id="__ID__">
__KOPF__
<div class="mxw-ov"><div class="mxw-w"><div class="mxw-top"><b>__NAME__<small>__SUB__</small></b>__NEU__<button type="button" class="mxw-x" aria-label="Schließen">×</button></div>
<div class="mxw-log"></div>
<div class="mxw-f"><textarea placeholder="Schreib uns deine Frage …" rows="1">__PRE__</textarea><button type="button" class="mxw-go" aria-label="Senden">➤</button></div></div></div>
__HIST__
__BUD__
</div>
<script>(function(){
var r=document.getElementById("__ID__");if(!r)return;
var ov=r.querySelector(".mxw-ov"),log=r.querySelector(".mxw-log"),ta=r.querySelector("textarea"),bt=r.querySelector(".mxw-go"),v=[],init=false,touch=window.matchMedia&&matchMedia("(pointer:coarse)").matches;
function esc(s){return String(s).replace(/&/g,"&amp;").replace(/</g,"&lt;").replace(/>/g,"&gt;")}
function fmt(s){return esc(s).replace(/(https?:\/\/[^\s<]+)/g,"<a href=\"$1\" target=\"_blank\" rel=\"noopener\">$1</a>").replace(/\*\*(.+?)\*\*/g,"<b>$1</b>").replace(/\n/g,"<br>")}
function add(c,h){var d=document.createElement("div");d.className="mxw-m "+c;d.innerHTML=h;log.appendChild(d);log.scrollTop=log.scrollHeight;return d}
function grow(){ta.style.height="auto";ta.style.height=Math.min(ta.scrollHeight,140)+"px"}
var inl=__INL__;
var gid="",gl=r.querySelector(".mxw-gl");
function greet(){add("mxw-a","Hey, schön, dass du da bist. Stell uns einfach deine Frage, wir antworten dir aus unserem Wissen.");
var s=document.createElement("div");s.className="mxw-s";["Wie lerne ich Klarträumen?","Was hilft beim Einschlafen?","Welche Artikel lohnen sich zum Einstieg?"].forEach(function(t){var b=document.createElement("button");b.type="button";b.textContent=t;b.onclick=function(){s.remove();ta.value=t;send()};s.appendChild(b)});log.appendChild(s)}
function quellen(q){var h="";if(q&&q.length){h+="<div class=mxw-q><b>Mehr dazu bei uns</b>";q.forEach(function(s){h+=s.url?"<a href=\""+esc(s.url)+"\" target=\"_blank\" rel=\"noopener\">"+esc(s.titel)+"</a>":"<span style=\"display:block\">"+esc(s.titel)+"</span>"});h+="</div>"}return h}
function post(o){var fd=new FormData();fd.append("action","mxw_gesp");fd.append("_ajax_nonce","__NONCE__");for(var k in o)fd.append(k,o[k]);return fetch("__AJ__",{method:"POST",body:fd,credentials:"same-origin"}).then(function(x){return x.json()})}
var GA=[],GQ="",GJ=0,GM=0,GV={},MNN=["Januar","Februar","März","April","Mai","Juni","Juli","August","September","Oktober","November","Dezember"],gs=r.querySelector(".mxw-gs"),gp=r.querySelector(".mxw-gp"),gdz=r.querySelector(".mxw-gd"),gj=r.querySelector(".mxw-gj"),gm=r.querySelector(".mxw-gm"),gc=r.querySelector(".mxw-gc");
function zeige(l){if(!gl)return;GA=l||[];if(gj){var ys={},o;GA.forEach(function(g){ys[(g.ym||"").slice(0,4)]=1});gj.innerHTML="";o=document.createElement("option");o.value="0";o.textContent="Jahr: alle";gj.appendChild(o);Object.keys(ys).sort().reverse().forEach(function(y){if(!y)return;o=document.createElement("option");o.value=y;o.textContent=y;gj.appendChild(o)});gj.value=String(GJ)}if(gm&&!gm.options.length){var o2=document.createElement("option");o2.value="0";o2.textContent="Monat: alle";gm.appendChild(o2);MNN.forEach(function(n,i){o2=document.createElement("option");o2.value=String(i+1);o2.textContent=n;gm.appendChild(o2)})}zeichne()}
function zeile(g){var d=document.createElement("div");d.className="mxw-g"+(g.gid===gid?" on":"");d.setAttribute("role","button");d.tabIndex=0;d.innerHTML="<i>💬</i><span><b>"+esc(g.titel)+"</b><small>"+esc(g.datum)+" · "+g.n+(g.n===1?" Frage":" Fragen")+"</small></span><button type=\"button\" class=\"mxw-del\" aria-label=\"Löschen\">×</button>";
d.addEventListener("click",function(e){if(e.target.classList.contains("mxw-del")){e.stopPropagation();if(confirm("Dieses Gespräch löschen?"))post({op:"del",gid:g.gid}).then(function(j){if(g.gid===gid)neu();if(j.success)zeige(j.data.liste)});return}laden(g.gid)});return d}
function zeichne(){gl.innerHTML="";if(!GA.length){if(gc)gc.textContent="";gl.innerHTML="<p class=mxw-gn>Hier erscheinen deine Gespräche, sobald du die erste Frage gestellt hast.</p>";return}
var q=GQ.trim().toLowerCase(),f=GA.filter(function(g){var y=(g.ym||"").slice(0,4),m=parseInt((g.ym||"").slice(5,7),10)||0;return(!q||String(g.titel).toLowerCase().indexOf(q)>-1)&&(!GJ||y===String(GJ))&&(!GM||m===GM)});
if(gc)gc.textContent=f.length===GA.length?GA.length+(GA.length===1?" Gespräch":" Gespräche"):f.length+" von "+GA.length;
if(gp)gp.textContent="Nach Datum filtern"+((GJ||GM)?" ●":"")+(gdz&&!gdz.hidden?" ▴":" ▾");
if(!f.length){gl.innerHTML="<p class=mxw-gn>Dazu gibt es kein Gespräch. Ändere die Suche oder den Filter.</p>";return}
var gr={},ord=[];f.forEach(function(g){var k=g.ym||"";if(!gr[k]){gr[k]=[];ord.push(k)}gr[k].push(g)});
ord.forEach(function(k){var arr=gr[k],vis=GV[k]||6,h=document.createElement("div");h.className="mxw-gmk";h.textContent=(k?MNN[(parseInt(k.slice(5,7),10)||1)-1]+" "+k.slice(0,4):"Ohne Datum")+" · "+arr.length+(arr.length===1?" Gespräch":" Gespräche");gl.appendChild(h);arr.slice(0,vis).forEach(function(g){gl.appendChild(zeile(g))});
if(arr.length>vis){var mb=document.createElement("button");mb.type="button";mb.className="mxw-gmr";mb.textContent="Die nächsten "+Math.min(6,arr.length-vis)+" zeigen";mb.onclick=function(){GV[k]=vis+6;zeichne()};gl.appendChild(mb)}})}
if(gs)gs.addEventListener("input",function(){GQ=gs.value;zeichne()});
if(gp)gp.addEventListener("click",function(){gdz.hidden=!gdz.hidden;zeichne()});
if(gj)gj.addEventListener("change",function(){GJ=parseInt(gj.value,10)||0;zeichne()});
if(gm)gm.addEventListener("change",function(){GM=parseInt(gm.value,10)||0;zeichne()});
function liste(){if(gl)post({op:"list"}).then(function(j){if(j.success)zeige(j.data.liste)})}
function neu(){gid="";v=[];log.innerHTML="";greet();ta.value="";grow();liste()}
function laden(id){post({op:"load",gid:id}).then(function(j){if(!j.success){alert(j.data||"Das hat nicht geklappt.");return}gid=id;v=[];log.innerHTML="";init=true;j.data.m.forEach(function(m){if(m.r==="u"){add("mxw-u",esc(m.t));v.push({r:"u",t:m.t})}else{add("mxw-a",fmt(m.t)+quellen(m.q));v.push({r:"a",t:m.t})}});log.scrollTop=log.scrollHeight;r.querySelector(".mxw-w").scrollIntoView({behavior:"smooth",block:"start"});liste()})}
function open(){if(!inl){document.body.appendChild(ov);ov.classList.add("on");document.body.classList.add("mxw-lock")}
if(!init){init=true;greet()}
if(!touch&&!inl){setTimeout(function(){ta.focus()},100)}}
function close(){if(inl)return;ov.classList.remove("on");document.body.classList.remove("mxw-lock");r.appendChild(ov)}
function send(){var q=ta.value.trim();if(!q||bt.disabled)return;ta.value="";grow();var sg=log.querySelector(".mxw-s");if(sg)sg.remove();add("mxw-u",esc(q));var w=add("mxw-a","<span class=mxw-t><i></i><i></i><i></i></span>");bt.disabled=true;
var fd=new FormData();fd.append("action","mxw_frage");fd.append("_ajax_nonce","__NONCE__");fd.append("frage",q);fd.append("verlauf",JSON.stringify(v.slice(-6)));fd.append("gid",gid);
fetch("__AJ__",{method:"POST",body:fd,credentials:"same-origin"}).then(function(x){return x.json()}).then(function(j){bt.disabled=false;
if(!j.success){w.innerHTML=esc(j.data||"Das hat leider nicht geklappt.");return}var a=j.data.antwort,h=fmt(a);
h+=quellen(j.data.quellen);if(j.data.gid){gid=j.data.gid;liste()}
w.innerHTML=h;v.push({r:"u",t:q});v.push({r:"a",t:a});log.scrollTop=log.scrollHeight}).catch(function(){bt.disabled=false;w.innerHTML="Oh, die Verbindung ist kurz weggebrochen. Schick es bitte noch einmal ab."})}
var st=r.querySelector(".mxw-start");if(st)st.addEventListener("click",open);r.querySelector(".mxw-x").addEventListener("click",close);
var nb=r.querySelector(".mxw-neu");if(nb)nb.addEventListener("click",neu);
if(inl){open();grow();liste()}else if(ta.value.trim()){open();grow();}
ov.addEventListener("click",function(e){if(e.target===ov)close()});document.addEventListener("keydown",function(e){if(e.key==="Escape"&&ov.classList.contains("on"))close()});
bt.addEventListener("click",send);ta.addEventListener("input",grow);
ta.addEventListener("keydown",function(e){if(e.key==="Enter"&&!e.shiftKey&&!touch){e.preventDefault();send()}});
})();</script>
HTML;
	$pre = '';
	if ( ! empty( $_GET['traum'] ) ) {
		$t = mxw_traum_text();
		if ( '' !== $t ) { $pre = 'Heute Nacht: ' . mb_substr( $t, 0, 280 ) . "\n\nWas sagt ihr dazu aus euren Videos und Artikeln?"; }
	}
	$kopf = $inline
		? '<div class="mxw-k"><small>🧭 Im Mentor Portal</small><b>Matrixxer AI Mind</b><p>Unser Wissen, unsere Stimme. Hier ist das gesammelte Wissen aus den Artikeln und Videos von Matrixxer und Matrixblogger.</p></div>'
		: '<button type="button" class="mxw-start"><span>💬</span><div>Chat mit uns<small>Frag uns, was dich beschäftigt</small></div></button><p class="mxw-h">Chat mit Nicki und Jonathan — aus unseren Videos und Artikeln.</p>';
	return str_replace( array( '__ID__', '__NAME__', '__NONCE__', '__AJ__', '__PRE__', '__KOPF__', '__CLS__', '__FOTO__', '__INL__', '__SUB__', '__NEU__', '__HIST__', '__BUD__' ), array( $id, $name, wp_create_nonce( 'mxw' ), esc_js( admin_url( 'admin-ajax.php' ) ), esc_textarea( $pre ), $kopf, $inline ? ' mxw-in' : '', esc_url( plugins_url( 'img/nicki-jonathan.png', MXC_FILE ) ), $inline ? 'true' : 'false', $inline ? 'KI in unserer Stimme · Nicki &amp; Jonathan' : 'Nicki &amp; Jonathan · Matrixxer Academy', $inline ? '<button type="button" class="mxw-neu">＋ Neues Gespräch</button>' : '', $inline ? '<div class="mxw-gh"><h3>🗂️ Meine früheren Gespräche <small class="mxw-gc"></small></h3><input type="search" class="mxw-gs" placeholder="Gespräch suchen: Wort oder Thema" aria-label="Gespräch suchen"><button type="button" class="mxw-gp">Nach Datum filtern ▾</button><div class="mxw-gd" hidden><select class="mxw-gj" aria-label="Jahr"></select><select class="mxw-gm" aria-label="Monat"></select></div><div class="mxw-gl"></div></div>' : '', $inline && function_exists( 'mxp_bud_balken' ) ? '<div class="mxw-bz">' . mxp_bud_balken( true ) . '</div>' : '' ), $tpl );
}
function mxw_traum_text( $uid = 0 ) {
	if ( ! function_exists( 'mxtr_t' ) ) { return ''; }
	$uid = $uid ? (int) $uid : get_current_user_id();
	if ( ! $uid ) { return ''; }
	global $wpdb;
	$r = $wpdb->get_row( $wpdb->prepare( 'SELECT art, text FROM ' . mxtr_t( 'eintrag' ) . ' WHERE user_id=%d AND tag=%s', $uid, current_time( 'Y-m-d' ) ) );
	if ( ! $r || 'nichts' === $r->art ) { return ''; }
	return trim( (string) $r->text );
}
add_shortcode( 'mx_wissen', 'mxw_chat_html' );

// ---------------------------------------------------------------------------
// Admin-Seite: Fragen, Quellen, Einstellungen
// ---------------------------------------------------------------------------

add_action( 'admin_post_mxw_save', function () {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Keine Berechtigung.' ); } check_admin_referer( 'mxw_save' );
	update_option( 'mxw_einst', array(
		'zugang' => 'mitglieder' === ( $_POST['zugang'] ?? '' ) ? 'mitglieder' : 'admin',
		'limit'  => max( 1, (int) ( $_POST['limit'] ?? 25 ) ),
		'name'   => sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) ) ?: 'Matrixxer Wissens-Assistent',
		'regeln' => sanitize_textarea_field( wp_unslash( $_POST['regeln'] ?? '' ) ),
		'stil'   => sanitize_textarea_field( wp_unslash( $_POST['stil'] ?? '' ) ),
		'fakten' => sanitize_textarea_field( wp_unslash( $_POST['fakten'] ?? '' ) ),
		'glossar' => sanitize_textarea_field( wp_unslash( $_POST['glossar'] ?? '' ) ),
		'tabu'   => sanitize_textarea_field( wp_unslash( $_POST['tabu'] ?? '' ) ),
	), false );
	wp_safe_redirect( admin_url( 'admin.php?page=matrixxer-core&tab=wissen&mxw=ok' ) ); exit;
} );
// ---------------------------------------------------------------------------
// Video-Transkripte (data/videotexte.json.gz): alle Videos des Kanals als gleichwertige Wissensquelle
// ---------------------------------------------------------------------------
function mxw_video_daten() {
	$f = dirname( __DIR__ ) . '/data/videotexte.json.gz';
	if ( ! is_readable( $f ) ) { return array(); }
	$raw = function_exists( 'gzdecode' ) ? gzdecode( (string) file_get_contents( $f ) ) : false;
	$a = $raw ? json_decode( $raw, true ) : null;
	return is_array( $a ) ? $a : array();
}
add_action( 'mxw_video_batch', function ( $off ) {
	$off = (int) $off; $per = 6;
	$all = mxw_video_daten(); $total = count( $all );
	foreach ( array_slice( $all, $off, $per ) as $v ) {
		if ( empty( $v['id'] ) || empty( $v['text'] ) ) { continue; }
		$url = 'https://www.youtube.com/watch?v=' . rawurlencode( $v['id'] );
		$titel = trim( (string) $v['titel'] ); if ( false === stripos( $titel, 'video' ) ) { $titel .= ' (Video)'; }
		mxw_speichern( 'yt', abs( crc32( $url ) ), $titel, $url, 'de', $titel . "\n\n" . mxw_klartext( (string) $v['text'] ) );
	}
	$neu = $off + $per; $fertig = $neu >= $total;
	update_option( 'mxw_video', array( 'state' => $fertig ? 'fertig' : 'läuft', 'off' => min( $neu, $total ), 'total' => $total, 'zeit' => time() ), false );
	if ( ! $fertig ) {
		wp_schedule_single_event( time() + 3, 'mxw_video_batch', array( $neu ) );
		if ( function_exists( 'spawn_cron' ) ) { spawn_cron(); }
	}
}, 10, 1 );
add_action( 'admin_post_mxw_video', function () {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Keine Berechtigung.' ); } check_admin_referer( 'mxw_video' );
	update_option( 'mxw_video', array( 'state' => 'läuft', 'off' => 0, 'total' => count( mxw_video_daten() ), 'zeit' => time() ), false );
	if ( ! wp_next_scheduled( 'mxw_video_batch', array( 0 ) ) ) { wp_schedule_single_event( time() + 2, 'mxw_video_batch', array( 0 ) ); }
	if ( function_exists( 'spawn_cron' ) ) { spawn_cron(); }
	wp_safe_redirect( admin_url( 'admin.php?page=matrixxer-core&tab=wissen&mxw=ok' ) ); exit;
} );
function mxw_video_status() {
	$st = get_option( 'mxw_video', array() ); $tot = count( mxw_video_daten() );
	if ( $tot < 1 ) { return 'Keine Videotexte im Plugin gefunden.'; }
	if ( ! is_array( $st ) || empty( $st['state'] ) ) { return $tot . ' Videotexte liegen bereit, noch nicht eingelesen.'; }
	if ( 'läuft' === $st['state'] ) {
		// Haengt der Lauf (z. B. Cron blockiert), beim Aufruf der Seite weitermachen
		if ( time() - (int) ( $st['zeit'] ?? 0 ) > 120 && ! wp_next_scheduled( 'mxw_video_batch', array( (int) $st['off'] ) ) ) { wp_schedule_single_event( time() + 2, 'mxw_video_batch', array( (int) $st['off'] ) ); }
		return 'Läuft: ' . (int) $st['off'] . ' von ' . (int) $st['total'] . ' Videos eingelesen. Seite später neu laden.';
	}
	return 'Fertig: ' . (int) $st['total'] . ' Videos eingelesen.';
}

add_action( 'admin_post_mxw_text', function () {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Keine Berechtigung.' ); } check_admin_referer( 'mxw_text' );
	$titel = sanitize_text_field( wp_unslash( $_POST['titel'] ?? '' ) ); $text = (string) wp_unslash( $_POST['text'] ?? '' );
	if ( ! empty( $_FILES['datei']['tmp_name'] ) && is_uploaded_file( $_FILES['datei']['tmp_name'] ) ) { $text .= "\n\n" . (string) file_get_contents( $_FILES['datei']['tmp_name'] ); if ( '' === $titel ) { $titel = sanitize_text_field( pathinfo( (string) $_FILES['datei']['name'], PATHINFO_FILENAME ) ); } }
	$text = trim( str_replace( "\r", '', $text ) );
	if ( '' === $titel || '' === $text ) { wp_safe_redirect( admin_url( 'admin.php?page=matrixxer-core&tab=wissen&mxw=leer' ) ); exit; }
	if ( ! mb_check_encoding( $text, 'UTF-8' ) ) { $text = mb_convert_encoding( $text, 'UTF-8', 'ISO-8859-1' ); }
	$n = mxw_speichern( 'text', abs( crc32( $titel ) ), $titel, esc_url_raw( wp_unslash( $_POST['url'] ?? '' ) ), 'de', $text );
	wp_safe_redirect( admin_url( 'admin.php?page=matrixxer-core&tab=wissen&mxw=text&n=' . (int) $n ) ); exit;
} );
add_action( 'admin_post_mxw_del', function () {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Keine Berechtigung.' ); } check_admin_referer( 'mxw_del' );
	global $wpdb; $wpdb->delete( mxw_t(), array( 'typ' => 'text', 'qid' => (int) ( $_POST['qid'] ?? 0 ) ) );
	wp_safe_redirect( admin_url( 'admin.php?page=matrixxer-core&tab=wissen&mxw=del' ) ); exit;
} );

function mxw_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) { return; }
	global $wpdb;
	$m = isset( $_GET['mxw'] ) ? sanitize_key( $_GET['mxw'] ) : '';
	echo '<div class="wrap"><h1>Wissens-KI</h1><p>Chat, Index, Ton und Tabu. Links: <b>Matrixxer → Wissens-KI</b>.</p>';
	$ms = array( 'ok' => 'Gespeichert.', 'emb' => 'Index arbeitet. Diese Seite offen lassen, die Zahl steigt von selbst.', 'idx' => 'Das Einlesen der Beiträge läuft im Hintergrund. Diese Seite in ein bis zwei Minuten neu laden.', 'text' => 'Text gespeichert (' . ( isset( $_GET['n'] ) ? (int) $_GET['n'] : 0 ) . ' Abschnitte).', 'leer' => 'Bitte Titel und Text oder Datei angeben.', 'del' => 'Gelöscht.', 'ext' => 'Das Einlesen läuft im Hintergrund. Diese Seite in ein paar Minuten neu laden.' );
	if ( isset( $ms[ $m ] ) ) { echo '<div class="notice notice-success"><p>' . esc_html( $ms[ $m ] ) . '</p></div>'; }
	echo '<div style="background:#fff;border:1px solid #ccd0d4;border-radius:6px;padding:16px 22px;margin:16px 0;max-width:900px"><h2 style="margin-top:0">Fragen ausprobieren</h2>' . mxw_chat_html() . '</div>';
	// Quellen
	$posts = (int) $wpdb->get_var( 'SELECT COUNT(DISTINCT qid) FROM ' . mxw_t() . " WHERE typ='post'" ); $pch = (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . mxw_t() . " WHERE typ='post'" );
	$st = get_option( 'mxw_idx', array() ); $st = is_array( $st ) ? $st : array();
	echo '<div style="background:#fff;border:1px solid #ccd0d4;border-radius:6px;padding:4px 22px 18px;margin:16px 0;max-width:900px"><h2>Quellen</h2>';
	$ytn = mxw_yt_index_zahl(); $ytmeta = mxw_yt_meta_zahl();
	echo '<p><strong>Blog-Beiträge:</strong> ' . $posts . ' Beiträge eingelesen (' . $pch . ' Abschnitte).' . ( ! empty( $st['state'] ) ? ' Stand: ' . esc_html( $st['state'] ) . ( 'läuft' === $st['state'] ? ' (' . (int) ( $st['done'] ?? 0 ) . ' von ca. ' . (int) ( $st['total'] ?? 0 ) . ')' : '' ) . '.' : '' ) . ' Neue und geänderte Beiträge werden automatisch aufgenommen.</p>';
	echo '<p><strong>YouTube-Transkripte:</strong> ' . $ytn . ' Videos im Index. An den Beiträgen gespeichert: ' . $ytmeta . '.</p>';
	echo '<p><strong>Videotexte des Kanals:</strong> ' . esc_html( mxw_video_status() ) . '</p><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="margin:0 0 12px">'; wp_nonce_field( 'mxw_video' );
	echo '<input type="hidden" name="action" value="mxw_video"><button class="button">Videotexte jetzt einlesen</button></form>';
	if ( $ytmeta < 1 ) {
		echo '<p>Der gesprochene Text liegt bei den älteren Videos nicht am Beitrag, nur der umgeschriebene Artikel. Der Artikel ist oben bei den Blog-Beiträgen schon drin. Ein neues Video kommt hier dazu, sobald beim Erstellen ein Transkript von YouTube ankommt und am Entwurf gespeichert wird.</p>';
	} elseif ( $ytn < $ytmeta ) {
		echo '<p>Die gespeicherten Transkripte werden jetzt nachgezogen. Diese Seite in ein, zwei Minuten neu laden, die Zahl steigt.</p>';
	}
	echo '<p id="mxw-vec">' . esc_html( mxw_vec_status() ) . '</p>';
	if ( mxw_embed_key() ) {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="margin:0 0 12px">'; wp_nonce_field( 'mxw_embed' );
		echo '<input type="hidden" name="action" value="mxw_embed"><button class="button">Ähnlichkeits-Index jetzt anstoßen</button></form>';
		$all = (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . mxw_t() );
		$okv = (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . mxw_t() . " WHERE vec IS NOT NULL AND vec<>''" );
		if ( $okv < $all ) {
			echo '<script>(function(){var n=0,el=document.getElementById("mxw-vec");function t(){var d=new FormData();d.append("action","mxw_embed_tick");d.append("_ajax_nonce","' . esc_js( wp_create_nonce( 'mxw_embed_tick' ) ) . '");fetch("' . esc_url( admin_url( 'admin-ajax.php' ) ) . '",{method:"POST",credentials:"same-origin",body:d}).then(function(r){return r.json()}).then(function(j){if(!j||!j.success){n++;if(n<8)setTimeout(t,4000);return;}var x=j.data||{};if(el)el.textContent="Ähnlichkeitssuche: "+x.ok+" von "+x.all+" Abschnitten mit Vektor."+(x.err?" Fehler: "+x.err:"");if(x.fertig)return;n=0;setTimeout(t,1500);}).catch(function(){n++;if(n<8)setTimeout(t,5000);});}t();})();</script>';
		}
	}
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">'; wp_nonce_field( 'mxw_index' );
	echo '<input type="hidden" name="action" value="mxw_index"><button class="button">' . ( $posts ? 'Alle Beiträge neu einlesen' : 'Alle Beiträge jetzt einlesen' ) . '</button></form>';
	echo '<h3 style="margin-top:22px">Jonathans Blog (fremde Adresse)</h3><p>' . mxw_ext_status() . '</p><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">'; wp_nonce_field( 'mxw_ext' );
	echo '<input type="hidden" name="action" value="mxw_ext"><input type="url" name="base" class="regular-text" value="' . esc_attr( ( get_option( 'mxw_ext' )['base'] ?? 'https://matrixblogger.de' ) ) . '"> <button class="button">Neu einlesen</button></form>';
	$rows = (array) $wpdb->get_results( 'SELECT qid, titel, COUNT(*) n FROM ' . mxw_t() . " WHERE typ='text' GROUP BY qid, titel ORDER BY titel" );
	echo '<h3 style="margin-top:22px">Eigene Texte (Skripte)</h3>';
	if ( $rows ) {
		echo '<table class="widefat striped" style="max-width:640px"><tbody>';
		foreach ( $rows as $r ) {
			echo '<tr><td>' . esc_html( $r->titel ) . '</td><td>' . (int) $r->n . ' Abschnitte</td><td><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" onsubmit="return confirm(\'Diesen Text entfernen?\')">';
			wp_nonce_field( 'mxw_del' ); echo '<input type="hidden" name="action" value="mxw_del"><input type="hidden" name="qid" value="' . (int) $r->qid . '"><button class="button button-small">Entfernen</button></form></td></tr>';
		}
		echo '</tbody></table>';
	} else { echo '<p>Noch keine eigenen Texte. Hier lassen sich zum Beispiel eigene Skripte hinzufügen (als Text, ohne Bilder).</p>'; }
	echo '<form method="post" enctype="multipart/form-data" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="margin-top:14px">'; wp_nonce_field( 'mxw_text' );
	echo '<input type="hidden" name="action" value="mxw_text"><p><input type="text" name="titel" class="regular-text" placeholder="Titel, z. B. Buch: Name des Buches"> <input type="url" name="url" class="regular-text" placeholder="Link (optional)"></p>';
	echo '<p><textarea name="text" rows="5" class="large-text" placeholder="Text einfügen …"></textarea></p><p>oder Datei (.txt / .md): <input type="file" name="datei" accept=".txt,.md,text/plain"></p><p><button class="button button-primary">Text hinzufügen</button></p></form></div>';
	// Einstellungen
	echo '<div style="background:#fff;border:1px solid #ccd0d4;border-radius:6px;padding:4px 22px 18px;margin:16px 0;max-width:900px"><h2>Einstellungen</h2><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">'; wp_nonce_field( 'mxw_save' );
	echo '<input type="hidden" name="action" value="mxw_save"><table class="form-table"><tr><th>Wer darf fragen?</th><td><select name="zugang"><option value="admin"' . selected( mxw_set( 'zugang', 'admin' ), 'admin', false ) . '>Nur Administratoren (Test)</option><option value="mitglieder"' . selected( mxw_set( 'zugang', 'admin' ), 'mitglieder', false ) . '>Alle angemeldeten Mitglieder</option></select></td></tr>';
	echo '<tr><th>Fragen pro Person und Tag</th><td><input type="number" min="1" name="limit" value="' . (int) mxw_set( 'limit', 25 ) . '" class="small-text"> <small>(gilt nicht für Administratoren)</small></td></tr>';
	echo '<tr><th>Name</th><td><input type="text" name="name" class="regular-text" value="' . esc_attr( mxw_set( 'name', 'Matrixxer Wissens-Assistent' ) ) . '"></td></tr>';
	echo '<tr><th>Begriffe, die dasselbe meinen</th><td><textarea name="glossar" rows="10" class="large-text">' . esc_textarea( mxw_glossar_text() ) . '</textarea><p class="description">Eine Zeile pro Gruppe, Begriffe mit = getrennt. Beispiel: npc = statisten = komparsen. Damit findet der Bot auch Artikel, die ein anderes Wort nutzen.</p></td></tr>';
	echo '<tr><th>Fakten über euch</th><td><textarea name="fakten" rows="6" class="large-text">' . esc_textarea( '' !== trim( (string) mxw_set( 'fakten', '' ) ) ? mxw_set( 'fakten', '' ) : trim( mxw_fakten_standard() ) ) . '</textarea><p class="description">Was der Assistent über euch, eure Seiten und Angebote wissen soll (zum Beispiel gehirnkicker.de ist euer Shop). Leer lassen und speichern stellt den Standard wieder her.</p></td></tr>';
	echo '<tr><th>Sprachstil</th><td><textarea name="stil" rows="12" class="large-text">' . esc_textarea( '' !== trim( (string) mxw_set( 'stil', '' ) ) ? mxw_set( 'stil', '' ) : trim( mxw_stil_standard() ) ) . '</textarea><p class="description">So klingt der Assistent. Feld leeren und speichern stellt den Standard wieder her.</p></td></tr>';
	echo '<tr><th>So sprechen wir nicht</th><td><textarea name="tabu" rows="6" class="large-text">' . esc_textarea( mxw_tabu_text() ) . '</textarea><p class="description">Wörter und Sätze, die der Bot nie benutzen soll. Eine Zeile pro Gruppe. Leer lassen und speichern stellt den Standard wieder her. Zusätzlich: unter „Antworten prüfen“ falsche Sätze umschreiben — die 8 neuesten Vorbilder zählen am stärksten.</p></td></tr>';
	echo '<tr><th>Zusätzliche Regeln</th><td><textarea name="regeln" rows="4" class="large-text" placeholder="z. B. Verweise bei Kursfragen auf den Kursbereich.">' . esc_textarea( mxw_set( 'regeln', '' ) ) . '</textarea></td></tr></table><p><button class="button button-primary">Speichern</button></p></form>';
	echo '<p class="description">Für Seiten und Beiträge gibt es den Kurzcode <code>[mx_wissen]</code>. Er zeigt das Chat-Fenster nur Personen, die fragen dürfen.</p></div></div>';
}
