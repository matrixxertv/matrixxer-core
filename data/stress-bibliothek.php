<?php
/**
 * Stress-Training: Übungs-Bibliothek, tragende Sätze, Wochenthemen, Fragen. Nur Daten, keine Logik.
 * Säulen: k Körper, m Mental, e Emotional, s Haltung, r Erholung, h Herausforderung.
 * Übung: array( Säule, Titel, Dauer-Text, Minuten, Tageszeiten (m, t, a), Auslöser-Tags, ab Woche, Schritte, Art, unauffällig )
 * Art: u = von Hand abhaken, pm = Powermove (30 Sekunden), med = Meditation (automatisch), log = Logbuch (automatisch), satz = tragender Satz
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function mxsb_saeulen() {
	return array(
		'k' => array( 'Körper', '💪', '#d9480f', 'Dein Körper lernt, bei Druck ruhig zu bleiben. Bewegung und Atmung bauen Anspannung ab.' ),
		'm' => array( 'Mental', '🧠', '#5b34d1', 'Du trainierst, Gedanken zu beobachten, statt von ihnen mitgerissen zu werden.' ),
		'e' => array( 'Emotional', '💛', '#d6336c', 'Du lernst, Gefühle wahrzunehmen und auszuhalten, ohne dass sie dich steuern.' ),
		's' => array( 'Haltung', '🌟', '#b8891c', 'Tragende Sätze geben dir innen Halt, besonders wenn es eng wird.' ),
		'r' => array( 'Erholung', '🌙', '#1f8fb5', 'Erholung ist Teil des Trainings. In der Ruhe verarbeitet dein Nervensystem, was du übst.' ),
		'n' => array( 'Nervensystem', '🫀', '#c2255c', 'Dein Nervensystem schaltet bei Dauerstress auf Alarm. Diese Übungen zeigen ihm: Du bist sicher.' ),
		'h' => array( 'Herausforderung', '🎯', '#2b8a3e', 'Du übst mit kleinen, kontrollierten Belastungen. So wächst deine Belastbarkeit Schritt für Schritt.' ),
	);
}

function mxsb_fragen() {
	// Reihenfolge im Check nach den Bereichen: Auslöser, Körper, Gefühle, Gedanken, Zeitpunkt, Bewegung, Einschränkungen, Unterstützung, Umfeld, Zeit, Vorlieben, Ziel
	// typ: m = Mehrfachauswahl, e = eine Antwort
	return array(
		'q1' => array( 'Was löst bei dir am häufigsten Stress aus?', 'm', array( 'zeitdruck' => '⏰ Zeitdruck und Termine', 'viel' => '📚 Viele Aufgaben gleichzeitig', 'konflikt' => '💬 Konflikte und Kritik', 'erwartung' => '👥 Erwartungen anderer', 'anspruch' => '🎯 Eigene Ansprüche, Perfektionismus', 'gruebeln' => '🌀 Grübeln, Gedankenkreisen', 'sorgen' => '☁️ Sorgen (Geld, Zukunft, Gesundheit)', 'reiz' => '🔊 Zu viele Reize, Lärm, Handy' ) ),
		'q3' => array( 'Wie zeigt sich Stress in deinem Körper?', 'm', array( 'herz' => '💓 Herzklopfen, Druck auf der Brust', 'atem' => '🌬 Flache oder schnelle Atmung', 'verspannt' => '💪 Verspannungen (Nacken, Schultern, Kiefer)', 'magen' => '🌀 Bauch und Magen', 'kopf' => '🤯 Kopfdruck', 'erschoepft' => '🔋 Dauermüde, ausgelaugt', 'schlaf' => '😴 Unruhiger Schlaf', 'keine' => '🌿 Eher nichts davon' ) ),
		'q4' => array( 'Wie reagierst du, wenn es dir zu viel wird?', 'm', array( 'reizbar' => '😤 Gereizt, schnell genervt', 'blockiert' => '🧊 Überfordert, wie blockiert', 'rueckzug' => '🐚 Rückzug, abschotten', 'unruhe' => '🌪 Innere Unruhe, kann nicht abschalten', 'wut' => '🔥 Wut', 'traurig' => '💧 Traurigkeit, Weinen', 'funktion' => '🤖 Ich funktioniere und spüre mich kaum', 'ablenkung' => '📱 Ich lenke mich ab (Handy, Essen, Serien)', 'antreiben' => '🏃 Ich treibe mich noch mehr an', 'alarm' => '🚨 Dauernd unter Strom, wie im Alarm' ) ),
		'gedanken' => array( 'Was geht dir dann durch den Kopf?', 'm', array( 'gruebeln' => '🌀 Gedanken kreisen immer wieder', 'sorgen' => '☁️ Ich male mir das Schlimmste aus', 's_kritik' => '🪞 Ich mache mir Vorwürfe', 's_vergleich' => '👀 Ich vergleiche mich mit anderen', 'anspruch' => '🎯 Es muss perfekt sein' ) ),
		'q2' => array( 'Wann ist es am stärksten?', 'e', array( 'morgens' => '🌅 Morgens', 'tags' => '☀️ Tagsüber', 'abends' => '🌆 Abends', 'nachts' => '🌙 Nachts, beim Einschlafen', 'wechselt' => '🔄 Das wechselt' ) ),
		'bew' => array( 'Wie viel Bewegung passt zu dir?', 'e', array( 'keine' => '🪑 Eher gar nicht, lieber im Sitzen', 'sanft' => '🚶 Sanft: gehen, dehnen', 'normal' => '🏃 Normal: ein bisschen Training ist okay', 'sportlich' => '🏋 Sportlich: ich trainiere gern intensiv' ) ),
		'lim' => array( 'Gibt es etwas, das bei dir nicht geht?', 'm', array( 'knie' => '🦵 Knie', 'ruecken' => '🧍 Rücken', 'gelenke' => '🤕 Gelenke oder Schmerzen', 'kreislauf' => '❤️ Kreislauf: lieber nichts Intensives oder Kaltes', 'keine' => '✅ Nichts davon' ) ),
		'unt' => array( 'Wer kann dich im Alltag unterstützen?', 'm', array( 'partner' => '💑 Partner oder Partnerin', 'familie' => '👨‍👩‍👧 Familie', 'freunde' => '🤝 Freunde', 'niemand' => '🧍 Eher niemand' ) ),
		'q5' => array( 'Wo bist du im Alltag meistens?', 'e', array( 'buero' => '🏢 Im Büro oder bei der Arbeit unter Leuten', 'zuhause' => '🏠 Zuhause (Homeoffice, Familie)', 'unterwegs' => '🚗 Viel unterwegs', 'gemischt' => '🔀 Gemischt' ) ),
		'q6' => array( 'Wie viel Zeit hast du pro Tag für dich?', 'e', array( '5' => '⏱ Etwa 5 Minuten', '10' => '⏱ Etwa 10 Minuten', '20' => '⏱ Etwa 20 Minuten', '30' => '⏱ 30 Minuten oder mehr' ) ),
		'q7' => array( 'Was magst du? Nur das kommt in deinen Plan.', 'm', array( 'atmen' => '🌬 Atemübungen', 'co2' => '🫁 Atemtraining für CO2-Toleranz und Stressresistenz', 'meditation' => '🧘 Meditation', 'powermoves' => '⚡ Powermoves (30 Sekunden Bewegung zwischendurch)', 'bewegung' => '🚶 Gehen, Dehnen, Training', 'schreiben' => '📓 Schreiben im Logbuch', 'alltag' => '🌿 Kleine Übungen im Alltag' ) ),
		'ziel' => array( 'Was soll sich in 4 Wochen am meisten ändern?', 'e', array( 'ruhiger' => '😌 Ruhiger und gelassener werden', 'schlaf' => '😴 Besser schlafen', 'gruebeln' => '🌀 Weniger grübeln', 'energie' => '⚡ Mehr Energie', 'konflikt' => '💬 Ruhiger bleiben bei Streit und Kritik', 'selbst' => '🌟 Mehr Selbstvertrauen', 'nerven' => '🫀 Mein Nervensystem beruhigen' ) ),
	);
}

function mxsb_wochen() {
	return array(
		array( 'Wahrnehmen', 'Du merkst früher, wenn Stress entsteht.', 'Achte dreimal am Tag kurz: Wie angespannt bin ich gerade, von 1 bis 10?', 'Ich bemerke es. Ich bin nicht mein Stress.' ),
		array( 'Ruhe unter Belastung', 'Du findest in Stressmomenten schneller zurück zur Ruhe.', 'Nutze die Notbremse einmal bewusst, bevor es dir zu viel wird.', 'Mit jedem Ausatmen darf ich weicher werden.' ),
		array( 'Belastbarkeit steigern', 'Du hältst Druck besser aus und bleibst handlungsfähig.', 'Stell dich einer kleinen Herausforderung (Übungen mit 🎯).', 'Ich kann das tragen, Schritt für Schritt.' ),
		array( 'Festigen', 'Du weißt, was dir hilft, und machst es zu deiner Routine.', 'Such dir die 3 Übungen aus, die dir am meisten helfen, und behalte sie.', 'Ich bin ruhig in mir, auch wenn es um mich laut ist.' ),
	);
}

// Tragende Sätze: array( Text, Auslöser-Tags, Art ) mit Art m = Morgen, n = Notfall, a = Abend
function mxsb_saetze() {
	return array(
		array( 'Ich tue jetzt nur das Nächste.', array( 'zeitdruck', 'viel' ), 'n' ),
		array( 'Ich habe Zeit für das, was jetzt wirklich zählt.', array( 'zeitdruck' ), 'm' ),
		array( 'Eine Sache nach der anderen reicht.', array( 'viel', 'blockiert' ), 'm' ),
		array( 'Ich muss nicht alles heute schaffen.', array( 'viel', 'zeitdruck' ), 'a' ),
		array( 'Ich darf ruhig bleiben, auch wenn der andere laut wird.', array( 'konflikt', 'wut', 'reizbar' ), 'n' ),
		array( 'Kritik zeigt mir etwas. Sie sagt nichts über meinen Wert.', array( 'konflikt' ), 'm' ),
		array( 'Ich lasse den Streit des Tages hier los.', array( 'konflikt', 'wut' ), 'a' ),
		array( 'Ich darf Nein sagen und bin trotzdem wertvoll.', array( 'erwartung' ), 'm' ),
		array( 'Ich muss es nicht allen recht machen.', array( 'erwartung' ), 'n' ),
		array( 'Ich habe genug gegeben. Jetzt bin ich dran.', array( 'erwartung', 'erschoepft' ), 'a' ),
		array( 'Gut genug ist genug.', array( 'anspruch' ), 'm' ),
		array( 'Ich darf Fehler machen und dabei wachsen.', array( 'anspruch' ), 'n' ),
		array( 'Ich war heute gut genug, so wie ich bin.', array( 'anspruch' ), 'a' ),
		array( 'Ich bin hier, jetzt, in diesem Atemzug.', array( 'gruebeln', 'unruhe' ), 'n' ),
		array( 'Gedanken kommen und gehen. Ich bleibe.', array( 'gruebeln' ), 'm' ),
		array( 'Das Grübeln darf jetzt Feierabend machen.', array( 'gruebeln', 'schlaf' ), 'a' ),
		array( 'Ich kümmere mich um das, was ich heute beeinflussen kann.', array( 'sorgen' ), 'm' ),
		array( 'Ich muss die Zukunft nicht heute lösen.', array( 'sorgen' ), 'n' ),
		array( 'Ich vertraue darauf, dass ich morgen weiß, was zu tun ist.', array( 'sorgen', 'schlaf' ), 'a' ),
		array( 'Ich darf mich zurückziehen und still werden.', array( 'reiz', 'rueckzug' ), 'n' ),
		array( 'Ich entscheide, was heute zu mir durchdringt.', array( 'reiz' ), 'm' ),
		array( 'Ich schalte jetzt ab. Die Welt kommt auch ohne mich klar.', array( 'reiz', 'unruhe' ), 'a' ),
		array( 'Mein Körper weiß, wie Ruhe geht. Ich atme aus.', array( 'herz', 'atem', 'verspannt' ), 'n' ),
		array( 'Ich spüre mich. Und das ist genug.', array( 'funktion', 'traurig' ), 'n' ),
		array( 'Ich darf müde sein. Ich darf mich ausruhen.', array( 'erschoepft' ), 'a' ),
		array( 'Ich beginne den Tag ruhig, und ich bestimme mein Tempo.', array(), 'm' ),
		array( 'Alles darf gerade so sein, wie es ist. Ich atme.', array(), 'n' ),
		array( 'Für heute ist es genug. Ich lasse los.', array(), 'a' ),
	);
}

// Powermoves: 30 Sekunden, kraftvoll. Schlüssel pm_...
function mxsb_bib() {
	static $b = null; if ( null !== $b ) { return $b; }
	$tz = array( 'm', 't', 'a' );
	$b = array(
		// ---------------- Körper: Powermoves (30 Sekunden)
		'pm_kniebeuge' => array( 'k', 'Powermove: Kniebeugen', '30 Sek.', 0.5, array( 't' ), array( 'blockiert', 'erschoepft', 'funktion' ), 1, array( 'Füße hüftbreit, Arme vor der Brust.', 'Mach so viele langsame Kniebeugen, wie in 30 Sekunden gehen.', 'Steh auf und atme aus.' ), 'pm', false ),
		'pm_hampel' => array( 'k', 'Powermove: Hampelmänner', '30 Sek.', 0.5, array( 't' ), array( 'unruhe', 'wut', 'erschoepft' ), 1, array( 'Spring 30 Sekunden Hampelmänner, in deinem Tempo.', 'Danach 3 ruhige Atemzüge durch die Nase.' ), 'pm', false ),
		'pm_boxen' => array( 'k', 'Powermove: Boxen in die Luft', '30 Sek.', 0.5, array( 't' ), array( 'wut', 'reizbar', 'konflikt' ), 1, array( 'Stell dich fest hin und boxe 30 Sekunden kraftvoll in die Luft.', 'Atme bei jedem Schlag hörbar aus.', 'Lass die Arme sinken und schüttle sie aus.' ), 'pm', false ),
		'pm_wand' => array( 'k', 'Powermove: Wand-Liegestütze', '30 Sek.', 0.5, array( 't' ), array( 'blockiert', 'wut', 'unruhe' ), 2, array( 'Stell dich eine Armlänge vor eine Wand, Hände auf Schulterhöhe.', 'Drück dich 30 Sekunden langsam hin und weg.', 'Atme beim Wegdrücken aus.' ), 'pm', true ),
		'pm_marsch' => array( 'k', 'Powermove: Knie-Marsch', '30 Sek.', 0.5, array( 't' ), array( 'unruhe', 'erschoepft', 'gruebeln' ), 1, array( 'Marschiere 30 Sekunden auf der Stelle und heb die Knie hoch.', 'Schwing die Arme mit.', 'Zum Schluss langsam ausatmen.' ), 'pm', false ),
		// ---------------- Körper: Übungen
		'nacken' => array( 'k', 'Nacken und Schultern lösen', '2 Min.', 2, $tz, array( 'verspannt', 'kopf', 'zeitdruck' ), 1, array( 'Zieh die Schultern 5 Sekunden zu den Ohren, dann lass sie fallen. 5-mal.', 'Kipp das Ohr sanft zur Schulter, links und rechts, je 20 Sekunden.', 'Roll die Schultern 5-mal nach hinten.' ), 'u', true ),
		'kiefer' => array( 'k', 'Kiefer entspannen', '1 Min.', 1, $tz, array( 'verspannt', 'kopf', 'konflikt' ), 1, array( 'Leg die Zungenspitze hinter die oberen Schneidezähne.', 'Lass die Zähne sich lösen, die Lippen sind weich geschlossen.', 'Atme 5-mal langsam durch die Nase.' ), 'u', true ),
		'gehen' => array( 'k', 'Zehn Minuten bewusst gehen', '10 Min.', 10, array( 'm', 't', 'a' ), array( 'gruebeln', 'unruhe', 'erschoepft', 'viel' ), 1, array( 'Geh raus oder durch die Wohnung, ohne Handy in der Hand.', 'Spür bei jedem Schritt die Füße auf dem Boden.', 'Wenn Gedanken kommen: zurück zu den Füßen.' ), 'u', false ),
		'muskeln' => array( 'k', 'Muskeln anspannen und lösen', '5 Min.', 5, array( 'a', 't' ), array( 'verspannt', 'unruhe', 'schlaf', 'herz' ), 1, array( 'Spann Fäuste, Arme, Schultern, Gesicht, Bauch, Beine nacheinander 5 Sekunden fest an.', 'Lass jeweils ganz los und spür den Unterschied.', 'Zum Schluss: alles loslassen und 3-mal tief ausatmen.' ), 'u', false ),
		'wasser' => array( 'k', 'Kaltes Wasser über die Handgelenke', '1 Min.', 1, $tz, array( 'herz', 'wut', 'reizbar', 'unruhe' ), 1, array( 'Halte beide Handgelenke 30 bis 60 Sekunden unter kaltes Wasser.', 'Atme dabei lang aus.' ), 'u', true ),
		'summen' => array( 'k', 'Summen', '1 Min.', 1, array( 'm', 'a' ), array( 'unruhe', 'gruebeln', 'herz' ), 1, array( 'Atme ein und summe beim Ausatmen einen tiefen Ton.', 'Spür das Kribbeln in Brust und Gesicht.', '5-mal wiederholen.' ), 'u', false ),
		// ---------------- Mental
		'regel90' => array( 'm', 'Die 90-Sekunden-Regel', '2 Min.', 2, array( 't', 'a' ), array( 'wut', 'reizbar', 'konflikt', 'zeitdruck' ), 1, array( 'Merk dir: Ein Stressgefühl braucht nur etwa 90 Sekunden, um durch den Körper zu laufen.', 'Atme in dieser Zeit ruhig und beobachte, wo du es spürst.', 'Entscheide erst danach, was du sagst oder tust.' ), 'u', true ),
		'etikett' => array( 'm', 'Gedanken benennen', '2 Min.', 2, array( 't', 'a' ), array( 'gruebeln', 'sorgen', 'anspruch' ), 1, array( 'Sag dir bei jedem Gedanken innerlich: „Da ist der Gedanke, dass …“.', 'Gib ihm ein Etikett: Sorge, Plan, Bewertung, Erinnerung.', 'Lass ihn vorbeiziehen und beobachte den nächsten.' ), 'u', true ),
		'eins' => array( 'm', 'Eine Sache nach der anderen', '5 Min.', 5, array( 'm', 't' ), array( 'viel', 'zeitdruck', 'blockiert' ), 1, array( 'Wähle aus allem, was ansteht, genau eine Sache.', 'Schließ alles andere (Tabs, Chat, Handy) für 5 Minuten.', 'Mach nur diese eine Sache.' ), 'u', true ),
		'fuenf' => array( 'm', '5-4-3-2-1: zurück ins Jetzt', '2 Min.', 2, $tz, array( 'sorgen', 'unruhe', 'blockiert', 'herz', 'funktion' ), 1, array( 'Benenne 5 Dinge, die du siehst, 4, die du hörst, 3, die du fühlst.', 'Dann 2 Gerüche und 1 Geschmack.', 'Atme aus und spür, wo du gerade bist.' ), 'u', true ),
		'dump' => array( 'm', 'Alles aus dem Kopf aufschreiben', '5 Min.', 5, array( 'a', 'm' ), array( 'viel', 'gruebeln', 'sorgen', 'schlaf' ), 1, array( 'Schreib 5 Minuten alles auf, was dir im Kopf kreist, ohne Ordnung.', 'Unterstreich am Ende die eine Sache, die morgen zuerst dran ist.', 'Klapp das Heft zu: Der Kopf muss es jetzt nicht mehr halten.' ), 'u', false ),
		'grueb' => array( 'm', 'Grübel-Zeitfenster', '10 Min.', 10, array( 'a' ), array( 'gruebeln', 'sorgen', 'schlaf' ), 2, array( 'Gib dem Grübeln einen festen Termin, zum Beispiel 10 Minuten am frühen Abend.', 'Schreib alle Sorgen auf. Zu jeder: Kann ich heute etwas tun? Wenn ja, was ist der kleinste Schritt?', 'Außerhalb des Fensters sagst du dir: „Dafür ist später Zeit.“' ), 'u', false ),
		'prio3' => array( 'm', 'Die Drei-Punkte-Liste', '3 Min.', 3, array( 'm' ), array( 'viel', 'zeitdruck', 'anspruch' ), 1, array( 'Schreib die 3 Dinge auf, die heute wirklich zählen.', 'Alles andere ist Bonus.', 'Hak sie am Tag ab.' ), 'u', true ),
		'persp' => array( 'm', 'Perspektive wechseln', '3 Min.', 3, array( 't', 'a' ), array( 'sorgen', 'anspruch', 'konflikt', 'zeitdruck' ), 2, array( 'Frag dich: Wie wichtig ist das in 5 Tagen? In 5 Monaten? In 5 Jahren?', 'Was würdest du einer guten Freundin raten?', 'Schreib den einen Gedanken auf, der sich am freundlichsten anfühlt.' ), 'u', true ),
		'wirklich' => array( 'm', 'Was ist gerade wirklich zu tun?', '2 Min.', 2, array( 't' ), array( 'blockiert', 'sorgen', 'gruebeln', 'viel' ), 1, array( 'Trenn Fakten von der Geschichte im Kopf: Was ist wirklich passiert?', 'Was liegt in meiner Hand, was nicht?', 'Wähle den kleinsten nächsten Schritt.' ), 'u', true ),
		'beobachter' => array( 'm', 'Beobachter-Moment', '2 Min.', 2, $tz, array( 'reizbar', 'gruebeln', 'wut', 'unruhe', 'konflikt' ), 1, array( 'Tritt innerlich einen Schritt zurück, wie auf einen Balkon.', 'Sag dir: „Ich bemerke, dass ich gerade … fühle.“', 'Beobachte 1 Minute, ohne etwas zu ändern.' ), 'u', true ),
		'pause_entscheid' => array( 'm', 'Entscheidungs-Pause', '1 Min.', 1, array( 't' ), array( 'konflikt', 'wut', 'erwartung', 'reizbar' ), 2, array( 'Bevor du antwortest oder zusagst: Atme 3-mal aus.', 'Sag: „Ich melde mich gleich bei dir.“', 'Entscheide in Ruhe.' ), 'u', true ),
		'sorgen_sort' => array( 'm', 'Sorgen sortieren', '5 Min.', 5, array( 'a', 'm' ), array( 'sorgen', 'gruebeln' ), 2, array( 'Schreib deine Sorgen in eine Liste.', 'Markiere: Kann ich beeinflussen (✓) oder nicht (✗)?', 'Zu jeder ✓ den kleinsten Schritt. Bei ✗: „Das lasse ich los.“' ), 'u', false ),
		// ---------------- Emotional
		'gefuehl' => array( 'e', 'Gefühl benennen', '1 Min.', 1, $tz, array( 'funktion', 'blockiert', 'traurig', 'reizbar', 'wut' ), 1, array( 'Frag dich: Was fühle ich gerade? Wähle ein Wort (Angst, Wut, Druck, Traurigkeit, Erschöpfung).', 'Sag es dir innerlich: „Das ist …, und es darf da sein.“' ), 'u', true ),
		'scan' => array( 'e', 'Körper-Scan', '5 Min.', 5, array( 'a', 'm' ), array( 'funktion', 'verspannt', 'schlaf', 'unruhe', 'magen' ), 1, array( 'Schließ die Augen und geh mit der Aufmerksamkeit langsam von den Füßen bis zum Kopf.', 'Spür bei jeder Stelle: warm, kalt, eng, weich?', 'Atme in die engsten Stellen und lass sie weicher werden.' ), 'u', false ),
		'hand' => array( 'e', 'Hand aufs Herz', '2 Min.', 2, $tz, array( 'traurig', 'anspruch', 'rueckzug', 'herz' ), 1, array( 'Leg eine Hand auf die Brust, die andere auf den Bauch.', 'Atme langsam und sag dir: „Es ist schwer gerade. Ich bin für mich da.“', 'Bleib 1 Minute so.' ), 'u', true ),
		'dank' => array( 'e', 'Drei Dinge, für die ich dankbar bin', '3 Min.', 3, array( 'a', 'm' ), array( 'sorgen', 'gruebeln', 'traurig', 'anspruch' ), 1, array( 'Finde 3 Dinge von heute, auch ganz kleine.', 'Spür bei jeder kurz nach, wie sie sich im Körper anfühlt.', 'Schreib sie auf, wenn du magst.' ), 'u', true ),
		'licht' => array( 'e', 'Lichtblick des Tages', '2 Min.', 2, array( 'a' ), array( 'traurig', 'funktion', 'sorgen' ), 1, array( 'Was war heute der schönste Moment, auch wenn er klein war?', 'Erinner dich an Bild, Geräusch und Gefühl.', 'Halt ihn 30 Sekunden fest.' ), 'u', true ),
		'wut' => array( 'e', 'Wut rauslassen, ohne Schaden', '3 Min.', 3, array( 't', 'a' ), array( 'wut', 'reizbar', 'konflikt' ), 1, array( 'Such dir einen sicheren Weg: Kissen drücken, Papier zerknüllen, schnell gehen oder in ein Tuch schreien.', 'Gib der Wut 2 Minuten Raum.', 'Atme danach 3-mal lang aus.' ), 'u', false ),
		'log' => array( 'e', 'Logbuch: Wie war mein Tag?', '5 Min.', 5, array( 'a' ), array( 'gruebeln', 'funktion', 'traurig', 'sorgen', 'viel' ), 1, array( 'Öffne dein Logbuch und schreib ein paar Zeilen: Was war los, wie ging es mir?', 'Schreib einen Satz dazu, was dir heute gutgetan hat.' ), 'log', false ),
		'fuehlen' => array( 'e', 'Dir erlauben zu fühlen', '3 Min.', 3, array( 'a' ), array( 'traurig', 'funktion', 'rueckzug' ), 2, array( 'Setz dich ruhig hin. Frag: Was will gerade gefühlt werden?', 'Lass es 2 Minuten da sein, ohne es zu verändern.', 'Sag dir: „Es darf sein.“' ), 'u', false ),
		'kontakt' => array( 'e', 'Jemandem kurz schreiben', '5 Min.', 5, array( 't', 'a' ), array( 'rueckzug', 'traurig', 'funktion' ), 1, array( 'Denk an einen Menschen, bei dem du dich wohl fühlst.', 'Schick eine kurze Nachricht oder ruf an, ohne Anlass.', 'Du musst nichts erklären.' ), 'u', true ),
		// ---------------- Haltung (tragende Sätze)
		'satz_m' => array( 's', 'Mein Satz für heute', '1 Min.', 1, array( 'm' ), array(), 1, array( 'Lies deinen Satz langsam und laut oder im Kopf.', 'Atme einmal tief aus und sag ihn noch einmal.', 'Nimm ihn mit durch den Tag.' ), 'satz', true ),
		'satz_a' => array( 's', 'Mein Satz zum Loslassen', '1 Min.', 1, array( 'a' ), array(), 1, array( 'Lies deinen Abendsatz und atme dabei lang aus.', 'Lass den Tag mit jedem Ausatmen ein Stück weiter gehen.' ), 'satz', true ),
		'satz_zettel' => array( 's', 'Satz aufschreiben und sichtbar aufhängen', '3 Min.', 3, array( 'm', 'a' ), array(), 2, array( 'Schreib deinen Wochensatz auf einen Zettel.', 'Häng ihn dahin, wo du oft hinschaust (Spiegel, Bildschirm).', 'Lies ihn jedes Mal, wenn du ihn siehst.' ), 'u', true ),
		// ---------------- Erholung
		'pause3' => array( 'r', 'Mini-Pause: drei Minuten nichts', '3 Min.', 3, array( 't' ), array( 'zeitdruck', 'viel', 'erschoepft', 'reiz' ), 1, array( 'Stell dir einen Timer auf 3 Minuten.', 'Setz dich, schau aus dem Fenster, tu nichts.', 'Wenn der Timer klingelt, atme einmal aus und mach weiter.' ), 'u', true ),
		'bildschirm' => array( 'r', 'Bildschirmpause', '2 Min.', 2, array( 't' ), array( 'reiz', 'kopf', 'zeitdruck' ), 1, array( 'Schau 20 Sekunden auf etwas, das mindestens 6 Meter weit weg ist.', 'Blinzle 10-mal bewusst.', 'Roll die Schultern und trink einen Schluck.' ), 'u', true ),
		'natur' => array( 'r', 'Natur-Moment', '5 Min.', 5, array( 't', 'a' ), array( 'reiz', 'gruebeln', 'erschoepft', 'funktion' ), 1, array( 'Geh kurz raus, auch nur auf den Balkon oder vor die Tür.', 'Schau in den Himmel oder auf etwas Grünes.', 'Atme langsam und nimm 3 Dinge wahr, die lebendig sind.' ), 'u', false ),
		'ritual' => array( 'r', 'Abschalt-Ritual', '5 Min.', 5, array( 'a' ), array( 'schlaf', 'reiz', 'gruebeln', 'unruhe' ), 1, array( 'Leg das Handy weg und dimm das Licht.', 'Mach etwas Ruhiges: Tee trinken, Dusche, Musik.', 'Sag dir: „Jetzt ist Feierabend.“' ), 'u', false ),
		'schlaf' => array( 'r', 'Schlafroutine: Runterfahren', '10 Min.', 10, array( 'a' ), array( 'schlaf', 'gruebeln', 'unruhe' ), 1, array( 'Eine Stunde vor dem Schlafen: Bildschirme aus oder dunkel.', 'Schreib auf, was morgen zuerst dran ist.', 'Leg dich hin und atme lang aus (4 Sekunden ein, 6 aus), bis du schläfrig wirst.' ), 'u', false ),
		'wasser2' => array( 'r', 'Ein Glas Wasser in Ruhe', '2 Min.', 2, array( 'm', 't' ), array( 'zeitdruck', 'kopf', 'erschoepft' ), 1, array( 'Füll ein Glas Wasser und setz dich dafür kurz hin.', 'Trink es in kleinen Schlucken, ohne Handy.' ), 'u', true ),
		'musik' => array( 'r', 'Ein Lied, das dich beruhigt', '4 Min.', 4, array( 't', 'a' ), array( 'reizbar', 'unruhe', 'traurig', 'herz' ), 1, array( 'Such ein Lied, das dich weich macht.', 'Hör es mit geschlossenen Augen, ohne nebenbei etwas zu tun.' ), 'u', false ),
		'tagende' => array( 'r', 'Arbeit abschließen', '5 Min.', 5, array( 'a', 't' ), array( 'viel', 'zeitdruck', 'gruebeln' ), 1, array( 'Schreib die offenen Punkte für morgen auf einen Zettel.', 'Sag laut: „Für heute bin ich fertig.“', 'Schließ Laptop und Chat bewusst.' ), 'u', false ),
		// ---------------- Herausforderung
		'kalt' => array( 'h', 'Dreißig Sekunden kalt duschen', '1 Min.', 1, array( 'm' ), array( 'erschoepft', 'blockiert', 'funktion' ), 2, array( 'Dusch wie gewohnt und dreh am Ende 30 Sekunden auf kalt.', 'Atme ruhig und lang aus, statt die Luft anzuhalten.', 'Spür danach die Wärme zurückkommen.' ), 'u', false ),
		'nein' => array( 'h', 'Einmal freundlich Nein sagen', '5 Min.', 5, array( 't' ), array( 'erwartung', 'konflikt', 'viel' ), 3, array( 'Such dir eine kleine Bitte, zu der du heute Nein sagen willst.', 'Sag es ruhig und freundlich: „Das schaffe ich nicht, danke für dein Verständnis.“', 'Spür nach, wie es dir danach geht.' ), 'u', true ),
		'ohnehandy' => array( 'h', 'Zehn Minuten ohne Handy', '10 Min.', 10, array( 't', 'a' ), array( 'reiz', 'unruhe', 'gruebeln' ), 2, array( 'Leg das Handy in ein anderes Zimmer.', 'Mach 10 Minuten etwas Einfaches: sitzen, gehen, Tee trinken.', 'Beobachte den Drang, nachzuschauen, ohne ihm zu folgen.' ), 'u', false ),
		'langsam' => array( 'h', 'Eine Sache bewusst langsam tun', '5 Min.', 5, array( 'm', 't' ), array( 'zeitdruck', 'viel', 'unruhe' ), 2, array( 'Wähle eine Alltagshandlung (Zähneputzen, Essen, Gehen).', 'Mach sie ganz langsam, mit voller Aufmerksamkeit.', 'Wenn du hetzt, nimm das Tempo wieder raus.' ), 'u', true ),
		'warten' => array( 'h', 'Warten ohne Ablenkung', '3 Min.', 3, array( 't' ), array( 'zeitdruck', 'reiz', 'unruhe' ), 3, array( 'Nutze eine Wartezeit (Schlange, Ampel) ohne Handy.', 'Atme ruhig und schau dich um.', 'Spür, wie sich die Ungeduld bemerkbar macht, und lass sie da sein.' ), 'u', true ),
		'gespraech' => array( 'h', 'Ein Gespräch ansprechen, das du schiebst', '10 Min.', 10, array( 't', 'a' ), array( 'konflikt', 'erwartung', 'sorgen' ), 4, array( 'Schreib in 2 Sätzen auf, was du sagen willst, ohne Vorwurf.', 'Atme 3-mal aus und sprich es an, oder vereinbare dafür einen Termin.', 'Bleib bei „Ich“-Sätzen.' ), 'u', false ),
		// ---------------- Meditation (automatisch über den Meditationszähler)
		'med5' => array( 'r', 'Meditation, 5 Minuten', '5 Min.', 5, array( 'm', 'a' ), array( 'gruebeln', 'unruhe', 'sorgen', 'funktion' ), 1, array( 'Setz dich bequem hin und öffne die Meditation in Relax.', 'Beobachte den Atem, ohne etwas zu ändern.', 'Wenn Gedanken kommen, komm freundlich zum Atem zurück.' ), 'med', false ),
		'med10' => array( 'r', 'Meditation, 10 Minuten', '10 Min.', 10, array( 'm', 'a' ), array( 'gruebeln', 'unruhe', 'sorgen', 'schlaf' ), 2, array( 'Setz dich bequem hin und öffne die Meditation in Relax.', 'Beobachte Atem und Körper. Du musst nichts erreichen.', 'Beende sie ruhig und spür 1 Minute nach.' ), 'med', false ),
	);
	$b = array_merge( $b, mxsb_bib_neu() );
	$b = array_merge( $b, mxsb_bib_bereiche2(), mxsb_bib_saeulen2() );
	$b = array_merge( $b, mxsb_pm_neu() );
	if ( function_exists( 'mxsb_nerven' ) ) { $b = array_merge( $b, mxsb_nerven() ); }
	foreach ( mxsb_zusatz() as $id => $z ) { if ( isset( $b[ $id ] ) ) { $b[ $id ][10] = array_merge( (array) ( $b[ $id ][10] ?? array() ), $z ); } }
	return $b;
}

// Stress-Notbremse in drei Stufen
function mxsb_notbremse() {
	return array(
		array( '1 Minute', 'Wenn es gerade hochkocht', array( 'Atme zweimal kurz hintereinander durch die Nase ein, dann lang durch den Mund aus. 5-mal.', 'Lass die Schultern fallen und entspann den Kiefer.', 'Sag dir deinen Notfall-Satz.' ), 'sofort' ),
		array( '2 Minuten', 'Wenn dein Körper auf Alarm steht', array( 'Halte ein kaltes nasses Tuch auf Augen und Wangen oder lass kaltes Wasser über die Handgelenke laufen.', 'Brumm 5-mal lang beim Ausatmen und spür die Vibration im Gesicht.', 'Leg eine Hand aufs Herz, die andere auf den Bauch, und atme länger aus als ein.' ), 'sofort' ),
		array( '3 Minuten', 'Wenn du raus musst aus dem Gedankenkarussell', array( 'Mach die 5-4-3-2-1-Übung: 5 Dinge sehen, 4 hören, 3 fühlen.', 'Atme 4 Sekunden ein und 6 Sekunden aus, 6-mal.', 'Frag dich: Was ist jetzt der kleinste nächste Schritt?' ), 's46' ),
		array( '10 Minuten', 'Wenn du richtig runter musst', array( 'Geh raus oder in einen ruhigen Raum, Handy weg.', 'Atme 5 Minuten ruhig 5,5 Sekunden ein und 5,5 Sekunden aus.', 'Schreib 3 Minuten auf, was dich beschäftigt, und lass es auf dem Papier.' ), 'herz' ),
	);
}

// Zusätzliche Übungen für die Säulen Körper, Mental, Emotional, Haltung, Erholung und Herausforderung (je mindestens 15 im Werkzeugkasten)
function mxsb_bib_saeulen2() {
	$tz = array( 'm', 't', 'a' );
	$e = function ( $s, $t, $d, $m, $z, $tags, $ab, $st, $u = true, $x = array() ) { return array( $s, $t, $d, $m, $z, $tags, $ab, $st, 'u', $u, $x ); };
	$b = array();
	// Körper
	$b['k_augen'] = $e( 'k', 'Augen ausruhen mit den Handflächen', '2 Min.', 2, $tz, array( 'kopf', 'reiz', 'zeitdruck' ), 1, array( 'Reib die Handflächen warm und leg sie sanft auf die geschlossenen Augen, ohne Druck.', 'Atme 10 ruhige Atemzüge und genieß die Dunkelheit.', 'Nimm die Hände langsam weg und öffne die Augen.' ) );
	$b['k_brust'] = $e( 'k', 'Brustkorb öffnen', '2 Min.', 2, array( 'm', 't' ), array( 'verspannt', 'atem', 'herz', 'zeitdruck' ), 1, array( 'Stell dich in einen Türrahmen, die Unterarme links und rechts am Rahmen.', 'Geh einen kleinen Schritt nach vorn, bis du die Brust sanft gedehnt spürst.', 'Atme 5-mal tief in die Brust und lass die Schultern sinken.' ), true, array( 'bw' => 1 ) );
	$b['k_haende'] = $e( 'k', 'Hände und Arme ausschütteln', '1 Min.', 1, array( 't', 'm' ), array( 'unruhe', 'wut', 'blockiert', 'erschoepft' ), 1, array( 'Schüttle 30 Sekunden Hände und Arme locker aus, als wären sie nass.', 'Lass dann die Arme hängen und spür das Kribbeln.', 'Atme einmal lang aus.' ) );
	$b['k_treppe'] = $e( 'k', 'Treppe statt Sitzen', '3 Min.', 3, array( 't' ), array( 'erschoepft', 'blockiert', 'unruhe' ), 2, array( 'Such eine Treppe und geh sie zügig hoch, in deinem Tempo.', 'Geh ruhig wieder runter und atme dabei lang aus.', 'Wiederhole es 3-mal und spür, wie dein Körper wach wird.' ), false, array( 'bw' => 2, 'ex' => array( 'knie' ) ) );
	// Mental
	$b['m_eins'] = $e( 'm', 'Eine Sache zuerst', '3 Min.', 3, array( 'm', 't' ), array( 'viel', 'zeitdruck', 'blockiert' ), 1, array( 'Schreib alles auf, was dir im Kopf herumgeht.', 'Streich alles durch, was heute nicht dran ist.', 'Kreis die eine Sache ein, mit der du jetzt anfängst.' ) );
	$b['m_zehn'] = $e( 'm', 'Zehn Minuten nur eine Aufgabe', '10 Min.', 10, array( 't' ), array( 'ablenkung', 'zeitdruck', 'blockiert' ), 2, array( 'Stell einen Timer auf 10 Minuten.', 'Arbeite nur an einer Aufgabe, ohne Handy und Chat.', 'Wenn dich etwas ablenkt, schreib es kurz auf und mach weiter.' ), false );
	$b['m_wolken'] = $e( 'm', 'Gedanken wie Wolken ziehen lassen', '3 Min.', 3, array( 'a', 'm' ), array( 'gruebeln', 'sorgen', 'unruhe', 'schlaf' ), 1, array( 'Setz dich bequem und schließ die Augen.', 'Stell dir einen weiten Himmel vor. Jeder Gedanke ist eine Wolke, die vorbeizieht.', 'Halte keine fest. Wenn du abdriftest, fang ruhig wieder an.' ) );
	// Emotional
	$b['e_brief'] = $e( 'e', 'Einen Brief schreiben, den du nicht abschickst', '5 Min.', 5, array( 'a' ), array( 'wut', 'konflikt', 'traurig', 'reizbar' ), 1, array( 'Schreib an die Person oder Situation, die dich beschäftigt, alles ungefiltert.', 'Lies es einmal durch und atme aus.', 'Zerreiß oder lösche den Brief, du musst ihn nicht abschicken.' ), false );
	$b['e_ort'] = $e( 'e', 'Wo sitzt das Gefühl?', '2 Min.', 2, $tz, array( 'funktion', 'traurig', 'magen', 'herz', 'blockiert' ), 1, array( 'Frag dich: Wo in meinem Körper spüre ich das gerade am stärksten?', 'Leg eine Hand darauf und atme dorthin.', 'Sag innerlich: „Du darfst da sein.“' ) );
	$b['e_trost'] = $e( 'e', 'Dich trösten wie einen guten Freund', '2 Min.', 2, array( 'a', 'm', 't' ), array( 'traurig', 'anspruch', 's_kritik', 'rueckzug' ), 1, array( 'Stell dir vor, ein guter Freund hat dasselbe erlebt wie du.', 'Überleg, was du ihm sagen würdest, und sag genau das zu dir.', 'Leg dabei eine Hand auf die Brust.' ) );
	$b['e_musik'] = $e( 'e', 'Ein Lied, das zu deinem Gefühl passt', '4 Min.', 4, array( 't', 'a' ), array( 'traurig', 'wut', 'funktion', 'rueckzug' ), 1, array( 'Such ein Lied, das zu deinem Gefühl von jetzt passt.', 'Hör es ganz, ohne nebenbei etwas zu tun.', 'Bleib danach eine halbe Minute still und spür nach.' ), false );
	$b['e_raum'] = $e( 'e', 'Einen Moment Raum für Traurigkeit', '3 Min.', 3, array( 'a' ), array( 'traurig', 'rueckzug', 'funktion' ), 2, array( 'Setz dich und stell einen Timer auf 3 Minuten.', 'Lass zu, was kommt: Tränen, Schwere, Leere, ohne es zu verändern.', 'Wenn der Timer klingelt, atme dreimal lang aus und trink einen Schluck Wasser.' ), false );
	$b['e_freude'] = $e( 'e', 'Eine kleine Freude einplanen', '3 Min.', 3, array( 'm', 't' ), array( 'traurig', 'funktion', 'viel', 'rueckzug' ), 1, array( 'Überleg, was dir heute eine kleine Freude machen würde (Tee, Sonne, Lied, Anruf).', 'Trag es dir für heute fest in den Kalender ein.', 'Genieß es, wenn es soweit ist, mit voller Aufmerksamkeit.' ) );
	// Haltung
	$b['s_genug'] = $e( 's', 'Heute ist genug', '2 Min.', 2, array( 'a' ), array( 'anspruch', 'antreiben', 'viel', 'erwartung' ), 1, array( 'Schau auf den Tag zurück und nenn 3 Dinge, die du geschafft hast.', 'Sag dir: „Das war genug für heute.“', 'Lass den Rest bis morgen liegen.' ) );
	$b['s_fehler'] = $e( 's', 'Einen Fehler freundlich ansehen', '3 Min.', 3, array( 'a', 't' ), array( 's_kritik', 'anspruch', 'erwartung' ), 1, array( 'Denk an einen Fehler der letzten Tage.', 'Frag dich: Was hat er mir gezeigt?', 'Sag dir: „Ich habe mein Bestes gegeben, und ich lerne.“' ) );
	$b['s_mitgefuehl'] = $e( 's', 'Selbstmitgefühl in drei Sätzen', '2 Min.', 2, $tz, array( 's_kritik', 'anspruch', 'traurig' ), 1, array( 'Sag innerlich: „Das ist gerade schwer.“', 'Dann: „Anderen geht es auch so, ich bin nicht allein.“', 'Zum Schluss: „Ich darf freundlich mit mir sein.“' ) );
	$b['s_vergleich'] = $e( 's', 'Vergleichen anhalten', '2 Min.', 2, array( 't', 'a' ), array( 's_vergleich', 'anspruch', 'reiz' ), 1, array( 'Merk, wenn du dich gerade mit jemandem vergleichst.', 'Sag innerlich: „Stopp, ich vergleiche.“', 'Nenn eine Sache, die nur du kannst oder bist.' ) );
	$b['s_erwartung'] = $e( 's', 'Wessen Erwartung ist das?', '4 Min.', 4, array( 'a', 't' ), array( 'erwartung', 'antreiben', 'anspruch', 'viel' ), 2, array( 'Nimm eine Sache, die du heute unbedingt tun „musst“.', 'Frag dich: Wer erwartet das, ich oder jemand anderes?', 'Entscheide: Will ich das? Wenn nicht, was ist eine kleinere Version?' ) );
	$b['s_wert'] = $e( 's', 'Ich bin mehr als meine Leistung', '3 Min.', 3, array( 'a', 'm' ), array( 's_kritik', 'anspruch', 'antreiben' ), 2, array( 'Schreib 3 Dinge auf, die dich als Mensch ausmachen und nichts mit Leistung zu tun haben.', 'Lies sie laut vor.', 'Sag: „Ich bin wertvoll, auch wenn ich heute nichts schaffe.“' ) );
	$b['s_darf'] = $e( 's', 'Ich darf-Sätze', '3 Min.', 3, array( 'm', 'a' ), array( 'anspruch', 'erwartung', 's_kritik', 'viel' ), 1, array( 'Schreib 3 Sätze, die mit „Ich darf …“ beginnen (Pause machen, Nein sagen, Fehler machen).', 'Lies sie langsam und atme dabei aus.', 'Such dir einen aus und lebe ihn heute.' ) );
	$b['s_antreiber'] = $e( 's', 'Deinen inneren Antreiber erkennen', '4 Min.', 4, array( 'a', 't' ), array( 'antreiben', 'anspruch', 'zeitdruck', 'erwartung' ), 2, array( 'Hör hin: Welcher Satz treibt dich an („Sei perfekt“, „Beeil dich“, „Streng dich an“)?', 'Schreib ihn auf und sag dazu: „Ich sehe dich.“', 'Schreib einen freundlichen Gegensatz daneben.' ) );
	$b['s_gutgenug'] = $e( 's', 'Gut genug statt perfekt', '3 Min.', 3, array( 't', 'm' ), array( 'anspruch', 'antreiben', 'zeitdruck' ), 2, array( 'Wähle eine Aufgabe, die du heute erledigen willst.', 'Leg vorher fest, was „gut genug“ heißt.', 'Hör genau dort auf, auch wenn es noch besser ginge.' ), false );
	$b['s_stimme'] = $e( 's', 'Die freundliche innere Stimme', '3 Min.', 3, $tz, array( 's_kritik', 'gruebeln', 'anspruch' ), 1, array( 'Achte kurz darauf, wie du innerlich mit dir sprichst.', 'Wenn die Stimme hart ist, wiederhole den Satz in dem Ton, in dem du mit einem Kind sprechen würdest.', 'Merk dir den Unterschied.' ) );
	$b['s_stolz'] = $e( 's', 'Einen Stolzmoment sammeln', '2 Min.', 2, array( 'a' ), array( 's_kritik', 'anspruch', 'traurig' ), 1, array( 'Finde etwas aus dem Tag, worauf du ein kleines bisschen stolz bist.', 'Schreib es in einem Satz auf.', 'Lies am Ende der Woche alle Sätze noch einmal.' ) );
	$b['s_goennen'] = $e( 's', 'Dir etwas gönnen', '5 Min.', 5, array( 't', 'a' ), array( 'antreiben', 'viel', 'erschoepft', 'anspruch' ), 2, array( 'Überleg, was dir heute guttäte (Kaffee in Ruhe, Spaziergang, ein Kapitel lesen).', 'Gönn es dir, ohne es dir „verdienen“ zu müssen.', 'Spür, wie es sich anfühlt, dir selbst etwas zu geben.' ), false );
	$b['s_werte'] = $e( 's', 'Was ist mir heute wichtig?', '2 Min.', 2, array( 'm' ), array( 'zeitdruck', 'viel', 'blockiert', 'erwartung' ), 1, array( 'Frag dich am Morgen: Was ist mir heute wirklich wichtig?', 'Wähle höchstens eine Sache aus.', 'Richte deinen Tag zuerst danach aus.' ) );
	// Erholung
	$b['r_tee'] = $e( 'r', 'Eine Tasse Tee ganz bewusst', '5 Min.', 5, array( 't', 'a' ), array( 'zeitdruck', 'reiz', 'viel', 'erschoepft' ), 1, array( 'Koch dir einen Tee und setz dich ohne Handy hin.', 'Spür die Wärme der Tasse und riech daran.', 'Trink in kleinen Schlucken und tu nichts nebenbei.' ), false );
	$b['r_gruen'] = $e( 'r', 'Zwei Minuten ins Grüne schauen', '2 Min.', 2, array( 't' ), array( 'reiz', 'kopf', 'zeitdruck', 'unruhe' ), 1, array( 'Schau aus dem Fenster oder geh kurz raus und such etwas Grünes.', 'Folge mit den Augen langsam den Blättern oder Ästen.', 'Atme ruhig und lass den Blick weit werden.' ) );
	$b['r_digital'] = $e( 'r', 'Abends Bildschirme früher beenden', '1 Min.', 1, array( 'a' ), array( 'schlaf', 'reiz', 'unruhe', 'gruebeln' ), 1, array( 'Wähle eine Uhrzeit, ab der du keine Bildschirme mehr nutzt (am besten 30 Minuten vor dem Schlafen).', 'Stell dir dafür einen Wecker.', 'Lade das Handy außerhalb deines Betts auf.' ) );
	$b['r_bett'] = $e( 'r', 'Dein Abendritual zum Runterkommen', '5 Min.', 5, array( 'a' ), array( 'schlaf', 'gruebeln', 'unruhe', 'erschoepft' ), 1, array( 'Dimm das Licht und leg die Dinge für morgen bereit.', 'Wasch dir bewusst Gesicht und Hände, langsam.', 'Leg dich hin und atme 10-mal lang aus.' ), false );
	$b['r_liegen'] = $e( 'r', 'Zehn Minuten flach liegen', '10 Min.', 10, array( 't' ), array( 'erschoepft', 'funktion', 'viel', 'verspannt' ), 2, array( 'Leg dich auf den Rücken, Beine locker, Arme neben den Körper.', 'Stell einen Timer, du musst nicht schlafen.', 'Spür, wie der Boden dich trägt, und lass los.' ), false );
	$b['r_lied'] = $e( 'r', 'Ein ruhiges Lied ganz hören', '4 Min.', 4, array( 'a', 't' ), array( 'unruhe', 'reiz', 'schlaf', 'zeitdruck' ), 1, array( 'Such ein ruhiges Lied oder Klänge, die dich beruhigen.', 'Schließ die Augen und hör nur zu.', 'Atme mit der Musik langsam aus.' ) );
	// Herausforderung
	$b['h_gesicht'] = $e( 'h', 'Kaltes Wasser ins Gesicht', '1 Min.', 1, array( 'm', 't' ), array( 'erschoepft', 'blockiert', 'funktion', 'unruhe' ), 2, array( 'Spritz dir kühles Wasser ins Gesicht.', 'Atme dabei ruhig durch die Nase.', 'Spür, wie du wacher und klarer wirst.' ), true, array( 'ex' => array( 'kreislauf' ) ) );
	$b['h_unbequem'] = $e( 'h', 'Eine kleine unbequeme Sache tun', '5 Min.', 5, array( 't' ), array( 'blockiert', 'erwartung', 'viel' ), 2, array( 'Such eine kleine Sache, die du seit Tagen vor dir herschiebst.', 'Mach sie jetzt, 5 Minuten lang, nicht länger.', 'Spür danach die Erleichterung.' ), false );
	$b['h_frueh'] = $e( 'h', 'Fünf Minuten früher aufstehen', '5 Min.', 5, array( 'm' ), array( 'zeitdruck', 'viel', 'erschoepft' ), 3, array( 'Stell den Wecker heute 5 Minuten früher.', 'Nutze die Zeit nur für dich, ohne Handy.', 'Spür, wie sich der Tag ruhiger anfühlt.' ), false );
	$b['h_anruf'] = $e( 'h', 'Einen Anruf machen, den du schiebst', '5 Min.', 5, array( 't' ), array( 'konflikt', 'erwartung', 'sorgen', 'viel' ), 3, array( 'Such den Anruf oder die Nachricht aus, die du aufschiebst.', 'Atme einmal aus und mach es jetzt.', 'Danach trink etwas und spür nach, wie es sich anfühlt.' ), false );
	$b['h_start2'] = $e( 'h', 'Zwei-Minuten-Start', '2 Min.', 2, array( 'm', 't' ), array( 'blockiert', 'zeitdruck', 'viel', 'funktion' ), 2, array( 'Nimm eine Aufgabe, vor der du zurückschreckst.', 'Sag dir: „Ich mache sie nur zwei Minuten.“', 'Wenn du danach weitermachen magst, gut. Wenn nicht, hast du trotzdem angefangen.' ) );
	$b['h_hilfe'] = $e( 'h', 'Um Hilfe bitten', '5 Min.', 5, array( 't' ), array( 'viel', 'erwartung', 'rueckzug', 'zeitdruck' ), 3, array( 'Überleg, wobei dir heute jemand helfen könnte.', 'Formulier die Bitte klar: „Kannst du mir bei … helfen?“', 'Frag nach und nimm die Hilfe an.' ), false );
	$b['h_stille'] = $e( 'h', 'Fünf Minuten Stille aushalten', '5 Min.', 5, array( 'a', 't' ), array( 'reiz', 'unruhe', 'ablenkung', 'gruebeln' ), 3, array( 'Setz dich ohne Handy, Musik oder Buch hin.', 'Stell einen Timer auf 5 Minuten und tu nichts.', 'Beobachte, wie der Drang nach Ablenkung kommt und wieder geht.' ), false );
	$b['h_neu'] = $e( 'h', 'Etwas Neues ausprobieren', '10 Min.', 10, array( 't', 'a' ), array( 'funktion', 'rueckzug', 'blockiert' ), 3, array( 'Wähle etwas Kleines, das du noch nie gemacht hast (anderer Weg, neues Rezept, neue Musik).', 'Probier es mit Neugier aus, ohne Bewertung.', 'Spür danach, was es in dir bewegt hat.' ), false );
	$b['h_nachricht'] = $e( 'h', 'Ehrlich sagen, wie es dir geht', '5 Min.', 5, array( 't', 'a' ), array( 'rueckzug', 'funktion', 'traurig', 'konflikt' ), 4, array( 'Such einen Menschen, dem du vertraust.', 'Sag ihm ehrlich in einem Satz, wie es dir gerade geht.', 'Du musst nichts lösen, nur sagen.' ), false );
	return $b;
}
