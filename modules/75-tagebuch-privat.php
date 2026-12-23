<?php
/* Matrixxer Core – Modul: Privates Tagebuch (Baukasten, zunächst nur Admin)
   Ein Eintrag pro Tag: Stimmung, Energie, Text plus frei einschaltbare Bausteine (Zyklus, Gefühle, Ernährung, Trigger, Beziehung, Körper, Tägliche Praxis ...).
   Daten liegen als User-Meta (mxtb_e = Einträge nach Datum, mxtb_s = Einstellungen), nur der eigene Nutzer sieht sie. */
if ( ! defined( 'ABSPATH' ) ) { exit; }
require_once dirname( __DIR__ ) . '/includes/naehrwerte.php';
require_once dirname( __DIR__ ) . '/includes/essen-mittel.php';
require_once dirname( __DIR__ ) . '/includes/essensplan.php';

function mxtb_ok() { return is_user_logged_in(); } // Logbuch: fuer alle angemeldeten Mitglieder, jede Person sieht nur ihre eigenen Eintraege
function mxtb_url( $a = array() ) { return mxco_url( array_merge( array( 'ansicht' => 'privat' ), $a ) ); }

// ---------------------------------------------------------------------------
// Bausteine: id => array( Symbol, Name, Beschreibung, Felder ). Feld: key => array( Typ, Label, Standardliste, Flag 'ver' = nicht im Formular )
// Typen: text, skala (1 bis 5), chips (mehrere, mit "Anderes"), check (Abhak-Liste), wahl (eine Auswahl)
// ---------------------------------------------------------------------------
function mxtb_bausteine() {
	return array(
		'zyklus' => array( '🌙', 'Zyklus', 'Periodenbeginn eintragen, das Tagebuch rechnet Zyklustag, Phase und die Tage bis Eisprung und Periode aus (Schätzung).',
			array(
			'zy_besch' => array( 'chips', 'Beschwerden rund um den Zyklus', array( 'Krämpfe', 'Brustspannen', 'Heißhunger', 'Blähbauch', 'Kopfschmerz',
				'Rückenschmerzen', 'Schlafprobleme', 'Hautunreinheiten', 'Schmierblutung', 'Hitzewallungen' ) ),
			'zy_hg' => array( 'chips', 'Im Hintergrund da (mehrere möglich, auch wenn der Tag insgesamt gut war)', array( 'Gereizt', 'Gedrückte Stimmung', 'Ängstlich', 'Antriebslos', 'Überfordert', 'Sensibel', 'Ruhig', 'Optimistisch' ) ),
			'zy_hgs' => array( 'wahl', 'Wie stark ist die Stimmung im Hintergrund?', array( 'Leicht', 'Mittel', 'Stark' ) ),
			'zy_lust' => array( 'skala', 'Wie ist die Lust auf Sex? (1 = keine, 5 = große Lust)' ),
			'zy_harm' => array( 'skala', 'Wie ist die Harmonie in der Beziehung? (1 = angespannt, 5 = sehr harmonisch)' ),
		) ),
		'gefuehle' => array( '💗', 'Gefühle', 'Wie fühle ich mich genau? Mehrere Gefühle möglich.', array(
			'gf_tags' => array( 'chips', 'Wie fühle ich mich heute?', array( 'Euphorisch', 'Voller Liebe', 'Ausgeglichen', 'Kreativ', 'Sentimental',
				'Nah am Wasser gebaut', 'Schnell traurig', 'Niedergeschlagen', 'Gereizt', 'Schnell wütend', 'Aggressiv', 'Misstrauisch und paranoid',
				'Ängstlich', 'Zurückgezogen', 'Erschöpft' ) ),
		) ),
		'ernaehrung' => array( '🥗', 'Ernährung', 'Mahlzeiten, Snacks, Fasten und wie mein Körper reagiert hat.', array(
			'ern_anz' => array( 'wahl', 'Wie viele Mahlzeiten?', array( '1 Mahlzeit', '2 Mahlzeiten', '3 Mahlzeiten' ) ),
			'ern_snack' => array( 'wahl', 'Snacks', array( 'Keine Snacks', '1 Snack', '2 Snacks', '3 oder mehr Snacks' ) ),
			'ern_fasten' => array( 'wahl', 'Intermittierendes Fasten', array( 'Kein Fasten', '12 Stunden', '14 Stunden', '16 Stunden', '18 Stunden',
				'20 Stunden', '24 Stunden oder mehr' ) ),
			'ern_tags' => array( 'chips', 'Stichworte zu den Mahlzeiten', array( 'Milch', 'Histamin', 'Gluten', 'Zucker', 'Alkohol', 'Kaffee',
				'Fleisch', 'Fertigessen', 'Wenig Carbs', 'Viele Carbs', 'Sauber gegessen' ), 'ver' ),
			'ern_reakt' => array( 'chips', 'Wie hat mein Körper reagiert?', array( 'Gut vertragen', 'Verdauung', 'Blähbauch', 'Haut', 'Kopfschmerz',
				'Müdigkeit', 'Unruhe' ), 'ver' ),
		) ),
		'trigger' => array( '⚡', 'Trigger', 'Was hat mich getriggert, und was war darunter? Beliebig viele am Tag, jeweils mit Uhrzeit.', array(
			'tr_ausl' => array( 'chips', 'Wodurch?', array( 'Partner', 'Familie', 'Arbeit', 'Geld', 'Kritik', 'Vergleich', 'Social Media', 'Körper',
				'Einsamkeit', 'Ablehnung' ), 'ver' ),
		) ),
		'beziehung' => array( '💞', 'Beziehung', 'Wie wirkt die Beziehung heute auf mich? Auf meine Stimmung, meine Gedanken und meinen Körper. Für Frauen und Männer: Auch Männer haben Hormonrhythmen und Zyklen. So siehst du mit der Zeit, ob sich das mit deinem Zyklus oder deinen Hormonen verändert.',
			array(
			'be_stim' => array( 'skala', 'Wie fühlt sich die Beziehung heute für mich an? (1 = schwer, 3 = ganz okay, 5 = wunderbar)' ),
			'be_gedanken' => array( 'chips', 'Was ist gerade da? (Gefühle und Körper)', array( 'Dankbar', 'Geborgen', 'Gelassen', 'Verbunden',
				'Sehnsucht', 'Grübeln', 'Zweifel', 'Eifersucht', 'Verlustangst', 'Genervt', 'Verletzt', 'Gleichgültig', 'Mehr Nähebedürfnis', 'Mehr Rückzugsbedürfnis',
				'Mehr Lust', 'Weniger Lust', 'Reizbar', 'Sehr empfindlich', 'Ruhig im Körper', 'Anspannung', 'Herzklopfen' ) ),
			'be_koerper' => array( 'chips', 'Genauer zum Körper: Wie reagiert mein Körper, mein Hormonhaushalt?', array( 'Mehr Nähebedürfnis',
				'Mehr Rückzugsbedürfnis', 'Mehr Lust', 'Weniger Lust', 'Reizbar', 'Sehr empfindlich', 'Ruhig im Körper', 'Anspannung', 'Herzklopfen' ) ),
			'be_ich' => array( 'skala', 'Wie wirke ich auf die Beziehung? (1 = belaste sie, 3 = neutral, 5 = bereichere sie)' ),
			'be_ich_tags' => array( 'chips', 'Wie bin ich heute in der Beziehung?', array( 'Liebevoll', 'Offen', 'Ausgeglichen', 'Geduldig',
				'Zurückgezogen', 'Gereizt', 'Fordernd', 'Erschöpft', 'Ängstlich', 'Unsicher', 'Kritisch' ) ),
			'be_partner' => array( 'skala', 'Wie wirkt der andere auf die Beziehung? (1 = belastet sie, 3 = neutral, 5 = bereichert sie)' ),
			'be_partner_tags' => array( 'chips', 'Wie wirkt mein Partner / meine Partnerin gerade?', array( 'Liebevoll', 'Offen', 'Ausgeglichen',
				'Geduldig', 'Zurückgezogen', 'Gereizt', 'Fordernd', 'Erschöpft', 'Gestresst', 'Abwesend', 'Kritisch' ) ),
			'be_notiz' => array( 'text', 'Was war besonders? Was hat es ausgelöst, bei mir oder zwischen uns?' ),
		) ),
		'koerper' => array( '🫀', 'Körper', 'Schlaf (Dauer und Qualität), Gesamtgefühl und Beschwerden.', array(
			'ko_schlaf' => array( 'skala', 'Schlafqualität (1 = schlecht, 3 = mittel, 5 = sehr gut)' ),
			'ko_dauer' => array( 'wahl', 'Wie lange habe ich geschlafen?', array( 'Unter 3 Stunden', '3 bis 4 Stunden', '4 bis 5 Stunden', '5 bis 6 Stunden', '6 bis 7 Stunden',
				'7 bis 8 Stunden', '8 bis 9 Stunden', '9 bis 10 Stunden', 'Über 10 Stunden' ) ), // seit 1.1001.0 dieselben Stufen wie im Traumtagebuch; „Unter 4“ und „Über 8“ aus alten Einträgen bleiben gültig
			'ko_genug' => array( 'wahl', 'War es genug Schlaf für mich?', array( 'Zu wenig', 'Gerade so', 'Genug' ) ),
			'ko_gesamt' => array( 'skala', 'Wie fühlt sich mein Körper gesamt an? (1 = gar nicht gut, 3 = mittel, 5 = sehr gut)' ),
			'ko_besch' => array( 'chips', 'Beschwerden', array( 'Kopfschmerz', 'Migräne', 'Rücken', 'Bauch', 'Gelenke', 'Hitze', 'Erschöpfung' ) ),
			'ko_frei' => array( 'text', 'Eigenes, was ich im Körper spüre' ),
		) ),
		'sport' => array( '🏃', 'Sport', 'Welche Art Sport, wie lange, und wenn du magst wie viele Kalorien. Mehrere am Tag möglich.', array(
			'sp_art' => array( 'chips', 'Sportarten', array( 'Spazieren', 'Laufen', 'Krafttraining', 'Yoga', 'Radfahren', 'Schwimmen', 'Tanzen', 'Dehnen' ), 'ver' ),
		) ),
		'praxis' => array( '✅', 'Tägliche Praxis', 'Was will ich heute tun? Zum Abhaken oder Hochzählen, du legst selbst fest, was dazugehört.', array(
			'pr_tun' => array( 'check', 'Heute gemacht', array( 'Sport', 'Reality Check', 'Meditieren', 'Atmen', 'Selbstpflege' ) ),
		) ),
		'dank' => array( '🌟', 'Lichtblicke und Dankbarkeit', 'Drei Dinge, die heute gut waren, und wofür du dankbar bist.', array(
			'da_text' => array( 'text', 'Was war heute gut? Wofür bin ich heute dankbar?' ),
		) ),
		'mittel' => array( '💊', 'Supplemente', 'Was habe ich wann genommen? Die Einnahmezeiten wählst du in den Einstellungen.', array(
			'mi_tags' => array( 'chips', 'Meine Supplemente', array(), 'ver' ),
			'mi_notiz' => array( 'text', 'Wirkung, Notiz' ),
		) ),
	);
}
// Eigene Liste je Einnahmezeit (solange keine gespeichert ist, gilt die frühere gemeinsame Liste)
function mxtb_mittel_liste( $slot, $s = null ) {
	$s = $s ?: mxtb_set();
	return isset( $s['mzl'][ $slot ] ) && is_array( $s['mzl'][ $slot ] ) ? $s['mzl'][ $slot ] : mxtb_liste( 'mi_tags', array(), $s );
}
function mxtb_zeiten() {
	return array( 'vorfrueh' => 'Vor dem Frühstück', 'frueh' => 'Frühstück', 'zw1' => 'Zwischendurch (vormittags)', 'mittag' => 'Mittag',
		'zw2' => 'Zwischendurch (nachmittags)', 'abendbrot' => 'Abendbrot', 'abends' => 'Abends', 'nacht' => 'Nachts' );
}
function mxtb_mahlzeiten() { return array( 'Frühstück', 'Mittag', 'Abendbrot', 'Snack' ); }
function mxtb_phasen() {
	return array( 'periode' => 'Periode', 'vor' => 'Vor dem Eisprung', 'eisprung' => 'Rund um den Eisprung', 'nach1' => 'Kurz nach dem Eisprung',
		'nach2' => 'Mitte der zweiten Zyklushälfte', 'vorper' => 'Kurz vor der Periode' );
}

// ---------------------------------------------------------------------------
// Auswahllisten in Gruppen (Gefühle, Beziehung, Körper, Trigger): die Standardlisten und ihre Gruppen
// ---------------------------------------------------------------------------
function mxtb_gruppen_def() {
	static $d = null; if ( null !== $d ) { return $d; }
	$d = array(
		'gf_tags' => array(), // seit 1.527.0: unten aus der zentralen Gefühle-Liste (modules/119-gefuehle.php) gefüllt
		'be_gedanken' => array(
			'Nähe und Verbundenheit' => array( '💞', array( 'Dankbar', 'Geborgen', 'Gelassen', 'Verbunden', 'Vertraut', 'Liebevoll', 'Verliebt',
				'Zärtlich', 'Gesehen', 'Verstanden', 'Sicher', 'Zugehörig' ) ),
			'Sehnsucht und Unsicherheit' => array( '🌀', array( 'Sehnsucht', 'Grübeln', 'Zweifel', 'Eifersucht', 'Verlustangst', 'Unsicher', 'Angst vor Ablehnung',
				'Bindungsangst', 'Zerrissen', 'Vermissen' ) ),
			'Ärger und Verletzung' => array( '⚡', array( 'Genervt', 'Verletzt', 'Wütend', 'Enttäuscht', 'Gekränkt', 'Missverstanden', 'Ungesehen',
				'Eingeengt', 'Kritisiert', 'Überfordert', 'Gleichgültig' ) ),
			'Nähe oder Rückzug' => array( '🧭', array( 'Mehr Nähebedürfnis', 'Mehr Rückzugsbedürfnis', 'Mehr Lust', 'Weniger Lust', 'Brauche Raum',
				'Brauche Zuwendung', 'Sehr kuschelbedürftig' ) ),
			'Körper und Hormone' => array( '🫀', array( 'Reizbar', 'Sehr empfindlich', 'Ruhig im Körper', 'Anspannung', 'Herzklopfen', 'Stimmungsschwankungen',
				'Weinerlich', 'Kraftlos' ) ),
		),
		'be_koerper' => array(
			'Nähe und Lust' => array( '💗', array( 'Mehr Nähebedürfnis', 'Mehr Rückzugsbedürfnis', 'Mehr Lust', 'Weniger Lust', 'Sehr kuschelbedürftig',
				'Berührung ist mir unangenehm' ) ),
			'Stimmung im Körper' => array( '🌊', array( 'Reizbar', 'Sehr empfindlich', 'Stimmungsschwankungen', 'Weinerlich', 'Ruhig im Körper',
				'Anspannung', 'Herzklopfen', 'Unruhe' ) ),
			'Hormone und Zyklus' => array( '🌙', array( 'Hitzewallungen', 'Brustspannen', 'Heißhunger', 'Krämpfe', 'Kopfschmerz', 'Schlafprobleme',
				'Erschöpfung', 'Wassereinlagerungen', 'Blähbauch' ) ),
		),
		'be_rolle' => array(
			'Zugewandt' => array( '💞', array( 'Liebevoll', 'Offen', 'Ausgeglichen', 'Geduldig', 'Zärtlich', 'Aufmerksam', 'Verständnisvoll',
				'Humorvoll', 'Großzügig', 'Dankbar', 'Unterstützend' ) ),
			'Zurückhaltend' => array( '🌫️', array( 'Zurückgezogen', 'Still', 'Verschlossen', 'Unsicher', 'Ängstlich', 'Vorsichtig', 'Anpassend', 'Abwesend' ) ),
			'Angespannt' => array( '⚡', array( 'Gereizt', 'Fordernd', 'Kritisch', 'Ungeduldig', 'Rechthaberisch', 'Kontrollierend', 'Eifersüchtig',
				'Vorwurfsvoll', 'Abweisend', 'Gestresst', 'Erschöpft' ) ),
		),
		'ko_besch' => array(
			'Allgemeines Befinden' => array( '🤒', array( 'Unwohlsein', 'Kränklich', 'Krank', 'Erkältet', 'Grippig', 'Fieber', 'Schüttelfrost', 'Gliederschmerzen',
				'Abgeschlagen', 'Schlapp', 'Unwohl ohne klaren Grund' ) ),
			'Kopf und Nerven' => array( '🧠', array( 'Kopfschmerz', 'Migräne', 'Schwindel', 'Nebel im Kopf', 'Konzentrationsprobleme', 'Ohrdruck',
				'Tinnitus', 'Lichtempfindlich', 'Geräuschempfindlich', 'Kribbeln', 'Taubheitsgefühl', 'Muskelzucken' ) ),
			'Augen, Nase und Gesicht' => array( '👁️', array( 'Brennende Augen', 'Trockene Augen', 'Juckende Augen', 'Geschwollene Lider', 'Verschwommenes Sehen',
				'Verstopfte Nase', 'Laufende Nase', 'Niesen', 'Halsschmerzen', 'Kloß im Hals', 'Gesichtsrötung', 'Geschwollenes Gesicht' ) ),
			'Nacken, Rücken und Muskeln' => array( '💪', array( 'Nackenschmerzen', 'Verspannter Nacken', 'Verspannte Schultern', 'Rücken', 'Kiefer verspannt',
				'Zähneknirschen', 'Knacken im Nacken', 'Muskelschmerzen', 'Muskelkater', 'Krämpfe', 'Schwere Beine' ) ),
			'Gelenke' => array( '🦴', array( 'Gelenke', 'Gelenkknacken', 'Steifheit am Morgen', 'Geschwollene Gelenke', 'Schmerzende Hände', 'Knie', 'Hüfte' ) ),
			'Herz und Kreislauf' => array( '❤️', array( 'Herzklopfen', 'Herzrasen', 'Herzstolpern', 'Blutdruck hoch', 'Blutdruck niedrig', 'Kreislauf schwach',
				'Kalte Hände oder Füße', 'Hitze', 'Hitzewallungen', 'Schweißausbrüche', 'Wassereinlagerungen' ) ),
			'Haut' => array( '🧴', array( 'Juckreiz', 'Quaddeln', 'Hautrötung', 'Ausschlag', 'Trockene Haut', 'Brennende Haut', 'Kribbelnde Haut',
				'Hautunreinheiten', 'Hitzegefühl auf der Haut' ) ),
			'Histamin und Mastzellen' => array( '🌡️', array( 'Flush', 'Juckreiz am ganzen Körper', 'Quaddeln nach dem Essen', 'Herzrasen nach dem Essen',
				'Schleimhautschwellung', 'Reaktion auf Gerüche', 'Reaktion auf Hitze', 'Reaktion auf Stress', 'Reaktion auf Alkohol', 'Reaktion auf gereifte Lebensmittel',
				'Kopfdruck nach dem Essen', 'Fließschnupfen', 'Plötzliche Unverträglichkeit' ) ),
			'Verdauung' => array( '🍽️', array( 'Bauch', 'Blähbauch', 'Völlegefühl', 'Bauchkrämpfe', 'Übelkeit', 'Sodbrennen', 'Verstopfung',
				'Durchfall', 'Reizdarm-Beschwerden', 'Aufstoßen' ) ),
			'Atmung' => array( '🌬️', array( 'Engegefühl in der Brust', 'Kurzatmigkeit', 'Luftnot', 'Reizhusten', 'Husten', 'Atemnot bei Stress', 'Seufzeratmung' ) ),
			'Schlaf und Energie' => array( '😴', array( 'Erschöpfung', 'Müdigkeit', 'Schlafprobleme', 'Durchschlafprobleme', 'Nachtschweiß', 'Zerschlagen',
				'Schwäche', 'Kälteempfindlich' ) ),
		),
		'ern_reakt' => array(
			'Gut vertragen' => array( '✅', array( 'Gut vertragen', 'Satt und zufrieden', 'Energiegeladen' ) ),
			'Verdauung' => array( '🍽️', array( 'Verdauung', 'Blähbauch', 'Völlegefühl', 'Bauchkrämpfe', 'Übelkeit', 'Durchfall', 'Verstopfung', 'Sodbrennen' ) ),
			'Haut und Histamin' => array( '🌡️', array( 'Haut', 'Juckreiz', 'Quaddeln', 'Flush', 'Herzrasen', 'Schleimhautschwellung', 'Fließschnupfen',
				'Kopfdruck', 'Brennende Augen' ) ),
			'Energie und Kopf' => array( '🧠', array( 'Kopfschmerz', 'Müdigkeit', 'Unruhe', 'Heißhunger', 'Nebel im Kopf', 'Schwindel', 'Stimmungseinbruch' ) ),
		),
		'tr_ausl' => array(
			'Menschen' => array( '👥', array( 'Partner', 'Familie', 'Eltern', 'Kinder', 'Freunde', 'Kollegen', 'Chef / Vorgesetzte', 'Nachbarn',
				'Fremde', 'Ex-Partner', 'Schwiegerfamilie', 'Haustiere' ) ),
			'Worte und Verhalten' => array( '💬', array( 'Kritik', 'Vorwurf', 'Ablehnung', 'Ignoriert werden', 'Tonfall', 'Unterbrochen werden',
				'Respektlosigkeit', 'Grenzüberschreitung', 'Vergleich', 'Bevormundung', 'Unehrlichkeit', 'Nicht gehört werden', 'Unzuverlässigkeit' ) ),
			'Druck und Alltag' => array( '⏳', array( 'Arbeit', 'Geld', 'Zeitdruck', 'Termine', 'Verpflichtungen', 'Behörden / Amt', 'Verkehr',
				'Lärm', 'Chaos oder Unordnung', 'Technikprobleme', 'Überforderung', 'Entscheidungen', 'Warten' ) ),
			'Körper und Zustand' => array( '🫀', array( 'Körper', 'Müdigkeit', 'Hunger', 'Schmerzen', 'Hormone oder Zyklus', 'Schlafmangel', 'Reizüberflutung',
				'Krankheit', 'Wetter' ) ),
			'Innen und Gefühl' => array( '🌀', array( 'Einsamkeit', 'Angst', 'Scham', 'Schuld', 'Versagen', 'Kontrollverlust', 'Erinnerung an früher',
				'Zukunftssorgen', 'Selbstzweifel', 'Perfektionismus', 'Eifersucht' ) ),
			// seit 1.996.0: dieselben Orte wie im Beobachter bei „Wo“ (ohne Arbeit, Amt und Social Media, die stehen schon in ihren Kategorien)
			'Orte und Situationen' => array( '📍', array( 'Zuhause', 'Bei anderen zu Hause', 'Unterwegs', 'Im Auto', 'Öffentliche Verkehrsmittel', 'Einkaufen', 'Restaurant / Café', 'Natur',
				'Arzt / Klinik', 'Telefon', 'Veranstaltung', 'Menschenmenge', 'Urlaub / Reise', 'Im Bett', 'Beim Sport' ) ),
			'Medien und Gesellschaft' => array( '📱', array( 'Social Media', 'Nachrichten', 'Politik', 'Gesellschaft', 'Werbung', 'Kommentare im Netz',
				'Online-Vergleich' ) ),
		),
	);
	if ( function_exists( 'mxgf_def' ) ) { foreach ( mxgf_def() as $gk ) { $d['gf_tags'][ $gk[1] ] = array( $gk[0], $gk[2] ); } }
	return $d;
}
function mxtb_gf_neu_1518() { return array( 'Sensibel', 'Gedrückte Stimmung', 'Bedrückt', 'Resigniert', 'Verlegen', 'Reumütig', 'Unzufrieden', 'Enttäuscht', 'Lethargisch', 'Müde', 'Lustlos', 'Kraftlos', 'Gelangweilt' ); } // Gefühle, die es seit 1.518.0 neu in der Standardliste gibt
function mxtb_gf_neu_1521() { return array( 'Abneigung', 'Widerwille', 'Ekel', 'Abscheu', 'Verachtung', 'Hass', 'Groll' ); } // Kategorie „Abneigung und Ekel“, neu seit 1.521.0
function mxtb_liste_max( $key ) { return 'gf_tags' === $key ? 400 : 200; } // Gefühle haben seit 1.527.0 über 230 Wörter
function mxtb_gk( $key ) { return in_array( $key, array( 'be_ich_tags', 'be_partner_tags' ), true ) ? 'be_rolle' : $key; }
// Flache Standardliste (jeder Eintrag nur einmal, in der Reihenfolge der Gruppen)
function mxtb_std_liste( $key ) {
	$d = mxtb_gruppen_def()[ mxtb_gk( $key ) ] ?? array(); $o = array();
	foreach ( $d as $g ) { foreach ( $g[1] as $x ) { if ( ! in_array( $x, $o, true ) ) { $o[] = $x; } } }
	return $o;
}
// Die Einträge einer Liste, nach Gruppen sortiert: array( array( Name, Symbol, Einträge ), … ); Eigenes kommt in "Eigene"
function mxtb_gruppiere( $key, $liste ) {
	$liste = array_values( array_unique( (array) $liste ) ); $d = mxtb_gruppen_def()[ mxtb_gk( $key ) ] ?? null;
	if ( ! $d ) { return array( array( '', '', $liste ) ); }
	$o = array(); $used = array();
	// frei getippte Wörter (seit 1.538.0) stehen in der Kategorie, in die sie einsortiert wurden
	$auto = array(); $tart = function_exists( 'mxtp_art_von' ) ? ( 'gf_tags' === $key ? 'gf' : mxtp_art_von( $key ) ) : '';
	if ( '' !== $tart ) { $au = (array) ( mxtp_auto()[ $tart ] ?? array() ); foreach ( $liste as $x ) { $ax = $au[ mxtp_norm( $x ) ] ?? null; if ( is_array( $ax ) && '' !== (string) ( $ax['g'] ?? '' ) && (string) $ax['w'] === (string) $x ) { $auto[ (string) $ax['g'] ][] = $x; } } }
	foreach ( $d as $n => $g ) {
		$in = array();
		foreach ( array_merge( $g[1], $auto[ $n ] ?? array() ) as $x ) {
			if ( in_array( $x, $liste, true ) && ! in_array( $x, $used, true ) ) {
				$in[] = $x;
				$used[] = $x;
			}
		}
		if ( $in ) {
			$o[] = array( $n, $g[0], $in );
		}
	}
	$rest = array_values( array_diff( $liste, $used ) ); if ( $rest ) { $o[] = array( 'Eigene', '✏️', $rest ); }
	return $o;
}

function mxtb_set() {
	$s = get_user_meta( get_current_user_id(), 'mxtb_s', true ); $s = is_array( $s ) ? $s : array();
	if ( ! isset( $s['an'] ) || ! is_array( $s['an'] ) ) {
		$s['an'] = array( 'zyklus', 'gefuehle', 'ernaehrung', 'trigger', 'beziehung', 'koerper', 'praxis' );
		$s['v2'] = 1;
	}
	elseif ( empty( $s['v2'] ) ) {
		if ( ! in_array( 'gefuehle', $s['an'], true ) ) {
			array_splice( $s['an'], in_array( 'zyklus', $s['an'], true ) ? 1 : 0, 0, array( 'gefuehle' ) );
		}
		$s['v2'] = 1;
	}
	foreach ( array( 'zyk', 'ov', 'pe', 'in', 'eigene', 'l', 'mz', 'mzl', 'prx' ) as $k ) {
		if ( ! isset( $s[ $k ] ) || ! is_array( $s[ $k ] ) ) {
			$s[ $k ] = array();
		}
	}
	$s['an'] = array_values( array_diff( $s['an'], array( 'trigger', 'gefuehle' ) ) ); // Gefühle wohnen jetzt in Stimmung und Energie; Trigger wohnen jetzt im Beobachter (Aspekte), die Daten bleiben in den Logbuch-Einträgen
	if ( empty( $s['m103'] ) && get_current_user_id() ) {
		// einmalig: die neuen, differenzierteren Standard-Stichworte zu schon gespeicherten Listen ergänzen, nichts geht verloren
		foreach ( array_keys( mxtb_gruppen_def() ) as $gk ) {
			foreach ( ( 'be_rolle' === $gk ? array( 'be_ich_tags', 'be_partner_tags' ) : array( $gk ) ) as $lk ) {
				if ( isset( $s['l'][ $lk ] ) && is_array( $s['l'][ $lk ] ) ) {
					$s['l'][ $lk ] = array_slice( array_values( array_unique( array_merge( $s['l'][ $lk ], mxtb_std_liste( $lk ) ) ) ), 0, mxtb_liste_max( $lk ) );
				}
			}
		}
		$s['m103'] = 1; update_user_meta( get_current_user_id(), 'mxtb_s', $s );
	}
	if ( empty( $s['m1518'] ) && get_current_user_id() ) {
		// einmalig (1.518.0): die neuen Gefühlswörter auch bei allen ergänzen, die schon eine eigene Gefühle-Liste gespeichert haben; nur die neuen, damit bewusst Gelöschtes weg bleibt
		if ( isset( $s['l']['gf_tags'] ) && is_array( $s['l']['gf_tags'] ) ) { $s['l']['gf_tags'] = array_slice( array_values( array_unique( array_merge( $s['l']['gf_tags'], mxtb_gf_neu_1518() ) ) ), 0, mxtb_liste_max( 'gf_tags' ) ); }
		$s['m1518'] = 1; update_user_meta( get_current_user_id(), 'mxtb_s', $s );
	}
	if ( empty( $s['m1521'] ) && get_current_user_id() ) { // einmalig (1.521.0): die Wörter der Kategorie „Abneigung und Ekel“ zu schon gespeicherten Gefühle-Listen ergänzen
		if ( isset( $s['l']['gf_tags'] ) && is_array( $s['l']['gf_tags'] ) ) { $s['l']['gf_tags'] = array_slice( array_values( array_unique( array_merge( $s['l']['gf_tags'], mxtb_gf_neu_1521() ) ) ), 0, mxtb_liste_max( 'gf_tags' ) ); }
		$s['m1521'] = 1; update_user_meta( get_current_user_id(), 'mxtb_s', $s );
	}
	if ( empty( $s['m1527'] ) && get_current_user_id() ) { // einmalig (1.527.0): die neuen Gefühle der zentralen Liste zu schon gespeicherten Gefühle-Listen ergänzen (nur die neuen, damit bewusst Gelöschtes weg bleibt)
		if ( function_exists( 'mxgf_neu_1527' ) && isset( $s['l']['gf_tags'] ) && is_array( $s['l']['gf_tags'] ) ) { $s['l']['gf_tags'] = array_slice( array_values( array_unique( array_merge( $s['l']['gf_tags'], mxgf_neu_1527() ) ) ), 0, mxtb_liste_max( 'gf_tags' ) ); }
		$s['m1527'] = 1; update_user_meta( get_current_user_id(), 'mxtb_s', $s );
	}
	if ( empty( $s['m1527b'] ) && get_current_user_id() ) { // einmalig (1.527.2): sechs weitere Gefühle zu schon gespeicherten Listen
		if ( function_exists( 'mxgf_neu_1527b' ) && isset( $s['l']['gf_tags'] ) && is_array( $s['l']['gf_tags'] ) ) { $s['l']['gf_tags'] = array_slice( array_values( array_unique( array_merge( $s['l']['gf_tags'], mxgf_neu_1527b() ) ) ), 0, mxtb_liste_max( 'gf_tags' ) ); }
		$s['m1527b'] = 1; update_user_meta( get_current_user_id(), 'mxtb_s', $s );
	}
	if ( function_exists( 'mxgf_ver' ) && (int) ( $s['gfv'] ?? 0 ) < mxgf_ver() && get_current_user_id() ) { // im Admin ergänzte Gefühle übernehmen
		if ( isset( $s['l']['gf_tags'] ) && is_array( $s['l']['gf_tags'] ) ) { $s['l']['gf_tags'] = array_slice( array_values( array_unique( array_merge( $s['l']['gf_tags'], mxgf_eigene_woerter() ) ) ), 0, mxtb_liste_max( 'gf_tags' ) ); }
		$s['gfv'] = mxgf_ver(); update_user_meta( get_current_user_id(), 'mxtb_s', $s );
	}
	return $s;
}
function mxtb_set_save( $s ) { update_user_meta( get_current_user_id(), 'mxtb_s', $s ); }
function mxtb_liste( $feld, $std, $s = null ) {
	if ( 'ko_dauer' === $feld ) { return $std; } // feste Stufen, gleich wie im Traumtagebuch
	$s = $s ?: mxtb_set();
	$gs = mxtb_std_liste( $feld );
	if ( $gs ) {
		$std = $gs;
	}
	return isset( $s['l'][ $feld ] ) && is_array( $s['l'][ $feld ] ) ? $s['l'][ $feld ] : $std;
}
// Alle Felder der eingeschalteten Bausteine: key => array( typ, label, optionen, baustein, 'ver' oder '' )
function mxtb_felder( $s = null ) {
	$s = $s ?: mxtb_set(); $o = array();
	foreach ( mxtb_bausteine() as $bid => $b ) {
		if ( ! in_array( $bid, $s['an'], true ) ) { continue; }
		foreach ( $b[3] as $k => $f ) { $o[ $k ] = array( $f[0], $f[1], isset( $f[2] ) ? mxtb_liste( $k, $f[2], $s ) : array(), $bid, $f[3] ?? '' ); }
	}
	foreach ( $s['eigene'] as $e ) { $o[ 'e_' . $e['id'] ] = array( 'chips', $e['name'], $e['opt'], 'eigen-' . $e['id'], '' ); }
	return $o;
}
// Wann Stimmung und Energie abgefragt werden (seit 1.962.0 wählbar): beide = Tagsüber und Abends, mittag = nur Tagsüber, abend = nur Abends
function mxtb_nz( $k ) { $s = function_exists( 'mxtb_set' ) ? mxtb_set() : array(); return in_array( $k, (array) ( $s['nz'] ?? array() ), true ); } // true = im Logbuch ausgeblendet (Frage, Satz, Tagebuch, Gefühle …)
function mxtb_sz() { $s = function_exists( 'mxtb_set' ) ? mxtb_set() : array(); $v = (string) ( $s['sz'] ?? 'beide' ); return in_array( $v, array( 'mittag', 'abend' ), true ) ? $v : 'beide'; }
function mxtb_ein( $bid, $s = null ) { $s = $s ?: mxtb_set(); if ( 'mittel' === $bid ) { return in_array( 'mittel', $s['an'], true ) || in_array( 'ernaehrung', $s['an'], true ); } /* Supplemente gehören zu „Ernährung und Supplemente“: sie sind da, sobald Ernährung an ist (kein eigener Schalter mehr) */ return in_array( $bid, $s['an'], true ); }

// ---------------------------------------------------------------------------
// Daten
// ---------------------------------------------------------------------------
// Mahlzeit: Protein, Kohlenhydrate, Fett und Gemüse (wenig, normal, viel). Alte Einträge werden aus Text und Stichworten geschätzt.
function mxtb_nfelder() { return array( 'xp' => 'Protein', 'xk' => 'Gesunde Kohlenhydrate', 'xu' => 'Ungesunde Kohlenhydrate', 'xf' => 'Fett &amp; Gemüse' ); }
function mxtb_ern_hinweis() {
	return array( 'xp' => 'z. B. Huhn, Ei, Linsen', 'xk' => 'z. B. Reis, Kartoffeln, Obst', 'xu' => 'z. B. Zucker, Weißbrot, Pommes', 'xf' => 'z. B. Coleslaw, Avocado' );
}
// Ordnet eine Liste von Speisen (mit Komma getrennt) den drei Gruppen zu. Was nicht passt, landet unter xs (nicht zugeordnet). Für ältere Einträge, die nur als Text gespeichert sind.
function mxtb_ern_zuordnen( $tx ) {
	$w = array(
		'xp' => array( 'fleisch', 'hähnchen', 'hühn', 'huhn', 'pute', 'rind', 'schwein', 'steak', 'fisch', 'lachs', 'thunfisch', 'garnele',
			' ei ', 'eier', 'rührei', 'omelett', 'käse', 'quark', 'joghurt', 'skyr', 'tofu', 'tempeh', 'linsen', 'bohnen', 'kichererbse', 'protein',
			'wurst', 'schinken', 'speck', 'hack' ),
		'xu' => array( 'zucker', 'süß', 'schokolade', 'nutella', 'kuchen', 'torte', 'keks', 'gummibär', 'bonbon', ' eis ', 'pommes', 'chips',
			'cracker', 'pizza', 'burger', 'croissant', 'waffel', 'pancake', 'cornflakes', 'weißbrot', 'toast', 'brötchen', 'semmel', 'brot',
			'nudel', 'pasta', 'spaghetti', 'knödel', 'mehl', 'saft', 'limo', 'cola', 'wrap' ),
		'xk' => array( 'reis', 'kartoffel', 'haferflocken', 'porridge', 'müsli', 'quinoa', 'couscous', 'banane', 'apfel', 'obst', 'beere', 'honig', 'gnocchi' ),
		'xf' => array( 'gemüse', 'salat', 'coleslaw', 'krautsalat', 'avocado', ' öl', 'olivenöl', 'nüsse', 'nuss', 'butter', 'brokkoli', 'spinat',
			'gurke', 'tomate', 'zucchini', 'karotte', 'möhre', 'paprika', 'oliven', 'rucola', 'kohl', 'pilz', 'mandel', 'samen', 'sahne', 'zwiebel',
			'erbsen', 'mais', 'suppe' ),
	);
	$tx = str_ireplace( array( ' und ', ' mit ', ' + ', ' & ', ' dazu ' ), ', ', (string) $tx );
	$o = array( 'xp' => array(), 'xk' => array(), 'xu' => array(), 'xf' => array(), 'xs' => array() );
	foreach ( mxtb_liste_aus_text( $tx, 20 ) as $it ) {
		$t = ' ' . mb_strtolower( $it ) . ' '; $ok = false;
		if ( false !== mb_strpos( $t, 'vollkorn' ) || false !== mb_strpos( $t, 'süßkartoffel' ) ) { $o['xk'][] = $it; continue; }
		foreach ( $w as $k => $liste ) { foreach ( $liste as $wort ) { if ( false !== mb_strpos( $t, $wort ) ) { $o[ $k ][] = $it; $ok = true; break 2; } } }
		if ( ! $ok ) { $o['xs'][] = $it; }
	}
	return $o;
}
// Alle Speisen einer Mahlzeit (aus den drei Gruppen) als Liste
function mxtb_ern_alle( $z ) {
	$a = array();
	foreach ( array( 'xp', 'xk', 'xu', 'xf', 'xs' ) as $k ) {
		foreach ( (array) ( $z[ $k ] ?? array() ) as $it ) {
			$a[] = (string) $it;
		}
	}
	return $a;
}
// Text einer Mahlzeit nach Gruppen (Klartext, ohne HTML)
function mxtb_ern_text( $z ) {
	$t = array();
	foreach ( array( 'xp' => 'Protein', 'xk' => 'Gesunde Kohlenhydrate', 'xu' => 'Ungesunde Kohlenhydrate', 'xf' => 'Fett & Gemüse', 'xs' => 'Nicht zugeordnet' ) as $k => $l ) {
		if ( ! empty( $z[ $k ] ) ) {
			$t[] = $l . ' ' . implode( ', ', (array) $z[ $k ] );
		}
	}
	return $t ? implode( ' · ', $t ) : (string) ( $z['tx'] ?? '' );
}
// Zwischenspeicher: pro Aufruf wird das Logbuch einer Person nur einmal geladen und umgerechnet (vorher bis zu 43 Mal).
// Wer 'mxtb_e' direkt schreibt, muss danach mxtb_cache_leer() aufrufen.
function mxtb_cache_leer( $uid = 0 ) { mxtb_cache( 'leer', (int) $uid ); }
function mxtb_cache( $was, $uid, $e = null ) {
	static $c = array();
	if ( 'leer' === $was ) { if ( $uid ) { unset( $c[ $uid ] ); } else { $c = array(); } return null; }
	if ( 'setzen' === $was ) { $c[ $uid ] = $e; return null; }
	return $c[ $uid ] ?? null;
}
function mxtb_eintraege() {
	$uid = get_current_user_id(); $hit = mxtb_cache( 'holen', $uid ); if ( null !== $hit ) { return $hit; }
	$e = mxtb_eintraege_laden( $uid ); mxtb_cache( 'setzen', $uid, $e ); return $e;
}
function mxtb_eintraege_laden( $uid ) {
	$e = get_user_meta( $uid, 'mxtb_e', true ); if ( ! is_array( $e ) ) { return array(); }
	foreach ( $e as $d => $x ) { // ältere Einträge (ein Trigger, eine Zeile Essen) in die neue Form übersetzen
		$f = $x['f'] ?? array();
		if ( ! isset( $x['trig'] ) && ( ! empty( $f['tr_was'] ) || ! empty( $f['tr_ausl'] ) || ! empty( $f['tr_reakt'] ) || ! empty( $f['tr_dar'] ) ) ) {
			$e[ $d ]['trig'] = array( array( 'z' => '', 'a' => (array) ( $f['tr_ausl'] ?? array() ), 'was' => (string) ( $f['tr_was'] ?? '' ),
				're' => (string) ( $f['tr_reakt'] ?? '' ), 'da' => (string) ( $f['tr_dar'] ?? '' ), 'st' => (int) ( $f['tr_st'] ?? 0 ) ) );
		}
		if ( ! isset( $f['ern_m'] ) && ! empty( $f['ern_was'] ) ) {
			$e[ $d ]['f']['ern_m'] = array( array( 'tx' => (string) $f['ern_was'], 't' => (array) ( $f['ern_tags'] ?? array() ) ) );
		}
		if ( ! empty( $e[ $d ]['f']['ern_m'] ) && is_array( $e[ $d ]['f']['ern_m'] ) ) {
			foreach ( $e[ $d ]['f']['ern_m'] as $mi => $mz ) {
				if ( is_array( $mz ) && 3 !== (int) ( $mz['k'] ?? 0 ) && '' !== trim( (string) ( $mz['tx'] ?? '' ) ) && empty( $mz['xp'] ) && empty( $mz['xk'] ) && empty( $mz['xf'] ) && empty( $mz['xu'] ) && empty( $mz['xs'] ) ) {
					$e[ $d ]['f']['ern_m'][ $mi ] = $mz + mxtb_ern_zuordnen( $mz['tx'] ) + array( 'auto' => 1 );
				}
			}
			// ältere Mahlzeiten (nur Text) automatisch den Gruppen zuordnen
		}
		// Tagebuch: früher ein Text pro Tag, jetzt eine Liste einzelner Einträge (txl). Alter Text wird zu einem Eintrag.
		if ( empty( $x['txl'] ) && '' !== trim( (string) ( $x['tx'] ?? '' ) ) ) {
			$e[ $d ]['txl'] = array( array( 'id' => 'alt', 'ts' => 0, 'tx' => (string) $x['tx'], 'alma' => ! empty( $x['alma'] ) ? 1 : 0, 'luna' => ! empty( $x['luna'] ) ? 1 : 0 ) );
		}
	}
	if ( function_exists( 'mxtg_daten' ) ) { // Stimmung kommt jetzt aus den 3 Smiley-Reihen oben im Logbuch (Durchschnitt des Tages)
		foreach ( mxtg_daten( $uid ) as $d => $g ) {
			if ( isset( $e[ $d ] ) && empty( $e[ $d ]['st'] ) && ! empty( $g['c'] ) ) {
				$sum = 0;
				foreach ( $g['c'] as $c ) {
					$sum += (int) $c['s'];
				}
				$e[ $d ]['st'] = (int) round( $sum / count( $g['c'] ) );
			}
		}
	}
	ksort( $e ); return $e;
}
function mxtb_eintraege_save( $e ) { ksort( $e ); $vor = get_user_meta( get_current_user_id(), 'mxtb_e', true ); update_user_meta( get_current_user_id(), 'mxtb_e', $e ); mxtb_cache_leer( get_current_user_id() ); if ( function_exists( 'mxsz_logbuch_neu' ) ) { mxsz_logbuch_neu( $vor, $e ); } if ( function_exists( 'mxtg_ch_ereignis' ) ) { mxtg_ch_ereignis( get_current_user_id(), 'logbuch' ); $h = current_time( 'Y-m-d' ); if ( isset( $e[ $h ] ) && is_array( $e[ $h ] ) && ( (int) ( $e[ $h ]['st'] ?? 0 ) > 0 || (int) ( $e[ $h ]['en'] ?? 0 ) > 0 ) ) { mxtg_ch_ereignis( get_current_user_id(), 'checkin' ); } } }
// Tagebuch-Einträge eines Tages: tx (alle Texte zusammen, für Verlauf, Statistik, Export), alma/luna (irgendein Eintrag geteilt) werden aus der Liste txl abgeleitet
function mxtb_tx_sync( &$x ) {
	$l = array(); foreach ( (array) ( $x['txl'] ?? array() ) as $en ) { if ( is_array( $en ) && '' !== trim( (string) ( $en['tx'] ?? '' ) ) ) { $l[] = $en; } }
	unset( $x['alma'], $x['luna'] );
	if ( ! $l ) { unset( $x['txl'] ); $x['tx'] = ''; return; }
	$x['txl'] = $l; $t = array();
	foreach ( $l as $en ) { $t[] = (string) $en['tx']; if ( ! empty( $en['alma'] ) ) { $x['alma'] = 1; } if ( ! empty( $en['luna'] ) ) { $x['luna'] = 1; } }
	$x['tx'] = implode( "\n\n", $t );
}
// Nur die Einträge, die mit Alma bzw. Luna geteilt sind
function mxtb_tx_geteilt( $x, $wer = 'alma' ) {
	if ( ! isset( $x['txl'] ) ) { return ! empty( $x['tx'] ) && ! empty( $x[ $wer ] ) ? (string) $x['tx'] : ''; }
	$t = array();
	foreach ( (array) $x['txl'] as $en ) {
		if ( is_array( $en ) && ! empty( $en[ $wer ] ) && '' !== trim( (string) ( $en['tx'] ?? '' ) ) ) {
			$t[] = (string) $en['tx'];
		}
	}
	return implode( "\n\n", $t );
}
function mxtb_datum( $d ) {
	$d = (string) $d;
	if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $d ) && strtotime( $d ) && $d <= wp_date( 'Y-m-d' ) ) {
		return $d;
	}
	return wp_date( 'Y-m-d' );
}
function mxtb_tage( $a, $b ) { return (int) round( ( strtotime( $b . ' 12:00' ) - strtotime( $a . ' 12:00' ) ) / DAY_IN_SECONDS ); }

// Zyklus: Modell aus Periodenstarts, Periodenende und bestätigtem Eisprung (je mehr Daten, desto genauer)
function mxtb_zyklus_laenge( $s ) {
	$z = $s['zyk']; sort( $z ); $iv = array();
	for ( $i = 1; $i < count( $z ); $i++ ) { $n = mxtb_tage( $z[ $i - 1 ], $z[ $i ] ); if ( $n >= 20 && $n <= 45 ) { $iv[] = $n; } }
	$iv = array_slice( $iv, -6 );
	$zl = (int) ( $s['zl'] ?? 0 );
	return $iv ? (int) round( array_sum( $iv ) / count( $iv ) ) : ( $zl >= 21 && $zl <= 45 ? $zl : 28 );
}
function mxtb_zyklus_modell( $s ) {
	static $c = array();
	$key = md5( wp_json_encode( array( $s['zyk'], $s['ov'], $s['pe'], (int) ( $s['zl'] ?? 0 ) ) ) );
	if ( isset( $c[ $key ] ) ) {
		return $c[ $key ];
	}
	$z = $s['zyk']; sort( $z ); $ov = $s['ov']; sort( $ov ); $pe = $s['pe']; sort( $pe );
	$len = mxtb_zyklus_laenge( $s ); $offs = array(); $lut = array(); $pl = array();
	for ( $i = 0; $i < count( $z ); $i++ ) {
		$nx = $z[ $i + 1 ] ?? null; $ende = $nx ?: wp_date( 'Y-m-d', strtotime( $z[ $i ] . ' 12:00' ) + 60 * DAY_IN_SECONDS );
		foreach ( $ov as $o ) {
			if ( $o >= $z[ $i ] && $o < $ende ) {
				$offs[] = mxtb_tage( $z[ $i ], $o ) + 1;
				if ( $nx ) {
					$lut[] = mxtb_tage( $o, $nx );
				}
				break;
			}
		}
		foreach ( $pe as $p ) { if ( $p >= $z[ $i ] && $p < $ende && mxtb_tage( $z[ $i ], $p ) <= 12 ) { $pl[] = mxtb_tage( $z[ $i ], $p ) + 1; break; } }
	}
	$lut = array_slice( $lut, -6 ); $offs = array_slice( $offs, -6 ); $pl = array_slice( $pl, -6 );
	$lt = $lut ? (int) round( array_sum( $lut ) / count( $lut ) ) : 14;
	if ( $lut ) { $ovt = $len - $lt; } elseif ( $offs ) { $ovt = (int) round( array_sum( $offs ) / count( $offs ) ); } else { $ovt = $len - 14; }
	return $c[ $key ] = array( 'len' => $len, 'ov' => max( 6, $ovt ), 'lut' => $lt, 'plen' => $pl ? (int) round( array_sum( $pl ) / count( $pl ) ) : 5,
		'zyk' => max( 0, count( $z ) - 1 ), 'ovn' => count( $offs ), 'zl_eigen' => ( (int) ( $s['zl'] ?? 0 ) >= 21 && (int) ( $s['zl'] ?? 0 ) <= 45 ) );
}
function mxtb_phase( $datum, $s = null ) {
	$s = $s ?: mxtb_set(); if ( ! $s['zyk'] ) { return null; }
	$z = $s['zyk']; sort( $z ); $start = null; $nx = null;
	foreach ( $z as $x ) { if ( $x <= $datum ) { $start = $x; } elseif ( null === $nx ) { $nx = $x; } }
	if ( null === $start ) { return null; }
	$mo = mxtb_zyklus_modell( $s ); $tag = mxtb_tage( $start, $datum ) + 1;
	$len = $nx ? mxtb_tage( $start, $nx ) : $mo['len']; // abgeschlossene Zyklen: echte Länge
	if ( $tag > $len + 10 ) { return null; }
	$ov = $nx ? max( 6, $len - $mo['lut'] ) : $mo['ov']; $fest = false; $plen = $mo['plen'];
	foreach ( $s['ov'] as $o ) { if ( $o >= $start && ( null === $nx || $o < $nx ) ) { $ov = mxtb_tage( $start, $o ) + 1; $fest = true; break; } }
	foreach ( $s['pe'] as $p ) {
		if ( $p >= $start && ( null === $nx || $p < $nx ) && mxtb_tage( $start, $p ) <= 12 ) {
			$plen = mxtb_tage( $start, $p ) + 1;
			break;
		}
	}
	$bis = $len + 1 - $tag;
	if ( $tag <= $plen ) {
		$p = 'periode';
	} elseif ( $tag < $ov - 1 ) {
		$p = 'vor';
	} elseif ( $tag <= $ov + 1 ) {
		$p = 'eisprung';
	} elseif ( $bis <= 4 ) {
		$p = 'vorper';
	} elseif ( $tag <= $ov + 6 ) {
		$p = 'nach1';
	} else {
		$p = 'nach2';
	}
	$dt = function ( $n ) use ( $start ) { return wp_date( 'Y-m-d', strtotime( $start . ' 12:00' ) + (int) $n * DAY_IN_SECONDS ); };
	return array( 'start' => $start, 'ov_dat' => $dt( $ov - 1 ), 'per_dat' => $dt( $len ), 'tag' => $tag, 'phase' => $p, 'len' => $len,
		'ov' => $ov, 'ov_fest' => $fest, 'plen' => $plen, 'bis_ov' => $ov - $tag, 'bis_per' => $bis, 'abgeschlossen' => (bool) $nx, 'modell' => $mo );
}
function mxtb_dat( $d ) { return wp_date( 'j.n.', strtotime( $d . ' 12:00' ) ); }
function mxtb_zyklus_text( $ph ) {
	$o = $ph['bis_ov']; $p = $ph['bis_per'];
	if ( $ph['ov_fest'] ) {
		$t1 = 'Eisprung eingetragen: Zyklustag <b>' . (int) $ph['ov'] . '</b>' . ( $o < 0 ? ' (vor ' . abs( $o ) . ' Tag'
			. ( -1 === $o ? '' : 'en' ) . ')' : '' );
	}
	else {
		$t1 = $o > 1 ? 'noch <b>' . $o . ' Tage</b> bis zum Eisprung' : ( 1 === $o ? '<b>morgen</b> ist der Eisprung' : ( 0 === $o ? '<b>heute</b> ist der Eisprung' : 'Eisprung vor <b>'
			. abs( $o ) . ' Tag' . ( -1 === $o ? '' : 'en' ) . '</b>' ) );
	}
	$t1 = 'Periode gestartet am <b>' . mxtb_dat( $ph['start'] ) . '</b><br>' . $t1 . ' (' . ( $ph['ov_fest'] ? '' : 'ca. ' )
		. '<b>' . mxtb_dat( $ph['ov_dat'] ) . '</b>)';
	if ( $ph['abgeschlossen'] ) { return $t1 . '<br>Zyklus dauerte ' . (int) $ph['len'] . ' Tage'; }
	$t2 = $p > 1 ? 'noch <b>' . $p . ' Tage</b> bis zur nächsten Periode' : ( 1 === $p ? 'die nächste Periode wird <b>morgen</b> erwartet' : ( 0 === $p ? 'die nächste Periode wird <b>heute</b> erwartet' : 'die Periode ist seit <b>'
		. abs( $p ) . ' Tag' . ( -1 === $p ? '' : 'en' ) . '</b> überfällig' ) );
	return $t1 . '<br>' . $t2 . ' (ca. <b>' . mxtb_dat( $ph['per_dat'] ) . '</b>)';
}
function mxtb_tage_text( $n ) { return 1 === (int) $n ? '1 Tag' : (int) $n . ' Tage'; }
function mxtb_tagen_text( $n ) { return 1 === (int) $n ? '1 Tag' : (int) $n . ' Tagen'; } // nach „in“
// Kurzfassung für den Eintrag: eine Zeile statt vier
function mxtb_zyklus_kurz( $ph ) {
	$sd = 'Periode ab <b>' . mxtb_dat( $ph['start'] ) . '</b> · ';
	if ( $ph['abgeschlossen'] ) { return $sd . 'Zyklus dauerte <b>' . mxtb_tage_text( $ph['len'] ) . '</b>'; }
	$o = (int) $ph['bis_ov']; $p = (int) $ph['bis_per']; $ca = 'ca. ';
	$pd = ' (' . $ca . mxtb_dat( $ph['per_dat'] ) . ')';
	if ( $p > 1 ) { $per = 'Periode in ' . $ca . '<b>' . mxtb_tagen_text( $p ) . '</b>' . $pd; }
	elseif ( 1 === $p ) { $per = 'Periode <b>morgen</b> erwartet'; }
	elseif ( 0 === $p ) { $per = 'Periode <b>heute</b> erwartet'; }
	else { $per = 'Periode seit <b>' . mxtb_tage_text( abs( $p ) ) . '</b> überfällig'; }
	if ( ! $ph['ov_fest'] && $o >= 0 ) {
		return $sd . 'Eisprung ' . ( 0 === $o ? '<b>heute</b>' : ( 1 === $o ? '<b>morgen</b>' : 'in ' . $ca . '<b>' . mxtb_tagen_text( $o )
			. '</b>' ) ) . ' (' . $ca . mxtb_dat( $ph['ov_dat'] ) . ') · ' . $per;
	}
	return $sd . ( $ph['ov_fest'] ? 'Eisprung am <b>' . mxtb_dat( $ph['ov_dat'] ) . '</b> · ' : '' ) . $per;
}
function mxtb_zyklus_basis( $ph ) {
	$m = $ph['modell'];
	return 'Schätzung aus ' . ( $m['zyk'] ? ( 1 === $m['zyk'] ? '1 abgeschlossenen Zyklus' : (int) $m['zyk'] . ' abgeschlossenen Zyklen' ) : ( ! empty( $ph['modell']['zl_eigen'] ) ? 'deiner eingestellten Zykluslänge (noch kein abgeschlossener Zyklus)' : 'Standardwerten von 28 Tagen (noch kein abgeschlossener Zyklus). Stell deine übliche Zykluslänge in den Einstellungen ein' ) )
		. ': Zyklus ca. ' . (int) $m['len'] . ' Tage, Eisprung ca. Tag ' . (int) $m['ov'] . ', Periode ca. ' . (int) $m['plen']
		. ' Tage' . ( $m['ovn'] ? ' (mit ' . (int) $m['ovn'] . ' eingetragenen Eisprüngen)' : '' ) . '.';
}

function mxtb_wert( $v ) { $v = (int) $v; return $v >= 1 && $v <= 5 ? $v : 0; }
function mxtb_feld_leer( $typ, $v ) {
	if ( 'chips' === $typ || 'check' === $typ ) {
		return empty( $v );
	}
	return '' === trim( (string) $v ) || '0' === (string) $v;
}
function mxtb_liste_aus_text( $t, $max = 40 ) {
	$p = preg_split( '/[,\n;]+/', (string) $t ); $o = array();
	foreach ( $p as $x ) { $x = mb_substr( trim( sanitize_text_field( $x ) ), 0, 40 ); if ( '' !== $x && ! in_array( $x, $o, true ) ) { $o[] = $x; } }
	return array_slice( $o, 0, $max );
}
// Hat der Tag Daten in diesem Baustein? (offen oder zugeklappt anzeigen)
function mxtb_hat_daten( $bid, $x, $s, $d ) {
	if ( ! $x ) { return false; }
	$b = mxtb_bausteine(); $f = $x['f'] ?? array();
	if ( 'trigger' === $bid ) { return ! empty( $x['trig'] ); }
	if ( 'zyklus' === $bid && ( in_array( $d, $s['zyk'], true ) || in_array( $d, $s['ov'], true ) || in_array( $d, $s['pe'], true ) || in_array( $d,
		$s['in'], true ) ) ) {
		return true;
	}
	if ( 'ernaehrung' === $bid && ! empty( $f['ern_m'] ) ) { return true; }
	if ( 'sport' === $bid && ! empty( $f['sp_m'] ) ) { return true; }
	if ( 'mittel' === $bid && ! empty( $f['mi_z'] ) ) { return true; }
	if ( 'praxis' === $bid && ! empty( $f['pr_n'] ) ) { return true; }
	if ( 0 === strpos( $bid, 'eigen-' ) ) { return ! empty( $f[ 'e_' . substr( $bid, 6 ) ] ); }
	foreach ( $b[ $bid ][3] ?? array() as $k => $fl ) { if ( isset( $f[ $k ] ) && ! mxtb_feld_leer( $fl[0], $f[ $k ] ) ) { return true; } }
	return false;
}
// Aufklappbarer Abschnitt
function mxtb_sec( $titel, $inhalt, $offen = true, $cls = 'mxk-card mxtb-sec' ) {
	return '<details class="' . esc_attr( $cls ) . '"' . ( $offen ? ' open' : '' ) . '><summary><h3>' . $titel . '</h3></summary>' . $inhalt . '</details>';
}

// ---------------------------------------------------------------------------
// Ansicht
// ---------------------------------------------------------------------------
add_filter( 'mxco_tabs', function ( $t ) { if ( mxtb_ok() ) { $t['privat'] = array( 'Logbuch', mxtb_url() ); } return $t; }, 50 );
// Neue Ansicht (modules/108-logbuch-neu.php) zuerst für Administratoren; die bisherige bleibt mit ?alt=1 und für alle Unterseiten (?p=…, ?d=…, ?v=…)
add_filter( 'mxco_ansicht', function ( $x, $ans, $uid ) {
	if ( 'privat' !== $ans || ! mxtb_ok() ) { return $x; }
	if ( function_exists( 'mxln_aktiv' ) && mxln_aktiv() ) { return mxln_html(); }
	return ( function_exists( 'mxln_ok' ) && mxln_ok() ? mxln_alt_leiste() : '' ) . mxtb_html( $uid );
}, 10, 3 );

function mxtb_css() {
	return '<style>
.mxtb-nav{display:flex;flex-wrap:wrap;gap:6px;margin:0 0 16px;padding:8px;border-radius:20px;background:linear-gradient(135deg,#2a1670,#5b34d1);box-shadow:0 4px 14px rgba(43,22,112,.35)}
.mxtb-nav a{flex:1 1 auto;min-width:0;min-height:46px;box-sizing:border-box;display:flex;align-items:center;justify-content:center;text-align:center;padding:8px 6px;border-radius:999px;border:1px solid rgba(255,255,255,.28)!important;background:rgba(255,255,255,.12)!important;color:#fff!important;text-decoration:none!important;font-weight:800;font-size:15px;line-height:1.15}.mxtb-nav a.on,.mxtb-nav a.is-on{background:linear-gradient(135deg,#e9cf86,#b88a2e)!important;border-color:#e9cf86!important;color:#241800!important}
.mxtb,.mxtb label,.mxtb summary,.mxtb p{text-align:left!important}
.mxtb .mxtb-chk label,.mxtb .mxtb-ch label{justify-content:flex-start!important}
.mxtb label.mxtb-l{display:block;font-weight:700;margin:14px 0 6px}.mxtb label.mxtb-alma{display:flex;gap:8px;align-items:center;margin:12px 0 4px;padding:10px 12px;border-radius:12px;background:#f3efff;border:1px solid #d9cffb;font-weight:600;font-size:14px;cursor:pointer}.mxtb label.mxtb-alma input{width:20px;height:20px;margin:0}
.mxtb .mxtb-ch{display:flex;flex-wrap:wrap;gap:8px}
.mxtb .mxtb-ch label{position:relative;cursor:pointer}
.mxtb .mxtb-ch input{position:absolute;opacity:0;pointer-events:none}
.mxtb .mxtb-ch span{display:inline-block;padding:8px 14px;border-radius:999px;border:1px solid #b9a6f5;background:#fff;color:#14112b;font-size:15px;line-height:1.3;min-width:44px;text-align:center}
.mxtb .mxtb-ch input:checked+span{background:linear-gradient(135deg,#7c4dff,#4b2fd0);color:#fff;border-color:#7c4dff;font-weight:700}
.mxtb .mxtb-ch input:focus-visible+span{outline:2px solid #7c4dff;outline-offset:2px}
.mxtb .mxtb-chk label{display:flex;align-items:center;gap:12px;padding:12px 14px;border-radius:14px;border:1px solid #b9a6f5;background:#fff;color:#14112b;margin:0 0 8px;cursor:pointer;font-size:16px}
.mxtb .mxtb-chk input{width:22px;height:22px;accent-color:#7c4dff;flex:none}
.mxtb textarea,.mxtb input[type=text],.mxtb input[type=date],.mxtb input[type=time]{width:100%;box-sizing:border-box;border-radius:12px;border:1px solid #b9a6f5;padding:10px 12px;font:inherit;background:#fff;color:#14112b}
.mxtb input[type=time]{width:auto}
.mxtb textarea{min-height:76px}
.mxtb .mxtb-an{margin-top:8px}
.mxtb details.mxtb-bs{border-radius:18px;margin:12px 0;padding:0 16px;color:#14112b;border:1px solid rgba(124,77,255,.25)}
.mxtb details.mxtb-bs[open]{padding-bottom:16px}
.mxtb .mxtb-a{background:#efe9ff}.mxtb .mxtb-b{background:#dccffa}
.mxtb-kg{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px;margin:12px 0}@media(min-width:700px){.mxtb-kg{grid-template-columns:repeat(6,minmax(0,1fr))}}
.mxtb-kg h4{grid-column:1/-1;margin:8px 0 0;font-size:13px;opacity:.85}.mxtb-kg h4:first-child{margin:0}
.mxtb-k{position:relative;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:3px;min-height:60px;padding:6px 4px;border-radius:14px;border:1.5px solid rgba(124,77,255,.45);background:rgba(124,77,255,.10);color:inherit;font:inherit;cursor:pointer;box-sizing:border-box;text-align:center}
.mxtb-k i.ic{font-style:normal;font-size:21px;line-height:1}.mxtb-k span{font-size:12px;font-weight:700;line-height:1.15;overflow-wrap:anywhere}
.mxtb-k.on{background:linear-gradient(135deg,#7c4dff,#4b2fd0);color:#fff;border-color:#7c4dff}.mxtb-k .mxtb-dot{position:absolute;top:6px;right:6px;width:8px;height:8px;border-radius:50%;background:#c9a13b}
.mxtb-k.v{border-color:#c9a13b;background:rgba(201,161,59,.12)}.mxtb-kg .mxtb-g{background:linear-gradient(135deg,#f6e3a1,#c9a13b);border-color:#c9a13b;color:#2b1d00}.mxtb-kg .mxtb-g.on{background:linear-gradient(135deg,#c9a13b,#8a6a14);color:#fff}.mxtb-wrap{display:grid;grid-template-columns:minmax(0,1fr);gap:12px;margin-top:14px}.mxtb-wrap .mxtb-dl{order:2}.mxtb-wrap .mxtb-sv{order:1}@media(min-width:900px){.mxtb-wrap{grid-template-columns:minmax(0,1fr) minmax(0,2fr);align-items:start}.mxtb-wrap .mxtb-dl{grid-column:1/-1;grid-row:1}.mxtb-wrap .mxtb-a{grid-column:1/-1;grid-row:2}.mxtb-wrap .mxtb-sv{order:1;grid-column:1/-1;grid-row:3}.mxtb-wrap .mxtb-dl .mxtb-pr{display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:10px;align-items:stretch}.mxtb-wrap .mxtb-dl .mxtb-pr>*{margin:0!important;min-width:0}}.mxtb-wrap .mxtb-pn{margin:0;width:auto;max-width:none;justify-self:stretch!important;width:100%!important;box-sizing:border-box}.mxtb-sm{grid-column:1/-1;display:flex;flex-wrap:nowrap;gap:6px;justify-content:center;margin:0}.mxtb-sm .mxtb-k{flex:1 1 0;min-width:0;min-height:38px;padding:4px 3px}.mxtb-sm .mxtb-k span{font-size:11.5px}.mxtb-zr{grid-column:1/-1;margin:0 0 10px;border:1.5px solid rgba(124,77,255,.35);border-radius:14px;background:rgba(124,77,255,.07);padding:8px 12px}.mxtb-zr summary{cursor:pointer;font-weight:700;font-size:14px;line-height:1.35}.mxtb-zr p{margin:8px 0 0;font-size:14px;line-height:1.45}.mxtb-zr .t{display:inline-block;padding:1px 9px;border-radius:99px;background:rgba(201,161,59,.22);font-size:12.5px;margin:2px 4px 0 0}.mxtb-k.mxtb-s{min-height:0;flex-direction:row;padding:6px 12px;border-radius:999px;border-width:1px;font-size:13px}.mxtb-k.mxtb-s span{font-size:13px;font-weight:600}.mxtb-k.v.on{background:#c9a13b;color:#1b1533;border-color:#c9a13b}.mxtb-k:hover,.mxtb-k:focus,.mxtb-k:active{color:#14112b!important;background:rgba(124,77,255,.18)}.mxtb-k.on:hover,.mxtb-k.on:focus,.mxtb-k.on:active{color:#fff!important;background:linear-gradient(135deg,#7c4dff,#4b2fd0)}.mxtb-k.v:hover,.mxtb-k.v:focus,.mxtb-k.v:active{color:#1b1533!important;background:rgba(201,161,59,.25)}.mxtb-k.v.on:hover,.mxtb-k.v.on:focus,.mxtb-k.v.on:active{color:#1b1533!important;background:#c9a13b}.mxtb-kg .mxtb-g:hover,.mxtb-kg .mxtb-g:focus{color:#2b1d00!important;background:linear-gradient(135deg,#f6e3a1,#c9a13b)}.mxtb-kg .mxtb-g.on:hover,.mxtb-kg .mxtb-g.on:focus{color:#fff!important;background:linear-gradient(135deg,#c9a13b,#8a6a14)}
.mxtb #mxtb-fc{background:none!important;border:0!important;box-shadow:none!important;padding:0!important;margin:0!important}.mxtb-pn{border-radius:18px;margin:0 0 12px;padding:14px 16px;color:#14112b;border:1px solid rgba(124,77,255,.25)}.mxtb-pn h3{margin:0 0 10px;font-size:19px;color:#14112b}.mxtb-pn .mxk-small{color:#3d3866}.mxtb .mxtb-pn.mxtb-bar{padding:0;overflow:hidden;border:2px solid #cfc3f5;background:#f3efff}.mxtb-bar .mxtb-bh{display:block;margin:0;padding:13px 16px;font-size:17px;font-weight:700;color:#fff;background:#6b46e5}.mxtb .mxtb-bar .mxtb-bh{margin:0!important;border-radius:0}.mxtb .mxtb-bar .mxtb-bb{padding:14px 16px 16px}.mxtb .mxtb-bar .mxtb-bb>:first-child{margin-top:0!important}.mxtb-vkarte.mxtb-sec{padding:0;overflow:hidden;border:2px solid #ecd9a0;background:#fdf6e3;border-radius:20px;margin:14px 0 0}.mxtb .mxtb-vkarte>summary.mxtb-vkh{list-style:none;cursor:pointer;display:flex;align-items:center;gap:10px}.mxtb .mxtb-vkarte>summary::-webkit-details-marker{display:none}.mxtb .mxtb-vkarte>summary small{margin-left:auto;font-size:13px;font-weight:600;opacity:.9}.mxtb .mxtb-vkarte>summary::after{content:"\25BE";transition:transform .2s}.mxtb .mxtb-vkarte:not([open])>summary::after{transform:rotate(-90deg)}.mxtb .mxtb-vkarte .mxtb-vkh{margin:0!important;padding:13px 16px;font-size:17px;font-weight:700;color:#fff;background:#b8860b}.mxtb-vkarte .mxtb-vkbody{padding:14px}
.mxtb details>summary{list-style:none;cursor:pointer}
.mxtb details>summary::-webkit-details-marker{display:none}
.mxtb details.mxtb-bs>summary{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:14px 0;font-size:19px;font-weight:800;color:#14112b}
.mxtb details>summary::after{content:"\25BE";font-size:16px;transition:transform .2s;flex:none}
.mxtb details[open]>summary::after{transform:rotate(180deg)}
.mxtb details.mxtb-bs>summary .mxtb-dot{display:inline-block;width:9px;height:9px;border-radius:50%;background:#7c4dff;margin-left:8px;vertical-align:middle}
.mxtb details.mxtb-sec>summary{display:flex;align-items:center;justify-content:space-between;gap:10px}
.mxtb details.mxtb-sec>summary h3{margin:0}
.mxtb details.mxtb-sec[open]>summary{margin-bottom:10px}
.mxtb .mxtb-bs .mxk-small{color:#3d3866}
.mxtb .mxtb-info{padding:10px 14px;border-radius:14px;background:#fff;border:1px solid #b9a6f5;margin:0 0 12px;line-height:1.6}
.mxtb .mxtb-dn{display:flex;gap:8px;align-items:center;flex-wrap:wrap;margin:0 0 6px}
.mxtb .mxtb-dn a{padding:8px 14px;border-radius:999px;border:1px solid rgba(124,77,255,.45);text-decoration:none!important;color:inherit!important;font-weight:700}
.mxtb .mxtb-dn input{width:auto;flex:0 1 190px}
.mxtb .mxtb-dn{margin:0}.mxtb .mxtb-dt{margin:6px 0 0;font-size:14px}.mxtb .mxtb-dn a{padding:5px 12px;font-size:14px}.mxtb .mxtb-dn input{padding:5px 10px;min-height:0;height:34px;font-size:14px;flex:0 1 150px}.mxtb .mxtb-dc{padding:10px 14px}@media(min-width:700px){.mxtb .mxtb-dc{display:flex;align-items:center;gap:14px;flex-wrap:wrap}.mxtb .mxtb-dc .mxtb-dt{margin:0}.mxtb .mxtb-dc .mxtb-dn{flex-wrap:nowrap;flex:0 0 auto}.mxtb .mxtb-dn a{white-space:nowrap}}
.mxtb .mxtb-kopf{margin:0 0 12px;border:1px solid #cdbfff;border-radius:18px;background:linear-gradient(180deg,#f6f2ff,#ede6ff);padding:10px 12px;box-shadow:0 2px 8px rgba(75,47,208,.08)}.mxtb .mxtb-k1{display:flex;flex-direction:column;gap:1px;margin:0}.mxtb .mxtb-kopf{display:flex;flex-wrap:wrap;align-items:center;gap:10px 16px;padding:12px 14px}.mxtb .mxtb-k2{flex:1 1 340px;min-width:0}.mxtb .mxtb-kopf .mxtb-kg{flex:1 0 100%;margin:0;grid-template-columns:repeat(var(--n,6),minmax(0,1fr));gap:8px}.mxtb .mxtb-kopf .mxtb-sm{display:contents}.mxtb .mxtb-kopf .mxtb-k,.mxtb .mxtb-kopf .mxtb-k.mxtb-s{flex-direction:column;min-height:62px;padding:6px 4px;border-radius:14px;border-width:1.5px;font-size:inherit}.mxtb .mxtb-kopf .mxtb-k.v{border-color:rgba(124,77,255,.45);background:rgba(124,77,255,.10)}.mxtb .mxtb-kopf .mxtb-k.v.on{background:linear-gradient(135deg,#7c4dff,#4b2fd0);color:#fff;border-color:#7c4dff}.mxtb .mxtb-kopf .mxtb-k span{font-size:12px}@media(max-width:700px){.mxtb .mxtb-kopf .mxtb-kg{grid-template-columns:repeat(3,minmax(0,1fr))}}@media(max-width:700px){.mxtb .mxtb-kopf .mxtb-kg[data-n="7"],.mxtb .mxtb-kopf .mxtb-kg[data-n="8"]{grid-template-columns:repeat(4,minmax(0,1fr))}.mxtb .mxtb-kopf .mxtb-kg[data-n="7"] .mxtb-sm .mxtb-k:last-child{grid-column:span 2}.mxtb .mxtb-kopf .mxtb-kg[data-n="7"] .mxtb-k span,.mxtb .mxtb-kopf .mxtb-kg[data-n="8"] .mxtb-k span{font-size:11px;letter-spacing:-.2px}}.mxtb .mxtb-k1 b{font-size:19px;color:#14112b;line-height:1.2}.mxtb .mxtb-k1 span{font-size:12.5px;color:#5a567a;line-height:1.3}
.mxtb .mxtb-k2{display:flex;align-items:stretch;gap:8px}.mxtb .mxtb-k2 .p{flex:0 0 42px;display:flex;align-items:center;justify-content:center;border-radius:12px;background:#fff;border:1px solid #cdbfff;font-size:24px;font-weight:700;line-height:1;color:#4b2fd0!important;text-decoration:none!important}.mxtb .mxtb-k2 .p.off{opacity:.3}
.mxtb .mxtb-dp{position:relative;flex:1;min-width:0;display:flex;flex-direction:column;align-items:center;justify-content:center;padding:6px 8px;border-radius:12px;background:#fff;border:1px solid #cdbfff;text-align:center;cursor:pointer;margin:0}.mxtb .mxtb-dp b{font-size:15.5px;color:#14112b;line-height:1.25}.mxtb .mxtb-dp i{font-style:normal;font-size:12.5px;font-weight:700;color:#17652f;line-height:1.2}.mxtb .mxtb-dp input{position:absolute;inset:0;width:100%;height:100%;opacity:0;cursor:pointer;margin:0;padding:0;border:0}
.mxtb .mxtb-ml{border:1px solid #cdbfff;border-radius:14px;background:#fff;padding:10px 12px;margin:0 0 10px}.mxtb .mxtb-mlk{display:flex;justify-content:space-between;align-items:center;margin:0 0 6px}.mxtb .mxtb-mlx{border:0;background:#f1ecff;color:#4b2fd0;border-radius:50%;width:32px;height:32px;font-size:20px;line-height:1;cursor:pointer;padding:0}.mxtb .mxtb-nw{display:grid;grid-template-columns:1fr 1fr;gap:8px;margin:8px 0}.mxtb .mxtb-nf span{display:block;font-size:13px;margin:0 0 2px}.mxtb .mxtb-nf input{width:100%;box-sizing:border-box}.mxtb .mxtb-mla{display:flex;gap:8px;align-items:center;flex-wrap:wrap;margin:10px 0}.mxtb .mxtb-mla select{font-size:16px;padding:9px 10px;border-radius:12px;border:1px solid #cfc8f0;max-width:100%}
.mxtb .mxtb-tr{border-top:2px dashed #b9a6f5;margin-top:14px;padding-top:4px}
.mxtb .mxtb-tr:first-child{border-top:0;margin-top:0}
.mxtb details.mxtb-det{margin:8px 0 0}
.mxtb details.mxtb-det summary{display:block;font-size:14px;font-weight:700;color:#4b2fd0}
.mxtb details.mxtb-det summary::after{content:none}
.mxtb .mxtb-pn details.mxtb-slot{background:#fff;border:1px solid rgba(124,77,255,.25);border-radius:14px;margin:10px 0 0;padding:0;box-shadow:0 1px 3px rgba(60,30,140,.08)}
.mxtb .mxtb-pn details.mxtb-slot>summary{list-style:none;cursor:pointer;display:flex;flex-wrap:wrap;align-items:center;gap:4px 10px;position:relative;margin:0;padding:15px 46px 15px 16px;font-size:16px;font-weight:700;color:#2d1b69}
.mxtb .mxtb-pn details.mxtb-slot>summary::-webkit-details-marker{display:none}
.mxtb .mxtb-pn details.mxtb-slot>summary::after{content:"";position:absolute;right:20px;top:50%;width:8px;height:8px;border-right:2px solid #7c4dff;border-bottom:2px solid #7c4dff;transform:translateY(-70%) rotate(45deg);transition:transform .15s}
.mxtb .mxtb-pn details.mxtb-slot[open]>summary::after{transform:translateY(-30%) rotate(-135deg)}
.mxtb .mxtb-pn details.mxtb-slot[open]>summary{border-bottom:1px solid rgba(124,77,255,.15)}
.mxtb .mxtb-pn details.mxtb-slot>summary small{font-size:12px;font-weight:600;color:#5b3fc4;background:rgba(124,77,255,.1);padding:2px 10px;border-radius:999px}
.mxtb .mxtb-sb{padding:6px 16px 16px}
.mxtb .mxtb-sb .mxtb-l{display:block;margin:14px 0 5px;font-size:13px;font-weight:700;color:#4a3a85}
.mxtb .mxtb-sb select{display:block;width:100%;max-width:100%;box-sizing:border-box;padding:10px 12px;border:1px solid rgba(124,77,255,.35);border-radius:10px;background:#fff;color:#14112b;font-size:16px;min-height:44px}
.mxtb .mxtb-sb .mxtb-2{display:grid;grid-template-columns:1fr 1fr;gap:12px}
.mxtb .mxtb-sb .mxtb-2>div{min-width:0}
.mxtb .mxtb-sb details.mxtb-det{margin:16px 0 0;padding:12px 0 0;border-top:1px dashed rgba(124,77,255,.3)}
.mxtb .mxtb-sb details.mxtb-det>summary{font-size:14px;font-weight:700;color:#5b3fc4;cursor:pointer}
.mxtb .mxtb-sb textarea,.mxtb .mxtb-sb input[type=text]{box-sizing:border-box;width:100%}
.mxtb .mxtb-sb .mxtb-ml{margin:12px 0 0}
.mxtb .mxtb-sb .mxtb-mla{margin:12px 0 0;display:flex;gap:8px;align-items:center;flex-wrap:wrap}
.mxtb .mxtb-sb .mxtb-mla select{width:auto;min-width:140px}
.mxtb .mxtb-nl{margin:8px 0 4px}.mxtb .mxtb-nr{display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin:4px 0}.mxtb .mxtb-nr>span{width:118px;flex:none;font-weight:700;font-size:14px;color:#2d1b69}.mxtb .mxtb-nr .mxtb-ch{margin:0}.mxtb .mxtb-kr{display:block;margin:6px 0;padding-left:8px;border-left:4px solid #cdbfff}.mxtb .mxtb-kr>span{display:block;font-weight:700;font-size:14px;color:#2d1b69;margin:0 0 3px}.mxtb .mxtb-kr input{width:100%;box-sizing:border-box}.mxtb .mxtb-kr.xp{border-color:#e07a5f}.mxtb .mxtb-kr.xk{border-color:#e0a93a}.mxtb .mxtb-kr.xu{border-color:#c0392b}.mxtb .mxtb-kr.xf{border-color:#2e9e5b}.mxtb .mxtb-kr.xs{border-color:#9a96b5}
.mxtb .mxtb-rz{padding:10px 12px;margin:0 0 8px;border-radius:12px;background:#fff;border:1px solid rgba(124,77,255,.25);font-size:14px;line-height:1.45}.mxtb .mxtb-rz .t{display:block;font-size:15px;font-weight:700}.mxtb .mxtb-rz .z{display:flex;gap:6px;flex-wrap:wrap;margin-top:6px}.mxtb .mxtb-rz .z span{flex:1 1 120px;background:rgba(124,77,255,.08);border-radius:8px;padding:5px 8px}
.mxtb table{width:100%;border-collapse:collapse;font-size:15px}
.mxtb th,.mxtb td{padding:8px 6px;border-bottom:1px solid rgba(124,77,255,.2);text-align:left;vertical-align:top}
.mxtb .mxtb-gut{color:#1a7a3d;font-weight:700}.mxtb .mxtb-schl{color:#b3261e;font-weight:700}.mxtb .mxtb-neutral{opacity:.7}
.mxtb .mxtb-mini{font-size:14px;opacity:.85}
.mxtb .mxtb-sw{display:flex;gap:8px;flex-wrap:wrap;margin:6px 0 0}
.mxtb .mxtb-ph{margin:0 0 12px;padding:12px 14px;border-radius:14px;background:rgba(124,77,255,.1);border:1px solid rgba(124,77,255,.3)}
.mxtb .mxtb-ph h4{margin:0 0 4px;font-size:17px}.mxtb .mxtb-ph p{margin:2px 0;font-size:15px}
.mxtb input[type=number]{border-radius:12px;border:1px solid #b9a6f5;padding:10px 12px;font:inherit;background:#fff;color:#14112b;box-sizing:border-box}
.mxtb .mxtb-ddd>summary{display:flex;align-items:center;justify-content:space-between;min-height:46px;padding:0 14px;border-radius:12px;border:1px solid #b9a6f5;background:#fff;color:#14112b;font-size:16px;font-weight:700}
.mxtb .mxtb-ddl{margin-top:6px;border:1px solid #b9a6f5;border-radius:12px;background:#fff;padding:2px 0 6px}
.mxtb .mxtb-ddl label{display:flex;align-items:center;gap:12px;min-height:46px;padding:0 14px;margin:0;cursor:pointer;color:#14112b;font-size:16px;border-bottom:1px solid rgba(124,77,255,.12)}
.mxtb .mxtb-ddl input[type=checkbox]{width:22px;height:22px;accent-color:#7c4dff;flex:none}
.mxtb .mxtb-ddl .mxtb-an{margin:8px 10px 2px;width:calc(100% - 20px)}
.mxtb .mxtb-chk label,.mxtb .mxtb-ddl label,.mxtb label.mxtb-pk{display:grid!important;grid-template-columns:22px 1fr!important;column-gap:12px!important;justify-content:start!important;justify-items:start!important;align-items:center!important;text-align:left!important;direction:ltr!important}
.mxtb .mxtb-chk label>input,.mxtb .mxtb-ddl label>input,.mxtb label.mxtb-pk>input{margin:0!important;float:none!important;position:static!important;justify-self:start!important}
.mxtb .mxtb-chk label>span,.mxtb .mxtb-ddl label>span,.mxtb label.mxtb-pk>span,.mxtb .mxtb-pn,.mxtb .mxtb-pnm{margin:0!important;text-align:left!important;justify-self:start!important}
.mxtb .mxtb-pc{direction:ltr!important}
.mxtb .mxtb-all{width:auto!important;flex:none!important;min-width:64px;margin:0 0 0 auto!important}
.mxtb input[type=time]{min-width:140px;min-height:46px;box-sizing:border-box}
.mxtb .mxtb-dd .mxtb-cnt{margin:0 0 6px}.mxtb .mxtb-tgn{margin:12px 0 6px;font-size:14px;font-weight:800;color:#4b2fd0}.mxtb .mxtb-tg{display:flex;flex-wrap:wrap;gap:8px}.mxtb .mxtb-tk{position:relative;display:block!important;margin:0!important;cursor:pointer}.mxtb .mxtb-tk input{position:absolute;opacity:0;width:1px;height:1px;pointer-events:none}.mxtb .mxtb-tk span{display:block;padding:9px 14px;border-radius:999px;border:1px solid #b9a6f5;background:#fff;color:#14112b;font-size:15px;line-height:1.25;text-align:center;transition:background .12s}.mxtb .mxtb-tk input:checked+span{background:linear-gradient(135deg,#7c4dff,#4b2fd0);border-color:#4b2fd0;color:#fff;font-weight:700}.mxtb .mxtb-tk input:focus-visible+span{outline:3px solid #cdbfff}
.mxtb .mxtb-sel{display:flex;flex-wrap:wrap;gap:6px;margin:0 0 8px}
.mxtb .mxtb-ddl label:has(input:checked){background:#efe9ff;font-weight:700}
.mxtb .mxtb-sel:empty{display:none}
.mxtb .mxtb-dd .mxtb-sel{margin:0 0 10px}
.mxtb details.mxtb-gk{margin:0 0 8px;border:1px solid #b9a6f5;border-radius:14px;background:#fff;overflow:hidden}
.mxtb details.mxtb-gk>summary{list-style:none;cursor:pointer;display:flex;align-items:center;gap:10px;min-height:50px;box-sizing:border-box;padding:8px 44px 8px 14px;position:relative;font-size:16px;font-weight:700;line-height:1.25;color:#2d1b69}
.mxtb details.mxtb-gk>summary::-webkit-details-marker{display:none}
.mxtb details.mxtb-gk>summary::after{content:"";position:absolute;right:18px;top:50%;width:8px;height:8px;border-right:2px solid #7c4dff;border-bottom:2px solid #7c4dff;transform:translateY(-70%) rotate(45deg);transition:transform .15s}
.mxtb details.mxtb-gk[open]>summary::after{transform:translateY(-30%) rotate(-135deg)}
.mxtb details.mxtb-gk[open]>summary{background:#f5f1ff;border-bottom:1px solid rgba(124,77,255,.18)}
.mxtb details.mxtb-gk .gi{flex:none;font-size:18px;line-height:1}
.mxtb details.mxtb-gk .gn{flex:1;min-width:0}
.mxtb details.mxtb-gk .gz{flex:none;min-width:24px;height:24px;padding:0 8px;box-sizing:border-box;border-radius:999px;background:linear-gradient(135deg,#7c4dff,#4b2fd0);color:#fff;font-size:13px;line-height:24px;text-align:center}
.mxtb details.mxtb-gk .gz[hidden]{display:none}
.mxtb details.mxtb-gk>.mxtb-tg{padding:12px 14px 14px}
.mxtb .mxtb-x{-webkit-appearance:none;appearance:none;padding:7px 13px;border-radius:999px;border:0;background:linear-gradient(135deg,#7c4dff,#4b2fd0);color:#fff;font:inherit;font-size:14px;font-weight:700;cursor:pointer}
.mxtb .mxtb-kurz{padding:10px 14px;line-height:1.5}
.mxtb .mxtb-kurz details.mxtb-det{margin:4px 0 0}
.mxtb .mxtb-3{flex-wrap:nowrap;gap:6px;margin:0 0 4px}
.mxtb .mxtb-3 label{flex:1 1 0;min-width:0}
.mxtb .mxtb-3 span{display:flex;align-items:center;justify-content:center;width:100%;box-sizing:border-box;min-height:52px;padding:6px 4px;font-size:14px;line-height:1.2;border-radius:14px}
.mxtb .mxtb-pr{display:flex;flex-direction:column;gap:6px}
.mxtb .mxtb-pk{display:flex;align-items:center;gap:12px;min-height:48px;padding:0 14px;border-radius:14px;border:1px solid #b9a6f5;background:#fff;color:#14112b;margin:0;cursor:pointer;font-size:16px}
.mxtb .mxtb-pk input{width:22px;height:22px;accent-color:#7c4dff;flex:none}
.mxtb .mxtb-pc{display:flex;align-items:center;gap:8px;min-height:52px;padding:0 8px 0 14px;border-radius:14px;border:1px solid #b9a6f5;background:#fff;color:#14112b}
.mxtb .mxtb-pc.is-done{background:#e8f6ec;border-color:#7cc49a}
.mxtb .mxtb-pc.is-saved{box-shadow:0 0 0 2px rgba(124,77,255,.35)}
.mxtb .mxtb-pnm{flex:1;font-size:16px;color:#14112b}
.mxtb .mxtb-pz{font-size:15px;white-space:nowrap}
.mxtb .mxtb-pc button{-webkit-appearance:none;appearance:none;min-width:48px;height:40px;border-radius:12px;border:0;font:inherit;font-weight:800;cursor:pointer}
.mxtb .mxtb-pp{background:linear-gradient(135deg,#7c4dff,#4b2fd0);color:#fff}
.mxtb .mxtb-pm{background:#efe9ff;color:#4b2fd0}
.mxtb .mxtb-cnt{font-weight:600;font-size:14px;opacity:.75;margin-left:8px}
.mxtb .mxtb-mz{background:rgba(255,255,255,.55);border-radius:14px;padding:8px 10px;margin:8px 0}
.mxtb .mxtb-mzh{display:flex;align-items:center;justify-content:space-between;gap:8px;margin:0 0 6px}
.mxtb .mxtb-all{-webkit-appearance:none;appearance:none;border:1px solid #b9a6f5;background:#fff;color:#4b2fd0;border-radius:999px;padding:5px 14px;font:inherit;font-size:13px;font-weight:700;cursor:pointer}
.mxtb .mxtb-mzc .mxtb-ch{gap:6px}
.mxtb .mxtb-mzc .mxtb-ch span{padding:7px 12px;font-size:14px}
.mxtb details.mxtb-vk{border:1px solid rgba(124,77,255,.3);border-radius:16px;background:#efe9ff;margin:10px 0;padding:0 14px;color:#14112b}
.mxtb details.mxtb-vk[open]{padding-bottom:14px}
.mxtb details.mxtb-vk>summary{display:flex;align-items:flex-start;justify-content:space-between;gap:10px;padding:12px 0}
.mxtb .mxtb-vs{display:flex;flex-direction:column;gap:4px;min-width:0;text-align:left}
.mxtb .mxtb-vs b{font-size:17px}.mxtb .mxtb-vs small{font-size:14px;opacity:.8}
.mxtb .mxtb-vbs{display:flex;flex-wrap:wrap;gap:6px}
.mxtb .mxtb-vb{display:inline-block;padding:3px 10px;border-radius:999px;background:#fff;border:1px solid #b9a6f5;font-size:13px;font-weight:700}
.mxtb .mxtb-vx{font-size:14px;opacity:.85;line-height:1.4}
.mxtb details.mxtb-vk[open] .mxtb-vx{display:none}
.mxtb .mxtb-vt{margin:4px 0 10px;line-height:1.6;text-align:left}
.mxtb .mxtb-vz{margin:0 0 7px;line-height:1.5;font-size:15px;text-align:left}
.mxtb .mxtb-vz b{display:block;font-size:13px;color:#4b2fd0;text-transform:uppercase;letter-spacing:.03em}
.mxtb .mxtb-vtr{background:#fff;border:1px solid #b9a6f5;border-radius:12px;padding:8px 12px;margin:8px 0;font-size:15px;text-align:left}
.mxtb .mxtb-vtr p{margin:4px 0 0}
.mxtb .mxtb-tl{margin:18px 0 0}.mxtb .mxtb-tlh{margin:0 0 10px;font-size:18px;color:#2b1b6e}
.mxtb .mxtb-te{background:#efe9ff;border:1px solid rgba(124,77,255,.3);border-left:5px solid #7c4dff;border-radius:16px;padding:12px 14px;margin:0 0 12px;box-shadow:0 2px 6px rgba(60,30,140,.10);color:#14112b}
.mxtb .mxtb-tk2{display:flex;flex-wrap:wrap;align-items:center;gap:6px 8px;margin:0 0 6px;font-size:14px;color:#4b2fd0}
.mxtb .mxtb-tlb{display:inline-block;padding:2px 10px;border-radius:999px;background:#fff;border:1px solid #b9a6f5;font-size:12.5px;font-weight:700;color:#14112b}
.mxtb .mxtb-tt{margin:0 0 10px;line-height:1.6;font-size:16px;text-align:left;overflow-wrap:anywhere}
.mxtb .mxtb-ta{display:flex;flex-wrap:wrap;gap:8px;margin:10px 0 0}
.mxtb .mxtb-tb{-webkit-appearance:none;appearance:none;min-height:42px;padding:8px 16px;border-radius:999px;border:1px solid #b9a6f5;background:#fff;color:#4b2fd0;font:inherit;font-size:14px;font-weight:700;cursor:pointer}
.mxtb .mxtb-tbd{color:#b3261e;border-color:#e0a9a5}
.mxtb .mxtb-tq{flex-wrap:wrap;align-items:center;gap:8px;margin:10px 0 0;padding:10px 12px;border-radius:12px;background:#fff;border:1px solid #e0a9a5}.mxtb .mxtb-tq form{display:flex;flex-wrap:wrap;align-items:center;gap:8px;margin:0}.mxtb .mxtb-tq span{font-weight:700;font-size:14px}
.mxtb .mxtb-tf .mxal-c label{display:flex;align-items:center;gap:8px;margin:8px 0 0}

@media(max-width:600px){.mxtb .mxtb-ch span{padding:9px 13px}.mxtb .mxtb-mzc .mxtb-ch span{padding:7px 12px}.mxtb .mxtb-3 span{padding:6px 4px}}
</style>';
}


function mxtb_html( $uid ) {
	$v = isset( $_GET['v'] ) ? sanitize_key( wp_unslash( $_GET['v'] ) ) : 'heute';
	$meld = isset( $_GET['tm'] ) ? sanitize_key( wp_unslash( $_GET['tm'] ) ) : '';
	$m = array( 'ok' => 'Gespeichert. Nur du siehst diesen Eintrag.', 'weg' => 'Eintrag gelöscht.', 'txedit' => 'Eintrag geändert.', 'txweg' => 'Tagebuch-Eintrag gelöscht.',
		'einst' => 'Einstellungen gespeichert.', 'leer' => 'Bitte trage zuerst etwas ein.' );
	$h = mxtb_css() . '<div class="mxtb">';
	if ( isset( $m[ $meld ] ) ) { $h .= '<p class="' . ( 'leer' === $meld ? 'mxk-fehler' : 'mxk-msg' ) . '">' . esc_html( $m[ $meld ] ) . '</p>'; }
	$vh = '';
	if ( 'verlauf' === $v || 'muster' === $v ) { $v = 'muster'; $vh = mxtb_muster(); } elseif ( 'einst' === $v ) { $vh = mxtb_einstellungen(); } else { $v = ''; }
	return $h . mxtb_formular( $vh, $v ) . '</div>';
}

// $name = Feldname, $opt = Auswahl, $sel = gewählt, $art = chips | check | wahl
function mxtb_chips_html( $name, $opt, $sel, $art = 'chips' ) {
	if ( ! $opt ) { return '<p class="mxk-small">Noch keine Stichworte. Schreibe unten bei „Anderes“ etwas hinein oder lege sie in den Einstellungen an.</p>'; }
	$h = '<div class="' . ( 'check' === $art ? 'mxtb-chk' : 'mxtb-ch' ) . '">'; $radio = 'wahl' === $art;
	foreach ( $opt as $o ) {
		$h .= '<label><input type="' . ( $radio ? 'radio' : 'checkbox' ) . '" name="' . esc_attr( $name ) . ( $radio ? '' : '[]' )
			. '" value="' . esc_attr( $o ) . '"' . ( in_array( $o, (array) $sel, true ) ? ' checked' : '' ) . '>' . ( 'check' === $art ? '' : '<span>' )
			. esc_html( $o ) . ( 'check' === $art ? '' : '</span>' ) . '</label>';
	}
	return $h . '</div>';
}
function mxtb_anderes_html( $name ) {
	return '<input class="mxtb-an" type="text" name="' . esc_attr( $name ) . '" placeholder="Anderes hinzufügen (mit Komma trennen) …" maxlength="120" aria-label="Anderes hinzufügen">';
}
// Auswahl mit Kategorien: jede Kategorie ist eine zugeklappte Zeile (mit Zähler), gewählte Einträge stehen oben als kleine Chips (Tippen entfernt sie).
// Gleiche Feldnamen wie früher, das Speichern bleibt unverändert. Zähler und Chips pflegt das Skript dd() im Formular.
function mxtb_dd_html( $name, $opt, $sel, $an = '', $key = '' ) {
	$sel = (array) $sel;
	if ( '' === $key ) { $key = preg_replace( '/_(morgen|mittag|abend|ganz)$/', '', preg_replace( '/^f_/', '', $name ) ); }
	$tart = function_exists( 'mxtp_art_von' ) && function_exists( 'mxtp_form_html' ) ? mxtp_art_von( $key ) : ''; // seit 1.538.0: tippen statt Liste (modules/122-tippfeld.php)
	if ( '' !== $tart ) { return mxtp_form_html( $tart, $name, $sel ); }
	if ( ! $opt ) {
		return '<div class="mxtb-dd"><p class="mxk-small">Noch keine Stichworte, schreibe unten etwas hinein.</p>' . ( $an ? mxtb_anderes_html( $an ) : '' )
			. '</div>';
	}
	$n = 0; $i = 0; $chips = ''; $h = '';
	foreach ( mxtb_gruppiere( $key, $opt ) as $g ) {
		$in = '<div class="mxtb-tg">'; $gn = 0;
		foreach ( $g[2] as $o ) {
			$on = in_array( $o, $sel, true );
			if ( $on ) {
				$n++;
				$gn++;
				$chips .= '<button type="button" class="mxtb-x" data-i="' . (int) $i . '" aria-label="' . esc_attr( $o . ' entfernen' )
					. '">' . esc_html( $o ) . ' ×</button>';
			}
			$in .= '<label class="mxtb-tk"><input type="checkbox" name="' . esc_attr( $name ) . '[]" value="' . esc_attr( $o )
				. '"' . ( $on ? ' checked' : '' ) . '><span>' . esc_html( $o ) . '</span></label>';
			$i++;
		}
		$in .= '</div>';
		if ( '' === $g[0] && count( $g[2] ) <= 12 ) { $h .= $in; continue; } // kurze Liste ohne Kategorien bleibt offen
		$h .= '<details class="mxtb-gk"><summary><span class="gi">' . $g[1] . '</span><span class="gn">' . esc_html( '' !== $g[0] ? $g[0] : 'Auswählen' )
			. '</span><b class="gz"' . ( $gn ? '' : ' hidden' ) . '>' . (int) $gn . '</b></summary>' . $in . '</details>';
	}
	return '<div class="mxtb-dd"><p class="mxtb-cnt mxk-small">' . ( $n ? $n . ' gewählt' : 'Tippe eine Kategorie an (mehrere möglich)' )
		. '</p><div class="mxtb-sel">' . $chips . '</div>' . $h . ( $an ? mxtb_anderes_html( $an ) : '' ) . '</div>';
}
function mxtb_gf_std() { return mxtb_std_liste( 'gf_tags' ); }
function mxtb_slots() {
	return function_exists( 'mxtg_slots' ) ? mxtg_slots() : array( 'morgen' => array( 'Morgens', '🌅' ), 'mittag' => array( 'Mittags', '☀️' ),
		'abend' => array( 'Abends', '🌙' ) );
}
function mxtb_slot_nr( $sl ) { $i = array_search( $sl, array( 'morgen', 'mittag', 'abend', 'ganz' ), true ); return false === $i ? 0 : (int) $i; }
function mxtb_k_slot( $k ) { return 0 === (int) $k ? 'morgen' : ( 2 === (int) $k ? 'abend' : 'mittag' ); }
function mxtb_mittel_heim( $zk ) {
	$m = array( 'vorfrueh' => 'morgen', 'frueh' => 'morgen', 'zw1' => 'morgen', 'mittag' => 'mittag', 'zw2' => 'mittag', 'abendbrot' => 'abend',
		'abends' => 'abend', 'nacht' => 'abend' );
	return $m[ $zk ] ?? 'morgen';
}
function mxtb_abschn( $titel, $inhalt, $zus = '' ) {
	return '<details class="mxtb-det mxtb-slot"><summary>' . $titel . ( '' !== $zus ? '<small>' . esc_html( $zus )
		. '</small>' : '' ) . '</summary><div class="mxtb-sb">' . $inhalt . '</div></details>';
}
// Einträge (Mahlzeiten, Sport) einer Tageszeit zählen
function mxtb_n_slot( $f, $key, $sl, $std ) {
	$n = 0;
	foreach ( (array) ( $f[ $key ] ?? array() ) as $i => $z ) {
		if ( ! is_array( $z ) ) {
			continue;
		}
		$es = $z['z'] ?? ( 'ern_m' === $key ? mxtb_k_slot( $z['k'] ?? $i ) : $std );
		if ( 'ganz' === $sl || $es === $sl ) {
			$n++;
		}
	}
	return $n;
}

// Abschnitt Stimmung, Energie, Gefühle (in jeder Tageszeit; „Ganzer Tag“ hat eine eigene Auswahl)
function mxtb_sec_stim( $d, $x, $sl ) {
	static $js = false; $f = (array) ( $x['f'] ?? array() ); $ganz = 'ganz' === $sl; $uid = get_current_user_id();
	$sm = array( 1 => '😞 Schwer', 2 => '🙁 Mau', 3 => '😐 Okay', 4 => '🙂 Gut', 5 => '😄 Super' ); $lst = mxtb_liste( 'gf_tags', mxtb_gf_std() );
	if ( $ganz ) {
		$cur = (int) ( $f['st_ganz'] ?? 0 );
	} else {
		$g = function_exists( 'mxtg_daten' ) ? mxtg_daten( $uid ) : array();
		$cur = isset( $g[ $d ]['c'][ $sl ]['s'] ) ? (int) $g[ $d ]['c'][ $sl ]['s'] : 0;
	}
	$en = (int) ( $f[ 'en_' . $sl ] ?? 0 ); $gf = (array) ( $f[ 'gf_' . $sl ] ?? array() );
	$h = '<div data-mxbsw data-n="' . esc_attr( wp_create_nonce( 'mxtg' ) ) . '" data-u="' . esc_url( function_exists( 'mxtg_post_url' ) ? mxtg_post_url() : '' )
		. '" data-tag="' . esc_attr( $d ) . '"><div class="mxtb-2"><div><label class="mxtb-l">Stimmung</label><select '
		. ( $ganz ? 'name="st_ganz"' : 'data-mxbs="' . esc_attr( $sl ) . '"' ) . '><option value="0">–</option>';
	foreach ( $sm as $n => $l ) { $h .= '<option value="' . $n . '"' . ( $cur === $n ? ' selected' : '' ) . '>' . esc_html( $l ) . '</option>'; }
	$h .= '</select></div><div><label class="mxtb-l">Energie (1 leer, 5 voll)</label><select name="en_' . esc_attr( $sl ) . '"><option value="0">–</option>';
	for ( $n = 1; $n <= 5; $n++ ) { $h .= '<option value="' . $n . '"' . ( $en === $n ? ' selected' : '' ) . '>' . $n . '</option>'; }
	$h .= '</select></div></div><label class="mxtb-l">Gefühle</label>' . mxtb_dd_html( 'f_gf_' . $sl, $lst, $gf, 'an_gf_' . $sl, 'gf_tags' ) . '</div>';
	if ( ! $js ) {
		$js = true;
		$h .= '<script>document.addEventListener("change",function(e){var s=e.target;if(!s.getAttribute||!s.getAttribute("data-mxbs"))return;var w=s.closest("[data-mxbsw]");if(!w||!s.value||s.value==="0")return;var f=new FormData();f.append("mxtg_fe","1");f.append("mxtg_a","checkin");f.append("ajax","1");f.append("_mxtg",w.getAttribute("data-n"));f.append("slot",s.getAttribute("data-mxbs"));f.append("stimmung",s.value);f.append("tag",w.getAttribute("data-tag"));fetch(w.getAttribute("data-u"),{method:"POST",body:f,credentials:"same-origin"})});</script>';
	}
	$z = array();
	if ( $cur ) {
		$z[] = $sm[ $cur ];
	}
	if ( $en ) {
		$z[] = 'Energie ' . $en;
	}
	if ( $gf ) {
		$z[] = 1 === count( $gf ) ? '1 Gefühl' : count( $gf ) . ' Gefühle';
	}
	return array( mxtb_abschn( '🙂 Stimmung, Energie, Gefühle', $h, implode( ' · ', $z ) ), (bool) $z );
}
function mxtb_sec_bez( $f, $s, $sl ) {
	$bs = mxtb_bausteine();
	$bf = $bs['beziehung'][3];
	$mehr = array( 'be_koerper', 'be_ich', 'be_ich_tags', 'be_partner', 'be_partner_tags', 'be_notiz' );
	$hb = '';
	$hm = '';
	$zb = array();
	foreach ( $bf as $fk => $fl ) {
		$v = $f[ $fk . '_' . $sl ] ?? null;
		if ( 'be_stim' === $fk ) {
			$o = '<option value="0">–</option>';
			foreach ( array( 1 => '1 · schwer', 2 => '2', 3 => '3 · ganz okay', 4 => '4', 5 => '5 · wunderbar' ) as $n => $l ) {
				$o .= '<option value="' . $n . '"' . ( (int) $v === $n ? ' selected' : '' ) . '>' . esc_html( $l ) . '</option>';
			}
			$hb .= '<label class="mxtb-l">Wie fühlt sich die Beziehung gerade an?</label><select name="f_' . esc_attr( $fk
				. '_' . $sl ) . '">' . $o . '</select>';
			if ( ! empty( $v ) ) {
				$zb[] = 'Gefühl ' . (int) $v . '/5';
			}
			continue;
		}
		$fh = mxtb_feld_html( $fk . '_' . $sl, $fl[0], $fl[1], mxtb_liste( $fk, $fl[2] ?? array(), $s ), $v );
		if ( 'be_gedanken' === $fk ) { $hb .= $fh; if ( ! empty( $v ) ) { $zb[] = count( (array) $v ) . ' Stichworte'; } } else { $hm .= $fh; }
	}
	return array( mxtb_abschn( '💞 Beziehung', $hb . '<details class="mxtb-det"><summary>＋ Genauer, wenn du magst</summary>'
		. $hm . '</details>', implode( ' · ', $zb ) ), (bool) $zb );
}
function mxtb_sec_koerper( $f, $s, $sl ) {
	$b = mxtb_bausteine()['koerper'][3]; $o = ''; $zu = array(); $hat = false;
	if ( in_array( $sl, array( 'morgen', 'ganz' ), true ) ) {
		foreach ( array( 'ko_schlaf', 'ko_dauer', 'ko_genug' ) as $k ) {
			$fl = $b[ $k ];
			$o .= mxtb_feld_html( $k, $fl[0], $fl[1], mxtb_liste( $k, $fl[2] ?? array(), $s ), $f[ $k ] ?? null );
		}
		if ( ! empty( $f['ko_schlaf'] ) || ! empty( $f['ko_dauer'] ) ) { $zu[] = 'Schlaf'; $hat = true; }
	}
	foreach ( array( 'ko_gesamt', 'ko_besch', 'ko_frei' ) as $k ) {
		$fl = $b[ $k ];
		$v = $f[ $k . '_' . $sl ] ?? null;
		if ( 'ko_gesamt' === $k ) {
			$op = '<option value="0">–</option>';
			foreach ( array( 1 => '1 · gar nicht gut', 2 => '2', 3 => '3 · mittel', 4 => '4', 5 => '5 · sehr gut' ) as $n => $l ) {
				$op .= '<option value="' . $n . '"' . ( (int) $v === $n ? ' selected' : '' ) . '>' . esc_html( $l ) . '</option>';
			}
			$o .= '<label class="mxtb-l">Wie fühlt sich mein Körper gesamt an?</label><select name="f_' . esc_attr( $k . '_'
				. $sl ) . '">' . $op . '</select>';
			if ( ! empty( $v ) ) {
				$hat = true;
				$zu[] = 'Körper ' . (int) $v . '/5';
			}
			continue;
		}
		$o .= mxtb_feld_html( $k . '_' . $sl, $fl[0], $fl[1], mxtb_liste( $k, $fl[2] ?? array(), $s ), $v );
		if ( ! empty( $v ) ) {
			$hat = true;
			$zu[] = 'ko_gesamt' === $k ? 'Körper ' . (int) $v . '/5' : ( 'ko_besch' === $k ? count( (array) $v ) . ' Beschwerden' : 'Notiz' );
		}
	}
	return array( mxtb_abschn( '🫀 Körper', $o, implode( ' · ', $zu ) ), $hat );
}
function mxtb_sec_dank( $f, $sl ) {
	$v = (string) ( $f[ 'da_text_' . $sl ] ?? '' ); $b = mxtb_bausteine()['dank'][3]['da_text'];
	$zl = array(); foreach ( preg_split( '/\r?\n/', $v ) as $l ) { $l = trim( preg_replace( '/^[–\-•]\s*/u', '', trim( $l ) ) ); if ( '' !== $l ) { $zl[] = $l; } }
	$li = '';
	foreach ( $zl as $l ) {
		$li .= '<li><span>' . esc_html( $l ) . '</span><button type="button" class="mxtb-dx" aria-label="Entfernen">×</button></li>';
	}
	$in = '<div class="mxtb-dk"><label class="mxtb-l">' . esc_html( $b[1] ) . '</label><textarea class="mxtb-dkn" rows="2" maxlength="600" placeholder="Zum Beispiel: Die Sonne heute Morgen …"></textarea><button type="button" class="mxk-btn mxtb-dkb">＋ Eintragen</button><ul class="mxtb-dkl">'
		. $li . '</ul><textarea name="f_da_text_' . esc_attr( $sl ) . '" class="mxtb-dkh" style="display:none" tabindex="-1" aria-hidden="true">'
		. esc_textarea( implode( "\n", $zl ) ) . '</textarea></div>';
	return array( mxtb_abschn( '🌟 Lichtblicke und Dankbarkeit', $in, $zl ? count( $zl ) . ( 1 === count( $zl ) ? ' eingetragen' : ' eingetragen' ) : '' ),
		(bool) $zl );
}
function mxtb_sec_ern( $f, $s, $sl ) {
	$b = mxtb_bausteine()['ernaehrung'][3]; $n = mxtb_n_slot( $f, 'ern_m', $sl, 'mittag' );
	return array( mxtb_abschn( '🥗 Ernährung', mxtb_meals_html( $f, mxtb_liste( 'ern_tags', $b['ern_tags'][2], $s ), $sl ), $n ? ( 1 === $n ? '1 Eintrag' : $n
		. ' Einträge' ) : '' ), (bool) $n );
}
function mxtb_sec_sport( $f, $s, $sl ) {
	$b = mxtb_bausteine()['sport'][3]; $n = mxtb_n_slot( $f, 'sp_m', $sl, 'mittag' );
	return array( mxtb_abschn( '🏃 Sport', mxtb_sport_html( $f, mxtb_liste( 'sp_art', $b['sp_art'][2], $s ), $sl ), $n ? ( 1 === $n ? '1 Eintrag' : $n
		. ' Einträge' ) : '' ), (bool) $n );
}
function mxtb_sec_mittel( $f, $s, $sl ) {
	$keys = array(); foreach ( array_keys( mxtb_zeiten() ) as $zk ) { if ( 'ganz' === $sl || mxtb_mittel_heim( $zk ) === $sl ) { $keys[] = $zk; } }
	$mz = (array) ( $f['mi_z'] ?? array() ); $n = 0; foreach ( $keys as $zk ) { $n += count( (array) ( $mz[ $zk ] ?? array() ) ); }
	return array( mxtb_abschn( '💊 Supplemente', mxtb_mittel_html( $f, $s, $keys ), $n ? $n . ' genommen' : '' ), (bool) $n );
}
function mxtb_sec_zyklus( $d, $x, $s ) {
	$bid = 'zyklus'; $o = '';
		$ph = mxtb_phase( $d, $s );
		$pn = mxtb_phasen();
		$ist_start = in_array( $d, $s['zyk'], true );
		$ist_ende = in_array( $d, $s['pe'], true );
		$ist_ov = in_array( $d, $s['ov'], true );
		$ist_in = in_array( $d, $s['in'], true );
		$mehr = '<details class="mxtb-det"><summary>ⓘ Mehr dazu</summary><p class="mxk-small" style="margin:6px 0 0">'
			. ( $ph ? mxtb_zyklus_text( $ph ) . '<br>' . esc_html( mxtb_zyklus_basis( $ph ) ) . ' ' : '' ) . 'Frühere Perioden und Eisprünge kannst du über „Tag davor“ oder das Datum nachtragen. Je mehr du einträgst, desto genauer wird die Zykluslänge berechnet.</p></details>';
		$o .= '<input type="hidden" name="zyk_form" value="1">' . ( $ph ? '' : '<div class="mxtb-info mxtb-kurz">Trage den ersten Tag deiner Periode ein, dann erscheinen Zyklustag und Phase.</div>' )
			. '<div class="mxtb-ch mxtb-3"><label><input type="checkbox" name="zyk_start" value="1"' . ( $ist_start ? ' checked' : '' )
				. '><span>Periode gestartet</span></label>'
			. '<label><input type="checkbox" name="zyk_ende" value="1"' . ( $ist_ende ? ' checked' : '' ) . '><span>Periode vorbei</span></label>'
			. '<label><input type="checkbox" name="zyk_ov" value="1"' . ( $ist_ov ? ' checked' : '' ) . '><span>Eisprung</span></label></div>'
			. '<div class="mxtb-ch mxtb-3"><label><input type="checkbox" name="zyk_in" value="1"' . ( $ist_in ? ' checked' : '' )
				. '><span>Intim gewesen</span></label></div>';
	$ph = mxtb_phase( $d, $s ); $hat = mxtb_hat_daten( 'zyklus', $x, $s, $d );
	return array( mxtb_abschn( '🌙 Zyklus', $o, $ph ? 'Zyklustag ' . (int) $ph['tag'] : '' ), $hat );
}
function mxtb_sec_praxis( $f, $s, $d, $x ) {
	$b = mxtb_bausteine()['praxis'][3];
	return array( mxtb_abschn( '✅ Tägliche Praxis', mxtb_praxis_html( $f, $s, mxtb_liste( 'pr_tun', $b['pr_tun'][2], $s ), $d ), '' ),
		mxtb_hat_daten( 'praxis', $x, $s, $d ) );
}
// Inhalt einer Karte: morgen, mittag, abend, ganz (alles in einem) oder daily (nur Tägliche Praxis)
// Essen & Mittel in einem Bereich (includes/essen-mittel.php). Angezeigt wird nur die Fassung für den ganzen Tag, die anderen Tageszeiten liefern nur, ob etwas eingetragen ist.
function mxtb_sec_em( $f, $s, $sl, $d ) {
	$ern = mxtb_ein( 'ernaehrung', $s ); $mit = mxtb_ein( 'mittel', $s ) && $s['mz'];
	$n = $ern ? mxtb_n_slot( $f, 'ern_m', $sl, 'mittag' ) : 0; $nm = 0;
	if ( $mit ) { foreach ( array_keys( mxtb_zeiten() ) as $zk ) { if ( 'ganz' === $sl || mxtb_mittel_heim( $zk ) === $sl ) { $nm += count( (array) ( $f['mi_z'][ $zk ] ?? array() ) ); } } }
	return array( '', (bool) ( $n || $nm ) ); // der Bereich hat seine eigene Kachel oben in der Leiste (mxtb_formular), hier zählt nur, ob etwas eingetragen ist
}
function mxtb_pane_parts( $sl, $d, $x, $s ) {
	$f = (array) ( $x['f'] ?? array() ); $r = array();
	if ( 'daily' === $sl ) {
		$b = mxtb_bausteine()['praxis'][3];
		$r['daily'] = array( '<div class="mxtb-sb mxtb-direkt">' . mxtb_praxis_html( $f, $s, mxtb_liste( 'pr_tun', $b['pr_tun'][2], $s ),
			$d ) . '</div>', mxtb_hat_daten( 'praxis', $x, $s, $d ) );
	}
	else {
		$r['stim'] = mxtb_sec_stim( $d, $x, $sl );
		if ( mxtb_ein( 'beziehung', $s ) ) { $r['bez'] = mxtb_sec_bez( $f, $s, $sl ); }
		if ( mxtb_ein( 'koerper', $s ) ) { $r['koerper'] = mxtb_sec_koerper( $f, $s, $sl ); }
		if ( mxtb_ein( 'dank', $s ) ) { $r['dank'] = mxtb_sec_dank( $f, $sl ); }
		$em_e = mxtb_ein( 'ernaehrung', $s ); $em_m = mxtb_ein( 'mittel', $s ) && $s['mz'];
		if ( $em_e || $em_m ) { $r[ $em_e ? 'ern' : 'mittel' ] = mxtb_sec_em( $f, $s, $sl, $d ); }
		if ( mxtb_ein( 'sport', $s ) ) { $r['sport'] = mxtb_sec_sport( $f, $s, $sl ); }
		if ( mxtb_ein( 'praxis', $s ) && 'ganz' === $sl ) { $r['praxis'] = mxtb_sec_praxis( $f, $s, $d, $x ); }
		if ( in_array( $sl, array( 'abend', 'ganz' ), true ) ) {
			foreach ( $s['eigene'] as $ei ) {
				$k = 'e_' . $ei['id'];
				$hv = ! empty( $f[ $k ] );
				$r[ $k ] = array( mxtb_abschn( '✨ ' . esc_html( $ei['name'] ), mxtb_dd_html( 'f_' . $k, $ei['opt'], $f[ $k ] ?? array(), 'an_'
					. $k ), $hv ? 'eingetragen' : '' ), $hv );
			}
		}
	}
	foreach ( $r as $k => $z ) { $r[ $k ][0] = preg_replace( '/(<details\b[^>]*?)\sopen(?=[\s>])/', '$1', $z[0] ); }
	return $r;
}
function mxtb_pane_inner( $sl, $d, $x, $s ) {
	$o = ''; $hat = false; foreach ( mxtb_pane_parts( $sl, $d, $x, $s ) as $z ) { $o .= $z[0]; if ( $z[1] ) { $hat = true; } }
	return array( $o, $hat );
}
// Eine gemeinsame Eintragen-Ansicht: jeder Bereich hat sein eigenes Drop-down (Allgemein / Morgens / Mittags / Abends)
function mxtb_mix_html( $teile, $offen = false ) {
	if ( empty( $teile['ganz'] ) ) { return ''; }
	$nm = array( 'ganz' => '1x am Tag eintragen', 'mittag' => 'Tagsüber', 'abend' => 'Abends' ); $o = ''; $reihe = array();
	foreach ( array_keys( $teile['ganz'] ) as $k ) {
		if ( in_array( $k, array( 'praxis', 'ern', 'mittel' ), true ) && '' === (string) $teile['ganz'][ $k ][0] ) { continue; }
		if ( 'praxis' === $k ) { continue; }
		$reihe[ $k ] = in_array( $k, array( 'ern', 'sport', 'mittel' ), true ) ? array( 'ganz' ) : array_values( array_filter( array( 'ganz',
			'morgen', 'mittag', 'abend' ), function ( $sk ) use ( $teile, $k ) {
			return isset( $teile[ $sk ][ $k ] );
		} ) );
	}
	// Ein Zeitpunkt für alles: vorgewählt ist der erste Zeitpunkt, zu dem schon etwas eingetragen ist (● zeigt, wo Einträge liegen). Ernährung, Sport und Mittel haben ihre Zeiten in der Karte.
	$hat = array();
	foreach ( $reihe as $k => $vars ) {
		if ( count( $vars ) < 2 ) {
			continue;
		}
		foreach ( $vars as $sk ) {
			if ( ! empty( $teile[ $sk ][ $k ][1] ) ) {
				$hat[ $sk ] = true;
			}
		}
	}
	$cur = 'ganz'; foreach ( array( 'ganz', 'morgen', 'mittag', 'abend' ) as $sk ) { if ( ! empty( $hat[ $sk ] ) ) { $cur = $sk; break; } }
	$sel = '<p class="mxtb-mst mxtb-mg"><label for="mxtb-gz">🕐 Zeitpunkt</label><select id="mxtb-gz" class="mxtb-gsel" aria-label="Zeitpunkt wählen für alle Bereiche">';
	foreach ( $nm as $sk => $l ) {
		$sel .= '<option value="' . esc_attr( $sk ) . '"' . ( $sk === $cur ? ' selected' : '' ) . '>' . esc_html( $l
			. ( ! empty( $hat[ $sk ] ) ? ' ●' : '' ) ) . '</option>';
	}
	$sel .= '</select></p>';
	foreach ( $reihe as $k => $vars ) {
		if ( count( $vars ) < 2 ) { $o .= '<div class="mxtb-ms"><div class="mxtb-mv" data-sl="ganz">' . $teile['ganz'][ $k ][0] . '</div></div>'; continue; }
		$zeig = in_array( $cur, $vars, true ) ? $cur : 'ganz'; $v = '';
		foreach ( $vars as $sk ) {
			$v .= '<div class="mxtb-mv" data-sl="' . esc_attr( $sk ) . '"' . ( $sk === $zeig ? '' : ' style="display:none"' )
				. '>' . $teile[ $sk ][ $k ][0] . '</div>';
		}
		$o .= '<div class="mxtb-ms">' . $v . '</div>';
	}
	$o = $sel . $o;
	$css = '<style>.mxtb .mxtb-ms{background:rgba(255,255,255,.6)!important;border:1px solid #b9a6f5!important;border-radius:18px!important;padding:6px 12px 12px!important;margin:0 0 18px!important;box-shadow:0 2px 6px rgba(60,30,140,.10)}.mxtb .mxtb-ms>.mxtb-mst{margin:6px 0 4px}.mxtb .mxtb-ms details.mxtb-slot{margin-top:6px!important}.mxtb .mxtb-dk textarea.mxtb-dkn{width:100%!important;min-height:64px}.mxtb .mxtb-dk .mxtb-dkb{display:block!important;width:100%!important;margin:8px 0 0!important;padding:12px 16px!important;border:0!important;border-radius:999px!important;background:linear-gradient(135deg,#7c4dff,#4b2fd0)!important;color:#fff!important;font-weight:700!important;font-size:16px!important;box-shadow:none!important;cursor:pointer}.mxtb .mxtb-dk ul.mxtb-dkl{list-style:none!important;margin:12px 0 0!important;padding:0!important;width:100%!important}.mxtb .mxtb-dk ul.mxtb-dkl li{display:flex!important;align-items:flex-start;gap:8px;width:100%!important;box-sizing:border-box;list-style:none!important;margin:0 0 6px!important;padding:9px 12px!important;border-radius:12px;background:#f1ecff;color:#2b1b6e;font-size:15px;line-height:1.4;text-align:left!important}.mxtb .mxtb-dk ul.mxtb-dkl li::before,.mxtb .mxtb-dk ul.mxtb-dkl li::marker{content:none!important}.mxtb .mxtb-dk ul.mxtb-dkl li span{display:block!important;flex:1 1 auto!important;min-width:0!important;width:auto!important;margin:0!important;text-align:left!important;white-space:pre-wrap;overflow-wrap:anywhere;word-break:normal}.mxtb .mxtb-dk ul.mxtb-dkl li .mxtb-dx{flex:none!important;width:auto!important;border:0!important;background:transparent!important;color:#7c4dff!important;font-size:22px;line-height:1;padding:0 4px!important;margin:0!important;cursor:pointer;box-shadow:none!important;min-height:0!important}.mxtb-mst{display:flex;align-items:center;gap:8px;margin:14px 0 4px}.mxtb-mst label{font-weight:700;font-size:13px;color:#4b2fd0;flex:none}.mxtb-mst select{flex:1;max-width:220px;font-size:16px;min-height:38px;border:1px solid #b9a6f5;border-radius:10px;padding:4px 8px;background:#fff}.mxtb .mxtb-mg{margin:0 0 14px;padding:10px 14px;border-radius:16px;background:#efe9ff;border:1px solid #b9a6f5}.mxtb .mxtb-mg label{font-size:15px;font-weight:800;color:#2d1b69;white-space:nowrap}.mxtb .mxtb-mg select{max-width:none;min-height:44px;font-size:16px;font-weight:700}</style>';
	$js = '<script>(function(){if(window.mxtbMs)return;window.mxtbMs=1;var RE=/_(morgen|mittag|abend|ganz)(\\[\\])?$/,PR=["morgen","ganz","abend","mittag"];function ap(sec){var gs=document.getElementById("mxtb-gz"),sel=sec.querySelector(".mxtb-msel"),vis=gs?gs.value:(sel?sel.value:"ganz"),vs=[],i,j,k;for(i=0;i<sec.children.length;i++){if(sec.children[i].classList.contains("mxtb-mv"))vs.push(sec.children[i])}var has=vs.some(function(v){return v.getAttribute("data-sl")===vis});if(!has)vis="ganz";var g={};vs.forEach(function(v){var sl=v.getAttribute("data-sl");v.style.display=sl===vis?"":"none";v.querySelectorAll("input,select,textarea").forEach(function(e){if(!e.name||RE.test(e.name))return;(g[e.name]=g[e.name]||{});(g[e.name][sl]=g[e.name][sl]||[]).push(e)})});for(k in g){var pick=g[k][vis]?vis:"";if(!pick){for(j=0;j<PR.length;j++){if(g[k][PR[j]]){pick=PR[j];break}}}for(j in g[k]){g[k][j].forEach(function(e){e.disabled=j!==pick})}}}function all(){document.querySelectorAll(".mxtb-ms").forEach(ap)}all();function sy(bx){var it=[];bx.querySelectorAll(".mxtb-dkl li span").forEach(function(x){it.push(x.textContent)});bx.querySelector(".mxtb-dkh").value=it.join("\\n")}function ad(bx){var ta=bx.querySelector(".mxtb-dkn"),t=ta.value.trim();if(!t)return false;var li=document.createElement("li"),sp=document.createElement("span"),x=document.createElement("button");sp.textContent=t;x.type="button";x.className="mxtb-dx";x.setAttribute("aria-label","Entfernen");x.textContent="×";li.appendChild(sp);li.appendChild(x);bx.querySelector(".mxtb-dkl").insertBefore(li,bx.querySelector(".mxtb-dkl").firstChild);ta.value="";sy(bx);return true}function sv(bt){var f=document.getElementById("mxtb-form");if(!f||!window.fetch||!window.FormData)return;var fd=new FormData(f);fd.set("ajax","1");fd["delete"]("txn");fd["delete"]("alma_tx");fd["delete"]("luna_tx");fetch(f.getAttribute("action"),{method:"POST",body:fd,credentials:"same-origin"}).then(function(){if(bt){var o=bt.getAttribute("data-t")||bt.textContent;bt.setAttribute("data-t",o);bt.textContent="✓ Gespeichert";setTimeout(function(){bt.textContent=o},1400)}})["catch"](function(){})}document.addEventListener("click",function(e){var t=e.target;if(!t.closest)return;var b=t.closest(".mxtb-dkb");if(b){e.preventDefault();var bx=b.closest(".mxtb-dk");ad(bx);sv(b);return}var x=t.closest(".mxtb-dx");if(x){e.preventDefault();var bx2=x.closest(".mxtb-dk");x.closest("li").remove();sy(bx2);sv(null)}});document.addEventListener("submit",function(e){document.querySelectorAll(".mxtb-dk").forEach(ad)},true);document.addEventListener("change",function(e){var t=e.target;if(t&&t.id==="mxtb-gz"){sv(null);all()}else if(t&&t.classList&&t.classList.contains("mxtb-msel")){ap(t.closest(".mxtb-ms"))}})})();</script>';
	return $css . '<div class="mxtb-pn mxtb-b mxtb-mix" data-p="log" style="display:' . ( $offen ? 'block' : 'none' ) . ';margin-top:14px">' . $o . '</div>' . $js;
}
function mxtb_skala_html( $name, $val, $labels = null ) {
	$h = '<div class="mxtb-ch">';
	for ( $i = 1; $i <= 5; $i++ ) {
		$h .= '<label><input type="radio" name="' . esc_attr( $name ) . '" value="' . $i . '"' . ( (int) $val === $i ? ' checked' : '' )
			. '><span>' . ( $labels ? $labels[ $i - 1 ] : $i ) . '</span></label>';
	}
	return $h . '</div>';
}

// Häkchen „Mit Alma teilen“ und „Mit Luna teilen“ (für alle; neue Einträge bekommen die Voreinstellung aus den Einstellungen)
function mxtb_teilen_html( $na, $nl, $da, $x, $was, $typ = 'tagebuch' ) {
	if ( ! function_exists( 'mxtr_teilen_zeile' ) ) { return ''; }
	$al = $da ? ! empty( $x['alma'] ) : mxtr_teilen_std( 'alma', $typ ); $lu = $da ? ! empty( $x['luna'] ) : mxtr_teilen_std( 'luna', $typ );
	return mxtr_teilen_css() . '<div class="mxk-small mxal-c">' . mxtr_teilen_zeile( $na, $al, 'Alma', $was, mxtr_alma_ok() )
		. mxtr_teilen_zeile( $nl, $lu, 'Luna', $was, mxtr_luna_ok() ) . '</div>';
}

function mxtb_p() { return sanitize_key( wp_unslash( $_POST['p'] ?? '' ) ); }
// Empfehlungen unter dem Speichern-Knopf: nur die Karte des gerade geöffneten Bausteins, Intimität nur bei gesetztem Haken
function mxtb_empf_unten( $ids ) {
	if ( ! function_exists( 'mxem_karte' ) ) { return ''; }
	$sp = array( 'tag' => 'tagebuch', 'morgen' => 'stimmung', 'mittag' => 'stimmung', 'abend' => 'stimmung', 'ganz' => 'stimmung', 'daily' => 'praxis' ); $o = '';
	usort( $ids, function ( $a, $b ) { return ( 'tag' === $a ? 1 : 0 ) <=> ( 'tag' === $b ? 1 : 0 ); } );
	foreach ( $ids as $bid ) {
		$fuer = $bid; if ( false !== strpos( $bid, '@' ) ) { list( $bid, $fuer ) = explode( '@', $bid, 2 ); }
		$c = mxem_karte( $sp[ $bid ] ?? $bid );
		if ( '' !== $c ) {
			$o .= '<div class="mxem-lb" data-for="' . esc_attr( $fuer ) . '" style="display:none">' . $c . '</div>';
		}
		if ( 'zyklus' === $bid ) {
			$c = mxem_karte( 'intimitaet' );
			if ( '' !== $c ) {
				$o .= '<div class="mxem-lb" data-for="' . esc_attr( $fuer ) . '" data-cond="zyk_in" style="display:none">'
					. $c . '</div>';
			}
		}
	}
	if ( '' === $o ) { return ''; }
	return '<div id="mxem-lbw">' . $o . '</div><script>(function(){function sync(){var pn={};document.querySelectorAll(".mxtb-pn[data-p]").forEach(function(p){pn[p.getAttribute("data-p")]=getComputedStyle(p).display!=="none"});var z=0;document.querySelectorAll(".mxem-lb").forEach(function(c){var on=!!pn[c.getAttribute("data-for")],cd=c.getAttribute("data-cond");if(on&&cd){var i=document.querySelector("input[name="+cd+"]");on=!!(i&&i.checked)}if(on&&z>=1)on=false;if(on)z++;c.style.display=on?"block":"none"})}document.addEventListener("click",function(){setTimeout(sync,0)});document.addEventListener("change",sync);sync()})();</script>';
}
function mxtb_formular( $vh = '', $v = '' ) {
	$s = mxtb_set(); $e = mxtb_eintraege(); $d = mxtb_datum( $_GET['d'] ?? '' ); $x = isset( $e[ $d ] ) ? $e[ $d ] : array(); $f = $x['f'] ?? array();
	$heute = wp_date( 'Y-m-d' );
	$gestern = wp_date( 'Y-m-d', strtotime( $d . ' 12:00' ) - DAY_IN_SECONDS );
	$morgen = wp_date( 'Y-m-d', strtotime( $d . ' 12:00' ) + DAY_IN_SECONDS );
	$wt = date_i18n( 'D, j. F Y', strtotime( $d . ' 12:00' ) );
	$st = ( $d === $heute ? 'Heute' : ( $d === wp_date( 'Y-m-d', strtotime( $heute . ' 12:00' ) - DAY_IN_SECONDS ) ? 'Gestern' : '' ) )
		. ( $x ? ( $d === $heute || $d === wp_date( 'Y-m-d', strtotime( $heute . ' 12:00' ) - DAY_IN_SECONDS ) ? ' · ' : '' )
		. '✓ schon eingetragen' : '' );
	$h = '<div class="mxtb-kopf"><div class="mxtb-k1"><b>🔒 Logbuch</b><span>Nur für dich</span></div>'
		. '<div class="mxtb-k2"><a class="p" href="' . esc_url( mxtb_url( array( 'd' => $gestern ) ) ) . '" aria-label="Tag davor">‹</a>'
		. '<label class="mxtb-dp"><b>' . esc_html( $wt ) . '</b>' . ( '' !== $st ? '<i>' . esc_html( $st ) . '</i>' : '' )
			. '<input type="date" value="' . esc_attr( $d ) . '" max="' . esc_attr( $heute ) . '" aria-label="Datum wählen" onchange="if(this.value){location.href=\''
			. esc_js( mxtb_url() ) . ( false === strpos( mxtb_url(), '?' ) ? '?' : '&' ) . 'd=\'+this.value}"></label>'
		. ( $d < $heute ? '<a class="p" href="' . esc_url( mxtb_url( array( 'd' => $morgen ) ) ) . '" aria-label="Tag danach">›</a>' : '<span class="p off">›</span>' )
			. '</div>';
	$h .= '@@KACHELN@@';
	$h .= '<form method="post" id="mxtb-form" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxtb_save">'
		. wp_nonce_field( 'mxtb', '_wpnonce', true, false ) . '<input type="hidden" name="d" value="' . esc_attr( $d )
		. '">';
	$tagpane = '<div class="mxtb-pn mxtb-a mxtb-bar" data-p="tag" style="display:none;margin-top:14px"><label class="mxtb-l mxtb-bh" for="mxtb-tx">📓 Mein Tagebucheintrag: Was ist heute da?</label><div class="mxtb-bb"><p class="mxk-small" style="margin:0 0 6px">Ganz klassisch: Schreib so, wie du es magst, ein Satz oder eine ganze Seite. Nach dem Speichern steht dein Eintrag unten drunter, und das Feld ist wieder frei für Neues. Alles Weitere ist freiwillig.</p><textarea id="mxtb-tx" name="txn" style="min-height:220px;width:100%" placeholder="Liebes Tagebuch …"></textarea>'
		. mxtb_teilen_html( 'alma_tx', 'luna_tx', true, array( 'alma' => 1, 'luna' => 1 ), 'Diesen Tagebucheintrag' )
		. '<p id="mxtb-save-tag" class="mxtb-sv" style="margin:12px 0 0"><button class="mxk-btn">Speichern</button></p></div></div>';
	$emp_b = array(); $dl = ''; $irgendwas = false; $kach = array(); $pan = ''; $modus = 'm'; $teile = array();
	$reihe = array( 'mittag' => mxtb_slots()['mittag'], 'abend' => mxtb_slots()['abend'] );
	if ( mxtb_ein( 'praxis', $s ) ) { $reihe['daily'] = array( 'Daily', '✅' ); }
	$reihe['ganz'] = array( 'Ganzer Tag', '⭐' );
	foreach ( $reihe as $sk => $st ) {
		if ( 'daily' === $sk ) {
			$r = mxtb_pane_inner( $sk, $d, $x, $s );
			if ( $r[1] ) {
				$irgendwas = true;
			}
			$dl = '<div class="mxtb-pn mxtb-b mxtb-dl" data-p="daily"><h3>✅ Daily: Tägliche Praxis</h3>' . $r[0] . '</div>';
			$emp_b[] = $sk;
			continue;
		}
		$teile[ $sk ] = mxtb_pane_parts( $sk, $d, $x, $s ); foreach ( $teile[ $sk ] as $z ) { if ( $z[1] ) { $irgendwas = true; } }
		$emp_b[] = $sk;
	}
	$p0 = isset( $_GET['p'] ) ? sanitize_key( wp_unslash( $_GET['p'] ) ) : '';
	$kach[] = array( 'tag', '📓', 'Tagebuch', ! empty( $x['tx'] ) );
	$log_hat = false; foreach ( $teile as $tz ) { foreach ( $tz as $zk1 => $z ) { if ( $z[1] && ! in_array( $zk1, array( 'ern', 'mittel' ), true ) ) { $log_hat = true; } } }
	$kach[] = array( 'log', '📋', 'Check In', $log_hat );
	// Essen & Supplemente: eigene Kachel in der Leiste, eigener Bereich darunter
	$espane = ''; $es_e = mxtb_ein( 'ernaehrung', $s ); $es_m = mxtb_ein( 'mittel', $s );
	if ( $es_e || $es_m ) {
		$kach[] = array( 'essen', $es_e ? '🍽️' : '💊', $es_e ? 'Ernährung' : 'Supplemente', ( $es_e && ! empty( $f['ern_m'] ) ) || ( $es_m && ! empty( $f['mi_z'] ) ) );
		$espane = '<div class="mxtb-pn mxtb-b mxtb-es" data-p="essen" style="display:none;margin-top:14px">' . mxes_html( $f, $s, $d ) . '</div>';
	}
	if ( '' !== $dl ) { $kach[] = array( 'daily', '✅', 'Daily', function_exists( 'mxtb_hat_daten' ) && mxtb_hat_daten( 'praxis', $x, $s, $d ) ); }
	$zypane = '';
	if ( mxtb_ein( 'zyklus', $s ) ) {
		$kach[] = array( 'zyklus', '🌙', 'Zyklus', mxtb_hat_daten( 'zyklus', $x, $s, $d ) );
		$zypane = '<div class="mxtb-pn mxtb-b" data-p="zyklus" style="display:none;margin-top:14px">' . mxtb_zyklus_pane( $d, $s )
			. '</div>';
	}
	if ( '' !== $p0 && ! in_array( $p0, array_column( $kach, 0 ), true ) ) { $p0 = ''; } if ( '' === $p0 ) { $p0 = 'tag'; } if ( '' !== $v ) { $p0 = ''; }
	$pan = mxtb_mix_html( $teile, 'log' === $p0 );
	$dl = str_replace( 'class="mxtb-pn mxtb-b mxtb-dl" data-p="daily"', 'class="mxtb-pn mxtb-b mxtb-dl" data-p="daily" style="display:'
		. ( 'daily' === $p0 ? 'block' : 'none' ) . '"', $dl );
	if ( 'tag' === $p0 ) { $tagpane = str_replace( 'data-p="tag" style="display:none;', 'data-p="tag" style="display:block;', $tagpane ); }
	if ( 'zyklus' === $p0 ) { $zypane = str_replace( 'style="display:none;margin-top:14px"', 'style="display:block;margin-top:14px"', $zypane ); }
	if ( 'essen' === $p0 ) { $espane = str_replace( 'data-p="essen" style="display:none;', 'data-p="essen" style="display:block;', $espane ); }
	if ( mxtb_ein( 'zyklus', $s ) ) { array_unshift( $emp_b, 'zyklus@morgen', 'zyklus@ganz' ); } $emp_b[] = 'tag';
	$h .= $pan . $espane . $zypane;
	$h .= '<div class="mxtb-wrap">' . $dl .str_replace( 'display:none;margin-top:14px', 'display:none;margin:0', $tagpane )
		. '<p id="mxtb-save" class="mxtb-sv" style="margin:0;display:' . ( '' === $v && 'tag' !== $p0 ? 'block' : 'none' ) . '"><button class="mxk-btn">Speichern</button></p></div>';
	$kg = '<div class="mxtb-kg" id="mxtb-kg" data-n="' . ( count( $kach ) + 2 ) . '" style="--n:' . ( count( $kach ) + 2 ) . '">';
	foreach ( $kach as $kk ) {
		if ( 'ganz' === $kk[0] ) {
			$kg .= '<button type="button" class="mxtb-k mxtb-g' . ( $kk[0] === $p0 ? ' on' : '' ) . '" data-p="ganz"><i class="ic">⭐</i><span>Ganzer Tag</span>'
				. ( $kk[3] ? '<i class="mxtb-dot" title="Für diesen Tag eingetragen"></i>' : '' ) . '</button>';
			continue;
		}
		$kg .= '<button type="button" class="mxtb-k' . ( $kk[0] === $p0 ? ' on' : '' ) . '" data-p="' . esc_attr( $kk[0] )
			. '"><i class="ic">' . $kk[1] . '</i><span>' . esc_html( $kk[2] ) . '</span>' . ( $kk[3] ? '<i class="mxtb-dot" title="Für diesen Tag eingetragen"></i>' : '' )
			. '</button>';
	}
	$kg .= '<div class="mxtb-sm">';
	foreach ( array( 'muster' => '📊 Auswertung', 'einst' => '⚙️ Einstellung' ) as $vk => $vx ) {
		$kg .= '<button type="button" class="mxtb-k v mxtb-s' . ( $vk === $v ? ' on' : '' ) . '" data-v="' . $vk . '" data-u="'
			. esc_url( mxtb_url( array( 'v' => $vk ) ) ) . '"><i class="ic">' . esc_html( mb_substr( $vx, 0, 1 ) ) . '</i><span>' . esc_html( trim( mb_substr( $vx, 1 ) ) ) . '</span></button>';
	}
	$kg .= '</div>';
	$kg .= '</div></div><div class="mxk-card" id="mxtb-fc" style="display:' . ( '' === $v ? 'block' : 'none' ) . '">';
	$h = str_replace( '@@KACHELN@@', $kg, $h );
	$h = str_replace( 'data-p="' . $p0 . '" style="display:none"', 'data-p="' . $p0 . '" style="display:block"', $h );
	$h .= '<input type="hidden" name="mo" id="mxtb-mo" value="' . $modus . '"><input type="hidden" name="p" id="mxtb-p" value="'
		. esc_attr( $p0 ) . '">' . '</form>' . mxtb_tx_liste( $d, $x, $p0 ) . mxtb_empf_unten( $emp_b ) . '</div><div id="mxtb-vp" style="display:'
		. ( '' === $v ? 'none' : 'block' ) . '"><div id="mxtb-vpin">' . $vh . '</div></div>';
	$h .= '<script>(function(){var g=document.getElementById("mxtb-kg");if(!g)return;var fc=document.getElementById("mxtb-fc"),vp=document.getElementById("mxtb-vp"),vi=document.getElementById("mxtb-vpin"),sv=document.getElementById("mxtb-save"),pi=document.getElementById("mxtb-p");'
		. 'function modus(m){var mo=document.getElementById("mxtb-mo");if(mo)mo.value=m;document.querySelectorAll(".mxtb-pn[data-m]").forEach(function(x){var dis=x.getAttribute("data-m")!==m;x.querySelectorAll("input,select,textarea").forEach(function(i){i.disabled=dis})})}modus("'
			. $modus . '");'
		. 'function zu(){var tl=document.getElementById("mxtb-tl");if(tl)tl.style.display="none";g.querySelectorAll(".mxtb-k").forEach(function(x){x.classList.remove("on")});fc.style.display="block";sv.style.display="block";vp.style.display="none";document.querySelectorAll(".mxtb-pn").forEach(function(x){if(true)x.style.display="none"})}'
		. 'function pane(p){var b=g.querySelector("[data-p=\\""+p+"\\"]"),was=b.classList.contains("on");zu();if(was)return;b.classList.add("on");fc.style.display="block";sv.style.display=p==="tag"?"none":"block";var tl=document.getElementById("mxtb-tl");if(tl)tl.style.display=p==="tag"?"block":"none";var n=document.querySelector(".mxtb-pn[data-p=\\""+p+"\\"]");if(n){n.style.display="block";var mm=n.getAttribute("data-m");if(mm)modus(mm)}if(pi)pi.value=p}'
		. 'function view(v){var b=g.querySelector("[data-v=\\""+v+"\\"]"),was=b.classList.contains("on");zu();if(was)return;b.classList.add("on");fc.style.display="none";sv.style.display="none";vp.style.display="block";vi.innerHTML="<p class=\\"mxk-small\\">Lädt …</p>";var u=b.getAttribute("data-u");fetch(u,{credentials:"same-origin"}).then(function(r){return r.text()}).then(function(t){var d=new DOMParser().parseFromString(t,"text/html"),n=d.getElementById("mxtb-vpin");if(!n){location.href=u;return}vi.innerHTML=n.innerHTML;vi.querySelectorAll("script").forEach(function(s){var c=document.createElement("script");c.text=s.text;s.replaceWith(c)})}).catch(function(){location.href=u})}'
		. 'g.addEventListener("click",function(e){var b=e.target.closest?e.target.closest(".mxtb-k"):null;if(!b)return;if(b.hasAttribute("data-p"))pane(b.getAttribute("data-p"));else view(b.getAttribute("data-v"))})})();</script>';
	$h .= '<script>(function(){var kv=document.getElementById("mxtb-kv"),v=document.getElementById("mxtb-voll");if(kv&&v){var m='
		. ( $irgendwas ? '"voll"' : 'null' ) . ';if(!m){try{m=localStorage.getItem("mxtbm")}catch(e){}}if(m!=="voll")m="kurz";function set(x){v.style.display=x==="voll"?"block":"none";kv.querySelectorAll("button").forEach(function(b){b.classList.toggle("on",b.getAttribute("data-m")===x)});try{localStorage.setItem("mxtbm",x)}catch(e){}}set(m);kv.addEventListener("click",function(e){var b=e.target.closest("button[data-m]");if(b)set(b.getAttribute("data-m"))})}'
		. 'var p=document.getElementById("mxtb-plus"),t=document.getElementById("mxtb-tpl"),w=document.getElementById("mxtb-trs");if(p&&t&&w){p.addEventListener("click",function(){var n=parseInt(p.getAttribute("data-n"),10)||1,d=document.createElement("div");d.innerHTML=t.innerHTML.replace(/__I__/g,n);while(d.firstChild)w.appendChild(d.firstChild);p.setAttribute("data-n",n+1)})}'
		. 'function dd(w){var c=w.querySelectorAll(".mxtb-tk input"),n=0,i,t=w.querySelector(".mxtb-cnt"),s=w.querySelector(".mxtb-sel");if(s)s.textContent="";for(i=0;i<c.length;i++){if(c[i].checked){n++;if(s){var b=document.createElement("button");b.type="button";b.className="mxtb-x";b.setAttribute("data-i",i);b.setAttribute("aria-label",c[i].value+" entfernen");b.textContent=c[i].value+" ×";s.appendChild(b)}}}if(t)t.textContent=n?n+" gewählt":"Tippe eine Kategorie an (mehrere möglich)";w.querySelectorAll("details.mxtb-gk").forEach(function(d){var k=d.querySelectorAll(".mxtb-tk input:checked").length,z=d.querySelector(".gz");if(z){z.textContent=k;z.hidden=!k}})}'
		. 'function mc(){var e=document.getElementById("mxtb-mcnt");if(!e)return;var a=document.querySelectorAll("input[name^=\'mz[\']"),n=0,i;for(i=0;i<a.length;i++){if(a[i].checked)n++}e.textContent=n+"/"+a.length+" genommen"}'
		. 'var st;function sv(r){var f=document.getElementById("mxtb-form");if(!f||!window.fetch||!window.FormData)return;clearTimeout(st);st=setTimeout(function(){var fd=new FormData(f);fd["delete"]("txn");fd["delete"]("alma_tx");fd["delete"]("luna_tx");fetch(f.getAttribute("action"),{method:"POST",body:fd,credentials:"same-origin"}).then(function(x){if(x&&r){r.classList.add("is-saved");setTimeout(function(){r.classList.remove("is-saved")},1200)}})["catch"](function(){})},700)}'
		. 'document.addEventListener("submit",function(e){var f=e.target;if(!f||!f.closest||!window.fetch||!window.FormData)return;var haupt=f.id==="mxtb-form",li=!haupt&&!!f.closest("#mxtb-tl");if(!haupt&&!li)return;e.preventDefault();var bt=haupt?(function(){var a=f.querySelector("#mxtb-save-tag"),b=f.querySelector("#mxtb-save button");return a&&a.offsetParent?a.querySelector("button"):b})():f.querySelector("button:not([type=button])"),fd=new FormData(f);fd.set("ajax","1");if(bt)bt.disabled=true;'
		. 'function frei(){if(bt)bt.disabled=false}function nachricht(t,fe){var sp=document.getElementById("mxtb-save-tag");if(!sp||!sp.offsetParent)sp=document.getElementById("mxtb-save");var m=document.getElementById("mxtb-ok");if(!sp)return;if(!m){m=document.createElement("span");m.id="mxtb-ok";m.setAttribute("role","status");m.style.cssText="margin-left:12px;font-weight:600";sp.appendChild(m)}m.className=fe?"mxk-fehler":"mxk-msg";m.textContent=t;clearTimeout(m._t);m._t=setTimeout(function(){m.textContent=""},5000)}'
		. 'fetch(f.getAttribute("action"),{method:"POST",body:fd,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){frei();if(!j||!j.tm){location.href=location.href;return}'
		. 'var T={ok:"Gespeichert. Nur du siehst diesen Eintrag.",txedit:"Eintrag geändert.",txweg:"Tagebuch-Eintrag gelöscht.",leer:"Bitte trage zuerst etwas ein."};if(T[j.tm])nachricht(T[j.tm],j.tm==="leer");if(j.tm==="leer")return;'
		. 'if(j.tl){var d=document.createElement("div");d.innerHTML=j.tl;var alt=document.getElementById("mxtb-tl"),neu=d.firstElementChild;if(alt&&neu){alt.replaceWith(neu);var sc=d.querySelector("script");if(sc){var c=document.createElement("script");c.text=sc.text;neu.after(c)}}if(haupt){var t=document.getElementById("mxtb-tx");if(t)t.value="";["alma_tx","luna_tx"].forEach(function(n){var k=f.querySelector("[name="+n+"]");if(k)k.checked=false})}}'
		. '})["catch"](function(){frei();f.submit()})});'
		. 'document.addEventListener("change",function(e){var w=e.target.closest?e.target.closest(".mxtb-dd"):null;if(w)dd(w);if(e.target.name&&e.target.name.indexOf("mz[")===0)mc()});'
		. 'document.addEventListener("click",function(e){var t=e.target;if(!t.closest)return;var x=t.closest(".mxtb-x");if(x){var w=x.closest(".mxtb-dd"),c=w.querySelectorAll(".mxtb-tk input"),i=parseInt(x.getAttribute("data-i"),10);if(c[i]){c[i].checked=false;c[i].dispatchEvent(new Event("change",{bubbles:true}))}return}'
		. 'var a=t.closest(".mxtb-all");if(a){var m=a.closest(".mxtb-mz"),k=m.querySelectorAll("input[type=checkbox]"),all=true,j;for(j=0;j<k.length;j++){if(!k[j].checked)all=false}for(j=0;j<k.length;j++){k[j].checked=!all}mc();return}'
		. 'var p=t.closest(".mxtb-pc button");if(p){var r=p.closest(".mxtb-pc"),v=r.querySelector("input"),g=parseInt(r.getAttribute("data-g"),10)||1,n=(parseInt(v.value,10)||0)+parseInt(p.getAttribute("data-d"),10);if(n<0)n=0;v.value=n;r.querySelector(".mxtb-pz").innerHTML="<b>"+n+"</b>/"+g+(n>=g?" ✓":"");if(n>=g){r.classList.add("is-done")}else{r.classList.remove("is-done")}sv(r)}});'
		. 'document.addEventListener("toggle",function(e){var d=e.target;if(!d||!d.classList||!d.classList.contains("mxtb-gk")||!d.open)return;var w=d.closest(".mxtb-dd");if(!w)return;w.querySelectorAll("details.mxtb-gk[open]").forEach(function(o){if(o!==d)o.open=false})},true);'
		. 'var ws=document.querySelectorAll(".mxtb-dd"),q;for(q=0;q<ws.length;q++){dd(ws[q])}mc();'
		. 'document.addEventListener("mousedown",function(e){var l=e.target.closest?e.target.closest(".mxtb-ch label"):null;if(!l)return;var r=l.querySelector("input[type=radio]");if(r)r.setAttribute("data-was",r.checked?"1":"")});'
		. 'document.addEventListener("click",function(e){var r=e.target;if(r&&r.matches&&r.matches(".mxtb-ch input[type=radio]")&&r.getAttribute("data-was")==="1"){r.checked=false;r.setAttribute("data-was","")}});})();</script>';
	return $h;
}
function mxtb_num_feld( $name, $label, $v, $ph ) {
	return '<label class="mxtb-nf"><span>' . esc_html( $label ) . '</span><input type="number" inputmode="decimal" min="0" step="any" name="'
		. esc_attr( $name ) . '" value="' . esc_attr( '' === (string) $v ? '' : (string) $v ) . '" placeholder="' . esc_attr( $ph )
		. '"></label>';
}
function mxtb_meal_block( $j, $k, $x, $tags, $rl, $zz = '' ) {
	$x += array( 'tx' => '', 't' => array(), 'r' => array(), 'kc' => '', 'kh' => '', 'ep' => '', 'fe' => '', 'xp' => array(), 'xk' => array(),
		'xu' => array(), 'xf' => array(), 'xs' => array() );
	$p = 'ml[' . $j . ']';
	$vorl = '__K__' === $k;
	$snack = ( ! $vorl && 3 === (int) $k );
	$nm = $vorl ? '__N__' : ( mxtb_mahlzeiten()[ (int) $k ] ?? 'Mahlzeit' ); $kv = $vorl ? '__K__' : (int) $k;
	// Mahlzeit und Snack: jedes Lebensmittel einzeln mit Menge (Nährwerte werden daraus berechnet), dazu Vorlagen für wiederkehrende Mahlzeiten
	$nl = mxlm_block_html( $p, $x, mxlm_vorlagen() );
	$tx1 = '';
	return '<div class="mxtb-ml" data-meal="' . ( $vorl ? '__M__' : ( $snack ? '0' : '1' ) ) . '"><div class="mxtb-mlk"><b class="mxtb-mn">'
		. esc_html( $nm ) . '</b><button type="button" class="mxtb-mlx" aria-label="Entfernen">×</button></div><input type="hidden" class="mxtb-kv" name="'
		. $p . '[k]" value="' . $kv . '"><input type="hidden" name="' . $p . '[z]" value="' . esc_attr( $zz ) . '">'
		. $tx1
		. '<div class="mxtb-nsl">' . $nl . '</div>'
		. '<details class="mxtb-det"><summary>Stichworte zu dieser Mahlzeit</summary>' . mxtb_chips_html( $p . '[t]', $tags, $x['t'] )
			. mxtb_anderes_html( $p . '[an]' ) . '</details>'
		. '<details class="mxtb-det"><summary>Wie hat mein Körper darauf reagiert?</summary>' . mxtb_dd_html( $p . '[r]', $rl, $x['r'], $p
			. '[ran]', 'ern_reakt' ) . '</details>'
		. '<details class="mxtb-det"><summary>Nährwerte selbst eintragen (freiwillig)</summary><div class="mxtb-nw">' . mxtb_num_feld( $p
			. '[kc]', 'kcal', $x['kc'], '' ) . mxtb_num_feld( $p . '[kh]', 'Kohlenhydrate (g)', $x['kh'], '' ) . mxtb_num_feld( $p
			. '[ep]', 'Eiweiß (g)', $x['ep'], '' ) . mxtb_num_feld( $p . '[fe]', 'Fett (g)', $x['fe'], '' ) . '</div></details></div>';
}
function mxtb_meals_html( $f, $tags, $sl = 'mittag' ) {
	$m = isset( $f['ern_m'] ) && is_array( $f['ern_m'] ) ? $f['ern_m'] : array();
	$def = mxtb_bausteine()['ernaehrung'][3];
	$rl = mxtb_liste( 'ern_reakt', $def['ern_reakt'][2] );
	$ganz = 'ganz' === $sl; $zn = $ganz ? '' : $sl; $base = 100 * mxtb_slot_nr( $sl ); $sid = esc_attr( $sl );
	$o = mxlm_kopf_html() . '<div id="mxtb-mls-' . $sid . '">'; $j = 0;
	foreach ( $m as $i => $z ) {
		if ( ! is_array( $z ) ) { continue; } $kk = isset( $z['k'] ) ? (int) $z['k'] : (int) $i; $es = $z['z'] ?? mxtb_k_slot( $kk );
		if ( ! $ganz && $es !== $sl ) { continue; }
		$o .= mxtb_meal_block( $base + $j++, $kk, $z, $tags, $rl, $es );
	}
	$o .= '</div><template id="mxtb-mlt-' . $sid . '">' . mxtb_meal_block( '__J__', '__K__', array(), $tags, $rl, $zn )
		. '</template><p class="mxtb-mla"><button type="button" class="mxk-btn mxk-btn2" id="mxtb-mlplus-' . $sid . '" data-n="'
		. ( $base + $j ) . '" data-m="1">＋ Mahlzeit</button> <button type="button" class="mxk-btn mxk-btn2" id="mxtb-mlsn-'
		. $sid . '" data-m="0">＋ Snack</button></p>'
		. '<script>(function(){var t=document.getElementById("mxtb-mlt-' . $sid . '"),w=document.getElementById("mxtb-mls-'
			. $sid . '"),b=document.getElementById("mxtb-mlplus-' . $sid . '"),c=document.getElementById("mxtb-mlsn-' . $sid
			. '");if(!b||!t||!w||!c)return;'
		. 'function ren(){var a=document.querySelectorAll(".mxtb-ml[data-meal]"),i,n=0,m,x,k;for(i=0;i<a.length;i++){m=a[i].getAttribute("data-meal")==="1";x=a[i].querySelector(".mxtb-mn");k=a[i].querySelector(".mxtb-kv");if(m){n++;if(x)x.textContent="Mahlzeit "+n;if(k)k.value=Math.min(n-1,2)}else{if(x)x.textContent="Snack";if(k)k.value=3}}}'
		. 'function add(bt){var n=parseInt(b.getAttribute("data-n"),10)||0,m=bt.getAttribute("data-m"),d=document.createElement("div");d.innerHTML=t.innerHTML.replace(/__J__/g,n).replace(/__K__/g,m==="1"?0:3).replace(/__M__/g,m).replace(/__N__/g,m==="1"?"Mahlzeit":"Snack");var e=d.firstElementChild;if(m!=="1"){var q=e.querySelector(".mxtb-nl");if(q)q.remove()}else{var q2=e.querySelector(".mxtb-tx1");if(q2)q2.remove()}w.appendChild(e);b.setAttribute("data-n",n+1);ren();var i=e.querySelector("input[type=text]");if(i)i.focus()}'
		. 'b.addEventListener("click",function(){add(b)});c.addEventListener("click",function(){add(c)});'
		. 'w.addEventListener("click",function(e){var x=e.target.closest(".mxtb-mlx");if(x){var m=x.closest(".mxtb-ml");if(m){m.remove();ren()}}});ren();document.addEventListener("DOMContentLoaded",ren)})();</script>';
	if ( in_array( $sl, array( 'morgen', 'ganz' ), true ) ) {
		$o .= mxtb_feld_html( 'ern_fasten', 'wahl', 'Intermittierendes Fasten', mxtb_liste( 'ern_fasten', $def['ern_fasten'][2] ), $f['ern_fasten'] ?? null );
	}
	$o .= mxlm_tag_details( mxtb_datum( wp_unslash( $_GET['d'] ?? '' ) ) ); // ganz unten in der Ernährung
	return $o;
}
function mxtb_sport_block( $j, $x, $zz = '' ) {
	$x += array( 'a' => '', 'm' => '', 'kc' => '', 'nt' => '' ); $p = 'sp[' . $j . ']';
	return '<div class="mxtb-ml"><div class="mxtb-mlk"><b>Sport</b><button type="button" class="mxtb-mlx" aria-label="Entfernen">×</button></div><input type="hidden" name="'
		. $p . '[z]" value="' . esc_attr( $zz ) . '">'
		. '<label class="mxtb-l">Welche Art?</label><input type="text" list="mxtb-spl" name="' . $p . '[a]" value="'
			. esc_attr( $x['a'] ) . '" maxlength="60" placeholder="z. B. Laufen" autocomplete="off">'
		. '<div class="mxtb-nw">' . mxtb_num_feld( $p . '[m]', 'Wie lange (Min.)', $x['m'], '' ) . mxtb_num_feld( $p
			. '[kc]', 'kcal (freiwillig)', $x['kc'], '' ) . '</div>'
		. '<input type="text" name="' . $p . '[nt]" value="' . esc_attr( $x['nt'] ) . '" maxlength="200" placeholder="Notiz (freiwillig)"></div>';
}
function mxtb_sport_html( $f, $arten, $sl = 'mittag' ) {
	$m = isset( $f['sp_m'] ) && is_array( $f['sp_m'] ) ? $f['sp_m'] : array();
	$ganz = 'ganz' === $sl;
	$zn = $ganz ? '' : $sl;
	$base = 100 * mxtb_slot_nr( $sl );
	$sid = esc_attr( $sl );
	$o = '<datalist id="mxtb-spl">'; foreach ( $arten as $a ) { $o .= '<option value="' . esc_attr( $a ) . '">'; }
	$o .= '</datalist><div id="mxtb-sps-' . $sid . '">'; $j = 0;
	foreach ( $m as $z ) {
		if ( ! is_array( $z ) ) {
			continue;
		}
		$es = $z['z'] ?? 'mittag';
		if ( ! $ganz && $es !== $sl ) {
			continue;
		}
		$o .= mxtb_sport_block( $base + $j++, $z, $es );
	}
	$o .= '</div><template id="mxtb-spt-' . $sid . '">' . mxtb_sport_block( '__J__', array(), $zn ) . '</template><p><button type="button" class="mxk-btn mxk-btn2" id="mxtb-spplus-'
		. $sid . '" data-n="' . ( $base + $j ) . '">＋ Sport eintragen</button></p>'
		. '<script>(function(){var b=document.getElementById("mxtb-spplus-' . $sid . '"),t=document.getElementById("mxtb-spt-'
			. $sid . '"),w=document.getElementById("mxtb-sps-' . $sid . '");if(!b||!t||!w)return;b.addEventListener("click",function(){var n=parseInt(b.getAttribute("data-n"),10)||0,d=document.createElement("div");d.innerHTML=t.innerHTML.replace(/__J__/g,n);var e=d.firstElementChild;w.appendChild(e);b.setAttribute("data-n",n+1);var i=e.querySelector("input[type=text]");if(i)i.focus()});w.addEventListener("click",function(e){var x=e.target.closest(".mxtb-mlx");if(x){var m=x.closest(".mxtb-ml");if(m)m.remove()}})})();</script>';
	return $o;
}
// Texte und Summen fuer Mahlzeiten und Sport (Verlauf, Export)
function mxtb_nw_text( $z ) {
	$o = array();
	foreach ( array( 'kc' => '%s kcal', 'kh' => 'KH %s g', 'ep' => 'Eiweiß %s g', 'fe' => 'Fett %s g' ) as $k => $fmt ) {
		if ( isset( $z[ $k ] ) && '' !== (string) $z[ $k ] && (float) $z[ $k ] > 0 ) {
			$o[] = sprintf( $fmt, number_format_i18n( (float) $z[ $k ], 0 ) );
		}
	}
	return implode( ', ', $o );
}
function mxtb_nw_summe( $m ) {
	$t = array( 'kc' => 0, 'kh' => 0, 'ep' => 0, 'fe' => 0 );
	foreach ( (array) $m as $z ) {
		foreach ( $t as $k => $v ) {
			$t[ $k ] += (float) ( $z[ $k ] ?? 0 );
		}
	}
	return array_sum( $t ) > 0 ? mxtb_nw_text( $t ) : '';
}
function mxtb_ml_name( $z, $i ) { return mxtb_mahlzeiten()[ isset( $z['k'] ) ? (int) $z['k'] : (int) $i ] ?? 'Mahlzeit'; }
function mxtb_sp_text( $z ) {
	$o = (string) ( $z['a'] ?? '' );
	if ( ! empty( $z['m'] ) ) {
		$o .= ' ' . (int) $z['m'] . ' Min.';
	}
	if ( ! empty( $z['kc'] ) ) {
		$o .= ', ' . number_format_i18n( (float) $z['kc'], 0 ) . ' kcal';
	}
	if ( ! empty( $z['nt'] ) ) {
		$o .= ' (' . $z['nt'] . ')';
	}
	return trim( $o );
}
// Praxis-Eintraege, deren Zahl automatisch aus dem jeweiligen Bereich (Zaehler) kommt
function mxtb_pr_auto_alle() {
	$o = array( 'meditation' => array( '🧘', 'Meditieren', array( 'meditieren', 'meditation' ) ), 'atem' => array( '🌬', 'Atmen', array( 'atmen',
		'atemübung', 'atemübungen' ) ), 'reality' => array( '👁', 'Reality Check', array( 'reality check', 'reality checks' ) ), 'bewusst' => array( '🌟',
		'Bewusst werden', array( 'bewusst werden', 'bewusst geworden' ) ), 'dankbarkeit' => array( '🙏', 'Dankbarkeit', array( 'dankbarkeit' ) ) );
	// Seit 1.839.0 keine Auswahl mehr: die Daily-Karte zeigt automatisch Meditation, Atmen und die Zähler, die in der Zähler-Karte an sind (Reality Check, Bewusst, Dankbarkeit, Intention, Tragender Satz)
	if ( function_exists( 'mxmr_iw_alle' ) ) { $o['x_int'] = array( '🎯', 'Intention für die Nacht', array() ); }
	if ( function_exists( 'mxen_satz_ziel' ) ) { $o['x_satz'] = array( '🌟', 'Tragender Satz', array() ); }
	return $o;
}
function mxtb_pr_auto( $s ) {
	$aus = function_exists( 'mxa_zk_aus' ) ? (array) mxa_zk_aus( get_current_user_id() ) : array(); $a = array( 'meditation', 'atem' );
	foreach ( array( 'reality', 'bewusst', 'dankbarkeit', 'x_int', 'x_satz' ) as $k ) { if ( ! isset( $aus[ $k ] ) ) { $a[] = $k; } }
	return array_values( array_intersect( array_keys( mxtb_pr_auto_alle() ), $a ) );
}
function mxtb_pr_auto_werte( $s, $d ) {
	$o = array(); if ( ! function_exists( 'mxz_c' ) || ! function_exists( 'mxz_summen' ) ) { return $o; } $uid = get_current_user_id();
	foreach ( mxtb_pr_auto( $s ) as $sl ) {
		if ( in_array( $sl, array( 'x_int', 'x_satz', 'bo_a', 'bo_s' ), true ) ) { // Zähler mit eigenem Speicher
			$a = mxtb_pr_auto_alle()[ $sl ]; $n = 0; $g = 1;
			if ( 'x_int' === $sl ) { $m = mxmr_iw_alle( $uid ); $n = (int) ( $m[ $d ] ?? 0 ); $g = function_exists( 'mxmr_iw_ziel' ) ? (int) mxmr_iw_ziel() : 10; }
			elseif ( 'x_satz' === $sl ) { $m = get_user_meta( $uid, 'mxen_satz_v', true ); $n = is_array( $m ) ? (int) ( $m[ $d ] ?? 0 ) : 0; $g = (int) mxen_satz_ziel(); }
			else { $z = (array) mxbo_zaehlen( mxbo_alle( $uid ), $d, $d ); $n = 'bo_a' === $sl ? (int) ( $z['a'] ?? 0 ) : (int) ( $z['rs'] ?? ( (int) ( $z['b'] ?? 0 ) + (int) ( $z['r'] ?? 0 ) + (int) ( $z['s'] ?? 0 ) + (int) ( $z['t'] ?? 0 ) ) ); $g = function_exists( 'mxbo_ziel' ) ? max( 1, (int) mxbo_ziel( 'bo_a' === $sl ? 'a' : 's', $uid ) ) : 1; }
			$o[ $sl ] = array( 'name' => $a[1], 'icon' => $a[0], 'n' => $n, 'g' => $g, 'min' => false );
			continue;
		}
		$c = mxz_c( $sl );
		if ( ! $c ) {
			continue;
		}
		$su = mxz_summen( $uid, $sl, 'a', $d );
		$n = (int) ( $su[ $d ] ?? 0 );
		$g = (int) mxz_ziel( $uid, $c );
		if ( 'minuten' === $c['art'] ) { $g = 0; } // Meditation und Atmen: kein Tagesziel, der Haken kommt ab einer Minute
		elseif ( $g < 1 ) { $g = 1; }
		$a = mxtb_pr_auto_alle()[ $sl ];
		$o[ $sl ] = array( 'name' => $a[1], 'icon' => $a[0], 'n' => $n, 'g' => $g, 'min' => 'minuten' === $c['art'] );
	}
	return $o;
}
function mxtb_pr_key( $nm ) { return substr( md5( (string) $nm ), 0, 8 ); }
// Tägliche Praxis: je Eintrag entweder zum Abhaken oder zum Hochzählen (Ziel pro Tag in den Einstellungen), bei erreichtem Ziel kommt der Haken von selbst
function mxtb_praxis_html( $f, $s, $liste, $d = '' ) {
	$sel = (array) ( $f['pr_tun'] ?? array() ); $cn = isset( $f['pr_n'] ) && is_array( $f['pr_n'] ) ? $f['pr_n'] : array(); $o = '<div class="mxtb-pr">';
	$d = $d ?: current_time( 'Y-m-d' ); $al = mxtb_pr_auto_alle(); $skip = array();
	foreach ( mxtb_pr_auto_werte( $s, $d ) as $sl => $w ) {
		$skip = array_merge( $skip, $al[ $sl ][2] ); $ok = $w['g'] > 0 ? $w['n'] >= $w['g'] : $w['n'] > 0;
		$o .= '<div class="mxtb-pc is-auto' . ( $ok ? ' is-done' : '' ) . '"><span class="mxtb-pnm">' . $w['icon'] . ' '
			. esc_html( $w['name'] ) . '</span><span class="mxtb-pz"><b>' . $w['n'] . '</b>' . ( $w['g'] > 0 ? '/' . $w['g'] : '' )
			. ( $w['min'] ? ' Min.' : '' ) . ( $ok ? ' ✓' : '' ) . '</span></div>';
	}
	foreach ( $liste as $nm ) {
		if ( in_array( mb_strtolower( $nm ), $skip, true ) ) { continue; }
		$g = (int) ( $s['prx'][ $nm ] ?? 0 );
		if ( $g >= 2 ) {
			$c = (int) ( $cn[ $nm ] ?? 0 ); $done = $c >= $g;
			$o .= '<div class="mxtb-pc' . ( $done ? ' is-done' : '' ) . '" data-g="' . $g . '"><span class="mxtb-pnm">'
				. esc_html( $nm ) . '</span><span class="mxtb-pz"><b>' . $c . '</b>/' . $g . ( $done ? ' ✓' : '' ) . '</span>'
				. '<button type="button" class="mxtb-pm" data-d="-1" aria-label="Eins weniger">−</button><button type="button" class="mxtb-pp" data-d="1" aria-label="Eins mehr">+1</button><input type="hidden" name="pr_n['
					. mxtb_pr_key( $nm ) . ']" value="' . $c . '"></div>';
		} else {
			$o .= '<label class="mxtb-pk"><input type="checkbox" name="f_pr_tun[]" value="' . esc_attr( $nm ) . '"' . ( in_array( $nm, $sel,
				true ) ? ' checked' : '' ) . '><span>' . esc_html( $nm ) . '</span></label>';
		}
	}
	return $o . '</div><details class="mxtb-det"><summary>＋ Neu hinzufügen</summary>' . mxtb_anderes_html( 'an_pr_tun' )
		. '</details><p class="mxk-small" style="margin:6px 0 0"><a href="' . esc_url( mxtb_url( array( 'v' => 'einst' ) ) )
		. '">Eigene Einträge bearbeiten</a></p>';
}
// Nahrungsergänzungen: pro Einnahmezeit eine kleine Karte mit kompakten Pillen, „alle“ hakt die ganze Zeit ab; im Titel steht, wie viele genommen wurden
function mxtb_mittel_zaehl( $f, $s ) {
	$mz = isset( $f['mi_z'] ) && is_array( $f['mi_z'] ) ? $f['mi_z'] : array(); $t = 0; $g = 0;
	foreach ( mxtb_zeiten() as $k => $nm ) {
		if ( ! in_array( $k, $s['mz'], true ) ) {
			continue;
		}
		$sel = (array) ( $mz[ $k ] ?? array() );
		$t += count( array_unique( array_merge( mxtb_mittel_liste( $k, $s ), $sel ) ) );
		$g += count( $sel );
	}
	return array( $g, $t );
}
function mxtb_mittel_html( $f, $s, $keys = null ) {
	$z = $s['mz']; $zt = mxtb_zeiten(); $mz = isset( $f['mi_z'] ) && is_array( $f['mi_z'] ) ? $f['mi_z'] : array(); $o = '';
	if ( ! $z ) {
		return '<p class="mxk-small">Wähle in den <a href="' . esc_url( mxtb_url( array( 'v' => 'einst' ) ) ) . '">Einstellungen</a> die Zeiten, zu denen du etwas nimmst.</p>';
	}
	foreach ( $zt as $k => $nm ) {
		if ( ! in_array( $k, $z, true ) || ( null !== $keys && ! in_array( $k, $keys, true ) ) ) { continue; }
		$sel = $mz[ $k ] ?? array(); $liste = array_values( array_unique( array_merge( mxtb_mittel_liste( $k, $s ), $sel ) ) );
		$o .= '<div class="mxtb-mz"><div class="mxtb-mzh"><b>' . esc_html( $nm ) . '</b>' . ( $liste ? '<button type="button" class="mxtb-all">alle</button>' : '' )
			. '</div>'
			. ( $liste ? '<div class="mxtb-mzc">' . mxtb_chips_html( 'mz[' . $k . ']', $liste, $sel ) . '</div>' : '' ) . mxlm_mn_html( $k, $sel, $f, $s )
			. '<details class="mxtb-det"><summary>＋ Neu zu dieser Zeit</summary>' . mxtb_anderes_html( 'mz_an[' . $k . ']' ) . '</details></div>';
	}
	$alle_mi = array(); foreach ( array_keys( $zt ) as $k ) { $alle_mi = array_merge( $alle_mi, mxtb_mittel_liste( $k, $s ), (array) ( $mz[ $k ] ?? array() ) ); }
	return $o . mxlm_kopf_html() . mxlm_inh_html( array_values( array_unique( array_filter( array_map( 'strval', $alle_mi ) ) ) ) );
}
function mxtb_feld_html( $k, $typ, $label, $opt, $val ) {
	if ( 'text' === $typ ) {
		return '<label class="mxtb-l" for="mxtb-' . esc_attr( $k ) . '">' . esc_html( $label ) . '</label><textarea id="mxtb-'
			. esc_attr( $k ) . '" name="f_' . esc_attr( $k ) . '">' . esc_textarea( (string) $val ) . '</textarea>';
	}
	if ( 'skala' === $typ ) { return '<label class="mxtb-l">' . esc_html( $label ) . '</label>' . mxtb_skala_html( 'f_' . $k, (int) $val ); }
	if ( 'chips' === $typ ) { return '<label class="mxtb-l">' . esc_html( $label ) . '</label>' . mxtb_dd_html( 'f_' . $k, $opt, (array) $val, 'an_' . $k ); }
	if ( 'check' === $typ ) {
		return '<label class="mxtb-l">' . esc_html( $label ) . '</label>' . mxtb_chips_html( 'f_' . $k, $opt, (array) $val, 'check' )
			. mxtb_anderes_html( 'an_' . $k );
	}
	if ( 'wahl' === $typ && 'ko_dauer' === $k && is_string( $val ) && '' !== $val && ! in_array( $val, (array) $opt, true ) ) { $opt = array_merge( array( $val ), (array) $opt ); } // alte Angabe bleibt wählbar
	if ( 'wahl' === $typ ) { return '<label class="mxtb-l">' . esc_html( $label ) . '</label>' . mxtb_chips_html( 'f_' . $k, $opt, (array) $val, 'wahl' ); }
	return '';
}

// ---------------------------------------------------------------------------
// Speichern, Löschen, Einstellungen, Export
// ---------------------------------------------------------------------------
function mxtb_post_ok() { if ( ! mxtb_ok() ) { wp_die( 'Kein Zugriff.' ); } check_admin_referer( 'mxtb' ); }
function mxtb_back( $a = array(), $anker = '' ) { wp_safe_redirect( mxtb_url( $a ) . $anker ); exit; }
// Speichern des Tages: Mit ajax=1 (Browser-Skript) kommt nur eine kleine Antwort zurück, ohne Seitenwechsel. Ohne ajax=1 bleibt alles wie vorher (Weiterleitung).
function mxtb_save_fertig( $d, $tm, $a, $anker = '', $mit_liste = false ) {
	if ( empty( $_POST['ajax'] ) ) { mxtb_back( $a, $anker ); }
	$e = mxtb_eintraege(); $o = array( 'tm' => $tm );
	if ( $mit_liste ) { $o['tl'] = mxtb_tx_liste( $d, $e[ $d ] ?? array(), mxtb_p() ); }
	wp_send_json( $o );
}
function mxtb_post_text( $v ) { return trim( sanitize_textarea_field( wp_unslash( (string) $v ) ) ); }
// neue Wörter in eine Liste der Einstellungen aufnehmen (dauerhaft als Auswahl)
function mxtb_liste_erweitern( &$s, $key, $aktuell, $neu ) {
	if ( ! $neu ) {
		return;
	}
	$s['l'][ $key ] = array_slice( array_values( array_unique( array_merge( $aktuell, $neu ) ) ), 0, mxtb_liste_max( $key ) );
}

// Mahlzeiten und Mittel aus dem Formular lesen: gemeinsam genutzt vom Speichern des ganzen Tages und vom selbsttätigen Speichern in „Essen & Mittel“
function mxtb_save_ern( &$x, &$s, $fe ) {
	if ( mxtb_ein( 'ernaehrung', $s ) ) {
		$liste = $fe['ern_tags'][2] ?? array(); $m = array(); $alle = array(); $leer = true; $nw = array(); $lr = mxtb_liste( 'ern_reakt',
			$fe['ern_reakt'][2] ?? array() ); $nwr = array(); $alle_r = array();
		$mlp = isset( $_POST['ml'] ) && is_array( $_POST['ml'] ) ? array_slice( $_POST['ml'], 0, 40, true ) : array();
		$zahl = function ( $v, $mx ) {
			$v = str_replace( ',', '.', trim( (string) wp_unslash( $v ) ) ); if ( '' === $v || ! is_numeric( $v ) ) {
				return '';
			}
			$v = round( max( 0, min( $mx, (float) $v ) ), 1 ); return $v > 0 ? $v : '';
		};
		$nm_k = array(); $sn = 0;
		foreach ( $mlp as $z ) {
			if ( ! is_array( $z ) ) { continue; } $k = max( 0, min( 3, (int) ( $z['k'] ?? 0 ) ) );
			$tx = mb_substr( mxtb_post_text( $z['tx'] ?? '' ), 0, 300 ); $an = mxtb_liste_aus_text( wp_unslash( $z['an'] ?? '' ), 6 ); $t = array();
			foreach ( $an as $w ) { if ( ! in_array( $w, $liste, true ) ) { $liste[] = $w; $nw[] = $w; } }
			foreach ( (array) ( $z['t'] ?? array() ) as $r ) {
				$r = sanitize_text_field( wp_unslash( $r ) ); if ( in_array( $r, $liste, true ) && ! in_array( $r, $t, true ) ) {
					$t[] = $r;
				}
			}
			foreach ( $an as $w ) { if ( ! in_array( $w, $t, true ) ) { $t[] = $w; } }
			$ran = mxtb_liste_aus_text( wp_unslash( $z['ran'] ?? '' ), 6 ); $rr = array();
			if ( function_exists( 'mxtp_liste_sauber' ) ) { $rr = mxtp_liste_sauber( 'ern_reakt', array_merge( (array) wp_unslash( (array) ( $z['r'] ?? array() ) ), $ran ), 12 ); } // seit 1.538.0 getippt
			else {
				foreach ( $ran as $w ) { if ( ! in_array( $w, $lr, true ) ) { $lr[] = $w; $nwr[] = $w; } }
				foreach ( (array) ( $z['r'] ?? array() ) as $r ) {
					$r = sanitize_text_field( wp_unslash( $r ) ); if ( in_array( $r, $lr, true ) && ! in_array( $r, $rr, true ) ) {
						$rr[] = $r;
					}
				}
				foreach ( $ran as $w ) { if ( ! in_array( $w, $rr, true ) ) { $rr[] = $w; } }
			}
			$it = array( 'k' => $k, 'tx' => $tx, 't' => $t, 'r' => $rr, 'z' => in_array( $z['z'] ?? '', array( 'morgen', 'mittag', 'abend' ),
				true ) ? $z['z'] : mxtb_k_slot( $k ) );
			foreach ( array( 'kc' => 9999, 'kh' => 999, 'ep' => 999, 'fe' => 999 ) as $nk => $mx ) {
				$nv = $zahl( $z[ $nk ] ?? '', $mx ); if ( '' !== $nv ) {
					$it[ $nk ] = $nv;
				}
			}
			$lmi = mxlm_post_items( $z['it'] ?? array() );
			if ( $lmi ) {
				$it['it'] = $lmi; $ia = array();
				foreach ( $lmi as $li1 ) { if ( ! in_array( $li1['n'], (array) ( $it[ $li1['g'] ] ?? array() ), true ) ) { $it[ $li1['g'] ][] = mb_substr( $li1['n'], 0, 40 ); } $ia[] = $li1['n']; }
				$it['tx'] = mb_substr( implode( ', ', array_unique( $ia ) ), 0, 300 );
			} elseif ( 3 !== $k ) {
				$ia = array(); foreach ( array( 'xp', 'xk', 'xu', 'xf', 'xs' ) as $nk ) {
					$li = mxtb_liste_aus_text( wp_unslash( $z[ $nk ] ?? '' ), 12 ); if ( $li ) {
						$it[ $nk ] = $li; $ia = array_merge( $ia, $li );
					}
				}
				if ( $ia ) {
					$it['tx'] = mb_substr( implode( ', ', $ia ), 0, 300 );
				}
			}
			// Gesamttext aus den Gruppen für Verlauf und Export
			if ( '' === $it['tx'] && ! $t && ! $rr && count( $it ) <= 5 ) { continue; }
			$leer = false; $m[] = $it; $alle = array_merge( $alle, $t ); $alle_r = array_merge( $alle_r, $rr );
			if ( 3 === $k ) { $sn++; } else { $nm_k[] = 1; }
		}
		if ( ! $leer ) {
			$x['f']['ern_m'] = $m; $alle = array_values( array_unique( $alle ) ); if ( $alle ) {
				$x['f']['ern_tags'] = $alle;
			}
			$alle_r = array_values( array_unique( $alle_r ) ); if ( $alle_r ) {
				$x['f']['ern_reakt'] = $alle_r;
			}
			$na = min( 3, count( $nm_k ) ); if ( $na > 0 ) { $x['f']['ern_anz'] = 1 === $na ? '1 Mahlzeit' : $na . ' Mahlzeiten'; }
			$x['f']['ern_snack'] = 0 === $sn ? 'Keine Snacks' : ( 1 === $sn ? '1 Snack' : ( 2 === $sn ? '2 Snacks' : '3 oder mehr Snacks' ) );
		}
		if ( $nw ) { mxtb_liste_erweitern( $s, 'ern_tags', $fe['ern_tags'][2] ?? array(), $nw ); }
		if ( $nwr ) { mxtb_liste_erweitern( $s, 'ern_reakt', $fe['ern_reakt'][2] ?? array(), $nwr ); }
	}
}
function mxtb_save_mittel( &$x, &$s, $x_alt ) {
	if ( isset( $_POST['sup_da'] ) && mxtb_ein( 'mittel', $s ) && function_exists( 'mxes_sup_speichern' ) ) { mxes_sup_speichern( $x, $s ); return; } // neue Liste: einmal anlegen, Anzahl auf Tageszeiten verteilen
	if ( mxtb_ein( 'mittel', $s ) && $s['mz'] ) {
		$mz = array(); $alle = array();
		foreach ( mxtb_zeiten() as $k => $nm ) {
			if ( ! in_array( $k, $s['mz'], true ) ) { continue; }
			$liste = mxtb_mittel_liste( $k, $s ); $an = mxtb_liste_aus_text( wp_unslash( $_POST['mz_an'][ $k ] ?? '' ), 6 ); $t = array(); $nw = array();
			foreach ( $an as $w ) { if ( ! in_array( $w, $liste, true ) ) { $nw[] = $w; } }
			$gueltig = array_merge( $liste, $nw );
			foreach ( (array) ( $_POST['mz'][ $k ] ?? array() ) as $r ) {
				$r = sanitize_text_field( wp_unslash( $r ) ); if ( ! in_array( $r, $t, true ) && ( in_array( $r, $gueltig, true ) || in_array( $r,
					(array) ( $x_alt[ $k ] ?? array() ), true ) ) ) {
					$t[] = $r;
				}
			}
			foreach ( $an as $w ) { if ( ! in_array( $w, $t, true ) ) { $t[] = $w; } }
			if ( $t ) { $mz[ $k ] = $t; $alle = array_merge( $alle, $t ); }
			if ( $nw ) { $s['mzl'][ $k ] = array_slice( array_values( array_unique( array_merge( $liste, $nw ) ) ), 0, 60 ); }
		}
		if ( $mz ) { $x['f']['mi_z'] = $mz; $x['f']['mi_tags'] = array_values( array_unique( $alle ) ); $mn1 = mxlm_mn_post( $_POST['mzn'] ?? array(), $mz ); if ( $mn1 ) { $x['f']['mi_n'] = $mn1; } else { unset( $x['f']['mi_n'] ); } }
	}
}

add_action( 'admin_post_mxtb_save', function () {
	mxtb_post_ok(); $s = mxtb_set(); $d = mxtb_datum( $_POST['d'] ?? '' ); $fe = mxtb_felder( $s );
	$x = array( 'st' => mxtb_wert( $_POST['st'] ?? 0 ), 'en' => mxtb_wert( $_POST['en'] ?? 0 ), 'tx' => '', 'f' => array(), 'ts' => current_time( 'timestamp' ) );
	// Tagebuch: bisherige Einträge des Tages bleiben, ein neuer Text im Feld wird als neuer Eintrag angehängt
	$e0 = mxtb_eintraege(); $x['txl'] = isset( $e0[ $d ]['txl'] ) && is_array( $e0[ $d ]['txl'] ) ? array_values( $e0[ $d ]['txl'] ) : array();
	$neu_tx = mb_substr( mxtb_post_text( $_POST['txn'] ?? '' ), 0, 20000 );
	if ( '' !== $neu_tx ) {
		$x['txl'][] = array( 'id' => wp_generate_password( 8, false ), 'ts' => current_time( 'timestamp' ), 'tx' => $neu_tx, 'alma' => ! empty( $_POST['alma_tx'] ) ? 1 : 0,
			'luna' => ! empty( $_POST['luna_tx'] ) ? 1 : 0 );
	}
	mxtb_tx_sync( $x );
	$neuw = array(); $x_alt = isset( $e0[ $d ]['f']['mi_z'] ) && is_array( $e0[ $d ]['f']['mi_z'] ) ? $e0[ $d ]['f']['mi_z'] : array();
	foreach ( $fe as $k => $fl ) {
		$typ = $fl[0]; if ( ! empty( $fl[4] ) || 'trigger' === $fl[3] ) { continue; }
		$raw = $_POST[ 'f_' . $k ] ?? null; $liste = $fl[2]; $tart = 'chips' === $typ && function_exists( 'mxtp_art_von' ) ? mxtp_art_von( $k ) : '';
		if ( '' !== $tart ) { $v = mxtp_liste_sauber( $tart, (array) wp_unslash( (array) $raw ) ); // getippt: jedes Wort ist erlaubt und wird einsortiert
		} elseif ( 'chips' === $typ || 'check' === $typ ) {
			$an = mxtb_liste_aus_text( wp_unslash( $_POST[ 'an_' . $k ] ?? '' ), 8 ); $v = array();
			foreach ( $an as $w ) { if ( ! in_array( $w, $liste, true ) ) { $liste[] = $w; $neuw[ $k ][] = $w; } }
			foreach ( (array) $raw as $r ) {
				$r = sanitize_text_field( wp_unslash( $r ) ); if ( in_array( $r, $liste, true ) && ! in_array( $r, $v, true ) ) {
					$v[] = $r;
				}
			}
			foreach ( $an as $w ) { if ( ! in_array( $w, $v, true ) ) { $v[] = $w; } }
		} elseif ( 'wahl' === $typ ) { $r = sanitize_text_field( wp_unslash( (string) $raw ) ); $v = in_array( $r, $liste, true ) || ( 'ko_dauer' === $k && in_array( $r, array( 'Unter 4 Stunden', 'Über 8 Stunden' ), true ) ) ? $r : '';
		} elseif ( 'skala' === $typ ) { $v = mxtb_wert( $raw ); } else { $v = mxtb_post_text( $raw ); }
		if ( ! mxtb_feld_leer( $typ, $v ) ) { $x['f'][ $k ] = $v; }
	}
	// Tageszeiten: Stimmung (nur Ganzer Tag), Energie, Gefühle, Beziehung, Körper, Lichtblicke je Zeit; Tageswerte werden daraus abgeleitet
	$mo = 'g' === ( $_POST['mo'] ?? 'd' ) ? 'g' : ( 'm' === ( $_POST['mo'] ?? 'd' ) ? 'm' : 'd' ); $x['mo'] = $mo; $e_alt = mxtb_eintraege(); $alt = isset( $e_alt[ $d ]['f'] ) ? (array) $e_alt[ $d ]['f'] : array();
	$alle_sl = array( 'morgen', 'mittag', 'abend', 'ganz' ); $aktiv = 'g' === $mo ? array( 'ganz' ) : ( 'm' === $mo ? array( 'morgen',
		'mittag', 'abend', 'ganz' ) : array( 'morgen', 'mittag', 'abend' ) ); $bb = mxtb_bausteine(); $grp = array();
	$grp['gf'] = array( 'chips', mxtb_liste( 'gf_tags', mxtb_gf_std() ), 'gf_tags' );
	if ( mxtb_ein( 'beziehung', $s ) ) {
		foreach ( $bb['beziehung'][3] as $k => $fl ) {
			$grp[ $k ] = array( $fl[0], mxtb_liste( $k, $fl[2] ?? array(), $s ), $k );
		}
	}
	if ( mxtb_ein( 'koerper', $s ) ) {
		foreach ( array( 'ko_gesamt', 'ko_besch', 'ko_frei' ) as $k ) {
			$fl = $bb['koerper'][3][ $k ]; $grp[ $k ] = array( $fl[0], mxtb_liste( $k, $fl[2] ?? array(), $s ), $k );
		}
	}
	if ( mxtb_ein( 'dank', $s ) ) { $grp['da_text'] = array( 'text', array(), 'da_text' ); }
	foreach ( $alle_sl as $sk ) {
		foreach ( array( 'en', 'st' ) as $k ) {
			$key = $k . '_' . $sk; if ( in_array( $sk, $aktiv, true ) ) {
				$v = mxtb_wert( $_POST[ $key ] ?? 0 ); if ( $v ) {
					$x['f'][ $key ] = $v;
				}
			} elseif ( isset( $alt[ $key ] ) ) {
				$x['f'][ $key ] = $alt[ $key ];
			}
		}
		foreach ( $grp as $k => $gd ) {
			$key = $k . '_' . $sk; $typ = $gd[0];
			if ( ! in_array( $sk, $aktiv, true ) ) { if ( isset( $alt[ $key ] ) ) { $x['f'][ $key ] = $alt[ $key ]; } continue; }
			$raw = $_POST[ 'f_' . $key ] ?? null; $tart = 'chips' === $typ && function_exists( 'mxtp_art_von' ) ? mxtp_art_von( $gd[2] ) : '';
			if ( '' !== $tart ) { $v = mxtp_liste_sauber( $tart, (array) wp_unslash( (array) $raw ) );
			} elseif ( 'chips' === $typ ) {
				$an = mxtb_liste_aus_text( wp_unslash( $_POST[ 'an_' . $key ] ?? '' ), 8 ); $v = array();
				foreach ( $an as $w ) { if ( ! in_array( $w, $grp[ $k ][1], true ) ) { $grp[ $k ][1][] = $w; $neuw[ $gd[2] ][] = $w; } }
				foreach ( (array) $raw as $r ) {
					$r = sanitize_text_field( wp_unslash( $r ) ); if ( in_array( $r, $grp[ $k ][1], true ) && ! in_array( $r, $v, true ) ) {
						$v[] = $r;
					}
				}
				foreach ( $an as $w ) { if ( ! in_array( $w, $v, true ) ) { $v[] = $w; } }
			} elseif ( 'skala' === $typ ) { $v = mxtb_wert( $raw ); } else { $v = mxtb_post_text( $raw ); }
			if ( ! mxtb_feld_leer( $typ, $v ) ) { $x['f'][ $key ] = $v; }
		}
	}
	$ens = array(); foreach ( $alle_sl as $sk ) { if ( ! empty( $x['f'][ 'en_' . $sk ] ) ) { $ens[] = (int) $x['f'][ 'en_' . $sk ]; } }
	if ( $ens ) {
		$x['en'] = (int) round( array_sum( $ens ) / count( $ens ) );
	} elseif ( ! empty( $e_alt[ $d ]['en'] ) && ! array_intersect_key( $alt, array_flip( array( 'en_morgen', 'en_mittag', 'en_abend', 'en_ganz' ) ) ) ) {
		$x['en'] = (int) $e_alt[ $d ]['en'];
	}
	if ( ! empty( $x['f']['st_ganz'] ) ) { $x['st'] = (int) $x['f']['st_ganz']; }
	foreach ( $grp as $k => $gd ) {
		$typ = $gd[0]; $tk = $gd[2]; $vals = array(); $alle = array();
		foreach ( $alle_sl as $sk ) {
			if ( isset( $x['f'][ $k . '_' . $sk ] ) ) {
				$vals[] = $x['f'][ $k . '_' . $sk ]; if ( 'chips' === $typ ) {
					$alle = array_merge( $alle, (array) $x['f'][ $k . '_' . $sk ] );
				}
			}
		}
		if ( $vals ) {
			$x['f'][ $tk ] = 'skala' === $typ ? (int) round( array_sum( $vals ) / count( $vals ) ) : ( 'chips' === $typ ? array_values( array_unique( $alle ) ) : implode( "\n",
				$vals ) );
		}
		elseif ( isset( $alt[ $tk ] ) && ! mxtb_feld_leer( $typ, $alt[ $tk ] ) && ! array_intersect_key( $alt, array_flip( array( $k
			. '_morgen', $k . '_mittag', $k . '_abend', $k . '_ganz' ) ) ) ) {
			$x['f'][ $tk ] = $alt[ $tk ];
		}
	}
	// Mahlzeiten (je Zeile Text und Stichworte), abgeleitet: Stichworte des Tages
	mxtb_save_ern( $x, $s, $fe );
	// Nahrungsergänzungen je Einnahmezeit
	mxtb_save_mittel( $x, $s, $x_alt );
	if ( mxtb_ein( 'sport', $s ) ) {
		$spp = isset( $_POST['sp'] ) && is_array( $_POST['sp'] ) ? array_slice( $_POST['sp'], 0, 12, true ) : array(); $sm = array(); $sa = array(); $spn = array();
		$zl = function ( $v, $mx ) {
			$v = str_replace( ',', '.', trim( (string) wp_unslash( $v ) ) ); if ( '' === $v || ! is_numeric( $v ) ) {
				return 0;
			}
			return (int) round( max( 0, min( $mx, (float) $v ) ) );
		};
		foreach ( $spp as $z ) {
			if ( ! is_array( $z ) ) {
				continue;
			}
			$a = mb_substr( trim( sanitize_text_field( wp_unslash( $z['a'] ?? '' ) ) ), 0, 60 ); $mi = $zl( $z['m'] ?? '', 1440 ); $kc = $zl( $z['kc'] ?? '',
				9999 ); $nt = mb_substr( trim( sanitize_text_field( wp_unslash( $z['nt'] ?? '' ) ) ), 0, 200 );
			if ( '' === $a && ! $mi && ! $kc ) { continue; } if ( '' === $a ) { $a = 'Sport'; }
			$sm[] = array( 'a' => $a, 'm' => $mi, 'kc' => $kc, 'nt' => $nt, 'z' => in_array( $z['z'] ?? '', array( 'morgen', 'mittag', 'abend' ),
				true ) ? $z['z'] : 'mittag' ); if ( ! in_array( $a, $sa, true ) ) {
				$sa[] = $a;
			}
			if ( isset( $fe['sp_art'] ) && ! in_array( $a, $fe['sp_art'][2], true ) && ! in_array( $a, $spn, true ) && 'Sport' !== $a ) {
				$spn[] = $a;
			}
		}
		if ( $sm ) { $x['f']['sp_m'] = $sm; $x['f']['sp_art'] = $sa; }
		if ( $spn ) { mxtb_liste_erweitern( $s, 'sp_art', $fe['sp_art'][2] ?? array(), $spn ); }
	}
	if ( mxtb_ein( 'praxis', $s ) && isset( $fe['pr_tun'] ) ) { // Zähl-Einträge: Stand speichern, bei erreichtem Ziel von selbst abhaken
		$pt = (array) ( $x['f']['pr_tun'] ?? array() ); $pn = array(); $pp = (array) ( $_POST['pr_n'] ?? array() );
		foreach ( $fe['pr_tun'][2] as $nm ) {
			$g = (int) ( $s['prx'][ $nm ] ?? 0 ); if ( $g < 2 ) { continue; }
			$c = isset( $pp[ mxtb_pr_key( $nm ) ] ) ? max( 0, min( 999, (int) $pp[ mxtb_pr_key( $nm ) ] ) ) : 0;
			if ( $c > 0 ) { $pn[ $nm ] = $c; } if ( $c >= $g && ! in_array( $nm, $pt, true ) ) { $pt[] = $nm; }
		}
		foreach ( mxtb_pr_auto_werte( $s, $d ) as $w ) {
			if ( $w['n'] > 0 ) {
				$pn[ $w['name'] ] = $w['n'];
			}
			if ( ( $w['g'] > 0 ? $w['n'] >= $w['g'] : $w['n'] > 0 ) && ! in_array( $w['name'], $pt, true ) ) {
				$pt[] = $w['name'];
			}
		}
		if ( $pt ) { $x['f']['pr_tun'] = array_values( $pt ); } if ( $pn ) { $x['f']['pr_n'] = $pn; }
	}
	foreach ( $neuw as $k => $w ) {
		if ( 0 === strpos( $k, 'e_' ) ) {
			foreach ( $s['eigene'] as $i => $ei ) {
				if ( 'e_' . $ei['id'] === $k ) {
					$s['eigene'][ $i ]['opt'] = array_slice( array_values( array_unique( array_merge( $ei['opt'], $w ) ) ), 0, 60 );
				}
			}
		}
		else { mxtb_liste_erweitern( $s, $k, $fe[ $k ][2] ?? mxtb_liste( $k, 'gf_tags' === $k ? mxtb_gf_std() : array(), $s ), $w ); }
	}
	$zy_post = false;
	if ( ! empty( $_POST['zyk_form'] ) && mxtb_ein( 'zyklus', $s ) ) {
		foreach ( array( 'zyk_start' => 'zyk', 'zyk_ende' => 'pe', 'zyk_ov' => 'ov', 'zyk_in' => 'in' ) as $pk => $sk ) {
			$z = $s[ $sk ]; $ist = in_array( $d, $z, true );
			if ( ! empty( $_POST[ $pk ] ) ) { $zy_post = true; if ( ! $ist ) { $z[] = $d; } } elseif ( $ist ) { $z = array_values( array_diff( $z, array( $d ) ) ); }
			sort( $z ); $s[ $sk ] = array_values( array_unique( $z ) );
		}
	}
	mxtb_set_save( $s );
	$e = mxtb_eintraege();
	if ( empty( $x['trig'] ) && ! empty( $e[ $d ]['trig'] ) ) { $x['trig'] = $e[ $d ]['trig']; } // Trigger gehören jetzt in Aspekte, hier bleiben sie erhalten
	if ( ! $x['st'] && ! $x['en'] && '' === $x['tx'] && ! $x['f'] && empty( $x['trig'] ) ) {
		if ( $zy_post || in_array( $d, $s['zyk'], true ) || in_array( $d, $s['ov'], true ) || in_array( $d, $s['pe'], true ) || in_array( $d,
			$s['in'], true ) ) {
			mxtb_save_fertig( $d, 'ok', array( 'd' => $d, 'tm' => 'ok', 'p' => mxtb_p() ) );
		}
		mxtb_save_fertig( $d, 'leer', array( 'd' => $d, 'tm' => 'leer' ) );
	}
	$e[ $d ] = $x; mxtb_eintraege_save( $e );
	mxtb_save_fertig( $d, 'ok', array( 'd' => $d, 'tm' => 'ok', 'p' => mxtb_p() ), '' !== $neu_tx ? '#mxtb-tl' : '', true );
} );
// Einzelnen Tagebuch-Eintrag ändern oder löschen
function mxtb_tx_aendern( $modus ) {
	mxtb_post_ok(); $d = mxtb_datum( $_POST['d'] ?? '' ); $id = sanitize_text_field( wp_unslash( $_POST['id'] ?? '' ) ); $e = mxtb_eintraege();
	if ( ! isset( $e[ $d ] ) || empty( $e[ $d ]['txl'] ) || '' === $id ) { mxtb_save_fertig( $d, 'nf', array( 'd' => $d, 'p' => 'tag' ), '', true ); }
	$x = $e[ $d ]; $neu = array(); $gefunden = false; $text = 'edit' === $modus ? mb_substr( mxtb_post_text( $_POST['tx'] ?? '' ), 0, 20000 ) : '';
	if ( 'edit' === $modus && '' === $text ) { mxtb_save_fertig( $d, 'leer', array( 'd' => $d, 'tm' => 'leer', 'p' => 'tag' ), '#mxtb-tl' ); }
	foreach ( (array) $x['txl'] as $en ) {
		if ( ! is_array( $en ) ) { continue; }
		if ( (string) ( $en['id'] ?? '' ) === $id ) {
			$gefunden = true; if ( 'del' === $modus ) { continue; }
			$en['tx'] = $text; $en['alma'] = ! empty( $_POST['alma'] ) ? 1 : 0; $en['luna'] = ! empty( $_POST['luna'] ) ? 1 : 0; $en['bs'] = current_time( 'timestamp' );
		}
		$neu[] = $en;
	}
	if ( ! $gefunden ) { mxtb_save_fertig( $d, 'nf', array( 'd' => $d, 'p' => 'tag' ), '#mxtb-tl', true ); }
	$x['txl'] = $neu; mxtb_tx_sync( $x );
	if ( ! $x['tx'] && empty( $x['st'] ) && empty( $x['en'] ) && empty( $x['f'] ) && empty( $x['trig'] ) ) { unset( $e[ $d ] ); } else { $e[ $d ] = $x; }
	mxtb_eintraege_save( $e );
	mxtb_save_fertig( $d, 'edit' === $modus ? 'txedit' : 'txweg', array( 'd' => $d, 'tm' => 'edit' === $modus ? 'txedit' : 'txweg', 'p' => 'tag' ),
		'#mxtb-tl', true );
}
add_action( 'admin_post_mxtb_tx_edit', function () { mxtb_tx_aendern( 'edit' ); } );
add_action( 'admin_post_mxtb_tx_del', function () { mxtb_tx_aendern( 'del' ); } );
// Gespeicherte Einträge des Tages, unter dem Schreibfeld (neuester oben), jeder mit Bearbeiten und Löschen
function mxtb_tx_liste( $d, $x, $p0 ) {
	if ( function_exists( 'mxvl_html' ) ) { return mxtb_tx_liste_neu( $p0, $d, $x ); }
	return mxtb_tx_liste_alt( $d, $x, $p0 );
}
// Alle Tagebuch-Einträge in der gemeinsamen Verlaufsliste (Suche, Jahr, Monat, Woche in einer Zeile), Bearbeiten und Löschen in der Detailansicht
function mxtb_tx_liste_neu( $p0, $d = '', $x = array() ) {
	$o = '<div id="mxtb-tl" class="mxtb-tl" style="display:' . ( 'tag' === $p0 ? 'block' : 'none' ) . '">';
	$heute_h = '' !== $d ? mxtb_tx_tag_html( $d, (array) $x ) : ''; // die Einträge des gewählten Tages stehen offen da, mit Bearbeiten und Löschen
	$au = esc_url( admin_url( 'admin-post.php' ) ); $nonce = wp_nonce_field( 'mxtb', '_wpnonce', true, false ); $it = array(); $wo = array();
	foreach ( (array) mxtb_eintraege() as $dd => $xx ) {
		if ( empty( $xx['txl'] ) || ! is_array( $xx['txl'] ) ) { continue; }
		foreach ( $xx['txl'] as $en ) {
			if ( ! is_array( $en ) ) { continue; } $id = (string) ( $en['id'] ?? '' ); $ts = (int) ( $en['ts'] ?? 0 ); if ( ! $ts ) { $ts = (int) strtotime( $dd . ' 12:00' ); }
			$kf = function ( $akt ) use ( $au, $nonce, $dd, $id ) {
				return '<form method="post" action="' . $au . '"><input type="hidden" name="action" value="' . $akt . '">' . $nonce . '<input type="hidden" name="d" value="' . esc_attr( $dd ) . '"><input type="hidden" name="id" value="' . esc_attr( $id ) . '">';
			};
			$mo = gmdate( 'Y-m-d', strtotime( 'monday this week', $ts ) ); $wo[ $mo ] = wp_date( 'j.n.', strtotime( $mo . ' 12:00:00' ) ) . ' bis ' . wp_date( 'j.n.', strtotime( $mo . ' +6 days 12:00:00' ) );
			$tags = ( ! empty( $en['alma'] ) ? '<span class="mxtb-tlb">🦋 Alma</span>' : '' ) . ( ! empty( $en['luna'] ) ? '<span class="mxtb-tlb">🌙 Luna</span>' : '' );
			$zeit = date_i18n( 'j. F Y', $ts ) . ' · ' . date_i18n( 'H:i', $ts ) . ' Uhr'; /* der Zeitstempel ist schon Ortszeit */ $geaendert = ! empty( $en['bs'] ) ? ' · bearbeitet' : '';
			$det = '<div class="mxtb-te"><div class="mxtb-tv"><div class="mxtb-tk2"><b>' . esc_html( $zeit . $geaendert ) . '</b>' . $tags . '</div><p class="mxtb-tt">' . nl2br( esc_html( (string) $en['tx'] ) ) . '</p>'
				. '<div class="mxtb-ta"><button type="button" class="mxtb-tb" data-a="edit">✏️ Bearbeiten</button><button type="button" class="mxtb-tb mxtb-tbd" data-a="del">🗑 Löschen</button></div>'
				. '<div class="mxtb-tq" style="display:none">' . $kf( 'mxtb_tx_del' ) . '<span>Diesen Eintrag wirklich löschen?</span><button class="mxtb-tb mxtb-tbd">Ja, löschen</button><button type="button" class="mxtb-tb" data-a="zu">Abbrechen</button></form></div></div>'
				. '<div class="mxtb-tf" style="display:none">' . $kf( 'mxtb_tx_edit' ) . '<textarea name="tx" style="min-height:160px;width:100%">' . esc_textarea( (string) $en['tx'] ) . '</textarea>'
				. '<div class="mxk-small mxal-c"><label><input type="checkbox" name="alma" value="1"' . ( ! empty( $en['alma'] ) ? ' checked' : '' ) . '> 🦋 mit Alma teilen</label><label><input type="checkbox" name="luna" value="1"' . ( ! empty( $en['luna'] ) ? ' checked' : '' ) . '> 🌙 mit Luna teilen</label></div>'
				. '<div class="mxtb-ta"><button class="mxk-btn">Speichern</button><button type="button" class="mxtb-tb" data-a="zu">Abbrechen</button></div></form></div></div>';
			$it[] = array( 'ts' => $ts, 'k' => 'e', 'g' => $mo, 'ic' => '📖', 'titel' => date_i18n( 'l, j. F', $ts ), 'unter' => date_i18n( 'H:i', $ts ) . ' Uhr' . ( ! empty( $en['alma'] ) ? ' · 🦋 Alma' : '' ) . ( ! empty( $en['luna'] ) ? ' · 🌙 Luna' : '' ), 'text' => (string) $en['tx'], 'detail' => $det );
		}
	}
	if ( ! $it ) { return $o . '</div>'; }
	krsort( $wo );
	$o .= $heute_h . '<details class="mxtb-vkarte mxtb-sec"><summary class="mxtb-vkh">📖 Tagebuch-Verlauf<small>' . count( $it ) . ( 1 === count( $it ) ? ' Eintrag' : ' Einträge' ) . '</small></summary><div class="mxtb-vkbody">' . mxvl_html( $it, array( 'suche' => 'Suchen …', 'auswahl' => array( 'alle' => 'Alle Wochen', 'opts' => array_slice( $wo, 0, 80, true ) ), 'sichtbar' => 30 ) ) . '</div></details>';
	$o .= '</div><script>(function(){var w=document.getElementById("mxtb-tl");if(!w||w.getAttribute("data-b"))return;w.setAttribute("data-b","1");w.addEventListener("click",function(e){var b=e.target.closest?e.target.closest("button[data-a]"):null;if(!b)return;var c=b.closest(".mxtb-te");if(!c)return;var v=c.querySelector(".mxtb-tv"),f=c.querySelector(".mxtb-tf"),q=c.querySelector(".mxtb-tq"),a=b.getAttribute("data-a");v.style.display=a==="edit"?"none":"block";if(a==="edit"){f.style.display="block";q.style.display="none";var ta=f.querySelector("textarea");if(ta)ta.focus()}else if(a==="del"){q.style.display="block";f.style.display="none"}else{f.style.display="none";q.style.display="none";v.style.display="block"}})})();</script>';
	return $o;
}
// Die Tagebuch-Einträge eines Tages, jeder mit Bearbeiten und Löschen (ohne Hülle)
function mxtb_tx_tag_html( $d, $x ) {
	$l = isset( $x['txl'] ) && is_array( $x['txl'] ) ? array_reverse( $x['txl'] ) : array(); $o = '';
	if ( ! $l ) { return ''; }
	$au = esc_url( admin_url( 'admin-post.php' ) ); $nonce = wp_nonce_field( 'mxtb', '_wpnonce', true, false );
	$kopf_f = function ( $akt, $id ) use ( $au, $nonce, $d ) {
		return '<form method="post" action="' . $au . '"><input type="hidden" name="action" value="' . $akt . '">' . $nonce
			. '<input type="hidden" name="d" value="' . esc_attr( $d ) . '"><input type="hidden" name="id" value="' . esc_attr( $id )
			. '">';
	};
	$o .= '<h3 class="mxtb-tlh">📖 Meine Einträge vom ' . esc_html( date_i18n( 'j. F', strtotime( $d . ' 12:00' ) ) ) . '</h3>';
	foreach ( $l as $en ) {
		if ( ! is_array( $en ) ) { continue; } $id = (string) ( $en['id'] ?? '' ); $ts = (int) ( $en['ts'] ?? 0 );
		$zeit = $ts ? date_i18n( 'H:i', $ts ) . ' Uhr' : 'Eintrag'; $geaendert = ! empty( $en['bs'] ) ? ' · bearbeitet' : '';
		$tags = ( ! empty( $en['alma'] ) ? '<span class="mxtb-tlb">🦋 Alma</span>' : '' ) . ( ! empty( $en['luna'] ) ? '<span class="mxtb-tlb">🌙 Luna</span>' : '' );
		$o .= '<div class="mxtb-te"><div class="mxtb-tv"><div class="mxtb-tk2"><b>' . esc_html( $zeit . $geaendert )
			. '</b>' . $tags . '</div><p class="mxtb-tt">' . nl2br( esc_html( (string) $en['tx'] ) ) . '</p>'
			. '<div class="mxtb-ta"><button type="button" class="mxtb-tb" data-a="edit">✏️ Bearbeiten</button><button type="button" class="mxtb-tb mxtb-tbd" data-a="del">🗑 Löschen</button></div>'
			. '<div class="mxtb-tq" style="display:none">' . $kopf_f( 'mxtb_tx_del', $id ) . '<span>Diesen Eintrag wirklich löschen?</span><button class="mxtb-tb mxtb-tbd">Ja, löschen</button><button type="button" class="mxtb-tb" data-a="zu">Abbrechen</button></form></div></div>'
			. '<div class="mxtb-tf" style="display:none">' . $kopf_f( 'mxtb_tx_edit', $id ) . '<textarea name="tx" style="min-height:160px;width:100%">'
				. esc_textarea( (string) $en['tx'] ) . '</textarea>'
			. '<div class="mxk-small mxal-c"><label><input type="checkbox" name="alma" value="1"' . ( ! empty( $en['alma'] ) ? ' checked' : '' )
				. '> 🦋 mit Alma teilen</label><label><input type="checkbox" name="luna" value="1"' . ( ! empty( $en['luna'] ) ? ' checked' : '' )
				. '> 🌙 mit Luna teilen</label></div>'
			. '<div class="mxtb-ta"><button class="mxk-btn">Speichern</button><button type="button" class="mxtb-tb" data-a="zu">Abbrechen</button></div></form></div></div>';
	}
	return $o;
}
function mxtb_tx_liste_alt( $d, $x, $p0 ) {
	$l = isset( $x['txl'] ) && is_array( $x['txl'] ) ? array_reverse( $x['txl'] ) : array();
	$o = '<div id="mxtb-tl" class="mxtb-tl" style="display:' . ( 'tag' === $p0 ? 'block' : 'none' ) . '">';
	if ( ! $l ) { return $o . '</div>'; }
	$o .= mxtb_tx_tag_html( $d, $x );
	$o .= '</div><script>(function(){var w=document.getElementById("mxtb-tl");if(!w)return;w.addEventListener("click",function(e){var b=e.target.closest?e.target.closest("button[data-a]"):null;if(!b)return;var c=b.closest(".mxtb-te"),v=c.querySelector(".mxtb-tv"),f=c.querySelector(".mxtb-tf"),q=c.querySelector(".mxtb-tq"),a=b.getAttribute("data-a");if(a==="edit"){v.style.display="none";f.style.display="block";var t=f.querySelector("textarea");if(t)t.focus()}else if(a==="del"){q.style.display="flex"}else{v.style.display="block";f.style.display="none";q.style.display="none"}})})();</script>';
	return $o;
}
add_action( 'admin_post_mxtb_del', function () {
	mxtb_post_ok(); $d = mxtb_datum( $_POST['d'] ?? '' ); $e = mxtb_eintraege(); $tk = $e[ $d ]['trig'] ?? array(); unset( $e[ $d ] ); if ( $tk ) {
		$e[ $d ] = array( 'st' => 0, 'en' => 0, 'tx' => '', 'f' => array(), 'trig' => $tk, 'ts' => current_time( 'timestamp' ) );
	}
	mxtb_eintraege_save( $e ); mxtb_back( array( 'v' => 'verlauf', 'tm' => 'weg' ) );
} );
// Eigene Einträge der täglichen Praxis speichern (umbenennen, Ziel, löschen, neu); gibt die geänderten Einstellungen zurück
function mxtb_praxis_speichern( $s, $bs, $alt_pr ) {
	$neu = array(); $ren = array(); $prn = (array) ( $_POST['prn'] ?? array() ); $prd = (array) ( $_POST['prd'] ?? array() ); $pg = (array) ( $_POST['prg'] ?? array() );
	foreach ( $alt_pr as $nm ) {
		$k = mxtb_pr_key( $nm ); if ( ! empty( $prd[ $k ] ) ) { continue; }
		$n2 = mb_substr( trim( sanitize_text_field( wp_unslash( $prn[ $k ] ?? $nm ) ) ), 0, 40 ); if ( '' === $n2 ) { $n2 = $nm; }
		if ( ! in_array( $n2, $neu, true ) ) { $neu[] = $n2; $ren[ $nm ] = $n2; }
	}
	foreach ( mxtb_liste_aus_text( wp_unslash( $_POST['prneu'] ?? '' ), 10 ) as $a ) { if ( ! in_array( $a, $neu, true ) ) { $neu[] = $a; } }
	if ( ! isset( $s['l'] ) || ! is_array( $s['l'] ) ) { $s['l'] = array(); }
	$s['l']['pr_tun'] = array_slice( $neu, 0, 60 ); $prx = array();
	foreach ( $ren as $alt => $nw ) { $g = (int) ( $pg[ mxtb_pr_key( $alt ) ] ?? 0 ); if ( $g >= 2 && $g <= 99 ) { $prx[ $nw ] = $g; } }
	$s['prx'] = $prx;
	return $s;
}
add_action( 'admin_post_mxtb_einst', function () {
	mxtb_post_ok(); $s = mxtb_set(); $bs = mxtb_bausteine(); $an = array();
	// Aus Konto & Einstellungen, Kachel Zähler: nur die eigenen Einträge, alles andere (Bausteine, Zyklus …) bleibt unberührt
	if ( ! empty( $_POST['nur_praxis'] ) ) {
		$s = mxtb_praxis_speichern( $s, $bs, mxtb_liste( 'pr_tun', $bs['praxis'][3]['pr_tun'][2], $s ) ); mxtb_set_save( $s );
		wp_safe_redirect( function_exists( 'mxse_url' ) ? mxse_url( array( 'k' => 'logbuch', 'gespeichert' => 1 ) ) : mxtb_url() ); exit;
	}
	$gew = array_map( 'sanitize_key', (array) ( $_POST['an'] ?? array() ) );
	foreach ( array_keys( $bs ) as $bid ) { if ( in_array( $bid, $gew, true ) ) { $an[] = $bid; } }
	$alt_pr = mxtb_liste( 'pr_tun', $bs['praxis'][3]['pr_tun'][2], $s ); $s['an'] = $an; if ( isset( $_POST['sz'] ) ) { $sv = sanitize_key( wp_unslash( $_POST['sz'] ) ); $s['sz'] = in_array( $sv, array( 'mittag', 'abend' ), true ) ? $sv : 'beide'; }
		if ( isset( $_POST['lbsicht_set'] ) ) { $s['nz'] = array_values( array_diff( array( 'wohl', 'gf', 'kb', 'lust', 'frage', 'tb', 'lb', 'satz' ), array_map( 'sanitize_key', (array) ( $_POST['lbsicht'] ?? array() ) ) ) ); } $l = isset( $s['l'] ) && is_array( $s['l'] ) ? $s['l'] : array();
	foreach ( $bs as $bid => $b ) {
		foreach ( $b[3] as $k => $fl ) {
			if ( isset( $fl[2] ) && isset( $_POST[ 'l_' . $k ] ) ) {
				$l[ $k ] = mxtb_liste_aus_text( wp_unslash( $_POST[ 'l_' . $k ] ), 60 );
			}
		}
	}
	$s['l'] = $l;
	if ( isset( $_POST['pr_set'] ) ) { $s = mxtb_praxis_speichern( $s, $bs, $alt_pr ); }
	if ( isset( $_POST['auto_set'] ) ) {
		$s['auto'] = array_values( array_intersect( array_keys( mxtb_pr_auto_alle() ), array_map( 'sanitize_key', (array) ( $_POST['auto'] ?? array() ) ) ) );
	}
	if ( ! isset( $_POST['pr_set'] ) && isset( $_POST['prg'] ) && is_array( $_POST['prg'] ) ) {
		$prx = array(); $pg = $_POST['prg'];
		foreach ( mxtb_liste( 'pr_tun', $bs['praxis'][3]['pr_tun'][2], $s ) as $nm ) {
			$g = (int) ( $pg[ mxtb_pr_key( $nm ) ] ?? 0 ); if ( $g >= 2 && $g <= 99 ) {
				$prx[ $nm ] = $g;
			}
		}
		$s['prx'] = $prx;
	}
	$eig = array();
	foreach ( $s['eigene'] as $e ) {
		if ( ! empty( $_POST[ 'edel_' . $e['id'] ] ) ) { continue; }
		$e['name'] = isset( $_POST[ 'en_' . $e['id'] ] ) ? mb_substr( trim( sanitize_text_field( wp_unslash( $_POST[ 'en_' . $e['id'] ] ) ) ), 0, 60 ) : $e['name'];
		if ( isset( $_POST[ 'eo_' . $e['id'] ] ) ) { $e['opt'] = mxtb_liste_aus_text( wp_unslash( $_POST[ 'eo_' . $e['id'] ] ), 60 ); }
		if ( '' !== $e['name'] ) { $eig[] = $e; }
	}
	$neu = trim( sanitize_text_field( wp_unslash( $_POST['neu_name'] ?? '' ) ) );
	if ( '' !== $neu ) {
		$eig[] = array( 'id' => substr( md5( $neu . microtime() ), 0, 6 ), 'name' => mb_substr( $neu, 0, 60 ), 'opt' => mxtb_liste_aus_text( wp_unslash( $_POST['neu_opt'] ?? '' ),
			60 ) );
	}
	$s['eigene'] = array_slice( $eig, 0, 12 );
	$gz = array_map( 'sanitize_key', (array) ( $_POST['mz'] ?? array() ) ); $mz = array();
	foreach ( array_keys( mxtb_zeiten() ) as $k ) { if ( in_array( $k, $gz, true ) ) { $mz[] = $k; } } $s['mz'] = $mz;
	foreach ( array_keys( mxtb_zeiten() ) as $k ) {
		if ( in_array( $k, $s['mz'], true ) && isset( $_POST[ 'mzl_' . $k ] ) ) {
			$s['mzl'][ $k ] = mxtb_liste_aus_text( wp_unslash( $_POST[ 'mzl_' . $k ] ), 60 );
		}
	}
	foreach ( array( 'zyk_text' => 'zyk', 'pe_text' => 'pe', 'ov_text' => 'ov' ) as $pk => $sk ) {
		if ( isset( $_POST[ $pk ] ) ) {
			$z = array(); foreach ( preg_split( '/[\s,;]+/', (string) wp_unslash( $_POST[ $pk ] ) ) as $dd ) {
				if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $dd ) && strtotime( $dd ) ) {
					$z[] = $dd;
				}
			}
			sort( $z ); $s[ $sk ] = array_values( array_unique( $z ) );
		}
	}
	if ( isset( $_POST['zyk_len'] ) ) { $zv = (int) $_POST['zyk_len']; $s['zl'] = ( $zv >= 21 && $zv <= 45 ) ? $zv : 0; }
	mxtb_set_save( $s ); mxtb_back( array( 'v' => 'einst', 'tm' => 'einst' ) );
} );
function mxtb_tag_text( $x, $fe, $s, $d ) {
	$o = ''; $pn = mxtb_phasen(); $ph = mxtb_phase( $d, $s );
	if ( $ph ) { $o .= 'Zyklustag ' . $ph['tag'] . ' (' . $pn[ $ph['phase'] ] . ")\n"; }
	if ( ! empty( $x['st'] ) ) { $o .= 'Stimmung: ' . $x['st'] . "/5\n"; } if ( ! empty( $x['en'] ) ) { $o .= 'Energie: ' . $x['en'] . "/5\n"; }
	if ( ! empty( $x['tx'] ) ) { $o .= $x['tx'] . "\n"; }
	foreach ( $x['f'] ?? array() as $k => $v ) {
		if ( 'sp_m' === $k ) { foreach ( (array) $v as $z ) { $o .= 'Sport: ' . mxtb_sp_text( $z ) . "\n"; } continue; }
		if ( 'ern_m' === $k ) {
			foreach ( $v as $i => $m ) {
				if ( '' !== $m['tx'] || $m['t'] || ! empty( $m['r'] ) || mxtb_nw_text( $m ) ) {
					$o .= mxtb_ml_name( $m, $i ) . ': ' . mxtb_ern_text( $m ) . ( $m['t'] ? ' [' . implode( ', ', $m['t'] ) . ']' : '' )
						. ( ! empty( $m['r'] ) ? ' → Körper: ' . implode( ', ', $m['r'] ) : '' ) . "\n";
				}
			}
			continue;
		}
		if ( 'pr_n' === $k ) {
			$z = array();
			foreach ( (array) $v as $nm => $c ) {
				$z[] = $nm . ' ' . (int) $c . ( ! empty( $s['prx'][ $nm ] ) ? '/' . (int) $s['prx'][ $nm ] : '' );
			}
			if ( $z ) {
				$o .= 'Gezählt: ' . implode( ', ', $z ) . "\n";
			}
			continue;
		}
		if ( 'mi_z' === $k ) { foreach ( $v as $zk => $t ) { $o .= ( mxtb_zeiten()[ $zk ] ?? $zk ) . ': ' . implode( ', ', $t ) . "\n"; } continue; }
		if ( in_array( $k, array( 'ern_tags', 'sp_art', 'mi_tags', 'ern_was', 'tr_was', 'tr_ausl', 'tr_reakt', 'tr_dar', 'tr_st' ), true ) || ! isset( $fe[ $k ] ) ) {
			continue;
		}
		$o .= $fe[ $k ][1] . ': ' . ( is_array( $v ) ? implode( ', ', $v ) : $v ) . "\n";
	}
	foreach ( $x['trig'] ?? array() as $t ) {
		$o .= 'Trigger' . ( $t['z'] ? ' um ' . $t['z'] : '' ) . ( $t['a'] ? ' (' . implode( ', ', $t['a'] ) . ')' : '' )
			. ( $t['st'] ? ', Stärke ' . $t['st'] . '/5' : '' ) . ': ' . implode( ' | ', array_filter( array( $t['was'], 'Reaktion: '
			. $t['re'], 'Darunter: ' . $t['da'] ), function ( $q ) {
			return ! in_array( $q, array( '', 'Reaktion: ', 'Darunter: ' ), true );
		} ) ) . "\n";
	}
	return $o;
}
add_action( 'admin_post_mxtb_export', function () {
	mxtb_post_ok(); $s = mxtb_set(); $fe = mxtb_felder( $s ); $o = "Mein privates Tagebuch\n======================\n\n";
	$e = mxtb_eintraege(); krsort( $e );
	foreach ( $e as $d => $x ) { $o .= '## ' . wp_date( 'j.n.Y', strtotime( $d . ' 12:00' ) ) . "\n" . mxtb_tag_text( $x, $fe, $s, $d ) . "\n"; }
	nocache_headers(); header( 'Content-Type: text/plain; charset=utf-8' ); header( 'Content-Disposition: attachment; filename="privates-tagebuch-'
		. gmdate( 'Y-m-d' ) . '.txt"' ); echo $o; exit;
} );

function mxtb_einstellungen() {
	$s = mxtb_set();
	$bs = mxtb_bausteine();
	$act = '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxtb_einst">'
		. wp_nonce_field( 'mxtb', '_wpnonce', true, false );
	$i = '<p class="mxk-small">Was du ausschaltest, verschwindet im Logbuch (Kacheln, Überblick). Schon Eingetragenes bleibt erhalten. „Mein Tag“ hat seine eigene Auswahl.</p><div class="mxtb-chk">';
	foreach ( $bs as $bid => $b ) {
		if ( 'trigger' === $bid || 'gefuehle' === $bid || 'mittel' === $bid ) {
			continue;
		}
		$i .= '<label><input type="checkbox" name="an[]" value="' . esc_attr( $bid ) . '"' . ( in_array( $bid, $s['an'], true ) ? ' checked' : '' )
			. '><span><b>' . $b[0] . ' ' . esc_html( $b[1] ) . '</b><br><small>' . esc_html( $b[2] ) . '</small></span></label>';
	}
	$nz = (array) ( $s['nz'] ?? array() ); // seit 1.960.0: Frage des Tages und tragender Satz im Logbuch ausblendbar
	$sz = mxtb_sz(); $i .= '</div><div class="mxk-card" style="margin:10px 0"><label for="mxtb-sz"><b>💜 Stimmung und Energie eintragen</b></label><select id="mxtb-sz" name="sz" style="width:100%;min-height:44px;margin:6px 0">'
		. '<option value="beide"' . selected( $sz, 'beide', false ) . '>Tagsüber und Abends</option><option value="mittag"' . selected( $sz, 'mittag', false ) . '>Nur Tagsüber</option><option value="abend"' . selected( $sz, 'abend', false ) . '>Nur Abends</option></select>'
		. '<small>Wie oft am Tag du nach Stimmung und Energie gefragt wirst. Schon Eingetragenes bleibt erhalten.</small></div><div class="mxtb-chk">';
	$i .= '<input type="hidden" name="lbsicht_set" value="1">';
	foreach ( array( 'wohl' => array( '💜', 'Wie geht es mir?', 'Stimmung, Energie, Körper und Schlaf.' ), 'gf' => array( '💗', 'Gefühle', 'Gefühle eintippen oder aus Kategorien und Listen wählen.' ), 'kb' => array( '🫀', 'Was meldet dein Körper?', 'Beschwerden und Körpersignale.' ), 'lust' => array( '💞', 'Lust auf Sex', 'Die Frage nach der Lust in „Wie geht es mir?“.' ), 'frage' => array( '❓', 'Frage des Tages', 'Eine kurze Frage pro Tag.' ), 'tb' => array( '📓', 'Tagebuch', 'Frei schreiben, was heute da ist.' ), 'lb' => array( '🌟', 'Lichtblick', 'Was heute gut war, und das Lichtblick-Glas.' ), 'satz' => array( '🌟', 'Mein tragender Satz', 'Ein Satz, der dich durch den Tag trägt.' ) ) as $lk => $lv ) {
		$i .= '<label><input type="checkbox" name="lbsicht[]" value="' . $lk . '"' . ( in_array( $lk, $nz, true ) ? '' : ' checked' ) . '><span><b>' . $lv[0] . ' ' . esc_html( $lv[1] ) . '</b><br><small>' . esc_html( $lv[2] ) . '</small></span></label>';
	}
	$kach = array( array( 'k' => 'bausteine', 'i' => '🧩', 't' => 'Bereiche im Logbuch', 's' => 'Zyklus, Ernährung, Sport und mehr an- oder ausschalten', 'h' => $i
		. '</div>' ) ); // Logbuch-Einstellungen als Kacheln
	if ( in_array( 'praxis', $s['an'], true ) ) { // eigene Einträge der Daily-Karte (seit 1.839.0 auch in Konto & Einstellungen hier, nicht mehr bei den Zählern)
		$i = '<p class="mxk-small"><b>Eigene Einträge</b> (Ziel leer = abhaken, Zahl = hochzählen)</p><input type="hidden" name="pr_set" value="1">';
		foreach ( mxtb_liste( 'pr_tun', $bs['praxis'][3]['pr_tun'][2], $s ) as $nm ) {
			$g = (int) ( $s['prx'][ $nm ] ?? 0 );
			$kk = mxtb_pr_key( $nm );
			$i .= '<div class="mxse-er"><input type="text" name="prn[' . esc_attr( $kk ) . ']" maxlength="40" value="' . esc_attr( $nm ) . '" aria-label="Name">'
				. '<input type="number" name="prg[' . esc_attr( $kk ) . ']" min="2" max="99" value="' . ( $g >= 2 ? $g : '' ) . '" placeholder="Ziel" aria-label="Ziel pro Tag">'
				. '<label class="mxse-del" title="Löschen"><input type="checkbox" name="prd[' . esc_attr( $kk ) . ']" value="1"><span>🗑</span></label></div>';
		}
		$i .= '<div class="mxse-er"><input type="text" name="prneu" maxlength="200" placeholder="＋ Neu, mehrere mit Komma (z. B. Dehnen, Powermoves)" aria-label="Neuer Eintrag"></div>';
		$kach[] = array( 'k' => 'praxis', 'i' => '✅', 't' => 'Tägliche Praxis', 's' => 'Abhaken oder zählen', 'h' => $i );
	}
	if ( in_array( 'zyklus', $s['an'], true ) ) {
		$i = '<div class="mxse-zr"><label for="mxtb-zl">Übliche Zykluslänge (Tage)</label><input type="number" id="mxtb-zl" name="zyk_len" min="21" max="45" value="'
			. ( ! empty( $s['zl'] ) ? (int) $s['zl'] : '' ) . '" placeholder="28"></div>'
			. '<p class="mxk-small">Nur für den Anfang. Sobald du ein paar Perioden eingetragen hast, rechnet die App deine Zykluslänge selbst aus.</p>'
			. '<p class="mxk-small">' . ( ! empty( $GLOBALS['mxtb_einst_zurueck'] ) ? 'Frühere Tage nachtragen: Datum wählen und hinzufügen.' : 'Früher nachtragen: ein Datum pro Zeile, z. B. 2026-10-03.' ) . '</p>';
		// In Konto & Einstellungen wird daraus eine Liste mit Datumswähler (das Textfeld bleibt die Quelle, ein Datum pro Zeile)
		foreach ( array( 'zyk_text' => array( 'zyk', 'mxtb-zt', 'Periodenbeginn' ), 'pe_text' => array( 'pe', 'mxtb-pt', 'Letzter Blutungstag' ), 'ov_text' => array( 'ov', 'mxtb-ot', 'Eisprung (bestätigt)' ) ) as $fn => $fx ) {
			$i .= '<div class="mxse-dl" data-l="' . esc_attr( $fx[2] ) . '"><b>' . esc_html( $fx[2] ) . '</b><textarea id="' . $fx[1] . '" name="' . $fn . '" aria-label="' . esc_attr( $fx[2] . ', ein Datum pro Zeile' ) . '" style="min-height:64px">' . esc_textarea( implode( "\n", $s[ $fx[0] ] ) ) . '</textarea></div>';
		}
		$kach[] = array( 'k' => 'zyklus', 'i' => '🌙', 't' => 'Zyklus', 's' => 'Daten nachtragen', 'h' => $i );
	}
	if ( ! empty( $GLOBALS['mxtb_einst_zurueck'] ) ) {
		$ak = ''; foreach ( $kach as $n => $q ) { $ak .= '<details class="mxse-d"' . ( 0 === $n ? ' open' : '' ) . '><summary><span class="i">' . $q['i'] . '</span><span><b>' . esc_html( $q['t'] ) . '</b><small>' . esc_html( $q['s'] ) . '</small></span></summary><div class="mxse-di">' . $q['h'] . '</div></details>'; }
		return $act . '<input type="hidden" name="zurueck" value="' . esc_attr( $GLOBALS['mxtb_einst_zurueck'] ) . '"><input type="hidden" name="k" value="logbuch">' . $ak . '<p><button class="mxk-btn">Speichern</button></p></form>'; // „Alles als Text laden“ steht in Konto & Einstellungen unter „Meine Daten"
	}
	$h = $act . ( ! empty( $GLOBALS['mxtb_einst_zurueck'] ) ? '<input type="hidden" name="zurueck" value="' . esc_attr( $GLOBALS['mxtb_einst_zurueck'] )
		. '"><input type="hidden" name="k" value="logbuch">' : '' ) . mxco_kacheln( 'mxtb-einst-k', $kach );
	$h .= '<p><button class="mxk-btn">Einstellungen speichern</button></p></form>';
	$h .= mxtb_sec( 'Deine Daten', '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxtb_export">'
		. wp_nonce_field( 'mxtb', '_wpnonce', true, false ) . '<button class="mxk-btn mxk-btn2">Alles als Text laden</button></form><p class="mxk-small">Löschen einzelner Tage geht im Verlauf.</p>',
		false );
	return $h;
}

// ---------------------------------------------------------------------------
// Verlauf
// ---------------------------------------------------------------------------
function mxtb_vz( $l, $v ) { return '' === trim( (string) $v ) ? '' : '<p class="mxtb-vz"><b>' . esc_html( $l ) . '</b> ' . $v . '</p>'; }
function mxtb_vl( $a ) { return esc_html( implode( ', ', array_filter( (array) $a, 'strlen' ) ) ); }
// Ein Tag im Verlauf: array( kurze Vorschau, ganzer Tag ) als HTML
function mxtb_verlauf_tag( $x, $s ) {
	$f = $x['f'] ?? array(); $o = ''; $sk = function ( $k ) use ( $f ) { return ! empty( $f[ $k ] ) ? (int) $f[ $k ] . '/5' : ''; };
	if ( ! empty( $x['tx'] ) ) { $o .= '<p class="mxtb-vt">' . nl2br( esc_html( $x['tx'] ) ) . '</p>'; }
	$o .= mxtb_vz( 'Gefühle', mxtb_vl( $f['gf_tags'] ?? array() ) );
	$o .= mxtb_vz( 'Zyklus', mxtb_vl( $f['zy_besch'] ?? array() ) );
	$sl = array_filter( array( $f['ko_dauer'] ?? '', $sk( 'ko_schlaf' ) ? 'Qualität ' . $sk( 'ko_schlaf' ) : '', $f['ko_genug'] ?? '' ),
		'strlen' );
	$o .= mxtb_vz( 'Schlaf', esc_html( implode( ' · ', $sl ) ) );
	$kp = array_filter( array( $sk( 'ko_gesamt' ) ? 'Gefühl ' . $sk( 'ko_gesamt' ) : '', mxtb_vl( $f['ko_besch'] ?? array() ), esc_html( (string) ( $f['ko_frei'] ?? '' ) ) ),
		'strlen' );
	$o .= mxtb_vz( 'Körper', implode( ' · ', $kp ) );
	$nh = array_filter( array( $sk( 'be_stim' ) ? 'Wirkung auf mich ' . $sk( 'be_stim' ) : '', $sk( 'be_gefuehlt' ) ? 'gefühlt '
		. $sk( 'be_gefuehlt' ) : '', $sk( 'be_naehe' ) ? 'tatsächlich ' . $sk( 'be_naehe' ) : '', mxtb_vl( $f['be_gedanken'] ?? array() ),
		mxtb_vl( $f['be_koerper'] ?? array() ) ), 'strlen' );
	$o .= mxtb_vz( 'Beziehung', implode( ' · ', $nh ) );
	$bg = array_filter( array( $sk( 'be_ich' ) ? 'mein Zustand → Beziehung ' . $sk( 'be_ich' ) : '', mxtb_vl( $f['be_ich_tags'] ?? array() ),
		$sk( 'be_partner' ) ? 'Zustand des anderen → Beziehung ' . $sk( 'be_partner' ) : '', mxtb_vl( $f['be_partner_tags'] ?? array() ) ),
		'strlen' );
	$o .= mxtb_vz( 'Gegenseite', implode( ' · ', $bg ) );
	$o .= mxtb_vz( 'Besonders', esc_html( (string) ( $f['be_notiz'] ?? '' ) ) );
	$es = array(); $m = isset( $f['ern_m'] ) && is_array( $f['ern_m'] ) ? $f['ern_m'] : array();
	$kopf = array_filter( array( $f['ern_anz'] ?? '', $f['ern_snack'] ?? '', ( $f['ern_fasten'] ?? '' ) && 'Kein Fasten' !== $f['ern_fasten'] ? 'Fasten '
		. $f['ern_fasten'] : '' ), 'strlen' );
	if ( $kopf ) {
		$es[] = '<i>' . esc_html( implode( ' · ', $kopf ) ) . '</i>';
	}
	foreach ( $m as $i => $z ) {
		if ( '' !== ( $z['tx'] ?? '' ) || ! empty( $z['t'] ) || ! empty( $z['r'] ) || mxtb_nw_text( $z ) ) {
			$es[] = esc_html( mxtb_ml_name( $z, $i ) ) . ': ' . esc_html( mxtb_ern_text( $z ) ) . ( ! empty( $z['t'] ) ? ' ['
				. mxtb_vl( $z['t'] ) . ']' : '' ) . ( ! empty( $z['r'] ) ? ' → ' . mxtb_vl( $z['r'] ) : '' ) . ( mxtb_nw_text( $z ) ? ' <small>('
				. esc_html( mxtb_nw_text( $z ) ) . ')</small>' : '' );
		}
	}
	if ( mxtb_nw_summe( $m ) ) { $es[] = '<b>Zusammen:</b> ' . esc_html( mxtb_nw_summe( $m ) ); }
	$o .= mxtb_vz( 'Essen', implode( '<br>', $es ) );
	$spl = array();
	foreach ( (array) ( $f['sp_m'] ?? array() ) as $z ) {
		$spl[] = esc_html( mxtb_sp_text( $z ) );
	}
	$o .= mxtb_vz( 'Sport', implode( '<br>', $spl ) );
	$pn = isset( $f['pr_n'] ) && is_array( $f['pr_n'] ) ? $f['pr_n'] : array(); $pr = array();
	foreach ( (array) ( $f['pr_tun'] ?? array() ) as $nm ) {
		$pr[] = isset( $pn[ $nm ] ) ? $nm . ' ' . (int) $pn[ $nm ] . ( ! empty( $s['prx'][ $nm ] ) ? '/' . (int) $s['prx'][ $nm ] : '' )
			. ' ✓' : $nm . ' ✓';
	}
	foreach ( $pn as $nm => $c ) {
		if ( ! in_array( $nm, (array) ( $f['pr_tun'] ?? array() ), true ) ) {
			$pr[] = $nm . ' ' . (int) $c . ( ! empty( $s['prx'][ $nm ] ) ? '/' . (int) $s['prx'][ $nm ] : '' );
		}
	}
	$o .= mxtb_vz( 'Praxis', esc_html( implode( ', ', $pr ) ) );
	$mt = array(); foreach ( (array) ( $f['mi_z'] ?? array() ) as $zk => $t ) { $mt[] = esc_html( mxtb_zeiten()[ $zk ] ?? $zk ) . ': ' . mxtb_vl( $t ); }
	$o .= mxtb_vz( 'Supplemente', implode( '<br>', $mt ) );
	$dk = array();
	foreach ( array( 'morgen' => 'Morgens', 'mittag' => 'Tagsüber', 'abend' => 'Abends', 'ganz' => '' ) as $dsl => $dnm ) {
		$dv = trim( (string) ( $f[ 'da_text_' . $dsl ] ?? '' ) );
		if ( '' !== $dv ) {
			$dk[] = array( $dnm, $dv );
		}
	}
	if ( ! $dk && '' !== trim( (string) ( $f['da_text'] ?? '' ) ) ) { $dk[] = array( '', trim( (string) $f['da_text'] ) ); }
	$dh = array();
	foreach ( $dk as $dz ) {
		$dh[] = ( '' !== $dz[0] && count( $dk ) > 1 ? '<i>' . esc_html( $dz[0] ) . ':</i> ' : '' ) . nl2br( esc_html( $dz[1] ) );
	}
	$o .= mxtb_vz( 'Lichtblicke und Dankbarkeit', implode( '<br>', $dh ) );
	foreach ( $s['eigene'] as $ei ) { if ( ! empty( $f[ 'e_' . $ei['id'] ] ) ) { $o .= mxtb_vz( $ei['name'], mxtb_vl( $f[ 'e_' . $ei['id'] ] ) ); } }
	foreach ( $x['trig'] ?? array() as $t ) {
		$kopf = ( $t['z'] ? esc_html( $t['z'] ) . ' Uhr' : 'Trigger' ) . ( $t['st'] ? ' · Stärke ' . (int) $t['st'] . '/5' : '' )
			. ( $t['a'] ? ' · ' . mxtb_vl( $t['a'] ) : '' );
		$o .= '<div class="mxtb-vtr"><b>⚡ ' . $kopf . '</b>' . ( '' !== $t['was'] ? '<p>' . nl2br( esc_html( $t['was'] ) )
			. '</p>' : '' ) . ( '' !== $t['re'] ? '<p><i>Reaktion:</i> ' . nl2br( esc_html( $t['re'] ) ) . '</p>' : '' )
			. ( '' !== $t['da'] ? '<p><i>Darunter:</i> ' . nl2br( esc_html( $t['da'] ) ) . '</p>' : '' ) . '</div>';
	}
	// Vorschau (zugeklappt): nur das Wichtigste
	$gf = (array) ( $f['gf_tags'] ?? array() ); $v = array();
	if ( $gf ) { $v[] = '💗 ' . esc_html( implode( ', ', array_slice( $gf, 0, 3 ) ) ) . ( count( $gf ) > 3 ? ' +' . ( count( $gf ) - 3 ) : '' ); }
	if ( ! empty( $x['trig'] ) ) { $v[] = '⚡ ' . count( $x['trig'] ) . ' Trigger'; }
	if ( $pr ) { $v[] = '✅ ' . count( $pr ); }
	$kurz = ( ! empty( $x['tx'] ) ? '<span class="mxtb-vx">' . esc_html( mb_strimwidth( preg_replace( '/\s+/u', ' ', $x['tx'] ), 0, 90,
		' …' ) ) . '</span>' : '' ) . ( $v ? '<span class="mxtb-vx">' . implode( ' · ', $v ) . '</span>' : '' );
	return array( $kurz, $o );
}
// Verlauf als gemeinsame Liste (Suche, Jahr und Monat wählbar, Karten oder Liste, Detailansicht, alles einklappbar)
function mxtb_verlauf_liste( $e, $s, $pn ) {
	$it = array(); $au = esc_url( admin_url( 'admin-post.php' ) ); $nonce = wp_nonce_field( 'mxtb', '_wpnonce', true, false );
	foreach ( $e as $d => $x ) {
		$ph = mxtb_phase( $d, $s ); list( $kurz, $voll ) = mxtb_verlauf_tag( $x, $s );
		if ( in_array( $d, $s['in'], true ) ) { $voll .= '<p class="mxtb-vz"><b>Zyklus</b> intim gewesen</p>'; }
		$b = array(); if ( ! empty( $x['st'] ) ) { $b[] = 'Stimmung ' . (int) $x['st'] . '/5'; } if ( ! empty( $x['en'] ) ) { $b[] = 'Energie ' . (int) $x['en'] . '/5'; }
		$unter = implode( ' · ', array_filter( array( $ph ? 'Zyklustag ' . (int) $ph['tag'] . ' · ' . $pn[ $ph['phase'] ] : '', implode( ' · ', $b ) ) ) );
		$txt = trim( ! empty( $x['tx'] ) ? (string) $x['tx'] : wp_strip_all_tags( (string) $kurz ) ); $ts = strtotime( $d . ' 12:00' ); $tt = date_i18n( 'D, j. F Y', $ts );
		$it[] = array( 'ts' => $ts, 'k' => 'd', 'ic' => '📓', 'titel' => $tt, 'unter' => $unter, 'text' => $txt,
			'detail' => '<h3>📓 ' . esc_html( $tt ) . '</h3>' . ( $unter ? '<p class="mxvl-meta">' . esc_html( $unter ) . '</p>' : '' ) . ( '' !== $voll ? $voll : '<p class="mxk-small">Nur Stimmung und Energie eingetragen.</p>' )
				. '<div class="mxtb-sw" style="margin-top:12px"><a class="mxk-btn mxk-btn2" style="padding:8px 18px;font-size:14px" href="' . esc_url( mxtb_url( array( 'd' => $d ) ) ) . '">Bearbeiten</a>'
				. '<form method="post" action="' . $au . '" onsubmit="return confirm(\'Diesen Tag wirklich löschen?\')"><input type="hidden" name="action" value="mxtb_del"><input type="hidden" name="d" value="' . esc_attr( $d ) . '">' . $nonce . '<button class="mxk-btn mxk-btn2" style="padding:8px 18px;font-size:14px">Löschen</button></form></div>' );
	}
	return mxvl_html( $it, array( 'suche' => 'Im Logbuch suchen …', 'sichtbar' => 60 ) );
}
function mxtb_verlauf() {
	$s = mxtb_set(); $e = mxtb_eintraege(); krsort( $e ); $pn = mxtb_phasen();
	if ( ! $e ) { return '<div class="mxk-card"><p>Hier erscheinen deine Einträge, sobald du den ersten gespeichert hast.</p></div>'; }
	if ( function_exists( 'mxvl_html' ) ) { return mxtb_verlauf_liste( $e, $s, $pn ); }
	$alle = isset( $_GET['alle'] ); $n = 0; $h = '<p class="mxk-small" style="margin:0 0 6px">Tipp auf einen Tag, um ihn ganz zu öffnen.</p>';
	foreach ( $e as $d => $x ) {
		if ( ! $alle && ++$n > 60 ) {
			$h .= '<p><a class="mxk-btn mxk-btn2" href="' . esc_url( mxtb_url( array( 'v' => 'muster', 'alle' => 1 ) ) )
				. '">Alle Einträge zeigen</a></p>';
			break;
		}
		$ph = mxtb_phase( $d, $s );
		list( $kurz, $voll ) = mxtb_verlauf_tag( $x, $s );
		if ( in_array( $d, $s['in'], true ) ) {
			$voll .= '<p class="mxtb-vz"><b>Zyklus</b> intim gewesen</p>';
		}
		$b = '';
		if ( ! empty( $x['st'] ) ) {
			$b .= '<span class="mxtb-vb">Stimmung ' . (int) $x['st'] . '/5</span>';
		}
		if ( ! empty( $x['en'] ) ) {
			$b .= '<span class="mxtb-vb">Energie ' . (int) $x['en'] . '/5</span>';
		}
		$h .= '<details class="mxtb-vk"><summary><span class="mxtb-vs"><b>' . esc_html( date_i18n( 'D, j. F Y', strtotime( $d
			. ' 12:00' ) ) ) . '</b>' . ( $ph ? '<small>Zyklustag ' . (int) $ph['tag'] . ' · ' . esc_html( $pn[ $ph['phase'] ] )
			. '</small>' : '' ) . ( $b ? '<span class="mxtb-vbs">' . $b . '</span>' : '' ) . $kurz . '</span></summary>'
			. ( '' !== $voll ? $voll : '<p class="mxk-small">Nur Stimmung und Energie eingetragen.</p>' )
			. '<div class="mxtb-sw" style="margin-top:12px"><a class="mxk-btn mxk-btn2" style="padding:8px 18px;font-size:14px" href="'
				. esc_url( mxtb_url( array( 'd' => $d ) ) ) . '">Bearbeiten</a>'
			. '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" onsubmit="return confirm(\'Diesen Tag wirklich löschen?\')"><input type="hidden" name="action" value="mxtb_del"><input type="hidden" name="d" value="'
				. esc_attr( $d ) . '">' . wp_nonce_field( 'mxtb', '_wpnonce', true, false ) . '<button class="mxk-btn mxk-btn2" style="padding:8px 18px;font-size:14px">Löschen</button></form></div></details>';
	}
	return $h;
}

// ---------------------------------------------------------------------------
// Auswertung: Was fällt auf?
// ---------------------------------------------------------------------------
function mxtb_avg( $a ) { return $a ? array_sum( $a ) / count( $a ) : null; }
function mxtb_f1( $n ) { return null === $n ? '–' : number_format_i18n( $n, 1 ); }

// Rolle eines Feldes: e = Ergebnis (Gefühl, Trigger, Beschwerde, Traum), a = möglicher Einfluss (Essen, Schlaf, Sport, Praxis, Mittel, Zyklusphase), b = beides (Beziehung: wirkt auf mich und ist selbst ein Gefühl), x = wird nicht ausgewertet (Freitext)
function mxtb_rolle( $k, $g ) {
	if ( in_array( $k, array( 'ern_reakt', 'be_gedanken', 'be_koerper', 'zy_besch', 'ko_besch', 'ko_gesamt', 'gf_tags' ), true ) || in_array( $g,
		array( 'gefuehle', 'trigger' ), true ) ) {
		return 'e';
	}
	if ( in_array( $k, array( 'be_stim', 'be_ich', 'be_partner', 'be_naehe', 'be_gefuehlt', 'be_ich_tags', 'be_partner_tags' ), true ) ) { return 'b'; }
	if ( 0 === strpos( (string) $k, 'be_' ) ) { return 'x'; }
	return 'a';
}
function mxtb_plus_tage( $d, $n ) { return gmdate( 'Y-m-d', strtotime( $d . ' 12:00:00 UTC' ) + (int) $n * DAY_IN_SECONDS ); }
function mxtb_gross( $t ) { $t = trim( (string) $t ); return '' === $t ? '' : mb_strtoupper( mb_substr( $t, 0, 1 ) ) . mb_substr( $t, 1 ); }
function mxtb_slot_von_zeit( $z ) {
	if ( preg_match( '/^(\d{1,2}):/', (string) $z, $mm ) ) {
		$h = (int) $mm[1];
		return $h < 12 ? 'morgen' : ( $h < 18 ? 'mittag' : 'abend' );
	}
	return '';
}
function mxtb_ern_gname() {
	return array( 'xp' => 'Protein', 'xk' => 'Gesunde Kohlenhydrate', 'xu' => 'Ungesunde Kohlenhydrate', 'xf' => 'Fett & Gemüse', 'xs' => 'Sonstiges' );
}
// Speisen einer Mahlzeit nach Gruppen (Snacks nur mit Text werden automatisch zugeordnet)
function mxtb_ern_gruppen( $z ) {
	$g = array(); foreach ( array( 'xp', 'xk', 'xu', 'xf', 'xs' ) as $k ) { if ( ! empty( $z[ $k ] ) ) { $g[ $k ] = (array) $z[ $k ]; } }
	if ( ! $g && '' !== trim( (string) ( $z['tx'] ?? '' ) ) ) { foreach ( mxtb_ern_zuordnen( $z['tx'] ) as $k => $l ) { if ( $l ) { $g[ $k ] = $l; } } }
	return $g;
}
// Einzelne Speise (z. B. "Protein: Huhn") im Gegensatz zu den Gruppen ("Ernährung: Ungesunde Kohlenhydrate")
function mxtb_einzelspeise( $l ) { foreach ( mxtb_ern_gname() as $n ) { if ( 0 === strpos( (string) $l, $n . ': ' ) ) { return true; } } return false; }
// Histamin-typische Reaktionen (aus den Auswahllisten: Reaktion aufs Essen und Beschwerden), für „Histamin-Reaktion“ im Tagesvergleich
function mxtb_histamin_liste() {
	$g = mxtb_gruppen_def(); $o = array();
	foreach ( array( 'ern_reakt' => 'Haut und Histamin', 'ko_besch' => 'Histamin und Mastzellen' ) as $f => $gn ) {
		if ( isset( $g[ $f ][ $gn ][1] ) ) {
			$o = array_merge( $o, (array) $g[ $f ][ $gn ][1] );
		}
	}
	return array_values( array_unique( $o ) );
}
// Feste Ernährungs-Etiketten mit eigener Kachel (kommen deshalb nicht noch einmal unter „Das tut dir gut“)
function mxtb_fest_ernaehrung() {
	return array( 'Ernährung: Ungesunde Kohlenhydrate', 'Ernährung: Gesunde Kohlenhydrate', 'Ernährung: Protein ohne Kohlenhydrate', 'Ernährung: Wenig Carbs',
		'Ernährung: Viele Carbs', 'Ernährung: Mahlzeit ohne Protein', 'Ernährung: Protein', 'Ernährung: Fett & Gemüse', 'Ernährung: Histamin-Reaktion' );
}
// Merkmale eines Tages: Anzeigename => array( Gruppe, Rolle, Tageszeit ). Alles aus dem Logbuch: Felder, Mahlzeiten (nach Gruppen), Mittel, Praxis, Sport, Dank, Tagebuch, Zyklus, Trigger.
function mxtb_merkmale( $d, $x, $s, $fe, $bs ) {
	$m = array(); $so = array( 'morgen' => 0, 'mittag' => 1, 'abend' => 2 ); $gn = mxtb_ern_gname();
	$put = function ( $l, $g, $r, $sl = '' ) use ( &$m, $so ) {
		if ( ! isset( $m[ $l ] ) ) {
			$m[ $l ] = array( $g, $r, $sl );
		} elseif ( '' !== $sl && ( '' === $m[ $l ][2] || $so[ $sl ] < $so[ $m[ $l ][2] ] ) ) {
			$m[ $l ][2] = $sl;
		}
	};
	foreach ( $fe as $k => $fl ) {
		$g = $fl[3]; if ( 'trigger' === $g || ! isset( $x['f'][ $k ] ) || in_array( $k, array( 'ern_anz', 'ern_snack' ), true ) ) { continue; }
		$v = $x['f'][ $k ]; $gl = isset( $bs[ $g ] ) ? $bs[ $g ][1] : $fl[1]; $r = mxtb_rolle( $k, $g );
		if ( in_array( $fl[0], array( 'chips', 'check', 'wahl' ), true ) ) {
			if ( 'ko_dauer' === $k ) { $gl = 'Schlaf'; }
			foreach ( (array) $v as $o ) {
				if ( 'ko_genug' === $k ) {
					$sm = array( 'Genug' => 'Genug Schlaf', 'Zu wenig' => 'Zu wenig Schlaf', 'Gerade so' => 'Gerade so genug Schlaf' );
					$put( 'Schlaf: ' . ( $sm[ $o ] ?? $o ), $g, $r );
				} else {
					$put( $gl . ': ' . $o, $g, $r );
				}
			}
		} elseif ( 'skala' === $fl[0] ) {
			$kn = array( 'be_stim' => 'Beziehung heute', 'be_ich' => 'Mein Beitrag zur Beziehung', 'be_partner' => 'Beitrag des anderen zur Beziehung',
				'ko_schlaf' => 'Schlafqualität', 'ko_gesamt' => 'Körpergefühl' );
			$kurz = $kn[ $k ] ?? preg_replace( '/\s*\(.*$/u', '', $fl[1] );
			if ( $v <= 2 ) {
				$put( $kurz . ' niedrig', $g, $r );
			} elseif ( $v >= 4 ) {
				$put( $kurz . ' hoch', $g, $r );
			}
		}
	}
	// Essen: jede Speise unter ihrer Gruppe, dazu die Gruppen selbst (z. B. ungesunde Kohlenhydrate)
	foreach ( (array) ( $x['f']['ern_m'] ?? array() ) as $mi => $z ) {
		if ( ! is_array( $z ) ) { continue; } $gr = mxtb_ern_gruppen( $z ); if ( ! $gr ) { continue; }
		$kk = (int) ( $z['k'] ?? $mi ); $sl = isset( $z['z'] ) && isset( $so[ $z['z'] ] ) ? $z['z'] : mxtb_k_slot( $kk );
		foreach ( $gr as $gk => $li ) { foreach ( $li as $it ) { $put( $gn[ $gk ] . ': ' . mxtb_gross( $it ), 'ernaehrung', 'a', $sl ); } }
		if ( ! empty( $gr['xu'] ) ) { $put( 'Ernährung: Ungesunde Kohlenhydrate', 'ernaehrung', 'a', $sl ); }
		if ( ! empty( $gr['xk'] ) ) { $put( 'Ernährung: Gesunde Kohlenhydrate', 'ernaehrung', 'a', $sl ); }
		if ( ! empty( $gr['xp'] ) ) { $put( 'Ernährung: Protein', 'ernaehrung', 'a', $sl ); }
		if ( ! empty( $gr['xf'] ) ) { $put( 'Ernährung: Fett & Gemüse', 'ernaehrung', 'a', $sl ); }
			if ( 3 !== $kk ) {
				if ( empty( $gr['xk'] ) && empty( $gr['xu'] ) && ! empty( $gr['xp'] ) ) { $put( 'Ernährung: Protein ohne Kohlenhydrate', 'ernaehrung', 'a', $sl ); }
				if ( empty( $gr['xp'] ) ) { $put( 'Ernährung: Mahlzeit ohne Protein', 'ernaehrung', 'a', $sl ); }
			}
		
	}
	if ( array_intersect( array_merge( (array) ( $x['f']['ern_reakt'] ?? array() ), (array) ( $x['f']['ko_besch'] ?? array() ) ), mxtb_histamin_liste() ) ) {
		$put( 'Ernährung: Histamin-Reaktion', 'ernaehrung', 'a' );
	}
	foreach ( (array) ( $x['f']['mi_z'] ?? array() ) as $zk => $t ) {
		foreach ( (array) $t as $o ) {
			$put( 'Supplemente ' . mb_strtolower( mxtb_zeiten()[ $zk ] ?? $zk ) . ': ' . $o, 'mittel', 'a', mxtb_mittel_heim( $zk ) );
		}
	}
	foreach ( (array) ( $x['f']['pr_n'] ?? array() ) as $nm => $c ) { if ( (int) $c > 0 ) { $put( 'Tägliche Praxis: ' . $nm, 'praxis', 'a' ); } }
	$min = 0; foreach ( (array) ( $x['f']['sp_m'] ?? array() ) as $z ) { if ( is_array( $z ) ) { $min += (int) ( $z['m'] ?? 0 ); } }
	if ( $min >= 30 ) { $put( 'Sport: 30 Minuten oder mehr', 'sport', 'a' ); } elseif ( $min > 0 ) { $put( 'Sport: unter 30 Minuten', 'sport', 'a' ); }
	foreach ( array( 'da_text', 'da_text_morgen', 'da_text_mittag', 'da_text_abend', 'da_text_ganz' ) as $dk ) {
		if ( '' !== trim( (string) ( $x['f'][ $dk ] ?? '' ) ) ) {
			$put( 'Lichtblicke und Dank: eingetragen', 'dank', 'a' );
			break;
		}
	}
	if ( '' !== trim( (string) ( $x['tx'] ?? '' ) ) ) { $put( 'Tagebuch: geschrieben', 'tagebuch', 'a' ); }
	if ( in_array( $d, (array) ( $s['in'] ?? array() ), true ) ) { $put( 'Zyklus: Intim gewesen', 'intim', 'a' ); }
	$tr = $x['trig'] ?? array();
	foreach ( $tr as $t ) {
		$sl = mxtb_slot_von_zeit( $t['z'] ?? '' ); $put( 'Trigger: ja', 'trigger', 'e', $sl );
		foreach ( (array) ( $t['a'] ?? array() ) as $o ) { $put( 'Trigger durch ' . $o, 'trigger', 'e', $sl ); }
		if ( (int) ( $t['st'] ?? 0 ) >= 4 ) { $put( 'Trigger: starker', 'trigger', 'e', $sl ); }
		if ( preg_match( '/^(\d{1,2}):/', (string) ( $t['z'] ?? '' ), $mm ) ) {
			$hh = (int) $mm[1];
			$put( $hh < 12 ? 'Trigger: morgens' : ( $hh < 18 ? 'Trigger: tagsüber' : 'Trigger: abends' ), 'trigger', 'e', $sl );
		}
	}
	if ( count( $tr ) >= 2 ) { $put( 'Trigger: mehrere am Tag', 'trigger', 'e' ); }
	$ph = mxtb_phase( $d, $s ); $pn = mxtb_phasen(); if ( $ph ) { $put( 'Phase: ' . $pn[ $ph['phase'] ], 'phase', 'a' ); }
	return $m;
}
// Die Auswertung ("Was fällt auf?", Muster) wird nur neu gerechnet, wenn sich Einträge, Einstellungen oder der Tag ändern.
// Sonst kommt das fertige Ergebnis aus dem Zwischenspeicher (pro Aufruf und bis zu 12 Stunden).
function mxtb_muster_daten() {
	static $c = array();
	$uid = get_current_user_id(); $e = mxtb_eintraege();
	$h = md5( serialize( array( $e, mxtb_set(), current_time( 'Y-m-d' ), defined( 'MXC_VERSION' ) ? MXC_VERSION : '' ) ) );
	if ( isset( $c[ $uid ] ) && $c[ $uid ][0] === $h ) { return $c[ $uid ][1]; }
	$t = function_exists( 'get_transient' ) ? get_transient( 'mxtb_md_' . $uid ) : false;
	if ( is_array( $t ) && ( $t['h'] ?? '' ) === $h && is_array( $t['d'] ?? null ) ) { $c[ $uid ] = array( $h, $t['d'] ); return $t['d']; }
	$d = mxtb_muster_rechnen();
	$c[ $uid ] = array( $h, $d );
	if ( function_exists( 'set_transient' ) ) { set_transient( 'mxtb_md_' . $uid, array( 'h' => $h, 'd' => $d ), 12 * HOUR_IN_SECONDS ); }
	return $d;
}
function mxtb_muster_rechnen() {
	$s = mxtb_set(); $e = mxtb_eintraege(); $fe = mxtb_felder( $s ); $bs = mxtb_bausteine();
	$o = array( 'n' => 0, 'gesamt' => array(), 'vergleich' => array(), 'phasen' => array(), 'folge' => array(), 'essen' => array(), 'zeit' => array() );
	$mk = array(); $gr = array(); $used = array(); $cnt = array(); $tage = array(); $so = array( 'morgen' => 0, 'mittag' => 1, 'abend' => 2 );
	foreach ( $e as $d => $x ) {
		$mk[ $d ] = mxtb_merkmale( $d, $x, $s, $fe, $bs ); $u = array( 'trigger' => 1 );
		foreach ( $mk[ $d ] as $l => $info ) { $u[ $info[0] ] = 1; if ( ! isset( $gr[ $l ] ) ) { $gr[ $l ] = $info; } $cnt[ $l ] = ( $cnt[ $l ] ?? 0 ) + 1; }
		$used[ $d ] = $u; if ( ! empty( $x['st'] ) || ! empty( $x['en'] ) ) { $tage[ $d ] = $x; }
	}
	$o['n'] = count( $tage ); if ( ! $tage ) { return $o; }
	// Nur belastbare Vergleiche: keine Einzelspeisen gegen alles (nur Gruppen), Gewohnheiten (Praxis, Mittel, Dank, Tagebuch) nur wenn fast täglich eingetragen (sonst heißt "nicht eingetragen" nicht "nicht gemacht")
	$nd = count( $e );
	$ok = function ( $l, $info ) use ( $cnt, $nd ) {
		if ( 'ernaehrung' === $info[0] && mxtb_einzelspeise( $l ) ) { return false; }
		if ( in_array( $info[0], array( 'praxis', 'mittel', 'dank', 'tagebuch' ), true ) && ( $cnt[ $l ] ?? 0 ) < 0.8 * $nd ) { return false; }
		return true;
	};
	// Nur Bereiche, die Stimmung und Energie plausibel beeinflussen können (Ernährung, Mittel, Sport, Praxis, Schlaf) und die Beziehung für ihre eigene Kachel. Zyklusphase, Dank, Tagebuch und Intimität haben eigene Auswertungen oder wären nur Gegenrichtung.
	$einfl = array( 'ernaehrung', 'mittel', 'sport', 'praxis', 'koerper', 'beziehung' );
	$st = array(); $en = array(); foreach ( $tage as $x ) { if ( ! empty( $x['st'] ) ) { $st[] = $x['st']; } if ( ! empty( $x['en'] ) ) { $en[] = $x['en']; } }
	$o['gesamt'] = array( mxtb_avg( $st ), mxtb_avg( $en ) );
	$mw = function ( $ds ) use ( $e ) {
		$a = array();
		$b = array();
		foreach ( $ds as $d ) {
			$x = $e[ $d ];
			if ( ! empty( $x['st'] ) ) {
				$a[] = $x['st'];
			}
			if ( ! empty( $x['en'] ) ) {
				$b[] = $x['en'];
			}
		}
		return array( mxtb_avg( $a ), mxtb_avg( $b ), count( $ds ) );
	};
	// Störfaktor Zyklus: kommt ein Einfluss vor allem in einer Phase vor?
	$phall = array();
	if ( mxtb_ein( 'zyklus', $s ) && ! empty( $s['zyk'] ) ) {
		foreach ( array_keys( $e ) as $d ) {
			$p = mxtb_phase( $d, $s );
			if ( $p ) {
				$phall[ $d ] = $p['phase'];
			}
		}
	}
	$pbase = array_count_values( $phall );
	$hinweis = function ( $ds, $lab ) use ( $phall, $pbase ) {
		if ( ! $phall || 0 === strpos( (string) $lab, 'Phase: ' ) ) { return null; }
		$c = array(); $n = 0; foreach ( $ds as $d ) { if ( isset( $phall[ $d ] ) ) { $c[ $phall[ $d ] ] = ( $c[ $phall[ $d ] ] ?? 0 ) + 1; $n++; } }
		if ( $n < 4 ) { return null; } arsort( $c ); $p = array_key_first( $c ); $sh = $c[ $p ] / $n; $base = ( $pbase[ $p ] ?? 0 ) / count( $phall );
		return $sh >= 0.6 && $sh - $base >= 0.25 ? array( $p, $c[ $p ], $n ) : null;
	};
	// 1. Einfluss mit/ohne gegen Stimmung und Energie, am selben Tag (lag 0) oder am Folgetag (lag 1), Stimmung und Energie getrennt
	$vergl = function ( $lag, $bereiche ) use ( $gr, $cnt, $mk, $used, $tage, $mw, $hinweis, $ok ) {
		$res = array();
		foreach ( $gr as $l => $info ) {
			if ( ( 'a' !== $info[1] && 'b' !== $info[1] ) || ! in_array( $info[0], $bereiche, true ) || ( $cnt[ $l ] ?? 0 ) < 4 || ! $ok( $l, $info ) ) { continue; }
				$mit = array(); $ohne = array(); $mt = array();
			foreach ( $used as $d => $u ) {
				if ( empty( $u[ $info[0] ] ) ) { continue; } $w = $lag ? mxtb_plus_tage( $d, $lag ) : $d; if ( ! isset( $tage[ $w ] ) ) { continue; }
				if ( isset( $mk[ $d ][ $l ] ) ) { $mit[] = $w; $mt[] = $d; } else { $ohne[] = $w; }
			}
			if ( count( $mit ) < 4 || count( $ohne ) < 4 ) { continue; }
				$a = $mw( $mit ); $b = $mw( $ohne );
			$ds = null !== $a[0] && null !== $b[0] ? $a[0] - $b[0] : null; $de = null !== $a[1] && null !== $b[1] ? $a[1] - $b[1] : null;
			$v = array_filter( array( $ds, $de ), function ( $q ) { return null !== $q; } );
			$res[] = array( 'txt' => $l, 'mit' => $a, 'ohne' => $b, 'g' => $info[0], 'rolle' => $info[1], 'd_st' => $ds, 'd_en' => $de, 'diff' => $v ? array_sum( $v ) / count( $v ) : 0,
				'maxd' => $v ? max( array_map( 'abs', $v ) ) : 0, 'phz' => $hinweis( $mt, $l ) );
		}
		usort( $res, function ( $p, $q ) { return $q['maxd'] <=> $p['maxd']; } );
		return $res;
	};
	$o['vergleich'] = $vergl( 0, $einfl ); $o['folge'] = $vergl( 1, array( 'ernaehrung' ) ); // am nächsten Tag nur für die Ernährungs-Kacheln
	// 3. Essen und Körperreaktion pro Mahlzeit (nur Mahlzeiten, bei denen die Reaktion ausgefüllt wurde)
	$ml = array(); $gn = mxtb_ern_gname();
	foreach ( $e as $d => $x ) {
		foreach ( (array) ( $x['f']['ern_m'] ?? array() ) as $z ) {
			if ( ! is_array( $z ) || empty( $z['r'] ) ) { continue; } $its = array();
			foreach ( mxtb_ern_gruppen( $z ) as $gk => $li ) {
				foreach ( $li as $it ) {
					$its[ $gn[ $gk ] . ': ' . mxtb_gross( $it ) ] = 1;
				}
				if ( 'xu' === $gk ) {
					$its['Ernährung: Ungesunde Kohlenhydrate'] = 1;
				}
				if ( 'xk' === $gk ) {
					$its['Ernährung: Gesunde Kohlenhydrate'] = 1;
				}
			}
			foreach ( (array) ( $z['t'] ?? array() ) as $t ) { $its[ 'Stichwort: ' . $t ] = 1; }
			if ( $its ) { $ml[] = array( $its, array_flip( array_map( 'strval', (array) $z['r'] ) ) ); }
		}
	}
	$N = count( $ml );
	if ( $N >= 8 ) {
		$ic = array(); $rc = array();
		foreach ( $ml as $q ) {
			foreach ( $q[0] as $i => $_ ) {
				$ic[ $i ] = ( $ic[ $i ] ?? 0 ) + 1;
			}
			foreach ( $q[1] as $r => $_ ) {
				$rc[ $r ] = ( $rc[ $r ] ?? 0 ) + 1;
			}
		}
		foreach ( $ic as $i => $n1 ) {
			$ein = mxtb_einzelspeise( $i ); // einzelne Speisen nur bei klarerem Ergebnis
				if ( $n1 < ( $ein ? 5 : 4 ) || $N - $n1 < 4 ) { continue; }
			foreach ( $rc as $r => $nr ) {
				if ( $nr < 3 ) { continue; } $bm = 0; $bo = 0;
				foreach ( $ml as $q ) { $h = isset( $q[1][ $r ] ); if ( isset( $q[0][ $i ] ) ) { if ( $h ) { $bm++; } } elseif ( $h ) { $bo++; } }
				$df = $bm / $n1 - $bo / ( $N - $n1 );
				$sw = $ein ? 0.5 : 0.4; $mb = $ein ? 4 : 3;
					if ( ( $df >= $sw && $bm >= $mb ) || ( $df <= -$sw && $bo >= $mb ) ) {
						$o['essen'][] = array( 'a' => $i, 'b' => (string) $r, 'mit' => array( $bm, $n1 ), 'ohne' => array( $bo, $N - $n1 ), 'diff' => $df,
							'ri' => $df > 0 ? 'häufiger' : 'seltener' );
					}
			}
		}
		usort( $o['essen'], function ( $p, $q ) {
			$c = abs( $q['diff'] ) <=> abs( $p['diff'] ); if ( $c ) {
				return $c;
			}
			$c = $q['mit'][1] <=> $p['mit'][1]; return $c ?: ( (int) mxtb_einzelspeise( $p['a'] ) <=> (int) mxtb_einzelspeise( $q['a'] ) );
		} );
		$sehen = array();
		$o['essen'] = array_values( array_filter( $o['essen'], function ( $r ) use ( &$sehen ) {
			$k = $r['b'] . '|' . implode( ',', $r['mit'] ) . '|' . implode( ',', $r['ohne'] ); if ( isset( $sehen[ $k ] ) ) {
				return false;
			}
			$sehen[ $k ] = 1; return true;
		} ) );
	}
	// 4. Tageszeit: Essen oder Mittel am Morgen/Mittag gegen die Energie in der nächsten Tageszeit desselben Tages
	$folgezeit = array( 'morgen' => 'mittag', 'mittag' => 'abend' );
	foreach ( $gr as $l => $info ) {
		if ( ! in_array( $info[0], array( 'ernaehrung', 'mittel' ), true ) || 'a' !== $info[1] || ( $cnt[ $l ] ?? 0 ) < 4 || ! $ok( $l, $info ) ) { continue; }
		foreach ( $folgezeit as $von => $zu ) {
			$mit = array(); $ohne = array();
			foreach ( $e as $d => $x ) {
				$en1 = (int) ( $x['f'][ 'en_' . $zu ] ?? 0 ); if ( ! $en1 || empty( $used[ $d ][ $info[0] ] ) ) { continue; }
				if ( isset( $mk[ $d ][ $l ] ) ) { if ( $mk[ $d ][ $l ][2] === $von ) { $mit[] = $en1; } } else { $ohne[] = $en1; }
			}
			if ( count( $mit ) < 4 || count( $ohne ) < 4 ) { continue; }
				$df = mxtb_avg( $mit ) - mxtb_avg( $ohne );
			if ( abs( $df ) >= 0.5 ) {
				$o['zeit'][] = array( 'txt' => $l, 'von' => $von, 'zu' => $zu, 'mit' => array( mxtb_avg( $mit ), count( $mit ) ), 'ohne' => array( mxtb_avg( $ohne ),
					count( $ohne ) ), 'diff' => $df );
			}
		}
	}
	usort( $o['zeit'], function ( $p, $q ) { return abs( $q['diff'] ) <=> abs( $p['diff'] ); } );
	// 5. Zyklus im Detail
	if ( mxtb_ein( 'zyklus', $s ) && $s['zyk'] ) {
		$grp = array(); foreach ( array_keys( mxtb_phasen() ) as $p ) { $grp[ $p ] = array(); }
		foreach ( $e as $d => $x ) { $ph = mxtb_phase( $d, $s ); if ( $ph ) { $grp[ $ph['phase'] ][] = $d; } }
		foreach ( $grp as $p => $ds ) {
			if ( ! $ds ) { continue; }
			$st2 = array();
			$en2 = array();
			$nae = array();
			$trn = 0;
			$trs = array();
			$zaehl = array( 'Gefühle' => array(), 'Beschwerden' => array(), 'Trigger durch' => array() );
			foreach ( $ds as $d ) {
				$x = $e[ $d ];
				if ( ! empty( $x['st'] ) ) {
					$st2[] = $x['st'];
				}
				if ( ! empty( $x['en'] ) ) {
					$en2[] = $x['en'];
				}
				if ( ! empty( $x['f']['be_stim'] ) ) {
					$nae[] = $x['f']['be_stim'];
				} elseif ( ! empty( $x['f']['be_naehe'] ) ) {
					$nae[] = $x['f']['be_naehe'];
				}
				foreach ( $x['trig'] ?? array() as $t ) {
					$trn++;
					if ( $t['st'] ) {
						$trs[] = $t['st'];
					}
					foreach ( $t['a'] as $a ) {
						$zaehl['Trigger durch'][ $a ] = ( $zaehl['Trigger durch'][ $a ] ?? 0 ) + 1;
					}
				}
				foreach ( (array) ( $x['f']['gf_tags'] ?? array() ) as $a ) { $zaehl['Gefühle'][ $a ] = ( $zaehl['Gefühle'][ $a ] ?? 0 ) + 1; }
				foreach ( array_merge( (array) ( $x['f']['zy_besch'] ?? array() ), (array) ( $x['f']['ko_besch'] ?? array() ) ) as $a ) {
					$zaehl['Beschwerden'][ $a ] = ( $zaehl['Beschwerden'][ $a ] ?? 0 ) + 1;
				}
			}
			foreach ( $zaehl as $zk => $arr ) { arsort( $arr ); $zaehl[ $zk ] = array_slice( $arr, 0, 4, true ); }
			$o['phasen'][ $p ] = array( 'tage' => count( $ds ), 'st' => mxtb_avg( $st2 ), 'en' => mxtb_avg( $en2 ), 'nae' => mxtb_avg( $nae ),
				'trn' => $trn, 'trs' => mxtb_avg( $trs ), 'z' => $zaehl );
		}
	}
	return $o;
}

// Stimmung und Energie im Tagesverlauf (Morgens, Mittags, Abends) und nach Wochentag, für alle, auch ohne Zyklus
function mxtb_tag_daten() {
	$e = mxtb_eintraege(); $g = function_exists( 'mxtg_daten' ) ? mxtg_daten( get_current_user_id() ) : array();
	$sl = array( 'morgen' => array( 's' => array(), 'e' => array() ), 'mittag' => array( 's' => array(), 'e' => array() ), 'abend' => array( 's' => array(),
		'e' => array() ) );
	foreach ( $g as $x ) {
		foreach ( (array) ( $x['c'] ?? array() ) as $k => $c ) {
			if ( isset( $sl[ $k ] ) && ! empty( $c['s'] ) ) {
				$sl[ $k ]['s'][] = (int) $c['s'];
			}
		}
	}
	foreach ( $e as $x ) { foreach ( array_keys( $sl ) as $k ) { $v = (int) ( $x['f'][ 'en_' . $k ] ?? 0 ); if ( $v ) { $sl[ $k ]['e'][] = $v; } } }
	$o = array( 'slots' => array(), 'wt' => array() );
	foreach ( $sl as $k => $a ) {
		if ( count( $a['s'] ) >= 3 || count( $a['e'] ) >= 3 ) {
			$o['slots'][ $k ] = array( count( $a['s'] ) >= 3 ? mxtb_avg( $a['s'] ) : null, count( $a['e'] ) >= 3 ? mxtb_avg( $a['e'] ) : null );
		}
	}
	$w = array();
	foreach ( $e as $d => $x ) {
		$n = (int) gmdate( 'N', strtotime( $d . ' 12:00:00 UTC' ) );
		if ( ! empty( $x['st'] ) ) {
			$w[ $n ]['s'][] = (int) $x['st'];
		}
		if ( ! empty( $x['en'] ) ) {
			$w[ $n ]['e'][] = (int) $x['en'];
		}
	}
	foreach ( $w as $n => $a ) {
		$sa = $a['s'] ?? array(); $ea = $a['e'] ?? array(); if ( max( count( $sa ), count( $ea ) ) < 3 ) { continue; }
		$sv = $sa ? mxtb_avg( $sa ) : null; $ev = $ea ? mxtb_avg( $ea ) : null; $v = array_filter( array( $sv, $ev ), function ( $q ) { return null !== $q; } );
		$o['wt'][ $n ] = array( $sv, $ev, array_sum( $v ) / count( $v ) );
	}
	return $o;
}

/* Traeume und Zyklus: Traumerinnerung (viel, wirr, keine Erinnerung) gegen Zyklusphase, Stimmung, Koerper */

/* Zyklusphasen: Name, wie es sich anfuehlt, Merkmale (allgemein, bei vielen Frauen, jeder Koerper ist anders) */
function mxtb_phase_info() {
	return array(
		'periode' => array( 'Die Hormone Östrogen und Progesteron sind am tiefsten. Die Gebärmutterschleimhaut wird abgestoßen.', 'Viele fühlen sich müde, ruhebedürftig und nach innen gekehrt, manche erleichtert nach der Anspannung davor. Krämpfe, Rücken- oder Kopfschmerzen sind häufig.',
			'Wenig Energie am Anfang, sie steigt oft zum Ende hin. Gut für Ruhe, Wärme, Eisen und sanfte Bewegung.' ),
		'vor' => array( 'Östrogen steigt langsam an, ein Eibläschen reift heran.', 'Oft kommt die Energie zurück: klarer im Kopf, optimistischer, neugierig, lern- und tatkräftig.',
			'Die Stimmung wird meist stabiler, die Haut klarer, Pläne und neue Dinge fallen leichter.' ),
		'eisprung' => array( 'Östrogen erreicht den Gipfel, kurz danach der Eisprung (LH-Anstieg). Auch etwas Testosteron steigt.', 'Viele fühlen sich offen, kommunikativ, anziehend und energiegeladen. Manche spüren ein Ziehen auf einer Seite oder mehr Lust.',
			'Der Zervixschleim wird klar und fadenziehend, die Körpertemperatur steigt danach leicht an.' ),
		'nach1' => array( 'Nach dem Eisprung steigt Progesteron an, Östrogen sinkt kurz ab.', 'Oft noch gute Energie, dann ruhiger, fokussiert und genussvoll. Manche erleben einen kurzen Stimmungsknick.',
			'Der Körper wird wärmer, der Appetit kann zunehmen, Schlaf und Träume verändern sich bei manchen.' ),
		'nach2' => array( 'Progesteron ist hoch, Östrogen hat ein zweites, kleineres Hoch.', 'Ruhe und Rückzug, bei vielen auch mehr Sensibilität, intensivere Gefühle und lebhafte Träume.',
			'Brustspannen, Wassereinlagerungen, Heißhunger und leichtere Verdauungsbeschwerden sind häufig.' ),
		'vorper' => array( 'Östrogen und Progesteron fallen ab.', 'Viele werden reizbarer, empfindlicher oder traurig, brauchen mehr Pausen. Das ist das bekannte „PMS“-Fenster.',
			'Schlafprobleme, Heißhunger, Kopfschmerzen, Spannen in der Brust und wirre oder schlecht erinnerte Träume kommen vor.' ),
	);
}

function mxtb_phase_fach() {
	return array( 'periode' => 'Menstruationsphase', 'vor' => 'Follikelphase', 'eisprung' => 'Ovulationsphase', 'nach1' => 'Frühe Lutealphase',
		'nach2' => 'Mittlere Lutealphase', 'vorper' => 'Späte Lutealphase (prämenstruell)' );
}
function mxtb_phase_trend( $ph ) {
	$p = $ph['phase']; $t = (int) $ph['tag'];
	if ( 'periode' === $p ) {
		return $t <= 2 ? '↘ Heute meist der Tiefpunkt: Energie und Stimmung sind oft niedrig, Ruhe tut gut.' : '↗ Energie und Stimmung beginnen meist langsam wieder zu steigen.';
	}
	if ( 'vor' === $p ) { return '↗ Energie und Stimmung steigen jetzt meist von Tag zu Tag.'; }
	if ( 'eisprung' === $p ) { return '⬆ Meist der Höhepunkt: viel Energie, gute Stimmung, offen für andere.'; }
	if ( 'nach1' === $p ) { return '→ Energie hält sich oft noch oder sinkt leicht, du wirst ruhiger und fokussierter.'; }
	if ( 'nach2' === $p ) { return '↘ Energie sinkt meist langsam, Gefühle werden oft intensiver, Rückzug tut gut.'; }
	return '↘ Energie und Stimmung fallen jetzt häufig weiter, Tiefpunkt oft kurz vor der Periode. Sei nachsichtig mit dir.';
}

function mxtb_phase_tipps() { return array(
	'periode' => array( 'Eisenreich essen, am besten mit Vitamin C zusammen.', 'Wärme (Wärmflasche, warmes Bad) entspannt und kann Krämpfe lindern.',
		'Gluten zu meiden kann bei Krämpfen helfen. Viele Frauen berichten das.', 'Viel trinken, warme Getränke und leichte, warme Mahlzeiten tun vielen gut.',
		'Sanfte Bewegung wie Spazieren oder Yoga, und Ruhe ohne schlechtes Gewissen.', 'Magnesium nutzen viele bei Krämpfen. Bei sehr starken Schmerzen bitte ärztlich abklären.' ),
	'vor' => array( 'Eiweiß und Ballaststoffe geben jetzt gute Energie.', 'Gute Zeit für Kraft- und Ausdauertraining und für neue Projekte.',
		'Wer zu Krämpfen, Brustspannen oder Kopfschmerzen neigt, kann sich schon jetzt vorbereiten: ausgewogen essen, genug trinken, ausreichend Magnesium und Gluten meiden.' ),
	'eisprung' => array( 'Viel trinken und frisch und ausgewogen essen.', 'Deine Energie nutzen: wichtige Gespräche, Termine, Sport, Kontakte.',
		'Manche spüren ein Ziehen im Unterbauch. Wärme und Ruhe helfen.' ),
	'nach1' => array( 'Der Appetit steigt oft. Komplexe Kohlenhydrate halten den Blutzucker stabil.', 'Regelmäßig essen und eine feste Schlafroutine helfen dem Körper jetzt.',
		'Ab hier beginnt für viele die Zeit, in der sich Wasser einlagert. Genug trinken hilft.' ),
	'nach2' => array( 'Der Körper lagert jetzt oft mehr Wasser ein, Brüste und Bauch können spannen. Weniger Salz, Fertigprodukte und Alkohol können helfen, dazu viel Wasser und Kräutertees.',
		'Gluten zu meiden kann Brustspannen, Blähbauch und Krämpfen vorbeugen. Viele Frauen berichten das. Beobachte im Logbuch, wie es dir damit geht.',
		'Weniger Koffein kann Brustspannen und innere Unruhe mildern.', 'Magnesium nutzen viele zur Vorbeugung von Kopfschmerzen und Krämpfen.' ),
	'vorper' => array( 'Gluten, Zucker, Alkohol und Koffein reduzieren, dafür Eiweiß und Magnesium. Das beruhigt bei vielen Stimmung, Heißhunger, Brustspannen und Krämpfe.',
		'Schlaf hat jetzt Vorrang: abends runterfahren, Termine entzerren.', 'Spaziergänge, Yoga, Wärme und Aufschreiben der Gefühle helfen vielen durch diese Tage.',
		'Wenn die Stimmung vor der Periode stark belastet, sprich bitte mit einer Ärztin oder einem Arzt (das kann PMDS sein und ist gut behandelbar).' ),
); }
function mxtb_phase_traum() { return array(
	'periode' => 'Hormone sind am tiefsten. Der Schlaf ist oft leichter, viele erinnern sich eher wenig oder eher ruhig.',
	'vor' => 'Östrogen steigt. Viele erinnern sich gut, die Träume sind oft klarer und bildhafter.',
	'eisprung' => 'Östrogen am Gipfel. Häufig gute Erinnerung und lebhafte, positive Träume.',
	'nach1' => 'Progesteron steigt und macht müde. Der Schlaf verändert sich, manche träumen mehr, manche erinnern weniger.',
	'nach2' => 'Progesteron hoch. Träume sind bei vielen intensiver, emotionaler und lebhafter, oft auch wirrer.',
	'vorper' => 'Hormone fallen ab. Häufig unruhiger Schlaf, viele wache Phasen, dadurch oft viele und wirre oder unangenehme Träume, manche erinnern auch gar nichts.',
); }

function mxtb_tipps_html( $ph ) {
	$t = mxtb_phase_tipps(); $o = '<p><b>Anregungen für diese Phase:</b></p><ul style="margin:4px 0 6px 18px;padding:0;font-size:14px;line-height:1.45">';
	foreach ( $t[ $ph['phase'] ] as $x ) { $o .= '<li>' . esc_html( $x ) . '</li>'; }
	$o .= '</ul>';
	$bald = ''; $pn = mxtb_phasen();
	if ( ! $ph['abgeschlossen'] && 'vorper' !== $ph['phase'] && $ph['bis_per'] >= 1 && $ph['bis_per'] <= 4 ) {
		$bald = 'vorper';
		$tx = 'In ' . (int) $ph['bis_per'] . ' Tag' . ( 1 === (int) $ph['bis_per'] ? '' : 'en' ) . ' kommt die Zeit kurz vor der Periode';
	}
	elseif ( ! $ph['ov_fest'] && $ph['bis_ov'] >= 1 && $ph['bis_ov'] <= 3 && 'periode' !== $ph['phase'] ) {
		$bald = 'eisprung';
		$tx = 'In ' . (int) $ph['bis_ov'] . ' Tag' . ( 1 === (int) $ph['bis_ov'] ? '' : 'en' ) . ' ist der Eisprung';
	}
	if ( $bald ) {
		$o .= '<p><b>Bald:</b> ' . esc_html( $tx ) . '. Du kannst dich schon vorbereiten:</p><ul style="margin:4px 0 6px 18px;padding:0;font-size:14px;line-height:1.45">';
		foreach ( $t[ $bald ] as $x ) {
			$o .= '<li>' . esc_html( $x ) . '</li>';
		}
		$o .= '</ul>';
	}
	return $o . '<p class="mxk-small">Anregungen aus allgemeinen Erfahrungen, kein medizinischer Rat.</p>';
}

function mxtb_traum_phase_eigen( $phase ) {
	$d = mxtb_traum_daten(); $z = $d['ph'][ $phase ] ?? null;
	if ( ! $z || $z['tage'] < 1 ) {
		return '<p class="mxk-small">Dein eigenes Muster in dieser Phase: noch keine Traumeinträge. Trage jeden Morgen ein, auch „Nichts erinnert“, dann entsteht hier dein Zusammenhang zwischen Hormonen, Erinnerung, klaren und wirren Träumen.</p>';
	}
	$t = array( (int) $z['tage'] . ' Nächte eingetragen', (int) $z['erinnert'] . ' erinnert', (int) $z['nichts'] . ' ohne Erinnerung',
		(int) $z['klar'] . ' klar', (int) $z['wirr'] . ' wirr', (int) $z['viel'] . ' viel geträumt' );
	return '<p><b>Dein Muster in dieser Phase:</b> ' . esc_html( implode( ' · ', $t ) ) . '.' . ( $z['tage'] < 5 ? ' <span class="mxk-small">Noch wenige Nächte, es wird mit der Zeit aussagekräftiger.</span>' : '' )
		. '</p>';
}
function mxtb_traum_status( $d ) {
	global $wpdb; $uid = get_current_user_id(); if ( ! function_exists( 'mxtr_t' ) ) { return null; }
	$sup = $wpdb->suppress_errors( true );
	$r = $wpdb->get_results( $wpdb->prepare( 'SELECT art, tags, CHAR_LENGTH(text) AS l FROM ' . mxtr_t( 'seq' ) . ' WHERE user_id=%d AND (tag=%s OR DATE(datum)=%s)',
		$uid, $d, $d ), ARRAY_A );
	if ( ! $r ) {
		$r = $wpdb->get_results( $wpdb->prepare( 'SELECT art, tags, CHAR_LENGTH(text) AS l FROM ' . mxtr_t( 'eintrag' )
			. ' WHERE user_id=%d AND (tag=%s OR DATE(datum)=%s)', $uid, $d, $d ), ARRAY_A );
	}
	$wpdb->suppress_errors( $sup );
	if ( ! $r ) {
		// Heute: gleiche Erkennung wie die Nachtlabor-Kachel (Ortszeit, Nacht von gestern auf heute)
		$heute = array( current_time( 'Y-m-d' ) ); if ( function_exists( 'mxco_heute' ) ) { $heute[] = mxco_heute( $uid ); }
		if ( in_array( $d, $heute, true ) && function_exists( 'mxa_nl_ok' ) ) {
			$nl = mxa_nl_ok( $uid, true );
			if ( is_array( $nl ) && ! empty( $nl['traum'] ) ) {
				return array( 'traum', array() );
			}
		}
		return array( 'nein', array() );
	}
	$echt = 0; $wirr = false; $lang = false; $klar = false;
	foreach ( $r as $x ) {
		if ( 'nichts' !== $x['art'] ) {
			$echt++;
			if ( false !== strpos( (string) $x['tags'], 'verwirrung' ) ) {
				$wirr = true;
			}
			if ( (int) $x['l'] > 1200 ) {
				$lang = true;
			}
			if ( 'klar' === $x['art'] ) {
				$klar = true;
			}
		}
	}
	if ( ! $echt ) { return array( 'nichts', array() ); }
	$t = array(); if ( $klar ) { $t[] = 'klar'; } if ( $echt >= 2 || $lang ) { $t[] = 'viel geträumt'; } if ( $wirr ) { $t[] = 'wirr'; }
	return array( 'traum', $t );
}
// Zyklus-Kachel: in klare Bereiche gegliedert
// Zyklus: Ein-Tipp-Knöpfe oben (tragen immer den heutigen Tag ein, unabhängig vom gerade angezeigten Tag)
function mxtb_zyk_schnell_html( $s, $heute ) {
	$def = array(
		'start' => array( '🩸', 'Periode jetzt eintragen', 'zyk', 'Periode eingetragen' ),
		'ov'    => array( '🌸', 'Eisprung jetzt eintragen', 'ov', 'Eisprung eingetragen' ),
		'ende'  => array( '<span class="mxtb-nb">🩸</span>', 'Ende der Periode eintragen', 'pe', 'Ende eingetragen' ),
		'in'    => array( '💜', 'Intim gewesen', 'in', 'Intim eingetragen' ),
	);
	$b = '';
	foreach ( $def as $k => $v ) {
		$da = in_array( $heute, (array) ( $s[ $v[2] ] ?? array() ), true );
		$b .= '<button type="button" class="mxtb-zq' . ( $da ? ' da' : '' ) . '" data-zq="' . esc_attr( $k ) . '"><span class="ic">' . $v[0] . '</span><span class="tx">'
			. esc_html( $da ? $v[3] : $v[1] ) . '</span>' . ( $da ? '<span class="ok">✓</span>' : '' ) . '</button>';
	}
	$css = '<style>.mxtb .mxtb-nb{position:relative;display:inline-block;line-height:1}.mxtb .mxtb-nb::after{content:"";position:absolute;left:-18%;right:-18%;top:50%;height:3px;margin-top:-1.5px;border-radius:3px;background:#2b1b6e;box-shadow:0 0 0 1.5px #fff;transform:rotate(-45deg)}.mxtb .mxtb-zqw{display:grid;grid-template-columns:repeat(4,1fr);gap:8px}.mxtb .mxtb-zq{display:flex;flex-direction:column;align-items:center;justify-content:center;gap:4px;min-height:84px;padding:10px 6px;border-radius:16px;border:1px solid #b9a6f5;background:#fff;color:#2b1b6e;font:inherit;font-weight:600;font-size:14px;line-height:1.25;text-align:center;cursor:pointer;box-shadow:0 2px 6px rgba(60,30,140,.10)}.mxtb .mxtb-zq .ic{font-size:24px;line-height:1}.mxtb .mxtb-zq.da{background:#efe9ff;border-color:#7b5be0}.mxtb .mxtb-zq .ok{font-size:13px;color:#4a2fb8}.mxtb .mxtb-zq[disabled]{opacity:.6}@media(max-width:760px){.mxtb .mxtb-zqw{grid-template-columns:1fr}.mxtb .mxtb-zq{flex-direction:row;min-height:54px;justify-content:flex-start;padding:10px 14px;text-align:left}}</style>';
	$js = '<script>(function(){if(window.mxtbZq)return;window.mxtbZq=1;document.addEventListener("click",function(e){var b=e.target.closest&&e.target.closest(".mxtb-zq");if(!b||!window.fetch||!window.FormData)return;e.preventDefault();var w=b.closest(".mxtb-zqw"),f=document.getElementById("mxtb-form"),m=document.getElementById("mxtb-zqm"),fd=new FormData();fd.set("action","mxtb_zyk_jetzt");fd.set("_ajax_nonce",w.getAttribute("data-n"));fd.set("zq",b.getAttribute("data-zq"));fd.set("d",f?f.querySelector("[name=d]").value:"");if(m)m.textContent="";b.disabled=true;fetch(' . wp_json_encode( admin_url( 'admin-ajax.php' ) ) . ',{method:"POST",body:fd,credentials:"same-origin"}).then(function(r){var s=r.status;return r.text().then(function(x){var j=null;try{j=JSON.parse(x)}catch(_){}return{s:s,j:j,x:x}})}).then(function(o){if(o.j&&o.j.success){var u=new URL(location.href);u.searchParams.set("p","zyklus");u.searchParams.set("tm","ok");location.href=u.toString();return}b.disabled=false;if(m)m.textContent="Das hat nicht geklappt ("+o.s+"): "+(o.j&&o.j.data?o.j.data:String(o.x).replace(/<[^>]*>/g," ").trim().slice(0,140))}).catch(function(er){b.disabled=false;if(m)m.textContent="Keine Verbindung: "+er})})})();</script>';
	return '<div class="mxtb-zk"><h4>⚡ Schnell eintragen</h4><div class="mxtb-zqw" data-n="' . esc_attr( wp_create_nonce( 'mxtb_zyk' ) ) . '">' . $b . '</div><p class="mxk-small" style="margin:8px 0 0">Gilt für den angezeigten Tag (Pfeile oben), normalerweise heute. Nochmal tippen nimmt den Eintrag zurück.</p><p id="mxtb-zqm" class="mxk-small" style="margin:4px 0 0;color:#b00020"></p></div>' . $css . $js;
}
add_action( 'wp_ajax_mxtb_zyk_jetzt', function () {
	check_ajax_referer( 'mxtb_zyk' );
	if ( ! mxtb_ok() ) { wp_send_json_error( 'Kein Zugriff.' ); }
	$s = mxtb_set(); $d = mxtb_datum( $_POST['d'] ?? '' );
	$map = array( 'start' => 'zyk', 'ov' => 'ov', 'ende' => 'pe', 'in' => 'in' ); $zq = sanitize_key( wp_unslash( $_POST['zq'] ?? '' ) );
	if ( ! isset( $map[ $zq ] ) ) { wp_send_json_error( 'Unbekannter Knopf.' ); }
	if ( ! mxtb_ein( 'zyklus', $s ) ) { wp_send_json_error( 'Der Zyklus-Baustein ist ausgeschaltet.' ); }
	$k = $map[ $zq ]; $z = (array) $s[ $k ];
	if ( in_array( $d, $z, true ) ) { $z = array_values( array_diff( $z, array( $d ) ) ); } else { $z[] = $d; }
	sort( $z ); $s[ $k ] = array_values( array_unique( $z ) ); mxtb_set_save( $s );
	wp_send_json_success( array( 'd' => $d ) );
} );
// Echter Zeitpunkt einer Mondphase (Unix-Zeit, UTC) nach Jean Meeus, Astronomical Algorithms, Kapitel 49.
// $k: ganze Zahl = Neumond, +0.25 erstes Viertel, +0.5 Vollmond, +0.75 letztes Viertel (k = 0 ist der Neumond vom 6.1.2000). Auf wenige Minuten genau.
function mxtb_mond_zeit( $k ) {
	$T = $k / 1236.85;
	$r = M_PI / 180;
	$jde = 2451550.09766 + 29.530588861 * $k + 0.00015437 * $T * $T - 0.000000150 * $T * $T * $T + 0.00000000073 * $T * $T * $T * $T;
	$E = 1 - 0.002516 * $T - 0.0000074 * $T * $T;
	$M = $r * ( 2.5534 + 29.10535670 * $k - 0.0000014 * $T * $T - 0.00000011 * $T * $T * $T );
	$N = $r * ( 201.5643 + 385.81693528 * $k + 0.0107582 * $T * $T + 0.00001238 * $T * $T * $T - 0.000000058 * $T * $T * $T * $T );
	$F = $r * ( 160.7108 + 390.67050284 * $k - 0.0016118 * $T * $T - 0.00000227 * $T * $T * $T + 0.000000011 * $T * $T * $T * $T );
	$O = $r * ( 124.7746 - 1.56375588 * $k + 0.0020672 * $T * $T + 0.00000215 * $T * $T * $T );
	$ph = (int) round( ( $k - floor( $k ) ) * 4 ) % 4;
	if ( 0 === $ph || 2 === $ph ) {
		$c = 0 === $ph ? array( -0.40720, 0.17241, 0.01608, 0.01039, 0.00739, -0.00514, 0.00208 ) : array( -0.40614, 0.17302, 0.01614, 0.01043, 0.00734, -0.00515, 0.00209 );
		$jde += $c[0] * sin( $N ) + $c[1] * $E * sin( $M ) + $c[2] * sin( 2 * $N ) + $c[3] * sin( 2 * $F ) + $c[4] * $E * sin( $N - $M ) + $c[5] * $E * sin( $N + $M ) + $c[6] * $E * $E * sin( 2 * $M )
			- 0.00111 * sin( $N - 2 * $F ) - 0.00057 * sin( $N + 2 * $F ) + 0.00056 * $E * sin( 2 * $N + $M ) - 0.00042 * sin( 3 * $N ) + 0.00042 * $E * sin( $M + 2 * $F )
			+ 0.00038 * $E * sin( $M - 2 * $F ) - 0.00024 * $E * sin( 2 * $N - $M ) - 0.00017 * sin( $O ) - 0.00007 * sin( $N + 2 * $M ) + 0.00004 * sin( 2 * $N - 2 * $F )
			+ 0.00004 * sin( 3 * $M ) + 0.00003 * sin( $N + $M - 2 * $F ) + 0.00003 * sin( 2 * $N + 2 * $F ) - 0.00003 * sin( $N + $M + 2 * $F ) + 0.00003 * sin( $N - $M + 2 * $F )
			- 0.00002 * sin( $N - $M - 2 * $F ) - 0.00002 * sin( 3 * $N + $M ) + 0.00002 * sin( 4 * $N );
	} else {
		$jde += -0.62801 * sin( $N ) + 0.17172 * $E * sin( $M ) - 0.01183 * $E * sin( $N + $M ) + 0.00862 * sin( 2 * $N ) + 0.00804 * sin( 2 * $F ) + 0.00454 * $E * sin( $N - $M )
			+ 0.00204 * $E * $E * sin( 2 * $M ) - 0.00180 * sin( $N - 2 * $F ) - 0.00070 * sin( $N + 2 * $F ) - 0.00040 * sin( 3 * $N ) - 0.00034 * $E * sin( 2 * $N - $M )
			+ 0.00032 * $E * sin( $M + 2 * $F ) + 0.00032 * $E * sin( $M - 2 * $F ) - 0.00028 * $E * $E * sin( $N + 2 * $M ) + 0.00027 * $E * sin( 2 * $N + $M ) - 0.00017 * sin( $O )
			- 0.00005 * sin( $N - $M - 2 * $F ) + 0.00004 * sin( 2 * $N + 2 * $F ) - 0.00004 * sin( $N + $M + 2 * $F ) + 0.00004 * sin( $N - 2 * $M ) + 0.00003 * sin( $N + $M - 2 * $F )
			+ 0.00003 * sin( 3 * $M ) + 0.00002 * sin( 2 * $N - 2 * $F ) + 0.00002 * sin( $N - $M + 2 * $F ) - 0.00002 * sin( 3 * $N + $M );
		$W = 0.00306 - 0.00038 * $E * cos( $M ) + 0.00026 * cos( $N ) - 0.00002 * cos( $N - $M ) + 0.00002 * cos( $N + $M ) + 0.00002 * cos( 2 * $F );
		$jde += 1 === $ph ? $W : -$W;
	}

	return ( $jde - 2440587.5 ) * 86400 - 72; // Dynamische Zeit minus rund 72 Sekunden = Weltzeit
}

// Mondphase für einen Kalendertag in der Ortszeit der Person: Name, Beleuchtung, Mondtag, Tage bis Voll- und Neumond
function mxtb_mond_info( $tag, $tz = null ) {
	$t = strtotime( $tag . ' 12:00:00 UTC' );
	if ( ! $t ) { return null; }
	if ( ! $tz instanceof DateTimeZone ) {
		$z = function_exists( 'mxzt_tz' ) && function_exists( 'get_current_user_id' ) ? (string) mxzt_tz( get_current_user_id() ) : '';
		try { $tz = new DateTimeZone( '' !== $z ? $z : ( function_exists( 'wp_timezone_string' ) ? wp_timezone_string() : 'UTC' ) ); } catch ( Exception $e ) { $tz = new DateTimeZone( 'UTC' ); }
	}
	try { $mittag = ( new DateTime( $tag . ' 12:00:00', $tz ) )->getTimestamp(); } catch ( Exception $e ) { return null; }
	$lok = function ( $ts ) use ( $tz ) { return ( new DateTime( '@' . (int) round( $ts ) ) )->setTimezone( $tz )->format( 'Y-m-d' ); };
	$tage = function ( $ts ) use ( $lok, $t ) { return (int) round( ( strtotime( $lok( $ts ) . ' 12:00:00 UTC' ) - $t ) / 86400 ); };
	$k0 = floor( ( $mittag - 947182440 ) / 86400 / 29.530588861 * 4 ) / 4 - 1.5;
	$ev = array();
	for ( $i = 0; $i <= 16; $i++ ) { $k = $k0 + $i * 0.25; $ev[] = array( mxtb_mond_zeit( $k ), (int) round( ( $k - floor( $k ) ) * 4 ) % 4 ); }
	$vor = null; $nach = null; $heute = null; $voll = null; $neu = null; $alter = 1;
	foreach ( $ev as $e ) {
		if ( $e[0] <= $mittag ) { $vor = $e; } elseif ( null === $nach ) { $nach = $e; }
		$dt = $tage( $e[0] );
		if ( 0 === $dt && null === $heute ) { $heute = $e[1]; }
		if ( $dt <= 0 && 0 === $e[1] ) { $alter = 1 - $dt; } // Tag des Neumonds = Mondtag 1
		if ( $dt >= 0 && 2 === $e[1] && null === $voll ) { $voll = $dt; }
		if ( $dt >= 0 && 0 === $e[1] && null === $neu ) { $neu = $dt; }
	}
	if ( ! $vor || ! $nach ) { return null; }
	$f = ( $vor[1] + ( $mittag - $vor[0] ) / max( 1, $nach[0] - $vor[0] ) ) / 4;
	$fest = array( 'Neumond', 'Erstes Viertel', 'Vollmond', 'Letztes Viertel' );
	$zw = array( 'Zunehmende Sichel', 'Zunehmender Mond', 'Abnehmender Mond', 'Abnehmende Sichel' );
	if ( null !== $heute ) { $f = $heute / 4; } // am Tag der Phase selbst zeigt auch das Bild genau diese Phase

	return array( 'f' => $f, 'name' => null !== $heute ? $fest[ $heute ] : $zw[ $vor[1] ], 'hell' => (int) round( ( 1 - cos( 2 * M_PI * $f ) ) / 2 * 100 ),
		'alter' => (int) $alter, 'voll' => (int) $voll, 'neu' => (int) $neu, 't' => $t );
}
function mxtb_mond_svg( $f ) {
	$r = 50; $c = 60; $w = 2 * M_PI * $f; $rx = round( $r * abs( cos( $w ) ), 2 );
	$wax = $f < 0.5; $cres = cos( $w ) > 0;
	$s1 = $wax ? 1 : 0; $s2 = $wax ? ( $cres ? 0 : 1 ) : ( $cres ? 1 : 0 );
	$lit = '<path d="M' . $c . ' ' . ( $c - $r ) . ' A' . $r . ' ' . $r . ' 0 0 ' . $s1 . ' ' . $c . ' ' . ( $c + $r ) . ' A' . $rx . ' ' . $r . ' 0 0 ' . $s2 . ' ' . $c . ' ' . ( $c - $r ) . ' Z" fill="#f6efc8"/>';
	return '<svg viewBox="0 0 120 120" width="110" height="110" role="img" aria-label="Mondphase"><defs><radialGradient id="mxmg" cx="40%" cy="35%" r="75%"><stop offset="0" stop-color="#3b3170"/><stop offset="1" stop-color="#1c1640"/></radialGradient></defs>'
		. '<circle cx="' . $c . '" cy="' . $c . '" r="' . $r . '" fill="url(#mxmg)"/>' . $lit . '<circle cx="' . $c . '" cy="' . $c . '" r="' . $r . '" fill="none" stroke="#b9a6f5" stroke-width="1.5"/></svg>';
}
function mxtb_mond_inner( $d ) {
	$m = mxtb_mond_info( $d ); if ( ! $m ) { return ''; }
	$dat = function ( $tage ) use ( $m ) { return gmdate( 'j. n.', $m['t'] + $tage * 86400 ); };
	$wo = function ( $n ) { return 0 === $n ? 'heute' : ( 1 === $n ? 'morgen' : 'in ' . $n . ' Tagen' ); };
	$x = '<div style="display:flex;align-items:center;gap:16px;flex-wrap:wrap;justify-content:center"><div style="flex:0 0 auto">' . mxtb_mond_svg( $m['f'] ) . '</div><div style="flex:1 1 180px;min-width:160px">'
		. '<p style="margin:0 0 4px;font-size:17px"><b>' . esc_html( $m['name'] ) . '</b></p><p style="margin:0 0 4px">' . (int) $m['hell'] . ' % beleuchtet · Mondtag ' . (int) $m['alter'] . '</p>'
		. '<p class="mxk-small" style="margin:0">🌕 Vollmond ' . esc_html( $wo( $m['voll'] ) ) . ' (' . esc_html( $dat( $m['voll'] ) ) . ')<br>🌑 Neumond ' . esc_html( $wo( $m['neu'] ) ) . ' (' . esc_html( $dat( $m['neu'] ) ) . ')</p></div></div>';
	return $x;
}
function mxtb_zyklus_pane( $d, $s ) {
	$ph = mxtb_phase( $d, $s ); $info = mxtb_phase_info(); $pn = mxtb_phasen(); $i = $ph ? ( $info[ $ph['phase'] ] ?? null ) : null;
	$karte = function ( $titel, $inhalt ) { return '' === $inhalt ? '' : '<div class="mxtb-zk"><h4>' . $titel . '</h4>' . $inhalt . '</div>'; };
	$ck = function ( $n, $l, $k ) use ( $d, $s ) {
		return '<label><input type="checkbox" name="' . $n . '" value="1"' . ( in_array( $d, $s[ $k ], true ) ? ' checked' : '' )
			. '><span>' . $l . '</span></label>';
	};
	$o = '<style>.mxtb .mxtb-zk{background:rgba(255,255,255,.7);border:1px solid #b9a6f5;border-radius:18px;padding:12px 14px;margin:0 0 14px;box-shadow:0 2px 6px rgba(60,30,140,.10)}.mxtb .mxtb-zk h4{margin:0 0 8px;font-size:15px;color:#2b1b6e}.mxtb .mxtb-zk p{margin:0 0 8px}.mxtb .mxtb-zk2{display:grid;grid-template-columns:1fr 1fr;gap:18px}.mxtb .mxtb-zk2 .c2{border-left:1px solid #d9cffa;padding-left:18px}@media(max-width:760px){.mxtb .mxtb-zk2{grid-template-columns:1fr}.mxtb .mxtb-zk2 .c2{border-left:0;padding-left:0;border-top:1px solid #d9cffa;padding-top:12px}}</style>';
	$o .= mxtb_zyk_schnell_html( $s, $d );
	$wo = $ph ? '<h4>🌙 Wo bist du gerade?</h4><p><b>Zyklustag ' . (int) $ph['tag'] . ' · ' . esc_html( mxtb_phase_fach()[ $ph['phase'] ] )
		. '</b> (' . esc_html( $pn[ $ph['phase'] ] ) . ')</p><p>' . mxtb_zyklus_text( $ph ) . '</p><p><b>Heute:</b> '
		. esc_html( mxtb_phase_trend( $ph ) ) . '</p>' : '<h4>🌙 Wo bist du gerade?</h4><p class="mxk-small">Tippe oben auf „Periode jetzt eintragen“, dann erscheinen Zyklustag, Phase und Anregungen.</p>';
	$o .= '<div class="mxtb-zk mxtb-zk2"><div class="c1">' . $wo . '</div><div class="c2"><h4>🌙 Mondphase</h4>' . mxtb_mond_inner( $d ) . '</div></div>';
	if ( $ph ) {
		if ( $i ) {
			$o .= $karte( '🧬 Hormone und Gefühl', '<p><b>Hormone:</b> ' . esc_html( $i[0] ) . '</p><p><b>So fühlt es sich oft an:</b> '
				. esc_html( $i[1] ) . '</p><p><b>Typische Merkmale:</b> ' . esc_html( $i[2] ) . '</p>' );
			$o .= $karte( '💭 Träume in dieser Phase', '<p>' . esc_html( mxtb_phase_traum()[ $ph['phase'] ] ) . '</p>' . mxtb_traum_phase_eigen( $ph['phase'] ) );
			$o .= $karte( '💡 Tipps', mxtb_tipps_html( $ph ) );
		}
		$o .= $karte( 'ⓘ Zur Berechnung', '<p class="mxk-small">' . mxtb_zyklus_kurz( $ph ) . '<br>' . esc_html( mxtb_zyklus_basis( $ph ) )
			. '. Frühere Perioden und Eisprünge kannst du über „Tag davor“ oder das Datum nachtragen. Je mehr du einträgst, desto genauer wird die Zykluslänge berechnet. Das sind allgemeine Erfahrungswerte, jeder Körper ist anders.</p>' );
	}
	return $o;
}
function mxtb_traum_daten() {
	global $wpdb; $uid = get_current_user_id(); $o = array( 'n' => 0, 'tage' => array(), 'ph' => array() );
	if ( ! function_exists( 'mxtr_t' ) ) { return $o; }
	$sup = $wpdb->suppress_errors( true ); $tag = array();
	$r1 = $wpdb->get_results( $wpdb->prepare( 'SELECT tag, art, klarheit, tags, CHAR_LENGTH(text) AS l FROM ' . mxtr_t( 'eintrag' )
		. ' WHERE user_id=%d', $uid ), ARRAY_A );
	$r2 = $wpdb->get_results( $wpdb->prepare( 'SELECT tag, art, klarheit, tags, CHAR_LENGTH(text) AS l FROM ' . mxtr_t( 'seq' )
		. ' WHERE user_id=%d', $uid ), ARRAY_A );
	$wpdb->suppress_errors( $sup );
	foreach ( array( 'e' => (array) $r1, 's' => (array) $r2 ) as $q => $rows ) {
		foreach ( $rows as $r ) { $t = $r['tag']; if ( ! isset( $tag[ $t ] ) ) { $tag[ $t ] = array( 'e' => array(), 's' => array() ); } $tag[ $t ][ $q ][] = $r; }
	}
	if ( ! $tag ) { return $o; }
	$s = mxtb_set(); $kl = array();
	foreach ( $tag as $t => $q ) {
		$rows = count( $q['s'] ) >= count( $q['e'] ) ? $q['s'] : $q['e']; if ( ! $rows ) { continue; }
		$echt = 0; $wirr = false; $lang = false; $klar = false;
		foreach ( $rows as $r ) {
			if ( 'nichts' !== $r['art'] ) {
				$echt++;
				if ( 'klar' === $r['art'] ) {
					$klar = true;
				}
				if ( false !== strpos( (string) $r['tags'], 'verwirrung' ) ) {
					$wirr = true;
				}
				if ( (int) $r['l'] > 1200 ) {
					$lang = true;
				}
			}
		}
		$k = array( 'nichts' => ! $echt, 'erinnert' => (bool) $echt, 'wirr' => $wirr, 'viel' => $echt >= 2 || $lang, 'klar' => $klar );
		$kl[ $t ] = $k;
	}
	$o['n'] = count( $kl ); $o['tage'] = $kl; if ( ! $kl ) { return $o; }
	$leer = function () { return array( 'tage' => 0, 'nichts' => 0, 'erinnert' => 0, 'wirr' => 0, 'viel' => 0, 'klar' => 0 ); };
	$add = function ( $z, $k ) {
		$z['tage']++;
		foreach ( array( 'nichts', 'erinnert', 'wirr', 'viel', 'klar' ) as $f ) {
			if ( $k[ $f ] ) {
				$z[ $f ]++;
			}
		}
		return $z;
	};
	$pn = mxtb_phasen(); foreach ( $pn as $p => $l ) { $o['ph'][ $p ] = $leer(); }
	$o['all'] = $leer(); $o['sl'] = array( 'gut' => $leer(), 'schlecht' => $leer() ); $e = mxtb_eintraege();
	foreach ( $kl as $t => $k ) {
		$o['all'] = $add( $o['all'], $k );
		$q = (int) ( $e[ $t ]['f']['ko_schlaf'] ?? 0 );
		if ( $q >= 4 ) {
			$o['sl']['gut'] = $add( $o['sl']['gut'], $k );
		} elseif ( $q && $q <= 2 ) {
			$o['sl']['schlecht'] = $add( $o['sl']['schlecht'], $k );
		}
	}
	foreach ( $kl as $t => $k ) {
		if ( $s['zyk'] ) {
			$ph = mxtb_phase( $t, $s );
			if ( $ph && isset( $o['ph'][ $ph['phase'] ] ) ) {
				$o['ph'][ $ph['phase'] ] = $add( $o['ph'][ $ph['phase'] ], $k );
			}
		}
	}
	foreach ( $o['ph'] as $p => $z ) { if ( ! $z['tage'] ) { unset( $o['ph'][ $p ] ); } }
	return $o;
}
/* ===== KI-Auswertung im Logbuch (Zyklus, Traeume, Stimmung, Koerper) ===== */
function mxtb_ki_ok() { return is_user_logged_in() && function_exists( 'mxw_claude' ) && function_exists( 'mxan_erlaubt' ); }
// Die Auswertung schreiben lassen und ansehen: gehört zum Mentor Portal (gleicher Zugang wie „Meine Analyse“)
function mxtb_ki_zugang() { return mxtb_ki_ok() && function_exists( 'mxan_zugang' ) && mxan_zugang(); }
function mxtb_ki_daten( $uid ) {
	$erl = mxan_erlaubt( $uid ); $E = function ( $k ) use ( $erl ) { return ! empty( $erl[ $k ] ); };
	$s = mxtb_set(); $e = mxtb_eintraege(); $fach = mxtb_phase_fach(); $tr = $E( 'traum' ) ? mxtb_traum_daten() : array( 'tage' => array(), 'ph' => array() );
	$zy = $E( 'lb_zyklus' ) && mxtb_ein( 'zyklus', $s );
	$ba = $E( 'lb_basis' );
	$ko = $E( 'lb_koerper' );
	$er = $E( 'lb_ernaehrung' );
	$sp = $E( 'lb_sport' );
	$be = $E( 'lb_beziehung' );
	$tg = $E( 'trig' );
	$gn = mxtb_ern_gname();
	$tage = array_unique( array_merge( array_keys( $e ), array_keys( (array) $tr['tage'] ) ) ); rsort( $tage ); $tage = array_slice( $tage, 0, 70 ); $zl = array();
	foreach ( $tage as $d ) {
		$x = $e[ $d ] ?? array(); $p = array();
		if ( $zy ) { $ph = mxtb_phase( $d, $s ); if ( $ph ) { $p[] = 'Zyklustag ' . (int) $ph['tag'] . ' ' . $fach[ $ph['phase'] ]; } }
		if ( $ba && ! empty( $x['st'] ) ) { $p[] = 'Stimmung ' . (int) $x['st'] . '/5'; }
		if ( $ba && ! empty( $x['en'] ) ) { $p[] = 'Energie ' . (int) $x['en'] . '/5'; }
		if ( $ko ) {
			$b = array_merge( (array) ( $x['f']['zy_besch'] ?? array() ), (array) ( $x['f']['ko_besch'] ?? array() ) );
			if ( $b ) {
				$p[] = 'Beschwerden: ' . implode( '/', array_slice( $b, 0, 4 ) );
			}
			if ( ! empty( $x['f']['ko_schlaf'] ) ) {
				$p[] = 'Schlaf ' . (int) $x['f']['ko_schlaf'] . '/5';
			}
		}
		if ( $er ) {
			$ml = array();
			foreach ( (array) ( $x['f']['ern_m'] ?? array() ) as $z ) {
				if ( ! is_array( $z ) ) {
					continue;
				}
				$g = mxtb_ern_gruppen( $z );
				if ( ! $g ) {
					continue;
				}
				$pp = array();
				foreach ( $g as $gk => $li ) {
					$pp[] = $gn[ $gk ] . ' ' . implode( '/', array_slice( (array) $li, 0, 4 ) );
				}
				$ml[] = ( ! empty( $z['z'] ) ? $z['z'] . ': ' : '' ) . implode( ', ', $pp ) . ( ! empty( $z['r'] ) ? ' → Körper: '
					. implode( '/', array_slice( (array) $z['r'], 0, 3 ) ) : '' );
			}
			if ( $ml ) { $p[] = 'Essen: ' . implode( ' | ', array_slice( $ml, 0, 4 ) ); }
		}
		if ( $sp ) {
			$min = 0;
			foreach ( (array) ( $x['f']['sp_m'] ?? array() ) as $z ) {
				if ( is_array( $z ) ) {
					$min += (int) ( $z['m'] ?? 0 );
				}
			}
			if ( $min > 0 ) {
				$p[] = 'Sport ' . $min . ' Min.';
			}
		}
		if ( $be && ! empty( $x['f']['be_stim'] ) ) { $p[] = 'Beziehung ' . (int) $x['f']['be_stim'] . '/5'; }
		if ( $tg && ! empty( $x['trig'] ) ) {
			$mx = 0;
			$au = array();
			foreach ( $x['trig'] as $t ) {
				$mx = max( $mx, (int) ( $t['st'] ?? 0 ) );
				foreach ( (array) ( $t['a'] ?? array() ) as $a ) {
					$au[ $a ] = 1;
				}
			}
			$p[] = count( $x['trig'] ) . ' Trigger' . ( $mx ? ' (stärkster ' . $mx . '/5)' : '' ) . ( $au ? ' durch ' . implode( '/', array_slice( array_keys( $au ),
				0, 3 ) ) : '' );
		}
		$k = $tr['tage'][ $d ] ?? null;
		if ( $k ) {
			$t = $k['nichts'] ? 'nichts erinnert' : implode( ', ', array_filter( array( 'erinnert', $k['klar'] ? 'klar' : '', $k['viel'] ? 'viel geträumt' : '',
				$k['wirr'] ? 'wirr' : '' ) ) );
			$p[] = 'Traum in der Nacht davor: ' . $t;
		}
		if ( $p ) { $zl[] = $d . ': ' . implode( '; ', $p ); }
	}
	if ( ! $zl ) { return ''; }
	$o = array( 'HEUTE: ' . current_time( 'Y-m-d' ) );
	$ph = $zy ? mxtb_phase( current_time( 'Y-m-d' ), $s ) : null;
	if ( $ph ) {
		$o[] = 'AKTUELL: Zyklustag ' . (int) $ph['tag'] . ', ' . $fach[ $ph['phase'] ] . ', bis Eisprung ' . (int) $ph['bis_ov']
			. ' Tage, bis Periode ' . (int) $ph['bis_per'] . ' Tage';
	}
	if ( $zy && ! empty( $tr['ph'] ) ) {
		$l = array();
		foreach ( $tr['ph'] as $pk => $z ) {
			$l[] = $fach[ $pk ] . ': ' . (int) $z['tage'] . ' Nächte, erinnert ' . (int) $z['erinnert'] . ', keine Erinnerung '
				. (int) $z['nichts'] . ', viel ' . (int) $z['viel'] . ', wirr ' . (int) $z['wirr'] . ', klar ' . (int) $z['klar'];
		}
		$o[] = "TRÄUME NACH ZYKLUSPHASE:\n" . implode( "\n", $l );
	}
	$zs = mxtb_ki_zusammenhaenge( $erl ); if ( $zs ) { $o[] = "ZUSAMMENHÄNGE (aus ihren Einträgen gezählt, nur belastbare):\n" . implode( "\n", $zs ); }
	$o[] = "TAGE (neueste zuerst):\n" . implode( "\n", $zl );
	return implode( "\n\n", $o );
}
// Belastbare Zusammenhänge aus „Was fällt auf?“ für die KI, nur aus Bereichen, die die Person freigegeben hat
function mxtb_ki_zusammenhaenge( $erl ) {
	$pm = array( 'ernaehrung' => 'lb_ernaehrung', 'koerper' => 'lb_koerper', 'gefuehle' => 'lb_gefuehle', 'beziehung' => 'lb_beziehung',
		'zyklus' => 'lb_zyklus', 'phase' => 'lb_zyklus', 'intim' => 'lb_zyklus', 'trigger' => 'trig', 'sport' => 'lb_sport', 'mittel' => 'lb_mittel',
		'praxis' => 'lb_praxis', 'dank' => 'lb_dank', 'traum' => 'traum' );
	$ok = function ( $g ) use ( $pm, $erl ) { return isset( $pm[ $g ] ) && ! empty( $erl[ $pm[ $g ] ] ); };
	$m = mxtb_muster_daten(); $z = array(); $ba = ! empty( $erl['lb_basis'] );
	foreach ( array( 'vergleich' => 'am selben Tag', 'folge' => 'am Folgetag' ) as $k => $wann ) {
		$n = 0; foreach ( (array) $m[ $k ] as $r ) {
			if ( ! $ba || ! $ok( $r['g'] ) || $n >= 3 ) { continue; }
			$t = array();
			if ( null !== $r['d_st'] && abs( $r['d_st'] ) >= 0.4 ) {
				$t[] = 'Stimmung ' . ( $r['d_st'] > 0 ? 'höher' : 'niedriger' ) . ' (' . mxtb_f1( $r['mit'][0] ) . ' statt '
					. mxtb_f1( $r['ohne'][0] ) . ')';
			}
			if ( null !== $r['d_en'] && abs( $r['d_en'] ) >= 0.4 ) {
				$t[] = 'Energie ' . ( $r['d_en'] > 0 ? 'höher' : 'niedriger' ) . ' (' . mxtb_f1( $r['mit'][1] ) . ' statt '
					. mxtb_f1( $r['ohne'][1] ) . ')';
			}
			if ( $t ) { $z[] = '- ' . $r['txt'] . ' (' . $r['mit'][2] . ' Tage, ' . $wann . '): ' . implode( ', ', $t ); $n++; }
		}
	}
	if ( ! empty( $erl['lb_ernaehrung'] ) ) {
		$n = 0;
		foreach ( (array) $m['essen'] as $r ) {
			if ( $n >= 3 ) {
				break;
			}
			$z[] = '- Mahlzeit mit ' . $r['a'] . ' → ' . $r['b'] . ': ' . $r['mit'][0] . ' von ' . $r['mit'][1] . ' Mahlzeiten, sonst '
				. $r['ohne'][0] . ' von ' . $r['ohne'][1];
			$n++;
		}
	}
	return $z;
}
function mxtb_ki_system() {
	return "Du schreibst eine kurze, persönliche Auswertung für eine Person, die in ihrem Logbuch Stimmung, Energie, Körper, Ernährung, Trigger, Beziehung, Sport, Träume und gegebenenfalls ihren Zyklus festhält. Auf Deutsch, per Du, warm, einfach und klar. "
		. "Gliedere genau so, mit diesen vier Überschriften, jeweils eine Zeile mit '## ' davor: \n## Heute\n## Was auffällt\n## Warum das so sein kann\n## Deine Anregungen\n"
		. "Heute: ein bis zwei Sätze. Wenn der Zyklus bekannt ist, die heutige Phase und was heute wahrscheinlich ansteht, sonst wie die letzten Tage waren. "
		. "Was auffällt: höchstens vier Punkte, jeder Punkt eine Zeile mit '- '. Jeder Punkt nennt klar, was womit zusammenhängt und in welche Richtung, mit Zahlen aus den Daten (zum Beispiel 'Nach ungesunden Kohlenhydraten ist deine Energie am selben Tag niedriger: 2,3 statt 3,8'). Nutze bevorzugt den Block ZUSAMMENHÄNGE, und nenne nur Muster, die an mehreren Tagen vorkamen. Ein einzelner Tag ist kein Muster. "
		. "Warum das so sein kann: zwei bis drei Sätze in einfachen Worten, zum Beispiel Blutzucker, Schlaf, Stress oder Hormone (Östrogen, Progesteron), nur als mögliche Erklärung, nie als sicher. "
		. "Deine Anregungen: ein bis zwei kleine, machbare Punkte mit '- ' für die nächsten Tage. "
		. "Stütze dich nur auf die Daten und erfinde nichts. Fehlt ein Eintrag, heißt das nicht, dass etwas nicht war. Sind zu wenige Tage da, sage das in einem Satz. Keine Diagnosen, keine Heilversprechen, keine Tabellen, keine Sternchen, keine anderen Überschriften. Höchstens 220 Wörter.";
}
function mxtb_ki_frei( $uid ) {
	$d = get_user_meta( $uid, 'mxtb_ki', true ); $d = is_array( $d ) ? $d : array();
	if ( user_can( $uid, 'manage_options' ) ) { return array( true, $d, '' ); }
	$ok = empty( $d['ts'] ) || time() >= (int) $d['ts'] + 7 * DAY_IN_SECONDS;
	return array( $ok, $d, ! empty( $d['ts'] ) ? 'ab ' . wp_date( 'j. F', (int) $d['ts'] + 7 * DAY_IN_SECONDS ) . ' wieder' : '' );
}
add_action( 'wp_ajax_mxtb_ki', function () {
	check_ajax_referer( 'mxtb_ki' ); if ( ! mxtb_ki_zugang() ) { wp_send_json_error( 'Die KI ist gerade nicht verfügbar.' ); }
	$uid = get_current_user_id(); list( $frei, $vor, $wann ) = mxtb_ki_frei( $uid ); if ( ! $frei ) {
		wp_send_json_error( 'Die nächste Auswertung ist ' . $wann . ' möglich.' );
	}
	$ein = mxan_einst( $uid ); if ( empty( $ein['q'] ) ) {
		wp_send_json_error( 'Du hast noch keine Daten für die KI freigegeben (Fortschritt → Meine Analyse → Einstellungen).' );
	}
	$in = mxtb_ki_daten( $uid ); if ( '' === $in ) {
		wp_send_json_error( 'Es sind noch keine freigegebenen Daten da. Prüfe unter „Meine Analyse“ → Einstellungen, ob Logbuch Zyklus, Stimmung und Traumjournal angehakt sind.' );
	}
	if ( function_exists( 'set_time_limit' ) ) { @set_time_limit( 120 ); }
	list( $ok, $txt ) = mxw_claude( mxtb_ki_system(), array( array( 'role' => 'user', 'content' => $in ) ), 1200, 'analyse' );
	if ( ! $ok ) { wp_send_json_error( (string) $txt ); }
	$txt = trim( str_replace( '**', '', (string) $txt ) );
	if ( ! empty( $vor['text'] ) ) {
		$al = get_user_meta( $uid, 'mxtb_ki_alt', true ); $al = is_array( $al ) ? $al : array(); array_unshift( $al, array( 'text' => $vor['text'],
			'ts' => (int) ( $vor['ts'] ?? 0 ) ) ); update_user_meta( $uid, 'mxtb_ki_alt', array_slice( $al, 0, 12 ) );
	}
	update_user_meta( $uid, 'mxtb_ki', array( 'text' => $txt, 'ts' => time() ) );
	wp_send_json_success( array( 'html' => mxtb_ki_text_html( $txt ), 'stand' => wp_date( 'j. F Y, H:i' ), 'alt' => mxtb_ki_alt_html( $uid ) ) );
} );
// Text der KI als vier gleich gestaltete Kacheln (Heute, Was auffällt, Warum, Anregungen); ältere Texte ohne Überschriften bleiben Absätze
function mxtb_ki_text_html( $t ) {
	$t = trim( (string) $t ); $h = '';
	if ( false === strpos( $t, '## ' ) ) {
		foreach ( preg_split( '/\n\s*\n|\r\n\s*\r\n/', $t ) as $a ) {
			$a = trim( $a );
			if ( '' !== $a ) {
				$h .= '<p style="margin:0 0 10px;line-height:1.55">' . nl2br( esc_html( $a ) ) . '</p>';
			}
		}
		return $h;
	}
	$sec = array(); $cur = null;
	foreach ( preg_split( '/\r\n|\r|\n/', $t ) as $z ) {
		$z = trim( $z ); if ( '' === $z ) { continue; }
		if ( 0 === strpos( $z, '## ' ) ) { $sec[] = array( trim( substr( $z, 3 ) ), array() ); $cur = count( $sec ) - 1; continue; }
		if ( null === $cur ) { $sec[] = array( 'Heute', array() ); $cur = 0; } $sec[ $cur ][1][] = $z;
	}
	$st = array( array( '📍', '#f3efff', '#d9cffb' ), array( '🔍', '#fff7e0', '#f0d9a0' ), array( '💡', '#eaf4ff', '#c4dcf5' ), array( '🌱', '#e9f8ee', '#bfe3c9' ) );
	foreach ( $sec as $i => $q ) {
		$c = $st[ $i % 4 ];
		$h .= '<div style="background:' . $c[1] . ';border:1px solid ' . $c[2] . ';border-radius:14px;padding:12px 14px;margin:0 0 10px;color:#2b2540"><div style="font-weight:700;margin:0 0 6px">'
			. $c[0] . ' ' . esc_html( $q[0] ) . '</div>';
		$in = false;
		foreach ( $q[1] as $z ) {
			if ( 0 === strpos( $z, '- ' ) ) {
				if ( ! $in ) {
					$h .= '<ul style="margin:0 0 0 18px;padding:0">';
					$in = true;
				}
				$h .= '<li style="margin:0 0 5px;line-height:1.5">' . esc_html( substr( $z, 2 ) ) . '</li>';
				continue;
			}
			if ( $in ) { $h .= '</ul>'; $in = false; } $h .= '<p style="margin:0 0 6px;line-height:1.55">' . esc_html( $z ) . '</p>';
		}
		$h .= ( $in ? '</ul>' : '' ) . '</div>';
	}
	return $h;
}
// Frühere Auswertungen: bei jeder neuen Auswertung rutscht die alte hierher (die letzten 12)
function mxtb_ki_alt_html( $uid ) {
	$al = get_user_meta( $uid, 'mxtb_ki_alt', true ); if ( ! is_array( $al ) || ! $al ) { return ''; }
	$h = '<div style="margin-top:14px"><div style="font-weight:700;margin:0 0 6px">🗂️ Frühere Auswertungen</div>';
	foreach ( $al as $a ) {
		if ( empty( $a['text'] ) ) {
			continue;
		}
		$h .= '<details style="margin:0 0 6px;border:1px solid #e3defa;border-radius:12px;padding:8px 12px;background:#fff"><summary style="cursor:pointer;font-weight:600">'
			. esc_html( wp_date( 'j. F Y, H:i', (int) ( $a['ts'] ?? 0 ) ) ) . '</summary><div style="margin-top:8px">' . mxtb_ki_text_html( $a['text'] )
			. '</div></details>';
	}
	return $h . '</div>';
}
// Freigabe: wie viele Bereiche darf die KI lesen (Einstellung wird mit „Meine Analyse“ geteilt)
function mxtb_ki_frei_stand( $uid ) {
	$alle = array_keys( mxan_al_quellen() ); $e = mxan_einst( $uid ); $n = count( array_intersect( $alle, (array) $e['q'] ) );
	if ( 0 === $n ) { return array( false, 'Noch nichts freigegeben: die KI liest nichts.' ); }
	return array( $n === count( $alle ), $n === count( $alle ) ? 'Alles freigegeben.' : $n . ' von ' . count( $alle ) . ' Bereichen freigegeben.' );
}
add_action( 'wp_ajax_mxtb_ki_frei', function () {
	check_ajax_referer( 'mxtb_ki' ); if ( ! mxtb_ki_ok() ) { wp_send_json_error( 'Nicht verfügbar.' ); }
	$uid = get_current_user_id(); $e = mxan_einst( $uid ); $an = ! empty( $_POST['alle'] );
	$q = array_values( array_diff( (array) $e['q'], array_keys( mxan_al_quellen() ) ) ); // Alma und Luna bleiben, wie sie sind
	if ( $an ) { $q = array_values( array_unique( array_merge( $q, array_keys( mxan_al_quellen() ) ) ) ); }
	update_user_meta( $uid, 'mxan_ok', array( 'q' => $q, 'profil' => (int) $e['profil'], 'auto' => (int) $e['auto'], 'ts' => time() ) );
	if ( ! $e['auto'] || ! $q ) {
		delete_user_meta( $uid, 'mxan_an' );
	} elseif ( ! empty( mxan_meta( $uid, 'mxan_t' )['ts'] ) ) {
		update_user_meta( $uid, 'mxan_an', 1 );
	}
	list( , $txt ) = mxtb_ki_frei_stand( $uid ); wp_send_json_success( array( 'txt' => $txt ) );
} );
function mxtb_ki_karte() {
	if ( ! mxtb_ki_zugang() ) { return ''; } $uid = get_current_user_id(); list( $frei, $d, $wann ) = mxtb_ki_frei( $uid ); $adm = user_can( $uid, 'manage_options' );
	$n = wp_create_nonce( 'mxtb_ki' );
	list( $alle, $stand ) = mxtb_ki_frei_stand( $uid );
	$ein_url = function_exists( 'mxse_url' ) ? mxse_url( array( 'k' => 'analyse' ) ) : admin_url();
	$h = '<div class="mxk-card" id="mxtb-ki" style="border:2px solid #7c4dff"><h3 style="margin-top:0">✨ Deine persönliche Auswertung</h3>';
	$h .= '<div style="background:#f3efff;border-left:4px solid #7c4dff;border-radius:10px;padding:10px 12px;margin:0 0 12px;line-height:1.5;font-size:.92em">Eine KI liest die Daten, die du freigegeben hast, und erklärt dir, was in deinem Logbuch zusammenhängt und warum. Sie arbeitet nur, wenn du auf den Knopf tippst. '
		. ( $adm ? 'Du kannst sie so oft erstellen, wie du willst.' : 'Du kannst sie einmal alle 7 Tage erstellen.' )
		. '</div>';
	$h .= '<p id="mxtb-ki-s" class="mxk-small" style="margin:0 0 8px">' . ( ! empty( $d['text'] ) ? 'Stand: ' . esc_html( wp_date( 'j. F Y, H:i',
		(int) $d['ts'] ) ) : 'Noch keine Auswertung erstellt.' ) . '</p>';
	$h .= '<div id="mxtb-ki-t">' . ( ! empty( $d['text'] ) ? mxtb_ki_text_html( $d['text'] ) : '' ) . '</div><p id="mxtb-ki-m" class="mxk-small" style="margin:6px 0"></p>';
	if ( $frei ) {
		$h .= '<button type="button" class="mxk-btn" id="mxtb-ki-b" data-n="' . esc_attr( $n ) . '">' . ( ! empty( $d['text'] ) ? '🔄 Neu auswerten' : '✨ Auswertung erstellen' )
			. '</button>';
	}
	else { $h .= '<p class="mxk-small"><b>🌙 ' . esc_html( ucfirst( $wann ) ) . '.</b></p>'; }
	$h .= '<div style="margin-top:14px;border:1px solid #d9cffb;border-radius:12px;padding:10px 12px;background:#fff"><div style="font-weight:700;margin:0 0 6px">🔐 Was darf die KI lesen?</div>'
		. '<label style="display:flex;gap:10px;align-items:flex-start;cursor:pointer;line-height:1.4"><input type="checkbox" id="mxtb-ki-all" data-n="'
			. esc_attr( $n ) . '"' . ( $alle ? ' checked' : '' ) . ' style="width:20px;height:20px;margin:1px 0 0;flex:none"><span><b>Alle Daten freigeben</b><br><small>Haken weg = die KI liest nichts mehr. Gilt auch für „Meine Analyse“.</small></span></label>'
		. '<p id="mxtb-ki-f" class="mxk-small" style="margin:8px 0 4px">' . esc_html( $stand ) . '</p>'
		. '<p class="mxk-small" style="margin:0">Oder nur bestimmte Daten freigeben: <a href="' . esc_url( $ein_url )
			. '"><b>Zu den Einstellungen →</b></a></p></div>';
	$h .= '<div id="mxtb-ki-h">' . mxtb_ki_alt_html( $uid ) . '</div>';
	$h .= '<script>(function(){var u="' . esc_js( admin_url( 'admin-ajax.php' ) ) . '",b=document.getElementById("mxtb-ki-b"),c=document.getElementById("mxtb-ki-all");'
		. 'if(c){c.addEventListener("change",function(){var f=new FormData(),x=document.getElementById("mxtb-ki-f");f.append("action","mxtb_ki_frei");f.append("_ajax_nonce",c.getAttribute("data-n"));if(c.checked)f.append("alle","1");c.disabled=true;fetch(u,{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){c.disabled=false;x.textContent=(j&&j.success)?j.data.txt:"Das hat nicht geklappt."}).catch(function(){c.disabled=false;x.textContent="Keine Verbindung."})})}'
		. 'if(!b)return;b.addEventListener("click",function(){var t=document.getElementById("mxtb-ki-t"),m=document.getElementById("mxtb-ki-m"),s=document.getElementById("mxtb-ki-s"),h=document.getElementById("mxtb-ki-h");b.disabled=true;m.textContent="Die KI schreibt gerade … das dauert etwa eine halbe Minute.";var f=new FormData();f.append("action","mxtb_ki");f.append("_ajax_nonce",b.getAttribute("data-n"));fetch(u,{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){if(j&&j.success){t.innerHTML=j.data.html;s.textContent="Stand: "+j.data.stand;h.innerHTML=j.data.alt;m.textContent="";b.style.display="none"}else{m.textContent=(j&&j.data)?j.data:"Das hat nicht geklappt.";b.disabled=false}}).catch(function(){m.textContent="Keine Verbindung. Bitte versuche es noch einmal.";b.disabled=false})})})();</script></div>';
	return $h;
}
// Auswertung: Zyklus zuerst (wie fühle ich mich in welcher Phase), dann was sonst auffällt, dann der Verlauf (Kurve und alle Tage).
function mxtb_kurve() {
	$e = mxtb_eintraege(); $heute = strtotime( current_time( 'Y-m-d' ) . ' 12:00' ); $px = 8; $py = 8; $pts = array( 'st' => array(), 'en' => array() ); $n = 0;
	for ( $i = 29; $i >= 0; $i-- ) {
		$d = gmdate( 'Y-m-d', $heute - $i * 86400 ); $x = $px + ( 300 - 2 * $px ) * ( 29 - $i ) / 29;
		foreach ( array( 'st', 'en' ) as $k ) {
			$v = (int) ( $e[ $d ][ $k ] ?? 0 );
			if ( $v >= 1 && $v <= 5 ) {
				$pts[ $k ][] = array( round( $x, 1 ), round( $py + ( 100 - 2 * $py ) * ( 5 - $v ) / 4, 1 ) );
				$n++;
			}
		}
	}
	if ( $n < 3 ) { return ''; }
	$s = '<svg viewBox="0 0 300 100" role="img" aria-label="Stimmung und Energie der letzten 30 Tage" style="width:100%;height:auto;display:block;background:#fff;border:1px solid #e3defa;border-radius:12px">';
	for ( $g = 1; $g <= 5; $g++ ) {
		$y = $py + ( 100 - 2 * $py ) * ( 5 - $g ) / 4;
		$s .= '<line x1="8" x2="292" y1="' . $y . '" y2="' . $y . '" stroke="#ece8fa" stroke-width="1"/>';
	}
	foreach ( array( 'st' => '#7c4dff', 'en' => '#d9a21f' ) as $k => $c ) {
		if ( ! $pts[ $k ] ) { continue; } $l = array(); foreach ( $pts[ $k ] as $p ) { $l[] = $p[0] . ',' . $p[1]; }
		$s .= '<polyline fill="none" stroke="' . $c . '" stroke-width="2" stroke-linejoin="round" points="' . implode( ' ', $l ) . '"/>';
		foreach ( $pts[ $k ] as $p ) { $s .= '<circle cx="' . $p[0] . '" cy="' . $p[1] . '" r="2.6" fill="' . $c . '"/>'; }
	}
	return $s . '</svg><p class="mxk-small" style="margin:6px 0 10px"><b style="color:#7c4dff">● Stimmung</b> &nbsp; <b style="color:#b8860b">● Energie</b> &nbsp; letzte 30 Tage (oben = gut, unten = niedrig)</p>';
}
function mxtb_muster() {
	$d = mxtb_muster_daten(); $s = mxtb_set();
	$css = '<style>.mxtb-kc{margin:0 0 12px;border-radius:16px;background:#fff;border:1px solid var(--kc2,#d9cffa);overflow:hidden}.mxtb-kc>.kh{padding:10px 14px;background:var(--kc3,#f3efff);border-bottom:1px solid var(--kc2,#d9cffa);font-weight:800;font-size:16px;color:var(--kc1,#3d23a8);line-height:1.3}.mxtb-kc>.kh small{display:block;font-weight:500;font-size:13px;color:#5a567a}.mxtb-kc>.kb{padding:12px 14px}'
		. '.mxtb-kc.gr{--kc1:#17652f;--kc2:#a8dfc2;--kc3:#e8f6ee}.mxtb-kc.or{--kc1:#8a5a00;--kc2:#f2d58f;--kc3:#fff4dc}.mxtb-kc.vi{--kc1:#3d23a8;--kc2:#cfc3f5;--kc3:#f3efff}'
		. '.mxtb-ab{margin:14px 0 8px;font-size:17px;font-weight:800;color:#14112b}.mxtb-bw{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin:0 0 12px}.mxtb-bw>div{padding:10px 12px;border-radius:14px;border:1.5px solid;text-align:center;line-height:1.3}.mxtb-bw small{display:block;font-size:12.5px;font-weight:700;opacity:.9}.mxtb-bw b{display:block;font-size:15px;margin:2px 0}.mxtb-bw span{font-size:13px}.mxtb-bw .b1{background:#e8f6ee;border-color:#a8dfc2;color:#17652f}.mxtb-bw .b2{background:#fff4dc;border-color:#f2d58f;color:#8a5a00}'
		. '.mxtb-zb{display:flex;align-items:center;gap:8px;margin:4px 0;font-size:14px;color:#14112b}.mxtb-zb>span:first-child{width:74px;flex:none}.mxtb-zb>i{flex:1;height:10px;border-radius:99px;background:#e9e5f7;overflow:hidden;display:block}.mxtb-zb>i>em{display:block;height:100%;border-radius:99px;background:linear-gradient(90deg,#7c4dff,#4b2fd0)}.mxtb-zb>b{width:30px;text-align:right;flex:none;font-size:14px}.mxtb-zb.e>i>em{background:linear-gradient(90deg,#f0c14b,#d9a21f)}'
		. '.mxtb-cr{margin:10px 0 0;padding:8px 0 0;border-top:1px dashed #e3defa}.mxtb-cr .l{display:block;margin:0 0 5px;font-size:12.5px;font-weight:800;letter-spacing:.03em;text-transform:uppercase;color:#6b6786}.mxtb-cr .c{display:inline-block;margin:0 5px 5px 0;padding:3px 10px;border-radius:999px;background:#f3efff;color:#2d1b69;font-size:13.5px}.mxtb-cr .c i{font-style:normal;font-weight:800;margin-left:4px;color:#5b34d1}'
		. '.mxtb-fr{display:grid;grid-template-columns:1fr auto;gap:2px 12px;align-items:center;padding:10px 0;border-top:1px solid #eee9fb}.mxtb-fr:first-child{border-top:0;padding-top:0}.mxtb-fr .t small{display:block;font-size:12.5px;font-weight:700;letter-spacing:.03em;text-transform:uppercase;color:#6b6786}.mxtb-fr .t b{font-size:16px;color:#14112b;line-height:1.3}.mxtb-fr .d{text-align:center;min-width:64px;padding:6px 10px;border-radius:12px;line-height:1.15}.mxtb-fr .d b{display:block;font-size:19px}.mxtb-fr .d small{font-size:11.5px;font-weight:600}.mxtb-fr .d.g{background:#e8f6ee;color:#17652f}.mxtb-fr .d.s{background:#fff0e0;color:#a24d00}.mxtb-fr .d.n{background:#f3efff;color:#3d23a8}.mxtb-fr .n{grid-column:1 / -1;font-size:13px;color:#6b6786}.mxtb-fr .dd{display:flex;gap:6px;flex-wrap:wrap}.mxtb-fr .dd .d{min-width:64px}.mxtb-tz{display:flex;gap:10px;margin:0 0 12px}.mxtb-tz>div{flex:1;padding:10px 8px;border-radius:14px;border:1.5px solid #cfc3f5;background:#f3efff;text-align:center;line-height:1.4;color:#3d23a8}.mxtb-tz small{display:block;font-size:13px;font-weight:800;margin:0 0 2px}.mxtb-tz span{display:block;font-size:13px;color:#14112b}.mxtb-tz span b{font-size:17px}</style>';
	$h = $css;
	if ( $d['n'] < 7 ) { $h .= mxtb_muster_alt(); }
	else {
		$pkt = function ( $x ) { return number_format_i18n( abs( $x ), 1 ); };
		$h .= '<div class="mxk-card"><h3 style="margin:0 0 4px">📊 Auswertung</h3><p class="mxk-small" style="margin:0 0 4px">Aus <b>'
			. (int) $d['n'] . '</b> Tagen · im Schnitt Stimmung <b>' . mxtb_f1( $d['gesamt'][0] ) . '</b> und Energie <b>'
			. mxtb_f1( $d['gesamt'][1] ) . '</b> (von 5)</p>';
		// 1. Zyklus
		if ( mxtb_ein( 'zyklus', $s ) && ! empty( $s['zyk'] ) ) {
			$pn = mxtb_phasen();
			$col = array( 'periode' => '#c0392b', 'vor' => '#2e9e5b', 'eisprung' => '#e0a93a', 'nach1' => '#3b82c4', 'nach2' => '#7c4dff', 'vorper' => '#d9822b' );
			$h .= '<div class="mxtb-ab">🌙 So fühlst du dich in deinem Zyklus</div>';
			if ( ! $d['phasen'] ) {
				$h .= '<p class="mxk-small">Dafür braucht es deine Periodenstarts im Zyklus-Bereich. Sobald Einträge zu den Phasen da sind, siehst du hier, wie du dich in jeder Phase fühlst.</p>';
			}
			else {
				$ok = array_filter( $d['phasen'], function ( $r ) { return $r['tage'] >= 3 && null !== $r['st']; } );
				if ( count( $ok ) >= 2 ) {
					uasort( $ok, function ( $a, $b ) {
						return $b['st'] <=> $a['st'];
					} );
					$hoch = array_key_first( $ok );
					$tief = array_key_last( $ok );
					if ( $ok[ $hoch ]['st'] - $ok[ $tief ]['st'] >= 0.3 ) {
						$h .= '<div class="mxtb-bw"><div class="b1"><small>🌟 Am besten</small><b>' . esc_html( $pn[ $hoch ] ) . '</b><span>Stimmung Ø '
							. mxtb_f1( $ok[ $hoch ]['st'] ) . '</span></div><div class="b2"><small>🌧 Am schwersten</small><b>' . esc_html( $pn[ $tief ] )
							. '</b><span>Stimmung Ø ' . mxtb_f1( $ok[ $tief ]['st'] ) . '</span></div></div>';
					}
				}
				$bar = function ( $l, $v, $cl ) {
					return null === $v ? '' : '<div class="mxtb-zb ' . $cl . '"><span>' . $l . '</span><i><em style="width:' . round( 20 * max( 0,
						min( 5, $v ) ) ) . '%"></em></i><b>' . mxtb_f1( $v ) . '</b></div>';
				};
				foreach ( $pn as $pk => $pname ) {
					if ( empty( $d['phasen'][ $pk ] ) ) { continue; } $r = $d['phasen'][ $pk ]; $c = $col[ $pk ] ?? '#7c4dff';
					$k = '<div class="mxtb-kc" style="border-left:6px solid ' . esc_attr( $c ) . '"><div class="kh" style="color:#14112b">'
						. esc_html( $pname ) . '<small>' . (int) $r['tage'] . ' Tag' . ( 1 === (int) $r['tage'] ? '' : 'e' ) . ' eingetragen'
						. ( $r['tage'] < 3 ? ' · noch zu wenig für eine sichere Aussage' : '' ) . '</small></div><div class="kb">'
						. $bar( 'Stimmung', $r['st'], 's' ) . $bar( 'Energie', $r['en'], 'e' );
					foreach ( array( 'Gefühle' => '💗 Gefühle', 'Beschwerden' => '🩹 Beschwerden', 'Trigger durch' => '⚡ Trigger durch' ) as $zk => $zl ) {
						if ( empty( $r['z'][ $zk ] ) ) { continue; } $t = '';
						foreach ( $r['z'][ $zk ] as $w => $cn ) { $t .= '<span class="c">' . esc_html( $w ) . ( $cn > 1 ? '<i>' . (int) $cn . '×</i>' : '' ) . '</span>'; }
						$k .= '<div class="mxtb-cr"><span class="l">' . $zl . '</span>' . $t . '</div>';
					}
					$h .= $k . '</div></div>';
				}
			}
		}
		// 1b. Träume und Zyklus
		$td = mxtb_traum_daten(); $zy = mxtb_ein( 'zyklus', $s ) && ! empty( $s['zyk'] );
			$h .= '<div class="mxtb-ab">' . ( $zy ? '💭 Träume und Zyklus' : '💭 Deine Träume' ) . '</div>';
		if ( $td['n'] < 5 ) {
			$h .= '<p class="mxk-small">Dafür fehlen noch Traumeinträge (bisher ' . (int) $td['n'] . ' Nächte). Trage auch Nächte ein, an die du dich nicht erinnerst („Nichts erinnert“), sonst fehlt der Vergleich.</p>';
		}
		else {
			$zl = function ( $titel, $z, $c ) {
				if ( ! $z['tage'] ) { return ''; } $pc = function ( $n ) use ( $z ) { return round( 100 * $n / $z['tage'] ) . ' %'; };
				$chips = array( 'Erinnert' => $z['erinnert'], 'Keine Erinnerung' => $z['nichts'], 'Viel geträumt' => $z['viel'], 'Wirr' => $z['wirr'],
					'Klar' => $z['klar'] );
				$t = '';
				foreach ( $chips as $l => $n ) { $t .= '<span class="c">' . esc_html( $l ) . '<i>' . $pc( $n ) . '</i></span>'; }
				return '<div class="mxtb-fr" style="display:block"><div class="t"><small>' . (int) $z['tage'] . ' Nächte</small><b>'
					. esc_html( $titel ) . '</b></div><div class="mxtb-cr" style="border:0;margin:6px 0 0;padding:0">' . $t . '</div></div>';
			};
			$pn2 = mxtb_phasen(); $zz = '';
			foreach ( $td['ph'] as $pk => $z ) { $zz .= $zl( ( mxtb_phase_fach()[ $pk ] ?? $pn2[ $pk ] ) . ' (' . $pn2[ $pk ] . ')', $z, '' ); }
			if ( '' !== $zz ) {
				$h .= '<div class="mxtb-kc vi"><div class="kh">🌙 Nach Zyklusphase<small>Wie oft du dich an Träume erinnerst, in jeder Phase</small></div><div class="kb">'
					. $zz . '</div></div>';
			}
			if ( ! $zy ) {
					$zn = $zl( 'Alle Nächte', $td['all'], '' ) . $zl( 'Nach gutem Schlaf (4–5)', $td['sl']['gut'], '' ) . $zl( 'Nach schlechtem Schlaf (1–2)',
						$td['sl']['schlecht'], '' );
					if ( '' !== $zn ) {
						$h .= '<div class="mxtb-kc vi"><div class="kh">🌙 Deine Nächte<small>Wie oft du dich an Träume erinnerst, auch nach gutem oder schlechtem Schlaf</small></div><div class="kb">'
							. $zn . '</div></div>';
					}
				}
				$h .= '<p class="mxk-small">Wirr = Gefühl „Verwirrung“ angekreuzt. Viel = zwei oder mehr Träume oder ein langer Eintrag.'
					. ( $zy ? ' Phasen mit weniger als 5 Nächten sind noch nicht aussagekräftig.' : '' ) . '</p>';
		}
			// Gemeinsame Bausteine der folgenden Kacheln
			$pn3 = mxtb_phasen();
			$ph_hint = function ( $r ) use ( $pn3 ) {
				return empty( $r['phz'] ) ? '' : '<div class="n" style="color:#a24d00">Kommt vor allem in der ' . esc_html( $pn3[ $r['phz'][0] ] )
					. ' vor (' . (int) $r['phz'][1] . ' von ' . (int) $r['phz'][2] . ' Tagen), kann also am Zyklus liegen.</div>';
			};
			$bd = function ( $l, $v ) use ( $pkt ) {
				if ( null === $v ) {
					return '';
				}
				$kl = abs( $v ) < 0.4 ? 'n' : ( $v > 0 ? 'g' : 's' );
				return '<div class="d ' . $kl . '"><b>' . ( abs( $v ) < 0.3 ? '±0' : ( $v > 0 ? '+' : '−' ) . $pkt( $v ) )
					. '</b><small>' . esc_html( $l ) . '</small></div>';
			};
			$kachel = function ( $cls, $titel, $sub, $zeilen, $leer = '' ) {
				if ( ! $zeilen && '' === $leer ) {
					return '';
				}
				return '<div class="mxtb-kc ' . $cls . '"><div class="kh">' . $titel . '<small>' . $sub . '</small></div><div class="kb">'
					. ( $zeilen ? implode( '', $zeilen ) : '<p class="mxk-small" style="margin:0">' . $leer . '</p>' ) . '</div></div>';
			};
			$fndr = function ( $liste, $t ) { foreach ( $liste as $r ) { if ( $t === $r['txt'] ) { return $r; } } return null; };
			// 1c. Beziehung: wie sie mit Stimmung, Energie und Zyklus zusammenhängt
			$bzk = '';
			foreach ( array( 'Beziehung heute hoch' => 'Beziehung gut (4–5)', 'Beziehung heute niedrig' => 'Beziehung schwer (1–2)' ) as $lab => $nm ) {
				$r = $fndr( $d['vergleich'], $lab ); if ( ! $r ) { continue; }
				$bzk .= '<div class="mxtb-fr"><div class="t"><small>An Tagen mit</small><b>' . esc_html( $nm ) . '</b></div><div class="dd">'
					. $bd( 'Stimmung', $r['d_st'] ) . $bd( 'Energie', $r['d_en'] ) . '</div><div class="n">' . (int) $r['mit'][2]
					. ' Tage mit · ' . (int) $r['ohne'][2] . ' Tage ohne</div>' . $ph_hint( $r ) . '</div>';
			}
			$bph = array(); foreach ( $d['phasen'] as $pk => $r ) { if ( $r['tage'] >= 3 && null !== $r['nae'] ) { $bph[ $pk ] = $r['nae']; } }
			if ( count( $bph ) >= 2 ) {
				$bt = $bph; arsort( $bt ); $bh = array_key_first( $bt ); $bl = array_key_last( $bt );
				if ( $bt[ $bh ] - $bt[ $bl ] >= 0.3 ) {
					$bzk .= '<div class="mxtb-bw" style="margin-top:12px"><div class="b1"><small>💞 Am besten</small><b>' . esc_html( $pn3[ $bh ] )
						. '</b><span>Beziehung Ø ' . mxtb_f1( $bt[ $bh ] ) . '</span></div><div class="b2"><small>🌧 Am schwersten</small><b>'
						. esc_html( $pn3[ $bl ] ) . '</b><span>Beziehung Ø ' . mxtb_f1( $bt[ $bl ] ) . '</span></div></div>';
				}
				foreach ( $pn3 as $pk => $pname ) {
					if ( isset( $bph[ $pk ] ) ) {
						$bzk .= '<div class="mxtb-zb"><span style="width:120px">' . esc_html( $pname ) . '</span><i><em style="width:'
							. round( 20 * max( 0, min( 5, $bph[ $pk ] ) ) ) . '%"></em></i><b>' . mxtb_f1( $bph[ $pk ] ) . '</b></div>';
					}
				}
			}
			if ( '' !== $bzk ) {
				$h .= '<div class="mxtb-ab">' . ( $zy ? '💞 Beziehung, Stimmung und Zyklus' : '💞 Beziehung, Stimmung und Energie' )
					. '</div><div class="mxtb-kc vi"><div class="kh">💞 Wie hängt deine Beziehung mit Stimmung und Energie ' . ( $zy ? 'und Zyklus ' : '' )
					. 'zusammen?<small>Beziehung von 1 (schwer) bis 5 (wunderbar)' . ( $zy ? ', nach Zyklusphase und' : '' ) . ' an Tagen mit guter oder schwerer Beziehung</small></div><div class="kb">'
					. $bzk . '</div></div>';
			}
						// 1d. So verläuft dein Tag: Tageszeiten und Wochentage, für alle
			$tg = mxtb_tag_daten(); $tgh = '';
			if ( $tg['slots'] ) {
				$tz = '';
				foreach ( array( 'mittag' => '☀️ Tagsüber', 'abend' => '🌙 Abends' ) as $k => $nm ) {
					if ( ! isset( $tg['slots'][ $k ] ) ) {
						continue;
					}
					$v = $tg['slots'][ $k ];
					$tz .= '<div><small>' . $nm . '</small>' . ( null !== $v[0] ? '<span>Stimmung <b>' . mxtb_f1( $v[0] ) . '</b></span>' : '' )
						. ( null !== $v[1] ? '<span>Energie <b>' . mxtb_f1( $v[1] ) . '</b></span>' : '' ) . '</div>';
				}
				$tgh .= '<div class="mxtb-tz">' . $tz . '</div>';
			}
			if ( count( $tg['wt'] ) >= 3 ) {
				$wn = array( 1 => 'Montag', 2 => 'Dienstag', 3 => 'Mittwoch', 4 => 'Donnerstag', 5 => 'Freitag', 6 => 'Samstag', 7 => 'Sonntag' );
				$wt = $tg['wt'];
				uasort( $wt, function ( $a, $b ) {
					return $b[2] <=> $a[2];
				} );
				$wh = array_key_first( $wt );
				$wl = array_key_last( $wt );
				if ( $wt[ $wh ][2] - $wt[ $wl ][2] >= 0.3 ) {
					$wf = function ( $r ) {
						return ( null !== $r[0] ? 'Stimmung Ø ' . mxtb_f1( $r[0] ) : '' ) . ( null !== $r[0] && null !== $r[1] ? ' · ' : '' )
							. ( null !== $r[1] ? 'Energie Ø ' . mxtb_f1( $r[1] ) : '' );
					};
					$tgh .= '<div class="mxtb-bw"><div class="b1"><small>🌟 Bester Wochentag</small><b>' . esc_html( $wn[ $wh ] )
						. '</b><span>' . esc_html( $wf( $wt[ $wh ] ) ) . '</span></div><div class="b2"><small>🌧 Schwerster Wochentag</small><b>'
						. esc_html( $wn[ $wl ] ) . '</b><span>' . esc_html( $wf( $wt[ $wl ] ) ) . '</span></div></div>';
				}
			}
			if ( '' !== $tgh ) {
				$h .= '<div class="mxtb-ab">🕒 So verläuft dein Tag</div><div class="mxtb-kc vi"><div class="kh">🕒 Stimmung und Energie im Tagesverlauf und in der Woche<small>Durchschnitt aus deinen Einträgen (von 5)</small></div><div class="kb">'
					. $tgh . '</div></div>';
			}
			// 2. Was sonst auffällt: nur Einflüsse, die Stimmung und Energie plausibel verändern (Schlaf, Sport, Praxis, Mittel, Essen-Stichworte); Ernährung und Histamin haben eigene Kacheln
			$zeile = function ( $r ) use ( $bd, $ph_hint ) {
				$p = explode( ': ', (string) $r['txt'], 2 ); $grp = isset( $p[1] ) ? $p[0] : ''; $nm = isset( $p[1] ) ? $p[1] : $p[0];
				return '<div class="mxtb-fr"><div class="t">' . ( '' !== $grp ? '<small>' . esc_html( $grp ) . '</small>' : '' )
					. '<b>' . esc_html( $nm ) . '</b></div><div class="dd">' . $bd( 'Stimmung', $r['d_st'] ) . $bd( 'Energie', $r['d_en'] )
					. '</div><div class="n">' . (int) $r['mit'][2] . ' Tage mit · ' . (int) $r['ohne'][2] . ' Tage ohne</div>'
					. $ph_hint( $r ) . '</div>';
			};
			$fest = mxtb_fest_ernaehrung(); $gut_g = array( 'ernaehrung', 'mittel', 'sport', 'praxis', 'koerper' );
			$teile = function ( $liste ) use ( $zeile, $fest, $gut_g ) {
				$g = array(); $sc = array();
				foreach ( $liste as $r ) {
					if ( ! in_array( $r['rolle'], array( 'a', 'b' ), true ) || ! in_array( $r['g'], $gut_g, true ) || in_array( $r['txt'], $fest, true ) ) { continue; }
					$ds = (float) ( $r['d_st'] ?? 0 ); $de = (float) ( $r['d_en'] ?? 0 ); $up = $ds >= 0.4 || $de >= 0.4; $dn = $ds <= -0.4 || $de <= -0.4;
					if ( $up === $dn ) { continue; } // nichts Klares, oder Stimmung und Energie gehen in verschiedene Richtungen
					if ( $up ) { $g[] = $zeile( $r ); } else { $sc[] = $zeile( $r ); }
				}
				return array( array_slice( $g, 0, 3 ), array_slice( $sc, 0, 3 ) );
			};
			list( $gut, $schl ) = $teile( $d['vergleich'] );
			// Eine Zeile pro Merkmal: Stimmung und Energie heute, später am Tag und am nächsten Tag, dazu ein Satz mit dem deutlichsten Unterschied
			$tagzeile = function ( $lab, $kopf, $name ) use ( $d, $fndr, $bd, $ph_hint, $pkt ) {
				$r0 = $fndr( $d['vergleich'], $lab ); $r1 = $fndr( $d['folge'], $lab ); $rz = $fndr( $d['zeit'], $lab ); if ( ! $r0 && ! $r1 && ! $rz ) { return ''; }
				$w = array();
				if ( $r0 ) {
					$w['Stimmung heute'] = $r0['d_st'];
					$w['Energie heute'] = $r0['d_en'];
				}
				if ( $rz ) {
					$w['Energie später'] = $rz['diff'];
				}
				if ( $r1 ) {
					$w['Stimmung morgen'] = $r1['d_st'];
					$w['Energie morgen'] = $r1['d_en'];
				}
				$bk = null; foreach ( $w as $n => $v ) { if ( null !== $v && abs( $v ) >= 0.4 && ( null === $bk || abs( $v ) > abs( $w[ $bk ] ) ) ) { $bk = $n; } }
				$pl = ''; foreach ( $w as $n => $v ) { $pl .= $bd( $n, $v ); }
				$sa = null === $bk ? '<div class="n">Kaum Unterschied bei Stimmung und Energie.</div>' : '<div class="n" style="font-size:14px;color:#14112b"><b>Am deutlichsten:</b> '
					. esc_html( $bk ) . ' ' . ( $w[ $bk ] > 0 ? 'höher' : 'niedriger' ) . ' um ' . $pkt( $w[ $bk ] ) . '</div>';
				$rr = $r0 ?: $r1;
				return '<div class="mxtb-fr" style="display:block"><div class="t"><small>' . esc_html( $kopf ) . '</small><b>'
					. esc_html( $name ) . '</b></div><div class="dd" style="margin-top:6px">' . $pl . '</div>' . $sa . ( $rr ? '<div class="n">'
					. (int) $rr['mit'][2] . ' Tage mit · ' . (int) $rr['ohne'][2] . ' Tage ohne</div>' : '' ) . ( $r0 ? $ph_hint( $r0 ) : '' )
					. '</div>';
			};
			$ev = array();
			foreach ( array( 'Ernährung: Ungesunde Kohlenhydrate', 'Ernährung: Gesunde Kohlenhydrate', 'Ernährung: Protein ohne Kohlenhydrate',
				'Ernährung: Wenig Carbs', 'Ernährung: Viele Carbs', 'Ernährung: Mahlzeit ohne Protein', 'Ernährung: Protein', 'Ernährung: Fett & Gemüse' ) as $lab ) {
				$z = $tagzeile( $lab, 'An Tagen mit', str_replace( 'Ernährung: ', '', $lab ) );
				if ( '' !== $z ) {
					$ev[] = $z;
				}
			}
			// Essen, Körper und Histamin: Körperreaktion pro Mahlzeit und was Histamin mit Stimmung und Energie macht
			$hi = array();
			$z = $tagzeile( 'Ernährung: Histamin-Reaktion', 'An Tagen mit', 'Histamin-Reaktion' ); if ( '' !== $z ) { $hi[] = $z; }
			$er = array();
			foreach ( array_slice( $d['essen'], 0, 3 ) as $r ) {
				$p = explode( ': ', (string) $r['a'], 2 ); $hf = 'häufiger' === $r['ri']; $gutr = 'Gut vertragen' === $r['b']; $schlecht = $gutr ? ! $hf : $hf;
				$er[] = '<div class="mxtb-fr" style="display:block"><div class="t"><small>Mahlzeiten mit · ' . esc_html( isset( $p[1] ) ? $p[0] : 'Essen' )
					. '</small><b>' . esc_html( isset( $p[1] ) ? $p[1] : $p[0] ) . '</b></div><p style="margin:6px 0 4px;font-size:15px;color:#14112b">→ <b>'
					. esc_html( $r['b'] ) . '</b> kam <b style="color:' . ( $schlecht ? '#a24d00' : '#17652f' ) . '">' . ( $hf ? 'häufiger' : 'seltener' )
					. '</b> vor</p><div class="n">Mit: ' . (int) $r['mit'][0] . ' von ' . (int) $r['mit'][1] . ' Mahlzeiten · ohne: '
					. (int) $r['ohne'][0] . ' von ' . (int) $r['ohne'][1] . ' Mahlzeiten</div></div>';
			}
			$inh = $kachel( 'gr', '✅ Das tut dir gut', 'An diesen Tagen waren Stimmung und/oder Energie mindestens 0,4 höher als sonst', $gut,
				'Noch nichts Eindeutiges. Je mehr Tage du einträgst (Meditation, Atmung, Sport, Schlaf, Essen), desto eher zeigt sich, was dir guttut.' )
				. $kachel( 'or', '⚠️ Das zieht dich eher runter', 'An diesen Tagen waren Stimmung und/oder Energie mindestens 0,4 tiefer als sonst',
					$schl, 'Bisher fällt nichts auf. Trage ein, wenn du z. B. Alkohol, Zucker oder Histamin-Lebensmittel hattest oder zu wenig geschlafen hast, dann wird hier sichtbar, was dich runterzieht.' )
				. $kachel( 'or', '🍽 Ernährung, Stimmung und Energie', 'Heute, später am Tag und am nächsten Tag', $ev, 'Noch zu wenige Tage. Trage Mahlzeiten mit gesunden und ungesunden Kohlenhydrate, Protein sowie Fett und Gemüse ein, dann siehst du hier, was sie mit Stimmung und Energie machen.' )
				. $kachel( 'vi', '🌡 Essen, Körper und Histamin', 'Wie dein Körper auf Mahlzeiten reagiert und was Histamin mit Stimmung und Energie macht',
					array_merge( $hi, $er ), 'Noch zu wenige Tage. Trage bei Mahlzeiten Stichworte (z. B. Histamin) und die Reaktion deines Körpers ein, dann siehst du hier Zusammenhänge.' );
			$h .= '<div class="mxtb-ab">🔍 Was sonst auffällt</div>' . $inh;
			$h .= '<p class="mxk-small" style="margin:6px 0 0">Gezählt aus deinen eigenen Einträgen, nur Vergleiche mit mindestens 4 Tagen mit und 4 Tagen ohne. Das zeigt, was zusammen auftritt, nicht sicher, was die Ursache ist. Wo der Zyklus mitspielen kann, steht ein Hinweis dabei. Was du jeden Tag gleich machst, lässt sich nicht vergleichen.</p></div>';
		// Die Auswertung mit KI steht im Mentor Portal (Seite „Meine Analyse“)
	}
	// 3. Verlauf: Kurve und alle Tage
	$h .= '<div class="mxk-card"><h3 style="margin:0 0 8px">📈 Verlauf</h3>' . mxtb_kurve() . '<details class="mxtb-det"'
		. ( isset( $_GET['alle'] ) ? ' open' : '' ) . '><summary style="cursor:pointer;font-weight:800;font-size:16px">📅 Alle Tage ansehen</summary><div style="margin-top:10px">'
		. mxtb_verlauf() . '</div></details></div>';
	return $h;
}
// Zu wenige Tage für die Auswertung: kurzer Hinweis
function mxtb_muster_alt() {
	$d = mxtb_muster_daten();
	return '<div class="mxk-card"><h3>📊 Auswertung</h3><p>Dafür brauche ich noch etwas mehr Daten. Du hast <b>' . (int) $d['n']
		. '</b> Tag(e) mit Stimmung oder Energie eingetragen. Ab etwa 7 Tagen gibt es erste Hinweise, wirklich aussagekräftig wird es nach 3 bis 4 Wochen. Beim Zyklus nach zwei bis drei Zyklen.</p><p class="mxk-small">Tipp: Trage jeden Tag wenigstens Stimmung und Energie ein, das dauert nur eine Sekunde.</p></div>';
}
