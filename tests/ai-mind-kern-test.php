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
pruefe( strpos( $voll, 'SETH (Jane Roberts)' ) < strpos( $voll, 'CASTANEDA / DON JUAN' ) && strpos( $voll, 'CASTANEDA / DON JUAN' ) < strpos( $voll, 'RAMTHA (JZ Knight' ), 'Reihenfolge der Bausteine: Seth, Castaneda, Ramtha' );
pruefe( false !== strpos( $voll, 'bevorzugte Quelle' ), 'Seth muss als bevorzugte Quelle benannt sein' );
pruefe( false !== strpos( $voll, 'Alma' ) && false !== strpos( $voll, 'Nicki und Jonathan' ), 'Stimme: eigene Figur im Stil von Nicki und Jonathan' );
pruefe( false === strpos( $voll, 'ich bin Nicki' ) && false === strpos( $voll, 'Ich bin Nicki' ) || false !== strpos( $voll, 'nie „ich bin Nicki“' ), 'Alma gibt sich nicht als Nicki aus' );

// Bewusst KEINE Schutz-/Warnregeln: Alma ist nur für Nicki (Admin), sie will das Wissen voll nutzen
foreach ( array( 'Schuld nie', 'Heilversprechen', 'ärztliche Abklärung', 'Substanzen', 'umstritten', 'Traumata' ) as $w ) { pruefe( false === strpos( $voll, $w ), "Entfernte Schutzregel ist wieder da: $w" ); }

// Länge (Kosten, Cache): voller Block ca. 8 bis 11 Tausend Zeichen, Kurzfassung klein
pruefe( mb_strlen( $voll ) > 4000 && mb_strlen( $voll ) < 12000, 'Voller Block hat unerwartete Länge: ' . mb_strlen( $voll ) );
pruefe( mb_strlen( $kurz ) < 2500, 'Kurzfassung zu lang: ' . mb_strlen( $kurz ) );
pruefe( false === strpos( $kurz, 'SETH (Jane' ), 'Kurzfassung enthält keinen Wissensblock' );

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
