<?php
/**
 * Matrixxer Core: Experiment-Karte (Präfix mxex_), seit 1.735.0.
 * Ein Glaubenssatz wird nicht nur umformuliert, sondern im Alltag geprüft: ein kleiner Test (Verhaltensexperiment) mit Vorhersage und
 * Sicherheit in Prozent vorher, WOOP-Plan (Wunsch, bestes Ergebnis, Hindernis, Wenn-dann) und Auswertung danach (was geschah wirklich, Sicherheit nachher).
 * Wo: Selbsterkenntnis → Im Überblick → Alles im Überblick → 🧪 Experimente. Daten: user_meta mxex_l, je Experiment id, ts, gid, gt (Satz), ha (Handlung),
 * bf (Befürchtung), sv (Sicherheit vorher 0–100), wu (Wunsch und bestes Ergebnis), hi (Hindernis), pl (Wenn-dann), due (Zeitpunkt), ok (erledigt), re (Was geschah), sn (Sicherheit nachher), le (Erkenntnis).
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function mxex_laden( $uid ) { $l = get_user_meta( $uid, 'mxex_l', true ); return is_array( $l ) ? array_values( $l ) : array(); }
function mxex_sichern( $uid, $l ) { update_user_meta( $uid, 'mxex_l', array_slice( array_values( $l ), -80 ) ); }
function mxex_text( $k, $n ) { $s = trim( sanitize_textarea_field( wp_unslash( $_POST[ $k ] ?? '' ) ) ); return mb_strlen( $s ) > $n ? mb_substr( $s, 0, $n ) : $s; }
// Wann der Test stattfindet: Schlüssel nie ändern, Tage ab heute
function mxex_wann() { return array( 'heute' => array( 'Heute', 'Noch heute, so klein, dass es klappt.', 0 ), 'morgen' => array( 'Morgen', 'Morgen im Lauf des Tages.', 1 ), 'tage3' => array( 'In 3 Tagen', 'Ein paar Tage Zeit, es vorzubereiten.', 3 ), 'woche' => array( 'In einer Woche', 'Wenn ein passender Anlass erst kommen muss.', 7 ) ); }
function mxex_prozent( $v ) { $v = preg_replace( '/[^0-9]/', '', (string) $v ); return '' !== $v && (int) $v <= 100 && 0 === (int) $v % 10 ? (string) (int) $v : ''; }

function mxex_neu( $uid, $gid, $gt, $ha, $bf, $sv, $wu, $hi, $pl, $wann ) {
	$gt = trim( (string) $gt ); $w = mxex_wann(); if ( '' === $gt ) { return 'Bitte wähle den Glaubenssatz, den du prüfen möchtest.'; }
	if ( '' === $ha ) { return 'Bitte schreib auf, was du ausprobierst.'; } if ( '' === $bf ) { return 'Bitte schreib auf, was deiner Meinung nach dann passiert.'; }
	if ( '' === mxex_prozent( $sv ) ) { return 'Bitte wähle aus, wie sicher du dir bist.'; } if ( '' === $pl ) { return 'Bitte formuliere deinen Wenn-dann-Plan für das Hindernis.'; } if ( ! isset( $w[ $wann ] ) ) { return 'Bitte wähle, wann du es ausprobierst.'; }
	$l = mxex_laden( $uid ); $offen = 0; foreach ( $l as $x ) { if ( empty( $x['ok'] ) ) { $offen++; } } if ( $offen >= 5 ) { return 'Du hast schon fünf offene Experimente. Schließe zuerst eins ab, dann bleibt es machbar.'; }
	$l[] = array( 'id' => substr( md5( $uid . microtime() . 'x' ), 0, 10 ), 'ts' => time(), 'gid' => (string) $gid, 'gt' => mb_substr( $gt, 0, 300 ), 'ha' => $ha, 'bf' => $bf, 'sv' => mxex_prozent( $sv ), 'wu' => $wu, 'hi' => $hi, 'pl' => $pl, 'due' => strtotime( 'today', time() ) + (int) $w[ $wann ][2] * DAY_IN_SECONDS, 'ok' => 0 );
	mxex_sichern( $uid, $l ); return '';
}
function mxex_fertig( $uid, $id, $re, $sn, $le ) {
	$l = mxex_laden( $uid ); if ( '' === $re ) { return 'Bitte schreib auf, was wirklich passiert ist.'; } if ( '' === mxex_prozent( $sn ) ) { return 'Bitte wähle aus, wie sicher du dir jetzt bist.'; }
	foreach ( $l as $i => $x ) { if ( (string) ( $x['id'] ?? '' ) === $id && empty( $x['ok'] ) ) { $l[ $i ]['ok'] = time(); $l[ $i ]['re'] = $re; $l[ $i ]['sn'] = mxex_prozent( $sn ); $l[ $i ]['le'] = $le; mxex_sichern( $uid, $l ); return ''; } }
	return 'Das Experiment wurde nicht gefunden.';
}
add_action( 'wp_ajax_mxex', function () {
	check_ajax_referer( 'mxex', 'n' ); $uid = get_current_user_id(); if ( ! $uid ) { wp_send_json_error( 'Bitte melde dich an.' ); }
	$o = sanitize_key( wp_unslash( $_POST['o'] ?? '' ) ); $id = preg_replace( '/[^a-f0-9]/', '', (string) ( $_POST['id'] ?? '' ) );
	if ( 'neu' === $o ) { $f = mxex_neu( $uid, preg_replace( '/[^a-f0-9]/', '', (string) ( $_POST['gid'] ?? '' ) ), mxex_text( 'gt', 300 ), mxex_text( 'ha', 400 ), mxex_text( 'bf', 400 ), (string) wp_unslash( $_POST['sv'] ?? '' ), mxex_text( 'wu', 400 ), mxex_text( 'hi', 400 ), mxex_text( 'pl', 400 ), sanitize_key( wp_unslash( $_POST['wann'] ?? '' ) ) ); }
	elseif ( 'fertig' === $o ) { $f = mxex_fertig( $uid, $id, mxex_text( 're', 600 ), (string) wp_unslash( $_POST['sn'] ?? '' ), mxex_text( 'le', 400 ) ); }
	elseif ( 'weg' === $o ) { $l = array_values( array_filter( mxex_laden( $uid ), function ( $x ) use ( $id ) { return (string) ( $x['id'] ?? '' ) !== $id; } ) ); mxex_sichern( $uid, $l ); $f = ''; }
	else { wp_send_json_error(); }
	if ( '' !== $f ) { wp_send_json_error( $f ); } wp_send_json_success( array( 'l' => mxex_cfg( $uid )['l'], 'f' => mxex_cfg( $uid )['f'] ) );
} );
// Für die Oberfläche: Liste (offene zuerst, dann erledigte), Anzahl fälliger, Auswahlen
function mxex_cfg( $uid ) {
	$l = array_reverse( mxex_laden( $uid ) ); $jetzt = time(); $o = array(); $f = 0;
	foreach ( $l as $x ) { if ( ! is_array( $x ) ) { continue; } $fa = empty( $x['ok'] ) && (int) ( $x['due'] ?? 0 ) <= $jetzt; if ( $fa ) { $f++; } $o[] = array( 'id' => (string) $x['id'], 'gt' => (string) ( $x['gt'] ?? '' ), 'ha' => (string) ( $x['ha'] ?? '' ), 'bf' => (string) ( $x['bf'] ?? '' ), 'sv' => (string) ( $x['sv'] ?? '' ), 'wu' => (string) ( $x['wu'] ?? '' ), 'hi' => (string) ( $x['hi'] ?? '' ), 'pl' => (string) ( $x['pl'] ?? '' ), 'ok' => ! empty( $x['ok'] ) ? 1 : 0, 'fa' => $fa ? 1 : 0, 'd' => wp_date( 'j.n.', (int) ( $x['due'] ?? 0 ) ), 're' => (string) ( $x['re'] ?? '' ), 'sn' => (string) ( $x['sn'] ?? '' ), 'le' => (string) ( $x['le'] ?? '' ) ); }
	usort( $o, function ( $p, $q ) { return $p['ok'] - $q['ok']; } );
	$w = array(); foreach ( mxex_wann() as $k => $x ) { $w[] = array( (string) $k, (string) $x[0], (string) $x[1] ); } $p = array(); for ( $i = 0; $i <= 100; $i += 10 ) { $p[] = array( (string) $i, $i . ' %', 0 === $i ? 'Ganz sicher nicht' : ( 100 === $i ? 'Ganz sicher' : '' ) ); }
	return array( 'n' => wp_create_nonce( 'mxex' ), 'l' => $o, 'f' => $f, 'w' => $w, 'p' => $p );
}
