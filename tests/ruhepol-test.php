<?php
/**
 * Feste Prüfung für den Ruhepol-Bereich. Aufruf (Kommandozeile, ohne WordPress):
 *   php tests/ruhepol-test.php
 * Am Ende steht "ALLES OK" oder eine Liste der Fehler (Exit-Code 1).
 */
if ( PHP_SAPI !== 'cli' ) { exit; }
require __DIR__ . '/bootstrap.php';

$fehler = array();
$zahl = 0;
function pruefe( $ok, $text ) {
	global $fehler, $zahl;
	$zahl++;
	if ( ! $ok ) { $fehler[] = $text; }
}
function neuer_nutzer( $f ) {
	$GLOBALS['MXT_META'] = array();
	$GLOBALS['MXT_OPT'] = array();
	$r = mxt_call( 'plan', mxt_post_aus_antworten( $f ) );
	return array( $r, get_user_meta( 1, 'mxst', true ) );
}
function plan_ids( $plan ) { // alle Übungs-Kennungen des Plans, je Woche
	$o = array();
	foreach ( $plan['t'] as $w => $tage ) {
		foreach ( $tage as $tag => $bl ) {
			foreach ( $bl as $l ) { foreach ( $l as $id ) { $o[ $w ][ $tag ][] = $id; } }
		}
	}
	return $o;
}

$bib = mxsb_bib();
$personen = require __DIR__ . '/personas.php';

// 1. Jede Beispielperson bekommt einen vollständigen, stimmigen Plan
foreach ( $personen as $name => $f ) {
	list( $r, $d ) = neuer_nutzer( $f );
	pruefe( ! empty( $r['success'] ), "$name: Plan wurde nicht erstellt" );
	pruefe( 4 === count( $d['plan']['t'] ?? array() ), "$name: Plan hat nicht 4 Wochen" );
	$b = (float) 0;
	foreach ( $d['plan']['t'] as $w => $tage ) {
		pruefe( 7 === count( $tage ), "$name: Woche $w hat nicht 7 Tage" );
		foreach ( $tage as $tag => $bl ) {
			$ids = array();
			foreach ( $bl as $l ) { $ids = array_merge( $ids, $l ); }
			pruefe( count( $ids ) === count( array_unique( $ids ) ), "$name: Woche $w Tag $tag hat eine Übung doppelt" );
			pruefe( in_array( 'satz_m', $bl['m'], true ), "$name: Woche $w Tag $tag ohne Morgensatz" );
			foreach ( $ids as $id ) {
				$k = 0 === strpos( $id, 'pm:' ) ? substr( $id, 3 ) : $id;
				pruefe( isset( $bib[ $k ] ), "$name: unbekannte Übung $id" );
			}
			// Begrenzungen: Menschen mit Einschränkungen bekommen nichts Unpassendes
			$lim = $f['lim'] ?? array();
			foreach ( $ids as $id ) {
				$k = 0 === strpos( $id, 'pm:' ) ? substr( $id, 3 ) : $id;
				if ( isset( $bib[ $k ] ) && array_intersect( $lim, (array) $bib[ $k ][7] ) ) {
					pruefe( false, "$name: $k passt nicht zur Einschränkung" );
				}
			}
		}
	}
	// Die Seite lässt sich zeichnen und enthält den Wochenkopf
	$h = $r['data']['html'] ?? '';
	pruefe( false !== strpos( $h, 'Woche 1 von 4' ), "$name: Seite ohne Wochenkopf" );
}

// 2. Gewählte Vorlieben bleiben im Plan (Meditation und Logbuch werden nie gekürzt)
foreach ( $personen as $name => $f ) {
	list( , $d ) = neuer_nutzer( $f );
	$q7 = $f['q7'] ?? array();
	$ids = plan_ids( $d['plan'] );
	$med = 0; $log = 0;
	foreach ( $ids as $w => $tage ) { foreach ( $tage as $tag => $l ) { foreach ( $l as $id ) {
		if ( isset( $bib[ $id ] ) && 'med' === $bib[ $id ][8] ) { $med++; }
		if ( 'log' === $id ) { $log++; }
	} } }
	if ( in_array( 'meditation', $q7, true ) ) { pruefe( $med >= 8, "$name: Meditation gewählt, aber nur {$med}× im Plan" ); }
	if ( in_array( 'schreiben', $q7, true ) ) { pruefe( $log >= 8, "$name: Logbuch gewählt, aber nur {$log}× im Plan" ); }
	if ( ! in_array( 'meditation', $q7, true ) ) { pruefe( 0 === $med, "$name: Meditation im Plan, obwohl nicht gewählt" ); }
	if ( ! in_array( 'schreiben', $q7, true ) ) { pruefe( 0 === $log, "$name: Logbuch im Plan, obwohl nicht gewählt" ); }
}

