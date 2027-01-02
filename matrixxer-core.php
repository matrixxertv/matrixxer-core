<?php
/**
 * Plugin Name: Matrixxer Core
 * Description: Alle eigenen Matrixxer-Funktionen an einem Ort: Module mit Uebersicht, Schalter, eigene Module (PHP/CSS) und Zugangsdaten.
 * Version: 1.1035.0
 * Author: Matrixxer
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

define( 'MXC_VERSION', '1.1035.0' ); // gleich wie 'Version:' oben
define( 'MXC_FILE', __FILE__ );
define( 'MXC_DIR', plugin_dir_path( __FILE__ ) );
define( 'MXC_CUSTOM_DIR', WP_CONTENT_DIR . '/mxc-custom/' );
// Nach einem Plugin-Update einmal den Seiten-Cache leeren, damit abgemeldete Besucher sofort die neue Startseite sehen
add_action( 'init', function () {
	if ( get_option( 'mxc_cache_v' ) === MXC_VERSION ) { return; }
	update_option( 'mxc_cache_v', MXC_VERSION, false );
	do_action( 'litespeed_purge_all' ); do_action( 'hostinger_purge_cache' ); do_action( 'wpfc_clear_all_cache' );
	if ( function_exists( 'rocket_clean_domain' ) ) { rocket_clean_domain(); }
	if ( function_exists( 'wp_cache_clear_cache' ) ) { wp_cache_clear_cache(); }
}, 1 );
// Notbremse: in wp-config.php  define( 'MXC_SAFE_MODE', true );  schaltet alle Module ab.

// ---------------------------------------------------------------------------
// Zugangsdaten: zuerst aus der Datenbank (Admin-Seite), dann aus config.php
// ---------------------------------------------------------------------------
function mxc_key_names() {
	return array(
		'MATRIXXER_REACH_API_TOKEN'             => 'Hostinger Reach Token (Newsletter)',
		'MATRIXXER_REACH_TAG_WEBSITE_SUBSCRIBER' => 'Reach-Tag Website-Abonnent',
		'MATRIXXER_REACH_TAG_WOOCOMMERCE'       => 'Reach-Tag WooCommerce-Kunde',
		'MATRIXXER_DIGISTORE_SECRET_KEY'        => 'Digistore24 Geheimschlüssel (Newsletter)',
		'MX_DS_WEBHOOK_SECRET'                  => 'Webhook-Schlüssel Digistore24 → WooCommerce',
		'MX_DIGISTORE_API_KEY'                  => 'Digistore24 API-Key (Abo kündigen, Rezensions-Gutscheine)',
		'MX_REACH_API_TOKEN'                    => 'Reach Token (Rezensionen)',
		'MX_YOUTUBE_API_KEY'                    => 'YouTube API-Key (YouTube-Beiträge)',
		'MX_CLAUDE_API_KEY'                     => 'Claude-API-Key (Wissen, YouTube-Beiträge, Übersetzer)',
		'MXFF_KEY'                              => 'Flux-Fragen: Danke-Seiten-Schlüssel',
		'MXC_GITHUB_TOKEN'                      => 'GitHub-Token für Plugin-Updates (nur Lesezugriff)',
		'MXC_OPENAI_API_KEY'                    => 'OpenAI-Key für Wissens-Suche (Ähnlichkeit / Embeddings)',
	);
}
foreach ( (array) get_option( 'mxc_keys', array() ) as $k => $v ) {
	if ( '' !== $v && ! defined( $k ) && isset( mxc_key_names()[ $k ] ) ) { define( $k, $v ); }
}
$ytab = (array) get_option( 'ytab_settings', array() );
if ( ! empty( $ytab['youtube_api_key'] ) && ! defined( 'MX_YOUTUBE_API_KEY' ) ) { define( 'MX_YOUTUBE_API_KEY', $ytab['youtube_api_key'] ); }
if ( ! empty( $ytab['claude_api_key'] ) && ! defined( 'MX_CLAUDE_API_KEY' ) ) { define( 'MX_CLAUDE_API_KEY', $ytab['claude_api_key'] ); }
if ( file_exists( MXC_DIR . 'config.php' ) ) { require_once MXC_DIR . 'config.php'; }

// Update-System (GitHub-Releases)
require_once MXC_DIR . 'includes/updater.php';

// ---------------------------------------------------------------------------
// Module (eingebaute + eigene)
// ---------------------------------------------------------------------------
function mxc_custom_list() { return (array) get_option( 'mxc_custom', array() ); }

function mxc_modules() {
	static $m = null;
	if ( null === $m ) {
		$m = require MXC_DIR . 'modules.php';
		foreach ( $m as $i => $mod ) {
			$m[ $i ]['path'] = MXC_DIR . $mod['file'];
			$ov = MXC_CUSTOM_DIR . 'override/' . basename( $mod['file'] );
			if ( is_readable( $ov ) ) { $m[ $i ]['path'] = $ov; $m[ $i ]['edited'] = 1; }
		}
		foreach ( mxc_custom_list() as $slug => $c ) {
			$ext = 'css' === $c['type'] ? '.css' : '.php';
			$m[] = array( 'slug' => $slug, 'file' => 'mxc-custom/' . $slug . $ext, 'path' => MXC_CUSTOM_DIR . $slug . $ext, 'group' => 'Eigene Module',
				'title' => $c['title'], 'desc' => $c['desc'], 'on' => 1, 'type' => $c['type'], 'custom' => 1 );
		}
	}
	return $m;
}

// Bereiche des bezahlten Mentor Portals (und ihre Grundlagen). Sie bleiben immer an: Ein einzelner Fehler, zum Beispiel mitten in einem Update, schaltete sie bisher dauerhaft und still ab (so war es bei Ruhepol).
function mxc_portal_module() {
	return array( 'traumdeutung', 'uebungsreihen', 'ai-mind-kern', 'wissen', 'ai-mind-tiefe', 'transformation', 'alma-training', 'wandel-flex', 'alma-erkl', 'alma-basis', 'alma-schwer', 'alma-verstehen', 'alma-themen', 'alma-alltag', 'transformation-weg', 'beobachter', 'analyse', 'alma-thema', 'entwicklung', 'wandel-tage', 'portal', 'aspekt-analyse', 'selbsterkenntnis', 'durchlauf-ki', 'academy', 'beobachter-neu', 'gespraechspakete', 'alma-buehne', 'erwachen', 'dissoziation-kurs', 'dissoziation-uebungen', 'astral-luna', 'astral-nacht', 'cognitus', 'portal-start', 'melden', 'dd-nachpruefung', 'experiment', 'anfaelligkeit', 'privatsphaere', 'alma-grundkurs', 'hauptaspekte', 'lehrplan-ueberschriften', 'erwachen-seelenspiegel', 'mail-bestaetigen' );
}
function mxc_is_on( $mod ) {
	if ( in_array( $mod['slug'] ?? '', mxc_portal_module(), true ) ) { return true; }
	// seit 1.900.0: Klartraum mit Luna gehört zum Mentor Portal und bleibt immer an (ein Fehler bei einem Update schaltet es nicht mehr ab)
	if ( in_array( $mod['slug'] ?? '', array( 'klartraum', 'klartraum-plus', 'klartraum-kapitel', 'alma-design' ), true ) ) { return true; }
	if ( 'stress' === ( $mod['slug'] ?? '' ) ) { return true; } // seit 1.1002.0: Ruhepol ist ein verkauftes Produkt und bleibt immer an (war auf der Website abgeschaltet, dadurch fehlte es im Seelenportal, in Relax und beim Käufer)
	if ( 'tagebuch-privat' === ( $mod['slug'] ?? '' ) ) { return true; } // Logbuch ist Kernfunktion: bleibt immer an (auch wenn es einmal wegen eines Fehlers abgeschaltet wurde)
	$st = get_option( 'mxc_state', array() );
	if ( isset( $st[ $mod['slug'] ] ) ) { return (bool) $st[ $mod['slug'] ]; }
	return (bool) $mod['on'];
}

// Schutz: Gibt es eine Funktion des Moduls schon (z. B. altes WPCode-Snippet noch aktiv), wird das Modul uebersprungen.
function mxc_find_duplicate( $mod ) {
	$code = is_readable( $mod['path'] ) ? (string) file_get_contents( $mod['path'] ) : '';
	if ( preg_match_all( '/^function\s+(\w+)\s*\(/m', $code, $m ) ) {
		foreach ( $m[1] as $fn ) { if ( function_exists( $fn ) ) { return $fn; } }
	}
	return '';
}

function mxc_run_module( $mod ) {
	if ( ! is_readable( $mod['path'] ) ) { return; }
	$dup = mxc_find_duplicate( $mod );
	if ( $dup ) { $GLOBALS['mxc_dups'][ $mod['slug'] ] = $dup; return; }
	try {
		( function () use ( $mod ) { include $mod['path']; } )();
		$err = get_option( 'mxc_errors', array() ); if ( isset( $err[ $mod['slug'] ] ) ) { unset( $err[ $mod['slug'] ] ); update_option( 'mxc_errors', $err, false ); } // lief jetzt fehlerfrei: alte Fehlermeldung weg
	} catch ( \Throwable $e ) {
		$err = get_option( 'mxc_errors', array() );
		$err[ $mod['slug'] ] = $e->getMessage() . ' (Zeile ' . $e->getLine() . ')';
		update_option( 'mxc_errors', $err, false );
		$st = get_option( 'mxc_state', array() );
		$st[ $mod['slug'] ] = 0;
		update_option( 'mxc_state', $st, false );
	}
}

add_action( 'plugins_loaded', function () {
	if ( defined( 'MXC_SAFE_MODE' ) && MXC_SAFE_MODE ) { return; }
	foreach ( mxc_modules() as $mod ) {
		if ( 'php' === $mod['type'] && mxc_is_on( $mod ) ) { mxc_run_module( $mod ); }
	}
}, 20 );

function mxc_css_hier( $mod ) {
	// Wie bis Version 1.61: alle Design-Dateien laden auf allen Seiten (die Seitenauswahl hat in der App Probleme gemacht)
	return true;
	$w = $mod['where'] ?? 'all';
	if ( 'all' === $w || '' === $w ) { return true; }
	$p = get_post();
	$sc = function ( $c ) use ( $p ) { return $p && has_shortcode( (string) $p->post_content, $c ); };
	$mx_seite = $p && preg_match( '/\[mx_/', (string) $p->post_content );
	if ( 'shop-blog' === $w ) {
		if ( is_page() && ! $mx_seite && ! is_front_page() ) { return true; }
		return is_singular( 'post' ) || is_home() || is_category() || is_tag() || is_date() || is_author() || is_search()
			|| ( function_exists( 'is_shop' ) && ( is_shop() || is_product() || is_product_taxonomy() || is_cart() || is_checkout() ) );
	}
	if ( 'kommentare' === $w ) { return is_singular() && ( comments_open() || get_comments_number() ); }
	if ( 'kurs' === $w ) { return is_singular( array( 'mx_kurs', 'mx_lektion' ) ) || is_post_type_archive( 'mx_kurs' ); }
	if ( 'community' === $w ) { return $mx_seite || is_singular( 'mx_woche' ); }
	if ( 'konto' === $w ) { return function_exists( 'is_account_page' ) && is_account_page(); }
	return true;
}
add_action( 'wp_enqueue_scripts', function () {
	if ( defined( 'MXC_SAFE_MODE' ) && MXC_SAFE_MODE ) { return; }
	foreach ( mxc_modules() as $mod ) {
		if ( 'css' !== $mod['type'] || ! mxc_is_on( $mod ) || ! is_readable( $mod['path'] ) || ! mxc_css_hier( $mod ) ) { continue; }
		$url = ! empty( $mod['custom'] ) ? content_url( 'mxc-custom/' . $mod['slug'] . '.css' ) : plugins_url( $mod['file'], MXC_FILE );
		wp_enqueue_style( 'mxc-' . $mod['slug'], $url, array(), MXC_VERSION );
	}
}, 20 );
// ---------------------------------------------------------------------------
// Verwaltung
// ---------------------------------------------------------------------------
add_action( 'admin_menu', function () {
	add_menu_page( 'Matrixxer Core', 'Matrixxer Core', 'manage_options', 'matrixxer-core', 'mxc_page', 'dashicons-screenoptions', 81 );
} );

function mxc_back( $tab, $msg = '', $extra = array() ) {
	$args = array_merge( array( 'page' => 'matrixxer-core', 'tab' => $tab ), $extra );
	if ( $msg ) { $args['msg'] = $msg; }
	wp_safe_redirect( add_query_arg( $args, admin_url( 'admin.php' ) ) );
	exit;
}
function mxc_guard( $nonce ) {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Keine Berechtigung.' ); }
	check_admin_referer( $nonce );
}

// Schalter speichern (je Gruppe oder alles)
add_action( 'admin_post_mxc_save', function () {
	mxc_guard( 'mxc_save' );
	$on = isset( $_POST['on'] ) && is_array( $_POST['on'] ) ? array_map( 'sanitize_key', array_keys( $_POST['on'] ) ) : array();
	$st = array();
	foreach ( mxc_modules() as $mod ) { $st[ $mod['slug'] ] = in_array( $mod['slug'], $on, true ) ? 1 : 0; }
	update_option( 'mxc_state', $st, false );
	delete_option( 'mxc_errors' );
	mxc_back( 'module', 'saved' );
} );

function mxc_reach_finde( $d, &$out ) {
	if ( ! is_array( $d ) ) { return; }
	if ( ! empty( $d['uuid'] ) && is_string( $d['uuid'] ) ) { $n = ''; foreach ( array( 'name', 'title', 'domain', 'email', 'label' ) as $f ) { if ( ! empty( $d[ $f ] ) && is_string( $d[ $f ] ) ) { $n = $d[ $f ]; break; } } $out[ $d['uuid'] ] = '' !== $n ? $n : '(ohne Namen)'; }
	foreach ( $d as $v ) { if ( is_array( $v ) ) { mxc_reach_finde( $v, $out ); } }
}
add_action( 'admin_post_mxc_reach_laden', function () {
	mxc_guard( 'mxc_reach_laden' );
	$tok = defined( 'MATRIXXER_REACH_API_TOKEN' ) ? MATRIXXER_REACH_API_TOKEN : '';
	$res = array( 'liste' => array(), 'log' => array() );
	if ( '' === $tok ) { $res['log'][] = 'Es ist noch kein Reach-Token gespeichert.'; }
	else {
		$get = function ( $pfad ) use ( $tok, &$res ) {
			$r = wp_remote_get( 'https://developers.hostinger.com/api/reach/v1/' . $pfad, array( 'headers' => array( 'Authorization' => 'Bearer ' . $tok, 'Accept' => 'application/json' ), 'timeout' => 15 ) );
			if ( is_wp_error( $r ) ) { $res['log'][] = $pfad . ': ' . $r->get_error_message(); return null; }
			$code = (int) wp_remote_retrieve_response_code( $r ); $body = (string) wp_remote_retrieve_body( $r );
			$res['log'][] = $pfad . ': HTTP ' . $code . ( 200 !== $code ? ' ' . mb_substr( wp_strip_all_tags( $body ), 0, 120 ) : '' );
			if ( 200 === $code && false !== strpos( $pfad, '/tags' ) ) { $res['roh'] = mb_substr( $body, 0, 2500 ); }
			return 200 === $code ? json_decode( $body, true ) : null;
		};
		$prof = array(); mxc_reach_finde( $get( 'profiles' ), $prof );
		foreach ( $prof as $pu => $pn ) {
			foreach ( array( 'tags', 'segments' ) as $art ) {
				$out = array(); mxc_reach_finde( $get( 'profiles/' . $pu . '/' . $art ), $out );
				if ( $out ) { $res['liste'][ $pn . ' / ' . ( 'tags' === $art ? 'Tags' : 'Segmente' ) ] = $out; }
			}
		}
	}
	set_transient( 'mxc_reach_' . get_current_user_id(), $res, 600 );
	mxc_back( 'keys' );
} );
add_action( 'admin_post_mxc_ds_neu', function () {
	mxc_guard( 'mxc_ds_neu' );
	$keys = (array) get_option( 'mxc_keys', array() );
	$keys['MX_DS_WEBHOOK_SECRET'] = wp_generate_password( 32, false );
	update_option( 'mxc_keys', $keys, false );
	set_transient( 'mxc_ds_url_' . get_current_user_id(), home_url( '/wp-json/matrixxer/v1/digistore-woo-order?secret=' . $keys['MX_DS_WEBHOOK_SECRET'] ), 600 );
	mxc_back( 'keys' );
} );
// Zugangsdaten speichern
add_action( 'admin_post_mxc_keys', function () {
	mxc_guard( 'mxc_keys' );
	$keys = (array) get_option( 'mxc_keys', array() );
	foreach ( mxc_key_names() as $k => $label ) {
		$v = isset( $_POST['key'][ $k ] ) ? trim( wp_unslash( $_POST['key'][ $k ] ) ) : '';
		if ( '' !== $v ) { $keys[ $k ] = $v; }
		if ( ! empty( $_POST['clear'][ $k ] ) ) { unset( $keys[ $k ] ); }
	}
	update_option( 'mxc_keys', $keys, false );
	$yt = (array) get_option( 'ytab_settings', array() );
	if ( ! empty( $keys['MX_YOUTUBE_API_KEY'] ) ) { $yt['youtube_api_key'] = $keys['MX_YOUTUBE_API_KEY']; }
	if ( ! empty( $keys['MX_CLAUDE_API_KEY'] ) ) { $yt['claude_api_key'] = $keys['MX_CLAUDE_API_KEY']; }
	if ( $yt ) { update_option( 'ytab_settings', $yt, false ); }
	mxc_back( 'keys', 'saved' );
} );

// Eigenes Modul speichern
add_action( 'admin_post_mxc_custom_save', function () {
	mxc_guard( 'mxc_custom_save' );
	$title = sanitize_text_field( wp_unslash( $_POST['title'] ?? '' ) );
	$type  = ( isset( $_POST['type'] ) && 'css' === $_POST['type'] ) ? 'css' : 'php';
	$desc  = sanitize_text_field( wp_unslash( $_POST['desc'] ?? '' ) );
	$code  = (string) wp_unslash( $_POST['code'] ?? '' );
	$orig  = sanitize_key( $_POST['orig'] ?? '' );
	if ( '' === $title || '' === trim( $code ) ) { mxc_back( 'custom', 'empty', $orig ? array( 'edit' => $orig ) : array() ); }
	$code = preg_replace( '/^\s*<\?php\s*/i', '', $code ); // evtl. mitgeschriebenes <?php entfernen
	if ( 'css' === $type ) {
		$code = preg_replace( '#</?style[^>]*>#i', '', $code );
	} else {
		try { token_get_all( "<?php\n" . $code, TOKEN_PARSE ); }
		catch ( \Throwable $e ) {
			set_transient( 'mxc_form_' . get_current_user_id(), compact( 'title', 'type', 'desc', 'code', 'orig' ), 300 );
			mxc_back( 'custom', 'syntax', array( 'detail' => rawurlencode( $e->getMessage() . ' (Zeile ' . $e->getLine() . ')' ), 'edit' => $orig ) );
		}
	}
	$list = mxc_custom_list();
	$slug = $orig ? $orig : 'eigen-' . sanitize_title( $title );
	if ( ! $orig ) { $base = $slug; $n = 2; while ( isset( $list[ $slug ] ) ) { $slug = $base . '-' . $n++; } }
	if ( $orig && isset( $list[ $orig ] ) && $list[ $orig ]['type'] !== $type ) {
		@unlink( MXC_CUSTOM_DIR . $orig . ( 'css' === $list[ $orig ]['type'] ? '.css' : '.php' ) );
	}
	if ( ! wp_mkdir_p( MXC_CUSTOM_DIR ) ) { mxc_back( 'custom', 'nodir' ); }
	@file_put_contents( MXC_CUSTOM_DIR . 'index.php', "<?php // Silence is golden.\n" );
	$file = MXC_CUSTOM_DIR . $slug . ( 'css' === $type ? '.css' : '.php' );
	$body = 'css' === $type ? $code . "\n" : "<?php\nif ( ! defined( 'ABSPATH' ) ) { exit; }\n" . $code . "\n";
	if ( false === file_put_contents( $file, $body ) ) { mxc_back( 'custom', 'nodir' ); }
	$list[ $slug ] = array( 'title' => $title, 'type' => $type, 'desc' => $desc );
	update_option( 'mxc_custom', $list, false );
	delete_transient( 'mxc_form_' . get_current_user_id() );
	mxc_back( 'custom', 'saved' );
} );

