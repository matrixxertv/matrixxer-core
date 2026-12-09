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
		array( '🎭', 'Beobachter', 'Werde zum Beobachter deiner selbst. Reiter Aspekte: zähle, wie oft du deine Rollen wechselst (mit Aspekt und Ort), lerne Ego, Aspekte und den Beobachter kennen, übe mit kleinen Werkzeugen, sammle Glaubenssätze und führe ein Gespräch mit dem Aspekt, der quer schießt. Reiter Trigger: halte fest, was dich getriggert hat, und lass dir einen Reaktions-Vorschlag machen. Reiter Realitätssprünge: halte Bewusstseinsbrüche, Realitätsbrüche, Realitätssprünge und Traumzeichen im Alltag fest (mit Datum, änderbar), teile sie auf Wunsch mit dem BaseCamp und lies unter „Wer hat was erlebt“, was andere erlebt haben. Dazu die Reiter Versöhnung & Führung, Wissen, Werkzeug und Auswertung. Die vier Zähler stehen auch auf der Startseite zum Antippen. Neu: die Karte „Widerstände“. Du hältst fest, wogegen sich etwas in dir wehrt, wie du ausweichst und welche Angst dahinter steckt, und löst es geführt in fünf Schritten bis zur Herzöffnung. Dazu siehst du deine Muster und den Verlauf.', 'neu' ),
		array( '🔬', 'Nachtlabor', 'Klartraum üben: Reality-Check-Zähler mit Klartraum, Präluzid und Traumzeichen, Austrittszähler, Tagesschritte, Wecker-Plan fürs Traumfenster, das komplette Traumjournal mit Schlaf, Suche und Filtern, die Intention für die Nacht, ein hypnotischer Entspannungs-Bildschirm mit Klang und deinem Satz, Traumzeichen und deine 28-Tage-Kurve mit Auswertung. Jeden Eintrag kannst du nachträglich bearbeiten.', '' ),
		array( '✨', 'Medialität', 'Trainiere deine feinen Sinne: zehn Lernbereiche mit über 100 Übungen von leicht nach schwer. Das Fundament mit Drittem Auge und Empfangszustand, dazu Hellsehen, Hellhören und Hellwissen, Hellfühlen, Aura und Energie, Telepathie, geistige Welt und Channeling, Fernwahrnehmung, Psychometrie und Telekinese. Jede Übung öffnet als Karte mit Anleitung und Timer. Bei Treffer-Übungen zieht die App verdeckt Karten, Würfel und Zielbilder und zeigt dein Ergebnis neben dem Zufallswert. Unter „Im Überblick“ findest du Trefferquote, Mein Weg, Verlauf und dein Medial-Journal.', 'neu' ),
		array( '🔎', 'Finden &amp; Verstehen', 'Archiv und Auswertung in einer Kachel. Die Suche findet alles, was du aufgeschrieben hast, egal wo: Logbuch, Trigger, Träume, Alma-Gespräche, Aspekte, Glaubenssätze, Reality Switch und mehr. Schreibe einfach ein Wort, auch mit Tippfehler, oder dazu eine Zeit wie „letzte Woche“, „im Oktober“ oder „15.11.“. Die Treffer stehen nach Bereichen sortiert und klappen direkt auf. Alles bleibt privat, nur du siehst es.', 'neu' ),
		array( '⚡', 'Schnelleintrag', 'Halte fest, was gerade ist, bevor der Moment vorbei ist: Der goldene Blitz-Knopf öffnet 16 kleine Kacheln (Aspekt, Trigger, Glaubenssatz, Widerstand, Traum, Hypnagog und Astral, Traumzeichen, Reality Switch, Erkenntnis, Wahrnehmung, Synchronizität, Notiz, Erfolg, Lichtblick, Körper, Gefühl). Ein Satz genügt, der Eintrag liegt sofort im passenden Bereich. Unter „Meine Schnelleinträge“ steht alles nach Bereich sortiert zum Ergänzen oder Abhaken.', 'neu' ),
		array( '🎓', 'Academy', 'Die Wissensbibliothek, aufgebaut wie ein Kurs, mit über 130 Lektionen in vier Bereichen: Träume und Klarträume, Astralreisen, hypnagoge Zustände und spirituelle Dissoziation, von den Grundlagen über Techniken bis zur Vertiefung. Tippe einen Bereich an, die Lektionen klappen darunter auf, und dein Fortschritt wird gezählt.', 'neu' ),
		array( '🔒', 'Logbuch', 'Dein privates Tagebuch, nur du siehst es. Alles steht auf einer Seite: Kacheln für Wie geht es mir? (Stimmung, Energie, Gefühle, Körper, Beziehung, Zyklus mit Mondphase), Frage des Tages, Tagebuch, Lichtblick, Daily und Ernährung. Jede Kachel öffnet eine Karte zum Eintragen und wird danach grün. Unten bei „Im Überblick“ findest du Farbteppich, Zahlen, Lichtblick-Glas, Mein Experiment und Fäden. „Was fällt auf?“ zeigt dir, was zusammenhängt, zum Beispiel Ernährung, Zyklus oder Schlaf mit Energie und Stimmung.', '' ),
		array( '🍽️', 'Ernährung & Supplemente', 'Dein Ernährungsplan im Logbuch, unabhängig von den üblichen Standardtabellen: Zielwerte orientiert nach Dr. Eric Berg. Sieben Ernährungsformen (Normal, Mediterran, Low Carb, Keto, Carnivore, vegetarisch, vegan) mit Kohlenhydraten netto. Unter „Mein Bedarf“ rechnet die App mit Geschlecht, Alter, Gewicht, Größe, Bewegung und Ziel. Du trägst Lebensmittel mit Alltagsmengen ein (Stück, Scheibe, Handvoll, auch halbe Portionen) und speicherst häufige Mahlzeiten als Vorlage. Die Nährwerte zeigen über 35 Werte, von Eiweiß über Vitamine und Mineralstoffe bis Omega-3, jeweils mit Minimum und Optimum. Supplemente legst du einmal an, verteilst die Anzahl über den Tag, und ihre Inhaltsstoffe zählen mit. Der Essensplan schlägt dir einen ganzen Tag vor, der möglichst alle Vitamine, Mineralstoffe und Spurenelemente deckt, passend zu Ernährungsform, Allergien und Vorlieben, und zeigt, was nur mit Supplementen erreichbar ist. Dazu intermittierendes Fasten.', 'neu' ),
		array( '🌬', 'Relax', 'Zur Ruhe kommen mit Atemübungen (Atemball, Ruhige Atmung, Tiefe Ruhe, Box-Atmung, Atempause nach Buteyko und Stufen-Trainings), geführten Meditationen mit Timer, drei kurzen gesprochenen Meditationen (je kurz und lang) und Hypnose. Hier findest du auch den Stress-Check und die Notbremse von Ruhepol.', '' ),
		array( '✅', 'Dein Tag', 'Du weißt jeden Tag, was zu tun ist: Dein Tag zeigt alles für heute als Kacheln in farbigen Bereichen (Logbuch, Beobachter, Nachtlabor, Relax, 52 Wochen und mehr). Abhaken, mit Plus zählen, Tagebuch schreiben oder eine Atemübung machst du direkt auf einer Karte, ohne die Seite zu verlassen. Erledigtes wird grau mit grünem Haken. In den Einstellungen bestimmst du, was auf deiner Liste steht. Dazu die Tageskarte mit Impuls und kleiner Übung.', '' ),
		array( '📅', '52 Wochen Programm', 'Impuls, Aufgabe und Frage der Woche, dazu dein Journal und die BaseCamp-Beiträge. Hier startest du auch das Programm. Die App schlägt dir die nächste Woche vor, und du entscheidest, ob du weitergehst oder noch bleibst. Ganz unten steht das ganze Programm zum Aufklappen.', '' ),
		array( '📈', 'Mein Fortschritt', 'Deine Auswertungen stehen direkt im jeweiligen Bereich: Logbuch, Ernährung, Selbsterkenntnis, Matrix & Realität, Nachtlabor, Relax, Ruhepol, 52 Wochen und Academy haben eine Zeile „Mein Fortschritt“ mit der wichtigsten Zahl. Sie öffnet eine Karte, die überall gleich aufgebaut ist: ein Satz, drei Zahlen, die wichtigste Grafik, dazu die Reiter Zusammenhänge und Alles im Detail. Verglichen werden die letzten 30 Tage mit den 30 davor. Auf der Startseite findest du dein Level neben deinem Namen, „Meine Woche“ mit Serie und aktiven Tagen, die Wochenchallenge und die Auswertung deiner Zähler.', '' ),
		array( '🤝', 'Wochenchallenge', 'Jede Woche zählt das ganze BaseCamp gemeinsam auf ein Ziel, zum Beispiel bewusste Momente. Jedes Plus von dir füllt den Balken auf der Startseite.', '' ),
		array( '💬', 'Austausch & Beiträge', 'Lies, was andere aus dem BaseCamp geteilt haben, teile selbst Erfahrungen und antworte. Alles steht auf einer Seite: Du wählst ein Thema (Träume & Astral, Selbsterkenntnis, Matrix & Realität, Fragen & Sonstiges, jeweils mit Anzahl der Beiträge) oder „52 Wochen“, die Liste ist nach Monaten gegliedert, und ein Tipp öffnet den Beitrag als Karte mit allen Antworten. Neue Beiträge und Antworten zeigt dir eine rote Zahl. Beiträge und Antworten kannst du liken. Die Kategorie „Matrix & Realität“ sammelt geteilte Brüche, Sprünge und Traumzeichen.', 'neu' ),
		array( '🔢', 'Zähler', 'Zähler für den Alltag auf der Startseite zum Hochzählen: Reality Check, Bewusst geworden, Dankbarkeit, Meditation, Atemübung und die vier Beobachter-Zähler.', '' ),
		array( '🔮', 'FLUX', 'Die Frage der Woche an FLUX: eine allgemeine Frage zu Themen wie Astralreisen, Matrix oder Bewusstsein (keine persönlichen Fragen).', '' ),
		array( '🔭', 'Entdecken', 'Vier kostenlose Angebote, freigeschaltet, sobald du angemeldet bist: das Seminar „Was ist die Matrix“ (ca. 8,5 Stunden), der Light Reset und ChangeNow von FLUX und die Mediathek mit Onlinekongress, Interviews, Live-Meetings, Frequenzen und binauralen Beats. Alles steht auf einer Seite: Tippst du eine Karte an, öffnet sich die Lektion oder das Video sofort oben, ohne Zwischenseiten.', 'neu' ),
		array( '🎁', 'Geschenke', 'Deine Willkommens-Geschenke für den Start, nach 3, 6 und 12 Monaten.', '' ),
		array( '🧘', 'Ruhepol', 'Dein Nervensystem-Reset, im BaseCamp enthalten, aber kostenpflichtig: Stress-Check mit Ruhepol-Wert, persönlicher 4-Wochen-Plan mit Übungen aus allen Bereichen für jeden Tag, Werkzeugkasten als Übungs-Bibliothek, 15 gesprochene Meditationen (je kurz und lang), Atemtraining und Wochen-Check. Check und Notbremse sind für alle frei.', 'portal' ),
		array( '💬', 'Tiefengespräch', 'Im BaseCamp enthalten, aber kostenpflichtig: Der Deep Dive im Beobachter hat drei geführte Gespräche. 1: Wenn dich etwas triggert, verarbeitest du es sofort, vom Aspekt über den Trigger bis zum Glaubenssatz. 2: Du gehst mit einem Aspekt in die Tiefe, von der Angst, die er tarnt, über seinen Gegenpol bis hinter die Angst. 3: Thema für Thema werden alle Glaubenssätze herausgearbeitet und geordnet. Alles wird an den richtigen Stellen festgehalten. Erstellt von Nicki und Jonathan aus ihrem Wissen, die KI führt das Gespräch.', 'portal' ),
		array( '🧭', 'Mentor Portal', 'Der Bereich für Tiefgänger im Frühzugang, er gehört nicht zum kostenlosen BaseCamp: Matrixxer AI Mind, Wandel, Klartraum mit Luna, Tiefengespräch und Ruhepol.', 'portal' ),
		array( '🧠', 'Matrixxer AI Mind', 'Fragen an das Wissen aus Blog und Videos von Nicki und Jonathan.', 'portal' ),
		array( '🦋', 'Wandel', 'Innere Arbeit mit Alma für Ego-Transformation: geführte Sitzungen und Gespräche zum Nachlesen. Themen: Selbstwert und Selbstbild, Kindheit und Familie, Ängste und Blockaden, Glaubenssätze, Ego, Anteile und Schatten, Gefühle und Körper, Weiblichkeit, Loslassen und Verlustangst, Beziehungen und Grenzen, Arbeit, Erfolg und Geld, spirituelle Entwicklung, Vertrauen und Versorgtsein, Identität und Sinn, Neu verankern.', 'portal' ),
		array( '🌌', 'Klartraum mit Luna', 'Einzelunterricht mit Luna, deiner persönlichen Traumlehrerin, Schritt für Schritt bis zum Klartraum. Erst eine Bestandsaufnahme: Was bremst dich? Dann Lektionen und Trainings zu Traumerinnerung (10 Methoden), 16 Reality Checks, Auslösern und Einschlaf-Sätzen, 10 Klartraum-Techniken und Klarträume halten. Jede Übung trainierst du mehrere Tage mit täglichem Check-in, Ranglisten zeigen, was bei dir wirkt. Luna wählt für dich einen Kernpfad aus Checks und Techniken, die übrigen sind freiwillig. Dazu der Nacht-Modus (dunkel, mit Wecker-Plan, Technik Schritt für Schritt und Traum festhalten per Tippen oder Sprache), Einschlafreisen als Audio, die gemeinsame Klartraum-Nacht, Serie und Wochenkurve, Tagesplan „Mein Tag im Kloster“, Reality-Check-Zähler, Traumzeichen und Wochenrückblick mit Luna.', 'portal' ),
	);
	return $f;
}
// Reiter "Neu": Datum => Liste von array( Status, Text ). Status: neu | test | bald | leer
function mxnw_liste() {
	return array(
		'2026-12-09' => array(
			array( 'neu', '<b>Erst verstehen</b>: Zu jedem Thema im Wandel gibt es jetzt eine aufklappbare Karte: Was ist das, wie entsteht es, wozu ist es da und was passiert, wenn man es wegdrückt. Und im Schritt mit der Situation wählst du, ob du das Gefühl gerade spürst, dich an eine Situation erinnerst oder es selten spürst. Dann führt Alma dich ruhig, ohne etwas zu erzwingen.' ),
			array( 'neu', '<b>Sätze, die dich tragen</b>: Nicht jeder Glaubenssatz ist ein Problem. Ein Satz wie „Ich glaube an vollkommene Heilung“ darf bleiben. Bei Alt → Neu tippst du auf „Der Satz trägt mich“, und er braucht keinen neuen Satz mehr. Alma erkennt solche Sätze auch im Deep Dive und lässt sie in Ruhe.' ),
			array( 'neu', '<b>Mein Audio</b>: Alma schreibt dir aus deinem Anker, deinem neuen Satz und deinem Wenn-Dann ein persönliches Audio von etwa drei Minuten. Dein Handy liest es dir mit seiner Stimme vor, im Tempo, das dir guttut.' ),
			array( 'neu', '<b>Muster-Radar und Nachtschicht</b>: Der Radar zeigt dir, was sich in deinen Wechseln und Triggern wiederholt (Tageszeit, Wochentag, Wörter). Die Nachtschicht ist eine kleine Abendrunde vor dem Schlafen mit Satz, Anker und einem Blick darauf, wie ruhig du bist.' ),
			array( 'neu', '<b>Alma im Alltag</b>: Nach einem Trigger öffnest du ein Fenster von fünf Stunden. Alma schlägt dir eine kleine Handlung vor, mit der du bewusst wechselst. Danach hältst du fest, ob du den Wechsel gewählt, beim Wechsel oder erst danach bemerkt hast, und wie lange die Erholung gedauert hat. Die Bemerken-Kurve zeigt dir über die Wochen, ob es früher kommt.' ),
			array( 'neu', '<b>Wandel mit Alma, neu aufgebaut</b>: Vor tiefen Schritten fragt Alma, wie viel Platz du gerade hast (0 bis 10), und geht in deinem Tempo. Dazu kommen die Lebenslinie als Landkarte deiner Einschnitte, zehn neue Themen für schwere Erfahrungen (zum Beispiel Verlust, Gewalt, Krankheit, Verrat, Panik und Erstarrung), Wenn-Dann-Pläne, abwechslungsreiche Sitzungen und ein Test, ob ein Thema da sein kann, ohne dich zu steuern. Für Mitglieder des Mentor Portals.' ),
		),
		'2026-12-08' => array(
			array( 'neu', '<b>Fehler melden</b>: An jeder Antwort von Alma, Luna, Cognitus und Matrixxer AI Mind sitzt jetzt ein kleines „Falsch?“. Ein Tipp öffnet eine Karte, und du meldest eine falsche Aussage oder einen Fehler, ohne den Bereich zu verlassen. Danke, damit wird das Portal besser.' ),
			array( 'neu', '<b>Astralreisen, Dissoziation und Erwachen sind offen</b>: Wer das Mentor Portal hat, kann jetzt Astralreisen mit Luna, die Dissoziation mit Cognitus und Erwachen mit Cognitus nutzen. Alle Bereiche des Mentor Portals sind damit für Mitglieder offen.' ),
		),
		'2026-12-03' => array(
			array( 'neu', '<b>Meine Analyse mit Alma</b>: Die Analyse schreibt jetzt Alma selbst, in ihrer Stimme. Alma kennt deine Analysen und knüpft in Wandel und Deep Dive daran an. Für Mitglieder des Mentor Portals.' ),
			array( 'neu', '<b>Traumdeutung mit Luna</b>: Die Traumdeutung ist jetzt ein Teil von Klartraum mit Luna (Reiter „Träume deuten“). Luna kennt dein Traumjournal und deine gespeicherten Deutungen und hilft dir im Unterricht damit. Für Mitglieder des Mentor Portals.' ),
		),
		'2026-12-01' => array(
			array( 'neu', '<b>Alma: Fundament, Prüfstein und Beweise</b>: Der Weg beginnt mit einem Fundament (Spüren, Modell, Beobachter, Stimmen, Anker). Alma kennt das ganze Wissen aus Selbsterkenntnis, und jede Sitzung fragt nach dem Aspekt hinter dem Satz. Neue Module für Beziehungen, Arbeit, Identität, Zukunftsangst und Männlichkeit sind dazugekommen. Zwei Prüfsteine mit Zahlen zeigen, was sich verändert hat, und gelöste Themen werden nach zwei und sechs Wochen noch einmal geprüft. Die Start-Übersicht heißt jetzt „Die zwei Ufer“.' ),
			array( 'neu', '<b>Klartraum mit Luna: Nacht-Modus</b>: Eine dunkle Ansicht für die Nacht mit deinem Wecker-Plan, Mild, Ssild und Wild Schritt für Schritt und einem Feld, um den Traum am Morgen sofort festzuhalten, auch per Sprache. Dazu Einschlafreisen zum Anhören, eine gemeinsame Klartraum-Nacht jeden Freitag und eine Serie, die zeigt, wie du dranbleibst.' ),
			array( 'neu', '<b>Klartraum-Lehrplan neu geordnet</b>: Eine Probenacht schon in Klasse 2, tägliche Achtsamkeit, Fehlersuche und ein Protokoll mit vier Übungswochen. Luna wählt deinen Kernpfad, die anderen Übungen bleiben freiwillig. Wer noch keinen Klartraum hatte, bekommt einen neuen Nachtplan statt eines Stopps.' ),
		),
		'2026-11-25' => array(
			array( 'neu', '<b>Finden &amp; Verstehen</b>: Eine neue Kachel neben Konto &amp; Settings mit einer Suche über alles, was du aufgeschrieben hast: Logbuch, Trigger, Träume, Alma, Aspekte und mehr. Du musst nicht wissen, wo du etwas eingetragen hast. Die Suche versteht Tippfehler, ähnliche Wörter und Zeitangaben wie „letzte Woche“ oder „im Oktober“.' ),
		),
		'2026-11-23' => array(
			array( 'neu', '<b>Farbteppich für den ganzen Monat</b>: Im Logbuch stehen Stimmung, Energie, Körper, Schlaf, Beziehung und mehr Tag für Tag untereinander, von Blau (sehr schlecht) bis Rot (sehr gut). So erkennst du auf einen Blick, was zusammenhängt.' ),
			array( 'neu', '<b>Zyklus und Gefühle an einer Stelle</b>: Bei „Wie geht es mir?“ steht jetzt, was für deinen Zyklustag typisch ist. Ein Tipp auf „Passt bei mir“ trägt es als Gefühl ein, dazu kommen Stärke und Gegenpol.' ),
			array( 'neu', '<b>Gefühle einfach eintippen</b>: Statt langer Listen tippst du jetzt ein, was du fühlst oder was dein Körper meldet. Beim Tippen erscheinen passende Wörter, und alles wird von selbst der richtigen Kategorie und dem Oberaspekt (dem inneren Anteil dahinter) zugeordnet.' ),
		),
		'2026-11-21' => array(
			array( 'neu', '<b>Schnelleintrag</b>: Der goldene Blitz-Knopf hält in Sekunden fest, was gerade ist, vom Trigger über den Glaubenssatz bis zum Traum. Unter „Meine Schnelleinträge“ ergänzt du alles später in Ruhe.' ),
			array( 'neu', '<b>Wahrnehmungen &amp; Erkenntnisse und Meine Erfolge</b>: Zwei neue Karten unter „Im Überblick“, in der Medialität und im Logbuch.' ),
			array( 'neu', '<b>Deine Uhrzeit überall</b>: Alle Uhrzeiten und der Tageswechsel richten sich jetzt nach der Zeit deines Geräts.' ),
			array( 'neu', '<b>Aspektwechsel nachtragen</b>: Tippe einen Eintrag an und stell Datum und Uhrzeit ein. Er sortiert sich von selbst richtig ein.' ),
			array( 'neu', '<b>Widerstände</b>: Eine neue Karte in der Selbsterkenntnis. Halte fest, wogegen sich etwas in dir wehrt und wie du ausweichst, und löse es geführt in fünf Schritten. Zählt bei Fortschritt, Punkten und Abzeichen mit.' ),
			array( 'neu', '<b>Medialität: Meine Erfolge</b>: Deine Highlights auf einen Blick, zum Beispiel dein bester Treffer und was du schon geschafft hast.' ),
			array( 'neu', '<b>Über 230 Gefühle zur Auswahl</b>: Siebzehn Kategorien, von „Gedrückt und schwer“ über „Abgelehnt und ungesehen“ bis „Weit und verbunden“. Die gleiche Liste gilt jetzt überall: Check-in, Logbuch, Zyklus, Widerstände und Traum.' ),
		),
		'2026-11-20' => array(
			array( 'neu', '<b>Mein tragender Satz im Logbuch</b>: Eine neue Kachel im Logbuch zeigt deinen tragenden Satz. Du kannst ihn dort festlegen, ändern, aus deinen Glaubenssätzen übernehmen und wählen, wie lange er bleibt.' ),
			array( 'neu', '<b>Zähler direkt in Mein Tag einstellen</b>: Unten in Mein Tag öffnet „Zähler einstellen“ eine Karte. Dort wählst du, welche Zähler du siehst, und stellst deine Tagesziele ein.' ),
			array( 'neu', '<b>Medialität</b>: Ein neuer Planet im BaseCamp. Zehn Lernbereiche mit über 100 Übungen: Drittes Auge, Empfangszustand, Hellsehen, Hellhören, Hellfühlen, Aura, Telepathie, geistige Welt, Fernwahrnehmung und Telekinese. Die App zieht verdeckt Karten und Zielbilder und zeigt deine Treffer neben dem Zufallswert.' ),
		),
		'2026-11-19' => array(
			array( 'neu', '<b>Mein Fortschritt, Ernährung</b>: Alle Werte zeigen jetzt die letzten 30 Tage mit Vergleich. Neu sind der Verlauf pro Woche, was du isst, Mahlzeiten und Snacks, Fasten, wie du dein Essen verträgst und wie es am selben und am nächsten Tag nachwirkt.' ),
			array( 'neu', '<b>Perfekter Tag</b>: Hast du alles in „Mein Tag“ geschafft, leuchtet der Start-Knopf golden und zeigt „Geschafft“. Perfekte Tage bekommen einen Stern im Kalender von „Meine Woche“, dazu gibt es drei neue Abzeichen.' ),
			array( 'neu', '<b>Mein Fortschritt, Logbuch</b>: Neu sind der Verlauf pro Woche, dein Tagesverlauf, deine Wochentage, deine häufigsten Gefühle, Körpergefühl, Schlafdauer und Sport mit Vergleich. Dazu siehst du, wie es dir in jeder Zyklusphase geht.' ),
			array( 'neu', '<b>Mein Fortschritt, Meine Woche</b>: Ein Kalender zeigt deine letzten 30 Tage auf einen Blick. Dazu der Vergleich der letzten 7 Tage mit den 7 davor, deine aktiven Tage pro Woche und deine stärksten Wochentage.' ),
			array( 'neu', '<b>Mein Fortschritt, Selbsterkenntnis</b>: Du siehst, wie oft du bewusst wählst, wer am Steuer ist, wie oft der Beobachter da war, deine Trigger mit Stärke und Auslösern, Glaubenssätze nach Thema und neue Zusammenhänge mit Schlaf, Meditation, Ruhepol und Träumen.' ),
			array( 'neu', '<b>Mein Fortschritt, Matrix & Realität</b>: Du siehst die vier Arten im Vergleich, was dir am häufigsten auffällt, wo und wann, und neue Zusammenhänge mit Schlaf, Stimmung, Träumen und Zählern. Die Karte „Muster & Zahlen“ ist dafür hierher umgezogen.' ),
			array( 'neu', '<b>Punkte für alles, neue Level-Grenzen</b>: Ab jetzt gibt es für alles Punkte, auch für 52 Wochen, Academy, Tagebuch, Klarträume und Beiträge. Die Level sind dafür deutlich höher gesteckt, dein Level kann deshalb zunächst niedriger sein als bisher. Alle Regeln stehen in Mein Fortschritt unter „Level &amp; Abzeichen“.' ),
			array( 'neu', '<b>Mein Fortschritt, Dranbleiben</b>: Du siehst, woher deine Punkte kommen und wann das nächste Level kommt. 52 Wochen zeigt die Aufgabe der Woche, die Academy deine nächste Lektion und die Wochenchallenge, wie du mitmachst.' ),
			array( 'neu', '<b>Mein Fortschritt, Nachtlabor und Relax & Atmen</b>: Im Nachtlabor siehst du deinen Fokus mit Stufe und deine Traumkurve der letzten 30 Tage. Bei Relax & Atmen stehen Atmen, Meditation und BOLT nebeneinander, mit deinen häufigsten Übungen und neuen Zusammenhängen.' ),
			array( 'neu', '<b>Intention im Check-in</b>: Oben steht deine Intention von gestern mit der Frage „Hat sie gewirkt?“. Darunter trägst du nur noch die Intention für heute ein und zählst sie.' ),
			array( 'neu', '<b>Alles zu deinen Zählern an einer Stelle</b>: Unter Konto &amp; Einstellungen gibt es die Kachel „Zähler“ mit vier Reitern. Du wählst für jeden Zähler, ob er in der Zähler-Karte, in Mein Tag und in der Daily-Karte im Logbuch steht, und stellst alle Tagesziele ein, jetzt auch für Intention, tragenden Satz, Aspektwechsel und Reality Switch. Unten in der Zähler-Karte führt ein Link direkt dorthin.' ),
			array( 'neu', '<b>Meine Zähler im Fortschritt</b>: Eine Zeile je Zähler zeigt, an wie vielen der letzten 30 Tage du dein Tagesziel erreicht hast. Darunter wählst du einen Zähler und siehst die 30 Tage, wann am Tag du zählst, deine Wochentage und deinen besten Tag. Neue Zusammenhänge zeigen, was die Zähler mit Träumen, Stimmung und Aspekten zu tun haben.' ),
			array( 'neu', '<b>Check-in</b>: Jede Zeile hat jetzt den Knopf „Heute nicht“. Sie bekommt dann einen grünen Haken und wandert zu „erledigt“.' ),
			array( 'neu', '<b>Zähler</b>: Zähle jetzt auch, wie oft du deine Intention für die Nacht und deinen tragenden Satz gesprochen hast. Beide erscheinen, sobald du sie gewählt und eingetragen hast.' ),
			array( 'neu', '<b>Zyklus</b>: Sobald an einem Zyklustag ein Oberaspekt erscheint, kannst du eintragen, ob du in den Gegenpol gewechselt bist. In „Mein Zyklus“ siehst du je Zyklus, ab welchem Tag es geklappt hat.' ),
			array( 'neu', '<b>Logbuch</b>: Die Kachel „Aus meinem Glas“ zeigt dir jeden Tag einen früheren Lichtblick.' ),
			array( 'neu', '<b>Matrix & Realität</b>: Einträge kannst du jetzt ändern und löschen, dazu gibt es das Feld „Wo war es?“.' ),
			array( 'neu', '<b>Logbuch, Im Überblick</b>: Drei neue Karten: „Was mir guttut“, „Mein Körper“ (Körpergefühl je Woche und was sich meldet) und „Meine Gefühle“ (was du am häufigsten fühlst). „Mein Tag bisher“ steht jetzt direkt oben im Logbuch und in Mein Tag.' ),
			array( 'neu', '<b>Was dir guttut und was dich runterzieht</b>: In Mein Fortschritt beim Logbuch stehen jetzt klare Vergleiche, zum Beispiel Schlaf, Eiweiß, Sport, Fasten oder Zyklusphase gegen Stimmung und Energie, auch am nächsten Tag. Gezeigt wird nur, was sich an mindestens 8 Tagen deutlich zeigt.' ),
			array( 'neu', '<b>Mein Tag bisher zeigt alles</b>: Im Logbuch stehen jetzt auch Mahlzeiten, Sport, Meditation, Atemübung, Zähler, dein 52-Wochen-Journal, Ruhepol und deine Beiträge aus Talk &amp; Austausch.' ),
			array( 'neu', '<b>Das neue Nachtlabor für alle</b>: Fokus wählen, Traum eintragen, Stufen, Technik, Wecker und Zeichen stehen jetzt jedem offen. Träume und Intentionen kannst du eintragen, auch wenn du das 52-Wochen-Programm noch nicht gestartet hast.' ),
			array( 'neu', '<b>Mein Tag ohne Doppeltes</b>: Was im Check-in steht, steht darunter nicht noch einmal als Kachel. Oben siehst du eine Zahl für alles, dieselbe wie in der Sonne auf der Startseite. „Schnell einrichten“ fragt jetzt alle Punkte ab, und was du abwählst, verschwindet aus deiner Liste.' ),
		),
		'2026-11-18' => array(
			array( 'neu', '<b>Gesprochene Meditationen in Ruhepol</b>: 15 kurze Meditationen mit ruhiger Stimme, jede in einer kurzen und einer langen Fassung, zum Beispiel „Dein sicherer Ort“, „4 Minuten Erden“ oder „Der stille Beobachter“. Du findest sie im Werkzeugkasten, und wer im Check Meditation gewählt hat, bekommt jeden Tag eine in den Plan. Drei davon sind für alle frei, unter Relax bei „Geführt“.' ),
			array( 'neu', '<b>Talk &amp; Austausch auf einer Seite</b>: Thema wählen, Beitrag öffnen, antworten, liken und schreiben geht jetzt ohne Neuladen. Die Themen-Auswahl zeigt, wie viele Beiträge es je Thema gibt und wo etwas neu ist. Die Liste ist nach Monaten gegliedert, der neueste Monat ist offen.' ),
			array( 'neu', '<b>Entdecken auf einer Seite</b>: Seminar, Geschenke von FLUX und Mediathek stehen jetzt als Bild-Karten auf einer einzigen Seite. Ein Tipp öffnet die Lektion oder das Video sofort oben, „Weiter ansehen“ merkt sich, wo du stehen geblieben bist.' ),
			array( 'neu', '<b>Mein Fortschritt, klar und einfach</b>: Oben steht „Meine Woche“ mit deiner Serie und dem, was diese Woche auffällt. Jeder Bereich zeigt seine wichtigste Zahl schon auf der Kachel. Jede Karte beginnt mit einem Satz und der wichtigsten Grafik, zum Beispiel deiner Traumkurve. Neu sind Zusammenhänge zwischen den Bereichen, etwa Atemübung und Stimmung, und neue Abzeichen für Träume, Ernährung, Lichtblicke und Ruhepol.' ),
			array( 'neu', '<b>Schnell einrichten, Bereich für Bereich</b>: Die Einrichtung führt dich jetzt durch Logbuch, Selbsterkenntnis, Matrix &amp; Realität, Nachtlabor, Relax und Mails. Wenn du sie wiederholst, siehst du deine aktuellen Einstellungen schon ausgewählt.' ),
			array( 'neu', '<b>Tragender Satz mit Dauer</b>: Übernimmst du einen Glaubenssatz als tragenden Satz, wählst du jetzt, wie lange er bleibt (1, 3, 7 oder 14 Tage). Unter Konto &amp; Einstellungen, Mein Tag, änderst oder beendest du ihn.' ),
			array( 'neu', '<b>Konto direkt in der App</b>: Unter Konto &amp; Einstellungen änderst du E-Mail, Passwort und Adressen jetzt direkt in der Karte „Name &amp; Zugang“. Dort siehst du auch deine Bestellungen, Kurse und Zugänge.' ),
			array( 'neu', '<b>Check-in einmal am Tag</b>: Dein Check-in ist jetzt eine einzige Liste mit allem aus Morgen, Tag und Abend, ohne Reiter.' ),
			array( 'neu', '<b>Glaubenssätze auf einer Karte</b>: Art (positiv oder negativ), Thema, Satz und bei negativen dein neuer hilfreicher Glaubenssatz, alles zusammen.' ),
			array( 'neu', '<b>Nachtragen</b>: Im Logbuch kannst du bei „Wie geht es mir?“, Tagebuch und Ernährung ein Datum wählen und vergangene Tage nachtragen.' ),
		),
		'2026-11-17' => array(
			array( 'neu', '<b>Sport im Logbuch</b>: Ist Sport in den Logbuch-Einstellungen an, gibt es im Logbuch eine Sport-Kachel (Art, Dauer, optional kcal, mehrere am Tag) und einen Punkt in „Mein Tag“.' ),
			array( 'neu', '<b>Einrichtung für Neue</b>: Beim ersten Start führen dich Karten durchs Portal. Danach beantwortest du ein paar einfache Fragen (z. B. „Lust auf Meditieren?“), und Mein Tag, Logbuch, Nachtlabor und Mails stellen sich passend ein. Unter Konto &amp; Einstellungen startest du sie mit „Schnell einrichten“ jederzeit neu.' ),
			array( 'neu', '<b>Hilfe &amp; Ideen</b>: Unter Konto &amp; Einstellungen kannst du uns jetzt direkt schreiben, wenn du Hilfe brauchst oder eine Idee hast.' ),
			array( 'neu', '<b>Zyklus: Lust und Beziehung</b>: Im Zyklus-Eintrag gibt es jetzt Lust auf Sex und Harmonie in der Beziehung mit je 5 Smileys, und die Stärke der Hintergrund-Stimmung. Die Auswertung zeigt alles pro Zyklustag.' ),
			array( 'neu', '<b>Zyklus und Hintergrund-Stimmung</b>: Im Zyklus-Eintrag tippst du an, was leise im Hintergrund mitläuft (gereizt, gedrückt, ängstlich …), auch eigene Stimmungen. Jede Stimmung gehört zu einem Aspekt, und die Auswertung zeigt dir pro Zyklustag, wer im Hintergrund da war.' ),
			array( 'neu', '<b>Supplemente vom Vortag übernehmen</b>: In Ernährung → Supplemente trägst du mit einem Tipp dieselben Mengen wie am letzten Tag ein.' ),
		),
		'2026-11-15' => array(
			array( 'neu', '<b>Anzeigename</b>: Unter Einstellungen → Konto legst du fest, wie du in Community, Austausch, App und Mails heißt, zum Beispiel nur mit dem Vornamen.' ),
			array( 'neu', '<b>Essensplan für die Woche</b>: Mit 🔄 tauschst du ein Lebensmittel nur an einem Tag gegen einen neuen Vorschlag. Unter „Noch offen“ siehst du je Stoff, welche Lebensmittel helfen und zu welcher Mahlzeit sie passen, und setzt sie mit „＋ In den Plan“ gezielt ein. Neu in Mein Bedarf: „Höchstens 4 Sachen pro Mahlzeit“. Wo das Minimum nach Dr. Berg mit deinen Lebensmitteln nicht erreichbar ist, zählt fürs Essen der offizielle Wert.' ),
			array( 'neu', '<b>Mein Bedarf</b>: Der Reiter in Ernährung ist jetzt kurz und klar: sechs Zeilen zum Aufklappen, alles speichert von selbst. Neu sind Fragen zu Krafttraining, Stress, Schlaf, Schwitzen, Sonne, Kaffee und Alkohol. Deine Antworten passen dein Minimum einzelner Stoffe an (orientiert nach Dr. Berg).' ),
			array( 'neu', '<b>Deep Dive 3: Landkarte aller Glaubenssätze</b>: Zu jedem Oberthema gibt es eine feste Liste von Unterthemen (zum Beispiel bei Sicherheit: Finanzen, Körper, Beziehung, Zuhause). Ein Gespräch nimmt sich ein Unterthema vor und geht feste Suchfragen durch, bis wirklich nichts Neues mehr kommt. Das ist keine Therapie, sondern eine Spurensuche. Unten klappst du die Landkarte aus und siehst pro Unterthema einen Fortschrittsbalken: gefundene Sätze im Verhältnis zu dem, was noch vermutet wird.' ),
			array( 'neu', '<b>Essensplan für die ganze Woche</b>: Der Essensplan rechnet jetzt auch sieben Tage zusammen. Wichtig ist, dass die Woche stimmt: Ein Tag darf viel Omega 3 haben und der nächste keins. Das Ziel sind mindestens 75 % vom Minimum nach Dr. Berg bei möglichst vielen Vitaminen und Mineralstoffen, die Kalorien dürfen dafür bis zu 50 % höher liegen. Allergien, „Mag ich nicht“ und die Regeln nach Dr. Berg gelten weiter. Am Ende siehst du, was Essen allein nicht schafft und was mit Supplementen gedeckt wäre.' ),
		),
		'2026-11-14' => array(
			array( 'neu', '<b>Essensplan</b>: Unter „Ernährung und Supplemente“ schlägt dir die App vor, was du an einem Tag essen kannst, um möglichst alle Vitamine, Mineralstoffe und Spurenelemente zu decken. Sie beachtet deine Ernährungsform, Allergien, was du nicht magst und was du besonders magst. Du bestimmst auch, wovon du gern mehr und wovon du nur wenig möchtest (zum Beispiel mehr Fleisch und Fisch, wenig Getreide und Reis). Dazu kommen der Schalter „Nach Dr. Berg“ und die Wahl, welche Mahlzeiten dein Tag hat. Einzelne Lebensmittel tauschst du mit einem Tipp, mit 🚫 kommt eines nie mehr vor, und alles lässt sich in deine Mahlzeiten übernehmen.' ),
			array( 'neu', '<b>Aspektarbeit: der Weg zur Freiheit</b>: Jeder Aspekt hat jetzt fünf Stufen (fremd, erkannt, versöhnt, geführt, frei). Unter „Die zwei Seiten“ im Beobachter trägst du direkt ein, welche Angst er tarnt, wofür er dient und was sein Gegenpol ist. „Das große Bild“ erklärt, worum es bei der Aspektarbeit geht.' ),
			array( 'neu', '<b>Deep Dive in drei Teilen</b>: 1 verarbeitet einen Trigger und hält jeden Glaubenssatz fest, der dabei auftaucht. 2 geht mit einem Aspekt in die Tiefe: Angst, Gegenpol, beide Seiten, Urangst und Freiheit. 3 arbeitet Thema für Thema alle Glaubenssätze heraus und ordnet sie Obersätzen und Aspekten zu. Dazu ein Formular mit Vorschlägen zu jedem Aspekt.' ),
			array( 'neu', '<b>Dein Lebensbild</b>: Deep Dive und Traumdeutung verbinden jetzt Logbuch, Nachtjournal, Beobachter und Ruhepol zu einem Gesamtbild. Was sie sehen dürfen, bestimmst du in den Einstellungen unter „Lebensbild“. Die Traumdeutung gehört jetzt zum Mentor Portal.' ),
			array( 'neu', '<b>Zähler als Karte</b>: Auf der Startseite tippst du auf die Zähler-Leiste, und alle Zähler öffnen sich als Karte mit großen Plus-Knöpfen.' ),
			array( 'neu', '<b>Die fünf Portale</b>: Auf der Startseite und im Mentor Portal stehen jetzt fünf Tore: Wandel, Klartraum, Matrixxer AI Mind, Astralreisen und Dissoziation. Dazu Deep Dive, Ruhepol und Traumdeutung. Deine offenen Aufgaben findest du weiter über die Sonne „Aufgaben heute“.' ),
		),
		'2026-11-13' => array(
			array( 'neu', '<b>Atemplan vorschlagen lassen</b>: Du tippst an, welche Atemübungen drin sein sollen und wie oft am Tag, und der Plan wird für dich über die Woche verteilt. Dazu wählst du Ziele (Entspannen, Aktivierung, CO2-Toleranz, Stressresilienz) und ob die BOLT-Messung täglich dabei sein soll. Jede Woche entscheidest du neu: eigener Plan, Ruhepol-Plan oder beides.' ),
			array( 'neu', '<b>Ruhepol: Datenschutz</b>: In den Einstellungen bestimmst du, ob die KI-Analyse und Alma und Luna deine Ruhepol-Zahlen lesen dürfen.' ),
			array( 'neu', '<b>Einstellungen</b>: Alles an einem Ort, nach Bereichen geordnet. Neu: Bettzeit fürs Nachtlabor und das Tagesziel jedes Zählers.' ),
			array( 'neu', '<b>Mein Fortschritt</b>: Alle Auswertungen an einem Ort, nach Bereichen geordnet. Neu dabei: Beobachter (Aspekte, Reality Switch, Trigger), Atmen und Ruhepol.' ),
			array( 'neu', '<b>Dein Check-in</b>: Morgen, Tag und Abend an einer Stelle. In „Dein Tag“ und über die Sonne „Aufgaben heute“ trägst du Traum, Schlaf, Stimmung, Startaspekt, Intention, Tagebuch, Lichtblick, Zyklus und Essen direkt ein. Es speichert sofort, nichts geht verloren. Logbuch, Beobachter und Nachtlabor sind neu aufgebaut, und alles öffnet als Karte statt als neue Seite.' ),
		),
		'2026-11-12' => array(
			array( 'neu', '<b>Entdecken</b>: Was ist die Matrix, Light Reset, ChangeNow und die Mediathek sind kostenlos, sobald du angemeldet bist.' ),
		),
		'2026-11-11' => array(
			array( 'neu', '<b>Dein Tag</b>: Die neue Tagesübersicht zeigt alles für heute in farbigen Bereichen. Aufgaben, Zähler, Tagebuch, Zyklus, Atemübungen und Einträge ins Nachtlabor machst du direkt auf einer Karte, ohne die Seite zu verlassen. Oben wechselst du zwischen Daily ToDo und Ruhepol.' ),
			array( 'neu', '<b>Aufgaben heute</b>: „Tag durchgehen“ öffnet jetzt als Fenster über der Übersicht, und die Schritte wechseln ohne neue Seite.' ),
		),
		'2026-11-10' => array(
			array( 'neu', '<b>Atemübungen</b>: Neu ist die Box-Atmung 4-4-4-4 (ein, halten, aus, halten). Sie macht ruhig und klar und steht auch in Ruhepol bei den Atemübungen.' ),
			array( 'neu', '<b>Ruhepol</b>: Die geführten Meditationen und der Meditations-Timer stehen jetzt auch in der Übungs-Bibliothek.' ),
			array( 'neu', '<b>Logbuch Essen &amp; Supplemente</b>: Ernährung und Supplemente haben jetzt eine eigene Kachel „Ernährung“ oben im Logbuch, mit vier Reitern: Mahlzeiten, Supplemente, Nährwerte und Mein Bedarf. Mengen stellst du mit Plus und Minus ein, alles speichert von selbst, und oben siehst du sofort Kalorien, Eiweiß, Kohlenhydrate und Fett. Unter „Mein Bedarf“ trägst du Ernährungsform (zum Beispiel Keto, Low Carb, vegan), Geschlecht, Alter, Gewicht, Größe und Bewegung ein, dann rechnet die App mit deinem persönlichen Tagesbedarf.' ),
			array( 'neu', '<b>Ruhepol</b>: Der Check fragt jetzt auch deine Körpersignale ab und zeigt dir deinen Ruhepol-Wert. Danach kannst du gleich deinen ersten Reset ausprobieren. Der Werkzeugkasten ist eine Übungs-Bibliothek mit Suche, Filtern und Reihen für jede Situation.' ),
			array( 'neu', '<b>Ruhepol</b>: Dein Tag steht jetzt in Bildkacheln nach Bereichen, und im Reiter Fortschritt siehst du deinen Ruhepol-Wert, deine aktuelle und längste Serie und alle gemachten Übungen. Atem-Kacheln öffnen direkt die passende Atemübung.' ),
			array( 'neu', '<b>Academy</b>: Die komplette Wissensbibliothek ist jetzt für alle im BaseCamp frei, nicht mehr nur im Mentor Portal.' ),
			array( 'neu', '<b>Ruhepol zum Ausprobieren</b>: Mach den Stress-Check und sieh deinen persönlichen Plan mit Ziel und erstem Tag. Die Notbremse ist für alle frei, der ganze 4-Wochen-Plan gehört zum Mentor Portal.' ),
		),
		'2026-11-09' => array(
			array( 'neu', '<b>Eigener Zähler</b>: Auf der Startseite legst du einen Zähler mit eigenem Namen, Symbol und Tagesziel an, oder du spiegelst einen Logbuch-Zähler wie Powermoves.' ),
		),
		'2026-11-08' => array(
			array( 'neu', '<b>Ruhepol</b>: Dein Plan wächst nach jedem Wochen-Check mit. Dazu über 100 neue Übungen, ein Werkzeugkasten für alle Lebensbereiche und ein Atemtraining für CO2-Toleranz.' ),
			array( 'neu', '<b>Nachtlabor</b>: Der Wochenrückblick steht im Traumjournal, „Träume &amp; Deutung“ ist neu geordnet.' ),
			array( 'neu', '<b>Verläufe</b>: Überall Suche nach Jahr und Monat, Einträge öffnen sich direkt in der Seite.' ),
			array( 'neu', '<b>52-Wochen-Programm</b>: Du bestimmst das Tempo und bleibst bei Bedarf in deiner Woche.' ),
			array( 'neu', '<b>Reality Switch</b>: neu aufgebaut, mit Verlauf wie bei den Aspekten.' ),
			array( 'neu', '<b>Reality Switch</b>: Bewusstseinsbruch, Realitätssprung und mehr jetzt in einem Reiter, die Zähler zeigen alle deine Einträge.' ),
			array( 'neu', '<b>Aspekte, Trigger und Reality Switch</b>: Verlauf mit Suche, Jahr und Monat und einer Detailansicht zum Ändern und Löschen.' ),
			array( 'neu', '<b>Ruhepol</b>: ein Moment-Check für deinen Stress, persönliche Morgensätze und ein Plan statt vieler Ansichten.' ),
			array( 'neu', '<b>Mein Fortschritt</b>: die aktuelle Wochenchallenge als eigene Kachel.' ),
			array( 'neu', '<b>Bestätigungen</b>: ruhige Hinweise statt grauer Browser-Fenster.' ),
			array( 'neu', '<b>Logbuch</b>: öffnet und speichert schneller, ohne Neuladen.' ),
		),
		'2026-11-07' => array(
			array( 'neu', '<b>Meine Entwicklung</b>: Alma schlägt tragende Sätze vor, du bestätigst. Dazu „Alt → Neu“ und „Mein Satz heute“.' ),
			array( 'neu', '<b>Gedächtnis</b>: Was Alma über dich gemerkt hat und alle deine Gespräche, links Liste, rechts Inhalt.' ),
			array( 'neu', '<b>Muster bei Triggern und Rückfällen</b>: die Übersicht zählt, was sich wiederholt.' ),
			array( 'neu', '<b>Alt → Neu</b>: Suche, Filter und Auswahl wie im Nachtlabor.' ),
			array( 'neu', '<b>Heute für dich</b>: „Tag durchgehen“ mit „Später“ für aufgeschobene Punkte.' ),
			array( 'neu', '<b>Wandel</b>: Alma sprechen, Entwicklung und mehr in vier Kacheln.' ),
			array( 'neu', '<b>Ruhepol</b>: Detailpläne für jedes Modul.' ),
			array( 'neu', '<b>Logbuch</b>: Auswertung auch ohne Zyklus.' ),
		),
		'2026-11-03' => array(
			array( 'neu', '<b>Ruhepol</b>: das neue 4-Wochen-Programm „Vom Überlebensmodus …“ mit Notbremse, Werkzeugkasten und Powermoves.' ),
			array( 'neu', '<b>Heute für dich</b>: „Tag durchgehen“ führt dich Schritt für Schritt durch offene Punkte.' ),
			array( 'neu', '<b>Atmung</b>: Mini-Analyse zu deinem BOLT-Wert.' ),
			array( 'neu', '<b>Logbuch</b>: „Was fällt auf?“ zeigt nur noch sinnvolle Zusammenhänge, Stimmung und Energie getrennt.' ),
			array( 'neu', '<b>Übersicht</b>: Reality Switch und Ruhepol sind jetzt dabei.' ),
		),
		'2026-11-02' => array(
			array( 'neu', '<b>Logbuch</b>: persönliche KI-Auswertung mit Freigabe und Verlauf, genauere „Was fällt auf?“-Hinweise.' ),
			array( 'neu', '<b>Ernährung</b>: Mahlzeiten in vier Gruppen eintragen.' ),
		),
		'2026-11-01' => array(
			array( 'neu', '<b>Aspekte und Trigger</b>: Kurzanalyse und Selbsterkenntnis bei jedem Eintrag, Zuordnung zu eigenen Aspekten.' ),
			array( 'neu', '<b>Alma und Luna</b>: klarer Beginn und klares Ende jeder Sitzung.' ),
			array( 'neu', '<b>Atmen</b>: Stufen-Training, Herzkohärenz, CO2-Treppe und BOLT-Messung mit Wochenplan.' ),
			array( 'neu', '<b>Zyklus</b>: Eintragen mit Daten statt nur Tagen.' ),
			array( 'neu', '<b>Atmen</b>: 6 neue Übungen, Soforthilfe in 1 Minute und neue Übersicht.' ),
			array( 'neu', '<b>Luna</b>: Orientierungskarte mit Zahlen wie bei Alma.' ),
		),
		'2026-10-28' => array(
			array( 'neu', '<b>Traumjournal</b>: neu aufgebaut, mit Reitern für Nacht, Mittagsschlaf und mehr.' ),
			array( 'neu', '<b>Beobachter</b>: Realitätssprünge und Aspekte neu geordnet.' ),
			array( 'neu', '<b>Deine Ideen für die Community</b>: unten auf der Startseite kannst du Wünsche einsenden.' ),
			array( 'neu', '<b>Entwurf sichern</b>: Was du im Traumjournal, Logbuch oder Tagebuch schreibst, geht nicht mehr verloren.' ),
			array( 'neu', '<b>BaseCamp-Seite</b>: „Ein Blick in die App“ zeigt Besuchern, was drin steckt.' ),
			array( 'neu', '<b>Logbuch</b>: Stimmung und Energie morgens, mittags und abends.' ),
			array( 'neu', '<b>Menü</b>: Gebündelt, bei Fehlern hilft jetzt eine genauere Meldung.' ),
		),
		'2026-10-27' => array(
			array( 'neu', '<b>Beobachter</b>: neue Reiter „Wer hat was erlebt“ und „Traumzeichen im Alltag“.' ),
			array( 'neu', '<b>Likes und Austausch</b>: Likes mit Namen für Beiträge und Antworten.' ),
			array( 'neu', '<b>Startseite für Besucher</b>: neu gestaltet mit großem Anmelden-Knopf.' ),
			array( 'neu', '<b>Empfehlungen</b>: passende Essenzen und Kurse als Hinweis.' ),
		),
		'2026-10-26' => array(
			array( 'neu', '<b>Meine Analyse</b>: Einmal pro Woche schreibt dir eine KI eine Auswertung aus deinen Daten.' ),
			array( 'neu', '<b>Beobachter</b>: Reiter für Glaubenssätze und Trigger.' ),
			array( 'neu', '<b>Traumjournal</b>: neuer Bereich „Schlaf“.' ),
		),
		'2026-10-25' => array(
			array( 'neu', '<b>Beobachter</b>: Aspekte, Selbstbeobachtung und Aspektwechsel zählen.' ),
			array( 'neu', '<b>Tageskarte</b> und <b>Heute für dich</b>: alles abhakbar, Zähler mit Plus.' ),
		),
		'2026-10-23' => array(
			array( 'neu', '<b>Wochenchallenge</b>: jede Woche ein gemeinsames Ziel für das ganze BaseCamp.' ),
			array( 'neu', '<b>Mediathek</b>: öffentliche Seite mit Kongress, Interviews, Live-Meetings und Frequenzen.' ),
			array( 'neu', '<b>Logbuch</b>: alles in kleinen Kacheln.' ),
			array( 'neu', '<b>Erinnerung nach einer Pause</b>: eine freundliche Mail nach 3 Tagen ohne Besuch (in Mein Fortschritt einschaltbar).' ),
			array( 'neu', '<b>Zähler</b>: Kacheln zum Hochzählen mit Plus.' ),
			array( 'portal', '<b>Wandel und Klartraum mit Luna</b>: Fortschrittsbalken, Luna merkt sich deine Erkenntnisse.' ),
		),
		'2026-10-22' => array(
			array( 'neu', '<b>Nachtlabor</b>: Klartraum üben mit Zählern, Entspannungs-Bildschirm, Traumjournal und Wecker-Plan.' ),
			array( 'portal', '<b>Mentor Portal</b>: der Bereich für Tiefgänger mit Matrixxer AI Mind, Wandel und Klartraum mit Luna.' ),
			array( 'neu', '<b>Logbuch</b>: dein privates Tagebuch für Körper, Zyklus, Ernährung und Muster.' ),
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
			array( 'portal', '<b>Matrixxer AI Mind</b>: Fragen an Blog und Videos.' ),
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
function mxnw_status( $s ) { $t = array( 'neu' => 'neu', 'test' => 'in Erprobung', 'bald' => 'bald', 'portal' => 'Mentor Portal · Frühzugang' ); return isset( $t[ $s ] ) ? ' <span class="mxnw-st ' . esc_attr( $s ) . '">' . esc_html( $t[ $s ] ) . '</span>' : ''; }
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
		array( '🔬', 'Nachtlabor', 'Klartraum üben, Schritt für Schritt. Dein Traumjournal, die Intention für die Nacht, Reality-Check-Zähler, Traumzeichen und die 28-Tage-Kurve. Das Wissen dazu steht in der Academy.', array( 'Traumjournal', 'Schlaf', 'Intention', 'Reality Checks', 'Austritts-Zähler', 'Wecker-Plan', 'Entspannen', 'Traumzeichen', '28-Tage-Kurve' ) ),
	);
	$mittel = array(
		array( '🔒', 'Logbuch', 'Dein privates Tagebuch. Nur du siehst es, und es zeigt dir, was zusammenhängt.', array( 'Tagebuch', 'Stimmung & Energie', 'Zyklus', 'Gefühle', 'Ernährung', 'Beziehung', 'Körper', 'Tägliche Praxis', 'Lichtblicke & Dank', 'Supplemente', 'Verlauf', 'Was fällt auf?' ) ),
		array( '🌬', 'Relax', 'Zur Ruhe kommen mit Atemübungen, geführten Meditationen und Hypnose.', array( 'Atemübungen', 'Atemball', 'Meditation', 'Hypnose' ) ),
	);
	$klein = array(
		array( '✅', 'Heute für dich', 'Deine Liste für den Tag, mit Tageskarte' ), array( '📅', '52 Wochen Programm', 'Impuls, Aufgabe und Frage der Woche' ), array( '👤', 'Mein Fortschritt', 'Level, Abzeichen, Reise und Analyse' ), array( '🤝', 'Wochenchallenge', 'Ein gemeinsames Ziel jede Woche' ),
		array( '💬', 'Austausch & Beiträge', 'Lesen, teilen, antworten' ), array( '🔮', 'FLUX', 'Deine Frage der Woche an FLUX' ), array( '🎬', 'Mediathek', 'Kongress, Interviews, Frequenzen' ),
	);
	$h = mxnw_gate_css() . '<style>.mxnw2{margin:30px 0 0}.mxnw2 h2{margin:0 0 4px}.mxnw2>p{margin:0 0 16px}.mxnw2-g{display:grid;gap:14px;margin:0 0 14px}.mxnw2-g.g2{grid-template-columns:repeat(2,minmax(0,1fr))}.mxnw2-g.g4{grid-template-columns:repeat(4,minmax(0,1fr));gap:10px}'
		. '.mxnw2-k{display:flex;gap:16px;align-items:flex-start;padding:20px;border-radius:20px;background:linear-gradient(150deg,#241257,#120c2e);border:1.5px solid rgba(243,210,122,.6);color:#fff;box-sizing:border-box}.mxnw2-k .ic{flex:none;display:flex;align-items:center;justify-content:center;width:64px;height:64px;border-radius:18px;background:rgba(255,255,255,.12);font-size:34px;line-height:1}'
		. '.mxnw2-k b{display:block;font-size:21px;line-height:1.2;color:#fff!important;margin:0 0 6px}.mxnw2-k p{margin:0 0 10px;font-size:15px;line-height:1.5;color:#e1dcf7!important}.mxnw2-k .ch{display:flex;flex-wrap:wrap;gap:6px}.mxnw2-k .ch i{font-style:normal;padding:2px 10px;border-radius:999px;background:rgba(243,210,122,.18);color:#f3d27a!important;font-size:12.5px;font-weight:700}'
		. '.mxnw2-k.m{padding:16px;border-color:rgba(255,255,255,.22);background:#120c2e}.mxnw2-k.m .ic{width:52px;height:52px;font-size:28px;border-radius:15px}.mxnw2-k.m b{font-size:18px}.mxnw2-k.m p{font-size:14px}.mxnw2-k.m .ch i{background:rgba(255,255,255,.12);color:#e6e1ff!important}'
		. '.mxnw2-s{display:flex;gap:10px;align-items:center;padding:10px 12px;border-radius:14px;background:#120c2e;border:1px solid rgba(255,255,255,.14);color:#fff;box-sizing:border-box}.mxnw2-s .ic{flex:none;font-size:24px;line-height:1}.mxnw2-s b{display:block;font-size:13.5px;line-height:1.2;color:#fff!important}.mxnw2-s span.t{display:block;margin-top:2px;font-size:11.5px;line-height:1.3;color:#cfc8ee!important}'
		. '@media(max-width:900px){.mxnw2-g.g4{grid-template-columns:repeat(2,minmax(0,1fr))}}@media(max-width:700px){.mxnw2-g.g2{grid-template-columns:1fr}.mxnw2-k{padding:16px;gap:12px}.mxnw2-k .ic{width:52px;height:52px;font-size:28px}.mxnw2-k b{font-size:19px}}@media(max-width:420px){.mxnw2-s{padding:9px 8px;gap:7px}.mxnw2-s .ic{font-size:20px}.mxnw2-s b{font-size:12.5px}.mxnw2-s span.t{font-size:10.5px}}</style>';
	$h .= '<div class="mxnw2" id="bereiche"><h2>Das erwartet dich im BaseCamp</h2><p>' . ( $nur_bereiche ? 'Vier Bereiche, die dich durchs Jahr tragen. Alles Weitere findest du unten in der Liste.' : 'So sieht dein Bereich nach der Anmeldung aus. Die wichtigsten Bereiche stehen vorn.' ) . '</p>';
	foreach ( array( array( $gross, '' ), array( $mittel, ' m' ) ) as $reihe ) {
		$h .= '<div class="mxnw2-g g2">';
		foreach ( $reihe[0] as $x ) { $h .= '<div class="mxnw2-k' . $reihe[1] . '"><span class="ic" aria-hidden="true">' . $x[0] . '</span><div><b>' . esc_html( $x[1] ) . '</b><p>' . esc_html( $x[2] ) . '</p><div class="ch">' . implode( '', array_map( function ( $c ) { return '<i>' . esc_html( $c ) . '</i>'; }, $x[3] ) ) . '</div></div></div>'; }
		$h .= '</div>';
	}
	if ( $nur_bereiche ) { return $h . '</div>'; }
	$h .= '<div class="mxnw2-g g4">';
	foreach ( $klein as $x ) { $h .= '<div class="mxnw2-s"><span class="ic" aria-hidden="true">' . $x[0] . '</span><div><b>' . esc_html( $x[1] ) . '</b><span class="t">' . esc_html( $x[2] ) . '</span></div></div>'; }
	$h .= '</div></div>';
	$h .= '<details class="mxnw-fa"><summary><span><b>Hier findest du alle Funktionen des BaseCamps</b><small>Tippe hier: Du siehst zu jeder Kachel, was sie kann und was du damit machen kannst.</small></span></summary><div class="mxnw-in">' . mxnw_funktionen_liste() . '</div></details>';
	return $h;
}
// Mentor-Portal-Hinweis: steht ganz unten auf der Besucher-Seite
function mxnw_portal_html() {
	$h = mxnw_gate_css() . '<div class="mxnw-pb"><div class="mxnw-pk"><div><h3>&#129517; Mentor Portal: für Tiefgänger</h3><p>Der vertiefende Bereich für alle, die noch tiefer gehen wollen. Er gehört nicht zum kostenlosen BaseCamp. Du kannst früh einsteigen und von Anfang an dabei sein.</p></div><span class="mxnw-pz">Frühzugang</span></div><div class="mxnw-vg mxnw-vg3">';
	foreach ( array( array( '🧠', 'Matrixxer AI Mind', 'Fragen an das Wissen von Nicki und Jonathan' ), array( '🦋', 'Wandel', 'Innere Arbeit mit Alma' ), array( '🌌', 'Klartraum mit Luna', 'Einzelunterricht mit Luna' ) ) as $x ) { $h .= '<div class="mxnw-vk mxnw-vp"><div><div class="i">' . $x[0] . '</div><b>' . esc_html( $x[1] ) . '</b><span>' . esc_html( $x[2] ) . '</span></div></div>'; }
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
		. '.mxa .mxnw-k .mxnw-badge{position:absolute;top:10px;right:10px;box-sizing:border-box;min-width:22px;height:22px;line-height:22px;padding:0 6px;text-align:center;border-radius:999px;background:#d03a38;color:#fff;font-size:12px;font-weight:800;z-index:3}'
		. '.mxa .mxnw-p{margin:0 0 14px;padding:14px 16px 16px;border-radius:20px;border:1px solid #b9a6f5;background:#efe9ff}</style>';
	$k = '<button type="button" class="mxnw-k mxnw-f" id="mxnw-f" data-t="f" aria-expanded="false" aria-controls="mxnw-p"><span class="i">&#129517;</span><b>Funktionen</b><small>Antippen</small></button>'
		. '<button type="button" class="mxnw-k" id="mxnw-k" data-t="n" aria-expanded="false" aria-controls="mxnw-p"><span class="i">&#10024;</span><b>Neues</b><small>Antippen</small>' . ( $ung ? '<span class="mxnw-badge">+1</span>' : '' ) . '</button>';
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
		. '.mxnd .mxnw-neu{display:inline-block;padding:1px 8px;border-radius:999px;background:#d03a38;color:#fff;font-size:11.5px;font-weight:800}.mxnd button.mxnd-k .mxnw-neu{position:absolute;top:-9px;right:-7px;box-sizing:border-box;min-width:24px;height:24px;line-height:24px;padding:0 7px;text-align:center;font-size:12.5px;box-shadow:0 0 0 3px #efe9ff;z-index:3}.mxnd-p{margin:14px 0 0;padding:14px 16px;border-radius:16px;background:#fff;border:1px solid #d9cffa}.mxnd-p[hidden]{display:none}'
		. '@media(max-width:560px){.mxnd-t{grid-template-columns:1fr}}</style>';
	$k = '<div class="mxnd-t" role="group">'
		. '<button type="button" class="mxnd-k" id="mxnd-kf" aria-expanded="false" aria-controls="mxnd-pf"><span class="i">&#10024;</span><b>Funktionen</b></button>'
		. '<button type="button" class="mxnd-k" id="mxnd-kn" aria-expanded="false" aria-controls="mxnd-pn"><span class="i">&#127381;</span><b>Neu</b>' . ( $ung ? '<span class="mxnw-neu">+1</span>' : '' ) . '</button></div>';
	$js = '<script>(function(){var r=document.getElementById("mxnd");if(!r)return;var ks=r.querySelectorAll(".mxnd-k");ks.forEach(function(k){k.addEventListener("click",function(){var p=document.getElementById(k.getAttribute("aria-controls")),o=p.hidden;ks.forEach(function(x){x.setAttribute("aria-expanded","false");document.getElementById(x.getAttribute("aria-controls")).hidden=true});if(o){p.hidden=false;k.setAttribute("aria-expanded","true");'
		. 'if(k.id==="mxnd-kn"&&r.getAttribute("data-ung")==="1"){r.setAttribute("data-ung","0");document.querySelectorAll(".mxnw-neu,.mxnw-badge").forEach(function(x){x.remove()});var f=new FormData();f.append("action","mxnw_gesehen");f.append("n",r.getAttribute("data-n"));try{fetch(r.getAttribute("data-u"),{method:"POST",credentials:"same-origin",body:f})}catch(x){}}}})})})();</script>';
	return mxnw_css() . $css . '<div class="mxnd" id="mxnd" data-n="' . esc_attr( wp_create_nonce( 'mxnw' ) ) . '" data-u="' . esc_url( admin_url( 'admin-ajax.php' ) ) . '" data-ung="' . ( $ung ? '1' : '0' ) . '"><div class="mxnd-h">&#10024; Funktionen des BaseCamps &amp; was neu ist</div>' . $k
		. '<div class="mxnd-p mxnw-in" id="mxnd-pf" hidden>' . mxnw_funktionen_liste() . '</div><div class="mxnd-p mxnw-in" id="mxnd-pn" hidden>' . mxnw_neu_liste_html() . '</div></div>' . $js;
}
add_action( 'wp_ajax_mxnw_gesehen', function () {
	check_ajax_referer( 'mxnw', 'n' ); update_user_meta( get_current_user_id(), 'mxnw_gesehen', mxnw_neuester() ); wp_send_json_success();
} );
// BaseCamp-Startseite: unter der letzten Kachel, über dem Ideen-Kasten (Priorität 98, der Ideen-Kasten hängt bei 99 an)
add_filter( 'the_content', function ( $c ) {
	if ( ! function_exists( 'mxco_is_page' ) || ! mxco_is_page() || ! in_the_loop() || ! is_main_query() || ! is_user_logged_in() ) { return $c; }
	if ( ! empty( $_GET['ansicht'] ) || ! empty( $_GET['bereich'] ) ) { return $c; }
	if ( function_exists( 'mxa_start_neu' ) ) { return $c; } // Funktionen & Neues stehen oben im Kopf der Startseite
	return $c . '<div style="max-width:1040px;margin:26px auto 0">' . mxnw_html() . '</div>';
}, 98 );
