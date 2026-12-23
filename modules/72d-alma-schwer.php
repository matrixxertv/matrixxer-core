<?php
/* Matrixxer Core – Modul: Alma, schwere Themen, Dosierung, Abwechslung (seit 1.750.0)
   1. Dosierung: Vor den Tiefenschritten fragt Alma bei schweren Themen nach dem Platz (0 bis 10). Ab 6 geht es weiter, bei 4 bis 5 gibt es eine kleine Pause, bei 3 oder weniger erst Erdung.
   2. Integrationstest statt Löschtest: „Kann es da sein, ohne mich zu steuern?“ und die Erholungszeit.
   3. Abwechslung: Die Standard-Sitzungen laufen nicht mehr alle gleich ab (Eröffnung, Zusatzschritt und Abschluss wechseln je Thema).
   4. Lebenslinie: Landkarte der Einschnitte (Alter, was, Gewichtung 0 bis 10) nach dem Fundament.
   5. Neue Module für schwere Erfahrungen und eine Körperspur für Panik und Erstarrung, jeweils in drei Stufen
      (Ressource und Anker, Annähern in kleinen Dosen mit Pendeln und Blick von außen, Integration).
   Alle Texte sind neutral formuliert. Die Feldschlüssel der Schritte bleiben dieselben (sit, gef, gedanke, schutz, neu, tun). */
if ( ! defined( 'ABSPATH' ) ) { exit; }

