<?php
/**
 * Matrixxer Core – Update-System.
 * Holt neue Versionen aus den GitHub-Releases (privates Repository, Zugriff per Token)
 * und zeigt sie unter Plugins / Dashboard > Aktualisierungen wie ein normales Plugin-Update an.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

if ( ! defined( 'MXC_UPDATE_REPO' ) ) { define( 'MXC_UPDATE_REPO', 'matrixxertv/matrixxer-core' ); }
define( 'MXC_BASENAME', plugin_basename( MXC_FILE ) );
define( 'MXC_UPDATE_ASSET', 'matrixxer-core.zip' );

function mxc_upd_token() {
	return defined( 'MXC_GITHUB_TOKEN' ) ? trim( (string) MXC_GITHUB_TOKEN ) : '';
}

function mxc_upd_request( $url, $accept = 'application/vnd.github+json', $args = array() ) {
	$headers = array( 'Accept' => $accept, 'User-Agent' => 'Matrixxer-Core/' . MXC_VERSION, 'X-GitHub-Api-Version' => '2022-11-28' );
	$token = mxc_upd_token();
	if ( '' !== $token ) { $headers['Authorization'] = 'Bearer ' . $token; }
	return wp_remote_get( $url, array_merge( array( 'timeout' => 15, 'headers' => $headers ), $args ) );
}

// Neueste Version laut GitHub (6 Std. zwischengespeichert, Fehler 1 Std.).
function mxc_upd_latest( $force = false ) {
	$cache = get_site_transient( 'mxc_upd_latest' );
	if ( ! $force && is_array( $cache ) ) { return $cache; }

	$st  = array( 'checked' => time(), 'error' => '' );
	$res = mxc_upd_request( 'https://api.github.com/repos/' . MXC_UPDATE_REPO . '/releases/latest' );
	if ( is_wp_error( $res ) ) {
		$st['error'] = 'Keine Verbindung zu GitHub: ' . $res->get_error_message();
	} else {
		$code = (int) wp_remote_retrieve_response_code( $res );
		$body = json_decode( wp_remote_retrieve_body( $res ), true );
		if ( 200 === $code && is_array( $body ) && ! empty( $body['tag_name'] ) ) {
			$pkg = '';
			foreach ( (array) ( isset( $body['assets'] ) ? $body['assets'] : array() ) as $a ) {
				if ( isset( $a['name'], $a['url'] ) && MXC_UPDATE_ASSET === $a['name'] ) { $pkg = $a['url']; break; }
			}
			if ( '' === $pkg && ! empty( $body['zipball_url'] ) ) { $pkg = $body['zipball_url']; }
			$st['version']   = ltrim( (string) $body['tag_name'], 'vV' );
			$st['package']   = $pkg;
			$st['notes']     = isset( $body['body'] ) ? (string) $body['body'] : '';
			$st['url']       = isset( $body['html_url'] ) ? (string) $body['html_url'] : '';
			$st['published'] = isset( $body['published_at'] ) ? (string) $body['published_at'] : '';
			if ( '' === $pkg ) { $st['error'] = 'Das Release ' . $body['tag_name'] . ' enthält keine Datei ' . MXC_UPDATE_ASSET . '.'; }
		} elseif ( 401 === $code ) {
			$st['error'] = 'GitHub lehnt den Token ab (falsch oder abgelaufen). Unter Zugangsdaten neu eintragen.';
		} elseif ( 403 === $code || 429 === $code ) {
			$st['error'] = 'GitHub hat die Anfrage begrenzt oder verweigert (HTTP ' . $code . '). Später erneut versuchen.';
		} elseif ( 404 === $code ) {
			$st['error'] = '' === mxc_upd_token()
				? 'Kein Release gefunden. Das Repository ist privat: Es fehlt der GitHub-Token (Tab Zugangsdaten).'
				: 'Kein Release gefunden, oder der Token hat keinen Lesezugriff auf das Repository ' . MXC_UPDATE_REPO . '.';
		} else {
			$st['error'] = 'Unerwartete Antwort von GitHub (HTTP ' . $code . ').';
		}
	}
	set_site_transient( 'mxc_upd_latest', $st, $st['error'] ? HOUR_IN_SECONDS : 6 * HOUR_IN_SECONDS );
	return $st;
}

function mxc_upd_is_ours( $extra ) {
	return is_array( $extra ) && ! empty( $extra['plugin'] ) && MXC_BASENAME === $extra['plugin'];
}

// 1) Update in die WordPress-Update-Liste eintragen.
add_filter( 'pre_set_site_transient_update_plugins', function ( $t ) {
	if ( ! is_object( $t ) ) { return $t; }
	if ( ! isset( $t->response ) || ! is_array( $t->response ) ) { $t->response = array(); }
	if ( ! isset( $t->no_update ) || ! is_array( $t->no_update ) ) { $t->no_update = array(); }
	$info = mxc_upd_latest( is_admin() && ! empty( $_GET['force-check'] ) );
	$item = (object) array(
		'id' => 'github.com/' . MXC_UPDATE_REPO, 'slug' => 'matrixxer-core', 'plugin' => MXC_BASENAME,
		'new_version' => MXC_VERSION, 'url' => 'https://github.com/' . MXC_UPDATE_REPO, 'package' => '',
		'icons' => array(), 'banners' => array(), 'banners_rtl' => array(),
	);
	if ( ! empty( $info['version'] ) && ! empty( $info['package'] ) && version_compare( $info['version'], MXC_VERSION, '>' ) ) {
		$item->new_version = $info['version'];
		$item->package     = $info['package'];
		$t->response[ MXC_BASENAME ] = $item;
		unset( $t->no_update[ MXC_BASENAME ] );
	} else {
		$t->no_update[ MXC_BASENAME ] = $item;
		unset( $t->response[ MXC_BASENAME ] );
	}
	return $t;
} );

// 2) "Details ansehen"-Fenster.
add_filter( 'plugins_api', function ( $res, $action, $args ) {
	if ( 'plugin_information' !== $action || empty( $args->slug ) || 'matrixxer-core' !== $args->slug ) { return $res; }
	$i = mxc_upd_latest();
	return (object) array(
		'name' => 'Matrixxer Core', 'slug' => 'matrixxer-core', 'author' => 'Matrixxer',
		'version' => ! empty( $i['version'] ) ? $i['version'] : MXC_VERSION,
		'homepage' => 'https://matrixxer.com', 'download_link' => ! empty( $i['package'] ) ? $i['package'] : '',
		'last_updated' => ! empty( $i['published'] ) ? $i['published'] : '',
		'sections' => array(
			'description' => 'Alle eigenen Matrixxer-Funktionen an einem Ort.',
			'changelog'   => ! empty( $i['notes'] ) ? nl2br( esc_html( $i['notes'] ) ) : 'Keine Angaben.',
		),
	);
}, 10, 3 );

// 3) Download vom privaten Repository (Token nur an GitHub, nicht an den Weiterleitungs-Server).
add_filter( 'upgrader_pre_download', function ( $reply, $package ) {
	$prefix = 'https://api.github.com/repos/' . MXC_UPDATE_REPO . '/';
	if ( 0 !== strpos( (string) $package, $prefix ) ) { return $reply; }
	$res = mxc_upd_request( $package, 'application/octet-stream', array( 'redirection' => 0, 'timeout' => 60 ) );
	if ( is_wp_error( $res ) ) { return $res; }
	$code = (int) wp_remote_retrieve_response_code( $res );
	require_once ABSPATH . 'wp-admin/includes/file.php';
	if ( 200 === $code ) {
		$tmp = wp_tempnam( 'matrixxer-core.zip' );
		if ( ! $tmp || false === file_put_contents( $tmp, wp_remote_retrieve_body( $res ) ) ) {
			return new WP_Error( 'mxc_download', 'Die Update-Datei konnte nicht zwischengespeichert werden.' );
		}
		return $tmp;
	}
	if ( in_array( $code, array( 301, 302, 303, 307, 308 ), true ) ) {
		$loc  = wp_remote_retrieve_header( $res, 'location' );
		$loc  = is_array( $loc ) ? reset( $loc ) : $loc;
		$host = $loc ? (string) wp_parse_url( $loc, PHP_URL_HOST ) : '';
		if ( ! $loc || ! preg_match( '/(^|\.)(github\.com|githubusercontent\.com)$/i', $host ) ) {
			return new WP_Error( 'mxc_download', 'GitHub hat auf eine unerwartete Adresse weitergeleitet. Update abgebrochen.' );
		}
		return download_url( $loc, 300 );
	}
	return new WP_Error( 'mxc_download', 'Download von GitHub fehlgeschlagen (HTTP ' . $code . ').' );
}, 10, 2 );

// 4) Ordnername korrigieren und Paket prüfen (Zipball von GitHub hat einen anderen Ordnernamen).
add_filter( 'upgrader_source_selection', function ( $source, $remote, $upgrader, $extra = array() ) {
	if ( ! mxc_upd_is_ours( $extra ) ) { return $source; }
	global $wp_filesystem;
	$src = untrailingslashit( $source );
	$new = trailingslashit( dirname( $src ) ) . 'matrixxer-core';
	if ( $src !== $new ) {
		if ( ! $wp_filesystem->move( $src, $new, true ) ) {
			return new WP_Error( 'mxc_rename', 'Der Update-Ordner konnte nicht umbenannt werden.' );
		}
	}
	if ( ! $wp_filesystem->exists( trailingslashit( $new ) . 'matrixxer-core.php' ) ) {
		return new WP_Error( 'mxc_package', 'Das Paket enthält keine matrixxer-core.php. Update abgebrochen, die alte Version bleibt.' );
	}
	return trailingslashit( $new );
}, 10, 4 );

// 5) config.php (Schlüssel) über das Update hinweg erhalten.
add_filter( 'upgrader_pre_install', function ( $ok, $extra ) {
	if ( mxc_upd_is_ours( $extra ) && is_readable( MXC_DIR . 'config.php' ) ) {
		$tmp = wp_tempnam( 'mxc-config' );
		if ( $tmp && copy( MXC_DIR . 'config.php', $tmp ) ) { @chmod( $tmp, 0600 ); $GLOBALS['mxc_cfg_backup'] = $tmp; }
	}
	return $ok;
}, 10, 2 );
add_filter( 'upgrader_post_install', function ( $ok, $extra, $result ) {
	if ( mxc_upd_is_ours( $extra ) && ! empty( $GLOBALS['mxc_cfg_backup'] ) ) {
		$bak = $GLOBALS['mxc_cfg_backup'];
		if ( ! is_wp_error( $ok ) && is_array( $result ) && ! empty( $result['destination'] ) ) {
			$dst = trailingslashit( $result['destination'] ) . 'config.php';
			if ( ! file_exists( $dst ) && is_readable( $bak ) ) { @copy( $bak, $dst ); }
		}
		@unlink( $bak );
		unset( $GLOBALS['mxc_cfg_backup'] );
	}
	return $ok;
}, 10, 3 );

// Nach erfolgreichem Update Zwischenspeicher leeren.
add_action( 'upgrader_process_complete', function ( $upgrader, $extra ) {
	if ( isset( $extra['type'], $extra['plugins'] ) && 'plugin' === $extra['type'] && in_array( MXC_BASENAME, (array) $extra['plugins'], true ) ) {
		delete_site_transient( 'mxc_upd_latest' );
	}
}, 10, 2 );

// Update per Knopfdruck (auch von der Handy-App aus nutzbar). Gibt array( ok, Text ) zurueck.
function mxc_upd_install() {
	$i = mxc_upd_latest( true );
	if ( empty( $i['version'] ) || empty( $i['package'] ) ) {
		return array( false, ! empty( $i['error'] ) ? (string) $i['error'] : 'Die neueste Version konnte nicht von GitHub geladen werden.' );
	}
	if ( ! version_compare( $i['version'], MXC_VERSION, '>' ) ) { return array( true, 'Schon aktuell (Version ' . MXC_VERSION . ').' ); }
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/misc.php';
	require_once ABSPATH . 'wp-admin/includes/plugin.php';
	require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
	if ( ! function_exists( 'wp_update_plugins' ) ) { require_once ABSPATH . 'wp-includes/update.php'; }
	delete_site_transient( 'update_plugins' );
	wp_update_plugins();
	$was = is_plugin_active( MXC_BASENAME );
	// Sicherheitsnetz: bricht die Anfrage mitten im Update ab (Zeitlimit, Fehler), wird das Plugin trotzdem wieder eingeschaltet.
	if ( $was ) {
		register_shutdown_function( function () {
			$act = (array) get_option( 'active_plugins', array() );
			if ( ! in_array( MXC_BASENAME, $act, true ) ) { $act[] = MXC_BASENAME; sort( $act ); update_option( 'active_plugins', $act ); }
		} );
	}
	$up  = new Plugin_Upgrader( new Automatic_Upgrader_Skin() );
	$r   = $up->upgrade( MXC_BASENAME );
	// Wieder eintragen, falls WordPress das Plugin fuer das Update abgeschaltet hat (ohne die Datei neu zu laden).
	if ( $was ) {
		$act = (array) get_option( 'active_plugins', array() );
		if ( ! in_array( MXC_BASENAME, $act, true ) ) { $act[] = MXC_BASENAME; sort( $act ); update_option( 'active_plugins', $act ); }
	}
	if ( is_wp_error( $r ) ) { return array( false, 'Update fehlgeschlagen: ' . $r->get_error_message() ); }
	if ( ! $r ) {
		$e = $up->skin->get_errors();
		return array( false, 'Update fehlgeschlagen' . ( is_wp_error( $e ) && $e->has_errors() ? ': ' . $e->get_error_message() : '. Vermutlich darf WordPress die Dateien nicht selbst schreiben. Bitte im WordPress-Menü unter Plugins aktualisieren.' ) );
	}
	delete_site_transient( 'mxc_upd_latest' );
	return array( true, 'Aktualisiert auf Version ' . $i['version'] . '.' );
}

// Link in der Plugin-Liste.
add_filter( 'plugin_action_links_' . MXC_BASENAME, function ( $links ) {
	array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=matrixxer-core&tab=updates' ) ) . '">Updates</a>' );
	return $links;
} );

// "Jetzt prüfen"
add_action( 'admin_post_mxc_check_update', function () {
	mxc_guard( 'mxc_check_update' );
	mxc_upd_latest( true );
	delete_site_transient( 'update_plugins' );
	if ( ! function_exists( 'wp_update_plugins' ) ) { require_once ABSPATH . 'wp-includes/update.php'; }
	wp_update_plugins();
	mxc_back( 'updates', 'checked' );
} );

// ---------------------------------------------------------------------------
// Tab "Updates"
// ---------------------------------------------------------------------------
function mxc_tab_updates() {
	$i   = mxc_upd_latest();
	$has = ! empty( $i['version'] ) && ! empty( $i['package'] ) && version_compare( $i['version'], MXC_VERSION, '>' );
	$tok = '' !== mxc_upd_token();
	echo '<table class="widefat striped" style="max-width:760px"><tbody>';
	echo '<tr><td style="width:240px"><strong>Installierte Version</strong></td><td>' . esc_html( MXC_VERSION ) . '</td></tr>';
	echo '<tr><td><strong>Neueste Version auf GitHub</strong></td><td>' . ( ! empty( $i['version'] ) ? esc_html( $i['version'] ) : '–' ) . '</td></tr>';
	echo '<tr><td><strong>Status</strong></td><td>';
	if ( $i['error'] ) { echo '<span style="color:#b32d2e"><strong>Problem:</strong> ' . esc_html( $i['error'] ) . '</span>'; }
	elseif ( $has ) { echo '<span style="color:#1a7f37"><strong>Update verfügbar.</strong></span> <a class="button button-primary" href="' . esc_url( admin_url( 'plugins.php?plugin_status=upgrade' ) ) . '">Zu den Plugin-Updates</a>'; }
	else { echo '<span style="color:#1a7f37">Aktuell.</span>'; }
	echo '</td></tr>';
	echo '<tr><td><strong>Zuletzt geprüft</strong></td><td>' . esc_html( wp_date( 'd.m.Y H:i', $i['checked'] ) ) . '</td></tr>';
	echo '<tr><td><strong>Quelle</strong></td><td><code>github.com/' . esc_html( MXC_UPDATE_REPO ) . '</code></td></tr>';
	echo '<tr><td><strong>GitHub-Token</strong></td><td>' . ( $tok ? '<span style="color:#1a7f37">gesetzt</span>' : '<span style="color:#b32d2e">fehlt</span>' ) . ' – <a href="' . mxc_tab_url( 'keys' ) . '">unter Zugangsdaten eintragen</a></td></tr>';
	echo '</tbody></table>';
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="margin:14px 0">';
	wp_nonce_field( 'mxc_check_update' );
	echo '<input type="hidden" name="action" value="mxc_check_update"><button class="button">Jetzt nach Updates suchen</button></form>';
	if ( $has && ! empty( $i['notes'] ) ) {
		echo '<h2>Neu in ' . esc_html( $i['version'] ) . '</h2><div style="max-width:760px;background:#fff;border:1px solid #c3c4c7;padding:4px 16px">' . wpautop( esc_html( $i['notes'] ) ) . '</div>';
	}
	echo '<h2 style="margin-top:26px">So kommt eine neue Version auf die Website</h2><ol style="max-width:760px">';
	echo '<li>Code ändern, in <code>matrixxer-core.php</code> die Versionsnummer erhöhen (Kopfzeile <code>Version:</code> und <code>MXC_VERSION</code>, beide gleich).</li>';
	echo '<li>Den Stand auf GitHub hochladen. Dort unter <em>Actions → Release → Run workflow</em> die Nummer mit v davor eintragen, z. B. <code>v1.52.0</code>. Das baut das Release.</li>';
	echo '<li>Hier "Jetzt nach Updates suchen" klicken (sonst nach spätestens 12 Std. automatisch), dann unter Plugins auf "Jetzt aktualisieren".</li></ol>';
	echo '<p style="color:#646970;max-width:760px">Deine Schlüssel (config.php), die Schalter der Module und deine eigenen Module bleiben bei jedem Update erhalten. Bei einem Fehler im neuen Code hilft <code>define( \'MXC_SAFE_MODE\', true );</code> in der wp-config.php.</p>';
}
