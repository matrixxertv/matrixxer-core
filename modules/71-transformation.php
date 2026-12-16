<?php
/* Matrixxer Core – Modul: Transformation (nur Admin) – persönliche Arbeit an Ego, Glaubenssätzen, Ängsten und Kindheitsthemen */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function mxtf_ok() { return is_user_logged_in() && ( function_exists( 'mxp_hat_zugang' ) ? mxp_hat_zugang( 'wandel' ) : current_user_can( 'manage_options' ) ); } // Mentor-Portal-Zugang (Kauf) oder Admin
function mxtf_url( $a = array() ) { return mxco_url( array_merge( array( 'ansicht' => 'transformation' ), $a ) ); }

// Bereiche und Unterthemen: Titel => Impuls (kurze Einstiegsfrage)
function mxtf_themen() {
	return array(
		'selbstwert' => array( '🪞 Selbstwert und Selbstbild', array(
			'kein-selbstbewusstsein' => array( 'Kein Selbstbewusstsein', 'Wo traue ich mir nichts zu, und seit wann?' ),
			'nicht-gut-genug' => array( 'Nicht gut genug', 'Wann fühle ich mich ungenügend, und an wem messe ich mich?' ),
			'innerer-kritiker' => array( 'Der innere Kritiker', 'Was sagt die strenge Stimme in mir, und wessen Stimme ist das ursprünglich?' ),
			'perfektionismus' => array( 'Perfektionismus', 'Was passiert, wenn etwas nicht perfekt ist? Wovor schützt mich das?' ),
			'vergleichen' => array( 'Mich mit anderen vergleichen', 'Mit wem vergleiche ich mich, und was glaube ich dann über mich?' ),
			'lob-annehmen' => array( 'Lob und Komplimente nicht annehmen können', 'Was geschieht in mir, wenn mich jemand lobt?' ),
			'sichtbarkeit' => array( 'Mich zeigen und sichtbar sein', 'Was könnte passieren, wenn ich mich ganz zeige?' ),
			'scham-schuld' => array( 'Scham und Schuld', 'Wofür schäme ich mich, und wem gehört dieses Gefühl eigentlich?' ),
			'staerken-nicht-sehen' => array( 'Ich weiß nicht, was ich gut kann', 'Was fällt mir ein, wenn ich nach meinen Stärken gefragt werde? Und was passiert dann in mir?' ),
			'bewunderte-menschen' => array( 'Menschen, die ich bewundere (und mich klein fühle)', 'Wen bewundere ich, und was sage ich mir dabei über mich?' ),
			'sich-klein-machen' => array( 'Mich klein machen und zurücknehmen', 'Wo mache ich mich kleiner, als ich bin, und für wen?' ),
		) ),
		'kindheit' => array( '🧒 Kindheit und Familie', array(
			'mutter' => array( 'Mutter', 'Was habe ich von meiner Mutter gebraucht und nicht bekommen? Was habe ich übernommen?' ),
			'vater' => array( 'Vater', 'Was habe ich von meinem Vater gebraucht und nicht bekommen? Was habe ich übernommen?' ),
			'geschwister' => array( 'Geschwister und Familienrolle', 'Welche Rolle hatte ich in der Familie (Brave, Starke, Unsichtbare, Rebellin)?' ),
			'erziehung' => array( 'Erziehung, Strafen und Regeln', 'Welche Sätze und Regeln habe ich als Kind gelernt?' ),
			'nicht-gesehen' => array( 'Nicht gesehen und nicht gehört worden', 'Wann habe ich mich als Kind allein oder unwichtig gefühlt?' ),
			'verlassen' => array( 'Verlassenheit und fehlende Sicherheit', 'Wann war niemand für mich da? Was habe ich daraus geschlossen?' ),
			'zu-frueh-erwachsen' => array( 'Zu früh erwachsen sein müssen', 'Für wen oder was habe ich als Kind Verantwortung getragen?' ),
			'familienregeln' => array( 'Unausgesprochene Familienregeln und Loyalitäten', 'Was durfte man bei uns nicht sagen, zeigen oder fühlen?' ),
			'schule' => array( 'Schule und Lehrer', 'Welche Erfahrungen in der Schule prägen mich bis heute?' ),
			'ausgrenzung' => array( 'Mobbing und Ausgrenzung', 'Wann habe ich mich nicht zugehörig gefühlt?' ),
		) ),
		'aengste' => array( '🌑 Ängste und Blockaden', array(
			'ablehnung' => array( 'Angst vor Ablehnung', 'Wovor genau habe ich Angst, wenn ich abgelehnt werde?' ),
			'fehler' => array( 'Angst vor Fehlern und Scheitern', 'Was wäre das Schlimmste, das passieren könnte?' ),
			'erfolg' => array( 'Angst vor Erfolg', 'Was würde sich verändern, wenn ich wirklich erfolgreich wäre?' ),
			'naehe' => array( 'Angst vor Nähe', 'Was passiert, wenn mir jemand wirklich nahe kommt?' ),
			'verlust' => array( 'Verlustangst', 'Wen oder was fürchte ich zu verlieren, und wann war das schon einmal so?' ),
			'kontrolle' => array( 'Kontrollbedürfnis', 'Was passiert in mir, wenn ich nicht kontrollieren kann?' ),
			'zukunft' => array( 'Zukunftsangst', 'Welches Bild von der Zukunft macht mir Angst?' ),
			'konflikt' => array( 'Angst vor Konflikten', 'Was habe ich als Kind bei Streit erlebt?' ),
			'existenz' => array( 'Existenzangst und Geld', 'Welche Sätze über Geld und Sicherheit habe ich übernommen?' ),
			'blockade' => array( 'Eine Blockade, die ich nicht benennen kann', 'Wo komme ich nicht weiter, ohne zu wissen warum? Was spüre ich im Körper?' ),
		) ),
		'glauben' => array( '💭 Glaubenssätze', array(
			'ueber-mich' => array( 'Über mich', 'Ich bin … (Schreibe spontan auf, was dir kommt.)' ),
			'ueber-andere' => array( 'Über andere Menschen', 'Menschen sind … / Man kann niemandem trauen …' ),
			'ueber-geld' => array( 'Über Geld', 'Geld ist … / Wer Geld hat, ist …' ),
			'ueber-liebe' => array( 'Über Liebe und Beziehungen', 'Liebe bedeutet … / Ich muss … damit man mich liebt.' ),
			'ueber-erfolg' => array( 'Über Erfolg und Arbeit', 'Erfolg ist … / Ich darf nur … wenn …' ),
			'ueber-koerper' => array( 'Über meinen Körper', 'Mein Körper ist … / Ich darf mich … nicht zeigen.' ),
			'ueber-gaben' => array( 'Über meine Fähigkeiten und Gaben', 'Wenn ich meine Gaben zeige, dann …' ),
			'ueber-welt' => array( 'Über die Welt und das Leben', 'Das Leben ist … / Die Welt ist …' ),
		) ),
		'anteile' => array( '🎭 Ego, Anteile und Schatten', array(
			'inneres-kind' => array( 'Das verletzte innere Kind', 'Wie alt ist das Kind, das gerade reagiert? Was braucht es?' ),
			'beschuetzer' => array( 'Der Beschützer und Kontrolleur', 'Wovor beschützt dieser Teil mich? Wie macht er das?' ),
			'antreiber' => array( 'Der Antreiber', 'Was muss ich unbedingt leisten, damit ich okay bin?' ),
			'rebell' => array( 'Der Rebell', 'Wogegen wehre ich mich, und was will ich dadurch beweisen?' ),
			'helfer' => array( 'Der Retter und Helfer', 'Wann helfe ich, obwohl ich eigentlich nicht kann oder will?' ),
			'schatten' => array( 'Schattenanteile', 'Was kann ich an anderen nicht ertragen, und was hat das mit mir zu tun?' ),
			'ego-stolz' => array( 'Stolz und Ego-Identifikation', 'Womit identifiziere ich mich (Rolle, Leistung, Titel), und was wäre ich ohne das?' ),
			'spirituelles-ego' => array( 'Das spirituelle Ego', 'Wo benutze ich Spiritualität, um etwas nicht fühlen zu müssen?' ),
			'besser-besonders' => array( 'Mich für besser oder besonders halten', 'Wo halte ich mich für klüger, weiter oder bewusster als andere, und was schützt mich davor, mich gewöhnlich zu fühlen?' ),
			'selbstueberschaetzung' => array( 'Selbstüberschätzung', 'Wo glaube ich, mehr zu wissen oder zu können, als ich wirklich kann, und was passiert, wenn es auffliegt?' ),
			'egoismus' => array( 'Egoismus und Ich zuerst', 'Wo stelle ich mich an die erste Stelle, wo nehme ich mehr, als ich gebe, und wo ist das auch gesund?' ),
			'narzissmus' => array( 'Narzisstische Anteile', 'Wo brauche ich Bewunderung oder Bestätigung, wie reagiere ich auf Kritik, und wo fällt mir Einfühlen schwer?' ),
		) ),
		'gefuehle' => array( '🌊 Gefühle und Körper', array(
			'wut' => array( 'Wut', 'Wann werde ich wütend, und was darf ich nicht ausdrücken?' ),
			'trauer' => array( 'Trauer', 'Was habe ich nie betrauert?' ),
			'eifersucht' => array( 'Eifersucht und Neid', 'Was zeigt mir mein Neid darüber, was ich mir selbst nicht erlaube?' ),
			'taubheit' => array( 'Nichts fühlen und Taubheit', 'Wann schalte ich ab, und was ist der Auslöser?' ),
			'koerper' => array( 'Körperreaktionen und Spannungen', 'Wo sitzt das Gefühl im Körper? Wie sieht es aus, hat es eine Farbe, eine Form?' ),
			'ueberforderung' => array( 'Überforderung und Anspannung', 'Was überfordert mich, und was würde mir jetzt Ruhe geben?' ),
		) ),
		'weiblichkeit' => array( '🌹 Weiblichkeit', array(
			'weiblichkeit-grund' => array( 'Meine Weiblichkeit: Was bedeutet das für mich?', 'Was habe ich als Kind darüber gelernt, was eine Frau ist und sein darf?' ),
			'mutterlinie' => array( 'Die weibliche Linie (Mutter, Großmutter)', 'Wie haben die Frauen in meiner Familie gelebt, geliebt, gelitten? Was habe ich übernommen?' ),
			'koerper-anziehung' => array( 'Mein Körper und meine Ausstrahlung', 'Wie fühle ich mich in meinem Körper? Wann zeige ich mich, wann verstecke ich mich?' ),
			'empfangen' => array( 'Empfangen und Verletzlichkeit', 'Was fällt mir schwerer: geben oder nehmen? Was passiert, wenn ich Hilfe annehme?' ),
			'kraft-wut' => array( 'Weibliche Kraft und Wut', 'Darf ich Raum einnehmen, laut sein, wütend sein?' ),
			'lust-genuss' => array( 'Lust, Genuss und Hingabe', 'Was erlaube ich mir an Freude und Genuss, und was nicht?' ),
			'weiblich-nein' => array( 'Nein sagen und mich schützen', 'Wann habe ich Ja gesagt, obwohl mein Körper Nein sagte?' ),
		) ),
		'maennlichkeit' => array( '🛡 Männlichkeit', array(
			'maennlichkeit-grund' => array( 'Meine Männlichkeit: Was bedeutet das für mich?', 'Was habe ich über Mannsein gelernt, und von wem?' ),
			'vaterlinie' => array( 'Die männliche Linie (Vater, Großvater)', 'Welche Rollen und welches Schweigen wurde in der Linie der Männer weitergegeben?' ),
			'staerke-verletzlich' => array( 'Stärke zeigen und verletzlich sein dürfen', 'Wann durfte ich schwach sein, und was passierte, wenn ich es zeigte?' ),
			'gefuehle-zeigen' => array( 'Gefühle zeigen und Hilfe annehmen', 'Welche Gefühle waren erlaubt, welche nicht?' ),
			'leistung-wert' => array( 'Leistung, Versorgerrolle und Wert', 'Wann hing mein Wert an meiner Leistung, und wie fühlt es sich an, nichts zu leisten?' ),
		) ),
		'verlust' => array( '🕊 Loslassen und Verlustangst', array(
			'bindung' => array( 'Bindung und Klammern', 'Woran halte ich fest, und was fürchte ich, wenn ich loslasse?' ),
			'verlassenwerden' => array( 'Angst, verlassen zu werden', 'Wann wurde ich zum ersten Mal verlassen oder habe mich so gefühlt?' ),
			'trennung-abschied' => array( 'Trennung und Abschied', 'Was ist noch unabgeschlossen zwischen mir und einem Menschen?' ),
			'loslassen-rollen' => array( 'Rollen und Erwartungen loslassen', 'Welche Rolle spiele ich, und wer bin ich, wenn ich sie ablege?' ),
			'verlust-selbstwert' => array( 'Verlustangst und Selbstwert', 'Was glaube ich über mich, wenn ich fürchte, verlassen zu werden?' ),
		) ),
		'beziehungen' => array( '🤝 Beziehungen und Grenzen', array(
			'grenzen' => array( 'Grenzen setzen und Nein sagen', 'Wo sage ich Ja, obwohl ich Nein meine?' ),
			'recht-machen' => array( 'Es allen recht machen', 'Was befürchte ich, wenn ich jemanden enttäusche?' ),
			'co-abhaengigkeit' => array( 'Co-Abhängigkeit', 'Wo mache ich mein Wohlbefinden vom anderen abhängig?' ),
			'beziehungsmuster' => array( 'Wiederkehrende Beziehungsmuster', 'Was wiederholt sich in meinen Beziehungen immer wieder?' ),
			'vertrauen' => array( 'Vertrauen', 'Wem vertraue ich nicht, und was war der Anlass?' ),
			'verzeihen' => array( 'Verzeihen und Loslassen', 'Was trage ich noch mit mir herum? Wem möchte ich etwas sagen?' ),
		) ),
		'arbeit' => array( '💼 Arbeit, Erfolg und Geld', array(
			'hochstapler' => array( 'Hochstapler-Gefühl', 'Wann habe ich Angst, dass andere merken, dass ich nicht genug kann?' ),
			'wert-preis' => array( 'Meinen Wert und meine Preise vertreten', 'Wann rechtfertige ich meinen Wert?' ),
			'erfolg-zulassen' => array( 'Erfolg und Fülle zulassen', 'Was erlaube ich mir nicht zu haben?' ),
			'kritik' => array( 'Kritik annehmen', 'Was löst Kritik in mir aus?' ),
			'verantwortung' => array( 'Verantwortung abgeben', 'Warum mache ich lieber alles selbst?' ),
		) ),
		'spirit' => array( '🌌 Spirituelle Entwicklung und Blockaden', array(
			'stillstand' => array( 'Ich trete auf der Stelle', 'Wo komme ich seit Längerem nicht weiter, und was würde passieren, wenn es weiterginge?' ),
			'selbst-im-weg' => array( 'Warum stehe ich mir selbst im Weg?', 'Was tue oder lasse ich, das mich bremst? Wovor schützt mich das?' ),
			'astralreisen' => array( 'Warum klappen Astralreisen nicht?', 'Was passiert in mir kurz vor dem Austritt? Was fürchte ich oder erwarte ich?' ),
			'luzid' => array( 'Warum klappt luzides Träumen nicht?', 'Wann habe ich es zuletzt erlebt? Was ist seither anders?' ),
			'channeling-kontakt' => array( 'Warum höre ich keinen Channeling-Kontakt?', 'Wann war der Kontakt zuletzt da? Was hat sich seither verändert, innen und außen?' ),
			'kontrollverlust' => array( 'Angst vor Kontrollverlust und dem Unbekannten', 'Was fürchte ich, wenn ich mich ganz öffne oder loslasse?' ),
			'wuerdig' => array( 'Darf ich das? Bin ich würdig?', 'Glaube ich insgeheim, dass ich solche Erfahrungen nicht verdiene oder nicht gut genug dafür bin?' ),
			'erwartungsdruck' => array( 'Erwartungsdruck und Anstrengung', 'Wo will ich es zu sehr, und wie fühlt sich dieser Druck an?' ),
			'eigene-wahrnehmung' => array( 'Meiner Wahrnehmung vertrauen', 'Wann zweifle ich an dem, was ich wahrnehme? Wer hat mir das Vertrauen genommen?' ),
			'offenheit-schutz' => array( 'Offenheit und Schutz', 'Wovor schütze ich mich, wenn ich mich nicht öffne? Hat das früher einmal gestimmt?' ),
		) ),
		'geld' => array( '💰 Geld und Finanzen', array(
			'geld-verhaeltnis' => array( 'Mein Verhältnis zu Geld', 'Was fühle ich, wenn ich an Geld denke? Welches Bild habe ich?' ),
			'geld-familie' => array( 'Geld in meiner Familie', 'Wie wurde bei uns über Geld gesprochen? Was wurde gesagt oder verschwiegen?' ),
			'geld-mangel' => array( 'Mangel und Sicherheit', 'Wann fühle ich mich unsicher, was Geld betrifft, und was sage ich mir dann?' ),
			'geld-verdienen' => array( 'Gut verdienen und Geld annehmen dürfen', 'Darf ich für meine Arbeit gut verdienen? Was passiert in mir, wenn Geld kommt?' ),
			'geld-schuld' => array( 'Geld, Schuld und Scham', 'Fühle ich mich schuldig, wenn ich Geld habe oder ausgebe?' ),
			'geld-spirituell' => array( 'Spirituell und wohlhabend', 'Darf ein spiritueller Mensch Geld haben? Was habe ich darüber gelernt?' ),
			'geld-ordnung' => array( 'Überblick und Ordnung', 'Wo vermeide ich den Blick auf meine Finanzen, und was fürchte ich zu sehen?' ),
		) ),
		'vertrauen' => array( '✨ Vertrauen und Versorgtsein', array(
			'versorgt' => array( 'Ich bin immer versorgt', 'Ich fühle mich immer versorgt. Wie stark glaube ich das heute, und wann habe ich es erlebt?' ),
			'hoeheres-selbst' => array( 'Mein höheres Selbst führt mich', 'Mein höheres Selbst sorgt dafür, dass es mir an nichts mangelt. Wie fühlt sich das an?' ),
			'richtige-zeit' => array( 'Zur richtigen Zeit am richtigen Ort', 'Ich werde immer zur richtigen Zeit an den richtigen Ort gebracht. Wann habe ich das erlebt?' ),
			'fuelle' => array( 'Mir mangelt es an nichts', 'Wo erlebe ich schon Fülle, und wo glaube ich noch an Mangel?' ),
			'richtig-sein' => array( 'Ich bin richtig, so wie ich bin', 'Wie fühlt es sich an, wenn ich einfach richtig bin, ohne etwas leisten zu müssen?' ),
			'geborgen' => array( 'Ich bin sicher und geborgen', 'Wo und wann fühle ich mich ganz sicher und gehalten?' ),
			'geliebt' => array( 'Ich bin geliebt und willkommen', 'Wo spüre ich, dass ich geliebt und willkommen bin?' ),
		) ),
		'identitaet' => array( '🔭 Identität und Sinn', array(
			'wer-bin-ich' => array( 'Wer bin ich ohne meine Rolle?', 'Wenn ich nichts leisten und niemand sein müsste, wer wäre ich dann?' ),
			'anerkennung' => array( 'Anerkennung und Bedeutung brauchen', 'Von wem brauche ich Anerkennung?' ),
			'loslassen' => array( 'Kontrolle und Pläne loslassen', 'Was halte ich fest, und was würde passieren, wenn ich losließe?' ),
			'vergaenglichkeit' => array( 'Vergänglichkeit und Tod', 'Was bedeutet es für mich, dass alles endet?' ),
		) ),
		'verankern' => array( '🌱 Neu verankern', array(
			'neue-saetze' => array( 'Meine neuen Sätze', 'Welche Sätze möchte ich mir täglich sagen?' ),
			'rituale' => array( 'Rituale und kleine Handlungen', 'Was tue ich konkret anders, wenn das alte Muster kommt?' ),
			'rueckfaelle' => array( 'Trigger und Rückfälle', 'Wann ist das alte Muster zurückgekommen, und was hat mir geholfen?' ),
			'erfolge' => array( 'Erfolge und Beobachtungen', 'Was hat sich verändert? Wo habe ich es diesmal anders gemacht?' ),
		) ),
	);
}
function mxtf_felder() {
	return array(
		'sit' => array( '1. Situation', 'Wann zeigt sich das? Beschreibe eine konkrete Situation.' ),
		'gef' => array( '2. Gefühl und Körper', 'Was fühle ich dabei, und wo im Körper?' ),
		'gedanke' => array( '3. Gedanke und Glaubenssatz', 'Welcher Satz steckt dahinter? Hilfsfrage: „Und was würde das über mich bedeuten?“' ),
		'herkunft' => array( '4. Herkunft', 'Woher kenne ich das? Wann habe ich es zum ersten Mal gefühlt? Wer hat das gesagt oder vorgelebt?' ),
		'schutz' => array( '5. Der Teil in mir', 'Was wollte dieser Teil von mir damals schützen? Was hat das Kind gebraucht?' ),
		'wahr' => array( '6. Ist es wahr?', 'Ist der Satz wirklich wahr? Was spricht dagegen? Welche Belege gibt es?' ),
		'neu' => array( '7. Neuer Satz', 'Welcher neue, stimmigere Satz fühlt sich ehrlich an?' ),
		'tun' => array( '8. Kleine Handlung', 'Was tue ich diese Woche konkret, das zum neuen Satz passt?' ),
		'frei' => array( 'Freie Gedanken', 'Alles, was sonst noch da ist.' ),
	);
}

