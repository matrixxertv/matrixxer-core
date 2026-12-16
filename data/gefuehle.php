<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
/*
 * Zentrale Gefühle-Liste: Kategorien, Gefühle und der Hauptaspekt, zu dem jedes Gefühl standardmäßig gehört.
 * Seit 1.887.0 gehören die Gefühle zu den 12 Hauptaspekten (modules/142-hauptaspekte.php, data/hauptaspekte.php).
 * Alle Auswahlen im Plugin (Check-in, Logbuch, Zyklus, Widerstände, Tagebuch, Traum) lesen diese eine Liste (modules/119-gefuehle.php).
 * Format je Kategorie: array( Symbol, Name, 'Wort=Nr|Wort=Nr|…' ). Nr = Nummer des Hauptaspekts (1 bis 12), - = keinem Aspekt zugeordnet (Beobachter und Verbundenheit).
 * Ein vorangestelltes + markiert Wörter, die seit 1.527.0 neu sind.
 * Im Admin (Inhalte, Gefühle) lässt sich jede Zuordnung ändern; die Änderung gilt vor dieser Liste.
 */
return array(
	array( '😊', 'Froh und leicht', 'Fröhlich=9|Glücklich=9|Begeistert=9|Lebendig=9|Verspielt=9|Euphorisch=9|Leicht euphorisch=9|Leicht=9|Zufrieden=9|Dankbar=9|Stolz=11|+Heiter=9|+Gut gelaunt=9|+Beschwingt=9|+Amüsiert=9|+Genussvoll=9|+Erfüllt=9|+Befreit=9|+Optimistisch=9|+Naiv=9|+Leichtsinnig=9|+Albern=9|+Unbekümmert=9|+Oberflächlich=9' ),
	array( '😌', 'Ruhig und geborgen', 'Ruhig=9|Gelassen=9|Friedlich=9|Entspannt=9|Ausgeglichen=9|Zentriert=9|Geborgen=5|Im Vertrauen=9|+Erleichtert=9|+Sicher=5|+Behütet=5|+Angekommen=9|+Neutral=1' ),
	array( '💪', 'Klar und kraftvoll', 'Klar im Kopf=6|Konzentriert=6|Motiviert=6|Energiegeladen=9|Mutig=11|Selbstbewusst=11|Entschlossen=11|Neugierig=9|Kreativ=9|Inspiriert=9|Hoffnungsvoll=9|+Stark=11|+Souverän=11|+Gestärkt=11|+Standhaft=11|+Tatkräftig=6|+Fokussiert=6|+Ehrgeizig=6|+Zuversichtlich=9' ),
	array( '💞', 'Verbunden und weich', 'Voller Liebe=5|Verbunden=5|Offen=5|Mitfühlend=5|Gerührt=5|Sentimental=5|Nostalgisch=5|Sehnsüchtig=5|+Liebevoll=5|+Zärtlich=5|+Verliebt=5|+Begehrend=5|+Bewundernd=5|+Vertraut=5|+Zugehörig=5|+Wertgeschätzt=5|+Gesehen und verstanden=5|+Hilfsbereit=5|+Fürsorglich=5|+Großzügig=5|+Aufopfernd=5|+Klammernd=5|+Abhängig=5' ),
	array( '😟', 'Unruhig und angespannt', 'Nervös=1|Ängstlich=1|Unruhig=1|Angespannt=1|Besorgt=1|Unsicher=8|Gestresst=1|Aufgewühlt=1|Reizüberflutet=1|Getrieben=6|Panisch=1|Misstrauisch und paranoid=1|+Beklommen=1|+Furchtsam=1|+Verängstigt=1|+Bedroht=1|+Schreckhaft=1|+Alarmiert=1|+Verlustangst=1|+Existenzangst=1|+Unter Druck=6|+Rastlos=1|+Überdreht=1|+Skeptisch=1|+Sorgenvoll=1|+Alarmbereit=1|+Verkrampft=1|+Pflichtgetrieben=6|+Perfektionistisch=6' ),
	array( '😔', 'Traurig und verletzlich', 'Traurig=4|Schnell traurig=4|Nah am Wasser gebaut=3|Verletzlich=3|Dünnhäutig=3|Sehr empfindlich=3|Sensibel=3|Hilflos=3|Nachdenklich=4|Zurückgezogen=8|+Betrübt=4|+Weinerlich=3|+Wehmütig=4|+Trauernd=4|+Verzweifelt=4|+Untröstlich=4|+Schmerzerfüllt=4|+Benachteiligt=3|+Opfergefühl=3|+Bemitleidenswert=3' ),
	array( '🌧️', 'Gedrückt und schwer', 'Gedrückte Stimmung=4|Bedrückt=4|Niedergeschlagen=4|Hoffnungslos=4|Resigniert=4|Leer=4|Einsam=4|Isoliert=8|Melancholisch=4|+Schwermütig=4|+Mutlos=4|+Perspektivlos=4|+Düster=4|+Zynisch=4|+Sinnleer=4|+Selbstmitleidig=4|+Freudlos=4|+Schwer=4|+Innerlich leer=4' ),
	array( '🥱', 'Müde und antriebslos', 'Müde=7|Erschöpft=7|Lethargisch=7|Antriebslos=7|Lustlos=7|Kraftlos=7|Überfordert=1|Gleichgültig=7|Abgestumpft=7|Taub=7|Abwesend=7|Wie neben mir=7|+Schläfrig=7|+Ausgelaugt=7|+Ausgebrannt=7|+Träge=7|+Gelähmt=7|+Unterfordert=7|+Aufschiebend=7|+Widerwillig=7|+Bequem=7' ),
	array( '😒', 'Unzufrieden und frustriert', 'Unzufrieden=4|Frustriert=2|Enttäuscht=4|Genervt=2|Ungeduldig=6|Gelangweilt=7|Neidisch=11|Eifersüchtig=5|Verbittert=4|+Missmutig=4|+Mürrisch=2|+Überdrüssig=7|+Unerfüllt=4|+Zu kurz gekommen=4|+Überlegen=11|+Eitel=11|+Geltungsbedürftig=11' ),
	array( '🤢', 'Abneigung und Ekel', 'Abneigung=12|Widerwille=12|Ekel=12|Abscheu=12|Verachtung=12|Hass=2|Groll=2|+Angewidert=12|+Abgestoßen=12|+Überkritisch=12|+Besserwisserisch=12|+Abwertend=12|+Streng=12' ),
	array( '😠', 'Gereizt und wütend', 'Gereizt=2|Schnell wütend=2|Aggressiv=2|Trotzig=2|+Wütend=2|+Zornig=2|+Verärgert=2|+Empört=2|+Feindselig=2|+Rachsüchtig=2|+Gekränkt=3|+Beleidigt=3|+Aufbrausend=2|+Kampfbereit=2' ),
	array( '😳', 'Schuld und Scham', 'Schuldig=4|Beschämt=8|Verlegen=8|Reumütig=4|+Bedauernd=4|+Peinlich berührt=8|+Ertappt=11|+Verstellt=11|+Unecht=11|+Minderwertig=8|+Wertlos=4|+Unzulänglich=6|+Selbstkritisch=6|+Versagt=6|+Nicht gut genug=6|+Gehemmt=8|+Befangen=8|+Ungeschickt=8' ),
	array( '🤯', 'Überrascht und verwirrt', '+Überrascht=9|+Erstaunt=9|+Verblüfft=9|+Schockiert=1|+Entsetzt=1|+Verwirrt=8|+Orientierungslos=8|+Durcheinander=8|+Zerstreut=8|+Zerrissen=1|+Unentschlossen=8|+Distanziert=10|+Kopflastig=10|+Zerdacht=10|+Kühl=10|+Überanalysierend=10' ),
	array( '🤩', 'Gespannt und erwartungsvoll', '+Gespannt=9|+Aufgeregt=9|+Vorfreudig=9|+Erwartungsvoll=9|+Angeregt=9' ),
	array( '🔒', 'Ohnmächtig und blockiert', '+Ohnmächtig=1|+Machtlos=1|+Ausgeliefert=1|+Gefangen=1|+Überwältigt=1|+Eingeengt=1|+Blockiert=1|+Festgefahren=1|+Kontrollverlust=1|+Fremdbestimmt=2' ),
	array( '🚪', 'Abgelehnt und ungesehen', '+Abgelehnt=8|+Ausgeschlossen=8|+Ungesehen=8|+Übergangen=8|+Unwichtig=8|+Unverstanden=4|+Ungeliebt=3|+Verlassen=3|+Unsichtbar=8|+Verraten=1' ),
	array( '🌌', 'Weit und verbunden', '+Staunend=9|+Ehrfürchtig=-|+Demütig=8|+Erhaben=-|+Hingegeben=-|+Eins mit allem=-|+Erwacht=-' ),
);
