<?php
/**
 * Matrixxer Core: Academy, Bereich Träume (fester Text, 17 Lektionen).
 * Die acht Grundkurs-Lektionen kommen aus dem bisherigen Lehrplan (mxnl_lehrplan), alle anderen stehen hier.
 */
defined( 'ABSPATH' ) || exit;

function mxacd_c_traeume() {
	$grund = array();
	if ( function_exists( 'mxnl_lehrplan' ) ) {
		foreach ( mxnl_lehrplan() as $nr => $x ) { $grund[] = array( 'id' => 'g' . (int) $nr, 't' => $x[0], 'p' => explode( "\n", $x[1] ), 'ue' => $x[2] ); }
	}
	return array(
		'icon' => '🌙', 'titel' => 'Träume', 'sub' => 'Traumerinnerung, Klarträume, Techniken', 'farbe' => '#4b2fd0',
		'intro' => 'Vom ersten Erinnern bis zum stabilen Klartraum. Zuerst die Grundlagen, danach die Vertiefung. Du kannst überall einsteigen.',
		'achtung' => array(
			'Gönn dir genug Schlaf. Wer ständig mitten in der Nacht aufwacht, wird tagsüber müde und lernt schlechter. Setze Wecker-Techniken nur an ein paar Nächten pro Woche ein.',
			'Wenn dich Träume stark belasten oder dein Schlaf dauerhaft gestört ist, sprich mit einer Ärztin, einem Arzt oder einer Therapeutin.',
		),
		'gruppen' => array(
			array( 'Einstieg', array(
				array( 'id' => 'was', 't' => 'Was ist luzides Träumen?', 'p' => array(
					'Ein luzider Traum oder Klartraum ist ein Traum, in dem du weißt, dass du träumst. Du bist dabei mitten im Traum bewusst, du denkst klar und kannst oft selbst entscheiden, was du tust.',
					'Klarträume sind kein Sonderfall für wenige. Viele Menschen haben ab und zu einen, meist zufällig. Mit etwas Übung werden sie häufiger, weil du lernst, deine Aufmerksamkeit im Alltag und vor dem Einschlafen zu schulen.',
					'Es gibt drei Dinge, die du dafür brauchst: eine gute Traumerinnerung, die Gewohnheit, dir selbst die Frage „Träume ich?“ zu stellen, und Geduld. Schnelle Ergebnisse sind möglich, aber nicht die Regel. Bei den meisten dauert es einige Wochen, bis der erste bewusste Traum kommt.',
					'Was im Klartraum möglich ist, hängt von dir ab: fliegen, Orte besuchen, mit Traumfiguren sprechen, Ängste ansehen oder einfach staunen. Am Anfang ist schon das Erkennen selbst ein großer Schritt.',
				), 'ue' => 'Schreib dir heute Abend einen Satz auf einen Zettel neben das Bett: „Heute Nacht erinnere ich mich an meinen Traum.“ Lies ihn vor dem Einschlafen einmal ruhig durch.' ),
			) ),
			array( 'Grundkurs', $grund ),
			array( 'Vertiefung', array(
				array( 'id' => 'erinnern', 't' => 'Traumerinnerung verbessern', 'p' => array(
					'Die Traumerinnerung ist das Fundament. Wer keine Träume behält, wird auch keine Klarträume zählen. Zum Glück lässt sie sich gut trainieren.',
					'Der wichtigste Moment ist das Aufwachen. Bewege dich zuerst nicht und lass die Gefühle und Bilder zurückkommen. Oft fällt dir ein einzelnes Bild ein, und daran hängt die ganze Szene.',
					'Schreib sofort auf, auch Bruchstücke. Ein Wort, eine Farbe, ein Gefühl genügt. Nach ein paar Tagen kommen die Details von selbst. Wenn dir nichts einfällt, schreib: „Heute keine Erinnerung“. Auch das trainiert.',
					'Hilfreich ist ein fester Platz für Stift und Heft oder ein Telefon, das sofort aufgeht. Helles Licht und Hektik am Morgen löschen die Erinnerung schnell. Auch Alkohol am Abend und zu wenig Schlaf verschlechtern sie spürbar.',
				), 'ue' => 'Sieben Tage lang gleich nach dem Aufwachen eine Minute liegen bleiben und dann ein Stichwort notieren, auch wenn es nur eines ist.' ),
				array( 'id' => 'techniken', 't' => 'Die 10 wirksamsten Techniken für luzides Träumen', 'p' => array(
					'Es gibt viele Methoden, und keine funktioniert bei allen gleich gut. Suche dir ein bis zwei aus und bleib mindestens zwei Wochen dabei. Ständiges Wechseln ist der häufigste Grund, warum es nicht klappt.',
				), 'tech' => array(
					array( 'MILD (Absicht setzen)', 'Beim Einschlafen sagst du dir innerlich: „Beim nächsten Traum erkenne ich, dass ich träume.“ Stell dir dazu vor, wie du in einem früheren Traum gemerkt hast, dass du träumst.', 'Am besten nach dem Aufwachen in der zweiten Nachthälfte.' ),
					array( 'Wach zurück ins Bett mit MILD', 'Du wirst nachts oder früh wach, bleibst 10 bis 20 Minuten wach und gehst dann mit der MILD-Absicht wieder schlafen.', 'Wach bleiben heißt lesen oder Traum notieren, nicht aufs Handy schauen.' ),
					array( 'Reality Checks im Alltag', 'Mehrmals täglich ernsthaft fragen „Träume ich?“ und prüfen: Hände anschauen, Text zweimal lesen, Nase zuhalten und atmen.', 'Nur echte Prüfungen zählen, nicht das schnelle Abnicken.' ),
					array( 'SSILD (Sinne kreisen)', 'Nach einem Wecker-Aufwachen kreist du dreimal durch: Sehen, Hören, Fühlen. Immer mit ganz leichter Aufmerksamkeit, ohne die Augen zu bewegen.', 'Leicht lassen. Zu viel Anstrengung hält wach.' ),
					array( 'WILD (direkt in den Traum)', 'Du bleibst beim Einschlafen bewusst, während der Körper schläft, und gehst über die Bilder des Halbschlafs direkt in den Traum.', 'Funktioniert besonders gut nach dem Aufwachen in den frühen Morgenstunden.' ),
					array( 'FILD (Finger bewegen)', 'Im Halbschlaf bewegst du kaum merklich Daumen und Zeigefinger, immer im Wechsel, bis der Traum beginnt.', 'Die Bewegung klein und gleichmäßig halten.' ),
					array( 'DEILD (nach dem Aufwachen)', 'Du wachst aus einem Traum auf, bleibst absolut still, lässt den Körper schlafen und schläfst bewusst wieder in den Traum zurück.', 'Gleich nach dem Aufwachen nicht bewegen, auch nicht kratzen.' ),
					array( 'Zählen in den Traum', 'Beim Einschlafen zählst du langsam „Eins, ich träume. Zwei, ich träume …“. So bleibt ein Teil von dir wach.', 'Wenn du dich verzählst, fang gelassen von vorn an.' ),
					array( 'Traumtür visualisieren', 'Du stellst dir eine Tür vor, hinter der ein Traum wartet, und gehst im Geist hindurch.', 'Gib der Tür ein klares Bild, z. B. Farbe und Griff.' ),
					array( 'Mittagsschlaf-Versuch', 'Ein kurzer Schlaf am Nachmittag bringt oft schneller Träume als die Nacht. Du übst Absicht und Bewusstbleiben mit wenig Druck.', 'Nicht länger als 30 bis 45 Minuten, sonst fühlst du dich benommen.' ),
				), 'ue' => 'Wähle zwei Methoden für die nächsten zwei Wochen und schreib sie in dein Heft.' ),
				array( 'id' => 'halten', 't' => 'Den Klartraum halten: 10 Techniken', 'p' => array(
					'Der erste Klartraum endet oft nach Sekunden, weil die Aufregung dich weckt oder die Szene verblasst. Diese Techniken helfen dir, im Traum zu bleiben.',
					'Wichtig ist die Haltung dahinter: nicht festhalten wollen, sondern ruhig bleiben und im Moment sein.',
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
				) ),
				array( 'id' => 'klappt', 't' => 'Wenn es nicht klappt', 'p' => array(
					'Wenn nach Wochen nichts passiert, liegt es fast nie an einer fehlenden Begabung. Meist sind es kleine Dinge.',
					'Die häufigsten Gründe: zu wenig Traumerinnerung, zu viele Methoden gleichzeitig, Reality Checks ohne echte Frage, zu wenig oder unregelmäßiger Schlaf und zu hoher Druck. Wer zu sehr will, hält sich wach.',
					'Gehe einen Schritt zurück: Schau, ob du dich an mindestens drei Träume pro Woche erinnerst. Wenn nicht, arbeite wieder an der Erinnerung. Danach wähle eine einzige Methode und übe sie zwei Wochen konsequent.',
					'Hilfreich ist auch ein ehrlicher Blick auf den Alltag. Stress, Alkohol, später Koffein und Bildschirm im Bett wirken auf den Schlaf und damit auf die Träume. Und ein Rückschlag ist normal. Manche Phasen sind einfach traumarm.',
				), 'ue' => 'Prüfe heute: Schlafe ich genug, erinnere ich mich an Träume und übe ich nur eine Methode? Ändere nur das, was nicht stimmt.' ),
				array( 'id' => 'astral', 't' => 'Vom Klartraum zum Astralaustritt', 'p' => array(
					'Klartraum und Astralreise sind verwandt, aber nicht dasselbe. Im Klartraum bist du in einer Traumwelt, die dein Geist baut. Bei einer Astralreise erlebt man das Lösen vom Körper und ein Wahrnehmen, das sich realer und stabiler anfühlt.',
					'Viele erleben den Übergang so: Du wirst im Klartraum klar, die Szene wird sehr deutlich, und du fühlst dich nicht mehr wie in einem Bild, sondern wie an einem echten Ort. Andere starten bewusst im Bett mit dem Lösen vom Körper.',
					'Beide Wege haben denselben Kern: ruhige Aufmerksamkeit, Entspannung und Bewusstsein, während der Körper schläft. Wer Klarträume beherrscht, hat dafür eine gute Basis.',
					'Wie du das einordnest, ist deine Sache. Ob es sich um eine besondere Traumform handelt oder um mehr, kann niemand beweisen. Wichtig ist, dass du mit Neugier und Bodenhaftung übst.',
				), 'ue' => 'Lies danach im Bereich Astralreisen die Lektion „Was ist eine Astralreise?“.' ),
				array( 'id' => 'angst', 't' => 'Angst und Albträume im Traum', 'p' => array(
					'Ängste gehören dazu. Im Klartraum ist die gute Nachricht: Du weißt, dass es ein Traum ist, und kannst damit anders umgehen.',
					'Bleib stehen, atme und sag dir: „Das ist ein Traum, mir kann nichts passieren.“ Dann dreh dich zur Figur oder zur Situation und frag: „Wer bist du, was willst du mir zeigen?“ Oft verwandelt sich die Angst in etwas Ruhigeres.',
					'Weglaufen ist erlaubt. Du kannst jederzeit die Augen schließen, den Traum beenden oder dich bewusst aufwecken, indem du kräftig blinzelst.',
					'Bei wiederkehrenden Albträumen helfen Entspannung am Abend und das Aufschreiben. Wenn sie dich über längere Zeit belasten oder mit schlimmen Erlebnissen zusammenhängen, hol dir bitte professionelle Hilfe.',
				), 'ue' => 'Schreib einen Albtraum auf und denk dir ein neues Ende aus. Lies es vor dem Einschlafen.' ),
				array( 'id' => 'arbeit', 't' => 'Traumzeichen und Traumarbeit', 'p' => array(
					'Träume sind persönlich. Ein Symbol, das für dich Angst bedeutet, kann für andere Freiheit sein. Darum sind allgemeine Traumdeutungen nur Anregungen.',
					'Stelle dir drei Fragen: Was fühle ich im Traum? Was kommt immer wieder vor? Was beschäftigt mich gerade im Alltag? Die Antworten zeigen dir mehr als jedes Lexikon.',
					'Wiederkehrende Orte, Menschen oder Gefühle sind deine Traumzeichen. Sie sind gute Auslöser für Reality Checks. Wenn du sie tagsüber siehst, frag dich: Träume ich?',
					'Traumarbeit heißt auch, die Botschaften ernst zu nehmen, ohne sie zu überhöhen. Nicht jeder Traum bedeutet etwas.',
				), 'ue' => 'Such in deinen letzten Träumen ein wiederkehrendes Zeichen und trag es unter Traumzeichen ein.' ),
				array( 'id' => 'ernaehrung', 't' => 'Schlaf und Ernährung für intensive Träume', 'p' => array(
					'Intensive Träume brauchen guten Schlaf. Gleichmäßige Zeiten, ein dunkler, kühler Raum und ein ruhiger Abend wirken mehr als jeder Trick.',
					'Schwere Mahlzeiten und viel Weizen am späten Abend fühlen sich für viele hinderlich an. Sie liegen schwer und stören die Träume. Leichtes Essen früh am Abend tut den meisten gut. Alkohol macht den Schlaf flach und löscht die Erinnerung.',
					'Wach-Zeiten in der Nacht passen besser zu einem leichten Magen. Trink genug, aber nicht kurz vor dem Schlafen, damit du nicht wegen der Blase aufwachst.',
					'Das sind Erfahrungswerte und keine Regeln. Beobachte, was dir hilft, und notiere es im Traumjournal neben dem Traum.',
				), 'ue' => 'Probiere eine Woche lang ein leichtes Abendessen und notiere im Traumjournal, wie du schläfst.' ),
			) ),
		),
	);
}
