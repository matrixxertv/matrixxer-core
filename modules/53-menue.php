<?php
/**
 * Matrixxer Core: Sammelmenue "Matrixxer" (Praefix mxm_).
 * Buendelt die verstreuten Menuepunkte (Support, FLUX-Fragen, Frequenzen, Tabs, Werkzeuge, Einstellungen, Shop Tools, Auto Blogger)
 * unter einem Menue "Matrixxer" mit einer Uebersicht. Die Originalseiten bleiben unveraendert, ihre Menuepunkte werden nur ausgeblendet.
 * Schalter: auf der Uebersichtsseite.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function mxm_an() { return (bool) get_option( 'mxm_an', 1 ); }
function mxm_pt_aktiv( $pt ) { return post_type_exists( $pt ); }
function mxm_system() {
	return array(
		array( 'Wissens-KI', 'admin.php?page=mxw', 'Chat, Index, Ton und Tabu: eure KI aus Blog und Videos' ),
		array( 'Zugangsdaten', 'admin.php?page=matrixxer-core&tab=keys', 'Schlüssel und Tokens (Digistore, Reach, Claude, YouTube, OpenAI)' ),
		array( 'Updates', 'admin.php?page=matrixxer-core&tab=updates', 'Neue Version des Plugins einspielen' ),
		array( 'Code Snippets', 'admin.php?page=matrixxer-core&tab=module', 'Alle Bausteine mit Schaltern, eigene Snippets' ),
	);
}
function mxm_gurl( $g ) { return 'admin.php?page=matrixxer-zentrale&gruppe=' . sanitize_title( $g ); }

add_action( 'admin_menu', function () {
	add_submenu_page( 'matrixxer-core', 'Matrixxer Übersicht', 'Übersicht', 'manage_options', 'matrixxer-zentrale', 'mxm_seite' );
}, 11 );

// Registry aller Eintraege (nach allen anderen Menues berechnen)
function mxm_eintraege() {
	global $menu, $submenu; $idx = array(); $E = array();
	foreach ( (array) $submenu as $par => $items ) { if ( 'matrixxer-core' === $par ) { continue; } foreach ( (array) $items as $it ) { $idx[ $it[2] ] = $par; } }
	$url = function ( $slug ) use ( $idx ) {
		$par = $idx[ $slug ] ?? ''; if ( '' === $par ) { return ''; }
		return $par . ( false !== strpos( $par, '?' ) ? '&' : '?' ) . 'page=' . $slug;
	};
	$add = function ( $gruppe, $label, $u, $hide, $beschr = '', $zaehler = '' ) use ( &$E ) { if ( '' !== $u ) { $E[ $gruppe ][] = array( 'label' => $label, 'url' => $u, 'hide' => $hide, 'desc' => $beschr, 'count' => $zaehler ); } };
	$cpt = function ( $pt ) { return mxm_pt_aktiv( $pt ) ? 'edit.php?post_type=' . $pt : ''; };
	$hideTop = function ( $pt ) { return array( 'top', 'menu-posts-' . $pt ); };
	$hideSub = function ( $slug ) { return array( 'sub', 'page=' . $slug ); };
	// Taeglich
	$add( 'Täglich', 'FLUX-Fragen (20 Fragen)', $cpt( 'mx_flux_frage' ), $hideTop( 'mx_flux_frage' ), 'Bestellungen mit 20 Fragen beantworten und senden', 'flux' );
	$add( 'Täglich', 'Support', $cpt( 'mx_support' ), $hideTop( 'mx_support' ), 'Nachrichten lesen und beantworten', 'support' );
	$add( 'Täglich', 'Ideen', $cpt( 'mx_idee' ), $hideTop( 'mx_idee' ), 'Ideen der Mitglieder für das BaseCamp (nur Anzeige)' );
	$add( 'Täglich', 'Fragen der Woche an FLUX', $url( 'mxcb-fragen' ), null, 'Kostenlose Wochenfragen aus dem BaseCamp', 'woche' );
	$add( 'Täglich', 'Frequenzen', $cpt( 'mx_freq' ), $hideTop( 'mx_freq' ), 'Lieblingsfrequenzen und Freigaben', 'freq' );
		$add( 'YouTube Auto Blogger', 'Beiträge prüfen', function_exists( 'mxyb_open_count' ) ? 'admin.php?page=mxyb-admin' : '', array( 'top', 'toplevel_page_mxyb-admin' ), 'Neues Video: deutschen und englischen Entwurf prüfen', 'ytblog' );
	$add( 'YouTube Auto Blogger', 'Keys & Verbindung', 'admin.php?page=ytab-settings', array( 'sub', 'page=ytab-settings' ), 'YouTube- und Claude-API-Keys' );
	// BaseCamp und Kurse
	$kt = mxm_pt_aktiv( 'mx_kurs' ) ? $hideTop( 'mx_kurs' ) : null; $ct = mxm_pt_aktiv( 'mx_woche' ) ? $hideTop( 'mx_woche' ) : null;
	$add( 'BaseCamp', 'Wochen des BaseCamps', mxm_pt_aktiv( 'mx_woche' ) ? 'edit.php?post_type=mx_woche' : '', $ct, 'Wochen, Impulse und Aufgaben' );
	$add( 'BaseCamp', 'Einrichtung & Beiträge', $url( 'mxco-admin' ), null, 'BaseCamp einrichten, Beiträge der Mitglieder' );
	$add( 'BaseCamp', 'Fragen der Woche (Texte)', mxm_pt_aktiv( 'mx_flux_woche' ) ? 'edit.php?post_type=mx_flux_woche' : '', null, 'Wochenfragen an FLUX anlegen' );
	$add( 'BaseCamp', 'Übungsschritte', mxm_pt_aktiv( 'mx_uebung' ) ? 'edit.php?post_type=mx_uebung' : '', null, 'Schritte der Übungsreihen' );
	$add( 'BaseCamp', 'Übungsreihen: Einstellungen', $url( 'mxu-admin' ), null, 'Reihen und Namen' );
	$add( 'BaseCamp', 'Wochenmail testen', $url( 'mxcx-wochenmail' ), null, 'Testmails der Wochenmail an dich selbst' );
	$add( 'BaseCamp', 'Traumprotokoll', $url( 'mxtr-admin' ), null, 'Traumprotokoll: Einstellungen und Frequenzen' );
	$add( 'BaseCamp', 'Astralreise-Test', $url( 'mxe-admin' ), null, 'Test und Auswertung' );
	$add( 'BaseCamp', 'Challenges', $url( 'mxtg-admin' ), null, 'Wochen-Challenges' );
	$add( 'BaseCamp', 'Zähler', $url( 'mxz-admin' ), null, 'Zähler des BaseCamps' );
	$add( 'BaseCamp', 'Statistik', $url( 'mxcs' ), null, 'BaseCamp-Statistik' );
	$add( 'Kurse', 'Kurse', mxm_pt_aktiv( 'mx_kurs' ) ? 'edit.php?post_type=mx_kurs' : '', $kt, 'Alle Kurse' );
	$add( 'Kurse', 'Lektionen', mxm_pt_aktiv( 'mx_lektion' ) ? 'edit.php?post_type=mx_lektion' : '', null, 'Alle Lektionen' );
	$add( 'Kurse', 'Mitgliederbereiche', mxm_pt_aktiv( 'mx_bereich' ) ? 'edit.php?post_type=mx_bereich' : '', null, 'Bonusbereiche' );
	$add( 'Kurse', 'Kurs-Verwaltung', mxm_pt_aktiv( 'mx_kurs' ) ? 'edit.php?post_type=mx_kurs&page=mxk-admin' : '', null, 'Zugänge, Produkte, Adressen' );
	// Werkzeuge
	$add( 'EN-Übersetzer', 'EN-Übersetzer', $url( 'mxtr' ), $hideSub( 'mxtr' ), 'Englische Seiten übersetzen' );
	$add( 'Einstellungen', 'Rezensionen prüfen', $url( 'mxrf' ), $hideSub( 'mxrf' ), 'Bewertungen kontrollieren' );
	$add( 'Matrixxer Tabs', 'Tab-Gruppen', $cpt( 'mxt_group' ), $hideTop( 'mxt_group' ), 'Normale Tabs für Seiten und Produktseiten' );
	$add( 'Matrixxer Tabs', 'Produkt-Tabs', $cpt( 'mxt_product_tab' ), null, 'Tabs, die in jeder Produktseite erscheinen' );
	// Einstellungen
	$add( 'Einstellungen', 'App-Startseite', $url( 'mxa-admin' ), $hideSub( 'mxa-admin' ), 'Kacheln der App' );
	$add( 'Einstellungen', 'Android-App', $url( 'mxan' ), $hideSub( 'mxan' ), 'Anleitung „Als App installieren“' );
	$add( 'Einstellungen', 'Digistore24-Zuordnung', $url( 'mxds-admin' ), $hideSub( 'mxds-admin' ), 'Produkte den Kursen zuordnen' );
	$add( 'Einstellungen', 'Support: Einstellungen', $url( 'mxsp-einst' ), null );
	$add( 'Einstellungen', 'Frequenzen: Einstellungen', $url( 'mxfq-einst' ), null );
	// Weitere eigene Plugins automatisch erkennen (Shop Tools, Auto Blogger)
	$re = '~auto.?blogger|shop.?tools|essenz|masterprotokoll~i';
	foreach ( (array) $menu as $m ) {
		if ( empty( $m[2] ) || 'matrixxer-core' === $m[2] ) { continue; }
		$lab = trim( wp_strip_all_tags( preg_replace( '~<span.*?</span>~is', '', (string) $m[0] ) ) );
		if ( ! preg_match( $re, $lab ) || preg_match( '~youtube~i', $lab ) ) { continue; }
		$u = false !== strpos( $m[2], '.php' ) ? $m[2] : 'admin.php?page=' . $m[2];
		$add( $lab, $lab, $u, ! empty( $m[5] ) ? array( 'top', (string) $m[5] ) : null );
		foreach ( (array) ( $submenu[ $m[2] ] ?? array() ) as $si ) {
			if ( $si[2] === $m[2] ) { continue; }
			$sl = trim( wp_strip_all_tags( preg_replace( '~<span.*?</span>~is', '', (string) $si[0] ) ) );
			$su = false !== strpos( $si[2], '.php' ) ? $si[2] : 'admin.php?page=' . $si[2];
			$add( $lab, $sl, $su, null );
		}
	}
	foreach ( (array) $submenu as $par => $items ) {
		if ( 'matrixxer-core' === $par ) { continue; }
		foreach ( (array) $items as $it ) {
			$lab = trim( wp_strip_all_tags( preg_replace( '~<span.*?</span>~is', '', (string) $it[0] ) ) );
			if ( ! preg_match( $re, $lab ) || preg_match( '~youtube~i', $lab ) ) { continue; }
			$u = false !== strpos( $it[2], '.php' ) ? $it[2] : $par . ( false !== strpos( $par, '?' ) ? '&' : '?' ) . 'page=' . $it[2];
			if ( 'admin.php' === $par ) { $u = 'admin.php?page=' . $it[2]; }
			$add( $lab, $lab, $u, array( 'sub', 'page=' . $it[2] ) );
		}
	}
	$ord = array(); foreach ( array( 'Täglich', 'BaseCamp', 'Kurse', 'YouTube Auto Blogger', 'Matrixxer Tabs', 'EN-Übersetzer', 'Einstellungen' ) as $og ) { if ( isset( $E[ $og ] ) ) { $ord[ $og ] = $E[ $og ]; } }
	foreach ( $E as $g => $v ) { if ( ! isset( $ord[ $g ] ) ) { $ord[ $g ] = $v; } }
	$E = $ord;
	if ( isset( $E['Selten gebraucht'] ) ) { $sg = $E['Selten gebraucht']; unset( $E['Selten gebraucht'] ); $E['Selten gebraucht'] = $sg; }
	return $E;
}

add_action( 'admin_menu', function () {
	global $menu, $submenu, $mxm_E; $mxm_E = mxm_eintraege();
	if ( ! mxm_an() ) { return; }
	$P = 'matrixxer-core'; $cur = isset( $submenu[ $P ] ) ? $submenu[ $P ] : array(); $by = array(); foreach ( $cur as $it ) { $by[ $it[2] ] = $it; }
	$out = array();
	if ( isset( $by['matrixxer-zentrale'] ) ) { $out[] = $by['matrixxer-zentrale']; }
	foreach ( $mxm_E as $g => $items ) { $out[] = array( $g, 'manage_options', mxm_gurl( $g ), $g ); }
	$out[] = array( 'Zugangsdaten', 'manage_options', 'admin.php?page=matrixxer-core&tab=keys', 'Zugangsdaten' );
	$out[] = array( 'Updates', 'manage_options', 'admin.php?page=matrixxer-core&tab=updates', 'Updates' );
	if ( isset( $by['matrixxer-core'] ) ) { $it = $by['matrixxer-core']; $it[0] = 'Code Snippets'; $out[] = $it; }
	$submenu[ $P ] = $out;
	foreach ( (array) $menu as $k => $m ) { if ( isset( $m[2] ) && $P === $m[2] ) { $m[0] = 'Matrixxer'; unset( $menu[ $k ] ); $menu['4.5'] = $m; break; } }
}, 999 );

// Originale Menuepunkte ausblenden und passenden Punkt im Sammelmenue markieren
add_action( 'admin_head', function () {
	global $mxm_E; if ( ! mxm_an() || empty( $mxm_E ) ) { return; }
	$css = '';
	foreach ( $mxm_E as $items ) { foreach ( $items as $e ) {
		if ( empty( $e['hide'] ) ) { continue; }
		if ( 'top' === $e['hide'][0] ) { $css .= '#adminmenu li.menu-top[id="' . esc_attr( $e['hide'][1] ) . '"]{display:none!important}'; }
		else { $css .= '#adminmenu li.menu-top:not(#toplevel_page_matrixxer-core) .wp-submenu li:has(>a[href$="' . esc_attr( $e['hide'][1] ) . '"]){display:none!important}'; }
	} }
	if ( $css ) { echo '<style id="mxm-css">' . $css . '</style>'; }
} );
add_filter( 'parent_file', function ( $pf ) {
	global $mxm_E, $submenu_file, $typenow; if ( ! mxm_an() || empty( $mxm_E ) ) { return $pf; }
	$pg = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
	if ( 'mxw' === $pg || ( 'matrixxer-core' === $pg && isset( $_GET['tab'] ) && 'wissen' === sanitize_key( wp_unslash( $_GET['tab'] ) ) ) ) { $submenu_file = 'admin.php?page=matrixxer-core&tab=wissen'; return 'matrixxer-core'; }
	if ( 'matrixxer-core' === $pg && isset( $_GET['tab'] ) && in_array( sanitize_key( wp_unslash( $_GET['tab'] ) ), array( 'keys', 'updates' ), true ) ) { $submenu_file = 'admin.php?page=matrixxer-core&tab=' . sanitize_key( wp_unslash( $_GET['tab'] ) ); return 'matrixxer-core'; }
	foreach ( $mxm_E as $g => $items ) { foreach ( $items as $e ) {
		if ( $pg && preg_match( '~[?&]page=' . preg_quote( $pg, '~' ) . '$~', $e['url'] ) ) { $submenu_file = mxm_gurl( $g ); return 'matrixxer-core'; }
		if ( ! $pg && $typenow && $e['url'] === 'edit.php?post_type=' . $typenow ) { $submenu_file = mxm_gurl( $g ); return 'matrixxer-core'; }
	} }
	if ( 'matrixxer-zentrale' === ( isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '' ) && ! empty( $_GET['gruppe'] ) ) { $submenu_file = 'admin.php?page=matrixxer-zentrale&gruppe=' . sanitize_title( wp_unslash( $_GET['gruppe'] ) ); }
	return $pf;
}, 99 );

// Zaehler fuer die Uebersicht
function mxm_zaehler( $k ) {
	if ( 'flux' === $k && post_type_exists( 'mx_flux_frage' ) ) {
		$n = 0; foreach ( get_posts( array( 'post_type' => 'mx_flux_frage', 'post_status' => 'any', 'numberposts' => 300, 'fields' => 'ids' ) ) as $id ) { if ( get_post_meta( $id, '_mxff_qs', true ) && ! get_post_meta( $id, '_mxff_sent', true ) ) { $n++; } }
		return $n;
	}
	if ( 'support' === $k && post_type_exists( 'mx_support' ) ) {
		$n = 0; foreach ( get_posts( array( 'post_type' => 'mx_support', 'post_status' => 'any', 'numberposts' => 300, 'fields' => 'ids' ) ) as $id ) { if ( 'beantwortet' !== get_post_meta( $id, 'mxsp_status', true ) ) { $n++; } }
		return $n;
	}
	if ( 'woche' === $k && post_type_exists( 'mx_flux_woche' ) && function_exists( 'mxcb_fq_beantwortet' ) ) {
		$n = 0; foreach ( get_posts( array( 'post_type' => 'mx_flux_woche', 'post_status' => 'publish', 'numberposts' => 300, 'fields' => 'ids' ) ) as $id ) { if ( ! mxcb_fq_beantwortet( $id ) ) { $n++; } }
		return $n + ( function_exists( 'mxfi_offene' ) ? count( mxfi_offene() ) : 0 ); // dazu die Fragen aus dem Infinity Portal
	}
	if ( 'meldung' === $k && function_exists( 'mxmd_offen' ) ) { return mxmd_offen(); } // seit 1.732.0: offene Meldungen aus dem Mentor Portal
	if ( 'ytblog' === $k && function_exists( 'mxyb_open_count' ) ) { return (int) mxyb_open_count(); }
	if ( 'neuwort' === $k && function_exists( 'mxtp_offen' ) ) { return count( mxtp_offen() ); } // seit 1.575.5: neu eingetippte Wörter zur Prüfung
	if ( 'freq' === $k && post_type_exists( 'mx_freq' ) ) { return (int) ( wp_count_posts( 'mx_freq' )->pending ?? 0 ); }
	return null;
}
add_action( 'admin_post_mxm_schalter', function () {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Keine Berechtigung.' ); } check_admin_referer( 'mxm_schalter' );
	update_option( 'mxm_an', empty( $_POST['an'] ) ? 0 : 1 ); wp_safe_redirect( admin_url( 'admin.php?page=matrixxer-zentrale&ok=1' ) ); exit;
} );
function mxm_tabs( $aktiv ) {
	global $mxm_E;
	echo '<h2 class="nav-tab-wrapper" style="margin-bottom:16px"><a class="nav-tab' . ( 'alles' === $aktiv ? ' nav-tab-active' : '' ) . '" href="' . esc_url( admin_url( 'admin.php?page=matrixxer-zentrale' ) ) . '">Alles</a>';
	foreach ( (array) $mxm_E as $g => $items ) { echo '<a class="nav-tab' . ( sanitize_title( $g ) === $aktiv ? ' nav-tab-active' : '' ) . '" href="' . esc_url( admin_url( mxm_gurl( $g ) ) ) . '">' . esc_html( $g ) . '</a>'; }
	foreach ( mxm_system() as $sy ) { echo '<a class="nav-tab' . ( sanitize_title( $sy[0] ) === $aktiv ? ' nav-tab-active' : '' ) . '" href="' . esc_url( admin_url( $sy[1] ) ) . '">' . esc_html( $sy[0] ) . '</a>'; }
	echo '</h2>';
}
// Gruppe mit nur einem Eintrag: direkt zur Seite
add_action( 'admin_init', function () {
	global $mxm_E; if ( ! mxm_an() || empty( $mxm_E ) || empty( $_GET['page'] ) || 'matrixxer-zentrale' !== sanitize_key( wp_unslash( $_GET['page'] ) ) || empty( $_GET['gruppe'] ) ) { return; }
	$gw = sanitize_title( wp_unslash( $_GET['gruppe'] ) );
	foreach ( $mxm_E as $g => $items ) { if ( sanitize_title( $g ) === $gw && ( 1 === count( $items ) || 'YouTube Auto Blogger' === $g ) ) { wp_safe_redirect( admin_url( $items[0]['url'] ) ); exit; } }
} );
function mxm_seite() {
	global $mxm_E; if ( ! current_user_can( 'manage_options' ) ) { return; }
	if ( empty( $mxm_E ) ) { $mxm_E = mxm_eintraege(); }
	$gw = isset( $_GET['gruppe'] ) ? sanitize_title( wp_unslash( $_GET['gruppe'] ) ) : '';
	echo '<div class="wrap"><h1>Matrixxer</h1>' . ( isset( $_GET['ok'] ) ? '<div class="notice notice-success is-dismissible"><p>Gespeichert. Das Menü links ist nach dem nächsten Laden aktualisiert.</p></div>' : '' );
	echo '<style>.mxm-g{display:grid;grid-template-columns:repeat(auto-fill,minmax(230px,1fr));gap:14px;margin:6px 0 26px;max-width:1100px}.mxm-k{display:block;background:#fff;border:1px solid #dcdcde;border-radius:12px;padding:16px 18px;text-decoration:none;color:#1d2327;box-shadow:0 1px 2px rgba(0,0,0,.04)}.mxm-k:hover{border-color:#6a3df0;box-shadow:0 4px 14px rgba(106,61,240,.15)}.mxm-k b{display:block;font-size:15px;margin-bottom:4px}.mxm-k span{color:#646970;font-size:13px}.mxm-z{display:inline-block;margin-left:8px;padding:1px 9px;border-radius:99px;background:#b8302f;color:#fff;font-size:12px;font-weight:700}.mxm-z.n{background:#1a7f37}.mxm-k .mxm-z{color:#fff;font-size:12px}</style>';
	mxm_tabs( '' === $gw ? 'alles' : $gw );
	foreach ( $mxm_E as $g => $items ) {
		if ( '' !== $gw && sanitize_title( $g ) !== $gw ) { continue; }
		echo '<h2>' . esc_html( $g ) . '</h2><div class="mxm-g">';
		foreach ( $items as $e ) {
			$z = $e['count'] ? mxm_zaehler( $e['count'] ) : null;
			echo '<a class="mxm-k" href="' . esc_url( admin_url( $e['url'] ) ) . '"><b>' . esc_html( $e['label'] ) . ( null !== $z ? '<span class="mxm-z' . ( $z ? '' : ' n' ) . '">' . ( $z ? (int) $z . ' offen' : 'alles erledigt' ) . '</span>' : '' ) . '</b>' . ( $e['desc'] ? '<span>' . esc_html( $e['desc'] ) . '</span>' : '' ) . '</a>';
		}
		echo '</div>';
	}
	if ( '' === $gw ) {
		echo '<h2>System</h2><div class="mxm-g">';
		foreach ( mxm_system() as $sy ) { echo '<a class="mxm-k" href="' . esc_url( admin_url( $sy[1] ) ) . '"><b>' . esc_html( $sy[0] ) . '</b><span>' . esc_html( $sy[2] ) . '</span></a>'; }
		echo '</div>';
		echo '<hr><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxm_schalter">'; wp_nonce_field( 'mxm_schalter' );
		echo '<p><label><input type="checkbox" name="an" value="1"' . checked( mxm_an(), true, false ) . '> Gebündeltes Menü „Matrixxer“ verwenden (die einzelnen Menüpunkte links werden dann ausgeblendet)</label></p><p><button class="button button-primary">Speichern</button></p></form>';
	}
	echo '</div>';
}
// Schmale Leiste oben auf jeder Matrixxer-Seite: Gruppe, Geschwister-Seiten und Rueckweg zur Uebersicht
// Spur: merkt sich, wie weit eine Matrixxer-Seite geladen wurde (hilft, wenn eine Seite grau bleibt)
function mxm_spur( $stufe ) {
	if ( ! is_admin() || wp_doing_ajax() || 'GET' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) { return; }
	update_option( 'mxc_spur', array( 'zeit' => current_time( 'mysql' ), 'stufe' => $stufe, 'url' => isset( $_SERVER['REQUEST_URI'] ) ? substr( (string) $_SERVER['REQUEST_URI'], 0, 200 ) : '', 'mb' => round( memory_get_peak_usage() / 1048576 ), 'sek' => round( microtime( true ) - ( isset( $_SERVER['REQUEST_TIME_FLOAT'] ) ? (float) $_SERVER['REQUEST_TIME_FLOAT'] : microtime( true ) ), 1 ) ), false );
}
add_action( 'in_admin_header', function () {
	global $mxm_E; if ( ! mxm_an() || empty( $mxm_E ) ) { return; }
	// Die Leiste wird erst komplett gebaut und dann in einem Stück ausgegeben. Geht dabei etwas schief, bleibt die Seite trotzdem normal.
	$ok = false; ob_start();
	try { $ok = mxm_kopfleiste(); } catch ( \Throwable $e ) { mxm_spur( 'Fehler in der Kopfleiste: ' . $e->getMessage() . ' (' . basename( $e->getFile() ) . ':' . $e->getLine() . ')' ); $ok = null; }
	$o = ob_get_clean();
	if ( null !== $ok ) { echo $o; }
	if ( $ok ) {
		mxm_spur( 'Kopfleiste fertig' ); $GLOBALS['mxm_wrap'] = true;
		register_shutdown_function( function () {
			if ( did_action( 'admin_footer' ) ) { return; }
			$e = error_get_last(); $cb = $GLOBALS['mxm_cb'] ?? '-';
			mxm_spur( 'Seite brach ab. Zuletzt gestartete Funktion: ' . $cb . ' | Hook: ' . ( isset( $GLOBALS['wp_current_filter'] ) ? implode( ' > ', (array) $GLOBALS['wp_current_filter'] ) : '?' ) . ( $e ? ' | PHP: ' . $e['message'] . ' (' . basename( $e['file'] ) . ':' . $e['line'] . ')' : '' ) );
		} );
	}
}, 99 );
// Diagnose: Admin-Hinweise (admin_notices) einzeln benennen, damit man sieht, welche Funktion die Seite stoppt
function mxm_cb_name( $f ) {
	try {
		if ( is_string( $f ) ) { return $f; }
		if ( is_array( $f ) ) { return ( is_object( $f[0] ) ? get_class( $f[0] ) : (string) $f[0] ) . '::' . $f[1]; }
		if ( $f instanceof \Closure ) { $r = new \ReflectionFunction( $f ); return 'Closure in ' . str_replace( WP_PLUGIN_DIR . '/', '', (string) $r->getFileName() ) . ':' . $r->getStartLine(); }
		if ( is_object( $f ) ) { return get_class( $f ); }
	} catch ( \Throwable $e ) {}
	return '?';
}
function mxm_cb_wrap() {
	global $wp_filter; if ( empty( $GLOBALS['mxm_wrap'] ) ) { return; }
	foreach ( array( 'admin_notices', 'all_admin_notices' ) as $tag ) {
		if ( empty( $wp_filter[ $tag ] ) || ! is_object( $wp_filter[ $tag ] ) || ! isset( $wp_filter[ $tag ]->callbacks ) ) { continue; }
		foreach ( $wp_filter[ $tag ]->callbacks as $prio => $liste ) {
			if ( $prio <= -99999 ) { continue; }
			foreach ( $liste as $id => $c ) {
				$f = $c['function']; $n = mxm_cb_name( $f );
				$wp_filter[ $tag ]->callbacks[ $prio ][ $id ]['function'] = function () use ( $f, $n ) { $GLOBALS['mxm_cb'] = $n; $r = call_user_func_array( $f, func_get_args() ); $GLOBALS['mxm_cb'] = $n . ' (fertig)'; return $r; };
			}
		}
	}
}
add_action( 'admin_notices', 'mxm_cb_wrap', -99999 );
add_action( 'all_admin_notices', 'mxm_cb_wrap', -99999 );
function mxm_kopfleiste() {
	global $mxm_E, $typenow;
	$pg = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; if ( 'matrixxer-zentrale' === $pg ) { return false; }
	if ( 'mxw' === $pg ) {
		$tb = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'module';
		$akt = 'mxw' === $pg || 'wissen' === $tb ? 'wissens-ki' : ( 'keys' === $tb ? 'zugangsdaten' : ( 'updates' === $tb ? 'updates' : 'code-snippets' ) );
		echo '<div style="margin:12px 20px 0 2px">'; mxm_tabs( $akt ); echo '</div>'; return true;
	}
	foreach ( $mxm_E as $g => $items ) { foreach ( $items as $e ) {
		$hit = ( $pg && preg_match( '~[?&]page=' . preg_quote( $pg, '~' ) . '$~', $e['url'] ) ) || ( ! $pg && $typenow && $e['url'] === 'edit.php?post_type=' . $typenow );
		if ( ! $hit ) { continue; }
		echo '<div style="margin:12px 20px 0 2px">'; mxm_tabs( sanitize_title( $g ) ); echo '</div>';
		echo '<div style="margin:12px 20px 0 2px;padding:8px 12px;background:#fff;border:1px solid #dcdcde;border-radius:8px;font-size:13px"><a href="' . esc_url( admin_url( 'admin.php?page=matrixxer-zentrale' ) ) . '"><b>Matrixxer</b></a> › <a href="' . esc_url( admin_url( mxm_gurl( $g ) ) ) . '">' . esc_html( $g ) . '</a> &nbsp;|&nbsp; ';
		$t = array(); foreach ( $items as $x ) { $t[] = $x['url'] === $e['url'] ? '<b>' . esc_html( $x['label'] ) . '</b>' : '<a href="' . esc_url( admin_url( $x['url'] ) ) . '">' . esc_html( $x['label'] ) . '</a>'; }
		echo implode( ' · ', $t ) . '</div>'; return true;
	} }
	return false;
}
// Ende der Seite erreicht: Spur abschließen
add_action( 'admin_footer', function () { global $mxm_E; if ( mxm_an() && ! empty( $mxm_E ) && get_option( 'mxc_spur' ) && ( get_option( 'mxc_spur' )['stufe'] ?? '' ) === 'Kopfleiste fertig' && ( get_option( 'mxc_spur' )['url'] ?? '' ) === substr( (string) ( $_SERVER['REQUEST_URI'] ?? '' ), 0, 200 ) ) { mxm_spur( 'Seite komplett' ); } }, 99999 );

// Diagnose: Bricht eine Matrixxer-Seite mit einem harten PHP-Fehler ab, merken wir uns den Grund und zeigen ihn auf der Übersicht
add_action( 'admin_init', function () {
	$pg = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
	if ( ! current_user_can( 'manage_options' ) || wp_doing_ajax() || 'matrixxer-zentrale' === $pg ) { return; }
	register_shutdown_function( function () {
		if ( ! did_action( 'admin_footer' ) && 'GET' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
			$loc = false; foreach ( headers_list() as $hd ) { if ( 0 === stripos( $hd, 'Location:' ) ) { $loc = true; } }
			$cf = isset( $GLOBALS['wp_current_filter'] ) ? implode( ' > ', (array) $GLOBALS['wp_current_filter'] ) : '?';
			$le = error_get_last();
			if ( ! $loc && did_action( 'in_admin_header' ) ) { update_option( 'mxc_letzter_abbruch', array( 'zeit' => current_time( 'mysql' ), 'text' => 'Seite endete vor dem Seitenende. Zuletzt aktiv: ' . $cf . ( $le ? ' | letzter PHP-Hinweis: ' . $le['message'] : '' ) . ' | Speicher ' . round( memory_get_peak_usage() / 1048576 ) . ' MB von ' . ini_get( 'memory_limit' ), 'datei' => $le ? basename( $le['file'] ) . ':' . $le['line'] : '-', 'url' => isset( $_SERVER['REQUEST_URI'] ) ? $_SERVER['REQUEST_URI'] : '' ), false ); return; }
		}
		$e = error_get_last();
		if ( $e && in_array( $e['type'], array( E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_RECOVERABLE_ERROR ), true ) ) {
			update_option( 'mxc_letzter_abbruch', array( 'zeit' => current_time( 'mysql' ), 'text' => $e['message'], 'datei' => basename( $e['file'] ) . ':' . $e['line'], 'url' => isset( $_SERVER['REQUEST_URI'] ) ? $_SERVER['REQUEST_URI'] : '' ), false );
		}
	} );
} );
add_action( 'admin_notices', function () {
	$pg = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
	if ( 'matrixxer-zentrale' !== $pg ) { return; }
	$sp = get_option( 'mxc_spur' );
	if ( is_array( $sp ) && 'Seite komplett' !== ( $sp['stufe'] ?? '' ) ) { echo '<div class="notice notice-warning"><p><strong>Zuletzt nicht ganz geladene Matrixxer-Seite:</strong> ' . esc_html( ( $sp['zeit'] ?? '' ) . ' – ' . ( $sp['stufe'] ?? '' ) . ' – ' . ( $sp['url'] ?? '' ) . ' – nach ' . ( $sp['sek'] ?? '?' ) . ' Sek., Speicher ' . ( $sp['mb'] ?? '?' ) . ' MB. Das kann auch passieren, wenn du eine Seite während des Ladens verlässt.' ) . '</p></div>'; }
	$a = get_option( 'mxc_letzter_abbruch' );
	if ( $a ) { echo '<div class="notice notice-error"><p><strong>Letzter Abbruch einer Matrixxer-Seite:</strong> ' . esc_html( $a['zeit'] . ' – ' . $a['text'] . ' (' . $a['datei'] . ') ' . $a['url'] ) . '</p></div>'; }
} );