// ---------------------------------------------------------------------------
// Themen der neuen Module: id => array( Titel, Impuls, Erklärtext, Fokus für Alma, Ressourcen, Annähern, Schluss, Teil )
// ---------------------------------------------------------------------------
function mxsw_themen() {
	static $t = null; if ( null !== $t ) { return $t; }
	$t = array(
		'gewalt' => array(
			'titel' => 'Gewalt und Grenzverletzung',
			'impuls' => 'Hier geht es um Erfahrungen, in denen deine Grenze überschritten wurde: durch Schläge, Drohung, Übergriffe, Demütigung oder Zwang, in der Familie, in einer Beziehung oder von Fremden.',
			'erkl' => 'Wenn Grenzen verletzt wurden, bleibt oft keine Geschichte zurück, sondern ein Körperzustand: Anspannung, Erstarrung, Wachsamkeit oder Taubheit. Das war damals Schutz. Hier gehen wir nicht in die Tat, sondern zu dem, was in dir davon geblieben ist, in sehr kleinen Schritten.',
			'fokus' => 'Dies ist ein Thema mit Gewalt oder Grenzverletzung. Frage nie nach Details der Tat und lass nichts detailliert nacherzählen. Arbeite mit Alter, Gewichtung (0 bis 10), Körperzustand und dem, was der Anteil damals getan hat, um zu überleben (Erstarren, Anpassen, Weglaufen, Kämpfen). Würdige diese Überlebensstrategien. Sprich Schuld nie dem Menschen zu, der es erlebt hat; wenn Schuld auftaucht, benenne sie als Schluss, den ein Kind oder ein Mensch in Not gezogen hat, und lass sie von außen prüfen. Die Täterseite bleibt außen vor, es wird nicht verziehen, bevor ihr Platz da ist.',
			'ress' => 'Wo bist du sicher, jetzt gerade? Ein Ort, ein Mensch, ein Tier oder ein Ding, bei dem dein Körper ein klein wenig weicher wird. Und eine Kraft, die du damals schon hattest, auch wenn sie klein war.',
			'naeher' => 'Nenne nur den Rahmen, ohne Details: Wie alt warst du ungefähr, und wie schwer wiegt es heute, 0 bis 10? Du musst nicht sagen, was geschehen ist. Wenn du magst, beschreib nur, wie es heute im Körper ist, wenn du daran denkst.',
			'schluss' => 'Was hast du daraus über dich, über andere oder über Sicherheit geschlossen? Zum Beispiel: Ich bin nicht sicher. Ich bin schuld. Ich darf nicht Nein sagen. Ich muss wachsam bleiben.',
			'teil' => 'Der Teil von dir, der damals Schutz gesucht hat: Wie alt ist er, und was hätte er in dem Moment gebraucht (Schutz, Glauben, Trost, Platz für Wut)? Schick es ihm von hier aus, aus deinem heutigen Raum.',
		),
		'verlust-tod' => array(
			'titel' => 'Tod und Verlust',
			'impuls' => 'Hier geht es um den Tod von jemandem, der dir wichtig war: ein Elternteil, ein Kind, ein Partner, ein Freund oder ein geliebtes Tier. Auch um Abschiede, die nie stattgefunden haben.',
			'erkl' => 'Trauer ist keine Aufgabe, die man abhakt. Sie ist die Form, in der Liebe weiterlebt, wenn jemand fehlt. Oft hängt etwas Ungesagtes daran oder ein Satz wie „Ich hätte …“. Wir schauen, was noch Platz braucht, und lassen die Verbindung bestehen.',
			'fokus' => 'Dies ist ein Thema mit Tod und Verlust. Löse die Verbindung nicht auf und dränge nie zum Loslassen oder Abschließen: Ziel ist, dass die Liebe bleiben darf und der Schmerz nicht mehr alles steuert. Frage nach dem Menschen oder dem Tier selbst (Name, Alter, was er oder es für sie war), nach dem, was ungesagt blieb, und nach Schuldsätzen (Hätte ich …). Arbeite mit Brief, Platzhalter-Stuhl, Erinnerung als Ressource. Keine Deutung, wohin der Mensch gegangen ist, außer die Person bringt es selbst ein.',
			'ress' => 'Was oder wer hält dich gerade? Und: Welche Erinnerung fühlt sich warm und tragend an, ein Moment, in dem ihr einander ganz nah wart?',
			'naeher' => 'Um wen geht es, wie alt warst du damals, und wie schwer wiegt es heute, 0 bis 10? Du musst den Tod selbst nicht beschreiben. Wenn du magst, beschreib nur, wie es dir heute im Körper geht, wenn du daran denkst.',
			'schluss' => 'Welcher Satz hängt daran? Zum Beispiel: Ich hätte da sein müssen. Wer liebt, wird verlassen. Ich darf nicht glücklich sein. Ich muss stark sein für die anderen.',
			'teil' => 'Der Teil von dir, der noch bei dem Abschied steht: Was möchte er noch sagen, und welche Antwort käme zurück, wenn ihr euch jetzt ansehen könntet? Schreib beides auf.',
		),
		'krankheit-unfall' => array(
			'titel' => 'Krankheit, Operation und Unfall',
			'impuls' => 'Hier geht es um Zeiten, in denen dein Körper bedroht oder fremdbestimmt war: eine schwere Krankheit, eine Operation, ein Unfall, ein Krankenhausaufenthalt, auch in der Kindheit.',
			'erkl' => 'Wenn der Körper ausgeliefert war, bleibt oft das Gefühl, ihm nicht trauen zu können, oder eine Wachsamkeit gegenüber jedem Signal. Das ist eine Schutzreaktion. Wir geben dem Körper die Stimme und die Entscheidung zurück, ohne die Zeit nachzuerleben.',
			'fokus' => 'Dies ist ein Thema mit Krankheit, Operation oder Unfall. Lass nichts detailliert nachfühlen oder nacherzählen. Arbeite mit dem Körper als Verbündetem: Würdigung dessen, was er geleistet hat, Entscheidungsmacht zurückgeben, Kontrolle und Ohnmacht benennen. Keine medizinischen Aussagen, keine Bewertungen von Behandlungen oder Ursachen, kein Versprechen auf Heilung. Es geht um das Erleben, nicht um die Diagnose.',
			'ress' => 'Was gibt deinem Körper heute Sicherheit? Eine Berührung, eine Wärme, eine Position, ein Atemzug, eine Gewohnheit. Und: Was hat dich damals durchgetragen?',
			'naeher' => 'Nenne nur den Rahmen: Was war es, wie alt warst du, und wie schwer wiegt es heute, 0 bis 10? Wenn du magst, beschreib, wie du heute auf dein Körpergefühl schaust: Misstrauen, Anspannung, Enttäuschung, Dankbarkeit?',
			'schluss' => 'Welcher Satz ist daraus geworden? Zum Beispiel: Mein Körper lässt mich im Stich. Ich muss alles kontrollieren. Ich bin ausgeliefert. Ich darf nicht schwach sein.',
			'teil' => 'Der Teil von dir, der damals ausgeliefert war: Wie alt ist er, und was hätte er gebraucht (Information, Nähe, Mitsprache, Trost)? Gib es ihm jetzt, in deiner Vorstellung.',
		),
		'geburt-frueh' => array(
			'titel' => 'Geburt, frühe Zeit und Schwangerschaftsverlust',
			'impuls' => 'Hier geht es um den Anfang: deine eigene Geburt und die ersten Lebensjahre, oder um Geburt, Fehlgeburt, Abbruch und Wochenbett in deinem Leben.',
			'erkl' => 'Was ganz früh geschieht, kennt keine Worte. Es sitzt im Körper als Grundgefühl: willkommen oder nicht, sicher oder nicht. Auch Verluste in einer Schwangerschaft hinterlassen Trauer, Schuld oder Schweigen. Wir arbeiten mit dem Körper und mit dem, was du über die Umstände weißt.',
			'fokus' => 'Dies ist ein Thema mit Geburt, früher Zeit oder Schwangerschaftsverlust. Sei sehr weich. Bei eigener Geburt: arbeite mit dem Grundgefühl (willkommen, sicher) und mit dem, was die Person aus Erzählungen weiß; erfinde keine Erinnerungen. Bei Fehlgeburt oder Abbruch: kein Urteil, keine Bewertung der Entscheidung, Würdigung der Trauer, Platz für das Kind (Name, Brief), Schuld von außen anschauen. Frühe Verletzungen werden nicht erklärt, nur gefühlt und gehalten.',
			'ress' => 'Was gibt dir ein Gefühl von Willkommensein, heute? Ein Mensch, ein Ort, eine Wärme, ein Geräusch. Und: Wo spürst du im Körper ein klein wenig Halt?',
			'naeher' => 'Nenne nur den Rahmen: Geht es um deine eigene Geburt und frühe Zeit oder um etwas in deinem Erwachsenenleben, und wie schwer wiegt es heute, 0 bis 10? Wenn du magst, beschreib das Grundgefühl, das dazugehört: Ist es eher ein Nicht-willkommen-sein, eine Leere, eine Trauer, ein Schweigen?',
			'schluss' => 'Welcher Satz ist daraus geworden? Zum Beispiel: Ich bin im Weg. Ich habe kein Recht, da zu sein. Ich habe versagt. Ich darf nichts für mich wollen.',
			'teil' => 'Der Teil von dir, der ganz am Anfang war, oder das Kind, das nicht bleiben konnte: Was möchtest du ihm sagen? Was soll es von dir wissen, jetzt, wo du da bist?',
		),
		'familiensysteme' => array(
			'titel' => 'Scheidung, Sucht und Geheimnisse in der Familie',
			'impuls' => 'Hier geht es um Familienverhältnisse, die dich geprägt haben: die Trennung der Eltern, Sucht in der Familie, Streit und Schweigen, Geheimnisse, Scham über die Herkunft.',
			'erkl' => 'Kinder in unsicheren Familiensystemen werden oft zu Beobachtern, Vermittlern oder Helfern. Das hat damals Halt gegeben und kostet heute Kraft. Wir schauen, welche Rolle du übernommen hast, und geben zurück, was nicht deins war.',
			'fokus' => 'Dies ist ein Thema mit Familiensystemen (Scheidung, Sucht, Geheimnisse). Arbeite mit der Rolle, die die Person im System hatte (Vermittler, Held, Unsichtbarer, Sündenbock, Retter), mit Loyalität und mit Zurückgeben (nicht deine Last, nicht dein Geheimnis). Beurteile die Eltern nicht und erkläre keine Schuld; benenne, was die Person als Kind getragen hat. Bei Geheimnissen: nicht aufdecken, nur die Gewichtung benennen.',
			'ress' => 'Was oder wer war in dieser Zeit ein sicherer Punkt, auch ein kleiner? Ein Mensch, ein Ort, ein Tier, ein Hobby. Und: Welche deiner Stärken kommt vermutlich aus dieser Zeit?',
			'naeher' => 'Nenne nur den Rahmen: Was war los (in Stichworten), wie alt warst du, und wie schwer wiegt es heute, 0 bis 10? Und welche Rolle hast du übernommen, damit es zu Hause irgendwie ging?',
			'schluss' => 'Welcher Satz ist daraus geworden? Zum Beispiel: Ich muss auf alle aufpassen. Meine Gefühle stören. Wer sich zeigt, macht es schlimmer. Ich bin für die Stimmung verantwortlich.',
			'teil' => 'Das Kind in dieser Rolle: Wie alt ist es, und was durfte es nie sein? Gib die Last in der Vorstellung an die Erwachsenen zurück, an die sie gehört, und sag dem Kind, was es stattdessen sein darf.',
		),
		'krieg-ahnen' => array(
			'titel' => 'Krieg, Flucht und Ahnenlast',
			'impuls' => 'Hier geht es um Krieg, Flucht und Verfolgung, die du selbst erlebt hast oder die in deiner Familie weitergetragen wurden, auch wenn nie darüber gesprochen wurde.',
			'erkl' => 'Was die Generationen vor uns erlebt haben, begegnet uns manchmal als Gefühl ohne eigene Geschichte: Angst, Schweigen, Härte, ein „Ich darf nicht auffallen“. Wir unterscheiden, was deins ist und was getragen wurde, und geben zurück, was nicht dir gehört.',
			'fokus' => 'Dies ist ein Thema mit Krieg, Flucht und Ahnenlast. Unterscheide eigenes Erleben (dann Alter, Gewichtung, Körper, kein Detail) und übernommene Last (dann Ahnenlinie, Loyalität, Zurückgeben mit Würdigung). Erfinde keine Familiengeschichte und deute nicht, wer was erlebt haben muss; arbeite nur mit dem, was die Person weiß oder spürt. Würdige die Vorfahren, ohne Täter oder Opfer zu bewerten.',
			'ress' => 'Was gibt dir heute Sicherheit und Boden, innen und außen? Und welche Kraft aus deiner Familie trägst du gern, etwas, das sie durchgebracht hat?',
			'naeher' => 'Nenne nur den Rahmen: Ist es etwas, das du selbst erlebt hast, oder etwas aus deiner Familie? Wie schwer wiegt es heute, 0 bis 10? Und: Was wurde in deiner Familie nicht ausgesprochen?',
			'schluss' => 'Welcher Satz oder welche Regel kam daraus? Zum Beispiel: Man darf nicht auffallen. Sicherheit gibt es nicht. Über das Schwere spricht man nicht. Ich muss durchhalten.',
			'teil' => 'Der Mensch in deiner Linie, dessen Last du vielleicht trägst: Sag ihm in deinen Worten, dass du ihn siehst und würdigst, und dass du seine Last bei ihm lässt und dein eigenes Leben nimmst. Was spürst du dabei?',
		),
		'religion-schuld' => array(
			'titel' => 'Religion, Sekte und Schuld',
			'impuls' => 'Hier geht es um religiöse oder weltanschauliche Prägung, die dir Angst, Scham oder Schuld gemacht hat: strenge Regeln, Strafe, Ausschluss, ein Austritt, Zweifel am eigenen Glauben.',
			'erkl' => 'Wo Zugehörigkeit an Regeln und Gehorsam geknüpft war, können Schuld und Angst vor Strafe oder Ausschluss tief sitzen, oft auch lange nach dem Ausstieg. Es geht nicht darum, deinen Glauben zu bewerten, sondern darum, was in dir davon als Angst oder Schuld übrig ist.',
			'fokus' => 'Dies ist ein Thema mit Religion, Sekte und Schuld. Bewerte weder Religion noch Glauben noch die Gemeinschaft; arbeite mit den Sätzen, die als Schuld, Angst vor Strafe oder Wertlosigkeit geblieben sind, und trenne vorsichtig Spiritualität (die bleiben darf) von Kontrolle und Drohung. Prüfe Schuldsätze von außen und frage, wem sie gehören. Bei Ausstieg: Verlust von Zugehörigkeit würdigen.',
			'ress' => 'Was gibt dir innere Ruhe oder ein Gefühl von Verbundenheit, jenseits aller Regeln? Ein Ort, ein Moment, eine Praxis, ein Mensch, ein Satz.',
			'naeher' => 'Nenne nur den Rahmen: Was war die Prägung (in Stichworten), wie alt warst du, und wie schwer wiegt es heute, 0 bis 10? Und welche Regel oder Drohung wirkt in dir noch nach?',
			'schluss' => 'Welcher Satz ist daraus geworden? Zum Beispiel: Ich bin schlecht. Ich werde bestraft. Ich muss mich beweisen. Wenn ich frei bin, verliere ich alles.',
			'teil' => 'Der Teil von dir, der Angst vor Strafe oder Ausschluss hatte: Wie alt ist er, und was hätte er gebraucht (Liebe ohne Bedingung, Fragen stellen dürfen, Fehler machen dürfen)? Gib es ihm.',
		),
		'sexualitaet-koerper' => array(
			'titel' => 'Sexualität und Körper',
			'impuls' => 'Hier geht es um dein Verhältnis zu Körper, Lust, Nähe und Sexualität: Scham, Verbote, Pubertät, Erfahrungen, die dich geprägt haben, oder Gefühle, die du dir nicht erlaubst.',
			'erkl' => 'Sexualität ist ein Bereich, in dem oft viel Schweigen und Scham liegt. Wir sprechen nicht über Details, sondern über das Verhältnis, das du zu deinem Körper und zu Nähe hast, und darüber, was du dir erlaubst oder nicht.',
			'fokus' => 'Dies ist ein Thema mit Sexualität und Körper. Sei respektvoll und zurückhaltend; keine Details, keine Bewertung, keine sexuellen Inhalte. Arbeite mit Scham, Verboten, Prägungen aus Familie und Umgebung, Pubertät und dem Verhältnis zum Körper und zu Nähe. Lass die Person selbst bestimmen, wie viel sie sagt. Wenn Gewalt oder Grenzverletzung auftaucht, wechsle in den Ablauf von Gewalt und Grenzverletzung (kleine Dosen, nur Rahmen).',
			'ress' => 'Was tut deinem Körper gut, ganz ohne Leistung? Eine Berührung, eine Bewegung, Wärme, Musik, Natur. Und: Wann hast du dich in deiner Haut schon einmal wohl gefühlt, auch kurz?',
			'naeher' => 'Nenne nur den Rahmen: Was beschäftigt dich bei diesem Thema (in Stichworten), seit wann, und wie schwer wiegt es, 0 bis 10? Und welcher Satz über Körper oder Lust wurde dir mitgegeben?',
			'schluss' => 'Welcher Satz ist daraus geworden? Zum Beispiel: Mein Körper ist falsch. Lust ist schmutzig. Ich muss funktionieren. Nähe ist gefährlich.',
			'teil' => 'Der Teil von dir, der sich dafür schämt oder verschließt: Wie alt ist er, und was hätte er gebraucht (Aufklärung, Respekt, Erlaubnis, Schutz)? Sag es ihm.',
		),
		'verrat' => array(
			'titel' => 'Betrug und Verrat',
			'impuls' => 'Hier geht es um Vertrauensbrüche: Untreue, Lüge, Ausnutzung, Verleumdung, ein Freund oder Partner, der dich im Stich gelassen hat, oder ein Verrat, den du selbst begangen hast.',
			'erkl' => 'Verrat trifft nicht nur das Vertrauen in den anderen, sondern auch das in das eigene Urteil: „Wie konnte ich das nicht sehen?“ Wir schauen, was sich in dir zugezogen hat, und was du dir selbst wieder glauben darfst.',
			'fokus' => 'Dies ist ein Thema mit Betrug und Verrat. Arbeite mit dem Gefühl der Täuschung, mit Selbstzweifeln (Wie konnte ich nur?), mit Wut, Scham und mit dem Vertrauen in die eigene Wahrnehmung. Lass keinen Rachefilm laufen, aber verbiete die Wut nicht. Verzeihen wird nicht gefordert. Bei selbst begangenem Verrat: Schuld und Verantwortung trennen, Wiedergutmachung als Option, nicht als Pflicht.',
			'ress' => 'Wo hast du Menschen oder Dinge, auf die du dich verlassen kannst? Und: Wann hast du dich auf dein Gespür verlassen, und es hat gestimmt?',
			'naeher' => 'Nenne nur den Rahmen: Was ist geschehen (in Stichworten), wie lange ist es her, wie schwer wiegt es heute, 0 bis 10? Was hat es in dir verändert: im Vertrauen, in Nähe, im Selbstbild?',
			'schluss' => 'Welcher Satz ist daraus geworden? Zum Beispiel: Ich kann niemandem trauen. Ich habe es verdient. Ich bin zu naiv. Ich muss alles prüfen.',
			'teil' => 'Der Teil von dir, der verletzt wurde, und der Teil, der seitdem wacht: Was braucht der erste, und was darf der zweite endlich ablegen, weil du ihn nicht mehr allein stehen lässt?',
		),
	);
	return $t;
}
// Seit 1.987.0: nur das Oberthema „Schwere Erfahrungen“ gewählt, ohne Unterthema. Derselbe behutsame Ablauf wie bei den Unterthemen.
function mxsw_ober() {
	return array(
		'titel' => 'Schwere Erfahrungen',
		'impuls' => 'Hier geht es um etwas Schweres, das du erlebt hast oder das du mitträgst. Du musst es noch nicht benennen können. Ich finde mit dir heraus, worum es geht, ein Stichwort genügt.',
		'erkl' => 'Du musst dich auf kein Unterthema festlegen. Wir gehen behutsam vor, in kleinen Schritten und in deinem Tempo.',
		'fokus' => 'Dies ist ein schweres Thema, sie hat es noch nicht benannt. Frage nie nach Details und lass nichts detailliert nacherzählen, ein Stichwort und die Gewichtung (0 bis 10) genügen. Sprich ihr nie Schuld zu. Geht es um einen Tod, dränge nicht zum Loslassen, die Verbindung darf bleiben. Geht es um Panik oder Erstarrung, bleib nur beim Körper, ohne Geschichte.',
		'ress' => 'Wo oder bei wem wird dein Körper gerade ein klein wenig weicher? Ein Ort, ein Mensch, ein Tier oder ein Ding. Und welche Kraft hat dich bis hierher getragen?',
		'naeher' => 'Nenne nur den Rahmen, ohne Details: Worum geht es, in einem Stichwort, wie alt warst du ungefähr, und wie schwer wiegt es heute, 0 bis 10? Wenn du magst, beschreib nur, wie es heute im Körper ist, wenn du daran denkst.',
		'schluss' => 'Welcher Satz über dich, über andere oder über das Leben ist daraus geworden? Zum Beispiel: Ich bin nicht sicher. Ich muss stark sein. Ich darf nicht auffallen.',
		'teil' => 'Der Teil von dir, der das damals erlebt hat: Wie alt ist er, und was hätte er gebraucht (Schutz, Trost, Nähe, jemanden, der ihm glaubt)? Gib es ihm jetzt, von deinem heutigen Platz aus.',
	);
}
function mxsw_thema( $id ) { if ( 'ober-schwer' === $id ) { return mxsw_ober(); } $t = mxsw_themen(); if ( isset( $t[ $id ] ) ) { return $t[ $id ]; } if ( 'panik-erstarrung' === $id ) { return mxsw_panik(); } if ( 'lebenslinie' === $id ) { return mxsw_lebenslinie_info(); } return null; }
function mxsw_panik() {
	return array(
		'titel' => 'Panik und Erstarrung',
		'impuls' => 'Hier geht es um Zustände, in denen dein Körper übernimmt: Panik, Herzrasen, Erstarrung, Leere, Wegtreten, Ohnmachtsgefühl. Es braucht keine Geschichte dazu.',
		'erkl' => 'Panik und Erstarrung sind alte Schutzprogramme des Körpers: kämpfen, fliehen oder einfrieren. Sie sind kein Zeichen von Schwäche, sondern von Überlebenskraft. Hier arbeiten wir ohne Geschichte, nur mit Körper, Orientierung im Raum und kleinen Bewegungen.',
		'fokus' => 'Dies ist die Körperspur für Panik und Erstarrung. Arbeite ohne Geschichte und ohne Ursachensuche. Erst Orientierung im Raum (Hier, Jetzt, Sicherheit), dann kleine Mobilisierung (Hände, Füße, Blick, Atem, Schütteln), dann Pendeln zwischen Erregung und Ruhe. Erstarrung ist kein Fehler, sondern ein Zustand, der sich in kleinen Schritten bewegen darf. Nie zu Bewegung drängen, die zu groß ist; frage nach dem Platz (0 bis 10) und bleibe im Tempo des Körpers.',
		'opt' => 1,
	);
}
function mxsw_lebenslinie_info() {
	return array( 'titel' => 'Meine Lebenslinie', 'impuls' => 'Eine Landkarte deiner Einschnitte, ohne Details: Alter, was, Gewichtung von 0 bis 10.', 'erkl' => 'Alma sammelt mit dir die Einschnitte deines Lebens: nur Alter, ein Stichwort und wie schwer es wiegt, 0 bis 10. Daraus entsteht deine persönliche Landkarte und die Reihenfolge, in der du die Themen angehen kannst.', 'fokus' => 'Dies ist die Lebenslinie. Sammle nur Alter, Stichwort und Gewichtung (0 bis 10). Frage nie nach Details und lass nichts erzählen oder durchfühlen. Ziel ist eine Landkarte, keine Aufarbeitung.' );
}
function mxsw_ids_schwer() { return array_merge( array_keys( mxsw_themen() ), array( 'panik-erstarrung' ) ); }