// 3. Morgensätze: Woche 1 Tag 1 der feste Wochensatz, an den anderen Tagen persönliche Sätze
list( , $d ) = neuer_nutzer( $personen['buero_schlaf'] );
$start = $d['start_d'];
$wochen = mxsb_wochen();
$gesehen = array();
for ( $i = 0; $i < 7; $i++ ) {
	$dt = gmdate( 'Y-m-d', strtotime( $start . ' 12:00:00 UTC' ) + $i * 86400 );
	$z = mxst_zeilen( 1, $d, $dt );
	foreach ( $z['bl']['m'] as $row ) { if ( 'satz' === $row['typ'] && 'satz_m' === $row['id'] ) { $gesehen[ $i ] = $row['satz']; } }
}
pruefe( ( $wochen[0][3] ?? '' ) === ( $gesehen[0] ?? null ), 'Tag 1 der Woche: nicht der feste Wochensatz' );
pruefe( count( array_filter( $gesehen, function ( $s ) use ( $wochen ) { return '' !== $s && $s !== $wochen[0][3]; } ) ) >= 5, 'Persönliche Morgensätze erscheinen nicht an den anderen Tagen' );
pruefe( ! in_array( '', $gesehen, true ), 'Leerer Morgensatz' );

// 4. Plananpassung: wartet bis zum 5. Tag der Woche, wirkt dann genau einmal, ist wiederholbar ohne Aufaddieren
$f = $personen['buero_schlaf'];
list( , $d ) = neuer_nutzer( $f );
$start = $d['start_d']; // der Plan beginnt "heute" (festes Jetzt)
$wk = array( 'p' => array( 3, 2, 3, 1, 2 ) );
foreach ( $f['bereiche'] as $b ) { $wk[ 'r_' . $b ] = 6; }
$GLOBALS['MXT_NOW'] += 0; // Tag 1
mxt_call( 'wk', $wk );
$d = get_user_meta( 1, 'mxst', true );
pruefe( empty( $d['adapt_w'] ), 'Anpassung lief schon am ersten Tag der Woche' );
$vor_plan = json_encode( $d['plan'] );
$jetzt0 = $GLOBALS['MXT_NOW'];
$GLOBALS['MXT_NOW'] = $jetzt0 + 4 * 86400; // Tag 5
mxt_call( 'satz_n' ); // irgendeine Aktion lädt die Seite und holt die Anpassung nach
$d = get_user_meta( 1, 'mxst', true );
pruefe( 1 === (int) ( $d['adapt_w'] ?? 0 ), 'Anpassung wurde am 5. Tag nicht nachgeholt' );
$nach1 = json_encode( $d['plan'] );
$f1 = $d['ad']['faktor'] ?? null;
mxt_call( 'satz_n' );
$d = get_user_meta( 1, 'mxst', true );
pruefe( $nach1 === json_encode( $d['plan'] ), 'Anpassung läuft mehrfach und verändert den Plan' );
// Check später neu ausfüllen → gleiches Ergebnis (nichts addiert sich doppelt)
mxt_call( 'wk', $wk );
$d = get_user_meta( 1, 'mxst', true );
pruefe( $f1 === ( $d['ad']['faktor'] ?? null ), 'Erneutes Ausfüllen verschiebt den Faktor doppelt' );
pruefe( $nach1 === json_encode( $d['plan'] ), 'Erneutes Ausfüllen verändert den Plan' );
$GLOBALS['MXT_NOW'] = $jetzt0;

// 5. Tagesgrenzen: Zeitbudget (bewusst mit Überhang, siehe Entscheidung) wird nicht über das harte Limit hinaus gebaut
foreach ( $personen as $name => $f ) {
	list( , $d ) = neuer_nutzer( $f );
	$p = mxst_profil( $f );
	foreach ( $d['plan']['t'] as $w => $tage ) {
		$av = mxst_atem_vorschlag( $f, $w, 0, $p );
		foreach ( $tage as $tag => $bl ) {
			list( , $hart ) = mxst_tagesgrenzen( $p, $w, mxst_atem_tag_min( $av[ $tag ] ?? array() ) );
			$kern_min = 0.0;
			$sum = mxst_summe( $bl, $bib );
			// Geschütztes (Sätze, Powermoves, Kern, Vorlieben) darf überhängen; sonst nicht
			$geschuetzt = 0.0;
			foreach ( $bl as $l ) { foreach ( $l as $id ) {
				$k = 0 === strpos( $id, 'pm:' ) ? substr( $id, 3 ) : $id;
				if ( 0 === strpos( $id, 'pm:' ) || 0 === strpos( $id, 'satz_' ) || ( isset( $bib[ $k ] ) && in_array( $bib[ $k ][8], array( 'med', 'log' ), true ) ) ) { $geschuetzt += mxst_min( $id, $bib ); }
			} }
			pruefe( $sum <= max( $hart + 0.01, $geschuetzt + 25 ), "$name: Woche $w Tag $tag deutlich über dem Tageslimit ($sum Min)" );
		}
	}
}

