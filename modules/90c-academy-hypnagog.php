<?php
/**
 * Matrixxer Core: Academy, Bereich Hypnagoge Zustände (fester Text, 9 Lektionen).
 */
defined( 'ABSPATH' ) || exit;

function mxacd_c_hypnagog() {
	return array(
		'icon' => '🌗', 'titel' => 'Hypnagoge Zustände', 'sub' => 'Das Erleben zwischen Wachen und Schlaf', 'farbe' => '#0f7b8a',
		'intro' => 'Der Übergang zwischen Wachen und Schlafen ist eine eigene Welt. Hier lernst du, ihn zu erkennen, bewusst zu begleiten und zu nutzen.',
		'achtung' => array(
			'Die Übungen sind sanft, aber sie ersetzen keinen guten Schlaf. Übe nicht, wenn du übermüdet bist oder am nächsten Morgen früh fit sein musst.',
			'Zucken, Fallen, Geräusche und Bilder im Halbschlaf sind normal. Wenn dich solche Zustände oft stark ängstigen oder du Stimmen hörst, die dich bedrohen, lass das ärztlich abklären.',
		),
		'gruppen' => array(
			array( '', array(
				array( 'id' => 'was', 't' => 'Was sind hypnagoge Zustände?', 'p' => array(
					'Hypnagog nennt man den Zustand beim Einschlafen, hypnopomp den beim Aufwachen. Dazwischen liegt ein Bereich, in dem du weder ganz wach noch ganz im Schlaf bist.',
					'Jeder Mensch durchläuft ihn jede Nacht, die meisten merken es nur nicht. Wer ihn bewusst erlebt, begegnet eigenen Bildern, Klängen und Gefühlen, oft sehr lebendig.',
					'Dieser Zustand ist die Tür zu Klarträumen und zu Astralreisen. Wer lernt, hier wach zu bleiben, hat die wichtigste Fähigkeit für beide.',
					'Das Wichtigste ist Gelassenheit. Der Zustand zeigt sich, wenn du nichts erzwingst.',
				), 'ue' => 'Achte heute Abend beim Einschlafen auf den Moment, in dem Gedanken in Bilder übergehen. Mehr musst du nicht tun.' ),
				array( 'id' => 'erleben', 't' => 'Was du erleben kannst', 'p' => array(
					'Die Bandbreite ist groß. Häufig sind Farbmuster, Lichtblitze, Gesichter und Landschaften wie kleine Filme. Dazu kommen Klänge, Stimmen, Musik oder ein Rauschen.',
					'Auch der Körper meldet sich: Schwere, Leichtigkeit, Kribbeln, Wärme, ein Gefühl von Schweben oder Fallen. Manche hören ihren Namen oder ein Klopfen.',
					'Diese Erscheinungen sind kein Zeichen von Gefahr. Sie entstehen, wenn das Gehirn vom Wachen in den Schlaf wechselt. Sie sind flüchtig und verändern sich ständig.',
					'Du musst nichts festhalten. Beobachte, lass sie kommen und gehen und schau, was sich zeigt.',
				) ),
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
					array( 'Mittagsschlaf', 'Ein kurzer Schlaf am Tag eignet sich gut zum Üben, weil du leichter wach bleibst. Setze dich dafür bequem hin und stelle einen Wecker.', 'Nicht mehr als 30 Minuten.' ),
				), 'ue' => 'Wähle eine Methode und probiere sie an drei Abenden. Notiere kurz, was du bemerkt hast.' ),
				array( 'id' => 'tor', 't' => 'Das Tor zu Klartraum und Astralreise', 'p' => array(
					'Klartraum und Astralreise beginnen oft im Halbschlaf. Wer hier bewusst bleibt, kann direkt in den Traum gleiten, ohne zwischendurch das Bewusstsein zu verlieren.',
					'Die Bilder im Halbschlaf werden im Laufe der Minuten dichter und stabiler. Irgendwann ist die Szene da, und du bist mittendrin. Das ist der Übergang.',
					'Wichtig ist: nicht zu schnell in die Szene springen. Warte, bis sie dreidimensional wirkt und sich der Körper schwer anfühlt. Dann kannst du eintreten, zum Beispiel indem du dich in Gedanken auf einen Punkt zubewegst.',
					'Wenn du dabei hochschreckst, ist das normal. Bleibe geduldig, in der nächsten Nacht läuft es oft besser.',
				) ),
				array( 'id' => 'zucken', 't' => 'Zucken, Fallen, Geräusche', 'p' => array(
					'Viele erschrecken, wenn der Körper kurz zuckt oder man das Gefühl hat zu fallen. Das ist ein bekanntes Phänomen: Die Muskeln entspannen, und das Gehirn deutet das als Sturz.',
					'Auch laute Knalle im Kopf, Klingeln oder das Gefühl, jemand rufe deinen Namen, gehören dazu. Sie sind harmlos und verschwinden meist von selbst.',
					'Wenn du dich erschreckst, atme tief ein und aus und sag dir: Das ist nur der Übergang. Danach gehst du ruhig wieder hinein.',
					'Hilfreich ist ein dunkler, ruhiger Raum und keine Aufregung kurz vor dem Schlafen.',
				) ),
				array( 'id' => 'ideen', 't' => 'Ideen aus dem Halbschlaf', 'p' => array(
					'Der Halbschlaf ist auch eine Quelle für Einfälle. Viele Künstler und Erfinder berichten, dass ihnen Lösungen genau in diesem Moment einfielen.',
					'Damit nichts verloren geht, lege Stift und Papier oder ein Diktiergerät bereit. Notiere sofort ein Stichwort. Ausführlich kannst du später schreiben.',
					'Du kannst sogar gezielt vorgehen: Stelle dir vor dem Einschlafen eine Frage und lass sie los. Achte darauf, was im Übergang auftaucht.',
					'Nicht jeder Einfall ist brauchbar. Prüfe am Tag nüchtern, was davon trägt.',
				), 'ue' => 'Stelle dir heute Abend eine Frage und lege einen Stift bereit. Notiere am Morgen, was du bemerkt hast.' ),
				array( 'id' => 'morgen', 't' => 'Beim Aufwachen: Halbschlaf am Morgen', 'p' => array(
					'Der Zustand beim Aufwachen ist besonders gut zum Üben. Der Schlafdruck ist niedrig, du bist ausgeruht, und der Übergang dauert oft länger.',
					'Stelle einen Wecker, der dich etwas früher weckt, bleibe liegen und gehe mit einer Technik wieder in den Halbschlaf. Das ist die DEILD-Methode in einfach.',
					'Bleibe völlig ruhig, öffne die Augen nicht und bewege dich nicht. Lass die Gedanken wieder in Bilder übergehen. Oft kommen jetzt die lebendigsten Zustände.',
					'Das funktioniert vor allem am Wochenende, wenn du nach dem Üben weiterschlafen kannst.',
				), 'ue' => 'Stelle am Wochenende den Wecker 90 Minuten früher als sonst, bleibe still und versuche, in den Halbschlaf zurückzukehren.' ),
				array( 'id' => 'achtung', 't' => 'Worauf du achten solltest', 'p' => array(
					'Der Halbschlaf ist ungefährlich, aber nicht für jeden und nicht in jeder Lage.',
					'Schlafmangel ist der größte Gegner. Wer ständig an Übungen sitzt und zu wenig schläft, schadet sich. Plane Übungsnächte und freie Nächte.',
					'Wenn du Medikamente nimmst, die den Schlaf beeinflussen, oder unter psychischen Erkrankungen leidest, sprich vorher mit deiner Ärztin oder deinem Arzt.',
					'Bleibe nüchtern in der Bewertung: Was du erlebst, ist ein Zustand deines Geistes. Es kann bedeutungsvoll sein, aber du musst es nicht überhöhen.',
				) ),
				array( 'id' => 'tagebuch', 't' => 'Dein Hypnagog-Tagebuch', 'p' => array(
					'Wer aufschreibt, erkennt Muster. Im Traumjournal gibt es dafür den Reiter Hypnagog. Dort kannst du festhalten, was du im Halbschlaf erlebt hast.',
					'Schreibe auf: die Uhrzeit, die Technik, was du gesehen oder gespürt hast und wie lange du wach geblieben bist. Kurze Stichworte genügen.',
					'Nach ein bis zwei Wochen siehst du, wann dir das Wachbleiben leichter fällt, welche Methode wirkt und welche Bilder wiederkehren. Das macht dein Üben gezielt.',
				), 'ue' => 'Trage nach der nächsten Übung einen Eintrag im Traumjournal im Reiter Hypnagog ein.' ),
			) ),
		),
	);
}
