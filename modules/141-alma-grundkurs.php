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
// Einstieg: die vier Einstiegskapitel vor den acht Modulen (Kapitel 1–4, aus dem Master-PDF)
function mxagk_einstieg() { return array( 'e1', 'e2', 'e3', 'e4' ); }
// Teil III in der Reihenfolge des Master-PDF: Einstieg in die Aspekte (Kapitel 5–7), Ego, sieben Lektionen, Alma-Lektionen, Vertiefungen
function mxagk_teil3() { return array( 't3intro', 'e6', 'e7', 'e8', 'ego', 'lek', 'alma5', 'wer', 'haupt12', 'gedanken', 'bewusst', 'bq', 'wid', 'trauma' ); }
// Anhang: Vorlagen (bestehende Seite) und Begriffsverzeichnis
function mxagk_anhang() { return array( 'anhang', 'glossar', 'uebungen' ); }
// Zum Auffrischen, zählt nicht mit und sperrt nichts: die fünf Alma-Lektionen wiederholen die sieben Lektionen kompakt (seit 1.986.0)
function mxagk_freiwillig() { return array( 'alma5' ); }
// Seiten, die als Lektion mit Alma laufen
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
	$d = mxagk_daten(); $h = mxagk_kopf( 'Übungsübersicht', 'Alle Übungen auf einen Blick', 'Zum Wiederholen, so oft du willst: Teil wählen, dann die Übung antippen.' ); $pn = array( '', '', '' ); $schon = array();
	foreach ( mxagk_reihenfolge() as $k ) {
		if ( in_array( $k, array( 'anhang', 'glossar', 'uebungen', 't3intro', 'einfuehrung' ), true ) ) { continue; }
		if ( ! current_user_can( 'manage_options' ) && ! mxagk_fertig( $k ) ) { continue; }
		$li = array(); foreach ( mxagk_uebungen_von( $k ) as $e ) { $sig = md5( implode( '|', $e[1] ) ); if ( isset( $schon[ $sig ] ) ) { continue; } $schon[ $sig ] = 1; $li[] = $e; } // dieselbe Übung steht nur einmal da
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
	$nr = array( 'e6' => 5, 'e7' => 6, 'e8' => 7 ); if ( isset( $nr[ $k ] ) ) { return 'Kapitel ' . $nr[ $k ] . ' · ' . $n; }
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
	while ( $i > 0 ) { $i--; if ( ! in_array( $r[ $i ], mxagk_freiwillig(), true ) && mxagk_vt_lesen( $r[ $i ] )['teile'] ) { return $r[ $i ]; } }
	return '';
}
function mxagk_frei( $k ) {
	if ( current_user_can( 'manage_options' ) || ! in_array( $k, mxagk_player(), true ) ) { return true; }
	if ( mxagk_fertig( $k ) ) { return true; }
	$v = mxagk_vorher( $k ); return '' === $v || mxagk_fertig( $v );
}
function mxagk_stand( $keys ) { $n = 0; $f = 0; foreach ( array_diff( $keys, mxagk_freiwillig() ) as $k ) { if ( mxagk_vt_lesen( $k )['teile'] ) { $n++; if ( mxagk_fertig( $k ) ) { $f++; } } } return array( $f, $n ); }
// Grundkurs abgeschlossen = alle Lektionen mit Lehrteil sind durch. (Administratoren sehen immer alles.)
function mxagk_abgeschlossen() { $x = mxagk_stand( mxagk_player() ); return $x[1] > 0 && $x[0] >= $x[1]; }
// Die nächste offene Lektion (Schlüssel) oder '' wenn alles geschafft ist
function mxagk_naechste() { foreach ( array_diff( mxagk_player(), mxagk_freiwillig() ) as $k ) { if ( ! mxagk_fertig( $k ) && mxagk_vt_lesen( $k )['teile'] ) { return $k; } } return ''; }
// Kurzer Stand für die Kopfzeile
function mxagk_kurzstand() { if ( ! mxagk_begonnen() ) { return 'Hier starten'; } $s = mxagk_stand( mxagk_player() ); return $s[0] >= $s[1] ? 'Geschafft ✓' : $s[0] . ' von ' . $s[1]; }
function mxagk_begonnen() { $x = get_user_meta( get_current_user_id(), 'mxagk_vt', true ); return ( is_array( $x ) && $x ) || mxagk_stand( mxagk_player() )[0] > 0; }
// Meine Themen sind seit 1.976.0 für alle mit Zugang zum Mentor Portal offen, mit der dringenden Empfehlung, vorher Teil 1 und Teil 2 zu machen (Hinweis: mxth_empfehlung_html in 72g)
function mxagk_themen_stand() { return mxagk_stand( array_merge( mxagk_einstieg(), mxagk_teil1() ) ); }
function mxagk_menu_html() {
	$d = mxagk_daten();
	$a = function ( $ic, $t, $k, $s = '', $cl = '' ) { if ( ! mxagk_frei( $k ) ) { return '<a class="mxb-i mxb-lock' . $cl . '" aria-disabled="true"><i>🔒</i><span>' . esc_html( $t ) . '</span></a>'; } if ( in_array( $k, mxagk_player(), true ) && mxagk_fertig( $k ) ) { $cl .= ' mxb-ok'; $ic = '✓'; } return '<a class="mxb-i' . $cl . '" data-p="' . esc_attr( mxagk_p( $k ) ) . '" href="' . esc_url( mxagk_url( $k ) ) . '"><i>' . $ic . '</i><span>' . esc_html( $t ) . ( '' !== $s ? '<small>' . esc_html( $s ) . '</small>' : '' ) . '</span></a>'; };
	$h = '<span class="mxb-gks" hidden>' . esc_html( mxagk_kurzstand() ) . '</span>' . $a( '📚', 'Übersicht & Einführung', 'einfuehrung', '', ' mxb-rt' ) . $a( '📎', 'Anhang', 'anhang', 'Vorlagen zum Ausfüllen', ' mxb-rt' ) . $a( '📖', 'Begriffsverzeichnis', 'glossar', '', ' mxb-rt' ) . $a( '🧘', 'Übungsübersicht', 'uebungen', 'Alle Übungen zum Wiederholen', ' mxb-rt' );
	$p1 = ''; foreach ( mxagk_einstieg() as $k ) { $p1 .= $a( $d[ $k ]['icon'], mxagk_kapname( $k ), $k, '', ' mxb-s' ); }
	$p2 = ''; foreach ( mxagk_teil1() as $k ) { $p2 .= $a( $d[ $k ]['icon'], mxagk_kapname( $k ), $k, '', ' mxb-s' ); }
	$p3 = ''; foreach ( mxagk_teil3() as $k ) { $p3 .= $a( $d[ $k ]['icon'], mxagk_kapname( $k ), $k, in_array( $k, mxagk_freiwillig(), true ) ? 'freiwillig, zum Auffrischen' : '', ' mxb-s' ); }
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
		. '.mxagk details.agk-fm{margin:14px 0;border-radius:16px;border:1px solid #d9b95f;background:#f6efdc;overflow:hidden}.mxagk details.agk-fm>summary{cursor:pointer;list-style:none;padding:14px 18px;font-weight:800;color:#2b2210!important;-webkit-text-fill-color:#2b2210!important;display:flex;flex-direction:column;gap:2px;background:linear-gradient(135deg,#f6e2a0,#e3c675)}.mxagk details.agk-fm>summary::-webkit-details-marker{display:none}.mxagk details.agk-fm>summary small{font-weight:600;font-size:.8rem;opacity:.85}.mxagk details.agk-fm>summary:after{content:"▾";position:absolute;right:18px}.mxagk details.agk-fm>summary{position:relative}.mxagk details.agk-fm[open]>summary:after{content:"▴"}.mxagk details.agk-fm>.agk-ll,.mxagk details.agk-fm>.agk-az{margin:0;border:0;border-radius:0}'
		. '.mxagk .agk-row .mxtf-av{flex:none;width:38px;height:38px;border-radius:50%;display:inline-flex;box-sizing:border-box}.mxagk .agk-row.ohne .agk-m{flex:1;max-width:100%}.mxagk .agk-m details.agk-fm{margin:10px 0 2px}'
		. '.mxagk a.agk-weiter{display:block;padding:12px 16px;border-radius:999px;border:1px solid #d9b95f;background:linear-gradient(135deg,#f6e2a0,#d9b95f);color:#241800!important;-webkit-text-fill-color:#241800!important;text-decoration:none!important;text-align:center;font-weight:800}'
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
// Jeder Eintrag bekommt ein Datum, so lässt sich die Übung wiederholen und der Verlauf ansehen. Die Lebenslinie (Kap. 4) hat ein eigenes Formular.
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
function mxagk_ue_id( $k, $schritte ) {
	$s = array_values( (array) $schritte ); $h = substr( md5( (string) ( $s[0] ?? '' ) ), 0, 8 );
	$alt = array( substr( md5( 'Schließe die Augen. Nimm wahr, was gerade im Kopf oder im Körper ist (Gedanke, Gefühl, Spannung).' ), 0, 8 ) => 'b5304e23', substr( md5( 'Welche zwei, drei Aspekte (Rollen) erkennst du bei dir am häufigsten? Nenn sie beim Namen, zum Beispiel der Ängstliche, der Fleißige oder der Kritische.' ), 0, 8 ) => 'f4eed8c0' ); // Wortlaut des ersten Schritts wurde bereinigt, frühere Einträge bleiben
	return sanitize_key( $k ) . '_' . ( $alt[ $h ] ?? $h );
}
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
	// Das Datum kommt vom Gerät (nicht von der Website) und wird beim Laden und beim Aufklappen gesetzt
	return '<script>(function(){function loc(){var d=new Date(),m=d.getMonth()+1,t=d.getDate();return d.getFullYear()+"-"+(m<10?"0":"")+m+"-"+(t<10?"0":"")+t}function dat(){document.querySelectorAll(".agk-ue-d").forEach(function(i){if(!i.value)i.value=loc()})}dat();if(window.mxagkUe)return;window.mxagkUe=1;document.addEventListener("toggle",dat,true);'
			. 'function call(R,d,cb){var S=R.querySelector(".agk-ue-st"),f=new FormData();f.append("action","mxagk_ue");f.append("_ajax_nonce",R.getAttribute("data-n"));f.append("id",R.getAttribute("data-id"));for(var k in d){f.append(k,d[k])}S.textContent="Speichert …";fetch(R.getAttribute("data-u"),{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){if(j&&j.success){S.textContent="Gespeichert ✓";R.querySelector(".agk-ue-l").innerHTML=j.data.html;if(cb)cb()}else{S.textContent=(j&&j.data)||"Nicht gespeichert."}}).catch(function(){S.textContent="Nicht gespeichert, bitte noch einmal."})}'
			. 'document.addEventListener("click",function(e){var b=e.target.closest?e.target.closest(".agk-ue-save,.agk-ue-del"):null;if(!b)return;var R=b.closest(".agk-ue");if(!R)return;if(b.classList.contains("agk-ue-del")){if(!confirm("Diesen Eintrag entfernen?"))return;call(R,{op:"del",eid:b.getAttribute("data-id")});return}'
			. 'var fl=[],any=false;R.querySelectorAll(".agk-ue-f").forEach(function(x){var t=x.querySelector("textarea"),n=x.querySelector(".agk-ue-n"),tv=t?t.value.trim():"",nv=n?n.value.trim():"";if(tv||nv)any=true;fl.push({i:x.getAttribute("data-i"),l:x.getAttribute("data-l"),t:tv,n:nv})});var S=R.querySelector(".agk-ue-st");if(!any){S.textContent="Trag zuerst etwas ein.";return}'
			. 'var dd=R.querySelector(".agk-ue-d");call(R,{op:"add",d:(dd&&dd.value)?dd.value:loc(),f:JSON.stringify(fl)},function(){R.querySelectorAll("textarea,.agk-ue-n").forEach(function(x){x.value=""})})})})();</script>';
}
function mxagk_ue_form( $k, $schritte, $kurz = false ) {
	$f = mxagk_ue_felder( $schritte ); if ( ! $f ) { return ''; }
	static $js = false; $id = mxagk_ue_id( $k, $schritte );
	$o = '';
	if ( ! $js ) {
		$js = true;
		$o .= '<style>.mxagk .agk-ue{padding:12px 14px;background:#f6efdc;border-top:1px solid #e3cf95}.mxagk .agk-ue,.mxagk .agk-ue p,.mxagk .agk-ue label,.mxagk .agk-ue b,.mxagk .agk-ue small,.mxagk .agk-ue textarea,.mxagk .agk-ue input,.mxagk .agk-ue td,.mxagk .agk-ue th,.mxagk .agk-ue summary{color:#2b2210!important;-webkit-text-fill-color:#2b2210!important}.mxagk .agk-ue .agk-ue-f{border:1px solid #e3cf95;border-radius:12px;background:#fffdf6;padding:8px 10px;margin:0 0 8px}.mxagk .agk-ue .agk-ue-f label{display:block;font-size:.82rem;font-weight:700;line-height:1.35}.mxagk .agk-ue textarea,.mxagk .agk-ue input{width:100%;box-sizing:border-box;padding:8px;border:1px solid #d9b95f;border-radius:10px;background:#fffaf0;font:inherit;margin-top:4px}.mxagk .agk-ue .agk-ue-n{width:110px}.mxagk .agk-ue .agk-ue-d{width:170px}.mxagk .agk-ue button{padding:8px 14px;border-radius:12px;border:1px solid #d9b95f;background:#fffaf0;font:inherit;font-weight:700;cursor:pointer;color:#2b2210!important;-webkit-text-fill-color:#2b2210!important}.mxagk .agk-ue button.agk-ue-save{background:linear-gradient(135deg,#f6e2a0,#d9b95f)}.mxagk .agk-ue .agk-ue-del{font-weight:400;font-size:.8rem;margin-top:6px}.mxagk .agk-ue-e{border:1px solid #e3cf95;border-radius:12px;background:#fffdf6;margin:6px 0;padding:6px 10px}.mxagk .agk-ue-e summary{cursor:pointer;font-size:.86rem}.mxagk .agk-ue-v table{border-collapse:collapse;margin:6px 0;font-size:.84rem}.mxagk .agk-ue-v th,.mxagk .agk-ue-v td{border:1px solid #e3cf95;padding:4px 10px;background:#fffdf6!important;text-align:center}.mxagk .agk-ue-st{font-size:.8rem;min-height:1.2em;margin:6px 0 0}.mxagk .agk-ue-h{margin:12px 0 4px;font-weight:800}.mxagk .agk-ue-leer{font-size:.84rem}</style>';
		$o .= mxagk_ue_skript();
	}
	$o .= '<details class="agk-fm agk-ue-box"><summary>' . ( $kurz ? '✍️ Hier eintragen<small>Bleibt für dich gespeichert, mit Datum</small>' : '📝 Übung als Formular zum Eintragen<small>Mit Datum, zum Wiederholen und Vergleichen</small>' ) . '</summary><div class="agk-ue" data-id="' . esc_attr( $id ) . '" data-u="' . esc_url( admin_url( 'admin-ajax.php' ) ) . '" data-n="' . esc_attr( wp_create_nonce( 'mxagk' ) ) . '">'
		. '' . ( $kurz ? '' : '<p style="margin:0 0 8px;font-size:.84rem">Trag ein, was du bei dieser Übung bemerkst. Jeder Eintrag bekommt ein Datum. Wenn du die Übung später wiederholst, trägst du neu ein und siehst, was sich verändert hat.</p>' )
		. '<div class="agk-ue-f"><label>Datum<input type="date" class="agk-ue-d" value=""></label></div>';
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
		$d = (string) ( $_POST['d'] ?? '' ); $ok = preg_match( '/^(\d{4})-(\d\d)-(\d\d)$/', $d, $dm ) && checkdate( (int) $dm[2], (int) $dm[3], (int) $dm[1] );
		if ( ! $ok || (int) $dm[1] < 2000 || strtotime( $d . ' 00:00:00 UTC' ) > time() + DAY_IN_SECONDS ) { wp_send_json_error( 'Bitte wähle ein Datum bis heute.' ); } // Nachtragen geht ohne Grenze, das Datum wird nie still geändert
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
// Formular einer Übung: Kapitel 4 = Lebenslinie, sonst das allgemeine Eintragsformular
function mxagk_uebung_form( $k, $schritte ) {
	if ( 'e4' === $k ) { return mxagk_ll_html(); }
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
	$h = ''; $offen = false; $lose = false; $th = (string) ( mxagk_daten()[ $k ]['kurz'] ?? '' );
	$zu = function () use ( &$h, &$offen, &$lose ) { if ( $offen ) { $h .= '</div></details>'; $offen = false; } if ( $lose ) { $h .= '</div>'; $lose = false; } };
	foreach ( $bl as $b ) {
		if ( mxagk_ist_lektion( $b ) ) { $th = (string) $b[1]; } if ( in_array( $b[0], array( 'h', 'q', 'l' ), true ) ) { $zu(); }
		elseif ( ! $offen && ! $lose ) { $h .= '<div class="agk-box">'; $lose = true; } // Text ohne Abschnitt steht immer auf einer hellen Karte (lesbar)
		switch ( $b[0] ) {
			case 'h': $h .= '<details class="agk-d" open><summary>' . esc_html( $b[1] ) . '</summary><div>'; $offen = true; break;
			case 'p': $h .= '<p>' . esc_html( $b[1] ) . '</p>'; break;
			case 'l': $h .= '<h4 class="agk-ueb">' . esc_html( $b[1] ) . '</h4>'; break;
			case 'az': $h .= mxagk_az_html(); break;
			case 'f': $h .= '<p><b>' . esc_html( $b[1] ) . '</b></p>'; foreach ( (array) $b[2] as $x ) { $h .= '<p>' . esc_html( $x ) . '</p>'; } $h .= mxagk_ue_form( $k, (array) $b[2], true ); break;
			case 'ol': $h .= ( '' !== (string) $b[1] ? '<p>' . esc_html( $b[1] ) . '</p>' : '' ) . '<ol>'; foreach ( (array) $b[2] as $x ) { $h .= '<li>' . esc_html( $x ) . '</li>'; } $h .= '</ol>'; break;
			case 'ul': $h .= '<ul>'; foreach ( $b[1] as $x ) { $h .= '<li>' . esc_html( $x ) . '</li>'; } $h .= '</ul>'; break;
			case 'ex': $h .= '<p><b>' . esc_html( mxagk_ex_titel( $b[1], $th ) ) . '</b></p><ol>'; foreach ( $b[2] as $x ) { $h .= '<li>' . esc_html( $x ) . '</li>'; } $h .= '</ol>' . mxagk_uebung_form( $k, $b[2] ); break;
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
	return ''
		. '<details class="agk-fm"><summary>📝 Übung als Formular zum Eintragen<small>' . esc_html( $titel ) . '</small></summary>' . $inner . '</details>';
}
function mxagk_az_bereiche() {
	if ( function_exists( 'mxab_bereiche' ) ) { $r = array(); foreach ( mxab_bereiche() as $k => $b ) { $r[ $k ] = $b[0]; } return $r; }
	return array( 'selbstwert' => 'Selbstwert', 'beziehung' => 'Beziehungen und Grenzen', 'loslassen' => 'Loslassen und Verlustangst', 'aengste' => 'Ängste und Zukunft', 'kindheit' => 'Kindheit und Familie', 'geld' => 'Geld und Arbeit' );
}
// Kapitel 1, Schritt 2: Formular für die Ausgangszahlen. Sie liegen dort, wo Alma Basis sie sucht (mxab_z.start).
function mxagk_az_start() {
	if ( function_exists( 'mxab_start' ) ) { $x = (array) mxab_start(); return array( 'ts' => (int) ( $x['ts'] ?? 0 ), 'w' => (array) ( $x['w'] ?? array() ) ); }
	$m = get_user_meta( get_current_user_id(), 'mxab_z', true ); $x = is_array( $m ) && is_array( $m['start'] ?? null ) ? $m['start'] : array();
	return array( 'ts' => (int) ( $x['ts'] ?? 0 ), 'w' => (array) ( $x['w'] ?? array() ) );
}
function mxagk_az_html() {
	$st = mxagk_az_start(); $w = $st['w'];
	$h = '<div class="agk-az"><h4>Meine Ausgangszahlen</h4>'
		. '<p><b>Hier trägst du deine Ausgangszahlen ein.</b> Für jeden Bereich eine Zahl von 1 (sehr belastet) bis 10 (ganz in Ordnung), die erste, die dir einfällt. Es gibt kein Richtig und kein Falsch.</p>'
		. '<p style="font-size:.86rem">Die Zahlen werden beim Eintippen gespeichert. Du kannst sie jederzeit ändern, und du findest sie auch in Mein Raum.</p><div class="agk-az-l">';
	foreach ( mxagk_az_bereiche() as $k => $n ) {
		$h .= '<div class="agk-vc agk-az-row" data-k="' . esc_attr( $k ) . '"><label>' . esc_html( $n ) . '<input type="number" inputmode="numeric" min="1" max="10" data-f="a" value="' . esc_attr( isset( $w[ $k ] ) ? (string) (int) $w[ $k ] : '' ) . '"></label></div>';
	}
	$css = '<style>.mxagk .agk-az{padding:16px 18px;background:#f6efdc;margin:0}.mxagk .agk-az,.mxagk .agk-az h4,.mxagk .agk-az p,.mxagk .agk-az label,.mxagk .agk-az b,.mxagk .agk-az input,.mxagk .agk-az span{color:#2b2210!important;-webkit-text-fill-color:#2b2210!important}.mxagk .agk-az h4{margin:0 0 6px}.mxagk .agk-az .agk-az-l{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}.mxagk .agk-az .agk-vc{border:1px solid #e3cf95;border-radius:14px;background:#fffdf6;padding:10px 12px;margin:0}.mxagk .agk-az label{display:block;font-size:.82rem;font-weight:700}.mxagk .agk-az input{width:100%;box-sizing:border-box;padding:8px;border:1px solid #d9b95f;border-radius:10px;background:#fffaf0;font:inherit;margin-top:3px}.mxagk .agk-az .agk-az-st{font-size:.8rem;min-height:1.2em;margin-top:8px}@media(max-width:560px){.mxagk .agk-az .agk-az-l{grid-template-columns:1fr}}</style>';
	$js = <<<'JS'
document.querySelectorAll(".agk-az").forEach(function(R){if(R._d)return;R._d=1;var U=%U%,N=%N%,S=R.querySelector(".agk-az-st"),T={};
function call(d){var f=new FormData();f.append("action","mxagk_az");f.append("_ajax_nonce",N);for(var k in d){f.append(k,d[k])}S.textContent="Speichert …";fetch(U,{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){S.textContent=j&&j.success?"Gespeichert ✓":((j&&j.data)||"Nicht gespeichert.")}).catch(function(){S.textContent="Nicht gespeichert, bitte noch einmal."})}
R.querySelectorAll(".agk-az-row").forEach(function(row){var k=row.getAttribute("data-k"),i=row.querySelector("input");i.addEventListener("input",function(){clearTimeout(T[k]);T[k]=setTimeout(function(){call({k:k,v:i.value})},500)})})});
JS;
	$js = str_replace( array( '%U%', '%N%' ), array( wp_json_encode( admin_url( 'admin-ajax.php' ) ), wp_json_encode( wp_create_nonce( 'mxagk' ) ) ), $js );
	return mxagk_fm_wrap( 'Meine Ausgangszahlen (Kapitel 1)', $css . $h . '</div><div class="agk-az-st"></div></div><script>' . $js . '</script>' );
}
add_action( 'wp_ajax_mxagk_az', function () {
	check_ajax_referer( 'mxagk' ); if ( ! mxagk_ok() ) { wp_send_json_error( 'Kein Zugriff.' ); }
	$k = sanitize_key( $_POST['k'] ?? '' ); $v = trim( (string) wp_unslash( $_POST['v'] ?? '' ) );
	if ( ! isset( mxagk_az_bereiche()[ $k ] ) ) { wp_send_json_error( 'Ungültig.' ); }
	$m = get_user_meta( get_current_user_id(), 'mxab_z', true ); $m = is_array( $m ) ? $m : array();
	$st = mxagk_az_start(); $w = $st['w'];
	if ( '' === $v ) { unset( $w[ $k ] ); } else { $w[ $k ] = max( 1, min( 10, (int) $v ) ); }
	if ( $w ) { $m['start'] = array( 'ts' => $st['ts'] ?: time(), 'w' => $w ); } else { unset( $m['start'] ); }
	update_user_meta( get_current_user_id(), 'mxab_z', $m );
	wp_send_json_success();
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
	$h = $css . '<div class="agk-ll"><h4>Meine Lebenslinie</h4><p><b>Hier trägst du deine Lebenslinie ein.</b> Sie ist deine persönliche Landkarte: Du siehst, in welchen Lebensphasen sich Einschnitte häufen und welche Aspekte damals entstanden oder stärker geworden sind, um dich zu schützen. Daraus ergibt sich, wo du ansetzen kannst und in welcher Reihenfolge.</p>'
		. '<ul class="agk-ll-ex"><li><b>Eine Karte pro Einschnitt.</b> Alter und Stichwort reichen. Du musst nichts erzählen und nichts ausbreiten.</li><li><b>Gewichtung:</b> Wie stark wirkt der Einschnitt heute noch in dir, von 0 (kaum) bis 10 (sehr stark)? Spür kurz hin, die erste Zahl ist meist die richtige.</li><li><b>Aspekt:</b> Wähle aus den 12 Hauptaspekten den, der damals entstanden oder stärker geworden ist, um dich zu schützen. Weißt du es noch nicht, lass „Noch unklar“ stehen.</li><li><b>Häufung:</b> Setze den Haken, wenn in dieser Zeit mehrere Einschnitte dicht beieinander liegen. Solche Phasen zeigen, wo besonders viel Schutz aufgebaut wurde.</li><li><b>Unten wählst du zwei Themen:</b> Als Einstieg eines mit niedriger Gewichtung, das sich leicht anfühlt. Und eines, das du vorerst nur ansiehst und nicht öffnest. So lernst du den Ablauf an etwas Leichtem, und schwere Themen bekommen Zeit.</li></ul><p class="agk-ll-hint">So viele Einschnitte, wie du brauchst. Alles wird automatisch gespeichert und du kannst jederzeit ergänzen.</p><div class="agk-ll-list">';
	foreach ( $e as $id => $x ) { $h .= mxagk_ll_zeile( $id, $x ); }
	$h .= '</div><p><button type="button" class="go agk-ll-add">+ Einschnitt hinzufügen</button></p>'
		. '<div class="agk-vc"><div class="agk-vg"><label>Mein Einstieg: ein Thema mit niedriger Gewichtung<small style="display:block;font-weight:400">Du wählst aus deinen Einschnitten oben.</small><select class="agk-ll-sel" data-w="ein"></select></label><label>Nur anschauen, vorerst nicht öffnen<small style="display:block;font-weight:400">Ein Thema, das du nur ansiehst und noch nicht öffnest.</small><select class="agk-ll-sel" data-w="an"></select></label></div></div>'
		. '<div class="agk-ll-st"></div></div>';
	$sel = array( 'ein' => (string) ( $a['ein'] ?? '' ), 'an' => (string) ( $a['an'] ?? '' ) );
	$js = <<<'JS'
document.querySelectorAll(".agk-ll").forEach(function(R){if(R._d)return;R._d=1;var U=%U%,N=%N%,SEL=%SEL%;var L=R.querySelector(".agk-ll-list"),S=R.querySelector(".agk-ll-st"),T={};
function call(d,cb){var f=new FormData();f.append("action","mxagk_ll");f.append("_ajax_nonce",N);for(var k in d){f.append(k,d[k])}fetch(U,{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){if(j&&j.success){S.textContent="Gespeichert";if(cb)cb(j)}else{S.textContent=(j&&j.data)||"Nicht gespeichert."}}).catch(function(){S.textContent="Nicht gespeichert, bitte noch einmal."})}
function val(row,f){var i=row.querySelector("[data-f=\""+f+"\"]");return i?i.value.trim():""}
function opts(){R.querySelectorAll(".agk-ll-sel").forEach(function(s){var w=s.getAttribute("data-w"),cur=SEL[w]||s.value;s.innerHTML="<option value=\"\">"+(L.querySelector(".agk-ll-row")?"Bitte wählen":"Erst oben Einschnitte eintragen")+"</option>";L.querySelectorAll(".agk-ll-row").forEach(function(r){var s2=val(r,"s");if(!s2&&!val(r,"a"))return;var o=document.createElement("option");o.value=r.getAttribute("data-id");o.textContent=(val(r,"a")?val(r,"a")+" · ":"")+s2+(val(r,"g")!==""?" ("+val(r,"g")+")":"");s.appendChild(o)});s.value=cur;if(s.value!==cur){s.value=""}})}
function bind(row){var id=row.getAttribute("data-id");row.querySelectorAll("[data-f]").forEach(function(i){var f=i.getAttribute("data-f");function go(){var v=i.type==="checkbox"?(i.checked?"1":"0"):i.value;clearTimeout(T[id+f]);T[id+f]=setTimeout(function(){call({op:"set",id:id,f:f,v:v});opts()},(i.type==="checkbox"||i.tagName==="SELECT")?0:500)}i.addEventListener(i.type==="checkbox"||i.tagName==="SELECT"?"change":"input",go)});row.querySelector(".agk-ll-del").addEventListener("click",function(){if(!confirm("Diesen Einschnitt entfernen?"))return;call({op:"del",id:id},function(){row.parentNode.removeChild(row);opts()})})}
L.querySelectorAll(".agk-ll-row").forEach(bind);
R.querySelector(".agk-ll-add").addEventListener("click",function(){call({op:"add"},function(j){var t=document.createElement("div");t.innerHTML=j.data.html;var r=t.firstChild;L.appendChild(r);bind(r);opts();var i=r.querySelector("input");if(i)i.focus()})});
R.querySelectorAll(".agk-ll-sel").forEach(function(s){s.addEventListener("change",function(){SEL[s.getAttribute("data-w")]=s.value;call({op:"sel",w:s.getAttribute("data-w"),v:s.value})})});
opts()});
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
			. mxagk_kachel( 'einstieg', '🌱', 'Teil I – Einstieg', 'Kapitel 1–4: Ankommen, Fundament, Gefühle und Körper, Lebenslinie' )
			. mxagk_kachel( 'teil1', '🧱', 'Teil II – Grundkurs', 'Modul 1–8: Theorie, Praxis & Alltags-Werkzeuge' )
			. mxagk_kachel( 'teil3', '🎭', 'Teil III – Aspekte & Beobachter', 'Kapitel 5–7, Ego, Lektionen und Vertiefungen' )
			. mxagk_kachel( 'anhang', '📎', 'Anhang', 'Vorlagen (Inventur, Rollen-Tagebuch) & Begriffsverzeichnis' )
			. '</div>';
		return $h . '</div>';
	}
	if ( 'einstieg' === $k ) {
		$h .= mxagk_kopf( 'Teil 1', 'Einstieg: Kapitel 1–4', 'Sie bringen dich an, bauen das Fundament (Spüren, innerer Anker, der Beobachter in Kürze) und öffnen den Zugang zu deinen Gefühlen und deiner Lebenslinie.' ) . '<div class="agk-kacheln">';
		foreach ( mxagk_einstieg() as $m ) { $h .= mxagk_kachel( $m, $d[ $m ]['icon'], $d[ $m ]['titel'], $d[ $m ]['unter'] ?? '' ); }
		return $h . '</div>' . '</div>';
	}
	if ( 'teil1' === $k ) {
		$h .= mxagk_kopf( 'Teil 2', 'Grundkurs: Modul 1–8', 'Jedes Modul hat Theorie, vier Praxis-Übungen und seine Alltags-Werkzeuge.' ) . '<div class="agk-kacheln">';
		foreach ( mxagk_teil1() as $m ) { $h .= mxagk_kachel( $m, $d[ $m ]['icon'], $d[ $m ]['titel'], $d[ $m ]['unter'] ); }
		return $h . '</div>' . '</div>';
	}
	if ( 'teil3' === $k ) {
		$h .= mxagk_kopf( 'Teil 3', 'Aspekte & Beobachter', 'Kapitel 5–7, das Ego, die Lektionen und die Vertiefungen, in dieser Reihenfolge.' ) . '<div class="agk-kacheln">';
		foreach ( mxagk_teil3() as $m ) { $h .= mxagk_kachel( $m, $d[ $m ]['icon'], preg_replace( '/^Teil III – /u', '', $d[ $m ]['titel'] ), $d[ $m ]['unter'] ?? '' ); }
		return $h . '</div>' . '</div>';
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
		$i = 0; foreach ( $s['ex'] as $e ) { $h .= mxagk_uebung( mxagk_ex_titel( $e[0], (string) ( $s['kurz'] ?? '' ) ), $e[1], 0 === $i, $k ); $i++; }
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
	if ( 'einfuehrung' === $k ) {
		$n = mxagk_naechste(); $b = mxagk_begonnen(); // der nächste Schritt: für Neue unter der Einführung, sonst gleich oben
		$w = '' === $n ? '' : '<p style="margin:0 0 14px"><a class="agk-weiter" data-p="' . esc_attr( mxagk_p( $n ) ) . '" href="' . esc_url( mxagk_url( $n ) ) . '">' . ( $b ? 'Weiter: ' : 'Los geht’s: ' ) . esc_html( mxagk_kapname( $n ) ) . ' ›</a></p>';
		$h = ( $b && '' !== $w ? str_replace( $h0, $h0 . $w, $h ) : $h . $w ) . mxagk_teil_kacheln();
	}
	return $h . '</div>';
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
			elseif ( 'l' === $b[0] ) { $o .= '### ' . $b[1] . "\n"; }
			elseif ( 'ol' === $b[0] ) { $o .= ( '' !== (string) $b[1] ? $b[1] . "\n" : '' ); foreach ( $b[2] as $x ) { $o .= '- ' . $x . "\n"; } }
		}
	}
	return $c = trim( $o );
}
function mxagk_wissen() {
	static $c = null; if ( null !== $c ) { return $c; }
	$d = mxagk_daten(); $o = "Der Grundkurs in Wandel mit Alma (Bewusstseins- und Persönlichkeitstraining, Mentor Portal). Zentrale Aussage: Du bist Schöpfer Deiner eigenen Realität. Aufbau: Teil I Einstieg (Kapitel 1–4), Teil II Grundkurs (Module 1–8, jedes mit seinen Alltags-Werkzeugen), Teil III Aspekte und Beobachter (Kapitel 5–7, Ego, Lektionen, Vertiefungen). Die geführten Übungen mit Schritten und die Vorlagen stehen im Kurs im Mentor Portal (Wandel mit Alma, Reiter Grundkurs).\n\n";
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
			elseif ( 'l' === $b[0] ) { $o .= '### ' . $b[1] . "\n"; }
			elseif ( 'ol' === $b[0] ) { $o .= ( '' !== (string) $b[1] ? $b[1] . "\n" : '' ); foreach ( $b[2] as $x ) { $o .= '- ' . $x . "\n"; } }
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

function mxagk_ok() { return is_user_logged_in() && ( current_user_can( 'manage_options' ) || ( function_exists( 'mxtf_ok' ) && mxtf_ok() ) ); } // seit 1.912.0 für alle mit Zugang zum Mentor Portal (Käufer) und Administratoren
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
// ---------------------------------------------------------------------------
// Unterricht mit Alma, aufgebaut wie "Klartraum mit Luna": Alma trägt die festen Lehrtexte vor (ohne KI), am Anfang eines Teils mit einem Einstiegssatz.
// Seit 1.986.0: ein ganzer Teil pro Klick, jede Lektion bleibt mit ihrer Übung zusammen, eintragen kann man direkt im Unterricht, am Ende steht eine Zusammenfassung.
// Die Texte stehen in data/alma-grundkurs*.php; "Lehrtext nachlesen" zeigt die Seite in voller Länge.
// Stand: User-Meta "mxagk_vt" (Seite => t Teil, fr Teil steht schon da, done), Fragen und Antworten: "mxagk_vtqa".
// ---------------------------------------------------------------------------
// Tabellenzeile als Listenpunkt: vorne der Name der Zeile, dahinter die übrigen Spalten (die laufende Nummer entfällt)
function mxagk_vt_tabelle( $kopf, $zeilen ) {
	$o = array();
	foreach ( (array) $zeilen as $z ) {
		$z = array_values( (array) $z ); $p = array(); $n = '';
		foreach ( $z as $i => $c ) { $kk = trim( (string) ( $kopf[ $i ] ?? '' ) ); $c = rtrim( trim( (string) $c ), '.' ); if ( '' === $c || 'Nr.' === $kk ) { continue; } if ( '' === $n ) { $n = in_array( $kk, array( '', 'Aspekt', 'Begriff', 'Merkmal' ), true ) ? $c : $kk . ': ' . $c; continue; } $p[] = ( '' !== $kk && 'Bedeutung' !== $kk ? ( 'Gr.' === $kk ? 'Gruppe' : $kk ) . ': ' : '' ) . $c; }
		$o[] = '• ' . $n . ( $p ? ' – ' . implode( '. ', $p ) . '.' : '' );
	}
	return implode( "\n\n", $o );
}
// Name einer Lektion ohne Nummer ("Lektion 3.1 – Wut" => "Wut"), damit Übungen nach ihrem Thema heißen
function mxagk_thema( $t ) { return trim( (string) preg_replace( '/^(Alma-)?(Lektion|Ego-Baustein|Kapitel|Modul|Vertiefung|Teil)\s*[\d.]*\s*(–|:)\s*/u', '', (string) $t ) ); }
// "Übung", "Übung (eine Minute)" und "Jetzt üben" bekommen den Namen ihres Themas
function mxagk_ex_titel( $t, $thema ) {
	$t = trim( (string) $t );
	if ( preg_match( '/^(Übung|Jetzt üben)(\s*\(.+\))?$/u', $t, $m ) ) { return 'Übung: ' . mxagk_thema( $thema ) . ( $m[2] ?? '' ); }
	return preg_match( '/^(Übung|Alltags-Werkzeug)/u', $t ) ? $t : 'Übung: ' . $t;
}
function mxagk_ist_lektion( $b ) { return 'l' === $b[0] || ( 'h' === $b[0] && preg_match( '/^(Lektion|Ego-Baustein) \d/u', (string) $b[1] ) ); }
// Alle Übungen einer Seite mit Namen: array( Titel, Schritte ). Eine Quelle für Übersicht, Unterricht und Abschlusskarte.
function mxagk_uebungen_von( $k ) {
	$d = mxagk_daten(); $s = $d[ $k ] ?? array(); $o = array(); $th = (string) ( $s['kurz'] ?? ( $s['titel'] ?? '' ) );
	foreach ( (array) ( $s['ex'] ?? array() ) as $e ) { $o[] = array( mxagk_ex_titel( $e[0], $th ), (array) $e[1] ); }
	foreach ( (array) ( $s['bl'] ?? array() ) as $b ) { if ( mxagk_ist_lektion( $b ) ) { $th = (string) $b[1]; } elseif ( 'ex' === $b[0] ) { $o[] = array( mxagk_ex_titel( $b[1], $th ), (array) $b[2] ); } }
	return $o;
}
function mxagk_woerter( $t ) { return count( preg_split( '/\s+/u', trim( (string) $t ) ) ); }
// Aufbau: Teile mit Abschnitten (h Überschrift, text, art t Text | u Übung | w Werkzeug | f Frage | az Ausgangszahlen, s Schritte)
function mxagk_vt_lesen( $k ) {
	static $c = array(); if ( isset( $c[ $k ] ) ) { return $c[ $k ]; }
	$d = mxagk_daten(); $s = $d[ $k ] ?? array(); $teile = array(); $text = array(); $ueb = array(); $kern = array();
	$ab = function ( $h, $t, $art = 't', $st = array() ) { return array( 'h' => (string) $h, 'text' => (string) $t, 'art' => $art, 's' => $st ); };
	$us = function ( $t, $st ) use ( $ab ) { $st = array_map( 'strval', (array) $st ); return $ab( $t, implode( "\n\n", $st ), 'u', $st ); };
	foreach ( (array) ( $s['tx'] ?? array() ) as $a ) { $text[] = $ab( $a[0], implode( "\n\n", (array) $a[1] ) ); }
	if ( ! empty( $s['kern'] ) ) { $kern[] = (string) $s['kern']; $text[] = $ab( 'Kernaussage', $s['kern'] ); }
	if ( ! empty( $s['vert'] ) ) { $text[] = $ab( 'Vertiefung', $s['vert'] ); }
	if ( empty( $s['tx'] ) ) {
		$gr = null; $hk = ''; $tx = array(); $n = -1; $vor = array(); $th = (string) ( $s['kurz'] ?? ( $s['titel'] ?? '' ) );
		$bl = (array) ( $s['bl'] ?? array() ); $lekt = (bool) array_filter( $bl, 'mxagk_ist_lektion' ); // hat die Seite benannte Lektionen, ist jede ein Teil
		$add = function ( $x ) use ( &$teile, &$text, &$ueb, &$vor, &$n, $lekt ) { if ( ! $lekt ) { if ( 't' === $x['art'] ) { $text[] = $x; } else { $ueb[] = $x; } } elseif ( $n < 0 ) { $vor[] = $x; } else { $teile[ $n ]['abschnitte'][] = $x; } };
		$flush = function () use ( &$hk, &$tx, $add, $ab ) { if ( $tx ) { $add( $ab( $hk, implode( "\n\n", $tx ) ) ); } $tx = array(); $hk = ''; };
		foreach ( $bl as $b ) {
			if ( mxagk_ist_lektion( $b ) ) { $flush(); $th = (string) $b[1]; $n++; $teile[ $n ] = array( 'titel' => $th, 'abschnitte' => $vor ); $vor = array(); continue; }
			switch ( $b[0] ) {
				case 'h': $flush(); $hk = (string) $b[1]; break;
				case 'ex': $flush(); $add( $us( mxagk_ex_titel( $b[1], $th ), $b[2] ) ); break;
				case 'f': $flush(); $st = array_map( 'strval', (array) $b[2] ); $add( $ab( $b[1], implode( "\n\n", $st ), 'f', $st ) ); break;
				case 'az': $t = implode( "\n\n", $tx ); $tx = array(); $add( $ab( $hk, $t, 'az' ) ); $hk = ''; break;
				case 'p': $tx[] = (string) $b[1]; break;
				case 'q': $kern[] = (string) $b[1]; $tx[] = 'Kernaussage: ' . $b[1]; break;
				case 'ul': foreach ( (array) $b[1] as $x ) { $tx[] = '• ' . $x; } break;
				case 'ol': if ( '' !== (string) $b[1] ) { $tx[] = (string) $b[1]; } foreach ( array_values( (array) $b[2] ) as $i => $x ) { $tx[] = ( $i + 1 ) . '. ' . $x; } break;
				case 'tab': $tx[] = mxagk_vt_tabelle( (array) $b[1], (array) $b[2] ); break;
			}
		}
		$flush();
	}
	// Seiten ohne benannte Lektionen: Abschnitte zu Teilen von höchstens etwa 450 Wörtern, die Übungen am Ende
	$akt = array(); $w = 0; $packen = function () use ( &$teile, &$akt, &$w, $s ) { if ( $akt ) {
		$nr = array(); $ueb0 = false; foreach ( $akt as $x ) { if ( preg_match( '/^(Nr\. )?(\d+)(?:\.| ·) (.+)$/u', $x['h'], $m ) ) { $ueb0 = '' !== $m[1]; $nr[] = $ueb0 ? $m[2] : $m[3]; } } // mehrere nummerierte Aspekte in einem Teil: alle Namen im Titel
		$tt = count( $nr ) > 1 ? ( $ueb0 ? 'Alltagsübungen zu Aspekt ' . $nr[0] . ' bis ' . end( $nr ) : implode( ', ', array_slice( $nr, 0, -1 ) ) . ' und ' . end( $nr ) ) : ( '' !== $akt[0]['h'] ? $akt[0]['h'] : mxagk_thema( $s['titel'] ?? '' ) );
		$teile[] = array( 'titel' => $tt, 'abschnitte' => $akt );
	} $akt = array(); $w = 0; };
	foreach ( $text as $x ) { $wx = mxagk_woerter( $x['text'] ); if ( $akt && ( ( $w + $wx > 450 && $wx > 60 ) || 0 === strpos( $x['h'], 'Alltagsübungen zu den' ) ) ) { $packen(); } $akt[] = $x; $w += $wx; }
	$packen();
	foreach ( (array) ( $s['ex'] ?? array() ) as $e ) { $ueb[] = $us( mxagk_ex_titel( $e[0], (string) ( $s['kurz'] ?? '' ) ), $e[1] ); }
	foreach ( mxagk_werkzeug_zuordnung()[ $k ] ?? array() as $n ) { $t = $d['werkzeuge']['tools'][ $n ] ?? null; if ( $t ) { $ueb[] = $ab( 'Alltags-Werkzeug: ' . $t[0], trim( (string) $t[1] . "\n\n" . implode( "\n\n", array_map( 'strval', (array) $t[2] ) ) ), 'w' ); } }
	if ( $ueb ) { $teile[] = array( 'titel' => 1 === count( $ueb ) ? 'Deine Übung' : 'Deine Übungen', 'abschnitte' => $ueb ); }
	$l = count( $teile ) - 1; foreach ( $teile as $i => $t ) { $teile[ $i ]['frage'] = $i < $l ? 'Möchtest du dazu etwas fragen? Sonst gehen wir weiter.' : 'Hast du noch Fragen? Sonst schließen wir die Lektion ab.'; }
	return $c[ $k ] = array( 'titel' => (string) ( $s['titel'] ?? '' ), 'teile' => $teile, 'kern' => $kern );
}
function mxagk_vt_system( $zusatz, $persoenlich = true ) {
	if ( ! function_exists( 'mxtf_system_teile' ) ) { return $zusatz; }
	$t = mxtf_system_teile( '', false ); if ( ! $persoenlich ) { $t[1] = ''; } return array( array( $t[0], $t[1], $t[2] . "\n\n---\n" . $zusatz ) );
}
// Einstiegssatz eines Teils; "der letzte Teil" sagt Alma nur beim wirklich letzten
function mxagk_vt_einstieg( $ti, $n ) {
	if ( $n < 2 || 0 === (int) $ti ) { return ''; } if ( $ti >= $n - 1 ) { return 'Und nun der letzte Teil.'; }
	$v = array( 'Gehen wir nun zum nächsten Teil.', 'Weiter geht es.', 'Nun kommen wir zum nächsten Teil.' ); return $v[ ( (int) $ti - 1 ) % 3 ];
}
// Alte Stände (vor 1.986.0 waren die Lektionen anders geteilt) werden anteilig umgerechnet
function mxagk_vt_stand( $k ) {
	$s = get_user_meta( get_current_user_id(), 'mxagk_vt', true ); $x = is_array( $s ) && isset( $s[ $k ] ) && is_array( $s[ $k ] ) ? $s[ $k ] : array(); $t = (int) ( $x['t'] ?? 0 ); $fr = (int) ( $x['fr'] ?? 0 );
	if ( $x && empty( $x['v'] ) && empty( $x['done'] ) ) {
		$alt = array( 'e1' => 3, 'e2' => 3, 'e3' => 5, 'e4' => 2, 't3intro' => 2, 'e6' => 2, 'e7' => 2, 'e8' => 5, 'ego' => 4, 'lek' => 6, 'alma5' => 6, 'wer' => 2, 'haupt12' => 9, 'gedanken' => 5, 'bewusst' => 2, 'bq' => 4, 'wid' => 3, 'trauma' => 2 )[ $k ] ?? 3;
		$t = (int) floor( $t * count( mxagk_vt_lesen( $k )['teile'] ) / $alt ); $fr = $fr || ! empty( $x['a'] ) ? 1 : 0;
	}
	return array( 't' => $t, 'fr' => $fr, 'done' => (int) ( $x['done'] ?? 0 ) );
}
function mxagk_vt_save( $k, $st ) { $s = get_user_meta( get_current_user_id(), 'mxagk_vt', true ); $s = is_array( $s ) ? $s : array(); $st['beg'] = (int) ( $s[ $k ]['beg'] ?? 0 ) ?: time(); $st['v'] = 2; $s[ $k ] = $st; // beg: Beginn des Kapitels, für die Statistik (seit 1.949.0)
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
// Text als Absätze; Zeilen mit "• " und "1. " werden zu Listen, "Kernaussage:" wird hervorgehoben
function mxagk_vt_para( $t ) {
	$o = ''; $li = ''; $art = '';
	$zu = function () use ( &$o, &$li, &$art ) { if ( '' !== $li ) { $o .= '<' . $art . '>' . $li . '</' . $art . '>'; } $li = ''; $art = ''; };
	foreach ( preg_split( '/\n{2,}/', (string) $t ) as $p ) {
		$p = trim( $p ); if ( '' === $p ) { continue; }
		if ( preg_match( '/^(?:(•)|(\d{1,2})\.) (.+)$/su', $p, $m ) ) { $a = '' !== $m[1] ? 'ul' : 'ol'; if ( $a !== $art || ( 'ol' === $a && 1 === (int) $m[2] ) ) { $zu(); $art = $a; } $li .= '<li>' . esc_html( $m[3] ) . '</li>'; continue; }
		$zu(); $o .= 0 === strpos( $p, 'Kernaussage: ' ) ? '<p class="agk-kern"><b>Kernaussage:</b> ' . esc_html( substr( $p, 13 ) ) . '</p>' : '<p>' . esc_html( $p ) . '</p>';
	}
	$zu(); return $o;
}
function mxagk_vt_blase_h( $innen, $h = '' ) { return '<div class="agk-row"><span class="mxtf-av mxtf-alma" aria-hidden="true">🦋</span><div class="agk-m">' . ( '' !== $h ? '<b class="agk-mh">' . esc_html( $h ) . '</b>' : '' ) . $innen . '</div></div>'; }
function mxagk_vt_blase( $t, $h = '' ) { return mxagk_vt_blase_h( mxagk_vt_para( $t ), $h ); }
function mxagk_vt_blase_u( $t ) { return '<div class="agk-row u"><div class="agk-m">' . mxagk_vt_para( $t ) . '</div></div>'; }
// Ein ganzer Teil: Lehrtext, dann die Übungen und Fragen dieser Lektion mit Feld zum Eintragen
function mxagk_vt_teil_html( $k, $t ) {
	$d = mxagk_vt_lesen( $k ); $n = count( $d['teile'] ); $teil = $d['teile'][ $t ] ?? null; if ( ! $teil ) { return ''; }
	$h = '<div class="agk-step agk-teil">Teil ' . ( $t + 1 ) . ' von ' . $n . ': ' . esc_html( $teil['titel'] ) . '</div>'; $ein = mxagk_vt_einstieg( $t, $n ); if ( '' !== $ein ) { $h .= mxagk_vt_blase( $ein ); }
	foreach ( $teil['abschnitte'] as $a ) {
		$kopf = $a['h'] === $teil['titel'] ? '' : $a['h'];
		if ( 'u' === $a['art'] ) { $in = '<ol>'; foreach ( $a['s'] as $x ) { $in .= '<li>' . esc_html( $x ) . '</li>'; } $h .= mxagk_vt_blase_h( $in . '</ol>' . mxagk_uebung_form( $k, $a['s'] ), '🧘 ' . $a['h'] ); }
		elseif ( 'f' === $a['art'] ) { $h .= mxagk_vt_blase_h( mxagk_vt_para( $a['text'] ) . mxagk_ue_form( $k, $a['s'], true ), $kopf ); }
		elseif ( 'az' === $a['art'] ) { $h .= mxagk_vt_blase_h( mxagk_vt_para( $a['text'] ) . mxagk_az_html(), $kopf ); }
		else { $h .= mxagk_vt_blase( $a['text'], ( 'w' === $a['art'] ? '🧰 ' : '' ) . $kopf ); }
	}
	// Almas Bild steht am Anfang und bei ihrer Frage, der Lehrtext dazwischen nutzt die ganze Breite
	$av = '<div class="agk-row"><span class="mxtf-av mxtf-alma" aria-hidden="true">🦋</span>'; $p = strpos( $h, $av );
	if ( false !== $p ) { $p += strlen( $av ); $h = substr( $h, 0, $p ) . str_replace( $av, '<div class="agk-row ohne">', substr( $h, $p ) ); }
	return $h . mxagk_vt_blase( $teil['frage'] );
}
function mxagk_vt_kopfzeile( $k, $st ) {
	$d = mxagk_vt_lesen( $k ); $n = count( $d['teile'] ); $t = min( $st['t'], max( 0, $n - 1 ) ); $teil = $d['teile'][ $t ] ?? null; if ( ! $teil ) { return ''; }
	return 'Teil ' . ( $t + 1 ) . ' von ' . $n . ' · ' . $teil['titel'];
}
function mxagk_vt_ui( $k, $st ) {
	$n = count( mxagk_vt_lesen( $k )['teile'] );
	if ( ! $st['fr'] ) { return '<button type="button" class="agk-btn go" data-op="weiter">' . ( 0 === $st['t'] ? 'Los geht’s' : 'Weiter mit Teil ' . ( $st['t'] + 1 ) ) . ' ›</button>'; }
	return '<button type="button" class="agk-btn go" data-op="keine">' . ( $st['t'] >= $n - 1 ? 'Lektion abschließen ✔' : 'Weiter zu Teil ' . ( $st['t'] + 2 ) . ' ›' ) . '</button>'
		. '<details class="agk-fq"><summary>💬 Alma etwas fragen</summary><textarea id="agk-q" maxlength="2000" placeholder="Deine Frage zu diesem Teil …"></textarea><button type="button" class="agk-btn" data-op="frage">Frage stellen</button></details>';
}
// Abschluss: was du mitnimmst, die Übungen und der nächste Schritt. Nach der letzten Lektion geht es zu Meine Themen.
function mxagk_vt_fertig_html( $k ) {
	$d = mxagk_vt_lesen( $k ); $all = mxagk_daten(); $h = ''; $u = '';
	if ( $d['kern'] ) { $h .= '<p><b>Das nimmst du mit:</b></p><ul>'; foreach ( array_unique( $d['kern'] ) as $x ) { $h .= '<li>' . esc_html( $x ) . '</li>'; } $h .= '</ul>'; }
	foreach ( $d['teile'] as $t ) { foreach ( $t['abschnitte'] as $x ) { if ( 'u' === $x['art'] || 'w' === $x['art'] ) { $u .= '<div class="agk-ul"><b>' . ( 'w' === $x['art'] ? '🧰' : '🧘' ) . ' ' . esc_html( $x['h'] ) . '</b><span>' . esc_html( mb_strimwidth( (string) strtok( $x['text'], "\n" ), 0, 130, ' …' ) ) . '</span></div>'; } } }
	if ( '' !== $u ) { $h .= '<p><b>Deine Übungen für den Alltag:</b></p>' . $u . '<button type="button" class="agk-btn" id="agk-zu">Zu den Übungen</button>'; }
	$a = function ( $x, $t, $go ) { return '<a class="agk-btn' . ( $go ? ' go' : '' ) . '" style="text-decoration:none" data-p="' . esc_attr( mxagk_p( $x ) ) . '" href="' . esc_url( mxagk_url( $x ) ) . '">' . esc_html( $t ) . ' ›</a>'; };
	$kn = function ( $x ) use ( $all ) { return (string) ( $all[ $x ]['kurz'] ?? $all[ $x ]['titel'] ); };
	$r = mxagk_player(); $p = array_search( $k, $r, true ); $r2 = array_values( array_diff( array_slice( $r, (int) $p + 1 ), mxagk_freiwillig() ) );
	$nx = $r2[0] ?? ''; if ( '' === $nx || mxagk_fertig( $nx ) ) { $nx = mxagk_naechste() ?: $nx; } $w = '';
	if ( isset( $r[ (int) $p + 1 ] ) && in_array( $r[ (int) $p + 1 ], mxagk_freiwillig(), true ) ) { $w .= $a( $r[ (int) $p + 1 ], 'Freiwillig auffrischen: ' . $kn( $r[ (int) $p + 1 ] ), false ); }
	$w .= '' !== $nx ? $a( $nx, 'Weiter: ' . $kn( $nx ), true )
		: '<p><b>Du hast den ganzen Grundkurs geschafft.</b> Jetzt kannst du das Gelernte auf deine eigenen Themen anwenden.</p><a class="agk-btn go" style="text-decoration:none" data-p="v=pfad" href="' . esc_url( function_exists( 'mxtf_url' ) ? mxtf_url( array( 'v' => 'pfad' ) ) : '#' ) . '">Weiter: Meine Themen ›</a>';
	return '<div class="agk-les"><div class="agk-lh ok">✔ Lektion abgeschlossen</div><div class="agk-lb"><h3>' . esc_html( $d['titel'] ) . '</h3>' . $h . $w . '<button type="button" class="agk-btn" id="agk-neu">🔁 Noch einmal durchgehen</button></div></div>';
}
function mxagk_vt_html( $k, $nachlesen ) {
	$d = mxagk_vt_lesen( $k ); $n = count( $d['teile'] ); if ( ! $n ) { return $nachlesen; }
	$st = mxagk_vt_stand( $k ); $qa = mxagk_vt_qa( $k );
	$ok = ! empty( $st['done'] ) || mxagk_vt_gesehen( $k ); // Lehrtext nachlesen erst, wenn die Lektion einmal durchgegangen wurde
	$nl = $ok ? '<details class="agk-d" id="agk-nl"><summary>📖 Lehrtext nachlesen</summary><div>' . $nachlesen . '</div></details>' : '';
	$fr = ''; if ( $qa ) { $fr = '<details class="agk-d"><summary>💬 Meine Fragen und Antworten</summary><div>'; foreach ( $qa as $x ) { $fr .= '<p><b>Du:</b> ' . esc_html( $x['q'] ) . '<br><b>Alma:</b> ' . esc_html( $x['a'] ) . '</p>'; } $fr .= '</div></details>'; }
	$css = mxagk_les_css() . '<style>.mxagk .agk-step{font-size:.85rem;font-weight:700;opacity:.8;margin:0 0 6px;color:#2b2210!important}.mxagk .agk-teil{margin:18px 0 10px;padding:8px 12px;border-radius:10px;background:#e9d9a8;opacity:1;font-size:.95rem;scroll-margin-top:90px}.mxagk .agk-mh{display:block;margin:0 0 6px;font-size:1.02rem;color:#2b2210!important}.mxagk .agk-kern{padding:8px 12px;border-left:3px solid #a8821f;background:#fbf3dc;border-radius:0 10px 10px 0}.mxagk .agk-pr2{font-size:.85rem;opacity:.85;margin:0 0 8px}.mxagk .agk-ui2{margin-top:10px}.mxagk .agk-row .mxtf-av{flex:none}.mxagk .agk-row .agk-m{min-width:0}.mxagk .agk-fq{margin:8px 0 0}.mxagk .agk-fq summary{cursor:pointer;font-weight:700;color:#2b2210!important;padding:8px 2px}.mxagk .agk-ui2 textarea{width:100%;box-sizing:border-box;min-height:70px;border-radius:12px;border:1px solid #d9b95f;background:#fffaf0;color:#2b2210;padding:10px 12px;font:inherit;margin:0 0 8px}</style>';
	$js_kopf = '<script>(function(){var U=' . wp_json_encode( admin_url( 'admin-ajax.php' ) ) . ',N=' . wp_json_encode( wp_create_nonce( 'mxagk' ) ) . ',K=' . wp_json_encode( $k ) . ',busy=false;function neu(){(window.mxbNav||function(){location.reload()})()}';
	if ( $st['done'] ) {
		return $css . mxagk_vt_fertig_html( $k ) . $nl . $fr
			. $js_kopf . 'var b=document.getElementById("agk-neu");if(b)b.addEventListener("click",function(){if(busy)return;busy=true;b.disabled=true;var f=new FormData();f.append("action","mxagk_vt");f.append("_ajax_nonce",N);f.append("k",K);f.append("op","neu");fetch(U,{method:"POST",body:f,credentials:"same-origin"}).then(function(){neu()})});var zu=document.getElementById("agk-zu");if(zu)zu.addEventListener("click",function(){var e=document.getElementById("agk-nl");if(e){e.open=true;e.scrollIntoView({behavior:"smooth",block:"start"})}})})();</script>';
	}
	$t = min( $st['t'], $n - 1 );
	$h = $css . '<div class="agk-les"><div class="agk-lh">🦋 Unterricht mit Alma</div><div class="agk-lb"><p class="agk-pr2" id="agk-pr">' . esc_html( mxagk_vt_kopfzeile( $k, $st ) ) . '</p><div id="agk-chat">';
	if ( ! $st['fr'] ) {
		$h .= mxagk_vt_blase( $st['t'] > 0 ? 'Schön, dass du wieder da bist. Wir machen mit Teil ' . ( $t + 1 ) . ' weiter.' : 'Schön, dass du da bist. Wir beginnen die Lektion „' . $d['titel'] . '“. ' . ( $n > 1 ? 'Ich gehe den Stoff in ' . $n . ' Teilen mit dir durch, und nach jedem Teil kannst du mich etwas fragen.' : 'Ich gehe den Stoff mit dir durch, und danach kannst du mich etwas fragen.' ) );
	} else {
		$h .= mxagk_vt_teil_html( $k, $t );
		foreach ( $qa as $x ) { if ( (int) $x['t'] === $t && (int) $x['ts'] >= (int) $st['fr'] ) { $h .= mxagk_vt_blase_u( $x['q'] ) . mxagk_vt_blase( $x['a'] ); } }
	}
	$h .= '</div><div class="agk-ui2" id="agk-ui">' . mxagk_vt_ui( $k, $st ) . '</div><p style="margin:10px 0 0;font-size:.85rem;opacity:.85">Du kannst jederzeit aufhören. Beim nächsten Mal geht es genau hier weiter.</p></div></div>' . $nl . $fr;
	return $h . $js_kopf . 'var B=document.getElementById("agk-chat"),UI=document.getElementById("agk-ui"),PR=document.getElementById("agk-pr");'
		. 'function typ(){var r=document.createElement("div");r.className="agk-row";var a=document.createElement("span");a.className="mxtf-av mxtf-alma";a.textContent="🦋";r.appendChild(a);var m=document.createElement("div");m.className="agk-m";m.textContent="…";r.appendChild(m);B.appendChild(r);return r}'
		. 'function frei(){UI.querySelectorAll("button").forEach(function(b){b.disabled=false});busy=false}'
		// Neue Teile einfügen, die Skripte ihrer Formulare starten und zum Anfang des neuen Teils gehen
		. 'function rein(html){var t=document.createElement("div"),e=null;t.innerHTML=html;while(t.firstChild){var x=t.firstChild;if(!e&&x.nodeType===1)e=x;B.appendChild(x);if(x.nodeType===1)x.querySelectorAll("script").forEach(function(s){var n=document.createElement("script");n.textContent=s.textContent;s.parentNode.replaceChild(n,s)})}if(e)e.scrollIntoView({behavior:"smooth",block:"start"})}'
		. 'function go(op){if(busy)return;var Q=document.getElementById("agk-q"),q="",u=null;if(op==="frage"){q=Q?Q.value.trim():"";if(!q)return}busy=true;UI.querySelectorAll("button").forEach(function(b){b.disabled=true});'
		. 'if(op==="frage"){u=document.createElement("div");u.className="agk-row u";var m=document.createElement("div");m.className="agk-m";var p=document.createElement("p");p.textContent=q;m.appendChild(p);u.appendChild(m);B.appendChild(u)}'
		. 'var w=typ(),f=new FormData();f.append("action","mxagk_vt");f.append("_ajax_nonce",N);f.append("k",K);f.append("op",op);f.append("msg",q);'
		. 'function weg(t){if(w.parentNode)w.parentNode.removeChild(w);if(t){if(u&&u.parentNode)u.parentNode.removeChild(u);alert(t);frei()}}' // bei einem Fehler bleibt die Frage im Feld stehen
		. 'fetch(U,{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){if(j&&j.success){weg();if(j.data.ende){if(j.data.menu&&window.mxagkMenu){window.mxagkMenu(j.data.menu)}neu();return}rein(j.data.html||"");if(j.data.pr)PR.textContent=j.data.pr;UI.innerHTML=j.data.ui||"";bind();busy=false}else{weg((j&&typeof j.data==="string"&&j.data)||"Das hat leider nicht geklappt. Bitte lade die Seite neu.")}}).catch(function(){weg("Das hat leider nicht geklappt. Prüfe bitte deine Internetverbindung.")})}'
		. 'function bind(){UI.querySelectorAll("button[data-op]").forEach(function(b){b.addEventListener("click",function(){go(b.getAttribute("data-op"))})})}bind()})();</script>';
}
add_action( 'wp_ajax_mxagk_vt', function () {
	check_ajax_referer( 'mxagk' ); if ( ! mxagk_ok() ) { wp_send_json_error( 'Kein Zugriff.' ); }
	$k = sanitize_key( $_POST['k'] ?? '' ); $d = mxagk_vt_lesen( $k ); $n = count( $d['teile'] ); if ( ! $n || ! in_array( $k, mxagk_player(), true ) ) { wp_send_json_error( 'Lektion nicht gefunden.' ); }
	$op = sanitize_key( $_POST['op'] ?? '' ); $st = mxagk_vt_stand( $k ); $html = ''; $ende = false;
	if ( 'neu' === $op ) { mxagk_vt_save( $k, array( 't' => 0, 'fr' => 0, 'done' => 0 ) ); wp_send_json_success( array( 'ende' => true ) ); }
	if ( $st['done'] ) { wp_send_json_error( 'Diese Lektion ist schon abgeschlossen. Du kannst sie unter „Lehrtext nachlesen“ wiederholen oder noch einmal durchgehen.' ); }
	$st['t'] = min( $st['t'], $n - 1 );
	if ( 'weiter' === $op ) { // den aktuellen Teil zeigen (Beginn, oder nach einem alten Stand)
		$html = mxagk_vt_teil_html( $k, $st['t'] ); $st['fr'] = time(); mxagk_vt_save( $k, $st );
	} elseif ( 'frage' === $op ) {
		if ( ! $st['fr'] ) { wp_send_json_error( 'Fragen sind nach jedem Teil möglich.' ); }
		$q = mb_substr( trim( sanitize_textarea_field( wp_unslash( $_POST['msg'] ?? '' ) ) ), 0, 2000 ); if ( '' === $q ) { wp_send_json_error( 'Schreib bitte deine Frage.' ); }
		$r = mxagk_vt_antwort( $k, $st['t'], $q ); if ( ! $r[0] ) { wp_send_json_error( $r[1] ); }
		mxagk_vt_qa_add( $k, $st['t'], $q, $r[1] ); $html = mxagk_vt_blase( $r[1] );
	} elseif ( 'keine' === $op ) { // weiter: der nächste Teil erscheint sofort, nach dem letzten ist die Lektion fertig
		if ( ! $st['fr'] ) { wp_send_json_error( 'Bitte lies zuerst diesen Teil.' ); }
		if ( $st['t'] >= $n - 1 ) { $st['fr'] = 0; $st['done'] = time(); $ende = true; mxagk_vt_gesehen_set( $k ); }
		else { $st['t']++; $st['fr'] = time(); $html = mxagk_vt_teil_html( $k, $st['t'] ); }
		mxagk_vt_save( $k, $st );
	} else { wp_send_json_error( 'Unbekannte Aktion.' ); }
	wp_send_json_success( array( 'html' => $html, 'ui' => $ende ? '' : mxagk_vt_ui( $k, $st ), 'pr' => $ende ? '' : mxagk_vt_kopfzeile( $k, $st ), 'ende' => $ende, 'menu' => $ende ? mxagk_menu_html() : '' ) );
} );
