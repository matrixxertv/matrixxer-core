<?php
/**
 * Matrixxer Core: Academy, Bereich Astralreisen (fester Text von Nicki & Jonathan). Kapitel und Lektionen in der Reihenfolge der Anzeige.
 * Felder je Lektion: id (fest, daran hängt der Fortschritt), t = Titel, p = Absätze, tech = Techniken (Name, Text, Tipp), ue = Übung.
 */
defined( 'ABSPATH' ) || exit;

function mxacd_c_astral() {
	return array(
		'icon' => '🚀', 'titel' => 'Astralreisen', 'sub' => 'Grundlagen und Austrittstechniken', 'farbe' => '#c2417d',
		'intro' => 'Was Astralreisen sind, wie der Austritt gelingt und wie du sicher damit umgehst. Unser Erfahrungswissen aus der Praxis.',
		'gruppen' => array(
			array( 'Grundlagen', array(
				array( 'id' => 'was', 't' => 'Was ist eine Astralreise?', 'p' => array(
					'Bei einer Astralreise erlebt man, wie sich das eigene Bewusstsein vom Körper löst und wahrnimmt, als wäre man außerhalb. Du schwebst, fliegst oder reist an andere Orte.',
					'Alle alten Kulturen kennen das. Wir sagen: Dein Bewusstsein ist nicht an den Körper gebunden, und der Austritt zeigt es dir selbst.',
					'Wichtig ist, dass du ruhig bleibst, offen und neugierig, und dass du Erlebtes sofort aufschreibst.',
					'Typische Voraussetzungen sind tiefe Entspannung, ein wacher Geist und ein Körper, der in den Schlaf gleitet. Das ist dieselbe Tür wie bei Klarträumen und hypnagogen Zuständen.',
				), 'ue' => 'Schreib auf, was du dir von einer Astralreise erhoffst und wovor du Angst hast. Genau da liegt dein Anker, und dort musst du durch.' ),
				array( 'id' => 'warum', 't' => 'Warum möchtest du Astralreisen?', 'p' => array(
					'Wer seine Motivation kennt, übt ausdauernder. Es gibt drei Gruppen von Motiven: Abenteuer und Erkundung, Einfluss auf den Alltag und die eigenen Ziele, und spirituelle Tiefe.',
					'Häufige Beweggründe sind Neugier, die Angst vor dem Tod zu überwinden, die Intuition zu stärken, Verstorbene zu treffen, Orte zu sehen oder dem Leben einen Sinn zu geben. Jedes Motiv ist in Ordnung.',
					'Eine ehrliche Antwort hilft bei Hindernissen. Die Angst vor dem Sterbeprozess ist eine häufige Hürde, und auch unangenehme Begegnungen oder wiederkehrende Schlafstarre führen zum Abbruch.',
					'Bleib dran, denn nach längerer Pause klappt es oft zunächst nicht mehr. Regelmäßig üben schlägt gelegentlich ausprobieren.',
				), 'ue' => 'Schreibe deine drei wichtigsten Gründe für Astralreisen auf.' ),
				array( 'id' => 'ebenen', 't' => 'Die Ebenen im Überblick', 'p' => array(
					'In der Praxis wird oft zwischen zwei Erfahrungsräumen unterschieden. Das erste ist die vierte Dimension: der Raum direkt um dich, dein Zimmer, dein Haus, bekannte Orte. Er fühlt sich fast wie die Wirklichkeit an, nur frei beweglich.',
					'Die zweite ist die fünfte Dimension: freiere, oft symbolische Welten, Landschaften, Lichträume, Begegnungen. Hier wirken Gedanken und Gefühle sehr direkt.',
					'Wer anfängt, erlebt meist zuerst nur kurze Schritte des Lösens: Körper wird schwer, es kribbelt, Geräusche klingen anders. Das ist der Weg. Jede Stufe ist ein Ergebnis.',
					'Nimm diese Einteilung als Landkarte. Den Weg gehst du selbst.',
				) ),
				array( 'id' => 'koerper', 't' => 'Die Körper im Überblick', 'p' => array(
					'Du bestehst aus mehreren Körpern auf verschiedenen Frequenzen. Wenn du sie kennst, verstehst du deine Erfahrungen besser.',
					'Der physische Körper ist der Körper im Alltag. Der Astralkörper (auch Geistkörper oder Doppelgänger genannt) hat eine höhere Frequenz, ist leicht und kann Wände durchdringen. Er erscheint wie ein Abbild des Körpers.',
					'Der Mentalkörper ist noch feiner. Er hat keine feste Form, wirkt wie ein Nebel und reicht weiter, bis zu Planeten und darüber hinaus. Darüber steht der ganzheitliche Körper.',
					'Ein praktischer Hinweis: Wenn du dich bewusst gelöst hast und zurück aufs Bett schaust, siehst du deinen Körper, dann bist du im Astralkörper. Ist das Bett leer, nennt man es einen Mentalkörper-Zustand.',
				), 'ue' => 'Achte bei der nächsten Erfahrung darauf, wie du dich wahrnimmst: mit Körperform oder eher als Punkt oder Nebel?' ),
				array( 'id' => 'unterschied', 't' => 'Außerkörperliche Erfahrung oder Klartraum?', 'p' => array(
					'Beide Zustände sind verwandt, fühlen sich aber oft verschieden an. Im Klartraum hast du ein in den Traum eingebundenes Körperbild und weißt, dass dein Geist die Welt erzeugt. Du erlebst ihn meist in Schlafphasen mit vielen Träumen.',
					'Bei einer außerkörperlichen Erfahrung siehst du deinen Körper von außen. Alles wirkt objektiv echt, und oft sind körperliche Begleiter da wie Brausen, Knistern, Vibrationen oder ein Gefühl statischer Aufladung. Die Wirkung hält danach meist länger an. Klarträume kommen aus unserer Erfahrung wesentlich häufiger vor als außerkörperliche Erfahrungen.',
					'Nach einem Austritt prüfe die Wirklichkeit: Liegt dein Körper im Bett? Stimmen Kleidung, Möbel, Fenster, Licht und Tageszeit? Ein fehlendes Bett heißt nicht automatisch, dass du in einer anderen Realität bist.',
					'Prüfe zuerst und erlebe dann. Bei Angst gilt dasselbe wie überall: fühlen, durchgehen, nicht ausweichen. Außerkörperliche Erfahrungen liefern echte Informationen, die du mit der Wirklichkeit abgleichen kannst.',
				) ),
				array( 'id' => 'phasen', 't' => 'Drei Entwicklungsphasen des Astralreisens', 'p' => array(
					'Viele erleben einen Weg in drei Phasen. Phase A: Du bist motiviert und klar, driftest aber leicht ins Träumen ab. Phase B: Du erlebst Symptome wie Vibrationen von selbst, hast aber Angst. Phase C: Du verbindest beides mit wachem Alltagsbewusstsein.',
					'In Phase A sind ein bis zwei Erlebnisse im Monat normal. Ziel können mehrere pro Woche sein. Das braucht oft Jahre. Vergleiche dich nicht mit anderen.',
					'Die größte Bremse sind meist unbewusste Ängste. Wissen allein reicht nicht. Nimm die Angst wahr und lass sie zu, statt sie wegzudrücken. Befrage auch deine Träume nach Hinweisen.',
				) ),
			) ),
			array( 'Austrittstechniken', array(
				array( 'id' => 'techniken', 't' => 'Die 10 effektivsten Austrittstechniken', 'p' => array(
					'Es gibt viele Wege, den Körper zu verlassen. Wähle eine Technik, die dir liegt, und bleib einige Wochen dabei. Übe am besten am Morgen nach dem Aufwachen oder im Mittagsschlaf, wenn du entspannt, aber nicht übermüdet bist.',
				), 'tech' => array(
					array( 'Projektionsmethode', 'Lege dich entspannt hin und stelle dir vor, dein Körper liegt auf dem Bett, während du selbst daneben stehst. Halte das Bild ruhig und warte ab.', 'Nicht gegen das Bild kämpfen. Es kommt von selbst, wenn du locker bleibst.' ),
					array( 'Atemtechnik', 'Atme langsam und tief, spüre den Atem im Körper und verlängere das Ausatmen. Mit jedem Atemzug wird der Körper schwerer.', 'Zähle die Atemzüge, damit der Kopf beschäftigt bleibt.' ),
					array( 'Fahrstuhl', 'Stell dir vor, du bist in einem Fahrstuhl und fährst Stockwerk für Stockwerk nach oben. Bei jedem Stockwerk wirst du leichter.', 'Oben öffnet sich die Tür zu einem Ort deiner Wahl.' ),
					array( 'Dunkle Spots', 'Schau in die Dunkelheit hinter geschlossenen Lidern und beobachte dunkle Flecken oder Muster. Lass sie wachsen, bis sie sich wie ein Tor anfühlen.', 'Mit weichem Blick schauen, nicht anstarren.' ),
					array( '3D-Raum', 'Stell dir deinen Raum als dreidimensionales Bild vor, Zentimeter für Zentimeter. Drehe das Bild in Gedanken, bis es sich real anfühlt.', 'Denk an Details wie Geräusche und Gerüche.' ),
					array( 'Bewegungstäuschung', 'Bewege dich im Geist ganz fein, zum Beispiel einen Finger oder deinen Arm, ohne den Körper zu bewegen. Spüre die Bewegung nur innen.', 'Am Anfang ist die Vorstellung schwach, das ist normal.' ),
					array( 'Seil', 'Stell dir ein Seil über dir vor und ziehe dich daran nach oben, Hand über Hand, im Geist. Der Körper bleibt liegen.', 'Spüre das Seil in den Händen, so klar wie möglich.' ),
					array( 'Schlaftäuschung', 'Verhalte dich so, als würdest du schlafen, mit ruhigem Atem und schwerem Körper, bleibe aber innen wach.', 'Nicht einschlafen, nur so tun. Das ist der Trick.' ),
					array( 'Erdbeben-Technik', 'Stell dir vor, der Raum beginnt leicht zu beben, und lass das Beben von den Füßen in den ganzen Körper wandern. Das Lösen kann dadurch beginnen.', 'Sanft halten. Wenn es zu stark wird, atme tief.' ),
					array( 'Fallen und Schwingen', 'Stell dir vor, du fällst rückwärts in eine tiefe Weite oder schwingst wie auf einer Schaukel hin und her. Das Gefühl erleichtert das Lösen.', 'Vertraue dem Fallen, es trägt dich.' ),
				), 'ue' => 'Wähle eine Technik aus und übe sie diese Woche an drei Tagen jeweils 15 bis 20 Minuten.' ),
				array( 'id' => 'uebergang', 't' => 'Der Übergang: Stufen des Lösens', 'p' => array(
					'Das Lösen geschieht meist in Stufen, nicht auf einmal. Wer sie kennt, bleibt gelassen.',
					'Erstens entspannt der Körper und wird schwer. Zweitens kommen Wärme, Kribbeln oder Vibrationen. Drittens entstehen Bilder und Geräusche. Viertens fühlt sich der Körper plötzlich weit weg an, oder du hast das Gefühl zu schweben.',
					'Wenn Vibrationen auftreten, lass sie einfach durch dich hindurchgehen. Sie zeigen, dass die Energie arbeitet. Wer sich dagegen verspannt, bricht meist ab. Atme weiter, geh hindurch und beobachte.',
					'Manche spüren eine Hitzewelle, andere ein Ziehen oder Fallen. Jede Stufe ist ein Fortschritt, auch wenn du danach nicht „draußen“ bist.',
				), 'ue' => 'Notiere nach der nächsten Übung, welche Stufe du erreicht hast: Schwere, Wärme, Vibrationen, Bilder oder Schweben.' ),
				array( 'id' => 'wach', 't' => 'Wach bleiben, während der Körper einschläft', 'p' => array(
					'Das Kernstück aller Techniken ist das Gleichgewicht: Der Körper schläft ein, der Geist bleibt wach. Zu viel Aufmerksamkeit hält dich ganz wach, zu wenig lässt dich einschlafen.',
					'Hilfreich ist eine leichte, gleichmäßige Beschäftigung des Geistes: Atem zählen, Bilder beobachten, ein Mantra wiederholen. Sie hält dich im Zustand dazwischen.',
					'Übe am besten, wenn du ausgeruht bist, zum Beispiel nach dem Aufwachen oder nach einer kurzen Pause am Nachmittag. Am späten Abend ist das Einschlafen meist stärker.',
					'Wenn du abrutschst, ist das kein Fehler. Fang beim nächsten Mal etwas früher mit der Konzentration an.',
				), 'ue' => 'Zähle heute beim Einschlafen die Atemzüge von eins bis zehn und fang bei zehn wieder von vorn an. Beobachte, wie weit du kommst.' ),
				array( 'id' => 'methoden', 't' => 'Weitere Wege und Hilfen', 'p' => array(
					'Neben den zehn Standardtechniken gibt es weitere Ansätze, die Erfahrene nutzen.',
				), 'tech' => array(
					array( 'Wiederverbindung', 'Erinnere dich an eine frühere Erfahrung und versuche, genau dieses Gefühl wieder zu erzeugen.', 'Setzt eine erste Erfahrung voraus.' ),
					array( 'Spiegelübung', 'Schau dir in die eigenen Augen und frage still: Wer nimmt hier wahr?', 'Ruhig, ohne zu starren.' ),
					array( 'Tür oder Fenster', 'Im Klartraum eine Tür oder ein Fenster als Übergang nutzen und vorher das Ziel festlegen.', 'Ziel klar benennen.' ),
					array( 'Fallübung im Klartraum', 'Steige im Traum auf eine erhöhte Stelle, breite die Arme aus, schließe die Augen und lasse dich nach hinten fallen. Danach schwebst du oft über dem Bett.', 'Nur im Traum. Im Wachzustand nie nachmachen, Verletzungsgefahr.' ),
					array( 'Rücken- oder Seitenlage', 'In Rückenlage löst sich der Astralkörper direkt nach oben. In Seitenlage verlagert er sich zuerst.', 'Beobachte, was bei dir besser klappt.' ),
					array( 'Silben und Mantras', 'In völliger Dunkelheit Silben schnell gedanklich wiederholen, über 41 Tage täglich, oft nachts zwischen 3 und 5 Uhr.', 'Aufwendig.' ),
					array( 'Vorstellung und Ausführung', 'Stelle dir etwa zwei Stunden lang im Bett vor, wie du aufstehst und zur Tür gehst, und führe es danach körperlich aus. Wiederhole das.', 'Eher für Geduldige.' ),
				) ),
				array( 'id' => 'schaukel', 't' => 'Die Schiffschaukel-Technik', 'p' => array(
					'Diese Technik arbeitet nur mit Vorstellungskraft. Du liegst entspannt und stellst dir vor, du sitzt in einer Schiffschaukel wie auf der Kirmes und schaukelst vor und zurück.',
					'Es gibt sechs Varianten, aus drei Blickwinkeln und zwei Richtungen. Die Innenperspektive (du spürst das Schaukeln selbst) ist leicht. Die Außenperspektive (du siehst dich von außen schaukeln) ist ebenfalls leicht. Die Lidperspektive (die Schaukelbewegung in den Lichtfunken hinter den Lidern) ist mittelschwer. Die Richtung ist vor und zurück oder links und rechts.',
					'Probiere alle aus und bleib bei der, die sich am natürlichsten anfühlt. Schwankende Konzentration ist normal. Die Dauer macht es.',
					'Am besten funktioniert sie nach einer Schlafunterbrechung: nach vier bis fünf Stunden aufstehen, etwa 30 Minuten wach bleiben, dann wieder hinlegen. Das verkürzt den Schlaf anfangs, also nicht jede Nacht.',
				), 'ue' => 'Teste die Innenperspektive 15 Minuten und notiere, ob du ein Schaukelgefühl bekommen hast.' ),
				array( 'id' => 'sternenfeld', 't' => 'Die Sternenfeld-Technik', 'p' => array(
					'Diese Technik arbeitet mit dem, was du hinter geschlossenen Lidern siehst. Der Kern: Körper und Umgebung für eine Weile vergessen.',
					'Lege dich bequem hin, die Beine ohne Kontakt, die Arme leicht angewinkelt. Verdunkle den Raum, Ohrstöpsel helfen. Optional spannst du Zehen bis Nacken nacheinander kräftig an und lässt wieder los.',
					'Zähle mit geschlossenen Augen von 100 rückwärts und entspanne bei jeder Zahl einen Körperbereich. Dann lässt du den Körper los, bleibst wach und schaust auf die Dunkelheit hinter den Lidern.',
					'Dort tauchen oft Lichtpunkte auf. Stell dir vor, sie sind ein Sternenfeld und du fliegst in einem Raumschiff hindurch. Möglichst wenig denken. Siehst du keine Punkte, nimm Farbfelder oder Muster und zoome heran.',
					'Dabei kann Angst auftauchen, weil du deinen Körper für einen Moment vergisst. Atme ruhig weiter und schau auf die Sterne, dann zieht sie vorbei.',
				), 'ue' => 'Probiere es zehn Minuten vor dem Einschlafen, ohne Erwartung. Nur schauen.' ),
				array( 'id' => 'portale', 't' => 'Portale und Lichtpunkte', 'p' => array(
					'Viele erleben beim Entspannen helle Punkte, Wirbel oder Lichtkreise hinter den Augen. Manche nennen sie Portale, weil sie sich wie Eingänge in andere Zustände anfühlen.',
					'Für den Einstieg hilft eine Vorübung mit einer Kerze: Schau entspannt in die Flamme, dann schließe die Augen und beobachte das Nachbild. Diesen Punkt kannst du dann mit weichem Blick beobachten, ohne ihn festzuhalten.',
					'Wichtig: Belaste die Augen nicht. Starre nicht, blinzle ruhig und höre auf, wenn die Augen brennen.',
				), 'ue' => 'Schau drei Minuten ruhig in eine Kerzenflamme, schließe dann die Augen und beobachte das Nachbild.' ),
				array( 'id' => 'wechsel', 't' => 'Vom Klartraum in den Astralkörper wechseln', 'p' => array(
					'Der Wechsel vom Klartraum zur Astralreise ist fließend. Viele erleben, dass die Szene plötzlich deutlich realer wird, und der Körper fühlt sich anders an.',
					'Hilfreiche Wege: Im Klartraum die Absicht fassen, „den Astralkörper“ zu spüren, dich zu drehen oder die Augen kurz zu schließen und wieder zu öffnen. Manche nutzen Mantras oder Silben (Bijas), die sie beim Lösen leise wiederholen.',
					'Die Body-Freeze-Technik hilft auch hier: Nach dem Erwachen nicht bewegen und in die Erfahrung zurückkehren. So kann ein Klartraum nahtlos in eine Lösung vom Körper übergehen.',
					'Bleibe gelassen. Wer den Wechsel erzwingen will, wacht meist auf.',
				), 'ue' => 'Nimm dir vor dem Einschlafen vor: Wenn ich im Traum klar werde, spüre ich bewusst meinen Körper und frage mich, wie er sich anfühlt.' ),
				array( 'id' => 'rueckkehr', 't' => 'Rückkehr und Erlebnisse festhalten', 'p' => array(
					'Die Rückkehr ist so wichtig wie der Austritt. Wenn du zurück willst, denke fest an deinen Körper und bewege Finger und Zehen. Atme tief, und öffne die Augen.',
					'Bewege dich danach möglichst wenig, halte den Zustand noch einen Moment und gehe das Erlebte durch. Wie bei Träumen verblasst die Erinnerung schnell.',
					'Lege darum schon vor dem Einschlafen ein Aufnahmegerät oder Notizbuch griffbereit. Sprich oder schreib sofort auf, was du gesehen, gespürt und gedacht hast, auch bruchstückhaft. Schlüsselwörter helfen: Ort, Person, Gefühl, Farbe. Später schreibst du es ausführlich auf.',
					'Trage Datum, Technik und Dauer mit ein. So erkennst du nach Wochen, was dir wirklich hilft.',
					'Opfere dafür keinen Schlaf. Mit zwei Stunden Nachtruhe über längere Zeit kommst du nicht weit.',
					'Nimm dir Zeit, wieder anzukommen. Trink etwas, bewege dich, iss eine Kleinigkeit. Das erdet.',
				) ),
			) ),
			array( 'Vorbereitung', array(
				array( 'id' => 'vorbereitung', 't' => 'Vorbereitung: Schlaf, Rhythmus und die WBTB-Methode', 'p' => array(
					'Der Austritt gelingt leichter, wenn der Körper ausgeruht und der Geist wach ist. Stress und Erschöpfung erschweren das Verlassen des Körpers, und wenn die Energie abfällt, wirst du zurück in den Körper gezogen.',
					'Hilfreich sind ein kurzer Mittagsschlaf von 30 bis 45 Minuten und eine tiefe Entspannung vor dem Üben, zum Beispiel mit ruhiger Musik oder binauralen Tönen. Leichte Kost ohne viel Mehl und Zucker am Abend tut vielen gut.',
					'Am wirksamsten ist die Schlafunterbrechung, genannt WBTB (Wake Back To Bed, zurück ins Bett). Du schläfst früh ein, stehst nach vier bis fünf Stunden auf, bleibst etwa 30 Minuten wach und gehst dann wieder ins Bett. Ein Beispiel: schlafen um 23 Uhr, aufstehen gegen 3:30 Uhr, gegen 4 Uhr zurück ins Bett. Ein sanfter Wecker ist besser als ein lauter.',
					'Nach ungefähr 30 Minuten können leichte Vibrationen auftreten. Dann bleib still liegen. Meide große Bewegungen, und bei Instabilität beobachte nur, statt einzugreifen. Schmerz holt dich zurück, dann warte kurz und beginne neu. Notiere Schlüsselwörter zu den Szenen.',
					'Probiere es nicht an Tagen mit Fahrten oder wichtigen Terminen, nicht mehrere Nächte hintereinander, und lass es, wenn du gerade schlecht schläfst. Sorge für einen sicheren Schlafplatz: Bei Bewegungen im Halbschlaf kann man aus dem Bett fallen. Ein Kissen oder eine Matratze daneben hilft.',
				), 'ue' => 'Probiere diese Woche zweimal einen kurzen Mittagsschlaf mit einer Technik aus der Lektion „Die 10 effektivsten Austrittstechniken“.' ),
				array( 'id' => 'energie', 't' => 'Psychische Energie sammeln', 'p' => array(
					'Aus unserer Erfahrung sammelt ungebrochene Konzentration Energie an. Sie entlädt sich schubweise und erleichtert Ziele wie eine Austrittserfahrung.',
					'Lege ein Ziel fest. Bleib dann länger still und konzentriert sitzen oder liegen, die Haltung ist zweitrangig. Wille, Geduld und Entschlossenheit zählen mehr als die Technik.',
					'Hilfreich ist auch der Lebensstil: ausreichend Schlaf, wenig Alkohol, weniger belastende Kontakte.',
					'Die Dissoziation ist die Mastertechnik dafür. Mehr dazu im Bereich Spirituelle Dissoziation.',
				) ),
				array( 'id' => 'kristalle', 't' => 'Hilfsmittel: Kristalle, Töne und Mind-Machines', 'p' => array(
					'Kristalle können dich beim Üben begleiten. Überliefert ist zum Beispiel: blauer Kalzit zur Entspannung, Amethyst zur Körperentspannung und Loslösung, Iolith zur Erinnerung, schwarzer Turmalin zum Schutz.',
					'Platziert werden sie nahe am Bett, auf der Stirn oder hinter dem Kopf. Teste selbst, welche Stelle dir gefällt. Wenn dich ein Stein beruhigt, nutze ihn. Wenn etwas stört, lass es weg.',
					'Eine Mind-Machine ist ein Gerät mit Brille und Kopfhörer, das über Licht- und Tonfolgen Zustände wie Entspannung, Meditation oder Traumbilder fördert.',
					'Ablauf: Programm wählen, bequem liegen, die Sitzung laufen lassen. Nach wenigen Minuten wird es ruhiger, nach etwa zehn Minuten tiefer. Die Lichtmuster siehst du hinter den Lidern.',
					'Binaurale Töne helfen manchen mehr als reine Musik. Auch Entspannungsmusik, ein dunkles Zimmer und ein fester Ablauf sind ein Ritual, das dem Geist Sicherheit gibt.',
				) ),
			) ),
			array( 'Angst und Hindernisse', array(
				array( 'id' => 'blockaden', 't' => 'Blockaden lösen', 'p' => array(
					'Wenn nichts passiert, stecken fast immer Anspannung, Angst oder zu hohe Erwartung dahinter.',
					'Angst vor dem Loslassen ist die häufigste Blockade. Es ist die Angst deines Egos vor dem Kontrollverlust, deine Urangst. Benenne sie, fühl sie ganz und geh hindurch, dann löst sich die Blockade.',
					'Auch Alkohol, Müdigkeit, Stress und schwerer Magen blockieren. Ein klarer Kopf und ein leichter Körper sind die beste Vorbereitung.',
					'Wenn eine Technik nicht greift, wechsle nicht ständig, sondern gib ihr Zeit. Manche brauchen Wochen, bis sich der Körper umstellt. Mach Pausen, wenn du frustriert bist.',
				), 'ue' => 'Frag dich ehrlich: Was hält mich zurück, Angst, Müdigkeit oder Druck? Schreib es auf und geh der Angst entgegen.' ),
				array( 'id' => 'starre', 't' => 'Schlafstarre, Angst und der schwarze Mann', 'p' => array(
					'Wenn der Körper schläft, aber du wach bist, kann sich das wie Lähmung anfühlen. Das nennt man Schlafstarre oder Schlafparalyse, ein bekannter Zustand zwischen Schlaf und Wachsein. Der Körper ist im Traum-Modus, der Geist ist schon wach. Das ist genau die Tür, durch die du willst.',
					'Manchmal tauchen dabei Geräusche oder Gestalten auf. Viele spüren eine dunkle Gestalt im Raum oder auf dem Körper, den „schwarzen Mann“, dazu Druck auf der Brust und Angst. Das ist der Halbschlaf, in dem sich die Wahrnehmung öffnet.',
					'Der beste Umgang: nicht dagegen anspannen, ruhig atmen und die Angst, die dabei hochkommt, fühlen und durchgehen. Dann ist die Starre dein Einstieg, und du lässt dich in die Erfahrung hineinfallen.',
					'Bewerte das Erlebnis nicht vorschnell als Angriff. Oft begegnest du darin einem eigenen Anteil, manchmal einem Wesen. In beiden Fällen gilt: Bleib ruhig, atme und sag klar Nein, wenn du es nicht möchtest.',
					'Möchtest du die Starre lösen, bewege zuerst eine Zehe oder einen Finger, dann einen Arm. Halte die Augen offen und setz dich auf. Rechne mit einem falschen Erwachen, du wachst dann einfach noch einmal auf. Ein kleines Licht oder ein Lichtspalt vermittelt Sicherheit.',
				) ),
				array( 'id' => 'silberschnur', 't' => 'Silberschnur und plötzliches Aufwecken', 'p' => array(
					'Die Silberschnur ist die Verbindung zwischen deinem Astralkörper und deinem physischen Körper. Viele sehen sie nicht, sondern spüren einen Zug am Hinterkopf, der sie zurückholt.',
					'Sorge dich nicht, dass die Schnur reißen könnte oder du nicht zurückfindest. Aus unserer Erfahrung kommst du immer zurück. Wer aus der Erfahrung gerissen wird, erlebt meist einfach einen Schreck.',
					'Sorge vorher dafür, dass du nicht gestört wirst: Telefon aus, Tür zu, Mitbewohner informieren. Vermeide es, selbst experimentell etwas zu durchtrennen.',
					'Die eigentliche Hürde ist oft das Erinnern, nicht das Erleben. Trainiere deshalb deine Traumerinnerung.',
				) ),
				array( 'id' => 'schwierigkeiten', 't' => 'Typische Schwierigkeiten und Kniffe', 'p' => array(
					'Im Dunkeln sieht man nichts, sagt ein altes Glaubensmuster, und es wirkt auch außerhalb des Körpers. Lass ein kleines Licht an oder sprich laut die Absicht zu sehen.',
					'Willst du in der Nähe deines Körpers bleiben, nimm Einladungen in fremde Umgebungen wie Strand oder Palmen nicht an. Denk draußen nicht an den Körper, sonst wachst du auf.',
					'Kannst du Gegenstände bewegen, ist es meist ein Klartraum. Der Wechsel kommt oft plötzlich, etwa aus Angst, etwas falsch zu machen. Der Klartraum ist leichter zu lernen und eine gute Vorstufe.',
					'Wenn du glaubst, aufgewacht zu sein, aber etwas nicht stimmt, bist du vielleicht in einem falschen Erwachen. Mach einen Reality Check. Mehr dazu steht im Bereich Träume in der Lektion „Falsches Erwachen und Tarnungsträume“.',
					'Regelmäßig üben ist wichtiger als die perfekte Technik.',
				) ),
				array( 'id' => 'waende', 't' => 'Warum du nicht durch Wände gehst', 'p' => array(
					'Viele erleben, dass sie im Astralkörper nicht durch Wände kommen oder unter Wasser Angst bekommen. Der Grund sind Alltagsüberzeugungen, die im Astralkörper nachwirken: Eine Wand ist fest, im Wasser muss man atmen.',
					'Das Vorgehen: erstens den Geist leeren, zweitens bewusst machen, dass du im Astralkörper bist, drittens eine klare Bestätigung formulieren („Ich bin in meinem Astralkörper und kann durch Wände gehen“) und viertens es erneut versuchen.',
					'Hilfreich ist, die Situation wiederholt zu erleben, bis keine Panik mehr aufkommt. Ein panisches Aufwachen im Bett ist nicht gefährlich, nur ärgerlich.',
					'Geh in kleinen Schritten vor. Erst Türen, dann dünne Wände, dann dicke.',
				), 'ue' => 'Formuliere deinen Bestätigungssatz und sprich ihn vor dem Einschlafen.' ),
				array( 'id' => 'schutz', 't' => 'Wesen, Schatten und Schutz', 'p' => array(
					'Viele Reisende begegnen Wesen. Manche sind freundlich, manche unheimlich. Eine praktische Grundregel: Du entscheidest, ob du bleibst.',
					'Bei unangenehmen Begegnungen ruhig atmen, den Fokus wechseln oder in den Körper zurückkehren. Frage direkt nach der Absicht, wenn du dich sicher fühlst. Manche Schattenfiguren erscheinen nur auf Ruf.',
					'Als Schutz helfen Rituale: ein Schutzkreis, Weihrauch, eine klare Absicht („Nur Gutes darf zu mir“). Sie geben Sicherheit und Gelassenheit. Mach, was dir guttut.',
					'Viele Gestalten im Halbschlaf sind Bilder deiner eigenen Ängste. Schau sie ruhig an, dann verlieren sie ihre Macht.',
				) ),
				array( 'id' => 'untere', 't' => 'Die unteren Astralebenen: warum Anfänger sie meiden sollten', 'p' => array(
					'Die Astralebenen ordnen sich nach dem Gefühl und den Gedanken ihrer Bewohner. Die unteren Ebenen sind dunkel, bedrückend und manchmal gewalttätig.',
					'Wenn du am Anfang stehst, raten wir dir deutlich davon ab, dort hinzureisen. Die Szenen wirken lange nach. Die Bewohner halten sich oft für physisch, manche wissen nicht, dass sie verstorben sind, und manche Wesen dort ziehen Energie ab.',
					'Wenn du unbeabsichtigt dort landest: Bleib ruhig, denke fest an deinen Körper, bewege Finger und Zehen und kehre zurück. Du musst nichts bewältigen.',
				) ),
			) ),
			array( 'Welten, Wesen und Ziele', array(
				array( 'id' => 'andere', 't' => 'Orte und Menschen gezielt besuchen', 'p' => array(
					'Wenn du außerhalb deines Körpers bist, kannst du ein Ziel anpeilen. Bei Orten hilft ein klares Bild. Bei Personen genügt der Name oft nicht, denn er führt leicht zur falschen Person.',
					'Besser ist die emotionale Signatur: das ganze Wesen eines Menschen mit Charakter, Mimik, Bewegung und Sprache. Halte sie im Geist, setz die Absicht, die Person zu sehen, und lass dich vom Gefühl leiten.',
					'Erwarte nicht, dass dich jemand sieht. Der Astralkörper ist für physische Menschen meist nicht wahrnehmbar. Deine Kleidung kannst du bei voller Bewusstheit meist wählen. Bei unbewusster Projektion erscheinst du oft in der Kleidung des schlafenden Körpers.',
					'Prüfe, was du siehst, mit der Wirklichkeit. Frage die Person am nächsten Tag zum Beispiel nach ihrer Kleidung oder Umgebung. Dann trennst du Eindruck von Tatsache. Logikbrüche wie verschwundene Schäden zeigen, dass es auch eine Traumprojektion sein kann.',
					'Im Klartraum kannst du Gefühle und Gedanken anderer unmittelbar wahrnehmen. Diese Empathie lässt sich mit Zeit besser steuern. Intensive Reize können im Alltag belasten, darum Pausen einplanen.',
					'Hole dir immer das Einverständnis, bevor du jemanden „herausziehst“ oder in Erfahrungen einbeziehst. Angst oder Verwirrung beim anderen sind ein Grund abzubrechen.',
				), 'ue' => 'Wähle einen Ort, den du kennst, halte ihn klar im Geist und notiere danach deine Eindrücke. Für Fortgeschrittene: Bitte eine vertraute Person, sich am Morgen etwas Konkretes zu notieren, und vergleicht am Abend.' ),
				array( 'id' => 'planeten', 't' => 'Planeten und andere Welten besuchen', 'p' => array(
					'Du kannst zu Planeten, Sternen oder fremden Welten reisen, manchmal in Raumschiffen, manchmal einfach durch Wollen.',
					'Der Weg ist meist: lösen, ein klares Ziel setzen (zum Beispiel „Mond“ oder „ein bewohnter Planet“) und die Aufmerksamkeit darauf lenken. Der Astralkörper bleibt dabei meist in Erdnähe, für weite Reisen ist der Mentalkörper zuständig.',
					'Die Welten wirken oft symbolisch. Wertvoll ist, was du dort erlebst, siehst, fühlst und lernst.',
					'Halte ein Reisetagebuch mit Datum, Ziel, Farben, Wesen und Gefühlen. Nach Wochen erkennst du Muster.',
				), 'ue' => 'Entscheide dich für ein Ziel und notiere nach der nächsten Übung, was du wahrgenommen hast, auch wenn es nur Farben waren.' ),
				array( 'id' => 'orte', 't' => 'Geheime Orte und Bibliotheken aufsuchen', 'p' => array(
					'Ein beliebtes Ziel sind verborgene Orte: Bibliotheken, Archive, Tempel, unterirdische Anlagen. Oft sind es riesige Büchersammlungen, in denen du zuerst nur die Buchrücken siehst.',
					'Wie es geht: Lösen, ein klares Ziel formulieren („Ich möchte die Bibliothek des Wissens sehen“) und dem inneren Zug folgen. Wenn du nichts siehst, öffne bewusst die astralen Augen, so wie du die körperlichen öffnest.',
					'Hindernisse gehören dazu. Manchmal findest du eine Tür nicht oder kommst nicht weiter. Dann hilft es, wiederzukommen, eine andere Perspektive zu wählen oder dich von einer Gestalt führen zu lassen.',
					'Bleib respektvoll, nimm nichts mit Gewalt und verlasse einen Ort, an dem du dich unwohl fühlst.',
				), 'ue' => 'Notiere ein Ziel („Bibliothek“) und bitte vor dem Einschlafen, dorthin geführt zu werden. Halte am Morgen jedes Detail fest.' ),
				array( 'id' => 'fuehrer', 't' => 'Geistführer treffen', 'p' => array(
					'Jeder Mensch hat einen Geistführer, eine lenkende Instanz, die ihn begleitet. Er zeigt sich als weise Gestalt, als Licht oder als Stimme.',
					'Zum Treffen brauchst du Ruhe und eine klare Absicht: „Ich möchte meinem Geistführer begegnen.“ Dann beobachte, was kommt. Oft erscheint zuerst ein Gefühl von Geborgenheit.',
					'Prüfe, was dir begegnet. Ein guter Führer gibt dir Ruhe und Klarheit, drängt nicht und fordert nichts. Wirkt etwas bedrohlich, fordernd oder schmeichelnd, verabschiede dich klar und geh weiter oder stell dich dem, was dir begegnet.',
					'Frage nach dem Namen und der Aufgabe, aber nimm Antworten nicht als Befehle. Du triffst deine Entscheidungen selbst.',
				), 'ue' => 'Bitte vor dem Einschlafen innerlich um eine Begegnung mit deinem Geistführer. Notiere am Morgen, was du gespürt oder gesehen hast.' ),
				array( 'id' => 'retrieving', 't' => 'Verstorbenen helfen (Retrieving)', 'p' => array(
					'Beim Retrieving begleitet man Verstorbene, die nach ihrem Tod verwirrt sind und nicht weiterfinden. Das ist eine der tiefsten Aufgaben, die dir auf Astralreisen begegnen können.',
					'Typischer Ablauf: Du triffst eine Gestalt, spürst ihre Ausstrahlung („Kennung“) und fragst, ob sie weiß, was passiert ist. Viele ahnen es nicht. Du erklärst ruhig, dass der physische Körper gestorben ist, und hilfst, zu ihrem Führer oder einem sicheren Ort zu finden.',
					'Wichtig ist: Zögern vermeiden, ruhig und liebevoll bleiben und im Zweifel Fachleute des Jenseits, also Führer, vermitteln lassen. Du musst nichts „retten“.',
					'Dieses Thema ist für Erfahrene, die fest in sich stehen, denn es kann dich berühren. Du bist keinem Verstorbenen etwas schuldig. Wenn du selbst gerade trauerst, lass dir Zeit und fang später damit an.',
				), 'ue' => 'Lies diese Lektion in Ruhe und entscheide für dich, ob dieses Thema etwas für dich ist. Du musst nichts üben.' ),
				array( 'id' => 'zeiten', 't' => 'Zeitreisen und frühere Inkarnationen', 'p' => array(
					'Der Astralkörper kann auch in der Zeit reisen: in die Vergangenheit, in frühere Leben (Inkarnationen) oder in mögliche Zukünfte.',
					'Der einfachste Weg ist eine Absicht: „Ich möchte ein früheres Leben sehen, das für mich jetzt wichtig ist.“ Oft kommt ein Bild, ein Gefühl oder eine Szene, zum Beispiel ein Ort, eine Kleidung, ein Name.',
					'Vieles zeigt sich symbolisch. Die beste Frage dazu ist: „Was sagt mir das über mein Leben jetzt?“',
					'Schreibe alles auf. Wenn eine Szene belastend ist, bleib beobachtend, atme, fühl es durch und schau, was sich dahinter zeigt.',
				), 'ue' => 'Stelle dir vor dem Einschlafen die Frage, welches Muster aus deiner Vergangenheit dich jetzt beschäftigt, und notiere, was auftaucht.' ),
				array( 'id' => 'teleport', 't' => 'Teleportation', 'p' => array(
					'Teleportation bedeutet, ohne den Weg dazwischen an einem anderen Ort zu erscheinen.',
					'Du übst sie, indem du dir das Ziel klar vorstellst und innerlich „Ich bin dort“ sagst. Eine Tür, ein Spiegel oder das Schließen der Augen helfen als Übergang.',
					'Für uns ist Teleportation eine „vergessene Fähigkeit“, die jeder in sich trägt. Sie zu üben schult Vorstellung und Vertrauen.',
					'Beginne mit nahen Zielen, zum Beispiel einem anderen Zimmer. Fernere Ziele folgen mit Übung.',
				), 'ue' => 'Teleportiere dich im nächsten Klartraum oder in der Astralübung in einen anderen Raum deines Hauses und beschreibe danach, was du gespürt hast.' ),
			) ),
			array( 'Hintergrund', array(
				array( 'id' => 'gesetze', 't' => 'Gesetze der Astralwelt', 'p' => array(
					'Aus unserer Erfahrung wirkt die Astralwelt wie eine Projektion der eigenen Psyche: Wie innen, so außen.',
					'Zu den Grundsätzen zählen: Gleiches zieht Gleiches an, die Wahrnehmung wird mitgestaltet, und der freie Wille gilt. Wer ängstlich ist, trifft eher auf Bedrohliches. Wer gelassen ist, erlebt anderes.',
					'Lerne diese Gesetze durch eigenes Beobachten kennen, vor allem in deinen Träumen.',
				) ),
				array( 'id' => 'erscheinung', 't' => 'Wie siehst du astral aus?', 'p' => array(
					'Dein astrales Aussehen folgt oft deiner Gewohnheit: Kleidung, Selbstbild und wie zufrieden du mit deinem Körper bist. Es lässt sich bewusst gestalten.',
					'Achte beim nächsten Mal darauf, wie du aussiehst, und frage dich, woher das kommt. Erkenne Einflüsse, klär Konflikte mit deinem physischen Körper und verändere gezielt.',
					'Der Astralkörper wirkt oft körperähnlich und schwer. Feinere Körper wie Mentalkörper oder Aura sind formbarer.',
					'Je freundlicher du deinem physischen Körper begegnest, desto freier wird auch deine astrale Gestalt.',
				) ),
				array( 'id' => 'forschung', 't' => 'Sind Astralreisen echt? Forschung, Nahtod und Narkose', 'p' => array(
					'Aus unserer Erfahrung ja: Wer eine Astralreise erlebt hat, hält sie für die klarste Erfahrung seines Lebens. Erfahrungsberichte aus allen Kulturen beschreiben dasselbe.',
					'Außerkörperliche Erfahrungen gibt es auch ohne Übung: bei Müdigkeit, in Klarträumen, in extremen Zuständen.',
					'Die Forschung hat sich dafür interessiert. Das Monroe Institute entwickelte das Programm „Gateway“. Dazu gibt es einen Bericht der US-Armee von 1983, geschrieben von Oberstleutnant Wayne McDonnell. Seit 2003 ist er freigegeben und auf der Website der CIA zu lesen.',
					'Auch bei Nahtoderfahrungen und unter Narkose haben Menschen ihren Körper von außen gesehen. Für uns zeigt das: Bewusstsein ist nicht an den Körper gebunden.',
					'Wir empfehlen: Prüfe selbst, statt auf Beweise zu warten. Das Hauptrisiko ist die Angst vor dir selbst, nicht etwas Äußeres.',
				) ),
			) ),
		),
	);
}
