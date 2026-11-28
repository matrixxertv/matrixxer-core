<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
/*
 * Zentrale Gefühle-Liste (seit 1.527.0): Kategorien, Gefühle und der Oberaspekt, zu dem jedes Gefühl standardmäßig gehört.
 * Alle Auswahlen im Plugin (Check-in, Logbuch, Zyklus, Widerstände, Tagebuch, Traum) lesen diese eine Liste (modules/118-gefuehle.php).
 * Format je Kategorie: array( Symbol, Name, 'Wort=Aspekt|Wort=Aspekt|…' ). Ein vorangestelltes + markiert Wörter, die seit 1.527.0 neu sind.
 * Aspekt-Kürzel: W Wütende, A Ängstliche, O Optimist, P Pessimist, T Tollpatsch, V Verliebte, S Streber, C Clown, Sc Schüchterne,
 * L Lügner, H Helfer, K Kontrollierende, M Müde, Ki Kind, Ch Chef-Rolle, Pa Partner-Rolle, - = keinem Aspekt zugeordnet.
 * Im Admin (Inhalte, Gefühle) lässt sich jede Zuordnung ändern; die Änderung gilt vor dieser Liste.
 */
return array(
	array( '😊', 'Froh und leicht', 'Fröhlich=O|Glücklich=O|Begeistert=O|Lebendig=O|Verspielt=C|Euphorisch=O|Leicht euphorisch=O|Leicht=O|Zufrieden=O|Dankbar=O|Stolz=S|+Heiter=O|+Gut gelaunt=O|+Beschwingt=O|+Amüsiert=C|+Genussvoll=O|+Erfüllt=O|+Befreit=O|+Optimistisch=O' ),
	array( '😌', 'Ruhig und geborgen', 'Ruhig=O|Gelassen=O|Friedlich=O|Entspannt=O|Ausgeglichen=O|Zentriert=O|Geborgen=Ki|Im Vertrauen=O|+Erleichtert=O|+Sicher=Ki|+Behütet=Ki|+Angekommen=O|+Neutral=K' ),
	array( '💪', 'Klar und kraftvoll', 'Klar im Kopf=S|Konzentriert=S|Motiviert=S|Energiegeladen=O|Mutig=Ch|Selbstbewusst=Ch|Entschlossen=Ch|Neugierig=Ki|Kreativ=Ki|Inspiriert=O|Hoffnungsvoll=O|+Stark=Ch|+Souverän=Ch|+Gestärkt=Ch|+Standhaft=Ch|+Tatkräftig=S|+Fokussiert=S|+Ehrgeizig=S|+Zuversichtlich=O' ),
	array( '💞', 'Verbunden und weich', 'Voller Liebe=V|Verbunden=Pa|Offen=H|Mitfühlend=H|Gerührt=V|Sentimental=V|Nostalgisch=Ki|Sehnsüchtig=V|+Liebevoll=V|+Zärtlich=V|+Verliebt=V|+Begehrend=V|+Bewundernd=V|+Vertraut=Pa|+Zugehörig=Pa|+Wertgeschätzt=Pa|+Gesehen und verstanden=Pa|+Hilfsbereit=H|+Fürsorglich=H|+Großzügig=H|+Aufopfernd=H' ),
	array( '😟', 'Unruhig und angespannt', 'Nervös=A|Ängstlich=A|Unruhig=A|Angespannt=K|Besorgt=A|Unsicher=Sc|Gestresst=K|Aufgewühlt=A|Reizüberflutet=A|Getrieben=K|Panisch=A|Misstrauisch und paranoid=K|+Beklommen=A|+Furchtsam=A|+Verängstigt=A|+Bedroht=A|+Schreckhaft=A|+Alarmiert=A|+Verlustangst=A|+Existenzangst=A|+Unter Druck=S|+Rastlos=K|+Überdreht=K|+Skeptisch=K' ),
	array( '😔', 'Traurig und verletzlich', 'Traurig=P|Schnell traurig=P|Nah am Wasser gebaut=Ki|Verletzlich=Ki|Dünnhäutig=Ki|Sehr empfindlich=Ki|Sensibel=Ki|Hilflos=Ki|Nachdenklich=P|Zurückgezogen=Sc|+Betrübt=P|+Weinerlich=Ki|+Wehmütig=P|+Trauernd=P|+Verzweifelt=P|+Untröstlich=P|+Schmerzerfüllt=P' ),
	array( '🌧️', 'Gedrückt und schwer', 'Gedrückte Stimmung=P|Bedrückt=P|Niedergeschlagen=P|Hoffnungslos=P|Resigniert=P|Leer=P|Einsam=P|Isoliert=Sc|Melancholisch=P|+Schwermütig=P|+Mutlos=P|+Perspektivlos=P|+Düster=P|+Zynisch=P|+Sinnleer=P|+Selbstmitleidig=P' ),
	array( '🥱', 'Müde und antriebslos', 'Müde=M|Erschöpft=M|Lethargisch=M|Antriebslos=M|Lustlos=M|Kraftlos=M|Überfordert=K|Gleichgültig=M|Abgestumpft=M|Taub=M|Abwesend=M|Wie neben mir=M|+Schläfrig=M|+Ausgelaugt=M|+Ausgebrannt=M|+Träge=M|+Gelähmt=M|+Unterfordert=M' ),
	array( '😒', 'Unzufrieden und frustriert', 'Unzufrieden=P|Frustriert=W|Enttäuscht=P|Genervt=W|Ungeduldig=K|Gelangweilt=M|Neidisch=Ki|Eifersüchtig=Pa|Verbittert=P|+Missmutig=P|+Mürrisch=W|+Überdrüssig=M|+Unerfüllt=P|+Zu kurz gekommen=P' ),
	array( '🤢', 'Abneigung und Ekel', 'Abneigung=K|Widerwille=K|Ekel=K|Abscheu=K|Verachtung=W|Hass=W|Groll=W|+Angewidert=K|+Abgestoßen=K' ),
	array( '😠', 'Gereizt und wütend', 'Gereizt=W|Schnell wütend=W|Aggressiv=W|Trotzig=Ki|+Wütend=W|+Zornig=W|+Verärgert=W|+Empört=W|+Feindselig=W|+Rachsüchtig=W|+Gekränkt=Ki|+Beleidigt=Ki' ),
	array( '😳', 'Schuld und Scham', 'Schuldig=P|Beschämt=Sc|Verlegen=Sc|Reumütig=P|+Bedauernd=P|+Peinlich berührt=T|+Ertappt=L|+Verstellt=L|+Unecht=L|+Minderwertig=Sc|+Wertlos=P|+Unzulänglich=S|+Selbstkritisch=S|+Versagt=S|+Nicht gut genug=S' ),
	array( '🤯', 'Überrascht und verwirrt', '+Überrascht=Ki|+Erstaunt=Ki|+Verblüfft=Ki|+Schockiert=A|+Entsetzt=A|+Verwirrt=T|+Orientierungslos=T|+Durcheinander=T|+Zerstreut=T|+Zerrissen=K|+Unentschlossen=Sc' ),
	array( '🤩', 'Gespannt und erwartungsvoll', '+Gespannt=Ki|+Aufgeregt=Ki|+Vorfreudig=O|+Erwartungsvoll=O|+Angeregt=O' ),
	array( '🔒', 'Ohnmächtig und blockiert', '+Ohnmächtig=A|+Machtlos=A|+Ausgeliefert=A|+Gefangen=A|+Überwältigt=A|+Eingeengt=K|+Blockiert=K|+Festgefahren=K|+Kontrollverlust=K|+Fremdbestimmt=W' ),
	array( '🚪', 'Abgelehnt und ungesehen', '+Abgelehnt=Sc|+Ausgeschlossen=Sc|+Ungesehen=Sc|+Übergangen=Sc|+Unwichtig=Sc|+Unverstanden=P|+Ungeliebt=Ki|+Verlassen=Ki|+Unsichtbar=Sc|+Verraten=K' ),
	array( '🌌', 'Weit und verbunden', '+Staunend=Ki|+Ehrfürchtig=-|+Demütig=-|+Erhaben=-|+Hingegeben=-|+Eins mit allem=-|+Erwacht=-' ),
);