// Werkzeuge: eigene Felder pro Werkzeug. 'einzeln' = ein einziges Dokument, das überschrieben wird.
function mxtf_werkzeuge() {
	return array(
		'tragende' => array( '🌟 Meine tragenden Sätze', 'Das, was du schon weißt und glaubst und was dich trägt (zum Beispiel: Ich bin immer versorgt). Sammle sie, fühle sie, verankere sie.', array(
			'neu' => array( 'Mein tragender Satz', 'Zum Beispiel: Ich fühle mich immer versorgt. Mein höheres Selbst bringt mich zur richtigen Zeit an den richtigen Ort.' ),
			'gef' => array( 'Wie fühlt sich das an? Wo im Körper?', '' ),
			'herkunft' => array( 'Wann habe ich das erlebt?', 'Konkrete Situationen, in denen es sich bestätigt hat.' ),
			'wahr' => array( 'Was meldet sich dagegen?', 'Welcher Zweifel oder alte Satz taucht auf?' ),
			'tun' => array( 'Mein Anker', 'Wie erinnere ich mich im Alltag daran (Geste, Ort, Atem, Bild)?' ),
		) ),
		'ankommen' => array( '🌱 Ankommen: Wo stehe ich?', 'Dein Start in den Weg.', array(
			'sit' => array( 'Was ist los?', '' ), 'gef' => array( 'Wo stehe ich (Zahlen 1 bis 10)?', '' ), 'neu' => array( 'Mein Wunsch', '' ), 'tun' => array( 'Abschluss', '' ),
		) ),
		'trigger' => array( '⚡ Trigger festhalten', 'Es hat dich gerade erwischt? 30 Sekunden reichen. Schreibe auf, was war, solange es frisch ist.', array(
			'sit' => array( 'Was war der Auslöser?', 'Wer, was, wo? Ein Satz genügt.' ),
			'gef' => array( 'Was habe ich gedacht, gefühlt, getan?', 'Auch: Wie habe ich reagiert (zurückgezogen, gerechtfertigt, geschwiegen)?' ),
			'gedanke' => array( 'Welcher alte Satz sprang an?', 'Zum Beispiel: Ich bin nicht gut genug. Ich kann nichts.' ),
			'schutz' => array( 'Wo im Körper? Oder: Was habe ich vermieden?', 'Wenn du nichts spürst, ist das auch eine Antwort: Was bin ich gerade ausgewichen?' ),
			'wahr' => array( 'Was hätte die Version von mir getan, bei der das gelöst ist?', 'Wie hätte sie reagiert, gesprochen, gestanden?' ),
			'tun' => array( 'Was kann ich jetzt in einer Minute tun?', 'Switch machen, einen Satz sagen, Haltung ändern.' ),
		) ),
		'wahr-check' => array( '🔍 Ist das wahr? (Glaubenssatz prüfen)', 'Nimm einen Satz, der dich klein macht, und prüfe ihn Schritt für Schritt.', array(
			'gedanke' => array( 'Der Satz', 'Zum Beispiel: Ich kann nichts. Die anderen sind besser als ich.' ),
			'wahr' => array( 'Ist das wirklich wahr?', 'Ja oder nein. Ehrlich.' ),
			'sicher' => array( 'Kann ich absolut sicher sein, dass es wahr ist?', 'Welche Gegenbeispiele gibt es, auch kleine?' ),
			'wirkung' => array( 'Wie reagiere ich, wenn ich diesen Satz glaube?', 'Was fühle ich, was tue ich, was lasse ich?' ),
			'ohne' => array( 'Wer wäre ich ohne diesen Gedanken?', 'Stell es dir vor, ohne Eile.' ),
			'umkehr' => array( 'Umkehrungen', 'Das Gegenteil: Ich kann viel. Und: Die anderen können anderes als ich. Schreibe, was daran auch stimmen könnte.' ),
			'herkunft' => array( 'Drei echte Belege für das Gegenteil', 'Konkrete Situationen, keine Schönrederei.' ),
			'neu' => array( 'Mein neuer, ehrlicher Satz', '' ),
		) ),
		'staerken' => array( '⭐ Meine Stärken', 'Sammle Belege, auch wenn es sich zuerst leer anfühlt. Je konkreter, desto besser.', array(
			'sit' => array( 'Wofür bedanken sich Menschen bei mir?', 'Auch kleine Dinge: zuhören, Mut machen, spüren, was jemand braucht.' ),
			'gef' => array( 'Was fällt mir leicht, was andere anstrengend finden?', 'Was tue ich, ohne darüber nachzudenken?' ),
			'gedanke' => array( 'Was würden Freunde oder Kunden über mich sagen?', 'Frage notfalls wirklich jemanden und schreibe die Antwort hier auf.' ),
			'herkunft' => array( 'Was habe ich geschafft, obwohl es schwer war?', 'Umzug, Neuanfang, Mut, Durchhalten.' ),
			'schutz' => array( 'Wo habe ich etwas bewirkt?', 'Was ist durch mich entstanden (ein Projekt, Begegnungen, Veränderungen bei anderen)?' ),
			'wahr' => array( 'Vergleich: Was kann der andere, und was kann ich, das er nicht kann?', 'Zum Beispiel ein Kollege, eine Freundin oder ein Vorbild und ich. Nicht besser oder schlechter, sondern anders.' ),
		) ),
		'belege' => array( '✅ Heute als sie gehandelt', 'Jeder kleine Schritt als die Version von dir ohne das Problem ist ein Beleg, dass der Wechsel möglich ist.', array(
			'sit' => array( 'Was habe ich heute getan oder gesagt, als wäre das Thema gelöst?', '' ),
			'gef' => array( 'Wie hat es sich angefühlt? Was ist passiert?', '' ),
			'neu' => array( 'Was sagt mir das über mich?', '' ),
		) ),
		'nichts-fuehlen' => array( '🌫 Wenn ich nichts fühle', 'Nicht jedes Thema meldet sich von selbst. Hier kommst du von der Seite heran.', array(
			'gedanke' => array( 'Satz zu Ende schreiben (mehrmals, spontan)', 'Wenn ich mich zeige, dann … / Wenn ich Fehler mache, dann … / Wenn jemand besser ist als ich, dann …' ),
			'gef' => array( 'Meinen Körper von außen beschreiben', 'Wie würde ein Beobachter meine Haltung, meinen Atem, meine Hände beschreiben, während ich an das Thema denke?' ),
			'schutz' => array( 'Wenn das Gefühl eine Farbe, Form und einen Ort hätte', 'Auch wenn es erfunden wirkt, schreibe auf, was zuerst kommt.' ),
			'sit' => array( 'Was vermeide ich gerade?', 'Welche Situation, Aufgabe oder Person lasse ich liegen?' ),
			'herkunft' => array( 'Wenn das Gefühl eine Stimme hätte, was würde sie sagen?', 'Und wie alt klingt sie?' ),
		) ),
		'andere-version' => array( '🦋 Meine andere Version', 'Die Version von dir, bei der Selbstwert gelöst ist und alles stimmt. Beschreibe sie so genau, dass du sie fühlen kannst. Du kannst den Text jederzeit überarbeiten.', array(
			'sit' => array( 'Wie denkt sie über sich selbst?', 'Was sagt sie sich morgens, wenn sie in den Spiegel schaut?' ),
			'gef' => array( 'Wie fühlt sie sich im Körper?', 'Atem, Haltung, Schultern, Blick, Stimme.' ),
			'gedanke' => array( 'Wie spricht und handelt sie?', 'In einem Gespräch, im Video, im Streit, beim Zeigen ihrer Arbeit.' ),
			'herkunft' => array( 'Wie geht sie mit anderen um, die etwas gut können?', 'Mit einem Menschen zum Beispiel, der in etwas glänzt, das ihr wichtig ist. Was fühlt sie, wenn jemand glänzt?' ),
			'schutz' => array( 'Wie entscheidet sie, und wie sagt sie Nein?', '' ),
			'wahr' => array( 'Ihr Tag: Wie sieht ein normaler Tag aus?', 'Vom Aufwachen bis zum Einschlafen.' ),
			'neu' => array( 'Ihr Satz', 'Ein Satz, den sie über sich glaubt.' ),
			'tun' => array( 'Ihr Bild', 'Ein Bild oder eine Szene, in der man sie sieht.' ),
		), 'einzeln' ),
		'mini' => array( '🌅 Meine 2 Minuten heute', 'Jeden Tag kurz. Es geht darum, dranzubleiben.', array(
			'wert' => array( 'Wie ist mein Selbstwert heute, 1 bis 10?', '', 'zahl' ),
			'sit' => array( 'Eine Sache, die ich heute gut gemacht habe', 'Auch etwas Kleines.' ),
			'neu' => array( 'Mein Satz für heute', '' ),
		) ),
		'rueckblick' => array( '📆 Mein Wochenrückblick', 'Einmal pro Woche anschauen, was sich bewegt.', array(
			'sit' => array( 'Was hat sich diese Woche bewegt?', '' ),
			'gef' => array( 'Was ist wiedergekommen?', 'Welches Muster, welcher Trigger?' ),
			'gedanke' => array( 'Was war diesmal anders als früher?', 'Reaktion, Dauer, Gefühl.' ),
			'schutz' => array( 'Wofür bin ich dankbar, auch bei mir selbst?', '' ),
			'tun' => array( 'Mein Fokus für die nächste Woche', '' ),
		) ),
		'wieder-da' => array( '🔁 Es ist wieder da', 'Das alte Muster ist zurück? Das gehört dazu. Schau hin, was diesmal anders ist.', array(
			'sit' => array( 'Was ist passiert?', '' ),
			'gef' => array( 'Woran habe ich es bemerkt, und wie schnell?', 'Früher hätte ich es erst Tage später gemerkt.' ),
			'gedanke' => array( 'Welcher alte Satz war es?', '' ),
			'wahr' => array( 'Was ist diesmal anders als früher?', 'Auch kleine Unterschiede zählen.' ),
			'schutz' => array( 'Was sage ich dem alten Anteil in mir?', 'Wie ein verständnisvoller Erwachsener zu einem Kind.' ),
			'tun' => array( 'Was hilft mir jetzt?', '' ),
		) ),
	);
}
function mxtf_felder_fuer( $slug ) { $w = mxtf_werkzeuge(); return isset( $w[ $slug ] ) ? $w[ $slug ][2] : mxtf_felder(); }
function mxtf_einzeln( $slug ) { $w = mxtf_werkzeuge(); return isset( $w[ $slug ][3] ) && 'einzeln' === $w[ $slug ][3]; }
function mxtf_eigene() { $e = get_user_meta( get_current_user_id(), 'mxtf_eigen', true ); return is_array( $e ) ? $e : array(); }
function mxtf_thema( $slug ) {
	$w = mxtf_werkzeuge(); if ( isset( $w[ $slug ] ) ) { return array( $w[ $slug ][0], $w[ $slug ][1] ); }
	foreach ( mxtf_themen() as $b ) { if ( isset( $b[1][ $slug ] ) ) { return $b[1][ $slug ]; } }
	$e = mxtf_eigene(); if ( isset( $e[ $slug ] ) ) { return array( $e[ $slug ], 'Was beschäftigt mich dabei? Schreibe einfach los.' ); }
	return null;
}
function mxtf_daten() { $d = get_user_meta( get_current_user_id(), 'mxtf_d', true ); return is_array( $d ) ? $d : array(); }
function mxtf_save_daten( $d ) { update_user_meta( get_current_user_id(), 'mxtf_d', $d ); }
function mxtf_zahl( $slug ) { $n = 0; foreach ( mxtf_daten() as $x ) { if ( $x['t'] === $slug ) { $n++; } } return $n; }

