<?php
/**
 * Privatsphäre (Präfix mxpv_), seit 1.758.0.
 *
 * Zweck: Vor dem Verkauf soll nichts Persönliches von Nicki und Jonathan (oder von anderen Nutzern) in die KI-Gespräche anderer Nutzer gelangen.
 *  1. Feste Regel (mxpv_regel), die mxw_claude() an alle Gesprächs-Anweisungen hängt (Alma, Luna, Cognitus, Deep Dive, AI Mind, Analysen ...).
 *  2. Reiter "Privatsphäre" im Admin der App unter Posteingang (nur Administratoren, läuft am Handy; seit 1.760.0, vorher WordPress-Admin): zeigt alle gespeicherten Texte, die in die Anweisungen für ALLE Nutzer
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
	return in_array( (string) $tag, array( 'tippfeld', 'finden', 'admin', 'lebensmittel' ), true ) ? '' : mxpv_regel();
}

// ---------- 2. Quellen der Texte, die in alle Gespräche fließen ----------
function mxpv_quellen() {
	return array(
		'lehre'   => array( 'Gelernte Ansichten', 'mxat_lehre', "\n", '#0f8b8d', 'Sätze aus „Lerne: …“ im Gespräch mit Alma. Sie gelten für alle Nutzer, auch im AI Mind.', 'Löschen entfernt nur diesen Satz aus den Anweisungen von Alma und AI Mind. Dein Gespräch mit Alma bleibt unverändert.' ),
		'wissen'  => array( 'Zusätzliches Wissen', 'mxat_wissen', "\n\n", '#5b34d1', 'Eigene Lehren und Gedanken, die Alma bei jedem Nutzer bekommt.', 'Löschen entfernt nur diesen Absatz aus Almas Zusatzwissen. Sonst wird nichts verändert.' ),
		'stil'    => array( 'Stil-Beispiele', 'mxat_stil', "\n\n", '#d98a00', 'Beispieltexte für Almas Ton. Oft aus echten Antworten kopiert, deshalb besonders genau prüfen.', 'Löschen entfernt nur dieses Beispiel aus Almas Anweisungen. Die ursprüngliche Antwort in deinem Gespräch bleibt bestehen.' ),
		'regeln'  => array( 'Regeln', 'mxat_regeln', "\n", '#2a7fb8', 'Regeln aus deinen Rückmeldungen. Sie gelten bei jedem Nutzer.', 'Löschen entfernt nur diese Regel aus Almas Anweisungen.' ),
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
// Alle Einträge je Quelle: array( quelle => array( array( h, text, verdacht ) ) ); Markierte zuerst
function mxpv_eintraege() {
	$o = array();
	foreach ( mxpv_quellen() as $q => $d ) {
		$l = array(); foreach ( mxpv_teile( get_option( $d[1], '' ), $d[2] ) as $t ) { $l[] = array( md5( $t ), $t, mxpv_verdacht( $t ) ); }
		usort( $l, function ( $a, $b ) { return (int) ( (bool) $b[2] ) - (int) ( (bool) $a[2] ); } ); $o[ $q ] = $l;
	}
	$l = get_option( 'mxat_fb', array() ); $l = is_array( $l ) ? $l : array(); $r = array();
	foreach ( $l as $e ) { if ( ! empty( $e['u'] ) && (int) $e['u'] !== get_current_user_id() ) { continue; } /* Rückmeldungen zu eigenen Gesprächen sieht nur, wer sie gegeben hat */ $t = trim( (string) ( $e['a'] ?? '' ) . "\n" . (string) ( $e['n'] ?? '' ) ); if ( '' !== $t ) { $r[] = array( (string) ( $e['id'] ?? '' ), $t, mxpv_verdacht( $t ) ); } }
	usort( $r, function ( $a, $b ) { return (int) ( (bool) $b[2] ) - (int) ( (bool) $a[2] ); } ); $o['fb'] = $r;
	$g = array();
	if ( function_exists( 'mxw_log_t' ) ) {
		global $wpdb;
		foreach ( (array) $wpdb->get_results( 'SELECT id, frage, antwort, korrektur, status FROM ' . mxw_log_t() . ' WHERE status IN (1,2) ORDER BY id DESC LIMIT 300' ) as $x ) {
			$gut = 2 === (int) $x->status && '' !== trim( (string) $x->korrektur ) ? $x->korrektur : $x->antwort; $t = 'Frage: ' . $x->frage . "\nAntwort: " . $gut;
			$g[] = array( (string) (int) $x->id, $t, mxpv_verdacht( $t ) );
		}
		usort( $g, function ( $a, $b ) { return (int) ( (bool) $b[2] ) - (int) ( (bool) $a[2] ); } );
	}
	$o['log'] = $g;
	return $o;
}
// Zahl der markierten Einträge (für das Zähl-Zeichen am Reiter)
function mxpv_zahl() { $n = 0; foreach ( mxpv_eintraege() as $l ) { foreach ( $l as $e ) { if ( $e[2] ) { $n++; } } } return $n; }

