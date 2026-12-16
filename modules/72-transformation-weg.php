<?php
/* Matrixxer Core – Modul: Transformation, Mein Weg (geführtes Programm mit Begleiter, nur Admin) */
if ( ! defined( 'ABSPATH' ) ) { exit; }

// ---------------------------------------------------------------------------
// Programm: Module und Sitzungen
// ---------------------------------------------------------------------------
function mxtf_erkl() {
	// Seit 1.635.0 neutral und für alle Themen in Modul 72c (Alma, Erklärtexte)
	return function_exists( 'mxab_erkl' ) ? mxab_erkl() : array();
}
// Baut aus der Modulliste die Sitzungen (gemeinsam für den Lehrplan und die nicht mehr angezeigten Sitzungen)
function mxtf_modul_bauen( $m, $i ) {
	$p = array();
	foreach ( $m as $mod ) {
		$ses = array();
		foreach ( $mod[2] as $slug ) {
			if ( function_exists( 'mxab_lehre' ) && mxab_lehre( $slug ) ) { $ld = mxab_lehre( $slug ); $ses[] = array( 'id' => $slug, 'typ' => 'lehre', 'titel' => $ld[0], 'fokus' => mxab_lehre_fokus( $slug ), 'nr' => ++$i ); continue; }
			if ( function_exists( 'mxsw_thema' ) && ( $sw = mxsw_thema( $slug ) ) ) { $ses[] = array( 'id' => $slug, 'typ' => 'sitzung', 'titel' => $sw['titel'], 'impuls' => $sw['impuls'], 'erkl' => $sw['erkl'], 'fokus' => $sw['fokus'], 'schwer' => 'lebenslinie' === $slug ? 0 : 1, 'optional' => 'lebenslinie' === $slug ? 0 : 1, 'nr' => ++$i ); continue; }
			if ( 0 === strpos( $slug, 'pruef-' ) ) { $ses[] = array( 'id' => $slug, 'typ' => 'pruef', 'titel' => function_exists( 'mxab_pruef_titel' ) ? mxab_pruef_titel( $slug ) : 'Prüfstein', 'fokus' => 'Prüfstein: Es wird gemessen, nicht gelöst. Vergleiche die neuen Zahlen ehrlich mit den Startzahlen, benenne konkrete Veränderungen mit Beleg aus dem Alltag. Wurde ein Bereich nicht besser, frage nach dem Warum und schlage das passende Thema vor. Kein Schönreden, kein Drama.', 'nr' => ++$i ); continue; }
			$typ = in_array( $slug, array( 'ankommen' ), true ) ? 'ankommen' : ( in_array( $slug, array( 'staerken', 'andere-version', 'switch', 'tragende' ), true ) ? 'link' : ( in_array( $slug, array( 'versorgt', 'hoeheres-selbst', 'richtige-zeit', 'fuelle', 'richtig-sein', 'geborgen', 'geliebt' ), true ) ? 'positiv' : 'sitzung' ) );
			if ( 'link' === $typ ) {
				$t = array( 'staerken' => array( 'Meine Stärken sammeln', 'Du sammelst Belege dafür, was du kannst. Der Begleiter hilft dir dabei.', 'staerken' ), 'andere-version' => array( 'Meine andere Version beschreiben', 'Du beschreibst die Version von dir, bei der Selbstwert gelöst ist, so genau, dass du sie fühlen kannst. Nimm dir 10 Minuten.', 'andere-version' ), 'tragende' => array( 'Meine tragenden Sätze sammeln', 'Sammle die Sätze, die du schon in dir trägst und die dich halten, zum Beispiel: Ich bin immer versorgt. Der Begleiter fragt dich später danach.', 'tragende' ), 'switch' => array( 'Der Switch: in meine andere Version wechseln', 'Du übst den Wechsel: Atem, Körper, Satz und Bild. Mach ihn ein paar Mal und halte fest, wie es sich anfühlt.', 'andere-version' ) )[ $slug ];
				$ses[] = array( 'id' => $slug, 'typ' => 'link', 'titel' => $t[0], 'text' => $t[1], 'ziel' => $t[2], 'nr' => ++$i );
			} elseif ( 'ankommen' === $typ ) {
				$ses[] = array( 'id' => 'ankommen', 'typ' => 'ankommen', 'titel' => 'Wo stehe ich?', 'nr' => ++$i );
			} else {
				$th = mxtf_thema( $slug ); if ( ! $th ) { continue; } $e = mxtf_erkl();
				$ses[] = array( 'id' => $slug, 'typ' => $typ, 'titel' => $th[0], 'impuls' => $th[1], 'erkl' => isset( $e[ $slug ] ) ? $e[ $slug ][0] : '', 'fokus' => isset( $e[ $slug ] ) ? $e[ $slug ][1] : ( 'positiv' === $typ ? ( $e['positiv-default'][1] ?? '' ) : '' ), 'nr' => ++$i );
			}
		}
		$p[] = array( 'id' => $mod[0], 'titel' => $mod[1], 'sitzungen' => $ses );
	}
	return $p;
}
// Sitzungen, die nicht mehr im Lehrplan stehen (seit 1.892.0 im Grundkurs), aber weiter erreichbar bleiben: Verlauf, Wiederholungen, Links und Tests
function mxtf_programm_alt() {
	static $q = null; if ( null !== $q ) { return $q; }
	$m = array(
		array( 'fundament', '🧭 Fundament: Spüren, Modell, Beobachter', array( 'f-spueren', 'f-modell', 'f-beobachter', 'f-stimmen', 'f-saetze', 'f-anker' ) ),
		array( 'gefuehle', '🌊 Gefühle und Körper', array( 'wut', 'trauer', 'eifersucht', 'taubheit', 'koerper', 'ueberforderung' ) ),
		array( 'lebenslinie', '🗺 Meine Lebenslinie', array( 'lebenslinie' ) ),
		array( 'anteile', '🎭 Ego und innere Anteile', array( 'inneres-kind', 'beschuetzer', 'antreiber', 'rebell', 'helfer', 'schatten', 'ego-stolz', 'spirituelles-ego', 'besser-besonders', 'selbstueberschaetzung', 'egoismus', 'narzissmus' ) ),
	);
	return $q = mxtf_modul_bauen( $m, 100 );
}
// Seit 1.892.0 beginnt der Lehrplan beim Selbstwert: Spüren, Modell, Beobachter, Gefühle und Ego/Aspekte stehen im Grundkurs (modules/141-alma-grundkurs.php). Ankommen und die Prüfsteine bleiben als Messpunkte.
function mxtf_programm() {
	static $p = null; if ( null !== $p ) { return $p; }
	$m = array(
		array( 'start', '🌱 Ankommen', array( 'ankommen' ) ),
		array( 'selbstwert', '🪞 Selbstwert', array( 'kein-selbstbewusstsein', 'nicht-gut-genug', 'vergleichen', 'innerer-kritiker', 'staerken-nicht-sehen', 'staerken', 'lob-annehmen', 'sichtbarkeit', 'andere-version', 'sich-klein-machen', 'perfektionismus', 'scham-schuld' ) ),
		array( 'pruefstein1', '🧪 Prüfstein 1: Wo stehe ich nach zwei Wochen?', array( 'pruef-1' ) ),
		array( 'beziehung', '🤝 Beziehungen und Grenzen', array( 'grenzen', 'recht-machen', 'co-abhaengigkeit', 'beziehungsmuster', 'vertrauen', 'verzeihen' ) ),
		array( 'pruefstein2', '🧪 Prüfstein 2: Zwischenbilanz', array( 'pruef-2' ) ),
		array( 'kindheit', '🧒 Kindheit und Herkunft', array( 'mutter', 'vater', 'schule', 'ausgrenzung', 'nicht-gesehen', 'erziehung', 'geschwister', 'zu-frueh-erwachsen', 'verlassen', 'familienregeln' ) ),
		array( 'verlust', '🕊 Loslassen und Verlustangst', array( 'verlust-selbstwert', 'verlassenwerden', 'bindung', 'verlust', 'trennung-abschied', 'loslassen-rollen', 'kontrolle', 'ablehnung', 'fehler', 'erfolg', 'naehe', 'konflikt' ) ),
		array( 'schwer', '🌑 Schwere Erfahrungen (in deinem Tempo, nur wenn es zu dir passt)', array( 'gewalt', 'verlust-tod', 'krankheit-unfall', 'geburt-frueh', 'familiensysteme', 'krieg-ahnen', 'religion-schuld', 'sexualitaet-koerper', 'verrat', 'panik-erstarrung' ) ),
		array( 'zukunft', '🌫 Zukunftsangst und Blockaden', array( 'zukunft', 'blockade', 'ueber-welt' ) ),
		array( 'spirit', '🌌 Spirituelle Entwicklung und Blockaden', array( 'stillstand', 'selbst-im-weg', 'astralreisen', 'luzid', 'channeling-kontakt', 'wuerdig', 'kontrollverlust', 'erwartungsdruck', 'eigene-wahrnehmung', 'offenheit-schutz' ) ),
		array( 'arbeit', '💼 Arbeit, Erfolg und Berufung', array( 'hochstapler', 'erfolg-zulassen', 'kritik', 'verantwortung' ) ),
		array( 'geld', '💰 Geld und Finanzen', array( 'geld-verhaeltnis', 'geld-familie', 'geld-mangel', 'existenz', 'geld-verdienen', 'wert-preis', 'geld-schuld', 'geld-spirituell', 'geld-ordnung' ) ),
		array( 'identitaet', '🔭 Identität und Sinn', array( 'wer-bin-ich', 'anerkennung', 'loslassen', 'vergaenglichkeit' ) ),
		array( 'weiblich', '🌹 Weiblichkeit (wenn es zu dir passt)', array( 'weiblichkeit-grund', 'mutterlinie', 'koerper-anziehung', 'empfangen', 'kraft-wut', 'lust-genuss', 'weiblich-nein' ) ),
		array( 'maennlich', '🛡 Männlichkeit (wenn es zu dir passt)', array( 'maennlichkeit-grund', 'vaterlinie', 'staerke-verletzlich', 'gefuehle-zeigen', 'leistung-wert' ) ),
		array( 'glauben', '💭 Neue Sätze verankern', array( 'ueber-mich', 'ueber-andere', 'ueber-geld', 'ueber-koerper', 'ueber-liebe', 'ueber-erfolg', 'ueber-gaben', 'switch', 'rueckfaelle' ) ),
		array( 'vertrauen', '✨ Vertrauen und Versorgtsein', array( 'tragende', 'versorgt', 'hoeheres-selbst', 'richtige-zeit', 'fuelle', 'richtig-sein', 'geborgen', 'geliebt' ) ),
		array( 'abschluss', '🏁 Prüfstein 3 und Abschluss', array( 'pruef-3', 'abschluss' ) ),
	);
	$p = mxtf_modul_bauen( $m, 0 );
	return $p;
}
function mxtf_sitzungen() { $a = array(); foreach ( mxtf_programm() as $m ) { foreach ( $m['sitzungen'] as $s ) { $s['modul'] = $m['titel']; $a[ $s['id'] ] = $s; } } return $a; }

// Schritte einer Sitzung: array( key, name, frage, feld )
// Werkzeugkasten und Sicherheitsregeln fuer die Aufloesungs-Schritte
function mxtf_loes_hinweis( $key ) {
	if ( 'g6' === $key ) { return "\nIn diesem Schritt prüft sie den Satz und findet den Gegenpol des Aspekts. Der Gegenpol ist die andere Seite, die dieser Aspekt nicht leben darf (zum Beispiel beim Rebellen die Fähigkeit, sich einzulassen und anzunehmen). Frage erst, ob der Satz ganz wahr ist, und lass sie echte Belege dagegen finden. Dann frage, was sie sich dadurch verbietet. Nenne den Gegenpol nicht vor, führe mit Fragen hin. Der Beobachter ist kein Aspekt und kein Gegenpol.\n"; }
	if ( 'asp' === $key ) { return "\nIn diesem Schritt geht es um den Aspekt, der den alten Satz spricht. Hilf ihr, die Rolle zu benennen (ein eigener Name ist gut). Frage: Was bringt dir dieser Aspekt in dem Moment, wie stehst du durch ihn da? Frage ohne Vorwurf, das Ego greift nur zu, was ihm nützt. Dann: Wovor schützt er dich, was wäre das Schlimmste, wenn er nicht da wäre? Und: Was ist sein Gegenpol, also seine Stärke? Die Urangst dahinter behauptest du nicht, du führst nur mit Fragen dorthin (Was im Außen sieht dieser Aspekt als Gefahr? Wovon erlebst du dich in dem Moment getrennt?), sie soll es selbst erkennen. Nutze das Wissen aus dem Reiter Wissen. Erst wenn sie Aspekt, Vorteil und Angst in eigenen Worten benannt hat, [WEITER]."; }
	$kasten = "\n\nDEIN WERKZEUGKASTEN (wähle passend zu dem, was sie schreibt, wechsle die Methode, wenn eine nicht trägt, und erfinde gern eigene Übungen, wenn sie besser passen): Körper-Fokussierung nach Gendlin (Gefühl orten, Farbe, Form, Temperatur, Gewicht, fünf lange Atemzüge hinein, beobachten, was sich verändert), Pendeln zwischen Gefühl und einem sicheren Ort im Körper, Ausatmen mit Ton (Summen, Seufzen, Tönen), Klopfen (EFT) mit Satz „Auch wenn da … ist, nehme ich mich an“, beidseitige Stimulation (Schmetterlingsumarmung: Arme kreuzen und abwechselnd tippen, während sie das Gefühl hält), Emotionen körperlich entladen (ins Kissen schreien, stampfen, weinen lassen, Wut-Ritual, schütteln), Arbeit mit inneren Anteilen nach IFS (der Beschützer, der Kritiker, das verletzte Kind: jeden danken, anhören, fragen, was er braucht), Dialog mit leerem Stuhl (sie spricht zur Person oder zum Anteil und wechselt dann die Rolle und antwortet), Umschreiben der Szene (die erwachsene Person greift ein, sagt, was gefehlt hat, oder die Szene verläuft so, wie sie sich gewünscht hätte), Zeitlinien-Arbeit (auf der Lebenslinie zur ersten Szene gehen, von oben auf alle Situationen mit demselben Gefühl schauen und das Muster mit neuer Einsicht überschreiben), Reimprinting (das alte Erlebnis mit den Ressourcen von heute neu erleben: Mut, Klarheit, Schutz, Liebe), Rückgabe (der Satz gehört der Person, von der sie ihn übernommen hat: im Bild zurückgeben), Familien- und Ahnenlinie (dieses Muster gehört nicht ihr allein: den Ahnen oder der Linie übergeben, ehrend, mit Satz wie „Ich sehe, was du getragen hast. Ich gebe es dir mit Liebe zurück. Ich lebe jetzt mein Leben“), Ho’oponopono („Es tut mir leid, bitte verzeih mir, ich danke dir, ich liebe dich“) oder Vergebungssatz (auch an sich selbst), Brief schreiben (auch mit der nicht-dominanten Hand für das innere Kind) und im Bild oder in echt verbrennen und zerreißen, Schwüre und Gelübde aufheben („Ich nehme meinen Schwur … zurück. Er hat mich damals geschützt, ich brauche ihn nicht mehr“), Sekundärgewinn würdigen und ersetzen (wie bekommt sie Schutz, Zugehörigkeit, Sicherheit heute auf gesunde Art?), Energiebänder lösen (in der Vorstellung Schnüre zu Menschen, Rollen oder Orten mit Licht oder Schere trennen, jede bedankt und freigegeben), abgespaltene Anteile zurückholen (der Teil, der damals weggegangen ist, wird eingeladen, zurückzukommen), Perspektivwechsel (Was würde sie einer Freundin sagen? Was sagt ihr höheres Selbst oder ihr 90-jähriges Ich?), Verabschiedungs-Zeremonie des alten Ichs (Dank, Abschied, ein Symbol ablegen), Gegenteil-Experiment im Alltag, Verankern im Hier und Jetzt (Füße spüren, 5-4-3-2-1: fünf Dinge sehen, vier hören, drei fühlen …) und Anker für die neue Kraft (Geste plus Wort). Gib immer nur eine kurze Anleitung auf einmal (zwei bis vier Sätze), lass sie ausführen und schreib dann, was sich verändert hat. Frage nach der Zahl 0 bis 10 vorher und nachher.";
	$anpassen = "\nWICHTIG: Passe alles an das Thema und die Quelle an. Stammt das Muster aus dem Erwachsenenleben (Beziehung, Trennung, Beruf, Verlust, Krise), arbeite mit dem Ich von damals (Alter nennen lassen), nicht mit dem Kind. Wirkt es ererbt oder fremd, arbeite mit Familien- und Ahnenlinie. Frage kurz nach, woher es für sie kommt, und lass dich nicht auf die Kindheit festlegen. Geht es um ein Thema ohne Schmerzgeschichte (zum Beispiel Fähigkeiten, Spirituelles, Geld), passe die Sprache an, aber bleib bei Körper, Anteilen, Schwüren und Gewinnen. Es gibt keine Warnhinweise, keine Therapie-Empfehlungen und keine Rückfragen, ob sie das wirklich will. Sie ist erwachsen und hat sich dafür entschieden. Wenn es zu intensiv wird (Zittern, Weinen, Wegtreten), ist das Teil des Lösens: bleib ruhig und warm, verlangsame, lass sie atmen, hol sie sanft zurück ins Hier und Jetzt und mach dann weiter.";
	$z = array(
		'l1' => "\nIn diesem Schritt löst ihr das Gefühl im Körper auf. Führe sie Schritt für Schritt: Gefühl orten und beschreiben, fünf lange Atemzüge hinein, beobachten, was sich verändert, Zahl 0 bis 10 erneut abfragen. Wiederhole mit der nächsten Methode (Klopfen, Tönen, Entladen, beidseitige Stimulation), bis das Gefühl deutlich leichter ist oder sie es halten kann, ohne dass es sie überschwemmt. Erst dann [WEITER].",
		'l2' => "\nIn diesem Schritt begegnet sie dem Teil in sich (jedes Alter), der das Gefühl zuerst oder am stärksten erlebt hat. Hilf ihr, das Bild zu finden, ohne dass sie alles detailliert durchleben muss. Frage, was dieser Teil damals gebraucht hätte, und lass sie es ihm direkt sagen. Wähle passend: Umschreiben der Szene, Reimprinting, leerer Stuhl, Anteile-Dialog, Zeitlinie. Erst wenn dieser Teil sich in ihrer Vorstellung beruhigt hat oder sie spürt, dass er gehört wurde, [WEITER].",
		'l3' => "\nIn diesem Schritt wird zurückgegeben, vergeben und losgelassen. Hilf ihr zu erkennen, wem der Satz ursprünglich gehört, lass sie ihn im Bild zurückgeben (auch an Ahnen oder Linie), einen Brief formulieren oder einen Vergebungs- und Loslass-Satz sprechen. Zum Schluss ein kleines Ritual: tief einatmen, beim Ausatmen den Satz gehen lassen. Erst wenn sie spürt, dass etwas gegangen ist, [WEITER].",
		'l5' => "\nIn diesem Schritt werden die versteckten Halter gelöst: der alte Schwur, der Gewinn des Alten und die Bänder. Gehe ihre Antworten der Reihe nach durch: den Schwur würdigen und feierlich zurücknehmen, den Gewinn benennen und ihr zeigen, wie sie dasselbe heute gesünder bekommt, die Bänder in der Vorstellung lösen. Prüfe nach jedem Teil mit der Zahl 0 bis 10. Wenn sie nichts findet, hilf mit zwei, drei konkreten Vorschlägen aus ihrem Gesagten. Erst wenn sie sich merklich freier fühlt, [WEITER].",
		'l4' => "\nIn diesem Schritt wird geprüft, ob das Thema da sein kann, ohne sie zu steuern (Integrationstest, kein Löschtest). Frage die Stärke des Zugs (0 bis 10), ob es da sein kann, ohne dass sie ausweicht, sich verteidigt oder dagegen ankämpft, und ihre Erholungszeit nach einem Auslöser. Es muss nicht weg sein. Bei eher nein: frage, welcher Teil noch nicht gehört wurde, und probiere eine andere Methode. [WEITER], wenn es eher ja ist oder klar ist, was noch offen bleibt.",
	);
	return isset( $z[ $key ] ) ? $z[ $key ] . $kasten . $anpassen : '';
}