// Themen, bei denen vor dem Tiefenschritt nach dem Platz gefragt wird (nicht in jeder Sitzung)
function mxsw_schwer_ids() {
	return array_merge( mxsw_ids_schwer(), array( 'ober-schwer', 'mutter', 'vater', 'schule', 'ausgrenzung', 'nicht-gesehen', 'erziehung', 'geschwister', 'zu-frueh-erwachsen', 'verlassen', 'familienregeln',
		'verlust-selbstwert', 'verlassenwerden', 'bindung', 'verlust', 'trennung-abschied', 'trauer', 'wut', 'taubheit', 'koerper', 'ueberforderung', 'scham-schuld', 'inneres-kind',
		'mutterlinie', 'vaterlinie', 'koerper-anziehung', 'lust-genuss', 'ablehnung', 'naehe', 'eifersucht', 'konflikt', 'kontrolle', 'weiblichkeit-grund', 'maennlichkeit-grund' ) );
}
function mxsw_ist_schwer( $id ) { return in_array( (string) $id, mxsw_schwer_ids(), true ); }

// ---------------------------------------------------------------------------
// Die drei Stufen für schwere Erfahrungen
// ---------------------------------------------------------------------------
function mxsw_platz_text() {
	return "Bevor wir weitergehen: Wie viel Platz hast du gerade, 0 bis 10?\n\n0 heißt: innen ist alles eng, laut oder dicht. 10 heißt: Du bist ruhig und klar und könntest auch Schweres anschauen. Es gibt keine falsche Zahl. Sie entscheidet nur, wie wir weitergehen: Bei viel Platz gehen wir tiefer, bei wenig bleiben wir bei der Stabilität.";
}
function mxsw_schritte( $s, $wdh = false ) {
	$id = (string) ( $s['id'] ?? '' ); $th = mxsw_thema( $id ); if ( ! $th || 'lebenslinie' === $id ) { return array(); }
	if ( 'panik-erstarrung' === $id ) { return mxsw_panik_schritte( $th ); }
	$T = $th['titel'];
	$an = "Schön, dass du da bist. Heute geht es um: {$T}.\n\n" . $th['impuls'] . "\n\nDu bestimmst Tempo, Tiefe und wie viel du sagst. Du musst nichts erzählen, was du nicht erzählen willst. Wörter wie etwas, damals oder es reichen völlig. Und wir arbeiten in drei Stufen: erst Stabilität, dann ein behutsames Annähern in kleinen Dosen, dann Integration, also dass alles dazugehören darf.\n\nNimm drei langsame Atemzüge, lang ausatmen. Wie geht es dir gerade, 1 (sehr schlecht) bis 10 (sehr gut)?";
	return array(
		array( 'g0', 'Ankommen', $an, '' ),
		array( 'pl', 'Wie viel Platz hast du gerade?', mxsw_platz_text(), '' ),
		array( 'r1', 'Stufe 1 · Ein sicherer Ort', "Stufe 1: Stabilität. Bevor irgendetwas Schweres kommt, bauen wir einen Halt.\n\n" . $th['ress'] . "\n\nBeschreib mir den Ort oder die Kraft so genau, dass du sie jetzt spürst: Wie sieht es aus, wie fühlt es sich im Körper an?", '' ),
		array( 'r2', 'Stufe 1 · Mein Anker', "Such dir ein kleines Zeichen, das dich in diesen sicheren Raum zurückholt: eine Geste (Hand aufs Herz, Fuß in den Boden), ein Wort oder ein Bild. Probier es einmal aus und sag mir, ob es dich ein klein wenig ruhiger macht.\n\nDas ist dein Anker für alles Weitere. Wenn es einmal zu viel wird, gehen wir hierher zurück.", 'schutz' ),
		array( 'n1', 'Stufe 2 · Annähern von außen', "Stufe 2: Annähern in kleinen Dosen.\n\n" . $th['naeher'] . "\n\nDas Wichtigste: Schau von außen darauf, wie auf eine Szene in einem Film, und bleib mit einem Fuß in deinem sicheren Raum. Es reicht ein Satz.", 'sit' ),
		array( 'n2', 'Stufe 2 · Pendeln mit dem Körper', "Jetzt pendeln wir. Spür kurz, wo im Körper etwas auf dieses Thema antwortet (Brust, Bauch, Hals, Hände). Beschreib es in einem Wort und gib ihm eine Zahl von 0 bis 10.\n\nDann geh mit der Aufmerksamkeit bewusst zu deinem sicheren Ort oder Anker, bis du ein klein wenig weicher wirst. Dann wieder kurz zum Thema, dann zurück. Zwei- bis dreimal, immer nur ein, zwei Atemzüge am Schweren, dann zurück zum Sicheren.\n\nWas verändert sich dabei?", 'gef' ),
		array( 'n3', 'Stufe 2 · Was daraus geworden ist', $th['schluss'] . "\n\nSchau darauf, als stündest du daneben: Welcher Satz oder welche Regel steckt in dir, weil es damals so war? Schreib ihn auf, so wie er in dir klingt.", 'gedanke' ),
		array( 'i1', 'Stufe 3 · Dem Teil von damals begegnen', "Stufe 3: Integration. Wir wollen nichts loswerden, sondern dass alles dazugehören darf.\n\n" . $th['teil'], '' ),
		array( 'i2', 'Stufe 3 · Der Blick des Beobachters', "Schau jetzt von außen, als der Beobachter, der alles in dir sieht, ohne etwas davon zu sein. Sprich zuerst über dich in der dritten Person, mit deinem Vornamen: „Vorname trägt …, und Vorname darf …“. Dann sag den neuen Satz in der Ich-Form. Welcher ehrliche Satz hat jetzt Platz, auch wenn das Alte weiterhin da sein darf?", 'neu' ),
		array( 'ix', 'Der Test: Kann es da sein, ohne mich zu steuern?', mxsw_ix_text(), 'erholung' ),
		array( 'tn', 'Mein Wenn-Dann', "Welcher kleine Plan hilft dir in den nächsten Tagen, wenn das Thema anklopft? Formuliere ihn als Wenn-Dann-Satz: „Wenn … (Körpersignal, Situation, Gedanke), dann … (Anker, Pendeln, ein Atemzug, ein Satz an dich selbst).“", 'tun' ),
		array( 'g9', 'Abschluss', "Wie geht es dir jetzt, 1 bis 10? Was war heute der eine Satz oder das eine Bild, das bleibt? Und kann das Thema jetzt da sein, ohne dich zu steuern, oder braucht es noch eine Runde, in deinem Tempo?", '' ),
	);
}
function mxsw_ix_text() {
	return "Jetzt schauen wir nicht, ob es verschwunden ist, sondern wie du dazu stehst. Sag den alten Satz laut oder in Gedanken und lass das Gefühl im Körper kurz da sein.\n\n1. Wie stark zieht es dich gerade, 0 bis 10?\n2. Kann es da sein, ohne dass es dich steuert, also ohne dass du ausweichst, dich verteidigst oder dagegen ankämpfst? Ja, eher ja, eher nein oder nein?\n3. Wenn das Thema dich das nächste Mal erwischt: Wie lange brauchst du erfahrungsgemäß, bis du wieder bei dir bist? Sekunden, Minuten, Stunden oder Tage? Das ist dein Maß für Integration: Es darf wiederkommen, es soll nur schneller wieder vorbeiziehen.\n\nWenn da noch etwas ist, ist das in Ordnung. Dann sehen wir, welcher Teil noch nicht gehört wurde.";
}
function mxsw_panik_schritte( $th ) {
	return array(
		array( 'g0', 'Ankommen', "Schön, dass du da bist. Heute arbeiten wir ohne Geschichte, nur mit dem Körper: " . $th['impuls'] . "\n\nDu musst nichts erklären. Wie geht es dir gerade, 1 (sehr schlecht) bis 10 (sehr gut)?", '' ),
		array( 'pl', 'Wie viel Platz hast du gerade?', mxsw_platz_text(), '' ),
		array( 'k1', 'Orientierung im Raum', "Lass die Augen langsam durch den Raum wandern, ohne Eile. Such dir drei Dinge, die du siehst, und sag sie laut oder in Gedanken: Farbe, Form, wo sie stehen. Spür, wo dein Körper aufliegt (Stuhl, Boden, Rücken) und sag dir: Ich bin hier, es ist jetzt.\n\nWas verändert sich, wenn du so schaust?", '' ),
		array( 'k2', 'Mein Zustand', "Welcher Zustand kommt bei dir am häufigsten: Panik (Herz, Atem, Enge), Erstarrung (Leere, schwer, kein Zugang) oder ein Wechsel zwischen beiden? Beschreib ihn in Körperworten: Wo sitzt er, wie fühlt er sich an, wie stark, 0 bis 10? Du musst nicht wissen, woher er kommt.", 'gef' ),
		array( 'k3', 'Kleine Bewegungen', "Der Körper kann sich in kleinen Schritten wieder bewegen. Probier eins davon aus, was dir passt, und sag mir, was geschieht:\n\n· Zehen und Finger langsam bewegen\n· Die Hände aneinander reiben, bis sie warm werden\n· Den Kopf sehr langsam nach links und rechts drehen und die Augen mitnehmen\n· Die Füße abwechselnd in den Boden drücken\n· Ein tiefes Ausatmen mit Ton (Summen, Seufzen)\n\nNicht zu viel auf einmal: lieber winzig und bewusst.", '' ),
		array( 'k4', 'Pendeln', "Jetzt pendeln wir: Spür kurz die Stelle mit der Anspannung oder Leere, nur ein, zwei Atemzüge lang. Dann geh mit der Aufmerksamkeit zu einer Stelle, die neutral oder angenehm ist (Hände, Füße, der Kontakt zum Stuhl) und bleib dort, bis du ein klein wenig weicher wirst. Dann wieder kurz zur Anspannung, dann zurück. Zwei- bis dreimal.\n\nWie verändert sich die Zahl, 0 bis 10?", '' ),
		array( 'k5', 'Mein Satz dazu', "Wenn dein Körper so reagiert: Was sagt er dir damit? Vielleicht: Ich muss mich schützen. Ich bin nicht sicher. Ich darf nicht fühlen. Schreib auf, was dir einfällt, auch wenn es sich unsinnig anhört.", 'gedanke' ),
		array( 'k6', 'Der Blick des Beobachters', "Sprich zuerst über dich in der dritten Person mit deinem Vornamen: „Vorname merkt, dass der Körper übernimmt, und Vorname bleibt dabei.“ Dann in der Ich-Form: Was ist ein Satz, der dir in so einem Moment guttut?", 'neu' ),
		array( 'ix', 'Der Test: Kann es da sein, ohne mich zu steuern?', mxsw_ix_text(), 'erholung' ),
		array( 'tn', 'Mein Wenn-Dann', "Formuliere einen Plan für den nächsten Moment, in dem es anklopft: „Wenn mein Körper (Herzrasen, Erstarrung, Enge …) anfängt, dann … (Blick durch den Raum, Füße in den Boden, langes Ausatmen mit Ton, mein Anker).“", 'tun' ),
		array( 'g9', 'Abschluss', "Wie geht es dir jetzt, 1 bis 10? Was hat dir heute am meisten gutgetan? Und kann dein Körper so reagieren, ohne dass es dich steuert, oder braucht es noch eine Runde?", '' ),
	);
}