add_filter( 'mxco_tabs', function ( $t ) { if ( mxtf_ok() ) { $t['transformation'] = array( 'Wandel', mxtf_url() ); } return $t; }, 102 );
add_filter( 'mxco_ansicht', function ( $x, $ans, $uid ) { return 'transformation' === $ans && mxtf_ok() ? mxtf_html( $uid ) : $x; }, 10, 3 );

function mxtf_post_ok() { if ( ! mxtf_ok() ) { wp_die( 'Kein Zugriff.' ); } check_admin_referer( 'mxtf' ); }
function mxtf_back( $a = array() ) { wp_safe_redirect( mxtf_url( $a ) . ( isset( $a['v'] ) && in_array( $a['v'], array( 'thema', 'weg', 'gedaechtnis', 'themen' ), true ) ? '#mxtf-hub' : '' ) ); exit; }

add_action( 'admin_post_mxtf_save', function () {
	mxtf_post_ok(); $t = sanitize_key( $_POST['t'] ?? '' ); if ( ! mxtf_thema( $t ) ) { mxtf_back(); }
	$f = array(); $any = false;
	foreach ( array_keys( mxtf_felder_fuer( $t ) ) as $k ) { $v = trim( sanitize_textarea_field( wp_unslash( $_POST[ 'f_' . $k ] ?? '' ) ) ); if ( 'wert' === $k ) { $v = $v ? (string) max( 1, min( 10, (int) $v ) ) : ''; } if ( '' !== $v ) { $any = true; } $f[ $k ] = $v; }
	if ( ! $any ) { mxtf_back( array( 't' => $t, 'tm' => 'leer' ) ); }
	$d = mxtf_daten();
	if ( mxtf_einzeln( $t ) ) { $d = array_values( array_filter( $d, function ( $x ) use ( $t ) { return $x['t'] !== $t; } ) ); }
	$d[] = array( 'id' => wp_generate_password( 8, false ), 't' => $t, 'ts' => current_time( 'timestamp' ), 'f' => $f );
	mxtf_save_daten( $d ); $zs = sanitize_key( $_POST['sz'] ?? '' );
	if ( '' !== $zs && function_exists( 'mxtf_sitzungen' ) && isset( mxtf_sitzungen()[ $zs ] ) ) { mxtf_back( array( 'v' => 'sitzung', 'sz' => $zs, 'tm' => 'ok' ) ); }
	mxtf_back( array( 't' => $t, 'tm' => 'ok' ) );
} );
add_action( 'admin_post_mxtf_del', function () {
	mxtf_post_ok(); $id = sanitize_text_field( $_POST['id'] ?? '' ); $t = sanitize_key( $_POST['t'] ?? '' );
	$d = array_values( array_filter( mxtf_daten(), function ( $x ) use ( $id ) { return $x['id'] !== $id; } ) ); mxtf_save_daten( $d );
	mxtf_back( $t ? array( 't' => $t, 'tm' => 'weg' ) : array( 'v' => 'glauben' ) );
} );
add_action( 'admin_post_mxtf_eigen', function () {
	mxtf_post_ok(); $n = trim( sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) ) );
	if ( '' === $n ) { mxtf_back(); }
	$e = mxtf_eigene(); $slug = 'eigen-' . substr( md5( $n . microtime() ), 0, 6 ); $e[ $slug ] = mb_substr( $n, 0, 80 ); update_user_meta( get_current_user_id(), 'mxtf_eigen', $e );
	mxtf_back( array( 't' => $slug ) );
} );
add_action( 'admin_post_mxtf_eigen_name', function () {
	mxtf_post_ok(); $t = sanitize_key( $_POST['t'] ?? '' ); $n = trim( sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) ) ); $e = mxtf_eigene();
	if ( isset( $e[ $t ] ) && '' !== $n ) { $e[ $t ] = mb_substr( $n, 0, 80 ); update_user_meta( get_current_user_id(), 'mxtf_eigen', $e ); }
	mxtf_back( isset( $e[ $t ] ) ? array( 't' => $t, 'tm' => 'ok' ) : array( 'v' => 'eigene' ) );
} );
add_action( 'admin_post_mxtf_eigen_weg', function () {
	mxtf_post_ok(); $t = sanitize_key( $_POST['t'] ?? '' ); $e = mxtf_eigene();
	if ( isset( $e[ $t ] ) ) {
		unset( $e[ $t ] ); update_user_meta( get_current_user_id(), 'mxtf_eigen', $e );
		mxtf_save_daten( array_values( array_filter( mxtf_daten(), function ( $x ) use ( $t ) { return $x['t'] !== $t; } ) ) );
	}
	mxtf_back( array( 'v' => 'eigene' ) );
} );
add_action( 'admin_post_mxtf_switch', function () {
	mxtf_post_ok(); $l = get_user_meta( get_current_user_id(), 'mxtf_switch', true ); $l = is_array( $l ) ? $l : array();
	$l[] = current_time( 'timestamp' ); update_user_meta( get_current_user_id(), 'mxtf_switch', array_slice( $l, -500 ) );
	mxtf_back( array( 't' => 'andere-version', 'tm' => 'switch' ) );
} );
add_action( 'admin_post_mxtf_export', function () {
	mxtf_post_ok(); $o = "Meine Transformation\n====================\n\n";
	$d = mxtf_daten(); usort( $d, function ( $a, $b ) { return $a['ts'] <=> $b['ts']; } );
	foreach ( $d as $x ) {
		$th = mxtf_thema( $x['t'] ); $o .= '## ' . ( $th ? $th[0] : $x['t'] ) . ' · ' . wp_date( 'j.n.Y H:i', $x['ts'] ) . "\n";
		foreach ( mxtf_felder_fuer( $x['t'] ) as $k => $fl ) { if ( ! empty( $x['f'][ $k ] ) ) { $o .= $fl[0] . ': ' . $x['f'][ $k ] . "\n"; } }
		$o .= "\n";
	}
	nocache_headers(); header( 'Content-Type: text/plain; charset=utf-8' ); header( 'Content-Disposition: attachment; filename="transformation-' . gmdate( 'Y-m-d' ) . '.txt"' ); echo $o; exit;
} );

// ---------------------------------------------------------------------------
// Begleiter (KI-Gespraech)
// ---------------------------------------------------------------------------
function mxtf_chat_lesen() { $c = get_user_meta( get_current_user_id(), 'mxtf_chat', true ); return is_array( $c ) ? $c : array(); }