// 6. Aktionen laufen ohne Fehler durch
list( , $d ) = neuer_nutzer( $personen['sport_nerven'] );
foreach ( array( 'pm' => array( 'v' => 1 ), 'mom' => array( 'v' => 6, 'b' => 'sonst' ), 'satz_n' => array(), 'heute' => array( 'v' => '0' ) ) as $do => $post ) {
	$r = mxt_call( $do, $post );
	pruefe( ! empty( $r['success'] ) && is_string( $r['data']['html'] ?? null ), "Aktion $do liefert keine Seite" );
}


// 6b. Nachladen: Seite bleibt klein, große Teile kommen erst auf Anfrage
list( $r, $d ) = neuer_nutzer( $personen['zwanzig_alles'] );
$h = $r['data']['html'];
pruefe( strlen( $h ) < 45000, 'Seite ist zu groß: ' . strlen( $h ) . ' Zeichen' );
pruefe( false !== strpos( $h, 'data-p="nv" data-lazy="1"' ) && false !== strpos( $h, 'data-p="sp" data-lazy="1"' ), 'Platzhalter für Werkzeugkasten/Mein Plan fehlen' );
foreach ( array( 'ue', 'dp_beruf', 'mxst-pw' ) as $alt ) { pruefe( false === strpos( $h, 'data-p="' . $alt . '"' ) && false === strpos( $h, 'id="' . $alt . '"' ), "Alte Ansicht $alt ist noch da" ); }
$r = mxt_call( 'panel', array( 'p' => 'nv' ) );
pruefe( false !== strpos( $r['data']['html'] ?? '', 'Werkzeugkasten' ) && strlen( $r['data']['html'] ) > 50000, 'Werkzeugkasten wird nicht nachgeladen' );
$r = mxt_call( 'panel', array( 'p' => 'sp' ) );
$sp = $r['data']['html'] ?? '';
pruefe( false !== strpos( $sp, 'Mein Plan' ) && false !== strpos( $sp, 'data-a="sf"' ) && false !== strpos( $sp, 'mxst-atw' ), 'Mein Plan ohne Filter oder Atem-Ansicht' );
pruefe( 4 === substr_count( $sp, 'class="mxst-spw"' ) + substr_count( $sp, 'class="mxst-spw" hidden' ), 'Mein Plan zeigt nicht 4 Wochen' );
$r = mxt_call( 'panel', array( 'p' => 'gibtesnicht' ) );
pruefe( '' === ( $r['data']['html'] ?? 'x' ), 'Unbekanntes Teil liefert Inhalt' );
$z = mxst_zeilen( 1, $d ); $key = '';
foreach ( $z['bl'] as $rows ) { foreach ( $rows as $row ) { if ( ! in_array( $row['typ'], array( 'pm', 'atem' ), true ) ) { $key = $row['key']; break 2; } } }
$r = mxt_call( 'done', array( 'k' => $key ) );
pruefe( array( 'sp' ) === ( $r['data']['inv'] ?? null ), 'Abhaken meldet "Mein Plan" nicht als veraltet' );
pruefe( strlen( $r['data']['html'] ) < 45000, 'Antwort auf Abhaken ist zu groß' );

// 7. Code-Qualität: keine Syntaxfehler in den Ruhepol-Dateien
foreach ( array( 'modules/100-stress.php', 'data/stress-bibliothek.php', 'data/stress-bereiche.php', 'data/stress-nerven.php', 'data/stress-koerper.php', 'data/stress-mini.php', 'data/stress-lebensmini.php' ) as $datei ) {
	exec( 'php -l ' . escapeshellarg( dirname( __DIR__ ) . '/' . $datei ) . ' 2>&1', $ausgabe, $code );
	pruefe( 0 === $code, "Syntaxfehler in $datei" );
}

// 7b. Die Seiten-Skripte (JavaScript) haben keine Syntaxfehler (nur wenn Node vorhanden ist)
exec( 'command -v node', $o_node, $c_node );
if ( 0 === $c_node ) {
	$js = preg_replace( '~^<script>|</script>$~', '', trim( mxst_js() ) );
	$tmp = tempnam( sys_get_temp_dir(), 'mxst' ) . '.js';
	file_put_contents( $tmp, $js );
	exec( 'node --check ' . escapeshellarg( $tmp ) . ' 2>&1', $o_js, $c_js );
	unlink( $tmp );
	pruefe( 0 === $c_js, 'JavaScript-Fehler: ' . implode( ' ', array_slice( (array) $o_js, 0, 3 ) ) );
}

