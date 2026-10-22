<?php
/* Matrixxer Core – Modul: "Was ist neu?" – ausklappbare Zeile mit allen Neuerungen (Roadmap rückwärts) auf der Übersicht in Community und App.
   Neue Einträge oben in mxnw_liste() ergänzen: Datum (Y-m-d) => Liste von Texten. Ein Tag = ein Block. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function mxnw_liste() {
	return array(
		'2026-10-22' => array(
			'<b>Privates Tagebuch</b> (in Erprobung): ein Tagebuch nur für dich, zusammengestellt aus Bausteinen. Stimmung, Energie, Ernährung, Trigger, Beziehung, Körper, Zyklus und tägliche Praxis zum Abhaken. Die Auswertung „Was fällt auf?“ zeigt Muster.',
			'Das bisherige Tagebuch heißt jetzt <b>Journal</b> und gehört zum 52-Wochen-Programm.',
			'<b>Wandel</b> (in Erprobung): Bereich für die innere Arbeit mit Themen, geführten Sitzungen und Gesprächen zum Nachlesen.',
		),
		'2026-10-21' => array(
			'<b>52-Wochen-Programm</b> als erste Kachel mit eigener Seite: Einführung, Fortschritt und „Weiter“ zur aktuellen Woche.',
			'Gleiche Kacheln in gleicher Reihenfolge am Computer, am Handy und in der App. Der Handy-Browser zeigt die App-Ansicht.',
			'<b>Mein Konto</b> neu geordnet: Menü links in Gruppen, Kontodetails und Passwort getrennt, Kacheln für Meine Zugänge, Meine Kurse und Community.',
			'<b>Mein Fortschritt</b> neu: Woche, Übungen, Level, Abzeichen und Reise als Kacheln, dazu eine Erklärung der Level.',
			'<b>Mein Tagesritual</b> und <b>Meine Reise</b> neu gestaltet, Meine Woche übersichtlicher.',
			'Beiträge nach Woche sortiert, Einträge nach Jahr, Monat und Woche. Zähler schmaler (am Handy 3, am Computer 6).',
			'Fragen an FLUX nach Wochen geordnet.',
			'<b>Mediathek</b> mit Onlinekongress, Interviews und Frequenzen.',
			'<b>Aktivierungscodes</b> für Essenzen und Transmissionen im Kundenbereich.',
			'Käufe schalten Kurse und Zugänge zuverlässiger frei.',
			'Fußbereich am Handy kompakter.',
		),
		'2026-10-20' => array(
			'<b>Traumprotokoll</b>: Schnelleintrag mit einem Feld, freie Eindrucksfelder (Bilder, Düfte, Gefühle), Details-Bereich und Träume für ein früheres Datum nachtragen.',
			'<b>Einschlaf-Ritual</b>: Abend-Intention, passende Frequenz, Traumzeichen, Auswertung nach Woche und Monat sowie Wochenrückblick. Traumjournal und Intention nebeneinander.',
			'<b>Atemübungen</b> mit Erklärungen, Buteyko-Hinweis, drei Stufen-Trainings, Atemzügen und Restzeit.',
			'<b>Dankbarkeit</b> als dritter Zähler und als fünfte Wochen-Challenge.',
			'Community und App übersichtlicher, mit Mein Bereich und Tagesritual.',
			'<b>Wissens-Assistent</b> (in Erprobung): beantwortet Fragen aus Blog, Videos und Büchern von Nicki und Jonathan.',
		),
		'2026-10-19' => array(
			'Mein Konto zeigt <b>Meine Zugänge</b> ganz oben.',
		),
	);
}

function mxnw_neuester() { $k = array_keys( mxnw_liste() ); rsort( $k ); return $k ? $k[0] : ''; }
function mxnw_html() {
	if ( ! is_user_logged_in() ) { return ''; }
	$uid = get_current_user_id(); $neu = mxnw_neuester(); $gesehen = (string) get_user_meta( $uid, 'mxnw_gesehen', true );
	$ist_neu = $neu && $gesehen < $neu;
	$l = mxnw_liste(); krsort( $l );
	$h = '<style>.mxnw{margin:0 0 14px;border-radius:16px;border:1px solid rgba(124,77,255,.45);background:rgba(124,77,255,.12);color:inherit;line-height:1.5}'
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
// Community-Übersicht: direkt über den Kacheln (nur Startseite, nicht auf Unterseiten)
add_filter( 'mxco_oben', function ( $h, $uid ) {
	$a = isset( $_GET['ansicht'] ) ? sanitize_key( wp_unslash( $_GET['ansicht'] ) ) : '';
	if ( '' !== $a ) { return $h; }
	return $h . mxnw_html();
}, 999, 2 );