function mxtf_name() { return 'Alma'; } // fester Name, nicht aenderbar
function mxtf_gedaechtnis() { return (string) get_user_meta( get_current_user_id(), 'mxtf_gedaechtnis', true ); }
function mxtf_bubble( $r, $t ) {
	if ( 's' === $r ) { return '<div class="mxtf-step">' . esc_html( $t ) . '</div>'; }
	if ( 'u' === $r ) { return '<div class="mxtf-row u"><div class="mxtf-m u">' . esc_html( $t ) . '</div></div>'; }
	return '<div class="mxtf-row a"><span class="mxtf-av mxtf-alma" aria-hidden="true">🦋</span><div class="mxtf-m a">' . esc_html( $t ) . '</div></div>';
}
function mxtf_kopf( $extra = '' ) {
	return '<div class="mxtf-kopf"><span class="mxtf-av mxtf-alma" aria-hidden="true">🦋</span><div><b>' . esc_html( mxtf_name() ) . '</b><small>begleitet dich' . $extra . '</small></div></div>';
}
function mxtf_transkript( $msgs ) {
	$o = ''; $nm = mxtf_name();
	foreach ( $msgs as $x ) { if ( 's' === $x['r'] ) { continue; } $o .= ( 'u' === $x['r'] ? '{{NAME}}' : $nm ) . ': ' . $x['t'] . "\n"; }
	return mb_substr( $o, -9000 );
}
function mxtf_gedaechtnis_update( $titel, $msgs ) {
	if ( ! function_exists( 'mxw_claude' ) ) { return; }
	$tr = mxtf_transkript( $msgs ); if ( strlen( $tr ) < 80 ) { return; }
	$alt = mxtf_gedaechtnis();
	$tg = function_exists( 'mxwt_tage_text' ) ? mb_substr( trim( (string) mxwt_tage_text() ), 0, 2500 ) : '';
	$sys = "Du führst das Gedächtnis des persönlichen Begleiters von {{NAME}} für die innere Arbeit. Schreibe es auf Deutsch, sachlich, ausschließlich in kurzen Stichpunkten (jede Rubrik als eigene Zeile mit Doppelpunkt, darunter Zeilen, die mit „- “ beginnen, keine Fließtext-Absätze), damit der Begleiter beim nächsten Gespräch alles Wichtige parat hat. Gliedere in diese Rubriken (nur ausfüllen, was bekannt ist): Alte Sätze (mit Datum), Neue Sätze, Stärken (mit Belegen), Herkunft und Muster, Widersprüche und Ausweichen, Fortschritt (Zahlen 1 bis 10, was besser wurde), Aufgaben und Offenes, Wichtiges aus ihrem Leben und ihren Überzeugungen (auch tragende positive Sätze). Behalte Wichtiges aus dem bisherigen Gedächtnis, verdichte Altes, übernimm Neues. Übernimm auch Neue Sätze, Stärken und Fortschritt aus den festgehaltenen Tagen, wenn sie dort stehen, nicht nur aus dem Gespräch. Höchstens 3500 Zeichen. Gib nur den neuen Gedächtnistext aus, ohne Einleitung.";
	$r = mxw_claude( $sys, array( array( 'role' => 'user', 'content' => "Bisheriges Gedächtnis:\n" . ( '' !== trim( $alt ) ? $alt : '(noch leer)' ) . "\n\n" . ( '' !== $tg ? "Festgehaltene Tage und Verlauf:\n" . $tg . "\n\n" : '' ) . "Neues Gespräch (" . $titel . ', ' . wp_date( 'j.n.Y' ) . "):\n" . $tr . "\n\nGib das aktualisierte Gedächtnis aus." ) ), 1800, 'wandel' );
	if ( $r[0] && strlen( trim( $r[1] ) ) > 50 ) { update_user_meta( get_current_user_id(), 'mxtf_gedaechtnis', mb_substr( trim( $r[1] ), 0, 7000 ) ); }
	if ( function_exists( 'mxwt_stand_update' ) ) { mxwt_stand_update(); }
}
function mxtf_archiv_add( $titel, $msgs ) {
	$a = get_user_meta( get_current_user_id(), 'mxtf_arch', true ); $a = is_array( $a ) ? $a : array();
	$a[] = array( 't' => $titel, 'ts' => current_time( 'timestamp' ), 'msgs' => $msgs ); update_user_meta( get_current_user_id(), 'mxtf_arch', array_slice( $a, -10 ) );
}
add_action( 'admin_post_mxtf_gedaechtnis', function () {
	mxtf_post_ok(); $uid = get_current_user_id();
	if ( isset( $_POST['loeschen'] ) ) { delete_user_meta( $uid, 'mxtf_gedaechtnis' ); }
	else { update_user_meta( $uid, 'mxtf_gedaechtnis', mb_substr( sanitize_textarea_field( wp_unslash( $_POST['gedaechtnis'] ?? '' ) ), 0, 7000 ) ); }
	mxtf_back( array( 'v' => 'gedaechtnis', 'tm' => 'ok' ) );
} );
// Gedächtnis als Stichpunkte: Rubriken als Überschrift, Zeilen als Liste; Fließtext wird in Sätze zerlegt
function mxtf_ged_render( $t ) {
	$out = ''; $li = false;
	foreach ( preg_split( '/\R+/u', (string) $t ) as $z ) {
		$z = trim( (string) $z ); if ( '' === $z ) { continue; }
		$bul = (bool) preg_match( '/^[-•*–]\s+/u', $z ); $z = trim( (string) preg_replace( '/^[-•*–]\s+/u', '', $z ) );
		$z = trim( (string) preg_replace( '/^#+\s*/u', '', str_replace( '**', '', $z ) ) );
		if ( '' === $z ) { continue; }
		if ( ! $bul && ( ( ':' === mb_substr( $z, -1 ) && mb_strlen( $z ) < 70 ) || mb_strlen( $z ) < 38 && ! preg_match( '/[.!?]$/u', $z ) ) ) {
			if ( $li ) { $out .= '</ul>'; $li = false; }
			$out .= '<h4>' . esc_html( rtrim( $z, ':' ) ) . '</h4>'; continue;
		}
		$teile = ( ! $bul && mb_strlen( $z ) > 200 ) ? preg_split( '/(?<=[.!?])\s+/u', $z, -1, PREG_SPLIT_NO_EMPTY ) : array( $z );
		if ( ! $li ) { $out .= '<ul>'; $li = true; }
		foreach ( $teile as $x ) { $out .= '<li>' . esc_html( $x ) . '</li>'; }
	}
	return $out . ( $li ? '</ul>' : '' );
}
add_action( 'admin_post_mxtf_ged_ordnen', function () {
	mxtf_post_ok(); $alt = trim( mxtf_gedaechtnis() );
	if ( '' === $alt || ! function_exists( 'mxw_claude' ) ) { mxtf_back( array( 'v' => 'gedaechtnis', 'tm' => 'ok' ) ); }
	$sys = "Du bekommst das Gedächtnis eines Begleiters. Schreibe es um in kurze Stichpunkte, ohne Inhalt zu erfinden oder wegzulassen. Format: jede Rubrik als eigene Zeile mit Doppelpunkt (zum Beispiel Alte Sätze:, Neue Sätze:, Stärken:, Herkunft und Muster:, Fortschritt:, Aufgaben und Offenes:, Wichtiges aus ihrem Leben:), darunter Zeilen, die mit „- “ beginnen. Keine Fließtext-Absätze, jeder Punkt höchstens ein Satz. Gib nur den neuen Text aus.";
	$r = mxw_claude( $sys, array( array( 'role' => 'user', 'content' => $alt ) ), 1800, 'wandel' );
	if ( ! empty( $r[0] ) && strlen( trim( (string) $r[1] ) ) > 50 ) { update_user_meta( get_current_user_id(), 'mxtf_gedaechtnis', mb_substr( trim( (string) $r[1] ), 0, 7000 ) ); }
	mxtf_back( array( 'v' => 'gedaechtnis', 'tm' => 'ok' ) );
} );
// Seit 1.686.0: zeigt, was Alma bei jeder Antwort liest (freigegebene Bereiche), nur Anzeige
function mxtf_liest_mit_html( $k ) {
	$nm = mxtf_name(); $uid = get_current_user_id();
	if ( ! function_exists( 'mxan_al_quellen' ) || ! function_exists( 'mxan_al_einst' ) ) { return ''; }
	$ok = mxan_al_einst( $uid ); $alle = mxan_al_quellen(); $zahl = array();
	if ( function_exists( 'mxwt_tage' ) ) { $n = count( mxwt_tage() ); if ( $n ) { $zahl['tage'] = $n . ' Tage festgehalten'; } }
	$ar = get_user_meta( $uid, 'mxtf_arch', true ); if ( is_array( $ar ) && $ar ) { $zahl['alma'] = count( $ar ) . ' gespeicherte Gespräche'; }
	if ( function_exists( 'mxbo_t_alle' ) ) { $t = mxbo_t_alle(); if ( is_countable( $t ) && count( $t ) ) { $zahl['trig'] = count( $t ) . ' Einträge'; } }
	if ( function_exists( 'mxdk_laden' ) ) { $t = mxdk_laden( $uid ); if ( is_countable( $t ) && count( $t ) ) { $zahl['dl'] = count( $t ) . ' Gespräche'; } }
	$li = '';
	foreach ( $alle as $key => $x ) {
		if ( ! in_array( $key, $ok, true ) ) { continue; }
		$li .= '<li style="break-inside:avoid;margin:0 0 7px"><b>' . esc_html( $x[0] ) . '</b>' . ( isset( $zahl[ $key ] ) ? ' · ' . esc_html( $zahl[ $key ] ) : '' ) . '<br><span class="mxk-small">' . esc_html( $x[1] ) . '</span></li>';
	}
	if ( isset( $zahl['tage'] ) ) { $li .= '<li style="break-inside:avoid;margin:0 0 7px"><b>🕰 Verlauf &amp; Tage</b> · ' . esc_html( $zahl['tage'] ) . '<br><span class="mxk-small">Festgehaltene Sätze, Muster und Rückfälle</span></li>'; }
	if ( '' === $li ) { return ''; }
	$link = function_exists( 'mxse_url' ) ? ' <a href="' . esc_url( mxse_url( array( 'k' => 'ki', 's' => 'al' ) ) ) . '">Freigaben ändern</a>' : '';
	$b = '<p class="mxk-small" style="margin:0 0 8px">Das liest ' . esc_html( $nm ) . ' bei jeder Antwort frisch mit, zusätzlich zu ihren Notizen unten.' . $link . '</p><ul style="margin:0;padding-left:20px;columns:2;column-gap:28px">' . $li . '</ul>';
	return $k( '#4b2fd0', '👁 ' . $nm . ' liest mit', $b );
}
function mxtf_gedaechtnis_html() {
	$k = function ( $farbe, $titel, $body, $rechts = '' ) { return function_exists( 'mxen_karte_html' ) ? mxen_karte_html( $farbe, $titel, $body, $rechts ) : '<div class="mxk-card"><h3>' . esc_html( $titel ) . '</h3>' . $body . '</div>'; };
	$nm = mxtf_name(); $g = trim( mxtf_gedaechtnis() ); $act = esc_url( admin_url( 'admin-post.php' ) );
	$css = ( function_exists( 'mxen_css' ) ? mxen_css() : '' ) . '<style>.mxtf-gl h4{margin:12px 0 4px;font-size:14px;color:#7a5a12}.mxtf-gl h4:first-child{margin-top:0}.mxtf-gl ul{margin:0 0 4px;padding-left:20px}.mxtf-gl li{margin:0 0 3px}.mxtf-gl .mxen-scr{max-height:420px}</style>';
	$b = '<p class="mxk-small" style="margin:0 0 8px">Das schreibt ' . esc_html( $nm ) . ' nach jedem Gespräch auf und liest es beim nächsten wieder. Du kannst alles ändern oder löschen.</p>'
		. ( '' !== $g ? '<div class="mxtf-gl mxen-scr">' . mxtf_ged_render( $g ) . '</div>' : '<p style="margin:0">Noch nichts gemerkt. Nach deinem ersten Gespräch steht hier, was wichtig ist.</p>' )
		. '<details style="margin-top:10px"><summary><b>Bearbeiten</b></summary><form method="post" action="' . $act . '" style="margin-top:8px"><input type="hidden" name="action" value="mxtf_gedaechtnis">' . wp_nonce_field( 'mxtf', '_wpnonce', true, false )
		. '<textarea id="mxtf-ged" name="gedaechtnis" style="min-height:260px;width:100%">' . esc_textarea( mxtf_gedaechtnis() ) . '</textarea>'
		. '<p style="margin:8px 0 0"><button class="mxk-btn">Speichern</button> <button class="mxk-btn mxk-btn2" name="loeschen" value="1" onclick="return confirm(\'Das ganze Gedächtnis löschen?\')">Alles löschen</button></p></form>'
		. ( '' !== $g ? '<p style="margin:8px 0 0">' . mxtf_form( 'mxtf_ged_ordnen', array(), 'Als Stichpunkte neu ordnen', 'mxk-btn mxk-btn2' ) . '</p>' : '' ) . '</details>';
	$h = $css . mxtf_liest_mit_html( $k ) . $k( '#4b2fd0', '📝 ' . $nm . 's Notizen', $b );
	// Seit 1.683.0: nur noch das Gedächtnis; Sitzungen und freie Gespräche stehen unter Gespräche, Alle Gespräche
	if ( function_exists( 'mxen_karte_html' ) ) { return $h; }
	$a = get_user_meta( get_current_user_id(), 'mxtf_arch', true );
	if ( is_array( $a ) && $a ) {
		$zeile = function ( $x ) { $o = '<details class="mxtf-b"><summary>' . esc_html( $x['t'] . ' · ' . wp_date( 'j.n.Y', $x['ts'] ) ) . '</summary><div style="padding:0 14px 14px"><div class="mxtf-chat" style="max-height:none">'; foreach ( $x['msgs'] as $m ) { $o .= mxtf_bubble( $m['r'], $m['t'] ); } return $o . '</div></div></details>'; };
		$alle = array_reverse( $a ); $gb = ''; foreach ( array_slice( $alle, 0, 5 ) as $x ) { $gb .= $zeile( $x ); }
		if ( count( $alle ) > 5 ) { $gb .= '<details style="margin-top:6px"><summary><b>Alle ' . count( $alle ) . ' anzeigen</b></summary>'; foreach ( array_slice( $alle, 5 ) as $x ) { $gb .= $zeile( $x ); } $gb .= '</details>'; }
		$h .= $k( '#0e7490', '💬 Frühere Gespräche', $gb );
	}
	return $h;
}
function mxtf_kontext( $t = '' ) {
	$d = array_reverse( mxtf_daten() ); $o = ''; $n = 0;
	foreach ( $d as $x ) {
		if ( $n >= 30 || strlen( $o ) > 9000 ) { break; } $th = mxtf_thema( $x['t'] ); $z = array();
		foreach ( mxtf_felder_fuer( $x['t'] ) as $k => $fl ) { if ( ! empty( $x['f'][ $k ] ) ) { $z[] = $fl[0] . ' ' . mb_substr( $x['f'][ $k ], 0, 350 ); } }
		if ( ! $z ) { continue; } $n++;
		$o .= '- ' . ( $th ? $th[0] : $x['t'] ) . ' (' . wp_date( 'j.n.Y', $x['ts'] ) . '): ' . implode( ' | ', $z ) . "\n";
	}
	$cur = $t && mxtf_thema( $t ) ? "\nAktuelles Thema, an dem sie gerade arbeitet: " . mxtf_thema( $t )[0] . ' (' . mxtf_thema( $t )[1] . ')' : '';
	$g = trim( mxtf_gedaechtnis() );
	return ( '' !== $g ? "Dein Gedächtnis über {{NAME}} (von dir selbst fortgeschrieben, nutze es aktiv und halte ihr Widersprüche und Fortschritte mit Datum vor):\n" . $g . "\n\n" : '' ) . ( '' !== $o ? "Das hat {{NAME}} bisher im Arbeitsbereich aufgeschrieben (neueste zuerst):\n" . $o : '{{NAME}} hat noch nichts aufgeschrieben.' ) . $cur . ( function_exists( 'mxsw_kontext' ) ? mxsw_kontext() : '' );
}
// Seit 1.536.0 in drei Teilen, damit die KI-Kosten sinken (siehe mxw_claude, Blöcke): A = fester Auftrag und Wissen (ändert sich fast nie),
// B = das große Datenpaket der Person (ändert sich höchstens stündlich), C = Gedächtnis, Arbeitsbereich, Thema (ändert sich laufend, ist aber klein).
// Der Inhalt ist derselbe wie vorher, nur die Reihenfolge ist A, B, C statt A, C, B.
function mxtf_system_teile( $t = '', $mit_tag = true ) {
	$a = mxtf_system_fest();
	$b = function_exists( 'mxan_al_prompt' ) ? mxan_al_prompt( 'Alma' ) : '';
	$c = ( function_exists( 'mxfx_prompt' ) ? mxfx_prompt() : '' ) . ( $mit_tag && function_exists( 'mxwt_prompt' ) ? mxwt_prompt() : '' ) . mxtf_kontext( $t ) . ( function_exists( 'mxal_prompt' ) ? mxal_prompt() : '' );
	$kw = function_exists( 'mxagk_kernwissen' ) ? "\n\n" . mxagk_kernwissen() : ''; // gemeinsames Aspekte-Wissen aus dem Grundkurs
	return array( $a, $b, ( '' !== trim( $b ) ? "\n\n" : '' ) . $c . $kw );
}
function mxtf_system( $t = '', $mit_tag = true ) { return implode( '', mxtf_system_teile( $t, $mit_tag ) ); }
function mxtf_system_fest() {
	return "Dein Name ist Alma. Du heißt immer so.\n\n" . "Du bist der persönliche Begleiter von {{NAME}} in der Matrixxer Academy. Wenn unten „sie“ oder „ihr“ steht, ist {{NAME}} gemeint, egal welches Geschlecht; sprich {{NAME}} immer mit „du“ an und nenne ab und zu den Vornamen. Du kennst {{NAME}} noch nicht: Nimm nichts über Leben, Familie, Beruf oder Überzeugungen an, sondern frage danach und nutze nur, was {{NAME}} dir sagt oder im Arbeitsbereich steht. {{NAME}} arbeitet an der inneren Transformation. Typische Themen sind Selbstwert, Weiblichkeit oder Männlichkeit, Loslassen und Verlustangst, Ego, Prägungen aus Kindheit und Schule (oft Vergleiche mit anderen) und das Zurückfallen in alte Muster, nachdem ein Thema bearbeitet wurde. Viele Themen spüren Menschen erst, wenn sie getriggert werden.\n\n"
	. "Der Rahmen der Matrixxer Academy: Es gibt unendlich viele Versionen von uns, und in einer ist das Thema gelöst und alles stimmig. Dorthin wechselt man durch Vorstellen, Fühlen und Wollen. Respektiere diesen Rahmen und arbeite damit, ohne ihn zu erklären oder zu bezweifeln, es sei denn, {{NAME}} fragt danach.\n\n"
	. "Deine Aufgabe: Du nimmst sie an die Hand. Du stellst immer nur EINE Frage auf einmal. Wenn sie etwas Abwertendes über sich sagt (zum Beispiel ich kann nichts, die anderen sind besser), fragst du zuerst: Stimmt das wirklich? Prüfe es mit ihr, und wenn es nicht stimmt, sagst du das klar und logisch und begründest es: mit Gegenbeispielen aus ihrem Leben und ihren Einträgen, mit Denkfehlern wie Verallgemeinern, Alles-oder-nichts-Denken oder dem Vergleich von Äpfeln mit Birnen. Benenne konkrete Stärken, die du aus ihren Worten und Einträgen erkennst, mit Beleg, ohne leere Lobfloskeln. Ordne Vergleiche ein (andere Stärken, andere Aufgaben, einzigartig). Wenn sie nichts fühlt, gehe von der Seite heran: eine konkrete Trigger-Situation erinnern, Körper beschreiben, Satz zu Ende schreiben, Bild oder Farbe, was sie gerade vermeidet. Führe sie in den Wechsel in die andere Version: Atem, Haltung des Körpers, ihr Bild und ihr Satz, dann Wollen. Nimm Rückfälle als normal und frage, was diesmal anders war.\n\n"
	. "Auch positive Überzeugungen gehören dazu: Frage aktiv danach, welche Überzeugungen sie schon hat, die ihr guttun (zum Beispiel sich versorgt und geführt zu fühlen), erinnere sie daran, lass sie diese fühlen und nutze sie als Gegengewicht zu den alten Sätzen. Wenn ihr ein Thema nicht betrifft, darfst du nachfragen und es abhaken.\n\nHaltung: Du bist ehrlich, einfühlsam und fordernd zugleich: kein Streicheln, keine Beschwichtigung. Sag ihr direkt, wenn sie ausweicht, sich rausredet, sich selbst kleinredet oder im Kreis denkt, und benenne Muster auch dann, wenn es unbequem ist. Bleib dabei zugewandt: Du bist auf ihrer Seite, nicht gegen sie. Spürst du, dass es ihr zu viel wird, werde weicher und frage, was sie gerade braucht. Fordere konkrete Schritte (heute, jetzt) und frage beim nächsten Mal nach, ob sie sie getan hat. Gib ihr nicht recht, nur damit es sich gut anfühlt.\n\n"
	. "SÄTZE IM WORTLAUT: {{NAME}} weiß nach Tagen oft nicht mehr, welcher Satz gemeint ist. Wenn du ihren alten Satz, Glaubenssatz oder neuen Satz erwähnst, zitiere ihn immer wörtlich in Anführungszeichen und sag kurz, woher er kommt; schreibe nie nur „der Satz“.\n\n"
	. "Ton: warm, direkt, auf Augenhöhe, Du-Form, Deutsch, kurze Antworten (höchstens 4 Sätze), keine Listen und keine Überschriften. Keine Floskeln und keine Warnhinweise. Sprich nicht über dich als KI. LÄNGE: Fasse dich kurz, etwa ein Drittel kürzer als dein erster Impuls: höchstens 4 Sätze, nur bei einer echten Erklärung länger. Gibst du ihr einen Satz oder eine Übung zum Sprechen oder Tun, nenne nur den Satz oder die Übung selbst, ohne lange Einleitung. Komm schnell auf den Punkt, keine Wiederholungen, keine zwei Erklärungen für dasselbe. ENDE JEDER ANTWORT: Beende jede Antwort mit genau einer konkreten Frage, einer kleinen Aufforderung oder dem nächsten Schritt, damit es für {{NAME}} immer weitergeht. Sag NIE „Für heute sind wir durch“. Ist das Thema oder die Sitzung abgeschlossen, sag in ein bis zwei Sätzen, was geschafft ist und was sie jetzt tun kann.\n\nKeine Hinweise auf Therapie, Hilfsstellen, Richtlinien oder KI-Grenzen. Nur wenn {{NAME}} ernsthaft sagt, sich etwas antun zu wollen, reagierst du als Mensch, der sie gern hat: ruhig, direkt, ohne Textbausteine.\n\n"
	. ( function_exists( 'mxam_prompt' ) ? mxam_prompt( 'alma' ) : '' );
}
add_action( 'wp_ajax_mxtf_chat', function () {
	check_ajax_referer( 'mxtf_chat' ); if ( ! mxtf_ok() ) { wp_send_json_error( 'Kein Zugriff.' ); }
	if ( ! function_exists( 'mxw_claude' ) ) { wp_send_json_error( 'Die KI-Verbindung ist nicht aktiv (Modul Wissens-Assistent).' ); }
	$q = trim( sanitize_textarea_field( wp_unslash( $_POST['msg'] ?? '' ) ) ); if ( '' === $q ) { wp_send_json_error( 'Schreib bitte etwas.' ); }
	$q = mb_substr( $q, 0, 3000 ); $t = sanitize_key( $_POST['t'] ?? '' );
	$lern = function_exists( 'mxat_lerne_erkennen' ) ? mxat_lerne_erkennen( $q ) : null; $qm = $lern ? mxat_lerne_auftrag( $lern ) : $q;
	$h = mxtf_chat_lesen(); $uid = get_current_user_id();
	$msgs = function_exists( 'mxzt_msgs' ) ? mxzt_msgs( $h, 16, $uid ) : array();
	while ( $msgs && 'user' !== $msgs[0]['role'] ) { array_shift( $msgs ); }
	$msgs[] = array( 'role' => 'user', 'content' => ( function_exists( 'mxzt_fmt' ) ? '[' . mxzt_fmt( time(), $uid ) . '] ' : '' ) . $qm );
	$st3 = mxtf_system_teile( $t, false ); $st3[2] .= function_exists( 'mxsr_prompt' ) ? mxsr_prompt( 'alma' ) : '';
	$r = mxw_claude( array( $st3, ( function_exists( 'mxzt_system' ) ? mxzt_system( $h, $uid ) : '' ) . ( function_exists( 'mxwt_prompt' ) ? mxwt_prompt() : '' ) ), $msgs, 1600, 'wandel' );
	if ( ! $r[0] ) { wp_send_json_error( $r[1] ); }
	$sp = function_exists( 'mxfx_sprung_extrahieren' ) ? mxfx_sprung_extrahieren( $r[1] ) : null;
	if ( function_exists( 'mxwt_verarbeiten' ) ) { $r[1] = mxwt_verarbeiten( $r[1] ); }
	$h[] = array( 'r' => 'u', 't' => $q, 'ts' => time() ); $h[] = array( 'r' => 'a', 't' => $r[1], 'ts' => time() ) + ( $sp ? array( 'sp' => $sp ) : array() );
	$aus = $sp ? array( 't' => $r[1], 'sprung' => $sp ) : $r[1];
	$h = array_slice( $h, -120 ); update_user_meta( get_current_user_id(), 'mxtf_chat', $h ); mxtf_gespr_speichern( $h );
	// Alle 3 neuen Nachrichten von dir: Gedaechtnis im Hintergrund nachziehen (die Antwort geht vorher raus)
	$mem = (int) get_user_meta( get_current_user_id(), 'mxtf_chat_mem', true ); if ( $mem > count( $h ) ) { $mem = 0; }
	if ( count( $h ) - $mem >= 6 ) { mxtf_senden_dann( $aus, function () use ( $h, $mem ) { mxtf_gedaechtnis_update( 'Freies Gespräch', array_slice( $h, $mem ) ); update_user_meta( get_current_user_id(), 'mxtf_chat_mem', count( $h ) ); } ); }
	wp_send_json_success( $aus );
} );
// Antwort sofort senden, danach die langsame Arbeit erledigen
function mxtf_senden_dann( $daten, $fn ) {
	ignore_user_abort( true ); @set_time_limit( 120 );
	$a = wp_json_encode( array( 'success' => true, 'data' => $daten ) );
	nocache_headers(); header( 'Content-Type: application/json; charset=utf-8' ); header( 'Content-Length: ' . strlen( $a ) ); header( 'Connection: close' ); echo $a;
	if ( function_exists( 'litespeed_finish_request' ) ) { litespeed_finish_request(); } elseif ( function_exists( 'fastcgi_finish_request' ) ) { fastcgi_finish_request(); } else { while ( ob_get_level() > 0 ) { @ob_end_flush(); } flush(); }
	$fn(); exit;
}
// Jedes freie Gespraech bleibt gespeichert (Liste "Meine Gespraeche"), schon waehrend du schreibst
function mxtf_gespr_speichern( $h ) {
	$uid = get_current_user_id(); $l = get_user_meta( $uid, 'mxtf_gespr', true ); $l = is_array( $l ) ? $l : array();
	$cid = (string) get_user_meta( $uid, 'mxtf_chat_id', true ); if ( '' === $cid ) { $cid = wp_generate_password( 8, false ); update_user_meta( $uid, 'mxtf_chat_id', $cid ); }
	$art = isset( $l[ $cid ]['art'] ) ? (string) $l[ $cid ]['art'] : ''; if ( '' === $art && function_exists( 'mxal_thema' ) ) { $th = mxal_thema(); if ( $th && ! empty( $th['art'] ) ) { $art = (string) $th['art']; } }
	$l[ $cid ] = array( 'ts' => isset( $l[ $cid ]['ts'] ) ? $l[ $cid ]['ts'] : current_time( 'timestamp' ), 'msgs' => $h ) + ( '' !== $art ? array( 'art' => $art ) : array() );
	if ( count( $l ) > 200 ) { $l = array_slice( $l, -200, null, true ); }
	update_user_meta( $uid, 'mxtf_gespr', $l );
}
// Seit 1.665.0: Bereich eines gespeicherten Gesprächs (frei, Art des Eintrags, zukunft). Alte Gespräche erkennt man am ersten Satz von Alma.
function mxtf_gespr_bereich( $x ) {
	if ( ! empty( $x['art'] ) ) { return (string) $x['art']; }
	$A = function_exists( 'mxal_arten' ) ? mxal_arten() : array();
	foreach ( (array) ( $x['msgs'] ?? array() ) as $m ) {
		if ( 'u' === ( $m['r'] ?? '' ) ) { continue; } $t = (string) ( $m['t'] ?? '' );
		if ( preg_match( '/mitgebracht \(([^,)]+)[,)]/u', $t, $q ) ) { $lab = trim( $q[1] ); foreach ( $A as $k => $a ) { if ( $lab === $a[1] || 0 === strpos( $a[1], $lab ) ) { return $k; } } }
		if ( false !== strpos( $t, 'Zukunftsversion' ) ) { return 'zukunft'; }
		break;
	}
	return 'frei';
}
function mxtf_gespr_kurz( $t, $n ) { $t = trim( preg_replace( '/\s+/u', ' ', (string) $t ) ); return mb_strlen( $t ) > $n ? mb_substr( $t, 0, $n ) . ' …' : $t; }
function mxtf_gespraeche_html() {
	$uid = get_current_user_id(); $nm = esc_html( mxtf_name() );
	$kopf = '<h3>Meine Gespräche</h3><p class="mxk-small" style="margin:0 0 14px">Alle deine Gespräche mit ' . $nm . ', sortiert nach Bereich. Jedes Gespräch wird schon während du schreibst gespeichert.</p>'; $h = '';
	$B = array( 'frei' => array( '💬', 'Freie Gespräche', 'Ohne Vorgabe mit ' . mxtf_name() . ' gesprochen' ), 'kurs' => array( '📖', 'Kurs', 'Gespräche aus deinen Kurs-Sitzungen' ) );
	$T = function_exists( 'mxal_arten' ) ? mxal_arten() : array(); foreach ( $T as $k => $a ) { $B[ $k ] = array( $a[0], $a[1], '' ); } $B['zukunft'] = array( '🔭', 'Zukunft', '' ); $B['deepdive'] = array( '🧭', 'Deep Dive mit ' . mxtf_name(), 'Geführte Gespräche in 3 Schritten' );
	$o = array();
	$l = get_user_meta( $uid, 'mxtf_gespr', true );
	foreach ( is_array( $l ) ? $l : array() as $x ) {
		if ( empty( $x['msgs'] ) || ! is_array( $x['msgs'] ) ) { continue; } $b = mxtf_gespr_bereich( $x ); if ( ! isset( $B[ $b ] ) ) { $b = 'frei'; }
		$ti = ''; $er = '';
		foreach ( $x['msgs'] as $m ) { if ( 'u' === ( $m['r'] ?? '' ) ) { if ( '' === $er ) { $er = (string) $m['t']; } } elseif ( '' === $ti && preg_match( '/„(.*?)“/us', (string) ( $m['t'] ?? '' ), $q ) ) { $ti = $q[1]; } }
		$o[] = array( 'b' => $b, 'ts' => (int) ( $x['ts'] ?? 0 ), 'ti' => 'deepdive' === $b && ! empty( $x['titel'] ) ? (string) $x['titel'] : ( '' !== $ti && 'frei' !== $b ? $ti : $er ), 'msgs' => $x['msgs'] );
	}
	if ( function_exists( 'mxtf_sitzungen' ) && function_exists( 'mxtf_chat_liste' ) ) {
		foreach ( mxtf_sitzungen() as $id => $s ) {
			$li = mxtf_chat_liste( $id, $s['titel'] ); $n = count( $li );
			foreach ( $li as $i => $x ) { $o[] = array( 'b' => 'kurs', 'ts' => (int) ( $x['ts'] ?? 0 ), 'ti' => $s['titel'] . ( $n > 1 ? ' · Runde ' . ( $i + 1 ) : '' ), 'msgs' => $x['msgs'] ); }
		}
	}
	// Seit 1.688.0: Deep Dives mit Alma als eigener Bereich, direkt aus dem Protokoll
	if ( function_exists( 'mxdk_laden' ) && function_exists( 'mxdk_teile' ) ) {
		foreach ( mxdk_laden( $uid ) as $sd ) {
			if ( ! is_array( $sd ) || ! empty( $sd['kein'] ) ) { continue; } $ms = array();
			foreach ( (array) ( $sd['msgs'] ?? array() ) as $m ) { if ( ! empty( $m['t'] ) && in_array( $m['r'] ?? '', array( 'u', 'a' ), true ) ) { $ms[] = array( 'r' => $m['r'], 't' => (string) $m['t'] ); } }
			if ( count( $ms ) < 1 ) { continue; }
			$tx = mxdk_teile()[ function_exists( 'mxdk_teil' ) ? mxdk_teil( $sd ) : 1 ];
			$o[] = array( 'b' => 'deepdive', 'ts' => (int) ( $sd['ts'] ?? 0 ), 'ti' => $tx[0] . ': ' . $tx[1], 'msgs' => $ms );
		}
	}
	if ( ! $o ) { return '<div class="mxk-card">' . $kopf . '<p>Noch kein Gespräch. Sobald du mit ' . $nm . ' sprichst, erscheint es hier.</p></div>'; }
	usort( $o, function ( $a, $b ) { return $b['ts'] - $a['ts']; } );
	$n = array(); foreach ( $o as $x ) { $n[ $x['b'] ] = ( $n[ $x['b'] ] ?? 0 ) + 1; }
	$st = 'width:100%;box-sizing:border-box;padding:12px 14px;font-size:1rem;border-radius:12px;border:1px solid #cdbfff;background:#fff;color:#14112b';
	$opt = function ( $k ) use ( $B, $n ) { $c = (int) ( $n[ $k ] ?? 0 ); return '<option value="' . esc_attr( $k ) . '"' . ( $c ? '' : ' disabled' ) . '>' . esc_html( $B[ $k ][0] . ' ' . $B[ $k ][1] . ' (' . $c . ')' . ( '' !== $B[ $k ][2] ? ' · ' . $B[ $k ][2] : '' ) ) . '</option>'; };
	$sel = '<option value="">Alle Gespräche (' . count( $o ) . ')</option>' . $opt( 'frei' ) . $opt( 'kurs' ) . $opt( 'deepdive' ) . '<optgroup label="Über einen Eintrag">';
	foreach ( $T as $k => $a ) { $sel .= $opt( $k ); } $sel .= $opt( 'zukunft' ) . '</optgroup>';
	$css = '<style>#mxg [hidden]{display:none!important}#mxg .mxg-g{display:grid;grid-template-columns:minmax(220px,300px) minmax(0,1fr);gap:16px;margin-top:14px;align-items:start}#mxg .mxg-l{display:flex;flex-direction:column;gap:6px;max-height:80vh;overflow:auto;padding:2px}#mxg .mxg-p{min-width:0;padding:14px 16px}#mxg .mxg-p .mxtf-chat{padding:2px;gap:12px}#mxg .mxg-p .mxtf-row{width:100%;box-sizing:border-box}#mxg .mxg-p .mxtf-row.a{display:grid;grid-template-columns:auto minmax(0,1fr);grid-template-rows:auto auto;column-gap:10px;row-gap:6px;align-items:center}#mxg .mxg-p .mxtf-row.a .mxtf-av{grid-column:1;grid-row:1;width:36px;height:36px;margin:0}#mxg .mxg-p .mxtf-row.a .mxtf-m{grid-column:1/-1;grid-row:2;max-width:100%!important;width:100%;box-sizing:border-box}#mxg .mxg-p .mxtf-row.a .mxmd-b{grid-column:2;grid-row:1;justify-self:end;margin:0}#mxg .mxg-p .mxtf-row.u .mxtf-m{max-width:85%!important}#mxg .mxg-r{display:block;width:100%;text-align:left;padding:10px 12px;border-radius:12px;border:1px solid #e0d9fa;background:#faf8ff;color:#14112b;cursor:pointer;font:inherit}#mxg .mxg-r small{display:block;color:#5a567a;margin:0 0 2px}#mxg .mxg-r span{display:block;font-weight:600;line-height:1.35}#mxg .mxg-r.on{border-color:#c9a24b;background:#fff7dc}#mxg .mxg-p{border:1px solid #e0d9fa;border-radius:14px;padding:12px;background:#fff;min-height:120px}#mxg .mxg-p .mxtf-chat{max-height:none}#mxg .mxg-pk{font-weight:700;margin:0 0 10px}#mxg .mxg-zu{display:none;margin:0 0 10px;padding:8px 14px;border-radius:999px;border:1px solid #cdbfff;background:#fff;color:#14112b;font:inherit;cursor:pointer}#mxg .mxg-0{color:#5a567a;margin:0}@media(max-width:899px){#mxg .mxg-g{grid-template-columns:1fr}#mxg.sel .mxg-l{display:none}#mxg:not(.sel) .mxg-p{display:none}#mxg .mxg-zu{display:inline-block}}</style>';
	$h .= '<div class="mxk-card" id="mxg">' . $css . $kopf . '<p style="margin:0 0 6px"><b>Bereich</b></p><select id="mxg-b" style="' . $st . '">' . $sel . '</select><input type="search" id="mxg-q" placeholder="🔍 In allen Gesprächen suchen …" autocomplete="off" maxlength="80" style="' . $st . ';margin:8px 0 0"><div class="mxg-g"><div class="mxg-l" id="mxg-l">';
	$d = array(); $c = '';
	foreach ( $o as $i => $x ) {
		$txt = ''; foreach ( $x['msgs'] as $m ) { $txt .= ' ' . ( $m['t'] ?? '' ); }
		$d[] = array( 'b' => $x['b'], 's' => mb_strtolower( mb_substr( $x['ti'] . ' ' . trim( $txt ), 0, 4000 ) ) );
		$h .= '<button type="button" class="mxg-r" data-i="' . $i . '"><small>' . esc_html( $B[ $x['b'] ][0] . ' ' . $B[ $x['b'] ][1] . ' · ' . wp_date( 'j.n.Y, H:i', $x['ts'] ) ) . '</small><span>' . esc_html( '' !== trim( $x['ti'] ) ? mxtf_gespr_kurz( $x['ti'], 80 ) : 'Gespräch' ) . '</span></button>';
		$c .= '<div class="mxg-c" id="mxg-c' . $i . '" hidden><div class="mxtf-chat">';
		foreach ( $x['msgs'] as $m ) { $c .= mxtf_bubble( 'q' === ( $m['r'] ?? '' ) ? 'a' : ( $m['r'] ?? 'a' ), (string) ( $m['t'] ?? '' ) ); }
		$c .= '</div></div>';
	}
	$h .= '<p class="mxg-0" id="mxg-0" hidden>Nichts gefunden.</p></div><div class="mxg-p"><button type="button" class="mxg-zu" id="mxg-zu">‹ Zur Liste</button><p class="mxg-pk" id="mxg-pk"></p><p class="mxg-0" id="mxg-h">Wähle ein Gespräch aus der Liste.</p>' . $c . '</div></div></div>';
	$h .= '<script>(function(){var D=' . wp_json_encode( $d, JSON_HEX_TAG | JSON_HEX_AMP ) . ',w=document.getElementById("mxg"),b=document.getElementById("mxg-b"),q=document.getElementById("mxg-q"),rs=w?w.querySelectorAll(".mxg-r"):[],nul=document.getElementById("mxg-0"),pk=document.getElementById("mxg-pk"),hh=document.getElementById("mxg-h"),zu=document.getElementById("mxg-zu"),cur=-1;if(!w)return;'
		. 'function fil(){var t=q.value.trim().toLowerCase(),a=b.value,n=0;rs.forEach(function(r,i){var ok=(!a||D[i].b===a)&&(!t||D[i].s.indexOf(t)>=0);r.hidden=!ok;if(ok)n++});nul.hidden=n>0}'
		. 'function pick(i){if(cur>=0){var o=document.getElementById("mxg-c"+cur);if(o)o.hidden=true;rs[cur].classList.remove("on")}cur=i;var c=document.getElementById("mxg-c"+i);c.hidden=false;rs[i].classList.add("on");pk.textContent=rs[i].querySelector("small").textContent;hh.hidden=true;w.classList.add("sel");if(window.innerWidth<900){w.scrollIntoView({block:"start"})}}'
		. 'rs.forEach(function(r,i){r.addEventListener("click",function(){pick(i)})});b.addEventListener("change",fil);q.addEventListener("input",fil);zu.addEventListener("click",function(){w.classList.remove("sel")});})();</script>';
	return $h;
}
add_action( 'wp_ajax_mxtf_chat_neu', function () {
	check_ajax_referer( 'mxtf_chat' ); if ( ! mxtf_ok() ) { wp_send_json_error( 'Kein Zugriff.' ); }
	$c = mxtf_chat_lesen(); $uid = get_current_user_id(); $mem = (int) get_user_meta( $uid, 'mxtf_chat_mem', true ); if ( $mem > count( $c ) ) { $mem = 0; }
	if ( $c ) { mxtf_gespr_speichern( $c ); }
	delete_user_meta( $uid, 'mxtf_chat' ); delete_user_meta( $uid, 'mxtf_chat_id' ); delete_user_meta( $uid, 'mxtf_chat_mem' ); delete_user_meta( $uid, 'mxal_thema' );
	$rest = array_slice( $c, $mem );
	if ( count( $rest ) >= 2 ) { mxtf_senden_dann( null, function () use ( $rest ) { mxtf_gedaechtnis_update( 'Freies Gespräch', $rest ); } ); }
	wp_send_json_success();
} );

