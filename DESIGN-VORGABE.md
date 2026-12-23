# Design-Vorgabe Matrixxer (BaseCamp und Mentor Portal)

Stand: 27.11.2026, abgestimmt mit Nicki. Diese Regeln sind die einzige Quelle für das Design. Alle Bausteine sollen sie direkt benutzen, statt Farben nachträglich per Skript zu errechnen.

## Themenfarben
- BaseCamp: leuchtendes Blau (76,195,255)
- Mentor Portal: leuchtendes Lila (179,136,255)
- Die Farbe der Welt gilt für alle Flächen, Ränder und Akzente. Kein Lila im BaseCamp, kein Blau im Mentor Portal (Ausnahme: die Menükachel der jeweils anderen Welt).

## Hintergrund
- Tiefes Schwarz mit Glanz, Leuchten in der Weltfarbe, leuchtend weiße Sterne. Kein lila Schimmer im BaseCamp.

## Bausteine
1. Kachel: dunkles Glas, Rand dünn, hell, scharf, Leuchten in der Weltfarbe.
2. Ebenen: nur die äußerste Ebene leuchtet. Kacheln darin haben nur eine feine Kante. Die dritte Ebene (Schritte, Knöpfe) hat keinen Rand.
3. Knopf: pro Bildschirm ein Hauptknopf kräftig in der Weltfarbe gefüllt, alle anderen nur umrandet (Vorschlag, noch nicht bestätigt).
4. Eingabefeld: dunkel, heller Rand mit Farbschein.
5. Popup: fast deckend, nie durchsichtig. Die Seite dahinter scheint nicht durch.
6. Balken: dunkles Glas mit dünner Farblinie.
7. Schrift: leuchtend weiß auf dunklem Glas, auf hellen Flächen dunkel.

## Ausnahmen (behalten ihre eigene Farbe)
- Bild-Karten (Bilder behalten ihre Farben, Rand in der Weltfarbe, unten dunkel abgeblendet).
- Farbteppich, Auswertungen und alle Farben mit Bedeutung.
- START-Knopf und Blitz-Knopf bleiben gold.

## Umbau in Etappen
1. Grundlage und Popup Ernährung und Supplemente
2. Mein Tag, Logbuch
3. Nachtlabor, Matrix und Realität, Selbsterkenntnis
4. Medialität, Relax, Talk, Tools, Konto
5. Skript pro Seite abschalten, sobald die Seite umgebaut ist

## Ruhe-Regel (seit 1.570.50)
Kein Weichzeichnen (backdrop-filter) hinter Flaechen: Karten und Fenster sind fast deckend dunkel. Das war der Hauptgrund fuers Blinken am Handy.

## Richtungswechsel 27.11.2026 (Nicki): weisse Kacheln
Dunkles Glas war zu dunkel, zu fehlerhaft und nicht einheitlich. Neue Linie: dunkler Weltraum-Hintergrund bleibt, Kacheln, Karten und Fenster sind sanftes Cremeweiss (--mxw-1 aussen, --mxw-2 fuer Kacheln darin) mit dunkler Schrift, feiner Rand, weicher Schatten, kein Balken, pro Welt genau eine Akzentfarbe (BaseCamp 26,115,196, Mentor Portal 111,63,224) nur fuer aktive Reiter, Hauptknopf und Schalter. Nicht zu viele Farben. Farben mit Bedeutung und Bild-Karten bleiben.
- Umsetzung: Liste mxum_weiss() in modules/124-menue-einheitlich.php (Body-Klasse mxum-w, das Umfaerbe-Skript laesst den Inhalt dort in Ruhe), Regeln im Block "Weisse Kacheln" in includes/design-system.php.
- Etappe A (1.571.0): Konto & Settings und Admin. Danach Seite fuer Seite, am Ende faellt das Umfaerbe-Skript ganz weg.
- Stand 1.571.1: von Nicki gewaehlt: sanftes Off-White auf Weltraum (reines Weiss war zu grell, der Balken sah unsauber aus). Offen: das leuchtende Menue oben passt noch nicht dazu.

