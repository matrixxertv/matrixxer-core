<?php
/**
 * Ruhepol: Körper-Fragen im Check (dein Körper als Messgerät), Hinweiszeilen unter den Fragen,
 * Situationen für die Übungs-Bibliothek und zusätzliche Übungen. Nur Daten.
 * Körper-Frage: array( Frage, Typ (e = eine Antwort, m = mehrere), Antworten, Hinweis, Punkte je Antwort, Tags je Antwort )
 * Punkte: je höher, desto mehr steht das System unter Strom. Daraus entsteht der Ruhepol-Wert (0 bis 100, hoch = ruhig).
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function mxsb_koerper_fragen() {
	return array(
		'ku_unruhe' => array( 'Wie oft bist du innerlich unruhig oder angespannt?', 'e',
			array( 'fast' => '😵‍💫 Fast die ganze Zeit', 'oft' => '😬 Mehrmals am Tag', 'manch' => '😕 Ab und zu', 'selten' => '🙂 Selten oder nie' ),
			'Innere Unruhe zeigt, dass dein Körper im Alarm-Modus festhängt.',
			array( 'fast' => 3, 'oft' => 2, 'manch' => 1, 'selten' => 0 ),
			array( 'fast' => array( 'alarm', 'unruhe' ), 'oft' => array( 'unruhe' ) ) ),
		'ku_atem' => array( 'Leg eine Hand auf die Brust und eine auf den Bauch. Was bewegt sich beim Atmen mehr?', 'e',
			array( 'brust' => '🫁 Die Brust', 'bauch' => '🧘 Der Bauch', 'unsicher' => '🤔 Ich bin nicht sicher' ),
			'Atmest du vor allem in die Brust, steht dein Körper eher unter Spannung. Der Bauch zeigt Ruhe.',
			array( 'brust' => 2, 'bauch' => 0, 'unsicher' => 1 ),
			array( 'brust' => array( 'atem' ) ) ),
		'ku_nacken' => array( 'Dreh den Kopf langsam nach links und rechts. Wie fühlt sich das an?', 'e',
			array( 'steif' => '🪨 Steif oder eingeschränkt', 'etwas' => '😣 Etwas angespannt', 'locker' => '🌀 Locker und leicht' ),
			'Im Nacken sammelt sich Anspannung zuerst.',
			array( 'steif' => 2, 'etwas' => 1, 'locker' => 0 ),
			array( 'steif' => array( 'verspannt' ), 'etwas' => array( 'verspannt' ) ) ),
		'ku_reiz' => array( 'Wie empfindlich bist du für Licht und Geräusche?', 'e',
			array( 'sehr' => '🔊 Sehr empfindlich', 'mittel' => '💡 Mittel', 'wenig' => '🙂 Ein wenig', 'gar' => '😌 Gar nicht' ),
			'Wer ständig auf Empfang ist, nimmt Reize stärker wahr.',
			array( 'sehr' => 3, 'mittel' => 2, 'wenig' => 1, 'gar' => 0 ),
			array( 'sehr' => array( 'reiz', 'alarm' ), 'mittel' => array( 'reiz' ) ) ),
		'ku_kitzel' => array( 'Wie kitzlig bist du?', 'e',
			array( 'sehr' => '🤣 Sehr', 'mittel' => '😆 Mittel', 'wenig' => '🙂 Ein wenig', 'gar' => '😐 Gar nicht' ),
			'Klingt verspielt, sagt aber etwas: Wer sehr kitzlig ist, dessen Körper steht oft in Habachtstellung.',
			array( 'sehr' => 2, 'mittel' => 1, 'wenig' => 0, 'gar' => 0 ),
			array() ),
		'ku_haltung' => array( 'Wie sitzt oder stehst du gerade?', 'e',
			array( 'zusammen' => '🪑 Stark zusammengesunken', 'etwas' => '🙃 Etwas eingesunken', 'aufrecht' => '🧘 Aufrecht und entspannt', 'anders' => '🔄 Anders' ),
			'Deine Haltung folgt deinem inneren Zustand.',
			array( 'zusammen' => 2, 'etwas' => 1, 'aufrecht' => 0, 'anders' => 0 ),
			array( 'zusammen' => array( 'erschoepft' ) ) ),
		'ku_muede' => array( 'Wie oft fühlst du dich müde oder ohne Energie?', 'e',
			array( 'taeglich' => '😴 Jeden Tag', 'meist' => '🥱 An den meisten Tagen', 'manch' => '😕 Ab und zu', 'selten' => '🙂 Selten' ),
			'Dauerstress kostet Kraft, auch wenn du wenig tust.',
			array( 'taeglich' => 3, 'meist' => 2, 'manch' => 1, 'selten' => 0 ),
			array( 'taeglich' => array( 'erschoepft' ), 'meist' => array( 'erschoepft' ) ) ),
		'ku_kopf' => array( 'Was fällt dir beim Denken gerade schwer?', 'm',
			array( 'nebel' => '🌫 Nebel im Kopf', 'fokus' => '🎯 Bei einer Sache bleiben', 'vergess' => '🧠 Dinge merken', 'entscheid' => '🔋 Entscheidungen treffen', 'antrieb' => '📉 In Gang kommen', 'keine' => '🌿 Nichts davon' ),
			'Unter Dauerdruck leiden Konzentration, Gedächtnis und Antrieb.',
			array( 'nebel' => 1, 'fokus' => 1, 'vergess' => 1, 'entscheid' => 1, 'antrieb' => 1, 'keine' => 0 ),
			array( 'entscheid' => array( 'blockiert' ), 'antrieb' => array( 'erschoepft' ), 'fokus' => array( 'ablenkung' ) ) ),
		'ku_zucken' => array( 'Wie oft zuckt oder zittert etwas in deinem Körper?', 'e',
			array( 'taeglich' => '💢 Jeden Tag', 'woche' => '🔁 Ein paar Mal pro Woche', 'manch' => '😐 Ab und zu', 'selten' => '😌 Selten oder nie' ),
			'Zucken zeigt aufgestaute Energie, die raus will.',
			array( 'taeglich' => 3, 'woche' => 2, 'manch' => 1, 'selten' => 0 ),
			array( 'taeglich' => array( 'alarm' ), 'woche' => array( 'unruhe' ) ) ),
	);
}

// Höchste Punktzahl je Körper-Frage (bei Mehrfachauswahl gedeckelt)
function mxsb_koerper_max() {
	return array( 'ku_unruhe' => 3, 'ku_atem' => 2, 'ku_nacken' => 2, 'ku_reiz' => 3, 'ku_kitzel' => 2, 'ku_haltung' => 2, 'ku_muede' => 3, 'ku_kopf' => 3, 'ku_zucken' => 3 );
}

// Hinweiszeile unter den übrigen Fragen des Checks
function mxsb_hinweise() {
	return array(
		'q1' => 'Wer seine Auslöser kennt, kann früher gegensteuern.',
		'q3' => 'Dein Körper meldet Stress oft früher als dein Kopf.',
		'q4' => 'Jede dieser Reaktionen ist ein Schutzversuch deines Systems.',
		'gedanken' => 'Gedanken halten den Alarm oft länger am Laufen als der Anlass selbst.',
		'q2' => 'Genau dorthin legen wir deine wichtigsten Übungen.',
		'bew' => 'So passen die Übungen zu deinem Körper.',
		'lim' => 'Unpassendes lassen wir weg.',
		'unt' => 'Manches geht zu zweit leichter.',
		'q5' => 'So wählen wir Übungen, die dort unauffällig gehen.',
		'q6' => 'Dein Plan hält sich an diese Zeit.',
		'ziel' => 'Darauf richten wir deinen Plan aus.',
	);
}

// Reihen der Übungs-Bibliothek: Schlüssel => array( Titel, Symbol, passender Tag aus dem Check (rückt die Reihe nach vorn) )
function mxsb_situationen() {
	return array(
		'sos' => array( 'Sofort runterkommen', '🆘', 'alarm' ),
		'schnell' => array( 'In einer Minute', '⏱', '' ),
		'atem' => array( 'Atmen', '🌬', 'atem' ),
		'kopf' => array( 'Gedankenkarussell stoppen', '🌀', 'gruebeln' ),
		'koerper' => array( 'Anspannung aus dem Körper lösen', '💆', 'verspannt' ),
		'schlaf' => array( 'Bereit für die Nacht', '🌙', 'schlaf' ),
		'wach' => array( 'Sanft wach werden', '🌅', '' ),
		'energie' => array( 'Energie holen', '⚡', 'erschoepft' ),
		'tisch' => array( 'Am Schreibtisch', '💻', 'zeitdruck' ),
		'leute' => array( 'Unter Leuten, unauffällig', '🚶', 'reiz' ),
		'gefuehl' => array( 'Gefühle halten', '💛', 'traurig' ),
		'starr' => array( 'Aus der Erstarrung zurück', '☀️', 'blockiert' ),
		'stark' => array( 'Belastbarkeit aufbauen', '🎯', '' ),
	);
}

// Zusätzliche Übungen (Format wie in der Bibliothek)
function mxsb_bib_koerper() {
	$n = function ( $t, $d, $m, $z, $tags, $s, $un, $g ) { return array( 'n', $t, $d, $m, $z, $tags, 1, $s, 'u', $un, array( 'g' => $g, 'bw' => 0 ) ); };
	$tz = array( 'm', 't', 'a' );
	return array(
		'n_pendeln' => $n( 'Pendeln: zwischen eng und weit', '2 Min.', 2, $tz, array( 'alarm', 'sorgen', 'herz', 'unruhe', 'traurig' ), array( 'Spür eine Stelle im Körper, die sich gerade eng oder schwer anfühlt.', 'Such dann eine Stelle, die sich neutral oder angenehm anfühlt, zum Beispiel Hände oder Füße.', 'Wandere mit der Aufmerksamkeit langsam hin und her, je 3 Atemzüge, 5-mal.', 'Bemerke, ob die enge Stelle etwas weicher geworden ist.' ), true, 'r' ),
		'n_augen_quer' => $n( 'Augen folgen dem Daumen: quer', '2 Min.', 2, $tz, array( 'alarm', 'gruebeln', 'kopf', 'unruhe', 'ablenkung' ), array( 'Streck einen Arm aus, Daumen nach oben, der Kopf bleibt still.', 'Führ den Daumen langsam von links nach rechts und zurück, nur die Augen folgen.', 'Mach 10 ruhige Bahnen und atme dabei lang aus.', 'Schließ die Augen kurz und spür nach.' ), true, 'r' ),
		'n_augen_kreuz' => $n( 'Augen folgen dem Daumen: liegende Acht', '2 Min.', 2, array( 'm', 't' ), array( 'blockiert', 'funktion', 'kopf', 'ablenkung' ), array( 'Streck einen Arm aus, Daumen nach oben, der Kopf bleibt still.', 'Mal mit dem Daumen langsam eine große liegende Acht in die Luft.', 'Folge nur mit den Augen, 5 Runden in jede Richtung.' ), true, 'a' ),
		'n_nahfern' => $n( 'Nah und fern schauen', '2 Min.', 2, array( 'm', 't' ), array( 'reiz', 'kopf', 'ablenkung', 'zeitdruck', 'viel' ), array( 'Halte einen Finger etwa 20 Zentimeter vor die Nase und schau ihn 5 Sekunden an.', 'Schau dann auf den fernsten Punkt, den du sehen kannst, 5 Sekunden.', 'Wechsle 10-mal. Die Augen entspannen, der Kopf wird weiter.' ), true, 'r' ),
		'n_weitblick' => $n( 'Weiter Blick', '2 Min.', 2, $tz, array( 'alarm', 'reiz', 'gruebeln', 'unruhe', 'zeitdruck' ), array( 'Schau geradeaus und lass den Blick weich werden.', 'Nimm wahr, was ganz links und ganz rechts am Rand zu sehen ist, ohne die Augen zu bewegen.', 'Bleib 1 bis 2 Minuten in diesem weiten Sehen und atme ruhig.' ), true, 'r' ),
		'n_beine_hoch' => $n( 'Beine hoch an die Wand', '2 Min.', 2, array( 't', 'a' ), array( 'schlaf', 'erschoepft', 'alarm', 'unruhe' ), array( 'Leg dich auf den Rücken, das Gesäß nah an der Wand, die Beine senkrecht nach oben.', 'Leg die Arme locker neben den Körper.', 'Bleib 2 Minuten so und atme länger aus als ein.' ), false, 'r' ),
		'n_hals' => $n( 'Halsseiten sanft ausstreichen', '2 Min.', 2, $tz, array( 'verspannt', 'kopf', 'alarm', 'zeitdruck' ), array( 'Leg die Fingerspitzen hinter die Ohren.', 'Streich mit ganz leichtem Druck seitlich am Hals nach unten bis zum Schlüsselbein.', 'Wiederhole das 10-mal auf jeder Seite, langsam und weich.' ), true, 'r' ),
		'n_bauchpumpe' => $n( 'Bauch weich pumpen', '2 Min.', 2, array( 'm', 't' ), array( 'magen', 'atem', 'blockiert', 'verspannt' ), array( 'Leg beide Hände auf den Bauch.', 'Atme aus und zieh den Bauch sanft ein, atme ein und lass ihn weich nach außen fallen.', 'Mach 20 ruhige Wiederholungen ohne Druck.' ), true, 'a' ),
		'n_haut' => $n( 'Die eigene Haut spüren', '2 Min.', 2, $tz, array( 'funktion', 'rueckzug', 'blockiert', 'traurig' ), array( 'Streich mit den Händen langsam über Arme, Schultern und Oberschenkel.', 'Spür Druck, Wärme und die Grenze deines Körpers.', 'Sag innerlich: Das bin ich, hier bin ich.' ), true, 'a' ),
		'n_frei_bewegen' => $n( 'Frei bewegen, wie es kommt', '2 Min.', 2, array( 'm', 't' ), array( 'blockiert', 'funktion', 'wut', 'traurig', 'erschoepft' ), array( 'Steh auf, gern mit Musik.', 'Beweg dich 2 Minuten so, wie dein Körper es gerade will: strecken, drehen, schwingen.', 'Es gibt kein Richtig. Bleib danach still stehen und spür nach.' ), false, 'a' ),
		'n_drehsitz' => $n( 'Drehen im Sitzen', '2 Min.', 2, $tz, array( 'verspannt', 'zeitdruck', 'kopf', 'viel' ), array( 'Setz dich aufrecht hin, beide Füße am Boden.', 'Dreh den Oberkörper beim Ausatmen langsam nach rechts, eine Hand an der Lehne.', 'Halte 3 Atemzüge, dann zur anderen Seite. 3-mal je Seite.' ), true, 'r' ),
		'n_30sek' => $n( '30 Sekunden Ruhe', '1 Min.', 1, $tz, array( 'alarm', 'wut', 'reizbar', 'zeitdruck', 'konflikt' ), array( 'Halt inne, wo du bist, und lass die Schultern fallen.', 'Atme durch die Nase ein und doppelt so lang durch den Mund aus, 4-mal.', 'Spür die Füße am Boden und mach erst dann weiter.' ), true, 'r' ),
		'n_wahl' => $n( 'Ich habe die Wahl', '1 Min.', 1, $tz, array( 'blockiert', 'funktion', 'erwartung', 'viel' ), array( 'Frag dich: Will ich gerade sitzen, stehen oder gehen?', 'Wähl eines und tu es bewusst.', 'Spür, dass du entschieden hast. Kleine Wahl, großes Signal an dein System.' ), true, 'a' ),
		'n_abschluss' => $n( 'Den Tag rund machen', '2 Min.', 2, array( 'a' ), array( 'schlaf', 'gruebeln', 'viel', 'unruhe' ), array( 'Leg beide Hände aufs Herz.', 'Nenn dir eine Sache, die heute gelungen ist, und eine, die du loslässt.', 'Atme 3-mal lang aus und sag innerlich: Für heute ist es genug.' ), true, 'r' ),
	);
}
