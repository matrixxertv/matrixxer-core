<?php
/**
 * AI Mind trainieren (Präfix mxar_): Trainingsrunde ohne Testnutzer.
 *
 * Ablauf: Das Plugin lässt typische Besucherfragen erzeugen (1 KI-Aufruf), der AI Mind beantwortet sie wie im Chat
 * (1 KI-Aufruf pro Frage), Nicki bewertet am Handy: 👍 gut / ✏️ korrigieren / verwerfen. Gute und korrigierte Antworten
 * landen in der Fragenliste des AI Mind (Status 1 oder 2) und werden zu Beispielen für künftige Antworten
 * (die 8 neuesten im festen Prompt, weitere passend zur Frage über mxw_aehnliche_beispiele).
 * Admin-Seite: Community-Menü, "AI Mind trainieren" (läuft auch am Handy). Braucht das Modul Wissens-Assistent.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function mxar_items() { $l = get_option( 'mxar_items', array() ); return is_array( $l ) ? $l : array(); }
function mxar_speichern( $l ) { update_option( 'mxar_items', array_slice( array_values( $l ), 0, 60 ), false ); }

// Typische Besucherfragen erzeugen lassen (ein KI-Aufruf). Gibt eine Liste von Fragen zurück oder eine Fehlermeldung als String.
function mxar_fragen_erzeugen( $n ) {
	if ( ! function_exists( 'mxw_claude' ) ) { return 'Die KI-Verbindung ist nicht aktiv (Modul Wissens-Assistent).'; }
	$n = max( 1, min( 20, (int) $n ) );
	$titel = array();
	foreach ( get_posts( array( 'post_type' => 'post', 'post_status' => 'publish', 'numberposts' => 60, 'orderby' => 'comment_count', 'order' => 'DESC', 'suppress_filters' => true ) ) as $p ) {
		if ( get_post_meta( $p->ID, '_mxtr_source', true ) ) { continue; }
		$titel[] = get_the_title( $p );
	}
	$schon = array();
	foreach ( mxar_items() as $i ) { $schon[] = $i['q']; }
	global $wpdb;
	if ( ! empty( $wpdb ) && function_exists( 'mxw_log_t' ) ) { foreach ( (array) $wpdb->get_col( 'SELECT frage FROM ' . mxw_log_t() . ' ORDER BY id DESC LIMIT 60' ) as $f ) { $schon[] = $f; } }
	$sys = "Du hilfst, einen KI-Assistenten der Matrixxer Academy (Klarträume, Astralreisen, außerkörperliche Erfahrungen, Matrix und Schichten, NPCs, FLUX, Wandel und innere Arbeit, Essenzen, Kurse) zu testen. Erzeuge realistische Fragen, wie echte Besucher sie eintippen würden.";
	$msg = "Erzeuge genau " . $n . " verschiedene Fragen. Mische: Einsteiger („Was ist …“), praktische Übungsfragen, skeptische Fragen („Ist das nicht nur Esoterik?“), persönliche Situationen („Ich habe Angst, dass …“), Fragen zu Kursen und Essenzen, Bitten um Artikel oder Videos. Deutsch, so kurz und ungeschliffen, wie Menschen tippen (ein bis zwei Sätze).\n\n"
		. "Themen und Artikel der Seite (Anhaltspunkte):\n- " . implode( "\n- ", array_slice( $titel, 0, 50 ) ) . "\n\n"
		. ( $schon ? "Diese Fragen gab es schon, nicht wiederholen:\n- " . implode( "\n- ", array_slice( $schon, 0, 60 ) ) . "\n\n" : '' )
		. "Antworte NUR mit JSON in dieser Form: {\"fragen\":[\"…\",\"…\"]}";
	list( $ok, $txt ) = mxw_claude( $sys, array( array( 'role' => 'user', 'content' => $msg ) ), 1500, 'wissen' );
	if ( ! $ok ) { return (string) $txt; }
	if ( ! preg_match( '/\{.*\}/s', (string) $txt, $m ) ) { return 'Die KI hat keine Fragen geliefert.'; }
	$d = json_decode( $m[0], true ); $out = array();
	foreach ( (array) ( $d['fragen'] ?? array() ) as $f ) { $f = mb_substr( trim( wp_strip_all_tags( (string) $f ) ), 0, 400 ); if ( '' !== $f ) { $out[] = $f; } }
	return $out ? array_slice( $out, 0, $n ) : 'Die KI hat keine Fragen geliefert.';
}

add_action( 'admin_post_mxar_neu', function () {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Kein Zugriff.' ); }
	check_admin_referer( 'mxar' );
	$n = (int) ( $_POST['n'] ?? 10 ); $n = in_array( $n, array( 5, 10, 20 ), true ) ? $n : 10;
	$f = mxar_fragen_erzeugen( $n );
	if ( is_string( $f ) ) { update_option( 'mxar_fehler', mb_substr( $f, 0, 300 ), false ); wp_safe_redirect( admin_url( 'edit.php?post_type=mx_woche&page=mxar-admin' ) ); exit; }
	$l = mxar_items();
	foreach ( array_reverse( $f ) as $q ) { array_unshift( $l, array( 'id' => substr( md5( uniqid( '', true ) ), 0, 8 ), 'q' => $q, 'a' => '', 't' => time() ) ); }
	mxar_speichern( $l ); delete_option( 'mxar_fehler' );
	wp_safe_redirect( admin_url( 'edit.php?post_type=mx_woche&page=mxar-admin&los=1' ) ); exit;
} );

// Eine offene Frage vom AI Mind beantworten lassen (ein KI-Aufruf), wird nacheinander vom Browser angestoßen
add_action( 'wp_ajax_mxar_antwort', function () {
	check_ajax_referer( 'mxar' );
	if ( ! current_user_can( 'manage_options' ) ) { wp_send_json_error( 'Kein Zugriff.' ); }
	if ( ! function_exists( 'mxw_beantworten' ) ) { wp_send_json_error( 'Wissens-Assistent ist nicht aktiv.' ); }
	$l = mxar_items(); $k = null;
	foreach ( $l as $i => $e ) { if ( '' === $e['a'] ) { $k = $i; break; } }
	if ( null === $k ) { wp_send_json_success( array( 'rest' => 0 ) ); }
	list( $ok, $txt ) = mxw_beantworten( $l[ $k ]['q'], array(), '', get_current_user_id(), false );
	if ( ! $ok ) { wp_send_json_error( $txt ); }
	$l[ $k ]['a'] = mb_substr( (string) $txt, 0, 6000 ); mxar_speichern( $l );
	$rest = 0; foreach ( $l as $e ) { if ( '' === $e['a'] ) { $rest++; } }
	wp_send_json_success( array( 'rest' => $rest ) );
} );

// Bewerten: gut (👍), korrigiert (✏️) oder verwerfen. Gut und korrigiert werden zu Beispielen in der Fragenliste des AI Mind.
add_action( 'admin_post_mxar_aktion', function () {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Kein Zugriff.' ); }
	check_admin_referer( 'mxar' );
	$id = sanitize_key( $_POST['id'] ?? '' ); $was = sanitize_key( $_POST['was'] ?? '' ); $k = trim( sanitize_textarea_field( wp_unslash( $_POST['korrektur'] ?? '' ) ) );
	$l = mxar_items(); $neu = array();
	foreach ( $l as $e ) {
		if ( $e['id'] !== $id ) { $neu[] = $e; continue; }
		if ( ( 'gut' === $was || ( 'korr' === $was && '' !== $k ) ) && function_exists( 'mxw_log_t' ) ) {
			global $wpdb;
			$wpdb->insert( mxw_log_t(), array( 'zeit' => current_time( 'mysql' ), 'frage' => mb_substr( $e['q'], 0, 800 ), 'antwort' => mb_substr( $e['a'], 0, 6000 ), 'status' => 'gut' === $was ? 1 : 2, 'korrektur' => 'gut' === $was ? null : mb_substr( $k, 0, 3000 ) ) );
		} elseif ( 'korr' === $was && '' === $k ) { $neu[] = $e; } // leere Korrektur: nichts tun
	}
	mxar_speichern( $neu );
	wp_safe_redirect( admin_url( 'edit.php?post_type=mx_woche&page=mxar-admin' ) ); exit;
} );

add_action( 'admin_menu', function () {
	add_submenu_page( 'edit.php?post_type=mx_woche', 'Matrixxer AI Mind trainieren', 'Matrixxer AI Mind trainieren', 'manage_options', 'mxar-admin', 'mxar_admin_page' );
} );

function mxar_karte( $farbe, $titel, $inhalt ) {
	return '<div style="background:#fff;border:2px solid ' . $farbe . ';border-radius:12px;margin:0 0 16px;overflow:hidden;max-width:900px"><div style="background:' . $farbe . ';color:#fff;padding:10px 14px;font-weight:700">' . $titel . '</div><div style="padding:14px">' . $inhalt . '</div></div>';
}

function mxar_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) { return; }
	$act = esc_url( admin_url( 'admin-post.php' ) ); $nf = wp_nonce_field( 'mxar', '_wpnonce', true, false );
	$l = mxar_items(); $offen = 0; foreach ( $l as $e ) { if ( '' === $e['a'] ) { $offen++; } }
	global $wpdb; $bsp = ( ! empty( $wpdb ) && function_exists( 'mxw_log_t' ) ) ? (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . mxw_log_t() . ' WHERE status IN (1,2)' ) : 0;
	echo '<div class="wrap"><h1>Matrixxer AI Mind trainieren</h1><p style="max-width:900px">Der Matrixxer AI Mind beantwortet erfundene, aber typische Besucherfragen. Du bewertest die Antworten, und jede gute oder korrigierte Antwort wird zum Beispiel für künftige Antworten. Testnutzer braucht es dafür nicht.</p>';
	$fe = get_option( 'mxar_fehler', '' ); if ( '' !== $fe ) { echo '<div class="notice notice-error"><p>' . esc_html( $fe ) . '</p></div>'; }

	// Start
	$s = '<p style="margin-top:0">Bisher gelernte Beispiele: <b>' . $bsp . '</b></p>'
		. '<form method="post" action="' . $act . '"><input type="hidden" name="action" value="mxar_neu">' . $nf
		. '<p><select name="n" style="font-size:16px;padding:8px;width:100%;max-width:420px"><option value="5">5 Fragen (6 KI-Aufrufe)</option><option value="10" selected>10 Fragen (11 KI-Aufrufe)</option><option value="20">20 Fragen (21 KI-Aufrufe)</option></select></p>'
		. '<button class="button button-primary button-hero" style="width:100%;max-width:420px">Neue Trainingsrunde starten</button></form>'
		. ( $offen ? '<p style="margin-bottom:0"><a class="button" style="margin-top:10px" href="' . esc_url( admin_url( 'edit.php?post_type=mx_woche&page=mxar-admin&los=1' ) ) . '">Offene Antworten erzeugen (' . $offen . ')</a></p>' : '' );
	echo mxar_karte( '#5b34d1', '🎯 Trainingsrunde', $s );

	// Fortschritt (nur nach Start oder Fortsetzen)
	if ( $offen && ! empty( $_GET['los'] ) ) {
		echo mxar_karte( '#d98a00', '⏳ Antworten entstehen', '<p id="mxar-p" style="margin:0">Noch ' . $offen . ' offen …</p>' );
		echo '<script>(function(){var P=document.getElementById("mxar-p"),U=' . wp_json_encode( admin_url( 'admin-ajax.php' ) ) . ',N=' . wp_json_encode( wp_create_nonce( 'mxar' ) ) . ';function los(){var f=new FormData();f.append("action","mxar_antwort");f.append("_ajax_nonce",N);fetch(U,{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){if(!j||!j.success){P.textContent="Abgebrochen: "+((j&&j.data)||"Fehler")+". Mit „Offene Antworten erzeugen“ geht es weiter.";return}if(j.data.rest>0){P.textContent="Noch "+j.data.rest+" offen …";los()}else{location.href=' . wp_json_encode( admin_url( 'edit.php?post_type=mx_woche&page=mxar-admin' ) ) . '}}).catch(function(){P.textContent="Keine Verbindung. Mit „Offene Antworten erzeugen“ geht es weiter."})}los()})();</script>';
	}

	// Karten zum Bewerten
	$fertig = array_filter( $l, function ( $e ) { return '' !== $e['a']; } );
	$h = '';
	foreach ( $fertig as $e ) {
		$f = function ( $was, $txt, $extra = '' ) use ( $act, $nf, $e ) { return '<form method="post" action="' . $act . '" style="margin:8px 0 0"><input type="hidden" name="action" value="mxar_aktion">' . $nf . '<input type="hidden" name="id" value="' . esc_attr( $e['id'] ) . '"><input type="hidden" name="was" value="' . esc_attr( $was ) . '">' . $extra . '<button class="button' . ( 'gut' === $was ? ' button-primary' : '' ) . '" style="min-width:140px">' . $txt . '</button></form>'; };
		$h .= '<div style="border-left:5px solid #2a7fb8;background:#faf8ff;padding:12px;margin:0 0 14px;border-radius:6px">'
			. '<p style="margin:0 0 8px"><b>Frage:</b> ' . esc_html( $e['q'] ) . '</p>'
			. '<div style="background:#fff;border:1px solid #e2dcf5;border-radius:8px;padding:10px;white-space:pre-wrap;font-size:15px">' . esc_html( $e['a'] ) . '</div>'
			. $f( 'gut', '👍 Genau so' )
			. '<details style="margin-top:8px"><summary style="cursor:pointer"><b>✏️ So nicht, ich korrigiere</b></summary>' . $f( 'korr', 'Korrektur speichern', '<textarea name="korrektur" rows="6" placeholder="So würden wir antworten (in deinen Worten, du kannst am Handy diktieren)" style="width:100%;box-sizing:border-box;font-size:16px;padding:10px;border:1px solid #ccc;border-radius:8px"></textarea><br>' ) . '</details>'
			. $f( 'weg', 'Verwerfen' ) . '</div>';
	}
	echo mxar_karte( '#2e9e5b', '📝 Zu bewerten (' . count( $fertig ) . ')', $h ?: '<p style="margin:0">Nichts offen. Starte oben eine Runde.</p>' );
	echo mxar_karte( '#2a7fb8', 'ℹ️ Wie es lernt', '<p style="margin:0">Die 8 neuesten guten oder korrigierten Antworten stehen immer im Prompt des Matrixxer AI Mind. Bei jeder Frage kommen bis zu 3 weitere dazu, die inhaltlich am besten passen. Je mehr du bewertest, desto näher klingt er an euch.</p>' );
	echo '</div>';
}
