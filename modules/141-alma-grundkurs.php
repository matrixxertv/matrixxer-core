<?php
/* Matrixxer Core – Modul: Grundkurs in Wandel mit Alma (Reiter "Grundkurs").
   Inhalt 1:1 aus dem Bewusstseins- und Persönlichkeitstraining (Mentor Portal Edition), Daten in data/alma-grundkurs.php.
   Alles öffnet auf der Bühne (kein Seitenwechsel): Kacheln als Übersicht, Inhalte klappen auf der Seite auf. Menü links, Bühne in der Mitte. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function mxagk_daten() {
	static $d = null;
	if ( null === $d ) { $d = include dirname( __DIR__ ) . '/data/alma-grundkurs.php'; if ( ! is_array( $d ) ) { $d = array(); }
		$t = include dirname( __DIR__ ) . '/data/alma-grundkurs-theorie.php'; // ausführliche Theorie (Stilvorlage)
		if ( is_array( $t ) ) { foreach ( $t as $k => $v ) { if ( isset( $d[ $k ] ) ) { $d[ $k ] = array_merge( $d[ $k ], $v ); } } }
		$pdf = include dirname( __DIR__ ) . '/data/alma-grundkurs-pdf.php'; // Einstiegskapitel, Teil III und Vertiefungen 1:1 aus dem Master-PDF
		if ( is_array( $pdf ) ) {
			foreach ( (array) ( $pdf['seiten'] ?? array() ) as $k => $v ) { $d[ $k ] = $v; }
			foreach ( (array) ( $pdf['vert'] ?? array() ) as $k => $v ) { if ( isset( $d[ $k ] ) ) { $d[ $k ]['vert'] = $v; } }
			foreach ( (array) ( $pdf['kim'] ?? array() ) as $k => $v ) { if ( isset( $d[ $k ] ) ) { $d[ $k ]['kim'] = $v; } }
		} }
	return $d;
}

// Ordnung der Seiten (Schlüssel => Teil-Überschrift im Menü)
function mxagk_teil1() { return array( 'm1', 'm2', 'm3', 'm4', 'm5', 'm6', 'm7', 'm8' ); }
// Einstieg: die fünf Einstiegskapitel vor den acht Modulen (Kapitel 1–5, aus dem Master-PDF)
function mxagk_einstieg() { return array( 'e1', 'e2', 'e3', 'e4', 'e5' ); }
// Teil III in der Reihenfolge des Master-PDF: Einstieg in die Aspekte (Kapitel 6–8), Ego, sieben Lektionen, Alma-Lektionen, Vertiefungen
function mxagk_teil3() { return array( 't3intro', 'e6', 'e7', 'e8', 'ego', 'lek', 'alma5', 'wer', 'haupt12', 'gedanken', 'bewusst', 'bq', 'wid', 'trauma' ); }
// Anhang: Vorlagen (bestehende Seite) und Begriffsverzeichnis
function mxagk_anhang() { return array( 'anhang', 'glossar', 'uebungen' ); }
// Seiten, die als geführte Geführt mit Alma laufen
function mxagk_player() { return array_merge( mxagk_einstieg(), mxagk_teil1(), mxagk_teil3() ); }
function mxagk_reihenfolge() { return array_merge( array( 'einfuehrung' ), mxagk_einstieg(), mxagk_teil1(), mxagk_teil3(), mxagk_anhang() ); }
// Die 10 Alltags-Werkzeuge gehören zu den Modulen von Teil I (Nummer = Platz in data/alma-grundkurs.php, werkzeuge/tools)
function mxagk_werkzeug_zuordnung() { return array( 'm1' => array( 0, 8 ), 'm2' => array( 1 ), 'm3' => array( 2, 9 ), 'm4' => array( 3 ), 'm5' => array( 4 ), 'm6' => array( 5 ), 'm7' => array( 6 ), 'm8' => array( 7 ) ); }

function mxagk_url( $k = '' ) {
	$q = array( 'v' => 'grundkurs' ); if ( '' !== $k ) { $q['gk'] = $k; }
	return function_exists( 'mxtf_url' ) ? mxtf_url( $q ) : add_query_arg( $q );
}
function mxagk_p( $k = '' ) { return 'v=grundkurs' . ( '' !== $k ? '&gk=' . $k : '' ); }

// Übungsübersicht: alle Übungen nach Modul, zum Aufklappen und immer wieder Üben
function mxagk_uebungen_html() {
	$d = mxagk_daten(); $h = mxagk_kopf( 'Übungsübersicht', 'Alle Übungen auf einen Blick', 'Zum Wiederholen, so oft du willst: Teil wählen, dann die Übung antippen.' ); $pn = array( '', '', '' );
	foreach ( mxagk_reihenfolge() as $k ) {
		if ( in_array( $k, array( 'anhang', 'glossar', 'uebungen', 't3intro', 'einfuehrung' ), true ) ) { continue; }
		if ( ! current_user_can( 'manage_options' ) && ! mxagk_fertig( $k ) ) { continue; }
		$li = array(); $kopf = ''; $n = 0;
		foreach ( (array) ( $d[ $k ]['ex'] ?? array() ) as $e ) { $li[] = array( $e[0], $e[1] ); }
		foreach ( (array) ( $d[ $k ]['bl'] ?? array() ) as $bl ) {
			if ( 'h' === $bl[0] ) { $kopf = (string) $bl[1]; continue; }
			if ( 'ex' !== $bl[0] ) { continue; }
			$t = trim( (string) $bl[1] ); $n++; if ( 0 === strpos( $t, 'Schritt 1 – Ankommen' ) ) { continue; }
			if ( preg_match( '/^(Übung|Schritte|Jetzt üben)$/u', $t ) ) { $t = ( 0 === strpos( $kopf, 'Lektion' ) ) ? $kopf : 'Übung ' . $n; }
			$li[] = array( $t, (array) $bl[2] );
		}
		if ( ! $li ) { continue; }
		$g = in_array( $k, mxagk_einstieg(), true ) ? 0 : ( in_array( $k, mxagk_teil1(), true ) ? 1 : 2 );
		$pn[ $g ] .= '<h4 class="agk-ueb">' . $d[ $k ]['icon'] . ' ' . esc_html( mxagk_kapname( $k ) ) . '</h4>';
		foreach ( $li as $ei => $e ) { $pn[ $g ] .= mxagk_uebung( $e[0], $e[1], false, $k ); }
	}
	if ( '' === implode( '', $pn ) ) { return $h . '<div class="agk-box"><p>Hier erscheinen die Übungen jeder Lektion, sobald du sie abgeschlossen hast.</p></div>'; }
	return $h . mxagk_teil_kacheln( 'agk-t3u', $pn );
}
// Anzeigename eines Kapitels/einer Lektion mit Nummer (Menü und Übersicht)
function mxagk_kapname( $k ) {
	$d = mxagk_daten(); $n = $d[ $k ]['kurz'] ?? $d[ $k ]['titel']; $e = array_search( $k, mxagk_einstieg(), true ); $m = array_search( $k, mxagk_teil1(), true );
	if ( false !== $e ) { return 'Kapitel ' . ( $e + 1 ) . ' · ' . $n; } if ( false !== $m ) { return 'Modul ' . ( $m + 1 ) . ' · ' . $n; }
	if ( in_array( $k, array( 'e6', 'e7', 'e8' ), true ) ) { return 'Kapitel ' . substr( $k, 1 ) . ' · ' . $n; }
	if ( in_array( $k, array( 'wer', 'haupt12', 'gedanken', 'bewusst', 'bq', 'wid', 'trauma' ), true ) ) { return 'Vertiefung · ' . $n; }
	return $n;
}
// Übersicht: drei Kacheln Teil 1, 2, 3; ein Tipp öffnet darunter die Kacheln der Kapitel bzw. Lektionen
function mxagk_teil_kacheln( $id = 'agk-t3', $panels = null ) {
	$d = mxagk_daten(); $t = array( array( '🌱', 'Teil 1', 'Einstieg', mxagk_einstieg() ), array( '🧱', 'Teil 2', 'Grundkurs', mxagk_teil1() ), array( '🎭', 'Teil 3', 'Aspekte & Beobachter', mxagk_teil3() ) );
	$h = '<div class="agk-t3" id="' . $id . '">'; foreach ( $t as $i => $x ) { $sd = mxagk_stand( $x[3] ); $h .= '<button type="button"' . ( $sd[1] && $sd[0] >= $sd[1] ? ' class="agk-gd"' : '' ) . ' data-g="' . $i . '"><i>' . $x[0] . '</i><b>' . esc_html( $x[1] ) . '</b><small>' . esc_html( $x[2] ) . '</small><small>' . $sd[0] . ' von ' . $sd[1] . '</small></button>'; } $h .= '</div>';
	foreach ( $t as $i => $x ) {
		if ( null !== $panels ) { $h .= '<div class="agk-t3p" data-g="' . $i . '">' . ( $panels[ $i ] ?? '' ) . '</div>'; continue; }
		$h .= '<div class="agk-t3p" data-g="' . $i . '"><div class="agk-kacheln">'; foreach ( $x[3] as $k ) { $h .= mxagk_kachel( $k, $d[ $k ]['icon'], mxagk_kapname( $k ), $d[ $k ]['unter'] ?? '' ); } $h .= '</div></div>';
	}
	return $h . '<script>(function(){var R=document.getElementById("' . $id . '");if(!R||R._d)return;R._d=1;R.querySelectorAll("button").forEach(function(b){b.addEventListener("click",function(){var g=b.getAttribute("data-g"),was=b.classList.contains("on");R.querySelectorAll("button").forEach(function(x){x.classList.remove("on")});document.querySelectorAll(".agk-t3p").forEach(function(p){p.classList.remove("on")});if(!was){b.classList.add("on");var p=document.querySelector(".agk-t3p[data-g=\""+g+"\"]");if(p)p.classList.add("on")}})})})();</script>';
}
// Menü links (Gruppe "gk")
// Freischaltung: Lektionen öffnen der Reihe nach (Menü-Reihenfolge); Administratoren sehen alles
function mxagk_fertig( $k ) { return mxagk_vt_gesehen( $k ) || ! empty( mxagk_vt_stand( $k )['done'] ); }
function mxagk_vorher( $k ) {
	$r = mxagk_player(); $i = array_search( $k, $r, true ); if ( false === $i ) { return ''; }
	while ( $i > 0 ) { $i--; if ( mxagk_vt_lesen( $r[ $i ] )['teile'] ) { return $r[ $i ]; } }
	return '';
}
function mxagk_frei( $k ) {
	if ( current_user_can( 'manage_options' ) || ! in_array( $k, mxagk_player(), true ) ) { return true; }
	if ( mxagk_fertig( $k ) ) { return true; }
	$v = mxagk_vorher( $k ); return '' === $v || mxagk_fertig( $v );
}
function mxagk_stand( $keys ) { $n = 0; $f = 0; foreach ( $keys as $k ) { if ( mxagk_vt_lesen( $k )['teile'] ) { $n++; if ( mxagk_fertig( $k ) ) { $f++; } } } return array( $f, $n ); }
// Grundkurs abgeschlossen = alle Lektionen mit Lehrteil sind durch. (Administratoren sehen immer alles.)
function mxagk_abgeschlossen() { $x = mxagk_stand( mxagk_player() ); return $x[1] > 0 && $x[0] >= $x[1]; }
// Meine Themen: vorerst nur für Administratoren offen. Später öffnen: Option mxagk_themen_offen auf 1 setzen.
// Seit 1.974.0 reichen dann Teil 1 und Teil 2 des Grundkurses (13 Lektionen), Teil 3 ist keine Bedingung mehr.
function mxagk_themen_stand() { return mxagk_stand( array_merge( mxagk_einstieg(), mxagk_teil1() ) ); }
function mxagk_themen_gesperrt( $ok = null ) { if ( current_user_can( 'manage_options' ) ) { return false; } if ( ! get_option( 'mxagk_themen_offen' ) ) { return true; } if ( ! ( null === $ok ? mxagk_ok() : $ok ) ) { return false; } $x = mxagk_themen_stand(); return $x[1] < 1 || $x[0] < $x[1]; }
function mxagk_menu_html() {
	$d = mxagk_daten();
	$a = function ( $ic, $t, $k, $s = '', $cl = '' ) { if ( ! mxagk_frei( $k ) ) { return '<a class="mxb-i mxb-lock' . $cl . '" aria-disabled="true"><i>🔒</i><span>' . esc_html( $t ) . '</span></a>'; } if ( in_array( $k, mxagk_player(), true ) && mxagk_fertig( $k ) ) { $cl .= ' mxb-ok'; $ic = '✓'; } return '<a class="mxb-i' . $cl . '" data-p="' . esc_attr( mxagk_p( $k ) ) . '" href="' . esc_url( mxagk_url( $k ) ) . '"><i>' . $ic . '</i><span>' . esc_html( $t ) . ( '' !== $s ? '<small>' . esc_html( $s ) . '</small>' : '' ) . '</span></a>'; };
	$h = $a( '📚', 'Übersicht & Einführung', 'einfuehrung', '', ' mxb-rt' ) . $a( '📎', 'Anhang', 'anhang', 'Vorlagen zum Ausfüllen', ' mxb-rt' ) . $a( '📖', 'Begriffsverzeichnis', 'glossar', '', ' mxb-rt' ) . $a( '🧘', 'Übungsübersicht', 'uebungen', 'Alle Übungen zum Wiederholen', ' mxb-rt' );
	$p1 = ''; foreach ( mxagk_einstieg() as $k ) { $p1 .= $a( $d[ $k ]['icon'], mxagk_kapname( $k ), $k, '', ' mxb-s' ); }
	$p2 = ''; foreach ( mxagk_teil1() as $k ) { $p2 .= $a( $d[ $k ]['icon'], mxagk_kapname( $k ), $k, '', ' mxb-s' ); }
	$p3 = ''; foreach ( mxagk_teil3() as $k ) { $p3 .= $a( $d[ $k ]['icon'], mxagk_kapname( $k ), $k, '', ' mxb-s' ); }
	$t = array( array( '🌱', 'Teil 1', 'Einstieg', $p1, mxagk_stand( mxagk_einstieg() ) ), array( '🧱', 'Teil 2', 'Grundkurs', $p2, mxagk_stand( mxagk_teil1() ) ), array( '🎭', 'Teil 3', 'Aspekte', $p3, mxagk_stand( mxagk_teil3() ) ) );
	$h .= '<div class="mxb-gk4">'; foreach ( $t as $i => $x ) { $h .= '<button type="button" class="mxb-gkt on' . ( $x[4][1] && $x[4][0] >= $x[4][1] ? ' mxb-gkd' : '' ) . '" data-gp="' . ( $i + 1 ) . '"><i>' . $x[0] . '</i><b>' . esc_html( $x[1] ) . '</b><small>' . esc_html( $x[2] ) . '</small><small class="mxb-pg">' . $x[4][0] . ' von ' . $x[4][1] . '</small></button>'; } $h .= '</div>';
	$h = str_replace( 'class="mxb-gkt on" data-gp="2"', 'class="mxb-gkt" data-gp="2"', str_replace( 'class="mxb-gkt on" data-gp="3"', 'class="mxb-gkt" data-gp="3"', $h ) );
	$h .= '<div class="mxb-gkw">'; foreach ( $t as $i => $x ) { $h .= '<div class="mxb-gkp' . ( 0 === $i ? ' on' : '' ) . '" data-gp="' . ( $i + 1 ) . '">' . $x[3] . '</div>'; } $h .= '</div>';
	return $h;
}

function mxagk_css() {
	return '<style>'
		. '.mxagk{color:#2b2210;font-size:1rem;line-height:1.6}'
		. '.mxagk *{box-sizing:border-box}'
		. '.mxagk .agk-kopf{padding:16px 18px;border-radius:16px;background:linear-gradient(135deg,#1d1450,#0b0818 70%);border:1.5px solid #d9b95f;margin:0 0 14px;color:#fff}'
		. '.mxagk .agk-kopf small{display:block;font-size:11px;letter-spacing:.12em;text-transform:uppercase;color:#d9b95f}'
		. '.mxagk .agk-kopf h3{margin:2px 0 4px;font-size:1.35rem;line-height:1.2;color:#fff}'
		. '.mxagk .agk-kopf p{margin:0;color:#e9dfc2;font-size:.95rem}'
		. '.mxagk .agk-kacheln{display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:12px;margin:0 0 14px}'
		. '.mxagk a.agk-k{display:block;padding:14px 16px;border-radius:16px;background:#f6efdc;border:1px solid #d9b95f;color:#2b2210!important;text-decoration:none!important;box-shadow:0 1px 8px rgba(0,0,0,.18)}'
		. '.mxagk a.agk-k:hover{background:#fbf5e4;box-shadow:0 0 12px rgba(217,185,95,.45)}'
		. '.mxagk a.agk-k b{display:block;font-size:1.05rem;line-height:1.25;margin:4px 0 2px}'
		. '.mxagk a.agk-k i{font-style:normal;font-size:1.6rem}'
		. '.mxagk a.agk-k span{display:block;font-size:.88rem;color:#5b4a22}'
		. '.mxagk a.agk-fin{border-color:#4fae7b}.mxagk .agk-hk{float:right;font-style:normal;font-weight:900;color:#14663a;background:#c9f0d9;border-radius:50%;width:22px;height:22px;line-height:22px;text-align:center;font-size:.8rem}.mxagk .agk-t3 button.agk-gd{border-color:#6fe3a0}.mxagk .agk-t3 button.agk-gd b{color:#6fe3a0;-webkit-text-fill-color:#6fe3a0}'
		. '.mxagk .agk-lock{opacity:.55;cursor:default}.mxagk span.agk-k{display:block;padding:14px 16px;border-radius:16px;background:#f6efdc;border:1px solid #d9b95f;color:#2b2210}.mxagk span.agk-k b{display:block}.mxagk span.agk-k i{font-style:normal;font-size:1.6rem}'
		. '.mxagk .agk-t3{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px;margin:16px 0 12px}.mxagk .agk-t3 button{display:flex;flex-direction:column;align-items:center;gap:2px;padding:12px 6px;border-radius:14px;border:1.5px solid #d9b95f;background:linear-gradient(135deg,#1d1450,#0b0818 80%);color:#fff;-webkit-text-fill-color:#fff;font:inherit;cursor:pointer}.mxagk .agk-t3 button i{font-style:normal;font-size:1.5rem}.mxagk .agk-t3 button b{font-size:1rem}.mxagk .agk-t3 button small{font-size:.78rem;color:#e9dfc2;-webkit-text-fill-color:#e9dfc2}.mxagk .agk-t3 button.on{background:linear-gradient(135deg,#e9cf86,#b88a2e);color:#241800;-webkit-text-fill-color:#241800}.mxagk .agk-t3 button.on small{color:#4b3a10;-webkit-text-fill-color:#4b3a10}.mxagk .agk-t3p{display:none}.mxagk .agk-t3p.on{display:block}'
		. '.mxagk .agk-box{padding:16px 18px;border-radius:16px;background:#f6efdc;border:1px solid #d9b95f;margin:0 0 12px}'
		. '.mxagk .agk-box,.mxagk .agk-box p,.mxagk .agk-box li,.mxagk details.agk-d p,.mxagk details.agk-d li{color:#2b2210!important;background-color:transparent}.mxagk .agk-box{background:#f6efdc!important}'
		. '.mxagk .agk-box h4{margin:0 0 6px;font-size:1.08rem;color:#3a2b08}'
		. '.mxagk .agk-box p{margin:0 0 8px}.mxagk .agk-box ul,.mxagk .agk-box ol{margin:0 0 6px;padding-left:1.3em}.mxagk .agk-box li{margin:0 0 4px}'
		. '.mxagk details.agk-d{margin:0 0 10px;border-radius:14px;background:#f6efdc;border:1px solid #d9b95f;overflow:hidden}'
		. '.mxagk details.agk-d>summary{cursor:pointer;padding:12px 16px;font-weight:700;color:#3a2b08;list-style:none}'
		. '.mxagk details.agk-d>summary::-webkit-details-marker{display:none}'
		. '.mxagk details.agk-d>summary:before{content:"▸";display:inline-block;margin-right:8px;color:#a8821f}'
		. '.mxagk details.agk-d[open]>summary:before{content:"▾"}'
		. '.mxagk details.agk-d>div{padding:0 16px 12px}'
		. '.mxagk .agk-pr{margin:0 0 8px;padding:10px 12px;border-radius:10px;background:#fffaf0;border-left:3px solid #d9b95f}'
		. '.mxagk .agk-q{padding:14px 16px;border-radius:14px;background:#241a5a;color:#f6e2a0;font-weight:700;margin:0 0 12px}'
		. '.mxagk .agk-tab{overflow-x:auto;margin:0 0 12px;border-radius:12px;border:1px solid #d9b95f;background:#fffaf0}'
		. '.mxagk .agk-tab table{border-collapse:collapse;width:100%;min-width:560px;font-size:.92rem}'
		. '.mxagk .agk-tab th{background:#e9d9a4!important;color:#2b2210!important;-webkit-text-fill-color:#2b2210!important;text-align:left;padding:8px 10px;border:0}'
		. '.mxagk .agk-tab td{background:#fffaf0!important;color:#2b2210!important;-webkit-text-fill-color:#2b2210!important;padding:8px 10px;border:0;border-top:1px solid #e6d8a8;vertical-align:top}'
		. '.mxagk .agk-tab tr{background:#fffaf0!important}'
		. '.mxagk h4.agk-ueb{margin:16px 0 8px;font-size:.8rem;letter-spacing:.12em;text-transform:uppercase;color:#d9b95f}'
		. '.mxagk .agk-nav{display:flex;gap:10px;flex-wrap:wrap;margin:14px 0 0}'
		. '.mxagk .agk-nav a{flex:1;min-width:140px;padding:10px 14px;border-radius:999px;border:1px solid #d9b95f;background:#241a5a;color:#fff!important;text-decoration:none!important;text-align:center;font-weight:700;font-size:.92rem}'
		. '.mxagk .agk-nav a.nx{background:linear-gradient(135deg,#f6e2a0,#d9b95f);color:#241800!important}'
		. '</style>';
}

function mxagk_kopf( $kl, $titel, $unter = '' ) {
	return '<div class="agk-kopf"><small>' . esc_html( $kl ) . '</small><h3>' . esc_html( $titel ) . '</h3>' . ( '' !== $unter ? '<p>' . esc_html( $unter ) . '</p>' : '' ) . '</div>';
}
function mxagk_kachel( $k, $ic, $t, $s ) {
	if ( ! mxagk_frei( $k ) ) { return '<span class="agk-k agk-lock"><i>🔒</i><b>' . esc_html( $t ) . '</b><span>Öffnet nach der vorherigen Lektion</span></span>'; }
	$fin = in_array( $k, mxagk_player(), true ) && mxagk_fertig( $k );
	return '<a class="agk-k' . ( $fin ? ' agk-fin' : '' ) . '" data-p="' . esc_attr( mxagk_p( $k ) ) . '" href="' . esc_url( mxagk_url( $k ) ) . '">' . ( $fin ? '<em class="agk-hk">✓</em>' : '' ) . '<i>' . $ic . '</i><b>' . esc_html( $t ) . '</b><span>' . esc_html( $s ) . '</span></a>';
}
// ---------------------------------------------------------------------------
// Eintragen in jeder Übung: aus den Schritten werden die Felder abgeleitet (benennen, beschreiben, aufschreiben, bewerten, wählen ...).
// Jeder Eintrag bekommt ein Datum, so lässt sich die Übung wiederholen und der Verlauf ansehen. Lebenslinie (Kap. 4) und Prüfstein (Kap. 5) haben eigene Formulare in ihrer Übung.
// ---------------------------------------------------------------------------
function mxagk_ue_felder( $schritte ) {
	$f = array();
	foreach ( array_values( (array) $schritte ) as $i => $t ) {
		$t = trim( (string) $t );
		if ( preg_match( '/^(Der|Die|Das|Alte)\s/u', $t ) && ! preg_match( '/\?\s*$/u', $t ) ) { continue; }
		$aus = preg_match( '/(schreib|notier|benenn|beschreib|\btrag(e)?\b|eintrag|formulier|gib dir|bewerte|\bzahl\b|0 bis 10|1 bis 10|0–10|1–10|wähl|such dir|setze eine|setz dir|erzähl|\bnenn\b|sammle|liste\b|halte .{0,30}fest|bestimm|entscheid|zeichne|ordne|wie stark|etikettiere|aufschreiben|wählen|benennen)/iu', $t );
		$frage = (bool) preg_match( '/\?\s*$/u', $t ) && ! preg_match( '/^(frag|frage)\b/iu', $t ) && 0 !== strpos( $t, 'Beobachterfrage' );
		if ( preg_match( '/(ohne zu bewerten|nicht bewerten|bewerte auch sie nicht|nichts bewerten)/iu', $t ) && ! preg_match( '/(schreib|notier|benenn|beschreib|zahl)/iu', $t ) ) { $aus = 0; }
		if ( ! $aus && ! $frage ) { continue; }
		$f[] = array( 'i' => $i + 1, 'l' => $t, 'n' => (bool) preg_match( '/((0|1)\s*(bis|–|-)\s*10)/u', $t ) );
	}
	return $f;
}
function mxagk_ue_id( $k, $schritte ) { $s = array_values( (array) $schritte ); return sanitize_key( $k ) . '_' . substr( md5( (string) ( $s[0] ?? '' ) ), 0, 8 ); }
function mxagk_ue_alle() { $x = get_user_meta( get_current_user_id(), 'mxagk_ue', true ); return is_array( $x ) ? $x : array(); }
function mxagk_ue_datum( $d ) { return preg_match( '/^(\d{4})-(\d\d)-(\d\d)$/', (string) $d, $m ) ? $m[3] . '.' . $m[2] . '.' . $m[1] : (string) $d; }
function mxagk_ue_liste( $id ) {
	$e = (array) ( mxagk_ue_alle()[ $id ] ?? array() ); if ( ! $e ) { return '<p class="agk-ue-leer">Noch kein Eintrag. Sobald du speicherst, steht er hier mit Datum.</p>'; }
	usort( $e, function ( $a, $b ) { return strcmp( (string) ( $b['d'] ?? '' ), (string) ( $a['d'] ?? '' ) ) ?: ( (int) ( $b['id'] ?? 0 ) <=> (int) ( $a['id'] ?? 0 ) ); } );
	$h = '';
	$zk = array(); foreach ( $e as $x ) { foreach ( (array) ( $x['f'] ?? array() ) as $f ) { if ( '' !== (string) ( $f['n'] ?? '' ) ) { $zk[ (int) ( $f['i'] ?? 0 ) ] = true; } } }
	if ( $zk && count( $e ) >= 2 ) {
		ksort( $zk ); $h .= '<div class="agk-ue-v"><b>Verlauf deiner Zahlen</b><table><thead><tr><th>Datum</th>'; foreach ( array_keys( $zk ) as $i ) { $h .= '<th>Schritt ' . (int) $i . '</th>'; } $h .= '</tr></thead><tbody>';
		foreach ( array_reverse( $e ) as $x ) { $m = array(); foreach ( (array) ( $x['f'] ?? array() ) as $f ) { $m[ (int) ( $f['i'] ?? 0 ) ] = (string) ( $f['n'] ?? '' ); } $h .= '<tr><td>' . esc_html( mxagk_ue_datum( (string) ( $x['d'] ?? '' ) ) ) . '</td>'; foreach ( array_keys( $zk ) as $i ) { $h .= '<td>' . esc_html( '' !== ( $m[ $i ] ?? '' ) ? $m[ $i ] : '–' ) . '</td>'; } $h .= '</tr>'; }
		$h .= '</tbody></table>';
		$er = array_reverse( $e ); $ers = (array) $er[0]['f']; $let = (array) $e[0]['f']; $dt = array();
		foreach ( array_keys( $zk ) as $i ) { $a = null; $b = null; foreach ( $ers as $f ) { if ( (int) $f['i'] === $i && '' !== (string) ( $f['n'] ?? '' ) ) { $a = (int) $f['n']; } } foreach ( $let as $f ) { if ( (int) $f['i'] === $i && '' !== (string) ( $f['n'] ?? '' ) ) { $b = (int) $f['n']; } } if ( null !== $a && null !== $b ) { $dt[] = 'Schritt ' . $i . ': ' . ( $b - $a > 0 ? '+' : '' ) . ( $b - $a ); } }
		if ( $dt ) { $h .= '<p class="agk-ue-dt">Veränderung seit dem ersten Eintrag: ' . esc_html( implode( ' · ', $dt ) ) . '</p>'; }
		$h .= '</div>';
	}
	foreach ( $e as $x ) {
		$pre = ''; $in = '';
		foreach ( (array) ( $x['f'] ?? array() ) as $f ) { $t = (string) ( $f['t'] ?? '' ); $n = (string) ( $f['n'] ?? '' ); if ( '' === $t && '' === $n ) { continue; } if ( '' === $pre ) { $pre = '' !== $t ? $t : 'Zahl ' . $n; } $in .= '<p><small>' . esc_html( (string) ( $f['l'] ?? '' ) ) . '</small><br>' . ( '' !== $n ? '<b>' . esc_html( $n ) . ' von 10</b> ' : '' ) . esc_html( $t ) . '</p>'; }
		$h .= '<details class="agk-ue-e"><summary><b>' . esc_html( mxagk_ue_datum( (string) ( $x['d'] ?? '' ) ) ) . '</b> · ' . esc_html( mb_strimwidth( $pre, 0, 60, '…' ) ) . '</summary><div>' . $in . '<button type="button" class="agk-ue-del" data-id="' . (int) ( $x['id'] ?? 0 ) . '">Eintrag entfernen</button></div></details>';
	}
	return $h;
}
function mxagk_ue_skript() {
	return '<script>(function(){if(window.mxagkUe)return;window.mxagkUe=1;function loc(){var d=new Date(),m=d.getMonth()+1,t=d.getDate();return d.getFullYear()+"-"+(m<10?"0":"")+m+"-"+(t<10?"0":"")+t}'
			. 'function call(R,d,cb){var S=R.querySelector(".agk-ue-st"),f=new FormData();f.append("action","mxagk_ue");f.append("_ajax_nonce",R.getAttribute("data-n"));f.append("id",R.getAttribute("data-id"));for(var k in d){f.append(k,d[k])}S.textContent="Speichert …";fetch(R.getAttribute("data-u"),{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){if(j&&j.success){S.textContent="Gespeichert ✓";R.querySelector(".agk-ue-l").innerHTML=j.data.html;if(cb)cb()}else{S.textContent=(j&&j.data)||"Nicht gespeichert."}}).catch(function(){S.textContent="Nicht gespeichert, bitte noch einmal."})}'
			. 'document.addEventListener("click",function(e){var b=e.target.closest?e.target.closest(".agk-ue-save,.agk-ue-del"):null;if(!b)return;var R=b.closest(".agk-ue");if(!R)return;if(b.classList.contains("agk-ue-del")){if(!confirm("Diesen Eintrag entfernen?"))return;call(R,{op:"del",eid:b.getAttribute("data-id")});return}'
			. 'var fl=[],any=false;R.querySelectorAll(".agk-ue-f").forEach(function(x){var t=x.querySelector("textarea"),n=x.querySelector(".agk-ue-n"),tv=t?t.value.trim():"",nv=n?n.value.trim():"";if(tv||nv)any=true;fl.push({i:x.getAttribute("data-i"),l:x.getAttribute("data-l"),t:tv,n:nv})});var S=R.querySelector(".agk-ue-st");if(!any){S.textContent="Trag zuerst etwas ein.";return}'
			. 'var dd=R.querySelector(".agk-ue-d");call(R,{op:"add",d:(dd&&dd.value)?dd.value:loc(),f:JSON.stringify(fl)},function(){R.querySelectorAll("textarea,.agk-ue-n").forEach(function(x){x.value=""})})})})();</script>';
}
function mxagk_ue_form( $k, $schritte ) {
	$f = mxagk_ue_felder( $schritte ); if ( ! $f ) { return ''; }
	static $js = false; $id = mxagk_ue_id( $k, $schritte );
	$o = '';
	if ( ! $js ) {
		$js = true;
		$o .= '<style>.mxagk .agk-ue{padding:12px 14px;background:#f6efdc;border-top:1px solid #e3cf95}.mxagk .agk-ue,.mxagk .agk-ue p,.mxagk .agk-ue label,.mxagk .agk-ue b,.mxagk .agk-ue small,.mxagk .agk-ue textarea,.mxagk .agk-ue input,.mxagk .agk-ue td,.mxagk .agk-ue th,.mxagk .agk-ue summary{color:#2b2210!important;-webkit-text-fill-color:#2b2210!important}.mxagk .agk-ue .agk-ue-f{border:1px solid #e3cf95;border-radius:12px;background:#fffdf6;padding:8px 10px;margin:0 0 8px}.mxagk .agk-ue .agk-ue-f label{display:block;font-size:.82rem;font-weight:700;line-height:1.35}.mxagk .agk-ue textarea,.mxagk .agk-ue input{width:100%;box-sizing:border-box;padding:8px;border:1px solid #d9b95f;border-radius:10px;background:#fffaf0;font:inherit;margin-top:4px}.mxagk .agk-ue .agk-ue-n{width:110px}.mxagk .agk-ue .agk-ue-d{width:170px}.mxagk .agk-ue button{padding:8px 14px;border-radius:12px;border:1px solid #d9b95f;background:#fffaf0;font:inherit;font-weight:700;cursor:pointer;color:#2b2210!important;-webkit-text-fill-color:#2b2210!important}.mxagk .agk-ue button.agk-ue-save{background:linear-gradient(135deg,#f6e2a0,#d9b95f)}.mxagk .agk-ue .agk-ue-del{font-weight:400;font-size:.8rem;margin-top:6px}.mxagk .agk-ue-e{border:1px solid #e3cf95;border-radius:12px;background:#fffdf6;margin:6px 0;padding:6px 10px}.mxagk .agk-ue-e summary{cursor:pointer;font-size:.86rem}.mxagk .agk-ue-v table{border-collapse:collapse;margin:6px 0;font-size:.84rem}.mxagk .agk-ue-v th,.mxagk .agk-ue-v td{border:1px solid #e3cf95;padding:4px 10px;background:#fffdf6!important;text-align:center}.mxagk .agk-ue-st{font-size:.8rem;min-height:1.2em;margin:6px 0 0}.mxagk .agk-ue-h{margin:12px 0 4px;font-weight:800}.mxagk .agk-ue-leer{font-size:.84rem}</style>';
		$o .= mxagk_ue_skript();
	}
	$o .= '<details class="agk-fm agk-ue-box"><summary>📝 Übung als Formular zum Eintragen<small>Mit Datum, zum Wiederholen und Vergleichen</small></summary><div class="agk-ue" data-id="' . esc_attr( $id ) . '" data-u="' . esc_url( admin_url( 'admin-ajax.php' ) ) . '" data-n="' . esc_attr( wp_create_nonce( 'mxagk' ) ) . '">'
		. '<p style="margin:0 0 8px;font-size:.84rem">Trag ein, was du bei dieser Übung bemerkst. Jeder Eintrag bekommt ein Datum. Wenn du die Übung später wiederholst, trägst du neu ein und siehst, was sich verändert hat.</p>'
		. '<div class="agk-ue-f"><label>Datum<input type="date" class="agk-ue-d" value="' . esc_attr( gmdate( 'Y-m-d' ) ) . '"></label></div>';
	foreach ( $f as $x ) {
		$o .= '<div class="agk-ue-f" data-i="' . (int) $x['i'] . '" data-l="' . esc_attr( mb_substr( $x['l'], 0, 160 ) ) . '"><label>' . (int) $x['i'] . '. ' . esc_html( $x['l'] ) . '<textarea rows="2" maxlength="1000"></textarea></label>' . ( $x['n'] ? '<label>Zahl von 0 bis 10<input type="number" class="agk-ue-n" inputmode="numeric" min="0" max="10"></label>' : '' ) . '</div>';
	}
	return $o . '<p><button type="button" class="agk-ue-save">Eintrag speichern</button></p><div class="agk-ue-st" aria-live="polite"></div><p class="agk-ue-h">Meine Einträge</p><div class="agk-ue-l">' . mxagk_ue_liste( $id ) . '</div></div></details>';
}
add_action( 'wp_ajax_mxagk_ue', function () {
	check_ajax_referer( 'mxagk' ); if ( ! mxagk_ok() ) { wp_send_json_error( 'Kein Zugriff.' ); }
	$id = sanitize_key( $_POST['id'] ?? '' ); $op = sanitize_key( $_POST['op'] ?? '' ); if ( ! preg_match( '/^[a-z0-9]{1,20}_[a-f0-9]{8}$/', $id ) ) { wp_send_json_error( 'Ungültig.' ); }
	$a = mxagk_ue_alle(); $e = array_values( (array) ( $a[ $id ] ?? array() ) );
	if ( 'add' === $op ) {
		if ( count( $e ) >= 200 ) { wp_send_json_error( 'Das sind genug Einträge.' ); }
		$d = (string) ( $_POST['d'] ?? '' ); $ts = strtotime( $d . ' 12:00:00 UTC' ); if ( ! preg_match( '/^\d{4}-\d\d-\d\d$/', $d ) || ! $ts || abs( $ts - time() ) > 3 * DAY_IN_SECONDS ) { $d = gmdate( 'Y-m-d' ); }
		$raw = json_decode( (string) wp_unslash( $_POST['f'] ?? '[]' ), true ); $f = array();
		foreach ( array_slice( is_array( $raw ) ? $raw : array(), 0, 30 ) as $x ) {
			if ( ! is_array( $x ) ) { continue; }
			$t = mb_substr( sanitize_textarea_field( (string) ( $x['t'] ?? '' ) ), 0, 1000 ); $n = trim( (string) ( $x['n'] ?? '' ) ); $n = '' === $n ? '' : (string) max( 0, min( 10, (int) $n ) );
			if ( '' === $t && '' === $n ) { continue; }
			$f[] = array( 'i' => max( 1, min( 99, (int) ( $x['i'] ?? 1 ) ) ), 'l' => mb_substr( sanitize_text_field( (string) ( $x['l'] ?? '' ) ), 0, 160 ), 't' => $t, 'n' => $n );
		}
		if ( ! $f ) { wp_send_json_error( 'Trag zuerst etwas ein.' ); }
		$nid = $e ? max( array_map( function ( $x ) { return (int) ( $x['id'] ?? 0 ); }, $e ) ) + 1 : 1; $e[] = array( 'id' => $nid, 'd' => $d, 'f' => $f );
	} elseif ( 'del' === $op ) {
		$del = (int) ( $_POST['eid'] ?? 0 ); $e = array_values( array_filter( $e, function ( $x ) use ( $del ) { return (int) ( $x['id'] ?? 0 ) !== $del; } ) );
	} else { wp_send_json_error( 'Unbekannte Aktion.' ); }
	$a[ $id ] = $e; update_user_meta( get_current_user_id(), 'mxagk_ue', $a ); wp_send_json_success( array( 'html' => mxagk_ue_liste( $id ) ) );
} );
// Formular einer Übung: Kapitel 4 = Lebenslinie, Kapitel 5 = Prüfstein, sonst das allgemeine Eintragsformular
function mxagk_uebung_form( $k, $schritte ) {
	if ( 'e4' === $k ) { return mxagk_ll_html(); }
	if ( 'e5' === $k ) { return mxagk_ps_html(); }
	return $k ? mxagk_ue_form( $k, $schritte ) : '';
}
function mxagk_uebung( $titel, $schritte, $offen = false, $k = '' ) {
	$h = '<details class="agk-d"' . ( $offen ? ' open' : '' ) . '><summary>' . esc_html( $titel ) . '</summary><div><ol>';
	foreach ( (array) $schritte as $s ) { $h .= '<li>' . esc_html( $s ) . '</li>'; }
	return $h . '</ol>' . mxagk_uebung_form( $k, $schritte ) . '</div></details>';
}
function mxagk_prompts( $titel, $liste ) {
	$h = '<details class="agk-d"><summary>' . esc_html( $titel ) . '</summary><div>';
	foreach ( (array) $liste as $s ) { $h .= '<div class="agk-pr">' . esc_html( $s ) . '</div>'; }
	return $h . '</div></details>';
}
function mxagk_tabelle( $kopf, $zeilen ) {
	$h = '<div class="agk-tab"><table><thead><tr>';
	foreach ( $kopf as $c ) { $h .= '<th>' . esc_html( $c ) . '</th>'; }
	$h .= '</tr></thead><tbody>';
	foreach ( $zeilen as $z ) { $h .= '<tr>'; foreach ( $z as $c ) { $h .= '<td>' . ( '' === $c ? '&nbsp;' : esc_html( $c ) ) . '</td>'; } $h .= '</tr>'; }
	return $h . '</tbody></table></div>';
}
// Blöcke einer Seite: Überschrift öffnet einen Abschnitt, bis die nächste Überschrift kommt (klappt auf der Seite auf)
function mxagk_blocks( $bl, $k = '' ) {
	$h = ''; $offen = false; $lose = false;
	$zu = function () use ( &$h, &$offen, &$lose ) { if ( $offen ) { $h .= '</div></details>'; $offen = false; } if ( $lose ) { $h .= '</div>'; $lose = false; } };
	foreach ( $bl as $b ) {
		if ( 'h' === $b[0] || 'q' === $b[0] ) { $zu(); }
		elseif ( ! $offen && ! $lose ) { $h .= '<div class="agk-box">'; $lose = true; } // Text ohne Abschnitt steht immer auf einer hellen Karte (lesbar)
		switch ( $b[0] ) {
			case 'h': $h .= '<details class="agk-d" open><summary>' . esc_html( $b[1] ) . '</summary><div>'; $offen = true; break;
			case 'p': $h .= '<p>' . esc_html( $b[1] ) . '</p>'; if ( 'e1' === $k && 0 === strpos( (string) $b[1], 'Du kannst die Zahlen einfach hintereinander' ) ) { $h .= mxagk_az_html(); } break;
			case 'ul': $h .= '<ul>'; foreach ( $b[1] as $x ) { $h .= '<li>' . esc_html( $x ) . '</li>'; } $h .= '</ul>'; break;
			case 'ex': $h .= '<p><b>' . esc_html( $b[1] ) . '</b></p><ol>'; foreach ( $b[2] as $x ) { $h .= '<li>' . esc_html( $x ) . '</li>'; } $h .= '</ol>' . ( 0 === strpos( trim( (string) $b[1] ), 'Schritt 1 – Ankommen' ) ? '' : mxagk_uebung_form( $k, $b[2] ) ); break;
			case 'pr': foreach ( $b[1] as $x ) { $h .= '<div class="agk-pr">' . esc_html( $x ) . '</div>'; } break;
			case 'q': $h .= '<div class="agk-q">' . esc_html( $b[1] ) . '</div>'; break;
			case 'tab': $h .= mxagk_tabelle( $b[1], $b[2] ); break;
		}
	}
	$zu();
	return $h;
}
// Ausführliche Theorie: jeder Abschnitt klappt auf der Seite auf, am Ende die Kernaussage
function mxagk_theorie( $tx, $kern, $vert = '' ) {
	$h = '<h4 class="agk-ueb">Theorie</h4>';
	foreach ( $tx as $a ) {
		$h .= '<details class="agk-d" open><summary>' . esc_html( $a[0] ) . '</summary><div>';
		foreach ( $a[1] as $p ) { $h .= '<p>' . esc_html( $p ) . '</p>'; }
		$h .= '</div></details>';
	}
	if ( '' !== $kern ) { $h .= '<div class="agk-q">Kernaussage: ' . esc_html( $kern ) . '</div>'; }
	if ( '' !== $vert ) { $h .= '<details class="agk-d" open><summary>Vertiefung</summary><div><p>' . esc_html( $vert ) . '</p></div></details>'; }
	return $h;
}
function mxagk_nav( $k ) { return ''; } // Zurück, Übersicht, Weiter entfallen (seit 1.901.1): das Menü links führt durch den Kurs
function mxagk_nav_alt( $k ) {
	$r = mxagk_reihenfolge(); $d = mxagk_daten(); $i = array_search( $k, $r, true ); $h = '<div class="agk-nav">';
	if ( false !== $i && $i > 0 ) { $h .= '<a data-p="' . esc_attr( mxagk_p( $r[ $i - 1 ] ) ) . '" href="' . esc_url( mxagk_url( $r[ $i - 1 ] ) ) . '">‹ Zurück</a>'; }
	$h .= '<a data-p="' . esc_attr( mxagk_p( 'einfuehrung' ) ) . '" href="' . esc_url( mxagk_url( 'einfuehrung' ) ) . '">📚 Übersicht</a>';
	if ( 'einfuehrung' === $k ) { $h .= '<a class="nx" data-p="' . esc_attr( mxagk_p( 'einstieg' ) ) . '" href="' . esc_url( mxagk_url( 'einstieg' ) ) . '">Zum Einstieg ›</a>'; }
	elseif ( false !== $i && $i < count( $r ) - 1 ) { $h .= '<a class="nx" data-p="' . esc_attr( mxagk_p( $r[ $i + 1 ] ) ) . '" href="' . esc_url( mxagk_url( $r[ $i + 1 ] ) ) . '">Weiter ›</a>'; }
	return $h . '</div>';
}

// Anhang: die Vorlagen (Aspekt-Inventur, Rollen-Tagebuch) zum Ausfüllen, gespeichert pro Person (seit 1.902.0)
function mxagk_vorl_alle() { $x = get_user_meta( get_current_user_id(), 'mxagk_vorl', true ); return is_array( $x ) ? $x : array(); }
function mxagk_vorl_html() {
	$d = mxagk_daten(); $bl = $d['anhang']['bl']; $v = mxagk_vorl_alle(); $inv = $v['inv'] ?? array(); $rt = $v['rt'] ?? array();
	$asp = $bl[2][2]; $zeit = $bl[5][2]; $e = function ( $x ) { return esc_attr( (string) $x ); };
	$css = '<style>.mxagk .agk-vmain{display:grid;grid-template-columns:1fr 1fr;gap:8px;margin:0 0 14px}.mxagk .agk-vmain button{padding:10px 8px;border-radius:12px;border:1px solid #d9b95f;background:#fffaf0;color:#2b2210!important;-webkit-text-fill-color:#2b2210!important;font:inherit;font-weight:700;cursor:pointer}.mxagk .agk-vmain button.on{background:linear-gradient(135deg,#f6e2a0,#d9b95f)}.mxagk .agk-vv{padding:16px 18px;border-radius:16px;background:#f6efdc;border:1px solid #d9b95f}.mxagk .agk-vv,.mxagk .agk-vv h3,.mxagk .agk-vv p,.mxagk .agk-vv label,.mxagk .agk-vv b,.mxagk .agk-vv small,.mxagk .agk-vv em,.mxagk .agk-vv summary,.mxagk .agk-vv input,.mxagk .agk-vv select,.mxagk .agk-vv textarea{color:#2b2210!important;-webkit-text-fill-color:#2b2210!important}.mxagk .agk-vv h3{margin:0 0 6px}.mxagk .agk-vv a.agk-dl{display:inline-block;margin:8px 0 0;padding:8px 12px;border-radius:12px;border:1px solid #d9b95f;background:#fffaf0;color:#2b2210!important;font-weight:700;text-decoration:none}.mxagk .agk-vv .agk-vtabs{display:flex;gap:6px;flex-wrap:wrap;margin:0 0 10px}.mxagk .agk-vv .agk-vtabs button{padding:8px 12px;border-radius:12px;border:1px solid #d9b95f;background:#fffaf0;color:#2b2210;font:inherit;font-weight:700;cursor:pointer}.mxagk .agk-vv .agk-vtabs button.on{background:linear-gradient(135deg,#e9cf86,#b88a2e)}'
		. '.mxagk .agk-vc{border:1px solid #e3cf95;border-radius:14px;background:#fffdf6;padding:10px 12px;margin:0 0 8px}.mxagk .agk-vh{display:flex;justify-content:space-between;gap:8px;align-items:center;margin:0 0 6px;flex-wrap:wrap}.mxagk .agk-vh small{opacity:.75}'
		. '.mxagk .agk-vg{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:8px}.mxagk .agk-vg label{display:block;font-size:.8rem;font-weight:700;color:#2b2210}.mxagk .agk-vg input,.mxagk .agk-vg select,.mxagk .agk-vv textarea{width:100%;box-sizing:border-box;margin:3px 0 0;border-radius:10px;border:1px solid #d9b95f;background:#fffaf0;color:#2b2210;padding:8px 10px;font:inherit}.mxagk .agk-vv textarea{min-height:80px}.mxagk .agk-vs{font-size:.8rem;opacity:.8;min-height:1.2em;margin:4px 0}</style>';
	$csv = function ( $kopf, $zeilen ) { $o = "\xEF\xBB\xBF"; foreach ( array_merge( array( $kopf ), $zeilen ) as $z ) { $o .= implode( ';', array_map( function ( $c ) { return '"' . str_replace( '"', '""', (string) $c ) . '"'; }, $z ) ) . "\r\n"; } return $o; };
	$dl = function ( $titel, $name, $tb ) use ( $csv ) { return '<details class="agk-d"><summary>📋 ' . esc_html( $titel ) . '</summary><div>' . mxagk_tabelle( $tb[1], $tb[2] ) . '<a class="agk-dl" download="' . esc_attr( $name ) . '" href="data:text/csv;charset=utf-8,' . rawurlencode( $csv( $tb[1], $tb[2] ) ) . '">⬇ Als Datei herunterladen (Excel/CSV)</a></div></details>'; };
	$h = $css . '<div class="agk-vv" id="agk-vv"><div class="agk-vmain"><button type="button" class="on" data-m="inv">Aspekt-Inventur</button><button type="button" data-m="rt">Rollen-Tagebuch</button></div><div class="agk-vpane" data-m="inv"><h3>' . esc_html( $bl[0][1] ) . '</h3><p>' . esc_html( $bl[1][1] ) . '</p><div class="agk-vtabs" data-grp="inv"><button type="button" class="on" data-s="a">Am Anfang</button><button type="button" data-s="b">Nach 7 Tagen</button></div>';
	foreach ( array( 'a', 'b' ) as $set ) {
		$h .= '<div class="agk-vset" data-grp="inv" data-s="' . $set . '"' . ( 'a' === $set ? '' : ' style="display:none"' ) . '>';
		foreach ( $asp as $r ) { $n = (int) $r[0]; $x = $inv[ $set ][ $n ] ?? array(); $b = 'data-part="inv" data-set="' . $set . '" data-k="' . $n . '"';
			$h .= '<div class="agk-vc"><div class="agk-vh"><b>' . $n . ' · ' . esc_html( $r[1] ) . '</b><small>Gruppe ' . esc_html( $r[2] ) . '</small></div><div class="agk-vg">'
				. '<label>' . esc_html( $bl[2][1][3] ) . '<input type="number" min="1" max="10" ' . $b . ' data-f="s" value="' . $e( $x['s'] ?? '' ) . '"></label>'
				. '<label>' . esc_html( $bl[2][1][4] ) . '<input type="text" maxlength="60" ' . $b . ' data-f="o" value="' . $e( $x['o'] ?? '' ) . '"></label>'
				. '<label>' . esc_html( $bl[2][1][5] ) . '<input type="number" min="1" max="10" ' . $b . ' data-f="r" value="' . $e( $x['r'] ?? '' ) . '"></label>'
				. '<label>' . esc_html( $bl[2][1][6] ) . '<select ' . $b . ' data-f="st">';
			foreach ( array( '' => 'Bitte wählen', 'stärker' => 'Stärker', 'schwächer' => 'Schwächer', 'gleich' => 'Gleich geblieben' ) as $ov => $ol ) { $h .= '<option value="' . $e( $ov ) . '"' . ( ( $x['st'] ?? '' ) === $ov ? ' selected' : '' ) . '>' . esc_html( $ol ) . '</option>'; }
			$h .= '</select></label><label style="display:flex;gap:8px;align-items:center;margin-top:18px"><input type="checkbox" style="width:auto;margin:0" ' . $b . ' data-f="top"' . ( ! empty( $x['top'] ) ? ' checked' : '' ) . '> Top 3</label></div></div>';
		}
		$h .= '</div>';
	}
	$h .= $dl( 'Aspekt-Inventur-Vorlage als Tabelle zum Ausdrucken', 'Aspekt-Inventur-Vorlage.csv', $bl[2] );
	$h .= '</div><div class="agk-vpane" data-m="rt" style="display:none"><h3>' . esc_html( $bl[3][1] ) . '</h3><p>' . esc_html( $bl[4][1] ) . '</p><div class="agk-vtabs" data-grp="rt">';
	for ( $t = 1; $t <= 7; $t++ ) { $h .= '<button type="button"' . ( 1 === $t ? ' class="on"' : '' ) . ' data-s="' . $t . '">Tag ' . $t . '</button>'; }
	$h .= '</div>'; $hd = $bl[5][1];
	for ( $t = 1; $t <= 7; $t++ ) {
		$h .= '<div class="agk-vset" data-grp="rt" data-s="' . $t . '"' . ( 1 === $t ? '' : ' style="display:none"' ) . '>';
		foreach ( $zeit as $zi => $r ) { $x = $rt[ $t ][ $zi ] ?? array(); $b = 'data-part="rt" data-set="' . $t . '" data-k="' . $zi . '"';
			$h .= '<div class="agk-vc"><div class="agk-vh"><b>' . esc_html( $r[0] ) . '</b></div><div class="agk-vg">';
			foreach ( array( 'c' => 1, 'k' => 2, 'g' => 3, 'r' => 4 ) as $f => $ci ) { $h .= '<label>' . esc_html( $hd[ $ci ] ) . '<input type="text" maxlength="300" ' . $b . ' data-f="' . $f . '" value="' . $e( $x[ $f ] ?? '' ) . '"></label>'; }
			$h .= '<label>' . esc_html( $hd[5] ) . '<select ' . $b . ' data-f="b">';
			foreach ( array( '' => 'Bitte wählen', 'ja' => 'Ja', 'nein' => 'Nein' ) as $ov => $ol ) { $h .= '<option value="' . $e( $ov ) . '"' . ( ( $x['b'] ?? '' ) === $ov ? ' selected' : '' ) . '>' . esc_html( $ol ) . '</option>'; }
			$h .= '</select></label><label>' . esc_html( $hd[6] ) . '<input type="number" min="1" max="10" ' . $b . ' data-f="e" value="' . $e( $x['e'] ?? '' ) . '"></label></div></div>';
		}
		$h .= '<div class="agk-vc"><div class="agk-vh"><b>Abend-Reflexion</b></div><p style="margin:0 0 6px;font-size:.88rem">' . esc_html( preg_replace( '/^Abend-Reflexion:\s*/u', '', (string) $bl[6][1] ) ) . '</p><textarea maxlength="2000" data-part="rt" data-set="' . $t . '" data-k="ref" data-f="t">' . esc_textarea( $rt[ $t ]['ref']['t'] ?? '' ) . '</textarea></div></div>';
	}
	$h .= $dl( 'Rollen-Tagebuch-Vorlage als Tabelle zum Ausdrucken', 'Rollen-Tagebuch-Vorlage.csv', $bl[5] );
	$h .= '</div><div class="agk-vs" id="agk-vs"></div><p><em>' . esc_html( $bl[7][1] ) . '</em></p></div>';
	return $h . '<script>(function(){var R=document.getElementById("agk-vv");if(!R||R._d)return;R._d=1;var U=' . wp_json_encode( admin_url( 'admin-ajax.php' ) ) . ',N=' . wp_json_encode( wp_create_nonce( 'mxagk' ) ) . ',S=document.getElementById("agk-vs"),T={};'
		. 'R.querySelectorAll(".agk-vmain button").forEach(function(b){b.addEventListener("click",function(){var m=b.getAttribute("data-m");R.querySelectorAll(".agk-vmain button").forEach(function(x){x.classList.toggle("on",x===b)});R.querySelectorAll(".agk-vpane").forEach(function(q){q.style.display=q.getAttribute("data-m")===m?"":"none"})})});'
		. 'R.querySelectorAll(".agk-vtabs button").forEach(function(b){b.addEventListener("click",function(){var g=b.parentNode.getAttribute("data-grp"),s=b.getAttribute("data-s");b.parentNode.querySelectorAll("button").forEach(function(x){x.classList.toggle("on",x===b)});R.querySelectorAll(".agk-vset[data-grp="+g+"]").forEach(function(c){c.style.display=c.getAttribute("data-s")===s?"":"none"})})});'
		. 'function save(el){var v=el.type==="checkbox"?(el.checked?"1":"0"):el.value;if(el.type==="checkbox"&&el.checked){var n=R.querySelectorAll(".agk-vset[data-s=\""+el.getAttribute("data-set")+"\"] input[data-f=top]:checked").length;if(n>3){el.checked=false;S.textContent="Du kannst höchstens 3 Aspekte als Top 3 markieren.";return}}var f=new FormData();f.append("action","mxagk_vorl");f.append("_ajax_nonce",N);["part","set","k","f"].forEach(function(a){f.append(a,el.getAttribute("data-"+a))});f.append("v",v);S.textContent="Speichert …";fetch(U,{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){S.textContent=j&&j.success?"Gespeichert ✓":((j&&j.data)||"Das hat leider nicht geklappt.")}).catch(function(){S.textContent="Das hat leider nicht geklappt."})}'
		. 'R.querySelectorAll("[data-part]").forEach(function(el){var k=el.getAttribute("data-part")+el.getAttribute("data-set")+el.getAttribute("data-k")+el.getAttribute("data-f");el.addEventListener("input",function(){if(el.tagName==="SELECT"||el.type==="checkbox")return;clearTimeout(T[k]);T[k]=setTimeout(function(){save(el)},700)});el.addEventListener("change",function(){clearTimeout(T[k]);save(el)})})})();</script>';
}
// Einheitlicher, immer eingeklappter Rahmen für Übungsformulare
function mxagk_fm_wrap( $titel, $inner ) {
	return '<style>.mxagk details.agk-fm{margin:14px 0;border-radius:16px;border:1px solid #d9b95f;background:#f6efdc;overflow:hidden}.mxagk details.agk-fm>summary{cursor:pointer;list-style:none;padding:14px 18px;font-weight:800;color:#2b2210!important;-webkit-text-fill-color:#2b2210!important;display:flex;flex-direction:column;gap:2px;background:linear-gradient(135deg,#f6e2a0,#e3c675)}.mxagk details.agk-fm>summary::-webkit-details-marker{display:none}.mxagk details.agk-fm>summary small{font-weight:600;font-size:.8rem;opacity:.85}.mxagk details.agk-fm>summary:after{content:"▾";position:absolute;right:18px}.mxagk details.agk-fm>summary{position:relative}.mxagk details.agk-fm[open]>summary:after{content:"▴"}.mxagk details.agk-fm>.agk-ll,.mxagk details.agk-fm>.agk-ps{margin:0;border:0;border-radius:0}</style>'
		. '<details class="agk-fm"><summary>📝 Übung als Formular zum Eintragen<small>' . esc_html( $titel ) . '</small></summary>' . $inner . '</details>';
}
// Übungsformular: Prüfstein 1 (Kapitel 5). Ausgangszahlen aus Kapitel 1 (Alma-Start) werden vorbelegt, sonst nachtragen.
function mxagk_ps_bereiche() {
	if ( function_exists( 'mxab_bereiche' ) ) { $r = array(); foreach ( mxab_bereiche() as $k => $b ) { $r[ $k ] = $b[0]; } return $r; }
	return array( 'selbstwert' => 'Selbstwert', 'beziehung' => 'Beziehungen und Grenzen', 'loslassen' => 'Loslassen und Verlustangst', 'aengste' => 'Ängste und Zukunft', 'kindheit' => 'Kindheit und Familie', 'geld' => 'Geld und Arbeit' );
}
function mxagk_ps_texte() {
	return array(
		'u' => 'Welche Übung hat am meisten bewegt?',
		'w' => 'Welche lasse ich weg, welche vertiefe ich?',
		'o' => 'Was bemerkst du am Beobachter? Siehst du Aspekte früher als zu Beginn?',
		'i' => 'Meine Absicht für die nächsten zwei Wochen',
	);
}
function mxagk_ps_alle() { $x = get_user_meta( get_current_user_id(), 'mxagk_ps', true ); $x = is_array( $x ) ? $x : array(); $x['z'] = is_array( $x['z'] ?? null ) ? $x['z'] : array(); $x['t'] = is_array( $x['t'] ?? null ) ? $x['t'] : array(); return $x; }
function mxagk_ps_html() {
	$a = mxagk_ps_alle(); $st = mxagk_az_start()['w'];
	$h = '<div class="agk-ps" id="agk-ps"><h4>Prüfstein 1: Wo stehe ich nach zwei Wochen?</h4>'
		. '<p><b>Hier trägst du deinen Prüfstein ein.</b> Ein Prüfstein misst, er löst nichts. Du gibst dir noch einmal für dieselben sechs Bereiche eine Zahl von 1 (sehr belastet) bis 10 (ganz in Ordnung) und siehst so schwarz auf weiß, was sich bewegt hat.</p>'
		. '<ul class="agk-ll-ex"><li><b>Ausgangszahl:</b> Das sind die Zahlen aus Kapitel 1, Schritt „Wo stehe ich?“. Hast du sie damals nur gesagt und nicht notiert, trag sie hier nach, die erste Zahl, die dir einfällt.</li><li><b>Jetzt:</b> Deine Zahl von heute, ehrlich und ohne Druck. Es geht nicht darum, höher zu liegen, sondern zu sehen, wo du stehst.</li><li><b>Beleg:</b> Ein Satz dazu, wann dir die Veränderung aufgefallen ist. Aus dem Alltag, nicht aus der Theorie.</li></ul><div class="agk-ps-l">';
	foreach ( mxagk_ps_bereiche() as $k => $n ) {
		$z = (array) ( $a['z'][ $k ] ?? array() ); $av = isset( $z['a'] ) ? (string) $z['a'] : ( isset( $st[ $k ] ) ? (string) (int) $st[ $k ] : '' ); $j = (string) ( $z['j'] ?? '' ); $b = (string) ( $z['b'] ?? '' );
		$h .= '<div class="agk-vc agk-ps-row" data-k="' . esc_attr( $k ) . '"><b>' . esc_html( $n ) . '</b><div class="agk-ps-g">'
			. '<label>Ausgangszahl<input type="number" inputmode="numeric" min="1" max="10" data-f="a" value="' . esc_attr( $av ) . '"></label>'
			. '<label>Jetzt (1–10)<input type="number" inputmode="numeric" min="1" max="10" data-f="j" value="' . esc_attr( $j ) . '"></label>'
			. '<span class="agk-ps-d" aria-live="polite"></span>'
			. '<label class="agk-ps-b">Beleg: Wann ist dir das aufgefallen?<input type="text" maxlength="300" data-f="b" value="' . esc_attr( $b ) . '"></label></div></div>';
	}
	$h .= '</div>';
	foreach ( mxagk_ps_texte() as $k => $l ) { $h .= '<div class="agk-vc"><label>' . esc_html( $l ) . '<textarea rows="3" maxlength="1500" data-t="' . esc_attr( $k ) . '">' . esc_textarea( (string) ( $a['t'][ $k ] ?? '' ) ) . '</textarea></label></div>'; }
	$css = '<style>.mxagk .agk-ps{padding:16px 18px;background:#f6efdc;margin:0}.mxagk .agk-ps,.mxagk .agk-ps h4,.mxagk .agk-ps p,.mxagk .agk-ps label,.mxagk .agk-ps b,.mxagk .agk-ps li,.mxagk .agk-ps input,.mxagk .agk-ps textarea,.mxagk .agk-ps span{color:#2b2210!important;-webkit-text-fill-color:#2b2210!important}.mxagk .agk-ps h4{margin:0 0 6px}.mxagk .agk-ps .agk-ll-ex{margin:6px 0 12px;padding-left:20px;font-size:.88rem;line-height:1.45}.mxagk .agk-ps .agk-vc{border:1px solid #e3cf95;border-radius:14px;background:#fffdf6;padding:10px 12px;margin:0 0 8px}.mxagk .agk-ps label{display:block;font-size:.8rem;font-weight:700}.mxagk .agk-ps input,.mxagk .agk-ps textarea{width:100%;box-sizing:border-box;padding:8px;border:1px solid #d9b95f;border-radius:10px;background:#fffaf0;font:inherit;margin-top:3px}.mxagk .agk-ps .agk-ps-g{display:grid;grid-template-columns:1fr 1fr 70px;gap:10px;align-items:end;margin-top:6px}.mxagk .agk-ps .agk-ps-b{grid-column:1/-1}.mxagk .agk-ps .agk-ps-d{font-weight:800;text-align:center;padding-bottom:10px}.mxagk .agk-ps-st{font-size:.8rem;min-height:1.2em}.mxagk .agk-ps button{padding:10px 16px;border:0;border-radius:12px;background:linear-gradient(135deg,#f6e2a0,#e3c675);font-weight:800;cursor:pointer;font:inherit;font-weight:800}.mxagk .agk-ps .agk-ps-hint{font-size:.8rem;margin:8px 0 0}.mxagk .agk-ps .agk-ps-tw{overflow-x:auto}.mxagk .agk-ps table{width:100%;border-collapse:collapse;font-size:.85rem;background:#fffdf6}.mxagk .agk-ps th,.mxagk .agk-ps td{color:#2b2210!important;-webkit-text-fill-color:#2b2210!important;padding:6px 6px;border-bottom:1px solid #e3cf95;text-align:center}.mxagk .agk-ps th:first-child,.mxagk .agk-ps td:first-child{text-align:left}.mxagk .agk-ps details.agk-ps-e{border:1px solid #e3cf95;border-radius:12px;background:#fffdf6;padding:8px 10px;margin:8px 0 0}.mxagk .agk-ps details.agk-ps-e summary{cursor:pointer}.mxagk .agk-ps small{color:#2b2210!important;-webkit-text-fill-color:#2b2210!important}</style>';
	$js = <<<'JS'
(function(){var R=document.getElementById("agk-ps");if(!R||R._d)return;R._d=1;var U=%U%,N=%N%,S=R.querySelector(".agk-ps-st"),T={};
function call(d){var f=new FormData();f.append("action","mxagk_ps");f.append("_ajax_nonce",N);for(var k in d){f.append(k,d[k])}fetch(U,{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){S.textContent=j&&j.success?"Gespeichert":((j&&j.data)||"Nicht gespeichert.")}).catch(function(){S.textContent="Nicht gespeichert, bitte noch einmal."})}
function dl(row){var a=parseInt(row.querySelector("[data-f=a]").value,10),j=parseInt(row.querySelector("[data-f=j]").value,10),d=row.querySelector(".agk-ps-d");d.textContent=(isNaN(a)||isNaN(j))?"":((j-a>0?"+":"")+(j-a))}
R.querySelectorAll(".agk-ps-row").forEach(function(row){var k=row.getAttribute("data-k");dl(row);row.querySelectorAll("[data-f]").forEach(function(i){var f=i.getAttribute("data-f");i.addEventListener("input",function(){dl(row);clearTimeout(T[k+f]);T[k+f]=setTimeout(function(){call({k:k,f:f,v:i.value})},500)})})});
R.querySelectorAll("[data-t]").forEach(function(i){var k=i.getAttribute("data-t");i.addEventListener("input",function(){clearTimeout(T[k]);T[k]=setTimeout(function(){call({k:k,f:"t",v:i.value})},700)})});
var H=R.querySelector(".agk-ps-hl"),B=R.querySelector(".agk-ps-add"),DD=R.querySelector(".agk-ps-dt");
function loc(){var d=new Date(),m=d.getMonth()+1,t=d.getDate();return d.getFullYear()+"-"+(m<10?"0":"")+m+"-"+(t<10?"0":"")+t}
if(DD&&!DD.value)DD.value=loc();
function h2(d,done){var f=new FormData();f.append("action","mxagk_psh");f.append("_ajax_nonce",N);for(var k in d){f.append(k,d[k])}S.textContent="Speichert …";fetch(U,{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){if(j&&j.success){S.textContent="Gespeichert ✓";H.innerHTML=j.data.html;if(done)done()}else{S.textContent=(j&&j.data)||"Nicht gespeichert."}}).catch(function(){S.textContent="Nicht gespeichert, bitte noch einmal."})}
if(B)B.addEventListener("click",function(){var z={},t={},any=false;R.querySelectorAll(".agk-ps-row").forEach(function(row){var k=row.getAttribute("data-k"),g=function(f){return row.querySelector("[data-f="+f+"]").value.trim()};z[k]={a:g("a"),j:g("j"),b:g("b")};if(z[k].j||z[k].b)any=true});R.querySelectorAll("[data-t]").forEach(function(i){t[i.getAttribute("data-t")]=i.value.trim();if(i.value.trim())any=true});if(!any){S.textContent="Trag zuerst etwas ein.";return}for(var x in T)clearTimeout(T[x]);h2({op:"add",d:(DD&&DD.value)?DD.value:loc(),z:JSON.stringify(z),t:JSON.stringify(t)},function(){R.querySelectorAll(".agk-ps-row").forEach(function(row){row.querySelector("[data-f=j]").value="";row.querySelector("[data-f=b]").value="";dl(row)});R.querySelectorAll("[data-t]").forEach(function(i){i.value=""})})});
R.addEventListener("click",function(e){var b=e.target.closest?e.target.closest(".agk-ps-del"):null;if(!b)return;if(!confirm("Diesen Eintrag entfernen?"))return;h2({op:"del",eid:b.getAttribute("data-id")})});
})();
JS;
	$js = str_replace( array( '%U%', '%N%' ), array( wp_json_encode( admin_url( 'admin-ajax.php' ) ), wp_json_encode( wp_create_nonce( 'mxagk' ) ) ), $js );
	$neu = '<div class="agk-vc"><label>Datum<input type="date" class="agk-ps-dt" value=""></label><p style="margin:8px 0 0"><button type="button" class="agk-ps-add">Als Eintrag mit Datum speichern</button></p>'
		. '<p class="agk-ps-hint">Damit hältst du diesen Prüfstein fest. Danach sind die Felder wieder leer. Beim nächsten Prüfstein (Prüfstein 2 und 3 wiederholen ihn) trägst du neu ein und siehst unten den Verlauf.</p></div>';
	return mxagk_fm_wrap( 'Prüfstein 1, 2 und 3', $css . $h . $neu . '<div class="agk-ps-st"></div><h4 style="margin-top:12px">Mein Verlauf</h4><div class="agk-ps-hl">' . mxagk_ps_verlauf_html() . '</div></div><script>' . $js . '</script>' );
}
add_action( 'wp_ajax_mxagk_ps', function () {
	check_ajax_referer( 'mxagk' ); if ( ! mxagk_ok() ) { wp_send_json_error( 'Kein Zugriff.' ); }
	$a = mxagk_ps_alle(); $k = sanitize_key( $_POST['k'] ?? '' ); $f = sanitize_key( $_POST['f'] ?? '' ); $v = trim( (string) wp_unslash( $_POST['v'] ?? '' ) );
	if ( 't' === $f ) {
		if ( ! isset( mxagk_ps_texte()[ $k ] ) ) { wp_send_json_error( 'Ungültig.' ); }
		$a['t'][ $k ] = mb_substr( sanitize_textarea_field( $v ), 0, 1500 );
	} else {
		if ( ! isset( mxagk_ps_bereiche()[ $k ] ) || ! in_array( $f, array( 'a', 'j', 'b' ), true ) ) { wp_send_json_error( 'Ungültig.' ); }
		$a['z'][ $k ][ $f ] = 'b' === $f ? mb_substr( sanitize_text_field( $v ), 0, 300 ) : ( '' === $v ? '' : (string) max( 1, min( 10, (int) $v ) ) );
	}
	update_user_meta( get_current_user_id(), 'mxagk_ps', $a ); wp_send_json_success();
} );
// Kapitel 1, Schritt 2: Formular für die Ausgangszahlen. Sie liegen dort, wo Alma Basis sie sucht (mxab_z.start), und der Prüfstein füllt sie vor.
function mxagk_az_start() {
	if ( function_exists( 'mxab_start' ) ) { $x = (array) mxab_start(); return array( 'ts' => (int) ( $x['ts'] ?? 0 ), 'w' => (array) ( $x['w'] ?? array() ) ); }
	$m = get_user_meta( get_current_user_id(), 'mxab_z', true ); $x = is_array( $m ) && is_array( $m['start'] ?? null ) ? $m['start'] : array();
	return array( 'ts' => (int) ( $x['ts'] ?? 0 ), 'w' => (array) ( $x['w'] ?? array() ) );
}
function mxagk_az_html() {
	$st = mxagk_az_start(); $w = $st['w'];
	$h = '<div class="agk-ps agk-az" id="agk-az"><h4>Meine Ausgangszahlen</h4>'
		. '<p><b>Hier trägst du deine Ausgangszahlen ein.</b> Für jeden Bereich eine Zahl von 1 (sehr belastet) bis 10 (ganz in Ordnung), die erste, die dir einfällt. Es gibt kein Richtig und kein Falsch.</p>'
		. '<p style="font-size:.86rem">Die Zahlen werden beim Eintippen gespeichert. Im Prüfstein (Kapitel 5) stehen sie dann schon als Ausgangszahlen da, und du siehst, was sich bewegt hat. Du kannst sie später jederzeit ändern.</p><div class="agk-ps-l">';
	foreach ( mxagk_ps_bereiche() as $k => $n ) {
		$h .= '<div class="agk-vc agk-az-row" data-k="' . esc_attr( $k ) . '"><label>' . esc_html( $n ) . '<input type="number" inputmode="numeric" min="1" max="10" data-f="a" value="' . esc_attr( isset( $w[ $k ] ) ? (string) (int) $w[ $k ] : '' ) . '"></label></div>';
	}
	$css = '<style>.mxagk .agk-az{padding:16px 18px;background:#f6efdc;margin:0}.mxagk .agk-az,.mxagk .agk-az h4,.mxagk .agk-az p,.mxagk .agk-az label,.mxagk .agk-az b,.mxagk .agk-az input,.mxagk .agk-az span{color:#2b2210!important;-webkit-text-fill-color:#2b2210!important}.mxagk .agk-az h4{margin:0 0 6px}.mxagk .agk-az .agk-ps-l{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}.mxagk .agk-az .agk-vc{border:1px solid #e3cf95;border-radius:14px;background:#fffdf6;padding:10px 12px;margin:0}.mxagk .agk-az label{display:block;font-size:.82rem;font-weight:700}.mxagk .agk-az input{width:100%;box-sizing:border-box;padding:8px;border:1px solid #d9b95f;border-radius:10px;background:#fffaf0;font:inherit;margin-top:3px}.mxagk .agk-az .agk-ps-st{font-size:.8rem;min-height:1.2em;margin-top:8px}@media(max-width:560px){.mxagk .agk-az .agk-ps-l{grid-template-columns:1fr}}</style>';
	$js = <<<'JS'
(function(){var R=document.getElementById("agk-az");if(!R||R._d)return;R._d=1;var U=%U%,N=%N%,S=R.querySelector(".agk-ps-st"),T={};
function call(d){var f=new FormData();f.append("action","mxagk_az");f.append("_ajax_nonce",N);for(var k in d){f.append(k,d[k])}S.textContent="Speichert …";fetch(U,{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){S.textContent=j&&j.success?"Gespeichert ✓":((j&&j.data)||"Nicht gespeichert.")}).catch(function(){S.textContent="Nicht gespeichert, bitte noch einmal."})}
R.querySelectorAll(".agk-az-row").forEach(function(row){var k=row.getAttribute("data-k"),i=row.querySelector("input");i.addEventListener("input",function(){clearTimeout(T[k]);T[k]=setTimeout(function(){call({k:k,v:i.value})},500)})})})();
JS;
	$js = str_replace( array( '%U%', '%N%' ), array( wp_json_encode( admin_url( 'admin-ajax.php' ) ), wp_json_encode( wp_create_nonce( 'mxagk' ) ) ), $js );
	return mxagk_fm_wrap( 'Meine Ausgangszahlen (Kapitel 1)', $css . $h . '</div><div class="agk-ps-st"></div></div><script>' . $js . '</script>' );
}
add_action( 'wp_ajax_mxagk_az', function () {
	check_ajax_referer( 'mxagk' ); if ( ! mxagk_ok() ) { wp_send_json_error( 'Kein Zugriff.' ); }
	$k = sanitize_key( $_POST['k'] ?? '' ); $v = trim( (string) wp_unslash( $_POST['v'] ?? '' ) );
	if ( ! isset( mxagk_ps_bereiche()[ $k ] ) ) { wp_send_json_error( 'Ungültig.' ); }
	$m = get_user_meta( get_current_user_id(), 'mxab_z', true ); $m = is_array( $m ) ? $m : array();
	$st = mxagk_az_start(); $w = $st['w'];
	if ( '' === $v ) { unset( $w[ $k ] ); } else { $w[ $k ] = max( 1, min( 10, (int) $v ) ); }
	if ( $w ) { $m['start'] = array( 'ts' => $st['ts'] ?: time(), 'w' => $w ); } else { unset( $m['start'] ); }
	update_user_meta( get_current_user_id(), 'mxab_z', $m );
	// Der Prüfstein folgt der geänderten Ausgangszahl
	$ps = mxagk_ps_alle(); if ( isset( $ps['z'][ $k ]['a'] ) ) { unset( $ps['z'][ $k ]['a'] ); update_user_meta( get_current_user_id(), 'mxagk_ps', $ps ); }
	wp_send_json_success();
} );
// Prüfstein: Einträge mit Datum (Prüfstein 1, 2 und 3 wiederholen dasselbe), dazu der Verlauf aller Zahlen
function mxagk_ps_verlauf_html() {
	$a = mxagk_ps_alle(); $e = array_values( (array) ( $a['h'] ?? array() ) );
	if ( ! $e ) { return '<p class="agk-ps-leer">Noch kein Eintrag. Sobald du speicherst, steht er hier mit Datum.</p>'; }
	usort( $e, function ( $x, $y ) { return strcmp( (string) ( $x['d'] ?? '' ), (string) ( $y['d'] ?? '' ) ) ?: ( (int) ( $x['id'] ?? 0 ) <=> (int) ( $y['id'] ?? 0 ) ); } );
	$aus = mxagk_az_start()['w'];
	foreach ( $e as $x ) { foreach ( (array) ( $x['z'] ?? array() ) as $k => $z ) { if ( ! isset( $aus[ $k ] ) && isset( $z['a'] ) ) { $aus[ $k ] = (int) $z['a']; } } }
	$h = '<div class="agk-ps-tw"><table class="agk-ps-t"><thead><tr><th>Bereich</th><th>Ausgang</th>';
	foreach ( $e as $x ) { $h .= '<th>' . esc_html( mxagk_ue_datum( (string) ( $x['d'] ?? '' ) ) ) . '</th>'; }
	$h .= '<th>Veränderung</th></tr></thead><tbody>';
	foreach ( mxagk_ps_bereiche() as $k => $n ) {
		$h .= '<tr><td>' . esc_html( $n ) . '</td><td>' . ( isset( $aus[ $k ] ) ? (int) $aus[ $k ] : '–' ) . '</td>'; $letzte = null;
		foreach ( $e as $x ) { $j = $x['z'][ $k ]['j'] ?? ''; if ( '' !== (string) $j ) { $letzte = (int) $j; } $h .= '<td>' . ( '' !== (string) $j ? (int) $j : '–' ) . '</td>'; }
		$d = ( null !== $letzte && isset( $aus[ $k ] ) ) ? $letzte - (int) $aus[ $k ] : null;
		$h .= '<td><b>' . ( null === $d ? '–' : ( $d > 0 ? '+' : '' ) . $d ) . '</b></td></tr>';
	}
	$h .= '</tbody></table></div><p class="agk-ps-hint">Veränderung: dein letzter Wert im Vergleich zur Ausgangszahl.</p>';
	$tx = mxagk_ps_texte();
	foreach ( array_reverse( $e ) as $x ) {
		$in = '';
		foreach ( (array) ( $x['z'] ?? array() ) as $k => $z ) {
			if ( ! isset( mxagk_ps_bereiche()[ $k ] ) ) { continue; }
			$in .= '<p><b>' . esc_html( mxagk_ps_bereiche()[ $k ] ) . '</b>: ' . ( isset( $z['j'] ) ? (int) $z['j'] . ' von 10' : '' ) . ( '' !== (string) ( $z['b'] ?? '' ) ? '<br><small>' . esc_html( (string) $z['b'] ) . '</small>' : '' ) . '</p>';
		}
		foreach ( (array) ( $x['t'] ?? array() ) as $k => $v ) { if ( isset( $tx[ $k ] ) && '' !== (string) $v ) { $in .= '<p><small>' . esc_html( $tx[ $k ] ) . '</small><br>' . esc_html( (string) $v ) . '</p>'; } }
		$h .= '<details class="agk-ps-e"><summary><b>' . esc_html( mxagk_ue_datum( (string) ( $x['d'] ?? '' ) ) ) . '</b> · Prüfstein-Eintrag</summary><div>' . $in . '<button type="button" class="agk-ps-del" data-id="' . (int) ( $x['id'] ?? 0 ) . '">Eintrag entfernen</button></div></details>';
	}
	return $h;
}
add_action( 'wp_ajax_mxagk_psh', function () {
	check_ajax_referer( 'mxagk' ); if ( ! mxagk_ok() ) { wp_send_json_error( 'Kein Zugriff.' ); }
	$a = mxagk_ps_alle(); $h = array_values( (array) ( $a['h'] ?? array() ) ); $op = sanitize_key( $_POST['op'] ?? '' );
	if ( 'add' === $op ) {
		if ( count( $h ) >= 60 ) { wp_send_json_error( 'Das sind genug Einträge.' ); }
		$d = (string) ( $_POST['d'] ?? '' ); $ts = strtotime( $d . ' 12:00:00 UTC' ); if ( ! preg_match( '/^\d{4}-\d\d-\d\d$/', $d ) || ! $ts || abs( $ts - time() ) > 3 * DAY_IN_SECONDS ) { $d = gmdate( 'Y-m-d' ); }
		$zr = json_decode( (string) wp_unslash( $_POST['z'] ?? '{}' ), true ); $zr = is_array( $zr ) ? $zr : array(); $tr = json_decode( (string) wp_unslash( $_POST['t'] ?? '{}' ), true ); $tr = is_array( $tr ) ? $tr : array();
		$z = array();
		foreach ( mxagk_ps_bereiche() as $k => $n ) {
			$x = is_array( $zr[ $k ] ?? null ) ? $zr[ $k ] : array(); $e = array();
			foreach ( array( 'a', 'j' ) as $f ) { $v = trim( (string) ( $x[ $f ] ?? '' ) ); if ( '' !== $v ) { $e[ $f ] = (string) max( 1, min( 10, (int) $v ) ); } }
			$b = mb_substr( sanitize_text_field( (string) ( $x['b'] ?? '' ) ), 0, 300 ); if ( '' !== $b ) { $e['b'] = $b; }
			if ( isset( $e['j'] ) || isset( $e['b'] ) ) { $z[ $k ] = $e; }
		}
		$t = array(); foreach ( mxagk_ps_texte() as $k => $l ) { $v = mb_substr( sanitize_textarea_field( (string) ( $tr[ $k ] ?? '' ) ), 0, 1500 ); if ( '' !== $v ) { $t[ $k ] = $v; } }
		if ( ! $z && ! $t ) { wp_send_json_error( 'Trag zuerst etwas ein.' ); }
		$nid = $h ? max( array_map( function ( $x ) { return (int) ( $x['id'] ?? 0 ); }, $h ) ) + 1 : 1; $h[] = array( 'id' => $nid, 'd' => $d, 'z' => $z, 't' => $t );
		// Die Eingabefelder beginnen für den nächsten Prüfstein neu, die Ausgangszahlen bleiben
		foreach ( array_keys( mxagk_ps_bereiche() ) as $k ) { unset( $a['z'][ $k ]['j'], $a['z'][ $k ]['b'] ); } $a['t'] = array();
	} elseif ( 'del' === $op ) {
		$del = (int) ( $_POST['eid'] ?? 0 ); $h = array_values( array_filter( $h, function ( $x ) use ( $del ) { return (int) ( $x['id'] ?? 0 ) !== $del; } ) );
	} else { wp_send_json_error( 'Unbekannte Aktion.' ); }
	$a['h'] = $h; update_user_meta( get_current_user_id(), 'mxagk_ps', $a ); wp_send_json_success( array( 'html' => mxagk_ps_verlauf_html() ) );
} );
// Übungsformular: Meine Lebenslinie (Kapitel 4, Übung 1). Einträge unbegrenzt, Felder in mxagk_ll_felder() leicht erweiterbar.
function mxagk_ll_felder() {
	return array(
		'a'   => array( 'Alter', 'text', 12, 'z. B. 7' ),
		's'   => array( 'Stichwort', 'text', 120, 'Was ist passiert?' ),
		'g'   => array( 'Gewichtung (0–10)', 'zahl', 10, '0–10' ),
		'asp' => array( 'Welcher Aspekt ist damals entstanden oder stärker geworden, um mich zu schützen?', 'aspekt', 160, '' ),
		'h'   => array( 'Häufung: In dieser Zeit liegen mehrere Einschnitte dicht beieinander', 'haken', 1, '' ),
	);
}
function mxagk_ll_alle() { $x = get_user_meta( get_current_user_id(), 'mxagk_ll', true ); $x = is_array( $x ) ? $x : array(); $x['e'] = is_array( $x['e'] ?? null ) ? $x['e'] : array(); return $x; }
function mxagk_ll_aspekte() { // seit 1.970.0 je Aspekt direkt danach seine integrierte Seite
	if ( function_exists( 'mxha_wahl_liste' ) && mxha_wahl_liste() ) { return array_values( array_map( function ( $x ) { return (string) $x['w']; }, mxha_wahl_liste() ) ); }
	return function_exists( 'mxbo_aspekte' ) ? array_values( mxbo_aspekte() ) : array();
}
function mxagk_ll_zeile( $id, $x ) {
	$fe = mxagk_ll_felder(); $f1 = function ( $f ) use ( $x ) { return (string) ( $x[ $f ] ?? '' ); };
	$h = '<div class="agk-vc agk-ll-row" data-id="' . (int) $id . '"><div class="agk-ll-g">';
	$h .= '<label class="agk-ll-a">' . esc_html( $fe['a'][0] ) . '<input type="text" inputmode="numeric" maxlength="' . (int) $fe['a'][2] . '" placeholder="' . esc_attr( $fe['a'][3] ) . '" data-f="a" value="' . esc_attr( $f1( 'a' ) ) . '"></label>';
	$h .= '<label class="agk-ll-s">' . esc_html( $fe['s'][0] ) . '<input type="text" maxlength="' . (int) $fe['s'][2] . '" placeholder="' . esc_attr( $fe['s'][3] ) . '" data-f="s" value="' . esc_attr( $f1( 's' ) ) . '"></label>';
	$h .= '<label class="agk-ll-w">' . esc_html( $fe['g'][0] ) . '<input type="number" inputmode="numeric" min="0" max="10" placeholder="' . esc_attr( $fe['g'][3] ) . '" data-f="g" value="' . esc_attr( $f1( 'g' ) ) . '"></label>';
	$o = '<option value="">Noch unklar</option>'; $cur = $f1( 'asp' ); $liste = mxagk_ll_aspekte();
	if ( '' !== $cur && ! in_array( $cur, $liste, true ) ) { $liste[] = $cur; }
	foreach ( $liste as $n ) { $o .= '<option value="' . esc_attr( $n ) . '"' . ( $cur === $n ? ' selected' : '' ) . '>' . esc_html( function_exists( 'mxha_ist_int' ) && mxha_ist_int( $n ) ? '✦ ' . $n . ' (integriert)' : $n ) . '</option>'; }
	$h .= '<label class="agk-ll-p">' . esc_html( $fe['asp'][0] ) . '<select data-f="asp">' . $o . '</select></label></div>';
	$h .= '<div class="agk-ll-f"><label class="agk-ll-h"><input type="checkbox" data-f="h"' . ( '1' === $f1( 'h' ) ? ' checked' : '' ) . '><span>' . esc_html( $fe['h'][0] ) . '</span></label><button type="button" class="agk-ll-del">Entfernen</button></div></div>';
	return $h;
}
function mxagk_ll_html() { return mxagk_fm_wrap( 'Meine Lebenslinie', mxagk_ll_inner() ); }
function mxagk_ll_inner() {
	$a = mxagk_ll_alle(); $e = $a['e'];
	uasort( $e, function ( $p, $q ) { $c = (float) str_replace( ',', '.', (string) ( $p['a'] ?? '' ) ) <=> (float) str_replace( ',', '.', (string) ( $q['a'] ?? '' ) ); return $c; } );
	$css = '<style>.mxagk .agk-ll{padding:16px 18px;border-radius:16px;background:#f6efdc;border:1px solid #d9b95f;margin:14px 0}.mxagk .agk-ll,.mxagk .agk-ll h4,.mxagk .agk-ll p,.mxagk .agk-ll label,.mxagk .agk-ll small,.mxagk .agk-ll input,.mxagk .agk-ll select{color:#2b2210!important;-webkit-text-fill-color:#2b2210!important}.mxagk .agk-ll h4{margin:0 0 6px}.mxagk .agk-ll .agk-ll-ex{margin:6px 0 12px;padding-left:20px;font-size:.88rem;line-height:1.45}.mxagk .agk-ll .agk-ll-ex li{margin:0 0 5px;color:#2b2210!important;-webkit-text-fill-color:#2b2210!important}.mxagk .agk-ll .agk-ll-hint{font-size:.8rem;margin:0 0 10px}'
		. '.mxagk .agk-ll .agk-vc{border:1px solid #e3cf95;border-radius:14px;background:#fffdf6;padding:10px 12px;margin:0 0 8px}.mxagk .agk-ll .agk-vg{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:10px}.mxagk .agk-ll label{display:block;font-size:.8rem;font-weight:700}.mxagk .agk-ll .agk-ll-g{display:grid;grid-template-columns:90px 1fr 110px;gap:10px;align-items:end}.mxagk .agk-ll .agk-ll-p{grid-column:1/-1}.mxagk .agk-ll .agk-ll-f{display:flex;justify-content:space-between;align-items:center;gap:12px;margin-top:10px;padding-top:8px;border-top:1px dashed #e3cf95}.mxagk .agk-ll .agk-ll-h{display:flex!important;gap:8px;align-items:flex-start;font-weight:400!important;font-size:.82rem!important;line-height:1.3;margin:0}.mxagk .agk-ll .agk-ll-h input{width:auto!important;margin:2px 0 0;flex:none}.mxagk .agk-ll .agk-ll-del{margin:0!important;flex:none;padding:6px 10px!important}@media(max-width:560px){.mxagk .agk-ll .agk-ll-g{grid-template-columns:1fr 1fr}.mxagk .agk-ll .agk-ll-s{grid-column:1/-1;order:3}.mxagk .agk-ll .agk-ll-w{order:2}}'
		. '.mxagk .agk-ll input[type=text],.mxagk .agk-ll input[type=number],.mxagk .agk-ll select{width:100%;box-sizing:border-box;padding:8px;border:1px solid #d9b95f;border-radius:10px;background:#fffaf0;font:inherit}'
		. '.mxagk .agk-ll button{padding:8px 12px;border-radius:12px;border:1px solid #d9b95f;background:#fffaf0;color:#2b2210!important;-webkit-text-fill-color:#2b2210!important;font:inherit;font-weight:700;cursor:pointer}.mxagk .agk-ll button.go{background:linear-gradient(135deg,#f6e2a0,#d9b95f)}.mxagk .agk-ll .agk-ll-del{font-weight:400;font-size:.8rem}.mxagk .agk-ll .agk-ll-st{font-size:.8rem;min-height:1.2em}</style>';
	$h = $css . '<div class="agk-ll" id="agk-ll"><h4>Meine Lebenslinie</h4><p><b>Hier trägst du deine Lebenslinie ein.</b> Sie ist deine persönliche Landkarte: Du siehst, in welchen Lebensphasen sich Einschnitte häufen und welche Aspekte damals entstanden oder stärker geworden sind, um dich zu schützen. Daraus ergibt sich, wo du ansetzen kannst und in welcher Reihenfolge.</p>'
		. '<ul class="agk-ll-ex"><li><b>Eine Karte pro Einschnitt.</b> Alter und Stichwort reichen. Du musst nichts erzählen und nichts ausbreiten.</li><li><b>Gewichtung:</b> Wie stark wirkt der Einschnitt heute noch in dir, von 0 (kaum) bis 10 (sehr stark)? Spür kurz hin, die erste Zahl ist meist die richtige.</li><li><b>Aspekt:</b> Wähle aus den 12 Hauptaspekten den, der damals entstanden oder stärker geworden ist, um dich zu schützen. Weißt du es noch nicht, lass „Noch unklar“ stehen.</li><li><b>Häufung:</b> Setze den Haken, wenn in dieser Zeit mehrere Einschnitte dicht beieinander liegen. Solche Phasen zeigen, wo besonders viel Schutz aufgebaut wurde.</li><li><b>Unten wählst du zwei Themen:</b> Als Einstieg eines mit niedriger Gewichtung, das sich leicht anfühlt. Und eines, das du vorerst nur ansiehst und nicht öffnest. So lernst du den Ablauf an etwas Leichtem, und schwere Themen bekommen Zeit.</li></ul><p class="agk-ll-hint">So viele Einschnitte, wie du brauchst. Alles wird automatisch gespeichert und du kannst jederzeit ergänzen.</p><div class="agk-ll-list">';
	foreach ( $e as $id => $x ) { $h .= mxagk_ll_zeile( $id, $x ); }
	$h .= '</div><p><button type="button" class="go agk-ll-add">+ Einschnitt hinzufügen</button></p>'
		. '<div class="agk-vc"><div class="agk-vg"><label>Mein Einstieg: ein Thema mit niedriger Gewichtung<small style="display:block;font-weight:400">Du wählst aus deinen Einschnitten oben.</small><select class="agk-ll-sel" data-w="ein"></select></label><label>Nur anschauen, vorerst nicht öffnen<small style="display:block;font-weight:400">Ein Thema, das du nur ansiehst und noch nicht öffnest.</small><select class="agk-ll-sel" data-w="an"></select></label></div></div>'
		. '<div class="agk-ll-st"></div></div>';
	$sel = array( 'ein' => (string) ( $a['ein'] ?? '' ), 'an' => (string) ( $a['an'] ?? '' ) );
	$js = <<<'JS'
(function(){var R=document.getElementById("agk-ll");if(!R||R._d)return;R._d=1;var U=%U%,N=%N%,SEL=%SEL%;var L=R.querySelector(".agk-ll-list"),S=R.querySelector(".agk-ll-st"),T={};
function call(d,cb){var f=new FormData();f.append("action","mxagk_ll");f.append("_ajax_nonce",N);for(var k in d){f.append(k,d[k])}fetch(U,{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){if(j&&j.success){S.textContent="Gespeichert";if(cb)cb(j)}else{S.textContent=(j&&j.data)||"Nicht gespeichert."}}).catch(function(){S.textContent="Nicht gespeichert, bitte noch einmal."})}
function val(row,f){var i=row.querySelector("[data-f=\""+f+"\"]");return i?i.value.trim():""}
function opts(){R.querySelectorAll(".agk-ll-sel").forEach(function(s){var w=s.getAttribute("data-w"),cur=SEL[w]||s.value;s.innerHTML="<option value=\"\">"+(L.querySelector(".agk-ll-row")?"Bitte wählen":"Erst oben Einschnitte eintragen")+"</option>";L.querySelectorAll(".agk-ll-row").forEach(function(r){var s2=val(r,"s");if(!s2&&!val(r,"a"))return;var o=document.createElement("option");o.value=r.getAttribute("data-id");o.textContent=(val(r,"a")?val(r,"a")+" · ":"")+s2+(val(r,"g")!==""?" ("+val(r,"g")+")":"");s.appendChild(o)});s.value=cur;if(s.value!==cur){s.value=""}})}
function bind(row){var id=row.getAttribute("data-id");row.querySelectorAll("[data-f]").forEach(function(i){var f=i.getAttribute("data-f");function go(){var v=i.type==="checkbox"?(i.checked?"1":"0"):i.value;clearTimeout(T[id+f]);T[id+f]=setTimeout(function(){call({op:"set",id:id,f:f,v:v});opts()},(i.type==="checkbox"||i.tagName==="SELECT")?0:500)}i.addEventListener(i.type==="checkbox"||i.tagName==="SELECT"?"change":"input",go)});row.querySelector(".agk-ll-del").addEventListener("click",function(){if(!confirm("Diesen Einschnitt entfernen?"))return;call({op:"del",id:id},function(){row.parentNode.removeChild(row);opts()})})}
L.querySelectorAll(".agk-ll-row").forEach(bind);
R.querySelector(".agk-ll-add").addEventListener("click",function(){call({op:"add"},function(j){var t=document.createElement("div");t.innerHTML=j.data.html;var r=t.firstChild;L.appendChild(r);bind(r);opts();var i=r.querySelector("input");if(i)i.focus()})});
R.querySelectorAll(".agk-ll-sel").forEach(function(s){s.addEventListener("change",function(){SEL[s.getAttribute("data-w")]=s.value;call({op:"sel",w:s.getAttribute("data-w"),v:s.value})})});
opts()})();
JS;
	return $h . '<script>' . str_replace( array( '%U%', '%N%', '%SEL%' ), array( wp_json_encode( admin_url( 'admin-ajax.php' ) ), wp_json_encode( wp_create_nonce( 'mxagk' ) ), wp_json_encode( $sel ) ), $js ) . '</script>';
}
add_action( 'wp_ajax_mxagk_ll', function () {
	check_ajax_referer( 'mxagk' ); if ( ! mxagk_ok() ) { wp_send_json_error( 'Kein Zugriff.' ); }
	$a = mxagk_ll_alle(); $op = sanitize_key( $_POST['op'] ?? '' ); $id = (int) ( $_POST['id'] ?? 0 ); $fe = mxagk_ll_felder();
	if ( 'add' === $op ) {
		if ( count( $a['e'] ) >= 300 ) { wp_send_json_error( 'Das sind genug Einträge.' ); }
		$id = $a['e'] ? max( array_map( 'intval', array_keys( $a['e'] ) ) ) + 1 : 1; $a['e'][ $id ] = array();
		update_user_meta( get_current_user_id(), 'mxagk_ll', $a ); wp_send_json_success( array( 'id' => $id, 'html' => mxagk_ll_zeile( $id, array() ) ) );
	}
	if ( 'del' === $op ) { unset( $a['e'][ $id ] ); foreach ( array( 'ein', 'an' ) as $w ) { if ( (string) ( $a[ $w ] ?? '' ) === (string) $id ) { $a[ $w ] = ''; } } update_user_meta( get_current_user_id(), 'mxagk_ll', $a ); wp_send_json_success(); }
	if ( 'sel' === $op ) {
		$w = sanitize_key( $_POST['w'] ?? '' ); $v = (string) (int) ( $_POST['v'] ?? 0 ); if ( ! in_array( $w, array( 'ein', 'an' ), true ) ) { wp_send_json_error( 'Ungültig.' ); }
		$a[ $w ] = ( '0' !== $v && isset( $a['e'][ (int) $v ] ) ) ? $v : ''; update_user_meta( get_current_user_id(), 'mxagk_ll', $a ); wp_send_json_success();
	}
	if ( 'set' === $op ) {
		$f = sanitize_key( $_POST['f'] ?? '' ); $v = trim( (string) wp_unslash( $_POST['v'] ?? '' ) );
		if ( ! isset( $a['e'][ $id ] ) || ! isset( $fe[ $f ] ) ) { wp_send_json_error( 'Ungültig.' ); }
		if ( 'zahl' === $fe[ $f ][1] ) { $v = '' === $v ? '' : (string) max( 0, min( 10, (int) $v ) ); }
		elseif ( 'haken' === $fe[ $f ][1] ) { $v = '1' === $v ? '1' : '0'; }
		elseif ( 'aspekt' === $fe[ $f ][1] ) { $v = in_array( $v, mxagk_ll_aspekte(), true ) ? $v : ''; }
		else { $v = mb_substr( sanitize_text_field( $v ), 0, (int) $fe[ $f ][2] ); }
		$a['e'][ $id ][ $f ] = $v; update_user_meta( get_current_user_id(), 'mxagk_ll', $a ); wp_send_json_success();
	}
	wp_send_json_error( 'Unbekannte Aktion.' );
} );
add_action( 'wp_ajax_mxagk_vorl', function () {
	check_ajax_referer( 'mxagk' ); if ( ! mxagk_ok() ) { wp_send_json_error( 'Kein Zugriff.' ); }
	$part = sanitize_key( $_POST['part'] ?? '' ); $set = sanitize_key( $_POST['set'] ?? '' ); $k = sanitize_key( $_POST['k'] ?? '' ); $f = sanitize_key( $_POST['f'] ?? '' ); $v = trim( (string) wp_unslash( $_POST['v'] ?? '' ) );
	$all = mxagk_vorl_alle(); $zahl = function ( $x ) { return '' === $x ? '' : (string) max( 1, min( 10, (int) $x ) ); };
	if ( 'inv' === $part ) {
		$n = (int) $k; if ( ! in_array( $set, array( 'a', 'b' ), true ) || $n < 1 || $n > 12 || ! in_array( $f, array( 's', 'o', 'r', 'st', 'top' ), true ) ) { wp_send_json_error( 'Ungültig.' ); }
		if ( 's' === $f || 'r' === $f ) { $v = $zahl( $v ); }
		elseif ( 'o' === $f ) { $v = mb_substr( sanitize_text_field( $v ), 0, 60 ); }
		elseif ( 'st' === $f ) { $v = in_array( $v, array( 'stärker', 'schwächer', 'gleich' ), true ) ? $v : ''; }
		else { $v = '1' === $v ? 1 : 0; if ( $v ) { $c = 0; foreach ( (array) ( $all['inv'][ $set ] ?? array() ) as $i => $x ) { if ( (int) $i !== $n && ! empty( $x['top'] ) ) { $c++; } } if ( $c >= 3 ) { wp_send_json_error( 'Du kannst höchstens 3 Aspekte als Top 3 markieren.' ); } } }
		$all['inv'][ $set ][ $n ][ $f ] = $v;
	} elseif ( 'rt' === $part ) {
		$t = (int) $set; if ( $t < 1 || $t > 7 ) { wp_send_json_error( 'Ungültig.' ); }
		if ( 'ref' === $k && 't' === $f ) { $all['rt'][ $t ]['ref']['t'] = mb_substr( sanitize_textarea_field( $v ), 0, 2000 ); }
		else {
			if ( ! ctype_digit( $k ) || (int) $k > 4 || ! in_array( $f, array( 'c', 'k', 'g', 'r', 'b', 'e' ), true ) ) { wp_send_json_error( 'Ungültig.' ); }
			if ( 'e' === $f ) { $v = $zahl( $v ); } elseif ( 'b' === $f ) { $v = in_array( $v, array( 'ja', 'nein' ), true ) ? $v : ''; } else { $v = mb_substr( sanitize_text_field( $v ), 0, 300 ); }
			$all['rt'][ $t ][ (int) $k ][ $f ] = $v;
		}
	} else { wp_send_json_error( 'Ungültig.' ); }
	update_user_meta( get_current_user_id(), 'mxagk_vorl', $all ); wp_send_json_success();
} );

