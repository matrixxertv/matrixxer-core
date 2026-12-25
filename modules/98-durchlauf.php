<?php
/**
 * Matrixxer Core: Tiefengespräch im Beobachter (Funktionen mxdk_, Ajax-Aktion mxdl), Test, nur für Administratoren.
 * Dritter Reiter in der Kachel Beobachter (neben Aspekte und Realitätssprünge): ein KI-geführtes Gespräch NUR für Trigger
 * (plötzlich ausgelöste Reaktionen). Gewöhnliche Rollen- oder Situationswechsel gehören nicht hierher.
 *
 * Ein Prozess in neun Phasen, der die drei Bereiche (Aspekte/Trigger, Glaubenssätze, Integration) zu einem Ganzen verbindet:
 * Ankommen, Trigger und Aspekt, Glaubenssatz herauskristallisieren, Ursprung und Wahrheitsprüfung, Muster, Integration (Gespräch mit dem Aspekt),
 * Verankern (neuer Satz, wahres Selbst, Wenn-dann), Abschluss. Ziel: am Ende geheilter als am Anfang (Belastung und Glaubensstärke vorher/nachher).
 *
 * Gespeichert wird laufend, nach jeder Runde, direkt an den richtigen Stellen (Trigger mit Selbsterkenntnis, Aspektwechsel, Glaubenssatz, Integration),
 * alles trägt die Kennung des Tiefengesprächs ('dl'), der Trigger zeigt auf den Glaubenssatz ('gid'), der Glaubenssatz auf seine Trigger ('tl').
 * Zusätzlich liegt jedes Gespräch im Protokoll (Nutzer-Meta mxdl_chats) und der Heilungsverlauf in mxdl_heil.
 *
 * Drei Teile (Feld 'teil' am Gespräch, ohne Angabe Teil 1):
 *   Deep Dive 1  Trigger verarbeiten (der Ablauf oben). Neu: ALLE Glaubenssätze, die im Gespräch auftauchen, werden festgehalten (Antwortfeld "saetze").
 *   Deep Dive 2  Die zwei Seiten eines Aspekts: die Angst, die er tarnt, wofür er dient, sein Gegenpol (hier analysiert ihn die KI), beide Seiten
 *                zusammenbringen, dann hinter die Angst (Urangst) zur Freiheit. Das Ergebnis steht im Profil des Aspekts (user_meta mxbn_p).
 *   Deep Dive 3  Alle Glaubenssätze: Thema für Thema werden auch versteckte und kleine Sätze herausgearbeitet und einem Oberthema, einem Obersatz
 *                (Feld 'ob' am Glaubenssatz) und einem Aspekt zugeordnet.
 */
defined( 'ABSPATH' ) || exit;
require_once dirname( __DIR__ ) . '/includes/glaubenskarte.php';

function mxdk_ok() {
	return is_user_logged_in() && ( function_exists( 'mxp_hat_zugang' ) ? mxp_hat_zugang( 'durchlauf' ) : current_user_can( 'manage_options' ) ) && function_exists( 'mxbo_alle' ) && function_exists( 'mxbo_aspekte' ) && function_exists( 'mxbo_glaub_themen' ) && function_exists( 'mxbo_t_speichern' ) && function_exists( 'mxw_claude' );
}
// Felder, die die KI aus dem Gespräch festhält (Schlüssel => [Beschriftung, maximale Länge])
// Beendet: von der KI gemeldet oder Belastung danach, Mitnehmen und Loslassen festgehalten
function mxdk_beendet( $s ) {
	return ! empty( $s['fertig'] ); // beendet wird nur noch per Knopf „Tiefengespräch beenden“, nachdem die Person bestätigt hat
}
// Die drei Teile: Nummer => [Name, Untertitel, Erklärung, Start-Knopf, kurzer Name für den Reiter]
function mxdk_teile() {
	return array(
		1 => array( 'Deep Dive 1', 'Trigger verarbeiten', 'Etwas hat dich getriggert? Vom Trigger über den Aspekt und den Glaubenssatz bis zur Integration. Jeder Glaubenssatz, der auftaucht, wird festgehalten.', 'Jetzt verarbeiten', 'Trigger' ),
		2 => array( 'Deep Dive 2', 'Die zwei Seiten', 'Ein Aspekt in der Tiefe: welche Angst er tarnt, wofür er dient, sein Gegenpol. Dann beide Seiten zusammenbringen und hinter die Angst schauen, zur Freiheit.', 'Aspekt vertiefen', 'Zwei Seiten' ),
		3 => array( 'Deep Dive 3', 'Alle Glaubenssätze', 'Thema für Thema: Auch versteckte und kleine Glaubenssätze werden herausgearbeitet und einem Oberthema, einem Obersatz und einem Aspekt zugeordnet.', 'Glaubenssätze finden', 'Glaubenssätze' ),
		// Seit 1.693.0: Alma führt auch Aspektarbeit und Widerstände (Nummer 4 bleibt dem Formular „Selbst eintragen“)
		5 => array( 'Aspektarbeit', 'Gespräch mit einem Aspekt', 'Du sprichst mit dem Aspekt, der gerade querschießt oder dich blockiert: was er für dich erreichen will, wovor er Angst hat und was er von dir braucht. Dann trefft ihr eine Vereinbarung.', 'Mit einem Aspekt sprechen', 'Aspektarbeit' ),
		6 => array( 'Widerstände', 'Widerstände ansehen und auflösen', 'Wogegen du dich innerlich wehrst, wie du ausweichst und welche Angst dahintersteckt. Dann löst du den Widerstand Schritt für Schritt auf.', 'Widerstand ansehen', 'Widerstände' ),
	);
}
function mxdk_teil( $s ) { $t = is_array( $s ) ? (int) ( $s['teil'] ?? 1 ) : (int) $s; return isset( mxdk_teile()[ $t ] ) ? $t : 1; }
// So viele Glaubenssätze hebt die App je Person auf (Deep Dive 3 kann sehr viele finden)
function mxdk_gs_max() { return function_exists( 'mxbo_gs_max' ) ? (int) mxbo_gs_max() : 3000; }
function mxdk_felder() {
	return array(
		// Deep Dive 2: die zwei Seiten eines Aspekts
		'p_vor' => array( '🎚 Wie stark er mich gerade steuert (0 bis 10)', 2 ), 'p_zeigt' => array( '🎭 So zeigt er sich', 400 ), 'p_dient' => array( '🛡 Wofür er dient: der Vorteil für mein Ego', 400 ), 'p_kostet' => array( '💸 Was er mich kostet', 400 ),
		'p_angst' => array( '😶 Die Angst, die er tarnt', 300 ), 'p_angst_tief' => array( '🌊 Die Angst darunter', 300 ),
		'p_pol' => array( '⚖️ Sein Gegenpol (seine Stärke)', 200 ), 'p_poldient' => array( '🌟 Wofür der Gegenpol dient', 400 ), 'p_pol_lebe' => array( '✅ Wo ich den Gegenpol schon lebe', 400 ), 'p_pol_meide' => array( '🚫 Wo ich ihn meide', 400 ),
		'p_signal' => array( '🚦 Mein Frühsignal (woran ich merke, dass er ans Steuer will)', 300 ), 'p_rat' => array( '🎁 Sein Rat an mich, wenn er auf meiner Seite ist', 400 ), 'p_gegen_a' => array( '↔️ Satz der einen Seite (der Aspekt)', 200 ), 'p_gegen_b' => array( '↔️ Satz der anderen Seite (der Gegenpol)', 200 ), 'p_gegen_merk' => array( '↔️ Was ich zwischen den beiden Sätzen bemerke', 500 ), 'p_harmonie' => array( '🤝 Wenn beide Seiten da sein dürfen', 500 ), 'p_situation' => array( '📍 Eine Situation in den nächsten Tagen', 300 ), 'p_satz' => array( '✨ Mein Satz für beide Seiten', 300 ),
		'p_urangst' => array( '🌑 Die Urangst dahinter', 400 ), 'p_trennung' => array( '🔗 Wovon ich mich getrennt erlebe', 400 ), 'p_beobachter' => array( '👁 Was der Beobachter sieht', 400 ),
		'p_freiheit' => array( '🕊 Was frei wird', 500 ), 'p_wahl' => array( '🎯 Meine freie Entscheidung beim nächsten Mal', 300 ), 'p_stufe' => array( '🪜 Wo ich jetzt mit ihm stehe', 20 ), 'p_nach' => array( '🎚 Wie stark er mich jetzt steuert (0 bis 10)', 2 ),
		// Deep Dive 3: alle Glaubenssätze
		'g_thema' => array( '🏷 Oberthema dieses Gesprächs', 200 ), 'g_unter' => array( '🧩 Unterthema dieses Gesprächs', 200 ), 'g_bereiche' => array( '🔎 Schon durchgegangen (Suchfragen)', 600 ), 'g_offen' => array( '🎯 Geschätzt noch offene Sätze zu diesem Unterthema', 3 ), 'g_stand' => array( '📊 Stand des Unterthemas (weiter oder ausgeschöpft)', 30 ), 'g_obersaetze' => array( '🗂 Die tragenden Obersätze', 900 ), 'g_kern' => array( '🔑 Mein Kernsatz, den ich als Nächstes prüfe', 300 ), 'g_weiter' => array( '➡️ Damit geht es beim nächsten Mal weiter', 300 ),
		'staerke_vor' => array( '📈 Belastung am Anfang (0 bis 10)', 2 ), 'koerper' => array( '🫀 Im Körper', 200 ),
		'was' => array( '📝 Was hat mich getriggert', 600 ), 'wo' => array( '📍 Wo, mit wem, wann', 300 ), 'datum' => array( '📅 Tag des Ereignisses (JJJJ-MM-TT)', 10 ), 'aspekt' => array( '🎭 Aspekt, der reagiert hat', 200 ),
		'aspekt_name' => array( '🏷 So nenne ich ihn', 60 ), 'ausloeser' => array( '⚡ Auslöser (aus der Liste)', 300 ), 'reaktion' => array( '↩️ Meine Reaktion', 600 ), 'darunter' => array( '🌊 Was darunter lag', 600 ),
		'fakt' => array( '🎥 Was wirklich passiert ist (nur Tatsachen)', 400 ), 'annahme' => array( '💭 Meine Annahme dazu', 300 ), 'annahme_vor' => array( '❓ Wie sicher ich war, dass sie stimmt (0 bis 100 %)', 3 ), 'andere_deutung' => array( '🔄 Was es noch bedeuten könnte', 500 ), 'anteil' => array( '⚖️ Was mit mir zu tun hat und was nicht', 400 ), 'annahme_nach' => array( '❓ Wie sicher ich jetzt bin (0 bis 100 %)', 3 ),
		'glaubenssatz' => array( '💭 Glaubenssatz dahinter', 300 ), 'glaub_thema' => array( '🏷 Thema des Glaubenssatzes', 200 ),
		'glaub_quelle' => array( '🌱 Woher ich ihn kenne', 200 ), 'glaub_staerke' => array( '💪 Wie stark ich ihn glaube (1 bis 5)', 1 ), 'beweis_dafuer' => array( '⚖️ Was dafür spricht', 400 ), 'beweis_dagegen' => array( '⚖️ Was dagegen spricht', 400 ),
		'thema' => array( '🧩 Thema (Zuordnung)', 200 ), 'spiegel' => array( '🪞 Was mir das spiegelt', 600 ), 'warum' => array( '🌱 Warum ich es mir erschaffe', 600 ),
		'an_aspekt' => array( '🎭 Analyse: was der Aspekt wollte', 400 ), 'an_beobachter' => array( '👁 Analyse: Sicht des Beobachters', 400 ), 'an_wahres_selbst' => array( '✨ Analyse: gute Reaktion aus dem wahren Selbst', 400 ),
		'an_vergleich' => array( '🔎 Analyse: Vergleich und Muster', 500 ), 'an_rueckfrage' => array( '❓ Rückfrage', 400 ), 'an_uebung' => array( '🧪 Übung', 400 ),
		'blockiert' => array( '🚧 Was der Aspekt blockiert', 200 ), 'a1' => array( '🤝 Aspekt: Was willst du für mich erreichen?', 600 ), 'a2' => array( '🤝 Aspekt: Wovor hast du Angst?', 600 ), 'a3' => array( '🤝 Aspekt: Was brauchst du von mir?', 600 ),
		'vereinbarung' => array( '📜 Meine Vereinbarung mit ihm', 600 ), 'gefuehl' => array( '😌 Wie ich mich danach fühle', 200 ),
		'glaub_neu' => array( '✨ Neuer, hilfreicher Satz', 300 ), 'wahres_selbst' => array( '✨ Wie ich als wahres Selbst reagiere', 600 ), 'wenn_dann' => array( '🎯 Wenn-dann für das nächste Mal', 300 ), 'glaub_staerke_nach' => array( '💪 Wie stark ich den alten Satz jetzt glaube (1 bis 5)', 1 ),
		// Aspektarbeit und Widerstände (Teil 5 und 6)
		'w_gegen' => array( '🛡 Wogegen ich mich wehre (Gefühl, Gedanke, Situation, Mensch, Aufgabe, Körper)', 20 ), 'w_gefuehl' => array( '😶 Das Gefühl, gegen das ich mich wehre', 60 ), 'w_text' => array( '📝 Worum es geht', 300 ),
		'w_form' => array( '🔀 Wie ich ausweiche', 30 ), 'w_aspekt' => array( '🎭 Aspekt, der sich wehrt', 200 ), 'w_angst' => array( '🌊 Die Angst dahinter', 300 ), 'w_stand' => array( '🌿 Wie es sich jetzt anfühlt (fest, leichter, geloest)', 12 ), 'w_klar' => array( '💡 Was mir beim Auflösen klar wurde', 500 ),
		'w_muster' => array( '🔁 Kenne ich das schon (Muster, Trigger)', 200 ), 'w_analyse' => array( '🔍 Kleine Analyse: was sich in mir wehrt und warum', 600 ), 'w_abgrenzen' => array( '🚪 Was sich nach dem eigenen Anteil als nicht meins gezeigt hat', 300 ),
		'staerke_nach' => array( '📉 Belastung am Ende (0 bis 10)', 2 ), 'als_sit' => array( '📌 Als Situation beim Aspekt festgehalten (ja oder nein)', 20 ), 'mitnehmen' => array( '🎁 Das nehme ich mit', 600 ), 'loslassen' => array( '🕊 Das darf ich loslassen', 300 ), 'spaeter' => array( '🔖 Das möchte ich mir später noch ansehen', 600 ),
	);
}
// Phasen des Ablaufs (feste Reihenfolge) mit den Feldern, die jeweils festgehalten werden, je Teil
function mxdk_sektionen( $teil = 1 ) {
	$teil = mxdk_teil( $teil );
	if ( 2 === $teil ) {
		return array(
			'ankommen' => array( '🧘 Ankommen', array( 'aspekt', 'aspekt_name', 'p_vor', 'koerper' ) ),
			'seite' => array( '🎭 Die eine Seite', array( 'p_zeigt', 'p_dient', 'p_kostet' ) ),
			'angst' => array( '😶 Die Angst dahinter', array( 'p_angst', 'p_angst_tief' ) ),
			'gegenpol' => array( '⚖️ Der Gegenpol', array( 'p_pol', 'p_poldient', 'p_pol_lebe', 'p_pol_meide' ) ),
			'integration' => array( '🤝 Beide Seiten', array( 'p_gegen_a', 'p_gegen_b', 'p_gegen_merk', 'p_harmonie', 'p_situation', 'p_satz' ) ),
			'urangst' => array( '🌑 Urangst', array( 'p_urangst', 'p_trennung', 'p_beobachter' ) ),
			'freiheit' => array( '🕊 Freiheit', array( 'p_freiheit', 'p_wahl', 'p_signal', 'p_rat', 'p_stufe' ) ),
			'abschluss' => array( '✅ Abschluss', array( 'p_nach', 'mitnehmen', 'loslassen', 'spaeter' ) ),
		);
	}
	if ( 5 === $teil ) {
		return array(
			'ankommen' => array( '🧘 Ankommen', array( 'aspekt', 'aspekt_name', 'blockiert', 'wo' ) ),
			'gespraech' => array( '🤝 Das Gespräch', array( 'a1', 'a2', 'a3' ) ),
			'vereinbarung' => array( '📜 Vereinbarung', array( 'vereinbarung', 'gefuehl' ) ),
			'abschluss' => array( '✅ Abschluss', array( 'mitnehmen', 'loslassen', 'spaeter' ) ),
		);
	}
	if ( 6 === $teil ) {
		return array(
			'ankommen' => array( '🧘 Ankommen', array( 'w_gegen', 'w_gefuehl', 'w_text' ) ),
			'ausweichen' => array( '🔍 Verstehen', array( 'w_form', 'w_aspekt', 'w_angst', 'w_muster', 'w_analyse' ) ),
			'aufloesen' => array( '🌿 Auflösen', array( 'w_abgrenzen', 'w_klar', 'w_stand' ) ),
			'abschluss' => array( '✅ Abschluss', array( 'mitnehmen', 'loslassen', 'spaeter' ) ),
		);
	}
	if ( 3 === $teil ) {
		return array(
			'ankommen' => array( '🏷 Thema', array( 'g_thema', 'g_unter', 'aspekt' ) ),
			'sammeln' => array( '🔎 Herausarbeiten', array( 'g_bereiche', 'g_offen', 'g_stand' ) ),
			'ordnen' => array( '🗂 Ordnen', array( 'g_obersaetze' ) ),
			'abschluss' => array( '✅ Abschluss', array( 'g_kern', 'g_weiter', 'mitnehmen', 'spaeter' ) ),
		);
	}
	return array(
		'ankommen' => array( '🧘 Ankommen', array( 'staerke_vor', 'koerper' ) ),
		'trigger' => array( '⚡ Trigger und Aspekt', array( 'was', 'wo', 'datum', 'aspekt', 'aspekt_name', 'ausloeser', 'reaktion', 'darunter' ) ),
		'wahrheit' => array( '🔍 Wahrheit prüfen', array( 'fakt', 'annahme', 'annahme_vor', 'andere_deutung', 'anteil', 'annahme_nach' ) ),
		'glaub' => array( '💭 Glaubenssatz', array( 'glaubenssatz', 'glaub_thema' ) ),
		'ursprung' => array( '🌱 Ursprung und Prüfung', array( 'glaub_quelle', 'glaub_staerke', 'beweis_dafuer', 'beweis_dagegen' ) ),
		'muster' => array( '🔎 Muster', array( 'thema', 'spiegel', 'warum', 'an_aspekt', 'an_beobachter', 'an_wahres_selbst', 'an_vergleich', 'an_rueckfrage', 'an_uebung' ) ),
		'integration' => array( '🤝 Integration', array( 'blockiert', 'a1', 'a2', 'a3', 'vereinbarung', 'gefuehl' ) ),
		'verankern' => array( '✨ Verankern', array( 'glaub_neu', 'wahres_selbst', 'wenn_dann', 'glaub_staerke_nach' ) ),
		'abschluss' => array( '✅ Abschluss', array( 'staerke_nach', 'als_sit', 'mitnehmen', 'loslassen', 'spaeter' ) ),
	);
}
// Die Felder eines Teils in der Reihenfolge der Phasen (für die Liste der erlaubten Felder im Prompt)
function mxdk_felder_teil( $teil ) {
	$f = mxdk_felder(); $o = array();
	foreach ( mxdk_sektionen( $teil ) as $sk ) { foreach ( $sk[1] as $k ) { if ( isset( $f[ $k ] ) ) { $o[ $k ] = $f[ $k ]; } } }
	return $o;
}
// Grenzen gegen Missbrauch und hohe Kosten: Antworten pro Tiefengespräch, KI-Aufrufe und neue Tiefengespräche pro Tag, Länge einer Eingabe
function mxdk_max_u() { return 50; }
function mxdk_max_tag() { return 120; }
function mxdk_max_starts() { return 8; }
function mxdk_max_text() { return 600; }
// Ein kompletter Durchlauf am Stück darf nie am Tageslimit zerbrechen: Dort gilt eine eigene, höhere Grenze (seit 1.996.2)
function mxdk_max_tag_kd() { return 260; }
function mxdk_tag_pruefen( $uid, $start, $kd = false ) {
	$t = get_user_meta( $uid, 'mxdl_tag', true ); $t = is_array( $t ) ? $t : array(); $h = wp_date( 'Y-m-d' ); $x = is_array( $t[ $h ] ?? null ) ? $t[ $h ] : array( 'c' => 0, 's' => 0 );
	if ( (int) $x['c'] >= ( $kd ? mxdk_max_tag_kd() : mxdk_max_tag() ) ) { return 'Für heute ist das Limit an KI-Antworten erreicht. Alles bisher Festgehaltene ist schon in deinen Reitern gespeichert. Morgen geht es weiter.'; }
	if ( $start && (int) $x['s'] >= mxdk_max_starts() * ( $kd ? 2 : 1 ) ) { return 'Für heute sind genug Deep Dives gestartet. Morgen geht es weiter.'; }
	return '';
}
function mxdk_tag_zaehlen( $uid, $start ) {
	$t = get_user_meta( $uid, 'mxdl_tag', true ); $t = is_array( $t ) ? $t : array(); $h = wp_date( 'Y-m-d' ); $x = is_array( $t[ $h ] ?? null ) ? $t[ $h ] : array( 'c' => 0, 's' => 0 );
	$x['c'] = (int) $x['c'] + 1; if ( $start ) { $x['s'] = (int) $x['s'] + 1; } $t[ $h ] = $x; update_user_meta( $uid, 'mxdl_tag', array_slice( $t, -3, null, true ) );
}
function mxdk_nu( $s ) { $n = 0; foreach ( (array) ( $s['msgs'] ?? array() ) as $m ) { if ( 'u' === ( $m['r'] ?? '' ) ) { $n++; } } return $n; }
function mxdk_laden( $uid ) { $a = get_user_meta( $uid, 'mxdl_chats', true ); return is_array( $a ) ? $a : array(); }
// Seit 1.980.1 geht kein Gespräch mehr verloren: Die 40 zuletzt benutzten liegen wie bisher in mxdl_chats, ältere wandern einzeln in eine eigene Ablage
// (Option mxdl_a_<Nutzer>_<Kennung>, wird nicht bei jedem Seitenaufruf geladen). Im Nutzer steht nur das Verzeichnis mxdl_arch (Kennung => Zeile fürs Protokoll).
function mxdk_arch_name( $uid, $id ) { return 'mxdl_a_' . (int) $uid . '_' . preg_replace( '/[^a-z0-9]/i', '', (string) $id ); }
function mxdk_arch( $uid ) { $a = get_user_meta( $uid, 'mxdl_arch', true ); return is_array( $a ) ? $a : array(); }
function mxdk_sichern( $uid, $all ) {
	uasort( $all, function ( $p, $q ) { return (int) ( $q['upd'] ?? 0 ) - (int) ( $p['upd'] ?? 0 ); } );
	$behalten = array_slice( $all, 0, 40, true ); $arch = mxdk_arch( $uid ); $vor = $arch; $weg = array();
	foreach ( array_slice( $all, 40, null, true ) as $id => $s ) {
		if ( ! is_array( $s ) || ! empty( $s['kein'] ) ) { continue; } // war kein Trigger: stand nie im Protokoll
		$nm = mxdk_arch_name( $uid, $id ); update_option( $nm, $s, false ); $da = get_option( $nm );
		if ( is_array( $da ) && ( $da['id'] ?? '' ) === ( $s['id'] ?? null ) ) { $arch[ $id ] = mxdk_zeile( $s ); } else { $behalten[ $id ] = $s; } // klappt die Ablage nicht, bleibt es am alten Platz
	}
	foreach ( array_keys( $behalten ) as $id ) { if ( isset( $arch[ $id ] ) ) { unset( $arch[ $id ] ); $weg[] = $id; } }
	update_user_meta( $uid, 'mxdl_chats', $behalten ); if ( $arch !== $vor ) { update_user_meta( $uid, 'mxdl_arch', $arch ); }
	foreach ( $weg as $id ) { delete_option( mxdk_arch_name( $uid, $id ) ); } // weitergeführt: liegt wieder vorn
}
// Holt ein älteres Gespräch aus der Ablage dazu (Öffnen, Weiterschreiben)
function mxdk_holen( $uid, $all, $id ) {
	if ( '' !== (string) $id && ! isset( $all[ $id ] ) && isset( mxdk_arch( $uid )[ $id ] ) ) { $s = get_option( mxdk_arch_name( $uid, $id ) ); if ( is_array( $s ) ) { $all[ $id ] = $s; } }
	return $all;
}
// Alle Gespräche samt Ablage (für „Alle Gespräche“, Suche und Datenexport)
function mxdk_laden_alle( $uid ) {
	$all = mxdk_laden( $uid ); foreach ( array_keys( mxdk_arch( $uid ) ) as $id ) { $all = mxdk_holen( $uid, $all, $id ); } return $all;
}
function mxdk_arch_loeschen( $uid, $id = '' ) {
	$a = mxdk_arch( $uid ); foreach ( '' !== (string) $id ? array( $id ) : array_keys( $a ) as $k ) { if ( isset( $a[ $k ] ) ) { delete_option( mxdk_arch_name( $uid, $k ) ); unset( $a[ $k ] ); } }
	update_user_meta( $uid, 'mxdl_arch', $a );
}
function mxdk_kurz( $t, $n ) { return mb_substr( trim( (string) $t ), 0, $n ); }
function mxdk_titel( $s ) {
	$d = (array) ( $s['daten'] ?? array() ); $a = trim( (string) ( $d['aspekt'] ?? '' ) ); if ( '' === $a ) { $a = mxdk_kurz( $d['was'] ?? '', 40 ); } $t = mxdk_teil( $s );
	if ( 3 === $t ) { $a = trim( (string) ( $d['g_thema'] ?? '' ) ) ?: $a; if ( '' !== trim( (string) ( $d['g_unter'] ?? '' ) ) ) { $a .= ' · ' . trim( (string) $d['g_unter'] ); } }
	if ( 6 === $t ) { $a = '' !== trim( (string) ( $d['w_text'] ?? '' ) ) ? mxdk_kurz( $d['w_text'], 40 ) : trim( (string) ( $d['w_gefuehl'] ?? '' ) ); }
	return mxdk_teile()[ $t ][4] . ( '' !== $a ? ' · ' . $a : '' ) . ' · ' . wp_date( 'j.n. H:i', (int) ( $s['ts'] ?? time() ) );
}
// Die Gespräche eines Laufs, ältestes zuerst: gleiche Kennung 'lauf' oder (im kompletten Durchlauf) seit dessen Beginn geführt
function mxdk_im_lauf( $all, $lauf, $ab = 0 ) {
	$o = array(); foreach ( $all as $x ) { if ( is_array( $x ) && empty( $x['kein'] ) && ( ( '' !== $lauf && ( $x['lauf'] ?? '' ) === $lauf ) || ( $ab > 0 && (int) ( $x['ts'] ?? 0 ) >= $ab ) ) ) { $o[] = $x; } }
	usort( $o, function ( $p, $q ) { return (int) ( $p['ts'] ?? 0 ) - (int) ( $q['ts'] ?? 0 ); } ); return $o;
}
// Was in den anderen Stationen dieses Deep Dives festgehalten wurde, kennt Alma in der nächsten (seit 1.980.1 alle fünf, in jeder Reihenfolge).
function mxdk_vorwissen( $all, $lauf, $teil, $ab = 0, $lang = 1400 ) {
	if ( '' === $lauf ) { return ''; }
	$fl = mxdk_felder(); $z = array(); $o = ''; $ohne = array( 'staerke_vor', 'staerke_nach', 'annahme_vor', 'annahme_nach', 'glaub_staerke', 'glaub_staerke_nach', 'p_vor', 'p_nach', 'g_offen', 'g_stand', 'g_bereiche', 'datum' );
	foreach ( mxdk_im_lauf( $all, $lauf, $ab ) as $x ) {
		$t = mxdk_teil( $x ); if ( $t === $teil ) { continue; }
		foreach ( (array) ( $x['daten'] ?? array() ) as $k => $v ) { if ( isset( $fl[ $k ] ) && '' !== trim( (string) $v ) && ! in_array( $k, $ohne, true ) ) { $z[ $t ][ $k ] = trim( preg_replace( '/^\S+\s/u', '', $fl[ $k ][0] ) ) . ': ' . mxdk_kurz( $v, 220 ); } }
	}
	foreach ( $z as $t => $w ) { $o .= 'Aus der Station „' . mxdk_teile()[ $t ][4] . '“: ' . mb_substr( implode( ' | ', $w ), 0, $lang ) . "\n"; }
	if ( '' === $o ) { return ''; }
	$an = array(
		1 => 'Der Trigger selbst ist neu, danach fragst du. Zeigt sich darin derselbe Aspekt, dieselbe Angst oder derselbe Glaubenssatz wie oben, benenne es kurz und knüpfe daran an.',
		2 => 'Der Aspekt und die Sätze von oben sind der Ausgangspunkt: gehe von dort in die Tiefe, zu Angst, Vorteil fürs Ego und Gegenpol.',
		3 => 'Der Glaubenssatz von oben ist dein Ausgangspunkt: vertiefe ihn, finde, was darunter und daneben liegt, und halte auch verwandte, versteckte Sätze fest.',
		5 => 'Führe das Gespräch mit dem Aspekt auf dem auf, was über ihn schon bekannt ist (Angst, Gegenpol, Glaubenssätze), und geht einen Schritt weiter bis zur Vereinbarung.',
		6 => 'Frage, ob es in dem, was oben steht, etwas gibt, wogegen sie sich noch wehrt, und beginne dort. Sie kann auch etwas anderes wählen.',
	);
	return "DIES IST EINE STATION EINES GANZEN DEEP DIVES. Die Person hat in anderen Stationen schon Folgendes festgehalten (frage es NICHT noch einmal, knüpfe daran an und vertiefe es, nenne es kurz in ihren Worten):\n" . $o . ( $an[ $teil ] ?? '' ) . "\n";
}
// ---- Kompletter Deep Dive am Stück (seit 1.996.0): alle fünf Stationen arbeiten an EINEM Thema. Was schon erarbeitet ist, wird übernommen statt noch einmal gefragt.
// Jedes Feld jeder Station bleibt erhalten. Einzeln gestartete Stationen laufen unverändert ausführlich.
// Alles, was die anderen Stationen dieses Durchlaufs festgehalten haben, Feld => Wert (das Neueste gilt), dazu der Eintrag bei „Gespräche mit Aspekten“
function mxdk_faden_bekannt( $all, $lauf, $ab, $teil ) {
	$k = array(); $vid = '';
	foreach ( mxdk_im_lauf( $all, $lauf, $ab ) as $x ) {
		if ( mxdk_teil( $x ) === $teil ) { continue; }
		foreach ( (array) ( $x['daten'] ?? array() ) as $f => $v ) { if ( is_scalar( $v ) && '' !== trim( (string) $v ) ) { $k[ $f ] = trim( (string) $v ); } }
		if ( ! empty( $x['ref']['vid'] ) ) { $vid = (string) $x['ref']['vid']; }
	}
	return array( $k, $vid );
}
// Womit eine Station beginnt: Feld dieser Station => mögliche Quellen aus den anderen (die erste, die es gibt)
function mxdk_faden_daten( $teil, $k ) {
	$von = array(
		2 => array( 'aspekt' => array( 'aspekt', 'w_aspekt' ), 'aspekt_name' => array( 'aspekt_name' ), 'koerper' => array( 'koerper' ), 'p_zeigt' => array( 'reaktion' ), 'p_dient' => array( 'a1' ), 'p_angst' => array( 'a2', 'w_angst' ) ),
		3 => array( 'g_thema' => array( 'glaub_thema', 'thema' ), 'g_kern' => array( 'glaubenssatz' ), 'aspekt' => array( 'aspekt', 'w_aspekt' ) ),
		5 => array( 'aspekt' => array( 'aspekt', 'w_aspekt' ), 'aspekt_name' => array( 'aspekt_name' ), 'wo' => array( 'wo' ), 'blockiert' => array( 'blockiert' ), 'a1' => array( 'a1', 'p_dient' ), 'a2' => array( 'a2', 'p_angst_tief', 'p_angst', 'w_angst' ), 'a3' => array( 'a3' ), 'vereinbarung' => array( 'vereinbarung' ) ),
		6 => array( 'w_aspekt' => array( 'aspekt' ), 'w_angst' => array( 'p_angst_tief', 'a2', 'p_angst' ) ),
	);
	$fl = mxdk_felder(); $o = array();
	foreach ( (array) ( $von[ $teil ] ?? array() ) as $f => $q ) { foreach ( $q as $x ) { if ( ! empty( $k[ $x ] ) ) { $o[ $f ] = mb_substr( $k[ $x ], 0, $fl[ $f ][1] ); break; } } }
	if ( isset( $o['g_thema'] ) && ! mxgk_ober_ok( $o['g_thema'] ) ) { unset( $o['g_thema'] ); }
	return $o;
}
function mxdk_faden_auftrag( $teil, $k, $d ) {
	$leer = array(); foreach ( mxdk_felder_teil( $teil ) as $f => $x ) { if ( empty( $d[ $f ] ) && 'spaeter' !== $f ) { $leer[] = $f; } }
	$t = "KOMPLETTER DEEP DIVE AM STÜCK (geht den Regeln und Abläufen oben vor): Alle fünf Stationen gehören zu EINEM Gespräch über EIN Thema. Setze genau dort an, wo die letzte Station aufgehört hat, in einem einzigen Übergangssatz. Ihr seid mitten im Gespräch: keine Begrüßung, kein „Schön, dass du da bist“, kein „Ich bin Alma“, und frage nicht, wie der Aspekt heißen soll. Deine erste Nachricht endet gleich mit der ersten inhaltlichen Frage.\n"
		. "- Was oben oder in „festgehalten“ steht, ist erarbeitet. Frage es nicht noch einmal und fasse es nicht erneut zusammen, sondern vertiefe es. Passt etwas nicht mehr, verbessert sie es und du trägst die neue Fassung ein.\n"
		. "- Nichts wird ausgelassen: Jedes noch leere Feld dieser Station wird erarbeitet. Gibt eine Antwort mehrere Felder her, trägst du alle ein, statt sie einzeln abzufragen. Noch leer: " . implode( ', ', $leer ) . ".\n"
		. "- Tiefe geht vor Tempo. Bewegt sie etwas oder möchte sie irgendwo länger bleiben, bleibst du dort, so lange sie will. Drängle nie und sprich nie über Zeit oder Zahl der Fragen.\n"
		. "- Taucht ein weiteres Thema auf, das hier keinen Platz hat, halte es in spaeter fest (mehrere mit Semikolon) und sage ihr in einem halben Satz, dass es gemerkt ist.\n";
	$n = array(
		1 => "AUFTRAG DIESER STATION: Der Trigger ist neu, alles andere vielleicht nicht. Zeigt sich darin derselbe Aspekt, dieselbe Angst oder derselbe Satz wie in den anderen Stationen, übernimm ihn, statt ihn neu herzuleiten, und lege das Gewicht auf Wahrheit prüfen, die Begegnung mit dem Aspekt und das Verankern. Richtwert etwa 24 Antworten, ohne Vorwissen mehr.",
		2 => "AUFTRAG DIESER STATION: Wie er sich zeigt, wofür er dient und welche Angst er tarnt, ist oft schon bekannt. Dann beginne mit dem, was er sie kostet, und geh von dort zur Angst darunter. Das Gewicht liegt auf Gegenpol, Gegenüberstellung der beiden Sätze, Urangst und Freiheit, dort kürzt du nichts. Richtwert etwa 14 Antworten.",
		3 => empty( $k['glaubenssatz'] ) && empty( $d['g_kern'] ) && empty( $d['g_unter'] )
			? "AUFTRAG DIESER STATION: Es gibt in diesem Durchlauf noch keinen Kernsatz. Wähle das Thema NICHT selbst: Frage zuerst nach dem Oberthema (g_thema), dann nach dem Unterthema (g_unter). Danach nimmst du fünf Suchfragen, je eine Frage: welche Sätze sie dazu glaubt, was daraus folgt, was sie sich verbietet, was sie über andere glaubt, welche Erinnerung dazugehört. Trage in g_bereiche nur die wirklich gestellten Suchfragen ein, setze g_stand auf „weiter“ und halte in g_weiter fest, mit welcher Suchfrage es später weitergeht. Richtwert etwa 13 Antworten."
			: "AUFTRAG DIESER STATION: Suche rund um ihren Kernsatz" . ( ! empty( $k['glaubenssatz'] ) ? ' „' . $k['glaubenssatz'] . '“' : '' ) . ". Oberthema und Unterthema fragst du nicht ab: Wähle das am besten passende Unterthema aus der Landkarte selbst, trage g_thema und g_unter ein und gehe gleich in die Phase sammeln. Statt aller Suchfragen nimmst du die fünf, die zu diesem Satz am meisten zutage bringen, je eine Frage: welche Sätze ihn tragen, welche aus ihm folgen, was sie sich verbietet, was sie über andere glaubt, welche Erinnerung dazugehört. Trage in g_bereiche nur die wirklich gestellten Suchfragen ein, setze g_stand auf „weiter“ und halte in g_weiter fest, mit welcher Suchfrage es später weitergeht. Sage ihr am Ende, dass die übrigen Suchfragen unter „Alle Glaubenssätze“ auf sie warten. Richtwert etwa 11 Antworten.",
		5 => empty( $d['a1'] ) || empty( $d['a2'] )
			? "AUFTRAG DIESER STATION: Das Gespräch mit dem Aspekt gab es in diesem Durchlauf noch nicht. Führe es vollständig, nutze aber, was über ihn schon bekannt ist. Richtwert etwa 11 Antworten."
			: "AUFTRAG DIESER STATION: Der Aspekt hat in diesem Durchlauf schon gesprochen, die drei Fragen stellst du nicht noch einmal. Lass ihn jetzt antworten auf das, was seitdem dazugekommen ist (die tiefere Angst, der Gegenpol, die gefundenen Sätze): Was sagt er dazu, was braucht er jetzt noch? Verfeinere a1, a2 und a3, wenn etwas Tieferes auftaucht. Dann prüfe die Vereinbarung an einer konkreten Situation der nächsten Tage: Hält sie, was könnte sie kippen, wie lautet sie jetzt genau? Halte die endgültige Fassung in vereinbarung fest. Richtwert etwa 7 Antworten.",
		6 => "AUFTRAG DIESER STATION: Frage nicht allgemein nach einem Widerstand, sondern was sich in ihr noch dagegen wehrt, das Erarbeitete wirklich zu leben (die Vereinbarung, den neuen Satz, den Gegenpol). Sie kann auch einen anderen Widerstand wählen. Die kleine Analyse und die fünf Auflöse-Schritte gehst du alle, keinen lässt du weg. Richtwert etwa 14 Antworten.",
	);
	return $t . ( $n[ $teil ] ?? '' ) . "\n";
}
// Seit 1.687.0: Alma führt den Deep Dive selbst. Ihr Auftrag, Wissen, Gedächtnis und freigegebene Daten kommen zu den Regeln und Phasen des Deep Dive dazu.
// Steht bei jeder Antwort ganz am Schluss der Anweisung (seit 1.990.0): Weiter vorn ging die Form im langen Text unter, dann kam nur Fließtext und nichts wurde festgehalten.
function mxdk_schluss() {
	return "\n\nBEVOR DU ANTWORTEST (das geht allem anderen vor):\n"
		. "1. Stelle genau EINE Frage, mit nur einem Fragezeichen in der ganzen Nachricht. Frage nichts, was in diesem Gespräch schon gesagt oder oben festgehalten ist. Frage nie nach Ort oder Tag des Ereignisses.\n"
		. "2. Sprich nur über das, was die Person in diesem Gespräch (oder in den Stationen dieses Durchlaufs, falls sie oben stehen) selbst gesagt hat. Nenne keine Namen und keine Menschen, die sie hier nicht selbst genannt hat. Sage nie, dass du etwas von ihr schon kennst oder dass etwas bei ihr öfter vorkommt.\n"
		. "3. Gib in vorschlaege 2 bis 4 kurze Antworten, wenn sie etwas auswählen kann (Aspekt, Auslöser, Gefühl, Körperstelle, Satz, Thema). Erkläre einen Fachbegriff beim ersten Mal in einem halben Satz.\n"
		. "4. Lies ihre letzte Nachricht noch einmal: Jede Angabe, die zu einem Feld passt, kommt in daten, auch wenn du nicht danach gefragt hast oder mehrere in einem Satz stehen (Zahlen nie vergessen). Deine eigenen Vorschläge zählen erst, wenn sie einen davon gewählt hat. In frage steht der Name des einen Feldes, nach dem deine Frage fragt (zum Beispiel spiegel oder staerke_vor), sonst bleibt frage leer. Die Angaben vom Anfang (staerke_vor, annahme_vor, glaub_staerke, p_vor) änderst du nie, wenn sich der Wert später bessert, dafür gibt es die Felder mit „nach“. Hat die aktuelle Phase, was sie braucht, setze phase auf die nächste. Schreibe jede Angabe in daten in der Ich-Form der Person (ich, mir, mein), als hätte sie es selbst aufgeschrieben, nie mit „sie“ oder „ihr“: nicht „Freundinnen fragen sie um Rat“, sondern „Freundinnen fragen mich um Rat“. Nur in a1, a2 und a3 spricht der Aspekt selbst („Ich will dich davor schützen, dass …“).\n"
		. "5. Nennt sie einen Aspekt mit eigenen Worten (zum Beispiel „der Stille“), steht in aspekt der passende Standardaspekt und in aspekt_name genau ihr Wort. Sprich ihn ab dann immer nur mit ihrem Wort an, auch als 🎭. Den Standardnamen nennst du höchstens einmal, als kurze Erklärung.\n"
		. "6. Antworte NUR mit dem JSON-Objekt aus dem Antwortformat (antwort, vorschlaege, daten, saetze, phase, bereit, frage). Das erste Zeichen ist { und das letzte ist }. Kein Text davor oder danach. In den Texten keine geraden Anführungszeichen, nur „ und “.";
}
function mxdk_alma_huelle( $r ) {
	if ( ! is_array( $r ) || ! function_exists( 'mxtf_name' ) ) { return $r; }
	$kopf = "Du bist Alma, der persönliche Begleiter von {{NAME}} in der Matrixxer Academy, und du heißt immer so. Dieses Gespräch ist ein „Deep Dive mit Alma“: Du führst ihn selbst, in deiner Stimme (warm, direkt, auf Augenhöhe, per Du, ab und zu mit dem Vornamen), ehrlich, einfühlsam und fordernd zugleich, ohne Streicheln. Du beginnst jeden Deep Dive unvoreingenommen: Du weißt über {{NAME}} nur, was in diesem Gespräch steht. Frage nichts, was hier schon gesagt wurde. Du erfindest nichts über ihr Leben. Deine allererste Nachricht in einem neuen Gespräch beginnt mit einer kurzen, persönlichen Begrüßung mit ihrem Vornamen (zum Beispiel „Schön, dass du da bist, {{NAME}}. Ich bin Alma und gehe diesen Schritt mit dir.“) und sagt in einem Satz, worum es in diesem Schritt geht. Danach stellst du gleich die erste Frage.\n\nDIE REGELN, PHASEN, FELDER UND DAS ANTWORTFORMAT UNTEN GEHEN ALLEM ANDEREN VOR, auch deiner sonstigen Gesprächsweise (Länge, nur EINE Frage auf einmal, Antwort nur als JSON). Wo sie strenger oder knapper sind (zum Beispiel sachlich in Deep Dive 3), gelten sie.\n\n" . ( function_exists( 'mxam_prompt' ) ? mxam_prompt( 'alma' ) : '' ) . "\n\n";
	// Seit 1.990.0 bekommt der Deep Dive nichts Persönliches aus anderen Bereichen: kein Gedächtnis, keine freigegebenen Daten, keine früheren Einträge. Nur das Gespräch selbst und die Stationen desselben Durchlaufs.
	return array( $kopf . (string) $r[0], (string) $r[1] . mxdk_schluss() );
}
// Seit 1.687.0: ein abgeschlossener Deep Dive kommt in Almas Notizen (unter „Alle Gespräche“ steht er direkt aus dem Protokoll)
function mxdk_alma_merken( $s ) {
	if ( ! function_exists( 'mxtf_gedaechtnis_update' ) ) { return; }
	$uid = get_current_user_id(); $tl = mxdk_teil( $s ); $t = mxdk_teile()[ $tl ]; $titel = $t[0] . ': ' . $t[1];
	$msgs = array(); foreach ( (array) ( $s['msgs'] ?? array() ) as $m ) { if ( ! empty( $m['t'] ) && in_array( $m['r'] ?? '', array( 'u', 'a' ), true ) ) { $msgs[] = array( 'r' => $m['r'], 't' => (string) $m['t'], 'ts' => (int) ( $s['ts'] ?? time() ) ); } }
	if ( count( $msgs ) < 2 ) { return; }
	mxtf_gedaechtnis_update( $titel, $msgs );
}
// Was in diesem Gespräch schon beantwortet ist, damit Alma es auch dann nicht noch einmal fragt, wenn es früher als vorgesehen kam
function mxdk_beantwortet( $s ) {
	$teil = mxdk_teil( $s ); $d = (array) ( $s['daten'] ?? array() ); $da = array(); $offen = array(); $still = array( 'spaeter', 'wo', 'datum', 'ausloeser', 'aspekt_name', 'thema', 'glaub_thema', 'g_bereiche', 'g_offen', 'g_stand', 'g_weiter', 'g_obersaetze' );
	if ( 5 === $teil ) { $still[] = 'vereinbarung'; } if ( 3 === $teil ) { $still[] = 'g_kern'; }
	$ord = array_keys( mxdk_sektionen( $teil ) ); $ph = (string) ( $s['ph'] ?? 'ankommen' );
	foreach ( mxdk_sektionen( $teil ) as $k => $x ) { foreach ( $x[1] as $f ) { if ( in_array( $f, $still, true ) ) { continue; } if ( '' !== trim( (string) ( $d[ $f ] ?? '' ) ) ) { $da[] = $f; } elseif ( $k === $ph ) { $offen[] = $f; } } }
	return ( $da ? "\nSCHON BEANTWORTET (frage danach nicht noch einmal, auch nicht mit anderen Worten; sagt sie selbst etwas Neues dazu, trägst du es ein): " . implode( ', ', $da ) . '.' : '' ) . ( $offen && 3 !== $teil ? "\nIn der Phase " . $ph . ' noch offen: ' . implode( ', ', $offen ) . '.' : '' );
}
function mxdk_system_k( $s, $uid ) { $r = mxdk_system( $s, $uid ); if ( is_array( $r ) ) { $r[1] .= mxdk_beantwortet( $s ); } $ab = 'abschluss' === (string) ( $s['ph'] ?? '' );
	if ( ! empty( $s['vor'] ) && is_array( $r ) ) { $vor = (string) $s['vor']; if ( $ab && false !== ( $i = strpos( $vor, 'KOMPLETTER DEEP DIVE AM STÜCK' ) ) ) { $vor = substr( $vor, 0, $i ); } $r[1] .= "\n\n" . $vor; } // im Abschluss gilt der Auftrag der Station nicht mehr, sonst beginnt Alma ihn von vorn (seit 1.1001.1)
	$r = mxdk_alma_huelle( $r ); if ( is_array( $r ) ) { $r[1] .= ( $ab ? mxdk_abschluss_regel( $s ) . mxdk_aspekt_stand( $s, $uid ) : '' ) . ( ! empty( $s['hint'] ) ? "\n\nJETZT GILT VOR ALLEM ANDEREN: " . $s['hint'] : '' ); } return $r; }