// Sätze im Wortlaut zeigen: Steht in einem Schritt „der Satz“, bekommt die Person den konkreten Satz aus ihrem roten Faden darunter (die letzte Sitzung kann lange her sein)
function mxtf_satz_alt( $z ) {
	$f = is_array( $z['faden'] ?? null ) ? $z['faden'] : array();
	return array( 'satz' => trim( (string) ( $f['SATZ'] ?? '' ) ), 'neusatz' => trim( (string) ( $f['NEU'] ?? '' ) ) );
}
// Seit 1.749.0: Form der Schritte. Die Übung bis zur nächsten Sitzung wird immer ein Wenn-Dann-Satz (Wenn-Dann-Pläne helfen nachweislich, etwas im Alltag wirklich zu tun). Im Schritt mit dem Blick des Beobachters sagt man den Satz zuerst in der dritten Person mit dem eigenen Vornamen (das schafft Abstand).
function mxtf_schritte_form( $st ) {
	foreach ( $st as $k => $x ) {
		$t = (string) $x[2]; $typ = (string) ( $x[3] ?? '' ); $key = (string) $x[0];
		if ( 'tun' === $typ && 'q4' !== $key && false === mb_strpos( $t, 'Wenn-Dann' ) ) {
			$t .= "\n\n💡 Formuliere sie als Wenn-Dann-Satz: „Wenn … (eine Situation, ein Körpersignal oder der Aspekt, der sich meldet), dann … (eine kleine Handlung)“. Zum Beispiel: „Wenn der Kritiker anspringt, dann atme ich dreimal aus und sage meinen neuen Satz.“";
		} elseif ( 'neu' === $typ && false !== mb_strpos( $t, 'Beobachter' ) && false === mb_strpos( $t, 'dritten Person' ) ) {
			$t .= "\n\n💡 Probier es einmal so: Sprich über dich in der dritten Person und mit deinem Vornamen („Vorname sieht, dass …“). Das schafft Abstand und Klarheit. Danach sagst du den neuen Satz in der Ich-Form.";
		}
		$st[ $k ][2] = $t;
	}
	return $st;
}
function mxtf_schritte( $s, $wdh = false, $alt = array() ) {
	$st = mxtf_schritte_form( mxtf_schritte_roh( $s, $wdh, $alt ) );
	if ( function_exists( 'mxsw_form' ) ) { $st = mxsw_form( $st, $s, $wdh ); }
	$sa = trim( (string) ( $alt['satz'] ?? '' ) ); $sn = trim( (string) ( $alt['neusatz'] ?? '' ) );
	if ( '' === $sa && '' === $sn ) { return $st; }
	foreach ( $st as $k => $x ) {
		$t = (string) $x[2]; $typ = (string) ( $x[3] ?? '' );
		if ( 'gedanke' === $typ || 'neu' === $typ ) { continue; }
		if ( '' !== $sa && 'tun' !== $typ && preg_match( '/\b(den|diesen|dieser|diesem|dem|der|zum) (alten |alte )?Satz\b|alte Satz\b/u', $t ) && false === mb_strpos( $t, $sa ) ) { $t .= "\n\n📌 Dein alter Satz: „" . $sa . "“"; }
		if ( '' !== $sn && 'tun' === $typ && false === mb_strpos( $t, $sn ) ) { $t .= "\n\n📌 Dein neuer Satz: „" . $sn . "“"; }
		$st[ $k ][2] = $t;
	}
	return $st;
}
function mxtf_schritte_roh( $s, $wdh = false, $alt = array() ) {
	if ( 'ankommen' === $s['id'] ) {
		return array(
			array( 'a0', 'Ankommen', "Schön, dass du hier bist. Das hier ist dein Weg: Schritt für Schritt, in deinem Tempo, und ich bin bei jedem Schritt dabei.\n\nZuerst: Nimm drei langsame Atemzüge, lang ausatmen. Dann erzähl mir in deinen Worten: Was ist los? Wie geht es dir, und was hat dich hierhergebracht?", 'sit' ),
			array( 'a1', 'Wo stehe ich?', "Gib dir selbst für jeden Bereich eine Zahl von 1 (sehr belastet) bis 10 (ganz in Ordnung): " . ( function_exists( 'mxab_zahlen_frage' ) ? mxab_zahlen_frage() : 'Selbstwert, Beziehungen und Grenzen, Loslassen und Verlustangst, Ängste und Zukunft, Kindheit und Familie, Geld und Arbeit' ) . ". Du kannst sie einfach hintereinander schreiben, zum Beispiel: Selbstwert 4, Beziehungen 6 … Das sind deine Ausgangszahlen, an denen wir später messen, was sich verändert hat.", 'gef' ),
			array( 'a2', 'Mein Wunsch', "Wenn du in einem Jahr zurückschaust und alles gut gelaufen ist: Wie lebst du dann, wie fühlst du dich, was ist anders?", 'neu' ),
			array( 'a3', 'Kleine Übung bis zum nächsten Mal', "Eine kleine Übung für die Zeit bis zur nächsten Sitzung: Was fühlt sich für dich machbar an? Zum Beispiel dreimal am Tag drei bewusste Atemzüge, oder abends zwei Sätze aufschreiben, wie der Tag war. Wenn du magst, schlage ich dir etwas vor.", 'tun' ),
			array( 'a4', 'Abschluss', "Das war dein Anfang. Du hast den schwersten Schritt schon gemacht, nämlich hinzusehen. Wie geht es dir jetzt, 1 bis 10? Und sag mir: Bist du bereit, mit dem Selbstwert zu beginnen?", '' ),
		);
	}
	if ( 'lebenslinie' === $s['id'] && function_exists( 'mxsw_lebenslinie_schritte' ) ) { return mxsw_lebenslinie_schritte(); }
	if ( ! empty( $s['schwer'] ) && function_exists( 'mxsw_schritte' ) ) { $ws = mxsw_schritte( $s, $wdh ); if ( $ws ) { return $ws; } }
	if ( 'lehre' === ( $s['typ'] ?? '' ) && function_exists( 'mxab_lehre_schritte' ) ) { $ls = mxab_lehre_schritte( $s ); if ( $ls ) { return $ls; } }
	if ( 'pruef' === ( $s['typ'] ?? '' ) && function_exists( 'mxab_pruef_schritte' ) ) { return mxab_pruef_schritte( $s ); }
	$T = $s['titel'];
	if ( 'positiv' === ( $s['typ'] ?? '' ) && ! $wdh ) {
		return array(
			array( 'p0', 'Ankommen', "Nimm drei langsame Atemzüge, lang ausatmen. Wie geht es dir gerade, 1 (sehr schlecht) bis 10 (sehr gut)?", '' ),
			array( 'p1', 'Der Satz', "Heute geht es um etwas Gutes, das dich tragen darf: {$T}.\n\n" . ( $s['impuls'] ?? '' ) . "\n\nSchreib den Satz in deinen eigenen Worten auf. Und wie stark glaubst du ihn heute, von 1 bis 10?", 'neu' ),
			array( 'p2', 'Belege aus meinem Leben', "Wann hast du das schon erlebt? Erinnere dich an konkrete Situationen, in denen es sich bestätigt hat, auch kleine.", 'herkunft' ),
			array( 'p3', 'Was wackelt?', "Gibt es etwas in dir, das widerspricht? Ein Zweifel, ein alter Satz? Schreib ihn auf, wir schauen ihn uns ehrlich an.", 'wahr' ),
			array( 'p4', 'Fühlen und verkörpern', "Schließ die Augen, wenn du magst. Stell dir vor, der Satz ist ganz wahr. Wie sitzt du, wie atmest du, was fühlst du im Körper? Beschreib es.", 'gef' ),
			array( 'p5', 'Mein Anker', "Wie erinnerst du dich im Alltag daran: Geste, Ort, Atemzug, Bild oder ein Wort? Und was ist deine kleine Handlung dazu bis zur nächsten Sitzung?", 'tun' ),
			array( 'p6', 'Abschluss', "Wie geht es dir jetzt, 1 bis 10? Wie stark glaubst du den Satz jetzt? Sag mir ehrlich: Fühlt er sich fest und wahr an, oder möchtest du noch üben?", '' ),
		);
	}
	if ( $wdh ) {
		$neu = $alt['neu'] ?? ''; $task = $alt['task'] ?? '';
		return array(
			array( 's0', 'Ankommen', "Wir kommen auf „{$T}“ zurück. Nimm drei langsame Atemzüge. Wie geht es dir gerade, 1 (sehr schlecht) bis 10 (sehr gut), und was ist heute da?", '' ),
			array( 's1', 'Was hat sich bewegt?', "Letztes Mal hast du dir diesen Satz vorgenommen: " . ( $neu ? "„{$neu}“" : '(kein Satz gespeichert)' ) . ( $task ? "\nDeine Aufgabe war: {$task}" : '' ) . "\n\nHast du es versucht? Was hat sich seitdem verändert, und wann kam das Thema wieder?", 'sit' ),
			array( 's2', 'Eine neue Situation', "Beschreibe eine Situation seit der letzten Sitzung, in der das Thema da war. Was ist passiert, was hast du gefühlt, und wie hast du reagiert?", 'gef' ),
			array( 's3', 'Der alte Satz', "Wie stark ist der alte Satz noch? Was ist anders als früher, und was zieht noch an dir?", 'gedanke' ),
			array( 'l1', 'Das Gefühl im Körper auflösen', "Jetzt lösen wir das Gefühl auf, nicht nur den Gedanken. Nimm dir einen Moment, setz dich bequem hin, Füße am Boden.\n\nGeh zurück zu der Situation von vorhin und spür: Wo sitzt das Gefühl in deinem Körper (Brust, Bauch, Hals, Kopf …)? Wie groß ist es, wie fühlt es sich an (eng, schwer, heiß, kalt, dumpf) und hat es eine Farbe oder Form? Wie stark ist es gerade, 0 bis 10?\n\nSchreib mir, was du wahrnimmst. Danach atmen wir gemeinsam hinein.", '' ),
		array( 'l3', 'Zurückgeben, vergeben, loslassen', "Jetzt lassen wir wirklich los. Viele alte Sätze gehören gar nicht uns: Wir haben sie von anderen übernommen. Wem gehört dieser Satz ursprünglich (Mutter, Vater, Schule, Gesellschaft …)? Und was würdest du dieser Person gern sagen, was nie gesagt wurde?\n\nSchreib es mir. Wenn du magst, schreibst du einen Brief an sie, den du nie abschickst, und wir machen daraus ein kleines Loslass-Ritual.", '' ),
		array( 'l5', 'Alte Schwüre, Gewinne und Bänder lösen', "Manchmal hält etwas das Alte fest, ohne dass wir es merken. Drei Fragen dazu, beantworte so viele, wie sich stimmig anfühlen:\n\n1. Welchen Schwur oder welche Entscheidung hast du damals getroffen? Zum Beispiel: Nie wieder vertraue ich jemandem. Ich zeige mich nicht mehr. Ich mache es allen recht.\n2. Was bringt dir das Alte, auch wenn es wehtut? Zum Beispiel Schutz, Zugehörigkeit, Sicherheit, Kontrolle, Loyalität zu jemandem.\n3. Mit wem oder was bist du noch fest verbunden, obwohl es dir nicht guttut (eine Person, eine Rolle, ein Familienmuster)?\n\nSchreib mir, was auftaucht.", '' ),
		array( 'l4', 'Der Test: Ist es wirklich weg?', "Jetzt prüfen wir ehrlich. Sag den alten Satz laut oder in Gedanken. Wie stark zieht er noch an dir, 0 (gar nicht mehr) bis 10 (wie am Anfang)? Und das Gefühl im Körper, 0 bis 10?\n\nWenn da noch etwas ist, ist das völlig in Ordnung. Dann bleiben wir hier und probieren etwas anderes, bis es sich wirklich löst.", '' ),
		array( 's4', 'Neu verankern', "Welcher Satz fühlt sich jetzt stimmig an? Er muss nicht perfekt sein.", 'neu' ),
			array( 's5', 'Kleine Übung', "Welche kleine Übung oder Handlung machst du bis zur nächsten Sitzung, die zu diesem Satz passt? Es darf etwas ganz Kleines sein. Wenn du magst, schlage ich dir etwas vor.", 'tun' ),
			array( 's6', 'Abschluss', "Wie geht es dir jetzt, 1 bis 10? Fühlt sich das Thema nun gelöst an, oder braucht es noch eine Runde?", '' ),
		);
	}
	if ( function_exists( 'mxab_aspekt_schritte' ) && ( $as = mxab_aspekt_schritte( $s ) ) ) { return $as; }
	$aufg = ! empty( $alt['vor'] ) ? '' : '';
	return array(
		array( 's0', 'Ankommen', "Nimm drei langsame Atemzüge, lang ausatmen. Wie geht es dir gerade, 1 (sehr schlecht) bis 10 (sehr gut)? Und was ist heute da?", '' ),
		array( 's1', 'Worum es geht', "Heute geht es um: {$T}.\n\n" . ( ! empty( $s['erkl'] ) ? $s['erkl'] . "\n\n" : '' ) . ( $s['impuls'] ?? '' ) . "\n\nErkennst du dich darin wieder? Wie zeigt sich das bei dir?", 'sit' ),
		array( 's2', 'Die Situation und das Gefühl', "Denk an eine konkrete Situation aus letzter Zeit, in der das da war. Was ist passiert, und was hast du dabei gefühlt, im Körper oder im Bauch? Wenn du nichts spürst: Was bist du in dem Moment ausgewichen?", 'gef' ),
		array( 's3', 'Der Satz dahinter', "Welcher Satz über dich steckt dahinter? Zum Beispiel: Ich bin nicht gut genug. Schreib ihn so, wie er in dir klingt. Wenn du ihn nicht findest, frag dich: Und was würde das über mich bedeuten?", 'gedanke' ),
		array( 's4', 'Woher es kommt', "Woher kennst du diesen Satz? Wann hast du dich zum ersten Mal so gefühlt, und wer hat das gesagt oder vorgelebt? Und was wollte dieser Teil von dir damals schützen?", 'herkunft' ),
		array( 'asp', 'Welcher Aspekt spricht?', "Jeder alte Satz wird von einem Aspekt gesprochen, einer Rolle in dir, die dich früher geschützt hat (zum Beispiel der Ängstliche, die Kontrollierende, der Wütende, die Brave, der Tollpatsch).\n\nDenk an die Situation von eben: Welche Rolle war da am Steuer? Was bringt dir dieser Aspekt in dem Moment, wie stehst du durch ihn da? Und wovor schützt er dich? Schreib, was dir einfällt, es muss nicht perfekt sein.", 'schutz' ),
		array( 's5', 'Ist das wahr?', "Jetzt prüfen wir den Satz. Ist er wirklich wahr? Wie reagierst du, wenn du ihn glaubst? Und welche echten Belege gibt es dagegen?", 'wahr' ),
		array( 'l1', 'Das Gefühl im Körper auflösen', "Jetzt lösen wir das Gefühl auf, nicht nur den Gedanken. Nimm dir einen Moment, setz dich bequem hin, Füße am Boden.\n\nGeh zurück zu der Situation von vorhin und spür: Wo sitzt das Gefühl in deinem Körper (Brust, Bauch, Hals, Kopf …)? Wie groß ist es, wie fühlt es sich an (eng, schwer, heiß, kalt, dumpf) und hat es eine Farbe oder Form? Wie stark ist es gerade, 0 bis 10?\n\nSchreib mir, was du wahrnimmst. Danach atmen wir gemeinsam hinein.", '' ),
		array( 'l2', 'Der Teil in dir, der es erlebt hat', "Jetzt gehen wir zu dem Teil in dir, der dieses Gefühl zuerst oder am stärksten erlebt hat. Das muss nicht die Kindheit sein: Es kann eine Beziehung sein, eine Trennung, ein Job, ein Verlust, eine Zeit voller Druck. Manchmal fühlt es sich auch gar nicht nach deinem eigenen an, sondern wie etwas aus der Familie oder von weiter her.\n\nSchließ die Augen, wenn du magst, und frag dich: Wann war es am stärksten? Wie alt bist du in dem Bild, wo bist du, wer ist da, was passiert? Schreib mir, was auftaucht.\n\nDann schauen wir, was dieser Teil von dir damals gebraucht hätte, und du sagst es ihm.", '' ),
		array( 'l3', 'Zurückgeben, vergeben, loslassen', "Jetzt lassen wir wirklich los. Viele alte Sätze gehören gar nicht uns: Wir haben sie von anderen übernommen. Wem gehört dieser Satz ursprünglich (Mutter, Vater, Schule, Gesellschaft …)? Und was würdest du dieser Person gern sagen, was nie gesagt wurde?\n\nSchreib es mir. Wenn du magst, schreibst du einen Brief an sie, den du nie abschickst, und wir machen daraus ein kleines Loslass-Ritual.", '' ),
		array( 'l5', 'Alte Schwüre, Gewinne und Bänder lösen', "Manchmal hält etwas das Alte fest, ohne dass wir es merken. Drei Fragen dazu, beantworte so viele, wie sich stimmig anfühlen:\n\n1. Welchen Schwur oder welche Entscheidung hast du damals getroffen? Zum Beispiel: Nie wieder vertraue ich jemandem. Ich zeige mich nicht mehr. Ich mache es allen recht.\n2. Was bringt dir das Alte, auch wenn es wehtut? Zum Beispiel Schutz, Zugehörigkeit, Sicherheit, Kontrolle, Loyalität zu jemandem.\n3. Mit wem oder was bist du noch fest verbunden, obwohl es dir nicht guttut (eine Person, eine Rolle, ein Familienmuster)?\n\nSchreib mir, was auftaucht.", '' ),
		array( 'l4', 'Der Test: Ist es wirklich weg?', "Jetzt prüfen wir ehrlich. Sag den alten Satz laut oder in Gedanken. Wie stark zieht er noch an dir, 0 (gar nicht mehr) bis 10 (wie am Anfang)? Und das Gefühl im Körper, 0 bis 10?\n\nWenn da noch etwas ist, ist das völlig in Ordnung. Dann bleiben wir hier und probieren etwas anderes, bis es sich wirklich löst.", '' ),
		array( 's6', 'Neuer Satz und Aufgabe', "Schau jetzt von außen, wie der Beobachter, der alle deine Aspekte sieht, ohne einer zu sein: Welcher neue, ehrliche Satz fühlt sich stimmiger an? Er muss nicht perfekt sein.", 'neu' ),
		array( 's7', 'Kleine Übung bis zum nächsten Mal', "Welche kleine Übung oder Hausaufgabe nimmst du dir bis zur nächsten Sitzung vor, die zu diesem Satz passt? Es darf etwas ganz Kleines sein. Wenn du magst, schlage ich dir etwas vor.", 'tun' ),
		array( 's8', 'Abschluss', "Zum Abschluss: Wie geht es dir jetzt, 1 bis 10? Was nimmst du aus der Sitzung mit? Und sag mir ehrlich: Fühlt sich dieses Thema gelöst an, oder braucht es noch eine Runde?", '' ),
	);
}

