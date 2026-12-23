<?php
/* Matrixxer Core – Modul: Wandel mit Alma als EINE Seite (seit 1.643.0)
   Links der Weg (Gespräche, Kurs, Mein Raum), in der Mitte die Bühne. Seit 1.683.0 hat Mein Raum sieben Punkte (Überblick, Sätze, Stärken, Meine Version, Verlauf, Beweise & Stand, Gedächtnis), jeder Inhalt steht nur einmal.
   Nichts lädt mehr eine neue Seite: Jeder Punkt im Weg öffnet seinen Raum in der Bühne (Ajax), Links und Formulare
   in der Bühne bleiben auf der Seite. Die Inhalte der Räume sind die bisherigen Ansichten (Module 71, 72, 72a, 72b, 81, 91, 92),
   es geht also keine Funktion verloren. Mit ?alt=1 an der Adresse kommt die alte Ansicht (zum Vergleichen).
   Ernte = alles, was Alma aus dem Gespräch mitnimmt: Vorschläge zum Bestätigen, heute Festgehaltenes, tragender Satz, Stärken. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function mxb_erlaubt() { return array( 'v', 't', 'sz', 'art', 'wt', 'tm', 'z', 'w', 'raum', 'los', 'wp', 'sn', 'dd', 'dds', 'asp', 'kd', 'gk' ); }

// ---------------------------------------------------------------------------
// Räume (Inhalt der Bühne und der Ernte)
// ---------------------------------------------------------------------------
function mxb_bild( $n ) {
	return defined( 'MXC_FILE' ) && function_exists( 'plugins_url' ) ? plugins_url( 'img/wandel/' . $n . '.webp', MXC_FILE ) . '?v=' . ( defined( 'MXC_VERSION' ) ? MXC_VERSION : '1' ) : '';
}

// Die Übersicht: Garten mit dem Wandel von Raupe über Kokon zum Schmetterling
function mxb_heute_html() {
	$nm = function_exists( 'mxtf_name' ) ? mxtf_name() : 'Alma';
	$u = wp_get_current_user(); $vn = trim( (string) ( $u->first_name ?: $u->display_name ) );
	$ln = function ( $p, $cls, $in ) { $q = array(); parse_str( $p, $q ); return '<a class="' . $cls . '" data-p="' . esc_attr( $p ) . '" href="' . esc_url( mxtf_url( $q ) ) . '">' . $in . '</a>'; };
	$fmt = function ( $x ) { return str_replace( '.', ',', (string) $x ); };
	// Raupe (im Grundkurs), Kokon (Grundkurs geschafft oder ab dem ersten integrierten Thema), Schmetterling (ab dem fünften integrierten Thema)
	$nx = function_exists( 'mxtf_naechste' ) ? mxtf_naechste() : null; $tz0 = function_exists( 'mxth_zahlen' ) ? mxth_zahlen() : array( 'arbeit' => 0, 'integriert' => 0 );
	$gs = function_exists( 'mxagk_ok' ) && mxagk_ok() && function_exists( 'mxagk_stand' ) ? mxagk_stand( mxagk_player() ) : array( 0, 0 ); $gfertig = $gs[1] > 0 && $gs[0] >= $gs[1]; $gn = $gs[1] > 0 ? mxagk_naechste() : '';
	$ph = $tz0['integriert'] >= 5 ? 2 : ( $tz0['integriert'] > 0 || $gfertig ? 1 : 0 ); // Kokon auch, wenn der Grundkurs geschafft ist
	$fr = 0 === $ph && $gs[1] > 0 ? $gs[0] / $gs[1] : min( 1, $tz0['integriert'] / 5 );
	$phs = 0 === $ph && $gs[1] > 0 ? (int) $gs[0] . ' von ' . (int) $gs[1] . ' Lektionen' : (int) $tz0['integriert'] . ( 1 === (int) $tz0['integriert'] ? ' Thema' : ' Themen' ) . ' integriert';
	$phn = array( array( 'Raupe', 'Erkunden', 'raupe', '🐛' ), array( 'Kokon', 'Auflösen', 'kokon', '🌙' ), array( 'Schmetterling', 'Verkörpern', 'falter', '🦋' ) );
	$pos = min( 96, max( 4, (int) round( 100 * $fr ) ) );
	$stops = '';
	foreach ( $phn as $i => $s ) {
		$stops .= '<div class="mxg-st' . ( $i === $ph ? ' hier' : '' ) . ( $i < $ph ? ' fertig' : '' ) . '"><span class="mxg-bild"><img src="' . esc_url( mxb_bild( $s[2] ) ) . '" alt="" loading="lazy"><i>' . $s[3] . '</i></span><b>' . esc_html( $s[0] ) . '</b><small>' . esc_html( $s[1] ) . '</small>' . ( $i === $ph ? '<u>du bist hier</u>' : '' ) . '</div>';
	}
	// Weiter-Knopf
	$weiter = $nx ? $ln( 'v=sitzung&sz=' . $nx[0]['id'], 'mxg-btn gold', 'Weiter: ' . esc_html( mb_strimwidth( (string) $nx[0]['titel'], 0, 34, '…' ) ) . ' ›' ) : $ln( 'v=pfad', 'mxg-btn gold', 'Thema wählen ›' );
	if ( ! $nx && '' !== $gn ) { $weiter = $ln( mxagk_p( mxagk_begonnen() ? $gn : 'einfuehrung' ), 'mxg-btn gold', mxagk_begonnen() ? 'Weiter: ' . esc_html( mxagk_kapname( $gn ) ) . ' ›' : 'Mit dem Grundkurs beginnen ›' ); }
	// Schmetterling: vier Flügel
	$sa = function_exists( 'mxen_aktuell' ) ? mxen_aktuell( 'tragsatz' ) : null; $st_ = function_exists( 'mxen_aktuell' ) ? mxen_aktuell( 'staerken' ) : null;
	$gel = 0; if ( function_exists( 'mxtf_sitzungen' ) ) { $al = mxtf_sitzungen(); $pp = mxtf_prog(); foreach ( (array) $pp['done'] as $id => $d ) { if ( ! empty( $d['geloest'] ) && in_array( $al[ $id ]['typ'] ?? '', array( 'sitzung', 'positiv' ), true ) ) { $gel++; } } }
	$rit = 0; if ( function_exists( 'mxwt_tage' ) ) { foreach ( mxwt_tage() as $tg ) { $rit += count( (array) ( $tg['ritual'] ?? array() ) ); } }
	$kurz = function ( $a, $n ) { return $a ? esc_html( mb_strimwidth( str_replace( "\n", ' · ', (string) $a['t'] ), 0, $n, ' …' ) ) : ''; };
	$fl = array(
		array( 'Satz', '🌟', 'v=weg', (bool) $sa, $sa ? $kurz( $sa, 70 ) : 'Noch kein tragender Satz', '#ffd86b' ),
		array( 'Stärken', '⭐', 'v=weg', (bool) $st_, ( function_exists( 'mxen_top5' ) && mxen_top5( 5 ) ? implode( ' · ', mxen_top5( 5 ) ) : ( $st_ ? $kurz( $st_, 70 ) : 'Noch keine festgehalten' ) ), '#ff7ad0' ),
		array( 'Beweise', '📏', 'v=beweis', $gel > 0, $gel > 0 ? $gel . ( 1 === $gel ? ' Thema gelöst' : ' Themen gelöst' ) : 'Kommen mit deinen Themen', '#4de8d4' ),
		array( 'Rituale', '🕯', 'v=tage', $rit > 0, $rit > 0 ? $rit . ' festgehalten' : 'Noch keine', '#c9a8ff' ),
	);
	$fk = ''; $svg = '<svg viewBox="0 0 120 90" class="mxg-sv" aria-hidden="true"><path d="M60 45 C40 10 6 12 10 40 C12 56 38 56 60 45Z" fill="' . ( $fl[0][3] ? $fl[0][5] : 'none' ) . '"/><path d="M60 45 C80 10 114 12 110 40 C108 56 82 56 60 45Z" fill="' . ( $fl[1][3] ? $fl[1][5] : 'none' ) . '"/><path d="M60 47 C36 56 14 62 24 78 C36 90 54 70 60 47Z" fill="' . ( $fl[2][3] ? $fl[2][5] : 'none' ) . '"/><path d="M60 47 C84 56 106 62 96 78 C84 90 66 70 60 47Z" fill="' . ( $fl[3][3] ? $fl[3][5] : 'none' ) . '"/><rect x="58" y="30" width="4" height="40" rx="2" class="k"/></svg>';
	foreach ( $fl as $f ) { $fk .= $ln( $f[2], 'mxg-fl' . ( $f[3] ? ' an' : '' ), '<i style="--c:' . $f[5] . '">' . $f[1] . '</i><b>' . esc_html( $f[0] ) . '</b><small>' . $f[4] . '</small>' ); }
	// Wartet auf dich
	$nv = function_exists( 'mxen_vor' ) ? count( (array) mxen_vor() ) : 0; $ntr = 0;
	if ( function_exists( 'mxwt_tage' ) ) { $tg = mxwt_tage(); $ntr = count( (array) ( ( $tg[ current_time( 'Y-m-d' ) ] ?? array() )['trigger'] ?? array() ) ); }
	$wart = '<ul class="mxg-wl">'
		. '<li><b>' . (int) $nv . '</b> ' . ( 1 === $nv ? 'Vorschlag wartet' : 'Vorschläge warten' ) . ' auf dein Okay <small>(Sätze, Stärken)</small></li>'
		. '<li><b>' . (int) $ntr . '</b> ' . ( 1 === $ntr ? 'Trigger' : 'Trigger' ) . ' heute festgehalten</li></ul>'
		. $ln( 'v=weg', 'mxg-btn', '🌾 Zu den Vorschlägen ›' );
	// Selbstwert
	$w = ''; $swk = 'noch kein Wert';
	if ( function_exists( 'mxab_start' ) ) {
		$s0 = mxab_start(); $l0 = mxab_letzte(); $a = ! empty( $s0['w'] ) ? mxab_mittel( $s0['w'] ) : 0; $j = ! empty( $l0['w'] ) ? mxab_mittel( $l0['w'] ) : 0; $v = $j ?: $a;
		$swk = $a ? 'Start ' . $fmt( $a ) . ( $j ? ' → ' . $fmt( $j ) : '' ) : 'noch kein Wert';
		$sap = ! $a ? '🌰' : ( $v < 4.5 ? '🌱' : ( $v < 7 ? '🌿' : '🌳' ) );
		$w = '<div class="mxg-sw"><span class="mxg-sap">' . $sap . '</span><div>' . ( $a ? '<b>Start ' . esc_html( $fmt( $a ) ) . '</b>' . ( $j ? ' → <b>jetzt ' . esc_html( $fmt( $j ) ) . '</b>' : '' ) . '<small>Ø von 10, höher ist besser</small>' : '<b>Noch kein Ausgangswert</b><small>Mit „Wo stehe ich?“ legst du ihn fest.</small>' ) . '</div></div>'
			. $ln( 'v=beweis', 'mxg-btn', 'Meine Werte ansehen ›' );
	}
	// Ernte direkt auf dem Start (seit 1.659.0): heute Festgehaltenes und was schon trägt. Die Vorschläge zum Bestätigen bleiben in „Wartet auf dich“.
	$ernte = ''; $ez = ''; $tz = ''; $tz2 = '';
	if ( function_exists( 'mxwt_tage' ) && function_exists( 'mxwt_typen' ) ) {
		$tg = mxwt_tage(); $heute = $tg[ current_time( 'Y-m-d' ) ] ?? array(); $ty = mxwt_typen();
		foreach ( (array) $heute as $typ => $l ) { if ( ! isset( $ty[ $typ ] ) ) { continue; } foreach ( (array) $l as $e ) { $ez .= '<li><span>' . esc_html( $ty[ $typ ][0] ) . '</span> <b>' . esc_html( $ty[ $typ ][1] ) . '</b><br>' . esc_html( mb_strimwidth( (string) ( $e['t'] ?? '' ), 0, 140, ' …' ) ) . '</li>'; } }
	}
	if ( function_exists( 'mxen_aktuell' ) && function_exists( 'mxen_punkte' ) ) {
		foreach ( array( 'tragsatz' ) as $k ) { $a = mxen_aktuell( $k ); $pk = mxen_punkte()[ $k ] ?? null; if ( ! $a || ! $pk ) { continue; } $tz .= '<li><span>' . esc_html( $pk[0] ) . '</span> <b>' . esc_html( $pk[1] ) . '</b><br>' . esc_html( mb_strimwidth( str_replace( "\n", ' · ', (string) $a['t'] ), 0, 200, ' …' ) ) . '</li>';  $tz2 .= '<li>' . esc_html( mb_strimwidth( str_replace( "\n", ' · ', (string) $a['t'] ), 0, 200, ' …' ) ) . '</li>'; }
	}
	if ( function_exists( 'mxwt_tage' ) || function_exists( 'mxen_aktuell' ) ) {
		$ernte = '<section class="mxg-k mxg-ern"><h3>🌾 Meine Ernte</h3><div class="mxg-eg" style="grid-template-columns:1fr">'
			. '<div class="mxg-ek"><h4>Heute festgehalten</h4>' . ( '' !== $ez ? '<ul class="mxg-el">' . $ez . '</ul>' : '<p class="mxg-s">Noch nichts. Was im Gespräch auffällt (Trigger, Rückfall, Erfolg), landet hier.</p>' ) . '</div>'
			. '</div></section>';
	}
	$unten = '';
	if ( function_exists( 'mxfa_kacheln_html' ) ) {
		$unten = '<div class="mxg-un">' . mxfa_kacheln_html( array(
			array( 'id' => 'wart', 'ic' => '🌾', 't' => 'Wartet auf dich', 'st' => (int) $nv . ( 1 === $nv ? ' Vorschlag' : ' Vorschläge' ) . ', ' . (int) $ntr . ' Trigger heute', 'an' => $nv > 0, 'html' => $wart ),
			array( 'id' => 'wert', 'ic' => '🌱', 't' => 'Mein Selbstwert', 'st' => $swk, 'an' => false, 'html' => '' !== $w ? $w : '<p class="mxg-s">Noch kein Ausgangswert.</p>' ),
		) ) . '</div>';
	}
	if ( '' === $unten ) {
		$unten = '<div class="mxg-gitter"><section class="mxg-k"><h3>Wartet auf dich</h3>' . $wart . '</section><section class="mxg-k"><h3>Mein Selbstwert</h3>' . $w . '</section></div>';
	}
	$mk = function ( $ic, $t, $s, $p ) use ( $ln ) { return $ln( $p, 'mxg-hk', '<i>' . $ic . '</i><span><b>' . esc_html( $t ) . '</b><small>' . esc_html( $s ) . '</small></span>' ); };
	$bg = esc_url( mxb_bild( 'bg' ) );
	$h = mxb_heute_css();
	$h .= '<style>.mxg-wk{margin-top:12px}.mxg-wkr{display:grid;grid-template-columns:auto minmax(0,1fr);gap:16px;align-items:start}.mxg-wkt2{min-width:0;padding:10px 14px;border:1px solid var(--kr);border-radius:14px;background:rgba(255,255,255,.6)}.mxg-wkt2 h4{margin:0 0 6px;font-size:1rem}.mxg-wkt2 li,.mxg-wkt2 p{color:var(--tx)!important;-webkit-text-fill-color:var(--tx)!important}.mxg-wkt2 h4,.mxg-wkt2 b{color:var(--g)!important;-webkit-text-fill-color:var(--g)!important}.mxg-wkt2 .mxg-el{margin:0;padding:0;list-style:none}.mxg-wkt2 .mxg-el li{font-size:.9rem;display:-webkit-box;-webkit-line-clamp:3;-webkit-box-orient:vertical;overflow:hidden}@media(max-width:700px){.mxg-wkr{grid-template-columns:1fr}}.mxg-wk1{display:grid;grid-template-columns:120px 1fr;gap:14px;align-items:center;margin:0 0 10px}.mxg-wkm{text-align:center}.mxg-wkm b{display:block;color:var(--tx)}.mxg-wkm small{display:block;color:var(--m);font-size:.78rem}.mxg-wk .mxg-ring{width:96px;height:96px;margin:0 auto 4px;padding:5px}.mxg-wk .mxg-ring .mxg-bild{width:100%!important;height:100%!important;margin:0!important;aspect-ratio:1}.mxg-wkr h3{margin:0 0 8px}.mxg-wkr .mxg-btn{display:block;text-align:center}.mxg-h3{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px;margin:0 0 12px}.mxg-h3 .mxg-hk{min-height:0;padding:9px 11px}.mxg-un{margin:12px 0}@media(max-width:700px){.mxg-h3{grid-template-columns:1fr}.mxg-wk1{grid-template-columns:90px 1fr}}.mxg-wk .mxg-wkt{display:flex;align-items:center;gap:10px;margin:0 0 6px}.mxg-wk .mxg-wkt h3{margin:0;flex:1}.mxg-wk .mxg-wkt span{font-size:.85rem;color:var(--m)}.mxg-wk .mxg-sv{width:34px;height:auto}.mxg-wk .mxg-pfad{display:block!important;margin:2px 0 8px}.mxg-wk .mxg-sts{grid-template-columns:repeat(3,minmax(0,1fr))!important;gap:6px;margin:0 0 10px}.mxg-wk .mxg-st{display:block!important;text-align:center!important}.mxg-wk .mxg-bild{width:46px!important;margin:0 auto 3px!important;grid-row:auto!important}.mxg-wk .mxg-bild i{font-size:1.3rem!important;line-height:2!important}.mxg-wk .mxg-st b{font-size:.9rem}.mxg-wk .mxg-st small{font-size:.74rem}.mxg-wk .mxg-st u{display:none}.mxg-fg4{grid-template-columns:repeat(4,minmax(0,1fr))!important;gap:6px!important}.mxg-wk .mxg-fl{min-height:0;padding:7px 9px}.mxg-wk .mxg-fl i{font-size:1.05rem}.mxg-wk .mxg-fl b{font-size:.88rem}.mxg-wk .mxg-fl small{font-size:.72rem;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}@media(max-width:700px){.mxg-fg4{grid-template-columns:repeat(2,minmax(0,1fr))!important}}</style>';
	$gk = '';
	if ( $gs[1] > 0 ) { $gk = $ln( 'v=grundkurs&gk=einfuehrung', 'mxg-hk', '<i>📚</i><span><b>Grundkurs</b><small>' . ( mxagk_begonnen() ? '' : '<strong class="mxg-sh">Starte hier</strong>' ) . ( $gfertig ? 'Geschafft ✓, zum Nachlesen offen' : (int) $gs[0] . ' von ' . (int) $gs[1] . ' Lektionen' ) . '</small></span>' ); }
	$tk = $mk( '🧭', 'Meine Themen', $tz0['arbeit'] || $tz0['integriert'] ? $tz0['arbeit'] . ' in Arbeit, ' . $tz0['integriert'] . ' integriert' : ( function_exists( 'mxth_empfehlung_offen' ) && mxth_empfehlung_offen() ? 'Am besten nach Grundkurs Teil 1 und 2' : 'Thema wählen und auflösen' ), 'v=pfad' );
	$h .= '<style>.mxg .mxg-h3.mxg-h4{grid-template-columns:repeat(2,minmax(0,1fr))}.mxg .mxg-hk .mxg-sh{display:block;color:#7dffb0!important;-webkit-text-fill-color:#7dffb0!important;font-weight:800;font-size:.95rem;margin-bottom:1px}html body .mxb-wrap .mxg-wk .mxg-ring{width:96px;height:96px;padding:5px;margin:0 auto 6px}html body .mxb-wrap .mxg-wk .mxg-wkl,html body .mxb-wrap .mxg-wk .mxg-wkr{min-width:0}html body .mxb-wrap .mxg-wk a.mxg-btn{height:auto;padding:10px 18px;white-space:normal}.mxg .mxfa-grid{grid-template-columns:1fr}.mxg .mxg-un{margin-top:12px}</style>';
	$h .= '<div class="mxg" data-v="foto" style="--bg:url(\'' . $bg . '\')">'
		. '<section class="mxg-hero"><div class="mxg-gr"><h2>Hallo' . ( '' !== $vn ? ' ' . esc_html( $vn ) : '' ) . '</h2><p>Schön, dass du da bist. Dein Garten wächst, Schritt für Schritt.</p></div>'
		. ( function_exists( 'mxp_intro_html' ) ? mxp_intro_html( 'alma' ) : '' )
		. '<div class="mxg-weg mxg-wk"><div class="mxg-wk1"><div class="mxg-wkm"><div class="mxg-ring" style="--w:' . (int) round( 360 * $fr ) . 'deg"><span class="mxg-bild"><img src="' . esc_url( mxb_bild( $phn[ $ph ][2] ) ) . '" alt="" loading="lazy"><i>' . $phn[ $ph ][3] . '</i></span></div><b>' . esc_html( $phn[ $ph ][0] ) . '</b><small>' . esc_html( $phs ) . '</small></div><div class="mxg-wkr"><div class="mxg-wkl"><h3>Dein Wandel</h3>' . $weiter . '</div><div class="mxg-wkt2"><h4>🌟 Das trägt mich schon</h4>' . ( '' !== $tz ? '<ul class="mxg-el">' . $tz2 . '</ul>' : '<p class="mxg-s">Hier steht später dein tragender Satz, ein Satz, der dich trägt. Er entsteht im Gespräch mit Alma, und du bestätigst ihn selbst.</p>' ) . '</div></div></div>'
		. '<div class="mxg-h3 mxg-h4">' . $gk . $tk . $mk( '💬', 'Mit ' . $nm . ' sprechen', 'Frei oder zu einem Eintrag', 'v=begleiter' ) . $mk( '🌿', 'Mein Raum', 'Sätze, Stärken, Verlauf', 'v=weg' ) . '</div>'
		. '</section></div>';

	return $h;
}

function mxb_heute_css( $mehr = array() ) {
	$c = array(
		'.mxg{--tx:#2f4a2a;--k:#fffaf0;--kr:#b88a2e;--g:#d9b95f;--m:#6f8a52;position:relative;border-radius:20px;overflow:hidden;padding:14px;background:linear-gradient(#fdf6e3,#e3efc9 60%,#cfe3b0);color:var(--tx)}',
		'.mxg[data-v=leuchtend]{--tx:#f6efd6;--k:rgba(7,40,44,.88);--kr:#e8c768;--g:#ffd86b;--m:#9be8c8;background:linear-gradient(160deg,#241047,#0f4a55 55%,#062a22)}',
		'.mxg[data-v=foto]{--tx:#ffffff;--k:rgba(96,48,190,.40);--kr:rgba(112,255,224,.9);--g:#ffe27a;--m:#e0d4ff;background:radial-gradient(ellipse at 50% 0%,rgba(255,214,110,.95),transparent 52%),radial-gradient(circle at 8% 38%,rgba(255,150,70,.55),transparent 42%),radial-gradient(circle at 94% 55%,rgba(255,220,120,.6),transparent 44%),radial-gradient(circle at 50% 100%,rgba(255,196,90,.8),transparent 52%),radial-gradient(circle at 12% 8%,rgba(255,70,200,.55),transparent 44%),radial-gradient(circle at 92% 22%,rgba(30,240,205,.5),transparent 44%),radial-gradient(ellipse at 50% 78%,rgba(255,226,140,.75),transparent 55%),radial-gradient(circle at 15% 70%,rgba(255,120,210,.5),transparent 45%),radial-gradient(circle at 88% 82%,rgba(60,245,215,.55),transparent 45%),linear-gradient(rgba(110,40,185,.52),rgba(20,150,130,.58)),#10206a var(--bg) center/cover no-repeat}.mxg[data-v=foto] .mxg-weg,.mxg[data-v=foto] .mxg-k,.mxg[data-v=foto] a.mxg-hk{box-shadow:0 0 0 1px rgba(255,255,255,.25) inset,0 0 30px rgba(255,214,120,.55),0 0 14px rgba(60,240,210,.35)}.mxg[data-v=foto] .mxg-hk,.mxg[data-v=foto] .mxg-fl,.mxg[data-v=foto] .mxg-ek,.mxg[data-v=foto] .mxg-wkt2{box-shadow:0 0 22px rgba(255,208,110,.55)}.mxg[data-v=foto] .mxg-fl,.mxg[data-v=foto] .mxg-ek,.mxg[data-v=foto] .mxg-wkt2{background:rgba(100,52,195,.40);border-color:rgba(255,206,120,.95)}.mxg[data-v=foto] .mxg-fl.an{background:rgba(255,226,122,.26)}.mxg[data-v=foto] .mxg-st u,.mxg[data-v=foto] .mxg-wl b{background:#ffe27a;color:#2b1f00}.mxg[data-v=foto] .mxg-gr h2{text-shadow:0 0 18px rgba(112,255,224,.7)}.mxg[data-v=foto] .mxg-gr p{color:#e0d4ff}.mxg[data-v=foto] .mxg-pfad{background:rgba(255,255,255,.2)}.mxg[data-v=foto] .mxg-pfad i{background:linear-gradient(90deg,#46f0c8,#ffe27a,#ff6fd0);box-shadow:0 0 12px rgba(112,255,224,.8)}.mxg[data-v=foto] .mxg-st.hier .mxg-bild,.mxg[data-v=foto] .mxg-wk .mxg-ring{box-shadow:0 0 0 4px rgba(255,216,110,.45),0 0 30px rgba(255,214,110,.95)}',
		'.mxg-vs{display:flex;gap:6px;align-items:center;justify-content:flex-end;margin:0 0 10px;font-size:12px;opacity:.9}.mxg-vs button{padding:5px 10px;border-radius:999px;border:1px solid var(--kr);background:transparent;color:inherit;font:inherit;font-size:12px;cursor:pointer}.mxg-vs button.on{background:var(--g);color:#2b1f00}',
		'.mxg-hero{padding:6px 4px 16px}.mxg-gr h2{margin:0;font-size:1.9rem;line-height:1.15;color:var(--tx)!important;-webkit-text-fill-color:var(--tx)!important}.mxg-gr p{margin:4px 0 14px;color:var(--m);font-size:1.02rem}',
		'.mxg-weg{padding:14px 14px 10px;border-radius:18px;background:var(--k);border:1px solid var(--kr)}.mxg[data-v=foto] .mxg-weg,.mxg[data-v=foto] .mxg-k{backdrop-filter:blur(8px);-webkit-backdrop-filter:blur(8px)}',
		'.mxg-weg h3,.mxg-k h3{margin:0 0 8px;font-size:1.05rem;color:var(--g)!important;-webkit-text-fill-color:var(--g)!important}.mxg[data-v=hell] .mxg-weg h3,.mxg[data-v=hell] .mxg-k h3{color:#8a6a1c!important;-webkit-text-fill-color:#8a6a1c!important}',
		'.mxg-pfad{height:6px;border-radius:99px;background:rgba(127,127,127,.25);margin:4px 8% 12px;position:relative}.mxg-pfad i{display:block;height:100%;border-radius:99px;background:linear-gradient(90deg,#8bd35e,var(--g),#ff7ad0)}',
		'.mxg-sts{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px}.mxg-st{text-align:center;position:relative;opacity:.72}.mxg-st.hier,.mxg-st.fertig{opacity:1}',
		'.mxg-bild{display:block;width:min(120px,100%);aspect-ratio:1;margin:0 auto 6px;border-radius:50%;overflow:hidden;border:2px solid var(--kr)}.mxg-st.hier .mxg-bild{box-shadow:0 0 0 4px rgba(255,216,107,.35),0 0 22px rgba(255,216,107,.6)}.mxg-bild img{width:100%;height:100%;object-fit:cover;display:block}.mxg-bild i{display:none;font-style:normal;font-size:2.4rem;line-height:1.9}',
		'.mxg:not([data-v=foto]) .mxg-bild img{display:none}.mxg:not([data-v=foto]) .mxg-bild i{display:block;text-align:center}',
		'.mxg-st b{display:block;color:var(--tx);font-size:.98rem}.mxg-st small{display:block;color:var(--m);font-size:.8rem}.mxg-st u{display:inline-block;margin-top:4px;padding:2px 10px;border-radius:99px;background:var(--g);color:#2b1f00;font-size:.75rem;font-weight:800;text-decoration:none}',
		'.mxg-bt{display:flex;flex-wrap:wrap;gap:10px;margin-top:14px}',
		'.mxg-ern{margin-top:14px}.mxg-eg{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}.mxg-ek{padding:12px 14px;border-radius:14px;background:rgba(127,127,127,.12);border:1px solid var(--kr);box-sizing:border-box}.mxg-ek h4{margin:0 0 8px;font-size:1rem;color:var(--g)!important;-webkit-text-fill-color:var(--g)!important}.mxg-el{margin:0 0 10px;padding:0;list-style:none}.mxg-el li{margin:0 0 9px;font-size:.93rem;line-height:1.4;color:var(--tx)}.mxg-ek .mxg-s{margin:0 0 10px}',
		'.mxg-gitter{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}',
		'.mxg-k{padding:14px 16px;border-radius:18px;background:var(--k);border:1px solid var(--kr);box-sizing:border-box}',
		'.mxg-s{margin:0 0 8px;font-size:.85rem;color:var(--m)}',
		'.mxg-bz{margin:0 0 10px}.mxg-bz span{font-weight:700;font-size:.92rem}.mxg-bz em{float:right;font-style:normal;font-size:.82rem;color:var(--m)}',
		'.mxg-bar{height:8px;border-radius:99px;background:rgba(127,127,127,.25);margin-top:4px;overflow:hidden;clear:both}.mxg-bar u{display:block;height:100%;border-radius:99px;background:linear-gradient(90deg,#8bd35e,var(--g))}',
		'.mxg-fw{display:flex;gap:12px;align-items:center;margin:0 0 10px}.mxg-sv{width:84px;flex:none;stroke:var(--kr);stroke-width:1.6}.mxg-sv .k{fill:var(--kr);stroke:none}.mxg-fw .mxg-s{margin:0}',
		'.mxg-fg{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}',
		'.mxg-fl{display:block;padding:10px;border-radius:14px;border:1px solid var(--kr);background:rgba(127,127,127,.12);text-decoration:none;min-height:86px;box-sizing:border-box}.mxg-fl.an{background:rgba(255,216,107,.16)}',
		'.mxg-fl i{font-style:normal;font-size:1.3rem;filter:drop-shadow(0 0 6px var(--c))}.mxg-fl b{display:block;color:var(--tx)!important;-webkit-text-fill-color:var(--tx)!important;font-size:.95rem}.mxg-fl small{display:block;color:var(--m)!important;-webkit-text-fill-color:var(--m)!important;font-size:.78rem;line-height:1.3;margin-top:2px}',
		'.mxg-wl{margin:0 0 10px;padding:0;list-style:none}.mxg-wl li{margin:0 0 6px;font-size:.95rem}.mxg-wl b{display:inline-block;min-width:1.6em;padding:0 6px;border-radius:99px;background:var(--g);color:#2b1f00;text-align:center}.mxg-wl small{color:var(--m)}',
		'.mxg-sw{display:flex;gap:12px;align-items:center;margin:0 0 10px}.mxg-sap{font-size:2.6rem;line-height:1}.mxg-sw b{color:var(--tx)}.mxg-sw small{display:block;color:var(--m);font-size:.8rem}',
		'a.mxg-btn,button.mxg-btn{display:inline-flex;align-items:center;justify-content:center;gap:6px;min-height:46px;padding:0 20px;border-radius:999px;border:1px solid var(--kr);background:rgba(127,127,127,.15);color:var(--tx)!important;-webkit-text-fill-color:var(--tx)!important;font:inherit;font-weight:800;font-size:.95rem;text-decoration:none!important;cursor:pointer;box-sizing:border-box;text-align:center}',
		'a.mxg-btn.gold{background:linear-gradient(135deg,#f1d98f,#c9a13b);border-color:#c9a13b;color:#2b1f00!important;-webkit-text-fill-color:#2b1f00!important}a.mxg-btn.glas{background:rgba(255,255,255,.14)}',
		'@media(max-width:899px){.mxg-gitter,.mxg-eg{grid-template-columns:1fr}.mxg-bt a.mxg-btn{width:100%}}',
		'@media(max-width:560px){.mxg{padding:10px}.mxg-gr h2{font-size:1.55rem}.mxg-sts{grid-template-columns:1fr;gap:12px}.mxg-st{display:grid;grid-template-columns:76px 1fr;gap:0 12px;text-align:left;align-items:center}.mxg-bild{grid-row:1/4;width:76px;margin:0}.mxg-pfad{display:none}.mxg-bild i{font-size:1.8rem;line-height:2.1}}',
	);
	$hub = array(
		'.mxg-hub .mxg-hh h2{margin:0;font-size:1.6rem;color:var(--tx)!important;-webkit-text-fill-color:var(--tx)!important}.mxg-hub .mxg-hh p{margin:4px 0 14px;color:var(--m)}',
		'.mxg-hg,.mxg-hm{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}.mxg-hg{max-width:760px;margin:0 auto}.mxg-hm{max-width:1100px;margin:0 auto}@media(min-width:900px){.mxg-hm{grid-template-columns:repeat(3,minmax(0,1fr))}}',
		'.mxg-med{grid-column:1/-1;order:0;text-align:center}.mxg-hg>a:nth-child(1){order:-2}.mxg-hg>a:nth-child(2){order:-2}',
		'a.mxg-hk,button.mxg-hk{display:flex;gap:10px;align-items:center;padding:14px 16px;border-radius:16px;border:1px solid var(--kr);background:var(--k);text-decoration:none!important;font:inherit;text-align:left;cursor:pointer;color:var(--tx)!important;box-sizing:border-box;min-height:76px}',
		'.mxg-hk i{font-style:normal;font-size:1.5rem;flex:none}.mxg-hk b{display:block;color:var(--tx)!important;-webkit-text-fill-color:var(--tx)!important;font-size:1rem}.mxg-hk small{display:block;color:var(--m)!important;-webkit-text-fill-color:var(--m)!important;font-size:.82rem;line-height:1.3;margin-top:2px}',
		'.mxg-hub[data-v=foto] .mxg-hk{backdrop-filter:blur(8px);-webkit-backdrop-filter:blur(8px)}.mxg-hk:hover{border-color:var(--g)}',
		'.mxg-ring{width:170px;height:170px;margin:4px auto 8px;border-radius:50%;padding:8px;box-sizing:border-box;background:conic-gradient(var(--g) var(--w),rgba(127,127,127,.3) 0)}.mxg-ring .mxg-bild{width:100%;height:100%;margin:0;border:0}',
		'.mxg-med b{display:block;color:var(--tx)!important;-webkit-text-fill-color:var(--tx)!important;font-size:1.1rem}.mxg-med small{display:block;color:var(--m)!important;-webkit-text-fill-color:var(--m)!important}',
		'.mxg-hub .mxg-bt{justify-content:center;margin:14px 0 8px}.mxg-hub .mxg-bt a.mxg-btn{min-width:min(100%,420px)}',
		'.mxg-uh{margin:18px 0 10px;font-size:1.05rem;color:var(--g)!important;-webkit-text-fill-color:var(--g)!important}',
		// Lesbarkeit Foto-Variante: Kacheln tief violett und deckend, weiße Schrift; "an" (erledigt/vorhanden) nur mit Goldrand und Schein, nie hell
		'.mxg[data-v=foto] .mxg-hk,.mxg[data-v=foto] .mxg-fl,.mxg[data-v=foto] .mxg-ek,.mxg[data-v=foto] .mxg-wkt2,.mxg[data-v=foto] .mxg-weg,.mxg[data-v=foto] .mxg-k{background:linear-gradient(160deg,rgba(66,30,128,.93),rgba(36,16,84,.93))!important;border-color:rgba(112,255,224,.85)!important}',
		'.mxg[data-v=foto] .mxg-hk.an,.mxg[data-v=foto] .mxg-fl.an{background:linear-gradient(160deg,rgba(92,44,150,.95),rgba(48,22,100,.95))!important;border-color:#ffe27a!important;box-shadow:0 0 0 1px rgba(255,226,122,.55) inset,0 0 20px rgba(255,214,110,.6)!important}',
		'.mxg[data-v=foto] .mxg-hk b,.mxg[data-v=foto] .mxg-fl b,.mxg[data-v=foto] .mxg-ek h4,.mxg[data-v=foto] .mxg-ek,.mxg[data-v=foto] .mxg-ek li{color:#fff!important;-webkit-text-fill-color:#fff!important;text-shadow:0 1px 2px rgba(20,8,50,.6)}',
		'.mxg[data-v=foto] .mxg-hk small,.mxg[data-v=foto] .mxg-fl small,.mxg[data-v=foto] .mxg-s{color:#f1eaff!important;-webkit-text-fill-color:#f1eaff!important;opacity:1!important;font-size:.88rem}',
		'.mxg[data-v=foto] .mxg-ek h4{color:#ffe27a!important;-webkit-text-fill-color:#ffe27a!important}',
		'.mxg[data-v=foto] .mxg-gr h2,.mxg[data-v=foto] .mxg-gr p{text-shadow:0 1px 3px rgba(20,8,50,.7)}',
	);
	$css = implode( '', array_merge( $c, $hub, $mehr ) );
	$css = preg_replace_callback( '~([^{}]+)\{~', function ( $m ) {
		$s = trim( $m[1] ); if ( '' === $s || '@' === $s[0] ) { return $m[0]; }
		$p = array(); foreach ( explode( ',', $s ) as $x ) { $p[] = 'html body .mxb-wrap ' . trim( $x ); }
		return implode( ',', $p ) . '{';
	}, $css );
	return '<style>' . $css . '</style>';
}

// Der Überblick von Mein Raum (seit 1.683.0): ersetzt die lange Übersicht und die Ernte, nur hier stehen die Vorschläge zum Bestätigen
function mxb_ueberblick_html() {
	$h = '';
	if ( function_exists( 'mxen_vor_html' ) ) { $h .= mxen_vor_html( true ); }
	$npa = function_exists( 'mxen_pa_vor' ) ? count( (array) mxen_pa_vor() ) : 0;
	if ( $npa && function_exists( 'mxen_karte_html' ) ) { $h .= mxen_karte_html( '#b8862e', '⚖️ Gefundene Paare', '<p style="margin:0"><b>' . ( 1 === $npa ? '1 Paar wartet' : (int) $npa . ' Paare warten' ) . '</b> auf dein Okay. <a href="' . esc_url( mxtf_url( array( 'v' => 'weg', 'wt' => 'saetze' ) ) ) . '">Ansehen</a></p>' ); }
	if ( function_exists( 'mxen_satz_karte' ) && function_exists( 'mxen_zahlen_karte' ) ) { $h .= '<div class="mxen-duo">' . mxen_satz_karte() . mxen_zahlen_karte() . '</div>'; }
	// Heute festgehalten
	$z = '';
	if ( function_exists( 'mxwt_tage' ) && function_exists( 'mxwt_typen' ) ) {
		$tg = mxwt_tage(); $heute = $tg[ current_time( 'Y-m-d' ) ] ?? array(); $ty = mxwt_typen();
		foreach ( (array) $heute as $typ => $l ) { if ( ! isset( $ty[ $typ ] ) ) { continue; } foreach ( (array) $l as $e ) { $z .= '<li style="margin:0 0 8px"><span>' . esc_html( $ty[ $typ ][0] ) . '</span> <b>' . esc_html( $ty[ $typ ][1] ) . '</b><br>' . esc_html( mb_strimwidth( (string) ( $e['t'] ?? '' ), 0, 140, ' …' ) ) . '</li>'; } }
	}
	$k1 = '<ul style="margin:0;padding:0;list-style:none">' . $z . '</ul>';
	if ( '' === $z ) { $k1 = '<p class="mxk-small" style="margin:0">Noch nichts. Was im Gespräch auffällt (Trigger, Rückfall, Erfolg), landet hier.</p>'; }
	$k1 .= '<p class="mxk-small" style="margin:8px 0 0"><a href="' . esc_url( mxtf_url( array( 'v' => 'weg', 'wt' => 'verlauf' ) ) ) . '">Ganzen Verlauf ansehen ›</a></p>';
	// Top 5
	$k2 = '';
	if ( function_exists( 'mxen_top5' ) ) { foreach ( mxen_top5( 5 ) as $s ) { $k2 .= '<span style="display:inline-block;margin:0 6px 6px 0;padding:5px 12px;border-radius:999px;background:rgba(184,134,46,.14);border:1px solid rgba(184,134,46,.5);font-weight:700;font-size:.95rem">' . esc_html( $s ) . '</span>'; } }
	if ( '' === $k2 ) { $k2 = '<p class="mxk-small" style="margin:0">Sobald du Stärken hast, wählst du hier deine fünf wichtigsten.</p>'; }
	$k2 .= '<p class="mxk-small" style="margin:8px 0 0"><a href="' . esc_url( mxtf_url( array( 'v' => 'weg', 'wt' => 'staerken' ) ) ) . '">Stärken & Wachstum ›</a></p>';
	if ( function_exists( 'mxen_karte_html' ) ) { $h .= '<div class="mxen-duo">' . mxen_karte_html( '#0e7490', '🌾 Heute festgehalten', $k1 ) . mxen_karte_html( '#b8862e', '⭐ Meine Top 5', $k2 ) . '</div>'; }
	return $h;
}

function mxb_ernte_html() {
	$h = '<button type="button" class="mxb-ex">✕ Schließen</button>';
	$kopf = function ( $t ) { return '<h4 class="mxb-eh">' . $t . '</h4>'; };
	// 1. Vorschläge, die auf ein Okay warten (tragende Sätze, Stärken)
	if ( function_exists( 'mxen_vor_html' ) ) { $v = mxen_vor_html( true ); if ( '' !== $v ) { $h .= $v; } }
	// 2. Heute festgehalten (Trigger, Rückfälle, Erfolge … aus den Gesprächen)
	if ( function_exists( 'mxwt_tage' ) && function_exists( 'mxwt_typen' ) ) {
		$tg = mxwt_tage(); $heute = $tg[ current_time( 'Y-m-d' ) ] ?? array(); $ty = mxwt_typen(); $z = '';
		foreach ( (array) $heute as $typ => $l ) {
			if ( ! isset( $ty[ $typ ] ) ) { continue; }
			foreach ( (array) $l as $e ) { $z .= '<li><span>' . esc_html( $ty[ $typ ][0] ) . '</span> <b>' . esc_html( $ty[ $typ ][1] ) . '</b><br>' . esc_html( mb_strimwidth( (string) ( $e['t'] ?? '' ), 0, 110, ' …' ) ) . '</li>'; }
		}
		$h .= '<div class="mxk-card mxb-ec">' . $kopf( '🌾 Heute festgehalten' ) . ( '' !== $z ? '<ul class="mxb-el">' . $z . '</ul>' : '<p class="mxk-small">Noch nichts. Was im Gespräch auffällt (Trigger, Rückfall, Erfolg), landet hier.</p>' ) . '</div>';
	}
	// 3. Was schon trägt
	if ( function_exists( 'mxen_aktuell' ) && function_exists( 'mxen_punkte' ) ) {
		$z = '';
		foreach ( array( 'tragsatz' ) as $k ) {
			$a = mxen_aktuell( $k ); $p = mxen_punkte()[ $k ] ?? null; if ( ! $a || ! $p ) { continue; }
			$z .= '<li><span>' . esc_html( $p[0] ) . '</span> <b>' . esc_html( $p[1] ) . '</b><br>' . esc_html( mb_strimwidth( str_replace( "\n", ' · ', (string) $a['t'] ), 0, 160, ' …' ) ) . '</li>';
		}
		$h .= '<div class="mxk-card mxb-ec">' . $kopf( '🌟 Das trägt mich schon' ) . ( '' !== $z ? '<ul class="mxb-el">' . $z . '</ul>' : '<p class="mxk-small">Hier steht später dein tragender Satz, ein Satz, der dich trägt. Er entsteht im Gespräch mit Alma, und du bestätigst ihn selbst.</p>' )
			. '<p class="mxk-small" style="margin:8px 0 0"><a data-p="v=weg" href="' . esc_url( mxtf_url( array( 'v' => 'weg' ) ) ) . '">Alles in Mein Raum ansehen ›</a></p></div>';
	}
	return $h;
}

// Seit 1.688.0: Deep Dive mit Alma direkt in der Bühne (ohne den Bereich zu verlassen)
function mxb_dd_ok() { return function_exists( 'mxdk_ok' ) && function_exists( 'mxdk_pane' ) && mxdk_ok(); }
function mxb_ddmodus_html( $modus ) {
	if ( ! mxb_dd_ok() || ! function_exists( 'mxbn_html' ) ) { return '<div class="mxk-card"><p>Dieser Bereich ist für dich noch nicht freigeschaltet.</p></div>'; }
	$al = array( 'asp' => array( 'dd=5', 'Alma führt dich im Gespräch mit einem Aspekt: was er für dich will, wovor er Angst hat und was er braucht. Am Ende steht eure Vereinbarung. Alles wird gleich bei deinen Aspekten gespeichert.' ), 'ws' => array( 'dd=6', 'Alma führt dich durch einen Widerstand: wogegen du dich wehrst, wie du ausweichst, welche Angst dahintersteckt, und dann Schritt für Schritt das Auflösen. Alles wird gleich in deiner Liste gespeichert.' ) );
	$ak = ''; if ( isset( $al[ $modus ] ) ) { $x = $al[ $modus ]; $q = array(); parse_str( 'raum=deepdive&' . $x[0], $q ); $ak = '<div class="mxb-alk"><div class="mxb-alh">🦋 Mit Alma sprechen</div><div class="mxb-alb"><p>' . esc_html( $x[1] ) . '</p><a href="' . esc_url( mxb_dd_url( $q ) ) . '" data-p="' . esc_attr( 'raum=deepdive&' . $x[0] . '&los=1' ) . '">Gespräch mit Alma beginnen</a></div></div>'; }
	$ak = '<style>.mxb-alk{margin:0 0 14px;border-radius:18px;background:#efe8ff;border:1px solid #9a85f0;overflow:hidden}.mxb-alh{padding:12px 16px;background:#7459c0;color:#fff;font-size:1.05rem;font-weight:800}.mxb-alb{padding:14px 16px}.mxb-alb p{margin:0 0 12px;line-height:1.5;color:#241a52}.mxb-alb a{display:inline-block;padding:11px 22px;border-radius:999px;background:#7459c0;color:#fff!important;-webkit-text-fill-color:#fff;font-weight:800;text-decoration:none}</style>' . $ak;
	return '<style>html body .mxb-dd-mod .mxbn-pane{display:block!important;column-count:1!important;grid-template-columns:none!important}html body .mxb-dd-mod .mxbn-karte{display:block!important;width:100%!important;max-width:none!important;float:none!important;margin:0 0 14px!important}html body .mxb-dd-mod .mxbn-karte .mxbn-kt{display:block!important}html body .mxb-dd-mod .mxbn-karte .mxbn-kt span{display:block!important;white-space:normal!important}html body .mxb-dd-mod .mxbn-karte .mxbn-kt small{display:block!important;margin:3px 0 0!important;white-space:normal!important}html body .mxb-dd-mod .mxbn-sel{width:100%!important;max-width:none!important}</style>' . ( function_exists( 'mxp_dd_css' ) ? mxp_dd_css() : '' ) . $ak . '<div class="mxp-dd mxp-dd-mod mxb-dd mxb-dd-mod">' . mxbn_html( array( 'slim' => 1, 'zu' => 1, 'mp' => 1, 'modus' => $modus ) ) . '</div>';
}
// Seit 1.741.2: Station 2 „Die zwei Seiten“ als eine Seite: oben mit Alma sprechen, darunter selbst eintragen
function mxb_ddzs_html() {
	if ( ! mxb_dd_ok() ) { return '<div class="mxk-card"><p>Dieser Bereich ist für dich noch nicht freigeschaltet.</p></div>'; }
	$q = array( 'raum' => 'deepdive', 'dd' => 2 );
	$ak = '<style>.mxb-alk{margin:0 0 14px;border-radius:18px;background:#efe8ff;border:1px solid #9a85f0;overflow:hidden}.mxb-alh{padding:12px 16px;background:#7459c0;color:#fff;font-size:1.05rem;font-weight:800}.mxb-alb{padding:14px 16px}.mxb-alb p{margin:0 0 12px;line-height:1.5;color:#241a52}.mxb-alb a{display:inline-block;padding:11px 22px;border-radius:999px;background:#7459c0;color:#fff!important;-webkit-text-fill-color:#fff;font-weight:800;text-decoration:none}</style>'
		. '<div class="mxb-alk"><div class="mxb-alh">🦋 Mit Alma sprechen</div><div class="mxb-alb"><p>Alma führt dich durch die zwei Seiten eines Aspekts: welche Angst er tarnt, wofür er dient, sein Gegenpol, und wie beide zusammenfinden. Alles wird gleich bei deinen Aspekten gespeichert.</p><a href="' . esc_url( mxb_dd_url( $q ) ) . '" data-p="raum=deepdive&dd=2&los=1">Gespräch mit Alma beginnen</a></div></div>';
	return $ak . '<style>html body .mxb-ddzs .mxbo-pane.mxbo-pane.mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"]::before,.mxb-ddzs .mxdl-alma{display:none!important}</style><div class="mxb-ddzs">' . mxb_deepdive_html( array( 'raum' => 'deepdive', 'dd' => 4 ) ) . '</div>'; // eine Überschrift genügt, sie steht in der Karte
}
function mxb_ddego_html() {
	if ( ! mxb_dd_ok() || ! function_exists( 'mxbn_html' ) ) { return '<div class="mxk-card"><p>Dieser Bereich ist für dich noch nicht freigeschaltet.</p></div>'; }
	return ( function_exists( 'mxp_dd_css' ) ? mxp_dd_css() : '' ) . '<div class="mxp-dd mxp-dd-ego mxb-dd">' . mxbn_html( array( 'slim' => 1, 'zu' => 1, 'mp' => 1 ) ) . '</div>';
}
function mxb_deepdive_html( $q ) {
	if ( ! mxb_dd_ok() ) { return '<div class="mxk-card"><h3>🧭 Deep Dive mit Alma</h3><p>Dieser Bereich ist für dich noch nicht freigeschaltet.</p></div>'; }
	// Ohne gewählten Schritt zeigt die Bühne nur die Einführung mit den drei Startkacheln
	if ( empty( $q['dd'] ) && empty( $q['dds'] ) ) { return function_exists( 'mxp_intro_html' ) ? mxp_intro_html( 'deepdive' ) : ''; }
	$dd = (int) ( $q['dd'] ?? 0 ); $_GET['tab'] = 'durchlauf'; if ( $dd ) { $_GET['dd'] = (string) $dd; } else { unset( $_GET['dd'] ); } if ( ! empty( $q['asp'] ) ) { $_GET['asp'] = (string) $q['asp']; } else { unset( $_GET['asp'] ); }
	$GLOBALS['mxdk_portal'] = true; $GLOBALS['mxdk_komplett'] = ! empty( $q['kd'] ); $GLOBALS['mxdk_los'] = ! empty( $q['los'] ); // die Stationsreiter gibt es nur im kompletten Durchlauf
	$sub = 'protokoll' === ( $q['dds'] ?? '' ) ? 'protokoll' : 'eintragen';
	$css = '<style>.mxb-dd .mxbo-pane{display:block!important}.mxb-dd .mxbo-sp{display:none!important}.mxb-dd .mxbo-sp.on{display:block!important}.mxb-dd .mxbo-sub{display:grid;grid-template-columns:1fr 1fr;gap:8px;margin:0 0 12px}</style>';
	$js = '<script>(function(){var p=document.querySelector(\'.mxbo-pane[data-t="durchlauf"]\');if(!p)return;function sub(s){p.querySelectorAll(".mxbo-sub button").forEach(function(b){b.classList.toggle("on",b.getAttribute("data-s")===s)});p.querySelectorAll(".mxbo-sp").forEach(function(x){x.classList.toggle("on",x.getAttribute("data-s")===s)})}var sb=p.querySelector(".mxbo-sub");if(sb&&!sb._d){sb._d=1;sb.addEventListener("click",function(e){var b=e.target.closest("button[data-s]");if(b)sub(b.getAttribute("data-s"))})}sub(' . wp_json_encode( $sub ) . ')})();</script>';
	$intro = ( function_exists( 'mxp_intro_html' ) && empty( $q['dd'] ) && empty( $q['dds'] ) ) ? mxp_intro_html( 'deepdive' ) : '';
	$zur = ! empty( $q['kd'] ) ? '<a class="mxb-zst" style="display:inline-block;margin:0 0 10px;padding:9px 18px;border-radius:999px;border:1px solid #9a85f0;background:#efe8ff;color:#4b3a9a!important;-webkit-text-fill-color:#4b3a9a;font-weight:800;text-decoration:none" href="' . esc_url( mxb_dd_url( array( 'raum' => 'ddkomplett' ) ) ) . '" data-p="raum=ddkomplett">‹ Zurück zu den Stationen</a>' : '';
	return $intro . ( function_exists( 'mxp_dd_css' ) ? mxp_dd_css() : '' ) . $css . $zur . '<div class="mxp-dd mxp-dd-gs mxb-dd">' . mxdk_pane( get_current_user_id() ) . '</div>' . $js;
}

// Ein Raum der Bühne: bisherige Ansicht ohne Rahmen, Reiter und Gesprächszeit
function mxb_raum_html( $q ) {
	$raum = $q['raum'] ?? '';
	if ( 'menu' === $raum ) { return mxb_eigene_menu(); }
	if ( 'ernte' === $raum ) { return mxb_ernte_html(); }
	if ( 'deepdive' === $raum ) { return mxb_deepdive_html( $q ); }
	if ( 'ddego' === $raum ) { return mxb_ddego_html(); }
	if ( 'ddkomplett' === $raum ) { return mxb_ddkomplett_html(); }
	if ( 'ddzs' === $raum ) { return mxb_ddzs_html(); }
	if ( 'ddasp' === $raum ) { return mxb_ddmodus_html( 'asp' ); }
	if ( 'ddws' === $raum ) { return mxb_ddmodus_html( 'ws' ); }
	if ( 'lehrplan' === ( $q['v'] ?? '' ) ) { $q['v'] = 'pfad'; } // den Lehrplan gibt es nicht mehr
	if ( 'methoden' === ( $q['v'] ?? '' ) && function_exists( 'mxth_methoden_html' ) ) { return mxth_methoden_html( (string) ( $q['wt'] ?? '' ) ); }
	if ( 'grundkurs' === ( $q['v'] ?? '' ) && function_exists( 'mxagk_html' ) && function_exists( 'mxagk_ok' ) && mxagk_ok() ) { return mxagk_html( (string) ( $q['gk'] ?? '' ) ); }
	if ( 'heute' === $raum || ( empty( $q['v'] ) && empty( $q['t'] ) && empty( $q['sz'] ) ) ) { return mxb_heute_html(); }
	// Seit 1.683.0: alte Adressen führen zu den neuen Punkten in Mein Raum
	$vv = $q['v'] ?? '';
	if ( 'glauben' === $vv ) { $q['v'] = 'weg'; $q['wt'] = 'saetze'; }
	elseif ( 'tage' === $vv ) { $q['v'] = 'weg'; $q['wt'] = 'verlauf'; $q['wp'] = 'tage'; }
	elseif ( 'stand' === $vv ) { $q['v'] = 'beweis'; }
	$_GET = array( 'ansicht' => 'transformation' ); foreach ( mxb_erlaubt() as $k ) { if ( isset( $q[ $k ] ) && '' !== $q[ $k ] ) { $_GET[ $k ] = $q[ $k ]; } }
	$_REQUEST = array_merge( (array) $_REQUEST, $_GET );
	$GLOBALS['mxb_frag'] = true;
	remove_all_filters( 'mxco_ansicht', 99 ); // die Gesprächszeit steht einmal unter der ganzen Seite
	$x = apply_filters( 'mxco_ansicht', null, 'transformation', get_current_user_id() );
	return is_string( $x ) ? $x : '';
}

// Seit 1.986.0: War die App lange offen, sind die Sicherheitsschlüssel der Seite abgelaufen. Der Browser holt dann neue und schickt die Anfrage noch einmal, ohne dass jemand etwas merkt.
function mxb_schluessel() { $o = array(); foreach ( array( 'mxb', 'mxagk', 'mxtf_chat', 'mxen_luecken', 'mxat_fb', 'mxbo', 'mxbn', 'mxsr', 'mxmd' ) as $a ) { $o[ wp_create_nonce( $a ) ] = $a; } return $o; }
add_action( 'wp_ajax_mxb_frisch', function () { nocache_headers(); wp_send_json_success( mxb_schluessel() ); } ); // nur für Angemeldete, andere Websites können die Antwort nicht lesen
function mxb_schluessel_js() {
	return 'var KN=' . wp_json_encode( (object) mxb_schluessel() ) . ';function kn(m){for(var x in m){KN[x]=m[x]}}'
		. 'if(!window.mxbFetch){var F0=window.fetch.bind(window),NF=["_ajax_nonce","n","nonce"];window.mxbFetch=function(m){kn(m)};window.fetch=function(u,o){var p=F0(u,o),b=o&&o.body;if(!b||typeof b.get!=="function"||typeof b.set!=="function"||String(u).indexOf("admin-ajax.php")<0)return p;var k=null;NF.forEach(function(x){if(!k&&KN[b.get(x)])k=x});if(!k)return p;'
		. 'return p.then(function(r){if(r.status!==403&&r.status!==400)return r;return r.clone().text().then(function(t){t=t.trim();if(t!=="-1"&&t!=="0")return r;var a=KN[b.get(k)],g=new FormData();g.append("action","mxb_frisch");return F0(u,{method:"POST",body:g,credentials:"same-origin"}).then(function(x){return x.json()}).then(function(j){if(!j||!j.success)throw 0;kn(j.data);for(var y in j.data){if(j.data[y]===a)b.set(k,y)}return F0(u,o)}).catch(function(){return new Response(JSON.stringify({success:false,data:"Du bist nicht mehr angemeldet. Bitte melde dich neu an, dann geht es genau hier weiter."}),{status:200,headers:{"Content-Type":"application/json"}})})})})}}else{window.mxbFetch(KN)}';
}
add_action( 'wp_ajax_mxb_raum', function () {
	check_ajax_referer( 'mxb', 'n' );
	$roh = array(); parse_str( (string) wp_unslash( $_POST['p'] ?? '' ), $roh );
	$ddr = in_array( $roh['raum'] ?? '', array( 'deepdive', 'ddego', 'ddzs', 'ddasp', 'ddws', 'ddkomplett' ), true ); // Portal Deep Dive hat eigenen Zugang
	if ( ! ( $ddr && function_exists( 'mxb_dd_ok' ) && mxb_dd_ok() ) && ( ! function_exists( 'mxtf_ok' ) || ! mxtf_ok() ) ) { wp_send_json_error( 'Kein Zugriff.' ); }
	$q = array();
	foreach ( mxb_erlaubt() as $k ) { if ( isset( $roh[ $k ] ) && is_string( $roh[ $k ] ) ) { $q[ $k ] = sanitize_text_field( $roh[ $k ] ); } }
	try { $n = ( 'ernte' === ( $q['raum'] ?? '' ) && function_exists( 'mxen_vor' ) ) ? count( (array) mxen_vor() ) : 0; wp_send_json_success( array( 'html' => mxb_raum_html( $q ), 'n' => $n, 'kn' => mxb_schluessel() ) ); }
	catch ( \Throwable $e ) { wp_send_json_error( 'Dieser Bereich konnte gerade nicht geladen werden.' ); }
} );

// ---------------------------------------------------------------------------
// Der Weg (linke Spalte)
// ---------------------------------------------------------------------------
// Die eigenen Themen im Menü (eigene Funktion, damit sie nach Anlegen, Umbenennen und Löschen ohne Neuladen aktualisiert werden)
function mxb_eigene_menu() {
	$h = '';
	if ( function_exists( 'mxtf_eigene' ) ) { foreach ( mxtf_eigene() as $slug => $name ) { $h .= '<a class="mxb-i mxb-e" data-p="' . esc_attr( 'v=sitzung&sz=' . $slug ) . '" href="' . esc_url( mxtf_url( array( 'v' => 'sitzung', 'sz' => $slug ) ) ) . '"><i>·</i><span>' . esc_html( $name ) . '</span></a>'; } }
	return $h;
}

// Portal Deep Dive: eigener Weg (Menü links) im selben Aufbau wie Wandel mit Alma
function mxb_dd_url( $q = array() ) { return add_query_arg( $q, function_exists( 'mxp_teil_url' ) ? mxp_teil_url( 'deepdive' ) : home_url( '/' ) ); }
function mxb_weg_dd_html() {
	$nm = function_exists( 'mxtf_name' ) ? mxtf_name() : 'Alma';
	$a = function ( $ic, $t, $p, $s = '' ) { $q = array(); parse_str( $p, $q ); return '<a class="mxb-i" data-p="' . esc_attr( $p ) . '" href="' . esc_url( mxb_dd_url( $q ) ) . '"><i>' . $ic . '</i><span>' . esc_html( $t ) . ( '' !== $s ? '<small>' . esc_html( $s ) . '</small>' : '' ) . '</span></a>'; };
	return '<div class="mxb-grp" data-g="d">'
		. $a( '🧭', 'Worum geht es?', 'raum=deepdive', 'Einführung und Start' )
		. $a( '🦋', 'Kompletter Deep Dive', 'raum=ddkomplett', 'Alle 5 Stationen, Alma führt' )
		. $a( '⚡', '1 · Trigger verarbeiten', 'raum=deepdive&dd=1', 'Vom Auslöser bis zur Integration' )
		. $a( '☯️', '2 · Die zwei Seiten eines Aspekts', 'raum=ddzs', 'Angst dahinter und Stärke darin, mit Alma oder selbst' )
		. $a( '🔎', '3 · Alle Glaubenssätze', 'raum=deepdive&dd=3', 'Thema für Thema herausarbeiten' )
		. ( function_exists( 'mxbn_html' ) ? $a( '🎭', '4 · Aspektarbeit', 'raum=ddasp', 'Rad der Aspekte, mit Alma oder selbst' ) . $a( '🛡️', '5 · Widerstände', 'raum=ddws', 'Festhalten und auflösen, mit Alma oder selbst' ) : $a( '🎭', '4 · Aspektarbeit', 'raum=deepdive&dd=5', 'Gespräch mit einem Aspekt, Alma führt' ) . $a( '🛡️', '5 · Widerstände', 'raum=deepdive&dd=6', 'Ansehen und auflösen, Alma führt' ) )
		. $a( '📜', 'Meine Deep Dives', 'raum=deepdive&dds=protokoll', 'Protokoll nachlesen' )
		. '</div>';
}
function mxb_weg_html() {
	$nm = function_exists( 'mxtf_name' ) ? mxtf_name() : 'Alma';
	$a = function ( $ic, $t, $p, $s = '' ) { $q = array(); parse_str( $p, $q ); return '<a class="mxb-i" data-p="' . esc_attr( $p ) . '" href="' . esc_url( mxtf_url( $q ) ) . '"><i>' . $ic . '</i><span>' . esc_html( $t ) . ( '' !== $s ? '<small>' . esc_html( $s ) . '</small>' : '' ) . '</span></a>'; };
	$h = '<input type="search" class="mxb-q" placeholder="Im Weg suchen" aria-label="Im Weg suchen">';
	$h .= '<div class="mxb-grp" data-g="g">';
	$h .= $a( '🗂', 'Alle Gespräche', 'v=gespraeche', 'Archiv, nachlesen nach Datum' );
	$h .= $a( '💬', $nm . ' sprechen', 'v=begleiter', 'Frei reden, Fragen stellen' );
	$h .= $a( '📝', 'Über einen Eintrag sprechen', 'v=thema', 'Trigger, Glaubenssatz, Zukunft …' );
	$h .= $a( '✍️', 'Eigenes Thema anlegen', 'v=eigene', 'Neues Thema, das noch nirgends steht' );
	// Seit 1.671.0: die eigenen Themen stehen darunter in dünner Schrift
	$h .= '<div class="mxb-eig">' . mxb_eigene_menu() . '</div>';
	// Themen & Werkzeuge: vorerst nicht im Menü (Seite bleibt erhalten, nur der Menüpunkt ist weg)
	// $h .= $a( '🧰', 'Themen & Werkzeuge', 'v=themen', 'Trigger, tragende Sätze und mehr' );
	$h .= '</div>';
	$h .= '<div class="mxb-grp" data-g="k" style="display:none">';
	if ( function_exists( 'mxth_menu_html' ) ) { $h .= mxth_menu_html( $a ); }
	$h .= '</div><div class="mxb-grp" data-g="r" style="display:none">';
	// Seit 1.683.0: sieben Punkte, jeder Inhalt steht nur einmal
	$h .= $a( '🌿', 'Überblick', 'v=weg', 'Vorschläge, Satz heute, Zahlen' );
	$h .= $a( '🌟', 'Sätze & Glaubenssätze', 'v=weg&wt=saetze', 'Tragende Sätze, Alt → Neu' );
	$h .= $a( '⭐', 'Stärken & Wachstum', 'v=weg&wt=staerken', 'Top 5, Almas Blick, Wachstum' );
	$h .= $a( '🦋', 'Meine Version', 'v=weg&wt=version', 'Zukunft und andere Version' );
	$h .= $a( '🕰', 'Verlauf', 'v=weg&wt=verlauf', 'Tage, Trigger, Rückfälle, Muster' );
	$h .= $a( '📏', 'Beweise & Stand', 'v=beweis', 'Werte, vorher/nachher, Wo ich stehe' );
	$h .= $a( '🧠', 'Gedächtnis', 'v=gedaechtnis', 'Das weiß ' . $nm . ' über dich' );
	$h .= '</div><div class="mxb-grp" data-g="gk" style="display:none">' . ( function_exists( 'mxagk_menu_html' ) && function_exists( 'mxagk_ok' ) && mxagk_ok() ? mxagk_menu_html() : '' );
	$h .= '</div><div class="mxb-grp" data-g="m" style="display:none">' . ( function_exists( 'mxth_methoden_menu' ) ? mxth_methoden_menu( $a ) : '' );
	return $h . '</div>';
}

// ---------------------------------------------------------------------------
// Die Seite
// ---------------------------------------------------------------------------
function mxb_css() {
	$f = 'html body .mxb-wrap ';
	return '<style>'
		. 'html:has(.mxb-wrap),html:has(.mxb-wrap) body{overflow-x:clip!important}'
		. '.mxb-wrap{position:relative;width:auto;margin:0 0 14px;box-sizing:border-box;padding:14px;border-radius:22px;background:#0b0818;border:1px solid #8a7440}'
		. '.mxb{display:grid;grid-template-columns:minmax(230px,290px) minmax(0,1fr);gap:14px;align-items:start}'
		. '.mxb-w{position:sticky;top:12px;max-height:calc(100vh - 24px);overflow:auto;border-radius:16px;padding:12px;background:#1b1340;border:1px solid #6e5a24}'
		. '.mxb-er{display:none}'
		. '.mxb-st{min-width:0}'
		. $f . '.mxkt.mxkt.mxkt.mxkt.mxkt.mxb-st,' . $f . '.mxkt.mxkt.mxkt.mxkt.mxkt.mxb-er,' . $f . '.mxkt.mxkt.mxkt.mxkt.mxkt.mxb-kopf{background:transparent!important;border:0!important;box-shadow:none!important;padding:0!important;border-radius:0!important}'
		. '.mxb-kopf{margin:0 0 12px}'
		. '.mxb-bar{display:none;gap:8px;margin:0 0 12px}'
		. 'html body .mxb-bar button{flex:1;padding:11px 12px;border-radius:14px;border:1px solid #d9b95f;background:#241a5a;color:#fff;-webkit-text-fill-color:#fff;font:inherit;font-weight:700;text-align:left;cursor:pointer}'
		. 'html body .mxb-bar button.neu{background:linear-gradient(135deg,#e9cf86,#b88a2e);color:#241800;-webkit-text-fill-color:#241800}'
		. $f . '.mxb-q{width:100%;box-sizing:border-box;margin:0 0 8px;padding:9px 12px;border-radius:12px;border:1px solid #6e5fb4;background:#120c2e;color:#fff;-webkit-text-fill-color:#fff;font:inherit;font-size:15px}'
		. $f . 'a.mxb-i{display:flex;gap:9px;align-items:flex-start;margin:2px 0;padding:8px 10px;border-radius:12px;text-decoration:none!important;color:#fff!important;-webkit-text-fill-color:#fff!important}'
		. $f . 'a.mxb-i i{font-style:normal;flex:none;width:20px;text-align:center}'
		. $f . 'a.mxb-i span{font-size:.94rem;line-height:1.3;font-weight:700;color:#fff!important;-webkit-text-fill-color:#fff!important}'
		. $f . 'a.mxb-i small{display:block;font-weight:400;font-size:.76rem;color:#cfc3f5!important;-webkit-text-fill-color:#cfc3f5!important}'
		. $f . 'a.mxb-i.mxb-e{margin:0 0 0 14px;padding:5px 10px}' . $f . 'a.mxb-i.mxb-e span{font-weight:400;font-size:.86rem}'
		. $f . 'a.mxb-i:hover{background:#2a1f66}'
		. $f . 'a.mxb-i.on,' . $f . 'a.mxb-i[data-voll]{background:linear-gradient(135deg,#e9cf86,#b88a2e)}' . $f . 'a.mxb-i[data-voll]{margin:0 0 10px;background:linear-gradient(135deg,#f6e2a0,#d9b95f);border:1px solid #fff1bd;box-shadow:0 0 18px rgba(246,226,160,.5)}'
		. $f . 'a.mxb-i.on span,' . $f . 'a.mxb-i.on i,' . $f . 'a.mxb-i[data-voll] span,' . $f . 'a.mxb-i[data-voll] i{color:#241800!important;-webkit-text-fill-color:#241800!important}'
		. $f . 'a.mxb-i.on small,' . $f . 'a.mxb-i[data-voll] small{color:#4b3a10!important;-webkit-text-fill-color:#4b3a10!important}'
		. $f . 'a.mxb-s{margin-left:8px;padding:6px 8px}' . $f . 'a.mxb-s span{font-weight:500;font-size:.88rem}'
		. $f . 'a.mxb-s span u{margin-left:4px;padding:1px 7px;border-radius:99px;background:#d9b95f;font-size:.68rem;text-decoration:none;color:#241800!important;-webkit-text-fill-color:#241800!important}'
		. '.mxb-g{margin:14px 0 4px;padding:0 6px;font-size:.74rem;letter-spacing:.04em;text-transform:uppercase;color:#d9b95f}'
		. $f . 'a.mxb-i.mxb-ok i{width:19px;height:19px;border:2px solid #6fe3a0;border-radius:50%;color:#6fe3a0;font-size:.7rem;font-weight:900;line-height:15px;margin-top:1px}'
		. $f . 'a.mxb-i.mxb-ok:not(.on) span{color:#6fe3a0!important;-webkit-text-fill-color:#6fe3a0!important}'
		. $f . 'a.mxb-i.mxb-ok.on i{border-color:#14663a;color:#14663a!important;-webkit-text-fill-color:#14663a!important}'
		. $f . 'details.mxb-m.mxb-md>summary b,' . $f . 'details.mxb-m.mxb-md>summary em{color:#6fe3a0!important;-webkit-text-fill-color:#6fe3a0!important}'
		. $f . 'details.mxb-m.mxb-md>summary b::before{content:"✓";display:inline-block;width:17px;height:17px;margin-right:7px;border:2px solid #6fe3a0;border-radius:50%;font-size:.68rem;font-weight:900;line-height:13px;text-align:center;vertical-align:1px}'
		. $f . '.mxb-gk4{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:6px;margin:8px 0 6px}'
		. $f . 'button.mxb-gkt{display:flex;flex-direction:column;align-items:center;gap:1px;padding:8px 2px;border-radius:12px;border:1px solid #6e5fb4;background:#1a1240;color:#fff!important;-webkit-text-fill-color:#fff!important;font:inherit;cursor:pointer;min-width:0}'
		. $f . 'button.mxb-gkt i{font-style:normal;font-size:1.15rem;line-height:1.2}' . $f . 'button.mxb-gkt b{font-size:.84rem;color:inherit!important;-webkit-text-fill-color:inherit!important}' . $f . 'button.mxb-gkt small{font-size:.68rem;color:#cfc3f5!important;-webkit-text-fill-color:#cfc3f5!important}'
		. $f . 'button.mxb-gkt.on{background:linear-gradient(135deg,#e9cf86,#b88a2e);border-color:#fff1bd;color:#241800!important;-webkit-text-fill-color:#241800!important}' . $f . 'button.mxb-gkt.on small{color:#4b3a10!important;-webkit-text-fill-color:#4b3a10!important}'
		. $f . 'a.mxb-i.mxb-rt{margin:6px 0 0;padding:9px 12px;border:1px solid #6e5fb4;background:#1a1240}' . $f . 'button.mxb-gkt small.mxb-pg{font-size:.66rem;color:#9fe7bd!important;-webkit-text-fill-color:#9fe7bd!important}button.mxb-gkt.mxb-gkd{border-color:#6fe3a0}button.mxb-gkt.mxb-gkd b{color:#6fe3a0!important;-webkit-text-fill-color:#6fe3a0!important}button.mxb-gkt.on small.mxb-pg{color:#14663a!important;-webkit-text-fill-color:#14663a!important}button.mxb-gkt.on.mxb-gkd b{color:#14663a!important;-webkit-text-fill-color:#14663a!important}a.mxb-lock{opacity:.5;cursor:default;pointer-events:none}' . $f . 'a.mxb-i.mxb-rt.on{border-color:#fff1bd;background:linear-gradient(135deg,#e9cf86,#b88a2e)}' . $f . 'a.mxb-i.mxb-rt small{font-size:.7rem}'
		. $f . '.mxb-gkw{display:grid;margin:0}' . $f . '.mxb-gkw>.mxb-gkp{grid-area:1/1;visibility:hidden;align-self:start}' . $f . '.mxb-gkw>.mxb-gkp.on{visibility:visible}'
		. $f . 'details.mxb-m{margin:4px 0;border:0;background:transparent}'
		. $f . 'details.mxb-m>summary{display:flex;justify-content:space-between;gap:8px;padding:7px 8px;cursor:pointer;list-style:none;border-radius:12px;color:#fff}'
		. $f . 'details.mxb-m>summary::-webkit-details-marker{display:none}'
		. $f . 'details.mxb-m>summary b{font-size:.9rem;color:#fff!important;-webkit-text-fill-color:#fff!important}'
		. $f . 'details.mxb-m>summary em{font-style:normal;font-size:.76rem;font-weight:800;color:#d9b95f!important;-webkit-text-fill-color:#d9b95f!important}'
		. '.mxb-er .mxb-eh{margin:0 0 6px;font-size:.95rem}.mxb-er .mxb-ec{padding:12px 14px}.mxb-el{margin:0;padding:0;list-style:none}.mxb-el li{margin:0 0 8px;font-size:.9rem;line-height:1.35}'
		. '.mxb-er .mxk-card{margin:0 0 10px}.mxb-er .mxen-vz textarea{width:100%;box-sizing:border-box}.mxb-er .mxen-vb{display:flex;gap:6px;flex-wrap:wrap;margin-top:6px}'
		. '.mxb-ex{display:none;margin:0 0 10px;padding:8px 12px;border-radius:12px;border:1px solid #b7a9e3;background:#fff;color:#241a4a;font:inherit;font-weight:700;cursor:pointer}'
		. '.mxb-lade{padding:18px;text-align:center;color:#d9cffb}'
		// Seit 1.685.0: alle Karten in Mein Raum haben dieselbe Themenfarbe Gold (Überschrift und Rand)
		. 'html body .mxb-wrap .mxb-st .mxen-c{--c:#b8932f!important}'
		. 'html body .mxb-wrap .mxb-st .mxen-c .mxen-ch{background:linear-gradient(135deg,#ecd58f,#d9b95f)!important;color:#241800!important;-webkit-text-fill-color:#241800!important}'
		. 'html body .mxb-wrap .mxb-st .mxen-c .mxen-ch *{color:#241800!important;-webkit-text-fill-color:#241800!important}'
		. 'html body .mxb-wrap .mxb-st .mxtf-gl h4{color:#7a5a12!important}'
		. '.mxb-st .mxhub-g{display:none!important}.mxb-st .mxab-kw{display:block!important}.mxb-st .mxab-kl,.mxb-st .mxab-ksel{display:none!important}'
		// mittel (unter 1000 px Breite): Weg und Bühne, die Ernte öffnet als Karte
		. '.mxb-wrap.ddp .mxb-er{display:none!important}.mxb-wrap.eng .mxb{grid-template-columns:minmax(220px,270px) minmax(0,1fr)}'
		. '.mxb-wrap.eng .mxb-bar,.mxb-wrap.mob .mxb-bar{display:flex}.mxb-wrap.eng .mxb-bar{justify-content:flex-end}.mxb-wrap.eng .mxb-wk{display:none}.mxb-wrap.eng .mxb-ek{flex:none;min-width:200px}.mxb-st .mxb-ex{display:none!important}'
		. '.mxb-wrap.eng .mxb-er,.mxb-wrap.mob .mxb-er{display:none;position:fixed;right:16px;bottom:16px;top:auto;width:min(440px,calc(100vw - 32px));max-height:82vh;overflow:auto;z-index:99999;padding:12px;border-radius:18px;background:#ece6f9;border:2px solid #d9b95f;box-shadow:0 12px 40px rgba(0,0,0,.5)}'
		. '.mxb-wrap.eng .mxb-er.offen,.mxb-wrap.mob .mxb-er.offen{display:block}'
		. '.mxb-wrap.eng .mxb-ex,.mxb-wrap.mob .mxb-ex{display:block}'
		// Handy (unter 700 px): eine Spalte, Weg klappt auf
		. '.mxb-mb{display:none}.mxb-wrap.mob .mxb-mb{display:block;margin:0 0 10px}' . $f . 'button.mxb-mk{width:100%;min-height:44px;padding:8px 14px;border-radius:12px;border:1px solid #d9b95f;background:#1a1240;color:#fff!important;-webkit-text-fill-color:#fff!important;font:inherit;font-weight:700;font-size:.92rem;text-align:left;cursor:pointer}'
		. '.mxb-wrap.mob{padding:10px;border-radius:16px}'
		. '.mxb-wrap.mob .mxb{display:block}'
		. '.mxb-wrap.mob .mxb-w{position:static;max-height:none;margin:0 0 12px}.mxb-wrap.mob .mxb-w.zu{display:none}'
		. '</style>';
}

function mxb_js( $dd = false ) {
	$ajax = admin_url( 'admin-ajax.php' ); $n = wp_create_nonce( 'mxb' );
	return '<script>(function(){'
		. 'var R=document.getElementById("mxb-wrap");if(!R)return;var ST=R.querySelector(".mxb-st"),ER=R.querySelector(".mxb-er"),W=R.querySelector(".mxb-w"),EK=R.querySelector(".mxb-ek"),WK=R.querySelector(".mxb-wk"),U=' . wp_json_encode( $ajax ) . ',N=' . wp_json_encode( $n ) . ',OK=' . wp_json_encode( mxb_erlaubt() ) . ',cur="raum=heute",tm=null,auf=0,seq=0,DDM=' . ( $dd ? '1' : '0' ) . ';'
		. mxb_schluessel_js()
		. 'function lay(){var w=R.getBoundingClientRect().width;R.classList.toggle("eng",w>=700);R.classList.toggle("mob",w<700)}'
		. '(function(){if(R.getBoundingClientRect().width<700||/wpmobile|wpmobileapp|; wv\)/i.test(navigator.userAgent||""))return;var q=R.parentElement;while(q&&q!==document.documentElement){var c=getComputedStyle(q);if(c.overflowX!=="visible"||c.overflowY!=="visible"||c.contain!=="none"||(c.clipPath&&c.clipPath!=="none")){q.style.setProperty("overflow","visible","important");q.style.setProperty("contain","none","important");q.style.setProperty("clip-path","none","important")}q=q.parentElement}})();'
		. 'lay();if(window.ResizeObserver){new ResizeObserver(lay).observe(R)}else{window.addEventListener("resize",lay)}'
		. 'function qs(s){var u=new URLSearchParams(s),o=[];OK.forEach(function(k){if(u.get(k))o.push(k+"="+encodeURIComponent(u.get(k)))});return o.join("&")}'
		. 'function setHTML(el,h){el.innerHTML=h;el.querySelectorAll("script").forEach(function(o){var s=document.createElement("script");for(var i=0;i<o.attributes.length;i++){s.setAttribute(o.attributes[i].name,o.attributes[i].value)}s.text=o.text;o.parentNode.replaceChild(s,o)})}'
		. 'function post(p){var f=new FormData();f.append("action","mxb_raum");f.append("n",N);f.append("p",p);return fetch(U,{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()})}'
		. 'var TB=R.querySelectorAll(".mxb-ha button[data-t]"),tcur="g";var MK=R.querySelector(".mxb-mk"),MT={gk:"Alle Lektionen, Übungen und Anhang",k:"Alle Themen",g:"Alles in Gespräche",r:"Alles in Mein Raum",m:"Alle Methoden"};function zu(z){W.classList.toggle("zu",z);if(WK)WK.setAttribute("aria-expanded",z?"false":"true");if(MK)MK.setAttribute("aria-expanded",z?"false":"true")}function tab(t){tcur=t;if(MK&&MT[t])MK.querySelector("span").textContent=MT[t];TB.forEach(function(b){b.classList.toggle("on",b.getAttribute("data-t")===t)});W.querySelectorAll(".mxb-grp").forEach(function(g){g.style.display=g.getAttribute("data-g")===t?"":"none"})}'
		. 'TB.forEach(function(b){b.addEventListener("click",function(){var t=b.getAttribute("data-t");tab(t);var g=W.querySelector(".mxb-grp[data-g=\""+t+"\"] a.mxb-i");if(g)g.click()})});'
		. 'function gkSet(n,f){var an=n==="4";W.querySelectorAll(".mxb-gkp").forEach(function(p){var q=p.getAttribute("data-gp");if(an){if(q==="4")p.classList.toggle("on",f?true:!p.classList.contains("on"))}else if(q!=="4"){p.classList.toggle("on",q===n)}});W.querySelectorAll(".mxb-gkt").forEach(function(b){var p=W.querySelector(".mxb-gkp[data-gp=\""+b.getAttribute("data-gp")+"\"]");b.classList.toggle("on",!!p&&p.classList.contains("on"))})}W.addEventListener("click",function(e){var t=e.target.closest?e.target.closest(".mxb-gkt"):null;if(t)gkSet(t.getAttribute("data-gp"),false)});function mark(){var key=cur,m=null;if(DDM){if(/(^|&)kd=1/.test(key))key="raum=ddkomplett";else{var dn=/(^|&)dd=([256])(&|$)/.exec(key);if(dn&&W.querySelector("a.mxb-i[data-p=\"raum=ddzs\"]"))key="raum="+({2:"ddzs",5:"ddasp",6:"ddws"})[dn[2]]}}W.querySelectorAll("a.mxb-i").forEach(function(a){var on=a.getAttribute("data-p")===key;a.classList.toggle("on",on);if(on&&(!m||(a.closest(".mxb-grp")||a).getAttribute("data-g")===tcur))m=a});if(!m){var tm=/(?:^|&)t=([^&]+)/.exec(key||"");if(tm){W.querySelectorAll("a.mxb-s").forEach(function(a){if(a.getAttribute("data-p")==="v=sitzung&sz="+tm[1]){a.classList.add("on");m=a}})}}if(m){var d=m.closest("details");if(d)d.open=true;var gp=m.closest(".mxb-gkp");if(gp)gkSet(gp.getAttribute("data-gp"),true);var gr=m.closest(".mxb-grp");if(gr)tab(gr.getAttribute("data-g"))}}'
		. 'window.mxagkMenu=function(h){var g=W.querySelector(".mxb-grp[data-g=\\"gk\\"]");if(!g)return;var a=W.querySelector(".mxb-gkp.on"),n=a?a.getAttribute("data-gp"):"1";g.innerHTML=h;gkSet(n,true);mark();var s=g.querySelector(".mxb-gks"),k=R.querySelector(".mxb-hgt small");if(s&&k)k.textContent=s.textContent};'
		. 'function menu(){post("raum=menu").then(function(j){var m=W.querySelector(".mxb-eig");if(!j||!j.success||!m)return;m.innerHTML=j.data.html||"";mark()})}'
		. 'function ernte(){post("raum=ernte").then(function(j){if(!j||!j.success)return;var n=j.data.n||0;if(EK){EK.classList.toggle("neu",n>0);EK.querySelector("b").textContent="🌾 Ernte"+(n>0?" · "+n+" wartet":"")}})}'
		. 'function load(p,push){p=qs(p)||"raum=heute";if(DDM&&!/(^|&)raum=/.test(p))p="raum=deepdive"+(p&&p!=="raum=heute"?"&"+p:"");var hp=p.replace(/&?(los=1|tm=[^&]*)/g,"")||"raum=heute";cur=hp;var my=++seq;if(/(^|&)raum=(deepdive|ddego|ddasp|ddws)/.test(hp)&&tcur!=="d"){tab("d")}mark();ER.classList.remove("offen");var mob0=R.classList.contains("mob");if(mob0){R.style.minHeight=R.offsetHeight+"px"}ST.innerHTML="<div class=\"mxb-lade\">Einen Moment …</div>";'
		. 'if(push){try{history.pushState(null,"","#"+hp)}catch(e){}}'
		. 'function mxbHoch(el){try{var y=el.getBoundingClientRect().top;var p=el.parentNode,sc=null;while(p&&p!==document.body&&p!==document.documentElement){var o=getComputedStyle(p).overflowY;if((o==="auto"||o==="scroll")&&p.scrollHeight>p.clientHeight+2){sc=p;break}p=p.parentNode}if(sc){sc.scrollTop+=y-sc.getBoundingClientRect().top-12}else{window.scrollTo(0,Math.max(0,(window.pageYOffset||document.documentElement.scrollTop||0)+y-70))}}catch(e){}}'
		. 'post(p).then(function(j){if(my!==seq)return;if(j&&j.success){if(j.data.kn)window.mxbFetch(j.data.kn);auf=Date.now();setHTML(ST,j.data.html||"");}else{ST.innerHTML="<div class=\"mxk-card\"><p>"+(j&&j.data?j.data:"Das hat leider nicht geklappt.")+"</p></div>"}if(R.classList.contains("mob")){zu(true);setTimeout(function(){R.style.minHeight="";if(R.getBoundingClientRect().top<0){mxbHoch(R)}},50)}}).catch(function(){R.style.minHeight="";ST.innerHTML="<div class=\"mxk-card\"><p>Keine Verbindung. Bitte noch einmal.</p></div>"})}'
		. 'window.mxbNav=function(u,x){var p=u==null?cur:(String(u).indexOf("?")>-1?fromUrl(u):String(u));if(p===null||p===undefined)p=cur;if(x)p+="&"+x;load(p,u!=null||!!x);ernte()};'
		. 'function fromUrl(u){try{var x=new URL(u,location.href);if(x.search.indexOf("ansicht=transformation")<0)return null;var hh=x.hash.replace(/^#/,"");return /(^|&)raum=/.test(hh)?qs(hh):qs(x.search)}catch(e){return null}}'
		. 'R.addEventListener("click",function(e){var x=e.target.closest&&e.target.closest(".mxb-ex");if(x){ER.classList.remove("offen");return}var a=e.target.closest&&e.target.closest("a[href]");if(!a||!R.contains(a)||e.metaKey||e.ctrlKey||e.shiftKey||a.target==="_blank"||a.hasAttribute("data-voll"))return;var p=a.getAttribute("data-p")||fromUrl(a.href);if(p===null||p===undefined)return;e.preventDefault();load(p,true)});'
		. 'R.addEventListener("submit",function(e){if(e.defaultPrevented)return;var f=e.target;if(!f||f.tagName!=="FORM"||!R.contains(f))return;var ac=f.getAttribute("action")||"";if(ac.indexOf("admin-post.php")<0)return;var act=f.querySelector("[name=action]");if(act&&/export|download/i.test(act.value))return;var eig=!!(act&&/^mxtf_eigen/.test(act.value));e.preventDefault();var fd=new FormData(f);if(e.submitter&&e.submitter.name){fd.append(e.submitter.name,e.submitter.value)}var inE=ER.contains(f),was=cur;'
		. 'fetch(ac,{method:"POST",body:fd,credentials:"same-origin",redirect:"follow"}).then(function(r){var p=inE?null:fromUrl(r.url);ernte();if(eig)menu();if(inE){if(/^v=weg/.test(was))load(was,false);else mark()}else{load(p||was,true)}}).catch(function(){alert("Das hat leider nicht geklappt. Bitte noch einmal.")})});'
		. 'var qi=R.querySelector(".mxb-q");if(qi){qi.addEventListener("input",function(){var t=qi.value.trim().toLowerCase();if(t){W.querySelectorAll(".mxb-grp").forEach(function(g){g.style.display=""})}else{tab(tcur)}W.querySelectorAll("a.mxb-i").forEach(function(a){a.style.display=!t||a.textContent.toLowerCase().indexOf(t)>-1?"":"none"});W.querySelectorAll("details.mxb-m").forEach(function(d){var any=false;d.querySelectorAll("a.mxb-i").forEach(function(a){if(a.style.display!=="none")any=true});d.style.display=any?"":"none";if(t&&any)d.open=true})})}'
		. '[WK,MK].forEach(function(b){if(b)b.addEventListener("click",function(){zu(!W.classList.contains("zu"))})});'
		. 'if(EK){EK.addEventListener("click",function(){ER.classList.toggle("offen")})}'
		. 'tab(DDM?"d":"g");if(R.classList.contains("mob"))W.classList.add("zu");'
		// Kommt jemand nach vielen Stunden zurück, wird der Bereich frisch geladen, außer es steht noch ungespeicherter Text da
		. 'document.addEventListener("visibilitychange",function(){if(document.visibilityState!=="visible"||!auf||Date.now()-auf<288e5)return;var v=false;ST.querySelectorAll("textarea").forEach(function(x){if(x.value!==x.defaultValue)v=true});if(!v)load(cur,false)});'
		. 'window.addEventListener("popstate",function(){load(location.hash.replace(/^#/,""),false)});'
		. 'var mo=new MutationObserver(function(ms){var neu=false;ms.forEach(function(m){[].forEach.call(m.addedNodes,function(n){if(n.nodeType===1&&(n.classList.contains("mxtf-row")||n.querySelector&&n.querySelector(".mxtf-m.a:not(.typ)")))neu=true})});if(neu){clearTimeout(tm);tm=setTimeout(ernte,2500)}});mo.observe(ST,{childList:true,subtree:true});'
		. 'var start=location.hash.replace(/^#/,"")||qs(location.search)||(DDM?(/[?&]teil=ego/.test(location.search)?"raum=ddasp":"raum=deepdive"):"raum=heute");load(start,false);if(!DDM)ernte();'
		. '})();</script>';
}

function mxb_seite_html( $dd = false ) {
	$kopf = function_exists( 'mxal_kopf_html' ) ? mxal_kopf_html() : '';
	$css = function_exists( 'mxkt_reiter_css_js' ) ? preg_replace( '~<script\b.*?</script>~s', '', mxkt_reiter_css_js() ) : '';
	$alma = function_exists( 'mxal_css' ) ? mxal_css() : '';
	$chip = preg_match( '~<span class="mxkt-chip">(.*?)</span>~s', $kopf, $m ) ? trim( wp_strip_all_tags( $m[1] ) ) : '';
	$p = 'html body .mxb-wrap .mxb-hd.mxkt.mxkt.mxkt.mxkt.mxkt ';
	$hcss = '<style>' . $p . '{display:flex!important;align-items:center;gap:12px;flex-wrap:wrap;margin:0 0 12px!important;padding:10px 16px!important;border-radius:20px!important;border:1.5px solid #d9b95f!important;background:linear-gradient(135deg,#1d1450 0%,#0b0818 60%)!important;box-shadow:0 0 22px rgba(217,185,95,.28),inset 0 0 0 1px rgba(255,255,255,.05)!important}'
		. $p . '.mxb-hl{flex:1;min-width:0}' . $p . '.mxb-hl small{display:inline-block;margin:0 0 1px;font-size:10.5px;letter-spacing:.12em;text-transform:uppercase;color:#d9b95f!important;-webkit-text-fill-color:#d9b95f!important}' . $p . '.mxb-hl h2{margin:0;font-size:1.3rem;line-height:1.15;color:#fff!important;-webkit-text-fill-color:#fff!important}'
		. $p . '.mxkt-chip{flex:none;margin:0}'
		. $p . '.mxb-ha{display:flex;flex-wrap:wrap;gap:8px;align-items:center}html body .mxb-wrap .mxb-hd .mxb-ha button.mxb-wk,html body .mxb-wrap .mxb-hd .mxb-ha button.mxb-ek{display:none!important}'
		. $p . '.mxb-ha a,' . $p . '.mxb-ha button{display:inline-flex;align-items:center;justify-content:center;gap:6px;padding:8px 16px;border-radius:999px;font:inherit;font-weight:700;font-size:.95rem;line-height:1.2;text-decoration:none!important;cursor:pointer;min-width:0;flex:none}'
		. $p . '.mxb-ha a.mxb-hs{border:1px solid #d9b95f;background:#241a5a;color:#fff!important;-webkit-text-fill-color:#fff!important}' . $p . '.mxb-ha button.on{background:linear-gradient(135deg,#f6e2a0,#d9b95f);border-color:#f6e2a0;color:#241800!important;-webkit-text-fill-color:#241800!important}'
		. $p . '.mxb-ha button{border:1px solid #d9b95f;background:#241a5a;color:#fff!important;-webkit-text-fill-color:#fff!important}' . $p . '.mxb-ha button.neu{background:linear-gradient(135deg,#e9cf86,#b88a2e);color:#241800!important;-webkit-text-fill-color:#241800!important}'
		. $p . '.mxb-ha button.mxb-hgk .mxb-hgt{display:flex;flex-direction:column;align-items:flex-start;line-height:1.1}' . $p . '.mxb-ha button.mxb-hgk .mxb-hgt small{font-size:.68rem;font-weight:700;color:#7dffb0!important;-webkit-text-fill-color:#7dffb0!important}' . $p . '.mxb-ha button.mxb-hgk.on .mxb-hgt small{color:#0d5b2e!important;-webkit-text-fill-color:#0d5b2e!important}'
		. '.mxb-ha i.mxb-hi{font-style:normal}' . $p . '.mxb-ha .mxb-hlb,' . $p . '.mxb-ha .mxb-lk{display:contents}' . $p . '.mxb-ha .mxb-lk{display:none}@media(max-width:699px){' . $p . '{padding:10px 12px!important}' . $p . '.mxb-ha{width:100%;display:grid;grid-template-columns:repeat(3,minmax(0,1fr));grid-auto-rows:1fr;align-items:stretch;gap:5px}' . $p . '.mxb-ha a,' . $p . '.mxb-ha button{flex-direction:column;gap:1px;padding:5px 1px 4px;min-width:0;min-height:48px;border-radius:12px;font-size:.7rem;line-height:1.1;white-space:nowrap;overflow:hidden}' . $p . '.mxb-ha i.mxb-hi{font-size:1.15rem;line-height:1}' . $p . '.mxb-ha .mxb-ld{display:none}' . $p . '.mxb-ha .mxb-lk{display:inline}' . $p . '.mxb-ha button.mxb-hgk .mxb-hgt{align-items:center;text-align:center}' . $p . '.mxb-ha button.mxb-hgk .mxb-hgt small{font-size:.58rem}}'
		// Deep Dive am Handy: Hier gibt es oben keine Reiter, darum öffnet ein Knopf in der Kopfzeile das Menü (seit 1.980.1)
		. str_replace( '.mxb-wrap ', '.mxb-wrap.ddp.mob ', $p ) . '.mxb-ha{display:flex!important;width:auto!important}' . str_replace( '.mxb-wrap ', '.mxb-wrap.ddp.mob ', $p ) . '.mxb-ha button.mxb-wk{display:inline-flex!important;flex-direction:row;min-height:44px;padding:8px 16px;border-radius:999px;font-size:.95rem}</style>';
	return $css . $alma . mxb_css() . $hcss . '<div class="mxb-wrap' . ( $dd ? ' ddp' : '' ) . '" id="mxb-wrap">'
		. '<div class="mxkt mxal mxb-kopf mxb-hd"><div class="mxb-hl"><small>Mentor Portal</small><h2>' . ( $dd ? '🧭 Deep Dive mit ' : '✨ Wandel mit ' ) . esc_html( mxtf_name() ) . '</h2></div>'
		. '<div class="mxb-ha">' . ( $dd ? '' : '<a class="mxb-hs" data-voll="1" href="' . esc_url( mxtf_url() ) . '"><i class="mxb-hi">🏡</i><span class="mxb-hlb"><span class="mxb-ld">Start</span><span class="mxb-lk">Start</span></span></a>' . ( function_exists( 'mxagk_ok' ) && mxagk_ok() ? '<button type="button" data-t="gk" class="mxb-hgk"><i class="mxb-hi">📚</i> <span class="mxb-hgt"><span>Grundkurs</span><small>' . esc_html( mxagk_kurzstand() ) . '</small></span></button>' : '' ) . '<button type="button" data-t="k"><i class="mxb-hi">🧭</i><span class="mxb-hlb"><span class="mxb-ld">Meine Themen</span><span class="mxb-lk">Themen</span></span></button><button type="button" data-t="g"><i class="mxb-hi">💬</i><span class="mxb-hlb"><span class="mxb-ld">Gespräche</span><span class="mxb-lk">Gespräche</span></span></button><button type="button" data-t="r"><i class="mxb-hi">🌿</i><span class="mxb-hlb"><span class="mxb-ld">Mein Raum</span><span class="mxb-lk">Raum</span></span></button><button type="button" data-t="m"><i class="mxb-hi">✨</i><span class="mxb-hlb"><span class="mxb-ld">Methoden</span><span class="mxb-lk">Methoden</span></span></button>' ) . '<button type="button" class="mxb-wk" style="display:none"' . ( $dd ? ' aria-expanded="false"><b>☰ Menü</b>' : '><b>Dein Weg</b>' ) . '</button><button type="button" class="mxb-ek" style="display:none"><b>🌾 Ernte</b></button></div></div>'
		. ( $dd ? '' : '<div class="mxb-mb"><button type="button" class="mxb-mk" aria-expanded="false">☰ <span>Alles in diesem Bereich</span></button></div>' )
		. '<div class="mxb" id="mxb">'
		. '<aside class="mxb-w" aria-label="Dein Weg"><div class="mxb-wi">' . ( $dd ? mxb_weg_dd_html() : mxb_weg_html() ) . '</div></aside>'
		. '<main class="mxkt mxal mxb-st" aria-live="polite"><div class="mxb-lade">Einen Moment …</div></main>'
		. '<aside class="mxkt mxal mxb-er" aria-label="Ernte"></aside>'
		. '</div></div>' . mxb_js( $dd );
}


// Die Startseite des Portals „Wandel mit Alma“: nur der Garten, ohne Menü links und Ernte rechts.
// Jeder Klick darauf öffnet den passenden Bereich in der Seite mit Weg, Bühne und Ernte.
function mxb_start_seite_html() {
	$sprung = '<script>(function(){var h=location.hash;if(/^#(v|t|sz|raum)=/.test(h)){location.replace(location.pathname+location.search+(location.search?"&":"?")+h.slice(1))}})();</script>';
	return $sprung . '<div class="mxb-wrap mxb-start">' . mxb_heute_html() . '</div>';
}
function mxb_ist_start() {
	foreach ( array( 'v', 't', 'sz', 'raum', 'los', 'art', 'wt', 'tm', 'z', 'w' ) as $k ) { if ( isset( $_GET[ $k ] ) && '' !== $_GET[ $k ] ) { return false; } }
	return true;
}

add_filter( 'mxco_ansicht', function ( $x, $ans, $uid ) {
	if ( 'transformation' !== $ans || ! is_string( $x ) || ! empty( $GLOBALS['mxb_frag'] ) || isset( $_GET['alt'] ) ) { return $x; }
	if ( ! function_exists( 'mxtf_ok' ) || ! mxtf_ok() || false !== strpos( $x, 'noch geschlossen' ) ) { return $x; }
	try { return mxb_ist_start() ? mxb_start_seite_html() : mxb_seite_html(); } catch ( \Throwable $e ) { return $x; } // geht etwas schief, kommt die alte Ansicht
}, 70, 3 );

// ---------------------------------------------------------------------------
// Kompletter Deep Dive (seit 1.692.0): fünf Stationen, Einstieg wählbar (mit und ohne Trigger), Fortschritt je Durchlauf
// ---------------------------------------------------------------------------
function mxdkk_stationen() {
	return array(
		1 => array( '⚡', 'Trigger verarbeiten', 'Etwas hat dich getroffen: vom Auslöser bis zur Lösung.', 'raum=deepdive&dd=1' ),
		2 => array( '☯️', 'Die zwei Seiten eines Aspekts', 'Welche Angst ein Aspekt tarnt und welche Stärke in ihm steckt.', 'raum=deepdive&dd=2' ),
		3 => array( '🔎', 'Alle Glaubenssätze', 'Die Sätze dahinter, auch die kleinen und versteckten, werden gesammelt und zugeordnet.', 'raum=deepdive&dd=3' ),
		4 => array( '🎭', 'Aspektarbeit', 'Alma führt dich im Gespräch mit einem Aspekt: was er will, wovor er Angst hat, was er braucht, und eure Vereinbarung.', 'raum=deepdive&dd=5' ),
		5 => array( '🛡️', 'Widerstände', 'Alma führt dich: wogegen du dich wehrst, wie du ausweichst, welche Angst dahintersteckt, und dann das Auflösen.', 'raum=deepdive&dd=6' ),
	);
}
// Einstieg => [Name, Erklärung, Reihenfolge der Stationen]
function mxdkk_einstiege() {
	return array(
		'trigger'    => array( 'Etwas hat mich getriggert', 'Du beginnst mit dem Auslöser und gehst von dort in die Tiefe.', array( 1, 2, 3, 4, 5 ) ),
		'kennen'     => array( 'Ich will mich kennenlernen, ohne Anlass', 'Du beginnst bei deinen Aspekten. Einen Trigger brauchst du nicht, er kann am Ende dazukommen.', array( 4, 2, 3, 5, 1 ) ),
		'muster'     => array( 'Mich beschäftigt etwas Wiederkehrendes', 'Ein Muster, eine Angst oder ein Satz, der immer wieder auftaucht. Du beginnst bei den Glaubenssätzen.', array( 3, 2, 4, 5, 1 ) ),
		'widerstand' => array( 'Ich spüre Widerstand oder eine Blockade', 'Du beginnst bei dem, wogegen du dich wehrst, und schaust dann, welcher Aspekt dahintersteckt.', array( 5, 4, 2, 3, 1 ) ),
	);
}
// Bei jedem Einstieg ohne Auslöser ist die Station „Trigger verarbeiten“ freiwillig (seit 1.980.1 zählt sie dann auch nicht mehr als offen)
function mxdkk_optional( $e ) { return in_array( $e, array( '', 'trigger' ), true ) ? array() : array( 1 ); }
function mxdkk_lauf( $uid, $start ) { return substr( md5( 'k' . (int) $uid . '-' . (int) $start ), 0, 12 ); }
// Gehört ein Gespräch zum laufenden Durchlauf? Seit dessen Beginn geführt oder mit seiner Kennung
function mxdkk_dabei( $uid, $s, $m ) { return $m['start'] > 0 && ( (int) ( $s['ts'] ?? 0 ) >= $m['start'] || ( $s['lauf'] ?? '' ) === mxdkk_lauf( $uid, $m['start'] ) ); }
// Für das Gespräch: Kennung, Beginn, Reihenfolge und Stand des Durchlaufs, hier mit den Nummern der Deep-Dive-Teile (Station 4 = Teil 5, Station 5 = Teil 6)
function mxdkk_kd( $uid ) {
	$m = mxdkk_meta( $uid ); if ( '' === $m['einstieg'] || ! $m['start'] ) { return null; }
	$tl = function ( $i ) { return $i >= 4 ? $i + 1 : (int) $i; }; $d = array(); foreach ( array_keys( (array) mxdkk_stand( $uid )['done'] ) as $i ) { $d[ $tl( (int) $i ) ] = 1; }
	$n = array(); foreach ( mxdkk_stationen() as $i => $x ) { $n[ $tl( $i ) ] = $x[1]; }
	return array( 'lauf' => mxdkk_lauf( $uid, $m['start'] ), 'start' => $m['start'], 'order' => array_map( $tl, mxdkk_einstiege()[ $m['einstieg'] ][2] ), 'opt' => array_map( $tl, mxdkk_optional( $m['einstieg'] ) ), 'done' => (object) $d, 'namen' => (object) $n );
}
function mxdkk_meta( $uid ) {
	$m = get_user_meta( $uid, 'mxdk_komplett', true ); if ( ! is_array( $m ) ) { $m = array(); }
	$e = (string) ( $m['einstieg'] ?? '' ); if ( ! isset( mxdkk_einstiege()[ $e ] ) ) { $e = ''; }
	$ab = is_array( $m['abschluss'] ?? null ) ? $m['abschluss'] : array();
	return array( 'einstieg' => $e, 'start' => (int) ( $m['start'] ?? 0 ), 'hand' => array_values( array_filter( array_map( 'intval', (array) ( $m['hand'] ?? array() ) ) ) ), 'abschluss' => $ab );
}
// Abschluss (seit 1.697.0, Etappe 3): beendete Gespräche dieses Durchlaufs, Belastung vorher/nachher, Rückblick und Beobachter-Satz von Alma
function mxdkk_sitzungen( $uid ) {
	$m = mxdkk_meta( $uid ); $o = array();
	if ( ! function_exists( 'mxdk_laden' ) || ! $m['start'] ) { return $o; }
	foreach ( mxdk_laden( $uid ) as $s ) { if ( is_array( $s ) && empty( $s['kein'] ) && ! empty( $s['fertig'] ) && mxdkk_dabei( $uid, $s, $m ) ) { $o[] = $s; } }
	usort( $o, function ( $a, $b ) { return (int) ( $a['ts'] ?? 0 ) - (int) ( $b['ts'] ?? 0 ); } );
	return $o;
}
// Belastung am Anfang und am Ende (0 bis 10): aus dem Trigger-Gespräch dieses Durchlaufs; '' wenn es keins gibt
function mxdkk_belastung( $uid ) {
	foreach ( mxdkk_sitzungen( $uid ) as $s ) {
		if ( 1 !== (int) ( $s['teil'] ?? 1 ) ) { continue; }
		$d = (array) ( $s['daten'] ?? array() ); $v = trim( (string) ( $d['staerke_vor'] ?? '' ) ); $n = trim( (string) ( $d['staerke_nach'] ?? '' ) );
		if ( '' !== $v ) { return array( 'vor' => $v, 'nach' => $n ); }
	}
	return array( 'vor' => '', 'nach' => '' );
}
// Abgelegte Durchläufe (seit 1.759.0): ein fertiger Durchlauf wandert in "Meine Deep Dives", die Seite "Kompletter Deep Dive" startet frisch
function mxdkk_archiv( $uid ) { $a = get_user_meta( $uid, 'mxdk_komplett_archiv', true ); return is_array( $a ) ? array_values( array_filter( $a, 'is_array' ) ) : array(); }
function mxdkk_fertig( $uid ) {
	$st = mxdkk_stand( $uid ); $o = (array) $st['order']; $d = (array) $st['done'];
	if ( ! $o ) { return false; }
	foreach ( array_diff( $o, mxdkk_optional( $st['einstieg'] ) ) as $i ) { if ( empty( $d[ $i ] ) ) { return false; } }
	return true;
}
function mxdkk_ablegen( $uid ) {
	$m = mxdkk_meta( $uid ); if ( '' === $m['einstieg'] ) { return null; }
	$bl = mxdkk_belastung( $uid ); $sit = mxdkk_sitzungen( $uid ); $test = false;
	foreach ( $sit as $x ) { if ( ! empty( $x['test'] ) ) { $test = true; } }
	$e = array( 'id' => 'k' . time(), 'einstieg' => $m['einstieg'], 'start' => $m['start'], 'ende' => time(), 'abs' => ! empty( $m['abschluss']['text'] ) ? (string) $m['abschluss']['text'] : '', 'vor' => $bl['vor'], 'nach' => $bl['nach'], 'n' => count( $sit ) );
	if ( $test ) { $e['test'] = true; }
	$a = mxdkk_archiv( $uid ); array_unshift( $a, $e );
	update_user_meta( $uid, 'mxdk_komplett_archiv', array_slice( $a, 0, 30 ) );
	update_user_meta( $uid, 'mxdk_komplett', array( 'einstieg' => '', 'start' => time(), 'hand' => array() ) );
	return $e;
}
function mxdkk_archiv_html( $uid ) {
	$a = mxdkk_archiv( $uid ); if ( ! $a ) { return ''; }
	$ei = mxdkk_einstiege(); $opt = ''; $div = '';
	foreach ( $a as $i => $e ) {
		$d = date_i18n( 'j. F Y', (int) ( $e['ende'] ?? time() ) );
		$opt .= '<option value="' . (int) $i . '">Kompletter Deep Dive vom ' . esc_html( $d ) . '</option>';
		$b = '<p style="margin:0 0 8px;font-size:.9rem"><b>Einstieg:</b> ' . esc_html( $ei[ $e['einstieg'] ?? '' ][0] ?? '' ) . ' · ' . (int) ( $e['n'] ?? 0 ) . ' Gespräche</p>';
		if ( '' !== (string) ( $e['vor'] ?? '' ) ) { $b .= '<p style="margin:0 0 8px;font-weight:800">Belastung: ' . esc_html( $e['vor'] ) . ' → ' . ( '' !== (string) ( $e['nach'] ?? '' ) ? esc_html( $e['nach'] ) : 'offen' ) . '</p>'; }
		if ( '' !== (string) ( $e['abs'] ?? '' ) ) {
			$cur = '';
			foreach ( preg_split( '/\n/', (string) $e['abs'] ) as $z ) {
				if ( preg_match( '/^##\s*(.*)$/u', $z, $mm ) ) { $cur = trim( $mm[1] ); $b .= '<h4 style="margin:14px 0 6px;padding:0 0 4px;border-bottom:2px solid #7459c0;font-size:1.05rem;color:#4b3a9a">' . esc_html( $cur ) . '</h4>'; continue; }
				$z = trim( $z ); if ( '' === $z ) { continue; }
				$b .= '<p style="margin:0 0 8px;line-height:1.5' . ( false !== stripos( $cur, 'Beobachter' ) ? ';font-weight:800' : '' ) . '">' . esc_html( $z ) . '</p>';
			}
		} else { $b .= '<p style="margin:0">Dieser Durchlauf wurde ohne Abschluss von Alma abgelegt. Die einzelnen Gespräche stehen unten in der Liste.</p>'; }
		$div .= '<div class="mxdkk-ar" data-k="' . (int) $i . '"' . ( $i ? ' hidden' : '' ) . '>' . $b . '</div>';
	}
	return '<div style="margin:0 0 14px;padding:14px 16px;border-radius:14px;background:#efe8ff;border:2px solid #7459c0;color:#241a52"><b style="display:block;margin:0 0 8px">🦋 Meine kompletten Durchläufe (' . count( $a ) . ')</b>'
		. '<select id="mxdkk-as" style="width:100%;min-height:44px;padding:8px 12px;border-radius:12px;border:1px solid #9a85f0;background:#fff;color:#241a52;font-weight:700;margin:0 0 10px" aria-label="Kompletten Durchlauf wählen" onchange="var v=this.value;document.querySelectorAll(\'.mxdkk-ar\').forEach(function(x){x.hidden=x.getAttribute(\'data-k\')!==v})">' . $opt . '</select>' . $div . '</div>';
}
// Nur für Admins (seit 1.699.0): erfundene Testdaten für alle Stationen und Zurücksetzen (nur die als test markierten Gespräche)
function mxdkk_testdaten( $uid ) {
	if ( ! function_exists( 'mxdk_laden' ) || ! function_exists( 'mxdk_sichern' ) ) { return; }
	$m = mxdkk_meta( $uid ); $e = '' !== $m['einstieg'] ? $m['einstieg'] : 'trigger'; $t0 = time();
	update_user_meta( $uid, 'mxdk_komplett', array( 'einstieg' => $e, 'start' => $t0 - 60, 'hand' => array( 4, 5 ), 'abschluss' => array() ) );
	$all = mxdk_laden( $uid ); $lauf = 'test' . $t0;
	$d = array(
		1 => array( 'staerke_vor' => '8', 'was' => 'Eine Kollegin hat mich in der Besprechung übergangen (Testdaten)', 'aspekt' => 'Die Unsichtbare', 'ausloeser' => 'Mein Vorschlag wurde nicht beachtet', 'reaktion' => 'Ich habe mich zurückgezogen und geschwiegen', 'darunter' => 'Die Angst, nicht wichtig zu sein', 'glaubenssatz' => 'Ich zähle nicht', 'staerke_nach' => '3', 'mitnehmen' => 'Ich darf mich zeigen, auch wenn jemand nicht reagiert', 'loslassen' => 'Den Satz „Ich zähle nicht“' ),
		2 => array( 'p_zeigt' => 'Sie macht sich klein und bleibt still', 'p_angst' => 'Nicht gesehen zu werden', 'p_urangst' => 'Allein zu sein', 'p_pol' => 'Sichtbar und selbstbewusst', 'p_freiheit' => 'Ich darf da sein, ohne etwas zu leisten' ),
		3 => array( 'g_thema' => 'Wert und Sichtbarkeit', 'g_obersaetze' => 'Ich bin nur wertvoll, wenn ich gesehen werde', 'g_offen' => 'Wenn ich etwas sage, stört es' ),
		5 => array( 'a1' => 'Sie will geschützt bleiben', 'a2' => 'Sie fürchtet Ablehnung', 'a3' => 'Sie braucht Sicherheit, bevor sie spricht', 'vereinbarung' => 'Ich sage einen Satz pro Besprechung, sie darf dabei zittern' ),
		6 => array( 'w_gegen' => 'Dagegen, mich zu zeigen', 'w_angst' => 'Dass man mich abwertet', 'w_klar' => 'Ich zeige mich in kleinen Schritten' ),
	);
	$i = 0;
	foreach ( $d as $teil => $daten ) { $i++; $id = 'test' . $t0 . $i; $all[ $id ] = array( 'id' => $id, 'teil' => $teil, 'lauf' => $lauf, 'daten' => $daten, 'msgs' => array(), 'fertig' => true, 'test' => true, 'ts' => $t0 + $i, 'upd' => $t0 + $i ); }
	mxdk_sichern( $uid, $all );
}
function mxdkk_testweg( $uid ) {
	$m = mxdkk_meta( $uid );
	if ( function_exists( 'mxdk_laden' ) && function_exists( 'mxdk_sichern' ) ) { $all = mxdk_laden( $uid ); foreach ( $all as $k => $x ) { if ( is_array( $x ) && ! empty( $x['test'] ) ) { unset( $all[ $k ] ); } } mxdk_sichern( $uid, $all ); }
	update_user_meta( $uid, 'mxdk_komplett_archiv', array_values( array_filter( mxdkk_archiv( $uid ), function ( $x ) { return empty( $x['test'] ); } ) ) );
	update_user_meta( $uid, 'mxdk_komplett', array( 'einstieg' => $m['einstieg'], 'start' => time(), 'hand' => array(), 'abschluss' => array() ) );
}
function mxdkk_digest( $uid ) {
	$f = function_exists( 'mxdk_felder' ) ? mxdk_felder() : array(); $t = function_exists( 'mxdk_teile' ) ? mxdk_teile() : array(); $o = '';
	foreach ( mxdkk_sitzungen( $uid ) as $s ) {
		$tl = (int) ( $s['teil'] ?? 1 ); $o .= "\n### " . ( $t[ $tl ][0] ?? 'Gespräch' ) . "\n";
		foreach ( (array) ( $s['daten'] ?? array() ) as $k => $v ) { $v = trim( (string) $v ); if ( '' === $v || ! isset( $f[ $k ] ) ) { continue; } $o .= '- ' . preg_replace( '/^\S+\s/u', '', (string) $f[ $k ][0] ) . ': ' . $v . "\n"; }
	}
	return function_exists( 'mb_substr' ) ? mb_substr( $o, 0, 16000 ) : substr( $o, 0, 16000 );
}
function mxdkk_abschluss_schreiben( $uid ) {
	$dg = mxdkk_digest( $uid ); if ( '' === trim( $dg ) ) { return array( false, 'Beende zuerst mindestens eine Station, dann kann Alma den Abschluss schreiben.' ); }
	$b = mxdkk_belastung( $uid );
	$sys = "Du bist Alma, die persönliche Begleiterin in der Matrixxer Academy. {{NAME}} hat gerade einen „Kompletten Deep Dive“ gemacht (Stationen: Trigger, Zwei Seiten eines Aspekts, Glaubenssätze, Aspektarbeit, Widerstände). Du schreibst jetzt den Abschluss auf Deutsch, per Du, warm, klar und konkret, in deiner ruhigen Stimme, ohne Floskeln und ohne Heilversprechen. Stütze dich nur auf die Daten unten und erfinde nichts. Keine Fragen. Gliedere genau so, jeweils eine Zeile mit '## ' davor:\n"
		. "## Rückblick\nVier bis sechs Sätze: Was hat sich in diesem Durchlauf gezeigt (Aspekt, Angst dahinter, Glaubenssätze, Vereinbarung, Widerstand), was verbindet die Stationen, was hat sich bewegt. Nenne konkrete Wörter und Sätze aus den Daten." . ( '' !== $b['vor'] && '' !== $b['nach'] ? " Erwähne die Belastung: am Anfang {$b['vor']} von 10, am Ende {$b['nach']} von 10." : '' ) . "\n"
		. "## Beobachter-Satz\nEin bis zwei kurze, klare Sätze in der Ich-Form. Der erste benennt die Stimme oder den Satz aus diesem Durchlauf mit ihren eigenen Worten, der zweite stellt Abstand her: Sie ist nicht diese Stimme, sondern die, die sie wahrnimmt. Einfach und alltagssprachlich, ohne Schachtelsätze und ohne Fachwörter. Beispiel für den Aufbau (nicht wörtlich übernehmen): „Ich höre eine Stimme in mir sagen: Ich zähle nicht. Ich bin nicht diese Stimme, ich bin die, die sie hört.“ Höchstens 30 Wörter, so dass sie ihn mitnehmen und laut wiederholen kann. Schreibe ihn in ZWEI Fassungen, jede in einer eigenen Zeile: Zeile 1 beginnt mit „Ich:“ (wie im Beispiel), Zeile 2 beginnt mit „Mit Abstand:“ und sagt dasselbe zu ihr in der Du-Form mit ihrem Vornamen {{NAME}} am Anfang („{{NAME}}, du hörst eine Stimme in dir sagen: … Du bist nicht diese Stimme, du bist die, die sie hört.“). Wer von sich selbst in der zweiten oder dritten Person spricht, gewinnt mehr inneren Abstand zu einem aufgewühlten Gefühl; sie darf die Fassung wählen, die sich besser anfühlt."
		. "\n## Für später\nDiesen Abschnitt schreibst du nur, wenn in den Daten etwas unter „Das möchte ich mir später noch ansehen“ oder „Damit geht es beim nächsten Mal weiter“ steht: Nenne es in ein bis drei kurzen Zeilen. Sonst lässt du ihn ganz weg.";
	list( $ok, $txt ) = mxw_claude( $sys, array( array( 'role' => 'user', 'content' => "Das hat sie in diesem Durchlauf festgehalten:\n" . $dg ) ), 1500, 'durchlauf' );
	if ( ! $ok ) { return array( false, (string) $txt ); }
	return array( true, trim( (string) $txt ) );
}
// Stand: Stationen 1 bis 3 sind erledigt, wenn seit dem Start ein beendetes Gespräch dazu existiert; 4 und 5 per Haken
function mxdkk_stand( $uid ) {
	$m = mxdkk_meta( $uid ); $done = array();
	if ( function_exists( 'mxdk_laden' ) ) {
		foreach ( mxdk_laden( $uid ) as $s ) {
			if ( ! is_array( $s ) || ! empty( $s['kein'] ) || empty( $s['fertig'] ) ) { continue; }
			if ( ! mxdkk_dabei( $uid, $s, $m ) ) { continue; }
			$t = (int) ( $s['teil'] ?? 1 ); if ( $t >= 1 && $t <= 3 ) { $done[ $t ] = true; } elseif ( 5 === $t ) { $done[4] = true; } elseif ( 6 === $t ) { $done[5] = true; }
		}
	}
	foreach ( $m['hand'] as $n ) { if ( in_array( $n, array( 4, 5 ), true ) ) { $done[ $n ] = true; } }
	$ei = mxdkk_einstiege(); $ord = '' !== $m['einstieg'] ? $ei[ $m['einstieg'] ][2] : array();
	$ab = $m['abschluss']; $bl = mxdkk_belastung( $uid );
	return array( 'einstieg' => $m['einstieg'], 'order' => $ord, 'done' => (object) $done, 'n' => count( mxdkk_sitzungen( $uid ) ), 'adm' => current_user_can( 'manage_options' ), 'bel' => $bl, 'opt' => mxdkk_optional( $m['einstieg'] ), 'fertig' => ( $ord && ! array_diff( $ord, array_keys( $done ), mxdkk_optional( $m['einstieg'] ) ) ), 'abs' => ! empty( $ab['text'] ) ? array( 'text' => (string) $ab['text'], 'ts' => (int) ( $ab['ts'] ?? 0 ) ) : null );
}
add_action( 'wp_ajax_mxdkk', function () {
	check_ajax_referer( 'mxb', 'n' );
	if ( ! function_exists( 'mxb_dd_ok' ) || ! mxb_dd_ok() ) { wp_send_json_error( 'Kein Zugriff.' ); }
	$uid = get_current_user_id(); $m = mxdkk_meta( $uid ); $do = sanitize_key( wp_unslash( $_POST['do'] ?? '' ) ); $abg = null;
	if ( 'einstieg' === $do ) {
		$e = sanitize_key( wp_unslash( $_POST['e'] ?? '' ) );
		// Läuft schon ein Durchlauf, ändert der Wechsel nur die Reihenfolge: Erledigtes bleibt erledigt (seit 1.980.1)
		if ( isset( mxdkk_einstiege()[ $e ] ) ) { update_user_meta( $uid, 'mxdk_komplett', '' !== $m['einstieg'] && $m['start'] ? array( 'einstieg' => $e, 'start' => $m['start'], 'hand' => $m['hand'], 'abschluss' => $m['abschluss'] ) : array( 'einstieg' => $e, 'start' => time(), 'hand' => array() ) ); }
	} elseif ( 'hand' === $do ) {
		$st = (int) ( $_POST['st'] ?? 0 ); $an = ! empty( $_POST['an'] ); $h = $m['hand'];
		if ( in_array( $st, array( 4, 5 ), true ) ) { $h = array_values( array_diff( $h, array( $st ) ) ); if ( $an ) { $h[] = $st; } update_user_meta( $uid, 'mxdk_komplett', array( 'einstieg' => $m['einstieg'], 'start' => $m['start'], 'hand' => $h, 'abschluss' => $m['abschluss'] ) ); }
	} elseif ( 'testdaten' === $do && current_user_can( 'manage_options' ) ) {
		mxdkk_testdaten( $uid );
	} elseif ( 'testweg' === $do && current_user_can( 'manage_options' ) ) {
		mxdkk_testweg( $uid );
	} elseif ( 'abschluss' === $do ) {
		if ( function_exists( 'set_time_limit' ) ) { @set_time_limit( 120 ); }
		list( $ok, $txt ) = mxdkk_abschluss_schreiben( $uid );
		if ( ! $ok ) { wp_send_json_error( $txt ); }
		update_user_meta( $uid, 'mxdk_komplett', array( 'einstieg' => $m['einstieg'], 'start' => $m['start'], 'hand' => $m['hand'], 'abschluss' => array( 'text' => $txt, 'ts' => time() ) ) );
		if ( mxdkk_fertig( $uid ) ) { $abg = mxdkk_ablegen( $uid ); } // fertiger Durchlauf wird mit dem Abschluss abgelegt
	} elseif ( 'beenden' === $do ) {
		if ( mxdkk_fertig( $uid ) || (array) mxdkk_stand( $uid )['done'] ) { $abg = mxdkk_ablegen( $uid ); } // auch ein halber Durchlauf darf abgelegt werden, danach beginnt die Seite frisch
	} elseif ( 'neu' === $do ) {
		update_user_meta( $uid, 'mxdk_komplett', array( 'einstieg' => $m['einstieg'], 'start' => time(), 'hand' => array() ) );
	}
	$r = mxdkk_stand( $uid ); if ( $abg ) { $r['abg'] = array( 'text' => (string) $abg['abs'] ); }
	wp_send_json_success( $r );
} );
function mxb_ddkomplett_html() {
	if ( ! mxb_dd_ok() ) { return '<div class="mxk-card"><p>Dieser Bereich ist für dich noch nicht freigeschaltet.</p></div>'; }
	$uid = get_current_user_id();
	$m0 = mxdkk_meta( $uid ); if ( ! empty( $m0['abschluss']['text'] ) && mxdkk_fertig( $uid ) ) { mxdkk_ablegen( $uid ); } // alter, fertiger Durchlauf: ablegen, Seite startet frisch
	$st = array(); foreach ( mxdkk_stationen() as $n => $x ) { $q = array(); parse_str( $x[3], $q ); if ( 0 === strpos( $x[3], 'raum=deepdive' ) ) { $x[3] .= '&kd=1'; $q['kd'] = '1'; } $st[ $n ] = array( 'i' => $x[0], 't' => $x[1], 'd' => $x[2], 'p' => $x[3], 'u' => mxb_dd_url( $q ) ); }
	$ei = array(); foreach ( mxdkk_einstiege() as $k => $x ) { $ei[ $k ] = array( 'n' => $x[0], 'd' => $x[1] ); }
	$j = function ( $x ) { return wp_json_encode( $x, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE ); };
	$css = '<style>
.ddk{max-width:860px;margin:0 auto;color:#241a52}.ddk *{box-sizing:border-box}
.ddk-c{margin:0 0 14px;border-radius:18px;background:#efe8ff;border:1px solid #9a85f0;overflow:hidden}
.ddk-h{padding:12px 16px;background:#7459c0;color:#fff;font-size:1.05rem;font-weight:800}
.ddk-b{padding:14px 16px}.ddk-b p{margin:0 0 10px;line-height:1.5;color:#241a52}
.ddk select{width:100%;min-height:46px;padding:8px 12px;border-radius:12px;border:1px solid #9a85f0;background:#fff;color:#241a52;font-size:1rem;font-weight:700}
.ddk-ex{margin:10px 0 0;padding:10px 12px;border-radius:12px;background:#fff;border-left:4px solid #7459c0;font-size:.95rem}
.ddk-r{display:grid;grid-template-columns:44px minmax(0,1fr) auto;gap:12px;align-items:center;margin:0 0 10px;padding:12px;border-radius:14px;background:#fff;border:1px solid #cdbcff}
.ddk-r.ok{background:#f1f9f4;border-color:#9fcfb2}.ddk-r.nx{border:2px solid #7459c0;box-shadow:0 0 0 3px rgba(116,89,192,.15)}
.ddk-n{width:44px;height:44px;border-radius:50%;display:flex;align-items:center;justify-content:center;background:#e4dcf8;font-size:1.3rem}.ddk-r.ok .ddk-n{background:#cfeadb}
.ddk-r b{display:block;font-size:1rem;color:#241a52}.ddk-r small{display:block;margin:2px 0 0;color:#5d5290;font-size:.86rem;line-height:1.35}
.ddk-a{display:flex;flex-direction:column;gap:6px;align-items:stretch;min-width:132px}
.ddk-a a,.ddk-a button{display:block;text-align:center;padding:9px 12px;border-radius:999px;border:0;background:#7459c0;color:#fff!important;-webkit-text-fill-color:#fff;font-size:.9rem;font-weight:800;text-decoration:none;cursor:pointer}
.ddk-a button.hk{background:transparent;color:#5d5290!important;-webkit-text-fill-color:#5d5290;border:1px solid #9a85f0;font-weight:700;font-size:.82rem}
.ddk-r.ok .ddk-a a{background:#fff;color:#4b3a9a!important;-webkit-text-fill-color:#4b3a9a;border:1px solid #9a85f0}
.ddk-fz{display:flex;align-items:center;justify-content:space-between;gap:10px;margin:0 0 12px;font-weight:800;color:#241a52}
.ddk-bar{height:8px;border-radius:99px;background:#d9cff6;overflow:hidden;margin:0 0 14px}.ddk-bar i{display:block;height:100%;background:#7459c0}
.ddk-bel{display:flex;align-items:center;justify-content:center;gap:14px;margin:0 0 12px;padding:12px;border-radius:14px;background:#fff;border:1px solid #cdbcff;font-weight:800;color:#241a52}.ddk-bel b{font-size:1.9rem}.ddk-bel small{display:block;font-size:.78rem;font-weight:700;color:#5d5290}.ddk-bel i{font-style:normal;font-size:1.4rem;color:#7459c0}
.ddk-ab h4{margin:18px 0 8px;padding:0 0 6px;border-bottom:2px solid #7459c0;font-size:1.1rem;font-weight:800;color:#4b3a9a}.ddk-bs{margin:6px 0 12px;padding:14px 16px;border-radius:14px;background:#fff;border:2px solid #7459c0;font-size:1.05rem;font-weight:800;line-height:1.45;color:#241a52}
.ddk-abbtn{display:inline-block;padding:10px 18px;border-radius:999px;border:0;background:#7459c0;color:#fff;-webkit-text-fill-color:#fff;font-size:.95rem;font-weight:800;cursor:pointer}.ddk-abbtn:disabled{opacity:.55;cursor:default}
.ddk-nw{background:transparent;border:0;color:#5d5290;text-decoration:underline;cursor:pointer;font-size:.85rem;padding:0}
@media(max-width:620px){.ddk-r{grid-template-columns:40px minmax(0,1fr)}.ddk-a{grid-column:1 / -1;flex-direction:row}.ddk-a a,.ddk-a button{flex:1}}
</style>';
	$html = '<div class="ddk" id="ddk"><div class="ddk-c"><div class="ddk-h">🦋 Kompletter Deep Dive</div><div class="ddk-b">'
		. '<p>Ein Thema, fünf Stationen, ein roter Faden: Jede Station macht dort weiter, wo die letzte aufgehört hat. Plane etwa eine Stunde ein. Du kannst jederzeit unterbrechen, alles bleibt gespeichert.</p><p>Möchtest du eine Station besonders ausführlich machen, findest du sie einzeln im Menü.</p>'
		. '<label for="ddk-s" style="display:block;margin:0 0 6px;font-weight:800">Wie kommst du heute hierher?</label><select id="ddk-s" aria-label="Wie kommst du heute hierher?"></select><div class="ddk-ex" id="ddk-ex"></div></div></div>'
		. '<div class="ddk-c" id="ddk-w" style="display:none"><div class="ddk-h">Deine Stationen</div><div class="ddk-b"><div class="ddk-fz"><span id="ddk-fz"></span><button type="button" class="ddk-nw" id="ddk-nw" style="display:none">Durchlauf beenden</button></div><div class="ddk-bar"><i id="ddk-bi" style="width:0"></i></div><div id="ddk-l"></div></div></div><div class="ddk-c" id="ddk-ab" style="display:none"><div class="ddk-h">🌅 Dein Abschluss</div><div class="ddk-b" id="ddk-abb"></div></div></div>';
	$js = '<script>(function(){var U=' . $j( admin_url( 'admin-ajax.php' ) ) . ',N=' . $j( wp_create_nonce( 'mxb' ) ) . ',ST=' . $j( $st ) . ',EI=' . $j( $ei ) . ',S=' . $j( mxdkk_stand( $uid ) ) . ';var s=document.getElementById("ddk-s");if(!s)return;
function el(t,c,x){var e=document.createElement(t);if(c)e.className=c;if(x!==undefined)e.textContent=x;return e}
function ax(f,cb){var x=new FormData();x.append("action","mxdkk");x.append("n",N);for(var k in f)x.append(k,f[k]);fetch(U,{method:"POST",body:x,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){if(j&&j.success){S=j.data;draw();if(cb)cb()}else{draw();if(j&&j.data)alert(j.data)}}).catch(function(){draw();alert("Keine Verbindung. Bitte versuche es gleich noch einmal.")})}
function rtext(b,t){var cur=null;t.split(/\n/).forEach(function(z){if(/^##\s*/.test(z)){cur=z.replace(/^##\s*/,"").trim();b.appendChild(el("h4","",cur));return}z=z.trim();if(!z)return;b.appendChild(el("p",/Beobachter/i.test(cur||"")?"ddk-bs":"",z))})}
function abschluss(){var c=document.getElementById("ddk-ab"),b=document.getElementById("ddk-abb");if(!S.einstieg){if(S.abg){c.style.display="";b.innerHTML="";b.className="ddk-b ddk-ab";b.appendChild(el("p","","✓ Dein Durchlauf ist abgeschlossen und liegt jetzt unter „Meine Deep Dives“. Wenn du magst, wähle oben einen Einstieg und beginne frisch."));if(S.abg.text)rtext(b,S.abg.text)}else{c.style.display="none"}return}c.style.display="";b.innerHTML="";b.className="ddk-b ddk-ab";var bl=S.bel||{};
 if(bl.vor!==""&&bl.vor!==undefined){var w=el("div","ddk-bel"),a=el("div"),z=el("div");a.appendChild(el("b","",bl.vor));a.appendChild(el("small","","Belastung am Anfang"));w.appendChild(a);w.appendChild(el("i","","→"));if(bl.nach!==""){z.appendChild(el("b","",bl.nach));z.appendChild(el("small","","Belastung am Ende"))}else{z.appendChild(el("b","","?"));z.appendChild(el("small","","am Ende noch offen"))}w.appendChild(z);b.appendChild(w);
  var dv=parseFloat(bl.vor),dn=parseFloat(bl.nach);if(!isNaN(dv)&&!isNaN(dn)&&dn<dv)b.appendChild(el("p","","Das sind "+(dv-dn)+" Punkte leichter als am Anfang."))}
 else b.appendChild(el("p","","Die Belastung vorher und nachher erscheint hier, sobald du die Station „Trigger verarbeiten“ beendet hast."));
 if(S.abs&&S.abs.text){rtext(b,S.abs.text)}
 else b.appendChild(el("p","","Alma schreibt dir einen Rückblick auf deinen ganzen Durchlauf und einen Beobachter-Satz zum Mitnehmen."+(S.n?"":" Das geht, sobald du die erste Station beendet hast.")));
 var k=el("button","ddk-abbtn",S.abs&&S.abs.text?"Neu schreiben lassen":"Abschluss mit Alma schreiben");k.type="button";k.disabled=!S.n;k.onclick=function(){k.disabled=true;k.textContent="Alma schreibt …";ax({do:"abschluss"})};b.appendChild(k);
 if(S.adm){var t=el("p","");t.style.marginTop="14px";t.style.fontSize=".85rem";var t1=el("button","ddk-nw","Nur Admin: Testdaten einfügen"),t2=el("button","ddk-nw","Test zurücksetzen");t1.type=t2.type="button";t2.style.marginLeft="14px";t1.onclick=function(){if(!S.einstieg){alert("Wähle oben zuerst einen Einstieg.");return}ax({do:"testdaten"})};t2.onclick=function(){if(confirm("Alle Testgespräche, den Abschluss und die Häkchen entfernen? Echte Gespräche bleiben."))ax({do:"testweg"})};t.appendChild(t1);t.appendChild(t2);b.appendChild(t)}}
var o=el("option","","Bitte wählen …");o.value="";s.appendChild(o);for(var k in EI){var p=el("option","",EI[k].n);p.value=k;s.appendChild(p)}
function draw(){abschluss();s.value=S.einstieg||"";var ex=document.getElementById("ddk-ex");ex.textContent=S.einstieg?EI[S.einstieg].d:"Wähle aus, womit du heute beginnen möchtest. Danach siehst du deine Stationen in der passenden Reihenfolge.";var w=document.getElementById("ddk-w");if(!S.einstieg){w.style.display="none";return}w.style.display="";var l=document.getElementById("ddk-l");l.innerHTML="";var n=0,nx=0,ord=S.order||[],opt=S.opt||[],ges=ord.length-opt.length,irg=false;ord.forEach(function(i){var o=opt.indexOf(i)>-1;if(S.done&&S.done[i]){irg=true;if(!o)n++}else if(!nx&&!o)nx=i});
document.getElementById("ddk-fz").textContent=n+" von "+ges+" Stationen erledigt";document.getElementById("ddk-nw").style.display=S.fertig||irg?"":"none";document.getElementById("ddk-bi").style.width=Math.round(n*100/ges)+"%";
ord.forEach(function(i,ix){var d=ST[i],ok=!!(S.done&&S.done[i]),r=el("div","ddk-r"+(ok?" ok":"")+(i===nx?" nx":"")),a=el("div","ddk-n",ok?"✓":d.i),m=el("div"),b=el("b","",(ix+1)+" · "+d.t);m.appendChild(b);m.appendChild(el("small","",d.d+(opt.indexOf(i)>-1?" Freiwillig: nur, wenn dir ein Anlass einfällt.":"")));var ac=el("div","ddk-a"),g=el("a","",ok?"Noch einmal öffnen":(i===nx?"Jetzt starten":"Öffnen"));g.href=d.u;g.setAttribute("data-p",d.p+(ok?"":"&los=1"));ac.appendChild(g);if(i>=4){var h=el("button","hk",ok?"Haken entfernen":"Als erledigt markieren");h.type="button";h.onclick=function(){ax({do:"hand",st:i,an:ok?"":"1"})};ac.appendChild(h)}r.appendChild(a);r.appendChild(m);r.appendChild(ac);l.appendChild(r)})}
s.onchange=function(){if(s.value)ax({do:"einstieg",e:s.value})};
document.getElementById("ddk-nw").onclick=function(){if(confirm((S.fertig?"":"Es sind noch nicht alle Stationen erledigt. ")+"Durchlauf beenden? Er wird unter Meine Deep Dives abgelegt, alles Festgehaltene bleibt in deinen Bereichen gespeichert. Danach beginnt diese Seite frisch."))ax({do:"beenden"})};
draw()})();</script>';
	return ( function_exists( 'mxp_dd_css' ) ? mxp_dd_css() : '' ) . $css . $html . $js;
}