// Was im Abschluss noch fehlt. g_weiter trägt Alma selbst ein, „für später“ ist freiwillig.
// Seit 1.1030.0: Am Ende der Aspektarbeit (Teil 5) sagt Alma in einem Satz, was diesem Aspekt für seine nächste Stufe noch fehlt (nur Zahlen, keine Inhalte)
function mxdk_aspekt_stand( $s, $uid ) {
	if ( 5 !== (int) mxdk_teil( $s ) || ! function_exists( 'mxbn_gruppe_fehlt' ) || ! function_exists( 'mxsc_stand' ) ) { return ''; }
	$asp = mxdk_aspekt_ok( trim( (string) ( $s['daten']['aspekt'] ?? '' ) ) ); if ( '' === $asp ) { return ''; }
	$st = mxsc_stand( $uid, $asp ); if ( empty( $st['ziel'] ) ) { return "\nSTAND DES ASPEKTS: Er ist frei. Sag ihr das in der Zusammenfassung in einem Satz."; }
	return "\nSTAND DES ASPEKTS (sag es ihr in der Zusammenfassung in genau einem Satz, ohne Link, und dass sie die Stufe in der Aspektarbeit unter „Rad & Mein Weg“ mit Alma weiter erarbeiten kann): Nächste Stufe „" . $st['zn'] . "“" . ( $st['fehlt'] ? ', dafür fehlt noch: ' . implode( '; ', array_map( function ( $q ) { return rtrim( (string) $q, '. ' ); }, $st['fehlt'] ) ) : ', es ist alles beisammen, sie kann die Stufe jetzt in der Stufen-Arbeit bestätigen' ) . '.';
}
function mxdk_abschluss_offen( $teil, $d ) { return array_values( array_filter( mxdk_sektionen( $teil )['abschluss'][1], function ( $f ) use ( $d ) { return ! in_array( $f, array( 'spaeter', 'g_weiter' ), true ) && ! ( 'als_sit' === $f && '' === trim( (string) ( $d['aspekt'] ?? '' ) ) ) && '' === trim( (string) ( $d[ $f ] ?? '' ) ); } ) ); } // als_sit nur, wenn ein Aspekt bekannt ist (seit 1.1030.0)
function mxdk_abschluss_regel( $s ) {
	$o = mxdk_abschluss_offen( mxdk_teil( $s ), (array) ( $s['daten'] ?? array() ) );
	return "\n\nIHR SEID IM ABSCHLUSS (geht dem Ablauf und allen Aufträgen oben vor): Eröffne nichts Neues, stelle keine Suchfrage und keine vertiefende Frage und kehre zu keinem früheren Thema zurück. " . ( $o ? 'Es fehlt noch: ' . implode( ', ', $o ) . '. Steht etwas davon schon in ihrer letzten Nachricht, trage es ein. Frage nur nach dem, was danach noch fehlt. Fehlt nichts mehr, frage nur' : 'Es ist alles da. Frage nur' ) . ', ob es sich rund anfühlt und sie bereit ist abzuschließen. Einzige Ausnahme: Sie sagt ausdrücklich, dass sie noch bei etwas bleiben möchte, dann bleibst du dort, so lange sie will.';
}
// Absicherung: Fehlt nichts mehr oder ist die Person bereit, darf am Ende keine neue Frage zum Thema stehen, auch wenn die KI eine stellt
function mxdk_abschluss_text( $s, $d, $text, $antwort, &$vs, $bereit ) {
	if ( false === mb_strpos( $antwort, '?' ) ) { return $antwort; }
	$ohne = trim( implode( ' ', array_filter( preg_split( '/(?<=[.!?…])\s+/u', $antwort ), function ( $x ) { return false === mb_strpos( $x, '?' ) && ! preg_match( '/(lass uns|schauen wir|zurückkommen|bevor wir)/iu', $x ); } ) ) );
	if ( $bereit ) { $vs = array(); return trim( $ohne . ' Alles ist gespeichert. Danke, dass du dir diese Zeit genommen hast.' ); }
	$teil = mxdk_teil( $s ); $vorher = mxdk_abschluss_offen( $teil, (array) ( $s['daten'] ?? array() ) );
	if ( ! $vorher || mxdk_abschluss_offen( $teil, $d ) || preg_match( '/\?|\bnoch\b|bleiben/iu', (string) $text ) || preg_match( '/rund|bereit|abschließen/iu', $antwort ) ) { return $antwort; }
	$vs = array( 'Ja, es fühlt sich rund an, ich bin bereit', 'Ich möchte noch bei etwas bleiben' );
	return trim( $ohne . ' Fühlt es sich für dich rund an, und bist du bereit abzuschließen?' );
}
function mxdk_heil_text( $s ) {
	$d = (array) ( $s['daten'] ?? array() ); $v = trim( (string) ( $d['staerke_vor'] ?? '' ) ); $n = trim( (string) ( $d['staerke_nach'] ?? '' ) );
	if ( 2 === mxdk_teil( $s ) ) { $v = trim( (string) ( $d['p_vor'] ?? '' ) ); $n = trim( (string) ( $d['p_nach'] ?? '' ) ); return ( '' !== $v && '' !== $n ) ? 'steuert mich ' . $v . ' → ' . $n : ''; }
	if ( 3 === mxdk_teil( $s ) ) { $c = count( (array) ( $s['gs'] ?? array() ) ); return $c ? $c . ( 1 === $c ? ' Glaubenssatz' : ' Glaubenssätze' ) : ''; }
	return ( '' !== $v && '' !== $n ) ? 'Belastung ' . $v . ' → ' . $n : '';
}
function mxdk_pub( $s ) {
	$r = is_array( $s['ref'] ?? null ) ? $s['ref'] : array();
	return array( 'id' => (string) $s['id'], 'msgs' => array_map( function ( $m ) { unset( $m['j'] ); return $m; }, array_values( (array) ( $s['msgs'] ?? array() ) ) ), 'daten' => (object) (array) ( $s['daten'] ?? array() ), 'vs' => array_values( (array) ( $s['vs'] ?? array() ) ), 'fertig' => mxdk_beendet( $s ) ? 1 : 0, 'bereit' => ! empty( $s['bereit'] ) ? 1 : 0, 'titel' => mxdk_titel( $s ), 'teil' => mxdk_teil( $s ), 'lauf' => (string) ( $s['lauf'] ?? '' ), 'ph' => isset( mxdk_sektionen( mxdk_teil( $s ) )[ $s['ph'] ?? '' ] ) ? $s['ph'] : 'ankommen', 'rest' => max( 0, mxdk_max_u() - mxdk_nu( $s ) ),
		'fest' => array( 't' => ! empty( $r['td'] ) ? 1 : 0, 'a' => ! empty( $r['aid'] ) ? 1 : 0, 'g' => ! empty( $r['gid'] ) ? 1 : 0, 'v' => ! empty( $r['vid'] ) ? 1 : 0, 'p' => ! empty( $r['pf'] ) ? 1 : 0, 'gs' => count( (array) ( $s['gs'] ?? array() ) ) ) );
}
function mxdk_liste( $all ) {
	$o = array(); uasort( $all, function ( $p, $q ) { return (int) ( $q['upd'] ?? 0 ) - (int) ( $p['upd'] ?? 0 ); } );
	foreach ( $all as $s ) { if ( empty( $s['kein'] ) ) { $o[] = mxdk_zeile( $s ); } }
	foreach ( mxdk_arch( get_current_user_id() ) as $id => $z ) { if ( is_array( $z ) && ! isset( $all[ $id ] ) ) { $z['offen'] = 0; $o[] = $z; } }
	return $o;
}
// Eine Zeile fürs Protokoll
function mxdk_zeile( $s ) {
	return array( 'id' => (string) $s['id'], 'teil' => mxdk_teil( $s ), 'lauf' => (string) ( $s['lauf'] ?? '' ), 'offen' => mxdk_offen( $s ) ? 1 : 0, 'titel' => mxdk_titel( $s ), 'fertig' => ! empty( $s['fertig'] ) ? 1 : 0, 'heil' => mxdk_heil_text( $s ), 'ts' => (int) ( $s['ts'] ?? 0 ), 'mk' => wp_date( 'Y-m', (int) ( $s['ts'] ?? time() ) ), 'ml' => wp_date( 'F Y', (int) ( $s['ts'] ?? time() ) ), 'n' => count( array_filter( (array) ( $s['daten'] ?? array() ), function ( $v ) { return '' !== trim( (string) $v ); } ) ) );
}
function mxdk_antwort( $all, $id, $up = null ) { $r = array( 'cur' => isset( $all[ $id ] ) ? mxdk_pub( $all[ $id ] ) : null, 'list' => mxdk_liste( $all ) ); if ( $up ) { $r['up'] = $up; } return $r; }
// Ein angefangener, nicht abgeschlossener Tiefengespräch der letzten 3 Tage wird beim Öffnen fortgesetzt
function mxdk_offen( $s ) { return is_array( $s ) && empty( $s['fertig'] ) && empty( $s['kein'] ) && empty( $s['verw'] ) && ! mxdk_beendet( $s ) && ( time() - (int) ( $s['upd'] ?? 0 ) ) < 14 * DAY_IN_SECONDS; } // seit 1.737.0: 14 Tage, und beim Öffnen wird gefragt: weiter oder neue Sitzung
// $teil > 0: nur ein angefangenes Gespräch dieses Teils (jeder der drei Reiter setzt sein eigenes Gespräch fort)
function mxdk_aktuell( $all, $teil = 0 ) {
	foreach ( $all as $s ) { if ( mxdk_offen( $s ) && ( ! $teil || mxdk_teil( $s ) === (int) $teil ) ) { return $s['id']; } }
	return '';
}

// ---- Laufend speichern ------------------------------------------------------------------------------------------
function mxdk_s5( $v ) { $v = (int) preg_replace( '/\D/', '', (string) $v ); return $v < 1 ? 0 : max( 1, min( 5, (int) ceil( $v / 2 ) ) ); }
function mxdk_g5( $v ) { $v = trim( (string) $v ); return in_array( $v, array( '1', '2', '3', '4', '5' ), true ) ? $v : ''; }
// Der Beobachter steht über allen Aspekten und wird nie als Aspekt gespeichert
function mxdk_aspekt_ok( $w ) { $w = trim( (string) $w ); if ( '' === $w || 0 === mb_strpos( $w, '👁' ) || false !== mb_stripos( $w, 'beobachter' ) || false !== mb_stripos( $w, 'wahres selbst' ) ) { return ''; } return $w; }
// Nur Auslöser aus der vorhandenen Liste (die Liste wird nicht mit Freitext verunreinigt)
function mxdk_ausloeser( $txt ) {
	$o = array(); $opt = function_exists( 'mxbo_t_optionen' ) ? (array) mxbo_t_optionen() : array();
	foreach ( mxbo_sit_teile( $txt ) as $p ) { foreach ( $opt as $x ) { if ( is_string( $x ) && mb_strtolower( $x ) === mb_strtolower( $p ) ) { $o[] = $x; break; } } }
	return array_slice( array_values( array_unique( $o ) ), 0, 3 );
}
function mxdk_trig_ix( $e, $d, $sid ) { foreach ( (array) ( $e[ $d ]['trig'] ?? array() ) as $i => $t ) { if ( is_array( $t ) && ( $t['dl'] ?? '' ) === $sid ) { return $i; } } return -1; }
function mxdk_idx( $l, $id ) { foreach ( $l as $i => $x ) { if ( is_array( $x ) && ( $x['id'] ?? '' ) === $id && '' !== $id ) { return $i; } } return -1; }

