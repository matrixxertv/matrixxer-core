<?php
/* Matrixxer Core – Daten: Grundkurs in Wandel mit Alma (Vorlage: Bewusstseins- und Persönlichkeitstraining, Mentor Portal Edition).
   Inhalt 1:1 aus dem PDF. Aufbau: Seiten mit Blöcken.
   Blöcke: array('h', Text) Überschrift · array('p', Text) Absatz · array('ul', Liste) · array('ex', Titel, Schritte) Übung mit nummerierten Schritten
           array('pr', Liste) KI-Prompts · array('q', Text) hervorgehobener Satz · array('tab', Kopf, Zeilen) Tabelle */
if ( ! defined( 'ABSPATH' ) ) { exit; }

return array(

// ---------------------------------------------------------------------------
'einfuehrung' => array(
	'titel' => 'Einführung & Gesamtkonzept', 'icon' => '📘',
	'unter' => 'Bewusstseins- und Persönlichkeitstraining · Mentor Portal Edition',
	'bl' => array(
		array( 'q', '„Du bist Schöpfer Deiner eigenen Realität.“' ),
		array( 'p', 'Mit Fokus auf angewandte Bewusstseinsforschung, Gefühlsarbeit und Aspekte-Lehre. Basierend auf der Lehre von Jonathan Dilas & Nicki (Matrixxer).' ),
		array( 'p', 'Dieses Training ist für Menschen gedacht, die unbewusste Prägungen, emotionale Muster, Bewertungen und Blockaden erkennen, integrieren und ihre eigene Schöpferkraft freisetzen wollen. Zentrale Aussage: „Du bist Schöpfer Deiner eigenen Realität.“' ),
		array( 'p', 'Der Kurs verbindet angewandte Bewusstseinsforschung mit praktischer Gefühlsarbeit. Theorie wird bewusst kurz gehalten – der Schwerpunkt liegt auf Übungen, die direkt im Alltag anwendbar sind. Die KI-Begleitung unterstützt dich während der Übungen mit beobachtenden Fragen.' ),
		array( 'h', 'Aufbau des Kurses' ),
		array( 'ul', array(
			'Teil I – Grundkurs (Module 1–8): Grundlagen des Fühlens, Widerstände, Schöpferbewusstsein, Angst, Beziehungen, Fülle, Intuition und Gesundheit.',
			'Teil II – Alltags-Werkzeuge: Kurze, sofort anwendbare Methoden (1–5 Minuten).',
			'Teil III – Aspekte-Modul: Die Aspekte-Lehre nach Jonathan Dilas / Matrixxer. Ego als Hybrid aus 12 Persönlichkeitsaspekten, Beobachter/Schauspieler/Pirscher, bewusste Steuerung.',
		) ),
		array( 'p', 'Im Basecamp findest du die abgesteckte Version. Im Mentor Portal liegt die volle Tiefe: detaillierte Schritt-für-Schritt-Übungen, Vorlagen, aspekt-spezifische Prompts und Vertiefungen.' ),
	),
),

// ---------------------------------------------------------------------------
// Teil I: acht Module (Seiten m1 bis m8)
'm1' => array( 'titel' => 'Modul 1 – Zurück zum Fühlen', 'kurz' => 'Zurück zum Fühlen', 'icon' => '🌊', 'teil' => 1,
	'unter' => 'Lerne wieder zu fühlen, was wirklich da ist – statt nur zu denken.',
	'theorie' => array( 'Warum viele nicht fühlen können', 'Unterschied: Gefühl – Emotion – Denken', 'Der Körper als Zugang' ),
	'ex' => array(
		array( 'Übung 1: Den Körper bewusst spüren', array( 'Setz oder leg dich bequem hin und schließe die Augen.', 'Atme 3–5 Mal bewusst ein und aus.', 'Richte deine Aufmerksamkeit langsam von den Füßen nach oben.', 'Spüre jeden Körperteil, ohne etwas zu verändern.', 'Bleib 2–3 Minuten bei dem Bereich, der sich am deutlichsten meldet.', 'Öffne die Augen und notiere, was du gespürt hast.' ) ),
		array( 'Übung 2: Ein Gefühl zulassen (ohne zu analysieren)', array( 'Denk an eine aktuelle Situation, die dich bewegt.', 'Frag dich: „Was fühle ich gerade wirklich?“', 'Benenne das Gefühl nur grob (z. B. Enge, Wärme, Druck, Leere).', 'Bleib 1–2 Minuten einfach bei dem Gefühl, ohne es zu erklären.', 'Atme in das Gefühl hinein.', 'Beobachte, ob es sich verändert, wenn du es nicht wegstößt.' ) ),
		array( 'Übung 3: „Ich darf fühlen“', array( 'Wiederhole innerlich 10–15 Mal: „Ich darf fühlen, was ist.“', 'Spüre, ob Widerstand kommt.', 'Wenn Widerstand da ist, fühle auch den Widerstand.', 'Beende mit 3 tiefen Atemzügen.' ) ),
		array( 'Übung 4: Vom Denken ins Fühlen wechseln', array( 'Merk dir einen Gedanken, der dich gerade beschäftigt.', 'Sag innerlich: „Stopp.“', 'Richte die Aufmerksamkeit bewusst in den Körper.', 'Frag: „Wo im Körper zeigt sich das gerade?“', 'Bleib 1 Minute bei der Körperempfindung.' ) ),
	),
	'pr' => array( 'Schließ die Augen und spüre deinen Körper. Wo nimmst du gerade am deutlichsten etwas wahr?', 'Was fühlst du in diesem Moment im Körper – ohne es zu erklären?', 'Ist da eher Enge, Weite, Wärme, Kälte oder etwas anderes?', 'Kannst du bei diesem Gefühl bleiben, ohne es zu verändern?', 'Was passiert, wenn du innerlich sagst: ‚Ich darf fühlen, was ist‘?', 'Kommst du gerade eher aus dem Kopf oder aus dem Körper? Lass uns zurück in den Körper gehen.' ),
),
'm2' => array( 'titel' => 'Modul 2 – Widerstände erkennen und auflösen', 'kurz' => 'Widerstände erkennen und auflösen', 'icon' => '🛡️', 'teil' => 1,
	'unter' => 'Erkenne, wie Widerstände deine Realität erschaffen, und lerne, sie bewusst zu fühlen und zu lösen.',
	'theorie' => array( 'Was Widerstände wirklich sind', 'Wie Widerstände Realität erschaffen', 'Der Kreislauf von Wunsch und Widerstand' ),
	'ex' => array(
		array( 'Übung 1: Einen Widerstand finden und fühlen', array( 'Denk an etwas, das du dir wünschst, aber irgendwie nicht bekommst.', 'Frag dich: „Was will ich auf keinen Fall erleben?“', 'Spüre die Reaktion im Körper.', 'Bleib 2 Minuten bei diesem Widerstand, ohne ihn wegzudrücken.', 'Benenne ihn nur kurz (z. B. „Angst vor Ablehnung“, „Druck“).' ) ),
		array( 'Übung 2: Widerstand und Wunsch gegenüberstellen', array( 'Schreib oder sag den Wunsch klar aus.', 'Schreib oder sag den Widerstand klar aus.', 'Fühle beide nacheinander für je 1 Minute.', 'Beobachte, welcher der beiden sich stärker anfühlt.', 'Bleib bei dem stärkeren Gefühl.' ) ),
		array( 'Übung 3: Den Widerstand liebevoll halten', array( 'Leg eine Hand auf die Stelle im Körper, wo der Widerstand am deutlichsten ist.', 'Atme in diese Stelle hinein.', 'Sag innerlich: „Ich sehe dich. Du darfst da sein.“', 'Bleib 2–3 Minuten dabei.', 'Beobachte, ob sich etwas löst oder weicher wird.' ) ),
		array( 'Übung 4: Kleinen Widerstand sofort auflösen', array( 'Such dir einen kleinen Alltags-Widerstand (z. B. eine Aufgabe, die du aufschiebst).', 'Fühle den Widerstand 30–60 Sekunden.', 'Mach die kleinste mögliche Handlung trotzdem.', 'Spüre den Unterschied danach.' ) ),
	),
	'pr' => array( 'Denk an etwas, das du dir wünschst. Was willst du auf keinen Fall erleben?', 'Wo im Körper spürst du diesen Widerstand gerade?', 'Kannst du den Widerstand einfach fühlen, ohne ihn wegzudrücken?', 'Was ist stärker in diesem Moment – der Wunsch oder der Widerstand?', 'Leg innerlich eine Hand auf den Widerstand und sag: ‚Du darfst da sein.‘ Was passiert?', 'Gibt es einen kleinen Schritt, den du trotzdem tun kannst, auch wenn der Widerstand da ist?' ),
),
'm3' => array( 'titel' => 'Modul 3 – Schöpfer der eigenen Realität', 'kurz' => 'Schöpfer der eigenen Realität', 'icon' => '✨', 'teil' => 1,
	'unter' => 'Erkenne dich als Schöpfer – auch bei den Dingen, die du nicht magst – und gestalte bewusst neu.',
	'theorie' => array( 'Du bist Schöpfer – auch bei dem, was du nicht magst', 'Wie Realität er- und entschaffen wird', 'Verantwortung ohne Schuld' ),
	'ex' => array(
		array( 'Übung 1: Eine ungeliebte Situation als Schöpfung erkennen', array( 'Wähl eine Situation, die du nicht magst.', 'Frag dich ehrlich: „Welcher Teil in mir hat das miterschaffen?“', 'Spüre die Antwort im Körper, nicht im Kopf.', 'Bleib 2 Minuten bei dem Gefühl, das kommt.', 'Sag innerlich: „Ich erkenne meine Schöpfung.“' ) ),
		array( 'Übung 2: „Ich habe das erschaffen“ – Integration', array( 'Formuliere den Satz: „Ich habe [Situation] erschaffen.“', 'Sprich ihn laut oder innerlich aus.', 'Spüre, was im Körper passiert.', 'Wenn Widerstand kommt, fühle den Widerstand.', 'Wiederhole den Satz, bis er sich ruhiger anfühlt.' ) ),
		array( 'Übung 3: Eine neue Realität bewusst fühlen', array( 'Wähl eine kleine, konkrete Veränderung, die du dir wünschst.', 'Fühle sie so, als wäre sie schon da (30–60 Sekunden).', 'Achte darauf, dass kein Widerstand dazwischenkommt.', 'Wenn Widerstand kommt, gehe zurück zur Widerstands-Übung.', 'Beende mit einem bewussten Atemzug.' ) ),
		array( 'Übung 4: Alte Schöpfung bewusst beenden', array( 'Sag innerlich: „Ich beende diese alte Schöpfung jetzt.“', 'Spüre, was sich im Körper lösen will.', 'Atme 5 Mal bewusst aus und stell dir vor, du lässt es los.', 'Bleib danach 1 Minute in der Stille.' ) ),
	),
	'pr' => array( 'Wähl eine Situation, die du nicht magst. Welcher Teil in dir hat das miterschaffen?', 'Was fühlst du, wenn du sagst: ‚Ich habe das erschaffen‘?', 'Kannst du das anerkennen, ohne dich zu verurteilen?', 'Wie fühlt sich die neue Realität an, die du dir wünschst – als wäre sie schon da?', 'Kommt ein Widerstand, wenn du die neue Realität fühlst? Wo spürst du ihn?', 'Sag innerlich: ‚Ich beende diese alte Schöpfung jetzt.‘ Was löst sich?' ),
),
'm4' => array( 'titel' => 'Modul 4 – Angsttransformation & Blockaden', 'kurz' => 'Angsttransformation & Blockaden', 'icon' => '🌑', 'teil' => 1,
	'unter' => 'Verwandle Angst und Blockaden durch bewusstes Fühlen statt durch Wegdrücken.',
	'theorie' => array( 'Angst als Energie, nicht als Feind', 'Blockaden und blockierte Aufmerksamkeit', 'Selbstverleugnung erkennen' ),
	'ex' => array(
		array( 'Übung 1: Angst bewusst fühlen', array( 'Hol eine aktuelle Angst in den Vordergrund.', 'Lokalisiere sie im Körper.', 'Bleib 2 Minuten bei der Empfindung, ohne sie wegzuschieben.', 'Atme ruhig weiter.', 'Beobachte, ob die Intensität sich verändert.' ) ),
		array( 'Übung 2: Eine Blockade finden und lösen', array( 'Frag dich: „Wo fühle ich mich gerade blockiert?“', 'Spüre die Stelle im Körper.', 'Frag die Blockade innerlich: „Was willst du mir zeigen?“', 'Bleib 2–3 Minuten bei der Antwort (Gefühl, nicht Gedanke).', 'Sag: „Ich darf weitergehen.“' ) ),
		array( 'Übung 3: Aufmerksamkeit von der Angst lösen', array( 'Spüre die Angst.', 'Richte dann bewusst die Aufmerksamkeit auf einen neutralen Körperbereich (z. B. Hände oder Füße).', 'Wechsle 3–4 Mal zwischen Angst und neutralem Bereich.', 'Beobachte, wie sich die Angst verändert, wenn die Aufmerksamkeit freier wird.' ) ),
		array( 'Übung 4: Selbstverleugnung aufdecken', array( 'Frag dich: „Wo verleugne ich gerade mich selbst?“', 'Spüre die Antwort im Körper.', 'Bleib 2 Minuten bei dem Gefühl.', 'Sag innerlich: „Ich darf mich zeigen.“' ) ),
	),
	'pr' => array( 'Wo im Körper spürst du die Angst gerade am deutlichsten?', 'Kannst du bei der Angst bleiben, ohne sie wegzuschieben oder zu analysieren?', 'Was will diese Blockade dir zeigen? Spüre die Antwort, denk sie nicht.', 'Was passiert, wenn du die Aufmerksamkeit kurz von der Angst wegnimmst und auf deine Hände oder Füße richtest?', 'Wo verleugnest du dich gerade selbst? Spüre es im Körper.', 'Sag innerlich: ‚Ich darf mich zeigen.‘ Was verändert sich?' ),
),
'm5' => array( 'titel' => 'Modul 5 – Beziehungen & Übergriffe', 'kurz' => 'Beziehungen & Übergriffe', 'icon' => '🤝', 'teil' => 1,
	'unter' => 'Verstehe Beziehungen als Spiegel und lerne, klare Grenzen aus dem Fühlen zu setzen.',
	'theorie' => array( 'Wie Beziehungen Realität spiegeln', 'Übergriffe und Grenzen', 'Von der Reaktion zur bewussten Beziehung' ),
	'ex' => array(
		array( 'Übung 1: Beziehung aus dem Schöpfer-Blick', array( 'Wähl eine Beziehung, die dich beschäftigt.', 'Frag: „Was erschaffe ich hier mit?“', 'Spüre die Antwort 2 Minuten.', 'Erkenne deinen Anteil ohne Selbstvorwurf.' ) ),
		array( 'Übung 2: Einen Übergriff fühlen und integrieren', array( 'Erinnere dich an eine Situation, in der du dich übergriffen gefühlt hast.', 'Spüre die Reaktion im Körper.', 'Bleib 2 Minuten dabei.', 'Sag innerlich: „Ich darf meine Grenze spüren.“' ) ),
		array( 'Übung 3: Klare Grenze aus dem Fühlen setzen', array( 'Spüre, wo deine Grenze ist (Körper).', 'Formuliere innerlich eine klare Grenze.', 'Fühle die Grenze 1 Minute.', 'Stell dir vor, du hältst sie ruhig und klar.' ) ),
		array( 'Übung 4: Alte Beziehungsmuster auflösen', array( 'Erkenne ein wiederkehrendes Muster.', 'Fühle es 2 Minuten.', 'Sag: „Ich beende dieses Muster jetzt.“', 'Spüre den Unterschied danach.' ) ),
	),
	'pr' => array( 'Wähl eine Beziehung, die dich beschäftigt. Was erschaffst du hier mit?', 'Wo im Körper spürst du die Reaktion auf diese Beziehung?', 'Erinnerst du dich an einen Moment, in dem du dich übergriffen gefühlt hast? Was fühlst du jetzt dabei?', 'Wo ist deine Grenze gerade? Spüre sie im Körper.', 'Wie fühlt es sich an, diese Grenze klar und ruhig zu halten?', 'Welches alte Beziehungsmuster möchtest du beenden? Fühle es kurz und sag dann: ‚Ich beende es jetzt.‘' ),
),
'm6' => array( 'titel' => 'Modul 6 – Wohlstand, Fülle & Erfolg', 'kurz' => 'Wohlstand, Fülle & Erfolg', 'icon' => '💰', 'teil' => 1,
	'unter' => 'Löse Widerstände gegen Fülle und Erfolg und fühle Wohlstand als inneren Zustand.',
	'theorie' => array( 'Fülle als Bewusstseinszustand', 'Widerstände gegen Wohlstand', 'Erfolg aus dem Fühlen statt aus dem Druck' ),
	'ex' => array(
		array( 'Übung 1: Fülle im Körper fühlen', array( 'Denk an etwas, das für dich Fülle bedeutet.', 'Spüre, wo sich Fülle im Körper zeigt.', 'Bleib 2 Minuten dabei.', 'Atme in dieses Gefühl hinein.' ) ),
		array( 'Übung 2: Widerstand gegen Geld/Erfolg auflösen', array( 'Frag: „Was will ich auf keinen Fall beim Thema Geld/Erfolg erleben?“', 'Fühle den Widerstand 2 Minuten.', 'Halte ihn liebevoll.', 'Beobachte, was sich löst.' ) ),
		array( 'Übung 3: Erfolg als bereits vorhanden fühlen', array( 'Wähl einen kleinen Erfolg, den du dir wünschst.', 'Fühle ihn so, als wäre er schon da (1 Minute).', 'Achte auf Widerstände und löse sie sofort.', 'Beende mit einem bewussten Atemzug.' ) ),
		array( 'Übung 4: Kleine Fülle-Momente bewusst machen', array( 'Such dir heute 3 kleine Momente der Fülle.', 'Spüre jeden Moment 20–30 Sekunden bewusst.', 'Sag innerlich: „Das ist Fülle.“' ) ),
	),
	'pr' => array( 'Was bedeutet Fülle für dich in diesem Moment? Wo spürst du sie im Körper?', 'Was willst du beim Thema Geld oder Erfolg auf keinen Fall erleben?', 'Kannst du diesen Widerstand fühlen und gleichzeitig liebevoll halten?', 'Fühle den Erfolg, den du dir wünschst, so, als wäre er schon da. Was kommt hoch?', 'Gibt es heute einen kleinen Moment der Fülle, den du bewusst spüren kannst?', 'Was verändert sich, wenn du innerlich sagst: ‚Das ist Fülle‘?' ),
),
'm7' => array( 'titel' => 'Modul 7 – Intuition, Meditation & erweiterte Wahrnehmung', 'kurz' => 'Intuition, Meditation & erweiterte Wahrnehmung', 'icon' => '🔮', 'teil' => 1,
	'unter' => 'Öffne deine Wahrnehmung und lerne, Intuition und Stille im Alltag zu nutzen.',
	'theorie' => array( 'Unterschied: Intuition vs. Denken', 'Meditation als Zustand des Fühlens', 'Erweiterte Wahrnehmung öffnen' ),
	'ex' => array(
		array( 'Übung 1: Einfache Fühl-Meditation', array( 'Setz dich hin und schließe die Augen.', 'Richte die Aufmerksamkeit in den Körper.', 'Bleib 5–10 Minuten einfach beim Fühlen, ohne Ziel.', 'Kehre immer wieder zum Körper zurück, wenn Gedanken kommen.' ) ),
		array( 'Übung 2: Intuition im Alltag abfragen', array( 'Stell dir eine kleine Alltagsfrage.', 'Warte auf die erste Körperempfindung oder das erste Gefühl.', 'Folge dieser Antwort für den nächsten kleinen Schritt.', 'Beobachte das Ergebnis.' ) ),
		array( 'Übung 3: Wahrnehmung erweitern', array( 'Schau dich 1 Minute bewusst um, ohne zu bewerten.', 'Nimm Farben, Formen und Geräusche wahr.', 'Spüre gleichzeitig deinen Körper.', 'Bleib in diesem offenen Zustand 2 Minuten.' ) ),
		array( 'Übung 4: Stille halten', array( 'Setz dich hin und tue 3–5 Minuten nichts.', 'Beobachte, was kommt.', 'Kehre immer wieder zum Atmen und Fühlen zurück.' ) ),
	),
	'pr' => array( 'Schließ die Augen und bleib einfach beim Fühlen. Ich frage dich in ein paar Minuten, was du wahrgenommen hast.', 'Stell dir eine kleine Frage. Was ist die erste Körperempfindung oder das erste Gefühl, das kommt?', 'Schau dich um, ohne zu bewerten. Was nimmst du wahr – und was fühlst du gleichzeitig im Körper?', 'Kannst du 2 Minuten in der Stille bleiben und einfach beobachten, was kommt?', 'Wo im Körper zeigt sich deine Intuition gerade?', 'Was passiert, wenn du nichts tun und nichts erreichen willst – nur wahrnehmen?' ),
),
'm8' => array( 'titel' => 'Modul 8 – Gesundheit & Heilung aus dem Bewusstsein', 'kurz' => 'Gesundheit & Heilung aus dem Bewusstsein', 'icon' => '🌿', 'teil' => 1,
	'unter' => 'Nutze bewusstes Fühlen als Zugang zu Heilung und einem neuen Verhältnis zu deinem Körper.',
	'theorie' => array( 'Krankheit und Gesundheit als Spiegel', 'Heilung durch Fühlen und Auflösen', 'Der Körper als Verbündeter' ),
	'ex' => array(
		array( 'Übung 1: Ein körperliches Symptom fühlen', array( 'Richte die Aufmerksamkeit auf eine Stelle im Körper, die sich bemerkbar macht.', 'Spüre sie 2 Minuten, ohne sie wegzudrücken.', 'Atme in die Stelle hinein.', 'Beobachte, was sich verändert.' ) ),
		array( 'Übung 2: Widerstand gegen das Symptom auflösen', array( 'Frag: „Was will ich an diesem Symptom auf keinen Fall erleben?“', 'Fühle den Widerstand 2 Minuten.', 'Halte ihn liebevoll.', 'Spüre, ob sich etwas löst.' ) ),
		array( 'Übung 3: Den Körper bewusst einladen', array( 'Sag innerlich: „Körper, ich bin bereit, dich zu fühlen.“', 'Spüre die Reaktion.', 'Bleib 2–3 Minuten in dieser Offenheit.', 'Atme ruhig weiter.' ) ),
		array( 'Übung 4: Integration', array( 'Sag: „Mein Körper und ich sind Eins.“', 'Spüre den ganzen Körper 2 Minuten.', 'Beende mit 3 tiefen Atemzügen.' ) ),
	),
	'pr' => array( 'Gibt es eine Stelle im Körper, die sich gerade bemerkbar macht? Spüre sie einfach.', 'Was willst du an diesem Symptom auf keinen Fall erleben? Fühle den Widerstand.', 'Kannst du die Stelle liebevoll halten, ohne sie wegzudrücken?', 'Sag innerlich zu deinem Körper: ‚Ich bin bereit, dich zu fühlen.‘ Was antwortet er?', 'Wie fühlt es sich an, wenn du sagst: ‚Mein Körper und ich sind Eins‘?', 'Atme in die Stelle hinein. Verändert sich etwas, wenn du sie nicht bekämpfst?' ),
),

// ---------------------------------------------------------------------------
'werkzeuge' => array(
	'titel' => 'Teil II – Alltags-Werkzeuge & Methoden', 'icon' => '🧰',
	'unter' => 'Kurze, sofort anwendbare Werkzeuge, die auf dem Grundkurs aufbauen. Jedes Werkzeug ist in 1–5 Minuten machbar und direkt im Alltag nutzbar.',
	'tools' => array(
		array( 'Der 60-Sekunden-Körper-Check', 'Schnell wieder in den Körper kommen, wenn du im Kopf feststeckst.', array( 'Stopp.', 'Spüre 60 Sekunden deine Füße oder Hände.', 'Atme einmal bewusst aus.', 'Weiter im Alltag.' ) ),
		array( 'Widerstand in Echtzeit fühlen', 'Einen Widerstand erkennen und kurz fühlen, bevor du reagierst.', array( 'Merkst du Widerstand (Aufschieben, Ärger, Enge)?', 'Spüre ihn 30–60 Sekunden im Körper.', 'Sag innerlich: „Ich sehe dich.“', 'Entscheide dann bewusst.' ) ),
		array( 'Die Schöpfer-Frage', 'Schnell erkennen, was du gerade miterschaffst.', array( 'In einer unangenehmen Situation kurz innehalten.', 'Frag dich: „Was erschaffe ich hier gerade mit?“', 'Spüre die Antwort 20–30 Sekunden.', 'Wähle den nächsten Schritt bewusster.' ) ),
		array( 'Mini-Angst-Transformation', 'Angst im Moment fühlen, statt sie zu unterdrücken.', array( 'Spüre die Angst im Körper.', 'Bleib 3 Atemzüge dabei.', 'Sag innerlich: „Ich darf das fühlen.“', 'Atme aus und geh weiter.' ) ),
		array( 'Grenze in 30 Sekunden setzen', 'Eine klare Grenze aus dem Körper heraus spüren und halten.', array( 'Spüre, wo deine Grenze ist (Körper).', 'Sag innerlich oder laut eine klare Grenze.', 'Halte das Gefühl der Grenze für 2–3 Atemzüge.', 'Bleib dabei ruhig.' ) ),
		array( 'Fülle-Moment bewusst machen', 'Kleine Momente der Fülle im Alltag wahrnehmen und verstärken.', array( 'Halt an, wenn etwas angenehm ist (Kaffee, Sonne, Gespräch …).', 'Spüre es 20–30 Sekunden im Körper.', 'Sag innerlich: „Das ist Fülle.“', 'Geh bewusst weiter.' ) ),
		array( 'Intuitions-Blitz', 'Schnell die erste Körperempfindung als Orientierung nutzen.', array( 'Stell dir eine kleine Frage.', 'Warte auf die erste Empfindung im Körper.', 'Folge dieser Empfindung für den nächsten kleinen Schritt.', 'Beobachte, was passiert.' ) ),
		array( 'Körper-Einladung (bei Unwohlsein)', 'Dem Körper kurz Raum geben, statt gegen Symptome anzukämpfen.', array( 'Spüre die Stelle, die sich meldet.', 'Atme 3 Mal dorthin.', 'Sag innerlich: „Ich bin da.“', 'Geh weiter, ohne zu kämpfen.' ) ),
		array( 'Der Reset-Atem', 'In 3 Atemzügen aus dem Kopf zurück in den Körper.', array( 'Einatmen – Spannung wahrnehmen.', 'Ausatmen – loslassen.', 'Nochmal einatmen – in den Körper kommen.', 'Ausatmen – präsent sein.', 'Weiter.' ) ),
		array( 'Tages-Abschluss: Was habe ich erschaffen?', 'Am Abend kurz reflektieren und integrieren.', array( 'Frag dich: „Was habe ich heute bewusst erschaffen?“', 'Spüre ein Gefühl dazu (30 Sekunden).', 'Frag: „Was möchte ich morgen anders erschaffen?“', 'Spüre auch das kurz.', 'Abschluss.' ) ),
	),
),

// ---------------------------------------------------------------------------
'modul9' => array(
	'titel' => 'Teil III – Modul 9: Ego-Aspekte & Alltags-Charaktere', 'icon' => '🎭',
	'unter' => 'Erkenne die verschiedenen Persönlichkeitsaspekte (Charaktere), aus denen sich dein Ego zusammensetzt.',
	'bl' => array(
		array( 'p', 'Erkenne die verschiedenen Persönlichkeitsaspekte (Charaktere), aus denen sich dein Ego zusammensetzt. Lerne, welche Hauptcharaktere du im Alltag unbewusst nutzt, wie sie Realität erschaffen und wie du sie bewusst fühlen und steuern kannst.' ),
		array( 'p', 'Basierend auf der Aspekte-Lehre von Jonathan Dilas / Matrixxer. Das Alltags-Ego ist ein hybrides Konstrukt aus Persönlichkeitsaspekten. Der Beobachter (Schauspieler / inneres Ich / Pirscher) ist derjenige, der die Aspekte anschaut und anwählt.' ),
		array( 'h', 'Lektion 1: Das Ego als Hybrid aus Aspekten' ),
		array( 'p', 'Das Alltags-Ego (äußeres Ich, Matrix-Ich, rechtes Selbst) ist ein Konstrukt, das man beim Eintritt in die Matrix erhält. Es setzt sich aus mehreren Persönlichkeitsaspekten zusammen (in der Regel 12 Teilaspekte; insgesamt 16 mit 4 Traumaspekten). Das Ego wählt davon nur eine kleine Anzahl (meist 2–3) aus und baut darauf sein Selbstbild auf. Die Aspekte selbst sind flexibler – Rollen oder Emotionsträger, die man an- und ausschaltet.' ),
		array( 'h', 'Lektion 2–4: Die eigenen Aspekte erkennen und benennen' ),
		array( 'p', 'Es geht um die eigenen aktiven Aspekte, nicht um eine starre Liste.' ),
		array( 'h', 'Lektion 5: Aspekte als Alltags-Charaktere und Rollen' ),
		array( 'p', 'Im Alltag nutzt man verschiedene Charaktere. Diese sind die sichtbaren Ausprägungen der Aspekte. Der Beobachter kann bewusst wählen, welchen Charakter er spielt.' ),
		array( 'h', 'Lektion 6: Distanz und bewusste Steuerung' ),
		array( 'p', 'Durch Distanz (Beobachter) verlieren die Aspekte ihre automatische Steuerung. Man lernt, sie bewusst an- und abzuwählen. Das spart Energie.' ),
		array( 'h', 'Lektion 7: Vertiefung des Beobachters + Integration' ),
		array( 'p', 'Alle Aspekte und Gedanken werden nur beobachtet. Die Leitfrage dabei: „Bin ich der, der denkt – oder der, der beobachtet?“' ),
	),
),

// ---------------------------------------------------------------------------
'sonder' => array(
	'titel' => 'Sonderlektion: Wer ist der Beobachter?', 'icon' => '👁️',
	'unter' => 'Sonderlektion 0 – durchgehend durch das ganze Modul',
	'bl' => array(
		array( 'p', 'Das Alltags-Ego setzt sich aus Persönlichkeitsaspekten zusammen. Derjenige, der diese Aspekte anschaut, auswählt und bewusst anwählt, ist nicht selbst einer der Aspekte. Das ist der Schauspieler / das innere Ich / der Spieler / der Pirscher.' ),
		array( 'p', 'Gedanken, Gefühle, Rollen und Charaktere entstehen „vor“ diesem Beobachter. Der Beobachter ist der stille Zeuge und derjenige, der entscheidet, welcher Aspekt gerade aktiv wird.' ),
		array( 'h', 'Aktivierende Fragen' ),
		array( 'ul', array( 'Wer beobachtet gerade?', 'Wer denkt?', 'Sind die Gedanken real oder nur Erscheinungen?', 'Woher kommen sie?', 'Bin ich wirklich der, der denkt – oder beobachte ich nur das Denken?' ) ),
	),
),

// ---------------------------------------------------------------------------
'aspekte' => array(
	'titel' => 'Die 12 Hauptaspekte – Gruppierung & Vertiefung', 'icon' => '🎨',
	'unter' => 'Die Aspekte sind in drei Gruppen geordnet. Jeder Aspekt hat eine belastende Seite und eine nutzbare Kehrseite. Die Beobachter-Qualität bestimmt, wie leicht die Kehrseite angewählt werden kann.',
	'bl' => array(
		array( 'tab', array( 'Nr.', 'Aspekt', 'Gr.', 'Emotionen', 'Handlungen', 'Kehrseite' ), array(
			array( '1', 'Ängstlicher Aspekt', 'A', 'Angst, Unruhe, Besorgnis, Anspannung', 'Rückzug, Vermeiden, Absichern, Kontrollieren, Zögern', 'Wachsamkeit, Schutz, Vorsicht als Stärke' ),
			array( '2', 'Wütender Aspekt', 'A', 'Wut, Ärger, Frustration, Gereiztheit', 'Angreifen, Durchsetzen, Grenzen verteidigen, laut werden', 'Wille, Durchsetzungskraft, klare Grenze' ),
			array( '3', 'Selbstmitleidiger Aspekt', 'A', 'Selbstmitleid, Opfergefühl, Enttäuschung', 'Jammern, sich zurückziehen, Verantwortung abgeben', 'Gesundes Selbstmitgefühl, Fürsorge für sich selbst' ),
			array( '4', 'Depressiver Aspekt', 'A', 'Schwere, Leere, Hoffnungslosigkeit, Traurigkeit', 'Rückzug, Inaktivität, Grübeln, sich isolieren', 'Tiefe, Ruhe, Wahrhaftigkeit, innere Stille' ),
			array( '5', 'Liebevoller Aspekt', 'A', 'Wärme, Verbundenheit, Mitgefühl, Offenheit', 'Fürsorge, Nähe suchen, Unterstützen, Zuhören', 'Wärme, Verbindung, Mitgefühl (bereits positiv)' ),
			array( '6', 'Fleißiger / Leistungs-Aspekt', 'B', 'Antrieb, Druck, Unruhe („noch nicht genug“)', 'Tun, Erledigen, Organisieren, Durchhalten', 'Durchhaltevermögen, Umsetzungskraft, Fokus' ),
			array( '7', 'Fauler / Vermeidender Aspekt', 'B', 'Trägheit, Widerwillen, Erschöpfung', 'Aufschieben, Ausweichen, Ruhen, Nicht-Anfangen', 'Erholung, Grenzen setzen, Energie sparen' ),
			array( '8', 'Tollpatschiger / Unsicherer Aspekt', 'B', 'Unsicherheit, Scham, Verlegenheit', 'Fehler machen, sich entschuldigen, klein machen', 'Lernbereitschaft, Demut, Offenheit für Fehler' ),
			array( '9', 'Spielerischer / Leichter Aspekt', 'B', 'Freude, Leichtigkeit, Neugier', 'Spielen, Humor einsetzen, Experimentieren', 'Freude, Flexibilität, Kreativität' ),
			array( '10', 'Intellektueller Aspekt', 'C', 'Distanz, Klarheit oder Überforderung', 'Analysieren, Erklären, Argumentieren, Denken statt Fühlen', 'Klarheit, Struktur, Erkenntnis' ),
			array( '11', 'Eitler / Selbstwert-Aspekt', 'C', 'Stolz, Unsicherheit, Bedürfnis nach Anerkennung', 'Sich darstellen, Vergleichen, Anerkennung suchen', 'Selbstachtung, Ausstrahlung, innere Würde' ),
			array( '12', 'Kritischer / Urteils-Aspekt', 'C', 'Überlegenheit oder Unzufriedenheit', 'Bewerten, Kritisieren, Rechthaben, Verbessern wollen', 'Unterscheidungsvermögen, Klarheit, Verbesserung' ),
		) ),
		array( 'p', 'Gruppe A = Emotionsträger · Gruppe B = Handlungsorientiert · Gruppe C = Kognitiv/Selbstbild' ),
	),
),

// ---------------------------------------------------------------------------
'beobachter' => array(
	'titel' => 'Beobachter-Qualität & Techniken', 'icon' => '🔭',
	'unter' => 'Die zentrale Fähigkeit des Schauspielers / inneren Ichs / Pirschers',
	'bl' => array(
		array( 'h', 'Vertiefung der Beobachter-Qualität' ),
		array( 'p', 'Die Beobachter-Qualität ist die Fähigkeit, einen Aspekt, einen Gedanken oder eine Emotion von außen zu sehen, ohne mit ihm zu verschmelzen. Sie ist die zentrale Fähigkeit des Schauspielers / inneren Ichs / Pirschers.' ),
		array( 'h', 'Merkmale hoher Beobachter-Qualität' ),
		array( 'ul', array( 'Du erkennst den Aspekt, während er aktiv ist (nicht erst hinterher).', 'Die Identifikation mit dem Aspekt nimmt ab („Ich bin wütend“ wird zu „Wut ist da“).', 'Die automatische Handlung oder Reaktion verlangsamt sich oder stoppt.', 'Du kannst bewusst wählen, ob du dem Aspekt folgst oder nicht.', 'Energie bleibt erhalten, statt vom Aspekt verbraucht zu werden.' ) ),
		array( 'h', 'Stufen der Beobachter-Qualität' ),
		array( 'ul', array(
			'Stufe 1 – Nachträgliches Erkennen: Du merkst erst nach der Reaktion, welcher Aspekt aktiv war.',
			'Stufe 2 – Erkennen während der Aktivität: Du bemerkst den Aspekt, während er läuft, kannst ihn aber noch nicht stoppen.',
			'Stufe 3 – Verlangsamen und Distanz: Die Reaktion verlangsamt sich. Du kannst 1–3 Atemzüge nehmen.',
			'Stufe 4 – Bewusste Wahl: Du kannst entscheiden: dem Aspekt folgen, die Kehrseite anwählen oder im Beobachter bleiben.',
			'Stufe 5 – Stabile Präsenz: Der Beobachter ist der Grundzustand. Aspekte kommen und gehen.',
		) ),
	),
),

// ---------------------------------------------------------------------------
'theorie' => array(
	'titel' => 'Theorie: Sind Aspekte bewusst? Wer denkt? Wer wählt?', 'icon' => '🧠',
	'unter' => 'Diese Fragen gehören zum Kern der Aspekte-Lehre und der Beobachter-Arbeit.',
	'bl' => array(
		array( 'h', 'Sind die Aspekte bewusst?' ),
		array( 'p', 'Nein. Die Persönlichkeitsaspekte sind nicht bewusst im Sinne eines eigenen, unabhängigen Bewusstseins. Sie sind Anteile, Rollen oder Emotionsträger. Sie funktionieren eher wie Programme, die aktiviert werden und dann ihre typischen Gedanken, Gefühle und Handlungen abspulen.' ),
		array( 'h', 'Haben sie ihre eigenen Gedanken?' ),
		array( 'p', 'Ja – aber nur scheinbar. Wenn ein Aspekt aktiv ist, erzeugt er die Gedanken, die zu ihm gehören. Diese Gedanken fühlen sich an, als kämen sie von „mir“. In Wirklichkeit sind es die Gedanken des Aspekts. Sobald die Identifikation nachlässt, hört das Denken dieses Aspekts auf oder wird als fremd erkannt.' ),
		array( 'h', 'Wer denkt wirklich?' ),
		array( 'p', 'Der Beobachter denkt nicht. Gedanken entstehen in den Aspekten. Der Schauspieler / das innere Ich / der Pirscher ist derjenige, der die Aspekte anschaut und anwählt – er selbst erzeugt die Gedanken nicht. Deshalb die Frage: „Wer denkt gerade?“ Antwort: „Ein Aspekt denkt.“ Du bist nicht der Denker. Du bist derjenige, der das Denken beobachtet.' ),
		array( 'h', 'Sind die Aspekte eigenständig oder werden sie angewählt?' ),
		array( 'p', 'Sie werden angewählt. Sie sind nicht eigenständig. Das unbewusste Ego wählt meist automatisch 2–3 Lieblingsaspekte. Der bewusste Schauspieler / Pirscher kann diese Auswahl überschreiben.' ),
		array( 'h', 'Wer wählt?' ),
		array( 'p', 'Im normalen Alltag wählt meist das unbewusste Ego. Sobald Distanz da ist, wählt der Beobachter / Schauspieler / Pirscher. Solange du mit einem Aspekt verschmolzen bist, scheint der Aspekt zu wählen. Sobald du beobachtest, wird sichtbar, dass du die Wahl hast.' ),
		array( 'h', 'Kurze Gegenüberstellung' ),
		array( 'tab', array( 'Aspekt denkt', 'Beobachter beobachtet' ), array(
			array( 'Identifikation vollständig', 'Distanz vorhanden' ),
			array( '„Ich bin wütend“', '„Wut ist da“' ),
			array( 'Gedanken laufen automatisch', 'Gedanken als Erscheinung gesehen' ),
			array( 'Energie wird verbraucht', 'Energie bleibt erhalten' ),
			array( 'Kehrseite nicht zugänglich', 'Kehrseite kann angewählt werden' ),
		) ),
		array( 'q', 'Kernsatz: Wenn der Aspekt denkt, bist du im Aspekt. Wenn der Beobachter beobachtet, bist du derjenige, der den Aspekt benutzt oder nicht benutzt.' ),
	),
),

// ---------------------------------------------------------------------------
'praxis9' => array(
	'titel' => 'Praxis zu Teil III: Aspekte & Beobachter', 'icon' => '🛠️',
	'unter' => 'Alle Übungen und Prompts zu Modul 9, den Aspekten und der Beobachter-Qualität an einem Ort. Die Lehre dazu steht in den Seiten davor.',
	'bl' => array(
		array( 'h', 'Aspekt-Inventur (Lektion 2–4)' ),
		array( 'p', 'Erkenne deine eigenen aktiven Aspekte: Aspekt-Inventur (Top 2–4 im Selbstbild), Alltagsbeobachtung, bewusster Aspekt-Wechsel. Die Vorlage dazu steht im Anhang.' ),
		array( 'h', 'Rollen-Tagebuch, Rollenwechsel, Integration (Lektion 5)' ),
		array( 'p', 'Rollen-Tagebuch über 7 Tage, bewusster Rollenwechsel und Integration. Die Vorlage steht im Anhang.' ),
		array( 'h', 'Aspekt-Stopp (Lektion 6)' ),
		array( 'ul', array( 'Aspekt erkennen und etikettieren.', '3 bewusste Atemzüge.', 'Fragen: „Wer beobachtet das?“', 'Zurück zum Beobachter.' ) ),
		array( 'h', 'Abschluss-Übung (Lektion 7): Sitzmeditation, 10–15 Min.' ),
		array( 'p', 'Alle Aspekte und Gedanken nur beobachten. Immer wieder: „Bin ich der, der denkt – oder der, der beobachtet?“' ),
		array( 'ex', '5-Minuten-Beobachter-Sitzung', array( 'Setze dich hin, Augen schließen.', 'Atme 3-mal bewusst ein und aus.', 'Nimm wahr, was gerade denkt oder fühlt (ohne es zu verändern).', 'Stelle innerlich die Frage: „Wer beobachtet das?“', 'Bleibe bei der Frage. Wenn ein Aspekt oder Gedanke stark wird, markiere ihn innerlich („Aspekt“ / „Gedanke“) und kehre zur Frage zurück.', 'Nach 5 Minuten: Öffne die Augen und notiere kurz, was du beobachtet hast.' ) ),
		array( 'h', 'AI-Prompt: stiller Spiegel' ),
		array( 'pr', array( 'Du bist mein stiller Spiegel. Stelle mir nacheinander nur diese Fragen und warte auf meine Antwort: Wer denkt gerade? Sind diese Gedanken real? Woher kommen sie? Bin ich der Denker oder der Beobachter? Halte mich konsequent im Beobachter-Modus. Gib keine Erklärungen, nur die nächste Frage.' ) ),
		array( 'h', 'Übungen zu den Stufen der Beobachter-Qualität' ),
		array( 'ul', array( 'Stufe 1: Abends im Journal notieren.', 'Stufe 2: Im Moment etikettieren.', 'Stufe 3: Aspekt-Stopp.', 'Stufe 5: Längere Sitzungen (10–15 Min.).' ) ),
		array( 'h', 'Die 7 Beobachter-Techniken' ),
		array( 'ul', array(
			'1. Die Kernfrage: „Wer beobachtet das gerade?“ – Wird gestellt, sobald etwas auftaucht. Nicht antworten. Die Frage selbst erzeugt die Distanz. Mehrmals täglich wiederholen.',
			'2. Etikettieren + Zurückkehren: Etwas taucht auf → innerlich etikettieren („Gedanke“, „Aspekt“, „Wut“) → sofort zur Kernfrage zurückkehren. Nicht analysieren.',
			'3. Aspekt-Stopp: Aspekt erkennen → 3 bewusste Atemzüge → Kernfrage → kurze Pause → Entscheidung (bleiben / Kehrseite / weiterlaufen lassen).',
			'4. Bewusstes Anwählen: In neutraler Situation bewusst einen Aspekt anwählen (z. B. spielerisch oder liebevoll). Veränderung beobachten. Dann zurück zum Beobachter.',
			'5. Reine Beobachtungs-Sitzung: 10–15 Minuten. Absicht: nichts verändern, nur beobachten. Alles etikettieren und mit Kernfrage begleiten.',
			'6. Herkunfts-Check: „Welcher Aspekt denkt das gerade?“ – Erste Zuordnung nehmen und zur Kernfrage zurück.',
			'7. Tages-Anker: 3-mal täglich 1 Minute nur die Kernfrage stellen. Kurz notieren: letzter Aspekt + Beobachter-Qualität (1–10).',
		) ),
		array( 'h', 'Mini-Übungssequenzen für die drei Gruppen' ),
		array( 'ex', 'Gruppe A – Emotionsträger (5–7 Min.)', array( 'Schließe die Augen. Nimm die aktuell stärkste Emotion wahr.', 'Etikettiere den Aspekt (z. B. „ängstlicher Aspekt“).', '3 bewusste Atemzüge.', 'Frage: „Wer beobachtet diese Emotion?“', 'Frage: „Welche Kehrseite steckt in dieser Energie?“', 'Entscheide bewusst: Energie umlenken oder im Beobachter bleiben.', 'Öffne die Augen und notiere kurz die Veränderung.' ) ),
		array( 'ex', 'Gruppe B – Handlungsorientierte Aspekte (5–7 Min.)', array( 'Beobachte eine aktuelle oder kürzliche Handlung.', 'Etikettiere den Aspekt.', 'Stoppe die Handlung innerlich für 3 Atemzüge.', 'Frage: „Wer steuert diese Handlung?“', 'Frage: „Welche Kehrseite kann ich hier nutzen?“', 'Wähle bewusst: Handlung fortsetzen, ändern oder stoppen.', 'Notiere die bewusste Entscheidung.' ) ),
		array( 'ex', 'Gruppe C – Kognitive / Selbstbild-Aspekte (5–7 Min.)', array( 'Nimm einen aktuellen Gedanken, ein Urteil oder ein Selbstbild wahr.', 'Etikettiere den Aspekt.', '3 Atemzüge.', 'Frage: „Wer denkt / urteilt / sucht Anerkennung gerade?“', 'Frage: „Ist das hilfreich oder automatisches Selbstbild?“', 'Zurück zum Beobachter oder bewusst die Kehrseite anwählen.', 'Notiere den Unterschied zwischen automatischem Denken und Beobachter.' ) ),
		array( 'h', 'Praxis-Ideen zur Theorie: Wer denkt? Wer wählt?' ),
		array( 'ul', array(
			'Gedanken-Herkunft: Sobald ein starker Gedanke kommt → „Welcher Aspekt denkt das gerade?“ → zur Kernfrage zurück.',
			'Anwahl-Bewusstsein: In neutraler Situation bewusst einen Aspekt anwählen und den Unterschied zum automatischen Laufen spüren.',
			'Journal-Frage: „Heute: Welche Aspekte haben gedacht? Und wer hat sie angewählt – das automatische Ego oder der Beobachter?“',
		) ),
	),
),

// ---------------------------------------------------------------------------
'anhang' => array(
	'titel' => 'Anhang: Vorlagen & AI-Prompts', 'icon' => '📎',
	'unter' => 'Aspekt-Inventur, Rollen-Tagebuch und die wichtigsten Prompts',
	'bl' => array(
		array( 'h', 'Aspekt-Inventur-Vorlage' ),
		array( 'p', 'Fülle die Tabelle einmal am Anfang und einmal nach 7 Tagen aus. Markiere die Top 3 und lege für diese eine tägliche Steuerungsübung fest.' ),
		array( 'tab', array( 'Nr.', 'Aspekt', 'Gr.', 'Stärke (1–10)', 'Wie oft/Tag?', 'Steuerung (1–10)', 'Stärker/Schwächer?' ), array(
			array( '1', 'Ängstlicher Aspekt', 'A', '', '', '', '' ), array( '2', 'Wütender Aspekt', 'A', '', '', '', '' ), array( '3', 'Selbstmitleidiger Aspekt', 'A', '', '', '', '' ),
			array( '4', 'Depressiver Aspekt', 'A', '', '', '', '' ), array( '5', 'Liebevoller Aspekt', 'A', '', '', '', '' ), array( '6', 'Fleißiger / Leistungs-Aspekt', 'B', '', '', '', '' ),
			array( '7', 'Fauler / Vermeidender Aspekt', 'B', '', '', '', '' ), array( '8', 'Tollpatschiger / Unsicherer Aspekt', 'B', '', '', '', '' ), array( '9', 'Spielerischer / Leichter Aspekt', 'B', '', '', '', '' ),
			array( '10', 'Intellektueller Aspekt', 'C', '', '', '', '' ), array( '11', 'Eitler / Selbstwert-Aspekt', 'C', '', '', '', '' ), array( '12', 'Kritischer / Urteils-Aspekt', 'C', '', '', '', '' ),
		) ),
		array( 'h', 'Rollen-Tagebuch (7 Tage) – Vorlage' ),
		array( 'p', 'Tägliche Einträge. Notiere die 3–5 Hauptcharaktere. Wann und warum gewechselt?' ),
		array( 'tab', array( 'Zeitpunkt / Situation', 'Aktiver Charakter / Aspekt', 'Körperempfindung', 'Gedanke / Impuls', 'Reaktion im Außen', 'Bewusste Steuerung? (ja/nein)', 'Energie-Level (1–10)' ), array(
			array( 'Morgen', '', '', '', '', '', '' ), array( 'Vormittag', '', '', '', '', '', '' ), array( 'Mittag', '', '', '', '', '', '' ), array( 'Nachmittag', '', '', '', '', '', '' ), array( 'Abend', '', '', '', '', '', '' ),
		) ),
		array( 'p', 'Abend-Reflexion: Welche 2–3 Charaktere/Aspekte waren heute am stärksten? Wann habe ich bewusst gesteuert? Was will ich morgen bewusst anwählen?' ),
		array( 'h', 'Wichtige AI-Prompts (Auswahl)' ),
		array( 'ul', array(
			'Allgemeiner Aspekt-Prompt: „Ich habe gerade den [Name des Aspekts] aktiv. Stelle mir nur beobachtende Fragen: Wer beobachtet diesen Aspekt gerade? Was will dieser Aspekt? Welche Kehrseite steckt darin?“',
			'Kehrseite + Beobachter: „Der [Aspekt-Name] ist gerade aktiv. Stelle mir nacheinander: 1. Wer beobachtet diesen Aspekt? 2. Welche belastende Seite zeigt er? 3. Welche Kehrseite steckt darin? 4. Wie kann ich die Beobachter-Qualität erhöhen?“',
			'Kernfrage-Prompt: „Stelle mir wiederholt nur die Frage: Wer beobachtet das gerade? Warte auf meine Antwort und stelle die Frage dann erneut. Gib keine Erklärungen.“',
			'Inventur-Prompt: „Ich habe meine Aspekt-Inventur ausgefüllt. Meine Top-3 sind: […]. Stelle mir 5 beobachtende Fragen, die mir helfen, diese drei Aspekte besser zu steuern und den Beobachter zu stärken.“',
			'Tages-Integrations-Prompt: „Heute waren folgende Aspekte aktiv: [Liste]. Stelle mir 5 beobachtende Fragen, die mir helfen, die Steuerung zu verbessern und den Beobachter zu stärken.“',
		) ),
		array( 'q', 'Ende des Mentor-Portal-Materials. Viel Freude und Klarheit bei der Anwendung. – Matrixxer' ),
	),
),

);