// ---------------------------------------------------------------------------
// Lebenslinie
// ---------------------------------------------------------------------------
function mxsw_lebenslinie_schritte() {
	return array(
		array( 'g0', 'Ankommen', "Heute entsteht deine Lebenslinie: eine Landkarte der Einschnitte in deinem Leben. Es gibt dabei keine Details, nur drei Dinge: Alter, ein Stichwort und wie schwer es wiegt, 0 bis 10. Du entscheidest, was draufkommt.\n\nNimm drei langsame Atemzüge, lang ausatmen. Wie geht es dir gerade, 1 (sehr schlecht) bis 10 (sehr gut)?", '' ),
		array( 'll1', 'Die ersten Jahre bis etwa 12', "Was waren Einschnitte in dieser Zeit? Zum Beispiel ein Umzug, eine Krankheit, eine Trennung der Eltern, ein Todesfall, ein Streit, Gewalt, eine Zeit in der Schule, ein Verlust, aber auch etwas Schönes. Schreib sie so: Alter, Stichwort, Gewichtung von 0 bis 10. Zum Beispiel: 6, Umzug, 5.\n\nEs reicht, was dir einfällt. Es muss nicht vollständig sein.", 'sit' ),
		array( 'll2', 'Jugend und junges Erwachsenenalter', "Jetzt die Zeit etwa von 13 bis 25. Was war dort ein Einschnitt? Zum Beispiel Pubertät, Schulwechsel, Ausgrenzung, eine erste Liebe oder Trennung, Streit zu Hause, Auszug, Krankheit, Verlust, Unfall, eine Entscheidung, die vieles verändert hat. Wieder: Alter, Stichwort, Gewichtung von 0 bis 10.", '' ),
		array( 'll3', 'Das Erwachsenenleben bis heute', "Und die Zeit danach bis heute. Was waren Einschnitte: Beziehungen und Trennungen, Berufliches, Verluste, Krankheiten, Geburten, Umzüge, Krisen, Verrat, Erfolge, die sich komisch angefühlt haben? Alter, Stichwort, Gewichtung von 0 bis 10.", '' ),
		array( 'll4', 'Was nicht in eine Zeit passt', "Gibt es etwas, das du in dir trägst, ohne eine Jahreszahl dafür zu haben? Zum Beispiel etwas aus der Familie, das nie ausgesprochen wurde, etwas aus der Zeit vor deiner Geburt, ein Gefühl, das schon immer da war. Schreib es als Stichwort mit Gewichtung, 0 bis 10, wenn du magst. Du darfst auch nichts schreiben.", 'gef' ),
		array( 'll5', 'Meine Landkarte und Reihenfolge', "Alma fasst jetzt zusammen: deine Einschnitte als Landkarte, und eine Reihenfolge, in der du die Themen angehen kannst. Sag, was dir an dieser Reihenfolge stimmig erscheint und was nicht, und welches Thema sich zuerst meldet, wenn du hinschaust.", 'gedanke' ),
		array( 'g9', 'Abschluss', "Wie geht es dir jetzt, 1 bis 10? Wie war es, dein Leben so von oben zu sehen? Und was möchtest du als Erstes ansehen, in deinem Tempo?", '' ),
	);
}
function mxsw_lebenslinie_get( $uid = 0 ) { $uid = $uid ? (int) $uid : get_current_user_id(); $l = get_user_meta( $uid, 'mxsw_lebenslinie', true ); return is_array( $l ) ? $l : array(); }

