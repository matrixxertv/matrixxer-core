<?php
/**
 * Nachtlabor zum Klartraum-Unterricht: Tag im Kloster (Tagesplan), Reality-Check-Zaehler, Wecker-Plan,
 * Fortschrittskurve, Traumzeichen-Verzeichnis, Wochenrueckblick mit Luna. Nur fuer die Admin-Person.
 */
defined( 'ABSPATH' ) || exit;

// ---------------------------------------------------------------------------
// Tagesplan wie im Kloster
// ---------------------------------------------------------------------------
function mxkl_plan_tag() {
	return array(
		'morgen' => array( '🌅 Morgen', array(
			'm1' => 'Still aufwachen: nicht bewegen, 60 Sekunden fragen „Was war gerade?“',
			'm2' => 'Traum aufgeschrieben (oder „Nichts erinnert“ eingetragen)',
			'm3' => 'Den Traum laut erzählt oder mit Luna durchgegangen',
		) ),
		'tag' => array( '☀️ Tagsüber', array(
			't1' => 'Reality Checks gemacht, mit echter Erwartung (Ziel: mindestens 10)',
			't2' => 'Dreimal kurz angehalten: Wo bin ich? Wie fühlt sich mein Körper an?',
			't3' => 'Bei Ungewöhnlichem oder starken Gefühlen einen Check gemacht',
			't4' => 'Check-in zum aktuellen Training ausgefüllt',
		) ),
		'abend' => array( '🌆 Abend', array(
			'a1' => 'Bildschirm eine Stunde vor dem Schlafen aus',
			'a2' => 'Kein Koffein am Nachmittag, nichts Schweres spät gegessen, wenig oder kein Alkohol',
			'a3' => 'Zimmer dunkel und kühl, Notizbuch und Stift bereit',
			'a4' => 'Abendrückblick rückwärts (3 Minuten)',
			'a5' => 'Einschlaf-Satz gesprochen, Traumzeichen vor dem inneren Auge',
		) ),
		'nacht' => array( '🌙 Nacht', array(
			'n1' => 'Wecker für das Traumfenster gestellt',
			'n2' => 'Beim nächtlichen Aufwachen ein Stichwort festgehalten',
			'n3' => 'Wach-zurück-ins-Bett-Technik gemacht (wenn dran)',
		) ),
	);
}
function mxkl_tag_alle() { $o = array(); foreach ( mxkl_plan_tag() as $b ) { foreach ( $b[1] as $k => $l ) { $o[ $k ] = $l; } } return $o; }
function mxkl_ticks() { $t = get_user_meta( get_current_user_id(), 'mxkl_tag', true ); return is_array( $t ) ? $t : array(); }
function mxkl_ticks_heute() { return (array) ( mxkl_ticks()[ current_time( 'Y-m-d' ) ] ?? array() ); }
add_action( 'admin_post_mxkt_tag', function () {
	mxkt_post_ok(); $t = mxkl_ticks(); $d = current_time( 'Y-m-d' );
	$t[ $d ] = array_values( array_intersect( array_map( 'sanitize_key', (array) ( $_POST['t'] ?? array() ) ), array_keys( mxkl_tag_alle() ) ) );
	ksort( $t ); update_user_meta( get_current_user_id(), 'mxkl_tag', array_slice( $t, -150, null, true ) );
	mxkt_zurueck( array( 'v' => 'tag', 'm' => 'ok' ) );
} );

// Reality-Check-Zaehler (der Zaehler der Community) als Karte
function mxkl_rc_karte() {
	if ( ! function_exists( 'mxz_c' ) ) { return ''; }
	$c = mxz_c( 'reality' ); if ( ! $c ) { return ''; }
	$s = mxz_stand( get_current_user_id(), $c );
	return '<div class="mxk-card mxkl-rc"><div style="display:flex;gap:14px;align-items:center;flex-wrap:wrap"><div style="font-size:34px;line-height:1">👁</div><div><b style="font-size:18px">Reality Checks heute: ' . (int) $s['heute'] . ( ! empty( $s['ziel'] ) ? ' von ' . (int) $s['ziel'] : '' ) . '</b><br><span class="mxk-small">' . (int) $s['woche'] . ' in den letzten 7 Tagen · ' . (int) $s['serie'] . ( 1 === (int) $s['serie'] ? ' Tag' : ' Tage' ) . ' in Folge · ' . (int) $s['gesamt'] . ' insgesamt</span></div></div><p class="mxk-small" style="margin:8px 0 0">Tippe oben bei jedem Check auf „+ 1“ im Zähler Reality Check. Ein Check zählt nur, wenn du wirklich anhältst und prüfst.</p></div>';
}

