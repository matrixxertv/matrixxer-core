<?php
/* Matrixxer Core – Modul: "Was ist neu?" – ausklappbare Zeile mit allen Neuerungen (Roadmap rückwärts) auf der Übersicht in Community und App.
   Neue Einträge oben in mxnw_liste() ergänzen: Datum (Y-m-d) => Liste von Texten. Ein Tag = ein Block. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function mxnw_liste() {
	$l = mxnw_liste_roh();
	if ( current_user_can( 'manage_options' ) ) { return $l; }
	// Eintraege zu privaten Bereichen (Logbuch, Wandel, Klartraum, Wissens-KI, Portal) sehen nur Admins
	foreach ( $l as $d => $items ) {
		$items = array_values( array_filter( $items, function ( $t ) { return ! preg_match( '/^<b>(Klartraum|Logbuch|Wandel|Wissens|Portal)/u', $t ); } ) );
		if ( $items ) { $l[ $d ] = $items; } else { unset( $l[ $d ] ); }
	}
	return $l;
}
function mxnw_liste_roh() {
	return array(
		'2026-10-22' => array(
			'<b>Klartraum-Unterricht</b>: die Lehrerin heißt fest Luna. Neu: Nachtlabor mit Tagesplan „Mein Tag im Kloster“, Reality-Check-Zähler, Wecker-Plan, Fortschrittskurve, Traumzeichen und Wochenrückblick mit Luna. Lektionen öffnen sich nacheinander, aus der Diagnose wurde die Bestandsaufnahme.',
			'<b>Wandel</b>: die Begleiterin heißt fest Alma.',
			'<b>Portal</b>: der Kostenzähler liegt jetzt im Admin-Bereich, die Portal-Kachel steht auf jeder Seite neben Admin.',
			'<b>Portal</b>: eigener, privater Bereich mit Wissens-KI, Wandel, Klartraum-Unterricht und Übungsreihen, oben der Knopf zurück zur Community und die sechs Zähler. Neu dazu: der Kostenzähler, der die KI-Kosten in US-Dollar zeigt.',
			'<b>Klartraum-Unterricht</b> (in Erprobung): Einzelunterricht mit einem Traumlehrer. Diagnose, was blockiert, dann Lektionen und Trainings über mehrere Tage mit täglichem Check-in: Traumerinnerung, 16 Reality Checks, Auslöser und Sätze vor dem Einschlafen, 10 Klartraum-Techniken, Klarträume halten. Ranglisten zeigen, was bei dir wirkt, und der Lehrer kann eigene Übungen in den Lehrplan setzen.',
			'<b>Logbuch</b>, Baustein Beziehung: getrennt festhalten, wie sich die Nähe angefühlt hat und wie es tatsächlich war.',
			'Das Geschenke-Banner erwähnt jetzt auch Zähler, Level, Abzeichen und Mein Fortschritt.',
			'<b>Logbuch</b>: bei jeder Mahlzeit ausklappbar „Wie hat mein Körper reagiert?“, im Baustein Körper neu Schlafdauer, „genug Schlaf?“ und Gesamtgefühl des Körpers, alle 1-bis-5-Skalen mit Mitte beschriftet.',
			'Auf <b>Woche &amp; Journal</b> stehen ganz unten zwei aufklappbare Spalten: <b>Über das Programm</b> mit allen Erklärungen und <b>Das Programm im Detail</b> mit allen 52 Wochen nach Themen.',
			'<b>Logbuch</b> (in Erprobung): dein Tagebuch, Körper und Muster nur für dich. Oben der klassische Tagebucheintrag, darunter aufklappbare Bausteine. Stimmung, Energie, Gefühle, Zyklus mit Prognose (aus Periodenbeginn, Periodenende und bestätigtem Eisprung), Ernährung mit Mahlzeiten und Fasten, mehrere Trigger am Tag mit Uhrzeit, Beziehung, Körper, Nahrungsergänzungen nach Einnahmezeit und tägliche Praxis zum Abhaken. Die Auswertung „Was fällt auf?“ verbindet die Bausteine und zeigt Muster.',
			'Das Tagebuch zum 52-Wochen-Programm heißt jetzt <b>Journal</b> und steht zusammen mit der Wochenübung unter <b>Woche &amp; Journal</b>.',
			'<b>Wandel</b> (in Erprobung): Bereich für die innere Arbeit mit Themen, geführten Sitzungen und Gesprächen zum Nachlesen.',
		),
		'2026-10-21' => array(
			'<b>52-Wochen-Programm</b> als eigener Bereich mit Einführung, Fortschritt und „Weiter“ zur aktuellen Woche.',
			'<b>Mein Fortschritt</b> mit Woche, Übungen, Level, Abzeichen und Reise, dazu eine Erklärung der Level.',
			'Beiträge nach Woche sortiert, Einträge nach Jahr, Monat und Woche.',
			'<b>Mediathek</b> mit Onlinekongress, Interviews und Frequenzen.',
			'<b>Aktivierungscodes</b> für Essenzen und Transmissionen im Kundenbereich.',
		),
		'2026-10-20' => array(
			'<b>Traumprotokoll</b>: Schnelleintrag mit einem Feld, freie Eindrucksfelder (Bilder, Düfte, Gefühle), Details-Bereich und Träume für ein früheres Datum nachtragen.',
			'<b>Einschlaf-Ritual</b>: Abend-Intention, passende Frequenz, Traumzeichen, Auswertung nach Woche und Monat sowie Wochenrückblick.',
			'<b>Atemübungen</b> mit Erklärungen, Buteyko-Hinweis, drei Stufen-Trainings, Atemzügen und Restzeit.',
			'<b>Dankbarkeit</b> als dritter Zähler und als fünfte Wochen-Challenge.',
			'<b>Wissens-Assistent</b> (in Erprobung): beantwortet Fragen aus Blog, Videos und Büchern von Nicki und Jonathan.',
		),
	);
}

// Kachel neben "Hallo" (App und Handy): kleine Kachel, die Liste klappt darunter über die ganze Breite auf
function mxnw_kachel() {
	if ( ! is_user_logged_in() ) { return array( '', '' ); }
	$uid = get_current_user_id(); $neu = mxnw_neuester(); $ist_neu = $neu && (string) get_user_meta( $uid, 'mxnw_gesehen', true ) < $neu;
	$l = mxnw_liste(); krsort( $l ); $in = '';
	foreach ( $l as $d => $items ) { $in .= '<h4>' . esc_html( date_i18n( 'j. F Y', strtotime( $d . ' 12:00' ) ) ) . '</h4><ul>'; foreach ( $items as $t ) { $in .= '<li>' . wp_kses( $t, array( 'b' => array() ) ) . '</li>'; } $in .= '</ul>'; }
	$css = '<style>.mxa-top{display:grid;grid-template-columns:minmax(0,2fr) minmax(0,1fr);gap:10px;margin-bottom:14px;align-items:stretch}.mxa-top>.mxa-kopf{margin:0!important}'
		. '.mxa button.mxnw-k{position:relative;display:flex;flex-direction:column;justify-content:center;align-items:flex-start;gap:6px;padding:14px 12px;border-radius:22px;border:1px solid rgba(255,255,255,.14);background:radial-gradient(160px 120px at 90% 0,rgba(243,210,122,.28),transparent 70%),#0b0720;color:#fff;font:inherit;text-align:left;cursor:pointer;width:100%}'
		. '.mxa button.mxnw-k .i{font-size:26px;line-height:1}.mxa button.mxnw-k b{font-size:15.5px;line-height:1.2;color:#fff}.mxa button.mxnw-k small{font-size:12.5px;color:#cfc8ff}.mxa button.mxnw-k[aria-expanded=true]{border-color:#f3d27a}'
		. '.mxa .mxnw-k .mxnw-neu{position:absolute;top:10px;right:10px;padding:2px 8px;border-radius:999px;background:#d03a38;color:#fff;font-size:11px;font-weight:800}'
		. '.mxa .mxnw-p{margin:0 0 14px;padding:4px 18px 16px;border-radius:20px;border:1px solid #b9a6f5;background:#efe9ff;color:#14112b;line-height:1.5;font-size:15px}.mxa .mxnw-p *{color:#14112b!important}.mxa .mxnw-p h4{margin:14px 0 6px;font-size:15px;font-weight:800;opacity:.85}.mxa .mxnw-p ul{margin:0;padding-left:20px}.mxa .mxnw-p li{margin:0 0 6px}</style>';
	$k = '<button type="button" class="mxnw-k" id="mxnw-k" aria-expanded="false" aria-controls="mxnw-p"><span class="i">&#10024;</span><b>Was ist neu?</b><small>Antippen</small>' . ( $ist_neu ? '<span class="mxnw-neu">Neu</span>' : '' ) . '</button>';
	$p = '<div class="mxnw-p" id="mxnw-p" hidden>' . $in . '</div><script>(function(){var k=document.getElementById("mxnw-k"),p=document.getElementById("mxnw-p");if(!k||!p)return;var g=' . ( $ist_neu ? 'false' : 'true' ) . ';k.addEventListener("click",function(){var o=p.hidden;p.hidden=!o;k.setAttribute("aria-expanded",o?"true":"false");k.querySelector("small").textContent=o?"Schließen":"Antippen";if(o){p.scrollIntoView({behavior:"smooth",block:"nearest"});}if(o&&!g){g=true;var b=k.querySelector(".mxnw-neu");if(b)b.remove();var f=new FormData();f.append("action","mxnw_gesehen");f.append("n","' . esc_js( wp_create_nonce( 'mxnw' ) ) . '");try{fetch("' . esc_js( admin_url( 'admin-ajax.php' ) ) . '",{method:"POST",credentials:"same-origin",body:f})}catch(e){}}});})();</script>';
	return array( $css . $k, $p );
}
function mxnw_neuester() { $k = array_keys( mxnw_liste() ); rsort( $k ); return $k ? $k[0] : ''; }
function mxnw_html() {
	if ( ! is_user_logged_in() ) { return ''; }
	$uid = get_current_user_id(); $neu = mxnw_neuester(); $gesehen = (string) get_user_meta( $uid, 'mxnw_gesehen', true );
	$ist_neu = $neu && $gesehen < $neu;
	$l = mxnw_liste(); krsort( $l );
	$h = '<style>.mxnw{margin:0 0 14px;border-radius:16px;border:1px solid #b9a6f5;background:#efe9ff!important;color:#14112b!important;line-height:1.5}.mxnw *{color:#14112b!important}.mxnw .mxnw-neu{color:#fff!important}'
		. '.mxnw summary{cursor:pointer;list-style:none;display:flex;align-items:center;justify-content:space-between;gap:10px;padding:14px 18px;font-weight:700;font-size:17px}'
		. '.mxnw summary::-webkit-details-marker{display:none}.mxnw summary::after{content:"\25BE";font-size:16px;transition:transform .2s}.mxnw[open] summary::after{transform:rotate(180deg)}'
		. '.mxnw .mxnw-neu{display:inline-block;margin-left:8px;padding:2px 9px;border-radius:999px;background:#d03a38;color:#fff;font-size:12px;font-weight:800;vertical-align:middle}'
		. '.mxnw .mxnw-in{padding:0 18px 16px;font-size:15.5px}.mxnw .mxnw-in h4{margin:14px 0 6px;font-size:15px;opacity:.85;font-weight:800}.mxnw .mxnw-in ul{margin:0;padding-left:20px}.mxnw .mxnw-in li{margin:0 0 6px}'
		. '</style><details class="mxnw" id="mxnw"><summary><span>&#10024; Was ist neu?' . ( $ist_neu ? '<span class="mxnw-neu">Neu</span>' : '' ) . '</span></summary><div class="mxnw-in">';
	foreach ( $l as $d => $items ) {
		$h .= '<h4>' . esc_html( date_i18n( 'j. F Y', strtotime( $d . ' 12:00' ) ) ) . '</h4><ul>';
		foreach ( $items as $t ) { $h .= '<li>' . wp_kses( $t, array( 'b' => array() ) ) . '</li>'; }
		$h .= '</ul>';
	}
	$h .= '</div></details>';
	if ( $ist_neu ) {
		$h .= '<script>(function(){var d=document.getElementById("mxnw");if(!d)return;d.addEventListener("toggle",function(){if(!d.open)return;var b=d.querySelector(".mxnw-neu");if(b)b.remove();var f=new FormData();f.append("action","mxnw_gesehen");f.append("n","' . esc_js( wp_create_nonce( 'mxnw' ) ) . '");try{fetch("' . esc_js( admin_url( 'admin-ajax.php' ) ) . '",{method:"POST",credentials:"same-origin",body:f})}catch(e){}},{once:true});})();</script>';
	}
	return $h;
}
add_action( 'wp_ajax_mxnw_gesehen', function () {
	check_ajax_referer( 'mxnw', 'n' ); update_user_meta( get_current_user_id(), 'mxnw_gesehen', mxnw_neuester() ); wp_send_json_success();
} );
// Community-Startseite: unter der letzten Kachel, über dem Ideen-Kasten (Priorität 98, der Ideen-Kasten hängt bei 99 an)
add_filter( 'the_content', function ( $c ) {
	if ( ! function_exists( 'mxco_is_page' ) || ! mxco_is_page() || ! in_the_loop() || ! is_main_query() || ! is_user_logged_in() ) { return $c; }
	if ( ! empty( $_GET['ansicht'] ) || ! empty( $_GET['bereich'] ) ) { return $c; }
	return $c . '<div style="max-width:1040px;margin:26px auto 0">' . mxnw_html() . '</div>';
}, 98 );
