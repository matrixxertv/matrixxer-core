<?php
/* Matrixxer Core – Modul: Alma im neuen Design (seit 1.634.0)
   Gleiche Regeln wie bei Luna: dunkel = Navigation, helles Flieder = Lesen und Eingeben, ein goldener Hauptknopf pro Seite.
   Die Inhalte von Alma (Module 71, 72, 72a, 81, 91, 92) bleiben unverändert, hier kommt nur der Rahmen mit Titel und Reitern dazu
   und ein Stylesheet, das alle Alma-Flächen in Flieder setzt. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

// Reiter: Start, Alma sprechen, Entwicklung, Alma weiß, Themen
function mxal_reiter_html( $v, $t = '' ) {
	$ak = 'start';
	if ( 'thema' === $v || 'begleiter' === $v || 'gespraeche' === $v ) { $ak = 'thema'; }
	elseif ( in_array( $v, array( 'weg', 'tage', 'stand', 'glauben' ), true ) ) { $ak = 'weg'; }
	elseif ( 'gedaechtnis' === $v ) { $ak = 'gedaechtnis'; }
	elseif ( 'themen' === $v || ( '' === $v && '' !== $t ) ) { $ak = 'themen'; }
	$tabs = array(
		array( 'start', '✨', 'Start', 'Start', array() ),
		array( 'thema', '💬', mxtf_name() . ' sprechen', 'Sprechen', array( 'v' => 'thema' ) ),
		array( 'weg', '🌱', 'Entwicklung', 'Weg', array( 'v' => 'weg' ) ),
		array( 'gedaechtnis', '🧠', 'Gedächtnis', 'Gedächtnis', array( 'v' => 'gedaechtnis' ) ),
		array( 'themen', '📚', 'Themen', 'Themen', array( 'v' => 'themen' ) ),
	);
	$h = '<nav class="mxkt-rt mxal-rt" aria-label="' . esc_attr( mxtf_name() ) . '">';
	foreach ( $tabs as $x ) {
		$h .= '<a class="' . ( $x[0] === $ak ? 'on' : '' ) . '" href="' . esc_url( mxtf_url( $x[4] ) ) . '"' . ( $x[0] === $ak ? ' aria-current="page"' : '' ) . '><i aria-hidden="true">' . $x[1] . '</i><span class="mxkt-rl">' . esc_html( $x[2] ) . '</span><span class="mxkt-rk">' . esc_html( $x[3] ) . '</span></a>';
	}
	return $h . '</nav>';
}
function mxal_kopf_html() {
	$chip = '';
	try {
	if ( function_exists( 'mxtf_sitzungen' ) && function_exists( 'mxtf_prog' ) ) {
		$alle = mxtf_sitzungen(); $p = mxtf_prog(); $n = count( $alle ); $f = 0;
		foreach ( $alle as $id => $s ) { if ( isset( $p['done'][ $id ] ) && ! isset( $p['wdh'][ $id ] ) ) { $f++; } }
		if ( $n ) { $chip = '<span class="mxkt-chip">' . (int) $f . ' von ' . (int) $n . '</span>'; }
	}
	} catch ( \Throwable $e ) { $chip = ''; }
	return '<div class="mxkt-gr"><div><small>Mentor Portal</small><h2>✨ Wandel mit ' . esc_html( mxtf_name() ) . '</h2></div>' . $chip . '</div>';
}

// Stylesheet: Alma-Flächen in Flieder. Kommt hinter dem Luna-Baukasten, damit beides zusammen aussieht wie aus einem Guss.
function mxal_css() {
	$q = 'html body .mxkt.mxal.mxal.mxal.mxal.mxal ';
	$t = '#241a4a'; $m = '#5d5290'; $a = '#4a3a8a'; $r = '#c4b8ec'; $i = '#f8f5fe';
	$tx = '!important;-webkit-text-fill-color:';
	$f = array(
		// Der große Rahmen und die Hauptflächen: Flieder mit goldener Kante oben
		$q . '>.mxk-card,' . $q . '>details.mxtf-b,' . $q . '>.mxtf-fertig,' . $q . '>.mxtf-faden,' . $q . '>.mxtf-hub{background:#ece6f9!important;border:1px solid ' . $r . '!important;border-top:4px solid #d9b95f!important;border-radius:16px!important;color:' . $t . '!important;box-shadow:none!important;margin:0 0 12px!important}',
		$q . '>.mxtf-hub{background:transparent!important;border:0!important;padding:0!important}',
		$q . '>.mxk-card,' . $q . '>details.mxtf-b{padding:14px 16px}',
		// Schrift auf Flieder dunkel
		$q . '>.mxk-card :is(h3,h4,p,li,label,span,b,strong,dt,dd,div,em,small):not(a):not(.mxk-btn):not(button):not(.mxtf-m.u):not(.mxtf-m.u *),' . $q . 'details.mxtf-b :is(h3,h4,p,li,label,span,b,strong,dt,dd,div,em,small):not(a):not(.mxk-btn):not(button){color:' . $t . $tx . $t . '!important}',
		$q . ':is(.mxk-card,details.mxtf-b) :is(.mxk-small,small){color:' . $m . $tx . $m . '!important;opacity:1!important}',
		$q . '>:is(p,.mxk-small,small,h3,h4,h2.mxco-h){color:#ebd38f' . $tx . '#ebd38f!important}' . $q . '>p:empty,' . $q . '>.mxk-card:empty,' . $q . '>.mxco-zurueck{display:none!important}' . $q . '>p>a:not(.mxk-btn){color:#ebd38f!important}',
		$q . '.mxk-card a:not(.mxk-btn):not(.mxtf-t),' . $q . 'details.mxtf-b a:not(.mxk-btn):not(.mxtf-t){color:' . $a . $tx . $a . '!important;text-decoration:underline!important;font-weight:700}',
		// Aufklapp-Karten (Details) hell, Titelzeile ruhig
		$q . 'details.mxtf-b{background:#ece6f9!important;border:1px solid ' . $r . '!important;border-radius:16px!important}',
		$q . 'details.mxtf-b>summary{color:' . $t . $tx . $t . '!important;font-weight:800}',
		$q . 'details.mxtf-b>summary::after{border-color:' . $a . '!important}',
		// Innere Kacheln heller
		$q . ':is(.mxtf-e,.mxwt-e,.mxbo-not,.mxtf-faden,.mxtf-panel,.mxtf-fz,.mxtf-fa,.mxtf-fn){background:' . $i . '!important;border-color:' . $r . '!important;color:' . $t . '!important}',
		$q . 'a.mxtf-t{display:flex;align-items:center;justify-content:space-between;gap:10px;margin:6px 0;padding:11px 14px;border-radius:14px;border:1px solid ' . $r . '!important;background:' . $i . '!important;color:' . $t . $tx . $t . '!important;text-decoration:none!important;font-weight:700}',
		$q . 'a.mxtf-t span,' . $q . 'a.mxtf-t em{color:' . $t . $tx . $t . '!important}',
		$q . 'a.mxtf-t em{font-style:normal;font-size:.8rem;padding:2px 9px;border-radius:99px;background:#d8cff2}',
		// Knöpfe: Hauptknopf gold mit schwarzer Schrift, zweiter Knopf weiß mit lila Rand
		$q . '.mxk-btn:not(.mxk-btn2),' . $q . 'button.mxk-btn:not(.mxk-btn2){background:#d9b95f!important;border:1px solid #b8932f!important;color:#1a1405' . $tx . '#1a1405!important;font-weight:800;text-decoration:none!important;border-radius:14px}',
		$q . '.mxk-btn.mxk-btn2{background:#fff!important;border:1px solid #7a67c8!important;color:' . $a . $tx . $a . '!important;text-decoration:none!important;border-radius:14px}',
		// Eingabefelder weiß
		$q . ':is(textarea,input:not([type=checkbox]):not([type=radio]):not([type=hidden]),select){background:#fff!important;color:' . $t . $tx . $t . '!important;border:1px solid #b7a9e3!important;border-radius:12px;caret-color:' . $a . '}',
		$q . ':is(textarea,input)::placeholder{color:#8a7fb8!important;-webkit-text-fill-color:#8a7fb8!important;opacity:1}',
		// Chat: Alma links hell, Nutzer lila mit weißer Schrift, Chips weiß
		$q . '.mxtf-chat{background:#ece6f9!important;border:1px solid ' . $r . '!important;border-top:4px solid #d9b95f!important;border-radius:16px!important;padding:14px!important}',
		$q . '.mxtf-m.a{background:#fff!important;border:1px solid ' . $r . '!important;color:' . $t . $tx . $t . '!important}',
		$q . '.mxtf-m.u,' . $q . '.mxtf-m.u *{background:#4a3a8a!important;color:#fff' . $tx . '#fff!important}',
		// Seit 1.637.1: Kopf der Karten (Beginn, Schritt, Ende) tiefes Indigo mit goldener Linie und weißer Schrift; Nutzer-Sprechblase überall weiß auf Lila
		$q . '.mxtf-fertig.mxtf-fertig.mxtf-fertig.mxtf-fertig.mxtf-fertig .mxtf-fh{background:linear-gradient(135deg,#2d1f6b,#4a3a8a)!important;border-bottom:3px solid #d9b95f}',
		$q . '.mxtf-fertig.mxtf-fertig.mxtf-fertig.mxtf-fertig.mxtf-fertig .mxtf-fh,' . $q . '.mxtf-fertig.mxtf-fertig.mxtf-fertig.mxtf-fertig.mxtf-fertig .mxtf-fh *{color:#fff' . $tx . '#fff!important}',
		$q . '.mxtf-fertig.mxtf-fertig.mxtf-fertig .mxtf-fn,' . $q . '.mxtf-fertig.mxtf-fertig.mxtf-fertig .mxtf-fn *{color:' . $t . '!important;-webkit-text-fill-color:' . $t . '!important}',
		$q . '.mxtf-m.u.u.u.u.u,' . $q . '.mxtf-m.u.u.u.u.u *{background:#4a3a8a!important;color:#fff' . $tx . '#fff!important}',
		$q . '.mxtf-chips button{background:#fff!important;border:1px solid #b7a9e3!important;color:' . $t . $tx . $t . '!important}',
		$q . '.mxtf-in{background:transparent!important}',
		// Das alte Vierer-Menü fällt weg, die Reiter oben übernehmen
		$q . '.mxhub-g{display:block!important;height:0!important;min-height:0!important;margin:0!important;padding:0!important;border:0!important;overflow:hidden!important;visibility:hidden!important}', // bleibt als unsichtbarer Anker für #mxtf-hub, sonst springt die App ins Leere
		// Fortschrittsbalken
		$q . '.mxk-card>div[style*="e6e0fa"]{background:#d8cff2!important}',
		// Handy: Reiter oben, volle Breite
		'@media(max-width:700px){' . $q . '.mxtf-hub{grid-template-columns:1fr}}',
	);
	return '<style>' . implode( '', $f ) . '</style>';
}

// Rahmen um jede Alma-Seite (Mentor-Portal-Zugang vorausgesetzt)
function mxal_rahmen( $x ) {
	if ( ! is_string( $x ) || '' === $x ) { return $x; }
	try { return mxal_rahmen_roh( $x ); } catch ( \Throwable $e ) { return $x; } // geht im Rahmen etwas schief, kommt die Seite wie früher
}
function mxal_rahmen_roh( $x ) {
	$v = isset( $_GET['v'] ) ? sanitize_key( wp_unslash( $_GET['v'] ) ) : '';
	if ( in_array( $v, array( 'thema', 'gedaechtnis', 'themen', 'weg' ), true ) && function_exists( 'mxtf_weg_start' ) ) { $pre = mxtf_weg_start(); if ( '' !== $pre && false !== strpos( $x, $pre ) ) { $x = str_replace( $pre, '', $x ); } } // Mein Weg und Was passt heute stehen nur auf Start (Kurs-Start), nicht in Mein Raum
	if ( false !== strpos( $x, 'noch geschlossen' ) || ! empty( $GLOBALS['mxb_frag'] ) ) { return $x; } // seit 1.643.0: die Bühne holt nur den Inhalt ohne Rahmen
	$t = isset( $_GET['t'] ) ? sanitize_key( wp_unslash( $_GET['t'] ) ) : '';
	$css = function_exists( 'mxkt_reiter_css_js' ) ? preg_replace( '~<script\b.*?</script>~s', '', mxkt_reiter_css_js() ) : '';
	$sf = function_exists( 'mxkt_l_css' ) ? '' : '';
	return $css . mxal_css() . '<div class="mxkt mxal">' . mxal_kopf_html() . mxal_reiter_html( $v, $t ) . $x . '</div>';
}
add_filter( 'mxco_ansicht', function ( $x, $ans, $uid ) {
	return 'transformation' === $ans ? mxal_rahmen( $x ) : $x;
}, 60, 3 );