add_filter( 'mxkt_start_extra', function ( $h ) {
	$ticks = count( mxkl_ticks_heute() ); $ges = count( mxkl_tag_alle() );
	return $h . mxkl_rc_karte() . '<div class="mxk-card"><p style="margin:0"><a class="mxk-btn mxk-btn2" href="' . esc_url( mxkt_url( array( 'v' => 'tag' ) ) ) . '">☀️ Mein Tag im Kloster: ' . (int) $ticks . ' von ' . (int) $ges . ' Schritten heute</a></p></div>';
} );
add_filter( 'mxkt_hub_extra', function ( $h ) {
	return $h . '<a href="' . esc_url( mxkt_url( array( 'v' => 'tag' ) ) ) . '">☀️ Mein Tag im Kloster<small>Tagesplan von morgens bis in die Nacht, Wecker-Plan</small></a>'
		. '<a href="' . esc_url( mxkt_url( array( 'v' => 'labor' ) ) ) . '">🔬 Nachtlabor<small>Fortschritt, Traumzeichen, Wochenrückblick</small></a>';
} );

add_filter( 'mxkt_view', function ( $x, $v ) {
	if ( 'tag' === $v ) { return mxkl_tag_html(); }
	if ( 'labor' === $v ) { return mxkl_labor_html(); }
	return $x;
}, 10, 2 );

function mxkl_tag_html() {
	$ticks = mxkl_ticks_heute(); $alle = mxkl_tag_alle(); $n = count( $ticks );
	$h = '<div class="mxk-card"><h3>☀️ Mein Tag im Kloster</h3><p class="mxk-small">Als wärst du für diese Zeit in einem Kloster für luzides Träumen: Der ganze Tag dient dem Traum. Hake ab, was du heute gemacht hast. Du musst nicht alles schaffen; es zählt, dass der Tag eine Richtung hat.</p><p><b>' . (int) $n . ' von ' . count( $alle ) . '</b> Schritten heute</p></div>';
	$h .= mxkl_rc_karte();
	$h .= '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxkt_tag">' . wp_nonce_field( 'mxkt', '_wpnonce', true, false );
	foreach ( mxkl_plan_tag() as $b ) {
		$h .= '<div class="mxk-card"><h4 style="margin:0 0 8px">' . esc_html( $b[0] ) . '</h4><div class="mxkl-chk">';
		foreach ( $b[1] as $k => $l ) { $h .= '<label><input type="checkbox" name="t[]" value="' . esc_attr( $k ) . '"' . ( in_array( $k, $ticks, true ) ? ' checked' : '' ) . '><span>' . esc_html( $l ) . '</span></label>'; }
		$h .= '</div></div>';
	}
	$h .= '<p><button class="mxk-btn">Speichern</button></p></form>';
	// Wecker-Plan
	$h .= '<div class="mxk-card"><h4 style="margin:0 0 6px">⏰ Wecker-Plan für das Traumfenster</h4><p class="mxk-small">Träume sind am längsten und lebendigsten gegen Ende der Schlafzyklen. Gib ein, wann du ins Bett gehst, dann siehst du die besten Weckzeiten (etwa 15 Minuten Einschlafen sind eingerechnet).</p>'
		. '<label class="mxkt-l" for="mxkl-bett">Ich gehe ins Bett um</label><input type="time" id="mxkl-bett" value="23:00" style="max-width:160px;padding:10px 12px;border-radius:12px;border:1px solid #b9a6f5;font:inherit"><div id="mxkl-wz" style="margin-top:10px"></div>'
		. '<script>(function(){var i=document.getElementById("mxkl-bett"),o=document.getElementById("mxkl-wz");function p(n){return(n<10?"0":"")+n}function r(){var v=i.value.split(":");if(v.length<2){o.textContent="";return}var m=parseInt(v[0],10)*60+parseInt(v[1],10)+15,t=[[4.5,"nach 3 Zyklen: kurzer Weckversuch, gut für Stichwort und Erinnerung"],[6,"nach 4 Zyklen: das beste Fenster für Wach-zurück-ins-Bett (MILD, SSILD, WILD)"],[7.5,"nach 5 Zyklen: lange REM-Phase, die lebendigsten Träume, sanft aufwachen"]],h="";t.forEach(function(x){var u=(m+x[0]*60)%1440;h+="<div class=\\"mxkt-rang\\"><b>"+p(Math.floor(u/60))+":"+p(Math.round(u%60)%60)+" Uhr</b> <span class=\\"mxk-small\\">· "+x[1]+"</span></div>"});o.innerHTML=h}i.addEventListener("input",r);r()})();</script></div>';
	return mxkl_css() . $h;
}
function mxkl_css() {
	return '<style>.mxkl-chk label{display:flex;gap:10px;align-items:flex-start;padding:9px 0;border-top:1px solid #e6e0fa;cursor:pointer;text-align:left}.mxkl-chk label:first-child{border-top:0}.mxkl-chk input{margin-top:4px;width:20px;height:20px;flex:0 0 auto}.mxkl-chk span{line-height:1.4}.mxkl-zl{display:flex;justify-content:space-between;gap:10px;align-items:center;padding:9px 0;border-top:1px solid #e6e0fa}</style>';
}

