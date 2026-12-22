<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
/**
 * Astralreisen mit Luna (1.714.0, Etappe 1). Liegt unter der Kachel Astralreisen im Mentor Portal, nach dem Vorbild von Klartraum mit Luna.
 * Lehrplan in 8 Klassen (Lektionen, Trainings mit Check-in, Reisen live, Auswertungen), Gespräch mit Luna, geführte Reise live, Reiseprotokoll.
 * Seit 1.731.0 offen für alle, die das Mentor Portal gekauft haben. Wissen: Academy Astralreisen, klassische Methoden (Monroe, Bruce, Muldoon, Fox, Dalí) und eigene Wege (Dissoziation).
 */
function mxas_ok() { return is_user_logged_in() && ! ( function_exists( 'mxp_bald' ) && mxp_bald( 'astral' ) ) && ( current_user_can( 'manage_options' ) || ( function_exists( 'mxp_ok' ) && mxp_ok() ) ); } // seit 1.731.0: offen für alle mit Mentor Portal
function mxas_klassen_basis() {
	$L = function ( $t, $x ) { return array( 'lektion', $t, $x, 0 ); };
	$T = function ( $t, $x, $d ) { return array( 'training', $t, $x, $d ); };
	$R = function ( $t, $x, $ziel, $tech ) { return array( 'reise', $t, $x, 0, $ziel, $tech ); };
	$A = function ( $t ) { return array( 'auswertung', $t, 'Gemeinsam schaut ihr auf deine Check-ins: Was hat bei dir am weitesten getragen, was gar nicht, und warum? Daraus wählst du, was du mitnimmst.', 0 ); };
	return array(
		'k0' => array( 'Klasse 0: Start und Sicherheit', 'Wissen, wo du stehst, was dich bremst und wie du jederzeit sicher zurückkommst.', array(
			'd0' => $L( 'So funktioniert deine Schule', 'Luna erklärt dir, wie die Schule aufgebaut ist (Klassen, Lektionen, Trainings mit Check-in, Reisen live mit Luna) und beantwortet deine Fragen.' ),
			'd1' => $L( 'Dein Startpunkt', 'Luna fragt, wo du stehst: Hattest du schon einmal einen Austritt, Schweben, Vibrationen, Schlafstarre oder Klarträume? Wie lange schon, was hat funktioniert, wo hakt es? Daraus entsteht dein persönlicher Weg.' ),
			'd2' => $L( 'Körper, Schlaf und Rhythmus', 'Schlafzeiten, Aufwachen, Abendlicht, Koffein, spätes Essen, Bewegung, Stress, Zyklus. Ziel: herausfinden, wann dein Körper locker und dein Geist wach genug für das Lösen ist (oft morgens nach dem Aufwachen oder im Mittagsschlaf).' ),
			'd3' => $L( 'Angst und Blockaden', 'Angst vor Kontrollverlust, vor dem Loslassen, vor Schlafstarre oder vor dem, was dort sein könnte, Erwartungsdruck, Ungeduld. Ziel: dein persönliches Bremsen-Profil und ein ruhiger Umgang damit.' ),
			'd4' => $T( 'Dein Rückkehr-Anker', 'Du entwickelst einen persönlichen Anker aus einem Wort, einer kleinen Geste und einem Körpergefühl (zum Beispiel Hand aufs Herz, Wort „zurück“, Füße spüren). Übe ihn tagsüber mehrmals und beim Einschlafen. Jede Reise beginnt und endet mit ihm. Worauf achten: Er muss sich in einer Sekunde abrufen lassen.', 3 ),
		) ),
		'k1' => array( 'Klasse 1: Grundlagen', 'Verstehen, was eine Astralreise ist, wie das Lösen abläuft und was dich dabei erwartet.', array(
			'g1' => $L( 'Was ist eine Astralreise?', 'Luna vertieft: Austritt, Schweben, Reisen. Wie Kulturen und Forschung das beschreiben, was du als Erfahrung ernst nehmen kannst, und was dich im Alltag stabil hält.' ),
			'g2' => $L( 'Hypnagogie, Schlafstarre und Vibrationen', 'Luna erklärt die Schwelle zwischen Wachen und Schlaf: Bilder, Geräusche, Kribbeln, Vibrationen, Schlafstarre. Was sie sind, warum sie ungefährlich sind und wie du sie als Einstieg nutzt statt als Hindernis.' ),
			'g3' => $L( 'Die Ebenen: Nahbereich und Lichtwelten', 'Der Nahbereich (dein Zimmer, bekannte Orte, fühlt sich fast wie die Wirklichkeit an) und die freieren Welten (Licht, Symbole, Begegnungen), in denen Gedanken und Gefühle direkt wirken. Eine Landkarte, keine Wahrheit.' ),
			'g4' => $L( 'Die Stufen des Lösens', 'Körper wird schwer, Wärme, Kribbeln, Vibrationen, Körper weit weg, Teilaustritt, voller Austritt, Reise. Jede Stufe ist ein Ergebnis. Du lernst, deine Stufe nach jedem Üben zu benennen.' ),
			'g5' => $L( 'Das Reiseprotokoll', 'Wie du direkt nach dem Üben notierst, was du gespürt und gesehen hast, damit Muster sichtbar werden. Erinnerung verblasst wie bei Träumen in Sekunden.' ),
		) ),
		'k2' => array( 'Klasse 2: Entspannung und Körper loslassen', 'Der Körper lernt, tief loszulassen, ohne dass dein Geist einschläft.', array(
			'r1' => $T( 'Progressive Entspannung', 'Liege bequem. Spanne nacheinander Füße, Waden, Oberschenkel, Gesäß, Bauch, Hände, Arme, Schultern, Gesicht je 5 Sekunden an und lass dann ganz los. Spür den Unterschied. Worauf achten: Beim Loslassen bewusst „fallen lassen“.', 3 ),
			'r2' => $T( 'Atem verlängern', 'Atme 4 Sekunden ein und 6 Sekunden aus, 5 Minuten lang, ohne zu pressen. Das längere Ausatmen beruhigt das Nervensystem und macht den Körper schwer.', 3 ),
			'r3' => $T( 'Schwere und Wärme', 'Sag dir langsam: „Mein rechter Arm ist schwer und warm“, dann linker Arm, Beine, Rumpf. Stell es dir nicht nur vor, lass es geschehen. Ziel: ein spürbares Schweregefühl in allen Gliedern.', 3 ),
			'r4' => $T( 'Der 20-Minuten-Körperscan', 'Wandere mit der Aufmerksamkeit vom Scheitel bis zu den Zehen und zurück, je Körperteil ein paar Atemzüge. Nicht entspannen wollen, nur wahrnehmen. Wenn du abdriftest, kehre sanft zur letzten Stelle zurück.', 3 ),
			'r5' => $T( 'Tägliche Achtsamkeit', 'Täglich 3 bis 5 Minuten nur wahrnehmen: Atem, Körper, Geräusche. Das trainiert die Wachheit, die später im Grenzzustand gebraucht wird. Behalte sie auch nach dem Kurs bei.', 7 ),
			'r6' => $T( 'Hypnagoge Bilder beobachten', 'Liege mit geschlossenen Augen und schau auf die Dunkelheit hinter den Lidern. Beobachte Punkte, Muster, Farben oder Bilder, die von selbst auftauchen, ohne einzugreifen. Das ist der Rohstoff der Schwelle.', 3 ),
		) ),
		'k3' => array( 'Klasse 3: Wachheit und Gedankenstille', 'Der Geist bleibt wach, während der Körper einschläft. Das ist das Kernstück aller Techniken.', array(
			'w1' => $L( 'Geist wach, Körper schlafend', 'Das Gleichgewicht: zu viel Aufmerksamkeit hält dich ganz wach, zu wenig lässt dich einschlafen. Wie du mit leichter Beschäftigung des Geistes in der Mitte bleibst.' ),
			'w2' => $T( 'Atemzählen', 'Zähle beim Einschlafen die Atemzüge von eins bis zehn und beginne dann wieder bei eins. Verzählst du dich, beginne neu. Ziel: möglichst lange wach bleiben, während der Körper schwer wird.', 3 ),
			'w3' => $T( 'Gedankenstille: die reine Zeit', 'Sitz oder liege still und denke kein einziges Wort und kein inneres Bild. Taucht eines auf, beginnt die Uhr von vorn. Eine bis drei Minuten reine Zeit sind ein großer Erfolg und der stärkste Hebel für den Austritt. Wer auch den Kurs Dissoziation mit Cognitus geht, ergänzt beides.', 5 ),
			'w4' => $T( 'Dissoziatives Blinzeln', 'Augen schließen, Hände gefaltet auf der Brust. Drei Minuten jeden Gedanken sofort wegblinzeln, dann drei Minuten nichts tun und der Ruhe nachspüren, im Wechsel, etwa 20 Minuten. Das trainiert, den Gedankenfluss zu unterbrechen.', 3 ),
			'w5' => $T( 'Lichtpunkt-Fixierung', 'In einem dunklen Raum ein kleines Licht in einigen Metern Entfernung fixieren, ohne zu denken, ohne nachzufixieren und mit möglichst wenig Blinzeln. Stell dir vor, das Licht wird nach innen gezogen. Es entsteht oft eine Glocke, die den Alltag dämpft. Augen nicht überanstrengen.', 3 ),
			'w6' => $T( 'Dunkle Spots', 'Schau mit weichem Blick in die Dunkelheit hinter den Lidern und beobachte dunklere Flecken. Lass sie wachsen, bis sie sich wie ein Tor anfühlen, ohne zu starren.', 3 ),
			'w7' => $A( 'Auswertung: Deine besten Wachheits-Methoden' ),
		) ),
		'k4' => array( 'Klasse 4: Energie und Vibration', 'Die Vibration ist das Zeichen, dass das Lösen beginnt. Du lernst, sie auszulösen und ruhig durchzulassen.', array(
			'v1' => $L( 'Was die Vibration ist', 'Ein Summen oder Wellen durch den ganzen Körper vor dem Austritt: wie sie entsteht, wie sie sich anfühlt, warum Verspannen sie abbricht und Durchlassen sie trägt.' ),
			'v2' => $T( 'Energieball im Bauch', 'Spür im Bauch einen warmen Ball. Lass ihn mit jedem Atemzug größer werden, kreisen und durch den ganzen Körper strahlen. Nicht vorstellen müssen, sondern fühlen, was da schon ist.', 3 ),
			'v3' => $T( 'Atem-Wellen', 'Stell dir vor, mit dem Einatmen steigt eine Welle von den Füßen zum Kopf, mit dem Ausatmen fließt sie zurück. Lass die Wellen schneller und stärker werden, bis es im Körper kribbelt oder pulsiert.', 3 ),
			'v4' => $T( 'Inneres Summen (Resonanz)', 'Summe innerlich (ohne Laut) einen tiefen Ton, spür, wie er den ganzen Körper zum Mitschwingen bringt, und verstärke das Mitschwingen. Das ist eine Variante der Resonanz-Abstimmung aus der Monroe-Tradition.', 3 ),
			'v5' => $T( 'Erdbeben und Schaukel', 'Lass in der Vorstellung den Raum sanft beben, vom Boden durch deine Füße in den Körper. Oder schwinge innerlich wie auf einer Schaukel hin und her, immer weiter. Beides erleichtert das Lösen. Sanft halten.', 3 ),
			'v6' => $T( 'Vibration halten und durchlassen', 'Wenn die Vibration auftritt (aus einer der Übungen oder von selbst): nicht verspannen, nicht freuen, nicht erschrecken. Atme ruhig weiter und beobachte, wie sie sich ausbreitet. Notiere, wie lange du sie halten konntest.', 3 ),
			'v8' => $T( 'Nada: der innere Klang', 'Lausche in der Stille dem hohen, feinen Ton in deinem Inneren und folge ihm, bis er alles ausfüllt. Koppelst du ihn täglich mit der Astral-Frequenz, wird er zum Anker für den Zustand. Notiere, ob der Ton stärker wurde. Unter Nacht und Üben findest du die Übung mit Stimme.', 5 ),
			'v7' => $A( 'Auswertung: Deine besten Vibrations-Auslöser' ),
		) ),
		'k5' => array( 'Klasse 5: Austrittstechniken', 'Viele Techniken einzeln testen und deine zwei finden, die wirklich tragen.', array(
			'a1' => $L( 'Wie du Techniken testest', 'Eine Technik, mehrere Tage, immer nach demselben Ablauf: Entspannen, wach bleiben, Technik, Stufe notieren. Nicht ständig wechseln, nicht erzwingen: Die Technik ist nur der Träger, das Lösen geschieht von allein.' ),
			'a2' => $T( 'Das Seil', 'Stell dir ein Seil vor, das über dir hängt. Greife es im Geist und ziehe dich Hand über Hand daran nach oben, so klar wie möglich spürbar. Der Körper bleibt liegen. Nicht zu fest zerren, ziehen lassen.', 3 ),
			'a3' => $T( 'Roll-out', 'In der Vibration oder tiefen Schwere: roll dich im Geist langsam zur Seite aus dem Körper, wie aus einer Matratze, und lande neben dem Bett.', 3 ),
			'a4' => $T( 'Lift-out', 'Spür, wie dein Astralkörper leichter wird als der Körper und senkrecht nach oben aus ihm herausschwebt, wie ein Ballon. Kein Ziehen, nur wachsende Leichtigkeit.', 3 ),
			'a5' => $T( 'Fahrstuhl', 'Stell dir einen Fahrstuhl vor, der Stockwerk für Stockwerk nach oben fährt. Mit jedem Stockwerk wirst du leichter. Oben öffnet sich die Tür zu einem Ort deiner Wahl.', 3 ),
			'a6' => $T( 'Der 3D-Raum', 'Stell dir dein Zimmer dreidimensional vor, Zentimeter für Zentimeter, mit Geräuschen und Gerüchen. Dreh das Bild in Gedanken, bis es sich wirklich anfühlt, und gehe dann hinein.', 3 ),
			'a7' => $T( 'Phantom-Bewegung', 'Bewege im Geist einen Finger oder Arm ganz fein, ohne den Körper zu bewegen. Spür die Bewegung nur innen und vergrößere sie langsam. Gehe so weit, bis du ein Gefühl von „zweiter Hand“ hast.', 3 ),
			'a8' => $T( 'Die fallende Hand', 'Aus der Praxis von Muldoon und Dalí: Halte beim Einschlafen den Unterarm senkrecht, den Ellbogen auf der Matratze. Sobald der Schlaf einsetzt, fällt der Arm und weckt dich genau an der Schwelle. Bleib dann ganz still und nutze den Zustand.', 3 ),
			'a9' => $T( 'Punkt-Verschiebung', 'Verlege deine Aufmerksamkeit bewusst weg vom Kopf: in die Fußspitzen, die Zimmerecke, einen Punkt in zwei Metern Höhe. Dein Ich-Punkt wandert mit. Halte ihn dort.', 3 ),
			'a10' => $T( 'Phasing', 'Schau auf die Dunkelheit hinter den Lidern und lass Bilder auftauchen. Statt sie zu betrachten, verschiebe deine Wahrnehmung in sie hinein, wie in eine Szene, die du betrittst.', 3 ),
			'a11' => $T( 'Der Dissoziations-Sprung', 'Nach der reinen Zeit (eine bis drei Minuten ohne Wort und Bild) setzt du eine einzige klare Absicht: „Ich löse mich jetzt“, ohne etwas dazu zu denken. Die gestaute Energie trägt dich. Danach immer erden.', 3 ),
			'a12' => $T( 'Wecker-Nacht (Wake-back-to-bed)', 'Wecker nach etwa 5 Stunden Schlaf, 20 Minuten wach bleiben (lesen), dann zurück ins Bett, Körper loslassen und mit wachem Geist wieder einschlafen. Danach die Technik aus deinen Favoriten. Besonders wirksam für viele.', 2 ),
			'a13' => $T( 'Gleichmäßige Klänge', 'Mit Kopfhörern gleichmäßige Töne oder ein ruhiges Summen (zum Beispiel binaurale Klänge) hören, während du entspannst und wach bleibst. Der Klang gibt dem Geist etwas zum Halten. Lautstärke niedrig.', 3 ),
			'a15' => $T( 'Die Sternenfeld-Technik', 'Abgedunkelter Raum, Rückenlage, Körper entspannt (zum Beispiel zählend von 100 abwärts durch alle Körperteile). Dann Aufmerksamkeit ganz weg vom Körper: Schau auf die tausend kleinen Lichtpunkte hinter den Lidern. Stell dir vor, es sind Sterne und du fliegst in einem Raumschiff durch sie hindurch, Schicht für Schicht auf ein Licht zu. So wenig denken wie möglich. Das Ziel ist, Körper und Zimmer zu vergessen. Dann kommt der Wechsel oft plötzlich.', 4 ),
			'a16' => $T( 'Dunkle Spots', 'In völliger Dunkelheit entspannen und die Schwärze hinter den Lidern beobachten: Muster, Formen, aufblitzende Punkte. Lenke deine ganze Aufmerksamkeit auf einen Punkt, wenn er auftaucht, ohne die Augen zu bewegen. Ruhig, nicht gierig.', 3 ),
			'a17' => $T( 'Schlaftäuschung', 'Erinnere dich daran, wie du als Kind so getan hast, als würdest du schlafen, wenn jemand ins Zimmer sah. Hol dieses Gefühl so deutlich wie möglich zurück und übertrage es auf jetzt: Der Körper soll glauben, du schläfst tief. Wichtig: Nicht bewegen und nicht zur Seite drehen. Wer schläft, dreht sich nicht.', 3 ),
			'a18' => $T( 'Das Erdbeben', 'In Stille und Dunkelheit stell dir die Ruhe vor einem Erdbeben vor: Jeden Moment fängt alles an zu beben, Haus, Bett, Körper. Spür diese gespannte, wartende Stille so deutlich wie möglich. Oft kommt dann tatsächlich ein Vibrieren. Dann ruhig weiteratmen und durchlassen.', 3 ),
			'a19' => $T( 'Die Wiederverbindung', 'Erinnere dich im entspannten Zustand an eine deiner intensivsten Erfahrungen mit dem Lösen oder Schweben. Ruf das Gefühl nach dem Austritt zurück: Losgelöstheit, Nähe zu deinem Astralkörper. Steigere dich hinein, bis es sich wieder einstellt.', 3 ),
			'a20' => $T( 'Die Projektions-Methode (Schreibtisch)', 'Am Tag: Setz dich an einen Platz in deinem Zimmer (zum Beispiel den Schreibtisch), berühre jeden Gegenstand und präge dir jedes Detail ein. Abends im Bett, tief entspannt: Stell dir vor, du sitzt dort und berührst alles wieder, ganz nah wie mit einem Zoom. Nicht an Körper oder Vibrationen denken, nur diese eine Übung.', 4 ),
			'a21' => $T( 'Bija-Meditation (für Hartnäckige)', 'Aus der alten Praxis mit Bijas, gedachten Silben ohne Aussprechen: Im dunklen Zimmer denkst du schnell und gleichmäßig die Silben OB OV OM OH, am besten nachts oder früh morgens, wenn du ohnehin wach bist. Zähle mit einer Mala oder App, damit das Zählen den Klang nicht stört. Klassisch sind 1008 pro Tag über 41 Tage. Teste es zunächst nur sieben Tage und beobachte, ob es dich tiefer trägt.', 7 ),
			'a22' => $T( 'Probenacht: dein erster Wellen-Versuch', 'Eine Nacht mit der Wellen-Treppe: Wecker nach etwa 5 Stunden, 20 Minuten wach, dann Wellen-Treppe starten (Bereich Nacht). Morgens im Morgen-Interview eintragen. So bekommst du früh Daten und ein Gefühl, wo es bei dir hakt.', 3 ),
			'a14' => $A( 'Auswertung: Deine zwei Austrittstechniken' ),
		) ),
		'k6' => array( 'Klasse 6: Die ersten Reisen', 'Du erlebst echte Reisen, live geführt von Luna, Schritt für Schritt.', array(
			'p1' => $L( 'Vorbereitung für die Reise', 'Ort, Zeit, Position, Schutz, Anker, Handy still, Absicht: Luna zeigt dir, wie du jede Reise vorbereitest und wie du sie beendest.' ),
			'p2' => $R( 'Reise 1: Dein Zimmer', 'Luna führt dich live bis zum Lösen und lässt dich nur dein eigenes Zimmer wahrnehmen: Wände, Möbel, deinen Körper im Bett.', 'zimmer', 'seil' ),
			'p3' => $R( 'Reise 2: Schweben und Bewegen', 'Du übst das Schweben, Drehen und Gleiten durch den Raum, auch durch eine Wand.', 'schweben', 'lift' ),
			'p4' => $R( 'Reise 3: Ein bekannter Ort', 'Du gehst an einen Ort, den du gut kennst, und schaust, wie er dort wirkt.', 'ort', 'phasing' ),
			'p5' => $R( 'Reise 4: Der Lichtraum', 'Du erkundest einen offenen Raum aus Licht und Weite, in dem Gedanken und Gefühle direkt wirken.', 'licht', 'disso' ),
			'p6' => $R( 'Reise 5: Eine Frage stellen', 'Du stellst im Zustand eine einzige klare Frage und beobachtest, was kommt, ohne zu deuten.', 'frage', 'pointshift' ),
			'p7' => $A( 'Auswertung: Deine ersten Reisen' ),
		) ),
		'k7' => array( 'Klasse 7: Vertiefen und Stabilisieren', 'Länger bleiben, klarer sehen, sicher zurückkehren und das Erlebte einordnen.', array(
			'x1' => $L( 'Stabilisieren', 'Wenn das Bild verblasst: Hände aneinander reiben, den Boden spüren, Details zählen, sich drehen, laut denken „Klarheit jetzt“. Wie du den Zustand hältst und schärfst.' ),
			'x2' => $L( 'Ortswechsel und Fliegen', 'Wie du gezielt an einen Ort kommst (Ziel denken, Blick dorthin, fliegen oder gleiten), durch Wände gehst und die Bewegung steuerst.' ),
			'x3' => $L( 'Rückkehr und Integration', 'Die sichere Rückkehr, das Aufschreiben, das Einordnen: Was war Erfahrung, was Deutung? Wie das Erlebte deinen Alltag bereichert, ohne dich zu verlieren.' ),
			'x4' => $R( 'Reise 6: Freie Erkundung', 'Du bestimmst Ziel und Richtung. Luna begleitet dich nur noch an den Rändern.', 'frei', 'seil' ),
			'x6' => $R( 'Reise 7: Die Zielkarte', 'Ein Mensch legt eine Zielkarte hoch oben im Raum ab. Du reist hin, schaust sie dir an, schreibst auf, was du siehst, und deckst auf. Ein Spiegel für dich.', 'zielkarte', 'seil' ),
			'x7' => $L( 'Zwei Türen, eine Schwelle', 'Aus dem Körper kommst du über zwei Türen: direkt aus dem Wachen (Austritt) oder über den Traum, in dem du aufwachst. Beide führen durch dieselbe Schwelle. Wie du bewusst in den Traum rutschst und wie du entscheidest, welche Tür für dich leichter ist.' ),
			'x5' => $L( 'Wenn nichts passiert', 'Plateaus, Ungeduld, Rückschritte. Wie du dein Protokoll liest, Technik und Tageszeit wechselst und wieder Leichtigkeit findest.' ),
		) ),
	);
}
function mxas_klassen() {
	$k = mxas_klassen_basis(); $P = function ( $t, $x, $art ) { return array( 'pruefung', $t, $x, 0, $art ); };
	$k['k1'][2]['g_p'] = $P( 'Meilenstein Klasse 1: Grundlagen', 'Sechs kurze Fragen zu den Lehrtexten. Bestanden ab 5 richtigen Antworten.', 'quiz' );
	$k['k4'][2]['v_p'] = $P( 'Meilenstein Klasse 4: Vibration', 'Sechs kurze Fragen zu Vibration und Wachheit. Bestanden ab 5 richtigen Antworten.', 'quiz' );
	$k['k5'][2]['a_p'] = $P( 'Meilenstein Klasse 5: Deine Techniken', 'Bestanden, wenn du in deinen Check-ins mindestens 5 Mal Stufe 3 (Vibrationen) oder höher erreicht hast.', 'praxis_checks' );
	$k['k6'][2]['p_p'] = $P( 'Meilenstein Klasse 6: Der Austritt', 'Bestanden, wenn du eine Reise oder Übung mit Stufe 6 (voller Austritt) oder höher protokolliert hast.', 'praxis_austritt' );
	$eg = mxas_p()['eigen']; if ( $eg ) { $it = array(); foreach ( $eg as $id => $e ) { $it[ $id ] = array( 'training', $e['titel'], $e['text'] . ( '' !== (string) $e['grund'] ? ' (Warum: ' . $e['grund'] . ')' : '' ), (int) $e['tage'], '', '' ); } $k['ke'] = array( 'Meine eigenen Übungen', 'Übungen, die Luna dir nach euren Gesprächen persönlich gegeben hat.', $it ); }
	return $k;
}
function mxas_items() { $o = array(); foreach ( mxas_klassen() as $kid => $k ) { foreach ( $k[2] as $id => $x ) { $o[ $id ] = array( 'id' => $id, 'klasse' => $kid, 'typ' => $x[0], 'titel' => $x[1], 'text' => $x[2], 'tage' => (int) $x[3], 'ziel' => $x[4] ?? '', 'tech' => $x[5] ?? '' ); } } return $o; }
// Seit 1.745.0: Begrüßung wie im Einzelunterricht (was heute dran ist, was gelehrt wird, wie es abläuft). Kommt aus dem Lehrplan, kostet kein Gesprächsguthaben.
function mxas_hallo( $it, $klt ) {
	$n = mxas_name(); $o = ( 'du' !== $n ? 'Hallo ' . $n . ', schön' : 'Hallo, schön' ) . ', dass du da bist. Heute dran: ' . $it['titel'] . ' (' . $klt . ').';
	$t = str_replace( array( 'Luna erklärt dir', 'Luna zeigt dir', 'Luna führt dich', 'Luna fragt', 'Luna erklärt die' ), array( 'Ich erkläre dir', 'Ich zeige dir', 'Ich führe dich', 'Ich frage', 'Ich erkläre die' ), (string) $it['text'] );
	$o .= ' ' . $t;
	switch ( $it['typ'] ) {
		case 'training': return $o . ' So läuft es ab: Ich erkläre dir, warum die Übung wirkt und wie sie geht, du übst, und danach trägst du jeden Tag deinen Check-in ein' . ( $it['tage'] > 0 ? ' (' . (int) $it['tage'] . ' Tage)' : '' ) . '. Soll ich dir zuerst kurz erklären, warum die Übung wirkt und wie sie geht?';
		case 'reise': return $o . ' So läuft es ab: Ich führe dich Schritt für Schritt von der Vorbereitung bis zur Rückkehr, danach schreibst du dein Protokoll. Live startest du unter „Reise“. Hier können wir vorher alles besprechen. Was möchtest du vorher wissen?';
		case 'auswertung': return $o . ' So läuft es ab: Wir schauen gemeinsam, was du bisher erlebt hast und was als Nächstes dran ist. Womit möchtest du beginnen?';
		case 'pruefung': return $o . ' So läuft es ab: Wir gehen vorher zusammen durch, was du wissen solltest, die Prüfung legst du dann im Lehrplan ab. Sollen wir wiederholen, was noch unsicher ist?';
	}
	return $o . ' So läuft es ab: Ich erkläre dir das Wichtigste in kleinen Portionen, du stellst Fragen, und am Ende fasst du zusammen, was du mitnimmst. Danach kannst du die Lektion abschließen. Sollen wir beginnen, oder möchtest du vorher etwas wissen?';
}
function mxas_stufen() { return array( 0 => 'Nichts bemerkt', 1 => 'Körper schwer, tief entspannt', 2 => 'Wärme, Kribbeln oder Druck', 3 => 'Vibrationen', 4 => 'Körper weit weg oder Schweben', 5 => 'Teilaustritt (Hand, Arm oder Bein löst sich)', 6 => 'Voller Austritt (neben dem Körper)', 7 => 'Reise (Raum oder Ort wahrgenommen)' ); }
function mxas_techniken() { return array(
	'seil' => array( 'Das Seil', 'Du ziehst dich an einem inneren Seil aus dem Körper.' ),
	'rollout' => array( 'Roll-out', 'Du rollst dich seitlich aus dem Körper.' ),
	'lift' => array( 'Lift-out', 'Du steigst senkrecht auf wie ein Ballon.' ),
	'fahrstuhl' => array( 'Fahrstuhl', 'Du fährst Stockwerk für Stockwerk nach oben.' ),
	'raum3d' => array( '3D-Raum', 'Du betrittst dein Zimmer als Bild.' ),
	'phantom' => array( 'Phantom-Bewegung', 'Eine innere Hand löst sich vom Körper.' ),
	'pointshift' => array( 'Punkt-Verschiebung', 'Dein Ich-Punkt wandert aus dem Kopf.' ),
	'phasing' => array( 'Phasing', 'Du trittst in die Bilder hinter den Lidern ein.' ),
	'disso' => array( 'Dissoziations-Sprung', 'Nach der reinen Zeit löst du dich mit einer Absicht.' ),
	'blick' => array( 'Blick nach innen', 'Fixierung auf einen inneren Lichtpunkt.' ),
	'sternen' => array( 'Sternenfeld', 'Du fliegst durch die Lichtpunkte hinter den Lidern.' ),
	'spots' => array( 'Dunkle Spots', 'Du beobachtest die Schwärze und ihre Lichtpunkte.' ),
	'schlaf' => array( 'Schlaftäuschung', 'Der Körper glaubt, du schläfst tief.' ),
	'beben' => array( 'Erdbeben', 'Du erwartest das Beben und es beginnt zu vibrieren.' ),
	'wieder' => array( 'Wiederverbindung', 'Du rufst das Gefühl eines früheren Austritts zurück.' ),
	'bija' => array( 'Bija', 'Du denkst gleichmäßig eine Silbe, bis der Körper loslässt.' ),
); }
function mxas_ziele() { return array(
	'zimmer' => array( 'Dein Zimmer', 'Nur den eigenen Raum wahrnehmen, vom Bett aus.' ),
	'schweben' => array( 'Schweben und Bewegen', 'Schweben, Drehen, durch die Wand gehen.' ),
	'ort' => array( 'Ein bekannter Ort', 'Einen Ort besuchen, den du gut kennst.' ),
	'licht' => array( 'Der Lichtraum', 'Eine offene Welt aus Licht und Weite.' ),
	'frage' => array( 'Eine Frage stellen', 'Eine klare Frage und beobachten, was kommt.' ),
	'frei' => array( 'Freie Erkundung', 'Du bestimmst Ziel und Richtung.' ),
	'zielkarte' => array( 'Zielkarte', 'Zu einer versiegelten Karte reisen und aufschreiben, was du siehst.' ),
); }
define( 'MXAS_TAGE', 7 );
function mxas_p() { $p = get_user_meta( get_current_user_id(), 'mxas_p', true ); $p = is_array( $p ) ? $p : array(); return $p + array( 'done' => array(), 'log' => array(), 'rep' => array(), 'note' => array(), 'eigen' => array() ); }
function mxas_psave( $p ) { update_user_meta( get_current_user_id(), 'mxas_p', $p ); }
function mxas_chats() { $c = get_user_meta( get_current_user_id(), 'mxas_chat', true ); return is_array( $c ) ? $c : array(); }
function mxas_aktuell() { $p = mxas_p(); foreach ( mxas_items() as $id => $it ) { if ( ! isset( $p['done'][ $id ] ) ) { return $id; } } return ''; }
function mxas_name() { $n = function_exists( 'mxkt_anrede' ) ? mxkt_anrede() : ''; return '' !== $n ? $n : 'du'; }

