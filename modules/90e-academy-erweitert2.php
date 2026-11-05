<?php
/**
 * Matrixxer Core: Academy, zweite Erweiterung (Wissen aus den Artikeln von matrixblogger.de, zu Themen gebündelt).
 * Fester Text. Gibt je Bereich zusätzliche Gruppen zurück.
 */
defined( 'ABSPATH' ) || exit;

function mxacd_zusatz2( $slug ) {
	$z = array(
		'traeume' => array(
			array( 'Techniken-Werkstatt', array(
				array( 'id' => 'erinnern10', 't' => '10 Techniken für eine bessere Traumerinnerung', 'p' => array(
					'Das Traumgedächtnis ist gegenüber dem Alltagsgedächtnis im Nachteil. Die meisten Träume passieren in der zweiten Nachthälfte, und der Schlafzyklus dauert etwa 90 Minuten. Mit diesen Methoden holst du mehr heraus. Die Wirkung zeigt sich nach einigen Tagen bis Wochen.',
				), 'tech' => array(
					array( 'Traumtagebuch', 'Schreibe jeden Morgen auf, was du weißt, auch Bruchstücke.', 'Direkt nach dem Aufwachen, bevor der Alltag beginnt.' ),
					array( 'Liegen bleiben', 'Bleibe mit geschlossenen Augen liegen und frage dich: Was war gerade? Wo war ich?', 'Ein Bild reicht oft als Anfang.' ),
					array( 'Suggestion vor dem Schlafen', 'Sprich etwa zehn Minuten vorher Sätze im Präsens: „Ich erinnere mich an meine Träume.“', 'Ruhig, ohne Druck.' ),
					array( 'Wecker nach 4,5 Stunden', 'Setze dich kurz auf, wiederhole die Suggestion und schlafe weiter.', 'Nur an einigen Nächten pro Woche.' ),
					array( 'Gegenstand als Anker', 'Nimm abends einen Alltagsgegenstand in die Hand und verbinde ihn mit dem Vorsatz, dich zu erinnern.', 'Einige Wochen jeden Abend wiederholen.' ),
					array( 'Sprachaufnahme', 'Lege Diktiergerät oder Handy neben das Bett und sprich den Traum leise ein.', 'Mit Nachtfunktion, damit du kein Licht brauchst.' ),
					array( 'Schlüsselwörter', 'Wenn du nachts aufwachst, wiederhole ein paar Stichwörter und bleibe still. Am Morgen rufst du sie ab.', 'Lücken nicht ausschmücken.' ),
					array( 'Assoziationsliste', 'Gehe morgens eine Liste mit etwa 100 Alltagsbegriffen durch. Ein Begriff löst oft den Traum aus.', 'Zeit lassen bei jedem Wort.' ),
					array( 'Alpha-Töne', 'Lass tagsüber oder abends leise entspannende Alpha-Töne laufen. Nach einigen Wochen berichten viele von besserer Erinnerung.', 'Nicht beim Autofahren.' ),
					array( 'Body-Freeze', 'Nach dem Aufwachen nicht bewegen, erst erinnern, dann handeln.', 'Siehe die Lektion „Body-Freeze“.' ),
				), 'ue' => 'Suche dir drei Methoden aus und übe sie zwei Wochen.' ),
				array( 'id' => 'journal', 't' => 'Das perfekte Traumjournal', 'p' => array(
					'Ein gutes Traumjournal ist kein Aufsatz, sondern eine einfache Routine. Plane jeden Morgen etwa zehn Minuten ein.',
					'Gib jedem Traum einen Titel und ordne ihn ein: normaler Traum, präluzider Traum, Klartraum, Traum in einer anderen Realität, Erinnerung aus einem anderen Leben, außerkörperliche Erfahrung. Bewerte die Gefühlsintensität auf einer Skala. Manche notieren auch die Mondphase.',
					'Einmal pro Woche schaust du zurück: Welche drei Träume waren am besten? Was funktioniert schon? Welches Ziel setzt du für die nächste Woche? Einmal im Monat machst du eine kleine Statistik, wie viele Träume, wie viele klar.',
					'Über etwa 16 Wochen entsteht so ein Überblick. Die tägliche Aufmerksamkeit stärkt die Traumerinnerung. Die Kategorien sind Arbeitsbegriffe, keine bewiesene Einteilung.',
				), 'ue' => 'Lege heute Abend Heft oder Datei an und trage morgen früh den ersten Eintrag mit Titel und Kategorie ein.' ),
				array( 'id' => 'checks', 't' => 'Reality Checks: die besten Prüfungen', 'p' => array(
					'Reality Checks funktionieren nur, wenn du sie ernst meinst. Etwa 20 Mal am Tag, an festen Auslösern wie Türen, Uhren oder Handy. Mach den Test, schau weg, schau wieder hin, und frag dich: Träume ich?',
					'Wichtig: Ein bestandener Test beweist nicht, dass du wach bist. Im Traum kann dir auch ein falsches Erwachen begegnen. Wiederhole Tests und achte auf Ungereimtheiten.',
				), 'tech' => array(
					array( 'Text oder Uhr zweimal lesen', 'Lies einen Text oder die Uhrzeit, schau weg und lies noch einmal.', 'Im Traum ändert sich die Schrift meistens.' ),
					array( 'Fingertest', 'Schau deine Hände an und zähle die Finger.', 'Sehen die Finger normal aus?' ),
					array( 'Nasentest', 'Halte die Nase zu und versuche durch sie zu atmen.', 'Im Traum geht es meist trotzdem.' ),
					array( 'Sprungtest', 'Spring leicht hoch und achte auf die Landung.', 'Im Traum ist sie oft verzögert oder anders.' ),
					array( 'Logikbrüche', 'Frage dich: Wie bin ich hierher gekommen? Passt alles zusammen?', 'Besonders bei plötzlichen Ortswechseln.' ),
					array( 'Absurdes ernst nehmen', 'Wenn dir etwas Merkwürdiges auffällt (Tiere sprechen, Dinge verschwinden), halte inne.', 'Das Absurde ist dein bester Auslöser.' ),
					array( 'Plötzliche Personen', 'Taucht eine Person plötzlich auf, frage dich: Träume ich?', 'Auch bei bekannten Gesichtern.' ),
					array( 'Gefühl prüfen', 'Spüre kurz in den Körper: Bin ich wirklich wach und hier?', 'Das ist der Kern jedes Checks.' ),
				), 'ue' => 'Wähle drei Checks und lege drei feste Auslöser für heute fest.' ),
				array( 'id' => 'suggestion', 't' => 'Affirmation, Suggestion und Schlaf simulieren', 'p' => array(
					'Die Affirmation sprichst du selbst in der ersten Person („Ich erkenne im Traum sofort, dass ich träume“). Die Suggestion kommt von außen in der zweiten Person, zum Beispiel von einer Aufnahme. Beide funktionieren, wenn du entspannt bist.',
					'Besonders wirkungsvoll ist die Kombination mit Schlafsimulation: Du liegst ruhig, atmest langsam und gleichmäßig und hältst die Augen etwa 30 Sekunden still. So gleitet der Körper in den Schlaf, und der Geist bleibt wach. Seitenlage ist ein Test: Wenn du dich drehen musst, war der Geist noch zu wach.',
					'Du kannst die Suggestionen selbst aufnehmen und nachts leise abspielen. Gib deinen Sätzen Auslöser, etwa „Sobald ich in einen Spiegel schaue, erkenne ich, dass ich träume“.',
					'Wer die Luft kurz anhält, sollte vorsichtig sein: nie erzwingen, bei Schwindel oder Unwohlsein abbrechen, bei Herz- oder Atemproblemen weglassen, nie im Wasser oder beim Autofahren.',
				), 'ue' => 'Formuliere deinen Satz mit einem Auslöser und sprich ihn heute Abend ruhig zehn Mal.' ),
				array( 'id' => 'woche', 't' => '3 bis 4 Klarträume pro Woche', 'p' => array(
					'Wer regelmäßig Klarträume haben will, braucht ein einfaches System aus fünf Bausteinen: gute Traumerinnerung, tägliche Reality Checks, Affirmation vor dem Schlafen, eine Schlafunterbrechung und ein Traumjournal.',
					'Für die Unterbrechung gehst du zum Beispiel um 22 Uhr schlafen, stellst den Wecker nach vier bis fünf Stunden, bleibst etwa 30 Minuten wach und gehst dann wieder ins Bett. Danach schläfst du mit der Absicht ein, den Traum zu erkennen. Die günstigste Zeit ist meist die vierte Schlafphase.',
					'Rechne mit ein paar Wochen, bis die ersten Erfolge kommen, und mit mehreren pro Woche, wenn du konsequent bleibst. Kombiniere die Methoden und beobachte im Tagebuch, was wirkt.',
					'Die Schlafunterbrechung greift in deinen Rhythmus ein. Wer ohnehin schlecht schläft, klärt das vorher ab und setzt sie nur an einzelnen Nächten ein.',
				), 'ue' => 'Plane für diese Woche zwei Nächte mit Schlafunterbrechung und trage das Ergebnis ins Journal ein.' ),
				array( 'id' => 'stabil', 't' => 'Den Klartraum stabilisieren: Probleme und Lösungen', 'p' => array(
					'Die meisten Klarträume enden früh. Die Gründe sind fast immer dieselben: starke Aufregung, Begeisterung (zum Beispiel beim Fliegen), sexuelle Inhalte oder zu viel Kontrolle.',
					'Die klassische Methode: Schau auf deine Handflächen, bis sie scharf sind (höchstens fünf bis zehn Sekunden), betrachte dann die Umgebung, ohne etwas anzustarren, und gehe nach etwa zehn Sekunden zu den Händen zurück. Weitere Hilfen sind Gegenstände anfassen, innerlich „Klarheit jetzt!“ sagen und sich mit dem Traum verbinden.',
					'Bleibe gelassen und tue so, als wäre alles normal. Solange der Traum noch instabil ist, beobachte nur und binde keine Traumfiguren ein.',
					'Nach einem Klartraum nachts nicht sofort aufspringen. Bleibe liegen, erinnere dich und notiere, sonst vergisst du ihn.',
				), 'ue' => 'Übe im nächsten Klartraum nur die Handflächen-Methode und zähle, wie lange du bleibst.' ),
				array( 'id' => 'meditation', 't' => 'Meditation und Töne für Klarträume', 'p' => array(
					'Meditation stärkt genau das, was Klarträume brauchen: ruhige, wache Aufmerksamkeit. Sitze aufrecht, atme in den Bauch und kehre bei jedem Gedanken freundlich zum Atem zurück.',
					'Regelmäßigkeit schlägt Dauer. Beginne mit 15 Minuten täglich und steigere dich auf etwa 30. Besonders passend sind der Abend, vor dem Mittagsschlaf und nach dem Aufwachen mitten in der Nacht.',
					'Binaurale Töne brauchen Kopfhörer, isochrone Töne funktionieren auch über Lautsprecher. Du liegst bequem, lauschst und beobachtest nach etwa zehn Minuten die Bilder, die auftauchen. Das klarste Bild kannst du als Einstieg in einen Klartraum nutzen. Wenn du einschläfst, ist das normal, versuche es am nächsten Abend wieder.',
					'Nicht beim Autofahren und nicht an Maschinen. Übungen mit Fallgefühl bitte nur in der Vorstellung, nie in der Realität.',
				), 'ue' => 'Meditiere heute 15 Minuten und notiere danach, wie klar du dich gefühlt hast.' ),
				array( 'id' => 'mantra', 't' => 'Bijas und Mantras', 'p' => array(
					'Ein Mantra ist eine Formel, die laut und rhythmisch gesprochen wird. Ein Bija ist kürzer und wird nur gedacht, dafür deutlich öfter wiederholt. Beides zielt darauf, den Geist zu beruhigen und auszurichten.',
					'Die Methode ist aufwendig: Du wählst eine Formel und übst sie 41 Tage lang täglich. Beim Mantra sind es zum Beispiel 108 Wiederholungen (etwa eine Minute) oder 1008 (etwa zehn Minuten), beim Bija 1008 gedachte Wiederholungen pro Tag. Zählen kannst du mit einer Mala-Kette oder einer App.',
					'Wenn du einen Tag auslässt, beginnst du nach der Überlieferung von vorn. Das macht die Methode zu einer für Menschen mit viel Durchhaltevermögen.',
					'Die Wirkung ist nicht belegt. Wähle sie nur, wenn dir Wiederholung und Ritual liegen.',
				), 'ue' => 'Teste einen Tag lang 108 Wiederholungen einer ruhigen Silbe und beobachte, wie du dich danach fühlst.' ),
				array( 'id' => 'figuren', 't' => 'Traumfiguren verstehen und erschaffen', 'p' => array(
					'Nicht jede Figur im Traum ist gleich. Nach einer verbreiteten Einteilung gibt es Statisten (folgen deinen Wünschen), projizierte Figuren (Bekannte oder Symbole), Mentoren (eigenständig, lehrreich, schützend), seltene unheimliche Beobachter und Traumwanderer, die in fremde Träume eintreten sollen. Das ist ein Erfahrungsmodell, kein Beweis.',
					'Ein einfacher Test: Sprich die Figur an und „friere“ sie mit deinem Willen ein. Bleibt sie starr, ist sie eher ein Statist. Bewegt sie sich weiter, wirkt sie eigenständig.',
					'Eigene Figuren erschaffst du so: Finde eine Tür, stelle dich davor und wünsche dir die gewünschte Person dahinter, mit Namen, Aussehen und Charakter. Öffne die Tür und führe die Figur an der Hand heraus.',
					'Deine Erwartung gestaltet das Verhalten mit. Wer Furcht mitbringt, bekommt Furchtbares. Bleib gelassen, und frage Mentoren, statt sie zu steuern.',
				), 'ue' => 'Plane eine Figur, die du im nächsten Klartraum treffen möchtest, mit Name, Aussehen und Charakter.' ),
				array( 'id' => 'therapie', 't' => 'Ängste und Albträume im Klartraum angehen', 'p' => array(
					'Im Klartraum kannst du einer Angst begegnen, ohne in realer Gefahr zu sein. Das ist ein Übungsfeld, keine nachgewiesene Therapie.',
					'Die Schritte: erst Luzidität herstellen, dann das Angstobjekt entstehen lassen, ihm angstfrei begegnen, es abschwächen (zum Beispiel in eine Zeichentrickfigur verwandeln) und fragen: Warum bist du da, was willst du? Wenn die Antwort nicht befriedigt, frage später noch einmal.',
					'Im Albtraum selbst gilt: nicht fliehen, sondern fragen „Träume ich?“ und die Bedrohung umgestalten. Wenn eine harmlose Szene plötzlich ins Bedrohliche kippt, schau auf den Umschlagmoment, er zeigt oft, was du meidest.',
					'Wiederkehrende, belastende Albträume, Stimmen oder Schlafprobleme gehören zuerst ärztlich oder therapeutisch abgeklärt. Bei Süchten und Phobien ersetzt kein Klartraum eine Behandlung.',
				), 'ue' => 'Schreibe auf, welche Angst du im Traum ansehen möchtest, und formuliere eine Frage an sie.' ),
				array( 'id' => 'glauben', 't' => 'Glaubenssätze und Ego', 'p' => array(
					'Ein Glaubenssatz ist eine verfestigte Überzeugung, die wie ein Filter wirkt. Er entsteht durch Erziehung, Erfahrung und Umfeld und kann dich stützen oder bremsen. Im Traum wirken solche Sätze genauso, etwa wenn du nicht durch Wände gehen kannst, weil du es „weißt“.',
					'So arbeitest du damit: bewusst machen (Muster aufschreiben), hinterfragen, in einen positiven Satz umformulieren, mehrmals am Tag etwa zehn Minuten wiederholen und genau vorstellen. Hilfreich ist die Sicht eines guten Freundes.',
					'Das Ego ist deine erlernte Alltagspersönlichkeit. Es braucht nicht bekämpft zu werden. Beobachte seine Muster, suche hinter Wut oder Kritik die Angst und bringe es mit deinem tieferen Selbst in Einklang.',
					'Wenn dich Selbstzweifel oder Ängste stark belasten, hol dir Unterstützung. Affirmationen sind eine Hilfe, kein Ersatz.',
				), 'ue' => 'Schreibe einen Glaubenssatz auf, der dich bremst, und formuliere ihn als positiven Satz um.' ),
				array( 'id' => 'ganzheit', 't' => 'Die Ganzheit des Selbst', 'p' => array(
					'Nach einer verbreiteten Sichtweise besteht dein Selbst aus vielen Teilen: dem äußeren Ego, einem inneren Ego, einem Traumselbst und weiteren Selbsten. Die Ganzheit des Selbst meint die Summe aller dieser Teile.',
					'Der Weg dorthin ist Integration: belastende Gefühle annehmen (Schattenarbeit), im Hier und Jetzt bleiben, den Verstand als Werkzeug nutzen statt abschaffen und die Anteile als Rollen verstehen (der Ängstliche, der Wütende, der Liebevolle).',
					'Auch Anima und Animus gehören dazu. Nach Jung sind das die weiblichen und männlichen Seelenanteile in jedem Menschen. Wenn du dich in jemanden projizierst, zeigt das oft einen inneren Anteil, den du noch nicht lebst.',
					'Das sind Deutungen und Modelle. Prüfe, was dir hilft, und lass den Rest offen. Bei starker Belastung hilft eine Psychologin oder ein Psychologe.',
				) ),
				array( 'id' => 'forschung', 't' => 'Was die Forschung zum Klartraum sagt', 'p' => array(
					'Luzides Träumen ist wissenschaftlich untersucht. Stephen LaBerge zeigte in den 1980er-Jahren, dass Träumer mit vereinbarten Augenbewegungen Signale aus dem Traum senden können.',
					'Neuere Versuche ließen Träumer im Klartraum einfache Fragen beantworten und Rechenaufgaben lösen. Die Stichproben waren klein, und die Ergebnisse gelten noch nicht als endgültig. Dass „Klartraum bewiesen“ ist, wie manche Überschriften sagen, ist überzogen.',
					'Im normalen REM-Schlaf ist der Bereich für Logik und Selbstwahrnehmung (der dorsolaterale präfrontale Kortex) wenig aktiv, darum akzeptieren wir im Traum Unmögliches. Beim Klartraum ist er aktiver. Es gibt Geräte, die das mit Licht, Ton oder Ultraschall fördern wollen, die Nachweise dafür sind vorläufig.',
					'Was spirituelle Deutungen angeht, bist du auf eigene Erfahrung angewiesen. Trenne für dich, was belegt ist und was Erfahrungswissen.',
				) ),
				array( 'id' => 'teilen', 't' => 'Gemeinsames Träumen und Traumzeit', 'p' => array(
					'Viele Paare und Freunde probieren, gemeinsam zu träumen. Das Prinzip ist einfach: Ihr nehmt euch vor, dieselbe Szene zu treffen, und vergleicht am Morgen die Berichte.',
					'Wichtig ist die Methode: Schreibt eure Berichte getrennt und mit Zeitstempel auf, bevor ihr sprecht. Ein einzelner Treffer ist kein Beleg, denn Erzählen kann beeinflussen. Erst viele Übereinstimmungen sind aussagekräftig.',
					'In der Überlieferung der Aborigines gilt die Traumzeit als gemeinsame Ebene, auf der Begegnungen und Lebensthemen vorab abgestimmt werden. Manche übertragen das auf unser Leben. Das ist eine Sichtweise.',
					'Auch wenn du an Vorherbestimmung glaubst: Du bleibst für deine Entscheidungen verantwortlich.',
				), 'ue' => 'Verabrede mit einer Person ein Traumziel und schreibt am Morgen getrennt auf, was ihr erlebt habt.' ),
				array( 'id' => 'realitaeten', 't' => 'Alternative Realitäten und Realitätssprünge', 'p' => array(
					'Eine Sichtweise lautet: Jede Entscheidung aktiviert eine von vielen möglichen Realitäten. Träume könnten Besuche in solchen Nachbarwelten sein. Das ist eine Deutung, kein Beweis.',
					'Typische Erlebnisse sind abrupte Szenenwechsel („Klick“), Gegenstände, die plötzlich anders sind, oder Details, die nicht passen. Notiere sie sofort mit Datum und Uhrzeit.',
					'Prüfe widersprüchliche Ereignisse mit unabhängigen Belegen wie Aufzeichnungen, Protokollen oder Zeugen. Dann trennst du Eindruck und Tatsache.',
					'Treffe keine großen Lebensentscheidungen allein auf Basis solcher Ideen. Bei anhaltendem Gefühl, dass die Wirklichkeit „nicht echt“ ist, sprich mit einer Fachperson.',
				), 'ue' => 'Notiere einen Moment, in dem etwas „nicht passte“, und beschreibe ihn mit Datum und Uhrzeit.' ),
				array( 'id' => 'merken', 't' => 'Warum merken wir nicht, dass wir träumen?', 'p' => array(
					'Im Trübtraum erkennst du das Träumen meist erst im Rückblick. Luzidität heißt, es im Moment zu erleben. Der Unterschied liegt in der Aufmerksamkeit, nicht in einer besonderen Begabung.',
					'Eine Erklärung lautet: Alltagsselbst und Traumselbst sind nicht genau aufeinander ausgerichtet. Das Wissen der Nacht gelangt kaum in den Tag, und das wache Ich ist nachts nicht dabei.',
					'Praktisch bedeutet das: Die Bewusstheit muss immer wieder neu hergestellt werden. Dazu dienen Reality Checks, Rituale vor dem Einschlafen und die Frage „Wo bin ich gerade?“ im Alltag.',
					'Träume als „unwirklich“ abzutun, verschlechtert die Erinnerung. Nimm sie ernst, ohne sie zu überhöhen.',
				) ),
				array( 'id' => 'konditionierung', 't' => 'Wahrnehmung lockern: Konditionierungen aufbrechen', 'p' => array(
					'Unsere Wahrnehmung der Zeit ist geprägt: durch Eltern, Schule und Gesellschaft. Wir erleben Zeit linear, dabei ist das eine Gewohnheit.',
					'Der hypnagoge Zustand und Träume können ein Sprungbrett sein, das Muster zu lockern, sind aber nicht Voraussetzung. Übe spielerisch: Stell dir an einem kalten Frühlingstag den Sommer vor. Tu für einen Moment so, als sei „jetzt“ gestern und morgen heute. Entwickle eigene kleine Spiele.',
					'Erfahrung zählt mehr als Theorie. Probiere und beobachte, was sich verändert.',
					'Die Übungen sind harmlos. Wenn du dich stark verunsichert fühlst, unterbrich sie und kehre zu deinem Alltag zurück.',
				), 'ue' => 'Stelle dir heute drei Minuten lang vor, der aktuelle Tag wäre ein anderer, und notiere, wie sich das anfühlt.' ),
			) ),
		),
		'astral' => array(
			array( 'Praxis und Vorbereitung', array(
				array( 'id' => 'warum', 't' => 'Warum möchtest du Astralreisen?', 'p' => array(
					'Wer seine Motivation kennt, übt ausdauernder. Es gibt drei Gruppen von Motiven: Abenteuer und Erkundung, Einfluss auf den Alltag und die eigenen Ziele, und spirituelle Tiefe.',
					'Häufige Beweggründe sind Neugier, die Angst vor dem Tod zu überwinden, die Intuition zu stärken, Verstorbene zu treffen, Orte zu sehen oder dem Leben einen Sinn zu geben. Jedes Motiv ist in Ordnung.',
					'Eine ehrliche Antwort hilft bei Hindernissen. Die Angst vor dem Sterbeprozess ist eine häufige Hürde, und auch unangenehme Begegnungen oder wiederkehrende Schlafstarre führen zum Abbruch.',
					'Bleib dran, denn nach längerer Pause klappt es oft zunächst nicht mehr. Regelmäßig üben schlägt gelegentlich ausprobieren.',
				), 'ue' => 'Schreibe deine drei wichtigsten Gründe für Astralreisen auf.' ),
				array( 'id' => 'vorbereitung', 't' => 'Vorbereitung: Schlaf, Rhythmus, Energie', 'p' => array(
					'Der Austritt gelingt leichter, wenn der Körper ausgeruht und der Geist wach ist. Stress und Erschöpfung erschweren das Verlassen des Körpers, und wenn die Energie abfällt, wirst du zurück in den Körper gezogen.',
					'Hilfreich sind ein kurzer Mittagsschlaf von etwa einer Stunde, eine tiefe Entspannung vor dem Üben (zum Beispiel mit ruhiger Musik oder binauralen Tönen) und die Schlafunterbrechung: Du schläfst zum Beispiel um 22 Uhr ein, wirst nachts für etwa eine Stunde wach und gehst dann wieder schlafen.',
					'Leichte Kost ohne viel Mehl und Zucker am Abend tut vielen gut. Ein sanfter Wecker ist besser als ein lauter.',
					'Ausgeprägter Schlafentzug oder Fasten werden manchmal empfohlen, sind aber nicht ohne Risiko. Lass das bei Erkrankungen, Schlafproblemen oder Stress lieber weg und sprich mit deiner Ärztin oder deinem Arzt.',
				), 'ue' => 'Probiere diese Woche zweimal einen kurzen Mittagsschlaf mit einer Technik aus der Lektion „Die 10 effektivsten Austrittstechniken“.' ),
				array( 'id' => 'methoden', 't' => 'Weitere Wege und Hilfen', 'p' => array(
					'Neben den zehn Standardtechniken gibt es weitere Ansätze, die Erfahrene nutzen.',
				), 'tech' => array(
					array( 'Wiederverbindung', 'Erinnere dich an eine frühere Erfahrung und versuche, genau dieses Gefühl wieder zu erzeugen.', 'Setzt eine erste Erfahrung voraus.' ),
					array( 'Spiegelübung', 'Schau dir in die eigenen Augen und frage still: Wer nimmt hier wahr?', 'Ruhig, ohne zu starren.' ),
					array( 'Tür oder Fenster', 'Im Klartraum eine Tür oder ein Fenster als Übergang nutzen und vorher das Ziel festlegen.', 'Ziel klar benennen.' ),
					array( 'Fallübung im Klartraum', 'Steige im Traum auf eine erhöhte Stelle, breite die Arme aus, schließe die Augen und lasse dich nach hinten fallen. Danach schwebst du oft über dem Bett.', 'Nur im Traum. Im Wachzustand nie nachmachen, Verletzungsgefahr.' ),
					array( 'Rücken- oder Seitenlage', 'In Rückenlage löst sich der Astralkörper nach den Berichten direkt nach oben. In Seitenlage verlagert er sich zuerst.', 'Beobachte, was bei dir besser klappt.' ),
					array( 'Silben und Mantras', 'In völliger Dunkelheit Silben schnell gedanklich wiederholen, über 41 Tage täglich, oft nachts zwischen 3 und 5 Uhr.', 'Aufwendig, Wirkung nicht belegt.' ),
					array( 'Vorstellung und Ausführung', 'Stelle dir etwa zwei Stunden lang im Bett vor, wie du aufstehst und zur Tür gehst, und führe es danach körperlich aus. Wiederhole das.', 'Eher für Geduldige.' ),
				) ),
				array( 'id' => 'waende', 't' => 'Warum du nicht durch Wände gehst', 'p' => array(
					'Viele erleben, dass sie im Astralkörper nicht durch Wände kommen oder unter Wasser Angst bekommen. Der Grund sind Alltagsüberzeugungen, die im Astralkörper nachwirken: Eine Wand ist fest, im Wasser muss man atmen.',
					'Das Vorgehen: erstens den Geist leeren, zweitens bewusst machen, dass du im Astralkörper bist, drittens eine klare Bestätigung formulieren („Ich bin in meinem Astralkörper und kann durch Wände gehen“) und viertens es erneut versuchen.',
					'Hilfreich ist, die Situation wiederholt zu erleben, bis keine Panik mehr aufkommt. Ein panisches Aufwachen im Bett ist nicht gefährlich, nur ärgerlich.',
					'Geh in kleinen Schritten vor. Erst Türen, dann dünne Wände, dann dicke.',
				), 'ue' => 'Formuliere deinen Bestätigungssatz und sprich ihn vor dem Einschlafen.' ),
				array( 'id' => 'schutz', 't' => 'Wesen, Schatten und Schutz', 'p' => array(
					'Viele Reisende begegnen Wesen. Manche sind freundlich, manche unheimlich. Eine praktische Grundregel: Du entscheidest, ob du bleibst.',
					'Bei unangenehmen Begegnungen ruhig atmen, den Fokus wechseln oder in den Körper zurückkehren. Frage direkt nach der Absicht, wenn du dich sicher fühlst. Manche Schattenfiguren erscheinen nach den Berichten nur auf Ruf.',
					'Als Schutz werden Rituale beschrieben: ein Schutzkreis, Weihrauch, eine klare Absicht („Nur Gutes darf zu mir“). Ihre Wirkung ist nicht belegt, aber sie geben vielen Sicherheit und Gelassenheit. Mach, was dir guttut.',
					'Vieles an Gestalten im Halbschlaf kann Projektion unbewusster Ängste sein. Bei wiederkehrenden Albträumen, dem Gefühl, beobachtet zu werden, oder Schlafproblemen gehört zuerst eine ärztliche Abklärung dazu.',
				) ),
				array( 'id' => 'falsch', 't' => 'Falsches Erwachen', 'p' => array(
					'Beim falschen Erwachen glaubst du aufgewacht zu sein, träumst aber weiter. Das ist häufig bei Klarträumen und Austrittsversuchen und manchmal mit Vibrationen oder Lähmungsgefühl verbunden.',
					'Ein scheinbares Aufwachen ist deshalb kein sicherer Beweis. Mach einen Reality Check, achte auf Ungereimtheiten wie merkwürdige Wolken, fehlende Gegenstände oder unlogische Abläufe.',
					'Wenn du in einem falschen Erwachen merkst, wo du bist, hast du oft sofort einen klaren Traum. Nutze das.',
					'Praktisch: Sorge für einen sicheren Schlafplatz. Bei Bewegungen im Halbschlaf kann man aus dem Bett fallen. Ein Kissen oder eine Matratze daneben hilft.',
				), 'ue' => 'Mach nach dem nächsten Aufwachen einen Reality Check, auch wenn alles normal aussieht.' ),
				array( 'id' => 'kristalle', 't' => 'Kristalle und andere Hilfsmittel', 'p' => array(
					'Manche Übende nutzen Kristalle als Hilfe. Überliefert ist zum Beispiel: blauer Kalzit zur Entspannung, Amethyst zur Körperentspannung und Loslösung, Iolith zur Erinnerung, schwarzer Turmalin zum Schutz.',
					'Platziert werden sie nahe am Bett, auf der Stirn oder hinter dem Kopf. Teste selbst, welche Stelle dir gefällt.',
					'Es gibt keinen Nachweis für die Wirkung. Wenn dich ein Stein beruhigt, ist das ein Gewinn. Wenn etwas stört, lass es weg.',
					'Auch andere Hilfen wie Entspannungsmusik, dunkles Zimmer und ein fester Ablauf sind ein Ritual, das dem Geist Sicherheit gibt.',
				) ),
				array( 'id' => 'forschung', 't' => 'Forschung, Nahtod und Narkose', 'p' => array(
					'Außerkörperliche Erfahrungen gibt es auch ohne Übung: bei Müdigkeit, in Klarträumen, in extremen Zuständen. Begleitend treten oft Schlafstarre, Schwindel, Kopfdruck, Vibrationen und Geräusche auf.',
					'Die Forschung hat sich dafür interessiert. Das Monroe Institute entwickelte Programme, und ein 2003 freigegebener Bericht eines US-Offiziers über solche Methoden ist öffentlich zugänglich. Lies solche Quellen selbst, statt Deutungen zu übernehmen.',
					'Auch Nahtoderfahrungen und Wahrnehmungen unter Narkose werden berichtet. Die Fallberichte sind spannend, aber Einzelfälle und nicht abschließend erklärt.',
					'Niemals Bewusstlosigkeit erzwingen. Würgen, Hyperventilieren oder Substanzen sind gefährlich. Ahme auch keine Narkose nach.',
				) ),
				array( 'id' => 'andere', 't' => 'Andere besuchen, Telepathie und Empathie', 'p' => array(
					'Ein beliebtes Ziel ist, im Astralkörper bekannte Menschen zu besuchen. Du setzt die Absicht, die Person zu sehen, und lässt dich vom Gefühl leiten.',
					'Prüfe, was du siehst, mit der Wirklichkeit. Frage die Person am nächsten Tag zum Beispiel nach ihrer Kleidung oder Umgebung. Dann trennst du Eindruck von Tatsache. Logikbrüche wie verschwundene Schäden zeigen, dass es auch eine Traumprojektion sein kann.',
					'Im Klartraum berichten viele von unmittelbarer Wahrnehmung von Gefühlen und Gedanken anderer. Diese Empathie lässt sich mit Zeit besser steuern. Intensive Reize können im Alltag belasten, darum Pausen einplanen.',
					'Hole dir immer das Einverständnis, bevor du jemanden „herausziehst“ oder in Erfahrungen einbeziehst. Angst oder Verwirrung beim anderen sind ein Grund abzubrechen.',
				), 'ue' => 'Bitte eine vertraute Person, dir am Morgen etwas Konkretes zu notieren, das du am Abend prüfen kannst, und vergleicht die Berichte später.' ),
			) ),
			array( 'Vertiefung und Einordnung', array(
				array( 'id' => 'schaukel', 't' => 'Die Schiffschaukel-Technik', 'p' => array(
					'Diese Technik arbeitet nur mit Vorstellungskraft. Du liegst entspannt und stellst dir vor, du sitzt in einer Schiffschaukel wie auf der Kirmes und schaukelst vor und zurück.',
					'Es gibt sechs Varianten, aus drei Blickwinkeln und zwei Richtungen. Die Innenperspektive (du spürst das Schaukeln selbst) ist leicht. Die Außenperspektive (du siehst dich von außen schaukeln) ist ebenfalls leicht. Die Lidperspektive (die Schaukelbewegung in den Lichtfunken hinter den Lidern) ist mittelschwer. Die Richtung ist vor und zurück oder links und rechts.',
					'Probiere alle aus und bleib bei der, die sich am natürlichsten anfühlt. Schwankende Konzentration ist normal. Die Dauer macht es.',
					'Am besten funktioniert sie nach einer Schlafunterbrechung: nach etwa dreieinhalb Stunden aufstehen, etwa 30 Minuten wach bleiben, dann wieder hinlegen. Das verkürzt den Schlaf anfangs, also nicht jede Nacht.',
				), 'ue' => 'Teste die Innenperspektive 15 Minuten und notiere, ob du ein Schaukelgefühl bekommen hast.' ),
				array( 'id' => 'unterschied', 't' => 'Außerkörperliche Erfahrung oder Klartraum?', 'p' => array(
					'Beide Zustände sind verwandt, fühlen sich aber oft verschieden an. Im Klartraum hast du ein in den Traum eingebundenes Körperbild und weißt, dass dein Geist die Welt erzeugt. Du erlebst ihn meist in Schlafphasen mit vielen Träumen.',
					'Bei einer außerkörperlichen Erfahrung siehst du deinen Körper von außen. Alles wirkt objektiv echt, und oft sind körperliche Begleiter da wie Brausen, Knistern, Vibrationen oder ein Gefühl statischer Aufladung. Die Wirkung hält danach meist länger an. Nach den Angaben im Blog kommen Klarträume wesentlich häufiger vor als außerkörperliche Erfahrungen.',
					'Nach einem Austritt prüfe die Wirklichkeit: Liegt dein Körper im Bett? Stimmen Kleidung, Möbel, Fenster, Licht und Tageszeit? Ein fehlendes Bett heißt nicht automatisch, dass du in einer anderen Realität bist.',
					'Prüfe zuerst und erlebe dann. Bei Angst hilft ein Ruhepunkt: hinlegen, Augen schließen, ruhig atmen. Dass außerkörperliche Erfahrungen echte Informationen liefern, ist wissenschaftlich nicht belegt.',
				) ),
				array( 'id' => 'ziele', 't' => 'Orte und Menschen gezielt ansteuern', 'p' => array(
					'Wenn du außerhalb deines Körpers bist, kannst du ein Ziel anpeilen. Bei Orten hilft ein klares Bild. Bei Personen genügt der Name oft nicht, denn er führt leicht zur falschen Person.',
					'Besser ist die emotionale Signatur: das ganze Wesen eines Menschen mit Charakter, Mimik, Bewegung und Sprache. Halte sie im Geist, und lass dich leiten.',
					'Erwarte nicht, dass dich jemand sieht. Nach der Überlieferung kann der Astralkörper für physische Menschen nicht wahrnehmbar sein. Prüfe Beobachtungen deshalb mit der Wirklichkeit, etwa durch Nachfragen.',
					'Zu deiner Kleidung: Bei voller Bewusstheit kannst du sie meist wählen. Bei unbewusster Projektion erscheinst du oft in der Kleidung des schlafenden Körpers.',
				), 'ue' => 'Wähle einen Ort, den du kennst, halte ihn klar im Geist und notiere nach der Übung deine Eindrücke.' ),
				array( 'id' => 'pusteblume', 't' => 'Spirituelle Dissoziation: Astralreise in 3 Minuten (Pusteblume-Technik)', 'p' => array(
					'Bei der spirituellen Dissoziation hältst du deine Gedanken für kurze Zeit vollständig still. Die Idee: Denken bindet Energie, und der letzte Gedanke vor der Stille zählt. Wer gedankenfrei bleibt, kann nach den Berichten in einen veränderten Zustand oder in den Astralkörper gleiten.',
					'So geht die Pusteblume-Technik: Lege dich ins Bett oder setze dich in einen Sessel und schließe die Augen. Formuliere eine Minute lang deine Absicht („Ich möchte eine Astralreise erleben“). Stelle dir dann eine Wiese vor, finde dort eine Pusteblume und setze dich davor.',
					'Denke nun nur noch das Wort „Pusteblume“. Alle ein bis zwei Minuten lässt du am Ende einen Buchstaben weg, bis nur noch „P“ übrig ist. Das „P“ denkst oder flüsterst du mehrere Minuten. Jeder andere Gedanke wird sofort abgebrochen, zum Beispiel mit einem Blinzeln. Gelingt dir etwa drei Minuten lang gedankenfreie Stille, kann der Zustand kippen. Sonst beginnst du von vorn.',
					'Varianten: den Atem statt des Wortes beobachten oder auf Töne und Melodien achten. Bei Schwingungen oder Unruhe lässt du das Bewusstsein kurz los und fokussierst sofort wieder. Bis zum ersten Ergebnis vergehen laut Autor Wochen bis Monate. Auch ein Übergang in einen Klartraum ist möglich.',
					'Wichtig: Diese Technik ist nur für Menschen mit stabiler Psyche. Der Autor selbst nennt sie nicht ungefährlich. Bei Angst, dem Gefühl, beobachtet zu werden, Verwirrung oder starker Belastung höre auf und sprich mit einer Fachperson. Beginne mit einer sanfteren Technik aus dieser Academy, wenn du unsicher bist.',
				), 'ue' => 'Teste nur die Gedankenstille: Setze dich bequem hin, stelle den Wecker auf drei Minuten und versuche, nichts zu denken. Breche bei jedem Gedanken ab und beginne neu.' ),
				array( 'id' => 'untere', 't' => 'Die unteren Astralebenen: warum Anfänger sie meiden sollten', 'p' => array(
					'Berichte sprechen von verschiedenen Ebenen, die sich nach dem Gefühl und den Gedanken ihrer Bewohner ordnen. Die unteren Ebenen werden als dunkel, bedrückend und manchmal gewalttätig beschrieben.',
					'Anfängerinnen und Anfängern wird deutlich abgeraten, dort hinzureisen. Die Szenen wirken lange nach. Bewohner halten sich nach den Berichten oft für physisch, manche wissen nicht, dass sie verstorben sind, und es heißt, dass Wesen dort Energie abziehen können.',
					'Wenn du unbeabsichtigt dort landest: Bleib ruhig, denke fest an deinen Körper, bewege Finger und Zehen und kehre zurück. Du musst nichts bewältigen.',
					'Das ist Erfahrungswissen. Wenn dich solche Erlebnisse belasten, sprich mit jemandem, dem du vertraust, oder suche professionelle Hilfe.',
				) ),
			) ),
		),
		'hypnagog' => array(
			array( 'Weitere Vertiefung', array(
				array( 'id' => 'einschlafen', 't' => 'Einschlafen und wach bleiben: die Schlaf-Simulation', 'p' => array(
					'Die wirksamste Hilfe ist die Schlafsimulation. Du legst dich ruhig hin, atmest langsam und gleichmäßig und hältst die Augen etwa 30 Sekunden still. Der Körper glaubt, du schläfst, und gleitet hinüber. Dein Geist bleibt wach.',
					'Meide die Seitenlage, solange du übst. Ein Drehimpuls ist ein Test, ob dein Geist noch zu wach ist. Drehsignale ignorierst du.',
					'Dazu passt die Schlüsselwort-Methode: Wenn du nachts aufwachst, wiederholst du ein paar Stichwörter deines Traums und bleibst still. Am Morgen rufst du sie ab.',
					'Das Luftanhalten, das manchmal empfohlen wird, ist nicht nötig. Wenn du es probierst, dann nur sanft, nie erzwingen, nie im Wasser und nicht beim Autofahren.',
				), 'ue' => 'Übe heute Abend die Schlafsimulation: ruhig, gleichmäßig, 30 Sekunden die Augen still.' ),
				array( 'id' => 'beobachten', 't' => 'Passiv beobachten: Beispiele aus der Praxis', 'p' => array(
					'Passiv beobachten bedeutet: Du schaust zu wie bei einem Film und greifst nicht ein. Dadurch bleiben Szenen länger und werden mit Übung zusammenhängender und logischer.',
					'Das erleben Menschen: Szenen von Wüsten und Karawanen, Gesichter und Wesen, Landschaften, Musik oder Stimmen. Manche konzentrieren sich auf verschiedene Körperstellen und berichten, dass sich dadurch die Bildqualität ändert. Andere fliegen gezielt über Landschaften oder sprechen mit den Stimmen.',
					'Zeigt sich ein Wesen und du möchtest es nicht, schicke es freundlich weg. Lange Diskussionen sind nicht nötig.',
					'Wenn du aus dem Zustand aufschreckst, prüfe kurz, ob um dich alles ruhig ist, atme tief und gehe wieder hinein. Der Halbschlaf ist ein anderer Zustand als der Klartraum: Er findet in einer anderen Phase statt.',
				) ),
				array( 'id' => 'toene', 't' => 'Alpha, Theta und Töne', 'p' => array(
					'Der Übergang vom Wachen zum Schlafen verläuft über Zustände, die man Alpha (entspannt) und Theta (sehr tief entspannt, Einschlafschwelle) nennt. Der hypnagoge Zustand liegt im tiefen Alphabereich.',
					'Hilfreich sind ruhige Töne mit Alpha-Rhythmus. Binaurale Töne brauchen Kopfhörer, isochrone Töne laufen über Lautsprecher. Lausche, bis sich nach etwa zehn Minuten tiefe Entspannung einstellt, und beobachte die Bilder.',
					'Das Einschlafen dabei ist normal. Beginne am nächsten Abend neu.',
					'Genaue Frequenzangaben und „Programmierung“ des Unterbewusstseins sind Behauptungen ohne Beleg. Entscheidend ist, dass es dich entspannt.',
				), 'ue' => 'Höre 15 Minuten ruhige Alpha-Töne mit geschlossenen Augen und notiere danach, was du gesehen oder gehört hast.' ),
				array( 'id' => 'abgrenzung', 't' => 'Hypnagogie, Klartraum, Astralreise: die Unterschiede', 'p' => array(
					'Hypnagogie ist der Zustand an der Schwelle zum Schlaf, in dem du Bilder und Klänge beobachtest. Der Körper ist noch nicht eingeschlafen, du bleibst Zuschauer.',
					'Im Klartraum bist du mitten in der Traumwelt und weißt, dass du träumst. Dort kannst du dich bewegen und handeln.',
					'Bei einer Astralreise erlebt man das Lösen vom Körper und eine Wahrnehmung, die sich stabiler und echter anfühlt. Manche vergleichen den Unterschied mit Schwarzweiß-Fernsehen und HD.',
					'Die Übergänge sind fließend. Wer im Halbschlaf wach bleibt, hat die Tür zu beiden anderen Zuständen in der Hand.',
				) ),
			) ),
		),
	);
	return $z[ $slug ] ?? array();
}
