<?php
/**
 * Test für Medialität (modules/117-medialitaet.php, data/medialitaet.php), läuft ohne WordPress:
 *   php tests/medialitaet-test.php
 */
if ( PHP_SAPI !== 'cli' ) { exit; }
@unlink( sys_get_temp_dir() . '/mxme-test-meta.json' );
require __DIR__ . '/medialitaet-seite.php';
$n = 0; $fehler = 0; function p( $b, $t ) { global $n, $fehler; $n++; if ( ! $b ) { echo "FEHLER: $t\n"; $fehler++; } }
function ruf( $post ) { $_POST = $post + array( 'n' => 'n' ); try { $GLOBALS['MXT_H']['wp_ajax_mxme'](); } catch ( MxtStop $e ) { return $e->payload; } return null; }
function tag( $d ) { $GLOBALS['MXT_D']['_jetzt'] = strtotime( $d . ' 10:00:00 UTC' ); }

// Inhalte: zehn Lernbereiche, fünf Karten mit je zwei Bereichen, über 100 Übungen
$d = mxme_daten(); $B = $d['bereiche']; $ue = 0; $je = array();
p( 10 === count( $B ) && 5 === count( $d['karten'] ), 'zehn Lernbereiche und fünf Karten' );
foreach ( $B as $k => $x ) {
	$je[ $x['k'] ] = ( $je[ $x['k'] ] ?? 0 ) + 1; $ue += count( $x['ue'] );
	p( isset( $d['karten'][ $x['k'] ] ) && '' !== $x['n'] && '' !== $x['i'] && mb_strlen( $x['w'] ) > 80, "Bereich $k: Karte, Name, Symbol und Wissen" );
	p( count( $x['ue'] ) >= 10, "Bereich $k: mindestens zehn Übungen" );
	$titel = array();
	foreach ( $x['ue'] as $i => $u ) {
		p( is_string( $u[0] ) && '' !== $u[0] && mb_strlen( $u[1] ) > 60 && (int) $u[2] >= 1 && (int) $u[2] <= 15, "Übung $k/$i: Titel, Anleitung und Minuten" ); $titel[ $u[0] ] = 1;
		foreach ( array( 'ärztlich', 'Arzt', 'Ärztin', 'Therap', 'garantiert', 'DMT' ) as $w ) { p( false === mb_stripos( $u[1] . ' ' . $x['w'], $w ), "Übung $k/$i: ohne „{$w}“" ); }
		if ( isset( $u[3] ) ) {
			$m = $u[3]['m']; p( in_array( $m, array( 'rate', 'will', 'send', 'ziel', 'morgen', 'woche' ), true ), "Übung $k/$i: bekanntes Werkzeug" );
			if ( in_array( $m, array( 'rate', 'will', 'send' ), true ) ) { p( count( $u[3]['o'] ) >= 2 && (int) $u[3]['n'] >= 10 && mxme_chance( $u ) > 0 && mxme_chance( $u ) <= 0.5, "Übung $k/$i: Möglichkeiten, Runden und Zufallswert" ); }
		} else { p( 0 === mxme_chance( $u ) || 0.0 === (float) mxme_chance( $u ), "Übung $k/$i: ohne Werkzeug kein Zufallswert" ); }
	}
	p( count( $titel ) === count( $x['ue'] ), "Bereich $k: kein Titel doppelt" );
}
p( 101 === $ue, 'zusammen 101 Übungen (zehn je Bereich, im Dritten Auge elf)' );
p( array( 'fund' => 2, 'sehen' => 2, 'fuehlen' => 2, 'verb' => 2, 'geist' => 2 ) === $je, 'jede Karte hat genau zwei Lernbereiche' );
p( 'Doppelbild' === $B['auge']['ue'][10][0], 'Doppelbild ist die elfte Übung im Dritten Auge' );
p( count( $d['ziele'] ) >= 24, 'genug Zielbilder' );
p( count( mxme_szenen() ) === 5 && array_keys( mxme_szenen() ) === array_keys( $d['karten'] ), 'jede Karte hat ihr Bild' );