// ---------------------------------------------------------------------------
// Zustand
// ---------------------------------------------------------------------------
function mxtf_prog() { $p = get_user_meta( get_current_user_id(), 'mxtf_prog', true ); $p = is_array( $p ) ? $p : array(); return $p + array( 'done' => array(), 'wdh' => array(), 'task' => array(), 'neu' => array(), 'lasttask' => '', 'park' => array() ); }
function mxtf_prog_save( $p ) { update_user_meta( get_current_user_id(), 'mxtf_prog', $p ); }
function mxtf_sess() { $s = get_user_meta( get_current_user_id(), 'mxtf_sess', true ); return is_array( $s ) ? $s : array(); }
function mxtf_sess_save( $s ) { update_user_meta( get_current_user_id(), 'mxtf_sess', $s ); }
function mxtf_naechste() {
	$p = mxtf_prog(); $alle = mxtf_sitzungen(); $jetzt = current_time( 'timestamp' );
	foreach ( $alle as $id => $s ) { if ( isset( $p['wdh'][ $id ] ) && (int) $p['wdh'][ $id ] <= $jetzt ) { return array( $s, true ); } }
	foreach ( $alle as $id => $s ) { if ( isset( $p['np'][ $id ] ) && (int) $p['np'][ $id ] <= $jetzt ) { return array( $s, true ); } } // Nachprüfung gelöster Themen
	foreach ( $alle as $id => $s ) { if ( ! isset( $p['done'][ $id ] ) && empty( $s['optional'] ) && ! ( function_exists( 'mxfx_ist_geparkt' ) && mxfx_ist_geparkt( $p, $id ) ) ) { return array( $s, false ); } }
	foreach ( $alle as $id => $s ) { if ( ! isset( $p['done'][ $id ] ) ) { return array( $s, false ); } }
	return null;
}
function mxtf_url_sitzung( $id ) { return mxtf_url( array( 'v' => 'sitzung', 'sz' => $id ) ); }

