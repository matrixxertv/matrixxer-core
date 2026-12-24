<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
/**
 * Dissoziation, Reiter Übungen (1.748.0): der Katalog. Alle Übungen des Kurses stehen hier noch einmal einzeln,
 * dazu die Techniken aus der Academy und die neuen Wege (Gegenstand fokussieren, Weiter Blick, Mischpult und mehr).
 * Jeder Eintrag: id, Gruppe, Titel, Kurzbeschreibung, Schritte, Tipp, Timer (Minuten oder Phasen), Stufe im Kurs (0 = nur hier), Neu-Marke, Tags für den Technik-Finder.
 */
function mxdu_gruppen() {
	return array(
		'start'  => 'Ankommen und Zurückholen',
		'beob'   => 'Beobachter',
		'gedank' => 'Gedanken anhalten',
		'zeit'   => 'Reine Zeit',
		'blick'  => 'Blick und Wahrnehmung',
		'tiefe'  => 'Tiefer gehen',
		'messen' => 'Messen und Hilfe',
	);
}
/** Hilfsfunktion: ein Katalog-Eintrag. $x: m (Minuten-Auswahl), ph (Phasen: Name, Sekunden), stufe, neu, tags, tool, zur */
function mxdu_e( $id, $g, $t, $k, $s, $tipp, $x = array() ) {
	return array_merge( array( 'id' => $id, 'g' => $g, 't' => $t, 'k' => $k, 's' => $s, 'tipp' => $tipp, 'm' => array(), 'ph' => array(), 'stufe' => 0, 'neu' => 0, 'tags' => array(), 'tool' => '', 'zur' => 0 ), $x );
}
function mxdu_katalog() {
	static $k = null; if ( null !== $k ) { return $k; }
	$k = array(
		// Ankommen und Zurückholen
		mxdu_e( 'erdung', 'start', 'Erdung: 5-4-3-2-1', 'Dein Anker. Sie bringt dich nach jeder Übung ganz in den Alltag zurück und ist deine Rettungsleine, wenn es heftig wird.',
			array( 'Spür Füße, Sitz und Hände.', 'Nenne laut fünf Dinge, die du siehst, vier, die du fühlst, drei, die du hörst, zwei, die du riechst, eins, das du schmeckst.', 'Beende mit der Rückkehr: Füße spüren, Hände bewegen, tief ausatmen, Datum und Ort laut sagen.' ),
			'Übe sie zuerst an ruhigen Tagen. Wer den Weg zurück kennt, kann sich weit hinauswagen.', array( 'stufe' => 1, 'zur' => 1, 'tags' => array( 'wort', 'bild', 'koerper' ) ) ),
		mxdu_e( 'zehen', 'start', 'Zehen massieren', 'Entspannt vorab, der Kopf wird leerer und die Gedanken zähflüssiger.',
			array( 'Setz dich bequem hin und nimm einen Fuß in die Hände.', 'Massiere jeden Zeh leicht von oben und von den Seiten, 20 bis 30 Sekunden pro Zeh.', 'Dann der andere Fuß. Danach kurz nachspüren.' ),
			'Am besten zu zweit, aber es geht auch allein.', array( 'stufe' => 1, 'm' => array( 5, 10 ), 'tags' => array( 'koerper' ) ) ),
		mxdu_e( 'rueckkehr', 'start', 'Die Rückkehr nach jeder Übung', 'Jede Übung endet gleich. So bleibst du sicher und nimmst das Erlebte mit.',
			array( 'Füße spüren, Hände bewegen.', 'Tief und lang ausatmen.', 'Datum und Ort laut sagen.', 'Etwas trinken oder essen. Dann in drei Sätzen aufschreiben: was du wahrgenommen hast, was sich gewehrt hat, was geblieben ist.' ),
			'Wer in einem Zustand hängen bleibt, holt sich über den Körper zurück: spüren, bewegen, essen, trinken.', array( 'stufe' => 1, 'zur' => 1, 'tags' => array( 'wort', 'bild', 'koerper' ) ) ),

		// Beobachter
		mxdu_e( 'selbst', 'beob', 'Dich selbst von außen sehen', 'Der erste Zugang zum Beobachter: Selbstbeobachtung bringt den Gedankenfluss ins Stocken.',
			array( 'Zehn Minuten lang beobachtest du dich neutral: Was denke ich gerade, was fühle ich?', 'Wie sitzen Beine und Arme, wie habe ich den Kopf gedreht?', 'Bemerke, wie dein Gedankenfluss kurz stockt.' ),
			'Du musst nichts ändern. Nur sehen.', array( 'stufe' => 2, 'm' => array( 10 ), 'tags' => array( 'wort', 'koerper' ) ) ),
		mxdu_e( 'gespraech', 'beob', 'Im Gespräch zusehen', 'Wie rede ich, wie klingt meine Stimme, warum antworte ich so? Mit Menschen wirkt es am stärksten.',
			array( 'Such dir ein Gespräch aus, im Alltag oder am Tisch.', 'Hör dir beim Sprechen zu: Stimme, Worte, Tempo. Ist das meine Stimme?', 'Sitzt du mit zwei Personen am Tisch, die sich unterhalten, bist du schon in der Beobachterposition. Bemerke das kurze Stocken im Gedankenfluss.' ),
			'Wenn du dich im Gedankenstrom erwischst, ist das schon der Beobachter.', array( 'stufe' => 2, 'tags' => array( 'wort' ) ) ),
		mxdu_e( 'kopflos', 'beob', 'Der Kopflos-Blick', 'Eine kleine Übung nach Douglas Harding: Du erkennst in Sekunden, dass du von dort, wo du schaust, kein Gesicht siehst.',
			array( 'Zeig mit dem Finger auf einen Gegenstand im Raum, dann auf die Wand, dann auf deine Füße.', 'Dreh den Finger langsam um und zeig auf die Stelle, an der andere dein Gesicht sehen.', 'Schau genau hin: Was siehst du selbst dort? Kein Gesicht, nur Raum, Farben und das, was vor dir liegt. Bleib zwei Minuten dabei.' ),
			'Mach es mit offenen Augen und lass den Blick weich. Es wirkt jedes Mal anders.', array( 'neu' => 1, 'm' => array( 2, 5 ), 'tags' => array( 'bild', 'koerper' ) ) ),
		mxdu_e( 'teilen', 'beob', 'Aufmerksamkeit teilen', 'Selbsterinnern nach Gurdjieff: Eine Hälfte der Aufmerksamkeit ist außen, die andere bemerkt dich.',
			array( 'Spür die Hand oder den Fuß, mit halber Aufmerksamkeit.', 'Mit der anderen Hälfte nimmst du wahr, was vor dir ist: Raum, Licht, Geräusche.', 'Halte beide Richtungen gleichzeitig, sitzend oder gehend, fünf Minuten.' ),
			'Kippt eine Hälfte weg, nimm sie ohne Ärger wieder dazu.', array( 'neu' => 1, 'm' => array( 5 ), 'tags' => array( 'koerper', 'bild' ) ) ),
		mxdu_e( 'serie', 'beob', 'Den Alltag wie eine Serie sehen', 'Rollen, Dramen und Ego-Reaktionen verlieren ihren Ernst, wenn du sie als Bühne siehst.',
			array( 'Schau auf deinen Alltag wie auf eine Serie: Wer spielt welche Rolle, auch du?', 'Wann nimmst du dich ernst?', 'Widerstand und Angst nimmst du an: „Da ist ein Widerstand, ich nehme ihn wahr.“' ),
			'Am leichtesten im Café, im Zug oder beim Warten.', array( 'stufe' => 7, 'tags' => array( 'bild', 'wort' ) ) ),
		mxdu_e( 'bruch', 'beob', 'Bewusstseinsbrüche zählen', 'Zwei- bis dreimal pro Minute gibt es kleine Brüche in der Wahrnehmung. Dein Ego filtert sie sonst heraus.',
			array( 'Beobachte einen Menschen im Gespräch.', 'Zähle die abrupten Themenwechsel, zum Beispiel vom Auto zum Film.', 'Jeder Wechsel ohne weichen Übergang ist ein Bruch der Szene.' ),
			'Das sensibilisiert dich für den Bruch der Kulisse.', array( 'stufe' => 7, 'm' => array( 5, 10 ), 'tags' => array( 'wort', 'bild' ) ) ),

		// Gedanken anhalten
		mxdu_e( 'stopp', 'gedank', 'Stopp-Übung', 'Jeden Gedanken stoppen, bevor er sich fortsetzt. Kein Satz wird zu Ende gedacht.',
			array( 'Zwei Tage nur beobachten, ohne dich zu verfangen.', 'Ab dem dritten Tag dreimal täglich fünf Minuten, jeden Tag eine Minute mehr, bis etwa 20 Minuten.', 'Bei jedem Gedanken innerlich STOPP, schon beim ersten Wort, mit der Zeit noch davor.', 'Kommt ein hartnäckiger Aspekt: „Ich nehme dich ernst, aber erst nach der Übung.“' ),
			'Alles, was du denken willst, kannst du später noch denken. Wird es zäh, wechsle zu „Vom Stoppen zum Lassen“.', array( 'stufe' => 3, 'm' => array( 5, 10, 20 ), 'tags' => array( 'wort' ) ) ),
		mxdu_e( 'ohrwurm', 'gedank', 'Ohrwurm abstellen', 'Ein kleiner Test für das Stoppen: Du stoppst auch Melodien.',
			array( 'Stell dir einen Kassettenrekorder vor.', 'Drück innerlich die Stopptaste, sobald die Melodie läuft.', 'Wiederhole es bei jedem Ohrwurm.' ),
			'Klappt es nicht sofort, probiere die Spulen-Variante: erst zurück, dann Stopp.', array( 'stufe' => 3, 'tags' => array( 'wort' ) ) ),
		mxdu_e( 'spaeter', 'gedank', 'Der Später-Trick', 'Wichtige Gedanken verschieben, ohne den Verstand zu bekämpfen.',
			array( 'Kommt ein wichtiger Gedanke, sag dir: In zehn Minuten denke ich darüber nach, aber nicht jetzt.', 'Lass den Gedanken los und geh zurück in die Stille.', 'Nach der Übung darfst du ihn denken.' ),
			'So lässt du den Verstand los, ohne ihn zu bekämpfen.', array( 'tags' => array( 'wort' ) ) ),
		mxdu_e( 'lassen', 'gedank', 'Vom Stoppen zum Lassen', 'Der Schritt, der oft fehlt: Das Stoppen übt, das Lassen vollendet. Zu viel Druck bringt die Gedanken stärker zurück.',
			array( 'Stoppe eine Minute lang jeden Gedanken, wie in der Stopp-Übung.', 'Dann öffne innerlich die Hände: Du hörst auf zu stoppen, ohne etwas zu denken.', 'Leg die Aufmerksamkeit auf den Raum um dich oder auf den ganzen Körper. Gedanken dürfen vorbeiziehen, du folgst keinem.', 'Kommt einer, der dich mitnimmt, blinzle einmal und bleib in der Weite.' ),
			'Stirn, Kiefer und Augen sind ein Messer für die Verkrampfung. Werden sie hart, lass los.', array( 'neu' => 1, 'm' => array( 5, 10 ), 'tags' => array( 'wort', 'koerper' ) ) ),
		mxdu_e( 'defusion', 'gedank', 'Gedanken auf Abstand', 'Die weiche Vorstufe zum Stoppen: Du löst dich vom Inhalt des Gedankens.',
			array( 'Hast du einen Gedanken, setz davor: „Ich habe den Gedanken, dass …“', 'Noch ein Schritt: „Ich bemerke, dass ich den Gedanken habe, dass …“', 'Oder lass ihn wie ein Blatt auf einem Fluss vorbeitreiben.' ),
			'Du musst den Gedanken nicht widerlegen. Er darf da sein, du bist nicht er.', array( 'neu' => 1, 'm' => array( 5 ), 'tags' => array( 'wort' ) ) ),
		mxdu_e( 'phat', 'gedank', 'Der innere Knall (Phat)', 'Aus dem Dzogchen: ein plötzlicher Schnitt durch den Gedanken, der eine Lücke lässt.',
			array( 'Sobald ein Gedanke läuft, setz innerlich einen kurzen, scharfen Knall: PHAT.', 'Bleib in der Lücke danach. Nichts tun, nichts erwarten.', 'Wiederhole es, wenn der nächste Gedanke kommt.' ),
			'Der Knall bleibt innerlich. Er ist ein Schreck für den Gedankenstrom, kein Kampf.', array( 'neu' => 1, 'm' => array( 3, 5 ), 'tags' => array( 'wort' ) ) ),
		mxdu_e( 'wortsatt', 'gedank', 'Wort-Sättigung', 'Ein Wort so oft wiederholen, bis es seinen Sinn verliert. Ein Erlebnis in einer Minute: Wörter sind nur Gebilde.',
			array( 'Such dir ein einfaches Wort, zum Beispiel „Tür“.', 'Sprich es 30 bis 60 Sekunden laut oder innerlich schnell hintereinander.', 'Bemerke den Moment, in dem es nur noch ein Klang ist. Danach dasselbe mit „Ich“ oder deinem Namen.' ),
			'Dieselbe Erfahrung gilt für ganze Sätze und Überzeugungen: Hinter dem Wort ist Stille.', array( 'neu' => 1, 'm' => array( 1, 3 ), 'tags' => array( 'wort' ) ) ),
		mxdu_e( 'pusteblume', 'gedank', 'Die Pusteblume', 'Setz oder leg dich hin, formuliere eine Absicht und kürze ein Wort bis auf den Anfangsbuchstaben.',
			array( 'Schließ die Augen und formuliere eine Absicht. Dein letzter Gedanke bleibt im Hintergrund.', 'Stell dir eine Wiese vor und finde eine Pusteblume. Denke nur noch an sie, immer wieder das Wort.', 'Verkürze das Wort über einige Minuten, bis nur der Anfangsbuchstabe bleibt. Zuletzt lässt du auch den los.', 'Jeden anderen Gedanken unterbrichst du mit einem Blinzeln.' ),
			'Statt des Wortes kannst du auch den Atem oder einen Ton nehmen.', array( 'm' => array( 5, 10 ), 'tags' => array( 'wort', 'bild' ) ) ),
		mxdu_e( 'punkte', 'gedank', 'Hundert Punkte', 'Hält die Bilder an: Der Blick springt zwischen Punkten, ohne etwas zu benennen.',
			array( 'Stell dir etwa hundert kleine Punkte vor den Augen vor.', 'Lass den Blick wahllos von Punkt zu Punkt springen, drei bis fünf pro Sekunde, als würdest du etwas suchen.', 'Nichts benennen, nichts denken.' ),
			'Fällt dir das Bild schwer, nimm echte Punkte: Sterne am Himmel, Muster an der Wand.', array( 'm' => array( 3, 5 ), 'tags' => array( 'bild' ) ) ),
		mxdu_e( 'summen', 'gedank', 'Summen im Kopf', 'Ein Ton, der alles andere verdrängt. Gut, wenn viele Gedanken da sind.',
			array( 'Summe einen Ton innerlich oder in der Brust mit.', 'Nimm nur den Ton wahr, seine Höhe und seine Schwingung.', 'Kommt ein Gedanke, geh zurück zum Ton.' ),
			'Du darfst auch hörbar summen, bis es von selbst leiser wird.', array( 'm' => array( 3, 5 ), 'tags' => array( 'koerper', 'wort' ) ) ),
		mxdu_e( 'kopfmitte', 'gedank', 'Die Mitte des Kopfes', 'Aufmerksamkeit in die Mitte des Kopfes legen. Kribbeln dort zeigt, dass es arbeitet.',
			array( 'Setz dich mit offenen Augen hin und lass den Blick ohne Druck durch den Raum gehen.', 'Leg die Aufmerksamkeit in die Mitte des Kopfes und bleib dort.', 'Gedanken kommen und gehen. Du bleibst in der Mitte.' ),
			'Zwang bringt neue Gedanken. Es darf mühelos sein.', array( 'm' => array( 5, 10 ), 'tags' => array( 'koerper' ) ) ),
		mxdu_e( 'geraeusche', 'gedank', 'Geräusche fühlen', 'Hören, ohne zu deuten oder zu benennen. Besonders im Café gut zu üben.',
			array( 'Hör alle Geräusche als Ganzes an.', 'Benenne nichts: nicht „Auto“, nicht „Stimme“.', 'Bleib bei dem, was du hörst, ohne Geschichte.' ),
			'Zähl nicht, ordne nicht ein. Hören ist genug.', array( 'm' => array( 3, 5 ), 'tags' => array( 'koerper', 'wort' ) ) ),

		// Reine Zeit
		mxdu_e( 'reinezeit', 'zeit', 'Die reine Zeit', 'Nur die reine Zeit zählt: kein Wort, kein inneres Bild. Ein einziges Wort, und die Uhr beginnt neu.',
			array( 'Stell einen Timer auf eine Minute.', 'Denk kein einziges Wort und kein Bild. Bei jedem Wort beginnst du von vorn.', 'Dann drei Minuten.', 'Schon ein bis drei Minuten reine Zeit sind ein Erfolg.' ),
			'Misst du mit dem Gedanken-Zähler, siehst du auch Fortschritt, bevor die erste reine Minute klappt.', array( 'stufe' => 4, 'm' => array( 1, 3 ), 'tags' => array( 'wort', 'bild', 'koerper' ) ) ),
		mxdu_e( 'gong', 'zeit', 'Die Gong-Übung', 'Hilft gegen das Vergessen: Ein Gong im Abstand erinnert dich, dass du gerade dissoziierst.',
			array( 'Stell die Stille-Sitzung auf zehn Minuten.', 'Wähl bei „Gong dazwischen“ den Abstand, zum Beispiel alle 2 Minuten.', 'Bei jedem Gong merkst du: Ich dissoziiere gerade. War ein Gedanke da, lass ihn los und bleib in der Stille.' ),
			'Im Alltag kannst du einen Wecker als Gong nehmen.', array( 'stufe' => 4, 'tool' => 'sitzung', 'tags' => array( 'wort', 'bild', 'koerper' ) ) ),
		mxdu_e( 'blinzeln', 'zeit', 'Dissoziatives Blinzeln', 'Eine unserer wirksamsten Techniken: Beim Blinzeln ist der Gedanke weg.',
			array( 'Augen schließen, Hände gefaltet auf der Brust.', 'Phase 1 (3 Minuten): jeden Gedanken und jedes Bild sofort wegblinzeln.', 'Phase 2 (3 Minuten): nicht mehr eingreifen und der Ruhe nachspüren.', 'Abwechseln, insgesamt etwa 20 Minuten. Der Timer wechselt die Phasen mit einem Gong.' ),
			'Später mit offenen Augen im Alltag, auch präventiv blinzeln, bevor der Gedanke da ist.',
			array( 'stufe' => 5, 'ph' => array( array( 'Phase 1: wegblinzeln', 180 ), array( 'Phase 2: nachspüren', 180 ), array( 'Phase 1: wegblinzeln', 180 ), array( 'Phase 2: nachspüren', 180 ), array( 'Phase 1: wegblinzeln', 180 ), array( 'Phase 2: nachspüren', 180 ) ), 'tags' => array( 'wort', 'bild' ) ) ),
		mxdu_e( 'blinzelalltag', 'zeit', 'Blinzeln im Alltag', 'Mit offenen Augen, ohne aufzufallen: überall einsetzbar, auch präventiv.',
			array( 'Blinzle bewusst, sobald ein Gedanke kommt.', 'Übe es im Café, im Zug oder beim Warten.', 'Später blinzelst du schon, bevor der Gedanke da ist.' ),
			'Das Blinzeln konditioniert sich mit der Zeit. Es wird zum Reflex.', array( 'stufe' => 5, 'm' => array( 3, 5 ), 'tags' => array( 'wort', 'bild' ) ) ),

		// Blick und Wahrnehmung
		mxdu_e( 'gegenstand', 'blick', 'Einen Gegenstand fokussieren', 'Eine Tasse auf dem Tisch, ein Vorhang, ein Stein: Du hältst die Aufmerksamkeit auf einen Gegenstand und siehst ihn extrem genau an.',
			array( 'Wähl einen einfachen Gegenstand, zum Beispiel eine Tasse auf dem Tisch oder einen Vorhang.', 'Setz dich bequem hin, der Gegenstand ist in Blickhöhe, die Augen offen.', 'Sieh ihn extrem genau an: Farbe, Kanten, Schatten, Spiegelungen, Fäden, Risse, kleine Unregelmäßigkeiten.', 'Halte die Aufmerksamkeit bei ihm. Benenne nichts, bewerte nichts.', 'Wandert sie weg, bring sie sanft zurück. Fünf bis zehn Minuten.' ),
			'Am Ende wirkt der Gegenstand oft tiefer, heller oder fremd. Das ist die Wahrnehmung ohne Etikett.', array( 'neu' => 1, 'm' => array( 5, 10 ), 'stufe' => 8, 'tags' => array( 'bild', 'koerper', 'wort' ) ) ),
		mxdu_e( 'lichtpunkt', 'blick', 'Blickfixierung auf einen Lichtpunkt', 'Ein Punkt, der nicht nachfixiert wird. Es entsteht die Glocke, die den Alltag dämpft.',
			array( 'Dunkler Raum, ein kleiner Lichtpunkt in einigen Metern Entfernung.', 'Fixiere ihn, ohne zu denken, ohne nachzufixieren und mit möglichst wenig Blinzeln.', 'Spür die Glocke.' ),
			'Ohrstöpsel helfen, wenn Reize ablenken. Auf Wunsch eine Frequenz aus der Mediathek.', array( 'stufe' => 8, 'm' => array( 5, 10 ), 'tags' => array( 'bild' ) ) ),
		mxdu_e( 'bilder', 'blick', 'Bilder anhalten: das Zielkreuz', 'Damit nicht nur die Worte, sondern auch die inneren Bilder still werden.',
			array( 'Schließ die Augen.', 'Stell dir vor, du schwebst 30 Meter vor dem Haus auf Höhe deines Raumes.', 'Du siehst dich von hinten sitzen und richtest ein Zielkreuz auf deinen Rücken.', 'Die Imagination gerät ins Stocken.' ),
			'Siehst du innerlich keine Bilder, nimm stattdessen den Gegenstand oder den Weiten Blick.', array( 'stufe' => 8, 'm' => array( 5 ), 'tags' => array( 'bild' ) ) ),
		mxdu_e( 'cafe', 'blick', 'Augen bewegen im Café', 'Eine Alltagsform: Die Augen und Ohren beschäftigen, bis der Verstand loslässt.',
			array( 'Bewege die Augen schnell hin und her, überall hin, ohne etwas zu fixieren.', 'Beschäftige zusätzlich die Ohren: Geräusche als Ganzes.', 'Bemerke den Moment, in dem die Gedanken stocken.' ),
			'Das Café ist ein optimaler Raum zum Üben: Alle Sinne sind belegt. Kleine, schnelle Bewegungen genügen.', array( 'stufe' => 8, 'm' => array( 3, 5, 10 ), 'tags' => array( 'bild', 'koerper' ) ) ),
		mxdu_e( 'weit', 'blick', 'Der Weite Blick', 'Open Focus nach Les Fehmi: Statt den Blick auf einen Punkt zu zwingen, legst du die Aufmerksamkeit auf den Raum.',
			array( 'Setz dich hin und lass den Blick weich werden.', 'Nimm den Raum zwischen den Dingen wahr, dann den Raum im eigenen Kopf, dann den Raum zwischen den Augen.', 'Spür die Weite gleichzeitig vorn, hinten und seitlich.' ),
			'Das ist die weiche Variante der Blickfixierung, ohne Anspannung.', array( 'neu' => 1, 'm' => array( 5, 10 ), 'tags' => array( 'bild', 'koerper' ) ) ),
		mxdu_e( 'zwischen', 'blick', 'Die Zwischenräume sehen', 'Castaneda beschreibt, wie man auf die Zwischenräume der Blätter schaut. So entsteht das Sehen ohne Benennen.',
			array( 'Such dir einen Baum, einen Busch oder ein Muster mit Lücken.', 'Schau nicht auf die Blätter, sondern auf die Lücken dazwischen.', 'Lass den Blick weich, halte ihn dort fünf Minuten.' ),
			'Du kannst es auch mit Schatten üben, mit den Schatten der Blätter auf dem Boden.', array( 'neu' => 1, 'm' => array( 5 ), 'tags' => array( 'bild' ) ) ),
		mxdu_e( 'gang', 'blick', 'Gehen mit weichem Blick', 'Der Gang der Kraft nach Castaneda: Der Blick ruht etwas über dem Horizont, die Ränder sind wach.',
			array( 'Geh langsam in einem Park, einem Garten oder einem leeren Raum.', 'Lass den Blick weich leicht über den Horizont gleiten und nimm die Ränder des Bildes wahr.', 'Setz die Füße bewusst, leise, und hör die Geräusche als Ganzes.' ),
			'Spazieren ist ein optimaler Raum zum Üben: Alle Sinne sind belegt, der Verstand hat keine Zeit für Geschichten. Nur beim Autofahren übst du nicht.', array( 'neu' => 1, 'm' => array( 10, 20 ), 'tags' => array( 'koerper', 'bild' ) ) ),
		mxdu_e( 'spazieren', 'blick', 'Dissoziation beim Spazierengehen', 'Zu Fuß unterwegs ist der optimale Raum: Augen, Ohren, Haut und Gleichgewicht sind belegt, der Verstand findet keinen Platz.',
			array( 'Geh in deinem Tempo und lass den Blick weich werden, der Panoramablick öffnet sich.', 'Nimm alle Geräusche als Ganzes wahr und spür bei jedem Schritt den Boden.', 'Kommt ein Gedanke, blinzle ihn weg und geh weiter. Zähle die reine Zeit zwischen den Gedanken.', 'Nach 10 bis 20 Minuten kommt oft die Zurücknahme: Die Straße wirkt wie eine Kulisse.' ),
			'Nur beim Autofahren übst du nicht. Zu Fuß ist alles erlaubt.', array( 'neu' => 1, 'm' => array( 10, 20 ), 'tags' => array( 'koerper', 'bild', 'wort' ) ) ),
		mxdu_e( 'einkaufen', 'blick', 'Dissoziation beim Einkaufen', 'Ein Supermarkt ist ein Übungsraum: viele Reize, viele Menschen, viel zu sehen. Genau das belegt alle Sinne.',
			array( 'Geh durch die Gänge und lass den Blick weich werden, ohne etwas zu fixieren.', 'Greif in die Regale, ohne zu benennen, was du siehst. Nimm Farben, Formen und Bewegung wahr.', 'Beobachte die Menschen wie Statisten in einer Szene. Du musst nicht darüber denken, wer was kauft.', 'Merke dir die Einkaufsliste vorher oder schreib sie auf, damit der Verstand nichts beschäftigt.' ),
			'Menschenmengen sind die beste Umgebung, um den Beobachter zu üben.', array( 'neu' => 1, 'm' => array( 10, 20 ), 'tags' => array( 'bild', 'koerper', 'wort' ) ) ),
		mxdu_e( 'szenen', 'blick', 'Szenen ohne Deutung', 'Menschen und Dinge ansehen, ohne sie einzuordnen: nur Formen, Farben, Bewegung.',
			array( 'Schau Menschen und Dinge an, ohne zu urteilen.', 'Nur Formen, Farben und Bewegung.', 'Hier zeigt sich schnell der Panoramablick.' ),
			'Dein Blick wird weich, der Kopf leiser.', array( 'm' => array( 3, 5 ), 'tags' => array( 'bild' ) ) ),

		// Tiefer gehen
		mxdu_e( 'protokoll', 'tiefe', 'Zeichen und Tarnungen protokollieren', 'Wenn es wirkt, melden sich Zeichen. Der Verstand tarnt sich mit Müdigkeit, Ablenkung und Vergessen.',
			array( 'Schreib nach jeder Übung auf: Welche Zeichen kamen?', 'Welche Tarnung hat dich herausgeholt: müde, abgelenkt, „später“, ein toller Gedanke, Angst?', 'Kommt Angst oder Bedrohung, bleib dabei: benennen, ganz fühlen, Verantwortung übernehmen, Herz öffnen, weitermachen.' ),
			'Im Zeichen-Atlas hakst du die Zeichen ab und bekommst die Erklärung dazu.', array( 'stufe' => 6, 'tool' => 'zeichen', 'tags' => array( 'wort', 'bild', 'koerper' ) ) ),
		mxdu_e( 'sprung', 'tiefe', 'Der Sprung im Bett', 'Die gesammelte Energie lenken: in den Astralkörper, in einen Klartraum, in Klarheit.',
			array( 'Im Bett, Augen zu, eine Minute die klare Absicht: „Ich wechsle über die Dissoziation in den Astralkörper.“', 'Dann drei Minuten kein Wort.', 'Danach immer zurückholen und aufschreiben, was geschah.' ),
			'Wichtiger als der Sprung ist die Rückkehr und das Einordnen danach.', array( 'stufe' => 9, 'm' => array( 4 ), 'tags' => array( 'wort', 'bild', 'koerper' ) ) ),
		mxdu_e( 'energie', 'tiefe', 'Energie lenken, Erkenntnisse später', 'Tagsüber: Energie sammeln und die Erkenntnisse erst ein bis zwei Stunden später zulassen.',
			array( 'Nimm dir vor der Stille vor: Erkenntnisse kommen erst in ein bis zwei Stunden.', 'Sammle die Energie in der Stille.', 'Nach der Pause lässt du die Einsichten zu und schreibst sie auf.' ),
			'So bleibt die Stille ungestört. Die Erkenntnisse kommen in Ruhe.', array( 'stufe' => 9, 'tags' => array( 'wort' ) ) ),
		mxdu_e( 'mischpult', 'tiefe', 'Das Mischpult', 'Neu bei Matrixxer, im Test: Du unterdrückst nichts. Du besetzt alle anderen Kanäle, bis fürs Wort nichts mehr übrig bleibt.',
			array( 'Zieh innerlich einen Regler nach dem anderen auf, der Wort-Regler wird nie angefasst.', 'Raum (30 Sekunden): das weite Sehen. Geräusche (30 Sekunden): alle als Ganzes. Körper (30 Sekunden): der ganze Körper auf einmal. Atem (30 Sekunden): der Rhythmus.', 'Dann zwei Minuten alles gleichzeitig. Der Timer führt dich durch die Kanäle.' ),
			'Erzähl uns im Gespräch mit Cognitus, was bei dir passiert. Wir werten es aus.',
			array( 'neu' => 1, 'ph' => array( array( 'Raum: das weite Sehen', 30 ), array( 'Geräusche: alle als Ganzes', 30 ), array( 'Körper: der ganze Körper', 30 ), array( 'Atem: der Rhythmus', 30 ), array( 'Alles gleichzeitig, nichts festhalten', 120 ) ), 'tags' => array( 'koerper', 'bild', 'wort' ) ) ),
		mxdu_e( 'troxler', 'tiefe', 'Troxler: die Welt verschwindet', 'Ein Experiment in einer Minute: Dein Gehirn baut das Bild, es zeigt nicht nur, was da ist.',
			array( 'Setz dich vor eine einfache Fläche, eine Wand oder den Himmel.', 'Fixiere mit starrem Blick einen Punkt, ohne zu blinzeln, 20 bis 30 Sekunden.', 'Achte auf die Ränder deines Gesichtsfeldes: Sie werden grau und lösen sich auf.' ),
			'Du erlebst, dass das Bild gebaut wird. Das ist ein Hinweis auf die Simulation.', array( 'neu' => 1, 'm' => array( 1 ), 'tags' => array( 'bild' ) ) ),
		mxdu_e( 'gummihand', 'tiefe', 'Die Gummihand', 'Du erlebst, dass das Gefühl für „mein Körper“ gebaut wird.',
			array( 'Leg die linke Hand hinter eine Wand oder ein Buch, sodass du sie nicht siehst.', 'Leg eine Gummihand oder einen gefüllten Handschuh sichtbar daneben.', 'Lass eine zweite Person beide Hände mit zwei Pinseln an der gleichen Stelle und im gleichen Rhythmus streicheln, fünf Minuten lang. Du schaust nur auf die falsche Hand.', 'Achte darauf, wann die falsche Hand zu deiner wird.' ),
			'Schlägt jemand danach auf die Gummihand, zuckst du oft zusammen. So stark ist die Illusion.', array( 'neu' => 1, 'm' => array( 5 ), 'tags' => array( 'koerper' ) ) ),
		mxdu_e( 'spiegel', 'tiefe', 'Das fremde Gesicht im Spiegel', 'Nach dem Forscher Giovanni Caputo: Im schwachen Licht verändert sich das Gesicht, bei vielen auch das Ich-Gefühl.',
			array( 'Schwaches Licht, eine kleine Lampe seitlich hinter dir. Der Spiegel eine Armlänge entfernt.', 'Schau zehn Minuten ruhig in dein Gesicht, ohne zu fixieren.', 'Du siehst das Gesicht fließen, ältere oder fremde Gesichter. Bleib Beobachter.', 'Danach unbedingt zurückholen: Licht an, Füße spüren, Datum und Ort sagen.' ),
			'Das passt zu der Wahrnehmung „fremdes Spiegelbild“: Das Gesicht gehört dir nicht.', array( 'neu' => 1, 'm' => array( 10 ), 'zur' => 1, 'tags' => array( 'bild' ) ) ),
		mxdu_e( 'ganzfeld', 'tiefe', 'Das Ganzfeld', 'Ein gleichmäßiges Sehfeld mit gleichmäßigem Rauschen: Nach 10 bis 20 Minuten entsteht ein Zustand wie die Glocke.',
			array( 'Schneide zwei Tischtennisbälle in der Mitte durch und leg die Hälften über die Augen. Die Augen bleiben darunter offen.', 'Eine rote Lampe beleuchtet sie gleichmäßig. Dazu weißes Rauschen über Kopfhörer.', 'Lass den Blick weich. Das Bild wird gleichförmig, dann entstehen Bilder oder Weite.', 'Danach zurückholen.' ),
			'Das Sehfeld wird nicht mehr „gebaut“. Der Verstand lässt oft los.', array( 'neu' => 1, 'm' => array( 15, 20 ), 'zur' => 1, 'tags' => array( 'bild', 'koerper' ) ) ),
		mxdu_e( 'pendeln', 'tiefe', 'Pendeln und Dosieren', 'Wenn es heftig wird: Du gehst nicht mit einem Schlag in die Angst, sondern pendelst in kleinen Dosen.',
			array( 'Such dir einen sicheren Anker: einen Ort, eine Berührung, einen Gegenstand.', 'Geh einen Atemzug lang auf die Angst zu, spür sie, benenne sie.', 'Geh zurück zum Anker, spür den Boden. Dann wieder ein Stück vor.', 'Wiederhole das, bis die Angst kleiner wird. Ab 7 auf dem Angst-Regler erden.' ),
			'So gehst du hindurch, ohne in die Überflutung zu kommen.', array( 'neu' => 1, 'm' => array( 5 ), 'tags' => array( 'koerper' ) ) ),

		// Messen und Hilfe (Werkzeuge)
		mxdu_e( 'startpunkt', 'messen', 'Dein Startpunkt', 'Zwei Fragen: Wie denkst du, und wie lange hältst du ohne Wort durch? Daraus ergeben sich die Stufen, die gleich für dich offen sind, und die Techniken, die zu dir passen.',
			array(), '', array( 'tool' => 'startpunkt' ) ),
		mxdu_e( 'zaehler', 'messen', 'Gedanken-Zähler', 'Du tippst bei jedem Wort oder Bild. So siehst du Fortschritt, schon bevor die erste reine Minute klappt.',
			array(), '', array( 'tool' => 'zaehler' ) ),
		mxdu_e( 'sitzung', 'messen', 'Stille-Sitzung', 'Eine geführte Sitzung mit Gong. Am Anfang führt Cognitus oft, dann immer seltener, am Ende bleibt nur die Stille.',
			array(), '', array( 'tool' => 'sitzung' ) ),
		mxdu_e( 'abruf', 'messen', 'Abruf-Zeit', 'Wie schnell kommst du in die Stille? Das Ziel ist der Wechsel in Sekunden.',
			array(), '', array( 'tool' => 'abruf' ) ),
		mxdu_e( 'zeichen', 'messen', 'Zeichen-Atlas', 'Hake an, was du erlebt hast, und bekomme die Erklärung dazu. Alle Wahrnehmungen in der Dissoziation sind korrekt.',
			array(), '', array( 'tool' => 'zeichen' ) ),
		mxdu_e( 'angst', 'messen', 'Angst-Regler', 'Die Angst ist der Anker. Der Regler zeigt, ob du noch hindurchgehst oder schon überflutest.',
			array(), '', array( 'tool' => 'angst' ) ),
		mxdu_e( 'fehler', 'messen', 'Was, wenn nichts passiert?', 'Die Fehlersuche: Was du siehst, was dahintersteckt und was du ändern kannst.',
			array(), '', array( 'tool' => 'fehler' ) ),
		mxdu_e( 'stich', 'messen', 'Stichprobe: Wo war ich?', 'Mehrmals am Tag kurz festhalten: im Gedankenstrom, im Körper oder im Beobachter?',
			array(), '', array( 'tool' => 'stich' ) ),
		mxdu_e( 'gemeinsam', 'messen', 'Gemeinsame Stille', 'Täglich zur selben Zeit mit anderen im Kurs üben. Das trägt.',
			array(), '', array( 'tool' => 'gemeinsam' ) ),
		mxdu_e( 'flux', 'messen', 'FLUX-Stille', 'Einmal pro Woche eine Stille, in die du FLUX einlädst.',
			array(), '', array( 'tool' => 'flux' ) )
	);
	return $k;
}
function mxdu_find( $id ) { foreach ( mxdu_katalog() as $e ) { if ( $e['id'] === $id ) { return $e; } } return null; }
/** Der Technik-Finder: je Denkweise die passenden Übungen, je Stand die Starthilfen */
function mxdu_empfehlung( $typ, $zeit ) {
	$map = array(
		'wort'    => array( 'stopp', 'blinzeln', 'wortsatt', 'phat', 'lassen', 'kopflos' ),
		'bild'    => array( 'gegenstand', 'lichtpunkt', 'weit', 'punkte', 'zwischen', 'bilder' ),
		'koerper' => array( 'mischpult', 'kopfmitte', 'summen', 'gang', 'gegenstand', 'teilen' ),
		'weiss'   => array( 'gegenstand', 'blinzeln', 'erdung', 'wortsatt' ),
	);
	$o = isset( $map[ $typ ] ) ? $map[ $typ ] : array();
	if ( in_array( $zeit, array( 'kaum', '30' ), true ) ) { $o = array_merge( array( 'erdung', 'zaehler' ), $o ); }
	return array_values( array_unique( $o ) );
}
/** Die Zeichen für den Atlas: Tiefe (1 bis 5), id, Name, Erklärung */
function mxdu_zeichen() {
	return array(
		array( 1, 'selbst', 'Selbstbeobachtung, fremde Stimme', 'Du siehst dir zu, deine eigene Stimme kann fremd klingen. Das Alltags-Ich lockert sich.' ),
		array( 1, 'zaeh', 'Zähflüssiges Denken', 'Du verlierst im Gespräch den Faden oder wechselst abrupt das Thema. Der Verstand wird langsamer.' ),
		array( 1, 'distanz', 'Distanz', 'Du identifizierst dich weniger mit Rolle und Problemen. Nach 10 bis 20 Minuten wäre dir egal, wenn die Welt unterginge.' ),
		array( 1, 'profan', 'Alles wirkt gestellt', 'Menschen sagen einen Text auf, alles ist wie ein Film. Oft Lachen. Das ist die Zurücknahme.' ),
		array( 1, 'gaensehaut', 'Gänsehaut von innen, Vibrieren', 'Energie wird gespeichert. Es zeigt, dass es arbeitet.' ),
		array( 1, 'panorama', 'Panoramablick', 'Der Blick weitet sich, du siehst die Landschaft als Ganzes. Oft nach 5 bis 30 Minuten ruhiger Übung.' ),
		array( 1, 'glocke', 'Die Glocke', 'Die Außenwelt wird gedämpft, du bist ruhig und klar, nicht in Trance.' ),
		array( 2, 'blockade', 'Leere im Kopf', 'Keine Idee und kein halber Satz mehr. Dann ist dir der Eintritt gelungen, jetzt geht es ums Halten.' ),
		array( 2, 'hinterfragen', 'Selbsthinterfragung', 'Das Misstrauen wendet sich nach innen: Warum habe ich das getan? Es klärt.' ),
		array( 2, 'solar', 'Druck im Solarplexus, inneres Zittern', 'Der Körper aktiviert die Speicherung der Energie. Zittern in jeder Zelle gehört dazu.' ),
		array( 2, 'bedrohung', 'Bedrohungsgefühl', 'Der Verstand fühlt sich bedroht, weil er nicht mehr rechnen kann. Er tarnt sich so und will seinen Job zurück.' ),
		array( 2, 'gefuehle', 'Gefühlsschwankungen, Sorgen', 'Ohne äußeren Anlass. Die Gegenwehr des Egos, vorübergehend.' ),
		array( 2, 'angst', 'Angst, Panik, Kälte, Zähneklappern', 'Die Urangst, der Anker deines Egos. Benennen, ganz fühlen, Verantwortung übernehmen, Herz öffnen.' ),
		array( 3, 'kippen', 'Das Bild kippt weg', 'Für einen Bruchteil einer Sekunde, als würde jemand die Kamera wackeln. Dein Fokus hat sich verschoben.' ),
		array( 3, 'depers', 'Alltags-Ich wie gelöscht', 'Du bist dir fremd, das Langzeitgedächtnis ist wie ausgelöscht. Oft das Gefühl, dass alles perfekt ist.' ),
		array( 3, 'aspekte', 'Aspekte wahrnehmen, hören, wechseln', 'Deine Persönlichkeitsanteile werden hörbar. Manchmal wird es kurz schwarz wie ein Szenenwechsel.' ),
		array( 3, 'beobachter', 'Der Beobachter, die Wissensebene', 'Du schaust all das ruhig an. Wissen fließt dir zu.' ),
		array( 4, 'inkarn', 'Aspekte früherer Inkarnationen', 'Meist eins oder zwei. Du kannst auf ihr Wissen zugreifen. Im Beobachter bleiben, nicht dem Impuls folgen.' ),
		array( 4, 'ortswechsel', 'Ortswechsel', 'Die Umgebung wechselt in Sekunden. Bleib sitzen und sammle Informationen.' ),
		array( 4, 'membran', 'Das wahre Selbst, die Membran', 'Der Kokon, das Ei, in dem wir alle sitzen. Jede Seele sitzt in ihrer eigenen Hülle.' ),
		array( 5, 'huelle', 'Aus der Hülle heraus', 'Realitäten anwählen. Das haben wir in der Dissoziation gesehen, wir arbeiten in diese Richtung.' ),
	);
}
function mxdu_fehler() {
	return array(
		array( 'Ständig Gedanken, nichts wird still', 'Zu lang oder zu hart gestartet.', 'Miss mit dem Gedanken-Zähler eine Minute. Wechsle von Stopp zu Blinzeln oder Gegenstand. Zähle deine Gedanken, statt Stille zu erzwingen.' ),
		array( 'Es verkrampft, Druck in Stirn und Kiefer', 'Du stoppst mit Gewalt. Das bringt die Gedanken stärker zurück.', 'Wechsle zu „Vom Stoppen zum Lassen“, zum Weiten Blick oder zum Mischpult. Lass die Hände offen.' ),
		array( 'Müde, schläfrig', 'Echte Müdigkeit oder die Tarnung des Verstandes.', 'Üben mit offenen Augen, aufrecht, bei Licht, zu einer anderen Tageszeit. Wach-Check: Kannst du danach sagen, was du gesehen und gehört hast?' ),
		array( 'Wach oder nur weggedämmert?', 'Beides fühlt sich still an.', 'Stille ist klar und weit, Wörter sind scharf, wenn du sie rufst. Dämmern ist weich und verschwommen, du verlierst den Faden.' ),
		array( 'Langeweile, „es klappt nicht“', 'Eine Tarnung. Der Verstand sucht Beschäftigung.', 'Kurze Einheiten, eine bis drei Minuten, mehrmals am Tag. Probiere den Gegenstand oder die Wort-Sättigung.' ),
		array( 'Kopfkino, innere Bilder', 'Die Bilder halten sich länger als Worte.', 'Lichtpunkt, Zielkreuz, hundert Punkte oder der Gegenstand. Hast du keine inneren Bilder, nimm die Wahrnehmungs-Übungen.' ),
		array( 'Angst oder Panik', 'Der Anker des Egos. Du bist an einem wichtigen Punkt.', 'Angst-Regler: bis 6 weitergehen, ab 7 erden. Pendeln und Dosieren, in kleineren Dosen. Zurückholen nutzen.' ),
		array( 'Nach Wochen nichts spürbar', 'Zu selten, zu kurz oder die falsche Technik.', 'Prüf den Zeichen-Atlas, mach den Technik-Finder, üb an einer festen Uhrzeit, nutze die Gemeinsame Stille und steigere die Zeit langsam.' ),
		array( 'Plötzliche tolle Erkenntnisse mitten in der Übung', 'Eine Tarnung des Verstandes.', 'Nimm dir vorher vor, Erkenntnisse erst ein bis zwei Stunden danach zuzulassen. Verschiebe sie um zehn Minuten.' ),
		array( 'Du übst nicht regelmäßig', 'Kein fester Ablauf.', 'Feste Uhrzeit, ein ruhiger Ort, Handy aus. Stell drei Wecker am Tag als Stichprobe, nutze die Gemeinsame Stille.' ),
	);
}
