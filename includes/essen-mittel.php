<?php
/**
 * Logbuch „Essen & Mittel“: Ernährung und Mittel in einem Bereich, bedient wie eine App.
 * Oben die Tagesübersicht (rechnet beim Tippen mit), darunter je Tageszeit eine Karte mit Lebensmitteln und Mitteln.
 * Jede Änderung wird von selbst gespeichert (wp_ajax_mxes_save). Feldnamen und gespeicherte Daten bleiben wie bisher
 * (ern_m, mi_z, mi_n, mi_inh), das Speichern des ganzen Tages funktioniert unverändert.
 * Gestaltung und Skript kommen über den Lader der Nährwerte (includes/naehrwerte.php).
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

// Welche Mahlzeit gehört zu welcher Tageszeit (Schlüssel aus mxtb_zeiten() => Mahlzeit-Nummer)
function mxes_mahl_zeit() { return array( 'frueh' => 0, 'mittag' => 1, 'abendbrot' => 2 ); }
function mxes_symbole() { return array( 'vorfrueh' => '🌄', 'frueh' => '🌅', 'zw1' => '☕', 'mittag' => '☀️', 'zw2' => '🍎', 'abendbrot' => '🌇', 'abends' => '🌙', 'nacht' => '😴' ); }
function mxes_zahl( $v ) { $v = round( (float) $v, 2 ); return rtrim( rtrim( number_format( $v, 2, ',', '' ), '0' ), ',' ); }

// Eine Mahlzeit: Lebensmittel mit Menge, darunter zugeklappt Stichworte, Reaktion und eigene Nährwerte
function mxes_meal( $j, $k, $x, $tags, $rl, $weg = false ) {
	$x += array( 'tx' => '', 't' => array(), 'r' => array(), 'kc' => '', 'kh' => '', 'ep' => '', 'fe' => '', 'z' => '' );
	$p = 'ml[' . $j . ']';
	$z = in_array( $x['z'], array( 'morgen', 'mittag', 'abend' ), true ) ? $x['z'] : '';

	return '<div class="mxes-ml">' . ( $weg ? '<button type="button" class="mxes-mlx" aria-label="Snack entfernen">×</button>' : '' )
		. '<input type="hidden" name="' . esc_attr( $p ) . '[k]" value="' . (int) $k . '"><input type="hidden" name="' . esc_attr( $p ) . '[z]" value="' . esc_attr( $z ) . '">'
		. mxlm_block_html( $p, $x, mxlm_vorlagen() )
		. '<details class="mxes-mehr"><summary>Stichworte, Reaktion, eigene Werte</summary>'
		. '<p class="mxes-ml-t">Stichworte</p>' . mxtb_chips_html( $p . '[t]', $tags, $x['t'] ) . mxtb_anderes_html( $p . '[an]' )
		. '<p class="mxes-ml-t">Wie hat mein Körper reagiert?</p>' . mxtb_dd_html( $p . '[r]', $rl, $x['r'], $p . '[ran]', 'ern_reakt' )
		. '<p class="mxes-ml-t">Nährwerte selbst eintragen</p><div class="mxtb-nw">' . mxtb_num_feld( $p . '[kc]', 'kcal', $x['kc'], '' ) . mxtb_num_feld( $p . '[kh]', 'Kohlenhydrate (g)', $x['kh'], '' )
		. mxtb_num_feld( $p . '[ep]', 'Eiweiß (g)', $x['ep'], '' ) . mxtb_num_feld( $p . '[fe]', 'Fett (g)', $x['fe'], '' ) . '</div></details></div>';
}

// Ein Mittel als Knopf: antippen = genommen, dann mit Minus und Plus die Anzahl
function mxes_pille( $zk, $i, $n, $v, $hat ) {
	$on = $v > 0;
	$dis = $on ? '' : ' disabled';
	$b = 'mzn[' . $zk . '][' . $i . ']';

	return '<div class="mxes-p' . ( $on ? ' on' : '' ) . ( $hat ? ' hat' : '' ) . '" data-n="' . esc_attr( $n ) . '" data-v="' . esc_attr( (string) ( $on ? $v : 0 ) ) . '">'
		. '<button type="button" class="mxes-pn"><b>' . esc_html( $n ) . '</b><small class="mxes-pi"></small></button><span class="mxes-pz"><button type="button" class="mxes-pm" aria-label="Eins weniger">−</button><b class="mxes-pv">' . esc_html( mxes_zahl( $on ? $v : 1 ) )
		. '</b><button type="button" class="mxes-pp" aria-label="Eins mehr">＋</button></span>'
		. '<input type="hidden" name="mz[' . esc_attr( $zk ) . '][]" value="' . esc_attr( $n ) . '"' . $dis . '><input type="hidden" name="' . esc_attr( $b ) . '[n]" value="' . esc_attr( $n ) . '"' . $dis
		. '><input type="hidden" name="' . esc_attr( $b ) . '[v]" value="' . esc_attr( (string) ( $on ? $v : 1 ) ) . '"' . $dis . '></div>';
}
// Supplemente (neu): jedes Supplement steht einmal in der Liste, die Anzahl wird auf fünf Tageszeiten verteilt
function mxes_zeiten5() { return array( 'frueh' => 'Morgens', 'mittag' => 'Mittags', 'abends' => 'Abends', 'zw1' => 'Zwischen&shy;durch', 'nacht' => 'Nachts' ); }
function mxes_zeit5( $zk ) { $m = array( 'vorfrueh' => 'frueh', 'zw2' => 'zw1', 'abendbrot' => 'abends' ); return $m[ $zk ] ?? $zk; }
function mxes_sup_namen( $f, $s ) {
	$l = mxtb_liste( 'mi_tags', array(), $s );
	if ( ! isset( $s['l']['mi_tags'] ) ) { foreach ( (array) ( $s['mzl'] ?? array() ) as $x ) { $l = array_merge( $l, (array) $x ); } } // alte Listen je Zeit einmalig zusammenführen
	foreach ( (array) ( $f['mi_z'] ?? array() ) as $x ) { $l = array_merge( $l, (array) $x ); }
	return array_slice( array_values( array_unique( array_filter( array_map( 'strval', $l ), 'strlen' ) ) ), 0, 60 );
}
function mxes_sup_zeile( $i, $n, $anz, $hat ) {
	$tot = array_sum( $anz ); $b = 'sup[' . $i . ']'; $z = '';
	foreach ( mxes_zeiten5() as $zk => $nm ) {
		$v = (float) ( $anz[ $zk ] ?? 0 );
		$z .= '<span class="mxes-z' . ( $v > 0 ? ' on' : '' ) . ( fmod( $v, 1 ) ? ' kom' : '' ) . '" data-k="' . $zk . '" data-v="' . esc_attr( (string) $v ) . '"><small>' . $nm . '</small><span><button type="button" class="mxes-zm" aria-label="Eins weniger">−</button><b>' . esc_html( mxes_zahl( $v ) ) . '</b><button type="button" class="mxes-zp" aria-label="Eins mehr">+</button></span>'
			. '<input type="hidden" name="' . esc_attr( $b . '[' . $zk . ']' ) . '" value="' . esc_attr( (string) $v ) . '"></span>';
	}
	return '<div class="mxes-p mxes-s' . ( $tot > 0 ? ' on' : '' ) . ( $hat ? ' hat' : '' ) . '" data-n="' . esc_attr( $n ) . '" data-v="' . esc_attr( (string) $tot ) . '">'
		. '<button type="button" class="mxes-pn"><b>' . esc_html( $n ) . '</b><small class="mxes-pi"></small><i aria-hidden="true">✏️</i></button><div class="mxes-zr">' . $z . '</div><input type="hidden" name="' . esc_attr( $b . '[n]' ) . '" value="' . esc_attr( $n ) . '"></div>';
}
// Letzter früherer Tag mit Supplementen (höchstens 60 Tage zurück): array( Datum, array( Name => array( Zeit => Anzahl ) ) ) oder null
function mxes_sup_vortag( $d ) {
	if ( '' === (string) $d || ! function_exists( 'mxtb_eintraege' ) ) { return null; }
	$e = mxtb_eintraege(); krsort( $e ); $ab = gmdate( 'Y-m-d', strtotime( $d . ' 12:00:00 UTC' ) - 60 * DAY_IN_SECONDS );
	foreach ( $e as $t => $x ) {
		$t = (string) $t; if ( $t >= $d ) { continue; } if ( $t < $ab ) { break; }
		$mz = isset( $x['f']['mi_z'] ) && is_array( $x['f']['mi_z'] ) ? $x['f']['mi_z'] : array(); $w = array();
		foreach ( $mz as $zk => $l ) { $k5 = mxes_zeit5( $zk ); foreach ( (array) $l as $n ) { $n = (string) $n; $w[ $n ][ $k5 ] = ( $w[ $n ][ $k5 ] ?? 0 ) + (float) ( $x['f']['mi_n'][ $zk ][ $n ] ?? 1 ); } }
		if ( $w ) { return array( $t, $w ); }
	}
	return null;
}
function mxes_sup( $f, $s, $d = '' ) {
	$inh = isset( $s['mi_inh'] ) && is_array( $s['mi_inh'] ) ? $s['mi_inh'] : array(); $h = ''; $i = 0;
	foreach ( mxes_sup_namen( $f, $s ) as $n ) {
		$anz = array();
		foreach ( (array) ( $f['mi_z'] ?? array() ) as $zk => $l ) { if ( in_array( $n, (array) $l, true ) ) { $k5 = mxes_zeit5( $zk ); $anz[ $k5 ] = ( $anz[ $k5 ] ?? 0 ) + (float) ( $f['mi_n'][ $zk ][ $n ] ?? 1 ); } }
		$h .= mxes_sup_zeile( $i++, $n, $anz, ! empty( $inh[ $n ] ) );
	}
	$vt = mxes_sup_vortag( $d ); $vb = '';
	if ( $vt ) {
		$gestern = gmdate( 'Y-m-d', strtotime( $d . ' 12:00:00 UTC' ) - DAY_IN_SECONDS ) === $vt[0]; $q = explode( '-', $vt[0] );
		$vb = '<button type="button" class="mxes-vt" data-v="' . esc_attr( wp_json_encode( $vt[1] ) ) . '">↻ ' . ( $gestern ? 'Vom Vortag übernehmen' : 'Vom ' . (int) $q[2] . '.' . (int) $q[1] . '. übernehmen' ) . '</button>';
	}
	return '<div class="mxes-c mxes-sup"><div class="mxes-ch"><span class="ic">💊</span><b>Meine Supplemente</b><small class="mxes-cs"></small></div>'
		. '<p class="mxk-small mxes-sh0">Einmal anlegen, dann nur noch die Anzahl verteilen. Tippe auf den Namen für die Menge pro Kapsel.</p>' . $vb
		. '<div class="mxes-mi"><div class="mxes-pl">' . $h . '<button type="button" class="mxes-neu">＋ Neues Supplement</button></div></div>'
		. '<template class="mxes-supt">' . mxes_sup_zeile( '__I__', '__N__', array(), false ) . '</template><input type="hidden" name="sup_da" value="1"></div>';
}
// Speichern der neuen Liste: Namen = meine Liste, Anzahl je Tageszeit = Eintrag des Tages
function mxes_sup_speichern( &$x, &$s ) {
	$mz = array(); $mn = array(); $namen = array();
	foreach ( array_slice( (array) ( $_POST['sup'] ?? array() ), 0, 60 ) as $r ) {
		if ( ! is_array( $r ) ) { continue; }
		$n = mb_substr( trim( sanitize_text_field( wp_unslash( (string) ( $r['n'] ?? '' ) ) ) ), 0, 40 );
		if ( '' === $n || in_array( $n, $namen, true ) ) { continue; }
		$namen[] = $n;
		foreach ( array_keys( mxes_zeiten5() ) as $zk ) {
			$v = str_replace( ',', '.', (string) wp_unslash( $r[ $zk ] ?? '0' ) ); $v = is_numeric( $v ) ? round( max( 0, min( 50, (float) $v ) ), 2 ) : 0;
			if ( $v > 0 ) { $mz[ $zk ][] = $n; if ( 1.0 !== (float) $v ) { $mn[ $zk ][ $n ] = $v; } }
		}
	}
	unset( $x['f']['mi_z'], $x['f']['mi_tags'], $x['f']['mi_n'] );
	if ( $mz ) { $alle = array(); foreach ( $mz as $l ) { $alle = array_merge( $alle, $l ); } $x['f']['mi_z'] = $mz; $x['f']['mi_tags'] = array_values( array_unique( $alle ) ); if ( $mn ) { $x['f']['mi_n'] = $mn; } }
	if ( ! isset( $s['l'] ) || ! is_array( $s['l'] ) ) { $s['l'] = array(); }
	$s['l']['mi_tags'] = $namen;
}
function mxes_mittel( $zk, $f, $s ) {
	$sel = isset( $f['mi_z'][ $zk ] ) && is_array( $f['mi_z'][ $zk ] ) ? $f['mi_z'][ $zk ] : array();
	$liste = array_values( array_unique( array_filter( array_map( 'strval', array_merge( mxtb_mittel_liste( $zk, $s ), $sel ) ), 'strlen' ) ) );
	$inh = isset( $s['mi_inh'] ) && is_array( $s['mi_inh'] ) ? $s['mi_inh'] : array();
	$h = '';
	foreach ( $liste as $i => $n ) {
		$v = in_array( $n, $sel, true ) ? (float) ( $f['mi_n'][ $zk ][ $n ] ?? 1 ) : 0;
		$h .= mxes_pille( $zk, $i, $n, $v, ! empty( $inh[ $n ] ) );
	}

	return '<div class="mxes-mi" data-k="' . esc_attr( $zk ) . '"><div class="mxes-mh"><b>💊 Supplemente</b>' . ( $liste ? '<button type="button" class="mxes-all">alle</button>' : '' ) . '</div><div class="mxes-pl">' . $h
		. '<button type="button" class="mxes-neu">＋ Neu</button></div><input type="hidden" class="mxes-an" name="mz_an[' . esc_attr( $zk ) . ']" value=""></div>';
}

// Mein Bedarf als kurze Übersicht
function mxes_bedarf_text( $b ) {
	$w = $b['w']; $z = function ( $v ) { return number_format( (float) $v, 0, ',', '.' ); };
	return '<p class="mxes-bt1">Dein Tagesziel</p><div class="mxes-bz"><span><b>' . $z( $w['en'] ) . '</b><small>kcal</small></span><span><b>' . $z( $w['pr'] ) . ' g</b><small>Eiweiß</small></span><span><b>max. '
		. $z( $w['kh'] ) . ' g</b><small>Kohlenhydrate netto</small></span><span><b>' . $z( $w['ft'] ) . ' g</b><small>Fett</small></span></div><p class="mxk-small" style="margin:8px 0 0;white-space:pre-line">' . esc_html( mxlm_bedarf_hinweis( $b ) ) . '</p>';
}

// Was zugeklappt unter jeder Zeile von „Mein Bedarf“ steht
function mxes_kurz( $s ) {
	$bd = mxlm_bd( $s ); $b = mxlm_bedarf( $s ); $z = function ( $v ) { return rtrim( rtrim( number_format( (float) $v, 1, ',', '' ), '0' ), ',' ); };
	$ich = array_filter( array( 'w' === $bd['g'] ? 'Frau' : ( 'm' === $bd['g'] ? 'Mann' : '' ), $bd['alter'] ? $bd['alter'] . ' Jahre' : '', $bd['kg'] ? $z( $bd['kg'] ) . ' kg' : '', $bd['cm'] ? $bd['cm'] . ' cm' : '' ) );
	$all = array( trim( explode( '(', explode( ',', mxlm_aktiv()[ $bd['akt'] ][0] )[0] )[0] ), 'ab' === $bd['zl'] ? 'Abnehmen' : ( 'auf' === $bd['zl'] ? 'Aufbauen' : 'Gewicht halten' ) );
	foreach ( mxlm_alltag() as $k => $x ) { if ( $bd[ $k ] ) { $all[] = trim( explode( ' ', str_replace( ',', '', $x[0] ) )[0] ) . ': ' . $x[1][ $bd[ $k ] ]; } }
	$o = array( 'ich' => $ich ? implode( ' · ', $ich ) : 'Noch nichts eingetragen', 'all' => implode( ' · ', $all ),
		'fein' => 'Eiweiß ' . $z( $b['fk'] ) . ' g je kg' . ( $bd['pk'] ? ' (eigener Wert)' : '' ) . ' · Spielraum ' . (int) $bd['ks'] . ' %' );
	return function_exists( 'mxep_pref_kurz' ) ? $o + mxep_pref_kurz( $s ) : $o;
}
// Was der Alltag am Minimum verändert hat, als kurze Zeile
function mxes_anp_html( $b ) {
	if ( empty( $b['anp'] ) ) { return ''; }
	$st = mxlm_stoffe(); $t = array(); $z = function ( $v ) { return rtrim( rtrim( number_format( (float) $v, 1, ',', '.' ), '0' ), ',' ); };
	foreach ( $b['anp'] as $k => $v ) { $t[] = esc_html( $st[ $k ][0] . ' ' . $z( $v[0] ) . ' → ' . $z( $v[1] ) . ' ' . $st[ $k ][1] ); }
	return '<p class="mxk-small"><b>Dein Wert, angepasst an deinen Alltag:</b> ' . implode( ', ', $t ) . '.</p>';
}
// Reiter „Mein Bedarf“: Tagesziel oben, darunter Zeilen zum Aufklappen. Speichert von selbst.
function mxes_ich_html( $s ) {
	$bd = mxlm_bd( $s ); $bw = mxlm_bedarf( $s ); $kz = mxes_kurz( $s ); $frau = 'w' === $bd['g'];
	$opt = function ( $l, $akt ) { $o = ''; foreach ( $l as $k => $t ) { $o .= '<option value="' . esc_attr( (string) $k ) . '"' . ( (string) $k === (string) $akt ? ' selected' : '' ) . '>' . esc_html( $t ) . '</option>'; } return $o; };
	$akt = array(); foreach ( mxlm_aktiv() as $k => $l ) { $akt[ $k ] = $l[0]; }
	$nf = $frau ? '' : ' hidden';
	$ich = '<div class="mxes-bf"><label><span>Geschlecht</span><select class="mxes-bg">' . $opt( array( '' => 'Bitte wählen', 'w' => 'Frau', 'm' => 'Mann' ), $bd['g'] ) . '</select></label>'
		. '<label><span>Alter</span><input type="number" inputmode="numeric" min="14" max="110" class="mxes-ba" value="' . esc_attr( $bd['alter'] ? (string) $bd['alter'] : '' ) . '" placeholder="Jahre"></label>'
		. '<label><span>Gewicht</span><input type="number" inputmode="decimal" min="30" max="300" step="0.1" class="mxes-bk" value="' . esc_attr( $bd['kg'] ? (string) $bd['kg'] : '' ) . '" placeholder="kg"></label>'
		. '<label><span>Größe</span><input type="number" inputmode="numeric" min="120" max="230" class="mxes-bc" value="' . esc_attr( $bd['cm'] ? (string) $bd['cm'] : '' ) . '" placeholder="cm"></label>'
		. '<label class="mxes-nf"' . $nf . '><span>Wechseljahre</span><select class="mxes-bw">' . $opt( array( 0 => 'Nein', 1 => 'Ja, oder danach' ), (int) $bd['wj'] ) . '</select></label>'
		. '<label class="mxes-nf"' . $nf . '><span>Schwanger, Stillzeit</span><select class="mxes-bp">' . $opt( array( '' => 'Nein', 'sw' => 'Ja' ), $bd['pf'] ) . '</select></label>'
		. ( function_exists( 'mxep_pref_html' ) ? '' : '<label class="b"><span>Ernährungsform</span><select class="mxes-bo">' . $opt( mxlm_formen(), $bd['form'] ) . '</select></label>' ) . '</div>';
	$all = '<div class="mxes-bf"><label class="b"><span>Bewegung</span><select class="mxes-bt">' . $opt( $akt, (int) $bd['akt'] ) . '</select></label>'
		. '<label class="b"><span>Ziel</span><select class="mxes-bl">' . $opt( array( '' => 'Gewicht halten', 'ab' => 'Abnehmen (20 % weniger Energie)', 'auf' => 'Aufbauen (10 % mehr Energie)' ), $bd['zl'] ) . '</select></label>';
	foreach ( mxlm_alltag() as $k => $x ) { $all .= '<label><span>' . esc_html( $x[0] ) . '</span><select class="mxes-a" data-k="' . esc_attr( $k ) . '">' . $opt( $x[1], (int) $bd[ $k ] ) . '</select></label>'; }
	$all .= '</div><p class="mxk-small mxes-ah">Stress, Schwitzen, Kaffee und Alkohol verbrauchen nach Dr. Berg mehr von einzelnen Stoffen, Sonne bringt Vitamin D. Deine Antworten passen dort dein Minimum an.</p><div class="mxes-anp">' . mxes_anp_html( $bw ) . '</div>';
	$fein = '<div class="mxes-bf"><label class="b"><span>Eiweiß: eigener Wert (g je kg)</span><input type="number" inputmode="decimal" min="0.8" max="3" step="0.1" class="mxes-bq" value="' . esc_attr( $bd['pk'] ? (string) $bd['pk'] : '' ) . '" placeholder="leer = nach Dr. Berg"></label>'
		. '<label class="b"><span>Eiweiß höchstens</span><select class="mxes-bh">' . $opt( array( 0 => 'Optimum +10 % (Standard)', 1 => 'Genau das Optimum', 2 => 'Wächst mit dem Kalorien-Spielraum' ), (int) $bd['eh'] ) . '</select></label>'
		. '<label class="b"><span>Kalorien-Spielraum im Wochenplan</span><select class="mxes-bk2">' . $opt( array( 0 => 'Genau beim Ziel (kein Spielraum)', 10 => 'Bis 10 % mehr', 20 => 'Bis 20 % mehr', 30 => 'Bis 30 % mehr', 50 => 'Bis 50 % mehr (Standard)' ), (int) $bd['ks'] ) . '</select></label></div>'
		. '<p class="mxk-small mxes-ah">Mit Spielraum darf der Wochenplan mehr Kalorien und entsprechend mehr Eiweiß einplanen, wenn dadurch mehr Stoffe gedeckt werden.</p>';
	return '<div class="mxes-c mxes-ich"><div class="mxes-bd"><div class="mxes-ch"><span class="ic">⚙️</span><b>Mein Bedarf</b><small class="mxes-bm" aria-live="polite">Speichert von selbst</small></div>'
		. '<div class="mxes-be">' . mxes_bedarf_text( $bw ) . '</div>'
		. ( function_exists( 'mxep_ki_zeile' ) ? mxep_ki_zeile() : '' ) . mxlm_zeile( 'ich', '👤', 'Über mich', $kz['ich'], $ich ) . mxlm_zeile( 'all', '🏃', 'Alltag und Ziel', $kz['all'], $all )
		. '</div>' . ( function_exists( 'mxep_pref_html' ) ? mxep_pref_html( $s ) : '' ) . '<div class="mxes-bd">' . mxlm_zeile( 'fein', '🎚️', 'Feinheiten', $kz['fein'], $fein ) . '</div></div>'; // die Reihenfolge hier ist die sichtbare (keine Umsortierung per CSS, sonst springt die Seite beim Aufklappen)
}

// Der ganze Bereich
function mxes_html( $f, $s, $d ) {
	$ern = mxtb_ein( 'ernaehrung', $s );
	$mit = mxtb_ein( 'mittel', $s );
	$def = mxtb_bausteine()['ernaehrung'][3];
	$tags = mxtb_liste( 'ern_tags', $def['ern_tags'][2], $s );
	$rl = mxtb_liste( 'ern_reakt', $def['ern_reakt'][2] );
	$nach = array();
	foreach ( (array) ( $f['ern_m'] ?? array() ) as $i => $z ) {
		if ( ! is_array( $z ) ) { continue; }
		$nach[ max( 0, min( 3, isset( $z['k'] ) ? (int) $z['k'] : (int) $i ) ) ][] = $z;
	}
	$st = mxlm_stoffe_fuer( $s ); $bd = mxlm_bd( $s ); $bw0 = mxlm_bedarf( $s );
	// Gestaltung gleich mitliefern: Skript und Daten kommen über den Lader nach, ohne Gestaltung wäre der Ring kurz als großer schwarzer Kreis zu sehen
	$o = mxlm_css() . mxes_css() . ( function_exists( 'mxep_css' ) ? mxep_css() : '' ) . mxlm_kopf_html() . '<div class="mxes" data-d="' . esc_attr( $d ) . '">';
	if ( $ern ) {
		$o .= '<div class="mxes-top"><div class="mxes-ring" data-b="' . esc_attr( (string) $st['en'][2] ) . '"><svg viewBox="0 0 120 120" width="108" height="108" aria-hidden="true"><circle class="bg" cx="60" cy="60" r="52" fill="none"/><circle class="fg" cx="60" cy="60" r="52" fill="none" stroke-dasharray="326.7" stroke-dashoffset="326.7"/></svg>'
			. '<div><b class="mxes-kc">0</b><small class="mxes-kb">von ' . esc_html( number_format( (float) $st['en'][2], 0, ',', '.' ) ) . ' kcal</small></div></div><div class="mxes-mk">';
		foreach ( array( 'pr' => 'Eiweiß', 'kh' => 'Kohlenhydrate', 'ft' => 'Fett' ) as $k => $l ) {
			$o .= '<div data-k="' . $k . '" data-b="' . esc_attr( (string) $bw0['w'][ $k ] ) . '"' . ( 'kh' === $k ? ' data-m="1"' : '' ) . '><span>' . esc_html( $l ) . '</span><b>0 g</b><i><u></u></i></div>';
		}
		$o .= '<p class="mxes-fu"><button type="button" class="mxes-bdb">⚙ Mein Bedarf: <em>' . esc_html( strtok( mxlm_formen()[ $bd['form'] ], ' ' ) === 'Low' ? 'Low Carb' : strtok( mxlm_formen()[ $bd['form'] ], ' ' ) ) . '</em></button><span class="mxes-st" aria-live="polite">Speichert von selbst</span></p></div></div>'; // der Hinweis „Gerechnet für …“ steht im Reiter Nährwerte
	} else {
		$o .= '<p class="mxes-st mxes-st2" aria-live="polite">Speichert von selbst</p>';
	}
	$j = 0;
	$sym = mxes_symbole();
	$mzk = mxes_mahl_zeit();
	$ml = ''; $su = '';
	$karte = function ( $zk, $ic, $nm, $b ) { return '<div class="mxes-c" data-zk="' . esc_attr( $zk ) . '"><div class="mxes-ch"><span class="ic">' . $ic . '</span><b>' . esc_html( $nm ) . '</b><small class="mxes-cs"></small></div>' . $b . '</div>'; };
	foreach ( mxtb_zeiten() as $zk => $nm ) {
		if ( $ern && isset( $mzk[ $zk ] ) ) {
			$b = '';
			foreach ( ( ! empty( $nach[ $mzk[ $zk ] ] ) ? $nach[ $mzk[ $zk ] ] : array( array() ) ) as $z ) { $b .= mxes_meal( $j++, $mzk[ $zk ], $z, $tags, $rl ); }
			$ml .= $karte( $zk, $sym[ $zk ] ?? '🍽️', $nm, $b );
		}
	}
	$tabs = array(); $pan = array();
	if ( $ern ) {
		$b = '';
		foreach ( (array) ( $nach[3] ?? array() ) as $z ) { $b .= mxes_meal( $j++, 3, $z, $tags, $rl, true ); }
		$ml .= '<div class="mxes-c" data-zk="snack"><div class="mxes-ch"><span class="ic">🍪</span><b>Snacks</b><small class="mxes-cs"></small></div><div class="mxes-snl">' . $b . '</div>'
			. '<template class="mxes-snt">' . mxes_meal( '__J__', 3, array(), $tags, $rl, true ) . '</template><button type="button" class="mxes-sn">＋ Snack</button></div>';
		// Intermittierendes Fasten: gleicher Feldname wie bisher, speichert von selbst mit
		$fl = mxtb_liste( 'ern_fasten', $def['ern_fasten'][2] ); $fv = (string) ( $f['ern_fasten'] ?? '' ); $fo = '<option value="">Nicht eingetragen</option>';
		foreach ( $fl as $x ) { $fo .= '<option value="' . esc_attr( $x ) . '"' . ( $x === $fv ? ' selected' : '' ) . '>' . esc_html( $x ) . '</option>'; }
		$ml = '<div class="mxes-c mxes-fa"><div class="mxes-ch"><span class="ic">⏱️</span><b>Intermittierendes Fasten</b></div><select name="f_ern_fasten" aria-label="Intermittierendes Fasten">' . $fo . '</select></div>' . $ml;
		if ( function_exists( 'mxlm_text_ok' ) && mxlm_text_ok() ) {
			$ml = '<div class="mxes-c mxes-ki"><div class="mxes-ch"><span class="ic">✨</span><b>Mit KI eintragen</b></div><textarea class="mxes-kit" rows="3" maxlength="900" placeholder="Schreib, was du gegessen hast und wann. Zum Beispiel: Frühstück 2 Eier und ein Käsebrot, mittags 5 große dünne Zucchinischeiben, nachmittags ein Cappuccino und 10 Pommes" aria-label="Was hattest du?"></textarea><button type="button" class="mxes-kib">Auswerten</button><div class="mxes-kiv" aria-live="polite"></div></div>' . $ml;
		}
		$tabs['ml'] = array( '🍽️', 'Mahlzeiten' ); $pan['ml'] = $ml;
	}
	if ( $mit ) { $tabs['su'] = array( '💊', "Supple\u{00AD}mente" ); $pan['su'] = mxes_sup( $f, $s, $d ); }
	if ( $ern ) {
		$tabs['nw'] = array( '📊', 'Nährwerte' ); $pan['nw'] = '<div class="mxes-c mxes-nw"><div class="mxlm-tb"><p class="mxk-small">Lädt …</p></div></div>';

		$pan['ich'] = mxes_ich_html( $s );
		if ( function_exists( 'mxep_reiter_html' ) ) { $tabs['ep'] = array( '🥗', "Essens\u{00AD}plan" ); $pan['ep'] = mxep_reiter_html(); } // includes/essensplan.php
		$tabs['ich'] = array( '⚙️', 'Mein Bedarf' );
	}
	if ( count( $tabs ) > 1 ) {
		$o .= '<div class="mxes-tabs" role="tablist">';
		$erst = true;
		foreach ( $tabs as $k => $t ) { $o .= '<button type="button" role="tab" data-t="' . $k . '"' . ( $erst ? ' class="on"' : '' ) . '><i>' . $t[0] . '</i><span>' . esc_html( $t[1] ) . '</span></button>'; $erst = false; }
		$o .= '</div>';
	}
	$erst = true;
	foreach ( $pan as $k => $h ) { $o .= '<div class="mxes-tp" data-t="' . $k . '"' . ( $erst ? '' : ' hidden' ) . '>' . $h . '</div>'; $erst = false; }
	$o .= '<div class="mxes-sh mxlm-inh" hidden><div class="mxes-shb" role="dialog" aria-modal="true"><div class="mxes-sht"><b class="mxes-shn"></b><button type="button" class="mxes-shx" aria-label="Schließen">×</button></div>'
		. '<p class="mxk-small">Wie viel steckt in <b>einer</b> Kapsel von genau diesem Supplement? Einen weiteren Stoff brauchst du nur bei Kombi-Präparaten. Vitamin D: 1 µg = 40 IE.</p>'
		. '<input type="hidden" class="mxlm-im" value=""><div class="mxlm-ir"></div><p class="mxk-small mxlm-imsg"></p>'
		. '<div class="mxes-shk"><button type="button" class="mxes-b2 mxlm-iadd">＋ weiterer Stoff</button><button type="button" class="mxes-b1 mxlm-isave">Speichern</button></div>'
		. '<button type="button" class="mxes-b2 mxes-split" hidden style="width:100%;margin-top:10px">Auf meine einzelnen Supplemente aufteilen</button><button type="button" class="mxes-aus">Heute nicht genommen</button><button type="button" class="mxes-weg">Aus meiner Liste löschen</button></div></div>';


	return $o . '</div>';
}

function mxes_css() {
	return <<<'HTML'
<style>
.mxtb .mxes{margin:4px 0 0}
.mxtb .mxes-top{display:grid;grid-template-columns:108px minmax(0,1fr);gap:14px;align-items:center;padding:14px;border-radius:22px;background:linear-gradient(135deg,#241457,#5b34d1);color:#fff;box-shadow:0 6px 18px rgba(36,20,87,.28);margin:0 0 14px}
.mxtb .mxes-ring{position:relative;width:108px;height:108px}
.mxtb .mxes-ring svg{display:block;width:108px;height:108px;transform:rotate(-90deg)}
.mxtb .mxes-ring circle{fill:none;stroke-width:10}
.mxtb .mxes-ring .bg{stroke:rgba(255,255,255,.18)}
.mxtb .mxes-ring .fg{stroke:#e0b040;stroke-linecap:round;transition:stroke-dashoffset .35s}
.mxtb .mxes-ring>div{position:absolute;left:0;top:0;right:0;bottom:0;display:flex;flex-direction:column;align-items:center;justify-content:center;line-height:1.15}
.mxtb .mxes-kc{font-size:25px;font-weight:800;color:#fff}
.mxtb .mxes-ring small{font-size:10.5px;color:#fff;opacity:.85}
.mxtb .mxes-mk>div{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:3px 8px;font-size:13px;margin:0 0 8px;color:#fff}
.mxtb .mxes-mk>div b{font-weight:800;color:#fff;white-space:nowrap}.mxtb .mxes-mk>div b em{font-style:normal;font-weight:400;opacity:.85}.mxtb .mxes-mk>div span{min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.mxtb .mxes-mk i{grid-column:1/3;height:7px;border-radius:99px;background:rgba(255,255,255,.2);overflow:hidden;display:block}
.mxtb .mxes-mk u{display:block;height:100%;width:0;border-radius:99px;background:#e0b040;transition:width .35s;text-decoration:none}
.mxtb .mxes-fu{display:flex;align-items:center;justify-content:space-between;gap:8px;margin:0;flex-wrap:wrap}.mxtb .mxes-bdb{border:1px solid rgba(255,255,255,.45)!important;background:rgba(255,255,255,.12)!important;color:#fff!important;border-radius:99px!important;padding:0 12px!important;min-height:34px;font-size:12.5px;font-weight:700;cursor:pointer;box-shadow:none!important;white-space:nowrap}.mxtb .mxes-bdb em{font-style:normal;color:#f0c24a}.mxtb .mxes-st{display:block;text-align:right;font-size:11.5px;color:#fff;opacity:.85}.mxtb .mxes-bf{display:grid;grid-template-columns:1fr 1fr;gap:10px}.mxtb .mxes-bf label{display:block;margin:0}.mxtb .mxes-bf label.b{grid-column:1/3}.mxtb .mxes-bf span{display:block;font-size:13px;font-weight:700;color:#241457;margin:0 0 4px}.mxtb .mxes-bf input,.mxtb .mxes-bf select{width:100%;box-sizing:border-box;min-height:46px;font-size:16px;border-radius:12px;padding:4px 10px;margin:0}.mxtb .mxes-bm{margin:8px 0 0;color:#5b34d1;font-weight:700}.mxtb .mxes-tabs{display:grid;grid-auto-flow:column;grid-auto-columns:minmax(0,1fr);gap:6px;margin:0 0 12px;padding:5px;border-radius:18px;background:#e9e1ff}.mxtb .mxes-tabs button{display:flex;flex-direction:column;align-items:center;gap:2px;min-width:0;padding:8px 2px!important;border:0!important;border-radius:14px!important;background:none!important;color:#3a2594!important;font-size:10.5px;letter-spacing:-.2px;font-weight:700;line-height:1.2;cursor:pointer;box-shadow:none!important}.mxtb .mxes-tabs button i{font-style:normal;font-size:19px;line-height:1}.mxtb .mxes-tabs button span{overflow:hidden;text-overflow:ellipsis;white-space:nowrap;max-width:100%}.mxtb .mxes-tabs button.on{background:#fff!important;color:#241457!important;box-shadow:0 2px 8px rgba(60,30,140,.18)!important}.mxtb .mxes-tp[hidden]{display:none}.mxtb .mxes-fa select{width:100%;box-sizing:border-box;min-height:46px;font-size:16px;border-radius:12px;padding:4px 10px;margin:0}.mxtb .mxes-bt1{margin:14px 0 6px;font-size:13.5px;font-weight:700;color:#241457}.mxtb .mxes-bz{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:6px}.mxtb .mxes-bz span{display:flex;flex-direction:column;align-items:center;padding:8px 2px;border-radius:12px;background:#f3eefe;text-align:center}.mxtb .mxes-bz b{font-size:14px;color:#241457}.mxtb .mxes-bz small{font-size:10.5px;color:#5a567a}@media (min-width:700px){.mxtb .mxes-tabs button{flex-direction:row;justify-content:center;gap:8px;font-size:14.5px;letter-spacing:0;padding:10px 6px!important}.mxtb .mxes-bd{max-width:none}.mxtb .mxes-bf{grid-template-columns:repeat(4,1fr)}.mxtb .mxes-bf label.b{grid-column:span 2}}.mxtb .mxes-bm:empty{display:none}
.mxtb .mxes-st2{color:#5b34d1;opacity:1;margin:0 0 8px}
.mxtb .mxes-c{position:relative;background:#fff;border:1px solid #e6defc;border-radius:20px;padding:12px;margin:0 0 12px;box-shadow:0 2px 10px rgba(60,30,140,.08)}
.mxtb .mxes-ich{display:flex;flex-direction:column;gap:10px}.mxtb .mxes-ich>.mxes-bd,.mxtb .mxes-ich>.mxep-pf{display:contents}.mxtb .mxes-ich{overflow-anchor:none}.mxtb .mxes-ich .mxes-ch{margin:0}.mxtb .mxes-ich .mxes-ch .mxes-bm{margin:0 0 0 auto;font-size:12.5px;text-align:right}
.mxtb .mxes-ak{--f:#6b4fd8;--h:#f1ebff;margin:0;border:1.5px solid var(--f);border-left-width:6px;border-radius:14px;background:#fff;overflow:hidden;min-width:0}
.mxtb .mxes-ak[data-a=ki]{--f:#2a9a63;--h:#e3f5ea}.mxtb .mxes-ak[data-a=all]{--f:#d9822b;--h:#fff0dd}.mxtb .mxes-ak[data-a=essen]{--f:#1f7a4d;--h:#e3f5ea}.mxtb .mxes-ak[data-a=nicht]{--f:#c0392b;--h:#fdecec}.mxtb .mxes-ak[data-a=vorl]{--f:#b0307a;--h:#fde8f3}.mxtb .mxes-ak[data-a=fein]{--f:#4a6fa5;--h:#e8f0fe}
.mxtb .mxes-ak>summary{display:flex;align-items:center;gap:10px;min-height:56px;padding:6px 12px;cursor:pointer;list-style:none;-webkit-tap-highlight-color:transparent}.mxtb .mxes-ak>summary::-webkit-details-marker{display:none}.mxtb .mxes-ak>summary::marker{content:""}
.mxtb .mxes-ak>summary::after{content:"▾";flex:0 0 auto;font-size:20px;line-height:1;color:var(--f);transition:transform .15s}.mxtb .mxes-ak[open]>summary::after{transform:rotate(180deg)}.mxtb .mxes-ak[open]>summary{background:var(--h)}
.mxtb .mxes-ak>summary .ic{flex:0 0 38px;width:38px;height:38px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:19px;background:var(--h)}.mxtb .mxes-ak[open]>summary .ic{background:#fff}
.mxtb .mxes-ak>summary .tx{flex:1;min-width:0;display:flex;flex-direction:column;gap:1px}.mxtb .mxes-ak>summary b{font-size:15.5px;line-height:1.25;color:#14112b}.mxtb .mxes-az{display:block;font-size:12.5px;line-height:1.3;color:#5a567a;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.mxtb .mxes-ab{padding:12px 12px 14px}.mxtb .mxes-ab>.mxep-pt:first-child{margin-top:0}.mxtb .mxes-bf{align-items:end}.mxtb .mxes-bf label[hidden]{display:none!important}.mxtb .mxes-ah{margin:10px 0 0}.mxtb .mxes-anp p{margin:8px 0 0;padding:8px 12px;border-radius:12px;background:#fff0dd;color:#5a3a00}
.mxtb .mxes-ak .mxep-ki{margin:0;padding:0;border:0;background:none}.mxtb .mxes-ak .mxep-al{display:grid;grid-template-columns:1fr 1fr;gap:6px}.mxtb .mxes-ak .mxep-al button{display:flex;align-items:center;gap:6px;text-align:left;border-radius:12px!important;padding:6px 8px!important;font-size:13.5px;line-height:1.2;white-space:normal!important;overflow-wrap:anywhere;word-break:break-word;-webkit-hyphens:auto;hyphens:auto;min-width:0;overflow:visible;height:auto}.mxtb .mxes-ak .mxep-al button::before{flex:0 0 auto}.mxtb .mxep-gr button[hidden]{display:none!important}
.mxtb .mxes-ak .mxep-al button:not(.on)::before{content:"☐";font-size:17px;color:#8f89ad}.mxtb .mxes-ak .mxep-al button.on::before{content:"☑";font-size:17px}.mxtb .mxep-ps:empty{display:none}.mxtb p.mxep-ps{margin:10px 0 0;font-size:13.5px}
@media(min-width:900px){.mxtb .mxes-ich{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);align-items:start}.mxtb .mxes-ich .mxes-ch,.mxtb .mxes-ich .mxes-be,.mxtb .mxes-ak[data-a=ki],.mxtb .mxes-ak[data-a=vorl],.mxtb .mxes-ak[data-a=fein]{grid-column:1/3}.mxtb .mxes-ak[data-a=vorl] .mxes-ab{columns:2;column-gap:28px}.mxtb .mxes-ak[data-a=vorl] .mxep-pt{break-after:avoid}.mxtb .mxes-ak[data-a=vorl] .mxep-gr,.mxtb .mxes-ak[data-a=vorl] .mxep-fl{break-inside:avoid}.mxtb .mxes-bf{grid-template-columns:repeat(4,minmax(0,1fr))}.mxtb .mxes-bf label.b{grid-column:span 2}.mxtb .mxes-ak .mxep-al{grid-template-columns:repeat(3,minmax(0,1fr))}}
.mxtb .mxes-ch{display:flex;align-items:center;gap:10px;margin:0 0 10px}
.mxtb .mxes-ch .ic{flex:0 0 40px;height:40px;border-radius:14px;background:#f1ebff;display:flex;align-items:center;justify-content:center;font-size:21px;line-height:1}
.mxtb .mxes-c[data-zk] .mxes-ch{cursor:pointer}.mxtb .mxes-c[data-zk] .mxes-ch::after{content:"▾";flex:0 0 auto;font-size:18px;color:#5b34d1;transition:transform .15s}.mxtb .mxes-c[data-zk].zu .mxes-ch::after{transform:rotate(-90deg)}.mxtb .mxes-c[data-zk].zu{padding-bottom:2px}.mxtb .mxes-c[data-zk].zu>*:not(.mxes-ch){display:none}.mxtb .mxes-c[data-zk].zu .mxes-ch{margin-bottom:10px}
.mxtb .mxes-ki .mxes-kit{display:block;width:100%;box-sizing:border-box;min-height:84px;padding:12px 14px;border:1px solid #d9cffa;border-radius:16px;background:#faf8ff;color:#241457;font:inherit;font-size:15px;line-height:1.4;resize:vertical}.mxtb .mxes-kib,.mxtb .mxes-kiu{display:block;width:100%;margin:10px 0 0;min-height:48px;border:0;border-radius:999px;background:linear-gradient(135deg,#7c4dff,#4b2fd0);color:#fff;font-size:16px;font-weight:800;cursor:pointer}.mxtb .mxes-kib:disabled{opacity:.6}
.mxtb .mxes-kil{list-style:none!important;margin:12px 0 0!important;padding:0!important}.mxtb .mxes-kil li{position:relative;display:grid;grid-template-columns:minmax(0,1fr) auto;gap:2px 8px;margin:0 0 8px;padding:10px 40px 10px 12px;border:1px solid #ece6fb;border-radius:14px;background:#f7f4ff}.mxtb .mxes-kil .m{grid-column:1/3;font-size:11.5px;font-weight:800;color:#5b34d1;text-transform:uppercase;letter-spacing:.03em}.mxtb .mxes-kil b{color:#241457;font-size:15px}.mxtb .mxes-kil i{font-style:normal;font-weight:700;color:#241457;font-size:14px;text-align:right}.mxtb .mxes-kil small{grid-column:1/3;font-size:12.5px;font-weight:700;color:#5b34d1;line-height:1.4}.mxtb .mxes-kil .mxes-kix{position:absolute;right:8px;top:8px;width:28px;height:28px;border:0;border-radius:50%;background:#e8e0ff;color:#4b2fd0;font-size:16px;cursor:pointer}
.mxtb .mxes-kis{margin:4px 0 0;font-size:13.5px;font-weight:800;color:#241457}.mxtb .mxes-kie{margin:10px 0 0;font-size:13.5px;font-weight:700;color:#a8442e}.mxtb .mxes-kiok{margin:10px 0 0;font-size:14px;font-weight:700;color:#1a7a3d}
.mxtb .mxes-ch>b{flex:1 1 auto;min-width:0;font-size:17px;color:#241457}
.mxtb .mxes-cs{font-size:12.5px;font-weight:700;color:#5b34d1;white-space:nowrap}
.mxtb .mxes-ml{position:relative}
.mxtb .mxes-snl .mxes-ml{padding:0 0 10px;margin:0 0 10px;border-bottom:1px dashed #e3ddf7}
.mxtb .mxes-snl .mxes-ml .mxlm-in{margin-right:44px}
.mxtb .mxes-mlx{position:absolute;right:0;top:6px;width:36px;height:36px;border-radius:50%!important;border:0!important;background:#f3eefe!important;color:#4b2fd0!important;font-size:20px;line-height:1;padding:0!important;cursor:pointer;box-shadow:none!important}
.mxtb .mxes .mxlm{margin:0}
.mxtb .mxes .mxlm-in{max-width:none;grid-template-columns:minmax(0,1fr) 48px}
.mxtb .mxes .mxlm-in input{border-radius:99px!important;background:#f6f3ff!important;border:1px solid #e3ddf7!important;padding:0 16px!important;min-height:48px;box-shadow:none!important}
.mxtb .mxes .mxlm-add{width:48px;height:48px;border-radius:50%!important;padding:0!important;background:linear-gradient(135deg,#7c4dff,#4b2fd0)!important;color:#fff!important;border:0!important}
.mxtb .mxes .mxlm-sum{font-size:13px;margin:0 0 8px}
.mxtb .mxes .mxlm-vl{max-width:none;margin:0 0 4px;grid-template-columns:1fr}
.mxtb .mxes .mxlm-vl select,.mxtb .mxes .mxlm-vl button{min-height:40px;font-size:13px;border-radius:99px!important;padding:0 12px!important}
.mxtb details.mxes-mehr{margin:6px 0 0;border:0;background:none;padding:0}
.mxtb details.mxes-mehr>summary{cursor:pointer;font-size:13px;font-weight:700;color:#5b34d1;padding:6px 0;list-style:none}
.mxtb details.mxes-mehr>summary::-webkit-details-marker{display:none}
.mxtb details.mxes-mehr>summary::before{content:"＋ "}
.mxtb details.mxes-mehr[open]>summary::before{content:"− "}
.mxtb .mxes-ml-t{margin:10px 0 6px;font-size:13.5px;font-weight:700;color:#241457}
.mxtb .mxes-mi{margin:0}
.mxtb .mxes-sup .mxes-pl{grid-template-columns:minmax(0,1fr)!important}
.mxtb .mxes-sh0{margin:0 0 10px}.mxtb .mxes-vt{display:block;width:100%;min-height:48px;margin:0 0 12px;padding:0 14px;border:0!important;border-radius:999px!important;background:linear-gradient(135deg,#7c4dff,#4b2fd0)!important;color:#fff!important;font-size:15px;font-weight:800;cursor:pointer}
.mxtb .mxes-p.mxes-s{display:block;padding:8px 10px 10px 14px;min-height:0}
.mxtb .mxes-s .mxes-pn{display:grid!important;grid-template-columns:minmax(0,1fr) auto;align-items:center;gap:0 8px;width:100%;min-height:0!important;padding:2px 0!important;margin-bottom:8px!important;align-content:center}
.mxtb .mxes-s .mxes-pn b{grid-column:1}.mxtb .mxes-s .mxes-pn small{grid-column:1}.mxtb .mxes-s .mxes-pn i{grid-column:2;grid-row:1/3;font-style:normal;font-size:14px;opacity:.55}
.mxtb .mxes-zr{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:5px}
.mxtb .mxes-z{display:flex;flex-direction:column;align-items:stretch;gap:3px;padding:5px 2px 4px;border-radius:12px;background:#f1edfb;border:1.5px solid transparent;cursor:pointer;min-width:0;box-sizing:border-box}
.mxtb .mxes-z.on{background:#fff;border-color:#6c43e6}
.mxtb .mxes-z small{font-size:10.5px;font-weight:700;color:#5a567a;text-align:center;line-height:1.1;min-height:23px;display:flex;align-items:center;justify-content:center;hyphens:manual}
.mxtb .mxes-z>span{display:flex;align-items:center;justify-content:space-between}
.mxtb .mxes-z b{font-size:16px;font-weight:800;color:#b3abd1;min-width:14px;text-align:center}.mxtb .mxes-z.on b{color:#3a2594}
.mxtb .mxes-p .mxes-zm,.mxtb .mxes-p .mxes-zp{flex:0 0 auto;width:17px;height:32px;font-size:17px;overflow:hidden;font-weight:700;border-radius:8px!important;display:inline-flex;align-items:center;justify-content:center}
.mxtb .mxes-z.kom b{font-size:13.5px;letter-spacing:-.3px}.mxtb .mxes-z:not(.on) .mxes-zm{display:none}.mxtb .mxes-z:not(.on)>span{justify-content:center;gap:4px}@media (min-width:700px){.mxtb .mxes-p .mxes-zm,.mxtb .mxes-p .mxes-zp{width:26px}}
.mxtb .mxes-weg{display:block;width:100%;margin:12px 0 0;min-height:42px;border:1px solid #e3b4b4!important;background:#fdecec!important;color:#a33!important;border-radius:12px!important;font:inherit;font-size:14px;font-weight:700;cursor:pointer;box-shadow:none!important}.mxtb .mxes-weg[data-ok]{background:#c0392b!important;color:#fff!important;border-color:#c0392b!important}
@media (min-width:700px){.mxtb .mxes-p.mxes-s{display:grid;grid-template-columns:minmax(180px,1fr) minmax(0,460px);gap:12px;align-items:center}.mxtb .mxes-s .mxes-pn{margin-bottom:0!important}}
.mxtb .mxes-ml+.mxes-mi{margin-top:10px;padding-top:10px;border-top:1px dashed #e3ddf7}
.mxtb .mxes-mh{display:flex;justify-content:space-between;align-items:center;margin:0 0 8px}
.mxtb .mxes-mh b{font-size:14px;color:#241457}
.mxtb .mxes-all,.mxtb .mxes-neu,.mxtb .mxes-sn,.mxtb .mxes-b2{border:1.5px solid #cfc2fb!important;background:#fff!important;color:#4b2fd0!important;border-radius:99px!important;font-weight:700;cursor:pointer;box-shadow:none!important}
.mxtb .mxes-all{padding:0 14px!important;font-size:13px;min-height:32px}
.mxtb .mxes-neu{padding:0 14px!important;font-size:14px;min-height:54px;border-style:dashed!important;border-radius:14px!important}
.mxtb .mxes-sn{display:block;width:100%;min-height:46px;font-size:15px;padding:0!important}
.mxtb .mxes-pl{display:grid;grid-template-columns:minmax(0,1fr);gap:8px}
.mxtb .mxes-p{display:flex;align-items:center;justify-content:space-between;gap:8px;min-height:54px;padding:4px 6px 4px 12px;border:1.5px solid #e6defc;border-radius:14px;background:#faf8ff;box-sizing:border-box;min-width:0}
.mxtb .mxes-p button{border:0!important;background:none!important;font-family:inherit;cursor:pointer;color:#3a2594!important;padding:0!important;margin:0!important;box-shadow:none!important;min-width:0;line-height:1.2}
.mxtb .mxes-p .mxes-pn{flex:1 1 auto;display:flex;flex-direction:column;align-items:flex-start;justify-content:center;gap:2px;min-height:44px;text-align:left;border-radius:0!important}
.mxtb .mxes-pn b{font-size:15px;font-weight:700;color:#5a567a;overflow-wrap:anywhere}
.mxtb .mxes-pn small{font-size:12px;font-weight:700;color:#5b34d1}
.mxtb .mxes-pn small:empty{display:none}
.mxtb .mxes-p.on{background:#fff;border-color:#6c43e6;box-shadow:inset 5px 0 0 #6c43e6}
.mxtb .mxes-p.on .mxes-pn b{color:#241457}
.mxtb .mxes-pz{display:flex;align-items:center;gap:4px;flex:0 0 auto}
.mxtb .mxes-p .mxes-pm,.mxtb .mxes-p .mxes-pp{display:inline-flex;align-items:center;justify-content:center;flex:0 0 38px;width:38px;height:38px;border-radius:50%!important;background:#e6dcff!important;font-size:19px;font-weight:700}
.mxtb .mxes-p.on .mxes-pp{background:linear-gradient(135deg,#7c4dff,#4b2fd0)!important;color:#fff!important}
.mxtb .mxes-pv{min-width:28px;text-align:center;font-size:16px;font-weight:800;color:#241457}
.mxtb .mxes-p:not(.on) .mxes-pm,.mxtb .mxes-p:not(.on) .mxes-pv{display:none}
@media (min-width:700px){.mxtb .mxes-pl{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media (min-width:1050px){.mxtb .mxes-pl{grid-template-columns:repeat(3,minmax(0,1fr))}}
.mxtb .mxes-zn{white-space:pre-line;grid-column:1/-1;margin:0;font-size:11.5px;line-height:1.35;color:#fff;opacity:.9}
.mxtb .mxes-mk u.ok{background:#63e09a}.mxtb .mxes-mk u.ue{background:#ff8a8a}
.mxtb .mxes-nwr{display:flex;gap:8px;align-items:center}.mxtb .mxes-ni{flex:1 1 auto;min-width:0;min-height:44px;border-radius:99px!important;border:1.5px solid #7c4dff!important;padding:0 14px!important;font-size:15px;box-sizing:border-box}.mxtb .mxes-nok{flex:0 0 52px;height:44px;border:0!important;border-radius:99px!important;background:linear-gradient(135deg,#7c4dff,#4b2fd0)!important;color:#fff!important;font-size:20px;font-weight:700;cursor:pointer;padding:0!important}
.mxtb .mxes details.mxlm-tag{margin-top:4px}
.mxtb .mxes-sh{position:fixed;left:0;top:0;right:0;bottom:0;z-index:999999;background:rgba(20,12,50,.55);display:flex;align-items:flex-end;justify-content:center}
.mxtb .mxes-sh[hidden]{display:none}
.mxtb .mxes-shb{width:100%;max-width:520px;box-sizing:border-box;background:#fff;border-radius:22px 22px 0 0;padding:16px 16px calc(120px + env(safe-area-inset-bottom));max-height:80vh;overflow:auto;-webkit-overflow-scrolling:touch;box-shadow:0 -8px 30px rgba(0,0,0,.25);color:#14112b}
.mxtb .mxes-sht{display:flex;align-items:center;justify-content:space-between;gap:10px;margin:0 0 6px}
.mxtb .mxes-shn{font-size:19px;color:#241457}
.mxtb .mxes-shx{width:38px;height:38px;border-radius:50%!important;border:0!important;background:#f3eefe!important;color:#4b2fd0!important;font-size:22px;line-height:1;padding:0!important;cursor:pointer;box-shadow:none!important}
.mxtb .mxes-shk{display:grid;grid-template-columns:1fr 1.4fr;gap:8px;margin:10px 0 0}
.mxtb .mxes-b1,.mxtb .mxes-b2{min-height:48px;font-size:16px;padding:0 12px!important}
.mxtb .mxes-b1{border:0!important;border-radius:99px!important;background:linear-gradient(135deg,#7c4dff,#4b2fd0)!important;color:#fff!important;font-weight:800;cursor:pointer;box-shadow:none!important}
.mxtb .mxes-aus{display:block;width:100%;margin:10px 0 0!important;min-height:40px;border:0!important;background:none!important;color:#6b6786!important;font-size:14px;text-decoration:underline;cursor:pointer;box-shadow:none!important;padding:0!important}
.mxtb .mxes-sh .mxlm-imsg:empty{display:none}
@media (min-width:700px){.mxtb .mxes-sh{align-items:center}.mxtb .mxes-shb{border-radius:22px}.mxtb .mxes-top{grid-template-columns:120px minmax(0,1fr);padding:18px 22px;gap:22px}.mxtb .mxes-mk{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:0 18px}.mxtb .mxes-mk .mxes-fu{grid-column:1/4}.mxtb .mxes-c{padding:16px}}
</style>
HTML;
}

// Skript: läuft im selben Rahmen wie das Skript der Nährwerte (nutzt dessen Daten und Helfer DB, INH, ST, C, esc, gramm, upd, irow, rat)
function mxes_js_inner() {
	return <<<'HTML'
var emT=null,emB=false,emA=false,emN=0,emP=null;
function emW(){return document.querySelector(".mxes")}
if(!window.emZuK){window.emZuK=1;document.addEventListener("click",function(e){var h=e.target.closest?e.target.closest(".mxes-c[data-zk] .mxes-ch"):null;if(h)h.parentNode.classList.toggle("zu")})}
function emF(v){return String(Math.round(v*100)/100).replace(".",",")}
function emZ(v){return Math.round(v).toLocaleString("de-DE")}
function emSt(t){var w=emW();if(w)w.querySelectorAll(".mxes-st").forEach(function(e){e.textContent=t})}
function emTag(){var w=emW();if(!w)return;var s=[0,0,0,0],bs=0;
w.querySelectorAll(".mxes-c").forEach(function(c){var kc=0,nm=0,hi=false;
c.querySelectorAll(".mxes-ml").forEach(function(ml){var rows=ml.querySelectorAll(".mxlm-r");
if(rows.length){rows.forEach(function(r){var id=r.getAttribute("data-id"),gs=r.querySelector(".mxlm-gr"),g=gramm(id,r.querySelector("input[type=number]").value,r.querySelector("select").value,gs&&!gs.disabled?gs.value:"");if(id&&DB[id]&&g>0){var v=DB[id][4],i;for(i=0;i<4;i++)s[i]+=(v[i]||0)*g/100;bs+=Math.min((v[3]||0),(v[4]||0))*g/100;kc+=(v[0]||0)*g/100}})}
else{[["kc",0],["ep",1],["fe",2],["kh",3]].forEach(function(a){var e=ml.querySelector("input[name$=\"["+a[0]+"]\"]"),v=e?parseFloat(String(e.value).replace(",",".")):0;if(v>0){s[a[1]]+=v;if(!a[1])kc+=v}})}});
c.querySelectorAll(".mxes-p").forEach(function(p){var n=p.getAttribute("data-n"),w1=INH[n];var on=p.classList.contains("on"),cn=parseFloat(p.getAttribute("data-v"))||1,pi=p.querySelector(".mxes-pi"),tx="",k,ks=[];p.classList.toggle("hat",!!w1);p.classList.toggle("kann",rat(n).length>0);var EX=exS(),U=function(x){return ST[x]?(w1&&w1.eu&&w1.eu[x]?w1.eu[x]:ST[x][1]):(x==="x"&&w1&&w1.xu?w1.xu:"mg")},D=function(x,v){return ST[x]&&w1.eu&&w1.eu[x]?uZu(x,v,w1.eu[x]):v},N=function(x){return ST[x]?ST[x][0]:(x==="x"?"Menge":x.toUpperCase())};if(w1){for(k in w1)if(ST[k]||EX[k])ks.push(k);if(ks.length===1){k=ks[0];tx=on&&(cn!==1||p.classList.contains("mxes-s"))?emF(cn)+" × "+emF(D(k,w1[k]))+" "+U(k)+" = "+emF(D(k,w1[k]*cn))+" "+U(k):emF(D(k,w1[k]))+" "+U(k)+(on?"":" je Stück")}else{tx=ks.map(function(x){return N(x)+" "+emF(D(x,w1[x]*(on?cn:1)))+" "+U(x)}).join(" · ")+(on?"":" je Stück")}}else if(on){tx="Menge pro Kapsel eintragen ›"}if(pi)pi.textContent=tx;if(!on)return;nm++;if(w1&&w1.pr)s[1]+=w1.pr*cn});
var cs=c.querySelector(".mxes-cs"),t=[];if(kc>0)t.push(emZ(kc)+" kcal");if(nm)t.push("💊 "+nm);if(cs)cs.textContent=t.join(" · ")});s[3]=Math.max(0,s[3]-bs);
var rg=w.querySelector(".mxes-ring");if(!rg)return;var b=parseFloat(rg.getAttribute("data-b"))||2000,q=Math.min(1,s[0]/b);rg.querySelector(".fg").setAttribute("stroke-dashoffset",(326.7*(1-q)).toFixed(1));w.querySelector(".mxes-kc").textContent=emZ(s[0]);
w.querySelectorAll(".mxes-mk>div[data-k]").forEach(function(d){var k=d.getAttribute("data-k"),v=k==="pr"?s[1]:(k==="ft"?s[2]:s[3]),hi=parseFloat(d.getAttribute("data-b"))||0,mx=d.hasAttribute("data-m"),u=d.querySelector("u");d.querySelector("b").innerHTML=emZ(v)+"<em> / "+(mx?"max. ":"")+emZ(hi)+" g</em>";u.style.width=(hi?Math.min(100,100*v/hi):0)+"%";u.className=mx?(v>hi+.5?"ue":""):(v>=hi-.5?"ok":"")})}
function emPlan(){if(!emW())return;emSt("Speichert …");clearTimeout(emT);emT=setTimeout(emSave,700)}
function emSave(){var w=emW();if(!w)return;if(emB){emA=true;return}emB=true;var fd=new FormData(),fm=w.closest("form"),di=fm?fm.querySelector("input[name=d]"):null;
w.querySelectorAll("input[name],select[name],textarea[name]").forEach(function(e){if(e.disabled)return;if((e.type==="checkbox"||e.type==="radio")&&!e.checked)return;fd.append(e.name,e.value)});
fd.append("action","mxes_save");fd.append("d",di&&di.value?di.value:w.getAttribute("data-d"));fd.append("_ajax_nonce",C.n);
var fin=function(ok,d){emB=false;emSt(ok?"✓ Gespeichert":"⚠ Nicht gespeichert, bitte unten auf Speichern tippen");if(ok){w.querySelectorAll(".mxes-an").forEach(function(a){a.value=""});var tb=w.querySelector(".mxes-nw .mxlm-tb");if(tb&&d&&d.html)tb.innerHTML=d.html}if(emA){emA=false;emSave()}};
fetch(C.u,{method:"POST",body:fd,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){fin(!!(j&&j.success),j?j.data:null)}).catch(function(){fin(false)})}
function emZs(z,v){v=Math.max(0,Math.min(50,v));z.setAttribute("data-v",v);z.classList.toggle("on",v>0);z.querySelector("b").textContent=emF(v);z.classList.toggle("kom",v%1!==0);z.querySelector("input").value=v;var p=z.closest(".mxes-s"),t=0;p.querySelectorAll(".mxes-z").forEach(function(y){t+=parseFloat(y.getAttribute("data-v"))||0});p.setAttribute("data-v",t);p.classList.toggle("on",t>0)}
function emSet(p,v){if(p.classList.contains("mxes-s")){if(v<=0)p.querySelectorAll(".mxes-z").forEach(function(y){emZs(y,0)});return}v=Math.max(0,Math.min(50,v));p.setAttribute("data-v",v);p.classList.toggle("on",v>0);p.querySelector(".mxes-pv").textContent=emF(v||1);p.querySelectorAll("input").forEach(function(i){i.disabled=!(v>0)});var h=p.querySelector("input[name$=\"[v]\"]");if(h)h.value=v||1}
function emPill(zk,n){var i="x"+(emN++),b="mzn["+zk+"]["+i+"]";return "<div class=\"mxes-p on\" data-n=\""+esc(n)+"\" data-v=\"1\"><button type=\"button\" class=\"mxes-pn\"><b>"+esc(n)+"</b><small class=\"mxes-pi\"></small></button><span class=\"mxes-pz\"><button type=\"button\" class=\"mxes-pm\" aria-label=\"Eins weniger\">−</button><b class=\"mxes-pv\">1</b><button type=\"button\" class=\"mxes-pp\" aria-label=\"Eins mehr\">＋</button></span><input type=\"hidden\" name=\"mz["+zk+"][]\" value=\""+esc(n)+"\"><input type=\"hidden\" name=\""+b+"[n]\" value=\""+esc(n)+"\"><input type=\"hidden\" name=\""+b+"[v]\" value=\"1\"></div>"}
function emNeu(inp){if(!inp||!inp.parentNode)return;var n=inp.value.replace(/[,;\n]/g," ").trim().slice(0,40),mi=inp.closest(".mxes-mi"),bt=mi.querySelector(".mxes-neu");if(inp.getAttribute("data-f"))return;inp.setAttribute("data-f","1");var wr=inp.closest(".mxes-nwr")||inp;wr.style.display="none";setTimeout(function(){if(wr.parentNode)wr.parentNode.removeChild(wr)},400);bt.hidden=false;if(!n)return;var da=null;mi.querySelectorAll(".mxes-p").forEach(function(p){if(p.getAttribute("data-n").toLowerCase()===n.toLowerCase())da=p});
var tp=emW().querySelector(".mxes-supt");if(da){da.scrollIntoView({block:"center"})}else if(tp){bt.insertAdjacentHTML("beforebegin",tp.innerHTML.replace(/__I__/g,"x"+(emN++)).replace(/__N__/g,esc(n)));var nr=bt.previousElementSibling;emTag();emSheet(nr)}emTag();emPlan()}
function emSheet(p){var w=emW(),sh=w.querySelector(".mxes-sh"),n=p.getAttribute("data-n"),d=INH[n]||{},k,h="";emP=p;for(k in d)if(k!=="xu"&&k!=="eu")h+=irow(k,d[k],d);var sp=sh.querySelector(".mxes-split");if(sp)sp.hidden=!emTeil(n).n;if(!h)rat(n).forEach(function(x){h+=x==="om"?irow("epa","")+irow("dha",""):irow(x,"")});if(!h)h=irow("x","");
sh.querySelector(".mxes-shn").textContent=n;sh.querySelector(".mxlm-im").value=n;sh.querySelector(".mxlm-ir").innerHTML=h;sh.querySelector(".mxlm-imsg").textContent=h?"":"Für dieses Supplement ist kein Stoff bekannt. Mit ＋ Stoff fügst du einen hinzu.";sh.hidden=false;var fi=sh.querySelector(".mxlm-ir input");if(fi&&!fi.value)setTimeout(function(){fi.focus()},60)}
function emTeil(n){var d=INH[n]||{},own=rat(n),o={n:0,ziel:{},rest:{}},k;if(!own.length)return o;var w=emW(),rows=w?w.querySelectorAll(".mxes-s"):[];for(k in d){var z="";if(own.indexOf(k)<0&&ST[k]&&!((k==="om")&&own.indexOf("om")>=0)){for(var i=0;i<rows.length;i++){var m=rows[i].getAttribute("data-n");if(m!==n&&rat(m).indexOf(k)>=0&&!(INH[m]&&INH[m][k])){z=m;break}}}if(z){(o.ziel[z]=o.ziel[z]||{})[k]=d[k];if(d.eu&&d.eu[k]){o.ziel[z].eu=o.ziel[z].eu||{};o.ziel[z].eu[k]=d.eu[k]}o.n++}else o.rest[k]=d[k]}return o}
function emTeilen(n,msg){var t=emTeil(n),zl=[],z;for(z in t.ziel)zl.push(z);if(!zl.length)return;msg.textContent="Teilt auf …";var go=function(){var m=zl.shift();if(!m){post({action:"mxlm_inh",name:n,w:JSON.stringify(t.rest)},function(d,er){if(d){INH=d.inh||{};emInh()}else msg.textContent=er||"Das hat nicht geklappt."});return}var nw={},q;for(q in (INH[m]||{}))nw[q]=INH[m][q];for(q in t.ziel[m]){if(q==="eu"){nw.eu=nw.eu||{};for(var q2 in t.ziel[m].eu)nw.eu[q2]=t.ziel[m].eu[q2]}else nw[q]=t.ziel[m][q]}post({action:"mxlm_inh",name:m,w:JSON.stringify(nw)},function(d,er){if(d){INH=d.inh||{};go()}else msg.textContent=er||"Das hat nicht geklappt."})};go()}
function emZu(){var w=emW();if(w)w.querySelectorAll(".mxes-sh").forEach(function(x){x.hidden=true});emP=null}
function emKurz(w,k){if(!k)return;for(var a in k){var z=w.querySelector('.mxes-ak[data-a="'+a+'"] .mxes-az');if(z)z.textContent=k[a]}}
function emFrau(w){var g=w.querySelector(".mxes-bg"),f=g&&g.value==="w";w.querySelectorAll(".mxes-nf").forEach(function(x){x.hidden=!f})}
var emBt=0;function emBdS(w){clearTimeout(emBt);var m=w.querySelector(".mxes-bm");if(m)m.textContent="Speichert …";emBt=setTimeout(function(){emBd(w)},700)}
function emBd(w){clearTimeout(emBt);var m=w.querySelector(".mxes-bm"),v=function(c){var x=w.querySelector(c);return x?x.value:""},fm=w.closest("form"),di=fm?fm.querySelector("input[name=d]"):null,fr=v(".mxes-bg")==="w";if(m)m.textContent="Speichert …";
var f={action:"mxes_bedarf",g:v(".mxes-bg"),alter:v(".mxes-ba"),kg:String(v(".mxes-bk")).replace(",","."),cm:v(".mxes-bc"),akt:v(".mxes-bt"),form:v(".mxes-bo")==="berg"?"lowcarb":v(".mxes-bo"),berg:w.querySelector(".mxep-bg button")?(v(".mxes-bo")==="berg"?"1":"0"):"",pf:fr?v(".mxes-bp"):"",zl:v(".mxes-bl"),wj:fr?v(".mxes-bw"):"0",ks:v(".mxes-bk2"),eh:v(".mxes-bh"),pk:String(v(".mxes-bq")).replace(",","."),d:di&&di.value?di.value:w.getAttribute("data-d")};w.querySelectorAll(".mxes-a").forEach(function(x){f[x.getAttribute("data-k")]=x.value});
post(f,function(d,er){if(!d){if(m)m.textContent="⚠ "+(er||"Nicht gespeichert");return}
var rg=w.querySelector(".mxes-ring");rg.setAttribute("data-b",d.w.en);w.querySelector(".mxes-kb").textContent="von "+emZ(d.w.en)+" kcal";w.querySelectorAll(".mxes-mk>div[data-k]").forEach(function(x){var k=x.getAttribute("data-k");x.setAttribute("data-b",d.w[k])});var zn=w.querySelector(".mxes-zn");if(zn)zn.textContent=d.note;
w.querySelector(".mxes-bdb em").textContent=d.name;var tb=w.querySelector(".mxes-nw .mxlm-tb");if(tb&&d.html)tb.innerHTML=d.html;var be=w.querySelector(".mxes-be");if(be&&d.text)be.innerHTML=d.text;var ap=w.querySelector(".mxes-anp");if(ap)ap.innerHTML=d.anp||"";emKurz(w,d.kurz);if(m)m.textContent=d.pers?"✓ Gespeichert":"✓ Gespeichert. Für deinen eigenen Bedarf fehlen noch Angaben bei „Über mich“.";emTag();if(typeof epAlt==="function")epAlt(w)})}
function emBerg(w){var o=w.querySelector(".mxes-bo"),b=w.querySelector(".mxep-bg button"),x=w.querySelector(".mxep-bgx");if(!o||!b)return;var on=o.value==="berg";if((b.classList.contains("on"))!==on){b.classList.toggle("on",on);b.setAttribute("aria-pressed",on?"true":"false")}if(x)x.hidden=!on}
function emBdCh(e){var t=e.target;if(!t.closest)return;var w=t.closest(".mxes");if(!w||!(t.closest(".mxes-bd")||t.classList.contains("mxes-bo")))return;if(t.classList.contains("mxes-bg"))emFrau(w);if(t.classList.contains("mxes-bo"))emBerg(w);if(e.type==="input"&&t.tagName==="SELECT")return;emBdS(w)}
document.addEventListener("input",emBdCh);document.addEventListener("change",emBdCh);
function emTab(w,k){w.querySelectorAll(".mxes-tabs button").forEach(function(x){x.classList.toggle("on",x.getAttribute("data-t")===k)});w.querySelectorAll(".mxes-tp").forEach(function(x){x.hidden=x.getAttribute("data-t")!==k});if(k==="nw"){clearTimeout(emT);emSave()}if(k==="ep"&&typeof epLad==="function")epLad(w)}
function emInh(){emZu();emTag();emPlan()}
document.addEventListener("click",function(e){var t=e.target;if(!t.closest)return;var sb=t.closest(".mxlm-s");
if(sb){e.preventDefault();var r=sb.closest(".mxlm-r"),inp=r.querySelector("input[type=number]"),ee=r.querySelector("select").value,st=(ee==="g"||ee==="ml")?10:0.5,v=parseFloat(String(inp.value).replace(",","."))||0,nv=Math.round((v+(sb.getAttribute("data-s")==="-"?-st:st))*100)/100;if(nv>0){inp.value=nv;var bx=r.closest(".mxlm");if(bx)upd(bx);emTag();emPlan()}return}
var w=t.closest(".mxes");if(!w)return;var p=t.closest(".mxes-p");
var tbb=t.closest(".mxes-tabs button");if(tbb){e.preventDefault();emTab(w,tbb.getAttribute("data-t"));return}
if(t.closest(".mxes-bdb")){e.preventDefault();emTab(w,"ich");return}
if(t.closest(".mxes-sh")){if(t.classList.contains("mxes-sh")||t.closest(".mxes-shx")){emZu()}else if(t.closest(".mxes-aus")){if(emP)emSet(emP,0);emZu();emTag();emPlan()}else if(t.closest(".mxes-split")){if(emP)emTeilen(emP.getAttribute("data-n"),t.closest(".mxes-sh").querySelector(".mxlm-imsg"))}else if(t.closest(".mxes-weg")){var wb=t.closest(".mxes-weg");if(emP&&emP.classList.contains("mxes-s")){if(wb.getAttribute("data-ok")){emP.parentNode.removeChild(emP);wb.removeAttribute("data-ok");wb.textContent="Aus meiner Liste löschen";emZu();emTag();emPlan();emSave()}else{wb.setAttribute("data-ok","1");wb.textContent="Wirklich löschen? Nochmal tippen";setTimeout(function(){wb.removeAttribute("data-ok");wb.textContent="Aus meiner Liste löschen"},5000)}}}return}
var zz=t.closest(".mxes-z");if(zz){e.preventDefault();var zv=parseFloat(zz.getAttribute("data-v"))||0;emZs(zz,t.closest(".mxes-zm")?zv-.5:(zv>0?zv+.5:1));emTag();emPlan();return}
if(p&&p.classList.contains("mxes-s")){e.preventDefault();if(t.closest(".mxes-pn"))emSheet(p);return}
if(p){e.preventDefault();var v2=parseFloat(p.getAttribute("data-v"))||0;if(t.closest(".mxes-pm"))emSet(p,v2-1);else if(t.closest(".mxes-pp"))emSet(p,v2+1);else if(v2>0){emSheet(p);return}else emSet(p,1);emTag();emPlan();return}
if(t.closest(".mxes-all")){var ps=t.closest(".mxes-mi").querySelectorAll(".mxes-p"),alle=true;ps.forEach(function(x){if(!x.classList.contains("on"))alle=false});ps.forEach(function(x){if(alle)emSet(x,0);else if(!x.classList.contains("on"))emSet(x,1)});emTag();emPlan();return}
if(t.closest(".mxes-nok")){e.preventDefault();var ni=t.closest(".mxes-nwr").querySelector("input");if(ni)emNeu(ni);return}
if(t.closest(".mxes-vt")){var vb=t.closest(".mxes-vt"),vd={},vn=0;try{vd=JSON.parse(vb.getAttribute("data-v")||"{}")}catch(e0){}var vw=vb.closest(".mxes-sup");if(vw)vw.querySelectorAll(".mxes-s").forEach(function(p){var a=vd[p.getAttribute("data-n")];if(!a)return;vn++;p.querySelectorAll(".mxes-z").forEach(function(z){emZs(z,parseFloat(a[z.getAttribute("data-k")])||0)})});emTag();emPlan();vb.textContent=vn?"✓ Übernommen ("+vn+")":"Nichts zu übernehmen";return}
if(t.closest(".mxes-neu")){var bt=t.closest(".mxes-neu");bt.insertAdjacentHTML("beforebegin","<span class=\"mxes-nwr\"><input type=\"text\" class=\"mxes-ni\" maxlength=\"40\" placeholder=\"Name des Supplements\" aria-label=\"Name des Supplements\" enterkeyhint=\"done\"><button type=\"button\" class=\"mxes-nok\" aria-label=\"Übernehmen\">↵</button></span>");bt.hidden=true;bt.previousElementSibling.querySelector("input").focus();return}
if(t.closest(".mxes-sn")){var c=t.closest(".mxes-c"),tp=c.querySelector(".mxes-snt"),d=document.createElement("div");d.innerHTML=tp.innerHTML.replace(/__J__/g,"s"+(emN++));var el=d.firstElementChild;c.querySelector(".mxes-snl").appendChild(el);var i2=el.querySelector(".mxlm-n");if(i2)i2.focus();return}
if(t.closest(".mxes-mlx")){var ml=t.closest(".mxes-ml");ml.parentNode.removeChild(ml);emTag();emPlan();return}
if(t.closest(".mxlm-x")||t.closest(".mxlm-add")){setTimeout(function(){emTag();emPlan()},30)}});
var emEn=0;function emKein(e){var t=e.target;if((e.key==="Enter"||e.keyCode===13)&&t&&t.closest&&t.closest(".mxes")&&t.tagName==="INPUT"){emEn=Date.now();if(e.type!=="keydown")e.preventDefault()}}document.addEventListener("keypress",emKein,true);document.addEventListener("keyup",emKein,true);
document.addEventListener("submit",function(e){var f=e.target;if(f&&f.querySelector&&f.querySelector(".mxes")&&Date.now()-emEn<1200){e.preventDefault();e.stopPropagation()}},true);
document.addEventListener("keydown",function(e){var t=e.target;if((e.key==="Enter"||e.keyCode===13)&&t.closest&&t.closest(".mxes")&&t.tagName==="INPUT")emEn=Date.now();if(e.key!=="Enter"||!t.closest)return;if(t.classList.contains("mxes-ni")){e.preventDefault();emNeu(t)}else if(t.closest(".mxes-sh")){e.preventDefault();var b=t.closest(".mxes-sh").querySelector(".mxlm-isave,.mxes-bsave");if(b)b.click()}else if(t.closest(".mxes")&&t.tagName==="INPUT"&&t.type==="number"){e.preventDefault();t.blur()}});
document.addEventListener("focusout",function(e){var t=e.target;if(t.classList&&t.classList.contains("mxes-ni"))setTimeout(function(){emNeu(t)},120)});
function emCh(e){var t=e.target;if(!t.closest||!t.closest(".mxes")||t.closest(".mxes-sh")||t.closest(".mxes-bd")||t.closest(".mxep-pf")||t.closest(".mxep")||t.classList.contains("mxes-ni")||t.classList.contains("mxlm-n")||t.classList.contains("mxlm-vs"))return;emTag();emPlan()}
document.addEventListener("input",emCh);document.addEventListener("change",emCh);
function emInit(){var w=emW();if(!w||w.getAttribute("data-i"))return;w.setAttribute("data-i","1");emTag();if(window.MutationObserver){new MutationObserver(function(ms){var a=false;ms.forEach(function(m){if(m.target.classList&&m.target.classList.contains("mxlm-l"))a=true});if(a){emTag();emPlan()}}).observe(w,{childList:true,subtree:true})}}
emInit();document.addEventListener("DOMContentLoaded",emInit);setTimeout(emInit,800);
HTML;
}

if ( function_exists( 'add_action' ) ) {
	// Selbsttätiges Speichern: nur Mahlzeiten und Mittel des Tages, alles andere im Eintrag bleibt unberührt
	// Mein Bedarf speichern: Angaben zur Person und Ernährungsform, Rückgabe der neue Bedarf
	add_action( 'wp_ajax_mxes_bedarf', function () {
		check_ajax_referer( 'mxlm' );
		if ( ! is_user_logged_in() || ! function_exists( 'mxtb_set' ) ) { wp_send_json_error( 'Kein Zugriff.' ); }
		wp_send_json_success( mxes_bedarf_speichern() );
	} );
	add_action( 'wp_ajax_mxes_save', function () {
		check_ajax_referer( 'mxlm' );
		if ( ! is_user_logged_in() || ! function_exists( 'mxtb_save_ern' ) ) { wp_send_json_error( 'Kein Zugriff.' ); }
		wp_send_json_success( array( 'html' => mxes_speichern() ) );
	} );
}
// Mahlzeiten und Mittel des Tages aus $_POST übernehmen. Rückgabe: Tabelle „Nährwerte des Tages“
function mxes_speichern() {
	$s = mxtb_set();
	$d = mxtb_datum( $_POST['d'] ?? '' );
	$fe = mxtb_felder( $s );
	$e = mxtb_eintraege();
	$neu = ! isset( $e[ $d ] ) || ! is_array( $e[ $d ] );
	$x = $neu ? array( 'st' => 0, 'en' => 0, 'tx' => '', 'f' => array(), 'ts' => current_time( 'timestamp' ), 'txl' => array() ) : $e[ $d ];
	if ( ! isset( $x['f'] ) || ! is_array( $x['f'] ) ) { $x['f'] = array(); }
	$x_alt = isset( $x['f']['mi_z'] ) && is_array( $x['f']['mi_z'] ) ? $x['f']['mi_z'] : array();
	if ( mxtb_ein( 'ernaehrung', $s ) ) { unset( $x['f']['ern_m'], $x['f']['ern_tags'], $x['f']['ern_reakt'], $x['f']['ern_anz'], $x['f']['ern_snack'] ); }
	if ( mxtb_ein( 'mittel', $s ) && ( ! empty( $s['mz'] ) || isset( $_POST['sup_da'] ) ) ) { unset( $x['f']['mi_z'], $x['f']['mi_tags'], $x['f']['mi_n'] ); }
	mxtb_save_ern( $x, $s, $fe );
	if ( mxtb_ein( 'ernaehrung', $s ) && isset( $_POST['f_ern_fasten'] ) ) { // Fasten steht im selben Bereich und speichert mit
		$fv = sanitize_text_field( wp_unslash( (string) $_POST['f_ern_fasten'] ) );
		if ( '' !== $fv && in_array( $fv, (array) ( $fe['ern_fasten'][2] ?? array() ), true ) ) { $x['f']['ern_fasten'] = $fv; } else { unset( $x['f']['ern_fasten'] ); }
	}
	mxtb_save_mittel( $x, $s, $x_alt );
	mxtb_set_save( $s );
	if ( ! $neu || $x['f'] ) {
		$e[ $d ] = $x;
		mxtb_eintraege_save( $e );
	}

	if ( function_exists( 'mxlm_ki_auffrischen' ) ) { mxlm_ki_auffrischen( $x['f'] ); }
	return mxlm_tag_html( $x['f'], $s );
}

function mxes_bedarf_speichern() {
	$s = mxtb_set();
	$roh = array();
	foreach ( array_merge( array( 'g', 'alter', 'kg', 'cm', 'akt', 'form', 'pf', 'pk', 'zl', 'wj', 'ks', 'eh' ), array_keys( mxlm_alltag() ) ) as $k ) { $roh[ $k ] = str_replace( ',', '.', sanitize_text_field( wp_unslash( (string) ( $_POST[ $k ] ?? '' ) ) ) ); }
	$s['bd'] = mxlm_bd( array( 'bd' => $roh ) );
	if ( isset( $_POST['berg'] ) && '' !== (string) $_POST['berg'] && function_exists( 'mxep_pref' ) ) { $s['ep'] = mxep_pref( array( 'ep' => array_merge( mxep_pref( $s ), array( 'berg' => '1' === (string) $_POST['berg'] ? 1 : 0 ) ) ) ); } // „Nach Dr. Eric Berg“ steht im Dropdown der Ernährungsform
	if ( 'w' !== $s['bd']['g'] ) { $s['bd']['wj'] = 0; $s['bd']['pf'] = ''; } // nur bei „Frau“ sichtbar
	mxtb_set_save( $s );
	$b = mxlm_bedarf( $s );
	$e = mxtb_eintraege();
	$d = mxtb_datum( $_POST['d'] ?? '' );
	$n = mxlm_formen()[ $b['form'] ];

	return array( 'kurz' => mxes_kurz( $s ), 'anp' => mxes_anp_html( $b ), 'text' => mxes_bedarf_text( $b ), 'note' => '🎯 ' . mxlm_bedarf_hinweis( $b ), 'b' => $b['b'], 'w' => $b['w'], 'max' => $b['max'], 'pers' => $b['pers'], 'name' => 'lowcarb' === $b['form'] ? 'Low Carb' : strtok( $n, ' ' ), 'html' => mxlm_tag_html( (array) ( $e[ $d ]['f'] ?? array() ), $s ) );
}
