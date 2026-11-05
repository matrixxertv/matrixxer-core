<?php
/**
 * Matrixxer Core: Academy, weitere Lektionen aus der Praxis (Astral, Träume).
 */
defined( 'ABSPATH' ) || exit;

function mxacd_zusatz3( $slug ) {
	$z = array(
		'astral' => array(
			array( 'Aus der Praxis', array(
				array( 'id' => 'sternenfeld', 't' => 'Die Sternenfeld-Technik', 'p' => array(
					'Diese Technik arbeitet mit dem, was du hinter geschlossenen Lidern siehst. Der Kern: Körper und Umgebung für eine Weile vergessen.',
					'Lege dich bequem hin, die Beine ohne Kontakt, die Arme leicht angewinkelt. Verdunkle den Raum, Ohrstöpsel helfen. Optional spannst du Zehen bis Nacken nacheinander kräftig an und lässt wieder los.',
					'Zähle mit geschlossenen Augen von 100 rückwärts und entspanne bei jeder Zahl einen Körperbereich. Dann lässt du den Körper los, bleibst wach und schaust auf die Dunkelheit hinter den Lidern.',
					'Dort tauchen oft Lichtpunkte auf. Stell dir vor, sie sind ein Sternenfeld und du fliegst in einem Raumschiff hindurch. Möglichst wenig denken. Siehst du keine Punkte, nimm Farbfelder oder Muster und zoome heran.',
					'Angst kann auftauchen. Du kannst jederzeit abbrechen: Aufmerksamkeit zurück in den Körper, Augen öffnen. Bei Atemnot aufstehen. Bei starker Angst beginne lieber mit Klarträumen.',
				), 'ue' => 'Probiere es zehn Minuten vor dem Einschlafen, ohne Erwartung. Nur schauen.' ),
				array( 'id' => 'phasen', 't' => 'Drei Entwicklungsphasen des Astralreisens', 'p' => array(
					'Viele erleben einen Weg in drei Phasen. Phase A: Du bist motiviert und klar, driftest aber leicht ins Träumen ab. Phase B: Du erlebst Symptome wie Vibrationen von selbst, hast aber Angst. Phase C: Du verbindest beides mit wachem Alltagsbewusstsein.',
					'In Phase A sind ein bis zwei Erlebnisse im Monat normal. Ziel können mehrere pro Woche sein. Das braucht oft Jahre. Vergleiche dich nicht mit anderen.',
					'Die größte Bremse sind meist unbewusste Ängste. Wissen allein reicht nicht. Nimm die Angst wahr und lass sie zu, statt sie wegzudrücken. Befrage auch deine Träume nach Hinweisen.',
					'Hält die Angst an oder belastet sie dich stark, lass das ärztlich oder psychologisch abklären.',
				) ),
				array( 'id' => 'schwierigkeiten', 't' => 'Typische Schwierigkeiten und Kniffe', 'p' => array(
					'Im Dunkeln sieht man nichts, sagt ein altes Glaubensmuster, und es wirkt auch außerhalb des Körpers. Lass ein kleines Licht an oder sprich laut die Absicht zu sehen.',
					'Willst du in der Nähe deines Körpers bleiben, nimm Einladungen in fremde Umgebungen wie Strand oder Palmen nicht an. Denk draußen nicht an den Körper, sonst wachst du auf.',
					'Kannst du Gegenstände bewegen, ist es meist ein Klartraum. Der Wechsel kommt oft plötzlich, etwa aus Angst, etwas falsch zu machen. Der Klartraum ist leichter zu lernen und eine gute Vorstufe.',
					'Regelmäßig üben ist wichtiger als die perfekte Technik. Körperliche Beschwerden gehören immer zum Arzt, nicht in die Spiritualität.',
				) ),
				array( 'id' => 'wbtb', 't' => 'Die WBTB-Methode (zurück ins Bett)', 'p' => array(
					'WBTB steht für Wake Back To Bed. Du schläfst früh ein, stehst nach etwa vier bis fünf Stunden auf, bleibst eine Weile wach und gehst dann zurück ins Bett.',
					'Ein Beispiel aus der Praxis: schlafen um 23 Uhr, aufstehen gegen 3:30 Uhr, etwa eine Stunde wach bleiben, zurück ins Bett. Nach ungefähr 30 Minuten können leichte Vibrationen auftreten. Dann still liegen bleiben.',
					'Große Bewegungen meiden, bei Instabilität nur beobachten statt eingreifen. Schmerz holt dich zurück, dann kurz warten und neu beginnen. Notiere Schlüsselwörter zu den Szenen.',
					'Achtung: WBTB unterbricht den Schlaf. Probiere es nicht an Tagen mit Fahrten oder wichtigen Terminen, nicht mehrere Nächte hintereinander, und lass es bei Schlafproblemen.',
				) ),
				array( 'id' => 'silberschnur', 't' => 'Silberschnur und plötzliches Aufwecken', 'p' => array(
					'Die Silberschnur ist eine in vielen Überlieferungen beschriebene Verbindung zwischen Astral- und Körper. Ob es sie gibt, ist nicht belegt. Manche spüren stattdessen einen Zug am Hinterkopf, der sie zurückholt.',
					'Die Sorge, die Schnur könnte reißen oder man fände nicht zurück, ist durch nichts belegt. Wer aus der Erfahrung gerissen wird, erlebt meist einfach einen Schreck.',
					'Sorge vorher dafür, dass du nicht gestört wirst: Telefon aus, Tür zu, Mitbewohner informieren. Vermeide es, selbst experimentell etwas zu durchtrennen.',
					'Die eigentliche Hürde ist oft das Erinnern, nicht das Erleben. Trainiere deshalb deine Traumerinnerung.',
				) ),
				array( 'id' => 'erscheinung', 't' => 'Wie siehst du astral aus?', 'p' => array(
					'Dein astrales Aussehen folgt oft deiner Gewohnheit: Kleidung, Selbstbild und wie zufrieden du mit deinem Körper bist. Es lässt sich bewusst gestalten.',
					'Achte beim nächsten Mal darauf, wie du aussiehst, und frage dich, woher das kommt. Erkenne Einflüsse, klär Konflikte mit deinem physischen Körper und verändere gezielt.',
					'Der Astralkörper wirkt oft körperähnlich und schwer. Feinere Körper wie Mentalkörper oder Aura gelten als formbarer.',
					'Bei starker Unzufriedenheit mit dem eigenen Körper hilft professionelle Unterstützung mehr als jede Übung.',
				) ),
				array( 'id' => 'gesetze', 't' => 'Gesetze der Astralwelt', 'p' => array(
					'Nach den Erfahrungen unserer Gemeinschaft wirkt die Astralwelt wie eine Projektion der eigenen Psyche: Wie innen, so außen.',
					'Zu den Grundsätzen zählen: Gleiches zieht Gleiches an, die Wahrnehmung wird mitgestaltet, und der freie Wille gilt. Wer ängstlich ist, trifft eher auf Bedrohliches. Wer gelassen ist, erlebt anderes.',
					'Das sind Deutungen, keine bewiesenen Gesetze. Lerne die Regeln durch eigenes Beobachten kennen, vor allem in deinen Träumen.',
				) ),
				array( 'id' => 'schwarzermann', 't' => 'Der schwarze Mann und die Schlafstarre', 'p' => array(
					'Viele erleben nachts, dass sie nicht beweglich sind und eine dunkle Gestalt im Raum oder auf dem Körper spüren, dazu Druck auf der Brust und Angst. Das ist Schlafparalyse, ein bekannter Zustand zwischen Schlaf und Wachsein.',
					'So löst du die Starre: Bewege zuerst eine Zehe oder einen Finger, dann einen Arm. Halte die Augen offen und setz dich auf. Rechne mit einem falschen Erwachen, du wachst dann einfach noch einmal auf.',
					'Ein kleines Licht oder ein Lichtspalt vermittelt Sicherheit. Bewerte das Erlebnis nicht vorschnell als Angriff. Die Deutungen reichen von Wesen bis zu eigenen Anteilen. Bewiesen ist keine.',
					'Wehre dich ruhig. Panik kann zu Schlagen um sich führen. Kehrt die Starre oft zurück oder hast du Atemnot, lass das ärztlich abklären.',
				) ),
				array( 'id' => 'aufnehmen', 't' => 'Erlebnisse festhalten', 'p' => array(
					'Das meiste geht nach dem Aufwachen schnell verloren. Lege vor dem Einschlafen ein Aufnahmegerät oder Notizbuch griffbereit.',
					'Bewege dich nach dem Erwachen möglichst wenig und halte den Zustand noch einen Moment. Dann sprichst du sofort das Erlebte in das Gerät, auch bruchstückhaft.',
					'Schlüsselwörter helfen: Ort, Person, Gefühl, Farbe. Später schreibst du es ausführlich auf.',
					'Opfere dafür keinen Schlaf. Mit zwei Stunden Nachtruhe über längere Zeit kommst du nicht weit.',
				) ),
				array( 'id' => 'energie', 't' => 'Psychische Energie sammeln', 'p' => array(
					'Nach den Erfahrungen unserer Gemeinschaft hilft ungebrochene Konzentration, Energie anzusammeln, die sich schubweise entlädt und Ziele wie eine Austrittserfahrung erleichtert.',
					'Lege ein Ziel fest. Bleib dann länger still und konzentriert sitzen oder liegen, die Haltung ist zweitrangig. Wille, Geduld und Entschlossenheit zählen mehr als die Technik.',
					'Hilfreich ist auch der Lebensstil: ausreichend Schlaf, wenig Alkohol, weniger belastende Kontakte.',
					'Dissoziation ist dabei nichts für instabile Persönlichkeiten. Mehr dazu im Bereich Spirituelle Dissoziation. Wissenschaftlich belegt ist das Konzept nicht.',
				) ),
				array( 'id' => 'beweise', 't' => 'Sind Astralreisen bewiesen?', 'p' => array(
					'Ehrlich gesagt: Nein. Die Wissenschaft sieht außerkörperliche Erfahrungen nicht als bewiesen. Bekannte Versuche wie das Zahlenexperiment von Charles Tart gelten in der Fachliteratur als nicht erfolgreich wiederholbar.',
					'Nahtoderfahrungen und Erfahrungsberichte sind Selbstauskünfte. Sie sind echt erlebt, beweisen aber nicht, was sie bedeuten.',
					'Wir empfehlen: Prüfe selbst, statt auf Beweise zu warten, und lass Gerüchte nicht zu Überzeugungen werden. Das Hauptrisiko ist die Angst vor dir selbst, nicht etwas Äußeres.',
					'Wenn dich Zweifel oder Erlebnisse verwirren, sprich mit jemandem, dem du vertraust, oder einer Fachperson.',
				) ),
				array( 'id' => 'mindmachine', 't' => 'Hilfsmittel: Mind-Machines', 'p' => array(
					'Eine Mind-Machine ist ein Gerät mit Brille und Kopfhörer, das über Licht- und Tonfolgen Zustände wie Entspannung, Meditation oder Traumbilder fördert.',
					'Ablauf: Programm wählen, bequem liegen, die Sitzung laufen lassen. Nach wenigen Minuten wird es ruhiger, nach etwa zehn Minuten tiefer. Die Lichtmuster siehst du hinter den Lidern.',
					'Wichtig: Beachte die Herstellerangaben. Bei Epilepsie oder Anfallsneigung verwende solche Geräte nicht. Binaurale Töne helfen manchen mehr als reine Musik.',
				) ),
			) ),
		),
		'traeume' => array(
			array( 'Aus der Praxis', array(
				array( 'id' => 'spiegel', 't' => 'Die Spiegel-Technik', 'p' => array(
					'Koppel die Übung an eine Gewohnheit: Jedes Mal, wenn du ins Bad gehst, stellst du dich vor denselben Spiegel, schaust dich an und sagst laut oder leise: Ich träume.',
					'Im Traum wird der Spiegel dann zum Auslöser. Du erkennst ihn, stellst dich davor und bemerkst, dass du träumst. Neblige Bilder deuten manche als Zweifel, klare Absicht soll klarere Bilder bringen.',
					'Einmal üben reicht nicht, Wiederholung programmiert. Ein Fenster kann den Spiegel ersetzen.',
					'Behauptungen über Zukunftsblick oder Lottozahlen sind nicht belegt. Triff keine Entscheidungen daraufhin.',
				) ),
				array( 'id' => 'kritik', 't' => 'Kritikfähigkeit im Traum trainieren', 'p' => array(
					'Im Traum fehlt die kritische Prüfung, deshalb wirken absurde Szenen normal. Du trainierst sie im Wachen, damit sie im Traum anspringt.',
					'Frag dich im Alltag immer wieder: Wo bin ich? Wie bin ich gekleidet? Wie sehen meine Hände aus? Von wo beobachte ich? Achte auf kleinste Abweichungen.',
					'Ein Leser-Tipp: Bei Traumverdacht die Arme ausbreiten und laut sagen: Ich träume.',
					'Manche berichten von vertrauten Personen, die im Traum plötzlich misstrauisch wirken und dich aus der Klarheit holen wollen. Bleib ruhig und verrate nichts, dann verändern sich die Figuren weniger.',
				) ),
				array( 'id' => 'aktivpassiv', 't' => 'Aktive und passive Luzidität', 'p' => array(
					'Aktive Luzidität heißt: Du greifst ein und gestaltest. Sie endet oft schneller. Passive Luzidität: Du bist voll klar, greifst aber nicht ein. Sie verlängert den Traum meist.',
					'Beobachten lohnt sich, wenn dir der Traum wichtiger ist als die Gestaltung. Wer zu stark eingreift, erlebt Verschiebungen oder wacht auf.',
					'Probiere beides abwechselnd, um dein Gefühl dafür zu entwickeln.',
				) ),
				array( 'id' => 'tarnung', 't' => 'Falsches Erwachen und Tarnungsträume', 'p' => array(
					'Beim falschen Erwachen träumst du, du wärst aufgewacht, oft im eigenen Schlafzimmer. Alles wirkt normal, bis du etwas prüfst.',
					'Gegenmittel: Reality-Checks gleich nach dem Aufwachen und im Alltag regelmäßig, damit sie im Traum wiederkehren. Dazu gehören Hände, Schrift, Uhr oder Licht.',
					'Manche deuten das Ego als Instanz, die den Traum tarnt, um dich im Normaltraum zu halten. Das ist eine Hypothese. Praktisch zählt: Misstraue dem Erwachen, bis du geprüft hast.',
					'Traumzeichen helfen: Wiederkehrende Auffälligkeiten in deinen Träumen kannst du als Auslöser nutzen.',
				) ),
				array( 'id' => 'entstehung', 't' => 'Wie ein Klartraum entsteht: ein Beispiel', 'p' => array(
					'Auslöser sind oft Unstimmigkeiten: eine andere Personenzahl, ein Raum, der größer ist als sonst. Prüfe sie, halte die Hände vor die Augen und sage laut, dass du träumst.',
					'Danach stabilisierst du: Reibe die Hände, spüre den Boden. Willst du die Szene wechseln, stelle dir einen vertrauten Ort vor, zum Beispiel dein eigenes Fenster, und gehe in der Vorstellung hindurch.',
					'Wichtige Lehren: ruhig bleiben, Fokus halten, nicht ständig die Szene wechseln, dich nicht in Details oder Faszination verlieren.',
				) ),
				array( 'id' => 'ideen', 't' => 'Was du im Klartraum tun kannst', 'p' => array(
					'Fliegen, zum Beispiel mit der Vorstellung eines Fahrstuhls nach oben. In den Spiegel schauen. Eine Zeitreise oder Regression versuchen. Einen Albtraum ansehen und ihm begegnen. Traumfiguren befragen. Sport oder eine Prüfung mental trainieren. Kreative Ideen holen, etwa über eine leere Leinwand. Einen Traumlehrer rufen. Im Traum meditieren.',
					'Erst Klarheit herstellen, dann experimentieren. Rückfälle in den Normaltraum sind häufig und kein Misserfolg.',
					'Achtung: Bei Traumata kann die Konfrontation mit Albträumen belasten. Geh dann nur mit therapeutischer Begleitung vor. Der Klartraum ersetzt keine Therapie.',
				) ),
				array( 'id' => 'rhythmus', 't' => 'Schlafrhythmus und Mittagsschlaf', 'p' => array(
					'Früher schliefen viele Menschen in zwei Phasen mit einer ruhigen Wachzeit dazwischen. Diese Pause kannst du heute nutzen: lesen, meditieren, über Träume nachdenken. Die Angst vor dem nächtlichen Aufwachen ist oft das Hauptproblem.',
					'Du kannst Mittagsschlaf in verschiedenen Längen testen: 10 bis 20, 30, 60 oder 90 Minuten. 90 Minuten sind ein voller Zyklus mit Traumphase.',
					'Notiere ein bis zwei Wochen dein Schlafmuster, bevor du etwas veränderst.',
					'Langer Mittagsschlaf kann das abendliche Einschlafen stören. Bei anhaltenden Schlafstörungen geh zum Arzt.',
				) ),
				array( 'id' => 'gamma', 't' => 'Gamma-Töne und Technik', 'p' => array(
					'Eine Göttinger Studie ließ 27 Personen im Traumschlaf mit schwacher Hirnstimulation bei etwa 40 Hertz Luzidität erleben. Das Bewusstsein im Traum hängt offenbar mit dieser Frequenz zusammen.',
					'Manche probieren Gamma-Töne per Kopfhörer, leise, nach einigen Stunden Schlaf. Wie gut das wirkt, ist umstritten.',
					'Ein Tipp aus der Gemeinschaft: Notiere dein Traumziel und wiederhole es beim Einschlafen.',
					'Baue niemals selbst Elektroden. Hirnstimulation gehört nur unter fachliche Aufsicht. Halte Kopfhörer-Töne leise.',
				) ),
				array( 'id' => 'aufzeichnen', 't' => 'Träume aufzeichnen und Traumsprechen', 'p' => array(
					'Du kannst nachts Audio aufnehmen, um Murmeln oder Sprechen im Schlaf festzuhalten. Starte die Aufnahme mit Verzögerung, etwa nach 30 Minuten, und höre sie morgens durch.',
					'Erzähle deinen Traum nach dem Aufwachen sofort laut, bevor er verblasst. Rechne mit vielen Fehlaufnahmen wie Schnarchen.',
					'Achte auf Datenschutz: Mitbewohner sollten zustimmen, und prüfe, was eine App hochlädt. Zerstückele deinen Schlaf nicht durch ständiges Aufwachen.',
				) ),
				array( 'id' => 'portal', 't' => 'Portale öffnen', 'p' => array(
					'Schließe die Augen, schau in die Dunkelheit und wiederhole das Wort Portal. Nach fünf bis zehn Minuten zeigen sich oft Formen oder Muster, die du als Hinweise auf Orte nehmen kannst.',
					'Halte das Bild zuerst mit geschlossenen, dann mit offenen Augen, bis es stabil ist. Geh nur hindurch, wenn es stabil bleibt.',
					'Du kannst immer abbrechen: aufstehen, Füße spüren. Bei Unwohlsein beenden. Das ist ein Selbstversuch ohne Belege. Bei Realitätsverlust oder starker Angst hol Hilfe.',
				) ),
				array( 'id' => 'dreamsharing', 't' => 'Gemeinsames Träumen vorbereiten', 'p' => array(
					'Verabredet euch vorab auf eine Traumrealität, etwa einen bestimmten Ort. Rechnet mit mehreren Versuchen und habt Geduld.',
					'Schreibt nach dem Aufwachen sofort auf, was ihr erlebt habt, jeder für sich, bevor ihr sprecht. Vergleicht dann die Berichte, ohne Details vorzugeben. So vermeidest du Bestätigungsfehler.',
					'Manche gehen davon aus, dass viele Traumrealitäten bestehen, die erst aktiv werden, wenn man sie betritt. Beide müssen dann dieselbe wählen.',
				) ),
			) ),
		),
	);
	return isset( $z[ $slug ] ) ? $z[ $slug ] : array();
}
