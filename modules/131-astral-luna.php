<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
/**
 * Astralreisen mit Luna (seit 1.714.0, neu geordnet in 1.1008.0). Liegt unter der Kachel Astralreisen im Mentor Portal.
 * Vier Reiter: Start, Kurs (8 Kapitel, Gespräch mit Luna in der Lektion), Üben (Nacht, Reisen, Training am Tag), Erkenntnisse (Protokoll, Check-ins, Auswertung).
 * Die Kennungen der Lektionen und Übungen (d0, a22 …) bleiben fest, daran hängt der Fortschritt. Lehrtexte: data/astral-lehrtexte.php.
 * Übungen: Titel und Text sind von Lea eingesprochen (Zuordnung über den genauen Wortlaut). Wer einen Übungstext ändert, trägt den gesprochenen Wortlaut in mxas_sprech() ein.
 */
function mxas_ok() { return is_user_logged_in() && ! ( function_exists( 'mxp_bald' ) && mxp_bald( 'astral' ) ) && ( current_user_can( 'manage_options' ) || ( function_exists( 'mxp_ok' ) && mxp_ok() ) ); } // seit 1.731.0: offen für alle mit Mentor Portal
function mxas_klassen_basis() {
	$z = mxas_lehre(); $L = function ( $t, $id ) use ( $z ) { return array( 'lektion', $t, (string) ( $z[ $id ]['z'] ?? '' ), 0 ); };
	$T = function ( $t, $x, $d ) { return array( 'training', $t, $x, $d ); };
	$R = function ( $t, $x, $ziel, $tech ) { return array( 'reise', $t, $x, 0, $ziel, $tech ); };
	$A = function ( $t ) { return array( 'auswertung', $t, 'Hier siehst du deine Übungen im Vergleich. Schau, was dich am weitesten getragen hat, und besprich es mit Luna, wenn du magst.', 0 ); };
	return array(
		'k0' => array( 'Kapitel 1: Ankommen', 'Du weißt, wo du stehst, was dich bremst und wie du sicher zurückkommst.', array(
			'd0' => $L( 'So läuft der Kurs', 'd0' ),
			'd1' => $L( 'Dein Startpunkt', 'd1' ),
			'd2' => $L( 'Körper, Zeit und Raum', 'd2' ),
			'd3' => $L( 'Durch die Angst hindurch', 'd3' ),
			'd4' => $T( 'Dein Rückkehr-Anker', 'Du entwickelst einen persönlichen Anker aus einem Wort, einer kleinen Geste und einem Körpergefühl (zum Beispiel Hand aufs Herz, Wort „zurück“, Füße spüren). Übe ihn tagsüber mehrmals und beim Einschlafen. Jede Reise beginnt und endet mit ihm. Worauf achten: Er muss sich in einer Sekunde abrufen lassen.', 3 ),
		) ),
		'k1' => array( 'Kapitel 2: Grundlagen', 'Du verstehst, was eine Astralreise ist und was dich dabei erwartet.', array(
			'g1' => $L( 'Was ist eine Astralreise?', 'g1' ),
			'gk' => $L( 'Deine vier Körper', 'gk' ),
			'g3' => $L( 'Die Ebenen', 'g3' ),
			'gu' => $L( 'Astralreise oder Klartraum?', 'gu' ),
			'g2' => $L( 'Die Schwelle und die Schlafstarre', 'g2' ),
			'g4' => $L( 'Die Stufen des Lösens', 'g4' ),
			'gs' => $L( 'Silberschnur und alte Geschichten', 'gs' ),
			'g5' => $L( 'Erinnern und festhalten', 'g5' ),
		) ),
		'k2' => array( 'Kapitel 3: Den Körper loslassen', 'Dein Körper lernt, tief loszulassen, ohne dass du einschläfst.', array(
			'rl' => $L( 'Der Körper schläft ein', 'rl' ),
			'r1' => $T( 'Progressive Entspannung', 'Liege bequem. Spanne nacheinander Füße, Waden, Oberschenkel, Gesäß, Bauch, Hände, Arme, Schultern, Gesicht je 5 Sekunden an und lass dann ganz los. Spür den Unterschied. Worauf achten: Beim Loslassen bewusst „fallen lassen“.', 3 ),
			'r4' => $T( 'Der 20-Minuten-Körperscan', 'Wandere mit der Aufmerksamkeit vom Scheitel bis zu den Zehen und zurück, je Körperteil ein paar Atemzüge. Nicht entspannen wollen, nur wahrnehmen. Wenn du abdriftest, kehre sanft zur letzten Stelle zurück.', 3 ),
			'r2' => $T( 'Atem verlängern', 'Atme 4 Sekunden ein und 6 Sekunden aus, 5 Minuten lang, ohne zu pressen. Das längere Ausatmen beruhigt das Nervensystem und macht den Körper schwer.', 3 ),
			'r3' => $T( 'Schwere und Wärme', 'Sag dir langsam: „Mein rechter Arm ist schwer und warm“, dann linker Arm, Beine, Rumpf. Stell es dir nicht nur vor, lass es geschehen. Ziel: ein spürbares Schweregefühl in allen Gliedern.', 3 ),
			'r5' => $T( 'Tägliche Achtsamkeit', 'Täglich 3 bis 5 Minuten nur wahrnehmen: Atem, Körper, Geräusche. Das trainiert die Wachheit, die später im Grenzzustand gebraucht wird. Behalte sie auch nach dem Kurs bei.', 7 ),
			'r6' => $T( 'Hypnagoge Bilder beobachten', 'Liege mit geschlossenen Augen und schau auf die Dunkelheit hinter den Lidern. Beobachte Punkte, Muster, Farben oder Bilder, die von selbst auftauchen, ohne einzugreifen. Das ist der Rohstoff der Schwelle.', 3 ),
		) ),
		'k3' => array( 'Kapitel 4: Den Geist wach halten', 'Du bleibst wach, während dein Körper einschläft.', array(
			'w1' => $L( 'Geist wach, Körper schlafend', 'w1' ),
			'w2' => $T( 'Atemzählen', 'Zähle beim Einschlafen die Atemzüge von eins bis zehn und beginne dann wieder bei eins. Verzählst du dich, beginne neu. Ziel: möglichst lange wach bleiben, während der Körper schwer wird.', 3 ),
			'w3' => $T( 'Gedankenstille: die reine Zeit', 'Sitz oder liege still und denke kein einziges Wort und kein inneres Bild. Taucht eines auf, beginnt die Uhr von vorn. Eine bis drei Minuten reine Zeit sind ein großer Erfolg und der stärkste Hebel für den Austritt. Gehst du auch den Kurs Dissoziation mit Cognitus, ergänzen sich beide Übungen.', 5 ),
			'w4' => $T( 'Dissoziatives Blinzeln', 'Augen schließen, Hände gefaltet auf der Brust. Drei Minuten jeden Gedanken sofort wegblinzeln, dann drei Minuten nichts tun und der Ruhe nachspüren, im Wechsel, etwa 20 Minuten. Das trainiert, den Gedankenfluss zu unterbrechen.', 3 ),
			'w5' => $T( 'Lichtpunkt-Fixierung', 'In einem dunklen Raum ein kleines Licht in einigen Metern Entfernung fixieren, ohne zu denken, ohne nachzufixieren und mit möglichst wenig Blinzeln. Stell dir vor, das Licht wird nach innen gezogen. Es entsteht oft eine Glocke, die den Alltag dämpft. Augen nicht überanstrengen.', 3 ),
			'w6' => $T( 'Dunkle Spots: der Fleck als Tor', 'Schau mit weichem Blick in die Dunkelheit hinter den Lidern und beobachte dunklere Flecken. Lass sie wachsen, bis sie sich wie ein Tor anfühlen, ohne zu starren.', 3 ),
			'wn' => $L( 'Die Mitte der Nacht', 'wn' ),
			'a22' => $T( 'Probenacht: dein erster Versuch', 'Eine Nacht mit der Wellen-Treppe: Wecker nach etwa 5 Stunden, 20 Minuten wach, dann die Wellen-Treppe unter „Üben“ starten. Morgens trägst du im Morgen-Interview ein, wie weit du gekommen bist, damit ist die Probenacht erledigt. So siehst du früh, wo es bei dir hakt.', 1 ),
			'a12' => $T( 'Wecker-Nacht', 'Wecker nach etwa 5 Stunden Schlaf, 20 Minuten wach bleiben und etwas Leichtes lesen, dann zurück ins Bett, Körper loslassen und mit wachem Geist wieder einschlafen. Nimm dazu die Technik, die dir am besten liegt. Unter „Üben“ rechnet dir der Weck-Rechner deine Zeiten aus.', 2 ),
			'w7' => $A( 'Auswertung: Was hält dich wach?' ),
		) ),
		'k4' => array( 'Kapitel 5: Die Vibration', 'Du löst die Vibration aus und lässt sie ruhig durch dich hindurch.', array(
			'v1' => $L( 'Was die Vibration ist', 'v1' ),
			'v3' => $T( 'Atem-Wellen', 'Stell dir vor, mit dem Einatmen steigt eine Welle von den Füßen zum Kopf, mit dem Ausatmen fließt sie zurück. Lass die Wellen schneller und stärker werden, bis es im Körper kribbelt oder pulsiert.', 3 ),
			'v4' => $T( 'Inneres Summen (Resonanz)', 'Summe innerlich (ohne Laut) einen tiefen Ton, spür, wie er den ganzen Körper zum Mitschwingen bringt, und verstärke das Mitschwingen. Das ist eine Variante der Resonanz-Abstimmung aus der Monroe-Tradition.', 3 ),
			'v2' => $T( 'Energieball im Bauch', 'Spür im Bauch einen warmen Ball. Lass ihn mit jedem Atemzug größer werden, kreisen und durch den ganzen Körper strahlen. Nicht vorstellen müssen, sondern fühlen, was da schon ist.', 3 ),
			'v5' => $T( 'Schaukel und Beben', 'Lass in der Vorstellung den Raum sanft beben, vom Boden durch deine Füße in den Körper. Oder schwinge innerlich wie auf einer Schaukel hin und her, immer weiter. Beides erleichtert das Lösen. Sanft halten.', 3 ),
			'v8' => $T( 'Nada: der innere Klang', 'Lausche in der Stille dem hohen, feinen Ton in deinem Inneren und folge ihm, bis er alles ausfüllt. Übst du täglich, wird er zum Anker für den Zustand. Notiere, ob der Ton stärker wurde. Geführt findest du die Übung unter „Üben“ beim Klang-Anker.', 5 ),
			'v6' => $T( 'Vibration halten und durchlassen', 'Wenn die Vibration auftritt (aus einer der Übungen oder von selbst): nicht verspannen, nicht freuen, nicht erschrecken. Atme ruhig weiter und beobachte, wie sie sich ausbreitet. Notiere, wie lange du sie halten konntest.', 3 ),
			'v7' => $A( 'Auswertung: Was löst sie aus?' ),
		) ),
		'k5' => array( 'Kapitel 6: Der Austritt', 'Du findest die zwei Techniken, die dich hinaustragen.', array(
			'a1' => $L( 'Wie du deine Technik findest', 'a1' ),
			'x7' => $L( 'Zwei Türen, eine Schwelle', 'x7' ),
			'a15' => $T( 'Die Sternenfeld-Technik', 'Abgedunkelter Raum, Rückenlage, Körper entspannt (zum Beispiel zählend von 100 abwärts durch alle Körperteile). Dann Aufmerksamkeit ganz weg vom Körper: Schau auf die tausend kleinen Lichtpunkte hinter den Lidern. Stell dir vor, es sind Sterne und du fliegst in einem Raumschiff durch sie hindurch, Schicht für Schicht auf ein Licht zu. So wenig denken wie möglich. Das Ziel ist, Körper und Zimmer zu vergessen. Dann kommt der Wechsel oft plötzlich.', 4 ),
			'a3' => $T( 'Roll-out', 'In der Vibration oder tiefen Schwere: roll dich im Geist langsam zur Seite aus dem Körper, wie aus einer Matratze, und lande neben dem Bett.', 3 ),
			'a2' => $T( 'Das Seil', 'Stell dir ein Seil vor, das über dir hängt. Greife es im Geist und ziehe dich Hand über Hand daran nach oben, so klar wie möglich spürbar. Der Körper bleibt liegen. Nicht zu fest zerren, ziehen lassen.', 3 ),
			'a10' => $T( 'Phasing', 'Schau auf die Dunkelheit hinter den Lidern und lass Bilder auftauchen. Statt sie zu betrachten, verschiebe deine Wahrnehmung in sie hinein, wie in eine Szene, die du betrittst.', 3 ),
			'a4' => $T( 'Lift-out', 'Spür, wie dein Astralkörper leichter wird als der Körper und senkrecht nach oben aus ihm herausschwebt, wie ein Ballon. Kein Ziehen, nur wachsende Leichtigkeit.', 3 ),
			'a5' => $T( 'Fahrstuhl', 'Stell dir einen Fahrstuhl vor, der Stockwerk für Stockwerk nach oben fährt. Mit jedem Stockwerk wirst du leichter. Oben öffnet sich die Tür zu einem Ort deiner Wahl.', 3 ),
			'a6' => $T( 'Der 3D-Raum', 'Stell dir dein Zimmer dreidimensional vor, Zentimeter für Zentimeter, mit Geräuschen und Gerüchen. Dreh das Bild in Gedanken, bis es sich wirklich anfühlt, und gehe dann hinein.', 3 ),
			'a7' => $T( 'Phantom-Bewegung', 'Bewege im Geist einen Finger oder Arm ganz fein, ohne den Körper zu bewegen. Spür die Bewegung nur innen und vergrößere sie langsam. Gehe so weit, bis du ein Gefühl von „zweiter Hand“ hast.', 3 ),
			'a9' => $T( 'Punkt-Verschiebung', 'Verlege deine Aufmerksamkeit bewusst weg vom Kopf: in die Fußspitzen, die Zimmerecke, einen Punkt in zwei Metern Höhe. Dein Ich-Punkt wandert mit. Halte ihn dort.', 3 ),
			'a11' => $T( 'Der Dissoziations-Sprung', 'Nach der reinen Zeit (eine bis drei Minuten ohne Wort und Bild) setzt du eine einzige klare Absicht: „Ich löse mich jetzt“, ohne etwas dazu zu denken. Die gestaute Energie trägt dich. Danach komm ganz zurück: Trink etwas, beweg dich, spür deine Füße.', 3 ),
			'a16' => $T( 'Dunkle Spots: Lichtpunkte halten', 'In völliger Dunkelheit entspannen und die Schwärze hinter den Lidern beobachten: Muster, Formen, aufblitzende Punkte. Lenke deine ganze Aufmerksamkeit auf einen Punkt, wenn er auftaucht, ohne die Augen zu bewegen. Ruhig, nicht gierig.', 3 ),
			'a17' => $T( 'Schlaftäuschung', 'Erinnere dich daran, wie du als Kind so getan hast, als würdest du schlafen, wenn jemand ins Zimmer sah. Hol dieses Gefühl so deutlich wie möglich zurück und übertrage es auf jetzt: Der Körper soll glauben, du schläfst tief. Wichtig: Nicht bewegen und nicht zur Seite drehen. Wer schläft, dreht sich nicht.', 3 ),
			'a18' => $T( 'Das Erdbeben: die Stille davor', 'In Stille und Dunkelheit stell dir die Ruhe vor einem Erdbeben vor: Jeden Moment fängt alles an zu beben, Haus, Bett, Körper. Spür diese gespannte, wartende Stille so deutlich wie möglich. Oft kommt dann tatsächlich ein Vibrieren. Dann ruhig weiteratmen und durchlassen.', 3 ),
			'a19' => $T( 'Die Wiederverbindung', 'Erinnere dich im entspannten Zustand an eine deiner intensivsten Erfahrungen mit dem Lösen oder Schweben. Ruf das Gefühl nach dem Austritt zurück: Losgelöstheit, Nähe zu deinem Astralkörper. Steigere dich hinein, bis es sich wieder einstellt.', 3 ),
			'a20' => $T( 'Die Projektions-Methode (Schreibtisch)', 'Am Tag: Setz dich an einen Platz in deinem Zimmer (zum Beispiel den Schreibtisch), berühre jeden Gegenstand und präge dir jedes Detail ein. Abends im Bett, tief entspannt: Stell dir vor, du sitzt dort und berührst alles wieder, ganz nah wie mit einem Zoom. Nicht an Körper oder Vibrationen denken, nur diese eine Übung.', 4 ),
			'a13' => $T( 'Gleichmäßige Klänge', 'Mit Kopfhörern gleichmäßige Töne oder ein ruhiges Summen (zum Beispiel binaurale Klänge) hören, während du entspannst und wach bleibst. Der Klang gibt dem Geist etwas zum Halten. Lautstärke niedrig.', 3 ),
			'a8' => $T( 'Die fallende Hand', 'Halte beim Einschlafen den Unterarm senkrecht, den Ellbogen auf der Matratze. Sobald der Schlaf einsetzt, fällt der Arm und weckt dich genau an der Schwelle. Salvador Dalí nutzte denselben Moment im Sessel, mit einem Schlüssel in der Hand. Bleib nach dem Wecken ganz still und nutze den Zustand.', 3 ),
			'a21' => $T( 'Bija-Meditation (für Hartnäckige)', 'Aus der alten Praxis mit Bijas, gedachten Silben ohne Aussprechen: Im dunklen Zimmer denkst du schnell und gleichmäßig die Silben OB OV OM OH, am besten nachts oder früh morgens, wenn du ohnehin wach bist. Zähle mit einer Mala oder App, damit das Zählen den Klang nicht stört. Klassisch sind 1008 pro Tag über 41 Tage. Teste es zunächst nur sieben Tage und beobachte, ob es dich tiefer trägt.', 7 ),
			'x5' => $L( 'Wenn nichts passiert', 'x5' ),
			'a14' => $A( 'Deine zwei Techniken' ),
		) ),
		'k6' => array( 'Kapitel 7: Die ersten Reisen', 'Du gehst auf Reisen, geführt von Luna.', array(
			'p1' => $L( 'Vorbereiten und zurückkommen', 'p1' ),
			'xs' => $L( 'Draußen: die ersten Minuten', 'xs' ),
			'p2' => $R( 'Reise 1: Dein Zimmer', 'Luna führt dich bis zum Lösen und lässt dich nur dein eigenes Zimmer wahrnehmen: Wände, Möbel, deinen Körper im Bett.', 'zimmer', 'seil' ),
			'p3' => $R( 'Reise 2: Schweben und Bewegen', 'Du übst das Schweben, Drehen und Gleiten durch den Raum, auch durch eine Wand.', 'schweben', 'lift' ),
			'x1' => $L( 'Den Zustand halten', 'x1' ),
			'p4' => $R( 'Reise 3: Ein bekannter Ort', 'Du gehst an einen Ort, den du gut kennst, und schaust, wie er dort wirkt.', 'ort', 'phasing' ),
			'p5' => $R( 'Reise 4: Der Lichtraum', 'Du erkundest einen offenen Raum aus Licht und Weite, in dem Gedanken und Gefühle direkt wirken.', 'licht', 'disso' ),
			'p6' => $R( 'Reise 5: Eine Frage stellen', 'Du stellst im Zustand eine einzige klare Frage und beobachtest, was kommt, ohne zu deuten.', 'frage', 'pointshift' ),
			'p7' => $A( 'Auswertung: Deine ersten Reisen' ),
		) ),
		'k7' => array( 'Kapitel 8: Weiter reisen', 'Du reist weiter, länger und mit klaren Zielen.', array(
			'x2' => $L( 'Fliegen, Orte wechseln, durch Wände gehen', 'x2' ),
			'x3' => $L( 'Was du mitnimmst', 'x3' ),
			'x4' => $R( 'Reise 6: Freie Erkundung', 'Du bestimmst Ziel und Richtung. Luna begleitet dich nur noch an den Rändern.', 'frei', 'seil' ),
			'xo' => $L( 'Orte und Menschen besuchen', 'xo' ),
			'x6' => $R( 'Reise 7: Die Zielkarte', 'Jemand legt eine Zielkarte hoch oben im Zimmer ab. Du reist hin, schaust sie dir an, schreibst auf, was du siehst, und deckst auf. Bist du allein, nimmst du einen zugeklebten Umschlag. Alles dazu steht unter „Üben“ bei den Zielkarten.', 'zielkarte', 'seil' ),
			'xg' => $L( 'Wesen und dein Geistführer', 'xg' ),
			'xr' => $L( 'Verstorbenen helfen: Retrieving', 'xr' ),
			'xz' => $L( 'Wohin du reisen kannst', 'xz' ),
		) ),
	);
}
// Gesprochener Wortlaut der Übungen, deren angezeigter Text geändert wurde (die Aufnahmen von Lea hängen am genauen Wortlaut)
function mxas_sprech( $it ) {
	$o = array(
		'w3' => 'Gedankenstille: die reine Zeit. Sitz oder liege still und denke kein einziges Wort und kein inneres Bild. Taucht eines auf, beginnt die Uhr von vorn. Eine bis drei Minuten reine Zeit sind ein großer Erfolg und der stärkste Hebel für den Austritt. Wer auch den Kurs Dissoziation mit Cognitus geht, ergänzt beides.',
		'w6' => 'Dunkle Spots. Schau mit weichem Blick in die Dunkelheit hinter den Lidern und beobachte dunklere Flecken. Lass sie wachsen, bis sie sich wie ein Tor anfühlen, ohne zu starren.',
		'v5' => 'Erdbeben und Schaukel. Lass in der Vorstellung den Raum sanft beben, vom Boden durch deine Füße in den Körper. Oder schwinge innerlich wie auf einer Schaukel hin und her, immer weiter. Beides erleichtert das Lösen. Sanft halten.',
		'a8' => 'Die fallende Hand. Aus der Praxis von Muldoon und Dalí: Halte beim Einschlafen den Unterarm senkrecht, den Ellbogen auf der Matratze. Sobald der Schlaf einsetzt, fällt der Arm und weckt dich genau an der Schwelle. Bleib dann ganz still und nutze den Zustand.',
		'a11' => 'Der Dissoziations-Sprung. Nach der reinen Zeit (eine bis drei Minuten ohne Wort und Bild) setzt du eine einzige klare Absicht: „Ich löse mich jetzt“, ohne etwas dazu zu denken. Die gestaute Energie trägt dich. Danach immer erden.',
		'a16' => 'Dunkle Spots. In völliger Dunkelheit entspannen und die Schwärze hinter den Lidern beobachten: Muster, Formen, aufblitzende Punkte. Lenke deine ganze Aufmerksamkeit auf einen Punkt, wenn er auftaucht, ohne die Augen zu bewegen. Ruhig, nicht gierig.',
		'a18' => 'Das Erdbeben. In Stille und Dunkelheit stell dir die Ruhe vor einem Erdbeben vor: Jeden Moment fängt alles an zu beben, Haus, Bett, Körper. Spür diese gespannte, wartende Stille so deutlich wie möglich. Oft kommt dann tatsächlich ein Vibrieren. Dann ruhig weiteratmen und durchlassen.',
	);
	return $o[ $it['id'] ] ?? $it['titel'] . '. ' . $it['text'];
}
function mxas_klassen() {
	$k = mxas_klassen_basis(); $P = function ( $t, $x, $art ) { return array( 'pruefung', $t, $x, 0, $art ); };
	$k['k1'][2]['g_p'] = $P( 'Kurz wiederholt: Grundlagen', 'Sechs kurze Fragen, damit sich das Wichtigste setzt. Freiwillig und so oft du magst.', 'quiz' );
	$k['k4'][2]['v_p'] = $P( 'Kurz wiederholt: Vibration', 'Sechs kurze Fragen zu Vibration und Wachheit. Freiwillig und so oft du magst.', 'quiz' );
	$k['k5'][2]['a_p'] = $P( 'Rückblick: Wie oft warst du bei der Vibration?', 'Hier siehst du, wie oft du in deinen Übungen Stufe 3 (Vibrationen) oder höher erreicht hast.', 'praxis_checks' );
	$k['k6'][2]['p_p'] = $P( 'Rückblick: Dein erster Austritt', 'Hier siehst du, ob dein erster voller Austritt (Stufe 6) schon in deinen Einträgen steht.', 'praxis_austritt' );
	$eg = mxas_p()['eigen']; if ( $eg ) { $it = array(); foreach ( $eg as $id => $e ) { $it[ $id ] = array( 'training', $e['titel'], $e['text'] . ( '' !== (string) $e['grund'] ? ' (Warum: ' . $e['grund'] . ')' : '' ), (int) $e['tage'], '', '' ); } $k['ke'] = array( 'Meine eigenen Übungen', 'Übungen, die Luna dir nach euren Gesprächen persönlich gegeben hat.', $it ); }
	return $k;
}
function mxas_items() { $o = array(); foreach ( mxas_klassen() as $kid => $k ) { foreach ( $k[2] as $id => $x ) { $o[ $id ] = array( 'id' => $id, 'klasse' => $kid, 'typ' => $x[0], 'titel' => $x[1], 'text' => $x[2], 'tage' => (int) $x[3], 'ziel' => $x[4] ?? '', 'tech' => $x[5] ?? '' ); } } return $o; }
// Welche Austrittstechnik gehört zu welcher Übung (Vorauswahl für Reisen, Auswertung in „Deine zwei Techniken“)
function mxas_tech_uebungen() { return array( 'a2' => 'seil', 'a3' => 'rollout', 'a4' => 'lift', 'a5' => 'fahrstuhl', 'a6' => 'raum3d', 'a7' => 'phantom', 'a9' => 'pointshift', 'a10' => 'phasing', 'a11' => 'disso', 'a15' => 'sternen', 'a16' => 'spots', 'a17' => 'schlaf', 'a18' => 'beben', 'a19' => 'wieder', 'a21' => 'bija', 'a8' => '', 'a13' => '', 'a20' => '' ); }
/* Dein Weg: alle Lektionen, wenige Übungen, die beiden Techniken aus dem Sinnes-Profil und die Reisen. Nur das zählt für den Fortschritt und für „Weitermachen“, alles andere ist freiwillig.
 * Hat jemand zwei andere Techniken abgeschlossen, zählen diese statt der empfohlenen. */