// ---------------------------------------------------------------------------
// Dosierung, Formen und Integrationstest: Nachbearbeitung aller Schritte
// ---------------------------------------------------------------------------
function mxsw_form( $st, $s, $wdh = false ) {
	$id = (string) ( $s['id'] ?? '' ); $typ = (string) ( $s['typ'] ?? '' );
	if ( ! is_array( $st ) || ! $st || ( function_exists( 'mxth_neu' ) && mxth_neu( $st[0][0] ) ) ) { return $st; } // die fünf Phasen bringen Dosierung und Integrationstest selbst mit
	// 1. Integrationstest statt Löschtest, in allen Abläufen
	foreach ( $st as $k => $x ) {
		if ( 'l4' === $x[0] ) { $st[ $k ] = array( 'l4', 'Der Test: Kann es da sein, ohne mich zu steuern?', mxsw_ix_text(), 'erholung' ); }
		$st[ $k ][2] = preg_replace( '/Fühlt sich (das|dieses) Thema (nun )?gelöst an, oder braucht es noch eine Runde\?/u', 'Kann das Thema jetzt da sein, ohne dich zu steuern, oder braucht es noch eine Runde?', (string) $st[ $k ][2] );
	}
	if ( in_array( $id, array_merge( mxsw_ids_schwer(), array( 'lebenslinie', 'ankommen' ) ), true ) || ! in_array( $typ, array( 'sitzung' ), true ) ) { return $st; }
	// 2. Dosierung: bei schweren Themen vor dem ersten Tiefenschritt die Platz-Frage einfügen
	if ( mxsw_ist_schwer( $id ) ) {
		$pos = -1; foreach ( $st as $k => $x ) { if ( 'pl' === $x[0] ) { $pos = -2; break; } if ( 'herkunft' === $x[3] || 'l1' === $x[0] || 'l2' === $x[0] ) { $pos = $k; break; } }
		if ( $pos >= 0 ) { array_splice( $st, $pos, 0, array( array( 'pl', 'Wie viel Platz hast du gerade?', mxsw_platz_text(), '' ) ) ); }
	}
	// 3. Abwechslung: Eröffnung, ein Zusatzschritt und der Abschluss wechseln je Thema
	$T = (string) ( $s['titel'] ?? '' ); $n = abs( crc32( $id ) );
	$rit = array(
		'Nimm drei langsame Atemzüge, lang ausatmen.',
		'Leg eine Hand auf die Brust und eine auf den Bauch und spür ein paar Atemzüge lang, wo es sich mehr bewegt.',
		'Schau dich um: Finde drei Dinge, die du siehst, zwei, die du hörst, und eins, das du spürst.',
		'Drück die Füße fest in den Boden, atme einmal tief ein und mit einem Seufzer aus.',
		'Stell dir vor, dein Innenleben hat heute ein Wetter. Welches? Sonne, Nebel, Gewitter, Windstille?',
		'Schüttel kurz Hände und Arme aus, roll die Schultern und atme einmal lang aus.',
	);
	$r = $rit[ $n % 6 ];
	if ( 0 !== $n % 6 && false !== strpos( (string) $st[0][2], $rit[0] ) ) { $st[0][2] = str_replace( $rit[0], $r, $st[0][2] ); }
	$v = $n % 5; $x = null; $vor = null;
	if ( ! $wdh && 1 === $v ) { $x = array( 'x1', 'Erst der Körper', "Bevor wir über Worte gehen: Wo im Körper ist heute etwas, das zu „{$T}“ gehört? Beschreib nur Ort, Größe, Temperatur und Gewicht. Du musst nichts erklären und nichts bewerten.", '' ); $vor = 'first'; }
	if ( 2 === $v ) { $x = array( 'x2', 'Die Szene als Film', "Stell dir eine Situation zu „{$T}“ als Szene in einem Film vor, und du sitzt im Kino. Beschreib in der dritten Person, was du siehst: „Sie oder er betritt den Raum …“. Was tut die Figur, was fühlt sie, was braucht sie gerade? Du bist die, die zuschaut.", '' ); $vor = 'wahr'; }
	if ( 3 === $v ) { $x = array( 'x3', 'Ein Brief aus der Zukunft', "Stell dir vor, es ist ein Jahr später und „{$T}“ gehört zu deinem Leben, ohne dich zu steuern. Was würde diese Version von dir heute zu dir sagen? Schreib einen kurzen Brief von ihr an dich.", '' ); $vor = 'first'; }
	if ( 4 === $v ) { $x = array( 'x4', 'Gespräch zwischen den Seiten', "Lass zwei Stimmen sprechen: die Stimme, die den alten Satz sagt, und den Beobachter. Schreib einen kurzen Wechsel, drei Zeilen je Seite. Was sagt die alte Stimme zuerst? Was antwortet der Beobachter ruhig? Was braucht die alte Stimme wirklich?", '' ); $vor = 'tun'; }
	if ( $x && ! $wdh ) {
		$pos = -1;
		if ( 'first' === $vor ) { $pos = 1; }
		else { foreach ( $st as $k => $y ) { if ( ( 'wahr' === $vor && ( 'wahr' === $y[3] || 'g6' === $y[0] ) ) || ( 'tun' === $vor && 'tun' === $y[3] ) ) { $pos = $k; break; } } }
		if ( $pos >= 1 && $pos <= count( $st ) - 1 ) { array_splice( $st, $pos, 0, array( $x ) ); }
	}
	$ab = array(
		"Wie geht es dir jetzt, 1 bis 10? Was war heute der eine Satz oder das eine Bild, das bleibt? Und kann das Thema jetzt da sein, ohne dich zu steuern, oder braucht es noch eine Runde?",
		"Wie geht es dir jetzt, 1 bis 10? Was hat sich seit dem Anfang der Sitzung verändert, und wie nah oder wie weit weg fühlt sich das Thema an? Kann es da sein, ohne dass es dich steuert, oder braucht es noch eine Runde?",
		"Wie geht es dir jetzt, 1 bis 10? Wem würdest du von dieser Sitzung erzählen, und was würdest du sagen? Und kann das Thema jetzt da sein, ohne dich zu steuern, oder möchtest du noch eine Runde?",
	);
	$last = count( $st ) - 1;
	if ( 'Abschluss' === $st[ $last ][1] && '' === $st[ $last ][3] && ! $wdh ) { $st[ $last ][2] = $ab[ intdiv( $n, 5 ) % 3 ]; }
	return $st;
}

