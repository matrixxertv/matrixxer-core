<?php
/**
 * Matrixxer Core: Academy, Bereich Astralreisen (fester Text, 10 Lektionen).
 */
defined( 'ABSPATH' ) || exit;

function mxacd_c_astral() {
	return array(
		'icon' => '🚀', 'titel' => 'Astralreisen', 'sub' => 'Grundlagen und Austrittstechniken', 'farbe' => '#c2417d',
		'intro' => 'Was Astralreisen sind, wie der Austritt gelingt und wie du sicher damit umgehst. Unser Erfahrungswissen aus der Praxis.',
		'achtung' => array(),
		'gruppen' => array(
			array( 'Grundlagen', array(
				array( 'id' => 'was', 't' => 'Was ist eine Astralreise?', 'p' => array(
					'Bei einer Astralreise erlebt man, wie sich das eigene Bewusstsein vom Körper löst und wahrnimmt, als wäre man außerhalb. Du schwebst, fliegst oder reist an andere Orte.',
					'Alle alten Kulturen kennen das. Wir sagen: Dein Bewusstsein ist nicht an den Körper gebunden, und der Austritt zeigt es dir selbst.',
					'Wichtig ist, dass du ruhig bleibst, offen und neugierig, und dass du Erlebtes sofort aufschreibst.',
					'Typische Voraussetzungen sind tiefe Entspannung, ein wacher Geist und ein Körper, der in den Schlaf gleitet. Das ist dieselbe Tür wie bei Klarträumen und hypnagogen Zuständen.',
				), 'ue' => 'Schreib auf, was du dir von einer Astralreise erhoffst und wovor du Angst hast. Genau da liegt dein Anker, und dort musst du durch.' ),
				array( 'id' => 'ebenen', 't' => 'Die Ebenen im Überblick', 'p' => array(
					'In der Praxis wird oft zwischen zwei Erfahrungsräumen unterschieden. Das erste ist die vierte Dimension: der Raum direkt um dich, dein Zimmer, dein Haus, bekannte Orte. Er fühlt sich fast wie die Wirklichkeit an, nur frei beweglich.',
					'Die zweite ist die fünfte Dimension: freiere, oft symbolische Welten, Landschaften, Lichträume, Begegnungen. Hier wirken Gedanken und Gefühle sehr direkt.',
					'Wer anfängt, erlebt meist zuerst nur kurze Schritte des Lösens: Körper wird schwer, es kribbelt, Geräusche klingen anders. Das ist der Weg. Jede Stufe ist ein Ergebnis.',
					'Diese Einteilung ist eine Landkarte. Dein Erleben darf davon abweichen.',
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
					'Wenn Vibrationen auftreten, lass sie einfach durch dich hindurchgehen. Sie zeigen, dass die Energie arbeitet. Wer sich dagegen verspannt, bricht meist ab. Atme weiter, geh hindurch und beobachte.',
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
					'Angst vor dem Loslassen ist die häufigste Blockade. Es ist die Angst deines Egos vor dem Kontrollverlust, deine Urangst. Benenne sie, fühl sie ganz und geh hindurch, dann löst sich die Blockade.',
					'Auch Alkohol, Müdigkeit, Stress und schwerer Magen blockieren. Ein klarer Kopf und ein leichter Körper sind die beste Vorbereitung.',
					'Wenn eine Technik nicht greift, wechsle nicht ständig, sondern gib ihr Zeit. Manche brauchen Wochen, bis sich der Körper umstellt. Mach Pausen, wenn du frustriert bist.',
				), 'ue' => 'Frag dich ehrlich: Was hält mich zurück, Angst, Müdigkeit oder Druck? Schreib es auf und geh der Angst entgegen.' ),
			) ),
			array( 'Einordnung', array(
				array( 'id' => 'starre', 't' => 'Schlafstarre und Angst richtig einordnen', 'p' => array(
					'Wenn der Körper schläft, aber du wach bist, kann sich das wie Lähmung anfühlen. Das nennt man Schlafstarre. Der Körper ist im Traum-Modus, der Geist ist schon wach. Das ist genau die Tür, durch die du willst.',
					'Manchmal tauchen dabei Geräusche oder Gestalten auf. Das ist der Halbschlaf, in dem sich die Wahrnehmung öffnet.',
					'Der beste Umgang: nicht dagegen anspannen, ruhig atmen und die Angst, die dabei hochkommt, fühlen und durchgehen. Dann ist die Starre dein Einstieg, und du lässt dich in die Erfahrung hineinfallen.',
				) ),
				array( 'id' => 'portale', 't' => 'Portale und Lichtpunkte', 'p' => array(
					'Viele erleben beim Entspannen helle Punkte, Wirbel oder Lichtkreise hinter den Augen. Manche nennen sie Portale, weil sie sich wie Eingänge in andere Zustände anfühlen.',
					'Für den Einstieg hilft eine Vorübung mit einer Kerze: Schau entspannt in die Flamme, dann schließe die Augen und beobachte das Nachbild. Diesen Punkt kannst du dann mit weichem Blick beobachten, ohne ihn festzuhalten.',
					'Wichtig: Belaste die Augen nicht. Starre nicht, blinzle ruhig und höre auf, wenn die Augen brennen.',
				), 'ue' => 'Schau drei Minuten ruhig in eine Kerzenflamme, schließe dann die Augen und beobachte das Nachbild.' ),
				array( 'id' => 'rueckkehr', 't' => 'Rückkehr und Erinnerung', 'p' => array(
					'Die Rückkehr ist so wichtig wie der Austritt. Wenn du zurück willst, denke fest an deinen Körper und bewege Finger und Zehen. Atme tief, und öffne die Augen.',
					'Bleib danach noch einen Moment liegen und gehe das Erlebte durch. Schreib sofort auf, was du gesehen, gespürt und gedacht hast. Wie bei Träumen verblasst die Erinnerung schnell.',
					'Ein Notizbuch neben dem Bett hilft. Trage Datum, Technik und Dauer mit ein. So erkennst du nach Wochen, was dir wirklich hilft.',
					'Nimm dir Zeit, wieder anzukommen. Trink etwas, bewege dich, iss eine Kleinigkeit. Das erdet.',
				) ),
			) ),
		),
	);
}