- 1.571.2: Akzent (aktive Reiter, Hauptknopf, Schalter) ist Gold wie der Zurueck-Knopf (Verlauf #f6dc8c nach #dcb04a, Rand #b8902f, Schrift #2a1c00), in beiden Welten. Blau als Vollfarbe war Nicki zu hart.
- 1.571.3: goldene leuchtende Raender (Vorschlag von Nicki): aeussere Ebene Goldrand 1.5px mit sanftem Goldschein, Kacheln darin feine Goldkante ohne Schein. Zur Probe, Nicki entscheidet.
- 1.571.4: Goldrand-Look gefaellt Nicki. Flieder-Kacheln (Kurskarten, Balken) und rote Knoepfe in Konto & Settings auf Creme/Gold umgestellt.
- 1.571.5 (Durchscheinen der Hintergrundkacheln) wurde mit 1.571.6 auf Wunsch von Nicki wieder zurueckgenommen: alle Kacheln deckend.
- 1.571.7: Hauptkachel (Hintergrundkachel mit den 4 Kacheln) tief glanzschwarz; Kopfleiste und Kacheln darin bleiben Creme. Letzter Versuch laut Nicki.
- 1.571.8: Kacheln in der schwarzen Hauptkachel haben dasselbe Creme wie die Kopfleiste (Admin). Rechte Karte noch unveraendert.
- 1.571.9: Goldrand duenner: 1px Linie statt 1.5px, heller Zusatzring entfaellt, Schein bleibt.
- 1.571.10: Rand in hellem Champagner (#ecd9a6) mit weisslichem Schein statt sattem Gold; Admin-Kacheln im Creme der Kopfleiste. Kraeftiges Gold bleibt nur fuer aktive Reiter und Knoepfe.
- 1.572.0 (27.11.2026): Menü oben auf allen Seiten in Gold statt Blau/Lila (tiefschwarze Leiste, champagnerfarbener Rand, Kacheln creme, aktiv = Gold). Rechte Karte in Konto & Settings/Admin wie die linke Hauptkachel: schwarzer Körper, cremefarbene Kopfleiste, cremefarbene Kacheln. Blau/Lila sind keine Themenfarben mehr.
- 1.572.1: Menü-Kacheln wieder tief glanzschwarz mit Goldrand, Symbole in Creme, Schrift creme; aktive Kachel gold.
- 1.572.2: Menü-Hintergrundkachel (Leiste) creme, Kacheln darin bleiben glanzschwarz (Versuch).
- 1.572.3: Menü ruhiger: Leiste glanzschwarz mit kleinerem Goldschein, Kacheln nur zarte Kante, Symbole creme ohne Rand, nur aktive Kachel gold (creme Leiste verworfen).
- 1.572.4: (1.572.3 enthielt versehentlich nur die Versionsnummer) Menü ruhiger wirklich umgesetzt.
- 1.572.5: Menü-Kacheln ohne Kasten (nur creme Symbole + Schrift auf der schwarzen Leiste), nur aktive Kachel gold, zarter Hover. Handy-Ansicht noch zu prüfen.
- 1.572.6: Menü als Sternbild: Symbole einfarbig zartgold ohne Kreise, Schrift klein gedämpft creme, aktiv = hellere Symbole + goldener Stern-Punkt (kein Block mehr).
- 1.572.7: Menü Desktop: Beschriftungen als kleine goldene Schilder im unteren Rand der Leiste (wie BaseCamp oben); Handy unverändert (zwei Reihen, Schilder dort noch offen).
- 1.572.8: Menü-Symbole größer (Desktop 34 px, Handy 27 px).
- 1.572.9: Zurück-Pfeil im Menü-Schild (BaseCamp/Mentor Portal), goldener Zurück-Knopf entfällt; Handy: Menü-Schrift weiß/fetter, Zeilen enger mit sehr dünner Goldlinie als Trenner.
- 1.572.10 (Variante B): Kopfleisten (Admin, rechte Karte) schwarz mit goldenem Titel und feiner Goldlinie; Reiter ohne Kasten (Creme-Schrift, aktiv gold); Creme nur noch bei Inhaltskacheln und Formularen.
- 1.572.11: Reiter (inaktiv) mit feiner Goldlinie, aktiver Reiter bleibt gold; bunte Kachel-Symbole in Konto & Settings/Admin einfarbig dunkelgold.
- 1.572.12 (Weg 1, Versuch): Kacheln links (Posteingang, Inhalte, Zahlen, Kunden, Einstellungs-Kacheln) glanzschwarz mit zarter Goldkante, weiße Titel, goldene Symbole; Creme nur noch für Inhalt (rechte Karte). Fallback Weg 2: Creme zu ruhigem Sandton abdunkeln.
- 1.572.13: rechte Karte: Inhaltsflächen in ruhigem Sandton (#e2dac6) statt hellem Creme (Weg 2); linke Kacheln bleiben dunkel (Weg 1, gefällt ihr).
- 1.573.0: Regel „Navigation dunkel, Inhalt hell (Sand/Creme)“. Konto lesbar (dunkle Schrift auf hellen Flächen, auch Mentor Portal), Mein-Tag-Fenster schwarz/gold, schlanke Seite ohne Umfärbe-Skript.
- 1.573.1: Test Sandgold (#cfb77f) statt hellem Gold in Menü/Admin; zum Zurücknehmen den Block '1.573.1' entfernen.
- 1.573.2: Gold als Mischung aus Sandgold und hellem Gold (#dec892 Rand, #ebd38f Titel).
- 1.573.3: Symbole im Mischgold (Menü, Kacheln); Mischgold ist freigegeben.
- 1.573.4: aktiver Menüpunkt ohne Kachel, nur goldener Punkt unter dem Symbol.
- 1.573.5: Konto & Settings komplett: dunkle Start-/Abmelden-Kacheln, Formulare/Schalter/Knöpfe in Sand/Gold (BaseCamp + Mentor Portal).
- 1.573.6: Schnell einrichten (Fragen-Durchlauf) im Stil: schwarz/gold, Bereichsfarben alle Gold, Erkennungs-Ausnahme im Umfärbe-Skript.
- 1.573.7: Mein Fortschritt / Level & Abzeichen (alle Fortschritt-Fenster): schwarzer Rahmen, goldene Kopfleiste, Sand-Inhalt, goldene Balken/Reiter.
- 1.573.8: Abmelden/Schnell einrichten wieder dunkel (Spezifität gegen ältere Creme-Regeln).
- 1.573.9: Fortschritt-Fenster vom Umfärbe-Skript ausgenommen (blaue Kopfleiste), Satz-Kachel Sand.
- 1.573.10: Umfärbe-Skript entfernt (Etappenplan: Seiten ohne neues CSS zeigen vorübergehend ihr Ursprungs-Design). Fenster Zähler/Schnell/Durchlauf schwarz/gold.
- 1.573.11: Handy-Menü ohne Schilder (Beschriftung weiß), mehr Abstand unter dem Menü (Handy 22px, Desktop 34px).
- 1.573.12: Hintergrund tiefes Schwarz mit zartem Champagner-Schimmer + Sterne (kein Blau/Violett), BaseCamp und Mentor Portal gleich.
- 1.573.13: Fortschritt-Fenster (mxfg, Handy/Bereiche) wie die übrigen: schwarz/gold, Inhalt Sand.
- 1.573.14: Fortschritt-Fenster ruhiger: schwarzer Körper, nur Kacheln in Sand (wie Admin links).
- 1.573.15: Fortschritt-Fenster: Schrift außerhalb der Sand-Kacheln überall hell.
- 1.573.16: Fortschritt: Abschnittstitel/Hinweise hell trotz harter Dunkelfarben.
- 1.573.17: Mentor-Portal-Karten im Konto: Regeln mit höherer Spezifität.
- 1.573.18: Konto rechte Karte: Einleitungstexte hell.
- 1.573.19: Übersicht (Orbit-Startseite) auf Schwarz/Gold: Kopfleiste, Zähler/Challenge, Atlas- und Werkzeug-Gruppen, Ideen-Leiste; Orbit unverändert.
- 1.573.20: Übersicht: Farbvariablen (blau/lila) auf Gold, Rahmen Kopfleiste/Zähler/Challenge.
- 1.573.21: Übersicht: Spruch unter dem Namen in Sandgold.
- 1.573.22: Übersicht: stärkeres goldenes Leuchten um Rahmen (nur Startseite).
- 1.573.23: Übersicht: stärkeres Leuchten (1.573.22) wieder entfernt, Stand wie 1.573.21.
- 1.573.24: Zähler-Fenster: Glanzschwarz ohne Blau, Hintergrund fast schwarz.
- 1.573.25: Academy auf Schwarz/Gold: Erklärkachel, Bereichs-Karten (Sand), Bereichs-Fenster, Lektionen; Mein-Fortschritt-Zeile (.mxfn-ek) überall schwarz/gold.
- 1.573.26: Navy-Töne der schwarzen Flächen (#0a1124/#121b36 …) durch neutrales Glanzschwarz ersetzt (kein Blaustich).
- 1.573.27: Schnelleintrag-Fenster: Kacheln sand/gold statt bunt, Fuß und Felder sand.
- 1.573.28: Entdecken (Fenster aus der Übersicht + Seite): Schwarz/Gold, Kacheln in Sand.
- 1.573.29: Frage an FLUX (Seite) und Funktionen & Neues (Fenster): Schwarz/Gold, Inhalt in Sand.
- 1.573.30: Fortschritt: Bereichs-Zeilen (Wo du wie aktiv warst) sand mit dunkler Schrift.
- 1.573.31: Meine Woche/Fortschritt: Reiter dunkel/gold, weitere helle Kacheln in Sand mit dunkler Schrift.
- 1.573.32: Fortschritt/Meine Woche: Abschnitte als Sand-Karten mit dunkler größerer Schrift, Zusammenhänge-Zeilen lesbar.
- 1.573.33: Fortschritt-Fenster: Zurück-Knopf (‹ Zurück), wenn man in Meine Woche eine Zeile/einen Bereich öffnet.
- 1.573.34: Talk & Austausch: Schwarz/Gold, Beitrags-Karten und Detail in Sand.
- 1.573.35: Mein Tag (Check In): Reiter, Mein Tag bisher, Check-in-Zeilen (Sand), Zähler-Kasten, Fenster Schwarz/Gold.
- 1.573.36: Zähler-einstellen-Fenster (Mein Tag): schwarz/gold, Inhalt sand, Reiter dunkel/gold.
- 1.573.37: Mein Tag: Karte 'Zähler einstellen' entfernt, Link führt ins Konto > Zähler.
- 1.573.38: Zähler-Link in Mein Tag öffnet das Konto als volle Seite (ohne schlanke Fensteransicht).
- 1.573.39: Finden & Verstehen (Suche, Fragen): schwarz/gold, Formulare und Treffer in Sand.
- 1.574.0: Fußzeile: Social-Knopf Twitch (twitch.tv/matrixxertv) hinter YouTube.
- 1.574.1: Knöpfe BaseCamp/Mentor Portal im Kopf der Startseite: Gold statt Blau/Lila.
- 1.574.2: Menü-Fenster BaseCamp, Atlas, Tools, Mentor Portal und Labor: schwarz/gold statt Blau und bunten Kacheln.
- 1.574.3: Labor-Fenster: goldene Balken über den Kacheln, Schließen-Knopf zentriert.
- 1.574.4: 52 Wochen und Relax: schwarz/gold, goldene Balken, Inhalt in Sand, Bild-Karten mit lesbarer Schrift.
- 1.574.5: Knopf 'Bisherige Einträge' lesbar (gold auf schwarz), Empfehlungskarte 'Dazu passt' in Sand/Gold.
- 1.574.6: Meine bisherigen Einträge (Verlauf-Liste, auch Beobachter): Sand, Gold, dunkle Reiter und Leseleiste.
- 1.574.7: Medialität: Erklärkachel, Bereiche mit goldenen Balken, Karten und Im Überblick dunkel/gold.
- 1.574.8: Medialität: aufgehende Karten (Übung, Mein Weg, Journal usw.) schwarz/gold mit Sand-Inhalt.
- 1.574.9: Admin/Settings: aufklappbare Zeilen (Käufer, Von Hand gutschreiben usw.) als dunkle Zeilen mit Goldschrift.
- 1.574.10: Medialität: Bildflächen der Karten in Gold statt Grün.
- 1.574.11: Admin: Goldschrift der aufklappbaren Zeilen gegen Sand-Regel durchgesetzt.
- 1.574.12: Medialität: Szenen der 4 Bildkarten (Sehen, Fühlen, Verbindung, Geist) in Gold statt Grün umgefärbt.
- 1.574.13 Nachtlabor (alle Reiter, Karten, Popups): Reiter, Einfuehrungskachel, Fokus-Rahmen und Im Ueberblick schwarz/Gold mit dunklen Kacheln, Traumliste, Deutung und aufgehende Karten in Sand, Gold-Balken; Bildkarten (Fokus waehlen) behalten ihre Farben.
- 1.574.14: Nachtlabor: Zeile "Mein Fortschritt" dunkel (war hell, unleserlich); Fortschritt-Karten (Dein Fokus, Traumkurve, Was bei dir wirkt) in Gold-Balken und Sand mit dunkler Schrift.
- 1.574.15 Selbsterkenntnis (Seite, Karten, Popups): Erklaerkachel, Wer-war-heute-am-Steuer, Im Ueberblick und Kachel-Raender schwarz/Gold (blaues Leuchten weg), Popups schwarzer Rahmen mit Sand-Inhalt, gruene Verlaufsbloecke in Sand/Gold; Bildkarten behalten ihre Farben.
- 1.574.16 Menue im Mentor Portal: eigene Menuezeile (Zaehler, Schnell, Mein Tag, Wandel, Klartraum, AI Mind, Deep Dive, Astralreisen, Dissoziation, Mehr, Tools, BaseCamp); wechselt sofort beim Umschalten BaseCamp/Mentor Portal (Cookie mxn_welt) und in allen Portal-Bereichen; Startseite merkt sich die Welt.
- 1.574.17 Selbsterkenntnis: Deep-Dive-Karte, Auswahlzeilen als Sand-Karten mit dunkler Schrift.
- 1.574.18 Menue im Mentor Portal in leuchtendem Lila (Rand, Schild, Symbole, aktiver Punkt); BaseCamp-Menue bleibt Gold.
- 1.574.19 Mentor-Menue: Schilder schmaler, keine Ueberlappung bei 12 Punkten.
- 1.574.20 Mentor Portal lila: Menue-Schilder lila; Kopfleiste der Startseite (Rand, Knoepfe) wird beim Wechsel auf Mentor Portal lila.
- 1.574.21 Menue: Link auf die Startseite aus der BaseCamp-Karte landet immer im BaseCamp, aus der Mentor-Portal-Karte im Mentor Portal (Welt wird beim Klick gesetzt).
- 1.574.22 Logbuch und Bereiche: Einfuehrungskachel und Bereichs-Rahmen glanzschwarz mit Gold, Kopfleisten Gold, Ueberblick-Kacheln dunkel, Inhaltskarten und Popups Sand; Bildkarten behalten ihre Farben.
- 1.574.23 Logbuch: Schrift in Karten und Fenstern lesbar (dunkel auf Sand), Mein Tag bisher in Creme mit goldener Titelleiste, Datumsfeld und Auswertungsflaechen in Creme statt Mint/Blau.
- 1.574.24 Mein Tag bisher: Creme-Regeln ohne Abhaengigkeit vom Elternelement.
- 1.574.25 Logbuch-Fenster: mehr Luft in den Karten, Daily/Lichtblick lesbar, Ernaehrung und Supplemente in Creme und Gold mit lesbarer Schrift.
- 1.574.26 Mein Tag bisher auf der Seite Mein Tag: Kopf glanzschwarz mit Gold, Liste Creme statt Gruen.
- 1.574.27 Mein Tag bisher (Logbuch): Karte wird ueber ihre Liste erkannt und creme gefaerbt.
- 1.574.28 Logbuch: gruene Schrift in Mein Tag bisher und in den Bildkarten dunkel.
- 1.574.29 Seiten nutzen am Handy die volle Breite (kein breiter Seitenrand mehr um Menue und Inhalte).
- 1.574.30 Seitenrand am Handy noch schmaler (3 px).
- 1.574.31 Volle Breite am Handy: ein kleines Skript misst die Huellen ueber Menue und Inhalten und nimmt ihren Seitenrand weg.
- 1.574.32 Volle Breite: Startseite (Orbit, BaseCamp/Mentor Portal) ausgenommen, weil dort der Aufbau zerfiel.
- 1.574.33 Mein Tag: schwarzer Rahmen mit Gold, goldene Reiter und Knoepfe, geoeffnete Station und Zaehler in Sand.
- 1.574.34 Frage an FLUX: Chips, Frage und Wartet-Text dunkel und lesbar, Frage kleiner.
- 1.574.35 Traumdeutung: lila Rahmen weg, Luft am Rand, ruhige Schrift, Eingabe und Analysen in Creme, dunkle Zweitknoepfe.
- 1.575.0 Stimmung und Energie nur noch 2x am Tag: Tagsueber und Abends (Logbuch, Mein Tag, Smiley-Reihen). Morgens-Werte alter Tage bleiben erhalten und zaehlen in der Auswertung weiter. Mein Tag schreibt in die gerade aktuelle Tageszeit (bis 17 Uhr Tagsueber, danach Abends).
- 1.575.1 Morgens ist aus allen Stimmung-Energie-Anzeigen entfernt (Logbuch, Smiley-Reihen, Tagebuch-Ansicht, Zeiten). Alte Morgens-Werte bleiben gespeichert.
- 1.575.2 Mein Tag: zwei Zeilen Stimmung und Energie (Tagsueber und Abends), beide immer sichtbar und im Fortschritt gezaehlt.
- 1.575.3 Admin Posteingang: Support-Anfragen koennen geloescht werden (roter Knopf mit Rueckfrage, Papierkorb 30 Tage).
- 1.575.4 Admin Gefuehle/Inhalte, Neu bitte pruefen: dritte Auswahl hat jetzt Loeschen (Wort ganz entfernen).
- 1.575.5: Admin: Prüfliste „Neu, bitte prüfen“ jetzt im Posteingang als Reiter „Neue Wörter“ mit roter Zahl (Zähler 'neuwort' in mxm_zaehler); neue Körper-Kategorie „Allgemeines Befinden“ (Unwohlsein, Kränklich, Krank, Erkältet …); „Neutral“ als Gefühl (Aspekt Kontrolle) bei „Ruhig und geborgen“.
- 1.575.6: Logbuch: Knopf „Loslassen“ im Fenster Mein tragender Satz lesbar (Gold auf Schwarz); Kachel „Mein tragender Satz“ in Türkis wie Daily und Lichtblick.
- 1.575.7: Logbuch: Kachel „Lichtblick aus meinem Glas wählen“ ersetzt durch kleine schwebende Flasche (unten rechts, öffnet das Glas); „Mein tragender Satz“ jetzt als Bild-Karte neben Daily.
- 1.575.8: Logbuch: Glas nicht mehr schwebend, sondern Knopf „🫙 Mein Glas“ in der Kopfleiste von Frage & Lichtblick (wackelt selten leicht); Zyklus-Kachel mit gleicher Bild-Trennlinie wie Ernährung.
- 1.575.9: Logbuch-Karten: Titel reservieren zwei Zeilen, damit Untertitel und Texte in allen Karten einer Reihe auf gleicher Höhe stehen; Kachel „Tragender Satz“ kürzer betitelt.
- 1.575.10: Logbuch: Knopf „Mein Glas“ glitzert und leuchtet (Glanz, Funkeln, Leuchtschein); Zyklus-Infos liegt im Bild, damit die Trennlinie wie bei Ernährung liegt; Kacheln füllen ihre Rahmen bis unten gleich hoch.
- 1.575.11: Logbuch: „Eingetragen“-Knöpfe bei Ernährung und Zyklus entfernt; überall derselbe Haken im grünen Kreis oben rechts; Zyklus-Infos als kleine Pille oben links im Bild.
- 1.575.12: Logbuch: Knopf „Mein Glas“ deutlich auffälliger auf dem Goldbalken (weißer Rand, weißer Leuchtschein, vier Sterne mit dunkler Kante, größere Flasche).
- 1.575.13: Logbuch Zyklus: auffälliger Knopf „Zyklus-Infos“ unten in der Karte (statt oben im Bild, verdeckte den Haken) und im Fenster Zyklus unter dem Datum.
- 1.575.14: Zyklus-Infos-Knopf passt in die Karte (Schrift ganz sichtbar, Pfeil ohne weißen Kreis).
- 1.575.15: Selbsterkenntnis: Bild-Karten nicht mehr abgedunkelt (Filter brightness/saturate aus modules/124 entfernt wirksam), Farben wie in den Illustrationen.
- 1.575.16: Website-Leiste: die drei roten Knöpfe APP, Abonnieren und Basecamp in unserem Gold mit dunkler Schrift (für alle Besucher).
- 1.575.17: Basecamp-Knopf in der Website-Leiste: Schrift schwarz (war auf Gold nicht lesbar).
- 1.575.18: Handy: In der Zeile „Neues Video“ sitzt jetzt rechts eine zweite Spalte mit zwei goldenen Knöpfen untereinander: Abonnieren und BaseCamp (am Desktop unverändert, dort ist BaseCamp im Menü).
- 1.575.19: Desktop: APP-Knopf in der Website-Leiste jetzt wirklich gold mit schwarzer Schrift (eine Theme-Regel hatte ihn rot gehalten).
- 1.575.20: Handy: Zeile unter dem Logo getrennt – links die Video-Pille mit Abonnieren, rechts als eigener goldener Knopf BaseCamp.
- 1.575.21: Handy: BaseCamp-Knopf so hoch wie die Video-Pille links.
- 1.575.22: Schnelleintrag: Kachel „Notiz“ heißt jetzt „Notiz für Tagebuch“ (📓) und speichert direkt im Tagebuch des Logbuchs, kein eigener Bereich „Noch ohne Bereich“ mehr; alte Notizen bleiben erhalten (unter Logbuch, mit „Zuordnen“). Logbuch „Im Überblick“: neue Kachel „Mein Tagebuch – Alle Einträge zum Nachlesen“.
- 1.575.23: Erfolge in jedem Bereich: Schnelleintrag „Erfolg“ fragt jetzt „Für welchen Bereich?“ (Logbuch, Nachtjournal, Selbsterkenntnis, Medialität, Matrix & Realität); in „Im Überblick“ jedes dieser fünf Bereiche steht dieselbe Kachel „Erfolge“, die Karte hat eine Auswahl, aus welchem Bereich die Erfolge angezeigt werden (Standard: der aktuelle Bereich, oder Alle Bereiche). Medialität: „Wahrnehmungen & Erkenntnisse“ ist jetzt eine normale Kachel im Raster statt der langen hellen Leiste. Alte Erfolge ohne Bereich zählen zum Logbuch.
- 1.575.24: Im Überblick: Selbsterkenntnis und Logbuch zeigen am Desktop 3 Kacheln je Reihe (2 Reihen), am Handy/in der App 2 je Reihe (3 Reihen); bei 5 Kacheln füllt die letzte die Reihe.
- 1.575.25: Nachtjournal „Im Überblick“: Kachel Traumdeutung entfernt, dafür Erfolge; Matrix & Realität: die 4 Bild-Kacheln am Desktop in einer Reihe (App bleibt 2×2).
- 1.575.26: Medialität „Im Überblick“: Desktop 3 Kacheln je Reihe (2 Reihen), Handy/App 2 je Reihe.
- 1.575.27: Matrix & Realität: obere Bild-Kacheln wieder 2×2; „Im Überblick“ mit 4 Kacheln: Desktop 4 nebeneinander, App 2×2.
- 1.575.28: Mentor-Portal-Menü: neben Mein Tag alle Labor-Bereiche (Logbuch, Selbsterkenntnis, Matrix, Nachtjournal, Medialität) in Gold, dann die lila Portale, dann BaseCamp und Tools (Gold); Talk im BaseCamp-Fenster ergänzt.
- 1.575.29: Mentor-Portal-Menü neu: Gold = Zähler, Schnell, Mein Tag, Labor, Relax, Tools, BaseCamp; Lila = nur „Mentor Portal“ (öffnet alle Portale). BaseCamp-Fenster: Startseite, 52 Wochen, Talk, Atlas, Academy, Relax.
- 1.575.30: BaseCamp-Menü: eigener Knopf Relax; BaseCamp-Fenster zusätzlich Tageskarte und Frage an FLUX (Tageskarte öffnet direkt, auf anderen Seiten über Entdecken).
- 1.575.31: EIN Menü für BaseCamp und Mentor Portal, überall gleich (Zähler, Schnell, Mein Tag, Labor, Relax, Tools, BaseCamp in Gold; Mentor Portal immer lila). Nur Schild und Rand wechseln mit der Welt.
- 1.575.32: Menü-Leiste mit zwei festen Schildern auf jeder Seite: links „‹ BaseCamp“ (Gold, führt zur BaseCamp-Startseite), rechts „Mentor Portal ›“ (Lila, führt zum Mentor Portal); die aktive Welt leuchtet.
- 1.575.33: Menü-Rahmen einheitlich in beiden Welten: goldener Rahmen, der rechts zum Mentor-Portal-Bereich in Lila übergeht.
- 1.575.34: Zurück-Knopf oben entfällt überall.
- 1.575.35: Menü unten: Knopf „Portale“ (Wandel mit Alma, Klartraum mit Luna, Astralreisen, Dissoziation, Übersicht) und Knopf „Mehr“ (Deep Dive, Matrixxer AI Mind, Traumdeutung, Ruhepol, Auswertung); AI-Mind heißt jetzt Matrixxer AI Mind.
- 1.575.36: Menü-Knopf „Mehr“ heißt jetzt „Vertiefen“ (Deep Dive, Matrixxer AI Mind, Traumdeutung, Ruhepol, Auswertung).
- 1.575.37: Menü-Knöpfe heißen jetzt „Stargates“ (Alma, Luna, Astralreisen, Dissoziation) und „Seelenportal“ (Deep Dive, Matrixxer AI Mind, Traumdeutung, Ruhepol, Auswertung).
- 1.575.38: Schild „BaseCamp“ oben führt jetzt auch aus dem Mentor Portal (z. B. Deep Dive) auf die BaseCamp-Übersicht, nicht mehr auf die Mentor-Portal-Übersicht (Welt wird beim Klick umgestellt); Schild „Mentor Portal“ umgekehrt.
- 1.575.39: Leuchtender Stern mit Schweif läuft langsam (9 Sekunden pro Runde) um den Menü-Rahmen: Gold, rechts beim Mentor Portal Lila.
- 1.576.0: FLUX-Fragen: Jede Mail an den Kunden (Link, Bestätigung, Antworten von FLUX, BaseCamp-Antwort) geht als Kopie mit '[Kopie]' im Betreff auch an die Admin-Adresse.
- 1.576.1: Stern um den Menü-Rahmen kleiner, weißlicher, weicher und langsamer (16 Sekunden pro Runde).
- 1.576.2: FLUX-Frage im Admin: Knopf 'Testmail nur an mich senden' (gleiche Mail wie an den Kunden, nur an die Admin-Adresse, kein Versand an den Kunden).
- 1.576.3: Stern noch kleiner, noch langsamer (26 Sekunden pro Runde), Kern weißer und leuchtender.
- 1.576.4: Admin-Ansicht FLUX-Frage (BaseCamp): Knopf 'Testmail nur an mich' neben 'Nur speichern' (vorher nur im WordPress-Backend).
- 1.576.5: Stern nur noch halb so groß.
- 1.576.6: Menü am Handy/in der App kleiner: 5 Punkte pro Reihe, passt auf 2 Zeilen statt 3.
- 1.576.7: Menü am Handy/in der App: zweite Reihe (4 Punkte) mittig, alles gleichmäßig verteilt.
- 1.576.8: Eigene Menü-Symbole: Stargates = leuchtender Portalring mit Stern, Seelenportal = Torbogen mit Seelenstern (hellviolett mit Schein).
- 1.576.9: BaseCamp-Karte im Menü: Startseite und Relax entfernt (sind schon als Schild und Knopf im Menü).
- 1.576.10: Labor-Karte als große Bild-Karten (2 pro Reihe, letzte breit): großes leuchtendes Symbol, Name, Beschreibung, Status-Chip; Plus-Knöpfe entfernt (auf Wunsch).
- 1.576.11: Seelenportal-Karte: Ruhepol und Auswertung getauscht, Auswertung als ganze Zeile (feste Reihenfolge: Matrixxer AI Mind, Deep Dive, Traumdeutung, Ruhepol, Auswertung).
- 1.576.12: Labor-Karte: Farben der Symbole, Lichtschimmer und Oberlinie heller und leuchtender.
- 1.576.13: Stargates- und Seelenportal-Karte als große leuchtende Bild-Karten wie Labor (2 pro Reihe); Übersicht aus Stargates entfernt (auf Wunsch).
- 1.576.14: Mein Tag / Check In: Titel und Zeile (Abhaken/Starten) der Üben-Kacheln wieder lesbar (dunkle Schrift auf sandfarbenem Streifen), Chips lesbar.
- 1.576.15: Eigene Symbole für alle Kacheln in Stargates (Alma Schmetterling, Luna Mond, Astral Umlaufbahn, Disso Doppelkreis) und Seelenportal (AI Mind Netz, Deep Dive Welle mit Pfeil, Traumdeutung Kristallkugel, Ruhepol Meditation, Auswertung Kurve).
- 1.576.16: Mein Tag / Check In: Üben-Kacheln wie Labor-Karten (glanzschwarz, Goldrand, goldene Schrift), heben sich vom Sand ab.
- 1.577.0: Atmen: Dauer 5 Min / 10 Min / Frei üben für 4-6, 4-8-3, Herzkohärenz, Wechselatmung (zusätzlich 3 Min) im Startbildschirm; Wochenplan und BOLT lassen sich mit sichtbarem Pfeil (Zuklappen-Knopf oben und unten) wieder zuklappen.
- 1.577.1: Atmen: Dauer 3 / 5 / 10 Min / Frei üben jetzt für alle Atemübungen mit festem Rhythmus (Zwerchfell, 4-6, 4-8-3, Box, Wechsel, 4-7-8, Summen, Herzkohärenz).
- 1.578.0: Atmen/Wochenplan: Schalter "Plan behalten" oder "Jede Woche neu" (Standard: behalten, Wochenfrage nur noch bei "Jede Woche neu"); Dauer (3/5/10 Min. oder Frei üben) je Planeintrag, in der Übersicht sichtbar und bei "Heute dran" automatisch eingestellt.
- 1.578.1: Hypnose: aktiver Knopf "Klang an" (und gleiche Knöpfe) mit weißer Schrift.
- 1.579.0: Atmen/Wochenplan neu geordnet: Tageskarten Mo–So oben (heute hervorgehoben), darunter klappbare Karten "Plan vorschlagen lassen", "Plan selbst bauen/ändern" und "Einstellungen zum Plan" (alle mit Pfeil).
- 1.579.1: Atmen: Option "Ohne Timer (frei)" bei allen Rhythmus-Übungen: läuft endlos, ohne Zahlen und ohne Zeitanzeige, nur Kugel und Hinweis.
- 1.579.2: Atmen: Dauer-Auswahl (3/5/10 Min. oder Ohne Timer) direkt auf jeder Übungs-Kachel; "Mehr" öffnet in der Kachel statt über die ganze Breite.
- 1.579.3: Atmen: Startbildschirm der Übung zeigt jetzt wirklich "Ohne Timer (frei)" neben 3/5/10 Minuten (die Option fehlte dort).
- 1.579.4: Atmen: "Ohne Timer" zeigt weiter Atemzüge gesamt und vergangene Zeit (zählt hoch), nur ohne festes Ende.
- 1.579.5: Mein-Fortschritt-Kachel (.mxfn-ek) in Gold mit dunkler Schrift, hebt sich vom dunklen Hintergrund ab.
- 1.586.0 (29.11.2026) Deep Dive im Mentor Portal: eine Reiterzeile (Gespräch, Protokoll, Ego & Aspekte) in der Kopfkachel wie AI Mind, Zurück-Knopf weg, Türkis durch Flieder ersetzt. Ego & Aspekte sieht aus wie die Selbsterkenntnis, nur in Violett/Flieder: mxp_dd_css() (modules/78-portal.php) übernimmt die Selbsterkenntnis-Regeln aus dem Design-System und tauscht die Farben (mxp_dd_farben), Body-Klasse mxp-dd-seite; Erklärkachel startet dort am Handy zugeklappt. Meine Analyse: Zeilen der Liste „Vergangene“ nicht mehr abgeschnitten. AI Mind: Kachel „Meine früheren Gespräche“ in der Farbe der Kopfkachel. Atem-Wochenplan: helle Schrift auf den schwarzen Zeilen und Tagesköpfen. Vorschau-Bühne: tests/deep-dive-seite.php.
- 1.587.0 (29.11.2026) Der Beobachter ist kein Aspekt, sondern die Ebene darüber (Wunsch von Nicki): in „Wer ist gerade am Steuer?“ eigene Zeile über dem Raster (dafür 7 statt 6 Aspekte), Kachel „Du beobachtest gerade“, über dem Tagesbalken eine eigene Linie plus „Heute x % im Beobachter“, in der Schnellauswahl ganz oben und abgesetzt; ein Tipp zählt weiter als Wechsel; im Rad sitzt er wie bisher in der Mitte. Selbsterkenntnis ruhiger: „Wer war heute am Steuer?“ wieder dunkel mit feinem Goldrand (goldene Fläche aus 1.585.6 entfällt), weiße Karte in den Fenstern jetzt helles Sand ohne orangen Rand; die vier Karten bleiben unverändert. Gilt über mxp_dd_css() genauso in Ego & Aspekte (Lila). Fehler aus 1.586.0 behoben: mxp_dd_css() hatte eine Handy-Regel („volle Breite“) aus einem @media-Block ohne den Block übernommen, dadurch war Deep Dive am Desktop zu breit; jetzt bleiben @media-Blöcke erhalten und es werden nur Regeln mit Farben übernommen. Deep Dive: „Das ist festgehalten“ dunkel und lesbar.
- 1.588.0 (29.11.2026) Deep Dive klarer (Nicki: „zu sehr ein Brei, nicht professionell genug“): ein dunkler Rahmen (#171233), darin Schrift und feine Linien statt gefüllter Flächen, genau eine helle Farbe (#cdbcff) für Aktives und den Hauptknopf. Kopf flach mit drei umrandeten Reitern; die vier Teile als schlanke Reiter mit Unterstrich; die 9 Schritte als eine Fortschrittszeile, Namen klappen per Tipp auf; Eingabe und „Senden“ in einer Zeile; „Das ist festgehalten“ am Handy zugeklappt, am Desktop rechts neben dem Gespräch; Gesprächszeit als dünne Zeile mit „nachbuchen“ als Link; Protokoll: ganze Zeile öffnet, Papierkorb klein. Hinweistext gekürzt auf „Wird automatisch gespeichert und steht im Protokoll.“ (von Nicki freigegeben). Regeln: Block „1.588.0“ in mxp_dd_css_fest() (modules/78-portal.php).
- 1.588.1: Deep Dive 1 fragt zuerst, worum es geht (Trigger), erst danach Belastung und Körper.
- 1.589.0 (29.11.2026) Ego & Aspekte im Mentor Portal klarer, gleiches Prinzip wie das Gespräch (1.588.0, gefällt Nicki „viel besser“): dunkle Flächen mit feiner Linie statt Verläufen und Leuchten, helle Farbe nur für „Gerade am Steuer“ und Aktives; Aufbau und Funktionen unverändert, Fenster (Karten, die aufgehen) bleiben helles Flieder. Block „1.589.0“ in mxp_dd_css_fest(). Platzhalter im Gespräch gekürzt auf „Deine Antwort …“. Selbsterkenntnis im BaseCamp bleibt Schwarz/Gold.
- 1.590.0 (29.11.2026) Deep Dive Protokoll mit Struktur wie bei den Träumen: Suchfeld, Auswahl nach Art (Deep Dive 1/2/3) und Stand (begonnen, abgeschlossen, nur mit Angaben), nach Monaten gruppiert (neuester Monat offen), je Monat zuerst 6 Zeilen mit „Weitere zeigen“. Roter Hover auf den Zeilen behoben. Vorschau: tests/deep-dive-seite.php?viele=1.
- 1.590.1: Protokoll zeigt immer nur die ersten 6 (nur der oberste Monat offen, auch bei Suche/Filter).
- 1.591.0 (29.11.2026) Ego & Aspekte bekommt, was das Mentor Portal vom BaseCamp unterscheidet (mxbn_html mit 'mp' => 1): neuer Block „Vertiefung im Mentor Portal“ mit Gespräch mit einem Aspekt (Aspekt wählen, dann das geführte Gespräch), Deep Dive, Mein Weg (Kurve Mitspieler zu Beobachter) und Wissen; im Aspekt-Profil „Gespräch mit ihm führen“ und „Mit diesem Aspekt in den Deep Dive“ (öffnet Deep Dive 2, der Aspekt steht schon fest: ?dd=2&asp=…); in der Trigger-Karte „Trigger im Deep Dive verarbeiten“ (?dd=1). Die Deep-Dive-Kachel aus „Im Überblick“ steht dort im neuen Block. Selbsterkenntnis im BaseCamp unverändert.
- 1.592.0 (30.11.2026) Atmen, Wochenplan selbst ändern: eine Zeile je Tageszeit (Übung + Dauer nebeneinander), „Für alle 7 Tage“ als eigene dunkle Kachel, Tage zum Aufklappen mit Kurzvorschau (heute offen), Speichern-Leiste unten fest sichtbar.
- 1.593.0 (30.11.2026) Logbuch „Mein Tag bisher“ passend zu den anderen Kacheln: goldener Kopfbalken, dunkler Körper mit Goldrand, Einträge in Creme mit goldener Uhrzeit (vorher mintgrün mit türkisem Rand).
- 1.593.1: Atmen Wochenplan: Schrift in der dunklen Kachel „Für alle 7 Tage“ hell und lesbar, Dauer-Feld breiter (kein Abschneiden).
- 1.594.0 (30.11.2026) Atmen „Mein Wochenplan“ als Tabelle: Tage untereinander, Tageszeiten als Spalten (Handy: je Tag eine Karte mit drei Zeilen), heutiger Tag goldfarben mit Schild, freie Zeiten als Strich.
- 1.594.1: Check-in, Karte „Mein tragender Satz“: unten grauer Link mit Zahnrad „Tragenden Satz anpassen oder ändern …“, führt in Konto & Einstellungen, Mein Tag, Satz.
- 1.594.2: Atmen Wochenplan: Schild „heute“ lesbar (Gold auf Schwarz, am Handy umgekehrt).
- 1.595.0 (30.11.2026) Atmen Wochenplan: ✏️ je Tag öffnet die Felder des Tages direkt in der Tabelle (Speichern/Abbrechen), „Alle Tage ändern“ oben, Zeile „Plan selbst ändern“ entfällt, „Plan löschen“ als grauer Link unter der Tabelle.
- 1.595.0 (Ergänzung): Tippfeld-Knopf „Eintragen“ (Gefühl, Körper) in Check-in und Logbuch gold mit dunkler Schrift, vorher dunkelblau auf dunkel.
- 1.595.1: Fehlerbehebung Wochenplan (Plan blieb leer, weil am Funktionsende das return fehlte).
- 1.596.0 (30.11.2026) Logbuch: Frage des Tages und Lichtblick haben wie das Tagebuch die Tagesauswahl (‹ Datum ›), so lassen sich auch frühere Tage beantworten bzw. eintragen. Frage des Tages nutzt die Frage des gewählten Tages, Lichtblick für frühere Tage wird mit dem Datum im Zähler Dankbarkeit gespeichert.
- 1.596.1: Atmen Wochenplan: „Wie soll dein Wochenplan laufen?“ (Plan behalten / Jede Woche neu, ggf. Quelle) steht direkt unter der Tabelle, die aufklappbare Zeile „Einstellungen zum Plan“ entfällt.
- 1.596.2 (30.11.2026) Meine Analyse, Ergebnis ruhiger und lesbarer: eine Spalte mit aufklappbaren Bereichen und Kurzvorschau, Fließtext mit begrenzter Breite, Daten und Mengen hervorgehoben; Farben wie im Mentor-Portal-Menü (schwarzer Rahmen mit hellem Flieder-Schein, leuchtendes Flieder mit dunkler Schrift für aktive Bereiche, Tabs und Knopf), Gold nur noch entfernt.

- 1.597.0: Gesprächszeit im Mentor Portal dezent: unten statt oben, kleine Fliederzeile mit dünnem Balken (max. 220 px), Gold ab 30 %, weiches Rot ab 10 %, Nachbuchen-Knopf als Flieder-Schild mit Goldrand, Erklärung nur als Tooltip (Warnung ab 10 % sichtbar). Admin: Beitragstext der YouTube-Beiträge lesbar (Sand-Fläche mit dunkler Schrift).
- 1.598.0: Meine Analyse neu aufgebaut: Reiter als Text mit Linie, links Startkarte mit Ring und einem Knopf (Quellen klein darunter), rechts „Zuletzt“ mit den letzten Analysen, unten schmale Gesprächszeit mit Nachbuchen-Knopf (immer sichtbar).
- 1.599.0: Meine Analyse: Datenquellen direkt auf der Seite an- und abwählen (Knopf „Quellen auswählen“, fünf Gruppen, Auswahl-Chips, sofort gespeichert, gleiche Freigaben wie in den Einstellungen, Zähler live, Start-Knopf aus bei 0 Quellen).
- 1.600.0: Matrixxer AI-Mind neu gestaltet im Flieder-Look mit Gold-Akzent: Kopfzeile ruhig, links frühere Gespräche, rechts der Chat (flieder Blasen, runde Eingabe, Senden-Knopf Flieder mit Goldrand), unten schmale Gesprächszeit mit Nachbuchen. Am Handy Chat zuerst.
- 1.600.1: AI-Mind: Gesprächszeit nur noch einmal (in der Kachel), die doppelte Zeile unter der Kachel entfernt.
- 1.601.0: Meine Analyse, AI Mind und Traumdeutung in gemeinsamem helleren Flieder (Rahmen #2a1f78, Flächen #3b2f95, Rand #a99bf5); Schnelleinstieg (Meine Analyse / Traumdeutung / Ruhepol) unten über der Gesprächszeit
- 1.601.1: Schnelleinstieg nur noch in der Mentor-Portal-Übersicht; Traumdeutung-Seite (Liste, Suche, Chips) im dunklen Flieder wie Analyse/AI Mind
- 1.602.0: Schnelleinstieg als drei Karten (Meine Analyse / AI-Mind / Traumdeutung) in der Mentor-Portal-Übersicht; Deutungs-Box und Reiter Traum/Deutung im dunklen Flieder
- 1.602.1: Schnelleinstieg-Karten wieder entfernt (Übersicht im Mentor Portal wie vorher)
- 1.602.2: Analyse, AI Mind, Traumdeutung ruhiger: dunkle Hauptfläche (#0f0b2a/#171240), dünne Linien, Gold und mittleres Lila nur als Akzent
- 1.602.3: Farbschema M3 für Meine Analyse, AI Mind, Traumdeutung: Rahmen schwarz mit Goldkante (#0b0818/#8a7440), Listen und Karten mittleres Lila (#4a3d96, Zeilen #3a2f80), Lesefläche helles Flieder (#e4dcf8, Text #241a52), Knöpfe mittellila #8f77e0
- 1.602.4: Ruhigeres Schema: nur eine helle Fläche (Chat/Lesekarte #e4dcf8), alles andere schwarz mit dünner Goldlinie, Knöpfe Gold (#d9b95f), kein mittleres Lila mehr; Zähler in der Gesprächsliste untereinander
- 1.602.5: Liste links und Karte rechts immer gleich hoch (AI Mind, Traumdeutung, Meine Analyse); Analyse im selben Schema: schwarz mit Gold, nur die Lesefläche (Details rechts) helles Flieder
- 1.603.0: Admin KI-Kosten: Direktlink 'Guthaben bei Anthropic aufladen' (Anthropic Billing) zum Nachkaufen von Gesprächszeit
- 1.603.1: Traumliste: Finden & Verstehen, Nach Datum filtern, Nach Art filtern in Gold mit schwarzer Schrift
- 1.604.0: Admin KI-Kosten: Restguthaben (Eintrag minus gezählte Kosten), rot fett und E-Mail einmal täglich bei Unterschreiten der Grenze (Standard 5 $)
- 1.604.1: Meine Analyse: helle Schrift auf den schwarzen Flächen (Untertitel, Quellen-Zeile)
- 1.604.2: Meine Analyse: Reiter als runde Knöpfe (feine Goldlinie, aktiver Reiter Gold mit schwarzer Schrift)
- 1.604.3: Deep Dive (Gespräch/Protokoll) im Schwarz-Gold-Schema: Rahmen schwarz mit Goldkante, Reiter und Knöpfe Gold, Antworten und Eingabe helle Lesefläche
- 1.604.4: Deep Dive im Mentor Portal: Beispiel-Vorschläge unter der Frage ausgeblendet
- 1.605.0: Deep Dive als Prozess: Schritte 1 bis 3 verknüpft (Reiter mit Stand, Weiter zum nächsten Schritt, Vorwissen für die Begleitung), Formular heißt "Selbst eintragen", Felder lesbar
- 1.605.1: Deep Dive Reiter luftiger und Nummern lesbar, Gesprächszeit nachbuchen als goldener Knopf
- 1.605.2: Ego & Aspekte im Mentor Portal zeigt nur noch die Vertiefung (Gespräch mit einem Aspekt, Deep Dive, Mein Weg, Wissen); Rad, Wechsel, Trigger, Überblick bleiben im BaseCamp
- 1.605.3: Selbsterkenntnis Im Überblick mit Wissen und Mein Weg (6 Kacheln), beides aus Ego & Aspekte entfernt; Kachel Wer war heute am Steuer in Creme mit dunkler Schrift
- 1.605.4: Mein Weg als Knopf in Mein Fortschritt (Selbsterkenntnis wieder 6 Kacheln), Steuer-Kachel in Creme jetzt mit stärkerer Regel
- 1.605.5: Reiter Ego & Aspekte im Deep Dive (Mentor Portal) entfernt, Seite und Code bleiben
- 1.605.6: Mein Weg als Reiter oben in Mein Fortschritt (Selbsterkenntnis) statt Knopf unten
- 1.605.7: Mein Weg Reiter mit Ausweich-Link, falls das Skript der Selbsterkenntnis nicht geladen ist
- 1.605.8: Mein Weg in Mein Fortschritt: Schrift dunkel auf hellem Grund, lesbar
- 1.606.0: Grundwissen über die Stimmen im Kopf (Archonten/Programme, nur das Herz ist still) in allen KI-Gesprächen, zum Abschluss jedes Gesprächs
- 1.606.1: Stimmen-Grundwissen als Weg in 5 Schritten (kennenlernen, woher, unterscheiden, Lüge erkennen, ins Herz) statt kurzem Schluss
- 1.607.0: Wissen im Überblick mit Reiter 'Stimmen in deinem Kopf: Wahrheit oder Lüge'; Selbsterkenntnis: zwei Knöpfe 'Das große Bild' und 'Die Stimmen im Kopf'
- 1.607.1: Im großen Bild eine Kachel 'Stimmen in deinem Kopf: Wahrheit oder Lüge' mit Knopf zur Infokarte (nach Punkt 9 Erkennen)
- 1.607.2: Knöpfe 'Das große Bild' und 'Die Stimmen im Kopf' goldgefüllt mit schwarzer Schrift
- 1.607.3: Symbole der Knöpfe große Bild (Auge) und Stimmen im Kopf (Sprechblase) als dunkle Linien-Symbole
- 1.607.4: Dissoziation im Mentor Portal ohne Bereich Matrix & Realität (nur Übungsreihe)
- 1.607.5: Klartraum mit Luna ohne 'Mein Tag im Kloster' (Kachel und Links entfernt)
- 1.608.0: Klartraum mit Luna: fester Reiter-Kopf (Start, Mit Luna sprechen, Übungen, Mein Unterricht, Nachtlabor), Inhalt wechselt ohne Seitenwechsel; Kacheln-Hub entfernt
- 1.608.1: Luna ohne Zurück-Knopf, Überschriften lesbar (gold), zweite Reiterleiste schwarz-gold
- 1.608.2: Luna-Reiter 'Nachtlabor' heißt jetzt 'Mein Fortschritt'
- 1.609.0: Klartraum mit Luna neu: 4 Reiter (Heute, Mit Luna sprechen, Lehrplan, Mein Weg), Übungen im Lehrplan, Fortschritt/Erkenntnisse/Lehrerin in Mein Weg, schwarz-gold-creme Optik
- 1.610.0: Klartraum mit Luna im Stil von Meine Analyse (schwarz/Gold, helle Lesefläche), 6 Reiter inkl. Übungen, Lehrplan ohne Übungen, Fortschritt und Erkenntnisse eigene Reiter; Mehr-laden-Knopf (Träume, Logbuch) gold
- 1.610.1: Mehr-laden-Knopf bei Meine Träume und Logbuch mit stärkerer Regel gold
- 1.611.0: Astralreisen und Dissoziation: drei Kacheln in einer Reihe (1. mit Überschrift, gesperrt bis Anfang 2027, Inhalt nur für die Leitung sichtbar; 2. und 3. öffnen Mitte 2027)
- 1.612.0: Klartraum mit Luna: Reiter Übungen, Lehrplan, Erkenntnisse und Sprechen komplett neu gestaltet (einheitliche Aufklapp-Bereiche, Zahlenkacheln, Akzentfarbe je Reiter); neue Gesprächsübersicht mit freiem Sprechen, Wochenrückblick und allen geführten Gesprächen
- 1.612.1: Luna: Aufklapp-Bereiche per Skript sicher bedienbar, Reiterwechsel ohne Zwischenspeicher
- 1.612.2: Luna: Bereiche waren unsichtbar (Klassenname kollidierte mit einer Schaltfläche in der App), Klassen umbenannt
- 1.613.0: Luna: Übungen, Lehrplan, Erkenntnisse am Desktop mit Liste links und Inhalt rechts, am Handy aufklappbar; dunkle Flächen mit Goldkante statt Flieder
- 1.613.1: Luna: Karte Jetzt dran lesbar
- 1.613.2: Luna: Zahlenkacheln in Gold, Karte Jetzt dran vorausgeklappt
- 1.614.0: Luna Mit Luna sprechen: Liste links (Klassen einklappbar, aktuelle offen), Chat rechts und dunkel in Gold; am Handy Chat oben. Fortschritt ist jetzt ein Bereich in Erkenntnisse, der Reiter entfällt.
- 1.615.0: Mein Tag kompakter: Titel und Zähler in einer Zeile, Heute Pause neben Mein Tag bisher, flache Stationen-Kacheln (Symbol links), niedrigere Reiter. Nichts entfernt.
- 1.615.1: Mein Tag: Was soll hier stehen und Zähler einstellen gleich gestaltet und nebeneinander.
- 1.615.2: Mein Tag: Fußknöpfe einzeilig, Zähler einstellen ohne (im Konto).
- 1.615.3: Frage des Tages: Frage im dunklen Blatt hell und lesbar.
- 1.615.4: Lichtblick und weitere Blätter: Hinweis- und Beschriftungstexte im dunklen Blatt hell.
- 1.615.5: Frage des Tages und Lichtblick: Text im dunklen Blatt jetzt wirklich hell (stärkere Regel).
- 1.615.6: Logbuch-Fenster neues Design: Sand-Fläche, dunkle Kopfleiste mit goldenem Titel, Sand-Fußleiste (Frage des Tages, Lichtblick u.a.).
- 1.615.7: Logbuch-Fenster: Sand-Hintergrund auch im Inhaltsbereich (Seite schien durch).
- 1.615.8: Logbuch-Fenster: Sand zusätzlich per Innenschatten (Fenster-Inhalt war bei Nicki durchsichtig).
- 1.615.9: App: das Menü-Skript machte Logbuch-Fenster per Inline-Style durchsichtig (Design blinkte hell, dann alt); Fenster jetzt ausgenommen.
- 1.615.10: Tragender Satz: +1-Knopf klein und rechts neben dem Zähler statt quer über die Breite.
- 1.615.11: Träume (Nachtlabor): Hintergrundkachel in dunklem Lila statt Fast-Schwarz.
- 1.615.12: Deep Dive: Gesprächszeit als eigene Kachel in dunklem Lila (für alle Gespräch-Reiter und Protokoll).
- 1.615.13: Deep Dive: Gesprächszeit-Kachel liegt unterhalb der großen Kachel (nicht mehr darin), nur sichtbar wenn Deep Dive offen ist.
- 1.615.14: Deep Dive: Gesprächszeit-Kachel wirklich unterhalb der großen Kachel (1.615.13 enthielt die Änderung nicht).
- 1.616.0: Klartraum mit Luna: Start ist jetzt eine Übersicht (Weitermachen öffnet laufende bzw. nächste Stunde, vier Kacheln, letzter festgehaltener Punkt, Wochenrückblick, Gesprächszeit als dunkellila Kachel unten); Luna kennt im freien Gespräch ihren Stand im Lehrplan.
- 1.616.1: Luna-Lehrplan: „Klassenarbeit“ heißt jetzt überall „Meilenstein“
- 1.617.0: Luna-Lehrplan Etappe 1: Probenacht (Klasse 2), Achtsamkeit (Klasse 3), Erwartung und Gewissheit (Klasse 4), Fehlersuche (Klasse 5), Kernpfad (Luna wählt Checks und Techniken, Rest freiwillig), Protokoll-Wochen mit Meilenstein als neue Klasse 6, Halten als Klasse 7 mit Probelauf, Missionskarte und nächstem Nachtplan; Schleife bei noch keinem Klartraum
- 1.618.0: Luna Etappe 2: Nacht-Modus (Reiter Nacht): dunkel mit großer Schrift, Abend (Satz, Missionskarte, Wecker-Plan), Nachts wach (MILD, SSILD, WILD Schritt für Schritt, 15-Minuten-Timer), Morgen (60 Sekunden still, Traum per Tippen oder Sprache direkt ins Traumprotokoll)
- 1.619.0: Luna Etappe 3: Dranbleiben: Serie und Rekord, 8-Wochen-Kurve (erinnerte Tage und Klarträume), Ein-Minuten-Version nach Pause (zählt als Tag), Luna begrüßt nach Pause ohne Vorwurf, Morgen-Erinnerung per E-Mail zur Ortszeit (im Nacht-Modus einstellbar)
- 1.620.0: Luna Etappe 4: Einschlafreisen (Audio, Upload im Admin-Bereich des Nacht-Modus), gemeinsame Klartraum-Nacht (Fr auf Sa), FLUX-Nacht (einmal pro Woche, Wochentag und Text einstellbar, Anmeldung, Symbole am Morgen), Neu-Liste und Funktionen aktualisiert
- 1.621.0: Luna: Reiter Lehrplan entfällt, Liste im Reiter Lehrplan & Luna zeigt jetzt auch alle Übungen mit Klassenziel und Knopf Jetzt dran; Kurs-Optionen weiter über Link
- 1.622.0: Luna: jede Übung öffnet zuerst die Karte (Worum es geht, Dauer, Empfehlung Lektion), Luna startet erst nach Übung beginnen
- 1.623.0: Luna: Reiter Heute üben (Check-in oben, Kernpfad-Karte, Klassenlisten raus), Check-in-Knopf auf Start, ruhigere Optik (Zahlenzeile, helle Karten, einheitliche Goldlinien)
- 1.624.0: Luna Nacht-Seite neu: Kacheln (Heute Nacht, Wecker, Einschlafreise, Nachts wach, Morgen, Gemeinsame Nacht, FLUX, Nur für dich), Inhalt öffnet darunter
- 1.625.0: Luna Nachts wach als nummerierter Ablauf (Aufschreiben, 15 Min Timer, Technik mit allen Schritten, Einschlafen); Formularfelder in der Nacht-Seite dunkel statt hell auf hell
- 1.726.10: Admin (Handy/App): Text direkt auf dem schwarzen Körper (Überschriften, Beschriftungen, Beitragszeilen) hell statt dunkelblau, Text in hellen Kacheln bleibt dunkel.
- 1.726.11: Admin: Regel für helle Schrift auf Schwarz griff nicht (Ausnahmen waren zu weit gefasst), jetzt nur innerhalb des Admin-Bereichs.
- 1.727.0: Admin → Neue Wörter: Knopf „🔎 KI recherchieren“ je Wort und „Alle recherchieren“ (je 3 auf einmal). Die KI sucht im Internet, erklärt die Bedeutung, begründet die Einordnung und füllt Kategorie und Oberaspekt vor; Quellen werden verlinkt. Kosten laufen über das KI-Budget.
- 1.727.1: Neue Wörter: Passt keine Kategorie, schlägt die KI eine neue vor („➕ Neue Kategorie“ mit änderbarem Namen); bei „Übernehmen“ wird sie angelegt. Nicht bei Gefühlen (feste Kategorien).
- 1.728.0: Neue Wörter: Die KI prüft, ob ein Wort im richtigen Feld getippt wurde (z. B. Körperempfindung unter Gefühl), und verschiebt es mit Hinweis ins passende Feld samt Kategorie. Neues Dropdown „Feld“ je Wort zum Selbst-Verschieben; der Eintrag der Person bleibt unverändert.
- 1.729.0: Mentor-Portal-Startseite: kleiner Knopf „💬 Frei sprechen“ in der Kachel von Alma, Luna und Cognitus (Cognitus vorerst nur für die Leitung); Seelenportal-Menü: 6 gleich große Kacheln in 2 Spalten und 3 Reihen (Analyse mit Alma ohne Listenkachel).
- 1.729.1: Portal-Startseite: Knopf heißt jetzt „Freies Gespräch mit Alma/Luna/Cognitus“.
- 1.730.0: Seelenportal-Menü: jede der 6 Kacheln erklärt sich mit 3 kurzen Punkten.
- 1.730.1: Seelenportal-Karte am Computer breit (bis 1000 px) mit kompakten Kacheln, damit nicht gescrollt werden muss; am Handy ohne Erklärpunkte.
- 1.813.2: Mentor Portal: die Zeile „⏳ Jede Nachricht kostet etwa 1 bis 3 Cent deiner Gesprächszeit“ (und die gleichartigen Zeilen bei Analyse und Traumdeutung) ist überall ausgeblendet, ein neuer Hinweis folgt.
- 1.813.3: Shop am Handy-Browser: Suchleiste war riesig (Höhe 420 px), jetzt wieder eine schmale Zeile.
- 1.813.4: Produktseiten am Handy-Browser: Shop-Leiste (Zurück zum Shop, Essenzen, Transmissionen, Kurse, Coaching, Kostenlos) füllt die Reihen gleichmäßig statt ausgefranst.
- 1.813.5: Shop-Leiste am Handy als festes Raster: alle Knöpfe gleich groß, 2 pro Reihe, Zurück zum Shop und ein einzelner letzter Knopf über die ganze Breite.
- 1.813.6: Shop-Leiste auf Produktseiten am Handy: eine Reihe, links Zurück zum Shop, rechts ein Auswahlmenü mit Shop Übersicht und allen Bereichen (am Computer unverändert).
- 1.813.7: Produktseiten im neuen Design haben die Sprungmarke #kaufen an der Bestell-Karte (für die Knöpfe in der neuen Mentor-Portal-Beschreibung).
- 1.814.0: Neue, kürzere Produktbeschreibung fürs Mentor Portal (Produkt 39562) wird einmalig eingesetzt; die alte bleibt im Produktfeld _mxmp_beschreibung_alt gesichert.
- 1.814.1: Automatisches Einsetzen der Mentor-Portal-Beschreibung wieder entfernt (wird von Hand in WooCommerce eingefügt).
- 1.814.2: Produktseiten im neuen Design: die Standard-Liste Ähnliche Produkte steht jetzt ganz unten, nicht mehr über der Beschreibung.
- 1.814.3: Änderungen an der Mentor-Portal-Produktseite zurückgenommen (Sprungmarke, Ähnliche Produkte unten); die ursprüngliche Beschreibung wird einmalig aus der Sicherung wiederhergestellt.
- 1.814.4: Das automatische Wiederherstellen der Mentor-Portal-Beschreibung ist wieder entfernt; im Plugin steht keine Produktbeschreibung mehr.
- 1.814.5: Die ursprüngliche Mentor-Portal-Beschreibung wird noch einmal aus der Sicherung wiederhergestellt (danach wird der Schritt wieder entfernt).
- 1.814.6: Wiederherstellungs-Schritt für die Mentor-Portal-Beschreibung wieder entfernt (hat funktioniert).
- 1.997.0: Academy: gehört im Menü zum Seelenportal (Mentor Portal), auf der Besucherseite ebenso; Starten, Weiter und Links aus dem Nachtlabor springen direkt zur Lektion; Vorige/Nächste Lektion; Zurück-Taste geht einen Schritt zurück; Kapitelspalte bleibt am Desktop stehen; Technik-Kacheln, Übung und Knopf in Sand und Gold.
- 1.997.1: Academy: 118 Textstellen überarbeitet (Sicht von Nicki & Jonathan, keine Beleg-Hinweise, richtige Wegweiser ins Nachtlabor, einheitliche Zahlen, Stufen heißen in der Dissoziation Tiefen, Studien nachgeprüft).
- 1.997.2: Academy: Kapitelspalte bleibt am Desktop auch im Website-Rahmen stehen.
