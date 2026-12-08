<?php
/**
 * Matrixxer Core: Anfälligkeits-Wetter und Mini-Studien (Präfix mxaw_), seit 1.739.0.
 * Aus den eigenen Logbuch-Werten der letzten 90 Tage (Schlaf, Energie, Stimmung) und den eigenen Triggern wird gerechnet:
 * An welchen Tagen wirst du leichter getriggert? Gibt es einen Zusammenhang, steht er als Mini-Studie da („Nach schlechtem Schlaf: 1,8 Trigger pro Tag, sonst 0,6“),
 * und das Wetter für heute sagt, wie empfindlich der Tag wahrscheinlich wird. Es zählen nur die eigenen Daten, ohne Allgemeinplätze.
 * Wo: Selbsterkenntnis → Im Überblick → Alles im Überblick → 🌦 Anfälligkeit.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

// Einflüsse: Schlüssel nie ändern. k = Wert aus dem Logbuch, v = 0 am selben Tag, -1 am Vortag, t = Text für „niedrig“
function mxaw_faktoren() {
	return array( 'sl' => array( 'Schlaf', 0, 'schlecht geschlafen' ), 'en' => array( 'Energie', -1, 'am Vortag wenig Energie' ), 'st' => array( 'Stimmung', -1, 'am Vortag gedrückte Stimmung' ) );
}
function mxaw_tag_plus( $d, $n ) { return gmdate( 'Y-m-d', strtotime( $d . ' 12:00:00 UTC' ) + (int) $n * 86400 ); }
function mxaw_komma( $x ) { return str_replace( '.', ',', (string) round( $x, 1 ) ); }
/**
 * Rein rechnerisch (testbar): $werte = Datum => array( st, en, sl ), $trig = Datum => Anzahl Trigger, $heute = Datum.
 * Niedrig ist ein Wert von 1 oder 2 (Skala 1 bis 5). Ein Zusammenhang gilt ab 3 Tagen mit und 3 Tagen ohne niedrigen Wert,
 * wenn der Schnitt an niedrigen Tagen mindestens 0,5 Trigger höher und mindestens 1,4-mal so hoch ist.
 */
function mxaw_auswerten( $werte, $trig, $heute ) {
	$studien = array(); $aktiv = array(); $tage = 0; $von = mxaw_tag_plus( $heute, -90 );
	foreach ( mxaw_faktoren() as $k => $f ) {
		$mit = array(); $ohne = array();
		$tg = array(); foreach ( $werte as $d => $w ) { $tg[ $d ] = 1; } foreach ( $trig as $d => $n ) { $tg[ $d ] = 1; }
		foreach ( array_keys( $tg ) as $d ) {
			if ( $d < $von || $d >= $heute ) { continue; } $bez = mxaw_tag_plus( $d, (int) $f[1] ); $v = (int) ( $werte[ $bez ][ $k ] ?? 0 ); if ( $v < 1 ) { continue; }
			$n = (int) ( $trig[ $d ] ?? 0 ); if ( $v <= 2 ) { $mit[] = $n; } else { $ohne[] = $n; }
		}
		if ( count( $mit ) >= 3 && count( $ohne ) >= 3 ) {
			$a = array_sum( $mit ) / count( $mit ); $b = array_sum( $ohne ) / count( $ohne ); $tage = max( $tage, count( $mit ) + count( $ohne ) );
			if ( $a - $b >= 0.5 && $a >= 1.4 * $b ) {
				$studien[] = array( 'k' => $k, 'text' => 'Wenn du ' . $f[2] . ', hast du im Schnitt ' . mxaw_komma( $a ) . ' Trigger am Tag, sonst ' . mxaw_komma( $b ) . '.', 'n' => count( $mit ) + count( $ohne ) );
				$heut = (int) ( $werte[ mxaw_tag_plus( $heute, (int) $f[1] ) ][ $k ] ?? 0 ); if ( $heut >= 1 && $heut <= 2 ) { $aktiv[] = $f[2]; }
			}
		} else { $tage = max( $tage, count( $mit ) + count( $ohne ) ); }
	}
	if ( ! $studien ) { $stufe = 'offen'; } elseif ( ! $aktiv ) { $stufe = 'ruhig'; } elseif ( 1 === count( $aktiv ) ) { $stufe = 'empfindlich'; } else { $stufe = 'hoch'; }
	return array( 'stufe' => $stufe, 'gruende' => $aktiv, 'studien' => $studien, 'tage' => $tage );
}
// Daten der angemeldeten Person einsammeln
function mxaw_cfg( $uid ) {
	if ( ! function_exists( 'mxln_werte' ) || ! function_exists( 'mxtb_eintraege' ) || ! function_exists( 'mxbo_t_alle' ) || ! function_exists( 'mxtg_daten' ) || get_current_user_id() !== (int) $uid ) { return array(); }
	$heute = function_exists( 'mxln_tag' ) ? mxln_tag() : wp_date( 'Y-m-d' ); $werte = mxln_werte( mxtb_eintraege(), mxtg_daten( $uid ), mxaw_tag_plus( $heute, -92 ) ); $trig = array();
	foreach ( mxbo_t_alle() as $x ) { $d = (string) ( $x['d'] ?? '' ); if ( '' !== $d ) { $trig[ $d ] = ( $trig[ $d ] ?? 0 ) + 1; } }
	return mxaw_auswerten( $werte, $trig, $heute );
}