// ---------------------------------------------------------------------------
// Nachtlabor: Fortschrittskurve, Traumzeichen, Wochenrueckblick
// ---------------------------------------------------------------------------
function mxkl_kurve_html() {
	$tr = mxkt_traeume( 70 ); $heute = current_time( 'timestamp' ); $tage = array();
	for ( $i = 55; $i >= 0; $i-- ) { $tage[] = wp_date( 'Y-m-d', $heute - $i * DAY_IN_SECONDS ); }
	$rec = array(); $kl = array(); foreach ( $tage as $d ) { $e = $tr[ $d ] ?? null; $rec[ $d ] = $e && 'nichts' !== $e['art'] ? 1 : 0; $kl[ $d ] = $e && 'klar' === $e['art'] ? 1 : 0; }
	$z28 = array_slice( $tage, -28 ); $v28 = array_slice( $tage, 0, 28 );
	$r28 = array_sum( array_intersect_key( $rec, array_flip( $z28 ) ) ); $rv = array_sum( array_intersect_key( $rec, array_flip( $v28 ) ) );
	$k28 = array_sum( array_intersect_key( $kl, array_flip( $z28 ) ) ); $kv = array_sum( array_intersect_key( $kl, array_flip( $v28 ) ) );
	$w = 560; $hh = 150; $bw = $w / 28; $svg = '<svg viewBox="0 0 ' . $w . ' ' . ( $hh + 22 ) . '" width="100%" role="img" aria-label="Traumerinnerung und Klarträume der letzten 28 Tage" style="max-width:640px">';
	$svg .= '<line x1="0" y1="' . $hh . '" x2="' . $w . '" y2="' . $hh . '" stroke="#b9a6f5" stroke-width="1"/>';
	$pts = array();
	foreach ( $z28 as $i => $d ) {
		$e = $tr[ $d ] ?? null; $x = $i * $bw; $kg = $e && 'nichts' !== $e['art'] ? max( 1, (int) $e['kl'] ) : 0; $bh = round( $kg / 5 * ( $hh - 20 ) );
		if ( $e && 'nichts' !== $e['art'] ) { $svg .= '<rect x="' . round( $x + 3, 1 ) . '" y="' . ( $hh - $bh ) . '" width="' . round( $bw - 6, 1 ) . '" height="' . $bh . '" rx="4" fill="' . ( $kl[ $d ] ? '#e5b93c' : '#7c4dff' ) . '"/>'; }
		else { $svg .= '<rect x="' . round( $x + 3, 1 ) . '" y="' . ( $hh - 4 ) . '" width="' . round( $bw - 6, 1 ) . '" height="4" rx="2" fill="#d9d2f5"/>'; }
		if ( $kl[ $d ] ) { $svg .= '<text x="' . round( $x + $bw / 2, 1 ) . '" y="' . ( $hh - $bh - 4 ) . '" font-size="13" text-anchor="middle">★</text>'; }
		// 7-Tage-Anteil der Tage mit Traum
		$von = max( 0, $i - 6 ); $s = 0; $n = 0; for ( $j = $von; $j <= $i; $j++ ) { $s += $rec[ $z28[ $j ] ]; $n++; }
		$pts[] = round( $x + $bw / 2, 1 ) . ',' . round( $hh - ( $s / max( 1, $n ) ) * ( $hh - 20 ), 1 );
	}
	$svg .= '<polyline points="' . implode( ' ', $pts ) . '" fill="none" stroke="#d03a38" stroke-width="2.5" stroke-linejoin="round"/>';
	$svg .= '<text x="0" y="' . ( $hh + 16 ) . '" font-size="11" fill="#5a567a">vor 28 Tagen</text><text x="' . $w . '" y="' . ( $hh + 16 ) . '" font-size="11" fill="#5a567a" text-anchor="end">heute</text></svg>';
	$vgl = $r28 > $rv ? 'Das sind mehr als in den 28 Tagen davor (' . $rv . ').' : ( $r28 < $rv ? 'In den 28 Tagen davor waren es ' . $rv . '.' : 'Genauso viele wie in den 28 Tagen davor.' );
	return '<div class="mxk-card"><h3>📈 Dein Fortschritt</h3><p>Letzte 28 Tage: Traum erinnert an <b>' . (int) $r28 . ' Tagen</b>. ' . esc_html( $vgl ) . ' Klarträume: <b>' . (int) $k28 . '</b>' . ( $kv ? ' (davor ' . (int) $kv . ')' : '' ) . '.</p>' . $svg
		. '<p class="mxk-small" style="margin:6px 0 0">Lila Säulen: Klarheit des Traums (1 bis 5) · Gold mit ★: Klartraum · graue Striche: nichts erinnert oder nichts eingetragen · rote Linie: Anteil der Tage mit Traum in den letzten 7 Tagen. Alles stammt aus deinem Traumprotokoll.</p></div>';
}