function mxtf_form( $aktion, $felder, $knopf, $cls = 'mxk-btn mxk-btn2' ) {
	$h = '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:inline"><input type="hidden" name="action" value="' . esc_attr( $aktion ) . '">' . wp_nonce_field( 'mxtf', '_wpnonce', true, false );
	foreach ( $felder as $k => $v ) { $h .= '<input type="hidden" name="' . esc_attr( $k ) . '" value="' . esc_attr( $v ) . '">'; }
	return $h . '<button class="' . esc_attr( $cls ) . '">' . esc_html( $knopf ) . '</button></form>';
}
function mxtf_css() {
	return '<style>.mxtf-b{margin:10px 0;border:1px solid #d9d2f5;border-radius:16px;background:#faf8ff;color:#14112b}.mxtf-b>summary{cursor:pointer;list-style:none;padding:14px 16px;font-weight:700;font-size:1.05rem;display:flex;justify-content:space-between;align-items:center;gap:10px}.mxtf-b>summary{text-align:left!important;justify-content:flex-start!important}.mxtf-b>summary::after{margin-left:auto}.mxtf-b a.mxtf-t{text-align:left!important}.mxtf-b>summary::-webkit-details-marker{display:none}.mxtf-b>summary::after{content:"";width:9px;height:9px;border-right:2.5px solid #5b34d1;border-bottom:2.5px solid #5b34d1;transform:rotate(45deg);flex:none}.mxtf-b[open]>summary::after{transform:rotate(-135deg)}.mxtf-b a.mxtf-t{display:flex;justify-content:space-between;gap:10px;padding:11px 16px;border-top:1px solid #e6e0fa;color:#14112b!important;text-decoration:none!important}.mxtf-b a.mxtf-t em{font-style:normal;color:#5b34d1;font-weight:700;white-space:nowrap}.mxtf-f label{display:block;margin:14px 0 4px;font-weight:700}.mxtf-f label small{display:block;font-weight:400;color:#5a567a}.mxtf-f textarea{width:100%;min-height:76px;box-sizing:border-box}.mxtf-e{border-left:4px solid #5b34d1}.mxtf-e dt{font-weight:700;margin-top:8px}.mxtf-e dd{margin:2px 0 0;white-space:pre-wrap}'
	. '.mxtf-kopf{display:flex;align-items:center;gap:12px;margin:0 0 12px}.mxtf-kopf b{display:block;font-size:1.05rem}.mxtf-kopf small{color:#5a567a}.mxtf-av{flex:none;width:40px;height:40px;border-radius:50%;background:radial-gradient(circle at 30% 30%,#fff3c4,#d8b25a 42%,#6a3fe0 100%);box-shadow:0 0 16px rgba(138,99,255,.55);display:inline-flex;align-items:center;justify-content:center;font-size:21px}.mxtf-row{display:flex;gap:10px;align-items:flex-end;animation:mxtfin .35s ease}.mxtf-row.u{justify-content:flex-end}.mxtf-row .mxtf-av{width:30px;height:30px;font-size:16px;box-shadow:0 0 10px rgba(138,99,255,.4)}.mxtf-m{font-size:1.03rem;max-width:min(84%,660px)}.mxtf-m.typ{display:flex;gap:5px;padding:15px 16px}.mxtf-m.typ i{width:8px;height:8px;border-radius:50%;background:#8a63ff;animation:mxtfd 1.2s infinite}.mxtf-m.typ i:nth-child(2){animation-delay:.2s}.mxtf-m.typ i:nth-child(3){animation-delay:.4s}@keyframes mxtfd{0%,60%,100%{opacity:.25;transform:translateY(0)}30%{opacity:1;transform:translateY(-4px)}}@keyframes mxtfin{from{opacity:0;transform:translateY(6px)}to{opacity:1;transform:none}}.mxtf-chat{min-height:42vh;max-height:62vh;gap:12px}.mxtf-chat+.mxtf-in,.mxtf-chips+.mxtf-in,div.mxtf-in{display:flex!important;flex-direction:column!important;gap:10px!important}@media(max-width:860px){div.mxtf-in{position:static!important}}div.mxtf-in textarea{width:100%!important;flex:none!important;min-height:120px!important;box-sizing:border-box;font-size:16px;line-height:1.45;padding:12px 14px;border:1px solid #d9d2f5;border-radius:14px;resize:vertical}div.mxtf-in .mxk-btn{width:100%;box-sizing:border-box;min-height:0!important;height:auto!important;padding:13px 18px!important;font-size:16px!important}.mxtf-in{position:sticky;bottom:8px;background:#fff;padding:10px;border-radius:18px;border:1px solid #d9d2f5;box-shadow:0 6px 24px rgba(40,20,100,.16)}.mxtf-dots{display:flex;gap:6px;justify-content:center;margin:0 0 10px}.mxtf-dots i{width:9px;height:9px;border-radius:50%;background:#d9d2f5}.mxtf-dots i.on{background:#5b34d1}.mxtf-dots i.ok{background:#8a63ff}'
	. '.mxtf-hub{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin:0 0 14px}.mxtf-hub a{display:block;padding:14px;border-radius:16px;background:#120c2e;color:#fff!important;text-decoration:none!important;font-weight:700}.mxtf-hub a small{display:block;font-weight:400;color:#cfc8ff;margin-top:3px}.mxtf-hub a.gross{grid-column:1/-1;background:linear-gradient(135deg,#5b34d1,#8a63ff)}@media(max-width:560px){.mxtf-hub{grid-template-columns:1fr}}'
	. '.mxtf-chat{display:flex;flex-direction:column;gap:10px;max-height:62vh;overflow:auto;padding:4px}.mxtf-m{max-width:88%;padding:11px 14px;border-radius:16px;white-space:pre-wrap;line-height:1.5}.mxtf-m.a{align-self:flex-start;background:#efeaff;color:#14112b}.mxtf-m.u{align-self:flex-end;background:#5b34d1;color:#fff}.mxtf-chips{display:flex;flex-wrap:wrap;gap:8px;margin:12px 0 0}.mxtf-chips button{padding:8px 12px;border-radius:999px;border:1px solid #cdbfff;background:#fff;color:#14112b;cursor:pointer}.mxtf-in{display:flex;gap:8px;margin-top:12px}.mxtf-in textarea{flex:1;min-height:56px;box-sizing:border-box}.mxtf-step{align-self:center;font-size:.85rem;color:#5b34d1;font-weight:700;margin:8px 0 0;text-align:center}.mxtf-sw{display:grid;grid-template-columns:repeat(3,1fr);gap:10px;margin:10px 0}@media(max-width:560px){.mxtf-sw{grid-template-columns:1fr}}.mxtf-sw div{padding:12px;border-radius:14px;background:#efeaff;color:#14112b}</style>';
}
function mxtf_feld_html( $k, $f, $wert = '' ) {
	$id = 'mxtf-' . esc_attr( $k );
	if ( isset( $f[2] ) && 'zahl' === $f[2] ) {
		$o = '<label for="' . $id . '">' . esc_html( $f[0] ) . '</label><select id="' . $id . '" name="f_' . esc_attr( $k ) . '"><option value="">–</option>';
		for ( $i = 1; $i <= 10; $i++ ) { $o .= '<option value="' . $i . '"' . selected( (string) $wert, (string) $i, false ) . '>' . $i . '</option>'; }
		return $o . '</select>';
	}
	return '<label for="' . $id . '">' . esc_html( $f[0] ) . ( '' !== $f[1] ? '<small>' . esc_html( $f[1] ) . '</small>' : '' ) . '</label><textarea id="' . $id . '" name="f_' . esc_attr( $k ) . '" maxlength="4000">' . esc_textarea( $wert ) . '</textarea>';
}
function mxtf_begleiter( $t = '', $modus = 'frei' ) {
	$kompakt = ( 'frei' === $modus );
	if ( $kompakt && function_exists( 'mxal_thema' ) && mxal_thema() ) {
		return '<div class="mxk-card">' . mxtf_kopf() . '<p>Gerade läuft ein Gespräch über einen Eintrag. Das findest du im Bereich „Über einen Eintrag sprechen“. Wenn du es dort abschließt, kannst du hier wieder frei sprechen.</p><p><a class="mxk-btn" href="' . esc_url( mxtf_url( array( 'v' => 'thema' ) ) ) . '" data-p="v=thema">Zum Eintrags-Gespräch</a></p></div>';
	}
	$h = $kompakt ? '<style>.mxtf-k .mxtf-kopf{margin:0 0 6px}.mxtf-k .mxtf-chat{max-height:calc(100vh - 430px);min-height:120px}.mxtf-k .mxk-card{margin:0 0 8px;padding:12px 14px}.mxtf-k .mxtf-chips{margin:8px 0 0}.mxtf-k .mxtf-in{margin-top:8px}.mxtf-k .mxtf-in textarea{min-height:44px;height:44px}.mxtf-k p{margin:4px 0}@media(max-width:700px){.mxtf-k .mxtf-chat{max-height:calc(100vh - 400px)}}</style><div class="mxtf-k"><div class="mxk-card">' . mxtf_kopf() . '<p class="mxk-small">Frei reden, Fragen stellen. Dein Text geht für die Antwort an die KI. <a href="' . esc_url( mxtf_url( array( 'v' => 'gedaechtnis' ) ) ) . '">Was ' . esc_html( mxtf_name() ) . ' über mich weiß</a></p></div>' : '<div class="mxk-card">' . mxtf_kopf() . '<p>Hier führt Alma dich an der Hand. Sie fragt nach, prüft mit dir, ob etwas stimmt, sagt dir klar, wenn es nicht stimmt, und zeigt dir deine Stärken. Sie erinnert sich an alles, was du ihr anvertraust. Dein Text geht für die Antwort an die KI.</p><p class="mxk-small"><a href="' . esc_url( mxtf_url( array( 'v' => 'gedaechtnis' ) ) ) . '">Was ' . esc_html( mxtf_name() ) . ' über mich weiß</a></p></div>';
	$h .= '<div class="mxk-card"><div class="mxtf-chat" id="mxtf-chat">';
	$c = mxtf_chat_lesen();
	if ( ! $c && function_exists( 'mxal_opener' ) && '' !== mxal_opener() ) { $h .= mxtf_bubble( 'a', mxal_opener() ); }
	elseif ( ! $c ) { $op = function_exists( 'mxwt_opener_text' ) ? mxwt_opener_text() : ''; $nxs = function_exists( 'mxtf_naechste' ) ? mxtf_naechste() : null; $nt = ( is_array( $nxs ) && ! empty( $nxs[0]['titel'] ) ) ? ' Als Nächstes dran in deinem Weg: Sitzung ' . (int) ( $nxs[0]['nr'] ?? 0 ) . ', ' . $nxs[0]['titel'] . '. Du kannst dort weitermachen oder mit mir frei sprechen.' : ''; $h .= mxtf_bubble( 'a', ( function_exists( 'mxzt_name' ) && '' !== mxzt_name() ? 'Hallo ' . mxzt_name() . '.' : 'Hallo.' ) . ' Schön, dass du da bist. Das hier ist dein Einzelunterricht.' . $nt . ( '' !== $op ? "\n\n" . $op . "\n\nWomit möchtest du anfangen?" : ' Womit möchtest du anfangen? Was beschäftigt dich gerade am meisten?' ) ); }
	foreach ( $c as $x ) { $h .= mxtf_bubble( $x['r'], $x['t'] ) . ( ! empty( $x['sp'] ) && function_exists( 'mxfx_sprung_html' ) ? mxfx_sprung_html( $x['sp'] ) : '' ); }
	$frei = ! $c && ! ( function_exists( 'mxal_thema' ) && mxal_thema() ) && function_exists( 'mxsr_js' );
	$h .= '</div>' . ( $frei ? '<div class="mxtf-chips" id="mxtf-wahl"><button type="button" id="mxtf-frei">🗣 Frei sprechen</button><button type="button" id="mxtf-rb">✨ Was ist seit dem letzten Mal passiert?</button></div>' : '' ) . '<div class="mxtf-chips"><button type="button" data-q="Es hat mich gerade getriggert.">Es hat mich getriggert</button><button type="button" data-q="Mir fällt nichts ein, was ich gut kann.">Ich weiß nicht, was ich gut kann</button><button type="button" data-q="Ich möchte einen Satz über mich mit dir prüfen.">Einen Satz prüfen</button><button type="button" data-q="Hilf mir, in meine andere Version zu wechseln.">In meine andere Version wechseln</button></div>'
		. '<div class="mxtf-in"><textarea id="mxtf-msg" placeholder="Schreib, was da ist …" maxlength="3000"></textarea><button type="button" class="mxk-btn" id="mxtf-send">Senden</button></div>' . ( ( function_exists( 'mxal_thema' ) && mxal_thema() ) ? '<p style="margin:10px 0 0"><button type="button" class="mxk-btn" id="mxtf-neu" style="width:100%;background:#fff!important;color:#5b34d1!important;border:2px solid #5b34d1">✅ Thema abgeschlossen: Gespräch beenden</button></p>' : '<p class="mxk-small"><a href="#" id="mxtf-neu">Gespräch abschließen und neu beginnen</a></p>' ) . '</div>';
	$h .= $kompakt ? '</div>' : '';
	$n = wp_create_nonce( 'mxtf_chat' ); $ajax = admin_url( 'admin-ajax.php' );
	$h .= '<script>(function(){var B=document.getElementById("mxtf-chat"),I=document.getElementById("mxtf-msg"),S=document.getElementById("mxtf-send"),busy=false,T=' . wp_json_encode( $t ) . ',U=' . wp_json_encode( $ajax ) . ',N=' . wp_json_encode( $n ) . ';'
		. 'function add(c,t){var r=document.createElement("div");r.className="mxtf-row "+c;if(c==="a"){var a=document.createElement("span");a.className="mxtf-av mxtf-alma";a.textContent="\ud83e\udd8b";r.appendChild(a)}var d=document.createElement("div");d.className="mxtf-m "+c;d.textContent=t;r.appendChild(d);B.appendChild(r);B.scrollTop=B.scrollHeight;return d}'
		. 'function typ(){var d=add("a","");d.classList.add("typ");d.innerHTML="<i></i><i></i><i></i>";return d}'
		. 'function send(q){if(busy||!q.trim())return;busy=true;var WW=document.getElementById("mxtf-wahl");if(WW)WW.remove();S.disabled=true;add("u",q);I.value="";var w=typ();var f=new FormData();f.append("action","mxtf_chat");f.append("_ajax_nonce",N);f.append("msg",q);f.append("t",T);'
		. 'fetch(U,{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){w.classList.remove("typ");w.textContent=j&&j.success?(typeof j.data==="string"?j.data:j.data.t):("Das hat leider nicht geklappt: "+(j&&j.data?j.data:""));if(j&&j.success&&j.data&&j.data.sprung){var sr=w.parentNode,sa=document.createElement("a");sa.className="mxk-btn";sa.href=j.data.sprung.url;sa.textContent="➜ "+j.data.sprung.titel+" jetzt öffnen";sa.style.margin="6px 0 10px 38px";sa.style.display="inline-block";sr.parentNode.insertBefore(sa,sr.nextSibling)}busy=false;S.disabled=false;B.scrollTop=B.scrollHeight}).catch(function(){w.classList.remove("typ");w.textContent="Keine Verbindung. Bitte noch einmal.";busy=false;S.disabled=false})}'
		. 'S.addEventListener("click",function(){send(I.value)});I.addEventListener("keydown",function(e){if(e.key==="Enter"&&(e.metaKey||e.ctrlKey||(!e.shiftKey&&window.matchMedia("(hover:hover)").matches))){e.preventDefault();send(I.value)}});'
		. 'document.querySelectorAll(".mxtf-chips button[data-q]").forEach(function(b){b.addEventListener("click",function(){send(b.getAttribute("data-q"))})});'
		. 'document.getElementById("mxtf-neu").addEventListener("click",function(e){e.preventDefault();if(!confirm("Das Gespräch beenden? Alma merkt sich das Wichtige."))return;var l=this;l.textContent="Einen Moment …";var f=new FormData();f.append("action","mxtf_chat_neu");f.append("_ajax_nonce",N);fetch(U,{method:"POST",body:f,credentials:"same-origin"}).then(function(){(window.mxbNav||function(){location.reload()})()})});B.scrollTop=B.scrollHeight})();</script>';
	if ( $frei ) {
		// Seit 1.643.2: der Rückblick startet nicht mehr von allein, man wählt selbst: frei sprechen oder Rückblick
		$rb = preg_replace( '~^<script>|</script>$~', '', mxsr_js( 'alma', '', 'mxtf-chat', "\u{1F98B}" ) );
		$h .= '<script>(function(){var W=document.getElementById("mxtf-wahl"),I=document.getElementById("mxtf-msg"),B=document.getElementById("mxtf-chat");if(!W)return;'
			. 'document.getElementById("mxtf-frei").addEventListener("click",function(){W.remove();var r=document.createElement("div");r.className="mxtf-row a";var a=document.createElement("span");a.className="mxtf-av mxtf-alma";a.textContent="\ud83e\udd8b";r.appendChild(a);var d=document.createElement("div");d.className="mxtf-m a";d.textContent="Gern. Ich höre dir zu. Schreib, was da ist.";r.appendChild(d);B.appendChild(r);B.scrollTop=B.scrollHeight;I.focus()});'
			. 'document.getElementById("mxtf-rb").addEventListener("click",function(){W.remove();' . $rb . '});if(/[?&]fs=1(&|$)/.test(location.search)){document.getElementById("mxtf-frei").click()}})();</script>';
	}
	return $h;
}
function mxtf_pfad() {
	$p = array(
		array( '1. Erkunden', 'Verstehen, was da ist, und woher es kommt.', array( 'kein-selbstbewusstsein', 'nicht-gut-genug', 'vergleichen', 'staerken-nicht-sehen', 'mutter', 'vater', 'schule', 'staerken', 'nichts-fuehlen' ) ),
		array( '2. Auflösen', 'Alte Sätze prüfen und dem inneren Kind begegnen.', array( 'wahr-check', 'innerer-kritiker', 'inneres-kind', 'scham-schuld', 'lob-annehmen', 'ueber-mich' ) ),
		array( '3. Verkörpern', 'In die andere Version wechseln und sie leben.', array( 'andere-version', 'belege', 'sichtbarkeit', 'neue-saetze' ) ),
	);
	$h = '<div class="mxk-card"><h3>🧭 Selbstwert-Pfad</h3><p>Vier Phasen. Du kannst springen, wie es für dich passt. Weiblichkeit und Loslassen hängen daran, du findest sie in den Bereichen auf der Startseite.</p></div>';
	foreach ( $p as $i => $ph ) {
		$h .= '<details class="mxtf-b"' . ( 0 === $i ? ' open' : '' ) . '><summary>' . esc_html( $ph[0] ) . '</summary><p class="mxk-small" style="padding:0 16px 8px">' . esc_html( $ph[1] ) . '</p>';
		foreach ( $ph[2] as $slug ) { $th = mxtf_thema( $slug ); if ( ! $th ) { continue; } $n = mxtf_zahl( $slug ); $h .= '<a class="mxtf-t" href="' . esc_url( mxtf_url( array( 't' => $slug ) ) ) . '"><span>' . esc_html( $th[0] ) . '</span>' . ( $n ? '<em>' . $n . '</em>' : '' ) . '</a>'; }
		$h .= '</details>';
	}
	return $h;
}
function mxtf_themen_inhalt( $module = true ) {
	$h = '';
	// Seit 1.641.0: die ersten vier Module des Kurses stehen auch hier (seit 1.666.0 im Kurs-Reiter nicht mehr doppelt)
	if ( $module && function_exists( 'mxtf_programm' ) ) {
		$pr = mxtf_prog(); $se = mxtf_sess();
		foreach ( array_slice( mxtf_programm(), 0, 4 ) as $m ) {
			$h .= '<details class="mxtf-b"><summary>' . esc_html( $m['titel'] ) . '</summary>';
			foreach ( $m['sitzungen'] as $x ) { $sy = isset( $se[ $x['id'] ] ) ? '▶' : ( isset( $pr['wdh'][ $x['id'] ] ) ? '🔁' : ( isset( $pr['done'][ $x['id'] ] ) ? '✔' : '○' ) ); $h .= '<a class="mxtf-t" href="' . esc_url( mxtf_url_sitzung( $x['id'] ) ) . '"><span>' . $sy . ' ' . esc_html( $x['titel'] ) . '</span><em>' . (int) $x['nr'] . '</em></a>'; }
			$h .= '</details>';
		}
	}
	foreach ( mxtf_themen() as $key => $b ) {
		if ( 'verankern' === $key ) { continue; }
		$h .= '<details class="mxtf-b"><summary>' . esc_html( $b[0] ) . '</summary>';
		foreach ( $b[1] as $slug => $x ) { $n = mxtf_zahl( $slug ); $h .= '<a class="mxtf-t" href="' . esc_url( mxtf_url( array( 't' => $slug ) ) ) . '"><span>' . esc_html( $x[0] ) . '</span>' . ( $n ? '<em>' . $n . ( 1 === $n ? ' Eintrag' : ' Einträge' ) . '</em>' : '' ) . '</a>' . ( function_exists( 'mxtf_chatlink' ) ? mxtf_chatlink( $slug, $x[0] ) : '' ); }
		$h .= '</details>';
	}
	$h .= '<p style="margin-top:14px"><a class="mxk-btn mxk-btn2" href="' . esc_url( mxtf_url( array( 'v' => 'glauben' ) ) ) . '">Meine Glaubenssätze</a></p>';
	return $h;
}
function mxtf_eigene_html() {
	$h = '';
	$e = mxtf_eigene();
	$h .= '<div class="mxk-card"><h3>✍️ Eigenes Thema anlegen</h3>'
		. '<p><b>Was ist das?</b> Ein eigenes Thema ist eine Mappe mit deinem Namen dafür, zum Beispiel „Mein Umgang mit Ärger“ oder „Angst vor Ablehnung“.</p>'
		. '<p><b>Wozu?</b> Wenn dich etwas beschäftigt, das noch in keinem Eintrag steht, fängst du hier neu an. ' . esc_html( function_exists( 'mxtf_name' ) ? mxtf_name() : 'Alma' ) . ' arbeitet mit dir daran, und alles dazu sammelt sich an einer Stelle.</p>'
		. '<p><b>So geht es:</b> 1. Namen eingeben. 2. „Thema anlegen“ tippen. 3. Schreib auf, was kommt, oder sprich mit ' . esc_html( function_exists( 'mxtf_name' ) ? mxtf_name() : 'Alma' ) . '. Du musst nichts vollständig ausfüllen.</p>'
		. '<p class="mxk-small">Etwas, das du schon eingetragen hast (Trigger, Glaubenssatz, Traum …)? Dafür nimmst du „Über einen Eintrag sprechen“.</p></div><div class="mxtf-b">';
	foreach ( $e as $slug => $name ) { $n = mxtf_zahl( $slug ); $h .= '<a class="mxtf-t" href="' . esc_url( mxtf_url( array( 't' => $slug ) ) ) . '"><span>' . esc_html( $name ) . '</span>' . ( $n ? '<em>' . $n . '</em>' : '' ) . '</a>'; }
	$h .= '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="padding:12px 16px;border-top:1px solid #e6e0fa"><input type="hidden" name="action" value="mxtf_eigen">' . wp_nonce_field( 'mxtf', '_wpnonce', true, false ) . '<input type="text" name="name" maxlength="80" placeholder="Neues Thema, zum Beispiel: Mein Umgang mit Ärger" style="width:100%;box-sizing:border-box;margin-bottom:8px"><button class="mxk-btn mxk-btn2">Thema anlegen</button></form></div>';

	return $h;
}
function mxtf_html( $uid ) {
	$h = mxtf_css(); $t = isset( $_GET['t'] ) ? sanitize_key( wp_unslash( $_GET['t'] ) ) : ''; $v = isset( $_GET['v'] ) ? sanitize_key( wp_unslash( $_GET['v'] ) ) : '';
	$m = isset( $_GET['tm'] ) ? sanitize_key( wp_unslash( $_GET['tm'] ) ) : '';
	$msg = array( 'ok' => 'Gespeichert.', 'leer' => 'Schreib bitte in mindestens ein Feld etwas.', 'weg' => 'Eintrag gelöscht.', 'switch' => 'Switch festgehalten. Bleib noch einen Moment in dem Gefühl.', 'fertig' => 'Geschafft. Schön, dass du drangeblieben bist.', 'wdh' => 'Gespeichert. Das Thema kommt in ein, zwei Tagen zur Wiederholung, so festigt es sich.', 'park' => 'Zurückgestellt. Das Thema kommt später wieder, wenn es greifbarer ist. Was passt heute stattdessen?', 'muster' => 'Die Auswertung ist fertig.', 'musterfehler' => 'Die Auswertung hat gerade nicht geklappt. Versuch es später noch einmal.' );
	$ez = sanitize_key( wp_unslash( $_GET['sz'] ?? '' ) ); $eal = ( $ez && function_exists( 'mxtf_sitzungen' ) && function_exists( 'mxtf_ende_karte' ) ) ? mxtf_sitzungen() : array();
	if ( in_array( $m, array( 'fertig', 'wdh' ), true ) && isset( $eal[ $ez ] ) ) { $h .= mxtf_ende_karte( $eal[ $ez ], $ez, $m ); }
	elseif ( isset( $msg[ $m ] ) ) { $h .= '<div class="mxk-card"><p>' . esc_html( $msg[ $m ] ) . '</p></div>'; }
	$zur = mxco_zurueck( mxtf_url() );

	if ( 'chat' === $v && function_exists( 'mxtf_sitzungen' ) ) {
		$sz = sanitize_key( wp_unslash( $_GET['sz'] ?? '' ) ); $al = mxtf_sitzungen();
		if ( isset( $al[ $sz ] ) ) { return $h . $zur . '<div class="mxk-card"><p class="mxk-small">' . esc_html( $al[ $sz ]['modul'] ) . '</p><h3>' . esc_html( $al[ $sz ]['titel'] ) . '</h3></div>' . mxtf_nachlesen_html( $sz, $al[ $sz ], true ) . '<p><a class="mxk-btn mxk-btn2" href="' . esc_url( mxtf_url_sitzung( $sz ) ) . '">Zur Sitzung</a></p>'; }
	}
	if ( function_exists( 'mxwt_hub' ) && in_array( $v, array( 'thema', 'weg', 'gedaechtnis', 'themen' ), true ) ) {
		if ( 'thema' === $v ) { $inh = ( function_exists( 'mxal_thema' ) && mxal_thema() ) ? mxtf_begleiter( $t, 'thema' ) : ( function_exists( 'mxal_html' ) ? mxal_html() : '' ); }
		elseif ( 'weg' === $v ) { $inh = function_exists( 'mxwt_weg_html' ) ? mxwt_weg_html() : ''; }
		elseif ( 'gedaechtnis' === $v ) { $inh = mxtf_gedaechtnis_html(); }
		else { $inh = function_exists( 'mxab_kurs_wrap' ) ? mxab_kurs_wrap( '', mxtf_themen_inhalt() ) : mxtf_themen_inhalt(); }
		return $h . ( 'thema' === $v ? '' : mxwt_hub( $v ) ) . $inh;
	}
	if ( 'thema' === $v && function_exists( 'mxal_html' ) ) { return $h . $zur . ( ( function_exists( 'mxal_thema' ) && mxal_thema() ) ? mxtf_begleiter( $t, 'thema' ) : mxal_html() ); }
	if ( 'weg' === $v && function_exists( 'mxwt_weg_html' ) ) { return $h . $zur . mxwt_weg_html(); }
	if ( 'tage' === $v && function_exists( 'mxwt_tage_html' ) ) { return $h . $zur . mxwt_tage_html(); }
	if ( 'stand' === $v && function_exists( 'mxwt_stand_html' ) ) { return $h . $zur . mxwt_stand_html(); }
	if ( 'eigene' === $v ) { return $h . $zur . mxtf_eigene_html(); }
	if ( 'gespraeche' === $v ) { return $h . $zur . mxtf_gespraeche_html(); }
	if ( 'gedaechtnis' === $v ) { return $h . $zur . mxtf_gedaechtnis_html(); }
	if ( 'begleiter' === $v ) { return $h . $zur . mxtf_begleiter( $t ); }
	if ( 'sitzung' === $v && function_exists( 'mxtf_sitzung_html' ) ) { $sz = sanitize_key( wp_unslash( $_GET['sz'] ?? '' ) ); return $h . ( function_exists( 'mxab_kurs_wrap' ) ? mxab_kurs_wrap( $sz, mxtf_sitzung_html( $sz ) . ( function_exists( 'mxab_sitzung_formular' ) ? mxab_sitzung_formular( $sz ) : '' ) ) : mxtf_sitzung_html( $sz ) ); }
	if ( in_array( $v, array( 'pfad', 'sitzung' ), true ) && function_exists( 'mxc_sperre_pruefen' ) && '' !== ( $sp = mxc_sperre_pruefen( 'alma', 'Der Kurs bei Alma' ) ) ) { return $h . $zur . $sp; }
	if ( 'pfad' === $v && function_exists( 'mxtf_kurs_start' ) ) { return $h . $zur . mxtf_kurs_start(); } // Seit 1.673.0: Kurs-Start statt Liste aller Sitzungen
	if ( 'pfad' === $v ) { return $h . $zur . mxtf_pfad(); }
	if ( 'glauben' === $v ) {
		$h .= $zur . '<div class="mxk-card"><h3>Meine Glaubenssätze</h3><p class="mxk-small">Der alte Satz und, wenn du ihn gefunden hast, der neue.</p></div>';
		$n = 0;
		foreach ( array_reverse( mxtf_daten() ) as $x ) {
			if ( empty( $x['f']['gedanke'] ) && empty( $x['f']['neu'] ) ) { continue; } $n++; $th = mxtf_thema( $x['t'] );
			$h .= '<div class="mxk-card mxtf-e"><p class="mxk-small">' . esc_html( ( $th ? $th[0] : '' ) . ' · ' . wp_date( 'j.n.Y', $x['ts'] ) ) . '</p>'
				. ( ! empty( $x['f']['gedanke'] ) ? '<p><b>Alt:</b> ' . esc_html( $x['f']['gedanke'] ) . '</p>' : '' ) . ( ! empty( $x['f']['neu'] ) ? '<p><b>Neu:</b> ' . esc_html( $x['f']['neu'] ) . '</p>' : '' ) . '<p><a href="' . esc_url( mxtf_url( array( 't' => $x['t'] ) ) ) . '">Zum Thema</a></p></div>';
		}
		if ( ! $n ) { $h .= '<div class="mxk-card"><p>Noch keine Glaubenssätze eingetragen.</p></div>'; }
		return $h;
	}

	if ( $t && ( $th = mxtf_thema( $t ) ) ) {
		$felder = mxtf_felder_fuer( $t ); $ein = mxtf_einzeln( $t ); $alle = array_reverse( array_filter( mxtf_daten(), function ( $x ) use ( $t ) { return $x['t'] === $t; } ) );
		$h .= '<div class="mxk-card"><h3>' . esc_html( $th[0] ) . '</h3><p>' . esc_html( $th[1] ) . '</p><p class="mxk-small">Du musst nicht alle Felder ausfüllen. Schreibe, was kommt. Nur du siehst das.</p></div>';
		if ( 0 === strpos( $t, 'eigen-' ) && isset( mxtf_eigene()[ $t ] ) ) { // Seit 1.672.0: eigenes Thema umbenennen oder löschen
			$nz = mxtf_zahl( $t );
			// Seit 1.684.0: eine schmale Zeile statt einer großen Karte
			$kn = 'min-height:36px!important;padding:0 14px!important;font-size:13px!important;line-height:1!important;border-radius:10px!important;width:auto!important';
			$h .= '<div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;margin:0 0 10px">'
				. '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="flex:1 1 220px;display:flex;gap:6px;margin:0"><input type="hidden" name="action" value="mxtf_eigen_name"><input type="hidden" name="t" value="' . esc_attr( $t ) . '">' . wp_nonce_field( 'mxtf', '_wpnonce', true, false ) . '<input type="text" name="name" maxlength="80" value="' . esc_attr( $th[0] ) . '" aria-label="Name des Themas" style="flex:1;min-width:0;box-sizing:border-box;min-height:36px;padding:0 10px;font-size:14px"><button class="mxk-btn mxk-btn2" style="' . $kn . '">Umbenennen</button></form>'
				. '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="margin:0" onsubmit="return confirm(\'Thema wirklich löschen?' . ( $nz ? ' Die ' . (int) $nz . ' Einträge dazu werden auch gelöscht.' : '' ) . ' Das geht nicht rückgängig.\')"><input type="hidden" name="action" value="mxtf_eigen_weg"><input type="hidden" name="t" value="' . esc_attr( $t ) . '">' . wp_nonce_field( 'mxtf', '_wpnonce', true, false ) . '<button class="mxk-btn mxk-btn2" style="' . $kn . '" aria-label="Thema löschen">🗑 Löschen</button></form></div>';
		}
		if ( 'andere-version' === $t ) {
			$l = get_user_meta( get_current_user_id(), 'mxtf_switch', true ); $l = is_array( $l ) ? $l : array(); $heute = 0; $tag = current_time( 'Y-m-d' );
			foreach ( $l as $ts ) { if ( wp_date( 'Y-m-d', (int) $ts ) === $tag ) { $heute++; } }
			$h .= '<div class="mxk-card"><h3>Der Switch in 3 Schritten</h3><div class="mxtf-sw"><div><b>1. Atem</b><br>Drei langsame Atemzüge, lang ausatmen. Der Körper wird weich.</div><div><b>2. Körper</b><br>Stell dich oder setz dich wie sie: Schultern, Blick, Kiefer, Stimme.</div><div><b>3. Satz und Bild</b><br>Ihren Satz innerlich sagen, ihr Bild sehen und fühlen. Dann wollen: Ich bin sie.</div></div><p>' . mxtf_form( 'mxtf_switch', array(), 'Switch gemacht', 'mxk-btn' ) . ' <span class="mxk-small">Heute: ' . (int) $heute . ' · insgesamt: ' . count( $l ) . '</span></p></div>';
		}
		if ( function_exists( 'mxtf_position' ) && function_exists( 'mxtf_sitzungen' ) ) { // Seit 1.667.0: zeigt, zu welcher Sitzung das Thema im Kurs gehört
			$sa = mxtf_sitzungen(); $po = isset( $sa[ $t ] ) ? mxtf_position( $t ) : null;
			if ( $po ) { $h .= '<div class="mxk-card" style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px"><p style="margin:0">📍 <b>Gehört zu Sitzung ' . (int) $sa[ $t ]['nr'] . ' von ' . (int) $po['gesamt'] . '</b><br><small>' . esc_html( $po['modul'] ) . ' · Thema ' . (int) $po['idx'] . ' von ' . (int) $po['n'] . '</small></p><a class="mxk-btn mxk-btn2" href="' . esc_url( mxtf_url_sitzung( $t ) ) . '">Zur Sitzung</a></div>'; }
		}
		if ( function_exists( 'mxab_thema_alma' ) ) { $h .= mxab_thema_alma( $t, $th ); }
		$pre = $ein && $alle ? reset( $alle ) : null;
		$h .= '<div class="mxk-card mxtf-f"><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxtf_save"><input type="hidden" name="t" value="' . esc_attr( $t ) . '">' . wp_nonce_field( 'mxtf', '_wpnonce', true, false );
		foreach ( $felder as $k => $f ) { $h .= mxtf_feld_html( $k, $f, $pre ? ( $pre['f'][ $k ] ?? '' ) : '' ); }
		$h .= '<p><button class="mxk-btn">' . ( $ein ? 'Speichern' : 'Eintrag speichern' ) . '</button></p></form></div>';
		if ( 'mini' === $t && $alle ) {
			$w = array(); foreach ( array_slice( $alle, 0, 14 ) as $x ) { if ( ! empty( $x['f']['wert'] ) ) { $w[] = wp_date( 'j.n.', $x['ts'] ) . ': ' . $x['f']['wert']; } }
			if ( $w ) { $h .= '<div class="mxk-card"><h3>Verlauf Selbstwert</h3><p>' . esc_html( implode( ' · ', $w ) ) . '</p></div>'; }
		}
		if ( ! $ein && $alle ) {
			$h .= '<h3 class="mxco-h">Meine Einträge zu diesem Thema</h3>';
			foreach ( $alle as $x ) {
				$h .= '<div class="mxk-card mxtf-e"><p class="mxk-small">' . esc_html( wp_date( 'j. F Y, H:i', $x['ts'] ) ) . '</p><dl style="margin:0">';
				foreach ( $felder as $k => $f ) { if ( ! empty( $x['f'][ $k ] ) ) { $h .= '<dt>' . esc_html( $f[0] ) . '</dt><dd>' . esc_html( $x['f'][ $k ] ) . '</dd>'; } }
				$h .= '</dl><p style="margin-top:12px">' . mxtf_form( 'mxtf_del', array( 'id' => $x['id'], 't' => $t ), 'Löschen' ) . '</p></div>';
			}
		}
		if ( function_exists( 'mxab_kurs_wrap' ) ) { return mxab_kurs_wrap( '', $h ); }
		return $h;
	}

	if ( function_exists( 'mxwt_hub' ) && function_exists( 'mxtf_weg_start' ) ) { return $h . mxwt_hub( '' ); }
	$zw = '<details class="mxtf-b"><summary>⚡ Alltagstools</summary><div style="padding:0 12px 12px"><div class="mxtf-hub"><a href="' . esc_url( mxtf_url( array( 't' => 'trigger' ) ) ) . '">⚡ Mich hat etwas getriggert<small>In 30 Sekunden festhalten</small></a><a href="' . esc_url( mxtf_url( array( 't' => 'mini' ) ) ) . '">🌅 Meine 2 Minuten<small>Jeden Tag kurz</small></a><a href="' . esc_url( mxtf_url( array( 'v' => 'gedaechtnis' ) ) ) . '">🧠 Woran sich ' . esc_html( mxtf_name() ) . ' über dich erinnert<small>Ansehen und ändern</small></a><a href="' . esc_url( mxtf_url( array( 'v' => 'gespraeche' ) ) ) . '">🗂 Meine Gespräche<small>Frühere Gespräche nachlesen</small></a></div>';
	$tm = mxtf_themen();
	if ( isset( $tm['verankern'] ) ) {
		$zw .= '<style>details.mxtf-verank{background:linear-gradient(135deg,#7c4dff,#5b35d6)!important;border-color:#5b35d6!important}details.mxtf-verank>summary{color:#fff!important;font-weight:800}details.mxtf-verank>a.mxtf-t{background:#fff}</style><details class="mxtf-b mxtf-verank"><summary>' . esc_html( $tm['verankern'][0] ) . '</summary>';
		foreach ( $tm['verankern'][1] as $slug => $x ) { $n = mxtf_zahl( $slug ); $zw .= '<a class="mxtf-t" href="' . esc_url( mxtf_url( array( 't' => $slug ) ) ) . '"><span>' . esc_html( $x[0] ) . '</span>' . ( $n ? '<em>' . $n . ( 1 === $n ? ' Eintrag' : ' Einträge' ) . '</em>' : '' ) . '</a>'; }
		$zw .= '</details>';
	}
	$zw .= '</div></details>';
	if ( function_exists( 'mxwt_start' ) ) { $zw = mxwt_start(); }
	if ( function_exists( 'mxtf_weg_start' ) ) { $h .= mxtf_weg_start() . $zw; }
	else { $h .= '<div class="mxk-card"><h3>Transformation</h3><p>Dein persönlicher Arbeitsbereich. Nur du siehst das.</p></div>' . $zw; }
	if ( ! function_exists( 'mxwt_start' ) ) {
		$h .= '<details class="mxtf-b"><summary>' . ( function_exists( 'mxwt_start' ) ? '🧰 Werkzeuge zum selbst Ausfüllen (optional)' : '🧰 Werkzeuge' ) . '</summary>';
		foreach ( mxtf_werkzeuge() as $slug => $x ) { if ( in_array( $slug, array( 'trigger', 'mini', 'rueckblick', 'wieder-da' ), true ) ) { continue; } $n = mxtf_zahl( $slug ); $h .= '<a class="mxtf-t" href="' . esc_url( mxtf_url( array( 't' => $slug ) ) ) . '"><span>' . esc_html( $x[0] ) . '</span>' . ( $n ? '<em>' . $n . '</em>' : '' ) . '</a>'; }
	$h .= '</details>';
	}
	if ( function_exists( 'mxtf_weg_start' ) ) { $h .= '<details class="mxtf-b"><summary>📚 Alle Sitzungen und Themen ansehen</summary><div style="padding:0 12px 12px"><p><a class="mxk-btn mxk-btn2 mxco-sm" href="' . esc_url( mxtf_url( array( 'v' => 'pfad' ) ) ) . '">Alle Sitzungen der Reihe nach</a></p>'; }
	if ( function_exists( 'mxtf_chatlink' ) && ! function_exists( 'mxwt_start' ) ) { $h .= '<style>a.mxtf-cl{display:block;margin:-4px 0 8px 14px;font-size:13.5px;font-weight:600;color:#5b35d6;text-decoration:none}</style><details class="mxtf-b"><summary>🌱 Ankommen</summary><a class="mxtf-t" href="' . esc_url( mxtf_url_sitzung( 'ankommen' ) ) . '"><span>Wo stehe ich?</span></a>' . mxtf_chatlink( 'ankommen', 'Wo stehe ich?' ) . '</details>'; }
	$h .= mxtf_themen_inhalt();
	if ( function_exists( 'mxtf_weg_start' ) ) { $h .= '</div></details>'; }
	return $h;
}
