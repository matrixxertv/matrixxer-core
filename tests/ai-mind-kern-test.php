<?php
/**
 * Prüfung für AI Mind Kern (Stimme und Wissen für Alma). Aufruf (Kommandozeile, ohne WordPress):
 *   php tests/ai-mind-kern-test.php
 * Am Ende steht "ALLES OK" oder eine Liste der Fehler (Exit-Code 1).
 */
if ( PHP_SAPI !== 'cli' ) { exit; }
require __DIR__ . '/bootstrap.php';
require __DIR__ . '/../modules/67a-ai-mind-kern.php';

$fehler = array(); $zahl = 0;
function pruefe( $ok, $text ) { global $fehler, $zahl; $zahl++; if ( ! $ok ) { $fehler[] = $text; } }

$voll = mxam_prompt( 'alma' ); $kurz = mxam_prompt( 'alma', true );

// Inhalt und Rangfolge
pruefe( false !== strpos( $voll, 'SETH' ) && false !== strpos( $voll, 'CASTANEDA' ) && false !== strpos( $voll, 'RAMTHA' ), 'Alle drei Quellen müssen im Wissensblock stehen' );
pruefe( strpos( $voll, 'SETH (Jane Roberts)' ) < strpos( $voll, 'CASTANEDA / DON JUAN' ) && strpos( $voll, 'CASTANEDA / DON JUAN' ) < strpos( $voll, 'RAMTHA (JZ Knight' ), 'Reihenfolge der Bausteine: Aspekte, Seth, Castaneda, Ramtha' );
pruefe( false !== strpos( $voll, 'bevorzugte Quelle' ), 'Seth muss als bevorzugte Quelle benannt sein' );
pruefe( false !== strpos( $voll, 'Alma' ) && false !== strpos( $voll, 'Nicki und Jonathan' ), 'Stimme: eigene Figur im Stil von Nicki und Jonathan' );
pruefe( false === strpos( $voll, 'ich bin Nicki' ) && false === strpos( $voll, 'Ich bin Nicki' ) || false !== strpos( $voll, 'nie „ich bin Nicki“' ), 'Alma gibt sich nicht als Nicki aus' );

// Bewusst KEINE Schutz-/Warnregeln: Alma ist nur für Nicki (Admin), sie will das Wissen voll nutzen
foreach ( array( 'Schuld nie', 'Heilversprechen', 'ärztliche Abklärung', 'Substanzen', 'umstritten', 'Traumata' ) as $w ) { pruefe( false === strpos( $voll, $w ), "Entfernte Schutzregel ist wieder da: $w" ); }

// Länge (Kosten, Cache): voller Block ca. 8 bis 11 Tausend Zeichen, Kurzfassung klein
pruefe( mb_strlen( $voll ) > 4000 && mb_strlen( $voll ) < 12000, 'Voller Block hat unerwartete Länge: ' . mb_strlen( $voll ) );
pruefe( mb_strlen( $kurz ) < 2500, 'Kurzfassung zu lang: ' . mb_strlen( $kurz ) );
pruefe( false === strpos( $kurz, 'SETH (Jane' ), 'Kurzfassung enthält keinen Wissensblock' );