function mxkl_zeichen() { $z = get_user_meta( get_current_user_id(), 'mxkl_zeichen', true ); return is_array( $z ) ? $z : array(); }
add_action( 'admin_post_mxkt_zeichen', function () {
	mxkt_post_ok(); $z = mxkl_zeichen(); $was = sanitize_key( $_POST['was'] ?? '' );
	if ( 'add' === $was ) {
		$n = mb_substr( sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) ), 0, 60 ); $b = mb_substr( sanitize_textarea_field( wp_unslash( $_POST['note'] ?? '' ) ), 0, 300 );
		if ( '' !== $n ) { $z[] = array( 'n' => $n, 'b' => $b ); }
	} elseif ( 'del' === $was ) { $i = (int) ( $_POST['i'] ?? -1 ); if ( isset( $z[ $i ] ) ) { unset( $z[ $i ] ); $z = array_values( $z ); } }
	update_user_meta( get_current_user_id(), 'mxkl_zeichen', array_slice( $z, 0, 60 ) );
	mxkt_zurueck( array( 'v' => 'labor', 'm' => 'ok' ) );
} );
function mxkl_zeichen_html() {
	$z = mxkl_zeichen(); $tr = mxkt_traeume( 400 );
	$h = '<div class="mxk-card"><h3>🗝 Deine Traumzeichen</h3><p class="mxk-small">Dinge, Orte, Menschen oder Gefühle, die in deinen Träumen immer wiederkommen. Sie werden deine besten Auslöser. Luna kennt diese Liste und arbeitet damit. Die Zahl zeigt, in wie vielen Traumeinträgen das Wort vorkommt.</p>';
	if ( ! $z ) { $h .= '<p class="mxk-small">Noch keine Traumzeichen. Trag unten das erste ein.</p>'; }
	foreach ( $z as $i => $x ) {
		$n = 0; foreach ( $tr as $e ) { if ( '' !== $x['n'] && false !== mb_stripos( $e['tx'], $x['n'] ) ) { $n++; } }
		$h .= '<div class="mxkl-zl"><div><b>' . esc_html( $x['n'] ) . '</b> <span class="mxk-small">· in ' . (int) $n . ' Träumen</span>' . ( '' !== $x['b'] ? '<br><span class="mxk-small">' . esc_html( $x['b'] ) . '</span>' : '' ) . '</div>' . mxkt_form( 'mxkt_zeichen', array( 'was' => 'del', 'i' => $i ), 'Entfernen', 'mxk-btn mxk-btn2' ) . '</div>';
	}
	$h .= '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="margin-top:12px"><input type="hidden" name="action" value="mxkt_zeichen"><input type="hidden" name="was" value="add">' . wp_nonce_field( 'mxkt', '_wpnonce', true, false )
		. '<label class="mxkt-l" for="mxkl-zn">Neues Traumzeichen</label><input type="text" id="mxkl-zn" name="name" maxlength="60" placeholder="zum Beispiel Wasser, eine Treppe, meine Mutter, Fliegen">'
		. '<label class="mxkt-l" for="mxkl-zb">Was daran ist besonders? (freiwillig)</label><textarea id="mxkl-zb" name="note" maxlength="300" style="min-height:70px"></textarea><p style="margin-top:10px"><button class="mxk-btn">Hinzufügen</button></p></form></div>';
	return $h;
}