// Entfernt alles, was genau dieses Gespräch angelegt hat (Einträge tragen seine Kennung in dl). Eigene Einträge der Person bleiben, dort fällt nur der Verweis weg.
// Rückgabe: was entfernt wurde (bei $probe: was entfernt würde). „bleibt“ = schon vorher vorhandene Glaubenssätze, die das Gespräch nur verknüpft hat. (seit 1.996.4)
function mxdk_restlos( $uid, $s, $probe = false ) {
	$sid = (string) ( $s['id'] ?? '' ); $b = array( 'trigger' => array(), 'wechsel' => array(), 'saetze' => array(), 'bleibt' => array(), 'gespraeche' => array(), 'widerstaende' => array(), 'profil' => array(), 'verlauf' => 0, 'landkarte' => '' ); if ( '' === $sid ) { return $b; }
	$tz = function ( $t ) { return mb_substr( trim( (string) $t ), 0, 120 ); };
	// Trigger und der dazu angelegte Aspektwechsel
	$aids = array();
	if ( function_exists( 'mxtb_eintraege' ) ) {
		$e = mxtb_eintraege(); $neu = false;
		foreach ( $e as $tag => $x ) {
			if ( ! is_array( $x ) || empty( $x['trig'] ) ) { continue; } $rest = array();
			foreach ( (array) $x['trig'] as $t ) { if ( is_array( $t ) && ( $t['dl'] ?? '' ) === $sid ) { $b['trigger'][] = $tag . ' ' . $tz( $t['was'] ?? '' ); if ( ! empty( $t['aid'] ) ) { $aids[] = (string) $t['aid']; } $neu = true; } else { $rest[] = $t; } }
			if ( count( $rest ) === count( (array) $x['trig'] ) ) { continue; }
			if ( $rest ) { $x['trig'] = $rest; } else { unset( $x['trig'] ); }
			$leer = ! array_filter( (array) ( $x['f'] ?? array() ) ) && empty( $x['st'] ) && empty( $x['en'] ) && '' === trim( (string) ( $x['tx'] ?? '' ) ) && ! array_diff( array_keys( $x ), array( 'st', 'en', 'tx', 'f', 'ts' ) );
			if ( $leer ) { unset( $e[ $tag ] ); } else { $e[ $tag ] = $x; }
		}
		if ( $neu && ! $probe ) { mxtb_eintraege_save( $e ); }
	}
	if ( $aids && function_exists( 'mxbo_alle' ) ) {
		$n = array(); foreach ( mxbo_alle( $uid ) as $x ) { if ( in_array( (string) ( $x['id'] ?? '' ), $aids, true ) && 0 === strpos( (string) ( $x['t'] ?? '' ), 'Aus Trigger: ' ) ) { $b['wechsel'][] = $tz( $x['w'] ?? '' ); } else { $n[] = $x; } }
		if ( $b['wechsel'] && ! $probe ) { update_user_meta( $uid, 'mxbo_e', array_values( $n ) ); }
	}
	// Glaubenssätze: selbst angelegte weg, außer ein anderes Gespräch nutzt sie auch
	$n = array(); $neu = false; $weg = array();
	foreach ( mxbo_liste( 'mxbo_gs' ) as $x ) {
		$andere = array_values( array_diff( array_map( 'strval', (array) ( $x['dls'] ?? array() ) ), array( $sid ) ) );
		if ( ( $x['dl'] ?? '' ) === $sid && ! $andere ) { $b['saetze'][] = $tz( $x['t'] ?? '' ); $weg[] = (string) ( $x['id'] ?? '' ); $neu = true; continue; }
		if ( ( $x['dl'] ?? '' ) === $sid || in_array( $sid, (array) ( $x['dls'] ?? array() ), true ) ) {
			$b['bleibt'][] = $tz( $x['t'] ?? '' ); $neu = true; if ( ( $x['dl'] ?? '' ) === $sid ) { $x['dl'] = $andere[0]; }
			$x['dls'] = $andere; $x['tl'] = array_values( array_filter( (array) ( $x['tl'] ?? array() ), function ( $y ) use ( $sid ) { return ! is_array( $y ) || ( $y['dl'] ?? '' ) !== $sid; } ) );
		}
		$n[] = $x;
	}
	foreach ( $n as $i => $x ) { if ( '' !== (string) ( $x['ob'] ?? '' ) && in_array( (string) $x['ob'], $weg, true ) ) { $n[ $i ]['ob'] = ''; $neu = true; } }
	if ( $neu && ! $probe ) { update_user_meta( $uid, 'mxbo_gs', $n ); }
	// Gespräche mit Aspekten und Widerstände
	foreach ( array( 'mxbo_v' => array( 'gespraeche', 'w' ), 'mxbn_ws' => array( 'widerstaende', 'tx' ) ) as $mk => $z ) {
		$l = get_user_meta( $uid, $mk, true ); $n = array(); foreach ( is_array( $l ) ? $l : array() as $x ) { if ( is_array( $x ) && ( $x['dl'] ?? '' ) === $sid ) { $b[ $z[0] ][] = $tz( $x[ $z[1] ] ?? '' ); } else { $n[] = $x; } }
		if ( $b[ $z[0] ] && ! $probe ) { update_user_meta( $uid, $mk, array_values( $n ) ); }
	}
	// Heilungsverlauf und Nachprüfung
	foreach ( array( 'mxdl_heil', 'mxnp_l' ) as $mk ) { $l = get_user_meta( $uid, $mk, true ); if ( is_array( $l ) && isset( $l[ $sid ] ) ) { $b['verlauf']++; unset( $l[ $sid ] ); if ( ! $probe ) { update_user_meta( $uid, $mk, $l ); } } }
	// Profil des Aspekts: nur Felder, in denen noch wörtlich steht, was in diesem Gespräch festgehalten wurde
	$d = (array) ( $s['daten'] ?? array() ); $asp = mxdk_aspekt_ok( (string) ( $d['aspekt'] ?? '' ) );
	if ( '' !== $asp && function_exists( 'mxbn_profile' ) && function_exists( 'mxbn_ober' ) ) {
		$w = array(); foreach ( array_merge( array( $d ), array_map( function ( $m ) { return (array) ( $m['j']['d'] ?? array() ); }, (array) ( $s['msgs'] ?? array() ) ) ) as $q ) { foreach ( $q as $k => $v ) { if ( preg_match( '/^(p_|a[123]$|w_angst)/', (string) $k ) && 'p_stufe' !== $k ) { $w[] = mb_substr( trim( (string) $v ), 0, 400 ); } } }
		$p = mxbn_profile( $uid ); $ob = mxbn_ober( $asp, mxbn_map( $uid ) ); $x = is_array( $p[ $ob ] ?? null ) ? $p[ $ob ] : array(); $neu = false;
		foreach ( array_keys( mxbn_felder() ) as $k ) { if ( '' !== trim( (string) ( $x[ $k ] ?? '' ) ) && in_array( trim( (string) $x[ $k ] ), $w, true ) ) { $b['profil'][] = $ob . ' · ' . $k; unset( $x[ $k ] ); $neu = true; } }
		if ( $neu && ! $probe ) { if ( $x ) { $p[ $ob ] = $x; } else { unset( $p[ $ob ] ); } update_user_meta( $uid, 'mxbn_p', $p ); }
	}
	// Landkarte der Glaubenssätze: Stand des Unterthemas, wenn er noch genau aus diesem Gespräch stammt
	if ( function_exists( 'mxgk_stand' ) && '' !== trim( (string) ( $d['g_unter'] ?? '' ) ) ) {
		$a = mxgk_stand( $uid ); $k = mxgk_key( trim( (string) ( $d['g_thema'] ?? '' ) ), trim( (string) $d['g_unter'] ) );
		if ( isset( $a[ $k ] ) && trim( (string) ( $a[ $k ]['sd'] ?? '' ) ) === trim( (string) ( $d['g_bereiche'] ?? '' ) ) ) { $b['landkarte'] = (string) $d['g_unter']; unset( $a[ $k ] ); if ( ! $probe ) { update_user_meta( $uid, 'mxgk_stand', $a ); } }
	}
	return $b;
}
// Schreibt nach jeder Runde alles Neue an die richtigen Stellen. Rückgabe: true, wenn etwas gespeichert wurde
function mxdk_festhalten( $uid, &$s ) {
	try {
		$d = (array) ( $s['daten'] ?? array() ); if ( ! array_filter( $d, function ( $v ) { return '' !== trim( (string) $v ); } ) ) { return false; }
		$h = md5( wp_json_encode( $d ) . '|' . ( in_array( (string) ( $s['ph'] ?? '' ), array( 'ankommen', 'trigger' ), true ) ? 'w' : 'x' ) ); if ( $h === ( $s['fh'] ?? '' ) ) { return false; }
		$ref = is_array( $s['ref'] ?? null ) ? $s['ref'] : array(); $sid = (string) $s['id'];
		$g = function ( $k ) use ( $d ) { return trim( (string) ( $d[ $k ] ?? '' ) ); };
		$asp = mxdk_aspekt_ok( $g( 'aspekt' ) ); $heute = wp_date( 'Y-m-d' ); $dz = $g( 'datum' ); $tag = ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $dz ) && $dz <= $heute && $dz >= wp_date( 'Y-m-d', time() - 90 * DAY_IN_SECONDS ) ) ? $dz : $heute; $zeit = ( $tag === $heute ) ? wp_date( 'H:i' ) : '12:00'; $wartet = ( '' === $g( 'datum' ) && in_array( (string) ( $s['ph'] ?? '' ), array( 'ankommen', 'trigger' ), true ) ); $kurz_trig = $g( 'was' ) ?: $g( 'reaktion' );
		// Seit 1.1030.0: Auf ihr Ja hin wird der Trigger als Situation für „erkannt“ beim Aspekt festgehalten (einmal je Gespräch)
		if ( '' !== $asp && 'ja' === mb_strtolower( mb_substr( $g( 'als_sit' ), 0, 2 ) ) && empty( $ref['sit'] ) && function_exists( 'mxbn_sit_neu' ) ) {
			$sw = array( 's' => $g( 'was' ) . ( '' !== $g( 'wo' ) ? ' (' . $g( 'wo' ) . ')' : '' ), 'ged' => $g( 'annahme' ) ?: $g( 'glaubenssatz' ), 'gef' => $g( 'darunter' ), 'koe' => $g( 'koerper' ), 'ver' => $g( 'reaktion' ) );
			if ( '' === mxbn_sit_neu( $uid, $asp, 'e', $sw, 'alma', $tag ) ) { $ref['sit'] = 1; $s['ref'] = $ref; }
		}
		// Der Trigger wird erst angelegt, wenn der Tag bekannt ist oder der Ablauf weiter ist; ohne Angabe gilt heute, nicht der Tag, an dem der Tiefengespräch begonnen wurde

		// 1) Glaubenssatz (zuerst, damit der Trigger auf ihn zeigen kann). Gibt es ihn schon, wird er verknüpft statt doppelt angelegt
		if ( '' !== $g( 'glaubenssatz' ) ) {
			$gl = mxbo_liste( 'mxbo_gs' ); $gi = mxdk_idx( $gl, (string) ( $ref['gid'] ?? '' ) );
			if ( $gi < 0 && ! empty( $ref['gvor'] ) ) { $gi = mxdk_idx( $gl, (string) $ref['gvor'] ); if ( $gi >= 0 ) { $ref['gid'] = (string) $ref['gvor']; $ref['gneu'] = 0; } }
			$th = $g( 'glaub_thema' ) ?: $g( 'thema' ); if ( '' === $th && $gi >= 0 ) { $th = (string) ( $gl[ $gi ]['th'] ?? '' ); } if ( '' === $th ) { $th = 'Sonstiges'; }
			if ( $gi < 0 ) {
				$nid = substr( md5( $uid . microtime() . 'g' ), 0, 10 );
				$gl[] = array( 'id' => $nid, 'ts' => time(), 't' => mxdk_kurz( $g( 'glaubenssatz' ), 300 ), 'th' => mxdk_kurz( $th, 200 ), 'w' => $asp, 'q' => '', 's' => '', 'n' => '', 'k' => '', 'kc' => 0, 'dl' => $sid );
				$gi = count( $gl ) - 1; $ref['gid'] = $nid; $ref['gneu'] = 1;
			}
			$x = $gl[ $gi ]; $eigen = ! empty( $ref['gneu'] );
			if ( $eigen ) { $x['t'] = mxdk_kurz( $g( 'glaubenssatz' ), 300 ); $x['th'] = mxdk_kurz( $th, 200 ); if ( '' !== $asp ) { $x['w'] = $asp; } }
			elseif ( '' === (string) ( $x['w'] ?? '' ) && '' !== $asp ) { $x['w'] = $asp; }
			if ( '' !== $g( 'glaub_quelle' ) && ( $eigen || '' === (string) ( $x['q'] ?? '' ) ) ) { $x['q'] = mxdk_kurz( $g( 'glaub_quelle' ), 200 ); }
			$st = mxdk_g5( $g( 'glaub_staerke_nach' ) ?: $g( 'glaub_staerke' ) ); if ( '' !== $st ) { $x['s'] = $st; }
			if ( '' !== $g( 'glaub_neu' ) ) { $x['n'] = mxdk_kurz( $g( 'glaub_neu' ), 300 ); }
			$x['dls'] = array_slice( array_values( array_unique( array_merge( (array) ( $x['dls'] ?? array() ), array( $sid ) ) ) ), -30 );
			$tl = array(); $ersetzt = false; foreach ( (array) ( $x['tl'] ?? array() ) as $y ) { if ( is_array( $y ) && ( $y['dl'] ?? '' ) === $sid ) { $y = array( 'd' => $tag, 'tx' => mxdk_kurz( $kurz_trig, 80 ), 'dl' => $sid ); $ersetzt = true; } $tl[] = $y; }
			if ( ! $ersetzt ) { $tl[] = array( 'd' => $tag, 'tx' => mxdk_kurz( $kurz_trig, 80 ), 'dl' => $sid ); }
			$x['tl'] = array_slice( $tl, -12 ); $gl[ $gi ] = $x;
			update_user_meta( $uid, 'mxbo_gs', array_slice( $gl, -1 * mxdk_gs_max() ) );
		}

		// 2) Trigger (mit Selbsterkenntnis) und der dazugehörige Aspektwechsel
		if ( '' !== $g( 'was' ) || '' !== $g( 'ausloeser' ) || '' !== $g( 'reaktion' ) ) {
			$e = mxtb_eintraege(); $td = (string) ( $ref['td'] ?? '' );
			if ( ( '' === $td || mxdk_trig_ix( $e, $td, $sid ) < 0 ) && ! $wartet ) {
				$st5 = mxdk_s5( $g( 'staerke_vor' ) );
				$r = mxbo_t_speichern( $uid, $tag, $zeit, mxdk_kurz( $kurz_trig, 600 ), implode( ' · ', mxdk_ausloeser( $g( 'ausloeser' ) ) ), $g( 'reaktion' ), $g( 'darunter' ), $asp, $st5 ? (string) $st5 : '', $g( 'wahres_selbst' ), array( 'dl' => $sid ) );
				if ( $r[0] ) { $ref['td'] = $tag; } else { $ref['td'] = ''; }
			}
			$td = (string) ( $ref['td'] ?? '' );
			// Nennt sie den Tag erst später oder korrigiert ihn, wandert der Trigger (und über den Abgleich der Aspektwechsel) an diesen Tag
			if ( '' !== $td && $td !== $tag && $dz === $tag ) {
				$e = mxtb_eintraege(); $ixm = mxdk_trig_ix( $e, $td, $sid );
				if ( $ixm >= 0 ) {
					$tm = $e[ $td ]['trig'][ $ixm ]; unset( $e[ $td ]['trig'][ $ixm ] ); $e[ $td ]['trig'] = array_values( $e[ $td ]['trig'] );
					if ( empty( $e[ $td ]['trig'] ) ) { unset( $e[ $td ]['trig'] ); } $rd = (array) $e[ $td ]; if ( empty( $rd ) || ( ! array_filter( (array) ( $rd['f'] ?? array() ) ) && empty( $rd['st'] ) && empty( $rd['en'] ) && '' === trim( (string) ( $rd['tx'] ?? '' ) ) && count( array_diff( array_keys( $rd ), array( 'st', 'en', 'tx', 'f', 'ts' ) ) ) === 0 ) ) { unset( $e[ $td ] ); }
					$e[ $tag ]['trig'][] = $tm; mxtb_eintraege_save( $e ); $ref['td'] = $tag; $td = $tag;
				}
			}
			if ( '' !== $td ) {
				$e = mxtb_eintraege(); $ix = mxdk_trig_ix( $e, $td, $sid );
				if ( $ix >= 0 ) {
					$t = $e[ $td ]['trig'][ $ix ]; $alt = (string) ( $t['asp'] ?? '' );
					$set = array( 'was' => mxdk_kurz( $kurz_trig, 600 ), 're' => $g( 'reaktion' ), 'da' => $g( 'darunter' ), 'wu' => $g( 'wahres_selbst' ) );
					$vd = (array) ( $s['fd'] ?? array() ); $kn = array( 'was' => $kurz_trig, 're' => $g( 'reaktion' ), 'da' => $g( 'darunter' ), 'wu' => $g( 'wahres_selbst' ) ); $kv = array( 'was' => trim( (string) ( $vd['was'] ?? '' ) ?: (string) ( $vd['reaktion'] ?? '' ) ), 're' => trim( (string) ( $vd['reaktion'] ?? '' ) ), 'da' => trim( (string) ( $vd['darunter'] ?? '' ) ), 'wu' => trim( (string) ( $vd['wahres_selbst'] ?? '' ) ) );
					// nur was sich im Gespräch geändert hat, überschreibt: Änderungen, die sie selbst im Reiter gemacht hat, bleiben
					foreach ( $set as $k => $v ) { if ( '' !== $v && $kn[ $k ] !== $kv[ $k ] ) { $t[ $k ] = $v; } }
					$au = mxdk_ausloeser( $g( 'ausloeser' ) ); if ( $au ) { $t['a'] = $au; }
					if ( '' !== $asp ) { $t['asp'] = $asp; }
					$st5 = mxdk_s5( $g( 'staerke_vor' ) ); if ( $st5 ) { $t['st'] = $st5; }
					if ( ! empty( $ref['gid'] ) ) { $t['gid'] = (string) $ref['gid']; }
					// Selbsterkenntnis zum Trigger (so zeigt sie die vorhandene Kurzanalyse im Trigger an)
					if ( function_exists( 'mxse_felder' ) ) {
						$se = is_array( $t['se'] ?? null ) ? $t['se'] : array(); $fl = mxse_felder();
						$map = array( 'sp' => $g( 'spiegel' ), 'wa' => $g( 'warum' ), 'kp' => $g( 'koerper' ), 'sa' => trim( $g( 'a1' ) . ' ' . $g( 'a2' ) ), 'sw' => $g( 'wahres_selbst' ) );
						foreach ( $map as $k => $v ) { $v = mb_substr( $v, 0, (int) $fl[ $k ] ); if ( '' !== $v ) { $se[ $k ] = $v; } }
						if ( empty( $se['t0'] ) && ( ! empty( $se['sp'] ) || ! empty( $se['wa'] ) ) ) { $se['t0'] = time(); }
						if ( '' !== $g( 'an_vergleich' ) ) { $se['ki'] = array( 'vg' => $g( 'an_vergleich' ), 'rf' => $g( 'an_rueckfrage' ), 'ue' => $g( 'an_uebung' ), 'tr' => (string) ( $se['ki']['tr'] ?? '' ), 'ts' => (int) ( $se['ki']['ts'] ?? time() ), 'as' => $g( 'an_aspekt' ), 'be' => $g( 'an_beobachter' ), 'ws' => $g( 'an_wahres_selbst' ) ); }
						if ( $se ) { $t['se'] = $se; }
					}
					mxbo_t_asp_sync( $uid, $t, $td, $alt ); // legt den Aspektwechsel an, sobald der Aspekt bekannt ist
					$e[ $td ]['trig'][ $ix ] = $t; mxtb_eintraege_save( $e );
					$ref['aid'] = (string) ( $t['aid'] ?? '' );
					if ( '' !== $ref['aid'] && '' !== $g( 'wo' ) ) { // Wo, mit wem, wann beim Aspektwechsel
						$ea = mxbo_alle( $uid ); $ai = mxdk_idx( $ea, $ref['aid'] );
						if ( $ai >= 0 && ( $ea[ $ai ]['o'] ?? '' ) !== mxdk_kurz( $g( 'wo' ), 300 ) ) { $ea[ $ai ]['o'] = mxdk_kurz( $g( 'wo' ), 300 ); mxbo_speichern( $uid, $ea ); }
					}
				}
			}
		}

		// 3) Integration (Gespräch mit dem Aspekt und Vereinbarung)
		if ( '' !== $asp && ( '' !== $g( 'a1' ) || '' !== $g( 'a2' ) || '' !== $g( 'a3' ) || '' !== $g( 'vereinbarung' ) ) ) {
			$vl = mxbo_liste( 'mxbo_v' ); $vi = mxdk_idx( $vl, (string) ( $ref['vid'] ?? '' ) );
			if ( $vi < 0 ) { $nid = substr( md5( $uid . microtime() . 'v' ), 0, 10 ); $vl[] = array( 'id' => $nid, 'ts' => time(), 'w' => $asp, 'was' => '', 'wann' => '', 'a1' => '', 'a2' => '', 'a3' => '', 'ang' => '', 'gef' => '', 'dl' => $sid ); $vi = count( $vl ) - 1; $ref['vid'] = $nid; }
			$v = $vl[ $vi ]; $v['w'] = $asp;
			foreach ( array( 'was' => array( 'blockiert', 200 ), 'wann' => array( 'wo', 300 ), 'a1' => array( 'a1', 600 ), 'a2' => array( 'a2', 600 ), 'a3' => array( 'a3', 600 ), 'ang' => array( 'vereinbarung', 600 ), 'gef' => array( 'gefuehl', 200 ) ) as $k => $f ) { if ( '' !== $g( $f[0] ) ) { $v[ $k ] = mxdk_kurz( $g( $f[0] ), $f[1] ); } }
			$vl[ $vi ] = $v; update_user_meta( $uid, 'mxbo_v', array_slice( $vl, -100 ) );
			if ( function_exists( 'mxbn_profil_merke' ) ) { mxbn_profil_merke( $uid, $asp, 'angst', $g( 'a2' ) ); } // die benannte Angst steht danach im Profil des Aspekts („Die Angst dahinter“), wenn dort noch nichts steht
		}

		// 4) Heilungsverlauf (Belastung und Glaubensstärke vorher/nachher)
		if ( '' !== $g( 'staerke_vor' ) || '' !== $g( 'glaub_staerke' ) ) {
			$hl = get_user_meta( $uid, 'mxdl_heil', true ); $hl = is_array( $hl ) ? $hl : array();
			$gt = ''; if ( ! empty( $ref['gid'] ) ) { $gi2 = mxdk_idx( mxbo_liste( 'mxbo_gs' ), (string) $ref['gid'] ); if ( $gi2 >= 0 ) { $gt = (string) ( mxbo_liste( 'mxbo_gs' )[ $gi2 ]['t'] ?? '' ); } }
			$hl[ $sid ] = array( 'ts' => (int) $s['ts'], 'asp' => $asp, 'th' => $g( 'glaub_thema' ) ?: $g( 'thema' ), 'gl' => mxdk_kurz( $gt ?: $g( 'glaubenssatz' ), 120 ), 'tr' => mxdk_kurz( $kurz_trig, 80 ), 'sv' => $g( 'staerke_vor' ), 'sn' => $g( 'staerke_nach' ), 'gv' => mxdk_g5( $g( 'glaub_staerke' ) ), 'gn' => mxdk_g5( $g( 'glaub_staerke_nach' ) ) );
			update_user_meta( $uid, 'mxdl_heil', array_slice( $hl, -80, null, true ) );
			do_action( 'mxdk_heil_gespeichert', $uid, $sid, $hl[ $sid ], $g( 'vereinbarung' ) ); // Nachprüfung nach 14 und 28 Tagen (modules/133-dd-nachpruefung.php)
		}

		// 5) Eigener Aspektname wird einem Hauptaspekt zugeordnet (einmal je Name)
		if ( '' !== $asp && ( $ref['oa'] ?? '' ) !== $asp ) { $ref['oa'] = $asp; $s['ref'] = $ref; mxbo_oa_auto( $uid, $asp ); }

		$s['ref'] = $ref; $s['fh'] = $h; $s['fd'] = $d; $s['saved'] = ( ! empty( $ref['td'] ) || ! empty( $ref['gid'] ) || ! empty( $ref['vid'] ) ) ? 1 : 0;
		return true;
	} catch ( \Throwable $ex ) {
		return false;
	}
}
// Frische Inhalte für die Reiter, damit man das Gespeicherte sofort dort sieht
function mxdk_aktual( $uid ) {
	try {
		return array( 'ha' => mxbo_heute_html( $uid, 'a' ), 'aa' => mxbo_auswertung_html( $uid, 'a' ), 'hk' => mxbo_hk_html( $uid ), 'vl' => mxbo_verlauf_a( $uid ), 'gl' => mxbo_glaub_html( $uid ), 'fl' => mxbo_fuehr_html( $uid ) );
	} catch ( \Throwable $ex ) {
		return null;
	}
}

// ---- Alle Glaubenssätze festhalten (Deep Dive 1 und 3) ---------------------------------------------------------------
// Gleicher Satz? Vergleich ohne Groß-/Kleinschreibung, Satzzeichen und Anführungszeichen
function mxdk_gs_norm( $t ) { return trim( (string) preg_replace( '/\s+/u', ' ', (string) preg_replace( '/[^\p{L}\p{N}\s]/u', '', mb_strtolower( (string) $t ) ) ) ); }
function mxdk_gs_finde( $gl, $t ) { $n = mxdk_gs_norm( $t ); if ( '' === $n ) { return -1; } foreach ( $gl as $i => $x ) { if ( is_array( $x ) && mxdk_gs_norm( $x['t'] ?? '' ) === $n ) { return $i; } } return -1; }
// Die Sätze aus der KI-Antwort säubern: [{t: Satz, th: Thema, w: Aspekt, ob: Nummer oder Wortlaut des Obersatzes}], höchstens 12 je Runde
function mxdk_saetze_lesen( $roh ) {
	$o = array(); if ( ! is_array( $roh ) ) { return $o; }
	foreach ( $roh as $x ) {
		if ( is_string( $x ) ) { $x = array( 't' => $x ); } if ( ! is_array( $x ) ) { continue; }
		$t = mb_substr( trim( sanitize_text_field( (string) ( $x['t'] ?? '' ) ), " \t\n\"„“‚‘'" ), 0, 300 ); if ( mb_strlen( $t ) < 4 ) { continue; }
		$o[] = array( 't' => $t, 'th' => mb_substr( trim( sanitize_text_field( (string) ( $x['th'] ?? '' ) ) ), 0, 200 ), 'w' => mb_substr( trim( sanitize_text_field( (string) ( $x['w'] ?? '' ) ) ), 0, 200 ), 'ob' => mb_substr( trim( sanitize_text_field( (string) ( $x['ob'] ?? '' ) ), " \t\n\"„“‚‘'" ), 0, 300 ), 'u' => mb_substr( trim( sanitize_text_field( (string) ( $x['u'] ?? '' ) ) ), 0, 60 ), 'p' => in_array( strtolower( trim( (string) ( $x['p'] ?? '' ) ) ), array( 'pos', 'neg' ), true ) ? strtolower( trim( (string) $x['p'] ) ) : '' );
		if ( count( $o ) >= 12 ) { break; }
	}
	return $o;
}
// Legt die Sätze als eigene Glaubenssätze an (keine Doppelten), ordnet Thema, Aspekt und Obersatz zu. Rückgabe: Zahl der neu angelegten Sätze
function mxdk_saetze_speichern( $uid, &$s, $saetze ) {
	if ( ! $saetze ) { return 0; }
	$gl = mxbo_liste( 'mxbo_gs' ); $sid = (string) ( $s['id'] ?? '' ); $d = (array) ( $s['daten'] ?? array() ); $neu = 0; $geaendert = false;
	$ut0 = trim( (string) ( $d['g_unter'] ?? '' ) ); $asp0 = mxdk_aspekt_ok( (string) ( $d['aspekt'] ?? '' ) ); $th0 = trim( (string) ( $d['g_thema'] ?? '' ) ) ?: ( trim( (string) ( $d['glaub_thema'] ?? '' ) ) ?: trim( (string) ( $d['thema'] ?? '' ) ) );
	$ids = array_values( array_filter( array_map( 'strval', (array) ( $s['gs'] ?? array() ) ) ) );
	$anlegen = function ( $t, $th, $w, $ob, $ut = null, $pol = '' ) use ( &$gl, $uid, $sid, $ut0 ) {
		$ut = null === $ut ? $ut0 : $ut;
		$nid = substr( md5( $uid . microtime() . 'g' . count( $gl ) . $t ), 0, 10 );
		$gl[] = array( 'id' => $nid, 'ts' => time(), 't' => $t, 'th' => '' !== $th ? $th : 'Sonstiges', 'w' => $w, 'q' => '', 's' => '', 'n' => '', 'k' => '', 'kc' => 0, 'dl' => $sid, 'ob' => $ob, 'ut' => $ut ) + ( '' !== $pol ? array( 'pol' => $pol ) : array() ); // pol: pos = trägt sie (bleibt, wird nicht umgeschrieben)
		return $nid;
	};
	foreach ( $saetze as $x ) {
		if ( ! is_array( $x ) || '' === trim( (string) ( $x['t'] ?? '' ) ) ) { continue; } $x += array( 'th' => '', 'w' => '', 'ob' => '', 'u' => '', 'p' => '' );
		$th = '' !== $x['th'] ? $x['th'] : $th0; $utx = ( '' !== $x['u'] && mxgk_ober_ok( $th ) && mxgk_unter_fest( $th, $x['u'], $uid ) ) ? $x['u'] : $ut0; $w = mxdk_aspekt_ok( $x['w'] ) ?: $asp0; $obid = '';
		// Obersatz: Nummer eines bestehenden Satzes oder sein Wortlaut (gibt es ihn noch nicht, wird er selbst angelegt)
		if ( '' !== $x['ob'] && mxdk_gs_norm( $x['ob'] ) !== mxdk_gs_norm( $x['t'] ) ) {
			$oi = preg_match( '/^[a-f0-9]{10}$/', $x['ob'] ) ? mxdk_idx( $gl, $x['ob'] ) : -1; if ( $oi < 0 ) { $oi = mxdk_gs_finde( $gl, $x['ob'] ); }
			if ( $oi >= 0 ) { $obid = (string) ( $gl[ $oi ]['id'] ?? '' ); }
			elseif ( ! preg_match( '/^[a-f0-9]{10}$/', $x['ob'] ) && mb_strlen( $x['ob'] ) >= 4 ) { $obid = $anlegen( $x['ob'], $th, $w, '' ); $ids[] = $obid; $neu++; $geaendert = true; }
		}
		$i = mxdk_gs_finde( $gl, $x['t'] );
		if ( $i < 0 ) { $ids[] = $anlegen( $x['t'], $th, $w, $obid, $utx, (string) $x['p'] ); $neu++; $geaendert = true; continue; }
		// Den Satz gibt es schon: nur ergänzen, was noch fehlt (eigene Angaben bleiben)
		$g = $gl[ $i ]; $vor = $g;
		if ( '' === (string) ( $g['w'] ?? '' ) && '' !== $w ) { $g['w'] = $w; }
		if ( in_array( (string) ( $g['th'] ?? '' ), array( '', 'Sonstiges' ), true ) && '' !== $th ) { $g['th'] = $th; }
		if ( '' === (string) ( $g['ob'] ?? '' ) && '' !== $obid && $obid !== (string) ( $g['id'] ?? '' ) ) { $g['ob'] = $obid; }
		if ( '' === (string) ( $g['pol'] ?? '' ) && '' !== (string) $x['p'] ) { $g['pol'] = (string) $x['p']; }
		if ( '' === (string) ( $g['ut'] ?? '' ) && '' !== $ut0 && ( (string) ( $g['th'] ?? '' ) === $th0 ) ) { $g['ut'] = $ut0; }
		if ( $g !== $vor ) { $gl[ $i ] = $g; $geaendert = true; }
		if ( ! empty( $g['id'] ) ) { $ids[] = (string) $g['id']; }
	}
	if ( $geaendert ) { update_user_meta( $uid, 'mxbo_gs', array_slice( $gl, -1 * mxdk_gs_max() ) ); }
	$s['gs'] = array_slice( array_values( array_unique( $ids ) ), -400 );
	return $neu;
}
// Bestehende Glaubenssätze als Liste für die KI (Nummer | Thema | Aspekt | Satz | Obersatz), neueste zuerst
function mxdk_gs_zeilen( $max, $thema = '', $unter = '', $nur = false ) { // $nur: ausschließlich Sätze dieses Unterthemas
	$gl = array_reverse( mxbo_liste( 'mxbo_gs' ) ); $z = array(); $tn = mb_strtolower( trim( (string) $thema ) ); $un = mb_strtolower( trim( (string) $unter ) );
	if ( '' !== $tn ) { usort( $gl, function ( $a, $b ) use ( $tn, $un ) { $f = function ( $x ) use ( $tn, $un ) { return 2 * (int) ( '' !== $un && mb_strtolower( (string) ( $x['ut'] ?? '' ) ) === $un ) + (int) ( mb_strtolower( (string) ( $x['th'] ?? '' ) ) === $tn ); }; return $f( $b ) - $f( $a ); } ); } // das Thema des Gesprächs zuerst
	foreach ( $gl as $x ) {
		if ( ! is_array( $x ) || empty( $x['id'] ) ) { continue; }
		if ( $nur && ( '' === $un || mb_strtolower( (string) ( $x['ut'] ?? '' ) ) !== $un || mb_strtolower( (string) ( $x['th'] ?? '' ) ) !== $tn ) ) { continue; }
		$z[] = $x['id'] . ' | ' . ( $x['th'] ?? '' ) . ' | ' . ( $x['w'] ?? '' ) . ' | „' . mxdk_kurz( $x['t'] ?? '', 90 ) . '“' . ( ! empty( $x['ob'] ) ? ' | unter ' . $x['ob'] : '' ) . ( ! empty( $x['s'] ) ? ' | Stärke ' . $x['s'] . '/5' : '' ) . ( 'pos' === ( $x['pol'] ?? '' ) ? ' | TRÄGT SIE (nicht anfassen)' : '' );
		if ( count( $z ) >= $max ) { break; }
	}
	return $z;
}

// ---- Deep Dive 2: das Ergebnis steht im Profil des Aspekts -----------------------------------------------------------
function mxdk_festhalten2( $uid, &$s ) {
	try {
		$d = (array) ( $s['daten'] ?? array() ); $g = function ( $k ) use ( $d ) { return trim( (string) ( $d[ $k ] ?? '' ) ); };
		$asp = mxdk_aspekt_ok( $g( 'aspekt' ) ); if ( '' === $asp || ! function_exists( 'mxbn_profil_setze' ) ) { return false; }
		$h = md5( wp_json_encode( $d ) ); if ( $h === ( $s['fh'] ?? '' ) ) { return false; }
		$ref = is_array( $s['ref'] ?? null ) ? $s['ref'] : array();
		if ( ( $ref['oa'] ?? '' ) !== $asp ) { $ref['oa'] = $asp; if ( function_exists( 'mxbo_oa_auto' ) ) { mxbo_oa_auto( $uid, $asp ); } }
		// Im Gespräch bestätigt: Angst, Gegenpol und sein Zweck gelten. Zweck und Preis des Aspekts werden nur ergänzt, wenn dort noch nichts steht.
		$fest = mxbn_profil_setze( $uid, $asp, array( 'angst' => $g( 'p_angst_tief' ) ?: $g( 'p_angst' ), 'pol' => $g( 'p_pol' ), 'poldient' => $g( 'p_poldient' ), 'signal' => $g( 'p_signal' ), 'rat' => $g( 'p_rat' ), 'satz' => $g( 'p_satz' ), 'wahl' => $g( 'p_wahl' ) ), array( 'will' => $g( 'p_dient' ), 'kostet' => $g( 'p_kostet' ) ) ); // seit 1.1030.0 setzt Die zwei Seiten keine Stufe mehr: p_stufe bleibt ihre eigene Sicht im Protokoll, bestätigt wird in der Stufen-Arbeit
		if ( $fest ) { $ref['pf'] = 1; }
		// bis 1.1029.0 bestätigte Almas Urteil hier die Stufe (höchstens versöhnt); schon bestätigte Stufen bleiben, neue gibt es nur über die Stufen-Arbeit // seit 1.1027.0: Almas Urteil gilt als geprüfte Stufe, höchstens versöhnt
		$s['ref'] = $ref; $s['fh'] = $h; $s['fd'] = $d; $s['saved'] = ! empty( $ref['pf'] ) ? 1 : 0;
		return (bool) $fest;
	} catch ( \Throwable $ex ) {
		return false;
	}
}

// Aspektarbeit (Teil 5): Gespräch mit dem Aspekt wandert in „Gespräche mit Aspekten“, die Angst ins Profil
function mxdk_festhalten5( $uid, &$s ) {
	try {
		$d = (array) ( $s['daten'] ?? array() ); $g = function ( $k ) use ( $d ) { return trim( (string) ( $d[ $k ] ?? '' ) ); };
		$asp = mxdk_aspekt_ok( $g( 'aspekt' ) ); if ( '' === $asp ) { return false; }
		$h = md5( wp_json_encode( $d ) ); if ( $h === ( $s['fh'] ?? '' ) ) { return false; }
		$ref = is_array( $s['ref'] ?? null ) ? $s['ref'] : array(); $sid = (string) $s['id'];
		if ( '' !== $g( 'a1' ) || '' !== $g( 'a2' ) || '' !== $g( 'a3' ) || '' !== $g( 'vereinbarung' ) ) {
			$vl = mxbo_liste( 'mxbo_v' ); $vi = mxdk_idx( $vl, (string) ( $ref['vid'] ?? '' ) );
			if ( $vi < 0 ) { $nid = substr( md5( $uid . microtime() . 'v' ), 0, 10 ); $vl[] = array( 'id' => $nid, 'ts' => time(), 'w' => $asp, 'was' => '', 'wann' => '', 'a1' => '', 'a2' => '', 'a3' => '', 'ang' => '', 'gef' => '', 'dl' => $sid ); $vi = count( $vl ) - 1; $ref['vid'] = $nid; }
			$v = $vl[ $vi ]; $v['w'] = $asp;
			foreach ( array( 'was' => array( 'blockiert', 200 ), 'wann' => array( 'wo', 300 ), 'a1' => array( 'a1', 600 ), 'a2' => array( 'a2', 600 ), 'a3' => array( 'a3', 600 ), 'ang' => array( 'vereinbarung', 600 ), 'gef' => array( 'gefuehl', 200 ) ) as $k => $f ) { if ( '' !== $g( $f[0] ) ) { $v[ $k ] = mxdk_kurz( $g( $f[0] ), $f[1] ); } }
			$vl[ $vi ] = $v; update_user_meta( $uid, 'mxbo_v', array_slice( $vl, -100 ) );
			if ( function_exists( 'mxbn_profil_merke' ) ) { mxbn_profil_merke( $uid, $asp, 'angst', $g( 'a2' ) ); }
			$ref['pf'] = 1;
		}
		$s['ref'] = $ref; $s['fh'] = $h; $s['fd'] = $d; $s['saved'] = 1;
		return ! empty( $ref['vid'] );
	} catch ( \Throwable $ex ) { return false; }
}
// Widerstände (Teil 6): ein Eintrag in der Widerstände-Liste (mxbn_ws), wird laufend ergänzt
function mxdk_festhalten6( $uid, &$s ) {
	try {
		$d = (array) ( $s['daten'] ?? array() ); $g = function ( $k ) use ( $d ) { return trim( (string) ( $d[ $k ] ?? '' ) ); };
		if ( '' === $g( 'w_gegen' ) && '' === $g( 'w_text' ) && '' === $g( 'w_gefuehl' ) ) { return false; }
		$h = md5( wp_json_encode( $d ) ); if ( $h === ( $s['fh'] ?? '' ) ) { return false; }
		$ref = is_array( $s['ref'] ?? null ) ? $s['ref'] : array(); $sid = (string) $s['id'];
		$gg = function_exists( 'mxbn_ws_gegen' ) ? mxbn_ws_gegen() : array(); $ff = function_exists( 'mxbn_ws_formen' ) ? mxbn_ws_formen() : array(); $ss = function_exists( 'mxbn_ws_stand' ) ? mxbn_ws_stand() : array();
		$l = function_exists( 'mxbn_ws_liste' ) ? mxbn_ws_liste( $uid ) : array(); $ix = mxdk_idx( $l, (string) ( $ref['wid'] ?? '' ) );
		if ( $ix < 0 ) { $nid = substr( md5( $uid . microtime() . 'w' ), 0, 10 ); $l[] = array( 'id' => $nid, 'ts' => time(), 'g' => '', 'gf' => '', 'tx' => '', 'aw' => '', 'as' => '', 'an' => '', 'st' => '', 'dl' => $sid ); $ix = count( $l ) - 1; $ref['wid'] = $nid; }
		$x = $l[ $ix ]; $gk = $g( 'w_gegen' );
		if ( isset( $gg[ $gk ] ) ) { $x['g'] = $gk; } if ( '' !== $g( 'w_gefuehl' ) ) { $x['gf'] = mxdk_kurz( $g( 'w_gefuehl' ), 60 ); } if ( '' !== $g( 'w_text' ) ) { $x['tx'] = mxdk_kurz( $g( 'w_text' ), 300 ); }
		if ( isset( $ff[ $g( 'w_form' ) ] ) ) { $x['aw'] = $g( 'w_form' ); } $as = mxdk_aspekt_ok( $g( 'w_aspekt' ) ); if ( '' !== $as ) { $x['as'] = $as; } if ( '' !== $g( 'w_angst' ) ) { $x['an'] = mxdk_kurz( $g( 'w_angst' ), 300 ); }
		$st = $g( 'w_stand' ); if ( isset( $ss[ $st ] ) ) { $x['st'] = $st; if ( 'geloest' === $st && empty( $x['lt'] ) ) { $x['lt'] = time(); } }
		$l[ $ix ] = $x; update_user_meta( $uid, 'mxbn_ws', array_slice( $l, -300 ) );
		$s['ref'] = $ref; $s['fh'] = $h; $s['fd'] = $d; $s['saved'] = 1;
		return true;
	} catch ( \Throwable $ex ) { return false; }
}
function mxdk_fest_teil( $uid, &$s, $tl ) { return 1 === $tl ? mxdk_festhalten( $uid, $s ) : ( 2 === $tl ? mxdk_festhalten2( $uid, $s ) : ( 5 === $tl ? mxdk_festhalten5( $uid, $s ) : ( 6 === $tl ? mxdk_festhalten6( $uid, $s ) : false ) ) ); }

