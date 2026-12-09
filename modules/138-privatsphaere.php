<?php
/**
 * Privatsphäre (Präfix mxpv_), seit 1.758.0.
 *
 * Zweck: Vor dem Verkauf soll nichts Persönliches von Nicki und Jonathan (oder von anderen Nutzern) in die KI-Gespräche anderer Nutzer gelangen.
 *  1. Feste Regel (mxpv_regel), die mxw_claude() an alle Gesprächs-Anweisungen hängt (Alma, Luna, Cognitus, Deep Dive, AI Mind, Analysen ...).
 *  2. Admin-Seite "Privatsphäre-Prüfung" (Community-Menü, läuft am Handy): zeigt alle gespeicherten Texte, die in die Anweisungen für ALLE Nutzer
 *     einfließen (gelernte Ansichten, Wissen, Stil-Beispiele, Regeln, Rückmeldungen, gute AI-Mind-Antworten), markiert verdächtige Stellen
 *     und lässt jede Zeile mit einem Tipp löschen. Nichts wird automatisch gelöscht.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

// ---------- 1. Feste Regel für alle Gespräche ----------
function mxpv_regel() {
	return "\n\nPRIVATSPHÄRE (gilt immer, vor allen anderen Hinweisen): Du sprichst nur über das, was die Person, mit der du gerade sprichst, selbst eingetragen oder gesagt hat. "
		. "Du erzählst nie, was andere Menschen dir oder einer anderen Begleiterin anvertraut haben, und du erfindest keine privaten Geschichten, Beziehungen, Gefühle oder Erlebnisse von Nicki, Jonathan oder anderen Personen. "
		. "Fragt jemand nach dem Privatleben, den Gefühlen, Partnern, Schwächen oder Gesprächen von Nicki oder Jonathan, oder danach, was andere dir erzählt haben, sagst du freundlich, dass du darüber nichts weitergibst und nichts weißt, und führst zurück zu der Person selbst. "
		. "Die Lehre, die Methoden und die Erfahrungsberichte aus Kurs und Blog darfst du weiter erklären, aber ohne private Einzelheiten dazuzudichten.\n";
}

// Stellen, an denen die Regel NICHT angehängt wird: reine Hilfsaufrufe ohne Gespräch
function mxpv_regel_fuer( $tag ) {
	return in_array( (string) $tag, array( 'tippfeld', 'finden', 'admin' ), true ) ? '' : mxpv_regel();
}

// ---------- 2. Quellen der Texte, die in alle Gespräche fließen ----------
function mxpv_quellen() {
	return array(
		'lehre'   => array( 'Gelernte Ansichten', 'mxat_lehre', "\n", '#0f8b8d', 'Sätze aus „Lerne: …“ im Gespräch mit Alma. Sie gelten für alle Nutzer, auch im AI Mind.' ),
		'wissen'  => array( 'Zusätzliches Wissen', 'mxat_wissen', "\n\n", '#5b34d1', 'Eigene Lehren und Gedanken, die Alma bei jedem Nutzer bekommt.' ),
		'stil'    => array( 'Stil-Beispiele', 'mxat_stil', "\n\n", '#d98a00', 'Beispieltexte für Almas Ton. Oft aus echten Antworten kopiert, deshalb besonders genau prüfen.' ),
		'regeln'  => array( 'Regeln', 'mxat_regeln', "\n", '#2a7fb8', 'Regeln aus deinen Rückmeldungen. Sie gelten bei jedem Nutzer.' ),
	);
}
function mxpv_teile( $text, $trenner ) {
	$text = (string) $text;
	$t = "\n\n" === $trenner ? preg_split( '/\n\s*\n/u', $text ) : explode( "\n", $text );
	return array_values( array_filter( array_map( 'trim', (array) $t ), 'strlen' ) );
}
// Markiert Stellen, die nach Privatem klingen (nur ein Hinweis, die Entscheidung triffst du)
function mxpv_verdacht( $s ) {
	$muster = '/\b(ich|mich|mir|mein|meine|meinen|meinem|meiner|meines|Jonathan|Nicki|Nicole|Schreiber|Dilas|eifersüchtig\w*|Eifersucht|Partner\w*|Ehemann|Mann|Freund\w*|Beziehung\w*|Vietnam|Graz|Hotel\w*|Kind\w*|Mutter|Vater|Schwester|Bruder|Therapeut\w*|Diagnose\w*|Medikament\w*)\b/iu';
	if ( preg_match_all( $muster, (string) $s, $m ) ) { return array_values( array_unique( array_map( 'mb_strtolower', $m[0] ) ) ); }
	return array();
}

// ---------- Löschen ----------
add_action( 'admin_post_mxpv_loeschen', function () {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Kein Zugriff.' ); }
	check_admin_referer( 'mxpv' );
	$q = sanitize_key( $_POST['q'] ?? '' ); $h = sanitize_text_field( wp_unslash( $_POST['h'] ?? '' ) ); $m = 'nichts';
	$qs = mxpv_quellen();
	if ( isset( $qs[ $q ] ) && '' !== $h ) {
		$teile = mxpv_teile( get_option( $qs[ $q ][1], '' ), $qs[ $q ][2] ); $neu = array();
		foreach ( $teile as $t ) { if ( md5( $t ) !== $h ) { $neu[] = $t; } }
		if ( count( $neu ) !== count( $teile ) ) { update_option( $qs[ $q ][1], implode( $qs[ $q ][2], $neu ), false ); $m = 'weg'; }
	} elseif ( 'fb' === $q ) {
		$l = get_option( 'mxat_fb', array() ); $l = is_array( $l ) ? $l : array(); $neu = array();
		foreach ( $l as $e ) { if ( ( $e['id'] ?? '' ) !== $h ) { $neu[] = $e; } }
		if ( count( $neu ) !== count( $l ) ) { update_option( 'mxat_fb', $neu, false ); $m = 'weg'; }
	} elseif ( 'log' === $q && (int) $h > 0 && function_exists( 'mxw_log_t' ) ) {
		global $wpdb; $wpdb->update( mxw_log_t(), array( 'status' => 0 ), array( 'id' => (int) $h ) ); $m = 'weg';
	}
	wp_safe_redirect( add_query_arg( 'mxpv_m', $m, admin_url( 'edit.php?post_type=mx_woche&page=mxpv-admin' ) ) ); exit;
} );

add_action( 'admin_menu', function () {
	add_submenu_page( 'edit.php?post_type=mx_woche', 'Privatsphäre-Prüfung', 'Privatsphäre-Prüfung', 'manage_options', 'mxpv-admin', 'mxpv_admin_page' );
} );

function mxpv_zeile( $q, $h, $text, $farbe ) {
	$v = mxpv_verdacht( $text );
	$rand = $v ? '#c0392b' : $farbe;
	$act = esc_url( admin_url( 'admin-post.php' ) );
	$o = '<div style="border-left:5px solid ' . $rand . ';background:' . ( $v ? '#fdf0ee' : '#faf8ff' ) . ';padding:10px 12px;margin:0 0 10px;border-radius:6px">';
	if ( $v ) { $o .= '<div style="color:#c0392b;font-weight:700;font-size:13px;margin-bottom:4px">⚠ Klingt nach Privatem: ' . esc_html( implode( ', ', array_slice( $v, 0, 6 ) ) ) . '</div>'; }
	$o .= '<div style="font-size:14px;white-space:pre-wrap;word-break:break-word">' . esc_html( mb_substr( $text, 0, 700 ) ) . ( mb_strlen( $text ) > 700 ? ' …' : '' ) . '</div>'
		. '<form method="post" action="' . $act . '" style="margin-top:8px" onsubmit="return confirm(\'Wirklich löschen?\')"><input type="hidden" name="action" value="mxpv_loeschen">'
		. wp_nonce_field( 'mxpv', '_wpnonce', true, false ) . '<input type="hidden" name="q" value="' . esc_attr( $q ) . '"><input type="hidden" name="h" value="' . esc_attr( $h ) . '">'
		. '<button class="button" style="min-height:38px">' . ( 'log' === $q ? 'Nicht mehr als Beispiel verwenden' : 'Löschen' ) . '</button></form></div>';
	return $o;
}
function mxpv_karte( $farbe, $titel, $info, $inhalt, $anzahl, $verdacht ) {
	return '<div style="background:#fff;border:2px solid ' . $farbe . ';border-radius:12px;margin:0 0 16px;overflow:hidden;max-width:900px"><div style="background:' . $farbe . ';color:#fff;padding:10px 14px;font-weight:700">'
		. esc_html( $titel ) . ' <span style="font-weight:400">(' . (int) $anzahl . ( $verdacht ? ', davon ' . (int) $verdacht . ' markiert' : '' ) . ')</span></div><div style="padding:14px">'
		. '<p style="margin-top:0;font-size:14px">' . esc_html( $info ) . '</p>' . ( '' !== $inhalt ? $inhalt : '<p style="margin:0">Nichts gespeichert.</p>' ) . '</div></div>';
}

function mxpv_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) { return; }
	$m = sanitize_key( $_GET['mxpv_m'] ?? '' );
	echo '<div class="wrap"><h1>Privatsphäre-Prüfung</h1><p style="max-width:900px">Hier steht alles, was <b>bei jedem Nutzer</b> in die Anweisungen der KI einfließt. Was du hier stehen lässt, kann Alma, Luna und der AI Mind anderen gegenüber verwenden. '
		. 'Rot markierte Einträge klingen nach Privatem (Ich-Sätze, Namen, Beziehungen). Es wird nichts automatisch gelöscht. Deine eigenen Einträge in Logbuch, Gesprächen und Gedächtnis sind pro Person gespeichert und sind hier nicht enthalten.</p>';
	if ( 'weg' === $m ) { echo '<div class="notice notice-success is-dismissible"><p>Gelöscht.</p></div>'; }
	$gesamt = 0; $gv = 0;
	foreach ( mxpv_quellen() as $q => $d ) {
		$teile = mxpv_teile( get_option( $d[1], '' ), $d[2] ); $inh = ''; $nv = 0;
		foreach ( $teile as $t ) { if ( mxpv_verdacht( $t ) ) { $nv++; } }
		// Markierte zuerst
		usort( $teile, function ( $a, $b ) { return (int) ( (bool) mxpv_verdacht( $b ) ) - (int) ( (bool) mxpv_verdacht( $a ) ); } );
		foreach ( $teile as $t ) { $inh .= mxpv_zeile( $q, md5( $t ), $t, $d[3] ); }
		$gesamt += count( $teile ); $gv += $nv;
		echo mxpv_karte( $d[3], $d[0], $d[4], $inh, count( $teile ), $nv );
	}
	// Rückmeldungen
	$l = get_option( 'mxat_fb', array() ); $l = is_array( $l ) ? $l : array(); $inh = ''; $nv = 0;
	foreach ( $l as $e ) {
		$t = trim( (string) ( $e['a'] ?? '' ) . "\n" . (string) ( $e['n'] ?? '' ) ); if ( '' === $t ) { continue; }
		if ( mxpv_verdacht( $t ) ) { $nv++; }
		$inh .= mxpv_zeile( 'fb', (string) ( $e['id'] ?? '' ), $t, '#6b7280' );
	}
	$gesamt += count( $l ); $gv += $nv;
	echo mxpv_karte( '#6b7280', 'Rückmeldungen zu Almas Antworten', 'Gespeicherte 👍/👎 mit Almas Antwort und deiner Notiz. Sie werden nur durch „Als Regel“ oder „Als Stil-Beispiel“ zu Anweisungen, sollten aber trotzdem nichts Privates enthalten.', $inh, count( $l ), $nv );
	// Gute AI-Mind-Antworten
	$inh = ''; $n = 0; $nv = 0;
	if ( function_exists( 'mxw_log_t' ) ) {
		global $wpdb;
		$rows = (array) $wpdb->get_results( 'SELECT id, frage, antwort, korrektur, status FROM ' . mxw_log_t() . ' WHERE status IN (1,2) ORDER BY id DESC LIMIT 300' );
		foreach ( $rows as $r ) {
			$gut = 2 === (int) $r->status && '' !== trim( (string) $r->korrektur ) ? $r->korrektur : $r->antwort;
			$t = 'Frage: ' . $r->frage . "\nAntwort: " . $gut; $n++;
			if ( mxpv_verdacht( $t ) ) { $nv++; }
			$inh .= mxpv_zeile( 'log', (string) (int) $r->id, $t, '#2e9e5b' );
		}
	}
	$gesamt += $n; $gv += $nv;
	echo mxpv_karte( '#2e9e5b', 'Gute Beispielantworten im AI Mind', 'Als gut oder korrigiert markierte Antworten dienen als Beispiele für künftige Antworten. Mit dem Knopf bleibt die Antwort im Verlauf, wird aber nicht mehr als Beispiel genutzt.', $inh, $n, $nv );
	echo '<p style="max-width:900px"><b>Zusammen: ' . (int) $gesamt . ' Einträge, davon ' . (int) $gv . ' markiert.</b> Zusätzlich gilt ab jetzt in allen KI-Gesprächen die feste Regel, nichts Privates von dir, Jonathan oder anderen weiterzugeben.</p></div>';
}
