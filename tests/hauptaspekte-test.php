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