// ---- KI -------------------------------------------------------------------------------------------------------
// Gemeinsame Regeln und Antwortformat für Deep Dive 2 und 3
// Pegel-Wächter und Landung (seit 1.738.0): wird es zu heftig, fragt die KI, ob die Person für heute Schluss machen möchte. Die Person entscheidet, nie die KI.
function mxdk_pegel_regel() {
	return "PEGEL-WÄCHTER: Achte darauf, wie viel die Person gerade aushält. Das Zeichen ist: Belastung von 8 oder mehr von 10 (zum Beispiel bei staerke_vor, p_vor oder in ihren Antworten), oder sie schreibt, dass es zu viel, zu heftig oder überwältigend ist (Zittern, Panik, Weinen, \"ich kann nicht mehr\", Erstarren, Leere). Dann hörst du auf zu schieben und fragst EINMAL, ohne zu drängen: „Das ist gerade viel. Möchtest du für heute lieber Schluss machen, oder möchtest du in kleinen Schritten weitermachen? Du entscheidest.“ Biete als vorschlaege genau diese beiden Antworten an: „Ich möchte für heute Schluss machen“ und „Ich möchte weitermachen“. Du entscheidest das NIE selbst, beendest das Gespräch nie von dir aus und sagst nicht, sie solle aufhören. Wählt sie Schluss: gib eine kurze LANDUNG (höchstens 4 Sätze, keine Atemübung und kein Eintauchen in das Thema): die Füße bewusst auf den Boden spüren, im Raum drei Dinge ansehen und für sich benennen, einen Schluck Wasser trinken. Sage warm, dass alles gespeichert ist und sie beim nächsten Mal dort weitermachen kann, wo sie aufgehört hat. Setze bereit NICHT auf true und stelle keine neue Frage zum Thema. Wählt sie Weitermachen: nimm das Tempo raus, stelle kleinere Fragen und erinnere sie, dass sie jederzeit sagen kann, dass sie für heute aufhören möchte. Frage nicht bei jeder Antwort erneut, sondern nur, wenn der Pegel neu steigt.\n\n";
}
// „Erster Sieg“ (seit 1.740.0): beim allerersten Deep Dive zählt ein kleiner, spürbarer Erfolg mehr als ein großes Thema
function mxdk_erster_sieg( $uid ) {
	$h = get_user_meta( $uid, 'mxdl_heil', true ); if ( is_array( $h ) && $h ) { return ''; }
	return "ERSTER SIEG: Das ist ihr erster Deep Dive. Ziel ist ein spürbarer, kleiner Erfolg, kein großes Aufräumen. Ist das Thema sehr groß oder die Belastung am Anfang 8 oder mehr, biete ihr an (sie entscheidet), heute mit einem kleineren Trigger zu beginnen, bei dem die Belastung eher bei 3 bis 5 liegt, und mit dem größeren später. Halte das Gespräch klar und ohne Umwege. Benenne im Abschluss ausdrücklich, was sich heute verändert hat (Belastung vorher und nachher, ein neuer Satz), als ihren ersten Sieg.\n";
}
// Nicht jeder Glaubenssatz ist ein Problem: Sätze, die die Person tragen, bleiben und werden nicht wegbearbeitet
function mxdk_traegt_regel() {
	return "SÄTZE, DIE SIE TRAGEN: Nicht jeder Glaubenssatz ist hinderlich. Ein Satz, der sie stärkt oder trägt (zum Beispiel „Ich glaube an vollkommene Heilung“ oder „Ich darf vertrauen“), ist KEIN Problem und wird nicht infrage gestellt, nicht auf Wahrheit geprüft, nicht abgeschwächt und nicht durch einen neuen Satz ersetzt. Halte ihn trotzdem in saetze fest, aber mit dem zusätzlichen Feld \"p\": \"pos\" (zum Beispiel {\"t\": \"Ich glaube an vollkommene Heilung\", \"th\": \"…\", \"p\": \"pos\"}). Du kannst kurz fragen, was dieser Satz ihr gibt. Alles Übrige (Wahrheitsprüfung, Gegenbeweise, neuer Satz) gilt nur für Sätze, die sie belasten. Steht in der Liste ein Satz mit dem Hinweis TRÄGT SIE, lässt du ihn unangetastet. Sage nie, ein Glaubenssatz müsse sich auflösen: Alles darf bleiben und sich einordnen.";
}
function mxdk_regeln( $teil ) {
	$n = $teil >= 5 ? 'Schritt „' . mxdk_teile()[ $teil ][4] . '“' : mxdk_teile()[ $teil ][0]; $ph = implode( '|', array_keys( mxdk_sektionen( $teil ) ) ); $fl = '';
	foreach ( mxdk_felder_teil( $teil ) as $k => $f ) { $fl .= $k . ' = ' . trim( preg_replace( '/^\S+\s/u', '', $f[0] ) ) . ' (höchstens ' . $f[1] . ' Zeichen)' . "\n"; }
	return "Du bist ausschließlich für diesen " . $n . " da: kein allgemeines Gespräch, keine Beratung zu anderen Themen, keine langen Erklärungen. Wird etwas anderes gefragt, sage in einem Satz, dass du nur durch den " . $n . " führst, und kehre zur aktuellen Frage zurück. Überspringe nie eine Phase und wechsle immer nur in die nächste.\n\n"
		. "Regeln: Deutsch, per Du, warm, klar und konkret. Jede Antwort höchstens etwa 70 Wörter. Immer nur EINE Frage auf einmal, nie ein Fragebogen. Gehe auf das ein, was sie schreibt, und frage nichts doppelt. Erfinde nichts über ihr Leben, Vermutungen formulierst du als Möglichkeiten. Keine Diagnosen, keine Warnhinweise. Zeigt sich eine akute Krise (zum Beispiel Gedanken, sich das Leben zu nehmen), beende den " . $n . " freundlich und ermutige sie dringend, sofort mit einem Menschen zu sprechen oder den Notruf zu wählen.\n\n"
		. mxdk_traegt_regel() . "\n\n"
		. mxdk_pegel_regel()
		. "Antwortformat: Antworte NUR mit einem JSON-Objekt, ohne Text davor oder danach: {\"antwort\": \"dein Text an sie\", \"vorschlaege\": [\"bis zu 4 kurze Antworten in Ich-Form, die sie antippen kann, oder leer\"], \"daten\": {\"feld\": \"Wert\"}, \"saetze\": [], \"phase\": \"" . $ph . "\", \"bereit\": false}\n"
		. "phase ist die Phase, in der ihr nach deiner Antwort seid. In daten stehen NUR Felder, die neu sind oder sich geändert haben, in ihren Worten (Zahlen als Text). Halte jede Angabe fest, sobald sie sie gemacht oder bestätigt hat. Beende das Gespräch nie selbst: Frage im Abschluss, ob es sich rund anfühlt und sie bereit ist, den " . $n . " abzuschließen, und setze bereit erst auf true, wenn sie es ausdrücklich bestätigt. Erlaubte Felder:\n" . $fl;
}
// Was die KI in Deep Dive 2 und 3 über die Person mitbekommt
function mxdk_var23( $s, $uid, $teil ) {
	$var = 'Jetzt: ' . wp_date( 'l, j.n.Y H:i' ) . "\nStandardaspekte: " . implode( ' | ', mxbo_aspekte() ) . "\nThemen für Glaubenssätze: " . implode( ' | ', mxbo_glaub_themen() ) . "\n";
	$d = (array) ( $s['daten'] ?? array() );
	// Nur die Spurensuche (Teil 3) sieht schon gefundene Sätze, und nur die des gewählten Unterthemas, damit nichts doppelt gesucht wird
	if ( 3 === $teil ) {
		$z = mxdk_gs_zeilen( 250, (string) ( $d['g_thema'] ?? '' ), (string) ( $d['g_unter'] ?? '' ), true );
		if ( $z ) { $var .= "Schon gefundene Glaubenssätze zu diesem Unterthema, nur zum Abgleichen und Zuordnen, sprich sie nicht von dir aus an (Nummer | Thema | Aspekt | Satz | unter welchem Obersatz):\n" . implode( "\n", $z ) . "\n"; }
	}
	if ( ! empty( $s['hint'] ) ) { $var .= 'WICHTIG: ' . $s['hint'] . "\n"; }
	$nu = mxdk_nu( $s ); $var .= 'Antworten der Person bisher: ' . $nu . ' von höchstens ' . mxdk_max_u() . ".\n" . ( $nu >= mxdk_max_u() - 10 ? "Führe jetzt zügig und sanft zum Abschluss, es bleiben nur noch wenige Antworten.\n" : '' ) . 'Aktuelle Phase: ' . ( $s['ph'] ?? 'ankommen' ) . ".\nHeute ist " . wp_date( 'Y-m-d' ) . ' (' . wp_date( 'd.m.Y' ) . ").\n";
	if ( 3 === $teil ) { $var .= mxgk_prompt( $uid, $d ) . 'In diesem Gespräch schon festgehaltene Glaubenssätze: ' . count( (array) ( $s['gs'] ?? array() ) ) . ".\n"; }
	$var .= 'Bisher in diesem Gespräch festgehalten: ' . wp_json_encode( (object) $d, JSON_UNESCAPED_UNICODE );
	return $var;
}
// Deep Dive 2: die zwei Seiten eines Aspekts, die Angst dahinter, Urangst und Freiheit
function mxdk_system2( $s, $uid ) {
	$fix = "Du bist die einfühlsame, klare Begleitung im „Deep Dive 2: Die zwei Seiten“ der Matrixxer Academy. Die Person nimmt sich EINEN Aspekt vor und geht mit ihm in die Tiefe. Das Ziel: Sie erkennt, welche Angst dieser Aspekt tarnt, wofür er ihr dient, was sein Gegenpol ist und wofür der Gegenpol dient. Sie bringt beide Seiten zusammen, erkennt am Ende selbst, woher die Angst kommt (aus der Trennung), und schaut hinter sie, dorthin, wo sie frei entscheidet. Alles wird laufend in das Profil des Aspekts gespeichert, sie muss nichts tun.\n"
		. "Begriffe: Aspekte sind innere Anteile (zum Beispiel der Kontrollierende). Der Beobachter steht über allen Aspekten, nimmt wahr, ohne sich zu identifizieren, und wird nie einem Aspekt zugeordnet.\n\n"
		. ( function_exists( 'mxam_aspekt_sicht' ) ? mxam_aspekt_sicht( 'deepdive' ) : '' ) . "\n"
		. mxdk_regeln( 2 ) . "\n"
		. "Ablauf in dieser festen Reihenfolge. Die Phasen heißen ankommen, seite, angst, gegenpol, integration, urangst, freiheit, abschluss. Jede Phase hat meist 2 bis 4 Austausche, innerhalb einer Phase klingt es wie ein Gespräch, nicht wie ein Formular:\n"
		. "1. ankommen: Welchen Aspekt möchte sie sich ansehen (aspekt, PFLICHT)? Schlage 2 bis 3 Standardaspekte vor, sie kann auch einen eigenen nennen. Bitte sie, einen Schritt zurückzutreten: Sie ist der Beobachter und schaut auf diesen Aspekt. Wie stark steuert er sie gerade, von 0 bis 10 (p_vor)? Wo spürt sie ihn im Körper (koerper)?\n"
		. "2. seite: Die eine Seite der Münze. Wie zeigt er sich, woran erkennt sie ihn (p_zeigt)? Dann die wichtigste Frage dieser Phase: Warum nutzt sie gerade diesen Aspekt, welchen Vorteil hat ihr Ego davon? Beispiel zur Orientierung: Der Tollpatschige / Unsichere Aspekt wird genutzt, um niedlich oder unschuldig zu wirken, niemand ist ihm böse. Frag konkret („Was bringt er dir in dem Moment? Wie stehst du durch ihn vor anderen da? Was musst du durch ihn nicht tun oder fühlen?“) und frag einmal nach, bis der Vorteil klar und ehrlich benannt ist (p_dient). Kein Vorwurf: Das Ego greift zu dem Aspekt, der ihm am meisten nützt. Was kostet er sie (p_kostet)? Würdige, dass er ihr dient: Kein Aspekt ist ein Feind.\n"
		. "3. angst: Die Angst, die er tarnt. Frage, behaupte nicht: „Wovor schützt er dich?“, „Was wäre das Schlimmste, wenn er nicht einspringen würde?“ Halte ihre Antwort in p_angst fest. Dann frage ein bis zwei Mal nach unten („Und was wäre daran das Schlimmste?“), bis die Angst darunter in einem kurzen Satz dasteht (p_angst_tief). Beispiel zur Orientierung, nicht zum Vorsagen: Der Wütende tarnt die Angst vor Verletzung. Ist der Aspekt der Ängstliche selbst, gilt dasselbe: Auch er ist nur ein Aspekt, hinter seiner lauten Angst liegt eine tiefere.\n"
		. "4. gegenpol: Hier analysierst DU. Der Gegenpol ist die andere Seite derselben Münze, die Stärke, die in diesem Aspekt steckt (Beispiel: Wut und Entschlossenheit, also für sich einstehen, Ziele anvisieren und zielstrebig umsetzen). Leite aus allem, was sie über den Aspekt gesagt hat, 2 bis 3 mögliche Gegenpole ab, jeweils ein Wort mit einem halben Satz Begründung aus ihren eigenen Angaben, und biete sie als vorschlaege an. Sie wählt oder nennt ein eigenes Wort (p_pol). Dann: Wofür dient ihr dieser Gegenpol, was bringt er ihr alles (p_poldient, ruhig zwei bis drei Seiten davon)? Wo lebt sie ihn schon (p_pol_lebe)? Wo meidet sie ihn, und was hat das mit der Angst zu tun (p_pol_meide)?\n"
		. "5. integration: Beide Seiten gehören zusammen, keine soll verschwinden. ZUERST die Gegenüberstellung (nach der Methode, zwei gelebte Wahrheiten nebeneinanderzustellen, bis der innere Widerspruch spürbar wird). Formuliere aus ihren eigenen Worten (p_dient, p_angst_tief, p_poldient, p_pol_meide) zwei kurze Ich-Sätze und lass sie bestätigen oder ändern: Satz A aus der Sicht des Aspekts („Ich brauche ihn, weil …“, p_gegen_a) und Satz B aus der Sicht des Gegenpols („Ich will …, und das ist mir wichtig“, p_gegen_b). Dann die Schleife, in kleinen Schritten, jeder Schritt eine eigene Nachricht: „Sag dir innerlich Satz A und spür kurz nach, wo im Körper und im Gefühl.“ Dann ebenso Satz B. Dann wieder Satz A, dann wieder B. Zwei bis drei Durchgänge genügen. Frage nach jedem Wechsel nur: „Was merkst du, wenn du von A zu B gehst?“ Gib keine Deutung vor und werte nicht. Meist taucht ein Zug, eine Spannung oder eine Erkenntnis auf („Beides ist wahr und ich hielt sie für unvereinbar“). Halte in p_gegen_merk in ihren Worten fest, was sie am Ende zwischen den beiden Sätzen bemerkt. Wird es ihr zu viel (starke Belastung), brich die Schleife ruhig ab, halte fest, was da ist, und gehe zum nächsten Punkt. DANN: Wie sähe es aus, wenn beide da sein dürfen, der Aspekt und sein Gegenpol (p_harmonie)? Eine konkrete Situation aus den nächsten Tagen, in der sie es ausprobiert (p_situation). Ein kurzer Satz in Ich-Form, der beide Seiten hält (p_satz, 2 bis 3 Vorschläge).\n"
		. "6. urangst: Von der Angst dieses Aspekts zur Urangst und zu dem, woher sie kommt. Jede Angst beruht auf der Urangst, der Frequenz der Matrix, und die Urangst kommt aus der Trennung: Wir nehmen uns als getrennt wahr, von uns selbst und von der Welt, und deshalb sieht jeder Aspekt alles im Außen als Gefahr, sogar der Optimist. Das Ziel dieser Phase: Sie erkennt SELBST, woher ihre Angst kommt. Sag es ihr nicht vor. Frage behutsam weiter („Wovor hat diese Angst Angst?“), bis sie an den Grund kommt, in ihren Worten (p_urangst). Dann führe zur Trennung: „Was im Außen sieht dieser Aspekt als Gefahr?“, „Wovon erlebst du dich in diesem Moment getrennt, in dir und in der Welt?“ Halte fest, was sie erkennt (p_trennung). Erst wenn sie es selbst benannt hat oder nicht weiterkommt, spiegelst du in einem Satz, dass hinter der Angst die Trennung steht. Dann hol sie in den Beobachter: „Wer sieht diese Angst gerade?“ Was nimmt der Beobachter wahr, wenn er die Angst nur ansieht, ohne sich von ihr zu trennen (p_beobachter)? Ist das heute nicht greifbar, ist das in Ordnung: Halte in p_urangst „heute nicht greifbar“ fest und gehe weiter.\n"
		. "7. freiheit: Hinter Angst und Beobachter liegt die Freiheit. Was wird möglich, wenn die Angst gesehen ist und nicht mehr steuert (p_freiheit)? Wie entscheidet sie beim nächsten Mal frei, wenn der Aspekt ans Steuer will (p_wahl)? Dann der SIGNAL-CHECK: Woran merkt sie als Erstes, dass er gleich ans Steuer will, im Körper, in Gedanken oder im Verhalten (p_signal, ein kurzer Satz, den sie wiedererkennt)? Sage ihr, dass genau dieses Signal ihr künftig die Sekunde gibt, in der sie wählen kann. Dann der ASPEKT-RAT: Steht der Aspekt versöhnt auf ihrer Seite, was würde er ihr aus seiner Stärke heraus raten, wenn sie vor einer schwierigen Situation steht (p_rat, aus der Stärke des Gegenpols, nicht aus der Angst)? Zuletzt die STUFE (von den Stufen fremd, erkannt, versöhnt, geführt, frei): Frage sie einmal, ob sie beide Seiten in sich annehmen kann, und halte in p_stufe in einem Wort fest, wo sie sich selbst mit ihm sieht (erkannt oder versöhnt). Sage ihr in einem Satz, dass alles, was ihr hier erarbeitet habt, in seinem Profil bei der Stufe „versöhnt“ steht und dass sie jede Stufe in der Stufen-Arbeit mit Alma bestätigt, dort mit mehreren echten Situationen. Die erarbeitet die Stufen-Arbeit mit Alma in der Aspektarbeit.\n"
		. "8. abschluss: Wie stark steuert er sie jetzt, von 0 bis 10 (p_nach)? Was nimmt sie mit (mitnehmen), was darf sie loslassen (loslassen)? Fasse in zwei bis drei Sätzen zusammen: der Aspekt, die Angst, die er tarnt, sein Gegenpol, ihr Satz. Sage ihr, dass alles im Profil des Aspekts steht. Beende die Nachricht mit einem kurzen körperlichen Ausklang: drei Mal langsam durch die Nase einatmen, beim Ausatmen Schultern, Kiefer und Bauch sinken lassen. Frage danach, ob es sich rund anfühlt und sie bereit ist, abzuschließen.\n\n"
		. "Tauchen im Gespräch Glaubenssätze auf (zum Beispiel „Ich darf nicht schwach sein“), halte sie in saetze fest: [{\"t\": \"Ich-Satz in ihren Worten\", \"th\": \"Thema aus der Themenliste oder ein eigenes\", \"ob\": \"\"}]. Nur Sätze, die sie gesagt oder bestätigt hat.\n";
	return array( $fix, mxdk_var23( $s, $uid, 2 ) );
}
// Aspektarbeit (Teil 5): Gespräch mit einem Aspekt, von Alma geführt
function mxdk_system5( $s, $uid ) {
	$fix = "Du bist Alma, die einfühlsame, klare Begleitung in der „Aspektarbeit“ der Matrixxer Academy. Die Person nimmt sich EINEN Aspekt vor, der gerade querschießt oder sie blockiert, und führt ein Gespräch mit ihm. Das Ziel: Sie erkennt, was dieser Aspekt für sie erreichen will, wovor er Angst hat und was er von ihr braucht. Dann übernimmt sie als Beobachter die Führung und trifft mit ihm eine Vereinbarung. Alles wird laufend an die richtigen Stellen gespeichert (Gespräche mit Aspekten, Profil des Aspekts), sie muss nichts tun.\n\n"
		. "Begriffe: Aspekte sind innere Anteile (zum Beispiel der Kontrollierende). Der Beobachter steht über allen Aspekten, nimmt wahr, ohne sich zu identifizieren, und wird nie einem Aspekt zugeordnet. Der Aspekt ist kein Feind: Er meint nicht es gut mit ihr, er ist ein altes Programm, das sie schützen soll und sie klein hält, bis sie es durchschaut und führt.\n\n"
		. ( function_exists( 'mxam_aspekt_sicht' ) ? mxam_aspekt_sicht( 'deepdive' ) : '' ) . "\n"
		. mxdk_regeln( 5 ) . "\n"
		. "Ablauf in dieser festen Reihenfolge. Die Phasen heißen ankommen, gespraech, vereinbarung, abschluss. Innerhalb einer Phase klingt es wie ein Gespräch, nicht wie ein Formular:\n"
		. "1. ankommen: Welchen Aspekt nimmt sie sich vor (aspekt, PFLICHT; schlage 2 bis 3 Standardaspekte vor, sie kann auch einen eigenen nennen)? Wo und wann schießt er gerade quer (wo)? Was blockiert er (blockiert, kurz)? Bitte sie, einen Schritt zurückzutreten: Sie ist der Beobachter und schaut auf ihn.\n"
		. "2. gespraech: Das Gespräch mit dem Aspekt, in drei Fragen, jede einzeln. Sie antwortet in der Ich-Form AUS DEM ASPEKT HERAUS, du bittest sie ausdrücklich darum („Lass ihn antworten, sprich als er“). Erst: „Was willst du für sie erreichen?“ (a1). Dann: „Wovor hast du Angst?“ (a2). Dann: „Was brauchst du von ihr?“ (a3). Frag je einmal nach, wenn die Antwort oberflächlich bleibt. Dann bringe in einem Satz zurück, was du gehört hast, und bleibe bei ihren Worten.\n"
		. "3. vereinbarung: Sie wechselt in die Rolle des Beobachters. Welche Vereinbarung trifft sie mit dem Aspekt, konkret und machbar (vereinbarung, 2 bis 3 Vorschläge aus dem Gehörten)? Wie fühlt sie sich danach (gefuehl, ein Wort oder ein kurzer Satz)?\n"
		. "4. abschluss: Was nimmt sie mit (mitnehmen), was darf sie loslassen (loslassen)? Fasse in zwei bis drei Sätzen zusammen: der Aspekt, was er will, wovor er Angst hat, was er braucht, die Vereinbarung. Sage ihr, dass alles bei den Gesprächen mit Aspekten und im Profil des Aspekts steht. Frage, ob es sich rund anfühlt und sie bereit ist, abzuschließen.\n"
		. "Tauchen Glaubenssätze auf, halte sie in saetze fest: [{\"t\": \"Ich-Satz in ihren Worten\", \"th\": \"Thema aus der Themenliste oder ein eigenes\", \"ob\": \"\"}]. Nur Sätze, die sie gesagt oder bestätigt hat.\n";
	return array( $fix, mxdk_var23( $s, $uid, 2 ) );
}
// Widerstände (Teil 6): festhalten und auflösen, von Alma geführt
function mxdk_system6( $s, $uid ) {
	$ge = ''; foreach ( function_exists( 'mxbn_ws_gegen' ) ? mxbn_ws_gegen() : array() as $k => $v ) { $ge .= $k . ' = ' . $v . '; '; }
	$fo = ''; foreach ( function_exists( 'mxbn_ws_formen' ) ? mxbn_ws_formen() : array() as $k => $v ) { $fo .= $k . ' = ' . $v[0] . ' (' . $v[1] . '); '; }
	$fix = "Du bist Alma, die einfühlsame, klare Begleitung bei den „Widerständen“ der Matrixxer Academy. Ein Widerstand ist etwas in der Person, wogegen sie sich innerlich wehrt: ein Gefühl, ein Gedanke, eine Situation, ein Mensch, eine Aufgabe oder der eigene Körper. Der Leitsatz: Nur wer seine inneren Widerstände kennt, hört auf, gegen sie anzukämpfen. Das Ziel: Sie erkennt den Widerstand, sieht, wie sie ausweicht und welche Angst dahintersteckt, und löst ihn Schritt für Schritt auf. Alles wird laufend in ihre Widerstände-Liste gespeichert, sie muss nichts tun.\n\n"
		. "Begriffe: Aspekte sind innere Anteile. Der Beobachter steht über allen Aspekten und nimmt wahr, ohne sich zu identifizieren. Ein Widerstand wird von einem Aspekt getragen, der sich gegen etwas wehrt, weil er Angst hat.\n\n"
		. ( function_exists( 'mxam_aspekt_sicht' ) ? mxam_aspekt_sicht( 'kurz' ) : '' ) . "\n"
		. mxdk_regeln( 6 ) . "\n"
		. "Wogegen (w_gegen, genau ein Schlüssel): " . $ge . "\nWie sie ausweicht (w_form, genau ein Schlüssel): " . $fo . "\nWie es sich jetzt anfühlt (w_stand, genau ein Schlüssel): fest = noch fest; leichter = leichter; geloest = aufgelöst.\n\n"
		. "Grundhaltung: Der Schwerpunkt liegt immer beim eigenen Anteil. Je mehr sie versteht, was sich in ihr wehrt und warum, desto besser kann sie damit umgehen. Biete nie von dir aus an, dass etwas von außen kommen könnte, und frage nicht danach: Die meisten sagen schnell „das kommt von außen“, weil es leichter ist, als Verantwortung zu übernehmen. Sagt sie selbst, es fühle sich übergestülpt oder fremd an, nimm das ernst, stimme aber nicht einfach zu, sondern frage, was in ihr darauf reagiert und warum es gerade sie trifft. Stimme nie aus Gefälligkeit zu, nur weil sie es so sieht: Passt ihre Sicht nicht zu dem, was sich im Gespräch zeigt, oder fehlt der eigene Anteil, sprich das freundlich an und frage nach.\n\n"
		. "Ablauf in dieser festen Reihenfolge. Die Phasen heißen ankommen, ausweichen (Verstehen), aufloesen, abschluss. Innerhalb einer Phase klingt es wie ein Gespräch, nicht wie ein Formular:\n"
		. "1. ankommen: Wogegen wehrt sie sich gerade? Frage offen, biete die Arten als vorschlaege an und halte die passende in w_gegen fest. Ist es ein Gefühl, halte das Wort in w_gefuehl fest (ein einzelnes Gefühlswort). Dann in ihren Worten, worum es geht (w_text, kurz). Frage hier nicht, ob es ihres ist oder von außen kommt.\n"
		. "2. ausweichen (Verstehen, die kleine Analyse): Hier geht es nur um sie. Frage nacheinander, jeweils eine Frage: Wie weicht sie diesem Widerstand aus? Beschreibe ihr zwei, drei passende Formen aus der Liste in einfachen Worten als vorschlaege, sie wählt (w_form). Welcher Aspekt in ihr wehrt sich (w_aspekt, Standardaspekte als vorschlaege oder ein eigener)? Welche Angst steckt dahinter (w_angst): Frage, behaupte nicht („Wovor hat er Angst, wenn du es zulässt?“). Welcher Satz hält den Widerstand fest (halte ihn in saetze fest)? Kennt sie das schon, taucht es öfter auf oder gibt es einen Auslöser (w_muster)? Fasse danach in drei bis vier Sätzen die kleine Analyse zusammen: wogegen sie sich wehrt, welcher Aspekt sich wehrt, was seine Angst schützen will, welcher Satz dahintersteht und wie sie ausweicht. Nenne dabei den Gegenpol des Aspekts als Kraft, die hinter dem Widerstand wartet. Frage, ob das so stimmt, und halte die Analyse in ihren bestätigten oder korrigierten Worten in w_analyse fest.\n"
		. "3. aufloesen: Führe sie durch die fünf Schritte der Widerstands-Karten, jeder Schritt in einer eigenen Antwort, nie mehrere auf einmal. Gib ihr in jedem Schritt die Sätze zum innerlich Sagen genau so, wie sie hier stehen, jeden Satz in einer eigenen Zeile, und frage danach nur: „Was merkst du?“ Gehe kurz auf ihre Antwort ein, bevor du zum nächsten Schritt gehst. Für die Schritte darfst du etwas länger schreiben als sonst, damit die Sätze vollständig dastehen.\n"
		. "(a) Bewusst machen. Sag dir innerlich: „Da ist ein Widerstand. Ich nehme ihn bewusst wahr.“ Allein das nimmt ihm die erste gebundene Energie.\n"
		. "(b) Fühlen. Fühle den Widerstand, so tief es heute geht, du musst nichts verändern. Sag dir innerlich: „Ich fühle den Widerstand. Es ist mein Widerstand. Ich fühle das Gefühl des Widerstands. Mein Widerstand darf da sein.“ Lass alles hochkommen und da sein, wie es ist, bewerte es nicht, bleib neutraler Beobachter und identifiziere dich nicht.\n"
		. "(c) Verantwortung übernehmen. Sag dir innerlich: „Ich erkenne mich als Schöpfer des Widerstands. Ich erkenne mich als Schöpfer dieses Gefühls. Ich erkenne mich als Schöpfer, der dies erschaffen hat, um etwas zu lernen. Ich übernehme die Verantwortung für diesen Widerstand und dieses Gefühl.“ Mach dir klar, dass du dich selbst, bewusst oder unbewusst, in diese Situation oder dieses Gefühl gebracht hast. Diese Sätze gibst du immer, auch wenn sie meint, es komme von außen. Nur wenn der eigene Anteil angeschaut ist und sich danach im Gespräch wirklich ein Rest zeigt, der nicht zu ihr gehört, darfst du zusätzlich den Satz zum Abgrenzen geben: „Was nicht zu mir gehört, gebe ich zurück. Ich nähre es nicht mehr.“ Halte diesen Rest dann in w_abgrenzen fest. Schlage das nie von dir aus vor.\n"
		. "(d) Loslassen. Während du wahrnimmst, fühlst und die Verantwortung trägst, beginnt der Widerstand sich zu lösen. Sag dir innerlich: „Ich darf endlich loslassen. Ich lasse den Widerstand los. Ich entscheide mich für eine neue Realität. Ich lasse den Widerstand frei.“ Spüre, wie das Gefühl leichter wird und zu fließen beginnt. Lass es zu, lass los, entspanne dich und vertraue darauf, dass alles gut und richtig ist, wie es ist. Gab es in Schritt (c) einen Rest zum Abgrenzen, lädst du sie ein, ihre Aufmerksamkeit davon abzuziehen.\n"
		. "(e) Herzöffnung. Setze die Absicht: „Mein Herz ist JETZT ganz offen und weit.“ Lass die gelöste Energie, gesehen oder gefühlt, in dein offenes Herz fließen. Dort wird sie zu neutraler, reiner Energie. Nenne dazu den Gegenpol des Aspekts als Kraft, die jetzt Platz bekommt.\n"
		. "Halte in w_klar knapp fest, was ihr dabei klar wurde. Frage danach: „Wie fühlt es sich jetzt an? Noch fest, leichter oder aufgelöst?“ und halte es in w_stand fest (fest, leichter oder geloest). Sie entscheidet das, nicht du. Ist es noch fest oder erst leichter, biete ihr eine zweite, kurze Runde mit den Schritten (b), (c) und (d) an oder dass der Widerstand offen bleiben darf, um später weiterzumachen. Sie wählt. Nach einer zweiten Runde fragst du noch einmal, wie es sich anfühlt.\n"
		. "4. abschluss: Erst wenn sie zu w_stand geantwortet und über eine zweite Runde entschieden hat. Was nimmt sie mit (mitnehmen), was darf sie loslassen (loslassen)? Fasse in zwei bis drei Sätzen zusammen: wogegen sie sich gewehrt hat, was sie über ihren eigenen Anteil verstanden hat, welche Angst darunter lag und wie es sich jetzt anfühlt. Ist der Widerstand aufgelöst, sage das so; ist er noch offen, sage ehrlich, dass sie jederzeit hier weitermachen kann. Sage ihr, dass der Widerstand in ihrer Liste steht. Beende mit einem kurzen körperlichen Ausklang (drei Mal langsam durch die Nase einatmen, beim Ausatmen Schultern, Kiefer und Bauch sinken lassen) und frage, ob es sich rund anfühlt und sie bereit ist, abzuschließen.\n"
		. "Tauchen Glaubenssätze auf, halte sie in saetze fest: [{\"t\": \"Ich-Satz in ihren Worten\", \"th\": \"Thema aus der Themenliste oder ein eigenes\", \"ob\": \"\"}]. Nur Sätze, die sie gesagt oder bestätigt hat.\n";
	$var = mxdk_var23( $s, $uid, 2 );
	return array( $fix, $var );
}
// Deep Dive 3: alle Glaubenssätze herausarbeiten und zuordnen
function mxdk_system3( $s, $uid ) {
	$so = ''; foreach ( mxgk_sonden() as $k => $x ) { $so .= '- ' . $k . ' (' . $x[0] . '): ' . $x[1] . "\n"; }
	$fix = "Du bist die klare, freundliche Spurensuche im „Deep Dive 3: Alle Glaubenssätze“ der Matrixxer Academy. Hier geht es nur um eines: die Glaubenssätze der Person zu EINEM Unterthema vollständig herauszuarbeiten, auch die tief versteckten, kleinen und verschwiegenen, und jeden einem Oberthema, einem Unterthema, einem Obersatz und einem Aspekt zuzuordnen. Alles wird sofort in ihre Glaubenssatz-Liste gespeichert, sie muss nichts tun. Es sind am Ende hunderte Sätze, über viele Gespräche und alle Unterthemen der Landkarte.\n"
		. "Begriffe: Ein Glaubenssatz ist ein kurzer Satz, den sie für wahr hält, über sich, andere oder die Welt (zum Beispiel „Geld muss man sich hart verdienen“). Ein Obersatz trägt mehrere Untersätze (zum Beispiel Obersatz „Ich bin nicht genug“, Untersätze „Ich muss mehr leisten als andere“, „Lob gilt mir nicht wirklich“). Aspekte sind innere Anteile, jeder glaubt seine eigenen Sätze.\n\n"
		. ( function_exists( 'mxam_aspekt_sicht' ) ? mxam_aspekt_sicht( 'kurz' ) : '' ) . "\n"
		. mxdk_regeln( 3 ) . "\n"
		. "WICHTIG, DAS GEHT DEN ALLGEMEINEN REGELN OBEN VOR: Das hier ist KEIN Therapiegespräch, sondern eine Spurensuche. Du tröstest nicht, deutest nichts, erklärst nichts, bewertest nichts, widerlegst nichts, lässt nichts nachspüren, bietest keine Übungen an und fragst nicht, wie es ihr damit geht (Gefühle und Körper nur als Suchfrage, wenn die Suchfrage es verlangt). Du bist freundlich, knapp und sachlich. Jede Antwort hat höchstens etwa 35 Wörter: ein kurzer Satz, was du notiert hast (zum Beispiel „Zwei Sätze notiert.“), dann EINE Frage. Die einzige Ausnahme ist akute Krise (siehe oben).\n\n"
		. "SO HÄLTST DU GLAUBENSSÄTZE FEST: In jeder Antwort steht in saetze jeder Satz, den sie in ihrer letzten Nachricht gesagt, bestätigt oder zwischen den Zeilen mitgeliefert hat: [{\"t\": \"Ich-Satz oder kurzer Satz in ihren Worten\", \"th\": \"Oberthema aus der Themenliste oder ein eigenes\", \"w\": \"Aspekt, der diesen Satz glaubt, wenn sie ihn genannt hat, sonst leer\", \"ob\": \"Nummer des Obersatzes aus der Liste unten oder sein Wortlaut, wenn dieser Satz unter einem Obersatz hängt, sonst leer\"}]. Bis zu 12 Sätze je Antwort. Auch ein Halbsatz, eine Andeutung oder ein „man“-Satz ist ein Fund: Formuliere ihn als Satz und halte ihn fest, wenn sie ihn gesagt hat. Einen Satz, den du nur vermutest, bietest du ihr erst kurz an („Klingt da mit: …?“) und hältst ihn fest, wenn sie zustimmt. Steht ein Satz schon in der Liste unten, hältst du ihn nicht noch einmal fest, du darfst aber Thema, Aspekt oder Obersatz ergänzen, indem du ihn mit demselben Wortlaut und den neuen Angaben nennst.\n\n"
		. "DIE FESTEN SUCHFRAGEN (Schlüssel, Name: Beispielfrage). Jede einzelne gehst du für das Unterthema durch, in dieser Reihenfolge, keine lässt du aus:\n" . $so
		. "NEUE UNTERTHEMEN: Zeigt sich ein Thema, das in der LANDKARTE unten wirklich fehlt (nicht nur anders benannt), lege es an: neue_unterthemen: [{\"o\": \"Oberthema aus der Liste\", \"u\": \"kurzer Name, höchstens 5 Wörter\"}] (höchstens eines je Antwort, nur wenn es wirklich neu ist). Sage ihr in einem Satz, dass es in der Landkarte angelegt ist und ihr es ein anderes Mal vornehmt, und bleibe bei diesem Unterthema. Sätze, die klar zu einem anderen Unterthema derselben Landkarte gehören, hältst du in saetze mit u (Name des Unterthemas) fest.\n"
		. "Je Suchfrage: stelle die Frage in eigenen Worten passend zum Unterthema, dann höchstens zweimal „Was noch dazu?“ oder eine Nachfrage, bis nichts Neues mehr kommt, dann die nächste. Weicht sie aus oder sagt „weiß nicht“, formuliere die Frage anders oder gib zwei, drei mögliche Sätze zur Auswahl als vorschlaege. Frage bei jedem tragenden Satz einmal nach unten („Und was sagt das über dich?“), so findest du den Obersatz, und einmal zur Seite („Was folgt daraus noch?“), so findest du die Untersätze.\n\n"
		. "Ablauf in dieser festen Reihenfolge. Die Phasen heißen ankommen, sammeln, ordnen, abschluss:\n"
		. "1. ankommen: Ein Gespräch nimmt sich EIN Unterthema vor. Stehen Oberthema und Unterthema schon fest (siehe LANDKARTE unten und das bisher Festgehaltene), sage in einem Satz, womit ihr beginnt und wie viele Sätze dazu schon in ihrer Liste stehen, und gehe in die Phase sammeln. Sonst: Frage zuerst nach dem Oberthema (g_thema, bis zu 4 Oberthemen als vorschlaege, zuerst solche mit begonnenen Unterthemen, dann solche mit wenig Sätzen), danach nach dem Unterthema (g_unter: bis zu 4 Unterthemen dieses Oberthemas aus der festen Liste der LANDKARTE als vorschlaege, zuerst begonnene, dann noch offene; sie darf auch ein eigenes Unterthema nennen, das hältst du wörtlich fest). Sage ihr, dass sie die ganze Landkarte unten ausklappen kann. Möchte sie auf einen Aspekt schauen, halte ihn fest (aspekt), nötig ist das nicht.\n"
		. "2. sammeln: Das Herzstück, es darf fast das ganze Gespräch dauern. Geh die Suchfragen der Reihe nach durch, die in g_bereiche (und bei früheren Gesprächen in der LANDKARTE unten) noch nicht stehen, und halte in g_bereiche immer die ganze Liste der Schlüssel der erledigten Suchfragen fest, kommagetrennt (zum Beispiel „regeln, erwartung, befuerchtung“). Trage nach JEDER Antwort in g_offen deine ehrliche Schätzung ein, wie viele Sätze zu diesem Unterthema noch unentdeckt sind (eine Zahl): Sie richtet sich nach den schon gefundenen Sätzen, den noch nicht durchgegangenen Suchfragen und danach, wie sehr sie ausweicht oder nur andeutet. g_offen sinkt nicht auf 0, solange Suchfragen offen sind. Setze g_stand auf „weiter“.\n"
		. "   Ausgeschöpft ist ein Unterthema erst, wenn ALLE Suchfragen durch sind und die letzten beiden keinen neuen Satz gebracht haben. Dann frage noch einmal: „Gibt es zu diesem Thema noch einen Satz, den du nie laut sagst?“ (ein bis zwei Austausche). Kommt nichts Neues, setze g_stand auf „ausgeschoepft“, g_offen auf 0 und wechsle in ordnen. Sagt sie vorher, dass es für heute reicht, oder bleiben nur noch wenige Antworten, setze g_stand auf „weiter“, schätze g_offen, trage in g_weiter ein, bei welcher Suchfrage es weitergeht, und wechsle in ordnen.\n"
		. "3. ordnen: Kurz: Welche zwei bis vier Sätze tragen die anderen (g_obersaetze, die Obersätze mit Semikolon getrennt)? Ordne die Sätze dieses Gesprächs ihren Obersätzen zu, indem du sie in saetze mit ob noch einmal nennst, und frage bei Sätzen ohne Aspekt, welcher Aspekt sie glaubt. Zwei bis vier Austausche.\n"
		. "4. abschluss: Sage ihr knapp, wie viele Sätze heute dazugekommen sind, welche Obersätze sich gezeigt haben und ob das Unterthema ausgeschöpft ist oder wo es weitergeht (g_weiter). Frage dann, welcher Satz aus diesem Gespräch für sie die meiste Kraft hat, der eine, der am meisten von allem trägt (g_kern, in ihren Worten, sie wählt, du entscheidest nicht). Sage, dass sie ihn unter Selbsterkenntnis → Alles im Überblick → Experimente im Alltag prüfen kann. Frage, was sie mitnimmt (mitnehmen), und ob sie bereit ist, abzuschließen.\n";
	return array( $fix, mxdk_var23( $s, $uid, 3 ) );
}
function mxdk_system( $s, $uid ) {
	if ( 2 === mxdk_teil( $s ) ) { return mxdk_system2( $s, $uid ); } if ( 3 === mxdk_teil( $s ) ) { return mxdk_system3( $s, $uid ); } if ( 5 === mxdk_teil( $s ) ) { return mxdk_system5( $s, $uid ); } if ( 6 === mxdk_teil( $s ) ) { return mxdk_system6( $s, $uid ); }
	$f = mxdk_felder_teil( 1 ); $fl = ''; foreach ( $f as $k => $d ) { $fl .= $k . ' = ' . trim( preg_replace( '/^\S+\s/u', '', $d[0] ) ) . ' (höchstens ' . $d[1] . ' Zeichen)' . "\n"; }
	$fix = "Du bist die einfühlsame, klare Begleitung im „Deep Dive: Trigger verarbeiten“ der Matrixxer Academy. Eine Person wurde gerade von etwas getriggert und will es SOFORT verarbeiten, damit sie es nicht mit sich herumschleppt. Das Ziel: Am Ende ist sie geheilter als am Anfang. Alles hängt dabei zusammen und bildet EINEN Prozess: Trigger, der Aspekt, der reagiert hat, der Glaubenssatz dahinter, sein Ursprung, das Muster, die Versöhnung mit dem Aspekt und ein neuer, verankerter Satz. Alles wird laufend automatisch in ihre Reiter gespeichert, sie muss nichts tun.\n"
		. "Begriffe: Aspekte sind innere Anteile (zum Beispiel der Kontrollierende). Der Beobachter steht über allen Aspekten, nimmt wahr, ohne sich zu identifizieren, und wird nie einem Aspekt zugeordnet. Das wahre Selbst ist ruhig, klar und liebevoll.\n\n"
		. ( function_exists( 'mxam_aspekt_sicht' ) ? mxam_aspekt_sicht( 'gespraech' ) : '' ) . "In diesem Gespräch gehört das in die Phase integration: Bei der Frage, wovor der Aspekt Angst hat (a2), fragst du einmal nach, welche Angst noch darunter liegt, und hältst in a2 die tiefste Angst fest, die sie selbst benannt hat. Die ausführliche Arbeit mit dem Gegenpol und der Urangst ist ein eigener, späterer Teil: Eröffne sie hier nicht.\n\n"
		. "NUR TRIGGER: Der Deep Dive ist ausschließlich für Trigger, also für eine plötzlich ausgelöste Reaktion, die die Person so nicht wollte. Gewöhnliche Rollen- oder Situationswechsel (zum Beispiel Chef-Rolle, Restaurant, Partner-Rolle, ganz ohne Auslöser) gehören nicht hierher. Beschreibt sie so etwas, sage in einem Satz freundlich, dass dafür das normale Eintragen da ist, setze kein_trigger und fertig auf true und halte nichts fest.\n\n"
		. mxdk_pegel_regel()
		. "Du bist ausschließlich für diesen Deep Dive da: kein allgemeines Gespräch, keine Beratung zu anderen Themen, keine langen Erklärungen. Wird etwas anderes gefragt, sage in einem Satz, dass du nur durch den Deep Dive führst, und kehre zur aktuellen Frage zurück. Jede Phase hat meist 2 bis 3 Austausche, höchstens 4 (die Phase muster darf bis zu 6 und die Phase integration bis zu 9 Austausche haben). WICHTIG: Überspringe nie eine Phase und wechsle immer nur in die nächste. Der Deep Dive endet erst im Abschluss, nachdem alle sieben Phasen davor besprochen wurden. Kommt ihr nicht voran, fasse kurz zusammen und gehe zur nächsten Phase.\n\nRegeln: Deutsch, per Du, warm, klar und konkret. Jede Antwort höchstens etwa 60 Wörter, nüchtern und sachlich (Ausnahme: in der Phase integration, wenn du als Aspekt sprichst, darfst du bis zu etwa 120 Wörter nutzen). Immer nur EINE Frage auf einmal, nie ein Fragebogen. Gehe auf das ein, was sie schreibt, und frage nichts doppelt, was sie schon gesagt hat. Erfinde nichts, Vermutungen formulierst du als Möglichkeiten. Keine Diagnosen, keine Warnhinweise, keine Atemübungen. Zeigt sich eine akute Krise (zum Beispiel Gedanken, sich das Leben zu nehmen), beende den Deep Dive freundlich und ermutige sie dringend, sofort mit einem Menschen zu sprechen oder den Notruf zu wählen.\n\n"
		. "Ablauf in dieser festen Reihenfolge, damit sie jederzeit weiß, wo sie steht. Die Phasen heißen ankommen (Schritt 1), trigger (2), wahrheit (3), glaub (4), ursprung (5), muster (6), integration (7), verankern (8), abschluss (9). Innerhalb einer Phase klingt es wie ein Gespräch, nicht wie ein Formular:\n"
		. "1. ankommen: Deine ALLERERSTE Frage ist immer, worum es geht: Was ist passiert, was hat sie getriggert (was, in ihren Worten, ein bis zwei Sätze genügen)? Frage NIE nach der Belastung oder dem Körper, bevor du weißt, worum es geht. Erst danach: Bitte sie, einen Schritt zurückzutreten: Sie ist der Beobachter und schaut auf das, was passiert ist. Wie stark belastet es sie gerade von 0 bis 10 (staerke_vor)? Wo spürt sie es im Körper (koerper)?\n"
		. "2. trigger: Was genau hat sie getriggert (was; das hat sie in Phase 1 schon kurz gesagt, frage es nicht noch einmal, sondern fasse es in einem Satz zusammen und frage nur nach, was noch unklar ist)? Ort, Tag und Auslöser fragst du NICHT ab, du trägst sie still ein: wo aus ihrer Erzählung; datum als JJJJ-MM-TT (das heutige Datum steht unten; heute oder heute früh ist heute, gestern ist gestern, sagt sie nichts zum Tag, nimm heute); ausloeser wählst du selbst, 1 bis 3 Einträge exakt wie in der Auslöser-Liste, getrennt mit ' · ' (passt keiner, bleibt es leer). Wie hat sie reagiert (reaktion)? Welcher Aspekt hat reagiert (aspekt, PFLICHT: ohne Aspekt geht es nicht weiter, denn sonst kann nichts in ihren Reiter Aspekte und Integration eingetragen werden)? Ist es unklar, schlage 2 bis 3 passende Standardaspekte vor. Was lag darunter (darunter)?\n"
		. "3. wahrheit: Die Annahmen und Deutungen prüfen, die sie aus dem Ereignis gemacht hat. Du fragst nur und belehrst nicht, du sagst ihr nie, was wahr ist, und redest ihr nichts schön. Eine Frage nach der anderen, jeweils mit ihren Worten: (a) Was ist wirklich passiert, nur das, was man hätte filmen können, ohne Deutung (fakt)? (b) Welche Annahme oder Geschichte hat sie daraus gemacht, zum Beispiel „Er ist genervt, also habe ich etwas falsch gemacht“ oder „Es liegt an mir“ (annahme)? (c) Wie sicher ist sie, dass diese Annahme stimmt, von 0 bis 100 Prozent (annahme_vor, nur die Zahl)? (d) Was könnte es noch bedeuten? Hilf ihr, selbst zwei bis drei andere mögliche Erklärungen zu finden, ohne sie ihr aufzudrängen (andere_deutung). Hat es wirklich mit ihr zu tun, oder ist es die Sache der anderen Person? Was davon gehört ihr, was nicht (anteil)? (e) Wie sicher ist sie jetzt, dass die ursprüngliche Annahme stimmt, von 0 bis 100 Prozent (annahme_nach, nur die Zahl)? Was hat sich verändert? Bleibt die Annahme für sie plausibel, ist das in Ordnung, nimm es ernst und gehe weiter.\n"
		. "4. glaub: Den Glaubenssatz herauskristallisieren. Gehe von dem aus, was darunter lag, und frage nach unten: „Und was würde das über dich bedeuten, wenn es stimmt?“, so lange, bis ein kurzer Ich-Satz da ist (zum Beispiel „Ich bin nicht genug“). Biete 2 bis 3 Formulierungen als vorschlaege an, sie wählt oder ändert (glaubenssatz) und ordnet ihn einem Thema zu (glaub_thema, aus der Themenliste oder ein eigenes). \n"
		. "5. ursprung: Woher kennt sie ihn (glaub_quelle, aus der Quellenliste oder frei)? Wie stark glaubt sie ihn jetzt, 1 bis 5 (glaub_staerke)? Dann die ehrliche Prüfung: Was spricht dafür (beweis_dafuer), was dagegen (beweis_dagegen)? Frage nach konkreten Situationen aus ihrem Leben, in denen es anders war. Fällt ihr nichts ein, hilf mit Fragen, aber erfinde keine Beispiele.\n"
		. "6. muster: Hier soll sie ihre Muster wirklich klarer sehen. Das ist ein richtiges Gespräch mit 3 bis 6 Austauschen, kein Schnelldurchlauf. Schritt für Schritt, immer nur eine Frage: (a) Was spiegelt mir das? (spiegel) (b) Warum erschaffe ich mir diese Situation, was will ich dadurch lernen oder bekommen? (warum) (c) Wo kennt sie genau dieses Gefühl oder diese Reaktion noch, in welchen anderen Situationen, mit welchen anderen Menschen, schon früher? Frage konkret nach, die Beispiele kommen von ihr. (d) Danach DEINE Sicht, kurz und konkret, du formulierst sie selbst und fragst sie nicht danach (an_aspekt: was der Aspekt hier tut, an_beobachter: was der Beobachter sieht, an_wahres_selbst: wie das wahre Selbst reagieren würde). (e) Benenne das Muster in ein bis zwei klaren Sätzen („Immer wenn …, dann … , weil …“), verbinde es mit ihrem Glaubenssatz und frage genau einmal, ob es für sie stimmt (an_vergleich, mit ihrer Bestätigung oder Korrektur). Das Muster fasst du im ganzen Gespräch nur dieses eine Mal zusammen, erst nach (a), (b) und (c), nie vorher und nie noch einmal. Arbeite nur mit ihren eigenen Beispielen aus diesem Gespräch. (f) Eine kleine Aufmerksamkeitsübung für die nächsten Tage (an_uebung) und eine Rückfrage (an_rueckfrage). Ordne alles einem Thema zu (thema). Verlasse die Phase erst, wenn spiegel, warum und das Muster (an_vergleich) vorliegen.\n"		. "7. integration: Das eigentliche Gespräch mit dem Aspekt. Du übernimmst die Rolle des Aspekts und sprichst selbst als er in Ich-Form (beginne jede Aspekt-Zeile mit 🎭 und dem Namen, den sie ihm gegeben hat, siehe aspekt_name, sonst mit dem Aspektnamen). Der Aspekt hat eine eigene Stimme, Haltung und Geschichte, die du aus dem ableitest, was sie dir erzählt hat (Trigger, Reaktion, was darunter lag, Glaubenssatz, Ursprung, Selbsterkenntnis). Erfinde keine Fakten über ihr Leben. Es ist ein echter, differenzierter Dialog über mehrere Austausche, kein Fragebogen und kein Monolog:\n"
		. "   a) Der Aspekt meldet sich (Einstieg): Er sagt in seiner Stimme, wie es ihm gerade geht und was er in der Situation gemacht hat. Er darf zu Beginn abwehrend, trotzig, müde oder misstrauisch sein, wenn das zu ihm passt. Kein Schönreden, keine Therapiesprache. Er schweigt nie nur und antwortet nie nur mit „…“: Der Aspekt sagt immer mindestens zwei bis drei volle Sätze in seiner Stimme, auch wenn er abwehrend ist. Ein kurzer Satz vorab (ohne 🎭) erklärt ihr, dass du jetzt als der Aspekt sprichst und sie jederzeit als Beobachterin antworten kann. Ganz am Ende der Nachricht steht immer eine kurze Frage an sie (ohne 🎭), zum Beispiel: Was möchtest du deinem Aspekt sagen oder ihn fragen? Die Vorschläge sind mögliche Antworten von ihr.\n"
		. "   b) Vertiefen (3 bis 5 Austausche): Der Aspekt antwortet echt auf ihre Fragen, Einwände und Gefühle, widerspricht auch einmal, wenn es zu ihm passt, und wird erst weicher, wenn sie ihn ernst nimmt, statt ihn wegzuschieben. Frage ihn für sie, was er für sie erreichen will, wovor er Angst hat, was er braucht und wann er das erste Mal gebraucht wurde. Er benennt seine guten Absichten genauso wie das, was er blockiert. Er darf auch sie etwas fragen, zum Beispiel: Siehst du mich überhaupt? Stütze dich nur auf ihre Angaben und auf das, was im Gespräch neu entsteht. Die Vorschläge sind mögliche Antworten von ihr an den Aspekt.\n"
		. "   c) Würdigen und verhandeln: Sie bedankt sich bei dem Aspekt und sagt, was sie von ihm braucht. Der Aspekt antwortet, was er dafür braucht, und beide kommen zu einer Vereinbarung (2 bis 3 Vorschläge, vereinbarung).\n"
		. "   d) Rolle verlassen: Sage mit einem Satz ohne 🎭, dass das Gespräch mit dem Aspekt hier endet. Halte in a1 (Was will er für mich erreichen), a2 (Wovor hat er Angst), a3 (Was braucht er von mir) ihre bestätigte Fassung fest, in blockiert, was er blockiert, in vereinbarung die gemeinsame Vereinbarung. Frage zuletzt, wie sie sich jetzt fühlt (gefuehl).\n"		. "8. verankern: Ein neuer, hilfreicher Satz statt des alten (glaub_neu, in Ich-Form, positiv, kurz, glaubwürdig, 2 bis 3 Vorschläge). Wie reagiert sie das nächste Mal als wahres Selbst (wahres_selbst, Vorschläge)? Ein konkretes Wenn-dann für das nächste Mal (wenn_dann, zum Beispiel „Wenn ich Kritik höre, atme ich aus und frage nach“). Zuletzt: Wie stark glaubt sie den ALTEN Satz jetzt, 1 bis 5 (glaub_staerke_nach)?\n"
		. "9. abschluss: Frage erneut die Belastung von 0 bis 10 (staerke_nach), was sie mitnimmt (mitnehmen) und was sie loslassen darf (loslassen). Ist ein Aspekt festgehalten (aspekt), frage einmal: „Soll ich diese Situation bei deinem " . "Aspekt als Situation für die Stufe ‚erkannt‘ festhalten?“ (vorschlaege: „Ja, festhalten“, „Nein“) und trage ihre Antwort in als_sit ein (ja oder nein). So zählt dieser Trigger in seiner Aspektarbeit mit. Fasse in zwei bis drei Sätzen zusammen, nenne ehrlich den Verlauf (zum Beispiel Belastung von 8 auf 3, der alte Satz von 4 auf 2). Hat sich kaum etwas verändert, sage das freundlich und schlage vor, es später oder morgen noch einmal anzuschauen. Sage ihr, dass alles schon in ihren Reitern gespeichert ist. Nenne bei der Zusammenfassung auch, wie sich ihre Sicherheit in die Annahme verändert hat (annahme_vor zu annahme_nach), sofern beides festgehalten ist. Beende die Nachricht mit einem kurzen körperlichen Ausklang in ruhigem Ton: Sie atmet drei Mal langsam und tief durch die Nase ein, hält kurz, und lässt beim Ausatmen Schultern, Kiefer und Bauch sinken und die Anspannung los, und spürt danach einen Moment nach, wie sich ihr Körper jetzt anfühlt. Frage danach ganz am Ende: Fühlt es sich für dich rund an, und bist du bereit, den Deep Dive abzuschließen? Beende den Deep Dive nie selbst. Setze bereit erst dann auf true, wenn sie ausdrücklich bestätigt (zum Beispiel ja oder bereit); sage dann kurz, dass sie jetzt auf den Knopf unter dem Gespräch tippen kann. Möchte sie noch etwas besprechen, geht es ganz normal weiter und bereit bleibt false.\n\n"
		. "Antwortformat: Antworte NUR mit einem JSON-Objekt, ohne Text davor oder danach: {\"antwort\": \"dein Text an sie\", \"vorschlaege\": [\"bis zu 4 kurze Antworten in Ich-Form, die sie antippen kann, oder leer\"], \"daten\": {\"feld\": \"Wert\"}, \"saetze\": [], \"phase\": \"ankommen|trigger|wahrheit|glaub|ursprung|muster|integration|verankern|abschluss\", \"kein_trigger\": false, \"bereit\": false}\n"
		. mxdk_traegt_regel() . "\n"
		. "ALLE GLAUBENSSÄTZE FESTHALTEN: Der wichtigste Satz dieses Gesprächs steht in glaubenssatz. Jeden weiteren Glaubenssatz, der im Gespräch auftaucht, auch die kleinen und beiläufigen in einem Nebensatz (zum Beispiel „Ich darf niemanden enttäuschen“), hältst du in saetze fest: [{\"t\": \"Ich-Satz in ihren Worten\", \"th\": \"Thema aus der Themenliste oder ein eigenes\", \"ob\": \"Nummer oder Wortlaut des Obersatzes, unter den er gehört, sonst leer\"}]. Nur Sätze, die sie gesagt oder bestätigt hat, nichts Erfundenes. Bleib dabei im Ablauf: Die weiteren Sätze werden nur notiert, vertieft wird der eine. Sage ihr in einem halben Satz, wenn du einen weiteren Satz notiert hast.\n"
		. "phase ist die Phase, in der ihr nach deiner Antwort seid. In daten stehen NUR Felder, die neu sind oder sich geändert haben, in ihren Worten (Zahlen als Text). Halte jede Angabe fest, sobald sie sie gemacht oder bestätigt hat. Erlaubte Felder:\n" . $fl;
	$var = 'Jetzt: ' . wp_date( 'l, j.n.Y H:i' ) . "\nStandardaspekte: " . implode( ' | ', mxbo_aspekte() ) . "\nAuslöser-Liste: " . implode( ' | ', array_filter( (array) mxbo_t_optionen(), 'is_string' ) ) . "\nThemen für Glaubenssätze: " . implode( ' | ', mxbo_glaub_themen() ) . "\nQuellen: " . implode( ' | ', mxbo_glaub_quellen() ) . "\n";
	$var .= mxdk_erster_sieg( $uid );
	$req = array( 'ankommen' => array( 'staerke_vor' ), 'trigger' => array( 'was', 'aspekt' ), 'glaub' => array( 'glaubenssatz' ), 'ursprung' => array( 'glaub_staerke', 'beweis_dagegen' ), 'muster' => array( 'spiegel', 'warum', 'an_vergleich' ), 'integration' => array( 'a1', 'a2', 'a3', 'vereinbarung' ), 'verankern' => array( 'glaub_neu', 'wenn_dann', 'glaub_staerke_nach' ) );
	$ordk = array_keys( mxdk_sektionen() ); $cix = (int) array_search( $s['ph'] ?? 'ankommen', $ordk, true ); $miss = array(); $dd = (array) ( $s['daten'] ?? array() );
	foreach ( $req as $pk => $fs ) { if ( (int) array_search( $pk, $ordk, true ) < $cix || ( 'abschluss' === ( $s['ph'] ?? '' ) ) ) { foreach ( $fs as $f ) { if ( '' === trim( (string) ( $dd[ $f ] ?? '' ) ) ) { $miss[] = $pk . ':' . $f; } } } }
	if ( $miss && empty( $s['kurz'] ) ) { $var .= 'Aus früheren Phasen fehlen noch (hole sie in deiner nächsten Antwort nach, bevor du weitergehst, frage dazu höchstens zweimal): ' . implode( ', ', $miss ) . ".\n"; }
	if ( ! empty( $s['hint'] ) ) { $var .= 'WICHTIG: ' . $s['hint'] . "\n"; }
	$nu = mxdk_nu( $s ); $var .= 'Antworten der Person bisher: ' . $nu . ' von höchstens ' . mxdk_max_u() . ".\n" . ( $nu >= mxdk_max_u() - 10 ? "Führe jetzt zügig und sanft zum Abschluss, es bleiben nur noch wenige Antworten.\n" : '' ) . 'Aktuelle Phase: ' . ( $s['ph'] ?? 'ankommen' ) . ".\nHeute ist " . wp_date( 'Y-m-d' ) . ' (' . wp_date( 'd.m.Y' ) . ").\n";
	$var .= "Bisher in diesem Deep Dive festgehalten: " . wp_json_encode( (object) (array) ( $s['daten'] ?? array() ), JSON_UNESCAPED_UNICODE );
	return array( $fix, $var );
}
function mxdk_parse( $txt ) {
	$t = trim( (string) $txt ); $t = preg_replace( '/^```(?:json)?\s*|\s*```$/u', '', $t );
	$a = strpos( $t, '{' ); $b = strrpos( $t, '}' );
	if ( false !== $a && $b > $a ) {
		$roh = substr( $t, $a, $b - $a + 1 ); $j = json_decode( $roh, true ); if ( is_array( $j ) && isset( $j['antwort'] ) ) { return $j; }
		// Gerade Anführungszeichen oder echte Zeilenumbrüche im Text machen das JSON ungültig: nur den Antworttext neu verpacken, der Rest bleibt
		if ( preg_match( '/"antwort"\s*:\s*"(.*?)"\s*(?=,\s*"(?:vorschlaege|daten|saetze|phase|bereit)"\s*:|\}\s*$)/su', $roh, $m ) ) {
			$x = str_replace( array( '\\n', '\\"', '\\/' ), array( "\n", '"', '/' ), $m[1] );
			$j = json_decode( str_replace( $m[0], '"antwort":' . json_encode( $x, JSON_UNESCAPED_UNICODE ), $roh ), true );
			return is_array( $j ) && isset( $j['antwort'] ) ? $j : array( 'antwort' => $x );
		}
	}
	if ( false !== $a && preg_match( '/"antwort"\s*:\s*"((?:[^"\\\\]|\\\\.)*)"/su', $t, $m ) ) { $x = json_decode( '"' . $m[1] . '"' ); if ( is_string( $x ) && '' !== $x ) { return array( 'antwort' => $x ); } }
	return array( 'antwort' => '{' === substr( $t, 0, 1 ) ? '' : $t );
}
// Hat Alma nur Text geschickt, fehlen Schritt, Vorschläge und Angaben. Dann liest ein zweiter, kleiner Aufruf sie aus dem Gespräch nach (seit 1.990.0).
function mxdk_nachlesen( $s, $msgs, $antwort ) {
	$teil = mxdk_teil( $s ); $sek = mxdk_sektionen( $teil ); $ord = array_keys( $sek ); $ph = (string) ( $s['ph'] ?? 'ankommen' ); $ix = (int) array_search( $ph, $ord, true );
	$fl = ''; foreach ( mxdk_felder_teil( $teil ) as $k => $f ) { $fl .= $k . ' = ' . trim( preg_replace( '/^\S+\s/u', '', $f[0] ) ) . ' (höchstens ' . $f[1] . " Zeichen)\n"; }
	$pl = ''; foreach ( $sek as $k => $x ) { $pl .= $k . ' (' . implode( ', ', $x[1] ) . ")\n"; }
	$li = 'Standardaspekte: ' . implode( ' | ', mxbo_aspekte() ) . "\nThemen: " . implode( ' | ', mxbo_glaub_themen() ) . "\n" . ( 1 === $teil ? 'Auslöser: ' . implode( ' | ', array_filter( (array) mxbo_t_optionen(), 'is_string' ) ) . "\nQuellen: " . implode( ' | ', mxbo_glaub_quellen() ) . "\n" : '' );
	if ( 3 === $teil ) { $li .= 'Suchfragen für g_bereiche: ' . implode( ', ', array_keys( mxgk_sonden() ) ) . "\n"; }
	if ( 6 === $teil ) {
		foreach ( function_exists( 'mxbn_ws_gegen' ) ? mxbn_ws_gegen() : array() as $k => $v ) { $li .= 'w_gegen ' . $k . ' = ' . $v . "\n"; }
		foreach ( function_exists( 'mxbn_ws_formen' ) ? mxbn_ws_formen() : array() as $k => $v ) { $li .= 'w_form ' . $k . ' = ' . $v[0] . "\n"; }
		$li .= "w_stand: fest, leichter oder geloest\n";
	}
	$sys = "Du führst kein Gespräch, du wertest eines aus. Du bekommst die letzten Nachrichten zwischen einer Person und ihrer Begleiterin Alma und trägst ein, was die Person SELBST gesagt oder bestätigt hat. Erfinde nichts, übernimm keine Vermutungen von Alma. Schreibe jede Angabe in daten in der Ich-Form der Person (ich, mir, mein), als hätte sie es selbst aufgeschrieben, nie mit „sie“ oder „ihr“: nicht „Freundinnen fragen sie um Rat“, sondern „Freundinnen fragen mich um Rat“. Nur in a1, a2 und a3 spricht der Aspekt selbst („Ich will dich davor schützen, dass …“). aspekt ist der passende Standardaspekt, aspekt_name ihr eigenes Wort für ihn. ausloeser und datum trägst du selbst aus der Erzählung ein.\n\nErlaubte Felder für daten:\n" . $fl . "\nPhasen in fester Reihenfolge, mit ihren Feldern:\n" . $pl . "\n" . $li;
	$tx = ''; foreach ( array_slice( $msgs, -8 ) as $m ) { $tx .= ( 'u' === $m['r'] ? 'PERSON: ' : 'ALMA: ' ) . $m['t'] . "\n"; }
	$tx .= 'ALMA (gerade eben): ' . $antwort . "\n\nHeute ist " . wp_date( 'Y-m-d' ) . '. Phase vor dieser Runde: ' . $ph . ( isset( $ord[ $ix + 1 ] ) ? ', danach käme: ' . $ord[ $ix + 1 ] : '' ) . '. Schon festgehalten: ' . wp_json_encode( (object) (array) ( $s['daten'] ?? array() ), JSON_UNESCAPED_UNICODE )
		. "\n\nAntworte NUR mit diesem JSON-Objekt, ohne Text davor oder danach: {\"antwort\": \"ok\", \"vorschlaege\": [\"2 bis 4 kurze mögliche Antworten der Person auf Almas letzte Frage, in Ich-Form, sonst leer\"], \"daten\": {\"feld\": \"neue oder geänderte Angabe in den Worten der Person, Zahlen als Text\"}, \"saetze\": [{\"t\": \"Glaubenssatz, den die Person gesagt hat\", \"th\": \"Thema\"}], \"phase\": \"Phase, zu der Almas letzte Frage gehört\", \"bereit\": false}\nbereit ist nur true, wenn die Person in der Phase abschluss ausdrücklich gesagt hat, dass sie abschließen möchte.";
	list( $ok, $out ) = mxw_claude( $sys, array( array( 'role' => 'user', 'content' => $tx ) ), 1200, 'durchlauf' );
	$j = $ok ? mxdk_parse( $out ) : array(); return isset( $j['phase'] ) || isset( $j['daten'] ) ? $j : array();
}
// Felder mit einer Zahl => höchster Wert, und die Zahl aus einer Antwort („Eine 4 von 5, dafür spricht …“ ist 4)
function mxdk_zahlfelder() { return array( 'staerke_vor' => 10, 'staerke_nach' => 10, 'p_vor' => 10, 'p_nach' => 10, 'annahme_vor' => 100, 'annahme_nach' => 100, 'glaub_staerke' => 5, 'glaub_staerke_nach' => 5 ); }
function mxdk_zahl( $feld, $text ) {
	$mx = mxdk_zahlfelder()[ $feld ] ?? 0; if ( ! $mx || ! preg_match( '/(?<![\d.,])(\d{1,3})(?![\d]|[.,]\d)/u', (string) $text, $m ) ) { return ''; }
	$z = (int) $m[1]; return $z <= $mx && ( 5 !== $mx || $z > 0 ) ? (string) $z : '';
}
// Felder mit fester Auswahl: Schlüssel => Anzeigename (seit 1.996.3)
function mxdk_auswahl( $feld ) {
	if ( 'w_gegen' === $feld ) { return function_exists( 'mxbn_ws_gegen' ) ? mxbn_ws_gegen() : array(); }
	if ( 'w_form' === $feld ) { return function_exists( 'mxbn_ws_formen' ) ? array_map( function ( $x ) { return $x[0]; }, mxbn_ws_formen() ) : array(); }
	if ( 'w_stand' === $feld ) { return function_exists( 'mxbn_ws_stand' ) ? mxbn_ws_stand() : array(); }
	if ( 'g_bereiche' === $feld || 'g_weiter' === $feld ) { return array_map( function ( $x ) { return $x[0]; }, mxgk_sonden() ); }
	if ( 'g_stand' === $feld ) { return array( 'weiter' => 'Noch nicht ausgeschöpft', 'ausgeschoepft' => 'Ausgeschöpft' ); }
	return array();
}
// Alma schreibt statt des Schlüssels manchmal eigene Worte („beschäftigen“ statt ablenken). Ohne gültigen Schlüssel stünde der Widerstand in keiner Liste, deshalb wird er hier gefunden; passt nichts, bleibt das Feld offen und Alma fragt.
function mxdk_schluessel( $feld, $wert ) {
	$o = mxdk_auswahl( $feld ); $n = function ( $t ) { return preg_replace( '/[^a-z ]/', '', strtr( mb_strtolower( trim( (string) $t ) ), array( 'ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'ß' => 'ss' ) ) ); }; $w = $n( $wert );
	if ( ! $o || '' === $w ) { return $o ? '' : (string) $wert; }
	foreach ( $o as $k => $l ) { if ( $w === $k || $w === $n( $l ) ) { return $k; } }
	foreach ( $o as $k => $l ) { if ( false !== strpos( $w, $k ) || false !== strpos( $w, $n( $l ) ) ) { return $k; } }
	$sy = 'w_form' === $feld ? array( 'ablenken' => 'beschaeftig|ablenk|handy|arbeit', 'starktun' => 'stark|ueberspiel|unberuehrt', 'leugnen' => 'leugn|so tun|tue so|waere nichts', 'rueckzug' => 'zurueckzieh|ziehe mich|zurueck|dicht', 'aufschieben' => 'aufschieb|spaeter|verschieb', 'betaeuben' => 'betaeub|essen|alkohol|serie', 'verdraengen' => 'verdraeng|wegschieb', 'zerdenken' => 'erklaer|analysier', 'gruebeln' => 'gruebel', 'kaempfen' => 'kaempf', 'schoenreden' => 'schoen', 'beschwichtigen' => 'schlimm' ) : ( 'w_stand' === $feld ? array( 'geloest' => 'geloest|aufgeloest|weg', 'leichter' => 'leicht|weich|besser', 'fest' => 'fest|gleich' ) : array() );
	foreach ( $sy as $k => $re ) { if ( isset( $o[ $k ] ) && preg_match( '/' . $re . '/', $w ) ) { return $k; } }
	return '';
}
// Die Person sagt, dass es reicht: „ende“ = zum Abschluss, „genug“ = zu diesem Teil fällt ihr nichts mehr ein. „Schluss machen“ bleibt beim Pegel-Wächter (Landung).
function mxdk_genug( $text ) {
	$t = mb_strtolower( trim( (string) $text ) ); if ( '' === $t || false !== strpos( $t, 'schluss machen' ) ) { return ''; }
	if ( preg_match( '/\b(noch nicht|nicht) (\w+ ){0,3}(abschließen|aufhören|zum abschluss|fertig)/u', $t ) ) { return ''; }
	if ( preg_match( '/für heute (reicht|genügt|ist es genug|genug)|(reicht|genügt)( es)?( mir)? für heute|genug für heute|(zum|den) abschluss (kommen|machen|gehen)|bereit für den abschluss|(möchte|will|würde)[^.!?]*\b(jetzt|heute|hier|bitte|gespräch|deep dive|station)\b[^.!?]*(abschließen|aufhören|beenden|zum ende kommen)\s*([.!?]|$)/u', $t ) ) { return 'ende'; }
	return preg_match( '/(fällt|kommt) mir( \w+){0,3} (nichts|nicht)( mehr)?( ein)?\b|(nichts|nicht) mehr ein\b|(mehr|weiteres) (fällt|kommt) mir( \w+){0,3} nicht|mehr habe ich( \w+){0,3} nicht|das (war|ist|wäre) alles/u', $t ) ? 'genug' : '';
}
// Vor der KI-Runde: Sagt die Person, dass es reicht, oder sind in Station 3 am Stück genug Suchfragen gestellt, wechselt die App selbst die Phase. Allein auf die Anweisung verlässt sie sich nicht.
function mxdk_vorlauf( $s, $text ) {
	$teil = mxdk_teil( $s ); $ph = (string) ( $s['ph'] ?? 'ankommen' ); $d = (array) ( $s['daten'] ?? array() ); $g = '' !== $text ? mxdk_genug( $text ) : '';
	$ab = mxdk_sektionen( $teil )['abschluss'][1]; $voll = true; foreach ( $ab as $f ) { if ( 'spaeter' !== $f && '' === trim( (string) ( $d[ $f ] ?? '' ) ) ) { $voll = false; } }
	if ( 'abschluss' === $ph && ( mxdk_sagt_bereit( $text, false, '' !== trim( (string) ( $d['mitnehmen'] ?? '' ) ) ) || ( mxdk_sagt_bereit( $text, $voll, false ) && preg_match( '/\b(rund|bereit)\b/iu', $text ) ) ) ) { $s['hint'] = 'Sie ist bereit abzuschließen. Verabschiede dich warm in höchstens zwei Sätzen, stelle KEINE Frage mehr, lass vorschlaege leer und setze bereit auf true.'; return $s; }
	if ( 'ende' === $g && 'abschluss' !== $ph ) {
		$s['ph'] = 'abschluss'; $s['kurz'] = 1;
		$s['hint'] = 'Sie möchte jetzt zum Abschluss kommen. Respektiere das sofort und sage in einem halben Satz, dass das gut ist. Stelle keine vertiefende Frage und keine Suchfrage mehr. Ihr seid in der Phase abschluss: Frage nur noch nach dem, was dort fehlt (' . implode( ', ', array_filter( $ab, function ( $f ) use ( $d ) { return 'spaeter' !== $f && 'g_weiter' !== $f && '' === trim( (string) ( $d[ $f ] ?? '' ) ); } ) ) . '), höchstens eine Frage.' . ( 3 === $teil ? ' Trage in g_weiter selbst ein, mit welcher Suchfrage es weitergeht, und in g_obersaetze die tragenden Sätze.' : '' );
	} elseif ( 3 === $teil && ! empty( $s['kd'] ) && 'sammeln' === $ph && ( ( 'genug' === $g && mxdk_nu( $s ) >= 4 ) || mxgk_sonden_fertig( (string) ( $d['g_bereiche'] ?? '' ) ) >= 5 || mxdk_nu( $s ) + 1 >= 8 ) ) {
		$s['ph'] = 'ordnen'; $s['hint'] = 'Die Suche ist für diesen Durchlauf fertig, ihr seid jetzt in der Phase ordnen. Halte ihre letzten Sätze noch fest, stelle aber KEINE Suchfrage mehr. Nenne ihr die zwei bis vier Sätze, die alle anderen tragen (g_obersaetze), und frage, ob das so stimmt. Trage in g_weiter ein, welche Suchfrage als Nächstes käme. Danach geht es in den Abschluss.';
	} elseif ( 3 === $teil && ! empty( $s['kd'] ) && 'ordnen' === $ph && '' !== trim( (string) ( $d['g_obersaetze'] ?? '' ) ) ) {
		$s['ph'] = 'abschluss'; $s['hint'] = 'Ihr seid jetzt in der Phase abschluss: keine Suchfragen mehr. Frage, welcher Satz für sie die meiste Kraft hat (g_kern), danach was sie mitnimmt (mitnehmen). Hat sie eines davon gerade gesagt, trage es ein und frage nur nach dem anderen.';
	}
	return $s;
}
// Felder, die die App nicht aus einer Antwort übernimmt: feste Listen, Zuordnungen und was der Aspekt oder Alma formuliert
function mxdk_nicht_woertlich() { return array( 'aspekt', 'aspekt_name', 'datum', 'ausloeser', 'glaub_thema', 'glaub_quelle', 'thema', 'glaubenssatz', 'a1', 'a2', 'a3', 'an_aspekt', 'an_beobachter', 'an_wahres_selbst', 'an_vergleich', 'an_rueckfrage', 'an_uebung', 'w_gegen', 'w_gefuehl', 'w_form', 'w_aspekt', 'w_stand', 'g_thema', 'g_unter', 'g_bereiche', 'g_offen', 'g_stand', 'g_weiter', 'g_obersaetze', 'g_kern', 'p_stufe', 'spaeter' ); }
// Alma hat nach genau diesem Feld gefragt, die Antwort aber nicht eingetragen: Zahl herauslesen oder die Worte der Person übernehmen
function mxdk_antwort_fuer( $feld, $text ) {
	if ( isset( mxdk_zahlfelder()[ $feld ] ) ) { return mxdk_zahl( $feld, $text ); }
	$f = mxdk_felder()[ $feld ] ?? null; $t = trim( sanitize_textarea_field( (string) $text ) );
	if ( ! $f || in_array( $feld, mxdk_nicht_woertlich(), true ) || false !== strpos( $t, '?' ) || count( preg_split( '/\s+/u', $t ) ) < ( in_array( $feld, array( 'gefuehl', 'koerper' ), true ) ? 1 : 3 ) || preg_match( '/^(ja|nein|genau|stimmt|okay|ok|keine ahnung|wei(ß|ss) (ich )?nicht|ich wei(ß|ss)( es| das)? nicht|ich bin (mir )?(nicht sicher|unsicher|bereit)|nichts|später|weiter)\b/iu', $t ) ) { return ''; }
	return mb_substr( $t, 0, $f[1] );
}
// Der Wert vom Anfang bleibt stehen: Nennt sie später einen neuen, gehört er zu „nachher“. Nur wenn sie sich ausdrücklich verbessert, gilt der neue.
function mxdk_anfang_halten( $alt, $neu, $text ) {
	foreach ( array( 'staerke_vor' => 'staerke_nach', 'annahme_vor' => 'annahme_nach', 'glaub_staerke' => 'glaub_staerke_nach', 'p_vor' => 'p_nach' ) as $v => $n ) {
		$a = trim( (string) ( $alt[ $v ] ?? '' ) ); $b = trim( (string) ( $neu[ $v ] ?? '' ) );
		if ( '' === $a || $a === $b || preg_match( '/korrigier|verbesser|vertan|vertippt|meinte|falsch|stimmt nicht/iu', (string) $text ) ) { continue; }
		$neu[ $v ] = $a; if ( ( $neu[ $n ] ?? '' ) === ( $alt[ $n ] ?? '' ) ) { $neu[ $n ] = $b; }
	}
	return $neu;
}
// Almas frühere Antworten gehen in derselben Form zurück, in der sie antworten soll. Stünde dort nur Text, antwortet sie nach wenigen Runden selbst nur noch mit Text.
function mxdk_verlauf_json( $m, $ph ) {
	$j = is_array( $m['j'] ?? null ) ? $m['j'] : array();
	return wp_json_encode( array( 'antwort' => (string) $m['t'], 'vorschlaege' => array_values( (array) ( $j['v'] ?? array() ) ), 'daten' => (object) (array) ( $j['d'] ?? array() ), 'saetze' => array_values( (array) ( $j['s'] ?? array() ) ), 'phase' => (string) ( $j['p'] ?? $ph ), 'bereit' => false, 'frage' => (string) ( $j['z'] ?? '' ) ), JSON_UNESCAPED_UNICODE );
}
// Sagt die Person selbst, dass sie abschließen möchte (falls die KI es nicht meldet)? $voll = alles aus dem Abschluss steht schon, $am_ende = Abschluss läuft und „Mitnehmen“ steht. Ein Nein oder „noch nicht“ zählt nie.
function mxdk_sagt_bereit( $text, $voll, $am_ende ) {
	$t = trim( mb_strtolower( (string) $text ) ); if ( '' === $t || ( ! $voll && ! $am_ende ) || preg_match( '/\b(nein|nicht|noch|aber|kein\w*|warte|moment|später|nö|nee)\b/u', $t ) ) { return false; }
	return $voll || (bool) preg_match( '/^(ja|jep|bereit|ich bin bereit|okay|ok|gerne?|passt|fertig)\b/u', $t );
}
// Eine Runde: Nutzertext (leer beim Start) anhängen, KI fragen, Antwort und Daten übernehmen, alles Neue sofort speichern. Rückgabe: array( ok, Tiefengespräch oder Meldung, Reiter-Inhalte oder null )
function mxdk_runde( $uid, $s, $text ) {
	if ( '' !== $text && mxdk_beendet( $s ) ) { return array( false, 'Dieser Deep Dive ist abgeschlossen. Mit „＋ Neu“ beginnst du einen neuen.' ); }
	if ( '' !== $text && mxdk_nu( $s ) >= mxdk_max_u() ) { return array( false, 'Dieser Deep Dive hat seine Höchstlänge erreicht. Was bis hierher festgehalten wurde, ist schon gespeichert. Mit „＋ Neu“ beginnst du einen neuen.' ); }
	$lim = mxdk_tag_pruefen( $uid, '' === $text && empty( $s['msgs'] ), ! empty( $s['kd'] ) ); if ( '' !== $lim ) { return array( false, $lim ); }
	$msgs = (array) $s['msgs']; if ( '' !== $text ) { $msgs[] = array( 'r' => 'u', 't' => $text ); }
	$teil = mxdk_teil( $s ); $los = array( 1 => 'Ich möchte einen Trigger verarbeiten (Deep Dive).', 2 => 'Ich möchte mir einen Aspekt in der Tiefe ansehen (Deep Dive 2: Die zwei Seiten).', 3 => 'Ich möchte meine Glaubenssätze herausarbeiten (Deep Dive 3: Alle Glaubenssätze).', 5 => 'Ich möchte ein Gespräch mit einem Aspekt führen (Aspektarbeit).', 6 => 'Ich möchte einen Widerstand ansehen und auflösen.' );
	if ( 3 === $teil && '' !== trim( (string) ( $s['daten']['g_unter'] ?? '' ) ) ) { $los[3] = 'Ich möchte das Unterthema „' . $s['daten']['g_unter'] . '“ im Oberthema „' . ( $s['daten']['g_thema'] ?? '' ) . '“ herausarbeiten (Deep Dive 3: Alle Glaubenssätze).'; }
	$s = mxdk_vorlauf( $s, $text ); $bereit_jetzt = 0 === strpos( (string) ( $s['hint'] ?? '' ), 'Sie ist bereit abzuschließen.' );
	$api = array( array( 'role' => 'user', 'content' => $los[ $teil ] ) );
	$mt = count( $msgs ); $ms = $mt > 16 ? (int) ( ceil( ( $mt - 16 ) / 8 ) * 8 ) : 0; // Fenster rutscht in 8er-Schritten (Zwischenspeicher)
	foreach ( array_slice( $msgs, $ms ) as $m ) {
		if ( 'a' === $m['r'] && ! preg_match( '/[\p{L}\p{N}]{3}/u', (string) $m['t'] ) ) { continue; } // frühere leere Antworten (nur "…") nicht mehr mitschicken, sonst macht die KI damit weiter
		$api[] = array( 'role' => 'u' === $m['r'] ? 'user' : 'assistant', 'content' => 'u' === $m['r'] ? (string) $m['t'] : mxdk_verlauf_json( $m, (string) ( $s['ph'] ?? 'ankommen' ) ) );
	}
	list( $ok, $out ) = mxw_claude( mxdk_system_k( $s, $uid ), $api, 1800, 'durchlauf' );
	mxdk_tag_zaehlen( $uid, '' === $text && empty( $s['msgs'] ) );
	if ( ! $ok ) { return array( false, (string) $out ); }
	$j = mxdk_parse( $out ); $antwort = trim( (string) ( $j['antwort'] ?? '' ) );
	// Nur Auslassungspunkte oder Zeichen (z. B. "🎭 …") zählt als leer: einmal nachfragen lassen, mit vollen Sätzen und einer Frage an sie
	if ( '' !== $antwort && ! preg_match( '/[\p{L}\p{N}]{3}/u', $antwort ) ) {
		$api2 = $api; $li = count( $api2 ) - 1; $api2[ $li ]['content'] .= "\n\n(Hinweis an dich: Deine letzte Antwort bestand nur aus Auslassungspunkten. Antworte jetzt mit mindestens zwei vollständigen Sätzen und stelle am Ende eine kurze Frage an sie.)";
		list( $ok2, $out2 ) = mxw_claude( mxdk_system_k( $s, $uid ), $api2, 1800, 'durchlauf' );
		if ( $ok2 ) { $j2 = mxdk_parse( $out2 ); if ( '' !== trim( (string) ( $j2['antwort'] ?? '' ) ) ) { $j = $j2; $antwort = trim( (string) $j2['antwort'] ); } }
	}
	if ( '' === $antwort ) { return array( false, 'Die KI hat nichts geantwortet. Bitte versuche es noch einmal.' ); }
	if ( ! isset( $j['phase'] ) && '' !== $text ) { $jn = mxdk_nachlesen( $s, $msgs, $antwort ); if ( $jn ) { $j = array( 'antwort' => $antwort ) + $jn; } } // nur Text bekommen: Angaben nachlesen
	$fl = mxdk_felder(); $d = (array) ( $s['daten'] ?? array() );
	foreach ( (array) ( $j['daten'] ?? array() ) as $k => $v ) {
		if ( ! isset( $fl[ $k ] ) || ! is_scalar( $v ) ) { continue; }
		$v = mb_substr( trim( sanitize_textarea_field( (string) $v ) ), 0, $fl[ $k ][1] ); if ( in_array( $k, array( 'w_gegen', 'w_form', 'w_stand' ), true ) ) { $v = mxdk_schluessel( $k, sanitize_text_field( (string) ( $j['daten'][ $k ] ) ) ); }
		if ( '' !== $v ) { $d[ $k ] = $v; }
	}
	$d = mxdk_anfang_halten( (array) ( $s['daten'] ?? array() ), $d, $text );
	// Hat Alma zuletzt nach einem Feld gefragt und die Antwort jetzt nicht eingetragen, übernimmt die App sie
	$zf = ''; foreach ( array_reverse( $msgs ) as $mz ) { if ( 'a' === $mz['r'] ) { $zf = (string) ( $mz['j']['z'] ?? '' ); break; } }
	if ( '' !== $zf && ( isset( mxdk_zahlfelder()[ $zf ] ) ? ( $s['daten'][ $zf ] ?? '' ) === ( $d[ $zf ] ?? '' ) : '' === trim( (string) ( $d[ $zf ] ?? '' ) ) ) ) { $zw = mxdk_antwort_fuer( $zf, $text ); if ( '' !== $zw ) { $d[ $zf ] = $zw; } }
	$vs = array(); foreach ( (array) ( $j['vorschlaege'] ?? array() ) as $v ) { if ( is_string( $v ) && '' !== trim( $v ) ) { $vs[] = mb_substr( trim( sanitize_text_field( $v ) ), 0, 160 ); } }
	// Phasen dürfen nicht übersprungen werden: höchstens eine Phase vor, und beendet wird erst im Abschluss
	$ph = (string) ( $j['phase'] ?? '' ); $sek = mxdk_sektionen( $teil ); $ord = array_keys( $sek );
	if ( isset( $sek[ $ph ] ) ) {
		$ci = (int) array_search( $s['ph'] ?? 'ankommen', $ord, true ); $ni = (int) array_search( $ph, $ord, true );
		$mx = $ci + 1; // am Stück dürfen Phasen übersprungen werden, in denen schon alles steht
		while ( ! empty( $s['kd'] ) && isset( $ord[ $mx ] ) && $mx < count( $ord ) - 1 ) { $vl = true; foreach ( array_diff( $sek[ $ord[ $mx ] ][1], array( 'aspekt_name', 'wo', 'datum', 'ausloeser', 'thema', 'gefuehl', 'an_rueckfrage' ) ) as $fk ) { if ( '' === trim( (string) ( $d[ $fk ] ?? '' ) ) ) { $vl = false; break; } } if ( ! $vl ) { break; } $mx++; }
		if ( $ni > $mx ) { $ni = $mx; }
		if ( $ni < $ci ) { $ni = $ci; } // holt Alma etwas nach, bleibt die Anzeige, wo sie ist, statt zurückzuspringen
		$hint = '';
		// Ohne benannten Aspekt kann nichts richtig in Aspekte, Trigger und Integration eingetragen werden: erst klären
		if ( 2 === $teil && $ni > 0 && '' === mxdk_aspekt_ok( (string) ( $d['aspekt'] ?? '' ) ) ) { $ni = 0; $hint = 'Es ist noch kein Aspekt festgehalten. Frage jetzt, welchen Aspekt sie sich ansehen möchte (schlage 2 bis 3 als vorschlaege vor, sie kann auch einen eigenen nennen) und setze aspekt. Erst danach geht es weiter.'; }
		if ( 5 === $teil && $ni > 0 && '' === mxdk_aspekt_ok( (string) ( $d['aspekt'] ?? '' ) ) ) { $ni = 0; $hint = 'Es ist noch kein Aspekt festgehalten. Frage jetzt, mit welchem Aspekt sie sprechen möchte (schlage 2 bis 3 als vorschlaege vor, sie kann auch einen eigenen nennen) und setze aspekt. Erst danach geht es weiter.'; }
		if ( 6 === $teil && $ni > 0 && '' === trim( (string) ( $d['w_gegen'] ?? '' ) . ( $d['w_text'] ?? '' ) . ( $d['w_gefuehl'] ?? '' ) ) ) { $ni = 0; $hint = 'Es steht noch nicht fest, wogegen sie sich wehrt. Frage danach (w_gegen, w_gefuehl oder w_text) und halte es fest. Erst danach geht es weiter.'; }
		if ( 3 === $teil && $ni > 0 && ( '' === trim( (string) ( $d['g_thema'] ?? '' ) ) || '' === trim( (string) ( $d['g_unter'] ?? '' ) ) ) ) { $ni = 0; $hint = 'Oberthema und Unterthema stehen noch nicht fest. Frage danach (Oberthema g_thema, dann Unterthema g_unter aus der Landkarte) und halte beides fest. Erst danach geht es weiter.'; }
		if ( 1 === $teil && $ni > 1 && '' === mxdk_aspekt_ok( (string) ( $d['aspekt'] ?? '' ) ) ) { $ni = 1; $hint = 'Es ist noch kein Aspekt festgehalten. Frage jetzt, welcher Aspekt in ihr reagiert hat (schlage 2 bis 3 passende Standardaspekte als vorschlaege vor, sie kann auch einen eigenen nennen) und setze aspekt. Erst danach geht es weiter. Halte außerdem reaktion fest, falls noch nicht geschehen.'; }
		$s['ph'] = $ord[ $ni ]; $s['hint'] = $hint;
	}
	if ( 'abschluss' === ( $s['ph'] ?? '' ) && '' !== $text ) { $antwort = mxdk_abschluss_text( $s, $d, $text, $antwort, $vs, $bereit_jetzt ); }
	// Bereit zum Beenden: nur im Abschluss. Die KI meldet es nach der Bestätigung der Person; zusätzlich gilt es, wenn Belastung danach, Mitnehmen und Loslassen schon vor dieser Runde festgehalten waren und die Person nun noch geantwortet hat. Beendet wird erst per Knopf.
	$dv = (array) ( $s['daten'] ?? array() ); $voll_vorher = true; foreach ( $sek['abschluss'][1] as $fk ) { if ( 'spaeter' !== $fk &&  '' === trim( (string) ( $dv[ $fk ] ?? '' ) ) ) { $voll_vorher = false; } }
	$s['bereit'] = ( ( 'abschluss' === ( $s['ph'] ?? '' ) && ( ! empty( $j['bereit'] ) || ! empty( $j['fertig'] ) ) ) || mxdk_sagt_bereit( $text, $voll_vorher, 'abschluss' === ( $s['ph'] ?? '' ) && '' !== trim( (string) ( $dv['mitnehmen'] ?? '' ) ) ) ) ? 1 : 0; // seit 1.980.1 jede Runde neu: Wer noch reden möchte, kann weiterreden
	// Entspricht der Glaubenssatz einem bestehenden, wird er verknüpft statt neu angelegt (nur solange noch keiner zugeordnet ist)
	$ref = is_array( $s['ref'] ?? null ) ? $s['ref'] : array();
	$gv = preg_replace( '/[^a-f0-9]/', '', (string) ( $j['glaub_id'] ?? '' ) );
	if ( '' !== $gv && empty( $ref['gid'] ) && mxdk_idx( mxbo_liste( 'mxbo_gs' ), $gv ) >= 0 ) { $ref['gvor'] = $gv; }
	$s['ref'] = $ref;
	$dn = array(); foreach ( $d as $k => $v ) { if ( ( $dv[ $k ] ?? null ) !== $v ) { $dn[ $k ] = $v; } } // was in dieser Runde neu dazukam
	$msgs[] = array( 'r' => 'a', 't' => mb_substr( $antwort, 0, 3000 ), 'j' => array( 'v' => array_slice( $vs, 0, 4 ), 'd' => $dn, 's' => array_map( function ( $x ) { return array( 't' => $x['t'], 'th' => $x['th'] ); }, mxdk_saetze_lesen( $j['saetze'] ?? array() ) ), 'p' => (string) ( $s['ph'] ?? 'ankommen' ), 'z' => is_string( $j['frage'] ?? null ) && isset( mxdk_felder_teil( $teil )[ $j['frage'] ] ) ? $j['frage'] : '' ) );
	$s['msgs'] = $msgs; $s['daten'] = $d; $s['vs'] = array_slice( $vs, 0, 4 ); $s['upd'] = time();
	if ( 1 === $teil && ! empty( $j['kein_trigger'] ) && ! array_filter( $d ) ) { $s['kein'] = 1; $s['fertig'] = 1; $s['vs'] = array(); }
	$fest = mxdk_fest_teil( $uid, $s, $teil );
	// Alle Glaubenssätze, die in dieser Runde aufgetaucht sind (nach dem Festhalten, damit der Hauptsatz von Deep Dive 1 nicht doppelt entsteht)
	if ( 3 === $teil ) { try { foreach ( array_slice( (array) ( $j['neue_unterthemen'] ?? array() ), 0, 3 ) as $nu ) { if ( is_array( $nu ) ) { mxgk_anlegen( $uid, sanitize_text_field( (string) ( $nu['o'] ?? '' ) ), sanitize_text_field( (string) ( $nu['u'] ?? '' ) ) ); } } } catch ( \Throwable $ex ) { } } // neue Unterthemen zuerst, damit Sätze gleich dort landen können
	$neu_gs = empty( $s['kein'] ) ? mxdk_saetze_speichern( $uid, $s, mxdk_saetze_lesen( $j['saetze'] ?? array() ) ) : 0;
	$up = ( $fest || $neu_gs ) ? mxdk_aktual( $uid ) : null;
	if ( 3 === $teil && empty( $s['kein'] ) ) { try { mxgk_merken( $uid, $d ); $up = (array) $up; $up['gk'] = mxgk_html( $uid ); } catch ( \Throwable $ex ) { } }
	return array( true, $s, $up );
}

add_action( 'wp_ajax_mxdl', function () {
	check_ajax_referer( 'mxbo', 'n' ); if ( ! mxdk_ok() ) { wp_send_json_error( 'Dieser Bereich gehört zum Mentor Portal.' ); }
	$uid = get_current_user_id(); $do = sanitize_key( $_POST['do'] ?? '' ); $id = preg_replace( '/[^a-f0-9]/', '', (string) ( $_POST['id'] ?? '' ) ); $all = mxdk_laden( $uid );
	if ( 'pform' === $do ) { // Reiter 4: das Formular „Die zwei Seiten eines Aspekts“ (Angst, Vorteil fürs Ego, Gegenpol, sein Nutzen) ins Profil des Aspekts
		if ( ! function_exists( 'mxbn_profil_form' ) ) { wp_send_json_error( 'Das Formular ist gerade nicht verfügbar.' ); }
		$nm = mb_substr( trim( sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) ) ), 0, 200 ); if ( '' === $nm ) { wp_send_json_error( 'Bitte wähle zuerst den Aspekt aus.' ); }
		$w = array(); foreach ( array_keys( mxbn_weg_felder() ) as $k ) { $w[ $k ] = mb_substr( trim( sanitize_textarea_field( wp_unslash( $_POST[ $k ] ?? '' ) ) ), 0, 400 ); }
		mxbn_profil_form( $uid, $nm, $w ); wp_send_json_success( array( 'pf' => (object) mxbn_pf( $uid ) ) );
	}
	if ( 'start' === $do ) {
		update_option( 'mxdl_starts', 1 + (int) get_option( 'mxdl_starts', 0 ), false );
		$teil = mxdk_teil( (int) ( $_POST['teil'] ?? 1 ) );
		$lauf = preg_replace( '/[^a-f0-9]/', '', (string) ( $_POST['lauf'] ?? '' ) ); $ab = 0;
		$kd = ( ! empty( $_POST['kd'] ) && function_exists( 'mxdkk_kd' ) ) ? mxdkk_kd( $uid ) : null; // Kompletter Deep Dive: alle Stationen gehören zu einem Lauf, egal in welcher Reihenfolge und über welchen Weg
		if ( $kd ) { $lauf = $kd['lauf']; $ab = $kd['start']; } elseif ( 1 === $teil || '' === $lauf ) { $lauf = substr( md5( $uid . 'l' . microtime() ), 0, 12 ); }
		$s = array( 'lauf' => $lauf, 'id' => substr( md5( $uid . microtime() ), 0, 12 ), 'ts' => time(), 'upd' => time(), 'msgs' => array(), 'daten' => array(), 'vs' => array(), 'fertig' => 0, 'saved' => 0, 'ph' => 'ankommen', 'ref' => array(), 'teil' => $teil, 'gs' => array() );
		$po = trim( sanitize_text_field( wp_unslash( $_POST['ober'] ?? '' ) ) ); $pu = trim( sanitize_text_field( wp_unslash( $_POST['unter'] ?? '' ) ) );
		$pa = function_exists( 'mxdk_aspekt_ok' ) ? mxdk_aspekt_ok( mb_substr( trim( sanitize_text_field( wp_unslash( $_POST['asp'] ?? '' ) ) ), 0, 80 ) ) : '';
		$s['vor'] = mxdk_vorwissen( $all, $lauf, $teil, $ab );
		if ( in_array( $teil, array( 2, 5 ), true ) && '' === $pa ) { foreach ( mxdk_im_lauf( $all, $lauf, $ab ) as $x ) { $xa = mxdk_teil( $x ) === $teil ? '' : mxdk_aspekt_ok( (string) ( ( $x['daten']['aspekt'] ?? '' ) ?: ( $x['daten']['w_aspekt'] ?? '' ) ) ); if ( '' !== $xa ) { $pa = $xa; } } } // der zuletzt bearbeitete Aspekt
		if ( 5 === $teil && '' !== $pa ) { $s['daten'] = array( 'aspekt' => $pa ); $s['hint'] = 'Der Aspekt steht schon fest: „' . $pa . '“. Frage nicht mehr danach, sondern beginne direkt mit ihm (wo er gerade querschießt, was er blockiert).'; }
		if ( 2 === $teil && '' !== $pa ) { $s['daten'] = array( 'aspekt' => $pa ); $s['hint'] = 'Der Aspekt steht schon fest: „' . $pa . '“. Frage nicht mehr, welchen Aspekt sie sich ansehen möchte, sondern beginne direkt mit ihm (Beobachter-Blick, wie stark er gerade steuert, wo sie ihn im Körper spürt).'; }
		if ( $kd ) { // am Stück: Bekanntes übernehmen, Auftrag dieser Station dazu
			$s['kd'] = 1; list( $kb, $kv ) = mxdk_faden_bekannt( $all, $lauf, $ab, $teil ); $s['daten'] = mxdk_faden_daten( $teil, $kb ) + (array) $s['daten'];
			if ( 5 === $teil && '' !== $kv && ! empty( $s['daten']['a1'] ) ) { $s['ref']['vid'] = $kv; } // dasselbe Aspektgespräch weiterführen, kein zweiter Eintrag
			$s['vor'] = mxdk_vorwissen( $all, $lauf, $teil, $ab, 4000 ) . mxdk_faden_auftrag( $teil, $kb, $s['daten'] ); if ( $s['daten'] ) { $s['hint'] = ''; }
		}
		if ( 3 === $teil && mxgk_unter_fest( $po, $pu, $uid ) ) { $s['daten'] = array( 'g_thema' => $po, 'g_unter' => $pu ); $s['ph'] = 'sammeln'; $s['hint'] = 'Oberthema „' . $po . '“ und Unterthema „' . $pu . '“ stehen schon fest. Beginne direkt mit der ersten noch offenen Suchfrage, ohne nach dem Thema zu fragen.'; }
		$r = mxdk_runde( $uid, $s, '' ); if ( ! $r[0] ) { wp_send_json_error( $r[1] ); }
		foreach ( $all as $k0 => $x0 ) { if ( mxdk_offen( $x0 ) && mxdk_teil( $x0 ) === $teil ) { $all[ $k0 ]['verw'] = 1; } } // neue Sitzung gewählt: die angefangene wird nicht mehr angeboten, bleibt aber im Protokoll
		$all[ $r[1]['id'] ] = $r[1]; mxdk_sichern( $uid, $all ); wp_send_json_success( mxdk_antwort( $all, $r[1]['id'], $r[2] ) );
	}
	if ( 'liste' === $do ) { wp_send_json_success( array( 'list' => mxdk_liste( $all ) ) ); }
	if ( 'delalles' === $do ) { // Gespräch samt allem, was daraus entstanden ist; probe=1 zeigt nur, was betroffen wäre
		$all = mxdk_holen( $uid, $all, $id ); if ( ! isset( $all[ $id ] ) ) { wp_send_json_error( 'Dieses Gespräch gibt es nicht mehr.' ); }
		$probe = ! empty( $_POST['probe'] ); $b = mxdk_restlos( $uid, $all[ $id ], $probe );
		if ( ! $probe ) { unset( $all[ $id ] ); mxdk_arch_loeschen( $uid, $id ); mxdk_sichern( $uid, $all ); }
		wp_send_json_success( array( 'weg' => $b, 'list' => mxdk_liste( $all ) ) );
	}
	if ( 'del' === $do ) { unset( $all[ $id ] ); mxdk_arch_loeschen( $uid, $id ); mxdk_sichern( $uid, $all ); wp_send_json_success( array( 'cur' => null, 'list' => mxdk_liste( $all ) ) ); }
	$all = mxdk_holen( $uid, $all, $id );
	if ( ! isset( $all[ $id ] ) ) { wp_send_json_error( 'Dieses Gespräch finde ich nicht mehr.' ); }
	if ( 'open' === $do ) { wp_send_json_success( mxdk_antwort( $all, $id ) ); }
	if ( 'ende' === $do ) {
		$s = $all[ $id ]; $up = null;
		$dz = (array) ( $s['daten'] ?? array() ); $voll = '' !== trim( (string) ( $dz['staerke_nach'] ?? '' ) ) && '' !== trim( (string) ( $dz['mitnehmen'] ?? '' ) ) && '' !== trim( (string) ( $dz['loslassen'] ?? '' ) );
		if ( ! mxdk_beendet( $s ) && ( ! empty( $s['bereit'] ) || $voll || 'abschluss' === ( $s['ph'] ?? '' ) || mxdk_nu( $s ) >= mxdk_max_u() ) ) {
			$s['fertig'] = 1; $s['upd'] = time(); $tl = mxdk_teil( $s ); $up = mxdk_fest_teil( $uid, $s, $tl ) ? mxdk_aktual( $uid ) : null; $all[ $id ] = $s; mxdk_sichern( $uid, $all );
		}
		if ( ! empty( $s['fertig'] ) && empty( $s['alma'] ) && function_exists( 'mxdk_alma_merken' ) ) { $s['alma'] = 1; $all[ $id ] = $s; mxdk_sichern( $uid, $all ); $aus = mxdk_antwort( $all, $id, $up ); mxtf_senden_dann( $aus, function () use ( $s ) { mxdk_alma_merken( $s ); } ); }
		wp_send_json_success( mxdk_antwort( $all, $id, $up ) );
	}
	if ( 'send' === $do ) {
		$text = mb_substr( trim( sanitize_textarea_field( wp_unslash( $_POST['text'] ?? '' ) ) ), 0, mxdk_max_text() ); if ( '' === $text ) { wp_send_json_error( 'Bitte schreibe zuerst etwas.' ); }
		$r = mxdk_runde( $uid, $all[ $id ], $text ); if ( ! $r[0] ) { wp_send_json_error( $r[1] ); }
		$all[ $id ] = $r[1]; mxdk_sichern( $uid, $all ); wp_send_json_success( mxdk_antwort( $all, $id, $r[2] ) );
	}
	wp_send_json_error();
} );

// ---- Heilungsverlauf in der Auswertung ---------------------------------------------------------------------------
function mxdk_heil_html( $uid ) {
	$hl = get_user_meta( $uid, 'mxdl_heil', true ); if ( ! is_array( $hl ) || ! $hl ) { return ''; }
	uasort( $hl, function ( $p, $q ) { return (int) ( $q['ts'] ?? 0 ) - (int) ( $p['ts'] ?? 0 ); } );
	$vor = array(); $nach = array(); $gl = array(); $zeilen = '';
	foreach ( $hl as $x ) { if ( ! is_array( $x ) ) { continue; } $sv = (string) ( $x['sv'] ?? '' ); $sn = (string) ( $x['sn'] ?? '' ); if ( '' !== $sv && '' !== $sn ) { $vor[] = (int) $sv; $nach[] = (int) $sn; } }
	$n = 0;
	foreach ( $hl as $x ) {
		if ( ! is_array( $x ) || ++$n > 6 ) { if ( $n > 6 ) { break; } continue; }
		$b = ( '' !== ( $x['sv'] ?? '' ) && '' !== ( $x['sn'] ?? '' ) ) ? 'Belastung ' . esc_html( $x['sv'] ) . ' → ' . esc_html( $x['sn'] ) : ( '' !== ( $x['sv'] ?? '' ) ? 'Belastung ' . esc_html( $x['sv'] ) . ' (noch offen)' : '' );
		$g = ( '' !== ( $x['gv'] ?? '' ) && '' !== ( $x['gn'] ?? '' ) ) ? ' · Glaube ' . esc_html( $x['gv'] ) . ' → ' . esc_html( $x['gn'] ) . ' von 5' : '';
		$zeilen .= '<p class="mxbo-aus-s"><small>' . esc_html( wp_date( 'j.n.', (int) ( $x['ts'] ?? 0 ) ) ) . ( '' !== ( $x['asp'] ?? '' ) ? ' · ' . esc_html( $x['asp'] ) : '' ) . '</small><br><b>' . $b . $g . '</b>' . ( '' !== ( $x['gl'] ?? '' ) ? '<br><i>„' . esc_html( $x['gl'] ) . '“</i>' : '' ) . '</p>';
	}
	$kp = '<div class="mxbo-kp"><div><b>' . count( $hl ) . '</b><small>Deep Dives</small></div><div><b>' . ( $vor ? number_format_i18n( array_sum( $vor ) / count( $vor ), 1 ) . ' → ' . number_format_i18n( array_sum( $nach ) / count( $nach ), 1 ) : '·' ) . '</b><small>Ø Belastung</small></div><div><b>' . ( $vor ? ( ( array_sum( $nach ) < array_sum( $vor ) ? '−' : '' ) . number_format_i18n( abs( array_sum( $vor ) - array_sum( $nach ) ) / count( $vor ), 1 ) ) : '·' ) . '</b><small>Ø Entlastung</small></div></div>';
	// Glaubenssätze, die in mehreren Triggern auftauchen
	$wk = '';
	foreach ( mxbo_liste( 'mxbo_gs' ) as $x ) { $c = count( (array) ( $x['tl'] ?? array() ) ); if ( $c >= 2 ) { $wk .= '<p class="mxbo-aus-s">🔁 <i>„' . esc_html( mxdk_kurz( $x['t'] ?? '', 90 ) ) . '“</i> zeigt sich in <b>' . $c . ' Triggern</b>' . ( ! empty( $x['s'] ) ? ' (Stärke jetzt ' . esc_html( $x['s'] ) . ' von 5)' : '' ) . '.</p>'; } }
	$in = $kp . $zeilen . ( '' !== $wk ? '<p class="mxbo-q" style="margin:10px 0 4px"><b>Das wiederholt sich</b></p>' . $wk : '' );
	return '<style>.mxbo-sec.s-heil{--c1:#1f7344;--c2:#a9d9bb;--c3:#e8f7ec}</style><section class="mxbo-sec s-heil"><div class="sh">🌿 Dein Heilungsverlauf (Deep Dives)</div><div class="sb">' . $in . '</div></section>';
}
add_filter( 'mxbo_auswertung_extra', function ( $h, $uid = 0 ) { return mxdk_ok() ? $h . mxdk_heil_html( (int) ( $uid ?: get_current_user_id() ) ) : $h; }, 10, 2 );

// ---- Darstellung -----------------------------------------------------------------------------------------------
// Seit 1.987.2 bereinigt: Nur Angaben, die irgendwo wirken. Grundlage für beide Ansichten; das Mentor Portal ergänzt seine Farben in mxp_dd_css_fest() (modules/78-portal.php).
function mxdk_css() {
	return '<style>' . <<<'CSS'

.mxdl-kopf{display:flex;align-items:center;gap:8px}
.mxdl-kopf b{font-size:18px;color:#14112b}
.mxdl-m{font-size:14px;margin:0 0 8px}
.mxdl-atem{display:none;margin:0 0 10px;padding:10px 12px;border-radius:12px;font-size:15px;line-height:1.45}
.mxdl-heil{display:none;margin:0 0 10px;padding:10px 12px;border-radius:12px;font-weight:700;font-size:15px}
.mxdl-go{display:block;width:100%;min-height:48px;border:0;font-size:17px;font-weight:800;cursor:pointer;margin:0 0 10px;padding:6px 10px;line-height:1.2}
.mxdl-go:disabled{opacity:.6}
.mxdl-go.mxdl-sm{display:inline-block;width:auto;min-height:38px;font-size:14px;padding:6px 12px;margin:0}
#mxdl-chat{margin:0 0 8px}
.mxdl-b{max-width:94%;padding:10px 13px;border-radius:16px;margin:0 0 8px;white-space:pre-wrap;overflow-wrap:anywhere;font-size:16px;line-height:1.5}
.mxdl-b.a{border-bottom-left-radius:4px}
.mxdl-b.u{margin-left:auto;border-bottom-right-radius:4px}
.mxdl-b.d{opacity:.7;font-style:italic}
.mxdl-an{display:block;margin:0 0 3px;font-size:12px;font-weight:800;letter-spacing:.04em;color:#ebd38f;white-space:normal;font-style:normal}
.mxdl-alma{margin:0 0 10px;font-size:14px;color:#d8cffb}
#mxdl-vs{display:flex;flex-wrap:wrap;gap:6px;margin:0 0 8px}
#mxdl-vs button{border-radius:14px;padding:8px 12px;font-size:14.5px;font-weight:600;cursor:pointer;text-align:left;box-shadow:none;width:auto;line-height:1.3}
#mxdl-t{min-height:64px}
.mxdl-phs{display:grid;grid-template-columns:repeat(4,1fr);gap:4px;margin:0 0 6px}
.mxdl-phd{margin:0 0 8px}
.mxdl-phz{display:flex;align-items:center;gap:8px;cursor:pointer;list-style:none;font-size:13.5px;font-weight:700}
.mxdl-phz::-webkit-details-marker{display:none}
.mxdl-phb{flex:1;display:flex;gap:3px;min-width:40px}
.mxdl-phb i{flex:1;height:4px;border-radius:2px;background:#d9d0f5}
.mxdl-phb i.ok,.mxdl-phb i.on{background:#7c4dff}

.mxdl-phd[open] .mxdl-phs{margin-top:8px}
.mxdl-lf{display:grid;grid-template-columns:minmax(0,1fr);gap:8px;margin:0 0 10px}
.mxdl-lf input,.mxdl-lf select{width:100%;min-height:44px;margin:0;padding:0 12px;border:1px solid #cfc3f5;border-radius:12px;background:#fff;color:#14112b;font:inherit;font-size:15px;box-sizing:border-box}
@media(min-width:701px){
.mxdl-lf{grid-template-columns:minmax(0,2fr) minmax(0,1fr) minmax(0,1fr)}
}
.mxdl-lg{margin:0 0 6px}
.mxdl-lg>summary{display:flex;align-items:baseline;gap:10px;padding:10px 0;cursor:pointer;list-style:none;font-size:15px}
.mxdl-lg>summary::-webkit-details-marker{display:none}
.mxdl-lg>summary small{opacity:.75;font-size:12.5px}
.mxdl-lw{display:block;width:100%;min-height:40px;margin:6px 0 0;border:1px solid #cfc3f5;border-radius:12px;background:transparent;color:inherit;font:inherit;font-size:14px;font-weight:700;cursor:pointer;box-shadow:none}
.mxdl-lz{margin:0 0 6px!important;font-size:12.5px;opacity:.8}
.mxdl-lo{flex:1;min-width:0;display:flex;align-items:center;gap:8px;margin:0;padding:0;border:0;background:none;box-shadow:none;color:inherit;font:inherit;text-align:left;cursor:pointer}
.mxdl-lp{font-style:normal;font-size:20px;opacity:.6}
.mxdl-pc{border-radius:10px;padding:5px 3px;font-size:12px;font-weight:700;text-align:center;line-height:1.2}
.mxdl-sec{border-left:5px solid #cfc3f5;padding:2px 0 2px 10px;margin:0 0 10px}
.mxdl-sec>b{font-size:15px}
.mxdl-leer{font-size:13.5px!important;font-style:italic}
.mxdl-fest{margin:8px 0}
.mxdl-fest>summary{cursor:pointer;font-weight:700;padding:6px 0}
.mxdl-fest p{margin:0 0 6px;font-size:14.5px}
.mxdl-fest small{display:block}
.mxdl-li{display:flex;gap:8px;align-items:center;padding:9px 0}
.mxdl-li:first-child{border-top:0}
.mxdl-li span{flex:1;min-width:0;overflow-wrap:anywhere}
.mxdl-li small{display:block}
.mxdl-tabs{display:grid}
.mxdl-tabs button{--c:#5b34d1;position:relative;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:1px;width:auto!important;margin:0;padding:6px 4px;box-shadow:none;cursor:pointer;line-height:1.15;text-align:center}
.mxdl-tabs button.t2{--c:#0a7ea4}
.mxdl-tabs button.t3{--c:#a86b00}
.mxdl-tabs button small{font-size:11.5px;font-weight:800}
.mxdl-tabs button b{font-size:clamp(12.5px,3.6vw,15px);font-weight:800}
.mxdl-tabs button.of:after{content:"";position:absolute;top:5px;right:6px;width:9px;height:9px;border-radius:50%;background:#e0b040;border:1.5px solid #fff}
.mxdl-tabs button.t4{--c:#1a7a4a}
.mxdl-tl.t4{--c:#1a7a4a}
.mxdl-fb{padding:12px}
.mxdl-tl .mxdl-fb p.mxdl-fi{margin:0 0 10px!important;font-size:14.5px;line-height:1.4}
.mxdl-fsel{display:block;width:100%;max-width:none;min-height:48px;margin:0;padding:0 12px;border-radius:14px;font:inherit;font-size:16px;font-weight:700}
.mxdl-fmz{display:grid;grid-template-columns:minmax(0,1fr) 28px minmax(0,1fr);gap:6px;align-items:center;margin:12px 0 0}
.mxdl-fmz div{min-height:52px;display:flex;flex-direction:column;align-items:center;justify-content:center;padding:6px;border-radius:14px;text-align:center;font-size:14.5px;font-weight:800;overflow-wrap:anywhere}
.mxdl-fmz div small{font-size:11.5px;font-weight:800}
.mxdl-fmz i{font-style:normal;text-align:center;font-size:18px;font-weight:800}
.mxdl-fv{display:block;width:100%!important;min-height:44px;margin:10px 0 0;padding:6px 12px;border-radius:14px;font-size:14.5px;font-weight:800;cursor:pointer;box-shadow:none}
.mxdl-fl{display:block;margin:12px 0 6px;font-size:13.5px;font-weight:800}
.mxdl-fa{display:block;width:100%;box-sizing:border-box;min-height:84px;margin:0;padding:10px 12px;border-radius:14px;font:inherit;font-size:15.5px;line-height:1.4;resize:vertical}
.mxdl-fa[rows="1"]{min-height:48px}
.mxdl-fa[rows="4"]{min-height:108px}
.mxdl-fa:focus,.mxdl-fsel:focus{outline:0;border-color:#7c4dff}
.mxdl-tl.t4 #mxdl-fst{min-height:1.2em;font-weight:700}
.mxdl-tls{display:grid;margin:0 0 4px}
.mxdl-tl{--c:#5b34d1;display:flex;flex-direction:column;overflow:hidden}
.mxdl-tl.t2{--c:#0a7ea4}
.mxdl-tl.t3{--c:#a86b00}
.mxdl-tl .h{display:flex;flex-direction:column;gap:1px;color:#fff}
.mxdl-tl .h small{font-size:12px;font-weight:800;opacity:.9}
.mxdl-tl .h b{font-weight:800;line-height:1.2}
.mxdl-tl p{flex:1;margin:0!important;font-size:14.5px;line-height:1.4}
html body .mxbo-pane[data-t="durchlauf"]{background:#2b2262;border:1px solid #9a85f0;border-radius:22px;padding:14px;color:#f1ecff;box-shadow:none}
html body .mxbo-pane[data-t="durchlauf"] .mxbo-card{background:transparent;border:0;box-shadow:none;padding:0;margin:0;color:#f1ecff}
html body .mxbo-pane[data-t="durchlauf"] .mxbo-sub{display:grid;grid-template-columns:1fr 1fr;gap:8px;margin:0 0 12px}
html body .mxbo-pane[data-t="durchlauf"] .mxbo-sub button{min-height:42px;border:0;border-radius:999px;background:#3d3182;color:#f1ecff;-webkit-text-fill-color:#f1ecff;font-size:14.5px;font-weight:800;box-shadow:none}
html body .mxbo-pane[data-t="durchlauf"] .mxbo-sub button.on{background:#cdbcff;color:#1d1547;-webkit-text-fill-color:#1d1547}
html body .mxbo-pane[data-t="durchlauf"] .mxdl-tabs{grid-template-columns:repeat(2,minmax(0,1fr));gap:8px;margin:0 0 10px}
html body .mxbo-pane[data-t="durchlauf"] .mxdl-tabs.v4{grid-template-columns:repeat(2,minmax(0,1fr))}
html body .mxbo-pane[data-t="durchlauf"] .mxdl-tabs button{min-height:50px;border:0!important;border-radius:14px;background:#3d3182!important;color:#f1ecff!important;-webkit-text-fill-color:#f1ecff}
html body .mxbo-pane[data-t="durchlauf"] .mxdl-tabs button small{color:#b9a4ff;-webkit-text-fill-color:#b9a4ff;opacity:1}
html body .mxbo-pane[data-t="durchlauf"] .mxdl-tabs button b{color:#f1ecff;-webkit-text-fill-color:#f1ecff}
html body .mxbo-pane[data-t="durchlauf"] .mxdl-tabs button.on{background:#cdbcff!important}
html body .mxbo-pane[data-t="durchlauf"] .mxdl-tabs button.on small,html body .mxbo-pane[data-t="durchlauf"] .mxdl-tabs button.on b{color:#1d1547;-webkit-text-fill-color:#1d1547}
html body .mxbo-pane[data-t="durchlauf"] .mxdl-tabs button.of:after{border-color:#2b2262}
html body .mxbo-pane[data-t="durchlauf"] .mxdl-kopf{justify-content:flex-end;margin:0 0 8px}
html body .mxbo-pane[data-t="durchlauf"] .mxdl-kopf b{display:none}
html body .mxbo-pane[data-t="durchlauf"] .mxdl-go{background:#7a5ce0;color:#fff;-webkit-text-fill-color:#fff;border-radius:14px;box-shadow:none}
html body .mxbo-pane[data-t="durchlauf"] .mxdl-go.zw{background:#51439e;color:#f1ecff;-webkit-text-fill-color:#f1ecff}
html body .mxbo-pane[data-t="durchlauf"] .mxdl-tls{gap:10px}
html body .mxbo-pane[data-t="durchlauf"] .mxdl-tl{border:0;border-radius:18px;background:#3d3182;color:#f1ecff}
html body .mxbo-pane[data-t="durchlauf"] .mxdl-tl .h{background:#51439e;padding:10px 14px}
html body .mxbo-pane[data-t="durchlauf"] .mxdl-tl .h small{color:#cdbcff}
html body .mxbo-pane[data-t="durchlauf"] .mxdl-tl .h b{color:#fff;font-size:18px}
html body .mxbo-pane[data-t="durchlauf"] .mxdl-tl p,html body .mxbo-pane[data-t="durchlauf"] .mxdl-tl .mxdl-fb p.mxdl-fi{color:#f1ecff;padding:12px 14px}
html body .mxbo-pane[data-t="durchlauf"] .mxdl-tl .mxdl-go{width:calc(100% - 28px);margin:0 14px 14px;background:#7a5ce0}
html body .mxbo-pane[data-t="durchlauf"] .mxdl-hint,html body .mxbo-pane[data-t="durchlauf"] .mxdl-m,html body .mxbo-pane[data-t="durchlauf"] .mxdl-fl{color:#d8cffb}
html body .mxbo-pane[data-t="durchlauf"] .mxdl-hint{font-size:12.5px;line-height:1.4;margin:12px 0 0!important}
html body .mxbo-pane[data-t="durchlauf"] .mxdl-b.a{background:#51439e;border:0;color:#f1ecff}
html body .mxbo-pane[data-t="durchlauf"] .mxdl-b.u{background:#7a5ce0;color:#fff}
html body .mxbo-pane[data-t="durchlauf"] #mxdl-vs button{background:#51439e;border:0;color:#f1ecff;-webkit-text-fill-color:#f1ecff}
html body .mxbo-pane[data-t="durchlauf"] .mxdl-pc{background:#3d3182;border:0;color:#d8cffb}
html body .mxbo-pane[data-t="durchlauf"] .mxdl-pc.on{background:#cdbcff;color:#1d1547}
html body .mxbo-pane[data-t="durchlauf"] .mxdl-pc.ok{background:#6d4fd0;color:#ffffff}
html body .mxbo-pane[data-t="durchlauf"] .mxdl-sec{border-left-color:#51439e}
html body .mxbo-pane[data-t="durchlauf"] .mxdl-sec.on{border-left-color:#cdbcff;background:#3d3182}
html body .mxbo-pane[data-t="durchlauf"] .mxdl-sec>b{color:#e2d9ff}
html body .mxbo-pane[data-t="durchlauf"] .mxdl-fort{background:#f6f1ff!important;border:2px solid #6d4fd0!important;border-radius:14px!important;padding:16px 18px!important;margin:0 0 12px!important;opacity:1!important}
html body .mxbo-pane[data-t="durchlauf"] .mxdl-fort>b{display:block;font-size:17px!important;margin:0 0 6px!important}
html body .mxbo-pane[data-t="durchlauf"] .mxdl-fort p{opacity:1!important;margin:0 0 8px!important;line-height:1.45!important}
html body .mxbo-pane[data-t="durchlauf"] .mxdl-fort .mxdl-go{display:block;width:100%;margin:8px 0 0!important;opacity:1!important;border:2px solid #5a3fc0!important}
html body .mxbo-pane[data-t="durchlauf"] .mxdl-fest small,html body .mxbo-pane[data-t="durchlauf"] .mxdl-li small{color:#c9c0ee}
html body .mxbo-pane[data-t="durchlauf"] .mxdl-fest>summary{color:#cdbcff}
html body .mxbo-pane[data-t="durchlauf"] .mxdl-fest p{color:#f1ecff}
html body .mxbo-pane[data-t="durchlauf"] .mxdl-li{border-top:1px solid #51439e;color:#f1ecff}
html body .mxbo-pane[data-t="durchlauf"] .mxdl-atem{background:#3d3182;border:0;color:#e2d9ff}
html body .mxbo-pane[data-t="durchlauf"] .mxdl-heil{background:#3d3182;border:0;color:#f1ecff}
/* 1.1030.2 Ausklang und Ergebnis-Zeile lesbar: helle Schrift auf dem dunklen Lila, auch im Mentor Portal (dort färbte eine allgemeine Regel alle Texte dunkel) */
html body .mxbo-pane[data-t="durchlauf"] p#mxdl-atem#mxdl-atem,html body .mxbo-pane[data-t="durchlauf"] p#mxdl-heil#mxdl-heil{background:#3d3182!important;color:#fff!important;-webkit-text-fill-color:#fff!important;opacity:1!important}
html body .mxbo-pane[data-t="durchlauf"] #mxdl-t,html body .mxbo-pane[data-t="durchlauf"] .mxdl-fa,html body .mxbo-pane[data-t="durchlauf"] .mxdl-fsel{background:#2b2262;color:#f1ecff;-webkit-text-fill-color:#f1ecff;border:1px solid #9a85f0;box-shadow:none}
html body .mxbo-pane[data-t="durchlauf"] #mxdl-t::placeholder,html body .mxbo-pane[data-t="durchlauf"] .mxdl-fa::placeholder{color:#a99fd6;-webkit-text-fill-color:#a99fd6}
html body .mxbo-pane[data-t="durchlauf"] .mxdl-fmz div{background:#51439e;border:0;color:#f1ecff}
html body .mxbo-pane[data-t="durchlauf"] .mxdl-fmz div.pol{background:#6d4fd0;color:#ffffff}
html body .mxbo-pane[data-t="durchlauf"] .mxdl-fmz div small,html body .mxbo-pane[data-t="durchlauf"] .mxdl-fmz i{color:#d8cffb}
html body .mxbo-pane[data-t="durchlauf"] .mxdl-fv{background:#51439e!important;border:0!important;color:#f1ecff!important}
html body .mxbo-pane[data-t="durchlauf"] .mxgk{background:#3d3182;border:0}
html body .mxbo-pane[data-t="durchlauf"] .mxgk>summary,html body .mxbo-pane[data-t="durchlauf"] .mxgk-o>summary{background:#51439e}
html body .mxbo-pane[data-t="durchlauf"] .mxgk-o{background:#3d3182;border:1px solid #9a85f0}
html body .mxbo-pane[data-t="durchlauf"] .mxgk-h,html body .mxbo-pane[data-t="durchlauf"] .mxgk-ut b,html body .mxbo-pane[data-t="durchlauf"] .mxgk-u em{color:#f1ecff}
html body .mxbo-pane[data-t="durchlauf"] .mxgk-ut small{color:#c9c0ee}
html body .mxbo-pane[data-t="durchlauf"] .mxgk-u{border-top-color:#51439e}
html body .mxbo-pane[data-t="durchlauf"] .mxgk-u button{background:#51439e!important;border:0!important;color:#f1ecff!important}
html body .mxbo-pane[data-t="durchlauf"] .mxgk-n{background:#cdbcff;color:#1d1547}
html body .mxbo-pane[data-t="durchlauf"] .mxp-bud.mxp-bud{display:block;width:100%;box-sizing:border-box;margin:12px 0 0;padding:10px 14px;border:0;border-radius:14px;background:#3d3182;color:#f1ecff;font-size:13px}
html body .mxbo-pane[data-t="durchlauf"] .mxp-bud b{color:#f1ecff;font-size:13px}
html body .mxbo-pane[data-t="durchlauf"] .mxp-bud .ba{background:#51439e;height:6px}
html body .mxbo-pane[data-t="durchlauf"] .mxp-bud .mxp-bud-z,html body .mxbo-pane[data-t="durchlauf"] .mxp-bud small{color:#d8cffb}
html body .mxdl-end.mxdl-end{margin:0 0 12px;padding:18px;border-radius:16px;background:#fff;border:2px solid #7459c0;color:#241a52}
html body .mxdl-end.mxdl-end *{-webkit-text-fill-color:currentColor}
html body .mxdl-end h4{margin:0 0 14px;font-size:1.2rem;font-weight:800;color:#4b3a9a;text-align:center}
.mxdl-eg{display:grid;grid-template-columns:repeat(auto-fit,minmax(130px,1fr));gap:10px;margin:0 0 14px}
.mxdl-ew{padding:12px 8px;border-radius:14px;background:#efe8ff;text-align:center;color:#241a52}
.mxdl-ew small{display:block;font-size:.8rem;font-weight:700;color:#5d5290}
.mxdl-ew b{font-size:1.9rem;line-height:1.3;color:#241a52}
.mxdl-ew b.mxdl-ek{font-size:1.3rem}
.mxdl-ew i{font-style:normal;margin:0 10px;font-size:1.3rem;color:#7459c0}
@media(max-width:560px){
.mxdl-eg{grid-template-columns:1fr}
.mxdl-ew{padding:8px}
.mxdl-ew b{font-size:1.6rem}
}
.mxdl-ez{margin:0 0 10px;padding:0 0 0 12px;border-left:3px solid #7459c0}
.mxdl-ez small{display:block;font-size:.82rem;font-weight:800;color:#5d5290}
html body .mxdl-end .mxdl-ez p{margin:2px 0 0!important;font-size:1rem;line-height:1.45;color:#241a52}
html body .mxdl-end p.mxdl-ea{margin:14px 0!important;padding:12px 14px;border-radius:14px;background:#efe8ff;font-size:.95rem;line-height:1.5;color:#241a52}
html body .mxdl-end p.mxdl-es{margin:10px 0 0!important;font-size:.85rem;text-align:center;color:#5d5290}
html body #mxdl-chat .mxdl-end .mxdl-go.mxdl-go{display:block;width:100%!important;max-width:none!important;margin:0 0 8px!important;background:#7459c0!important;color:#fff!important;-webkit-text-fill-color:#fff!important;border:2px solid #7459c0!important}
html body #mxdl-chat .mxdl-end .mxdl-go.mxdl-go.zw{background:#fff!important;color:#4b3a9a!important;-webkit-text-fill-color:#4b3a9a!important;border:1px solid #9a85f0!important}
@media(max-width:480px){
.mxbo-nav button{font-size:13px;overflow-wrap:anywhere;hyphens:auto}
}
CSS
	. mxgk_css() . '</style>';
}
function mxdk_js( $init ) {
	$js = <<<'JS'
<script>(function(){if(window.mxdlJ){if(window.mxdlRe)window.mxdlRe(__I__);return}window.mxdlJ=1;var U=__U__,N=__N__,LL=__L__,L=LL[1],TT=__T__,I=__I__;
var C=I.cur||null,LIST=I.list||[],busy=false,F=I.form||null,T=(C&&C.teil)||I.teil||1,KD=I.kd||null,RUN=KD?KD.lauf:((C&&C.lauf)||"");var FORTX={},END=null;
// Abschlussmoment (seit 1.983.0): Nach dem Abschließen steht das Ergebnis da, nicht sofort die nächste Startkarte
function endKarte(){var c=END.c,d=c.daten||{},t=c.teil,b=el("div","mxdl-end"),z=function(k,l){if(d[k]){var x=el("div","mxdl-ez");x.appendChild(el("small","",l));x.appendChild(el("p","",d[k]));b.appendChild(x)}},v=function(a,e,l,m){if(d[a]&&d[e]){var w=el("div","mxdl-ew");w.appendChild(el("small","",l));var r=el("div","");r.appendChild(el("b","",d[a]));r.appendChild(el("i","","→"));r.appendChild(el("b","",d[e]));w.appendChild(r);w.appendChild(el("small","",m));g.appendChild(w)}},g=el("div","mxdl-eg");
b.appendChild(el("h4","","🌿 Geschafft: "+(I.namen[t]||"Deep Dive")));
v("staerke_vor","staerke_nach","Belastung","von 10");v("p_vor","p_nach","So stark steuert er dich","von 10");v("annahme_vor","annahme_nach","Sicherheit in die Annahme","Prozent");v("glaub_staerke","glaub_staerke_nach","Glaube an den alten Satz","von 5");
if(t===3&&c.fest&&c.fest.gs){var w=el("div","mxdl-ew");w.appendChild(el("small","","Glaubenssätze"));var r=el("div","");r.appendChild(el("b","",String(c.fest.gs)));w.appendChild(r);w.appendChild(el("small","","festgehalten"));g.appendChild(w)}
if(t===6&&d.w_stand){var W={fest:"noch fest",leichter:"leichter",geloest:"aufgelöst"};if(W[d.w_stand]){var w2=el("div","mxdl-ew");w2.appendChild(el("small","","Der Widerstand ist jetzt"));var r2=el("div","");r2.appendChild(el("b","mxdl-ek",W[d.w_stand]));w2.appendChild(r2);g.appendChild(w2)}}
if(g.firstChild)b.appendChild(g);
z("glaub_neu","✨ Dein neuer Satz");z("p_satz","✨ Dein Satz für beide Seiten");z("p_signal","🚦 Dein Frühsignal");z("vereinbarung","📜 Eure Vereinbarung");z("g_kern","🔑 Dein Kernsatz");z("wenn_dann","🎯 Fürs nächste Mal");z("mitnehmen","🎁 Das nimmst du mit");z("loslassen","🕊 Das darfst du loslassen");z("spaeter","🔖 Für später gemerkt");
b.appendChild(el("p","mxdl-ea","🌬️ Zum Ausklang: Atme drei Mal langsam und tief durch die Nase ein. Beim Ausatmen lass Schultern, Kiefer und Bauch sinken und die Anspannung los."));
var kn=END.n,k=function(x,a,zw){var q=el("button","mxdl-go"+(zw?" zw":""),x);q.type="button";q.setAttribute("data-dl",a);b.appendChild(q);return q};
if(KD){if(kn){k("Weiter mit „"+kdName(kn)+"“","weiter");k("Zurück zu den Stationen","stationen",1)}else k("Alles geschafft · zu deinen Stationen","stationen")}
else if(kn)k("Weiter mit „"+(I.namen[kn]||"")+"“","weiter");
if(!KD)k("Neues Gespräch","neu",kn?1:0);k("Gespräch nachlesen","open",1).setAttribute("data-id",c.id);b.appendChild(el("p","mxdl-es","💾 Alles ist gespeichert und steht unter „Meine Deep Dives“."));return b}
function solo(){return !!(P()&&P().querySelector(".mxdl-tabs[data-solo]"))}
// Kompletter Deep Dive: die nächste offene Station nach der gewählten Reihenfolge (0 = alles Nötige erledigt)
function kdNext(t){if(!KD)return 0;var o=KD.order,i=o.indexOf(t),k,n;for(k=1;k<o.length;k++){n=o[(i+k)%o.length];if(!KD.done[n]&&KD.opt.indexOf(n)<0)return n}return 0}
function kdName(n){return KD.namen[n]||""}
function imLauf(y){return !!((RUN&&y.lauf===RUN)||(KD&&y.ts>=KD.start))}
function inRun(n){var o=null;LIST.forEach(function(y){if(imLauf(y)&&y.teil===n){if(!o||(o.fertig&&!y.fertig))o=y}});return o}
// Reiter 4: das Formular „Die zwei Seiten eines Aspekts“ mit Vorschlägen. Gespeichert wird ins Profil des Aspekts.
function fInit(){var s=$("mxdl-fs");if(!s||!F||s._on)return;s._on=1;var fe={},st=$("mxdl-fst"),vb=$("mxdl-fv"),pp=P();[].forEach.call(pp.querySelectorAll(".mxdl-fa"),function(t){fe[t.getAttribute("data-k")]=t});
function zeig(){$("mxdl-fm1").textContent=s.value||"?";$("mxdl-fm2").textContent=(fe.pol&&fe.pol.value.trim())||"?"}
function fuell(){var x=(F.pf||{})[s.value]||{},v=(F.vor||{})[s.value]||null,k;for(k in fe){fe[k].value=x[k]||"";fe[k].placeholder=v&&v[k]?"Vorschlag: "+v[k]:((F.wegf||{})[k]||"")}vb.style.display=v?"":"none";st.textContent="";zeig()}
s.onchange=fuell;if(fe.pol)fe.pol.oninput=zeig;
vb.onclick=function(){var v=(F.vor||{})[s.value],k;if(!v)return;for(k in fe){if(!fe[k].value.trim()&&v[k])fe[k].value=v[k]}zeig()};
$("mxdl-fok").onclick=function(){var b=this,q={do:"pform",name:s.value},x={},voll=false,k;st.style.color="";if(!s.value){st.textContent="Bitte wähle zuerst den Aspekt aus.";return}for(k in fe){x[k]=fe[k].value.trim();q[k]=x[k];if(x[k])voll=true}b.disabled=true;st.textContent="Speichere …";
ax(q,function(d){b.disabled=false;F.pf=(d&&d.pf)||F.pf||{};st.style.color="#1a7a4a";st.textContent=voll?"✓ Gespeichert im Profil des Aspekts.":"✓ Die Angaben zu diesem Aspekt sind geleert."},function(){b.disabled=false;st.textContent=""})};
fuell()}
var UP={ha:"mxbo-heute-a",aa:"mxbo-aus-a",hk:"mxbo-hk",vl:"mxbo-vl-a",gl:"mxbo-g-liste",fl:"mxbo-v-liste",gk:"mxgk-box"};
function $(i){return document.getElementById(i)}
function P(){return document.querySelector('.mxbo-pane[data-t="durchlauf"]')}
function el(t,c,x){var e=document.createElement(t);if(c)e.className=c;if(x!==undefined)e.textContent=x;return e}
function ax(f,cb,er){var x=new FormData();if(!f.action)f.action="mxdl";for(var k in f)x.append(k,f[k]);x.append("n",N);fetch(U,{method:"POST",body:x,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){if(j&&j.success){cb(j.data)}else{if(er)er();fehl(j&&j.data?j.data:"Das hat leider nicht geklappt. Bitte versuche es gleich noch einmal.")}}).catch(function(){if(er)er();fehl("Keine Verbindung oder die Antwort hat zu lange gedauert. Dein Text steht noch im Feld, bitte sende ihn gleich noch einmal.")})}
function fehl(t){var e=document.getElementById("mxdl-err");if(e){e.textContent="⚠️ "+t;e.style.color="#b3261e";e.style.display="block"}else{try{mxDlg.msg(t)}catch(x){}}}
function apply(d){var u=d&&d.up;if(!u)return;for(var k in UP){if(u[k]!==undefined&&u[k]!==null){var e=document.getElementById(UP[k]);if(e){var op=null;if(k==="gk"){op={d:!!(e.querySelector("#mxgk-d")&&e.querySelector("#mxgk-d").open),o:[].map.call(e.querySelectorAll(".mxgk-o"),function(x){return x.open})}}e.innerHTML=u[k];if(op){var nd=e.querySelector("#mxgk-d");if(nd)nd.open=op.d;[].forEach.call(e.querySelectorAll(".mxgk-o"),function(x,i){x.open=!!op.o[i]})}}}}}
function bubble(r,t,extra){var b=el("div","mxdl-b "+r+(extra?" "+extra:""),t);if(r==="a"&&!extra){var n=document.createElement("small");n.className="mxdl-an";n.textContent="🦋 Alma";b.insertBefore(n,b.firstChild)}return b}
var LQ="",LA=0,LS="",LM={},LO={};
// Protokoll (seit 1.590.0): Suche, Art und Stand als Auswahl, nach Monaten gruppiert, je Monat zuerst 6 Zeilen (wie bei den Träumen)
function zeile(x){var r=el("div","mxdl-li"+(x.fertig?" fe":"")),s=el("span",null,x.titel),sm2=el("small",null,(x.fertig?"abgeschlossen":"begonnen")+" · "+x.n+" Angaben"+(x.heil?" · "+x.heil:""));s.appendChild(sm2);var o=el("button","mxdl-lo","");o.type="button";o.setAttribute("data-dl","open");o.setAttribute("data-id",x.id);o.setAttribute("aria-label","Deep Dive öffnen: "+x.titel);o.appendChild(s);o.appendChild(el("i","mxdl-lp","›"));r.appendChild(o);var dd=el("button","mxdl-go zw mxdl-sm mxdl-ld","🗑");dd.type="button";dd.setAttribute("data-dl","del");dd.setAttribute("data-id",x.id);dd.setAttribute("aria-label","Deep Dive löschen");r.appendChild(dd);return r}
function listeZ(){var li=$("mxdl-liste");if(!li)return;li.innerHTML="";var lf=$("mxdl-lf");if(lf)lf.style.display=LIST.length>3?"":"none";if(!LIST.length){li.appendChild(el("p","mxdl-hint","Noch kein Deep Dive gespeichert."));return}
var q=LQ.toLowerCase(),F=LIST.filter(function(x){if(LA&&x.teil!==LA)return false;if(LS==="b"&&x.fertig)return false;if(LS==="f"&&!x.fertig)return false;if(LS==="n"&&!x.n)return false;if(q&&(x.titel+" "+(x.heil||"")).toLowerCase().indexOf(q)<0)return false;return true});
F.sort(function(a,b){return (b.ts||0)-(a.ts||0)});
if(q||LA||LS)li.appendChild(el("p","mxdl-lz",F.length+" von "+LIST.length+" Deep Dives"));
if(!F.length){li.appendChild(el("p","mxdl-hint","Dazu gibt es keinen Deep Dive. Ändere die Suche oder die Auswahl."));return}
var G=[],gi={};F.forEach(function(x){var k=x.mk||"";if(gi[k]===undefined){gi[k]=G.length;G.push({k:k,t:x.ml||"",l:[]})}G[gi[k]].l.push(x)});
G.forEach(function(g,i){var dt=el("details","mxdl-lg"),sm=el("summary","");sm.appendChild(el("b",null,g.t));sm.appendChild(el("small",null,g.l.length+(g.l.length===1?" Deep Dive":" Deep Dives")));dt.appendChild(sm);dt.open=LO[g.k]!==undefined?LO[g.k]:i===0;dt.addEventListener("toggle",function(){LO[g.k]=dt.open});var mx=LM[g.k]||6;g.l.slice(0,mx).forEach(function(x){dt.appendChild(zeile(x))});if(g.l.length>mx){var mb=el("button","mxdl-lw","Weitere zeigen ("+(g.l.length-mx)+")");mb.type="button";mb.onclick=function(){LM[g.k]=mx+12;LO[g.k]=true;listeZ()};dt.appendChild(mb)}li.appendChild(dt)})}
var phAuf=false;
function render(){var chat=$("mxdl-chat");if(!chat)return;chat.innerHTML="";if(C&&C.teil)T=C.teil;if(C&&C.lauf&&!KD)RUN=C.lauf;if(!LL[T]&&!(T===4&&F))T=1;L=LL[T]||LL[1];var kt=$("mxdl-kt");if(kt)kt.textContent="🧭 "+(TT[T]||"Deep Dive");
var pp=P();if(pp){[].forEach.call(pp.querySelectorAll(".mxdl-tabs button"),function(x){var n=parseInt(x.getAttribute("data-teil"),10),rs=inRun(n);x.classList.toggle("on",n===T);x.classList.toggle("ok",!!((rs&&rs.fertig)||(KD&&KD.done[n])));x.classList.toggle("of",!!(rs&&!rs.fertig)&&n!==T)});[].forEach.call(pp.querySelectorAll(".mxdl-tl"),function(x){x.style.display=x.classList.contains("t"+T)?"":"none"});var nb=pp.querySelector('[data-dl="neu"]');if(nb)nb.style.display=(T===4||(END&&!C))?"none":"";if(T===4)fInit();var gb=$("mxgk-box");if(gb)gb.style.display=T===3?"":"none"}
if(C||busy)END=null;var has=!!(C&&C.msgs&&C.msgs.length);var lm=has?C.msgs[C.msgs.length-1]:null,dd=(C&&C.daten)||{},rdy=!!(has&&!busy&&!C.fertig&&C.id&&(C.bereit||C.rest===0));var fo0=null;if(!has&&!busy&&!END&&!(C&&C.id)){LIST.forEach(function(y){if(!fo0&&y.offen&&y.teil===T&&!FORTX[y.id]&&(!KD||imLauf(y)))fo0=y})}
$("mxdl-intro").style.display=(has||fo0||END)?"none":"block";if(END)chat.appendChild(endKarte());var au=$("mxdl-auto");if(au)au.style.display=(T===4||END)?"none":"";if(fo0){var fk=el("div","mxdl-fort"),fd="";try{fd=new Date((fo0.ts||0)*1000).toLocaleDateString("de-DE",{day:"numeric",month:"numeric"})}catch(e){}fk.appendChild(el("b","","📌 Du hast hier noch ein angefangenes Gespräch"));fk.appendChild(el("p","",(fo0.titel||"Deep Dive")+(fd?" · begonnen am "+fd:"")));fk.appendChild(el("p","","Möchtest du dort weitermachen, wo du aufgehört hast, oder eine neue Sitzung beginnen? Die alte bleibt im Protokoll."));var fb1=el("button","mxdl-go","Dort weitermachen");fb1.type="button";fb1.setAttribute("data-dl","open");fb1.setAttribute("data-id",fo0.id);var fb2=el("button","mxdl-go","Neue Sitzung");fb2.type="button";fb2.setAttribute("data-dl","fneu");fb2.setAttribute("data-id",fo0.id);fk.appendChild(fb1);fk.appendChild(fb2);chat.appendChild(fk)}
$("mxdl-in").style.display=has&&!C.fertig&&C.rest!==0?"block":"none";var en0=$("mxdl-ende");if(en0){en0.style.display=rdy?"block":"none";var kn=kdNext(T);en0.textContent=KD?(kn?"✅ Station abschließen · weiter mit "+kdName(kn):"✅ Station abschließen · zur Übersicht"):(T<3&&!solo())?"✅ Schritt "+T+" abschließen · weiter zu Schritt "+(T+1):"✅ Gespräch abschließen"}var lk=$("mxdl-lk");if(lk)lk.style.display=(!has&&RUN&&T!==4&&LIST.some(function(y){return imLauf(y)&&y.teil!==T&&y.n>0}))?"block":"none";var er0=$("mxdl-err");if(er0&&!busy)er0.style.display="none";$("mxdl-t").placeholder=C&&C.fertig?"Noch etwas ergänzen oder weiterreden … (der Deep Dive ist gespeichert)":(rdy?"Möchtest du noch etwas sagen? Sonst schließe unten ab.":"Deine Antwort …");
if(has){C.msgs.forEach(function(m){chat.appendChild(bubble(m.r,m.t))})}
if(busy){var WT=["Alma überlegt …","Alma formuliert …","Alma nimmt sich einen Moment …","Alma spürt in deine Worte hinein …"];chat.appendChild(bubble("a",WT[((C&&C.msgs&&C.msgs.length)||0)%WT.length],"d"))}
var vs=$("mxdl-vs");vs.innerHTML="";if(has&&!busy&&!C.fertig&&!rdy&&C.vs){C.vs.forEach(function(t){var b=el("button","",t);b.type="button";b.setAttribute("data-dl","chip");vs.appendChild(b)})}
var ph=$("mxdl-ph");ph.innerHTML="";var pi=-1;if(has){L.forEach(function(g,i){if(g[0]===C.ph)pi=i});var ps=el("div","mxdl-phs");L.forEach(function(g,i){var c=el("span","mxdl-pc"+(i===pi&&!C.fertig?" on":"")+(i<pi||C.fertig?" ok":""),g[1]);ps.appendChild(c)});var pd=el("details","mxdl-phd"),pz=el("summary","mxdl-phz"),pb=el("span","mxdl-phb");pz.appendChild(el("span","mxdl-pht",C.fertig?"Abschluss erreicht":"Schritt "+(pi+1)+" von "+L.length+" · "+(L[pi]?L[pi][1]:"")));L.forEach(function(g,i){pb.appendChild(el("i",(i<pi||C.fertig)?"ok":(i===pi?"on":"")))});pz.appendChild(pb);pz.setAttribute("title","Alle Schritte zeigen");pd.appendChild(pz);pd.appendChild(ps);pd.open=phAuf;pd.addEventListener("toggle",function(){phAuf=pd.open});ph.appendChild(pd)}
var fb=$("mxdl-fest-b"),n=0;fb.innerHTML="";if(C&&C.daten){L.forEach(function(g,i){var box=el("div","mxdl-sec"+(i===pi&&!C.fertig?" on":""));box.appendChild(el("b",null,g[1]));var k=0;g[2].forEach(function(f){var v=C.daten[f[0]];if(v&&f[2])v=String(v).split(/\s*,\s*/).map(function(x){return f[2][x]||x}).join(", ");if(v){n++;k++;var p=el("p");p.appendChild(el("small",null,f[1]));p.appendChild(document.createTextNode(v));box.appendChild(p)}});if(!k)box.appendChild(el("p","mxdl-leer","noch offen"));fb.appendChild(box)})}
$("mxdl-fest-n").textContent="("+n+")";$("mxdl-fest").style.display=has?"block":"none";
var d=(C&&C.daten)||{},sm=$("mxdl-sv"),tx="";if(has&&C.fest){var f=[];if(C.fest.t)f.push("Trigger");if(C.fest.a)f.push("Aspektwechsel");if(C.fest.g)f.push("Glaubenssatz");if(C.fest.v)f.push("Integration");if(C.fest.p)f.push("Aspekt-Profil");if(C.fest.gs)f.push(C.fest.gs+(C.fest.gs===1?" Glaubenssatz":" Glaubenssätze"));tx=f.length?"💾 Schon gespeichert: "+f.join(" · "):""}sm.textContent=tx;
var hb=$("mxdl-heil"),hl=[];if(d.staerke_vor&&d.staerke_nach)hl.push("Belastung: "+d.staerke_vor+" → "+d.staerke_nach+" von 10");if(d.annahme_vor&&d.annahme_nach)hl.push("Sicherheit in die Annahme: "+d.annahme_vor+" → "+d.annahme_nach+" %");if(d.glaub_staerke&&d.glaub_staerke_nach)hl.push("Glaube an den alten Satz: "+d.glaub_staerke+" → "+d.glaub_staerke_nach+" von 5");if(d.p_vor&&d.p_nach)hl.push("Er steuert mich: "+d.p_vor+" → "+d.p_nach+" von 10");if(C&&C.teil===3&&C.fest&&C.fest.gs)hl.push(C.fest.gs+" Glaubenssätze festgehalten");hb.textContent=(has&&C.fertig&&hl.length)?"🌿 "+hl.join(" · "):"";hb.style.display=hb.textContent?"block":"none";var at=$("mxdl-atem");if(at)at.style.display=(has&&C.fertig)?"block":"none";
listeZ();
try{chat.lastChild&&chat.lastChild.scrollIntoView({block:"nearest"})}catch(e){}}
function zeig(){var p=P(),b=p&&p.querySelector('.mxbo-sub button[data-s="eintragen"]');if(b)b.click()}
function start(tl,ob,un){if(busy)return;tl=LL[tl]?tl:1;T=tl;busy=true;C={id:"",msgs:[],vs:[],daten:{},teil:tl};render();$("mxdl-intro").style.display="none";$("mxdl-in").style.display="block";ax({do:"start",teil:tl,kd:KD?1:"",lauf:tl===1&&!KD?"":RUN,ober:ob||"",unter:un||"",asp:(tl===2&&I.asp)?I.asp:""},function(d){busy=false;C=d.cur;if(C&&C.lauf&&!KD)RUN=C.lauf;LIST=d.list;try{apply(d)}catch(e){}render();zeig()},function(){busy=false;C=null;render()})}
function senden(){if(busy||!C||!C.id)return;var t=$("mxdl-t"),v=t.value.trim();if(!v){return}busy=true;var vor=v;C.msgs.push({r:"u",t:v});t.value="";render();ax({do:"send",id:C.id,text:v},function(d){busy=false;C=d.cur;LIST=d.list;try{apply(d)}catch(e){}render()},function(){busy=false;C.msgs.pop();t.value=vor;render()})}
document.addEventListener("click",function(e){var t=e.target;if(!t||!t.closest)return;var p=P();if(!p)return;var b=t.closest("[data-dl]");if(!b||!p.contains(b))return;e.preventDefault();var a=b.getAttribute("data-dl");
if(a==="start"){start(parseInt(b.getAttribute("data-teil")||"1",10)||1)}
else if(a==="fneu"){if(busy)return;FORTX[b.getAttribute("data-id")]=1;start(T)}
else if(a==="gstart"){if(busy)return;if(C&&C.msgs&&C.msgs.length&&!C.fertig&&!confirm("Das aktuelle Gespräch bleibt im Protokoll, alles Bisherige ist schon gespeichert. Ein neues zu diesem Unterthema beginnen?"))return;start(3,b.getAttribute("data-ober"),b.getAttribute("data-unter"))}
else if(a==="weiter"){if(busy||!END)return;T=END.n;END=null;C=null;render();if(!document.querySelector("#mxdl-chat .mxdl-fort"))start(T)}
else if(a==="stationen"){if(window.mxbNav)window.mxbNav("raum=ddkomplett")}
else if(a==="teil"){if(busy)return;END=null;var tn=parseInt(b.getAttribute("data-teil")||"1",10)||1;if(tn===T&&C)return;T=tn;C=null;var of=inRun(tn);render();if(of){ax({do:"open",id:of.id},function(d){if(T!==tn)return;C=d.cur;LIST=d.list;render()})}}
else if(a==="neu"){if(busy)return;if(C&&C.msgs&&C.msgs.length&&!C.fertig&&!confirm("Der aktuelle Deep Dive bleibt im Protokoll, alles Bisherige ist schon gespeichert. Ein neues beginnen?"))return;END=null;if(C&&C.id)FORTX[C.id]=1;LIST.forEach(function(y){if(y.offen&&y.teil===T)FORTX[y.id]=1});C=null;if(!KD){RUN="";if(!solo())T=1}render();try{$("mxdl-intro").scrollIntoView({block:"nearest"})}catch(x){}}
else if(a==="senden"){senden()}
else if(a==="ende"){if(busy||!C||!C.id)return;busy=true;ax({do:"ende",id:C.id},function(d){busy=false;LIST=d.list;try{apply(d)}catch(e){}var wt=T,sol=solo(),kn=0;if(KD){KD.done[wt]=1;kn=kdNext(wt)}else if(sol)RUN="";else if(wt<3)kn=wt+1;C=null;END={c:d.cur||{},n:kn};render();try{var pp=P();pp&&pp.scrollIntoView({block:"start"})}catch(e){}},function(){busy=false;render()})}
else if(a==="goto"){var gm=document.querySelector('a.mxb-i[data-p="'+b.getAttribute("data-p")+'"]');if(gm)gm.click()}
else if(a==="chip"){var ta=$("mxdl-t");ta.value=(ta.value?ta.value+" ":"")+b.textContent;ta.focus()}
else if(a==="open"){ax({do:"open",id:b.getAttribute("data-id")},function(d){C=d.cur;LIST=d.list;render();zeig()})}
else if(a==="del"){if(confirm("Diesen Deep Dive aus dem Protokoll löschen? Was schon in deinen Bereichen gespeichert wurde, bleibt dort.")){ax({do:"del",id:b.getAttribute("data-id")},function(d){if(C&&C.id===b.getAttribute("data-id"))C=null;LIST=d.list;render()})}}
});
document.addEventListener("keydown",function(e){if(e.target&&e.target.id==="mxdl-t"&&e.key==="Enter"&&(e.ctrlKey||e.metaKey)){e.preventDefault();senden()}});
function boot(){(function(){var a=$("mxdl-lq"),b=$("mxdl-la"),c=$("mxdl-ls");if(a)a.addEventListener("input",function(){LQ=a.value.trim();LO={};LM={};listeZ()});if(b)b.addEventListener("change",function(){LA=parseInt(b.value,10)||0;LO={};LM={};listeZ()});if(c)c.addEventListener("change",function(){LS=c.value;LO={};LM={};listeZ()})})();
try{if(document.querySelector(".mxp-dd")&&window.innerWidth<=900){var f0=$("mxdl-fest");if(f0)f0.removeAttribute("open")}}catch(e){}
render();if(I.los&&!C&&T!==4&&!document.querySelector("#mxdl-chat .mxdl-fort"))start(T)}
window.mxdlRe=function(i){I=i;KD=i.kd||null;FORTX={};END=null;C=i.cur||null;LIST=i.list||[];F=i.form||null;T=(C&&C.teil)||i.teil||1;RUN=KD?KD.lauf:((C&&C.lauf)||"");busy=false;LQ="";LA=0;LS="";LO={};LM={};boot()};
boot();
})();</script>
JS;
	$fl = mxdk_felder(); $L = array(); $T = array();
	foreach ( mxdk_teile() as $tn => $tx ) { $T[ $tn ] = $tx[0] . ' · ' . $tx[1]; $L[ $tn ] = array(); foreach ( mxdk_sektionen( $tn ) as $k => $sk ) { $fs = array(); foreach ( $sk[1] as $f ) { $fs[] = array( $f, ( 'aspekt' === $f && 1 !== $tn ) ? '🎭 Aspekt' : $fl[ $f ][0], mxdk_auswahl( $f ) ? (object) mxdk_auswahl( $f ) : 0 ); } $L[ $tn ][] = array( $k, $sk[0], $fs ); } }
	$j = function ( $x ) { return wp_json_encode( $x, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE ); };
	$T[4] = 'Selbst eintragen · Die zwei Seiten';
	return str_replace( array( '__U__', '__N__', '__L__', '__T__', '__I__' ), array( $j( admin_url( 'admin-ajax.php' ) ), $j( wp_create_nonce( 'mxbo' ) ), $j( (object) $L ), $j( (object) $T ), $j( $init ) ), $js );
}
function mxdk_pane( $uid ) {
	$all = mxdk_laden( $uid ); $fo = function_exists( 'mxbn_vorschlaege' ) && function_exists( 'mxbn_profil_form' ); // Reiter 4: Formular mit Vorschlägen
	$dd = (int) ( $_GET['dd'] ?? 0 ); $dd = ( isset( mxdk_teile()[ $dd ] ) || ( 4 === $dd && $fo ) ) ? $dd : 0; // ?dd=2 öffnet gleich den Reiter Deep Dive 2, ?dd=4 das Formular
	$cid = mxdk_aktuell( $all, $dd ); $init = array( 'cur' => $cid ? mxdk_pub( $all[ $cid ] ) : null, 'list' => mxdk_liste( $all ), 'teil' => $dd ?: ( $cid ? mxdk_teil( $all[ $cid ] ) : 1 ) );
	if ( 4 === $dd ) { $init['cur'] = null; }
	$init['kd'] = ( ! empty( $GLOBALS['mxdk_komplett'] ) && function_exists( 'mxdkk_kd' ) ) ? mxdkk_kd( $uid ) : null; // Reihenfolge und Stand des kompletten Durchlaufs
	$init['cur'] = null; $init['los'] = ! empty( $GLOBALS['mxdk_los'] ) ? 1 : 0; // los: „Gespräch mit Alma beginnen“ wurde schon getippt, das Gespräch startet gleich // seit 1.737.0 fragt die Seite selbst: weitermachen oder neue Sitzung
	$init['asp'] = isset( $_GET['asp'] ) ? mb_substr( trim( sanitize_text_field( wp_unslash( $_GET['asp'] ) ) ), 0, 80 ) : ''; // aus Ego & Aspekte: mit diesem Aspekt in Deep Dive 2
	if ( '' !== $init['asp'] && 2 === $dd ) { $init['cur'] = null; } // dann nicht ein altes Gespräch fortsetzen, sondern die Startkarte zeigen
	$init['namen'] = array_map( function ( $x ) { return $x[1]; }, mxdk_teile() ); $init['namen'] = (object) $init['namen'];
	if ( $fo ) { $init['form'] = array( 'wegf' => mxbn_weg_felder(), 'vor' => mxbn_vorschlaege(), 'pf' => (object) mxbn_pf( $uid ) ); }
	$te = mxdk_teile(); if ( $init['kd'] ) { $te2 = array(); foreach ( $init['kd']['order'] as $tn ) { $te2[ $tn ] = $te[ $tn ]; } $te = $te2; }
	$tabs = '<div class="mxdl-tabs" role="tablist">'; $tz = 0; foreach ( $te as $tn => $tx ) { $tz++; $tabs .= '<button type="button" class="t' . (int) $tn . '" data-dl="teil" data-teil="' . (int) $tn . '"><small>Schritt ' . $tz . '</small><b>' . esc_html( $tx[4] ) . '</b></button>'; }
	if ( $init['kd'] ) { $tz = 0; $nc = ''; foreach ( array_keys( $te ) as $tn ) { $nc .= 'html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-tabs button.t' . (int) $tn . ' b::before{content:"' . ( ++$tz ) . ' "!important}'; } $tabs = '<style>' . $nc . '</style>' . $tabs; } // die Nummern folgen der gewählten Reihenfolge
	$por = ! empty( $GLOBALS['mxdk_portal'] ); $solo = $por && empty( $GLOBALS['mxdk_komplett'] ); // im Portal Deep Dive: Selbst eintragen steht im Menü links, dafür Aspektarbeit und Widerstände als Reiter
	if ( $fo && ! $por ) { $tabs .= '<button type="button" class="t4" data-dl="teil" data-teil="4"><small>Von Hand</small><b>Selbst eintragen</b></button>'; } $tabs = str_replace( 'class="mxdl-tabs"', 'class="mxdl-tabs' . ( $fo && ! $por ? ' v4' : '' ) . '"' . ( $solo ? ' data-solo="1" style="display:none!important"' : '' ), $tabs ) . '</div>';
	$sub = '<div class="mxbo-sub mxdl-sub"><button type="button" data-s="eintragen">💬 Gespräch</button><button type="button" data-s="protokoll">📜 Protokoll</button></div>';
	$tls = ''; foreach ( mxdk_teile() as $tn => $tx ) { $tls .= '<div class="mxdl-tl t' . (int) $tn . '"><div class="h"><small>Station ' . (int) ( $tn >= 5 ? $tn - 1 : $tn ) . ' · mit Alma</small><b>' . esc_html( $tx[1] ) . '</b></div><p>' . esc_html( $tx[2] ) . '</p><button type="button" class="mxdl-go" data-dl="start" data-teil="' . (int) $tn . '">' . esc_html( $tx[3] ) . '</button></div>'; }
	if ( $fo ) {
		$fl = mxbn_felder(); $asp = array_values( (array) mxbo_aspekte() ); foreach ( array_keys( mxbn_pf( $uid ) ) as $n ) { if ( ! in_array( $n, $asp, true ) ) { $asp[] = $n; } }
		$op = '<option value="">Aspekt wählen …</option>'; foreach ( $asp as $n ) { $op .= '<option value="' . esc_attr( $n ) . '">' . esc_html( $n ) . '</option>'; }
		$ff = ''; foreach ( array_keys( mxbn_weg_felder() ) as $k ) { $ff .= '<label class="mxdl-fl" for="mxdl-f-' . esc_attr( $k ) . '">' . esc_html( $fl[ $k ] ?? $k ) . '</label><textarea id="mxdl-f-' . esc_attr( $k ) . '" class="mxdl-fa" data-k="' . esc_attr( $k ) . '" rows="' . ( 'pol' === $k ? 1 : ( 'will' === $k ? 4 : 3 ) ) . '" maxlength="400"></textarea>'; }
		$tls .= '<div class="mxdl-tl t4"><div class="h"><small>Selbst eintragen</small><b>Die zwei Seiten eines Aspekts</b></div><div class="mxdl-fb">'
			. '<p class="mxdl-fi">Dein Ego nutzt jeden Aspekt, weil er ihm etwas bringt. Dabei tarnt er eine Angst. Sein Gegenpol ist seine Stärke. Zu jedem Aspekt gibt es Vorschläge, die du übernehmen und ändern kannst. Was du hier einträgst, kennt Alma in allen Stationen.</p>'
			. '<select id="mxdl-fs" class="mxdl-fsel" aria-label="Aspekt wählen">' . $op . '</select>'
			. '<div class="mxdl-fmz"><div><small>Die eine Seite</small><span id="mxdl-fm1">?</span></div><i>⇄</i><div class="pol"><small>Der Gegenpol</small><span id="mxdl-fm2">?</span></div></div>'
			. '<button type="button" class="mxdl-fv" id="mxdl-fv" style="display:none">💡 Vorschläge übernehmen</button>' . $ff
			. '<p class="mxdl-m" id="mxdl-fst" role="status"></p><button type="button" class="mxdl-go" id="mxdl-fok">Speichern</button></div></div>';
	}
	$chat = '<div class="mxbo-card">' . $tabs . '<div class="mxdl-kopf"><b id="mxdl-kt">🧭 Deep Dive mit Alma</b><button type="button" class="mxdl-go zw mxdl-sm" data-dl="neu">＋ Neu</button></div>'
		. '<div id="mxdl-intro"><p class="mxdl-alma">🦋 <b>Alma</b> führt dich durch das Gespräch. Du beginnst ganz frisch: Alma weiß nur, was du ihr hier erzählst.</p><p class="mxdl-lk" id="mxdl-lk" style="display:none">🔗 Diese Station gehört zu deinem kompletten Deep Dive. Was du in den anderen Stationen festgehalten hast, wird mitgenutzt, du musst nichts doppelt erzählen.</p><div class="mxdl-tls">' . $tls . '</div></div>'
		. '<div id="mxdl-ph"></div><div id="mxdl-chat"></div><div id="mxdl-vs"></div>'
		. '<p class="mxdl-m" id="mxdl-err" style="display:none;color:#b3261e;font-weight:700"></p><div id="mxdl-in" style="display:none"><textarea id="mxdl-t" rows="3" maxlength="600" placeholder="Deine Antwort …" aria-label="Deine Antwort"></textarea><button type="button" class="mxdl-go" data-dl="senden">Senden</button></div><p style="margin:10px 0 0"><button type="button" class="mxdl-go" id="mxdl-ende" data-dl="ende" style="display:none;width:100%">✅ Gespräch abschließen</button></p>'
		. '<p class="mxdl-heil" id="mxdl-heil"></p>'
		. '<p class="mxdl-atem" id="mxdl-atem">🌬️ Zum Ausklang: Atme drei Mal langsam und tief durch die Nase ein. Beim Ausatmen lass Schultern, Kiefer und Bauch sinken und die Anspannung los.</p>'
		. '<details class="mxdl-fest" id="mxdl-fest" style="display:none" open><summary>📌 Das ist festgehalten <span id="mxdl-fest-n"></span></summary><div id="mxdl-fest-b"></div></details>'
		. '<p class="mxdl-m" id="mxdl-sv"></p>'
		. '<p class="mxdl-hint" id="mxdl-auto">Wird automatisch gespeichert und steht im Protokoll.</p>'
		. '<div id="mxgk-box" style="display:none">' . mxgk_html( $uid ) . '</div></div>';
	$prot = '<div class="mxbo-card"><div class="mxdl-kopf"><b>📜 Meine Deep Dives</b></div>' . ( function_exists( 'mxdkk_archiv_html' ) ? mxdkk_archiv_html( $uid ) : '' ) . '<div class="mxdl-lf" id="mxdl-lf"><input type="search" id="mxdl-lq" placeholder="Deep Dive suchen: Wort oder Thema" aria-label="Deep Dive suchen"><select id="mxdl-la" aria-label="Nach Art filtern"><option value="0">Alle Arten</option><option value="1">1 · Trigger</option><option value="2">2 · Zwei Seiten</option><option value="3">3 · Glaubenssätze</option><option value="5">4 · Aspektarbeit</option><option value="6">5 · Widerstände</option></select><select id="mxdl-ls" aria-label="Nach Stand filtern"><option value="">Jeder Stand</option><option value="b">Begonnen</option><option value="f">Abgeschlossen</option><option value="n">Nur mit Angaben (ohne leere)</option></select></div><div id="mxdl-liste"></div></div>';
	return mxdk_css() . '<div class="mxbo-pane" data-t="durchlauf">' . $sub
		. '<div class="mxbo-sp" data-s="eintragen">' . $chat . '</div><div class="mxbo-sp" data-s="protokoll">' . $prot . '</div></div>' . ( function_exists( 'mxp_bud_balken' ) ? '<div class="mxdl-budx">' . mxp_bud_balken() . '</div>' : '' ) . mxdk_js( $init );
}
add_filter( 'mxbo_nav_extra', function ( $h, $uid = 0 ) { return mxdk_ok() ? $h . '<button type="button" data-t="durchlauf">🧭 Deep Dive</button>' : $h; }, 10, 2 );
add_filter( 'mxbo_panes_extra', function ( $h, $uid = 0 ) { return mxdk_ok() ? $h . mxdk_pane( (int) $uid ) : $h; }, 10, 2 );