// Vorschau für Mitglieder ohne Mentor Portal: Plan ohne KI, nur Vorschau und Notbremse, alles andere gesperrt
if ( ! function_exists( 'mxp_hat_zugang' ) ) { function mxp_hat_zugang( $k = '' ) { return ! empty( $GLOBALS['MXT_VOLL'] ); } }
if ( ! function_exists( 'apply_filters' ) ) { function apply_filters( $t, $v ) { return $v; } }
if ( ! function_exists( 'get_permalink' ) ) { function get_permalink( $i ) { return 'https://x/portal/'; } }
if ( ! function_exists( 'home_url' ) ) { function home_url( $p = '' ) { return 'https://x' . $p; } }
$GLOBALS['MXT_VOLL'] = false;
$fp = $personen['buero_schlaf'];
if ( $fp ) {
	list( $r0, $d0 ) = neuer_nutzer( $fp );
	pruefe( ! empty( $r0['success'] ), 'Vorschau: Plan konnte nicht erstellt werden' );
	pruefe( ! empty( $d0['vorschau'] ), 'Vorschau: Markierung fehlt' );
	$hv = (string) ( $r0['data']['html'] ?? '' );
	pruefe( false !== strpos( $hv, 'Ruhepol kaufen' ), 'Vorschau: Kaufen-Button fehlt' );
	pruefe( false !== strpos( $hv, 'Notbremse' ), 'Vorschau: Notbremse fehlt' );
	pruefe( false === strpos( $hv, 'data-a="done"' ), 'Vorschau: Abhaken darf nicht sichtbar sein' );
	foreach ( array( 'done', 'pm', 'panel', 'wk' ) as $aktion ) {
		$rx = mxt_call( $aktion, array( 'k' => 'm:x', 'p' => 'nv' ) );
		pruefe( empty( $rx['success'] ), 'Vorschau: Aktion ' . $aktion . ' darf ohne Mentor Portal nicht gehen' );
	}
	$GLOBALS['MXT_VOLL'] = true;
	$hf = mxst_inner( 1 );
	$d1 = get_user_meta( 1, 'mxst', true );
	pruefe( empty( $d1['vorschau'] ), 'Nach Kauf: Vorschau-Markierung bleibt stehen' );
	pruefe( false !== strpos( $hf, 'Woche 1 von 4' ), 'Nach Kauf: voller Plan fehlt' );
}

// 9. Neuer Check und Übungs-Bibliothek
$GLOBALS['MXT_VOLL'] = true;
$fk = $personen['buero_schlaf'] + array( 'ku_unruhe' => array( 'fast' ), 'ku_atem' => array( 'brust' ), 'ku_nacken' => array( 'steif' ), 'ku_kopf' => array( 'nebel', 'fokus', 'vergess', 'entscheid' ), 'ku_zucken' => array( 'gibtesnicht' ) );
list( $rk, $dk ) = neuer_nutzer( $fk );
pruefe( isset( $dk['wert'] ) && $dk['wert'] >= 5 && $dk['wert'] <= 98, 'Ruhepol-Wert fehlt oder liegt außerhalb von 5 bis 98' );
pruefe( array() === ( $dk['f']['ku_zucken'] ?? null ), 'Unbekannte Antwort einer Körper-Frage wurde gespeichert' );
pruefe( isset( mxst_tags( $dk['f'] )['alarm'] ) && isset( mxst_tags( $dk['f'] )['atem'] ), 'Körper-Fragen fließen nicht in den Plan ein' );
pruefe( false !== strpos( (string) $rk['data']['html'], 'Dein Ruhepol-Wert' ), 'Ruhepol-Wert wird nach dem Check nicht gezeigt' );
list( $r0k, $d0k ) = neuer_nutzer( $personen['buero_schlaf'] );
pruefe( ! isset( $d0k['wert'] ), 'Ohne Körper-Antworten darf es keinen Ruhepol-Wert geben' );
$fh = mxst_form_html();
foreach ( array_keys( mxsb_koerper_fragen() ) as $kk ) { pruefe( false !== strpos( $fh, 'data-k="' . $kk . '"' ), "Körper-Frage $kk fehlt im Check" ); }
foreach ( mxsb_koerper_fragen() as $kk => $kq ) { pruefe( array_keys( $kq[2] ) === array_keys( $kq[4] ) && isset( mxsb_koerper_max()[ $kk ] ), "Körper-Frage $kk: Punkte passen nicht zu den Antworten" ); }
$r = mxt_call( 'panel', array( 'p' => 'nv' ) );
$wz = (string) ( $r['data']['html'] ?? '' );
$anz = 0;
foreach ( $bib as $id => $x ) { if ( 'satz' !== $x[8] ) { $anz++; pruefe( 1 === substr_count( $wz, '<template data-id="' . $id . '">' ), "Bibliothek: Anleitung für $id fehlt oder ist doppelt" ); } }
preg_match_all( '~<section class="mxst-grp".*?</section>~s', $wz, $mg );
pruefe( $anz === substr_count( implode( '', $mg[0] ), 'class="mxst-uk' ), 'Bibliothek: nicht jede Übung steht genau einmal in einer Gruppe' );
pruefe( substr_count( $wz, 'class="mxst-row"' ) >= 10 && false !== strpos( $wz, 'data-a="bt"' ) && false !== strpos( $wz, 'class="mxst-su"' ) && false !== strpos( $wz, 'data-a="bf"' ), 'Bibliothek: Reihen, Suche oder Filter fehlen' );
foreach ( array( 'Arzt', 'Ärzt', 'Therap', 'Diagnos', 'Symptom', 'Patient' ) as $wort ) {
	pruefe( false === stripos( $fh . $wz . file_get_contents( dirname( __DIR__ ) . '/data/stress-koerper.php' ), $wort ), "Unerwünschtes Wort im Check oder in der Bibliothek: $wort" );
}