add_action( 'admin_post_mxc_custom_delete', function () {
	mxc_guard( 'mxc_custom_delete' );
	$slug = sanitize_key( $_POST['slug'] ?? '' );
	$list = mxc_custom_list();
	if ( isset( $list[ $slug ] ) ) {
		@unlink( MXC_CUSTOM_DIR . $slug . ( 'css' === $list[ $slug ]['type'] ? '.css' : '.php' ) );
		unset( $list[ $slug ] );
		update_option( 'mxc_custom', $list, false );
	}
	mxc_back( 'custom', 'deleted' );
} );


// Eingebautes Modul bearbeiten (eigene Fassung liegt in wp-content/mxc-custom/override/ und überlebt Plugin-Updates)
function mxc_builtin( $slug ) {
	foreach ( mxc_modules() as $mod ) { if ( $mod['slug'] === $slug && empty( $mod['custom'] ) ) { return $mod; } }
	return null;
}
function mxc_strip_header( $code ) {
	$code = preg_replace( '/^<\?php\s*\n(?:\/\* Matrixxer Core[^\n]*\*\/\n)?if \( ! defined\( \'ABSPATH\' \) \) \{ exit; \}\n/', '', $code );
	return preg_replace( '/^<\?php\s*/', '', $code );
}
add_action( 'admin_post_mxc_mod_save', function () {
	mxc_guard( 'mxc_mod_save' );
	$slug = sanitize_key( $_POST['slug'] ?? '' );
	$mod  = mxc_builtin( $slug );
	if ( ! $mod ) { mxc_back( 'module' ); }
	$code = (string) wp_unslash( $_POST['code'] ?? '' );
	if ( '' === trim( $code ) ) { mxc_back( 'edit', 'empty', array( 'mod' => $slug ) ); }
	$code = preg_replace( '/^\s*<\?php\s*/i', '', $code );
	if ( 'css' === $mod['type'] ) {
		$code = preg_replace( '#</?style[^>]*>#i', '', $code );
	} else {
		try { token_get_all( "<?php\n" . $code, TOKEN_PARSE ); }
		catch ( \Throwable $e ) {
			set_transient( 'mxc_formmod_' . get_current_user_id(), array( 'slug' => $slug, 'code' => $code ), 600 );
			mxc_back( 'edit', 'syntax', array( 'mod' => $slug, 'detail' => rawurlencode( $e->getMessage() . ' (Zeile ' . $e->getLine() . ')' ) ) );
		}
	}
	$dir = MXC_CUSTOM_DIR . 'override/';
	if ( ! wp_mkdir_p( $dir ) ) { mxc_back( 'edit', 'nodir', array( 'mod' => $slug ) ); }
	@file_put_contents( MXC_CUSTOM_DIR . 'index.php', "<?php // Silence is golden.\n" );
	@file_put_contents( $dir . 'index.php', "<?php // Silence is golden.\n" );
	$body = 'css' === $mod['type'] ? $code . "\n" : "<?php\nif ( ! defined( 'ABSPATH' ) ) { exit; }\n" . $code . "\n";
	if ( false === file_put_contents( $dir . basename( $mod['file'] ), $body ) ) { mxc_back( 'edit', 'nodir', array( 'mod' => $slug ) ); }
	// Modul nach Fehler wieder freigeben
	$err = get_option( 'mxc_errors', array() ); unset( $err[ $slug ] ); update_option( 'mxc_errors', $err, false );
	$st = get_option( 'mxc_state', array() ); $st[ $slug ] = 1; update_option( 'mxc_state', $st, false );
	delete_transient( 'mxc_formmod_' . get_current_user_id() );
	mxc_back( 'module', 'saved' );
} );
add_action( 'admin_post_mxc_mod_reset', function () {
	mxc_guard( 'mxc_mod_reset' );
	$slug = sanitize_key( $_POST['slug'] ?? '' );
	$mod  = mxc_builtin( $slug );
	if ( $mod ) { @unlink( MXC_CUSTOM_DIR . 'override/' . basename( $mod['file'] ) ); }
	mxc_back( 'module', 'saved' );
} );