// Aspekte-Sicht von Nicki und Jonathan: bei Alma als erster Baustein, für alle anderen KIs als kurzer Block
pruefe( false !== strpos( $voll, 'ASPEKTE-ARBEIT' ) && strpos( $voll, 'ASPEKTE-ARBEIT' ) < strpos( $voll, 'SETH (Jane Roberts)' ) && false !== strpos( $voll, 'DAS RÜCKGRAT' ), 'Aspekte-Sicht steht vor Seth und ist als Rückgrat benannt' );
foreach ( array( 'Urangst', 'Frequenz der Matrix', 'Beobachter', 'Freiheit', 'polar', 'integrieren', 'Selbstbeobachtung' ) as $w ) {
	pruefe( false !== strpos( mxam_lehre()['aspekte'], $w ), "Aspekte-Sicht (Alma): es fehlt $w" );
	if ( 'integrieren' !== $w ) { pruefe( false !== strpos( mxam_aspekt_sicht(), $w ), "Aspekte-Sicht (kurz): es fehlt $w" ); }
}
pruefe( false !== strpos( mxam_lehre()['aspekte'], 'Auch der Ängstliche ist nur ein Aspekt' ) && false !== strpos( mxam_aspekt_sicht(), 'Auch der Ängstliche ist nur ein Aspekt' ) && false !== strpos( mxam_aspekt_sicht(), 'jede Angst beruht auf der Urangst' ), 'Der Ängstliche ist nur ein Aspekt, jede Angst beruht auf der Urangst' );
pruefe( false !== strpos( mxam_lehre()['aspekte'], 'Welchen Vorteil hat das Ego davon' ) && false !== strpos( mxam_aspekt_sicht(), 'das Ego nutzt ihn, weil er ihm einen Vorteil bringt' ) && false !== strpos( mxam_lehre()['aspekte'], 'Ziele anzuvisieren und zielstrebig umzusetzen' ), 'Vorteil fürs Ego und Entschlossenheit (Ziele umsetzen) stehen in der Aspekte-Sicht' );
foreach ( array( 'gespraech', 'deepdive', 'text', 'traum', 'wissen', 'kurz' ) as $a ) { pruefe( '' !== mxam_aspekt_sicht( $a ) && mb_strlen( mxam_aspekt_sicht( $a ) ) < 2000, "Aspekte-Sicht $a fehlt oder ist zu lang" );
foreach ( array( 'gespraech', 'deepdive', 'text', 'traum', 'wissen', 'kurz' ) as $a ) { pruefe( false !== strpos( mxam_aspekt_sicht( $a ), 'Trennung' ) && false !== strpos( mxam_aspekt_sicht( $a ), 'Gefahr' ), "Aspekte-Sicht $a: die Trennung fehlt" ); }
foreach ( array( 'Woher die Urangst kommt: aus der Trennung', 'von uns selbst und von der Welt', 'alles im Außen als Gefahr', 'Selbst der Optimist', 'muss das selbst erkennen' ) as $w ) { pruefe( false !== strpos( mxam_lehre()['aspekte'], $w ), "Aspekte-Sicht (Alma), Trennung: es fehlt $w" ); }
pruefe( false !== strpos( mxam_aspekt_sicht(), 'Die Urangst kommt aus der Trennung' ) && false !== strpos( mxam_aspekt_sicht(), 'sogar der Optimist' ) && false !== strpos( mxam_aspekt_sicht(), 'selbst erkennen, woher ihre Angst kommt' ), 'Kurzfassung für alle KIs: Trennung, Gefahr im Außen, selbst erkennen' ); }
pruefe( mb_strlen( mxam_aspekt_sicht( 'kurz' ) ) < 520 && false !== strpos( mxam_aspekt_sicht( 'gespraech' ), 'statt sie zu behaupten' ), 'Kurzfassung bleibt kurz, im Gespräch wird die Angst erfragt' );
$ki = array( 'modules/98-durchlauf.php' => 'gespraech', 'modules/43c-traumdeutung.php' => 'traum', 'modules/77-klartraum.php' => 'traum', 'modules/89-analyse.php' => 'text', 'modules/97-aspekt-analyse.php' => 'text', 'modules/97-selbsterkenntnis.php' => 'kurz', 'modules/88-beobachter.php' => 'kurz', 'modules/101-rueckblick.php' => 'kurz', 'modules/68-wissen.php' => 'wissen' );
foreach ( $ki as $f => $a ) { pruefe( false !== strpos( file_get_contents( __DIR__ . '/../' . $f ), "function_exists( 'mxam_aspekt_sicht' ) ? " ) && false !== strpos( file_get_contents( __DIR__ . '/../' . $f ), "mxam_aspekt_sicht( '$a' )" ), "$f nutzt die Aspekte-Sicht nicht ($a)" ); }

// Bausteine, Cache, unbekannter Bereich
pruefe( $voll === mxam_prompt( 'alma' ), 'Prompt muss stabil sein (Cache)' );
pruefe( array() === mxam_bausteine( 'gibtesnicht' ) && '' === mxam_wissen( 'gibtesnicht' ), 'Unbekannter Bereich liefert keinen Wissensblock' );

// Platzhalter für den Namen bleibt für mxw_claude stehen
pruefe( false !== strpos( $voll, '{{NAME}}' ), 'Platzhalter {{NAME}} muss erhalten bleiben' );

// Keine Buchpassagen: kein Satz im Wissensblock länger als 400 Zeichen (Kurzfassungen statt Abschriften)
$lang = 0; foreach ( preg_split( '/(?<=[.!?])\s+/u', $voll ) as $s ) { if ( mb_strlen( $s ) > 400 ) { $lang++; } }
pruefe( 0 === $lang, 'Sätze über 400 Zeichen deuten auf kopierten Text hin: ' . $lang );

// Einhängen: jede Alma-Stelle ruft das Kernmodul mit function_exists auf (bricht nichts, wenn das Modul aus ist)
$stellen = array( 'modules/71-transformation.php' => "mxam_prompt( 'alma' )", 'modules/72-transformation-weg.php' => "mxam_prompt( 'alma', true )", 'modules/92-entwicklung.php' => "mxam_prompt( 'alma', true )", 'modules/81-wandel-tage.php' => "mxam_prompt( 'alma', true )", 'modules/101-rueckblick.php' => "mxam_prompt( 'alma', true )" );
foreach ( $stellen as $f => $call ) {
	$src = file_get_contents( __DIR__ . '/../' . $f );
	pruefe( false !== strpos( $src, $call ) && false !== strpos( $src, "function_exists( 'mxam_prompt' )" ), "$f hängt AI Mind Kern nicht richtig ein" );
}

// Modul ist in modules.php eingetragen und die Version stimmt an beiden Stellen
$mods = file_get_contents( __DIR__ . '/../modules.php' );
pruefe( false !== strpos( $mods, "'slug'=>'ai-mind-kern'" ) && false !== strpos( $mods, 'modules/67a-ai-mind-kern.php' ), 'Modul fehlt in modules.php' );
$kopf = file_get_contents( __DIR__ . '/../matrixxer-core.php' );
preg_match( '/Version:\s*(\d+\.\d+\.\d+)/', $kopf, $a ); preg_match( "/MXC_VERSION', '(\d+\.\d+\.\d+)'/", $kopf, $b );
pruefe( ! empty( $a[1] ) && ! empty( $b[1] ) && $a[1] === $b[1], 'Versionsnummern im Kopf und in MXC_VERSION müssen gleich sein' );

echo $fehler ? "FEHLER (" . count( $fehler ) . " von $zahl):\n- " . implode( "\n- ", $fehler ) . "\n" : "ALLES OK (AI Mind Kern, $zahl Prüfungen)\n";
exit( $fehler ? 1 : 0 );