// 10. Tagesplan als Kacheln, Streak und "Gemacht" aus dem Werkzeugkasten
list( $rs, $ds ) = neuer_nutzer( $personen['zwanzig_alles'] );
$hs = (string) $rs['data']['html'];
pruefe( false !== strpos( $hs, 'class="mxst-card mxst-tg"' ) && substr_count( $hs, 'data-a="tx"' ) >= 3 && substr_count( $hs, 'data-a="tx"' ) === substr_count( $hs, '<template data-k="' ), 'Tagesplan: Kacheln oder Anleitungen fehlen' );
pruefe( 0 === mxst_streak( $ds ), 'Streak ist ohne Übung nicht 0' );
$r = mxt_call( 'frei', array( 'id' => 'n_seufzen' ) );
$ds = get_user_meta( 1, 'mxst', true );
pruefe( ! empty( $r['success'] ) && 1 === mxst_streak( $ds ) && false !== strpos( (string) $r['data']['html'], 'mxst-sk' ), 'Gemacht aus dem Werkzeugkasten zählt nicht für den Streak' );
mxt_call( 'frei', array( 'id' => 'gibtesnicht' ) );
$ds = get_user_meta( 1, 'mxst', true );
pruefe( array( 'n_seufzen' ) === array_values( (array) ( $ds['frei'][ mxst_heute() ] ?? array() ) ), 'Unbekannte Übung wurde als gemacht gespeichert' );
$g1 = gmdate( 'Y-m-d', strtotime( mxst_heute() . ' 12:00:00 UTC' ) - DAY_IN_SECONDS ); $g2 = gmdate( 'Y-m-d', strtotime( mxst_heute() . ' 12:00:00 UTC' ) - 2 * DAY_IN_SECONDS );
pruefe( 3 === mxst_streak( array( 'frei' => array( mxst_heute() => array( 'a' ) ), 'pm' => array( $g1 => 2 ), 'done' => array( $g2 => array( 'm:x' => 1 ) ) ) ), 'Streak zählt aufeinanderfolgende Tage falsch' );
pruefe( 1 === mxst_streak( array( 'pm' => array( $g1 => 1 ) ) ) && 0 === mxst_streak( array( 'pm' => array( $g2 => 1 ) ) ), 'Streak: leerer heutiger Tag oder Lücke falsch behandelt' );
$stx = mxst_statistik( array( 'frei' => array( $g2 => array( 'n_seufzen' ) ), 'pm' => array( $g1 => 2 ), 'done' => array( '2020-01-01' => array( 'm:n_fuesse' => 1 ), '2020-01-02' => array( 'm:atem:m' => 1 ), '2020-01-03' => array( 't:regel90' => 1 ) ) ) );
pruefe( 3 === $stx['best'] && 2 === $stx['n']['a'] && 2 === $stx['n']['b'] && 2 === $stx['n']['m'], 'Fortschritt: längste Serie oder Übungszahlen stimmen nicht' );
pruefe( false !== strpos( mxst_inner( 1 ), 'Längste Serie' ), 'Fortschritt: Serien-Karte fehlt' );

// Gast-Check (Produktseite): Ergebnis ohne Anmeldung, Weg endet beim Kauf
$bk = array_slice( array_keys( mxsb_bereiche() ), 0, 3 );
$kq = mxsb_koerper_fragen(); $kk = key( $kq ); $kv = array_key_first( $kq[ $kk ][4] );
$_POST = array( 'bereiche' => $bk, 'p' => array( 2, 3, 1, 2, 3 ), $kk => array( $kv ) );
$gr = mxst_f_lesen();
pruefe( ! is_wp_error( $gr ) && 5 === count( $gr[1] ), 'Gast-Check: Antworten werden nicht gelesen' );
$gh = mxst_gast_ergebnis( $gr[0], $gr[1] );
pruefe( false !== strpos( $gh, 'digistore24.com/product/575545' ) && false !== strpos( $gh, 'Ruhepol kaufen' ), 'Gast-Check: Kauf-Button fehlt' );
pruefe( false !== strpos( $gh, 'Ruhepol-Wert' ), 'Gast-Check: Ruhepol-Wert fehlt' );
$_POST = array( 'bereiche' => array( $bk[0] ), 'p' => array( 1, 1, 1, 1, 1 ) );
$g1 = mxst_f_lesen();
pruefe( ! is_wp_error( $g1 ) && 1 === count( $g1[0]['bereiche'] ), 'Check: ein einzelner Bereich wird nicht akzeptiert' );
$_POST = array( 'bereiche' => array(), 'p' => array( 1, 1, 1, 1, 1 ) );
pruefe( is_wp_error( mxst_f_lesen() ), 'Check: kein Bereich wurde akzeptiert' );
pruefe( false !== strpos( mxst_gast_html(), 'data-g="1"' ) && false !== strpos( mxst_gast_html(), 'mxst-form' ), 'Gast-Check: Formular fehlt' );
$_POST = array();


