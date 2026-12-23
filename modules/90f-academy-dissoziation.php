<?php
/**
 * Matrixxer Core: Academy, Bereich Spirituelle Dissoziation (fester Text von Nicki & Jonathan). Kapitel und Lektionen in der Reihenfolge der Anzeige.
 * Felder je Lektion: id (fest, daran hängt der Fortschritt), t = Titel, p = Absätze, tech = Techniken (Name, Text, Tipp), ue = Übung.
 */
defined( 'ABSPATH' ) || exit;

function mxacd_c_dissoziation() {
	return array(
		'icon' => '🧘', 'titel' => 'Spirituelle Dissoziation', 'sub' => 'Gedankenstille, Beobachter und die fünf Tiefen', 'farbe' => '#a8641a',
		'intro' => 'Das Denken anhalten, den Beobachter erreichen und Tiefe für Tiefe in erweiterte Bewusstseinszustände gehen: Hier lernst du die Technik, die wir für die Mastertechnik halten.',
		'gruppen' => array(
			array( 'Grundlagen', array(
				array( 'id' => 'was', 't' => 'Was ist spirituelle Dissoziation?', 'p' => array(
					'Normalerweise läuft in dir ein ununterbrochener Gedankenstrom: Ein Gedanke ruft den nächsten, alles wird bewertet und mit Erinnerungen verknüpft. Das ist Assoziation.',
					'Dissoziation ist das Gegenteil: Du hältst das Denken, also Worte und innere Bilder, willentlich an. Es bleibt reine Wahrnehmung ohne Färbung durch Vorurteile, Glaubenssätze und Meinungen. Es geht um Sekunden bis Minuten, nicht um Stunden.',
					'Der Philosoph Edmund Husserl kannte einen verwandten Schritt und nannte ihn Epoché: alle mitgebrachten Überzeugungen einklammern, um klar zu sehen, was ist. Genau das tust du hier.',
					'Wer einmal in der Dissoziation war, sieht die Welt danach nicht mehr wie vorher. Das ist keine Beschreibung von außen, das erlebst du selbst.',
				), 'ue' => 'Beobachte heute zwei Minuten lang deine Gedanken, ohne einen davon weiterzuspinnen.' ),
				array( 'id' => 'abgrenzung', 't' => 'Spirituell, konstruktiv und was die Psychologie daraus macht', 'p' => array(
					'Die Psychologie nennt Dissoziation eine Störung und hat dafür nur Krankheitsbegriffe: Depersonalisation, Derealisation, Persönlichkeitsabspaltung. Deshalb ist die Technik so verrufen. Wir sehen es anders: Dir kommt das Ich abhanden, das du bisher für dich gehalten hast, und genau das ist der erste Schritt der Bewusstseinserweiterung.',
					'Es gibt zwei Anwendungen. Die spirituelle Dissoziation ist für alle, die sich selbst erkennen und schneller auf ihrem Weg vorankommen wollen. Die konstruktive Dissoziation nutzt die gesparte Energie für Ziele in der Realität: Geld, Gesundheit, Projekte.',
					'Dazu kommt die transpersonelle Anwendung im Bett: Du nimmst mit geschlossenen Augen einen Wunsch wie Klartraum oder Astralreise als letzten Gedanken mit in die Stille.',
					'Der Unterschied zum klinischen Bild: Du entscheidest, wann du beginnst und wann du aufhörst.',
				) ),
				array( 'id' => 'warum', 't' => 'Warum die Mastertechnik?', 'p' => array(
					'Gedanken kosten Energie. Tausende Gedanken am Tag verbrauchen aus unserer Erfahrung den größten Teil dessen, was dir täglich zur Verfügung steht. Wer das Denken anhält, spart diese Energie und kann sie lenken.',
					'Diese Energie sammelt sich im Körper, vor allem im Solarplexus. Du kannst sie danach einsetzen: für Selbsterkenntnis, für Klarträume und Astralreisen, für deine Realität, für deine Ziele.',
					'Dazu kommt die Zurücknahme: Du trittst aus dem Alltag heraus und siehst dein Leben, deine Rollen und dein Ego wie eine Seifenoper. Das löst Leichtigkeit aus, oft Lachen.',
					'Darum ist Dissoziation für uns neben bewusstseinserweiternden Substanzen die stärkste Technik. Sie kostet nichts und du hast sie immer dabei.',
				) ),
				array( 'id' => 'beobachter', 't' => 'Das Ziel: der Beobachter in dir', 'p' => array(
					'Der Beobachter ist die Instanz, die bemerkt, dass gedacht wird, und selbst nicht der Gedanke ist. Er sieht die Welt, wie sie ist, und nicht so, wie sie dir seit der Kindheit durch unzählige Assoziationen beigebracht wurde.',
					'Von dort kannst du deine Glaubenssätze hinterfragen: Stimmt das überhaupt, was mir beigebracht wurde? Wer hat mir das gesagt? Warum denke ich das? Die Stille legt frei, was darunter liegt.',
					'Wenn du das Gefühl dieses Zustands einmal kennst, rufst du ihn mit der Zeit immer schneller ab, am Ende in Sekunden. Am Anfang ist das schwer, und es baut sich Stück für Stück auf.',
				) ),
				array( 'id' => 'minute', 't' => 'Die reine Zeit', 'p' => array(
					'Gezählt wird nur die reine Zeit: kein Wort im Kopf und keine inneren Bilder. Sobald ein Gedanke auftaucht, beginnt die Uhr von vorn.',
					'Dein erstes Ziel ist eine Minute am Stück. Dann drei Minuten. Nach etwa drei Minuten reiner Zeit, bei manchen früher, bei manchen später, beginnt die Zurücknahme.',
					'Jede reine Minute füllt einen Speicher wie ein Tropfen ein Glas und macht den nächsten Versuch leichter. Die Übung potenziert sich selbst.',
				), 'ue' => 'Eine Minute ohne ein Wort im Kopf. Wie oft musst du neu anfangen?' ),
				array( 'id' => 'wirkt', 't' => 'Wie es sich anfühlt', 'p' => array(
					'Zuerst wird der Kopf leise, locker, manchmal komisch. Das Denken wird zähflüssig, du verlierst mitten im Satz den Faden. Der Alltag fühlt sich an wie ein Film mit Rollen und Kulissen, das Truman-Gefühl.',
					'Dann kommen Kribbeln, Vibrieren, Druck im Hinterkopf und im Solarplexus, Weite im Blick. Menschen und Dinge wirken flacher und gestellt, als würden alle einen Text aufsagen.',
					'Das ist die Wahrnehmung, die hinter die Assoziationen schaut. Du musst nicht entscheiden, was sie bedeutet. Wir selbst sehen darin die Matrix.',
					'Und dann kommt irgendwann der Verstand und fühlt sich bedroht. Das ist der Kern, und dafür gibt es die Lektion „Angst und Widerstand: der Anker“.',
				) ),
			) ),
			array( 'Üben', array(
				array( 'id' => 'start', 't' => 'Der Einstieg in drei Schritten', 'p' => array(
					'Setz dich aufrecht hin, Schultern locker, die Hände vor der Brust, und atme ruhig in den Bauch. In dieser Haltung übst du die innere Stille. Sie braucht drei Schritte.',
					'Schritt 1, Beobachten: Nimm deine Gedanken wahr, ohne sie festzuhalten. Dreimal täglich fünf Minuten, später zehn.',
					'Schritt 2, Unterbrechen: Sobald du einen Gedanken bemerkst, sagst du innerlich Stopp und lenkst den Blick wieder auf einen Punkt. Das übst du zwei bis drei Wochen.',
					'Schritt 3, Messen: Stoppe mit einer Uhr, wie lange du ohne Gedanken, innere Bilder und innere Stimme bleibst. Anfangs sind das Sekunden, dann reicht eine Minute. Zehn Minuten ununterbrochen sind ein Ziel für später, und dort wird es richtig interessant.',
					'Etwa 20 Minuten Übung am Tag reichen. Tägliches Üben ist gut, aber die reine Zeit ist der Maßstab.',
				), 'ue' => 'Fang mit Schritt 1 an: dreimal heute fünf Minuten beobachten.' ),
				array( 'id' => 'techniken', 't' => 'Die Übungen', 'p' => array(
					'Probiere die Übungen einzeln aus und bleib bei zwei oder drei, die bei dir wirken. Jede dauert nur wenige Minuten.',
				), 'tech' => array(
					array( 'Stopp-Technik', 'Bei jedem Gedanken sagst du innerlich Stopp. Keinen Satz zu Ende denken.', 'Jedes Stopp ist ein Treffer.' ),
					array( 'Später-Trick', 'Wenn dir ein wichtiger Gedanke kommt, sag dir: In zehn Minuten denke ich darüber nach, aber nicht jetzt.', 'So lässt du den Verstand los, ohne ihn zu bekämpfen.' ),
					array( 'Wegblinzeln', 'Wenn ein Gedanke kommt, blinzelst du einmal bewusst und lässt ihn damit gehen. Hände auf die Brust, zwei Phasen zu je etwa drei Minuten: erst aktiv blinzeln, dann der Ruhe nachspüren.', 'Das Blinzeln ist ein körperlicher Anker und konditioniert sich mit der Zeit. Überall einsetzbar.' ),
					array( 'Selbst von außen sehen', 'Beobachte dich im Gespräch, als würdest du dir zusehen: deine Stimme, deine Worte, dein Verhalten.', 'Das ist Tiefe 1 im Alltag.' ),
					array( 'Hundert Punkte', 'Stell dir etwa hundert kleine Punkte vor den Augen vor und lass den Blick wahllos von Punkt zu Punkt springen, drei bis fünf pro Sekunde, als würdest du etwas suchen.', 'Dabei nichts benennen und nichts denken.' ),
					array( 'Blickfixierung', 'Fixiere einen kleinen Lichtpunkt, ohne nachzufixieren und mit möglichst wenig Blinzeln. Danach entsteht eine Glocke, die die Wahrnehmung dämpft.', 'Ohrstöpsel helfen, wenn Reize ablenken.' ),
					array( 'Kopfmitte', 'Richte die Aufmerksamkeit in die Mitte des Kopfes und bleib dort, wenn Gedanken kommen und gehen.', 'Kribbeln dort zeigt, dass es arbeitet.' ),
					array( 'Pusteblume', 'Stell dir eine Pusteblume vor und denke nur an sie. Verkürze das Wort Stück für Stück bis zum Anfangsbuchstaben und lass auch den los.', 'Siehe die Lektion Pusteblume.' ),
					array( 'Summen im Kopf', 'Summe einen Ton innerlich oder in der Brust mit und nimm nur ihn wahr.', 'Gut bei vielen Gedanken.' ),
					array( 'Geräusche fühlen', 'Hör Geräusche an, ohne sie zu deuten oder zu benennen.', 'Besonders im Café gut zu üben.' ),
					array( 'Augen zu, Bilder schauen', 'Schau mit geschlossenen Augen auf die inneren Bilder wie ein Zuschauer, ohne sie zu lenken.', 'Verwandt mit dem hypnagogen Zustand.' ),
					array( 'Szenen ohne Deutung', 'Schau Menschen und Dinge an, ohne sie einzuordnen: nur Formen, Farben, Bewegung.', 'Hier zeigt sich schnell der Panoramablick.' ),
				) ),
				array( 'id' => 'pusteblume', 't' => 'Die Pusteblume-Technik: in 3 Minuten Stille zur Astralreise', 'p' => array(
					'Bei dieser Technik hältst du deine Gedanken für kurze Zeit vollständig still. Die Idee: Denken bindet Energie, und der letzte Gedanke vor der Stille zählt. Er bleibt im Hintergrund. Wer gedankenfrei bleibt, kann in einen veränderten Zustand oder in den Astralkörper gleiten.',
					'Lege dich ins Bett oder setze dich in einen Sessel und schließe die Augen. Formuliere eine Minute lang deine Absicht, zum Beispiel: „Ich möchte eine Astralreise erleben.“ Stelle dir dann eine Wiese vor, finde dort eine Pusteblume und setze dich davor.',
					'Denke nun nur noch das Wort „Pusteblume“. Alle ein bis zwei Minuten lässt du am Ende einen Buchstaben weg, bis nur noch „P“ übrig ist. Das „P“ denkst oder flüsterst du mehrere Minuten. Zuletzt lässt du auch das los. Jeden anderen Gedanken unterbrichst du sofort, zum Beispiel mit einem Blinzeln.',
					'Gelingt dir etwa drei Minuten lang gedankenfreie Stille, kann der Zustand kippen. Sonst beginnst du von vorn. Die drei Minuten sind die reine Stille, die du brauchst. Bis sie dir gelingt, vergehen aus unserer Erfahrung Wochen bis Monate. Auch ein Übergang in einen Klartraum ist möglich.',
					'Varianten: Beobachte statt des Wortes den Atem oder achte auf Töne und Melodien. Bei Schwingungen oder Unruhe lässt du das Bewusstsein kurz los und fokussierst sofort wieder.',
				), 'ue' => 'Teste zuerst nur die Gedankenstille: Setz dich bequem hin, stell den Wecker auf drei Minuten und versuche, nichts zu denken. Brich jeden Gedanken ab und beginne neu.' ),
				array( 'id' => 'gegenstand', 't' => 'Einen Gegenstand fokussieren', 'p' => array(
					'Such dir einen einfachen Gegenstand: eine Tasse auf dem Tisch, einen Vorhang, einen Stein. Setz dich bequem hin, die Augen offen.',
					'Sieh ihn extrem genau an: Farbe, Kanten, Schatten, Spiegelungen, kleine Unregelmäßigkeiten. Halte die Aufmerksamkeit bei ihm, ohne etwas zu benennen oder zu bewerten. Wandert sie weg, bring sie sanft zurück. Fünf bis zehn Minuten.',
					'Am Ende wirkt der Gegenstand oft tiefer, heller oder fremd. Das ist Wahrnehmung ohne Etikett.',
				), 'ue' => 'Fokussiere heute fünf Minuten lang eine Tasse oder einen Vorhang.' ),
				array( 'id' => 'glas', 't' => 'Dein Glas füllt sich', 'p' => array(
					'Jede reine Minute ist ein Tropfen. Kommt ein Gedanke, beginnt die Zählung neu, aber der Speicher bleibt gefüllt.',
					'Mehrere kurze Phasen am Tag bringen mehr als ein langer Krampf. Jeder Versuch macht den nächsten leichter.',
					'Die deutliche Veränderung kommt oft nach Wochen. Manchmal zeigt sich Tage später eine Einsicht oder ein Erlebnis aus der Stille.',
				) ),
				array( 'id' => 'tarnung', 't' => 'Die Tarnungen des Verstandes', 'p' => array(
					'Dein Verstand will rechnen. Wenn du ihn abschaltest, wehrt er sich mit Tarnungen: plötzliche Müdigkeit, Ohrwürmer, dringende Aufgaben, Langeweile, Zweifel, der Gedanke „es klappt“ mitten in der Übung.',
					'Dazu gehört das Vergessen („was wollte ich eigentlich üben“), das Aufschieben und Störungen von außen: das Telefon klingelt, die Katze springt auf den Tisch, jemand kommt herein. Auch Angst und Misstrauen gehören dazu.',
					'Du erkennst die Tarnung, nennst sie beim Namen und bleibst, oder du beginnst neu. Zufälle, die stören, sind Material zum Beobachten und nicht zum Deuten.',
					'Hilfreich sind Erinnerungen: ein Band am Handgelenk, ein Symbol auf der Hand, Daumen und Finger kurz zusammendrücken.',
				) ),
				array( 'id' => 'lassen', 't' => 'Vom Stoppen zum Lassen', 'p' => array(
					'Das Stoppen übt, das Lassen vollendet. Wer zu viel Druck macht, bekommt die Gedanken stärker zurück.',
					'Stoppe eine Minute lang jeden Gedanken. Dann öffne innerlich die Hände: Du hörst auf zu stoppen, ohne zu denken, und legst die Aufmerksamkeit auf den Raum oder den ganzen Körper. Gedanken ziehen vorbei, du folgst keinem.',
					'Stirn, Kiefer und Augen zeigen dir die Verkrampfung. Werden sie hart, lass los.',
				), 'ue' => 'Übe heute fünf Minuten: eine Minute stoppen, dann lassen.' ),
				array( 'id' => 'zeitleiter', 't' => 'Die Zeitleiter der reinen Zeit', 'p' => array(
					'Aus unserer Erfahrung: Nach einer Minute beginnt der Speicher sich zu füllen. Nach zwei Minuten können Erinnerungen an frühere Inkarnationen auftauchen. Ab drei Minuten beginnt die Zurücknahme.',
					'Nach zehn Minuten kommt ein Switch: Du rufst die Dissoziation danach in Sekunden ab. Ab elf Minuten kannst du alternative Realitäten betreten, ab fünfzehn dort bleiben.',
					'Miss auch, wie dicht deine Gedanken sind: Stell drei Minuten ein, mach bei jedem Gedanken einen Strich und merk dir die längste Lücke. Auch wenn sie noch kurz ist: Weniger Gedanken pro Minute ist Fortschritt.',
				), 'ue' => 'Miss heute drei Minuten: Wie viele Striche werden es, und wie lang war die längste Lücke?' ),
				array( 'id' => 'halten', 't' => 'Die Stille halten und steigern', 'p' => array(
					'Nach den ersten Minuten reiner Zeit kommt die Frage: wie lange und wie stabil. Der Weg ist eine Leiter: drei, fünf, acht, zehn Minuten. Du gehst erst eine Sprosse höher, wenn die aktuelle an drei Tagen klappt.',
					'Messen hilft. Schreib nach jeder Sitzung eine Zahl auf und was die Uhr neu gestartet hat. Meist ist es eine Tarnung des Verstandes, die du schon kennst.',
					'Bei etwa zehn Minuten am Stück kommt der Switch. Danach rufst du die Stille in Sekunden ab, auch mitten am Tag.',
				), 'ue' => 'Miss heute deine reine Zeit einmal und schreib die Zahl und den Grund des Neustarts auf.' ),
				array( 'id' => 'plateau', 't' => 'Plateaus und Rückschritte', 'p' => array(
					'Es gibt Wochen, in denen nichts voranzugehen scheint. Das ist normal und meist ein Zeichen, dass der Verstand eine neue Tarnung gefunden hat oder dass du zu viel Druck machst.',
					'Wechsle dann die Technik für ein paar Tage: Blinzeln, Blickfixierung, Gegenstand. Oder nimm eine Auszeit von ein bis drei Tagen. Danach geht es oft von allein weiter.',
					'Rückschritte sind Daten. Schreib auf, was anders war: Schlaf, Stress, Zeitpunkt, Ort.',
				) ),
				array( 'id' => 'nichts-passiert', 't' => 'Was, wenn nichts passiert?', 'p' => array(
					'Ständig Gedanken: kürzer starten, eine Minute, und Blinzeln oder Gegenstand nutzen. Verkrampft: zum Lassen wechseln. Müde: andere Tageszeit, Augen offen, aufrecht.',
					'Wach oder weggedämmert? Stille ist klar und weit, Wörter sind scharf, wenn du sie rufst. Dämmern ist weich und verschwommen. Wach-Check: Kannst du danach sagen, was du gesehen und gehört hast?',
					'Kopfkino: Lichtpunkt, Zielkreuz oder Gegenstand. Wer keine inneren Bilder sieht, nimmt die Wahrnehmungs-Übungen. Nach Wochen nichts spürbar: Zeichen prüfen, Technik wechseln, feste Uhrzeit, steigern.',
				), 'ue' => 'Such dir heute die Technik aus, die zu deinem Denken passt. Alle Techniken stehen in der Lektion „Die Übungen“.' ),
			) ),
			array( 'Die fünf Tiefen', array(
				array( 'id' => 'schritte', 't' => 'Überblick: fünf Tiefen der Dissoziation', 'p' => array(
					'Je länger die reine Zeit, desto tiefer gehst du. Wir unterscheiden fünf Tiefen. Sie müssen nicht in dieser Reihenfolge kommen, nicht alles tritt bei jedem auf, und manches kann einzeln oder früher erscheinen.',
					'Tiefe 1: Selbstbeobachtung, zähflüssiges Denken, Distanzgewinn, Profanität, leichtes Körperrucken, Panoramablick. Tiefe 2: Gedanken- und Sprachblockade, Selbsthinterfragung, Druck im Solarplexus, inneres Zittern, Bedrohungsempfinden, Gefühlsschwankungen, Angst bis Panik, Kältegefühl. Tiefe 3: Wahrnehmungsverschiebung, Depersonalisierung, Aspekte-Level, Beobachter, Wissensebene. Tiefe 4: Inkarnationsselbste, Ortswechsel, wahres Selbst, die Membran. Tiefe 5: Membranwahrnehmung und alles, was daraus folgt.',
					'Dass wir die Phänomene vorher nennen, hat einen Grund: Du sollst wissen, was kommt, damit dich nichts überrascht und du dranbleibst. Und vertrau deinem höheren Selbst, dass es richtig ist, was passiert.',
				) ),
				array( 'id' => 'stufe1', 't' => 'Tiefe 1: Selbstbeobachtung und Distanz', 'p' => array(
					'Du beobachtest dich selbst: deine Gedanken, dein Verhalten, deine Worte. Die eigene Stimme kann fremd klingen. Das Denken wird zähflüssig, du hast keine Lust mehr zu denken, verlierst im Gespräch den Faden oder springst abrupt das Thema.',
					'Der Distanzgewinn wächst: Du identifizierst dich weniger mit deiner Rolle, deiner Umgebung und deinen Problemen. Bei einer Dissoziation von zehn bis zwanzig Minuten könnte neben dir die Welt untergehen und es wäre dir egal.',
					'Profanität: Alles wirkt einfach, gestellt, ein bisschen lächerlich. Die anderen spielen eine Rolle und sagen einen Text auf. Wir haben dabei schon Lachanfälle erlebt, weil plötzlich alles ein Film war.',
					'Dazu kommt eine Gänsehaut von innen, ein Vibrieren, dann ein Rucken, meist im Solarplexus. Es zeigt, dass Energie gespeichert wird. Und der Panoramablick: Dein Blick weitet sich, du nimmst einen See oder eine Landschaft als Ganzes wahr statt in Ausschnitten.',
				) ),
				array( 'id' => 'stufe2', 't' => 'Tiefe 2: Blockade, Druck, Bedrohung', 'p' => array(
					'Jetzt kommt keine Idee und kein halber Satz mehr, du hast Leere im Kopf. Dann ist dir der Eintritt in die Dissoziation gelungen, und es geht darum, ihn zu halten.',
					'Die Selbsthinterfragung wendet das Misstrauen, das du sonst auf andere projizierst, nach innen: Warum habe ich das getan, warum sage ich das? Es ist ein gesundes, klärendes Misstrauen.',
					'Der Druck im Solarplexus steigt, ein inneres Vibrieren geht durch jede Zelle, es ruckt. Der Körper aktiviert die Mechanismen, die Energie speichern.',
					'Dann das Bedrohungsempfinden, ein vages Gefühl, dass etwas nicht stimmt. Dazu Gefühlsschwankungen ohne äußeren Anlass, Sorgen, Angst, Panik, Zähneklappern und Kältegefühl. Das ist die Gegenwehr des Egos, und mit ihr beschäftigt sich die Lektion „Angst und Widerstand: der Anker“.',
				) ),
				array( 'id' => 'stufe3', 't' => 'Tiefe 3: Aspekte, Beobachter, Wissen', 'p' => array(
					'Das Zittern, Rucken und die Gedankenblockade bleiben, die Energie wird mehr. Dann kippt das Bild für einen Bruchteil einer Sekunde zur Seite weg, als würde jemand mit der Kamera wackeln. Dein Fokus hat sich verschoben.',
					'Die Depersonalisierung: Du bist dir plötzlich fremd, dein Langzeitgedächtnis ist wie ausgelöscht, dein Alltags-Ich ist weg. Viele erleben dabei das Gefühl, dass alles perfekt ist, genau wie es ist. Du trittst von deinem gewohnten Selbst zurück, um andere Anteile von dir kennenzulernen.',
					'Der Aspekte-Level: Du nimmst deine Persönlichkeitsanteile wahr, hörst sie sprechen, wechselst zwischen ihnen. Manchmal wird es für einen Moment schwarz wie ein Szenenwechsel im Film. Es ist egal, ob sie sich gut anfühlen oder ob du ihrer Meinung bist. Wichtig ist, dass du sie kennenlernst. Du bist mehr, als du glaubst zu sein.',
					'Dann der Beobachter, aus dem du all das ruhig anschaust, und die Wissensebene, auf der dir Wissen zufließt.',
				) ),
				array( 'id' => 'stufe4', 't' => 'Tiefe 4: Inkarnationen und Ortswechsel', 'p' => array(
					'Nach den Aspekten dieses Lebens lernst du die Aspekte deiner früheren Inkarnationen kennen, die Reinkarnationsselbste. Du fühlst sie in dir und weißt trotzdem, dass du es bist. Meist kommt eins, vielleicht zwei, nicht dreißig auf einmal.',
					'Du kannst auf ihr Wissen und ihre Fähigkeiten zugreifen: eine Sprache, ein Handwerk, ein Instrument, wie in der Matrix, wo das Wissen einfach heruntergeladen wird.',
					'Auch die Umgebung kann wechseln. Das Wohnzimmer wird von einer Sekunde zur nächsten ausgetauscht, und du sitzt im Sessel einer anderen Zeit. Entscheidend ist, im Beobachter zu bleiben: Folge nicht dem Impuls des anderen Selbst aufzustehen und rauszugehen. Bleib sitzen, bleib ruhig, sammle die Informationen.',
					'Hier erreichst du dein wahres Selbst und nimmst die Membran wahr, den Kokon um uns herum, das Ei, in dem wir alle sitzen.',
				) ),
				array( 'id' => 'stufe5', 't' => 'Tiefe 5: Aus der Matrixhülle heraus', 'p' => array(
					'Diese Tiefe hat von uns noch niemand erreicht, wir haben sie aber in der Dissoziation gesehen und kennen sie aus den Gesprächen darüber. Wir sprechen deshalb mit klarem Vorbehalt.',
					'Aus der Membran heraus kannst du Realitäten anwählen: andere Orte, Zeiten, Planeten. Genannt werden physische Gestaltwandlung, Regeneration, Unsterblichkeit, Teleportation, paranormale Fähigkeiten, Weltenwandern und Zeitsprünge.',
					'Du wärst dort der, der die Realitäten wählt, wie ein Computer, der die Befehle gibt. Das ist die Richtung, in die wir arbeiten.',
				) ),
				array( 'id' => 'selbste-praxis', 't' => 'Andere Selbste und Ortswechsel begleiten', 'p' => array(
					'In der vierten Tiefe können Anteile früherer Leben auftauchen und die Umgebung kann in Sekunden wechseln. Beides ist Darstellung auf dem Innenschirm deiner Hülle.',
					'Vor der Sitzung nimmst du dir vor: „Ich bleibe sitzen und sammle Informationen.“ Du fragst: „Was weiß dieses Selbst, was ich brauche?“ und folgst dem Impuls nicht, den es mitbringt.',
					'Beende selbst, mit Erdung: Füße, Hände, Datum und Ort laut, etwas trinken. Dann sofort aufschreiben.',
				) ),
				array( 'id' => 'huelle-praxis', 't' => 'Die Hülle wahrnehmen', 'p' => array(
					'Wenn das Bild ausgeht, bleibt oft Schwärze, Vibration, Druck oder ein Gefühl von Hülle oder Weite. Das ist die Wahrnehmung deines Kokons, der Membran.',
					'Beschreib es in einfachen Worten, ohne es zu benennen oder zu bewerten. Bleib im Beobachter. Aus der Hülle heraus Realitäten zu wählen, die fünfte Tiefe, hat von uns noch niemand erreicht. Wir arbeiten in diese Richtung und behaupten nichts, was wir nicht erlebt haben.',
				) ),
			) ),
			array( 'Angst und Widerstand', array(
				array( 'id' => 'angst', 't' => 'Angst und Widerstand: der Anker', 'p' => array(
					'Die Angst kommt, weil sich der Verstand bedroht fühlt. Er braucht Gedanken, um die Realität zu berechnen. Wenn keine mehr hereinkommen, ist sein Job in Gefahr, und er schlägt Alarm: Bedrohungsgefühl, Misstrauen, Panik, Kälte, Zittern, depressive Wellen ohne Anlass.',
					'Das ist die Angst, die du aus der Aspektearbeit kennst, die Urangst, der Anker deines Egos. An ihr hält es sich fest, und genau dorthin musst du, um hindurchzugehen. Dahinter liegen die Tiefen 3 bis 5.',
					'Du kämpfst nicht gegen sie, du umgehst sie nicht und machst sie nicht angenehm. Du gehst in vier Schritten hindurch, dann verliert die Angst ihren Halt.',
					'Beobachte sie dabei wie Wetter, ohne dich mit ihr gleichzusetzen. Schreib auf, was du denkst. Je öfter du hindurchgehst, desto leiser wird sie.',
					'Du gehst in deinem Tempo: Wird es zu viel, ist die Erdung dein sicherer Rückweg. Nimm danach eine Auszeit und komm wieder. Das ist Steuerung, kein Scheitern.',
				), 'tech' => array(
					array( 'Benennen', 'Sag innerlich: „Da ist Angst.“', 'Ein einfacher Satz genügt.' ),
					array( 'Ganz fühlen', 'Finde sie im Körper: Wo sitzt sie, wie groß ist sie von 0 bis 10?', 'Bleib dabei, bis du die Stelle genau spürst.' ),
					array( 'Verantwortung übernehmen', 'Sag: „Das ist meine Angst, ich bin der, der sie wahrnimmt.“', 'Sie ist dein Anteil, darum kannst du sie auch lösen.' ),
					array( 'Das Herz öffnen', 'Lenke die Aufmerksamkeit in die Brustmitte und atme langsam aus.', 'Lass dir Zeit für mehrere Atemzüge.' ),
				), 'ue' => 'Gib deiner nächsten Unruhe eine Zahl von 0 bis 10 und schau nach zwei Minuten, ob sie höher oder niedriger ist.' ),
				array( 'id' => 'ego', 't' => 'Ego, Stille und wahres Selbst', 'p' => array(
					'Dein Ego ist das Bündel aus Rollen, Geschichte und Gedankenfluss, das sich für dich hält. Je länger die Stille dauert, desto weniger Halt hat es. Ab etwa zehn Minuten ununterbrochener Stille lockert sich das gewohnte Ich spürbar.',
					'Das ist der Weg zu deinem wahren Selbst. Dein Name, dein Körper, deine Vergangenheit sind dir gegeben worden. Deine Erinnerungen hast du schon tausendfach verändert. Wer bist du dahinter?',
					'Die Fragen, wer du bist, woher du kommst und was du hier tust, werden in der Dissoziation plötzlich akut. Sie schubsen dich auf deinen Weg.',
				) ),
				array( 'id' => 'aspekte-praxis', 't' => 'Im Beobachter bleiben, wenn Aspekte auftauchen', 'p' => array(
					'In der dritten Tiefe tauchen Stimmungen, Stimmen und Impulse auf, die nicht nach dir klingen. Das sind Aspekte, Persönlichkeitsanteile. Sie wechseln manchmal wie Szenen.',
					'Deine Aufgabe: nennen („Das ist ein Aspekt“), einen Schritt zurücktreten und fragen „Wer nimmt das wahr?“. Keinem Impuls folgen, nicht aufstehen, nichts tun. Nur Informationen sammeln.',
					'Danach aufschreiben, ohne zu deuten. Die Deutung kommt ein bis zwei Stunden später.',
				), 'ue' => 'Schreib nach einer Sitzung auf, was nicht nach dir klang, und wie du darauf reagiert hast.' ),
			) ),
			array( 'Im Alltag', array(
				array( 'id' => 'alltag', 't' => 'Im Alltag üben', 'p' => array(
					'Sehr wirksam sind kleine Einheiten zwischendurch: im Café, beim Warten, im Zug, auf dem Sofa. Mit offenen Augen, ohne aufzufallen.',
					'Ein Café eignet sich besonders, weil die Geräuschkulisse den Verstand beschäftigt. Du schaust Passanten an, ohne sie einzuordnen.',
					'Danach kannst du die Energie lenken: in ein Projekt, in Klarheit, in eine Entscheidung.',
					'Zu Fuß ist alles erlaubt: beim Spazieren, beim Einkaufen, im Café. Dort sind Augen, Ohren, Haut und Gleichgewicht belegt, das ist der optimale Raum zum Üben. Nur beim Autofahren übst du nicht, dort brauchst du deine ganze Aufmerksamkeit.',
				), 'ue' => 'Übe heute drei Minuten im Sitzen mit offenen Augen, bei einer Tätigkeit oder im Café.' ),
				array( 'id' => 'panorama', 't' => 'Panoramablick und Weite', 'p' => array(
					'Der Panoramablick ist das erste und leichteste Zeichen: Du nimmst Dinge samt Umgebung als Ganzes wahr, als würden Scheuklappen fallen. Er stellt sich oft nach etwa fünf bis dreißig Minuten ruhiger Übung ein.',
					'Probier es mit einem Baum, einem See oder einer Landschaft. Lass den Blick weich werden und schau nicht auf Details, sondern auf das Ganze.',
				), 'ue' => 'Schau heute zwei Minuten mit weichem Blick auf eine Landschaft oder einen Baum.' ),
				array( 'id' => 'wechsel', 't' => 'Wahrnehmungswechsel', 'p' => array(
					'Mit Übung lösen sich Dinge räumlich aus der Szene, der Raum wirkt wie ein Hologramm, das Bild kippt weg oder die Umgebung verändert sich für Sekunden. Das sind kleine Realitätsverschiebungen, das Zeichen dafür, dass genug Energie gesammelt ist.',
					'Du jagst ihnen nicht hinterher, aber du erkennst sie, wenn sie kommen: Sie zeigen, dass du auf Tiefe 3 zugehst.',
				) ),
				array( 'id' => 'kulisse', 't' => 'Kulisse, Statisten und die Matrix', 'p' => array(
					'In der Dissoziation wirkt die Umgebung wie eine Kulisse, die Häuser, die Straßen, und Menschen wie Statisten. Die Truman Show zeigt es: Alle spielen, und er merkt es erst, als ein Scheinwerfer vom Himmel fällt. Dieser Film bekommt eine neue Bedeutung, sobald du es erlebt hast.',
					'Dein Verstand beginnt, die Realität zu hinterfragen, auch die physischen Sinne: Wo bin ich, wie bin ich hierhergekommen, ist das eine Illusion? Das ist keine Störung. Das ist die Bewusstseinserweiterung selbst.',
					'Für uns ist die Welt eine Matrix. Dafür nutzen wir Begriffe wie Kulisse, Hosts, Sharer und Wächter. Die Technik funktioniert für dich unabhängig davon, ob du dieses Weltbild teilst.',
				) ),
				array( 'id' => 'astral', 't' => 'Dissoziation und Astralreisen', 'p' => array(
					'Im Bett mit geschlossenen Augen führt oft schon eine bis drei Minuten reine Zeit in den Austritt. Du stellst die Gedankenstille her und nimmst einen Wunsch als letzten Gedanken mit.',
					'Dazu eignen sich die Pusteblume oder das Atem-Wort. Danach lässt du los und lässt den Schlaf kommen. Es ist dieselbe Technik, die in hypnagogen Zuständen, Klarträumen und Astralreisen trägt.',
					'Mehr dazu findest du in den Bereichen Astralreisen, Hypnagoge Zustände und Träume.',
				) ),
				array( 'id' => 'ende', 't' => 'Zurückkommen und Integrieren', 'p' => array(
					'Beende jede Übung bewusst. Öffne die Augen, bewege Finger und Zehen, spüre den Kontakt von Füßen und Sitz, sag dir Datum und Ort.',
					'Trink etwas, iss eine Kleinigkeit, geh an die frische Luft. Wer in einem Zustand hängen bleibt, holt sich über den Körper zurück: spüren, bewegen, essen, trinken.',
					'Schreib auf, was war. Wahrnehmungen jenseits des Alltags sind Beobachtungsmaterial für dich. Sie sind nicht Wahrheit und nicht Gefahr.',
				), 'ue' => 'Schreib nach jeder Übung drei Sätze auf: was du wahrgenommen hast, was sich gewehrt hat, was geblieben ist.' ),
				array( 'id' => 'leben', 't' => 'Dissoziation im Leben', 'p' => array(
					'Die Technik ist erst dann deine, wenn sie im Alltag trägt: im Gespräch, bei der Arbeit, im Streit, bei Entscheidungen. Du bemerkst den Beobachter und trittst einen Schritt zurück.',
					'Plane eine feste Übungszeit pro Tag und eine feste Auszeit pro Woche. Lenk die Energie nach der Sitzung bewusst auf ein Ziel: ein Satz Absicht, dann tun.',
					'Von hier aus öffnet sich der Weg des Verlernens: die Frage, wer du ohne deine Gedanken und Rollen bist.',
				), 'ue' => 'Führ eine Woche lang ein Tagebuch mit drei Zeilen: Wann habe ich den Beobachter bemerkt, was hat sich verändert, was blieb hängen?' ),
			) ),
		),
	);
}