// ---------- Löschen (nur Administratoren, aus dem Admin der App) ----------
function mxpv_loesche( $q, $h ) {
	$qs = mxpv_quellen();
	if ( isset( $qs[ $q ] ) && '' !== $h ) {
		$teile = mxpv_teile( get_option( $qs[ $q ][1], '' ), $qs[ $q ][2] ); $neu = array();
		foreach ( $teile as $t ) { if ( md5( $t ) !== $h ) { $neu[] = $t; } }
		if ( count( $neu ) !== count( $teile ) ) { update_option( $qs[ $q ][1], implode( $qs[ $q ][2], $neu ), false ); return true; }
	} elseif ( 'fb' === $q && '' !== $h ) {
		$l = get_option( 'mxat_fb', array() ); $l = is_array( $l ) ? $l : array(); $neu = array();
		foreach ( $l as $e ) { if ( ( $e['id'] ?? '' ) !== $h ) { $neu[] = $e; } }
		if ( count( $neu ) !== count( $l ) ) { update_option( 'mxat_fb', $neu, false ); return true; }
	} elseif ( 'log' === $q && (int) $h > 0 && function_exists( 'mxw_log_t' ) ) {
		global $wpdb; $wpdb->update( mxw_log_t(), array( 'status' => 0 ), array( 'id' => (int) $h ) ); return true;
	}
	return false;
}
add_action( 'init', function () {
	if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || empty( $_POST['mxap_fe'] ) || is_admin() || ! function_exists( 'mxap_ok' ) || ! mxap_ok() ) { return; }
	$P = wp_unslash( $_POST );
	if ( 'mxpv' !== sanitize_key( $P['akt'] ?? '' ) ) { return; }
	if ( empty( $P['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( $P['_wpnonce'] ), 'mxap' ) ) { return; }
	$ok = mxpv_loesche( sanitize_key( $P['q'] ?? '' ), sanitize_text_field( $P['h'] ?? '' ) );
	if ( function_exists( 'mxap_melde' ) ) { mxap_melde( get_current_user_id(), $ok ? 'Gelöscht.' : 'Nichts gelöscht.' ); }
	wp_safe_redirect( mxap_url( array( 'bereich' => 'privat' ) ) ); exit;
}, 9 );

// ---------- Anzeige (Posteingang → Privatsphäre) ----------
function mxpv_zeile( $q, $h, $text, $v, $farbe, $n ) {
	$o = '<div style="border-left:5px solid ' . ( $v ? '#c0392b' : $farbe ) . ';background:' . ( $v ? '#fdf0ee' : '#faf8ff' ) . ';padding:10px 12px;margin:0 0 10px;border-radius:6px">';
	if ( $v ) { $o .= '<div style="color:#c0392b;font-weight:700;font-size:13px;margin-bottom:4px">⚠ Klingt nach Privatem: ' . esc_html( implode( ', ', array_slice( $v, 0, 6 ) ) ) . '</div>'; }
	$o .= '<div style="font-size:14px;white-space:pre-wrap;word-break:break-word">' . esc_html( mb_substr( $text, 0, 700 ) ) . ( mb_strlen( $text ) > 700 ? ' …' : '' ) . '</div>'
		. mxap_form_kopf( 'mxpv', 0, $n ) . '<input type="hidden" name="q" value="' . esc_attr( $q ) . '"><input type="hidden" name="h" value="' . esc_attr( $h ) . '">'
		. '<button class="mxap-btn" style="margin:8px 0 0" onclick="return confirm(\'Wirklich löschen?\')">' . ( 'log' === $q ? 'Nicht mehr als Beispiel verwenden' : 'Löschen' ) . '</button></form></div>';
	return $o;
}
function mxpv_karte( $farbe, $titel, $info, $loesch, $inhalt, $anzahl, $verdacht ) {
	return '<div style="background:#fff;border:2px solid ' . $farbe . ';border-radius:14px;margin:0 0 14px;overflow:hidden"><div style="background:' . $farbe . ';color:#fff;padding:10px 14px;font-weight:700">'
		. esc_html( $titel ) . ' <span style="font-weight:400">(' . (int) $anzahl . ( $verdacht ? ', davon ' . (int) $verdacht . ' markiert' : '' ) . ')</span></div><div style="padding:14px">'
		. '<p style="margin:0 0 6px;font-size:14px">' . esc_html( $info ) . '</p><p style="margin:0 0 12px;font-size:13px;color:#555"><b>Was „Löschen“ hier bewirkt:</b> ' . esc_html( $loesch ) . '</p>'
		. ( '' !== $inhalt ? $inhalt : '<p style="margin:0">Nichts gespeichert.</p>' ) . '</div></div>';
}
function mxpv_html( $n ) {
	if ( ! function_exists( 'mxap_ok' ) || ! mxap_ok() ) { return ''; }
	$e = mxpv_eintraege(); $gesamt = 0; $gv = 0;
	$k = array(
		'fb'  => array( 'Rückmeldungen zu Almas Antworten', '#6b7280', 'Gespeicherte 👍/👎 mit Almas Antwort und deiner Notiz. Sie werden nur durch „Als Regel“ oder „Als Stil-Beispiel“ zu Anweisungen, sollten aber trotzdem nichts Privates enthalten.', 'Löschen entfernt nur diese Rückmeldung. Das Gespräch, zu dem sie gehört, bleibt unverändert.' ),
		'log' => array( 'Gute Beispielantworten im AI Mind', '#2e9e5b', 'Als gut oder korrigiert markierte Antworten dienen als Beispiele für künftige Antworten.', 'Die Antwort bleibt im Verlauf, sie wird nur nicht mehr als Beispiel für andere genutzt.' ),
	);
	foreach ( mxpv_quellen() as $q => $d ) { $k[ $q ] = array( $d[0], $d[3], $d[4], $d[5] ); }
	$h = '<div class="mxk-card"><h3>Privatsphäre</h3><p class="mxk-small" style="margin:0 0 8px">Hier steht alles, was <b>bei jedem Nutzer</b> in die Anweisungen der KI einfließt. Was du hier stehen lässt, können Alma, Luna und der AI Mind anderen gegenüber verwenden. Rot markierte Einträge klingen nach Privatem (Ich-Sätze, Namen, Beziehungen). Es wird nichts automatisch gelöscht.</p>'
		. '<p class="mxk-small" style="margin:0"><b>Deine eigenen Einträge</b> in Logbuch, Gesprächen, Gedächtnis und Tagebuch sind pro Person gespeichert, stehen hier nicht und werden nie gelöscht. Diese Seite sehen nur Administratoren.</p></div>';
	foreach ( array( 'lehre', 'wissen', 'stil', 'regeln', 'fb', 'log' ) as $q ) {
		$l = $e[ $q ] ?? array(); $inh = ''; $nv = 0;
		foreach ( $l as $x ) { if ( $x[2] ) { $nv++; } $inh .= mxpv_zeile( $q, $x[0], $x[1], $x[2], $k[ $q ][1], $n ); }
		$gesamt += count( $l ); $gv += $nv;
		$h .= mxpv_karte( $k[ $q ][1], $k[ $q ][0], $k[ $q ][2], $k[ $q ][3], $inh, count( $l ), $nv );
	}
	return $h . '<p class="mxk-small"><b>Zusammen: ' . (int) $gesamt . ' Einträge, davon ' . (int) $gv . ' markiert.</b> Zusätzlich gilt in allen KI-Gesprächen die feste Regel, nichts Privates von dir, Jonathan oder anderen weiterzugeben.</p>';
}