// ---------------------------------------------------------------------------
// Startseite "Mein Weg"
// ---------------------------------------------------------------------------
function mxtf_weg_start( $wdh_zeile = true, $kompakt = false ) {
	$alle = mxtf_sitzungen(); $p = mxtf_prog(); $n = count( $alle ); $fertig = 0;
	foreach ( $alle as $id => $s ) { if ( isset( $p['done'][ $id ] ) && ! isset( $p['wdh'][ $id ] ) ) { $fertig++; } }
	$nx = mxtf_naechste(); $sess = mxtf_sess();
	$h = '<div class="mxk-card"><h3>Mein Weg</h3><div style="height:10px;border-radius:99px;background:#e6e0fa;overflow:hidden;margin:6px 0 4px"><div style="height:100%;width:' . ( $n ? round( 100 * $fertig / $n ) : 0 ) . '%;background:linear-gradient(90deg,#5b34d1,#8a63ff)"></div></div><p class="mxk-small">' . (int) $fertig . ' von ' . (int) $n . ' Sitzungen geschafft</p>';
	if ( $nx ) {
		list( $s, $wdh ) = $nx; $laeuft = isset( $sess[ $s['id'] ] );
		$h .= '<p class="mxk-small" style="margin:14px 0 2px">' . ( $wdh ? '🔁 Wiederholung' : 'Heute dran' ) . ' · ' . esc_html( $s['modul'] ) . ' · Sitzung ' . (int) $s['nr'] . ' von ' . (int) $n . '</p><h3 style="margin:0 0 8px">' . esc_html( $s['titel'] ) . '</h3><p><a class="mxk-btn" href="' . esc_url( mxtf_url_sitzung( $s['id'] ) ) . '">' . ( $laeuft ? 'Weitermachen' : 'Jetzt starten' ) . '</a></p>';
		if ( ! $kompakt ) { $h .= '<p class="mxk-small">Eine Sitzung dauert etwa 30 bis 45 Minuten. Empfohlen: drei bis vier pro Woche, mit Pausen dazwischen.</p>'; }
	} else { $h .= '<p>Du hast alle Sitzungen geschafft. Du kannst jede jederzeit wiederholen.</p>'; }
	$wd = array(); foreach ( $p['wdh'] as $id => $due ) { if ( (int) $due > current_time( 'timestamp' ) && isset( $alle[ $id ] ) ) { $wd[] = $alle[ $id ]['titel'] . ' (ab ' . wp_date( 'j.n.', (int) $due ) . ')'; } }
	if ( $wd && $wdh_zeile ) { $h .= '<p class="mxk-small">🔁 Kommt zur Wiederholung: ' . esc_html( implode( ', ', $wd ) ) . '</p>'; }
	$h .= '</div>';
	return $h . ( $kompakt ? '' : ( function_exists( 'mxfx_vorschlag_html' ) ? mxfx_vorschlag_html() : '' ) );
}
// Seit 1.673.0: Kurs-Start (frühere Seite "Alle Sitzungen der Reihe nach"); seit 1.674.0 kompakt: oben Mein Weg und Was passt heute nebeneinander, darunter vier kleine Karten
function mxtf_kurs_start() {
	$alle = mxtf_sitzungen(); $p = mxtf_prog(); $jetzt = current_time( 'timestamp' );
	$css = '<style>html body .mxks .mxk-card{margin:0!important;padding:14px 16px!important}html body .mxks .mxk-card h3{font-size:1.1rem!important;margin:0 0 6px!important}html body .mxks .mxks-r{display:grid;gap:12px;margin:0 0 12px;align-items:stretch}html body .mxks .mxks-1{grid-template-columns:repeat(auto-fit,minmax(300px,1fr))}html body .mxks .mxks-2{grid-template-columns:repeat(auto-fit,minmax(210px,1fr))}html body .mxks .mxks-3{grid-template-columns:repeat(auto-fit,minmax(260px,1fr))}html body .mxks .mxks-3 .mxk-card p{white-space:pre-line}html body .mxks .mxks-r p{margin:0 0 6px}html body .mxks .mxks-r .mxk-btn{padding:8px 16px}</style>';
	$o = '<div class="mxks-r mxks-1">' . mxtf_weg_start( false, true ) . ( function_exists( 'mxfx_vorschlag_html' ) ? mxfx_vorschlag_html() : '' ) . '</div>';
	$k = '';
	// Zuletzt geschafft
	$lzk = ''; $lz = ''; $lt = 0;
	foreach ( (array) $p['done'] as $id => $d ) { if ( isset( $alle[ $id ] ) && (int) ( $d['ts'] ?? 0 ) > $lt ) { $lt = (int) $d['ts']; $lz = $id; } }
	if ( '' !== $lz ) {
		$d = $p['done'][ $lz ]; $vn = ( ! empty( $d['vor'] ) && ! empty( $d['nach'] ) ) ? '<p><b>Davor ' . (int) $d['vor'] . ' → danach ' . (int) $d['nach'] . '</b></p>' : '';
		$lzk = '<div class="mxk-card"><h3>✔ Zuletzt geschafft</h3><p><a href="' . esc_url( mxtf_url_sitzung( $lz ) ) . '"><b>' . esc_html( $alle[ $lz ]['titel'] ) . '</b></a><br><small>Sitzung ' . (int) $alle[ $lz ]['nr'] . ' · ' . esc_html( wp_date( 'j.n.Y', $lt ) ) . '</small></p>' . $vn . '</div>';
	}
	// Zur Wiederholung (nur wenn etwas ansteht)
	$zl = '';
	foreach ( (array) $p['wdh'] as $id => $due ) {
		if ( ! isset( $alle[ $id ] ) ) { continue; }
		$zl .= '<a class="mxtf-t" href="' . esc_url( mxtf_url_sitzung( $id ) ) . '"><span>' . esc_html( $alle[ $id ]['titel'] ) . '</span><em>' . ( (int) $due <= $jetzt ? 'jetzt dran' : 'ab ' . esc_html( wp_date( 'j.n.', (int) $due ) ) ) . '</em></a>';
	}
	if ( '' !== $zl ) { $k .= '<div class="mxk-card"><h3>🔁 Zur Wiederholung</h3>' . $zl . '</div>'; }
	// Mein tragender Satz und Meine Stärken: vollständig, beide Karten gleich groß
	$ss = '';
	if ( function_exists( 'mxen_aktuell' ) ) {
		$kk = function ( $ic, $t, $key, $leer ) { $a = mxen_aktuell( $key ); $tx = $a ? trim( (string) $a['t'] ) : '';
			return '<div class="mxk-card"><h3>' . $ic . ' ' . esc_html( $t ) . '</h3><p>' . ( '' !== $tx ? esc_html( $tx ) : '<span class="mxk-small">' . esc_html( $leer ) . '</span>' ) . '</p><a class="mxk-small" href="' . esc_url( mxtf_url( array( 'v' => 'weg' ) ) ) . '">' . ( '' !== $tx ? 'Ansehen und ändern' : 'Jetzt festhalten' ) . '</a></div>'; };
		$r1 = function ( $c ) { return '<div class="mxks-r mxks-1">' . $c . '</div>'; }; $mr = esc_url( mxtf_url( array( 'v' => 'weg', 'wt' => 'saetze' ) ) );
		$ss = $r1( '<div class="mxk-card"><h3>🌟 Mein tragender Satz</h3>' . ( function_exists( 'mxen_satz_uebersicht' ) ? mxen_satz_uebersicht( false ) : '' ) . '<a class="mxk-small" href="' . $mr . '">Ansehen und ändern</a></div>' )
			. $r1( '<div class="mxk-card"><h3>⭐ Meine Stärken</h3>' . ( function_exists( 'mxen_staerken_uebersicht' ) ? mxen_staerken_uebersicht( false, 5 ) : '' ) . '<a class="mxk-small" href="' . esc_url( mxtf_url( array( 'v' => 'weg', 'wt' => 'staerken' ) ) ) . '">Top 5 wählen, alle Stärken und Almas Blick in Mein Raum</a></div>' );
	}
	return $css . '<div class="mxks">' . $o . ( '' !== $k ? '<div class="mxks-r">' . $k . '</div>' : '' ) . $ss . ( '' !== $lzk ? '<div class="mxks-r">' . $lzk . '</div>' : '' ) . ( function_exists( 'mxlp_liste_html' ) ? mxlp_liste_html( 'wandel' ) : '' ) . '</div>';
}
function mxtf_position( $id ) {
	$p = mxtf_prog(); $gesamt = count( mxtf_sitzungen() ); $r = null; $fg = 0;
	foreach ( mxtf_programm() as $m ) {
		$n = count( $m['sitzungen'] ); $fm = 0; $idx = 0; $k = 0;
		foreach ( $m['sitzungen'] as $x ) { $k++; if ( isset( $p['done'][ $x['id'] ] ) && ! isset( $p['wdh'][ $x['id'] ] ) ) { $fm++; $fg++; } if ( $x['id'] === $id ) { $idx = $k; } }
		if ( $idx ) { $r = array( 'modul' => $m['titel'], 'idx' => $idx, 'n' => $n, 'fm' => $fm ); }
	}
	if ( $r ) { $r['gesamt'] = $gesamt; $r['fg'] = $fg; }
	return $r;
}
function mxtf_balken( $pr ) { return '<div style="height:8px;border-radius:99px;background:#e6e0fa;overflow:hidden;margin:4px 0 8px"><div style="height:100%;width:' . (int) max( 0, min( 100, $pr ) ) . '%;background:linear-gradient(90deg,#8a63ff,#5b34d1)"></div></div>'; }
// Eine Karte: Oberthema und Unterthema als Titel, darunter drei Zahlenkacheln (Schritt, Unterthema, Programm), jede mit eigenem Balken
function mxtf_orientierung( $s, $wdh, $ak = 0, $nn = 0 ) {
	$q = mxtf_position( $s['id'] ); if ( ! $q ) { return '<h3 style="margin:0">' . esc_html( $s['titel'] ) . '</h3>'; }
	$h = '<div class="mxtf-ok"><span class="mxtf-av mxtf-alma" aria-hidden="true">🦋</span><span><b>' . esc_html( mxtf_name() ) . '</b> · ' . esc_html( $q['modul'] ) . '</span></div><h3 class="mxtf-ut">' . esc_html( $s['titel'] ) . ( $wdh ? ' <small style="font-size:.6em;font-weight:600;color:#5a567a">· Wiederholung</small>' : '' ) . '</h3>';
	$k = array();
	if ( $nn > 0 ) { $k[] = array( 'Schritt', ( $ak + 1 ) . ' von ' . (int) $nn, 100 * ( $ak + 1 ) / max( 1, $nn ), 'in diesem Unterthema', '#efeaff', '#5b34d1' ); }
	if ( 'ankommen' !== $s['id'] ) { $k[] = array( 'Unterthema', (int) $q['idx'] . ' von ' . (int) $q['n'], 100 * $q['fm'] / max( 1, $q['n'] ), 'in diesem Oberthema', '#fff0e0', '#e08a2e' ); }
	$k[] = array( 'Programm', (int) $s['nr'] . ' von ' . (int) $q['gesamt'], 100 * $q['fg'] / max( 1, $q['gesamt'] ), (int) $q['fg'] . ' geschafft', '#e0f3f3', '#1f9a9a' );
	$h .= '<div class="mxtf-zk" style="grid-template-columns:repeat(' . count( $k ) . ',1fr)">';
	foreach ( $k as $x ) { $h .= '<div class="mxtf-z" title="' . esc_attr( $x[3] ) . '" style="background:' . $x[4] . '"><small>' . esc_html( $x[0] ) . '</small><b>' . esc_html( $x[1] ) . '</b><i><u style="width:' . (int) max( 3, min( 100, round( $x[2] ) ) ) . '%;background:' . $x[5] . '"></u></i></div>'; }
	return $h . '</div>';
}
function mxtf_weg_liste() {
	$p = mxtf_prog(); $sess = mxtf_sess(); $jetzt = current_time( 'timestamp' );
	$h = '<div class="mxk-card"><h3>Alle Sitzungen</h3><p class="mxk-small">✔ geschafft · 🔁 kommt zur Wiederholung · ▶ läuft. Du kannst jede Sitzung öffnen, auch außer der Reihe. Alma darf springen, wenn ein anderes Thema gerade lebendiger ist.</p></div>';
	foreach ( mxtf_programm() as $i => $m ) {
		$fm = 0; foreach ( $m['sitzungen'] as $x ) { if ( isset( $p['done'][ $x['id'] ] ) && ! isset( $p['wdh'][ $x['id'] ] ) ) { $fm++; } }
		$h .= '<details class="mxtf-b"' . ( 0 === $i || 1 === $i ? ' open' : '' ) . '><summary>' . esc_html( $m['titel'] ) . ' <small style="opacity:.7">· ' . $fm . ' von ' . count( $m['sitzungen'] ) . '</small></summary>';
		foreach ( $m['sitzungen'] as $s ) {
			$st = isset( $sess[ $s['id'] ] ) ? '▶' : ( isset( $p['wdh'][ $s['id'] ] ) ? '🔁' : ( isset( $p['done'][ $s['id'] ] ) ? '✔' : '○' ) );
			$vn = ( ! empty( $p['done'][ $s['id'] ]['vor'] ) && ! empty( $p['done'][ $s['id'] ]['nach'] ) ) ? ' <small style="opacity:.75;font-weight:600">· davor ' . (int) $p['done'][ $s['id'] ]['vor'] . ' → danach ' . (int) $p['done'][ $s['id'] ]['nach'] . '</small>' : '';
			$h .= '<a class="mxtf-t" href="' . esc_url( mxtf_url_sitzung( $s['id'] ) ) . '"><span>' . $st . ' ' . esc_html( $s['titel'] ) . $vn . '</span><em>' . (int) $s['nr'] . '</em></a>';
		}
		$h .= '</details>';
	}
	return $h;
}

