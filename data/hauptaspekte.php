<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
/*
 * Die 12 Hauptaspekte (Grundkurs, Aspekte-Modell): eine einzige Quelle für das ganze Plugin.
 * Je Aspekt: Nummer, Name, Gruppe (A Emotionsträger, B Handlungsorientiert, C Kognitiv / Selbstbild), Emotionen, Handlungen, Kehrseite (der Gegenpol, die Stärke).
 * 'alt' nennt die bisherigen Oberaspekte, die diesem Hauptaspekt zugeordnet werden (Umrechnung alter Einträge).
 */
return array(
	array( 'nr' => 1, 'name' => 'Ängstlicher Aspekt', 'gr' => 'A', 'em' => 'Angst, Unruhe, Besorgnis, Anspannung', 'ha' => 'Rückzug, Vermeiden, Absichern, Kontrollieren, Zögern', 'ke' => 'Wachsamkeit, Schutz, Vorsicht als Stärke' ),
	array( 'nr' => 2, 'name' => 'Wütender Aspekt', 'gr' => 'A', 'em' => 'Wut, Ärger, Frustration, Gereiztheit', 'ha' => 'Angreifen, Durchsetzen, Grenzen verteidigen, laut werden', 'ke' => 'Wille, Durchsetzungskraft, klare Grenze' ),
	array( 'nr' => 3, 'name' => 'Selbstmitleidiger Aspekt', 'gr' => 'A', 'em' => 'Selbstmitleid, Opfergefühl, Enttäuschung', 'ha' => 'Jammern, sich zurückziehen, Verantwortung abgeben', 'ke' => 'Gesundes Selbstmitgefühl, Fürsorge für sich selbst' ),
	array( 'nr' => 4, 'name' => 'Depressiver Aspekt', 'gr' => 'A', 'em' => 'Schwere, Leere, Hoffnungslosigkeit, Traurigkeit', 'ha' => 'Rückzug, Inaktivität, Grübeln, sich isolieren', 'ke' => 'Tiefe, Ruhe, Wahrhaftigkeit, innere Stille' ),
	array( 'nr' => 5, 'name' => 'Liebevoller Aspekt', 'gr' => 'A', 'em' => 'Wärme, Verbundenheit, Mitgefühl, Offenheit', 'ha' => 'Fürsorge, Nähe suchen, Unterstützen, Zuhören', 'ke' => 'Wärme, Verbindung, Mitgefühl (bereits positiv)' ),
	array( 'nr' => 6, 'name' => 'Fleißiger / Leistungs-Aspekt', 'gr' => 'B', 'em' => 'Antrieb, Druck, Unruhe („noch nicht genug“)', 'ha' => 'Tun, Erledigen, Organisieren, Durchhalten', 'ke' => 'Durchhaltevermögen, Umsetzungskraft, Fokus' ),
	array( 'nr' => 7, 'name' => 'Fauler / Vermeidender Aspekt', 'gr' => 'B', 'em' => 'Trägheit, Widerwillen, Erschöpfung', 'ha' => 'Aufschieben, Ausweichen, Ruhen, Nicht-Anfangen', 'ke' => 'Erholung, Grenzen setzen, Energie sparen' ),
	array( 'nr' => 8, 'name' => 'Tollpatschiger / Unsicherer Aspekt', 'gr' => 'B', 'em' => 'Unsicherheit, Scham, Verlegenheit', 'ha' => 'Fehler machen, sich entschuldigen, klein machen', 'ke' => 'Lernbereitschaft, Demut, Offenheit für Fehler' ),
	array( 'nr' => 9, 'name' => 'Spielerischer / Leichter Aspekt', 'gr' => 'B', 'em' => 'Freude, Leichtigkeit, Neugier', 'ha' => 'Spielen, Humor einsetzen, Experimentieren', 'ke' => 'Freude, Flexibilität, Kreativität' ),
	array( 'nr' => 10, 'name' => 'Intellektueller Aspekt', 'gr' => 'C', 'em' => 'Distanz, Klarheit oder Überforderung', 'ha' => 'Analysieren, Erklären, Argumentieren, Denken statt Fühlen', 'ke' => 'Klarheit, Struktur, Erkenntnis' ),
	array( 'nr' => 11, 'name' => 'Eitler / Selbstwert-Aspekt', 'gr' => 'C', 'em' => 'Stolz, Unsicherheit, Bedürfnis nach Anerkennung', 'ha' => 'Sich darstellen, Vergleichen, Anerkennung suchen', 'ke' => 'Selbstachtung, Ausstrahlung, innere Würde' ),
	array( 'nr' => 12, 'name' => 'Kritischer / Urteils-Aspekt', 'gr' => 'C', 'em' => 'Überlegenheit oder Unzufriedenheit', 'ha' => 'Bewerten, Kritisieren, Rechthaben, Verbessern wollen', 'ke' => 'Unterscheidungsvermögen, Klarheit, Verbesserung' ),
);
