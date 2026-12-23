<?php
/**
 * Matrixxer Core: Academy, Bereich Hypnagoge Zustände (fester Text von Nicki & Jonathan). Kapitel und Lektionen in der Reihenfolge der Anzeige.
 * Felder je Lektion: id (fest, daran hängt der Fortschritt), t = Titel, p = Absätze, tech = Techniken (Name, Text, Tipp), ue = Übung.
 */
defined( 'ABSPATH' ) || exit;

function mxacd_c_hypnagog() {
	return array(
		'icon' => '🌗', 'titel' => 'Hypnagoge Zustände', 'sub' => 'Das Erleben zwischen Wachen und Schlaf', 'farbe' => '#0f7b8a',
		'intro' => 'Der Übergang zwischen Wachen und Schlafen ist eine eigene Welt. Hier lernst du, ihn zu erkennen, bewusst zu begleiten und zu nutzen.',
		'gruppen' => array(
			array( 'Grundlagen', array(
				array( 'id' => 'was', 't' => 'Was sind hypnagoge Zustände?', 'p' => array(
					'Hypnagog nennt man den Zustand beim Einschlafen, hypnopomp den beim Aufwachen. Dazwischen liegt ein Bereich, in dem du weder ganz wach noch ganz im Schlaf bist.',
					'Jeder Mensch durchläuft ihn jede Nacht, die meisten merken es nur nicht. Wer ihn bewusst erlebt, begegnet eigenen Bildern, Klängen und Gefühlen, oft sehr lebendig.',
					'Dieser Zustand ist die Tür zu Klarträumen und zu Astralreisen. Wer lernt, hier wach zu bleiben, hat die wichtigste Fähigkeit für beide.',
					'Das Wichtigste ist Gelassenheit. Der Zustand zeigt sich, wenn du nichts erzwingst.',
				), 'ue' => 'Achte heute Abend beim Einschlafen auf den Moment, in dem Gedanken in Bilder übergehen. Mehr musst du nicht tun.' ),
				array( 'id' => 'erleben', 't' => 'Was du erleben kannst', 'p' => array(
					'Die Bandbreite ist groß. Häufig sind Farbmuster, Lichtblitze, Gesichter und Landschaften wie kleine Filme. Dazu kommen Klänge, Stimmen, Musik oder ein Rauschen.',
					'Auch der Körper meldet sich: Schwere, Leichtigkeit, Kribbeln, Wärme, ein Gefühl von Schweben oder Fallen. Manche hören ihren Namen oder ein Klopfen.',
					'Hier öffnet sich deine Wahrnehmung, und deshalb sind die Erscheinungen flüchtig und verändern sich ständig.',
					'Du musst nichts festhalten. Beobachte, lass sie kommen und gehen und schau, was sich zeigt.',
				) ),
				array( 'id' => 'abgrenzung', 't' => 'Hypnagogie, Klartraum, Astralreise: die Unterschiede', 'p' => array(
					'Hypnagogie ist der Zustand an der Schwelle zum Schlaf, in dem du Bilder und Klänge beobachtest. Der Körper ist noch nicht eingeschlafen, du bleibst Zuschauer.',
					'Im Klartraum bist du mitten in der Traumwelt und weißt, dass du träumst. Dort kannst du dich bewegen und handeln.',
					'Bei einer Astralreise erlebt man das Lösen vom Körper und eine Wahrnehmung, die sich stabiler und echter anfühlt. Manche vergleichen den Unterschied mit Schwarzweiß-Fernsehen und HD.',
					'Die Übergänge sind fließend. Wer im Halbschlaf wach bleibt, hat die Tür zu beiden anderen Zuständen in der Hand.',
				) ),
				array( 'id' => 'zucken', 't' => 'Zucken, Fallen, Geräusche', 'p' => array(
					'Viele erschrecken, wenn der Körper kurz zuckt oder man das Gefühl hat zu fallen. Das ist ein bekanntes Phänomen: Die Muskeln entspannen, und das Gehirn deutet das als Sturz.',
					'Auch laute Knalle im Kopf, Klingeln oder das Gefühl, jemand rufe deinen Namen, gehören dazu. Sie gehören zum Übergang und vergehen von selbst.',
					'Wenn du dich erschreckst, atme tief ein und aus und sag dir: Das ist nur der Übergang. Danach gehst du ruhig wieder hinein.',
					'Hilfreich ist ein dunkler, ruhiger Raum und keine Aufregung kurz vor dem Schlafen.',
				) ),
				array( 'id' => 'achtung', 't' => 'Worauf du achten solltest', 'p' => array(
					'Der Halbschlaf braucht Ausdauer und Geduld.',
					'Schlafmangel ist der größte Gegner. Wer ständig an Übungen sitzt und zu wenig schläft, schadet sich. Plane Übungsnächte und freie Nächte.',
					'Schreib auf, was du erlebst, und halte es als Beobachtungsmaterial fest. Die Bedeutung zeigt sich mit der Zeit.',
				) ),
				array( 'id' => 'tagebuch', 't' => 'Dein Hypnagog-Tagebuch', 'p' => array(
					'Wer aufschreibt, erkennt Muster. Im Nachtlabor tippst du dafür auf „Eintrag machen“ und wählst „Hypnagog“. Dort hältst du fest, was du im Halbschlaf erlebt hast.',
					'Schreibe auf: die Uhrzeit, die Technik, was du gesehen oder gespürt hast und wie lange du wach geblieben bist. Kurze Stichworte genügen.',
					'Nach ein bis zwei Wochen siehst du, wann dir das Wachbleiben leichter fällt, welche Methode wirkt und welche Bilder wiederkehren. Das macht dein Üben gezielt.',
				), 'ue' => 'Mach nach der nächsten Übung im Nachtlabor einen Eintrag mit der Auswahl „Hypnagog“.' ),
			) ),
			array( 'Bewusst bleiben', array(
				array( 'id' => 'techniken', 't' => 'Die 10 Techniken, um beim Einschlafen bewusst zu bleiben', 'p' => array(
					'Das Ziel ist, einen kleinen wachen Teil zu behalten, während der Körper einschläft. Probiere die Methoden einzeln aus und bleib bei der, die sich natürlich anfühlt.',
				), 'tech' => array(
					array( 'Atem zählen', 'Zähle ruhig deine Atemzüge von eins bis zehn und fang wieder an. Verlierst du den Faden, beginne neu.', 'Wenn du mehrfach den Faden verlierst, bist du schon im Übergang.' ),
					array( 'Bilder beobachten', 'Schau mit geschlossenen Augen auf die Muster und Bilder, die von selbst auftauchen, wie ein Zuschauer.', 'Nichts steuern. Nur schauen.' ),
					array( 'Sinneszyklen', 'Gehe der Reihe nach durch: Sehen, Hören, Fühlen. Immer nur leicht auf den jeweiligen Sinn achten.', 'Zwei bis drei Runden reichen.' ),
					array( 'Schlüssel-Methode', 'Halte beim Einschlafen leicht einen Schlüssel in der Hand. Wenn er fällt, bist du eingeschlafen. Dieser Moment ist dein Zeichen.', 'Alternativ der Unterarm: Er fällt, wenn du wegdriftest.' ),
					array( 'Beine anwinkeln', 'Lege dich auf den Rücken und winkle ein Bein leicht an. Schläfst du ein, rutscht es weg, und du wirst kurz wach.', 'Nur ein sanfter Anker, keine Anstrengung.' ),
					array( 'Wach-Haltung', 'Du legst dich so hin, dass du fast, aber nicht ganz einschläfst, zum Beispiel halb sitzend mit leichter Spannung.', 'Nur für kurze Übungen, nicht jede Nacht.' ),
					array( 'Wellenreise durch den Körper', 'Lass deine Aufmerksamkeit in langsamen Wellen von den Füßen bis zum Kopf und zurück wandern.', 'Bei jeder Welle ein Stück mehr loslassen.' ),
					array( 'Zählen in den Traum', 'Zähle langsam „Eins, ich träume. Zwei, ich träume …“, bis die Bilder kommen.', 'Wenn du dich verzählst, ist das gut.' ),
					array( 'Dunkelheit als Raum', 'Stell dir die Schwärze hinter den Lidern als weiten Raum vor und lass dich hineinsinken.', 'Keine Gedanken über den Raum, nur dort sein.' ),
					array( 'Mittagsschlaf', 'Ein kurzer Schlaf am Tag eignet sich gut zum Üben, weil du leichter wach bleibst. Setze dich dafür bequem hin und stelle einen Wecker.', '30 bis 45 Minuten reichen.' ),
				), 'ue' => 'Wähle eine Methode und probiere sie an drei Abenden. Notiere kurz, was du bemerkt hast.' ),
				array( 'id' => 'einschlafen', 't' => 'Einschlafen und wach bleiben: die Schlaf-Simulation', 'p' => array(
					'Die wirksamste Hilfe ist die Schlafsimulation. Du legst dich ruhig hin, atmest langsam und gleichmäßig und hältst die Augen etwa 30 Sekunden still. Der Körper glaubt, du schläfst, und gleitet hinüber. Dein Geist bleibt wach.',
					'Meide die Seitenlage, solange du übst. Ein Drehimpuls ist ein Test, ob dein Geist noch zu wach ist. Drehsignale ignorierst du.',
					'Dazu passt die Schlüsselwort-Methode: Wenn du nachts aufwachst, wiederholst du ein paar Stichwörter deines Traums und bleibst still. Am Morgen rufst du sie ab.',
					'Das Luftanhalten, das manchmal empfohlen wird, ist nicht nötig.',
				), 'ue' => 'Übe heute Abend die Schlafsimulation: ruhig, gleichmäßig, 30 Sekunden die Augen still.' ),
				array( 'id' => 'verlaengern', 't' => 'Den Zustand verlängern: passiv beobachten', 'p' => array(
					'Meist hältst du den Halbschlaf nur drei bis zehn Sekunden, bevor du einschläfst. Mit Übung wird er länger.',
					'Der wichtigste Schlüssel ist passives Beobachten: Du schaust zu wie bei einem Film und greifst nicht ein. Wer eingreift, wird wach. Wer nichts tut, schläft ein. Du hältst genau die Mitte, wie auf einem schmalen Grat. So bleiben die Szenen länger und werden mit Übung zusammenhängender und logischer.',
					'Das kann auftauchen: Szenen von Wüsten und Karawanen, Gesichter und Wesen, Landschaften, Musik oder Stimmen. Konzentriere dich auf verschiedene Körperstellen, dann ändert sich oft die Bildqualität. Mit Übung kannst du gezielt über Landschaften fliegen oder mit den Stimmen sprechen.',
					'Zeigt sich ein Wesen und du möchtest es nicht, schicke es freundlich weg. Lange Diskussionen sind nicht nötig.',
					'Wenn du aufschreckst, etwa durch Zucken, Knall oder Blitz, bleibe gelassen. Prüfe kurz, ob um dich alles ruhig ist, atme tief und gehe wieder hinein. Das Aufschrecken ist ein bekanntes Muster und verliert mit der Zeit seine Wirkung.',
					'Übe täglich, aber kurz. Fünf bis zehn Minuten reichen. Auch ein ruhiger Abend und ausreichend Schlaf helfen mehr als jede Technik.',
				), 'ue' => 'Übe drei Abende lang, die Bilder nur zu beobachten, und notiere, wie viele Sekunden du schätzungsweise bleibst.' ),
				array( 'id' => 'morgen', 't' => 'Beim Aufwachen: Halbschlaf am Morgen', 'p' => array(
					'Der Zustand beim Aufwachen ist besonders gut zum Üben. Der Schlafdruck ist niedrig, du bist ausgeruht, und der Übergang dauert oft länger.',
					'Stelle einen Wecker, der dich etwas früher weckt, bleibe liegen und gehe mit einer Technik wieder in den Halbschlaf. Das ist mit der DEILD-Methode verwandt, bei der du aus einem Traum aufwachst und still wieder hineingehst.',
					'Bleibe völlig ruhig, öffne die Augen nicht und bewege dich nicht. Lass die Gedanken wieder in Bilder übergehen. Oft kommen jetzt die lebendigsten Zustände.',
					'Das funktioniert vor allem am Wochenende, wenn du nach dem Üben weiterschlafen kannst.',
				), 'ue' => 'Stelle am Wochenende den Wecker 90 Minuten früher als sonst, bleibe still und versuche, in den Halbschlaf zurückzukehren.' ),
				array( 'id' => 'toene', 't' => 'Alpha, Theta und Töne', 'p' => array(
					'Der Übergang vom Wachen zum Schlafen verläuft über Zustände, die man Alpha (entspannt) und Theta (sehr tief entspannt, Einschlafschwelle) nennt. Der hypnagoge Zustand liegt genau an diesem Übergang: Alpha klingt ab, Theta übernimmt.',
					'Hilfreich sind ruhige Töne mit Alpha-Rhythmus. Binaurale Töne brauchen Kopfhörer, isochrone Töne laufen über Lautsprecher. Lausche, bis sich nach etwa zehn Minuten tiefe Entspannung einstellt, und beobachte die Bilder.',
					'Das Einschlafen dabei ist normal. Beginne am nächsten Abend neu.',
					'Entscheidend ist, dass es dich entspannt.',
				), 'ue' => 'Höre 15 Minuten ruhige Alpha-Töne mit geschlossenen Augen und notiere danach, was du gesehen oder gehört hast.' ),
				array( 'id' => 'tor', 't' => 'Das Tor zu Klartraum und Astralreise', 'p' => array(
					'Klartraum und Astralreise beginnen oft im Halbschlaf. Wer hier bewusst bleibt, kann direkt in den Traum gleiten, ohne zwischendurch das Bewusstsein zu verlieren.',
					'Die Bilder im Halbschlaf werden im Laufe der Minuten dichter und stabiler. Irgendwann ist die Szene da, und du bist mittendrin. Das ist der Übergang.',
					'Wichtig ist: nicht zu schnell in die Szene springen. Warte, bis sie dreidimensional wirkt und sich der Körper schwer anfühlt. Dann kannst du eintreten, zum Beispiel indem du dich in Gedanken auf einen Punkt zubewegst.',
					'Wenn du dabei hochschreckst, ist das normal. Bleibe geduldig, in der nächsten Nacht läuft es oft besser.',
				) ),
			) ),
			array( 'Bilder und Botschaften nutzen', array(
				array( 'id' => 'ideen', 't' => 'Ideen aus dem Halbschlaf', 'p' => array(
					'Der Halbschlaf ist auch eine Quelle für Einfälle. Viele Künstler und Erfinder berichten, dass ihnen Lösungen genau in diesem Moment einfielen.',
					'Damit nichts verloren geht, lege Stift und Papier oder ein Diktiergerät bereit. Notiere sofort ein Stichwort. Ausführlich kannst du später schreiben.',
					'Du kannst sogar gezielt vorgehen: Stelle dir vor dem Einschlafen eine Frage und lass sie los. Achte darauf, was im Übergang auftaucht.',
					'Nicht jeder Einfall ist brauchbar. Prüfe am Tag nüchtern, was davon trägt.',
				), 'ue' => 'Stelle dir heute Abend eine Frage und lege einen Stift bereit. Notiere am Morgen, was du bemerkt hast.' ),
				array( 'id' => 'fragen', 't' => 'Fragen stellen und Antworten empfangen', 'p' => array(
					'Der Halbschlaf ist ein guter Moment für Fragen, weil die Filter des Alltagsverstandes schwächer sind. Du legst die Frage im Wachzustand fest und nimmst sie mit in den Übergang.',
					'So geht es: Formuliere eine einfache, offene Frage („Was ist mein nächster Schritt?“). Wiederhole sie, entspanne dich, gehe in den Halbschlaf und lass sie los. Dann beobachte ohne einzugreifen: Bilder, Stimmen, Sätze, Gefühle.',
					'Anfangs wirken die Antworten symbolisch oder zufällig. Mit Übung werden die Szenen zusammenhängender. Stelle immer nur eine Frage pro Abend.',
					'Antworten sind Anregungen und keine Befehle. Prüfe sie im Alltag und entscheide mit klarem Kopf.',
				), 'ue' => 'Stelle heute eine einzige Frage und lege Stift und Papier bereit. Notiere am Morgen alles, auch das, was sinnlos wirkt.' ),
				array( 'id' => 'botschaften', 't' => 'Botschaften einordnen', 'p' => array(
					'Manchmal hörst du Stimmen, die deinen Namen rufen oder Sätze sagen. Das ist im Halbschlaf häufig.',
					'Aus unserer Erfahrung kommen Botschaften „von unten“ aus niederen Astralebenen und sollten nicht wörtlich genommen werden, auch wenn sie bedrohlich klingen. Botschaften „von oben“ fühlen sich ruhig, klar und liebevoll an und stammen aus höheren Ebenen oder vom höheren Selbst.',
					'Ein praktischer Maßstab: Gut sind Botschaften, die dich beruhigen, klären und stärken. Misstraue allem, was Angst macht, Druck ausübt oder dir Handlungen vorschreibt.',
				), 'ue' => 'Notiere bei der nächsten Botschaft, wie sie sich anfühlt: ruhig und klar oder drängend und beängstigend.' ),
				array( 'id' => 'wesen', 't' => 'Wesen, Orte und Portale', 'p' => array(
					'Im Halbschlaf tauchen oft Gestalten auf: Elfen, Krieger, Tiere, Schattenfiguren oder fremde Wesen. Dazu kommen Orte, Landschaften und manchmal Portale, Übergänge in andere Szenen.',
					'Beobachte ruhig und mische dich zunächst nicht ein. Mit der Zeit kannst du Fragen stellen oder dich in der Szene bewegen. Der Schlüssel zum Eintritt ist oft, die gewohnte Orientierung loszulassen.',
					'Wenn dir etwas nicht gefällt, schick die Erscheinung freundlich, aber klar weg. Lange Diskussionen sind nicht nötig. Du darfst jederzeit die Augen öffnen und tief atmen.',
					'Manche Wesen sind Bilder deines Geistes, andere sind eigenständig. Mit etwas Übung spürst du den Unterschied.',
				), 'ue' => 'Beobachte beim nächsten Halbschlaf nur eine Szene für ein paar Sekunden länger als sonst und notiere sie.' ),
				array( 'id' => 'inkarnation', 't' => 'Inkarnationen und alternative Selbste', 'p' => array(
					'Im Halbschlaf kannst du anderen Versionen deiner selbst begegnen: früheren Leben, Selbsten aus anderen Zeiten oder aus alternativen Lebenswegen.',
					'Die Szenen kommen meist von selbst, wenn du passiv beobachtest. Du kannst die Absicht setzen, „ein Leben zu sehen, das mir jetzt hilft“. Dann wartest du ab.',
					'Du erkennst solche Szenen daran, wie vertraut sie sich anfühlen. Achte darauf, welche Einsicht sie dir für dein Leben jetzt bringen.',
					'Halte die Szenen im Hypnagog-Tagebuch fest. Wiederkehrende Figuren oder Orte sind besonders aufschlussreich.',
				), 'ue' => 'Setze die Absicht „Zeige mir etwas, das ich über mich wissen darf“, beobachte passiv und notiere die Bilder.' ),
				array( 'id' => 'psi', 't' => 'Telepathie, Zukunft und Informationen', 'p' => array(
					'Der Halbschlaf ist ein Zustand, in dem Informationen auftauchen, die man nicht bewusst kennt: Antworten auf offene Fragen, Eindrücke von anderen Menschen, Ahnungen über Kommendes.',
					'Sie kommen aus deinem Unterbewusstsein, aus deiner Intuition oder aus dem kollektiven Bewusstsein, mal symbolisch, mal ganz klar.',
					'Der Fokus hilft: Wenn dich ein Thema beschäftigt, stellen sich Eindrücke dazu oft schneller ein. Konzentriere dich auf das Thema, lass los und beobachte.',
					'Notiere Datum und Eindruck, und vergleiche später. So siehst du, was zutraf, und lernst deiner Wahrnehmung zu vertrauen.',
				), 'ue' => 'Wähle ein Thema, das du später überprüfen kannst, und halte alles fest, was im Halbschlaf dazu auftaucht.' ),
			) ),
		),
	);
}