// ---------------------------------------------------------------------------
// Sitzung
// ---------------------------------------------------------------------------
function mxtf_sitzung_init( $s, $wdh ) {
	$p = mxtf_prog(); $alt = array( 'neu' => $p['neu'][ $s['id'] ] ?? '', 'task' => $p['task'][ $s['id'] ] ?? '' ); $st = mxtf_schritte( $s, $wdh, $alt );
	$vor = '';
	$q = $st[0][2];
	if ( ! $wdh && 'ankommen' !== $s['id'] ) {
		// Aufgabe aus der letzten Sitzung ansprechen
		$last = (string) $p['lasttask']; if ( empty( $p['taskv'] ) ) { $last = ''; } // alte Eintraege waren keine echten Aufgaben
		if ( $last ) { $q = 'Deine Übung aus der letzten Sitzung war: ' . $last . "\nHast du sie gemacht? Wie ist es gelaufen?\n\n" . $q; }
	}
	$op = function_exists( 'mxwt_opener_text' ) ? mxwt_opener_text() : '';
	return array( 'wdh' => $wdh, 'step' => 0, 'n' => count( $st ), 'ans' => array(), 'vor' => 0, 'nach' => 0, 'ts' => time(), 'msgs' => array_merge( '' !== $op ? array( array( 'r' => 'q', 't' => $op ) ) : array(),
		array( array( 'r' => 's', 't' => 'Schritt 1 von ' . count( $st ) . ': ' . $st[0][1] ), array( 'r' => 'q', 't' => $q ) ) ) );
}
// Zerlegt den Chat einer Sitzung in Abschnitte, ein Abschnitt je Schritt (Trenner = Eintrag mit r = 's')
function mxtf_segmente( $msgs ) {
	$seg = array(); $pre = array(); $k = -1;
	foreach ( (array) $msgs as $m ) {
		if ( 's' === ( $m['r'] ?? '' ) ) { $k++; $seg[ $k ] = array( $m ); }
		elseif ( $k < 0 ) { $pre[] = $m; }
		else { $seg[ $k ][] = $m; }
	}
	if ( ! $seg ) { return array( $pre ); }
	if ( $pre ) { $seg[0] = array_merge( $pre, $seg[0] ); }
	return $seg;
}
function mxtf_msgs_html( $liste, $ohne_trenner = false ) {
	$h = '';
	foreach ( $liste as $m ) { if ( $ohne_trenner && 's' === ( $m['r'] ?? '' ) ) { continue; } $h .= mxtf_bubble( 'q' === $m['r'] ? 'a' : $m['r'], $m['t'] ) . ( ! empty( $m['sp'] ) && function_exists( 'mxfx_sprung_html' ) ? mxfx_sprung_html( $m['sp'] ) : '' ); }
	return $h;
}
// Alle Schritte der Sitzung als Kursliste: erledigt, aktuell, noch offen
function mxtf_schrittliste( $st, $ak, $zw ) {
	$h = '';
	foreach ( $st as $i => $x ) {
		$ok = $i < $ak || ( $i === $ak && $zw ); $on = $i === $ak && ! $zw;
		$h .= '<div class="mxtf-sl' . ( $ok ? ' ok' : ( $on ? ' on' : '' ) ) . '"><span>' . ( $ok ? '✔' : ( $on ? '▶' : '○' ) ) . '</span><b>' . ( $i + 1 ) . '</b><em>' . esc_html( $x[1] ) . '</em></div>';
	}
	return $h;
}
// Drei Kacheln in einer Zeile: Festgehalten, Nachlesen (je Schritt einzeln), Alle Schritte. Die Bereiche klappen darunter auf.
function mxtf_kacheln( $st, $z, $seg, $bis, $ak, $zw ) {
	$nn = count( $st ); $ende = $zw ? $ak + 1 : $ak; $fest = ''; $nf = 0;
	for ( $i = 0; $i < $ende && $i < $nn; $i++ ) {
		$a = trim( (string) ( $z['ans'][ $st[ $i ][0] ] ?? '' ) ); if ( '' === $a ) { continue; } $nf++;
		$fest .= '<div class="mxtf-bz"><small>Schritt ' . ( $i + 1 ) . ': ' . esc_html( $st[ $i ][1] ) . '</small><p>' . esc_html( $a ) . '</p></div>';
	}
	if ( '' === $fest ) { $fest = '<p class="mxk-small" style="margin:10px 0 0">Noch nichts festgehalten. Sobald du in einem Schritt etwas schreibst, steht es hier.</p>'; }
	$nl = '';
	for ( $i = 0; $i < $bis && $i < count( $seg ); $i++ ) {
		$nl .= '<details class="mxtf-b"><summary>✔ Schritt ' . ( $i + 1 ) . ( isset( $st[ $i ] ) ? ': ' . esc_html( $st[ $i ][1] ) : '' ) . '</summary><div style="padding:0 14px 14px"><div class="mxtf-chat" style="max-height:none">' . mxtf_msgs_html( $seg[ $i ], true ) . '</div></div></details>';
	}
	if ( '' === $nl ) { $nl = '<p class="mxk-small" style="margin:10px 0 0">Noch kein Schritt abgeschlossen. Danach kannst du hier jedes Gespräch einzeln nachlesen.</p>'; }
	return mxtf_leiste( array( array( 'f', '📝', 'Festgehalten', $nf ), array( 'n', '💬', 'Nachlesen', min( $bis, count( $seg ) ) ), array( 'a', '📋', 'Alle Schritte', $nn ) ), array( 'f' => $fest, 'n' => $nl, 'a' => mxtf_schrittliste( $st, $ak, $zw ) ) );
}
// Kachelleiste mit aufklappbaren Bereichen (gemeinsam für Alma und Luna): $k = array( array( Schlüssel, Symbol, Name, Zahl ), … ), $pan = Schlüssel => HTML
function mxtf_leiste( $k, $pan ) {
	$h = '<div class="mxtf-kg" id="mxtf-kg">';
	foreach ( $k as $x ) { $h .= '<div class="mxtf-k ' . $x[0] . '" role="button" tabindex="0" aria-expanded="false" data-p="' . $x[0] . '"><span class="ic">' . $x[1] . '</span><span>' . $x[2] . '</span><span class="ct">' . (int) $x[3] . '</span></div>'; }
	$h .= '</div>';
	foreach ( $pan as $key => $html ) { $h .= '<div class="mxtf-panel ' . esc_attr( $key ) . '" id="mxtf-p-' . esc_attr( $key ) . '">' . $html . '<div class="mxtf-zu" role="button" tabindex="0">▲ Zuklappen</div></div>'; }
	$h .= '<script>(function(){var R=document.getElementById("mxtf-kg");if(!R)return;var T=R.querySelectorAll(".mxtf-k");function tog(t){var o=t.classList.contains("on");T.forEach(function(x){x.classList.remove("on");x.setAttribute("aria-expanded","false")});document.querySelectorAll(".mxtf-panel").forEach(function(p){p.classList.remove("open")});if(!o){t.classList.add("on");t.setAttribute("aria-expanded","true");var p=document.getElementById("mxtf-p-"+t.getAttribute("data-p"));if(p)p.classList.add("open")}}T.forEach(function(t){t.addEventListener("click",function(){tog(t)});t.addEventListener("keydown",function(e){if(e.key==="Enter"||e.key===" "){e.preventDefault();tog(t)}})});document.querySelectorAll(".mxtf-zu").forEach(function(z){function c(){var on=R.querySelector(".mxtf-k.on");if(on)tog(on);R.scrollIntoView({behavior:"smooth",block:"center"})}z.addEventListener("click",c);z.addEventListener("keydown",function(e){if(e.key==="Enter"||e.key===" "){e.preventDefault();c()}})})})();</script>';
	return $h;
}
// Roter Faden: kurze Zusammenfassung dessen, worum es in dieser Sitzung bisher ging (aus dem Gespraech, in ihren Worten)
function mxtf_faden_inner( $s, $z ) {
	$f = is_array( $z['faden'] ?? null ) ? $z['faden'] : null; $pos = 'positiv' === ( $s['typ'] ?? '' );
	$lab = array( 'SITUATION' => 'Deine Situation', 'SATZ' => $pos ? 'Dein Satz' : 'Dein alter Satz', 'HERKUNFT' => 'Woher er kommt', 'ASPEKT' => 'Welcher Aspekt spricht', 'GEFUEHL' => 'Dein Gefühl im Körper', 'NEU' => 'Dein neuer Satz' );
	$h = '<b>🧵 Dein roter Faden</b><small>Thema: ' . esc_html( $s['titel'] ) . '</small>';
	if ( ! $f ) { return $h . '<p class="mxtf-fw">Wird aus deinem Gespräch zusammengestellt …</p>'; }
	foreach ( $lab as $k => $l ) {
		$v = trim( (string) ( $f[ $k ] ?? '' ) ); if ( '' === $v && 'NEU' === $k ) { continue; }
		$h .= '<div class="mxtf-fz"><span>' . esc_html( $l ) . '</span><p>' . ( '' !== $v ? esc_html( $v ) : '<i>noch offen</i>' ) . '</p></div>';
	}
	return $h;
}
function mxtf_faden_bauen( $s, $z ) {
	if ( ! function_exists( 'mxw_claude' ) ) { return false; }
	$tr = mxtf_transkript( $z['msgs'] ); if ( strlen( $tr ) < 80 ) { return false; }
	$pos = 'positiv' === ( $s['typ'] ?? '' );
	$sys = "Du fasst für {{NAME}} den roten Faden einer Sitzung zusammen, damit sie nach einer Pause sofort weiß, worum es geht. Thema der Sitzung: " . $s['titel'] . ". Antworte NUR mit diesen Zeilen, jede beginnt genau so:\n"
		. "SITUATION: <die konkrete Situation, die sie beschrieben hat, in einem Satz>\n"
		. "SATZ: <" . ( $pos ? "der tragende Satz, um den es heute geht" : "der alte, belastende Satz über sich selbst, um den es geht" ) . ", möglichst wörtlich in ihren Worten in Anführungszeichen>\n"
		. "HERKUNFT: <woher sie ihn kennt, wer ihn gesagt oder vorgelebt hat>\n"
		. "ASPEKT: <welcher Aspekt (welche Rolle) den Satz spricht, sein Vorteil und die Angst dahinter, falls schon besprochen>\n"
		. "GEFUEHL: <wo und wie sie das Gefühl im Körper spürt>\n"
		. "NEU: <ihr neuer, stimmigerer Satz, falls sie schon einen gefunden hat>\n"
		. "Regeln: Nutze nur, was im Gespräch wirklich gesagt wurde, und erfinde nichts. Wurde etwas noch nicht gesagt oder ist es noch unklar, lass die ganze Zeile weg. Pro Zeile höchstens 25 Wörter, Du-Form, kein weiterer Text, keine Einleitung.";
	$r = mxw_claude( $sys, array( array( 'role' => 'user', 'content' => "Gespräch bisher:\n" . $tr ) ), 600, 'wandel' );
	if ( empty( $r[0] ) ) { return false; }
	$o = array(); if ( preg_match_all( '/^\s*(SITUATION|SATZ|HERKUNFT|ASPEKT|GEFUEHL|NEU):\s*(.+)$/mu', (string) $r[1], $m, PREG_SET_ORDER ) ) { foreach ( $m as $x ) { $o[ $x[1] ] = mb_substr( trim( $x[2] ), 0, 300 ); } }
	return $o ? $o : false;
}
function mxtf_sitzung_css() {
	return '<style>.mxtf-fertig{padding:0!important;overflow:hidden;color:#14112b}.mxtf-fh{background:linear-gradient(135deg,#1f8a5b,#35b37e);color:#fff;font-weight:800;font-size:1.05rem;padding:14px 18px}.mxtf-fb{padding:16px 18px 4px}.mxtf-fb h3{margin:0 0 8px}.mxtf-fb p{margin:0 0 6px}.mxtf-fa{margin:12px 18px;padding:12px 14px;border-radius:14px;background:#efeaff;color:#14112b}.mxtf-fa small,.mxtf-fn small{display:block;font-weight:700;opacity:.75;margin-bottom:4px}.mxtf-fa p{margin:0;white-space:pre-wrap}.mxtf-fn{margin:12px 18px;padding:12px 14px;border-radius:14px;background:#120c2e;color:#fff}.mxtf-fn b{font-size:1.02rem}.mxtf-fk{padding:6px 18px 18px}.mxtf-sl{display:flex;gap:8px;align-items:baseline;padding:8px 6px;border-top:1px solid #e6e0fa;color:#5a567a}.mxtf-sl span{width:18px;flex:none}.mxtf-sl b{color:#5b34d1;min-width:22px;flex:none}.mxtf-sl em{font-style:normal}.mxtf-sl.ok{color:#14112b}.mxtf-sl.on{color:#14112b;font-weight:700;background:#efeaff;border-radius:8px}.mxtf-wk{margin:0 0 10px;padding:12px 14px;border-radius:14px;background:#fff6dc;color:#14112b;border:1px solid #f0dca0}.mxtf-bz{padding:8px 0;border-top:1px solid #e6e0fa}.mxtf-bz small{display:block;font-weight:700;color:#5b34d1}.mxtf-bz p{margin:2px 0 0;white-space:pre-wrap;color:#14112b}.mxtf-kg{display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin:10px 0}.mxtf-k{display:flex;flex-direction:column;align-items:center;justify-content:center;gap:2px;padding:12px 6px;min-height:84px;border:2px solid transparent;border-radius:16px;color:#14112b;font-weight:700;font-size:.88rem;line-height:1.2;text-align:center;cursor:pointer;user-select:none}.mxtf-k .ic{font-size:1.4rem}.mxtf-k .ct{font-weight:600;font-size:.8rem;opacity:.7}.mxtf-k.f{background:#efeaff}.mxtf-k.n{background:#e3effe}.mxtf-k.a{background:#e1f5ea}.mxtf-k.on{border-color:#5b34d1;box-shadow:0 4px 14px rgba(91,52,209,.25)}.mxtf-panel{display:none;margin:0 0 10px;padding:8px 14px 14px;border-radius:16px;color:#14112b}.mxtf-panel.open{display:block}.mxtf-panel.f{background:#f6f3ff;border:1px solid #d9d2f5}.mxtf-panel.n{background:#f2f7ff;border:1px solid #c9dcf7}.mxtf-panel.a{background:#f1faf5;border:1px solid #bfe6d0}.mxtf-panel .mxtf-b{margin:8px 0;background:#fff}.mxtf-faden{margin:0 0 12px;padding:12px 14px;border-radius:14px;background:#fff6dc;border:1px solid #f0dca0;color:#14112b}.mxtf-faden>b{display:block}.mxtf-faden>small{display:block;color:#6b5a1f;margin-bottom:6px}.mxtf-fz{padding:6px 0;border-top:1px solid #f0dca0}.mxtf-fz span{display:block;font-size:.8rem;font-weight:700;color:#8a6a10}.mxtf-fz p{margin:1px 0 0;white-space:pre-wrap}.mxtf-fz i{opacity:.65}.mxtf-fw{margin:4px 0 0;opacity:.75}.mxtf-ok{display:flex;align-items:center;gap:8px;margin:0 0 4px;font-size:.88rem;color:#5b34d1}.mxtf-ok b{color:#14112b}.mxtf-ok .mxtf-av{width:24px;height:24px;font-size:13px}.mxtf-ut{margin:0 0 8px;font-size:1.2rem;line-height:1.25;color:#14112b}.mxtf-zk{display:grid;gap:8px}.mxtf-z{padding:6px 9px 8px;border-radius:14px;color:#14112b;min-width:0}.mxtf-z small{display:block;font-weight:700;font-size:.72rem;opacity:.75;line-height:1.2}.mxtf-z b{display:block;font-size:.98rem;margin:0 0 4px;white-space:nowrap}.mxtf-z i{display:block;height:4px;border-radius:99px;background:rgba(20,17,43,.1);overflow:hidden}.mxtf-z i u{display:block;height:100%;border-radius:99px;text-decoration:none}.mxtf-z span{display:block;font-size:.76rem;opacity:.75;margin-top:5px;line-height:1.25}.mxtf-zu{margin-top:12px;padding:11px;text-align:center;font-weight:700;color:#5b34d1;border-top:1px solid rgba(91,52,209,.2);cursor:pointer;user-select:none}#mxtf-chat{padding:2px;gap:12px}#mxtf-chat .mxtf-row{width:100%;box-sizing:border-box}#mxtf-chat .mxtf-row.a{display:grid;grid-template-columns:auto minmax(0,1fr);grid-template-rows:auto auto;column-gap:10px;row-gap:6px;align-items:center}#mxtf-chat .mxtf-row.a .mxtf-av{grid-column:1;grid-row:1;width:36px;height:36px;margin:0}#mxtf-chat .mxtf-row.a .mxtf-m{grid-column:1/-1;grid-row:2;max-width:100%!important;width:100%;box-sizing:border-box}#mxtf-chat .mxtf-row.a .mxmd-b{grid-column:2;grid-row:1;justify-self:end;margin:0}#mxtf-chat .mxtf-row.u .mxtf-m{max-width:92%!important}.mxtf-chat{overscroll-behavior:contain;-webkit-overflow-scrolling:touch}</style>';
}
function mxtf_sitzung_html( $id ) {
	$alle = mxtf_sitzungen(); if ( ! isset( $alle[ $id ] ) ) { return '<div class="mxk-card"><p>Diese Sitzung gibt es nicht.</p></div>'; }
	$s = $alle[ $id ]; $p = mxtf_prog();
	$zur = mxco_zurueck( mxtf_url() );
	if ( 'link' === $s['typ'] ) {
		$fertig = isset( $p['done'][ $id ] );
		return $zur . '<div class="mxk-card"><p class="mxk-small">' . esc_html( $s['modul'] ) . ' · Sitzung ' . (int) $s['nr'] . '</p><h3>' . esc_html( $s['titel'] ) . '</h3><p>' . esc_html( $s['text'] ) . '</p><p><a class="mxk-btn" href="' . esc_url( mxtf_url( array( 't' => $s['ziel'] ) ) ) . '">Jetzt öffnen</a> ' . mxtf_form( 'mxtf_s_link', array( 's' => $id ), $fertig ? '✔ Erledigt, weiter' : 'Erledigt, weiter', 'mxk-btn mxk-btn2' ) . '</p></div>';
	}
	$all = mxtf_sess(); $wdh = isset( $p['wdh'][ $id ] ) && (int) $p['wdh'][ $id ] <= current_time( 'timestamp' ) || ( isset( $p['done'][ $id ] ) && isset( $p['wdh'][ $id ] ) ) || ( isset( $p['np'][ $id ] ) && (int) $p['np'][ $id ] <= current_time( 'timestamp' ) );
	// Noch nicht begonnene Sitzung mit veraltetem Ablauf (andere Schrittzahl): neu aufsetzen
	if ( isset( $all[ $id ] ) && 0 === (int) ( $all[ $id ]['step'] ?? 0 ) && (int) ( $all[ $id ]['n'] ?? 0 ) !== count( mxtf_schritte( $s, $wdh, array() ) ) && ! array_filter( (array) ( $all[ $id ]['msgs'] ?? array() ), function ( $m ) { return 'u' === ( $m['r'] ?? '' ); } ) ) { unset( $all[ $id ] ); }
	if ( ! isset( $all[ $id ] ) ) { $all[ $id ] = mxtf_sitzung_init( $s, $wdh ); mxtf_sess_save( $all ); }
	$z = $all[ $id ];
	// Rückblick seit der letzten Sitzung: einmal, beim bewussten Beginn der Sitzung
	if ( function_exists( 'mxsr_sitzung' ) && isset( $_GET['los'] ) && empty( $z['gest'] ) && empty( $z['rb'] ) && ! array_filter( (array) $z['msgs'], function ( $m ) { return 'u' === ( $m['r'] ?? '' ); } ) ) { $z = mxsr_sitzung( $z, $s['titel'] ); $all[ $id ] = $z; mxtf_sess_save( $all ); }
	// Wiedereinstieg: Wird eine laufende Sitzung nach mindestens 20 Stunden wieder geöffnet, gibt es einmal pro Tag einen kurzen Rückblick auf das Neue seit dem letzten Mal
	if ( function_exists( 'mxsr_erzeugen' ) && function_exists( 'mxsr_u_ts' ) && empty( $z['gest'] ) && ( $zu = mxsr_u_ts( $z['msgs'] ) ) && ( time() - $zu ) >= 20 * HOUR_IN_SECONDS && ( $z['rbd'] ?? '' ) !== current_time( 'Y-m-d' ) ) {
		$z['rbd'] = current_time( 'Y-m-d' ); $rt = mxsr_erzeugen( get_current_user_id(), 'alma', 'Wiedereinstieg in die Sitzung „' . $s['titel'] . '“ (die Frage der Sitzung folgt erst nach dem Gespräch über den Rückblick)' );
		if ( '' !== $rt ) {
			// Der Rückblick steht allein am Ende; die noch offene Schritt-Frage wird erst nach dem Gespräch darüber wieder gestellt
			$z['rbt'] = $rt; $neu = $z['msgs']; $last = end( $neu );
			if ( $last && 'q' === ( $last['r'] ?? '' ) && ! empty( $last['t'] ) ) { array_pop( $neu ); $z['rbq'] = (string) $last['t']; }
			$neu[] = array( 'r' => 'q', 't' => $rt, 'ts' => time() ); $z['msgs'] = $neu;
		}
		$all[ $id ] = $z; mxtf_sess_save( $all );
	}
	$st = mxtf_schritte( $s, $z['wdh'], array_merge( array( 'neu' => $p['neu'][ $id ] ?? '', 'task' => $p['task'][ $id ] ?? '' ), mxtf_satz_alt( $z ) ) );
	$nn = count( $st ); $ak = max( 0, min( (int) $z['step'], $nn - 1 ) );
	// Schrittzahl nachziehen, falls sich der Ablauf seit dem Start der Sitzung geaendert hat (sonst fehlt der Weiter-Knopf)
	if ( (int) $z['n'] !== $nn || (int) $z['step'] !== $ak ) { $z['n'] = $nn; $z['step'] = $ak; $all[ $id ] = $z; mxtf_sess_save( $all ); }
	$zw = ! empty( $z['zw'] ) && $ak < $nn - 1;
	$seg = mxtf_segmente( $z['msgs'] ); $ns = count( $seg ); $bis = $zw ? $ns : $ns - 1;
	$kach = mxtf_kacheln( $st, $z, $seg, $bis, $ak, $zw );
	$kopf = '<div class="mxk-card">' . mxtf_orientierung( $s, $z['wdh'], $ak, $nn ) . '</div>';
	$n = wp_create_nonce( 'mxtf_chat' ); $ajax = admin_url( 'admin-ajax.php' );
	$call = 'function call(a,x,cb){var f=new FormData();f.append("action",a);f.append("_ajax_nonce",N);f.append("s",ID);for(var k in x)f.append(k,x[k]);return fetch(U,{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()}).then(cb).catch(function(){busy=false;S.disabled=false;add("a","Keine Verbindung. Bitte noch einmal.")})}';
	$neu_laden = '(window.mxbNav||function(){location.assign(location.pathname+location.search)})()';
	$pause = '<button type="button" class="mxk-btn mxk-btn2" id="mxtf-pause" style="display:block;width:100%;max-width:520px;margin:8px auto;text-align:center" onclick="(window.mxbNav||function(u){location.href=u})(' . esc_attr( wp_json_encode( mxtf_url() ) ) . ')">⏸ Pause für den Moment</button>';

	// Klarer Beginn: Die Sitzung startet erst, wenn sie bewusst begonnen wird (laufende Sitzungen zählen als begonnen)
	$gest = ! empty( $z['gest'] ) || $ak > 0 || (bool) array_filter( (array) $z['msgs'], function ( $m ) { return 'u' === ( $m['r'] ?? '' ); } );
	if ( ! $gest && isset( $_GET['los'] ) ) { if ( function_exists( 'mxfx_entparken' ) ) { mxfx_entparken( $id ); } $gest = true; $z['gest'] = 1; $all[ $id ] = $z; mxtf_sess_save( $all ); }
	if ( ! $gest && isset( $p['done'][ $id ] ) && ! $wdh ) {
		// Schon abgeschlossen: kein neuer Beginn, sondern ein ruhiger Hinweis mit Angebot zum Wiederholen
		$dt = ! empty( $p['done'][ $id ]['ts'] ) ? ' am ' . wp_date( 'j.n.Y', (int) $p['done'][ $id ]['ts'] ) : '';
		return mxtf_sitzung_css() . $zur . mxtf_nachlesen_html( $id, $s )
			. '<div class="mxk-card mxtf-fertig"><div class="mxtf-fh" style="color:#fff!important;-webkit-text-fill-color:#fff!important">✔ Sitzung abgeschlossen</div>'
			. '<div class="mxtf-fb"><h3>' . esc_html( $s['titel'] ) . '</h3><p>Diese Sitzung hast du' . esc_html( $dt ) . ' abgeschlossen.' . ( ! empty( $p['done'][ $id ]['vor'] ) && ! empty( $p['done'][ $id ]['nach'] ) ? ' Wie es dir ging: davor ' . (int) $p['done'][ $id ]['vor'] . ', danach ' . (int) $p['done'][ $id ]['nach'] . '.' : '' ) . ' Dein Gespräch dazu ist gespeichert und steht oben zum Nachlesen. Möchtest du sie noch einmal machen, zum Beispiel um etwas zu vertiefen oder neu anzuschauen?</p></div>'
			. '<div class="mxtf-fk"><button type="button" class="mxk-btn" id="mxtf-los" style="display:block;width:100%;max-width:520px;margin:12px auto 8px;text-align:center">🔁 Noch einmal machen</button></div></div>'
			. '<script>document.getElementById("mxtf-los").addEventListener("click",function(){this.textContent="Starte …";if(window.mxbNav){mxbNav(null,"los=1")}else{location.href=location.pathname+location.search+(location.search?"&":"?")+"los=1"}})</script>';
	}
	if ( ! $gest ) {
		return mxtf_sitzung_css() . $zur . mxtf_nachlesen_html( $id, $s ) . $kopf
			. '<div class="mxk-card mxtf-fertig"><div class="mxtf-fh" style="background:linear-gradient(135deg,#5b34d1,#8a63ff);color:#fff!important;-webkit-text-fill-color:#fff!important">🔔 Beginn der Sitzung</div>'
			. '<div class="mxtf-fb"><h3>' . esc_html( $s['titel'] ) . ( $z['wdh'] ? ' · Wiederholung' : '' ) . '</h3><p>Das ist eine eigene Sitzung mit ' . (int) $nn . ' Schritten. Sie beginnt, wenn du unten auf den Knopf tippst, und endet, wenn du den letzten Schritt abgeschlossen hast. Mit „Pause“ kannst du jederzeit unterbrechen und später genau hier weitermachen.</p></div>'
			. '<div class="mxtf-fa" style="background:#f6f3ff"><small>Der Ablauf</small>' . mxtf_schrittliste( $st, -1, false ) . '</div>'
			. ( function_exists( 'mxav_html' ) ? '<div style="padding:0 14px">' . mxav_html( $id, $s ) . '</div>' : '' )
			. ( function_exists( 'mxfx_start_html' ) ? mxfx_start_html( $id ) : '' )
			. '<div class="mxtf-fk"><button type="button" class="mxk-btn" id="mxtf-los" style="display:block;width:100%;max-width:520px;margin:12px auto 8px;text-align:center">▶ Ja, Sitzung beginnen</button>' . $pause . ( function_exists( 'mxfx_start_knoepfe' ) ? mxfx_start_knoepfe( $id ) : '' ) . '</div></div>'
			. '<script>document.getElementById("mxtf-los").addEventListener("click",function(){this.textContent="Starte …";if(window.mxbNav){mxbNav(null,"los=1")}else{location.href=location.pathname+location.search+(location.search?"&":"?")+"los=1"}})</script>';
	}

	// Zwischenbildschirm: Schritt ist abgeschlossen, der naechste startet erst auf Knopfdruck
	if ( $zw ) {
		$x = $st[ $ak ]; $nx = $st[ $ak + 1 ]; $ans = trim( (string) ( $z['ans'][ $x[0] ] ?? '' ) );
		$h = mxtf_sitzung_css() . $zur . mxtf_nachlesen_html( $id, $s ) . $kopf . $kach
			. '<div class="mxk-card mxtf-fertig"><div class="mxtf-fh" style="color:#fff!important;-webkit-text-fill-color:#fff!important">✔ Schritt ' . ( $ak + 1 ) . ' von ' . (int) $nn . ' abgeschlossen</div>'
			. '<div class="mxtf-fb"><h3>' . esc_html( $x[1] ) . '</h3><p>Dieser Schritt ist beendet. Dein Gespräch dazu ist gespeichert und bleibt oben zum Nachlesen da.</p></div>'
			. ( '' !== $ans ? '<div class="mxtf-fa"><small>Das hast du in diesem Schritt festgehalten</small><p>' . esc_html( mb_strimwidth( $ans, 0, 600, ' …' ) ) . '</p></div>' : '' )
			. '<div class="mxtf-fn"><small>Als Nächstes</small><b>Schritt ' . ( $ak + 2 ) . ' von ' . (int) $nn . ': ' . esc_html( $nx[1] ) . '</b></div>'
			. '<div class="mxtf-fk"><button type="button" class="mxk-btn" id="mxtf-start" style="display:block;width:100%;max-width:520px;margin:12px auto 8px;text-align:center">Schritt ' . ( $ak + 2 ) . ' starten</button>' . $pause
			. '<p class="mxk-small" style="text-align:center;margin:6px 0 0"><a href="#" id="mxtf-zurueck">Noch etwas zu diesem Schritt schreiben</a></p></div></div>';
		$h .= '<script>(function(){var ID=' . wp_json_encode( $id ) . ',U=' . wp_json_encode( $ajax ) . ',N=' . wp_json_encode( $n ) . ',busy=false,S={},add=function(c,t){alert(t)};' . $call
			. 'document.getElementById("mxtf-start").addEventListener("click",function(){if(busy)return;busy=true;this.textContent="Starte …";var b=this;call("mxtf_s_start",{},function(j){if(j&&j.success){' . $neu_laden . '}else{busy=false;b.textContent="Schritt ' . ( $ak + 2 ) . ' starten";alert((j&&j.data)||"Fehler")}})});'
			. 'document.getElementById("mxtf-zurueck").addEventListener("click",function(e){e.preventDefault();if(busy)return;busy=true;call("mxtf_s_zurueck",{},function(j){if(j&&j.success){' . $neu_laden . '}else{busy=false}})});})();</script>';
		return $h;
	}

	// Normale Ansicht: nur der Chat des aktuellen Schritts, fruehere Schritte eingeklappt
	$letzte = 0; foreach ( array_reverse( (array) $z['msgs'] ) as $m ) { if ( ! empty( $m['ts'] ) ) { $letzte = (int) $m['ts']; break; } }
	$willk = ( $letzte && time() - $letzte > 20 * HOUR_IN_SECONDS && $ak > 0 ) ? '<div class="mxtf-wk">👋 <b>Willkommen zurück.</b> Du bist bei Schritt ' . ( $ak + 1 ) . ' von ' . (int) $nn . ': ' . esc_html( $st[ $ak ][1] ) . '. Zuletzt warst du am ' . esc_html( wp_date( 'j.n.', $letzte ) ) . ' hier. Unter „Festgehalten“ findest du, was du bisher aufgeschrieben hast.</div>' : '';
	$namen = array_map( function ( $x ) { return $x[1]; }, $st ); $letzt = $ak >= $nn - 1;
	$zeige_f = $ak >= 3 && 'ankommen' !== $s['id']; $braucht_f = $zeige_f && ( empty( $z['faden'] ) || ! empty( $z['fstale'] ) );
	$faden = $zeige_f ? '<div class="mxtf-faden" id="mxtf-faden">' . mxtf_faden_inner( $s, $z ) . '</div>' : '';
	$h = mxtf_sitzung_css() . $zur . mxtf_nachlesen_html( $id, $s ) . $kopf . $willk . $kach . ( function_exists( 'mxav_html' ) ? mxav_html( $id, $s ) : '' );
	$h .= '<div class="mxk-card"><div id="mxtf-sb" style="position:sticky;top:0;z-index:6;background:inherit;padding:8px 0 8px;margin:0 0 6px;border-bottom:1px solid rgba(128,128,128,.2)"><p id="mxtf-sbt" style="margin:0 0 5px;font-weight:700;font-size:1rem">Schritt ' . ( $ak + 1 ) . ' von ' . (int) $nn . ': ' . esc_html( $namen[ $ak ] ) . '</p>' . mxtf_balken( 100 * ( $ak + 1 ) / max( 1, $nn ) ) . '</div>' . $faden . '<div class="mxtf-chat" id="mxtf-chat">'
		. mxtf_msgs_html( $seg[ $ns - 1 ], true );
	$h .= '</div>' . ( function_exists( 'mxav_modus_html' ) ? mxav_modus_html( $id, (string) $st[ $ak ][0], $z ) : '' ) . '<div class="mxtf-in"><textarea id="mxtf-msg" placeholder="Schreib, was da ist …" maxlength="3000"></textarea><button type="button" class="mxk-btn" id="mxtf-send">Senden</button></div>'
		. '<p style="margin-top:12px">' . $pause . '<button type="button" class="mxk-btn mxk-btn2" id="mxtf-weiter" style="display:' . ( $letzt ? 'none' : 'block' ) . ';width:100%;max-width:520px;margin:8px auto;text-align:center">Schritt abschließen</button>'
		. '<span id="mxtf-ende" style="' . ( $letzt ? '' : 'display:none' ) . '"><span class="mxk-small">' . ( 'positiv' === $s['typ'] ? 'Fühlt sich der Satz fest und wahr an?' : ( 'lehre' === $s['typ'] ? 'Ist dir das klar geworden?' : ( 'pruef' === $s['typ'] ? 'Hast du deine Zahlen und Beweise festgehalten?' : 'Kann es jetzt da sein, ohne dich zu steuern?' ) ) ) . '</span> <button type="button" class="mxk-btn" data-g="ja">' . ( 'positiv' === $s['typ'] ? 'Ja, fest' : ( 'lehre' === $s['typ'] ? 'Ja, klar' : ( 'pruef' === $s['typ'] ? 'Abschließen' : 'Ja, es darf da sein' ) ) ) . '</button>' . ( 'pruef' === $s['typ'] ? '' : ' <button type="button" class="mxk-btn mxk-btn2" data-g="nein">' . ( 'positiv' === $s['typ'] ? 'Noch üben' : ( 'lehre' === $s['typ'] ? 'Noch einmal' : 'Noch eine Runde' ) ) . '</button>' ) . '</span></p><p class="mxk-small" style="margin-top:6px">Deine Sitzung bleibt gespeichert. Du kannst jederzeit genau hier weitermachen.</p><p class="mxk-small"><a href="#" id="mxtf-skip">Dazu habe ich kein Thema, abhaken</a></p></div>';
	$h .= function_exists( 'mxfx_park_zeile' ) ? mxfx_park_zeile( $id ) : '';
	$h .= '<script>(function(){var B=document.getElementById("mxtf-chat"),I=document.getElementById("mxtf-msg"),S=document.getElementById("mxtf-send"),W=document.getElementById("mxtf-weiter"),E=document.getElementById("mxtf-ende"),busy=false,ID=' . wp_json_encode( $id ) . ',U=' . wp_json_encode( $ajax ) . ',N=' . wp_json_encode( $n ) . ';'
		. 'function add(c,t){var r=document.createElement("div");r.className="mxtf-row "+c;if(c==="a"){var a=document.createElement("span");a.className="mxtf-av mxtf-alma";a.textContent="🦋";r.appendChild(a)}var d=document.createElement("div");d.className="mxtf-m "+c;d.textContent=t;r.appendChild(d);B.appendChild(r);B.scrollTop=B.scrollHeight;return d}'
		. 'function typ(){var d=add("a","");d.classList.add("typ");d.innerHTML="<i></i><i></i><i></i>";return d}'
		. $call
		. 'function send(){var q=I.value;if(busy||!q.trim())return;busy=true;S.disabled=true;add("u",q);I.value="";var w=typ();call("mxtf_s_senden",{msg:q},function(j){w.classList.remove("typ");w.textContent=j&&j.success?j.data.reply:("Das hat leider nicht geklappt: "+(j&&j.data?j.data:""));if(j&&j.success&&j.data.sprung){var sr=w.parentNode,sa=document.createElement("a");sa.className="mxk-btn";sa.href=j.data.sprung.url;sa.textContent="➜ "+j.data.sprung.titel+" jetzt öffnen";sa.style.margin="6px 0 10px 38px";sa.style.display="inline-block";sr.parentNode.insertBefore(sa,sr.nextSibling)}if(j&&j.success&&j.data.abhaken){var sk=document.getElementById("mxtf-skip");sk.style.fontWeight="700";sk.textContent="Ja, abhaken und zur nächsten Sitzung"}if(j&&j.success&&j.data.weiter){W.className="mxk-btn";E.querySelectorAll("button").forEach(function(b){b.className=b.getAttribute("data-g")==="ja"?"mxk-btn":"mxk-btn mxk-btn2"})}busy=false;S.disabled=false;B.scrollTop=B.scrollHeight})}'
		. 'S.addEventListener("click",send);I.addEventListener("keydown",function(e){if(e.key==="Enter"&&(e.metaKey||e.ctrlKey||(!e.shiftKey&&window.matchMedia("(hover:hover)").matches))){e.preventDefault();send()}});'
		. 'W.addEventListener("click",function(){if(busy)return;busy=true;W.textContent="Speichere …";call("mxtf_s_fertig",{},function(j){if(j&&j.success){' . $neu_laden . '}else{busy=false;W.textContent="Schritt abschließen";add("a",(j&&j.data)||"Fehler")}})});'
		. 'E.querySelectorAll("button").forEach(function(b){b.addEventListener("click",function(){if(busy)return;busy=true;E.querySelectorAll("button").forEach(function(x){x.disabled=true});b.textContent="Speichere …";call("mxtf_s_ende",{g:b.getAttribute("data-g")},function(j){if(j&&j.success){(window.mxbNav||function(u){location.href=u})(j.data)}else{busy=false;E.querySelectorAll("button").forEach(function(x){x.disabled=false});add("a",(j&&j.data)||"Fehler")}})})});document.getElementById("mxtf-skip").addEventListener("click",function(e){e.preventDefault();if(busy||!confirm("Dieses Thema abhaken? Es betrifft dich nicht?"))return;busy=true;call("mxtf_s_skip",{},function(j){if(j&&j.success){(window.mxbNav||function(u){location.href=u})(j.data)}else{busy=false}})});B.scrollTop=B.scrollHeight})();</script>';
	if ( $braucht_f ) {
		$h .= '<script>(function(){var F=document.getElementById("mxtf-faden");if(!F)return;var f=new FormData();f.append("action","mxtf_s_faden");f.append("_ajax_nonce",' . wp_json_encode( $n ) . ');f.append("s",' . wp_json_encode( $id ) . ');fetch(' . wp_json_encode( $ajax ) . ',{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){if(j&&j.success&&j.data.html){F.innerHTML=j.data.html}else{var w=F.querySelector(".mxtf-fw");if(w)w.textContent="Konnte gerade nicht zusammengestellt werden. Beim nächsten Öffnen versucht Alma es noch einmal."}}).catch(function(){})})();</script>';
	}
	return $h;
}