// Neuer Plan: jeder der 7 Bereiche steht an jedem Tag im Plan, in allen Zeitstufen, ohne doppelte Tage
$bkx = array_keys( mxsb_bereiche() );
$bibx = mxsb_bib();
foreach ( array( '10', '20', '30', '5' ) as $zx ) {
	$fx = array( 'bereiche' => array( $bkx[0] ), 'q6' => array( $zx ), 'r_' . $bkx[0] => 7, 'fo_' . $bkx[0] => array() );
	foreach ( mxst_fragen_alle() as $kx => $qx ) {
		if ( ! isset( $fx[ $kx ] ) ) {
			$fx[ $kx ] = array( array_key_first( $qx[2] ) );
		}
	}
	$fx['q6'] = array( $zx );
	$plx = mxst_plan_bauen( $fx, array( 2, 3, 1, 2, 3 ) );
	$fehlt = 0;
	$sig = array();
	$dist = array();
	foreach ( $plx['t'] as $wx => $tx ) {
		foreach ( $tx as $dx => $blx ) {
			$sa = array();
			$ids = array();
			foreach ( $blx as $lx ) {
				foreach ( (array) $lx as $idx ) {
					$ids[] = $idx;
					$dist[ $idx ] = 1;
					if ( isset( $bibx[ $idx ] ) ) {
						$sa[ $bibx[ $idx ][0] ] = 1;
					}
				}
			}
			foreach ( array( 'k', 'm', 'e', 's', 'r', 'n', 'h' ) as $sx ) {
				if ( empty( $sa[ $sx ] ) ) {
					$fehlt++;
				}
			}
			sort( $ids );
			$sig[ implode( ',', $ids ) ] = 1;
		}
	}
	pruefe( 0 === $fehlt, "Plan ($zx Min.): an jedem Tag steht jeder der 7 Bereiche ($fehlt Lücken)" );
	pruefe( count( $sig ) >= 27, "Plan ($zx Min.): fast jeder Tag ist anders (" . count( $sig ) . ' verschiedene)' );
	pruefe( count( $dist ) >= 100, "Plan ($zx Min.): genug verschiedene Übungen (" . count( $dist ) . ')' );
}
pruefe( ! isset( mxsb_bib()['q6'] ) && false === strpos( json_encode( mxst_fragen_alle() ), 'Etwa 5 Minuten' ), 'Check: die Option 5 Minuten gibt es nicht mehr' );
// Landkarte: keine einzelnen Übungsnamen im Gast-Ergebnis
$lk = mxst_gast_ergebnis( $fx, array( 2, 3, 1, 2, 3 ) );
pruefe( false !== strpos( $lk, 'Nervensystem · ' ) && false !== strpos( $lk, 'Nach Woche 1 spürst du' ) && false === strpos( $lk, 'Kniebeugen' ), 'Gast-Check: Landkarte statt Übungsliste' );

// Ein neuer Check löscht nichts: gemachte Übungen, Powermoves und Stress-Momente bleiben, der alte Durchgang wird abgelegt
list( , $d ) = neuer_nutzer( $personen['buero_schlaf'] );
$d['done'] = array( '2026-10-01' => array( 'm:x' => 1 ), '2026-10-02' => array( 'm:y' => 1 ) ); $d['pm'] = array( '2026-10-02' => 3 ); $d['frei'] = array( '2026-10-03' => array( 'z' ) ); $d['mom'] = array( array( time() - 86400, 7, '' ) );
$wert_alt = $d['wert'] ?? null; update_user_meta( 1, 'mxst', $d );
mxt_call( 'neu', array() ); $n = get_user_meta( 1, 'mxst', true );
pruefe( empty( $n['plan'] ) && 2 === count( (array) ( $n['done'] ?? array() ) ) && 3 === (int) ( $n['pm']['2026-10-02'] ?? 0 ) && ! empty( $n['frei']['2026-10-03'] ) && 1 === count( (array) ( $n['mom'] ?? array() ) ), 'Check wiederholen: gemachte Übungen, Powermoves, freie Übungen und Momente müssen bleiben' );
pruefe( 1 === count( (array) ( $n['frueher'] ?? array() ) ) && array_key_exists( 'wert', $n['frueher'][0] ) && $n['frueher'][0]['wert'] === ( null === $wert_alt ? null : (int) $wert_alt ) && ! empty( $n['frueher'][0]['bis'] ) && ! empty( $n['frueher'][0]['wk'] ), 'Check wiederholen: der alte Durchgang wird mit Wert, Ende und Wochen-Checks abgelegt' );
mxt_call( 'plan', mxt_post_aus_antworten( $personen['buero_schlaf'] ) ); $n = get_user_meta( 1, 'mxst', true );
pruefe( ! empty( $n['plan'] ) && 2 === count( (array) ( $n['done'] ?? array() ) ) && 3 === (int) ( $n['pm']['2026-10-02'] ?? 0 ) && 1 === count( (array) $n['frueher'] ), 'neuer Plan nach dem Check: nichts verloren, der alte Durchgang nur einmal abgelegt' );
$st = mxst_statistik( $n ); pruefe( array_sum( $st['n'] ) >= 6 && $st['best'] >= 3, 'Serien und „Übungen gemacht“ zählen die alten Tage weiter mit: ' . json_encode( $st ) );
pruefe( false !== strpos( mxst_fort_html( $n ), 'Frühere Durchgänge' ) && false !== strpos( mxst_fort_html( $n ), 'Gesamt-Stress' ), 'Fortschritt zeigt die früheren Durchgänge' );
// Auch ohne „Check wiederholen“ (direkt ein neuer Check über einen laufenden Plan) wird abgelegt statt gelöscht
mxt_call( 'plan', mxt_post_aus_antworten( $personen['buero_schlaf'] ) ); $n = get_user_meta( 1, 'mxst', true );
pruefe( 2 === count( (array) $n['frueher'] ) && 2 === count( (array) ( $n['done'] ?? array() ) ), 'neuer Check über einen laufenden Plan: abgelegt, nichts gelöscht' );