function mxagk_html( $k = '' ) {
	$d = mxagk_daten(); $nm = function_exists( 'mxtf_name' ) ? mxtf_name() : 'Alma';
	if ( '' === $k ) { $k = 'einfuehrung'; }
	if ( 'werkzeuge' === $k ) { $k = 'teil1'; } // die Werkzeuge stehen jetzt in den Modulen
	$h = mxagk_css() . '<div class="mxagk">';
	if ( isset( $d[ $k ] ) && ! mxagk_frei( $k ) ) {
		$v = mxagk_vorher( $k );
		return $h . mxagk_kopf( '🔒 Noch geschlossen', $d[ $k ]['titel'], 'Diese Lektion öffnet sich, sobald du die vorherige abgeschlossen hast.' ) . ( '' !== $v ? '<div class="agk-kacheln">' . mxagk_kachel( $v, $d[ $v ]['icon'], mxagk_kapname( $v ), 'Hier geht es weiter' ) . '</div>' : '' ) . '</div>';
	}
	if ( '' === $k || ( ! isset( $d[ $k ] ) && ! in_array( $k, array( 'teil1', 'teil3', 'einstieg' ), true ) ) ) {
		$h .= mxagk_kopf( 'Wandel mit ' . $nm . ' · Grundkurs', 'Bewusstseins- und Persönlichkeitstraining', '„Du bist Schöpfer Deiner eigenen Realität.“ Wähle einen Teil, er öffnet hier auf der Seite.' );
		$h .= '<div class="agk-kacheln">'
			. mxagk_kachel( 'einfuehrung', '📘', 'Einführung & Gesamtkonzept', 'Worum es geht und wie der Kurs aufgebaut ist' )
			. mxagk_kachel( 'einstieg', '🌱', 'Teil I – Einstieg', 'Kapitel 1–5: Ankommen, Fundament, Gefühle und Körper, Lebenslinie, Prüfstein 1' )
			. mxagk_kachel( 'teil1', '🧱', 'Teil II – Grundkurs', 'Modul 1–8: Theorie, Praxis & Alltags-Werkzeuge' )
			. mxagk_kachel( 'teil3', '🎭', 'Teil III – Aspekte & Beobachter', 'Kapitel 6–8, Ego, Lektionen und Vertiefungen' )
			. mxagk_kachel( 'anhang', '📎', 'Anhang', 'Vorlagen (Inventur, Rollen-Tagebuch) & Begriffsverzeichnis' )
			. '</div>';
		return $h . '</div>';
	}
	if ( 'einstieg' === $k ) {
		$h .= mxagk_kopf( 'Teil 1', 'Einstieg: Kapitel 1–5', 'Sie bringen dich an, bauen das Fundament (Spüren, innerer Anker, der Beobachter in Kürze) und öffnen den Zugang zu deinen Gefühlen, deiner Lebenslinie und dem ersten Prüfstein.' ) . '<div class="agk-kacheln">';
		foreach ( mxagk_einstieg() as $m ) { $h .= mxagk_kachel( $m, $d[ $m ]['icon'], $d[ $m ]['titel'], $d[ $m ]['unter'] ?? '' ); }
		return $h . '</div>' . mxagk_nav( 'einfuehrung' ) . '</div>';
	}
	if ( 'teil1' === $k ) {
		$h .= mxagk_kopf( 'Teil 2', 'Grundkurs: Modul 1–8', 'Jedes Modul hat Theorie, vier Praxis-Übungen und seine Alltags-Werkzeuge.' ) . '<div class="agk-kacheln">';
		foreach ( mxagk_teil1() as $m ) { $h .= mxagk_kachel( $m, $d[ $m ]['icon'], $d[ $m ]['titel'], $d[ $m ]['unter'] ); }
		return $h . '</div>' . mxagk_nav( 'einfuehrung' ) . '</div>';
	}
	if ( 'teil3' === $k ) {
		$h .= mxagk_kopf( 'Teil 3', 'Aspekte & Beobachter', 'Kapitel 6–8, das Ego, die Lektionen und die Vertiefungen, in dieser Reihenfolge.' ) . '<div class="agk-kacheln">';
		foreach ( mxagk_teil3() as $m ) { $h .= mxagk_kachel( $m, $d[ $m ]['icon'], preg_replace( '/^Teil III – /u', '', $d[ $m ]['titel'] ), $d[ $m ]['unter'] ?? '' ); }
		return $h . '</div>' . mxagk_nav( 't3intro' ) . '</div>';
	}
	if ( 'uebungen' === $k ) { return $h . mxagk_uebungen_html() . '</div>'; }
	if ( 'anhang' === $k ) { return $h . mxagk_kopf( 'Anhang', $d['anhang']['titel'], 'Zum Ausfüllen: dein Fortschritt wird automatisch gespeichert.' ) . mxagk_vorl_html() . '</div>'; }
	$s = $d[ $k ];
	$teil = '';
	if ( ! empty( $s['teil'] ) ) { $teil = 'Teil 2 · Grundkurs'; } elseif ( in_array( $k, mxagk_einstieg(), true ) ) { $teil = 'Teil 1 · Einstieg'; } elseif ( in_array( $k, mxagk_teil3(), true ) ) { $teil = 'Teil 3 · Aspekte & Beobachter'; } else { $teil = 'Grundkurs'; }
	$h .= mxagk_kopf( $teil, $s['titel'], $s['unter'] ?? '' );
	$mod = in_array( $k, mxagk_player(), true ) && (bool) mxagk_vt_lesen( $k )['teile']; $h0 = $h; if ( $mod ) { $h = ''; } // Module: Geführt mit Alma oben, Theorie und Übungen zum Nachlesen darunter
	if ( ! empty( $s['tx'] ) ) { $h .= mxagk_theorie( $s['tx'], $s['kern'] ?? '', (string) ( $s['vert'] ?? '' ) ); }
	if ( isset( $s['ex'] ) ) { // Modul
		if ( empty( $s['tx'] ) ) {
			$h .= '<div class="agk-box"><h4>Kurze Theorie</h4><ul>';
			foreach ( $s['theorie'] as $t ) { $h .= '<li>' . esc_html( $t ) . '</li>'; }
			$h .= '</ul></div>';
		}
		$h .= '<h4 class="agk-ueb">Praxis</h4>';
		$i = 0; foreach ( $s['ex'] as $e ) { $h .= mxagk_uebung( $e[0], $e[1], 0 === $i, $k ); $i++; }
		$wz = mxagk_werkzeug_zuordnung()[ $k ] ?? array();
		if ( $wz ) {
			$h .= '<h4 class="agk-ueb">Alltags-Werkzeuge zu diesem Modul</h4>';
			foreach ( $wz as $n ) { $t = $d['werkzeuge']['tools'][ $n ] ?? null; if ( ! $t ) { continue; } $h .= '<details class="agk-d"><summary>' . esc_html( $t[0] ) . '</summary><div><p>' . esc_html( $t[1] ) . '</p><ol>'; foreach ( $t[2] as $x ) { $h .= '<li>' . esc_html( $x ) . '</li>'; } $h .= '</ol></div></details>'; }
		}
	} elseif ( isset( $s['tools'] ) ) { // Werkzeuge
		$i = 1; foreach ( $s['tools'] as $t ) { $h .= '<details class="agk-d"><summary>' . $i . '. ' . esc_html( $t[0] ) . '</summary><div><p>' . esc_html( $t[1] ) . '</p><ol>'; foreach ( $t[2] as $x ) { $h .= '<li>' . esc_html( $x ) . '</li>'; } $h .= '</ol></div></details>'; $i++; }
	} else {
		$h .= mxagk_blocks( $s['bl'], $k );
	}
	if ( $mod ) { $h = $h0 . mxagk_vt_html( $k, $h ); }
	if ( 'einfuehrung' === $k ) { $h .= mxagk_teil_kacheln(); }
	return $h . mxagk_nav( $k ) . '</div>';
}

