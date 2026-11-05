<?php
/**
 * Matrixxer Core: Academy, erweiterte Lektionen (aus den Artikeln und Videos von matrixxer.com und matrixblogger.de, zu Themen gebündelt).
 * Fester Text. Gibt je Bereich zusätzliche Gruppen zurück, die an die Grundgruppen angehängt werden.
 */
defined( 'ABSPATH' ) || exit;

function mxacd_zusatz( $slug ) {
	$z = array(
		'traeume' => array( 'Erweitert', array(
			array( 'id' => 'stufen', 't' => 'Die 5 Stufen des Träumens', 'p' => array(
				'Träumen ist nicht gleich Träumen. Es hilft, die Stufen zu kennen, denn dann weißt du, wo du gerade stehst und was der nächste Schritt ist.',
				'Stufe 1 ist der Trübtraum, der gewöhnliche Traum. Du merkst nicht, dass du träumst, und erinnerst dich erst beim Aufwachen, oft nur vage. Diese Erinnerung lässt sich trainieren.',
				'Stufe 2 ist der präluzide Traum. Du ahnst, dass etwas nicht stimmt, bist dir aber nicht sicher. Solche Träume können sehr klar sein, nur fehlt der Satz „Ich träume“.',
				'Stufe 3 ist der luzide Traum. Du weißt, dass du träumst und dass dein Körper schläft. Alles wirkt klar, und du kannst Orte, Figuren und Abläufe gestalten. Wichtig: Gedanken und Ängste zeigen sich im Traum sofort als Bilder. Wer das weiß, bleibt gelassen.',
				'Stufe 4 ist der High-Level-Klartraum. Er wirkt schärfer und intensiver als der Alltag und kann mit der Wirklichkeit verwechselt werden. Wer so etwas erlebt hat, fragt sich danach oft, wie sicher die Wachwelt wirklich ist.',
				'Stufe 5 wird in überlieferten Lehren als „toltekisches Träumen“ beschrieben: Man nimmt den ganzen Körper mit in den Traum und erscheint an anderer Stelle. Das ist eine Überlieferung und ein Erfahrungsbericht, keine belegte Tatsache.',
			), 'ue' => 'Ordne deine letzten fünf Träume einer Stufe zu. Du wirst sehen, dass du mehrere Stufen schon kennst.' ),
			array( 'id' => 'bodyfreeze', 't' => 'Body-Freeze: Träume nachts nicht verlieren', 'p' => array(
				'Oft wachst du mitten in der Nacht aus einem klaren Traum auf, schläfst wieder ein und am Morgen ist alles weg. Die Body-Freeze-Technik hilft dagegen.',
				'Der Kern: Sobald du aufwachst, bewegst du dich nicht. Keine Augen öffnen, kein Finger rühren, kein Gedanke an den Alltag. Bewegung und Alltagsgedanken schalten das Alltagsgedächtnis ein, und das überschreibt die Traumerinnerung.',
				'Frage dich still: Was habe ich gerade erlebt, wo war ich? Erst wenn die Erinnerung da ist, darfst du dich bewegen, am besten um sie sofort aufzuschreiben oder ins Handy zu sprechen. Kaffee und Frühstück warten.',
				'Hilfreich ist ein ruhiges Umfeld: Handy im Flugmodus, Steckdosen und Geräte nicht direkt am Kopfende, ein Diktiergerät oder eine Sprachaufnahme mit Nachtfunktion, damit du ohne Licht sprechen kannst.',
			), 'ue' => 'Übe das „Einfrieren“ in den nächsten Nächten. Beim ersten Aufwachen: still bleiben, erinnern, dann erst bewegen.' ),
			array( 'id' => 'selbstarbeit', 't' => 'Selbstarbeit im Traum', 'p' => array(
				'Der Klartraum ist nicht nur ein Spielplatz, sondern auch ein Raum für Selbstarbeit. Da Gedanken und Gefühle im Traum sichtbar werden, kannst du ihnen begegnen.',
				'Du kannst eine Angst einladen und ansehen, mit einer bedrohlichen Figur sprechen, einen Glaubenssatz als Bild fragen, was er will, oder einem früheren Ich begegnen. Meist verändert sich das Bild, sobald du ihm ruhig begegnest.',
				'Die Haltung ist entscheidend: neugierig, freundlich und ohne Kampf. Frage zum Beispiel „Was willst du mir zeigen?“ oder „Wofür bist du da?“. Antworten kommen oft als Bild, Gefühl oder Satz.',
				'Danach hilft die Integration: Schreibe auf, was du erlebt hast, und überlege, was es mit deinem Alltag zu tun hat. Bei starken, belastenden Themen oder Traumata gehört Begleitung durch eine Fachperson dazu.',
			), 'ue' => 'Wähle einen Glaubenssatz, der dich bremst. Nimm dir vor, im nächsten Klartraum danach zu fragen, und notiere die Antwort.' ),
			array( 'id' => 'entwicklung', 't' => 'Spirituelle Entwicklung durch Träume', 'p' => array(
				'Viele nutzen Klarträume als Weg zu mehr Bewusstheit. Wer im Traum wach wird, übt die Fähigkeit, auch im Alltag wacher und gelassener zu sein.',
				'Die Entwicklung zeigt sich oft in kleinen Schritten: weniger Angst im Traum, mehr Mut, bewusste Begegnungen mit inneren Anteilen, Fragen an das höhere Selbst, Einsichten über Lebensthemen.',
				'Ein guter Rahmen ist ein festes Ritual: Traumjournal, Absicht am Abend, Rückblick am Morgen. Einmal pro Woche schaust du, welche Themen sich wiederholen und welche Entscheidung im Alltag daraus folgt.',
				'Bleibe dabei geerdet. Träume können inspirieren, aber wichtige Entscheidungen triffst du im Wachzustand und mit gesundem Menschenverstand.',
			), 'ue' => 'Schreibe am Sonntag auf, welches Thema in dieser Woche in deinen Träumen oder im Alltag am meisten auftauchte und was es dir sagen könnte.' ),
			array( 'id' => 'psi', 't' => 'Psi-Fähigkeiten im Traum', 'p' => array(
				'Viele Träumer berichten von Erlebnissen, die über Phantasie hinausgehen: Telepathie, Vorahnungen, Träume, die später Wirklichkeit werden, oder Informationen, die sich als wahr herausstellen.',
				'Ob das Zufall, Intuition oder etwas Weitergehendes ist, lässt sich nicht beweisen. Eine gute Haltung ist offene Neugier mit Überprüfung: Schreibe Eindrücke mit Datum auf und vergleiche später mit dem, was geschah.',
				'Ein verwandtes Experiment ist „Dream Snapping“: Du suchst im Klartraum einen Gegenstand und versuchst, ihn mit in den Wachzustand zu nehmen. Das ist schwierig und gelingt nach den Berichten nur selten. Betrachte es als Experiment, nicht als Versprechen.',
				'Übe Psi spielerisch und ohne Erwartungsdruck. Wer sich unter Druck setzt, blockiert sich meist.',
			), 'ue' => 'Nimm dir vor, im nächsten Klartraum nach einer Information zu fragen, die du am nächsten Tag prüfen kannst, zum Beispiel einer Farbe oder einer Zahl. Notiere beides.' ),
			array( 'id' => 'orte', 't' => 'Orte, Zeiten und Wesen im Traum', 'p' => array(
				'Im Klartraum kannst du dich bewegen, wohin du willst. Typische Ziele sind ferne Orte, die Vergangenheit, die Zukunft, andere Welten oder Begegnungen mit Wesen.',
				'Der einfachste Weg ist eine klare Absicht plus Übergang: eine Tür, ein Tunnel oder ein Sprung, bei dem du innerlich das Ziel hältst. Auch Teleportation klappt so: Du fühlst kurz Schwindel, und die Szene ist neu.',
				'Bei Zeitreisen und fremden Welten bleibt unklar, ob du Erfundenes siehst oder echte Einblicke bekommst. Schreibe auf, was dir konkret begegnet, und lass die Deutung offen.',
				'Mit Wesen gilt: Bleib ruhig und höflich, frage nach Absicht und Namen und geh, wenn dir etwas nicht gefällt. Du darfst jederzeit Nein sagen und den Traum beenden.',
			), 'ue' => 'Wähle ein Traumziel (zum Beispiel einen Ort aus deiner Kindheit) und nimm es dir vor dem Einschlafen vor.' ),
			array( 'id' => 'passiv', 't' => 'Passive Luzidität und die Brücke zum Realitätswechsel', 'p' => array(
				'Nicht jeder Klartraum muss aktiv gestaltet werden. Bei der passiven Luzidität weißt du, dass du träumst, und fügst dich ruhig in die Szene ein, ohne die Welt zu verändern.',
				'Das hat Vorteile: Du bleibst lange im Traum, schaust, wie sich alles verhält, und lernst viel über die Regeln des Traums. Dazu gehört, nicht zu viele Fragen zu stellen, die dich verraten, und nicht an Details zu kleben.',
				'Wenn die Wahrnehmung stabil ist, hilft Erdung: Spüre die Fußsohlen auf dem Boden und atme ruhig. So verfestigt sich der Traum. Wird es zu dunkel, geh in Richtung Licht, sonst droht ein abruptes Erwachen.',
				'Die Gedanken zum Realitätswechsel verstehen manche so: Wer im Traum nach und nach Wirklichkeit empfindet, übt, wie beweglich Wahrnehmung ist. Das ist eine Sichtweise und kein Beweis.',
			), 'ue' => 'Probiere im nächsten Klartraum zehn Minuten nur zu beobachten, ohne etwas zu verändern, und spüre den Bodenkontakt.' ),
		) ),
		'astral' => array( 'Körper, Welten und Begegnungen', array(
			array( 'id' => 'koerper', 't' => 'Die Körper im Überblick', 'p' => array(
				'In vielen esoterischen Lehren wird der Mensch als mehrere Körper auf verschiedenen Frequenzen beschrieben. Das ist ein Modell, keine bewiesene Tatsache, aber es hilft beim Verstehen der Erfahrungen.',
				'Der physische Körper ist der Körper im Alltag. Der Astralkörper (auch Geistkörper oder Doppelgänger genannt) soll eine höhere Frequenz haben, Wände durchdringen und leicht sein. Er erscheint wie ein Abbild des Körpers.',
				'Der Mentalkörper gilt als noch feiner. Er hat keine feste Form, wirkt wie ein Nebel und soll weiter reichen, bis zu Planeten und darüber hinaus. Darüber steht in manchen Lehren ein ganzheitlicher Körper.',
				'Ein praktischer Hinweis: Wenn du dich bewusst gelöst hast und zurück aufs Bett schaust, siehst du deinen Körper, dann bist du im Astralkörper. Ist das Bett leer, nennt man es einen Mentalkörper-Zustand.',
			), 'ue' => 'Achte bei der nächsten Erfahrung darauf, wie du dich wahrnimmst: mit Körperform oder eher als Punkt oder Nebel?' ),
			array( 'id' => 'wechsel', 't' => 'Vom Klartraum in den Astralkörper wechseln', 'p' => array(
				'Der Wechsel vom Klartraum zur Astralreise ist fließend. Viele erleben, dass die Szene plötzlich deutlich realer wird, und der Körper fühlt sich anders an.',
				'Hilfreiche Wege: Im Klartraum die Absicht fassen, „den Astralkörper“ zu spüren, dich zu drehen oder die Augen kurz zu schließen und wieder zu öffnen. Manche nutzen Mantras oder Silben (Bijas), die sie beim Lösen leise wiederholen.',
				'Die Body-Freeze-Technik hilft auch hier: Nach dem Erwachen nicht bewegen und in die Erfahrung zurückkehren. So kann ein Klartraum nahtlos in eine Lösung vom Körper übergehen.',
				'Bleibe gelassen. Wer den Wechsel erzwingen will, wacht meist auf.',
			), 'ue' => 'Nimm dir vor dem Einschlafen vor: Wenn ich im Traum klar werde, spüre ich bewusst meinen Körper und frage mich, wie er sich anfühlt.' ),
			array( 'id' => 'planeten', 't' => 'Planeten und andere Welten besuchen', 'p' => array(
				'Viele Astralreisende berichten von Reisen zu Planeten, Sternen oder fremden Welten, manchmal in Raumschiffen, manchmal einfach durch Wollen.',
				'Der Weg ist meist: lösen, ein klares Ziel setzen (zum Beispiel „Mond“ oder „ein bewohnter Planet“) und die Aufmerksamkeit darauf lenken. Aus Sicht mancher Lehren kann der Astralkörper die Erdnähe nicht verlassen, dafür sei der Mentalkörper zuständig.',
				'Erwarte keine Reiseführer-Genauigkeit. Die Welten wirken oft symbolisch, und ob es sich um reale Orte handelt, kann niemand sagen. Wertvoll ist, was du dort erlebst, siehst, fühlst und lernst.',
				'Halte ein Reisetagebuch mit Datum, Ziel, Farben, Wesen und Gefühlen. Nach Wochen erkennst du Muster.',
			), 'ue' => 'Entscheide dich für ein Ziel und notiere nach der nächsten Übung, was du wahrgenommen hast, auch wenn es nur Farben waren.' ),
			array( 'id' => 'fuehrer', 't' => 'Geistführer treffen', 'p' => array(
				'Nach vielen Lehren hat jeder Mensch einen Geistführer, eine lenkende Instanz, die ihn begleitet. Manche beschreiben sie als weise Gestalt, andere als Licht oder Stimme.',
				'Zum Treffen brauchst du Ruhe und eine klare Absicht: „Ich möchte meinem Geistführer begegnen.“ Dann beobachte, was kommt. Oft erscheint zuerst ein Gefühl von Geborgenheit.',
				'Prüfe, was dir begegnet. Ein guter Führer gibt dir Ruhe und Klarheit, drängt nicht und fordert nichts. Wirkt etwas bedrohlich, fordernd oder schmeichelnd, verabschiede dich und beende die Übung.',
				'Frage nach dem Namen und der Aufgabe, aber nimm Antworten nicht als Befehle. Du triffst deine Entscheidungen selbst.',
			), 'ue' => 'Bitte vor dem Einschlafen innerlich um eine Begegnung mit deinem Geistführer. Notiere am Morgen, was du gespürt oder gesehen hast.' ),
			array( 'id' => 'retrieving', 't' => 'Verstorbenen helfen (Retrieving)', 'p' => array(
				'Beim Retrieving begleitet man Verstorbene, die nach ihrem Tod verwirrt sind und nicht weiterfinden. Das Thema stammt aus der Astralreise-Praxis und wird in Erfahrungsberichten ausführlich beschrieben.',
				'Typischer Ablauf: Du triffst eine Gestalt, spürst ihre Ausstrahlung („Kennung“) und fragst, ob sie weiß, was passiert ist. Viele ahnen es nicht. Du erklärst ruhig, dass der physische Körper gestorben ist, und hilfst, zu ihrem Führer oder einem sicheren Ort zu finden.',
				'Wichtig ist: Zögern vermeiden, ruhig und liebevoll bleiben und im Zweifel Fachleute des Jenseits, also Führer, vermitteln lassen. Du musst nichts „retten“.',
				'Dieses Thema ist nur für stabile, erfahrene Übende. Es kann emotional belasten. Du bist keinem Verstorbenen etwas schuldig. Wenn du dich überfordert fühlst, lass es und sprich mit jemandem. Bei Trauer bist du mit einer Beraterin oder einem Berater besser aufgehoben.',
			), 'ue' => 'Lies diese Lektion in Ruhe und entscheide für dich, ob dieses Thema etwas für dich ist. Du musst nichts üben.' ),
			array( 'id' => 'orte', 't' => 'Geheime Orte und Bibliotheken aufsuchen', 'p' => array(
				'Ein beliebtes Ziel sind verborgene Orte: Bibliotheken, Archive, Tempel, unterirdische Anlagen. Manche Reisende berichten von riesigen Büchersammlungen, in denen sie nur Buchrücken sehen.',
				'Wie es geht: Lösen, ein klares Ziel formulieren („Ich möchte die Bibliothek des Wissens sehen“) und dem inneren Zug folgen. Wenn du nichts siehst, öffne bewusst die astralen Augen, so wie du die körperlichen öffnest.',
				'Hindernisse gehören dazu. Manchmal findest du eine Tür nicht oder kommst nicht weiter. Dann hilft es, wiederzukommen, eine andere Perspektive zu wählen oder dich von einer Gestalt führen zu lassen.',
				'Behandle alles als Eindruck. Ob ein Ort wirklich existiert, kannst du meist nicht prüfen. Bleib respektvoll, nimm nichts mit Gewalt und verlasse einen Ort, an dem du dich unwohl fühlst.',
			), 'ue' => 'Notiere ein Ziel („Bibliothek“) und bitte vor dem Einschlafen, dorthin geführt zu werden. Halte am Morgen jedes Detail fest.' ),
			array( 'id' => 'zeiten', 't' => 'Zeitreisen und frühere Inkarnationen', 'p' => array(
				'Der Astralkörper soll nach vielen Berichten auch in der Zeit reisen können: in die Vergangenheit, in frühere Leben (Inkarnationen) oder in mögliche Zukünfte.',
				'Der einfachste Weg ist eine Absicht: „Ich möchte ein früheres Leben sehen, das für mich jetzt wichtig ist.“ Oft kommt ein Bild, ein Gefühl oder eine Szene, zum Beispiel ein Ort, eine Kleidung, ein Name.',
				'Sei vorsichtig mit Deutungen. Vieles ist symbolisch, und Erinnerungen können sich mit Phantasie mischen. Hilfreicher als die Frage „War das wirklich so?“ ist die Frage „Was sagt mir das über mein Leben jetzt?“.',
				'Schreibe alles auf und bleibe nüchtern. Wenn eine Szene belastend ist, kehre zurück, atme und beende die Übung.',
			), 'ue' => 'Stelle dir vor dem Einschlafen die Frage, welches Muster aus deiner Vergangenheit dich jetzt beschäftigt, und notiere, was auftaucht.' ),
			array( 'id' => 'teleport', 't' => 'Teleportation', 'p' => array(
				'Teleportation bedeutet, ohne den Weg dazwischen an einem anderen Ort zu erscheinen. In Astral- und Klartraum-Berichten kommt sie häufig vor, oft mit kurzem Schwindel oder einem Bildwechsel.',
				'Du übst sie, indem du dir das Ziel klar vorstellst und innerlich „Ich bin dort“ sagst. Eine Tür, ein Spiegel oder das Schließen der Augen helfen als Übergang.',
				'Manche Lehrer sehen Teleportation als eine „vergessene Fähigkeit“, die jeder in sich trägt. Ob das so ist, bleibt offen. Als Übung ist sie auf jeden Fall nützlich, weil sie Vorstellung und Vertrauen schult.',
				'Beginne mit nahen Zielen, zum Beispiel einem anderen Zimmer. Fernere Ziele folgen mit Übung.',
			), 'ue' => 'Teleportiere dich im nächsten Klartraum oder in der Astralübung in einen anderen Raum deines Hauses und beschreibe danach, was du gespürt hast.' ),
		) ),
		'hypnagog' => array( 'Vertiefung', array(
			array( 'id' => 'fragen', 't' => 'Fragen stellen und Antworten empfangen', 'p' => array(
				'Der Halbschlaf ist ein guter Moment für Fragen, weil die Filter des Alltagsverstandes schwächer sind. Du legst die Frage im Wachzustand fest und nimmst sie mit in den Übergang.',
				'So geht es: Formuliere eine einfache, offene Frage („Was ist mein nächster Schritt?“). Wiederhole sie, entspanne dich, gehe in den Halbschlaf und lass sie los. Dann beobachte ohne einzugreifen: Bilder, Stimmen, Sätze, Gefühle.',
				'Anfangs wirken die Antworten symbolisch oder zufällig. Mit Übung werden die Szenen zusammenhängender. Stelle immer nur eine Frage pro Abend.',
				'Antworten sind Anregungen und keine Befehle. Prüfe sie im Alltag und entscheide mit klarem Kopf.',
			), 'ue' => 'Stelle heute eine einzige Frage und lege Stift und Papier bereit. Notiere am Morgen alles, auch das, was sinnlos wirkt.' ),
			array( 'id' => 'inkarnation', 't' => 'Inkarnationen und alternative Selbste', 'p' => array(
				'Im Halbschlaf berichten viele Menschen von Begegnungen mit anderen Versionen ihrer selbst: früheren Leben, Selbsten aus anderen Zeiten oder aus alternativen Lebenswegen.',
				'Die Szenen kommen meist von selbst, wenn du passiv beobachtest. Du kannst die Absicht setzen, „ein Leben zu sehen, das mir jetzt hilft“. Dann wartest du ab.',
				'Es gibt keine Möglichkeit zu beweisen, ob es sich um echte Erinnerungen oder um Bilder des Unterbewusstseins handelt. Nützlich ist, was dir Einsicht bringt, nicht, was du beweisen kannst.',
				'Halte die Szenen im Hypnagog-Tagebuch fest. Wiederkehrende Figuren oder Orte sind besonders aufschlussreich.',
			), 'ue' => 'Setze die Absicht „Zeige mir etwas, das ich über mich wissen darf“, beobachte passiv und notiere die Bilder.' ),
			array( 'id' => 'wesen', 't' => 'Wesen, Orte und Portale', 'p' => array(
				'Im Halbschlaf tauchen oft Gestalten auf: Elfen, Krieger, Tiere, Schattenfiguren oder fremde Wesen. Dazu kommen Orte, Landschaften und manchmal Portale, Übergänge in andere Szenen.',
				'Beobachte ruhig und mische dich zunächst nicht ein. Mit der Zeit kannst du Fragen stellen oder dich in der Szene bewegen. Manche Berichte beschreiben, dass das Loslassen der gewohnten Orientierung der Schlüssel zum Eintritt war.',
				'Wenn dir etwas nicht gefällt, schick die Erscheinung freundlich, aber klar weg. Lange Diskussionen sind nicht nötig. Du darfst jederzeit die Augen öffnen und tief atmen.',
				'Deutungen bleiben persönlich. Ob Wesen real sind oder Bilder deines Geistes, entscheidest du für dich.',
			), 'ue' => 'Beobachte beim nächsten Halbschlaf nur eine Szene für ein paar Sekunden länger als sonst und notiere sie.' ),
			array( 'id' => 'botschaften', 't' => 'Botschaften einordnen', 'p' => array(
				'Manchmal hörst du Stimmen, die deinen Namen rufen oder Sätze sagen. Das ist im Halbschlaf häufig und meist harmlos.',
				'Nach einer Lehrmeinung kommen Botschaften „von unten“ aus niederen Astralebenen und sollten nicht wörtlich genommen werden, auch wenn sie bedrohlich klingen. Botschaften „von oben“ fühlen sich ruhig, klar und liebevoll an und stammen aus höheren Ebenen oder vom höheren Selbst.',
				'Ein praktischer Maßstab: Gut sind Botschaften, die dich beruhigen, klären und stärken. Misstraue allem, was Angst macht, Druck ausübt oder dir Handlungen vorschreibt.',
				'Wenn Stimmen dich bedrohen, befehlen oder häufig ungewollt auftreten, lass das ärztlich abklären.',
			), 'ue' => 'Notiere bei der nächsten Botschaft, wie sie sich anfühlt: ruhig und klar oder drängend und beängstigend.' ),
			array( 'id' => 'psi', 't' => 'Telepathie, Zukunft und Informationen', 'p' => array(
				'Der Halbschlaf gilt als Zustand, in dem Informationen auftauchen können, die man nicht bewusst kennt: Antworten auf offene Fragen, Eindrücke von anderen Menschen, Ahnungen über Kommendes.',
				'Die Quelle ist unklar. Es können das Unterbewusstsein, Intuition oder, nach manchen Sichtweisen, ein kollektives Bewusstsein sein. Informationen kommen symbolisch oder klar.',
				'Der Fokus hilft: Wenn dich ein Thema beschäftigt, stellen sich Eindrücke dazu oft schneller ein. Konzentriere dich auf das Thema, lass los und beobachte.',
				'Prüfe Eindrücke ehrlich. Notiere Datum und Eindruck, und vergleiche später. Das schützt vor Selbsttäuschung und zeigt, was wirklich zutraf.',
			), 'ue' => 'Wähle ein Thema, das du später überprüfen kannst, und halte alles fest, was im Halbschlaf dazu auftaucht.' ),
			array( 'id' => 'verlaengern', 't' => 'Den Zustand verlängern und nicht aufschrecken', 'p' => array(
				'Meist hältst du den Halbschlaf nur drei bis zehn Sekunden, bevor du einschläfst. Mit Übung wird er länger.',
				'Der wichtigste Schlüssel ist passives Beobachten: Wer eingreift, wird wach. Wer nichts tut, schläft ein. Du hältst genau die Mitte, wie auf einem schmalen Grat.',
				'Wenn du aufschreckst, etwa durch Zucken, Knall oder Blitz, bleibe gelassen. Prüfe kurz, ob um dich alles ruhig ist, atme tief und gehe wieder hinein. Das Aufschrecken ist ein bekanntes Muster und verliert mit der Zeit seine Wirkung.',
				'Übe täglich, aber kurz. Fünf bis zehn Minuten reichen. Auch ein ruhiger Abend und ausreichend Schlaf helfen mehr als jede Technik.',
			), 'ue' => 'Übe drei Abende lang, die Bilder nur zu beobachten, und notiere, wie viele Sekunden du schätzungsweise bleibst.' ),
		) ),
	);
	return $z[ $slug ] ?? null;
}