// Speichern
tag( '2026-11-20' );
p( false === mxme_heute_ok( 1 ), 'leeres Konto: heute noch nichts geübt' );
$r = ruf( array( 'op' => 'save', 'b' => 'auge', 'u' => 0 ) ); p( false === $r['success'], 'leerer Eintrag wird abgelehnt' );
$r = ruf( array( 'op' => 'save', 'b' => 'gibtsnicht', 'u' => 0, 'r' => 'j' ) ); p( false === $r['success'], 'unbekannte Übung wird abgelehnt' );
$r = ruf( array( 'op' => 'save', 'b' => 'auge', 'u' => 0, 'r' => 'j', 't' => '<b>Kribbeln</b>' ) ); p( true === $r['success'] && 1 === $r['data']['neu'] && 'Kribbeln' === $r['data']['li'][0]['t'], 'Eintrag gespeichert, Notiz ohne HTML' );
p( true === mxme_heute_ok( 1 ) && 1 === $r['data']['st']['heute'] && 1 === $r['data']['st']['b']['auge']['j'], 'heute geübt, ein Ja im Dritten Auge' );
$r = ruf( array( 'op' => 'save', 'b' => 'sehen', 'u' => 5, 'x' => 12, 'nn' => 20 ) ); $r = ruf( array( 'op' => 'save', 'b' => 'sehen', 'u' => 5, 'x' => 99, 'nn' => 20 ) );
p( array( 32, 40, 20.0 ) == $r['data']['st']['w']['sehen:5'], 'Rot oder Schwarz: Treffer höchstens so viele wie Runden, Zufall wäre die Hälfte' );
$r = ruf( array( 'op' => 'save', 'b' => 'sehen', 'u' => 5, 'r' => 'j' ) ); p( false === $r['success'], 'Zähler-Übung ohne Runde wird abgelehnt' );
$r = ruf( array( 'op' => 'save', 'b' => 'kinese', 'u' => 8, 'x' => 7, 'nn' => 30 ) ); p( array( 7, 30, 5.0 ) == $r['data']['st']['w']['kinese:8'], 'Würfel: Zufall wäre ein Sechstel' );
$r = ruf( array( 'op' => 'save', 'b' => 'auge', 'u' => 0, 'x' => 5, 'nn' => 10, 'r' => 't' ) ); p( ! isset( $r['data']['li'][0]['n'] ) && 't' === $r['data']['li'][0]['r'], 'Übung ohne Werkzeug nimmt keine Trefferzahl an' );
// Ändern und Löschen
$r = ruf( array( 'op' => 'edit', 'id' => 1, 't' => 'Neu', 'r' => 'n' ) ); $e = null; foreach ( $r['data']['li'] as $x ) { if ( 1 === $x['id'] ) { $e = $x; } } p( 'Neu' === $e['t'] && 'n' === $e['r'], 'Eintrag geändert' );
$r = ruf( array( 'op' => 'del', 'id' => 1 ) ); p( 4 === count( $r['data']['li'] ) && 4 === $r['data']['st']['n'], 'Eintrag gelöscht' );
$r = ruf( array( 'op' => 'del', 'id' => 999 ) ); p( false === $r['success'], 'unbekannter Eintrag' );
// Zielbild: das Bild kommt erst nach dem Eindruck
$r = ruf( array( 'op' => 'zielneu', 'b' => 'fern', 'u' => 4 ) ); p( false === $r['success'], 'Zielbild ohne Eindruck wird abgelehnt' );
$r = ruf( array( 'op' => 'save', 'b' => 'fern', 'u' => 4, 'r' => 'j' ) ); p( false === $r['success'], 'Zielbild lässt sich nicht ohne Aufdecken speichern' );
$r = ruf( array( 'op' => 'zielneu', 'b' => 'fern', 'u' => 4, 't' => 'hoch und spitz' ) ); p( true === $r['success'] && is_array( $r['data']['of']['z']['bild'] ) && 2 === count( $r['data']['of']['z']['bild'] ), 'Zielbild: nach dem Eindruck wird das Bild gezeigt' );
$r = ruf( array( 'op' => 'save', 'b' => 'fern', 'u' => 4, 'r' => 't', 't' => 'nachträglich geändert' ) ); p( true === $r['success'] && 'hoch und spitz' === $r['data']['li'][0]['t'] && '' !== $r['data']['li'][0]['z'] && null === $r['data']['of']['z'], 'Zielbild gespeichert: der Eindruck von vorher bleibt, das Bild steht dabei' );
// Ziel von morgen
$r = ruf( array( 'op' => 'zielneu', 'b' => 'fern', 'u' => 9, 't' => 'rund' ) ); p( null === $r['data']['of']['z']['bild'] && 0 === $r['data']['of']['z']['darf'], 'Ziel von morgen: heute kein Bild' );
$r = ruf( array( 'op' => 'zielauf' ) ); p( false === $r['success'], 'Ziel von morgen lässt sich heute nicht aufdecken' );
tag( '2026-11-21' ); $r = ruf( array( 'op' => 'zielauf' ) ); p( true === $r['success'] && is_array( $r['data']['of']['z']['bild'] ), 'Ziel von morgen: am nächsten Tag aufgedeckt' );
$r = ruf( array( 'op' => 'save', 'b' => 'fern', 'u' => 9, 'r' => 'n' ) ); p( true === $r['success'] && 'rund' === $r['data']['li'][0]['t'], 'Ziel von morgen gespeichert' );
// Bild der Woche: für alle gleich, erst am Sonntag
p( '2026-W47' === mxme_woche_key() && mxme_woche_ziel( '2026-W47' ) === mxme_woche_ziel( '2026-W47' ) && 2 === count( mxme_woche_ziel( '2026-W47' ) ), 'Bild der Woche ist für die Woche fest' );
$r = ruf( array( 'op' => 'wocheauf' ) ); p( false === $r['success'], 'Bild der Woche ohne Eindruck' );
$r = ruf( array( 'op' => 'wochet', 't' => 'Wasser' ) ); p( true === $r['success'] && 0 === $r['data']['of']['w']['darf'] && null === $r['data']['of']['w']['bild'], 'Bild der Woche: am Samstag verdeckt' );
$r = ruf( array( 'op' => 'wocheauf' ) ); p( false === $r['success'], 'Bild der Woche lässt sich am Samstag nicht aufdecken' );
tag( '2026-11-22' ); $r = ruf( array( 'op' => 'wocheauf' ) ); p( true === $r['success'] && mxme_woche_ziel( '2026-W47' ) === $r['data']['of']['w']['bild'], 'Bild der Woche: am Sonntag aufgedeckt' );
$r = ruf( array( 'op' => 'wochet', 't' => 'doch Feuer' ) ); p( false === $r['success'], 'nach dem Aufdecken lässt sich der Eindruck nicht mehr ändern' );
$r = ruf( array( 'op' => 'save', 'b' => 'tele', 'u' => 9, 'r' => 'j' ) ); p( true === $r['success'] && 'Wasser' === $r['data']['li'][0]['t'] && null === $r['data']['of']['w'], 'Bild der Woche gespeichert' );
tag( '2026-11-23' ); ruf( array( 'op' => 'wochet', 't' => 'neu' ) ); tag( '2026-12-02' ); $o = mxme_offen( 1 ); p( '2026-W48' === $o['w']['w'] && 1 === $o['w']['darf'], 'verpasste Woche lässt sich später aufdecken' );
// Rotes NEU am Planeten: bis zum ersten Öffnen
tag( '2026-11-20' ); p( true === mxme_neu( 1 ), 'NEU am Planeten in den ersten zwei Wochen' ); tag( '2026-12-04' ); p( true === mxme_neu( 1 ), 'NEU bis einschließlich 4. Dezember' ); tag( '2026-12-05' ); p( false === mxme_neu( 1 ), 'ab 5. Dezember kein NEU mehr' ); tag( '2026-11-23' );
// Seite
$h = mxme_html(); p( false !== strpos( $h, 'id="mxme"' ) && false !== strpos( $h, 'mxme-seite' ) && false === strpos( $h, 'Arzt' ), 'Seite wird ausgegeben' );
$c = json_decode( html_entity_decode( preg_match( '/data-c="([^"]*)"/', $h, $m ) ? $m[1] : '', ENT_QUOTES ), true ); p( 10 === count( $c['be'] ) && 5 === count( $c['ka'] ) && 11 === count( $c['be'][0]['ue'] ), 'Seite bekommt alle Bereiche und Übungen' );
p( false === strpos( wp_json_encode( $c['of'] ), 'Vulkan' ) || null !== $c['of']['w']['bild'], 'offenes Bild der Woche steht nicht verdeckt im Seitentext' );
preg_match_all( '/^function\s+(\w+)\s*\(/m', (string) file_get_contents( __DIR__ . '/../modules/117-medialitaet.php' ), $fm ); foreach ( $fm[1] as $fn ) { p( 0 === strpos( $fn, 'mxme_' ), "Funktion in Spalte 0 heißt mxme_: $fn" ); }
p( true === mxme_neu( 1 ), 'NEU bleibt auch nach dem Öffnen' );
// Kein HTML im Klartext im Skript: Filter auf dem Seiteninhalt (Überschriften-Anker) dürfen nichts verändern können
preg_match( '/<script>(.*)<\/script>/s', $h, $sk ); p( isset( $sk[1] ) && strlen( $sk[1] ) > 5000 && ! preg_match( '/<[A-Za-z\/!]/', $sk[1] ) && false === strpos( str_replace( '&&', '', $sk[1] ), '&' ), 'im Skript steht kein HTML-Tag und keine Entität im Klartext' );
$anker = preg_replace_callback( '/<h([2-4])(\s[^>]*)?>(.*?)<\/h\1>/is', function ( $x ) { return '<h' . $x[1] . ' id="x">' . $x[3] . '</h' . $x[1] . '>'; }, $h ); p( $anker === $h, 'Überschriften-Anker finden in der Ausgabe nichts zum Verändern' );
foreach ( mxme_klicks() as $k ) { p( false !== strpos( $h, '.' . $k ), "Hover-Schutz kennt $k" ); }
@unlink( sys_get_temp_dir() . '/mxme-test-meta.json' );
echo $fehler ? "FEHLER: $fehler von $n\n" : "ALLES OK (Medialität, $n Prüfungen)\n"; exit( $fehler ? 1 : 0 );
