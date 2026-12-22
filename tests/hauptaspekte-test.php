<?php
/**
 * Prüfung der 12 Hauptaspekte (ohne WordPress). Aufruf: php tests/hauptaspekte-test.php
 * Geprüft: Liste, Umrechnung der alten Namen, einmalige Umstellung der gespeicherten Daten (mit Sicherung), Beobachter-Liste, Vorschläge im Deep Dive.
 */
if ( PHP_SAPI !== 'cli' ) { exit; }
require __DIR__ . '/bootstrap.php';
foreach ( array( '142-hauptaspekte', '88-beobachter', '106-beobachter-neu' ) as $m ) { require dirname( __DIR__ ) . '/modules/' . $m . '.php'; }
$fehler = array(); $zahl = 0; function pruefe( $ok, $t ) { global $fehler, $zahl; $zahl++; if ( ! $ok ) { $fehler[] = $t; } }

pruefe( 12 === count( mxha_namen() ) && mxha_namen() === mxbo_aspekte(), 'Beobachter kennt genau die 12 Hauptaspekte' );
foreach ( mxha_liste() as $a ) { pruefe( '' !== trim( $a['an'] ) && '' !== trim( $a['wi'] ) && '' !== trim( $a['ke'] ) && '' !== trim( $a['nu'] ), 'Felder vollständig: ' . $a['name'] ); }
$v = mxbn_vorschlaege(); pruefe( 12 === count( $v ) && isset( $v['Ängstlicher Aspekt'] ) && ! isset( $v['Der Wütende'] ), 'Vorschläge je Hauptaspekt' );
foreach ( $v as $n => $x ) { pruefe( '' !== $x['angst'] && '' !== $x['will'] && '' !== $x['pol'] && '' !== $x['poldient'], 'Vorschlag vollständig: ' . $n ); }
pruefe( 'Wille, Durchsetzungskraft, klare Grenze' === $v['Wütender Aspekt']['pol'], 'Gegenpol = Stärke ohne die Gewissheit' );

// Integrierte Seite (seit 1.970.0): Namen wie im PDF, gewählt werden kann Aspekt oder integrierte Seite, gezählt wird beim Aspekt
pruefe( 12 === count( mxha_int_map() ) && 'Ängstlicher Aspekt' === mxha_int_map()['Der Wächter'] && 'Kritischer / Urteils-Aspekt' === mxha_int_map()['Der Klarsichtige'], 'Zwölf integrierte Seiten mit Namen' );
foreach ( mxha_liste() as $a ) { pruefe( '' !== trim( $a['in'] ?? '' ) && '' !== trim( $a['is'] ?? '' ), 'Integrierte Seite vollständig: ' . $a['name'] ); }
pruefe( 'Wütender Aspekt' === mxha_int_zu( 'der entschlossene (integriert)' ) && '' === mxha_int_zu( 'Wütender Aspekt' ), 'Integrierte Seite wird erkannt, auch klein und mit Zusatz' );
pruefe( 'Ängstlicher Aspekt' === mxha_norm( 'Der Wächter' ) && 'Ängstlicher Aspekt' === mxbo_ober( 'Der Wächter', array() ), 'Integrierte Seite zählt beim Aspekt' );
pruefe( 'Der Wächter' === mxbo_wahl( 'der wächter' ) && 'Wütender Aspekt' === mxbo_wahl( 'Wütender Aspekt' ) && '' === mxbo_wahl( 'Mein Faultier' ), 'Gültige Wahl: Aspekt oder integrierte Seite' );
$wl = mxha_wahl_liste(); pruefe( 24 === count( $wl ) && 'Ängstlicher Aspekt' === $wl[0]['w'] && 'Der Wächter' === $wl[1]['w'] && 1 === $wl[1]['i'] && '' !== $wl[1]['e'], 'Auswahl: je Aspekt direkt danach seine integrierte Seite, mit Erklärung' );
pruefe( false !== strpos( mxha_modell_text(), 'Der Wächter' ) && false !== strpos( mxha_modell_text(), 'es bleibt derselbe Aspekt' ), 'Alle KIs kennen die integrierten Seiten' );
$ef = mxha_einfuehrung(); pruefe( 'Zwei Seiten einer Münze' === $ef['titel'] && 4 === count( $ef['bl'] ) && false !== strpos( $ef['bl'][1][1], '<b>Der Name ist nur eine Hilfe zum Rufen. Es bleibt derselbe Aspekt.</b>' ), 'Einführung wie im PDF' );
$o = mxbo_mit_int( array( 'Wütender Aspekt', 'Arbeit' ) ); pruefe( array( 'Wütender Aspekt', 'Der Entschlossene', 'Arbeit' ) === array_keys( $o ), 'Alte Auswahlfelder bekommen die integrierte Seite dazu' );

