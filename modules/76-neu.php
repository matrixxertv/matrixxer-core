<?php
/* Matrixxer Core – Modul: "Funktionen &amp; Neues" – Aufklappfeld mit zwei Reitern.
   Reiter "Funktionen": was jede Kachel kann (mxnw_funktionen).
   Reiter "Neu": kurze Roadmap-Einträge nach Datum (mxnw_liste), Status: neu | test | bald.
   Kommt etwas Neues dazu: oben in mxnw_liste() eintragen UND die Kachel in mxnw_funktionen() ergänzen oder anpassen.
   Kurz und für alle lesbar halten, keine Technik, keine Kosten. Nur der Admin-Bereich bleibt ungenannt. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

// Reiter "Funktionen": icon, name, text, status (leer | test)
function mxnw_funktionen() {
	$f = array(
		array( '🎭', 'Beobachter', 'Werde zum Beobachter deiner selbst. Reiter Aspekte: zähle, wie oft du deine Rollen wechselst (mit Aspekt und Ort), lerne Ego, Aspekte und den Beobachter kennen, übe mit kleinen Werkzeugen, sammle Glaubenssätze und führe ein Gespräch mit dem Aspekt, der quer schießt. Reiter Trigger: halte fest, was dich getriggert hat, und lass dir einen Reaktions-Vorschlag machen. Reiter Realitätssprünge: halte Bewusstseinsbrüche, Realitätsbrüche, Realitätssprünge und Traumzeichen im Alltag fest (mit Datum, änderbar), teile sie auf Wunsch mit der Community und lies unter „Wer hat was erlebt“, was andere erlebt haben. Dazu Wissen zur Luzidität im Alltag. Die vier Zähler stehen auch auf der Startseite zum Antippen.', 'neu' ),
		array( '🔬', 'Nachtlabor', 'Klartraum üben: Reality-Check-Zähler mit Klartraum, Präluzid und Traumzeichen, Austrittszähler, Tagesschritte, Wecker-Plan fürs Traumfenster, das komplette Traumjournal mit Schlaf, die Intention für die Nacht, ein hypnotischer Entspannungs-Bildschirm mit Klang und deinem Satz, Traumzeichen, deine 28-Tage-Kurve und ein Lehrplan mit einer Lektion und Übung pro Woche.', '' ),
		array( '🔒', 'Logbuch', 'Dein privates Tagebuch für Stimmung, Körper, Zyklus (auch, ob du intim warst), Ernährung und Muster. Es zeigt dir, was zusammenhängt. Nur du siehst es.', '' ),
		array( '🌬', 'Relax', 'Zur Ruhe kommen mit Atemübungen (Atemball, Ruhige Atmung, Tiefe Ruhe, Atempause nach Buteyko und Stufen-Trainings), geführten Meditationen, Hypnose und dem 4-Wochen-Programm Ruhepol.', '' ),
		array( '✅', 'Heute für dich', 'Deine Liste für den Tag auf der Startseite. Alles lässt sich abhaken, Dinge mit Zähler zählst du direkt mit Plus hoch. Tippst du auf den Namen, springst du in den passenden Bereich. Meditation, Atmen und die Arbeit mit Alma und Luna haken sich selbst ab. Mit „Tag durchgehen“ gehst du Schritt für Schritt durch alles Offene, direkt im selben Fenster. Die Tageskarte mit Impuls und kleiner Übung öffnest du mit dem Knopf in der Hallo-Kachel.', '' ),
		array( '📅', '52 Wochen Programm', 'Impuls, Aufgabe und Frage der Woche, dazu dein Journal und die Community-Beiträge. Hier startest du auch das Programm. Ein rotes +1 zeigt dir, wenn deine nächste Woche beginnt. Ganz unten steht das ganze Programm zum Aufklappen.', '' ),
		array( '👤', 'Mein Fortschritt', 'Woche, Übungen, Level, Abzeichen und deine Reise auf einen Blick. Dazu Meine Analyse: Einmal pro Woche schreibt dir eine KI eine Auswertung aus deinen eigenen Daten, wenn du es erlaubst.', '' ),
		array( '🤝', 'Wochenchallenge', 'Jede Woche zählt die ganze Community gemeinsam auf ein Ziel, zum Beispiel bewusste Momente. Jedes Plus von dir füllt den Balken auf der Startseite.', '' ),
		array( '💬', 'Austausch & Beiträge', 'Lies, was andere aus der Community geteilt haben, teile selbst Erfahrungen und antworte. Neue Beiträge zeigt dir eine rote Zahl. Beiträge und Antworten kannst du liken. Die Kategorie „Realität“ sammelt geteilte Brüche, Sprünge und Traumzeichen.', '' ),
		array( '🔢', 'Zähler', 'Zähler für den Alltag auf der Startseite zum Hochzählen: Reality Check, Bewusst geworden, Dankbarkeit, Meditation, Atemübung und die vier Beobachter-Zähler.', '' ),
		array( '🔮', 'FLUX', 'Die Frage der Woche an FLUX: eine allgemeine Frage zu Themen wie Astralreisen, Matrix oder Bewusstsein (keine persönlichen Fragen).', '' ),
		array( '🎬', 'Mediathek', 'Onlinekongress, Interviews, Live-Meetings, Frequenzen und binaurale Beats zum Anschauen und Anhören, für alle ohne Anmeldung. Du findest sie im Menü der Website.', '' ),
		array( '🤝', 'Buddy', 'Üben zu zweit: Die Kachel ist immer da. Sobald das Buddy-System startet, findest du hier deinen Buddy.', 'bald' ),
		array( '🎁', 'Geschenke', 'Deine Willkommens-Geschenke für den Start, nach 3, 6 und 12 Monaten.', '' ),
		array( '🧭', 'Portal', 'Der Bereich für Tiefgänger im Frühzugang, er gehört nicht zur kostenlosen Community: AI-Mind, Wandel, Klartraum-Unterricht, Tiefengespräch, Ruhepol und Academy.', 'portal' ),
		array( '🧠', 'AI-Mind', 'Fragen an das Wissen aus Blog und Videos von Nicki und Jonathan.', 'portal' ),
		array( '🦋', 'Wandel', 'Innere Arbeit mit Alma für Ego-Transformation: geführte Sitzungen und Gespräche zum Nachlesen. Themen: Selbstwert und Selbstbild, Kindheit und Familie, Ängste und Blockaden, Glaubenssätze, Ego, Anteile und Schatten, Gefühle und Körper, Weiblichkeit, Loslassen und Verlustangst, Beziehungen und Grenzen, Arbeit, Erfolg und Geld, spirituelle Entwicklung, Vertrauen und Versorgtsein, Identität und Sinn, Neu verankern.', 'portal' ),
		array( '🌌', 'Klartraum-Unterricht', 'Einzelunterricht mit Luna, deiner persönlichen Traumlehrerin, Schritt für Schritt bis zum Klartraum. Erst eine Bestandsaufnahme: Was bremst dich? Dann Lektionen und Trainings zu Traumerinnerung (10 Methoden), 16 Reality Checks, Auslösern und Einschlaf-Sätzen, 10 Klartraum-Techniken und Klarträume halten. Jede Übung trainierst du mehrere Tage mit täglichem Check-in, Ranglisten zeigen, was bei dir wirkt. Dazu das Nachtlabor mit Tagesplan „Mein Tag im Kloster“, Reality-Check-Zähler, Wecker-Plan, Fortschrittskurve, Traumzeichen und Wochenrückblick mit Luna.', 'portal' ),
	);
	return $f;
}
// Reiter "Neu": Datum => Liste von array( Status, Text ). Status: neu | test | bald | leer
function mxnw_liste() {
	return array(
		'2026-11-08' => array(
			array( 'neu', '<b>Nachtlabor: Reiter neu geordnet</b>: Der Wochenrückblick steht jetzt im Traumjournal (alles zum Eintragen an einem Ort). „Tools &amp; Dreams“ heißt „Träume &amp; Deutung“ und hat oben zwei Kacheln: „Meine Träume“ (Liste, Import, Export) und „Deutung“. Die gewählte Kachel klappt darunter auf. „Deutung“ ist kein eigener Reiter mehr.' ),
			array( 'neu', '<b>Nachtjournal: „Träume importieren“ klar als aufklappbar erkennbar</b>: Der Balken hat jetzt einen Pfeil, und darunter steht ein kleines Feld mit dem Hinweis „Tippen zum Aufklappen“. Beim Öffnen verschwindet der Hinweis.' ),
			array( 'neu', '<b>Nachtlabor: erste Kachel mit farbigem Balken</b>: „Dein Nachtlabor heute“ hat jetzt wie die anderen Bereiche einen violetten Balken in der Überschrift, die drei Schritte stehen darunter in der Kachel.' ),
			array( 'neu', '<b>Verläufe: Eintrag öffnet sich in der Seite</b>: Tippst du in Tagebuch, Aspekte, Reality Switch, Trigger oder Nachtjournal auf einen Eintrag, öffnet er sich jetzt oben direkt in der Seite, nicht mehr als Vollbild. Dadurch geht das Scrollen auch in der App wieder und die Auswahl bleibt sichtbar.' ),
			array( 'neu', '<b>Nachtlabor: ruhiger</b>: Der dunkelblaue Balken „Dein Nachtlabor heute“ ist jetzt eine helle, schmale Kachel mit den drei Schritten (erledigt grün, der nächste mit Rahmen). Die beiden roten Hypnose-Knöpfe sind jetzt kleine, ruhige Knöpfe mit Rand.' ),
			array( 'neu', '<b>Tagebuch-Verlauf</b>: ist beim Öffnen jetzt zugeklappt. Du klappst ihn mit einem Tipp auf.' ),
			array( 'neu', '<b>Reality Switch: Verlauf wie bei Aspekte</b>: Der Bereich „📜 Verlauf“ hat jetzt zwei Kacheln, „Reality Switch“ und „Traumzeichen im Alltag“. Tippst du eine an, klappt darunter der passende Verlauf mit Suche, Jahr, Monat und Detailansicht auf (immer nur einer offen).' ),
			array( 'neu', '<b>Reality Switch: Verlauf wie bei Aspekte</b>: Der Verlauf steht jetzt in derselben weißen Karte wie bei den Aspekten, mit der Überschrift „Verlauf: Reality Switch &amp; Traumzeichen“.' ),
			array( 'neu', '<b>Verläufe einklappbar und klar benannt</b>: Der Tagebuch-Verlauf lässt sich jetzt ein- und ausklappen und heißt „Tagebuch-Verlauf“. Die anderen heißen jetzt „Verlauf: Aspektwechsel“ und „Verlauf: Reality Switch &amp; Traumzeichen“, damit sofort klar ist, welcher Verlauf es ist.' ),
			array( 'neu', '<b>Logbuch: Kopfbereich aufgeräumt</b>: Titel, Datum und alle sechs Knöpfe (Tagebuch, Logbuch, Daily, Zyklus, Auswertung, Einstellung) stehen jetzt in einer einzigen Kachel. Alle Knöpfe sind gleich groß, in einer Reihe am Computer und in zwei Reihen am Handy.' ),
			array( 'neu', '<b>Logbuch, Tagebuch: aufgeräumt</b>: Der Kopfbalken sitzt jetzt bündig oben in der Kachel, ohne den störenden Abstand davor.' ),
			array( 'neu', '<b>Logbuch, Tagebuch: farbige Kacheln</b>: „Mein Tagebucheintrag“ hat jetzt einen farbigen Kopfbalken mit passendem Rahmen, und „Speichern“ steht in der Kachel. Der Verlauf darunter ist eine eigene farbige Kachel mit Balken.' ),
			array( 'neu', '<b>Logbuch, Tagebuch: Verlauf als eigener Bereich</b>: Die Liste deiner Tagebuch-Einträge steht jetzt in einer abgegrenzten Karte mit der Überschrift „Verlauf“, wie im Nachtlabor.' ),
			array( 'neu', '<b>Aspekte: Überschrift „Heute“</b>: Der Bereich heißt jetzt „Heute: Startaspekt &amp; Aspektwechsel“, damit klar ist, was dort steht.' ),
			array( 'neu', '<b>Trigger: Verlauf wie bei Aspekte und Reality Switch</b>: „Meine Trigger“ ist jetzt eine Liste mit Suche, Jahr und Monat in einer Zeile. Antippen öffnet die Detailansicht mit Reaktions-Vorschlag, Selbsterkenntnis, Bearbeiten und Löschen.' ),
			array( 'neu', '<b>Verläufe kompakter, Tagebuch mit Suche</b>: In allen Verläufen (Reality Switch, Aspekte, 52 Wochen, Logbuch) stehen Suche, Jahr, Monat und Woche jetzt in einer Zeile. Die einklappbaren Jahr-, Monats- und Wochen-Überschriften sind weg, weil du das oben auswählst. Dein Tagebuch zeigt jetzt alle Einträge in derselben Liste mit Suche, Jahr, Monat und Woche. Bearbeiten und Löschen findest du in der Detailansicht.' ),
			array( 'neu', '<b>Aspektwechsel: Verlauf wie beim Reality Switch</b>: Der Verlauf hat jetzt Suche, Jahr- und Monatsauswahl, einklappbare Gruppen (Jahr, Monat, Woche) und eine Detailansicht. Dort änderst oder löschst du den Eintrag und siehst deine Selbsterkenntnis. Start-Aspekte und Notizen stehen mit in der Liste und lassen sich filtern.' ),
			array( 'neu', '<b>52-Wochen-Programm: du bestimmst das Tempo</b>: Die Woche springt nicht mehr von selbst weiter. Nach 7 Tagen schlägt die App dir die nächste Woche vor, und du wählst „Weiter“ oder „Ich bleibe in dieser Woche“. Wer pausiert, landet nicht mehr einfach in Woche 5, ohne Woche 4 gemacht zu haben. Das bloße Ansehen der Seite verändert nichts mehr. „Eintrag speichern“ lädt die Seite nicht mehr neu.' ),
			array( 'neu', '<b>Jahr und Monat wählbar</b>: Im Nachtlabor gibt es neben dem Jahr jetzt auch eine Monatsauswahl. Dieselben Auswahllisten (Jahr, Monat) hat der Verlauf im Beobachter und im 52-Wochen-Programm. Auch der Verlauf im Logbuch (Tagebuch) ist jetzt so aufgebaut: Suche, Jahr, Monat, Karten oder Liste, Detailansicht, alles einklappbar.' ),
			array( 'neu', '<b>Verlauf mit festem Rahmen</b>: Die Liste im 52-Wochen-Programm und im Beobachter ist höchstens so hoch wie ein Bildschirm und scrollt in sich, zusätzlich zum Einklappen von Jahr, Monat und Woche. Die Seite wird so nicht mehr endlos lang.' ),
			array( 'neu', '<b>Verlauf: Jahr, Monat und Woche zum Einklappen</b>: Im Beobachter und im 52-Wochen-Programm ist der Verlauf wie im Nachtlabor nach Jahr, Monat und Woche gegliedert. Alles lässt sich einklappen, offen ist nur das Neueste. Bei der Suche öffnen sich die Treffer von selbst. So bleibt die Liste kurz.' ),
			array( 'neu', '<b>Verlauf wie im Nachtlabor</b>: Im 52-Wochen-Programm („Meine bisherigen Einträge“) und im Beobachter (Reality Switch) gibt es jetzt Suche, Filter, Karten oder Liste und eine Detailansicht zum Blättern. Am Computer steht sie rechts neben der Liste, am Handy öffnet sie sich im Vollbild. Ändern, Teilen und Löschen funktionieren dort wie bisher.' ),
			array( 'neu', '<b>Beobachter: Zähler zeigen alles</b>: Reality Switch und Traumzeichen zählen jetzt alle Einträge, die du je gemacht hast, nicht nur die von heute. Die Kacheln sind schmaler, der Text „Heute ist noch nichts eingetragen“ ist weg.' ),
			array( 'neu', '<b>Beobachter: „Worum ging es?“ als Auswahlliste</b> statt vieler Knöpfe. Bei „Traumzeichen im Alltag“ steht jetzt klar, dass es darum geht, im Alltag luzid zu werden, getrennt vom Reality Switch.' ),
			array( 'neu', '<b>Beobachter wieder da</b>: Nach dem letzten Update war der Beobachter aus Orbit, Übersicht und Menüs verschwunden. Er ist wieder überall sichtbar, die ruhigen Bestätigungsfenster funktionieren weiter.' ),
			array( 'neu', '<b>Fortschritt: Kachel „Wochenchallenge“</b>: Die aktuelle Challenge und die vergangenen Wochen (mit Ergebnis, Mitgliedern und deinem Anteil) stehen jetzt in einer eigenen Kachel. Unter den Kacheln steht sie nicht mehr.' ),
			array( 'neu', '<b>Reality Switch: neu aufgebaut</b>: Der Reiter heißt jetzt „Reality Switch“ und ist in klare Schritte gegliedert: 1 Was war es, 2 Worum ging es, 3 Was genau war los. Darunter stehen die drei Merkmale kurz erklärt, der Link zu „Wissen“ bleibt. Der Verlauf ist wie im Nachtlabor: Filter, Suche, Monate und aufklappbare Karten.' ),
			array( 'neu', '<b>Ruhige Bestätigungen</b>: Statt der grauen Browser-Fenster („Wirklich löschen?“) erscheint jetzt ein eigenes, ruhiges Fenster im Look der App.' ),
			array( 'neu', '<b>Academy</b>: ist vorerst nur für den Admin sichtbar.' ),
			array( 'neu', '<b>Beobachter: nur noch „Reality Switch“</b>: Bewusstseinsbruch, Realitätsbruch und Realitätssprung sind jetzt ein einziger Eintrag. Alle deine früheren Einträge dieser Arten zählen als Reality Switch, auch in der Auswertung, in den Abzeichen und bei „Wer hat was erlebt“. Dein Fortschritt bleibt erhalten. Bei „Worum ging es?“ wählst du wie bisher, was am besten passt.' ),
			array( 'neu', '<b>Logbuch: Bearbeiten und Löschen ohne Neuladen</b>: Einen Tagebucheintrag ändern oder löschen geht jetzt direkt in der Liste. Die Seite springt nicht mehr nach oben, und was du gerade schreibst, bleibt erhalten.' ),
			array( 'neu', '<b>Logbuch: Speichern ohne Neuladen</b>: „Speichern“ lädt die Seite nicht mehr neu. Du bleibst, wo du bist, siehst gleich „Gespeichert“, dein neuer Tagebucheintrag erscheint sofort in der Liste und das Schreibfeld ist wieder frei. Auch das automatische Speichern der Zähler ist leichter geworden.' ),
			array( 'neu', '<b>Logbuch: „Was fällt auf?“ öffnet schneller</b>: Die Auswertung wird nicht mehr bei jedem Öffnen neu berechnet, sondern nur, wenn du etwas Neues einträgst, Bausteine änderst oder ein neuer Tag beginnt.' ),
			array( 'neu', '<b>Logbuch: schneller beim Öffnen</b>: Dein Logbuch wird pro Seitenaufruf nur noch einmal geladen statt bis zu 43 Mal. Das macht Logbuch, Heute, Beobachter und Entwicklung merklich flotter, vor allem bei vielen Einträgen.' ),
			array( 'neu', '<b>Ruhepol: Moment-Check kompakter</b>: „Wie ist dein Stress gerade?“ braucht viel weniger Höhe: Stress, Thema und „Eintragen“ stehen in einer Zeile (am Handy zwei), der Erklärtext ist weg.' ),
			array( 'neu', '<b>Ruhepol: am Desktop volle Breite</b>: Auf großen Bildschirmen nutzt Ruhepol jetzt die ganze Breite, „Mein Plan“ hat größere Schrift und mehr Platz in den Feldern.' ),
			array( 'neu', '<b>Ruhepol: ein Plan statt zehn Ansichten</b>: „Mein Plan“ zeigt alle 4 Wochen an einer Stelle. Mit den Filtern siehst du nur einen Bereich oder deinen Atem-Wochenplan. Überblick und Detailpläne sind darin aufgegangen.' ),
			array( 'neu', '<b>Ruhepol: viel schneller beim Antippen</b>: Haken setzen, „Andere Übung“ und der Moment-Check laden nur noch einen Bruchteil der Daten (statt gut 200 KB jetzt etwa 17 KB). Werkzeugkasten und Mein Plan laden erst, wenn du sie öffnest.' ),
			array( 'neu', '<b>Ruhepol: Werkzeugkasten</b>: Der Text davor sagt jetzt, dass hier alle Übungen zur freien Auswahl stehen, zusätzlich zu deinem Plan.' ),
			array( 'neu', '<b>Ruhepol: deine Vorlieben bleiben im Plan</b>: Wenn du Meditation oder das Logbuch gewählt hast, werden sie nicht mehr aus dem Tag gestrichen. Meditation gibt es jetzt auch bei ganz kurzem Zeitwunsch.' ),
			array( 'neu', '<b>Ruhepol: persönliche Morgensätze</b>: Am ersten Tag jeder Woche kommt weiter der Wochensatz, an den anderen Tagen ein Satz, der zu deinen Angaben passt.' ),
			array( 'neu', '<b>Ruhepol: Plananpassung wartet auf die Woche</b>: Der Plan passt sich erst an, wenn die Woche ab dem 5. Tag genug zeigt, egal wann du den Wochen-Check ausfüllst. Nochmal ausfüllen rechnet nichts doppelt.' ),
			array( 'neu', '<b>Ruhepol: Moment-Check direkt unter dem Menü</b>: „Wie ist dein Stress gerade?“ steht jetzt gleich unter dem Menü, vor dem Plan von heute.' ),
			array( 'neu', '<b>Ruhepol: ruhigere Seite</b>: Die extra Karte mit Aufgabe und Wochensatz ist weg. Die Wochenaufgabe steht jetzt in der Karte „Deine Wochenaufgaben“, der Wochensatz ist dein „Mein Satz für heute“ im Morgenblock.' ),
			array( 'neu', '<b>Admin: Update-Link für den Schnellknopf</b>: Im Admin-Bereich unter der Versionsnummer steht jetzt dein persönlicher Update-Link. Er startet das Update direkt und funktioniert nur, wenn du als Admin angemeldet bist.' ),
			array( 'neu', '<b>Ruhepol: Aufgabe und Wochensatz unter dem Menü</b>: Der obere Block zeigt nur noch Woche, Fortschritt, Tage und das Menü. Aufgabe der Woche und Wochensatz stehen in einer eigenen Karte darunter.' ),
			array( 'neu', '<b>Ruhepol: oberer Block ruhiger</b>: Die Wochentage sind schmale Chips in einer Reihe, der Hinweis zur Stresszeit steht nicht mehr oben. Notbremse und Kacheln sind flacher.' ),
			array( 'neu', '<b>Ruhepol: Kopf und Menü in einem Block</b>: Woche, Fortschritt, Notbremse und die drei Kacheln stehen jetzt zusammen in einem flieder Feld. Das spart Platz und wirkt ruhiger.' ),
			array( 'neu', '<b>Ruhepol: Kopfbereich kompakt in Flieder</b>: Der obere Bereich ist deutlich flacher und flieder statt dunkel. Wochentitel, Fortschritt, Wochentage, Aufgabe und Satz stehen eng zusammen. Die Menü-Kacheln sind jetzt dunkellila.' ),
			array( 'neu', '<b>Ruhepol: Notfall-Satz passt besser</b>: In der Notbremse steht zuerst ein Satz, der in jeder Lage stimmt. Besondere Sätze erscheinen nur, wenn mehrere deiner Angaben dazu passen. Mit „Anderer Satz“ wechselst du durch.' ),
			array( 'neu', '<b>Ruhepol: Menü als Block</b>: Notbremse, Werkzeugkasten, Meine Pläne und Wochen-Check stehen jetzt zusammen in einem abgesetzten Menü-Feld. Das wirkt aufgeräumter.' ),
			array( 'neu', '<b>Ruhepol: Notbremse ohne doppelten Balken</b>: Beim Öffnen der Notbremse erscheint der rote Balken nur noch einmal.' ),
			array( 'neu', '<b>Werkzeugkasten: Lebensbereiche einzeln aufklappbar</b>: Jeder Lebensbereich hat jetzt seine eigene Gruppe mit Anzahl, deine Bereiche stehen zuerst. So findest du alles ohne langes Scrollen.' ),
			array( 'neu', '<b>Ruhepol: 60 kreative neue Übungen</b>: Alle Lebensbereiche haben jetzt 13 bis 16 Übungen, dazu kommen neue Ideen in den Säulen, die nicht jeder kennt: zum Beispiel Zeitlupen-Gehen, Gedanken-Wetterbericht, das Freude-Konto, Telefon-Spaziergang, Zeitkapsel-Brief, Löwengesicht oder die Familien-Ampel.' ),
			array( 'neu', '<b>Ruhepol: 40 neue Übungen</b>: Körper, Mental, Emotional, Haltung, Erholung und Herausforderung haben jetzt je 14 bis 16 Übungen im Werkzeugkasten. Dein Plan nutzt sie ebenfalls und wird dadurch abwechslungsreicher.' ),
			array( 'neu', '<b>Werkzeugkasten: alle Lebensbereiche</b>: Auch die Übungen zu Bereichen, die du nicht gewählt hast, stehen jetzt drin. Deine eigenen Bereiche stehen zuerst.' ),
			array( 'neu', '<b>Werkzeugkasten zeigt jetzt alles</b>: Auch Übungen, die intensiver sind als dein Bewegungslevel (zum Beispiel Burpees), stehen im Werkzeugkasten. Ein roter Hinweis sagt, was beachtet werden sollte. Dein Plan nimmt weiterhin nur passende Übungen.' ),
			array( 'neu', '<b>Ruhepol: ein Werkzeugkasten für alles</b>: Nervensystem, Powermoves, Körper, Mental, Emotional, Haltung, Erholung, Herausforderung und die Übungen zu deinen Lebensbereichen stehen jetzt in einem Reiter, nach Gruppen zum Aufklappen. Die Leiste hat damit drei gleich große Kacheln: Werkzeugkasten, Meine Pläne, Wochen-Check.' ),
			array( 'neu', '<b>Ruhepol: Wochen-Check ohne Pläne</b>: Beim Wechsel zwischen den Reitern schließen sich „Meine Pläne“ jetzt richtig, sodass nur der gewählte Reiter offen ist.' ),
			array( 'neu', '<b>Ruhepol: Reiter zeigen nur ihren Inhalt</b>: Öffnest du Notbremse, Werkzeugkasten, Powermoves, Meine Pläne oder Wochen-Check, verschwindet der Rest der Seite (zum Beispiel der Plan von heute). Tippst du den Reiter noch einmal an, ist alles wieder da.' ),
			array( 'neu', '<b>Ruhepol: Wochen-Check als eigene Kachel</b>: Wochen-Check und Auswertung (Verlauf) haben jetzt eine eigene Kachel in der Leiste bei Werkzeugkasten, Powermoves und Meine Pläne, damit sie nicht untergehen.' ),
			array( 'neu', '<b>Ruhepol: Kacheln direkt unter der Notbremse</b>: Werkzeugkasten, Powermoves und Meine Pläne stehen jetzt gleich unter dem roten Notbremse-Knopf.' ),
			array( 'neu', '<b>Ruhepol: neu aufgebaut</b>: Oben steht jetzt „Heute“, die Notbremse ist immer als roter Knopf da, darunter der Moment-Check. Werkzeugkasten, Powermoves und „Meine Pläne“ sind drei gleich große Kacheln. Beim Antippen bleibt alles offen, was du aufgeklappt hast.' ),
			array( 'neu', '<b>Ruhepol: persönlicher</b>: Neue Frage, wie sich Stress in deinem Körper zeigt. Wer dich unterstützt und wann dein Stress am höchsten ist, fließt jetzt in den Plan ein. Dein Zeitwunsch wird eingehalten (mit etwas Spielraum), und die Wochenaufgaben passen zu deinen Auslösern. Wer es kreislaufschonend möchte, kann das ankreuzen.' ),
			array( 'neu', '<b>Ruhepol: Plan wächst mit</b>: Nach jedem Wochen-Check passt sich der Rest des Plans an, je nachdem, wie voll oder leicht die Woche war. Übungen, die du zweimal tauschst, kommen nicht wieder. Neu: 25 Übungen für Freunde, Geld, Haushalt, Zukunft und Gesundheit.' ),
			array( 'neu', '<b>Ruhepol: Atemtraining für CO2-Toleranz und Stressresistenz</b>: Wählst du das bei deinen Wünschen, schlägt Ruhepol dir einen Atem-Wochenplan mit Stufen-Training, Atempause, CO2-Treppe, Impuls &amp; Erholung und BOLT-Test vor, nie täglich intensiv. Die anderen Bereiche bleiben dabei im Plan.' ),
			array( 'neu', '<b>Heute für dich: erledigte Bereiche gut sichtbar</b>: „Erledigte Bereiche anzeigen“ klappt die fertigen Bereiche jetzt direkt unter dem Knopf auf. Vorher standen sie an ihrer üblichen Stelle weiter oben, außerhalb des Bildschirms, sodass es aussah, als passiere nichts.' ),
			array( 'neu', '<b>Tag durchgehen: Knöpfe sauber angeordnet</b>: Bei Zählern im zweiten Durchgang stehen „Später“ und „Heute nicht“ jetzt gleich breit nebeneinander, nicht mehr „Später“ klein und „Heute nicht“ groß darunter.' ),
		),
		'2026-11-07' => array(
			array( 'neu', '<b>Alt → Neu: Suche, Filter und Auswahl wie im Nachtlabor</b>: Statt Jahr-, Monats- und Wochen-Aufklappen gibt es jetzt ein Suchfeld, Reiter nach Herkunft (Sitzungen, Themen, Beobachter), Auswahl für Jahr und Reihenfolge und den Umschalter Karten oder Liste. Am Computer steht links die Liste und rechts das Paar groß, mit Pfeilen zum Blättern. Am Handy klappt das Paar direkt unter der Karte auf.' ),
			array( 'neu', '<b>Alma weiß: als Stichpunkte</b>: Was Alma über dich gemerkt hat, steht jetzt übersichtlich nach Rubriken mit Punkten in einer farbigen Karte, nicht mehr als Gesprächstext. Bearbeiten und „Alles löschen“ sind eingeklappt. Frühere Gespräche stehen darunter (die letzten 5, der Rest auf Tipp).' ),
			array( 'neu', '<b>Meine Entwicklung: „Mein Weg“ als eigener Bereich</b>: Deine vier Punkte (Zukunftsversion, andere Version, tragende Sätze, Stärken) stehen ganz unten auf dunklem Grund mit weißen Karten, damit man sofort sieht, dass das ein eigener Bereich ist. „Mit Alma durchgehen“ steht darunter. Satz heute, Zahlen, Muster und „Wo ich stehe“ darüber behalten ihre eigenen Farben.' ),
			array( 'neu', '<b>Meine Entwicklung: neu aufgebaut wie das Nachtlabor</b>: Eine Reiterreihe (Übersicht, Sätze &amp; Stärken, Verlauf) und farbige Karten mit eigener Kopfzeile. Auf „Heute“ stehen Vorschläge, Satz des Tages, Zahlen, Muster und „Wo ich stehe“. Alles klappt auf derselben Seite auf, du springst nirgends mehr hin. Bei den Tragenden Sätzen steht Alt → Neu direkt dabei, der Verlauf zeigt Zeitleiste und Meine Tage zusammen, filterbar.' ),
			array( 'neu', '<b>Muster bei Triggern und Rückfällen</b>: In der Übersicht zählt die App, wie oft und an welchen Wochentagen Trigger und Rückfälle vorkamen. Auf Knopfdruck schreibt Alma auf, was sich wiederholt, was geholfen hat und was ein kleiner nächster Schritt wäre.' ),
			array( 'neu', '<b>Heute für dich: Mein Satz heute</b>: Jeden Tag steht einer deiner tragenden Sätze in deiner Liste. Mit einem Tipp hakst du ihn ab. Aus- und einschalten kannst du ihn bei den Einstellungen der Liste.' ),
			array( 'neu', '<b>Meine Entwicklung: klarer gegliedert</b>: Die Reiter (Mein Ziel, Wo stehe ich, Meine Tage, Mein Verlauf, Alt → Neu) und die vier goldenen Punkte stehen jetzt gemeinsam in einem Rahmen „Meine Entwicklung“. So sieht man sofort, dass sie zusammengehören.' ),
			array( 'neu', '<b>Meine Entwicklung: Alt → Neu</b>: Neuer Reiter mit der Gegenüberstellung. Links dein alter Glaubenssatz, rechts der neue tragende Satz, aus Sitzungen, Themen und Beobachter. Fehlt ein Satz, sucht Alma ihn auf Knopfdruck in deinen gespeicherten Gesprächen, du bestätigst jeden Fund.' ),
			array( 'neu', '<b>Wandel: vier Kacheln statt Zwischenseiten</b>: Alma sprechen, Entwicklung, Alma weiß und Themen stehen nebeneinander. Tippst du eine an, erscheint der Inhalt direkt darunter, nochmal tippen schließt ihn wieder.' ),
			array( 'neu', '<b>Meine Entwicklung: Alma schlägt vor, du bestätigst</b>: Neue tragende Sätze und Stärken aus Gesprächen und Sitzungen legt Alma als Vorschlag bereit. Du übernimmst sie mit einem Tipp (vorher änderbar) oder verwirfst sie. Am Ende einer Sitzung fragt Alma noch einmal nach. Frühere Sätze und Erfolge aus bisherigen Sitzungen, „Meine Tage“ und dem Klartraum-Unterricht liegen einmalig als Vorschläge bereit.' ),
			array( 'neu', '<b>Meine Entwicklung: Leiste bleibt sichtbar</b>: Zukunftsversion, Andere Version, Stärken und Tragende Sätze stehen jetzt bei jedem Reiter. Im „Mein Verlauf“ filterst du damit nach einem Punkt, und neu Dazugekommenes steht im Verlauf vorn.' ),
		),
		'2026-11-03' => array(
			array( 'neu', '<b>Ruhepol: Detailpläne für jedes Modul</b>: Körper, Mental, Emotional, Haltung, Erholung, Nervensystem, Herausforderung und Atmung haben jetzt je einen eigenen Plan über 4 Wochen, mit allen passenden Übungen pro Tag. Der Atem-Detailplan nutzt alle Atemübungen, zum Beispiel mittags 4-8-3 und abends Stufen-Training. Bei „Atmen“ kannst du einen Atemplan mit einem Tipp übernehmen (er ersetzt deinen Wochenplan) oder deinen Wochenplan löschen und neu beginnen.' ),
			array( 'neu', '<b>Logbuch, Auswertung auch ohne Zyklus</b>: Neue Kachel „So verläuft dein Tag“ mit Stimmung und Energie morgens, mittags und abends sowie bestem und schwerstem Wochentag. Wer keinen Zyklus eingetragen hat, sieht bei den Träumen jetzt „Deine Träume“ (wie oft erinnert, klar, wirr, auch nach gutem oder schlechtem Schlaf) und eine Beziehungs-Kachel ohne Zyklus.' ),
			array( 'neu', '<b>Logbuch, Auswertung klarer</b>: Die Auswertung zeigt nur noch Zusammenhänge, die Sinn ergeben und an mehreren Tagen belegt sind: Zyklus mit Stimmung, Energie und Träumen, Beziehung mit Stimmung, Energie und Zyklus sowie Ernährung (gesunde und ungesunde Kohlenhydrate, Protein, Fett und Gemüse) und Histamin mit Stimmung und Energie, heute, später am Tag und am nächsten Tag. Vergleiche brauchen jetzt mindestens 4 Tage mit und 4 Tage ohne, die Träume werden nur noch nach Zyklusphase ausgewertet.' ),
			array( 'neu', '<b>Ruhepol: Notbremse, Werkzeugkasten und Powermoves als Kacheln</b>: Die drei stehen jetzt direkt unter dem Stundenplan und sind immer mit einem Tipp offen. Die Powermoves sind neu gemischt: jede Übung bringt dich in 30 Sekunden leicht außer Atem, auch im Sitzen.' ),
			array( 'neu', '<b>Tag durchgehen: „Später“ im zweiten Durchgang</b>: Bei aufgeschobenen Aufgaben gibt es jetzt neben „Schon erledigt“ und „Heute nicht“ auch „Später“. Die Aufgabe bleibt offen und steht am Ende unter „Für später heute“.' ),
			array( 'neu', '<b>Übersicht: Reality Switch und Ruhepol</b>: Bewusstseinsbruch, Realitätsbruch und Realitätssprung sind jetzt ein Zähler: der „Reality Switch“. Deine bisherigen Einträge zählen mit. Dort, wo die zwei Zähler frei geworden sind, steht jetzt die Kachel „Ruhepol“. Sie zeigt deinen Stand von heute und öffnet das 4-Wochen-Programm.' ),
			array( 'neu', '<b>Relax, Ruhepol</b>: Das neue 4-Wochen-Programm „Vom Überlebensmodus zurück in Ruhe und Gelassenheit“. Du wählst deine 3 bis 5 belastendsten Lebensbereiche und bekommst einen persönlichen Plan mit täglichen Übungen für Nervensystem, Atmen, Körper, Gedanken und Gefühle, mit Powermoves, tragenden Sätzen und Wochenaufgaben. Dazu ein Stundenplan für alle 4 Wochen, ein Nervensystem-Werkzeugkasten, eine Stress-Notbremse, ein Moment-Check und ein Wochen-Check mit Verlauf pro Lebensbereich. Du findest ihn unter Relax im Reiter „Ruhepol“.' ),
			array( 'neu', '<b>Heute für dich: Tag durchgehen</b>: Der Knopf „Tag durchgehen“ führt dich Schritt für Schritt durch deine offenen Punkte. Zähler tippst du direkt auf der Karte hoch, Seiten wie Beobachter oder Nachtlabor öffnen sich im selben Fenster. „Später“ schiebt einen Punkt nach hinten, „Zurück“ nimmt den letzten Schritt zurück, und Aufgeschobenes kommt am Ende noch einmal dran.' ),
			array( 'neu', '<b>Atmung, Verlauf: Mini-Analyse zum BOLT-Wert</b>: Unter dem BOLT-Verlauf stehen jetzt zwei kurze Sätze: wie dein letzter Wert einzuordnen ist, wohin sich dein Schnitt der letzten Tage entwickelt und ob ein einzelner Tag herausfällt.' ),
		),
		'2026-11-02' => array(
			array( 'neu', '<b>Logbuch, Deine persönliche Auswertung: Freigabe und Verlauf</b>: Oben steht ein kurzer Erklärsatz, darunter die Auswertung. Darunter kannst du mit einem Haken „Alle Daten freigeben“ oder über einen Link zu den Einstellungen nur bestimmte Daten freigeben. Wenn du eine neue Auswertung erstellst, wird die bisherige darunter unter „Frühere Auswertungen“ gespeichert (die letzten 12).' ),
			array( 'neu', '<b>Logbuch, Deine persönliche Auswertung</b>: Die KI-Auswertung heißt jetzt so und ist in vier Kacheln gegliedert: Heute, Was auffällt, Warum das so sein kann und Deine Anregungen. Sie kennt jetzt auch Ernährung (nach Protein, Kohlenhydraten, Fett &amp; Gemüse), Sport, Trigger und Beziehung, wenn du das unter „Meine Analyse“ freigegeben hast, und nutzt die belastbaren Zusammenhänge aus „Was fällt auf?“. Die Erklärung steht jetzt aufklappbar unter „Wie funktioniert das?“.' ),
			array( 'neu', '<b>Logbuch, Was fällt auf? genauer</b>: Es werden nur noch sinnvolle Zusammenhänge gezeigt (zum Beispiel Essen mit Körper, Gefühlen und Energie, die Beziehung nur mit Zyklus, Gefühlen und Triggern). Einzelne Speisen werden nicht mehr mit allem verglichen, sondern nur die Gruppen (zum Beispiel ungesunde Kohlenhydrate); eine einzelne Speise zählt nur bei der Körperreaktion derselben Mahlzeit. Gewohnheiten wie Massage, Praxis oder Mittel erscheinen nur, wenn du sie fast täglich einträgst, weil „nicht eingetragen“ nicht „nicht gemacht“ heißt.' ),
			array( 'neu', '<b>Logbuch, Ernährung</b>: Jede Mahlzeit trägst du jetzt in vier Gruppen ein: Protein, Gesunde Kohlenhydrate, Ungesunde Kohlenhydrate und Fett &amp; Gemüse (statt Wenig, Normal, Viel). Ältere Mahlzeiten werden automatisch zugeordnet.' ),
			array( 'neu', '<b>Logbuch, Was fällt auf?</b>: Stimmung und Energie werden getrennt ausgewertet, auch für den nächsten Tag und im Tagesverlauf. Neu: „Ernährung und Energie“ (zum Beispiel ungesunde Kohlenhydrate), „Essen und Körper“ pro Mahlzeit und ein Hinweis, wenn der Zyklus mitspielen kann.' ),
		),
		'2026-11-01' => array(
			array( 'neu', '<b>Beobachter, Aspekte: Trigger im Eintragen</b>: Beim Eintragen wählst du jetzt „Wie kam der Wechsel?“: 🎭 Rolle oder Situation (zum Beispiel Chef, Restaurant, Partner) oder ⚡ Plötzlich ausgelöst. Bei „ausgelöst“ klappen die Trigger-Felder auf, ein Tippen speichert Aspektwechsel und Trigger zusammen. Der Reiter „Trigger“ entfällt: die Trigger-Liste steht unter „Eintragen“, die Trigger-Auswertung unter „Auswertung“. Alle bisherigen Trigger bleiben erhalten.' ),
			array( 'neu', '<b>Selbsterkenntnis bei Aspektwechseln und Triggern</b>: Unter jedem Eintrag schreibst du zuerst selbst auf, was dir das spiegelt und warum du dir die Situation erschaffst (dazu freiwillig Vermutung, Körper und die Stimmen von Aspekt und wahrem Selbst). Danach holst du die Kurzanalyse, die deine Sicht mit der der KI vergleicht, eine Rückfrage stellt und eine kleine Übung vorschlägt. Neu sind auch der Rückblick nach 7 und 30 Tagen, „Muster erkennen“ für die letzten 90 Tage und die Zeitlinie „Das habe ich erkannt“.' ),
			array( 'neu', '<b>Aspekte: Kurzanalyse</b>: Bei jedem Aspektwechsel gibt es jetzt wie beim Trigger einen Knopf „💡 Kurzanalyse“. Die KI schreibt drei Zeilen: was der Aspekt wollte, wie der Beobachter es von oben sieht und was eine gute Reaktion aus dem wahren Selbst gewesen wäre. Das Ergebnis bleibt am Eintrag gespeichert.' ),
			array( 'neu', '<b>Aspekte: Zuordnung in der Übersicht</b>: Hast du einem eigenen Aspekt einen Standardaspekt zugeordnet, steht er jetzt in der Eintragszeile (zum Beispiel „KI-Vorschlag (Der Kontrollierende)“). Der alte Zuordnungsblock in der Aspekt-Analyse entfällt.' ),
			array( 'neu', '<b>Aspekte: Zuordnung auch nachträglich</b>: Beim Ändern eines Aspektwechsels (✎) kannst du jetzt den Standardaspekt wählen oder von der KI vorschlagen lassen. Mit Speichern wird die Zuordnung übernommen.' ),
			array( 'neu', '<b>Zyklus: Daten statt nur Tage</b>: Beim Zyklus steht jetzt der Starttag der Periode, das Datum des Eisprungs (eingetragen oder geschätzt, dann mit „ca.“) und das erwartete Datum der nächsten Periode.' ),
			array( 'neu', '<b>Aspekte: Zuordnung beim Eintragen</b>: Trägst du einen eigenen Aspekt ein, kannst du direkt dabei den passenden Standardaspekt wählen oder von der KI vorschlagen lassen. Der Beobachter wird nie einem Aspekt zugeordnet, und Schreibweisen wie „Der Nüchterne“ und „Der nüchterne“ zählen zusammen.' ),
			array( 'neu', '<b>Alma und Luna: klarer Beginn und klares Ende</b>: Jede Sitzung und jede Stunde beginnt jetzt mit einem eigenen Startbildschirm („Sitzung beginnen“ / „Stunde beginnen“) und endet mit einer Abschlusskarte. Luna beendet ihre Lektionen selbst, sobald das Ziel erreicht ist. Mit „Pause“ kannst du jederzeit unterbrechen.' ),
			array( 'neu', '<b>Luna wie Alma</b>: kompakte Orientierungskarte mit drei Zahlenkacheln, die Kacheln „Festgehalten“, „Nachlesen“ und „Alle Schritte“ und ein roter Faden, der die laufende Stunde zusammenfasst.' ),
			array( 'neu', '<b>Logbuch: Auswahl als Kacheln</b>: Gefühle, Beziehung, Körper-Beschwerden und Reaktionen aufs Essen sind jetzt antippbare Kacheln in Gruppen, mit deutlich mehr und ausgewogeneren Stichworten (auch Histamin- und Mastzellen-Reaktionen und ungewöhnliche Beschwerden wie Nackenknacken oder brennende Augen). Deine eigenen Stichworte bleiben erhalten.' ),
			array( 'neu', '<b>Aspekte und Trigger: differenzierter</b>: „Wo, mit wem oder wann“ (jetzt auch mit Haustieren) und der Auslöser bei Triggern sind Kacheln in Gruppen, mehrere sind auswählbar. Das gilt in App, Handy-Browser und Desktop.' ),
			array( 'neu', '<b>Tagebuch am Desktop</b>: Das Schreibfeld nutzt jetzt die volle Breite.' ),
			array( 'neu', '<b>Atmen: Stufen-Training neu</b>: Es gibt jetzt ein Stufen-Training mit drei Niveaus (Einstieg, Aufbau, Intensiv). Die Zeiten passen sich deinem BOLT-Wert an, am Ende siehst du, welche Stufe du geschafft hast, und die App empfiehlt dir das passende Niveau.' ),
			array( 'neu', '<b>Atmen: 6 neue Übungen und neue Übersicht</b>: Soforthilfe 1 Minute, Wach-Atmung, Zwerchfell-Atmung, Wechselatmung, Einschlafen 4-7-8 und Summen-Atmung. Alle Übungen stehen jetzt als Kacheln in farbigen Bereichen (Schnell wirken, Beruhigen, Einschlafen, Stressresilienz, CO2-Toleranz).' ),
			array( 'neu', '<b>Atmen: zwei neue Übungen</b>: Die „CO2-Treppe“ trainiert deine CO2-Toleranz (die Atempause passt sich deinem BOLT-Wert an). „Impuls und Erholung“ trainiert deine Stressresilienz. Du findest beide unter Atmen.' ),
			array( 'neu', '<b>Atmen: Herzkohärenz</b>: 5,5 Sekunden ein, 5,5 Sekunden aus, wahlweise 5 oder 10 Minuten. Beruhigt und stärkt die Stressresistenz.' ),
		),
		'2026-10-28' => array(
			array( 'neu', '<b>Atmen: BOLT-Messung, Verlauf und Wochenplan</b>: Die neue „BOLT-Messung“ zeigt dir, wie gut du mit CO2 zurechtkommst. Unter „Dein Verlauf“ siehst du deine Werte und deine Atem-Minuten pro Woche. Im Wochenplan stellst du dir für jeden Tag Übungen zusammen, am Plantag steht oben „Heute dran“. Das Atemanhalten erfolgt jetzt immer nach dem Ausatmen.' ),
			array( 'neu', '<b>Deine Ideen für die Community</b>: Unten auf der Startseite kannst du deine Idee jetzt direkt in ein kleines Feld schreiben und mit „Idee einreichen“ abschicken.' ),
			array( 'neu', '<b>Gebündeltes Menü, genauere Fehlersuche</b>: Bleibt eine Matrixxer-Seite grau, steht auf der Übersicht jetzt, welche Funktion sie zuletzt gestartet hat.' ),
			array( 'neu', '<b>Logbuch repariert</b>: Bei Morgens, Mittags, Abends und Ganzer Tag ließ sich nichts mehr eintragen oder anklicken. Das geht wieder. Der Speichern-Knopf steht jetzt direkt unter dem Tagebuch, nicht mehr unter Daily.' ),
			array( 'neu', '<b>Community-Seite</b>: Unter „Ein Blick in die App“ gibt es jetzt den Knopf „Matrixxer App herunterladen“.' ),
			array( 'neu', '<b>Beobachter, Realitätssprünge neu geordnet</b>: Oben steht jetzt eine Karte „Heute“ mit allem, was du heute beobachtet hast, und darunter die Knöpfe zum Eintragen. Danach kommen die Empfehlung und der Verlauf deiner früheren Tage nach Jahr, Monat und Woche, genau wie bei den Aspekten. Im Wissen steht jetzt dazu, dass die Traumzeichen zusätzlich zu den drei Arten hier festgehalten werden.' ),
			array( 'neu', '<b>Traumjournal, Letzte Einträge</b>: Reiter (Alle, Nacht, Mittagsschlaf, Hypnagog) und die Liste nach Jahr, Monat und Woche stehen jetzt zusammen in einer großen Kachel. Die Erinnerungs-Mail und der Download stehen ganz unten unter der Empfehlung.' ),
			array( 'neu', '<b>Traumjournal neu aufgebaut</b>: Jeder Traum, Mittagsschlaf und Hypnagog-Moment ist jetzt ein eigener Eintrag mit Datum, Uhrzeit und der Auswahl „Wann war es?“ (Nachttraum, Mittagsschlaf, Hypnagog mittags, Hypnagog abends). Mehrere Einträge am selben Tag stehen sauber getrennt in der Liste, jeder lässt sich einzeln ändern und löschen. Mehrere Szenen in einem Traum trägst du als Sequenz 1, 2, 3 … in einem Eintrag ein. Unter dem Text gibt es vier kompakte Kacheln nebeneinander, die sich aufklappen: Schlaf, Eindrücke, „Verrückte Zeichen und Situationen“ (nur für dich) und Weitere Angaben. Deine bisherigen Einträge bleiben erhalten.' ),
			array( 'neu', '<b>Nachtlabor</b>: Das Feld „Schnelleintrag“ ist weg, dafür steht „Mein Tag im Nachtlabor“ oben, damit du direkt abhaken kannst. Bei Entspannen stehen „Klang an“ und „Starten“ nebeneinander. Im Beobachter sind die Überschriften im Wissen deutlicher, und bei Mein Fortschritt, Dankbarkeit, siehst du, wie oft du pro Tag im Zähler gezählt hast.' ),
			array( 'neu', '<b>Beobachter, Wissen und Eintragen aufgeräumt</b>: Im Reiter „Wissen“ steht jetzt oben „Allgemeines Wissen“, darunter „Wissen zu Glaubenssätzen“ (mit drei neuen Punkten) und „Wissen zu Triggern“. Unter „Glaubenssätze“ erscheint unten eine Empfehlung, erst MindShift, dann SelfMastery, dann Ultimate. Bei den Realitätssprüngen stehen die vier Knöpfe jetzt kompakt in zwei Reihen mit zwei Spalten, die doppelten „Eigenen Beobachtungen“ sind weg. Unter „Wer hat was erlebt?“ ist der neueste Eintrag mit Jahr, Monat und Woche schon aufgeklappt.' ),
			array( 'neu', '<b>Beobachter, Aspekte neu geordnet</b>: Oben steht jetzt eine Karte „Heute“. Dort trägst du den Start-Aspekt ein, danach im selben Feld jeden Wechsel (+1), und schreibst deine Beobachtung, auf Wunsch mit Häkchen „Mit der Community teilen“. Darunter kommen die Essenz und der Verlauf nach Jahr, Monat und Woche, mit Text. Die Felder nehmen jetzt deutlich längere Texte an. Neu in der Auswahl: „Beobachter (Oberaspekt)“, für das Wahrnehmen aus der übergeordneten Position.' ),
			array( 'neu', '<b>Logbuch neu geordnet</b>: Ein Menü mit den Kacheln Morgens, Mittags, Abends und Daily. Morgens, Mittags und Abends sind gleich aufgebaut: Stimmung, Energie und Gefühle, Beziehung, Körper, Lichtblicke, Ernährung, Sport und Mittel. Morgens kommen Schlaf und Zyklus dazu. Unter Daily steht die Tägliche Praxis. Wer nur einmal am Tag einträgt, nimmt den goldenen Knopf „Ganzer Tag in einem“ mit allem auf einer Karte. Verlauf, Was fällt auf? und Einstellungen stehen als schmale Zeile darunter. Alle Abschnitte sind zuerst zugeklappt, nur das Tagebuch ist offen.' ),
			array( 'neu', '<b>Logbuch, Stimmung und Energie</b>: Morgens, mittags und abends hat jetzt jeder Zeitpunkt eigene Auswahlfelder für Stimmung (Smileys), Energie (1 bis 5) und Gefühle. Alles ist freiwillig. Der Baustein „Gefühle“ ist hier mit eingezogen, deine alten Einträge und Auswertungen bleiben erhalten.' ),
		),
		'2026-10-27' => array(
			array( 'neu', '<b>Entwurf sichern</b>: Was du im Traumjournal, im Logbuch oder im Tagebuch schreibst, wird alle 30 Sekunden zwischengespeichert. Bricht etwas ab, zum Beispiel durch eine Sicherheitsabfrage, steht dein Text beim nächsten Öffnen wieder da.' ),
			array( 'neu', '<b>Empfehlungen</b>: passende Essenzen und Kurse stehen jetzt als auffällige Karte mit Bild und Knopf an den passenden Stellen, zum Beispiel im Beobachter, Logbuch, Nachtlabor, Relax und im Austausch. Was du schon hast, siehst du nicht noch einmal.' ),
			array( 'neu', '<b>Beobachter, Realitätssprünge</b>: Einträge lassen sich jetzt ändern (Art, Text, Datum, Uhrzeit) und löschen. Beim Eintragen kannst du angeben, wann es war, und den Eintrag gleich mit der Community teilen, mit Vornamen oder anonym. Unter „Alle Einträge“ stehen alle früheren nach Jahr, Monat und Woche.' ),
			array( 'neu', '<b>Beobachter, Wer hat was erlebt</b>: neuer Reiter mit den geteilten Erlebnissen der Community, getrennt nach Bewusstseinsbrüchen, Realitätsbrüchen, Realitätssprüngen und Traumzeichen im Alltag. Mit ❤ Like, „🙋 Kenne ich“ und roten neu-Markierungen. Im Austausch gibt es dafür die Kategorie „Realität“, dort können andere antworten.' ),
			array( 'neu', '<b>Beobachter, Traumzeichen im Alltag</b>: neuer Eintrag für alles, was so ungewöhnlich ist, dass du dich wundern solltest. Neu im Wissen: „Luzidität im Alltag“ mit Erklärung und Übung.' ),
			array( 'neu', '<b>Nachtlabor</b>: am Reality-Check-Zähler stehen die Knöpfe „Klartraum“, „Präluzid“ und „Traumzeichen“. Darunter zählt die Karte, wie viele davon in den letzten 7 Tagen vorkamen. Luna kennt die Zahlen.' ),
			array( 'neu', '<b>Traumjournal</b>: das Datum zeigt jetzt klar die Nacht („In der Nacht vom 25.10. auf den 26.10.“), beim Mittagsschlaf nur den Tag.' ),
			array( 'neu', '<b>Logbuch, Beziehung</b>: nur noch drei einfache Fragen, alles Weitere liegt eingeklappt unter „Genauer, wenn du magst“.' ),
			array( 'neu', '<b>Likes und Austausch</b>: ❤ Likes mit Namen für Beiträge und Antworten, Punkte und Abzeichen dafür, rote neu-Markierungen je Woche und Thema und Themen-Kacheln im Austausch.' ),
			array( 'neu', '<b>Wochenchallenge</b>: das Meditationsziel liegt jetzt bei 600 Minuten. <b>Relax</b>: die Reiter sind am Handy übersichtlicher, Symbol über dem Wort.' ),
			array( 'neu', '<b>Startseite für Besucher</b>: neu gestaltet mit großem Anmelden-Knopf, den vier Bereichen, einem Blick in die App und Fragen zum Aufklappen.' ),
		),
		'2026-10-26' => array(
			array( 'neu', '<b>Meine Entwicklung</b> (Wandel): Kacheln wie im Logbuch. Unter „Mein Ziel“ hältst du fest, wo du nach dem Kurs stehen willst (Zukunftsversion, andere Version, Stärken, tragende Sätze). Alma geht die Punkte nach jedem Überthema mit dir durch, jede Änderung bleibt mit Datum erhalten.' ),
			array( 'neu', '<b>52 Wochen Programm</b>: ein rotes +1 zeigt dir, wenn deine nächste Woche beginnt.' ),
			array( 'neu', '<b>Beobachter, Aspekte</b>: zwei neue Reiter. „Glaubenssätze“: eigene Glaubenssätze sammeln, einem Aspekt zuordnen und einen neuen Satz dazu formulieren. „Integration“: ein geführtes Gespräch mit dem Aspekt, der quer schießt, mit Vereinbarung am Ende. Beides ist nur für dich sichtbar.' ),
			array( 'neu', '<b>Beobachter, Aspekte: Trigger</b>: Neuer Reiter „⚡ Trigger“ mit Erklärung (was ist ein Trigger, warum reagiert das Ego, wie kommst du in den Beobachter), Eintragen mit Auslöser, Reaktion, Aspekt und Stärke, Liste nach Jahr, Monat, Woche und Tag und Auswertung. Trigger stehen nicht mehr im Logbuch, bisherige Einträge bleiben erhalten und erscheinen hier.' ),
			array( 'neu', '<b>Meine Analyse</b> für alle: Eine KI schreibt dir einmal alle 7 Tage eine Auswertung aus deinen eigenen Daten, kein Chat, mit Wunsch-Profil. Unter Einstellungen → KI-Analyse hakst du jede Datenquelle einzeln an. Ohne Haken liest und sendet sie nichts. Eigene Kachel in Mein Fortschritt.' ),
			array( 'neu', '<b>Mein Fortschritt</b>: Die Beobachter-Auswertungen sind jetzt vollständig dabei (Tageszeit der Wechsel, Glaubenssätze, Gespräche, eigene Beobachtungen, letzte Brüche und Sprünge).' ),
			array( 'neu', '<b>Traumjournal</b>: neuer Bereich „Schlaf“ mit Dropdowns: wie lange geschlafen, Schlafunterbrechung (wie oft, nach welcher Zeit, freiwillig oder von selbst) und wie ausgeruht. Der Kopfbereich ist kompakter.' ),
			array( 'neu', '<b>Beobachter</b>: Selbstbeobachtung („In welchem Aspekt bin ich gerade?“) mit Wechsel-Eintrag, Erfahrung teilen im Austausch (neue Kategorien Aspekte und Realitätssprünge), eigene Beobachtungen nur für dich, neues Wissen „Jeder Aspekt verhält sich anders“.' ),
		),
		'2026-10-25' => array(
			array( 'neu', '<b>Beobachter</b>: neue Kachel mit zwei Reitern. Aspekte: Rollenwechsel zählen, Wissen und Werkzeug. Realitätssprünge: Bewusstseinsbrüche, Realitätsbrüche und Realitätssprünge festhalten und auswerten.' ),
			array( 'neu', '<b>Startseite</b>: die vier Beobachter-Zähler zum Antippen stehen neben den Aufgaben, die Wochenchallenge darunter. Am Computer erscheinen sie auch oben auf jeder Unterseite.' ),
			array( 'neu', '<b>Tageskarte</b>: jetzt ein Knopf in der Hallo-Kachel, die Karte öffnet sich als Fenster.' ),
			array( 'neu', '<b>Heute für dich</b>: alles abhakbar, Zähler mit Plus, Tipp auf den Namen führt in den Bereich. Meditation, Atmen, Alma und Luna haken sich selbst ab.' ),
			array( 'neu', '<b>Mein Fortschritt</b>: die Wochenchallenge steht direkt unter den Kacheln, und in der Statistik (Heute, 7 Tage, Insgesamt) sind mehr Zahlen zu sehen.' ),
			array( 'neu', '<b>Logbuch</b>: im Zyklus lässt sich für jeden Tag eintragen, ob du intim warst.' ),
			array( 'neu', '<b>Kacheln</b>: neue Reihenfolge, Buddy ist immer sichtbar und Mein Fortschritt steht direkt vor den Einstellungen.' ),
		),
		'2026-10-23' => array(
			array( 'neu', '<b>Nachtlabor</b>: die Reiter laden ihren Inhalt direkt darunter, ohne neue Seite.' ),
			array( 'neu', '<b>Mediathek</b>: jetzt eine öffentliche Seite für alle, ohne Anmeldung, mit Kongress, Interviews, Live-Meetings, Frequenzen und binauralen Beats.' ),
			array( 'neu', '<b>Logbuch</b>: alles in kleinen Kacheln (Tagebuch, Stimmung, Körper, Zyklus, Ernährung und mehr, dazu Verlauf, Was fällt auf? und Einstellungen). Tippst du eine an, öffnet sie sich direkt darunter.' ),
			array( 'neu', '<b>Erinnerung nach einer Pause</b>: in Mein Fortschritt einschaltbar. Nach 3 Tagen ohne Besuch kommt eine freundliche Mail, nur eine pro Pause.' ),
			array( 'neu', '<b>52 Wochen Programm</b>: Start und Programm stehen jetzt an einer Stelle, die doppelte Kachel entfällt.' ),
			array( 'neu', '<b>Wochenchallenge</b>: jede Woche ein gemeinsames Ziel für die ganze Community, der Balken füllt sich sofort, wenn du zählst.' ),
			array( 'neu', '<b>52 Wochen Programm</b> (vorher Woche &amp; Journal): drei Reiter auf einer Seite: Meine Woche, Mein Journal und Community-Beiträge, ohne Seitenwechsel.' ),
			array( 'neu', '<b>Zähler</b>: Kacheln zum Hochzählen mit Plus, Reiter für Meditation, Entspannen und Atmen auf einer Seite.' ),
			array( 'neu', '<b>Mein Fortschritt</b>: Reiter für Heute, letzte 7 Tage und Insgesamt.' ),
			array( 'neu', '<b>Atmen</b>: in Stufe 3 beginnt das normale Atmen früher, nach etwa 12 Minuten.' ),
			array( 'portal', '<b>Wandel</b>: Fortschrittsbalken zeigt, wo du im Thema stehst.' ),
			array( 'portal', '<b>Klartraum-Unterricht</b>: Fortschrittsbalken, kürzere Antworten und Luna merkt sich deine Erkenntnisse und Sätze.' ),
		),
		'2026-10-22' => array(
			array( 'neu', '<b>Nachtlabor</b>: Klartraum üben mit Zählern, Entspannungs-Bildschirm, Traumjournal und Intention (die Träume-Kachel ist hier aufgegangen), Wecker-Plan, Kurve und Wochen-Lehrplan.' ),
			array( 'portal', '<b>Portal</b>: der Bereich für Tiefgänger mit AI-Mind, Wandel, Klartraum und Übungsreihen.' ),
			array( 'portal', '<b>Klartraum-Unterricht</b>: Einzelunterricht mit Luna bis zum Klartraum, mit eigenem Nachtlabor.' ),
			array( 'portal', '<b>Wandel</b>: innere Arbeit mit Alma, Schritt für Schritt.' ),
			array( 'neu', '<b>Logbuch</b>: dein privates Tagebuch für Körper, Zyklus, Ernährung und Muster.' ),
			array( 'neu', '<b>52 Wochen Programm</b>: das ganze Programm steht jetzt unten zum Aufklappen.' ),
			array( 'neu', '<b>Geschenke</b>: mit Zählern, Leveln und Abzeichen.' ),
		),
		'2026-10-21' => array(
			array( 'neu', '<b>52-Wochen-Programm</b> als eigener Bereich.' ),
			array( 'neu', '<b>Mein Fortschritt</b> mit Leveln, Abzeichen und Reise.' ),
			array( 'neu', '<b>Mediathek</b> mit Onlinekongress, Interviews und Frequenzen.' ),
			array( 'neu', '<b>Aktivierungscodes</b> für Essenzen und Transmissionen.' ),
		),
		'2026-10-20' => array(
			array( 'neu', '<b>Traumprotokoll</b> und <b>Einschlaf-Ritual</b>.' ),
			array( 'neu', '<b>Atemübungen</b> in drei Stufen.' ),
			array( 'neu', '<b>Dankbarkeit</b> als dritter Zähler.' ),
			array( 'portal', '<b>AI-Mind</b>: Fragen an Blog und Videos.' ),
		),
	);
}
function mxnw_neuester() { $k = array_keys( mxnw_liste() ); rsort( $k ); return $k ? $k[0] : ''; }
function mxnw_ungesehen() { return is_user_logged_in() && ( $n = mxnw_neuester() ) && (string) get_user_meta( get_current_user_id(), 'mxnw_gesehen', true ) < $n; }
function mxnw_css() {
	return '<style>.mxnw-in{color:#14112b!important;line-height:1.5;font-size:15.5px}.mxnw-in *{color:#14112b!important}.mxnw-in .mxnw-neu{color:#fff!important}'
		. '.mxnw-tabs{display:flex;gap:8px;margin:0 0 12px}.mxnw-tabs button{flex:1;position:relative;padding:11px 10px;border-radius:12px;border:1px solid #b9a6f5;background:#fff;color:#14112b!important;font:inherit;font-weight:800;font-size:15px;cursor:pointer}'
		. '.mxnw-tabs button[aria-selected=true]{background:#5b34d1;border-color:#5b34d1;color:#fff!important}.mxnw-in .mxnw-tabs button[aria-selected=true]{color:#fff!important}'
		. '.mxnw-in .mxnw-neu{display:inline-block;margin-left:6px;padding:1px 8px;border-radius:999px;background:#d03a38;font-size:11.5px;font-weight:800;vertical-align:middle}'
		. '.mxnw-in .mxnw-zu{display:block;box-sizing:border-box;max-width:100%;width:100%;margin:0 0 12px;padding:12px 14px;border-radius:12px;border:2px solid #c9a13b;background:#fff3d0;color:#14112b!important;font:inherit;font-weight:800;font-size:15px;cursor:pointer;box-shadow:none}.mxnw-in .mxnw-zu2{margin:14px 0 0}.mxnw-in h4{margin:14px 0 6px;font-size:15px;opacity:.85;font-weight:800}.mxnw-in ul{margin:0;padding-left:20px}.mxnw-in li{margin:0 0 7px}'
		. '.mxnw-f{display:flex;gap:12px;padding:9px 0;border-top:1px solid #d9cffa}.mxnw-f:first-child{border-top:0}.mxnw-f>span{font-size:22px;line-height:1.3}.mxnw-f b{display:block}.mxnw-f small{font-size:14.5px;display:block;opacity:.9}'
		. '.mxnw-in .mxnw-st{display:inline-block;margin-left:6px;padding:1px 8px;border-radius:999px;font-size:11.5px;font-weight:800;vertical-align:middle;background:#e5d9ff}.mxnw-in .mxnw-st.neu{background:#d8f0dc}.mxnw-in .mxnw-st.bald{background:#fdeccb}'
		. '</style>';
}
function mxnw_status( $s ) { $t = array( 'neu' => 'neu', 'test' => 'in Erprobung', 'bald' => 'bald', 'portal' => 'Portal · Frühzugang' ); return isset( $t[ $s ] ) ? ' <span class="mxnw-st ' . esc_attr( $s ) . '">' . esc_html( $t[ $s ] ) . '</span>' : ''; }
function mxnw_funktionen_liste( $ohne_portal = false ) {
	$h = '';
	foreach ( mxnw_funktionen() as $f ) { if ( $ohne_portal && 'portal' === $f[3] ) { continue; } $h .= '<div class="mxnw-f"><span>' . $f[0] . '</span><div><b>' . wp_kses( $f[1], array() ) . mxnw_status( $f[3] ) . '</b><small>' . esc_html( $f[2] ) . '</small></div></div>'; }
	return $h;
}
// Startseite fuer Besucher ohne Anmeldung: alle Kacheln als Vorschau (nicht anklickbar) und die Funktionsliste zum Aufklappen
function mxnw_gate_css() {
	static $d = false; if ( $d ) { return ''; } $d = true;
	return mxnw_css() . '<style>.mxnw-vg{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px;margin:12px 0 0;pointer-events:none;user-select:none;-webkit-user-select:none}@media(max-width:900px){.mxnw-vg{grid-template-columns:repeat(3,minmax(0,1fr))}}@media(max-width:560px){.mxnw-pb{padding:16px}.mxnw-pk h3{font-size:19px}.mxnw-vg3 .mxnw-vk{align-items:flex-start;text-align:left}.mxnw-vg3 .mxnw-vk span{font-size:11.5px}.mxnw-vg{grid-template-columns:repeat(3,minmax(0,1fr));gap:8px}.mxnw-vk{min-height:0!important;padding:10px 6px!important;border-radius:14px!important;align-items:center;text-align:center}.mxnw-vk .i{font-size:22px!important;margin-bottom:4px!important}.mxnw-vk b{font-size:12.5px!important}.mxnw-vk small{font-size:9.5px!important;margin-top:4px!important;padding:1px 6px!important;align-self:center!important}}'
		. '.mxnw-vk{display:flex;flex-direction:column;justify-content:space-between;min-height:96px;padding:12px 12px;border-radius:18px;background:#120c2e;border:1px solid rgba(255,255,255,.14);cursor:default}.mxnw-vk .i{font-size:28px;line-height:1;margin-bottom:8px}.mxnw-vk b{display:block;font-size:15.5px;line-height:1.25;color:#fff!important}.mxnw-vk small{display:inline-block;align-self:flex-start;margin-top:8px;padding:2px 8px;border-radius:999px;background:rgba(255,255,255,.14);color:#e6e1ff!important;font-size:11.5px;font-weight:700}'
		. '.mxnw-vp{background:linear-gradient(160deg,#2a1560,#120c2e)!important;border-color:rgba(243,210,122,.55)!important}.mxnw-vp span{display:block;margin-top:6px;font-size:13px;color:#e6e1ff!important;line-height:1.35}.mxnw-vg3{grid-template-columns:repeat(3,minmax(0,1fr))}.mxnw-pb{margin:22px 0 0;padding:22px;border-radius:22px;border:2px solid #e0a93a;background:linear-gradient(135deg,#1a1048,#0b0720);color:#fff}.mxnw-pk{display:flex;gap:16px;justify-content:space-between;align-items:flex-start;flex-wrap:wrap}.mxnw-pk h3{margin:0 0 6px;color:#fff!important;font-size:22px}.mxnw-pk p{margin:0;max-width:640px;color:#d9d3f5!important;line-height:1.5}.mxnw-pz{padding:7px 14px;border-radius:999px;background:linear-gradient(135deg,#f3d27a,#e0a93a);color:#2a1c00;font-weight:800;font-size:14px;white-space:nowrap}.mxnw-vh{margin:28px 0 0}.mxnw-vh h2{margin:0 0 4px}.mxnw-fa{margin:18px 0 0;border-radius:18px;border:2px solid #7c4dff;background:#efe9ff;color:#14112b}.mxnw-fa>summary{cursor:pointer;list-style:none;display:flex;justify-content:space-between;align-items:center;gap:10px;padding:18px 20px;font-weight:700;font-size:20px;color:#14112b!important}.mxnw-fa>summary small{display:block;margin-top:4px;font-size:15px;font-weight:400}.mxnw-fa>summary::-webkit-details-marker{display:none}.mxnw-fa>summary::after{content:"\25BE";transition:transform .2s}.mxnw-fa[open]>summary::after{transform:rotate(180deg)}.mxnw-fa>.mxnw-in{padding:0 18px 14px}</style>';
}
// Neue Besucher-Startseite: Beobachter und Nachtlabor groß, Logbuch und Relax mittel, alles andere klein. Links Symbol, rechts Text.
function mxnw_gate_html( $nur_bereiche = false ) {
	$gross = array(
		array( '🎭', 'Beobachter', 'Werde zum Beobachter deiner selbst. Erkenne, wann welcher Teil von dir das Steuer übernimmt, halte Trigger, Glaubenssätze und Realitätssprünge fest und lass dir Muster zeigen.', array( 'Aspekte', 'Rollenwechsel zählen', 'Trigger', 'Glaubenssätze', 'Versöhnung & Führung', 'Bewusstseinsbrüche', 'Realitätsbrüche', 'Realitätssprünge', 'Selbstbeobachtung', 'Auswertung', 'Werkzeuge' ) ),
		array( '🔬', 'Nachtlabor', 'Klartraum üben, Schritt für Schritt. Dein Traumjournal, die Intention für die Nacht, Reality-Check-Zähler, Traumzeichen, die 28-Tage-Kurve und ein Lehrplan mit einer Übung pro Woche.', array( 'Traumjournal', 'Schlaf', 'Intention', 'Reality Checks', 'Austritts-Zähler', 'Wecker-Plan', 'Entspannen', 'Traumzeichen', '28-Tage-Kurve', 'Lehrplan' ) ),
	);
	$mittel = array(
		array( '🔒', 'Logbuch', 'Dein privates Tagebuch. Nur du siehst es, und es zeigt dir, was zusammenhängt.', array( 'Tagebuch', 'Stimmung & Energie', 'Zyklus', 'Gefühle', 'Ernährung', 'Beziehung', 'Körper', 'Tägliche Praxis', 'Lichtblicke & Dank', 'Mittel', 'Verlauf', 'Was fällt auf?' ) ),
		array( '🌬', 'Relax', 'Zur Ruhe kommen mit Atemübungen, geführten Meditationen und Hypnose.', array( 'Atemübungen', 'Atemball', 'Meditation', 'Hypnose' ) ),
	);
	$klein = array(
		array( '✅', 'Heute für dich', 'Deine Liste für den Tag, mit Tageskarte' ), array( '📅', '52 Wochen Programm', 'Impuls, Aufgabe und Frage der Woche' ), array( '👤', 'Mein Fortschritt', 'Level, Abzeichen, Reise und Analyse' ), array( '🤝', 'Wochenchallenge', 'Ein gemeinsames Ziel jede Woche' ),
		array( '💬', 'Austausch & Beiträge', 'Lesen, teilen, antworten' ), array( '🔮', 'FLUX', 'Deine Frage der Woche an FLUX' ), array( '🎬', 'Mediathek', 'Kongress, Interviews, Frequenzen' ), array( '🤝', 'Buddy', 'Üben zu zweit (bald)' ),
	);
	$h = mxnw_gate_css() . '<style>.mxnw2{margin:30px 0 0}.mxnw2 h2{margin:0 0 4px}.mxnw2>p{margin:0 0 16px}.mxnw2-g{display:grid;gap:14px;margin:0 0 14px}.mxnw2-g.g2{grid-template-columns:repeat(2,minmax(0,1fr))}.mxnw2-g.g4{grid-template-columns:repeat(4,minmax(0,1fr));gap:10px}'
		. '.mxnw2-k{display:flex;gap:16px;align-items:flex-start;padding:20px;border-radius:20px;background:linear-gradient(150deg,#241257,#120c2e);border:1.5px solid rgba(243,210,122,.6);color:#fff;box-sizing:border-box}.mxnw2-k .ic{flex:none;display:flex;align-items:center;justify-content:center;width:64px;height:64px;border-radius:18px;background:rgba(255,255,255,.12);font-size:34px;line-height:1}'
		. '.mxnw2-k b{display:block;font-size:21px;line-height:1.2;color:#fff!important;margin:0 0 6px}.mxnw2-k p{margin:0 0 10px;font-size:15px;line-height:1.5;color:#e1dcf7!important}.mxnw2-k .ch{display:flex;flex-wrap:wrap;gap:6px}.mxnw2-k .ch i{font-style:normal;padding:2px 10px;border-radius:999px;background:rgba(243,210,122,.18);color:#f3d27a!important;font-size:12.5px;font-weight:700}'
		. '.mxnw2-k.m{padding:16px;border-color:rgba(255,255,255,.22);background:#120c2e}.mxnw2-k.m .ic{width:52px;height:52px;font-size:28px;border-radius:15px}.mxnw2-k.m b{font-size:18px}.mxnw2-k.m p{font-size:14px}.mxnw2-k.m .ch i{background:rgba(255,255,255,.12);color:#e6e1ff!important}'
		. '.mxnw2-s{display:flex;gap:10px;align-items:center;padding:10px 12px;border-radius:14px;background:#120c2e;border:1px solid rgba(255,255,255,.14);color:#fff;box-sizing:border-box}.mxnw2-s .ic{flex:none;font-size:24px;line-height:1}.mxnw2-s b{display:block;font-size:13.5px;line-height:1.2;color:#fff!important}.mxnw2-s span.t{display:block;margin-top:2px;font-size:11.5px;line-height:1.3;color:#cfc8ee!important}'
		. '@media(max-width:900px){.mxnw2-g.g4{grid-template-columns:repeat(2,minmax(0,1fr))}}@media(max-width:700px){.mxnw2-g.g2{grid-template-columns:1fr}.mxnw2-k{padding:16px;gap:12px}.mxnw2-k .ic{width:52px;height:52px;font-size:28px}.mxnw2-k b{font-size:19px}}@media(max-width:420px){.mxnw2-s{padding:9px 8px;gap:7px}.mxnw2-s .ic{font-size:20px}.mxnw2-s b{font-size:12.5px}.mxnw2-s span.t{font-size:10.5px}}</style>';
	$h .= '<div class="mxnw2" id="bereiche"><h2>Das erwartet dich in der Community</h2><p>' . ( $nur_bereiche ? 'Vier Bereiche, die dich durchs Jahr tragen. Alles Weitere findest du unten in der Liste.' : 'So sieht dein Bereich nach der Anmeldung aus. Die wichtigsten Bereiche stehen vorn.' ) . '</p>';
	foreach ( array( array( $gross, '' ), array( $mittel, ' m' ) ) as $reihe ) {
		$h .= '<div class="mxnw2-g g2">';
		foreach ( $reihe[0] as $x ) { $h .= '<div class="mxnw2-k' . $reihe[1] . '"><span class="ic" aria-hidden="true">' . $x[0] . '</span><div><b>' . esc_html( $x[1] ) . '</b><p>' . esc_html( $x[2] ) . '</p><div class="ch">' . implode( '', array_map( function ( $c ) { return '<i>' . esc_html( $c ) . '</i>'; }, $x[3] ) ) . '</div></div></div>'; }
		$h .= '</div>';
	}
	if ( $nur_bereiche ) { return $h . '</div>'; }
	$h .= '<div class="mxnw2-g g4">';
	foreach ( $klein as $x ) { $h .= '<div class="mxnw2-s"><span class="ic" aria-hidden="true">' . $x[0] . '</span><div><b>' . esc_html( $x[1] ) . '</b><span class="t">' . esc_html( $x[2] ) . '</span></div></div>'; }
	$h .= '</div></div>';
	$h .= '<details class="mxnw-fa"><summary><span><b>Hier findest du alle Funktionen der Community</b><small>Tippe hier: Du siehst zu jeder Kachel, was sie kann und was du damit machen kannst.</small></span></summary><div class="mxnw-in">' . mxnw_funktionen_liste() . '</div></details>';
	return $h;
}
// Portal-Hinweis: steht ganz unten auf der Besucher-Seite
function mxnw_portal_html() {
	$h = mxnw_gate_css() . '<div class="mxnw-pb"><div class="mxnw-pk"><div><h3>&#129517; Portal: für Tiefgänger</h3><p>Der vertiefende Bereich für alle, die noch tiefer gehen wollen. Er gehört nicht zur kostenlosen Community. Du kannst früh einsteigen und von Anfang an dabei sein.</p></div><span class="mxnw-pz">Frühzugang</span></div><div class="mxnw-vg mxnw-vg3">';
	foreach ( array( array( '🧠', 'AI-Mind', 'Fragen an das Wissen von Nicki und Jonathan' ), array( '🦋', 'Wandel', 'Innere Arbeit mit Alma' ), array( '🌌', 'Klartraum-Unterricht', 'Einzelunterricht mit Luna' ) ) as $x ) { $h .= '<div class="mxnw-vk mxnw-vp"><div><div class="i">' . $x[0] . '</div><b>' . esc_html( $x[1] ) . '</b><span>' . esc_html( $x[2] ) . '</span></div></div>'; }
	return $h . '</div></div>';
}
// Inhalt mit zwei Reitern
function mxnw_inhalt() {
	$ung = mxnw_ungesehen();
	$h = '<div class="mxnw-in" data-n="' . esc_attr( wp_create_nonce( 'mxnw' ) ) . '" data-u="' . esc_url( admin_url( 'admin-ajax.php' ) ) . '" data-ung="' . ( $ung ? '1' : '0' ) . '">'
		. '<button type="button" class="mxnw-zu">▴ Zuklappen</button>'
		. '<div class="mxnw-tabs" role="tablist"><button type="button" role="tab" aria-selected="true" data-t="f">Funktionen</button><button type="button" role="tab" aria-selected="false" data-t="n">Neu' . ( $ung ? '<span class="mxnw-neu">&#9679;</span>' : '' ) . '</button></div>'
		. '<div data-p="f">';
	$h .= mxnw_funktionen_liste();
	$h .= '</div><div data-p="n" hidden>';
	$l = mxnw_liste(); krsort( $l );
	foreach ( $l as $d => $items ) {
		$h .= '<h4>' . esc_html( date_i18n( 'j. F Y', strtotime( $d . ' 12:00' ) ) ) . '</h4><ul>';
		foreach ( $items as $x ) { $h .= '<li>' . wp_kses( $x[1], array( 'b' => array() ) ) . mxnw_status( $x[0] ) . '</li>'; }
		$h .= '</ul>';
	}
	$h .= '</div><button type="button" class="mxnw-zu mxnw-zu2">▴ Liste zuklappen</button></div>';
	static $js = false;
	if ( ! $js ) {
		$js = true;
		$h .= '<script>(function(){document.addEventListener("click",function(e){var z=e.target.closest&&e.target.closest(".mxnw-zu");if(z){var pp=z.closest("#mxnw-p"),kk=document.getElementById("mxnw-k");if(pp){pp.hidden=true;document.querySelectorAll("#mxnw-f,#mxnw-k").forEach(function(x){x.setAttribute("aria-expanded","false")});if(kk){kk.scrollIntoView({behavior:"smooth",block:"center"})}}else{var dd=z.closest("details.mxnw");if(dd){dd.open=false;dd.scrollIntoView({behavior:"smooth",block:"center"})}}return}var b=e.target.closest&&e.target.closest(".mxnw-tabs button");if(!b)return;var r=b.closest(".mxnw-in");r.querySelectorAll(".mxnw-tabs button").forEach(function(x){x.setAttribute("aria-selected",x===b?"true":"false")});r.querySelectorAll("[data-p]").forEach(function(p){p.hidden=p.getAttribute("data-p")!==b.getAttribute("data-t")});'
			. 'if(b.getAttribute("data-t")==="n"&&r.getAttribute("data-ung")==="1"){r.setAttribute("data-ung","0");document.querySelectorAll(".mxnw-neu,.mxnw-badge").forEach(function(x){x.remove()});var f=new FormData();f.append("action","mxnw_gesehen");f.append("n",r.getAttribute("data-n"));try{fetch(r.getAttribute("data-u"),{method:"POST",credentials:"same-origin",body:f})}catch(x){}}});})();</script>';
	}
	return $h;
}

// Kachel neben "Hallo" (App und Handy): kleine Kachel, das Feld klappt darunter über die ganze Breite auf
function mxnw_kachel() {
	if ( ! is_user_logged_in() ) { return array( '', '' ); }
	$ung = mxnw_ungesehen();
	$css = '<style>.mxa-top{display:grid;grid-template-columns:minmax(0,2fr) minmax(0,1fr);gap:10px;margin-bottom:14px;align-items:stretch}.mxa-top>.mxa-kopf{margin:0!important}'
		. '.mxa button.mxnw-k{position:relative;display:flex;flex-direction:column;justify-content:center;align-items:flex-start;gap:6px;padding:14px 12px;border-radius:22px;border:1px solid rgba(255,255,255,.14);background:radial-gradient(160px 120px at 90% 0,rgba(243,210,122,.28),transparent 70%),#0b0720;color:#fff;font:inherit;text-align:left;cursor:pointer;width:100%}'
		. '.mxa button.mxnw-k .i{font-size:26px;line-height:1}.mxa button.mxnw-k b{font-size:15.5px;line-height:1.2;color:#fff}.mxa button.mxnw-k small{font-size:12.5px;color:#cfc8ff}.mxa button.mxnw-k[aria-expanded=true]{border-color:#f3d27a}'
		. '.mxa .mxnw-k .mxnw-badge{position:absolute;top:10px;right:10px;padding:2px 8px;border-radius:999px;background:#d03a38;color:#fff;font-size:11px;font-weight:800}'
		. '.mxa .mxnw-p{margin:0 0 14px;padding:14px 16px 16px;border-radius:20px;border:1px solid #b9a6f5;background:#efe9ff}</style>';
	$k = '<button type="button" class="mxnw-k mxnw-f" id="mxnw-f" data-t="f" aria-expanded="false" aria-controls="mxnw-p"><span class="i">&#129517;</span><b>Funktionen</b><small>Antippen</small></button>'
		. '<button type="button" class="mxnw-k" id="mxnw-k" data-t="n" aria-expanded="false" aria-controls="mxnw-p"><span class="i">&#10024;</span><b>Neues</b><small>Antippen</small>' . ( $ung ? '<span class="mxnw-badge">Neu</span>' : '' ) . '</button>';
	$p = mxnw_css() . '<div class="mxnw-p" id="mxnw-p" hidden>' . mxnw_inhalt() . '</div><script>(function(){var p=document.getElementById("mxnw-p");if(!p)return;var bs=document.querySelectorAll("#mxnw-f,#mxnw-k");function an(t){var o=!p.hidden;bs.forEach(function(x){x.setAttribute("aria-expanded",(o&&x.getAttribute("data-t")===t)?"true":"false")})}bs.forEach(function(k){k.addEventListener("click",function(){var t=k.getAttribute("data-t"),tb=p.querySelector(".mxnw-tabs button[data-t="+t+"]"),akt=tb&&tb.getAttribute("aria-selected")==="true";if(!p.hidden&&akt){p.hidden=true;an(t);return}p.hidden=false;if(tb&&!akt)tb.click();an(t);p.scrollIntoView({behavior:"smooth",block:"nearest"})})});})();</script>';
	return array( $css . $k, $p );
}
// Neu-Liste (nach Datum, neueste zuerst)
function mxnw_neu_liste_html() {
	$h = ''; $l = mxnw_liste(); krsort( $l );
	foreach ( $l as $d => $items ) {
		$h .= '<h4>' . esc_html( date_i18n( 'j. F Y', strtotime( $d . ' 12:00' ) ) ) . '</h4><ul>';
		foreach ( $items as $x ) { $h .= '<li>' . wp_kses( $x[1], array( 'b' => array() ) ) . mxnw_status( $x[0] ) . '</li>'; }
		$h .= '</ul>';
	}
	return $h;
}
// Computer: Überschrift mit zwei Kacheln (Funktionen, Neu), nichts vorausgeklappt, jede Kachel klappt mit Pfeil auf und zu
function mxnw_html() {
	if ( ! is_user_logged_in() ) { return ''; }
	$ung = mxnw_ungesehen();
	$css = '<style>.mxnd{margin:0 0 14px;padding:16px 18px 18px;border-radius:20px;border:1px solid #b9a6f5;background:#efe9ff;color:#14112b;line-height:1.5}.mxnd-h{margin:0 0 12px;font-weight:800;font-size:18px;color:#14112b}'
		. '.mxnd-t{display:grid;grid-template-columns:1fr 1fr;gap:12px}.mxnd button.mxnd-k{position:relative;display:flex;align-items:center;gap:12px;min-height:64px;padding:12px 16px;border-radius:16px;border:1.5px solid #b9a6f5;background:#fff;color:#14112b;font:inherit;font-weight:800;font-size:17px;text-align:left;cursor:pointer;box-shadow:none}'
		. '.mxnd button.mxnd-k .i{font-size:26px;line-height:1}.mxnd button.mxnd-k b{flex:1;color:#14112b}.mxnd button.mxnd-k::after{content:"";flex:none;width:9px;height:9px;border-right:2.5px solid #5b34d1;border-bottom:2.5px solid #5b34d1;transform:rotate(45deg);margin:-4px 2px 0 0;transition:transform .2s}'
		. '.mxnd button.mxnd-k[aria-expanded=true]{background:#5b34d1;border-color:#5b34d1}.mxnd button.mxnd-k[aria-expanded=true] b{color:#fff}.mxnd button.mxnd-k[aria-expanded=true]::after{border-color:#fff;transform:rotate(-135deg);margin-top:4px}'
		. '.mxnd .mxnw-neu{display:inline-block;padding:1px 8px;border-radius:999px;background:#d03a38;color:#fff;font-size:11.5px;font-weight:800}.mxnd-p{margin:14px 0 0;padding:14px 16px;border-radius:16px;background:#fff;border:1px solid #d9cffa}.mxnd-p[hidden]{display:none}'
		. '@media(max-width:560px){.mxnd-t{grid-template-columns:1fr}}</style>';
	$k = '<div class="mxnd-t" role="group">'
		. '<button type="button" class="mxnd-k" id="mxnd-kf" aria-expanded="false" aria-controls="mxnd-pf"><span class="i">&#10024;</span><b>Funktionen</b></button>'
		. '<button type="button" class="mxnd-k" id="mxnd-kn" aria-expanded="false" aria-controls="mxnd-pn"><span class="i">&#127381;</span><b>Neu</b>' . ( $ung ? '<span class="mxnw-neu">Neu</span>' : '' ) . '</button></div>';
	$js = '<script>(function(){var r=document.getElementById("mxnd");if(!r)return;var ks=r.querySelectorAll(".mxnd-k");ks.forEach(function(k){k.addEventListener("click",function(){var p=document.getElementById(k.getAttribute("aria-controls")),o=p.hidden;ks.forEach(function(x){x.setAttribute("aria-expanded","false");document.getElementById(x.getAttribute("aria-controls")).hidden=true});if(o){p.hidden=false;k.setAttribute("aria-expanded","true");'
		. 'if(k.id==="mxnd-kn"&&r.getAttribute("data-ung")==="1"){r.setAttribute("data-ung","0");document.querySelectorAll(".mxnw-neu,.mxnw-badge").forEach(function(x){x.remove()});var f=new FormData();f.append("action","mxnw_gesehen");f.append("n",r.getAttribute("data-n"));try{fetch(r.getAttribute("data-u"),{method:"POST",credentials:"same-origin",body:f})}catch(x){}}}})})})();</script>';
	return mxnw_css() . $css . '<div class="mxnd" id="mxnd" data-n="' . esc_attr( wp_create_nonce( 'mxnw' ) ) . '" data-u="' . esc_url( admin_url( 'admin-ajax.php' ) ) . '" data-ung="' . ( $ung ? '1' : '0' ) . '"><div class="mxnd-h">&#10024; Funktionen der Community &amp; was neu ist</div>' . $k
		. '<div class="mxnd-p mxnw-in" id="mxnd-pf" hidden>' . mxnw_funktionen_liste() . '</div><div class="mxnd-p mxnw-in" id="mxnd-pn" hidden>' . mxnw_neu_liste_html() . '</div></div>' . $js;
}
add_action( 'wp_ajax_mxnw_gesehen', function () {
	check_ajax_referer( 'mxnw', 'n' ); update_user_meta( get_current_user_id(), 'mxnw_gesehen', mxnw_neuester() ); wp_send_json_success();
} );
// Community-Startseite: unter der letzten Kachel, über dem Ideen-Kasten (Priorität 98, der Ideen-Kasten hängt bei 99 an)
add_filter( 'the_content', function ( $c ) {
	if ( ! function_exists( 'mxco_is_page' ) || ! mxco_is_page() || ! in_the_loop() || ! is_main_query() || ! is_user_logged_in() ) { return $c; }
	if ( ! empty( $_GET['ansicht'] ) || ! empty( $_GET['bereich'] ) ) { return $c; }
	if ( function_exists( 'mxa_start_neu' ) ) { return $c; } // Funktionen & Neues stehen oben im Kopf der Startseite
	return $c . '<div style="max-width:1040px;margin:26px auto 0">' . mxnw_html() . '</div>';
}, 98 );