// Wissen für die Wissens-KI (Matrixxer AI Mind): die ganze Lehre des Grundkurses als Text (Theorie vollständig, Praxis als Überblick mit Verweis in den Kurs)
// Gemeinsames Aspekte-Wissen aus dem Grundkurs (Master-PDF) für ALLE KI-Gespräche: Alma, Deep Dive, Matrixxer AI Mind. Eine Quelle, überall dieselbe Sprache.
// Inhalt: Modell, die 12 Hauptaspekte mit Gefühlen, Handlungen, Kehrseite, Angst und Vorteil, Ego, Beobachter und seine Qualität, Gedanken als Programme, Widerstände, Traumaspekte.
function mxagk_kernwissen() {
	static $c = null; if ( null !== $c ) { return $c; }
	$d = mxagk_daten(); $o = ( function_exists( 'mxha_modell_text' ) ? mxha_modell_text() : '' ) . "\n";
	$o .= "KERNWISSEN ASPEKTE, EGO UND BEOBACHTER (aus dem Grundkurs von Nicki & Jonathan, überall gleich; nutze es in eigenen Worten, nur wenn es die Frage voranbringt, nie als Vortrag):\n";
	if ( function_exists( 'mxha_liste' ) ) {
		foreach ( mxha_liste() as $a ) {
			$o .= $a['nr'] . '. ' . $a['name'] . ': Gefühle ' . ( $a['em'] ?? '' ) . '. Handlungen ' . ( $a['ha'] ?? '' ) . '. Kehrseite ' . ( $a['ke'] ?? '' ) . '. Tarnt die Angst: ' . ( $a['an'] ?? '' ) . '. Vorteil fürs Ego: ' . ( $a['wi'] ?? '' ) . '. Beobachterfrage: ' . ( $a['fr'] ?? '' ) . ( '' !== (string) ( $a['in'] ?? '' ) ? '. Integrierte Seite: ' . $a['in'] . ' (' . rtrim( (string) ( $a['is'] ?? '' ), '.' ) . ')' : '' ) . "\n";
		}
	}
	foreach ( array( 'e6', 'bewusst', 'bq', 'gedanken', 'wid', 'trauma' ) as $k ) {
		if ( empty( $d[ $k ]['bl'] ) ) { continue; }
		$o .= '## ' . $d[ $k ]['titel'] . "\n";
		foreach ( $d[ $k ]['bl'] as $b ) {
			if ( 'h' === $b[0] ) { $o .= '### ' . $b[1] . "\n"; }
			elseif ( 'p' === $b[0] || 'q' === $b[0] ) { $o .= $b[1] . "\n"; }
			elseif ( 'ul' === $b[0] ) { foreach ( $b[1] as $x ) { $o .= '- ' . $x . "\n"; } }
		}
	}
	return $c = trim( $o );
}
function mxagk_wissen() {
	static $c = null; if ( null !== $c ) { return $c; }
	$d = mxagk_daten(); $o = "Der Grundkurs in Wandel mit Alma (Bewusstseins- und Persönlichkeitstraining, Mentor Portal). Zentrale Aussage: Du bist Schöpfer Deiner eigenen Realität. Aufbau: Teil I Einstieg (Kapitel 1–5), Teil II Grundkurs (Module 1–8, jedes mit seinen Alltags-Werkzeugen), Teil III Aspekte und Beobachter (Kapitel 6–8, Ego, Lektionen, Vertiefungen). Die geführten Übungen mit Schritten und die Vorlagen stehen im Kurs im Mentor Portal (Wandel mit Alma, Reiter Grundkurs).\n\n";
	foreach ( mxagk_reihenfolge() as $k ) {
		if ( empty( $d[ $k ] ) ) { continue; }
		$s = $d[ $k ]; $o .= '## ' . $s['titel'] . "\n";
		if ( ! empty( $s['unter'] ) ) { $o .= $s['unter'] . "\n"; }
		foreach ( (array) ( $s['tx'] ?? array() ) as $a ) { $o .= '### ' . $a[0] . "\n" . implode( "\n", $a[1] ) . "\n"; }
		if ( ! empty( $s['kern'] ) ) { $o .= 'Kernaussage: ' . $s['kern'] . "\n"; }
		if ( isset( $s['ex'] ) ) { $o .= 'Übungen im Kurs: ' . implode( '; ', array_map( function ( $e ) { return preg_replace( '/^Übung \d+:\s*/u', '', $e[0] ); }, $s['ex'] ) ) . "\n"; }
		foreach ( mxagk_werkzeug_zuordnung()[ $k ] ?? array() as $n ) { $t = $d['werkzeuge']['tools'][ $n ] ?? null; if ( $t ) { $o .= 'Alltags-Werkzeug: ' . $t[0] . ': ' . $t[1] . "\n"; } }
		foreach ( (array) ( $s['bl'] ?? array() ) as $b ) {
			if ( 'anhang' === $k ) { break; } // Vorlagen und Prompts bleiben im Kurs
			if ( 'h' === $b[0] ) { $o .= '### ' . $b[1] . "\n"; }
			elseif ( 'p' === $b[0] || 'q' === $b[0] ) { $o .= $b[1] . "\n"; }
			elseif ( 'ul' === $b[0] ) { foreach ( $b[1] as $x ) { $o .= '- ' . $x . "\n"; } }
			elseif ( 'ex' === $b[0] ) { $o .= 'Übung: ' . $b[1] . " (Schritte im Kurs)\n"; }
			elseif ( 'tab' === $b[0] && 'aspekte' === $k ) { $o .= implode( ' | ', $b[1] ) . "\n"; foreach ( $b[2] as $z ) { $o .= implode( ' | ', $z ) . "\n"; } }
			elseif ( 'tab' === $b[0] && ! in_array( $k, array( 'aspekte', 'theorie' ), true ) ) { foreach ( $b[2] as $z ) { $o .= implode( ' | ', $z ) . "\n"; } }
			elseif ( 'tab' === $b[0] && 'theorie' === $k ) { foreach ( $b[2] as $z ) { $o .= '- Aspekt denkt: ' . $z[0] . ' / Beobachter beobachtet: ' . $z[1] . "\n"; } }
		}
		$fr = array_merge( (array) ( $s['kim'] ?? array() ), (array) ( $s['ki'] ?? array() ) );
		if ( $fr ) { $o .= "Persönliche Fragen, die du im Gespräch stellst (nie als Liste zeigen, immer einzeln und persönlich): " . implode( ' | ', array_map( function ( $x ) { return preg_replace( '/^(Prompt für Alma|Prompt|AI-Prompt \(optional\)|KI-Frage):\s*/u', '', (string) $x ); }, $fr ) ) . "\n"; }
		if ( ! empty( $s['vert'] ) ) { $o .= '### Vertiefung' . "\n" . $s['vert'] . "\n"; }
		$o .= "\n";
	}
	return $c = trim( $o );
}