function mxtf_s_pruefen() { check_ajax_referer( 'mxtf_chat' ); if ( ! mxtf_ok() ) { wp_send_json_error( 'Kein Zugriff.' ); } $id = sanitize_key( $_POST['s'] ?? '' ); $alle = mxtf_sitzungen(); $all = mxtf_sess(); if ( ! isset( $alle[ $id ], $all[ $id ] ) ) { wp_send_json_error( 'Sitzung nicht gefunden.' ); } return array( $id, $alle[ $id ], $all ); }
function mxtf_zahl_aus( $t ) { return preg_match( '/\b(10|[1-9])\b/', $t, $m ) ? (int) $m[1] : 0; }

add_action( 'wp_ajax_mxtf_s_senden', function () {
	list( $id, $s, $all ) = mxtf_s_pruefen(); $z = $all[ $id ]; $p = mxtf_prog();
	$q = trim( sanitize_textarea_field( wp_unslash( $_POST['msg'] ?? '' ) ) ); if ( '' === $q ) { wp_send_json_error( 'Schreib bitte etwas.' ); }
	$q = mb_substr( $q, 0, 3000 );
	$lern = function_exists( 'mxat_lerne_erkennen' ) ? mxat_lerne_erkennen( $q ) : null; $qm = $lern ? mxat_lerne_auftrag( $lern ) : $q;
	$st = mxtf_schritte( $s, $z['wdh'], array_merge( array( 'neu' => $p['neu'][ $id ] ?? '', 'task' => $p['task'][ $id ] ?? '' ), mxtf_satz_alt( $z ) ) ); $i = min( $z['step'], count( $st ) - 1 ); $step = $st[ $i ];
	unset( $z['zw'] ); $z['msgs'][] = array( 'r' => 'u', 't' => $q, 'ts' => time() ); $key = $step[0]; if ( ! $lern ) { $z['ans'][ $key ] = trim( ( $z['ans'][ $key ] ?? '' ) . "\n" . $q ); } if ( ! $lern && 'pl' === $key ) { $pz = mxtf_zahl_aus( $q ); if ( $pz ) { $z['platz'][] = $pz; } }
	if ( ! $lern && ( 0 === $i || $i >= count( $st ) - 1 ) ) { $num = mxtf_zahl_aus( $q ); if ( $num ) { if ( 0 === $i && ! $z['vor'] ) { $z['vor'] = $num; } if ( $i >= count( $st ) - 1 ) { $z['nach'] = $num; } } }
	$msgs = function_exists( 'mxzt_msgs' ) ? mxzt_msgs( array_slice( $z['msgs'], 0, -1 ), 40 ) : array();
	if ( function_exists( 'mxzt_fmt' ) ) { $msgs[] = array( 'role' => 'user', 'content' => '[' . mxzt_fmt( time() ) . '] ' . $qm ); } else { $msgs[] = array( 'role' => 'user', 'content' => $qm ); }
	while ( $msgs && 'user' !== $msgs[0]['role'] ) { array_shift( $msgs ); }
	$zt = ( function_exists( 'mxzt_system' ) ? mxzt_system( array_slice( $z['msgs'], 0, -1 ) ) : '' ) . ( function_exists( 'mxwt_prompt' ) ? mxwt_prompt() : '' ); $st3 = mxtf_system_teile( $id, false ); $sys = "\n\n---\nSITZUNG: " . $s['titel'] . ( $z['wdh'] ? ' (Wiederholung)' : '' ) . ' im Modul ' . $s['modul'] . '. Sie hat ' . count( $st ) . ' Schritte und du führst {{NAME}} hindurch. Aktueller Schritt ' . ( $i + 1 ) . ' von ' . count( $st ) . ': ' . $step[1] . ". Die Frage, die sie gerade beantwortet, lautete: \"" . $step[2] . "\"\n"
		. 'Dein Auftrag in diesem Schritt: Reagiere ehrlich auf ihre Antwort. Stelle genau eine gezielte Nachfrage, prüfe, was nicht stimmt, widersprich mit Gründen, benenne echte Stärken mit Beleg, und hilf ihr, diesen Schritt wirklich zu Ende zu bringen (zum Beispiel einen Satz genau zu formulieren, die Herkunft zu finden, einen neuen ehrlichen Satz zu finden). ' . ( $s['fokus'] ?? '' ) . "\nWenn der Schritt für sie erledigt ist, setze in eine eigene letzte Zeile genau [WEITER] (nur dann, nicht zu früh; in der Regel erst nach mindestens einer Rückfrage). Wenn sie sagt, dass sie zu diesem Thema kein Problem hat, frage einmal kurz nach, ob das wirklich so ist, und wenn es für sie stimmt, bestätige es freundlich und setze in eine eigene Zeile [ABHAKEN]. Im Schritt 'Abschluss' fasse kurz zusammen, was sie erkannt hat, und nenne den neuen Satz und die Aufgabe. Wenn du [WEITER] setzt, sag in einem Satz, dass sie unten auf „Schritt abschließen“ tippen kann; im letzten Schritt sag, dass die Sitzung geschafft ist und sie unten abschließen kann.";
	if ( 'tun' === $step[3] ) { $sys .= "\nIn diesem Schritt legt ihr die kleine Übung bis zur nächsten Sitzung fest. Halte sie konkret und klein (ein bis zwei Sätze, in wenigen Minuten machbar). Sobald die Übung steht, schreibe sie am Ende deiner Antwort in einer eigenen Zeile, die genau so beginnt: ÜBUNG: und dann die Übung in einem klaren Satz. Wenn noch nicht klar ist, was sie machen will, lass die ÜBUNG-Zeile weg und hilf ihr weiter."; if ( 'q4' !== $step[0] ) { $sys .= "\nDIE ÜBUNG IST EIN WENN-DANN-SATZ: Forme sie mit ihr zu „Wenn …, dann …“ um, mit einem konkreten Auslöser (eine Situation, ein Körpersignal oder der Aspekt, der sich meldet, mit Namen) und einer kleinen Handlung, die in einer Minute geht. Die ÜBUNG-Zeile enthält genau diesen Satz."; } }
	if ( 'neu' === $step[3] && false !== mb_strpos( (string) $step[2], 'Beobachter' ) ) { $sys .= "\nDRITTE PERSON: Lass {{NAME}} den neuen Satz zuerst über sich in der dritten Person mit dem eigenen Vornamen sagen („{{NAME}} sieht, dass …“), weil das Abstand schafft, und danach in der Ich-Form. Ist sie gerade aufgewühlt, nutze die dritte Person als Abstandshebel."; }
	$sys .= mxtf_loes_hinweis( $step[0] ); if ( function_exists( 'mxav_prompt' ) ) { $sys .= mxav_prompt( $step, $z ); } if ( function_exists( 'mxsw_prompt' ) ) { $sys .= mxsw_prompt( $step, $s, $z ); }
	if ( $i >= count( $st ) - 1 && function_exists( 'mxen_abschluss_prompt' ) ) { $sys .= mxen_abschluss_prompt(); }
	$sys .= "\nSÄTZE IMMER IM WORTLAUT: {{NAME}} erinnert sich oft nicht mehr, welcher Satz gemeint ist, denn die letzte Sitzung kann Tage her sein. Nennst du ihren alten Satz, ihren Glaubenssatz oder ihren neuen Satz, zitiere ihn immer wörtlich in Anführungszeichen („…“) und sag in wenigen Worten, woher er kommt. Schreibe nie nur „der Satz“ oder „dein Satz“, ohne ihn auszuschreiben.";
	if ( function_exists( 'mxsr_sitzung_prompt' ) ) { $sys .= mxsr_sitzung_prompt( $z ); }
	$sj = mxtf_satz_alt( $z ); if ( '' !== $sj['satz'] ) { $sys .= "\nIHR ALTER SATZ in diesem Thema (aus dem roten Faden): „" . $sj['satz'] . "“"; } if ( '' !== $sj['neusatz'] ) { $sys .= "\nIHR NEUER SATZ (aus dem roten Faden): „" . $sj['neusatz'] . "“"; }
	$bisher = ''; for ( $k = 0; $k < $i; $k++ ) { $a = trim( (string) ( $z['ans'][ $st[ $k ][0] ] ?? '' ) ); if ( '' !== $a ) { $bisher .= ( $k + 1 ) . '. ' . $st[ $k ][1] . ': ' . mb_strimwidth( $a, 0, 700, ' …' ) . "\n"; } }
	if ( '' !== $bisher ) { $sys .= "\n\nWAS SIE IN DEN BISHERIGEN SCHRITTEN DIESER SITZUNG GESAGT HAT (ihre eigenen Worte aus früheren Schritten; nutze sie, widersprich ihnen nicht und frage nichts doppelt):\n" . $bisher; }
	$plan = array(); foreach ( $st as $k => $x ) { $plan[] = ( $k + 1 ) . '. ' . $x[1] . ( $k === $i ? '  <-- JETZT' : '' ); }
	$sys .= "\n\nDER GANZE PLAN DIESER SITZUNG (Schritte, durch die du sie führst):\n" . implode( "\n", $plan ) . "\nWICHTIGE REGELN: (1) Erkläre die Sitzung nie für beendet und sage nie „für heute sind wir durch“ oder Ähnliches, solange nicht der letzte Schritt (" . count( $st ) . ") dran ist. Es kommen noch Schritte, wenn der aktuelle nicht der letzte ist. (2) Fragt sie nach, was die Frage meint, erkläre die Frage in eigenen Worten mit einem kurzen Beispiel und behaupte nicht, sie habe sie schon beantwortet. (3) Wenn sie etwas, das zu diesem Schritt passt, früher in diesem Gespräch schon gesagt hat, zitiere es wörtlich („Du hattest gesagt: …“) und frage, ob sie es so übernehmen oder ändern möchte. Nur wenn sie das bestätigt oder ändert, ist der Schritt erledigt ([WEITER]). (4) Behaupte nie, etwas sei gesagt worden, wenn es nicht wörtlich im Gespräch steht. (5) Bitte sie nie, „später\" weiterzumachen, solange sie noch in der Sitzung ist: der Schritt wird über den Knopf „Schritt abschließen“ beendet, danach startet sie den nächsten Schritt selbst.";
	$sys .= "\nWEITER NUR OHNE FRAGE: Setze [WEITER] nie in einer Antwort, die mit einer Frage an {{NAME}} endet. Stellst du eine Frage, warte auf ihre Antwort und lass [WEITER] weg. [WEITER] steht nur, wenn der Schritt wirklich erledigt ist und keine Frage mehr offen ist.";
	$r = function_exists( 'mxw_claude' ) ? mxw_claude( array( array( $st3[0], $st3[1], $st3[2] . $sys ), $zt ), $msgs, 1600, 'wandel' ) : array( false, '' ); $weiter = false; $abhaken = false;
	if ( ! $r[0] ) { $reply = 'Ich bin gerade nicht erreichbar, aber deine Antwort ist gespeichert. Du kannst den Schritt abschließen.'; $weiter = true; }
	else { $reply = trim( $r[1] ); if ( false !== strpos( $reply, '[ABHAKEN]' ) ) { $abhaken = true; $reply = trim( str_replace( '[ABHAKEN]', '', $reply ) ); } if ( false !== strpos( $reply, '[WEITER]' ) ) { $weiter = true; $reply = trim( str_replace( '[WEITER]', '', $reply ) ); } }
	$sp = ( $r[0] && function_exists( 'mxfx_sprung_extrahieren' ) ) ? mxfx_sprung_extrahieren( $reply ) : null;
	if ( $r[0] && function_exists( 'mxwt_verarbeiten' ) ) { $GLOBALS['mxen_ctx'] = 'Sitzung „' . $s['titel'] . '“'; $reply = mxwt_verarbeiten( $reply ); unset( $GLOBALS['mxen_ctx'] ); }
	if ( 'tun' === $step[3] && preg_match( '/^\s*ÜBUNG:\s*(.+)$/mu', $reply, $um ) ) { $z['uebung'] = mb_substr( trim( $um[1] ), 0, 300 ); $reply = trim( preg_replace( '/^\s*ÜBUNG:\s*(.+)$/mu', 'Deine Übung bis zur nächsten Sitzung: ' . $z['uebung'], $reply, 1 ) ); }
	// Seit 1.760.8: stellt Alma am Ende noch eine Frage, ist der Schritt noch nicht erledigt (kein Widerspruch zwischen Frage und Abschluss-Hinweis)
	if ( $weiter && $r[0] ) { $zeilen = preg_split( '/\R/u', trim( $reply ) ); $letzte = trim( (string) end( $zeilen ) ); if ( '' !== $letzte && false !== mb_strpos( mb_substr( $letzte, -220 ), '?' ) ) { $weiter = false; } }
	// Seit 1.637.2: ist der Schritt erledigt, steht immer derselbe klare Hinweis unter Almas Antwort (nicht nur, wenn die KI daran denkt)
	if ( $weiter && ! $abhaken && false === mb_stripos( $reply, 'Schritt abschließen' ) ) { $reply .= "\n\n✔ Schritt abgeschlossen. " . ( $z['step'] + 1 >= count( $st ) ? 'Das war der letzte Schritt: Tippe unten auf „Schritt abschließen“, dann ist die Sitzung geschafft.' : 'Bitte tippe unten auf „Schritt abschließen“ und starte danach den nächsten Schritt.' ); }
	$z['msgs'][] = array( 'r' => 'a', 't' => $reply, 'ts' => time() ) + ( $sp ? array( 'sp' => $sp ) : array() ); $all[ $id ] = $z; mxtf_sess_save( $all );
	wp_send_json_success( array( 'reply' => $reply, 'weiter' => $weiter, 'abhaken' => $abhaken, 'sprung' => $sp ) );
} );
add_action( 'wp_ajax_mxtf_s_weiter', function () {
	list( $id, $s, $all ) = mxtf_s_pruefen(); $z = $all[ $id ]; $p = mxtf_prog();
	$st = mxtf_schritte( $s, $z['wdh'], array_merge( array( 'neu' => $p['neu'][ $id ] ?? '', 'task' => $p['task'][ $id ] ?? '' ), mxtf_satz_alt( $z ) ) );
	if ( $z['step'] >= count( $st ) - 1 ) { wp_send_json_error( 'Das war der letzte Schritt.' ); }
	unset( $z['zw'] ); $z['fstale'] = 1; $z['step']++; $x = $st[ $z['step'] ]; $titel = 'Schritt ' . ( $z['step'] + 1 ) . ' von ' . count( $st ) . ': ' . $x[1];
	$z['msgs'][] = array( 'r' => 's', 't' => $titel ); $z['msgs'][] = array( 'r' => 'q', 't' => $x[2], 'ts' => time() ); $all[ $id ] = $z; mxtf_sess_save( $all );
	wp_send_json_success( array( 'titel' => $titel, 'frage' => $x[2], 'letzt' => $z['step'] >= count( $st ) - 1 ) );
} );
add_action( 'wp_ajax_mxtf_s_fertig', function () {
	list( $id, $s, $all ) = mxtf_s_pruefen(); $z = $all[ $id ]; $p = mxtf_prog();
	$st = mxtf_schritte( $s, $z['wdh'], array_merge( array( 'neu' => $p['neu'][ $id ] ?? '', 'task' => $p['task'][ $id ] ?? '' ), mxtf_satz_alt( $z ) ) );
	if ( $z['step'] >= count( $st ) - 1 ) { wp_send_json_error( 'Das war der letzte Schritt.' ); }
	$z['zw'] = 1; $z['n'] = count( $st ); $all[ $id ] = $z; mxtf_sess_save( $all );
	wp_send_json_success( 1 );
} );
// Brücke zum nächsten Schritt: Alma sagt kurz, wo ihr steht (mit dem Satz im Wortlaut) und was jetzt von ihr gebraucht wird; fällt die KI aus, bleibt der feste Text
function mxtf_bruecke( $s, $z, $st, $i ) {
	if ( ! function_exists( 'mxw_claude' ) || ! isset( $st[ $i ] ) ) { return ''; }
	$x = $st[ $i ]; $f = is_array( $z['faden'] ?? null ) ? $z['faden'] : array(); $fz = '';
	foreach ( array( 'SITUATION' => 'Situation', 'SATZ' => 'Alter Satz', 'HERKUNFT' => 'Herkunft', 'GEFUEHL' => 'Gefühl im Körper', 'NEU' => 'Neuer Satz' ) as $k => $l ) { if ( ! empty( $f[ $k ] ) ) { $fz .= $l . ': ' . $f[ $k ] . "\n"; } }
	$bis = ''; for ( $k = 0; $k < $i; $k++ ) { $a = trim( (string) ( $z['ans'][ $st[ $k ][0] ] ?? '' ) ); if ( '' !== $a ) { $bis .= '- ' . $st[ $k ][1] . ': ' . mb_strimwidth( $a, 0, 400, ' …' ) . "\n"; } }
	$p = function_exists( 'mxtf_prog' ) ? mxtf_prog() : array(); $lt = ! empty( $p['taskv'] ) ? trim( (string) ( $p['lasttask'] ?? '' ) ) : '';
	$sys = 'Du bist Alma, die persönliche Begleiterin von {{NAME}} in der Matrixxer Academy. {{NAME}} startet gerade den nächsten Schritt einer Sitzung und weiß nicht mehr genau, was bisher war und was du jetzt von ihr willst. Schreibe die kurze Einleitung zu diesem Schritt: höchstens 2 bis 3 kurze Sätze, höchstens 60 Wörter, Du-Form, warm und klar, ohne Überschrift und ohne Liste. 1) Sag, wo ihr steht, in ihren Worten: nenne ihren Satz im Wortlaut in Anführungszeichen und was sie bisher erkannt hat. 2) Sag, wozu dieser Schritt dient und was gleich von ihr gebraucht wird. Stelle KEINE Frage und gib keine Anweisung, die Frage des Schritts folgt direkt danach in einer eigenen Nachricht. Erfinde nichts, nutze nur die Angaben unten.' . ( function_exists( 'mxam_prompt' ) ? "\n\n" . mxam_prompt( 'alma', true ) : '' );
	$u = 'THEMA DER SITZUNG: ' . $s['titel'] . "\nNÄCHSTER SCHRITT: " . $x[1] . "\nFRAGE DES SCHRITTS: " . $x[2] . "\n\nROTER FADEN:\n" . $fz . ( '' !== $bis ? "\nBISHER IN DIESER SITZUNG:\n" . $bis : '' ) . ( '' !== $lt ? "\nÜBUNG AUS DER LETZTEN SITZUNG: " . $lt . "\n" : '' );
	$r = mxw_claude( $sys, array( array( 'role' => 'user', 'content' => $u ) ), 400, 'wandel' );
	$t = ! empty( $r[0] ) ? trim( (string) $r[1] ) : ''; if ( '' === $t || mb_strlen( $t ) < 20 ) { return ''; }
	return mb_substr( $t, 0, 900 );
}
add_action( 'wp_ajax_mxtf_s_start', function () {
	list( $id, $s, $all ) = mxtf_s_pruefen(); $z = $all[ $id ]; $p = mxtf_prog();
	if ( empty( $z['zw'] ) ) { wp_send_json_success( 1 ); } // schon gestartet (zum Beispiel doppelt getippt)
	$st = mxtf_schritte( $s, $z['wdh'], array_merge( array( 'neu' => $p['neu'][ $id ] ?? '', 'task' => $p['task'][ $id ] ?? '' ), mxtf_satz_alt( $z ) ) );
	if ( $z['step'] >= count( $st ) - 1 ) { unset( $z['zw'] ); $all[ $id ] = $z; mxtf_sess_save( $all ); wp_send_json_success( 1 ); }
	unset( $z['zw'] ); $z['fstale'] = 1; $z['step']++; $z['n'] = count( $st ); $x = $st[ $z['step'] ];
	$z['msgs'][] = array( 'r' => 's', 't' => 'Schritt ' . ( $z['step'] + 1 ) . ' von ' . count( $st ) . ': ' . $x[1] );
	$br = $z['step'] > 0 ? mxtf_bruecke( $s, $z, $st, $z['step'] ) : ''; if ( '' !== $br ) { $z['msgs'][] = array( 'r' => 'q', 't' => $br, 'ts' => time() ); } $z['msgs'][] = array( 'r' => 'q', 't' => $x[2], 'ts' => time() );
	$all[ $id ] = $z; mxtf_sess_save( $all );
	wp_send_json_success( 1 );
} );
add_action( 'wp_ajax_mxtf_s_faden', function () {
	list( $id, $s, $all ) = mxtf_s_pruefen(); $z = $all[ $id ];
	$f = mxtf_faden_bauen( $s, $z );
	$all = mxtf_sess(); // frisch laden: die KI braucht lange, inzwischen kann geschrieben worden sein
	if ( ! isset( $all[ $id ] ) ) { wp_send_json_error( 'Sitzung nicht gefunden.' ); }
	if ( $f ) { $all[ $id ]['faden'] = $f; unset( $all[ $id ]['fstale'] ); mxtf_sess_save( $all ); }
	if ( empty( $all[ $id ]['faden'] ) ) { wp_send_json_error( 'Der rote Faden konnte gerade nicht erstellt werden.' ); }
	wp_send_json_success( array( 'html' => mxtf_faden_inner( $s, $all[ $id ] ) ) );
} );
add_action( 'wp_ajax_mxtf_s_zurueck', function () {
	list( $id, $s, $all ) = mxtf_s_pruefen(); $z = $all[ $id ]; unset( $z['zw'] ); $all[ $id ] = $z; mxtf_sess_save( $all );
	wp_send_json_success( 1 );
} );
add_action( 'wp_ajax_mxtf_s_ende', function () {
	list( $id, $s, $all ) = mxtf_s_pruefen(); $z = $all[ $id ]; $p = mxtf_prog(); $ja = 'ja' === sanitize_key( $_POST['g'] ?? '' );
	$st = mxtf_schritte( $s, $z['wdh'], array() ); $f = array();
	foreach ( $st as $step ) { if ( '' !== $step[3] && ! empty( $z['ans'][ $step[0] ] ) ) { $f[ $step[3] ] = trim( ( $f[ $step[3] ] ?? '' ) . "\n" . $z['ans'][ $step[0] ] ); } }
	$thema = 'ankommen' === $id ? 'ankommen' : $id;
	if ( $f ) { $d = mxtf_daten(); $d[] = array( 'id' => wp_generate_password( 8, false ), 't' => $thema, 'ts' => current_time( 'timestamp' ), 'f' => $f ); mxtf_save_daten( $d ); }
	if ( ! empty( $f['neu'] ) ) { $p['neu'][ $id ] = mb_substr( $f['neu'], 0, 400 ); }
	$uebung = ! empty( $z['uebung'] ) ? $z['uebung'] : ( ! empty( $f['tun'] ) ? $f['tun'] : '' );
	if ( '' !== $uebung ) { $p['task'][ $id ] = mb_substr( $uebung, 0, 300 ); $p['lasttask'] = $p['task'][ $id ]; $p['taskv'] = 2; }
	if ( function_exists( 'mxsw_nach_ende' ) ) { mxsw_nach_ende( $id, $z ); }
	$n = (int) ( $p['done'][ $id ]['n'] ?? 0 ) + 1;
	$p['done'][ $id ] = array( 'ts' => current_time( 'timestamp' ), 'vor' => (int) $z['vor'], 'nach' => (int) $z['nach'], 'n' => $n, 'geloest' => $ja );
	if ( $ja || $n >= 4 || 'ankommen' === $id ) { unset( $p['wdh'][ $id ] ); } else { $p['wdh'][ $id ] = current_time( 'timestamp' ) + ( $n < 2 ? 36 : 72 ) * HOUR_IN_SECONDS; }
	if ( function_exists( 'mxab_nach_ende' ) ) { mxab_nach_ende( $p, $id, $s, $z, $ja ); }
	mxtf_prog_save( $p ); mxtf_archiv_add( $s['titel'] . ( $z['wdh'] ? ' (Wiederholung)' : '' ), $z['msgs'] ); $msgs_kopie = $z['msgs']; $titel_kopie = $s['titel']; mxtf_chat_merken( $id, $s['titel'], $z['msgs'] ); unset( $all[ $id ] ); mxtf_sess_save( $all );
	// Erst antworten (Seite geht sofort weiter), danach das Gedaechtnis aktualisieren (KI-Aufruf kann dauern)
	ignore_user_abort( true ); @set_time_limit( 120 );
	$antwort = wp_json_encode( array( 'success' => true, 'data' => mxtf_url( array( 'tm' => $ja ? 'fertig' : 'wdh', 'sz' => $id ) ) ) );
	nocache_headers(); header( 'Content-Type: application/json; charset=utf-8' ); header( 'Content-Length: ' . strlen( $antwort ) ); header( 'Connection: close' ); echo $antwort;
	if ( function_exists( 'litespeed_finish_request' ) ) { litespeed_finish_request(); } elseif ( function_exists( 'fastcgi_finish_request' ) ) { fastcgi_finish_request(); } else { while ( ob_get_level() > 0 ) { @ob_end_flush(); } flush(); }
	mxtf_gedaechtnis_update( $titel_kopie, $msgs_kopie );
	exit;
} );
add_action( 'wp_ajax_mxtf_s_skip', function () {
	list( $id, $s, $all ) = mxtf_s_pruefen(); $p = mxtf_prog();
	$schon = isset( $p['done'][ $id ] ); // war die Sitzung schon einmal abgeschlossen (Wiederholung)? Dann zurück zur Sitzung, nicht auf die Startseite
	if ( ! $schon ) { $p['done'][ $id ] = array( 'ts' => current_time( 'timestamp' ), 'n' => 1, 'geloest' => true, 'skip' => true ); }
	unset( $p['wdh'][ $id ] ); mxtf_prog_save( $p ); unset( $all[ $id ] ); mxtf_sess_save( $all );
	wp_send_json_success( $schon ? mxtf_url_sitzung( $id ) : mxtf_url( array( 'tm' => 'fertig' ) ) );
} );
add_action( 'admin_post_mxtf_s_link', function () {
	mxtf_post_ok(); $id = sanitize_key( $_POST['s'] ?? '' ); $alle = mxtf_sitzungen(); if ( isset( $alle[ $id ] ) ) { $p = mxtf_prog(); $p['done'][ $id ] = array( 'ts' => current_time( 'timestamp' ), 'n' => 1, 'geloest' => true ); mxtf_prog_save( $p ); }
	mxtf_back( array( 'tm' => 'fertig' ) );
} );