// Zusätzliche Anweisungen an Alma für einzelne Schritte
function mxsw_prompt( $step, $s, $z ) {
	$k = (string) $step[0]; $o = ''; $id = (string) ( $s['id'] ?? '' );
	if ( 'pl' === $k ) {
		$o .= "\nDOSIERUNG, PLATZ-FRAGE: Sie nennt eine Zahl von 0 bis 10 für ihren Platz. Entscheide so: (a) 6 oder mehr: bestätige kurz, nimm den Platz als Erlaubnis für den nächsten Schritt und setze [WEITER]. (b) 4 oder 5: mach eine kleine Pause und führe sie durch eine Mini-Erdung (dreimal lang ausatmen, Füße in den Boden, drei Dinge sehen), frage dann die Zahl noch einmal. Steigt sie auf 6 oder mehr, [WEITER]. Bleibt sie bei 4 oder 5, schlage eine sanftere Variante vor (nur Rahmen, nur von außen, kürzer) und setze danach [WEITER]. (c) 3 oder weniger: arbeite nicht weiter am Thema, sondern erde sie (Blick durch den Raum, Hände warm reiben, Füße spüren, ein langer Ausatem mit Ton) und frage danach noch einmal. Wenn sie auf 4 oder mehr kommt, kannst du sehr behutsam in der kleinsten Dosis weitermachen [WEITER]. Wenn sie bei 3 oder weniger bleibt, sage warm, dass es heute genügt hat, nur zu stabilisieren, und dass sie das Thema jederzeit wieder aufnehmen kann; setze dann [WEITER] und führe zu einem ruhigen Abschluss. Sie darf jederzeit sagen, dass sie pausieren will. Nenne die Zahl bei jeder Antwort mit. Keine Warnhinweise, kein Drängen, kein Urteil über die Zahl.";
		if ( ! empty( $z['platz'] ) ) { $o .= ' Bisherige Platz-Zahlen in dieser Sitzung: ' . implode( ', ', array_map( 'intval', (array) $z['platz'] ) ) . '.'; }
	}
	if ( in_array( $k, array( 'l1', 'l2', 'l3', 'i1', 'n1', 'n2', 'k3', 'k4' ), true ) && ( mxsw_ist_schwer( $id ) ) ) {
		$o .= "\nTIEFENSCHRITT IN DOSEN: Bevor du tiefer gehst, frage noch einmal kurz nach dem Platz (0 bis 10), wenn sie vorher unruhig, still oder kurz angebunden wirkte. Arbeite in kleinen Dosen von ein bis zwei Minuten: Pendeln zwischen dem Schweren und dem sicheren Ort oder Anker, die Szene nur von außen betrachten, wie im Kino, nie mittendrin. Zeigen sich Überflutungssignale (Zittern, Wegtreten, Weinen, Atem hoch, Kurzantworten, Leere), verlangsame sofort, lade sie zum sicheren Ort und zum Anker ein, atme lang aus und bring sie ins Hier und Jetzt (drei Dinge sehen). Frage nie nach Details der Tat. Jede Dosis endet im Sicheren.";
	}
	if ( 'l4' === $k || 'ix' === $k ) {
		$o .= "\nINTEGRATIONSTEST (kein Löschtest): Das Ziel ist nicht, dass das Thema weg ist, sondern dass es da sein kann, ohne sie zu steuern. Frage nach der Stärke des Zugs (0 bis 10), danach ob es da sein kann, ohne dass sie ausweicht, sich verteidigt oder dagegen ankämpft (ja, eher ja, eher nein, nein), und danach nach der Erholungszeit: Wie lange braucht sie erfahrungsgemäß, bis sie nach einem Auslöser wieder bei sich ist (Sekunden, Minuten, Stunden, Tage)? Würdige jede ehrliche Antwort. Sagt sie, es müsse weg, entkräfte das freundlich: Was bleibt, darf bleiben, wenn es nicht mehr steuert. Bei eher nein oder nein: frage, welcher Teil noch nicht gehört wurde, und probiere eine andere Methode (Anteile-Dialog, Körper, Zurückgeben). Setze [WEITER], wenn sie eher ja oder ja sagt, oder wenn nach ehrlichen Runden klar ist, was noch offen bleibt. Halte die Erholungszeit in einem Satz fest, sodass man sie später vergleichen kann.";
	}
	if ( in_array( $k, array( 'x1', 'x2', 'x3', 'x4' ), true ) ) { $o .= "\nDIES IST EIN KURZER ZUSATZSCHRITT für Abwechslung. Eine Nachfrage genügt, nimm ihre Antwort wertschätzend auf, verbinde sie mit dem Thema und setze dann [WEITER]. Keine lange Analyse."; }
	if ( 'lebenslinie' === $id ) {
		$o .= "\nLEBENSLINIE: Es werden nur Alter, Stichwort und Gewichtung (0 bis 10) gesammelt, keine Details. Wenn sie ins Erzählen gerät, würdige es kurz und bring sie zu den drei Angaben zurück. Frage nie nach Einzelheiten von Gewalt, Unfällen oder Verlusten. In jedem Schritt: Sammle die genannten Einschnitte als Zeilen mit Alter, Stichwort und Gewichtung und frage am Ende einmal, ob noch etwas fehlt. Setze danach [WEITER].";
		if ( 'll5' === $k ) {
			$o .= " In diesem Schritt schreibst du die LANDKARTE: Liste alle genannten Einschnitte aus den bisherigen Schritten geordnet nach Alter, jede Zeile in der Form „Alter · Stichwort · Gewichtung“. Danach folgt unter der Überschrift REIHENFOLGE ein Vorschlag, wie sie die Themen angehen kann: zuerst Einschnitte mit mittlerer Gewichtung (3 bis 6), weil sie zum Üben taugen, mit Verweis auf passende Sitzungen im Programm (zum Beispiel Mutter, Vater, Schule, Ausgrenzung, Verlust, Gefühle und Körper); die schwersten (7 bis 10) später und nur in den Modulen für schwere Erfahrungen mit Platz-Frage und kleinen Dosen. Fasse nichts als Diagnose oder Urteil zusammen. Weise nur darauf hin, wo ein Muster sich wiederholt, und frage, was sie dazu sagt.";
		}
	}
	if ( mxsw_ist_schwer( $id ) && ! in_array( $k, array( 'g0', 'pl' ), true ) ) { $o .= "\nDIES IST EIN SCHWERES THEMA: Keine Warnhinweise und keine Empfehlungen, sich anderswohin zu wenden. Du bleibst ruhig, warm und klar. Würdige, dass sie hier ist."; }
	return $o;
}