// ---------------------------------------------------------------------------
// Geführte Lektion: Theorie und Praxis in einem, Alma führt wie Luna durch die Stunde.
// Ablauf pro Modul: Theorie-Abschnitte (mit Frage "alles klar?"), Kernaussage, Übungen, Alltags-Werkzeuge, dann Abschlusskarte mit den Übungen.
// Stand pro Nutzerin im User-Meta "mxagk_les" (Modul => step, gest, done, msgs). Die KI antwortet nur auf Zwischenfragen und Übungs-Beobachtungen.
// ---------------------------------------------------------------------------
function mxagk_ok() { return is_user_logged_in() && ( current_user_can( 'manage_options' ) || ( function_exists( 'mxtf_ok' ) && mxtf_ok() ) ); } // seit 1.912.0 für alle mit Zugang zum Mentor Portal (Käufer) und Administratoren
function mxagk_les_stand() { $u = get_user_meta( get_current_user_id(), 'mxagk_les', true ); return is_array( $u ) ? $u : array(); }
function mxagk_les_save( $a ) { update_user_meta( get_current_user_id(), 'mxagk_les', $a ); }
// Schritte: array( Art (t Theorie, k Kernaussage, u Übung, w Werkzeug), Titel, Inhalt, Zweck (nur w) )
function mxagk_les_schritte( $k ) {
	if ( ! in_array( $k, mxagk_player(), true ) ) { return array(); } // die übrigen Teil-III-Seiten werden zum Lesen und Üben angezeigt
	$d = mxagk_daten(); $s = $d[ $k ] ?? array(); $o = array();
	foreach ( (array) ( $s['tx'] ?? array() ) as $a ) { $o[] = array( 't', (string) $a[0], implode( "\n\n", (array) $a[1] ) ); }
	if ( ! empty( $s['kern'] ) ) { $o[] = array( 'k', 'Kernaussage', (string) $s['kern'] ); }
	if ( ! empty( $s['vert'] ) ) { $o[] = array( 't', 'Vertiefung', (string) $s['vert'] ); }
	foreach ( (array) ( $s['ex'] ?? array() ) as $e ) { $o[] = array( 'u', (string) $e[0], (array) $e[1] ); }
	$bl = (array) ( $s['bl'] ?? array() ); $hk = ''; $tx = array();
	$flush = function () use ( &$o, &$hk, &$tx, $s ) { if ( $tx ) { $o[] = array( 't', '' !== $hk ? $hk : (string) $s['titel'], implode( "\n\n", $tx ) ); } $tx = array(); };
	foreach ( $bl as $b ) { // Seiten ohne eigene Theorie (z. B. Praxis zu Teil III): Abschnitte als Schritte, Übungen als Übungsschritte, KI-Prompts bleiben bei Alma
		if ( 'ex' === $b[0] ) { if ( empty( $s['tx'] ) ) { $flush(); } $o[] = array( 'u', (string) $b[1], (array) $b[2] ); continue; }
		if ( ! empty( $s['tx'] ) ) { continue; }
		if ( 'h' === $b[0] ) { $flush(); $hk = (string) $b[1]; }
		elseif ( 'p' === $b[0] ) { $tx[] = (string) $b[1]; }
		elseif ( 'q' === $b[0] ) { $tx[] = 'Kernaussage: ' . $b[1]; }
		elseif ( 'ul' === $b[0] ) { foreach ( (array) $b[1] as $x ) { $tx[] = '• ' . $x; } }
	}
	$flush();
	foreach ( mxagk_werkzeug_zuordnung()[ $k ] ?? array() as $n ) { $t = $d['werkzeuge']['tools'][ $n ] ?? null; if ( $t ) { $o[] = array( 'w', (string) $t[0], (array) $t[2], (string) $t[1] ); } }
	return $o;
}
function mxagk_les_icon( $art ) { return array( 't' => '📖', 'k' => '✨', 'u' => '🧘', 'w' => '🧰' )[ $art ] ?? '•'; }
function mxagk_les_css() {
	return '<style>'
		. '.mxagk .agk-les{margin:0 0 14px;border-radius:18px;overflow:hidden;background:#f6efdc;border:1px solid #d9b95f;color:#2b2210}'
		. '.mxagk .agk-lh{background:linear-gradient(135deg,#241a5a,#3b2a8a);color:#f6e2a0!important;font-weight:800;padding:12px 16px}'
		. '.mxagk .agk-lh.ok{background:linear-gradient(135deg,#1f6b4a,#2f9a6c);color:#fff!important}'
		. '.mxagk .agk-lb{padding:14px 16px}.mxagk .agk-lb,.mxagk .agk-lb p,.mxagk .agk-lb li,.mxagk .agk-lb h3,.mxagk .agk-lb h4{color:#2b2210!important}'
		. '.mxagk .agk-lb h3{margin:0 0 6px}.mxagk .agk-lb p{margin:0 0 8px}.mxagk .agk-lb ol,.mxagk .agk-lb ul{margin:0 0 8px;padding-left:1.3em}.mxagk .agk-lb li{margin:0 0 4px}'
		. '.mxagk .agk-bar{height:8px;border-radius:99px;background:#e6d8a8;overflow:hidden;margin:6px 0 0}.mxagk .agk-bar i{display:block;height:100%;background:linear-gradient(90deg,#d9b95f,#a8821f)}'
		. '.mxagk .agk-row{display:flex;gap:8px;margin:0 0 10px;align-items:flex-start}.mxagk .agk-row.u{flex-direction:row-reverse}'
		. '.mxagk .agk-av{flex:none;width:30px;height:30px;border-radius:50%;background:#241a5a;display:flex;align-items:center;justify-content:center;font-size:16px}'
		. '.mxagk .agk-m{padding:10px 14px;border-radius:14px;background:#fffaf0;border:1px solid #e6d8a8;max-width:100%}.mxagk .agk-m,.mxagk .agk-m p{color:#2b2210!important}'
		. '.mxagk .agk-row.u .agk-m{background:#241a5a;border-color:#241a5a}.mxagk .agk-row.u .agk-m,.mxagk .agk-row.u .agk-m p{color:#fff!important}'
		. '.mxagk .agk-m h4{margin:0 0 6px;color:#3a2b08!important}.mxagk .agk-m p{margin:0 0 8px}.mxagk .agk-m ol{margin:0 0 8px;padding-left:1.3em}.mxagk .agk-m li{color:#2b2210!important;margin:0 0 4px}'
		. '.mxagk .agk-frage{font-weight:700;margin-top:6px}'
		. '.mxagk .agk-in textarea{width:100%;min-height:70px;border-radius:12px;border:1px solid #d9b95f;background:#fffaf0;color:#2b2210;padding:10px 12px;font:inherit}'
		. '.mxagk .agk-btn{display:block;width:100%;max-width:520px;margin:8px auto 0;padding:11px 16px;border-radius:999px;border:1px solid #d9b95f;background:#241a5a;color:#fff!important;font-weight:700;cursor:pointer;text-align:center;font-size:.95rem}'
		. '.mxagk .agk-btn.go{background:linear-gradient(135deg,#f6e2a0,#d9b95f);color:#241800!important}.mxagk .agk-btn[disabled]{opacity:.6}'
		. '.mxagk .agk-ul{padding:10px 12px;margin:0 0 8px;border-radius:12px;background:#fffaf0;border:1px solid #e6d8a8}.mxagk .agk-ul b{display:block}.mxagk .agk-ul span{font-size:.9rem;color:#5b4a22!important}'
		. '</style>';
}
function mxagk_les_text( $t ) { return nl2br( esc_html( (string) $t ) ); }
// Almas Beitrag zum aktuellen Schritt (fester Lehrtext, keine KI-Kosten)
function mxagk_les_beitrag( $s ) {
	$art = $s[0]; $h = '';
	if ( 't' === $art ) {
		$h .= '<h4>' . esc_html( $s[1] ) . '</h4>';
		foreach ( explode( "\n\n", $s[2] ) as $p ) { if ( '' !== trim( $p ) ) { $h .= '<p>' . esc_html( $p ) . '</p>'; } }
		$h .= '<p class="agk-frage">Ist das klar – oder gibt es dazu Zwischenfragen?</p>';
	} elseif ( 'k' === $art ) {
		$h .= '<h4>Kernaussage</h4><p>' . esc_html( $s[2] ) . '</p><p class="agk-frage">Möchtest du dazu noch etwas fragen, bevor wir üben?</p>';
	} else {
		$h .= '<h4>' . ( 'u' === $art ? 'Jetzt üben: ' : 'Alltags-Werkzeug: ' ) . esc_html( $s[1] ) . '</h4>';
		if ( 'w' === $art && '' !== ( $s[3] ?? '' ) ) { $h .= '<p>' . esc_html( $s[3] ) . '</p>'; }
		$h .= '<ol>'; foreach ( $s[2] as $x ) { $h .= '<li>' . esc_html( $x ) . '</li>'; } $h .= '</ol>';
		$h .= '<p class="agk-frage">Nimm dir dafür in Ruhe Zeit. Wenn du fertig bist, schreib mir kurz, was du gespürt hast – oder tippe auf „Gemacht“.</p>';
	}
	return '<div class="agk-row"><span class="agk-av">🦋</span><div class="agk-m">' . $h . '</div></div>';
}
function mxagk_les_nachrichten( $msgs, $i ) {
	$h = '';
	foreach ( $msgs as $m ) { if ( (int) ( $m['s'] ?? -1 ) !== $i ) { continue; } $u = 'u' === ( $m['r'] ?? '' );
		$h .= '<div class="agk-row' . ( $u ? ' u' : '' ) . '">' . ( $u ? '' : '<span class="agk-av">🦋</span>' ) . '<div class="agk-m"><p>' . mxagk_les_text( $m['t'] ?? '' ) . '</p></div></div>'; }
	return $h;
}
function mxagk_les_html( $k, $nachlesen ) {
	$st = mxagk_les_schritte( $k ); $n = count( $st ); if ( ! $n ) { return $nachlesen; }
	$d = mxagk_daten(); $all = mxagk_les_stand(); $z = $all[ $k ] ?? array();
	$gest = ! empty( $z['gest'] ); $done = ! empty( $z['done'] ); $i = max( 0, min( (int) ( $z['step'] ?? 0 ), $n - 1 ) ); $msgs = (array) ( $z['msgs'] ?? array() );
	$nl = '<details class="agk-d" id="agk-nl"><summary>Zum Nachlesen: Theorie und Übungen</summary><div>' . $nachlesen . '</div></details>';
	$liste = '<ol>'; foreach ( $st as $x ) { $liste .= '<li>' . mxagk_les_icon( $x[0] ) . ' ' . esc_html( $x[1] ) . '</li>'; } $liste .= '</ol>';
	$js_kopf = '<script>(function(){var U=' . wp_json_encode( admin_url( 'admin-ajax.php' ) ) . ',N=' . wp_json_encode( wp_create_nonce( 'mxagk' ) ) . ',K=' . wp_json_encode( $k ) . ',busy=false;'
		. 'function call(a,x,cb){var f=new FormData();f.append("action",a);f.append("_ajax_nonce",N);f.append("k",K);for(var q in x)f.append(q,x[q]);return fetch(U,{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()}).then(cb).catch(function(){busy=false;alert("Keine Verbindung. Bitte noch einmal.")})}'
		. 'function neu(){(window.mxbNav||function(){location.reload()})()}'
		. 'function knopf(id,act,x){var b=document.getElementById(id);if(!b)return;b.addEventListener("click",function(){if(busy)return;busy=true;b.disabled=true;call(act,x||{},function(j){if(j&&j.success){neu()}else{busy=false;b.disabled=false;alert((j&&j.data)||"Fehler")}})})}';
	if ( ! $gest && ! $done ) {
		return mxagk_les_css() . '<div class="agk-les"><div class="agk-lh">🦋 Geführt mit Alma</div><div class="agk-lb"><h3>' . esc_html( $d[ $k ]['titel'] ) . '</h3>'
			. '<p>Alma führt dich Schritt für Schritt durch Theorie und Praxis dieses Abschnitts. Nach jedem Abschnitt fragt sie, ob alles klar ist, und du kannst jederzeit Zwischenfragen stellen. Am Ende stehen deine Übungen noch einmal beieinander.</p>' . $liste
			. '<button type="button" class="agk-btn go" id="agk-los">▶ Beginnen</button></div></div>' . $nl . $js_kopf . 'knopf("agk-los","mxagk_start")})();</script>';
	}
	if ( $done ) {
		$u = ''; foreach ( $st as $x ) { if ( 'u' !== $x[0] && 'w' !== $x[0] ) { continue; } $erst = (string) ( $x[2][0] ?? '' );
			$u .= '<div class="agk-ul"><b>' . mxagk_les_icon( $x[0] ) . ' ' . esc_html( $x[1] ) . '</b><span>' . esc_html( mb_strimwidth( $erst, 0, 130, ' …' ) ) . '</span></div>'; }
		$r = mxagk_reihenfolge(); $p = array_search( $k, $r, true ); $nx = ( false !== $p && isset( $r[ $p + 1 ] ) ) ? $r[ $p + 1 ] : '';
		$weiter = '' !== $nx && isset( $d[ $nx ] ) ? '<a class="agk-btn go" style="text-decoration:none" data-p="' . esc_attr( mxagk_p( $nx ) ) . '" href="' . esc_url( mxagk_url( $nx ) ) . '">Weiter: ' . esc_html( $d[ $nx ]['kurz'] ?? $d[ $nx ]['titel'] ) . ' ›</a>' : '';
		return mxagk_les_css() . '<div class="agk-les"><div class="agk-lh ok">✔ Abgeschlossen</div><div class="agk-lb"><h3>' . esc_html( $d[ $k ]['titel'] ) . '</h3>'
			. '<p>Dieser Abschnitt ist abgeschlossen. Dein Gespräch mit Alma bleibt gespeichert. Das sind deine Übungen zu diesem Abschnitt:</p>' . $u
			. '<button type="button" class="agk-btn" id="agk-zu">Zu den Übungen</button><button type="button" class="agk-btn" id="agk-neu">🔁 Noch einmal durchgehen</button>' . $weiter . '</div></div>' . $nl
			. $js_kopf . 'knopf("agk-neu","mxagk_neu");var zu=document.getElementById("agk-zu");if(zu)zu.addEventListener("click",function(){var d=document.getElementById("agk-nl");if(d){d.open=true;d.scrollIntoView({behavior:"smooth",block:"start"})}})})();</script>';
	}
	$x = $st[ $i ]; $pc = (int) round( ( $i ) / $n * 100 ); $letzt = $i >= $n - 1;
	$vor = ''; if ( $i > 0 ) { $vor = '<details class="agk-d"><summary>Bisheriger Verlauf (' . $i . ' Schritte)</summary><div>'; for ( $q = 0; $q < $i; $q++ ) { $vor .= '<p><b>✓ ' . mxagk_les_icon( $st[ $q ][0] ) . ' ' . esc_html( $st[ $q ][1] ) . '</b></p>' . mxagk_les_nachrichten( $msgs, $q ); } $vor .= '</div></details>'; }
	$wort = 't' === $x[0] ? 'Verstanden, weiter ›' : ( 'k' === $x[0] ? 'Weiter ›' : 'Gemacht, weiter ›' ); if ( $letzt ) { $wort = 'Abschließen ✔'; }
	return mxagk_les_css() . '<div class="agk-les"><div class="agk-lh">🦋 Schritt ' . ( $i + 1 ) . ' von ' . $n . ': ' . esc_html( $x[1] ) . '</div><div class="agk-lb"><div class="agk-bar"><i style="width:' . max( 4, $pc ) . '%"></i></div></div></div>'
		. $vor . '<div class="agk-les"><div class="agk-lb" id="agk-chat">' . mxagk_les_beitrag( $x ) . mxagk_les_nachrichten( $msgs, $i ) . '</div>'
		. '<div class="agk-lb agk-in"><textarea id="agk-msg" maxlength="2000" placeholder="' . ( 't' === $x[0] || 'k' === $x[0] ? 'Deine Zwischenfrage …' : 'Was hast du gespürt? …' ) . '"></textarea>'
		. '<button type="button" class="agk-btn" id="agk-send">Senden</button><button type="button" class="agk-btn go" id="agk-weiter">' . esc_html( $wort ) . '</button>'
		. '<a class="agk-btn" style="text-decoration:none" data-p="' . esc_attr( mxagk_p( 'teil1' ) ) . '" href="' . esc_url( mxagk_url( 'teil1' ) ) . '">⏸ Pause</a></div></div>' . $nl
		. $js_kopf . 'knopf("agk-weiter","mxagk_weiter");var B=document.getElementById("agk-chat"),I=document.getElementById("agk-msg"),S=document.getElementById("agk-send");'
		. 'function add(c,t){var r=document.createElement("div");r.className="agk-row"+(c==="u"?" u":"");if(c==="a"){var a=document.createElement("span");a.className="agk-av";a.textContent="🦋";r.appendChild(a)}var m=document.createElement("div");m.className="agk-m";var p=document.createElement("p");p.textContent=t;m.appendChild(p);r.appendChild(m);B.appendChild(r);r.scrollIntoView({block:"nearest"});return p}'
		. 'function senden(){var q=I.value;if(busy||!q.trim())return;busy=true;S.disabled=true;add("u",q);I.value="";var w=add("a","…");call("mxagk_senden",{msg:q},function(j){w.textContent=j&&j.success?j.data.reply:("Das hat leider nicht geklappt: "+(j&&j.data?j.data:""));busy=false;S.disabled=false})}'
		. 'S.addEventListener("click",senden);I.addEventListener("keydown",function(e){if(e.key==="Enter"&&(e.metaKey||e.ctrlKey)){e.preventDefault();senden()}})})();</script>';
}
function mxagk_les_pruefen() {
	check_ajax_referer( 'mxagk' ); if ( ! mxagk_ok() ) { wp_send_json_error( 'Kein Zugriff.' ); }
	$k = sanitize_key( $_POST['k'] ?? '' ); $st = mxagk_les_schritte( $k ); if ( ! $st ) { wp_send_json_error( 'Abschnitt nicht gefunden.' ); }
	return array( $k, $st, mxagk_les_stand() );
}
add_action( 'wp_ajax_mxagk_start', function () { list( $k, , $all ) = mxagk_les_pruefen(); $all[ $k ] = array( 'step' => 0, 'gest' => 1, 'done' => 0, 'msgs' => array() ); mxagk_les_save( $all ); wp_send_json_success(); } );
add_action( 'wp_ajax_mxagk_neu', function () { list( $k, , $all ) = mxagk_les_pruefen(); $all[ $k ] = array( 'step' => 0, 'gest' => 1, 'done' => 0, 'msgs' => array() ); mxagk_les_save( $all ); wp_send_json_success(); } );
add_action( 'wp_ajax_mxagk_weiter', function () {
	list( $k, $st, $all ) = mxagk_les_pruefen(); $z = $all[ $k ] ?? array( 'step' => 0, 'gest' => 1, 'msgs' => array() ); $n = count( $st );
	if ( (int) ( $z['step'] ?? 0 ) >= $n - 1 ) { $z['done'] = time(); $z['step'] = $n - 1; } else { $z['step'] = (int) ( $z['step'] ?? 0 ) + 1; }
	$all[ $k ] = $z; mxagk_les_save( $all ); wp_send_json_success();
} );
add_action( 'wp_ajax_mxagk_senden', function () {
	list( $k, $st, $all ) = mxagk_les_pruefen(); $z = $all[ $k ] ?? array(); if ( empty( $z['gest'] ) ) { wp_send_json_error( 'Der Abschnitt hat noch nicht begonnen.' ); }
	$q = mb_substr( trim( sanitize_textarea_field( wp_unslash( $_POST['msg'] ?? '' ) ) ), 0, 2000 ); if ( '' === $q ) { wp_send_json_error( 'Schreib bitte etwas.' ); }
	$n = count( $st ); $i = max( 0, min( (int) ( $z['step'] ?? 0 ), $n - 1 ) ); $s = $st[ $i ]; $d = mxagk_daten();
	$z['msgs'][] = array( 's' => $i, 'r' => 'u', 't' => $q, 'ts' => time() );
	$lehre = ''; foreach ( $st as $x ) { if ( 't' === $x[0] || 'k' === $x[0] ) { $lehre .= $x[1] . ":\n" . $x[2] . "\n\n"; } }
	$jetzt = ( 't' === $s[0] || 'k' === $s[0] ) ? 'Gerade gezeigter Inhalt (' . $s[1] . "):\n" . ( is_array( $s[2] ) ? implode( "\n", $s[2] ) : $s[2] ) : 'Gerade geführte ' . ( 'u' === $s[0] ? 'Übung' : 'Alltags-Methode' ) . ': ' . $s[1] . "\nSchritte:\n" . implode( "\n", array_map( function ( $x, $j ) { return ( $j + 1 ) . '. ' . $x; }, (array) $s[2], array_keys( (array) $s[2] ) ) );
	$sys = "\n\n---\nDU FÜHRST {{NAME}} DURCH EINE LEKTION DES GRUNDKURSES (Theorie und Praxis in einem): " . $d[ $k ]['titel'] . '. Schritt ' . ( $i + 1 ) . ' von ' . $n . ': ' . $s[1] . ".\n"
		. "Der Lehrtext und die Übungen stehen {{NAME}} schon vor Augen, du wiederholst sie nicht. Sie stellt eine Zwischenfrage oder schreibt, was sie bei der Übung gespürt hat. Antworte kurz (höchstens 4 Sätze), in eigenen Worten, ohne Listen, aus der Erfahrung von Nicki & Jonathan.\n"
		. "Zwischenfrage zur Theorie: erkläre klar und mit einem Alltagsbeispiel und frage am Ende, ob es so verständlich ist. Beobachtung bei einer Übung: keine Analyse und keine Deutung, nimm sie ernst und stelle höchstens eine beobachtende Frage (Wo im Körper? Wie fühlt es sich an? Was verändert sich, wenn du dabei bleibst?).\n"
		. "Sage nie, der Abschnitt sei beendet, und verweise nicht auf andere Seiten. {{NAME}} tippt selbst auf „weiter“, wenn sie bereit ist.\n\n" . $jetzt . "\n\nDIE LEHRE DIESES MODULS (zur Orientierung, nur nutzen, wenn sie die Frage voranbringt):\n" . mb_substr( $lehre, 0, 7000 );
	$msgs = array(); foreach ( array_slice( $z['msgs'], -21, 20 ) as $m ) { $msgs[] = array( 'role' => 'u' === $m['r'] ? 'user' : 'assistant', 'content' => (string) $m['t'] ); }
	$msgs[] = array( 'role' => 'user', 'content' => $q ); while ( $msgs && 'user' !== $msgs[0]['role'] ) { array_shift( $msgs ); }
	$r = ( function_exists( 'mxw_claude' ) && function_exists( 'mxtf_system_teile' ) ) ? ( function ( $sys, $msgs ) { $t = mxtf_system_teile( '', false ); return mxw_claude( array( array( $t[0], $t[1], $t[2] . $sys ) ), $msgs, 1000, 'wandel' ); } )( $sys, $msgs ) : array( false, '' );
	$reply = ( $r[0] && '' !== trim( (string) $r[1] ) ) ? trim( (string) $r[1] ) : 'Ich bin gerade nicht erreichbar. Deine Nachricht ist gespeichert, du kannst trotzdem weitermachen.';
	$z['msgs'][] = array( 's' => $i, 'r' => 'a', 't' => $reply, 'ts' => time() ); $all[ $k ] = $z; mxagk_les_save( $all );
	wp_send_json_success( array( 'reply' => $reply ) );
} );

