<?php
/**
 * Essensplan: Merkmale der Lebensmittel aus data/lebensmittel.php (dort stehen die Nährwerte, hier steht, wie ein Lebensmittel in einen Tagesplan passt).
 *
 * Eintrag: Schlüssel => 'Rolle|Mahlzeiten|Menge Einheit|Herkunft|Allergene und Gruppen|Familie'
 *   Rolle:      p Eiweißquelle, g Gemüse und Salat, o Obst, k Beilage (Getreide, Kartoffeln, Brot), n Nüsse und Samen, f Fett, z Zugabe (Käse, Schinken, Leber),
 *               d Getränk, w Kräuter und Würze. Was im Plan nicht vorkommen soll (Süßes, Alkohol, Fertiges, Soßen, Pflanzendrinks: je nach Sorte
 *               angereichert oder nicht), steht hier einfach nicht.
 *   Mahlzeiten: f Frühstück, m Mittag, a Abend, s Snack
 *   Menge:      übliche Portion im Plan, Einheit wie in mxlm_einheiten() (st, sc, bl, hv, po, gl, g, ml, el, tl)
 *   Herkunft:   f Fleisch, i Fisch und Meeresfrüchte, m Milch, e Ei (leer = pflanzlich). Daraus folgt, was zu vegetarisch, vegan und Carnivore passt.
 *   Allergene:  gl Gluten, mi Milch, la Laktose, ei Ei, nu Nüsse, er Erdnüsse, so Soja, fi Fisch, kr Krebs- und Weichtiere, se Sesam, sl Sellerie, sf Senf,
 *               hi histaminreich oder Histamin-Auslöser (streng: auch aller Fisch und alle Meeresfrüchte, weil die Verträglichkeit an der Frische hängt, dazu
 *               Hülsenfrüchte, Soja, Pilze und was die SIGHI-Liste sonst als kritisch führt), sw Schweinefleisch, le Innereien, oe Pflanzenöl außer Olivenöl
 *   Familie:    Lebensmittel derselben Familie stehen nie zweimal im selben Plan (zum Beispiel nur eine Art Ei, nur ein Blattsalat)
 *
 * Wer ein neues Lebensmittel in die Liste aufnimmt, trägt es auch hier ein. Was hier fehlt, kommt im Plan nicht vor (das gilt auch für alles, was die KI nachgeschlagen hat:
 * dafür sind die Allergene nicht geprüft).
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function mxep_merkmale() {
	static $m = null; if ( null !== $m ) { return $m; }
	$m = array(
		// Eier
		'ei' => 'p|fa|2 st|e|ei|ei', 'ruehrei' => 'p|f|1 po|em|ei,mi,la|ei', 'spiegelei' => 'p|fa|2 st|e|ei|ei', 'ei_gekocht' => 'p|fas|2 st|e|ei|ei', 'omelett' => 'p|fa|1 po|em|ei,mi,la|ei',
		// Fleisch
		'haehnchenbrust' => 'p|ma|1 po|f||huhn', 'haehnchenschenkel' => 'p|ma|1 po|f||huhn', 'haehnchen_mit_haut' => 'p|ma|1 po|f||huhn', 'putenbrust' => 'p|ma|1 po|f||huhn',
		'rinderhackfleisch' => 'p|ma|1 po|f||rind', 'rindersteak' => 'p|ma|1 po|f||rind', 'lammfleisch' => 'p|ma|1 po|f||lamm', 'ente' => 'p|ma|1 po|f||ente',
		'schweinefilet' => 'p|ma|1 po|f|sw|schwein', 'schweineschnitzel' => 'p|ma|1 po|f|sw|schwein', 'schweinehackfleisch' => 'p|ma|1 po|f|sw|schwein',
		'speck' => 'z|f|3 sc|f|sw,hi|schinken', 'kochschinken' => 'z|fa|2 sc|f|sw,hi|schinken', 'rinderleber' => 'z|ma|30 g|f|le,hi|leber',
		// Fisch und Meeresfrüchte
		'lachs' => 'p|ma|1 po|i|fi,hi|lachs', 'raeucherlachs' => 'p|fas|3 sc|i|fi,hi|lachs', 'forelle' => 'p|ma|1 po|i|fi,hi|', 'kabeljau' => 'p|ma|1 po|i|fi,hi|', 'hering' => 'p|ma|1 po|i|fi,hi|',
		'makrele' => 'p|ma|1 po|i|fi,hi|', 'thunfisch_dose' => 'p|mas|1 po|i|fi,hi|', 'sardinen_dose' => 'p|mas|1 po|i|fi,hi|', 'garnelen' => 'p|ma|1 po|i|kr,hi|', 'tintenfisch' => 'p|ma|1 po|i|kr,hi|', 'muscheln' => 'p|ma|1 po|i|kr,hi|',
		// Pflanzliches Eiweiß
		'tofu' => 'p|fma|1.5 po||so,hi|soja', 'tempeh' => 'p|ma|1 po||so,hi|soja', 'edamame' => 'p|mas|1 po||so,hi|', 'linsen_gekocht' => 'p|ma|1 po||hi|huelse', 'kichererbsen_gekocht' => 'p|ma|1 po||hi|huelse',
		'kidneybohnen' => 'p|ma|1 po||hi|bohne', 'weisse_bohnen' => 'p|ma|1 po||hi|bohne', 'schwarze_bohnen' => 'p|ma|1 po||hi|bohne',
		// Milch und Milchprodukte
		'vollmilch' => 'd|fs|1 gl|m|mi,la|milch', 'fettarme_milch' => 'd|fs|1 gl|m|mi,la|milch', 'joghurt_natur' => 'p|fs|1 po|m|mi,la,hi|joghurt', 'griechischer_joghurt' => 'p|fs|1 po|m|mi,la,hi|joghurt',
		'magerquark' => 'p|fsa|1 po|m|mi,la|quark', 'huettenkaese' => 'p|fsa|1.5 po|m|mi,la|quark', 'gouda' => 'z|fas|2 sc|m|mi,hi|kaese', 'emmentaler' => 'z|fas|2 sc|m|mi,hi|kaese', 'cheddar' => 'z|fas|2 sc|m|mi,hi|kaese',
		'mozzarella' => 'z|ma|0.5 st|m|mi,la|kaese', 'feta' => 'z|ma|1 po|m|mi,la|kaese', 'parmesan' => 'z|ma|20 g|m|mi,hi|kaese', 'camembert' => 'z|as|1 po|m|mi,hi|kaese', 'frischkaese' => 'z|f|30 g|m|mi,la|kaese', 'ziegenkaese' => 'z|ma|1 po|m|mi,la|kaese',
		'butter' => 'f|fma|10 g|m|mi|', 'sahne' => 'f|ma|30 g|m|mi,la|sahne', 'saure_sahne' => 'f|ma|30 g|m|mi,la,hi|sahne',
		// Beilagen
		'haferflocken' => 'k|f|1 po||gl|', 'reis_gekocht' => 'k|ma|1 po|||reis', 'vollkornreis_gekocht' => 'k|ma|1 po|||reis', 'kartoffeln_gekocht' => 'k|ma|2 st|||kartoffel', 'suesskartoffel' => 'k|ma|1 st|||kartoffel',
		'quinoa_gekocht' => 'k|ma|1 po|||korn', 'hirse_gekocht' => 'k|ma|1 po|||korn', 'buchweizen_gekocht' => 'k|ma|1 po|||korn', 'couscous_gekocht' => 'k|ma|1 po||gl|korn', 'bulgur_gekocht' => 'k|ma|1 po||gl|korn',
		'vollkornnudeln_gekocht' => 'k|ma|1 po||gl|nudel', 'vollkornbrot' => 'k|fa|2 sc||gl|brot', 'roggenbrot' => 'k|fa|2 sc||gl|brot', 'pumpernickel' => 'k|fa|2 sc||gl|brot', 'knaeckebrot' => 'k|fa|3 sc||gl|brot',
		// Obst
		'apfel' => 'o|fs|1 st|||', 'banane' => 'o|fs|1 st||hi|', 'orange' => 'o|fs|1 st||hi|zitrus', 'mandarine' => 'o|fs|2 st||hi|zitrus', 'grapefruit' => 'o|fs|0.5 st||hi|zitrus', 'birne' => 'o|fs|1 st|||',
		'erdbeeren' => 'o|fs|1 po||hi|beere', 'heidelbeeren' => 'o|fs|1 po|||beere', 'himbeeren' => 'o|fs|1 po||hi|beere', 'brombeeren' => 'o|fs|1 po|||beere', 'weintrauben' => 'o|fs|1 po|||', 'kiwi' => 'o|fs|2 st||hi|',
		'mango' => 'o|fs|0.5 st|||', 'ananas' => 'o|fs|1 po||hi|', 'wassermelone' => 'o|fs|1 po|||melone', 'honigmelone' => 'o|fs|1 po|||melone', 'pfirsich' => 'o|fs|1 st|||', 'pflaume' => 'o|fs|2 st|||', 'kirschen' => 'o|fs|1 po|||',
		'aprikose' => 'o|fs|3 st|||', 'papaya' => 'o|fs|1 po||hi|', 'granatapfel' => 'o|fs|0.5 st|||', 'guave' => 'o|fs|1 st||hi|', 'litschi' => 'o|fs|6 st|||', 'passionsfrucht' => 'o|fs|3 st|||', 'feigen' => 'o|fs|2 st|||',
		// Fett, Nüsse und Samen
		'olivenoel' => 'f|ma|1 el|||oel', 'rapsoel' => 'f|ma|1 el||oe|oel', 'kokosoel' => 'f|ma|1 el||oe|oel', 'leinoel' => 'f|ma|1 el||oe|oel', 'kokosmilch' => 'f|ma|100 ml|||', 'avocado' => 'f|fma|0.5 st||hi|', 'oliven' => 'f|mas|8 st|||',
		'mandeln' => 'n|fs|1 hv||nu|', 'walnuesse' => 'n|fs|1 hv||nu,hi|', 'cashewkerne' => 'n|fs|1 hv||nu,hi|', 'haselnuesse' => 'n|fs|1 hv||nu|', 'paranuesse' => 'n|fs|2 st||nu|', 'pistazien' => 'n|fs|1 hv||nu|', 'macadamia' => 'n|fs|1 hv||nu|',
		'pekannuesse' => 'n|fs|1 hv||nu|', 'erdnuesse' => 'n|fs|1 hv||er,hi|erdnuss', 'erdnussbutter' => 'n|fs|1 el||er|erdnuss', 'kokosnuss' => 'n|fs|1 po|||', 'sonnenblumenkerne' => 'n|fsm|1 hv|||', 'kuerbiskerne' => 'n|fsm|1 hv|||',
		'leinsamen' => 'n|f|1 el|||', 'chiasamen' => 'n|fs|1 el|||', 'hanfsamen' => 'n|fm|1 el|||', 'sesam' => 'n|ma|1 el||se|sesam', 'tahin' => 'n|ma|1 el||se|sesam', 'hummus' => 'z|as|2 el||se,hi|',
		// Gemüse und Salat
		'tomate' => 'g|fma|2 st||hi|', 'gurke' => 'g|mas|0.5 st|||', 'kopfsalat' => 'g|ma|100 g|||salat', 'eisbergsalat' => 'g|ma|100 g|||salat', 'romanasalat' => 'g|ma|100 g|||salat', 'rucola' => 'g|ma|50 g||hi|salat', 'spinat' => 'g|ma|100 g||hi|',
		'brokkoli' => 'g|ma|150 g|||', 'blumenkohl' => 'g|ma|150 g|||', 'karotte' => 'g|mas|2 st|||', 'paprika_rot' => 'g|mas|1 st|||paprika', 'paprika_gruen' => 'g|ma|1 st|||paprika', 'zucchini' => 'g|ma|1 st|||', 'aubergine' => 'g|ma|0.5 st||hi|',
		'lauch' => 'g|ma|1 st|||', 'champignons' => 'g|ma|150 g||hi|', 'kuerbis' => 'g|ma|150 g|||', 'rote_bete' => 'g|ma|1 st|||', 'weisskohl' => 'g|ma|150 g|||kohl', 'rotkohl' => 'g|ma|150 g|||kohl', 'chinakohl' => 'g|ma|150 g|||kohl',
		'gruenkohl' => 'g|ma|100 g|||', 'pak_choi' => 'g|ma|150 g|||', 'rosenkohl' => 'g|ma|150 g|||', 'sauerkraut' => 'g|ma|100 g||hi|', 'kimchi' => 'g|ma|50 g|i|fi,hi|', 'spargel' => 'g|ma|150 g|||', 'gruene_bohnen' => 'g|ma|150 g|||',
		'erbsen' => 'g|ma|100 g||hi|', 'mais' => 'g|ma|100 g|||', 'staudensellerie' => 'g|mas|3 st||sl|', 'fenchel' => 'g|ma|0.5 st|||', 'radieschen' => 'g|fas|6 st|||', 'kohlrabi' => 'g|mas|0.5 st|||', 'wasserspinat' => 'g|ma|150 g|||',
		'bambussprossen' => 'g|ma|100 g|||', 'sprossen' => 'g|ma|50 g|||',
		// Kräuter und Würze
		'petersilie' => 'w|ma|10 g|||', 'basilikum' => 'w|ma|5 g|||', 'koriander' => 'w|ma|5 g|||', 'zwiebel' => 'w|ma|0.5 st|||zwiebel', 'fruehlingszwiebel' => 'w|ma|2 st|||zwiebel', 'knoblauch' => 'w|ma|2 st|||', 'ingwer' => 'w|ma|5 g|||',
	);
	return $m;
}

// Was man ankreuzen kann: Allergien, Unverträglichkeiten und Gruppen, die jemand nicht isst
function mxep_meiden() {
	return array(
		'gl' => 'Gluten', 'la' => 'Laktose', 'mi' => 'Milch (alles)', 'ei' => 'Ei', 'nu' => 'Nüsse', 'er' => 'Erdnüsse', 'so' => 'Soja', 'fi' => 'Fisch', 'kr' => 'Meeresfrüchte',
		'se' => 'Sesam', 'sl' => 'Sellerie', 'hi' => 'Histamin', 'sw' => 'Schweinefleisch', 'le' => 'Leber', 'oe' => 'Pflanzenöle (außer Olivenöl)',
	);
}

// Lebensmittel-Gruppen für „Davon gern mehr“ und „Davon nur wenig“
function mxep_gruppen() {
	return array( 'fl' => 'Fleisch', 'fi' => 'Fisch und Meeresfrüchte', 'ei' => 'Eier', 'mi' => 'Milchprodukte', 'ge' => 'Gemüse', 'ob' => 'Obst', 'nu' => 'Nüsse und Samen',
		'hu' => 'Hülsenfrüchte', 'so' => 'Soja', 'gt' => 'Getreide und Reis', 'ka' => 'Kartoffeln' );
}
// Zu welcher Gruppe ein Lebensmittel gehört ($m aus mxep_merkmal). Leer = keine (Fett, Kräuter).
function mxep_gruppe( $m ) {
	if ( in_array( $m['fam'], array( 'huelse', 'bohne' ), true ) ) { return 'hu'; }
	if ( in_array( 'so', $m['al'], true ) ) { return 'so'; }
	if ( 'kartoffel' === $m['fam'] ) { return 'ka'; }
	if ( 'ei' === $m['fam'] ) { return 'ei'; }
	if ( false !== strpos( $m['her'], 'f' ) ) { return 'fl'; }
	if ( 'i' === $m['her'] && 'g' !== $m['r'] ) { return 'fi'; }
	if ( 'm' === $m['her'] && 'f' !== $m['r'] ) { return 'mi'; }
	return array( 'k' => 'gt', 'g' => 'ge', 'o' => 'ob', 'n' => 'nu' )[ $m['r'] ] ?? '';
}

/**
 * Offizielle Referenzwerte für Erwachsene: DGE/ÖGE-Referenzwerte für die Nährstoffzufuhr, 3. Auflage 2025 (Stand September 2025, 25 bis unter 65 Jahre).
 * Bei Spannen gilt das untere Ende, bei Zink die mittlere Phytatzufuhr. Omega-3 (EPA und DHA): Wert der EFSA, die DGE nennt dafür keinen eigenen.
 * Eintrag: Schlüssel => array( Männer, Frauen ). Eisen bei Frauen: 16 mg mit Menstruation, 14 mg danach (siehe mxep_dge).
 */
function mxep_dge_tabelle() {
	return array(
		'bs' => array( 30, 30 ), 'va' => array( 850, 700 ), 'b1' => array( 1.2, 1.0 ), 'b2' => array( 1.4, 1.1 ), 'b3' => array( 15, 12 ), 'b5' => array( 5, 5 ), 'b6' => array( 1.6, 1.4 ), 'fo' => array( 300, 300 ), 'bz' => array( 4, 4 ),
		'vc' => array( 110, 95 ), 'vd' => array( 20, 20 ), 've' => array( 8, 8 ), 'vk' => array( 70, 60 ), 'bi' => array( 40, 40 ), 'ca' => array( 1000, 1000 ), 'mg' => array( 350, 300 ), 'kl' => array( 4000, 4000 ), 'ph' => array( 550, 550 ),
		'fe' => array( 11, 16 ), 'zn' => array( 14, 8 ), 'cu' => array( 1.0, 1.0 ), 'mn' => array( 2.0, 2.0 ), 'se' => array( 70, 60 ), 'jo' => array( 150, 150 ), 'cr' => array( 30, 30 ), 'mo' => array( 50, 50 ), 'om' => array( 250, 250 ),
	);
}
