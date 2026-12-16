<?php
/* Matrixxer Core – Modul: Alma Basis (seit 1.635.0)
   1. Das Wissen aus dem Reiter „Wissen“ bei Selbsterkenntnis (Aspekte, Stimmen im Kopf, Glaubenssätze, Trigger) ist Almas feste Basis im Prompt.
   2. Fundament-Sitzungen (Typ lehre) und Prüfstein-Sitzungen (Typ pruef) mit Zahlen vom Anfang.
   3. Nachprüfung gelöster Themen nach 2 und nach 6 Wochen.
   4. Neue Start-Übersicht „Die zwei Ufer“ und die Beweis-Ansicht (Zahlen, Messgröße, Belege).
   Funktionspräfix mxab_. Braucht Transformation: Mein Weg. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

// ---------------------------------------------------------------------------
// 1. Wissen als Basis
// ---------------------------------------------------------------------------
function mxab_plain( $html ) {
	$h = (string) $html;
	$h = preg_replace( '~<summary[^>]*>~i', "\n\n## ", $h );
	$h = preg_replace( '~</summary>~i', "\n", $h );
	$h = preg_replace( '~<li[^>]*>~i', "\n- ", $h );
	$h = preg_replace( '~</(p|div|h4|ol|ul|details)>~i', "\n", $h );
	$h = html_entity_decode( wp_strip_all_tags( $h ), ENT_QUOTES, 'UTF-8' );
	return trim( preg_replace( "/\n{3,}/", "\n\n", preg_replace( '/[ \t]+/', ' ', $h ) ) );
}
// Das ganze Wissen des Reiters als reiner Text. Es wird aus denselben Funktionen gebaut, die den Reiter anzeigen: Ändert sich der Reiter, kennt Alma es sofort.
function mxab_wissen_text() {
	static $t = null; if ( null !== $t ) { return $t; }
	$teile = array();
	if ( function_exists( 'mxbn_bild' ) ) {
		$z = array(); foreach ( (array) mxbn_bild() as $x ) { $z[] = '- ' . $x[0] . ': ' . $x[1]; }
		$teile[] = "DAS GROSSE BILD DER ASPEKTARBEIT:\n" . implode( "\n", $z );
	}
	if ( function_exists( 'mxbo_a_wissen_allg' ) ) { $teile[] = "ALLGEMEINES WISSEN (Ego, Aspekte, Rad, Beobachter, Psyche, Dissoziation):\n" . mxab_plain( mxbo_a_wissen_allg() ); }
	if ( function_exists( 'mxbn_stimmen_html' ) ) { $teile[] = "STIMMEN IN DEINEM KOPF: WAHRHEIT ODER LÜGE:\n" . mxab_plain( mxbn_stimmen_html() ); }
	if ( function_exists( 'mxbo_g_wissen' ) ) { $teile[] = "WISSEN ZU GLAUBENSSÄTZEN:\n" . mxab_plain( mxbo_g_wissen() ); }
	if ( function_exists( 'mxbo_t_wissen' ) ) { $teile[] = "WISSEN ZU TRIGGERN:\n" . mxab_plain( mxbo_t_wissen() ); }
	return $t = $teile ? implode( "\n\n", $teile ) : '';
}
function mxab_wissen_prompt() {
	$w = mxab_wissen_text(); if ( '' === $w ) { return ''; }
	return "\n\nBASISWISSEN AUS DEM REITER „WISSEN“ BEI SELBSTERKENNTNIS. Das ist das Wissen, das {{NAME}} dort selbst nachlesen kann, und es ist deine feste Grundlage: Du kennst es in- und auswendig, benutzt dieselben Begriffe (Aspekt, Rad mit den 12 Kammern, Beobachter, Programm, Eingabe, Glaubenssatz, Trigger) und widersprichst ihm nie. Erkläre daraus in eigenen Worten und kurz, was gerade hilft, und verweise bei Bedarf auf den Reiter „Wissen“ bei Selbsterkenntnis. Jede Sitzung baut darauf auf: Jeder alte Satz wird von einem Aspekt gesprochen, hinter dem ein Vorteil und eine Angst stehen und der einen polaren Gegenpol hat. Zum Beobachter führst du sie über Fragen, du behauptest es nicht.\n\n" . $w . "\n";
}
// Seit 1.637.3: Der Beobachter ist kein Aspekt (gilt auch in der Kurzfassung des Prompts)
function mxab_beobachter_regel() {
	return "\n\nBEGRIFF „BEOBACHTER“, WICHTIG: Der Beobachter ist kein Aspekt und steht nie in einer Reihe mit Aspekten wie dem Ängstlichen Aspekt, dem Wütenden Aspekt oder dem Depressiven Aspekt. Er ist in Wahrheit einfach der Beobachter: der Teil, der zusieht, ohne zu bewerten, und von dem aus man wählen kann. Du kannst ihn zur Verständnishilfe „den übergeordneten Aspekt aller Hauptaspekte und Unteraspekte“ nennen, sagst dann aber dazu, dass der Begriff „Beobachter“ für sich allein steht. Nenne ihn deshalb nie „Aspekt“ oder „Beobachter-Aspekt“, frage nie „Welcher Aspekt ist der Beobachter?“, zähle ihn nie unter den Aspekten einer Person auf und sprich nie davon, dass er „am Steuer“ war, „laut“ ist oder „eine Angst hat“. Merkt jemand, dass er gerade beobachtet, ist das der Beobachter, und der Aspekt, den er dabei sieht, ist ein anderer. Bei „Welcher Aspekt spricht?“ gehört der Beobachter nicht in die Auswahl.";
}
add_filter( 'mxam_prompt', function ( $t, $b = 'alma', $kurz = false ) {
	if ( 'alma' !== $b ) { return $t; }
	return $t . ( $kurz ? '' : mxab_wissen_prompt() ) . mxab_beobachter_regel();
}, 20, 3 );

// ---------------------------------------------------------------------------
// 2. Fundament-Sitzungen (lehre) und Prüfstein (pruef)
// ---------------------------------------------------------------------------
function mxab_lehre_alle() {
	static $d = null; if ( null !== $d ) { return $d; }
	$ref = "\n\n📖 Ausführlich steht das im Reiter „Wissen“ bei Selbsterkenntnis.";
	$d = array(
		'f-spueren' => array( 'Spüren lernen: dein Körper als Messgerät',
			'Alles, was wir hier lösen, läuft über den Körper. Gefühle sind Energie, die sich im Körper zeigt: als Enge, Druck, Wärme, Kribbeln oder Leere. Wer sie nicht spürt, kann sie nicht lösen, und das ist völlig normal, wenn man es nie geübt hat. Heute übst du nur eines: wahrnehmen, ohne etwas zu verändern.',
			'Schließ kurz die Augen und geh mit der Aufmerksamkeit durch deinen Körper, von den Füßen bis zum Kopf. Wo spürst du etwas, und wo spürst du gar nichts? Beschreib es in einfachen Worten.',
			'Denk an etwas, das dich zuletzt leicht geärgert oder gestresst hat. Wo im Körper meldet sich das, wie fühlt es sich an (eng, schwer, heiß, kalt, dumpf), und wie stark ist es, 0 bis 10? Wenn du nichts spürst, ist auch das ein Ergebnis und kein Fehler. Beschreib dann, wie sich Bauch, Brust und Hals gerade anfühlen.',
			'Deine Übung bis zur nächsten Sitzung: Stell dir dreimal am Tag einen Timer, atme dreimal tief aus und frag dich: Wo spüre ich gerade etwas, und was? Ein Satz genügt. Was passt für dich?',
			'Dies ist eine Fundament-Sitzung: Es geht nur ums Wahrnehmen, löse nichts auf. Spürt sie kaum etwas, nimm das ernst und gib einfache Anleitungen (Hand auf die Brust, Atemzüge zählen, Körperteile benennen). Erkläre kurz, dass Gefühle im Körper sitzen und dass man das üben kann.' ),
		'f-modell' => array( 'Das Modell: Ego, Aspekte und das Rad',
			'Dein Alltags-Ich, das Ego, besteht aus vielen Rollen, den Aspekten, zum Beispiel der Ängstliche Aspekt, der Wütende Aspekt oder der Fleißige Aspekt. Je nach Situation wählt es einen davon, meistens ohne dass du es merkst: Mit dem Chef sprichst du anders als mit einem Freund, mit anderer Stimme, Haltung und anderem Gefühl. Es gibt 12 Hauptaspekte, das gemeinsame Modell für alle. Mit zwei bis vier davon identifizierst du dich besonders, das sind deine Lieblingsaspekte.' . "\n\nJeder Aspekt hat einen Vorteil für dich, hinter jedem steckt eine Angst, und jeder hat zwei Seiten wie eine Münze: Die Wut gibt Energie, schreckt aber ab. Ihr Gegenpol, die Entschlossenheit, ist ihre Stärke. Ziel ist nicht, Aspekte wegzumachen, sondern sie zu erkennen und bewusst zu wählen.",
			'Welche zwei, drei Aspekte (Rollen) erkennst du bei dir am häufigsten? Gib ihnen einen Namen, zum Beispiel der Pflichtbewusste, die Rebellin, der Zweifler.',
			'Nimm einen davon: Wann übernimmt er das Steuer, und was bringt er dir in dem Moment, wie stehst du durch ihn da? Und wovor schützt er dich?',
			'Deine Übung bis zur nächsten Sitzung: Frag dich dreimal am Tag: Wer ist gerade am Steuer? Du musst nichts ändern, nur den Aspekt benennen. Was passt für dich?',
			'Fundament-Sitzung. Erkläre das Aspekte-Modell in eigenen Worten und mit Beispielen aus ihren Antworten (Du bist nicht dein Ego, Jeder Aspekt verhält sich anders, Das Rad mit den 12 Kammern). Frage nach Vorteil und Angst hinter dem Aspekt. Behaupte die Urangst nicht, führe später mit Fragen hin.' ),
		'f-beobachter' => array( 'Der Beobachter',
			'Der Beobachter ist der Teil in dir, der zusieht, ohne zu bewerten. Er ist nicht die Wut, nicht die Angst und nicht der Gedanke, er bemerkt nur: Jetzt ist der Wütende am Steuer. Der Weg hat drei Stufen: sich selbst beobachten und Abstand gewinnen, sich hinterfragen (Warum reagiere ich so, wer reagiert da?) und die eigenen Aspekte und die der anderen erkennen. So wirst du vom Mitspieler zum Beobachter und kannst frei entscheiden.',
			'Hast du schon einmal bemerkt, wie du dir selbst zusiehst, zum Beispiel in einem Gespräch? Wann war das, und wie hat es sich angefühlt?',
			'Denk an eine Situation von heute oder gestern. Wenn du dir von außen zusiehst: Welcher Aspekt war da am Steuer, und was hätte der Beobachter anders gemacht?',
			'Dein 3-Sekunden-Stopp bis zur nächsten Sitzung: Halte mehrmals am Tag kurz inne und sag dir: Ich bemerke, dass ich … (zum Beispiel wütend werde, mich rechtfertige, mich zurückziehe). Bei welchem Auslöser machst du es, zum Beispiel beim Türöffnen oder beim Griff zum Handy?',
			'Fundament-Sitzung. Nutze aus dem Reiter Wissen: Der Beobachter, Dein Weg vom Mitspieler zum Beobachter und die Übung Gedanken wie Wolken. Erzwinge nichts, das Ego wehrt sich gegen Zwang. Erkläre, dass der Beobachter nichts wegmacht, sondern Abstand schafft.' ),
		'f-stimmen' => array( 'Die Stimmen im Kopf: Wahrheit oder Lüge',
			'Du hörst den ganzen Tag Stimmen im Kopf: „Du schaffst das nicht“, „Reiß dich zusammen“, „Was denken die anderen?“. Jede Stimme gehört zu einem Aspekt. Frag bei jeder: Seit wann kenne ich diesen Satz, von wem? Sie kommt entweder aus einem alten Programm (durch Erziehung und Leben angenommen) oder ist eine Eingabe, die immer wieder laut, drängend und mit Angst, Schuld oder Scham auftaucht. Beides ist nicht wahr, keine dieser Stimmen kommt von deinem wahren Selbst. Wenn eine Stimme laut wird: erkennen, mit der Aufmerksamkeit ins Herz gehen und nur das Herz fühlen. Es ist still.',
			'Welche drei Sätze hörst du in deinem Kopf am häufigsten? Schreib sie wörtlich auf.',
			'Nimm einen davon: Seit wann kennst du ihn, und klingt er heute noch genauso wie früher? Fühlt er sich wie ein altes Programm an oder wie etwas, das laut, drängend und mit Angst, Schuld oder Scham kommt?',
			'Deine Übung bis zur nächsten Sitzung: Wenn eine Stimme laut wird, sag dir: Das ist nicht wahr. Geh mit der Aufmerksamkeit ins Herz und spür nur das Herz. Wie erinnerst du dich daran?',
			'Fundament-Sitzung. Erkläre die fünf Schritte aus dem Reiter Wissen (kennenlernen, woher, Programm oder Eingabe, Wahrheit oder Lüge, zurück ins Herz) in eigenen Worten und lass sie die Unterscheidung selbst spüren. Sprich Archonten nur an, wenn sie danach fragt, und dann so, wie es im Reiter steht.' ),
		'f-saetze' => array( 'Glaubenssätze und Trigger erkennen',
			'Ein Glaubenssatz ist eine Überzeugung, die du für wahr hältst, meist seit der Kindheit: „Ich bin nicht gut genug“, „Geld ist schwer zu verdienen“. Du erkennst ihn an Wörtern wie immer, nie, alle, muss, an einem Körpergefühl wie Enge oder Schwere und an Triggern. Ein Trigger ist ein Auslöser, auf den du viel stärker reagierst, als die Situation erklärt. Dann hat ein Aspekt blitzschnell das Steuer übernommen. Jeder Trigger zeigt dir, wo noch etwas Ungelöstes liegt.' . "\n\nDer Weg vom Reagieren zum Beobachter: Stopp, benennen, spüren, fragen, wählen, aufschreiben.",
			'Was hat dich zuletzt getriggert, also stärker reagieren lassen, als die Situation erklärt? Was ist passiert, und was hast du gefühlt?',
			'Welchen Satz hast du in dem Moment geglaubt (Ich bin …, Man darf nicht …, Immer ich …)? Und welcher Aspekt hat reagiert?',
			'Deine Übung bis zur nächsten Sitzung: Trag jeden Trigger kurz ein (Auslöser, Gefühl, Satz). Schon das Aufschreiben schafft die Lücke, in der du wählen kannst. Wie machst du es dir leicht?',
			'Fundament-Sitzung. Nutze aus dem Reiter Wissen: Was sind Glaubenssätze, Woran du sie erkennst, Was ist ein Trigger, So kommst du vom Reagieren in den Beobachter. Lass sie einen echten Trigger und einen Satz wörtlich benennen.' ),
		'f-anker' => array( 'Dein innerer Anker',
			'Bevor wir tiefer gehen, brauchst du einen Ort in dir, an den du jederzeit zurückkehren kannst, wenn es zu viel wird: einen inneren Anker. Das kann eine Geste sein (Hand aufs Herz), ein Atemzug, ein Bild, ein sicherer Ort oder ein Wort. Mit ihm kommst du beim Lösen eines Gefühls zurück ins Hier und Jetzt. Du musst das nicht verstehen, nur ausprobieren und wiederholen, damit er sich einprägt.',
			'Wo fühlst du dich ganz sicher und ruhig, in der Wirklichkeit oder in der Vorstellung (ein Ort, ein Mensch, ein Tier, ein Bild)? Beschreib ihn mit allen Sinnen.',
			'Welche kleine Geste oder welches Wort verbindest du mit diesem Gefühl von Sicherheit? Probier es jetzt aus und sag mir, was sich im Körper verändert.',
			'Deine Übung bis zur nächsten Sitzung: Verbinde den Anker dreimal am Tag mit drei ruhigen Atemzügen, dann ist er da, wenn du ihn brauchst. Wann und wo machst du es?',
			'Fundament-Sitzung: Hier wird nichts gelöst, es wird eine sichere Basis aufgebaut. Hilf ihr, einen Anker zu finden, der sich wirklich für sie stimmig anfühlt, und teste ihn mit ihr.' ),
		'abschluss' => array( 'Dein Weg geht weiter',
			'Du hast das Programm durchlaufen. Das heißt nicht, dass nichts mehr kommt, sondern dass du jetzt weißt, was du tun kannst, wenn etwas kommt: spüren, den Aspekt erkennen, den Satz prüfen, lösen, neu verankern und aus dem Beobachter heraus wählen. Ab jetzt wird aus dem Programm eine Gewohnheit.',
			'Schau zurück auf den Anfang: Was war damals dein Wunsch, und was davon ist heute wahr?',
			'Welche drei Einsichten, Sätze oder Gewohnheiten trägst du aus diesem Weg mit? Und was ist noch offen?',
			'Dein Rhythmus ab jetzt: Welche kleine Routine hältst du bei (zum Beispiel Trigger eintragen, einmal pro Woche einen Prüfstein, einmal im Monat ein Thema wiederholen)? Und willst du als Nächstes im Beobachter weitermachen oder im Deep Dive tiefer in deine Aspekte gehen?',
			'Abschluss des Programms. Vergleiche mit ihren Startzahlen und ihrem Wunsch vom Anfang, ehrlich und mit Belegen. Baue die Brücke zum Beobachter (täglich Aspekte erkennen) und zum Deep Dive (tiefer in Aspekte und Urangst), und führe sie mit Fragen, nicht mit Behauptungen, zur Frage, woher die Angst hinter den Aspekten kommt.' ),
	);
	foreach ( $d as $k => $x ) { $d[ $k ][1] .= $ref; }
	return $d;
}
function mxab_lehre( $id ) { $a = mxab_lehre_alle(); return $a[ $id ] ?? null; }
// Seit 1.637.4: Fundament-Sitzungen fragen zuerst „Kennst du das schon?“. Wer es kennt, bekommt keine Erklärung, sondern übt am echten Fall (Hinweis für Alma samt Erklärtext für Neue).
function mxab_lehre_fokus( $id ) {
	$d = mxab_lehre( $id ); if ( ! $d ) { return ''; }
	if ( 'abschluss' === $id ) { return $d[5]; }
	return 'KENNT SIE DAS SCHON? Im Schritt „Worum es geht“ hast du gefragt, ob sie das Thema schon kennt. Sagt sie ja (oder zeigt ihre Antwort, dass sie es kennt): erkläre nichts, wiederhole das Modell nicht und lehre nicht. Stelle ihr stattdessen die Erfahrungsfrage des Schritts, arbeite mit ihren eigenen Worten an einem echten Beispiel aus ihrem Leben (ihr eigener Aspekt, ihr eigener Satz, ihr eigener Körper) und prüfe in ein, zwei Rückfragen, ob sie es wirklich anwenden kann. Finde dabei etwas, das für sie neu oder tiefer ist (zum Beispiel Vorteil und Angst hinter ihrem Aspekt) und benenne es als Gewinn dieser Sitzung. Sagt sie nein oder unsicher: erkläre es kurz in eigenen Worten und mit Beispielen aus ihren Antworten, nach diesem Erklärtext: „' . $d[1] . '“. ' . $d[5];
}
function mxab_lehre_schritte( $s ) {
	$d = mxab_lehre( $s['id'] ); if ( ! $d ) { return null; }
	$kennt = 'abschluss' === $s['id'] ? $d[1] . "\n\n" . $d[2] : "Kennst du das schon? Schreib kurz „kenne ich“, dann üben wir es gleich an einem echten Fall von dir. Oder schreib „erklär es mir“, dann bekommst du eine kurze Erklärung.\n\nDanach geht es um deine Erfahrung: " . $d[2];
	return array(
		array( 'f0', 'Ankommen', "Nimm drei langsame Atemzüge, lang ausatmen. Wie geht es dir gerade, 1 (sehr schlecht) bis 10 (sehr gut)?", '' ),
		array( 'f1', 'Worum es geht', $kennt, 'sit' ),
		array( 'f2', 'Bei dir selbst', $d[3], 'gef' ),
		array( 'f3', 'Kleine Übung', $d[4], 'tun' ),
		array( 'f4', 'Abschluss', "Wie geht es dir jetzt, 1 bis 10? Was nimmst du mit? Und sag mir ehrlich: Ist dir das klar, oder soll ich es dir noch einmal anders erklären?", '' ),
	);
}
function mxab_bereiche() {
	return array(
		'selbstwert' => array( 'Selbstwert', 'selbstwert', array( 'selbstwert' ) ),
		'beziehung' => array( 'Beziehungen und Grenzen', 'beziehung|grenzen', array( 'beziehung' ) ),
		'loslassen' => array( 'Loslassen und Verlustangst', 'loslass|verlust', array( 'verlust' ) ),
		'aengste' => array( 'Ängste und Zukunft', 'ängst|aengst|zukunft', array( 'zukunft' ) ),
		'kindheit' => array( 'Kindheit und Familie', 'kindheit|familie', array( 'kindheit' ) ),
		'geld' => array( 'Geld und Arbeit', 'geld|arbeit', array( 'geld', 'arbeit' ) ),
	);
}
function mxab_zahlen_frage() {
	$l = array(); foreach ( mxab_bereiche() as $b ) { $l[] = $b[0]; }
	return implode( ', ', $l );
}
function mxab_pruef_schritte( $s ) {
	$k = (string) ( $s['id'] ?? '' ); $st = mxab_start(); $alt = '';
	if ( ! empty( $st['w'] ) ) { $z = array(); foreach ( mxab_bereiche() as $key => $b ) { if ( isset( $st['w'][ $key ] ) ) { $z[] = $b[0] . ' ' . $st['w'][ $key ]; } } $alt = "\n\nAm Anfang hast du so geantwortet: " . implode( ', ', $z ) . '.'; }
	return array(
		array( 'q0', 'Ankommen', "Nimm drei langsame Atemzüge, lang ausatmen. Wie geht es dir gerade, 1 (sehr schlecht) bis 10 (sehr gut)?", '' ),
		array( 'q1', 'Die Zahlen von damals', "Das ist dein Prüfstein: Wir messen, wo du jetzt stehst, nicht wo du stehen solltest. Gib dir für jeden Bereich eine Zahl von 1 (sehr belastet) bis 10 (ganz in Ordnung): " . mxab_zahlen_frage() . '.' . $alt, '' ),
		array( 'q2', 'Was hat sich verändert?', "Schau auf die Zahlen: Was ist besser geworden, was gleich geblieben, was schlechter? Beschreib es in deinen Worten.", 'sit' ),
		array( 'q3', 'Beweise aus dem Alltag', "Woran siehst du es im Alltag? Nenn zwei, drei konkrete Situationen, in denen du anders reagiert hast als früher (kürzer gegrübelt, Nein gesagt, ruhig geblieben, schneller bemerkt).", 'gef' ),
		array( 'q4', 'Was braucht noch Aufmerksamkeit?', "Wo hat sich wenig bewegt? Welches Thema oder welcher Aspekt will als Nächstes angeschaut werden?", 'tun' ),
		array( 'q5', 'Abschluss', "Wie geht es dir jetzt, 1 bis 10? Was nimmst du aus diesem Prüfstein mit?", '' ),
	);
}
function mxab_pruef_titel( $id ) { return array( 'pruef-1' => 'Prüfstein 1: Wo stehe ich nach zwei Wochen?', 'pruef-2' => 'Prüfstein 2: Zwischenbilanz', 'pruef-3' => 'Prüfstein 3: Endbilanz' )[ $id ] ?? 'Prüfstein'; }

// ---------------------------------------------------------------------------
// 3. Zahlen: Startwert, Prüfsteine, Nachprüfung
// ---------------------------------------------------------------------------
function mxab_zahlen_parse( $text ) {
	$w = array(); $t = (string) $text;
	foreach ( mxab_bereiche() as $key => $b ) {
		if ( preg_match( '/(?:' . $b[1] . ')[^0-9\n]{0,40}?\b(10|[1-9])\b/iu', $t, $m ) ) { $w[ $key ] = (int) $m[1]; }
	}
	return $w;
}
function mxab_z() { $z = get_user_meta( get_current_user_id(), 'mxab_z', true ); return is_array( $z ) ? $z : array(); }
function mxab_start() {
	$z = mxab_z(); if ( ! empty( $z['start']['w'] ) ) { return $z['start']; }
	// Ältere Nutzerinnen: die Zahlen aus der Sitzung „Wo stehe ich?“ nachlesen
	if ( function_exists( 'mxtf_daten' ) ) {
		foreach ( mxtf_daten() as $x ) {
			if ( 'ankommen' !== ( $x['t'] ?? '' ) ) { continue; }
			$w = mxab_zahlen_parse( implode( "\n", (array) ( $x['f'] ?? array() ) ) );
			if ( count( $w ) >= 2 ) { return array( 'ts' => (int) ( $x['ts'] ?? 0 ), 'w' => $w ); }
		}
	}
	return array();
}
function mxab_letzte() { $z = mxab_z(); $p = ! empty( $z['pruef'] ) ? $z['pruef'] : array(); return $p ? end( $p ) : array(); }
function mxab_nach_ende( &$p, $id, $s, $z, $ja ) {
	$typ = (string) ( $s['typ'] ?? '' );
	if ( 'ankommen' === $typ || 'pruef' === $typ ) {
		$w = mxab_zahlen_parse( (string) ( $z['ans']['ankommen' === $typ ? 'a1' : 'q1'] ?? '' ) );
		if ( count( $w ) >= 2 ) {
			$m = mxab_z();
			if ( 'ankommen' === $typ ) { $m['start'] = array( 'ts' => time(), 'w' => $w ); }
			else { $m['pruef'] = array_values( array_filter( (array) ( $m['pruef'] ?? array() ), function ( $x ) use ( $id ) { return ( $x['id'] ?? '' ) !== $id; } ) ); $m['pruef'][] = array( 'id' => $id, 'ts' => time(), 'w' => $w ); }
			update_user_meta( get_current_user_id(), 'mxab_z', $m );
		}
	}
	// Nachprüfung: Ein gelöstes Thema kommt nach zwei und nach weiteren vier Wochen zur kurzen Kontrolle zurück
	unset( $p['np'][ $id ] );
	if ( $ja && 'sitzung' === $typ ) {
		$k = (int) ( $p['npk'][ $id ] ?? 0 );
		if ( $k < 2 ) { $p['np'][ $id ] = current_time( 'timestamp' ) + ( 0 === $k ? 14 : 28 ) * DAY_IN_SECONDS; $p['npk'][ $id ] = $k + 1; }
	}
}

// ---------------------------------------------------------------------------
// 4. Start-Übersicht und Beweis-Ansicht
// ---------------------------------------------------------------------------
function mxab_css() {
	static $g = false; if ( $g ) { return ''; } $g = true;
	$t = '#241a4a'; $m = '#5d5290';
	return '<style>'
		. '.mxab-hero{background:linear-gradient(160deg,#0f0b1f,#1d1440);border:1px solid #d9b95f;border-radius:18px;padding:18px 16px;margin:0 0 12px;color:#e8e1f7}'
		. '.mxab-hero small{display:block;color:#cfc3f5;letter-spacing:.04em}.mxab-hero h3{margin:2px 0 4px;font-size:1.3rem;color:#ebd38f}.mxab-hero p{margin:0 0 6px;color:#e8e1f7}'
		. '.mxab-br{position:relative;height:10px;border-radius:99px;background:#3a2f66;margin:20px 0 8px}.mxab-br i{position:absolute;left:0;top:0;bottom:0;border-radius:99px;background:linear-gradient(90deg,#b8932f,#ebd38f)}.mxab-br b{position:absolute;top:-6px;width:22px;height:22px;border-radius:50%;background:#ebd38f;border:3px solid #0f0b1f;margin-left:-11px}'
		. '.mxab-uf{display:flex;justify-content:space-between;gap:10px;font-size:.8rem;color:#cfc3f5}.mxab-hero .mxk-btn{display:block;text-align:center;margin-top:12px}.mxab-satz{margin:10px 0 0!important;font-style:italic;color:#ebd38f!important}'
		. '.mxab-c{background:#ece6f9;border:1px solid #c4b8ec;border-top:4px solid #d9b95f;border-radius:16px;padding:14px 16px;margin:0 0 12px;color:' . $t . '}.mxab-c h3{margin:0 0 4px;font-size:1.05rem;color:' . $t . '}.mxab-c p,.mxab-c li,.mxab-c td,.mxab-c th,.mxab-c label{color:' . $t . '}.mxab-c .mxab-k{font-size:.82rem;color:' . $m . ';margin:0 0 8px}'
		. '.mxab-g{display:grid;grid-template-columns:repeat(3,1fr);gap:8px}.mxab-g.z2{grid-template-columns:repeat(2,1fr)}'
		. '.mxab-t{display:block;background:#f8f5fe;border:1px solid #c4b8ec;border-radius:14px;padding:10px 8px;text-align:center;color:' . $t . '!important;text-decoration:none!important;line-height:1.25}.mxab-t b{display:block;font-size:.95rem;color:' . $t . '}.mxab-t small{display:block;font-size:.75rem;color:' . $m . ';margin-top:2px}.mxab-t em{display:block;font-style:normal;font-weight:800;font-size:1.15rem;color:#4a3a8a;margin:2px 0}'
		. '.mxab-t.on{border-color:#d9b95f;background:#fff8e4}.mxab-bar{height:6px;border-radius:99px;background:#d8cff2;overflow:hidden;margin-top:6px}.mxab-bar u{display:block;height:100%;background:linear-gradient(90deg,#8a63ff,#5b34d1)}'
		. '.mxab-cols{display:block}@media(min-width:900px){.mxab-cols{display:grid;grid-template-columns:1fr 1fr;gap:12px;align-items:start}.mxab-g.z3d{grid-template-columns:repeat(3,1fr)}}'
		. '.mxab-tab{width:100%;border-collapse:collapse;font-size:.9rem}.mxab-tab th,.mxab-tab td{padding:6px 4px;border-bottom:1px solid #d8cff2;text-align:center}.mxab-tab th:first-child,.mxab-tab td:first-child{text-align:left}'
		. '.mxab-f input,.mxab-f select{width:100%;margin:0 0 8px;padding:10px;border-radius:12px;border:1px solid #b7a9e3;background:#fff;color:' . $t . '}.mxab-f .mxk-btn{width:100%}'
		. '</style>';
}
function mxab_tage_seit_start() {
	$p = function_exists( 'mxtf_prog' ) ? mxtf_prog() : array(); $ts = (int) ( $p['done']['ankommen']['ts'] ?? 0 );
	return $ts ? (int) floor( ( current_time( 'timestamp' ) - $ts ) / DAY_IN_SECONDS ) : -1;
}
function mxab_bruecke_prozent() {
	$st = mxab_start(); $l = mxab_letzte();
	if ( ! empty( $st['w'] ) && ! empty( $l['w'] ) ) {
		$s = 0; $n = 0; foreach ( $l['w'] as $k => $v ) { if ( isset( $st['w'][ $k ] ) ) { $s += max( 0, min( 1, ( $v - $st['w'][ $k ] ) / max( 1, 10 - $st['w'][ $k ] ) ) ); $n++; } }
		if ( $n ) { return (int) round( 100 * $s / $n ); }
	}
	$alle = mxtf_sitzungen(); $p = mxtf_prog(); $f = 0; foreach ( $alle as $id => $x ) { if ( isset( $p['done'][ $id ] ) && ! isset( $p['wdh'][ $id ] ) ) { $f++; } }
	return $alle ? (int) round( 100 * $f / count( $alle ) ) : 0;
}
function mxab_mittel( $w ) { return $w ? round( array_sum( $w ) / count( $w ), 1 ) : 0; }
function mxab_satz_der_woche() {
	$p = mxtf_prog(); $best = 0; $satz = '';
	foreach ( (array) $p['neu'] as $id => $s ) { $ts = (int) ( $p['done'][ $id ]['ts'] ?? 0 ); if ( '' !== trim( (string) $s ) && $ts >= $best ) { $best = $ts; $satz = trim( (string) $s ); } }
	return $satz;
}
function mxab_start_html( $mit_fundament = true ) {
	if ( ! function_exists( 'mxtf_sitzungen' ) ) { return ''; }
	$alle = mxtf_sitzungen(); $p = mxtf_prog(); $n = count( $alle ); $nx = mxtf_naechste(); $tage = mxab_tage_seit_start();
	$st = mxab_start(); $l = mxab_letzte(); $proz = mxab_bruecke_prozent();
	$h = mxab_css();
	// Kopf: die zwei Ufer
	$h .= '<div class="mxab-hero"><small>Die zwei Ufer</small><h3>Von der Version, die reagiert, zu der, die wählt.</h3>';
	$h .= '<div class="mxab-br" role="img" aria-label="' . (int) $proz . ' Prozent des Weges"><i style="width:' . max( 3, min( 100, $proz ) ) . '%"></i><b style="left:' . max( 3, min( 97, $proz ) ) . '%"></b></div><div class="mxab-uf"><span>Ich jetzt</span><span>Meine andere Version</span></div>';
	if ( ! empty( $st['w'] ) ) {
		$a = mxab_mittel( $st['w'] ); $j = ! empty( $l['w'] ) ? mxab_mittel( $l['w'] ) : 0;
		$h .= '<p style="margin-top:10px">Wo ich stehe (Ø von 10, höher ist besser): Start <b>' . esc_html( str_replace( '.', ',', (string) $a ) ) . '</b>' . ( $j ? ' · jetzt <b>' . esc_html( str_replace( '.', ',', (string) $j ) ) . '</b>' : ' · der erste Prüfstein folgt nach zwei Wochen' ) . '</p>';
	} else { $h .= '<p style="margin-top:10px">Mit „Wo stehe ich?“ legst du deinen Ausgangswert fest. Daran messen wir später, was sich verändert hat.</p>'; }
	$satz = mxab_satz_der_woche(); if ( '' !== $satz ) { $h .= '<p class="mxab-satz">„' . esc_html( $satz ) . '“</p>'; }
	if ( $nx ) { list( $s, $wdh ) = $nx; $h .= '<a class="mxk-btn" href="' . esc_url( mxtf_url_sitzung( $s['id'] ) ) . '">' . ( $wdh ? 'Wiederholung' : 'Heute weitergehen' ) . ' · Sitzung ' . (int) $s['nr'] . '</a>'; }
	else { $h .= '<a class="mxk-btn" href="' . esc_url( mxtf_url( array( 'v' => 'pfad' ) ) ) . '">Alle Sitzungen ansehen</a>'; }
	$h .= '<p class="mxk-small" style="margin:10px 0 0;color:#cfc3f5">Empfohlen sind drei bis vier Sitzungen pro Woche, je etwa 30 bis 45 Minuten. Pausen gehören zum Weg.</p></div>';
	// Heute, drei Handgriffe
	$pr = ''; $pu = mxtf_url( array( 'v' => 'beweis' ) ); $pt = 'Prüfstein';
	foreach ( array( 'pruef-1' => 14, 'pruef-2' => 60 ) as $pid => $d ) {
		if ( isset( $p['done'][ $pid ] ) || ! isset( $alle[ $pid ] ) ) { continue; }
		if ( $tage >= $d ) { $pr = 'fällig'; $pu = mxtf_url_sitzung( $pid ); } else { $pr = $tage >= 0 ? 'in ' . ( $d - $tage ) . ' Tagen' : 'nach dem Start'; }
		break;
	}
	if ( '' === $pr ) { $pr = 'alles gemessen'; }
	$g1 = '<div class="mxab-c"><h3>Heute, drei Handgriffe</h3><div class="mxab-g">'
		. '<a class="mxab-t on" href="' . esc_url( $nx ? mxtf_url_sitzung( $nx[0]['id'] ) : mxtf_url( array( 'v' => 'pfad' ) ) ) . '"><b>🧩 Lösen</b><small>' . esc_html( $nx ? mb_strimwidth( $nx[0]['titel'], 0, 34, '…' ) : 'Alle Sitzungen' ) . '</small></a>'
		. '<a class="mxab-t' . ( 'fällig' === $pr ? ' on' : '' ) . '" href="' . esc_url( $pu ) . '"><b>🧪 ' . $pt . '</b><small>' . esc_html( $pr ) . '</small></a>'
		. '<a class="mxab-t" href="' . esc_url( mxtf_url( array( 'v' => 'tage' ) ) ) . '"><b>👁 Beobachten</b><small>Tageseintrag</small></a></div></div>';
	// Beweise statt Fortschritt
	$gel = 0; $vo = 0; $na = 0; $nz = 0;
	foreach ( (array) $p['done'] as $id => $d ) { if ( ! empty( $d['geloest'] ) && in_array( $alle[ $id ]['typ'] ?? '', array( 'sitzung', 'positiv' ), true ) ) { $gel++; } if ( ! empty( $d['vor'] ) && ! empty( $d['nach'] ) ) { $vo += (int) $d['vor']; $na += (int) $d['nach']; $nz++; } }
	$ms = get_user_meta( get_current_user_id(), 'mxab_m', true ); $ms = is_array( $ms ) ? $ms : array();
	$mt = '<a class="mxab-t" href="' . esc_url( mxtf_url( array( 'v' => 'beweis' ) ) ) . '"><b>📏 Meine Messgröße</b><small>festlegen</small></a>';
	if ( ! empty( $ms['name'] ) ) { $lw = ! empty( $ms['werte'] ) ? end( $ms['werte'] )[1] : $ms['start']; $mt = '<a class="mxab-t" href="' . esc_url( mxtf_url( array( 'v' => 'beweis' ) ) ) . '"><b>' . esc_html( mb_strimwidth( $ms['name'], 0, 24, '…' ) ) . '</b><em>' . esc_html( $ms['start'] . ' → ' . $lw ) . '</em><small>' . esc_html( $ms['einheit'] ?? '' ) . '</small></a>'; }
	$g2 = '<div class="mxab-c"><h3>Beweise statt Fortschritt</h3><div class="mxab-g">'
		. '<a class="mxab-t" href="' . esc_url( mxtf_url( array( 'v' => 'beweis' ) ) ) . '"><b>✅ Gelöst</b><em>' . (int) $gel . '</em><small>Themen</small></a>'
		. '<a class="mxab-t" href="' . esc_url( mxtf_url( array( 'v' => 'beweis' ) ) ) . '"><b>↗ Vorher → nachher</b><em>' . ( $nz ? esc_html( str_replace( '.', ',', (string) round( $vo / $nz, 1 ) ) . ' → ' . str_replace( '.', ',', (string) round( $na / $nz, 1 ) ) ) : '–' ) . '</em><small>Ø je Sitzung</small></a>'
		. $mt . '</div><p class="mxab-k" style="margin:8px 0 0"><a href="' . esc_url( mxtf_url( array( 'v' => 'beweis' ) ) ) . '">Alle Beweise ansehen ›</a></p></div>';
	// Meine Bereiche
	$mod = array(); foreach ( mxtf_programm() as $m ) { $mod[ $m['id'] ] = $m['sitzungen']; }
	$t = '';
	foreach ( mxab_bereiche() as $key => $b ) {
		$sv = $st['w'][ $key ] ?? null; $lv = $l['w'][ $key ] ?? null; $f = 0; $c = 0;
		foreach ( $b[2] as $mid ) { foreach ( (array) ( $mod[ $mid ] ?? array() ) as $x ) { $c++; if ( isset( $p['done'][ $x['id'] ] ) && ! isset( $p['wdh'][ $x['id'] ] ) ) { $f++; } } }
		$z = null !== $sv ? $sv . ( null !== $lv ? ' → ' . $lv : '' ) : '–';
		$t .= '<a class="mxab-t" href="' . esc_url( mxtf_url( array( 'v' => 'themen' ) ) ) . '"><b>' . esc_html( $b[0] ) . '</b><em>' . esc_html( $z ) . '</em><small>' . (int) $f . ' von ' . (int) $c . ' Sitzungen</small><div class="mxab-bar"><u style="width:' . ( $c ? max( 3, (int) round( 100 * $f / $c ) ) : 3 ) . '%"></u></div></a>';
	}
	$g3 = '<div class="mxab-c"><h3>Meine Bereiche</h3><p class="mxab-k">Start → jetzt, 1 (sehr belastet) bis 10 (ganz in Ordnung)</p><div class="mxab-g z2 z3d">' . $t . '</div></div>';
	// Fundament
	$fu = ''; $fd = 0; $fn = 0;
	foreach ( $alle as $id => $x ) { if ( 'lehre' !== ( $x['typ'] ?? '' ) || 'abschluss' === $id ) { continue; } $fn++; $ok = isset( $p['done'][ $id ] ); if ( $ok ) { $fd++; } $fu .= '<a class="mxab-t' . ( $ok ? '' : '' ) . '" href="' . esc_url( mxtf_url_sitzung( $id ) ) . '"><b>' . ( $ok ? '✔ ' : '○ ' ) . esc_html( mb_strimwidth( $x['titel'], 0, 26, '…' ) ) . '</b></a>'; }
	$g4 = ( $fn && $mit_fundament ) ? '<div class="mxab-c"><h3>Fundament</h3><p class="mxab-k">' . ( $fd >= $fn ? 'Dein Fundament steht. Du kannst jede Sitzung wiederholen.' : (int) $fd . ' von ' . (int) $fn . ': Spüren, Modell, Beobachter, Stimmen, Anker. Das trägt alles Weitere.' ) . '</p><div class="mxab-g z2 z3d">' . $fu . '</div></div>' : '';
	$vs = function_exists( 'mxfx_vorschlag_html' ) ? mxfx_vorschlag_html() : '';
	return $h . '<div class="mxab-cols"><div>' . $g1 . $g2 . '</div><div>' . $g3 . $g4 . '</div></div>' . $vs;
}
function mxab_beweis_html() {
	if ( ! function_exists( 'mxtf_sitzungen' ) ) { return ''; }
	$alle = mxtf_sitzungen(); $p = mxtf_prog(); $st = mxab_start(); $z = mxab_z(); $pr = (array) ( $z['pruef'] ?? array() );
	$h = mxab_css();
	if ( function_exists( 'mxwt_stand_karte' ) && function_exists( 'mxen_karte_html' ) ) { $h .= ( function_exists( 'mxwt_css' ) ? mxwt_css() : '' ) . mxen_karte_html( '#8a5a2b', '📍 Wo ich stehe', mxwt_stand_karte() ); } // seit 1.683.0 hier statt in der Übersicht
	// Bereiche
	$h .= '<div class="mxab-c"><h3>Meine Bereiche: Start und jetzt</h3><p class="mxab-k">1 (sehr belastet) bis 10 (ganz in Ordnung). Höher ist besser.</p>';
	if ( empty( $st['w'] ) ) { $h .= '<p>Noch kein Ausgangswert. Er entsteht in der Sitzung „Wo stehe ich?“.</p>'; }
	else {
		$h .= '<table class="mxab-tab"><tr><th>Bereich</th><th>Start</th>'; foreach ( $pr as $i => $x ) { $h .= '<th>P' . ( $i + 1 ) . '</th>'; } $h .= '</tr>';
		foreach ( mxab_bereiche() as $k => $b ) {
			if ( ! isset( $st['w'][ $k ] ) && ! array_filter( array_column( $pr, 'w' ), function ( $w ) use ( $k ) { return isset( $w[ $k ] ); } ) ) { continue; }
			$h .= '<tr><td>' . esc_html( $b[0] ) . '</td><td>' . ( isset( $st['w'][ $k ] ) ? (int) $st['w'][ $k ] : '–' ) . '</td>';
			foreach ( $pr as $x ) { $v = $x['w'][ $k ] ?? null; $d = ( null !== $v && isset( $st['w'][ $k ] ) ) ? $v - $st['w'][ $k ] : null; $h .= '<td>' . ( null !== $v ? (int) $v . ( null !== $d && 0 !== $d ? ' <small>(' . ( $d > 0 ? '+' : '' ) . (int) $d . ')</small>' : '' ) : '–' ) . '</td>'; }
			$h .= '</tr>';
		}
		$h .= '</table>';
		if ( ! $pr ) { $h .= '<p class="mxab-k" style="margin-top:8px">Der erste Prüfstein folgt nach etwa zwei Wochen, der zweite nach etwa zwei Monaten.</p>'; }
	}
	$h .= '</div>';
	// Sitzungen vorher nachher
	$v = ''; $vo = 0; $na = 0; $nz = 0;
	foreach ( (array) $p['done'] as $id => $d ) { if ( empty( $d['vor'] ) || empty( $d['nach'] ) || ! isset( $alle[ $id ] ) ) { continue; } $nz++; $vo += (int) $d['vor']; $na += (int) $d['nach']; $v .= '<li>' . esc_html( $alle[ $id ]['titel'] ) . ': ' . (int) $d['vor'] . ' → ' . (int) $d['nach'] . '</li>'; }
	$h .= '<div class="mxab-c"><h3>Meine Sitzungen: vorher und nachher</h3>' . ( $nz ? '<p class="mxab-k">Durchschnitt: ' . esc_html( str_replace( '.', ',', (string) round( $vo / $nz, 1 ) ) . ' → ' . str_replace( '.', ',', (string) round( $na / $nz, 1 ) ) ) . ' (wie es dir geht, 1 bis 10)</p><ul style="margin:0;padding-left:18px">' . $v . '</ul>' : '<p>Sobald du Sitzungen abgeschlossen hast, siehst du hier, wie es dir davor und danach ging.</p>' ) . '</div>';
	// Gelöst und Nachprüfung
	$gel = 0; foreach ( (array) $p['done'] as $id => $d ) { if ( ! empty( $d['geloest'] ) && in_array( $alle[ $id ]['typ'] ?? '', array( 'sitzung', 'positiv' ), true ) ) { $gel++; } }
	$np = array(); foreach ( (array) ( $p['np'] ?? array() ) as $id => $due ) { if ( isset( $alle[ $id ] ) ) { $np[] = esc_html( $alle[ $id ]['titel'] ) . ' (ab ' . esc_html( wp_date( 'j.n.', (int) $due ) ) . ')'; } }
	$h .= '<div class="mxab-c"><h3>Gelöst und wieder geprüft</h3><p>' . (int) $gel . ' Themen hast du als integriert abgeschlossen. Nach zwei und nach sechs Wochen kommt jedes Thema kurz zur Kontrolle zurück, denn erst im Alltag zeigt sich, ob es wirklich weg ist.</p>' . ( $np ? '<p class="mxab-k">Kommt zur Kontrolle: ' . implode( ', ', $np ) . '</p>' : '' ) . '</div>';
	// Messgröße
	$ms = get_user_meta( get_current_user_id(), 'mxab_m', true ); $ms = is_array( $ms ) ? $ms : array(); $ap = esc_url( admin_url( 'admin-post.php' ) );
	$h .= '<div class="mxab-c"><h3>Meine Messgröße im Alltag</h3>';
	if ( empty( $ms['name'] ) ) {
		$h .= '<p class="mxab-k">Wähle etwas Messbares aus deinem Alltag, das sich mit dem Thema verändern soll, zum Beispiel: Wie lange grüble ich abends (Minuten)? Wie oft sage ich Nein (pro Woche)? Wie stark ist die Anspannung vor einem Gespräch (1 bis 10)?</p>'
			. '<form class="mxab-f" method="post" action="' . $ap . '"><input type="hidden" name="action" value="mxab_m_set">' . wp_nonce_field( 'mxtf', '_wpnonce', true, false ) . '<input name="name" maxlength="80" placeholder="Was messe ich? (zum Beispiel Grübeln abends)" required><input name="einheit" maxlength="20" placeholder="Einheit (Minuten, mal, 1 bis 10)"><input name="start" type="number" step="any" placeholder="Wert heute" required><button class="mxk-btn" type="submit">Messgröße festlegen</button></form>';
	} else {
		$h .= '<p><b>' . esc_html( $ms['name'] ) . '</b> (' . esc_html( $ms['einheit'] ?? '' ) . '): Start ' . esc_html( $ms['start'] ) . '</p>';
		if ( ! empty( $ms['werte'] ) ) { $h .= '<ul style="margin:0 0 8px;padding-left:18px">'; foreach ( array_slice( $ms['werte'], -8 ) as $w ) { $h .= '<li>' . esc_html( wp_date( 'j.n.', (int) $w[0] ) . ': ' . $w[1] ) . '</li>'; } $h .= '</ul>'; }
		$h .= '<form class="mxab-f" method="post" action="' . $ap . '"><input type="hidden" name="action" value="mxab_m_add">' . wp_nonce_field( 'mxtf', '_wpnonce', true, false ) . '<input name="wert" type="number" step="any" placeholder="Wert heute" required><button class="mxk-btn" type="submit">Wert eintragen</button></form>'
			. '<form class="mxab-f" method="post" action="' . $ap . '" onsubmit="return confirm(\'Messgröße wirklich entfernen?\')"><input type="hidden" name="action" value="mxab_m_weg">' . wp_nonce_field( 'mxtf', '_wpnonce', true, false ) . '<button class="mxk-btn mxk-btn2" type="submit">Andere Messgröße wählen</button></form>';
	}
	$h .= '</div>';
	// Belege
	$b = array(); if ( function_exists( 'mxtf_daten' ) ) { foreach ( array_reverse( mxtf_daten() ) as $x ) { if ( 'belege' !== ( $x['t'] ?? '' ) ) { continue; } $tx = trim( (string) ( $x['f']['sit'] ?? '' ) ); if ( '' !== $tx ) { $b[] = '<li>' . esc_html( wp_date( 'j.n.Y', (int) $x['ts'] ) . ': ' . mb_strimwidth( $tx, 0, 160, '…' ) ) . '</li>'; } if ( count( $b ) >= 6 ) { break; } } }
	$h .= '<div class="mxab-c"><h3>Belege aus dem Alltag</h3>' . ( $b ? '<ul style="margin:0;padding-left:18px">' . implode( '', $b ) . '</ul>' : '<p>Hier erscheinen die Momente, in denen du schon so gehandelt hast, als wäre das Thema gelöst. Du findest die Übung unter Themen: „Heute als sie gehandelt“.</p>' ) . '<p class="mxab-k" style="margin:8px 0 0"><a href="' . esc_url( mxtf_url( array( 't' => 'belege' ) ) ) . '">Einen Beleg eintragen ›</a></p></div>';
	return $h;
}
add_action( 'admin_post_mxab_m_set', function () {
	if ( function_exists( 'mxtf_post_ok' ) ) { mxtf_post_ok(); }
	$m = array( 'name' => mb_substr( sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) ), 0, 80 ), 'einheit' => mb_substr( sanitize_text_field( wp_unslash( $_POST['einheit'] ?? '' ) ), 0, 20 ), 'start' => (float) str_replace( ',', '.', (string) wp_unslash( $_POST['start'] ?? 0 ) ), 'ts' => time(), 'werte' => array() );
	if ( '' !== $m['name'] ) { update_user_meta( get_current_user_id(), 'mxab_m', $m ); }
	mxtf_back( array( 'v' => 'beweis' ) );
} );
add_action( 'admin_post_mxab_m_add', function () {
	if ( function_exists( 'mxtf_post_ok' ) ) { mxtf_post_ok(); }
	$m = get_user_meta( get_current_user_id(), 'mxab_m', true );
	if ( is_array( $m ) && ! empty( $m['name'] ) && isset( $_POST['wert'] ) ) { $m['werte'][] = array( time(), (float) str_replace( ',', '.', (string) wp_unslash( $_POST['wert'] ) ) ); $m['werte'] = array_slice( $m['werte'], -60 ); update_user_meta( get_current_user_id(), 'mxab_m', $m ); }
	mxtf_back( array( 'v' => 'beweis' ) );
} );
add_action( 'admin_post_mxab_m_weg', function () {
	if ( function_exists( 'mxtf_post_ok' ) ) { mxtf_post_ok(); }
	delete_user_meta( get_current_user_id(), 'mxab_m' );
	mxtf_back( array( 'v' => 'beweis' ) );
} );
// Start und Beweise in die Alma-Seite einsetzen (vor dem Rahmen aus 77b, der bei 60 läuft)
// ---------------------------------------------------------------------------
// Alle Gespräche mit Alma an einem Ort (seit 1.638.0): freie Gespräche, abgeschlossene und laufende Sitzungen
// ---------------------------------------------------------------------------
function mxab_gespraeche_items( $max = 80, $nur_frei = false ) {
	$uid = get_current_user_id(); $roh = array(); $nm = function_exists( 'mxtf_name' ) ? mxtf_name() : 'Alma';
	$meta = function ( $k ) use ( $uid ) { $d = get_user_meta( $uid, $k, true ); return is_array( $d ) ? $d : array(); };
	$hat_u = function ( $msgs ) { foreach ( (array) $msgs as $m ) { if ( 'u' === ( $m['r'] ?? '' ) ) { return true; } } return false; };
	$erste = function ( $msgs ) { foreach ( (array) $msgs as $m ) { if ( 'u' === ( $m['r'] ?? '' ) ) { return trim( mb_strimwidth( preg_replace( '/\s+/u', ' ', (string) ( $m['t'] ?? '' ) ), 0, 52, ' …' ) ); } } return ''; };
	foreach ( $meta( 'mxtf_gespr' ) as $x ) { if ( ! empty( $x['msgs'] ) && $hat_u( $x['msgs'] ) ) { $roh[] = array( 'ts' => (int) ( $x['ts'] ?? 0 ), 't' => $erste( $x['msgs'] ) ?: 'Freies Gespräch', 's' => 'Frei gesprochen mit ' . $nm, 'm' => $x['msgs'] ); } }
	foreach ( $nur_frei ? array() : $meta( 'mxtf_chats' ) as $runden ) {
		if ( isset( $runden['msgs'] ) ) { $runden = array( $runden ); }
		foreach ( (array) $runden as $x ) { if ( ! empty( $x['msgs'] ) ) { $roh[] = array( 'ts' => (int) ( $x['ts'] ?? 0 ), 't' => (string) ( $x['t'] ?? 'Sitzung' ), 's' => 'Sitzung', 'm' => $x['msgs'] ); } }
	}
	foreach ( $nur_frei ? array() : $meta( 'mxtf_arch' ) as $x ) {
		if ( empty( $x['msgs'] ) ) { continue; } $dopp = false;
		foreach ( $roh as $r ) { if ( $r['t'] === (string) ( $x['t'] ?? '' ) && abs( $r['ts'] - (int) ( $x['ts'] ?? 0 ) ) < 300 ) { $dopp = true; break; } }
		if ( ! $dopp ) { $roh[] = array( 'ts' => (int) ( $x['ts'] ?? 0 ), 't' => (string) ( $x['t'] ?? 'Sitzung' ), 's' => 'Sitzung', 'm' => $x['msgs'] ); }
	}
	$sitz = function_exists( 'mxtf_sitzungen' ) ? mxtf_sitzungen() : array();
	foreach ( $nur_frei ? array() : $meta( 'mxtf_sess' ) as $id => $z ) {
		if ( empty( $z['msgs'] ) || ! $hat_u( $z['msgs'] ) ) { continue; }
		$ts = 0; foreach ( $z['msgs'] as $m ) { $ts = max( $ts, (int) ( $m['ts'] ?? 0 ) ); }
		$roh[] = array( 'ts' => $ts ?: time(), 't' => ( $sitz[ $id ]['titel'] ?? (string) $id ), 's' => 'Sitzung läuft noch', 'm' => $z['msgs'] );
	}
	usort( $roh, function ( $a, $b ) { return $b['ts'] <=> $a['ts']; } );
	$o = array();
	foreach ( array_slice( $roh, 0, $max ) as $r ) {
		$b = '<div class="mxtf-chat" style="max-height:none">';
		foreach ( (array) $r['m'] as $m ) {
			$t = (string) ( $m['t'] ?? '' ); if ( '' === $t ) { continue; }
			$b .= 's' === ( $m['r'] ?? '' ) ? '<p class="mxk-small" style="text-align:center;margin:4px 0">' . esc_html( $t ) . '</p>' : mxtf_bubble( 'u' === ( $m['r'] ?? '' ) ? 'u' : 'a', $t );
		}
		$b .= '</div>';
		$o[] = array( 't' => ( $r['ts'] ? wp_date( 'j.n.', $r['ts'] ) . ' · ' : '' ) . $r['t'], 's' => $r['s'] . ( $r['ts'] ? ', ' . wp_date( 'H:i', $r['ts'] ) . ' Uhr' : '' ), 'g' => ( $nur_frei ? 'Freie Gespräche · ' : '' ) . ( $r['ts'] ? wp_date( 'F Y', $r['ts'] ) : 'Früher' ), 'h' => '<h4 style="margin:0 0 8px">' . esc_html( $r['t'] ) . '</h4>' . $b );
	}
	return $o;
}

// Seit 1.639.0: der Kurs wie im Lehrplan. Links Module und Sitzungen, rechts die ganze Sitzung mit allen Runden, Datum und Lektion.
function mxab_sitzungen_items() {
	if ( ! function_exists( 'mxtf_programm' ) ) { return array(); }
	$uid = get_current_user_id(); $nm = function_exists( 'mxtf_name' ) ? mxtf_name() : 'Alma'; $p = mxtf_prog();
	$lauf = get_user_meta( $uid, 'mxtf_sess', true ); $lauf = is_array( $lauf ) ? $lauf : array();
	$prog = mxtf_programm(); $ges = 0; foreach ( $prog as $m ) { $ges += count( $m['sitzungen'] ); }
	$chat = function ( $msgs ) {
		$b = '<div class="mxtf-chat" style="max-height:none">';
		foreach ( (array) $msgs as $m ) {
			$t = (string) ( $m['t'] ?? '' ); if ( '' === $t ) { continue; }
			$b .= 's' === ( $m['r'] ?? '' ) ? '<div class="mxtf-step">' . esc_html( $t ) . '</div>' : mxtf_bubble( 'u' === ( $m['r'] ?? '' ) ? 'u' : 'a', $t );
		}
		return $b . '</div>';
	};
	$o = array(); $mn = 0;
	foreach ( $prog as $m ) {
		$mn++; $gt = $mn . '. ' . preg_replace( '/^[^\p{L}\p{N}]+/u', '', (string) $m['titel'] );
		foreach ( $m['sitzungen'] as $s ) {
			$id = $s['id']; $d = $p['done'][ $id ] ?? array(); $runden = mxtf_chat_liste( $id, $s['titel'] ); $l = isset( $lauf[ $id ]['msgs'] ) ? $lauf[ $id ]['msgs'] : array();
			$hatl = false; foreach ( (array) $l as $x ) { if ( 'u' === ( $x['r'] ?? '' ) ) { $hatl = true; } }
			$n = count( $runden ) + ( $hatl ? 1 : 0 ); $ts = $d['ts'] ?? 0; if ( $runden ) { $e = end( $runden ); $ts = max( (int) $ts, (int) $e['ts'] ); }
			$st = $hatl ? '💬 läuft' : ( $d ? ( ! empty( $d['skip'] ) ? '✓ übersprungen' : '✅ geschafft' ) : ( $n ? '💬 begonnen' : '⚪ noch nicht gemacht' ) );
			$sub = $st . ( $n ? ' · ' . $n . ( 1 === $n ? ' Runde' : ' Runden' ) : '' ) . ( $ts ? ' · zuletzt ' . wp_date( 'j.n.Y', (int) $ts ) : '' );
			$h = '<p class="mxk-small" style="margin:0 0 2px">' . esc_html( 'Modul ' . $mn . ' von ' . count( $prog ) . ': ' . $m['titel'] ) . '</p><h4 style="margin:0 0 4px">' . esc_html( 'Sitzung ' . (int) ( $s['nr'] ?? 0 ) . ' von ' . $ges . ': ' . $s['titel'] ) . '</h4>'
				. '<p class="mxk-small" style="margin:0 0 10px">' . esc_html( $sub ) . ( ! empty( $d['n'] ) ? ' · ' . (int) $d['n'] . 'x gemacht' : '' ) . ( isset( $d['vor'], $d['nach'] ) && ( $d['vor'] || $d['nach'] ) ? ' · Gefühl vorher ' . (int) $d['vor'] . ', nachher ' . (int) $d['nach'] : '' ) . '</p>';
			if ( ! $n ) { $h .= '<p>Diese Sitzung hast du noch nicht gemacht. Du startest sie im Reiter „Weg“ von ' . esc_html( $nm ) . '.</p>'; }
			if ( $hatl ) { $h .= '<h5 style="margin:10px 0 6px">Läuft gerade (noch nicht abgeschlossen)</h5>' . $chat( $l ); }
			$k = count( $runden );
			foreach ( array_reverse( $runden, true ) as $i => $x ) {
				$h .= '<h5 style="margin:14px 0 6px">' . ( $k > 1 ? 'Runde ' . ( $i + 1 ) . ' von ' . $k . ' · ' : '' ) . esc_html( wp_date( 'j. F Y, H:i', (int) $x['ts'] ) ) . ' Uhr</h5>' . $chat( $x['msgs'] );
			}
			$o[] = array( 't' => $s['titel'], 's' => $sub, 'g' => $gt, 'h' => $h );
		}
	}
	return $o;
}

// Seit 1.641.0: Thema = Gespräch mit Alma und Formular auf einer Seite, mit Hilfe an jedem Feld
function mxab_thema_alma( $t, $th ) {
	if ( ! function_exists( 'mxtf_begleiter' ) ) { return ''; }
	$nm = function_exists( 'mxtf_name' ) ? mxtf_name() : 'Alma';
	$js = '<script>(function(){var F=null,C=document.getElementById("mxtf-chat");if(!C)return;var TH=' . wp_json_encode( (string) $th[0] ) . ';'
		. 'function msg(){return document.getElementById("mxtf-msg")}function snd(){return document.getElementById("mxtf-send")}'
		. 'document.querySelectorAll(".mxtf-f textarea").forEach(function(ta){var l=ta.id?document.querySelector("label[for=\\""+ta.id+"\\"]"):null;if(!l)return;var b=document.createElement("button");b.type="button";b.className="mxab-hilfe";b.textContent="🦋 "+' . wp_json_encode( $nm ) . '+" hilft mir hier";'
		. 'b.addEventListener("click",function(){F=ta;var n=l.childNodes[0]?l.childNodes[0].textContent.trim():"dieses Feld";var m=msg(),s=snd();if(!m||!s)return;m.value="Ich bin beim Thema „"+TH+"“ und weiß bei „"+n+"“ nicht, was ich schreiben soll. Hilf mir mit ein bis zwei kurzen Fragen und schlag mir danach einen Satz für dieses Feld vor, den ich übernehmen kann.";C.scrollIntoView({behavior:"smooth",block:"center"});s.click()});l.parentNode.insertBefore(b,l.nextSibling)});'
		. 'new MutationObserver(function(ms){ms.forEach(function(x){[].forEach.call(x.addedNodes,function(n){if(!F||!n.querySelector)return;var m=n.classList&&n.classList.contains("a")?n:n.querySelector(".mxtf-m.a");if(!m||m.classList.contains("typ")||m.querySelector(".mxab-uebern"))return;var tx=m.textContent;if(!tx||tx.length<20)return;var u=document.createElement("button");u.type="button";u.className="mxab-uebern";u.textContent="↓ In das Feld übernehmen";var ta=F;u.addEventListener("click",function(){ta.value=(ta.value?ta.value+"\n":"")+tx;ta.focus();ta.scrollIntoView({behavior:"smooth",block:"center"})});m.appendChild(u)})})}).observe(C,{childList:true,subtree:true,characterData:true});})();</script>';
	$css = '<style>html body .mxkt.mxal .mxab-hilfe{display:inline-block;margin:4px 0 6px;padding:6px 12px;border-radius:99px;border:1px solid #b7a9e3!important;background:#fff!important;color:#4a3a8a!important;-webkit-text-fill-color:#4a3a8a!important;font:inherit;font-size:.85rem;cursor:pointer}html body .mxkt.mxal .mxab-uebern{display:block;margin:8px 0 0;padding:6px 12px;border-radius:12px;border:1px solid #b88a2e!important;background:#fff6dc!important;color:#241800!important;-webkit-text-fill-color:#241800!important;font:inherit;font-size:.85rem;cursor:pointer}</style>';
	return $css . '<details class="mxtf-b" open><summary>🦋 Mit ' . esc_html( $nm ) . ' darüber sprechen</summary><div style="padding:0 6px 10px">' . mxtf_begleiter( $t ) . '</div></details>' . $js;
}

// Seit 1.642.0: eigene Abläufe für Aspekt-Sitzungen und für Ego-Muster
function mxab_aspekt_ids() { return array( 'inneres-kind', 'beschuetzer', 'antreiber', 'rebell', 'helfer', 'schatten' ); }
function mxab_ego_ids() { return array( 'ego-stolz', 'spirituelles-ego', 'besser-besonders', 'selbstueberschaetzung', 'egoismus', 'narzissmus' ); }
function mxab_aspekt_schritte( $s ) {
	$id = (string) ( $s['id'] ?? '' ); $asp = in_array( $id, mxab_aspekt_ids(), true ); if ( ! $asp && ! in_array( $id, mxab_ego_ids(), true ) ) { return array(); }
	$T = (string) $s['titel']; $erkl = ! empty( $s['erkl'] ) ? $s['erkl'] . "\n\n" : ''; $imp = (string) ( $s['impuls'] ?? '' );
	$an = array( 'g0', 'Ankommen', "Nimm drei langsame Atemzüge, lang ausatmen. Wie geht es dir gerade, 1 (sehr schlecht) bis 10 (sehr gut)? Und was ist heute da?", '' );
	if ( $asp ) {
		return array( $an,
			array( 'g1', 'Wann er übernimmt', "Heute geht es um einen Aspekt, also eine Rolle in dir: {$T}.\n\n" . $erkl . $imp . "\n\nErkennst du ihn? Denk an eine konkrete Situation aus letzter Zeit, in der er am Steuer war. Was ist passiert, und wie hast du dich verhalten?", 'sit' ),
			array( 'g2', 'Was du dabei fühlst', "Spür in diese Situation hinein: Was fühlst du, wenn er übernimmt, und wo im Körper sitzt das? Wie stark ist es, 0 bis 10? Wenn du nichts spürst: Was bist du in dem Moment ausgewichen?", 'gef' ),
			array( 'g3', 'Was er für dich tut', "Jeder Aspekt hat einen Vorteil, sonst würde er nicht übernehmen. Was bringt dir dieser Aspekt in dem Moment, wie stehst du durch ihn da? Und wovor schützt er dich? Was wäre schwer zu spüren, wenn er nicht übernähme?", 'schutz' ),
			array( 'g4', 'Der Satz, den er spricht', "Welchen Satz über dich oder das Leben spricht dieser Aspekt? Schreib ihn so, wie er in dir klingt. Wenn du ihn nicht findest, frag dich: Und was würde das über mich bedeuten?", 'gedanke' ),
			array( 'g5', 'Woher er kommt', "Woher kennst du ihn? Wann ist er entstanden, wer hat das vorgelebt oder gesagt, und was war damals los? Es muss nicht die Kindheit sein.", 'herkunft' ),
			array( 'g6', 'Ist der Satz wahr, und was ist sein Gegenpol?', "Jetzt prüfen wir den Satz: Ist er wirklich ganz wahr? Welche echten Belege gibt es dagegen?\n\nUnd dann: Jeder Aspekt hat eine andere Seite, die er dir nicht erlaubt. Was verbietest du dir, solange er am Steuer ist?", 'wahr' ),
			array( 'g7', 'Der Blick des Beobachters', "Schau jetzt von außen, als der Beobachter, der alle deine Aspekte sieht, ohne einer zu sein. Der Beobachter steht für sich. Was siehst du, wenn du {$T} und seine andere Seite nebeneinander betrachtest? Welcher neue, ehrliche Satz fühlt sich stimmiger an? Er muss nicht perfekt sein.", 'neu' ),
			array( 'g8', 'Kleine Übung bis zum nächsten Mal', "Wie erkennst du diesen Aspekt in den nächsten Tagen im Alltag, und was tust du in dem Moment anders? Es darf etwas ganz Kleines sein. Wenn du magst, schlage ich dir etwas vor.", 'tun' ),
			array( 'g9', 'Abschluss', "Wie geht es dir jetzt, 1 bis 10? Was nimmst du aus der Sitzung mit? Sag mir ehrlich: Fühlt sich das Thema gelöst an, oder braucht es noch eine Runde?", '' ),
		);
	}
	return array( $an,
		array( 'g1', 'Worum es geht', "Heute geht es um: {$T}.\n\n" . $erkl . $imp . "\n\nSchau ehrlich und ohne Urteil hin: Wo zeigt sich das bei dir, in einer konkreten Situation aus letzter Zeit?", 'sit' ),
		array( 'g2', 'Was du dabei fühlst', "Was fühlst du in dieser Situation, und wo im Körper? Und wie fühlt es sich an, wenn du dir vorstellst, dass dieses Muster ganz wegfiele?", 'gef' ),
		array( 'g3', 'Was es für dich tut', "Jedes Muster schützt vor etwas. Was bringt es dir, wie stehst du dadurch da, und wovor schützt es dich?", 'schutz' ),
		array( 'g4', 'Woher es kommt', "Woher kennst du das? Wann ist es entstanden, und wer hat es dir vorgelebt oder beigebracht? Es muss nicht die Kindheit sein.", 'herkunft' ),
		array( 'g5', 'Der ehrliche Blick', "Wo hilft dir das wirklich, und wo kostet es dich etwas, in Beziehungen, im Beruf oder in dir selbst? Schreib beides, es gibt hier kein Richtig oder Falsch.", 'wahr' ),
		array( 'g6', 'Neuer Satz', "Schau von außen, als der Beobachter, der alle deine Aspekte sieht, ohne einer zu sein. Welcher neue, ehrliche Satz fühlt sich stimmiger an? Er muss nicht perfekt sein.", 'neu' ),
		array( 'g7', 'Kleine Übung bis zum nächsten Mal', "Was nimmst du dir bis zum nächsten Mal vor, das zu diesem Satz passt? Es darf etwas ganz Kleines sein. Wenn du magst, schlage ich dir etwas vor.", 'tun' ),
		array( 'g8', 'Abschluss', "Wie geht es dir jetzt, 1 bis 10? Was nimmst du mit? Sag mir ehrlich: Fühlt sich das Thema gelöst an, oder braucht es noch eine Runde?", '' ),
	);
}
add_action( 'wp_ajax_mxab_feldhilfe', function () {
	check_ajax_referer( 'mxtf_chat' ); if ( ! function_exists( 'mxtf_ok' ) || ! mxtf_ok() ) { wp_send_json_error( 'Kein Zugriff.' ); }
	if ( ! function_exists( 'mxw_claude' ) ) { wp_send_json_error( 'Die KI-Verbindung ist nicht aktiv.' ); }
	$t = sanitize_key( $_POST['t'] ?? '' ); $th = mxtf_thema( $t ); $fk = preg_replace( '/^f_/', '', sanitize_key( $_POST['feld'] ?? '' ) ); $fl = mxtf_felder_fuer( $t );
	if ( ! $th || ! isset( $fl[ $fk ] ) ) { wp_send_json_error( 'Dieses Feld gibt es nicht.' ); }
	$v = json_decode( wp_unslash( $_POST['v'] ?? '' ), true ); $v = is_array( $v ) ? $v : array(); $bis = '';
	foreach ( $fl as $k => $f ) { $w = trim( sanitize_textarea_field( (string) ( $v[ 'f_' . $k ] ?? '' ) ) ); if ( '' !== $w && $k !== $fk ) { $bis .= '- ' . $f[0] . ': ' . mb_substr( $w, 0, 500 ) . "\n"; } }
	$eigen = trim( sanitize_textarea_field( (string) ( $v[ 'f_' . $fk ] ?? '' ) ) );
	$q = "Ich fülle gerade mein Formular zum Thema „" . $th[0] . "“ aus und komme beim Feld „" . $fl[ $fk ][0] . "“ nicht weiter. Die Frage dort lautet: " . $fl[ $fk ][1] . "\n\n"
		. ( '' !== $bis ? "Das habe ich in den anderen Feldern schon geschrieben:\n" . $bis . "\n" : '' ) . ( '' !== $eigen ? "In diesem Feld steht schon: " . mb_substr( $eigen, 0, 500 ) . "\n\n" : '' )
		. "Bitte hilf mir kurz: Schreib eine bis zwei einfache Fragen, die mir helfen, darauf zu kommen (höchstens drei Sätze, in meinem Ton). Danach schreib in einer neuen Zeile genau 'SATZ: ' und einen Vorschlag in der Ich-Form, den ich übernehmen oder ändern kann. Mach keine Diagnose und behaupte nichts über mich, was ich nicht geschrieben habe.";
	$st3 = mxtf_system_teile( $t, false );
	$r = mxw_claude( array( $st3, function_exists( 'mxwt_prompt' ) ? mxwt_prompt() : '' ), array( array( 'role' => 'user', 'content' => $q ) ), 700, 'wandel' );
	if ( ! $r[0] ) { wp_send_json_error( $r[1] ); }
	$tx = trim( (string) $r[1] ); $satz = '';
	if ( preg_match( '/^\s*SATZ:\s*(.+)$/mu', $tx, $m ) ) { $satz = trim( $m[1], " \t„“\"" ); $tx = trim( preg_replace( '/^\s*SATZ:.*$/mu', '', $tx ) ); }
	wp_send_json_success( array( 't' => $tx, 'satz' => $satz ) );
} );

// Das Formular zum Thema der Sitzung, vorbefüllt mit dem, was du in der laufenden Sitzung schon geschrieben hast
function mxab_sitzung_formular( $id ) {
	if ( ! function_exists( 'mxtf_sitzungen' ) || ! function_exists( 'mxtf_thema' ) ) { return ''; }
	$alle = mxtf_sitzungen(); if ( ! isset( $alle[ $id ] ) || ! in_array( $alle[ $id ]['typ'] ?? '', array( 'sitzung', 'positiv' ), true ) || ! mxtf_thema( $id ) ) { return ''; }
	$s = $alle[ $id ]; $laufend = mxtf_sess(); $z = $laufend[ $id ] ?? array(); $pre = array();
	if ( ! empty( $z['ans'] ) ) { foreach ( mxtf_schritte( $s, ! empty( $z['wdh'] ), array() ) as $st ) { if ( '' !== $st[3] && ! empty( $z['ans'][ $st[0] ] ) ) { $pre[ $st[3] ] = trim( ( $pre[ $st[3] ] ?? '' ) . "\n" . $z['ans'][ $st[0] ] ); } } }
	$h = '<div class="mxk-card mxtf-f"><h3>📝 Mein Eintrag zu „' . esc_html( $s['titel'] ) . '“</h3><p class="mxk-small">' . ( $pre ? 'Das hast du in dieser Sitzung schon geschrieben, du kannst es ergänzen. ' : '' ) . 'Du kannst auch selbst schreiben. Beim Beenden der Sitzung wird alles in diesen Eintrag übernommen. Nur du siehst das.</p>'
		. '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxtf_save"><input type="hidden" name="t" value="' . esc_attr( $id ) . '"><input type="hidden" name="sz" value="' . esc_attr( $id ) . '">' . wp_nonce_field( 'mxtf', '_wpnonce', true, false );
	foreach ( mxtf_felder_fuer( $id ) as $k => $f ) { $h .= mxtf_feld_html( $k, $f, $pre[ $k ] ?? '' ); }
	$h .= '<p style="text-align:center"><button class="mxk-btn">Eintrag speichern</button></p></form>';
	$nm = function_exists( 'mxtf_name' ) ? mxtf_name() : 'Alma';
	$h .= '<script>(function(){var f=document.currentScript.previousElementSibling;if(!f)return;var U=' . wp_json_encode( admin_url( 'admin-ajax.php' ) ) . ',N=' . wp_json_encode( wp_create_nonce( 'mxtf_chat' ) ) . ',T=' . wp_json_encode( $id ) . ',NM=' . wp_json_encode( $nm ) . ';'
		. 'function vals(){var o={};f.querySelectorAll("textarea").forEach(function(t){o[t.name]=t.value});return o}'
		. 'f.querySelectorAll("textarea").forEach(function(ta){var l=ta.id?f.querySelector("label[for=\\""+ta.id+"\\"]"):null;if(!l)return;var b=document.createElement("button");b.type="button";b.className="mxab-hilfe";b.textContent="🦋 "+NM+" hilft mir hier";var box=document.createElement("div");box.className="mxab-hbox";box.style.display="none";'
		. 'b.addEventListener("click",function(){b.disabled=true;b.textContent="Einen Moment …";box.style.display="block";box.textContent="";var d=new FormData();d.append("action","mxab_feldhilfe");d.append("_ajax_nonce",N);d.append("t",T);d.append("feld",ta.name);d.append("v",JSON.stringify(vals()));'
		. 'fetch(U,{method:"POST",body:d,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){b.disabled=false;b.textContent="🦋 "+NM+" hilft mir hier";if(!j||!j.success){box.textContent="Das hat leider nicht geklappt: "+(j&&j.data?j.data:"");return}var tx=j.data.t||"";var sa=j.data.satz||"";var p=document.createElement("div");p.style.whiteSpace="pre-wrap";p.textContent=tx;box.appendChild(p);if(sa){var q=document.createElement("div");q.className="mxab-hsatz";q.textContent=sa;box.appendChild(q);var u=document.createElement("button");u.type="button";u.className="mxab-uebern";u.textContent="↓ Diesen Satz übernehmen";u.addEventListener("click",function(){ta.value=(ta.value?ta.value+"\n":"")+sa;ta.focus()});box.appendChild(u)}}).catch(function(){b.disabled=false;b.textContent="🦋 "+NM+" hilft mir hier";box.textContent="Keine Verbindung."})});'
		. 'l.parentNode.insertBefore(b,l.nextSibling);b.parentNode.insertBefore(box,b.nextSibling)});})();</script>';
	$h .= '<style>html body .mxkt.mxal .mxab-hilfe{display:inline-block;margin:4px 0 6px;padding:6px 12px;border-radius:99px;border:1px solid #b7a9e3!important;background:#fff!important;color:#4a3a8a!important;-webkit-text-fill-color:#4a3a8a!important;font:inherit;font-size:.85rem;cursor:pointer}html body .mxkt.mxal .mxab-uebern{display:block;margin:8px 0 0;padding:6px 12px;border-radius:12px;border:1px solid #b88a2e!important;background:#fff6dc!important;color:#241800!important;-webkit-text-fill-color:#241800!important;font:inherit;font-size:.85rem;cursor:pointer}html body .mxkt.mxal .mxab-hbox{margin:0 0 8px;padding:10px 12px;border-radius:12px;background:#fff;border:1px solid #d9cffb;color:#2a1670;-webkit-text-fill-color:#2a1670}html body .mxkt.mxal .mxab-hsatz{margin:8px 0 0;padding:8px 10px;border-radius:10px;background:#fff6dc;border:1px solid #e9cf86;font-weight:700;color:#241800;-webkit-text-fill-color:#241800}</style>';
	return $h . '</div>';
}

// Seit 1.640.0: der ganze Kurs wie im Lehrplan von Luna. Links das Menü (Alma sprechen, Module mit allen Sitzungen), rechts der Inhalt.
function mxab_kurs_wrap( $aktiv, $inner ) {
	if ( ! function_exists( 'mxtf_programm' ) ) { return $inner; }
	static $css = false; $p = mxtf_prog(); $sess = mxtf_sess(); $prog = mxtf_programm(); $ges = 0; $fg = 0; $nm = function_exists( 'mxtf_name' ) ? mxtf_name() : 'Alma';
	$st = function ( $id ) use ( $p, $sess ) { return isset( $sess[ $id ] ) ? '▶' : ( isset( $p['wdh'][ $id ] ) ? '🔁' : ( isset( $p['done'][ $id ] ) ? '✔' : '○' ) ); };
	$nx = function_exists( 'mxtf_naechste' ) ? mxtf_naechste() : null; $nid = $nx ? $nx[0]['id'] : '';
	$am = ''; foreach ( $prog as $m ) { foreach ( $m['sitzungen'] as $x ) { if ( $x['id'] === $aktiv ) { $am = $m['id']; } } } if ( '' === $am && $nid ) { foreach ( $prog as $m ) { foreach ( $m['sitzungen'] as $x ) { if ( $x['id'] === $nid ) { $am = $m['id']; } } } }
	$nav = '<a class="mxab-kt" href="' . esc_url( mxtf_url( array( 'v' => 'thema' ) ) ) . '"><b>💬 ' . esc_html( $nm ) . ' sprechen</b><small>Frei reden, Fragen stellen</small></a>'
		. '<a class="mxab-kt' . ( '' === $aktiv && ( ( isset( $_GET['v'] ) && 'themen' === $_GET['v'] ) || isset( $_GET['t'] ) ) ? ' on' : '' ) . '" href="' . esc_url( mxtf_url( array( 'v' => 'themen' ) ) ) . '"><b>📚 Themen</b><small>Eigene Themen und Glaubenssätze</small></a>';
	$opt = '<option value="">Sitzung wählen …</option>'; $mn = 0;
	foreach ( $prog as $m ) {
		$mn++; $fm = 0; foreach ( $m['sitzungen'] as $x ) { $ges++; if ( isset( $p['done'][ $x['id'] ] ) && ! isset( $p['wdh'][ $x['id'] ] ) ) { $fm++; $fg++; } }
		$nav .= '<details class="mxab-km"' . ( $m['id'] === $am ? ' open' : '' ) . '><summary><b>' . esc_html( $mn . '. ' . preg_replace( '/^[^\p{L}\p{N}]+/u', '', (string) $m['titel'] ) ) . '</b><em>' . $fm . '/' . count( $m['sitzungen'] ) . '</em></summary>';
		$opt .= '<optgroup label="' . esc_attr( $mn . '. ' . preg_replace( '/^[^\p{L}\p{N}]+/u', '', (string) $m['titel'] ) ) . '">';
		foreach ( $m['sitzungen'] as $x ) {
			$sy = $st( $x['id'] ); $u = mxtf_url_sitzung( $x['id'] );
			$nav .= '<a class="mxab-ks' . ( $x['id'] === $aktiv ? ' on' : '' ) . '" href="' . esc_url( $u ) . '"><i>' . $sy . '</i><span>' . esc_html( $x['titel'] ) . ( $x['id'] === $nid ? ' <u>jetzt dran</u>' : '' ) . '</span></a>';
			$opt .= '<option value="' . esc_url( $u ) . '"' . ( $x['id'] === $aktiv ? ' selected' : '' ) . '>' . $sy . ' ' . esc_html( $x['titel'] ) . '</option>';
		}
		$nav .= '</details>'; $opt .= '</optgroup>';
	}
	$o = '';
	if ( ! $css ) {
		$css = true;
		$q = 'html body .mxkt.mxal.mxal .mxab-kw ';
		$o .= '<style>.mxab-kw{display:grid;grid-template-columns:minmax(250px,320px) minmax(0,1fr);gap:16px;align-items:start;margin:0 0 14px}.mxab-kl{max-height:calc(100vh - 120px);overflow:auto;padding:12px;border-radius:18px;background:#ece6f9;border:1px solid #d9cffb;border-top:4px solid #d9b95f}.mxab-kr{min-width:0}.mxab-ksel{display:none}'
			. $q . '.mxab-kl .mxab-kz{margin:0 0 8px;font-size:.82rem;color:#5a4b94!important;-webkit-text-fill-color:#5a4b94!important}'
			. $q . '.mxab-kt{display:block;margin:0 0 6px;padding:10px 12px;border-radius:14px;background:#fff;border:1px solid #d9cffb;text-decoration:none!important}'
			. $q . '.mxab-kt b{display:block;font-size:.95rem;color:#2a1670!important;-webkit-text-fill-color:#2a1670!important}' . $q . '.mxab-kt small{display:block;font-size:.8rem;color:#5a4b94!important;-webkit-text-fill-color:#5a4b94!important}'
			. $q . '.mxab-kt.on{background:linear-gradient(135deg,#e9cf86,#b88a2e);border-color:#e9cf86}'
			. $q . 'details.mxab-km{margin:6px 0 0;border:0;background:transparent}' . $q . 'details.mxab-km>summary{display:flex;justify-content:space-between;gap:8px;align-items:center;padding:8px 6px;cursor:pointer;list-style:none;border-radius:12px}'
			. $q . 'details.mxab-km>summary::-webkit-details-marker{display:none}' . $q . 'details.mxab-km>summary b{font-size:.9rem;color:#2a1670!important;-webkit-text-fill-color:#2a1670!important}'
			. $q . 'details.mxab-km>summary em{font-style:normal;font-size:.78rem;font-weight:800;color:#6b5a30!important;-webkit-text-fill-color:#6b5a30!important}'
			. $q . 'a.mxab-ks{display:flex;gap:8px;align-items:flex-start;margin:2px 0 2px 6px;padding:8px 10px;border-radius:12px;text-decoration:none!important;background:transparent}'
			. $q . 'a.mxab-ks i{font-style:normal;flex:none;width:18px;text-align:center}' . $q . 'a.mxab-ks span{font-size:.92rem;line-height:1.3;color:#2a1670!important;-webkit-text-fill-color:#2a1670!important}'
			. $q . 'a.mxab-ks span u{display:inline-block;margin-left:4px;padding:1px 7px;border-radius:99px;background:#4a3a8a;font-size:.7rem;text-decoration:none;color:#fff!important;-webkit-text-fill-color:#fff!important}'
			. $q . 'a.mxab-ks:hover{background:#fff}' . $q . 'a.mxab-ks.on{background:linear-gradient(135deg,#e9cf86,#b88a2e)}' . $q . 'a.mxab-ks.on span{color:#241800!important;-webkit-text-fill-color:#241800!important;font-weight:700}'
			. '@media(max-width:860px){.mxab-kw{display:block}.mxab-kl{display:none}.mxab-ksel{display:block;width:100%;box-sizing:border-box;margin:0 0 12px;padding:12px;border-radius:12px;border:1px solid #b7a9e3;background:#fff;font:inherit;font-size:16px;color:#2a1670}}</style>'
			. '<script>document.addEventListener("change",function(e){var s=e.target;if(s.classList&&s.classList.contains("mxab-ksel")&&s.value){window.location=s.value}})</script>';
	}
	return $o . '<div class="mxab-kw"><aside class="mxab-kl" aria-label="Kurs"><p class="mxab-kz">' . esc_html( $fg . ' von ' . $ges . ' Sitzungen geschafft' ) . '</p>' . $nav . '</aside><div class="mxab-kr"><select class="mxab-ksel" aria-label="Sitzung wählen">' . $opt . '</select>' . $inner . '</div></div>';
}

add_filter( 'mxco_ansicht', function ( $x, $ans, $uid ) {
	if ( 'transformation' !== $ans || ! is_string( $x ) || ! function_exists( 'mxtf_ok' ) || ! mxtf_ok() || false !== strpos( $x, 'noch geschlossen' ) ) { return $x; }
	try {
		$v = isset( $_GET['v'] ) ? sanitize_key( wp_unslash( $_GET['v'] ) ) : ''; $t = isset( $_GET['t'] ) ? sanitize_key( wp_unslash( $_GET['t'] ) ) : '';
		if ( 'beweis' === $v ) { return ( function_exists( 'mxtf_css' ) ? mxtf_css() : '' ) . mxab_beweis_html(); }
		if ( '' === $v && '' === $t && function_exists( 'mxtf_weg_start' ) ) {
			$pre = mxtf_weg_start(); $neu = mxab_start_html(); if ( '' === $neu ) { return $x; }
			return ( '' !== $pre && false !== strpos( $x, $pre ) ) ? str_replace( $pre, $neu, $x ) : $neu . $x;
		}
	} catch ( \Throwable $e ) { return $x; }
	return $x;
}, 55, 3 );
