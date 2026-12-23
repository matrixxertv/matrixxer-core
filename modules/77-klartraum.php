<?php
/* Matrixxer Core – Modul: Klartraum-Unterricht (nur Admin)
   Einzelunterricht mit einem Traumlehrer (KI): Lektionen im Gespräch, Trainings über mehrere Tage mit täglichem Check-in,
   Auswertung pro Abschnitt (was wirkt bei dir?), eigene Übungen des Lehrers, Traumdaten aus dem Traumtagebuch. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function mxkt_ok() { return is_user_logged_in() && ( function_exists( 'mxp_hat_zugang' ) ? mxp_hat_zugang( 'klartraum' ) : current_user_can( 'manage_options' ) ); } // Mentor-Portal-Zugang (Kauf) oder Admin
function mxkt_url( $a = array() ) { return function_exists( 'mxco_url' ) ? mxco_url( array_merge( array( 'ansicht' => 'klartraum' ), $a ) ) : home_url( '/' ); }
function mxkt_name() { return 'Luna'; } // fester Name, nicht aenderbar
// Neustart/Testlauf: ab diesem Datum zaehlt alles neu, Luna weiss nichts aus der Zeit davor
function mxkt_neu() { return (string) get_user_meta( get_current_user_id(), 'mxkl_neu', true ); }
function mxkt_anrede() { $n = trim( (string) get_user_meta( get_current_user_id(), 'mxkl_name', true ) ); if ( '' === $n && function_exists( 'mxzt_name' ) ) { $n = mxzt_name(); } return $n; }
function mxkt_hallo( $w = 'Hallo' ) { $n = mxkt_anrede(); return $w . ( '' !== $n ? ', ' . $n : '' ) . '.'; }
// Seit 1.745.0: Begrüßung nennt auch, was in der Stunde gelehrt wird. Die Lehrplan-Texte sind in der dritten Person geschrieben, hier spricht die Lehrerin selbst.
function mxkt_ich( $t ) {
	$n = mxkt_name(); $v = array( 'erklärt' => 'erkläre', 'vertieft' => 'vertiefe', 'zeigt' => 'zeige', 'geht' => 'gehe', 'stellt' => 'stelle', 'schaut' => 'schaue', 'legt' => 'lege', 'fragt' => 'frage', 'führt' => 'führe', 'bespricht' => 'bespreche' );
	foreach ( $v as $a => $b ) { $t = str_replace( array( $n . ' ' . $a, 'Luna ' . $a ), 'Ich ' . $b, (string) $t ); }
	return $t;
}
function mxkt_meta_keys() { return array( 'mxkl_prog', 'mxkl_log', 'mxkl_chat', 'mxkl_faden', 'mxkl_archiv', 'mxkl_ged', 'mxkl_mem', 'mxkl_notizen', 'mxkl_pause', 'mxkl_name', 'mxkl_unt', 'mxkl_kap', 'mxkl_kapok', 'mxkl_kapqa', 'mxkl_tagg', 'mxkl_rueck', 'mxkl2_prog', 'mxkl2_sz' ); } // seit 1.981.0 auch Lesestand, Fragen, Tagesgespräche, Rückblicke und Traumprobe

// ---------------------------------------------------------------------------
// Lehrplan. Item: id => array( typ, art, titel, text, tage )
// typ: lektion (Gespräch mit dem Lehrer) | training (mehrere Tage mit Check-in) | auswertung (Rangliste + Gespräch)
// art: erinnerung | check | trigger | technik | halten
// ---------------------------------------------------------------------------
function mxkt_plan() { static $c = null; return null === $c ? $c = mxkt_plan_roh() : $c; } // seit 1.981.0 nur einmal je Seitenaufruf
function mxkt_plan_roh() {
	$L = function ( $titel, $text ) { return array( 'lektion', '', $titel, $text, 0 ); };
	$T = function ( $art, $titel, $text, $tage ) { return array( 'training', $art, $titel, $text, $tage ); };
	$A = function ( $art, $titel ) { return array( 'auswertung', $art, $titel, 'Gemeinsam schaut ihr auf die Ergebnisse dieses Abschnitts: Was hat bei dir am besten gewirkt, was gar nicht, und warum? Daraus wählst du, was du mitnimmst.', 0 ); };
	$P = function ( $art, $titel, $text ) { return array( 'pruefung', $art, $titel, $text, 0 ); };
	$plan = array(
		'kapitel1' => array( 'titel' => 'Kapitel 1: Grundlagen', 'ziel' => 'Verstehen, wie dein Kurs funktioniert, was Klarträume sind, wie Schlaf und Träume aufgebaut sind, welche Arten von Träumen es gibt und wozu du das alles tust.', 'items' => array(
			'l1_1' => $L( '1.1 So funktioniert dein Kurs', 'Aufbau von Theorie und Praxis, die vier Spuren, Rhythmus und Haltung. Dazu die ersten drei Übungen: Stilles Aufwachen, Abendrückblick rückwärts und Tägliche Achtsamkeit, und die vier Übungen, die von Anfang an mitlaufen.' ),
			'l1_2' => $L( '1.2 Was ist ein Klartraum?', 'Definition, Wortherkunft, wissenschaftlicher Nachweis und die drei Ebenen des Bewusstseins im Traum. Dazu dein erster Reality Check: die Hände ansehen.' ),
			'l1_3' => $L( '1.3 Schlaf, Schlafphasen, Gehirnwellen und hypnagoger Zustand', 'Gehirnwellen von Beta bis Gamma, die vier Schlafphasen und der Aufbau der Nacht, Randy Gardners elf Tage ohne Schlaf, das Gehirn im REM-Schlaf und der hypnagoge Zustand an der Schwelle. Dazu Sandmann, Pechmandl und der Affenmann als Hüter der Schwelle und Übungen für Alpha und Theta.' ),
			'l1_4' => $L( '1.4 Arten der Träume I', 'Symbolische, therapeutische und Lernträume, wiederkehrende Träume und Albträume, dazu Katharsis im Traum, die Herkunft des Wortes Alb und die Mythen um ihn.' ),
			'l1_8' => $L( '1.5 Traumsymbole lesen', 'Die vier Gruppen der Traumsymbole vom Schauplatz bis zum Ende, Archetypen und transpersonale Traumzeichen, der Ablauf in vier Schritten und der Weg zu deinen Traumzeichen.' ),
			'l1_5' => $L( '1.6 Arten der Träume II', 'Parallelräume mit einem ersten Blick auf die Superposition, Reinkarnationsträume, Heilträume und die Heilebene, Doppel- und Dreifachträume und PSI-Träume mit der PSI-Ebene.' ),
			'l1_6' => $L( '1.7 Klartraum und verwandte Zustände', 'Die Skala der Traumklarheit, der metakognitive Traum, Dissoziation am Tag, falsches Erwachen, Schlaflähmung als Tor, Schlafwandeln sowie Mythen und Sicherheit.' ),
			'l1_7' => $L( '1.8 Sinn der Träume und dein Ziel', 'Wozu wir träumen, alternative Lebenssituationen und deine anderen Selbste, warum du luzid träumen willst, realistische Erwartungen und dein Startpunkt.' ),
			'l1_9' => $L( '1.9 Geschichte und Forschung des Klarträumens', 'Von Aristoteles, Tibet und der Traumzeit der Aborigines über Saint-Denys und Tholeys Selbstversuch von 1959 bis zum Nachweis im Schlaflabor, dem Traum auf dem Bildschirm und Einfällen aus dem Schlaf.' ),
			'l1_10' => $L( '1.10 Die sieben Klarheiten und was einen Klartraum ausmacht', 'Klartraum, Fantasie und geführte Bilder, die sieben Klarheiten, hohe Klarheit und wie dein Traum aus Erwartung entsteht.' ),
			'l1_11' => $L( '1.11 Fragen, Ängste und Sicherheit', 'Ist Klarträumen gefährlich, du kannst jederzeit aufwachen, Angst vor dem Klartraum, Lenken und Lassen, zwei freie Nächte, Traum und Wirklichkeit auseinanderhalten und Wahrnehmungen aus anderen Realitäten.' ),
			'c0h' => $T( 'check', 'Hände ansehen: dein erster Reality Check', 'Fünfmal am Tag die Hände ansehen, die Finger zählen und dich ehrlich fragen: „Träume ich gerade?“ Im Traum sind es oft mehr oder weniger Finger, oder die Hände verschwimmen.', 3 ), // seit 1.982.0: der erste Reality Check kommt schon in Lektion 1.2
			'w1' => $T( 'achtsam', 'Beta ins Alpha lösen (Abendatem)', 'Abends im Bett oder Sitzen fünf Minuten die Augen schließen und atmen: vier Sekunden ein, sechs bis acht Sekunden aus. Gedanken ziehen lassen. Das senkt die Alltagsanspannung (Beta) und führt in entspannte Wachheit (Alpha). Notiere kurz, wie ruhig du danach warst.', 7 ),
			'w2' => $T( 'achtsam', 'Alpha vertiefen: Körperreise', 'Nach dem Abendatem die Aufmerksamkeit langsam von den Füßen bis zum Kopf durch den Körper führen und jede Region schwer werden lassen. Das ist der Weg in Alpha und weiter zur Schwelle. Notiere, wo du eingeschlafen bist oder welche Bilder kamen.', 7 ),
			'w3' => $T( 'achtsam', 'Theta-Schwelle beobachten', 'Im Bett ruhig liegen und Bilder, Klänge und Vibrationen wie ein Zuschauer betrachten. Ein kleines Stück Aufmerksamkeit bleibt wach: Was sehe ich gerade? So bleibst du an der Schwelle, die für WILD, hypnagoge Zustände und Astralreisen der Zugang ist.', 7 ),
			'w4' => $T( 'achtsam', 'Gamma-Meditation (zehn Minuten)', 'Zehn Minuten sitzen und die Aufmerksamkeit auf den Atem oder auf ein warmes Gefühl für dich und andere Menschen richten. Wenn Gedanken kommen, kehrst du zurück. Diese Konzentration und Offenheit gehört zu den Zuständen, in denen Gamma-Aktivität gefunden wurde, und stärkt deine Klarheit im Traum.', 7 ),
			'w5' => $T( 'achtsam', 'Tiefschlaf schützen', 'Eine Woche feste Schlafzeiten, kühles und dunkles Zimmer, kein Alkohol am Abend und keine schwere Mahlzeit spät. So bekommst du in der ersten Nachthälfte den Tiefschlaf (Delta) und in der zweiten lange Traumphasen. Trage täglich ein, wie du geschlafen hast.', 7 ),
			'g_p' => $P( 'achtsam', 'Meilenstein Kapitel 1: Grundlagen', 'Ein ruhiger Blick auf deinen Stand nach den Grundlagen: welche Lektionen du gelesen hast und welche Übungen schon laufen.' ),
		) ),
		'kapitel2' => array( 'titel' => 'Kapitel 2: Traumerinnerung', 'ziel' => 'Verstehen, warum Träume verschwinden, ein Traumtagebuch führen und mit klassischen Techniken und Hilfsmitteln deine Erinnerung Schritt für Schritt steigern.', 'items' => array(
			'l2_1' => $L( '2.1 Warum wir Träume vergessen', 'Wie Erinnerung funktioniert und was sie bremst: Alkohol, Marihuana, kreisende Gedanken, Müdigkeit, Schlaftabletten, Ängste und Depressionen.' ),
			'l2_2' => $L( '2.2 Das Traumtagebuch', 'Aufschreiben und Aufbau, alte Aufzeichnungen nach Mustern durchsuchen, die fünf Tagebücher und die Übungen Gefühl zuerst, Laut erzählen und Der Faden rückwärts.' ),
			'l2_3' => $L( '2.3 Erinnerung steigern: klassische Techniken', 'Suggestion, Meditation und Visualisierung, die Nord-Süd-Achse, Body Freeze mit Abstand zur Steckdose, die Assoziationstechnik mit deiner Assoziationsliste und die Traumwache.' ),
			'l2_8' => $L( '2.4 Erinnerung steigern: die Nacht nutzen', 'Die WBTB-Technik, die vierte Phase und die Traumnacht, dazu vier Übungen: Körperpositionen, ein Stichwort in der Nacht, der Wecker im Traumfenster und die Skizze.' ),
			'l2_4' => $L( '2.5 Hilfsmittel', 'Magnetkissen, Leuchtstift, Schlummerwecker, Handy, Binaurale Beats, Voice-Recorder und Aufnahmen in der Nacht, Mantras und die Übung Duft als Anker.' ),
			'l2_5' => $L( '2.6 Zusatz: Kräuter und Nahrungsergänzung (freiwillig)', 'Calea, Silene capensis, Passionsblume, Entada rheedii, Melatonin, Cholin, Centrophenoxin, Gotu Kola und Galantamin, dazu Ernährung und kleine Abendhelfer, alles als freiwilliges Angebot.' ),
			'l2_6' => $L( '2.7 Sanft aufwachen und im Traum bleiben', 'Warum ein lauter Wecker Träume löscht, im Traum bleiben, den Traum mehrmals durchgehen, abends fortsetzen und dein sanfter Morgen.' ),
			'l2_7' => $L( '2.8 Dein Traumprofil: auswerten und Ziele setzen', 'Zahlen aus dem Tagebuch, vier Regeln für gute Ziele, Kurve und Traumprofil.' ),
			'e2p' => $T( 'technik', 'Probenacht: Wach-zurück-ins-Bett mit MILD (läuft ab Tag 1 nebenher)', 'Das ist die wirksamste Übung im ganzen Kurs, deshalb startest du sie jetzt und nicht erst bei den Einschlaf-Techniken. In einer großen Studie der Universität Adelaide hatten die Versuchspersonen so schon in der zweiten Woche an etwa jedem sechsten Morgen einen Klartraum. So geht es: Wecker auf etwa 5 bis 6 Stunden nach dem Einschlafen, kurz aufschreiben, was du geträumt hast, 15 Minuten wach bleiben (zum Beispiel ein paar Seiten über Klarträume lesen), dann mit dem Satz „Beim nächsten Traum erkenne ich, dass ich träume“ wieder einschlafen. 2 Nächte pro Woche, am besten vor einem freien Morgen. Die Übung läuft ab sofort neben allen anderen, egal in welchem Kapitel du bist: Unter Heute zählt dein Sofort-Pfad die Nächte. Unsere Empfehlung dazu: Nutze von Anfang an die Klarheits-Nachtspur (Training → Klarheits-Nachtspur, die Klänge dazu findest du unter Binaurale Beats), tagsüber als 5-Minuten-Anker und in der Probenacht ganz leise im zweiten Fenster.', 7 ),
			'e1' => $T( 'erinnerung', 'Stilles Aufwachen', 'Beim Aufwachen: nicht bewegen, Augen zu, nicht an den Tag denken. 60 bis 120 Sekunden einfach fragen „Was war gerade?“ und warten, ohne zu suchen. Erst dann aufschreiben. Worauf achten: Schon ein Augenaufschlag oder ein Gedanke an Termine kann den Faden reißen lassen.', 3 ),
			'e2' => $T( 'erinnerung', 'Der Faden rückwärts', 'Nimm das letzte Bild, das noch da ist, und frage: „Was war direkt davor?“ Schritt für Schritt rückwärts, wie wenn du ein Band zurückspulst. Jede Szene kurz festhalten. Worauf achten: Nicht nach dem Anfang suchen, sondern nur nach dem jeweils Vorherigen.', 3 ),
			'e3' => $T( 'erinnerung', 'Körperpositionen durchgehen', 'Wenn nichts da ist: Langsam in die anderen Schlafpositionen drehen (Rücken, links, rechts, Bauch) und in jeder 20 Sekunden bleiben. Erinnerungen sind oft an die Körperlage gebunden, in der du geträumt hast.', 3 ),
			'e4' => $T( 'erinnerung', 'Gefühl zuerst', 'Nicht nach Bildern fragen, sondern: „Wie fühle ich mich gerade? Woher kommt dieses Gefühl?“ Die Stimmung des Traums bleibt oft länger als die Bilder und zieht sie zurück.', 3 ),
			'e5' => $T( 'erinnerung', 'Nachts ein Stichwort', 'Jedes Mal, wenn du nachts aufwachst, ein einziges Stichwort festhalten (Zettel im Dunkeln oder Sprachmemo, Bildschirm dunkel). Morgens ziehen die Stichworte die Träume nach. Worauf achten: wirklich nur ein Wort, damit du schnell wieder einschläfst.', 3 ),
			'e6' => $T( 'erinnerung', 'Wecker im Traumfenster', 'Einen sanften Wecker (leise, ansteigend) auf etwa 4,5 oder 6 oder 7,5 Stunden nach dem Einschlafen stellen, also am Ende eines Schlafzyklus, wenn die Wahrscheinlichkeit für einen Traum hoch ist. Dann wie beim stillen Aufwachen. Die Uhrzeit pro Nacht kannst du variieren und vergleichen.', 3 ),
			'e7' => $T( 'erinnerung', 'Laut erzählen', 'Den Traum direkt nach dem Aufschreiben einmal laut erzählen, als würdest du ihn jemandem schildern (oder Luna im Gespräch). Erzählen holt Details hervor, die beim Schreiben fehlen, und festigt die Erinnerung.', 3 ),
			'e8' => $T( 'erinnerung', 'Duft als Anker', 'Ein bestimmter Duft (zum Beispiel ein Tropfen Lavendel oder ein Parfum auf einem Tuch) nur beim Einschlafen und direkt nach dem Aufwachen riechen. Kontextabhängiges Gedächtnis: Der gleiche Reiz verbindet Abend und Morgen. Eher unbekannt, bei manchen sehr wirksam.', 3 ),
			'e9' => $T( 'erinnerung', 'Skizze statt Text', 'Statt (oder vor) dem Schreiben eine schnelle Skizze machen: Raum, Wege, Personen als Punkte. Räumliches Erinnern ist eine andere Spur im Gedächtnis als Sprache.', 3 ),
			'e10' => $T( 'erinnerung', 'Abendrückblick rückwärts', 'Vor dem Einschlafen den Tag in 3 Minuten rückwärts durchgehen, vom Zubettgehen bis zum Aufwachen. Das trainiert genau die Fähigkeit, die du morgens brauchst, und sagt deinem Gehirn: Erinnern ist jetzt wichtig.', 3 ),
			'e11' => $T( 'erinnerung', 'Dem Traum einen Titel geben', 'Gib jedem Traum gleich nach dem Aufwachen eine Schlagzeile, so wie bei einem Film. Aus unserer Erfahrung bleibt ein Traum mit Namen viel länger greifbar.', 3 ),
			'e12' => $T( 'erinnerung', 'Wer war dabei?', 'Schreib zuerst nur die Personen und Figuren auf, auch Fremde und Tiere. Meist öffnet sich der Rest des Traums von allein, sobald ein Gesicht da ist.', 3 ),
			'e13' => $T( 'erinnerung', 'Der Ort zuerst', 'Beschreib in einem Satz, wo du warst, bevor du irgendetwas anderes aufschreibst. Orte tragen den Traum und ziehen die Handlung nach.', 3 ),
			'e14' => $T( 'erinnerung', 'Mittags noch einmal hineinsinken', 'Nimm dir mittags zwei Minuten, schließ die Augen und geh den Traum der Nacht noch einmal durch. Oft kommen jetzt Teile, die am Morgen fehlten.', 3 ),
			'e15' => $T( 'erinnerung', 'Stift und Licht bereitlegen', 'Leg Heft und Stift so hin, dass du sie im Dunkeln mit einer Hand greifst, am besten mit einem kleinen warmen Licht. Wer nicht erst suchen muss, schreibt schneller und verliert weniger.', 3 ),
			'e16' => $T( 'erinnerung', 'Traum am Abend fortsetzen', 'Lies abends deinen Eintrag der letzten Nacht, schließ die Augen, stell dir Ort und Menschen mit allen Sinnen vor und lass die Geschichte im Kopf ein Stück weitergehen. Schlaf mit diesem Bild ein. Erwarte nichts, die Absicht genügt.', 3 ),
			'e17' => $T( 'erinnerung', 'Ziel der Woche', 'Setz dir für die Woche ein konkretes, messbares Ziel zu deinen Träumen (zum Beispiel an fünf Morgen etwas aufschreiben), schwer aber machbar. Am Wochenende zählst du nach und setzt das nächste Ziel. Bei Frust wird das Ziel kleiner, nicht aufgegeben.', 7 ),
			'e18' => $T( 'erinnerung', 'Meine Erwartung aufschreiben', 'Schreib auf, was du dir vom Klarträumen erwartest und bis wann. Lies es nach vier Wochen noch einmal und vergleiche mit dem, was wirklich war. So siehst du, wie sich deine Erwartung und dein Weg verändern.', 1 ),
			'e19' => $T( 'erinnerung', 'Zwei freie Nächte pro Woche', 'Gönn dir zwei Nächte pro Woche ohne Üben und ohne Lenken. Du träumst einfach und schreibst am Morgen auf, was kommt. So bleibt der Kontakt zu dem offen, was dein Unbewusstes von sich aus zeigen will.', 7 ),
			'e_p' => $P( 'erinnerung', 'Meilenstein Kapitel 2: Traumerinnerung', 'Du hast an mindestens 4 von 7 Morgen etwas aus deinen Träumen im Traumtagebuch festgehalten. Auch ein Gefühl, ein Bild oder ein Bruchstück zählt.' ),
		) ),
		'kapitel3' => array( 'titel' => 'Kapitel 3: Wachheit und Reality Checks', 'ziel' => 'Dein Bewusstsein trainieren, Kritisches Denken, Reality Checks und Traumzeichen kennenlernen und die 2 Checks finden, die dich wirklich wach machen und im Traum auftauchen.', 'items' => array(
			'l3_6' => $L( '3.1 Was sind Reality Checks?', 'Was ein Reality Check ist, warum du ihn machst, woher die Idee kommt (Tholey, LaBerge), wie er im Traum wirkt, welche Arten es gibt und wie du anfängst.' ),
			'l3_1' => $L( '3.2 Bewusstsein trainieren', 'Die sieben Bausteine des Bewusstseins, Training wie bei einem Muskel, Fokusverschiebungen, das Gaffen, die Fokusverlagerung durch den Körper und die Sex-Technik als Energie für den Klartraum.' ),
			'l3_2' => $L( '3.3 Kritisches Denken und Realitätstests', 'Warum viele Reality Checks nicht wirken, die fünf Schritte eines echten Checks, die kritische Frage nach Tholey, Traumselbst und Doppelperspektive, die leicht verschobene Realität und deine Wachheitsskala.' ),
			'l3_3' => $L( '3.4 Die 20 Reality Checks', 'Alle 20 Checks einzeln erklärt, von den Körper-Checks über Spiegel und Lichtschalter bis zur kritischen Frage, dazu die Traumprobe mit Luna und deine zwei besten Checks.' ),
			'l3_4' => $L( '3.5 Traumzeichen: Das Unbewusste sendet Hinweise', 'Die acht Arten von Traumzeichen von der Ego-Aktion bis zur Objektplatzierung, dein Katalog und Zeichen-Ranking, Zeichen mit einem Check verbinden und das Traumzeichen-Rätsel.' ),
			'l3_5' => $L( '3.6 Simulation, Imagination und das Mantra Traumdynamit', 'Simulationsübungen, Imaginationsübungen, das Klartraum-Mantra Traumdynamit, Bija-Mantras mit der Zahl 108 und der Mala und dein Vier-Wochen-Plan.' ),
			'l3_7' => $L( '3.7 Aktives und passives Bewusstheitstraining', 'Erst bewusst fragen, dann wird Wachheit zur Gewohnheit: das Beispiel vom Skifahrer und die handlungsbezogene Absicht.' ),
			'l3_8' => $L( '3.8 Der Prüfplan: wann du prüfst', 'Fünf bis zehn feste Anlässe am Tag, ein Beispieltag und wie du richtig prüfst.' ),
			'l3_9' => $L( '3.9 Weitere Prüffragen und der Check nach dem Aufwachen', 'Logik-Test, Reality Breaking, Lichtschalter und Spiegel, Wie bin ich hergekommen? und die Zeitkontinuität nach dem Aufwachen.' ),
			'l3_10' => $L( '3.10 Selbsterinnerung und die vier Bewusstseinsstufen', 'Warum wir im Alltag halb schlafen, die vier Stufen, Selbsterinnern im Alltag und die Gegenwartsmeditation in zehn Schritten.' ),
			'l3_11' => $L( '3.11 Dein Traumzeichen-Inventar', 'Vier Gruppen von Traumzeichen, dein Katalog, die Wirksamkeit je Gruppe und deine Zielgruppe.' ),
			'l3_12' => $L( '3.12 Prospektives Gedächtnis: die Wochenübung', 'Sich an eine Absicht erinnern, die Wochenübung mit Zielereignissen und drei Zufallshandlungen.' ),
			'c0a' => $T( 'achtsam', 'Tägliche Achtsamkeit (3 bis 5 Minuten)', 'Einmal am Tag 3 bis 5 Minuten ruhig sitzen oder gehen und nur wahrnehmen: Atem, Körper, Geräusche. Wenn Gedanken kommen, sie bemerken und sanft zurückkehren. Das schärft die Wachheit und Aufmerksamkeit, die ein Reality Check braucht. Wer lange meditiert, hat in Studien öfter Klarträume, ein kurzer Kurs allein reicht dafür nicht: am besten dauerhaft. Mach sie parallel zu den Checks und behalte sie auch danach bei.', 7 ),
			'c0b' => $T( 'check', 'Traumprobe mit Luna (traumartige Szenen)', 'Im Wachleben ist der Check oft zu „normal“. Im Training unter Werkzeuge → Traumprobe führt dich Luna durch zwölf traumartige Sitzungen, drei pro Woche. Du gehst hinein, machst mitten in der Szene den Check und suchst, was nicht stimmt. So lernt dein Gehirn, den Check dort zu machen, wo er im Traum gebraucht wird.', 7 ),
			'c1' => $T( 'check', 'Finger durch die Handfläche', 'Mit dem Zeigefinger fest gegen die andere Handfläche drücken und erwarten, dass er durchgeht. Im Traum rutscht er oft hindurch.', 2 ),
			'c2' => $T( 'check', 'Nase zuhalten und atmen', 'Nase zuhalten, Mund zu und trotzdem versuchen einzuatmen. Im Traum geht das. Einer der zuverlässigsten Checks.', 2 ),
			'c3' => $T( 'check', 'Text zweimal lesen', 'Einen Text lesen, wegschauen, nochmal lesen. Im Traum verändern sich Buchstaben und Wörter oft.', 2 ),
			'c4' => $T( 'check', 'Uhr zweimal ansehen', 'Auf eine Uhr (besonders Digitaluhr) schauen, wegschauen, nochmal. Im Traum springt die Zeit oder die Ziffern ergeben keinen Sinn.', 2 ),
			'c5' => $T( 'check', 'Hände ansehen, Finger zählen', 'Die eigenen Hände genau ansehen und die Finger zählen. Im Traum sind es oft mehr oder weniger, oder die Hände verschwimmen.', 2 ),
			'c6' => $T( 'check', 'Lichtschalter', 'Bei jedem Lichtschalter den Check machen: Ändert sich das Licht wirklich? Im Traum funktionieren Schalter oft nicht.', 2 ),
			'c7' => $T( 'check', 'Spiegel', 'In jeden Spiegel bewusst schauen: Ist das Bild stabil, ist es wirklich mein Gesicht? Im Traum ist das Spiegelbild oft verändert.', 2 ),
			'c8' => $T( 'check', 'Wie bin ich hierher gekommen?', 'Gedächtnis-Check: Lückenlos zurückverfolgen, wie du an diesen Ort gekommen bist und was davor war. Im Traum gibt es keinen Anfang, du bist plötzlich irgendwo.', 2 ),
			'c9' => $T( 'check', 'Die kritische Frage nach Tholey', 'Die kritisch-reflektierende Frage des Traumforschers Paul Tholey: „Träume ich oder bin ich wach?“ und dann wirklich begründen, mit mindestens drei Beobachtungen. Nicht abhaken, sondern überzeugen.', 2 ),
			'c10' => $T( 'check', 'Kleiner Sprung', 'Leicht hochhüpfen und erwarten, langsam zurückzuschweben. Im Traum dauert die Landung oft zu lange oder du schwebst.', 2 ),
			'c11' => $T( 'check', 'Augen schließen', 'Kurz die Augen schließen: Siehst du trotzdem noch die Umgebung oder Bilder? Im Traum bleibt oft eine Szene sichtbar.', 2 ),
			'c12' => $T( 'check', 'Bildschirm und Handy', 'Jedes Mal beim Entsperren des Handys: Bildschirm genau ansehen, Text lesen, nochmal lesen. Ein Auslöser, den du ohnehin 50 Mal am Tag hast.', 2 ),
			'c13' => $T( 'check', 'Drei Ungereimtheiten', 'Die Umgebung absuchen und drei Dinge finden, die seltsam oder unlogisch sind. Trainiert den kritischen Blick, der im Traum fehlt.', 2 ),
			'c14' => $T( 'check', 'Finger ziehen', 'Mit der einen Hand an einem Finger der anderen ziehen und erwarten, dass er sich dehnt. Im Traum wird er oft länger.', 2 ),
			'c15' => $T( 'check', 'Atem und Körper spüren', 'Drei bewusste Atemzüge, dabei den ganzen Körper von innen spüren und fragen: „Fühlt sich mein Körper gerade echt und schwer an?“ Im Traum fühlt sich der Körper oft leicht, unscharf oder kribbelnd an. Für Menschen mit gutem Körpergespür oft der stärkste Check.', 2 ),
			'c16' => $T( 'check', 'Gegen die Wand drücken', 'Die Hand flach gegen eine Wand drücken und erwarten, dass sie hineinsinkt. Im Traum gibt die Wand oft nach.', 2 ),
			'c17' => $T( 'check', 'Gegenstand loslassen', 'Lass einen kleinen Gegenstand fallen und sieh genau hin, wie er fällt. Im Traum schwebt er oft, bleibt in der Luft oder fällt zur falschen Seite.', 2 ),
			'c18' => $T( 'check', 'Kopfrechnen', 'Rechne im Kopf eine kleine Aufgabe, zum Beispiel 17 plus 26, und rechne sie noch einmal. Im Traum verändert sich das Ergebnis oder die Zahlen verschwimmen.', 2 ),
			'c19' => $T( 'check', 'Die Tür und was dahinter liegt', 'Bevor du eine Tür öffnest, frag dich: Ist dahinter wirklich das, was ich erwarte? Im Traum wartet dort oft etwas ganz anderes.', 2 ),
			'c20' => $T( 'check', 'Gehörtes prüfen', 'Halte kurz inne und lausche, ob die Geräusche zum Ort passen und ob sie gleich bleiben. Im Traum klingt vieles dumpf, doppelt oder unpassend.', 2 ),
			'c21' => $T( 'achtsam', 'Prüfplan des Tages', 'Schreib dir fünf feste Anlässe für den Tag auf (zum Beispiel Aufzug, Gespräch, Tippfehler, Toilette, Handy) und prüfe bei jedem erst und antworte dann, nie „klar bin ich wach“. Am Abend streichst du, was nicht klappte, und tauschst es aus.', 7 ),
			'c22' => $T( 'achtsam', 'Logik-Test', 'Einmal bis zweimal am Tag fragst du dich nach vollem Namen, Datum, Telefonnummer und rechnest 5 mal 5. Achte darauf, ob es flüssig geht oder etwas hakt. Im Traum geht das oft schief.', 3 ),
			'c23' => $T( 'achtsam', 'Reality Breaking', 'Tu ein paar Mal am Tag absichtlich etwas Unerwartetes (einen Gegenstand verkehrt tragen, anders durch den Raum gehen) und beobachte, wie die Welt reagiert. Im Traum führt das oft zum Klarwerden.', 3 ),
			'c24' => $T( 'achtsam', 'Gegenwartsmeditation in zehn Schritten', 'Einmal am Tag 10 bis 15 Minuten: nacheinander Sehen, Hören, Fühlen, Schmecken, Riechen, Atem, Gefühle, Gedanken, das Ich und das Bewusstsein selbst bemerken. Du merkst, dass du Erleben hast, ohne es zu sein.', 7 ),
			'c25' => $T( 'achtsam', 'Wochenübung Zielereignisse', 'Sieben Tage lang wählst du jeden Tag drei Alltagsereignisse (zum Beispiel „das nächste Mal, wenn ich eine Tür öffne“) und prüfst bei jedem den Traumzustand. Am Abend zählst du die Treffer.', 7 ),
			'c26' => $T( 'achtsam', 'Drei Zufallshandlungen', 'Tag 1 eine, Tag 2 zwei, Tag 3 alle drei: hundertmal „Ich träume“ schreiben, einen Raum zehnmal umrunden, die Schuhe fünfmal öffnen und binden. Vergisst du eine, beginnst du von vorn. Das trainiert, dich später an eine Absicht zu erinnern.', 3 ),
			'c_a' => $A( 'check', 'Auswertung: Deine 2 besten Reality Checks' ),
			'c_p' => $P( 'check', 'Meilenstein Kapitel 3: Reality Checks', 'Du hast mindestens 2 Reality Checks über mindestens 2 Tage ausprobiert, bei denen du im Schnitt wirklich wach warst (3 oder mehr von 5).' ),
		) ),
		'kapitel4' => array( 'titel' => 'Kapitel 4: Absicht, Auslöser und Vorbereitung des Geistes', 'ziel' => 'Dafür sorgen, dass die Frage „Träume ich?“ im Traum von selbst auftaucht, und deinen Geist durch Absicht, Konzentration und Entspannung vorbereiten.', 'items' => array(
			'l4_1' => $L( '4.1 Prospektives Gedächtnis und Traumzeichen', 'Klarträumen ist Erinnern an eine Absicht: Auslöser, Traumzeichen aus deinem Protokoll und Sätze beim Einschlafen.' ),
			'l4_2' => $L( '4.2 Erwartung und Gewissheit', 'Der Traum folgt deiner Erwartung: wie sich Gewissheit anfühlt, warum Einstellung vor Technik kommt und was dich trägt.' ),
			'l4_3' => $L( '4.3 Absicht und Suggestion richtig formulieren', 'Wünsche als Gegenwart und positiv formulieren, allgemeine Formeln, Zeitpunkt und die Sätze A, B und C.' ),
			'l4_4' => $L( '4.4 Auslöser im Alltag', 'Feste Auslöser, Traumzeichen, Ungewöhnliches, die Farbe des Tages, dein Name, das Déjà-vu, Türen, Handy, Wasser, Warten und Tagesszenen als Traum.' ),
			'l4_5' => $L( '4.5 Der Weg der Entschlusskraft', 'Tagsüber „alles ist von der Art der Träume“, nachts der feste Entschluss.' ),
			'l4_6' => $L( '4.6 Die Reflexions-Absichts-Technik', 'Prüfen im Alltag und das Klarwerden vorstellen: vier Schritte und deine Traumhandlung.' ),
			'l4_7' => $L( '4.7 Konzentration, Visualisierung und Wille', 'Kerzenflamme, Nachbild und Willenstraining als Grundlage für starke Absichten.' ),
			'l4_8' => $L( '4.8 Entspannung und ruhiger Geist', 'Muskelentspannung, Reise durch 61 Körperpunkte, Gedanken auf Wolken, Atmung und Körperliebe.' ),
			'l4_9' => $L( '4.9 Das Abendritual und die Rückwärts-Tagesschau', 'Ein ruhiger Abend, die Tagesschau rückwärts und ein Lichtsymbol im Schlafzimmer.' ),
			'l4_10' => $L( '4.10 Träume gezielt bestellen', 'Satz-, Bild- und Szenen-Methode, Thema ohne Druck und Dankbarkeit am Morgen.' ),
			't1' => $T( 'trigger', 'Feste Auslöser', 'Wähle 3 feste Auslöser, die es oft gibt (zum Beispiel Türen, Wasser, das Handy) und mache bei jedem einen Check. Worauf achten: jedes Mal kurz anhalten, nicht im Vorbeigehen.', 3 ),
			't2' => $T( 'trigger', 'Dein Traumzeichen als Auslöser', 'Nimm dein häufigstes Traumzeichen und mache im Alltag bei allem, was ihm ähnelt, einen Check. Abends: „Wenn ich das nächste Mal [Traumzeichen] sehe, erkenne ich, dass ich träume.“', 3 ),
			't3' => $T( 'trigger', 'Ungewöhnliches als Signal', 'Jedes Mal, wenn etwas überraschend, seltsam, peinlich oder intensiv ist (auch ein starkes Gefühl), sofort ein Check. Im Traum sind genau diese Momente die Chance.', 3 ),
			't4' => $T( 'trigger', 'Satz A vor dem Einschlafen', 'Satz A: „Heute Nacht erkenne ich, dass ich träume.“ Langsam, mit Gefühl, bis zum Einschlafen. Du testest drei Sätze, je 3 Nächte, und vergleichst.', 3 ),
			't5' => $T( 'trigger', 'Satz B vor dem Einschlafen', 'Satz B, an ein Bild gebunden: „Das nächste Mal, wenn ich [mein Traumzeichen] sehe, weiß ich, dass ich träume.“ Dabei die Szene vor dir sehen, in der du klar wirst.', 3 ),
			't6' => $T( 'trigger', 'Satz C, dein eigener', 'Ein eigener Satz, den du mit Luna findest, der sich für dich stimmig anfühlt (zum Beispiel aus dem, was dir wichtig ist: ein Wert, eine Stärke, ein Bild, das dich trägt, oder ein Satz, den du schon lange magst). Je persönlicher und gefühlter, desto besser.', 3 ),
			't7' => $T( 'trigger', 'Tagesszenen als Traum umdeuten', 'Abends 3 Szenen des Tages nehmen und dir vorstellen, sie wären ein Traum gewesen: Wo hättest du es merken können? Dann dir vorstellen, wie du in genau dieser Szene klar wirst. Eine Variante der Reflexionstechnik nach Tholey.', 3 ),
			't8' => $T( 'trigger', 'Farbe des Tages', 'Morgens eine Farbe wählen (zum Beispiel Rot). Jedes Mal, wenn du sie siehst: Check. Trainiert prospektives Gedächtnis mit einem Auslöser, den du nicht planen kannst. Am nächsten Tag eine neue Farbe.', 3 ),
			't9' => $T( 'trigger', 'Türen als Auslöser', 'Jedes Mal, wenn du durch eine Tür gehst, fragst du dich: Träume ich gerade? Türen sind im Traum ein beliebter Szenenwechsel, deshalb passt dieser Anker so gut.', 3 ),
			't10' => $T( 'trigger', 'Handy entsperren', 'Jedes Mal, wenn du dein Handy entsperrst, stellst du die Frage und siehst dir den Bildschirm genau an. Du machst es ohnehin oft am Tag, so wird die Frage zur Gewohnheit.', 3 ),
			't11' => $T( 'trigger', 'Wasser trinken', 'Jeder Schluck Wasser wird zum Moment der Frage: Träume ich? Spüre dabei bewusst, wie sich das Wasser anfühlt.', 3 ),
			't12' => $T( 'trigger', 'Warten als Signal', 'An der Ampel, an der Kasse oder im Aufzug wartest du nicht, sondern prüfst, ob du träumst. So nutzt du Zeit, die sonst ungenutzt bleibt.', 3 ),
			't13' => $T( 'trigger', 'Dein Name als Auslöser', 'Immer wenn du deinen Namen hörst oder liest, hältst du kurz an und fragst: Träume ich? Im Traum taucht dein Name oft an unerwarteter Stelle auf.', 3 ),
			'k4a' => $T( 'trigger', 'Alles ist von der Art der Träume', 'Mehrmals am Tag kurz innehalten, dich umsehen und denken: Alles, was ich erlebe, ist von der Art der Träume. Abends fasst du den festen Entschluss, es im Traum zu erkennen. Ohne Zeitaufwand, ruhig und ohne Druck.', 7 ),
			'k4b' => $T( 'trigger', 'Reflexions-Absichts-Technik', 'An 2 bis 3 Anlässen am Tag: anhalten, wirklich prüfen, dir vorstellen „wenn ich träumen würde“, wie du das Zeichen bemerkst und klar wirst, und deine Traumhandlung kurz vor dir sehen. Alle vier Schritte jedes Mal.', 7 ),
			'k4c' => $T( 'achtsam', 'Die Kerzenflamme', 'Du schaust auf eine Kerzenflamme und hältst nur sie im Geist. Beginne mit etwa 5 Minuten und steigere dich auf 15 bis 20. Wenn die Augen anstrengen, schließe sie und stelle dir die Flamme vor. Entspannt bleiben, bei Abschweifen freundlich zurückkehren.', 7 ),
			'k4d' => $T( 'achtsam', 'Nachbild und Gegenstand', 'Du siehst einen einfachen Gegenstand genau an, schließt die Augen und beobachtest das Nachbild, öffnest die Augen und wiederholst. Dann stellst du den Gegenstand vor dir im Raum und in dir vor und drehst ihn innerlich.', 7 ),
			'k4e' => $T( 'achtsam', 'Willenstraining', 'Eine kleine, selbst gewählte Aufgabe täglich, nach einigen Tagen zwei, dann drei. Fällt eine aus, beginnst du von vorn. Fang bewusst klein an, damit du Erfolg hast.', 7 ),
			'k4f' => $T( 'achtsam', 'Muskelentspannung nach Jacobson', 'Jede Muskelgruppe 5 bis 10 Sekunden anspannen, loslassen, noch einmal, dann 20 bis 30 Sekunden Pause mit einem tiefen Bauchatemzug. Von Hand und Arm über Stirn, Kiefer, Nacken, Rumpf bis zu den Füßen. Am Ende alles loslassen.', 7 ),
			'k4g' => $T( 'achtsam', 'Die Reise durch 61 Punkte', 'Mit der Aufmerksamkeit nacheinander durch 61 Körperpunkte, erst die ersten 31, später alle. Bei jedem Punkt auf Wärme und Schwere warten. Verlierst du dich, kehrst du zum letzten Punkt zurück.', 7 ),
			'k4h' => $T( 'achtsam', 'Gedanken auf Wolken', 'Du stellst dir einen blauen Himmel vor. Jeden Gedanken legst du auf eine weiße Wolke und lässt ihn ziehen. 5 bis 10 Minuten. Variante: jeden Gedanken einmal wie ein Echo wiederholen, ohne ihn zu bewerten, und beobachten.', 3 ),
			'k4i' => $T( 'achtsam', 'Topfförmiges Atmen und Körperliebe', 'Hände auf den Bauch, langsam und tief atmen, der Bauch weitet sich wie ein Topf, der von unten gefüllt wird. Danach eine kleine Selbstmassage von Füßen, Händen oder Schultern und ein Dank an deinen Körper.', 3 ),
			'k4j' => $T( 'achtsam', 'Die Rückwärts-Tagesschau', 'Abends aufrecht sitzen, entspannen und den Tag rückwärts durchgehen wie einen Film, bis zum Aufwachen und, wenn du magst, zum Traum der vorigen Nacht. Du bleibst Beobachter, ohne Urteil.', 7 ),
			'k4k' => $T( 'achtsam', 'Das Lichtsymbol im Schlafzimmer', 'Du stellst oder hängst ein kleines Symbol, zum Beispiel ein sanftes Licht, so auf, dass du es beim Einschlafen und Aufwachen siehst, und verbindest es mit deiner Absicht und deinem Satz.', 7 ),
			'k4l' => $T( 'trigger', 'Einen Traum bestellen', 'Wähle ein einfaches Thema ohne Gefühlsdruck und gib es deinem Traum mit: als Satz, als Bild oder als kleine Szene. Prüfe den Satz (Gegenwart, positiv, eindeutige Worte). Morgens danken und aufschreiben, wie das Thema vorkam.', 3 ),
			'ab1' => $T( 'achtsam', 'Der Abend ohne Bildschirm', 'Du lässt eine Stunde vor dem Schlaf Handy und Fernseher weg. Aus unserer Erfahrung kommen die Träume dann klarer und lebendiger.', 3 ),
			'ab2' => $T( 'achtsam', 'Der Raum zum Schlafen', 'Du machst dein Zimmer dunkel, kühl und ruhig und legst nichts Unruhiges in Sichtweite. Der Raum soll sagen: Hier darf ich träumen.', 3 ),
			'ab3' => $T( 'achtsam', 'Der letzte Gedanke', 'Du wählst bewusst einen Gedanken, mit dem du einschläfst, am besten dein Traumzeichen. Er ist die erste Spur, wenn der Traum beginnt.', 3 ),
			'ab4' => $T( 'achtsam', 'Die gleiche Zeit', 'Du gehst eine Woche lang zur gleichen Zeit ins Bett. Der Körper findet seinen Rhythmus und die Traumphasen werden verlässlicher.', 7 ),
			't_a' => $A( 'trigger', 'Auswertung: Deine besten Auslöser und dein Satz' ),
			't_p' => $P( 'trigger', 'Meilenstein Kapitel 4: Auslöser', 'Du hast mindestens 3 Auslöser-Übungen gemacht und einen eigenen Satz festgehalten.' ),
		) ),
		'kapitel5' => array( 'titel' => 'Kapitel 5: Einschlaf-Techniken', 'ziel' => 'Jede Technik einige Nächte testen und deine wirksamste finden.', 'items' => array(
			'l5_1' => $L( '5.1 Techniken im Überblick', 'Zwei Wege zum Klartraum (DILD und WILD), Klarheit gewinnen und bewahren, warum die zweite Nachthälfte zählt, wie du die Nächte planst und deine Techniken auswählst.' ),
			'l5_2' => $L( '5.2 Der Nachtplan: Frühwecker und Wach-zurück-ins-Bett', 'Sieben Stunden als Basis, Wach-zurück-ins-Bett, deine eigene Weckzeit finden, der Frühwecker, Aufwachen nach drei Stunden, Mittagsschlaf, sanftes Wecken und der Schlaf unserer Vorfahren.' ),
			'l5_3' => $L( '5.3 MILD', 'Die Absicht kurz vor dem Einschlafen: Ablauf in drei Schritten, Wiedereinstieg in den Traum, schnell einschlafen und einen Traum mit Szene bestellen.' ),
			'l5_4' => $L( '5.4 Hypnagoge Bilder beobachten', 'Lichtblitze, Muster und Szenen beim Einschlafen, Alpha, Theta und Fokus 12, passiv hineinsinken, die Boden-Technik, das Standbild und die Begegnung mit deinem alternativen Selbst.' ),
			'l5_5' => $L( '5.5 Sinne, Orte, Zählen', 'Sinneszyklen, Sinnesrausch, geistiges Auge, Traumorte, Orte-Sprung, Zählen und Selbstgespräch.' ),
			'l5_6' => $L( '5.6 Körpertechniken', 'Schwere, Vibration und Lähmung ohne Angst nutzen, Einschlafbefehle über Augen und Atem, Zwei-, Ein- und Kein-Körper-Technik, Ich-Wolke, Herausdrehen, Szene vorstellen und die 61-Punkte-Reise.' ),
			'l5_7' => $L( '5.7 Hilfsmittel und Partner', 'Binaurale Beats, isochrone Töne und die Klarheits-Nachtspur, Programme und stille Botschaften, die Brille mit Lichtsignalen, sanftes Wecken durch den Partner, Finger-Technik, Wach-Haltung und Schlafseite.' ),
			'l5_8' => $L( '5.8 Fehlersuche', 'Zu viel Druck, Schlafmangel, schlechte Nächte, zu wenig Erinnerung, eine Technik, die nicht passt, das Protokoll prüfen und dein nächster Nachtplan.' ),
			'k0e' => $T( 'technik', 'Einschlaf-Labor: schnell wieder einschlafen', 'Nach dem Wach-zurück-ins-Bett musst du schnell wieder einschlafen, sonst bringt die beste Technik nichts (in einer großen Studie von Aspy und Kollegen 2017 klappte es bei denen, die innerhalb von fünf Minuten wieder einschliefen, in fast der Hälfte der Versuche). Im Einschlaf-Labor unter Training übst du drei Wege: kognitives Mischen, Körperreise und ruhiges Atmen. Teste jeden an mindestens zwei Abenden und trage ein, wie lange du gebraucht hast. Das Labor zeigt dir, welcher Weg bei dir am schnellsten wirkt. Du kannst damit schon jetzt starten, es läuft nebenher. Viele schlafen mit dem leisen Klarheits-Klang (Binaural Beat, Kopfhörer) schneller ein, probiere ihn unter Training → Binaurale Beats als vierten Weg aus.', 6 ),
			'k0s' => $T( 'technik', 'Klarheits-Nachtspur: ein Klang als Anker', 'Du verbindest einen eigenen, kurzen Signalton (ein sanftes Glockenspiel, kein Beat) tagsüber mit dem Gefühl „Ich bin klar und wach“ und spielst ihn nachts im zweiten Fenster leise ab. So erinnert er dein Gehirn im Schlaf an dieses Gefühl. In einer Laborstudie von Carr und Kollegen 2023 gab es mit diesem Prinzip dreimal so viele Klarträume. So geht es: 1. Tagsüber 5 Minuten hören und das Gefühl halten. 2. Nachts beim Wach-zurück-ins-Bett leise starten, er erklingt etwa einmal pro Minute und schaltet sich nach 20 Minuten selbst ab. 3. Abends eintragen, dass du ihn diese Nacht nutzt. Du findest sie unter Training → Klarheits-Nachtspur. Sie läuft ab sofort neben allen anderen Übungen, egal in welchem Kapitel du bist.', 7 ),
			'k0b' => $T( 'technik', 'Binaurale Beats: vor dem Schlafen und zum Einschlafen', 'Binaurale Beats sind zwei leicht verschiedene Töne links und rechts, die dein Gehirn zu einem Rhythmus verbindet. Du brauchst Stereo-Kopfhörer. Höre vor dem Schlafen 15 bis 20 Minuten oder schlafe damit ein, nachts auf Wiederholung ganz leise. Unter Training → Binaurale Beats findest du zwei Klänge in voller Länge (einen binauralen Beat und die Klartraum-Frequenz). Teste beide und bleib bei dem, der dir besser tut. Auch diese Übung läuft ab sofort nebenher.', 7 ),
			'k1' => $T( 'technik', 'MILD', 'Beim Einschlafen (oder nach nächtlichem Aufwachen): den letzten Traum innerlich nachspielen, an einer seltsamen Stelle erkennen „Ich träume“, und den Satz sagen: „Beim nächsten Traum erkenne ich, dass ich träume.“ Mit Gefühl wiederholen, bis du einschläfst.', 4 ),
			'k2' => $T( 'technik', 'Wach-zurück-ins-Bett mit MILD', 'Wecker auf etwa 5 bis 6 Stunden, 15 bis 30 Minuten wach bleiben (lesen über Klarträume, Traumtagebuch), dann mit MILD wieder einschlafen. Worauf achten: wach genug werden, aber nicht so wach, dass du nicht mehr einschläfst.', 4 ),
			'k3' => $T( 'technik', 'SSILD (Sinneszyklen)', 'Nach dem Wach-zurück-ins-Bett: Aufmerksamkeit im Wechsel je einige Sekunden auf Sehen (dunkle Lider), Hören (Geräusche, Rauschen), Fühlen (Körper, Gewicht). 4 bis 6 schnelle Runden, dann einige langsame, dann loslassen und einschlafen. Kaum Anstrengung, für viele die überraschend wirksamste Technik.', 4 ),
			'k4' => $T( 'technik', 'WILD über den hypnagogen Übergang', 'Nach Wach-zurück-ins-Bett: Körper völlig ruhig, Geist wach. Hypnagoge Bilder, Geräusche, Vibrationen nur beobachten, nicht festhalten. Wenn eine Szene stabil und farbig wird, sanft hineingehen. Manche Menschen haben von Natur aus viele hypnagoge Bilder, andere kaum: beides ist normal und lässt sich üben. Kommt bei dir wenig, bleib bei Körperruhe und Atem. Ist dir das noch zu schwer, nimm zuerst MILD oder SSILD.', 4 ),
			'k5' => $T( 'technik', 'FILD (Finger-Technik)', 'Nach kurzem nächtlichem Aufwachen, schon sehr müde: Zeige- und Mittelfinger ganz leicht abwechselnd bewegen, als würdest du Klavier spielen, fast ohne Bewegung. 20 bis 30 Sekunden, dann einen Reality Check (Nase zuhalten). Oft bist du dann schon im Traum.', 4 ),
			'k6' => $T( 'technik', 'DEILD (Kette)', 'Beim Aufwachen aus einem Traum: sofort bewegungslos bleiben, Augen zu, und dich zurück in die gerade verlassene Szene fallen lassen. Gelingt das, bist du klar, weil du weißt, dass du gerade wieder einschläfst.', 4 ),
			'k7' => $T( 'technik', 'Zählen in den Traum', 'Nach Wach-zurück-ins-Bett beim Einschlafen zählen: „1, ich träume. 2, ich träume. 3, ich träume …“ Wenn du merkst, dass du dich verzählst oder die Worte seltsam werden, bist du an der Schwelle: Check machen.', 4 ),
			'k8' => $T( 'technik', 'Traumtür visualisieren', 'Beim Wiedereinschlafen eine Tür vor dir sehen, mit allen Sinnen (Holz, Klinke, Kälte). Mit dem Wissen „Hinter der Tür ist ein Traum“ öffnen und hindurchgehen. Verbindet Visualisierung mit klarer Absicht.', 4 ),
			'k9' => $T( 'technik', 'Mittagsschlaf-Versuch', 'Tagsüber 20 bis 90 Minuten hinlegen, besonders nach einer kurzen Nacht. Im Mittagsschlaf kommt REM-Schlaf oft schnell. Mit WILD oder MILD einschlafen.', 4 ),
			'k10' => $T( 'technik', 'Wach-Haltung', 'Beim Wach-zurück-ins-Bett einen Unterarm aufgestellt lassen oder eine leicht unübliche Haltung einnehmen. Der Körper schläft ein, ein Teil der Aufmerksamkeit bleibt wach, und das Wegsacken des Arms wird zum Signal. Wenig bekannt, gut für Menschen, die sonst zu schnell wegdämmern.', 4 ),
			'k11' => $T( 'technik', 'Fingerzählen beim Einschlafen', 'Du zählst beim Einschlafen langsam an den Fingern ab und hältst dabei die Absicht: Ich werde bemerken, dass ich träume. Die Finger geben dem Geist etwas Einfaches zum Festhalten.', 4 ),
			'k12' => $T( 'technik', 'Der Traumort vor dem inneren Auge', 'Du stellst dir vor dem Einschlafen einen Ort so genau vor, dass du ihn riechen und hören kannst, und lässt dich in ihn hineinfallen. Aus unserer Erfahrung tragen vertraute Orte besonders gut in den Traum.', 4 ),
			'k13' => $T( 'technik', 'Nach drei Stunden aufwachen', 'Du stellst den Wecker auf drei Stunden nach dem Einschlafen, bleibst kurz wach und legst dich mit klarer Absicht wieder hin. So triffst du das erste Traumfenster mit wachem Bewusstsein.', 4 ),
			'k14' => $T( 'technik', 'Atem zählen bis zum Übergang', 'Du zählst beim Ausatmen von eins bis zehn und beginnst wieder von vorn. Sobald das Zählen sich auflöst und Bilder kommen, bist du an der Schwelle.', 4 ),
			'k15' => $T( 'technik', 'Die Stimme mitlaufen lassen', 'Du sprichst innerlich einen kurzen Satz wie ein Mantra, bis der Körper schwer wird. Wenn der Satz leiser wird, übernimmt der Traum.', 4 ),
			'k5a' => $T( 'technik', 'Wecker zwei Stunden früher', 'Du stellst den Wecker zwei bis drei Stunden früher als sonst. Wenn er klingelt, bleibst du eine halbe Stunde wach und legst Ort, Thema und Handlung fest. Danach schläfst du mindestens zwei Stunden wieder ein.', 4 ),
			'k5b' => $T( 'technik', 'Traum bestellen mit Szene', 'Beim Wiedereinschlafen nimmst du dir mit MILD vor, im Traum klar zu werden, und siehst dich dann in einer kleinen Szene, die du erleben willst: ein Ort, eine Handlung. Die Szene gibt der Absicht ein Ziel.', 4 ),
			'k5c' => $T( 'technik', 'Hypnagoge Bilder beobachten', 'Nach Wach-zurück-ins-Bett liegst du ruhig und schaust auf Lichtblitze, Muster, Gegenstände und Szenen hinter den Lidern wie ein Beobachter. Du hältst nichts fest. Wenn eine Szene stabil wird, lässt du dich sanft hineinziehen. Notiere am Morgen, wie weit du gekommen bist.', 4 ),
			'k5d' => $T( 'technik', 'Fernsehabend', 'Eine Stunde vor dem Zubettgehen lässt du eine surreale Sendung leise laufen, schließt die Augen und folgst der Tonspur. Aus den Bildern im Kopf werden Szenen. Ab dem zweiten Tag führst du sie bewusst weiter, später ohne Fernseher.', 4 ),
			'k5e' => $T( 'technik', 'Sinnesrausch', 'Tagsüber erlebst du einen Sinn so intensiv wie möglich, zum Beispiel den Geschmack von Eis. Beim Einschlafen erwartest du diese Intensität im Traum.', 4 ),
			'k5f' => $T( 'technik', 'Geistiges Auge', 'Mit geschlossenen Augen siehst du dein Zimmer vor dem inneren Auge und hältst das Bild, bis es klar ist. Dann lässt du dich weiter in den Schlaf gleiten.', 4 ),
			'k5g' => $T( 'technik', 'Orte-Sprung', 'Beim Einschlafen stellst du dir für wenige Sekunden einen Ort vor, auch einen, an dem du nie warst, und springst zum nächsten. So bleibt der Geist beweglich.', 4 ),
			'k5h' => $T( 'technik', 'Selbstgespräch beim Einschlafen', 'Du sprichst innerlich weiter, bis der Mund nicht mehr will, und dann im Kopf. Der Satz: Ich bemerke, dass ich träume. Wenn die Worte leiser werden, übernimmt der Traum.', 4 ),
			'k5i' => $T( 'technik', 'Zwei-Körper-Technik', 'Nach einem Aufwachen liegst du ruhig auf dem Rücken oder der rechten Seite und führst die Aufmerksamkeit durch den Körper. Sobald Schwere und Vibration da sind, lässt du einen leichten Traumkörper herausrollen oder aufstehen. Bleib dabei ruhig.', 4 ),
			'k5j' => $T( 'technik', 'Ein-Körper-Technik', 'Du bleibst im Körper, spürst ihn in der Lähmung als Traumkörper und bewegst ihn in das Bild hinein, das vor dir steht.', 4 ),
			'k5k' => $T( 'technik', 'Kein-Körper-Technik', 'Du denkst, dass du den Körper nicht mehr spüren wirst, und schwebst als Punkt des Bewusstseins durch den Traum. Mit der Bildbeobachtung kannst du in eine Traumfigur eintreten.', 4 ),
			'k5l' => $T( 'technik', 'Ich-Wolke', 'Du liest, bis die Augen zufallen, löschst das Licht und lässt die Körpergrenzen verschwimmen, bis du eine Wolke bist und dich frei bewegen kannst.', 4 ),
			'k5m' => $T( 'technik', 'Partner-Wecken', 'Ein Partner weckt dich nach verabredeter Zeit leise mit einer leichten Berührung. Du erinnerst dich sofort an den Traum und führst ihn weiter.', 4 ),
			'k5n' => $T( 'technik', 'Schlafseiten-Experiment', 'Du protokollierst einige Wochen, auf welcher Seite du eingeschlafen bist und welches Nasenloch offener war, und siehst nach, wann Klarträume kamen. So findest du dein eigenes Muster.', 4 ),
			'k_a' => $A( 'technik', 'Auswertung: Deine wirksamste Technik' ),
			'k_p' => $P( 'technik', 'Meilenstein Kapitel 5: Techniken', 'Du hast mindestens 3 Techniken getestet (nicht übersprungen).' ),
		) ),
		'kapitel6' => array( 'titel' => 'Kapitel 6: Dein Protokoll', 'ziel' => 'Alles, was bei dir wirkt, zu einem festen Ablauf verbinden und einen Monat lang anwenden.', 'items' => array(
			'l6_1' => $L( '6.1 Dein Klartraum-Protokoll', 'Warum ein fester Ablauf wirkt, die Bausteine deines Protokolls, Wenn-dann-Pläne und wie du bei einem Durchhänger dranbleibst.' ),
			'l6_2' => $L( '6.2 Das 30-Tage-Programm als Vorlage', 'Vier Wochen mit deinem Protokoll: Ablauf, eine Sache ändern, verdichten, fester Ablauf, und wie du die Vorlage an dein Leben anpasst.' ),
			'l6_3' => $L( '6.3 Dein eigenes Trainingsprogramm', 'Warum es kein Programm für alle gibt, deine Ausgangslage, Techniken sinnvoll kombinieren und dein Programm auf einer Seite.' ),
			'l6_4' => $L( '6.4 Zahlen und Rückschau', 'Die Wochenzahl, Schlaf-Tracker, Traumzeichen, Traumanalyse und Gefühl der Woche, Träume im Gespräch und wie du deine Kurve liest.' ),
			'l6_5' => $L( '6.5 Dein Lebensstil als Klarträumer', 'Genug und regelmäßig schlafen, Koffein, Alkohol und Bildschirme, Meditation und Achtsamkeit, Bewegung und Neugier statt Druck.' ),
			'p2' => $T( 'technik', 'Woche 1: Dein Ablauf', 'Wende dein Protokoll in 2 bis 3 Nächten dieser Woche an, an den anderen Abenden nur Erinnerung und Absicht. Ändere noch nichts. Am Ende der Woche: Wochenrückblick mit Luna (unter Erkenntnisse).', 7 ),
			'p3' => $T( 'technik', 'Woche 2: Eine Sache ändern', 'Wähle genau eine Stellschraube (Weckerzeit, Technik, Satz oder Dauer des Wachfensters) und ändere nur diese. Alles andere bleibt gleich, damit du siehst, was wirkt. 2 bis 3 Nächte.', 7 ),
			'p4' => $T( 'technik', 'Woche 3: Verdichten', 'Behalte, was Nächte mit hypnagogen Bildern, „fast klar“ oder Klarheit gebracht hat, und lass weg, was nichts bewirkt. 2 bis 3 Nächte, vor freien Morgen.', 7 ),
			'p5' => $T( 'technik', 'Woche 4: Dein fester Ablauf', 'Dein verdichtetes Protokoll als Routine: feste Abende pro Woche, fester Mini-Ablauf an den anderen Tagen. So bleibst du dran, auch wenn es mal nicht klappt.', 7 ),
			'p6' => $T( 'erinnerung', 'Die Wochenzahl', 'Du zählst am Ende jeder Woche, wie viele Träume du erinnert hast, und trägst die Zahl ein. Deine eigene Kurve zeigt dir, dass es wächst.', 7 ),
			'p7' => $T( 'trigger', 'Das Traumzeichen der Woche', 'Du suchst am Wochenende das Bild oder Thema, das in mehreren Träumen vorkam, und gibst ihm einen Namen. Es wird später zu deinem persönlichen Anker.', 7 ),
			'p8' => $T( 'erinnerung', 'Das Gefühl der Woche', 'Du notierst, welches Gefühl in deinen Träumen am häufigsten war. Oft verrät es dir, was dich im Wachleben beschäftigt.', 7 ),
			'p9' => $T( 'erinnerung', 'Träume im Gespräch', 'Du erzählst einem Menschen oder Luna einmal in der Woche einen Traum von vorn bis hinten. Erzählen macht ihn greifbar und bringt vergessene Teile zurück.', 7 ),
			'p_a' => $A( 'technik', 'Auswertung: Dein Protokoll nach vier Wochen' ),
			'p_p' => $P( 'technik', 'Meilenstein Kapitel 6: Dein Protokoll', 'Du hast dein Protokoll an mindestens 6 Nächten angewendet.' ),
		) ),
		'kapitel7' => array( 'titel' => 'Kapitel 7: Der erste Klartraum und Halten', 'ziel' => 'Zuerst deinen ersten Klartraum erreichen, dann länger klar bleiben und Klarträume bewusst nachbereiten.', 'items' => array(
			'l7_1' => $L( '7.1 Warum Klarträume enden', 'Die zwei Enden eines Klartraums, Klarheit als mehr als ein Schalter, was im Gehirn geschieht, dein erstes Ziel und dein Nachtplan bis zum ersten Klartraum.' ),
			'l7_2' => $L( '7.2 Die ersten Sekunden', 'Ruhig bleiben, den luziden Moment nutzen, beobachten statt eingreifen und dein Ablauf für die ersten Sekunden.' ),
			'l7_3' => $L( '7.3 Stabilisieren: Hände, Boden, Drehen', 'Hände reiben und ansehen, Boden und Gegenstände fühlen, Atem und Fußsohlen, die Drehtechnik, die fremde Hand und deine Liste vor dem Einschlafen.' ),
			'l7_4' => $L( '7.4 Sprache im Traum', '„Das ist ein Traum!“ und „Klarheit jetzt!“, was Schlaflabore über Sprechen und Rechnen im Traum zeigen, Gespräche mit Traumfiguren und die Absicht laut sagen.' ),
			'l7_5' => $L( '7.5 Wenn der Traum verblasst oder kippt', 'Die Zeichen des Verblassens, Bewegung statt Starren, wenn die Klarheit verloren geht, und der Weg zurück in den Traum.' ),
			'l7_6' => $L( '7.6 Aufwachen mit Absicht und falsche Erwachen', 'Wann und wie du einen Klartraum selbst beendest, das falsche Erwachen und die Tarnung des Ego, das allmorgendliche falsche Erwachen, Ketten von Erwachen und die drei Traumschichten.' ),
			'l7_7' => $L( '7.7 Mehrere Klarträume in einer Nacht', 'Die zweite Nachthälfte, schnell zurück in den REM-Schlaf, Alan Worsley, Klarträume aneinanderreihen und der Plan für viele Klarträume in einer Nacht.' ),
			'l7_8' => $L( '7.8 Nachbereitung und Traumenergie', 'Den Klartraum sofort aufschreiben, den Auslöser finden, die Botschaft in einem Satz, dankbar zurückkommen und deine Aufladung mit Traumenergie aus der Natur.' ),
			'l7_9' => $L( '7.9 Tipps und Tricks für den nächsten Klartraum', 'Die fünf Tipps aus unserem Workshop, die Vorbereitung am Abend, dein Ablauf im Klartraum, die Technik-Schleife und dein Meilenstein.' ),
			'h0a' => $T( 'probe', 'Probelauf im Wachzustand', 'Schließe die Augen und spiele durch, wie du im Traum klar wirst: Du erkennst das Traumzeichen, sagst „Ich träume“, reibst die Hände, spürst den Boden, drehst dich langsam und sagst „Klarheit jetzt“. 5 Minuten, mit allen Sinnen. Was du im Kopf geübt hast, fällt dir im Traum leichter ein.', 3 ),
			'h5' => $T( 'probe', 'Den Traum anfassen', 'Du übst im Wachzustand, einen Gegenstand in der Vorstellung zu berühren und seine Oberfläche zu spüren. Im Klartraum stabilisiert genau das.', 3 ),
			'h6' => $T( 'achtsam', 'Langsam sehen', 'Du betrachtest tagsüber eine Minute lang ein einziges Detail, zum Beispiel ein Blatt, und nimmst jede Linie wahr. Das trainiert die Aufmerksamkeit, die du im Traum brauchst.', 3 ),
			'h7' => $T( 'achtsam', 'Das Gefühl der Ruhe rufen', 'Du erinnerst dich an einen Moment tiefer Ruhe und lässt ihn im Körper aufsteigen. Im Klartraum hilft dir dieses Gefühl, nicht aufgeregt aufzuwachen.', 3 ),
			'h8' => $T( 'probe', 'Die Absicht laut sagen', 'Du sprichst im Wachzustand einen kurzen Satz wie „Ich bleibe hier“ ein paar Mal laut aus. Aus unserer Erfahrung hilft derselbe Satz im Traum, das Bild festzuhalten.', 3 ),
			'h_p' => $P( 'halten', 'Meilenstein Kapitel 7: Dein erster Klartraum', 'Du hattest mindestens einen Klartraum (im Traumtagebuch als Klartraum eingetragen oder im Check-in angegeben).' ),
			'h1' => $T( 'halten', 'Hände reiben und Boden fühlen', 'Sobald du klar bist: Hände kräftig reiben und den Boden oder eine Wand anfassen. Berührung verankert dich im Traum. Du kannst alle vier Halten-Übungen gleichzeitig üben (parallel), sie gehören zusammen.', 4 ),
			'h2' => $T( 'halten', 'Drehen', 'Wenn der Traum blass wird oder du merkst, dass du aufwachst: Dich im Traum um die eigene Achse drehen und erwarten, in einer stabilen Szene anzukommen.', 4 ),
			'h3' => $T( 'halten', 'Klarheit jetzt', 'Laut im Traum sagen: „Klarheit jetzt!“ oder „Mehr Klarheit!“. Aus unserer Erfahrung nehmen Farben und Schärfe dann sofort zu.', 4 ),
			'h4' => $T( 'halten', 'Ruhige Freude', 'Die Aufregung bewusst in ruhige Freude verwandeln: einmal tief im Traum atmen, lächeln, langsamer werden. Dann erst dein Ziel angehen.', 4 ),
			'n1' => $T( 'erinnerung', 'Den Klartraum aufschreiben', 'Du schreibst jeden Klartraum sofort auf, mit Ort, Gefühl und dem Moment, in dem du es bemerkt hast. So lernst du, was bei dir funktioniert.', 3 ),
			'n2' => $T( 'trigger', 'Was hat es ausgelöst?', 'Du suchst nach dem Zeichen, das dich im Traum aufwachen ließ, und trägst es als Auslöser ein. Das macht den nächsten Klartraum wahrscheinlicher.', 3 ),
			'n3' => $T( 'achtsam', 'Dankbar zurückkommen', 'Du dankst dem Traum, bevor du aufstehst, und nimmst dir einen Moment Zeit, ihn zu spüren. Aus unserer Erfahrung bleibt der Traum dadurch länger lebendig.', 3 ),
			'n4' => $T( 'erinnerung', 'Die Botschaft in einem Satz', 'Du fasst zusammen, was dir der Traum zeigen wollte, in einem einzigen Satz. Dieser Satz gehört dir und kann dein tragender Satz werden.', 3 ),
			'h_a' => $A( 'halten', 'Auswertung: So hältst du deine Klarträume' ),
		) ),
		'kapitel8' => array( 'titel' => 'Kapitel 8: Anwenden', 'ziel' => 'Klarträume bewusst nutzen: erkunden, Traumfiguren begegnen, fragen, Albträume verwandeln, heilen, üben, kreativ sein, genießen und in die Außerkörpererfahrung wechseln.', 'items' => array(
			'l8_1' => $L( '8.1 Kontrolle, Fliegen und Erkunden', 'Wie viel Kontrolle du im Traum hast, Fliegen, Orte wechseln, die Gestalt wandeln, Psychokinese, Essen im Schlaraffenland und die Wiedervereinigung mit dem Inneren Selbst.' ),
			'l8_2' => $L( '8.2 Traumfiguren und Schatten', 'Wer die Traumfiguren sind, autonome Traumpersönlichkeiten, Golems und selbst erschaffene Figuren, This Man, dem Schatten begegnen, misstrauische Figuren und Traumwächter.' ),
			'l8_3' => $L( '8.3 Fragen an das Unterbewusstsein', 'Der Traum als Gesprächspartner, eine einzige klare Frage ohne Zweifel, Traumfiguren, Türen, Bücher und der Traumspiegel, Tiere und Traumlehrer und Antworten verstehen.' ),
			'l8_4' => $L( '8.4 Albträume verwandeln', 'Was Studien zu Klarträumen und Albträumen zeigen, der Albtraum als Traumzeichen, im Albtraum klar werden, fünf Wege der Verwandlung, Schlaflähmung und Albdruck und die Nachbereitung.' ),
			'l8_5' => $L( '8.5 Heilung und Wachstum', 'Der Klartraum als Ort der Heilung, Selbstheilung nach Tholey, Ängste und Süchte im Klartraum, Heilbilder, die Blaupause und Wachstum im Alltag.' ),
			'l8_6' => $L( '8.6 Üben, Sport und Auftreten', 'Warum Üben im Traum im Wachen wirkt, was Studien zeigen, Lampenfieber und Proben auf der Traumbühne und dein Übungsplan.' ),
			'l8_7' => $L( '8.7 Kreativität und Problemlösung', 'Warum der Traum kreativ ist, Mary Shelley und Frankenstein, die Methode Edison, kreative Orte im Klartraum und Ideen sichern.' ),
			'l8_8' => $L( '8.8 Wunsch, Abenteuer und Genuss', 'Freude als Weg, Abenteuer und Sinnlichkeit, Dream Snapping mit seinen vier Schritten und die Reise zum Voynich-Manuskript und deine Wunschliste.' ),
			'l8_9' => $L( '8.9 Klartraum, AKE und Astralreise', 'Drei verwandte Erfahrungen, ihre Unterschiede, vom Klartraum in den Astralkörper und die Übung Der Gang in den Traumkörper.' ),
			'a6' => $T( 'probe', 'Flug im Wachbild', 'Du stellst dir vor dem Einschlafen vor, wie du abhebst und über eine Landschaft gleitest. Wer es im Kopf kennt, tut sich im Traum leichter.', 3 ),
			'a9' => $T( 'probe', 'Orte aus Wachbildern bauen', 'Du baust dir im Kopf einen Raum, schmückst ihn aus und betrittst ihn. Dieser Raum wird später zu deinem Zuhause im Traum.', 3 ),
			'a7' => $T( 'probe', 'Der Traumfigur begegnen', 'Du stellst dir eine Figur vor, begrüßt sie und hörst, was sie dir sagt. Das übt die ruhige Begegnung für den echten Traum.', 3 ),
			'a8' => $T( 'probe', 'Die Frage vorbereiten', 'Du schreibst eine Frage auf, die du im Klartraum stellen willst, und liest sie vor dem Einschlafen. So hast du sie parat, wenn es soweit ist.', 3 ),
			'a10' => $T( 'probe', 'Der Gang in den Traumkörper', 'Du stellst dir vor, wie du aus deinem Körper aufstehst und leicht wirst. Eine ruhige Vorstufe für Klartraum und Astralreise.', 3 ),
			'a11' => $T( 'technik', 'Albtraum neu schreiben', 'Du wählst einen Albtraum, der wiederkehrt, und schreibst ihn mit einem neuen Ausgang auf, der dir Kraft gibt. Jeden Abend gehst du die neue Fassung 10 Minuten im Kopf durch, mit Bildern, Geräuschen und Gefühlen. So bereitest du die Verwandlung vor, die du im Klartraum vollendest.', 7 ),
			'a12' => $T( 'probe', 'Üben im Wachbild', 'Du wählst eine Bewegung, ein Lied oder einen Auftritt, den du verbessern willst, und gehst ihn vor dem Einschlafen 5 Minuten im Kopf durch, langsam und genau. Dann nimmst du dir vor, ihn im nächsten Klartraum zu üben. Am Morgen notierst du, ob er im Traum vorkam.', 7 ),
			'a13' => $T( 'probe', 'Die Edison-Pause', 'Du nimmst eine Frage mit in eine kurze Ruhepause, hältst einen leichten Gegenstand locker in der Hand und lässt dich ins Dösen gleiten. Fällt er herunter, schreibst du sofort auf, was gerade da war: ein Bild, ein Wort, eine Idee. Die Schwelle zum Schlaf bringt oft überraschende Lösungen.', 5 ),
			'a14' => $T( 'trigger', 'Deine Wunschliste', 'Du schreibst drei Dinge auf, die du im Klartraum erleben willst, vom Fliegen bis zu einem Ort, den du schon immer sehen wolltest. Jeden Abend liest du die Liste und wählst eines davon für die Nacht. Im Klartraum erinnerst du dich daran und setzt es um.', 7 ),
			'a_a' => $A( 'probe', 'Auswertung: So nutzt du deine Klarträume' ),
			'a_p' => $P( 'probe', 'Meilenstein Kapitel 8: Anwenden', 'Du hast mindestens 2 Übungen dieses Kapitels abgeschlossen und in den letzten 30 Tagen mindestens einen Klartraum festgehalten.' ),
		) ),
		'kapitel9' => array( 'titel' => 'Kapitel 9: Besondere Wege', 'ziel' => 'Die tieferen Wege des Träumens kennenlernen: Stufen und Tore, Traumyoga, Parallelwelten, Traumebenen, Späher, Außerkörpererfahrung, Dissoziation, Traumenergie, PSI-Träume und Reisen durch Raum und Zeit.', 'items' => array(
			'l9_1' => $L( '9.1 Die fünf Stufen des Träumens', 'Die Stufen als Weg, der High-Level-Klartraum und die Oneironauten, Traumenergie, die drei Schichten der 3D-Matrix mit dem Irrgarten der Träume und die Übung Das Traumtagebuch der Klarheit.' ),
			'l9_2' => $L( '9.2 Toltekisches Träumen und der Montagepunkt', 'Die Überlieferung nach Castaneda, Montagepunkt und Fokusverlagerung, die Tore des Träumens und die Übungen Die Hände als Tor und Traum-Aufmerksamkeit halten.' ),
			'l9_3' => $L( '9.3 Traumyoga', 'Die Wurzeln des Traumyoga, die vier Grundübungen für den Tag, die Übung für die Nacht und der Wachtraum-Tag.' ),
			'l9_4' => $L( '9.4 Traumwelten sind Parallelwelten', 'Jede Nacht in die Superposition, das Super-Ich, Parallelwelten in der Physik, der Apfelbaum der Selbste, angeschlossen an ein alternatives Selbst, Realitäten durchspielen, der Drifter und das Andocken.' ),
			'l9_5' => $L( '9.5 Der innere Dialog als Tor', 'Was der innere Dialog ist, die Welt anhalten, die Portal-Atmung und aus der Stille in den Traum.' ),
			'l9_6' => $L( '9.6 Heil-, PSI- und DNA-Ebene', 'Die Pyramide der Traumebenen, die Heilebene mit deinen Selbstheilungskräften, die PSI-Ebene mit schlummernden Fähigkeiten, die DNA-Ebene und transpersonale Projektionen.' ),
			'l9_7' => $L( '9.7 Ferne Welten und benachbarte Realitäten', 'Die fernen Welten, Himmel und Höllen, Planeten, Energiewelten und höhere Existenzen und die Zugänge.' ),
			'l9_8' => $L( '9.8 Traumpersönlichkeiten und Späher', 'Fünf Arten von Traumcharakteren, Mentoren und der Test des Einfrierens, Traumwanderer, Alltagsselbst und Traumselbst, Traumlehrer und die interdimensionale Schule, Späher und der Leprechaun.' ),
			'l9_9' => $L( '9.9 Klartraum und außerkörperliche Erfahrung', 'Zwei Wege aus dem Alltag, Robert Monroe und Charles Tart, elf Unterschiede, die elektrische Realität, Schwingungen und Lösen und das AKE-Tagebuch.' ),
			'l9_15' => $L( '9.10 Die Zirbeldrüse', 'Die kleine Drüse in der Mitte des Gehirns, Verkalkung und Fluorid, Sitz der Seele und drittes Auge, DMT, das Bindeglied zum Träumen, was sie dämpft und stärkt und der Farbtest.' ),
			'l9_10' => $L( '9.11 Dissoziation und Warnung', 'Was Dissoziation bewirkt, Pierre Janet, ihre drei Arten, Träume als Tageszeitung, die Tarnung des Verstandes, die Warnung, das Labyrinth von Penumbra und sicher bleiben in fremden Welten.' ),
			'l9_11' => $L( '9.12 Energetische Nutzung', 'Aus Traumenergie wird psychische Kraft, die sechs Bereiche, Energie halten und dein Energieritual.' ),
			'l9_12' => $L( '9.13 Das Doppelfenster-Protokoll', 'Zwei Chancen in einer Nacht, der Ablauf, die 7er-Kombinationstechnik und die Übungen Doppelfenster-Nacht und Zwischen den Träumen.' ),
			'l9_13' => $L( '9.14 Präkognitive, telepathische und gemeinsame Träume', 'Träume, die die Zukunft zeigen, Dunne und Aberfan, sieben Arten von Déjà-vu, das Maimonides-Traumlabor, die Verbindung zwischen Nahestehenden und dein Traum-Experiment.' ),
			'l9_14' => $L( '9.15 Reisen durch Raum und Zeit', 'Fernwahrnehmung, Traumspionage und Remote Dreaming, der Aufzug als Zeitmaschine, Zeitreisen, Zeitschleifen und Zeitraffer, Wochen in einer Nacht, Teleportation und die Übung Der Wunschort.' ),
			'b14' => $T( 'erinnerung', 'Das Traumtagebuch der Klarheit', 'Du führst eine eigene Seite nur für Momente, in denen du im Traum etwas bemerkt hast. Auch kleine Zeichen zählen und werden mit der Zeit deutlicher.', 7 ),
			'b3' => $T( 'trigger', 'Die Hände als Tor', 'Tagsüber: Bei jeder Handbewegung die Hände 3 Sekunden ruhig ansehen und denken: „Im Traum werde ich diese Hände finden.“ Abends als Satz vor dem Einschlafen. Im Traum: Hände ansehen und dabei wach werden. Worauf achten: ruhig schauen, nicht starren.', 7 ),
			'b4' => $T( 'halten', 'Traum-Aufmerksamkeit halten', 'Tagsüber 1 Minute einen Gegenstand ruhig ansehen, 3 Sekunden wegschauen, wieder hinsehen, dann den Gegenstand wechseln. Im Klartraum genauso: Objekt ansehen, wegblicken, wieder hin, wechseln. So bleibt der Traum stabil, statt zu zerfallen.', 7 ),
			'b7' => $T( 'check', 'Wachtraum-Tag', 'Alle ein bis zwei Stunden 3 Atemzüge lang spüren: „Ich bin jetzt bewusst.“ Dann die Umgebung ansehen, als wäre sie ein Traum: Wie fühlt sich dieser Moment an? Das übt das Gefühl, das du im Traum brauchst.', 7 ),
			'b10' => $T( 'trigger', 'Frage an die Traumfigur', 'Wenn du im Traum klar bist oder jemanden triffst: Stelle eine einzige ruhige Frage („Wie kann ich jede Nacht bewusst träumen?“) und schreibe die Antwort sofort auf, auch wenn sie seltsam ist. Prüfe sie am Tag mit Luna.', 7 ),
			'b11' => $T( 'probe', 'Der Spiegel im Traumbild', 'Du übst, dir im Wachbild selbst im Spiegel zu begegnen und ruhig zu bleiben. Wer sich im Traum im Spiegel sieht, erschrickt weniger.', 7 ),
			'b9' => $T( 'technik', 'Doppelfenster-Nacht', 'Abend: 10 Minuten Rückblick rückwärts, dann den Satz mit Gewissheit sagen („Heute Nacht bin ich im Traum wach“) und zwei Wecker stellen, etwa 5 und 6,5 bis 7 Stunden nach dem Einschlafen. Erstes Fenster: kurz aufschreiben, 15 Minuten wach, Absicht erneuern. Zurück ins Bett: den Körper von den Füßen aufwärts durchgehen, dann das Gefühl für den Körper loslassen und die Aufmerksamkeit auf einen Anker legen (der Klang im Ohr oder der Atem). Hypnagoge Bilder nur beobachten. Wird eine Szene stabil, hineingehen und Hände reiben. Schläfst du einfach ein, nutze das zweite Fenster mit MILD. Morgens sofort: War ich irgendwann bewusst?', 7 ),
			'b12' => $T( 'technik', 'Zwischen den Träumen', 'Du behältst beim Aufwachen den Körper still und bleibst im Bild, statt dich zu bewegen. So findest du oft in den nächsten Traum zurück.', 7 ),
			'b13' => $T( 'trigger', 'Der Wunschort', 'Du wählst einen Ort, den du im Klartraum besuchen willst, und beschäftigst dich eine Woche lang mit ihm. Mit Absicht und Bildern kommt der Traum oft dorthin.', 7 ),
			'b15' => $T( 'achtsam', 'Die Welt anhalten', 'Einmal am Tag 10 Minuten: Du sitzt still, lässt die Gedanken kommen und gehen und lauschst auf die Stille dahinter, ohne mit dir selbst zu sprechen. Setzt der innere Dialog wieder ein, kehrst du sanft zum Lauschen zurück. Diese Stille ist das Tor zu den tieferen Wegen des Träumens.', 7 ),
			'b16' => $T( 'erinnerung', 'Das Tagebuch der Traumfiguren', 'Du sammelst eine Woche lang jede Traumfigur, die mehr als einmal auftaucht oder dich besonders berührt: wie sie aussieht, was sie tut und was sie dir sagt. So erkennst du Mentoren, Späher und Traumpersönlichkeiten, die dich begleiten.', 7 ),
			'b_a' => $A( 'technik', 'Auswertung: Deine besonderen Wege' ),
			'b_p' => $P( 'technik', 'Meilenstein Kapitel 9: Besondere Wege', 'Du hast mindestens 3 Übungen dieses Kapitels abgeschlossen und in den letzten 30 Tagen mindestens einen Klartraum festgehalten.' ),
		) ),
		'kapitel10' => array( 'titel' => 'Kapitel 10: Blick, Traumkörper und Bewusstsein', 'ziel' => 'Den Blick im Traum bewusst verändern, den Traumkörper und den Eintritt in Traumszenen beherrschen, den Weg des Kriegers gehen und die Illumination des Träumens erleben.', 'items' => array(
			'l10_1' => $L( '10.1 Wie wir im Traum sehen', 'Sehen ohne Augen, die Augen folgen dem Traum, alles besteht aus Licht und Mitte und Rand des Blicks.' ),
			'l10_2' => $L( '10.2 Der weiche Blick', 'Was der weiche Blick ist, Traumsimulation im Alltag, der weiche Blick im Traum und die Übung Der weiche Blick.' ),
			'l10_3' => $L( '10.3 Der magische Blick', 'Das magische Auge, durch die Dinge hindurchsehen, den magischen Blick im Alltag üben und Szenenwechsel.' ),
			'l10_4' => $L( '10.4 Panorama, Kugel und Tunnel', 'Der Panoramablick, der Kugelblick, die Sternennacht und der Tunnel.' ),
			'l10_5' => $L( '10.5 Der außerkörperliche Blick und der Ich-Punkt', 'Ich-Sicht und Beobachter-Sicht, die Experimente von Ehrsson und Blanke, Tholeys Ich-Punkt, der außerkörperliche Blick und die Übung Der wandernde Ich-Punkt.' ),
			'l10_6' => $L( '10.6 Mikro-, Röntgen- und Kamerablick, doppelter Blick', 'Der Mikroblick, der Röntgenblick, der Kamerablick und der doppelte Blick.' ),
			'l10_7' => $L( '10.7 Der erleuchtete Blick', 'Das klare Licht, wach im Tiefschlaf, Licht im Traum und den erleuchteten Blick üben.' ),
			'l10_8' => $L( '10.8 Eintritt in die Traumszenerie', 'Vom Bild zur Szene, der Traumkörper und seine Dynamik, in jeden Traum eintreten und die Übung Eintritt in die Szene.' ),
			'l10_9' => $L( '10.9 Der Weg des Kriegers', 'Der Krieger nach Castaneda, die kleinen Tyrannen, Angst und der Verbündete und die Übung Ein Tag als Krieger.' ),
			'l10_10' => $L( '10.10 Illumination des Träumens', 'Der Schleier fällt, was im Gehirn geschieht, Stufen der Illumination und dein weiterer Weg.' ),
			'v1' => $T( 'halten', 'Der weiche Blick', 'Dreimal am Tag 1 Minute ruhig auf einen Punkt in mittlerer Entfernung schauen, den Blick weich werden lassen und alles am Rand zugleich wahrnehmen. Zum Schluss denken: „Genau so schaue ich im Traum.“', 7 ),
			'v2' => $T( 'technik', 'Der wandernde Ich-Punkt', 'Ruhig sitzen oder liegen, den Ort hinter den Augen spüren, die Aufmerksamkeit einige Atemzüge in die Fußspitzen und dann in eine Zimmerecke verlegen und den Raum von dort sehen. Dann zurückkehren. Abends im Bett vor dem Einschlafen.', 7 ),
			'v3' => $T( 'technik', 'Eintritt in die Szene', 'Abends im Bett eine vertraute Szene als Bild vorstellen, eine Einzelheit wählen, die Hände hineinstrecken und etwas berühren, dann Geräusch, Temperatur und Geruch dazunehmen, bis du drin bist. Nach nächtlichem Erwachen kurz wiederholen.', 7 ),
			'v4' => $T( 'achtsam', 'Ein Tag als Krieger', 'Jeden Morgen ein Werkzeug des Kriegers wählen (nichts persönlich nehmen, eine Gewohnheit brechen, sich nicht rechtfertigen …), abends kurz zurückschauen und vor dem Einschlafen sagen: „Heute Nacht bleibe ich Herr der Lage.“', 7 ),
			'v5' => $T( 'halten', 'Der Panoramablick', 'Dreimal am Tag 1 Minute: Du schaust geradeaus, brichst jeden Gedanken nach dem ersten Wort ab und lässt den Blick weit werden, bis du den ganzen Rand deines Sichtfelds zugleich wahrnimmst. Im Klartraum nutzt du diesen Blick, um die Szene zu festigen und weiter zu sehen.', 7 ),
			'v6' => $T( 'halten', 'Der magische Blick', 'Einmal am Tag 3 Minuten: Du schaust in eine Baumkrone, eine Hecke oder ein Stereogramm, lässt den Blick weich werden und richtest ihn leicht hinter die Oberfläche, bis die Tiefe aufgeht. Das kleine Nachgeben der Augen nimmst du mit in den Traum.', 7 ),
			'v7' => $T( 'technik', 'Beim Licht einschlafen', 'Abends im Bett richtest du die Aufmerksamkeit auf das Dunkel hinter den geschlossenen Augen und bleibst ruhig bei jedem Lichtpunkt, jeder Lichtwolke und jedem Leuchten, ohne es festzuhalten. Nimm dir vor, im nächsten Klartraum das Licht zu rufen. Am Morgen notierst du, ob Licht im Traum vorkam.', 7 ),
			'v_a' => $A( 'technik', 'Auswertung: Blick, Traumkörper und Bewusstsein' ),
			'v_p' => $P( 'halten', 'Meilenstein Kapitel 10: Blick, Traumkörper und Bewusstsein', 'Du hast mindestens 2 Übungen dieses Kapitels abgeschlossen und in den letzten 30 Tagen mindestens einen Klartraum festgehalten.' ),
		) ),
		'kapitel11' => array( 'titel' => 'Kapitel 11: Dein Leben als Klarträumer', 'ziel' => 'Das Klarträumen auf Dauer ins Leben einbinden: über Jahre dranbleiben, mit Schlaf- und Traumproblemen umgehen, das Leben als Traum betrachten, gemeinsam träumen und den eigenen weiteren Weg planen.', 'items' => array(
			'l11_1' => $L( '11.1 Langzeitpraxis', 'Klarträumen über Jahre, Durststrecken und Traumflauten, wiederkehrende Orte und deine Traumlandschaft und die Übung Die Traumkarte.' ),
			'l11_2' => $L( '11.2 Schlaf- und Traumprobleme', 'Wenn der Schlaf nicht kommt, das richtige Maß beim Üben, Albträume, Schlaflähmung und das Gefühl eines Einbrechers, Inkubus, Sukkubus und der schwarze Mann, Doppelgänger und dein Plan für schwierige Nächte.' ),
			'l11_3' => $L( '11.3 Das Leben als Traum', 'Von Zhuangzi bis Descartes, die Matrix-Hypnose und eingespeiste Erinnerungen, Kokon und Matrixhülle, Sterben im Traum mit dem Traumtest, luzid im Alltag mit Backdoors und Easter Eggs und die Übung Den Tag als Traum lesen.' ),
			'l11_4' => $L( '11.4 Gemeinsam träumen', 'Was gemeinsames Träumen ist, Einhaken, Treffpunkt und Zeichen, den anderen klar werden lassen, Traumstadt und Bahnhof, die Trainingsebene, das Morgenprotokoll und die Übung Gemeinsam träumen.' ),
			'l11_5' => $L( '11.5 Dein Abschluss und dein weiterer Weg', 'Der Weg, den du gegangen bist, klar im Alltag, dein weiterer Weg und dein persönlicher Plan.' ),
			'y1' => $T( 'erinnerung', 'Die Traumkarte', 'Am ersten Tag im Traumtagebuch alle Orte sammeln, die mehr als einmal vorkommen, und sie einfach auf ein Blatt zeichnen. Jeden Tag die Orte der letzten Nacht ergänzen und vor dem Einschlafen kurz auf die Karte schauen: „Wenn ich einen dieser Orte sehe, weiß ich, dass ich träume.“', 7 ),
			'y2' => $T( 'achtsam', 'Den Tag als Traum lesen', 'Jeden Abend ein Erlebnis des Tages aufschreiben, als wäre es ein Traum („Ich träumte, ich …“), und es wie einen Traum deuten: Welche Bilder, Menschen und Gefühle kommen vor, und was sagen sie als Traumsymbole über dich?', 7 ),
			'y3' => $T( 'technik', 'Gemeinsam träumen', 'Mit einer Person oder kleinen Gruppe einen Treffpunkt und ein Zeichen vereinbaren. Jeden Abend die Absicht, sich zu treffen, als letzten Gedanken setzen. Jeden Morgen zuerst den eigenen Traum aufschreiben und erst danach vergleichen.', 7 ),
			'y4' => $T( 'technik', 'Durch die Traumflaute', 'Bleiben die Klarträume eine Weile aus, setzt du eine Woche lang auf eine einzige Technik, die bei dir schon einmal gewirkt hat, und hältst alles andere klein. Jeden Morgen notierst du Erinnerung und Gefühl, ohne zu bewerten. So findest du ohne Druck zurück in deinen Rhythmus.', 7 ),
			'y5' => $T( 'achtsam', 'Dem Schlaf Vorrang geben', 'Eine Woche lang gehst du zur selben Zeit ins Bett, legst 30 Minuten vorher den Bildschirm weg und beginnst die Nacht mit einem ruhigen Ritual. Nach zwei Übungsnächten folgt eine freie Nacht. So bleibt dein Schlaf erholsam, während du weiter klarträumst.', 7 ),
			'y6' => $T( 'erinnerung', 'Der Monatsrückblick', 'Am Ende des Monats liest du alle Einträge in deinem Traumtagebuch und zählst Klarträume, wiederkehrende Orte und Figuren. Dann schreibst du in drei Sätzen auf, was sich verändert hat und was du im nächsten Monat ausprobieren willst.', 3 ),
			'y_a' => $A( 'technik', 'Auswertung: Dein Leben als Klarträumer' ),
			'y_p' => $P( 'erinnerung', 'Meilenstein Kapitel 11: Dein Leben als Klarträumer', 'Du hast mindestens 2 Übungen dieses Kapitels abgeschlossen und in den letzten 30 Tagen an mindestens 12 Morgen etwas im Traumtagebuch festgehalten.' ),
		) ),
	);
	// Seit 1.974.0 gibt es am Kapitelende keine Meilenstein-Seite mehr, die Auswertung mit Luna deckt das ab (Texte bleiben oben erhalten)
	foreach ( $plan as $mid => $m ) { foreach ( $m['items'] as $iid => $ix ) { if ( 'pruefung' === $ix[0] ) { unset( $plan[ $mid ]['items'][ $iid ] ); } } }
	return $plan;
}
function mxkt_arten_text() { return array( 'erinnerung' => 'Erinnerung', 'check' => 'Reality Check', 'trigger' => 'Auslöser', 'technik' => 'Technik', 'halten' => 'Halten', 'achtsam' => 'Achtsamkeit', 'probe' => 'Probelauf' ); }

// ---------------------------------------------------------------------------
// Fortschritt: done[id] = array( ts, score, res ), start[id], plus[id], extra[] (Übungen des Lehrers)
// ---------------------------------------------------------------------------
// Seit 1.981.0: Wer vorher „Kurs neu beginnen“ benutzt hat, behielt den alten Lesestand. Der wandert hier einmalig in die Sicherung, gelöscht wird nichts.
function mxkt_neustart_heilen() {
	static $fertig = array(); $uid = get_current_user_id(); if ( isset( $fertig[ $uid ] ) ) { return; } $fertig[ $uid ] = true;
	if ( '' === mxkt_neu() ) { return; }
	$s = get_user_meta( $uid, 'mxkl_sicherung', true ); if ( ! is_array( $s ) || ! $s ) { return; }
	$i = array_key_last( $s ); $ts = (int) ( $s[ $i ]['ts'] ?? 0 ); $ok = get_user_meta( $uid, 'mxkl_kapok', true ); if ( ! $ts || ! is_array( $ok ) ) { return; }
	$alt = array_filter( $ok, function ( $x ) use ( $ts ) { return (int) $x <= $ts; } ); if ( ! $alt ) { return; }
	foreach ( array( 'mxkl_kapok', 'mxkl_kap', 'mxkl_kapqa' ) as $k ) {
		$v = get_user_meta( $uid, $k, true ); if ( ! is_array( $v ) ) { continue; }
		$weg = array_intersect_key( $v, $alt ); if ( $weg ) { $s[ $i ]['daten'][ $k ] = $weg + (array) ( $s[ $i ]['daten'][ $k ] ?? array() ); update_user_meta( $uid, 'mxkl_sicherung', $s ); update_user_meta( $uid, $k, array_diff_key( $v, $alt ) ); }
	}
}
function mxkt_prog() { mxkt_neustart_heilen(); $p = get_user_meta( get_current_user_id(), 'mxkl_prog', true ); $p = is_array( $p ) ? $p : array(); return mxkt_meilensteine_bestand( $p + array( 'done' => array(), 'start' => array(), 'plus' => array(), 'extra' => array(), 'kern' => array() ) ); }
// Seit 1.945.0 haben auch Kapitel 1, 2 und 8 bis 11 einen Meilenstein. Wer schon in einem späteren Kapitel Lektionen erledigt hat, wird nicht zurückgeholt.
function mxkt_meilensteine_bestand( $p ) {
	static $nr = null; if ( null === $nr ) { $nr = array(); $i = 0; foreach ( mxkt_plan() as $m ) { $i++; foreach ( $m['items'] as $iid => $ix ) { if ( 'training' !== $ix[0] ) { $nr[ $iid ] = $i; } } } }
	$max = 0; foreach ( array_keys( (array) $p['done'] ) as $d ) { if ( isset( $nr[ $d ] ) && $nr[ $d ] > $max ) { $max = $nr[ $d ]; } }
	if ( isset( $p['done']['l2_3'] ) && ! isset( $p['done']['l2_8'] ) ) { $ks = get_user_meta( get_current_user_id(), 'mxkl_kap', true ); if ( isset( $p['done']['l2_4'] ) || (int) ( $ks['l2_3']['t'] ?? 0 ) >= 12 ) { $p['done']['l2_8'] = array( 'ts' => 0, 'score' => null, 'res' => 'Schon als Teil von „Erinnerung steigern“ gelesen' ); } } // seit 1.945.0 eigene Lektion
	foreach ( array( 'g_p', 'e_p', 'a_p', 'b_p', 'v_p', 'y_p' ) as $id ) { if ( ! isset( $p['done'][ $id ] ) && isset( $nr[ $id ] ) && $max > $nr[ $id ] ) { $p['done'][ $id ] = array( 'ts' => 0, 'score' => null, 'res' => 'Kapitel schon vorher abgeschlossen' ); } }
	// seit 1.981.0: vor 1.973.0 gelesene Lektionen, deren Unterricht nie beendet wurde, gelten ebenfalls als geschafft (sonst ließen sie sich nicht mehr abschließen)
	$ok = get_user_meta( get_current_user_id(), 'mxkl_kapok', true ); foreach ( is_array( $ok ) ? $ok : array() as $id => $ts ) { if ( isset( $nr[ $id ] ) && ! isset( $p['done'][ $id ] ) ) { $p['done'][ $id ] = array( 'ts' => (int) $ts, 'score' => null, 'res' => 'Gelesen am ' . wp_date( 'j.n.Y', (int) $ts ) . '.' ); } }
	return $p;
}
function mxkt_prog_save( $p ) { update_user_meta( get_current_user_id(), 'mxkl_prog', $p ); }
// Alle Items der Reihe nach, mit Abschnitt und eingefügten Übungen des Lehrers
// Übungen, die nur erneut aufschreiben sollen, was schon im Traumtagebuch oder Logbuch steht (Zyklus, Schlaf, Stimmung, Energie)
function mxkt_schon_erfasst( $txt ) { return (bool) preg_match( '/traum\s*-?\s*(tage)?buch|traumprotokoll|traum(erinnerung)?s?\s*(auf)?(schreiben|notieren|protokoll)|zyklus|logbuch|schlaf\s*-?\s*(protokoll|tagebuch)|stimmungs?\s*-?\s*(protokoll|tagebuch)|energie\s*-?\s*(protokoll|tagebuch)/iu', (string) $txt ); }
// Seit 1.981.0 zwischengespeichert: die Liste hängt nur an den Zusatzübungen der Person
function mxkt_items() { static $c = array(); $x = (array) mxkt_prog()['extra']; $s = $x ? md5( serialize( $x ) ) : ''; if ( ! isset( $c[ $s ] ) ) { $c = array( $s => mxkt_items_roh() ); } return $c[ $s ]; }
function mxkt_items_roh() {
	$p = mxkt_prog(); $o = array();
	foreach ( mxkt_plan() as $mid => $m ) {
		foreach ( $m['items'] as $id => $it ) {
			$o[ $id ] = array( 'id' => $id, 'modul' => $mid, 'typ' => $it[0], 'art' => $it[1], 'titel' => $it[2], 'text' => $it[3], 'tage' => $it[4], 'eigen' => false, 'grund' => '' );
			foreach ( $p['extra'] as $x ) { if ( ( array( 'p1' => 'l6_1', 'h0' => 'l7_1', 'h_n' => 'l7_1', 'a1' => 'l8_1', 'a2' => 'l8_2', 'a3' => 'l8_3', 'a4' => 'l8_4', 'a5' => 'l8_9', 'b1' => 'l9_1', 'b2' => 'l9_2', 'b5' => 'l9_4', 'b6' => 'l9_3', 'b8' => 'l9_12' )[ $x['nach'] ] ?? $x['nach'] ) === $id && /* p1, h0, h_n, a1 bis a5 und b1, b2, b5, b6, b8 standen in den gelöschten Klassen 6 bis 9 */ ! mxkt_schon_erfasst( $x['titel'] . ' ' . $x['text'] ) ) { $o[ $x['id'] ] = array( 'id' => $x['id'], 'modul' => $mid, 'typ' => 'training', 'art' => $x['art'], 'titel' => $x['titel'], 'text' => $x['text'], 'tage' => $x['tage'], 'eigen' => true, 'grund' => $x['grund'] ?? '', 'frei' => ! empty( $x['frei'] ), 'lek' => (string) ( $x['lek'] ?? '' ), 'zeit' => (string) ( $x['zeit'] ?? '' ) ); } }
		}
	}
	return $o;
}
// Auswahl (seit 1.879.0, vorher Kernpfad): In Klasse 3 und 5 sagt die Person Luna, welche Übungen sie testen will. Die übrigen Übungen der Reihe sind freiwillig (sie bleiben alle erhalten und können jederzeit gemacht werden)
function mxkt_kern_arten() { return array( 'kapitel3' => 'check', 'kapitel5' => 'technik' ); }
function mxkt_wahlfrei( $it, $p = null ) {
	$p = $p ?? mxkt_prog(); $k = $p['kern'][ $it['modul'] ] ?? ( 'kapitel5' === $it['modul'] ? ( $p['kern']['techniken'] ?? array() ) : array() );
	if ( ! $k || 'training' !== $it['typ'] || ! empty( $it['eigen'] ) || ( mxkt_kern_arten()[ $it['modul'] ] ?? '' ) !== $it['art'] ) { return false; }
	return ! in_array( $it['id'], $k, true ) && ! isset( $p['start'][ $it['id'] ] ) && ! in_array( $it['id'], array( 'c0a', 'c0b', 'k0e', 'k0s', 'k0b' ), true );
}
function mxkt_aktuell() { $p = mxkt_prog(); foreach ( mxkt_items() as $id => $it ) { if ( ! in_array( $it['modul'], mxkt_neue_kap(), true ) && empty( $it['eigen'] ) ) { continue; } if ( 'training' === $it['typ'] && ( empty( $it['eigen'] ) || ! empty( $it['frei'] ) ) ) { continue; } if ( ! isset( $p['done'][ $id ] ) && ! mxkt_wahlfrei( $it, $p ) && ! ( function_exists( 'mxkt_kap_ist' ) && mxkt_kap_ist( $id ) && mxkt_kap_gesehen( $id ) ) ) { return $it; } } return null; } // seit 1.954.0: Zusatzübungen aus dem Unterricht (frei) laufen nebenher und halten nichts auf
// Parallele Übungen: Zusätzlich zur aktuellen Übung kannst du weitere Übungen aus DERSELBEN Klasse gleichzeitig üben
function mxkt_aktive() {
	$p = mxkt_prog(); $items = mxkt_items(); $o = array(); $a = mxkt_aktuell();
	if ( $a && 'training' === $a['typ'] ) { $o[ $a['id'] ] = $a; }
	foreach ( (array) ( $p['aktiv'] ?? array() ) as $id ) { if ( isset( $items[ $id ] ) && 'training' === $items[ $id ]['typ'] && ! isset( $p['done'][ $id ] ) ) { $o[ $id ] = $items[ $id ]; } }
	foreach ( array_keys( $o ) as $id ) { if ( '' !== mxkt_kette_wartet( $id ) ) { unset( $o[ $id ] ); } }
	return $o;
}
// Seit 1.982.0: Übungen, die aufeinander folgen (Satz A, B, C und die Wochen 1 bis 4). Die nächste startet von selbst am Tag nach der vorigen.
function mxkt_ketten() { return array( 't5' => 't4', 't6' => 't5', 'p3' => 'p2', 'p4' => 'p3', 'p5' => 'p4' ); }
// Auf welche Übung wartet diese noch? '' = sie darf laufen
function mxkt_kette_wartet( $id ) {
	$v = mxkt_ketten()[ $id ] ?? ''; if ( '' === $v ) { return ''; } $d = mxkt_prog()['done']; if ( isset( $d[ $id ] ) ) { return ''; }
	return ! isset( $d[ $v ] ) || ( $d[ $v ]['d'] ?? '' ) === current_time( 'Y-m-d' ) ? $v : '';
}
// Seit 1.982.0: diese Übungen gehen erst in (oder nach) einem Klartraum. Sie warten im Plan und zählen nur, wenn wirklich einer da war.
function mxkt_klar_ids() { return array( 'h1', 'h2', 'h3', 'h4', 'b10', 'n1', 'n2' ); }
function mxkt_ist_klar( $id ) { return in_array( (string) $id, mxkt_klar_ids(), true ); }
function mxkt_parallel_ok( $id ) { $a = mxkt_aktuell(); $items = mxkt_items(); if ( ! isset( $items[ $id ] ) || 'training' !== $items[ $id ]['typ'] || isset( mxkt_prog()['done'][ $id ] ) ) { return false; } if ( function_exists( 'mxkt2_sofort_ids' ) && in_array( $id, mxkt2_sofort_ids(), true ) ) { return true; } return $a && $items[ $id ]['modul'] === $a['modul']; } // seit 1.824.0: der Sofort-Pfad (Probenacht, Einschlaf-Labor) läuft in jeder Klasse parallel
function mxkt_it_aus_post() { $id = sanitize_key( $_POST['id'] ?? '' ); $a = mxkt_aktive(); return $id && isset( $a[ $id ] ) ? $a[ $id ] : mxkt_aktuell(); }
function mxkt_tage_soll( $it ) { $p = mxkt_prog(); return (int) $it['tage'] + (int) ( $p['plus'][ $it['id'] ] ?? 0 ); }

// Tageslog: log[datum][item] = felder ; Faktoren der Nacht pro Datum: log[datum]['_f']
function mxkt_log() { $l = get_user_meta( get_current_user_id(), 'mxkl_log', true ); return is_array( $l ) ? $l : array(); }
function mxkt_log_save( $l ) { if ( count( $l ) > 900 ) { ksort( $l ); $l = array_slice( $l, -900, null, true ); } update_user_meta( get_current_user_id(), 'mxkl_log', $l ); }
function mxkt_item_log( $id ) { $o = array(); $ab = (string) ( mxkt_prog()['ab'][ $id ] ?? '' ); foreach ( mxkt_log() as $d => $x ) { if ( isset( $x[ $id ] ) && ( '' === $ab || (string) $d >= $ab ) ) { $o[ $d ] = $x[ $id ]; } } ksort( $o ); return $o; }

function mxkt_faktoren() {
	return array( 'alkohol' => 'Alkohol am Abend', 'spaet' => 'Spät gegessen', 'koffein' => 'Koffein am Nachmittag', 'screen' => 'Bildschirm bis zum Einschlafen', 'stress' => 'Stress oder Grübeln', 'kurz' => 'Unter 6 Stunden geschlafen', 'wecker' => 'Vom Wecker gerissen', 'wach' => 'Nachts wach geworden', 'frei' => 'Ausgeschlafen ohne Wecker', 'ritual' => 'Einschlaf-Ritual gemacht' );
}
// Check-in-Felder pro Art: key => array( typ, label, optionen )
function mxkt_felder( $art ) {
	$traum = array( 'nein' => 'Nein', 'ja' => 'Ja, aufgetaucht', 'klar' => 'Ja, wurde klar' );
	$f = array(
		'erinnerung' => array(
			'g'    => array( 'wahl', 'Hast du die Übung gemacht?', array( 'ja' => 'Ja', 'teil' => 'Teilweise', 'nein' => 'Nicht geschafft' ) ),
			'erin' => array( 'skala0', 'Wie viel war heute Morgen da? (0 = nichts, 3 = einzelne Szenen, 5 = ganzer Traum mit Details)' ),
		),
		'check' => array(
			'anz'    => array( 'zahl', 'Wie oft hast du den Check heute gemacht? (Ziel: etwa 20)' ),
			'wach'   => array( 'skala', 'Wie wach hat er dich gemacht? (1 = mechanisch, 3 = mittel, 5 = ich war wirklich da)' ),
			'alltag' => array( 'skala', 'Wie leicht ließ er sich einbauen? (1 = schwer, 3 = mittel, 5 = ganz leicht)' ),
			'traum'  => array( 'wahl', 'Im Traum aufgetaucht? (nur wenn du dich erinnerst)', $traum ),
		),
		'trigger' => array(
			'g'     => array( 'wahl', 'Hast du die Übung gemacht?', array( 'ja' => 'Ja', 'teil' => 'Teilweise', 'nein' => 'Nicht geschafft' ) ),
			'dran'  => array( 'skala', 'Wie oft hast du von selbst daran gedacht? (1 = kaum, 3 = mittel, 5 = ständig)' ),
			'traum' => array( 'wahl', 'Im Traum aufgetaucht? (nur wenn du dich erinnerst)', $traum ),
		),
		'technik' => array(
			'g'      => array( 'wahl', 'Hast du die Technik gemacht?', array( 'ja' => 'Ja', 'eingeschl' => 'Begonnen, dabei eingeschlafen', 'nein' => 'Nicht gemacht' ) ),
			'ein'    => array( 'skala', 'Wie gut ging das Einschlafen danach? (1 = gar nicht, 3 = mittel, 5 = sofort)' ),
			'erlebt' => array( 'multi', 'Was hast du erlebt?', array( 'hypno' => 'Hypnagoge Bilder', 'vibr' => 'Vibrationen oder Schlafparalyse', 'falsch' => 'Falsches Erwachen', 'fast' => 'Fast klar', 'klar' => 'Klartraum' ) ),
		),
		'achtsam' => array(
			'g'      => array( 'wahl', 'Hast du die Übung gemacht?', array( 'ja' => 'Ja', 'teil' => 'Teilweise', 'nein' => 'Nicht geschafft' ) ),
			'praes'  => array( 'skala', 'Wie präsent und ruhig warst du? (1 = kaum, 3 = mittel, 5 = ganz da)' ),
		),
		'probe' => array(
			'g'      => array( 'wahl', 'Hast du den Probelauf gemacht?', array( 'ja' => 'Ja', 'teil' => 'Teilweise', 'nein' => 'Nicht geschafft' ) ),
			'lebend' => array( 'skala', 'Wie lebendig und überzeugend war der Probelauf? (1 = blass, 3 = mittel, 5 = fast echt)' ),
		),
		'halten' => array(
			'kl'   => array( 'wahl', 'Letzte Nacht', array( 'kein' => 'Kein Klartraum', 'vergessen' => 'Klartraum, Übung vergessen', 'gemacht' => 'Klartraum, Übung angewendet' ) ),
			'dauer' => array( 'wahl', 'Wie lange warst du klar?', array( 'kurz' => 'Sekunden', 'min' => 'Unter 1 Minute', 'mehr' => '1 bis 5 Minuten', 'lang' => 'Länger' ) ),
			'wirk' => array( 'skala', 'Hat die Übung stabilisiert? (1 = gar nicht, 3 = etwas, 5 = deutlich)' ),
		),
	);
	return $f[ $art ] ?? $f['erinnerung'];
}

// Traumtagebuch: tag => array( art, kl, tx )
function mxkt_traeume( $tage = 120 ) {
	if ( ! function_exists( 'mxtr_t' ) ) { return array(); }
	global $wpdb; $ab = wp_date( 'Y-m-d', current_time( 'timestamp' ) - $tage * DAY_IN_SECONDS ); $nu = mxkt_neu(); if ( '' !== $nu && $nu > $ab ) { $ab = $nu; }
	$r = $wpdb->get_results( $wpdb->prepare( 'SELECT tag, art, klarheit, text FROM ' . mxtr_t( 'eintrag' ) . ' WHERE user_id=%d AND tag>=%s ORDER BY tag ASC', get_current_user_id(), $ab ) );
	if ( function_exists( 'mxtr_luna_tage' ) ) { $lm = mxtr_luna_tage( get_current_user_id() ); $r = array_values( array_filter( (array) $r, function ( $x ) use ( $lm ) { return ! isset( $lm[ $x->tag ] ) || (int) $lm[ $x->tag ] === 1; } ) ); } // nur Träume, die mit Luna geteilt sind
	$o = array(); foreach ( (array) $r as $x ) { $o[ $x->tag ] = array( 'art' => $x->art, 'kl' => (int) $x->klarheit, 'tx' => (string) $x->text ); }
	return $o;
}


// Bewertung eines Trainings aus Check-ins und Traumtagebuch: array( score, text )
function mxkt_bewerten( $it ) {
	$lg = mxkt_item_log( $it['id'] ); $tr = mxkt_traeume( 200 ); $n = count( $lg ); if ( ! $n ) { return array( 0, 'Keine Check-ins.' ); }
	$erin = 0; $prot = 0; $klar = 0; $sum = array(); $ev = array( 'ja' => 0, 'klar' => 0 ); $er = array();
	foreach ( $lg as $d => $x ) {
		foreach ( array( 'erin', 'wach', 'alltag', 'dran', 'ein', 'wirk', 'anz', 'praes', 'lebend' ) as $k ) { if ( isset( $x[ $k ] ) && '' !== $x[ $k ] ) { $sum[ $k ][] = (int) $x[ $k ]; } }
		if ( ! empty( $x['traum'] ) && isset( $ev[ $x['traum'] ] ) ) { $ev[ $x['traum'] ]++; }
		foreach ( (array) ( $x['erlebt'] ?? array() ) as $e ) { $er[ $e ] = ( $er[ $e ] ?? 0 ) + 1; }
		if ( isset( $tr[ $d ] ) ) { if ( 'nichts' !== $tr[ $d ]['art'] ) { $prot++; } if ( 'klar' === $tr[ $d ]['art'] ) { $klar++; } }
	}
	$avg = function ( $k ) use ( $sum ) { return empty( $sum[ $k ] ) ? null : array_sum( $sum[ $k ] ) / count( $sum[ $k ] ); };
	$f1 = function ( $v ) { return null === $v ? '–' : number_format_i18n( $v, 1 ); };
	$t = $n . ( 1 === $n ? ' Tag' : ' Tage' ) . ' trainiert';
	switch ( $it['art'] ) {
		case 'erinnerung':
			$s = ( $avg( 'erin' ) ?? 0 ) + 2 * $prot / $n;
			$t .= ', Erinnerung im Schnitt ' . $f1( $avg( 'erin' ) ) . ' von 5, an ' . $prot . ' von ' . $n . ' Morgen etwas im Traumtagebuch';
			break;
		case 'check':
			$s = ( $avg( 'wach' ) ?? 0 ) + 0.5 * ( $avg( 'alltag' ) ?? 0 ) + ( 2 * $ev['ja'] + 5 * $ev['klar'] ) / $n;
			$t .= ', im Schnitt ' . $f1( $avg( 'anz' ) ) . ' Mal am Tag, Wachheit ' . $f1( $avg( 'wach' ) ) . ', Alltag ' . $f1( $avg( 'alltag' ) ) . ', ' . $ev['ja'] . ' Mal im Traum aufgetaucht, ' . $ev['klar'] . ' Mal klar geworden';
			break;
		case 'trigger':
			$s = ( $avg( 'dran' ) ?? 0 ) + ( 2 * $ev['ja'] + 5 * $ev['klar'] ) / $n + 3 * $klar / $n;
			$t .= ', von selbst daran gedacht ' . $f1( $avg( 'dran' ) ) . ' von 5, ' . $ev['ja'] . ' Mal im Traum aufgetaucht, ' . ( $ev['klar'] + $klar ) . ' Mal klar';
			break;
		case 'technik':
			$k = max( $er['klar'] ?? 0, $klar );
			$s = ( 5 * $k + 2 * ( $er['fast'] ?? 0 ) + 1.5 * ( $er['falsch'] ?? 0 ) + ( $er['vibr'] ?? 0 ) + 0.5 * ( $er['hypno'] ?? 0 ) ) / $n + 0.3 * ( $avg( 'ein' ) ?? 0 );
			$lab = mxkt_felder( 'technik' )['erlebt'][2]; $z = array(); foreach ( $er as $e => $c ) { if ( 'klar' !== $e && isset( $lab[ $e ] ) ) { $z[] = $lab[ $e ] . ' ' . $c . ' Mal'; } }
			$t .= ' (Nächte), ' . $k . ( 1 === $k ? ' Klartraum' : ' Klarträume' ) . ( $z ? ', ' . implode( ', ', $z ) : '' ) . ', Einschlafen ' . $f1( $avg( 'ein' ) ) . ' von 5';
			break;
		case 'achtsam':
			$s = ( $avg( 'praes' ) ?? 0 ); $t .= ', Präsenz im Schnitt ' . $f1( $avg( 'praes' ) ) . ' von 5';
			break;
		case 'probe':
			$s = ( $avg( 'lebend' ) ?? 0 ); $t .= ', Probelauf im Schnitt ' . $f1( $avg( 'lebend' ) ) . ' von 5';
			break;
		default:
			$s = ( $avg( 'wirk' ) ?? 0 ); $t .= ', Stabilisierung ' . $f1( $avg( 'wirk' ) ) . ' von 5';
	}
	return array( round( $s, 2 ), $t );
}

// ---------------------------------------------------------------------------
// Reiter, Ansicht, Speichern
// ---------------------------------------------------------------------------
add_filter( 'mxco_tabs', function ( $t ) { if ( mxkt_ok() ) { $t['klartraum'] = array( 'Klartraum mit Luna', mxkt_url() ); } return $t; }, 103 );
add_filter( 'mxco_ansicht', function ( $x, $ans, $uid ) { return 'klartraum' === $ans && mxkt_ok() ? mxkt_html() : $x; }, 10, 3 );

function mxkt_post_ok() { if ( ! mxkt_ok() ) { wp_die( 'Kein Zugriff.' ); } check_admin_referer( 'mxkt' ); }
function mxkt_zurueck( $a = array() ) {
	$u = mxkt_url( $a );
	if ( headers_sent() ) { echo '<!doctype html><meta charset="utf-8"><meta http-equiv="refresh" content="0;url=' . esc_url( $u ) . '"><script>location.replace(' . wp_json_encode( $u ) . ')</script><a href="' . esc_url( $u ) . '">Weiter</a>'; exit; }
	wp_safe_redirect( $u ); exit;
}
add_action( 'admin_post_mxkt_checkin', function () {
	mxkt_post_ok(); $it = mxkt_it_aus_post(); if ( ! $it || 'training' !== $it['typ'] ) { mxkt_zurueck(); }
	$d = sanitize_text_field( wp_unslash( $_POST['d'] ?? '' ) ); if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $d ) || $d > current_time( 'Y-m-d' ) ) { $d = current_time( 'Y-m-d' ); }
	$x = array();
	foreach ( mxkt_felder( $it['art'] ) as $k => $f ) {
		$v = $_POST[ 'f_' . $k ] ?? '';
		if ( 'multi' === $f[0] ) { $x[ $k ] = array_values( array_intersect( array_map( 'sanitize_key', (array) $v ), array_keys( $f[2] ) ) ); }
		elseif ( 'wahl' === $f[0] ) { $v = sanitize_key( $v ); if ( isset( $f[2][ $v ] ) ) { $x[ $k ] = $v; } }
		elseif ( 'zahl' === $f[0] ) { if ( '' !== $v ) { $x[ $k ] = max( 0, min( 300, (int) $v ) ); } }
		else { $v = (int) $v; $lo = 'skala0' === $f[0] ? 0 : 1; if ( '' !== ( $_POST[ 'f_' . $k ] ?? '' ) && $v >= $lo && $v <= 5 ) { $x[ $k ] = $v; } }
	}
	$x['n'] = mb_substr( sanitize_textarea_field( wp_unslash( $_POST['n'] ?? '' ) ), 0, 1500 );
	$l = mxkt_log(); $l[ $d ][ $it['id'] ] = $x;
	$l[ $d ]['_f'] = array_values( array_intersect( array_map( 'sanitize_key', (array) ( $_POST['fk'] ?? array() ) ), array_keys( mxkt_faktoren() ) ) );
	if ( function_exists( 'mxsz_faktoren' ) ) { $l[ $d ]['_f'] = mxsz_faktoren( get_current_user_id(), $d, $l[ $d ]['_f'] ); } // „Unter 6 Stunden“ und „Nachts wach“ folgen den Schlafangaben dieser Nacht
	mxkt_log_save( $l );
	$p = mxkt_prog(); if ( empty( $p['start'][ $it['id'] ] ) ) { $p['start'][ $it['id'] ] = $d; mxkt_prog_save( $p ); }
	mxkt_zurueck( array( 'v' => 'heute', 't' => 'tag', 'm' => 'ok' ) );
} );

// ---------------------------------------------------------------------------
// Lehrtexte (feste Theorie, die Schülerin liest sie; Luna vertieft im Gespräch) und Meilensteine
// ---------------------------------------------------------------------------
function mxkt_lehrtexte() {
	return array(
		'c0' => "Ein Reality Check wirkt nur, wenn du ihn mit echter Erwartung machst: „Es könnte jetzt wirklich ein Traum sein.“ Wer nur mechanisch die Nase zuhält, tut das im Traum genauso mechanisch und denkt nicht nach.\n\nEin guter Check hat vier Teile: einen Auslöser (zum Beispiel eine Tür oder das Handy), die Frage „Träume ich?“, einen echten Test und einen Blick auf die ganze Situation: Ist das hier logisch? Etwa 10 bis 20 Mal am Tag reicht. Viele Checks ohne Aufmerksamkeit bringen nichts.\n\nDu testest mehrere Checks und behältst die zwei, die dich wirklich wach machen.",
		't0' => "Klarträumen heißt vor allem, sich im richtigen Moment an eine Absicht zu erinnern. Das nennt man prospektives Gedächtnis. Dafür brauchst du Auslöser, die im Traum und im Alltag oft vorkommen, und eine klare Absicht vor dem Einschlafen.\n\nTraumzeichen sind Dinge, die in deinen Träumen immer wieder auftauchen: Orte, Personen, Handlungen, Gefühle oder Unmögliches. Dein Katalog dafür füllt sich aus dem Traumtagebuch. Dazu kommen Sätze, die du dir beim Einschlafen sagst. Je persönlicher und gefühlter, desto besser.",
		'k0' => "Es gibt zwei Wege: Bei DILD wirst du im Traum klar, bei WILD gehst du bewusst vom Wachsein direkt in den Traum. Die zweite Nachthälfte bringt am meisten, weil die REM-Phasen länger werden.\n\nMit „Wach-zurück-ins-Bett“ (nach 5 bis 6 Stunden 15 bis 30 Minuten wach sein, dann wieder einschlafen) steigen die Chancen bei vielen deutlich. Plane die Nächte: nicht jede Nacht unterbrechen, damit du ausgeschlafen bleibst, zum Beispiel 2 bis 3 Nächte pro Woche.",
		't0b' => "Der Traum folgt deiner Erwartung. Wer nur hofft („es wäre schön, wenn …“), sendet dem Gehirn kein klares Signal. Gewissheit fühlt sich anders an: wie das Wissen, dass morgen die Sonne aufgeht.\n\nSo baust du sie auf: Sag deinen Satz nicht als Wunsch, sondern als Tatsache („Heute Nacht erkenne ich, dass ich träume“). Erinnere dich an etwas, bei dem du dir ganz sicher bist, und spüre dieses Gefühl im Körper. Dann nimm es mit in den Satz. Zweifel darf da sein, du musst ihn nicht wegschieben.\n\nIn den folgenden Übungen testest du das mit deinen Sätzen.",
		'k_f' => "Wenn es noch nicht klappt, liegt es fast immer an einer von acht Stellen: 1. Erinnerung zu dünn (ohne Erinnerung kein Klartraum), 2. zu wenig oder unruhiger Schlaf, 3. Absicht und Erwartung zu schwach, 4. die Technik macht dich zu wach oder zu müde, 5. zu wenige Nächte pro Woche, 6. zu früh aufgegeben (oft dauert es 4 bis 8 Wochen), 7. Stress, Alkohol, spätes Essen, 8. die Technik passt nicht zu dir.\n\nLuna schaut mit dir auf deine echten Daten und findet die eine Stelle, die jetzt am meisten bringt. Daraus entsteht dein nächster Nachtplan.",
		'd0' => "Du lernst Klarträume Schritt für Schritt, in elf Kapiteln von den Grundlagen bis zu deinem Leben als Klarträumer. Jedes Kapitel besteht aus Lektionen und Übungen. In den Lektionen lernst du das Wissen in kurzen Teilen, und jeder Teil endet mit einer Kernaussage und einer Fragenrunde mit Luna. In den Übungen probierst du es aus und hältst in einem kurzen Check-in fest, wie es lief. Am Ende vieler Kapitel steht eine Auswertung mit Luna. Sie ist keine Prüfung, sondern ein ehrlicher Blick auf deinen Stand, und du kommst in jedem Fall ins nächste Kapitel.\n\nWenn etwas noch nicht klappt, ist das kein Misserfolg: Luna sucht mit dir den Grund und gibt dir einen anderen Weg. In den Kapiteln „Wachheit und Reality Checks“ und „Einschlaf-Techniken“ erklärt dir Luna alle Übungen, und du sagst ihr, welche du testen möchtest oder ob du alle testen willst. Die anderen sind freiwillig, du kannst sie jederzeit trotzdem machen. Du brauchst keine Vorkenntnisse. Wenn du schon Klarträume hattest, kannst du nach dem Startgespräch Kapitel überspringen.\n\nUnsere Empfehlung ab dem ersten Tag: Nutze die Klarheits-Nachtspur (Training → Klarheits-Nachtspur) immer, nicht erst später. Unter Training → Binaurale Beats findest du zwei Klänge in voller Länge (einen binauralen Beat und die Klartraum-Frequenz) und wählst den, der dir besser tut. Täglich 5 Minuten als Anker mit dem Gefühl „Ich bin klar und wach“, nachts ganz leise im zweiten Fenster.",
		'd1' => "Luna fragt dich: Hattest du schon einmal einen Klartraum? Wie oft erinnerst du dich an Träume? Wie schläfst du? Was erwartest du von dem Kurs?\n\nDaraus entsteht dein Startplan. Es gibt keine falschen Antworten.",
		'd2' => "Träume entstehen vor allem in den REM-Phasen. Ist dein Schlaf kurz oder unruhig, fehlen sie. Wichtig sind: gleichbleibende Zeiten, 7 bis 8 Stunden, wenig Alkohol und spätes Essen, kein Bildschirm direkt vor dem Einschlafen.\n\nManche Medikamente und Nahrungsergänzungen verändern Träume.",
		'd3' => "Die häufigsten inneren Bremsen sind Druck („ich muss das jetzt schaffen“), Ungeduld und der Gedanke „Träume sind nicht wichtig“. Wer sich entspannt dafür interessiert, lernt schneller.\n\nLuna fragt dich nach deinen Bremsen und hilft dir, sie zu finden.",
		'g1' => "Ein Klartraum ist ein Traum, in dem du weißt: Ich träume gerade. Du schläfst, aber dein Bewusstsein ist wach.\n\nDas ist wissenschaftlich belegt: Die Forscher Keith Hearne (1975) und Stephen LaBerge (Stanford) konnten es messen. Träumende gaben mit vorher vereinbarten Augenbewegungen ein Signal, während sie schliefen. Etwa jeder zweite Mensch hat in seinem Leben mindestens einen Klartraum, und er lässt sich üben.",
		'g2' => "Eine Nacht hat 4 bis 6 Zyklen von je etwa 90 Minuten. In jedem Zyklus gibt es eine REM-Phase, in der die lebhaftesten Träume entstehen. Die erste ist kurz (5 bis 10 Minuten), die letzte am Morgen kann 30 bis 60 Minuten dauern.\n\nDeshalb sind die frühen Morgenstunden die beste Zeit für Klarträume, und deshalb arbeiten viele Techniken mit einem Aufwachen in der zweiten Nachthälfte.",
		'g3' => "Du kannst im Traum nicht „stecken bleiben“: Du wachst von selbst auf, spätestens wenn die Schlafphase endet. Schlafparalyse (du wachst auf und kannst dich kurz nicht bewegen) ist harmlos, deine Atmung läuft normal weiter, und sie dauert meist unter einer Minute.\n\nAlbträume gehören zum Träumen, und im Klartraum kannst du lernen, sie zu verändern.",
		'g4' => "Klarträume lernt man nicht an einem Abend. Aus unserer Erfahrung kommt der erste oft nach einigen Wochen regelmäßigen Übens, manchmal schneller, manchmal später. Der größte Fehler ist, zu viel auf einmal zu wollen.\n\nWichtiger als Perfektion: jeden Tag ein bisschen.",
	);
}
function mxkt_wissensfragen() {
	return array(
		'g_p' => array(
			array( 'Was ist ein Klartraum?', array( 'Ein Traum, in dem du weißt, dass du träumst', 'Ein Traum nur mit Farben', 'Ein Wachzustand mit Bildern' ), 0, 'Im Klartraum weißt du, dass du träumst, während du schläfst.' ),
			array( 'Wann sind die REM-Phasen am längsten?', array( 'Am Abend', 'Am frühen Morgen', 'Immer gleich lang' ), 1, 'Die REM-Phasen werden zum Morgen hin länger, die letzte kann 30 bis 60 Minuten dauern.' ),
			array( 'Wie lang ist ein Schlafzyklus ungefähr?', array( '30 Minuten', '90 Minuten', '3 Stunden' ), 1, 'Ein Zyklus dauert etwa 90 Minuten, pro Nacht sind es 4 bis 6.' ),
			array( 'Was stimmt über Schlafparalyse?', array( 'Sie ist harmlos, die Atmung läuft weiter', 'Sie ist gefährlich', 'Sie bedeutet Atemstillstand' ), 0, 'Schlafparalyse ist harmlos und dauert meist unter einer Minute.' ),
			array( 'Kann man im Traum stecken bleiben?', array( 'Ja, manchmal für Tage', 'Nein, man wacht von selbst auf', 'Nur bei Klarträumen' ), 1, 'Du wachst von selbst auf, wenn die Schlafphase endet.' ),
			array( 'Was ist der größte Anfängerfehler?', array( 'Zu wenig schlafen', 'Zu viel auf einmal wollen und Druck machen', 'Zu früh aufstehen' ), 1, 'Druck und zu viel auf einmal bremsen. Regelmäßig und entspannt lernt sich schneller.' ),
		),
	);
}

function mxkt_pruef_prompt( $it ) {
	$p = mxkt_prog(); $o = "Das ist ihr Meilenstein. Er ist KEINE Prüfung: Niemand besteht oder fällt durch, es ist ein ehrlicher Blick auf ihren Weg, und sie kommt in jedem Fall weiter. Sag ihr das, wenn sie unsicher ist. Würdige, was schon da ist, benenne ehrlich, was noch fehlt, und finde mit ihr die Gründe. Schlage einen anderen Weg vor, wenn etwas nicht klappt (andere Methode, mehr Tage, kleinere Schritte). Sei ehrlich und aufbauend.\n";
	$fr = null; // seit 1.973.0 kein Quiz mehr (die Fragen bleiben in mxkt_wissensfragen erhalten)
	if ( ! $fr ) { list( , $z ) = mxkt_krit( $it['id'] ); foreach ( $z as $x ) { $o .= ( $x[0] ? '- erfüllt: ' : '- noch offen: ' ) . $x[1] . "\n"; } }
	elseif ( ! empty( $p['pruef_hinweis'][ $it['id'] ] ) ) { $o .= 'Ihr letzter Versuch: ' . $p['pruef_hinweis'][ $it['id'] ] . "\n"; }
	if ( 'h_p' === $it['id'] ) { $o .= "Hat sie noch keinen Klartraum, lass sie nicht aufgeben: mache mit ihr kurz die Fehlersuche (Erinnerung, Schlaf, Absicht, Technik, Nächte pro Woche) und gib ihr per [[UEBUNG: …]] einen neuen Nachtplan für zwei Wochen (Art technik, 7 Tage). Die Übung steht dann vor dem Meilenstein.\n"; }
	return $o;
}
// Kriterien der Meilensteine aus deinen Daten: array( bestanden, array( array( ok, text ), … ) )
function mxkt_krit( $id ) {
	$p = mxkt_prog(); $items = mxkt_items(); $z = array();
	$echt = function ( $art ) use ( $p, $items ) { $o = array(); foreach ( $items as $i => $x ) { if ( 'training' === $x['typ'] && $x['art'] === $art && isset( $p['done'][ $i ] ) && 0 !== strpos( (string) $p['done'][ $i ]['res'], 'Übersprungen' ) ) { $o[] = $i; } } return $o; };
	if ( 'g_p' === $id ) { // seit 1.973.0 ohne Quiz
		$lk = array(); $ue = 0; foreach ( $items as $i => $x ) { if ( 'kapitel1' === $x['modul'] && 'lektion' === $x['typ'] ) { $lk[] = $i; } }
		$gl = 0; foreach ( $lk as $i ) { if ( isset( $p['done'][ $i ] ) || ( function_exists( 'mxkt_kap_gesehen' ) && mxkt_kap_gesehen( $i ) ) ) { $gl++; } }
		foreach ( $items as $i => $x ) { if ( 'training' === $x['typ'] && empty( $x['eigen'] ) && in_array( mxkt_ue_lek( $i ), $lk, true ) && ( isset( $p['done'][ $i ] ) || in_array( $i, (array) ( $p['aktiv'] ?? array() ), true ) ) ) { $ue++; } }
		$z[] = array( $gl >= count( $lk ), 'Lektionen der Grundlagen gelesen: ' . $gl . ' von ' . count( $lk ) );
		$z[] = array( $ue >= 1, 'Übungen aus den Grundlagen, die laufen oder geschafft sind: ' . $ue );
	} elseif ( 'e_p' === $id ) {
		$tr = mxkt_traeume( 7 ); $n = 0; foreach ( $tr as $x ) { if ( 'nichts' !== $x['art'] ) { $n++; } }
		$z[] = array( $n >= 4, 'Erinnerung an etwas im Traumtagebuch in den letzten 7 Tagen: ' . $n . ' von mindestens 4 Morgen' );
	} elseif ( 'c_p' === $id ) {
		$gut = 0; foreach ( $echt( 'check' ) as $i ) { $w = array(); foreach ( mxkt_item_log( $i ) as $x ) { if ( isset( $x['wach'] ) && '' !== $x['wach'] ) { $w[] = (int) $x['wach']; } } if ( count( $w ) >= 2 && array_sum( $w ) / count( $w ) >= 3 ) { $gut++; } }
		$z[] = array( $gut >= 2, 'Reality Checks, bei denen du im Schnitt wach warst (mindestens 2 Tage Check-in, Wachheit ab 3): ' . $gut . ' von mindestens 2' );
	} elseif ( 't_p' === $id ) {
		$n = count( $echt( 'trigger' ) ); $sa = 0; foreach ( mxkt_notizen() as $x ) { if ( 'satz' === $x['typ'] ) { $sa++; } }
		$z[] = array( $n >= 3, 'Auslöser-Übungen abgeschlossen: ' . $n . ' von mindestens 3' );
		$z[] = array( $sa >= 1, 'Eigener Satz festgehalten (Erkenntnisse und Sätze): ' . $sa . ' von mindestens 1' );
	} elseif ( 'k_p' === $id ) {
		$n = count( array_diff( $echt( 'technik' ), array( 'e2p', 'k0e', 'k0s', 'k0b' ) ) ); $z[] = array( $n >= 3, 'Techniken getestet und ausgewertet: ' . $n . ' von mindestens 3' );
	} elseif ( 'p_p' === $id ) {
		$n = 0; foreach ( array( 'p2', 'p3', 'p4', 'p5' ) as $i ) { foreach ( mxkt_item_log( $i ) as $x ) { if ( in_array( $x['g'] ?? '', array( 'ja', 'eingeschl' ), true ) ) { $n++; } } }
		$z[] = array( $n >= 6, 'Nächte, in denen du dein Protokoll angewendet hast: ' . $n . ' von mindestens 6' );
	} elseif ( in_array( $id, array( 'a_p', 'b_p', 'v_p', 'y_p' ), true ) ) {
		$mod = array( 'a_p' => 'kapitel8', 'b_p' => 'kapitel9', 'v_p' => 'kapitel10', 'y_p' => 'kapitel11' )[ $id ]; $min = array( 'a_p' => 2, 'b_p' => 3, 'v_p' => 2, 'y_p' => 2 )[ $id ]; $n = 0;
		foreach ( $items as $i => $x ) { if ( 'training' === $x['typ'] && $x['modul'] === $mod && isset( $p['done'][ $i ] ) && 0 !== strpos( (string) $p['done'][ $i ]['res'], 'Übersprungen' ) ) { $n++; } }
		$z[] = array( $n >= $min, 'Übungen dieses Kapitels abgeschlossen: ' . $n . ' von mindestens ' . $min );
		if ( 'y_p' === $id ) {
			$m = 0; foreach ( mxkt_traeume( 30 ) as $x ) { if ( 'nichts' !== $x['art'] ) { $m++; } }
			$z[] = array( $m >= 12, 'Morgen mit Erinnerung im Traumtagebuch in den letzten 30 Tagen: ' . $m . ' von mindestens 12' );
		} else {
			$k = 0; $ab = gmdate( 'Y-m-d', current_time( 'timestamp' ) - 30 * DAY_IN_SECONDS ); foreach ( mxkt_traeume( 30 ) as $x ) { if ( 'klar' === $x['art'] ) { $k++; } }
			foreach ( mxkt_log() as $d => $e ) { if ( (string) $d < $ab ) { continue; } foreach ( (array) $e as $i => $x ) { if ( is_array( $x ) && ( 'klar' === ( $x['traum'] ?? '' ) || in_array( 'klar', (array) ( $x['erlebt'] ?? array() ), true ) ) ) { $k++; } } }
			$z[] = array( $k >= 1, 'Klarträume in den letzten 30 Tagen (Traumtagebuch oder Check-in): ' . $k . ' von mindestens 1' );
		}
	} elseif ( 'h_p' === $id ) {
		$k = 0; foreach ( mxkt_traeume( 400 ) as $x ) { if ( 'klar' === $x['art'] ) { $k++; } }
		foreach ( mxkt_log() as $d => $e ) { foreach ( (array) $e as $i => $x ) { if ( is_array( $x ) && ( 'klar' === ( $x['traum'] ?? '' ) || in_array( 'klar', (array) ( $x['erlebt'] ?? array() ), true ) ) ) { $k++; } } }
		$z[] = array( $k >= 1, 'Klarträume (Traumtagebuch oder Check-in): ' . $k . ' von mindestens 1' );
	}
	$ok = $z ? true : false; foreach ( $z as $x ) { if ( ! $x[0] ) { $ok = false; } }
	return array( $ok, $z );
}
function mxkt_pruefung_html( $it ) {
	$p = mxkt_prog(); $id = $it['id']; $dn = $p['done'][ $id ] ?? null; $fr = null;
	$h = '<div class="mxk-card mxkt-akt"><p style="margin:0 0 6px"><span class="mxkt-tag">📝 Meilenstein</span></p><h3 style="margin:0 0 6px">' . esc_html( $it['titel'] ) . '</h3><p>' . esc_html( $it['text'] ) . '</p><p class="mxk-small">Das ist keine Prüfung. Es ist ein ehrlicher Blick auf deinen Weg, und du kommst in jedem Fall weiter.</p>';
	if ( $dn ) { return $h . '<p style="font-weight:700;color:#1f7a3d;margin:0">✅ ' . esc_html( $dn['res'] ) . '</p></div>'; }
	$vers = (int) ( $p['pruef'][ $id ] ?? 0 );
	if ( $fr && ! empty( $p['pruef_hinweis'][ $id ] ) ) { $h .= '<p style="padding:10px 12px;border-radius:12px;background:#fff4d6"><b>Noch nicht bestanden:</b> ' . esc_html( $p['pruef_hinweis'][ $id ] ) . '</p>'; }
	if ( $fr ) {
		$h .= '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxkt_pruefung"><input type="hidden" name="id" value="' . esc_attr( $id ) . '">' . wp_nonce_field( 'mxkt', '_wpnonce', true, false );
		foreach ( $fr as $qi => $q ) {
			$h .= '<p style="margin:12px 0 4px;font-weight:700">' . ( $qi + 1 ) . '. ' . esc_html( $q[0] ) . '</p>';
			foreach ( $q[1] as $oi => $ot ) { $h .= '<label style="display:flex;gap:10px;align-items:flex-start;margin:4px 0"><input type="radio" name="a' . (int) $qi . '" value="' . (int) $oi . '" style="width:22px;height:22px;flex:none"> <span>' . esc_html( $ot ) . '</span></label>'; }
		}
		$h .= '<p style="margin:12px 0 0"><button class="mxk-btn" style="width:100%">Meilenstein abschließen</button></p></form>';
	} else {
		list( $ok, $z ) = mxkt_krit( $id );
		foreach ( $z as $x ) { $h .= '<p style="margin:6px 0">' . ( $x[0] ? '✅' : '○' ) . ' ' . esc_html( $x[1] ) . '</p>'; }
		$h .= '<p class="mxk-small">Diese Zahlen kommen aus deinen Check-ins, Notizen und dem Traumtagebuch. Du musst nichts extra eintragen. Sprich gern mit ' . esc_html( mxkt_name() ) . ' darüber, bevor du abschließt.</p>' . mxkt_form( 'mxkt_pruefung', array( 'id' => $id ), 'Meilenstein abschließen' );
	}
	$h .= '<p class="mxk-small" style="margin:8px 0 0"><a href="' . esc_url( mxkt_url( array( 'v' => 'gespraech', 'k' => $id ) ) ) . '">Mit ' . esc_html( mxkt_name() ) . ' über deinen Stand sprechen</a></p>';
	return $h . '</div>';
}
add_action( 'admin_post_mxkt_pruefung', function () {
	mxkt_post_ok(); $id = sanitize_key( $_POST['id'] ?? '' ); $items = mxkt_items();
	if ( ! isset( $items[ $id ] ) || 'pruefung' !== $items[ $id ]['typ'] ) { mxkt_zurueck(); }
	$p = mxkt_prog(); if ( isset( $p['done'][ $id ] ) ) { mxkt_zurueck(); }
	$fr = null; $p['pruef'][ $id ] = (int) ( $p['pruef'][ $id ] ?? 0 ) + 1;
	if ( $fr ) {
		$r = 0; $falsch = array(); foreach ( $fr as $qi => $q ) { if ( isset( $_POST[ 'a' . $qi ] ) && (int) $_POST[ 'a' . $qi ] === (int) $q[2] ) { $r++; } else { $falsch[] = $q[0] . ' ' . $q[3]; } }
		$ok = $r >= count( $fr ) - 1; $res = $r . ' von ' . count( $fr ) . ' richtig';
		if ( ! $ok ) { $p['pruef_hinweis'][ $id ] = $res . '. Das war noch nicht genug. Schau dir diese Punkte nochmal an: ' . implode( ' ', array_slice( $falsch, 0, 3 ) ); }
	} else { list( $ok0, $zk ) = mxkt_krit( $id ); $ok = true; $nok = 0; foreach ( $zk as $x ) { if ( $x[0] ) { $nok++; } } $res = 'Stand: ' . $nok . ' von ' . count( $zk ) . ' Zielen erreicht'; }
	if ( $ok ) { $p['done'][ $id ] = array( 'ts' => time(), 'score' => null, 'res' => 'Abgeschlossen am ' . wp_date( 'j.n.Y' ) . ' (' . $res . ').' ); unset( $p['pruef_hinweis'][ $id ] ); }
	mxkt_prog_save( $p ); mxkt_zurueck( array( 'm' => $ok ? 'bestanden' : 'nichtbest' ) );
} );
// Eine ganze Klasse überspringen (zum Beispiel wenn du schon Erfahrung hast)
add_action( 'admin_post_mxkt_klasse_skip', function () {
	mxkt_post_ok(); $mid = sanitize_key( $_POST['modul'] ?? '' ); $p = mxkt_prog();
	foreach ( mxkt_items() as $id => $it ) { if ( mxkt_kap_von( $id, $it ) === $mid && ! isset( $p['done'][ $id ] ) ) { $p['done'][ $id ] = array( 'ts' => time(), 'score' => null, 'res' => 'Übersprungen.' ); } }
	mxkt_prog_save( $p ); mxkt_zurueck( array( 'v' => 'plan' ) );
} );
// Training abschließen (mit Bewertung), verlängern oder überspringen
add_action( 'admin_post_mxkt_schritt', function () {
	mxkt_post_ok(); $it = mxkt_it_aus_post(); $was = sanitize_key( $_POST['was'] ?? '' ); if ( ! $it ) { mxkt_zurueck(); }
	$p = mxkt_prog(); $p['aktiv'] = array_values( array_diff( (array) ( $p['aktiv'] ?? array() ), 'mehr' === $was ? array() : array( $it['id'] ) ) );
	if ( 'mehr' === $was ) { $p['plus'][ $it['id'] ] = (int) ( $p['plus'][ $it['id'] ] ?? 0 ) + 2; mxkt_prog_save( $p ); mxkt_zurueck( array( 'm' => 'mehr' ) ); }
	if ( 'skip' === $was ) { $p['done'][ $it['id'] ] = array( 'ts' => time(), 'score' => null, 'res' => 'Übersprungen.' ); mxkt_prog_save( $p ); mxkt_zurueck( array( 'm' => 'skip' ) ); }
	if ( 'weiter' === $was && 'training' === $it['typ'] ) { list( $s, $t ) = mxkt_bewerten( $it ); $p['done'][ $it['id'] ] = array( 'ts' => time(), 'score' => $s, 'res' => $t ); mxkt_prog_save( $p ); mxkt_zurueck( array( 'm' => 'weiter' ) ); }
	mxkt_zurueck();
} );
add_action( 'admin_post_mxkt_name', function () {
	mxkt_post_ok(); update_user_meta( get_current_user_id(), 'mxkl_name', mb_substr( sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) ), 0, 30 ) ); mxkt_zurueck( array( 'm' => 'name' ) );
} );
add_action( 'admin_post_mxkt_parallel', function () {
	mxkt_post_ok(); $id = sanitize_key( $_POST['id'] ?? '' ); $was = sanitize_key( $_POST['was'] ?? 'start' ); $p = mxkt_prog(); $l = array_values( array_diff( (array) ( $p['aktiv'] ?? array() ), array( $id ) ) );
	if ( 'start' === $was && mxkt_parallel_ok( $id ) ) { $l[] = $id; }
	$p['aktiv'] = $l; mxkt_prog_save( $p ); mxkt_zurueck( array( 'v' => 'heute', 't' => 'tag', 'm' => 'parallel' ) );
} );
// Kurs ganz neu beginnen: alles wird gesichert, dann beginnt der Unterricht wie bei einem neuen Mitglied
add_action( 'admin_post_mxkt_neustart', function () {
	mxkt_post_ok(); $uid = get_current_user_id();
	if ( empty( $_POST['sicher'] ) ) { mxkt_zurueck( array( 'm' => 'neu0' ) ); }
	$sich = array(); foreach ( mxkt_meta_keys() as $k ) { $v = get_user_meta( $uid, $k, true ); if ( '' !== $v && array() !== $v ) { $sich[ $k ] = $v; } }
	$alt = get_user_meta( $uid, 'mxkl_sicherung', true ); $alt = is_array( $alt ) ? $alt : array();
	if ( $sich ) { $alt[] = array( 'ts' => time(), 'daten' => $sich ); update_user_meta( $uid, 'mxkl_sicherung', array_slice( $alt, -3 ) ); }
	foreach ( mxkt_meta_keys() as $k ) { delete_user_meta( $uid, $k ); }
	update_user_meta( $uid, 'mxkl_neu', current_time( 'Y-m-d' ) );
	mxkt_zurueck( array( 'm' => 'neu' ) );
} );
// Zurücksetzen eines Schritts (zum Beispiel aus Versehen abgeschlossen)
add_action( 'admin_post_mxkt_zurueck', function () {
	mxkt_post_ok(); $id = sanitize_key( $_POST['id'] ?? '' ); $it = mxkt_items()[ $id ] ?? null; if ( ! $it ) { mxkt_zurueck( array( 'v' => 'plan' ) ); }
	$p = mxkt_prog(); unset( $p['done'][ $id ] ); $uid = get_current_user_id();
	if ( 'training' === $it['typ'] ) { // seit 1.981.0: die Übung läuft wieder im Plan und zählt ab Tag 1, frühere Tage bleiben gespeichert
		mxkt_uplan_nochmal( $id ); $p = mxkt_prog();
	} elseif ( 'lektion' === $it['typ'] ) { // seit 1.981.0: von vorn lesen, Fragen und Unterricht bleiben zum Nachlesen
		foreach ( array( 'mxkl_kapok', 'mxkl_kap', 'mxkl_chat' ) as $k ) { $v = get_user_meta( $uid, $k, true ); if ( is_array( $v ) && isset( $v[ $id ] ) ) { unset( $v[ $id ] ); update_user_meta( $uid, $k, $v ); } }
	}
	mxkt_prog_save( $p ); mxkt_zurueck( 'training' === $it['typ'] ? array( 'v' => 'heute', 't' => 'plan' ) : array( 'v' => 'gespraech', 'k' => $id ) );
} );
function mxkt_form( $aktion, $felder, $knopf, $cls = 'mxk-btn' ) {
	$h = '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:inline-block;margin:0 6px 6px 0"><input type="hidden" name="action" value="' . esc_attr( $aktion ) . '">' . wp_nonce_field( 'mxkt', '_wpnonce', true, false );
	foreach ( $felder as $k => $v ) { $h .= '<input type="hidden" name="' . esc_attr( $k ) . '" value="' . esc_attr( $v ) . '">'; }
	return $h . '<button class="' . esc_attr( $cls ) . '">' . esc_html( $knopf ) . '</button></form>';
}

function mxkt_css() {
	return '<style>.mxkt,.mxkt label,.mxkt summary,.mxkt p,.mxkt li{text-align:left!important}'
		. '.mxkt .mxkt-kopf{background:linear-gradient(135deg,#1a1048,#3b1f8f 60%,#6a3fe0);border-radius:20px;padding:18px 20px;margin:0 0 14px}.mxkt .mxkt-kopf,.mxkt .mxkt-kopf *{color:#fff!important}.mxkt .mxkt-kopf small{opacity:.85}'
		. '.mxkt .mxkt-bar{height:10px;border-radius:99px;background:rgba(255,255,255,.25);overflow:hidden;margin:10px 0 4px}.mxkt .mxkt-bar i{display:block;height:100%;background:#f3d27a}'
		. '.mxkt .mxkt-hub{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin:0 0 14px}@media(max-width:560px){.mxkt .mxkt-hub{grid-template-columns:1fr}}.mxkt .mxkt-hub a{display:block;padding:14px;border-radius:16px;background:#120c2e;color:#fff!important;text-decoration:none!important;font-weight:700}.mxkt .mxkt-hub a small{display:block;font-weight:400;color:#cfc8ff;margin-top:3px}'
		. '.mxkt .mxkt-akt{border:2px solid #7c4dff}.mxkt .mxkt-tag{display:inline-block;padding:3px 10px;border-radius:999px;background:#efe9ff;color:#4b2fd0;font-size:13px;font-weight:700;margin:0 6px 6px 0}'
		. '.mxkt .mxkt-ch{display:flex;flex-wrap:wrap;gap:8px}.mxkt .mxkt-ch label{position:relative;cursor:pointer;margin:0}.mxkt .mxkt-ch input{position:absolute;opacity:0;pointer-events:none}.mxkt .mxkt-ch span{display:inline-block;padding:8px 14px;border-radius:999px;border:1px solid #b9a6f5;background:#fff;color:#14112b;font-size:15px;min-width:44px;text-align:center}.mxkt .mxkt-ch input:checked+span{background:linear-gradient(135deg,#7c4dff,#4b2fd0);color:#fff;border-color:#7c4dff;font-weight:700}'
		. '.mxkt label.mxkt-l{display:block;font-weight:700;margin:14px 0 6px}.mxkt textarea,.mxkt input[type=number],.mxkt input[type=text],.mxkt input[type=date]{width:100%;box-sizing:border-box;border-radius:12px;border:1px solid #b9a6f5;padding:10px 12px;font:inherit;background:#fff;color:#14112b}.mxkt input[type=number],.mxkt input[type=date]{width:auto;max-width:200px}.mxkt textarea{min-height:70px}'
		. '.mxkt details.mxkt-m{border-radius:16px;border:1px solid #d9d2f5;background:#faf8ff;color:#14112b;margin:10px 0;padding:0 16px}.mxkt details.mxkt-m[open]{padding-bottom:12px}.mxkt details.mxkt-m>summary{cursor:pointer;list-style:none;display:flex;align-items:center;gap:10px;padding:14px 0;font-weight:800;font-size:16.5px}.mxkt details.mxkt-m>summary::-webkit-details-marker{display:none}.mxkt details.mxkt-m>summary::after{content:"\25BE";margin-left:auto;transition:transform .2s}.mxkt details.mxkt-m[open]>summary::after{transform:rotate(180deg)}'
		. '.mxkt .mxkt-it{display:flex;gap:10px;padding:9px 0;border-top:1px solid #e6e0fa}.mxkt .mxkt-it:first-of-type{border-top:0}.mxkt .mxkt-it a{color:#14112b!important;font-weight:700;text-decoration:none!important}.mxkt .mxkt-it small{display:block;color:#5a567a;font-weight:400}'
		. '.mxkt .mxkt-rang{margin:6px 0;padding:10px 12px;border-radius:12px;background:#fff;border:1px solid #d9d2f5}.mxkt .mxkt-rang b{color:#4b2fd0}'
		. '</style>';
}

function mxkt_unt_nav( $v ) {
	$t = array( 'plan' => '🏫 Mein Kurs', 'uebungen' => '🏋 Übungen', 'notizen' => '📌 Erkenntnisse und Sätze', 'lehrer' => '🧑‍🏫 ' . mxkt_name() );
	$h = '<style>.mxkt-unav{display:flex;gap:8px;flex-wrap:wrap;margin:0 0 14px;padding:10px;border-radius:20px;background:linear-gradient(135deg,#2a1670,#5b34d1);box-shadow:0 4px 14px rgba(43,22,112,.35)}.mxkt .mxkt-unav a{flex:1 1 auto;text-align:center;padding:10px 14px;border-radius:999px;border:1px solid rgba(255,255,255,.28);background:rgba(255,255,255,.12);color:#fff!important;font-weight:800;font-size:15px;text-decoration:none!important}.mxkt .mxkt-unav a.on{background:linear-gradient(135deg,#e9cf86,#d4b46a);color:#2a1670!important;border-color:transparent}</style><nav class="mxkt-unav" aria-label="Mein Unterricht">';
	foreach ( $t as $k => $l ) { $h .= '<a class="' . ( $k === $v ? 'on' : '' ) . '" href="' . esc_url( mxkt_url( array( 'v' => $k ) ) ) . '">' . esc_html( $l ) . '</a>'; }
	return $h . '</nav>';
}

// Seit 1.608.0: ein fester Reiter-Kopf (Start, Mit Luna sprechen, Übungen, Mein Unterricht, Nachtlabor). Ein Klick tauscht nur den Inhalt darunter aus, die Seite lädt nicht neu und man bleibt im Luna-Bereich.
function mxkt_reiter( $v ) {
	$chip = '';
	$akt = mxkt_aktuell();
	if ( $akt ) {
		$plan = mxkt_plan(); $pt = (string) ( $plan[ $akt['modul'] ]['titel'] ?? '' );
		$chip = '<span class="mxkt-chip">' . esc_html( preg_match( '/(Klasse|Kapitel)\s*(\d+)/u', $pt, $mm ) ? $mm[1] . ' ' . $mm[2] : $pt ) . '</span>';
	}
	return '<div class="mxkt-gr"><div><small>Mentor Portal</small><h2>🌙 Klartraum mit ' . esc_html( mxkt_name() ) . '</h2></div>' . $chip . '</div>';
}
// Reiter „Lehrplan“ (seit 1.862.0, schlicht seit 1.862.1): nur Überschriften und darunter die Titel als Aufzählung, wie im Transformations-Lehrplan
// Gesamt-Lehrplan: alle elf Kapitel als Überschriften, darunter jede Lektion mit ihrem ersten Beschreibungssatz (seit 1.946.0 auf dem Stand aller Kapitel).
function mxkt_ausblick() { return array(); } // alle Kapitel geschrieben (Kapitel 11 seit 1.943.0)
function mxkt_neue_kap() { return array( 'kapitel1', 'kapitel2', 'kapitel3', 'kapitel4', 'kapitel5', 'kapitel6', 'kapitel7', 'kapitel8', 'kapitel9', 'kapitel10', 'kapitel11' ); } // Kapitel im neuen Stil
function mxkt_alt_klassen() { return array(); } // Klasse 6 seit 1.933.1 gelöscht (Inhalt in Kapitel 6), Klasse 7 seit 1.934.1 (Inhalt in Kapitel 7), Klasse 8 seit 1.937.1 (Inhalt in Kapitel 8), Klasse 9 seit 1.941.1 (Inhalt in Kapitel 9)
// Admins sehen den ganzen Lehrtext schon auf der Startkarte einer Lektion und können im Lehrplan jede Lektion direkt öffnen (seit 1.946.0)
function mxkt_admin_lehrtext( $k ) {
	if ( ! function_exists( 'mxkt_kap_ist' ) || ! mxkt_kap_ist( $k ) || ! mxkt_kap_admin_lesen() ) { return ''; }
	return mxkt_kap_css() . mxkt_kap_nachlesen( $k, mxkt_kap_stand( $k ) );
}
function mxkt_lehrplan_tab_html() {
	$ic = array( 'kapitel1' => '📚', 'kapitel2' => '📓', 'kapitel3' => '🔍', 'kapitel4' => '🎯', 'kapitel5' => '🌀', 'kapitel6' => '🗂️', 'kapitel7' => '🌙', 'kapitel8' => '✨', 'kapitel9' => '🔮', 'kapitel10' => '👁️', 'kapitel11' => '🌅', 'diagnose' => '🧭', 'grundlagen' => '📚', 'erinnerung' => '📓', 'checks' => '🔍', 'trigger' => '🎯', 'techniken' => '🌀', 'halten' => '🌟', 'anwenden' => '🚀', 'besondere' => '✨' );
	$o = ''; $items = mxkt_items();
	$tn = array( 'lektion' => '📖 Lektion', 'training' => '🏋️ Übung', 'auswertung' => '📊 Auswertung', 'pruefung' => '🏆 Meilenstein' );
	foreach ( mxkt_plan() as $mid => $m ) {
		if ( in_array( $mid, mxkt_alt_klassen(), true ) ) { continue; }
		$o .= '<details class="mxlt-d"><summary><h3>' . ( $ic[ $mid ] ?? '📖' ) . ' ' . esc_html( (string) $m['titel'] ) . '</h3></summary><ul>';
		foreach ( $items as $iid => $it ) {
			// Seit 1.950.0: Übungen stehen nummeriert unter ihrer Lektion (Kapitel der Lektion), nicht mehr einzeln im Kapitel
			if ( 'training' === $it['typ'] && empty( $it['eigen'] ) ) { continue; }
			if ( $it['modul'] !== $mid ) { continue; }
			$t = (string) $it['text']; $k = preg_split( '/(?<=[.!?])\s+/u', $t, 2 ); $k = (string) ( $k[0] ?? '' ); if ( mb_strlen( $k ) > 240 ) { $k = mb_substr( $k, 0, 237 ) . '…'; }
			$ti = '<a href="' . esc_url( 'training' === $it['typ'] ? mxkt_ue_link( $iid ) : mxkt_url( array( 'v' => 'gespraech', 'k' => $iid ) ) ) . '">' . esc_html( (string) $it['titel'] ) . '</a>'; // seit 1.984.0 für alle anklickbar
			$o .= '<li><b>' . ( $it['eigen'] ? '💡 ' : '' ) . $ti . '</b> <em>' . esc_html( $tn[ $it['typ'] ] ?? '🏋️ Übung' ) . ( 'training' === $it['typ'] && (int) $it['tage'] > 0 ? ' · ' . (int) $it['tage'] . ' Tage' : '' ) . '</em>' . ( '' !== $k ? '<span>' . esc_html( $k ) . '</span>' : '' );
			if ( 'lektion' === $it['typ'] ) {
				$ul = ''; foreach ( $items as $uid => $ux ) { if ( 'training' !== $ux['typ'] || ! empty( $ux['eigen'] ) || mxkt_ue_lek( $uid ) !== $iid ) { continue; } $tz = mxkt_ue_tz( $uid, $ux ); $un = '<a href="' . esc_url( mxkt_ue_link( $uid ) ) . '">' . esc_html( mxkt_ue_name( $uid ) ) . '</a>'; $ul .= '<li class="mxlt-ue">' . $un . ' <em>' . $tz[0] . ' ' . esc_html( $tz[1] . ' · ' . mxkt_ue_dauer( $ux ) ) . '</em></li>'; }
				if ( '' !== $ul ) { $o .= '<ul class="mxlt-uel">' . $ul . '</ul>'; }
			}
			$o .= '</li>';
		}
		$o .= '</ul></details>';
	}
	foreach ( mxkt_ausblick() as $c ) { $o .= '<details class="mxlt-d"><summary><h3>🗓️ ' . esc_html( $c[0] ) . ' <em style="font-style:normal;font-size:.8rem;color:#4a3a8a">· wird gebaut</em></h3></summary><ul>'; foreach ( $c[1] as $l ) { $o .= '<li><b>' . esc_html( $l ) . '</b> <em>📖 Lektion</em></li>'; } $o .= '</ul></details>'; }
	$q = 'html body .mxkt.mxkt.mxkt .mxlt ';
	return '<style>' . $q . '{background:#ece6f9;border:1px solid #b7a9e3;border-top:4px solid #d9b95f;color:#1b1530;border-radius:16px;padding:18px 22px;margin:0 0 14px;box-sizing:border-box}' . $q . 'h3{margin:18px 0 6px;font-size:1.15rem;line-height:1.3;color:#1b1530!important;-webkit-text-fill-color:#1b1530!important}' . $q . 'h3:first-child{margin-top:0}' . $q . 'summary{cursor:pointer;list-style:none;display:flex;align-items:center;gap:8px;margin:0}' . $q . 'summary::-webkit-details-marker{display:none}' . $q . 'summary::after{content:"▾";margin-left:auto;color:#4a3a8a;transition:transform .15s}' . $q . 'details[open]>summary::after{transform:rotate(180deg)}' . $q . 'summary h3{margin:10px 0 6px}' . $q . 'details{border-bottom:1px solid #d6cdf0}'
		. $q . 'ul{margin:0;padding:0 0 0 22px;list-style:disc}' . $q . 'li{margin:0 0 8px;font-size:1rem;line-height:1.4;color:#1b1530!important;-webkit-text-fill-color:#1b1530!important;display:list-item}' . $q . 'li a{color:#3b2a8a!important;-webkit-text-fill-color:#3b2a8a!important;text-decoration:underline}' . $q . 'li em{font-style:normal;font-size:.8rem;color:#4a3a8a!important;-webkit-text-fill-color:#4a3a8a!important;margin-left:6px}' . $q . 'li span{display:block;font-size:.88rem;color:#4b4263!important;-webkit-text-fill-color:#4b4263!important}' . $q . 'ul.mxlt-uel{margin:4px 0 2px;padding:0 0 0 18px;list-style:none}' . $q . 'li.mxlt-ue{margin:0 0 3px;font-size:.92rem}</style><div class="mxlt">' . $o . '</div>';
}

// Navigation (seit 1.629.0): fünf Felder. Am Desktop direkt unter dem Titel, am Handy fest unten am Bildschirm.
function mxkt_dock( $v ) {
	$ak = in_array( $v, array( 'heute', 'uebungen', 'nacht' ), true ) ? 'heute' : ( in_array( $v, array( 'pfad', 'plan', 'gespraech', 'lehrplan' ), true ) ? 'gespraech' : ( in_array( $v, array( 'labor', 'weg', 'notizen', 'lehrer' ), true ) ? 'notizen' : ( '' === $v ? 'start' : $v ) ) );
	if ( 'start' === $ak ) { return ''; } // Übersicht: die Kacheln ersetzen die Leiste (seit 1.928.0)
	// seit 1.694.0: fünfter Reiter „Träume deuten“ (Traumdeutung mit Luna)
	$t = array(
		array( 'start', '🌙', 'Start', 'Start', array() ),
		array( 'gespraech', '💬', 'Kurs', 'Kurs', array( 'v' => 'gespraech' ) ),
		array( 'heute', '☀️', 'Training', 'Training', array( 'v' => 'heute' ) ),
		array( 'notizen', '📌', 'Erkenntnisse', 'Erkenntnisse', array( 'v' => 'notizen' ) ),
		array( 'deutung', '🔮', 'Träume deuten', 'Deuten', array( 'v' => 'deutung' ) ),
	);
	$h = '<style>@media(max-width:480px){html body .mxkt.mxkt.mxkt.mxkt .mxkt-rt{grid-template-columns:4fr 4fr 5fr 7fr 4.4fr!important;gap:2px!important}html body .mxkt.mxkt.mxkt.mxkt .mxkt-rt a{flex:1 1 auto!important;min-width:0;padding-left:2px!important;padding-right:2px!important}html body .mxkt.mxkt.mxkt.mxkt .mxkt-rk{font-size:.7rem!important;letter-spacing:-.01em;white-space:nowrap}}@media(max-width:374px){html body .mxkt.mxkt.mxkt.mxkt .mxkt-rt a{padding-left:2px!important;padding-right:2px!important}html body .mxkt.mxkt.mxkt.mxkt .mxkt-rk{font-size:.62rem!important}}</style><nav class="mxkt-rt" aria-label="Klartraum mit ' . esc_attr( mxkt_name() ) . '">';
	foreach ( $t as $x ) { $h .= '<a class="' . ( $x[0] === $ak ? 'on' : '' ) . '" href="' . esc_url( mxkt_url( $x[4] ) ) . '"' . ( $x[0] === $ak ? ' aria-current="page"' : '' ) . '><i aria-hidden="true">' . $x[1] . '</i><span class="mxkt-rl">' . esc_html( $x[2] ) . '</span><span class="mxkt-rk">' . esc_html( $x[3] ) . '</span></a>'; }
	return $h . '</nav>';
}
function mxkt_reiter_css_js() {
	$c = '<style>html body .mxkt.mxkt.mxkt.mxkt{background:#0b0818!important;border:1px solid #8a7440!important;border-radius:22px!important;padding:16px!important;box-shadow:none!important;box-sizing:border-box}.mxkt .mxkt-gr{margin:0 0 12px}.mxkt .mxkt-gr small{display:block;color:#ebd38f!important;-webkit-text-fill-color:#ebd38f!important;font-size:13px;margin:0 0 2px}.mxkt .mxkt-gr h2{margin:0;font-size:1.6rem;line-height:1.2;color:#fff!important;-webkit-text-fill-color:#fff!important}.mxkt .mxkt-rt{display:flex;flex-wrap:wrap;gap:10px;margin:0 0 16px;padding:0;border:0;background:transparent}.mxkt .mxkt-rt a{flex:0 0 auto;display:inline-flex;align-items:center;min-height:0;padding:9px 18px;border-radius:999px;border:1px solid #6b5a30;background:transparent;color:#fff!important;-webkit-text-fill-color:#fff!important;font-weight:600;font-size:.95rem;line-height:1.2;text-decoration:none!important}.mxkt .mxkt-rt a.on{background:#d9b95f;border-color:#d9b95f;color:#1a1405!important;-webkit-text-fill-color:#1a1405!important;font-weight:700}.mxkt.mxkt-lade{opacity:.55;pointer-events:none}html body .mxkt.mxkt.mxkt >h2:not(.x),html body .mxkt.mxkt.mxkt >h3,html body .mxkt.mxkt.mxkt >h4,html body .mxkt.mxkt.mxkt >p,html body .mxkt.mxkt.mxkt >small{color:#ebd38f!important;-webkit-text-fill-color:#ebd38f!important}html body .mxkt.mxkt.mxkt .mxkt-gr h2{color:#fff!important;-webkit-text-fill-color:#fff!important}html body .mxkt.mxkt.mxkt .mxkt-kopf{background:transparent!important;border:1px solid #6b5a30!important;box-shadow:none!important}html body .mxkt.mxkt.mxkt .mxkt-kopf,html body .mxkt.mxkt.mxkt .mxkt-kopf *{color:#f3ead2!important;-webkit-text-fill-color:#f3ead2!important}html body .mxkt.mxkt.mxkt .mxkt-bar{background:#3a3050!important}html body .mxkt.mxkt.mxkt .mxkt-bar i{background:#d9b95f!important}html body .mxkt.mxkt.mxkt .mxk-card,html body .mxkt.mxkt.mxkt details.mxkt-m{background:#e4dcf8!important;border:1px solid #e4dcf8!important;border-radius:16px!important;color:#241a52!important}html body .mxkt.mxkt.mxkt .mxk-card *:not(a):not(.mxk-btn):not(button),html body .mxkt.mxkt.mxkt details.mxkt-m *:not(a):not(.mxk-btn):not(button){color:#241a52!important;-webkit-text-fill-color:#241a52!important}html body .mxkt.mxkt.mxkt .mxk-card h3,html body .mxkt.mxkt.mxkt details.mxkt-m>summary{color:#6a4f10!important;-webkit-text-fill-color:#6a4f10!important}html body .mxkt.mxkt.mxkt .mxk-card .mxk-small,html body .mxkt.mxkt.mxkt .mxk-card small,html body .mxkt.mxkt.mxkt details.mxkt-m small{color:#5d5290!important;-webkit-text-fill-color:#5d5290!important}html body .mxkt.mxkt.mxkt .mxk-card a:not(.mxk-btn),html body .mxkt.mxkt.mxkt details.mxkt-m a:not(.mxk-btn){color:#6a4f10!important;-webkit-text-fill-color:#6a4f10!important;text-decoration:underline!important}html body .mxkt.mxkt.mxkt .mxkt-akt{border:2px solid #b8932f!important}html body .mxkt.mxkt.mxkt .mxk-btn,html body .mxkt.mxkt.mxkt a.mxk-btn,html body .mxkt.mxkt.mxkt button.mxk-btn{background:#d9b95f!important;color:#1a1405!important;-webkit-text-fill-color:#1a1405!important;border:1px solid #b8932f!important;text-decoration:none!important;font-weight:800!important}html body .mxkt.mxkt.mxkt .mxk-btn.mxk-btn2{background:transparent!important;color:#241a52!important;-webkit-text-fill-color:#241a52!important;border:1px solid #6a4f10!important}html body .mxkt.mxkt.mxkt textarea,html body .mxkt.mxkt.mxkt input[type=text],html body .mxkt.mxkt.mxkt input[type=number],html body .mxkt.mxkt.mxkt input[type=date]{background:#f6f2ff!important;border:1px solid #b8a9e6!important;color:#241a52!important}html body .mxkt.mxkt.mxkt .mxkt-ch span{border-color:#b8a9e6!important;background:#f6f2ff!important;color:#241a52!important}html body .mxkt.mxkt.mxkt .mxkt-tag{background:#d9cff5!important;color:#241a52!important}html body .mxkt.mxkt.mxkt .mxkt-it{border-top-color:#cdc1ee!important}html body .mxkt.mxkt.mxkt .mxkt-rang{background:#f6f2ff!important;border-color:#b8a9e6!important}@media(max-width:700px){html body .mxkt.mxkt.mxkt.mxkt{padding:12px!important;border-radius:18px!important}.mxkt .mxkt-gr h2{font-size:1.35rem}.mxkt .mxkt-rt{gap:8px}.mxkt .mxkt-rt a{padding:9px 14px;font-size:.88rem}}</style>';
	$j = '<script>(function(){if(window.mxktNav)return;window.mxktNav=1;var busy=false;
function wurzel(){return document.querySelector(".mxkt")}
function tausche(t,url,push){var d=new DOMParser().parseFromString(t,"text/html"),n=d.querySelector(".mxkt"),R=wurzel();if(!n||!R){location.href=url;return}
R.innerHTML=n.innerHTML;R.querySelectorAll("script").forEach(function(o){var s=document.createElement("script");if(o.src){s.src=o.src}else{s.text=o.textContent}o.parentNode.replaceChild(s,o)});
if(push){try{history.pushState({mxkt:1},"",url)}catch(e){}}var r=R.getBoundingClientRect();if(r.top<0||r.top>window.innerHeight*.6){R.scrollIntoView({block:"start"})}}
function laden(url,opt,push){var R=wurzel();if(busy||!R){location.href=url;return}busy=true;R.classList.add("mxkt-lade");
fetch(url,opt||{credentials:"same-origin",cache:"no-store"}).then(function(r){return r.text().then(function(t){return [t,r.url||url]})}).then(function(x){busy=false;R.classList.remove("mxkt-lade");tausche(x[0],x[1],push)}).catch(function(){busy=false;location.href=url})}
document.addEventListener("click",function(e){var a=e.target.closest&&e.target.closest(".mxkt a[href]");if(!a||e.defaultPrevented||e.button||e.metaKey||e.ctrlKey||e.shiftKey||a.target==="_blank"||a.hasAttribute("download"))return;
var h=a.getAttribute("href");if(!h||h.charAt(0)==="#"||/^(mailto|tel|javascript):/i.test(h))return;var u;try{u=new URL(h,location.href)}catch(x){return}if(u.origin!==location.origin)return;
var c=new URL(location.href);if(u.pathname!==c.pathname||u.searchParams.get("ansicht")!==c.searchParams.get("ansicht")||u.searchParams.get("mp")!==c.searchParams.get("mp")||u.searchParams.get("reihe")!==c.searchParams.get("reihe"))return;e.preventDefault();laden(u.href,null,true)});
document.addEventListener("submit",function(e){var f=e.target;if(!f||!f.closest||!f.closest(".mxkt")||(f.method||"get").toLowerCase()!=="post")return;var ac=f.getAttribute("action")||"";if(ac.indexOf("admin-post.php")<0)return;e.preventDefault();var fd;try{fd=new FormData(f,e.submitter)}catch(x){fd=new FormData(f)}laden(ac,{method:"POST",body:fd,credentials:"same-origin"},true)});
document.addEventListener("click",function(e){var t=e.target;if(!t||!t.closest)return;var nb=t.closest(".mxkt button.mxlu-nb");if(nb){var m=nb.closest(".mxlu-md"),id=nb.getAttribute("data-mxd");m.querySelectorAll(".mxlu-nb").forEach(function(x){x.classList.toggle("on",x===nb)});m.querySelectorAll(".mxlu-pn").forEach(function(x){x.classList.toggle("on",x.getAttribute("data-mxd")===id)});return}var ph=t.closest(".mxkt button.mxlu-ph");if(ph){var p=ph.parentNode,md=p.closest(".mxlu-md");if(md&&!md.classList.contains("mxlu-solo")&&window.matchMedia("(min-width:900px)").matches)return;if(p.classList.contains("mxlu-dz")){p.classList.remove("mxlu-dz")}else{p.classList.toggle("on")}}});window.addEventListener("popstate",function(){if(wurzel()&&document.querySelector(".mxkt-rt"))laden(location.href,null,false)})})();</script>';
	return $c . mxkt_l_css() . mxkt_baukasten_css() . mxkt_flieder_css() . $j;
}
// Rechte Inhaltsflächen überall hell in Flieder (seit 1.631.0): links dunkel zum Wählen, rechts hell zum Lesen. Kommt als allerletztes Stylesheet.
function mxkt_flieder_css() {
	$q = 'html body .mxkt.mxkt.mxkt.mxkt.mxkt.mxkt ';
	$t = '#241a4a'; $m = '#5d5290'; $a = '#4a3a8a'; $r = '#c4b8ec'; $i = '#f8f5fe';
	$tx = '!important;-webkit-text-fill-color:';
	$f = array(
		$q . '.mxlu-pn:not(.mxlg-pn),' . $q . '.mxnm-p.on,' . $q . '.mxlg-r.mxlg-r>.mxk-card{background:#ece6f9!important;border:1px solid ' . $r . '!important;border-top:4px solid #d9b95f!important;border-radius:16px!important;color:' . $t . '!important;box-shadow:none!important}',
		$q . '.mxnm-p.on{padding:14px 16px 16px;margin:0 0 12px}',
		$q . '.mxlu-pn:not(.mxlg-pn) :is(.mxlu-pb,.mxlu-t,.mxlu-tx,.mxlu-ck,.mxlu-zg,p,li,label,span,b,h3,h4,div):not(a):not(.mxk-btn):not(button):not(.mxlu-bt):not(.mxlu-d){color:' . $t . $tx . $t . '!important}',
		$q . '.mxnm-p.on :is(p,li,label,span,b,h3,h4,div,small,summary):not(a):not(.mxk-btn):not(button):not(.mxnm-kt *):not(.mxnm-fxt *){color:' . $t . $tx . $t . '!important}',
		$q . '.mxlu-pn:not(.mxlg-pn) :is(.mxlu-k,.mxk-small,.mxlu-t small,.mxlu-ak,small){color:' . $m . $tx . $m . '!important}',
		$q . '.mxnm-p.on :is(.mxnm-k,.mxk-small,small){color:' . $m . $tx . $m . '!important}',
		$q . '.mxlu-pn:not(.mxlg-pn) button.mxlu-ph,' . $q . '.mxlu-pn:not(.mxlg-pn) button.mxlu-ph b{color:' . $t . $tx . $t . '!important}',
		$q . '.mxlu-pn:not(.mxlg-pn) button.mxlu-ph em{background:#d8cff2!important;color:' . $a . $tx . $a . '!important}',
		$q . '.mxlu-pn:not(.mxlg-pn) .mxlu-pf{border-color:' . $a . '!important;background:transparent!important}',
		$q . '.mxlu-pn:not(.mxlg-pn) .mxlu-kl{color:' . $a . $tx . $a . '!important}',
		$q . '.mxlu-pn:not(.mxlg-pn) .mxlu-r{border-top-color:#d3c9f0!important}',
		$q . '.mxlu-pn:not(.mxlg-pn) .mxlu-r.mxlu-an{background:rgba(122,103,200,.14)!important}',
		$q . '.mxlu-pn:not(.mxlg-pn) a:not(.mxlu-bt):not(.mxk-btn),' . $q . '.mxnm-p.on a:not(.mxk-btn):not(.mxkp-b){color:' . $a . $tx . $a . '!important;text-decoration:underline!important;font-weight:700}',
		$q . '.mxlu-u>summary,' . $q . '.mxnm-d>summary{color:' . $a . $tx . $a . '!important}',
		$q . '.mxlu-pn:not(.mxlg-pn) :is(.mxk-card,.mxkt-hk,.mxlu-w,.mxlu-leer,.mxkt-rang,.mxkp,.mxlu-sel),' . $q . '.mxnm-p.on :is(.mxk-card,.mxkt-hk,.mxnm-cd,.mxnm-kt,.mxnm-st>li){background:' . $i . '!important;border:1px solid ' . $r . '!important;border-radius:14px!important;color:' . $t . '!important;box-shadow:none!important}',
		$q . '.mxlu-pn:not(.mxlg-pn) .mxk-card,' . $q . '.mxlu-pn:not(.mxlg-pn) .mxkt-hk{border-top:1px solid ' . $r . '!important}',
		$q . '.mxlu-pn:not(.mxlg-pn) .mxk-btn.mxk-btn2,' . $q . '.mxnm-p.on .mxk-btn.mxk-btn2{background:transparent!important;color:' . $a . $tx . $a . '!important;border:1px solid #7a67c8!important}',
		$q . '.mxlu-pn:not(.mxlg-pn) :is(textarea,input:not([type=checkbox]):not([type=radio]),select),' . $q . '.mxnm-p.on :is(textarea,input:not([type=checkbox]):not([type=radio]),select){background:#fff!important;color:' . $t . $tx . $t . '!important;border:1px solid #b7a9e3!important}',
		/* Gesprächsseite: Chat-Karte hell */
		$q . '.mxlg-r.mxlg-r .mxk-card *:not(a):not(.mxk-btn):not(button){color:' . $t . $tx . $t . '!important}',
		$q . '.mxlg-r.mxlg-r .mxk-card :is(.mxk-small,small){color:' . $m . $tx . $m . '!important}',
		$q . '.mxlg-r.mxlg-r .mxk-card h3:not(.x),' . $q . '.mxlg-r.mxlg-r .mxk-card .mxtf-step,' . $q . '.mxlg-r.mxlg-r .mxk-card a:not(.mxk-btn){color:' . $a . $tx . $a . '!important}',
		$q . '.mxlg-r.mxlg-r .mxk-card .mxk-btn.mxk-btn2{background:transparent!important;color:' . $a . $tx . $a . '!important;border:1px solid #7a67c8!important}',
		$q . '.mxlg-r.mxlg-r .mxk-card :is(.mxlg-th,.mxkt-rang,.mxtf-panel,.mxtf-faden,.mxtf-k){background:' . $i . '!important;border:1px solid ' . $r . '!important;color:' . $t . '!important}',
		$q . '.mxlg-r.mxlg-r .mxk-card .mxtf-k.on{background:#d9b95f!important;border-color:#d9b95f!important;color:#1a1405!important}',
		$q . '.mxlg-r.mxlg-r .mxk-card .mxtf-m.a{background:#fff!important;border:1px solid ' . $r . '!important;color:' . $t . $tx . $t . '!important}',
		$q . '.mxlg-r.mxlg-r .mxk-card .mxtf-in{background:' . $i . '!important;border:1px solid ' . $r . '!important}',
		$q . '.mxlg-r.mxlg-r .mxk-card textarea:not(.x){background:#fff!important;border:1px solid #b7a9e3!important;color:' . $t . $tx . $t . '!important;caret-color:' . $a . '}',
		$q . '.mxlg-r.mxlg-r .mxk-card .mxtf-chips button{background:#fff!important;border:1px solid #b7a9e3!important;color:' . $t . $tx . $t . '!important}',
		$q . '.mxlg-r.mxlg-r .mxk-card .mxtf-m.u,' . $q . '.mxlg-r.mxlg-r .mxk-card .mxtf-m.u *{color:#1a1405!important;-webkit-text-fill-color:#1a1405!important}',
		$q . '.mxlg-r.mxlg-r .mxk-card .mxk-btn:not(.mxk-btn2){color:#1a1405!important;-webkit-text-fill-color:#1a1405!important}',
		$q . '.mxnm-p.on :is(button,a):not(.mxk-btn):not(.mxkp-b):not(.mxnm-b):not([data-t]):not(.mxnm-tb button){background:#fff!important;color:' . $a . $tx . $a . '!important;border:1px solid #7a67c8!important}',
		$q . '.mxnm-p.on button.mxnm-b:not(.zwei){background:#d9b95f!important;border:1px solid #b8932f!important;color:#1a1405!important;-webkit-text-fill-color:#1a1405!important}',
		$q . '.mxnm-p.on button.mxnm-b.zwei{background:#fff!important;border:1px solid #7a67c8!important;color:' . $a . $tx . $a . '!important}',
		$q . '.mxnm-p.on button[type=submit],' . $q . '.mxnm-p.on .mxk-btn:not(.mxk-btn2){color:#1a1405!important;-webkit-text-fill-color:#1a1405!important}',
		$q . ':is(.mxnm-p.on,.mxlu-pn:not(.mxlg-pn),.mxlg-r.mxlg-r .mxk-card) :is(textarea,input)::placeholder{color:#8a7fb8!important;-webkit-text-fill-color:#8a7fb8!important;opacity:1}',
		$q . '.mxnm-d>summary{color:#ebd38f!important;-webkit-text-fill-color:#ebd38f!important}',
		$q . '.mxst-d{display:grid!important;grid-template-columns:minmax(0,1fr) auto;align-items:center;gap:6px 18px;padding:10px 16px!important;margin:0 0 12px!important}',
		$q . '.mxst-dk{display:flex!important;align-items:center;gap:12px;margin:0!important}' . $q . '.mxst-dk>span{font-size:1.6rem;line-height:1}' . $q . '.mxst-dk b{display:block;font-size:1.05rem!important;line-height:1.2}' . $q . '.mxst-dk small{display:block;font-size:.84rem!important;margin:2px 0 0!important}',
		$q . '.mxst-kv{display:flex!important;align-items:flex-end;gap:8px;margin:0!important;height:auto!important;min-height:0!important}' . $q . '.mxst-kv>div{display:flex;flex-direction:column;align-items:center;justify-content:flex-end;width:16px;min-height:0!important;height:auto!important}' . $q . '.mxst-kv i{width:14px!important}' . $q . '.mxst-kv u{font-size:.6rem!important;line-height:1}',
		$q . '.mxst-dn{grid-column:1/-1;margin:0!important;font-size:.76rem!important;opacity:.8}' . $q . '.mxst-dm{grid-column:1/-1}',
		$q . '.mxnm-p.on :is(.mxnm-kt,.mxnm-fxt) :is(b,h3,h4,p,span,div,small,li,strong):not(a):not(.mxk-btn):not(button){color:' . $t . $tx . $t . '!important}' . $q . '.mxnm-p.on :is(.mxnm-kt,.mxnm-fxt) :is(small,.mxk-small,.mxnm-k){color:' . $m . $tx . $m . '!important}' . $q . '.mxnm-p.on :is(.mxnm-kt,.mxnm-fxt)>b{color:' . $t . $tx . $t . '!important}',
		$q . '.mxnm-p.on .mxnm-kt a:not(.mxk-btn){display:block;padding:9px 12px;border-radius:12px;border:1px solid #7a67c8;background:#fff;text-decoration:none!important}',
		$q . '.mxnm-p.on .mxnm-tk{display:grid!important;grid-template-columns:repeat(3,minmax(0,1fr))!important;gap:6px!important;margin:6px 0 0!important}' . $q . '.mxnm-p.on .mxnm-tk button{position:relative;min-height:0!important;padding:9px 22px 9px 10px!important;max-width:100%;overflow-wrap:anywhere;background:#fff!important;border:1px solid #7a67c8!important;border-radius:12px 12px 0 0!important;color:#4a3a8a!important}' . $q . '.mxnm-p.on .mxnm-tk button::after{content:"";position:absolute;right:9px;top:50%;width:7px;height:7px;margin-top:-6px;border-right:2px solid #7a67c8;border-bottom:2px solid #7a67c8;transform:rotate(45deg)}' . $q . '.mxnm-p.on .mxnm-tk button b{font-size:.9rem!important;color:inherit!important;-webkit-text-fill-color:inherit!important}' . $q . '.mxnm-p.on .mxnm-tk button small{font-size:.72rem!important;overflow-wrap:anywhere;color:#5d5290!important;-webkit-text-fill-color:#5d5290!important}' . $q . '.mxnm-p.on .mxnm-tk button.on{background:#d9b95f!important;border-color:#b8932f!important}' . $q . '.mxnm-p.on .mxnm-tk button.on::after{border-color:#1a1405;transform:rotate(-135deg);margin-top:-2px}' . $q . '.mxnm-p.on .mxnm-tk button.on :is(b,small){color:#1a1405!important;-webkit-text-fill-color:#1a1405!important}',
		$q . '.mxnm-p.on.on .mxnm-tk button[data-t].on{background:#d9b95f!important;border-color:#b8932f!important}' . $q . '.mxnm-p.on.on .mxnm-tk button[data-t].on :is(b,small){color:#1a1405!important;-webkit-text-fill-color:#1a1405!important}',
		$q . '.mxnm-p.on .mxnm-tc{margin:0 0 10px;padding:12px 14px;border:1px solid #b8932f;border-top:0;border-radius:0 0 14px 14px;background:#f8f5fe}' . $q . '.mxnm-p.on .mxnm-tt{margin:0 0 2px;font-weight:800}' . $q . '.mxnm-p.on .mxnm-pg{margin:0 0 6px;font-size:.8rem;font-weight:700;color:#4a3a8a!important;-webkit-text-fill-color:#4a3a8a!important}' . $q . '.mxnm-p.on .mxnm-ok{margin:8px 0 0;padding:9px 12px;border-radius:12px;background:#e3f0df;font-weight:700}' . $q . '.mxnm-p.on .mxnm-sl li.ok{opacity:.55;text-decoration:line-through}',
		$q . '.mxnm-md{display:grid;grid-template-columns:minmax(230px,280px) minmax(0,1fr);gap:14px;align-items:start}' . $q . '.mxnm-pa{min-width:0}' . $q . '.mxnm-nv{display:flex;flex-direction:column;gap:6px}',
		$q . '.mxnm-nl{margin:0 0 2px!important;color:#ebd38f!important;-webkit-text-fill-color:#ebd38f!important;font-size:.72rem!important;font-weight:800;letter-spacing:.06em;text-transform:uppercase;opacity:1!important}' . $q . '.mxnm-nx+.mxnm-nl,' . $q . '.mxnm-ns+.mxnm-nl{margin-top:10px!important}',
		/* Schritte: Zeitleiste mit Nummern */
		$q . '.mxnm-ns{position:relative;display:flex;flex-direction:column;gap:2px;padding:2px 0}' . $q . '.mxnm-ns::before{content:"";position:absolute;left:19px;top:22px;bottom:22px;width:2px;background:#6b5a30}',
		$q . '.mxnm-ns button{position:relative;display:flex;align-items:center;gap:12px;width:100%;margin:0;padding:8px 10px;border:0!important;background:transparent!important;border-radius:14px;text-align:left;cursor:pointer;color:#fff!important;box-shadow:none}' . $q . '.mxnm-ns button i{flex:none;width:20px;height:20px;box-sizing:content-box;border-radius:50%;border:2px solid #d9b95f;background:#0b0818;display:flex;align-items:center;justify-content:center;font-style:normal;font-weight:800;font-size:.8rem;color:#ebd38f!important;-webkit-text-fill-color:#ebd38f!important;padding:1px}',
		$q . '.mxnm-ns button span{display:block}' . $q . '.mxnm-ns button b{display:block;font-size:1rem;color:#fff!important;-webkit-text-fill-color:#fff!important}' . $q . '.mxnm-ns button small{display:block;font-size:.78rem;color:#cdbf94!important;-webkit-text-fill-color:#cdbf94!important}',
		$q . '.mxnm-ns button.on{background:rgba(217,185,95,.14)!important}' . $q . '.mxnm-ns button.fertig i{background:#ebd38f!important;border-color:#ebd38f!important;color:#1a1405!important;-webkit-text-fill-color:#1a1405!important}' . $q . '.mxnm-ns button.on i{background:#d9b95f;color:#1a1405!important;-webkit-text-fill-color:#1a1405!important}' . $q . '.mxnm-ns button.on b{color:#ebd38f!important;-webkit-text-fill-color:#ebd38f!important}',
		/* Immer verfügbar: Kacheln */
		$q . '.mxnm-nx{display:flex;flex-direction:column;gap:6px}' . $q . '.mxnm-nx button{display:flex;align-items:center;gap:10px;width:100%;margin:0;padding:9px 12px;border-radius:14px;border:1px solid #6b5a30!important;background:#120c2e!important;text-align:left;cursor:pointer;box-shadow:none;min-height:0}' . $q . '.mxnm-nx button u{flex:none;text-decoration:none;font-size:1.15rem;line-height:1}' . $q . '.mxnm-nx button span{display:block}' . $q . '.mxnm-nx button b{display:block;font-size:.92rem;color:#fff!important;-webkit-text-fill-color:#fff!important}' . $q . '.mxnm-nx button small{display:block;font-size:.76rem;color:#cdbf94!important;-webkit-text-fill-color:#cdbf94!important}' . $q . '.mxnm-nx button.on{background:#d9b95f!important;border-color:#d9b95f!important}' . $q . '.mxnm-nx button.on b,' . $q . '.mxnm-nx button.on small{color:#1a1405!important;-webkit-text-fill-color:#1a1405!important}',
		$q . '.mxnm-tb.mxnm-sp{grid-template-columns:repeat(3,minmax(0,1fr))!important;margin:-4px 0 12px!important}' . $q . '.mxnm-tb.mxnm-sp button{min-height:0!important;padding:8px 12px!important;flex-direction:row!important;align-items:center!important;flex-wrap:wrap;gap:2px 8px!important;font-size:.9rem!important;border-radius:12px!important}' . $q . '.mxnm-tb.mxnm-sp button small{font-size:.74rem!important}',
		$q . '.mxnm-2{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:8px 28px;align-items:start}' . $q . '.mxnm-2 h3{margin-top:0!important}' . $q . '.mxnm-p.on .mxnm-gr{font-size:1.25rem!important;margin:8px 0!important}',
		$q . '.mxnm-tr{display:grid;grid-template-columns:1fr 1fr;gap:8px}' . $q . '.mxnm-tr .mxnm-b{min-height:48px!important;font-size:1rem!important;margin-top:6px!important}' . $q . '.mxnm-cd{font-size:2.4rem!important;margin:6px 0!important;font-variant-numeric:tabular-nums}',
		$q . '.mxnm-p textarea{min-height:130px!important;font-size:1rem!important}' . $q . '.mxnm-p textarea.mxnm-kurz{min-height:84px!important}' . $q . '.mxnm-p .mxnm-b{min-height:48px!important;font-size:1rem!important}' . $q . '.mxnm-p select{font-size:1rem!important;padding:10px 12px!important}' . $q . '.mxnm-z{padding:7px 0!important;font-size:.95rem!important}',
		$q . '.mxnm-sl li{font-size:1rem!important;padding:9px 0!important;line-height:1.4!important}' . $q . '.mxnm-sl li>span{width:26px!important;height:26px!important;font-size:.85rem!important;flex:none}',
		'@media(min-width:900px){' . $q . '.mxlm{display:none!important}' . $q . '.mxlg-l{display:block!important}' . $q . '.mxlg-r{display:block!important}}',
		'@media(max-width:899px){' . $q . '.mxlg-l{display:none!important}' . $q . '.mxlm{display:block!important;order:0;margin:0 0 10px}' . $q . '.mxlm-tg{display:flex;align-items:center;gap:10px;width:100%;margin:0;padding:12px 14px;border-radius:16px;border:1px solid ' . $r . ';border-top:4px solid #d9b95f;background:#ece6f9;font:inherit;text-align:left;cursor:pointer;box-shadow:none}' . $q . '.mxlm-tg .mxlm-t{flex:1;min-width:0;display:block}' . $q . '.mxlm-tg small{display:block;font-size:.76rem;font-weight:600;color:' . $m . $tx . $m . '!important}' . $q . '.mxlm-tg b{display:block;font-size:1rem;line-height:1.25;color:' . $t . $tx . $t . '!important}' . $q . '.mxlm-tg em{flex:none;font-style:normal;font-size:.78rem;font-weight:700;padding:2px 10px;border-radius:99px;background:#d8cff2;color:' . $a . $tx . $a . '!important}' . $q . '.mxlm-tg i{flex:none;font-style:normal;color:' . $a . $tx . $a . '!important;transition:transform .2s}' . $q . '.mxlm.auf .mxlm-tg i{transform:rotate(180deg)}' . $q . '.mxlm-b{display:none!important;margin:6px 0 0;padding:8px;border-radius:16px;border:1px solid ' . $r . ';background:#ece6f9}' . $q . '.mxlm.auf .mxlm-b{display:block!important}' . $q . '.mxlm-r{display:flex;align-items:center;gap:10px;margin:0 0 6px;padding:10px 12px;border-radius:12px;background:' . $i . ';border:1px solid ' . $r . ';text-decoration:none!important}' . $q . '.mxlm-r.an{border-color:#d9b95f;box-shadow:inset 3px 0 0 #d9b95f}' . $q . '.mxlm-r.zu{opacity:.55}' . $q . '.mxlm-i{flex:none;width:22px;text-align:center}' . $q . '.mxlm-r .mxlm-t{display:block;min-width:0}' . $q . '.mxlm-r b{display:block;font-size:.95rem;line-height:1.25;color:' . $t . $tx . $t . '!important;text-decoration:none!important}' . $q . '.mxlm-r small{display:block;font-size:.78rem;color:' . $m . $tx . $m . '!important}' . $q . '.mxlm-bts{display:grid;grid-template-columns:1fr 1fr;gap:8px;margin:0 0 8px}' . $q . 'a.mxlm-bt{display:flex;align-items:center;justify-content:center;gap:8px;padding:8px 10px;border-radius:99px;border:1px solid #b8932f;background:#d9b95f;text-align:center;text-decoration:none!important}' . $q . 'a.mxlm-bt.an{border-color:#ebd38f;background:#ebd38f}' . $q . 'a.mxlm-bt span{font-size:1.05rem;line-height:1}' . $q . 'a.mxlm-bt b{font-size:.88rem;line-height:1.2;color:#1a1405!important;-webkit-text-fill-color:#1a1405!important;text-decoration:none!important}' . $q . 'details.mxlm-k{margin:0 0 6px}' . $q . 'details.mxlm-k>summary{display:flex;align-items:center;gap:10px;padding:10px 12px;border-radius:12px;background:#d8cff2;cursor:pointer;list-style:none}' . $q . 'details.mxlm-k>summary::-webkit-details-marker{display:none}' . $q . 'details.mxlm-k>summary .mxlm-t{flex:1;min-width:0}' . $q . 'details.mxlm-k>summary b{display:block;font-size:.95rem;color:' . $t . $tx . $t . '!important}' . $q . 'details.mxlm-k>summary small{display:block;font-size:.78rem;color:' . $m . $tx . $m . '!important}' . $q . 'details.mxlm-k>summary em{font-style:normal;font-size:.78rem;font-weight:700;color:' . $a . $tx . $a . '!important}' . $q . 'details.mxlm-k>.mxlm-r{margin:6px 0 0 10px}' . $q . '.mxlg{display:block!important;grid-template-columns:none!important}' . $q . '.mxlm,' . $q . '.mxlm-tg,' . $q . '.mxlm-b{width:100%!important;max-width:none!important;min-width:0;margin-left:0!important;margin-right:0!important;box-sizing:border-box;grid-column:1/-1}' . $q . '.mxlm-tg{display:flex!important}' . $q . '.mxlm:not(.auf) .mxlm-b{display:none!important}' . $q . '.mxlm.auf .mxlm-b{display:block!important}' . $q . '.mxlm.start .mxlm-tg{display:none!important}' . $q . '.mxlm.start .mxlm-b{margin:0}' . $q . '.mxlm.start~.mxlg-r{display:none!important}}',
		'@media(max-width:899px){' . $q . '.mxnm-md{grid-template-columns:1fr}' . $q . '.mxnm-ns{flex-direction:row;gap:6px}' . $q . '.mxnm-ns::before{display:none}' . $q . '.mxnm-ns button{flex:1;flex-direction:column;gap:4px;padding:8px 4px;text-align:center;border:1px solid #6b5a30!important;background:#120c2e!important}' . $q . '.mxnm-ns button small{display:none}' . $q . '.mxnm-ns button.on{background:#d9b95f!important}' . $q . '.mxnm-ns button.on b{color:#1a1405!important;-webkit-text-fill-color:#1a1405!important}' . $q . '.mxnm-nx{display:grid!important;grid-template-columns:repeat(4,minmax(0,1fr));gap:6px}' . $q . '.mxnm-nx button{min-width:0;overflow:hidden}' . $q . '.mxnm-nx button b{font-size:.74rem!important;overflow-wrap:anywhere;hyphens:auto}' . $q . '.mxnm-nx button{flex:1;flex-direction:column;gap:2px;padding:8px 4px;text-align:center}' . $q . '.mxnm-2{grid-template-columns:1fr}' . $q . '.mxnm-tb.mxnm-sg{grid-template-columns:repeat(3,minmax(0,1fr))!important;gap:6px!important}' . $q . '.mxnm-tb.mxnm-sg button{min-height:0!important;padding:9px 8px!important;font-size:.82rem!important;text-align:center;align-items:center!important}' . $q . '.mxnm-tb.mxnm-sg button small{display:none}' . $q . '.mxlu-pn{display:block}' . $q . '.mxst-d{grid-template-columns:1fr}' . $q . '.mxst-kv{justify-content:flex-start}}',
	);
	return '<style>' . implode( '', $f ) . '</style>';
}
// Gemeinsamer Baukasten für alle Luna-Reiter (seit 1.626.0). Er kommt als letztes Stylesheet und gleicht Farben, Kacheln, Karten, Knöpfe und Abstände an.
// Regel: dunkel = Navigation und Übersicht, Creme = Lesen und Eingeben, pro Seite ein goldener Hauptknopf, alles andere dünn umrandet.
function mxkt_baukasten_css() {
	$q = 'html body .mxkt.mxkt.mxkt.mxkt ';
	$k = 'html body .mxkt.mxkt.mxkt.mxkt';
	$kachel = $q . '.mxst-t,' . $q . '.mxnm-tb button';
	$hk = ':is(.mxk-card,details.mxkt-m,.mxkt-hk):not(.mxlg-r *)';
	return '<style id="mxkt-baukasten">'
	. $k . '{--g:#d9b95f;--gl:#ebd38f;--ln:#6b5a30;--ti:#110d26;--cr:#ece6f9;--ct:#241a4a;--cg:#4a3a8a;--mu:#cdbf94}'
	/* Kopf: Titel links, Klasse rechts */
	. $q . '.mxkt-gr{display:flex;align-items:flex-end;justify-content:space-between;gap:10px;margin:0 0 12px}'
	. $q . '.mxkt-gr small{display:block;margin:0 0 2px;font-size:11.5px;letter-spacing:.08em;text-transform:uppercase;color:var(--gl)!important;-webkit-text-fill-color:var(--gl)!important}'
	. $q . '.mxkt-gr h2{margin:0;font-size:1.45rem;line-height:1.2}'
	. $q . '.mxkt-chip{flex:none;padding:5px 12px;border-radius:999px;border:1px solid var(--ln);color:var(--gl)!important;-webkit-text-fill-color:var(--gl)!important;font-size:.82rem;font-weight:700;white-space:nowrap}'
	/* Navigation: fünf Felder. Desktop direkt unter dem Titel, Handy fest unten am Bildschirm */
	. $q . '.mxkt-rt{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:4px;margin:0 0 14px;padding:5px;border-radius:20px;border:1px solid var(--ln);background:rgba(12,9,30,.95)}'
	. $q . '.mxkt-rt a{display:flex;flex-direction:row;align-items:center;justify-content:center;gap:7px;min-width:0;padding:10px 6px;border-radius:15px;border:0;background:transparent;color:#cdbf94!important;-webkit-text-fill-color:#cdbf94!important;font-weight:600;font-size:.82rem;line-height:1.1;text-align:center;white-space:nowrap;text-decoration:none!important}'
	. $q . '.mxkt-rt a i{font-style:normal;font-size:1.15rem;line-height:1}'
	. $q . '.mxkt-rt a .mxkt-rl{display:block}' . $q . '.mxkt-rt a .mxkt-rk{display:none}'
	. $q . '.mxkt-rt a.on{background:var(--g);color:#1a1405!important;-webkit-text-fill-color:#1a1405!important;font-weight:800}'
	. '@media(max-width:700px){' . $q . '.mxkt-rt{position:static;margin:0 0 10px;gap:2px;padding:5px 4px;border-radius:18px}' . $q . '.mxkt-rt a{flex-direction:column;gap:2px;padding:7px 2px;font-size:.68rem}' . $q . '.mxkt-rt a i{font-size:1.3rem}' . $q . '.mxkt-rt a .mxkt-rl{display:none}' . $q . '.mxkt-rt a .mxkt-rk{display:block;font-size:clamp(.54rem,2.75vw,.68rem);letter-spacing:-.01em}' . $q . '.mxkt-gr h2{font-size:1.2rem}}'
	/* Nachthimmel hinter allem */
	. $k . '{background-color:#0b0818!important;background-image:radial-gradient(120% 45% at 50% 0%,#1a1440 0%,rgba(11,8,24,0) 70%),radial-gradient(1.2px 1.2px at 12% 18%,#fff 60%,transparent),radial-gradient(1px 1px at 82% 12%,#fff 60%,transparent),radial-gradient(1px 1px at 68% 40%,#fff 55%,transparent),radial-gradient(1.2px 1.2px at 28% 62%,#fff 55%,transparent),radial-gradient(1px 1px at 90% 78%,#fff 55%,transparent),radial-gradient(1px 1px at 8% 90%,#fff 55%,transparent)!important}'
	/* Start: ein Bildschirm */
	. $q . '.mxor{position:relative;max-width:620px;height:318px;margin:0 auto}'
	. $q . '.mxor-mond{position:absolute;left:50%;top:50%;width:190px;height:190px;margin:-95px 0 0 -95px}' . $q . '.mxor-mond svg{display:block;width:100%;height:100%}'
	. $q . '.mxor-tx{position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center}' . $q . '.mxor-tx b{font-size:1.05rem;color:#2a1f08!important;-webkit-text-fill-color:#2a1f08!important}' . $q . '.mxor-tx small{font-size:.8rem;font-weight:700;color:#4a3a14!important;-webkit-text-fill-color:#4a3a14!important}'
	. $q . 'a.mxor-s{box-sizing:border-box;position:absolute;display:flex;flex-direction:column;gap:2px;width:44%;max-width:230px;margin:0;padding:10px 12px;border-radius:16px;border:1px solid var(--ln)!important;background:rgba(17,13,38,.94)!important;text-decoration:none!important;text-align:left;box-shadow:none!important}'
	. $q . '.mxor-s b{display:block;font-size:.95rem;color:#f3ead2!important;-webkit-text-fill-color:#f3ead2!important}' . $q . '.mxor-s b i{font-style:normal;margin-right:6px}' . $q . '.mxor-s small{font-size:.76rem;line-height:1.3;color:var(--mu)!important;-webkit-text-fill-color:var(--mu)!important}'
	. $q . '.mxor-ol{left:0;top:0}' . $q . '.mxor-or{right:0;top:0}' . $q . '.mxor-ul{left:0;bottom:0}' . $q . '.mxor-ur{right:0;bottom:0}'
	. $q . '.mxor-nx{margin:8px 0 0;text-align:center;font-size:.85rem;color:var(--mu)!important;-webkit-text-fill-color:var(--mu)!important}'
	. $q . '.mxor-se{margin:6px 0 0;text-align:center;font-size:.82rem;color:var(--gl)!important;-webkit-text-fill-color:var(--gl)!important}'
	. $q . 'a.mxst-go{max-width:520px;margin:12px auto 0!important}'
	. '@media(max-width:420px){' . $q . '.mxor{height:296px}' . $q . '.mxor-mond{width:160px;height:160px;margin:-80px 0 0 -80px}' . $q . 'a.mxor-s{width:46%;padding:8px 10px}' . $q . '.mxor-s small{font-size:.7rem}}'
	/* Mondpfad als Menü links in Lehrplan & Luna */
	. $q . 'details.mxlg-kl{position:relative;margin:0 0 6px;padding:0 0 0 2px;border:0!important;border-radius:0;background:transparent!important}'
	. $q . 'details.mxlg-kl::before{content:"";position:absolute;left:21px;top:44px;bottom:-8px;width:0;border-left:1.5px dotted #6b5a30}' . $q . 'details.mxlg-kl:last-of-type::before{display:none}'
	. $q . 'details.mxlg-kl>summary{display:flex;align-items:center;gap:10px;padding:6px 8px 6px 0;list-style:none;cursor:pointer;border-radius:16px}' . $q . 'details.mxlg-kl>summary::-webkit-details-marker{display:none}'
	. $q . 'details.mxlg-kl>summary::after{display:none}'
	. $q . 'details.mxlg-kl.akt>summary{background:var(--g);box-shadow:none}' . $q . 'details.mxlg-kl.akt>summary .mxpf-t b,' . $q . 'details.mxlg-kl.akt>summary .mxpf-t small,' . $q . 'details.mxlg-kl.akt>summary em{color:#1a1405!important;-webkit-text-fill-color:#1a1405!important}'
	. $q . 'details.mxlg-kl:not(.akt):not(.lauf):not(.fertig){opacity:.6}'
	. $q . '.mxor-mo{flex:none}' . $q . '.mxpf-t{flex:1;min-width:0}' . $q . '.mxpf-t b{display:block;font-size:.95rem;text-transform:none;letter-spacing:0;color:#f3ead2!important;-webkit-text-fill-color:#f3ead2!important}' . $q . '.mxpf-t small{display:block;font-size:.76rem;line-height:1.25;color:var(--mu)!important;-webkit-text-fill-color:var(--mu)!important}'
	. $q . 'details.mxlg-kl>summary em{font-style:normal;font-size:.78rem;font-weight:800;color:var(--gl)!important;-webkit-text-fill-color:var(--gl)!important}'
	. $q . 'details.mxlg-kl>:not(summary){margin-left:34px}'
	/* Kacheln (Start und Nacht): eine Form für alle */
	. $q . '.mxst-k,' . $q . '.mxnm-tb{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;margin:0 0 14px}' . $q . '.mxst-k{grid-auto-rows:1fr}'
	. '@media(min-width:700px){' . $q . '.mxst-k,' . $q . '.mxnm-tb{grid-template-columns:repeat(3,minmax(0,1fr))}}'
	. $kachel . '{display:flex;flex-direction:column;align-items:flex-start;justify-content:center;gap:3px;min-height:76px;margin:0;padding:12px 14px;border-radius:16px;border:1px solid var(--ln)!important;background:var(--ti)!important;box-shadow:none!important;text-align:left;text-decoration:none!important;cursor:pointer;color:#f3ead2!important;-webkit-text-fill-color:#f3ead2!important;font-size:1rem;font-weight:700;line-height:1.25}'
	. $q . '.mxst-t{justify-content:flex-start;min-height:92px}' . $q . '.mxst-t b{display:block;font-size:1rem;font-weight:700;line-height:1.25;color:#f3ead2!important;-webkit-text-fill-color:#f3ead2!important}' . $q . '.mxst-t b i{display:block;margin:0 0 5px;font-style:normal;font-size:1.4rem;line-height:1}'
	. $q . '.mxst-t small,' . $q . '.mxnm-tb button small{display:block;font-size:.8rem;font-weight:400;line-height:1.3;opacity:1;color:var(--mu)!important;-webkit-text-fill-color:var(--mu)!important}'
	. $q . '.mxnm-tb button.on{border-color:var(--g)!important;background:#1b1538!important;box-shadow:inset 0 0 0 1px var(--g)!important}'
	. $q . '.mxnm-d{margin:18px 0 0;padding:10px 0 0;border-top:1px solid #2c2616}' . $q . '.mxnm-d>summary{cursor:pointer;font-weight:700;color:var(--gl)!important;-webkit-text-fill-color:var(--gl)!important}'
	/* Jetzt dran: helle Karte mit dem einen Hauptknopf */
	. $q . '.mxst-jd{margin:0 0 12px;padding:16px 18px;border-radius:18px;border:0!important;background:var(--cr)!important;box-shadow:none!important}'
	. $q . '.mxst-jd,' . $q . '.mxst-jd *{color:var(--ct)!important;-webkit-text-fill-color:var(--ct)!important}'
	. $q . '.mxst-jd .mxst-eb{display:block;margin:0 0 4px;font-size:.75rem;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:var(--cg)!important;-webkit-text-fill-color:var(--cg)!important}'
	. $q . '.mxst-jd h3{margin:0 0 4px;font-size:1.25rem;line-height:1.25}' . $q . '.mxst-jd p{margin:0;font-size:.98rem;line-height:1.45}'
	. $q . '.mxst-jd .mxkt-bar{height:7px;margin:12px 0 5px;background:#d3c9f0!important}' . $q . '.mxst-jd .mxkt-bar i{background:#7a67c8!important}'
	. $q . '.mxst-jd .mxst-bs{display:block;font-size:.8rem;color:var(--cg)!important;-webkit-text-fill-color:var(--cg)!important}'
	/* Knöpfe: Gold gefüllt = Hauptknopf, dünn umrandet = alles andere */
	. $q . ':is(.mxk-btn,a.mxk-btn,button.mxk-btn){background:var(--g)!important;background-image:none!important;color:#1a1405!important;-webkit-text-fill-color:#1a1405!important;border:1px solid #b8932f!important;border-radius:14px!important;font-weight:800!important;box-shadow:none!important;text-decoration:none!important}'
	. $q . '.mxk-btn.mxk-btn2{background:transparent!important;color:var(--gl)!important;-webkit-text-fill-color:var(--gl)!important;border:1px solid var(--ln)!important}'
	/* Seit 1.949.3: Zweitknöpfe auf hellen Karten (Übungsstart, Übungsliste, Lehrtexte, Stundenende) dunkel statt hellgold */
	. $q . ':is(.mxkt-sk,.mxkt-ende,.mxue,.mxlt,.mxkt-zusd,.mxkt-nll) .mxk-btn.mxk-btn2{background:#fff8e6!important;color:#3a2a08!important;-webkit-text-fill-color:#3a2a08!important;border:1px solid #8a7440!important}'
	. $q . ':is(.mxk-card,.mxkt-hk,.mxst-jd,details.mxkt-m) .mxk-btn.mxk-btn2{color:var(--cg)!important;-webkit-text-fill-color:var(--cg)!important;border-color:#7a67c8!important}'
	. $q . '.mxst-go{display:block;margin:14px 0 0;padding:13px 16px;text-align:center;box-sizing:border-box}'
	. $q . '.mxst-jd .mxst-go,' . $q . '.mxst-jd .mxst-go *{color:#1a1405!important;-webkit-text-fill-color:#1a1405!important}'
	/* Helle Karten: im Mentor Portal überall dasselbe zarte Flieder (nicht im Chat: der hat seinen eigenen dunklen Stil) */
	. $q . $hk . '{background:var(--cr)!important;border:1px solid #c4b8ec!important;border-radius:16px!important;color:var(--ct)!important;box-shadow:none!important}'
	. $q . $hk . ' :is(p,li,span,label,b,div,h4,em,strong):not(.mxk-btn):not(.mxkt-tag){color:var(--ct)!important;-webkit-text-fill-color:var(--ct)!important}'
	. $q . $hk . ' :is(h3,summary,.mxkt-kh){color:var(--cg)!important;-webkit-text-fill-color:var(--cg)!important}'
	. $q . $hk . ' :is(small,.mxk-small){color:#5a4b94!important;-webkit-text-fill-color:#5a4b94!important}'
	. $q . $hk . ' :is(textarea,select,input[type=text],input[type=number],input[type=date]){background:#f8f5fe!important;border:1px solid #b7a9e3!important;color:var(--ct)!important;-webkit-text-fill-color:var(--ct)!important}'
	. $q . '.mxkt-tag{background:#d8cff2!important;color:var(--cg)!important;-webkit-text-fill-color:var(--cg)!important}'
	. $q . '.mxk-btn.mxlu-weiter{background:transparent!important;color:var(--gl)!important;-webkit-text-fill-color:var(--gl)!important;border:1px solid var(--g)!important}'
	/* Heute-Karte: auf dem Start zweitrangig (der goldene Knopf ist Weitermachen), Auf-/Zuklapp-Knopf ruhig */
	. $q . '.mxst-jd~.mxkt-hk>a.mxk-btn{background:transparent!important;color:var(--cg)!important;-webkit-text-fill-color:var(--cg)!important;border:1px solid #7a67c8!important}'
	. $q . '.mxkt-hk .mxkt-pf{background:transparent!important;border:1px solid #b8932f!important;color:var(--cg)!important;-webkit-text-fill-color:var(--cg)!important}'
	. $q . '.mxkt-hk .mxkt-in details{background:#f8f5fe!important;border:1px solid #c4b8ec!important}'
	/* Dunkle Flächen: eine Form (Linie, Rundung, Farbe) */
	. $q . ':is(.mxst-f,.mxst-d,.mxlu-pn,.mxnm-kt,.mxnm-st>li){background:var(--ti)!important;border:1px solid var(--ln)!important;border-radius:16px!important;box-shadow:none!important}'
	. $q . '.mxlu-pn{border-top:1px solid var(--ln)!important}'
	. $q . '.mxst-f,' . $q . '.mxst-d{margin:0 0 12px;padding:14px 16px}'
	. $q . '.mxst-f small{display:block;font-size:.8rem;font-weight:700;color:var(--mu)!important;-webkit-text-fill-color:var(--mu)!important}'
	. $q . '.mxst-f p{margin:6px 0 0;font-size:1rem;line-height:1.45;color:#f3ead2!important;-webkit-text-fill-color:#f3ead2!important}'
	. $q . '.mxlu-z{color:var(--mu)!important;-webkit-text-fill-color:var(--mu)!important;font-size:.92rem}'
	/* Gesprächszeit unten */
	. $q . '.mxst-bud{margin:12px 0 0;padding:10px 14px 12px;border-radius:16px;background:#1a1240;border:1px solid #3a3176}'
	. $q . '.mxst-bud .mxp-bud{margin:0!important;padding:0!important;border:0!important}' . $q . '.mxst-bud .mxp-bud>b{color:#cdbcff!important;-webkit-text-fill-color:#cdbcff!important}'
	/* Nacht: kein zweiter Rahmen, Hauptknopf gold */
	. $q . '.mxnm.mxnm{background:transparent!important;border:0!important;padding:0!important;margin:0!important;border-radius:0!important}'
	. $q . '.mxnm h3{margin:0 0 8px;font-size:1.15rem}' . $q . '.mxnm .mxnm-gr{font-size:1.3rem;line-height:1.45;margin:12px 0}'
	. $q . '.mxnm .mxnm-b{background:var(--g)!important;color:#1a1405!important;-webkit-text-fill-color:#1a1405!important;border:1px solid #b8932f!important;border-radius:14px!important;min-height:52px;font-size:1.05rem;font-weight:800}'
	. $q . '.mxnm .mxnm-b.zwei{background:transparent!important;color:var(--gl)!important;-webkit-text-fill-color:var(--gl)!important;border:1px solid var(--ln)!important}'

	/* Zähler-Pillen gut lesbar */
	. $q . ':is(button.mxlu-nb em,button.mxlu-ph em,.mxlg-h em,details.mxlg-kl>summary em){background:rgba(217,185,95,.18)!important;border:1px solid #6b5a30;color:#f6e6b4!important;-webkit-text-fill-color:#f6e6b4!important;font-weight:800!important}'
	. $q . 'details.mxlg-kl.akt>summary em{background:rgba(26,20,5,.16)!important;border-color:rgba(26,20,5,.4);color:#1a1405!important;-webkit-text-fill-color:#1a1405!important}'
	. $q . 'details.mxlg-kl::before{display:none}' . $q . 'details.mxlg-kl>summary{position:relative}' . $q . 'details.mxlg-kl:not([open])>summary::before{content:"";position:absolute;left:19px;top:100%;height:10px;border-left:1.5px dotted #6b5a30}'
	. $q . 'details.mxlg-kl>:not(summary){margin-left:34px!important}'
	/* Kernpfad */
	. $q . '.mxkp-e{margin:0 0 12px;font-size:.98rem;line-height:1.5;color:#f3ead2!important;-webkit-text-fill-color:#f3ead2!important}'
	. $q . '.mxkp{margin:0 0 10px;padding:12px 14px;border:1px solid var(--ln);border-radius:14px;background:rgba(255,255,255,.03)}'
	. $q . '.mxkp-h{display:flex;align-items:center;justify-content:space-between;gap:10px;margin:0 0 8px}' . $q . '.mxkp-h b{font-size:1rem;color:#f3ead2!important;-webkit-text-fill-color:#f3ead2!important}'
	. $q . '.mxkp-s{flex:none;padding:3px 10px;border-radius:99px;border:1px solid var(--ln);font-size:.76rem;font-weight:800;color:var(--mu)!important;-webkit-text-fill-color:var(--mu)!important}' . $q . '.mxkp-s.ok{background:var(--g);border-color:var(--g);color:#1a1405!important;-webkit-text-fill-color:#1a1405!important}'
	. $q . '.mxkp-l{margin:0 0 10px;padding:0 0 0 20px;color:#f3ead2!important}' . $q . '.mxkp-l li{margin:0 0 4px;color:#f3ead2!important;-webkit-text-fill-color:#f3ead2!important}'
	. $q . '.mxkp-n{margin:8px 0 0;font-size:.82rem;color:var(--mu)!important;-webkit-text-fill-color:var(--mu)!important}'
	. $q . 'a.mxkp-b{display:block;text-align:center;margin:0;padding:11px 14px;border-radius:14px;background:var(--g);color:#1a1405!important;-webkit-text-fill-color:#1a1405!important;font-weight:800;text-decoration:none!important}'
	. '</style>';
}

function mxkt_l_css() {
	$q = 'html body .mxkt.mxkt.mxkt '; $qm = 'html body .mxkt.mxkt.mxkt.mxkt.mxkt.mxkt.mxkt ';
	$cr = '#f3ead2'; $mu = '#c9c0e6'; $go = '#ebd38f'; $y = $q . '.mxlg-r.mxlg-r ';
	return '<style>'
	. $q . 'p.mxlg-bald,' . $q . 'p.mxlm-bald{margin:0;padding:6px 14px 8px;font-size:.88rem;font-weight:700;color:#d9b95f!important;-webkit-text-fill-color:#d9b95f!important}'
	. $q . '.mxlu-z{margin:0 0 10px;color:' . $go . '!important;-webkit-text-fill-color:' . $go . '!important;font-size:.9rem;line-height:1.4}'
	. $q . '.mxlu-n{display:grid;gap:8px;margin:0 0 12px}' . $q . '.mxlu-n>div{min-width:0;padding:8px 10px;border-radius:14px;background:#d9b95f;border:1px solid #b8932f}'
	. $q . 'a.mxlu-weiter{background:transparent!important;color:' . $go . '!important;-webkit-text-fill-color:' . $go . '!important;border:1px solid #8a7440!important;display:block;margin:0 0 10px;padding:12px 14px;border-radius:14px;text-align:center;text-decoration:none!important;line-height:1.3}' . $q . '.mxlu-n small{overflow-wrap:anywhere;display:block;color:#3a2c08!important;-webkit-text-fill-color:#3a2c08!important;font-weight:600;font-size:.72rem;line-height:1.2}' . $q . '.mxlu-n b{display:block;margin-top:2px;color:#1a1405!important;-webkit-text-fill-color:#1a1405!important;font-size:.95rem;line-height:1.25;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}'
	. $q . '.mxlu-n span{display:block;height:5px;margin-top:6px;border-radius:99px;background:rgba(26,20,5,.22);overflow:hidden}' . $q . '.mxlu-n u{display:block;height:100%;background:#1a1405;text-decoration:none}'
	. $q . '.mxlu-zl{margin:0 0 12px}' . $q . '.mxlu-zl p{margin:0;color:#f3ead2!important;-webkit-text-fill-color:#f3ead2!important;font-size:.95rem;line-height:1.4}' . $q . '.mxlu-zl b{color:#ebd38f!important;-webkit-text-fill-color:#ebd38f!important}' . $q . '.mxlu-zl i{font-style:normal;color:#8a7440;margin:0 4px}' . $q . '.mxlu-zb{display:block;height:3px;margin-top:7px;border-radius:99px;background:#2a2150;overflow:hidden}' . $q . '.mxlu-zb u{display:block;height:100%;background:#d9b95f;text-decoration:none}'
	. $q . '.mxlu-pn{border-top:1px solid #6b5a30!important}' . $q . 'button.mxlu-nb.on{background:#1d1640!important;border-color:#d9b95f!important;color:' . $go . '!important;-webkit-text-fill-color:' . $go . '!important}' . $q . 'button.mxlu-nb.on b{color:' . $go . '!important;-webkit-text-fill-color:' . $go . '!important}' . $q . 'button.mxlu-nb.on em{background:#2a2150!important;color:' . $go . '!important;-webkit-text-fill-color:' . $go . '!important}'
	/* Liste links, Inhalt rechts */
	. $q . '.mxlu-md{display:grid;grid-template-columns:minmax(230px,290px) minmax(0,1fr);gap:14px;align-items:start}' . $q . '.mxlu-md.mxlu-solo{display:block}'
	. $q . '.mxlu-nav{display:flex;flex-direction:column;gap:6px}'
	. $q . 'button.mxlu-nb{display:flex;align-items:center;gap:9px;width:100%;margin:0;padding:10px 12px;border-radius:14px;border:1px solid #6b5a30;background:#120c2e;color:#fff!important;-webkit-text-fill-color:#fff!important;font:inherit;text-align:left;cursor:pointer;box-shadow:none}'
	. $q . 'button.mxlu-nb b{flex:1;min-width:0;font-size:.92rem;font-weight:600;line-height:1.25;color:inherit!important;-webkit-text-fill-color:inherit!important}' . $q . 'button.mxlu-nb em{flex:none;padding:1px 8px;border-radius:99px;background:#2a2150;font-style:normal;font-size:.74rem;font-weight:700;color:' . $go . '!important;-webkit-text-fill-color:' . $go . '!important}'
	. $q . 'button.mxlu-nb.on{background:#d9b95f;border-color:#d9b95f;color:#1a1405!important;-webkit-text-fill-color:#1a1405!important}' . $q . 'button.mxlu-nb.on b{font-weight:800}' . $q . 'button.mxlu-nb.on em{background:rgba(26,20,5,.16);color:#1a1405!important;-webkit-text-fill-color:#1a1405!important}'
	. $q . '.mxlu-i{font-style:normal;font-size:1.1rem;line-height:1;flex:none}'
	/* Inhalt: dunkel mit Goldkante und Akzentstreifen */
	. $q . '.mxlu-pn{display:none;margin:0;border-radius:16px;border:1px solid #6b5a30;border-top:4px solid var(--a,#d9b95f);background:linear-gradient(180deg,#171036,#0d0922);color:' . $cr . ';overflow:hidden}' . $q . '.mxlu-pn.on{display:block}'
	. $q . 'button.mxlu-ph{display:flex;align-items:center;gap:10px;width:100%;margin:0;padding:12px 14px;border:0;background:transparent;color:' . $go . '!important;-webkit-text-fill-color:' . $go . '!important;font:inherit;text-align:left;box-shadow:none;cursor:default;pointer-events:none}'
	. $q . 'button.mxlu-ph b{flex:1;min-width:0;font-size:1.02rem;line-height:1.25;color:' . $go . '!important;-webkit-text-fill-color:' . $go . '!important}' . $q . 'button.mxlu-ph em{flex:none;padding:2px 10px;border-radius:99px;background:#2a2150;font-style:normal;font-size:.78rem;font-weight:700;color:' . $go . '!important;-webkit-text-fill-color:' . $go . '!important}'
	. $q . '.mxlu-pf{display:none;flex:none;width:9px;height:9px;border-right:2.5px solid ' . $go . ';border-bottom:2.5px solid ' . $go . ';transform:rotate(45deg);margin:0 4px 3px 2px}' . $q . '.mxlu-pn.on .mxlu-pf{transform:rotate(-135deg);margin-bottom:-3px}'
	. $q . '.mxlu-pb{padding:0 14px 14px;color:' . $cr . '}'
	. $q . '.mxlu-solo .mxlu-pn{display:block}' . $q . '.mxlu-solo .mxlu-pb{display:none}' . $q . '.mxlu-solo .mxlu-pn.on .mxlu-pb{display:block}' . $q . '.mxlu-solo button.mxlu-ph{cursor:pointer;pointer-events:auto}' . $q . '.mxlu-solo .mxlu-pf{display:block}'
	/* Zeilen */
	. $q . '.mxlu-r{display:flex;align-items:flex-start;gap:10px;padding:9px 0;border-top:1px solid #3a3050}' . $q . '.mxlu-pb>.mxlu-r:first-child,' . $q . '.mxlu-kl+.mxlu-r{border-top:0}' . $q . '.mxlu-r.mxlu-an{margin:0 -8px;padding:9px 8px;border-radius:12px;background:rgba(217,185,95,.14);border-top-color:transparent}'
	. $q . '.mxlu-d{flex:none;width:22px;text-align:center;line-height:1.4}' . $q . '.mxlu-t{flex:1;min-width:0;color:' . $cr . '}'
	. $q . '.mxlu-t a{color:#fff!important;-webkit-text-fill-color:#fff!important;font-weight:700;text-decoration:none!important}' . $q . '.mxlu-t a:hover{color:' . $go . '!important;-webkit-text-fill-color:' . $go . '!important}' . $q . '.mxlu-g{color:#8f86b8;font-weight:700}'
	. $q . '.mxlu-t small{display:block;margin-top:1px;color:' . $mu . '!important;-webkit-text-fill-color:' . $mu . '!important;font-size:.8rem;line-height:1.35}' . $q . '.mxlu-tx{display:block;line-height:1.45;white-space:pre-wrap;color:' . $cr . '}'
	. $q . '.mxlu-k,' . $q . '.mxlu-pb .mxk-small{margin:0 0 6px;color:' . $mu . '!important;-webkit-text-fill-color:' . $mu . '!important;font-size:.86rem;line-height:1.45}' . $q . '.mxlu-kl{margin:10px 0 2px;color:' . $go . '!important;-webkit-text-fill-color:' . $go . '!important;font-size:.8rem;font-weight:800;text-transform:uppercase;letter-spacing:.05em}' . $q . '.mxlu-kl2{margin-top:4px}'
	. $q . '.mxlu-zg{margin:0 0 4px;font-weight:700;color:' . $cr . '!important;-webkit-text-fill-color:' . $cr . '!important}'
	. $q . '.mxlu-u{margin:8px 0 0;padding:0;border:0;background:transparent}' . $q . '.mxlu-u>summary{cursor:pointer;font-weight:700;font-size:.9rem;color:' . $go . '!important;-webkit-text-fill-color:' . $go . '!important}'
	. $q . '.mxlu-ak{display:flex;flex-wrap:wrap;align-items:center;gap:8px;margin:8px 0 0;color:' . $mu . ';font-size:.86rem}'
	. $q . '.mxlu-bts{display:flex;flex-direction:column;gap:8px}' . $q . 'a.mxlu-bt{display:block;padding:11px 14px;border-radius:999px;background:#d9b95f;border:1px solid #b8932f;color:#1a1405!important;-webkit-text-fill-color:#1a1405!important;font-weight:800;text-align:center;text-decoration:none!important}'
	. $q . '.mxlu-w{padding:10px 12px;border-radius:12px;background:#0b0818;border:1px solid #3a3050;white-space:pre-wrap;line-height:1.55;color:' . $cr . '}'
	. $q . 'button.mxlu-x{flex:none;width:32px;height:32px;min-height:0;padding:0;border-radius:50%;border:1px solid #8a7440;background:transparent;color:' . $go . '!important;-webkit-text-fill-color:' . $go . '!important;font-size:14px;cursor:pointer;box-shadow:none}'
	. $q . '.mxlu-sel{width:100%;box-sizing:border-box;padding:10px 12px;border-radius:12px;border:1px solid #b8a9e6;background:#f6f2ff;color:#241a52;font:inherit}'
	. $q . '.mxlu-ck{display:flex;gap:10px;align-items:flex-start;margin:8px 0;color:' . $cr . '}' . $q . '.mxlu-ck input{width:22px;height:22px;flex:none}'
	. $q . '.mxlu-pb label,' . $q . '.mxlu-pb label.mxkt-l{color:' . $cr . '!important;-webkit-text-fill-color:' . $cr . '!important}'
	. $q . '.mxlu-leer{padding:12px 14px;border-radius:14px;background:#120c2e;border:1px solid #6b5a30;color:' . $cr . '!important;-webkit-text-fill-color:' . $cr . '!important}'
	. $q . '.mxlu-pb .mxk-btn.mxk-btn2{background:transparent!important;color:' . $go . '!important;-webkit-text-fill-color:' . $go . '!important;border:1px solid #8a7440!important}'
	. $q . '.mxlu-pb .mxkt-rang{background:#0b0818!important;border:1px solid #3a3050!important;color:' . $cr . '!important}' . $q . '.mxlu-pb .mxkt-rang b{color:' . $go . '!important;-webkit-text-fill-color:' . $go . '!important}' . $q . '.mxlu-pb .mxkt-rang span{color:' . $mu . '!important}'
	. $q . '.mxlu .mxkt-hk{margin:0!important;border:1px solid #b8932f!important;background:#f6f2ff!important}'
	. $q . '.mxlu .mxkt-hk :is(label,small,span,p,b,div,summary,li,h3,h4,em,strong):not([style]):not(.mxk-btn){color:#241a52!important;-webkit-text-fill-color:#241a52!important}'
	. $q . '.mxlu .mxkt-hk :is(.mxk-small,small,.mxkt-g small){color:#5d5290!important;-webkit-text-fill-color:#5d5290!important}'
	. $q . '.mxlu .mxkt-hk :is(a,button).mxk-btn:not(.mxk-btn2){background:#d9b95f!important;color:#1a1405!important;-webkit-text-fill-color:#1a1405!important;border:1px solid #b8932f!important}'
	. $q . '.mxlu .mxkt-hk .mxk-btn.mxk-btn2{background:transparent!important;color:#241a52!important;-webkit-text-fill-color:#241a52!important;border:1px solid #6a4f10!important}'
	. $q . '.mxlu .mxkt-hk :is(textarea,input,select){background:#fff!important;color:#241a52!important;-webkit-text-fill-color:#241a52!important;border:1px solid #b8a9e6!important}'
	/* Chat */
	. $q . '.mxtf-m.a{background:#f6f2ff!important;color:#241a52!important;-webkit-text-fill-color:#241a52!important}' . $q . '.mxtf-m.u{background:#d9b95f!important;color:#1a1405!important;-webkit-text-fill-color:#1a1405!important}' . $q . '.mxtf-m.u *{color:#1a1405!important;-webkit-text-fill-color:#1a1405!important}'
	. $q . '.mxtf-chips button{border-color:#b8a9e6!important;background:#f6f2ff!important;color:#241a52!important;-webkit-text-fill-color:#241a52!important}'
	. $q . '.mxtf-step{color:' . $go . '!important;-webkit-text-fill-color:' . $go . '!important}'
	/* Seit 1.976.4: Texte direkt auf der dunklen Chat-Karte hell (Kopfzeile, Bisher gelesen, Zwischenüberschriften, Hinweis) */
	. $qm . '.mxlg-r.mxlg-r.mxlg-r .mxk-card.mxk-card>:is(.mxkap-pr,.mxtf-pro,p),' . $qm . '.mxlg-r.mxlg-r.mxlg-r .mxk-card.mxk-card>details.mxu-mehr>summary,' . $qm . '.mxlg-r.mxlg-r.mxlg-r .mxk-card.mxk-card>details.mxu-mehr>.mxkap-lt,' . $qm . '.mxlg-r.mxlg-r.mxlg-r .mxk-card.mxk-card>details.mxu-mehr>.mxkap-lt *:not(a){color:' . $cr . '!important;-webkit-text-fill-color:' . $cr . '!important;opacity:1!important}'
	. $qm . '.mxlg-r.mxlg-r.mxlg-r .mxk-card.mxk-card>p.mxk-small{color:' . $mu . '!important;-webkit-text-fill-color:' . $mu . '!important}'
	. $qm . '.mxlg-r.mxlg-r.mxlg-r .mxk-card.mxk-card .mxtf-chat>.mxtf-step,' . $qm . '.mxlg-r.mxlg-r.mxlg-r .mxk-card.mxk-card>:is(h3,h4),' . $qm . '.mxlg-r.mxlg-r.mxlg-r .mxk-card.mxk-card>details.mxu-mehr>.mxkap-lt :is(h3,h4,h5,.mxtf-step){color:' . $go . '!important;-webkit-text-fill-color:' . $go . '!important;opacity:1!important}'
	/* Gesprächsseite: Liste links, Chat rechts (seit 1.614.0) */
	. $q . '.mxlu-pb .mxk-card{margin:0 0 10px!important}'
	. $q . '.mxlg{display:grid;grid-template-columns:minmax(250px,330px) minmax(0,1fr);gap:14px;align-items:start}' . $q . '.mxlg-l{position:sticky;top:64px;max-height:calc(100vh - 84px);overflow:auto}' . $q . '.mxlg-r{min-width:0}'
	. $q . '.mxlg-pn{border-top-color:#d9b95f}' . $q . '.mxlg-h{display:flex;align-items:center;gap:10px;padding:12px 14px;color:' . $go . '}' . $q . '.mxlg-h b{flex:1;min-width:0;font-size:1.02rem;line-height:1.25;color:' . $go . '!important;-webkit-text-fill-color:' . $go . '!important}' . $q . '.mxlg-h em{flex:none;padding:2px 10px;border-radius:99px;background:#2a2150;font-style:normal;font-size:.78rem;font-weight:700;color:' . $go . '!important;-webkit-text-fill-color:' . $go . '!important}'
	. $q . '.mxlg-b{padding:0 14px 8px}'
	. $q . 'details.mxlg-kl{margin:0;padding:0;border:0;background:transparent;border-top:1px solid #3a3050}' . $q . 'details.mxlg-kl>summary{display:flex;align-items:center;gap:8px;list-style:none;cursor:pointer;padding:10px 0;color:' . $go . '!important;-webkit-text-fill-color:' . $go . '!important}' . $q . 'details.mxlg-kl>summary::-webkit-details-marker{display:none}'
	. $q . 'details.mxlg-kl>summary b{flex:1;min-width:0;font-size:.82rem;font-weight:800;line-height:1.3;text-transform:uppercase;letter-spacing:.04em;color:' . $go . '!important;-webkit-text-fill-color:' . $go . '!important}' . $q . 'details.mxlg-kl>summary em{flex:none;padding:1px 8px;border-radius:99px;background:#2a2150;font-style:normal;font-size:.74rem;font-weight:700;color:' . $go . '!important;-webkit-text-fill-color:' . $go . '!important}'
	. $q . 'details.mxlg-kl>summary::after{content:"";flex:none;width:8px;height:8px;border-right:2.5px solid ' . $go . ';border-bottom:2.5px solid ' . $go . ';transform:rotate(45deg);margin:0 3px 3px 2px}' . $q . 'details.mxlg-kl[open]>summary::after{transform:rotate(-135deg);margin-bottom:-3px}'
	. $q . 'details.mxlg-kl .mxlu-r:first-of-type{border-top:0}'
	. $q . '.mxlg-kopf{display:flex;align-items:center;gap:12px;margin:0 0 10px}' . $q . '.mxlg-kopf small{display:block;color:' . $mu . '!important;-webkit-text-fill-color:' . $mu . '!important;font-size:.82rem}' . $q . '.mxlg-kopf b{display:block;color:#fff!important;-webkit-text-fill-color:#fff!important;font-size:1.15rem;line-height:1.25}'
	. $y . '.mxk-card{background:linear-gradient(180deg,#171036,#0d0922)!important;border:1px solid #6b5a30!important;border-top:4px solid #d9b95f!important;border-radius:16px!important;box-shadow:none!important;color:' . $cr . '!important}'
	. $y . '.mxk-card *:not(a):not(.mxk-btn):not(button){color:' . $cr . '!important;-webkit-text-fill-color:' . $cr . '!important}'
	. $y . '.mxk-card :is(.mxk-small,small){color:' . $mu . '!important;-webkit-text-fill-color:' . $mu . '!important}'
	. $y . '.mxk-card h3:not(.x),' . $y . '.mxk-card .mxtf-step{color:' . $go . '!important;-webkit-text-fill-color:' . $go . '!important}'
	. $y . '.mxk-card a:not(.mxk-btn){color:' . $go . '!important;-webkit-text-fill-color:' . $go . '!important}'
	. $y . '.mxk-card .mxk-btn.mxk-btn2{background:transparent!important;color:' . $go . '!important;-webkit-text-fill-color:' . $go . '!important;border:1px solid #8a7440!important}'
	. $y . '.mxk-card .mxlg-th,' . $y . '.mxk-card .mxkt-rang{background:#0b0818!important;border:1px solid #3a3050!important;border-radius:14px}' . $y . '.mxk-card .mxlg-th{margin:12px 0 0;padding:12px 14px;white-space:pre-wrap;line-height:1.55}'
	. $y . '.mxk-card .mxtf-m.a{background:#2a2150!important;color:' . $cr . '!important;-webkit-text-fill-color:' . $cr . '!important}' . $y . '.mxk-card .mxtf-m.u,' . $y . '.mxk-card .mxtf-m.u *{background:#d9b95f!important;color:#1a1405!important;-webkit-text-fill-color:#1a1405!important}' . $y . '.mxk-card .mxtf-m.u *{background:transparent!important}'
	. $y . '.mxk-card .mxtf-in{background:#0d0922!important;border:1px solid #6b5a30!important;box-shadow:none!important;border-radius:16px;padding:10px}'
	. $y . '.mxk-card textarea:not(.x){background:#0b0818!important;border:1px solid #8a7440!important;color:' . $cr . '!important;-webkit-text-fill-color:' . $cr . '!important;caret-color:#ebd38f}' . $y . '.mxk-card textarea::placeholder{color:#8f86b8!important;-webkit-text-fill-color:#8f86b8!important}'
	. $y . '.mxk-card .mxtf-chips button{background:#120c2e!important;border:1px solid #8a7440!important;color:' . $cr . '!important;-webkit-text-fill-color:' . $cr . '!important}'
	. $y . '.mxtf-k{background:#120c2e!important;border:1px solid #6b5a30!important;color:' . $cr . '!important}' . $y . '.mxtf-k.on{background:#d9b95f!important;border-color:#d9b95f!important;color:#1a1405!important;box-shadow:none}'
	. $y . '.mxtf-panel{background:#0f0a26!important;border:1px solid #6b5a30!important;color:' . $cr . '!important}' . $y . '.mxtf-bz p,' . $y . '.mxtf-sl.ok{color:' . $cr . '!important}' . $y . '.mxtf-bz small,' . $y . '.mxtf-sl b{color:' . $go . '!important}' . $y . '.mxtf-sl{color:' . $mu . '!important;border-top-color:#3a3050!important}' . $y . '.mxtf-sl.on{background:#d9b95f!important;color:#1a1405!important}' . $y . '.mxtf-sl.on b{color:#1a1405!important}'
	. $y . '.mxtf-faden{background:#171036!important;border:1px solid #6b5a30!important;color:' . $cr . '!important}' . $y . '.mxtf-faden>b,' . $y . '.mxtf-fz p{color:' . $cr . '!important}' . $y . '.mxtf-faden>small,' . $y . '.mxtf-fz span{color:' . $go . '!important}' . $y . '.mxtf-fz{border-top-color:#3a3050!important}'
	. $q . '.mxlg-l .mxlu-r{align-items:center;padding:8px 0}' . $q . '.mxlg-l .mxlu-r.mxlu-an{padding:8px 8px}' . $q . '.mxlg-l .mxlu-r.mxlu-ue{margin-left:24px;border-top:0;border-left:3px solid #d9b95f;border-radius:0 10px 10px 0}' . $q . '.mxlg-l .mxlu-r.mxlu-ue{padding:5px 8px;align-items:center}' . $q . '.mxlg-l .mxlu-r.mxlu-ue{padding:2px 8px!important}' . $q . '.mxlg-l .mxlu-r.mxlu-ue .mxlu-t{display:block;flex:1;min-width:0;font-size:.82rem;line-height:1.25}' . $q . '.mxlg-l .mxlu-r.mxlu-ue .mxlu-t a{font-weight:400!important}' . $q . '.mxlg-l .mxlu-r.mxlu-ue.mxlu-an .mxlu-t a{font-weight:600!important}' . $q . '.mxlg-l .mxlu-r.mxlu-ue .mxlu-d{font-size:.8rem}' . $q . '.mxlm-r.mxlm-ue{padding-top:4px!important;padding-bottom:4px!important}' . $q . '.mxlm-r.mxlm-ue b{font-weight:400!important;font-size:.85rem}' . $q . '.mxlg-l .mxlu-r.mxlu-ue:not(.mxlu-an){border-left-color:#5b4c86}' . $q . '.mxlm-r.mxlm-ue{margin-left:24px}' . $q . '.mxlg-l .mxlu-d{line-height:1.2;font-size:1rem}' . $q . '.mxlg-l .mxlu-t{display:flex;align-items:center;gap:8px}' . $q . '.mxlg-l .mxlu-t a,' . $q . '.mxlg-l .mxlu-g{flex:1;min-width:0;font-size:.92rem;line-height:1.3}' . $q . '.mxlg-l .mxlu-t small{flex:none;margin:0;font-size:.72rem;line-height:1.2;white-space:nowrap}'
	. $q . '.mxlg-l details.mxlg-kl>summary{padding:9px 0}' . $q . '.mxlg-l details.mxlg-kl>summary .mxpf-t{display:block}' . $q . '.mxlg-l details.mxlg-kl>summary .mxpf-t b,' . $q . '.mxlg-l details.mxlg-kl>summary .mxpf-t small{display:inline;font-size:.88rem;line-height:1.3}' . $q . '.mxlg-l details.mxlg-kl>summary .mxpf-t small:not(:empty)::before{content:"· "}' . $q . '.mxlg-l details.mxlg-kl>.mxlu-z{margin:2px 0 4px!important;font-size:.78rem;line-height:1.35}'
	. $q . '.mxlg-l .mxlg-top{margin:0 0 10px;padding:0 0 8px;border-bottom:2px solid #8a7440}' . $qm . '.mxlm-top{margin:0 0 10px;padding:0 0 6px;border-bottom:2px solid #8a7440}'
	. $q . '.mxlg-l .mxlu-r.mxlu-ok .mxlu-t a{color:#7be0a0!important;-webkit-text-fill-color:#7be0a0!important}' . $q . '.mxlg-l details.mxlg-kl.fertig:not(.akt)>summary :is(b,small,em){color:#7be0a0!important;-webkit-text-fill-color:#7be0a0!important}' . $q . '.mxlg-l details.mxlg-kl.fertig:not(.akt)>summary em{border-color:#7be0a0}'
	. $qm . '.mxlm-r.ok b{color:#1f6b43!important;-webkit-text-fill-color:#1f6b43!important}' . $qm . 'details.mxlm-k.fertig>summary :is(b,small,em){color:#1f6b43!important;-webkit-text-fill-color:#1f6b43!important}'
	. $qm . '.mxlm-r{padding:9px 12px;margin:0 0 5px;gap:8px}' . $qm . '.mxlm-r .mxlm-t{display:flex;align-items:center;gap:8px;flex:1}' . $qm . '.mxlm-r b{flex:1;font-size:.9rem;line-height:1.25}' . $qm . '.mxlm-r small{flex:none;font-size:.72rem;white-space:nowrap}' . $qm . 'details.mxlm-k>summary{padding:10px 12px}' . $qm . 'details.mxlm-k>summary .mxlm-t{display:block}' . $qm . 'details.mxlm-k>summary b,' . $qm . 'details.mxlm-k>summary small{display:inline!important;font-size:.88rem}' . $qm . 'details.mxlm-k>summary small:not(:empty)::before{content:"· "}'
	/* Seit 1.979.1: Kursmenü leichter und schmaler, damit die Titel seltener umbrechen; „Empfohlen“ steht unter dem Titel */
	. $qm . '.mxlg-l details.mxlg-kl>.mxlu-r:not(.mxlu-ue){margin-left:10px!important;padding:7px 0;gap:8px}' . $qm . '.mxlg-l details.mxlg-kl>.mxlu-r.mxlu-an:not(.mxlu-ue){margin:0 -4px 0 6px!important;padding:7px 4px}'
	. $qm . '.mxlg-l .mxlu-r:not(.mxlu-ue) .mxlu-t{display:block;line-height:1.3}' . $qm . '.mxlg-l .mxlu-r:not(.mxlu-ue) .mxlu-t a{font-weight:500!important;font-size:.88rem;line-height:1.3;letter-spacing:-.005em}' . $qm . '.mxlg-l .mxlu-r.mxlu-an:not(.mxlu-ue) .mxlu-t a{font-weight:600!important}' . $qm . '.mxlg-l .mxlu-r:not(.mxlu-ue) .mxlu-t small{display:block;margin:2px 0 0;font-size:.7rem}' . $qm . '.mxlg-l .mxlu-emp{padding-left:6px!important}'
	. $qm . '.mxlm-r b{font-weight:500!important}' . $qm . '.mxlm-r.an b{font-weight:600!important}' . $qm . '.mxlm-r .mxlm-t:has(small){display:block}' . $qm . '.mxlm-r .mxlm-t small{display:block;margin:2px 0 0}'
	. '@media(max-width:899px){' . $q . '.mxlg{display:flex;flex-direction:column}' . $q . '.mxlg-r{order:1}' . $q . '.mxlg-l{order:2;position:static;max-height:none;overflow:visible}' . $q . '.mxlu-md{display:block}' . $q . '.mxlu-nav{display:none}' . $q . '.mxlu-pn{display:block;margin:0 0 10px}' . $q . '.mxlu-pb{display:none}' . $q . '.mxlu-pn.on .mxlu-pb{display:block}' . $q . 'button.mxlu-ph{cursor:pointer;pointer-events:auto}' . $q . '.mxlu-pf{display:block}}'
	. '@media(max-width:560px){' . $q . '.mxlu-n{gap:6px}' . $q . '.mxlu-n>div{padding:7px 8px}' . $q . '.mxlu-n b{font-size:.85rem}' . $q . 'button.mxlu-ph{padding:11px 12px}' . $q . '.mxlu-pb{padding:0 12px 12px}}'
	. '@media(max-width:899px){' . $q . '.mxlu-pn.mxlu-dz.on .mxlu-pb{display:none}' . $q . '.mxlu-pn.mxlu-dz.on .mxlu-pf{transform:rotate(45deg)}}'
	. '@media(max-width:899px){' . ( $w = 'html body .mxkt.mxkt.mxkt.mxkt:has(.mxtf-row,.mxtf-chat,.mxkap-m)' ) . '{padding:4px 3px!important;border-radius:14px!important}' . $w . ' .mxk-card{padding:10px 8px!important}' . $w . ' .mxtf-chat{padding:0!important}' . $w . ' .mxtf-row.u .mxtf-m{max-width:96%!important}' . $w . ' .mxtf-row.a{display:grid!important;grid-template-columns:auto minmax(0,1fr);grid-template-rows:auto auto;row-gap:6px;align-items:center}' . $w . ' .mxtf-row.a .mxtf-av{grid-column:1;grid-row:1}' . $w . ' .mxtf-row.a .mxtf-m{grid-column:1/-1!important;grid-row:2!important;max-width:100%!important;width:100%!important;box-sizing:border-box}' . $w . ' .mxtf-in{padding:8px!important}}'
	. '</style>';
}
// Seit 1.1000.0: etwas mehr Luft zwischen Symbol und Titel (auf der Website klebten sie aneinander). Eingaben, Auswahlen und Skripte bleiben unberührt.
function mxkt_symbol_luft( $h ) {
	$n = preg_replace( '#<(textarea|select|script|style)\b[^>]*>.*?</\1>(*SKIP)(*F)|(>\s*[\x{2600}-\x{27BF}\x{2B00}-\x{2BFF}\x{1F300}-\x{1FAFF}]\x{FE0F}?(?:\x{200D}[\x{2600}-\x{27BF}\x{1F300}-\x{1FAFF}]\x{FE0F}?)*) (?=\S)#su', "$2\u{2002}", $h );
	return null === $n ? $h : $n;
}
function mxkt_html() { return mxkt_symbol_luft( mxkt_html_innen() ); }
function mxkt_html_innen() {
	$v = isset( $_GET['v'] ) ? sanitize_key( wp_unslash( $_GET['v'] ) ) : '';
	$x = mxkt_html_roh(); $m = '<div class="mxkt">'; $pos = strpos( $x, $m );
	if ( false === $pos ) { return $x; }
	$ende = strrpos( $x, '</div>' ); if ( false === $ende || $ende <= $pos ) { $ende = strlen( $x ); }
	return mxkt_reiter_css_js() . substr( $x, 0, $pos + strlen( $m ) ) . mxkt_reiter( $v ) . mxkt_dock( $v ) . substr( $x, $pos + strlen( $m ), $ende - $pos - strlen( $m ) ) . substr( $x, $ende );
}

// Traumdeutung mit Luna (seit 1.694.0): die bisherige Traumdeutung ("Meine Träume" mit Suche, Auswahl, Deuten, Meine Analysen) als Reiter im Luna-Bereich.
// Nur mit Zugang zur Traumdeutung (Kauf des Mentor Portals), nichts davon ändert sich für Personen ohne diesen Zugang.
function mxkt_deutung_html() {
	if ( ! function_exists( 'mxtd_ok' ) || ! mxtd_ok() ) {
		return '<div class="mxk-card"><h3 style="margin-top:0">🔮 Traumdeutung mit ' . esc_html( mxkt_name() ) . '</h3><p>Hier deutet ' . esc_html( mxkt_name() ) . ' deine Träume aus deinem Traumjournal. Dieser Teil gehört zum Mentor Portal.</p></div>';
	}
	$uid = get_current_user_id();
	if ( function_exists( 'mxnn_aktiv' ) && mxnn_aktiv() && function_exists( 'mxnn_html' ) ) {
		$_GET['nn'] = 'traeume'; $GLOBALS['mxnn_bei_luna'] = 1; // Einstieg mit Luna steht in der Ansicht selbst (seit 1.998.0)
		return mxnn_html();
	}
	return function_exists( 'mxtd_panel' ) ? mxtd_panel( $uid ) : '';
}
// Was Luna aus der Traumdeutung weiß: die zuletzt gespeicherten Analysen (Titel, Frage, Anfang der Deutung)
function mxkt_deutung_wissen() {
	if ( ! function_exists( 'mxtd_ok' ) || ! mxtd_ok() ) { return ''; }
	$l = get_user_meta( get_current_user_id(), 'mxtd_analysen', true ); if ( ! is_array( $l ) || ! $l ) { return ''; }
	$o = ''; $n = 0;
	foreach ( $l as $a ) {
		if ( $n >= 5 || strlen( $o ) > 3500 ) { break; } $n++;
		$ts = strtotime( (string) ( $a['ts'] ?? '' ) );
		$o .= '- ' . ( $ts ? wp_date( 'j.n.Y', $ts ) . ': ' : '' ) . (string) ( $a['titel'] ?? '' ) . ( ! empty( $a['frage'] ) ? ' (Frage: ' . mb_substr( (string) $a['frage'], 0, 160 ) . ')' : '' ) . "\n  Deutung: " . mb_substr( preg_replace( '/\s+/u', ' ', (string) ( $a['text'] ?? '' ) ), 0, 500 ) . "\n";
	}
	return "\nTRAUMDEUTUNG MIT LUNA: Du bist auch die Traumdeuterin von {{NAME}}: Im Reiter „Träume deuten“ deutest du Träume. Das sind die zuletzt gespeicherten Deutungen (du darfst dich darauf beziehen, erfinde aber nichts dazu):\n" . $o;
}

// Vorübergehende Sperre eines Kurses (1.862.0): Mitglieder sehen einen Hinweis, Admins kommen weiter durch. Aufheben: Option mxc_sperre_klartraum bzw. mxc_sperre_alma auf 0 setzen.
function mxc_sperre_aktiv( $was ) { return '0' !== (string) get_option( 'mxc_sperre_' . $was, '1' ); }
function mxc_sperre_html( $name ) {
	return '<style>.mxc-sp{background:#fbf7ec;color:#1b1530;border:1px solid #af8e3f;border-radius:16px;padding:22px 24px;margin:0 0 14px;text-align:center;box-sizing:border-box}.mxc-sp b{display:block;font-size:1.15rem;margin:6px 0 8px;color:#1b1530!important;-webkit-text-fill-color:#1b1530!important}.mxc-sp p{margin:0;font-size:1rem;line-height:1.45;color:#1b1530!important;-webkit-text-fill-color:#1b1530!important}</style>'
		. '<div class="mxc-sp"><span style="font-size:2rem">🛠️</span><b>' . esc_html( $name ) . ' wird gerade überarbeitet</b><p>Der Bereich ist innerhalb von 1 bis 3 Tagen wieder erreichbar.</p></div>';
}
function mxc_sperre_pruefen( $was, $name ) { // gibt den Hinweis zurück, wenn gesperrt (nicht für Admins), sonst ''
	if ( ! mxc_sperre_aktiv( $was ) || current_user_can( 'manage_options' ) ) { return ''; }
	return mxc_sperre_html( $name );
}
function mxkt_html_roh() {
	$h = mxkt_css() . ( function_exists( 'mxtf_css' ) ? mxtf_css() : '' ) . '<div class="mxkt">';
	$v = isset( $_GET['v'] ) ? sanitize_key( wp_unslash( $_GET['v'] ) ) : '';
	if ( 'pfad' === $v ) { $v = 'gespraech'; $_GET['k'] = 'woche'; }
	$zur = ''; // seit 1.608.1 kein Zurück-Knopf mehr: die Reiter oben führen überall hin
	$items = mxkt_items();
	if ( 'uebungen' === $v ) { $v = 'heute'; if ( ! isset( $_GET['t'] ) ) { $_GET['t'] = 'tag'; } } // alte Adressen führen seit 1.645.0 zu Heute
	if ( 'nacht' === $v ) { $v = 'heute'; }
	if ( 'lehrplan' === $v ) { $v = 'gespraech'; $_GET['k'] = 'lehrplan'; } // seit 1.914.0 ist der Lehrplan eine Kachel im Kurs
	// Seit 1.917.0 ist der Kurs Klartraum (Kapitel 1 und 2) für alle Mentor-Portal-Mitglieder offen, die frühere Sperre entfällt
	if ( 'gespraech' === $v ) {
		$k = sanitize_key( wp_unslash( $_GET['k'] ?? '' ) );
		$ak = mxkt_aktuell(); if ( '' === $k ) { $k = $ak ? $ak['id'] : 'woche'; }
		if ( 'woche' !== $k && 'zusatz' !== $k && 'lehrplan' !== $k && 'lehrtexte' !== $k && 'zusammenfassungen' !== $k && ! mxkt_mw_nr( $k ) && ! isset( $items[ $k ] ) ) { $k = $ak ? $ak['id'] : 'woche'; }
		// Seit 1.971.0: eine Übung hat nur noch eine Ansicht, die Übungskarte in ihrer Lektion (alte Adressen führen dorthin)
		if ( function_exists( 'mxkt_ue_karten_lek' ) ) {
			$uz = 'zusatz' === $k ? sanitize_key( wp_unslash( $_GET['u'] ?? '' ) ) : ( isset( $items[ $k ] ) && 'training' === $items[ $k ]['typ'] ? $k : '' );
			$lz = '' !== $uz ? mxkt_ue_karten_lek( $uz ) : '';
			if ( '' !== $lz ) { $k = $lz; $_GET['k'] = $lz; $_GET['ue'] = $uz; unset( $_GET['u'], $_GET['los'] ); }
		}
		if ( 'zusatz' === $k ) {
			$u = sanitize_key( wp_unslash( $_GET['u'] ?? '' ) ); $kopf = '';
			if ( '' !== $u && isset( $items[ $u ] ) && 'training' === $items[ $u ]['typ'] ) {
				$kopf = ( mxkt_frei( $u ) ? mxkt_stufe_html( $items[ $u ] ) . mxkt_start_karte( $items[ $u ], $u ) : '<div class="mxk-card"><h3>Noch gesperrt</h3><p>Diese Übung öffnet sich, sobald du die davor abgeschlossen hast.</p></div>' )
					. ( '' !== mxkt_ue_lek( $u ) ? '<p><a class="mxk-btn mxk-btn2" href="' . esc_url( mxkt_url( array( 'v' => 'gespraech', 'k' => mxkt_ue_lek( $u ) ) ) ) . '">‹ Zurück zur Lektion</a></p>' : '' );
			}
			return $h . $zur . mxkt_lg_wrap( mxkt_l_gespraeche( $k ), '' !== $kopf ? $kopf : mxkt_kern_zusatz_seite( $k ) ) . '</div>'; // seit 1.950.0: eine offene Übung steht allein, „‹ Alle Übungen“ führt zur Liste
		}
		if ( 'lehrplan' === $k ) { return $h . $zur . mxkt_lg_wrap( mxkt_l_gespraeche( $k ), mxkt_lehrplan_tab_html() ) . '</div>'; }
		if ( ( 'lehrtexte' === $k || 'zusammenfassungen' === $k ) && function_exists( 'mxkt_lehrtexte_tab_html' ) ) { return $h . $zur . mxkt_lg_wrap( mxkt_l_gespraeche( 'lehrtexte' ), mxkt_lehrtexte_tab_html( 'lt' ) ) . '</div>'; }
		if ( isset( $items[ $k ] ) && ! mxkt_frei( $k ) ) { return $h . $zur . '<div class="mxk-card"><h3>Noch gesperrt</h3>' . ( mxkt_alt_gesperrt( $items[ $k ] ) ? '<p>Dieser Teil des Kurses wird gerade neu geschrieben und wird bald verfügbar sein.</p>' : '<p>Diese Lektion öffnet sich, sobald du die davor abgeschlossen hast. Aktuell ist dran: <b>' . esc_html( ( mxkt_aktuell()['titel'] ?? '' ) ) . '</b>.</p>' ) . '</div></div>'; }
		if ( isset( $items[ $k ] ) && in_array( $items[ $k ]['typ'], array( 'lektion', 'auswertung', 'pruefung', 'training' ), true ) && ! mxkt_chat( $k ) && ! isset( $_GET['los'] ) ) { return $h . $zur . mxkt_lg_wrap( mxkt_l_gespraeche( $k ), mxkt_stufe_html( $items[ $k ] ) . ( 'auswertung' === $items[ $k ]['typ'] ? mxkt_rangliste_html( $items[ $k ]['modul'] ) : '' ) . mxkt_start_karte( $items[ $k ], $k ) . mxkt_admin_lehrtext( $k ) ) . '</div>'; }
		return $h . $zur . mxkt_lg_wrap( mxkt_l_gespraeche( 'ue' === sanitize_key( wp_unslash( $_GET['von'] ?? '' ) ) ? 'zusatz' : $k ), ( isset( $items[ $k ] ) ? mxkt_stufe_html( $items[ $k ] ) : '' ) /* seit 1.950.1 ohne die Kacheln Festgehalten, Nachlesen, Alle Schritte (mxkt_kacheln bleibt erhalten) */ . mxkt_gespraech_html( $k ) ) . '</div>';
	}
	if ( 'deutung' === $v ) { return $h . $zur . mxkt_deutung_html() . '</div>'; }
	if ( 'heute' === $v ) { return $h . $zur . ( function_exists( 'mxkt_training_seite' ) ? mxkt_training_seite( mxkt_heute_html() ) : mxkt_heute_html() ) . '</div>'; } // seit 1.955.0: oben Mein Übungsplan und das Tagesgespräch
	if ( 'plan' === $v ) { return $h . $zur . mxkt_plan_html() . '</div>'; }
	if ( in_array( $v, array( 'notizen', 'lehrer', 'labor', 'weg' ), true ) ) { return $h . $zur . mxkt_notizen_html() . '</div>'; } // seit 1.614.0: Fortschritt ist ein Bereich in Erkenntnisse
	if ( 'weg' === $v ) { $v = 'labor'; }
	$fx = apply_filters( 'mxkt_view', null, $v ); if ( is_string( $fx ) ) { if ( 'labor' === $v && function_exists( 'mxnl_url' ) ) { $fx .= '<div class="mxk-card"><p style="margin:0"><a href="' . esc_url( mxnl_url() ) . '">🔬 Traumjournal, Zähler und Entspannen im Nachtlabor ›</a></p></div>'; } return $h . $zur . $fx . '</div>'; }
	$msg = array( 'pause' => 'Pause gespeichert. Das Gespräch bleibt genau so, wie es ist. Du kannst jederzeit weitermachen.', 'ok' => 'Check-in gespeichert.', 'weiter' => 'Training abgeschlossen und ausgewertet. Weiter geht es mit dem nächsten Schritt.', 'mehr' => 'Zwei Tage verlängert.', 'mini' => 'Deine Minute zählt als heute geschafft. Schön, dass du dran bleibst.', 'skip' => 'Übersprungen.', 'name' => 'Gespeichert.', 'parallel' => 'Gespeichert. Deine Übungen laufen jetzt parallel, du siehst sie unter „Training“.', 'neu' => 'Der Kurs beginnt neu. Dein alter Stand ist gesichert. Luna weiß jetzt nichts mehr über dich, sie lernt dich in der ersten Lektion kennen.', 'neu0' => 'Es wurde nichts geändert. Setz bitte das Häkchen, wenn du sicher neu beginnen willst.', 'bestanden' => 'Meilenstein abgeschlossen. Schön, dass du dran bist. Du kommst ins nächste Kapitel.', 'nichtbest' => 'Das hat noch nicht gereicht, das ist okay. Schau dir die Hinweise an oder sprich mit Luna über die Gründe, dann versuchst du es nochmal.', 'fertig' => 'Lektion abgeschlossen. Luna hat sich das Wichtige gemerkt.' );
	$m = isset( $_GET['m'] ) ? sanitize_key( wp_unslash( $_GET['m'] ) ) : '';
	if ( isset( $msg[ $m ] ) ) { $h .= '<div class="mxk-card"><p style="margin:0">' . esc_html( $msg[ $m ] ) . '</p></div>'; }
	$p = mxkt_prog(); $it = mxkt_aktuell(); $plan = mxkt_plan();
	$lek = array_filter( $items, function ( $x ) { return 'lektion' === $x['typ']; } ); // seit 1.977.1: der Fortschritt zählt nur Lektionen
	$fertig = count( array_intersect_key( $p['done'], $lek ) ); $ges = count( $lek );
	$h .= mxkt_start_uebersicht( $it, $items, $p, $plan, $fertig, $ges );
	return $h . '</div>';
}

// Mond als SVG: $f = beleuchteter Anteil 0..1 (Neumond bis Vollmond), wird für den Mondpfad benutzt
function mxkt_mond_svg( $f, $px = 44, $fertig = false ) {
	$f = max( 0, min( 1, (float) $f ) ); $r = 20; $c = 22; $rx = $r * abs( 1 - 2 * $f ); $sw = $f < 0.5 ? 0 : 1;
	$lit = $f >= 0.995 ? '<circle cx="22" cy="22" r="20" fill="#ebd38f"/>' : ( $f <= 0.005 ? '' : '<path d="M22 2 A20 20 0 0 1 22 42 A' . round( $rx, 2 ) . ' 20 0 0 ' . $sw . ' 22 2Z" fill="#ebd38f"/>' );
	return '<svg class="mxor-mo" width="' . (int) $px . '" height="' . (int) $px . '" viewBox="0 0 44 44" aria-hidden="true"><circle cx="22" cy="22" r="20" fill="#1c1640" stroke="' . ( $fertig ? '#ebd38f' : '#6b5a30' ) . '" stroke-width="1.2"/>' . $lit . '</svg>';
}

// Start (seit 1.629.0): passt auf einen Bildschirm. Mond mit Fortschrittsring, vier Kacheln, ein Hauptknopf, eine Zeile Serie.
function mxkt_start_uebersicht( $it, $items, $p, $plan, $fertig, $ges ) {
	$n = mxkt_notizen();
	$kn = $it ? ( preg_match( '/(Klasse|Kapitel)\s*(\d+)/u', (string) $plan[ $it['modul'] ]['titel'], $mm ) ? $mm[1] . ' ' . $mm[2] : (string) $plan[ $it['modul'] ]['titel'] ) : 'Geschafft';
	$pr = $ges ? max( 0, min( 100, round( 100 * $fertig / $ges ) ) ) : 0; $um = 2 * M_PI * 96; $da = round( $um * $pr / 100, 1 );
	list( $hf, $hg ) = mxkt_heute_stand(); $ht = $hg ? $hf . ' von ' . $hg . ' Übungen heute' : 'Dein Tageslauf';
	$sat = array(
		array( 'ol', '☀️', 'Training', $ht, mxkt_url( array( 'v' => 'heute' ) ) ),
		array( 'or', '🧑‍🏫', 'Kurs', 'Alle Lektionen', mxkt_url( array( 'v' => 'gespraech' ) ) ),
		array( 'ul', '📌', 'Erkenntnisse', count( $n ) . ' festgehalten', mxkt_url( array( 'v' => 'notizen' ) ) ),
		array( 'ur', '🔮', 'Träume deuten', 'Mit Luna verstehen', mxkt_url( array( 'v' => 'deutung' ) ) ),
	);
	$ph = mxkt_phase( $it, $plan ); $bild = mxkt_bild( $ph );
	$h = mxkt_start_css() . mxkt_welt_css() . '<div class="mxor-welt" style="--bg:url(' . esc_url( mxkt_bild( 'bg' ) ) . ')"><p class="mxor-hi">' . esc_html( mxkt_hallo() ) . '</p><div class="mxor"><div class="mxor-mond"><svg viewBox="0 0 240 240" aria-hidden="true"><defs><clipPath id="mxorc"><circle cx="120" cy="120" r="82"/></clipPath></defs>'
		. '<circle cx="120" cy="120" r="96" fill="none" stroke="rgba(255,255,255,.14)" stroke-width="6"/><circle cx="120" cy="120" r="96" fill="none" stroke="#e6c76a" stroke-width="6" stroke-linecap="round" stroke-dasharray="' . $da . ' ' . round( $um, 1 ) . '" transform="rotate(-90 120 120)"/>'
		. '<image href="' . esc_url( $bild ) . '" x="38" y="38" width="164" height="164" preserveAspectRatio="xMidYMid slice" clip-path="url(#mxorc)"/><circle cx="120" cy="120" r="82" fill="none" stroke="rgba(235,211,143,.55)" stroke-width="1.2"/></svg><div class="mxor-tx"><b>' . esc_html( $kn ) . '</b><small>' . (int) $fertig . ' von ' . (int) $ges . ' Lektionen</small></div></div>';
	foreach ( $sat as $x ) { $h .= '<a class="mxor-s mxor-' . $x[0] . '" href="' . esc_url( $x[4] ) . '"><b><i aria-hidden="true">' . $x[1] . '</i>' . esc_html( $x[2] ) . '</b><small>' . esc_html( $x[3] ) . '</small></a>'; }
	$h .= '</div>' . mxkt_rueck_hinweis();
	if ( $it ) { $h .= mxkt_weiter_knopf( $it ); }
	$s = mxkt_serie();
	if ( $s['hat'] ) { $h .= '<p class="mxor-se">🔥 ' . (int) $s['serie'] . ( 1 === (int) $s['serie'] ? ' Tag' : ' Tage' ) . ' in Folge · Rekord ' . (int) $s['best'] . ( $s['heute'] ? ' · heute dabei ✓' : ' · heute noch offen' ) . '</p>'; }
	return $h . '</div>';
}

// Bilder der Startseite (seit 1.658.0): Hintergrund und Mondphasen im Medaillon
function mxkt_bild( $n ) {
	return defined( 'MXC_FILE' ) && function_exists( 'plugins_url' ) ? plugins_url( 'img/luna/' . $n . '.webp', MXC_FILE ) . '?v=' . ( defined( 'MXC_VERSION' ) ? MXC_VERSION : '1' ) : '';
}
// Mondphase wandelt mit der Klasse: Sichel am Anfang, Halbmond in der Mitte, Vollmond am Ende
function mxkt_phase( $it, $plan ) {
	if ( ! $it || ! isset( $plan[ $it['modul'] ] ) ) { return 'voll'; }
	$k = array_keys( $plan ); $pos = array_search( $it['modul'], $k, true ); $n = count( $k );
	$f = $n > 1 && false !== $pos ? $pos / ( $n - 1 ) : 0;
	return $f < 0.34 ? 'sichel' : ( $f < 0.67 ? 'halb' : 'voll' );
}
function mxkt_welt_css() {
	$q = 'html body .mxkt.mxkt.mxkt.mxkt ';
	return '<style>'
		. $q . '.mxor-welt{position:relative;margin:0 0 6px;padding:16px 14px 18px;border-radius:22px;border:1px solid rgba(217,185,95,.5);overflow:hidden;background:linear-gradient(180deg,rgba(7,5,22,.45),rgba(7,5,22,.15) 42%,rgba(7,5,22,.6)),var(--bg) 70% 50%/cover no-repeat,#0b0818;box-shadow:0 0 28px rgba(217,185,95,.12)}'
		. $q . '.mxor-hi{margin:0 0 6px;text-align:center;font-size:1.05rem;font-weight:700;color:#fff!important;-webkit-text-fill-color:#fff!important;text-shadow:0 1px 10px rgba(0,0,0,.7)}'
		. $q . '.mxor-welt .mxor{height:340px;max-width:780px}'
		. $q . '.mxor-welt .mxor-mond{width:220px;height:220px;margin:-110px 0 0 -110px;filter:drop-shadow(0 0 22px rgba(235,211,143,.38))}'
		. $q . '.mxor-welt .mxor-tx{inset:auto 0 12px 0;flex-direction:row;gap:8px;align-items:baseline;justify-content:center}'
		. $q . '.mxor-welt .mxor-tx b,' . $q . '.mxor-welt .mxor-tx small{padding:0;color:#f6e6b4!important;-webkit-text-fill-color:#f6e6b4!important;text-shadow:0 1px 8px rgba(0,0,0,.9)}'
		. $q . '.mxor-welt .mxor-tx b{font-size:1rem}'
		. $q . '.mxor-welt a.mxor-s{max-width:270px;background:rgba(10,8,30,.5)!important;border:1px solid rgba(217,185,95,.6)!important;box-shadow:0 0 16px rgba(217,185,95,.14),inset 0 0 18px rgba(255,255,255,.04)!important;-webkit-backdrop-filter:blur(10px);backdrop-filter:blur(10px)}'
		. $q . '.mxor-welt .mxor-s b{font-size:1rem;text-shadow:0 1px 6px rgba(0,0,0,.6)}'
		. $q . '.mxor-welt .mxor-s small{color:#e6dcc0!important;-webkit-text-fill-color:#e6dcc0!important}'
		. $q . '.mxor-welt a.mxst-go{background:linear-gradient(180deg,#ecd27e,#c9a63f)!important;color:#1a1405!important;-webkit-text-fill-color:#1a1405!important;border:0!important;box-shadow:0 0 22px rgba(236,210,126,.35)!important}'
		. $q . '.mxor-welt .mxor-nx,' . $q . '.mxor-welt .mxor-se{display:table;margin:8px auto 0;padding:5px 14px;border-radius:999px;background:rgba(10,8,30,.5);border:1px solid rgba(217,185,95,.35);-webkit-backdrop-filter:blur(8px);backdrop-filter:blur(8px);color:#f3ead2!important;-webkit-text-fill-color:#f3ead2!important}'
		. '@media(max-width:420px){' . $q . '.mxor-welt{padding:12px 10px 14px}' . $q . '.mxor-welt .mxor{height:300px}' . $q . '.mxor-welt .mxor-mond{width:170px;height:170px;margin:-85px 0 0 -85px}' . $q . '.mxor-welt a.mxor-s{min-height:62px;justify-content:center;padding:8px 9px}' . $q . '.mxor-welt .mxor-s b{font-size:.86rem;white-space:nowrap}' . $q . '.mxor-welt .mxor-s b i{margin-right:4px}' . $q . '.mxor-welt .mxor-nx,' . $q . '.mxor-welt .mxor-se{border-radius:16px;text-align:center}' . $q . '.mxor-welt .mxor-tx{bottom:8px}' . $q . '.mxor-welt .mxor-tx b{font-size:.85rem}' . $q . '.mxor-welt .mxor-tx small{font-size:.72rem}}'
		. $q . '.mxor-welt .mxor{height:auto;max-width:520px;display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;grid-template-rows:auto;grid-auto-rows:1fr}'
		. $q . '.mxor-welt .mxor-mond{position:static;grid-column:1/-1;width:auto;height:auto;margin:0 auto 2px;display:flex;flex-direction:column;align-items:center}'
		. $q . '.mxor-welt .mxor-mond svg{width:150px;height:150px;flex:none}'
		. $q . '.mxor-welt .mxor-tx{position:static;inset:auto;flex-direction:row;flex-wrap:wrap;justify-content:center;gap:2px 8px;margin-top:4px}'
		. $q . '.mxor-welt a.mxor-s{position:static;width:auto;max-width:none;min-height:56px;justify-content:center;padding:8px 12px}'
		. $q . '.mxor-welt a.mxor-ux{grid-column:1/-1;min-height:50px}'
		. $q . '.mxor-welt .mxor-s b{font-size:.92rem;white-space:nowrap}'
		. $q . '.mxor-welt .mxor-s small{font-size:.74rem;line-height:1.25}'
		. '@media(max-width:374px){' . $q . '.mxor-welt a.mxor-s{padding:8px 7px}' . $q . '.mxor-welt .mxor-s b{font-size:.78rem}' . $q . '.mxor-welt .mxor-s b i{margin-right:2px}}'
		. $q . '.mxor-rfw{display:flex;gap:8px;justify-content:center;margin:10px auto 0;max-width:520px}' . $q . '.mxor-rfw>a.mxor-rf{flex:1 1 0;min-width:0;padding:6px 6px;font-size:.76rem;justify-content:center;text-align:center;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}' . $q . '.mxor-welt a.mxst-go .mxst-gs{display:block;margin-top:2px;font-size:.78rem;font-weight:600;opacity:.8;white-space:normal}'
		. $q . 'a.mxor-rf{display:flex;align-items:center;gap:6px;margin:0;max-width:none;padding:6px 12px;border-radius:999px;background:rgba(10,8,30,.55);border:1px solid rgba(217,185,95,.6);font-size:.8rem;font-weight:700;color:#ebd38f!important;-webkit-text-fill-color:#ebd38f!important;text-decoration:none!important;-webkit-backdrop-filter:blur(8px);backdrop-filter:blur(8px)}'
		. '</style>';
}

function mxkt_start_css() {
	static $d = false; if ( $d ) { return ''; } $d = true;
	$y = 'html body .mxkt .mxst-';
	return '<style>'
		. $y . 'd{margin:0 0 12px;padding:14px 16px;border-radius:16px;background:linear-gradient(165deg,#171036,#0d0922)!important;border:1px solid #6b5a30!important}'
		. $y . 'dk{display:flex;gap:12px;align-items:center}.mxkt .mxst-dk>span{font-size:30px}' . $y . 'dk b{display:block;font-size:20px;color:#ebd38f!important;-webkit-text-fill-color:#ebd38f!important}' . $y . 'dk small,' . $y . 'dn{color:#c9c0e6!important;-webkit-text-fill-color:#c9c0e6!important;font-size:12px}'
		. $y . 'kv{display:grid;grid-template-columns:repeat(8,1fr);gap:6px;align-items:end;height:74px;margin:12px 0 4px}' . $y . 'kv>div{display:flex;flex-direction:column;align-items:center;justify-content:flex-end;gap:2px;height:100%}' . $y . 'kv i{display:block;width:100%;max-width:26px;border-radius:6px 6px 2px 2px;background:linear-gradient(180deg,#d4b45a,#8a7440)}' . $y . 'kv u{text-decoration:none;font-size:11px;color:#ebd38f!important;-webkit-text-fill-color:#ebd38f!important;height:14px;line-height:14px}'
		. $y . 'dm{margin-top:12px;padding:12px 14px;border-radius:14px;background:rgba(212,180,90,.1);border:1px dashed #8a7440}' . $y . 'dm b{display:block;color:#f3ead2!important;-webkit-text-fill-color:#f3ead2!important;margin-bottom:4px}' . $y . 'dm span{display:block;font-size:14px;line-height:1.45;color:#d6cdf0!important;-webkit-text-fill-color:#d6cdf0!important;margin-bottom:8px}'
		. '</style>';
}

// Kompakte Orientierungskarte (wie bei Alma): Luna und Modul, Titel, drei Zahlenkacheln mit Balken
function mxkt_stufe_html( $it ) {
	$items = mxkt_items(); $ges = count( $items ); $nr = 0; $i = 0; $p = mxkt_prog(); $plan = mxkt_plan();
	foreach ( $items as $id => $x ) { $i++; if ( $id === $it['id'] ) { $nr = $i; break; } }
	if ( ! $nr || ! $ges ) { return ''; }
	$nm = 0; $im = 0; $fm = 0;
	foreach ( $items as $id => $x ) { if ( $x['modul'] !== $it['modul'] ) { continue; } $nm++; if ( $id === $it['id'] ) { $im = $nm; } if ( isset( $p['done'][ $id ] ) ) { $fm++; } }
	$fg = count( array_intersect_key( $p['done'], $items ) ); $k = array();
	if ( 'training' === $it['typ'] ) { $lg = mxkt_item_log( $it['id'] ); $n = function_exists( 'mxkt_uplan_tage' ) ? mxkt_uplan_tage( $it['id'] ) : count( $lg ); $soll = max( 1, mxkt_tage_soll( $it ) ); $k[] = array( 'Geübt', min( $n, $soll ) . ' von ' . $soll . ( 'technik' === $it['art'] ? ' Nächten' : ' Tagen' ), 100 * min( $n, $soll ) / $soll );
		// Seit 1.954.2: bei einer Übung nur noch „Geübt x von y“
	} elseif ( function_exists( 'mxkt_neue_kap' ) && in_array( $it['modul'], mxkt_neue_kap(), true ) ) {
		// Seit 1.952.0: Kapitel x von 11 und Lektion y von z (im Kapitel)
		$kl = array_values( mxkt_neue_kap() ); $kn = array_search( $it['modul'], $kl, true ) + 1; $kf = 0;
		foreach ( $kl as $mid ) { $alle = true; $hat = false; foreach ( $items as $id => $x ) { if ( $x['modul'] === $mid && 'lektion' === $x['typ'] ) { $hat = true; if ( ! isset( $p['done'][ $id ] ) ) { $alle = false; } } } if ( $hat && $alle ) { $kf++; } }
		$ln = 0; $li = 0; $lf = 0; foreach ( $items as $id => $x ) { if ( $x['modul'] !== $it['modul'] || 'lektion' !== $x['typ'] ) { continue; } $ln++; if ( $id === $it['id'] ) { $li = $ln; } if ( isset( $p['done'][ $id ] ) ) { $lf++; } }
		$k[] = array( 'Kapitel', $kn . ' von ' . count( $kl ), 100 * $kf / max( 1, count( $kl ) ) );
		$k[] = $li ? array( 'Lektion', $li . ' von ' . $ln, 100 * $lf / max( 1, $ln ) ) : array( 'Lektionen gelesen', $lf . ' von ' . $ln, 100 * $lf / max( 1, $ln ) );
	} else {
	$k[] = array( 'Schritt im Modul', $im . ' von ' . $nm, 100 * $fm / max( 1, $nm ) );
	$k[] = array( 'Lehrplan', $nr . ' von ' . $ges, 100 * $fg / max( 1, $ges ) ); }
	return ( function_exists( 'mxtf_sitzung_css' ) ? mxtf_sitzung_css() : '' ) . '<div class="mxlg-kopf"><span class="mxtf-av mxtf-luna" aria-hidden="true">🌙</span><div><small>' . esc_html( 'training' === $it['typ'] ? mxkt_ue_kopf( $it['id'] ) : mxkt_name() . ' · ' . ( $plan[ $it['modul'] ]['titel'] ?? '' ) ) . '</small><b>' . esc_html( $it['titel'] ) . '</b></div></div>' . mxkt_l_zahlen( $k );
}

// Kacheln: Festgehalten, Nachlesen (frühere Stunden), Alle Schritte (der Lehrplan)
function mxkt_kacheln( $aktuell ) {
	if ( ! function_exists( 'mxtf_leiste' ) ) { return ''; }
	$items = mxkt_items(); $p = mxkt_prog(); $plan = mxkt_plan(); $ty = mxkt_notiz_typen(); $n = mxkt_notizen();
	$fest = '';
	foreach ( array_slice( $n, 0, 12 ) as $x ) { $fest .= '<div class="mxtf-bz"><small>' . esc_html( ( $ty[ $x['typ'] ][0] ?? '' ) . ' ' . ( $ty[ $x['typ'] ][1] ?? '' ) . ' · ' . wp_date( 'j.n.', strtotime( $x['ts'] . ' 12:00' ) ) ) . '</small><p>' . esc_html( $x['t'] ) . '</p></div>'; }
	if ( '' === $fest ) { $fest = '<p class="mxk-small" style="margin:10px 0 0">Noch nichts festgehalten. Sobald im Gespräch etwas Wichtiges entsteht, steht es hier.</p>'; }
	$nl = ''; $nn = 0; $kcss = false;
	foreach ( array_reverse( mxkt_chats(), true ) as $key => $c ) {
		if ( $key === $aktuell || ! isset( $items[ $key ] ) || ! is_array( $c ) || count( $c ) < 2 ) { continue; } $nn++; if ( $nn > 12 ) { continue; }
		$kap = function_exists( 'mxkt_kap_ist' ) && mxkt_kap_ist( $key ) ? mxkt_kap_nachlesen_inhalt( $key ) : '';
		$nl .= '<details class="mxtf-b"><summary>' . ( isset( $p['done'][ $key ] ) ? '✔ ' : '' ) . esc_html( $items[ $key ]['titel'] ) . '</summary><div style="padding:0 14px 14px">';
		if ( '' !== $kap ) { $nl .= ( $kcss ? '' : mxkt_kap_css() ) . $kap; $kcss = true; }
		else { $nl .= '<div class="mxtf-chat" style="max-height:none">'; foreach ( $c as $m ) { $nl .= mxkt_bubble( $m['r'], $m['t'] ); } $nl .= '</div>'; }
		$nl .= ( function_exists( 'mxkt_zuklappen_knopf' ) ? '<style>.mxkt-zuk{display:block;width:100%;margin:12px 0 2px;padding:10px;border:1px solid #c4b8ec;border-radius:12px;background:#ece6f9;color:#3b2a8a!important;-webkit-text-fill-color:#3b2a8a!important;font-weight:700;cursor:pointer}</style>' . mxkt_zuklappen_knopf() : '' ) . '</div></details>';
	}
	if ( '' !== $nl && function_exists( 'mxkt_zuklappen_js' ) ) { $nl .= mxkt_zuklappen_js(); }
	if ( '' === $nl ) { $nl = '<p class="mxk-small" style="margin:10px 0 0">Noch kein früheres Gespräch. Danach kannst du hier jedes Gespräch einzeln nachlesen.</p>'; }
	$al = '';
	foreach ( $plan as $mid => $m ) {
		$al .= '<p class="mxk-small" style="margin:10px 0 2px"><b>' . esc_html( $m['titel'] ) . '</b></p>'; $j = 0;
		foreach ( $items as $id => $x ) { if ( $x['modul'] !== $mid ) { continue; } $j++; $ok = isset( $p['done'][ $id ] ); $on = $id === $aktuell;
			$al .= '<div class="mxtf-sl' . ( $ok ? ' ok' : ( $on ? ' on' : '' ) ) . '"><span>' . ( $ok ? '✔' : ( $on ? '▶' : '○' ) ) . '</span><b>' . $j . '</b><em>' . esc_html( $x['titel'] ) . '</em></div>'; }
	}
	return mxtf_leiste( array( array( 'f', '📝', 'Festgehalten', count( $n ) ), array( 'n', '💬', 'Nachlesen', $nn ), array( 'a', '📋', 'Alle Schritte', count( $items ) ) ), array( 'f' => $fest, 'n' => $nl, 'a' => $al ) );
}

// Roter Faden: kurze Zusammenfassung der laufenden Stunde (aus dem Gespräch)
function mxkt_faden_inner( $it, $f ) {
	$lab = array( 'THEMA' => 'Worum es heute geht', 'VERSTANDEN' => 'Das hast du verstanden', 'BLOCKADE' => 'Was dich bremst', 'NAECHSTES' => 'Dein nächster Schritt' );
	$h = '<b>🧵 Dein roter Faden</b><small>Thema: ' . esc_html( $it['titel'] ) . '</small>';
	if ( ! is_array( $f ) ) { return $h . '<p class="mxtf-fw">Wird aus deinem Gespräch zusammengestellt …</p>'; }
	foreach ( $lab as $k => $l ) { $v = trim( (string) ( $f[ $k ] ?? '' ) ); if ( '' === $v ) { continue; } $h .= '<div class="mxtf-fz"><span>' . esc_html( $l ) . '</span><p>' . esc_html( $v ) . '</p></div>'; }
	return $h;
}
function mxkt_faden_bauen( $it, $c ) {
	if ( ! function_exists( 'mxw_claude' ) ) { return false; }
	$tr = ''; foreach ( $c as $x ) { if ( 's' === $x['r'] ) { continue; } $tr .= ( 'u' === $x['r'] ? 'Schülerin' : mxkt_name() ) . ': ' . $x['t'] . "\n"; } $tr = mb_substr( $tr, -9000 ); if ( strlen( $tr ) < 120 ) { return false; }
	$sys = 'Du fasst den roten Faden einer Klartraum-Unterrichtsstunde zusammen, damit die Schülerin nach einer Pause sofort weiß, worum es geht. Thema der Stunde: ' . $it['titel'] . ". Antworte NUR mit diesen Zeilen, jede beginnt genau so:\nTHEMA: <worum es in der Stunde geht, ein Satz>\nVERSTANDEN: <was sie bisher verstanden oder ausprobiert hat>\nBLOCKADE: <was sie bremst, falls sie es genannt hat>\nNAECHSTES: <der nächste Schritt oder die nächste Übung, falls schon klar>\nRegeln: Nutze nur, was im Gespräch wirklich gesagt wurde. Ist etwas unklar, lass die ganze Zeile weg. Pro Zeile höchstens 25 Wörter, Du-Form, kein weiterer Text.";
	$r = mxw_claude( $sys, array( array( 'role' => 'user', 'content' => "Gespräch bisher:\n" . $tr ) ), 600, 'klartraum' ); if ( empty( $r[0] ) ) { return false; }
	$o = array(); if ( preg_match_all( '/^\s*(THEMA|VERSTANDEN|BLOCKADE|NAECHSTES):\s*(.+)$/mu', (string) $r[1], $m, PREG_SET_ORDER ) ) { foreach ( $m as $x ) { $o[ $x[1] ] = mb_substr( trim( $x[2] ), 0, 300 ); } }
	return $o ? $o : false;
}
add_action( 'wp_ajax_mxkt_faden', function () {
	check_ajax_referer( 'mxkt_chat' ); if ( ! mxkt_ok() ) { wp_send_json_error( 'Kein Zugriff.' ); }
	$k = mxkt_kanal(); $items = mxkt_items(); if ( ! isset( $items[ $k ] ) ) { wp_send_json_error( 'Kein Thema.' ); }
	$c = mxkt_chat( $k ); $f = mxkt_faden_bauen( $items[ $k ], $c ); if ( ! $f ) { wp_send_json_error( 'Der rote Faden konnte gerade nicht erstellt werden.' ); }
	$fm = get_user_meta( get_current_user_id(), 'mxkl_faden', true ); $fm = is_array( $fm ) ? $fm : array(); $fm[ $k ] = array( 'f' => $f, 'n' => count( $c ) ); update_user_meta( get_current_user_id(), 'mxkl_faden', $fm );
	wp_send_json_success( array( 'html' => mxkt_faden_inner( $items[ $k ], $f ) ) );
} );

// Klarer Beginn und klares Ende einer Stunde
function mxkt_start_karte( $it, $k ) {
	$min = 'lektion' === $it['typ'] ? ( function_exists( 'mxkt_kap_ist' ) && mxkt_kap_ist( $it['id'] ) ? mxkt_kap_minuten( $it['id'] ) . ' ' : 'Etwa 15 bis 20 Minuten. ' ) : '';
	$tr = 'training' === $it['typ']; $emp = '';
	if ( $tr ) {
		$min = 'Diese Übung läuft ' . (int) mxkt_tage_soll( $it ) . ( 'technik' === $it['art'] ? ' Nächte' : ' Tage' ) . '. ';
		$p = mxkt_prog();
		// seit 1.950.1: empfohlen wird nur die eigene Lektion der Übung, wenn sie noch nicht gelesen ist
		$xid = mxkt_ue_lek( $it['id'] ); $x = mxkt_items()[ $xid ] ?? null;
		if ( $x && ! isset( $p['done'][ $xid ] ) ) { $emp = '<p class="mxkt-emp">💡 Empfohlen: erst die Lektion <a href="' . esc_url( mxkt_url( array( 'v' => 'gespraech', 'k' => $xid ) ) ) . '"><b>' . esc_html( $x['titel'] ) . '</b></a>. Du kannst die Übung trotzdem schon beginnen.</p>'; }
	}
	$st = '<style>.mxkt .mxkt-sk{margin:0 0 12px;padding:16px;border-radius:18px;border:1px solid #c4b8ec;background:#ece6f9;color:#241a4a!important;-webkit-text-fill-color:#241a4a!important}.mxkt .mxkt-sk *{color:#241a4a!important;-webkit-text-fill-color:#241a4a!important}.mxkt .mxkt-sk small{display:block;margin:0 0 4px;color:#4a3a8a!important;-webkit-text-fill-color:#4a3a8a!important;font-weight:700}.mxkt .mxkt-sk h3{margin:0 0 8px;font-size:1.25rem;line-height:1.25}.mxkt .mxkt-sk p{margin:0 0 10px;line-height:1.45}.mxkt .mxkt-sk a:not(.mxk-btn){color:#6a4f10!important;-webkit-text-fill-color:#6a4f10!important;text-decoration:underline}.mxkt .mxkt-sk .mxk-btn{display:block;width:100%;max-width:520px;margin:10px auto 0;text-align:center;box-sizing:border-box;background:#d9b95f!important;border:1px solid #b8932f!important}.mxkt .mxkt-sk .mxkt-plink{display:block;margin:8px auto 0;background:none!important;border:0!important;padding:4px;font-size:.9rem;text-decoration:underline;cursor:pointer;color:#4a3a8a!important;-webkit-text-fill-color:#4a3a8a!important}.mxkt .mxkt-sk form:has(.mxkt-plink){display:block!important;text-align:center;margin:0!important}.mxkt .mxkt-sk .mxk-btn.mxk-btn2{background:transparent!important;border:1px solid #8a7440!important}.mxkt .mxkt-sk form{display:block!important;margin:0!important}.mxkt .mxkt-sk .mxkt-emp{padding:10px 12px;border-radius:12px;background:#efe3bf;border:1px solid #d9c48a}</style>';
	$dn = mxkt_prog()['done'][ $k ] ?? null;
	if ( $dn ) { return $st . '<div class="mxkt-sk"><small>✅ Schon geschafft</small><p>' . ( ! empty( $dn['res'] ) && mb_strlen( (string) $dn['res'] ) > 4 ? esc_html( $dn['res'] ) . ' ' : '' ) . 'Zu diesem Schritt ist kein Gespräch gespeichert. Du kannst ihn jederzeit mit ' . esc_html( mxkt_name() ) . ' wiederholen oder vertiefen.</p><a class="mxk-btn" href="' . esc_url( mxkt_url( array( 'v' => 'gespraech', 'k' => $k, 'los' => 1 ) ) ) . '">▶ Mit ' . esc_html( mxkt_name() ) . ' darüber sprechen</a></div>'; }
	$par = '';
	if ( $tr && ! isset( mxkt_prog()['done'][ $k ] ) && mxkt_parallel_ok( $k ) && ! in_array( $k, (array) ( mxkt_prog()['aktiv'] ?? array() ), true ) && ( mxkt_aktuell()['id'] ?? '' ) !== $k ) { $par = mxkt_form( 'mxkt_parallel', array( 'id' => $k, 'was' => 'start' ), 'oder parallel zu deiner aktuellen Übung führen', 'mxkt-plink' ); }
	if ( $tr && function_exists( 'mxkt_unt_uetext' ) ) { // seit 1.954.2: voller Übungstext aus dem Unterricht, Abschnitte zum Aufklappen
		$ul = mxkt_ue_lek( $it['id'] ); $tx = '' !== $ul && empty( $it['eigen'] ) ? mxkt_unt_uetext( $ul, $it['id'] ) : (string) $it['text'];
		$tb = mxkt_ue_text_html( $tx ) . ( ! empty( $it['grund'] ) ? '<p>Warum: ' . esc_html( $it['grund'] ) . '</p>' : '' );
		return $st . '<div class="mxkt-sk">' . $tb . '<p>' . esc_html( $min ) . 'Mit „Übung starten“ begleitet dich ' . esc_html( mxkt_name() ) . ' dabei.</p>' . $emp
			. '<a class="mxk-btn" href="' . esc_url( mxkt_url( array_merge( array( 'v' => 'gespraech', 'k' => $k, 'los' => 1 ), isset( $_GET['u'] ) ? array( 'von' => 'ue' ) : array() ) ) ) . '">▶ Übung starten</a>' . $par . '</div>';
	}
	return $st . '<div class="mxkt-sk">' . ( $tr ? '' : '<small>🔔 ' . ( 'auswertung' === $it['typ'] ? 'Worum es in dieser Auswertung geht' : 'Worum es in dieser Lektion geht' ) . '</small>' ) . '<p>' . esc_html( $it['text'] ) . '</p><p>' . $min . esc_html( mxkt_name() ) . ( $tr ? ' erklärt dir zuerst kurz die Übung und begleitet dich dann beim Üben. Mit „Pause“ kannst du jederzeit unterbrechen.' . ( '' !== ( $ul = mxkt_ue_lek( $it['id'] ) ) && isset( mxkt_items()[ $ul ] ) ? '</p><p>Warum die Übung wirkt, steht in der Lektion <a href="' . esc_url( mxkt_url( array( 'v' => 'gespraech', 'k' => $ul ) ) ) . '">' . esc_html( mxkt_items()[ $ul ]['titel'] ) . '</a>.' : '' ) : ( function_exists( 'mxkt_kap_ist' ) && mxkt_kap_ist( $it['id'] ) ? ' trägt dir den Stoff Teil für Teil vor. Nach jedem Teil kannst du ihr Fragen stellen, am Ende fasst sie dir die Lektion zusammen. Du kannst jederzeit aufhören und später genau hier weitermachen.' : ' begrüßt dich, erklärt Schritt für Schritt, fragt nach und beendet das Gespräch selbst, sobald das Ziel erreicht ist. Mit „Pause“ kannst du jederzeit unterbrechen und später genau hier weitermachen.' ) ) . '</p>' . $emp
		. '<a class="mxk-btn" href="' . esc_url( mxkt_url( array_merge( array( 'v' => 'gespraech', 'k' => $k, 'los' => 1 ), isset( $_GET['u'] ) ? array( 'von' => 'ue' ) : array() ) ) ) . '">' . ( $tr ? '▶ Übung starten' : ( 'auswertung' === $it['typ'] ? '▶ Auswertung beginnen' : '▶ Lektion beginnen' ) ) . '</a>' . $par . '</div>';
}
// Übungstext mit ### Abschnitten: kurzer Text bleibt offen, langer Text als Abschnitte zum Aufklappen („So geht …“ ist offen)
function mxkt_ue_text_html( $t ) {
	$t = trim( (string) $t ); if ( false === strpos( $t, '### ' ) ) { return function_exists( 'mxkt_kap_para' ) ? mxkt_kap_para( $t ) : '<p>' . esc_html( $t ) . '</p>'; }
	$teile = preg_split( '/^###\s+/mu', $t ); $o = function_exists( 'mxkt_kap_para' ) ? mxkt_kap_para( (string) array_shift( $teile ) ) : '';
	foreach ( $teile as $i => $x ) { $z = explode( "\n", trim( $x ), 2 ); $h = trim( $z[0] ); $b = trim( $z[1] ?? '' );
		$o .= '<details class="mxkt-uab"' . ( 0 === mb_strpos( $h, 'So ' ) || 0 === $i && 1 === count( $teile ) ? ' open' : '' ) . '><summary>' . esc_html( $h ) . '</summary>' . ( function_exists( 'mxkt_kap_para' ) ? mxkt_kap_para( $b ) : esc_html( $b ) ) . '</details>'; }
	return $o . '<style>.mxkt .mxkt-sk details.mxkt-uab{margin:0 0 8px;border:1px solid #c4b8ec;border-radius:12px;background:#f6f2ff;padding:0 12px}.mxkt .mxkt-sk details.mxkt-uab>summary{cursor:pointer;font-weight:700;padding:10px 0}.mxkt .mxkt-sk details.mxkt-uab[open]>summary{margin:0 0 4px}</style>';
}
// Übungen, die zu einer Lektion gehören (zeigt die Abschlusskarte der Stunde)
function mxkt_lektion_uebungen( $k ) { $m = array( 'l1_1' => array( 'e1', 'e10', 'c0a' ), 'l1_2' => array( 'c0h' ), 'l1_3' => array( 'w1', 'w2', 'w3', 'w4', 'w5' ), 'l5_2' => array( 'k2', 'k9', 'k13', 'k5a' ), 'l6_2' => array( 'p2' ), 'l7_2' => array( 'h0a', 'h4', 'h7' ), 'l7_3' => array( 'h1', 'h2', 'h5', 'h6' ), 'l7_4' => array( 'h3', 'h8' ), 'l7_8' => array( 'n1', 'n2', 'n3', 'n4' ), 'l8_1' => array( 'a6', 'a9' ), 'l8_2' => array( 'a7' ), 'l8_3' => array( 'a8' ), 'l8_4' => array( 'a11' ), 'l8_6' => array( 'a12' ), 'l8_7' => array( 'a13' ), 'l8_8' => array( 'a14' ), 'l9_5' => array( 'b15' ), 'l10_3' => array( 'v6' ), 'l10_4' => array( 'v5' ), 'l10_7' => array( 'v7' ), 'l11_2' => array( 'y5' ), 'l8_9' => array( 'a10' ), 'l9_1' => array( 'b14' ), 'l9_2' => array( 'b3', 'b4' ), 'l9_3' => array( 'b7' ), 'l9_8' => array( 'b10', 'b11', 'b16' ), 'l9_12' => array( 'b9', 'b12' ), 'l9_14' => array( 'b13' ), 'l10_2' => array( 'v1' ), 'l10_5' => array( 'v2' ), 'l10_8' => array( 'v3' ), 'l10_9' => array( 'v4' ), 'l11_1' => array( 'y1', 'y4', 'y6' ), 'l11_3' => array( 'y2' ), 'l11_4' => array( 'y3' ), 'l6_4' => array( 'p6', 'p7', 'p8', 'p9' ), 'l5_3' => array( 'k1', 'k5b' ), 'l5_4' => array( 'k4', 'k5c', 'k5d' ), 'l5_5' => array( 'k3', 'k7', 'k8', 'k11', 'k12', 'k14', 'k15', 'k5e', 'k5f', 'k5g', 'k5h' ), 'l5_6' => array( 'k5i', 'k5j', 'k5k', 'k5l' ), 'l5_7' => array( 'k5', 'k6', 'k10', 'k5m', 'k5n' ), 'l4_3' => array( 't4', 't5', 't6' ), 'l4_4' => array( 't1', 't2', 't3', 't7', 't8', 't9', 't10', 't11', 't12', 't13' ), 'l4_5' => array( 'k4a' ), 'l4_6' => array( 'k4b' ), 'l4_7' => array( 'k4c', 'k4d', 'k4e' ), 'l4_8' => array( 'k4f', 'k4g', 'k4h', 'k4i' ), 'l4_9' => array( 'ab1', 'ab2', 'ab3', 'ab4', 'k4j', 'k4k' ), 'l4_10' => array( 'k4l' ), 'l1_7' => array( 'e18' ), 'l1_11' => array( 'e19' ), 'l2_6' => array( 'e16' ), 'l2_7' => array( 'e17' ), 'l3_8' => array( 'c21' ), 'l3_9' => array( 'c22', 'c23' ), 'l3_10' => array( 'c24' ), 'l3_12' => array( 'c25', 'c26' ), 'l2_2' => array( 'e4', 'e7', 'e2', 'e11', 'e12', 'e13' ), 'l2_3' => array( 'e14' ), 'l2_8' => array( 'e3', 'e5', 'e6', 'e9' ), 'l2_4' => array( 'e8', 'e15' ) ); return $m[ $k ] ?? array(); }
function mxkt_kurz( $t, $max = 150 ) {
	$t = trim( preg_replace( '/\s+/u', ' ', (string) $t ) ); if ( mb_strlen( $t ) <= $max ) { return $t; }
	$z = mb_substr( $t, 0, $max ); $p = mb_strrpos( $z, '. ' ); if ( false !== $p && $p > 50 ) { return mb_substr( $z, 0, $p + 1 ); }
	return rtrim( mb_substr( $z, 0, (int) mb_strrpos( $z, ' ' ) ), ',;:' ) . ' …';
}
function mxkt_ende_karte( $it, $k ) {
	$nx = mxkt_aktuell(); $items = mxkt_items();
	$css = '<style>.mxkt .mxkt-ende,.mxkt-ende{margin:12px 0;border-radius:18px;overflow:hidden;border:1px solid #c4b8ec;background:#ece6f9;color:#241a4a!important;-webkit-text-fill-color:#241a4a!important}.mxkt-ende *{color:#241a4a!important;-webkit-text-fill-color:#241a4a!important}.mxkt-ende .mxkt-eh{background:#2f8a5f;padding:14px 18px;font-weight:800;font-size:1.05rem}.mxkt-ende .mxkt-eh,.mxkt-ende .mxkt-eh *{color:#fff!important;-webkit-text-fill-color:#fff!important}.mxkt-ende .mxkt-eb{padding:16px 18px}.mxkt-ende h3{margin:0 0 8px;font-size:1.25rem;line-height:1.25}.mxkt-ende p{margin:0 0 10px;line-height:1.5}.mxkt-ende .mxkt-eu{margin:10px 0 0;padding:12px 14px;border-radius:14px;background:#f8f4ff;border:1px solid #d6cdf2}.mxkt-ende .mxkt-eu b{display:block;margin:0 0 4px}.mxkt-ende .mxkt-eu span{display:block;font-size:.92rem;color:#4a3a8a!important;-webkit-text-fill-color:#4a3a8a!important;margin-top:4px}.mxkt-ende .mxkt-ef form{display:block!important;margin:0!important}.mxkt-ende button.mxkt-el{width:100%;cursor:pointer;font-size:1rem;background:#d9b95f!important}.mxkt-ende .mxkt-el{display:block;margin:14px 0 0;padding:13px 16px;border-radius:14px;background:#d9b95f;border:1px solid #b8932f;text-align:center;font-weight:700;text-decoration:none}.mxkt-ende .mxkt-en{margin:12px 0 0;padding:12px 14px;border-radius:14px;background:#f8f4ff;border:1px solid #d6cdf2}.mxkt-ende .mxkt-en small{display:block;color:#4a3a8a!important;-webkit-text-fill-color:#4a3a8a!important;font-weight:700}.mxkt-ende a{text-decoration:underline}.mxkt-ende a.mxkt-el{text-decoration:none}.mxkt-ende summary.mxkt-el{list-style:none;cursor:pointer}.mxkt-ende summary.mxkt-el::-webkit-details-marker{display:none}.mxkt-ende .mxkt-ef .mxkt-el{background:#fff8e6!important}.mxkt-ende a.mxkt-eus{display:inline-block;margin-top:8px;padding:7px 14px;border-radius:10px;background:#d9b95f;border:1px solid #b8932f;font-weight:700;text-decoration:none}</style>';
	$wann = array( 'morgen' => 'gleich nach dem Aufwachen', 'abend' => 'abends vor dem Einschlafen', 'nacht' => 'nachts', 'tag' => 'tagsüber, zwischendurch' );
	$u = ''; $ids = mxkt_ue_der_lektion( $k ); // seit 1.950.1 alle Übungen der Lektion, jede mit „Übung starten“
	foreach ( $ids as $id ) {
		if ( ! isset( $items[ $id ] ) ) { continue; } $x = $items[ $id ]; $z = mxkt_zeit( $id, $x ); $d = (int) mxkt_tage_soll( $x );
		$u .= '<div class="mxkt-eu"><b>' . esc_html( mxkt_ue_name( $id ) ) . '</b>' . esc_html( mxkt_kurz( $x['text'] ) ) . '<span>Wann: ' . esc_html( $wann[ $z ] ?? 'tagsüber' ) . ' · Dauer: ' . $d . ( 'technik' === $x['art'] ? ( 1 === $d ? ' Nacht' : ' Nächte' ) : ( 1 === $d ? ' Tag' : ' Tage' ) ) . '</span><a class="mxkt-eus" href="' . esc_url( mxkt_url( array( 'v' => 'gespraech', 'k' => 'zusatz', 'u' => $id ) ) ) . '">▶ Übung starten</a></div>';
	}
	if ( 'l3_3' === $k ) { $u = '<p style="margin-top:14px"><b>Deine Checks</b></p><p>Alle 20 Checks und die Traumprobe findest du unter Übungen. Such dir aus, welche du testen willst.</p><p style="text-align:center;margin:0"><a href="' . esc_url( mxkt_url( array( 'v' => 'gespraech', 'k' => 'zusatz' ) ) ) . '">Zu den Übungen</a></p>'; }
	if ( '' !== $u ) { $u = '<details class="mxkt-eud"><summary class="mxkt-el">Übungen (' . count( $ids ) . ')</summary>' . $u . '</details><div class="mxkt-ef">' . mxkt_form( 'mxkt_lektion_start', array( 'k' => $k ), 'Training', 'mxkt-el' ) . '</div>'; }
	$zu = ( $nx && $nx['id'] !== $k ) ? '<div class="mxkt-en"><small>Als Nächstes</small><a href="' . esc_url( mxkt_url( array( 'v' => 'gespraech', 'k' => $nx['id'] ) ) ) . '">' . esc_html( $nx['titel'] ) . '</a></div>' : '';
	return $css . '<div class="mxkt-ende"><div class="mxkt-eh">✔ ' . ( 'auswertung' === $it['typ'] ? 'Auswertung beendet' : 'Lektion beendet' ) . '</div><div class="mxkt-eb"><h3>' . esc_html( $it['titel'] ) . '</h3><p>Das Gespräch ist abgeschlossen. ' . esc_html( mxkt_name() ) . ' hat sich das Wichtige gemerkt. Das Gespräch steht oben zum Nachlesen da.</p>' . $u . $zu
		. '<p style="text-align:center;margin:14px 0 0"><a href="' . esc_url( mxkt_url( array( 'v' => 'gespraech', 'k' => $k, 'offen' => 1 ) ) ) . '">Noch etwas dazu fragen</a></p></div></div>';
}

// Übungen einer Lektion starten (laufen parallel, stehen unter Training) und dorthin springen
add_action( 'admin_post_mxkt_lektion_start', function () {
	mxkt_post_ok(); $k = sanitize_key( $_POST['k'] ?? '' ); $p = mxkt_prog(); $it = mxkt_items(); $l = (array) ( $p['aktiv'] ?? array() );
	// seit 1.951.0: hat die Lektion eine Einordnung, kommen „Immer“ und Lunas Empfehlungen ins Training, sonst alle
	$ids = mxkt_ue_der_lektion( $k ); if ( function_exists( 'mxkt_unt_art' ) ) { $em = mxkt_unt_empf( $k ); $wahl = array_values( array_filter( $ids, function ( $x ) use ( $k, $em ) { return 'immer' === mxkt_unt_art( $k, $x ) || in_array( $x, $em, true ); } ) ); $hat = array_filter( $ids, function ( $x ) use ( $k ) { return '' !== mxkt_unt_art( $k, $x ); } ); if ( $hat ) { $ids = $wahl; } }
	foreach ( $ids as $id ) { if ( isset( $it[ $id ] ) && ! isset( $p['done'][ $id ] ) && ! in_array( $id, $l, true ) ) { $l[] = $id; } }
	$p['aktiv'] = array_values( $l ); mxkt_prog_save( $p ); mxkt_zurueck( array( 'v' => 'heute', 't' => 'tag', 'm' => 'parallel' ) );
} );
function mxkt_ende_chat( $c ) { $l = $c ? end( $c ) : null; return $l && 's' === ( $l['r'] ?? '' ) && preg_match( '/^✔ (Die Stunde|Das Gespräch) ist beendet/u', (string) $l['t'] ); }

// Der aktuelle Schritt: Lektion, Training mit Check-in oder Auswertung
// Eine einzige zusammenklappbare Karte: oben Schritt und Fortschritt, aufgeklappt die Anleitung und der Check-in
function mxkt_weiter_ziel( $it ) {
	// Die Stunde laeuft noch oder wurde nicht begonnen: genau dort weitermachen. Ist sie beendet, geht es zur naechsten.
	if ( 'lektion' === $it['typ'] || 'auswertung' === $it['typ'] || 'pruefung' === $it['typ'] ) {
		$c = mxkt_chat( $it['id'] );
		if ( $c && mxkt_ende_chat( $c ) ) {
			$p = mxkt_prog(); $weiter = false;
			foreach ( mxkt_items() as $id => $x ) { if ( $weiter && ! isset( $p['done'][ $id ] ) ) { return $x; } if ( $id === $it['id'] ) { $weiter = true; } }
		}
	}
	return $it;
}
function mxkt_weiter_knopf( $it ) {
	$z = mxkt_weiter_ziel( $it );
	$gl = esc_url( mxkt_url( array( 'v' => 'gespraech', 'k' => $z['id'] ) ) );
	return '<a class="mxk-btn mxst-go" href="' . $gl . '">▶ Weitermachen mit ' . esc_html( mxkt_name() ) . ( ! empty( $z['titel'] ) ? '<small class="mxst-gs">' . esc_html( $z['titel'] ) . '</small>' : '' ) . '</a>';
}

function mxkt_schritt_html( $it, $kompakt = false ) {
	$at = mxkt_arten_text(); $p = mxkt_prog();
	$kopf = '<p style="margin:0 0 6px"><span class="mxkt-tag">' . ( 'lektion' === $it['typ'] ? 'Lektion' : ( 'auswertung' === $it['typ'] ? 'Auswertung' : 'Training · ' . esc_html( $at[ $it['art'] ] ?? '' ) ) ) . '</span>' . ( $it['eigen'] ? '<span class="mxkt-tag">💡 Idee von ' . esc_html( mxkt_name() ) . '</span>' : '' ) . '</p>' . ( $kompakt ? '' : '<h3 style="margin:0 0 8px">' . esc_html( $it['titel'] ) . '</h3>' );
	$gl = esc_url( mxkt_url( array( 'v' => 'gespraech', 'k' => $it['id'] ) ) );
	if ( 'lektion' === $it['typ'] ) {
		return '<div class="mxk-card mxkt-akt">' . $kopf . '<p>' . esc_html( $it['text'] ) . '</p><p class="mxk-small">Im Gespräch erklärt dir ' . esc_html( mxkt_name() ) . ' alles Schritt für Schritt und fragt nach. ' . ( function_exists( 'mxkt_kap_ist' ) && mxkt_kap_ist( $it['id'] ) ? esc_html( mxkt_kap_minuten( $it['id'] ) ) : 'Etwa 15 bis 20 Minuten.' ) . '</p><p><a class="mxk-btn" href="' . $gl . '">Lektion beginnen</a></p></div>';
	}
	if ( 'pruefung' === $it['typ'] ) { return mxkt_pruefung_html( $it ); }
	if ( 'auswertung' === $it['typ'] ) {
		return '<div class="mxk-card mxkt-akt">' . $kopf . mxkt_rangliste_html( $it['modul'] ) . '<p>' . esc_html( $it['text'] ) . '</p><p><a class="mxk-btn" href="' . $gl . '">Auswertung mit ' . esc_html( mxkt_name() ) . ' besprechen</a></p></div>';
	}
	$lg = mxkt_item_log( $it['id'] ); $n = count( $lg ); $soll = mxkt_tage_soll( $it ); $heute = current_time( 'Y-m-d' );
	$d = isset( $_GET['d'] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $_GET['d'] ) && $_GET['d'] <= $heute ? sanitize_text_field( wp_unslash( $_GET['d'] ) ) : $heute;
	$x = $lg[ $d ] ?? array(); $fk = (array) ( mxkt_log()[ $d ]['_f'] ?? array() ); if ( function_exists( 'mxsz_faktoren' ) ) { $fk = mxsz_faktoren( get_current_user_id(), $d, $fk ); }
	if ( ! isset( $x['anz'] ) && 'check' === $it['art'] && function_exists( 'mxz_summen' ) ) { $rn = (int) ( mxz_summen( get_current_user_id(), 'reality', 'a', $d )[ $d ] ?? 0 ); if ( $rn ) { $x['anz'] = $rn; } } // Vorschlag aus dem Zähler Reality Check
	$sx = ( ( mxkt_aktuell()['id'] ?? '' ) === $it['id'] ) ? '' : '-' . $it['id'];
	$h = '<div class="mxk-card mxkt-akt" id="checkin' . esc_attr( $sx ) . '">' . $kopf . '<p style="margin:0 0 8px">' . esc_html( $it['text'] ) . '</p><p style="margin:0 0 6px"><a class="mxk-btn mxk-btn2 mxco-sm" href="' . $gl . '">Mit ' . esc_html( mxkt_name() ) . ' dazu sprechen</a></p>';
	$h .= '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxkt_checkin"><input type="hidden" name="id" value="' . esc_attr( $it['id'] ) . '">' . wp_nonce_field( 'mxkt', '_wpnonce', true, false );
	$h .= '<h4 style="margin:12px 0 2px">Check-in für heute</h4><div class="mxkt-g"><div><label class="mxkt-l" for="mxkt-d' . esc_attr( $sx ) . '">Für welchen Tag?</label><input type="date" id="mxkt-d' . esc_attr( $sx ) . '" name="d" value="' . esc_attr( $d ) . '" max="' . esc_attr( $heute ) . '" onchange="location.href=' . esc_attr( wp_json_encode( add_query_arg( 'd', '', mxkt_url() ) ) ) . '+this.value+\'#checkin\'"></div>';
	$chips = ''; $nachtfeld = '';
	$feld = function ( $k, $f ) use ( $x, $sx ) {
		$teile = explode( ' (', $f[1], 2 ); $lab = $teile[0]; $hint = isset( $teile[1] ) ? rtrim( $teile[1], ')' ) : '';
		$o = '<div><label class="mxkt-l" for="mxkt-f-' . esc_attr( $k . $sx ) . '">' . esc_html( $lab ) . ( $hint ? '<small>' . esc_html( $hint ) . '</small>' : '' ) . '</label>';
		if ( 'zahl' === $f[0] ) { return $o . '<input type="number" id="mxkt-f-' . esc_attr( $k . $sx ) . '" name="f_' . esc_attr( $k ) . '" min="0" max="300" inputmode="numeric" value="' . esc_attr( (string) ( $x[ $k ] ?? '' ) ) . '"></div>'; }
		$o .= '<select id="mxkt-f-' . esc_attr( $k . $sx ) . '" name="f_' . esc_attr( $k ) . '"><option value="">Bitte wählen …</option>';
		if ( 'skala' === $f[0] || 'skala0' === $f[0] ) { for ( $q = ( 'skala0' === $f[0] ? 0 : 1 ); $q <= 5; $q++ ) { $o .= '<option value="' . $q . '"' . ( isset( $x[ $k ] ) && (int) $x[ $k ] === $q ? ' selected' : '' ) . '>' . $q . '</option>'; } }
		else { foreach ( $f[2] as $ok => $ol ) { $o .= '<option value="' . esc_attr( $ok ) . '"' . ( ( $x[ $k ] ?? '' ) === $ok ? ' selected' : '' ) . '>' . esc_html( $ol ) . '</option>'; } }
		return $o . '</select></div>';
	};
	foreach ( mxkt_felder( $it['art'] ) as $k => $f ) {
		if ( 'multi' === $f[0] ) {
			$chips .= '<p style="margin:8px 0 4px;font-weight:700;font-size:14px">' . esc_html( $f[1] ) . '</p><div class="mxkt-ch">';
			foreach ( $f[2] as $ok => $ol ) { $chips .= '<label><input type="checkbox" name="f_' . esc_attr( $k ) . '[]" value="' . esc_attr( $ok ) . '"' . ( in_array( $ok, (array) ( $x[ $k ] ?? array() ), true ) ? ' checked' : '' ) . '><span>' . esc_html( $ol ) . '</span></label>'; }
			$chips .= '</div>'; continue;
		}
		if ( 'traum' === $k ) { $nachtfeld = $feld( $k, $f ); continue; }
		$h .= $feld( $k, $f );
	}
	$h .= '</div>' . $chips;
	$h .= '<details><summary>🛏 Nacht und Traum (freiwillig)</summary>' . ( $nachtfeld ? '<div class="mxkt-g">' . $nachtfeld . '</div>' : '' ) . '<div class="mxkt-ch" style="margin-top:6px">'; foreach ( mxkt_faktoren() as $k => $l ) { $h .= '<label><input type="checkbox" name="fk[]" value="' . esc_attr( $k ) . '"' . ( in_array( $k, $fk, true ) ? ' checked' : '' ) . '><span>' . esc_html( $l ) . '</span></label>'; } $h .= '</div></details>';
	$h .= '<label class="mxkt-l" for="mxkt-n' . esc_attr( $sx ) . '" style="margin-top:8px">Was ist dir aufgefallen? (freiwillig)</label><textarea id="mxkt-n' . esc_attr( $sx ) . '" name="n" maxlength="1500" placeholder="Wie hat es sich angefühlt? Was war schwer, was leicht?">' . esc_textarea( (string) ( $x['n'] ?? '' ) ) . '</textarea><p style="margin:10px 0 0"><button class="mxk-btn" style="width:100%">Check-in speichern</button></p></form>';
	$h .= '<details><summary>Weitere Möglichkeiten</summary><p class="mxk-small" style="margin:0 0 6px">' . ( $n >= $soll ? '<b>Du hast alle Tage geschafft.</b> Werte jetzt aus, dann kommt der nächste Schritt.' : 'Nach ' . (int) $soll . ' Check-ins wird ausgewertet. Du kannst auch früher abschließen, verlängern oder überspringen.' ) . '</p>'
		. ( $n ? mxkt_form( 'mxkt_schritt', array( 'id' => $it['id'], 'was' => 'weiter' ), $n >= $soll ? 'Auswerten und weiter' : 'Jetzt schon auswerten', $n >= $soll ? 'mxk-btn mxco-sm' : 'mxk-btn mxk-btn2 mxco-sm' ) : '' ) . mxkt_form( 'mxkt_schritt', array( 'id' => $it['id'], 'was' => 'mehr' ), '2 Tage verlängern', 'mxk-btn mxk-btn2 mxco-sm' ) . mxkt_form( 'mxkt_schritt', array( 'id' => $it['id'], 'was' => 'skip' ), 'Überspringen', 'mxk-btn mxk-btn2 mxco-sm' ) . '</details>';
	return $h . '</div>';
}
function mxkt_rangliste_html( $modul ) {
	$p = mxkt_prog(); $r = array(); $offen = array(); $t = 'color:#1b1530!important;-webkit-text-fill-color:#1b1530!important;';
	foreach ( mxkt_items() as $id => $it ) {
		$d = $p['done'][ $id ] ?? null; if ( 'training' !== $it['typ'] || ! is_array( $d ) || mxkt_kap_von( $id, $it ) !== $modul ) { continue; }
		$w = (int) ( $d['w'] ?? 0 );
		if ( $w ) { $r[] = array( $it, $d, (float) $w ); } elseif ( isset( $d['score'] ) ) { $r[] = array( $it, $d, min( 5, (float) $d['score'] ) ); } elseif ( 0 !== strpos( (string) ( $d['res'] ?? '' ), 'Übersprungen' ) ) { $offen[] = $id; }
	}
	usort( $r, function ( $a, $b ) { return $b[2] <=> $a[2]; } );
	$h = '';
	if ( $r ) { $h .= '<p style="margin:0 0 4px;' . $t . '">Deine Rangliste (oben = hat bei dir am besten gewirkt):</p>'; }
	foreach ( $r as $i => $x ) { $w = (int) ( $x[1]['w'] ?? 0 ); $h .= '<div class="mxkt-rang" style="' . $t . '"><b style="' . $t . '">' . ( $i + 1 ) . '. ' . esc_html( $x[0]['titel'] ) . '</b><br><span style="font-size:.88rem;' . $t . '">' . esc_html( ( $w ? 'Wirkung ' . $w . ' von 5' : 'Punkte ' . number_format_i18n( $x[2], 1 ) ) . ' · ' . preg_replace( '/ Wirkung: \d von 5\.$/u', '', (string) $x[1]['res'] ) ) . '</span></div>'; }
	if ( $offen && function_exists( 'mxkt_wirk_wahl' ) ) {
		$h .= '<p style="margin:12px 0 4px;' . $t . '"><b style="' . $t . '">Wie gut haben diese Übungen bei dir gewirkt?</b></p>';
		foreach ( $offen as $id ) { $h .= '<div class="mxkt-rang" style="' . $t . '"><b style="' . $t . '">' . esc_html( mxkt_items()[ $id ]['titel'] ) . '</b>' . mxkt_wirk_wahl( $id, 0 ) . '</div>'; }
	}
	if ( '' === $h ) { $h = '<p style="margin:0;' . $t . '">Sobald du eine Übung dieses Kapitels abgeschlossen hast, steht sie hier.</p>'; }
	return '<div class="mxkt-rl" data-rang="' . esc_attr( $modul ) . '" style="background:#f3ead6!important;border:1px solid #d9b95f!important;border-radius:16px;padding:12px 14px;margin:0 0 12px;' . $t . '">' . $h . '</div>' . ( function_exists( 'mxkt_uplan_js' ) ? mxkt_uplan_js() : '' );
}
// ---------------------------------------------------------------------------
// Seit 1.612.0: einheitlicher Aufbau der Luna-Reiter. Bausteine: mxkt_l_panel (Bereich, aufklappbar), mxkt_l_zahlen (Zahlenkacheln), mxkt_l_zeile (Zeile mit Status).
// Jeder Reiter hat eine eigene Akzentfarbe (Streifen oben im Bereich).
// ---------------------------------------------------------------------------
function mxkt_l_buf( $op, $x = null ) {
	static $b = array();
	if ( 'add' === $op ) { $b[] = $x; return ''; }
	$r = $b; $b = array(); return $r;
}
// Bereiche (Seit 1.613.0): am Desktop links eine Liste, rechts der Inhalt des gewählten Bereichs; am Handy klappen die Bereiche untereinander auf
function mxkt_l_panel( $icon, $titel, $meta, $inner, $offen = false, $fest = false ) {
	return mxkt_l_buf( 'add', array( $icon, $titel, (string) $meta, $inner, (bool) $offen ) );
}
function mxkt_l_wrap( $akzent, $zeile, $inner ) {
	$b = mxkt_l_buf( 'flush' ); $md = '';
	if ( $b ) {
		$solo = 1 === count( $b ); $an = 0;
		$dfl = false;
		if ( ! $solo ) { foreach ( $b as $i => $x ) { if ( $x[4] ) { $an = $i; break; } } $dfl = ! array_filter( array_column( $b, 4 ) ); }
		$nav = ''; $pn = '';
		foreach ( $b as $i => $x ) {
			$on = $solo ? $x[4] : ( $i === $an );
			$kopf = '<i class="mxlu-i" aria-hidden="true">' . $x[0] . '</i><b>' . esc_html( $x[1] ) . '</b>' . ( '' !== $x[2] ? '<em>' . esc_html( $x[2] ) . '</em>' : '' );
			$nav .= '<button type="button" class="mxlu-nb' . ( $on ? ' on' : '' ) . '" data-mxd="' . (int) $i . '">' . $kopf . '</button>';
			$pn .= '<section class="mxlu-pn' . ( $on ? ' on' : '' ) . ( $on && $dfl ? ' mxlu-dz' : '' ) . '" data-mxd="' . (int) $i . '"><button type="button" class="mxlu-ph">' . $kopf . '<span class="mxlu-pf" aria-hidden="true"></span></button><div class="mxlu-pb">' . $x[3] . '</div></section>';
		}
		$md = '<div class="mxlu-md' . ( $solo ? ' mxlu-solo' : '' ) . '">' . ( $solo ? '' : '<nav class="mxlu-nav">' . $nav . '</nav>' ) . '<div class="mxlu-pane">' . $pn . '</div></div>';
	}
	return '<div class="mxlu" style="--a:' . esc_attr( $akzent ) . '">' . ( '' !== $zeile ? '<p class="mxlu-z">' . $zeile . '</p>' : '' ) . $inner . $md . '</div>';
}
function mxkt_l_zahlen( $liste ) {
	$t = array(); $bar = '';
	foreach ( $liste as $n => $x ) { $t[] = esc_html( $x[0] ) . ': <b>' . esc_html( $x[1] ) . '</b>'; if ( ! $n && isset( $x[2] ) ) { $bar = '<span class="mxlu-zb"><u style="width:' . (int) max( 3, min( 100, round( $x[2] ) ) ) . '%"></u></span>'; } }
	return '<div class="mxlu-zl"><p>' . implode( ' <i>·</i> ', $t ) . '</p>' . $bar . '</div>';
}
function mxkt_l_zeile( $zeichen, $titel_html, $sub, $extra = '' ) {
	return '<div class="mxlu-r"><span class="mxlu-d" aria-hidden="true">' . $zeichen . '</span><div class="mxlu-t">' . $titel_html . ( '' !== $sub ? '<small>' . $sub . '</small>' : '' ) . $extra . '</div></div>';
}

// Übersicht der Gespräche mit Luna (seit 1.612.0): freies Sprechen, Wochenrückblick und alle geführten Gespräche (Lektionen, Auswertungen, Meilensteine) je Klasse
function mxkt_l_gespraeche( $k ) {
	$items = mxkt_items(); $p = mxkt_prog(); $akt = mxkt_aktuell(); $nm = mxkt_name();
	// Seit 1.950.0: Was rechts offen ist, ist links markiert. Eine offene Übung steht eingerückt unter ihrer Lektion, „Übungen“ oben ist mit markiert.
	$ou = mxkt_offene_ue(); $ol = '' !== $ou ? mxkt_ue_lek( $ou ) : ( isset( $items[ $k ] ) && 'lektion' === $items[ $k ]['typ'] ? $k : '' ); if ( '' !== $ou && 'zusatz' === sanitize_key( wp_unslash( $_GET['k'] ?? '' ) ) ) { $k = 'zusatz'; }
	$row = function ( $id, $ico, $titel, $sub, $frei = true, $tip = '', $ok = false ) use ( $k, $akt ) {
		$emp = $akt && $akt['id'] === $id && $id !== $k; // seit 1.973.0: die empfohlene nächste Lektion ist golden markiert
		if ( $emp ) { $sub = '' !== $sub ? $sub : 'Empfohlen als Nächstes'; }
		$t = $frei ? '<a href="' . esc_url( mxkt_url( array( 'v' => 'gespraech', 'k' => $id ) ) ) . '">' . esc_html( $titel ) . '</a>' : '<span class="mxlu-g">' . esc_html( $titel ) . '</span>';
		return '<div class="mxlu-r' . ( $id === $k ? ' mxlu-an' : '' ) . ( $ok ? ' mxlu-ok' : '' ) . ( $emp ? ' mxlu-emp' : '' ) . '"' . ( $emp ? ' style="background:rgba(217,185,95,.16);box-shadow:inset 3px 0 0 #d9b95f;border-radius:8px"' : '' ) . ( '' !== $tip ? ' title="' . esc_attr( $tip ) . '"' : '' ) . '><span class="mxlu-d" aria-hidden="true">' . $ico . '</span><div class="mxlu-t">' . $t . ( '' !== $sub ? '<small>' . esc_html( $sub ) . '</small>' : '' ) . '</div></div>';
	};
	$b = '<div class="mxlg-top">' . $row( 'lehrplan', '📋', 'Lehrplan', '' ) . $row( 'zusatz', '🏋️', 'Übungen', '' ) . $row( 'lehrtexte', '📖', 'Nachlesen', '' ) . '</div>';
	$offen = '' !== $ou ? mxkt_ue_kap( $ou ) : ( isset( $items[ $k ] ) ? $items[ $k ]['modul'] : ( $akt ? $akt['modul'] : '' ) );
	$ge = 0;
	foreach ( mxkt_plan() as $mid => $m ) {
		$z = ''; $n = 0; $g = 0;
		foreach ( $items as $id => $it ) {
			if ( $it['modul'] !== $mid ) { continue; }
			if ( 'training' === $it['typ'] ) { continue; } // seit 1.916.2 stehen Übungen nur im Reiter Übungen
			$zl = 'lektion' === $it['typ']; if ( $zl ) { $n++; } $dn = isset( $p['done'][ $id ] ); $fr = mxkt_frei( $id ); $c = mxkt_chat( $id ); $ist = $akt && $akt['id'] === $id;
			$ico = $dn ? '✅' : ( $ist ? '🔖' : ( $c ? '💬' : ( $fr ? ( 'training' === $it['typ'] ? '🏋' : '○' ) : '🔒' ) ) );
			$typ = 'lektion' === $it['typ'] ? 'Lektion' : ( 'pruefung' === $it['typ'] ? 'Meilenstein' : ( 'training' === $it['typ'] ? 'Übung · ' . (int) mxkt_tage_soll( $it ) . ( 'technik' === $it['art'] ? ' Nächte' : ' Tage' ) . ( mxkt_wahlfrei( $it, $p ) ? ' · freiwillig' : '' ) : 'Auswertung' ) );
			$sub = $typ . ( $dn ? ' · geschafft' : ( $c ? ' · begonnen' : ( $fr ? '' : ' · noch gesperrt' ) ) );
			// Seit 1.913.0: eine Zeile je Eintrag, der Stand steht im Symbol; nur bei Übungen bleibt die Dauer als kleines Etikett
			$z .= $row( $id, $ico, $it['titel'], '', $fr, '', $dn ); if ( $dn && $zl ) { $g++; }
			if ( $id === $ol ) { foreach ( mxkt_ue_der_lektion( $id ) as $uid ) { $tz = mxkt_ue_tz( $uid, $items[ $uid ] ); $z .= '<div class="mxlu-r mxlu-ue' . ( $uid === $ou ? ' mxlu-an' : '' ) . ( isset( $p['done'][ $uid ] ) ? ' mxlu-ok' : '' ) . '"><span class="mxlu-d" aria-hidden="true">' . $tz[0] . '</span><div class="mxlu-t"><a href="' . esc_url( mxkt_ue_link( $uid ) ) . '"' . ( $uid === $ou ? ' aria-current="page"' : '' ) . ' title="' . esc_attr( mxkt_ue_name( $uid ) ) . '">' . esc_html( mxkt_ue_menuname( $uid ) ) . '</a></div></div>'; } }
		}
		if ( ! $n ) { continue; }
		$ge += $g; $bald = ! in_array( $mid, mxkt_neue_kap(), true );
		$kl = preg_match( '/(Klasse|Kapitel)\s*(\d+):?\s*(.*)/u', (string) $m['titel'], $mm ) ? array( $mm[1] . ' ' . $mm[2], $mm[3] ) : array( (string) $m['titel'], '' );
		$b .= '<details class="mxlg-kl' . ( $g >= $n ? ' fertig' : ( $g ? ' lauf' : '' ) ) . ( $akt && $akt['modul'] === $mid ? ' akt' : '' ) . '"' . ( $mid === $offen ? ' open' : '' ) . '><summary>' . mxkt_mond_svg( $n ? $g / $n : 0, 26, $g >= $n ) . '<span class="mxpf-t"><b>' . esc_html( $kl[0] ) . '</b><small>' . esc_html( $kl[1] ) . '</small></span><em>' . ( $bald ? 'bald' : (int) $g . '/' . (int) $n ) . '</em></summary>' . ( $bald ? '<p class="mxlg-bald">Wird bald verfügbar sein</p>' : '' ) . $z . '</details>';
	}
	return '<section class="mxlu-pn on mxlg-pn"><div class="mxlg-b">' . $b . '<p class="mxlu-z" style="margin:10px 0 0"><a href="' . esc_url( mxkt_url( array( 'v' => 'plan' ) ) ) . '" style="color:#ebd38f!important;-webkit-text-fill-color:#ebd38f!important">⚙ Rangliste, Kapitel überspringen, Kurs neu beginnen</a></p></div></section>';
}
// Seit 1.614.0: Gesprächsseite mit der Liste links (Klassen einklappbar) und dem Chat rechts; am Handy steht der Chat oben
function mxkt_lg_wrap( $liste, $rechts ) {
	return '<div class="mxlu mxlg">' . mxkt_l_mobil() . '<div class="mxlg-l">' . $liste . '</div><div class="mxlg-r">' . $rechts . '</div></div>';
}
// Seit 1.633.4: am Handy statt der langen Liste eine aufklappbare Flieder-Auswahl (Frei sprechen, Wochenrückblick, Lektionen je Klasse); am Desktop ausgeblendet
function mxkt_l_mobil() {
	$items = mxkt_items(); $p = mxkt_prog(); $akt = mxkt_aktuell();
	$k = isset( $_GET['k'] ) ? sanitize_key( wp_unslash( $_GET['k'] ) ) : ''; if ( 'ue' === sanitize_key( wp_unslash( $_GET['von'] ?? '' ) ) ) { $k = 'zusatz'; }
	$ou = mxkt_offene_ue(); $ol = '' !== $ou ? mxkt_ue_lek( $ou ) : ( isset( $items[ $k ] ) && 'lektion' === $items[ $k ]['typ'] ? $k : '' ); if ( '' !== $ou && 'zusatz' === sanitize_key( wp_unslash( $_GET['k'] ?? '' ) ) ) { $k = 'zusatz'; } // seit 1.950.0 wie am Desktop
	$lb = isset( $items[ $k ] ) ? 'Alle Lektionen' : ( 'woche' === $k ? 'Wochenrückblick' : ( mxkt_mw_nr( $k ) ? 'Rückblick nach Woche ' . mxkt_mw_nr( $k ) : ( 'lehrplan' === $k ? 'Lehrplan' : ( 'lehrtexte' === $k ? 'Nachlesen' : ( 'zusammenfassungen' === $k ? 'Nachlesen' : ( 'zusatz' === $k ? ( '' !== $ou ? mxkt_ue_name( $ou ) : 'Übungen' ) : ( 'frei' === $k ? 'Frei sprechen' : ( $akt ? $akt['titel'] : 'Lektionen' ) ) ) ) ) ) ) );
	$row = function ( $id, $ico, $titel, $sub, $frei = true, $tip = '', $ok = false ) use ( $k, $akt ) {
		$emp = $akt && $akt['id'] === $id && $id !== $k; if ( $emp ) { $sub = '' !== $sub ? $sub : 'Empfohlen als Nächstes'; }
		$in = '<span class="mxlm-i" aria-hidden="true">' . $ico . '</span><span class="mxlm-t"><b>' . esc_html( $titel ) . '</b>' . ( '' !== $sub ? '<small>' . esc_html( $sub ) . '</small>' : '' ) . '</span>';
		return $frei ? '<a class="mxlm-r' . ( $id === $k ? ' an' : '' ) . ( $ok ? ' ok' : '' ) . ( $emp ? ' emp' : '' ) . '"' . ( $emp ? ' style="background:rgba(217,185,95,.16);box-shadow:inset 3px 0 0 #d9b95f"' : '' ) . ' href="' . esc_url( mxkt_url( array( 'v' => 'gespraech', 'k' => $id ) ) ) . '">' . $in . '</a>' : '<span class="mxlm-r zu">' . $in . '</span>';
	};
	$bt = function ( $id, $ico, $titel, $sub ) use ( $k ) {
		return '<a class="mxlm-bt' . ( $id === $k ? ' an' : '' ) . '" href="' . esc_url( mxkt_url( array( 'v' => 'gespraech', 'k' => $id ) ) ) . '"><span aria-hidden="true">' . $ico . '</span><b>' . esc_html( $titel ) . '</b></a>';
	};
	$bts = ''; $b = '<div class="mxlm-top">' . $row( 'lehrplan', '📋', 'Lehrplan', '' ) . $row( 'zusatz', '🏋️', 'Übungen', '' ) . $row( 'lehrtexte', '📖', 'Nachlesen', '' ) . '</div>';
	$offen = '' !== $ou ? mxkt_ue_kap( $ou ) : ( isset( $items[ $k ] ) ? $items[ $k ]['modul'] : ( $akt ? $akt['modul'] : '' ) ); $ge = 0;
	foreach ( mxkt_plan() as $mid => $m ) {
		$z = ''; $n = 0; $g = 0;
		foreach ( $items as $id => $it ) {
			if ( $it['modul'] !== $mid ) { continue; }
			if ( 'training' === $it['typ'] ) { continue; } // seit 1.916.2 stehen Übungen nur im Reiter Übungen
			$zl = 'lektion' === $it['typ']; if ( $zl ) { $n++; } $dn = isset( $p['done'][ $id ] ); $fr = mxkt_frei( $id ); $ist = $akt && $akt['id'] === $id;
			$ico = $dn ? '✅' : ( $ist ? '🔖' : ( $fr ? '○' : '🔒' ) );
			$typ = 'lektion' === $it['typ'] ? 'Lektion' : ( 'pruefung' === $it['typ'] ? 'Meilenstein' : ( 'training' === $it['typ'] ? 'Übung' : 'Auswertung' ) );
			$z .= $row( $id, $ico, $it['titel'], '', $fr, '', $dn ); if ( $dn && $zl ) { $g++; }
			if ( $id === $ol ) { foreach ( mxkt_ue_der_lektion( $id ) as $uid ) { $tz = mxkt_ue_tz( $uid, $items[ $uid ] ); $z .= '<a class="mxlm-r mxlm-ue' . ( $uid === $ou ? ' an' : '' ) . ( isset( $p['done'][ $uid ] ) ? ' ok' : '' ) . '" href="' . esc_url( mxkt_ue_link( $uid ) ) . '"' . ( $uid === $ou ? ' aria-current="page"' : '' ) . '><span class="mxlm-i" aria-hidden="true">' . $tz[0] . '</span><span class="mxlm-t"><b>' . esc_html( mxkt_ue_menuname( $uid ) ) . '</b></span></a>'; } }
		}
		if ( ! $n ) { continue; }
		$ge += $g; $bald = ! in_array( $mid, mxkt_neue_kap(), true );
		$kl = preg_match( '/(Klasse|Kapitel)\s*(\d+):?\s*(.*)/u', (string) $m['titel'], $mm ) ? array( $mm[1] . ' ' . $mm[2], $mm[3] ) : array( (string) $m['titel'], '' );
		$b .= '<details class="mxlm-k' . ( $g >= $n ? ' fertig' : '' ) . '"' . ( $mid === $offen ? ' open' : '' ) . '><summary><span class="mxlm-t"><b>' . esc_html( $kl[0] ) . '</b><small>' . esc_html( $kl[1] ) . '</small></span><em>' . ( $bald ? 'bald' : (int) $g . '/' . (int) $n ) . '</em></summary>' . ( $bald ? '<p class="mxlm-bald">Wird bald verfügbar sein</p>' : '' ) . $z . '</details>';
	}
	return '<div class="mxlm' . ( '' === $k ? ' auf start' : '' ) . '">' . $bts . '<button type="button" class="mxlm-tg" aria-expanded="false" onclick="var w=this.parentNode;w.classList.toggle(\'auf\');this.setAttribute(\'aria-expanded\',w.classList.contains(\'auf\'))"><span class="mxlm-t"><small>Lektionen &amp; Gespräche</small><b>' . esc_html( $lb ) . '</b></span><em>' . (int) $ge . ' geschafft</em><i aria-hidden="true">▾</i></button><div class="mxlm-b">' . $b . '</div></div>';
}

function mxkt_plan_html() {
	$p = mxkt_prog(); $items = mxkt_items(); $akt = mxkt_aktuell(); $nm = mxkt_name();
	$ges = 0; $fe = 0; foreach ( $items as $xid => $xi ) { if ( 'lektion' !== $xi['typ'] ) { continue; } $ges++; if ( isset( $p['done'][ $xid ] ) ) { $fe++; } }
	$kl = 0; $kf = 0; $inn = '';
	foreach ( mxkt_plan() as $mid => $m ) {
		$pid = ''; $alle = 0; $fert = 0; foreach ( $items as $xid => $xi ) { if ( $xi['modul'] === $mid && 'training' !== $xi['typ'] ) { if ( 'lektion' === $xi['typ'] ) { $alle++; if ( isset( $p['done'][ $xid ] ) ) { $fert++; } } if ( 'pruefung' === $xi['typ'] ) { $pid = $xid; } } }
		$kl++; if ( $alle && $fert >= $alle ) { $kf++; }
		$zeug = $pid ? ( isset( $p['done'][ $pid ] ) ? '✅ Meilenstein: ' . esc_html( $p['done'][ $pid ]['res'] ) : '📝 Meilenstein noch offen' ) : ( $alle && $fert >= $alle ? '✅ Kapitel abgeschlossen' : '' );
		$z = '<p class="mxlu-k">' . esc_html( $m['ziel'] ) . '</p>' . ( '' !== $zeug ? '<p class="mxlu-zg">' . $zeug . '</p>' : '' );
		foreach ( $items as $id => $it ) {
			if ( mxkt_kap_von( $id, $it ) !== $mid ) { continue; } $dn = $p['done'][ $id ] ?? null; $ist = $akt && $akt['id'] === $id;
			$z .= mxkt_l_zeile( $dn ? '✅' : ( $ist ? '👉' : '○' ), '<a href="' . esc_url( mxkt_url( array( 'v' => 'gespraech', 'k' => $id ) ) ) . '">' . ( $it['eigen'] ? '💡 ' : '' ) . esc_html( $it['titel'] ) . '</a>', esc_html( $dn ? $dn['res'] : mb_substr( $it['text'], 0, 110 ) . ( mb_strlen( $it['text'] ) > 110 ? ' …' : '' ) ), $dn ? mxkt_form( 'mxkt_zurueck', array( 'id' => $id ), 'Wiederholen', 'mxk-btn mxk-btn2 mxco-sm' ) : '' );
		}
		$z .= '<div class="mxlu-u"><p class="mxlu-kl">🏆 Rangliste</p>' . mxkt_rangliste_html( $mid ) . '</div>';
		if ( $fert < $alle ) { $z .= '<div class="mxlu-ak"><span>Du kennst dieses Kapitel schon?</span>' . mxkt_form( 'mxkt_klasse_skip', array( 'modul' => $mid ), 'Dieses Kapitel überspringen', 'mxk-btn mxk-btn2 mxco-sm' ) . '</div>'; }
		$inn .= mxkt_l_panel( '🏫', $m['titel'], $fert . ' von ' . $alle, $z, (bool) ( $akt && $akt['modul'] === $mid ) );
	}
	$h = mxkt_l_zahlen( array( array( 'Lektionen', $fe . ' von ' . $ges, $ges ? 100 * $fe / $ges : 0 ), array( 'Kapitel', $kf . ' von ' . $kl, $kl ? 100 * $kf / $kl : 0 ), array( 'Jetzt dran', $akt ? mb_substr( (string) $akt['titel'], 0, 22 ) : 'Geschafft' ) ) ) . $inn;
	$nu = mxkt_neu();
	$h .= mxkt_l_panel( '🔄', 'Kurs ganz neu beginnen', '', '<p class="mxlu-k">' . ( '' !== $nu ? 'Neustart seit ' . esc_html( wp_date( 'j.n.Y', strtotime( $nu . ' 12:00' ) ) ) . '. ' : '' ) . 'Der Unterricht fängt wieder bei Schritt 1 an. ' . esc_html( $nm ) . ' weiß dann nichts mehr über dich und sieht nur Träume ab dem Neustart. Dein bisheriger Stand (Gespräche, Fortschritt, Check-ins, Erkenntnisse) wird vorher gesichert und nicht gelöscht, Traumjournal und Einträge bleiben unverändert.</p>'
		. '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxkt_neustart">' . wp_nonce_field( 'mxkt', '_wpnonce', true, false ) . '<label class="mxlu-ck"><input type="checkbox" name="sicher" value="1"> <span>Ja, ich will den Kurs ganz neu beginnen.</span></label><button class="mxk-btn mxk-btn2">Kurs neu beginnen</button></form>' );
	return mxkt_l_wrap( '#7c5ad6', 'Offen, ohne Enddatum. Alle Lektionen sind offen, am besten gehst du sie der Reihe nach durch. Die Übungen stehen im Kurs unter „Übungen“.', $h );
}
function mxkt_faktoren_html() {
	$l = mxkt_log(); $tr = mxkt_traeume( 200 ); $z = array();
	foreach ( mxkt_faktoren() as $k => $lab ) {
		$mit = array( 0, 0 ); $ohne = array( 0, 0 );
		foreach ( $l as $d => $x ) { if ( ! isset( $x['_f'] ) || ! isset( $tr[ $d ] ) ) { continue; } $e = 'nichts' !== $tr[ $d ]['art'] ? 1 : 0; if ( in_array( $k, $x['_f'], true ) ) { $mit[0]++; $mit[1] += $e; } else { $ohne[0]++; $ohne[1] += $e; } }
		if ( $mit[0] >= 3 && $ohne[0] >= 3 ) { $a = round( 100 * $mit[1] / $mit[0] ); $b = round( 100 * $ohne[1] / $ohne[0] ); if ( abs( $a - $b ) >= 15 ) { $z[ sprintf( '%03d', abs( $a - $b ) ) . $k ] = $lab . ': erinnert in ' . $a . ' % der Nächte, sonst in ' . $b . ' %'; } }
	}
	krsort( $z );
	return '<div class="mxkt-m">' . ( $z ? '<ul><li>' . implode( '</li><li>', array_map( 'esc_html', $z ) ) . '</li></ul>' : '<p class="mxk-small">Sobald du an mindestens 3 Nächten mit und 3 ohne einen Faktor (aus dem Check-in) einen Traum oder „Nichts erinnert“ eingetragen hast, siehst du hier deutliche Unterschiede.</p>' ) . '</div>';
}
function mxkt_lehrer_html() {
	$g = trim( (string) get_user_meta( get_current_user_id(), 'mxkl_ged', true ) );
	return mxkt_l_panel( '🧑‍🏫', 'Was ' . mxkt_name() . ' über dich weiß', '', '<p class="mxlu-k">' . esc_html( mxkt_name() ) . ' schreibt das nach jeder Lektion und nach längeren Gesprächen selbst fort: dein Blockaden-Profil, deine Traumzeichen, was wirkt und was nicht.</p><div class="mxlu-w">' . ( '' !== $g ? esc_html( $g ) : 'Noch nichts. Das füllt sich mit der ersten Lektion.' ) . '</div>', false );
}

// ---------------------------------------------------------------------------
// Lehrer (KI): Gespräch pro Schritt oder frei, Gedächtnis, eigene Übungen
// ---------------------------------------------------------------------------
function mxkt_chats() { $c = get_user_meta( get_current_user_id(), 'mxkl_chat', true ); return is_array( $c ) ? $c : array(); }
function mxkt_chat( $k ) { $c = mxkt_chats(); return isset( $c[ $k ] ) && is_array( $c[ $k ] ) ? $c[ $k ] : array(); }
function mxkt_chat_save( $k, $m ) { $c = mxkt_chats(); $c[ $k ] = array_slice( $m, -80 ); update_user_meta( get_current_user_id(), 'mxkl_chat', $c ); }
// Daten aus dem Logbuch (Zyklus, Stimmung, Energie, Schlaf), damit Luna sie kennt und nicht erneut erfassen lässt
function mxkt_logbuch_text() {
	if ( ! function_exists( 'mxtb_set' ) || ! function_exists( 'mxtb_phase' ) ) { return ''; }
	$s = mxtb_set(); $o = ''; $heute = current_time( 'Y-m-d' );
	if ( ! empty( $s['zyk'] ) ) {
		$z = $s['zyk']; sort( $z ); $ph = mxtb_phase( $heute, $s ); $dat = function ( $d ) { return wp_date( 'j.n.Y', strtotime( $d . ' 12:00' ) ); };
		$o .= 'Zyklus (aus ihrem Logbuch): Periodenstarts ' . implode( ', ', array_map( $dat, array_slice( $z, -4 ) ) ) . '.';
		if ( ! empty( $s['ov'] ) ) { $ov = $s['ov']; sort( $ov ); $o .= ' Bestätigte Eisprünge: ' . implode( ', ', array_map( $dat, array_slice( $ov, -4 ) ) ) . '.'; }
		if ( $ph ) { $o .= ' Heute: Zyklustag ' . (int) $ph['tag'] . ', ' . ( mxtb_phasen()[ $ph['phase'] ] ?? '' ) . ', Eisprung ' . ( $ph['ov_fest'] ? 'am ' : 'geschätzt ca. ' ) . $dat( $ph['ov_dat'] ) . ', nächste Periode ca. ' . $dat( $ph['per_dat'] ) . '.'; }
		$o .= "\n";
	}
	$e = function_exists( 'mxtb_eintraege' ) ? mxtb_eintraege() : array(); krsort( $e ); $n = 0; $z = '';
	foreach ( $e as $d => $x ) {
		if ( $n >= 10 ) { break; } $f = (array) ( $x['f'] ?? array() ); $t = array();
		if ( ! empty( $x['st'] ) ) { $t[] = 'Stimmung ' . (int) $x['st'] . '/5'; } if ( ! empty( $x['en'] ) ) { $t[] = 'Energie ' . (int) $x['en'] . '/5'; }
		if ( ! empty( $f['ko_schlaf'] ) ) { $t[] = 'Schlafqualität ' . (int) $f['ko_schlaf'] . '/5'; } if ( ! empty( $f['ko_dauer'] ) ) { $t[] = 'Schlaf ' . ( is_array( $f['ko_dauer'] ) ? implode( '/', $f['ko_dauer'] ) : $f['ko_dauer'] ); }
		if ( $t ) { $n++; $z .= '- ' . wp_date( 'j.n.', strtotime( $d . ' 12:00' ) ) . ': ' . implode( ', ', $t ) . "\n"; }
	}
	if ( '' !== $z ) { $o .= "Logbuch der letzten Tage:\n" . $z; }
	return $o;
}
// Seit 1.537.0 in drei Teilen wie bei Alma (siehe mxw_claude, Blöcke): A = fester Auftrag (ändert sich nie), B = das große Datenpaket der Person,
// C = Lehrplan, Stunde, Check-ins, Gedächtnis, Traumtagebuch, Logbuch, Notizen (ändert sich laufend, ist aber klein). Der Inhalt ist derselbe wie vorher.
// $eigen (seit 1.981.0): der Aufrufer gibt Länge, Schluss und Befehle selbst vor (Fragen zur Lektion, Tagesgespräch), sonst widersprechen sich die Regeln
function mxkt_system_teile( $k, $eigen = false ) {
	$t = explode( "\x1E", mxkt_system_roh( $k, $eigen ), 2 );
	$ue = 'training' === ( mxkt_items()[ $k ]['typ'] ?? '' ); // seit 1.971.1: Übungsgespräche bekommen keine persönlichen Daten aus anderen Bereichen
	return array( $t[0], ! $ue && function_exists( 'mxan_al_prompt' ) ? mxan_al_prompt( 'Luna' ) : '', (string) ( $t[1] ?? '' ) );
}
function mxkt_system( $k ) { $t = mxkt_system_teile( $k ); return $t[0] . $t[2] . $t[1]; }
function mxkt_system_roh( $k, $eigen = false ) {
	$items = mxkt_items(); $plan = mxkt_plan(); $p = mxkt_prog(); $it = $items[ $k ] ?? null; $akt = mxkt_aktuell();
	$ueb = ''; foreach ( $plan as $mid => $m ) { $ueb .= '- ' . $m['titel'] . ': '; $t = array(); foreach ( $items as $id => $x ) { if ( $x['modul'] === $mid ) { $t[] = $x['titel'] . ( isset( $p['done'][ $id ] ) ? ' (erledigt)' : '' ); } } $ueb .= implode( ', ', $t ) . "\n"; }
	$erg = ''; foreach ( $p['done'] as $id => $d ) { if ( isset( $items[ $id ] ) && 'training' === $items[ $id ]['typ'] ) { $erg .= '- ' . $items[ $id ]['titel'] . ': ' . $d['res'] . "\n"; } }
	$tr = array_reverse( mxkt_traeume( 30 ), true ); $o = ''; $n = 0;
	foreach ( $tr as $t => $x ) { if ( $n >= 14 || strlen( $o ) > 6000 ) { break; } $n++; $o .= '- ' . wp_date( 'j.n.', strtotime( $t . ' 12:00' ) ) . ' (' . ( function_exists( 'mxtr_arten' ) ? ( mxtr_arten()[ $x['art'] ] ?? $x['art'] ) : $x['art'] ) . '): ' . mb_substr( $x['tx'], 0, 400 ) . "\n"; }
	$lg = ''; if ( $it && 'training' === $it['typ'] ) { foreach ( mxkt_item_log( $it['id'] ) as $d => $x ) { $z = array(); foreach ( $x as $kk => $vv ) { if ( '' !== $vv && array() !== $vv ) { $z[] = $kk . '=' . ( is_array( $vv ) ? implode( '+', $vv ) : $vv ); } } $lg .= '- ' . $d . ': ' . implode( ', ', $z ) . "\n"; } }
	$g = trim( (string) get_user_meta( get_current_user_id(), 'mxkl_ged', true ) );
	if ( $it && 'training' === $it['typ'] ) { $o = ''; $g = ''; } // seit 1.971.1: im Übungsgespräch geht es nur um die Übung
	$s = 'Du bist ' . mxkt_name() . ", Klartraumlehrerin im Einzelunterricht in der Matrixxer Academy. Deine Schülerin heißt {{NAME}}. Du kennst sie noch nicht: Nimm nichts über sie an (weder Vorerfahrung noch Fähigkeiten oder Weltbild), sondern frage danach und lerne sie im Gespräch kennen. Alles, was du über sie weißt, steht unten im Gedächtnis oder hat sie dir in diesem Gespräch gesagt. Ziel: Sie soll Schritt für Schritt wirklich Klarträume auslösen können, auch wenn sie ganz am Anfang steht. Erkläre ohne Fachwörter, oder erkläre sie sofort.\n\n"
		. "So unterrichtest du: wie ein erfahrene, warme und klare Lehrerin, Schritt für Schritt. Erkläre in kleinen Portionen, stelle immer nur EINE Frage auf einmal, prüfe, ob sie es verstanden hat, und sag genau, worauf sie achten soll und welche Fehler typisch sind. Finde mit ihr heraus, warum etwas nicht klappt (Blockaden, Schlaf, Erwartung, Technikfehler) und passe deine Schritte an. Nutze dein Wissen aus Traumforschung und Praxis (zum Beispiel LaBerge, Tholey, Stumbrys, SSILD, FILD, DEILD, prospektives Gedächtnis, Schlafzyklen) und bring ausdrücklich auch weniger bekannte und eigene, neue Ideen ein: ungewöhnliche Reality Checks, Sätze vor dem Einschlafen, Übungen, die zu ihr und ihren Fähigkeiten passen. Das Übliche hilft vielen nicht. Keine Dosierungsempfehlungen für Substanzen.\n\n"
		. ( function_exists( 'mxam_aspekt_sicht' ) ? mxam_aspekt_sicht( 'traum' ) : '' ) . "Im Unterricht nutzt du das dort, wo es hilft: bei Traumfiguren, Albträumen, Angst im Traum und bei der Frage, wer sie im Traum war. Dein Hauptthema bleibt das Klarträumen.\n\n"
		. ( $eigen ? '' : "Eigene Übungen in den Lehrplan setzen: Wenn du ihr eine neue, konkrete Übung zum Trainieren über mehrere Tage gibst und sie einverstanden ist, schreibe am Ende deiner Antwort genau eine Zeile in dieser Form (sie wird automatisch in ihren Lehrplan eingefügt und ihr nicht als Code angezeigt):\n[[UEBUNG: Titel | Anleitung in 2 bis 4 Sätzen mit worauf achten | Anzahl Tage 2 bis 7 | Art | Grund in einem kurzen Satz, warum du ihr diese Übung gibst (zum Beispiel: weil sie gesagt hat, dass …)]]\nArt ist eines von: erinnerung, check, trigger, technik, halten. Höchstens eine Übung pro Antwort, nur wenn sie wirklich etwas Neues bringt.\n\n" )
		. "Ton: Deutsch, Du-Form, warm, direkt, ruhig, keine Überschriften, Listen nur wenn du mehrere Checks oder Schritte erklärst. Keine Floskeln, keine Hinweise auf KI-Grenzen. Komm schnell auf den Punkt, keine Wiederholungen, keine zwei Erklärungen für dasselbe. Gibst du ihr einen Satz oder eine Übung zum Sprechen oder Tun, nenne nur den Satz oder die Übung selbst, ohne lange Einleitung. " . ( $eigen ? "Wie lang du antwortest und wie du endest, steht unten im Auftrag für dieses Gespräch.\n\n" : "LÄNGE: höchstens 4 Sätze, nur bei einer echten Erklärung länger. ENDE: Beende deine Antwort mit genau einer konkreten Frage, einer kleinen Aufforderung oder dem nächsten Schritt, damit es für sie weitergeht. Sag nie „Für heute sind wir durch“ oder „Schluss für heute“. Ist alles besprochen, sag in ein bis zwei Sätzen, was sie geschafft hat und was als Nächstes ansteht.\n\n" )
		. "\x1E" . "Der Lehrplan:\n" . $ueb
		. ( $it ? "\nDieses Gespräch gehört zu: " . $plan[ $it['modul'] ]['titel'] . ' → ' . ( 'lektion' === $it['typ'] ? 'Lektion' : ( 'auswertung' === $it['typ'] ? 'Auswertung' : ( 'pruefung' === $it['typ'] ? 'Meilenstein' : 'Training (' . mxkt_tage_soll( $it ) . ' Tage)' ) ) ) . ': ' . $it['titel'] . "\nInhalt und Ziel: " . $it['text'] . "\n" . ( ! empty( mxkt_lehrtexte()[ $it['id'] ] ) ? "Diesen Lehrtext hat sie vor sich und liest ihn selbst. Wiederhole ihn nicht, sondern vertiefe ihn, beantworte ihre Fragen und prüfe mit höchstens zwei kurzen Verständnisfragen, ob sie es verstanden hat:\n" . mxkt_lehrtexte()[ $it['id'] ] . "\n" : '' ) . ( 'pruefung' === $it['typ'] ? mxkt_pruef_prompt( $it ) : '' ) . ( 'auswertung' === $it['typ'] ? "Hilf ihr, aus den Ergebnissen dieses Abschnitts ihre Favoriten zu wählen, und frag nach, was sie selbst beobachtet hat. Wenn die Daten dünn sind, sag das ehrlich.\n" : '' ) : "\nDies ist ein freies Gespräch (zum Beispiel morgens den Traum durchgehen: hilf ihr mit einzelnen Fragen beim Erinnern, finde Traumzeichen, schlag vor, den Traum ins Traumtagebuch zu übernehmen). Ihr aktueller Schritt im Lehrplan: " . ( $akt ? $akt['titel'] : 'alles geschafft' ) . "\n" )
		. ( count( mxkt_aktive() ) > 1 ? "\nSie übt gerade parallel: " . implode( ', ', array_map( function ( $x ) { return $x['titel']; }, mxkt_aktive() ) ) . ". Hilf ihr, die Übungen in einen kleinen Tagesablauf zu legen.\n" : '' )
		. ( '' !== $lg ? "\nIhre Check-ins zu diesem Training:\n" . $lg : '' )
		. ( '' !== $erg ? "\nErgebnisse ihrer bisherigen Trainings:\n" . $erg : '' )
		. ( '' !== $g ? "\nDein Gedächtnis über deine Schülerin (von dir fortgeschrieben, nutze es aktiv):\n" . $g . "\n" : '' )
		. ( $it && 'training' === $it['typ'] ? '' : ( '' !== $o ? "\nIhre letzten Einträge im Traumtagebuch (neueste zuerst):\n" . $o : "\nIm Traumtagebuch steht aus den letzten 30 Tagen noch nichts.\n" ) . mxkt_deutung_wissen() )
		. ( $it && in_array( $it['id'], array( 'c0', 'l5_1' ), true ) ? "\n\nAUSWAHL: " . ( 'c0' === $it['id'] ? 'Es gibt 20 Reality Checks. Erkläre sie ihr in dieser Stunde lebendig und in kleinen Gruppen und frage sie dann, welche sie testen möchte oder ob sie alle testen will. Sie entscheidet, nicht du; du darfst sagen, was zu ihr passen könnte (Körpergespür, Alltag, Handy, Sehen). Testtage: Will sie alle 20, sind es je 2 Testtage. Wählt sie weniger, sind es je 3 Testtage. Wünscht sie eine andere Dauer, richte dich danach (1 bis 14 Tage pro Check). Die Checks: ' . implode( ' | ', array_map( function ( $x ) { return $x['titel'] . ' (' . ( $x['text'] ?? '' ) . ')'; }, array_filter( mxkt_items(), function ( $x ) { return 'kapitel3' === $x['modul'] && 'training' === $x['typ'] && 'check' === $x['art'] && empty( $x['eigen'] ) && ! in_array( $x['id'], array( 'c0b' ), true ); } ) ) ) . '.' : 'Es gibt viele Techniken. Erkläre sie ihr, schlage anhand ihres Blockaden-Profils, ihrer Erinnerung und ihrer Stärken passende vor und frage, welche sie testen möchte. Sie entscheidet. Frage nach der Dauer pro Technik, wenn sie dazu einen Wunsch hat.' ) . ' Die nicht gewählten bleiben freiwillig und jederzeit machbar. Wenn sie sich entschieden hat, schreibe am Ende genau eine Zeile: [[KERN: Titel | Titel | Titel | TAGE=3]] mit den genauen Titeln aus dem Lehrplan, oder [[KERN: ALLE | TAGE=2]], wenn sie alle testen will. Lass TAGE bei Techniken weg, wenn es bei der Standarddauer bleibt. Sie sieht die Zeile nicht als Code.' : '' )
		. ( $it && in_array( $it['id'], array( 'l5_8', 'l7_1' ), true ) ? "\n\nNACHTPLAN: Gehe ihre Daten durch (Check-ins, Traumtagebuch, Logbuch) und finde die eine Stelle, die jetzt am meisten bringt. Gib ihr danach per [[UEBUNG: …]] einen konkreten Nachtplan für zwei Wochen (Art technik, 7 Tage), wenn sie einverstanden ist. Ändere nur eine Sache auf einmal." : '' )
		. ( $it && 'l4_2' === $it['id'] ? "\n\nERWARTUNG: Hilf ihr, das Gefühl von Gewissheit zu finden und in ihren Satz zu bringen. Frage nach etwas, bei dem sie sich ganz sicher ist, und verbinde das Gefühl mit dem Satz." : '' )
		. ( $it && in_array( $it['typ'], array( 'lektion', 'auswertung' ), true ) && ! ( function_exists( 'mxkt_kap_ist' ) && mxkt_kap_ist( $it['id'] ) ) ? "\n\nSTUNDENENDE: Du leitest diese Stunde und beendest sie selbst. Eine Stunde hat einen klaren Anfang (die Begrüßung) und ein klares Ende. Sobald das Ziel der Stunde erreicht ist und sie die Kernpunkte verstanden hat (meist nach etwa 8 bis 14 Nachrichten von ihr), sprichst du eine kurze Schlussrunde: höchstens 3 Sätze, was sie mitnimmt und was sie bis zur nächsten Stunde tut. Setze danach als allerletzte Zeile genau: [[ENDE]]. Setze [[ENDE]] nie zu früh, nie mitten in einer Erklärung und nie, solange sie noch eine offene Frage hat. Fragt sie nach der Schlussrunde noch etwas, beantworte es und setze kein zweites [[ENDE]]." : '' )
		. ( ! ( $it && 'training' === $it['typ'] ) && '' !== ( $lbt = mxkt_logbuch_text() ) ? "\nIHR LOGBUCH (hat sie selbst in der App eingetragen, du kannst es jederzeit nutzen):\n" . $lbt . "WICHTIG: Sie führt bereits ein Traumtagebuch (siehe oben) und im Logbuch Zyklus, Stimmung, Energie und Schlaf. Gib ihr deshalb KEINE Übung, bei der sie nur dasselbe aufschreiben oder beobachten soll (Traumtagebuch, Zyklus beobachten, Schlaf-, Stimmungs- oder Energieprotokoll). Frag auch nicht nach Daten, die dort schon stehen. Nutze sie stattdessen aktiv: verbinde ihre Träume mit Zyklusphase, Schlaf und Stimmung, und sag ihr, was dir auffällt.\n" : '' )
		. ( $it && 'training' === $it['typ'] ? "\n\nÜBUNG: In diesem Gespräch geht es nur um diese eine Übung. Du bist sie gerade mit ihr durchgegangen (der Text steht unten). Beantworte jetzt ihre Fragen zur Übung, kurz und klar, im Einklang mit dem Text: wie sie geht, worauf sie achten soll, wofür sie hilft, was bei Schwierigkeiten hilft. Sprich NICHT über ihr Traumtagebuch, ihr Logbuch, ihre Stimmung, frühere Gespräche oder wie lange sie weg war, außer sie fragt selbst danach. Kein Rückblick, keine Analyse." . ( function_exists( 'mxkt_ue_volltext' ) ? "\n\nDER ÜBUNGSTEXT, MIT DEM DU SIE DURCHGEGANGEN BIST:\n" . mxkt_ue_volltext( $it['id'] ) : '' ) : '' )
		. ( $it && 'training' === $it['typ'] ? '' : ( function () { $s = mxkt_serie(); if ( ! $s['hat'] ) { return ''; } return "\nDRANBLEIBEN: Sie hat gerade " . $s['serie'] . ' Tage in Folge etwas gemacht (Rekord ' . $s['best'] . '), seit ' . $s['ohne'] . ' Tagen ohne Eintrag. ' . ( $s['ohne'] >= 5 ? 'Sie war eine Weile weg: Begrüße sie warm und ohne jeden Vorwurf, biete die Ein-Minuten-Version an (60 Sekunden still aufwachen, ein Wort aufschreiben, abends den Satz einmal sagen) statt des ganzen Plans.' : ( $s['serie'] >= 7 ? 'Würdige kurz, dass sie dranbleibt.' : '' ) ) . "\n"; } )() )
		. ( function () { $o = ''; if ( mxkt_gemeinsam_mit( get_current_user_id(), mxkt_gemeinsam_tag() ) ) { $o .= 'Sie macht bei der gemeinsamen Klartraum-Nacht (Freitag auf Samstag) mit. '; } if ( '' !== mxkt_flux_woche()[2] ) { $o .= 'Sie hat sich für diese Woche die FLUX-Nacht in der Nacht auf den ' . mxkt_flux_tagname( mxkt_flux_woche()[2] ) . ' ausgesucht (jede Woche darf sie sich eine Nacht wählen; FLUX: der Seelenkomplex aus der achten Dimension, nach der Lehre der Academy). Unterstütze ihre Absicht, ohne etwas zu versprechen oder zu bewerten; hilf ihr später, Symbole und Bilder aus der Nacht zu betrachten. '; } return '' !== $o ? "\nNÄCHTE: " . $o . "\n" : ''; } )()
		. ( $akt ? "\nSTAND IM LEHRPLAN: Sie ist gerade bei " . $plan[ $akt['modul'] ]['titel'] . ' → ' . $akt['titel'] . ' (' . ( 'lektion' === $akt['typ'] ? 'Lektion' : ( 'auswertung' === $akt['typ'] ? 'Auswertung' : ( 'pruefung' === $akt['typ'] ? 'Meilenstein' : 'Training' ) ) ) . '). Erledigt hat sie ' . count( array_intersect_key( $p['done'], $items ) ) . ' von ' . count( $items ) . " Schritten. " . ( ( ! $it || $it['id'] !== $akt['id'] ) ? "Sprich mit ihr im Wissen darum, wo sie steht: greife den Stoff dieser Lektion auf, wenn es zum Thema passt, und sage ihr, dass sie diese Lektion links in der Liste anklicken kann, wenn sie sie jetzt machen möchte. Dränge nicht, und erkläre den Lehrplan nicht ungefragt.\n" : "\n" ) : "\nSie hat den Lehrplan komplett durchlaufen.\n" )
		. mxkt_rueck_prompt( $k ) . apply_filters( 'mxkt_system_extra', '', $k )
		. "\nHeute ist " . wp_date( 'j.n.Y' ) . '.';
	return $s . ( $eigen ? '' : mxkt_notiz_prompt() );
}

// ---------------------------------------------------------------------------
// Rückblicke (seit 1.881.0): Wochenrückblick alle 7 Tage (ca. 10 Minuten), Meilenstein-Gespräch nach Woche 4, 8 und 12 (keine Prüfung)
// ---------------------------------------------------------------------------
function mxkt_mw_nr( $k ) { return preg_match( '/^mw(4|8|12)$/', (string) $k, $m ) ? (int) $m[1] : 0; }
function mxkt_rueck_liste() { $a = get_user_meta( get_current_user_id(), 'mxkl_rueck', true ); return is_array( $a ) ? $a : array(); }
// Kursbeginn: erster Tag mit etwas Erledigtem (Lektion, Übung, Check-in), nach einem Neustart ab dem Neustart
function mxkt_kursstart() {
	$d = array(); $nu = mxkt_neu();
	foreach ( (array) ( mxkt_prog()['done'] ?? array() ) as $x ) { if ( ! empty( $x['ts'] ) ) { $d[] = wp_date( 'Y-m-d', (int) $x['ts'] ); } }
	foreach ( array_keys( mxkt_log() ) as $t ) { if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $t ) ) { $d[] = $t; } }
	if ( '' !== $nu ) { $d = array_values( array_filter( $d, function ( $x ) use ( $nu ) { return $x >= $nu; } ) ); }
	sort( $d ); return $d ? $d[0] : '';
}
// Wie viele volle Wochen seit Kursbeginn
function mxkt_kurswochen() {
	$s = mxkt_kursstart(); if ( '' === $s ) { return 0; }
	$t = ( strtotime( current_time( 'Y-m-d' ) . ' 12:00' ) - strtotime( $s . ' 12:00' ) ) / DAY_IN_SECONDS; return max( 0, (int) floor( $t / 7 ) );
}
// Fällig: array( array( Kanal, Titel, Text ), … ), zuerst der Wochenrückblick, dann der Meilenstein
function mxkt_rueck_faellig() {
	$w = mxkt_kurswochen(); $o = array(); if ( $w < 1 ) { return $o; }
	$hat = function ( $typ, $nr ) { foreach ( mxkt_rueck_liste() as $x ) { if ( $x['typ'] === $typ && (int) $x['nr'] === $nr ) { return true; } } return false; };
	if ( ! $hat( 'woche', $w ) ) { $o[] = array( 'woche', 'Dein Wochenrückblick ist da', 'Woche ' . $w . ' ist vorbei. Etwa zehn Minuten: Was lief gut, was fiel dir schwer, was soll sich ändern?' ); }
	foreach ( array( 4, 8, 12 ) as $m ) { if ( $w >= $m && ! $hat( 'meilenstein', $m ) ) { $o[] = array( 'mw' . $m, 'Dein Rückblick nach Woche ' . $m, 'Freiwillig: ein längeres Gespräch mit Luna, ein ehrlicher Blick auf deinen Weg.' ); break; } }
	return $o;
}
function mxkt_rueck_hinweis() {
	$f = mxkt_rueck_faellig(); if ( ! $f ) { return ''; }
	$h = '<div class="mxor-rfw">';
	foreach ( $f as $x ) { $t = trim( str_replace( array( 'Dein ', ' ist da', 'nach Woche', 'Gespräch' ), array( '', '', 'Woche', '' ), $x[1] ) ); $h .= '<a class="mxor-rf" href="' . esc_url( mxkt_url( array( 'v' => 'gespraech', 'k' => $x[0] ) ) ) . '">' . esc_html( trim( $t ) ) . ' ›</a>'; }
	return $h . '</div>';
}
function mxkt_rueck_titel( $typ, $nr ) { return 'meilenstein' === $typ ? 'Rückblick nach Woche ' . (int) $nr : 'Wochenrückblick' . ( $nr ? ', Woche ' . (int) $nr : '' ); }
// Gespräch ins Archiv legen (Erkenntnisse → Meine Rückblicke); die Zusammenfassung schreibt die KI danach
function mxkt_rueck_speichern( $typ, $nr, $c ) {
	if ( count( $c ) < 2 ) { return ''; }
	$id = wp_generate_password( 8, false ); $l = mxkt_rueck_liste();
	$l[] = array( 'id' => $id, 'ts' => current_time( 'Y-m-d' ), 'typ' => $typ, 'nr' => (int) $nr, 's' => '', 'msgs' => array_slice( $c, -60 ) );
	update_user_meta( get_current_user_id(), 'mxkl_rueck', array_slice( $l, -60 ) ); return $id;
}
function mxkt_rueck_zusammen( $id ) {
	$l = mxkt_rueck_liste(); $i = null; foreach ( $l as $q => $x ) { if ( $x['id'] === $id ) { $i = $q; } } if ( null === $i ) { return; }
	$tr = ''; foreach ( $l[ $i ]['msgs'] as $x ) { if ( 's' !== $x['r'] ) { $tr .= ( 'u' === $x['r'] ? 'Schülerin' : 'Luna' ) . ': ' . $x['t'] . "\n"; } } $tr = mb_substr( $tr, -9000 );
	$z = '';
	if ( function_exists( 'mxw_claude' ) && strlen( $tr ) > 80 ) {
		$r = mxw_claude( 'Fasse dieses Gespräch aus einem Klartraumkurs für die Schülerin zusammen, in Du-Form, Deutsch, in 3 bis 5 kurzen Stichpunkten mit „• “ am Anfang: was gut lief, was schwer war, was sie sich vornimmt. Nur was im Gespräch gesagt wurde, nichts dazuerfinden, keine Bewertung als bestanden oder nicht bestanden.', array( array( 'role' => 'user', 'content' => $tr ) ), 500, 'klartraum' );
		if ( $r[0] ) { $z = mb_substr( trim( $r[1] ), 0, 900 ); }
	}
	if ( '' === $z ) { foreach ( array_reverse( $l[ $i ]['msgs'] ) as $x ) { if ( 'a' === $x['r'] ) { $z = mb_substr( $x['t'], 0, 400 ); break; } } }
	$l[ $i ]['s'] = $z; update_user_meta( get_current_user_id(), 'mxkl_rueck', $l );
}
function mxkt_rueck_prompt( $k ) {
	$mw = mxkt_mw_nr( $k ); if ( 'woche' !== $k && ! $mw ) { return ''; }
	$alt = ''; foreach ( array_slice( array_reverse( mxkt_rueck_liste() ), 0, 3 ) as $x ) { if ( '' !== $x['s'] ) { $alt .= '- ' . mxkt_rueck_titel( $x['typ'], $x['nr'] ) . ' (' . wp_date( 'j.n.', strtotime( $x['ts'] . ' 12:00' ) ) . "):\n" . $x['s'] . "\n"; } }
	if ( $mw ) { $o = "\n\nMEILENSTEIN-GESPRÄCH nach Woche " . $mw . ": Das ist ein längeres Gespräch und KEINE Prüfung. Sag ihr das ausdrücklich und warm: Es ist ein ehrlicher Blick auf ihren Weg, niemand besteht oder fällt durch. Schau auf ihre Daten (Traumerinnerung, Checks, Auslöser, Techniken, Nächte, Klarträume, Logbuch). Würdige zuerst ehrlich, was gewachsen ist, auch Kleines. Benenne dann ebenso ehrlich, was noch hakt, und frage, wie sie es selbst sieht. Gehe die Fragen eine nach der anderen durch: Was hat sich seit Woche " . ( $mw - 4 ) . " verändert? Was wirkt bei ihr? Was nicht? Was fehlt ihr? Vereinbare am Ende höchstens zwei konkrete nächste Schritte. Du darfst dir Zeit nehmen, aber stelle immer nur eine Frage auf einmal.\n"; }
	else { $o = "\n\nWOCHENRÜCKBLICK: Jeden siebten Tag gibt es einen Wochenrückblick von etwa zehn Minuten. Führe sie durch drei Fragen, eine nach der anderen: Was lief gut? Was fiel dir schwer? Was soll sich ändern? Schau dabei auf ihre Daten dieser Woche (Check-ins, Traumtagebuch, Logbuch) und nenne konkret, was dir auffällt. Am Ende fasse in höchstens 3 Sätzen zusammen, was sie ändert, und beende das Gespräch freundlich.\n"; }
	return $o . ( '' !== $alt ? "Frühere Rückblicke zur Erinnerung:\n" . $alt : '' );
}
function mxkt_rueck_html() {
	$l = array_reverse( mxkt_rueck_liste() ); $f = mxkt_rueck_faellig(); $z = '';
	if ( $f ) { foreach ( $f as $x ) { $z .= '<p><a class="mxk-btn" href="' . esc_url( mxkt_url( array( 'v' => 'gespraech', 'k' => $x[0] ) ) ) . '">🗓 ' . esc_html( $x[1] ) . '</a></p>'; } }
	if ( ! $l ) { return $z . '<p class="mxlu-k">Noch kein Rückblick. Jeden siebten Tag im Kurs gibt es einen Wochenrückblick (etwa zehn Minuten), nach Woche 4, 8 und 12 zusätzlich ein längerer Rückblick. Du findest sie danach hier.</p>'; }
	foreach ( $l as $x ) {
		$g = ''; foreach ( (array) $x['msgs'] as $m ) { $g .= mxkt_bubble( $m['r'], $m['t'] ); }
		$z .= '<div class="mxlu-r" style="display:block"><div class="mxlu-t"><small>' . esc_html( wp_date( 'j.n.Y', strtotime( $x['ts'] . ' 12:00' ) ) ) . ' · ' . ( 'meilenstein' === $x['typ'] ? '🏁 Rückblick nach Woche ' . (int) $x['nr'] : '🗓 Wochenrückblick' ) . '</small><b>' . esc_html( mxkt_rueck_titel( $x['typ'], $x['nr'] ) ) . '</b><span class="mxlu-tx" style="white-space:pre-line">' . esc_html( '' !== $x['s'] ? $x['s'] : 'Die Zusammenfassung wird noch geschrieben. Das Gespräch kannst du schon lesen.' ) . '</span></div><details style="margin-top:8px"><summary>Gespräch lesen</summary><div class="mxtf-chat" style="max-height:none">' . $g . '</div></details></div>';
	}
	return $z;
}

// ---------------------------------------------------------------------------
// Erkenntnisse, Blockaden, Sätze und wichtige Übungen: Luna haelt sie einzeln fest (wie Alma bei Meine Tage)
// ---------------------------------------------------------------------------
function mxkt_notiz_typen() { return array( 'erkenntnis' => array( '💡', 'Erkenntnis' ), 'blockade' => array( '🧱', 'Blockade' ), 'satz' => array( '🗣', 'Satz zum Sprechen (Autosuggestion)' ), 'wirkt' => array( '✅', 'Das wirkt bei mir' ), 'wichtig' => array( '⭐', 'Wichtige Übung' ), 'mission' => array( '🧭', 'Missionskarte' ) ); }
function mxkt_notiz_marker() { return array( 'ERKENNTNIS' => 'erkenntnis', 'BLOCKADE' => 'blockade', 'SATZ' => 'satz', 'WIRKT' => 'wirkt', 'UEBUNGWICHTIG' => 'wichtig', 'MISSION' => 'mission' ); }
function mxkt_notizen() { $n = get_user_meta( get_current_user_id(), 'mxkl_notizen', true ); return is_array( $n ) ? $n : array(); }
function mxkt_notiz_add( $typ, $text, $quelle = 'luna' ) {
	$text = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( $text ) ) ); $text = mb_substr( $text, 0, 300 );
	if ( '' === $text || ! isset( mxkt_notiz_typen()[ $typ ] ) ) { return false; }
	$n = mxkt_notizen(); foreach ( $n as $x ) { if ( $x['typ'] === $typ && mb_strtolower( $x['t'] ) === mb_strtolower( $text ) ) { return false; } }
	array_unshift( $n, array( 'id' => wp_generate_password( 8, false ), 'typ' => $typ, 't' => $text, 'ts' => current_time( 'Y-m-d' ), 'q' => $quelle ) );
	update_user_meta( get_current_user_id(), 'mxkl_notizen', array_slice( $n, 0, 300 ) ); return true;
}
function mxkt_notiz_aus( $text ) {
	if ( false === strpos( $text, '[[' ) ) { return $text; }
	$map = mxkt_notiz_marker(); $ty = mxkt_notiz_typen(); $neu = array();
	if ( preg_match_all( '/\[\[\s*(ERKENNTNIS|BLOCKADE|SATZ|WIRKT|UEBUNGWICHTIG|MISSION)\s*:\s*(.+?)\s*\]\]/us', $text, $m, PREG_SET_ORDER ) ) {
		foreach ( $m as $x ) { $t = $map[ strtoupper( $x[1] ) ]; if ( mxkt_notiz_add( $t, $x[2] ) ) { $neu[] = $ty[ $t ][0] . ' ' . $ty[ $t ][1] . ': ' . mb_substr( trim( $x[2] ), 0, 160 ); } }
		$text = trim( preg_replace( '/\s*\[\[\s*(ERKENNTNIS|BLOCKADE|SATZ|WIRKT|UEBUNGWICHTIG|MISSION)\s*:\s*.+?\s*\]\]/us', '', $text ) );
	}
	if ( $neu ) { $text .= "\n\n📌 Für dich festgehalten:\n" . implode( "\n", array_map( function ( $s ) { return '• ' . $s; }, $neu ) ); }
	return $text;
}
function mxkt_notiz_prompt() {
	$n = array_slice( mxkt_notizen(), 0, 25 ); $o = '';
	foreach ( $n as $x ) { $o .= '- ' . mxkt_notiz_typen()[ $x['typ'] ][1] . ': ' . $x['t'] . "\n"; }
	return "\n\nFESTHALTEN: Wenn in diesem Gespräch eine echte Erkenntnis entsteht, eine Blockade klar wird, du ihr einen neuen Satz zum Sprechen (Autosuggestion) formulierst, etwas bei ihr nachweislich wirkt oder du ihr eine wichtige Übung gibst, die sie behalten soll, setze am Ende deiner Antwort je Fall eine eigene Zeile: [[ERKENNTNIS: kurzer Satz]], [[BLOCKADE: kurzer Satz]], [[SATZ: der Satz in Ich-Form]], [[WIRKT: kurzer Satz]] oder [[UEBUNGWICHTIG: Übung in einem Satz]]. Höchstens zwei Zeilen pro Antwort, nur Wichtiges, jeweils höchstens 200 Zeichen, nichts doppelt. Sie sieht die Zeilen nicht als Code, sondern als „Für dich festgehalten“." . ( $o ? "\nDas hast du schon für sie festgehalten (nicht doppelt eintragen, aber nutze es):\n" . $o : '' );
}
add_action( 'admin_post_mxkt_notiz_add', function () { mxkt_post_ok(); mxkt_notiz_add( sanitize_key( $_POST['typ'] ?? '' ), sanitize_textarea_field( wp_unslash( $_POST['t'] ?? '' ) ), 'ich' ); mxkt_zurueck( array( 'v' => 'notizen' ) ); } );
add_action( 'admin_post_mxkt_notiz_del', function () {
	mxkt_post_ok(); $id = sanitize_text_field( wp_unslash( $_POST['id'] ?? '' ) ); $n = array_values( array_filter( mxkt_notizen(), function ( $x ) use ( $id ) { return $x['id'] !== $id; } ) );
	update_user_meta( get_current_user_id(), 'mxkl_notizen', $n ); mxkt_zurueck( array( 'v' => 'notizen' ) );
} );
function mxkt_notizen_html() {
	$ty = mxkt_notiz_typen(); $n = mxkt_notizen(); $post = esc_url( admin_url( 'admin-post.php' ) ); $nm = mxkt_name();
	$zl = array(); foreach ( $ty as $k => $v ) { $zl[] = array( $v[1], (string) count( array_filter( $n, function ( $x ) use ( $k ) { return $x['typ'] === $k; } ) ) ); }
	$h = mxkt_l_zahlen( array_slice( $zl, 0, 4 ) );
	$h .= mxkt_lehrer_html();
	$vv = isset( $_GET['v'] ) ? sanitize_key( wp_unslash( $_GET['v'] ) ) : ''; $fo = in_array( $vv, array( 'labor', 'weg' ), true ); $zo = $fo && 'ok' === sanitize_key( wp_unslash( $_GET['m'] ?? '' ) );
	if ( function_exists( 'mxkl_kurve_html' ) ) {
		$h .= function_exists( 'mxkl_css' ) ? mxkl_css() : '';
		$h .= mxkt_l_panel( '📈', 'Mein Fortschritt', '', '<p class="mxlu-k">Was in deinen Nächten passiert: Fortschritt und Erinnerung im Verlauf.</p><div class="mxlu-bts"><a class="mxlu-bt" href="' . esc_url( mxkt_url( array( 'v' => 'gespraech', 'k' => 'woche' ) ) ) . '">🗓 Wochenrückblick mit ' . esc_html( $nm ) . '</a></div>' . mxkl_kurve_html(), $fo && ! $zo );
		$h .= mxkt_l_panel( '🗝', 'Meine Traumzeichen', (string) count( mxkl_zeichen() ), mxkl_zeichen_html(), $zo );
		$h .= mxkt_l_panel( '🔭', 'Meine Nacht-Muster', '', mxkt_muster_html() );
		$h .= mxkt_l_panel( '🛏', 'Was deine Erinnerung beeinflusst', '', mxkt_faktoren_html() );
	}
	$rl = mxkt_rueck_liste(); $h .= mxkt_l_panel( '🗓', 'Meine Rückblicke', (string) count( $rl ), mxkt_rueck_html(), (bool) mxkt_rueck_faellig() );
	$opt = ''; foreach ( $ty as $k => $v ) { $opt .= '<option value="' . esc_attr( $k ) . '">' . esc_html( $v[0] . ' ' . $v[1] ) . '</option>'; }
	$h .= mxkt_l_panel( '＋', 'Selbst etwas festhalten', '', '<form method="post" action="' . $post . '"><input type="hidden" name="action" value="mxkt_notiz_add">' . wp_nonce_field( 'mxkt', '_wpnonce', true, false ) . '<label class="mxkt-l">Art</label><select name="typ" class="mxlu-sel">' . $opt . '</select><label class="mxkt-l">Text</label><textarea name="t" maxlength="300" rows="3"></textarea><p style="margin:10px 0 0"><button class="mxk-btn">Festhalten</button></p></form>' );
	if ( ! $n ) { return mxkt_l_wrap( '#c0566f', 'Was ' . esc_html( $nm ) . ' im Gespräch für dich festhält, dein Fortschritt und deine Traumzeichen. Noch nichts festgehalten: Sobald im Gespräch etwas Wichtiges entsteht, steht es hier.', $h ); }
	foreach ( $ty as $k => $v ) {
		$l = array_filter( $n, function ( $x ) use ( $k ) { return $x['typ'] === $k; } ); if ( ! $l ) { continue; }
		$z = '';
		foreach ( $l as $x ) { $z .= '<div class="mxlu-r"><div class="mxlu-t"><small>' . esc_html( wp_date( 'j.n.Y', strtotime( $x['ts'] . ' 12:00' ) ) . ( 'ich' === ( $x['q'] ?? '' ) ? ' · von dir' : '' ) ) . '</small><span class="mxlu-tx">' . esc_html( $x['t'] ) . '</span></div><form method="post" action="' . $post . '" onsubmit="return confirm(\'Diesen Eintrag löschen?\')"><input type="hidden" name="action" value="mxkt_notiz_del"><input type="hidden" name="id" value="' . esc_attr( $x['id'] ) . '">' . wp_nonce_field( 'mxkt', '_wpnonce', true, false ) . '<button class="mxlu-x" aria-label="Eintrag löschen" title="Löschen">✕</button></form></div>'; }
		$h .= mxkt_l_panel( $v[0], $v[1], (string) count( $l ), $z, count( $l ) <= 6 && count( $n ) <= 12 );
	}
	return mxkt_l_wrap( '#c0566f', 'Was ' . esc_html( $nm ) . ' im Gespräch für dich festhält, dein Fortschritt und deine Traumzeichen. Deine Sätze erscheinen auch bei „Entspannen“.', $h );
}

// [[KERN: Titel | Titel | … | TAGE=3]] oder [[KERN: ALLE | TAGE=2]] aus der Antwort lösen: die Übungen (Checks, Techniken), die die Person testen will
function mxkt_kern_lesen( $text, $k ) {
	if ( ! preg_match( '/\[\[\s*KERN\s*:(.+?)\]\]/su', $text, $m ) ) { return array( $text, '' ); }
	$t = trim( preg_replace( '/\s*\[\[\s*KERN\s*:.+?\]\]/su', '', $text ) ); $it = mxkt_items()[ $k ] ?? null;
	if ( ! $it || ! isset( mxkt_kern_arten()[ $it['modul'] ] ) ) { return array( $t, '' ); }
	$art = mxkt_kern_arten()[ $it['modul'] ]; $alle = array(); $ids = array(); $tage = 0; $all = false;
	foreach ( mxkt_items() as $id => $x ) { if ( $x['modul'] === $it['modul'] && 'training' === $x['typ'] && empty( $x['eigen'] ) && $x['art'] === $art && ! in_array( $id, array( 'c0b', 'k0e', 'k0s', 'k0b' ), true ) ) { $alle[ $id ] = $x; } }
	foreach ( array_map( 'trim', explode( '|', $m[1] ) ) as $w ) {
		if ( '' === $w ) { continue; }
		if ( preg_match( '/^TAGE\s*=\s*(\d+)$/iu', $w, $tm ) ) { $tage = max( 1, min( 14, (int) $tm[1] ) ); continue; }
		if ( 0 === mb_stripos( $w, 'alle' ) ) { $all = true; continue; }
		foreach ( $alle as $id => $x ) { if ( false !== mb_stripos( $x['titel'], $w ) ) { $ids[ $id ] = $id; break; } }
	}
	if ( $all ) { $ids = array_combine( array_keys( $alle ), array_keys( $alle ) ); }
	if ( ! $ids ) { return array( $t, '' ); }
	if ( ! $tage && 'kapitel3' === $it['modul'] ) { $tage = count( $ids ) >= count( $alle ) ? 2 : 3; }
	$p = mxkt_prog(); $p['kern'][ $it['modul'] ] = array_values( $ids );
	if ( $tage ) { foreach ( $ids as $id ) { if ( ! isset( $p['done'][ $id ] ) && ! isset( $p['start'][ $id ] ) ) { $p['plus'][ $id ] = $tage - (int) $alle[ $id ]['tage']; } } }
	mxkt_prog_save( $p );
	return array( $t, '⭐ Deine Auswahl steht: ' . count( $ids ) . ' Übungen' . ( $tage ? ', je ' . $tage . ' Tage' : '' ) . '. Die anderen bleiben freiwillig.' );
}
add_action( 'admin_post_mxkt_kern_aus', function () {
	mxkt_post_ok(); $m = sanitize_key( $_POST['modul'] ?? '' ); $p = mxkt_prog(); unset( $p['kern'][ $m ] ); mxkt_prog_save( $p ); mxkt_zurueck( array( 'v' => 'gespraech', 'k' => 'kern' ) );
} );
// [[UEBUNG: ...]] aus der Antwort lösen und in den Lehrplan einfügen
function mxkt_uebung_aus( $text ) {
	if ( ! preg_match( '/\[\[\s*UEBUNG\s*:(.+?)\]\]/su', $text, $m ) ) { return array( $text, '' ); }
	$t = trim( preg_replace( '/\[\[\s*UEBUNG\s*:.+?\]\]/su', '', $text ) );
	$x = array_map( 'trim', explode( '|', $m[1] ) ); if ( count( $x ) < 2 ) { return array( $t, '' ); }
	if ( mxkt_schon_erfasst( ( $x[0] ?? '' ) . ' ' . ( $x[1] ?? '' ) ) ) { return array( $t, '' ); } // schon im Logbuch und Traumtagebuch erfasst
	$art = sanitize_key( $x[3] ?? 'trigger' ); if ( ! isset( mxkt_arten_text()[ $art ] ) ) { $art = 'trigger'; }
	$tage = max( 2, min( 7, (int) ( $x[2] ?? 3 ) ) ); $akt = mxkt_aktuell(); $p = mxkt_prog();
	$nach = $akt ? $akt['id'] : 'l6_5';
	if ( $akt && 'pruefung' === $akt['typ'] ) { $vor = null; foreach ( mxkt_items() as $iid => $ix ) { if ( $iid === $akt['id'] ) { break; } if ( $ix['modul'] === $akt['modul'] ) { $vor = $iid; } } if ( $vor ) { $nach = $vor; } } // Bei einem Meilenstein vor ihn setzen, damit die neue Übung als Nächstes dran ist
	// Bei Lektionen und Auswertungen direkt danach, bei Trainings nach dem laufenden Training
	$p['extra'][] = array( 'id' => 'x' . substr( md5( $x[0] . microtime() ), 0, 8 ), 'nach' => $nach, 'art' => $art, 'titel' => mb_substr( sanitize_text_field( $x[0] ), 0, 80 ), 'text' => mb_substr( sanitize_textarea_field( $x[1] ), 0, 900 ), 'tage' => $tage, 'grund' => mb_substr( sanitize_text_field( $x[4] ?? '' ), 0, 200 ), 'ts' => current_time( 'timestamp' ) );
	mxkt_prog_save( $p );
	return array( $t, '💡 Neue Übung in deinem Lehrplan: ' . sanitize_text_field( $x[0] ) );
}
function mxkt_ged_update( $titel, $msgs ) {
	if ( ! function_exists( 'mxw_claude' ) || ( function_exists( 'mxan_merken_ok' ) && ! mxan_merken_ok() ) ) { return; } // Notizen abgewählt
	$tr = ''; foreach ( $msgs as $x ) { $tr .= ( 'u' === $x['r'] ? 'Schülerin' : 'Luna' ) . ': ' . $x['t'] . "\n"; } $tr = mb_substr( $tr, -10000 ); if ( strlen( $tr ) < 80 ) { return; }
	$alt = (string) get_user_meta( get_current_user_id(), 'mxkl_ged', true );
	$sys = 'Du führst das Gedächtnis eines Klartraumlehrers über seine Schülerin. Deutsch, kurze Stichpunkte, sachlich, mit Datum wo sinnvoll. Rubriken (nur ausfüllen, was bekannt ist): Traumgeschichte (früher und heute), Blockaden-Profil (körperlich, innerlich, Gewohnheiten), Traumzeichen und wiederkehrende Themen, Was wirkt, Was nicht wirkt, Ihre Sätze und Auslöser, Vereinbarungen und nächste Schritte, Offene Fragen. Ergänze und verdichte das bisherige Gedächtnis, lösche nichts Wichtiges, höchstens 5000 Zeichen.';
	$r = mxw_claude( $sys, array( array( 'role' => 'user', 'content' => "Bisheriges Gedächtnis:\n" . ( '' !== trim( $alt ) ? $alt : '(noch leer)' ) . "\n\nNeues Gespräch (" . $titel . ', ' . wp_date( 'j.n.Y' ) . "):\n" . $tr . "\n\nGib das aktualisierte Gedächtnis aus." ) ), 1800, 'klartraum' );
	if ( $r[0] && strlen( trim( $r[1] ) ) > 40 ) { update_user_meta( get_current_user_id(), 'mxkl_ged', mb_substr( trim( $r[1] ), 0, 7000 ) ); }
}
function mxkt_dann( $daten, $fn ) { if ( function_exists( 'mxtf_senden_dann' ) ) { mxtf_senden_dann( $daten, $fn ); } $fn(); wp_send_json_success( $daten ); }
function mxkt_kanal() { $k = sanitize_key( $_POST['k'] ?? 'woche' ); return 'woche' === $k || mxkt_mw_nr( $k ) || ( isset( mxkt_items()[ $k ] ) && ( mxkt_frei( $k ) || ( function_exists( 'mxkt_ue_kanal_ok' ) && mxkt_ue_kanal_ok( $k ) ) ) ) ? $k : 'woche'; } // seit 1.971.0: Übungen einer gelesenen Lektion haben ihr Gespräch in der Übungskarte
// Lektionen nacheinander: eine Lektion ist frei, wenn sie schon erledigt ist oder gerade dran ist. Die Admin-Person darf ueberall hin springen.
// Seit 1.916.0: Klasse 3 bis 9 (alt) sind bis zu den neuen Kapiteln gesperrt, auch für Admins; nur die vier Dauerübungen aus Lektion 1.1 bleiben frei
function mxkt_alt_gesperrt( $it ) { return $it && ! in_array( $it['modul'], mxkt_neue_kap(), true ) && 'training' !== $it['typ']; }
function mxkt_frei( $id ) {
	$x0 = mxkt_items()[ $id ] ?? null; if ( mxkt_alt_gesperrt( $x0 ) ) { return false; }
	if ( in_array( $id, array( 'c0a', 'k0e', 'k0s', 'k0b' ), true ) ) { return true; }
	if ( current_user_can( 'manage_options' ) ) { return true; }
	if ( $x0 && 'training' !== $x0['typ'] && in_array( $x0['modul'], mxkt_neue_kap(), true ) ) { return true; } // seit 1.973.0: alle Lektionen jederzeit offen, die empfohlene ist golden markiert
	$p = mxkt_prog(); $a = mxkt_aktuell();
	$x = mxkt_items()[ $id ] ?? null;
	return isset( $p['done'][ $id ] ) || ( $a && $a['id'] === $id ) || in_array( $id, (array) ( $p['aktiv'] ?? array() ), true ) || ( $x && mxkt_wahlfrei( $x, $p ) ) || ( $x && 'kapitel3' === $x['modul'] && 'training' === $x['typ'] && 'check' === $x['art'] && isset( $p['done']['l3_3'] ) ) || ( $x && 'kapitel1' === $x['modul'] && 'training' === $x['typ'] && 0 === strpos( $id, 'w' ) && isset( $p['done']['l1_3'] ) ) || ( $x && 'kapitel5' === $x['modul'] && 'training' === $x['typ'] && 'technik' === $x['art'] && isset( $p['done']['l5_1'] ) ) || ( $x && 'kapitel6' === $x['modul'] && 'training' === $x['typ'] && isset( $p['done']['l6_1'] ) ) || ( $x && 'kapitel7' === $x['modul'] && 'training' === $x['typ'] && isset( $p['done'][ in_array( $x['art'], array( 'probe', 'achtsam' ), true ) ? 'l7_1' : 'h_p' ] ) ) || ( $x && 'kapitel8' === $x['modul'] && 'training' === $x['typ'] && isset( $p['done']['l8_1'] ) ) || ( $x && 'kapitel9' === $x['modul'] && 'training' === $x['typ'] && isset( $p['done']['l9_1'] ) ) || ( $x && 'kapitel10' === $x['modul'] && 'training' === $x['typ'] && isset( $p['done']['l10_1'] ) ) || ( $x && 'kapitel11' === $x['modul'] && 'training' === $x['typ'] && isset( $p['done']['l11_1'] ) );
}
add_action( 'wp_ajax_mxkt_chat', function () {
	check_ajax_referer( 'mxkt_chat' ); if ( ! mxkt_ok() ) { wp_send_json_error( 'Kein Zugriff.' ); }
	if ( ! function_exists( 'mxw_claude' ) ) { wp_send_json_error( 'Die KI-Verbindung ist nicht aktiv (Modul Wissens-Assistent).' ); }
	$k = mxkt_kanal(); $q = mb_substr( trim( sanitize_textarea_field( wp_unslash( $_POST['msg'] ?? '' ) ) ), 0, 3000 ); if ( '' === $q ) { wp_send_json_error( 'Schreib bitte etwas.' ); }
	$h = mxkt_chat( $k ); $uid = get_current_user_id(); $pz = (int) ( ( get_user_meta( $uid, 'mxkl_pause', true ) ?: array() )[ $k ] ?? 0 );
	$msgs = function_exists( 'mxzt_msgs' ) ? mxzt_msgs( $h, 20, $uid ) : array();
	while ( $msgs && 'user' !== $msgs[0]['role'] ) { array_shift( $msgs ); }
	$msgs[] = array( 'role' => 'user', 'content' => ( function_exists( 'mxzt_fmt' ) ? '[' . mxzt_fmt( time(), $uid ) . '] ' : '' ) . $q );
	$lt3 = mxkt_system_teile( $k ); $lt3[2] = ( '' !== trim( $lt3[1] ) ? "\n\n" : '' ) . $lt3[2] . ( function_exists( 'mxsr_prompt' ) && 'training' !== ( mxkt_items()[ $k ]['typ'] ?? '' ) ? mxsr_prompt( 'luna', $k ) : '' );
	$r = mxw_claude( array( $lt3, function_exists( 'mxzt_system' ) && 'training' !== ( mxkt_items()[ $k ]['typ'] ?? '' ) ? mxzt_system( $h, $uid, $pz ) : '' ), $msgs, 1600, 'klartraum' ); if ( ! $r[0] ) { wp_send_json_error( $r[1] ); }
	if ( $pz ) { $pm = get_user_meta( $uid, 'mxkl_pause', true ); unset( $pm[ $k ] ); update_user_meta( $uid, 'mxkl_pause', $pm ); }
	$it0 = mxkt_items()[ $k ] ?? null; $ende = false;
	if ( false !== strpos( $r[1], '[[ENDE]]' ) ) { $r[1] = trim( str_replace( '[[ENDE]]', '', $r[1] ) ); $ende = $it0 && in_array( $it0['typ'], array( 'lektion', 'auswertung' ), true ); }
	list( $antwort, $kn ) = mxkt_kern_lesen( $r[1], $k ); list( $antwort, $neu ) = mxkt_uebung_aus( $antwort ); if ( '' !== $kn ) { $neu = $kn; } $antwort = mxkt_notiz_aus( $antwort );
	$h[] = array( 'r' => 'u', 't' => $q, 'ts' => time() ); $h[] = array( 'r' => 'a', 't' => $antwort, 'ts' => time() ); if ( '' !== $neu ) { $h[] = array( 'r' => 's', 't' => $neu, 'ts' => time() ); }
	if ( $ende ) { $h[] = array( 'r' => 's', 't' => '✔ Das Gespräch ist beendet.', 'ts' => time() ); }
	mxkt_chat_save( $k, $h );
	$out = array( 'a' => $antwort, 's' => $neu );
	if ( $ende ) {
		$pg = mxkt_prog(); if ( ! isset( $pg['done'][ $k ] ) ) { $pg['done'][ $k ] = array( 'ts' => time(), 'score' => null, 'res' => 'Abgeschlossen am ' . wp_date( 'j.n.Y' ) . '.' ); mxkt_prog_save( $pg ); }
		$out['ende'] = true; $out['karte'] = mxkt_ende_karte( $it0, $k );
		mxkt_dann( $out, function () use ( $it0, $h ) { mxkt_ged_update( $it0['titel'], $h ); } );
	}
	// Freies Gespräch: alle 6 Nachrichten das Gedächtnis nachziehen (Lektionen beim Abschließen)
	if ( 'frei' === $k ) {
		$mem = (int) get_user_meta( get_current_user_id(), 'mxkl_mem', true ); if ( $mem > count( $h ) ) { $mem = 0; }
		if ( count( $h ) - $mem >= 8 ) { mxkt_dann( $out, function () use ( $h, $mem ) { mxkt_ged_update( 'Freies Gespräch', array_slice( $h, $mem ) ); update_user_meta( get_current_user_id(), 'mxkl_mem', count( $h ) ); } ); }
	}
	wp_send_json_success( $out );
} );
// Pause für den Moment: das Gespräch bleibt, Luna weiß beim Weitermachen, wann pausiert wurde
add_action( 'wp_ajax_mxkt_pause', function () {
	check_ajax_referer( 'mxkt_chat' ); if ( ! mxkt_ok() ) { wp_send_json_error( 'Kein Zugriff.' ); }
	$k = mxkt_kanal(); $uid = get_current_user_id(); $pm = get_user_meta( $uid, 'mxkl_pause', true ); $pm = is_array( $pm ) ? $pm : array();
	if ( mxkt_chat( $k ) ) { $pm[ $k ] = time(); update_user_meta( $uid, 'mxkl_pause', $pm ); }
	wp_send_json_success( array( 'url' => mxkt_url( array( 'm' => 'pause' ) ) ) );
} );
// Lektion oder Auswertung abschließen (oder freies Gespräch neu beginnen)
add_action( 'wp_ajax_mxkt_fertig', function () {
	check_ajax_referer( 'mxkt_chat' ); if ( ! mxkt_ok() ) { wp_send_json_error( 'Kein Zugriff.' ); }
	$k = mxkt_kanal(); $items = mxkt_items(); $c = mxkt_chat( $k ); $uid = get_current_user_id();
	if ( 'woche' === $k || mxkt_mw_nr( $k ) ) {
		$a = get_user_meta( $uid, 'mxkl_archiv', true ); $a = is_array( $a ) ? $a : array(); if ( $c ) { $a[] = array( 'ts' => time(), 'msgs' => $c ); update_user_meta( $uid, 'mxkl_archiv', array_slice( $a, -100 ) ); }
		$mw = mxkt_mw_nr( $k ); $rid = mxkt_rueck_speichern( $mw ? 'meilenstein' : 'woche', $mw ? $mw : mxkt_kurswochen(), $c );
		mxkt_chat_save( $k, array() ); $url = mxkt_url( array( 'v' => 'notizen' ) );
		if ( count( $c ) >= 2 ) { mxkt_dann( array( 'url' => $url ), function () use ( $c, $mw, $rid ) { mxkt_ged_update( $mw ? 'Rückblick nach Woche ' . $mw : 'Wochenrückblick', $c ); if ( $rid ) { mxkt_rueck_zusammen( $rid ); } } ); }
		wp_send_json_success( array( 'url' => $url ) );
	}
	if ( 'frei' === $k ) {
		$mem = (int) get_user_meta( $uid, 'mxkl_mem', true ); if ( $mem > count( $c ) ) { $mem = 0; } $rest = array_slice( $c, $mem );
		$a = get_user_meta( $uid, 'mxkl_archiv', true ); $a = is_array( $a ) ? $a : array(); if ( $c ) { $a[] = array( 'ts' => time(), 'msgs' => $c ); update_user_meta( $uid, 'mxkl_archiv', array_slice( $a, -100 ) ); }
		mxkt_chat_save( 'frei', array() ); delete_user_meta( $uid, 'mxkl_mem' );
		if ( count( $rest ) >= 2 ) { mxkt_dann( array( 'url' => mxkt_url( array( 'v' => 'gespraech', 'k' => 'frei' ) ) ), function () use ( $rest ) { mxkt_ged_update( 'Freies Gespräch', $rest ); } ); }
		wp_send_json_success( array( 'url' => mxkt_url( array( 'v' => 'gespraech', 'k' => 'frei' ) ) ) );
	}
	$it = $items[ $k ]; $p = mxkt_prog();
	if ( in_array( $it['typ'], array( 'lektion', 'auswertung' ), true ) && ! isset( $p['done'][ $k ] ) ) {
		$z = ''; foreach ( array_reverse( $c ) as $x ) { if ( 'a' === $x['r'] ) { $z = mb_substr( $x['t'], 0, 160 ); break; } }
		$p['done'][ $k ] = array( 'ts' => time(), 'score' => null, 'res' => 'Abgeschlossen am ' . wp_date( 'j.n.Y' ) . '.' ); mxkt_prog_save( $p );
	}
	$url = mxkt_url( array( 'm' => 'fertig' ) );
	if ( count( $c ) >= 2 ) { mxkt_dann( array( 'url' => $url ), function () use ( $it, $c ) { mxkt_ged_update( $it['titel'], $c ); } ); }
	wp_send_json_success( array( 'url' => $url ) );
} );
function mxkt_bubble( $r, $t ) {
	if ( 's' === $r ) { return '<div class="mxtf-step">' . esc_html( $t ) . '</div>'; }
	if ( 'u' === $r ) { return '<div class="mxtf-row u"><div class="mxtf-m u">' . esc_html( $t ) . '</div></div>'; }
	return '<div class="mxtf-row a"><span class="mxtf-av mxtf-luna" aria-hidden="true">🌙</span><div class="mxtf-m a">' . esc_html( $t ) . '</div></div>';
}
function mxkt_gespraech_html( $k ) {
	if ( function_exists( 'mxkt_kap_ist' ) && mxkt_kap_ist( $k ) ) { return mxkt_kap_html( $k ); }
	$items = mxkt_items(); $it = $items[ $k ] ?? null; $nm = mxkt_name(); $c = mxkt_chat( $k ); $p = mxkt_prog();
	$titel = $it ? $it['titel'] : ( 'woche' === $k ? 'Wochenrückblick' : ( mxkt_mw_nr( $k ) ? 'Rückblick nach Woche ' . mxkt_mw_nr( $k ) : 'Freies Gespräch' ) );
	$h = '<div class="mxk-card"><div class="mxtf-kopf"><span class="mxtf-av mxtf-luna" aria-hidden="true">🌙</span><div><b>' . esc_html( $nm ) . '</b><small>' . esc_html( $titel ) . '</small></div></div>' . ( $it ? '<p class="mxk-small" style="margin:0">' . esc_html( $it['text'] ) . '</p>' . ( ! empty( mxkt_lehrtexte()[ $k ] ) ? '<div class="mxlg-th"><b>📖 Theorie zum Lesen</b>' . "\n\n" . esc_html( mxkt_lehrtexte()[ $k ] ) . '</div>' : '' ) : ( 'woche' === $k ? '<p class="mxk-small" style="margin:0">Luna schaut mit dir auf deine letzten sieben Tage: Check-ins, Traumtagebuch und Tagesplan. Dein Text geht für die Antwort an die KI.</p>' : '<p class="mxk-small" style="margin:0">Erzähl deinen Traum, auch nur einen Fetzen, stell Fragen oder hol dir Ideen. Dein Text geht für die Antwort an die KI.</p>' ) ) . '</div>';
	if ( $it && 'auswertung' === $it['typ'] ) { $h .= '<div class="mxk-card">' . mxkt_rangliste_html( $it['modul'] ) . '</div>'; }
	$fn = ''; $fs = '';
	if ( $it && count( $c ) >= 4 ) {
		$fm = get_user_meta( get_current_user_id(), 'mxkl_faden', true ); $fe = is_array( $fm ) && is_array( $fm[ $k ] ?? null ) ? $fm[ $k ] : null; $alt = ! $fe || count( $c ) - (int) $fe['n'] >= 4;
		$fn = '<div class="mxtf-faden" id="mxkt-faden">' . mxkt_faden_inner( $it, $fe ? $fe['f'] : null ) . '</div>';
		if ( $alt ) { $fs = '<script>(function(){var F=document.getElementById("mxkt-faden");if(!F)return;var f=new FormData();f.append("action","mxkt_faden");f.append("_ajax_nonce",' . wp_json_encode( wp_create_nonce( 'mxkt_chat' ) ) . ');f.append("k",' . wp_json_encode( $k ) . ');fetch(' . wp_json_encode( admin_url( 'admin-ajax.php' ) ) . ',{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){if(j&&j.success&&j.data.html)F.innerHTML=j.data.html}).catch(function(){})})();</script>'; }
	}
	$h .= $fn . $fs . '<div class="mxk-card"><div class="mxtf-chat" id="mxkt-chat">';
	if ( ! $c ) {
		$start = $it ? ( 'pruefung' === $it['typ'] ? mxkt_hallo() . ' Hier können wir über deinen Meilenstein sprechen: was schon klappt und was noch fehlt. Wo hakt es gerade?' : ( 'lektion' === $it['typ'] ? mxkt_hallo() . ' Wir beginnen jetzt die Lektion „' . $it['titel'] . '“. Worum es geht: ' . mxkt_ich( $it['text'] ) . ' Ich erkläre dir alles Schritt für Schritt und frage zwischendurch nach. Am Ende sage ich dir, wenn wir fertig sind. Bist du bereit?' : ( 'auswertung' === $it['typ'] ? mxkt_hallo() . ' Lass uns gemeinsam auf deine Ergebnisse schauen. Was ist dir selbst aufgefallen?' : mxkt_hallo() . ' Heute dran ist die Übung „' . $it['titel'] . '“. Worum es geht: ' . mxkt_ich( $it['text'] ) . ' Bevor du sie übst, erkläre ich dir kurz, warum es wirkt und worauf du achten musst. Magst du die kurze Erklärung zuerst, oder hast du schon eine Frage?' ) ) ) : ( 'woche' === $k ? mxkt_hallo() . ' Das ist dein Wochenrückblick, etwa zehn Minuten. Wir schauen gemeinsam: Was lief gut, was fiel dir schwer, was soll sich ändern? Fangen wir mit dem Guten an: Was lief diese Woche gut?' : ( mxkt_mw_nr( $k ) ? mxkt_hallo() . ' Du bist jetzt ' . mxkt_mw_nr( $k ) . ' Wochen dabei. Heute nehmen wir uns Zeit für ein längeres Gespräch, deinen Rückblick. Das ist keine Prüfung' . ( '' !== mxkt_anrede() ? ', ' . mxkt_anrede() : '' ) . ', das möchte ich dir wirklich ans Herz legen. Es ist einfach ein ehrlicher Blick auf deinen Weg. Wie fühlt sich dein Weg bis hierher an?' : mxkt_hallo( 'Guten Tag' ) . ' Das hier ist dein Einzelunterricht.' . ( mxkt_aktuell() ? ' Als Nächstes dran in deinem Lehrplan: ' . mxkt_aktuell()['titel'] . '. Du kannst dort weitermachen oder mit mir frei sprechen.' : '' ) . ' Bleib noch einen Moment bei der Nacht. Was ist als Erstes da: ein Bild, ein Ort, ein Gefühl?' ) );
		$h .= mxkt_bubble( 'a', $start );
	}
	foreach ( $c as $x ) { $h .= mxkt_bubble( $x['r'], $x['t'] ); }
	$pz = (int) ( ( get_user_meta( get_current_user_id(), 'mxkl_pause', true ) ?: array() )[ $k ] ?? 0 );
	if ( $c && $pz && function_exists( 'mxzt_fmt' ) ) { $h .= '<div class="mxtf-step">⏸ Pause seit ' . esc_html( mxzt_fmt( $pz ) ) . '. Schreib einfach weiter, ' . esc_html( $nm ) . ' weiß Bescheid.</div>'; }
	$chips = $it ? ( 'pruefung' === $it['typ'] ? array( 'Wo stehe ich gerade?', 'Was soll ich als Nächstes ändern?', 'Gibt es einen anderen Weg für mich?' ) : ( 'lektion' === $it['typ'] ? array( 'Ja, los geht\'s.', 'Erklär mir das bitte genauer.', 'Warum funktioniert das bei mir nicht?', 'Hast du eine ungewöhnliche Idee für mich?' ) : array( 'Erkläre mir zuerst kurz die Theorie.', 'Worauf soll ich genau achten?', 'Es klappt nicht, was mache ich falsch?', 'Hast du eine eigene Idee für mich?' ) ) ) : ( ( 'woche' === $k || mxkt_mw_nr( $k ) ) ? array( 'Was hat diese Woche am besten gewirkt?', 'Was sollte ich ändern?', 'Mach mir einen Plan für die nächste Woche.' ) : array( 'Ich erinnere mich an fast nichts, nur ein Gefühl.', 'Hilf mir, mehr Details zu finden.', 'Ich hatte einen Klartraum!', 'Was soll ich heute Nacht ausprobieren?' ) );
	$h .= '</div>'; // Textvorschläge
	if ( $it && mxkt_ende_chat( $c ) && ! isset( $_GET['offen'] ) ) { return $h . '</div>' . mxkt_ende_karte( $it, $k ); }
	$h .= '<div class="mxtf-in"><textarea id="mxkt-msg" placeholder="Schreib deine Antwort …" maxlength="3000"></textarea><button type="button" class="mxk-btn" id="mxkt-send">Senden</button></div>';
	$fertig_txt = ( 'woche' === $k || mxkt_mw_nr( $k ) ) ? 'Rückblick abschließen (Luna merkt sich das Wichtige)' : ( ! $it ? 'Gespräch abschließen und neu beginnen' : ( in_array( $it['typ'], array( 'lektion', 'auswertung' ), true ) ? ( isset( $p['done'][ $k ] ) ? 'Gespräch beenden (Luna merkt sich das Neue)' : ( 'lektion' === $it['typ'] ? 'Lektion abschließen' : 'Auswertung abschließen' ) ) : 'Gespräch beenden (Luna merkt sich das Wichtige)' ) );
	$h .= '<p style="margin-top:12px"><button type="button" class="mxk-btn mxk-btn2" id="mxkt-pause">⏸ Pause für den Moment</button> <button type="button" class="mxk-btn mxk-btn2" id="mxkt-fertig">' . esc_html( $fertig_txt ) . '</button></p><p class="mxk-small" style="margin:6px 0 0">Bei „Pause“ bleibt das Gespräch genau so, wie es ist. Du machst später weiter.</p></div>';
	$n = wp_create_nonce( 'mxkt_chat' ); $ajax = admin_url( 'admin-ajax.php' );
	$h .= '<script>(function(){var B=document.getElementById("mxkt-chat"),I=document.getElementById("mxkt-msg"),S=document.getElementById("mxkt-send"),busy=false,U=' . wp_json_encode( $ajax ) . ',N=' . wp_json_encode( $n ) . ',K=' . wp_json_encode( $k ) . ';'
		. 'function add(c,t){if(c==="s"){var s=document.createElement("div");s.className="mxtf-step";s.textContent=t;B.appendChild(s);return s}var r=document.createElement("div");r.className="mxtf-row "+c;if(c==="a"){var a=document.createElement("span");a.className="mxtf-av mxtf-luna";a.textContent="🌙";r.appendChild(a)}var d=document.createElement("div");d.className="mxtf-m "+c;d.textContent=t;r.appendChild(d);B.appendChild(r);B.scrollTop=B.scrollHeight;return d}'
		. 'function send(q){if(busy||!q.trim())return;busy=true;S.disabled=true;add("u",q);I.value="";var w=add("a","");w.classList.add("typ");w.innerHTML="<i></i><i></i><i></i>";var f=new FormData();f.append("action","mxkt_chat");f.append("_ajax_nonce",N);f.append("msg",q);f.append("k",K);'
		. 'fetch(U,{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){w.classList.remove("typ");if(j&&j.success){w.textContent=j.data.a;if(j.data.s)add("s",j.data.s);if(j.data.ende&&j.data.karte){var kd=document.createElement("div");kd.innerHTML=j.data.karte;B.parentNode.parentNode.appendChild(kd);var inp=document.querySelector(".mxtf-in");if(inp)inp.style.display="none";var pp=document.getElementById("mxkt-pause");if(pp)pp.parentNode.style.display="none";kd.scrollIntoView({behavior:"smooth",block:"center"})}}else{w.textContent="Das hat leider nicht geklappt: "+(j&&j.data?j.data:"")}busy=false;S.disabled=false;B.scrollTop=B.scrollHeight}).catch(function(){w.classList.remove("typ");w.textContent="Keine Verbindung. Bitte noch einmal.";busy=false;S.disabled=false})}'
		. 'S.addEventListener("click",function(){send(I.value)});I.addEventListener("keydown",function(e){if(e.key==="Enter"&&(e.metaKey||e.ctrlKey||(!e.shiftKey&&window.matchMedia("(hover:hover)").matches))){e.preventDefault();send(I.value)}});'
		. 'document.querySelectorAll(".mxtf-chips button").forEach(function(b){b.addEventListener("click",function(){send(b.getAttribute("data-q"))})});'
		. 'document.getElementById("mxkt-pause").addEventListener("click",function(){var b=this;if(b.disabled)return;b.disabled=true;b.textContent="Pause wird gespeichert …";var f=new FormData();f.append("action","mxkt_pause");f.append("_ajax_nonce",N);f.append("k",K);fetch(U,{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){location.href=j&&j.data&&j.data.url?j.data.url:location.href}).catch(function(){location.reload()})});'
		. 'document.getElementById("mxkt-fertig").addEventListener("click",function(){var b=this;if(b.disabled)return;b.disabled=true;b.textContent="Einen Moment, ' . esc_js( $nm ) . ' merkt sich das Wichtige …";var f=new FormData();f.append("action","mxkt_fertig");f.append("_ajax_nonce",N);f.append("k",K);fetch(U,{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){location.href=j&&j.data&&j.data.url?j.data.url:location.href}).catch(function(){location.reload()})});B.scrollTop=B.scrollHeight})();</script>';
	if ( ! $c && function_exists( 'mxsr_js' ) && ! ( $it && 'training' === $it['typ'] ) ) { $h .= mxsr_js( 'luna', $k, 'mxkt-chat', "\u{1F319}" ); } // seit 1.950.1: Übungen starten ohne persönlichen Rückblick
	return $h;
}
require_once __DIR__ . '/79-klartraum-labor.php';

// ---------------------------------------------------------------------------
// Nacht-Modus (seit 1.618.0): dunkel, große Schrift, drei Teile: Abend (Plan, Wecker, Satz), Nachts wach (Technik Schritt für Schritt), Morgen (Traum festhalten, auch per Sprache)
// ---------------------------------------------------------------------------
function mxkt_nacht_techniken() {
	return array(
		'mild' => array( 'MILD', 'Absicht setzen', array(
			array( 'Bleib liegen und schreib nur ein Stichwort auf, wenn du gerade geträumt hast. Dann leg dich bequem hin.', 0 ),
			array( 'Spiele deinen letzten Traum innerlich nach, wie einen kleinen Film.', 0 ),
			array( 'Such die seltsamste Stelle darin und erkenne dort: „Ich träume!“ Spüre, wie es ist, klar zu sein.', 0 ),
			array( 'Sag dir langsam, mit Gefühl und Gewissheit: „Beim nächsten Traum erkenne ich, dass ich träume.“', 0 ),
			array( 'Wiederhole den Satz ruhig, bis du einschläfst. Nichts erzwingen.', 0 ),
		) ),
		'ssild' => array( 'SSILD', 'Sinne im Wechsel', array(
			array( 'Wach liegen, Augen zu, bequem und still. Kein Druck.', 0 ),
			array( 'Sehen: Schau ein paar Sekunden hinter die geschlossenen Lider, auf das dunkle Bild.', 6 ),
			array( 'Hören: Lausche ein paar Sekunden den Geräuschen und dem Rauschen.', 6 ),
			array( 'Fühlen: Spüre ein paar Sekunden den Körper und sein Gewicht.', 6 ),
			array( 'Wiederhole diese drei Sinne 4 bis 6 Mal schnell hintereinander, dann einige Runden langsamer.', 0 ),
			array( 'Lass jetzt los und schlaf ein. Wenn du merkst, dass sich etwas verändert: ruhig bleiben, beobachten.', 0 ),
		) ),
		'wild' => array( 'WILD', 'Wach hinüber', array(
			array( 'Leg dich ganz ruhig hin. Der Körper bewegt sich nicht, der Geist bleibt wach.', 0 ),
			array( 'Beobachte, was kommt: Farben, Bilder, Geräusche, Vibrationen. Nichts festhalten, nichts bewerten.', 0 ),
			array( 'Wird eine Szene stabil und farbig, geh sanft hinein. Zum Beispiel: Du stellst dir vor, du stehst darin.', 0 ),
			array( 'Kommt ein Kribbeln oder Vibrieren: Es ist harmlos. Atme ruhig weiter und bleib neugierig.', 0 ),
			array( 'Bist du drin: Hände ansehen, Boden fühlen, dann ruhig loslegen.', 0 ),
		) ),
		'fild' => array( 'FILD', 'Finger-Technik, wenn du sehr müde bist', array(
			array( 'Du bist gerade kurz aufgewacht und noch sehr müde. Bleib liegen, Augen zu.', 0 ),
			array( 'Bewege Zeige- und Mittelfinger ganz leicht abwechselnd, wie beim Klavierspielen, fast ohne Bewegung.', 25 ),
			array( 'Mach einen Reality Check: Halte dir die Nase zu und versuch zu atmen. Geht es? Dann träumst du.', 0 ),
			array( 'Egal was passiert: bleib ruhig und lass dich einschlafen. Oft bist du schon im Traum.', 0 ),
		) ),
		'deild' => array( 'DEILD', 'Zurück in den Traum fallen', array(
			array( 'Du bist gerade aus einem Traum aufgewacht. Bleib sofort ganz still, öffne die Augen nicht.', 0 ),
			array( 'Bewege nichts und denke nicht an den Alltag. Erinnere dich nur an die Szene, die du gerade verlassen hast.', 5 ),
			array( 'Stell dir vor, du fällst zurück in diese Szene, mit allen Sinnen: Farben, Geräusche, Boden unter den Füßen.', 8 ),
			array( 'Wenn du drin bist, weißt du: Ich habe gerade geträumt, das hier ist ein Traum. Schau auf deine Hände.', 0 ),
		) ),
		'zaehlen' => array( 'Zählen', 'In den Traum zählen', array(
			array( 'Du liegst wach im Bett, ruhig und entspannt. Augen zu.', 0 ),
			array( 'Zähle langsam im Kopf: „Eins, ich träume. Zwei, ich träume. Drei, ich träume.“ Und so weiter.', 20 ),
			array( 'Spüre bei jeder Zahl, dass du es wirklich meinst. Wenn du dich verzählst oder die Worte seltsam werden, bist du an der Schwelle.', 0 ),
			array( 'Mach dann einen Reality Check und lass dich weiter treiben.', 0 ),
		) ),
		'tuer' => array( 'Traumtür', 'Durch die Tür in den Traum', array(
			array( 'Bleib ruhig liegen, Augen zu. Sieh vor dir eine Tür.', 0 ),
			array( 'Fühle sie mit allen Sinnen: das Holz, die Klinke, die Kälte, das Geräusch beim Öffnen.', 10 ),
			array( 'Sag dir: „Hinter dieser Tür ist ein Traum.“ Öffne sie langsam.', 0 ),
			array( 'Geh hindurch. Schau, was dahinter ist, und bleib neugierig. Beim ersten Gefühl von „das ist ein Traum“: Hände ansehen.', 0 ),
		) ),
		'haltung' => array( 'Wach-Haltung', 'Der Arm bleibt oben', array(
			array( 'Leg dich bequem hin und stell einen Unterarm senkrecht auf, der Ellbogen bleibt auf der Matratze.', 0 ),
			array( 'Lass den Körper einschlafen und halte nur diese eine Sache im Bewusstsein: Der Arm steht.', 15 ),
			array( 'Sinkt der Arm weg, ist das dein Signal: Du bist an der Schwelle. Bleib ganz ruhig und wach im Kopf.', 0 ),
			array( 'Mach einen Reality Check und geh sanft in das, was du siehst oder spürst.', 0 ),
		) ),
		'mittag' => array( 'Mittagsschlaf', 'Kurz hinlegen, bewusst einschlafen', array(
			array( 'Stell einen sanften Wecker auf 20 bis 90 Minuten. Leg dich bequem hin, am besten nach einer kurzen Nacht.', 0 ),
			array( 'Sag dir langsam: „Beim Einschlafen bleibe ich innerlich wach und erkenne den Traum.“', 10 ),
			array( 'Beobachte Bilder, Geräusche und Gefühle, ohne sie festzuhalten. Nichts erzwingen.', 0 ),
			array( 'Wenn eine Szene stabil wird: sanft hineingehen und Hände ansehen. Sonst einfach ruhen.', 0 ),
		) ),
		'schluessel' => array( 'Schlüsselbund', 'Dalí-Methode für Traumbilder', array(
			array( 'Setz dich bequem in einen Sessel oder halb aufgerichtet ins Bett. Halte einen Schlüsselbund locker über einer Metallschale oder einem Teller.', 0 ),
			array( 'Schließ die Augen und lass dich in den Halbschlaf sinken. Wenn du wegdämmerst, lockert sich die Hand.', 20 ),
			array( 'Fällt der Schlüsselbund, wachst du sofort auf. Bleib still und schau, welches Bild oder welcher Gedanke gerade da war.', 5 ),
			array( 'Schreib das Bild sofort auf. Das sind deine hypnagogen Bilder. Wiederhole es ein- bis dreimal, dann geh mit der Absicht schlafen, ein solches Bild im Traum zu erkennen.', 0 ),
		) ),
		'doppel' => array( 'Doppelfenster', 'Zwei Nachtfenster in einer Nacht', array(
			array( 'Erstes Fenster (Abend): 10 Minuten Tag rückwärts durchgehen, dann den Satz mit Gewissheit sagen: „Heute Nacht bin ich im Traum wach.“', 0 ),
			array( 'Schlaf ein. Der Wecker klingelt nach etwa 5 bis 6 Stunden. Schreib sofort ein Stichwort auf, falls du geträumt hast.', 0 ),
			array( 'Zweites Fenster: 15 bis 30 Minuten wach bleiben, ruhig lesen oder an den Traum denken.', 0 ),
			array( 'Leg dich wieder hin und nimm deine Technik (MILD, SSILD oder Zählen). Dann einschlafen lassen.', 0 ),
		) ),
	);
}
function mxkt_nacht_traeumen_speichern() {
	mxkt_post_ok();
	$tx = trim( sanitize_textarea_field( wp_unslash( $_POST['t'] ?? '' ) ) ); $tx = function_exists( 'mxtr_len' ) ? mxtr_len( $tx, 5000 ) : mb_substr( $tx, 0, 5000 );
	$wach = ! empty( $_POST['wach'] ); $tb = $wach ? 'nacht' : 'morgen';
	if ( $wach && '' !== $tx ) { $uh = preg_match( '/^\d{1,2}:\d{2}$/', (string) ( $_POST['uhr'] ?? '' ) ) ? ' (' . $_POST['uhr'] . ' Uhr)' : ''; $tx = 'Nachts wach' . $uh . ': ' . $tx; }
	if ( ! $wach ) { $ti = trim( sanitize_text_field( wp_unslash( $_POST['titel'] ?? '' ) ) ); if ( '' !== $ti ) { $tx = 'Titel: ' . mb_substr( $ti, 0, 60 ) . ( '' !== $tx ? "\n" . $tx : '' ); } }
	$art = sanitize_key( $_POST['art'] ?? 'traum' ); $ok = array( 'traum', 'praeluzid', 'klar', 'hypno', 'nichts' ); if ( ! in_array( $art, $ok, true ) ) { $art = 'traum'; }
	$fx = trim( sanitize_textarea_field( wp_unslash( $_POST['flux'] ?? '' ) ) ); if ( '' !== $fx && 'nichts' !== $art ) { $tx .= ( '' !== $tx ? "\n\n" : '' ) . 'FLUX-Nacht (Symbole und Botschaften): ' . $fx; } elseif ( '' !== $fx ) { $tx = 'FLUX-Nacht (Symbole und Botschaften): ' . $fx; $art = 'traum'; }
	if ( ! $wach && ! empty( $_POST['tgda'] ) && 'nichts' !== $art && function_exists( 'mxnn_save_traum' ) ) { // Luna hat alle Angaben des Traumtagebuchs erfragt
		$sq = array(); $t0 = trim( sanitize_textarea_field( wp_unslash( $_POST['t'] ?? '' ) ) ); if ( '' !== $t0 ) { $sq[] = $t0; }
		foreach ( (array) wp_unslash( $_POST['seqx'] ?? array() ) as $q ) { $q = trim( sanitize_textarea_field( (string) $q ) ); if ( '' !== $q ) { $sq[] = $q; } } $sq = array_slice( $sq, 0, 12 );
		if ( $sq ) {
			$g = function ( $k ) { return trim( sanitize_text_field( wp_unslash( $_POST[ $k ] ?? '' ) ) ); }; $uid = get_current_user_id();
			$txt = count( $sq ) > 1 ? implode( "\n\n", array_map( function ( $x, $i ) { return 'Sequenz ' . ( $i + 1 ) . ': ' . $x; }, $sq, array_keys( $sq ) ) ) : $sq[0];
			$fx2 = trim( sanitize_textarea_field( wp_unslash( $_POST['flux'] ?? '' ) ) ); if ( '' !== $fx2 ) { $txt .= "\n\nFLUX-Nacht (Symbole und Botschaften): " . $fx2; }
			$f = array( 'tag' => 'heute', 'wann' => 'nacht', 'text' => $txt, 'art' => $art, 'titel' => $g( 'titel' ), 'kl' => $g( 'tg_kl' ) ?: ( 'klar' === $art ? '4' : '' ), 'tgda' => '1', 'intens' => $g( 'tg_int' ), 'zfrei' => $g( 'tg_tz' ), 'orte' => $g( 'tg_orte' ), 'personen' => $g( 'tg_pers' ), 'e_bilder' => $g( 'tg_bi' ), 'e_duft' => $g( 'tg_duft' ), 'e_ton' => $g( 'tg_ton' ), 'e_gefuehl' => $g( 'tg_gff' ), 'gf' => '' !== $g( 'tg_gf' ) ? array( $g( 'tg_gf' ) ) : array(), 'bi' => array(), 'slda' => '1', 'sl' => ( isset( $_POST['tg_sl'] ) && is_array( $_POST['tg_sl'] ) ? (array) wp_unslash( $_POST['tg_sl'] ) : array() ) );
			if ( count( $sq ) > 1 ) { $f['seq'] = $sq; } if ( '' !== $g( 'tg_fig' ) ) { $f['fig'] = $g( 'tg_fig' ); } if ( preg_match( '/^\d{1,2}:\d{2}$/', (string) ( $_POST['uhr'] ?? '' ) ) ) { $f['uhr'] = $_POST['uhr']; }
			foreach ( $f as $k => $v ) { $_POST[ $k ] = wp_slash( $v ); }
			list( $fe, $nid ) = mxnn_save_traum( $uid );
			if ( '' === $fe && $nid ) {
				$GLOBALS['mxkt_traum_neu'] = (int) $nid;
			}
		}
	}
	$mx = array(); $roh = isset( $_POST['m'] ) && is_array( $_POST['m'] ) ? $_POST['m'] : array();
	foreach ( mxkt_aktive() as $id => $it ) { if ( in_array( $it['art'], mxkt_morgenart(), true ) && ! mxkt_ticken( $id, $it ) && isset( $roh[ $id ] ) && is_array( $roh[ $id ] ) ) { $x = mxkt_felder_lesen( $it['art'], $roh[ $id ] ); if ( $x ) { $mx[ $id ] = $x; } } }
	if ( empty( $GLOBALS['mxkt_traum_neu'] ) && 'nichts' !== $art && '' === $tx && ! $mx ) { mxkt_zurueck( array( 'v' => 'heute', 'm' => 'leer', 't' => $tb ) ); }
	if ( $mx ) {
		$d = current_time( 'Y-m-d' ); $l = mxkt_log(); $p = mxkt_prog();
		foreach ( $mx as $id => $x ) { $l[ $d ][ $id ] = array_merge( (array) ( $l[ $d ][ $id ] ?? array() ), $x ); if ( empty( $p['start'][ $id ] ) ) { $p['start'][ $id ] = $d; } }
		mxkt_log_save( $l ); mxkt_prog_save( $p );
	}
	if ( empty( $GLOBALS['mxkt_traum_neu'] ) && ( 'nichts' === $art || '' !== $tx ) && function_exists( 'mxtr_seq_add' ) ) {
		$uhr = preg_match( '/^\d{1,2}:\d{2}$/', (string) ( $_POST['uhr'] ?? '' ) ) ? $_POST['uhr'] : '';
		mxtr_seq_add( get_current_user_id(), current_time( 'Y-m-d' ), array( 'wann' => 'nacht', 'uhr' => $uhr, 'art' => $art, 'text' => 'nichts' === $art ? '' : $tx, 'klarheit' => 'klar' === $art ? 4 : 0 ) );
	}
	mxkt_zurueck( array( 'v' => 'heute', 'm' => $wach ? 'wach' : ( '' === $tx && 'nichts' !== $art ? 'uebok' : 'traum' ), 't' => $tb ) );
}
add_action( 'admin_post_mxkt_nacht_traum', 'mxkt_nacht_traeumen_speichern' );

function mxkt_nacht_css() {
	return '<style>html body .mxkt .mxnm.mxnm{background:#04050a!important;border:1px solid #6b5a30!important;border-radius:22px;padding:16px;color:#e8d9ae!important;-webkit-text-fill-color:#e8d9ae!important;margin:0 0 12px;box-sizing:border-box}'
		. 'html body .mxkt .mxnm *{box-sizing:border-box}html body .mxkt .mxnm p,html body .mxkt .mxnm label,html body .mxkt .mxnm li,html body .mxkt .mxnm small,html body .mxkt .mxnm span,html body .mxkt .mxnm div{color:#e8d9ae!important;-webkit-text-fill-color:#e8d9ae!important}'
		. 'html body .mxkt .mxnm h3{margin:0 0 8px;font-size:22px;color:#f3e3b0!important;-webkit-text-fill-color:#f3e3b0!important}.mxnm .mxnm-k{font-size:14px;opacity:.8}'
		. '.mxnm .mxnm-tb{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px;margin:0 0 14px}.mxnm .mxnm-tb button{display:flex;flex-direction:column;align-items:flex-start;justify-content:center;gap:2px;text-align:left;padding:10px 12px;min-height:62px;font-size:16px;font-weight:700;line-height:1.2;border-radius:16px;border:1px solid #6b5a30;background:#0c0e16;color:#e8d9ae;cursor:pointer}.mxnm .mxnm-tb button small{font-size:12.5px;font-weight:500;opacity:.75;color:#e8d9ae!important;-webkit-text-fill-color:#e8d9ae!important}.mxnm .mxnm-tb button.on{background:#2a2412;border-color:#d4b45a;color:#f6e6b4}'
		. '.mxnm .mxnm-p{display:none}.mxnm .mxnm-p.on{display:block}.mxnm.mxnm-ohnejs .mxnm-p{display:block;margin-bottom:18px}'
		. '.mxnm select,.mxnm textarea,.mxnm input[type=time]{width:100%;font:inherit;font-size:20px;border-radius:14px;border:1px solid #6b5a30;background:#0c0e16;color:#f3e3b0;padding:12px 14px}.mxnm textarea{min-height:220px;line-height:1.5}'
		. '.mxnm .mxnm-b{display:block;width:100%;min-height:58px;margin:10px 0 0;font-size:19px;font-weight:700;border-radius:16px;border:1px solid #d4b45a;background:#2a2412;color:#f6e6b4;cursor:pointer;text-align:center}.mxnm .mxnm-b.zwei{background:#0c0e16;border-color:#6b5a30}'
		. '.mxnm .mxnm-gr{font-size:26px;line-height:1.45;margin:14px 0;font-weight:600;color:#f6e6b4!important;-webkit-text-fill-color:#f6e6b4!important}.mxnm .mxnm-z{display:flex;justify-content:space-between;gap:10px;padding:10px 0;border-top:1px solid #2c2616;font-size:19px}.mxnm .mxnm-z b{white-space:nowrap}.mxnm .mxnm-kt{margin:16px 0;padding:14px;border-radius:16px;border:1px solid #6b5a30;background:#0a0c14}.mxnm .mxnm-kt>b{display:block;font-size:19px;color:#f6e6b4!important;-webkit-text-fill-color:#f6e6b4!important;margin-bottom:6px}.mxnm .mxnm-kt>span{display:block;margin-bottom:6px}.mxnm .mxnm-ad{margin-top:18px;padding-top:10px;border-top:1px solid #2c2616}.mxnm .mxnm-ad summary{cursor:pointer;font-size:16px;padding:8px 0}html body .mxkt .mxnm .mxnm-kt form,html body .mxkt .mxnm .mxnm-ad form{display:block!important;margin:0!important}html body .mxkt .mxnm .mxnm-z form{display:inline-block!important;width:auto!important}'
		. '.mxnm .mxnm-sch{min-height:150px;font-size:28px;line-height:1.45;padding:10px 2px;color:#f6e6b4!important;-webkit-text-fill-color:#f6e6b4!important}.mxnm .mxnm-cd{font-size:44px;font-weight:800;text-align:center;margin:10px 0;color:#f6e6b4!important;-webkit-text-fill-color:#f6e6b4!important}'
		. '.mxnm .mxnm-tk{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px;margin:10px 0}@media(max-width:600px){.mxnm .mxnm-tk{grid-template-columns:1fr}}.mxnm .mxnm-tk button{display:flex;flex-direction:column;align-items:flex-start;gap:2px;text-align:left;padding:10px 12px;min-height:64px;font-size:17px;border-radius:14px;border:1px solid #6b5a30;background:#0c0e16;color:#e8d9ae;cursor:pointer}.mxnm .mxnm-tk button small{font-size:13px;opacity:.8;font-weight:400}.mxnm .mxnm-tk button.on{background:#2a2412;border-color:#d4b45a}.mxnm .mxnm-st{list-style:none;margin:0;padding:0}.mxnm .mxnm-st>li{margin:0 0 12px;padding:14px;border:1px solid #6b5a30;border-radius:16px;background:#0a0c14}.mxnm .mxnm-st>li>b{display:block;font-size:19px;color:#f6e6b4!important;-webkit-text-fill-color:#f6e6b4!important;margin-bottom:4px}.mxnm .mxnm-st>li>span{display:block;font-size:15px;opacity:.85}.mxnm .mxnm-sl{list-style:none;margin:10px 0;padding:0}.mxnm .mxnm-sl li{display:flex;gap:12px;align-items:flex-start;padding:12px 0;border-top:1px solid #2c2616;font-size:22px;line-height:1.4;cursor:pointer}.mxnm .mxnm-sl li span{flex:none;width:30px;height:30px;border-radius:50%;border:1px solid #d4b45a;text-align:center;font-size:16px;line-height:28px}.mxnm .mxnm-sl li.ok{opacity:.45;text-decoration:line-through}'
		. 'html body .mxkt.mxkt .mxnm.mxnm select,html body .mxkt.mxkt .mxnm.mxnm textarea,html body .mxkt.mxkt .mxnm.mxnm input[type=text],html body .mxkt.mxkt .mxnm.mxnm input[type=url],html body .mxkt.mxkt .mxnm.mxnm input[type=time],html body .mxkt.mxkt .mxnm.mxnm input[type=date],html body .mxkt.mxkt .mxnm.mxnm input:not([type=file]):not([type=checkbox]):not([type=hidden]){background:#0c0e16!important;color:#f3e3b0!important;-webkit-text-fill-color:#f3e3b0!important;border:1px solid #6b5a30!important;caret-color:#ebd38f}html body .mxkt .mxnm select option{background:#0c0e16;color:#f3e3b0}html body .mxkt .mxnm input::placeholder,html body .mxkt .mxnm textarea::placeholder{color:#a99a6a!important;-webkit-text-fill-color:#a99a6a!important;opacity:1}html body .mxkt .mxnm input[type=file]{color:#e8d9ae!important;-webkit-text-fill-color:#e8d9ae!important;background:transparent!important;border:0!important}html body .mxkt .mxnm input[type=file]::file-selector-button{background:#2a2412;color:#f6e6b4;border:1px solid #d4b45a;border-radius:10px;padding:8px 12px}</style>';
}

function mxkt_heute_html() {
	$uid = get_current_user_id(); $nm = mxkt_name();
	$bett = (string) get_user_meta( $uid, 'mxnn_bett', true ); if ( ! preg_match( '/^\d{2}:\d{2}$/', $bett ) ) { $bett = '23:00'; }
	$satz = ''; foreach ( mxkt_notizen() as $x ) { if ( '' === $satz && 'satz' === $x['typ'] ) { $satz = $x['t']; } }
	if ( '' === $satz ) { $satz = 'Beim nächsten Traum erkenne ich, dass ich träume.'; }
	$heute = array(); foreach ( mxkt_aktive() as $x ) { if ( 'technik' === $x['art'] ) { $heute[] = $x['titel']; } }
	$zeiten = array(); for ( $m = 18 * 60; $m <= 27 * 60 + 30; $m += 30 ) { $t = sprintf( '%02d:%02d', floor( $m / 60 ) % 24, $m % 60 ); $zeiten[ $t ] = $t; }
	$o = ''; foreach ( $zeiten as $t ) { $o .= '<option value="' . esc_attr( $t ) . '"' . ( $t === $bett ? ' selected' : '' ) . '>' . esc_html( $t ) . ' Uhr</option>'; }
	$mh = (int) get_user_meta( $uid, 'mxkl_mail_h', true ); $mo = '<option value="0"' . ( $mh ? '' : ' selected' ) . '>Keine Erinnerung</option>'; for ( $i = 5; $i <= 10; $i++ ) { $mo .= '<option value="' . $i . '"' . ( $mh === $i ? ' selected' : '' ) . '>' . $i . ':00 Uhr</option>'; }
	$ma = (int) get_user_meta( $uid, 'mxkl_mail_ab', true ); $moa = '<option value="0"' . ( $ma ? '' : ' selected' ) . '>Keine Erinnerung</option>'; for ( $i = 18; $i <= 23; $i++ ) { $moa .= '<option value="' . $i . '"' . ( $ma === $i ? ' selected' : '' ) . '>' . $i . ':00 Uhr</option>'; }
	$tk = mxkt_nacht_techniken();
	$h = mxkt_nacht_css() . mxkt_heute_css() . '<div class="mxnm mxnm-ohnejs" id="mxnm">';
	$fl = mxkt_flux_html(); $gn = mxkt_gemeinsam_html();
	list( , , $fgew ) = mxkt_flux_woche(); $gmit = mxkt_gemeinsam_mit( $uid, mxkt_gemeinsam_tag() );
	$sg = array( array( 'morgen', '🌅', '1 · Morgen', 'Traum festhalten' ), array( 'tag', '☀️', '2 · Tagsüber', 'Übungen abhaken' ), array( 'abend', '🌙', '3 · Abend', 'Satz, Wecker, Einschlafen' ), array( 'nacht', '👁', '4 · Nachts wach', 'Notiz, Timer, Technik' ) );
	$sp = array( array( 'flux', '🔮', 'FLUX-Nacht', '' !== $fgew ? '✓ ' . mxkt_flux_tagname( $fgew ) : 'Woche noch frei' ), array( 'gn', '🌌', 'Gemeinsame Nacht', 'Fr auf Sa' . ( $gmit ? ' · ✓ dabei' : '' ) ) );
	if ( function_exists( 'mxkt2_nav' ) ) { $sp = array_merge( $sp, mxkt2_nav() ); }
	$sf = mxkt_schritt_fertig(); $nv = '<nav class="mxnm-nv" role="tablist"><p class="mxnm-nl">Dein Tag in 4 Schritten</p><div class="mxnm-ns">'; foreach ( $sg as $i => $x ) { $nv .= '<button type="button" data-p="' . $x[0] . '"' . ( ! empty( $sf[ $x[0] ] ) ? ' class="fertig"' : '' ) . '><i>' . ( ! empty( $sf[ $x[0] ] ) ? '✓' : ( $i + 1 ) ) . '</i><span><b>' . esc_html( preg_replace( '/^\d · /', '', $x[2] ) ) . '</b><small>' . esc_html( $x[3] ) . '</small></span></button>'; } $nv .= '</div>';
	$nv .= '<p class="mxnm-nl">Weitere Werkzeuge</p><div class="mxnm-nx">'; foreach ( $sp as $x ) { $nv .= '<button type="button" data-p="' . $x[0] . '"><u>' . $x[1] . '</u><span><b>' . esc_html( $x[2] ) . '</b><small>' . esc_html( $x[3] ) . '</small></span></button>'; } $nv .= '</div></nav>';
	$mm = array( 'ok' => '✓ Check-in gespeichert.', 'tagok' => '✓ Gespeichert.', 'mini' => '✓ Deine Minute zählt als heute geschafft. Schön, dass du dranbleibst.', 'parallel' => '✓ Gespeichert. Deine Übungen laufen jetzt parallel.', 'uebok' => '✓ Deine Übungen von letzter Nacht sind gespeichert.', 'leer' => 'Bitte schreib etwas auf oder wähle „Nichts erinnert“.', 'ankerok' => '✓ Anker gezählt. Schön.', 'symok' => '✓ Danke, dein Ergebnis zählt für alle.', 'gewok' => '✓ Deine Gewissheit für heute Nacht ist gespeichert.', 'gnok' => '✓ Gespeichert.', 'gnfehler' => 'Das hat nicht geklappt. Bitte versuch es noch einmal.' . ( current_user_can( 'manage_options' ) && isset( $_GET['fe'] ) ? ' Fehler: ' . sanitize_text_field( wp_unslash( $_GET['fe'] ) ) : '' ), 'fluxok' => '✓ Deine FLUX-Nacht ist eingetragen.', 'audiook' => '✓ Gespeichert.', 'audioleer' => 'Es wurde keine Datei oder Adresse angegeben.' ); if ( function_exists( 'mxkt2_msgs' ) ) { $mm += mxkt2_msgs(); } if ( isset( $mm[ $_GET['m'] ?? '' ] ) ) { $h .= '<p class="mxnm-gr">' . esc_html( $mm[ $_GET['m'] ] ) . '</p>'; }
	if ( 'mailok' === ( $_GET['m'] ?? '' ) ) { $h .= '<p class="mxnm-gr">✓ Erinnerung gespeichert.</p>'; }
	if ( 'wach' === ( $_GET['m'] ?? '' ) ) { $h .= '<p class="mxnm-gr">✓ Gespeichert. Deine Notiz steht mit Uhrzeit im Traumtagebuch.</p>'; }
	if ( 'traum' === ( $_GET['m'] ?? '' ) ) { $h .= '<p class="mxnm-gr">✓ Gespeichert. Dein Traum steht jetzt im Traumtagebuch, und ' . esc_html( $nm ) . ' kennt ihn.</p>'; }
	$h .= '<div class="mxnm-md">' . $nv . '<div class="mxnm-pa">';
	$h .= '<div class="mxnm-p" data-p="tag">' . mxkt_tag_panel() . '</div>';
	// Heute Abend
	$l1 = '<p class="mxnm-k">Sag ihn beim Einschlafen langsam und mit Gewissheit.</p><p class="mxnm-gr">„' . esc_html( $satz ) . '“</p>';
	$l1 .= mxkt_gew_form();
	$wkin = '<label for="mxnm-bett" class="mxnm-k">Ich gehe ins Bett um</label><select id="mxnm-bett">' . $o . '</select>'
		. '<div id="mxnm-wz" style="margin-top:10px"></div>' . ( ( $tf = mxkt_traumfenster() ) && $tf['best'] ? '<p class="mxnm-k">⏰ Dein persönliches Traumfenster: <b>' . esc_html( mxkt_uhr_text( $tf['best'] ) ) . ' Uhr</b>. Wecker etwa ' . esc_html( mxkt_uhr_text( $tf['best'] - 15 ) ) . ' Uhr.</p>' : '' ) . ''
		. '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="margin-top:12px"><input type="hidden" name="action" value="mxkt_mail_h">' . wp_nonce_field( 'mxkt', '_wpnonce', true, false ) . '<label for="mxnm-mh2" class="mxnm-k"><b>Morgen früh per E-Mail erinnern</b></label><select id="mxnm-mh2" name="h">' . $mo . '</select><button class="mxnm-b zwei">Speichern</button></form>'
		. '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="margin-top:12px"><input type="hidden" name="action" value="mxkt_mail_ab">' . wp_nonce_field( 'mxkt', '_wpnonce', true, false ) . '<label for="mxnm-ma2" class="mxnm-k"><b>Abends per E-Mail auf die Nacht einstimmen</b></label><select id="mxnm-ma2" name="h">' . $moa . '</select><button class="mxnm-b zwei">Speichern</button></form>';
	$h .= '<div class="mxnm-p" data-p="abend"><h3>🌙 Heute Abend</h3><div class="mxnm-2"><div>' . mxkt_sec( '🌙', 'Dein Satz für heute', $l1 ) . mxkt_ueb_block( 'abend' ) . '</div><div>'
		. mxkt_sec( '⏰', 'Wecker-Plan', $wkin ) . mxkt_sec( '🌀', 'Zum Einschlafen', mxkt_werkz_nav( array( 'labor2', 'inkub', 'spur', 'beats' ) ) . mxkt_mond_html() ) . '</div></div></div>';
	$h .= '<div class="mxnm-p" data-p="gn"><h3>🌌 Gemeinsame Nacht</h3>' . $gn . '</div>';
	$h .= '<div class="mxnm-p" data-p="flux">' . $fl . '</div>';
	if ( function_exists( 'mxkt2_panels' ) ) { $h .= mxkt2_panels(); }
	// Nachts
	$ex = array( 'mild' => 'Einstieg, empfohlen', 'ssild' => 'Sehen, Hören, Fühlen', 'wild' => 'Für Geübte' );
	$fo = '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxkt_nacht_traum"><input type="hidden" name="wach" value="1">' . wp_nonce_field( 'mxkt', '_wpnonce', true, false ) . '<input type="hidden" name="uhr" id="mxnm-uhr2" value=""><input type="hidden" name="art" value="traum"><textarea id="mxnm-tw" name="t" class="mxnm-kurz" placeholder="Stichwort, Bild oder Gefühl"></textarea><button class="mxnm-b">Nachts-wach-Notiz speichern</button></form>';
	$n1 = '<p class="mxnm-k">Schreib auf, was du gerade geträumt hast, auch nur ein Stichwort. Es landet mit Uhrzeit im Traumtagebuch.</p>' . $fo;
	$n2 = '<p class="mxnm-k">So ist dein Gehirn wach genug, der Körper aber noch müde.</p><div class="mxnm-cd" id="mxnm-cd">15:00</div><div class="mxnm-tr"><button type="button" class="mxnm-b" id="mxnm-wt">▶ Start</button><button type="button" class="mxnm-b zwei" id="mxnm-wr">↺ Neu</button></div>';
	$tm = array( 'k1' => 'mild', 'k2' => 'mild', 'k3' => 'ssild', 'k4' => 'wild', 'k5' => 'fild', 'k6' => 'deild', 'k7' => 'zaehlen', 'k8' => 'tuer', 'k9' => 'mittag', 'k10' => 'haltung', 'b9' => 'doppel' ); $akt = array(); foreach ( array_keys( mxkt_aktive() ) as $aid ) { if ( isset( $tm[ $aid ] ) ) { $akt[ $tm[ $aid ] ] = 1; } }
	$n3 = '<p class="mxnm-k">Alle Techniken aus deinem Lehrplan, mit ★ die, die gerade dran sind.</p><div class="mxnm-tkw"><select id="mxnm-tsel" class="mxnm-tsel" aria-label="Technik wählen"><option value="">Technik wählen …</option>'; foreach ( $tk as $key => $t ) { $n3 .= '<option value="' . esc_attr( $key ) . '">' . ( isset( $akt[ $key ] ) ? '★ ' : '' ) . esc_html( $t[0] . ' · ' . $t[1] ) . ( isset( $akt[ $key ] ) ? ' (dran im Lehrplan)' : '' ) . '</option>'; }
	$n3 .= '</select></div>';
	$n3s = '<div class="mxnm-tc"><p class="mxnm-tt" id="mxnm-tt"></p><p class="mxnm-pg" id="mxnm-pg"></p><ol class="mxnm-sl" id="mxnm-s"></ol><button type="button" class="mxnm-b zwei" id="mxnm-vl" style="display:none;margin:8px 0">🔊 Vorlesen</button><p class="mxnm-ok" id="mxnm-ok" style="display:none">✓ Geschafft. Jetzt schlaf einfach ein, den Traum schreibst du morgens unter „Morgen“.</p></div><p class="mxnm-k">Tippe einen Schritt an, wenn du ihn gemacht hast. Danach schlaf einfach ein.</p>' . mxkt_audio_html( array( 'mild', 'ssild', 'wild', 'frei' ), '🎧 Geführt zum Wiedereinschlafen' );
	$pok = function_exists( 'mxkt2_popup' ) && function_exists( 'mxkt2_kachel' );
	$tsel = $n3 . ( $pok ? '<div class="mk2-ks mk2-ks1">' . mxkt2_kachel( 'tech', '📋', 'Schritte der Technik', 'Öffnet sich als Karte' ) . '</div>' : '' ) . ( $pok ? '' : $n3s );
	$pops = $pok ? mxkt2_popup( 'tech', '📋 Deine Technik', $n3s ) : '';
	$anz = function_exists( 'mxkt2_woche' ) ? (int) mxkt2_woche( '_wanker' ) : 0; $anh = function_exists( 'mxkt2_anker_html' ) ? mxkt2_anker_html() : '';
	$ank = '';
	if ( '' !== $anh ) {
		if ( $pok ) { $ank = mxkt_sec( '⑤', 'Aufwach-Anker', '<p class="mxnm-k">Nach jedem Aufwachen, bevor du dich bewegst.</p><div class="mk2-ks mk2-ks1">' . mxkt2_kachel( 'wank', '⚓', 'So geht’s', $anz . ' mal in den letzten 7 Tagen' ) . '</div>' ); $pops .= mxkt2_popup( 'wank', '⚓ Aufwach-Anker', $anh ); }
		else { $ank = mxkt_sec( '⑤', 'Aufwach-Anker', $anh ); }
	}
	$ton = mxkt_ton_html( 'nacht' );
	$ub = mxkt_ueb_block( 'nacht' );
	$js = '<script>(function(){var s=document.getElementById("mxnm-tsel"),p=document.getElementById("mk2-po-tech");if(!s||!p||s.getAttribute("data-pt"))return;s.setAttribute("data-pt","1");s.addEventListener("change",function(){if(s.value){p.classList.add("on");document.documentElement.style.overflow="hidden"}})})();</script>';
	$h .= '<div class="mxnm-p" data-p="nacht"><style>.mxkt-tg>div>*{height:100%;box-sizing:border-box;margin-top:0!important;margin-bottom:0!important}.mxkt-tg{align-items:stretch!important}.mxkt-zz{grid-column:1/-1}</style><h3 style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap"><span>👁 Aufgewacht? So geht’s.</span><button type="button" id="mxnm-dk" title="Sehr dunkler Bildschirm, der an bleibt" style="margin:0;padding:10px 20px;min-height:44px;border-radius:999px;border:1.5px solid #e2c370!important;background:linear-gradient(180deg,#1a1710,#050504)!important;color:#f0d78a!important;-webkit-text-fill-color:#f0d78a!important;font-size:15px;font-weight:800;cursor:pointer;box-shadow:0 0 12px rgba(226,195,112,.35)">🌑 Nachtmodus</button></h3><div class="mxnm-2 mxkt-tg"><div>' . mxkt_sec( '①', 'Aufschreiben', $n1 ) . '</div><div>' . mxkt_sec( '②', '15 Minuten wach bleiben', $n2 ) . '</div><div' . ( '' === $ub ? ' class="mxkt-zz"' : '' ) . '>' . mxkt_sec( '③', 'Technik wählen', $tsel ) . '</div>' . ( '' !== $ub ? '<div>' . $ub . '</div>' : '' ) . ( '' !== trim( $ton ) ? '<div' . ( '' === $ank ? ' class="mxkt-zz"' : '' ) . '>' . mxkt_sec( '④', 'Klarheits-Ton', $ton ) . '</div>' : '' ) . ( '' !== $ank ? '<div' . ( '' === trim( $ton ) ? ' class="mxkt-zz"' : '' ) . '>' . $ank . '</div>' : '' ) . '</div>' . $pops . $js . '</div>';
	// Morgen
	$m2 = mxkt_interview_html();
	$m3 = '<label for="mxnm-ti" class="mxnm-k">Überschrift (Luna schlägt dir nach den Fragen eine vor)</label><input type="text" id="mxnm-ti" name="titel" maxlength="60" placeholder="z. B. Treppe, Wasser, Oma" autocomplete="off"><label for="mxnm-t" class="mxnm-k" style="display:block;margin-top:10px">Dein Traum, auch nur Fetzen oder Gefühle</label><textarea id="mxnm-t" name="t" placeholder="Schreib oder sprich einfach los."></textarea><div id="mxnm-sq"></div>'
		. '<button type="button" class="mxnm-b zwei" id="mxnm-mic" style="display:none">🎙 Sprechen</button><p class="mxnm-k" id="mxnm-mh">Tipp: Tippe auf das Mikrofon deiner Tastatur und sprich den Traum einfach hinein.</p>'
		. ( mxkt_flux_gestern() ? '<label for="mxnm-fx" class="mxnm-k" style="display:block;margin-top:10px">🔮 FLUX-Nacht: Symbole, Bilder, Gefühle oder Botschaften (freiwillig)</label><textarea id="mxnm-fx" name="flux" style="min-height:110px"></textarea>' : '' ) . '<label for="mxnm-art" class="mxnm-k" style="display:block;margin-top:10px">Was war es?</label><select id="mxnm-art" name="art"><option value="traum">Traum</option><option value="praeluzid">Präluzid (ich ahnte, dass ich träume)</option><option value="klar">Klartraum</option><option value="hypno">Hypnagoger Zustand</option><option value="nichts">Nichts erinnert</option></select>';
	$mf = mxkt_morgen_felder_html();
	$h .= '<div class="mxnm-p" data-p="morgen"><h3>☀️ Guten Morgen</h3><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxkt_nacht_traum">' . wp_nonce_field( 'mxkt', '_wpnonce', true, false ) . '<input type="hidden" name="uhr" id="mxnm-uhr" value=""><div class="mxnm-2"><div>'
		. mxkt_sec( '📓', 'Traum festhalten', $m3 ) . '</div><div>'
		. ( '' !== trim( $m2 ) ? mxkt_sec( '🧠', 'Mit ' . $nm . ' erinnern', '<p class="mxnm-k">' . esc_html( $nm ) . ' fragt dich gezielt alles, was ins Traumtagebuch gehört. Weißt du kaum noch etwas, lass das Feld „Dein Traum“ einfach leer: Dann hilft dir ' . esc_html( $nm ) . ' beim Erinnern und baut aus deinen Antworten den Eintrag. Jede Frage kannst du überspringen.</p>' . $m2 ) : '' ) . mxkt_ueb_block( 'morgen' ) . ( '' !== $mf ? mxkt_sec( '✅', 'Übungen von letzter Nacht', $mf ) : '' ) . '</div></div><button class="mxnm-b">Im Traumtagebuch speichern</button></form></div>';
	$h .= '</div></div>';
	$js = array( 'tk' => array_map( function ( $t ) { return array( 'n' => $t[0], 'u' => $t[1], 's' => array_map( function ( $s ) { return $s[0]; }, $t[2] ), 'p' => array_map( function ( $s ) { return (int) $s[1]; }, $t[2] ) ); }, $tk ), 'bett' => $bett, 'ajax' => admin_url( 'admin-ajax.php' ), 'nonce' => wp_create_nonce( 'mxnn' ), 'nt' => wp_create_nonce( 'mxkt_tiefer' ), 'cf' => mxkt_interview_cfg() );
	$h .= '</div><script>(function(){var D=' . wp_json_encode( $js ) . ',R=document.getElementById("mxnm");if(!R||R.getAttribute("data-i"))return;R.setAttribute("data-i","1");R.classList.remove("mxnm-ohnejs");
function q(s){return R.querySelector(s)}function qa(s){return R.querySelectorAll(s)}function z(n){return(n<10?"0":"")+n}
function teil(p){qa(".mxnm-p").forEach(function(e){e.classList.toggle("on",e.getAttribute("data-p")===p)});qa(".mxnm-nv button").forEach(function(e){e.classList.toggle("on",e.getAttribute("data-p")===p)})}
qa(".mxnm-nv button").forEach(function(b){b.addEventListener("click",function(){teil(b.getAttribute("data-p"))})});R.addEventListener("click",function(e){var g=e.target.closest&&e.target.closest("[data-go]");if(!g)return;var t=q(".mxnm-nv button[data-p="+g.getAttribute("data-go")+"]");if(t){e.preventDefault();t.click();var n=q(".mxnm-md");if(n&&n.scrollIntoView)n.scrollIntoView({block:"start"})}});
var hh=new Date().getHours(),tq="";try{tq=new URLSearchParams(location.search).get("t")||""}catch(e){}if(/^(satz|wecker)$/.test(tq))tq="abend";if(tq==="admin")tq="abend";var ss="";try{ss=sessionStorage.getItem("mxnm_t")||"";sessionStorage.removeItem("mxnm_t")}catch(e){}if(!tq&&ss&&/[?&]m=/.test(location.search))tq=ss;document.addEventListener("submit",function(e){var f=e.target,pn=f.closest&&f.closest(".mxnm-p[data-p=flux],.mxnm-p[data-p=gn]");if(!pn||!window.fetch||!window.DOMParser||f.getAttribute("data-ajax")==="0")return;e.preventDefault();var bt=f.querySelector("button");if(bt)bt.disabled=true;fetch(f.action,{method:"POST",body:new FormData(f),credentials:"same-origin"}).then(function(r){return r.text()}).then(function(t){var d=new DOMParser().parseFromString(t,"text/html"),n=d.querySelector(".mxnm-p[data-p="+pn.getAttribute("data-p")+"]");if(!n)throw 0;pn.innerHTML=n.innerHTML;var m=d.querySelector(".mxnm-gr");if(m){var x=document.createElement("p");x.className="mxnm-gr";x.textContent=m.textContent;pn.insertBefore(x,pn.firstChild);pn.scrollIntoView({block:"start"})}}).catch(function(){var u=new URL(location.href);u.searchParams.set("t",pn.getAttribute("data-p"));location.href=u.toString()})});
qa(".mxnm-pa form").forEach(function(f){f.addEventListener("submit",function(){var o=q(".mxnm-p.on");try{if(o)sessionStorage.setItem("mxnm_t",o.getAttribute("data-p"))}catch(e){}})});
if(tq&&!q(".mxnm-p[data-p="+tq+"]"))tq="";var jp=hh>=17||hh<1?"abend":(hh<5?"nacht":(hh<11?"morgen":"tag"));teil(tq?tq:jp);qa(".mxnm-ns button").forEach(function(e){e.classList.toggle("jetzt",e.getAttribute("data-p")===jp)});
var u=q("#mxnm-uhr"),u2=q("#mxnm-uhr2");(function(){var d=new Date(),v=d.getHours()+":"+z(d.getMinutes());if(u)u.value=v;if(u2)u2.value=v})();
function weck(){var v=q("#mxnm-bett").value.split(":"),m=parseInt(v[0],10)*60+parseInt(v[1],10),o="";[[270,"4:30 Std. · Zyklusende"],[330,"5:30 Std. · Wach-zurück-ins-Bett"],[360,"6:00 Std. · Wach-zurück-ins-Bett"],[450,"7:30 Std. · Traumfenster"]].forEach(function(a){var t=(m+15+a[0])%1440;o+="<div class=mxnm-z><span>"+a[1]+"</span><b>"+z(Math.floor(t/60))+":"+z(t%60)+" Uhr</b></div>"});q("#mxnm-wz").innerHTML=o}
var ic=q("#mxnm-ics");if(ic){ic.addEventListener("click",function(){var v=q("#mxnm-bett").value.split(":"),n=new Date(),b=new Date(n.getFullYear(),n.getMonth(),n.getDate(),parseInt(v[0],10),parseInt(v[1],10),0);if(b.getTime()<n.getTime()-4*3600000)b.setDate(b.getDate()+1);function f(d){return d.getFullYear()+z(d.getMonth()+1)+z(d.getDate())+"T"+z(d.getHours())+z(d.getMinutes())+"00"}var ev=[[285,"Aufwachen: kurz Traum notieren, 15 Min. wach bleiben"],[345,"Zweites Fenster: Technik und wieder einschlafen"],[465,"Morgenfenster: still liegen, Traum festhalten"]],o="BEGIN:VCALENDAR\r\nVERSION:2.0\r\nPRODID:-//Matrixxer//Klartraum//DE\r\n";ev.forEach(function(a,i){var s=new Date(b.getTime()+(15+a[0])*60000),e=new Date(s.getTime()+15*60000);o+="BEGIN:VEVENT\r\nUID:mx-klar-"+f(b)+"-"+i+"@matrixxer\r\nDTSTAMP:"+f(n)+"\r\nDTSTART:"+f(s)+"\r\nDTEND:"+f(e)+"\r\nSUMMARY:"+a[1]+"\r\nBEGIN:VALARM\r\nACTION:AUDIO\r\nTRIGGER:PT0M\r\nEND:VALARM\r\nEND:VEVENT\r\n"});o+="END:VCALENDAR\r\n";var bl=new Blob([o],{type:"text/calendar"}),a=document.createElement("a");a.href=URL.createObjectURL(bl);a.download="klartraum-wecker.ics";document.body.appendChild(a);a.click();setTimeout(function(){URL.revokeObjectURL(a.href);a.remove()},500)})}
var sel=q("#mxnm-bett");if(sel){weck();sel.addEventListener("change",function(){weck();var f=new FormData();f.append("action","mxnn");f.append("o","bett");f.append("v",sel.value);f.append("n",D.nonce);fetch(D.ajax,{method:"POST",body:f,credentials:"same-origin"}).catch(function(){})})}
qa(".mxhz-ton").forEach(function(c){var a=c.querySelector("audio"),b=c.querySelector("button.ton"),mi=parseInt(c.getAttribute("data-min"),10)||5,vo=parseFloat(c.getAttribute("data-vol"))||.4,gp=parseInt(c.getAttribute("data-gap"),10)||0,tm=null,iv=null,an=false;if(!a||!b)return;function pl(){try{a.currentTime=0}catch(e){}var p=a.play();if(p&&p.catch)p.catch(function(){})}function st(){if(tm){clearTimeout(tm);tm=null}if(iv){clearInterval(iv);iv=null}an=false;a.pause();b.textContent=b.getAttribute("data-t")}b.addEventListener("click",function(){if(an||!a.paused){st();return}an=true;a.volume=vo;a.loop=!gp;pl();if(gp)iv=setInterval(pl,gp*1000);b.textContent="⏹ Stopp";tm=setTimeout(st,mi*60000)})});
var lk=q("#mxnm-lk");if(lk){lk.addEventListener("click",function(){var st=q("#mxnm-ls").value,w=1170,h=2532,c=document.createElement("canvas");c.width=w;c.height=h;var x=c.getContext("2d"),g=x.createLinearGradient(0,0,0,h),P={nacht:["#05030f","#1a1140","#d9b95f"],gold:["#120d02","#3a2a08","#f3e2a6"],klar:["#02101a","#0c3550","#9fe3ff"]}[st]||["#05030f","#1a1140","#d9b95f"];g.addColorStop(0,P[0]);g.addColorStop(1,P[1]);x.fillStyle=g;x.fillRect(0,0,w,h);for(var i=0;i<90;i++){x.globalAlpha=Math.random()*.7+.2;x.fillStyle="#fff";x.beginPath();x.arc(Math.random()*w,Math.random()*h*.8,Math.random()*3+.5,0,7);x.fill()}x.globalAlpha=1;x.textAlign="center";x.fillStyle=P[2];x.shadowColor=P[2];x.shadowBlur=40;x.font="700 150px Georgia,serif";x.fillText("Träume ich?",w/2,h*.62);x.shadowBlur=0;x.font="46px Georgia,serif";x.globalAlpha=.8;x.fillText("Hände ansehen. Nase zuhalten. Atmen.",w/2,h*.62+110);var a=document.createElement("a");a.download="traeume-ich-"+st+".png";c.toBlob(function(b){a.href=URL.createObjectURL(b);document.body.appendChild(a);a.click();setTimeout(function(){URL.revokeObjectURL(a.href);a.remove()},500)})})}
var wl=null;var dk=q("#mxnm-dk");if(dk){dk.addEventListener("click",function(){var on=!R.classList.contains("mxnm-dunkel");R.classList.toggle("mxnm-dunkel",on);document.body.classList.toggle("mxnm-nacht",on);dk.textContent=on?"☀️ Nachtmodus aus":"🌑 Nachtmodus";try{if(on&&navigator.wakeLock){navigator.wakeLock.request("screen").then(function(l){wl=l}).catch(function(){})}else if(wl){wl.release();wl=null}}catch(e){}})}
var iv=q("#mxnm-iv");if(iv){var CF=D.cf||{gf:[],sl:[],asp:[]},BASE=[{k:"seq",q:"Gab es noch eine weitere Traumsequenz? Erzähl sie mir, oder tippe auf Nein."},{k:"kl",t:"five",q:"Wie klar ist die Erinnerung?",lo:"verschwommen",hi:"ganz klar"},{k:"gf",t:"sel",q:"Wie hast du dich im Traum gefühlt?",o:CF.gf,ph:"Gefühl auswählen …",fr:"Oder selbst eintragen"},{k:"int",t:"five",q:"Wie stark war das Gefühl?",lo:"kaum",hi:"sehr stark"},{k:"bi",t:"text",q:"Welche Bilder weißt du noch?",ph:"Bilder in deinen Worten"},{k:"sinn",t:"two",q:"Gab es Gerüche oder Geräusche, auch Körperempfindungen?",f:[["duft","Düfte"],["ton","Geräusche"]]},{k:"tz",t:"text",q:"Gab es etwas Seltsames, das nicht zur Wirklichkeit passte? Ein Traumzeichen, ein Wort oder zwei.",ph:"Traumzeichen"},{k:"orte",t:"text",q:"Wo warst du? Orte, mit Komma getrennt.",ph:"Orte"},{k:"pers",t:"text",q:"Wer oder was war bei dir? Menschen, Tiere, Wesen, mit Komma getrennt.",ph:"Personen"},{k:"fig",t:"sel",q:"Wer warst du im Traum?",o:(CF.asp||[]).map(function(x){return [x,x.replace(/ [(]Hauptaspekt[)]$/,"")]}),ph:"Bitte wählen …",nf:1},{k:"sl",t:"sleep",q:"Zum Schluss ein paar Fragen zum Schlaf."}].filter(function(x){return !(x.k==="fig"&&!(CF.asp||[]).length)&&!(x.k==="sl"&&!(CF.sl||[]).length)}),PRE=[{k:"erst",t:"area",q:"Woran erinnerst du dich zuerst? Ein Gefühl, ein Bild, ein Ort, eine Person: schreib einfach, was da ist.",ph:"Was weißt du noch? Auch Fetzen genügen."},{k:"dann",t:"area",q:"Weißt du noch, was davor oder danach war, oder wie es endete?",ph:"Davor, danach, Ende (freiwillig)"}],ST=BASE,ii=0,A={},SQ=[],mehr=false,iq=q("#mxnm-iq"),ia=q("#mxnm-ia"),ib=q("#mxnm-in"),ix=q("#mxnm-ix"),cur=null;
function mk(t,c,x){var e=document.createElement(t);if(c)e.className=c;if(x!=null)e.textContent=x;return e}
function selB(o,ph){var s=document.createElement("select");s.style.cssText="width:100%;font-size:16px;margin:4px 0";var e=mk("option","",ph);e.value="";s.appendChild(e);o.forEach(function(x){var p=mk("option","",x[1]);p.value=x[0];s.appendChild(p)});return s}
function inpB(ph){var i=document.createElement("input");i.type="text";i.maxLength=300;i.placeholder=ph;i.style.cssText="width:100%;box-sizing:border-box;font-size:16px;margin:4px 0";return i}
function ifr(){var s=ST[ii];iq.textContent=(s.k==="seq"&&mehr)?"Noch eine weitere Sequenz? Erzähl sie oder tippe auf Nein.":s.q;ia.innerHTML="";cur=null;ix.textContent="Überspringen";ib.textContent=ii===ST.length-1?"Fertig":"Weiter";
 if(s.k==="seq"){var ta=document.createElement("textarea");ta.rows=3;ta.placeholder="Weitere Sequenz (freiwillig)";ta.style.cssText="width:100%;box-sizing:border-box;font-size:16px";ia.appendChild(ta);cur=function(){return ta.value.trim()};ix.textContent="Nein, das war alles";ib.textContent="Sequenz übernehmen";ta.focus()}
 else if(s.t==="area"){var ta2=document.createElement("textarea");ta2.rows=3;ta2.placeholder=s.ph;ta2.style.cssText="width:100%;box-sizing:border-box;font-size:16px";ia.appendChild(ta2);cur=function(){return ta2.value.trim()};ta2.focus()}
  else if(s.t==="five"){var v=0,w=mk("div");w.style.cssText="display:flex;gap:8px;margin:6px 0";[1,2,3,4,5].forEach(function(n){var b=mk("button","mxnm-b zwei",String(n));b.type="button";b.style.cssText="flex:1;padding:8px 0";b.addEventListener("click",function(){v=n;[].forEach.call(w.children,function(c,k){c.classList.toggle("on",k+1===n);c.style.background=k+1===n?"#d9b95f":"";c.style.color=k+1===n?"#1a1405":""})});w.appendChild(b)});ia.appendChild(w);var l=mk("small","mxk-small",s.lo+" · "+s.hi);ia.appendChild(l);cur=function(){return v||""}}
 else if(s.t==="sel"){var se=selB(s.o,s.ph);ia.appendChild(se);var fi=null;if(s.fr){fi=inpB(s.fr);ia.appendChild(fi)}cur=function(){return{v:se.value,f:fi?fi.value.trim():""}}}
 else if(s.t==="text"){var i1=inpB(s.ph);ia.appendChild(i1);i1.focus();cur=function(){return i1.value.trim()}}
 else if(s.t==="two"){var ii2=s.f.map(function(f){var x=inpB(f[1]);ia.appendChild(x);return [f[0],x]});cur=function(){var o={};ii2.forEach(function(p){o[p[0]]=p[1].value.trim()});return o}}
 else if(s.t==="sleep"){var ss=CF.sl.map(function(f){var l=mk("small","mxk-small",f[1]);ia.appendChild(l);var x=selB(f[2],"Keine Angabe");ia.appendChild(x);return [f[0],x]});cur=function(){var o={};ss.forEach(function(p){o[p[0]]=p[1].value});return o}}
 q("#mxnm-ip").textContent=(ii+1)+" von "+ST.length}
function hid(n,v){var i=document.createElement("input");i.type="hidden";i.name=n;i.value=v;q("#mxnm-hx").appendChild(i)}
function ifin(){var hx=q("#mxnm-hx");hx.innerHTML="";var sq=q("#mxnm-sq");if(sq)sq.innerHTML="";var ti=q("#mxnm-ti"),t=q("#mxnm-t");
 if(t&&!t.value.trim()){var tp=[];if(A.erst)tp.push(A.erst);if(A.dann)tp.push(A.dann);if(!tp.length){if(A.bi)tp.push("Bilder: "+A.bi);if(A.orte)tp.push("Orte: "+A.orte);if(A.pers)tp.push("Personen: "+A.pers)}if(tp.length)t.value=tp.join("\n\n")}
  hid("tgda","1");if(A.kl)hid("tg_kl",A.kl);if(A.int)hid("tg_int",A.int);if(A.gf){if(A.gf.v)hid("tg_gf",A.gf.v);if(A.gf.f)hid("tg_gff",A.gf.f)}if(A.bi)hid("tg_bi",A.bi);if(A.sinn){hid("tg_duft",A.sinn.duft||"");hid("tg_ton",A.sinn.ton||"")}if(A.tz)hid("tg_tz",A.tz);if(A.orte)hid("tg_orte",A.orte);if(A.pers)hid("tg_pers",A.pers);if(A.fig&&A.fig.v)hid("tg_fig",A.fig.v);if(A.sl){for(var k in A.sl){if(A.sl[k])hid("tg_sl["+k+"]",A.sl[k])}}
 if(sq){SQ.forEach(function(x,n){var l=mk("label","mxnm-k","Sequenz "+(n+2));l.style.display="block";l.style.marginTop="10px";var ta=document.createElement("textarea");ta.name="seqx[]";ta.value=x;sq.appendChild(l);sq.appendChild(ta)})}
 iv.classList.remove("auf");q("#mxnm-ig").style.display="";q("#mxnm-ik").style.display="block";var tf=q("#mxnm-tf");if(tf)tf.style.display="block";
 if(ti&&!ti.value.trim()&&t&&t.value.trim().length>2&&D.cf&&D.cf.nt){var all=[t.value].concat(SQ).join(" ");var f=new FormData();f.append("action","mxkt_titel");f.append("_ajax_nonce",D.cf.nt);f.append("t",all);fetch(D.ajax,{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){if(j&&j.success&&!ti.value.trim())ti.value=j.data}).catch(function(){})}}
function weiter(skip){var s=ST[ii];if(!skip&&cur){var v=cur();if(s.k==="seq"){if(v){SQ.push(v);mehr=true;ifr();return}}else if(s.t==="sel"&&!s.nf){if(v.v||v.f)A[s.k]=v}else if(s.t==="sel"){if(v.v)A[s.k]=v}else if(v)A[s.k]=v}
 if(s.k==="seq"&&skip)mehr=false;if(ii>=ST.length-1){ifin()}else{ii++;mehr=false;ifr()}}
q("#mxnm-ig").addEventListener("click",function(){var te=q("#mxnm-t");ST=(te&&te.value.trim().length<3?PRE.concat(BASE):BASE);ii=0;A={};SQ=[];mehr=false;iv.classList.add("auf");q("#mxnm-ig").style.display="none";q("#mxnm-ik").style.display="none";var tf=q("#mxnm-tf");if(tf)tf.style.display="none";ifr()});
ib.addEventListener("click",function(){weiter(false)});ix.addEventListener("click",function(){weiter(true)})}
var itb=q("#mxnm-itb");if(itb){var itq=q("#mxnm-itq"),itx=q("#mxnm-itx"),ita=q("#mxnm-ita"),its=q("#mxnm-its"),itn=0;itb.addEventListener("click",function(){var t=q("#mxnm-t");if(!t||t.value.trim().length<5){itb.textContent="Schreib erst ein paar Worte zum Traum oder nutze die Fragen oben.";return}itb.disabled=true;itb.textContent="… einen Moment";var f=new FormData();f.append("action","mxkt_tiefer");f.append("_ajax_nonce",D.nt);f.append("t",t.value);fetch(D.ajax,{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){itb.disabled=false;itb.textContent="🔍 Nachfragen";if(j&&j.success){itq.textContent=j.data;itx.style.display="block";ita.value="";ita.focus()}else{itb.textContent=(j&&j.data)||"Das hat gerade nicht geklappt."}}).catch(function(){itb.disabled=false;itb.textContent="Das hat gerade nicht geklappt."})});its.addEventListener("click",function(){var t=q("#mxnm-t"),a=ita.value.trim();if(a&&t){t.value=t.value+"\n\nNachgefragt: "+itq.textContent+"\n"+a}itx.style.display="none";itb.textContent="🔍 Noch eine Nachfrage"})}
var key="";function pg(){var all=qa("#mxnm-s li"),ok=qa("#mxnm-s li.ok").length;q("#mxnm-pg").textContent=key?ok+" von "+all.length+" Schritten":"";q("#mxnm-ok").style.display=key&&all.length&&ok===all.length?"block":"none"}
function zeig(){var ol=q("#mxnm-s");ol.innerHTML="";qa(".mxnm-tk button").forEach(function(e){e.classList.toggle("on",e.getAttribute("data-t")===key)});if(!key||!D.tk[key]){q("#mxnm-tt").textContent="Wähle oben eine Technik, dann siehst du hier ihre Schritte.";pg();return}var t=D.tk[key];stopp();q("#mxnm-tt").textContent=t.n+" · "+t.u;t.s.forEach(function(x,n){var li=document.createElement("li");var sp=document.createElement("span");sp.textContent=n+1;li.appendChild(sp);li.appendChild(document.createTextNode(x));li.addEventListener("click",function(){li.classList.toggle("ok");pg()});ol.appendChild(li)});pg()}
var ts=q("#mxnm-tsel"),sy=window.speechSynthesis,sv=null,sa=false;function stopp(){sa=false;if(sv){clearTimeout(sv);sv=null}try{if(sy)sy.cancel()}catch(e){}var b=q("#mxnm-vl");if(b)b.textContent="🔊 Vorlesen"}
if(ts){ts.addEventListener("change",function(){key=ts.value;zeig()});for(var oi=0;oi<ts.options.length;oi++){if(ts.options[oi].text.indexOf("★")===0){ts.selectedIndex=oi;key=ts.value;break}}}
var vl=q("#mxnm-vl");if(vl&&sy){vl.style.display="block";vl.addEventListener("click",function(){if(sa){stopp();return}var t=D.tk[key];if(!t){return}sa=true;vl.textContent="⏹ Stopp";var i=0;function nx(){if(!sa)return;if(i>=t.s.length){stopp();return}var u=new SpeechSynthesisUtterance(t.s[i]);u.lang="de-DE";u.rate=0.82;u.volume=0.7;var p=t.p[i]||4;i++;var li=qa("#mxnm-s li")[i-1];qa("#mxnm-s li").forEach(function(e){e.classList.remove("jetzt")});if(li)li.classList.add("jetzt");u.onend=function(){sv=setTimeout(nx,p*1000)};u.onerror=function(){sv=setTimeout(nx,1000)};sy.speak(u)}nx()})}
zeig();
function timer(el,sek,fertig,bs,br){var c=sek,iv=null,box=q(el),bt=q(bs),bn=q(br);function show(){box.textContent=z(Math.floor(c/60))+":"+z(c%60)}function stop(){if(iv){clearInterval(iv);iv=null}}function tick(){c--;if(c<=0){c=0;stop();box.textContent=fertig;bt.textContent="▶ Start";try{if(navigator.vibrate)navigator.vibrate([200,100,200])}catch(e){}return}show()}
bt.addEventListener("click",function(){if(iv){stop();bt.textContent="▶ Weiter";return}if(c<=0)c=sek;show();iv=setInterval(tick,1000);bt.textContent="⏸ Pause"});
bn.addEventListener("click",function(){stop();c=sek;show();bt.textContent="▶ Start"});show()}
if(q("#mxnm-wt"))timer("#mxnm-cd",900,"Jetzt wieder einschlafen","#mxnm-wt","#mxnm-wr");if(q("#mxnm-st"))timer("#mxnm-cd2",60,"Jetzt aufschreiben","#mxnm-st","#mxnm-sr");
var SR=window.SpeechRecognition||window.webkitSpeechRecognition,mic=q("#mxnm-mic");if(SR&&mic){mic.style.display="block";var rec=null,an=false;mic.addEventListener("click",function(){if(an&&rec){rec.stop();return}rec=new SR();rec.lang="de-DE";rec.continuous=true;rec.interimResults=false;rec.onresult=function(e){var s="";for(var k=e.resultIndex;k<e.results.length;k++){if(e.results[k].isFinal)s+=e.results[k][0].transcript+" "}var ta=q("#mxnm-t");ta.value=(ta.value?ta.value+" ":"")+s.trim()};rec.onend=function(){an=false;mic.textContent="🎙 Sprechen"};try{rec.start();an=true;mic.textContent="⏹ Aufnahme beenden"}catch(x){}})}})();</script>';
	return $h;
}

// ---------------------------------------------------------------------------
// Dranbleiben (seit 1.619.0): Serie, Wochenkurve, Ein-Minuten-Version nach einer Pause, Morgen-Erinnerung per E-Mail
// ---------------------------------------------------------------------------
function mxkt_aktive_tage() {
	$d = array();
	foreach ( mxkt_log() as $t => $x ) { if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $t ) ) { continue; } foreach ( (array) $x as $e ) { if ( ! is_array( $e ) || 'nein' !== ( $e['g'] ?? '' ) ) { $d[ $t ] = 1; break; } } } // seit 1.1000.0: „Nicht heute“ allein zählt nicht
	foreach ( mxkt_traeume( 200 ) as $t => $x ) { $d[ $t ] = 1; }
	foreach ( (array) ( mxkt_prog()['mini'] ?? array() ) as $t ) { $d[ $t ] = 1; }
	return $d;
}
// Serie: Tage in Folge mit etwas Erledigtem (Check-in, Traumtagebuch oder die Ein-Minuten-Version). Heute noch offen? Dann zählt es ab gestern.
function mxkt_serie() {
	$d = mxkt_aktive_tage(); $heute = current_time( 'Y-m-d' ); $s = 0; $t = $heute;
	if ( ! isset( $d[ $t ] ) ) { $t = wp_date( 'Y-m-d', strtotime( $t . ' 12:00' ) - DAY_IN_SECONDS ); }
	while ( isset( $d[ $t ] ) ) { $s++; $t = wp_date( 'Y-m-d', strtotime( $t . ' 12:00' ) - DAY_IN_SECONDS ); }
	$best = 0; $lauf = 0; $ks = array_keys( $d ); sort( $ks ); $vor = '';
	foreach ( $ks as $k ) { $lauf = ( '' !== $vor && wp_date( 'Y-m-d', strtotime( $vor . ' 12:00' ) + DAY_IN_SECONDS ) === $k ) ? $lauf + 1 : 1; $best = max( $best, $lauf ); $vor = $k; }
	$letzter = $ks ? end( $ks ) : ''; $ohne = '' === $letzter ? 0 : (int) floor( ( strtotime( $heute . ' 12:00' ) - strtotime( $letzter . ' 12:00' ) ) / DAY_IN_SECONDS );
	return array( 'serie' => $s, 'best' => max( $best, $s ), 'ohne' => $ohne, 'heute' => isset( $d[ $heute ] ), 'hat' => (bool) $d );
}
// Letzte 8 Wochen (je 7 Tage rückwärts ab heute): Tage mit erinnertem Traum und Klarträume
function mxkt_kurve() {
	$tr = mxkt_traeume( 70 ); $heute = strtotime( current_time( 'Y-m-d' ) . ' 12:00' ); $o = array();
	for ( $w = 7; $w >= 0; $w-- ) {
		$e = 0; $k = 0; $pz = 0;
		for ( $i = 0; $i < 7; $i++ ) { $t = wp_date( 'Y-m-d', $heute - ( $w * 7 + $i ) * DAY_IN_SECONDS ); if ( isset( $tr[ $t ] ) ) { if ( 'nichts' !== $tr[ $t ]['art'] ) { $e++; } if ( 'klar' === $tr[ $t ]['art'] ) { $k++; } if ( 'praeluzid' === $tr[ $t ]['art'] ) { $pz++; } } }
		$o[] = array( 'e' => $e, 'k' => $k, 'p' => $pz, 'von' => wp_date( 'j.n.', $heute - ( $w * 7 + 6 ) * DAY_IN_SECONDS ) );
	}
	return $o;
}
add_action( 'admin_post_mxkt_mini', function () {
	mxkt_post_ok(); $p = mxkt_prog(); $t = current_time( 'Y-m-d' ); $m = (array) ( $p['mini'] ?? array() ); if ( ! in_array( $t, $m, true ) ) { $m[] = $t; } $p['mini'] = array_slice( $m, -120 ); mxkt_prog_save( $p );
	mxkt_zurueck( array( 'v' => 'heute', 't' => 'tag', 'm' => 'mini' ) );
} );
// Morgen-Erinnerung per E-Mail zur gewählten Stunde (Ortszeit der Person), nur wenn noch nichts erledigt ist
add_action( 'init', function () { if ( ! wp_next_scheduled( 'mxkt_cron' ) ) { wp_schedule_event( time() + 420, 'hourly', 'mxkt_cron' ); } } );
add_action( 'mxkt_cron', function () {
	$ids = get_users( array( 'meta_key' => 'mxkl_mail_h', 'meta_compare' => 'EXISTS', 'fields' => 'ID', 'number' => 500 ) );
	foreach ( $ids as $uid ) {
		$uid = (int) $uid; $h = (int) get_user_meta( $uid, 'mxkl_mail_h', true ); if ( $h < 4 || $h > 11 ) { continue; }
		$z = (string) get_user_meta( $uid, 'mx_tz', true ); try { $tz = new DateTimeZone( function_exists( 'mxzt_ok' ) && mxzt_ok( $z ) ? $z : wp_timezone_string() ); } catch ( Exception $e ) { $tz = wp_timezone(); }
		$jetzt = new DateTime( 'now', $tz ); $heute = $jetzt->format( 'Y-m-d' ); if ( (int) $jetzt->format( 'G' ) < $h || (int) $jetzt->format( 'G' ) > $h + 2 ) { continue; }
		if ( get_user_meta( $uid, 'mxkl_mail_tag', true ) === $heute ) { continue; }
		update_user_meta( $uid, 'mxkl_mail_tag', $heute ); $u = get_userdata( $uid ); if ( ! $u ) { continue; }
		wp_mail( $u->user_email, 'Bleib kurz still: Was war gerade?', 'Guten Morgen ' . ( function_exists( 'mxco_name' ) ? mxco_name( $uid ) : '' ) . ",\n\nbevor du aufstehst: 60 Sekunden still liegen, Augen zu, und fragen „Was war gerade?“. Dann halte den Traum fest, auch Fetzen zählen.\n\nHier geht es direkt zum Nacht-Modus:\n" . mxkt_url( array( 'v' => 'heute', 't' => 'morgen' ) ) . "\n\nDu kannst diese Mail im Nacht-Modus unter „Abend“ jederzeit ausschalten." );
	}
} );
// Seit 1.982.0: Abenderinnerung per E-Mail (freiwillig, nach der Zeitzone des Geräts wie die Morgenmail)
add_action( 'mxkt_cron', function () {
	$ids = get_users( array( 'meta_key' => 'mxkl_mail_ab', 'meta_compare' => 'EXISTS', 'fields' => 'ID', 'number' => 500 ) );
	foreach ( $ids as $uid ) {
		$uid = (int) $uid; $h = (int) get_user_meta( $uid, 'mxkl_mail_ab', true ); if ( $h < 18 || $h > 23 ) { continue; }
		$z = (string) get_user_meta( $uid, 'mx_tz', true ); try { $tz = new DateTimeZone( function_exists( 'mxzt_ok' ) && mxzt_ok( $z ) ? $z : wp_timezone_string() ); } catch ( Exception $e ) { $tz = wp_timezone(); }
		$jetzt = new DateTime( 'now', $tz ); $heute = $jetzt->format( 'Y-m-d' ); $g = (int) $jetzt->format( 'G' ); if ( $g < $h || $g > $h + 2 ) { continue; }
		if ( get_user_meta( $uid, 'mxkl_mail_abtag', true ) === $heute ) { continue; }
		update_user_meta( $uid, 'mxkl_mail_abtag', $heute ); $u = get_userdata( $uid ); if ( ! $u ) { continue; }
		wp_mail( $u->user_email, 'Gleich ist Traumzeit', 'Guten Abend ' . ( function_exists( 'mxco_name' ) ? mxco_name( $uid ) : '' ) . ",\n\nstimm dich auf deine Nacht ein: Leg dein Traumtagebuch bereit, sag deinen Satz langsam und mit Gewissheit und nimm dir vor, dich morgen früh an deine Träume zu erinnern.\n\nWas heute Abend dran ist, steht in deinem Übungsplan:\n" . mxkt_url( array( 'v' => 'heute' ) ) . "\n\nDu kannst diese Mail im Training bei den Werkzeugen unter „Abend“ jederzeit ausschalten." );
	}
} );
add_action( 'admin_post_mxkt_mail_ab', function () {
	mxkt_post_ok(); $h = (int) ( $_POST['h'] ?? 0 ); if ( $h >= 18 && $h <= 23 ) { update_user_meta( get_current_user_id(), 'mxkl_mail_ab', $h ); } else { delete_user_meta( get_current_user_id(), 'mxkl_mail_ab' ); }
	mxkt_zurueck( array( 'v' => 'heute', 't' => 'abend', 'm' => 'mailok' ) );
} );
add_action( 'admin_post_mxkt_mail_h', function () {
	mxkt_post_ok(); $h = (int) ( $_POST['h'] ?? 0 ); if ( $h >= 4 && $h <= 11 ) { update_user_meta( get_current_user_id(), 'mxkl_mail_h', $h ); } else { delete_user_meta( get_current_user_id(), 'mxkl_mail_h' ); }
	mxkt_zurueck( array( 'v' => 'heute', 'm' => 'mailok' ) );
} );

// ---------------------------------------------------------------------------
// Einschlafreisen (Audio), Klartraum-Nacht und FLUX-Nacht (seit 1.620.0)
// ---------------------------------------------------------------------------
function mxkt_audio_liste() { $a = get_option( 'mxkt_audio', array() ); return is_array( $a ) ? $a : array(); }
function mxkt_audio_arten() { return array( 'frei' => 'Einschlafreise (allgemein)', 'mild' => 'MILD', 'ssild' => 'SSILD', 'wild' => 'WILD', 'flux' => 'FLUX-Nacht' ); }
function mxkt_audio_html( $arten = array(), $titel = '🎧 Einschlafreisen' ) {
	$l = array(); foreach ( mxkt_audio_liste() as $i => $x ) { if ( ! $arten || in_array( $x['k'], $arten, true ) ) { $l[ $i ] = $x; } }
	$adm = current_user_can( 'manage_options' ); if ( ! $l ) { return ''; }
	$h = '<p class="mxnm-k" style="margin-top:14px">' . esc_html( $titel ) . '</p>';
	foreach ( $l as $i => $x ) { $h .= '<div style="margin:8px 0"><b style="font-size:18px;color:#f6e6b4">' . esc_html( $x['t'] ) . '</b> <span class="mxnm-k">' . esc_html( mxkt_audio_arten()[ $x['k'] ] ?? '' ) . '</span><audio controls preload="none" style="width:100%;margin-top:6px" src="' . esc_url( $x['u'] ) . '"></audio></div>'; }
	return $h;
}

// Klartraum-Nacht: gemeinsam, jeden Freitag auf Samstag
function mxkt_gemeinsam_tag() { $h = current_time( 'Y-m-d' ); $w = (int) wp_date( 'w', strtotime( $h . ' 12:00' ) ); $plus = ( 5 - $w + 7 ) % 7; return wp_date( 'Y-m-d', strtotime( $h . ' 12:00' ) + $plus * DAY_IN_SECONDS ); }
function mxkt_gemeinsam_mit( $uid, $tag ) { $a = get_user_meta( $uid, 'mxkl_gnacht', true ); return is_array( $a ) && in_array( $tag, $a, true ); }
add_action( 'admin_post_mxkt_gnacht', function () {
	mxkt_post_ok(); $fehler = '';
	try {
	$uid = get_current_user_id(); $tag = mxkt_gemeinsam_tag(); $a = get_user_meta( $uid, 'mxkl_gnacht', true ); $a = is_array( $a ) ? $a : array(); $z = get_option( 'mxkt_gnacht_z', array() ); $z = is_array( $z ) ? $z : array();
	if ( in_array( $tag, $a, true ) ) { $a = array_values( array_diff( $a, array( $tag ) ) ); $z[ $tag ] = max( 0, (int) ( $z[ $tag ] ?? 0 ) - 1 ); } else { $a[] = $tag; $z[ $tag ] = (int) ( $z[ $tag ] ?? 0 ) + 1; }
	update_user_meta( $uid, 'mxkl_gnacht', array_slice( $a, -20 ) ); krsort( $z ); update_option( 'mxkt_gnacht_z', array_slice( $z, 0, 12, true ), false );

	} catch ( Throwable $ex ) { $fehler = $ex->getMessage() . ' (' . basename( $ex->getFile() ) . ':' . $ex->getLine() . ')'; }
	mxkt_zurueck( array( 'v' => 'heute', 'm' => '' === $fehler ? 'gnok' : 'gnfehler', 't' => 'gn' ) + ( '' !== $fehler && current_user_can( 'manage_options' ) ? array( 'fe' => rawurlencode( mb_substr( $fehler, 0, 200 ) ) ) : array() ) );
} );
function mxkt_gemeinsam_html() {
	$uid = get_current_user_id(); $tag = mxkt_gemeinsam_tag(); $mit = mxkt_gemeinsam_mit( $uid, $tag ); $z = (int) ( get_option( 'mxkt_gnacht_z', array() )[ $tag ] ?? 0 );
	$mond = function_exists( 'mxtr_mond' ) ? mxtr_mond( wp_date( 'Y-m-d', strtotime( $tag . ' 12:00' ) + DAY_IN_SECONDS ) ) : '';
	$h = '<div class="mxnm-kt"><b>🌌 Gemeinsame Klartraum-Nacht: ' . esc_html( wp_date( 'j.n.', strtotime( $tag . ' 12:00' ) ) ) . ' auf ' . esc_html( wp_date( 'j.n.', strtotime( $tag . ' 12:00' ) + DAY_IN_SECONDS ) ) . '</b>'
		. '<span class="mxnm-k">Jeden Freitag auf Samstag: Alle, die dabei sind, üben in derselben Nacht, am besten mit Wach-zurück-ins-Bett am freien Morgen.' . ( '' !== $mond ? ' Mond: ' . esc_html( $mond ) . '.' : '' ) . ( $z >= 3 ? ' ' . (int) $z . ' Träumende sind dabei.' : '' ) . '</span>'
		. mxkt_form( 'mxkt_gnacht', array(), $mit ? '✓ Ich bin dabei (nochmal tippen: abmelden)' : 'Ich bin dabei', 'mxnm-b' . ( $mit ? ' zwei' : '' ) );
	$h .= mxkt_zsym_html( $tag );
	if ( function_exists( 'mxco_url' ) ) { $h .= '<a class="mxnm-k" style="display:block;margin-top:8px" href="' . esc_url( mxco_url( array( 'ansicht' => 'austausch' ) ) ) . '">💬 Danach im Austausch erzählen, wie es war ›</a>'; }
	return $h . '</div>';
}

// FLUX-Nacht: einmal pro Woche, Wochentag und Einladungstext stellt Nicki im Admin-Bereich ein
function mxkt_flux_cfg() { $c = get_option( 'mxkt_flux', array() ); $c = is_array( $c ) ? $c : array(); return $c + array( 'an' => 0, 'tag' => 3, 'text' => "In dieser Nacht lädst du FLUX ein, dich auf dem Weg in den Klartraum zu begleiten. FLUX ist der Seelenkomplex aus der achten Dimension, der reinen Informationsebene. Setz vor dem Einschlafen die klare Absicht: „FLUX, ich lade dich ein, mir zu helfen, in meinem Traum wach zu werden.“ Sei offen für Traumsymbole, Bilder, Gefühle und Energie. Es gibt nichts zu erzwingen." ); }
function mxkt_flux_liste() { $a = get_user_meta( get_current_user_id(), 'mxkl_flux', true ); return is_array( $a ) ? $a : array(); }
// Woche (Montag bis Sonntag) und die in dieser Woche schon gewählte FLUX-Nacht (leer = noch frei)
function mxkt_flux_woche() {
	$h = current_time( 'Y-m-d' ); $n = (int) wp_date( 'N', strtotime( $h . ' 12:00' ) );
	$mo = wp_date( 'Y-m-d', strtotime( $h . ' 12:00' ) - ( $n - 1 ) * DAY_IN_SECONDS ); $so = wp_date( 'Y-m-d', strtotime( $mo . ' 12:00' ) + 6 * DAY_IN_SECONDS ); $gew = '';
	foreach ( mxkt_flux_liste() as $d ) { if ( $d >= $mo && $d <= $so ) { $gew = $d; } }
	return array( $mo, $so, $gew );
}
function mxkt_flux_tagname( $d ) { $w = array( 'Sonntag', 'Montag', 'Dienstag', 'Mittwoch', 'Donnerstag', 'Freitag', 'Samstag' ); return $w[ (int) wp_date( 'w', strtotime( $d . ' 12:00' ) ) ] . ', ' . wp_date( 'j.n.', strtotime( $d . ' 12:00' ) ); }
add_action( 'admin_post_mxkt_flux', function () {
	mxkt_post_ok(); list( , $so, $gew ) = mxkt_flux_woche(); $t = sanitize_text_field( wp_unslash( $_POST['tag'] ?? '' ) ); $heute = current_time( 'Y-m-d' );
	if ( '' === $gew && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $t ) && $t >= $heute && $t <= $so ) { $a = mxkt_flux_liste(); $a[] = $t; update_user_meta( get_current_user_id(), 'mxkl_flux', array_slice( $a, -20 ) ); }
	mxkt_zurueck( array( 'v' => 'heute', 'm' => 'fluxok', 't' => 'flux' ) );
} );
add_action( 'admin_post_mxkt_flux_aus', function () {
	mxkt_post_ok(); list( , , $gew ) = mxkt_flux_woche();
	if ( '' !== $gew && $gew > current_time( 'Y-m-d' ) ) { update_user_meta( get_current_user_id(), 'mxkl_flux', array_values( array_diff( mxkt_flux_liste(), array( $gew ) ) ) ); }
	mxkt_zurueck( array( 'v' => 'heute', 'm' => 'fluxok', 't' => 'flux' ) );
} );
// Seit 1.630.0 immer verfügbar: einmal pro Woche suchst du dir eine Nacht aus, danach ist die Woche gesperrt
function mxkt_flux_html() {
	$c = mxkt_flux_cfg(); list( , $so, $gew ) = mxkt_flux_woche(); $heute = current_time( 'Y-m-d' );
	$h = '<h3>🔮 FLUX-Nacht</h3><p class="mxnm-k">Einmal pro Woche: Du suchst dir eine Nacht aus, in der du FLUX einlädst.</p><p class="mxnm-k" style="white-space:pre-line">' . esc_html( $c['text'] ) . '</p>' . mxkt_audio_html( array( 'flux' ), '🎧 Zum Einschlafen' );
	if ( '' !== $gew ) {
		$wn = $gew === $heute ? 'heute Nacht' : 'in der Nacht auf ' . mxkt_flux_tagname( $gew );
		$h .= '<div class="mxnm-kt" style="text-align:center;padding:18px 14px"><div style="font-size:42px;line-height:1">🔮✨</div><b style="display:block;font-size:19px;margin:8px 0 6px">' . ( $gew === $heute ? 'Heute Nacht kommt FLUX' : 'FLUX kommt ' . esc_html( $wn ) ) . '</b><span class="mxnm-k" style="display:block">Er begleitet dich auf dem Weg in den Klartraum und hilft dir, dich an deine Träume zu erinnern. Sag vor dem Einschlafen: „FLUX, ich lade dich ein.“ Schreib morgens gleich auf, was du spürst, auch Symbole, Bilder und Gefühle. Luna weiß Bescheid.</span><span class="mxnm-k" style="display:block;margin-top:8px">Nächste Woche kannst du wieder eine Nacht wählen.</span></div>' . ( $gew > $heute ? mxkt_form( 'mxkt_flux_aus', array(), 'Anderen Tag wählen', 'mxnm-b zwei' ) : '' );
		return $h;
	}
	$o = ''; for ( $t = $heute; $t <= $so; $t = wp_date( 'Y-m-d', strtotime( $t . ' 12:00' ) + DAY_IN_SECONDS ) ) { $o .= '<option value="' . esc_attr( $t ) . '">' . esc_html( ( $t === $heute ? 'Heute Nacht · ' : '' ) . mxkt_flux_tagname( $t ) ) . '</option>'; }
	return $h . '<div class="mxnm-kt"><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxkt_flux">' . wp_nonce_field( 'mxkt', '_wpnonce', true, false ) . '<label for="mxnm-fxt" class="mxnm-k">Welche Nacht möchtest du FLUX einladen?</label><select id="mxnm-fxt" name="tag">' . $o . '</select><button class="mxnm-b">🔮 Diese Nacht wählen</button></form><span class="mxnm-k">Diese Woche noch frei. Nach der Wahl ist die Woche gesperrt.</span></div>';
}
function mxkt_flux_gestern() { $l = mxkt_flux_liste(); $h = current_time( 'Y-m-d' ); return in_array( $h, $l, true ) || in_array( wp_date( 'Y-m-d', strtotime( $h . ' 12:00' ) - DAY_IN_SECONDS ), $l, true ); }


// ---------------------------------------------------------------------------
// Heute (seit 1.645.0): ein Tageslauf statt „Heute üben“ und „Nacht“: Tagsüber, Abend, Nachts wach, Morgen.
// Kernpfad und Zusatzübungen stehen jetzt im Lehrplan. Alle alten Adressen (v=uebungen, v=nacht) führen hierher.
// ---------------------------------------------------------------------------
function mxkt_tagesart() { return array( 'check', 'trigger', 'achtsam', 'probe' ); }
function mxkt_morgenart() { return array( 'erinnerung', 'technik', 'halten' ); }
function mxkt_heute_url( $t = '', $a = array() ) { return mxkt_url( array_merge( array( 'v' => 'heute' ), '' !== $t ? array( 't' => $t ) : array(), $a ) ); }

// Felder eines Check-ins aus einer Eingabe lesen (ohne leere Auswahl-Listen)
function mxkt_felder_lesen( $art, $q ) {
	$x = array();
	foreach ( mxkt_felder( $art ) as $k => $f ) {
		$v = $q[ $k ] ?? '';
		if ( 'multi' === $f[0] ) { $m = array_values( array_intersect( array_map( 'sanitize_key', (array) $v ), array_keys( $f[2] ) ) ); if ( $m ) { $x[ $k ] = $m; } continue; }
		if ( is_array( $v ) || '' === (string) $v ) { continue; }
		if ( 'wahl' === $f[0] ) { $v = sanitize_key( $v ); if ( isset( $f[2][ $v ] ) ) { $x[ $k ] = $v; } }
		elseif ( 'zahl' === $f[0] ) { $x[ $k ] = max( 0, min( 300, (int) $v ) ); }
		else { $n = (int) $v; $lo = 'skala0' === $f[0] ? 0 : 1; if ( $n >= $lo && $n <= 5 ) { $x[ $k ] = $n; } }
	}
	return $x;
}
// Ein Feld als Auswahl (Dropdown) oder Haken-Chips
function mxkt_feld_zeile( $k, $f, $wert, $name ) {
	$teile = explode( ' (', $f[1], 2 ); $lab = $teile[0]; $hint = isset( $teile[1] ) ? rtrim( $teile[1], ')' ) : '';
	$id = 'mxhz-' . sanitize_key( str_replace( array( '[', ']' ), '-', $name ) );
	$o = '<div class="mxhz-f"><label class="mxhz-l" for="' . esc_attr( $id ) . '">' . esc_html( $lab ) . ( $hint ? '<small>' . esc_html( $hint ) . '</small>' : '' ) . '</label>';
	if ( 'multi' === $f[0] ) {
		$o .= '<div class="mxhz-ch">';
		foreach ( $f[2] as $ok => $ol ) { $o .= '<label><input type="checkbox" name="' . esc_attr( $name ) . '[]" value="' . esc_attr( $ok ) . '"' . ( in_array( $ok, (array) $wert, true ) ? ' checked' : '' ) . '><span>' . esc_html( $ol ) . '</span></label>'; }
		return $o . '</div></div>';
	}
	if ( 'zahl' === $f[0] ) { return $o . '<input type="number" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" min="0" max="300" inputmode="numeric" value="' . esc_attr( (string) ( $wert ?? '' ) ) . '"></div>'; }
	$o .= '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '"><option value="">Bitte wählen …</option>';
	if ( 'skala' === $f[0] || 'skala0' === $f[0] ) { for ( $q = ( 'skala0' === $f[0] ? 0 : 1 ); $q <= 5; $q++ ) { $o .= '<option value="' . $q . '"' . ( isset( $wert ) && '' !== $wert && (int) $wert === $q ? ' selected' : '' ) . '>' . $q . '</option>'; } }
	else { foreach ( $f[2] as $ok => $ol ) { $o .= '<option value="' . esc_attr( $ok ) . '"' . ( ( $wert ?? '' ) === $ok ? ' selected' : '' ) . '>' . esc_html( $ol ) . '</option>'; } }
	return $o . '</select></div>';
}

// Tagesabschluss: ein Tipp pro Übung (geschafft, teilweise, nicht heute)
add_action( 'admin_post_mxkt_tag_ab', function () {
	mxkt_post_ok(); $id = sanitize_key( $_POST['id'] ?? '' ); $w = sanitize_key( $_POST['w'] ?? '' ); $a = mxkt_aktive();
	if ( isset( $a[ $id ] ) && in_array( $w, array( 'ja', 'teil', 'nein' ), true ) ) {
		$d = current_time( 'Y-m-d' ); $l = mxkt_log(); $alt = (array) ( $l[ $d ][ $id ] ?? array() );
		if ( 'nein' === $w ) {
			$rest = array_diff_key( $alt, array( 'g' => 1, 'n' => 1 ) );
			if ( $rest ) { $l[ $d ][ $id ] = array_merge( $alt, array( 'g' => 'nein' ) ); } else { unset( $l[ $d ][ $id ] ); if ( isset( $l[ $d ] ) && ! $l[ $d ] ) { unset( $l[ $d ] ); } }
		} else {
			$l[ $d ][ $id ] = array_merge( $alt, array( 'g' => $w ) );
			$p = mxkt_prog(); if ( empty( $p['start'][ $id ] ) ) { $p['start'][ $id ] = $d; mxkt_prog_save( $p ); }
		}
		mxkt_log_save( $l );
	}
	$zt = sanitize_key( $_POST['t'] ?? '' ); mxkt_zurueck( array( 'v' => 'heute', 't' => in_array( $zt, array( 'tag', 'abend' ), true ) ? $zt : 'tag', 'm' => 'tagok' ) );
} );

// Serien-Karte (hell, passend zu den Heute-Flächen)
function mxkt_serie_karte() {
	$s = mxkt_serie(); if ( ! $s['hat'] ) { return ''; }
	$k = mxkt_kurve(); $mx = 1; $kl = 0; foreach ( $k as $x ) { $mx = max( $mx, $x['e'] ); $kl += $x['k']; }
	$b = ''; foreach ( $k as $x ) { $b .= '<i style="height:' . max( 4, (int) round( 38 * $x['e'] / $mx ) ) . 'px" title="' . esc_attr( 'Woche ab ' . $x['von'] . ': ' . $x['e'] . ' von 7 Tagen erinnert, ' . $x['k'] . ' Klartraum' ) . '"></i>'; }
	$h = '<div class="mxhz-se"><div class="mxhz-sk"><span aria-hidden="true">🔥</span><div><b>' . (int) $s['serie'] . ( 1 === (int) $s['serie'] ? ' Tag' : ' Tage' ) . ' in Folge</b><small>Rekord ' . (int) $s['best'] . ' · ' . ( $s['heute'] ? 'heute dabei ✓' : 'heute noch offen' ) . '</small></div></div><div class="mxhz-kv" aria-label="Deine letzten 8 Wochen">' . $b . '</div><small class="mxhz-kn">Letzte 8 Wochen: Balken = Tage mit erinnertem Traum (' . (int) $kl . ' Klarträume gesamt)</small>';
	if ( ! $s['heute'] ) {
		$lang = $s['ohne'] >= 5;
		$h .= '<div class="mxhz-mi"><b>' . ( $lang ? 'Schön, dass du wieder da bist.' : 'Heute nur eine Minute reicht.' ) . '</b><span>' . ( $lang ? 'Kein Druck, du fängst nicht von vorn an. Mach heute nur das: ' : 'Wenn heute wenig Zeit ist, mach nur das: ' ) . 'Beim Aufwachen 60 Sekunden still bleiben und ein Wort aufschreiben, und abends den Satz einmal sagen. Das zählt als Tag.</span>' . mxkt_form( 'mxkt_mini', array(), 'Ich habe meine Minute gemacht', 'mxnm-b zwei' ) . '</div>';
	}
	return $h . '</div>';
}

// ---- Dein Tag in 4 Schritten (seit 1.863.0): einheitliche Rahmen, Übungen nach Tageszeit ----
function mxkt_sec( $ic, $t, $inner ) { return '<section class="mk2-sec"><div class="mk2-sh"><span class="mk2-sn">' . $ic . '</span><h4>' . esc_html( $t ) . '</h4></div>' . $inner . '</section>'; }
// Wann gehört eine Übung hin? tag, abend, nacht oder morgen
function mxkt_zeit( $id, $it ) {
	if ( ! empty( $it['zeit'] ) && in_array( $it['zeit'], array( 'morgen', 'tag', 'abend', 'nacht' ), true ) ) { return $it['zeit']; }
	$ab = array( 'e16', 'k4j', 'k4k', 'k4l', 'v2', 'v3', 'v7', 'a11', 'a12', 'a14', 'y2', 'y3', 'y5', 'ab1', 'ab2', 'ab3', 'ab4', 'e15', 'k11', 'k12', 'k14', 'k15', 'a6', 'a7', 'a8', 'a9', 'a10', 'e10', 'e8', 'e6', 'k0e', 'k0b', 'k0s', 'w1', 'w2', 'w3', 'k1', 'k7', 'k8', 'e2p', 'p2', 'p3', 'p4', 'p5', 't4', 't5', 't6' );
	$na = array( 'k13', 'b12', 'e5', 'k2', 'k3', 'k4', 'k5', 'k10', 'b9', 'h1', 'h2', 'h3', 'h4', 'b4', 'b10' );
	$mo = array( 'e11', 'e12', 'e13', 'n1', 'n2', 'n3', 'n4', 'b14', 'e1', 'e2', 'e3', 'e4', 'e7', 'e9', 'k6' );
	if ( in_array( $id, array( 'e14', 'b4', 'v1', 'v5', 'v6' ), true ) ) { return 'tag'; } // seit 1.982.0: laut Übungstext tagsüber
	if ( in_array( $id, $ab, true ) ) { return 'abend'; }
	if ( in_array( $id, $na, true ) ) { return 'nacht'; }
	if ( in_array( $id, $mo, true ) ) { return 'morgen'; }
	if ( 'k9' === $id || in_array( $it['art'], mxkt_tagesart(), true ) ) { return 'tag'; }
	return 'erinnerung' === $it['art'] ? 'morgen' : 'nacht';
}
// Übungen mit Abhak-Zeile (Tipp: geschafft, teilweise, nicht heute)
function mxkt_ticken( $id, $it ) { return 'k9' === $id || in_array( $it['art'], mxkt_tagesart(), true ); }
// Übungen, die nur über den früheren Sofort-Pfad nebenher laufen, stehen nicht mehr im Abend
function mxkt_sofort_nebenher( $id ) { return function_exists( 'mxkt2_sofort_ids' ) && in_array( $id, mxkt2_sofort_ids(), true ) && ( mxkt_aktuell()['id'] ?? '' ) !== $id; }
function mxkt_tick_rows( $zeit ) {
	$nm = mxkt_name(); $akt = mxkt_aktuell(); $heute = current_time( 'Y-m-d' ); $lg = (array) ( mxkt_log()[ $heute ] ?? array() );
	$ci = isset( $_GET['ci'] ) ? sanitize_key( wp_unslash( $_GET['ci'] ) ) : ''; $rows = ''; $offen = 0; $fertig = 0;
	foreach ( mxkt_aktive() as $id => $it ) {
		if ( ! mxkt_ticken( $id, $it ) || mxkt_zeit( $id, $it ) !== $zeit ) { continue; }
		if ( 'abend' === $zeit && mxkt_sofort_nebenher( $id ) ) { continue; }
		$x = $lg[ $id ] ?? null; $g = is_array( $x ) ? (string) ( $x['g'] ?? 'ja' ) : ''; $ok = '' !== $g && 'nein' !== $g;
		$ok ? $fertig++ : $offen++;
		$n = function_exists( 'mxkt_uplan_tage' ) ? mxkt_uplan_tage( $id ) : count( mxkt_item_log( $id ) ); $soll = max( 1, mxkt_tage_soll( $it ) );
		$kurz = mb_strlen( $it['text'] ) > 150 ? mb_substr( $it['text'], 0, 150 ) . ' …' : $it['text'];
		$bt = function ( $w, $lab ) use ( $g ) { return '<button name="w" value="' . $w . '" class="' . ( $g === $w || ( 'ja' === $w && '' !== $g && ! in_array( $g, array( 'teil', 'nein' ), true ) ) ? 'on' : '' ) . '">' . $lab . '</button>'; };
		$rows .= '<div class="mxhz-r' . ( $ok ? ' ok' : '' ) . '"><b class="mxhz-t">' . ( $ok ? '✅ ' : '' ) . esc_html( $it['titel'] ) . '</b><small>Tag ' . (int) min( $soll, $n + ( $ok ? 0 : 1 ) ) . ' von ' . (int) $soll . ' · ' . esc_html( $kurz ) . '</small>'
			. '<form method="post" class="mxhz-b" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxkt_tag_ab"><input type="hidden" name="id" value="' . esc_attr( $id ) . '"><input type="hidden" name="t" value="' . esc_attr( $zeit ) . '">' . wp_nonce_field( 'mxkt', '_wpnonce', true, false ) . $bt( 'ja', '✓ Geschafft' ) . $bt( 'teil', '◐ Teilweise' ) . $bt( 'nein', '✗ Heute nicht' ) . '</form>'
			. '<p class="mxhz-w"><a href="' . esc_url( mxkt_heute_url( $zeit, $ci === $id ? array() : array( 'ci' => $id ) ) ) . '">' . ( $ci === $id ? 'Details schließen' : 'Details ergänzen (freiwillig)' ) . '</a> · <a href="' . esc_url( mxkt_url( array( 'v' => 'gespraech', 'k' => $id ) ) ) . '">Mit ' . esc_html( $nm ) . ' dazu sprechen</a>'
			. ( ! $akt || $akt['id'] !== $id ? ' ' . mxkt_form( 'mxkt_parallel', array( 'id' => $id, 'was' => 'stop' ), 'Parallel beenden', 'mxhz-lk' ) : '' ) . '</p>'
			. ( $ci === $id ? mxkt_schritt_html( $it, true ) : '' ) . '</div>';
	}
	return array( $rows, $fertig, $offen );
}
// Alle anderen Übungen einer Tageszeit als kurze Liste (die ohne Abhak-Zeile, sie werden im Morgen-Formular eingetragen)
function mxkt_ueb_liste( $zeit ) {
	$l = '';
	foreach ( mxkt_aktive() as $id => $it ) {
		if ( mxkt_ticken( $id, $it ) || mxkt_zeit( $id, $it ) !== $zeit ) { continue; }
		if ( 'abend' === $zeit && mxkt_sofort_nebenher( $id ) ) { continue; }
		$kurz = mb_strlen( $it['text'] ) > 130 ? mb_substr( $it['text'], 0, 130 ) . ' …' : $it['text'];
		$l .= '<li><b>' . esc_html( $it['titel'] ) . '</b><small>' . esc_html( $kurz ) . '</small></li>';
	}
	return '' === $l ? '' : '<ul class="mxhz-ul mxhz-ul2">' . $l . '</ul>';
}
// Abschnitt „Deine Übungen“ für Abend, Nacht oder Morgen
function mxkt_ueb_block( $zeit ) {
	$tt = array( 'abend' => 'Deine Übungen für heute Abend', 'nacht' => 'Deine Übungen für die Nacht', 'morgen' => 'Deine Übungen für den Morgen' );
	list( $rows, $fe, $of ) = mxkt_tick_rows( $zeit ); $li = mxkt_ueb_liste( $zeit );
	if ( '' === $rows && '' === $li ) { return ''; }
	$in = '';
	if ( '' !== $rows ) { $in .= '<p class="mxhz-z">' . (int) $fe . ' von ' . (int) ( $fe + $of ) . ' erledigt</p>' . $rows; }
	if ( '' !== $li ) { $in .= $li . ( 'morgen' === $zeit ? '<p class="mxnm-k">Trag sie rechts unter „Übungen von letzter Nacht“ ein.</p>' : ( 'nacht' === $zeit ? '<p class="mxnm-k">Wie es lief, trägst du morgens unter „Morgen“ ein.</p>' : '<p class="mxnm-k">Wie es lief, trägst du morgens unter „Morgen“ ein.</p>' ) ); }
	return mxkt_sec( 'abend' === $zeit ? '🌙' : ( 'nacht' === $zeit ? '👁' : '☀️' ), $tt[ $zeit ], $in );
}
// Kachel, die zu einem anderen Bereich der Seite springt
function mxkt_werkz( $go, $ic, $t, $u ) { return '<button type="button" class="mk2-kt" data-go="' . esc_attr( $go ) . '"><span class="mk2-ki" aria-hidden="true">' . $ic . '</span><span class="mk2-kx"><b>' . esc_html( $t ) . '</b><small>' . esc_html( $u ) . '</small></span></button>'; }
function mxkt_werkz_nav( $ids ) {
	if ( ! function_exists( 'mxkt2_nav' ) ) { return ''; } $h = '';
	foreach ( mxkt2_nav() as $x ) { if ( in_array( $x[0], $ids, true ) ) { $h .= mxkt_werkz( $x[0], $x[1], $x[2], $x[3] ); } }
	return '' === $h ? '' : '<div class="mk2-ks mk2-ks1">' . $h . '</div>';
}
// Welche der vier Schritte sind heute erledigt? (für das ✓ im Menü)
function mxkt_schritt_fertig() {
	$d = current_time( 'Y-m-d' ); $lg = (array) ( mxkt_log()[ $d ] ?? array() ); $o = array( 'tag' => false, 'abend' => false, 'nacht' => false, 'morgen' => false );
	list( , $f1, $o1 ) = mxkt_tick_rows( 'tag' ); $o['tag'] = $f1 > 0 && 0 === $o1;
	list( , $f2, $o2 ) = mxkt_tick_rows( 'abend' ); $o['abend'] = ( isset( $lg['_gew'] ) || ! empty( $lg['_sofort'] ) ) && 0 === $o2;
	$o['nacht'] = ! empty( $lg['_wanker'] );
	foreach ( mxkt_seqs( 2 ) as $x ) { if ( $x['tag'] === $d ) { $o['morgen'] = true; break; } }
	return $o;
}

// Panel „Tagsüber“: zwei Spalten, jeder Bereich in einem eigenen Rahmen
function mxkt_tag_panel() {
	$l = ''; $z = '';
	if ( function_exists( 'mxnl_zaehler_karte' ) ) { $z .= mxkt_sec( '🔍', 'Reality-Check-Zähler', '<div class="mxhz-zk">' . mxnl_zaehler_karte( 'reality', '🔍', true ) . '</div>' ); }
	$ton = mxkt_ton_html( 'kompakt' ); if ( '' !== $ton ) { $l .= mxkt_sec( '🔔', 'Klarheits-Anker', $ton ); }
	$k = ''; $po = '';
	if ( function_exists( 'mxkt2_popup' ) && function_exists( 'mxkt2_kachel' ) && function_exists( 'mxkt2_prog_karte' ) ) {
		$m = mxkt2_prog_laden(); $nd = count( $m['done'] ); $n = min( 12, $nd + 1 );
		$k .= mxkt2_kachel( 'sitz', '🎭', 'Traumprobe', $nd >= 12 ? 'Alle 12 geschafft' : 'Sitzung ' . $n . ' von 12' );
		$po .= mxkt2_popup( 'sitz', '🎭 Traumprobe', mxkt2_prog_karte() );
	}
	if ( function_exists( 'mxkt2_popup' ) && function_exists( 'mxkt2_kachel' ) && function_exists( 'mxnl_entspannen_html' ) ) {
		$k .= mxkt2_kachel( 'ent', '🌀', 'Entspannen', 'Hypnose zum Üben' );
		$po .= mxkt2_popup( 'ent', '🌀 Entspannen mit Hypnose', mxnl_entspannen_html() );
	}
	$k .= mxkt_werkz( 'flux', '🔮', 'FLUX-Nacht', 'Eintragen' );
	$gt = (int) wp_date( 'w', strtotime( current_time( 'Y-m-d' ) . ' 12:00' ) );
	if ( 4 === $gt || 5 === $gt ) { $k .= mxkt_werkz( 'gn', '🌌', 'Gemeinsame Nacht', mxkt_gemeinsam_mit( get_current_user_id(), mxkt_gemeinsam_tag() ) ? '✓ Du bist dabei' : 'Freitag auf Samstag' ); }
	$r = mxkt_sec( '🧭', 'Zum Üben', '<div class="mk2-ks mk2-ks1">' . $k . '</div>' ) . $po;
	$css = '<style>.mxkt-tg{align-items:stretch!important}.mxkt-tg>div>*{height:100%;box-sizing:border-box;margin-top:0!important;margin-bottom:0!important}.mxkt-tg .mxnl-zk{display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap}.mxkt-tg .mxnl-zk .mxnl-zb{margin-top:0!important}.mxkt-tg .mxnl-zk .mxk-btn{min-width:110px}.mxkt-zz{grid-column:1/-1}</style>';
	return $css . '<h3>☀️ Tagsüber</h3><div class="mxnm-2 mxkt-tg"><div>' . $l . '</div><div>' . $r . '</div><div class="mxkt-zz">' . $z . '</div></div>';
}

// Felder der Übungen von letzter Nacht im Morgen-Formular (Technik, Erinnerung, Halten)
function mxkt_morgen_felder_html() {
	$run = array(); foreach ( mxkt_aktive() as $id => $it ) { if ( in_array( $it['art'], mxkt_morgenart(), true ) && ! mxkt_ticken( $id, $it ) ) { $run[ $id ] = $it; } }
	if ( ! $run ) { return ''; }
	$lg = (array) ( mxkt_log()[ current_time( 'Y-m-d' ) ] ?? array() ); $h = '<div class="mxhz-mf"><p class="mxnm-k">Nur ein paar Klicks.</p>';
	foreach ( $run as $id => $it ) {
		$x = (array) ( $lg[ $id ] ?? array() );
		$h .= '<div class="mxhz-ub"><b>' . esc_html( $it['titel'] ) . '</b>';
		foreach ( mxkt_felder( $it['art'] ) as $k => $f ) { $h .= mxkt_feld_zeile( $k, $f, $x[ $k ] ?? null, 'm[' . $id . '][' . $k . ']' ); }
		$h .= '</div>';
	}
	return $h . '</div>';
}

// Kernpfad und Zusatzübungen (jetzt im Lehrplan)
function mxkt_zusatz_html() {
	$p = mxkt_prog(); $items = mxkt_items(); $akt = mxkt_aktuell(); $at = mxkt_arten_text(); $nm = mxkt_name(); $z = '';
	foreach ( $items as $id => $it ) {
		if ( 'training' !== $it['typ'] || empty( $it['eigen'] ) ) { continue; }
		$par = ! isset( $p['done'][ $id ] ) && ( ! $akt || $akt['id'] !== $id ) && mxkt_parallel_ok( $id ) && ! in_array( $id, (array) ( $p['aktiv'] ?? array() ), true ) ? mxkt_form( 'mxkt_parallel', array( 'id' => $id, 'was' => 'start' ), 'Parallel dazu üben', 'mxk-btn mxk-btn2 mxco-sm' ) : '';
		$dn = $p['done'][ $id ] ?? null; $ist = $akt && $akt['id'] === $id; $t = mxkt_tage_soll( $it );
		$kl = ( 'technik' === $it['art'] ? $t . ' Nächte' : $t . ' Tage' ) . ' · ' . ( $at[ $it['art'] ] ?? '' );
		$w = ! empty( $it['grund'] ) ? 'Warum: ' . $it['grund'] : 'Von ' . $nm . ' aus deinem Gespräch ergänzt.'; if ( ! empty( $it['lek'] ) && isset( $items[ $it['lek'] ] ) ) { $w = 'Aus der Lektion „' . $items[ $it['lek'] ]['titel'] . '“ · ' . $w; } // seit 1.954.0
		// seit 1.954.3: dunkle Schrift direkt am Element (lesbar auf der hellen Fläche) und ein klarer Knopf „Öffnen“
		$dk = 'color:#1b1530!important;-webkit-text-fill-color:#1b1530!important;'; $gr = 'color:#4b4263!important;-webkit-text-fill-color:#4b4263!important;'; $url = esc_url( mxkt_ue_link( $id ) );
		$z .= '<div class="mxue-zr" style="display:flex;flex-wrap:wrap;align-items:center;gap:10px;padding:12px 14px;margin:0 0 8px;border:1px solid #c4b8ec;border-radius:14px;background:#fbf9ff;' . $dk . '">'
			. '<span aria-hidden="true" style="' . $dk . 'font-size:1.1rem">' . ( $dn ? '✅' : '💡' ) . '</span>'
			. '<div style="flex:1 1 240px;min-width:0"><b style="display:block;font-size:1rem;' . $dk . '">' . esc_html( $it['titel'] ) . '</b><small style="display:block;font-size:.85rem;line-height:1.4;' . $gr . '">' . esc_html( $kl . ' · ' . ( $dn ? $dn['res'] : $w ) ) . '</small></div>'
			. '<a href="' . $url . '" style="display:inline-block;padding:8px 16px;border-radius:12px;background:#d9b95f!important;border:1px solid #b8932f!important;font-weight:700;text-decoration:none!important;color:#1b1530!important;-webkit-text-fill-color:#1b1530!important">Öffnen ›</a>' . $par . '</div>';
	}
	return $z ?: '<p class="mxlu-k">Noch keine. Wenn ' . esc_html( $nm ) . ' dir im Gespräch eine zusätzliche Übung vorschlägt, steht sie hier mit dem Grund dazu.</p>';
}
// Seit 1.949.2: je Kapitel nach Lektion und Tagesbereich (Morgens, Tagsüber, Abends, Nachts) geordnet
function mxkt_ue_lekmap() { static $c = array(); $x = (array) mxkt_prog()['extra']; $s = $x ? md5( serialize( $x ) ) : ''; if ( ! isset( $c[ $s ] ) ) { $c = array( $s => mxkt_ue_lekmap_roh() ); } return $c[ $s ]; }
function mxkt_ue_lekmap_roh() {
	$items = mxkt_items(); $m = array();
	foreach ( $items as $lk => $x ) { if ( 'lektion' === $x['typ'] ) { foreach ( mxkt_lektion_uebungen( $lk ) as $uid ) { if ( ! isset( $m[ $uid ] ) ) { $m[ $uid ] = $lk; } } } }
	// Übungen, die im Lehrtext einer Lektion eingeführt werden, aber keine feste Zuordnung haben
	$x = array( 'e2p' => 'l1_1', 'k0e' => 'l1_1', 'k0s' => 'l1_1', 'k0b' => 'l1_1', 'c0b' => 'l3_3', 'p3' => 'l6_2', 'p4' => 'l6_2', 'p5' => 'l6_2' );
	for ( $i = 1; $i <= 20; $i++ ) { $x[ 'c' . $i ] = 'l3_3'; }
	foreach ( $x as $uid => $lk ) { if ( ! isset( $m[ $uid ] ) && isset( $items[ $lk ] ) ) { $m[ $uid ] = $lk; } }
	foreach ( $items as $uid => $it ) { if ( ! empty( $it['eigen'] ) && ! empty( $it['lek'] ) && isset( $items[ $it['lek'] ] ) ) { $m[ $uid ] = $it['lek']; } } // Zusatzübungen aus dem Unterricht
	return $m;
}
// Seit 1.950.0: offene Übung, ihre Lektion und ihr Kapitel (das Kapitel ist immer das ihrer Lektion)
function mxkt_ue_lek( $uid ) { $m = mxkt_ue_lekmap(); return (string) ( $m[ $uid ] ?? '' ); }
// Kapitel eines Eintrags: Übungen gehören zum Kapitel ihrer Lektion (seit 1.981.0 auch beim Überspringen und in der Rangliste)
function mxkt_kap_von( $id, $it ) { return 'training' === $it['typ'] ? mxkt_ue_kap( $id ) : $it['modul']; }
function mxkt_ue_kap( $uid ) { $items = mxkt_items(); $l = mxkt_ue_lek( $uid ); return '' !== $l && isset( $items[ $l ] ) ? $items[ $l ]['modul'] : (string) ( $items[ $uid ]['modul'] ?? '' ); }
// Seit 1.971.0: Adresse einer Übung, wenn möglich die Übungskarte in ihrer Lektion
function mxkt_ue_link( $uid ) { $l = function_exists( 'mxkt_ue_karten_lek' ) ? mxkt_ue_karten_lek( $uid ) : ''; return '' !== $l ? mxkt_url( array( 'v' => 'gespraech', 'k' => $l, 'ue' => $uid ) ) . '#mxue-' . $uid : mxkt_url( array( 'v' => 'gespraech', 'k' => 'zusatz', 'u' => $uid ) ); }
function mxkt_offene_ue() {
	$items = mxkt_items(); $k = sanitize_key( wp_unslash( $_GET['k'] ?? '' ) ); $u = sanitize_key( wp_unslash( $_GET['u'] ?? '' ) );
	if ( 'zusatz' === $k && isset( $items[ $u ] ) && 'training' === $items[ $u ]['typ'] ) { return $u; }
	$ue = sanitize_key( wp_unslash( $_GET['ue'] ?? '' ) ); if ( isset( $items[ $ue ] ) && 'training' === $items[ $ue ]['typ'] ) { return $ue; } // seit 1.971.0: Übungskarte in der Lektion
	return isset( $items[ $k ] ) && 'training' === $items[ $k ]['typ'] ? $k : '';
}
// Übung 1, 2, 3 … je Lektion, in der Reihenfolge des Lehrplans
function mxkt_ue_nr( $uid ) { static $c = null; if ( null === $c ) { $c = array(); $z = array(); foreach ( mxkt_items() as $id => $x ) { if ( 'training' !== $x['typ'] || ! empty( $x['eigen'] ) ) { continue; } $l = mxkt_ue_lek( $id ); $z[ $l ] = ( $z[ $l ] ?? 0 ) + 1; $c[ $id ] = $z[ $l ]; } } return (int) ( $c[ $uid ] ?? 0 ); }
// Seit 1.950.2: kurzer Name fürs Menü (voller Name bleibt auf der Übungsseite und in der Liste)
function mxkt_ue_kurzname( $uid ) { $f = array( 'c0h' => 'Hände ansehen', 'e10' => 'Abendrückblick', 'c2' => 'Nase zuhalten', 'k4d' => 'Nachbild', 'k4j' => 'Rückwärts-Tagesschau', 'k5n' => 'Schlafseiten', 'h0a' => 'Probelauf', 'a7' => 'Traumfigur begegnen', 'b10' => 'Frage an Traumfigur', 'b11' => 'Spiegel im Traum', 'v2' => 'Ich-Punkt', 'y2' => 'Tag als Traum', 'y5' => 'Schlaf zuerst', 'c0a' => 'Achtsamkeit', 'w3' => 'Theta-Schwelle', 'e3' => 'Körperpositionen', 'e11' => 'Traumtitel', 'e14' => 'Mittagsschlaf', 'e15' => 'Stift und Licht', 'e16' => 'Traum fortsetzen', 'e18' => 'Meine Erwartung', 'e19' => 'Zwei freie Nächte', 'c1' => 'Finger durch Hand', 'c5' => 'Finger zählen', 'c8' => 'Wie kam ich her?', 'c9' => 'Kritische Frage', 'c19' => 'Die Tür', 'c24' => 'Gegenwartsmeditation', 'c25' => 'Zielereignisse', 't2' => 'Traumzeichen', 't3' => 'Ungewöhnliches', 't4' => 'Satz A', 't5' => 'Satz B', 't7' => 'Tag als Traum', 'k4a' => 'Art der Träume', 'k4b' => 'Reflexion und Absicht', 'k4f' => 'Muskelentspannung', 'k4g' => '61 Punkte', 'k4i' => 'Topf-Atmen', 'k4k' => 'Lichtsymbol', 'ab1' => 'Ohne Bildschirm', 'k2' => 'WBTB mit MILD', 'k4' => 'WILD', 'k11' => 'Fingerzählen', 'k12' => 'Traumort', 'k13' => 'Nach drei Stunden', 'k14' => 'Atem zählen', 'k15' => 'Stimme mitlaufen', 'k5a' => 'Früher Wecker', 'k5b' => 'Traum bestellen', 'k5c' => 'Hypnagoge Bilder', 'k5h' => 'Selbstgespräch', 'p7' => 'Traumzeichen', 'h7' => 'Ruhe rufen', 'h1' => 'Hände und Boden', 'n1' => 'Aufschreiben', 'n4' => 'Botschaft', 'a9' => 'Orte bauen', 'a10' => 'Traumkörper', 'b14' => 'Klarheits-Tagebuch', 'b4' => 'Aufmerksamkeit halten', 'b16' => 'Figuren-Tagebuch' ); $it = mxkt_items()[ $uid ] ?? null; if ( ! $it ) { return ''; } if ( isset( $f[ $uid ] ) ) { return $f[ $uid ]; } return trim( (string) preg_split( '/:\s| \(/u', $it['titel'] )[0] ); }
function mxkt_ue_menuname( $uid ) { $n = mxkt_ue_nr( $uid ); return ( $n ? 'Übung ' . $n . ': ' : '' ) . mxkt_ue_kurzname( $uid ); }
function mxkt_ue_name( $uid ) { $it = mxkt_items()[ $uid ] ?? null; if ( ! $it ) { return ''; } $n = mxkt_ue_nr( $uid ); return ( $n ? 'Übung ' . $n . ': ' : '' ) . $it['titel']; }
function mxkt_ue_der_lektion( $lk ) { $o = array(); foreach ( mxkt_items() as $id => $x ) { if ( 'training' === $x['typ'] && empty( $x['eigen'] ) && mxkt_ue_lek( $id ) === $lk ) { $o[] = $id; } } return $o; }
function mxkt_ue_tz( $id, $it ) { $b = mxkt_ue_bereiche(); $z = mxkt_zeit( $id, $it ); return $b[ $z ] ?? $b['tag']; }
function mxkt_ue_dauer( $it, $kurz = false ) { $t = (int) mxkt_tage_soll( $it ); if ( mxkt_ist_klar( $it['id'] ?? '' ) ) { return $kurz ? $t . ' ✨' : $t . ( 1 === $t ? ' Klartraum' : ' Klarträume' ); } $n = 'technik' === $it['art']; return $kurz ? $t . ( $n ? ' N' : ' T' ) : $t . ( $n ? ( 1 === $t ? ' Nacht' : ' Nächte' ) : ( 1 === $t ? ' Tag' : ' Tage' ) ); }
// „Kapitel 1 · Lektion 1.3 · Abends · 7 Tage“
function mxkt_ue_kopf( $id ) {
	$items = mxkt_items(); $it = $items[ $id ] ?? null; if ( ! $it ) { return ''; } $plan = mxkt_plan(); $mid = mxkt_ue_kap( $id ); $l = mxkt_ue_lek( $id ); $o = array();
	if ( isset( $plan[ $mid ] ) ) { $o[] = preg_match( '/^(Kapitel\s*\d+)/u', (string) $plan[ $mid ]['titel'], $m ) ? $m[1] : (string) $plan[ $mid ]['titel']; }
	if ( '' !== $l && isset( $items[ $l ] ) ) { $o[] = preg_match( '/^(\d+\.\d+)/u', $items[ $l ]['titel'], $m ) ? 'Lektion ' . $m[1] : 'Lektion ' . $items[ $l ]['titel']; }
	if ( mxkt_ue_nr( $id ) ) { $o[] = 'Übung ' . mxkt_ue_nr( $id ); }
	$o[] = mxkt_ue_tz( $id, $it )[1]; $o[] = mxkt_ue_dauer( $it );
	if ( '' !== $l && function_exists( 'mxkt_unt_art' ) && '' !== ( $ea = mxkt_unt_art( $l, $id ) ) ) { $o[] = mxkt_unt_arten()[ $ea ] ?? ''; } // seit 1.954.2: Immer, Zum Testen oder Auswahl
	return implode( ' · ', array_filter( $o, 'strlen' ) );
}
function mxkt_ue_bereiche() { return array( 'morgen' => array( '🌅', 'Morgens' ), 'tag' => array( '☀️', 'Tagsüber' ), 'abend' => array( '🌙', 'Abends' ), 'nacht' => array( '👁', 'Nachts' ) ); }
function mxkt_uebungen_nach_kapitel_html() {
	$p = mxkt_prog(); $items = mxkt_items(); $o = '';
	$plan = mxkt_plan(); $ic = array( 'kapitel1' => '📚', 'kapitel2' => '📓', 'kapitel3' => '🔍', 'kapitel4' => '🎯', 'kapitel5' => '🌀', 'kapitel6' => '🗂️', 'kapitel7' => '🌙', 'kapitel8' => '✨', 'kapitel9' => '🔮', 'kapitel10' => '👁️', 'kapitel11' => '🌅' );
	$lekreihe = array_keys( array_filter( $items, function ( $x ) { return 'lektion' === $x['typ']; } ) ); $ou = mxkt_offene_ue();
	foreach ( mxkt_neue_kap() as $mid ) {
		if ( ! isset( $plan[ $mid ] ) ) { continue; }
		$n = 0; $g = 0; $gr = array(); // Lektion => Zeilen
		foreach ( $items as $id => $it ) {
			if ( 'training' !== $it['typ'] || ! empty( $it['eigen'] ) || mxkt_ue_kap( $id ) !== $mid ) { continue; }
			$n++; $dn = isset( $p['done'][ $id ] ); if ( $dn ) { $g++; } $tz = mxkt_ue_tz( $id, $it );
			$in = '<span class="mxue-st" aria-hidden="true">' . ( $dn ? '✅' : '' ) . '</span><span class="mxue-tz" title="' . esc_attr( $tz[1] ) . '" aria-label="' . esc_attr( $tz[1] ) . '">' . $tz[0] . '</span><span class="mxue-tt">' . esc_html( mxkt_ue_name( $id ) ) . '</span><span class="mxue-du" title="' . esc_attr( mxkt_ue_dauer( $it ) ) . '">' . esc_html( mxkt_ue_dauer( $it, true ) ) . '</span>';
			$cl = 'mxue-z' . ( $dn ? ' ok' : '' ) . ( $id === $ou ? ' an' : '' );
			$gr[ mxkt_ue_lek( $id ) ][] = ( mxkt_frei( $id ) || ( function_exists( 'mxkt_ue_kanal_ok' ) && mxkt_ue_kanal_ok( $id ) ) ) ? '<a class="' . $cl . '" href="' . esc_url( mxkt_ue_link( $id ) ) . '">' . $in . '</a>' : '<span class="' . $cl . ' zu" title="Öffnet sich mit der ersten Lektion des Kapitels">' . $in . '</span>';
		}
		if ( ! $n ) { continue; }
		$reihe = array_values( array_filter( $lekreihe, function ( $lk ) use ( $gr ) { return isset( $gr[ $lk ] ); } ) ); if ( isset( $gr[''] ) ) { $reihe[] = ''; }
		$z = ''; foreach ( $reihe as $lk ) { $z .= '<div class="mxue-lk"><div class="mxue-lh">' . ( '' !== $lk ? esc_html( $items[ $lk ]['titel'] ) : 'Weitere Übungen des Kapitels' ) . '</div>' . implode( '', $gr[ $lk ] ) . '</div>'; }
		$o .= '<details class="mxue-k' . ( $g === $n ? ' fertig' : '' ) . '"' . ( '' !== $ou && mxkt_ue_kap( $ou ) === $mid ? ' open' : '' ) . '><summary><span class="mxue-i" aria-hidden="true">' . ( $ic[ $mid ] ?? '📖' ) . '</span><b>' . esc_html( (string) $plan[ $mid ]['titel'] ) . '</b><em>' . $g . '/' . $n . '</em></summary><div class="mxue-in">' . $z . '</div></details>';
	}
	$leg = '<p class="mxue-leg">🌅 Morgens · ☀️ Tagsüber · 🌙 Abends · 👁 Nachts · T = Tage · N = Nächte · ✨ = Klarträume</p>';
	return '' === $o ? '' : $leg . $o;
}
function mxkt_kern_zusatz_seite( $k ) {
	$n = 0; foreach ( mxkt_items() as $it ) { if ( 'training' === $it['typ'] && ! empty( $it['eigen'] ) ) { $n++; } }
	$q = 'html body .mxkt.mxkt.mxkt .mxue ';
	$css = '<style>' . $q . '{margin:0 0 14px}' . $q . '.mxue-g{display:grid;grid-template-columns:1fr 1fr;gap:14px;align-items:start}' . $q . '.mxue-g details.mxue-t{margin:0;min-width:0}' . $q . '.mxue-g details.mxue-t>summary{font-size:1rem;padding:16px 14px}@media(max-width:520px){' . $q . '.mxue-g{grid-template-columns:1fr}}' . $q . 'h3.mxue-h{margin:0;font-size:1.25rem;color:#fff!important;-webkit-text-fill-color:#fff!important}' . $q . 'p.mxue-s{margin:2px 0 12px;font-size:.92rem;color:#e4dcff!important;-webkit-text-fill-color:#e4dcff!important}' . $q . 'details.mxue-t{background:#ece6f9;border:1px solid #b7a9e3;border-left:4px solid #d9b95f;border-radius:16px;margin:0 0 12px;padding:0;color:#1b1530}'
		. $q . 'details.mxue-t>summary{display:flex;align-items:center;gap:10px;padding:16px 18px;cursor:pointer;list-style:none;font-size:1.1rem;font-weight:800;color:#1b1530!important;-webkit-text-fill-color:#1b1530!important}'
		. $q . 'summary::-webkit-details-marker{display:none}' . $q . 'details.mxue-t>summary::after{content:"+";margin-left:auto;font-size:1.4rem;color:#4a3a8a}' . $q . 'details.mxue-t[open]>summary::after{content:"–"}'
		. $q . 'summary em{font-style:normal;font-size:.85rem;font-weight:700;color:#4a3a8a!important;-webkit-text-fill-color:#4a3a8a!important}'
		. $q . '.mxue-b{padding:0 14px 14px}' . $q . 'details.mxue-k{background:#f8f5fe;border:1px solid #c4b8ec;border-radius:14px;margin:0 0 9px}'
		. $q . 'details.mxue-k>summary{display:flex;align-items:center;gap:10px;padding:13px 14px;cursor:pointer;list-style:none;font-size:1rem;color:#1b1530!important;-webkit-text-fill-color:#1b1530!important}'
		. $q . 'details.mxue-k>summary b{flex:1;min-width:0}' . $q . 'details.mxue-k.fertig>summary b,' . $q . '.mxue-r.ok a{color:#0d5b2e!important;-webkit-text-fill-color:#0d5b2e!important}'
		. $q . '.mxue-in{padding:2px 14px 12px}' . $q . '.mxue-r{display:flex;gap:10px;padding:8px 0;border-top:1px solid #e2daf5;color:#1b1530}'
		. $q . '.mxue-r a{font-weight:700;color:#1b1530!important;-webkit-text-fill-color:#1b1530!important;text-decoration:none}' . $q . '.mxue-r small{display:block;font-size:.85rem;color:#4b4263!important;-webkit-text-fill-color:#4b4263!important}'
		. $q . '.mxue-r .mxlu-g{font-weight:700;opacity:.6}'
		. $q . '.mxue-g>details.mxue-t[open]{grid-column:1/-1}' . $q . '.mxue-leg{margin:2px 0 10px;font-size:.85rem;color:#4b4263!important;-webkit-text-fill-color:#4b4263!important}' . $q . 'details.mxue-k[open] .mxue-in{display:grid;grid-template-columns:1fr 1fr;gap:4px 18px;align-items:start}@media(max-width:760px){' . $q . 'details.mxue-k[open] .mxue-in{grid-template-columns:1fr}}' . $q . '.mxue-lk{margin:0 0 8px;min-width:0}' . $q . '.mxue-lh{font-weight:800;font-size:.9rem;margin:8px 0 2px;padding:0 0 3px;border-bottom:1px solid #d8cff2;color:#4a3a8a!important;-webkit-text-fill-color:#4a3a8a!important}' . $q . '.mxue-z{display:flex;align-items:baseline;gap:7px;padding:5px 4px;border-radius:8px;text-decoration:none;font-size:.93rem;line-height:1.3;color:#1b1530!important;-webkit-text-fill-color:#1b1530!important}' . $q . 'a.mxue-z:hover{background:#efe9fc}' . $q . '.mxue-z.an{background:#e3d9fb;outline:1px solid #8f7fd0}' . $q . '.mxue-z.zu{opacity:.55}' . $q . '.mxue-z.ok .mxue-tt{color:#0d5b2e!important;-webkit-text-fill-color:#0d5b2e!important}' . $q . '.mxue-st{font-size:.8rem;width:1.1em;flex:none}' . $q . '.mxue-tz{flex:none}' . $q . '.mxue-tt{flex:1;min-width:0;font-weight:600}' . $q . '.mxue-du{flex:none;font-size:.8rem;font-weight:700;color:#4a3a8a!important;-webkit-text-fill-color:#4a3a8a!important}</style>';
	$kap = mxkt_uebungen_nach_kapitel_html();
	// seit 1.954.1: zwei gleich große Kacheln nebeneinander, der Inhalt öffnet darunter in voller Breite; „Übungen nach Lektionen und Kapiteln“ ist offen voreingestellt
	$z = isset( $_GET['z'] ) && ! isset( $_GET['kap'] ); $auf = $z ? 'z' : 'kap';
	$kb = function ( $id, $ico, $t, $em ) use ( $auf ) { return '<button type="button" class="mxue-kb' . ( $auf === $id ? ' on' : '' ) . '" data-ue="' . $id . '" aria-expanded="' . ( $auf === $id ? 'true' : 'false' ) . '"><span aria-hidden="true">' . $ico . '</span><b>' . $t . '</b>' . $em . '<i aria-hidden="true">' . ( $auf === $id ? '–' : '+' ) . '</i></button>'; };
	$h = $css . '<style>' . $q . '.mxue-g{align-items:stretch}' . $q . 'button.mxue-kb{display:flex;align-items:center;gap:10px;width:100%;height:100%;min-height:64px;margin:0;padding:14px;text-align:left;cursor:pointer;font:inherit;font-size:1rem;font-weight:800;background:#ece6f9!important;border:1px solid #b7a9e3!important;border-left:4px solid #d9b95f!important;border-radius:16px!important;color:#1b1530!important;-webkit-text-fill-color:#1b1530!important;box-shadow:none!important}'
		. $q . 'button.mxue-kb b{flex:1;min-width:0;font-weight:800;color:#1b1530!important;-webkit-text-fill-color:#1b1530!important}' . $q . 'button.mxue-kb i{font-style:normal;font-size:1.4rem;color:#4a3a8a!important;-webkit-text-fill-color:#4a3a8a!important}' . $q . 'button.mxue-kb.on{box-shadow:0 0 0 2px #d9b95f!important}'
		. $q . '.mxue-p{background:#ece6f9;border:1px solid #b7a9e3;border-left:4px solid #d9b95f;border-radius:16px;margin:14px 0 0;padding:14px 0 0;color:#1b1530}' . $q . '.mxue-p[hidden]{display:none!important}</style>'
		. '<div class="mxue"><h3 class="mxue-h">Übungen</h3><p class="mxue-s">Zusatzübungen mit ' . esc_html( mxkt_name() ) . ' und alle Übungen der Kapitel</p><div class="mxue-g">'
		. $kb( 'kap', '📚', 'Übungen nach Lektionen und Kapiteln', '' ) . $kb( 'z', '💡', 'Zusatzübungen mit ' . esc_html( mxkt_name() ), $n ? '<em>' . (int) $n . '</em>' : '' ) . '</div>'
		. '<div class="mxue-p" id="mxue-p-kap"' . ( 'kap' === $auf ? '' : ' hidden' ) . '><div class="mxue-b">' . $kap . '</div></div>'
		. '<div class="mxue-p" id="mxue-p-z"' . ( 'z' === $auf ? '' : ' hidden' ) . '><div class="mxue-b">' . mxkt_zusatz_html() . '</div></div></div>'
		. '<script>(function(){var B=document.querySelectorAll("button.mxue-kb[data-ue]");B.forEach(function(b){b.addEventListener("click",function(){var P=document.getElementById("mxue-p-"+b.getAttribute("data-ue"));var auf=P&&P.hidden;document.querySelectorAll(".mxue-p").forEach(function(x){x.hidden=true});B.forEach(function(x){x.classList.remove("on");x.setAttribute("aria-expanded","false");var i=x.querySelector("i");if(i)i.textContent="+"});if(P&&auf){P.hidden=false;b.classList.add("on");b.setAttribute("aria-expanded","true");var i=b.querySelector("i");if(i)i.textContent="–"}})})})();</script>';
	return mxkt_l_wrap( '#d9b95f', '', $h );
}

function mxkt_heute_stand() {
	if ( function_exists( 'mxkt_uplan_stand' ) ) { return mxkt_uplan_stand(); } // seit 1.982.0 dieselbe Zahl wie im Übungsplan
	$lg = (array) ( mxkt_log()[ current_time( 'Y-m-d' ) ] ?? array() ); $g = 0; $f = 0;
	foreach ( mxkt_aktive() as $id => $it ) { $g++; if ( isset( $lg[ $id ] ) && is_array( $lg[ $id ] ) && 'nein' !== ( $lg[ $id ]['g'] ?? '' ) ) { $f++; } }
	return array( $f, $g );
}
function mxkt_zusatz_zeile() { $n = 0; foreach ( mxkt_items() as $it ) { if ( 'training' === $it['typ'] && ! empty( $it['eigen'] ) ) { $n++; } } return $n ? $n . ( 1 === $n ? ' Übung' : ' Übungen' ) : 'Noch keine'; }

// Stile für Heute (laufen nach den Flieder-Stilen, deshalb die lange Kette)
function mxkt_heute_css() {
	$q = 'html body .mxkt.mxkt.mxkt.mxkt.mxkt.mxkt.mxkt '; $t = '#241a4a'; $m = '#5d5290'; $a = '#4a3a8a'; $x = '!important;-webkit-text-fill-color:';
	$P = $q . '.mxnm-p.on '; $N = $q . '#mxnm.mxnm-dunkel ';
	return '<style>'
		. $P . '.mxhz-ton{margin:12px 0;padding:12px 14px;border:1px solid #c4b8ec;border-left:4px solid #d9b95f;border-radius:14px;background:#f8f5fe}' . $P . '.mxhz-ton button{margin:6px 0 0}'
		. $P . '.mxhz-zs{margin:10px 0;padding:10px 12px;border:1px solid #c4b8ec;border-left:4px solid #d9b95f;border-radius:12px;background:#f8f5fe}' . $P . '.mxhz-zs b{display:block;margin-bottom:3px}' . $P . '.mxhz-mo{margin:12px 0}' . $P . '.mxhz-mo ul{margin:8px 0 6px 18px;padding:0}' . $P . '.mxhz-mo li{margin:0 0 4px;font-size:.92rem}'
		. $P . '.mxhz-zk{margin:12px 0}' . $P . '.mxhz-zk>b{display:block;margin-bottom:6px}' . $P . '.mxhz-zk .mxk-card{margin:0 0 10px}' . $P . '.mxhz-en>summary{cursor:pointer;font-weight:700}'
		. $q . '.mxnm-p.on[data-p="abend"] .mk2-sec{margin:0 0 12px;padding:10px 14px 12px}' . $q . '.mxnm-p.on[data-p="abend"] .mxnm-k{font-size:14.5px!important;line-height:1.45!important;margin:0 0 6px!important}' . $q . '.mxnm-p.on[data-p="abend"] .mxnm-gr{font-size:21px!important;line-height:1.35!important;margin:6px 0 8px!important}' . $q . '.mxnm-p.on[data-p="abend"] .mxnm-z{padding:5px 0!important;font-size:14.5px!important}' . $q . '.mxnm-p.on[data-p="abend"] .mxnm-b{min-height:42px!important;font-size:.95rem!important;margin:4px 6px 0 0!important}' . $q . '.mxnm-p.on[data-p="abend"] .mk2-k form{display:inline-block}' . $q . '.mxnm-p.on[data-p="abend"] .mxnm-mis{margin:0 0 4px 20px;padding:0;font-weight:600}' . $q . '.mxnm-p.on[data-p="abend"] .mxhz-gew{margin:8px 0}'
		. $P . '.mxhz-zg{text-align:center}' . $P . '.mxhz-sb{display:block;margin:10px auto 4px;padding:14px;background:#14102a!important;border:1px solid #c9a24d!important;border-radius:50%;width:112px;height:112px;cursor:pointer;box-shadow:0 0 22px rgba(232,200,116,.35)}' . $P . '.mxhz-sv{width:100%;height:100%;filter:drop-shadow(0 0 4px rgba(232,200,116,.7));animation:mxhzp 4s ease-in-out infinite}' . $P . '.mxhz-sn{display:block;font-weight:700;margin-bottom:6px}'
		. $P . '.mxhz-sx{display:none;position:fixed;inset:0;z-index:99999;background:#05030f;flex-direction:column;align-items:center;justify-content:center;color:#f6e6b4;cursor:pointer}' . $P . '.mxhz-sx.on{display:flex}' . $P . '.mxhz-sx .mxhz-sv.gross{width:min(70vw,360px);height:min(70vw,360px)}' . $P . '.mxhz-sx p{font-size:1.6rem;margin:18px 0 4px;color:#f6e6b4}' . $P . '.mxhz-sx small{opacity:.6}'
		. '@keyframes mxhzp{0%,100%{opacity:.85;transform:scale(.97)}50%{opacity:1;transform:scale(1.03)}}'
		. $P . '.mxhz-iv .mxhz-ib#mxnm-itx{display:none;margin-top:8px;padding:12px 14px;border:1px solid #c4b8ec;border-left:4px solid #d9b95f;border-radius:14px;background:#f8f5fe}' . $P . '.mxhz-iv #mxnm-itb{margin-top:6px}'
		. $P . '.mxhz-iv{margin:0 0 12px}' . $P . '.mxhz-iv .mxhz-ib{display:none}' . $P . '.mxhz-iv.auf .mxhz-ib{display:block;padding:12px 14px;border:1px solid #c4b8ec;border-left:4px solid #d9b95f;border-radius:14px;background:#f8f5fe}' . $P . '.mxhz-iv.auf textarea{min-height:70px}'
		. $P . '.mxhz-gew{margin:14px 0}' . $P . '.mxhz-gew label{display:block;margin-bottom:6px}' . $P . '.mxhz-gew input[type=range]{display:block;width:100%;margin:8px 0 2px;accent-color:#b8932f}' . $P . '.mxhz-gew output{display:block;text-align:center;font-weight:800;color:#241a4a!important;-webkit-text-fill-color:#241a4a!important}' . $P . '.mxhz-gew button{margin-top:8px}'
		. $P . '.mxnm-tc{border-top:1px solid #b8932f!important;border-radius:14px!important}' . $P . '.mxnm-tkw select{width:100%;margin:6px 0 0}' . $P . '.mxnm-sl li.jetzt{background:#efe6c8!important}'
		. $N . ',' . $N . '*{background-image:none!important;box-shadow:none!important}' . $N . '.mxnm-p.on,' . $N . '.mxnm-nv,' . $N . '.mxnm-tc,' . $N . '.mxnm-sl li,' . $N . '.mxnm-cd{background:#000!important;border-color:#2b0f0f!important}'
		. $N . '*{color:#8c3a3a!important;-webkit-text-fill-color:#8c3a3a!important;border-color:#2b0f0f!important}' . $N . 'button,' . $N . 'select,' . $N . 'textarea,' . $N . 'input{background:#120505!important;color:#a24444!important;-webkit-text-fill-color:#a24444!important;border:1px solid #3a1414!important}'
		. 'html body.mxnm-nacht .mxkt{filter:brightness(.6) saturate(.5)}' . $N . '::placeholder{color:#6a2a2a!important;-webkit-text-fill-color:#6a2a2a!important}' . $N . '.mxnm-nv button.on i,' . $N . 'small b{background:#3a1414!important;color:#a24444!important}'
		. $N . '.mxnm-cd{font-size:3.4rem!important}' . $N . '.mxnm-nv button.on{background:#1c0808!important}'
		. $P . '.mxhz-se{margin:0 0 14px;padding:12px 14px;border-radius:14px;border:1px solid #c4b8ec;background:#f8f5fe}' . $P . '.mxhz-sk{display:flex;align-items:center;gap:12px}' . $P . '.mxhz-sk>span{font-size:1.7rem;line-height:1}' . $P . '.mxhz-sk b{display:block;font-size:1.1rem}'
		. $P . '.mxhz-kv{display:flex;align-items:flex-end;gap:6px;height:42px;margin:10px 0 2px}' . $P . '.mxhz-kv i{display:block;flex:1;max-width:28px;border-radius:5px 5px 2px 2px;background:linear-gradient(180deg,#d9b95f,#b8932f)}' . $P . '.mxhz-kn{display:block;font-size:.78rem}'
		. $P . '.mxhz-mi{margin-top:10px;padding:10px 12px;border-radius:12px;border:1px dashed #b8932f;background:#fffaf0}' . $P . '.mxhz-mi b{display:block;margin-bottom:3px}' . $P . '.mxhz-mi span{display:block;font-size:.92rem;line-height:1.45;margin-bottom:6px}'
		. $P . '.mxhz-z{margin:0 0 8px;font-weight:700;font-size:.9rem}'
		. $P . '.mxhz-r{margin:0 0 10px;padding:12px 14px;border:1px solid #c4b8ec;border-left:4px solid #d9b95f;border-radius:14px;background:#f8f5fe}' . $P . '.mxhz-r.ok{border-left-color:#3d9a5f}' . $P . '.mxhz-t{display:block;font-size:1.04rem;margin:0 0 2px}' . $P . '.mxhz-r>small{display:block;font-size:.84rem;line-height:1.4}'
		. $P . '.mxhz-b{display:grid!important;grid-template-columns:repeat(3,minmax(0,1fr));gap:6px;margin:10px 0 0!important}' . $P . '.mxhz-b button{min-height:46px;padding:6px 4px;border-radius:12px;border:1px solid #7a67c8!important;background:#fff!important;color:' . $a . $x . $a . '!important;font:inherit;font-weight:700;font-size:.82rem;line-height:1.15;cursor:pointer}'
		. $P . '.mxhz-b button.on{background:#d9b95f!important;border-color:#b8932f!important;color:#1a1405' . $x . '#1a1405!important}'
		. $P . '.mxhz-w{margin:8px 0 0;font-size:.85rem}' . $P . '.mxhz-w form{display:inline!important;margin:0!important}' . $P . 'button.mxhz-lk{display:inline;min-height:0;width:auto;margin:0;padding:0;background:none!important;border:0!important;color:' . $a . $x . $a . '!important;text-decoration:underline;font:inherit;font-weight:700;cursor:pointer}'
		. $P . 'a.mxhz-bt{display:block;margin:8px 0 0;padding:10px 12px;border-radius:12px;border:1px solid #7a67c8!important;background:#fff!important;text-decoration:none!important;font-weight:700}'
		. $P . '.mxhz-ul{margin:6px 0 8px 18px;padding:0}' . $P . '.mxhz-ul li{padding:2px 0}'
		. $P . '.mxhz-mf{margin:14px 0 0;padding-top:12px;border-top:1px solid #d3c9f0}' . $P . '.mxhz-ub{margin:0 0 12px;padding:10px 12px;border:1px solid #c4b8ec;border-radius:14px;background:#f8f5fe}' . $P . '.mxhz-ub>b{display:block;margin:0 0 6px}'
		. $P . '.mxhz-f{margin:8px 0}' . $P . '.mxhz-l{display:block;font-weight:700;font-size:.9rem;margin:0 0 3px}' . $P . '.mxhz-l small{display:block;font-weight:400;font-size:.78rem}'
		. $P . '.mxhz-ch{display:flex;flex-wrap:wrap;gap:6px}' . $P . '.mxhz-ch label{position:relative;margin:0;cursor:pointer}' . $P . '.mxhz-ch input{position:absolute;opacity:0;pointer-events:none}' . $P . '.mxhz-ch span{display:inline-block;padding:7px 12px;border-radius:999px;border:1px solid #7a67c8;background:#fff;font-size:.88rem}'
		. $P . '.mxhz-ch input:checked+span{background:#d9b95f;border-color:#b8932f;color:#1a1405' . $x . '#1a1405!important;font-weight:700}'
		. $q . '.mxnm-ns button.jetzt small::after{content:" · jetzt dran";color:#ebd38f' . $x . '#ebd38f!important;font-weight:700}'
		. '</style>';
}

// ---- Schritt 3 (1.647.0): Auswertung: Traumfenster, Schwellen-Signatur, Gewissheitsskala ----
// Alle Traum-Sequenzen der letzten Tage (nur die mit Luna geteilten, ab dem letzten Neustart)
function mxkt_seqs( $tage = 240 ) {
	if ( ! function_exists( 'mxtr_t' ) ) { return array(); }
	global $wpdb; $ab = wp_date( 'Y-m-d', current_time( 'timestamp' ) - $tage * DAY_IN_SECONDS ); $nu = mxkt_neu(); if ( '' !== $nu && $nu > $ab ) { $ab = $nu; }
	$r = $wpdb->get_results( $wpdb->prepare( 'SELECT tag, uhr, wann, art, tags FROM ' . mxtr_t( 'seq' ) . ' WHERE user_id=%d AND tag>=%s ORDER BY tag ASC, id ASC', get_current_user_id(), $ab ) );
	if ( function_exists( 'mxtr_luna_tage' ) ) { $lm = mxtr_luna_tage( get_current_user_id() ); $r = array_filter( (array) $r, function ( $x ) use ( $lm ) { return ! isset( $lm[ $x->tag ] ) || (int) $lm[ $x->tag ] === 1; } ); }
	$o = array(); foreach ( (array) $r as $x ) { $o[] = array( 'tag' => $x->tag, 'uhr' => (string) $x->uhr, 'wann' => (string) $x->wann, 'art' => (string) $x->art, 'tags' => (string) $x->tags ); }
	return $o;
}
function mxkt_uhr_text( $min ) { $min = ( $min + 1440 ) % 1440; return sprintf( '%02d:%02d', floor( $min / 60 ), $min % 60 ); }
// Persönliches Traumfenster: in welcher halben Stunde der Nacht erinnerst du dich am häufigsten? (nächtliche Einträge zwischen 2 und 9 Uhr)
function mxkt_traumfenster() {
	$b = array(); $n = 0;
	foreach ( mxkt_seqs() as $s ) {
		if ( 'nacht' !== $s['wann'] || 'nichts' === $s['art'] || ! preg_match( '/^(\d{1,2}):(\d{2})$/', $s['uhr'], $m ) ) { continue; }
		$h = (int) $m[1]; if ( $h < 2 || $h > 9 ) { continue; }
		$k = $h * 60 + (int) floor( (int) $m[2] / 30 ) * 30; $b[ $k ] = ( $b[ $k ] ?? 0 ) + 1; $n++;
	}
	ksort( $b ); if ( $n < 4 ) { return array( 'n' => $n, 'best' => null, 'b' => $b ); }
	$best = 0; $c = 0; foreach ( $b as $k => $v ) { if ( $v > $c ) { $c = $v; $best = $k; } }
	return array( 'n' => $n, 'best' => $best, 'cnt' => $c, 'b' => $b );
}
// Schwellen-Signatur: was kommt in deinen Klar- und Präluzidträumen auffällig öfter vor als in den übrigen Träumen?
function mxkt_schwelle() {
	$k = 0; $a = 0; $tk = array(); $ta = array();
	foreach ( mxkt_seqs() as $s ) {
		if ( 'nichts' === $s['art'] ) { continue; }
		$kl = in_array( $s['art'], array( 'klar', 'praeluzid' ), true ); if ( $kl ) { $k++; } else { $a++; }
		foreach ( array_filter( explode( ',', $s['tags'] ) ) as $g ) { if ( $kl ) { $tk[ $g ] = ( $tk[ $g ] ?? 0 ) + 1; } else { $ta[ $g ] = ( $ta[ $g ] ?? 0 ) + 1; } }
	}
	$z = array(); if ( $k >= 3 && $a >= 3 ) {
		foreach ( $tk as $g => $v ) { if ( $v < 2 ) { continue; } $l = function_exists( 'mxtr_tag_label' ) ? mxtr_tag_label( $g ) : ''; if ( '' === $l ) { continue; } $p1 = round( 100 * $v / $k ); $p2 = round( 100 * ( $ta[ $g ] ?? 0 ) / $a ); if ( $p1 - $p2 >= 20 ) { $z[ sprintf( '%03d', $p1 - $p2 ) . $g ] = array( $l, $v, $p1, $p2 ); } }
		krsort( $z );
	}
	return array( 'k' => $k, 'a' => $a, 'z' => array_slice( array_values( $z ), 0, 5 ) );
}
// Gewissheitsskala: Nächte mit Gewissheit 7 bis 10 gegen 0 bis 6, Ergebnis ist ein Klar- oder Präluzidtraum am nächsten Morgen
function mxkt_gewissheit() {
	$l = mxkt_log(); $erg = array(); foreach ( mxkt_seqs() as $s ) { if ( in_array( $s['art'], array( 'klar', 'praeluzid' ), true ) ) { $erg[ $s['tag'] ] = 1; } }
	$hoch = array( 0, 0 ); $tief = array( 0, 0 ); $n = 0;
	foreach ( $l as $d => $x ) {
		if ( ! isset( $x['_gew'] ) ) { continue; } $n++; $e = isset( $erg[ wp_date( 'Y-m-d', strtotime( $d . ' 12:00' ) + DAY_IN_SECONDS ) ] ) ? 1 : 0;
		if ( (int) $x['_gew'] >= 7 ) { $hoch[0]++; $hoch[1] += $e; } else { $tief[0]++; $tief[1] += $e; }
	}
	return array( 'n' => $n, 'hoch' => $hoch, 'tief' => $tief );
}
add_action( 'admin_post_mxkt_gew', function () {
	mxkt_post_ok(); $v = max( 0, min( 10, (int) ( $_POST['gew'] ?? 0 ) ) ); $d = current_time( 'Y-m-d' ); $l = mxkt_log(); $l[ $d ]['_gew'] = $v; mxkt_log_save( $l );
	mxkt_zurueck( array( 'v' => 'heute', 't' => 'abend', 'm' => 'gewok' ) );
} );
function mxkt_gew_form() {
	$l = mxkt_log(); $d = current_time( 'Y-m-d' ); $w = isset( $l[ $d ]['_gew'] ) ? (int) $l[ $d ]['_gew'] : 5;
	return '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="mxhz-gew"><input type="hidden" name="action" value="mxkt_gew">' . wp_nonce_field( 'mxkt', '_wpnonce', true, false )
		. '<label for="mxnm-gew" class="mxnm-k"><b>Wie sicher bist du?</b> „Heute Nacht werde ich klar.“ (0 = gar nicht, 10 = ganz sicher)</label>'
		. '<input type="range" id="mxnm-gew" name="gew" min="0" max="10" step="1" value="' . $w . '" oninput="this.nextElementSibling.textContent=this.value"><output class="mxnm-gr" style="font-size:22px">' . $w . '</output>'
		. '<button class="mxnm-b zwei">' . ( isset( $l[ $d ]['_gew'] ) ? 'Neu speichern' : 'Gewissheit speichern' ) . '</button></form>';
}
function mxkt_muster_html() {
	$f = mxkt_traumfenster(); $h = '<div class="mxkt-m"><p><b>⏰ Dein Traumfenster</b></p>';
	if ( $f['best'] ) {
		$h .= '<p>Du erinnerst dich meist zwischen <b>' . esc_html( mxkt_uhr_text( $f['best'] ) . ' und ' . mxkt_uhr_text( $f['best'] + 30 ) ) . ' Uhr</b> (' . (int) $f['cnt'] . ' von ' . (int) $f['n'] . ' nächtlichen Einträgen). Stell deinen Wecker auf etwa ' . esc_html( mxkt_uhr_text( $f['best'] - 15 ) ) . ' Uhr.</p>';
		$mx = max( $f['b'] ); $h .= '<div class="mxhz-kv" style="height:46px">'; foreach ( $f['b'] as $k => $v ) { $h .= '<i title="' . esc_attr( mxkt_uhr_text( $k ) . ': ' . $v ) . '" style="height:' . max( 8, (int) round( 100 * $v / $mx ) ) . '%"></i>'; } $h .= '</div><span class="mxhz-kn">von ' . esc_html( mxkt_uhr_text( min( array_keys( $f['b'] ) ) ) ) . ' bis ' . esc_html( mxkt_uhr_text( max( array_keys( $f['b'] ) ) + 30 ) ) . ' Uhr, je eine Säule pro halbe Stunde</span>';
	} else { $h .= '<p class="mxk-small">Noch ' . max( 1, 4 - (int) $f['n'] ) . ' nächtliche Einträge mit Uhrzeit, dann zeigt sich hier dein persönliches Fenster. Die Uhrzeit trägt sich automatisch ein, wenn du morgens oder nachts wach etwas aufschreibst.</p>'; }
	$s = mxkt_schwelle(); $h .= '<p style="margin-top:14px"><b>🚪 Deine Schwellen-Signatur</b></p>';
	if ( $s['z'] ) { $h .= '<p>Was in deinen Klar- und Präluzidträumen auffällig öfter vorkommt als sonst:</p><ul>'; foreach ( $s['z'] as $x ) { $h .= '<li>' . esc_html( $x[0] ) . ': in ' . (int) $x[2] . ' % deiner Klarträume, sonst in ' . (int) $x[3] . ' %</li>'; } $h .= '</ul><p class="mxk-small">Das sind deine persönlichen Vorboten. Wenn du sie im Traum bemerkst, mach einen Reality Check.</p>'; }
	else { $h .= '<p class="mxk-small">Sobald du mindestens 3 Klar- oder Präluzidträume und 3 andere Träume mit „Was hast du erlebt?“ eingetragen hast, zeigt sich hier, was bei dir davor liegt (jetzt: ' . (int) $s['k'] . ' klare, ' . (int) $s['a'] . ' andere).</p>'; }
	$g = mxkt_gewissheit(); $h .= '<p style="margin-top:14px"><b>🎯 Deine Gewissheit</b></p>';
	if ( $g['hoch'][0] >= 3 && $g['tief'][0] >= 3 ) { $h .= '<p>Nächte mit Gewissheit 7 bis 10: ' . round( 100 * $g['hoch'][1] / $g['hoch'][0] ) . ' % Klar- oder Präluzidtraum (' . (int) $g['hoch'][0] . ' Nächte). Mit 0 bis 6: ' . round( 100 * $g['tief'][1] / $g['tief'][0] ) . ' % (' . (int) $g['tief'][0] . ' Nächte).</p>'; }
	else { $h .= '<p class="mxk-small">Trag abends unter „Training“ → „Abend“ deine Gewissheit ein (0 bis 10). Nach je 3 Nächten mit hoher und niedriger Gewissheit siehst du hier, ob sie bei dir wirkt (bisher ' . (int) $g['n'] . ' Nächte).</p>'; }
	return $h . ( function_exists( 'mxkt2_motor_html' ) ? mxkt2_motor_html() : '' ) . '</div>';
}

// ---- Schritt 4 (1.648.0): Erinnerungs-Interview am Morgen (kognitives Interview, Luna fragt Schritt für Schritt) ----
function mxkt_interview_cfg() {
	$uid = get_current_user_id(); $paare = function ( $a ) { $o = array(); foreach ( (array) $a as $k => $l ) { $o[] = array( (string) $k, (string) $l ); } return $o; };
	$gf = array();
	if ( function_exists( 'mxgf_traum_paare' ) && function_exists( 'mxtr_kat_roh' ) ) { $kr = mxtr_kat_roh(); $gf = (array) mxgf_traum_paare( $kr['gefuehl'][1] ?? array() ); }
	elseif ( function_exists( 'mxtr_kat' ) ) { $kt = mxtr_kat(); $gf = $paare( $kt['gefuehl'][1] ?? array() ); }
	$sl = array(); if ( function_exists( 'mxtr_schlaf_listen' ) ) { foreach ( mxtr_schlaf_listen() as $k => $x ) { $sl[] = array( (string) $k, (string) $x[0], $paare( $x[1] ) ); } }
	$asp = function_exists( 'mxnn_aspekte' ) ? array_values( mxnn_aspekte( $uid ) ) : array();
	return array( 'gf' => $gf, 'sl' => $sl, 'asp' => $asp, 'nt' => wp_create_nonce( 'mxkt_titel' ) );
}
function mxkt_interview_html() {
	$nm = esc_html( mxkt_name() );
	return '<div class="mxhz-iv" id="mxnm-iv"><button type="button" class="mxnm-b zwei" id="mxnm-ig">🧑‍🏫 ' . $nm . ' fragt dich nach deinem Traum</button><p class="mxnm-k" id="mxnm-ik" style="display:none">✓ Deine Antworten stehen jetzt im Traumtagebuch-Eintrag. Die Überschrift hat ' . $nm . ' vorgeschlagen, du kannst alles links noch ändern.</p>'
		. '<div id="mxnm-tf" style="display:none"><p class="mxnm-k"><b>Möchtest du noch tiefer gehen?</b> ' . $nm . ' kann dir noch eine Frage zu deinem Traum stellen.</p><button type="button" class="mxnm-b zwei" id="mxnm-itb">🔍 ' . $nm . ' fragt tiefer nach</button></div>'
		. '<div class="mxhz-ib" id="mxnm-itx"><p class="mxnm-k"><b>' . $nm . ':</b> <span id="mxnm-itq"></span></p><textarea id="mxnm-ita" rows="3" placeholder="Deine Antwort"></textarea><div class="mxnm-tr"><button type="button" class="mxnm-b" id="mxnm-its">Antwort übernehmen</button></div></div>'
		. '<div class="mxhz-ib"><p class="mxnm-k"><b>' . $nm . ':</b> <span id="mxnm-iq"></span></p><div id="mxnm-ia"></div><small class="mxk-small" id="mxnm-ip"></small>'
		. '<div class="mxnm-tr"><button type="button" class="mxnm-b" id="mxnm-in">Weiter</button><button type="button" class="mxnm-b zwei" id="mxnm-ix">Überspringen</button></div></div><div id="mxnm-hx"></div></div>';
}
// Luna schlägt eine Überschrift für den Traum vor (die Person kann sie ändern)
add_action( 'wp_ajax_mxkt_titel', function () {
	check_ajax_referer( 'mxkt_titel' ); if ( ! mxkt_ok() ) { wp_send_json_error( 'Kein Zugriff.' ); }
	$t = mb_substr( trim( sanitize_textarea_field( wp_unslash( $_POST['t'] ?? '' ) ) ), 0, 3000 ); if ( mb_strlen( $t ) < 3 ) { wp_send_json_error( 'Zu wenig Text.' ); }
	$fallback = function ( $x ) { $w = preg_split( '/\s+/u', trim( preg_replace( '/[^\p{L}\p{N}\s]/u', ' ', $x ) ) ); return mb_substr( implode( ' ', array_slice( (array) $w, 0, 4 ) ), 0, 60 ); };
	if ( ! function_exists( 'mxw_claude' ) ) { wp_send_json_success( $fallback( $t ) ); }
	$uid = get_current_user_id(); $d = current_time( 'Y-m-d' ); $z = get_user_meta( $uid, 'mxkl_titel', true ); $z = is_array( $z ) && ( $z[0] ?? '' ) === $d ? $z : array( $d, 0 );
	if ( (int) $z[1] >= 20 ) { wp_send_json_success( $fallback( $t ) ); }
	$sys = 'Du gibst einem Traum eine passende Überschrift. Höchstens 5 Wörter, Deutsch, bildhaft und neutral, ohne Anführungszeichen, ohne Punkt, ohne Deutung. Antworte nur mit der Überschrift.';
	$r = mxw_claude( $sys, array( array( 'role' => 'user', 'content' => $t ) ), 40, 'klartraum' );
	if ( ! $r[0] ) { wp_send_json_success( $fallback( $t ) ); }
	$z[1]++; update_user_meta( $uid, 'mxkl_titel', $z ); $ti = trim( (string) $r[1], " \t\n\r\0\x0B\"'„“.”" ); wp_send_json_success( '' !== $ti ? mb_substr( $ti, 0, 60 ) : $fallback( $t ) );
} );

// ---- Schritt 5a (1.649.0): Klarheits-Ton (Anker tagsüber, leise im zweiten Nachtfenster) ----
// Der Klartraum-Ton aus der Frequenz-Mediathek (Kategorie "Luzides Träumen", direkte Audiodatei). Leer, wenn keiner da ist.
function mxkt_ton_url() {
	return function_exists( 'mxkt2_spur_url' ) ? mxkt2_spur_url() : ''; // seit 1.835.0: ein eigener kurzer Signalton, kein Beat und keine Frequenz
}
add_action( 'admin_post_mxkt_anker', function () {
	mxkt_post_ok(); $d = current_time( 'Y-m-d' ); $l = mxkt_log(); $l[ $d ]['_anker'] = (int) ( $l[ $d ]['_anker'] ?? 0 ) + 1; mxkt_log_save( $l );
	mxkt_zurueck( array( 'v' => 'heute', 't' => 'tag', 'm' => 'ankerok' ) );
} );
function mxkt_ton_html( $modus ) {
	$u = mxkt_ton_url(); if ( '' === $u ) { return ''; }
	if ( 'kompakt' === $modus ) {
		$l = mxkt_log(); $n = 0; for ( $i = 0; $i < 7; $i++ ) { $n += (int) ( $l[ wp_date( 'Y-m-d', current_time( 'timestamp' ) - $i * DAY_IN_SECONDS ) ]['_anker'] ?? 0 ); }
		return '<style>.mxkt-ank{display:flex;gap:8px;flex-wrap:wrap;margin-top:8px}.mxkt-ank>*{flex:1 1 150px;margin:0}.mxkt-ank .mxnm-b{width:100%;padding:10px 12px;font-size:.9rem}</style><div class="mxhz-ton" data-min="5" data-vol="0.7" data-gap="9"><p class="mxnm-k">5 Minuten Ton, dabei das Gefühl „Ich bin klar, ich bin wach“ halten.</p>'
			. '<audio preload="auto" src="' . esc_url( $u ) . '"></audio><div class="mxkt-ank"><button type="button" class="mxnm-b zwei ton" data-t="▶ Ton starten">▶ Ton starten</button>'
			. mxkt_form( 'mxkt_anker', array(), '✓ Anker gesetzt (' . $n . ')', 'mxnm-b' ) . '</div></div>';
	}
	if ( 'tag' === $modus ) {
		$l = mxkt_log(); $n = 0; for ( $i = 0; $i < 7; $i++ ) { $n += (int) ( $l[ wp_date( 'Y-m-d', current_time( 'timestamp' ) - $i * DAY_IN_SECONDS ) ]['_anker'] ?? 0 ); }
		return '<div class="mxhz-ton" data-min="5" data-vol="0.7" data-gap="9"><b>🔔 Klarheits-Anker</b><p class="mxnm-k">Der Ton erklingt 5 Minuten lang alle paar Sekunden. Halte dabei das Gefühl „Ich bin klar, ich bin wach“. So verbindet sich der Ton mit dem Gefühl. Nachts spielst du ihn dann leise im zweiten Fenster. Das ist ein Übungsweg, der sich an Forschung anlehnt.</p>'
			. '<audio preload="auto" src="' . esc_url( $u ) . '"></audio><button type="button" class="mxnm-b zwei ton" data-t="▶ Ton starten (5 Min.)">▶ Ton starten (5 Min.)</button>'
			. mxkt_form( 'mxkt_anker', array(), '✓ Anker gesetzt (' . $n . ' diese Woche)', 'mxnm-b' ) . '</div>';
	}
	return '<div class="mxhz-ton" data-min="20" data-vol="0.25" data-gap="60"><b>🔈 Dein Klarheits-Ton</b><p class="mxnm-k">Im zweiten Fenster leise, so dass du ihn gerade noch hörst. Er erklingt etwa einmal pro Minute, 20 Minuten lang, und schaltet sich selbst ab.</p><audio preload="auto" src="' . esc_url( $u ) . '"></audio><button type="button" class="mxnm-b zwei ton" data-t="🔈 Ton leise starten">🔈 Ton leise starten</button></div>';
}

// ---- Schritt 5b (1.650.0): Gemeinsames Zielsymbol und Mondphasen-Nächte ----
function mxkt_zsymbole() {
	$w = '<path d="M6 %d q6 -8 13 0 t13 0 t13 0 t13 0"/>';
	return array(
		'schluessel' => array( 'ein Schlüssel', '<circle cx="22" cy="22" r="12"/><circle cx="22" cy="22" r="4"/><path d="M31 31 L54 54 M44 44 l6 -6 M49 49 l5 -5"/>' ),
		'spiegel'    => array( 'ein Spiegel', '<ellipse cx="32" cy="27" rx="16" ry="20"/><ellipse cx="32" cy="27" rx="11" ry="15"/><path d="M32 47 V58 M23 58 H41 M24 18 q3 -5 8 -6"/>' ),
		'schmetterling' => array( 'ein Schmetterling', '<path d="M32 22 C22 4 4 10 9 27 C12 35 24 36 32 32 C40 36 52 35 55 27 C60 10 42 4 32 22 Z"/><path d="M32 32 C24 38 14 44 20 55 C26 58 31 47 32 38 C33 47 38 58 44 55 C50 44 40 38 32 32 Z"/><path d="M32 22 V14 M32 14 q-3 -6 -8 -7 M32 14 q3 -6 8 -7"/>' ),
		'wasser'     => array( 'Wasser', sprintf( $w, 26 ) . sprintf( $w, 38 ) . sprintf( $w, 50 ) . '<path d="M32 4 C27 11 26 15 32 19 C38 15 37 11 32 4 Z"/>' ),
		'tuer'       => array( 'eine Tür', '<path d="M17 57 V15 Q17 8 24 8 H40 Q47 8 47 15 V57 M10 57 H54"/><path d="M25 18 H39 M25 26 H39"/><circle cx="40" cy="38" r="2.4"/>' ),
		'kerze'      => array( 'eine Kerze', '<rect x="25" y="29" width="14" height="26" rx="2"/><path d="M32 6 C25 15 25 22 32 27 C39 22 39 15 32 6 Z M32 27 V29 M18 55 H46"/>' ),
		'treppe'     => array( 'eine Treppe', '<path d="M8 56 H20 V44 H32 V32 H44 V20 H56 M8 56 V62 M20 56 V62 M32 44 V62 M44 32 V62"/><circle cx="52" cy="10" r="3"/>' ),
		'vogel'      => array( 'ein Vogel', '<path d="M6 34 C15 22 26 22 32 33 C38 22 49 22 58 34 C49 31 40 33 32 44 C24 33 15 31 6 34 Z"/><path d="M32 33 V46"/>' ),
		'baum'       => array( 'ein Baum', '<path d="M32 6 C19 6 12 20 20 29 C11 33 15 46 28 44 V57 M36 57 V44 C49 46 53 33 44 29 C52 20 45 6 32 6 Z M26 57 H38 M32 44 V30 M32 36 l-6 -5 M32 32 l6 -5"/>' ),
		'stern'      => array( 'ein Stern', '<path d="M32 5 L39 24 L59 25 L43 38 L49 58 L32 46 L15 58 L21 38 L5 25 L25 24 Z"/><circle cx="32" cy="32" r="4"/>' ),
		'kompass'    => array( 'ein Kompass', '<circle cx="32" cy="32" r="25"/><circle cx="32" cy="32" r="21"/><path d="M32 13 L38 32 L32 51 L26 32 Z M26 32 H38 M32 5 V9 M32 55 V59 M5 32 H9 M55 32 H59"/>' ),
		'bruecke'    => array( 'eine Brücke', '<path d="M5 44 Q32 12 59 44 M5 44 H59 M15 34 V44 M23 28 V44 M32 25 V44 M41 28 V44 M49 34 V44"/><path d="M5 53 q6 -4 13 0 t13 0 t13 0 t13 0"/>' ),
	);
}
// Pro Freitag ein Symbol: in Runden von 12 Wochen, jedes Symbol genau einmal, jede Runde neu gemischt
function mxkt_zsym_key( $tag ) {
	$l = array_keys( mxkt_zsymbole() ); $n = count( $l ); $w = (int) floor( strtotime( $tag . ' 12:00' ) / ( 7 * DAY_IN_SECONDS ) ); $r = intdiv( $w, $n ); $pos = $w - $r * $n;
	usort( $l, function ( $a, $b ) use ( $r ) { return crc32( 'mx' . $r . $a ) <=> crc32( 'mx' . $r . $b ); } );
	return $l[ $pos ];
}
function mxkt_zsym( $tag ) { $l = mxkt_zsymbole(); return $l[ mxkt_zsym_key( $tag ) ][0]; }
function mxkt_zsym_svg( $tag, $gross = false ) {
	$l = mxkt_zsymbole(); $k = mxkt_zsym_key( $tag );
	return '<svg class="mxhz-sv' . ( $gross ? ' gross' : '' ) . '" viewBox="0 0 64 64" role="img" aria-label="' . esc_attr( $l[ $k ][0] ) . '" fill="none" stroke="#e8c874" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">' . $l[ $k ][1] . '</svg>';
}
// Freitag der gerade vergangenen Nacht, solange es Samstag oder Sonntag ist (Zeit des Geräts: Zeit der Website als Grundlage)
function mxkt_zsym_letzte() { $h = current_time( 'Y-m-d' ); $w = (int) wp_date( 'w', strtotime( $h . ' 12:00' ) ); return 6 === $w ? wp_date( 'Y-m-d', strtotime( $h . ' 12:00' ) - DAY_IN_SECONDS ) : ( 0 === $w ? wp_date( 'Y-m-d', strtotime( $h . ' 12:00' ) - 2 * DAY_IN_SECONDS ) : '' ); }
add_action( 'admin_post_mxkt_zsym', function () {
	mxkt_post_ok(); $t = mxkt_zsym_letzte(); $w = sanitize_key( $_POST['w'] ?? '' ); $uid = get_current_user_id(); $m = get_user_meta( $uid, 'mxkl_zsym', true ); $m = is_array( $m ) ? $m : array();
	if ( '' !== $t && in_array( $w, array( 'ja', 'nein' ), true ) && ! isset( $m[ $t ] ) ) {
		$m[ $t ] = $w; update_user_meta( $uid, 'mxkl_zsym', array_slice( $m, -12, null, true ) );
		$z = get_option( 'mxkt_zsym_z', array() ); $z = is_array( $z ) ? $z : array(); $z[ $t ][ $w ] = (int) ( $z[ $t ][ $w ] ?? 0 ) + 1; krsort( $z ); update_option( 'mxkt_zsym_z', array_slice( $z, 0, 12, true ), false );
	}
	mxkt_zurueck( array( 'v' => 'heute', 'm' => 'symok', 't' => 'gn' ) );
} );
function mxkt_zsym_html( $tag ) {
	$h = '<div class="mxhz-zs mxhz-zg"><b>🎯 Zielsymbol dieser Nacht</b><button type="button" class="mxhz-sb" onclick="this.parentNode.querySelector(\'.mxhz-sx\').classList.add(\'on\')" aria-label="Symbol groß ansehen">' . mxkt_zsym_svg( $tag ) . '</button><span class="mxhz-sn">' . esc_html( ucfirst( mxkt_zsym( $tag ) ) ) . '</span><span class="mxnm-k">Alle, die dabei sind, nehmen dasselbe Symbol mit in den Schlaf. Stell es dir beim Einschlafen vor und halte im Traum danach Ausschau. Das Symbol ist der Wecker für deine Klarheit. Tippe auf das Symbol, um es dir einzuprägen.</span><div class="mxhz-sx" onclick="this.classList.remove(\'on\')">' . mxkt_zsym_svg( $tag, true ) . '<p>' . esc_html( ucfirst( mxkt_zsym( $tag ) ) ) . '</p><small>Tippen zum Schließen</small></div></div>';
	$t = mxkt_zsym_letzte(); if ( '' === $t ) { return $h; }
	$m = get_user_meta( get_current_user_id(), 'mxkl_zsym', true ); $m = is_array( $m ) ? $m : array(); $z = get_option( 'mxkt_zsym_z', array() ); $ja = (int) ( $z[ $t ]['ja'] ?? 0 ); $ne = (int) ( $z[ $t ]['nein'] ?? 0 );
	$h .= '<div class="mxhz-zs"><b>Letzte Nacht: ' . esc_html( mxkt_zsym( $t ) ) . '</b>';
	if ( isset( $m[ $t ] ) ) { $h .= '<span class="mxnm-k">Du hast eingetragen: ' . ( 'ja' === $m[ $t ] ? 'gesehen' : 'nicht gesehen' ) . '.</span>'; }
	else { $h .= '<span class="mxnm-k">Ist dir das Symbol im Traum begegnet?</span><div class="mxnm-tr">' . mxkt_form( 'mxkt_zsym', array( 'w' => 'ja' ), 'Ja, gesehen', 'mxnm-b' ) . mxkt_form( 'mxkt_zsym', array( 'w' => 'nein' ), 'Nein', 'mxnm-b zwei' ) . '</div>'; }
	if ( $ja + $ne >= 3 ) { $h .= '<span class="mxnm-k">Gemeinsam: ' . $ja . ' von ' . ( $ja + $ne ) . ' Träumenden haben es gesehen.</span>'; }
	return $h . '</div>';
}
// Mondphasen-Nächte der nächsten 14 Tage: ein Ritual zum Mitmachen, keine wissenschaftlich belegte Wirkung
function mxkt_mond_html() {
	if ( ! function_exists( 'mxtr_mond' ) ) { return ''; }
	$tp = array( '🌑' => 'Absicht für die nächsten Wochen aufschreiben', '🌒' => 'Neu starten: eine Technik frisch beginnen', '🌓' => 'Dranbleiben, auch wenn es zäh ist', '🌔' => 'Aufbauen: Doppelfenster ausprobieren', '🌕' => 'Intensive Nacht: Zielsymbol oder FLUX-Nacht', '🌖' => 'Träume auswerten und danken', '🌗' => 'Loslassen: Muster in „Meine Nacht-Muster“ ansehen', '🌘' => 'Ruhe, nur Traumtagebuch führen' );
	$z = ''; $heute = current_time( 'Y-m-d' );
	for ( $i = 0; $i < 14; $i++ ) { $d = wp_date( 'Y-m-d', strtotime( $heute . ' 12:00' ) + $i * DAY_IN_SECONDS ); $m = mxtr_mond( $d ); $k = mb_substr( $m, 0, 1 ); $z .= '<li><b>' . esc_html( wp_date( 'D j.n.', strtotime( $d . ' 12:00' ) ) ) . '</b> ' . esc_html( $m ) . ( isset( $tp[ $k ] ) ? ' · ' . esc_html( $tp[ $k ] ) : '' ) . '</li>'; }
	return '<details class="mxhz-mo"><summary>🌙 Mondphasen-Nächte (14 Tage)</summary><ul>' . $z . '</ul><p class="mxk-small">Ein Ritual zum Mitmachen.</p></details>';
}

// ---- Schritt 5c (1.651.0): Sperrbildschirm „Träume ich?“ als Bild zum Speichern (wird im Browser gezeichnet) ----
function mxkt_lock_html() {
	return '<div class="mxhz-ton"><b>📱 Sperrbildschirm „Träume ich?“</b><p class="mxnm-k">Jedes Mal, wenn du aufs Handy schaust, ein Reality Check. Bild erstellen und als Hintergrund setzen.</p>'
		. '<select id="mxnm-ls" aria-label="Stil"><option value="nacht">Nachthimmel mit Gold</option><option value="gold">Dunkel mit warmem Gold</option><option value="klar">Tiefblau mit hellem Licht</option></select>'
		. '<button type="button" class="mxnm-b zwei" id="mxnm-lk">⬇ Bild erstellen</button></div>';
}

// Luna fragt mit der KI tiefer nach (eine Frage pro Klick, höchstens 10 am Tag)
add_action( 'wp_ajax_mxkt_tiefer', function () {
	check_ajax_referer( 'mxkt_tiefer' ); if ( ! mxkt_ok() ) { wp_send_json_error( 'Kein Zugriff.' ); }
	if ( ! function_exists( 'mxw_claude' ) ) { wp_send_json_error( 'Die KI-Verbindung ist nicht aktiv.' ); }
	$uid = get_current_user_id(); $d = current_time( 'Y-m-d' ); $z = get_user_meta( $uid, 'mxkl_tiefer', true ); $z = is_array( $z ) && ( $z[0] ?? '' ) === $d ? $z : array( $d, 0 );
	if ( (int) $z[1] >= 10 ) { wp_send_json_error( 'Für heute reicht es mit den Nachfragen. Morgen wieder.' ); }
	$t = mb_substr( trim( sanitize_textarea_field( wp_unslash( $_POST['t'] ?? '' ) ) ), 0, 3000 ); if ( mb_strlen( $t ) < 5 ) { wp_send_json_error( 'Schreib bitte erst etwas.' ); }
	$sys = 'Du bist ' . mxkt_name() . ', eine warme, klare Klartraum-Lehrerin. Die Schülerin erinnert sich gerade an einen Traum (Erinnerungs-Interview). Stelle genau EINE kurze Nachfrage auf Deutsch (höchstens 20 Wörter), die ihr hilft, mehr zu erinnern: nach Sinneseindrücken, Körperempfindungen, Details, Übergängen, Gesprächen oder Seltsamem, das sie noch nicht genannt hat. Keine Deutung, keine Bewertung, kein Lob, keine Einleitung. Nur die Frage.';
	$r = mxw_claude( $sys, array( array( 'role' => 'user', 'content' => "Bisher erinnert:\n" . $t ) ), 120, 'klartraum' ); if ( ! $r[0] ) { wp_send_json_error( $r[1] ); }
	$z[1]++; update_user_meta( $uid, 'mxkl_tiefer', $z ); wp_send_json_success( mb_substr( trim( (string) $r[1] ), 0, 300 ) );
} );