// Gesprochene Meditationen (1.475.0): 15 Stück, jede kurz und lang, drei frei; täglich im Plan, wenn Meditation gewählt ist
$gmm = mxsb_meditationen(); $frei = 0;
pruefe( 15 === count( $gmm ), '15 gesprochene Meditationen erwartet, es sind ' . count( $gmm ) );
foreach ( $gmm as $gid => $gx ) {
	$frei += empty( $gx['frei'] ) ? 0 : 1;
	pruefe( isset( $bib[ 'gm_' . $gid ] ) && 'gm' === $bib[ 'gm_' . $gid ][8], "Meditation $gid fehlt in der Bibliothek" );
	pruefe( $gx['l'] > $gx['k'], "Meditation $gid: lang muss länger sein als kurz" );
	foreach ( array( 'k', 'l' ) as $gv ) { $gf = dirname( __DIR__ ) . '/' . mxsb_gm_datei( $gid, $gv ); pruefe( file_exists( $gf ) && filesize( $gf ) > 50000, "Aufnahme fehlt: " . mxsb_gm_datei( $gid, $gv ) ); }
	foreach ( $gx['sit'] as $gr ) { pruefe( isset( mxsb_situationen()[ $gr ] ), "Meditation $gid: Reihe $gr gibt es nicht" ); }
	pruefe( ! preg_match( '/Arzt|Therap|Patient|Diagnos|Trauma/iu', $gx['titel'] . $gx['text'] ), "Meditation $gid: Text ohne Arzt- und Therapie-Wörter" );
}
pruefe( 3 === $frei, 'genau drei Meditationen sind frei' );
foreach ( $gmm as $gid => $gx ) { $bf = dirname( __DIR__ ) . '/img/ruhepol/u_gm_' . $gid . '.jpg'; pruefe( file_exists( $bf ) && filesize( $bf ) > 20000, "Kachelbild fehlt: u_gm_$gid.jpg" ); }
foreach ( array( 'koerperreise', 'klartraum' ) as $rb ) { pruefe( file_exists( dirname( __DIR__ ) . '/img/relax/' . $rb . '.jpg' ), "Kachelbild fehlt: img/relax/$rb.jpg" ); }
$dau = json_decode( (string) file_get_contents( dirname( __DIR__ ) . '/data/meditation/rp/dauer.json' ), true );
foreach ( $gmm as $gid => $gx ) { foreach ( array( 'k', 'l' ) as $gv ) { pruefe( abs( (float) ( $dau[ $gid ][ $gv ]['sek'] ?? 0 ) - 60 * $gx[ $gv ] ) <= 5, "Aufnahme $gid ($gv) dauert nicht " . $gx[ $gv ] . ' Minuten' ); } }
foreach ( $personen as $name => $f ) {
	list( $r, $d ) = neuer_nutzer( $f ); $mit = in_array( 'meditation', (array) ( $f['q7'] ?? array() ), true ); $alle = array(); $okt = true;
	foreach ( plan_ids( $d['plan'] ) as $w => $tage ) { foreach ( $tage as $tag => $ids ) { $g = array_values( array_filter( $ids, function ( $i ) { return 0 === strpos( $i, 'gm_' ); } ) ); if ( count( $g ) !== ( $mit ? 1 : 0 ) ) { $okt = false; } foreach ( $g as $i ) { $alle[ $i ] = 1; } } }
	pruefe( $okt, "$name: " . ( $mit ? 'jeden Tag genau eine gesprochene Meditation' : 'ohne Vorliebe Meditation keine gesprochene Meditation im Plan' ) );
	if ( $mit ) { pruefe( 15 === count( $alle ), "$name: in 4 Wochen kommen alle 15 Meditationen vor, es sind " . count( $alle ) ); }
}
// Zu Ende gehört: im Plan abgehakt; nicht im Plan: zählt als freie Übung; die stille Meditation bleibt offen
list( $r, $d ) = neuer_nutzer( $personen['buero_schlaf'] ); $z = mxst_zeilen( 1, $d ); $gk = ''; $gi = '';
foreach ( $z['bl'] as $l ) { foreach ( $l as $zr ) { if ( 'gm' === $zr['typ'] ) { $gk = $zr['key']; $gi = substr( $zr['id'], 3 ); pruefe( ! $zr['ok'], 'Meditation ist am Anfang offen' ); } } }
pruefe( '' !== $gk, 'heute steht eine gesprochene Meditation im Plan' );
$r = mxt_call( 'gm', array( 'id' => $gi, 'v' => 'l', 'k' => $gk ) ); $d = get_user_meta( 1, 'mxst', true ); $z2 = mxst_zeilen( 1, $d );
pruefe( ! empty( $r['success'] ) && $z2['ist'] === $z['ist'] + 1 && ! empty( $d['done'][ mxst_heute() ][ $gk ] ), 'Meditation zu Ende gehört: im Plan abgehakt' );
mxt_call( 'gm', array( 'id' => $gi, 'v' => 'k', 'k' => $gk ) ); $d = get_user_meta( 1, 'mxst', true ); pruefe( ! empty( $d['done'][ mxst_heute() ][ $gk ] ), 'zweimal hören nimmt den Haken nicht wieder weg' );
$and = 'gm_' . $gi === 'gm_erden' ? 'weite' : 'erden'; mxt_call( 'gm', array( 'id' => $and, 'v' => 'k', 'k' => '' ) ); $d = get_user_meta( 1, 'mxst', true );
pruefe( in_array( 'gm_' . $and, (array) ( $d['frei'][ mxst_heute() ] ?? array() ), true ), 'Meditation außerhalb des Plans zählt als freie Übung' );
$r = mxt_call( 'gm', array( 'id' => 'gibtsnicht' ) ); pruefe( ! empty( $r['success'] ), 'unbekannte Meditation: kein Fehler, nichts passiert' );
// Anzeige: Tagesfenster und Werkzeugkasten spielen ab, kurz und lang wählbar
$th = mxst_tag_html( $z2, $d, 'm' );
pruefe( false !== strpos( $th, '🎧 Meditation' ) && 1 === substr_count( $th, 'class="mxst-au"' ) && false !== strpos( $th, 'data-a="gv" data-v="l"' ), 'Dein Tag: eigene Gruppe Meditation mit Abspielen und Auswahl kurz/lang' );
$wz = mxst_wz_html( $d );
pruefe( 15 === substr_count( $wz, 'class="mxst-au"' ) && 15 === preg_match_all( '/<template data-id="gm_[a-z]+"><p class="mxst-gt">/', $wz ), 'Werkzeugkasten: 15 Meditationen zum Abspielen' );
pruefe( 1 === preg_match( '/<section class="mxst-row" data-r="medi">.*?data-id="gm_hier"/s', $wz ) && 1 === preg_match( '/<section class="mxst-row" data-r="schlaf">.*?data-id="gm_schlaf"/s', $wz ) && false === strpos( $wz, 'data-f="gm"' ), 'Werkzeugkasten: Meditationen stehen in ihren Reihen, ohne zusätzlichen Filterknopf' );
// Plan von vor 1.475.0: die tägliche Meditation wird ergänzt, bei allen anderen bleibt der Plan, wie er ist
foreach ( array( 'buero_schlaf' => true, 'mutter_energie' => in_array( 'meditation', (array) ( $personen['mutter_energie']['q7'] ?? array() ), true ) ) as $name => $mit ) {
	list( $r, $d ) = neuer_nutzer( $personen[ $name ] ); unset( $d['plan']['gm'] ); $vor = 0;
	foreach ( $d['plan']['t'] as $w => $tage ) { foreach ( $tage as $tag => $bl ) { foreach ( $bl as $b => $l ) { $d['plan']['t'][ $w ][ $tag ][ $b ] = array_values( array_filter( $l, function ( $i ) { return 0 !== strpos( $i, 'gm_' ); } ) ); $vor += count( $d['plan']['t'][ $w ][ $tag ][ $b ] ); } } }
	$d = mxst_nachziehen( 1, $d ); $nach = 0; foreach ( plan_ids( $d['plan'] ) as $tage ) { foreach ( $tage as $ids ) { $nach += count( $ids ); } }
	pruefe( ! empty( $d['plan']['gm'] ) && $nach === $vor + ( $mit ? 28 : 0 ), "$name: alter Plan " . ( $mit ? 'bekommt 28 Meditationen dazu' : 'bleibt unverändert' ) . " ($vor, $nach)" );
}

if ( $fehler ) {
	echo count( $fehler ) . " von $zahl Prüfungen fehlgeschlagen:\n - " . implode( "\n - ", array_unique( $fehler ) ) . "\n";
	exit( 1 );
}
echo "ALLES OK ($zahl Prüfungen)\n";