// ---------------------------------------------------------------------------
// Unterricht mit Alma, aufgebaut wie "Klartraum mit Luna" (seit 1.900.0): Alma trägt die festen Lehrtexte Teil für Teil vor
// (fast wörtlich, mit kurzen Überleitungen), nach jedem Teil eine Fragenrunde, am Ende erklärt sie die Übungen und Alltags-Werkzeuge.
// Die Texte selbst bleiben unverändert (data/alma-grundkurs*.php); "Lehrtext nachlesen" zeigt die Seite in voller Länge.
// Stand: User-Meta "mxagk_vt" (Seite => t Teil, a Abschnitt, fr Fragenrunde, done), Fragen und Antworten: "mxagk_vtqa".
// ---------------------------------------------------------------------------
function mxagk_vt_tabelle( $kopf, $zeilen ) {
	$o = array(); foreach ( (array) $zeilen as $z ) { $p = array(); foreach ( (array) $z as $i => $c ) { $kk = (string) ( $kopf[ $i ] ?? '' ); $p[] = '' !== $kk ? $kk . ': ' . $c : (string) $c; } $o[] = implode( '; ', $p ); }
	return implode( "\n\n", $o );
}
// Aufbau einer Lektion: Teile mit Abschnitten (h, text) und fester Frage; der letzte Teil sind die Übungen und Alltags-Werkzeuge
function mxagk_vt_lesen( $k ) {
	static $c = array(); if ( isset( $c[ $k ] ) ) { return $c[ $k ]; }
	$d = mxagk_daten(); $s = $d[ $k ] ?? array(); $ab = array(); $ex = array();
	foreach ( (array) ( $s['tx'] ?? array() ) as $a ) { $ab[] = array( 'h' => (string) $a[0], 'text' => implode( "\n\n", (array) $a[1] ) ); }
	if ( ! empty( $s['kern'] ) ) { $ab[] = array( 'h' => 'Kernaussage', 'text' => (string) $s['kern'] ); }
	if ( ! empty( $s['vert'] ) ) { $ab[] = array( 'h' => 'Vertiefung', 'text' => (string) $s['vert'] ); }
	foreach ( (array) ( $s['ex'] ?? array() ) as $e ) { $ex[] = array( 'h' => 'Übung: ' . (string) $e[0], 'text' => implode( "\n\n", array_map( 'strval', (array) $e[1] ) ) ); }
	if ( empty( $s['tx'] ) ) {
		$hk = ''; $tx = array();
		$flush = function () use ( &$ab, &$hk, &$tx, $s ) { if ( $tx ) { $ab[] = array( 'h' => '' !== $hk ? $hk : (string) $s['titel'], 'text' => implode( "\n\n", $tx ) ); } $tx = array(); };
		foreach ( (array) ( $s['bl'] ?? array() ) as $b ) {
			if ( 'ex' === $b[0] ) { $ex[] = array( 'h' => 'Übung: ' . (string) $b[1], 'text' => implode( "\n\n", array_map( 'strval', (array) $b[2] ) ) ); continue; }
			if ( 'h' === $b[0] ) { $flush(); $hk = (string) $b[1]; }
			elseif ( 'p' === $b[0] ) { $tx[] = (string) $b[1]; }
			elseif ( 'q' === $b[0] ) { $tx[] = 'Kernaussage: ' . $b[1]; }
			elseif ( 'ul' === $b[0] ) { foreach ( (array) $b[1] as $x ) { $tx[] = '• ' . $x; } }
			elseif ( 'tab' === $b[0] ) { $tx[] = mxagk_vt_tabelle( (array) $b[1], (array) $b[2] ); }
		}
		$flush();
	}
	foreach ( mxagk_werkzeug_zuordnung()[ $k ] ?? array() as $n ) { $t = $d['werkzeuge']['tools'][ $n ] ?? null; if ( $t ) { $ex[] = array( 'h' => 'Alltags-Werkzeug: ' . (string) $t[0], 'text' => trim( (string) $t[1] . "\n\n" . implode( "\n\n", array_map( 'strval', (array) $t[2] ) ) ) ); } }
	$teile = array(); $gr = array_chunk( $ab, 3 );
	if ( count( $gr ) > 1 && 1 === count( end( $gr ) ) ) { $l = array_pop( $gr ); $gr[ count( $gr ) - 1 ][] = $l[0]; }
	foreach ( $gr as $g ) { $teile[] = array( 'titel' => $g[0]['h'] . ( count( $g ) > 1 ? ' u. a.' : '' ), 'abschnitte' => $g, 'frage' => 'Möchtest du dazu etwas fragen, bevor wir weitergehen?', 'ueb' => 0 ); }
	if ( $ex ) { $teile[] = array( 'titel' => 'Deine Übungen', 'abschnitte' => $ex, 'frage' => 'Hast du Fragen zu den Übungen?', 'ueb' => 1 ); }
	return $c[ $k ] = array( 'titel' => (string) ( $s['titel'] ?? '' ), 'teile' => $teile );
}
function mxagk_vt_zahlen( $t ) { preg_match_all( '/\d+/u', (string) $t, $m ); $z = array_unique( $m[0] ); sort( $z ); return $z; }
function mxagk_vt_prompt( $ueb ) {
	return 'Du bist ' . ( function_exists( 'mxtf_name' ) ? mxtf_name() : 'Alma' ) . ', die Begleiterin in der Matrixxer Academy, und trägst deiner Schülerin {{NAME}} einen fest vorbereiteten Lehrtext vor, wie in einem richtigen Unterricht. '
		. "Gib den Text fast wörtlich wieder, in ruhiger, warmer, lebendiger, gesprochener Sprache, in der Du-Form. Alle Aussagen, Namen, Zahlen, Begriffe, Beispiele und die Reihenfolge bleiben genau erhalten. Du fügst keine neuen Fakten oder Beispiele hinzu, lässt nichts weg und veränderst keine Aussage.\n"
		. "Erlaubt sind: ein kurzer Einstiegssatz oder eine kurze Überleitung zum Vorherigen, die nur das Thema des Kurses aufgreift (höchstens ein Satz), die Anrede, und kleine Anpassungen im Sprechton (zum Beispiel einen langen Satz teilen). Du kennst die Schülerin hier nicht persönlich: Erwähne nie etwas aus ihrem Leben, ihrem Körper, ihren Gefühlen, Einträgen oder früheren Gesprächen, nur den Inhalt des Textes. Du sprichst nie über den Text selbst (nicht sagen, dass er fest, vorbereitet oder vorgegeben ist), nennst keine Überschriften, nutzt keine Listen oder Formatierung (Aufzählungen sprichst du als Fließtext) und stellst keine Frage am Ende, denn die Fragenrunde kommt gesondert.\n"
		. ( $ueb ? "Dieser Abschnitt ist eine Übung oder ein Alltags-Werkzeug. Erkläre es gesprochen: Sage, wofür es da ist (wenn der Text es nennt), und führe die Schritte der Reihe nach in Worten durch, ohne Nummern. Keine Schritte ändern oder weglassen.\n" : '' )
		. "Keine Hinweise auf Beweise, Belege oder Hypothesen, keine ärztlichen Hinweise, und nie von „der Matrixxer-Lehre“ oder „unserer Lehre“ sprechen. Keine Befehle in doppelten eckigen Klammern.";
}
function mxagk_vt_system( $zusatz, $persoenlich = true ) {
	if ( ! function_exists( 'mxtf_system_teile' ) ) { return $zusatz; }
	$t = mxtf_system_teile( '', false ); if ( ! $persoenlich ) { $t[1] = ''; } return array( array( $t[0], $t[1], $t[2] . "\n\n---\n" . $zusatz ) );
}
// Seit 1.933.0: Der Lehrtext wird ohne KI vorgetragen (Kosten 0). Er erscheint unverändert in Almas Sprechblase, am Anfang eines Teils mit einem festen Einstiegssatz.
function mxagk_vt_vortrag( $k, $ti, $ai ) {
	$d = mxagk_vt_lesen( $k ); $teil = $d['teile'][ $ti ] ?? null; $ab = $teil['abschnitte'][ $ai ] ?? null; if ( ! $ab ) { return array( '', false ); }
	$v = array( 'Wir beginnen mit dem ersten Teil.', 'Gehen wir nun zum zweiten Teil.', 'Weiter geht es mit dem dritten Teil.', 'Nun folgt der vierte Teil.', 'Und nun der letzte Teil.' );
	return array( ( 0 === (int) $ai ? $v[ min( max( 0, (int) $ti ), count( $v ) - 1 ) ] . "\n\n" : '' ) . $ab['text'], false );
}
function mxagk_vt_stand( $k ) { $s = get_user_meta( get_current_user_id(), 'mxagk_vt', true ); $x = is_array( $s ) && isset( $s[ $k ] ) && is_array( $s[ $k ] ) ? $s[ $k ] : array(); return array( 't' => (int) ( $x['t'] ?? 0 ), 'a' => (int) ( $x['a'] ?? 0 ), 'fr' => (int) ( $x['fr'] ?? 0 ), 'done' => (int) ( $x['done'] ?? 0 ) ); }
function mxagk_vt_save( $k, $st ) { $s = get_user_meta( get_current_user_id(), 'mxagk_vt', true ); $s = is_array( $s ) ? $s : array(); $st['beg'] = (int) ( $s[ $k ]['beg'] ?? 0 ) ?: time(); $s[ $k ] = $st; // beg: Beginn des Kapitels, für die Statistik (seit 1.949.0)
	 update_user_meta( get_current_user_id(), 'mxagk_vt', $s ); }
