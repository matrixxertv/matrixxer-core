<?php
/**
 * Matrixxer Core: Academy, Bereich Träume (fester Text von Nicki & Jonathan). Kapitel und Lektionen in der Reihenfolge der Anzeige.
 * Felder je Lektion: id (fest, daran hängt der Fortschritt), t = Titel, p = Absätze, tech = Techniken (Name, Text, Tipp), ue = Übung.
 */
defined( 'ABSPATH' ) || exit;

function mxacd_c_traeume() {
	return array(
		'icon' => '🌙', 'titel' => 'Träume', 'sub' => 'Traumerinnerung, Klarträume, Techniken', 'farbe' => '#4b2fd0',
		'intro' => 'Vom ersten Erinnern bis zum stabilen Klartraum. Zuerst die Grundlagen, danach die Vertiefung. Du kannst überall einsteigen.',
		'gruppen' => array(
			array( 'Grundkurs', array(
				array( 'id' => 'was', 't' => 'Was ist luzides Träumen?', 'p' => array(
					'Ein luzider Traum oder Klartraum ist ein Traum, in dem du weißt, dass du träumst. Du bist dabei mitten im Traum bewusst, du denkst klar und kannst oft selbst entscheiden, was du tust.',
					'Klarträume sind kein Sonderfall für wenige. Viele Menschen haben ab und zu einen, meist zufällig. Mit etwas Übung werden sie häufiger, weil du lernst, deine Aufmerksamkeit im Alltag und vor dem Einschlafen zu schulen.',
					'Es gibt drei Dinge, die du dafür brauchst: eine gute Traumerinnerung, die Gewohnheit, dir selbst die Frage „Träume ich?“ zu stellen, und Geduld. Schnelle Ergebnisse sind möglich, aber nicht die Regel. Bei den meisten dauert es einige Wochen, bis der erste bewusste Traum kommt.',
					'Was im Klartraum möglich ist, hängt von dir ab: fliegen, Orte besuchen, mit Traumfiguren sprechen, Ängste ansehen oder einfach staunen. Am Anfang ist schon das Erkennen selbst ein großer Schritt.',
				), 'ue' => 'Schreib dir heute Abend einen Satz auf einen Zettel neben das Bett: „Heute Nacht erinnere ich mich an meinen Traum.“ Lies ihn vor dem Einschlafen einmal ruhig durch.' ),
				array( 'id' => 'g1', 't' => 'Traumerinnerung', 'p' => array(
					'Wer sich nicht an Träume erinnert, kann sie auch nicht erkennen. Darum beginnt alles hier. Zum Glück lässt sich die Traumerinnerung gut trainieren.',
					'Die ersten Sekunden nach dem Aufwachen sind entscheidend: Bleib liegen, bewege dich nicht und frage dich eine Minute lang: Was war gerade? Lass die Gefühle und Bilder zurückkommen. Oft fällt dir ein einzelnes Bild ein, und daran hängt die ganze Szene.',
					'Schreib sofort auf, auch Bruchstücke. Ein Wort, eine Farbe, ein Gefühl genügt. Nach ein paar Tagen kommen die Details von selbst. Wenn dir nichts einfällt, schreib: „Heute keine Erinnerung“. Auch das trainiert.',
					'Hilfreich ist ein fester Platz für Stift und Heft oder ein Telefon, das sofort aufgeht. Helles Licht und Hektik am Morgen löschen die Erinnerung schnell. Auch Alkohol am Abend und zu wenig Schlaf verschlechtern sie spürbar.',
				), 'ue' => 'Bleib sieben Tage lang gleich nach dem Aufwachen eine Minute still liegen und schreib dann ein Stichwort oder einen Satz auf. Trag auch „nichts erinnert“ ein. Dafür gibt es im Nachtlabor den Knopf „Eintrag machen“.' ),
				array( 'id' => 'g2', 't' => 'Reality Checks', 'p' => array(
					'Ein Reality Check ist eine ernst gemeinte Frage: Träume ich gerade? Und dann prüfst du es wirklich. Im Traum verhält sich vieles anders als im Wachen.',
					'Wichtig ist die echte Erwartung. Nur wenn du es wirklich wissen willst, wird der Check zur Gewohnheit, die auch im Traum auftaucht. Mach den Test, schau weg, schau wieder hin und frag dich: Träume ich?',
					'Fang mit zehn Checks am Tag an und steigere dich auf etwa 20, an festen Auslösern wie Türen, Uhren, Spiegel oder Handy.',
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
				), 'ue' => 'Wähle drei Checks und lege drei feste Auslöser für heute fest, zum Beispiel Toilette, Türklinke und Spiegel. Tippe jeden echten Check im Zähler Reality Check.' ),
				array( 'id' => 'g3', 't' => 'Die Absicht vor dem Einschlafen', 'p' => array(
					'Der Kopf nimmt mit in die Nacht, was zuletzt in ihm war. Ein klarer Satz vor dem Einschlafen lenkt die Aufmerksamkeit.',
					'Sprich ihn ruhig und ohne Druck, zum Beispiel: „Heute Nacht erkenne ich, dass ich träume.“ Stell dir dabei kurz vor, wie du im Traum einen Check machst.',
				), 'ue' => 'Jeden Abend deinen Satz sprechen, dir die Szene kurz vorstellen und ihn im Nachtlabor unter „Intention“ eintragen. Morgens trägst du dort ein, was passiert ist.' ),
				array( 'id' => 'g4', 't' => 'Traumzeichen finden', 'p' => array(
					'Viele Träume haben Wiederholungen: dieselben Orte, Menschen, Dinge oder Gefühle. Das sind deine Traumzeichen.',
					'Wenn du sie kennst, kannst du sie tagsüber üben: Immer wenn du so etwas siehst, machst du einen Check. Dasselbe Zeichen im Traum wird dann zum Weckruf.',
				), 'ue' => 'Lies im Nachtlabor deine Träume der letzten Zeit und trag dort mindestens drei Traumzeichen ein. Achte in den nächsten Tagen auf sie im Alltag.' ),
				array( 'id' => 'g5', 't' => 'Das Traumfenster', 'p' => array(
					'Gegen Ende der Nacht werden die Träume länger und lebendiger. Wer dann kurz wach wird, hat die besten Chancen auf einen Klartraum.',
					'Der Wecker-Plan rechnet dir aus, wann das Fenster ist. Nach dem Aufwachen bleibst du kurz wach, wiederholst deine Absicht und schläfst mit dem Gedanken wieder ein: Beim nächsten Traum erkenne ich es.',
				), 'ue' => 'Rechne dir mit dem Wecker-Plan zwei Weckzeiten aus und probiere eine davon aus. Danach Stichwort aufschreiben. Wenn die Nacht zu kurz wird, lass es lieber, Schlaf geht vor.' ),
				array( 'id' => 'g6', 't' => 'Bewusst bleiben', 'p' => array(
					'Klarträume werden stabiler, wenn du tagsüber öfter bewusst bist. Wer im Alltag spürt, wo er ist und was er fühlt, tut das auch im Traum leichter.',
					'Bei jedem Check: kurz anhalten, Körper spüren, Atem bemerken, schauen, was um dich ist.',
				), 'ue' => 'Tippe jeden Tag mindestens fünf Mal „Bewusst geworden“ und mach dazu eine kleine Atempause. Atemübungen findest du unter Relax.' ),
				array( 'id' => 'g7', 't' => 'Im Traum stabil bleiben', 'p' => array(
					'Wenn du im Traum erkennst, dass du träumst, ist die größte Herausforderung, ruhig zu bleiben. Aufregung weckt dich oft auf.',
					'Mit diesen Dingen bleibst du dran: Hände aneinander reiben, den Boden spüren, in Ruhe schauen, dem Traum etwas Zeit geben. Und du musst nichts erreichen. Schauen und staunen reicht.',
				), 'ue' => 'Stell dir jeden Abend vor, wie du im Traum erkennst, dass du träumst, ruhig atmest und die Hände reibst. Wenn es passiert, trage es im Zähler unter „Klartraum“ ein.' ),
				array( 'id' => 'g8', 't' => 'Rückblick und nächster Schritt', 'p' => array(
					'Schau dir an, was seit deinem Start passiert ist. Die Kurve zeigt dir, wie sich deine Traumerinnerung entwickelt hat, und die Zähler, wie oft du dran warst.',
					'Frag dich: Was hat bei mir am meisten gewirkt? Was lasse ich bleiben, was mache ich weiter?',
				), 'ue' => 'Sieh dir die Kurve an und schreib auf, welche zwei Gewohnheiten du behältst. Wenn du tiefer gehen willst: Luna begleitet dich hier im Mentor Portal persönlich, Schritt für Schritt bis zum Klartraum.' ),
			) ),
			array( 'Traumerinnerung und Journal', array(
				array( 'id' => 'erinnern10', 't' => '10 Techniken für eine bessere Traumerinnerung', 'p' => array(
					'Das Traumgedächtnis ist gegenüber dem Alltagsgedächtnis im Nachteil. Die meisten Träume passieren in der zweiten Nachthälfte, und der Schlafzyklus dauert etwa 90 Minuten. Mit diesen Methoden holst du mehr heraus. Die Wirkung zeigt sich nach einigen Tagen bis Wochen.',
					'Die wichtigste davon ist der Body-Freeze. Oft wachst du mitten in der Nacht aus einem klaren Traum auf, schläfst wieder ein, und am Morgen ist alles weg. Dagegen hilft das Einfrieren.',
					'Der Kern: Sobald du aufwachst, bewegst du dich nicht. Keine Augen öffnen, kein Finger rühren, kein Gedanke an den Alltag. Bewegung und Alltagsgedanken schalten das Alltagsgedächtnis ein, und das überschreibt die Traumerinnerung.',
					'Frage dich still: Was habe ich gerade erlebt, wo war ich? Erst wenn die Erinnerung da ist, darfst du dich bewegen, am besten um sie sofort aufzuschreiben oder ins Handy zu sprechen. Kaffee und Frühstück warten.',
					'Hilfreich ist ein ruhiges Umfeld: Handy im Flugmodus, Steckdosen und Geräte nicht direkt am Kopfende, ein Diktiergerät oder eine Sprachaufnahme mit Nachtfunktion, damit du ohne Licht sprechen kannst.',
				), 'tech' => array(
					array( 'Traumtagebuch', 'Schreibe jeden Morgen auf, was du weißt, auch Bruchstücke.', 'Direkt nach dem Aufwachen, bevor der Alltag beginnt.' ),
					array( 'Liegen bleiben', 'Bleibe mit geschlossenen Augen liegen und frage dich: Was war gerade? Wo war ich?', 'Ein Bild reicht oft als Anfang.' ),
					array( 'Suggestion vor dem Schlafen', 'Sprich etwa zehn Minuten vorher Sätze im Präsens: „Ich erinnere mich an meine Träume.“', 'Ruhig, ohne Druck.' ),
					array( 'Wecker nach 4,5 Stunden', 'Setze dich kurz auf, wiederhole die Suggestion und schlafe weiter.', 'Nur an einigen Nächten pro Woche.' ),
					array( 'Gegenstand als Anker', 'Nimm abends einen Alltagsgegenstand in die Hand und verbinde ihn mit dem Vorsatz, dich zu erinnern.', 'Einige Wochen jeden Abend wiederholen.' ),
					array( 'Sprachaufnahme', 'Lege Diktiergerät oder Handy neben das Bett und sprich den Traum leise ein.', 'Mit Nachtfunktion, damit du kein Licht brauchst.' ),
					array( 'Schlüsselwörter', 'Wenn du nachts aufwachst, wiederhole ein paar Stichwörter und bleibe still. Am Morgen rufst du sie ab.', 'Lücken nicht ausschmücken.' ),
					array( 'Assoziationsliste', 'Gehe morgens eine Liste mit etwa 100 Alltagsbegriffen durch. Ein Begriff löst oft den Traum aus.', 'Zeit lassen bei jedem Wort.' ),
					array( 'Alpha-Töne', 'Lass tagsüber oder abends leise entspannende Alpha-Töne laufen. Nach einigen Wochen wird die Erinnerung aus unserer Erfahrung besser.', 'Nicht beim Autofahren.' ),
					array( 'Body-Freeze', 'Nach dem Aufwachen nicht bewegen, erst erinnern, dann handeln.', 'Kein Finger, keine offenen Augen, kein Blick aufs Handy.' ),
				), 'ue' => 'Übe in den nächsten Nächten das Einfrieren: still bleiben, erinnern, dann erst bewegen. Such dir dazu zwei weitere Methoden aus und bleib zwei Wochen dabei.' ),
				array( 'id' => 'journal', 't' => 'Das perfekte Traumjournal', 'p' => array(
					'Ein gutes Traumjournal ist kein Aufsatz, sondern eine einfache Routine. Plane jeden Morgen etwa zehn Minuten ein.',
					'Gib jedem Traum einen Titel und ordne ihn ein: normaler Traum, präluzider Traum, Klartraum, Traum in einer anderen Realität, Erinnerung aus einem anderen Leben, außerkörperliche Erfahrung. Bewerte die Gefühlsintensität auf einer Skala. Manche notieren auch die Mondphase.',
					'Einmal pro Woche schaust du zurück: Welche drei Träume waren am besten? Was funktioniert schon? Welches Ziel setzt du für die nächste Woche? Einmal im Monat machst du eine kleine Statistik, wie viele Träume, wie viele klar.',
					'Über etwa 16 Wochen entsteht so ein Überblick. Die tägliche Aufmerksamkeit stärkt die Traumerinnerung.',
				), 'ue' => 'Lege heute Abend Heft oder Datei an und trage morgen früh den ersten Eintrag mit Titel und Kategorie ein.' ),
				array( 'id' => 'aufzeichnen', 't' => 'Träume aufzeichnen und Traumsprechen', 'p' => array(
					'Du kannst nachts Audio aufnehmen, um Murmeln oder Sprechen im Schlaf festzuhalten. Starte die Aufnahme mit Verzögerung, etwa nach 30 Minuten, und höre sie morgens durch.',
					'Erzähle deinen Traum nach dem Aufwachen sofort laut, bevor er verblasst. Rechne mit vielen Fehlaufnahmen wie Schnarchen.',
					'Achte auf Datenschutz: Mitbewohner sollten zustimmen, und prüfe, was eine App hochlädt. Zerstückele deinen Schlaf nicht durch ständiges Aufwachen.',
				) ),
				array( 'id' => 'arbeit', 't' => 'Traumzeichen und Traumarbeit', 'p' => array(
					'Träume sind persönlich. Ein Symbol, das für dich Angst bedeutet, kann für andere Freiheit sein. Darum sind allgemeine Traumdeutungen nur Anregungen.',
					'Stelle dir drei Fragen: Was fühle ich im Traum? Was kommt immer wieder vor? Was beschäftigt mich gerade im Alltag? Die Antworten zeigen dir mehr als jedes Lexikon.',
					'Wiederkehrende Orte, Menschen oder Gefühle sind deine Traumzeichen. Sie sind gute Auslöser für Reality Checks. Wenn du sie tagsüber siehst, frag dich: Träume ich?',
					'Traumarbeit heißt auch, die Botschaften ernst zu nehmen, ohne sie zu überhöhen. Nicht jeder Traum bedeutet etwas.',
				), 'ue' => 'Such in deinen letzten Träumen ein wiederkehrendes Zeichen und trag es unter Traumzeichen ein.' ),
			) ),
			array( 'Klartraum auslösen', array(
				array( 'id' => 'entstehung', 't' => 'Wie ein Klartraum entsteht: ein Beispiel', 'p' => array(
					'Auslöser sind oft Unstimmigkeiten: eine andere Personenzahl, ein Raum, der größer ist als sonst. Prüfe sie, halte die Hände vor die Augen und sage laut, dass du träumst.',
					'Danach stabilisierst du: Reibe die Hände, spüre den Boden. Willst du die Szene wechseln, stelle dir einen vertrauten Ort vor, zum Beispiel dein eigenes Fenster, und gehe in der Vorstellung hindurch.',
					'Wichtige Lehren: ruhig bleiben, Fokus halten, nicht ständig die Szene wechseln, dich nicht in Details oder Faszination verlieren.',
				) ),
				array( 'id' => 'techniken', 't' => 'Die 10 wirksamsten Techniken für luzides Träumen', 'p' => array(
					'Es gibt viele Methoden, und keine funktioniert bei allen gleich gut. Suche dir ein bis zwei aus und bleib mindestens zwei Wochen dabei. Ständiges Wechseln ist der häufigste Grund, warum es nicht klappt.',
				), 'tech' => array(
					array( 'MILD (Absicht setzen)', 'Beim Einschlafen sagst du dir innerlich: „Beim nächsten Traum erkenne ich, dass ich träume.“ Stell dir dazu vor, wie du in einem früheren Traum gemerkt hast, dass du träumst.', 'Am besten nach dem Aufwachen in der zweiten Nachthälfte.' ),
					array( 'Wach zurück ins Bett mit MILD', 'Du wirst nach vier bis fünf Stunden Schlaf wach, bleibst etwa 30 Minuten wach und gehst dann mit der MILD-Absicht wieder schlafen.', 'Wach bleiben heißt lesen oder Traum notieren, nicht aufs Handy schauen.' ),
					array( 'Reality Checks im Alltag', 'Mehrmals täglich ernsthaft fragen „Träume ich?“ und prüfen: Hände anschauen, Text zweimal lesen, Nase zuhalten und atmen.', 'Nur echte Prüfungen zählen, nicht das schnelle Abnicken.' ),
					array( 'SSILD (Sinne kreisen)', 'Nach einem Wecker-Aufwachen kreist du dreimal durch: Sehen, Hören, Fühlen. Immer mit ganz leichter Aufmerksamkeit, ohne die Augen zu bewegen.', 'Leicht lassen. Zu viel Anstrengung hält wach.' ),
					array( 'WILD (direkt in den Traum)', 'Du bleibst beim Einschlafen bewusst, während der Körper schläft, und gehst über die Bilder des Halbschlafs direkt in den Traum.', 'Funktioniert besonders gut nach dem Aufwachen in den frühen Morgenstunden.' ),
					array( 'FILD (Finger bewegen)', 'Im Halbschlaf bewegst du kaum merklich Daumen und Zeigefinger, immer im Wechsel, bis der Traum beginnt.', 'Die Bewegung klein und gleichmäßig halten.' ),
					array( 'DEILD (nach dem Aufwachen)', 'Du wachst aus einem Traum auf, bleibst absolut still, lässt den Körper schlafen und schläfst bewusst wieder in den Traum zurück.', 'Gleich nach dem Aufwachen nicht bewegen, auch nicht kratzen.' ),
					array( 'Zählen in den Traum', 'Beim Einschlafen zählst du langsam „Eins, ich träume. Zwei, ich träume …“. So bleibt ein Teil von dir wach.', 'Wenn du dich verzählst, fang gelassen von vorn an.' ),
					array( 'Traumtür visualisieren', 'Du stellst dir eine Tür vor, hinter der ein Traum wartet, und gehst im Geist hindurch.', 'Gib der Tür ein klares Bild, z. B. Farbe und Griff.' ),
					array( 'Mittagsschlaf-Versuch', 'Ein kurzer Schlaf am Nachmittag bringt oft schneller Träume als die Nacht. Du übst Absicht und Bewusstbleiben mit wenig Druck.', 'Nicht länger als 30 bis 45 Minuten, sonst fühlst du dich benommen.' ),
				), 'ue' => 'Wähle zwei Methoden für die nächsten zwei Wochen und schreib sie in dein Heft.' ),
				array( 'id' => 'woche', 't' => '3 bis 4 Klarträume pro Woche', 'p' => array(
					'Wer regelmäßig Klarträume haben will, braucht ein einfaches System aus fünf Bausteinen: gute Traumerinnerung, tägliche Reality Checks, Affirmation vor dem Schlafen, eine Schlafunterbrechung und ein Traumjournal.',
					'Für die Unterbrechung gehst du zum Beispiel um 22 Uhr schlafen, stellst den Wecker nach vier bis fünf Stunden, bleibst etwa 30 Minuten wach und gehst dann wieder ins Bett. Danach schläfst du mit der Absicht ein, den Traum zu erkennen. Die günstigste Zeit ist meist die vierte Schlafphase.',
					'Rechne mit ein paar Wochen, bis die ersten Erfolge kommen, und mit mehreren pro Woche, wenn du konsequent bleibst. Kombiniere die Methoden und beobachte im Tagebuch, was wirkt.',
					'Die Schlafunterbrechung greift in deinen Rhythmus ein. Setze sie nur an einzelnen Nächten ein und schlaf danach aus.',
				), 'ue' => 'Plane für diese Woche zwei Nächte mit Schlafunterbrechung und trage das Ergebnis ins Journal ein.' ),
				array( 'id' => 'rhythmus', 't' => 'Schlafrhythmus und Mittagsschlaf', 'p' => array(
					'Früher schliefen viele Menschen in zwei Phasen mit einer ruhigen Wachzeit dazwischen. Diese Pause kannst du heute nutzen: lesen, meditieren, über Träume nachdenken. Die Angst vor dem nächtlichen Aufwachen ist oft das Hauptproblem.',
					'Du kannst Mittagsschlaf in verschiedenen Längen testen: 10 bis 20, 30, 60 oder 90 Minuten. 90 Minuten sind ein voller Zyklus mit Traumphase.',
					'Notiere ein bis zwei Wochen dein Schlafmuster, bevor du etwas veränderst.',
					'Langer Mittagsschlaf kann das abendliche Einschlafen stören.',
				) ),
				array( 'id' => 'ernaehrung', 't' => 'Schlaf und Ernährung für intensive Träume', 'p' => array(
					'Intensive Träume brauchen guten Schlaf. Gleichmäßige Zeiten, ein dunkler, kühler Raum und ein ruhiger Abend wirken mehr als jeder Trick.',
					'Schwere Mahlzeiten und viel Weizen am späten Abend fühlen sich für viele hinderlich an. Sie liegen schwer und stören die Träume. Leichtes Essen früh am Abend tut den meisten gut. Alkohol macht den Schlaf flach und löscht die Erinnerung.',
					'Wach-Zeiten in der Nacht passen besser zu einem leichten Magen. Trink genug, aber nicht kurz vor dem Schlafen, damit du nicht wegen der Blase aufwachst.',
					'Beobachte, was dir hilft, und notiere es im Traumjournal neben dem Traum.',
				), 'ue' => 'Probiere eine Woche lang ein leichtes Abendessen und notiere im Traumjournal, wie du schläfst.' ),
				array( 'id' => 'suggestion', 't' => 'Affirmation, Suggestion und Schlaf simulieren', 'p' => array(
					'Die Affirmation sprichst du selbst in der ersten Person („Ich erkenne im Traum sofort, dass ich träume“). Die Suggestion kommt von außen in der zweiten Person, zum Beispiel von einer Aufnahme. Beide funktionieren, wenn du entspannt bist.',
					'Besonders wirkungsvoll ist die Kombination mit Schlafsimulation: Du liegst ruhig, atmest langsam und gleichmäßig und hältst die Augen etwa 30 Sekunden still. So gleitet der Körper in den Schlaf, und der Geist bleibt wach. Seitenlage ist ein Test: Wenn du dich drehen musst, war der Geist noch zu wach.',
					'Du kannst die Suggestionen selbst aufnehmen und nachts leise abspielen. Gib deinen Sätzen Auslöser, etwa „Sobald ich in einen Spiegel schaue, erkenne ich, dass ich träume“.',
				), 'ue' => 'Formuliere deinen Satz mit einem Auslöser und sprich ihn heute Abend ruhig zehn Mal.' ),
				array( 'id' => 'spiegel', 't' => 'Die Spiegel-Technik', 'p' => array(
					'Kopple die Übung an eine Gewohnheit: Jedes Mal, wenn du ins Bad gehst, stellst du dich vor denselben Spiegel, schaust dich an und sagst laut oder leise: Ich träume.',
					'Im Traum wird der Spiegel dann zum Auslöser. Du erkennst ihn, stellst dich davor und bemerkst, dass du träumst. Neblige Bilder sind oft ein Zeichen von Zweifel, eine klare Absicht bringt klarere Bilder.',
					'Einmal üben reicht nicht, Wiederholung programmiert. Ein Fenster kann den Spiegel ersetzen.',
				) ),
				array( 'id' => 'kritik', 't' => 'Kritikfähigkeit im Traum trainieren', 'p' => array(
					'Im Traum fehlt die kritische Prüfung, deshalb wirken absurde Szenen normal. Du trainierst sie im Wachen, damit sie im Traum anspringt.',
					'Frag dich im Alltag immer wieder: Wo bin ich? Wie bin ich gekleidet? Wie sehen meine Hände aus? Von wo beobachte ich? Achte auf kleinste Abweichungen.',
					'Unser Tipp: Breite bei Traumverdacht die Arme aus und sag laut: Ich träume.',
					'Du kannst vertrauten Personen begegnen, die im Traum plötzlich misstrauisch wirken und dich aus der Klarheit holen wollen. Bleib ruhig und verrate nichts, dann verändern sich die Figuren weniger.',
				) ),
				array( 'id' => 'meditation', 't' => 'Meditation und Töne für Klarträume', 'p' => array(
					'Meditation stärkt genau das, was Klarträume brauchen: ruhige, wache Aufmerksamkeit. Sitze aufrecht, atme in den Bauch und kehre bei jedem Gedanken freundlich zum Atem zurück.',
					'Regelmäßigkeit schlägt Dauer. Beginne mit 15 Minuten täglich und steigere dich auf etwa 30. Besonders passend sind der Abend, vor dem Mittagsschlaf und nach dem Aufwachen mitten in der Nacht.',
					'Binaurale Töne brauchen Kopfhörer, isochrone Töne funktionieren auch über Lautsprecher. Du liegst bequem, lauschst und beobachtest nach etwa zehn Minuten die Bilder, die auftauchen. Das klarste Bild kannst du als Einstieg in einen Klartraum nutzen. Wenn du einschläfst, ist das normal, versuche es am nächsten Abend wieder.',
					'Übungen mit Fallgefühl bitte nur in der Vorstellung, nie in der Realität.',
				), 'ue' => 'Meditiere heute 15 Minuten und notiere danach, wie klar du dich gefühlt hast.' ),
				array( 'id' => 'mantra', 't' => 'Bijas und Mantras', 'p' => array(
					'Ein Mantra ist eine Formel, die laut und rhythmisch gesprochen wird. Ein Bija ist kürzer und wird nur gedacht, dafür deutlich öfter wiederholt. Beides zielt darauf, den Geist zu beruhigen und auszurichten.',
					'Die Methode ist aufwendig: Du wählst eine Formel und übst sie 41 Tage lang täglich. Beim Mantra sind es zum Beispiel 108 Wiederholungen (etwa eine Minute) oder 1008 (etwa zehn Minuten), beim Bija 1008 gedachte Wiederholungen pro Tag. Zählen kannst du mit einer Mala-Kette oder einer App.',
					'Wenn du einen Tag auslässt, beginnst du nach der Überlieferung von vorn. Das macht die Methode zu einer für Menschen mit viel Durchhaltevermögen.',
					'Wähle sie nur, wenn dir Wiederholung und Ritual liegen.',
				), 'ue' => 'Teste einen Tag lang 108 Wiederholungen einer ruhigen Silbe und beobachte, wie du dich danach fühlst.' ),
				array( 'id' => 'gamma', 't' => 'Gamma-Töne und Technik', 'p' => array(
					'2014 untersuchte ein Team um Ursula Voss (Frankfurt) im Schlaflabor in Göttingen 27 Menschen, die noch nie einen Klartraum hatten. Mit einem schwachen Strom von 40 Hertz im Traumschlaf erlebten etwa zwei Drittel Klarträume. Das wache Bewusstsein im Traum hängt offenbar mit dieser Frequenz zusammen.',
					'Manche probieren Gamma-Töne per Kopfhörer, leise, nach einigen Stunden Schlaf.',
					'Unser Tipp: Notiere dein Traumziel und wiederhole es beim Einschlafen.',
					'Baue niemals selbst Elektroden, Strom am Kopf gehört ins Labor. Für dich reichen Töne über Kopfhörer, leise eingestellt.',
				) ),
				array( 'id' => 'klappt', 't' => 'Wenn es nicht klappt', 'p' => array(
					'Wenn nach Wochen nichts passiert, liegt es fast nie an einer fehlenden Begabung. Meist sind es kleine Dinge.',
					'Die häufigsten Gründe: zu wenig Traumerinnerung, zu viele Methoden gleichzeitig, Reality Checks ohne echte Frage, zu wenig oder unregelmäßiger Schlaf und zu hoher Druck. Wer zu sehr will, hält sich wach.',
					'Gehe einen Schritt zurück: Schau, ob du dich an mindestens drei Träume pro Woche erinnerst. Wenn nicht, arbeite wieder an der Erinnerung. Danach wähle eine einzige Methode und übe sie zwei Wochen konsequent.',
					'Hilfreich ist auch ein ehrlicher Blick auf den Alltag. Stress, Alkohol, später Koffein und Bildschirm im Bett wirken auf den Schlaf und damit auf die Träume. Und ein Rückschlag ist normal. Manche Phasen sind einfach traumarm.',
				), 'ue' => 'Prüfe heute: Schlafe ich genug, erinnere ich mich an Träume und übe ich nur eine Methode? Ändere nur das, was nicht stimmt.' ),
			) ),
			array( 'Im Klartraum bleiben', array(
				array( 'id' => 'halten', 't' => 'Den Klartraum halten: 10 Techniken', 'p' => array(
					'Der erste Klartraum endet oft nach Sekunden. Die Gründe sind fast immer dieselben: starke Aufregung, Begeisterung (zum Beispiel beim Fliegen), sexuelle Inhalte oder zu viel Kontrolle.',
					'Wichtig ist die Haltung: nicht festhalten wollen, sondern ruhig bleiben und im Moment sein. Tu so, als wäre alles normal. Solange der Traum noch instabil ist, beobachte nur und binde keine Traumfiguren ein.',
					'Die klassische Methode ist die Handflächen-Methode: Schau auf deine Handflächen, bis sie scharf sind (höchstens fünf bis zehn Sekunden), betrachte dann die Umgebung, ohne etwas anzustarren, und gehe nach etwa zehn Sekunden zu den Händen zurück. Weitere Hilfen sind Gegenstände anfassen, innerlich „Klarheit jetzt!“ sagen und sich mit dem Traum verbinden.',
					'Nach einem Klartraum nachts nicht sofort aufspringen. Bleibe liegen, erinnere dich und notiere, sonst vergisst du ihn.',
				), 'tech' => array(
					array( 'Ruhig atmen', 'Atme im Traum langsam und tief, sobald du merkst, dass du träumst.', 'Gelassenheit wirkt stärker als jede Technik.' ),
					array( 'Hände reiben', 'Reibe die Handflächen aneinander und spüre die Reibung bewusst.', 'Das holt dich in den Körper des Traums zurück.' ),
					array( 'Auf Details schauen', 'Betrachte einen Gegenstand genau: die Struktur, die Farbe, das Licht.', 'Je genauer du schaust, desto klarer wird die Szene.' ),
					array( 'Boden berühren', 'Berühre den Boden oder eine Wand und spüre, wie sie sich anfühlt.', 'Gut, wenn die Szene zu verschwimmen beginnt.' ),
					array( 'Drehen', 'Dreh dich langsam um die eigene Achse, bis sich das Bild stabilisiert.', 'Dabei innerlich sagen: „Klarer Traum.“' ),
					array( 'Ansage an den Traum', 'Sag laut oder innerlich: „Mehr Klarheit jetzt“ oder „Stabil bleiben“.', 'Ruhig und freundlich, nicht fordernd.' ),
					array( 'Ein einfaches Ziel setzen', 'Nimm dir etwas Kleines vor: einen Ort besuchen, eine Figur fragen, fliegen.', 'Ein Ziel bindet die Aufmerksamkeit.' ),
					array( 'Nicht zu viel wollen', 'Wenn die Aufregung steigt, halte inne, atme und genieße zuerst nur das Dasein.', 'Staunen ist schon ein Erfolg.' ),
					array( 'Augen kurz schließen', 'Schließe die Augen, atme zweimal und öffne sie wieder, wenn der Traum zu verblassen droht.', 'Du kannst dir dabei ein neues Bild vorstellen.' ),
					array( 'Dem Traum vertrauen', 'Gib innerlich die Kontrolle ein Stück ab, ohne dein Bewusstsein zu verlieren. Der Traum trägt dich meistens weiter.', 'Dranbleiben, nicht kämpfen.' ),
				), 'ue' => 'Übe im nächsten Klartraum nur die Handflächen-Methode und zähle, wie lange du bleibst.' ),
				array( 'id' => 'passiv', 't' => 'Aktive und passive Luzidität', 'p' => array(
					'Aktive Luzidität heißt: Du greifst ein und gestaltest. Sie endet oft schneller, denn wer zu stark eingreift, erlebt Verschiebungen oder wacht auf. Bei der passiven Luzidität bist du voll klar und fügst dich ruhig in die Szene ein, ohne die Welt zu verändern.',
					'Das hat Vorteile: Du bleibst meist länger im Traum, schaust, wie sich alles verhält, und lernst viel über die Regeln des Traums. Dazu gehört, nicht zu viele Fragen zu stellen, die dich verraten, und nicht an Details zu kleben. Beobachten lohnt sich, wenn dir der Traum wichtiger ist als die Gestaltung.',
					'Wenn die Wahrnehmung stabil ist, hilft Erdung: Spüre die Fußsohlen auf dem Boden und atme ruhig. So verfestigt sich der Traum. Wird es zu dunkel, geh in Richtung Licht, sonst droht ein abruptes Erwachen.',
					'Darin liegt auch die Brücke zum Realitätswechsel: Wer im Traum nach und nach Wirklichkeit empfindet, übt, wie beweglich Wahrnehmung ist, auch die des Alltags.',
				), 'ue' => 'Beobachte im nächsten Klartraum zehn Minuten nur, ohne etwas zu verändern, und spüre den Bodenkontakt. Im übernächsten gestaltest du. So entwickelst du ein Gefühl für beides.' ),
				array( 'id' => 'tarnung', 't' => 'Falsches Erwachen und Tarnungsträume', 'p' => array(
					'Beim falschen Erwachen träumst du, du wärst aufgewacht, oft im eigenen Schlafzimmer. Alles wirkt normal, bis du etwas prüfst. Das ist häufig bei Klarträumen und Austrittsversuchen und manchmal mit Vibrationen oder Lähmungsgefühl verbunden.',
					'Verlass dich deshalb nicht auf das Gefühl, wach zu sein. Mach gleich nach dem Aufwachen einen Reality Check mit Händen, Schrift, Uhr oder Licht, und regelmäßig im Alltag, damit er im Traum wiederkehrt. Achte auf Ungereimtheiten wie merkwürdige Wolken, fehlende Gegenstände oder unlogische Abläufe.',
					'Aus unserer Erfahrung tarnt das Ego den Traum, um dich im Normaltraum zu halten. Darum: Misstraue dem Erwachen, bis du geprüft hast. Auch deine Traumzeichen helfen dir als Auslöser.',
					'Wenn du in einem falschen Erwachen merkst, wo du bist, hast du oft sofort einen klaren Traum. Nutze das.',
				), 'ue' => 'Mach nach dem nächsten Aufwachen einen Reality Check, auch wenn alles normal aussieht.' ),
			) ),
			array( 'Was du im Traum tun kannst', array(
				array( 'id' => 'ideen', 't' => 'Was du im Klartraum tun kannst', 'p' => array(
					'Fliegen, zum Beispiel mit der Vorstellung eines Fahrstuhls nach oben. In den Spiegel schauen. Eine Zeitreise oder Regression versuchen. Einen Albtraum ansehen und ihm begegnen. Traumfiguren befragen. Sport oder eine Prüfung mental trainieren. Kreative Ideen holen, etwa über eine leere Leinwand. Einen Traumlehrer rufen. Im Traum meditieren.',
					'Erst Klarheit herstellen, dann experimentieren. Rückfälle in den Normaltraum sind häufig und kein Misserfolg.',
				) ),
				array( 'id' => 'figuren', 't' => 'Traumfiguren verstehen und erschaffen', 'p' => array(
					'Nicht jede Figur im Traum ist gleich. Aus unserer Erfahrung gibt es Statisten (folgen deinen Wünschen), projizierte Figuren (Bekannte oder Symbole), Mentoren (eigenständig, lehrreich, schützend), seltene unheimliche Beobachter und Traumwanderer, die in fremde Träume eintreten.',
					'Ein einfacher Test: Sprich die Figur an und „friere“ sie mit deinem Willen ein. Bleibt sie starr, ist sie eher ein Statist. Bewegt sie sich weiter, wirkt sie eigenständig.',
					'Eigene Figuren erschaffst du so: Finde eine Tür, stelle dich davor und wünsche dir die gewünschte Person dahinter, mit Namen, Aussehen und Charakter. Öffne die Tür und führe die Figur an der Hand heraus.',
					'Deine Erwartung gestaltet das Verhalten mit. Wer Furcht mitbringt, bekommt Furchtbares. Bleib gelassen, und frage Mentoren, statt sie zu steuern.',
				), 'ue' => 'Plane eine Figur, die du im nächsten Klartraum treffen möchtest, mit Name, Aussehen und Charakter.' ),
				array( 'id' => 'orte', 't' => 'Orte, Zeiten und Wesen im Traum', 'p' => array(
					'Im Klartraum kannst du dich bewegen, wohin du willst. Typische Ziele sind ferne Orte, die Vergangenheit, die Zukunft, andere Welten oder Begegnungen mit Wesen.',
					'Der einfachste Weg ist eine klare Absicht plus Übergang: eine Tür, ein Tunnel oder ein Sprung, bei dem du innerlich das Ziel hältst.',
					'Bei Zeitreisen und fremden Welten mischen sich manchmal eigene Bilder mit echten Einblicken. Schreibe auf, was dir konkret begegnet. Mit der Zeit spürst du den Unterschied.',
					'Mit Wesen gilt: Bleib ruhig und höflich, frage nach Absicht und Namen und geh, wenn dir etwas nicht gefällt. Du darfst jederzeit Nein sagen und den Traum beenden.',
				), 'ue' => 'Wähle ein Traumziel (zum Beispiel einen Ort aus deiner Kindheit) und nimm es dir vor dem Einschlafen vor.' ),
				array( 'id' => 'portal', 't' => 'Portale öffnen', 'p' => array(
					'Schließe die Augen, schau in die Dunkelheit und wiederhole innerlich das Wort „Portal“. Nach fünf bis zehn Minuten zeigen sich oft Formen oder Muster, die du als Hinweise auf Orte nehmen kannst.',
					'Halte das Bild zuerst mit geschlossenen, dann mit offenen Augen, bis es stabil ist. Geh nur hindurch, wenn es stabil bleibt.',
					'Wird es dir zu viel, öffne die Augen, spüre deine Füße auf dem Boden und beende die Übung. Du kannst jederzeit neu anfangen.',
				) ),
				array( 'id' => 'teilen', 't' => 'Gemeinsames Träumen und Traumzeit', 'p' => array(
					'Viele Paare und Freunde probieren, gemeinsam zu träumen. Das Prinzip ist einfach: Ihr nehmt euch vor, dieselbe Szene zu treffen, und vergleicht am Morgen die Berichte.',
					'Verabredet euch vorab auf eine Traumrealität, etwa einen bestimmten Ort. Aus unserer Erfahrung bestehen viele Traumrealitäten nebeneinander, und sie werden erst aktiv, wenn man sie betritt. Beide müssen dann dieselbe wählen. Rechnet mit mehreren Versuchen und habt Geduld.',
					'Schreibt nach dem Aufwachen sofort auf, was ihr erlebt habt, jeder für sich und mit Uhrzeit, bevor ihr sprecht. Vergleicht dann die Berichte, ohne Details vorzugeben. So bleibt jede Wahrnehmung deine eigene. Mit vielen Übereinstimmungen wird das Muster deutlich.',
					'In der Überlieferung der Aborigines gilt die Traumzeit als gemeinsame Ebene, auf der Begegnungen und Lebensthemen vorab abgestimmt werden. Wir übertragen das auf unser Leben.',
					'Deine Entscheidungen triffst du trotzdem selbst, im Traum wie im Alltag.',
				), 'ue' => 'Verabrede mit einer Person ein Traumziel und schreibt am Morgen getrennt auf, was ihr erlebt habt.' ),
				array( 'id' => 'psi', 't' => 'Psi-Fähigkeiten im Traum', 'p' => array(
					'Im Traum gibt es Erlebnisse, die über Phantasie hinausgehen: Telepathie, Vorahnungen, Träume, die später Wirklichkeit werden, oder Informationen, die sich als wahr herausstellen.',
					'Aus unserer Erfahrung öffnet der Traum den Zugang zu Wissen jenseits des Alltags. Schreibe Eindrücke mit Datum auf und vergleiche später mit dem, was geschah.',
					'Ein verwandtes Experiment ist „Dream Snapping“: Du suchst im Klartraum einen Gegenstand und versuchst, ihn mit in den Wachzustand zu nehmen. Das ist schwierig und gelingt nur selten. Betrachte es als Experiment.',
					'Übe Psi spielerisch und ohne Erwartungsdruck. Wer sich unter Druck setzt, blockiert sich meist.',
				), 'ue' => 'Nimm dir vor, im nächsten Klartraum nach einer Information zu fragen, die du am nächsten Tag prüfen kannst, zum Beispiel einer Farbe oder einer Zahl. Notiere beides.' ),
				array( 'id' => 'astral', 't' => 'Vom Klartraum zum Astralaustritt', 'p' => array(
					'Klartraum und Astralreise sind verwandt, aber nicht dasselbe. Im Klartraum bist du in einer Traumwelt, die dein Geist baut. Bei einer Astralreise erlebt man das Lösen vom Körper und ein Wahrnehmen, das sich realer und stabiler anfühlt.',
					'Viele erleben den Übergang so: Du wirst im Klartraum klar, die Szene wird sehr deutlich, und du fühlst dich nicht mehr wie in einem Bild, sondern wie an einem echten Ort. Andere starten bewusst im Bett mit dem Lösen vom Körper.',
					'Beide Wege haben denselben Kern: ruhige Aufmerksamkeit, Entspannung und Bewusstsein, während der Körper schläft. Wer Klarträume beherrscht, hat dafür eine gute Basis.',
					'Aus unserer Erfahrung ist die Astralreise mehr als ein besonders klarer Traum. Du merkst den Unterschied selbst, sobald du ihn erlebst. Übe mit Neugier und Bodenhaftung.',
				), 'ue' => 'Lies danach im Bereich Astralreisen die Lektion „Was ist eine Astralreise?“.' ),
			) ),
			array( 'Angst, Ego und Selbstarbeit', array(
				array( 'id' => 'angst', 't' => 'Ängste und Albträume im Klartraum', 'p' => array(
					'Ängste gehören dazu. Im Klartraum ist die gute Nachricht: Du weißt, dass es ein Traum ist, und kannst einer Angst begegnen, ohne in realer Gefahr zu sein. Das macht ihn zu einem idealen Übungsfeld.',
					'Wenn dich eine Angst überrascht: Bleib stehen, atme und sag dir: „Das ist ein Traum, mir kann nichts passieren.“ Dann dreh dich zur Figur oder zur Situation und frag: „Wer bist du, was willst du mir zeigen?“ Oft verwandelt sich die Angst in etwas Ruhigeres.',
					'Du kannst eine Angst auch gezielt aufsuchen: erst Luzidität herstellen, dann das Angstobjekt entstehen lassen, ihm begegnen, es abschwächen (zum Beispiel in eine Zeichentrickfigur verwandeln) und fragen: Warum bist du da? Wenn die Antwort nicht befriedigt, frage später noch einmal.',
					'Im Albtraum selbst gilt: Frag dich „Träume ich?“ und gestalte die Bedrohung um. Wenn eine harmlose Szene plötzlich ins Bedrohliche kippt, schau auf den Umschlagmoment, er zeigt oft, was du meidest.',
					'Du kannst jederzeit den Traum beenden: Schließ die Augen oder blinzle kräftig, um dich bewusst aufzuwecken. Auch Weglaufen ist erlaubt.',
					'Eine große Angst löst sich selten in einem einzigen Traum. Begegne ihr mehrmals, jedes Mal ein kleines Stück näher. Bei wiederkehrenden Albträumen helfen Entspannung am Abend und das Aufschreiben. Nimm dir eine Pause, wenn es dir zu viel wird. Du bestimmst das Tempo.',
				), 'ue' => 'Schreib einen Albtraum oder eine Angst auf und denk dir ein neues Ende aus. Formuliere dazu eine Frage an die Angst und lies beides vor dem Einschlafen.' ),
				array( 'id' => 'selbstarbeit', 't' => 'Selbstarbeit im Traum', 'p' => array(
					'Der Klartraum ist nicht nur ein Spielplatz, sondern auch ein Raum für Selbstarbeit. Da Gedanken und Gefühle im Traum sichtbar werden, kannst du ihnen begegnen.',
					'Du kannst eine Angst einladen und ansehen, mit einer bedrohlichen Figur sprechen, einen Glaubenssatz als Bild fragen, was er will, oder einem früheren Ich begegnen. Meist verändert sich das Bild, sobald du ihm ruhig begegnest.',
					'Die Haltung ist entscheidend: neugierig, freundlich und ohne Kampf. Frage zum Beispiel „Was willst du mir zeigen?“ oder „Wofür bist du da?“. Antworten kommen oft als Bild, Gefühl oder Satz.',
					'Danach hilft die Integration: Schreibe auf, was du erlebt hast, und überlege, was es mit deinem Alltag zu tun hat.',
				), 'ue' => 'Wähle einen Glaubenssatz, der dich bremst. Nimm dir vor, im nächsten Klartraum danach zu fragen, und notiere die Antwort.' ),
				array( 'id' => 'glauben', 't' => 'Glaubenssätze und Ego', 'p' => array(
					'Ein Glaubenssatz ist eine verfestigte Überzeugung, die wie ein Filter wirkt. Er entsteht durch Erziehung, Erfahrung und Umfeld und kann dich stützen oder bremsen. Im Traum wirken solche Sätze genauso, etwa wenn du nicht durch Wände gehen kannst, weil du es „weißt“.',
					'So arbeitest du damit: bewusst machen (Muster aufschreiben), hinterfragen, in einen positiven Satz umformulieren, mehrmals am Tag etwa zehn Minuten wiederholen und genau vorstellen. Hilfreich ist die Sicht eines guten Freundes.',
					'Das Ego ist deine erlernte Alltagspersönlichkeit. Es braucht nicht bekämpft zu werden. Beobachte seine Muster, suche hinter Wut oder Kritik die Angst und bringe es mit deinem tieferen Selbst in Einklang.',
					'Affirmationen wirken am stärksten, wenn du das Gefühl hinter dem alten Satz vorher angeschaut hast.',
				), 'ue' => 'Schreibe einen Glaubenssatz auf, der dich bremst, und formuliere ihn als positiven Satz um.' ),
				array( 'id' => 'ganzheit', 't' => 'Die Ganzheit des Selbst', 'p' => array(
					'Dein Selbst besteht aus vielen Teilen: dem äußeren Ego, einem inneren Ego, einem Traumselbst und weiteren Selbsten. Die Ganzheit des Selbst meint die Summe aller dieser Teile.',
					'Der Weg dorthin ist Integration: belastende Gefühle annehmen (Schattenarbeit), im Hier und Jetzt bleiben, den Verstand als Werkzeug nutzen statt abschaffen und die Anteile als Rollen verstehen (der Ängstliche, der Wütende, der Liebevolle).',
					'Auch Anima und Animus gehören dazu. C. G. Jung nannte so den weiblichen Seelenanteil im Mann und den männlichen in der Frau. Wenn du dich in jemanden projizierst, zeigt das oft einen inneren Anteil, den du noch nicht lebst.',
					'Nimm dir immer nur einen Anteil vor. Wenn du ihn kennst und annimmst, rückt das Ganze von selbst näher zusammen.',
				) ),
				array( 'id' => 'entwicklung', 't' => 'Spirituelle Entwicklung durch Träume', 'p' => array(
					'Viele nutzen Klarträume als Weg zu mehr Bewusstheit. Wer im Traum wach wird, übt die Fähigkeit, auch im Alltag wacher und gelassener zu sein.',
					'Die Entwicklung zeigt sich oft in kleinen Schritten: weniger Angst im Traum, mehr Mut, bewusste Begegnungen mit inneren Anteilen, Fragen an das höhere Selbst, Einsichten über Lebensthemen.',
					'Ein guter Rahmen ist ein festes Ritual: Traumjournal, Absicht am Abend, Rückblick am Morgen. Einmal pro Woche schaust du, welche Themen sich wiederholen und welche Entscheidung im Alltag daraus folgt.',
					'Bleibe dabei geerdet. Träume können inspirieren, aber wichtige Entscheidungen triffst du im Wachzustand und mit gesundem Menschenverstand.',
				), 'ue' => 'Schreibe am Sonntag auf, welches Thema in dieser Woche in deinen Träumen oder im Alltag am meisten auftauchte und was es dir sagen könnte.' ),
			) ),
			array( 'Hintergrund', array(
				array( 'id' => 'stufen', 't' => 'Die 5 Stufen des Träumens', 'p' => array(
					'Träumen ist nicht gleich Träumen. Es hilft, die Stufen zu kennen, denn dann weißt du, wo du gerade stehst und was der nächste Schritt ist.',
					'Stufe 1 ist der Trübtraum, der gewöhnliche Traum. Du merkst nicht, dass du träumst, und erinnerst dich erst beim Aufwachen, oft nur vage. Diese Erinnerung lässt sich trainieren.',
					'Stufe 2 ist der präluzide Traum. Du ahnst, dass etwas nicht stimmt, bist dir aber nicht sicher. Solche Träume können sehr klar sein, nur fehlt der Satz „Ich träume“.',
					'Stufe 3 ist der luzide Traum. Du weißt, dass du träumst und dass dein Körper schläft. Alles wirkt klar, und du kannst Orte, Figuren und Abläufe gestalten. Wichtig: Gedanken und Ängste zeigen sich im Traum sofort als Bilder. Wer das weiß, bleibt gelassen.',
					'Stufe 4 ist der High-Level-Klartraum. Er wirkt schärfer und intensiver als der Alltag und kann mit der Wirklichkeit verwechselt werden. Wer so etwas erlebt hat, fragt sich danach oft, wie sicher die Wachwelt wirklich ist.',
					'Stufe 5 ist das „toltekische Träumen“: Man nimmt den ganzen Körper mit in den Traum und erscheint an anderer Stelle. Der Begriff geht auf Castaneda und Don Juan zurück.',
				), 'ue' => 'Ordne deine letzten fünf Träume einer Stufe zu. Du wirst sehen, dass du mehrere Stufen schon kennst.' ),
				array( 'id' => 'merken', 't' => 'Warum merken wir nicht, dass wir träumen?', 'p' => array(
					'Im Trübtraum erkennst du das Träumen meist erst im Rückblick. Luzidität heißt, es im Moment zu erleben. Der Unterschied liegt in der Aufmerksamkeit, nicht in einer besonderen Begabung.',
					'Eine Erklärung lautet: Alltagsselbst und Traumselbst sind nicht genau aufeinander ausgerichtet. Das Wissen der Nacht gelangt kaum in den Tag, und das wache Ich ist nachts nicht dabei.',
					'Praktisch bedeutet das: Die Bewusstheit muss immer wieder neu hergestellt werden. Dazu dienen Reality Checks, Rituale vor dem Einschlafen und die Frage „Wo bin ich gerade?“ im Alltag.',
					'Träume als „unwirklich“ abzutun, verschlechtert die Erinnerung. Nimm sie ernst, ohne sie zu überhöhen.',
				) ),
				array( 'id' => 'konditionierung', 't' => 'Wahrnehmung lockern: Konditionierungen aufbrechen', 'p' => array(
					'Unsere Wahrnehmung der Zeit ist geprägt: durch Eltern, Schule und Gesellschaft. Wir erleben Zeit linear, dabei ist das eine Gewohnheit.',
					'Der hypnagoge Zustand und Träume können ein Sprungbrett sein, das Muster zu lockern, sind aber nicht Voraussetzung. Übe spielerisch: Stell dir an einem kalten Frühlingstag den Sommer vor. Tu für einen Moment so, als sei „jetzt“ gestern und morgen heute. Entwickle eigene kleine Spiele.',
					'Erfahrung zählt mehr als Theorie. Probiere und beobachte, was sich verändert. Wenn es dir zu viel wird, kehre einfach in deinen Alltag zurück.',
				), 'ue' => 'Stelle dir heute drei Minuten lang vor, der aktuelle Tag wäre ein anderer, und notiere, wie sich das anfühlt.' ),
				array( 'id' => 'realitaeten', 't' => 'Alternative Realitäten und Realitätssprünge', 'p' => array(
					'Aus unserer Erfahrung aktiviert jede Entscheidung eine von vielen möglichen Realitäten. Träume sind Besuche in solchen Nachbarwelten.',
					'Typische Erlebnisse sind abrupte Szenenwechsel („Klick“), Gegenstände, die plötzlich anders sind, oder Details, die nicht passen. Notiere sie sofort mit Datum und Uhrzeit.',
					'Prüfe widersprüchliche Ereignisse mit unabhängigen Belegen wie Aufzeichnungen, Protokollen oder Zeugen. Dann trennst du Eindruck und Tatsache.',
					'Treffe keine großen Lebensentscheidungen allein auf Basis solcher Ideen.',
				), 'ue' => 'Notiere einen Moment, in dem etwas „nicht passte“, und beschreibe ihn mit Datum und Uhrzeit.' ),
				array( 'id' => 'forschung', 't' => 'Was die Forschung zum Klartraum sagt', 'p' => array(
					'Luzides Träumen ist im Schlaflabor nachgewiesen. Schon seit den 1980er-Jahren ist bekannt, dass Klarträumer mit vereinbarten Augenbewegungen Signale aus dem Traum senden können. Bekannt wurde damit vor allem Stephen LaBerge.',
					'2021 gelang sogar ein Gespräch: Forschungsgruppen aus vier Ländern stellten Schlafenden im Klartraum Fragen. Einige beantworteten sie mitten im Traum und lösten kleine Rechenaufgaben wie „acht minus sechs“, mit Augenbewegungen oder Gesichtsmuskeln.',
					'Im normalen REM-Schlaf ist der Bereich für Logik und Selbstwahrnehmung (der dorsolaterale präfrontale Kortex) wenig aktiv, darum akzeptieren wir im Traum Unmögliches. Beim Klartraum ist er aktiver: Genau dort schaltet sich dein waches Bewusstsein ein.',
					'Manches ist belegt, manches Erfahrung. Alles, was darüber hinausgeht, erlebst du am besten selbst.',
				) ),
			) ),
		),
	);
}