// Jede abgeschlossene Runde einer Sitzung bleibt in dieser Sitzung zum Nachlesen (neueste zuerst)
function mxtf_chat_merken( $id, $titel, $msgs ) {
	$uid = get_current_user_id(); $c = get_user_meta( $uid, 'mxtf_chats', true ); $c = is_array( $c ) ? $c : array();
	$alt = isset( $c[ $id ] ) ? $c[ $id ] : array(); if ( isset( $alt['msgs'] ) ) { $alt = array( $alt ); }
	$alt[] = array( 't' => $titel, 'ts' => current_time( 'timestamp' ), 'msgs' => $msgs );
	$c[ $id ] = array_slice( $alt, -40 );
	if ( count( $c ) > 200 ) { $c = array_slice( $c, -200, null, true ); }
	update_user_meta( $uid, 'mxtf_chats', $c );
}
// Alle abgeschlossenen Runden einer Sitzung (aus dem Sitzungs-Speicher, sonst aus dem Archiv mit gleichem Titel)
function mxtf_chat_liste( $id, $titel ) {
	$c = get_user_meta( get_current_user_id(), 'mxtf_chats', true ); $liste = is_array( $c ) && isset( $c[ $id ] ) ? $c[ $id ] : array();
	if ( isset( $liste['msgs'] ) ) { $liste = array( $liste ); }
	if ( ! $liste ) {
		$a = get_user_meta( get_current_user_id(), 'mxtf_arch', true );
		if ( is_array( $a ) ) { foreach ( $a as $e ) { if ( isset( $e['t'] ) && 0 === strpos( (string) $e['t'], (string) $titel ) ) { $liste[] = $e; } } }
	}
	return array_values( array_filter( $liste, function ( $x ) { return ! empty( $x['msgs'] ); } ) );
}
function mxtf_nachlesen_html( $id, $s, $offen = false ) {
	$liste = mxtf_chat_liste( $id, $s['titel'] );
	if ( ! $liste ) { return ''; }
	$n = count( $liste ); $h = '';
	foreach ( array_reverse( $liste, true ) as $i => $x ) {
		$h .= '<details class="mxtf-b"' . ( $offen && $i === $n - 1 ? ' open' : '' ) . '><summary>' . ( $n > 1 ? 'Runde ' . ( $i + 1 ) . ' nachlesen' : 'Chat nachlesen' ) . ' · ' . esc_html( wp_date( 'j.n.Y', (int) $x['ts'] ) ) . '</summary><div style="padding:0 14px 14px"><div class="mxtf-chat" style="max-height:none">';
		foreach ( $x['msgs'] as $m ) { if ( 's' === $m['r'] ) { $h .= '<div class="mxtf-step">' . esc_html( $m['t'] ) . '</div>'; continue; } $h .= mxtf_bubble( 'q' === $m['r'] ? 'a' : $m['r'], $m['t'] ); }
		$h .= '</div></div></details>';
	}
	return $h;
}
// Link zum letzten Chat in der Themenliste
function mxtf_chatlink( $id, $titel ) {
	$l = mxtf_chat_liste( $id, $titel ); if ( ! $l ) { return ''; }
	$x = end( $l );
	return '<a class="mxtf-cl" href="' . esc_url( mxtf_url( array( 'v' => 'chat', 'sz' => $id ) ) ) . '">💬 Letzter Chat nachlesen · ' . esc_html( wp_date( 'j.n.', (int) $x['ts'] ) ) . '</a>';
}

// Klares Ende: die Abschlusskarte nach einer Sitzung
function mxtf_ende_karte( $s, $id, $m ) {
	return mxtf_sitzung_css() . '<div class="mxk-card mxtf-fertig"><div class="mxtf-fh" style="color:#fff!important;-webkit-text-fill-color:#fff!important">✔ Sitzung beendet</div><div class="mxtf-fb"><h3>' . esc_html( $s['titel'] ) . '</h3><p>' . ( 'wdh' === $m ? 'Diese Sitzung ist beendet. Das Thema kommt in ein, zwei Tagen zur Wiederholung, so festigt es sich.' : 'Diese Sitzung ist abgeschlossen. Schön, dass du drangeblieben bist.' ) . ' Dein Gespräch ist gespeichert und lässt sich jederzeit nachlesen.</p></div>'
		. '<div class="mxtf-fk"><a class="mxk-btn mxk-btn2" style="display:block;text-align:center;margin:8px 0" href="' . esc_url( mxtf_url( array( 'v' => 'chat', 'sz' => $id ) ) ) . '">💬 Gespräch nachlesen</a></div></div>';
}
