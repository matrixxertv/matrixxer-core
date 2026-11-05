<?php
/**
 * Matrixxer Core: Academy, Bereich Astralreisen (fester Text, 10 Lektionen).
 */
defined( 'ABSPATH' ) || exit;

function mxacd_c_astral() {
	return array(
		'icon' => '🚀', 'titel' => 'Astralreisen', 'sub' => 'Grundlagen, Austrittstechniken, Sicherheit', 'farbe' => '#c2417d',
		'intro' => 'Was Astralreisen sind, wie der Austritt gelingt und wie du sicher damit umgehst. Erfahrungswissen aus der Praxis, du entscheidest selbst, wie du es einordnest.',
		'achtung' => array(
			'Übe nur, wenn du ausgeruht und gesund bist. Bei Psychosen, schweren Ängsten oder Traumafolgen sind solche Übungen nichts für dich, sprich vorher mit deiner Ärztin oder deinem Arzt.',
			'Du kannst jede Übung jederzeit beenden: tief atmen, Finger und Zehen bewegen, Augen öffnen. Es kann dir nichts passieren, du bleibst in deinem Körper verbunden.',
			'In einer Krise bekommst du Hilfe bei der Telefonseelsorge: Deutschland 0800 111 0 111, Österreich 142, Schweiz 143, im Notfall 112.',
			'Erfahrungen dieser Art sind subjektiv und wissenschaftlich nicht bewiesen. Hör auf deinen gesunden Menschenverstand und halte dein Alltagsleben stabil.',
		),
		'gruppen' => array(
			array( 'Grundlagen', array(
				array( 'id' => 'was', 't' => 'Was ist eine Astralreise?', 'p' => array(
					'Bei einer Astralreise erlebt man, wie sich das eigene Bewusstsein vom Körper löst und wahrnimmt, als wäre man außerhalb. Menschen beschreiben das als Schweben, Fliegen oder Reisen an andere Orte.',
					'In vielen Kulturen wird das seit Jahrhunderten beschrieben. Die Forschung erklärt solche Erlebnisse eher als besondere Bewusstseinszustände des Gehirns, etwa zwischen Wachen und Schlafen. Beweisen kann man weder das eine noch das andere abschließend.',
					'Für das Üben ist das nicht entscheidend. Wichtig ist, dass du ruhig bleibst, offen und neugierig, und dass du Erlebtes nüchtern aufschreibst.',
					'Typische Voraussetzungen sind tiefe Entspannung, ein wacher Geist und ein Körper, der in den Schlaf gleitet. Das ist dieselbe Tür wie bei Klarträumen und hypnagogen Zuständen.',
				), 'ue' => 'Schreib auf, was du dir von einer Astralreise erhoffst und was dir dabei Angst machen könnte. So weißt du, womit du rechnen musst.' ),
				array( 'id' => 'ebenen', 't' => 'Die Ebenen im Überblick', 'p' => array(
					'In der Praxis wird oft zwischen zwei Erfahrungsräumen unterschieden. Das erste ist die vierte Dimension: der Raum direkt um dich, dein Zimmer, dein Haus, bekannte Orte. Er fühlt sich fast wie die Wirklichkeit an, nur frei beweglich.',
					'Die zweite ist die fünfte Dimension: freiere, oft symbolische Welten, Landschaften, Lichträume, Begegnungen. Hier wirken Gedanken und Gefühle sehr direkt.',
					'Wer anfängt, erlebt meist zuerst nur kurze Schritte des Lösens: Körper wird schwer, es kribbelt, Geräusche klingen anders. Das ist normal und keine Fehlschläge. Jede Stufe ist ein Ergebnis.',
					'Diese Einteilung ist eine Landkarte, keine Wahrheit. Wenn dein Erleben anders ist, ist das genauso in Ordnung.',
				) ),
			) ),
			array( 'Techniken', array(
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
					'Wenn Vibrationen auftreten, lass sie einfach durch dich hindurchgehen. Sie sind nicht gefährlich. Wer sich dagegen verspannt, bricht meist ab. Atme ruhig weiter und beobachte.',
					'Manche spüren eine Hitzewelle, andere ein Ziehen oder Fallen. Jede Stufe ist ein Fortschritt, auch wenn du danach nicht „draußen“ bist.',
				), 'ue' => 'Notiere nach der nächsten Übung, welche Stufe du erreicht hast: Schwere, Wärme, Vibrationen, Bilder oder Schweben.' ),
				array( 'id' => 'wach', 't' => 'Wach bleiben, während der Körper einschläft', 'p' => array(
					'Das Kernstück aller Techniken ist das Gleichgewicht: Der Körper schläft ein, der Geist bleibt wach. Zu viel Aufmerksamkeit hält dich ganz wach, zu wenig lässt dich einschlafen.',
					'Hilfreich ist eine leichte, gleichmäßige Beschäftigung des Geistes: Atem zählen, Bilder beobachten, ein Mantra wiederholen. Sie hält dich im Zustand dazwischen.',
					'Übe am besten, wenn du ausgeruht bist, zum Beispiel nach dem Aufwachen oder nach einer kurzen Pause am Nachmittag. Am späten Abend ist das Einschlafen meist stärker.',
					'Wenn du abrutschst, ist das kein Fehler. Fang beim nächsten Mal etwas früher mit der Konzentration an.',
				), 'ue' => 'Zähle heute beim Einschlafen die Atemzüge von eins bis zehn und fang bei zehn wieder von vorn an. Beobachte, wie weit du kommst.' ),
				array( 'id' => 'blockaden', 't' => 'Blockaden lösen', 'p' => array(
					'Wenn nichts passiert, stecken fast immer Anspannung, Angst oder zu hohe Erwartung dahinter.',
					'Angst vor dem Loslassen ist die häufigste Blockade. Sag dir: Ich kann jederzeit zurück. Sie ist natürlich und löst sich mit der Zeit.',
					'Auch Alkohol, Müdigkeit, Stress und schwerer Magen blockieren. Ein klarer Kopf und ein leichter Körper sind die beste Vorbereitung.',
					'Wenn eine Technik nicht greift, wechsle nicht ständig, sondern gib ihr Zeit. Manche brauchen Wochen, bis sich der Körper umstellt. Mach Pausen, wenn du frustriert bist.',
				), 'ue' => 'Frag dich ehrlich: Was hält mich zurück, Angst, Müdigkeit oder Druck? Schreib es auf und ändere eine Sache.' ),
			) ),
			array( 'Einordnung und Sicherheit', array(
				array( 'id' => 'starre', 't' => 'Schlafstarre und Angst richtig einordnen', 'p' => array(
					'Wenn der Körper schläft, aber du wach bist, kann sich das wie Lähmung anfühlen. Das nennt man Schlafstarre. Sie ist ein bekannter, ungefährlicher Zustand: Der Körper ist im Traum-Modus, der Geist ist schon wach.',
					'Manchmal tauchen dabei Geräusche oder Gestalten auf. Das ist eine Folge des Halbschlafs, nicht ein Beweis für Gefahr.',
					'Der beste Umgang: ruhig atmen, die Zehen oder Finger ganz leicht bewegen und dir sagen, dass das gleich vorbeigeht. Du kannst die Starre auch als Einstieg nutzen und dich entspannt in die Erfahrung hineinfallen lassen.',
					'Wenn dich solche Zustände sehr ängstigen oder oft ungewollt auftreten, sprich bitte mit einer Ärztin oder einem Arzt.',
				) ),
				array( 'id' => 'portale', 't' => 'Portale und Lichtpunkte', 'p' => array(
					'Viele erleben beim Entspannen helle Punkte, Wirbel oder Lichtkreise hinter den Augen. Manche nennen sie Portale, weil sie sich wie Eingänge in andere Zustände anfühlen.',
					'Für den Einstieg hilft eine Vorübung mit einer Kerze: Schau entspannt in die Flamme, dann schließe die Augen und beobachte das Nachbild. Diesen Punkt kannst du dann mit weichem Blick beobachten, ohne ihn festzuhalten.',
					'Wichtig: Belaste die Augen nicht. Starre nicht, blinzle ruhig und höre auf, wenn die Augen brennen. Mit Augenerkrankungen sollten solche Übungen nur nach ärztlicher Rücksprache gemacht werden.',
				), 'ue' => 'Schau drei Minuten ruhig in eine Kerzenflamme, schließe dann die Augen und beobachte das Nachbild.' ),
				array( 'id' => 'rueckkehr', 't' => 'Rückkehr und Erinnerung', 'p' => array(
					'Die Rückkehr ist so wichtig wie der Austritt. Wenn du zurück willst, denke fest an deinen Körper und bewege Finger und Zehen. Atme tief, und öffne die Augen.',
					'Bleib danach noch einen Moment liegen und gehe das Erlebte durch. Schreib sofort auf, was du gesehen, gespürt und gedacht hast. Wie bei Träumen verblasst die Erinnerung schnell.',
					'Ein Notizbuch neben dem Bett hilft. Trage Datum, Technik und Dauer mit ein. So erkennst du nach Wochen, was dir wirklich hilft.',
					'Nimm dir Zeit, wieder anzukommen. Trink etwas, bewege dich, iss eine Kleinigkeit. Das erdet.',
				) ),
				array( 'id' => 'sicherheit', 't' => 'Sicherheit und Einordnung', 'p' => array(
					'Astralreisen sind für gesunde, stabile Menschen eine spannende Erfahrung. Es gibt klare Leitplanken, die dich schützen.',
					'Übe nicht, wenn du dich psychisch instabil fühlst, stark gestresst bist oder Drogen oder Alkohol im Spiel sind. Halte dein Alltagsleben im Gleichgewicht: Arbeit, Beziehungen, Bewegung und Schlaf bleiben Vorrang.',
					'Was du erlebst, darfst du für dich deuten, ohne dich darin zu verlieren. Behalte eine gesunde Skepsis und gleiche Erlebnisse mit der Alltagswelt ab. Entscheidungen im Leben triffst du im Wachzustand.',
					'Wenn du dich nach Übungen verwirrt, ängstlich oder abgelöst fühlst, mach Pause und sprich mit jemandem, dem du vertraust, oder mit einer Fachperson.',
				) ),
			) ),
		),
	);
}
