<?php
/**
 * Stress-Training: Lebensbereiche (Fragebogen, Auslöser, Wochenaufgaben), Wochen-Check-Fragen und Übungen für die Bereiche.
 * Übungs-Zusatzwerte (Index 10): b = Lebensbereich, bw = Bewegungsstufe (0 Sitzen/Atem, 1 sanft, 2 normal, 3 sportlich), ex = geht nicht bei Einschränkung (knie, ruecken, gelenke)
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

// Bereich => array( Name, Symbol, Farbe, Auslöser-Frage, Auslöser: Schlüssel => array( Text, Tags ) )
function mxsb_bereiche() {
	return array(
		'partner' => array( 'Partnerschaft', '💑', '#c43d84', 'Was belastet dich in deiner Partnerschaft?', array(
			'streit' => array( 'Streit und Konflikte', array( 'p_streit', 'konflikt' ) ), 'naehe' => array( 'Fehlende Nähe oder Gespräche', array( 'p_naehe', 'rueckzug' ) ), 'eifer' => array( 'Eifersucht und Unsicherheit', array( 'p_eifer', 'sorgen' ) ),
			'erwart' => array( 'Unterschiedliche Erwartungen', array( 'p_erwart', 'erwartung' ) ), 'aufgaben' => array( 'Aufgabenteilung, Haushalt, Kinder', array( 'p_aufgaben', 'viel' ) ), 'trennung' => array( 'Trennung, Verlust, Abschied', array( 'p_trennung', 'traurig' ) ) ) ),
		'beruf' => array( 'Beruf und Arbeit', '💼', '#2f6fd1', 'Was belastet dich im Beruf?', array(
			'zeit' => array( 'Zeitdruck und Termine', array( 'b_zeit', 'zeitdruck' ) ), 'viel' => array( 'Zu viele Aufgaben auf einmal', array( 'b_zeit', 'viel' ) ), 'kollegen' => array( 'Chef, Kollegen, Kritik', array( 'b_kollegen', 'konflikt' ) ),
			'ueber' => array( 'Überstunden, nicht abschalten können', array( 'b_ueberstunden', 'gruebeln' ) ), 'job' => array( 'Unsicherheit um den Job', array( 'b_job', 'sorgen' ) ), 'unter' => array( 'Unterforderung, wenig Sinn', array( 'b_unter', 'traurig' ) ) ) ),
		'familie' => array( 'Familie und Kinder', '👨‍👩‍👧', '#e8590c', 'Was belastet dich in der Familie?', array(
			'kinder' => array( 'Die Kinder und ihr Alltag', array( 'f_kinder', 'viel' ) ), 'pflege' => array( 'Pflege oder Sorge um Angehörige', array( 'f_pflege', 'erschoepft' ) ), 'eltern' => array( 'Eltern oder Schwiegereltern', array( 'f_eltern', 'konflikt' ) ),
			'streit' => array( 'Streit in der Familie', array( 'f_streit', 'konflikt' ) ), 'zeit' => array( 'Keine Zeit für mich', array( 'f_zeit', 'zeitdruck' ) ) ) ),
		'freunde' => array( 'Freunde und Soziales', '🤝', '#1a7f37', 'Was belastet dich bei Freunden und Kontakten?', array(
			'einsam' => array( 'Einsamkeit, wenig Kontakt', array( 'fr_einsam', 'rueckzug' ) ), 'konflikt' => array( 'Streit oder Enttäuschung', array( 'fr_konflikt', 'konflikt' ) ), 'absagen' => array( 'Ich sage zu oft Ja', array( 'fr_absagen', 'erwartung' ) ),
			'vergleich' => array( 'Ich vergleiche mich mit anderen', array( 's_vergleich', 'anspruch' ) ) ) ),
		'geld' => array( 'Geld und Finanzen', '💶', '#b8891c', 'Was belastet dich beim Thema Geld?', array(
			'sorge' => array( 'Schulden oder Geldsorgen', array( 'g_sorge', 'sorgen' ) ), 'unsicher' => array( 'Unsichere Einnahmen', array( 'g_sorge', 'sorgen' ) ), 'ueberblick' => array( 'Kein Überblick über meine Ausgaben', array( 'g_ueberblick', 'viel' ) ),
			'streit' => array( 'Streit ums Geld', array( 'g_streit', 'konflikt' ) ) ) ),
		'gesundheit' => array( 'Gesundheit und Körper', '🩺', '#d9480f', 'Was belastet dich bei Gesundheit und Körper?', array(
			'sorge' => array( 'Sorge um meine Gesundheit', array( 'ge_sorge', 'sorgen' ) ), 'schmerz' => array( 'Schmerzen oder Beschwerden', array( 'ge_schmerz', 'verspannt' ) ), 'schlaf' => array( 'Schlechter Schlaf', array( 'ge_schlaf', 'schlaf' ) ),
			'energie' => array( 'Wenig Energie', array( 'ge_energie', 'erschoepft' ) ), 'koerper' => array( 'Ich spüre meinen Körper kaum', array( 'ge_koerper', 'funktion' ) ) ) ),
		'haushalt' => array( 'Wohnen und Haushalt', '🏠', '#1f8fb5', 'Was belastet dich zuhause?', array(
			'viel' => array( 'Zu viel zu erledigen', array( 'h_viel', 'viel' ) ), 'ordnung' => array( 'Unordnung', array( 'h_ordnung', 'reiz' ) ), 'laut' => array( 'Lärm, wenig Ruhe', array( 'h_laut', 'reiz' ) ),
			'allein' => array( 'Ich mache alles allein', array( 'h_allein', 'erschoepft' ) ) ) ),
		'zukunft' => array( 'Zukunft und Sinn', '🧭', '#26307a', 'Was belastet dich bei Zukunft und Sinn?', array(
			'sinn' => array( 'Ich spüre wenig Sinn', array( 'z_sinn', 'funktion' ) ), 'angst' => array( 'Angst vor der Zukunft', array( 'z_angst', 'sorgen' ) ), 'entsch' => array( 'Eine große Entscheidung steht an', array( 'z_entsch', 'blockiert' ) ),
			'veraend' => array( 'Große Veränderungen', array( 'z_veraend', 'unruhe' ) ) ) ),
		'selbstwert' => array( 'Selbstwert', '🌟', '#7c4dff', 'Was belastet dich bei dir selbst?', array(
			'kritik' => array( 'Ich bin sehr streng mit mir', array( 's_kritik', 'anspruch' ) ), 'vergleich' => array( 'Ich vergleiche mich ständig', array( 's_vergleich', 'anspruch' ) ), 'perfekt' => array( 'Es muss perfekt sein', array( 's_perfekt', 'anspruch' ) ),
			'unsicher' => array( 'Ich bin unsicher, ob ich genüge', array( 's_unsicher', 'rueckzug' ) ), 'nein' => array( 'Ich kann schlecht Nein sagen', array( 's_nein', 'erwartung' ) ) ) ),
	);
}

// Wochenaufgabe je Bereich und Woche
function mxsb_aufgaben() {
	return array(
		'partner' => array( 'Beobachte, wann du in Streit gehst und was kurz davor passiert.', 'Nimm dir bei Anspannung eine Auszeit, bevor du antwortest.', 'Sag einmal klar, was du brauchst, mit einer Ich-Botschaft.', 'Plane eine feste Paar-Zeit und halte sie ein.' ),
		'beruf' => array( 'Merk dir, wann im Arbeitstag dein Stress steigt.', 'Leg eine feste Pause am Tag fest und halte sie ein.', 'Setz eine Grenze: ein klarer Feierabend oder eine feste Mail-Zeit.', 'Schreib auf, was dir im Beruf gut gelingt, und behalte es bei.' ),
		'familie' => array( 'Achte darauf, wann du in der Familie am schnellsten gereizt bist.', 'Nimm dir täglich 5 Minuten nur für dich, bevor es weitergeht.', 'Bitte einmal bewusst um Hilfe.', 'Führe ein kleines Ritual ein, das euch allen guttut.' ),
		'freunde' => array( 'Notiere, nach welchen Kontakten du dich gut oder schlecht fühlst.', 'Melde dich bei einem Menschen, der dir guttut.', 'Sag einmal freundlich ab, wenn dir etwas zu viel ist.', 'Plane einen festen Treff, auf den du dich freust.' ),
		'geld' => array( 'Schau dir an, wohin dein Geld geht, ohne dich zu bewerten.', 'Teile eine Geldsorge in kleine Schritte auf.', 'Erledige den kleinsten Schritt aus deiner Liste.', 'Lege dir einen festen Geld-Termin pro Woche fest.' ),
		'gesundheit' => array( 'Achte auf drei Körpersignale am Tag und benenne sie.', 'Gib deinem Körper eine feste, kleine Pflege-Zeit.', 'Schreib auf, was dich beschäftigt, und mach den kleinsten Schritt dazu.','Behalte die Gewohnheit bei, die dir am meisten hilft.' ),
		'haushalt' => array( 'Beobachte, was zuhause deinen Stress auslöst.', 'Räum täglich 5 Minuten auf, nicht mehr.', 'Streich eine Aufgabe, die nicht sein muss, oder gib sie ab.', 'Richte dir einen festen Ruheplatz zuhause ein.' ),
		'zukunft' => array( 'Schreib auf, was dir wirklich wichtig ist.', 'Mach einen kleinen Schritt in Richtung eines Wunsches.', 'Trenne Sorgen, die du lösen kannst, von denen, die du loslässt.', 'Formuliere dein Ziel für die nächsten 3 Monate in einem Satz.' ),
		'selbstwert' => array( 'Beobachte deine innere Stimme, ohne sie zu ändern.', 'Sprich einmal am Tag so mit dir, wie du mit einem Freund sprichst.', 'Schreib jeden Abend auf, was du heute geschafft hast.', 'Behalte deine Stärken-Liste griffbereit und lies sie, wenn es eng wird.' ),
	);
}

// Wochen-Check: fünf Fragen zur letzten Woche (0 = nie bis 4 = sehr oft)
function mxsb_pss() {
	return array( 'Wie oft hast du dich in der letzten Woche überfordert gefühlt?', 'Wie oft warst du innerlich angespannt oder unruhig?', 'Wie oft hattest du das Gefühl, Dinge nicht im Griff zu haben?', 'Wie oft warst du schnell gereizt?', 'Wie oft konntest du abends schlecht abschalten?' );
}
function mxsb_pss_stufen() { return array( 'nie', 'selten', 'manchmal', 'oft', 'sehr oft' ); }

function mxsb_e( $s, $t, $d, $min, $zeit, $tags, $w, $sch, $art = 'u', $un = true, $ex = array() ) { return array( $s, $t, $d, $min, $zeit, $tags, $w, $sch, $art, $un, $ex ); }

// Zusatzwerte für Übungen aus der ersten Bibliothek
function mxsb_zusatz() {
	return array(
		'pm_wand' => array( 'bw' => 2, 'ex' => array( 'gelenke' ) ), 'pm_marsch' => array( 'bw' => 1, 'ex' => array( 'knie' ) ), 'gehen' => array( 'bw' => 1 ), 'kalt' => array( 'bw' => 2 ),
		// mit = braucht einen zweiten Menschen: partner (nur mit Partner/in als Unterstützung) oder jemand (irgendeine unterstützende Person)
		'umarmung' => array( 'mit' => 'partner' ), 'zuhoeren' => array( 'mit' => 'partner' ), 'paar_atem' => array( 'mit' => 'partner' ), 'paarzeit' => array( 'mit' => 'partner' ), 'aufgaben' => array( 'mit' => 'partner' ), 'geld_gespraech' => array( 'mit' => 'partner' ),
		'fam_hilfe' => array( 'mit' => 'jemand' ), 'kontakt' => array( 'mit' => 'jemand' ), 'freund_melden' => array( 'mit' => 'jemand' ), 'freund_danke' => array( 'mit' => 'jemand' ), 'freund_gruppe' => array( 'mit' => 'jemand' ),
	);
}

// Neue Übungen: Lebensbereiche, Bewegung (sitzend bis sportlich)
function mxsb_bib_neu() {
	$tz = array( 'm', 't', 'a' ); $e = 'mxsb_e'; $b = array();
	// ---------------- Bewegung: sitzend, sanft, sportlich
	$b['pm_sitz_fuss'] = $e( 'k', 'Powermove im Sitzen: Füße trommeln', '30 Sek.', 0.5, array( 't' ), array( 'unruhe', 'wut', 'reizbar' ), 1, array( 'Setz dich und trommle 30 Sekunden schnell mit den Füßen auf den Boden.', 'Dann Füße flach hinstellen und 3 Atemzüge spüren.' ), 'pm', true, array( 'bw' => 0 ) );
	$b['pm_burpee'] = $e( 'k', 'Powermove: Burpees', '30 Sek.', 0.5, array( 't' ), array( 'wut', 'blockiert', 'erschoepft' ), 1, array( 'Geh in die Hocke, spring in den Liegestütz, zurück und hoch.', 'So viele wie möglich in 30 Sekunden, sauber und kontrolliert.', 'Danach 3 tiefe Atemzüge.' ), 'pm', false, array( 'bw' => 3, 'ex' => array( 'knie', 'ruecken', 'gelenke' ) ) );
	$b['pm_skater'] = $e( 'k', 'Powermove: Skater-Sprünge', '30 Sek.', 0.5, array( 't' ), array( 'unruhe', 'wut' ), 1, array( 'Spring seitlich von einem Bein auf das andere, wie beim Eisschnelllauf.', 'Schwing die Arme mit.', '30 Sekunden, dann ausatmen.' ), 'pm', false, array( 'bw' => 3, 'ex' => array( 'knie' ) ) );
	$b['sitz_dehnen'] = $e( 'k', 'Dehnen im Sitzen', '3 Min.', 3, $tz, array( 'verspannt', 'kopf', 'ge_schmerz' ), 1, array( 'Neig den Kopf zur Seite und halte 20 Sekunden.', 'Zieh einen Arm quer vor die Brust und halte 20 Sekunden, dann wechseln.', 'Roll den Rücken rund und richte dich langsam auf.' ), 'u', true, array( 'bw' => 0 ) );
	$b['dehnen'] = $e( 'k', 'Sanftes Dehnen', '5 Min.', 5, array( 'a', 'm' ), array( 'verspannt', 'schlaf', 'ge_schmerz', 'erschoepft' ), 1, array( 'Dehne Nacken, Schultern, Rücken und Hüfte nacheinander, je 30 Sekunden.', 'Atme in die Dehnung und geh nur so weit, dass es angenehm bleibt.' ), 'u', false, array( 'bw' => 1 ) );
	$b['yoga'] = $e( 'k', 'Sanfter Yoga-Fluss', '8 Min.', 8, array( 'a', 'm' ), array( 'unruhe', 'verspannt', 'gruebeln', 'schlaf' ), 2, array( 'Beginn im Vierfüßlerstand: Katze und Kuh, 8-mal im Atemrhythmus.', 'Geh dann in die Kindhaltung und bleib 10 Atemzüge.', 'Leg dich hin und lass los.' ), 'u', false, array( 'bw' => 1, 'ex' => array( 'gelenke' ) ) );
	$b['hiit'] = $e( 'k', 'Kurzes Intervall-Training', '5 Min.', 5, array( 't', 'a' ), array( 'wut', 'unruhe', 'blockiert', 'reizbar' ), 2, array( '30 Sekunden Vollgas (Kniebeugen, Hampelmänner oder Laufen auf der Stelle).', '30 Sekunden locker gehen. 5 Runden.', 'Danach 1 Minute ruhig atmen.' ), 'u', false, array( 'bw' => 3, 'ex' => array( 'knie', 'ruecken', 'gelenke' ) ) );
	$b['kraft'] = $e( 'k', 'Kraft-Training', '10 Min.', 10, array( 't', 'a' ), array( 'blockiert', 'erschoepft', 'anspruch', 'wut' ), 2, array( 'Wähle 3 Übungen (Kniebeugen, Liegestütze, Rudern oder Planke).', '3 Runden mit je 30 Sekunden Arbeit und 30 Sekunden Pause.', 'Dehn kurz und atme aus.' ), 'u', false, array( 'bw' => 3, 'ex' => array( 'ruecken', 'gelenke' ) ) );
	// ---------------- Partnerschaft
	$P = array( 'b' => 'partner' );
	$b['ich_bot'] = $e( 'e', 'Ich-Botschaft formulieren', '3 Min.', 3, array( 't', 'a' ), array( 'p_streit', 'p_erwart', 'konflikt', 'wut' ), 1, array( 'Beschreib, was passiert ist, ohne Vorwurf: „Wenn …“.', 'Sag, wie es dir damit geht: „Ich fühle mich …“.', 'Sag, was du brauchst: „Ich wünsche mir …“.' ), 'u', true, $P );
	$b['auszeit'] = $e( 'e', 'Auszeit bei Streit', '20 Min. Pause', 8, array( 't', 'a' ), array( 'p_streit', 'wut', 'reizbar', 'konflikt' ), 1, array( 'Sag ruhig: „Ich brauche kurz eine Pause und komme in 20 Minuten zurück.“', 'Geh weg, atme lang aus oder lauf eine Runde, ohne den Streit im Kopf zu wiederholen.', 'Komm zum vereinbarten Zeitpunkt zurück und sprich weiter.' ), 'u', false, $P );
	$b['umarmung'] = $e( 'e', 'Sechs-Sekunden-Umarmung', '1 Min.', 1, array( 'm', 'a' ), array( 'p_naehe', 'rueckzug', 'traurig' ), 1, array( 'Nimm deinen Partner oder deine Partnerin in die Arme.', 'Halte die Umarmung mindestens 6 Sekunden und atme dabei lang aus.', 'Spür, wie der Körper weicher wird.' ), 'u', false, $P );
	$b['zuhoeren'] = $e( 'e', 'Zuhören ohne Lösung', '10 Min.', 10, array( 'a', 't' ), array( 'p_naehe', 'p_streit', 'rueckzug' ), 2, array( 'Fragt euch gegenseitig: „Was beschäftigt dich gerade?“', 'Hör 5 Minuten nur zu, ohne zu unterbrechen oder zu raten.', 'Sag am Ende: „Danke, dass du es mir erzählt hast.“ Dann tauscht ihr.' ), 'u', false, $P );
	$b['wert_partner'] = $e( 'e', 'Drei Dinge, die ich an uns schätze', '3 Min.', 3, array( 'a' ), array( 'p_naehe', 'p_streit', 'p_eifer' ), 1, array( 'Schreib 3 Dinge auf, die du an deinem Partner oder deiner Partnerin schätzt.', 'Such eine aus und sag sie heute laut.' ), 'u', true, $P );
	$b['beduerfnis'] = $e( 'e', 'Mein Bedürfnis benennen', '3 Min.', 3, array( 'a', 't' ), array( 'p_erwart', 'p_naehe', 'erwartung' ), 1, array( 'Frag dich: Was brauche ich gerade wirklich (Nähe, Ruhe, Hilfe, Anerkennung)?', 'Formuliere es in einem Satz: „Ich brauche …“', 'Überlege, wann du es ansprichst.' ), 'u', true, $P );
	$b['paarzeit'] = $e( 'e', 'Paar-Zeit planen', '5 Min.', 5, array( 'a', 'm' ), array( 'p_naehe', 'p_aufgaben' ), 1, array( 'Such einen festen Termin pro Woche nur für euch (ohne Handy, ohne Kinder, ohne Thema Alltag).', 'Trag ihn in beide Kalender ein.', 'Überleg, was euch beiden guttut.' ), 'u', true, $P );
	$b['streit_nach'] = $e( 'e', 'Streit-Nachklang aufschreiben', '5 Min.', 5, array( 'a' ), array( 'p_streit', 'gruebeln', 'konflikt' ), 1, array( 'Schreib auf, was passiert ist, was du gefühlt hast und was dahinter dein Wunsch war.', 'Schreib einen Satz, den du beim nächsten Mal anders sagen willst.', 'Leg es weg und lass den Streit für heute los.' ), 'u', false, $P );
	$b['aufgaben'] = $e( 'm', 'Aufgaben fair aufteilen', '10 Min.', 10, array( 'a', 't' ), array( 'p_aufgaben', 'viel', 'p_erwart' ), 2, array( 'Schreib alle wiederkehrenden Aufgaben auf (Haushalt, Kinder, Organisation).', 'Markier, wer sie macht und was sich wie ungerecht anfühlt.', 'Schlag einen kleinen Tausch vor und besprich ihn in Ruhe.' ), 'u', false, $P );
	$b['eifer'] = $e( 'e', 'Eifersucht: Gefühl statt Geschichte', '5 Min.', 5, array( 'a', 't' ), array( 'p_eifer', 'sorgen', 'gruebeln' ), 1, array( 'Benenne das Gefühl: Angst, Unsicherheit, Verletzung?', 'Trenn Fakten von dem, was du dir ausmalst.', 'Frag dich: Was brauche ich jetzt, um mich sicher zu fühlen?' ), 'u', false, $P );
	$b['verlust'] = $e( 'e', 'Abschied: Platz für das Gefühl', '5 Min.', 5, array( 'a' ), array( 'p_trennung', 'traurig', 'rueckzug' ), 1, array( 'Setz dich ruhig hin und lass das Gefühl 3 Minuten da sein.', 'Leg die Hand auf die Brust und sag: „Das tut weh, und es darf sein.“', 'Schreib einen Satz auf, was dir gerade guttun würde.' ), 'u', false, $P );
	$b['paar_atem'] = $e( 'e', 'Gemeinsam atmen', '3 Min.', 3, array( 'a', 'm' ), array( 'p_streit', 'p_naehe', 'wut' ), 2, array( 'Setzt euch Rücken an Rücken oder gegenüber.', 'Atmet 3 Minuten gemeinsam, 4 Sekunden ein und 6 Sekunden aus.', 'Spürt, wie euer Rhythmus ruhiger wird.' ), 'u', false, $P );
	$b['bruecke'] = $e( 'e', 'Eine Brücke bauen', '5 Min.', 5, array( 'a', 't' ), array( 'p_streit', 'p_naehe', 'konflikt' ), 3, array( 'Mach nach einem Streit den ersten kleinen Schritt: eine Geste, ein Satz oder eine Berührung.', 'Sag zum Beispiel: „Mir ist unsere Verbindung wichtiger als recht zu haben.“' ), 'u', false, $P );
	// ---------------- Beruf
	$P = array( 'b' => 'beruf' );
	$b['mail_zeit'] = $e( 'm', 'Feste Mail-Zeiten', '5 Min.', 5, array( 'm', 't' ), array( 'b_zeit', 'b_ueberstunden', 'viel', 'reiz' ), 2, array( 'Leg 2 bis 3 feste Zeiten am Tag fest, zu denen du Mails und Chats liest.', 'Schließ außerhalb dieser Zeiten das Postfach.', 'Sag Kollegen kurz Bescheid, wann du erreichbar bist.' ), 'u', true, $P );
	$b['pausen_anker'] = $e( 'r', 'Stündlich kurz aufstehen', '1 Min.', 1, array( 't' ), array( 'b_zeit', 'zeitdruck', 'verspannt' ), 1, array( 'Stell dir jede Stunde einen Timer.', 'Steh auf, streck dich und trink einen Schluck.', 'Schau 20 Sekunden in die Ferne.' ), 'u', true, $P );
	$b['kollege'] = $e( 'm', 'Schwieriges Gespräch vorbereiten', '10 Min.', 10, array( 'a', 'm' ), array( 'b_kollegen', 'konflikt', 'erwartung' ), 3, array( 'Schreib auf, was du erreichen willst und wie ihr danach weiterarbeiten sollt.', 'Formuliere deinen Satz als Ich-Botschaft.', 'Übe ihn einmal laut und plane Zeit und Ort.' ), 'u', false, $P );
	$b['lob'] = $e( 'e', 'Erfolg des Tages notieren', '3 Min.', 3, array( 'a' ), array( 'b_unter', 'b_job', 'anspruch', 's_kritik' ), 1, array( 'Schreib 3 Dinge auf, die dir heute bei der Arbeit gelungen sind, auch kleine.', 'Lies sie dir laut vor.' ), 'u', true, $P );
	$b['job_plan'] = $e( 'm', 'Plan B für den Job', '10 Min.', 10, array( 'a' ), array( 'b_job', 'sorgen', 'gruebeln' ), 2, array( 'Schreib auf: Was ist das Schlimmste, was passieren kann?', 'Was würdest du dann tun? Notier 3 Schritte.', 'Leg den Zettel weg. Du hast einen Plan.' ), 'u', false, $P );
	$b['sinn_arbeit'] = $e( 'm', 'Was gefällt mir an meiner Arbeit?', '3 Min.', 3, array( 'a', 'm' ), array( 'b_unter', 'traurig', 'funktion' ), 1, array( 'Schreib 3 Dinge auf, die du an deiner Arbeit magst oder gelernt hast.', 'Überleg, was du daran gern mehr hättest.' ), 'u', true, $P );
	$b['feierabend'] = $e( 'r', 'Feierabend-Grenze', '3 Min.', 3, array( 'a', 't' ), array( 'b_ueberstunden', 'gruebeln', 'viel' ), 2, array( 'Leg eine feste Uhrzeit fest, zu der du aufhörst.', 'Schreib 3 Dinge für morgen auf und schließ alles.', 'Sag laut: „Für heute reicht es.“' ), 'u', true, $P );
	// ---------------- Familie und Kinder
	$P = array( 'b' => 'familie' );
	$b['kind_atem'] = $e( 'e', 'Atmen, bevor du reagierst', '1 Min.', 1, array( 'm', 't', 'a' ), array( 'f_kinder', 'f_streit', 'reizbar', 'wut' ), 1, array( 'Bevor du antwortest: einmal lang ausatmen.', 'Spür deine Füße am Boden.', 'Sag dann ruhig, was du sagen willst.' ), 'u', true, $P );
	$b['kind_pause'] = $e( 'r', 'Fünf Minuten nur für dich', '5 Min.', 5, array( 't', 'a' ), array( 'f_kinder', 'f_zeit', 'f_pflege', 'erschoepft' ), 1, array( 'Such dir 5 Minuten, in denen niemand etwas von dir will (Tür zu, Kopfhörer, Bad).', 'Setz dich, atme und tu nichts.', 'Komm zurück mit einem Atemzug.' ), 'u', true, $P );
	$b['fam_hilfe'] = $e( 'e', 'Um Hilfe bitten', '5 Min.', 5, array( 't', 'a' ), array( 'f_kinder', 'f_pflege', 'f_zeit', 'h_allein', 'viel' ), 2, array( 'Wähle eine konkrete Aufgabe, die jemand anderes übernehmen kann.', 'Frag direkt: „Kannst du bitte … übernehmen?“', 'Bedank dich danach.' ), 'u', true, $P );
	$b['pflege_kraft'] = $e( 'r', 'Kraft tanken als Pflegende', '10 Min.', 10, array( 'a', 'm' ), array( 'f_pflege', 'erschoepft', 'traurig' ), 1, array( 'Mach etwas nur für dich: Tee, Spaziergang, Musik oder ein Bad.', 'Sag dir: „Ich darf mich ausruhen, damit ich weiter da sein kann.“' ), 'u', false, $P );
	$b['eltern_grenze'] = $e( 's', 'Ein freundlicher Satz zur Grenze', '5 Min.', 5, array( 'a', 't' ), array( 'f_eltern', 'f_streit', 'konflikt', 'erwartung' ), 2, array( 'Überlege, wo du dir eine Grenze wünschst.', 'Formuliere sie freundlich: „Ich möchte … und brauche dafür …“', 'Sag den Satz heute oder übe ihn laut.' ), 'u', true, $P );
	$b['fam_ritual'] = $e( 'r', 'Gemeinsames Abend-Ritual', '10 Min.', 10, array( 'a' ), array( 'f_kinder', 'f_streit', 'f_zeit' ), 2, array( 'Such ein kleines Ritual für alle: Vorlesen, Dank-Runde oder gemeinsamer Tee.', 'Macht es heute 10 Minuten ohne Handy.' ), 'u', false, $P );
	// ---------------- Freunde
	$P = array( 'b' => 'freunde' );
	$b['freund_melden'] = $e( 'e', 'Bei jemandem melden, der dir guttut', '5 Min.', 5, array( 't', 'a' ), array( 'fr_einsam', 'rueckzug', 'traurig' ), 1, array( 'Denk an einen Menschen, mit dem du dich leicht fühlst.', 'Schick eine kurze Nachricht oder ruf an.' ), 'u', true, $P );
	$b['freund_absagen'] = $e( 's', 'Freundlich absagen', '5 Min.', 5, array( 't', 'a' ), array( 'fr_absagen', 'erwartung', 's_nein' ), 2, array( 'Such eine Einladung oder Bitte, die dir gerade zu viel ist.', 'Sag freundlich ab: „Danke für die Einladung, diesmal schaffe ich es nicht.“', 'Spür nach, wie es dir danach geht.' ), 'u', true, $P );
	$b['freund_klaeren'] = $e( 'e', 'Eine Enttäuschung klären', '10 Min.', 10, array( 'a' ), array( 'fr_konflikt', 'konflikt', 'wut' ), 3, array( 'Schreib auf, was dich getroffen hat und was du dir gewünscht hättest.', 'Formuliere eine kurze Nachricht in Ich-Form und sende sie, wenn du bereit bist.' ), 'u', false, $P );
	// ---------------- Geld
	$P = array( 'b' => 'geld' );
	$b['geld_check'] = $e( 'm', '10-Minuten-Geld-Check', '10 Min.', 10, array( 'a' ), array( 'g_ueberblick', 'g_sorge', 'viel' ), 1, array( 'Schau dir Kontostand und feste Kosten an, ohne dich zu bewerten.', 'Schreib die 3 größten Ausgaben auf.', 'Entscheide eine kleine Sache, die du ändern willst.' ), 'u', false, $P );
	$b['geld_schritte'] = $e( 'm', 'Geldsorge in Schritte teilen', '10 Min.', 10, array( 'a' ), array( 'g_sorge', 'sorgen', 'gruebeln' ), 2, array( 'Schreib die Geldsorge in einem Satz auf.', 'Teile sie in 3 kleine Schritte (anrufen, nachrechnen, Hilfe suchen).', 'Setz den ersten Schritt auf deine Liste für morgen.' ), 'u', false, $P );
	$b['geld_gespraech'] = $e( 'e', 'Ruhig über Geld sprechen', '10 Min.', 10, array( 'a' ), array( 'g_streit', 'konflikt' ), 3, array( 'Wähle einen ruhigen Zeitpunkt, nicht mitten im Streit.', 'Beginn mit dem, was euch verbindet: „Wir wollen beide …“', 'Einigt euch auf einen kleinen Schritt.' ), 'u', false, $P );
	// ---------------- Gesundheit
	$P = array( 'b' => 'gesundheit' );
	$b['koerper_dank'] = $e( 'e', 'Danke an deinen Körper', '3 Min.', 3, array( 'a', 'm' ), array( 'ge_sorge', 'ge_schmerz', 's_kritik' ), 1, array( 'Leg eine Hand auf die Stelle, die dich beschäftigt.', 'Sag innerlich: „Danke, dass du so viel für mich leistest.“', 'Atme 5-mal lang aus.' ), 'u', true, $P );
	$b['koerper_check'] = $e( 'e', 'Körper-Check-in', '2 Min.', 2, array( 'm', 't', 'a' ), array( 'ge_koerper', 'ge_sorge', 'funktion' ), 1, array( 'Schließ kurz die Augen und frag deinen Körper: Was brauchst du gerade?', 'Wasser, Bewegung, eine Pause oder Ruhe?', 'Gib ihm heute eines davon.' ), 'u', true, $P );
	$b['schmerz_atem'] = $e( 'k', 'Mit Beschwerden atmen', '5 Min.', 5, array( 'a', 't' ), array( 'ge_schmerz', 'verspannt', 'kopf' ), 1, array( 'Leg dich bequem hin oder setz dich.', 'Atme in die Stelle, als würdest du sie weich machen.', 'Bei jedem Ausatmen lass sie ein Stück sinken.' ), 'u', true, array( 'b' => 'gesundheit', 'bw' => 0 ) );
	$b['energie'] = $e( 'r', 'Energie-Check', '3 Min.', 3, array( 'm', 't' ), array( 'ge_energie', 'erschoepft' ), 1, array( 'Frag dich: Was hat mir heute Energie gegeben, was genommen?', 'Plan eine Kleinigkeit ein, die dir Energie gibt (Licht, Wasser, Bewegung, Pause).' ), 'u', true, $P );
	// ---------------- Wohnen und Haushalt
	$P = array( 'b' => 'haushalt' );
	$b['ordnung5'] = $e( 'r', 'Fünf-Minuten-Aufräumen', '5 Min.', 5, array( 't', 'a' ), array( 'h_ordnung', 'h_viel', 'reiz' ), 1, array( 'Stell dir einen Timer auf 5 Minuten.', 'Räum nur eine Ecke oder einen Tisch auf.', 'Hör auf, wenn der Timer klingelt, und freu dich über das Ergebnis.' ), 'u', false, $P );
	$b['haushalt_drei'] = $e( 'm', 'Haushalt auf drei Dinge kürzen', '5 Min.', 5, array( 'm' ), array( 'h_viel', 'h_allein', 'viel' ), 2, array( 'Schreib alles auf, was heute ansteht.', 'Streich oder verschieb alles außer 3 Dingen.', 'Gib eine Aufgabe ab, wenn es geht.' ), 'u', true, $P );
	$b['ruheplatz'] = $e( 'r', 'Dein Ruheplatz zuhause', '5 Min.', 5, array( 'a', 'm' ), array( 'h_laut', 'reiz', 'h_allein' ), 2, array( 'Such dir einen Platz, der nur für Ruhe da ist (Sessel, Ecke, Balkon).', 'Mach ihn gemütlich und lass Handy und Arbeit draußen.', 'Setz dich 5 Minuten hin und atme.' ), 'u', false, $P );
	// ---------------- Zukunft und Sinn
	$P = array( 'b' => 'zukunft' );
	$b['was_wichtig'] = $e( 'm', 'Was ist mir wichtig?', '5 Min.', 5, array( 'a', 'm' ), array( 'z_sinn', 'funktion', 'z_entsch' ), 1, array( 'Schreib 5 Dinge auf, die dir im Leben wichtig sind.', 'Markier die zwei wichtigsten.', 'Frag dich: Was davon hat heute Platz bekommen?' ), 'u', true, $P );
	$b['kleiner_schritt'] = $e( 'm', 'Ein kleiner Schritt zu einem Wunsch', '5 Min.', 5, array( 'a', 'm' ), array( 'z_sinn', 'z_veraend', 'z_entsch' ), 1, array( 'Wähle einen Wunsch, der dir wichtig ist.', 'Finde den kleinsten Schritt, den du in 5 Minuten schaffst.', 'Mach ihn heute.' ), 'u', true, $P );
	$b['best_case'] = $e( 'm', 'Das Beste, das passieren kann', '3 Min.', 3, array( 'a', 't' ), array( 'z_angst', 'sorgen', 'gruebeln' ), 1, array( 'Schreib auf, was das Schlimmste wäre, und was du dann tun würdest.', 'Schreib dann auf, was das Beste wäre, das passieren kann.', 'Wähle den Satz, der sich am wahrscheinlichsten anfühlt.' ), 'u', true, $P );
	$b['werte'] = $e( 'm', 'Werte-Kompass', '10 Min.', 10, array( 'a' ), array( 'z_entsch', 'z_sinn', 'z_veraend' ), 3, array( 'Schreib 3 Werte auf, die dir wichtig sind (zum Beispiel Freiheit, Nähe, Ruhe).', 'Prüf deine anstehende Entscheidung: Welche Option passt besser zu diesen Werten?', 'Notier deine vorläufige Wahl.' ), 'u', false, $P );
	// ---------------- Selbstwert
	$P = array( 'b' => 'selbstwert' );
	$b['staerken'] = $e( 'e', 'Stärken-Liste', '5 Min.', 5, array( 'a', 'm' ), array( 's_unsicher', 's_kritik', 's_perfekt' ), 1, array( 'Schreib 5 Dinge auf, die du gut kannst oder die andere an dir schätzen.', 'Frag dich: Welche zeigst du heute?', 'Bewahre die Liste auf und ergänze sie.' ), 'u', true, $P );
	$b['freund_stimme'] = $e( 'e', 'Wie zu einem Freund sprechen', '3 Min.', 3, array( 't', 'a' ), array( 's_kritik', 's_perfekt', 'anspruch' ), 1, array( 'Merk dir einen kritischen Gedanken über dich.', 'Frag: Was würde ich einem Freund in derselben Lage sagen?', 'Sag dir genau diesen Satz.' ), 'u', true, $P );
	$b['vergleich_stop'] = $e( 'm', 'Vergleich stoppen', '2 Min.', 2, array( 't', 'a' ), array( 's_vergleich', 'fr_einsam', 'anspruch' ), 1, array( 'Merk, wenn du dich vergleichst, und sag: „Vergleich.“', 'Frag dich: Was sehe ich bei anderen nicht?', 'Lenk die Aufmerksamkeit auf einen eigenen Schritt von heute.' ), 'u', true, $P );
	$b['kritiker'] = $e( 'm', 'Die innere Kritikerin beobachten', '3 Min.', 3, array( 'a', 't' ), array( 's_kritik', 's_perfekt', 'gruebeln' ), 1, array( 'Notier, was die innere Stimme gerade sagt.', 'Gib ihr einen Namen oder ein Bild, dann hörst du sie wie eine fremde Person.', 'Sag: „Danke, ich übernehme das jetzt.“' ), 'u', true, $P );
	$b['geschafft'] = $e( 'e', 'Heute habe ich geschafft', '3 Min.', 3, array( 'a' ), array( 's_perfekt', 's_unsicher', 'anspruch' ), 1, array( 'Schreib 3 Dinge auf, die du heute geschafft hast.', 'Würdige jedes einzeln mit einem Satz: „Das war gut.“' ), 'u', true, $P );
	$b['nein_ueben'] = $e( 's', 'Nein üben', '3 Min.', 3, array( 't', 'a' ), array( 's_nein', 'erwartung', 'fr_absagen' ), 2, array( 'Sag laut vor dem Spiegel: „Nein, das passt für mich gerade nicht.“', 'Wiederhole es dreimal ruhig und freundlich.', 'Nutz den Satz in einer kleinen Situation heute.' ), 'u', true, $P );
	return $b;
}

// ---------------------------------------------------------------------------
// Powermoves: konkrete Vorgaben je Bewegungslevel (1 sanft, 2 normal, 3 sportlich) und neue Powermoves
// ---------------------------------------------------------------------------
function mxsb_pm_vorgabe( $id, $bw ) {
	$v = array(
		'pm_kniebeuge' => array( 1 => '10 langsame Kniebeugen', 2 => '20 schnelle Kniebeugen', 3 => '30 schnelle Kniebeugen' ),
		'pm_hampel' => array( 2 => '30 Hampelmänner', 3 => '50 Hampelmänner' ),
		'pm_boxen' => array( 2 => '30 Sekunden kraftvoll boxen', 3 => '45 Sekunden schnell boxen' ),
		'pm_wand' => array( 2 => '10 Wand-Liegestütze', 3 => '20 Wand-Liegestütze' ),
		'pm_marsch' => array( 1 => '30 Sekunden Knie-Marsch', 2 => '40 Sekunden Knie hoch marschieren', 3 => '60 Sekunden Knie hoch marschieren' ),
		'pm_sitz_fuss' => '30 Sekunden schnell mit den Füßen trommeln',
		'pm_burpee' => array( 3 => '10 Burpees' ),
		'pm_skater' => array( 3 => '20 Skater-Sprünge' ),
		'pm_sitz_knie' => '30 Sekunden Knie schnell heben, im Sitzen',
		'pm_sitz_pump' => '30 Sekunden Arme schnell pumpen',
		'pm_sitz_kreuz' => '30 Sekunden Arme schnell kreuzen, im Sitzen',
		'pm_aufstehen' => array( 1 => '10 Mal schnell aufstehen und hinsetzen', 2 => '20 Mal schnell aufstehen und hinsetzen', 3 => '30 Mal aufstehen und hinsetzen' ),
		'pm_stepjack' => array( 1 => '30 Sekunden Step-Jacks', 2 => '40 Sekunden Step-Jacks', 3 => '60 Sekunden Step-Jacks' ),
		'pm_klatsch' => '30 Sekunden klatschen, oben und unten im Wechsel',
		'pm_kreuz_jack' => '30 Sekunden Arme kreuzen mit Fußwechsel',
		'pm_knie_hoch' => array( 2 => '30 Sekunden hohe Knie im Sprint', 3 => '45 Sekunden hohe Knie im Sprint' ),
		'pm_fersen' => array( 2 => '30 Sekunden Fersen zum Po', 3 => '45 Sekunden Fersen zum Po' ),
		'pm_seil' => array( 2 => '30 Sekunden Seilspringen ohne Seil', 3 => '45 Sekunden Seilspringen ohne Seil' ),
		'pm_tempohocke' => array( 2 => '15 schnelle Hocken', 3 => '25 schnelle Hocken' ),
		'pm_arme_kreuzen' => '30 Sekunden Arme schnell vor der Brust kreuzen',
		'pm_ausfall' => array( 2 => '10 Ausfallschritte, links und rechts im Wechsel', 3 => '20 Ausfallschritte im Wechsel' ),
		'pm_hocksprung' => array( 3 => '15 Hocksprünge' ),
		'pm_bergsteiger' => array( 3 => '30 Sekunden Bergsteiger, so schnell du kannst' ),
	);
	if ( ! isset( $v[ $id ] ) ) { return '30 Sekunden'; }
	if ( is_string( $v[ $id ] ) ) { return $v[ $id ]; }
	for ( $l = max( 1, (int) $bw ); $l >= 1; $l-- ) { if ( isset( $v[ $id ][ $l ] ) ) { return $v[ $id ][ $l ]; } }
	return (string) reset( $v[ $id ] );
}
function mxsb_pm_neu() {
	return array(
		'pm_sitz_knie' => array( 'k', 'Powermove im Sitzen: Knie schnell heben', '30 Sek.', 0.5, array( 't' ), array( 'unruhe', 'erschoepft', 'zeitdruck' ), 1, array( 'Setz dich aufrecht an die Stuhlkante.', 'Heb abwechselnd schnell die Knie, als würdest du sitzend sprinten, und pump die Arme mit.', '30 Sekunden, bis du leicht außer Atem bist.' ), 'pm', true, array( 'bw' => 0 ) ),
		'pm_sitz_pump' => array( 'k', 'Powermove im Sitzen: Arme schnell pumpen', '30 Sek.', 0.5, array( 't' ), array( 'wut', 'reizbar', 'unruhe' ), 1, array( 'Setz dich aufrecht hin, die Ellbogen sind gebeugt.', 'Pump die Arme 30 Sekunden schnell vor und zurück, wie beim Sprint.', 'Atme dabei mit, bis es leicht fordernd wird.' ), 'pm', true, array( 'bw' => 0 ) ),
		'pm_sitz_kreuz' => array( 'k', 'Powermove im Sitzen: Arme schnell kreuzen', '30 Sek.', 0.5, array( 't' ), array( 'blockiert', 'unruhe', 'erschoepft' ), 1, array( 'Setz dich aufrecht hin, Arme seitlich ausgestreckt.', 'Kreuze die Arme schnell vor der Brust und öffne sie wieder weit.', '30 Sekunden im flotten Tempo.' ), 'pm', true, array( 'bw' => 0 ) ),
		'pm_aufstehen' => array( 'k', 'Powermove: Vom Stuhl aufstehen und hinsetzen', '30 Sek.', 0.5, array( 't' ), array( 'erschoepft', 'blockiert', 'funktion' ), 1, array( 'Setz dich an die Stuhlkante, die Füße stehen fest.', 'Steh schnell auf und setz dich sofort wieder hin.', 'So viele wie möglich in 30 Sekunden.' ), 'pm', false, array( 'bw' => 1, 'ex' => array( 'knie' ) ) ),
		'pm_stepjack' => array( 'k', 'Powermove: Step-Jacks', '30 Sek.', 0.5, array( 't' ), array( 'unruhe', 'erschoepft', 'gruebeln' ), 1, array( 'Mach Hampelmänner ohne Sprung: tritt mit einem Bein zur Seite und heb die Arme über den Kopf.', 'Wechsle schnell die Seiten.', '30 Sekunden, bis du leicht außer Atem bist.' ), 'pm', false, array( 'bw' => 1 ) ),
		'pm_klatsch' => array( 'k', 'Powermove: Klatschen über dem Kopf und zu den Knien', '30 Sek.', 0.5, array( 't' ), array( 'unruhe', 'wut', 'blockiert' ), 1, array( 'Steh hüftbreit.', 'Klatsch über dem Kopf, dann tief unten bei den Knien, im schnellen Wechsel.', '30 Sekunden, der Rücken bleibt locker.' ), 'pm', false, array( 'bw' => 1, 'ex' => array( 'ruecken' ) ) ),
		'pm_kreuz_jack' => array( 'k', 'Powermove: Arme kreuzen mit Fußwechsel', '30 Sek.', 0.5, array( 't' ), array( 'unruhe', 'erschoepft', 'reizbar' ), 1, array( 'Steh aufrecht, Füße hüftbreit.', 'Kreuze die Arme schnell vor der Brust und wechsle dabei die Füße vor und zurück.', '30 Sekunden im flotten Tempo.' ), 'pm', false, array( 'bw' => 1 ) ),
		'pm_knie_hoch' => array( 'k', 'Powermove: Hohe Knie im Sprint', '30 Sek.', 0.5, array( 't' ), array( 'unruhe', 'wut', 'erschoepft' ), 2, array( 'Lauf 30 Sekunden schnell auf der Stelle.', 'Heb die Knie bis auf Hüfthöhe und pump die Arme mit.', 'Danach 3 ruhige Atemzüge.' ), 'pm', false, array( 'bw' => 2, 'ex' => array( 'knie', 'gelenke' ) ) ),
		'pm_fersen' => array( 'k', 'Powermove: Fersen zum Po', '30 Sek.', 0.5, array( 't' ), array( 'unruhe', 'gruebeln', 'erschoepft' ), 2, array( 'Lauf 30 Sekunden schnell auf der Stelle.', 'Zieh die Fersen abwechselnd zum Po und schwing die Arme mit.', 'Atme dabei gleichmäßig weiter.' ), 'pm', false, array( 'bw' => 2, 'ex' => array( 'knie' ) ) ),
		'pm_seil' => array( 'k', 'Powermove: Seilspringen ohne Seil', '30 Sek.', 0.5, array( 't' ), array( 'unruhe', 'wut', 'reizbar' ), 2, array( 'Hüpf 30 Sekunden leicht auf den Fußballen, als hättest du ein Seil.', 'Kreise die Handgelenke dazu.', 'Lande weich und atme gleichmäßig.' ), 'pm', false, array( 'bw' => 2, 'ex' => array( 'knie', 'gelenke' ) ) ),
		'pm_tempohocke' => array( 'k', 'Powermove: Tempo-Hocke', '30 Sek.', 0.5, array( 't' ), array( 'blockiert', 'erschoepft', 'wut' ), 2, array( 'Füße hüftbreit, Arme vor der Brust.', 'Geh schnell in die Hocke und steh kraftvoll wieder auf.', '30 Sekunden im zügigen Tempo.' ), 'pm', false, array( 'bw' => 2, 'ex' => array( 'knie', 'ruecken' ) ) ),
		'pm_arme_kreuzen' => array( 'k', 'Powermove: Arme kreuzen', '30 Sek.', 0.5, array( 't' ), array( 'unruhe', 'erschoepft', 'blockiert' ), 1, array( 'Steh aufrecht, Arme seitlich ausgestreckt.', 'Kreuze die Arme schnell vor der Brust und öffne sie wieder weit.', 'Atme dabei ruhig weiter und lass die Schultern locker.' ), 'pm', false, array( 'bw' => 1 ) ),
		'pm_ausfall' => array( 'k', 'Powermove: Ausfallschritte', '30 Sek.', 0.5, array( 't' ), array( 'blockiert', 'erschoepft', 'funktion' ), 2, array( 'Geh einen großen Schritt nach vorn und senk das hintere Knie Richtung Boden.', 'Drück dich zurück und wechsle das Bein.', 'Halte den Oberkörper aufrecht.' ), 'pm', false, array( 'bw' => 2, 'ex' => array( 'knie', 'gelenke' ) ) ),
		'pm_hocksprung' => array( 'k', 'Powermove: Hocksprünge', '30 Sek.', 0.5, array( 't' ), array( 'wut', 'reizbar', 'unruhe' ), 2, array( 'Geh in die tiefe Hocke.', 'Spring kraftvoll nach oben und lande weich.', 'Atme nach dem letzten Sprung dreimal tief aus.' ), 'pm', false, array( 'bw' => 3, 'ex' => array( 'knie', 'ruecken', 'gelenke' ) ) ),
		'pm_bergsteiger' => array( 'k', 'Powermove: Bergsteiger', '30 Sek.', 0.5, array( 't' ), array( 'wut', 'unruhe', 'erschoepft' ), 2, array( 'Geh in den Liegestütz, Hände unter den Schultern.', 'Zieh abwechselnd schnell die Knie zur Brust.', 'Halte den Rücken gerade.' ), 'pm', false, array( 'bw' => 3, 'ex' => array( 'gelenke' ) ) ),
	);
}

// ---------------------------------------------------------------------------
// Mehr Übungen für Bereiche mit kleiner Auswahl (Freunde, Geld, Haushalt, Zukunft, Gesundheit) und je eine für Beruf, Familie, Selbstwert
// ---------------------------------------------------------------------------
function mxsb_bib_bereiche2() {
	$e = 'mxsb_e'; $b = array();
	// ---------------- Freunde
	$P = array( 'b' => 'freunde' );
	$b['freund_danke'] = $e( 'e', 'Danke-Nachricht schicken', '3 Min.', 3, array( 't', 'a' ), array( 'fr_einsam', 'rueckzug', 'traurig' ), 1, array( 'Denk an einen Menschen, der dir in letzter Zeit etwas Gutes getan hat.', 'Schreib 2 Sätze: Was hast du geschätzt? Danke dafür.', 'Schick die Nachricht ab, ohne eine Antwort zu erwarten.' ), 'u', true, $P );
	$b['freund_gruppe'] = $e( 'e', 'Einen kleinen Treff planen', '5 Min.', 5, array( 'a', 'm' ), array( 'fr_einsam', 'rueckzug', 'traurig' ), 2, array( 'Such einen oder zwei Menschen, mit denen du gern Zeit verbringst.', 'Schlag etwas Kleines vor: Spaziergang, Kaffee oder ein Telefonat.', 'Nenn zwei mögliche Termine.' ), 'u', true, $P );
	$b['freund_energie'] = $e( 's', 'Energie-Check nach einem Treffen', '3 Min.', 3, array( 'a' ), array( 'fr_absagen', 'fr_konflikt', 'erwartung' ), 2, array( 'Frag dich nach einem Kontakt: Bin ich danach leichter oder schwerer?', 'Notier ein Wort dazu.', 'Überleg, wie viel Kontakt mit diesem Menschen dir guttut.' ), 'u', true, $P );
	$b['freund_scrollen'] = $e( 'm', 'Bewusst scrollen', '5 Min.', 5, array( 't', 'a' ), array( 's_vergleich', 'anspruch', 'rueckzug' ), 1, array( 'Öffne eine App und achte darauf, wie du dich beim Scrollen fühlst.', 'Wenn der Vergleich kommt, sag dir: „Das ist ein Ausschnitt, nicht das ganze Leben.“', 'Schließ die App nach 5 Minuten bewusst.' ), 'u', true, $P );
	// ---------------- Geld
	$P = array( 'b' => 'geld' );
	$b['geld_fix'] = $e( 'm', 'Feste Kosten auflisten', '10 Min.', 10, array( 'a' ), array( 'g_ueberblick', 'viel' ), 2, array( 'Schreib alle festen Kosten pro Monat auf (Miete, Verträge, Abos).', 'Markier, was dich am meisten drückt.', 'Setz einen Haken bei dem, was du schon im Blick hast.' ), 'u', false, $P );
	$b['geld_gefuehl'] = $e( 'e', 'Das Geldgefühl benennen', '3 Min.', 3, array( 'a', 'm' ), array( 'g_sorge', 'sorgen', 'gruebeln' ), 1, array( 'Frag dich: Was fühle ich, wenn ich an Geld denke (Angst, Scham, Druck, Ärger)?', 'Leg die Hand auf die Brust und sag: „Das darf da sein.“', 'Schreib ein Wort dazu.' ), 'u', true, $P );
	$b['geld_puffer'] = $e( 'm', 'Einen kleinen Puffer festlegen', '5 Min.', 5, array( 'a' ), array( 'g_sorge', 'sorgen' ), 3, array( 'Überleg: Welcher kleine Betrag würde dir Ruhe geben?', 'Leg fest, wie du ihn regelmäßig zur Seite legst, auch wenn es wenig ist.', 'Schreib die Zahl auf und häng sie sichtbar auf.' ), 'u', false, $P );
	$b['geld_wert'] = $e( 's', 'Was Geld für mich bedeutet', '5 Min.', 5, array( 'a' ), array( 'g_streit', 'konflikt', 'erwartung' ), 3, array( 'Schreib 3 Dinge auf, für die dir Geld wirklich wichtig ist.', 'Überleg: Welche Ausgabe passt dazu, welche nicht?', 'Wähle eine Ausgabe, die du heute bewusster entscheidest.' ), 'u', false, $P );
	// ---------------- Haushalt
	$P = array( 'b' => 'haushalt' );
	$b['haushalt_reset'] = $e( 'r', 'Zwei-Minuten-Reset', '2 Min.', 2, array( 'm', 'a' ), array( 'h_ordnung', 'h_viel', 'reiz' ), 1, array( 'Stell einen Timer auf 2 Minuten.', 'Bring 5 Dinge an ihren Platz.', 'Hör auf, wenn der Timer klingelt.' ), 'u', false, $P );
	$b['haushalt_laerm'] = $e( 'r', 'Ruheinsel gegen den Lärm', '3 Min.', 3, array( 't', 'a' ), array( 'h_laut', 'reiz', 'unruhe' ), 1, array( 'Setz Kopfhörer auf oder such den leisesten Ort in deiner Nähe.', 'Atme 6-mal lang aus und lass die Schultern sinken.', 'Spür, wie die Anspannung im Kopf nachlässt.' ), 'u', true, $P );
	$b['haushalt_abgeben'] = $e( 'm', 'Eine Aufgabe abgeben oder streichen', '5 Min.', 5, array( 'm', 'a' ), array( 'h_allein', 'h_viel', 'erschoepft' ), 2, array( 'Schreib 3 Aufgaben auf, die dich am meisten Kraft kosten.', 'Wähle eine: Kann sie jemand übernehmen, einfacher werden oder entfallen?', 'Mach heute den ersten Schritt dazu.' ), 'u', false, $P );
	$b['haushalt_woche'] = $e( 'm', 'Haushalt für die Woche verteilen', '10 Min.', 10, array( 'a' ), array( 'h_viel', 'h_allein', 'viel' ), 3, array( 'Schreib alle Aufgaben dieser Woche auf.', 'Verteil sie auf die Tage, höchstens 2 pro Tag.', 'Streich, was nicht sein muss.' ), 'u', false, $P );
	// ---------------- Zukunft und Sinn
	$P = array( 'b' => 'zukunft' );
	$b['zukunft_bild'] = $e( 'e', 'Ein ruhiges Zukunftsbild', '5 Min.', 5, array( 'a' ), array( 'z_angst', 'z_veraend', 'sorgen' ), 2, array( 'Schließ die Augen und stell dir einen ruhigen Tag in deinem Leben in einem Jahr vor.', 'Spür, wie sich das im Körper anfühlt.', 'Schreib ein Detail auf, das du heute schon einbauen kannst.' ), 'u', false, $P );
	$b['zukunft_wahl'] = $e( 'm', 'Zwei Wege vergleichen', '10 Min.', 10, array( 'a' ), array( 'z_entsch', 'blockiert' ), 2, array( 'Schreib die zwei Möglichkeiten nebeneinander.', 'Notier zu jeder: Was gewinne ich, was lasse ich los?', 'Frag dich: Bei welcher atme ich leichter?' ), 'u', false, $P );
	$b['zukunft_sinn'] = $e( 'e', 'Ein Moment, der sich sinnvoll anfühlte', '3 Min.', 3, array( 'a', 'm' ), array( 'z_sinn', 'funktion', 'traurig' ), 1, array( 'Erinner dich an einen Moment der letzten Wochen, in dem du dich lebendig gefühlt hast.', 'Was hast du da getan?', 'Plan eine Kleinigkeit davon für diese Woche.' ), 'u', true, $P );
	// ---------------- Gesundheit und Körper
	$P = array( 'b' => 'gesundheit' );
	$b['schlaf_licht'] = $e( 'r', 'Abendlicht dimmen', '3 Min.', 3, array( 'a' ), array( 'ge_schlaf', 'schlaf', 'unruhe' ), 1, array( 'Dimm eine Stunde vor dem Schlafen das Licht in deiner Wohnung.', 'Leg das Handy weg oder stell es auf Nachtmodus.', 'Spür, wie der Abend ruhiger wird.' ), 'u', false, $P );
	$b['koerper_bewegung'] = $e( 'k', 'Fünf Minuten Körper bewegen', '5 Min.', 5, array( 'm', 't' ), array( 'ge_energie', 'erschoepft', 'ge_schmerz' ), 1, array( 'Such dir leichte Bewegung, die dir gefällt: gehen, dehnen oder tanzen.', 'Beweg dich 5 Minuten ohne Leistungsdruck.', 'Spür danach, wie sich dein Körper anfühlt.' ), 'u', false, array( 'b' => 'gesundheit', 'bw' => 1 ) );
	$b['tageslicht'] = $e( 'r', 'Tageslicht tanken', '5 Min.', 5, array( 'm', 't' ), array( 'ge_energie', 'erschoepft', 'ge_schlaf' ), 1, array( 'Geh vor die Tür oder ans offene Fenster, ohne Handy.', 'Schau ins Helle (nicht direkt in die Sonne) und atme ruhig.', 'Bleib 5 Minuten.' ), 'u', false, $P );
	$b['koerper_signale'] = $e( 'm', 'Drei Körpersignale benennen', '3 Min.', 3, array( 't', 'a' ), array( 'ge_sorge', 'ge_schmerz', 'ge_koerper' ), 2, array( 'Spür kurz nach: Wo ist es eng, warm, schwer oder leicht?', 'Benenne drei Signale mit je einem Wort.', 'Frag dich: Was würde jedes davon brauchen?' ), 'u', true, $P );
	// ---------------- je eine für Beruf, Familie, Selbstwert
	$b['beruf_atem3'] = $e( 'r', 'Vor dem Termin: drei ruhige Atemzüge', '1 Min.', 1, array( 't' ), array( 'b_zeit', 'b_kollegen', 'zeitdruck', 'konflikt' ), 1, array( 'Bevor ein Gespräch oder Termin beginnt: Füße flach auf den Boden.', 'Atme dreimal lang aus.', 'Sag dir: „Ich bin vorbereitet genug.“' ), 'u', true, array( 'b' => 'beruf' ) );
	$b['fam_satz'] = $e( 's', 'Ein Satz für hitzige Momente', '2 Min.', 2, array( 't', 'a' ), array( 'f_streit', 'f_kinder', 'konflikt', 'wut' ), 2, array( 'Such dir einen kurzen Satz für heiße Momente, zum Beispiel: „Ich atme kurz und bin gleich bei dir.“', 'Sag ihn heute einmal laut.', 'Merk, wie er dir Zeit gibt.' ), 'u', true, array( 'b' => 'familie' ) );
	$b['selbst_mut'] = $e( 'e', 'Ein mutiger kleiner Schritt', '5 Min.', 5, array( 't' ), array( 's_unsicher', 's_nein', 's_perfekt' ), 2, array( 'Wähle etwas, das du dich sonst nicht traust (eine Frage stellen, eine Meinung sagen).', 'Mach es heute in klein.', 'Würdige danach, dass du es getan hast.' ), 'u', true, array( 'b' => 'selbstwert' ) );
	return $b;
}

// Wochenaufgaben nach gewähltem Auslöser: Bereich => Auslöser => array( Woche 1 bis 4 ), null = Standardaufgabe des Bereichs (mxsb_aufgaben)
function mxsb_aufgaben_ausloeser() {
	return array(
		'partner' => array(
			'streit' => array( null, null, null, 'Such den Satz oder die Geste, die nach einem Streit am besten wirkt, und nutze sie bewusst.' ),
			'naehe' => array( 'Beobachte, wann du dich deinem Partner oder deiner Partnerin nah oder fern fühlst.', 'Such dir einen kleinen Moment am Tag, in dem du bewusst Nähe zeigst (Umarmung, Blick, Wort).', 'Sag einmal klar, was du dir an Nähe wünschst, mit einer Ich-Botschaft.', null ),
			'eifer' => array( 'Beobachte, wann die Unsicherheit kommt und was kurz davor passiert.', 'Benenne das Gefühl, bevor du reagierst: Angst, Unsicherheit oder Verletzung?', 'Sag einmal ruhig, was dich unsicher macht und was dir helfen würde.', 'Schreib auf, woran du merkst, dass ihr verbunden seid, und lies es bei Unsicherheit.' ),
			'erwart' => array( 'Schreib auf, was du in der Beziehung erwartest und was die andere Seite vermutlich erwartet.', 'Frag einmal nach, was die andere Seite wirklich braucht, ohne zu bewerten.', 'Sag einmal klar, was du dir wünschst, statt es zu erwarten.', 'Einigt euch auf eine kleine Abmachung und haltet sie diese Woche ein.' ),
			'aufgaben' => array( 'Schreib auf, wer im Alltag was übernimmt und was sich unfair anfühlt.', 'Bitte einmal um Entlastung, ruhig und konkret.', 'Tauscht eine Aufgabe und probiert es eine Woche.', 'Plant einen festen Termin, an dem ihr die Aufteilung kurz überprüft.' ),
			'trennung' => array( 'Gib dem Gefühl jeden Tag ein paar Minuten Raum, ohne es zu bewerten.', 'Such dir einen Ort oder eine Handlung, die dir in schweren Momenten Halt gibt.', 'Tu einmal etwas Gutes für dich, das nur dir gehört.', 'Schreib auf, was dir in dieser Zeit geholfen hat, und behalte es bei.' ),
		),
		'beruf' => array(
			'zeit' => array( null, null, 'Plane jeden Morgen die 3 wichtigsten Punkte und schütze dafür feste Zeit.', null ),
			'viel' => array( 'Schreib einmal täglich auf, was alles an dir hängt, und markier das Wichtigste.', null, 'Gib eine Aufgabe ab oder schieb sie bewusst auf.', null ),
			'kollegen' => array( 'Beobachte, in welchen Situationen du dich angegriffen oder bewertet fühlst.', null, 'Sprich eine Sache an, die dich stört, als Ich-Botschaft.', null ),
			'ueber' => array( 'Beobachte, was dich nach Feierabend gedanklich in der Arbeit hält.', null, null, null ),
			'job' => array( 'Schreib auf, was du im schlimmsten Fall tun würdest, und lass es dann los.', null, 'Mach einen kleinen Schritt für deine Absicherung (Kontakt, Bewerbung, Weiterbildung).', null ),
			'unter' => array( 'Merk dir, wann dir die Arbeit Freude oder Sinn gibt.', null, 'Such dir eine Aufgabe, die dich fordert, oder bitte um eine.', null ),
		),
		'familie' => array(
			'pflege' => array( 'Achte darauf, wann dir die Sorge um andere am schwersten fällt.', null, 'Gib eine Aufgabe ab oder such dir eine Entlastung.', 'Plane einen festen Auszeit-Moment pro Woche und halte ihn ein.' ),
			'eltern' => array( 'Achte darauf, bei welchen Sätzen oder Themen du dich schnell verspannst.', null, 'Sag einmal freundlich, wo deine Grenze liegt.', 'Behalte die Grenze bei, auch wenn es sich ungewohnt anfühlt.' ),
			'streit' => array( 'Beobachte, womit Streit in der Familie meist anfängt.', null, 'Sag einmal ruhig, was du brauchst, mit einer Ich-Botschaft.', 'Einigt euch auf ein kleines Ritual, das nach Streit hilft.' ),
			'zeit' => array( 'Schau, wann am Tag du eigentlich Zeit für dich hättest.', null, 'Schütze eine feste Zeit pro Tag für dich und sag es den anderen.', null ),
		),
		'freunde' => array(
			'einsam' => array( null, null, 'Lad einen Menschen zu etwas Kleinem ein.', null ),
			'konflikt' => array( 'Beobachte, welche Enttäuschung dich gerade am meisten beschäftigt.', 'Schreib auf, was du dir gewünscht hättest.', 'Sprich es in einer kurzen Nachricht an, in Ich-Form.', 'Entscheide, welchen Kontakt du pflegen willst, und plane etwas Kleines.' ),
			'absagen' => array( null, 'Spür vor jedem Ja kurz nach, ob du wirklich willst.', null, null ),
			'vergleich' => array( 'Merk, wann du dich vergleichst und wo (App, Treffen, Gespräch).', 'Reduziere diese Woche eine Vergleichsquelle, zum Beispiel mit einer App-Pause.', 'Schreib täglich eine eigene Stärke auf, die nichts mit anderen zu tun hat.', null ),
		),
		'geld' => array(
			'unsicher' => array( 'Schau dir an, welche Einnahmen und Ausgaben fest sind und welche schwanken.', null, 'Leg einen kleinen Puffer fest, auch wenn er klein ist.', null ),
			'streit' => array( 'Beobachte, wann Geld bei euch zum Streitthema wird.', 'Wählt einen ruhigen Zeitpunkt für ein Gespräch über Geld.', 'Einigt euch auf einen kleinen Schritt.', 'Legt einen festen Geld-Termin fest, an dem keine Vorwürfe erlaubt sind.' ),
		),
		'gesundheit' => array(
			'sorge' => array( null, null, 'Trenne Sorgen, die du beeinflussen kannst, von denen, die du loslässt.', null ),
			'schmerz' => array( 'Beobachte, wann Beschwerden stärker oder schwächer sind, ohne zu bewerten.', null, 'Probier eine Entlastung aus (Dehnen, Wärme, kurze Pause) und achte auf die Wirkung.', null ),
			'schlaf' => array( 'Notiere, wann du abends müde wirst und was dich wach hält.', 'Führe ein festes Abendritual ein.', 'Halte eine Woche lang feste Schlafenszeiten ein.', null ),
			'energie' => array( 'Beobachte, wann dein Energielevel hoch und wann niedrig ist.', 'Plane täglich eine kleine Energiequelle ein (Licht, Wasser, Bewegung).', null, null ),
			'koerper' => array( 'Frag dich dreimal am Tag: Was fühle ich gerade in meinem Körper?', null, 'Gib deinem Körper einmal etwas, wonach er verlangt (Pause, Wärme, Bewegung).', null ),
		),
		'haushalt' => array(
			'laut' => array( 'Achte darauf, wann der Lärm oder die Unruhe am stärksten ist.', 'Schaff dir täglich einen ruhigen Moment (Kopfhörer, ruhiger Raum).', null, null ),
			'allein' => array( null, null, 'Gib eine Aufgabe ab oder lass sie bewusst weg.', null ),
		),
		'zukunft' => array(
			'angst' => array( 'Schreib auf, wovor du genau Angst hast, in einem Satz.', null, null, null ),
			'entsch' => array( 'Schreib auf, was für und was gegen jede Möglichkeit spricht.', 'Frag dein Bauchgefühl und einen Menschen, dem du vertraust, ohne schon zu entscheiden.', 'Triff eine kleine Vorentscheidung und spür nach, wie sie sich anfühlt.', 'Entscheide oder leg einen festen Termin dafür fest.' ),
			'veraend' => array( 'Schreib auf, was bei dir gleich bleibt, obwohl sich so viel ändert.', null, null, null ),
		),
		'selbstwert' => array(
			'vergleich' => array( 'Merk, wann du dich vergleichst, und sag leise „Vergleich“.', null, null, null ),
			'perfekt' => array( null, 'Lass etwas bewusst „gut genug“ sein.', null, null ),
			'nein' => array( null, 'Übe das Nein einmal in einer kleinen Situation.', 'Sag einmal Nein zu etwas, das dich Kraft kostet.', null ),
		),
	);
}
// Wochenaufgabe für einen Bereich: bei mehreren gewählten Auslösern wechselt sie von Woche zu Woche, sonst gilt die Standardaufgabe
function mxsb_aufgabe( $bereich, $woche, $ausloeser ) {
	$std = mxsb_aufgaben(); $tab = mxsb_aufgaben_ausloeser(); $woche = max( 1, min( 4, (int) $woche ) ); $a = array_values( array_filter( (array) $ausloeser, function ( $k ) use ( $bereich ) { return isset( mxsb_bereiche()[ $bereich ][4][ $k ] ); } ) );
	if ( $a ) { $k = $a[ ( $woche - 1 ) % count( $a ) ]; $t = $tab[ $bereich ][ $k ][ $woche - 1 ] ?? null; if ( is_string( $t ) && '' !== $t ) { return $t; } }
	return (string) ( $std[ $bereich ][ $woche - 1 ] ?? '' );
}