function mxc_tab_edit() {
	$slug = sanitize_key( $_GET['mod'] ?? '' );
	$mod  = mxc_builtin( $slug );
	if ( ! $mod ) { echo '<p>Modul nicht gefunden.</p>'; return; }
	$code = mxc_strip_header( (string) file_get_contents( $mod['path'] ) );
	$tr = get_transient( 'mxc_formmod_' . get_current_user_id() );
	if ( $tr && $tr['slug'] === $slug ) { $code = $tr['code']; }
	echo '<h2>Code bearbeiten: ' . esc_html( $mod['title'] ) . ' <code>' . esc_html( strtoupper( $mod['type'] ) ) . '</code></h2>';
	echo '<p>' . esc_html( $mod['desc'] ) . '</p>';
	if ( ! empty( $mod['edited'] ) ) { echo '<p><strong>Hier ist deine eigene Fassung aktiv.</strong> Sie bleibt bei Plugin-Updates erhalten.</p>'; }
	echo '<p>Den kompletten neuen Code hier hineinkopieren (alten ersetzen) und speichern. PHP wird auf Syntaxfehler geprüft.</p>';
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="max-width:1100px">';
	wp_nonce_field( 'mxc_mod_save' );
	echo '<input type="hidden" name="action" value="mxc_mod_save"><input type="hidden" name="slug" value="' . esc_attr( $slug ) . '">';
	echo '<textarea name="code" rows="30" style="width:100%;font-family:monospace;font-size:13px" spellcheck="false">' . esc_textarea( $code ) . '</textarea>';
	echo '<p><button class="button button-primary">Speichern</button> <a class="button" href="' . mxc_tab_url( 'module' ) . '">Abbrechen</a></p></form>';
	if ( ! empty( $mod['edited'] ) ) {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" onsubmit="return confirm(\'Zurück auf die Originalfassung aus dem Plugin?\')">';
		wp_nonce_field( 'mxc_mod_reset' );
		echo '<input type="hidden" name="action" value="mxc_mod_reset"><input type="hidden" name="slug" value="' . esc_attr( $slug ) . '"><button class="button">Auf Original zurücksetzen</button></form>';
	}
}

function mxc_tab_url( $tab ) { return esc_url( admin_url( 'admin.php?page=matrixxer-core&tab=' . $tab ) ); }

function mxc_wissen_admin() {
	if ( ! current_user_can( 'manage_options' ) ) { return; }
	if ( function_exists( 'mxw_admin_page' ) ) { mxw_admin_page(); return; }
	echo '<div class="wrap"><h1>Wissens-KI</h1><p>Das Modul Wissens-KI ist aus. Unter Matrixxer → Module einschalten, dann diese Seite neu laden.</p></div>';
}
add_action( 'admin_menu', function () {
	add_submenu_page( 'matrixxer-core', 'Wissens-KI', 'Wissens-KI', 'manage_options', 'mxw', 'mxc_wissen_admin' );
	global $submenu, $_registered_pages;
	if ( ! empty( $submenu['matrixxer-core'] ) ) {
		$rest = array(); $mxw = null;
		foreach ( $submenu['matrixxer-core'] as $it ) {
			if ( isset( $it[2] ) && 'mxw' === $it[2] ) { $mxw = $it; } else { $rest[] = $it; }
		}
		if ( $mxw ) {
			$pos = count( $rest );
			foreach ( $rest as $i => $r ) { if ( isset( $r[2] ) && false !== strpos( (string) $r[2], 'tab=keys' ) ) { $pos = $i; break; } }
			array_splice( $rest, $pos, 0, array( $mxw ) ); $submenu['matrixxer-core'] = $rest;
		}
	}
	if ( ! is_array( $_registered_pages ) ) { $_registered_pages = array(); }
	foreach ( array( 'toplevel_page_mxw', 'matrixxer-core_page_mxw', 'admin_page_mxw', 'tools_page_mxw' ) as $h ) {
		$_registered_pages[ $h ] = true;
		if ( ! has_action( $h, 'mxc_wissen_admin' ) ) { add_action( $h, 'mxc_wissen_admin' ); }
	}
}, 1000 );

function mxc_page() {
	if ( ! current_user_can( 'manage_options' ) ) { return; }
	$tab = isset( $_GET['tab'] ) ? sanitize_key( $_GET['tab'] ) : 'module';
	$msgs = array( 'saved' => 'Gespeichert. Bei Änderungen am Aussehen bitte LiteSpeed und Cloudflare leeren.', 'deleted' => 'Modul gelöscht.',
		'empty' => 'Bitte Titel und Code ausfüllen.', 'nodir' => 'Die Datei konnte nicht geschrieben werden (Ordner wp-content nicht beschreibbar).', 'syntax' => 'Der PHP-Code hat einen Syntaxfehler und wurde nicht gespeichert.', 'checked' => 'Update-Prüfung abgeschlossen.' );
	$titel = array( 'keys' => 'Zugangsdaten', 'updates' => 'Updates', 'wissen' => 'Wissens-KI' );
	echo '<div class="wrap"><h1>' . esc_html( $titel[ $tab ] ?? 'Code Snippets' ) . '</h1>';
	if ( function_exists( 'mxm_tabs' ) ) { $ak = 'keys' === $tab ? 'zugangsdaten' : ( 'updates' === $tab ? 'updates' : ( 'wissen' === $tab ? 'wissens-ki' : 'code-snippets' ) ); mxm_tabs( $ak ); }
	if ( ! isset( $titel[ $tab ] ) ) {
		echo '<h2 class="nav-tab-wrapper">';
		foreach ( array( 'module' => 'Code Snippets', 'custom' => 'Eigenes Snippet / neu' ) as $t => $l ) {
			echo '<a class="nav-tab' . ( $t === $tab ? ' nav-tab-active' : '' ) . '" href="' . mxc_tab_url( $t ) . '">' . esc_html( $l ) . '</a>';
		}
		echo '</h2>';
	}
	if ( isset( $_GET['msg'], $msgs[ $_GET['msg'] ] ) ) {
		$bad = in_array( $_GET['msg'], array( 'empty', 'nodir', 'syntax' ), true );
		echo '<div class="notice notice-' . ( $bad ? 'error' : 'success' ) . '"><p>' . esc_html( $msgs[ $_GET['msg'] ] );
		if ( ! empty( $_GET['detail'] ) ) { echo '<br><code>' . esc_html( rawurldecode( wp_unslash( $_GET['detail'] ) ) ) . '</code>'; }
		echo '</p></div>';
	}
	if ( defined( 'MXC_SAFE_MODE' ) && MXC_SAFE_MODE ) { echo '<div class="notice notice-warning"><p><strong>Sicherer Modus aktiv:</strong> MXC_SAFE_MODE steht in der wp-config.php. Alle Module sind abgeschaltet.</p></div>'; }
	try {
		if ( 'wissen' === $tab ) { mxc_wissen_admin(); } elseif ( 'updates' === $tab ) { mxc_tab_updates(); } elseif ( 'keys' === $tab ) { mxc_tab_keys(); } elseif ( 'edit' === $tab ) { mxc_tab_edit(); } elseif ( 'custom' === $tab ) { mxc_tab_custom(); } else { mxc_tab_modules(); }
	} catch ( \Throwable $e ) { echo '<div class="notice notice-error"><p><strong>Diese Seite hat einen Fehler:</strong> ' . esc_html( $e->getMessage() ) . ' (' . esc_html( basename( $e->getFile() ) ) . ', Zeile ' . (int) $e->getLine() . ')</p></div>'; }
	echo '</div>';
}

function mxc_tab_modules() {
	$err = get_option( 'mxc_errors', array() );
	$dups = isset( $GLOBALS['mxc_dups'] ) ? $GLOBALS['mxc_dups'] : array();
	$groups = array();
	foreach ( mxc_modules() as $mod ) { $groups[ $mod['group'] ][] = $mod; }
	echo '<p>Alle eigenen Funktionen von matrixxer.com, nach Thema geordnet. Gruppe aufklappen, Haken weg = Modul aus. Ein Modul mit Fehler wird automatisch abgeschaltet und rot angezeigt.</p>';
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
	wp_nonce_field( 'mxc_save' );
	echo '<input type="hidden" name="action" value="mxc_save">';
	foreach ( $groups as $g => $list ) {
		$on = 0; $bad = 0;
		foreach ( $list as $mod ) { if ( mxc_is_on( $mod ) ) { $on++; } if ( isset( $err[ $mod['slug'] ] ) || isset( $dups[ $mod['slug'] ] ) ) { $bad++; } }
		echo '<details style="max-width:1100px;margin:10px 0;background:#fff;border:1px solid #c3c4c7;border-radius:6px"' . ( $bad ? ' open' : '' ) . '><summary style="padding:12px 16px;cursor:pointer;font-size:15px"><strong>' . esc_html( $g ) . '</strong> <span style="color:#646970">– ' . $on . ' von ' . count( $list ) . ' an</span>';
		if ( $bad ) { echo ' <span style="color:#b32d2e"><strong>– ' . $bad . ' mit Problem</strong></span>'; }
		echo '</summary><table class="widefat striped" style="border:0;border-top:1px solid #dcdcde"><tbody>';
		foreach ( $list as $mod ) {
			$e = isset( $err[ $mod['slug'] ] ) ? $err[ $mod['slug'] ] : '';
			if ( isset( $dups[ $mod['slug'] ] ) ) { $e = 'Übersprungen: Die Funktion ' . $dups[ $mod['slug'] ] . '() gibt es schon. Vermutlich ist das gleiche Snippet in WPCode noch aktiv. In WPCode deaktivieren.'; }
			echo '<tr' . ( $e ? ' style="background:#fde8e8"' : '' ) . '><td style="width:50px"><input type="checkbox" name="on[' . esc_attr( $mod['slug'] ) . ']" value="1"' . checked( mxc_is_on( $mod ), true, false ) . '></td>';
			echo '<td style="width:290px"><strong>' . esc_html( $mod['title'] ) . '</strong></td><td>' . esc_html( $mod['desc'] );
			if ( $e ) { echo '<br><span style="color:#b32d2e"><strong>Problem:</strong> ' . esc_html( $e ) . '</span>'; }
			if ( ! empty( $mod['edited'] ) ) { echo '<br><span style="color:#7c4dff">eigene Fassung aktiv</span>'; }
			$link = ! empty( $mod['custom'] ) ? admin_url( 'admin.php?page=matrixxer-core&tab=custom&edit=' . $mod['slug'] ) : admin_url( 'admin.php?page=matrixxer-core&tab=edit&mod=' . $mod['slug'] );
			echo '</td><td style="width:110px"><a href="' . esc_url( $link ) . '">Code bearbeiten</a></td></tr>';
		}
		echo '</tbody></table></details>';
	}
	echo '<p style="margin-top:18px"><button class="button button-primary">Speichern</button></p></form>';
}

function mxc_tab_custom() {
	$list = mxc_custom_list();
	$edit = isset( $_GET['edit'] ) ? sanitize_key( $_GET['edit'] ) : '';
	$f = array( 'title' => '', 'type' => 'php', 'desc' => '', 'code' => '', 'orig' => '' );
	$tr = get_transient( 'mxc_form_' . get_current_user_id() );
	if ( $tr && ( $tr['orig'] === $edit ) ) { $f = $tr; }
	elseif ( $edit && isset( $list[ $edit ] ) ) {
		$c = $list[ $edit ]; $ext = 'css' === $c['type'] ? '.css' : '.php';
		$code = is_readable( MXC_CUSTOM_DIR . $edit . $ext ) ? file_get_contents( MXC_CUSTOM_DIR . $edit . $ext ) : '';
		$code = preg_replace( '/^<\?php\s*\nif \( ! defined\( \'ABSPATH\' \) \) \{ exit; \}\n/', '', $code );
		$f = array( 'title' => $c['title'], 'type' => $c['type'], 'desc' => $c['desc'], 'code' => $code, 'orig' => $edit );
	}
	echo '<h2>' . ( $f['orig'] ? 'Modul bearbeiten' : 'Neues Modul anlegen' ) . '</h2>';
	echo '<p>Hier fügst du neuen PHP- oder CSS-Code ein, wie früher bei WPCode. PHP ohne <code>&lt;?php</code> am Anfang einfügen. PHP wird vor dem Speichern auf Syntaxfehler geprüft. Danach erscheint das Modul unter "Module" in der Gruppe "Eigene Module".</p>';
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="max-width:1000px">';
	wp_nonce_field( 'mxc_custom_save' );
	echo '<input type="hidden" name="action" value="mxc_custom_save"><input type="hidden" name="orig" value="' . esc_attr( $f['orig'] ) . '">';
	echo '<p><label><strong>Titel</strong><br><input type="text" name="title" class="regular-text" style="width:100%" value="' . esc_attr( $f['title'] ) . '"></label></p>';
	echo '<p><label><strong>Was tut es?</strong> (ein Satz für die Übersicht)<br><input type="text" name="desc" style="width:100%" value="' . esc_attr( $f['desc'] ) . '"></label></p>';
	echo '<p><strong>Art</strong> &nbsp; <label><input type="radio" name="type" value="php"' . checked( $f['type'], 'php', false ) . '> PHP</label> &nbsp; <label><input type="radio" name="type" value="css"' . checked( $f['type'], 'css', false ) . '> CSS</label></p>';
	echo '<p><label><strong>Code</strong><br><textarea name="code" rows="22" style="width:100%;font-family:monospace;font-size:13px" spellcheck="false">' . esc_textarea( $f['code'] ) . '</textarea></label></p>';
	echo '<p><button class="button button-primary">Speichern</button> ' . ( $f['orig'] ? '<a class="button" href="' . mxc_tab_url( 'custom' ) . '">Abbrechen</a>' : '' ) . '</p></form>';
	if ( $list ) {
		echo '<h2 style="margin-top:34px">Meine eigenen Module</h2><table class="widefat striped" style="max-width:1000px"><tbody>';
		foreach ( $list as $slug => $c ) {
			echo '<tr><td><strong>' . esc_html( $c['title'] ) . '</strong> <code>' . esc_html( strtoupper( $c['type'] ) ) . '</code><br>' . esc_html( $c['desc'] ) . '</td><td style="width:220px"><a class="button" href="' . esc_url( admin_url( 'admin.php?page=matrixxer-core&tab=custom&edit=' . $slug ) ) . '">Bearbeiten</a> ';
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:inline" onsubmit="return confirm(\'Modul wirklich löschen?\')">';
			wp_nonce_field( 'mxc_custom_delete' );
			echo '<input type="hidden" name="action" value="mxc_custom_delete"><input type="hidden" name="slug" value="' . esc_attr( $slug ) . '"><button class="button">Löschen</button></form></td></tr>';
		}
		echo '</tbody></table>';
	}
}

function mxc_tab_keys() {
	$rr = get_transient( 'mxc_reach_' . get_current_user_id() );
	if ( $rr ) {
		delete_transient( 'mxc_reach_' . get_current_user_id() );
		echo '<div style="background:#eaf7ee;border:1px solid #1a7f37;padding:14px 18px;margin:0 0 18px;max-width:900px"><h3 style="margin-top:0">Reach-Gruppen</h3>';
		if ( $rr['liste'] ) { foreach ( $rr['liste'] as $pfad => $l ) { echo '<p><b>' . esc_html( $pfad ) . '</b></p><table class="widefat striped"><tbody>'; foreach ( $l as $u => $n ) { echo '<tr><td>' . esc_html( $n ) . '</td><td><input type="text" readonly onclick="this.select()" style="width:100%" value="' . esc_attr( $u ) . '"></td></tr>'; } echo '</tbody></table>'; } }
		else { echo '<p>Nichts gefunden.</p>'; }
		if ( ! empty( $rr['roh'] ) ) { echo '<p><b>Rohantwort der Tags:</b></p><textarea readonly rows="10" style="width:100%;font-family:monospace;font-size:12px" onclick="this.select()">' . esc_textarea( $rr['roh'] ) . '</textarea>'; }
		echo '<p style="color:#646970;font-size:12px">' . esc_html( implode( ' | ', $rr['log'] ) ) . '</p></div>';
	}
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="margin:0 0 18px">'; wp_nonce_field( 'mxc_reach_laden' );
	echo '<input type="hidden" name="action" value="mxc_reach_laden"><button class="button">Reach-Gruppen laden</button> <span style="color:#646970">zeigt die Namen deiner Reach-Gruppen mit ihren Kennungen</span></form>';
	$ds_url = get_transient( 'mxc_ds_url_' . get_current_user_id() );
	if ( $ds_url ) {
		echo '<div style="background:#eaf7ee;border:1px solid #1a7f37;padding:14px 18px;margin:0 0 18px;max-width:900px"><h3 style="margin-top:0">Neue Digistore-Adresse</h3><p>Diese Adresse in Digistore24 eintragen (Einstellungen → Schnittstellen/IPN → URL ersetzen). Lang auf das Feld tippen, alles markieren, kopieren.</p><input type="text" readonly onclick="this.select()" style="width:100%" value="' . esc_attr( $ds_url ) . '"></div>';
		delete_transient( 'mxc_ds_url_' . get_current_user_id() );
	}
	if ( ! defined( 'MX_DS_WEBHOOK_SECRET' ) || '' === (string) MX_DS_WEBHOOK_SECRET ) {
		echo '<div style="background:#fff8e5;border:1px solid #dba617;padding:14px 18px;margin:0 0 18px;max-width:900px"><h3 style="margin-top:0">Digistore-Schlüssel fehlt</h3><p>Ohne diesen Schlüssel lehnt die Website Bestellungen von Digistore ab. Ein Tipp erzeugt einen neuen Schlüssel und zeigt dir die fertige Adresse zum Eintragen in Digistore24.</p><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		wp_nonce_field( 'mxc_ds_neu' );
		echo '<input type="hidden" name="action" value="mxc_ds_neu"><button class="button button-primary">Neuen Digistore-Schlüssel erzeugen</button></form></div>';
	}
	echo '<p>Hier trägst du Schlüssel und Tokens ein. Gespeicherte Werte werden aus Sicherheitsgründen nie angezeigt. Feld leer lassen = Wert bleibt unverändert. Neu eingetragene Werte haben Vorrang vor der alten Datei config.php.</p>';
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" autocomplete="off">';
	wp_nonce_field( 'mxc_keys' );
	echo '<input type="hidden" name="action" value="mxc_keys"><table class="widefat striped" style="max-width:900px"><thead><tr><th>Schlüssel</th><th style="width:90px">Status</th><th style="width:330px">Neuer Wert</th><th style="width:70px">Löschen</th></tr></thead><tbody>';
	$db = (array) get_option( 'mxc_keys', array() );
	foreach ( mxc_key_names() as $c => $label ) {
		$v = defined( $c ) ? (string) constant( $c ) : '';
		if ( '' === $v ) {
			$yt = (array) get_option( 'ytab_settings', array() );
			if ( 'MX_YOUTUBE_API_KEY' === $c ) { $v = (string) ( $yt['youtube_api_key'] ?? '' ); }
			if ( 'MX_CLAUDE_API_KEY' === $c ) { $v = (string) ( $yt['claude_api_key'] ?? '' ); }
		}
		$ok = '' !== $v && 0 !== strpos( $v, 'HIER_' );
		echo '<tr><td>' . esc_html( $label ) . '<br><code style="font-size:11px">' . esc_html( $c ) . '</code></td><td>' . ( $ok ? '<span style="color:#1a7f37">gesetzt</span>' : '<span style="color:#b32d2e">fehlt</span>' ) . '</td>';
		echo '<td><input type="password" name="key[' . esc_attr( $c ) . ']" autocomplete="new-password" style="width:100%" placeholder="' . ( $ok ? 'leer lassen = behalten' : 'hier eintragen' ) . '"></td>';
		echo '<td>' . ( isset( $db[ $c ] ) ? '<input type="checkbox" name="clear[' . esc_attr( $c ) . ']" value="1" title="gespeicherten Wert entfernen">' : '' ) . '</td></tr>';
	}
	echo '</tbody></table><p><button class="button button-primary">Speichern</button></p></form>';
	echo '<p style="color:#646970;max-width:900px">Hinweis: Die Werte liegen in der Datenbank deiner Website (wie bei anderen Plugins auch). Neue Schlüssel gelten ab dem nächsten Seitenaufruf. Wenn alles läuft, kannst du die Datei config.php im Plugin-Ordner leeren.</p>';
}

/* 1.702.0 Gesichter von Alma und Luna in allen Chats */
add_action( 'wp_head', function () {
	$a = esc_url( plugins_url( 'img/alma-bild2.jpg', MXC_FILE ) ); $l = esc_url( plugins_url( 'img/luna-gesicht.jpg', MXC_FILE ) );
	echo '<style id="mxc-gesichter">'
		. 'html body .mxtf-av.mxtf-alma,html body .mxtf-av.mxtf-luna,html body .mxtf-av.mxtf-cognitus{font-size:0!important;line-height:0;color:transparent!important;background-color:#1a1233;background-size:cover;background-position:center 30%;background-repeat:no-repeat;border:2px solid #d9b95f;overflow:hidden}'
		. 'html body .mxtf-av.mxtf-alma{background-image:url(' . $a . ')!important;box-shadow:0 0 18px rgba(255,214,120,.6)}'
		. 'html body .mxtf-av.mxtf-luna{background-image:url(' . $l . ')!important;box-shadow:0 0 18px rgba(140,160,255,.6)}'
		. 'html body .mxtf-row.a .mxtf-av.mxtf-alma,html body .mxtf-row.a .mxtf-av.mxtf-luna{width:48px;height:48px;align-self:flex-start}'
		. 'html body .mxtf-kopf .mxtf-av.mxtf-alma,html body .mxtf-kopf .mxtf-av.mxtf-luna{width:56px;height:56px}'
		. 'html body .mxtf-ok .mxtf-av.mxtf-alma{width:30px;height:30px}'
		. 'html body .mxtf-row:has(.mxtf-alma) .mxtf-m.a:not(.typ)::before,html body .mxtf-row:has(.mxtf-luna) .mxtf-m.a:not(.typ)::before{display:block;margin:0 0 4px;font-size:.82rem;font-weight:800;letter-spacing:.04em;color:#9a7414}'
		. 'html body .mxtf-row:has(.mxtf-alma) .mxtf-m.a:not(.typ)::before{content:"Alma"}'
		. 'html body .mxtf-row:has(.mxtf-luna) .mxtf-m.a:not(.typ)::before{content:"Luna"}'
		. 'html body .mxdl-an{display:flex!important;align-items:center;gap:8px;font-size:0!important;min-height:36px;margin:0 0 6px!important}'
		. 'html body .mxdl-an::before{content:"";flex:none;width:36px;height:36px;border-radius:50%;border:2px solid #d9b95f;background:url(' . $a . ') center 30%/cover;box-shadow:0 0 12px rgba(255,214,120,.5)}'
		. 'html body .mxdl-an::after{content:"Alma";font-size:.82rem;font-weight:800;letter-spacing:.04em;color:#9a7414}'
		. '</style>';
}, 20 );
