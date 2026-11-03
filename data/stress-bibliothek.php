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
	// Reihenfolge im Check nach den Bereichen: Körper, Gefühle, Gedanken, Zeitpunkt, Bewegung, Einschränkungen, Unterstützung, Umfeld, Zeit, Vorlieben, Ziel
	// typ: m = Mehrfachauswahl, e = eine Antwort
	return array(
		'q1' => array( 'Was löst bei dir am häufigsten Stress aus?', 'm', array( 'zeitdruck' => '⏰ Zeitdruck und Termine', 'viel' => '📚 Viele Aufgaben gleichzeitig', 'konflikt' => '💬 Konflikte und Kritik', 'erwartung' => '👥 Erwartungen anderer', 'anspruch' => '🎯 Eigene Ansprüche, Perfektionismus', 'gruebeln' => '🌀 Grübeln, Gedankenkreisen', 'sorgen' => '☁️ Sorgen (Geld, Zukunft, Gesundheit)', 'reiz' => '🔊 Zu viele Reize, Lärm, Handy' ) ),
		'q4' => array( 'Wie reagierst du, wenn es dir zu viel wird?', 'm', array( 'reizbar' => '😤 Gereizt, schnell genervt', 'blockiert' => '🧊 Überfordert, wie blockiert', 'rueckzug' => '🐚 Rückzug, abschotten', 'unruhe' => '🌪 Innere Unruhe, kann nicht abschalten', 'wut' => '🔥 Wut', 'traurig' => '💧 Traurigkeit, Weinen', 'funktion' => '🤖 Ich funktioniere und spüre mich kaum', 'ablenkung' => '📱 Ich lenke mich ab (Handy, Essen, Serien)', 'antreiben' => '🏃 Ich treibe mich noch mehr an', 'alarm' => '🚨 Dauernd unter Strom, wie im Alarm' ) ),
		'gedanken' => array( 'Was geht dir dann durch den Kopf?', 'm', array( 'gruebeln' => '🌀 Gedanken kreisen immer wieder', 'sorgen' => '☁️ Ich male mir das Schlimmste aus', 's_kritik' => '🪞 Ich mache mir Vorwürfe', 's_vergleich' => '👀 Ich vergleiche mich mit anderen', 'anspruch' => '🎯 Es muss perfekt sein' ) ),
		'q2' => array( 'Wann ist es am stärksten?', 'e', array( 'morgens' => '🌅 Morgens', 'tags' => '☀️ Tagsüber', 'abends' => '🌆 Abends', 'nachts' => '🌙 Nachts, beim Einschlafen', 'wechselt' => '🔄 Das wechselt' ) ),
		'bew' => array( 'Wie viel Bewegung passt zu dir?', 'e', array( 'keine' => '🪑 Eher gar nicht, lieber im Sitzen', 'sanft' => '🚶 Sanft: gehen, dehnen', 'normal' => '🏃 Normal: ein bisschen Training ist okay', 'sportlich' => '🏋 Sportlich: ich trainiere gern intensiv' ) ),
		'lim' => array( 'Gibt es Bewegungen, die bei dir nicht gehen?', 'm', array( 'knie' => '🦵 Knie', 'ruecken' => '🧍 Rücken', 'gelenke' => '🤕 Gelenke oder Schmerzen', 'keine' => '✅ Nichts davon' ) ),
		'unt' => array( 'Wer kann dich im Alltag unterstützen?', 'm', array( 'partner' => '💑 Partner oder Partnerin', 'familie' => '👨‍👩‍👧 Familie', 'freunde' => '🤝 Freunde', 'niemand' => '🧍 Eher niemand' ) ),
		'q5' => array( 'Wo bist du im Alltag meistens?', 'e', array( 'buero' => '🏢 Im Büro oder bei der Arbeit unter Leuten', 'zuhause' => '🏠 Zuhause (Homeoffice, Familie)', 'unterwegs' => '🚗 Viel unterwegs', 'gemischt' => '🔀 Gemischt' ) ),
		'q6' => array( 'Wie viel Zeit hast du pro Tag für dich?', 'e', array( '5' => '⏱ Etwa 5 Minuten', '10' => '⏱ Etwa 10 Minuten', '20' => '⏱ Etwa 20 Minuten', '30' => '⏱ 30 Minuten oder mehr' ) ),
		'q7' => array( 'Was magst du? Nur das kommt in deinen Plan.', 'm', array( 'atmen' => '🌬 Atemübungen', 'meditation' => '🧘 Meditation', 'powermoves' => '⚡ Powermoves (30 Sekunden Bewegung zwischendurch)', 'bewegung' => '🚶 Gehen, Dehnen, Training', 'schreiben' => '📓 Schreiben im Logbuch', 'alltag' => '🌿 Kleine Übungen im Alltag' ) ),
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
		'pm_schuetteln' => array( 'k', 'Powermove: Ausschütteln', '30 Sek.', 0.5, array( 't' ), array( 'verspannt', 'unruhe', 'reizbar' ), 1, array( 'Steh locker, die Knie leicht gebeugt.', 'Schüttle 30 Sekunden Hände, Arme, Schultern und Beine, wie nach dem Duschen.', 'Atme einmal lang aus und spüre nach.' ), 'pm', false ),
		'pm_kniebeuge' => array( 'k', 'Powermove: Kniebeugen', '30 Sek.', 0.5, array( 't' ), array( 'blockiert', 'erschoepft', 'funktion' ), 1, array( 'Füße hüftbreit, Arme vor der Brust.', 'Mach so viele langsame Kniebeugen, wie in 30 Sekunden gehen.', 'Steh auf und atme aus.' ), 'pm', false ),
		'pm_hampel' => array( 'k', 'Powermove: Hampelmänner', '30 Sek.', 0.5, array( 't' ), array( 'unruhe', 'wut', 'erschoepft' ), 1, array( 'Spring 30 Sekunden Hampelmänner, in deinem Tempo.', 'Danach 3 ruhige Atemzüge durch die Nase.' ), 'pm', false ),
		'pm_boxen' => array( 'k', 'Powermove: Boxen in die Luft', '30 Sek.', 0.5, array( 't' ), array( 'wut', 'reizbar', 'konflikt' ), 1, array( 'Stell dich fest hin und boxe 30 Sekunden kraftvoll in die Luft.', 'Atme bei jedem Schlag hörbar aus.', 'Lass die Arme sinken und schüttle sie aus.' ), 'pm', false ),
		'pm_oeffnen' => array( 'k', 'Powermove: Brust öffnen', '30 Sek.', 0.5, array( 't' ), array( 'verspannt', 'anspruch', 'funktion' ), 1, array( 'Verschränke die Hände hinter dem Rücken und zieh sie nach unten.', 'Öffne die Brust, Blick nach vorn, und atme 5-mal tief ein und aus.' ), 'pm', true ),
		'pm_wand' => array( 'k', 'Powermove: Wand-Liegestütze', '30 Sek.', 0.5, array( 't' ), array( 'blockiert', 'wut', 'unruhe' ), 2, array( 'Stell dich eine Armlänge vor eine Wand, Hände auf Schulterhöhe.', 'Drück dich 30 Sekunden langsam hin und weg.', 'Atme beim Wegdrücken aus.' ), 'pm', true ),
		'pm_marsch' => array( 'k', 'Powermove: Knie-Marsch', '30 Sek.', 0.5, array( 't' ), array( 'unruhe', 'erschoepft', 'gruebeln' ), 1, array( 'Marschiere 30 Sekunden auf der Stelle und heb die Knie hoch.', 'Schwing die Arme mit.', 'Zum Schluss langsam ausatmen.' ), 'pm', false ),
		'pm_ruecken' => array( 'k', 'Powermove: Rücken strecken', '30 Sek.', 0.5, array( 't' ), array( 'verspannt', 'kopf' ), 1, array( 'Streck beide Arme nach oben und mach dich ganz lang.', 'Neig dich 5 Sekunden nach links, dann nach rechts.', 'Lass die Arme fallen und atme aus.' ), 'pm', true ),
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
	$b = array_merge( $b, mxsb_pm_neu() );
	if ( function_exists( 'mxsb_nerven' ) ) { $b = array_merge( $b, mxsb_nerven() ); }
	foreach ( mxsb_zusatz() as $id => $z ) { if ( isset( $b[ $id ] ) ) { $b[ $id ][10] = $z; } }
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