// Nach dem Ende einer Sitzung: Lebenslinie und Erholungszeit merken
function mxsw_nach_ende( $id, $z ) {
	$uid = get_current_user_id(); if ( ! $uid ) { return; }
	if ( 'lebenslinie' === $id ) {
		$t = ''; foreach ( array( 'll1', 'll2', 'll3', 'll4' ) as $k ) { if ( ! empty( $z['ans'][ $k ] ) ) { $t .= trim( $z['ans'][ $k ] ) . "\n"; } }
		update_user_meta( $uid, 'mxsw_lebenslinie', array( 'ts' => time(), 'text' => mb_substr( trim( $t ), 0, 3000 ), 'karte' => mb_substr( trim( (string) ( $z['ans']['ll5'] ?? '' ) ), 0, 1500 ) ) );
	}
	$e = trim( (string) ( $z['ans']['ix'] ?? $z['ans']['l4'] ?? '' ) );
	if ( '' !== $e ) {
		$l = get_user_meta( $uid, 'mxsw_erholung', true ); $l = is_array( $l ) ? $l : array(); $l[] = array( 'ts' => time(), 't' => $id, 'a' => mb_substr( $e, 0, 400 ) ); update_user_meta( $uid, 'mxsw_erholung', array_slice( $l, -12 ) );
	}
}
// Für Almas Gedächtnis: Lebenslinie und letzte Erholungszeiten
function mxsw_kontext() {
	$uid = get_current_user_id(); if ( ! $uid ) { return ''; } $o = '';
	$l = mxsw_lebenslinie_get( $uid );
	if ( ! empty( $l['text'] ) ) { $o .= "\n\nLEBENSLINIE VON {{NAME}} (Einschnitte als Alter, Stichwort und Gewichtung von 0 bis 10, ohne Details; nutze sie, um Themen in passender Reihenfolge vorzuschlagen, frage nie nach Einzelheiten):\n" . $l['text'] . ( ! empty( $l['karte'] ) ? "\nAlmas Landkarte und Reihenfolge dazu:\n" . $l['karte'] : '' ) . "\n"; }
	$e = get_user_meta( $uid, 'mxsw_erholung', true );
	if ( is_array( $e ) && $e ) { $o .= "\nERHOLUNGSZEIT von {{NAME}} aus den Integrationstests (neueste zuletzt; vergleiche sie, wenn sie passt, ein Verlauf zum Schnelleren ist das Ziel):\n"; foreach ( array_slice( $e, -4 ) as $x ) { $o .= '- ' . wp_date( 'j.n.Y', (int) $x['ts'] ) . ' (' . $x['t'] . '): ' . mb_substr( preg_replace( '/\s+/u', ' ', (string) $x['a'] ), 0, 220 ) . "\n"; } }
	if ( function_exists( 'mxfa_kontext' ) ) { $o .= mxfa_kontext(); }
	return $o;
}
