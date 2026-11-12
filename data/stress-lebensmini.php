<?php
/**
 * Ruhepol: Mini-Übungen (je rund 1 Minute) für die Lebensbereiche. Jeden Tag kommt eine davon dazu, passend zu den
 * Bereichen, die jemand im Check gewählt hat. Nur Daten. Aufbau wie in mxsb_bib().
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function mxsb_bib_lebensmini() {
	$m = array(); $tz = array( 'm', 't', 'a' ); $mt = array( 'm', 't' ); $ta = array( 't', 'a' ); $a = array( 'a' ); $ma = array( 'm', 'a' );
	$L = function ( $b, $id, $s, $titel, $zeit, $tags, $st, $mit = '' ) use ( &$m ) {
		$x = array( 'b' => $b );
		if ( '' !== $mit ) { $x['mit'] = $mit; }
		$m[ 'lm_' . $b . '_' . $id ] = array( $s, $titel, '1 Min.', 1, $zeit, $tags, 1, $st, 'u', '' === $mit, $x );
	};

	// ---------------- Partnerschaft
	$L( 'partner', 'danke', 'e', 'Ein Danke aussprechen', $tz, array( 'p_naehe', 'rueckzug' ), array( 'Such eine Kleinigkeit, für die du deinem Partner oder deiner Partnerin heute dankbar bist.', 'Sag es ihm oder ihr laut oder schreib es in einer Nachricht.' ), 'partner' );
	$L( 'partner', 'atem', 'n', 'Atmen vor dem Gespräch', $tz, array( 'p_streit', 'konflikt' ), array( 'Bevor du etwas Schwieriges ansprichst: 3 lange Ausatmer.', 'Spür deine Füße am Boden und beginne erst dann.' ) );
	$L( 'partner', 'blick', 'e', 'Ruhiger Blick', $ma, array( 'p_naehe', 'p_eifer' ), array( 'Schau deinen Partner oder deine Partnerin für ein paar Atemzüge ruhig an.', 'Lächle, wenn es sich stimmig anfühlt.' ), 'partner' );
	$L( 'partner', 'frage', 'e', 'Eine echte Frage stellen', $tz, array( 'p_naehe', 'rueckzug' ), array( 'Frag: „Was war heute das Schönste für dich?“', 'Hör eine Minute zu, ohne etwas zu bewerten.' ), 'partner' );
	$L( 'partner', 'pause', 'n', 'Pause vor der Antwort', $tz, array( 'p_streit', 'konflikt' ), array( 'Wenn dich etwas trifft, atme einmal lang aus, bevor du antwortest.', 'Sag dann nur einen ruhigen Satz.' ) );
	$L( 'partner', 'erwartung', 'm', 'Erwartung prüfen', $mt, array( 'p_erwart', 'erwartung' ), array( 'Frag dich: Was erwarte ich gerade von meinem Partner oder meiner Partnerin?', 'Weiß er oder sie das überhaupt? Überleg, wie du es freundlich aussprechen könntest.' ) );
	$L( 'partner', 'aufgabe', 'm', 'Eine Aufgabe abgeben', $mt, array( 'p_aufgaben', 'viel' ), array( 'Such eine Aufgabe, die jemand anderes übernehmen könnte.', 'Formuliere die Bitte in einem Satz: „Kannst du … übernehmen?“' ) );
	$L( 'partner', 'beruehrung', 'e', 'Kurze Berührung', $ma, array( 'p_naehe', 'rueckzug' ), array( 'Leg kurz die Hand auf den Arm oder die Schulter deines Partners oder deiner Partnerin.', 'Atme dabei ruhig aus.' ), 'partner' );
	$L( 'partner', 'eifer', 'e', 'Eifersucht spüren', $ta, array( 'p_eifer', 'sorgen' ), array( 'Leg eine Hand auf die Brust und benenne das Gefühl: „Da ist Eifersucht.“', 'Frag dich: Was brauche ich gerade? Sicherheit, Nähe, Zeit?' ) );
	$L( 'partner', 'ich', 's', 'Mein eigener Raum', $ta, array( 'p_naehe', 'viel' ), array( 'Frag dich: Was tut mir gut, unabhängig von meinem Partner oder meiner Partnerin?', 'Plane dafür heute eine kleine Sache ein.' ) );
	$L( 'partner', 'zukunft', 'e', 'Ein gemeinsamer Wunsch', $a, array( 'p_naehe', 'sorgen' ), array( 'Denk an etwas Kleines, auf das ihr euch gemeinsam freuen könnt.', 'Sag es heute Abend laut oder schreib es auf.' ), 'partner' );
	$L( 'partner', 'abschied', 'e', 'Freundlich auseinandergehen', $mt, array( 'p_streit', 'konflikt' ), array( 'Verabschiede dich heute bewusst: Blick, Wort, kurze Berührung.', 'So nimmst du keinen Groll mit in den Tag.' ), 'partner' );
	$L( 'partner', 'trauer', 'e', 'Dem Schmerz Raum geben', $ta, array( 'p_trennung', 'traurig' ), array( 'Leg eine Hand auf deine Brust.', 'Sag dir: „Es tut weh, und das darf sein.“ Atme drei Mal lang aus.' ) );
	$L( 'partner', 'dank_ich', 's', 'Das war gut, was ich getan habe', $a, array( 'p_streit', 'p_erwart' ), array( 'Such eine Sache in deiner Beziehung, die du heute gut gemacht hast.', 'Sag dir: „Das war gut so.“' ) );

	// ---------------- Beruf und Arbeit
	$L( 'beruf', 'kopf', 'm', 'Eine Aufgabe, ein Fokus', $mt, array( 'b_zeit', 'zeitdruck', 'viel' ), array( 'Wähle die eine Aufgabe, die jetzt zählt.', 'Schließ andere Fenster oder leg das Handy weg, für ein paar Minuten.' ) );
	$L( 'beruf', 'schultern', 'k', 'Schultern lockern', $mt, array( 'b_zeit', 'b_unter', 'viel' ), array( 'Zieh die Schultern hoch zu den Ohren und lass sie mit dem Ausatmen fallen.', 'Wiederhole das fünf Mal.' ) );
	$L( 'beruf', 'mail', 'n', 'Atmen vor der Nachricht', $mt, array( 'b_kollegen', 'konflikt' ), array( 'Bevor du eine schwierige Nachricht abschickst: 3 lange Ausatmer.', 'Lies sie noch einmal und mach sie freundlicher.' ) );
	$L( 'beruf', 'feierabend', 'r', 'Feierabend-Ritual', $a, array( 'b_ueberstunden', 'gruebeln' ), array( 'Schreib auf, was morgen als Erstes dran ist.', 'Klapp den Laptop zu und sag: „Für heute ist es genug.“' ) );
	$L( 'beruf', 'fenster', 'n', 'Blick in die Ferne', $mt, array( 'b_zeit', 'zeitdruck' ), array( 'Schau eine Minute aus dem Fenster oder in die Weite.', 'Lass die Augen weich werden und atme lang aus.' ) );
	$L( 'beruf', 'nein', 's', 'Ein ruhiges Nein üben', $mt, array( 'viel', 'b_unter', 'b_ueberstunden' ), array( 'Formuliere für dich einen Satz: „Das schaffe ich heute nicht, ich kann es morgen tun.“', 'Sprich ihn einmal laut aus.' ) );
	$L( 'beruf', 'pause', 'r', 'Echte Pause', $mt, array( 'b_zeit', 'b_ueberstunden', 'viel' ), array( 'Steh auf, trink ein Glas Wasser und geh ein paar Schritte, ohne aufs Handy zu schauen.' ) );
	$L( 'beruf', 'gut', 'e', 'Was heute gelungen ist', $a, array( 'b_job', 'gruebeln', 'b_unter' ), array( 'Schreib eine Sache auf, die dir heute bei der Arbeit gelungen ist.', 'Auch Kleines zählt.' ) );
	$L( 'beruf', 'kollege', 'e', 'Ein freundliches Wort', $mt, array( 'b_kollegen', 'konflikt' ), array( 'Sag jemandem bei der Arbeit etwas Nettes oder bedank dich für etwas.' ), 'jemand' );
	$L( 'beruf', 'prio', 'm', 'Die wichtigste Sache', $mt, array( 'b_zeit', 'viel', 'zeitdruck' ), array( 'Frag dich: Was passiert, wenn das hier heute nicht fertig wird?', 'Streich dafür eine Sache von der Liste.' ) );
	$L( 'beruf', 'sorge', 'm', 'Job-Sorge aufschreiben', $ta, array( 'b_job', 'sorgen', 'gruebeln' ), array( 'Schreib die Sorge in einem Satz auf.', 'Schreib dazu: Was ist der nächste kleine Schritt, den ich tun kann?' ) );
	$L( 'beruf', 'grenze', 's', 'Eine Grenze setzen', $ta, array( 'b_ueberstunden', 'b_unter' ), array( 'Leg für heute eine Uhrzeit fest, zu der du Feierabend machst.', 'Sag sie dir einmal laut.' ) );
	$L( 'beruf', 'stand', 'k', 'Im Stehen weitermachen', $mt, array( 'b_zeit', 'viel' ), array( 'Steh für die nächsten Minuten bei der Arbeit auf, die Füße fest am Boden.', 'Spür, wie du dabei wacher wirst.' ) );
	$L( 'beruf', 'wert', 's', 'Mein Wert hängt nicht an der Arbeit', $ta, array( 'b_job', 'b_unter', 'traurig' ), array( 'Sag dir: „Ich bin mehr als meine Arbeit.“', 'Nenne eine Sache, die dich ausmacht und mit dem Beruf nichts zu tun hat.' ) );

	// ---------------- Familie und Kinder
	$L( 'familie', 'atem', 'n', 'Ein Atemzug für dich', $tz, array( 'f_kinder', 'viel', 'erschoepft' ), array( 'Atme einmal tief ein und lang aus, bevor du auf die nächste Anfrage reagierst.' ) );
	$L( 'familie', 'umarmung', 'e', 'Kurz in den Arm nehmen', $tz, array( 'f_kinder', 'f_streit' ), array( 'Nimm ein Familienmitglied kurz in den Arm.', 'Atme dabei aus und spür die Nähe.' ), 'jemand' );
	$L( 'familie', 'hilfe', 'm', 'Um Hilfe bitten', $mt, array( 'f_zeit', 'viel', 'erschoepft' ), array( 'Such eine Aufgabe, bei der dir jemand helfen könnte.', 'Formuliere die Bitte klar und freundlich.' ) );
	$L( 'familie', 'ruhe', 'r', 'Eine Minute für dich', $tz, array( 'f_zeit', 'erschoepft' ), array( 'Zieh dich kurz zurück, auch nur ins Bad.', 'Schließ die Augen und atme lang aus.' ) );
	$L( 'familie', 'gut', 'e', 'Heute hat es geklappt', $a, array( 'f_kinder', 'f_pflege' ), array( 'Such eine Sache, die heute in der Familie gut gelaufen ist.', 'Sag dir: „Ich mache das gut genug.“' ) );
	$L( 'familie', 'pflege', 's', 'Ich darf auch an mich denken', $ta, array( 'f_pflege', 'f_eltern', 'erschoepft' ), array( 'Sag dir: „Ich kann nur gut für andere sorgen, wenn ich auch für mich sorge.“', 'Plane eine kleine Sache nur für dich ein.' ) );
	$L( 'familie', 'streit', 'n', 'Aus dem Streit aussteigen', $tz, array( 'f_streit', 'konflikt' ), array( 'Wenn es laut wird: einmal lang ausatmen und die Stimme senken.', 'Sag: „Ich komme gleich wieder darauf zurück.“' ) );
	$L( 'familie', 'ordnung', 'm', 'Nur das Nötigste', $mt, array( 'f_zeit', 'zeitdruck', 'viel' ), array( 'Streich heute eine Aufgabe, die nicht nötig ist.', 'Atme aus und sag dir: „Das reicht für heute.“' ) );
	$L( 'familie', 'zuhoeren', 'e', 'Eine Minute zuhören', $tz, array( 'f_kinder', 'f_eltern' ), array( 'Hör einem Familienmitglied eine Minute lang zu, ohne zu unterbrechen oder zu lösen.' ), 'jemand' );
	$L( 'familie', 'lachen', 'e', 'Etwas Leichtes', $tz, array( 'f_kinder', 'erschoepft' ), array( 'Mach etwas Kleines Albernes mit deiner Familie: eine Grimasse, ein Lied, ein Wortspiel.' ), 'jemand' );
	$L( 'familie', 'eltern', 'e', 'Ein Gruß an die Eltern', $ta, array( 'f_eltern', 'f_pflege' ), array( 'Schick deinen Eltern eine kurze, freundliche Nachricht.', 'Mehr braucht es heute nicht.' ), 'jemand' );
	$L( 'familie', 'fuesse', 'k', 'Füße spüren', $tz, array( 'f_kinder', 'viel' ), array( 'Spür, wie deine Füße den Boden berühren.', 'Atme aus und lass die Schultern sinken.' ) );
	$L( 'familie', 'erwartung', 's', 'Gut genug', $ta, array( 'f_kinder', 'f_zeit' ), array( 'Sag dir: „Ich muss nicht perfekt sein. Gut genug ist genug.“' ) );
	$L( 'familie', 'abend', 'r', 'Der letzte Moment des Tages', $a, array( 'erschoepft', 'f_zeit' ), array( 'Setz dich kurz hin, bevor du ins Bett gehst.', 'Atme dreimal lang aus und lass den Tag los.' ) );

	// ---------------- Freunde und Soziales
	$L( 'freunde', 'nachricht', 'e', 'Eine kurze Nachricht', $tz, array( 'fr_einsam', 'rueckzug' ), array( 'Schreib einem Menschen, an den du heute denkst, eine kurze Nachricht.', 'Ein Satz genügt.' ), 'jemand' );
	$L( 'freunde', 'dank', 'e', 'Danke sagen', $tz, array( 'fr_einsam', 'fr_konflikt' ), array( 'Bedank dich bei jemandem für etwas Konkretes.' ), 'jemand' );
	$L( 'freunde', 'vergleich', 'm', 'Vergleich bemerken', $tz, array( 's_vergleich', 'anspruch' ), array( 'Wenn du dich mit jemandem vergleichst: Sag innerlich „Vergleich“.', 'Nenne dann eine Sache, die in deinem Leben für dich passt.' ) );
	$L( 'freunde', 'absage', 's', 'Absagen dürfen', $ta, array( 'fr_absagen', 'erwartung' ), array( 'Sag dir: „Ich darf Nein sagen, ohne mich schlecht zu fühlen.“', 'Formuliere eine freundliche Absage für dich.' ) );
	$L( 'freunde', 'einsam', 'e', 'Verbunden fühlen', $ta, array( 'fr_einsam', 'rueckzug' ), array( 'Denk an einen Menschen, bei dem du dich verbunden fühlst.', 'Spür das Gefühl für ein paar Atemzüge im Körper.' ) );
	$L( 'freunde', 'konflikt', 'm', 'Streit klären', $mt, array( 'fr_konflikt', 'konflikt' ), array( 'Frag dich: Was möchte ich der Person eigentlich sagen?', 'Schreib es in einem Satz ohne Vorwurf auf.' ) );
	$L( 'freunde', 'raus', 'k', 'Raus unter Menschen', $mt, array( 'fr_einsam', 'rueckzug' ), array( 'Geh kurz vor die Tür und grüße jemanden freundlich.' ), 'jemand' );
	$L( 'freunde', 'energie', 'm', 'Wer tut mir gut?', $ta, array( 'fr_konflikt', 'erwartung' ), array( 'Frag dich: Bei wem fühle ich mich leicht und ich selbst?', 'Plane, dieser Person bald eine Nachricht zu schicken.' ) );
	$L( 'freunde', 'lob', 'e', 'Ein ehrliches Kompliment', $tz, array( 'fr_einsam', 's_vergleich' ), array( 'Sag jemandem ein ehrliches Kompliment.' ), 'jemand' );
	$L( 'freunde', 'termin', 'm', 'Einen Termin vorschlagen', $tz, array( 'fr_einsam', 'rueckzug' ), array( 'Schlag jemandem ein kurzes Treffen vor, auch nur einen Spaziergang oder einen Anruf.' ), 'jemand' );
	$L( 'freunde', 'erwartung', 's', 'Weniger erwarten', $ta, array( 'erwartung', 'fr_absagen' ), array( 'Frag dich: Welche Erwartung an meine Freunde macht mich gerade unruhig?', 'Lass sie für heute los.' ) );
	$L( 'freunde', 'online', 'm', 'Eine Minute weniger scrollen', $tz, array( 's_vergleich', 'anspruch' ), array( 'Leg das Handy für eine Minute weg und spür, wie es sich anfühlt.' ) );
	$L( 'freunde', 'ich', 's', 'Ich bin genug', $ta, array( 's_vergleich', 'fr_einsam' ), array( 'Sag dir: „Ich bin genug, so wie ich bin.“', 'Atme dabei ruhig aus.' ) );
	$L( 'freunde', 'lachen', 'e', 'Etwas, das dich zum Lachen bringt', $ta, array( 'fr_einsam', 'rueckzug' ), array( 'Denk an einen Moment, in dem du mit Freunden gelacht hast.', 'Spür das Lächeln im Gesicht.' ) );

	// ---------------- Geld
	$L( 'geld', 'atem', 'n', 'Atmen bei Geldsorgen', $tz, array( 'g_sorge', 'sorgen' ), array( 'Atme 4 Sekunden ein und 6 Sekunden aus, fünf Mal.', 'Sag dir: „Ich gehe es Schritt für Schritt an.“' ) );
	$L( 'geld', 'zahl', 'm', 'Eine Zahl anschauen', $mt, array( 'g_ueberblick', 'g_sorge' ), array( 'Such dir eine einzige Zahl aus, die du heute klären willst.', 'Schreib sie auf, mehr nicht.' ) );
	$L( 'geld', 'schritt', 'm', 'Ein kleiner Schritt', $mt, array( 'g_ueberblick', 'viel' ), array( 'Frag dich: Was ist der kleinste Schritt, der mein Geld klarer macht?', 'Plane ihn mit Tag und Uhrzeit ein.' ) );
	$L( 'geld', 'dank', 'e', 'Was ich schon habe', $ta, array( 'g_sorge', 'sorgen' ), array( 'Nenne drei Dinge, die du hast und die nichts kosten oder die schon bezahlt sind.' ) );
	$L( 'geld', 'sorge', 'm', 'Sorge aufschreiben', $ta, array( 'g_sorge', 'sorgen' ), array( 'Schreib deine Geldsorge in einem Satz auf.', 'Schreib dazu: Was kann ich heute dafür tun? Was nicht?' ) );
	$L( 'geld', 'streit', 'n', 'Ruhig über Geld sprechen', $tz, array( 'g_streit', 'konflikt' ), array( 'Bevor du über Geld sprichst: 3 lange Ausatmer.', 'Beginn mit einem „Ich“-Satz: „Mir ist wichtig, dass …“' ) );
	$L( 'geld', 'vergleich', 's', 'Mein eigener Weg', $ta, array( 'g_sorge', 'g_ueberblick' ), array( 'Sag dir: „Ich vergleiche mich nicht mit den Finanzen anderer.“', 'Nenne eine Sache, die du finanziell gut gemacht hast.' ) );
	$L( 'geld', 'brief', 'm', 'Einen Brief öffnen', $mt, array( 'g_ueberblick', 'sorgen' ), array( 'Öffne heute einen Brief oder eine Nachricht, die du vor dir herschiebst.', 'Atme aus und lies sie in Ruhe.' ) );
	$L( 'geld', 'koerper', 'k', 'Anspannung im Bauch lösen', $tz, array( 'g_sorge', 'sorgen' ), array( 'Leg eine Hand auf den Bauch.', 'Atme in die Hand und lass die Bauchdecke weich werden.' ) );
	$L( 'geld', 'plan', 'm', 'Ein kleiner Spielraum', $mt, array( 'g_ueberblick', 'g_sorge' ), array( 'Überleg: Wo könntest du diese Woche einen kleinen Betrag sparen?', 'Schreib es auf.' ) );
	$L( 'geld', 'frage', 'm', 'Hilfe holen', $mt, array( 'g_sorge', 'g_ueberblick' ), array( 'Frag dich: Wer könnte mir bei diesem Thema helfen, zum Beispiel eine Beratungsstelle?', 'Schreib dir den Namen auf.' ) );
	$L( 'geld', 'wert', 's', 'Mein Wert ist kein Kontostand', $ta, array( 'g_sorge', 'traurig' ), array( 'Sag dir: „Mein Wert hängt nicht an meinem Geld.“', 'Atme ruhig aus.' ) );
	$L( 'geld', 'ruhe', 'r', 'Ruhe vor dem Schlafen', $a, array( 'g_sorge', 'sorgen' ), array( 'Schreib die Geldgedanken auf einen Zettel und leg ihn weg.', 'Sag dir: „Morgen schaue ich darauf.“' ) );
	$L( 'geld', 'dankbar', 'e', 'Eine gute Entscheidung', $ta, array( 'g_ueberblick', 'g_sorge' ), array( 'Erinnere dich an eine kluge Entscheidung, die du mit Geld getroffen hast.' ) );

	// ---------------- Gesundheit
	$L( 'gesundheit', 'atem', 'n', 'Atmen bei Sorge', $tz, array( 'ge_sorge', 'sorgen' ), array( 'Atme 4 Sekunden ein und 6 Sekunden aus, fünf Mal.', 'Spür, wie sich der Körper beim Ausatmen etwas weicher anfühlt.' ) );
	$L( 'gesundheit', 'scan', 'k', 'Körper durchspüren', $tz, array( 'ge_koerper', 'verspannt' ), array( 'Wandere mit der Aufmerksamkeit von den Füßen bis zum Kopf.', 'Nimm wahr, ohne etwas zu ändern.' ) );
	$L( 'gesundheit', 'schmerz', 'k', 'Sanft bewegen', $mt, array( 'ge_schmerz', 'verspannt' ), array( 'Bewege die Stelle, die sich verspannt anfühlt, ganz sanft in einem Bereich, der angenehm ist.', 'Stopp, wenn es unangenehm wird.' ) );
	$L( 'gesundheit', 'wasser', 'k', 'Ein Glas Wasser', $mt, array( 'ge_energie', 'erschoepft' ), array( 'Trink in Ruhe ein Glas Wasser.', 'Spür bei jedem Schluck, wie du ankommst.' ) );
	$L( 'gesundheit', 'licht', 'k', 'Tageslicht tanken', $mt, array( 'ge_energie', 'ge_schlaf' ), array( 'Geh kurz ans Fenster oder vor die Tür und schau in das Tageslicht.' ) );
	$L( 'gesundheit', 'schlaf', 'r', 'Schlaf vorbereiten', $a, array( 'ge_schlaf', 'schlaf' ), array( 'Dimm das Licht und leg das Handy weg.', 'Atme dreimal lang aus.' ) );
	$L( 'gesundheit', 'sorge', 'm', 'Sorge benennen', $ta, array( 'ge_sorge', 'sorgen' ), array( 'Sag dir: „Ich mache mir Sorgen um meine Gesundheit.“', 'Frag dich: Was kann ich heute dafür tun? Eine kleine Sache reicht.' ) );
	$L( 'gesundheit', 'dank', 'e', 'Danke an den Körper', $ta, array( 'ge_koerper', 'funktion' ), array( 'Leg eine Hand auf den Körper und nenne etwas, das er heute für dich geleistet hat.' ) );
	$L( 'gesundheit', 'pause', 'r', 'Kurz ausruhen', $mt, array( 'ge_energie', 'erschoepft' ), array( 'Lehn dich zurück und schließ die Augen für eine Minute.', 'Nichts muss in dieser Zeit erledigt werden.' ) );
	$L( 'gesundheit', 'strecken', 'k', 'Strecken', $mt, array( 'verspannt', 'ge_schmerz' ), array( 'Streck die Arme über den Kopf und atme tief ein.', 'Lass sie mit dem Ausatmen locker sinken.' ) );
	$L( 'gesundheit', 'fachhilfe', 'm', 'Fachliche Hilfe holen', $mt, array( 'ge_sorge', 'sorgen' ), array( 'Wenn dich etwas länger beschäftigt: Notiere deine Frage für ein Gespräch mit einer Fachperson.', 'Plane, den Termin zu machen.' ) );
	$L( 'gesundheit', 'gehen', 'k', 'Ein paar Schritte', $mt, array( 'ge_energie', 'erschoepft', 'funktion' ), array( 'Geh ein paar Schritte, in deinem Tempo.', 'Spür bei jedem Schritt den Boden.' ) );
	$L( 'gesundheit', 'geduld', 's', 'Geduld mit mir', $ta, array( 'ge_energie', 'ge_schmerz' ), array( 'Sag dir: „Mein Körper darf sich Zeit nehmen.“' ) );
	$L( 'gesundheit', 'warm', 'r', 'Wärme', $a, array( 'ge_schlaf', 'verspannt' ), array( 'Wärm deine Hände aneinander oder trink etwas Warmes.', 'Spür die Wärme und lass die Schultern sinken.' ) );

	// ---------------- Haushalt und Alltag
	$L( 'haushalt', 'ein', 'm', 'Nur eine Ecke', $tz, array( 'h_viel', 'h_ordnung', 'viel' ), array( 'Räum nur eine einzige kleine Fläche auf, zum Beispiel einen Tisch.', 'Schau sie danach kurz an.' ) );
	$L( 'haushalt', 'zeit', 'm', 'Zwei-Minuten-Aufgabe', $tz, array( 'h_viel', 'viel' ), array( 'Such eine Aufgabe, die weniger als zwei Minuten dauert, und erledige sie jetzt.' ) );
	$L( 'haushalt', 'laut', 'n', 'Lärm abschwächen', $tz, array( 'h_laut', 'reiz' ), array( 'Atme lang aus und lass die Schultern sinken.', 'Schließ die Augen oder setz Kopfhörer auf und nimm die Geräusche nur wahr.' ) );
	$L( 'haushalt', 'allein', 'e', 'Ein Kontakt', $ta, array( 'h_allein', 'rueckzug' ), array( 'Ruf jemanden kurz an oder schick eine Sprachnachricht.' ), 'jemand' );
	$L( 'haushalt', 'ordnung', 's', 'Gut genug', $ta, array( 'h_ordnung', 'h_viel' ), array( 'Sag dir: „Es muss nicht perfekt sein, damit es mir gut gehen darf.“' ) );
	$L( 'haushalt', 'abwasch', 'n', 'Beim Abwasch ankommen', $tz, array( 'h_viel', 'reiz' ), array( 'Spür das warme Wasser an den Händen.', 'Atme dabei ruhig aus.' ) );
	$L( 'haushalt', 'plan', 'm', 'Heute nur drei Dinge', $mt, array( 'h_viel', 'viel' ), array( 'Schreib die drei wichtigsten Dinge für den Haushalt heute auf.', 'Alles andere darf warten.' ) );
	$L( 'haushalt', 'hilfe', 'm', 'Aufgaben verteilen', $mt, array( 'h_viel', 'erschoepft' ), array( 'Such eine Aufgabe, die jemand anderes übernehmen kann.', 'Frag direkt und freundlich.' ), 'jemand' );
	$L( 'haushalt', 'ruhe', 'r', 'Ein ruhiger Ort', $tz, array( 'h_laut', 'reiz' ), array( 'Such dir kurz einen ruhigeren Platz in der Wohnung.', 'Atme dort dreimal lang aus.' ) );
	$L( 'haushalt', 'licht', 'k', 'Fenster auf', $mt, array( 'h_viel', 'erschoepft' ), array( 'Öffne das Fenster und atme dreimal frische Luft ein.' ) );
	$L( 'haushalt', 'musik', 'e', 'Musik an', $mt, array( 'h_allein', 'erschoepft' ), array( 'Spiel ein Lied, das dir guttut, während du etwas erledigst.' ) );
	$L( 'haushalt', 'belohnung', 'e', 'Kleine Belohnung', $ta, array( 'h_viel', 'erschoepft' ), array( 'Gönn dir nach einer Aufgabe etwas Kleines: Tee, Sonne, drei ruhige Atemzüge.' ) );
	$L( 'haushalt', 'loslassen', 'm', 'Etwas weggeben', $mt, array( 'h_ordnung', 'reiz' ), array( 'Such einen Gegenstand, den du nicht mehr brauchst, und leg ihn in einen Beutel zum Weggeben.' ) );
	$L( 'haushalt', 'abend', 'r', 'Der Tag ist getan', $a, array( 'h_viel', 'erschoepft' ), array( 'Sag dir: „Für heute ist genug getan.“', 'Atme dreimal lang aus.' ) );

	// ---------------- Zukunft und Sinn
	$L( 'zukunft', 'jetzt', 'm', 'Zurück ins Jetzt', $tz, array( 'z_angst', 'sorgen' ), array( 'Nenne fünf Dinge, die du gerade siehst.', 'Spür deine Füße und atme lang aus.' ) );
	$L( 'zukunft', 'sinn', 's', 'Was zählt mir?', $ta, array( 'z_sinn', 'funktion' ), array( 'Frag dich: Was ist mir in meinem Leben wirklich wichtig?', 'Schreib ein Wort dazu auf.' ) );
	$L( 'zukunft', 'schritt', 'm', 'Ein kleiner Schritt', $mt, array( 'z_entsch', 'blockiert' ), array( 'Welcher kleine Schritt bringt dich deinem Ziel näher?', 'Plane ihn heute noch ein.' ) );
	$L( 'zukunft', 'angst', 'n', 'Angst vor der Zukunft', $ta, array( 'z_angst', 'sorgen' ), array( 'Leg eine Hand auf die Brust und atme lang aus.', 'Sag dir: „Ich muss heute nicht alles wissen.“' ) );
	$L( 'zukunft', 'entscheid', 'm', 'Eine Nacht darüber schlafen', $ta, array( 'z_entsch', 'blockiert' ), array( 'Schreib die Entscheidung in einem Satz auf.', 'Sag dir: „Ich entscheide morgen, mit klarerem Kopf.“' ) );
	$L( 'zukunft', 'veraend', 'e', 'Veränderung zulassen', $ta, array( 'z_veraend', 'unruhe' ), array( 'Sag dir: „Es verändert sich etwas, und ich darf unsicher sein.“', 'Atme dreimal lang aus.' ) );
	$L( 'zukunft', 'freude', 'e', 'Was mir Freude macht', $ta, array( 'z_sinn', 'funktion' ), array( 'Denk an eine Sache, die dir zuletzt Freude gemacht hat.', 'Plane sie diese Woche wieder ein.' ) );
	$L( 'zukunft', 'bild', 'm', 'Ein gutes Zukunftsbild', $a, array( 'z_angst', 'z_sinn' ), array( 'Stell dir einen ruhigen, guten Tag in einem Jahr vor.', 'Spür, wie sich das im Körper anfühlt.' ) );
	$L( 'zukunft', 'wert', 's', 'Was ich schon geschafft habe', $ta, array( 'z_sinn', 'z_veraend' ), array( 'Erinnere dich an eine schwierige Zeit, die du gemeistert hast.', 'Sag dir: „Das habe ich geschafft.“' ) );
	$L( 'zukunft', 'unruhe', 'n', 'Unruhe halten', $tz, array( 'z_veraend', 'unruhe' ), array( 'Spür die Unruhe im Körper und atme in diese Stelle.', 'Lass sie da sein, ohne etwas zu tun.' ) );
	$L( 'zukunft', 'frage', 'm', 'Eine gute Frage', $ta, array( 'z_sinn', 'z_entsch' ), array( 'Frag dich: Was wäre jetzt der Schritt, den ich später am liebsten gegangen wäre?' ) );
	$L( 'zukunft', 'natur', 'r', 'Himmel anschauen', $tz, array( 'z_angst', 'unruhe' ), array( 'Schau eine Minute in den Himmel oder auf etwas Grünes.' ) );
	$L( 'zukunft', 'sprechen', 'e', 'Mit jemandem sprechen', $ta, array( 'z_angst', 'z_entsch' ), array( 'Erzähl einem Menschen kurz, was dich beschäftigt.' ), 'jemand' );
	$L( 'zukunft', 'heute', 's', 'Heute reicht', $a, array( 'z_angst', 'sorgen' ), array( 'Sag dir: „Ich lebe heute, Schritt für Schritt.“' ) );

	// ---------------- Selbstwert
	$L( 'selbstwert', 'satz', 's', 'Ein freundlicher Satz', $tz, array( 's_kritik', 's_unsicher' ), array( 'Sag dir leise: „Ich bin gut genug, so wie ich bin.“', 'Atme dabei lang aus.' ) );
	$L( 'selbstwert', 'kritik', 'm', 'Innere Kritik bemerken', $tz, array( 's_kritik', 'anspruch' ), array( 'Wenn die innere Kritikerin spricht: Sag „Da ist die Kritik.“', 'Frag dich: Würde ich das einer Freundin sagen?' ) );
	$L( 'selbstwert', 'gelungen', 'e', 'Was mir gelungen ist', $a, array( 's_kritik', 's_perfekt' ), array( 'Schreib eine Sache auf, die dir heute gelungen ist, auch wenn sie klein ist.' ) );
	$L( 'selbstwert', 'vergleich', 'm', 'Nicht vergleichen', $tz, array( 's_vergleich', 'anspruch' ), array( 'Wenn du dich vergleichst: Atme aus und sag „Mein Weg ist meiner.“', 'Nenne eine eigene Stärke.' ) );
	$L( 'selbstwert', 'perfekt', 's', 'Gut genug', $tz, array( 's_perfekt', 'anspruch' ), array( 'Lass heute etwas bewusst unperfekt, zum Beispiel eine Mail ohne dritte Korrektur.', 'Sag dir: „Das reicht.“' ) );
	$L( 'selbstwert', 'nein', 's', 'Ein Nein üben', $mt, array( 's_nein', 'erwartung' ), array( 'Formuliere ein freundliches Nein in einem Satz.', 'Sprich es einmal laut aus.' ) );
	$L( 'selbstwert', 'staerke', 's', 'Eine Stärke nennen', $tz, array( 's_unsicher', 's_kritik' ), array( 'Nenne eine Stärke an dir.', 'Wofür bist du bei anderen beliebt oder geschätzt?' ) );
	$L( 'selbstwert', 'spiegel', 'e', 'Freundlicher Blick', $mt, array( 's_kritik', 's_unsicher' ), array( 'Schau dich kurz im Spiegel an.', 'Sag dir: „Guten Morgen. Ich bin da.“' ) );
	$L( 'selbstwert', 'fehler', 'e', 'Fehler dürfen sein', $ta, array( 's_perfekt', 's_kritik' ), array( 'Denk an einen kleinen Fehler von heute.', 'Sag dir: „Das ist menschlich. Ich lerne daraus.“' ) );
	$L( 'selbstwert', 'unsicher', 'n', 'Sicher stehen', $tz, array( 's_unsicher', 'rueckzug' ), array( 'Stell die Füße fest auf den Boden und richte dich auf.', 'Atme dreimal lang aus.' ) );
	$L( 'selbstwert', 'dank', 'e', 'Danke an mich', $a, array( 's_kritik', 's_perfekt' ), array( 'Bedank dich bei dir für etwas, das du heute getan hast.' ) );
	$L( 'selbstwert', 'grenze', 's', 'Meine Bedürfnisse zählen', $ta, array( 's_nein', 'erwartung' ), array( 'Sag dir: „Meine Bedürfnisse sind genauso wichtig.“', 'Nenne eines davon.' ) );
	$L( 'selbstwert', 'lob', 'e', 'Ein Lob annehmen', $tz, array( 's_unsicher', 's_kritik' ), array( 'Wenn dir jemand etwas Nettes sagt: Atme aus und sag nur „Danke.“' ) );
	$L( 'selbstwert', 'ruhe', 'r', 'Mir etwas Gutes tun', $a, array( 's_kritik', 'rueckzug' ), array( 'Gönn dir etwas Kleines, das nur dir guttut: Tee, Musik, Decke.' ) );

	return $m;
}