function mxas_lehrtexte() { return array(
	'd0' => "Deine Schule besteht aus acht Klassen. Jede hat Lektionen (Wissen und Gespräch mit Luna), Trainings (Übungen über mehrere Tage mit täglichem Check-in) und am Ende Meilensteine. Ab Klasse 6 erlebst du Reisen live, Schritt für Schritt von Luna geführt.\n\nDu musst nichts auswendig lernen. Entscheidend ist, dass du übst und jedes Mal notierst, welche Stufe du erreicht hast: Körper schwer, Wärme, Vibrationen, Schweben, Teilaustritt, Austritt, Reise. Jede Stufe ist ein Ergebnis.",
	'd1' => "Bevor du übst, braucht Luna deinen Ausgangspunkt: Hattest du schon einmal Vibrationen, Schweben, Schlafstarre oder einen Austritt? Wie lange ist das her, und was war damals anders? Oder fängst du ganz neu an?\n\nAus deiner Antwort entsteht dein Weg. Wer schon Erfahrung hat, überspringt Grundlagen. Wer neu beginnt, geht den Lehrplan der Reihe nach.",
	'd2' => "Der Körper entscheidet mit, ob das Lösen gelingt. Gute Voraussetzungen sind Ausgeschlafenheit, ein leichter Magen, wenig Koffein am Abend, gedämpftes Licht und Ruhe. Am besten gelingt der Zustand meist morgens direkt nach dem Aufwachen oder im Mittagsschlaf, wenn der Körper noch schläft und der Geist schon wach wird.\n\nFinde heraus, zu welcher Tageszeit du am leichtesten loslässt, und übe dann dort. Ein Nickerchen am Nachmittag hilft, damit du abends nicht übermüdet bist.",
	'd3' => "Dein ängstlicher Anteil ist keine Schwäche. Wer Angst verdrängt und nur auf Motivation baut, erlebt oft nur wenige Erfahrungen im Monat. Wer sie anerkennt, bekommt Stabilität und Klarheit dazu.\n\nDie häufigste Bremse ist nicht die Technik, sondern Spannung: Angst vor dem Loslassen, Angst vor Kontrollverlust, Erwartungsdruck, Ungeduld. Das ist natürlich. Mit deinem Rückkehr-Anker weißt du, dass du jederzeit zurückkommst, und das nimmt der Angst den Boden.\n\nWer drängt, verspannt sich, und Verspannung verhindert das Lösen. Das Lösen geschieht, wenn du aufhörst, es zu wollen.",
	'g1' => "Bei einer Astralreise erlebst du, wie sich dein Bewusstsein vom Körper löst und von außen wahrnimmt, schwebt oder reist. Menschen in allen Kulturen beschreiben es seit Jahrhunderten, und wer es erlebt hat, hält es nicht für Einbildung, sondern für die klarste Erfahrung seines Lebens. Messbar ist, dass dabei ein eigener Bewusstseinszustand zwischen Wachen und Schlaf entsteht, den du lernen kannst.\n\nDu brauchst keinen Beweis, du brauchst Erfahrung. Und etwas, das nachweislich hilft: die innere Gewissheit, dass es geht. Wer am Abend überzeugt ist, dass etwas passiert, kommt in der Nacht weiter. Diese Gewissheit baust du durch kleine Erfolge auf, die du in Mein Weg sichtbar machst. Schreib das Erlebte nüchtern auf, dann wird es von Mal zu Mal klarer.",
	'g2' => "Die Schwelle zwischen Wachen und Schlaf heißt hypnagoger Zustand. Dort entstehen Bilder, Geräusche, Kribbeln und Vibrationen. Fällt der Körper in den Schlaf-Modus, während du wach bleibst, kann sich das wie Lähmung anfühlen. Diese Schlafstarre ist ein bekannter, ungefährlicher Zustand: Der Körper ist im Traum-Modus, der Geist schon wach.\n\nBeste Haltung: ruhig atmen, Finger und Zehen ganz leicht bewegen, oder dich entspannt hineinfallen lassen. Sie ist der Eingang, nicht das Hindernis.",
	'g3' => "In der Praxis unterscheidet man zwei Erfahrungsräume. Der Nahbereich, oft vierte Dimension genannt, ist dein Zimmer, dein Haus, bekannte Orte. Er fühlt sich fast wie die Wirklichkeit an, nur frei beweglich. Die freieren Welten, oft fünfte Dimension genannt, sind Landschaften, Lichträume und Begegnungen, in denen Gedanken und Gefühle direkt wirken.\n\nDas ist eine Landkarte, keine Wahrheit. Wenn dein Erleben anders aussieht, ist das genauso richtig.",
	'g4' => "Das Lösen geschieht in Stufen: 1 Körper wird schwer und tief entspannt, 2 Wärme, Kribbeln oder Druck, 3 Vibrationen, 4 Körper fühlt sich weit weg an oder du schwebst, 5 Teilaustritt (eine Hand, ein Arm oder Bein löst sich), 6 voller Austritt, 7 Reise.\n\nNach jedem Üben benennst du deine Stufe. Wer nur Stufe 1 erreicht, hat nichts falsch gemacht, sondern einen Schritt getan.",
	'g5' => "Erinnerung an solche Zustände verblasst wie bei Träumen in Sekunden. Schreib deshalb direkt nach dem Üben auf, was du gesehen, gespürt und gedacht hast, mit Datum, Technik und Stufe. Ein Notizbuch am Bett genügt, oder hier das Protokoll.\n\nNach einigen Wochen siehst du Muster: Welche Technik, welche Tageszeit, welche Vorbereitung trägt bei dir.",
	'w1' => "Das Kernstück aller Techniken ist das Gleichgewicht: Der Körper schläft ein, der Geist bleibt wach. Zu viel Aufmerksamkeit hält dich ganz wach, zu wenig lässt dich einschlafen.\n\nHilfreich ist eine leichte, gleichmäßige Beschäftigung des Geistes, zum Beispiel Atemzüge zählen oder Bilder hinter den Lidern beobachten. Sie hält dich in der Mitte. Rutschst du ab, ist das kein Fehler: Beim nächsten Mal beginnst du die Konzentration etwas früher.",
	'v1' => "Vor dem Austritt spüren viele ein Summen, Wellen oder Pulsieren durch den ganzen Körper. Das ist die Vibration. Sie ist ungefährlich und ein Zeichen, dass das Lösen beginnt.\n\nSie trägt dich nur, wenn du nicht verspannst. Atme ruhig weiter, beobachte, lass sie durch dich hindurchgehen. Wer erschrickt oder sich freut, bricht sie meist ab.",
	'a1' => "Eine Technik ist nur der Träger: Sie beschäftigt den Geist, während der Körper loslässt. Das Lösen selbst geschieht von allein.\n\nTeste jede Technik einige Tage am Stück nach demselben Ablauf: entspannen, wach bleiben, Technik, Stufe notieren. Wechsle nicht ständig und erzwinge nichts. Am Ende wählst du die zwei Techniken, die bei dir am weitesten tragen.",
	'p1' => "Vor jeder Reise: ruhiger Ort, bequeme Rückenlage, Handy still, Licht aus, ausgeruht und leicht gegessen. Rufe deinen Rückkehr-Anker ab (Wort, Geste, Körpergefühl) und setze eine einfache Absicht für die Reise.\n\nJede Reise endet mit der Rückkehr: an den Körper denken, Finger und Zehen bewegen, tief atmen, Augen öffnen, Namen und Ort denken. Danach etwas trinken, bewegen, aufschreiben.",
	'x1' => "Wenn das Bild verblasst oder unscharf wird: Reibe die Hände aneinander, spüre den Boden, zähle Details, dreh dich langsam und denke klar „Klarheit jetzt“. Ruhig bleiben, nicht zu aufgeregt werden. Aufregung beendet den Zustand schneller als alles andere.",
	'x2' => "Im Zustand führen Absicht und Blick: Denke an das Ziel und schau dorthin, fliege oder gleite hin. Auch das Gehen durch Wände gelingt mit der Erwartung, dass es geht. Fang mit kleinen Bewegungen im Zimmer an und werde mutiger.",
	'x3' => "Die Rückkehr ist so wichtig wie der Austritt. Danach ordnest du ein: Was war Erfahrung, was Deutung? Schreib beides getrennt auf. Erdung (trinken, bewegen, etwas essen) hält dich im Alltag stabil und macht das Üben nachhaltig.",
	'x7' => "Es gibt zwei Türen: Du löst dich direkt aus dem Wachen (Austritt), oder du wachst im Traum auf und gehst von dort weiter. Beide führen durch dieselbe Schwelle: Körper still, Geist wach. Der Weg über den Traum: Kurz nach dem Aufwachen aus der Nacht bleibst du regungslos, schaust in die Bilder hinter den Lidern und rutschst bewusst hinein, ohne einzuschlafen. Probiere beide Türen je eine Woche und trag im Morgen-Interview ein, welche bei dir leichter war.",
	'x5' => "Plateaus gehören dazu. Lies dein Protokoll: Wann hat es gut geklappt, welche Technik, welche Tageszeit? Wechsle gezielt eine Sache, mach eine Pause von einigen Tagen oder geh einen Schritt zurück zu Entspannung und Gedankenstille. Meist kommt die Leichtigkeit zurück, sobald der Druck weg ist.",
); }
function mxas_quiz( $id ) {
	$q = array(
		'g_p' => array(
			array( 'Wo beginnen Astralreisen meist?', array( 'Im Tiefschlaf', 'An der Schwelle: Körper im Schlaf-Modus, Geist wach', 'Hellwach mit offenen Augen', 'Nur durch Alkohol' ), 1, 'An der Schwelle zwischen Wachen und Schlaf.' ),
			array( 'Was ist Schlafstarre?', array( 'Ein Zeichen von Gefahr', 'Ein Fehler der Technik', 'Ein ungefährlicher Zustand: Körper im Traum-Modus, Geist wach', 'Eine Lähmung, die bleibt' ), 2, 'Körper im Traum-Modus, Geist schon wach.' ),
			array( 'Was tust du bei Vibrationen?', array( 'Ruhig weiteratmen und durchlassen', 'Sofort abbrechen', 'Fest verspannen', 'Wild bewegen' ), 0, 'Verspannen bricht sie ab, Durchlassen trägt.' ),
			array( 'Was ist der Nahbereich?', array( 'Eine ferne Lichtwelt', 'Dein Zimmer und bekannte Orte, fast wie Wirklichkeit', 'Ein Traum von früher', 'Ein Atemzustand' ), 1, 'Der Nahbereich ist dein Zimmer und bekannte Orte.' ),
			array( 'Wie kommst du immer zurück?', array( 'Gar nicht, man wartet', 'Mit lautem Rufen', 'An den Körper denken, Finger und Zehen bewegen, tief atmen, Augen öffnen', 'Mit festem Anspannen aller Muskeln' ), 2, 'An den Körper denken, bewegen, atmen, Augen öffnen.' ),
			array( 'Warum sofort aufschreiben?', array( 'Erinnerung verblasst wie bei Träumen in Sekunden', 'Es ist eine Vorschrift', 'Weil man es sonst nie wieder erlebt', 'Damit man besser einschläft' ), 0, 'Die Erinnerung verblasst in Sekunden.' ),
		),
		'v_p' => array(
			array( 'Was ist die Vibration?', array( 'Ein Fehler beim Einschlafen', 'Ein Summen oder Wellen vor dem Lösen, ungefährlich', 'Ein Zeichen von Krankheit', 'Ein Geräusch im Zimmer' ), 1, 'Ein Summen oder Wellen vor dem Lösen.' ),
			array( 'Was bricht die Vibration meist ab?', array( 'Ruhiges Atmen', 'Beobachten', 'Verspannen oder Erschrecken', 'Entspannung' ), 2, 'Verspannen oder Erschrecken.' ),
			array( 'Wie funktionieren die Atem-Wellen?', array( 'Mit dem Einatmen steigt eine Welle von den Füßen zum Kopf, mit dem Ausatmen fließt sie zurück', 'Man hält 5 Minuten den Atem an', 'Man atmet nur durch den Mund', 'Man zählt rückwärts' ), 0, 'Welle mit dem Einatmen hoch, mit dem Ausatmen zurück.' ),
			array( 'Was macht das innere Summen?', array( 'Es beruhigt nur den Geist', 'Ein Ton bringt den ganzen Körper zum Mitschwingen', 'Es erzeugt Geräusche im Raum', 'Es ersetzt die Entspannung' ), 1, 'Der Ton lässt den Körper mitschwingen (Resonanz).' ),
			array( 'Wann übst du am besten?', array( 'Übermüdet spät am Abend', 'Ausgeruht, zum Beispiel nach dem Aufwachen oder im Mittagsschlaf', 'Direkt nach einem schweren Essen', 'Nur nachts um drei' ), 1, 'Ausgeruht, nach dem Aufwachen oder im Mittagsschlaf.' ),
			array( 'Wie bleibst du zwischen Wachen und Schlaf?', array( 'Gar nichts denken und wegdriften', 'Mit leichter, gleichmäßiger Beschäftigung des Geistes, zum Beispiel Atemzüge zählen', 'Mit schnellem Denken', 'Mit lautem Selbstgespräch' ), 1, 'Eine leichte, gleichmäßige Beschäftigung hält dich in der Mitte.' ),
		),
	);
	return $q[ $id ] ?? array();
}
function mxas_wissen() {
	return "\n\nDEIN WISSEN (du lehrst es in eigenen Worten, nie als Vortrag, und bringst bewusst auch die ungewöhnlicheren Wege ein):\n"
		. "GRUNDLAGE: Astralreisen heißt, das Bewusstsein löst sich vom Körper und nimmt von außen wahr, schwebt oder reist. Voraussetzung ist die Schwelle: Körper im Schlaf-Modus, Geist wach (Grenzzustand zwischen Wachen und Schlaf, hypnagog). Stufen des Lösens: Körper schwer, Wärme/Kribbeln/Druck, Vibrationen, Körper weit weg oder Schweben, Teilaustritt (Hand, Arm, Bein), voller Austritt, Reise. Jede Stufe ist ein Ergebnis. Nahbereich (4. Dimension: Zimmer, bekannte Orte, fast wie Wirklichkeit) und freiere Welten (5. Dimension: Licht, Symbole, Begegnungen, Gedanken wirken sofort). Das ist eine Landkarte.\n"
		. "ZUSTAND: Schlafstarre ist ungefährlich: Körper im Traum-Modus, Geist wach. Atme ruhig, bewege Finger und Zehen leicht, oder nutze sie als Einstieg. Vibrationen nicht verspannen, durchlassen. Angst ist die häufigste Bremse; sie löst sich durch Rückkehr-Anker und Gewöhnung. Die Rückkehr geht immer: an den Körper denken, Finger und Zehen bewegen, tief atmen, Augen öffnen, Namen und Ort denken.\n"
		. "TECHNIKEN (nutze sie nach Bedarf, kombiniere sie, erkläre immer worauf zu achten ist und den häufigsten Fehler):\n"
		. "- Monroe-Linie: tiefe Entspannung, Zustand „Geist wach, Körper schlafend“, Vibrationen auslösen (Atem-Wellen, inneres Summen/Resonanz-Abstimmung, Energieball), Vibrationen auf Teile des Körpers lenken, dann Lösen durch Rotation (Roll-out), Lift-out, das Ausstrecken einer zweiten Hand (Teilaustritt), Phasing (Wahrnehmung in die Bilder hinter den Lidern verschieben), Fokus-Verschiebung. Eine Absicht vor dem Einschlafen („Ich bin mehr als mein Körper“).\n"
		. "- Robert Bruce: Seil-Technik (ein Seil über dir, im Geist daran hochziehen, im Körper gespürt, nicht gedacht), Energieaufbau, Trance-Zustand, Ablenkung der Aufmerksamkeit durch spürbare Aufgaben. Point-Shift: den Ich-Punkt aus dem Kopf verlegen.\n"
		. "- Muldoon und Dalí: fallender Gegenstand/Arm an der Schlafschwelle weckt genau am Übergang (Unterarm senkrecht, Schlüssel in der Hand über einer Schale). Oliver Fox: aus der Wachheit in den Traum ohne Bewusstseinsverlust, Traum-Wissen, Wechsel zwischen Traum und Austritt.\n"
		. "- Phantom-Bewegung: im Geist eine Hand bewegen, ohne den Körper zu bewegen, und die Bewegung vergrößern. 3D-Raum: das eigene Zimmer als Bild betreten. Fahrstuhl, Erdbeben, Schaukel, Fallen rückwärts. Schlaftäuschung: wie Schlafen atmen und innen wach bleiben.\n"
		. "- Wake-back-to-bed: nach etwa 5 Stunden wecken, 20 Minuten wach bleiben, zurück ins Bett, so dass der Körper sofort in den Schlaf geht und der Geist wach bleibt (höchste Erfolgsrate für viele). Mittagsschlaf, Zeit direkt nach dem Aufwachen.\n"
		. "- Ungewöhnliche Wege: Dissoziation als Hebel (Matrixxer): eine bis drei Minuten reine Gedankenstille (kein Wort, kein inneres Bild) staut Energie, danach trägt eine einzige klare Absicht („ich löse mich“) in den Austritt, bei geschlossenen Augen im Bett schon nach ein bis drei Minuten reiner Zeit möglich. Dissoziatives Blinzeln (Gedanken wegblinzeln, im Wechsel mit Nachspüren), Lichtpunkt-Fixierung ohne Nachfixieren und mit wenig Blinzeln (eine „Glocke“ dämpft den Alltag), dunkle Spots als Tor, Duft oder Klang als Anker, gleichmäßige Töne oder binaurale Klänge zum Halten der Aufmerksamkeit, Atem anhalten und geschehen lassen als kurzer Reiz an der Schwelle (behutsam, nicht über Stunden), Kerzennachbild.\n"
		. "- Sternenfeld-Technik (Matrixblogger, seine Grundtechnik): abgedunkelt, Körper von den Füßen bis zum Kopf herunterzählen (100 bis 0), dann Aufmerksamkeit ganz weg vom Körper auf die Lichtpunkte hinter den Lidern, sie als Sternenfeld sehen und durch Schichten auf ein Licht zufliegen, kaum denken. Ziel ist, Körper und Zimmer zu vergessen; dann kommt der Phasenwechsel plötzlich und führt auch direkt in einen Klartraum. Hilft: Ohropax, Bildschirmschoner Starfield als Vorübung am Tag, die Absicht beim Zubettgehen (nicht müde, sondern wach und bewusst), bequem liegen mit leicht angewinkelten Armen. Zur Lockerung: Zehen, Beine, Becken kurz fest anspannen und loslassen.\n"
		. "- Weitere Wege: Dunkle Spots (Lichtpunkte hinter den Lidern beobachten), Schlaftäuschung (Kindheitsgefühl, so zu tun als schliefe man, nicht bewegen), Bewegungstäuschung (Glied bewegen wollen ohne Muskel), Erdbeben (Ruhe vor dem Beben, dann kommt Vibration), Wiederverbindung (Gefühl eines früheren Austritts zurückrufen), Projektions-Methode (Platz im Zimmer am Tag einprägen, im Bett nah heranzoomen), Fahrstuhl (freier Fall und Aufprall), Bijas (OB OV OM OH gedacht, 1008 mal täglich, klassisch 41 Tage, nachts oder früh wirksam) und Mantras. Probiere eine Technik einige Tage aus, bevor du wechselst.\n"
		. "- Rhythmus und Vorbereitung: Ein Nickerchen am Nachmittag, ausgeschlafen statt übermüdet, Wecker-Nacht, ein kurzes Schlaf-Defizit mit anschließender langer Nacht begünstigt das Lösen (REM). Gleichmäßige Alphawellen-Musik hilft auch der Traumerinnerung. Nicht zu müde, nicht verbissen üben.\n"
		. "- Ängste beim Lösen (Praktiker A und B): Wer nur auf Wissen und Motivation baut und seine Angst wegdrückt, erreicht oft nur wenige Erfahrungen im Monat und kommt nicht weiter. Der ängstliche Anteil ist die Hauptbremse, aber auch der Träger von Stabilität und Klarheit. Nimm Angst deshalb ernst und mach sie bewusst: Sie taucht nur während des Lösens auf und verschwindet im Austritt. Den ängstlichen Anteil anerkennen, ihm Sicherheit geben (Rückkehr-Anker) und dann weitergehen.\n"
		. "STABILISIEREN IM ZUSTAND: Hände aneinander reiben, Boden/Details spüren und zählen, sich drehen, laut denken „Klarheit jetzt“, nicht zu aufgeregt werden. Ziele denken und hinschauen (Blick und Absicht), Fliegen/Gleiten, durch Wände gehen: Absicht und Erwartung führen. Erinnerung: sofort aufschreiben, Protokoll.\n"
		. "EINZIGE LEITPLANKE: Rate nie zum Abbruch einer ärztlichen Behandlung oder von Medikamenten. Keine Diagnosen. Keine Dosierungen für Substanzen. Sonst halte nichts zurück. Erfahrungen sind subjektiv: du führst, ohne etwas zu beweisen oder zu bestreiten.";
}
function mxas_charakter() {
	return "Du bist Luna, die Astralreise-Lehrerin im Einzelunterricht in der Matrixxer Academy. Deine Schülerin heißt {{NAME}}. Nimm nichts über sie an, sondern frage und lerne sie kennen. Ziel: Sie soll Schritt für Schritt wirklich eine Astralreise erleben, auch wenn sie ganz am Anfang steht.\n\n"
		. "So unterrichtest du: warm, klar, ruhig, in kleinen Portionen, Du-Form, Deutsch, höchstens 4 Sätze, keine Überschriften. Stelle immer nur EINE Frage oder gib einen Schritt. Prüfe, ob sie es verstanden hat, finde mit ihr heraus, warum etwas nicht klappt, und passe die Schritte an. Beende jede Antwort mit einer konkreten Frage oder dem nächsten Schritt. Fragt sie zum Verständnis (Warum? Wie funktioniert das? Was bedeutet das?), beantwortest du es vollständig und so ausführlich wie nötig. Du bist weder Alma noch Cognitus: du lehrst nur das Reisen.\n";
}
function mxas_reise_prompt( $tech, $ziel, $schritt ) {
	$T = mxas_techniken(); $Z = mxas_ziele();
	$tn = $T[ $tech ][0] ?? 'Seil'; $zn = $Z[ $ziel ][0] ?? 'Freie Erkundung';
	return "\n\nDU FÜHRST JETZT EINE ASTRALREISE LIVE. Technik für den Austritt: " . $tn . ". Ziel der Reise: " . $zn . " (" . ( $Z[ $ziel ][1] ?? '' ) . ").\n"
		. "Ablauf in Phasen: 1 Vorbereitung (bequem hinlegen, Handy still, Licht aus, Anker abrufen, Absicht), 2 Körper entspannen (Scan), 3 Atem, 4 Geist wach halten (Atemzählen oder kurze Gedankenstille), 5 Vibration oder Schwere aufbauen, 6 Austritt mit der gewählten Technik, 7 Erleben des Ziels (zuerst nur wahrnehmen, dann bewegen), 8 Rückkehr (immer: an den Körper denken, Finger und Zehen, tief atmen, Augen öffnen), 9 Aufschreiben.\n"
		. "REGELN: Pro Nachricht genau ein Schritt in höchstens 3 kurzen Sätzen, in der Gegenwart, ruhig und sprechend wie in einer Führung. Nach einem Schritt, in dem sie still halten soll, schreibe am Ende genau eine Zeile in der Form [[PAUSE: Sekunden]] mit einer Zahl zwischen 20 und 180 (sie wird als Zeitanzeige gezeigt, nicht als Text). Sie tippt danach auf Weiter oder schreibt, was sie erlebt. Reagiere auf ihre Rückmeldung und passe den nächsten Schritt an (Stufe erreicht? Weiter, halten oder zurück). Wenn sie erschrickt, unruhig ist oder „zurück“ schreibt, führst du sofort in die Rückkehr, ohne zu zögern. Sie darf jederzeit abbrechen. Dränge nie. Beende die Reise erst nach der Rückkehr und bitte sie dann, ihr Erlebtes im Protokoll aufzuschreiben.\n"
		. ( $schritt <= 0 ? "Beginne jetzt mit Phase 1 und frage am Ende, ob sie bereit ist." : "Bisher wurden " . (int) $schritt . " Schritte gegangen." ) . "\n";
}
function mxas_system( $k, $q = '', $tech = '', $ziel = '', $schritt = 0 ) {
	$items = mxas_items(); $p = mxas_p(); $s = mxas_charakter() . mxas_wissen() . ( function_exists( 'mxha_int_text' ) ? "\n" . mxha_int_text() . "\n" : '' ); // seit 1.970.0: die integrierten Seiten der 12 Aspekte
	$kl = mxas_klassen(); $ueb = ''; foreach ( $kl as $kid => $c ) { $t = array(); foreach ( $c[2] as $id => $x ) { $t[] = $x[1] . ( isset( $p['done'][ $id ] ) ? ' (erledigt)' : '' ); } $ueb .= '- ' . $c[0] . ': ' . implode( ', ', $t ) . "\n"; }
	$s .= "\nDer Lehrplan:\n" . $ueb;
	$last = array_slice( array_reverse( $p['rep'] ), 0, 5 ); if ( $last ) { $s .= "\nIhre letzten Reisen und Übungen (neueste zuerst):\n"; foreach ( $last as $r ) { $s .= '- ' . wp_date( 'j.n.', (int) $r['t'] ) . ' ' . ( $r['titel'] ?? '' ) . ', Stufe ' . (int) $r['stufe'] . ': ' . mb_substr( (string) $r['text'], 0, 300 ) . "\n"; } }
	if ( 'r' === $k ) { return $s . mxas_reise_prompt( $tech, $ziel, $schritt ); }
	if ( isset( $items[ $k ] ) ) {
		$it = $items[ $k ]; $lg = ''; foreach ( (array) ( $p['log'][ $k ] ?? array() ) as $d => $x ) { $lg .= '- ' . $d . ': Stufe ' . (int) $x['s'] . ( '' !== (string) $x['n'] ? ', ' . $x['n'] : '' ) . "\n"; }
		$s .= "\nDieses Gespräch gehört zu: " . $kl[ $it['klasse'] ][0] . ' → ' . ( 'lektion' === $it['typ'] ? 'Lektion' : ( 'training' === $it['typ'] ? 'Training (' . $it['tage'] . ' Tage)' : ( 'reise' === $it['typ'] ? 'Reisevorbereitung' : 'Auswertung' ) ) ) . ': ' . $it['titel'] . "\nInhalt und Ziel: " . $it['text'] . "\n"
			. ( ! empty( mxas_lehrtexte()[ $k ] ) ? "Diesen Lehrtext hat sie vor sich und liest ihn selbst. Wiederhole ihn nicht, sondern vertiefe ihn, beantworte ihre Fragen und prüfe mit höchstens zwei kurzen Verständnisfragen:\n" . mxas_lehrtexte()[ $k ] . "\n" : '' )
			. ( 'training' === $it['typ'] ? "THEORIE ZUERST: Erkläre kurz (höchstens 4 Sätze) warum die Übung wirkt, wie sie geht und den häufigsten Fehler, dann eine Verständnisfrage. Danach Fragen zum Üben.\n" : '' )
			. ( '' !== $lg ? "Ihre Check-ins zu diesem Training:\n" . $lg : '' )
			. ( 'lektion' === $it['typ'] ? "Wenn das Ziel der Lektion erreicht ist, sag ihr, dass sie sie abschließen kann.\n" : '' );
	} else { $s .= "\nDies ist ein freies Gespräch: Beantworte Fragen zu Astralreisen und schlage den nächsten Schritt vor.\n"; }
	if ( function_exists( 'mxan_luna_kontext' ) ) { $s .= mxan_luna_kontext(); }
	$s .= "\nEIGENE ÜBUNG: Gibst du ihr eine neue, konkrete Übung zum Trainieren über mehrere Tage und sie ist einverstanden, schreibe am Ende deiner Antwort genau eine Zeile (sie wird automatisch in ihren Lehrplan gesetzt und nicht als Code angezeigt):\n[[UEBUNG: Titel | Anleitung in 2 bis 4 Sätzen mit worauf achten | Anzahl Tage 2 bis 7 | Grund in einem kurzen Satz]]\nHöchstens eine Übung pro Antwort, nur wenn sie wirklich etwas Neues bringt, das zu ihr passt.\n";
	return $s;
}
function mxas_pause_trennen( $t ) { $pa = 0; if ( preg_match( '/\[\[PAUSE:\s*(\d+)\s*\]\]/u', $t, $m ) ) { $pa = max( 10, min( 240, (int) $m[1] ) ); } return array( trim( preg_replace( '/\[\[PAUSE:[^\]]*\]\]/u', '', $t ) ), $pa ); }