// Umstellung gespeicherter Daten
$u = 7;
$GLOBALS['MXT_META'][ $u ] = array(
	'mxbo_e' => array( array( 'id' => 'a', 'ts' => 1, 'k' => 'a', 'w' => 'Der Müde', 'o' => 'Der Müde', 't' => 'Der Müde war müde' ), array( 'id' => 'b', 'ts' => 2, 'k' => 'a', 'w' => 'Mein Faultier', 'o' => 'Der Müde' ) ),
	'mxoa_map' => array( 'Mein Faultier' => 'Der Müde', 'Chefin' => 'Die Chef-Rolle' ),
	'mxbn_p' => array( 'Der Optimist' => array( 'angst' => 'x', 'n' => 2 ), 'Der Clown' => array( 'will' => 'y', 'n' => 3 ), 'Der Wütende' => array( 'angst' => 'z' ) ),
	'mxqe_x' => 5, 'sonstiges' => 'Der Müde', 'mxdd_z' => 'Das Kind',
);
$n = mxha_migrieren( $u ); $m = $GLOBALS['MXT_META'][ $u ];
pruefe( $n >= 8 && mxha_migriert( $u ), 'Umstellung läuft, Zähler ' . $n );
pruefe( 'Fauler / Vermeidender Aspekt' === $m['mxbo_e'][0]['w'] && 'Fauler / Vermeidender Aspekt' === $m['mxbo_e'][0]['o'] && 'Der Müde war müde' === $m['mxbo_e'][0]['t'], 'Eintrag: Name ersetzt, Freitext bleibt' );
pruefe( 'Mein Faultier' === $m['mxbo_e'][1]['w'] && 'Fauler / Vermeidender Aspekt' === $m['mxbo_e'][1]['o'], 'Eigener Name bleibt, sein Hauptaspekt wird umgestellt' );
pruefe( 'Fauler / Vermeidender Aspekt' === $m['mxoa_map']['Mein Faultier'] && 'Eitler / Selbstwert-Aspekt' === $m['mxoa_map']['Chefin'], 'Zuordnung eigener Namen' );
pruefe( isset( $m['mxbn_p']['Spielerischer / Leichter Aspekt'] ) && 5 === $m['mxbn_p']['Spielerischer / Leichter Aspekt']['n'] && 'x' === $m['mxbn_p']['Spielerischer / Leichter Aspekt']['angst'] && 'y' === $m['mxbn_p']['Spielerischer / Leichter Aspekt']['will'] && isset( $m['mxbn_p']['Wütender Aspekt'] ) && ! isset( $m['mxbn_p']['Der Wütende'] ), 'Zwei alte Aspekte im selben Hauptaspekt werden zusammengeführt' );
pruefe( 'Der Müde' === $m['sonstiges'] && 'Selbstmitleidiger Aspekt' === $m['mxdd_z'], 'nur Daten der App (mx…), nicht fremde Felder' );
pruefe( 'Der Müde' === $m['mxha_sicherung']['werte']['mxbo_e'][0]['w'], 'alte Werte bleiben gesichert' );
pruefe( 0 === mxha_migrieren( $u ), 'läuft nur einmal' );
mxbo_alle( 8 ); pruefe( mxha_migriert( 8 ), 'mxbo_alle stellt um' );
echo $fehler ? "FEHLER:\n- " . implode( "\n- ", $fehler ) . "\n" : "ALLES OK ($zahl Prüfungen, Hauptaspekte)\n"; exit( $fehler ? 1 : 0 );