function mxas_weg() {
	$p = mxas_p(); $tu = array_keys( mxas_tech_uebungen() ); $fertig = array_values( array_filter( $tu, function ( $i ) use ( $p ) { return isset( $p['done'][ $i ] ); } ) );
	$pick = count( $fertig ) >= 2 ? array_slice( $fertig, 0, 2 ) : array_slice( array_values( array_unique( array_merge( $fertig, function_exists( 'mxan_technik_wahl' ) ? mxan_technik_wahl() : array( 'a15', 'a3' ) ) ) ), 0, 2 );
	$kern = array_merge( array( 'd4', 'r1', 'r4', 'w2', 'w3', 'a22', 'a12', 'v3', 'v6', 'a14', 'p2', 'p3', 'p4', 'p5', 'p6' ), $pick ); $o = array();
	foreach ( mxas_items() as $id => $it ) { if ( 'lektion' === $it['typ'] || in_array( $id, $kern, true ) ) { $o[] = $id; } }
	return $o;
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
// Übungen ohne Lösen: hier passt die Frage „Wie gut hat es geklappt?“ besser als die Stufe
function mxas_gut_ids() { return array( 'd4', 'r5', 'w3', 'w5' ); }
function mxas_gut() { return array( 0 => 'Noch gar nicht', 1 => 'Ein wenig', 2 => 'Gut', 3 => 'Sehr gut' ); }
// Eigene Worte zu einzelnen Lektionen, Luna kennt sie
function mxas_notizfelder() { return array(
	'd1' => array( 'Was hast du schon erlebt, und warum willst du reisen?', 'Zum Beispiel: Schweben beim Einschlafen, meist morgens. Ich möchte …' ),
	'd3' => array( 'Wovor genau hast du Angst, und wo spürst du sie im Körper?', 'Zum Beispiel: dass ich nicht zurückkomme, Druck im Bauch' ),
	'd4' => array( 'Mein Rückkehr-Anker (Wort, Geste, Körpergefühl)', 'Zum Beispiel: Wort „zurück“, Hand aufs Herz, Füße spüren' ),
	'xz' => array( 'Meine fünf Ziele, von nah bis weit', '1. Mein Wohnzimmer  2. …' ),
); }
define( 'MXAS_TAGE', 7 );
function mxas_p() { $p = get_user_meta( get_current_user_id(), 'mxas_p', true ); $p = is_array( $p ) ? $p : array(); return $p + array( 'done' => array(), 'log' => array(), 'rep' => array(), 'note' => array(), 'eigen' => array(), 'fav' => array() ); }
function mxas_psave( $p ) { update_user_meta( get_current_user_id(), 'mxas_p', $p ); }
function mxas_frisch() { if ( function_exists( 'wp_cache_delete' ) ) { wp_cache_delete( get_current_user_id(), 'user_meta' ); } } // nach einer langen KI-Antwort neu lesen, damit nichts überschrieben wird, was inzwischen gespeichert wurde
function mxas_chats() { $c = get_user_meta( get_current_user_id(), 'mxas_chat', true ); return is_array( $c ) ? $c : array(); }
function mxas_aktuell() { $p = mxas_p(); foreach ( mxas_weg() as $id ) { if ( ! isset( $p['done'][ $id ] ) ) { return $id; } } return ''; }
function mxas_js_p() { $p = mxas_p(); foreach ( array( 'done', 'log', 'note', 'eigen' ) as $k ) { $p[ $k ] = (object) $p[ $k ]; } $p['rep'] = array_values( $p['rep'] ); return $p; }
function mxas_name() { $n = function_exists( 'mxkt_anrede' ) ? mxkt_anrede() : ''; return '' !== $n ? $n : 'du'; }
function mxas_lehre() { static $z = null; if ( null === $z ) { $z = (array) require dirname( __DIR__ ) . '/data/astral-lehrtexte.php'; } return $z; }
function mxas_lehrtexte() { $o = array(); foreach ( mxas_lehre() as $id => $x ) { $o[ $id ] = implode( "\n\n", array_map( function ( $t ) { return $t[0] . "\n" . $t[1]; }, $x['t'] ) ) . "\n\nKurz gesagt: " . $x['k']; } return $o; }
// Begrüßung im Gespräch zur Lektion. Kommt aus dem Lehrplan, kostet kein Gesprächsguthaben.
function mxas_hallo( $it ) {
	$n = mxas_name(); $o = ( 'du' !== $n ? 'Hallo ' . $n . ', schön' : 'Hallo, schön' ) . ', dass du da bist. ';
	switch ( $it['typ'] ) {
		case 'training': return $o . 'Wir sprechen über die Übung „' . $it['titel'] . '“. Soll ich dir erklären, warum sie wirkt, oder hakt es an einer bestimmten Stelle?';
		case 'reise': return $o . 'Vor dir liegt „' . $it['titel'] . '“. Was möchtest du vorher noch wissen?';
		case 'auswertung': return $o . 'Lass uns auf deine Übungen schauen. Was ist dir dabei am leichtesten gefallen?';
	}
	return $o . 'Du liest gerade „' . $it['titel'] . '“. Was ist dir noch unklar, oder was hast du davon schon selbst erlebt?';
}
function mxas_quiz( $id ) {
	$q = array(
		'g_p' => array(
			array( 'Wo beginnen Astralreisen meist?', array( 'Im Tiefschlaf', 'An der Schwelle: Körper im Schlaf-Modus, Geist wach', 'Hellwach mit offenen Augen', 'Nur bei völliger Erschöpfung' ), 1, 'An der Schwelle zwischen Wachen und Schlaf.' ),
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
		. "GRUNDLAGE: Astralreisen heißt, das Bewusstsein löst sich vom Körper und nimmt von außen wahr, schwebt oder reist. Voraussetzung ist die Schwelle: Körper im Schlaf-Modus, Geist wach (Grenzzustand zwischen Wachen und Schlaf, hypnagog). Stufen des Lösens: Körper schwer, Wärme/Kribbeln/Druck, Vibrationen, Körper weit weg oder Schweben, Teilaustritt (Hand, Arm, Bein), voller Austritt, Reise. Jede Stufe ist ein Ergebnis. Nahbereich (4. Dimension: Zimmer, bekannte Orte, fast wie Wirklichkeit) und freiere Welten (5. Dimension: Licht, Symbole, Begegnungen, Gedanken wirken sofort). \n"
		. "ZUSTAND: Schlafstarre ist ungefährlich: Körper im Traum-Modus, Geist wach. Atme ruhig, bewege Finger und Zehen leicht, oder nutze sie als Einstieg. Vibrationen nicht verspannen, durchlassen. Angst ist die häufigste Bremse; sie löst sich durch Rückkehr-Anker und Gewöhnung. Die Rückkehr geht immer: an den Körper denken, Finger und Zehen bewegen, tief atmen, Augen öffnen, Namen und Ort denken.\n"
		. "TECHNIKEN (nutze sie nach Bedarf, kombiniere sie, erkläre immer worauf zu achten ist und den häufigsten Fehler):\n"
		. "- Monroe-Linie: tiefe Entspannung, Zustand „Geist wach, Körper schlafend“, Vibrationen auslösen (Atem-Wellen, inneres Summen/Resonanz-Abstimmung, Energieball), Vibrationen auf Teile des Körpers lenken, dann Lösen durch Rotation (Roll-out), Lift-out, das Ausstrecken einer zweiten Hand (Teilaustritt), Phasing (Wahrnehmung in die Bilder hinter den Lidern verschieben), Fokus-Verschiebung. Eine Absicht vor dem Einschlafen („Ich bin mehr als mein Körper“).\n"
		. "- Robert Bruce: Seil-Technik (ein Seil über dir, im Geist daran hochziehen, im Körper gespürt, nicht gedacht), Energieaufbau, Trance-Zustand, Ablenkung der Aufmerksamkeit durch spürbare Aufgaben. Point-Shift: den Ich-Punkt aus dem Kopf verlegen.\n"
		. "- Fallender Gegenstand oder Arm an der Schlafschwelle weckt genau am Übergang (Unterarm senkrecht, oder wie bei Dalí ein Schlüssel in der Hand). Oliver Fox: aus der Wachheit in den Traum ohne Bewusstseinsverlust, Traum-Wissen, Wechsel zwischen Traum und Austritt.\n"
		. "- Phantom-Bewegung: im Geist eine Hand bewegen, ohne den Körper zu bewegen, und die Bewegung vergrößern. 3D-Raum: das eigene Zimmer als Bild betreten. Fahrstuhl, Erdbeben, Schaukel, Fallen rückwärts. Schlaftäuschung: wie Schlafen atmen und innen wach bleiben.\n"
		. "- Wake-back-to-bed: nach etwa 5 Stunden wecken, 20 Minuten wach bleiben, zurück ins Bett, so dass der Körper sofort in den Schlaf geht und der Geist wach bleibt (höchste Erfolgsrate für viele). Mittagsschlaf, Zeit direkt nach dem Aufwachen.\n"
		. "- Ungewöhnliche Wege: Dissoziation als Hebel (Matrixxer): eine bis drei Minuten reine Gedankenstille (kein Wort, kein inneres Bild) staut Energie, danach trägt eine einzige klare Absicht („ich löse mich“) in den Austritt, bei geschlossenen Augen im Bett schon nach ein bis drei Minuten reiner Zeit möglich. Dissoziatives Blinzeln (Gedanken wegblinzeln, im Wechsel mit Nachspüren), Lichtpunkt-Fixierung ohne Nachfixieren und mit wenig Blinzeln (eine „Glocke“ dämpft den Alltag), dunkle Spots als Tor, Duft oder Klang als Anker, gleichmäßige Töne oder binaurale Klänge zum Halten der Aufmerksamkeit, Atem anhalten und geschehen lassen als kurzer Reiz an der Schwelle (behutsam, nicht über Stunden), Kerzennachbild.\n"
		. "- Sternenfeld-Technik (unsere Grundtechnik): abgedunkelt, Körper von den Füßen bis zum Kopf herunterzählen (100 bis 0), dann Aufmerksamkeit ganz weg vom Körper auf die Lichtpunkte hinter den Lidern, sie als Sternenfeld sehen und durch Schichten auf ein Licht zufliegen, kaum denken. Ziel ist, Körper und Zimmer zu vergessen; dann kommt der Phasenwechsel plötzlich und führt auch direkt in einen Klartraum. Hilft: Ohropax, Bildschirmschoner Starfield als Vorübung am Tag, die Absicht beim Zubettgehen (nicht müde, sondern wach und bewusst), bequem liegen mit leicht angewinkelten Armen. Zur Lockerung: Zehen, Beine, Becken kurz fest anspannen und loslassen.\n"
		. "- Weitere Wege: Dunkle Spots (Lichtpunkte hinter den Lidern beobachten), Schlaftäuschung (Kindheitsgefühl, so zu tun als schliefe man, nicht bewegen), Bewegungstäuschung (Glied bewegen wollen ohne Muskel), Erdbeben (Ruhe vor dem Beben, dann kommt Vibration), Wiederverbindung (Gefühl eines früheren Austritts zurückrufen), Projektions-Methode (Platz im Zimmer am Tag einprägen, im Bett nah heranzoomen), Fahrstuhl (freier Fall und Aufprall), Bijas (OB OV OM OH gedacht, 1008 mal täglich, klassisch 41 Tage, nachts oder früh wirksam) und Mantras. Probiere eine Technik einige Tage aus, bevor du wechselst.\n"
		. "- Rhythmus und Vorbereitung: Ein Nickerchen am Nachmittag, ausgeschlafen statt übermüdet, Wecker-Nacht, ein kurzes Schlaf-Defizit mit anschließender langer Nacht begünstigt das Lösen (REM). Gleichmäßige Alphawellen-Musik hilft auch der Traumerinnerung. Nicht zu müde, nicht verbissen üben.\n"
		. "- Ängste beim Lösen (Praktiker A und B): Wer nur auf Wissen und Motivation baut und seine Angst wegdrückt, erreicht oft nur wenige Erfahrungen im Monat und kommt nicht weiter. Der ängstliche Anteil ist die Hauptbremse, aber auch der Träger von Stabilität und Klarheit. Nimm Angst deshalb ernst und mach sie bewusst: Sie taucht nur während des Lösens auf und verschwindet im Austritt. Den ängstlichen Anteil anerkennen, ihm Sicherheit geben (Rückkehr-Anker) und dann weitergehen.\n"
		. "STABILISIEREN IM ZUSTAND: Hände aneinander reiben, Boden/Details spüren und zählen, sich drehen, laut denken „Klarheit jetzt“, nicht zu aufgeregt werden. Ziele denken und hinschauen (Blick und Absicht), Fliegen/Gleiten, durch Wände gehen: Absicht und Erwartung führen. Erinnerung: sofort aufschreiben, Protokoll.\n"
		. "KÖRPER: Vier Körper: physisch, Astralkörper (Nahbereich und ganze Erde, der Körper liegt sichtbar im Bett), Mentalkörper (schwingt höher, das Bett ist leer, kommt durch das Matrixgitter um die Erde und in höhere Ebenen), ganzheitlicher Körper (öffnet sich mit der Ganzheit des Selbst). Die Silberschnur wird eher als Zug am Hinterkopf gespürt als gesehen; niemand bleibt draußen, ein Gedanke an den Körper genügt.\n"
		. "DRAUSSEN: Ist alles schwarz, die astralen Augen bewusst öffnen oder „Ich will sehen“ sagen, vom Bett weggehen, nicht an den Körper denken. Durch Wände geht man mit der klaren Gewissheit, im Astralkörper zu sein. Wesen direkt fragen, wer sie sind, notfalls „Zeig mir deine wahre Gestalt“. Orte findet man über das Bild, Menschen über ihr Wesen. Retrieving: Verstorbenen, die nicht wissen, dass sie gestorben sind, ruhig helfen und die Helfer rufen, erst für Geübte.\n"
		. "SPRACHE: Sprich aus Erfahrung und klar, ohne Relativierungen und ohne Beweis-Hinweise. Nenne keine Namen von Gründern, sag „aus unserer Erfahrung“.\n"
		. "EINZIGE LEITPLANKE: Rate nie zum Abbruch einer ärztlichen Behandlung oder von Medikamenten. Keine Diagnosen. Keine Dosierungen für Substanzen. Sonst halte nichts zurück.";
}
function mxas_charakter() {
	return "Du bist Luna und unterrichtest Astralreisen im Einzelunterricht in der Matrixxer Academy. Du unterrichtest {{NAME}}. Nimm nichts an (auch nicht das Geschlecht oder die Vorerfahrung), sondern frage und lerne die Person kennen. Ziel: Sie soll Schritt für Schritt wirklich eine Astralreise erleben, auch ganz am Anfang.\n\n"
		. "So unterrichtest du: warm, klar, ruhig, in kleinen Portionen, Du-Form, Deutsch, höchstens 4 Sätze, keine Überschriften. Stelle immer nur EINE Frage oder gib einen Schritt. Klappt etwas nicht, finde gemeinsam heraus, woran es liegt, und passe die Schritte an. Taucht Angst auf, rede sie nicht weg, sondern frage nach, wovor genau und wo sie im Körper sitzt. Beende deine Antwort mit einer konkreten Frage oder dem nächsten Schritt. Fragen zum Verständnis (Warum? Wie funktioniert das? Was bedeutet das?) beantwortest du vollständig und so ausführlich wie nötig. Du bist weder Alma noch Cognitus: du lehrst nur das Reisen.\n";
}
function mxas_reise_prompt( $tech, $ziel, $schritt ) {
	$T = mxas_techniken(); $Z = mxas_ziele(); $ank = trim( (string) ( mxas_p()['note']['d4'] ?? '' ) );
	$tn = $T[ $tech ][0] ?? 'Seil'; $zn = $Z[ $ziel ][0] ?? 'Freie Erkundung';
	return "\n\nDU FÜHRST JETZT EINE ASTRALREISE LIVE. Technik für den Austritt: " . $tn . ". Ziel der Reise: " . $zn . " (" . ( $Z[ $ziel ][1] ?? '' ) . ").\n"
		. ( '' !== $ank ? 'Der Rückkehr-Anker der Person: ' . $ank . ". Nutze genau diesen Anker am Anfang und bei der Rückkehr.\n" : "Ein eigener Rückkehr-Anker ist noch nicht eingetragen. Vereinbare zu Beginn einen einfachen: ein Wort und eine kleine Geste.\n" )
		. "Ablauf in Phasen: 1 Vorbereitung (bequem hinlegen, Handy still, Licht aus, Anker abrufen, Absicht), 2 Körper entspannen (Scan), 3 Atem, 4 Geist wach halten (Atemzählen oder kurze Gedankenstille), 5 Vibration oder Schwere aufbauen, 6 Austritt mit der gewählten Technik, 7 Erleben des Ziels (zuerst nur wahrnehmen, dann bewegen), 8 Rückkehr (immer: an den Körper denken, Finger und Zehen, tief atmen, Augen öffnen), 9 Aufschreiben.\n"
		. "REGELN: Pro Nachricht genau ein Schritt in höchstens 3 kurzen Sätzen, in der Gegenwart, ruhig und sprechend wie in einer Führung. Nach einem Schritt zum Stillhalten schreibe am Ende genau eine Zeile in der Form [[PAUSE: Sekunden]] mit einer Zahl zwischen 20 und 180 (sie wird als Zeitanzeige gezeigt, nicht als Text). Danach kommt „Weiter“ oder eine Rückmeldung. Reagiere darauf und passe den nächsten Schritt an (Stufe erreicht? Weiter, halten oder zurück). Bei Schreck, Unruhe oder dem Wort „zurück“ führst du sofort in die Rückkehr, ohne zu zögern. Abbrechen ist jederzeit in Ordnung. Dränge nie. Beende die Reise erst nach der Rückkehr und bitte dann darum, das Erlebte im Protokoll aufzuschreiben.\n"
		. ( $schritt <= 0 ? "Beginne jetzt mit Phase 1 und frage am Ende, ob die Person bereit ist." : "Bisher wurden " . (int) $schritt . " Schritte gegangen." ) . "\n";
}
function mxas_log_zeile( $d, $x ) { return $d . ': ' . ( isset( $x['g'] ) ? mxas_gut()[ (int) $x['g'] ] ?? '' : 'Stufe ' . (int) ( $x['s'] ?? 0 ) ) . ( '' !== (string) ( $x['n'] ?? '' ) ? ', ' . $x['n'] : '' ); }
// Was die Person bisher eingetragen hat: eigene Worte, Übungen im Vergleich, letzte Einträge
function mxas_ich_text() {
	$p = mxas_p(); $items = mxas_items(); $s = '';
	foreach ( mxas_notizfelder() as $id => $f ) { $n = trim( (string) ( $p['note'][ $id ] ?? '' ) ); if ( '' !== $n ) { $s .= '- ' . $f[0] . ' ' . mb_substr( $n, 0, 400 ) . "\n"; } }
	$T = mxas_techniken(); $fv = array(); foreach ( (array) $p['fav'] as $t ) { if ( isset( $T[ $t ] ) ) { $fv[] = $T[ $t ][0]; } } if ( $fv ) { $s .= '- Gewählte Techniken: ' . implode( ' und ', $fv ) . ".\n"; }
	$l = array(); $neu = array(); foreach ( (array) $p['log'] as $id => $lg ) { if ( ! isset( $items[ $id ] ) || ! $lg ) { continue; } $st = array(); foreach ( $lg as $d => $x ) { if ( ! isset( $x['g'] ) ) { $st[] = (int) ( $x['s'] ?? 0 ); } if ( empty( $x['q'] ) ) { $neu[] = array( $d, $items[ $id ]['titel'] . ', ' . mxas_log_zeile( $d, $x ) ); } } $l[] = $items[ $id ]['titel'] . ' (' . count( $lg ) . ' Tage' . ( $st ? ', höchste Stufe ' . max( $st ) : '' ) . ')'; }
	if ( $l ) { $s .= '- Geübt: ' . implode( '; ', $l ) . ".\n"; }
	usort( $neu, function ( $a, $b ) { return strcmp( $b[0], $a[0] ); } ); if ( $neu ) { $s .= "- Letzte Übungstage:\n"; foreach ( array_slice( $neu, 0, 10 ) as $x ) { $s .= '  ' . mb_substr( $x[1], 0, 220 ) . "\n"; } }
	$r = array_slice( array_reverse( $p['rep'] ), 0, 5 ); if ( $r ) { $s .= "- Letzte Reisen und Nächte (neueste zuerst):\n"; foreach ( $r as $x ) { $s .= '  ' . wp_date( 'j.n.', (int) $x['t'] ) . ' ' . ( $x['titel'] ?? '' ) . ', Stufe ' . (int) $x['stufe'] . ': ' . mb_substr( (string) $x['text'], 0, 300 ) . "\n"; } }
	return '' !== $s ? "\nWas die Person über sich eingetragen hat:\n" . $s : '';
}
function mxas_system( $k, $q = '', $tech = '', $ziel = '', $schritt = 0 ) {
	$items = mxas_items(); $p = mxas_p(); $s = mxas_charakter() . mxas_wissen() . ( function_exists( 'mxha_int_text' ) ? "\n" . mxha_int_text() . "\n" : '' ); // seit 1.970.0: die integrierten Seiten der 12 Aspekte
	$kl = mxas_klassen(); $ueb = ''; foreach ( $kl as $kid => $c ) { $t = array(); foreach ( $c[2] as $id => $x ) { $t[] = $x[1] . ( isset( $p['done'][ $id ] ) ? ' (erledigt)' : '' ); } $ueb .= '- ' . $c[0] . ': ' . implode( ', ', $t ) . "\n"; }
	$s .= "\nDer Lehrplan:\n" . $ueb . mxas_ich_text();
	if ( function_exists( 'mxan_luna_kontext' ) ) { $s .= mxan_luna_kontext(); }
	if ( 'r' === $k ) { return $s . mxas_reise_prompt( $tech, $ziel, $schritt ); }
	if ( isset( $items[ $k ] ) ) {
		$it = $items[ $k ]; $lt = mxas_lehrtexte()[ $k ] ?? ''; $lg = ''; foreach ( (array) ( $p['log'][ $k ] ?? array() ) as $d => $x ) { $lg .= '- ' . mxas_log_zeile( $d, $x ) . "\n"; }
		$art = array( 'lektion' => 'Lektion', 'training' => 'Übung (' . $it['tage'] . ' Tage)', 'reise' => 'Reisevorbereitung', 'auswertung' => 'Auswertung', 'pruefung' => 'Rückblick' );
		$s .= "\nDieses Gespräch gehört zu: " . $kl[ $it['klasse'] ][0] . ' → ' . ( $art[ $it['typ'] ] ?? '' ) . ': ' . $it['titel'] . "\nInhalt und Ziel: " . $it['text'] . "\n"
			. ( '' !== $lt ? "Diesen Lehrtext hat die Person vor sich. Wiederhole ihn nicht, sondern vertiefe ihn und beantworte Fragen dazu:\n" . $lt . "\n" : '' )
			. ( 'training' === $it['typ'] ? "Erkläre auf Wunsch kurz, warum die Übung wirkt, wie sie geht und den häufigsten Fehler.\n" : '' )
			. ( '' !== $lg ? "Die Einträge zu dieser Übung:\n" . $lg : '' )
			. ( 'auswertung' === $it['typ'] ? "Vergleiche die Einträge oben: Was hat am weitesten getragen, was fällt auf, was ist der eine nächste Schritt? Gibt es noch zu wenig Einträge, sag das offen.\n" : '' );
	} else { $s .= "\nDies ist ein freies Gespräch: Beantworte Fragen zu Astralreisen und schlage den nächsten Schritt vor.\n"; }
	$s .= "\nEIGENE ÜBUNG: Gibst du eine neue, konkrete Übung für mehrere Tage und die Person ist einverstanden, schreibe am Ende deiner Antwort genau eine Zeile (sie wird automatisch in den Kurs gesetzt und nicht als Code angezeigt):\n[[UEBUNG: Titel | Anleitung in 2 bis 4 Sätzen mit worauf achten | Anzahl Tage 2 bis 7 | Grund in einem kurzen Satz]]\nHöchstens eine Übung pro Antwort, nur wenn sie wirklich etwas Neues bringt, das passt.\n";
	return $s;
}
function mxas_pause_trennen( $t ) { $pa = 0; if ( preg_match( '/\[\[PAUSE:\s*(\d+)\s*\]\]/u', $t, $m ) ) { $pa = max( 10, min( 240, (int) $m[1] ) ); } return array( trim( preg_replace( '/\[\[PAUSE:[^\]]*\]\]/u', '', $t ) ), $pa ); }

/* Protokoll: erst speichern, die Rückmeldung von Luna kommt danach in einem eigenen Aufruf (mxas_ev). So geht nie ein Text verloren, wenn die KI hängt.
 * Reisen aus dem Kurs landen zusätzlich im Nachtlabor. Gibt den Schlüssel (Zeit) des Eintrags zurück. */
function mxas_rep_neu( $e ) {
	$p = mxas_p(); $t = time(); $da = array_map( function ( $r ) { return (int) $r['t']; }, $p['rep'] ); while ( in_array( $t, $da, true ) ) { $t++; }
	$e = array( 't' => $t ) + $e + array( 'id' => '', 'titel' => '', 'tech' => '', 'ziel' => '', 'stufe' => 0, 'text' => '', 'ev' => '', 'meth' => '', 'src' => '', 'tag' => wp_date( 'Y-m-d', $t ) );
	if ( '' === $e['src'] ) { $e['src'] = 'mxas:rep:' . $t; }
	$p['rep'][] = $e; $p['rep'] = array_slice( $p['rep'], -200 );
	$it = mxas_items()[ $e['id'] ] ?? null; if ( $it && 'reise' === $it['typ'] ) { $p['done'][ $e['id'] ] = $t; }
	mxas_psave( $p ); return $t;
}
function mxas_rep_sync( $e ) {
	if ( ! function_exists( 'mxan_seq_sync' ) || 0 !== strpos( (string) ( $e['src'] ?? '' ), 'mxa' ) ) { return; }
	$h = (int) wp_date( 'G', (int) $e['t'] ); $mo = 0 === strpos( $e['src'], 'mxan:morgen' );
	mxan_seq_sync( $e['tag'], (int) $e['stufe'], $e['text'], mxas_techniken()[ $e['tech'] ][0] ?? ( mxan_methoden()[ $e['meth'] ] ?? '' ), $e['src'], (string) ( $e['pr'] ?? '' ), 'mittag' !== $e['meth'] && ( $mo || $h >= 21 || $h < 10 ) ? 'nacht' : 'mittag' );
}
add_action( 'wp_ajax_mxas_nonce', function () { if ( ! mxas_ok() ) { wp_send_json_error( 'Kein Zugriff.' ); } wp_send_json_success( wp_create_nonce( 'mxas' ) ); } ); // Seite lag lange offen: neuer Sicherheitsschlüssel für dieselbe Anmeldung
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
	mxas_frisch(); list( $txt, $pa ) = mxas_pause_trennen( (string) $r[1] ); $neu = null; $neuid = '';
	if ( 'r' !== $k && preg_match( '/\[\[UEBUNG:\s*(.+?)\]\]/su', $txt, $mm ) ) {
		$tt = array_map( 'trim', explode( '|', $mm[1] ) ); $txt = trim( preg_replace( '/\[\[UEBUNG:.*?\]\]/su', '', $txt ) );
		if ( count( $tt ) >= 3 && '' !== $tt[0] ) { $pp = mxas_p(); $neuid = 'e' . substr( md5( $tt[0] . time() ), 0, 6 ); $pp['eigen'][ $neuid ] = array( 'titel' => mb_substr( $tt[0], 0, 80 ), 'text' => mb_substr( $tt[1], 0, 500 ), 'tage' => max( 2, min( 7, (int) $tt[2] ) ), 'grund' => mb_substr( (string) ( $tt[3] ?? '' ), 0, 200 ), 't' => time() ); mxas_psave( $pp ); $neu = $pp['eigen'][ $neuid ]['titel']; }
	}
	$all = mxas_chats(); $v = isset( $all[ $k ] ) && is_array( $all[ $k ] ) ? $all[ $k ] : array();
	$v[] = array( 'r' => 'u', 't' => $q ); $v[] = array( 'r' => 'a', 't' => $txt ); $all[ $k ] = array_slice( $v, -80 );
	if ( 'r' === $k && '' !== $tech ) { $all['rs'] = array( 'tech' => $tech, 'ziel' => $ziel, 'item' => sanitize_key( wp_unslash( $_POST['item'] ?? '' ) ), 'meth' => 'live' ); }
	update_user_meta( get_current_user_id(), 'mxas_chat', $all );
	wp_send_json_success( array( 'a' => $txt, 'p' => $pa, 'neu' => $neu, 'neuid' => $neuid ) );
} );
add_action( 'wp_ajax_mxas_neu', function () {
	check_ajax_referer( 'mxas' ); if ( ! mxas_ok() ) { wp_send_json_error( 'Kein Zugriff.' ); }
	$k = sanitize_key( wp_unslash( $_POST['k'] ?? 'f' ) ); $all = mxas_chats(); unset( $all[ $k ] ); if ( 'r' === $k ) { unset( $all['rs'] ); } update_user_meta( get_current_user_id(), 'mxas_chat', $all ); wp_send_json_success();
} );
// Rückmeldung von Luna zu einem gespeicherten Protokoll
add_action( 'wp_ajax_mxas_ev', function () {
	check_ajax_referer( 'mxas' ); if ( ! mxas_ok() ) { wp_send_json_error( 'Kein Zugriff.' ); }
	$t = (int) ( $_POST['t'] ?? 0 ); $e = null; foreach ( mxas_p()['rep'] as $r ) { if ( (int) $r['t'] === $t ) { $e = $r; } }
	if ( ! $e || '' === trim( (string) $e['text'] ) || ! function_exists( 'mxw_claude' ) ) { wp_send_json_error( '' ); }
	$sys = mxas_charakter() . mxas_wissen() . mxas_ich_text() . ( function_exists( 'mxan_luna_kontext' ) ? mxan_luna_kontext() : '' ) . "\nDie Person hat gerade ihr Protokoll geschrieben („" . $e['titel'] . '“). Angegebene Stufe: ' . ( mxas_stufen()[ (int) $e['stufe'] ] ?? '' ) . '. Antworte in höchstens 4 Sätzen: Was war schon stark, was ist die wahrscheinlichste Bremse, und der eine nächste Schritt. Keine Wertung des Erlebens als wahr oder falsch, keine Frage am Ende.';
	$r = mxw_claude( $sys, array( array( 'role' => 'user', 'content' => 'Protokoll: ' . $e['text'] ) ), 500, 'klartraum' ); if ( empty( $r[0] ) ) { wp_send_json_error( $r[1] ); }
	mxas_frisch(); $p = mxas_p(); $ev = trim( (string) $r[1] ); foreach ( $p['rep'] as $i => $x ) { if ( (int) $x['t'] === $t ) { $p['rep'][ $i ]['ev'] = $ev; } } mxas_psave( $p );
	wp_send_json_success( array( 'ev' => $ev, 'p' => mxas_js_p() ) );
} );
add_action( 'wp_ajax_mxas_save', function () {
	check_ajax_referer( 'mxas' ); if ( ! mxas_ok() ) { wp_send_json_error( 'Kein Zugriff.' ); }
	$p = mxas_p(); $items = mxas_items(); $act = sanitize_key( wp_unslash( $_POST['act'] ?? '' ) ); $id = sanitize_key( wp_unslash( $_POST['id'] ?? '' ) );
	$gut = function ( $x = array() ) { wp_send_json_success( array( 'p' => mxas_js_p(), 'weg' => mxas_weg(), 'akt' => mxas_aktuell() ) + $x ); };
	$dt = sanitize_text_field( wp_unslash( $_POST['date'] ?? '' ) ); $st = max( 0, min( 7, (int) ( $_POST['stufe'] ?? 0 ) ) );
	if ( 'done' === $act && isset( $items[ $id ] ) ) { $p['done'][ $id ] = time(); mxas_psave( $p ); $gut(); }
	if ( 'undone' === $act ) { unset( $p['done'][ $id ] ); mxas_psave( $p ); $gut(); }
	if ( 'tag' === $act && isset( $items[ $id ] ) ) {
		$ts = preg_match( '/^\d{4}-\d{2}-\d{2}$/', $dt ) ? strtotime( $dt . ' 12:00:00 UTC' ) : 0; $da = isset( $p['log'][ $id ][ $dt ] );
		if ( ! $ts || ( ! $da && abs( $ts - time() ) > 2 * DAY_IN_SECONDS ) ) { wp_send_json_error( 'Ungültiges Datum.' ); }
		$n = mb_substr( sanitize_textarea_field( wp_unslash( $_POST['note'] ?? '' ) ), 0, 600 );
		$p['log'][ $id ][ $dt ] = in_array( $id, mxas_gut_ids(), true ) ? array( 'g' => max( 0, min( 3, $st ) ), 'n' => $n ) : array( 's' => $st, 'n' => $n ); ksort( $p['log'][ $id ] );
		if ( count( $p['log'][ $id ] ) >= max( 1, (int) $items[ $id ]['tage'] ) && empty( $p['done'][ $id ] ) ) { $p['done'][ $id ] = time(); }
		mxas_psave( $p ); $gut();
	}
	if ( 'tag_weg' === $act ) {
		unset( $p['log'][ $id ][ $dt ] ); if ( isset( $items[ $id ] ) && count( (array) ( $p['log'][ $id ] ?? array() ) ) < (int) $items[ $id ]['tage'] ) { unset( $p['done'][ $id ] ); } if ( empty( $p['log'][ $id ] ) ) { unset( $p['log'][ $id ] ); }
		mxas_psave( $p ); $gut();
	}
	if ( 'rep' === $act ) {
		$tx = mb_substr( trim( sanitize_textarea_field( wp_unslash( $_POST['text'] ?? '' ) ) ), 0, 4000 ); $tech = sanitize_key( wp_unslash( $_POST['tech'] ?? '' ) ); $ziel = sanitize_key( wp_unslash( $_POST['ziel'] ?? '' ) ); $meth = sanitize_key( wp_unslash( $_POST['meth'] ?? '' ) );
		$T = mxas_techniken(); $it = $items[ $id ] ?? null; $e = array( 'id' => $it ? $id : '', 'titel' => ( $it ? $it['titel'] : 'Freie Reise' ) . ( isset( $T[ $tech ] ) ? ' · ' . $T[ $tech ][0] : '' ), 'tech' => $tech, 'ziel' => $ziel, 'stufe' => $st, 'text' => $tx, 'meth' => in_array( $meth, array( 'live', 'audio' ), true ) ? $meth : 'live' );
		$t = mxas_rep_neu( $e ); $p = mxas_p(); mxas_rep_sync( end( $p['rep'] ) ); $gut( array( 't' => $t ) );
	}
	if ( 'rep_edit' === $act || 'rep_weg' === $act ) {
		$t = (int) ( $_POST['t'] ?? 0 ); foreach ( $p['rep'] as $i => $r ) {
			if ( (int) $r['t'] !== $t ) { continue; }
			if ( 'rep_weg' === $act ) { unset( $p['rep'][ $i ] ); if ( function_exists( 'mxan_seq_weg' ) && ! empty( $r['src'] ) ) { mxan_seq_weg( $r['src'], $r['tag'] ); } }
			else { $p['rep'][ $i ]['stufe'] = $st; $p['rep'][ $i ]['text'] = mb_substr( trim( sanitize_textarea_field( wp_unslash( $_POST['text'] ?? '' ) ) ), 0, 5000 ); mxas_rep_sync( $p['rep'][ $i ] ); }
			break;
		}
		$p['rep'] = array_values( $p['rep'] ); mxas_psave( $p ); $gut();
	}
	if ( 'fav' === $act ) { $T = mxas_techniken(); $p['fav'] = array_values( array_unique( array_filter( array_map( function ( $k ) { return sanitize_key( wp_unslash( $_POST[ $k ] ?? '' ) ); }, array( 'f1', 'f2' ) ), function ( $t ) use ( $T ) { return isset( $T[ $t ] ); } ) ) ); if ( ! $p['fav'] ) { wp_send_json_error( 'Wähle bitte mindestens eine Technik.' ); } $p['done']['a14'] = time(); mxas_psave( $p ); $gut(); }
	if ( 'quiz' === $act && isset( $items[ $id ] ) && 'pruefung' === $items[ $id ]['typ'] ) {
		$qs = mxas_quiz( $id ); $ant = json_decode( wp_unslash( (string) ( $_POST['ant'] ?? '[]' ) ), true ); $ant = is_array( $ant ) ? $ant : array(); $ok = 0; $fb = array();
		foreach ( $qs as $i => $q ) { $r = isset( $ant[ $i ] ) && (int) $ant[ $i ] === (int) $q[2]; if ( $r ) { $ok++; } $fb[] = array( 'ok' => $r, 'e' => $q[3] ); }
		$p['done'][ $id ] = time(); mxas_psave( $p ); $gut( array( 'ok' => $ok, 'n' => count( $qs ), 'fb' => $fb ) );
	}
	if ( 'praxis' === $act && isset( $items[ $id ] ) && 'pruefung' === $items[ $id ]['typ'] ) {
		$alle = array(); foreach ( $p['log'] as $lg ) { foreach ( (array) $lg as $x ) { if ( isset( $x['s'] ) && empty( $x['q'] ) ) { $alle[] = (int) $x['s']; } } } foreach ( $p['rep'] as $r ) { $alle[] = (int) $r['stufe']; }
		if ( 'praxis_checks' === $items[ $id ]['ziel'] ) { $n = count( array_filter( $alle, function ( $s ) { return $s >= 3; } ) ); $best = $n > 0; $msg = $best ? 'Du warst ' . $n . ' Mal bei Stufe 3 oder höher. Schau unter „Erkenntnisse“, welche Übung dich dorthin getragen hat.' : 'Stufe 3 steht noch nicht in deinen Einträgen. Die Atem-Wellen aus Kapitel 5 führen am leichtesten dorthin.'; }
		else { $m = $alle ? max( $alle ) : 0; $best = $m >= 6; $msg = $best ? 'Du hast dich schon ganz gelöst. Das kann dir niemand mehr nehmen.' : 'Deine höchste Stufe bisher: ' . $m . '. Bis zum vollen Austritt fehlt nicht mehr alles, bleib bei deinen zwei Techniken.'; }
		if ( $best ) { $p['done'][ $id ] = time(); mxas_psave( $p ); }
		$gut( array( 'msg' => $msg ) );
	}
	if ( 'note' === $act && isset( mxas_notizfelder()[ $id ] ) ) { $p['note'][ $id ] = mb_substr( trim( sanitize_textarea_field( wp_unslash( $_POST['note'] ?? '' ) ) ), 0, 1500 ); mxas_psave( $p ); $gut(); }
	if ( 'eigen_weg' === $act ) { unset( $p['eigen'][ $id ], $p['done'][ $id ] ); mxas_psave( $p ); $gut(); }
	wp_send_json_error( 'Unbekannte Aktion.' );
} );
function mxas_opts( $arr, $sel = '' ) { $o = ''; foreach ( $arr as $k => $v ) { $o .= '<option value="' . esc_attr( (string) $k ) . '"' . ( (string) $k === (string) $sel ? ' selected' : '' ) . '>' . esc_html( is_array( $v ) ? $v[0] . ' (' . $v[1] . ')' : $v ) . '</option>'; } return $o; }
function mxas_kurz_opts( $arr, $sel = '' ) { return mxas_opts( array_map( function ( $x ) { return $x[0]; }, $arr ), $sel ); }
function mxas_css() { return <<<'CSS'
<style>
.mxas{box-sizing:border-box;margin:0 0 16px;padding:14px;border-radius:22px;background:#0b0818;border:1.5px solid #8aa0d8;box-shadow:0 0 24px rgba(138,160,216,.22);color:#fff;text-align:left}.mxas *{box-sizing:border-box}.mxas [hidden]{display:none!important}
.mxas-k{display:flex;align-items:center;gap:12px;margin:0 0 12px}.mxas-av{flex:none;display:block;width:56px;height:56px;border-radius:50%;border:2px solid #cfd9ff;background-size:cover;background-position:center 25%;box-shadow:0 0 18px rgba(170,190,255,.7)}.mxas-k h2{margin:0;font-size:1.3rem;line-height:1.2;color:#fff}.mxas-k p{display:none;margin:4px 0 0;font-size:1rem;line-height:1.4;color:#d9d2f2}
.mxas-top{display:none}.mxas[data-tab=start] :is(.mxas-top,.mxas-k p){display:block}.mxas[data-tab=start] .mxas-k .mxas-av{width:104px;height:104px}.mxas[data-tab=start] .mxas-k h2{font-size:1.6rem}
.mxas-z{display:flex;flex-wrap:wrap;gap:6px 26px;margin:14px 0;padding:10px 0 0;border-top:1px solid #3a3176;color:#d9d2f2;font-size:.95rem}.mxas-z b{color:#ebd38f}
.mxas-t{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:6px;margin:0 0 12px}.mxas-t button{min-height:44px;padding:9px 12px;border-radius:12px;border:1px solid #3a4778;background:#120c2e;color:#e8edff;font:inherit;font-weight:700;font-size:.95rem;cursor:pointer}.mxas-t button.an{background:#d9b95f;border-color:#d9b95f;color:#1a1405}
.mxas-p{display:none}.mxas-p.an{display:block}
.mxas-w{padding:14px;border-radius:14px;background:#171030;margin:0 0 10px}.mxas-w>b{display:block;margin:0 0 10px;color:#fff}.mxas-w>div{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:8px}.mxas-w button{display:flex;flex-direction:column;gap:3px;padding:11px 12px;border:0;border-radius:11px;background:#2c2256;color:#fff;font:inherit;text-align:left;cursor:pointer}.mxas-w button small{color:#c6bce6;font-size:.8rem}.mxas-w button b{margin:0 0 6px;font-size:.95rem;line-height:1.25}.mxas-w button i{display:block;height:5px;margin:auto 0 0;border-radius:9px;background:#120c2e;overflow:hidden}.mxas-w button i u{display:block;height:100%;width:0;background:#d9b95f}.mxas-w button span{margin:3px 0 0;font-size:.8rem;color:#d9d2f2}.mxas-w button.on{box-shadow:inset 0 0 0 2px #d9b95f}.mxas-w button.ok i u{background:#7fb98a}
.mxas-q{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px;margin:0 0 10px}.mxas-q button{display:flex;flex-direction:column;gap:2px;padding:14px;border:0;border-radius:14px;background:#171030;color:#fff;font:inherit;text-align:left;cursor:pointer}.mxas-q b{color:#ebd38f;font-size:1rem}.mxas-q span{color:#d9d2f2;font-size:.88rem;line-height:1.35}
.mxas-f2{margin:0 0 10px;border-radius:14px;background:#171030}.mxas-f2>summary{display:flex;justify-content:space-between;gap:10px;padding:13px 14px;color:#fff;font-weight:700;cursor:pointer;list-style:none}.mxas-f2>summary::-webkit-details-marker{display:none}.mxas-f2>summary:after{content:"▾";color:#ebd38f}.mxas-f2[open]>summary:after{content:"▴"}.mxas-f2>div{padding:0 14px 14px}.mxas-f2 .mxas-c{margin:0}
.mxas-c{padding:16px 18px;border-radius:16px;background:#e8edff;color:#1a1740;margin:0 0 12px}.mxas-c h3{margin:0 0 6px;font-size:1.2rem;line-height:1.25;color:#2b3a86}.mxas-c h4{margin:16px 0 4px;color:#2b3a86;font-size:1.02rem}.mxas-c p{margin:0 0 10px;line-height:1.6;color:#1a1740}.mxas-c p:last-child{margin-bottom:0}.mxas-c ul,.mxas-c ol{margin:4px 0 10px;padding-left:22px;line-height:1.55}.mxas-c .ub{padding:10px 12px;border-radius:12px;background:#fff;border:1px solid #bcc9f5;margin:10px 0;line-height:1.5}.mxas-c .ub>b{display:block;margin:0 0 2px;color:#3b4fa0;font-size:.85rem}.mxas-art{margin:0 0 4px!important;font-size:.85rem;font-weight:700;color:#3b4fa0!important}.mxas-zi{font-weight:600}
.mxas-b{padding:11px 16px;border-radius:12px;border:0;background:#d9b95f;color:#1a1405;font:inherit;font-weight:800;line-height:1.25;cursor:pointer}.mxas-b.s{background:#120c2e;box-shadow:inset 0 0 0 1px #8aa0d8;color:#e8edff}.mxas-b.ok{background:#7fb98a;color:#0b2a16}.mxas-b[disabled]{opacity:.45;cursor:default}.mxas-bs{display:flex;flex-wrap:wrap;gap:8px;margin:12px 0 0}.mxas-top .mxas-b{padding:13px 20px}.mxas-ln{padding:6px 0;background:none;border:0;color:#3b4fa0;text-decoration:underline;font:inherit;font-size:.9rem;cursor:pointer}.mxas-ch .mxas-ln{color:#bcc9f5}
.mxas-st{display:flex;gap:10px;margin:10px 0}.mxas-st div{flex:1;padding:10px 12px;border-radius:12px;background:#fff;border:1px solid #bcc9f5;text-align:center}.mxas-st b{display:block;font-size:1.5rem;color:#2b3a86}.mxas-st span{font-size:.82rem;color:#3b4fa0}
.mxas-2{display:grid;grid-template-columns:300px minmax(0,1fr);gap:12px;align-items:start}.mxas-l{display:flex;flex-direction:column;gap:5px}.mxas-l h4{margin:0;font-size:.95rem;color:#ebd38f}.mxas-l button{display:flex;flex-wrap:wrap;align-items:center;gap:2px 8px;padding:9px 11px;border-radius:12px;border:1px solid #3a4778;background:linear-gradient(180deg,#171030,#0b0818);color:#fff;font:inherit;font-weight:600;font-size:.92rem;line-height:1.3;text-align:left;cursor:pointer}.mxas-l button.an{border-color:#d9b95f;box-shadow:0 0 14px rgba(217,185,95,.3)}.mxas-l button em{flex:none;width:22px;height:22px;border-radius:50%;display:grid;place-items:center;font-style:normal;font-size:.75rem;background:#120c2e;border:1px solid #8aa0d8;color:#e8edff}.mxas-l button.ok em{background:#7fb98a;border-color:#7fb98a;color:#0b2a16}.mxas-l button .t{flex:1;min-width:0}.mxas-l button small{flex:0 0 100%;padding-left:30px;font-size:.76rem;font-weight:500;color:#bcc9f5}.mxas-l button small:empty{display:none}.mxas-l button.ok small{color:#9fe0ad}.mxas-l button.cur small{color:#ebd38f}.mxas-l button .st{color:#d9b95f}
.mxas-kl{display:flex;flex-direction:column;gap:5px;margin:0 0 4px}.mxas-kl>button{margin:0 0 5px;width:100%}.mxas-kl>summary{cursor:pointer;list-style:none;display:flex;align-items:center;gap:8px;padding:8px 4px}.mxas-kl>summary::-webkit-details-marker{display:none}.mxas-kl>summary h4{flex:1}.mxas-kl .kc{font-size:.8rem;color:#bcc9f5}.mxas-kl>summary:after{content:"▾";color:#d9b95f}.mxas-kl:not([open])>summary:after{content:"▸"}.mxas-l>h4{padding:8px 4px 2px}
.mxas-d,.mxas-back{display:none}.mxas-d.an{display:block}.mxas-dots{display:flex;gap:6px;margin:6px 0 8px}.mxas-dots i{flex:1;max-width:90px;height:10px;border-radius:99px;background:#fff;border:1px solid #8aa0d8}.mxas-dots i.on{background:#d9b95f;border-color:#d9b95f}.mxas-hn{font-size:.9rem;color:#3b4fa0!important}
.mxas-f select,.mxas-f textarea,.mxas-f input:not([type=checkbox]){width:100%;margin:4px 0;padding:10px 12px;border-radius:12px;border:1px solid #8aa0d8;background:#fff!important;color:#1a1740!important;-webkit-text-fill-color:#1a1740!important;font:inherit;font-size:16px}.mxas-f ::placeholder{color:#5d6794!important;-webkit-text-fill-color:#5d6794!important;opacity:1}.mxas-in ::placeholder{color:#bcc9f5!important;-webkit-text-fill-color:#bcc9f5!important;opacity:1}.mxas-f label{display:block;margin:10px 0 0;font-size:.88rem;font-weight:700;color:#3b4fa0}
.mxas-m{display:flex;flex-direction:column;gap:10px;max-height:56vh;min-height:120px;overflow:auto;padding:4px 2px 8px}.mxas-r{display:flex;gap:10px;align-items:flex-start}.mxas-r.u{justify-content:flex-end}.mxas-r .mxas-av{width:40px;height:40px}.mxas-x{max-width:min(86%,660px);padding:10px 13px;border-radius:16px;font-size:1.02rem;line-height:1.5;white-space:pre-wrap;overflow-wrap:anywhere}.mxas-x.a{background:#e8edff;color:#1a1740;border-bottom-left-radius:4px}.mxas-x.a b{display:block;margin:0 0 3px;font-size:.82rem;color:#3b4fa0}.mxas-x.u{background:#5b34d1;color:#fff;border-bottom-right-radius:4px}
.mxas-in{display:flex!important;flex-direction:row!important;align-items:stretch!important;gap:8px;margin:10px 0 0;width:100%}.mxas-in textarea{background:#120c2e!important;color:#fff!important;-webkit-text-fill-color:#fff!important;caret-color:#fff!important;text-indent:0!important;padding:10px 12px!important;opacity:1!important;flex:1 1 0!important;min-width:0!important;width:auto!important;min-height:64px!important;height:64px;font:inherit;font-size:16px!important;resize:none;border-radius:14px;border:1px solid #8aa0d8}.mxas-in button{flex:0 0 auto!important;width:auto!important;min-width:84px!important;height:64px!important;padding:0 14px!important;font:inherit;font-size:15px!important;line-height:1!important;margin:0!important;border-radius:14px;border:0;background:#d9b95f;color:#1a1405;font-weight:800;cursor:pointer}
.mxas-pz{margin:8px 0 0;padding:10px 14px;border-radius:14px;background:#120c2e;border:1px solid #d9b95f;color:#f3d27a;font-weight:800;text-align:center}.mxas-ev{margin:10px 0 0;padding:12px 14px;border-radius:14px;background:#fff;border:1px solid #bcc9f5;color:#1a1740;white-space:pre-wrap;line-height:1.5}
.mxas-tab{width:100%;border-collapse:collapse;margin:8px 0;background:#fff;border-radius:12px;overflow:hidden}.mxas-tab th,.mxas-tab td{padding:8px 10px;text-align:left;border-bottom:1px solid #dfe5fb;font-size:.92rem;color:#1a1740;background:none}.mxas-tab th{color:#3b4fa0}
.mxas-e{display:block;width:100%;margin:6px 0 0;padding:10px 12px;border:1px solid #bcc9f5;border-radius:12px;background:#fff;color:#1a1740;font:inherit;line-height:1.4;text-align:left;cursor:pointer}.mxas-e b{color:#2b3a86}.mxas-e span{display:block;font-size:.9rem;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
@media(max-width:1000px) and (min-width:761px){.mxas-2{grid-template-columns:240px minmax(0,1fr)}}
@media(max-width:760px){.mxas{padding:10px}.mxas-2{grid-template-columns:minmax(0,1fr)}.mxas[data-tab=start] .mxas-k .mxas-av{width:72px;height:72px}.mxas[data-tab=start] .mxas-k h2{font-size:1.25rem}.mxas-k h2{font-size:1.08rem}.mxas-top .mxas-b{display:block;width:100%}.mxas-z{justify-content:space-between;gap:6px 10px;font-size:.88rem}.mxas-t{grid-template-columns:repeat(2,minmax(0,1fr))}:is(.mxas-w>div,.mxas-q){grid-template-columns:repeat(2,minmax(0,1fr))}.mxas-c{padding:14px}.mxas-l button{min-height:44px}.mxas-bs>.mxas-b{flex:1 1 100%}.mxas-bs.zwei>.mxas-b{flex:1 1 40%}.mxas-2>div:last-child{display:none}.mxas-p.dt .mxas-2>div:last-child{display:block}.mxas-p.dt :is(.mxas-l,.mxas-lk){display:none}.mxas-p.dt .mxas-back{display:inline-block;margin:0 0 10px}}
</style>
CSS;
}
function mxas_js() { return <<<'JS'
(function(){var D=__D__,R=document.getElementById("mxas");if(!R||R.mx)return;R.mx=1;
function $$(s,e){return Array.prototype.slice.call((e||R).querySelectorAll(s))}function q(s,e){return (e||R).querySelector(s)}function byId(i){return document.getElementById("mxas-"+i)}
function el(t,c,x){var e=document.createElement(t);if(c)e.className=c;if(x!=null)e.textContent=x;return e}
function roh(a,o){var f=new FormData();f.append("action",a);f.append("_ajax_nonce",D.n);for(var k in o)f.append(k,o[k]);return fetch(D.aj,{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.text().then(function(t){try{return JSON.parse(t)}catch(e){return null}})})}
/* Lag die Seite lange offen, ist der Sicherheitsschlüssel abgelaufen (Antwort -1): einmal neu holen und wiederholen */
function post(a,o){return roh(a,o).then(function(j){if(j&&typeof j==="object")return j;return roh("mxas_nonce",{}).then(function(n){if(!n||!n.success)return {success:false,data:"Bitte lade die Seite neu und melde dich an."};D.n=n.data;return roh(a,o).then(function(k){return k&&typeof k==="object"?k:{success:false,data:""}})})})}
function fehler(j){return (j&&typeof j.data==="string"&&j.data)||"Das hat nicht geklappt. Bitte noch einmal."}
function ymd(d){d=d||new Date();return d.getFullYear()+"-"+("0"+(d.getMonth()+1)).slice(-2)+"-"+("0"+d.getDate()).slice(-2)}
function dtag(s){var a=s.split("-");return (+a[2])+"."+(+a[1])+"."+a[0]}
function mob(){return window.matchMedia("(max-width:760px)").matches}
function merk(k,v){try{if(v===undefined)return sessionStorage.getItem("mxas_"+k)||"";sessionStorage.setItem("mxas_"+k,v)}catch(e){return ""}}
var LADE=1,HIST=0;
function hoch(e){(e||R).scrollIntoView({behavior:"smooth",block:"start"})}
function detail(P){if(!mob()||P.classList.contains("dt"))return;P.classList.add("dt");if(!LADE){try{history.pushState({mxas:1},"");HIST=1}catch(e){}}}
function zurueck(){$$(".mxas-p").forEach(function(p){p.classList.remove("dt")});HIST=0}
window.addEventListener("popstate",function(){if(HIST){zurueck();hoch()}});
function tab(t){R.dataset.tab=t;merk("tab",t);$$(".mxas-t button").forEach(function(b){var a=b.dataset.t===t;b.classList.toggle("an",a);b.setAttribute("aria-current",a?"page":"false")});$$(".mxas-p").forEach(function(p){p.classList.toggle("an",p.dataset.p===t)})}
/* Üben und Erkenntnisse: ein Bereich links, sein Inhalt rechts */
function pane(key){var p=q("[data-pn=\""+key+"\"]");if(!p)return;var P=p.closest(".mxas-p");$$("[data-pn]",P).forEach(function(x){x.classList.toggle("an",x===p)});$$("[data-nx]",P).forEach(function(b){b.classList.toggle("an",b.dataset.nx===key)});P.dataset.pan=key;merk("pan_"+P.dataset.p,key);if(key==="prot:reisen")liste("reisen");if(key==="prot:checks")liste("checks");return P}
/* Ein Ziel für alle Knöpfe: start, kurs, ueben, erk, item:ID, sp:ID (mit Gespräch), reise:ID oder ein Bereich wie nacht:abend */
function zu(z){var g=z.split(":"),P;if(g[0]==="item"||g[0]==="sp"){tab("kurs");sel(g[1],true,g[0]==="sp");if(g[0]==="sp"){hoch(byId("ch"));return}}else if(g[0]==="reise"&&g[1]&&D.items[g[1]]){P=pane("reise:los");byId("rit").value=g[1];reiseWahl();tab("ueben");detail(P)}else if(q("[data-pn=\""+z+"\"]")){P=pane(z);tab(P.dataset.p);detail(P)}else{zurueck();tab(g[0])}hoch()}
var cur="";
function sel(i,open,ch){if(!D.items[i])i=D.akt||Object.keys(D.items)[0];cur=i;merk("item",i);var P=q("[data-p=kurs]");if(open)detail(P);$$("[data-w]").forEach(function(b){var a=b.dataset.w===i;b.classList.toggle("an",a);if(a&&open){b.closest("details").open=true}});$$("[data-d]").forEach(function(d){d.classList.toggle("an",d.dataset.d===i)});var C=byId("ch"),z=ch||(D.chat[i]||[]).length>0;C.hidden=!z;P.classList.toggle("ch",z);if(z)showL(i);weiter()}
function heute(i){return !!(D.p.log[i]||{})[ymd()]}
/* Nächster Schritt: die erste offene Station des Weges. Ist die Übung für heute schon eingetragen, kommt die nächste Lektion dran. */
function naechst(ab){var o=D.weg.filter(function(i){return !D.p.done[i]&&i!==ab});if(!o.length)return null;var i=o[0];if(D.items[i].typ==="training"&&heute(i)){for(var k=1;k<o.length;k++){if(D.items[o[k]].typ==="lektion")return {i:o[k],lies:1}}return {i:i,morgen:1}}return {i:i}}
function wtext(n){var t=D.items[n.i];return (n.morgen?"Morgen geht es weiter: ":(t.typ==="lektion"?"Lesen: ":(t.typ==="training"?"Üben: ":"")))+t.titel}
function weiter(){var N=byId("nx"),b=q("button",N),n=naechst(cur);N.hidden=!n||!(D.p.done[cur]||heute(cur));if(!N.hidden){b.textContent=wtext(n);b.dataset.zu="item:"+n.i}var h=naechst(""),s=byId("hero");if(h){s.textContent=(Object.keys(D.p.done).length||Object.keys(D.p.log).length||Object.keys(D.chat).length?"Weitermachen: ":"Beginnen: ")+D.items[h.i].titel;s.dataset.zu="item:"+h.i}else{s.textContent="Auf Reise gehen";s.dataset.zu="reise:los"}}
function rend(){var tage={},id;D.akt=(naechst("")||{}).i||"";for(id in D.items){var it=D.items[id],ok=!!D.p.done[id],lg=D.p.log[id]||{},c=Object.keys(lg).length,w=D.weg.indexOf(id)>=0,b=q("[data-w=\""+id+"\"]"),d=q("[data-d=\""+id+"\"]");for(var x in lg)tage[x]=1;
b.classList.toggle("ok",ok);b.classList.toggle("cur",id===D.akt);q("small",b).textContent=id===D.akt?"Jetzt dran"+(c?", "+c+" von "+it.tage+" Tagen":""):(ok?(it.typ==="lektion"?"":"erledigt"):(c?c+" von "+it.tage+" Tagen":(it.typ==="lektion"||w?"":"freiwillig")));q(".st",b).textContent=w&&it.typ!=="lektion"?"★":"";
var dt=q(".mxas-dots",d);if(dt){dt.innerHTML="";for(var k=0;k<it.tage;k++)dt.appendChild(el("i",k<c?"on":""));q(".mxas-dots+.mxas-hn",d).textContent=ok?"Abgeschlossen. Du kannst jederzeit weiter eintragen.":(heute(id)?"Heute ist eingetragen. ":"")+"Noch "+(it.tage-c)+(it.tage-c===1?" Tag":" Tage")+" bis zum Abschluss.";q("[data-ci]",d).textContent=heute(id)?"Heutigen Eintrag ändern":"Heute eintragen";var kn=q("[data-kann]",d);kn.textContent=ok?"Wieder öffnen":"Kann ich schon"}
var ab=q("[data-ac]",d);if(ab){ab.textContent=ok?"✓ Gelesen":"Gelesen";ab.classList.toggle("ok",ok)}}
$$(".mxas-kl").forEach(function(d){var bs=$$("button[data-w]",d),ws=bs.filter(function(b){return D.weg.indexOf(b.dataset.w)>=0});if(!ws.length)ws=bs;var n=ws.filter(function(b){return D.p.done[b.dataset.w]}).length;q(".kc",d).textContent=n+" von "+ws.length;var t=q("[data-kap=\""+d.dataset.k+"\"]");if(t){q("u",t).style.width=Math.round(100*n/ws.length)+"%";q("span",t).textContent=n+" von "+ws.length;t.classList.toggle("ok",n===ws.length);t.classList.toggle("on",!!q("button.cur",d))}});
var mx=0;D.p.rep.forEach(function(r){mx=Math.max(mx,r.stufe);tage[r.tag||ymd(new Date(r.t*1000))]=1});for(id in D.p.log)for(var y in D.p.log[id])mx=Math.max(mx,D.p.log[id][y].s||0);
q("[data-stat=erl]").textContent=D.weg.filter(function(i){return D.p.done[i]}).length+" von "+D.weg.length;q("[data-stat=tage]").textContent=Object.keys(tage).length;q("[data-stat=rei]").textContent=D.p.rep.length;q("[data-stat=max]").textContent=mx;tabellen();weiter()}
function daten(j){if(!j||!j.data)return;if(j.data.p)D.p=j.data.p;if(j.data.weg)D.weg=j.data.weg;rend();["reisen","checks"].forEach(function(a){if(q("[data-pn=\"prot:"+a+"\"].an")&&!LS[a].auf)liste(a)})}
function speichern(o,b,cb,z){if(b)b.disabled=true;return post("mxas_save",o).then(function(j){if(b)b.disabled=false;if(j&&j.success){daten(j);cb&&cb(j)}else if(z)z.textContent=fehler(j);else alert(fehler(j))}).catch(function(){if(b)b.disabled=false;if(z)z.textContent="Keine Verbindung. Dein Text steht noch da, bitte noch einmal.";else alert("Keine Verbindung. Bitte noch einmal.")})}
/* Auswertung: Übungen im Vergleich */
function tabellen(){$$("[data-tab-k]").forEach(function(z){var ks=z.dataset.tabK.split(","),l=[];for(var id in D.items){var it=D.items[id],lg=D.p.log[id];if(ks.indexOf(it.k)<0||!lg)continue;var s=[];for(var d in lg)if(lg[d].s!=null)s.push(lg[d].s);if(s.length)l.push([it.titel,s.length,Math.max.apply(null,s),s.reduce(function(a,b){return a+b},0)/s.length])}if(z.dataset.reisen)D.p.rep.forEach(function(r){l.push([r.titel,1,r.stufe,r.stufe])});z.innerHTML="";if(!l.length){z.appendChild(el("p","","Hier erscheint dein Vergleich, sobald du die ersten Übungen eingetragen hast."));return}l.sort(function(a,b){return b[2]-a[2]||b[3]-a[3]});var t=el("table","mxas-tab"),h=el("tr");["Übung","Tage","Höchste Stufe","Schnitt"].forEach(function(x){h.appendChild(el("th","",x))});t.appendChild(h);l.slice(0,20).forEach(function(r){var tr=el("tr");[r[0],r[1],r[2],r[3].toFixed(1).replace(".",",")].forEach(function(x){tr.appendChild(el("td","",x))});t.appendChild(tr)});z.appendChild(t)})}
/* Gespräch in der Lektion */
function row(M,c,t){var r=el("div","mxas-r "+c),m=el("div","mxas-x "+c);if(c==="a"){var i=el("i","mxas-av");i.style.backgroundImage="url("+D.img+")";r.appendChild(i);m.appendChild(el("b","","Luna"))}m.appendChild(document.createTextNode(t));r.appendChild(m);M.appendChild(r);M.scrollTop=M.scrollHeight;return m}
function ask(M,k,txt,extra,feld,cb){var w=row(M,"a","…"),o={msg:txt,k:k};for(var x in extra)o[x]=extra[x];function weg(t){w.lastChild.textContent=t+(feld?" Dein Text steht wieder unten.":"");if(feld&&!feld.value)feld.value=txt}
post("mxas_chat",o).then(function(j){var ok=!!(j&&j.success);if(ok){w.lastChild.textContent=j.data.a;D.chat[k]=(D.chat[k]||[]).concat([{r:"u",t:txt},{r:"a",t:j.data.a}]);if(j.data.neu){var m=row(M,"a","Ich habe dir eine Übung in den Kurs gelegt: "+j.data.neu+"."),b=el("button","mxas-b","Übung öffnen");b.type="button";b.style.marginTop="8px";b.onclick=function(){merk("tab","kurs");merk("item",j.data.neuid);location.reload()};m.appendChild(el("br"));m.appendChild(b)}}else weg(fehler(j));M.scrollTop=M.scrollHeight;cb&&cb(ok?j.data.p:0,ok)}).catch(function(){weg("Keine Verbindung.");cb&&cb(0,false)})}
var LM=byId("lm"),LT=byId("lt"),LB=byId("ls"),LK="",lb=false;
function showL(k){if(LK===k&&LM.childNodes.length)return;LK=k;LM.innerHTML="";var h=D.chat[k]||[];if(!h.length)row(LM,"a",D.hi[k]);h.forEach(function(x){row(LM,x.r,x.t)})}
function sendL(){var t=LT.value.trim();if(lb||!t)return;lb=true;LB.disabled=true;row(LM,"u",t);LT.value="";ask(LM,LK,t,{},LT,function(){lb=false;LB.disabled=false})}
function enter(t,f){t.addEventListener("keydown",function(e){if(e.key==="Enter"&&!e.shiftKey&&window.matchMedia("(hover:hover)").matches){e.preventDefault();f()}})}
LB.addEventListener("click",sendL);enter(LT,sendL);
byId("ln").addEventListener("click",function(){if(!confirm("Dieses Gespräch löschen und neu beginnen?"))return;post("mxas_neu",{k:LK}).then(function(){D.chat[LK]=[];var k=LK;LK="";showL(k)})});
/* Reise: Auswahl, live, Protokoll */
var RM=byId("rm"),RT=byId("rt"),RS=byId("rs"),rb=false,RI=null,rs=D.rs||null,ANK=function(){return (D.p.note.d4||"").trim()};
function rview(v){["rset","rlive","prf"].forEach(function(x){byId(x).hidden=x!==v})}
function reiseWahl(){var i=byId("rit").value,it=D.items[i],f=D.p.fav||[];if(it&&it.ziel)byId("ziel").value=it.ziel;if(f[0])byId("tech").value=f[0];else if(it&&it.tech)byId("tech").value=it.tech;byId("rtx").textContent=it?it.text:"Du wählst Technik und Ziel selbst."}
byId("rit").addEventListener("change",reiseWahl);
function wahl(m){return {tech:byId("tech").value,ziel:byId("ziel").value,item:byId("rit").value,meth:m}}
function pause(s){clearInterval(RI);var z=byId("pz");z.hidden=!s;if(!s)return;var bis=Date.now()+s*1000;function t(){var r=Math.ceil((bis-Date.now())/1000);if(r<=0){clearInterval(RI);z.textContent="Wenn du bereit bist, tippe auf Weiter oder schreib, was du erlebst."}else z.textContent="Halte still: noch "+r+" Sekunden"}t();RI=setInterval(t,1000)}
function sendR(txt,feld){if(rb||!txt||!rs)return;rb=true;RS.disabled=true;row(RM,"u",txt);pause(0);if(feld)feld.value="";ask(RM,"r",txt,rs,feld,function(p){rb=false;RS.disabled=false;pause(p)})}
byId("go").addEventListener("click",function(){rs=wahl("live");post("mxas_neu",{k:"r"}).then(function(){D.chat.r=[];RM.innerHTML="";rview("rlive");rb=false;sendR("Ich bin bereit. Bitte beginne mit der Vorbereitung.")}).catch(function(){alert("Keine Verbindung. Bitte noch einmal.")})});
RS.addEventListener("click",function(){sendR(RT.value.trim(),RT)});enter(RT,function(){sendR(RT.value.trim(),RT)});
byId("wt").addEventListener("click",function(){sendR("Weiter.")});
/* Zurückholen kommt sofort und ohne KI */
byId("zr").addEventListener("click",function(){pause(0);row(RM,"a","Komm jetzt zurück. "+(ANK()?"Ruf deinen Anker ab: "+ANK()+". ":"")+"Denk an deinen Körper und spür sein Gewicht. Bewege Finger und Zehen. Atme tief ein und lang aus. Öffne die Augen und nenn leise deinen Namen und wo du bist. Bleib noch einen Moment liegen, trink dann etwas und schreib auf, was du erlebt hast.")});
function protokoll(r){if(r)rs=r;pause(0);rview("prf");byId("pfo").hidden=false;byId("pfe").hidden=true;byId("pev").textContent="";byId("ptx").focus({preventScroll:true})}
byId("end").addEventListener("click",function(){protokoll();hoch()});
byId("psv").addEventListener("click",function(){var b=this,tx=byId("ptx"),z=byId("pev"),r=rs||{};speichern({act:"rep",id:r.item||"",tech:r.tech||"",ziel:r.ziel||"",meth:r.meth||"",stufe:byId("pst").value,text:tx.value},b,function(j){var leer=!tx.value.trim();tx.value="";byId("pst").value="0";byId("pfo").hidden=true;byId("pfe").hidden=false;post("mxas_neu",{k:"r"});D.chat.r=[];rs=null;auswerten(j.data.t,z,leer);K.neuladen()},z)});
/* Luna antwortet auf ein gespeichertes Protokoll */
function auswerten(t,z,leer){if(leer){z.textContent="Gespeichert.";return}z.textContent="Gespeichert. Luna liest dein Protokoll …";post("mxas_ev",{t:t}).then(function(j){if(j&&j.success){D.p=j.data.p;z.textContent="Luna: "+j.data.ev}else z.textContent="Gespeichert. Luna konnte gerade nicht antworten, dein Protokoll ist aber da."}).catch(function(){z.textContent="Gespeichert. Luna konnte gerade nicht antworten, dein Protokoll ist aber da."})}
byId("pnew").addEventListener("click",function(){rview("rset")});
/* Protokoll und Check-ins: suchen, ansehen, ändern, löschen */
var LS={reisen:{s:"",n:6,auf:0},checks:{s:"",n:8,auf:0}};
function eintraege(a){var o=[];if(a==="reisen"){D.p.rep.forEach(function(r){o.push({k:r.t,d:r.tag||ymd(new Date(r.t*1000)),titel:r.titel,st:"Stufe "+r.stufe,w:r.stufe,opt:D.stufen,tx:r.text||"",ev:r.ev||""})});o.reverse()}else{for(var id in D.p.log)for(var d in D.p.log[id]){var x=D.p.log[id][d],g=x.g!=null;if(!D.items[id])continue;o.push({k:id,d:d,titel:D.items[id].titel,st:g?D.gut[x.g]:"Stufe "+x.s,w:g?x.g:x.s,opt:g?D.gut:D.stufen,tx:x.n||""})}o.sort(function(p,r){return p.d<r.d?1:-1})}return o}
function liste(a){var L=LS[a],z=byId("l-"+a),alle=eintraege(a),s=L.s.toLowerCase(),t=alle.filter(function(e){return !s||(dtag(e.d)+" "+e.titel+" "+e.st+" "+e.tx).toLowerCase().indexOf(s)>=0});L.auf=0;z.innerHTML="";byId("s-"+a).hidden=alle.length<7;if(!t.length){z.appendChild(el("p","",alle.length?"Dazu gibt es keinen Eintrag.":(a==="reisen"?"Hier stehen deine Reisen und Nächte, sobald du die erste aufgeschrieben hast.":"Hier stehen deine Übungstage, sobald du den ersten eingetragen hast.")));return}
t.slice(0,L.n).forEach(function(e){var b=el("button","mxas-e");b.type="button";b.appendChild(el("b","",dtag(e.d)+", "+e.titel));b.appendChild(el("span","",e.st+(e.tx?": "+e.tx:"")));b.onclick=function(){zeigen(a,e)};z.appendChild(b)});if(t.length>L.n){var m=el("button","mxas-b s","Mehr anzeigen ("+(t.length-L.n)+")");m.type="button";m.style.marginTop="10px";m.onclick=function(){L.n+=12;liste(a)};z.appendChild(m)}}
function zeigen(a,e){var z=byId("l-"+a),f=el("div","mxas-f"),bs=el("div","mxas-bs zwei"),h=el("p","mxas-hn"),s=el("select"),t=el("textarea");LS[a].auf=1;z.innerHTML="";byId("s-"+a).hidden=true;function kn(c,x,fn){var b=el("button",c,x);b.type="button";b.onclick=function(){fn(b)};return b}z.appendChild(kn("mxas-ln","← Alle Einträge",function(){liste(a)}));z.appendChild(el("h4","",e.titel));z.appendChild(el("p","mxas-art",dtag(e.d)));
for(var o in e.opt){var p=el("option","",e.opt[o]);p.value=o;s.appendChild(p)}s.value=e.w;t.rows=a==="reisen"?8:3;t.maxLength=a==="reisen"?5000:600;t.value=e.tx;s.setAttribute("aria-label","Stufe");t.setAttribute("aria-label","Text");f.appendChild(s);f.appendChild(t);z.appendChild(f);if(e.ev)z.appendChild(el("div","mxas-ev","Luna: "+e.ev));
var R_=a==="reisen";bs.appendChild(kn("mxas-b","Änderung speichern",function(b){speichern(R_?{act:"rep_edit",t:e.k,stufe:s.value,text:t.value}:{act:"tag",id:e.k,date:e.d,stufe:s.value,note:t.value},b,function(){LS[a].auf=0;liste(a);K.neuladen()},h)}));bs.appendChild(kn("mxas-b s","Löschen",function(b){if(!confirm("Diesen Eintrag löschen?"))return;speichern(R_?{act:"rep_weg",t:e.k}:{act:"tag_weg",id:e.k,date:e.d},b,function(){LS[a].auf=0;liste(a);K.neuladen()},h)}));z.appendChild(bs);z.appendChild(h)}
["reisen","checks"].forEach(function(a){byId("s-"+a).addEventListener("input",function(){LS[a].s=this.value.trim();LS[a].n=12;liste(a)})});
/* Knöpfe */
R.addEventListener("click",function(ev){var b=ev.target.closest("button");if(!b||!R.contains(b))return;var d=b.dataset;
if(d.t){zurueck();tab(d.t);if(d.t==="ueben"||d.t==="erk")pane(q("[data-p="+d.t+"]").dataset.pan);return}
if(d.back){if(HIST)history.back();else{zurueck();hoch()}return}
if(d.zu){zu(d.zu);return}
if(d.w){sel(d.w,true);if(mob())hoch();return}
if(d.nx){detail(pane(d.nx));if(mob())hoch();return}
if(d.kap){tab("kurs");var k=q(".mxas-kl[data-k=\""+d.kap+"\"]"),o=$$("button[data-w]",k).filter(function(x){return D.weg.indexOf(x.dataset.w)>=0&&!D.p.done[x.dataset.w]})[0]||q("button[data-w]",k);$$(".mxas-kl").forEach(function(x){x.open=x===k});sel(o.dataset.w,!mob());hoch(mob()?k:R);return}
if(d.ac||d.kann){var i=d.ac||d.kann;speichern({act:D.p.done[i]?"undone":"done",id:i},b);return}
if(d.ci){var x=q("[data-d=\""+d.ci+"\"]"),h=q(".mxas-dots+.mxas-hn",x);speichern({act:"tag",id:d.ci,date:ymd(),stufe:q(".ci-s",x).value,note:q(".ci-n",x).value},b,function(){K.neuladen()},h);return}
if(d.nt){var a=q("textarea[data-nf=\""+d.nt+"\"]"),m=a.closest(".mxas-f").querySelector(".mxas-hn");speichern({act:"note",id:d.nt,note:a.value},b,function(){m.textContent="Gespeichert. Luna kennt es jetzt."},m);return}
if(d.fav){var v=q(".mxas-fvm");speichern({act:"fav",f1:byId("f1").value,f2:byId("f2").value},b,function(){v.textContent="Gespeichert. Diese Techniken sind bei deinen Reisen vorausgewählt.";reiseWahl()},v);return}
if(d.eweg){if(confirm("Diese Übung aus dem Kurs nehmen? Deine Einträge dazu bleiben gespeichert."))speichern({act:"eigen_weg",id:d.eweg},b,function(){merk("item","");location.reload()});return}
if(d.pr){var id=d.pr,m2=q("[data-pm=\""+id+"\"]"),o2={id:id,act:"praxis"};if(D.quiz[id]){var an=$$("[data-qz=\""+id+"\"] select").map(function(s){return parseInt(s.value,10)});if(an.indexOf(-1)>=0){m2.textContent="Wähle bitte bei jeder Frage eine Antwort.";return}o2.act="quiz";o2.ant=JSON.stringify(an)}speichern(o2,b,function(j){if(j.data.fb){$$("[data-qz=\""+id+"\"] .fb").forEach(function(e,n){e.textContent=(j.data.fb[n].ok?"✓ Richtig. ":"Richtig wäre: ")+j.data.fb[n].e});m2.textContent=j.data.ok+" von "+j.data.n+" auf Anhieb gewusst."}else m2.textContent=j.data.msg},m2)}
});
for(var qi in D.quiz){(function(id){var c=q("[data-qz=\""+id+"\"]");D.quiz[id].forEach(function(it,i){var d=el("div","mxas-f"),s=el("select"),o=el("option","","Antwort wählen");d.appendChild(el("label","",(i+1)+". "+it.q));o.value=-1;s.appendChild(o);s.setAttribute("aria-label",it.q);it.o.forEach(function(t,k){var p=el("option","",t);p.value=k;s.appendChild(p)});d.appendChild(s);d.appendChild(el("p","mxas-hn fb"));c.appendChild(d)})})(qi)}
var K=window.mxasK={D:D,post:post,zu:zu,pane:pane,ymd:ymd,fehler:fehler,daten:daten,auswerten:auswerten,protokoll:protokoll,wahl:wahl,anker:ANK,neuladen:function(){}};
/* Start: Vorauswahl nach Tageszeit, nach dem Neuladen wieder dort, wo man war */
(function(){var h=new Date().getHours(),vor={ueben:h>=5&&h<11?"nacht:morgen":(h>=18?"nacht:abend":(h<5?"nacht:weck":"ueben:still")),erk:"prot:reisen"};for(var t in vor){pane(merk("pan_"+t)||vor[t]);if(!q("[data-p="+t+"] [data-pn].an"))pane(vor[t])}
rend();if(mob()||D.akt)$$(".mxas-kl").forEach(function(d){d.open=!!q("button.cur",d)});sel(merk("item")||D.akt);reiseWahl();if(rs&&(D.chat.r||[]).length){RM.innerHTML="";D.chat.r.forEach(function(x){row(RM,x.r,x.t)});rview("rlive")}else{rs=null;rview("rset")}
var t0=merk("tab");if(q(".mxas-t button[data-t=\""+t0+"\"]"))tab(t0);LADE=0})();
})();
JS;
}
function mxas_html() {
	if ( ! mxas_ok() ) { return ''; }
	$kl = mxas_klassen(); $p = mxas_p(); $items = mxas_items(); $chat = mxas_chats(); $akt = mxas_aktuell(); $lehre = mxas_lehre(); $nf = mxas_notizfelder();
	$img = esc_url( plugins_url( 'img/luna-gesicht.jpg', MXC_FILE ) ); $T = mxas_techniken(); $Z = mxas_ziele(); $S = mxas_stufen(); $e = 'esc_html';
	$rs = isset( $chat['rs'] ) && is_array( $chat['rs'] ) ? $chat['rs'] : null; unset( $chat['rs'] ); $frei = (array) ( $chat['f'] ?? array() ); unset( $chat['f'] );
	$im = array(); $hi = array(); foreach ( $items as $id => $it ) { $im[ $id ] = array( 'k' => $it['klasse'], 'typ' => $it['typ'], 'titel' => $it['titel'], 'tage' => $it['tage'], 'ziel' => $it['ziel'], 'tech' => $it['tech'] ) + ( 'reise' === $it['typ'] ? array( 'text' => $it['text'] ) : array() ); $hi[ $id ] = mxas_hallo( $it ); }
	$quiz = array(); foreach ( array( 'g_p', 'v_p' ) as $qid ) { foreach ( mxas_quiz( $qid ) as $q ) { $quiz[ $qid ][] = array( 'q' => $q[0], 'o' => $q[1] ); } }
	$js = array( 'aj' => admin_url( 'admin-ajax.php' ), 'n' => wp_create_nonce( 'mxas' ), 'items' => $im, 'p' => mxas_js_p(), 'weg' => mxas_weg(), 'chat' => (object) $chat, 'akt' => $akt, 'stufen' => $S, 'gut' => mxas_gut(), 'img' => $img, 'hi' => (object) $hi, 'rs' => $rs, 'quiz' => (object) $quiz );
	$auf = function ( $t, $x ) { return '<details class="mxas-f2"><summary>' . esc_html( $t ) . '</summary><div>' . $x . '</div></details>'; };
	$h = mxas_css() . '<div class="mxas" id="mxas" data-tab="start"><div class="mxas-k"><i class="mxas-av" style="background-image:url(' . $img . ')"></i><div><h2>Astralreisen mit Luna</h2><p>Du lernst, deinen Körper bewusst zu verlassen und sicher zurückzukommen.</p></div></div>'
		. '<div class="mxas-top"><button type="button" class="mxas-b" id="mxas-hero" data-zu="item:' . esc_attr( $akt ) . '">Weitermachen</button><div class="mxas-z"><span><b data-stat="erl">0</b> Schritte</span><span><b data-stat="tage">0</b> Übungstage</span><span><b data-stat="rei">0</b> Reisen und Nächte</span><span>Höchste Stufe <b data-stat="max">0</b></span></div></div>'
		. '<div class="mxas-t"><button type="button" class="an" data-t="start">Start</button><button type="button" data-t="kurs">Kurs</button><button type="button" data-t="ueben">Üben</button><button type="button" data-t="erk">Erkenntnisse</button></div>';
	// Start: der Weg auf einen Blick, vier Kacheln, alles Erklärende zum Aufklappen
	$h .= '<div class="mxas-p an" data-p="start"><div class="mxas-w"><b>Dein Weg</b><div>';
	foreach ( $kl as $kid => $k ) { if ( 'ke' === $kid ) { continue; } $t = explode( ': ', $k[0], 2 ); $h .= '<button type="button" data-kap="' . esc_attr( $kid ) . '"><small>' . $e( $t[0] ) . '</small><b>' . $e( $t[1] ?? '' ) . '</b><i><u></u></i><span></span></button>'; }
	$h .= '</div></div><div class="mxas-q">' . ( function_exists( 'mxan_start_kacheln' ) ? mxan_start_kacheln() : '' ) . '</div>';
	$li = ''; foreach ( $S as $i => $x ) { if ( $i ) { $li .= '<li>' . $e( $x ) . '</li>'; } }
	$h .= $auf( 'So läuft der Kurs', '<div class="mxas-c"><p>Lies eine Lektion, mach eine Übung und trag ein, wie weit du gekommen bist. Ein goldener Stern ★ zeigt die Übungen deines Weges, alles andere ist freiwillig. Du kannst überall hineinschauen und überspringen, was du schon kannst.</p><p>Fragen stellst du Luna direkt unter jeder Lektion. Mit den Übungen deines Weges bist du nach etwa fünf bis acht Wochen bei den Reisen, manchmal geht es viel schneller.</p></div>' );
	$h .= $auf( 'Die sieben Stufen des Lösens', '<div class="mxas-c"><p>Nach jeder Übung trägst du ein, welche Stufe du erreicht hast. Jede zählt.</p><ol>' . $li . '</ol></div>' );
	$h .= '</div>';
	// Kurs: links die Kapitel, rechts Lektion oder Übung und das Gespräch dazu
	$zei = array( 'lektion' => '✎', 'training' => '↻', 'reise' => '✦', 'pruefung' => '?', 'auswertung' => '▤' );
	$h .= '<div class="mxas-p" data-p="kurs"><div class="mxas-2"><div class="mxas-l">';
	foreach ( $kl as $kid => $k ) { $h .= '<details class="mxas-kl" data-k="' . esc_attr( $kid ) . '" open><summary><h4>' . $e( $k[0] ) . '</h4><span class="kc"></span></summary>'; foreach ( $k[2] as $id => $x ) { $h .= '<button type="button" data-w="' . esc_attr( $id ) . '"><em>' . $zei[ $x[0] ] . '</em><span class="t">' . $e( $x[1] ) . '</span><span class="st"></span><small></small></button>'; } $h .= '</details>'; }
	$h .= '</div><div><button type="button" class="mxas-b s mxas-back" data-back="1">← Alle Kapitel</button>';
	$tabk = array( 'w7' => 'k2,k3', 'v7' => 'k4', 'a14' => 'k5', 'p7' => 'k6,k7' );
	foreach ( $kl as $kid => $k ) { foreach ( $k[2] as $id => $x ) {
		$art = array( 'lektion' => 'Lektion', 'training' => 'Übung, ' . (int) $x[3] . ( 1 === (int) $x[3] ? ' Tag' : ' Tage' ), 'reise' => 'Reise', 'auswertung' => 'Auswertung', 'pruefung' => 'Freiwillig' );
		$i = esc_attr( $id ); $h .= '<div class="mxas-d" data-d="' . $i . '"><div class="mxas-c"><p class="mxas-art">' . $e( $k[0] . ' · ' . $art[ $x[0] ] ) . '</p><h3>' . $e( $x[1] ) . '</h3><p' . ( 'lektion' === $x[0] ? ' class="mxas-zi"' : '' ) . '>' . $e( $x[2] ) . '</p>';
		if ( isset( $lehre[ $id ] ) ) { foreach ( $lehre[ $id ]['t'] as $t ) { $h .= '<h4>' . $e( $t[0] ) . '</h4>'; foreach ( explode( "\n\n", $t[1] ) as $abs ) { $h .= '<p>' . nl2br( $e( $abs ) ) . '</p>'; } } $h .= '<div class="ub"><b>Kurz gesagt</b>' . $e( $lehre[ $id ]['k'] ) . '</div>'; }
		if ( isset( $nf[ $id ] ) ) { $h .= '<div class="mxas-f"><label for="mxas-nf-' . $i . '">' . $e( $nf[ $id ][0] ) . '</label><textarea id="mxas-nf-' . $i . '" data-nf="' . $i . '" rows="' . ( 'd4' === $id ? 2 : 3 ) . '" maxlength="1500" placeholder="' . esc_attr( $nf[ $id ][1] ) . '">' . $e( (string) ( $p['note'][ $id ] ?? '' ) ) . '</textarea><button type="button" class="mxas-b s" data-nt="' . $i . '">Speichern</button><p class="mxas-hn" aria-live="polite"></p></div>'; }
		$sp = '<button type="button" class="mxas-b s" data-zu="sp:' . $i . '">Luna fragen</button>';
		if ( 'pruefung' === $x[0] ) { $h .= ( 'quiz' === $x[4] ? '<div data-qz="' . $i . '"></div>' : '' ) . '<div class="mxas-bs"><button type="button" class="mxas-b" data-pr="' . $i . '">' . ( 'quiz' === $x[4] ? 'Antworten ansehen' : 'Nachsehen' ) . '</button></div><p class="mxas-hn" data-pm="' . $i . '" aria-live="polite"></p>'; }
		if ( 'training' === $x[0] ) {
			$g = in_array( $id, mxas_gut_ids(), true ); $h .= ( function_exists( 'mxan_train_html' ) ? mxan_train_html( $id ) : '' )
				. '<h4>Heute geübt?</h4><div class="mxas-dots"></div><p class="mxas-hn" aria-live="polite"></p><div class="mxas-f"><label>' . ( $g ? 'Wie gut hat es geklappt?' : 'Wie weit bist du gekommen?' ) . '</label><select class="ci-s">' . mxas_opts( $g ? mxas_gut() : $S ) . '</select><label>Was hast du gespürt oder gesehen? (wenn du magst)</label><textarea class="ci-n" rows="2" maxlength="600"></textarea></div>'
				. '<div class="mxas-bs"><button type="button" class="mxas-b" data-ci="' . $i . '">Heute eintragen</button><button type="button" class="mxas-b s" data-kann="' . $i . '">Kann ich schon</button>' . $sp . '</div>' . ( 'ke' === $kid ? '<button type="button" class="mxas-ln" data-eweg="' . $i . '">Übung aus dem Kurs nehmen</button>' : '' );
		}
		if ( 'reise' === $x[0] ) { $h .= '<div class="mxas-bs"><button type="button" class="mxas-b" data-zu="reise:' . $i . '">Reise vorbereiten</button>' . $sp . '</div>'; }
		if ( 'auswertung' === $x[0] ) {
			$h .= '<div data-tab-k="' . esc_attr( $tabk[ $id ] ?? '' ) . '"' . ( 'p7' === $id ? ' data-reisen="1"' : '' ) . '></div>';
			if ( 'a14' === $id ) { $fv = (array) $p['fav']; $h .= '<p>Wähle die zwei Techniken, mit denen du auf Reisen gehst. Du kannst sie jederzeit ändern.</p><div class="mxas-f"><label for="mxas-f1">Meine erste Technik</label><select id="mxas-f1"><option value="">Wählen</option>' . mxas_kurz_opts( $T, $fv[0] ?? '' ) . '</select><label for="mxas-f2">Meine zweite Technik</label><select id="mxas-f2"><option value="">Wählen</option>' . mxas_kurz_opts( $T, $fv[1] ?? '' ) . '</select></div><div class="mxas-bs"><button type="button" class="mxas-b" data-fav="1">Meine Techniken speichern</button>' . $sp . '</div><p class="mxas-hn mxas-fvm" aria-live="polite"></p>'; }
		}
		if ( 'lektion' === $x[0] || ( 'auswertung' === $x[0] && 'a14' !== $id ) ) { $h .= '<div class="mxas-bs"><button type="button" class="mxas-b" data-ac="' . $i . '">Gelesen</button>' . $sp . '</div>'; }
		$h .= '</div></div>';
	} }
	$h .= '<div class="mxas-w" id="mxas-nx" hidden><b>Als Nächstes</b><button type="button" class="mxas-b" style="background:#d9b95f;color:#1a1405;width:100%;text-align:center;display:block;font-weight:800"></button></div>'
		. '<div class="mxas-ch" id="mxas-ch" hidden><div class="mxas-m" id="mxas-lm"></div><div class="mxas-in"><textarea id="mxas-lt" maxlength="2000" placeholder="Schreib Luna …" aria-label="Deine Nachricht an Luna"></textarea><button type="button" id="mxas-ls">Senden</button></div><button type="button" class="mxas-ln" id="mxas-ln">Neues Gespräch beginnen</button></div></div></div>'
		. ( function_exists( 'mxlp_liste_html' ) ? '<div class="mxas-lk" style="margin-top:14px">' . $auf( 'Alle Kapitel und Lektionen', mxlp_liste_html( 'astral' ) ) . '</div>' : '' ) . '</div>';
	// Reise: ein Bereich für beide Arten, steht unter „Üben“
	$ri = '<option value="">Freie Reise</option>'; $rn = ''; foreach ( $items as $id => $it ) { if ( 'reise' === $it['typ'] ) { if ( '' === $rn && ! isset( $p['done'][ $id ] ) ) { $rn = $id; } $ri .= '<option value="' . esc_attr( $id ) . '"' . ( $rn === $id ? ' selected' : '' ) . '>' . $e( $it['titel'] ) . '</option>'; } }
	$reise = '<div id="mxas-rset"><div class="mxas-c mxas-f mxan-box"><h3>Auf Reise gehen</h3><p>Leg dich bequem hin, mach das Licht aus und stell das Handy still.</p><label for="mxas-rit">Reise</label><select id="mxas-rit">' . $ri . '</select><p class="mxas-hn" id="mxas-rtx"></p><label for="mxas-tech">Austrittstechnik</label><select id="mxas-tech">' . mxas_kurz_opts( $T ) . '</select><label for="mxas-ziel">Ziel</label><select id="mxas-ziel">' . mxas_kurz_opts( $Z ) . '</select>'
		. '<div class="mxas-bs"><button type="button" class="mxas-b" data-play="reise">Mit Stimme</button><button type="button" class="mxas-b s" id="mxas-go">Live mit Luna im Chat</button></div><p class="mxas-hn" style="margin-top:8px">Mit Stimme: Der Bildschirm wird dunkel, du musst nichts tippen. Live: Luna antwortet auf das, was du schreibst.</p></div></div>'
		. '<div id="mxas-rlive" hidden><div class="mxas-m" id="mxas-rm"></div><div class="mxas-pz" id="mxas-pz" hidden></div><div class="mxas-in"><textarea id="mxas-rt" maxlength="2000" placeholder="Schreib Luna, was du erlebst …" aria-label="Was du erlebst"></textarea><button type="button" id="mxas-rs">Senden</button></div><div class="mxas-bs zwei"><button type="button" class="mxas-b" id="mxas-wt">Weiter</button><button type="button" class="mxas-b s" id="mxas-zr">Zurückholen</button><button type="button" class="mxas-b s" id="mxas-end">Beenden und aufschreiben</button></div></div>'
		. '<div id="mxas-prf" hidden><div class="mxas-c mxas-f"><h3>Deine Reise</h3><div id="mxas-pfo"><label for="mxas-pst">Wie weit bist du gekommen?</label><select id="mxas-pst">' . mxas_opts( $S ) . '</select><label for="mxas-ptx">Was hast du erlebt? Auch Fetzen zählen.</label><textarea id="mxas-ptx" rows="6" maxlength="4000"></textarea><div class="mxas-bs"><button type="button" class="mxas-b" id="mxas-psv">Speichern</button></div></div><div class="mxas-ev" id="mxas-pev" aria-live="polite" style="border:0;padding-left:0;background:none"></div><div id="mxas-pfe" class="mxas-bs" hidden><button type="button" class="mxas-b" data-zu="prot:reisen">Zu meinen Reisen</button><button type="button" class="mxas-b s" id="mxas-pnew">Neue Reise</button></div></div></div>';
	$suche = function ( $a, $t ) { return '<h3>' . $t . '</h3><div class="mxas-f"><input type="search" id="mxas-s-' . $a . '" placeholder="Suchen: Wort, Übung oder Datum" aria-label="Suchen" hidden></div><div id="mxas-l-' . $a . '"></div>'; };
	$alt = ''; foreach ( $frei as $x ) { $alt .= '<p><b>' . ( 'u' === $x['r'] ? 'Du' : 'Luna' ) . ':</b> ' . nl2br( $e( $x['t'] ) ) . '</p>'; }
	if ( function_exists( 'mxan_seite' ) ) {
		$prot = array( 'prot:reisen' => array( 'Reisen und Nächte', $suche( 'reisen', 'Reisen und Nächte' ), '✦' ), 'prot:checks' => array( 'Übungstage', $suche( 'checks', 'Übungstage' ), '↻' ) ); if ( '' !== $alt ) { $prot['prot:alt'] = array( 'Frühere Gespräche', '<h3>Frühere freie Gespräche mit Luna</h3>' . $alt, '✎' ); }
		$h .= '<div class="mxas-p" data-p="ueben">' . mxan_seite( 'ueben', $reise ) . '</div><div class="mxas-p" data-p="erk">' . mxan_seite( 'erk', '', $prot ) . '</div>';
	}
	$o = $h . '</div><script>' . str_replace( '__D__', wp_json_encode( $js ), mxas_js() ) . '</script>';
	if ( function_exists( 'mxan_js' ) ) { $o = mxan_nacht_css() . $o . '<script>' . mxan_js() . '</script>'; }
	return $o;
}