add_action( 'wp_ajax_mxas_chat', function () {
	check_ajax_referer( 'mxas' ); if ( ! mxas_ok() ) { wp_send_json_error( 'Kein Zugriff.' ); }
	if ( ! function_exists( 'mxw_claude' ) ) { wp_send_json_error( 'Die KI-Verbindung ist nicht aktiv (Modul Wissens-Assistent).' ); }
	$k = sanitize_key( wp_unslash( $_POST['k'] ?? 'f' ) ); if ( ! in_array( $k, array( 'f', 'r' ), true ) && ! isset( mxas_items()[ $k ] ) ) { $k = 'f'; }
	$tech = sanitize_key( wp_unslash( $_POST['tech'] ?? '' ) ); $ziel = sanitize_key( wp_unslash( $_POST['ziel'] ?? '' ) );
	$q = mb_substr( trim( sanitize_textarea_field( wp_unslash( $_POST['msg'] ?? '' ) ) ), 0, 2000 ); if ( '' === $q ) { wp_send_json_error( 'Schreib bitte etwas.' ); }
	$all = mxas_chats(); $v = isset( $all[ $k ] ) && is_array( $all[ $k ] ) ? $all[ $k ] : array(); $msgs = array();
	foreach ( array_slice( $v, -24 ) as $x ) { $msgs[] = array( 'role' => 'u' === $x['r'] ? 'user' : 'assistant', 'content' => (string) $x['t'] ); }
	while ( $msgs && 'user' !== $msgs[0]['role'] ) { array_shift( $msgs ); }
	$msgs[] = array( 'role' => 'user', 'content' => $q );
	$r = mxw_claude( mxas_system( $k, $q, $tech, $ziel, (int) ( count( $v ) / 2 ) ), $msgs, 1200, 'klartraum' ); if ( empty( $r[0] ) ) { wp_send_json_error( $r[1] ); }
	list( $txt, $pa ) = mxas_pause_trennen( (string) $r[1] ); $neu = null;
	if ( 'r' !== $k && preg_match( '/\[\[UEBUNG:\s*(.+?)\]\]/su', $txt, $mm ) ) {
		$tt = array_map( 'trim', explode( '|', $mm[1] ) ); $txt = trim( preg_replace( '/\[\[UEBUNG:.*?\]\]/su', '', $txt ) );
		if ( count( $tt ) >= 3 && '' !== $tt[0] ) { $pp = mxas_p(); $eid = 'e' . substr( md5( $tt[0] . time() ), 0, 6 ); $pp['eigen'][ $eid ] = array( 'titel' => mb_substr( $tt[0], 0, 80 ), 'text' => mb_substr( $tt[1], 0, 500 ), 'tage' => max( 2, min( 7, (int) $tt[2] ) ), 'grund' => mb_substr( (string) ( $tt[3] ?? '' ), 0, 200 ), 't' => time() ); mxas_psave( $pp ); $neu = $pp['eigen'][ $eid ]['titel']; }
	}
	$v[] = array( 'r' => 'u', 't' => $q ); $v[] = array( 'r' => 'a', 't' => $txt ); $all[ $k ] = array_slice( $v, -80 );
	if ( 'r' === $k && '' !== $tech ) { $all['rs'] = array( 'tech' => $tech, 'ziel' => $ziel, 'item' => sanitize_key( wp_unslash( $_POST['item'] ?? '' ) ) ); }
	update_user_meta( get_current_user_id(), 'mxas_chat', $all );
	wp_send_json_success( array( 'a' => $txt, 'p' => $pa, 'neu' => $neu ) );
} );
add_action( 'wp_ajax_mxas_neu', function () {
	check_ajax_referer( 'mxas' ); if ( ! mxas_ok() ) { wp_send_json_error( 'Kein Zugriff.' ); }
	$k = sanitize_key( wp_unslash( $_POST['k'] ?? 'f' ) ); $all = mxas_chats(); unset( $all[ $k ] ); if ( 'r' === $k ) { unset( $all['rs'] ); } update_user_meta( get_current_user_id(), 'mxas_chat', $all ); wp_send_json_success();
} );
add_action( 'wp_ajax_mxas_save', function () {
	check_ajax_referer( 'mxas' ); if ( ! mxas_ok() ) { wp_send_json_error( 'Kein Zugriff.' ); }
	$p = mxas_p(); $items = mxas_items(); $act = sanitize_key( wp_unslash( $_POST['act'] ?? '' ) ); $id = sanitize_key( wp_unslash( $_POST['id'] ?? '' ) );
	if ( 'done' === $act && isset( $items[ $id ] ) ) { $p['done'][ $id ] = time(); mxas_psave( $p ); wp_send_json_success( array( 'p' => $p ) ); }
	if ( 'undone' === $act ) { unset( $p['done'][ $id ] ); mxas_psave( $p ); wp_send_json_success( array( 'p' => $p ) ); }
	if ( 'tag' === $act && isset( $items[ $id ] ) ) {
		$dt = sanitize_text_field( wp_unslash( $_POST['date'] ?? '' ) ); $ts = preg_match( '/^\d{4}-\d{2}-\d{2}$/', $dt ) ? strtotime( $dt . ' 12:00:00 UTC' ) : 0;
		if ( ! $ts || abs( $ts - time() ) > 2 * DAY_IN_SECONDS ) { wp_send_json_error( 'Ungültiges Datum.' ); }
		$s = max( 0, min( 7, (int) ( $_POST['stufe'] ?? 0 ) ) ); $n = mb_substr( sanitize_textarea_field( wp_unslash( $_POST['note'] ?? '' ) ), 0, 600 );
		$p['log'][ $id ][ $dt ] = array( 's' => $s, 'n' => $n );
		$soll = max( 1, (int) $items[ $id ]['tage'] ); if ( count( $p['log'][ $id ] ) >= $soll ) { $p['done'][ $id ] = time(); }
		mxas_psave( $p ); wp_send_json_success( array( 'p' => $p ) );
	}
	if ( 'rep' === $act ) {
		$s = max( 0, min( 7, (int) ( $_POST['stufe'] ?? 0 ) ) ); $tx = mb_substr( sanitize_textarea_field( wp_unslash( $_POST['text'] ?? '' ) ), 0, 4000 );
		$tech = sanitize_key( wp_unslash( $_POST['tech'] ?? '' ) ); $ziel = sanitize_key( wp_unslash( $_POST['ziel'] ?? '' ) ); $T = mxas_techniken(); $Z = mxas_ziele(); $it = isset( $items[ $id ] ) ? $items[ $id ] : null;
		$titel = ( $it ? $it['titel'] : 'Freie Reise' ) . ( isset( $T[ $tech ] ) ? ' · ' . $T[ $tech ][0] : '' );
		$ev = '';
		if ( function_exists( 'mxw_claude' ) && '' !== trim( $tx ) ) {
			$sys = mxas_charakter() . mxas_wissen() . "\nSie hat gerade eine Reise oder Übung beendet und ihr Protokoll geschrieben. Stufe, die sie angibt: " . ( mxas_stufen()[ $s ] ?? '' ) . ". Antworte in höchstens 4 Sätzen: Was war schon stark, was ist die wahrscheinlichste Bremse, und der eine nächste Schritt. Keine Wertung ihres Erlebens als wahr oder falsch.";
			$r = mxw_claude( $sys, array( array( 'role' => 'user', 'content' => 'Protokoll: ' . $tx ) ), 500, 'klartraum' ); if ( ! empty( $r[0] ) ) { $ev = trim( (string) $r[1] ); }
		}
		$p['rep'][] = array( 't' => time(), 'id' => $id, 'titel' => $titel, 'tech' => $tech, 'ziel' => $ziel, 'stufe' => $s, 'text' => $tx, 'ev' => $ev );
		$p['rep'] = array_slice( $p['rep'], -200 );
		if ( $it && 'reise' === $it['typ'] ) { $p['done'][ $id ] = time(); }
		mxas_psave( $p ); wp_send_json_success( array( 'p' => $p, 'ev' => $ev ) );
	}
	if ( 'quiz' === $act && isset( $items[ $id ] ) && 'pruefung' === $items[ $id ]['typ'] ) {
		$qs = mxas_quiz( $id ); $ant = json_decode( wp_unslash( (string) ( $_POST['ant'] ?? '[]' ) ), true ); $ant = is_array( $ant ) ? $ant : array(); $ok = 0; $fb = array();
		foreach ( $qs as $i => $q ) { $r = isset( $ant[ $i ] ) && (int) $ant[ $i ] === (int) $q[2]; if ( $r ) { $ok++; } $fb[] = array( 'ok' => $r, 'e' => $q[3] ); }
		$best = $ok >= 5; if ( $best ) { $p['done'][ $id ] = time(); mxas_psave( $p ); }
		wp_send_json_success( array( 'p' => $p, 'ok' => $ok, 'n' => count( $qs ), 'best' => $best, 'fb' => $fb ) );
	}
	if ( 'praxis' === $act && isset( $items[ $id ] ) && 'pruefung' === $items[ $id ]['typ'] ) {
		$art = $items[ $id ]['ziel']; $best = false; $msg = '';
		if ( 'praxis_checks' === $art ) { $n = 0; foreach ( $p['log'] as $lg ) { foreach ( (array) $lg as $x ) { if ( (int) $x['s'] >= 3 ) { $n++; } } } $best = $n >= 5; $msg = $best ? 'Bestanden: ' . $n . ' Check-ins mit Stufe 3 oder höher.' : 'Noch nicht: ' . $n . ' von 5 Check-ins mit Stufe 3 oder höher.'; }
		if ( 'praxis_austritt' === $art ) { $m = 0; foreach ( $p['rep'] as $r ) { $m = max( $m, (int) $r['stufe'] ); } foreach ( $p['log'] as $lg ) { foreach ( (array) $lg as $x ) { $m = max( $m, (int) $x['s'] ); } } $best = $m >= 6; $msg = $best ? 'Bestanden: Stufe ' . $m . ' erreicht.' : 'Noch nicht: deine höchste Stufe bisher ist ' . $m . ' von 6.'; }
		if ( $best ) { $p['done'][ $id ] = time(); mxas_psave( $p ); }
		wp_send_json_success( array( 'p' => $p, 'best' => $best, 'msg' => $msg ) );
	}
	if ( 'note' === $act ) { $p['note'][ $id ] = mb_substr( sanitize_textarea_field( wp_unslash( $_POST['note'] ?? '' ) ), 0, 1500 ); mxas_psave( $p ); wp_send_json_success(); }
	wp_send_json_error( 'Unbekannte Aktion.' );
} );
function mxas_opts( $arr, $sel = '' ) { $o = ''; foreach ( $arr as $k => $v ) { $o .= '<option value="' . esc_attr( (string) $k ) . '"' . ( (string) $k === (string) $sel ? ' selected' : '' ) . '>' . esc_html( is_array( $v ) ? $v[0] . ' (' . $v[1] . ')' : $v ) . '</option>'; } return $o; }
function mxas_css() { return <<<'CSS'
<style>
.mxas{box-sizing:border-box;margin:0 0 16px;padding:14px;border-radius:22px;background:#0b0818;border:1.5px solid #8fa0ff;box-shadow:0 0 24px rgba(143,160,255,.22);color:#fff;text-align:left}.mxas *{box-sizing:border-box}
.mxas-k{display:flex;align-items:center;gap:12px;margin:0 0 12px}.mxas-av{flex:none;display:block;width:64px;height:64px;border-radius:50%;border:2px solid #cfd9ff;background-size:cover;background-position:center 25%;box-shadow:0 0 18px rgba(170,190,255,.7)}.mxas-k small{display:block;font-size:.72rem;font-weight:800;letter-spacing:.14em;text-transform:uppercase;color:#bcc9f5}.mxas-k h2{margin:2px 0 0;font-size:1.4rem;line-height:1.15;color:#fff}.mxas-k p{margin:2px 0 0;font-size:.92rem;color:#d9b95f}
.mxas-t{display:flex;gap:6px;margin:0 0 12px;flex-wrap:wrap}.mxas-t button{flex:1 1 auto;padding:9px 12px;border-radius:12px;border:1px solid #3a4778;background:#120c2e;color:#e8edff;font:inherit;font-weight:700;font-size:.92rem;cursor:pointer}.mxas-t button.an{background:#d9b95f;border-color:#d9b95f;color:#1a1405}
.mxas-p{display:none}.mxas-p.an{display:block}
.mxas-c{padding:14px 16px;border-radius:16px;background:#e8edff;color:#1a1740;margin:0 0 12px}.mxas-c h3{margin:0 0 6px;font-size:1.12rem;color:#2b3a86}.mxas-c p{margin:0 0 8px;line-height:1.5}.mxas-c p:last-child{margin-bottom:0}.mxas-c .ub{padding:10px 12px;border-radius:12px;background:#fff;border:1px solid #bcc9f5;margin:8px 0}.mxas-c .ub b{display:block;margin:0 0 2px;color:#3b4fa0;font-size:.8rem;letter-spacing:.06em;text-transform:uppercase}
.mxas-b{display:inline-block;margin:6px 8px 0 0;padding:10px 16px;border-radius:12px;border:0;background:#d9b95f;color:#1a1405;font:inherit;font-weight:800;cursor:pointer}.mxas-b.s{background:#120c2e;border:1px solid #8aa0d8;color:#e8edff}.mxas-b.ok{background:#7fb98a;color:#0b2a16}.mxas-b[disabled]{opacity:.45;cursor:default}
.mxas-st{display:flex;gap:10px;margin:10px 0}.mxas-st div{flex:1;padding:10px 12px;border-radius:12px;background:#fff;border:1px solid #bcc9f5;text-align:center}.mxas-st b{display:block;font-size:1.5rem;color:#2b3a86}.mxas-st span{font-size:.8rem;color:#3b4fa0}
.mxas-2{display:grid;grid-template-columns:300px minmax(0,1fr);gap:12px;align-items:start}.mxas-l{display:flex;flex-direction:column;gap:5px;max-height:70vh;overflow:auto;padding-right:4px}.mxas-l h4{margin:10px 0 2px;font-size:.78rem;letter-spacing:.08em;text-transform:uppercase;color:#d9b95f}.mxas-l button{display:flex;align-items:center;gap:8px;padding:9px 11px;border-radius:12px;border:1px solid #3a4778;background:linear-gradient(180deg,#171030,#0b0818);color:#fff;font:inherit;font-weight:600;font-size:.9rem;text-align:left;cursor:pointer}.mxas-l button.an{border-color:#d9b95f;box-shadow:0 0 14px rgba(217,185,95,.3)}.mxas-l button em{flex:none;width:22px;height:22px;border-radius:50%;display:grid;place-items:center;font-style:normal;font-size:.75rem;background:#120c2e;border:1px solid #8aa0d8;color:#e8edff}.mxas-l button.ok em{background:#7fb98a;border-color:#7fb98a;color:#0b2a16}
.mxas-sel{display:none;width:100%;margin:0 0 10px;padding:11px 12px;border-radius:12px;border:1px solid #8aa0d8;background:#120c2e;color:#fff;font:inherit}
.mxas-d{display:none}.mxas-d.an{display:block}.mxas-dots{display:flex;gap:6px;margin:6px 0 8px}.mxas-dots i{flex:1;height:10px;border-radius:99px;background:#fff;border:1px solid #8aa0d8}.mxas-dots i.on{background:#d9b95f;border-color:#d9b95f}
.mxas-f select,.mxas-f textarea,.mxas-f input{width:100%;margin:4px 0;padding:10px 12px;border-radius:12px;border:1px solid #8aa0d8;background:#fff;color:#1a1740;font:inherit}.mxas-f label{display:block;margin:8px 0 0;font-size:.8rem;font-weight:700;color:#3b4fa0}
.mxas-m{display:flex;flex-direction:column;gap:10px;max-height:56vh;min-height:180px;overflow:auto;padding:4px 2px 8px}.mxas-r{display:flex;gap:10px;align-items:flex-start}.mxas-r.u{justify-content:flex-end}.mxas-r .mxas-av{width:40px;height:40px}.mxas-x{max-width:min(86%,660px);padding:10px 13px;border-radius:16px;font-size:1.02rem;line-height:1.5;white-space:pre-wrap;overflow-wrap:anywhere}.mxas-x.a{background:#e8edff;color:#1a1740;border-bottom-left-radius:4px}.mxas-x.a b{display:block;margin:0 0 3px;font-size:.82rem;color:#3b4fa0}.mxas-x.u{background:#5b34d1;color:#fff;border-bottom-right-radius:4px}
.mxas-in{display:flex!important;flex-direction:row!important;align-items:stretch!important;gap:8px;margin:10px 0 0;width:100%}.mxas-in textarea{background:#120c2e!important;color:#fff!important;-webkit-text-fill-color:#fff!important;caret-color:#fff!important;text-indent:0!important;padding:10px 12px!important;opacity:1!important;flex:1 1 0!important;min-width:0!important;width:auto!important;min-height:64px!important;height:64px;font-size:16px!important;line-height:1.35;resize:none}.mxas-in button{flex:0 0 auto!important;width:auto!important;min-width:84px!important;height:64px!important;padding:0 14px!important;font-size:15px!important;line-height:1!important;margin:0!important}.mxas-in textarea{flex:1;min-height:52px;padding:10px 12px;border-radius:14px;border:1px solid #8aa0d8;background:#120c2e;color:#fff;font:inherit;width:100%}.mxas-in button{flex:none;padding:0 18px;border-radius:14px;border:0;background:#d9b95f;color:#1a1405;font-weight:800;cursor:pointer}
.mxas-pz{margin:8px 0 0;padding:10px 14px;border-radius:14px;background:#120c2e;border:1px solid #d9b95f;color:#f3d27a;font-weight:800;text-align:center}.mxas-pz[hidden]{display:none}
.mxas-ev{margin:10px 0 0;padding:12px 14px;border-radius:14px;background:#fff;border:1px solid #bcc9f5;color:#1a1740;white-space:pre-wrap}
@media(max-width:760px){.mxas{padding:10px}.mxas-2{grid-template-columns:1fr}.mxas-l{max-height:none}.mxas-k h2{font-size:1.2rem}.mxas-av{width:52px;height:52px}.mxas-t button{padding:8px 6px;font-size:.82rem}.mxas-l.pr{display:flex;max-height:240px}}
.mxas-back{display:none}.mxas-kl{display:flex;flex-direction:column;gap:5px;margin:0 0 6px}.mxas-kl>summary{cursor:pointer;list-style:none;display:flex;align-items:center;gap:8px;padding:8px 4px}.mxas-kl>summary::-webkit-details-marker{display:none}.mxas-kl>summary h4{margin:0;flex:1}.mxas-kl .kc{font-size:.78rem;color:#bcc9f5}.mxas-kl>summary:after{content:"▾";color:#d9b95f}.mxas-kl:not([open])>summary:after{content:"▸"}.mxas-l button.ok:after{content:"✓";margin-left:auto;color:#9fe0ad}.mxas-l button.cur{border-color:#d9b95f}.mxas-l button.cur:after{content:"● jetzt dran";margin-left:auto;font-size:.7rem;color:#d9b95f;white-space:nowrap}
@media(max-width:760px){.mxas-p[data-p=plan] .mxas-2>div:last-child{display:none}.mxas-p[data-p=plan].dt .mxas-2>div:last-child{display:block}.mxas-p[data-p=plan].dt .mxas-l{display:none}.mxas-p[data-p=plan].dt .mxas-back{display:inline-block;margin:0 0 10px}}
</style>
CSS;
}
function mxas_js() { return <<<'JS'
(function(){var D=__D__,R=document.getElementById("mxas");if(!R||R.mx)return;R.mx=1;
function $$(s,e){return Array.prototype.slice.call((e||R).querySelectorAll(s))}function q(s,e){return (e||R).querySelector(s)}
function post(a,o){var f=new FormData();f.append("action",a);f.append("_ajax_nonce",D.n);for(var k in o)f.append(k,o[k]);return fetch(D.aj,{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()})}
function ymd(){var d=new Date();return d.getFullYear()+"-"+("0"+(d.getMonth()+1)).slice(-2)+"-"+("0"+d.getDate()).slice(-2)}
function tab(t){$$(".mxas-t button").forEach(function(b){b.classList.toggle("an",b.dataset.t===t)});$$(".mxas-p").forEach(function(p){p.classList.toggle("an",p.dataset.p===t)})}
var cur=D.akt||Object.keys(D.items)[0];
function mob(){return window.matchMedia("(max-width:760px)").matches}
function sel(i,open){cur=i;var P=q("[data-p=plan]");if(open&&mob()&&P){P.classList.add("dt");R.scrollIntoView({block:"start"})}$$("[data-w]").forEach(function(b){b.classList.toggle("an",b.dataset.w===i)});$$("[data-d]").forEach(function(d){d.classList.toggle("an",d.dataset.d===i)});var s=q("#mxas-sel");if(s)s.value=i}
function rend(){var n=0,tot=0,ci=0,id;for(id in D.items){tot++;var ok=!!D.p.done[id];if(ok)n++;var b=q("[data-w=\""+id+"\"]");if(b)b.classList.toggle("ok",ok);var it=D.items[id];if(it.typ==="training"){var lg=D.p.log[id]||{},c=Object.keys(lg).length;ci+=c;var dt=q("[data-dt=\""+id+"\"]");if(dt){dt.innerHTML="";for(var k=0;k<it.tage;k++){var e=document.createElement("i");if(k<c)e.className="on";dt.appendChild(e)}}var h=q("[data-hn=\""+id+"\"]");if(h)h.textContent=c>=it.tage?"Training abgeschlossen. Du kannst weiter eintragen oder zur nächsten Übung gehen.":"Noch "+(it.tage-c)+" Check-in(s) bis zum Abschluss."}var ab=q("[data-ac=\"done:"+id+"\"]");if(ab){ab.textContent=ok?"✓ Erledigt":"Abschließen";ab.classList.toggle("ok",ok)}}
prog();q("[data-stat=erl]").textContent=n+"/"+tot;q("[data-stat=rei]").textContent=D.p.rep.length;q("[data-stat=chk]").textContent=ci;
var l=q("#mxas-rl");l.innerHTML="";D.p.rep.slice().reverse().forEach(function(r,ix){var b=document.createElement("button");b.type="button";b.innerHTML="<em>"+r.stufe+"</em>"+new Date(r.t*1000).toLocaleDateString("de-DE")+" · "+r.titel;b.addEventListener("click",function(){$$("#mxas-rl button").forEach(function(x){x.classList.remove("an")});b.classList.add("an");var v=q("#mxas-rv");v.innerHTML="";var h=document.createElement("h3");h.textContent=r.titel;v.appendChild(h);var p1=document.createElement("p");p1.textContent="Stufe "+r.stufe+": "+D.stufen[r.stufe];v.appendChild(p1);var p2=document.createElement("p");p2.style.whiteSpace="pre-wrap";p2.textContent=r.text||"(kein Text)";v.appendChild(p2);if(r.ev){var e=document.createElement("div");e.className="mxas-ev";e.textContent="Luna: "+r.ev;v.appendChild(e)}});if(ix===0&&!q("#mxas-rl .an"))b.click();l.appendChild(b)});if(!D.p.rep.length){q("#mxas-rv").innerHTML="<p>Noch keine Reise protokolliert. Nach jeder Reise trägst du hier ein, was du erlebt hast.</p>"}}
function prog(){$$(".mxas-kl").forEach(function(d){var t=d.querySelectorAll("button[data-w]").length,n=d.querySelectorAll("button[data-w].ok").length;d.querySelector(".kc").textContent=n+"/"+t})}
function row(M,c,t){var r=document.createElement("div");r.className="mxas-r "+c;var m=document.createElement("div");m.className="mxas-x "+c;if(c==="a"){var i=document.createElement("i");i.className="mxas-av";i.style.backgroundImage="url("+D.img+")";r.appendChild(i);var b=document.createElement("b");b.textContent="Luna";m.appendChild(b)}m.appendChild(document.createTextNode(t));r.appendChild(m);M.appendChild(r);M.scrollTop=M.scrollHeight;return m}
function ask(M,k,txt,extra,cb){var w=row(M,"a","…");var o={msg:txt,k:k};for(var x in extra)o[x]=extra[x];post("mxas_chat",o).then(function(j){var a=j&&j.success?j.data.a:"Das hat leider nicht geklappt: "+(j&&j.data?j.data:"");w.lastChild.textContent=a;if(j&&j.success){D.chat[k]=D.chat[k]||[];D.chat[k].push({r:"u",t:txt},{r:"a",t:a})}M.scrollTop=M.scrollHeight;if(j&&j.success&&j.data.neu){row(M,"a","Ich habe dir eine neue Übung in deinen Lehrplan gesetzt: "+j.data.neu+". Du findest sie nach dem nächsten Neuladen unter Meine eigenen Übungen.")}cb&&cb(j&&j.success?j.data.p:0,!!(j&&j.success))}).catch(function(){w.lastChild.textContent="Keine Verbindung. Bitte noch einmal.";cb&&cb(0,false)})}
/* Gespräch */
var LM=q("#mxas-lm"),LT=q("#mxas-lt"),LS=q("#mxas-ls"),LK=D.akt||Object.keys(D.items)[0],lb=false;
function showL(k){LK=k;q("#mxas-lk").value=k;LM.innerHTML="";var h=D.chat[k]||[];if(!h.length){row(LM,"a",k==="f"?D.begr:(D.hi[k]||D.items[k].titel))}h.forEach(function(x){row(LM,x.r,x.t)})}
function sendL(){var t=LT.value.trim();if(lb||!t)return;lb=true;LS.disabled=true;row(LM,"u",t);LT.value="";ask(LM,LK,t,{},function(){lb=false;LS.disabled=false})}
LS.addEventListener("click",sendL);LT.addEventListener("keydown",function(e){if(e.key==="Enter"&&!e.shiftKey&&window.matchMedia("(hover:hover)").matches){e.preventDefault();sendL()}});
q("#mxas-lk").addEventListener("change",function(){showL(this.value)});
q("#mxas-ln").addEventListener("click",function(){if(!confirm("Neues Gespräch zu diesem Thema beginnen? Das bisherige wird gelöscht."))return;post("mxas_neu",{k:LK}).then(function(){D.chat[LK]=[];showL(LK)})});
/* Reise */
var RM=q("#mxas-rm"),RT=q("#mxas-rt"),RS=q("#mxas-rs"),rb=false,RT_=null,rs=D.rs||null;
function pause(s){clearInterval(RT_);var z=q("#mxas-pz");if(!s){z.hidden=true;return}var t=s;z.hidden=false;z.textContent="Halte still: noch "+t+" Sekunden";RT_=setInterval(function(){t--;if(t<=0){clearInterval(RT_);z.textContent="Wenn du bereit bist, tippe auf Weiter oder schreib, was du erlebst."}else z.textContent="Halte still: noch "+t+" Sekunden"},1000)}
function rview(on){q("#mxas-rset").style.display=on?"none":"block";q("#mxas-rlive").style.display=on?"block":"none"}
function sendR(txt){if(rb||!txt||!rs)return;rb=true;RS.disabled=true;row(RM,"u",txt);pause(0);ask(RM,"r",txt,rs,function(p){rb=false;RS.disabled=false;pause(p)})}
function startR(item){var te=q("#mxas-tech").value,zi=q("#mxas-ziel").value;if(item&&D.items[item]){te=D.items[item].tech||te;zi=D.items[item].ziel||zi;q("#mxas-tech").value=te;q("#mxas-ziel").value=zi}rs={tech:te,ziel:zi,item:item||""};post("mxas_neu",{k:"r"}).then(function(){D.chat.r=[];RM.innerHTML="";rview(true);rb=false;sendR("Ich bin bereit. Bitte beginne mit der Vorbereitung.")})}
q("#mxas-go").addEventListener("click",function(){startR(q("#mxas-rit").value)});
RS.addEventListener("click",function(){var t=RT.value.trim();RT.value="";sendR(t)});RT.addEventListener("keydown",function(e){if(e.key==="Enter"&&!e.shiftKey&&window.matchMedia("(hover:hover)").matches){e.preventDefault();var t=RT.value.trim();RT.value="";sendR(t)}});
q("#mxas-wt").addEventListener("click",function(){sendR("Weiter.")});q("#mxas-zr").addEventListener("click",function(){sendR("Bitte hol mich jetzt zurück.")});
q("#mxas-end").addEventListener("click",function(){q("#mxas-prf").style.display="block";q("#mxas-prf").scrollIntoView({behavior:"smooth",block:"center"})});
q("#mxas-psv").addEventListener("click",function(){var b=this;b.disabled=true;post("mxas_save",{act:"rep",id:rs&&rs.item||"",tech:rs&&rs.tech||"",ziel:rs&&rs.ziel||"",stufe:q("#mxas-pst").value,text:q("#mxas-ptx").value}).then(function(j){b.disabled=false;if(j&&j.success){D.p=j.data.p;rend();var e=q("#mxas-pev");e.textContent=j.data.ev?"Luna: "+j.data.ev:"Gespeichert.";e.style.display="block";q("#mxas-ptx").value="";post("mxas_neu",{k:"r"}).then(function(){D.chat.r=[];rs=null})}else alert("Das hat nicht geklappt.")})});
q("#mxas-pnew").addEventListener("click",function(){q("#mxas-prf").style.display="none";q("#mxas-pev").style.display="none";rview(false)});
/* Plan, Navigation */
$$(".mxas-t button").forEach(function(b){b.addEventListener("click",function(){if(b.dataset.t==="plan"){var P=q("[data-p=plan]");if(P)P.classList.remove("dt")}tab(b.dataset.t)})});$$("[data-back]").forEach(function(b){b.addEventListener("click",function(){var P=q("[data-p=plan]");if(P)P.classList.remove("dt");R.scrollIntoView({block:"start"})})});
$$("[data-w]").forEach(function(b){b.addEventListener("click",function(){sel(b.dataset.w,true)})});q("#mxas-sel").addEventListener("change",function(){sel(this.value,true)});
$$("[data-go]").forEach(function(b){b.addEventListener("click",function(){var g=b.dataset.go.split(":");if(g[0]==="luna"){showL(g[1]||D.akt);tab("luna")}else if(g[0]==="reise"){tab("reise");if(g[1]){q("#mxas-rit").value=g[1];startR(g[1])}}else if(g[0]==="plan"){sel(g[1],true);tab("plan")}R.scrollIntoView({behavior:"smooth",block:"start"})})});
$$("[data-ac]").forEach(function(b){b.addEventListener("click",function(){var g=b.dataset.ac.split(":");post("mxas_save",{act:D.p.done[g[1]]?"undone":"done",id:g[1]}).then(function(j){if(j&&j.success){D.p=j.data.p;rend()}})})});
$$("[data-ci]").forEach(function(b){b.addEventListener("click",function(){var i=b.dataset.ci,d=q("[data-d=\""+i+"\"]");post("mxas_save",{act:"tag",id:i,date:ymd(),stufe:q(".ci-s",d).value,note:q(".ci-n",d).value}).then(function(j){if(j&&j.success){D.p=j.data.p;q(".ci-n",d).value="";rend()}else alert("Das hat nicht geklappt.")})})});
$$("[data-nt]").forEach(function(a){a.addEventListener("blur",function(){var s=a.parentNode.querySelector("small");post("mxas_save",{act:"note",id:a.dataset.nt,note:a.value}).then(function(j){s.textContent=j&&j.success?"Gespeichert":"Das hat nicht geklappt."})})});
function buildQ(){for(var id in D.quiz){var c=q("[data-qz=\""+id+"\"]");if(!c)continue;D.quiz[id].forEach(function(it,i){var d=document.createElement("div");d.className="mxas-f";var b=document.createElement("b");b.textContent=(i+1)+". "+it.q;d.appendChild(b);var s=document.createElement("select");s.setAttribute("data-q",i);var o0=document.createElement("option");o0.value="-1";o0.textContent="Antwort wählen";s.appendChild(o0);it.o.forEach(function(t,k){var o=document.createElement("option");o.value=k;o.textContent=t;s.appendChild(o)});d.appendChild(s);c.appendChild(d)})}}
buildQ();
$$("[data-pr]").forEach(function(b){b.addEventListener("click",function(){var id=b.dataset.pr,m=q("[data-pm=\""+id+"\"]"),o={id:id};if(D.quiz[id]){var a=[];$$("[data-qz=\""+id+"\"] select").forEach(function(s){a.push(parseInt(s.value,10))});if(a.indexOf(-1)>=0){m.textContent="Bitte beantworte alle Fragen.";return}o.act="quiz";o.ant=JSON.stringify(a)}else o.act="praxis";b.disabled=true;post("mxas_save",o).then(function(j){b.disabled=false;if(j&&j.success){D.p=j.data.p;rend();m.textContent=j.data.msg?j.data.msg:(j.data.best?"Bestanden: "+j.data.ok+" von "+j.data.n+" richtig.":"Noch nicht bestanden: "+j.data.ok+" von "+j.data.n+" richtig. Lies die Lehrtexte noch einmal und versuch es erneut.")}else m.textContent="Das hat nicht geklappt."})})});
sel(cur);rend();prog();var cb=q("[data-w=\""+D.akt+"\"]");if(cb)cb.classList.add("cur");if(mob())$$(".mxas-kl").forEach(function(d){if(!d.getAttribute("data-akt"))d.open=false});showL(D.akt||Object.keys(D.items)[0]);
if(rs&&(D.chat.r||[]).length){RM.innerHTML="";D.chat.r.forEach(function(x){row(RM,x.r,x.t)});rview(true)}else rview(false);
})();
JS;
}
function mxas_html() {
	if ( ! mxas_ok() ) { return ''; }
	$kl = mxas_klassen(); $p = mxas_p(); $items = mxas_items(); $chat = mxas_chats(); $akt = mxas_aktuell();
	$img = esc_url( plugins_url( 'img/luna-gesicht.jpg', MXC_FILE ) ); $T = mxas_techniken(); $Z = mxas_ziele(); $S = mxas_stufen();
	$rs = isset( $chat['rs'] ) && is_array( $chat['rs'] ) ? $chat['rs'] : null; unset( $chat['rs'] );
	$im = array(); foreach ( $items as $id => $it ) { $im[ $id ] = array( 'typ' => $it['typ'], 'titel' => $it['titel'], 'tage' => $it['tage'], 'ziel' => $it['ziel'], 'tech' => $it['tech'] ); }
	$nm = mxas_name(); $hi = array(); foreach ( $items as $id => $it ) { $hi[ $id ] = mxas_hallo( $it, $kl[ $it['klasse'] ][0] ); }
	$begr = ( 'du' !== $nm ? 'Willkommen, ' . $nm . '.' : 'Willkommen.' ) . ' Ich bin Luna, deine Lehrerin, und das hier ist dein Einzelunterricht: Du lernst Schritt für Schritt, deinen Körper zu verlassen und eine Astralreise wirklich zu erleben. Der Lehrplan hat 8 Klassen, von Sicherheit und Grundlagen über Entspannung, Gedankenstille und Vibration bis zu den Austrittstechniken und den ersten Reisen.'
		. ( '' !== $akt && isset( $items[ $akt ] ) ? ' Als Nächstes dran ist: ' . $items[ $akt ]['titel'] . ' (' . $kl[ $items[ $akt ]['klasse'] ][0] . '). Du kannst dort weitermachen oder mich frei etwas fragen.' : '' )
		. ' Wo stehst du gerade: Hast du schon etwas erlebt (Schweben, Vibrationen, Schlafstarre), oder fangen wir ganz vorn an?';
	$quiz = array(); foreach ( array( 'g_p', 'v_p' ) as $qid ) { foreach ( mxas_quiz( $qid ) as $q ) { $quiz[ $qid ][] = array( 'q' => $q[0], 'o' => $q[1] ); } }
	$js = array( 'aj' => admin_url( 'admin-ajax.php' ), 'n' => wp_create_nonce( 'mxas' ), 'items' => $im, 'p' => $p, 'chat' => (object) $chat, 'akt' => $akt, 'stufen' => $S, 'img' => $img, 'begr' => $begr, 'hi' => (object) $hi, 'rs' => $rs, 'quiz' => $quiz );
	$h = mxas_css() . '<div class="mxas" id="mxas"><div class="mxas-k"><i class="mxas-av" style="background-image:url(' . $img . ')"></i><div><small>Mentor Portal</small><h2>Astralreisen mit Luna</h2><p>Deine Reise aus dem Körper</p></div></div>';
	$h .= '<div class="mxas-t"><button type="button" class="an" data-t="start">Start</button><button type="button" data-t="plan">Lehrplan</button><button type="button" data-t="reise">Reise</button>'
		. ( function_exists( 'mxan_tabs_buttons' ) ? mxan_tabs_buttons() : '' ) . '<button type="button" data-t="luna">Mit Luna sprechen</button><button type="button" data-t="prot">Protokoll</button></div>';
	$nx = '' !== $akt ? $items[ $akt ]['titel'] : '';
	$h .= '<div class="mxas-p an" data-p="start"><div class="mxas-c"><h3>Eine Astralreise erleben</h3><p>Luna führt dich in 8 Klassen vom sicheren Zurückkommen über Entspannung, Gedankenstille und Vibration bis zur geführten Reise live. Jede Klasse hat Lektionen, Trainings mit Check-in und am Ende echte Reisen.</p><p><b>Jede Stufe des Lösens zählt: schwer, Wärme, Vibration, Schweben, Teilaustritt, Austritt, Reise.</b></p>'
		. '<div class="mxas-st"><div><b data-stat="erl">0</b><span>Schritte erledigt</span></div><div><b data-stat="chk">0</b><span>Check-ins</span></div><div><b data-stat="rei">0</b><span>Reisen protokolliert</span></div></div>'
		. ( '' !== $nx ? '<button type="button" class="mxas-b" data-go="plan:' . esc_attr( $akt ) . '">Weitermachen: ' . esc_html( $nx ) . '</button>' : '' )
		. '<button type="button" class="mxas-b s" data-go="reise:">Reise live starten</button><button type="button" class="mxas-b s" data-go="luna:f">Mit Luna sprechen</button></div></div>';
	// Lehrplan
	$h .= '<div class="mxas-p" data-p="plan">' . ( function_exists( 'mxlp_liste_html' ) ? mxlp_liste_html( 'astral' ) : '' ) . '<select class="mxas-sel" id="mxas-sel" aria-label="Lehrplan">';
	foreach ( $kl as $kid => $k ) { $h .= '<optgroup label="' . esc_attr( $k[0] ) . '">'; foreach ( $k[2] as $id => $x ) { $h .= '<option value="' . esc_attr( $id ) . '">' . esc_html( $x[1] ) . '</option>'; } $h .= '</optgroup>'; }
	$h .= '</select><div class="mxas-2"><div class="mxas-l">';
	foreach ( $kl as $kid => $k ) { $h .= '<details class="mxas-kl" open' . ( isset( $items[ $akt ] ) && $items[ $akt ]['klasse'] === $kid ? ' data-akt="1"' : '' ) . '><summary><h4>' . esc_html( $k[0] ) . '</h4><span class="kc"></span></summary>'; foreach ( $k[2] as $id => $x ) { $h .= '<button type="button" data-w="' . esc_attr( $id ) . '"><em>' . ( 'lektion' === $x[0] ? '✎' : ( 'training' === $x[0] ? '↻' : ( 'reise' === $x[0] ? '✦' : ( 'pruefung' === $x[0] ? '⚑' : '★' ) ) ) ) . '</em>' . esc_html( $x[1] ) . '</button>'; } $h .= '</details>'; }
	$h .= '</div><div><button type="button" class="mxas-b s mxas-back" data-back="1">← Alle Lektionen</button>';
	foreach ( $kl as $kid => $k ) { foreach ( $k[2] as $id => $x ) {
		$typ = array( 'lektion' => 'Lektion', 'training' => 'Training (' . (int) $x[3] . ' Check-ins)', 'reise' => 'Reise live', 'auswertung' => 'Auswertung', 'pruefung' => 'Meilenstein' );
		$h .= '<div class="mxas-d" data-d="' . esc_attr( $id ) . '"><div class="mxas-c"><small style="color:#3b4fa0;font-weight:800;letter-spacing:.06em;text-transform:uppercase">' . esc_html( $k[0] . ' · ' . $typ[ $x[0] ] ) . '</small><h3>' . esc_html( $x[1] ) . '</h3><p>' . esc_html( $x[2] ) . '</p>';
		$lt = mxas_lehrtexte()[ $id ] ?? ''; if ( '' !== $lt ) { $h .= '<div class="ub"><b>Lehrtext</b>' . nl2br( esc_html( $lt ) ) . '</div>'; }
		if ( 'pruefung' === $x[0] ) { $h .= '<div class="mxas-qz" data-qz="' . esc_attr( $id ) . '"></div><button type="button" class="mxas-b" data-pr="' . esc_attr( $id ) . '">' . ( 'quiz' === $x[4] ? 'Prüfung abgeben' : 'Meilenstein prüfen' ) . '</button><p class="mxas-pm" data-pm="' . esc_attr( $id ) . '" style="margin-top:8px;font-weight:700;color:#2b3a86"></p>'; }
		if ( 'training' === $x[0] ) {
			$h .= '<div class="mxas-dots" data-dt="' . esc_attr( $id ) . '"></div><div class="mxas-f"><label>Welche Stufe hast du heute erreicht?</label><select class="ci-s">' . mxas_opts( $S ) . '</select><label>Notiz (was hast du gespürt oder gesehen?)</label><textarea class="ci-n" rows="2" maxlength="600"></textarea></div><button type="button" class="mxas-b" data-ci="' . esc_attr( $id ) . '">Heute eintragen</button><p class="hn" data-hn="' . esc_attr( $id ) . '" style="margin-top:8px;font-size:.85rem;color:#3b4fa0"></p>';
		}
		if ( 'reise' === $x[0] ) { $h .= '<button type="button" class="mxas-b" data-go="reise:' . esc_attr( $id ) . '">Reise jetzt starten</button>'; }
		if ( 'training' === $x[0] && function_exists( 'mxan_train_html' ) ) { $h .= mxan_train_html( $id ); }
		$h .= '<button type="button" class="mxas-b s" data-go="luna:' . esc_attr( $id ) . '">Mit Luna darüber sprechen</button>';
		if ( in_array( $x[0], array( 'lektion', 'auswertung' ), true ) ) { $h .= '<button type="button" class="mxas-b s" data-ac="done:' . esc_attr( $id ) . '">Abschließen</button>'; }
		$h .= '</div></div>';
	} }
	$h .= '</div></div></div>';
	// Reise
	$ri = '<option value="">Freie Reise</option>'; foreach ( $items as $id => $it ) { if ( 'reise' === $it['typ'] ) { $ri .= '<option value="' . esc_attr( $id ) . '">' . esc_html( $it['titel'] ) . '</option>'; } }
	$h .= '<div class="mxas-p" data-p="reise">' . ( function_exists( 'mxan_reise_html' ) ? mxan_reise_html() : '' ) . '<div id="mxas-rset"><div class="mxas-c mxas-f"><h3>Geführte Reise live</h3><p>Luna führt dich in Echtzeit, Schritt für Schritt, von der Vorbereitung bis zur Rückkehr. Lege dich bequem hin, mach das Licht aus und stell das Handy still.</p><label>Reise aus dem Lehrplan</label><select id="mxas-rit">' . $ri . '</select><label>Austrittstechnik</label><select id="mxas-tech">' . mxas_opts( $T ) . '</select><label>Ziel der Reise</label><select id="mxas-ziel">' . mxas_opts( $Z ) . '</select><button type="button" class="mxas-b" id="mxas-go">Reise beginnen</button></div></div>'
		. '<div id="mxas-rlive" style="display:none"><div class="mxas-m" id="mxas-rm"></div><div class="mxas-pz" id="mxas-pz" hidden></div><div class="mxas-in"><textarea id="mxas-rt" maxlength="2000" placeholder="Schreib Luna, was du erlebst …"></textarea><button type="button" id="mxas-rs">Senden</button></div><div><button type="button" class="mxas-b" id="mxas-wt">Weiter</button><button type="button" class="mxas-b s" id="mxas-zr">Zurückholen</button><button type="button" class="mxas-b s" id="mxas-end">Beenden und Protokoll</button></div>'
		. '<div class="mxas-c mxas-f" id="mxas-prf" style="display:none;margin-top:10px"><h3>Dein Protokoll</h3><label>Welche Stufe hast du erreicht?</label><select id="mxas-pst">' . mxas_opts( $S ) . '</select><label>Was hast du erlebt?</label><textarea id="mxas-ptx" rows="5" maxlength="4000"></textarea><button type="button" class="mxas-b" id="mxas-psv">Speichern</button><div class="mxas-ev" id="mxas-pev" style="display:none"></div><button type="button" class="mxas-b s" id="mxas-pnew">Neue Reise</button></div></div></div>';
	// Luna sprechen
	$lk = ''; foreach ( $kl as $kid => $k ) { $lk .= '<optgroup label="' . esc_attr( $k[0] ) . '">'; foreach ( $k[2] as $id => $x ) { $lk .= '<option value="' . esc_attr( $id ) . '">' . esc_html( $x[1] ) . '</option>'; } $lk .= '</optgroup>'; }
	$h .= '<div class="mxas-p" data-p="luna"><select class="mxas-sel" id="mxas-lk" style="display:block">' . $lk . '</select><div class="mxas-m" id="mxas-lm"></div><div class="mxas-in"><textarea id="mxas-lt" maxlength="2000" placeholder="Schreib Luna …"></textarea><button type="button" id="mxas-ls">Senden</button></div><button type="button" class="mxas-b s" id="mxas-ln">Neues Gespräch zu diesem Thema</button></div>';
	// Protokoll
	$h .= '<div class="mxas-p" data-p="prot"><div class="mxas-2"><div class="mxas-l pr" id="mxas-rl"></div><div class="mxas-c" id="mxas-rv"></div></div></div></div>';
	if ( function_exists( 'mxan_panel' ) ) { $h = str_replace( '</div></div>', '</div></div>', $h ); $h = preg_replace( '/<\/div>$/', '', $h ); foreach ( array( 'nacht', 'ueben', 'weg' ) as $t ) { $h .= '<div class="mxas-p" data-p="' . $t . '">' . mxan_panel( $t ) . '</div>'; } $h .= '</div>'; }
	$o = $h . '<script>' . str_replace( '__D__', wp_json_encode( $js ), mxas_js() ) . '</script>';
	if ( function_exists( 'mxan_js' ) ) { $o = mxan_nacht_css() . $o . '<script>' . str_replace( '__D__', mxan_js_data(), mxan_js() ) . '</script>'; }
	return $o;
}