function mxkl_labor_html() {
	$h = '<div class="mxk-card"><h3>🔬 Dein Nachtlabor</h3><p class="mxk-small">Hier siehst du, was in deinen Nächten passiert: Fortschritt, wiederkehrende Traumzeichen, was deine Erinnerung beeinflusst, und der Wochenrückblick mit Luna.</p><p style="margin:0"><a class="mxk-btn" href="' . esc_url( mxkt_url( array( 'v' => 'gespraech', 'k' => 'woche' ) ) ) . '">🗓 Wochenrückblick mit Luna</a></p></div>';
	$h .= mxkl_kurve_html() . mxkl_zeichen_html() . mxkt_faktoren_html();
	return mxkl_css() . $h;
}

// ---------------------------------------------------------------------------
// Luna kennt Traumzeichen, Tagesplan und die letzte Woche
// ---------------------------------------------------------------------------
add_filter( 'mxkt_system_extra', function ( $s, $k ) {
	$z = mxkl_zeichen(); $o = '';
	if ( $z ) { $t = array(); foreach ( $z as $x ) { $t[] = $x['n'] . ( '' !== $x['b'] ? ' (' . $x['b'] . ')' : '' ); } $o .= "\nIhre selbst eingetragenen Traumzeichen: " . implode( '; ', $t ) . ".\n"; }
	$o .= "\nIhr Alltag ist als Nachtlabor aufgebaut, wie ein Kloster für luzides Träumen: Tagesplan mit Morgen, Tagsüber, Abend und Nacht, ein Reality-Check-Zähler und ein Wecker-Plan fürs Traumfenster. Beziehe dich darauf, wenn es passt.\n";
	if ( 'woche' === $k ) {
		$tick = mxkl_ticks(); $lg = mxkt_log(); $tr = mxkt_traeume( 10 ); $gz = count( mxkl_tag_alle() ); $t = current_time( 'timestamp' ); $zl = '';
		for ( $i = 6; $i >= 0; $i-- ) {
			$d = wp_date( 'Y-m-d', $t - $i * DAY_IN_SECONDS ); $e = $tr[ $d ] ?? null;
			$zl .= '- ' . wp_date( 'j.n.', $t - $i * DAY_IN_SECONDS ) . ': Tagesplan ' . count( (array) ( $tick[ $d ] ?? array() ) ) . ' von ' . $gz . ', ' . ( isset( $lg[ $d ] ) ? 'Check-in gemacht' : 'kein Check-in' ) . ', Traumprotokoll: ' . ( $e ? ( 'nichts' === $e['art'] ? 'nichts erinnert' : ( 'klar' === $e['art'] ? 'KLARTRAUM' : 'Traum' ) . ', Klarheit ' . (int) $e['kl'] ) : 'kein Eintrag' ) . ( ! empty( $lg[ $d ]['_f'] ) ? ', Nacht-Faktoren: ' . implode( '+', $lg[ $d ]['_f'] ) : '' ) . "\n";
		}
		$o .= "\nDIESES GESPRÄCH ist der Wochenrückblick. Ihre letzten 7 Tage:\n" . $zl . "Führe sie durch den Rückblick: Erst fragen, wie die Woche für sie war. Dann gemeinsam: Was hat gewirkt? Was war schwer? Welche Muster siehst du in den Daten (nenne konkrete Tage)? Zum Schluss ein klarer Plan für die nächsten 7 Tage mit höchstens drei Schwerpunkten. Sei ehrlich, wenn die Daten dünn sind.\n";
	}
	return $s . $o;
}, 10, 2 );