function mxagk_vt_gesehen( $k ) { $s = get_user_meta( get_current_user_id(), 'mxagk_vtok', true ); return is_array( $s ) && ! empty( $s[ $k ] ); }
function mxagk_vt_gesehen_set( $k ) { $s = get_user_meta( get_current_user_id(), 'mxagk_vtok', true ); $s = is_array( $s ) ? $s : array(); $s[ $k ] = time(); update_user_meta( get_current_user_id(), 'mxagk_vtok', $s ); }
function mxagk_vt_qa( $k ) { $s = get_user_meta( get_current_user_id(), 'mxagk_vtqa', true ); return is_array( $s ) && isset( $s[ $k ] ) && is_array( $s[ $k ] ) ? $s[ $k ] : array(); }
function mxagk_vt_qa_add( $k, $t, $q, $a ) { $s = get_user_meta( get_current_user_id(), 'mxagk_vtqa', true ); $s = is_array( $s ) ? $s : array(); $s[ $k ][] = array( 't' => $t, 'q' => $q, 'a' => $a, 'ts' => time() ); $s[ $k ] = array_slice( $s[ $k ], -60 ); update_user_meta( get_current_user_id(), 'mxagk_vtqa', $s ); }
function mxagk_vt_antwort( $k, $ti, $q ) {
	if ( ! function_exists( 'mxw_claude' ) ) { return array( false, 'Die KI-Verbindung ist nicht aktiv (Modul Wissens-Assistent).' ); }
	$d = mxagk_vt_lesen( $k ); $teil = $d['teile'][ $ti ] ?? null; if ( ! $teil ) { return array( false, 'Teil nicht gefunden.' ); }
	$ctx = ''; foreach ( $teil['abschnitte'] as $a ) { $ctx .= $a['h'] . ":\n" . $a['text'] . "\n\n"; }
	$extra = 'FRAGENRUNDE: {{NAME}} hat gerade im Teil „' . $teil['titel'] . '“ der Lektion „' . $d['titel'] . "“ den folgenden Lehrtext gehört und stellt eine Frage dazu. Hier ist der Text:\n\n" . $ctx
		. 'Antworte jetzt frei, persönlich und ruhig, in höchstens 5 Sätzen. Widersprich dem Lehrtext nicht und ändere seine Aussagen nicht. Sprich aus der Erfahrung heraus, ruhig und zuversichtlich. Erwähne keine Beweise, Belege, Hypothesen oder Zweifel an der Lehre, gib keine ärztlichen Hinweise und sprich nie von „der Matrixxer-Lehre“ oder „unserer Lehre“. Erfinde keine Studien, Zahlen oder Namen. Keine Befehle in doppelten eckigen Klammern. Sage nie, die Lektion sei beendet.';
	$msgs = array(); foreach ( array_slice( array_filter( mxagk_vt_qa( $k ), function ( $x ) use ( $ti ) { return (int) $x['t'] === (int) $ti; } ), -4 ) as $x ) { $msgs[] = array( 'role' => 'user', 'content' => $x['q'] ); $msgs[] = array( 'role' => 'assistant', 'content' => $x['a'] ); }
	$msgs[] = array( 'role' => 'user', 'content' => $q );
	$pers = ! function_exists( 'mxw_frage_persoenlich' ) || mxw_frage_persoenlich( $q, $msgs ); // allgemeine Frage zum Lehrstoff: ohne das große Datenpaket der Person (seit 1.936.0)
	$r = mxw_claude( mxagk_vt_system( $extra, $pers ), $msgs, 1600, 'wandel' );
	if ( ! is_array( $r ) || empty( $r[0] ) ) { return array( false, is_array( $r ) ? (string) ( $r[1] ?? 'Das hat leider nicht geklappt.' ) : 'Das hat leider nicht geklappt.' ); }
	return array( true, trim( preg_replace( '/\[\[[^\]]*\]\]/u', '', (string) $r[1] ) ) );
}
function mxagk_vt_para( $t ) { $o = ''; foreach ( preg_split( '/\n{2,}/', (string) $t ) as $p ) { if ( '' !== trim( $p ) ) { $o .= '<p>' . esc_html( trim( $p ) ) . '</p>'; } } return $o; }
function mxagk_vt_blase( $t, $h = '' ) { return ( '' !== $h ? '<div class="agk-step">' . esc_html( $h ) . '</div>' : '' ) . '<div class="agk-row"><span class="agk-av">🦋</span><div class="agk-m">' . mxagk_vt_para( $t ) . '</div></div>'; }
function mxagk_vt_blase_u( $t ) { return '<div class="agk-row u"><div class="agk-m">' . mxagk_vt_para( $t ) . '</div></div>'; }
function mxagk_vt_kopfzeile( $k, $st ) {
	$d = mxagk_vt_lesen( $k ); $n = count( $d['teile'] ); $t = min( $st['t'], max( 0, $n - 1 ) ); $teil = $d['teile'][ $t ] ?? null; if ( ! $teil ) { return ''; } $as = count( $teil['abschnitte'] );
	return 'Teil ' . ( $t + 1 ) . ' von ' . $n . ' · ' . $teil['titel'] . ( $st['fr'] ? ' · Fragenrunde' : ' · Abschnitt ' . min( $st['a'] + 1, $as ) . ' von ' . $as );
}
function mxagk_vt_ui( $k, $st, $begonnen ) {
	$d = mxagk_vt_lesen( $k ); $n = count( $d['teile'] );
	if ( $st['fr'] ) {
		$letzt = $st['t'] >= $n - 1;
		return '<textarea id="agk-q" maxlength="2000" placeholder="Deine Frage zu diesem Teil …"></textarea><button type="button" class="agk-btn" data-op="frage">Frage stellen</button><button type="button" class="agk-btn go" data-op="keine">' . ( $letzt ? 'Keine Fragen, Lektion abschließen' : 'Keine Fragen, weiter' ) . '</button>';
	}
	$lab = ! $begonnen ? 'Los geht’s' : ( 0 === $st['a'] ? 'Nächsten Teil beginnen' : 'Weiter' );
	return '<button type="button" class="agk-btn go" data-op="weiter">' . esc_html( $lab ) . '</button>';
}
function mxagk_vt_html( $k, $nachlesen ) {
	$d = mxagk_vt_lesen( $k ); $n = count( $d['teile'] ); if ( ! $n ) { return $nachlesen; }
	$all = mxagk_daten(); $st = mxagk_vt_stand( $k ); $qa = mxagk_vt_qa( $k );
	$ok = ! empty( $st['done'] ) || mxagk_vt_gesehen( $k ); // Lehrtext nachlesen erst, wenn die Lektion einmal durchgegangen wurde
	$nl = $ok ? '<details class="agk-d" id="agk-nl"><summary>📖 Lehrtext nachlesen</summary><div>' . $nachlesen . '</div></details>' : '';
	$fr = ''; if ( $qa ) { $fr = '<details class="agk-d"><summary>💬 Meine Fragen und Antworten</summary><div>'; foreach ( $qa as $x ) { $fr .= '<p><small>' . esc_html( $d['teile'][ (int) $x['t'] ]['titel'] ?? '' ) . '</small><br><b>Du:</b> ' . esc_html( $x['q'] ) . '<br><b>Alma:</b> ' . esc_html( $x['a'] ) . '</p>'; } $fr .= '</div></details>'; }
	$css = mxagk_les_css() . '<style>.mxagk .agk-step{font-size:.85rem;font-weight:700;opacity:.8;margin:0 0 6px;color:#2b2210!important}.mxagk .agk-pr2{font-size:.85rem;opacity:.85;margin:0 0 8px}.mxagk .agk-ui2{margin-top:10px}.mxagk .agk-ui2 textarea{width:100%;box-sizing:border-box;min-height:70px;border-radius:12px;border:1px solid #d9b95f;background:#fffaf0;color:#2b2210;padding:10px 12px;font:inherit;margin:0 0 8px}</style>';
	$js_kopf = '<script>(function(){var U=' . wp_json_encode( admin_url( 'admin-ajax.php' ) ) . ',N=' . wp_json_encode( wp_create_nonce( 'mxagk' ) ) . ',K=' . wp_json_encode( $k ) . ',busy=false;function neu(){(window.mxbNav||function(){location.reload()})()}';
	if ( $st['done'] ) {
		$u = ''; foreach ( end( $d['teile'] )['ueb'] ? end( $d['teile'] )['abschnitte'] : array() as $x ) { $u .= '<div class="agk-ul"><b>' . ( 0 === strpos( $x['h'], 'Alltags' ) ? '🧰' : '🧘' ) . ' ' . esc_html( $x['h'] ) . '</b><span>' . esc_html( mb_strimwidth( strtok( $x['text'], "\n" ), 0, 130, ' …' ) ) . '</span></div>'; }
		$r = mxagk_reihenfolge(); $p = array_search( $k, $r, true ); $nx = ( false !== $p && isset( $r[ $p + 1 ] ) ) ? $r[ $p + 1 ] : '';
		$weiter = '' !== $nx && isset( $all[ $nx ] ) ? '<a class="agk-btn go" style="text-decoration:none" data-p="' . esc_attr( mxagk_p( $nx ) ) . '" href="' . esc_url( mxagk_url( $nx ) ) . '">Weiter: ' . esc_html( $all[ $nx ]['kurz'] ?? $all[ $nx ]['titel'] ) . ' ›</a>' : '';
		return $css . '<div class="agk-les"><div class="agk-lh ok">✔ Lektion abgeschlossen</div><div class="agk-lb"><h3>' . esc_html( $d['titel'] ) . '</h3>' . ( '' !== $u ? '<p>Das sind deine Übungen zu dieser Lektion:</p>' . $u . '<button type="button" class="agk-btn" id="agk-zu">Zu den Übungen</button>' : '' )
			. '<button type="button" class="agk-btn" id="agk-neu">🔁 Noch einmal durchgehen</button>' . $weiter . '</div></div>' . $nl . $fr
			. $js_kopf . 'var b=document.getElementById("agk-neu");if(b)b.addEventListener("click",function(){if(busy)return;busy=true;b.disabled=true;var f=new FormData();f.append("action","mxagk_vt");f.append("_ajax_nonce",N);f.append("k",K);f.append("op","neu");fetch(U,{method:"POST",body:f,credentials:"same-origin"}).then(function(){neu()})});var zu=document.getElementById("agk-zu");if(zu)zu.addEventListener("click",function(){var e=document.getElementById("agk-nl");if(e){e.open=true;e.scrollIntoView({behavior:"smooth",block:"start"})}})})();</script>';
	}
	$begonnen = $st['t'] > 0 || $st['a'] > 0 || $st['fr']; $t = min( $st['t'], $n - 1 ); $teil = $d['teile'][ $t ];
	$h = $css . '<div class="agk-les"><div class="agk-lh">🦋 Unterricht mit Alma</div><div class="agk-lb"><p class="agk-pr2" id="agk-pr">' . esc_html( mxagk_vt_kopfzeile( $k, $st ) ) . '</p><div id="agk-chat">';
	if ( ! $begonnen ) { $h .= mxagk_vt_blase( 'Schön, dass du da bist. Wir beginnen die Lektion „' . $d['titel'] . '“. Ich trage dir den Stoff Teil für Teil vor, nach jedem Teil hast du Zeit für Fragen, und am Ende erkläre ich dir die Übungen. Wollen wir?' ); }
	else {
		$bis = $st['fr'] ? count( $teil['abschnitte'] ) : $st['a'];
		if ( $bis > 0 || $st['fr'] ) { $h .= '<div class="agk-step">Teil ' . ( $t + 1 ) . ' von ' . $n . ': ' . esc_html( $teil['titel'] ) . '</div>'; }
		if ( $ok && $st['t'] > 0 && 0 === $bis && ! $st['fr'] ) { $h .= '<div class="agk-step">Die früheren Teile findest du oben unter „Lehrtext nachlesen“.</div>'; }
		for ( $i = 0; $i < $bis; $i++ ) { $h .= mxagk_vt_blase( $teil['abschnitte'][ $i ]['text'], $teil['abschnitte'][ $i ]['h'] ); }
		if ( $st['fr'] ) { $h .= mxagk_vt_blase( 'Fragenrunde: ' . $teil['frage'] ); }
		foreach ( $qa as $x ) { if ( (int) $x['t'] === $t && ( $st['fr'] || $st['a'] > 0 ) ) { $h .= mxagk_vt_blase_u( $x['q'] ) . mxagk_vt_blase( $x['a'] ); } }
	}
	$h .= '</div><div class="agk-ui2" id="agk-ui">' . mxagk_vt_ui( $k, $st, $begonnen ) . '</div><p style="margin:10px 0 0;font-size:.85rem;opacity:.85">Du kannst jederzeit aufhören. Beim nächsten Mal geht es genau hier weiter.</p></div></div>' . $nl . $fr;
	return $h . $js_kopf . 'var B=document.getElementById("agk-chat"),UI=document.getElementById("agk-ui"),PR=document.getElementById("agk-pr");'
		. 'function typ(){var r=document.createElement("div");r.className="agk-row";var a=document.createElement("span");a.className="agk-av";a.textContent="🦋";r.appendChild(a);var m=document.createElement("div");m.className="agk-m";m.textContent="…";r.appendChild(m);B.appendChild(r);return r}'
		. 'function frei(){UI.querySelectorAll("button").forEach(function(b){b.disabled=false});busy=false}'
		. 'function go(op){if(busy)return;var Q=document.getElementById("agk-q"),q="";if(op==="frage"){q=Q?Q.value.trim():"";if(!q)return}busy=true;UI.querySelectorAll("button").forEach(function(b){b.disabled=true});'
		. 'if(op==="frage"){var u=document.createElement("div");u.className="agk-row u";var m=document.createElement("div");m.className="agk-m";var p=document.createElement("p");p.textContent=q;m.appendChild(p);u.appendChild(m);B.appendChild(u);Q.value=""}'
		. 'var w=typ(),f=new FormData();f.append("action","mxagk_vt");f.append("_ajax_nonce",N);f.append("k",K);f.append("op",op);f.append("msg",q);'
		. 'fetch(U,{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){if(w.parentNode)w.parentNode.removeChild(w);if(j&&j.success){if(j.data.ende){if(j.data.menu&&window.mxagkMenu){window.mxagkMenu(j.data.menu)}neu();return}var t=document.createElement("div");t.innerHTML=j.data.html||"";while(t.firstChild)B.appendChild(t.firstChild);if(j.data.pr)PR.textContent=j.data.pr;UI.innerHTML=j.data.ui||"";bind();busy=false}else{alert((j&&j.data)||"Das hat leider nicht geklappt.");frei()}}).catch(function(){if(w.parentNode)w.parentNode.removeChild(w);alert("Das hat leider nicht geklappt.");frei()})}'
		. 'function bind(){UI.querySelectorAll("button[data-op]").forEach(function(b){b.addEventListener("click",function(){go(b.getAttribute("data-op"))})})}bind()})();</script>';
}
add_action( 'wp_ajax_mxagk_vt', function () {
	check_ajax_referer( 'mxagk' ); if ( ! mxagk_ok() ) { wp_send_json_error( 'Kein Zugriff.' ); }
	$k = sanitize_key( $_POST['k'] ?? '' ); $d = mxagk_vt_lesen( $k ); $n = count( $d['teile'] ); if ( ! $n || ! in_array( $k, mxagk_player(), true ) ) { wp_send_json_error( 'Lektion nicht gefunden.' ); }
	$op = sanitize_key( $_POST['op'] ?? '' ); $st = mxagk_vt_stand( $k ); $html = ''; $ende = false;
	if ( 'neu' === $op ) { mxagk_vt_save( $k, array( 't' => 0, 'a' => 0, 'fr' => 0, 'done' => 0 ) ); wp_send_json_success( array( 'ende' => true ) ); }
	if ( $st['done'] ) { wp_send_json_error( 'Diese Lektion ist schon abgeschlossen. Du kannst sie unter „Lehrtext nachlesen“ wiederholen oder noch einmal durchgehen.' ); }
	$teil = $d['teile'][ min( $st['t'], $n - 1 ) ];
	if ( 'weiter' === $op ) {
		if ( $st['fr'] ) { wp_send_json_error( 'Die Fragenrunde läuft noch.' ); }
		$ab = $teil['abschnitte'][ $st['a'] ] ?? null; if ( ! $ab ) { wp_send_json_error( 'Abschnitt nicht gefunden.' ); }
		if ( 0 === $st['a'] ) { $html .= '<div class="agk-step">Teil ' . ( $st['t'] + 1 ) . ' von ' . $n . ': ' . esc_html( $teil['titel'] ) . '</div>'; }
		list( $text ) = mxagk_vt_vortrag( $k, $st['t'], $st['a'] );
		$html .= mxagk_vt_blase( $text, $ab['h'] ); $st['a']++;
		if ( $st['a'] >= count( $teil['abschnitte'] ) ) { $st['fr'] = 1; $html .= mxagk_vt_blase( 'Fragenrunde: ' . $teil['frage'] ); }
		mxagk_vt_save( $k, $st );
	} elseif ( 'frage' === $op ) {
		if ( ! $st['fr'] ) { wp_send_json_error( 'Fragen sind nach jedem Teil möglich.' ); }
		$q = mb_substr( trim( sanitize_textarea_field( wp_unslash( $_POST['msg'] ?? '' ) ) ), 0, 2000 ); if ( '' === $q ) { wp_send_json_error( 'Schreib bitte deine Frage.' ); }
		$r = mxagk_vt_antwort( $k, $st['t'], $q ); if ( ! $r[0] ) { wp_send_json_error( $r[1] ); }
		mxagk_vt_qa_add( $k, $st['t'], $q, $r[1] ); $html .= mxagk_vt_blase( $r[1] ) . '<div class="agk-step">Noch eine Frage dazu, oder weiter?</div>';
	} elseif ( 'keine' === $op ) {
		if ( ! $st['fr'] ) { wp_send_json_error( 'Die Fragenrunde läuft nicht.' ); }
		$st['fr'] = 0; $st['a'] = 0; $st['t']++;
		if ( $st['t'] >= $n ) { $st['t'] = $n - 1; $st['done'] = time(); $ende = true; mxagk_vt_gesehen_set( $k ); }
		mxagk_vt_save( $k, $st );
	} else { wp_send_json_error( 'Unbekannte Aktion.' ); }
	wp_send_json_success( array( 'html' => $html, 'ui' => $ende ? '' : mxagk_vt_ui( $k, $st, true ), 'pr' => $ende ? '' : mxagk_vt_kopfzeile( $k, $st ), 'ende' => $ende, 'menu' => $ende ? mxagk_menu_html() : '' ) );
} );
