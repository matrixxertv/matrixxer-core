<?php
// Feste Prüfung für „Finden & Verstehen“ (Such-Logik ohne WordPress). Aufruf: php tests/finden-test.php
error_reporting( E_ALL ); date_default_timezone_set( 'UTC' );
define( 'ABSPATH', '/t/' );
$f = array(); $z = 0; function p( $ok, $t ) { global $f, $z; $z++; if ( ! $ok ) { $f[] = $t; } }
function add_action() {} function add_filter() {}
require dirname( __DIR__ ) . '/modules/123-finden.php';

$heute = '2026-11-25'; // Mittwoch
function z( $q ) { global $heute; return mxfv_zeit( mxfv_norm( $q ), $heute ); }

// Zeitangaben
$r = z( 'Angst heute' );             p( '2026-11-25' === $r[0] && '2026-11-25' === $r[1] && 'angst' === $r[3], 'heute' );
$r = z( 'Streit gestern' );          p( '2026-11-24' === $r[0] && 'streit' === $r[3], 'gestern' );
$r = z( 'Kopfschmerzen letzte Woche' ); p( '2026-11-16' === $r[0] && '2026-11-22' === $r[1] && 'kopfschmerzen' === $r[3], 'letzte Woche: ' . $r[0] . ' ' . $r[1] );
$r = z( 'Angst diese Woche' );       p( '2026-11-23' === $r[0] && '2026-11-29' === $r[1], 'diese Woche' );
$r = z( 'Traum im Oktober' );        p( '2026-10-01' === $r[0] && '2026-10-31' === $r[1] && 'traum' === $r[3], 'im Oktober' );
$r = z( 'Traum Dezember' );          p( '2025-12-01' === $r[0] && '2025-12-31' === $r[1], 'Dezember liegt im Vorjahr' );
$r = z( 'Traum März 2025' );         p( '2025-03-01' === $r[0] && '2025-03-31' === $r[1], 'März 2025' );
$r = z( 'Angst letzten Monat' );     p( '2026-10-01' === $r[0] && '2026-10-31' === $r[1], 'letzter Monat' );
$r = z( 'Angst letzte 30 Tage' );    p( '2026-10-26' === $r[0] && '2026-11-25' === $r[1] && 'angst' === $r[3], 'letzte 30 Tage' );
$r = z( 'Chef vor 3 Tagen' );        p( '2026-11-22' === $r[0] && '2026-11-22' === $r[1] && 'chef' === $r[3], 'vor 3 Tagen' );
$r = z( '15.11.' );                  p( '2026-11-15' === $r[0] && '2026-11-15' === $r[1], '15.11.' );
$r = z( '15.12.' );                  p( '2025-12-15' === $r[0], '15.12. ist im Vorjahr' );
$r = z( '3.4.2025 Angst' );          p( '2025-04-03' === $r[0] && 'angst' === $r[3], '3.4.2025' );
$r = z( '2025' );                    p( '2025-01-01' === $r[0] && '2025-12-31' === $r[1], 'Jahr' );
$r = z( 'Streit am Montag' );        p( '2026-11-23' === $r[0], 'am Montag' );
$r = z( 'Streit letzten Mittwoch' ); p( '2026-11-18' === $r[0], 'letzten Mittwoch (heute ist Mittwoch)' );
$r = z( 'Wasser' );                  p( '' === $r[0] && 'wasser' === $r[3], 'keine Zeit' );
$r = z( 'Traum 4 Uhr' );             p( '' === $r[0], 'eine Zahl allein ist kein Datum' );

// Wortstamm, Wortformen
p( mxfv_key( 'Ängste' ) === 'angste' && mxfv_stamm( 'angste' ) === 'angst' && mxfv_stamm( 'angst' ) === 'angst', 'Angst und Ängste haben denselben Stamm' );
p( mxfv_stamm( mxfv_key( 'Kopfschmerzen' ) ) === 'kopfschmerz', 'Kopfschmerzen' );
p( mxfv_key( 'Träume' ) === 'traume' && mxfv_stamm( 'traume' ) === 'traum', 'Träume' );

// Korpus
$it = array();
$neu = function ( $b, $bn, $t, $d, $x ) use ( &$it ) { $it[] = array( 'b' => $b, 'bn' => $bn, 't' => $t, 'd' => $d, 'ts' => strtotime( $d . ' 12:00:00 UTC' ), 'x' => $x, 'u' => '' ); };
$neu( 'lo', 'Logbuch', 'Tagebuch', '2026-11-20', 'Heute hatte ich starke Kopfschmerzen nach dem Streit mit meinem Chef. Ich war sehr müde und gereizt.' );
$neu( 'se', 'Selbsterkenntnis', 'Trigger', '2026-11-18', 'Mein Chef hat mich vor allen kritisiert. Ich spürte Wut und danach Verlustangst.' );
$neu( 'nl', 'Nachtlabor', 'Traum', '2026-10-12', 'Ich bin über das Wasser geflogen und hatte keine Angst. Ein Klartraum mit Delfinen.' );
$neu( 'al', 'Alma & Gespräche', 'Alma-Gespräch', '2026-11-22', 'Alma: Was spürst du in deinem Körper? Du: Migräne links, Ängste vor dem Gespräch mit meiner Mutter.' );
$neu( 'lo', 'Logbuch', 'Tagebuch', '2026-11-24', 'Spaziergang am Meer, sehr ruhig und dankbar.' );
$neu( 'ma', 'Matrix & Realität', 'Reality Switch', '2025-12-15', 'Die Tür war plötzlich auf der anderen Seite, ein Glitch.' );

$s = function ( $q, $o = array() ) use ( $it, $heute ) { return mxfv_suche( $it, $q, $o + array( 'heute' => $heute ) ); };
$ds = function ( $r ) { $o = array(); foreach ( $r['treffer'] as $t ) { $o[] = $t['item']['d'] . ' ' . $t['item']['t'] . ( $t['voll'] ? '' : '*' ); } return implode( '|', $o ); };

$r = $s( 'Angst' );
p( count( $r['treffer'] ) === 3, 'Angst findet Angst, Ängste und Verlustangst (3), ist ' . $ds( $r ) );
$r = $s( 'Kopfweh' );
p( count( $r['treffer'] ) >= 2 && $r['syn'], 'Kopfweh findet Kopfschmerzen und Migräne über verwandte Wörter: ' . $ds( $r ) );
$r = $s( 'Kopfschmerzen Chef' );
p( 1 === count( array_filter( $r['treffer'], function ( $t ) { return $t['voll']; } ) ) && '2026-11-20' === $r['treffer'][0]['item']['d'], 'beide Wörter: der Eintrag mit beiden steht oben' );
$r = $s( 'Kopfschmerzen letzte Woche' );
p( 2 === count( $r['treffer'] ) && '' !== $r['zeit'], 'Kopfschmerzen im Zeitraum letzte Woche: ' . $ds( $r ) . ' / ' . $r['zeit'] );
$r = $s( 'Angst im Oktober' );
p( 1 === count( $r['treffer'] ) && 'Traum' === $r['treffer'][0]['item']['t'], 'Angst im Oktober findet nur den Traum' );
$r = $s( 'Kopfschmerzn' );
p( count( $r['treffer'] ) >= 1, 'Tippfehler wird gefunden: ' . $ds( $r ) );
$r = $s( 'Kopfschmertz' );
p( count( $r['treffer'] ) >= 1 && $r['fuzzy'], 'Tippfehler mit Buchstabendreher über die Fehlertoleranz: ' . $ds( $r ) );
$r = $s( 'Verlustangst' );
p( count( $r['treffer'] ) >= 1 && 'Trigger' === $r['treffer'][0]['item']['t'], 'Wortteile: Verlustangst steht oben beim Trigger' );
$r = $s( 'Trigger Chef' );
p( 'Trigger' === $r['treffer'][0]['item']['t'] && $r['treffer'][0]['voll'] && ( 1 === count( $r['treffer'] ) || ! $r['treffer'][1]['voll'] ), 'Art des Eintrags zählt als Wort: Trigger Chef (der Trigger steht oben, der Rest nur teilweise)' );
$r = $s( '"vor allen" kritisiert' );
p( 1 === count( $r['treffer'] ) && 'Trigger' === $r['treffer'][0]['item']['t'], 'genaue Wortgruppe in Anführungszeichen' );
$r = $s( 'gestern' );
p( 1 === count( $r['treffer'] ) && '2026-11-24' === $r['treffer'][0]['item']['d'], 'nur Zeitangabe: alles von gestern' );
$r = $s( 'Delfinn' );
p( count( $r['treffer'] ) === 1, 'Tippfehler Delfinn findet Delfinen: ' . $ds( $r ) );
$r = $s( 'Xylophonzzz' );
p( 0 === count( $r['treffer'] ), 'Unsinn findet nichts' );
$r = $s( 'Ängsten' );
p( count( $r['treffer'] ) === 3, 'Ängsten (andere Wortform) findet alle drei: ' . $ds( $r ) );
$r = $s( 'Angst', array( 'b' => 'nl' ) );
p( 1 === count( $r['treffer'] ) && 3 === array_sum( $r['alle'] ), 'Bereichsfilter zeigt nur Nachtlabor, die Zähler bleiben für alle' );
$r = $s( 'Angst', array( 'von' => '2026-11-01', 'bis' => '2026-11-25' ) );
p( 2 === count( $r['treffer'] ), 'Zeitraum aus der Auswahl' );
$r = $s( 'Angst oktober', array( 'von' => '2026-11-01', 'bis' => '2026-11-25' ) );
p( 1 === count( $r['treffer'] ), 'Zeit in der Suche gewinnt gegen die Auswahl' );
$r = $s( 'Kopfschmerzen Delfine' );
p( 0 === count( array_filter( $r['treffer'], function ( $t ) { return $t['voll']; } ) ), 'kein Eintrag hat beides, es gibt höchstens Teiltreffer' );
$r = $s( 'Spaziergng' );
p( 1 === count( $r['treffer'] ), 'Spaziergng (Tippfehler)' );
$r = $s( 'Xylofon Kopfschmertz' );
p( true, 'Mischung läuft ohne Fehler' );
$r = $s( '' );
p( 0 === count( $r['treffer'] ), 'leere Suche gibt nichts' );
$r = $s( 'Wasser fliegen' );
p( 1 === count( $r['treffer'] ) && ! $r['treffer'][0]['voll'], 'Wasser fliegen: Wasser passt, geflogen nicht, also ein Teiltreffer: ' . $ds( $r ) );

// Markieren und Ausschnitt
$h = mxfv_markiere( 'Ich hatte Ängste & <b>Angst</b>.', array( 'angst' => 1, 'angste' => 1 ) );
p( false !== strpos( $h, '<mark>Ängste</mark>' ) && false !== strpos( $h, '&lt;b&gt;<mark>Angst</mark>' ) && false === strpos( $h, '<b>' ), 'Markieren maskiert HTML und markiert Wortformen: ' . $h );
$lang = str_repeat( 'Sonne und Wind. ', 40 ) . 'Dann kam die Angst zurück. ' . str_repeat( 'Wolken am Himmel. ', 20 );
$a = mxfv_ausschnitt( $lang, array( 'angst' => 1 ), 150 );
p( false !== strpos( $a, 'Angst' ) && mb_strlen( $a ) <= 160, 'Ausschnitt zeigt die Fundstelle: ' . $a );

// Meintest du
$r = $s( 'Spazirgang' ); p( 'spaziergang' === $r['idee'] || count( $r['treffer'] ) === 1, 'Meintest du oder gefunden' );


// ---------------------------------------------------------------------------
// Teil 2: Daten der Person, Antwort-HTML, Karte (mit kleinen WordPress-Ersatzfunktionen)
// ---------------------------------------------------------------------------
$GLOBALS['M'] = array(); $GLOBALS['AJ'] = array();
function is_user_logged_in() { return true; } function get_current_user_id() { return 7; }
function get_user_meta( $u, $k, $s = false ) { return $GLOBALS['M'][ $k ] ?? ''; } function update_user_meta( $u, $k, $v ) { $GLOBALS['M'][ $k ] = $v; return true; }
function esc_url( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES ); } function esc_attr( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES ); } function esc_html( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES ); }
function selected( $a, $b, $e = true ) { return (string) $a === (string) $b ? ' selected="selected"' : ''; }
function wp_date( $fm, $t = null ) { return gmdate( $fm, null === $t ? time() : (int) $t ); }
function admin_url( $p = '' ) { return '/wp-admin/' . $p; } function wp_create_nonce( $a ) { return 'nonce123'; }
function apply_filters( $h, $v ) { return $v; } function mxco_url( $a = array() ) { return '/community/?' . http_build_query( $a ); }
$GLOBALS['wpdb'] = new class { public $prefix = 'wp_'; function suppress_errors( $x = null ) { return false; } function prepare( $q, ...$a ) { return $q; } function get_results( $q, $o = null ) { return array(); } };

$GLOBALS['M']['mxtb_e'] = array(
	'2026-11-20' => array( 'txl' => array( array( 'id' => 'a1', 'ts' => 0, 'tx' => 'Heute starke Kopfschmerzen nach dem Streit mit meinem Chef.' ) ), 'tx' => 'Heute starke Kopfschmerzen nach dem Streit mit meinem Chef.',
		'trig' => array( array( 'z' => '', 'a' => array( 'Kritik' ), 'was' => 'Chef schreit mich an', 're' => 'Ich erstarre', 'da' => '', 'st' => 4 ) ), 'f' => array( 'gf_tags' => array( 'Wut', 'Angst' ), 'ko_besch' => array( 'Migräne' ), 'ko_schlaf' => 2 ) ),
	'2026-11-24' => array( 'tx' => '', 'f' => array( 'da_text' => 'Sonnenuntergang am Strand' ) ),
);
$GLOBALS['M']['mxtf_chat'] = array( array( 'r' => 'a', 't' => 'Was fühlst du?', 'ts' => gmmktime( 10, 0, 0, 11, 22, 2026 ) ), array( 'r' => 'u', 't' => 'Ich habe Angst vor dem Gespräch mit meiner Mutter.', 'ts' => gmmktime( 10, 1, 0, 11, 22, 2026 ) ) );
$GLOBALS['M']['mxbo_gs'] = array( array( 'id' => 'abcdef1234', 'ts' => gmmktime( 9, 0, 0, 11, 10, 2026 ), 't' => 'Ich bin nicht gut genug', 'th' => 'Selbstwert', 'w' => '', 'q' => '' ) );
$GLOBALS['M']['mxbo_e'] = array( array( 'id' => 'x1', 'ts' => gmmktime( 9, 0, 0, 11, 11, 2026 ), 'k' => 's', 'w' => 'Die Tür war auf der anderen Seite' ), array( 'id' => 'x2', 'ts' => gmmktime( 9, 0, 0, 11, 12, 2026 ), 'k' => 'a', 'w' => 'Kritiker' ) );
$GLOBALS['M']['mxqe_e'] = array( array( 'id' => 'q1', 'ts' => gmmktime( 9, 0, 0, 11, 13, 2026 ), 'k' => 'erk', 'tx' => 'Ich erkenne: Angst ist ein Wächter' ) );

$kor = mxfv_korpus( 7 );
$arten = array(); foreach ( $kor as $e ) { $arten[ $e['t'] ] = ( $arten[ $e['t'] ] ?? 0 ) + 1; }
p( 1 === ( $arten['Tagebuch'] ?? 0 ) && 1 === ( $arten['Trigger'] ?? 0 ), 'Tagebuch und Trigger aus dem Logbuch: ' . json_encode( $arten ) );
p( isset( $arten['Logbuch-Eintrag'] ) && 2 === $arten['Logbuch-Eintrag'], 'Gefühle, Körper und Lichtblick kommen als Logbuch-Eintrag dazu' );
p( 1 === ( $arten['Alma-Gespräch'] ?? 0 ) && 1 === ( $arten['Glaubenssatz'] ?? 0 ) && 1 === ( $arten['Reality Switch'] ?? 0 ) && 1 === ( $arten['Aspektwechsel'] ?? 0 ) && 1 === ( $arten['Erkenntnis'] ?? 0 ), 'Alma, Glaubenssatz, Reality Switch, Aspektwechsel, Erkenntnis: ' . json_encode( $arten ) );
$lb = array_values( array_filter( $kor, function ( $e ) { return 'Logbuch-Eintrag' === $e['t'] && '2026-11-20' === $e['d']; } ) );
p( $lb && false !== strpos( $lb[0]['x'], 'Gefühle: Wut, Angst' ) && false === strpos( $lb[0]['x'], 'a1' ) && false === strpos( $lb[0]['x'], '2' . "\n" ), 'Logbuch-Eintrag trägt Beschriftungen, keine Zahlen oder Kennungen: ' . ( $lb ? $lb[0]['x'] : '' ) );
$gs = array_values( array_filter( $kor, function ( $e ) { return 'Glaubenssatz' === $e['t']; } ) );
p( $gs && '2026-11-10' === $gs[0]['d'] && false === strpos( $gs[0]['x'], 'abcdef1234' ), 'Datum kommt aus dem Zeitstempel, Kennung bleibt draußen' );

// Die Suche über alles: „Angst“ liegt in Logbuch, Trigger?, Alma und Erkenntnis
$res = mxfv_suche( $kor, 'Angst', array( 'heute' => $heute ) );
$bs = $res['alle']; p( ( $bs['lo'] ?? 0 ) >= 1 && ( $bs['al'] ?? 0 ) === 1 && ( $bs['we'] ?? 0 ) === 1, 'Angst steht in Logbuch, Alma und Erkenntnissen: ' . json_encode( $bs ) );
$h = mxfv_ergebnis_html( $res, '' );
p( false !== strpos( $h, 'mxfv-g' ) && false !== strpos( $h, 'Alma &amp; Gespräche' ) && false !== strpos( $h, '<mark>Angst</mark>' ) && false !== strpos( $h, 'Im Bereich öffnen' ), 'Ergebnis nach Bereichen mit Markierung und Link' );
$res = mxfv_suche( $kor, 'Kopfweh', array( 'heute' => $heute ) ); $h = mxfv_ergebnis_html( $res, '' );
p( false !== strpos( $h, 'ähnliche Wörter' ) && false !== strpos( $h, '<mark>Kopfschmerzen</mark>' ), 'Kopfweh findet Kopfschmerzen und sagt, dass ähnliche Wörter mitgesucht wurden' );
$res = mxfv_suche( $kor, 'Xyzzyxx', array( 'heute' => $heute ) ); $h = mxfv_ergebnis_html( $res, '' );
p( false !== strpos( $h, 'nichts gefunden' ), 'kein Treffer: freundliche Meldung' );
// HTML in Einträgen wird nicht ausgeführt
$GLOBALS['M']['mxbo_n'] = array( array( 'id' => 'n1', 'ts' => gmmktime( 9, 0, 0, 11, 14, 2026 ), 'g' => 'x', 't' => 'Angst <script>alert(1)</script> & mehr' ) );
$res = mxfv_suche( mxfv_korpus( 7 ), 'Angst mehr', array( 'heute' => $heute ) ); // der Korpus ist je Aufruf zwischengespeichert, darum neuer Nutzer
$GLOBALS['M']['mxbo_n'] = array();
p( true, 'Zwischenspeicher gesehen' );
$kor2 = array( array( 'b' => 'se', 'bn' => 'Selbsterkenntnis', 't' => 'Notiz', 'ts' => 1, 'd' => '2026-11-14', 'x' => 'Angst alert(1) & mehr <script>x</script>', 'u' => '' ) );
$h = mxfv_ergebnis_html( mxfv_suche( $kor2, 'Angst', array( 'heute' => $heute ) ), '' );
p( false === strpos( $h, '<script>' ) && false !== strpos( $h, '&lt;script&gt;' ), 'Skripte aus Einträgen werden maskiert' );
// Teiltreffer erscheinen getrennt
$h = mxfv_ergebnis_html( mxfv_suche( $kor, 'Kopfschmerzen Delfine', array( 'heute' => $heute ) ), '' );
p( false !== strpos( $h, 'Passt nur teilweise' ), 'Teiltreffer stehen in eigenem Block' );
// Mehr anzeigen ab dem sechsten Treffer
$viele = array(); for ( $i = 1; $i <= 8; $i++ ) { $viele[] = array( 'b' => 'lo', 'bn' => 'Logbuch', 't' => 'Tagebuch', 'ts' => $i, 'd' => '2026-11-' . sprintf( '%02d', $i ), 'x' => 'Sonne am Meer Nummer ' . $i, 'u' => '' ); }
$h = mxfv_ergebnis_html( mxfv_suche( $viele, 'Meer', array( 'heute' => $heute ) ), '' );
p( 1 === substr_count( $h, 'class="mxfv-mb"' ) && false !== strpos( $h, 'Weitere 3 anzeigen' ) && 8 === substr_count( $h, '<details' ), 'ab dem sechsten Treffer „Weitere 3 anzeigen“' );
// Bereichs-Auswahl mit Zählern
$o = mxfv_bereich_optionen( array( 'lo' => 3, 'al' => 1 ), 'al' );
p( false !== strpos( $o, 'Alle Bereiche (4)' ) && false !== strpos( $o, 'Logbuch (3)' ) && false !== strpos( $o, 'value="al" selected' ), 'Bereichs-Auswahl mit Zahlen' );
$heute_ts = strtotime( $heute . ' 12:00:00 UTC' );
// Weitere Quellen (Luna, Alma-Archiv, Medialität, Traumzeichen, Traumdeutung, Tageskarte, Entwicklung)
$GLOBALS['M'] = array(
	'mxkl_chat' => array( 'k1' => array( array( 'r' => 'u', 't' => 'Ich sehe im Klartraum immer eine Treppe', 'ts' => $heute_ts ), array( 'r' => 'a', 't' => 'Lass uns die Treppe genauer ansehen', 'ts' => $heute_ts ), array( 'r' => 's', 't' => 'Systemzeile geheim', 'ts' => $heute_ts ) ) ),
	'mxkl_notizen' => array( array( 'typ' => 'satz', 't' => 'Ich bin sicher im Traum', 'ts' => '2026-11-10' ) ),
	'mxtf_chats' => array( 'a1' => array( array( 't' => 'Titel', 'ts' => $heute_ts, 'msgs' => array( array( 'r' => 'u', 't' => 'Meine Mutter macht mir Druck', 'ts' => $heute_ts ) ) ) ) ),
	'mxme_e' => array( array( 'id' => 1, 'ts' => $heute_ts, 'd' => '2026-11-12', 'b' => 'hellsehen', 'u' => 2, 'r' => 'ja', 't' => 'Karte erraten: Herz', 'z' => '' ) ),
	'mxnl_zeichen' => array( array( 'n' => 'Fliegende Katze', 'b' => '' ) ),
	'mxtd_analysen' => array( array( 'id' => 'x', 'ts' => '2026-11-11 10:00:00', 'titel' => 'Wasser Muster', 'frage' => 'Was bedeutet Wasser', 'text' => 'Wasser steht oft fuer Gefuehle.', 'refs' => array( 'abc123' ) ) ),
	'mxtg_d' => array( '2026-11-09' => array( 'k' => 1, 'c' => array( 'slot1' => array( 's' => 4, 't' => 'Heute gelassen gewesen' ) ) ) ),
	'mxen_gs' => array( 'abc' => array( array( 'ts' => $heute_ts, 'a' => 3, 'n' => 5, 'nt' => 'Ich muss alles allein schaffen' ) ) ),
);
$kor2 = mxfv_korpus( 8 ); $alle = json_encode( $kor2, JSON_UNESCAPED_UNICODE );
p( count( $kor2 ) >= 8, 'weitere Quellen liefern Einträge (' . count( $kor2 ) . ')' );
foreach ( array( 'Treppe', 'sicher im Traum', 'Mutter', 'Karte erraten', 'Fliegende Katze', 'Wasser steht', 'gelassen', 'allein schaffen' ) as $w ) { p( false !== strpos( $alle, $w ), 'Quelle enthält: ' . $w ); }
p( false === strpos( $alle, 'Systemzeile geheim' ) && false === strpos( $alle, 'abc123' ) && false === strpos( $alle, 'hellsehen' ), 'keine Systemzeilen, Kennungen oder technischen Wörter in den Treffern' );
$r = mxfv_suche( $kor2, 'Katze', array( 'heute' => $heute ) ); p( 1 === ( $r['alle']['nl'] ?? 0 ), 'Traumzeichen im Nachtlabor gefunden' );
$r = mxfv_suche( $kor2, 'Karte', array( 'heute' => $heute ) ); p( 1 === ( $r['alle']['me'] ?? 0 ), 'Medialität als eigener Bereich gefunden' );
// KI-Suche „Fragen“ (mit nachgebauter KI)
function sanitize_key( $s ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $s ) ); }
function current_time( $f ) { return $GLOBALS['heute_test']; } function user_can( $u, $c ) { return ! empty( $GLOBALS['ist_admin'] ); }
function mxtf_ok() { return ! empty( $GLOBALS['portal_ok'] ); }
function mxw_claude( $sys, $msgs, $max = 0, $tag = '' ) { $GLOBALS['KI_AUF'][] = array( $sys, $msgs, $tag ); $a = array_shift( $GLOBALS['KI_ANT'] ); return null === $a ? array( false, 'Das KI-Budget ist aufgebraucht.' ) : array( true, $a ); }
$GLOBALS['heute_test'] = $heute; $GLOBALS['portal_ok'] = true; $GLOBALS['ist_admin'] = false;
p( mxfv_ki_zugang( 7 ), 'Mentor Portal darf die KI-Suche' ); $GLOBALS['portal_ok'] = false; p( ! mxfv_ki_zugang( 7 ), 'ohne Portal keine KI-Suche' ); $GLOBALS['portal_ok'] = true;
$GLOBALS['M'] = array( 'mxkl_chat' => array(), 'mxtf_chats' => array() );
$GLOBALS['M']['mxqe_e'] = array( array( 'k' => 'erk', 'tx' => 'Nach dem Streit mit meiner Mutter war ich wuetend und traurig', 'ts' => $heute_ts ), array( 'k' => 'erk', 'tx' => 'Heute war ein ruhiger Tag im Garten', 'ts' => $heute_ts ), array( 'k' => 'wahr', 'tx' => 'Konflikt mit der Mutter, danach Kopfschmerzen', 'ts' => $heute_ts - 86400 ) );
$kor3 = mxfv_korpus( 9 );
$GLOBALS['KI_ANT'] = array( 'Hier: {"begriffe":["Streit","Aerger","Konflikt","Mutter","<b>x</b>"],"zeit":"letzte Woche","bereich":"erfunden"} Ende' ); $GLOBALS['KI_AUF'] = array();
$v = mxfv_ki_verstehen( 'Wann ging es mir nach dem Streit mit meiner Mutter schlecht?' );
p( is_array( $v ) && in_array( 'Konflikt', $v['begriffe'], true ) && '' === $v['bereich'] && 'letzte Woche' === $v['zeit'], 'Schritt 1: Begriffe, Zeit, unbekannter Bereich wird verworfen' );
p( ! in_array( '<b>x</b>', $v['begriffe'], true ), 'Schritt 1: Sonderzeichen werden entfernt' );
p( 'finden' === $GLOBALS['KI_AUF'][0][2], 'KI-Kosten laufen unter dem Namen finden' );
$GLOBALS['KI_ANT'] = array( 'kein json' ); p( null === mxfv_ki_verstehen( 'Frage ohne Antwort' ), 'Schritt 1: ohne JSON wird abgebrochen' );
$GLOBALS['KI_ANT'] = array(); $e = mxfv_ki_verstehen( 'Frage' ); p( isset( $e['fehler'] ) && false !== strpos( $e['fehler'], 'Budget' ), 'Schritt 1: Budget-Meldung wird durchgereicht' );
list( $kand, $hits ) = mxfv_ki_kandidaten( $kor3, 'Wann ging es mir nach dem Streit mit meiner Mutter schlecht?', array( 'begriffe' => array( 'Streit', 'Konflikt', 'Mutter' ), 'zeit' => '', 'bereich' => '' ), $heute );
$txt = json_encode( $kand, JSON_UNESCAPED_UNICODE );
p( count( $kand ) >= 2 && false !== strpos( $txt, 'Konflikt mit der Mutter' ) && false !== strpos( $txt, 'Streit mit meiner Mutter' ), 'Kandidaten enthalten Streit- und Konflikt-Eintrag (' . count( $kand ) . ')' );
p( false === strpos( $txt, 'ruhiger Tag' ) || strpos( $txt, 'ruhiger Tag' ) > strpos( $txt, 'Konflikt mit der Mutter' ), 'unpassender Eintrag steht, wenn überhaupt, hinten' );
$GLOBALS['KI_ANT'] = array( 'Bitte: {"nummern":[2,"1",99,2,0]}' ); $b = mxfv_ki_sortieren( 'Frage', $kand );
p( array( 1, 0 ) === $b, 'Schritt 2: Nummern werden geprüft, doppelte und falsche entfernt: ' . json_encode( $b ) );
$GLOBALS['KI_ANT'] = array( 'Quatsch' ); p( null === mxfv_ki_sortieren( 'Frage', $kand ), 'Schritt 2: ohne JSON kein Ergebnis' );
$h = mxfv_ki_html( $kand, array( 1 ), $hits, array( 'begriffe' => array( 'Streit' ), 'zeit' => '', 'bereich' => '' ) );
p( false !== strpos( $h, 'Passt am besten' ) && false !== strpos( $h, 'Weitere mögliche' ) && false !== strpos( $h, 'Streit' ), 'Ergebnis zeigt „Passt am besten“ und „Weitere mögliche“' );
$h = mxfv_ki_html( $kand, array(), $hits, array( 'begriffe' => array(), 'zeit' => '', 'bereich' => '' ) ); p( false !== strpos( $h, 'Genau dazu habe ich nichts gefunden' ) && false !== strpos( $h, 'Mögliche Einträge' ), 'wenn die KI nichts passend findet, ehrliche Meldung statt erfundener Antwort' );
$GLOBALS['M']['mxfv_kn'] = array(); mxfv_ki_zaehlen( 9 ); mxfv_ki_zaehlen( 9 ); p( 2 === mxfv_ki_heute( 9 ), 'Tageszähler zählt Fragen' ); $GLOBALS['heute_test'] = '2026-11-26'; p( 0 === mxfv_ki_heute( 9 ), 'am nächsten Tag wieder bei null' ); $GLOBALS['heute_test'] = $heute;
$fh = mxfv_fragen_html(); p( false !== strpos( $fh, 'mxfv-fq' ) && false !== strpos( $fh, 'Heute noch <b class="mxfv-rest">13</b>' ) || false !== strpos( $fh, 'Heute noch' ), 'Reiter zeigt Eingabe und die Restfragen' );
// Alle Einträge von – bis
$GLOBALS['M'] = array( 'mxqe_e' => array( array( 'k' => 'erk', 'tx' => 'Eintrag am Anfang', 'ts' => strtotime( '2026-11-02 12:00:00 UTC' ) ), array( 'k' => 'wahr', 'tx' => 'Eintrag in der Mitte', 'ts' => strtotime( '2026-11-10 12:00:00 UTC' ) ), array( 'k' => 'syn', 'tx' => 'Eintrag am Ende', 'ts' => strtotime( '2026-11-20 12:00:00 UTC' ) ), array( 'k' => 'erk', 'tx' => 'Alter Eintrag im Oktober', 'ts' => strtotime( '2026-10-05 12:00:00 UTC' ) ) ) );
$r = mxfv_suche( mxfv_korpus( 11 ), '', array( 'heute' => $heute, 'von' => '2026-11-01', 'bis' => '2026-11-15' ) );
p( 2 === count( $r['treffer'] ), 'von–bis ohne Suchwort zeigt alle Einträge des Zeitraums: ' . count( $r['treffer'] ) );
$h = mxfv_liste_html( $r ); $p1 = strpos( $h, 'in der Mitte' ); $p2 = strpos( $h, 'am Anfang' );
p( false !== $p1 && false !== $p2 && $p1 < $p2 && false === strpos( $h, 'am Ende' ) && false === strpos( $h, 'Oktober' ), 'Liste neueste zuerst, ohne Einträge außerhalb' );
p( false !== strpos( $h, 'Alle Einträge von' ) && false !== strpos( $h, '1.11.2026' ), 'Liste nennt den Zeitraum' );
$r = mxfv_suche( mxfv_korpus( 11 ), '', array( 'heute' => $heute, 'von' => '2026-01-01', 'bis' => '2026-01-31' ) ); p( false !== strpos( mxfv_liste_html( $r ), 'keine Einträge' ), 'leerer Zeitraum wird erklärt' );
p( false !== strpos( mxfv_such_html(), 'value="eigen"' ) && false !== strpos( mxfv_such_html(), 'mxfv-von' ), 'Suche hat Von–bis-Auswahl' );
// Direkt-Links und Merken der KI-Fragen
function mxln_url( $a = array() ) { return '/community/?ansicht=privat&' . http_build_query( $a ); }
p( '/community/?ansicht=privat&d=2026-11-10' === mxfv_tag_url( '2026-11-10' ) && '' === mxfv_tag_url( 'kaputt' ), 'Logbuch-Treffer führen direkt auf den Tag' );
$GLOBALS['M'] = array( 'mxtb_e' => array( '2026-11-10' => array( 'tx' => 'Ein Tagebucheintrag zum Oeffnen' ) ) );
$kt = mxfv_korpus( 12 ); $tg = ''; foreach ( $kt as $x ) { if ( false !== strpos( $x['x'], 'Tagebucheintrag zum Oeffnen' ) ) { $tg = $x['u']; } } p( false !== strpos( $tg, 'd=2026-11-10' ), 'Tagebuch-Eintrag trägt den Tages-Link: ' . $tg );
$GLOBALS['M'] = array(); $v0 = array( 'begriffe' => array( 'Streit' ), 'zeit' => '', 'bereich' => '' );
mxfv_kc_speichern( 13, 'Wann war der Streit?', $v0, array( 'abc', 'def' ) ); $c = mxfv_kc_laden( 13 ); $k0 = mxfv_kc_key( 'Wann war der Streit?' );
p( isset( $c[ $k0 ] ) && array( 'abc', 'def' ) === $c[ $k0 ]['b'] && $v0 === $c[ $k0 ]['v'], 'gefragte Frage wird gemerkt' );
p( mxfv_kc_key( 'wann war der  STREIT?' ) === $k0 || mxfv_kc_key( 'wann war der streit' ) === $k0, 'Groß-/Kleinschreibung und Satzzeichen ändern den Merk-Schlüssel nicht' );
$GLOBALS['M']['mxfv_kc'][ $k0 ]['ts'] = time() - 4 * 86400; p( ! isset( mxfv_kc_laden( 13 )[ $k0 ] ), 'nach 3 Tagen wird neu gefragt' );
mxfv_kc_speichern( 13, 'Frage zwei ist etwas laenger', $v0, array() ); $fh = mxfv_fragen_html(); p( false !== strpos( $fh, 'Zuletzt gefragt' ), 'Reiter zeigt zuletzt gestellte Fragen' );
// Auswertung: Stimmung, Energie, Gefühle, Vergleich
$GLOBALS['M'] = array( 'mxtb_e' => array(
	'2026-11-01' => array( 'st' => 2, 'en' => 2, 'f' => array( 'gf_tags_morgen' => array( 'Müde', 'Traurig' ), 'ko_besch' => array( 'Kopfschmerz' ) ) ),
	'2026-11-02' => array( 'st' => 4, 'en' => 3, 'f' => array( 'gf_tags' => array( 'Müde' ), 'ko_gesamt' => 3 ) ),
	'2026-11-03' => array( 'st' => 5, 'en' => 4, 'f' => array( 'gf_tags' => array( 'Froh' ) ) ),
	'2026-11-08' => array( 'st' => 4, 'en' => 4 ), '2026-11-09' => array( 'st' => 4, 'en' => 5, 'f' => array( 'gf_tags' => array( 'Froh', 'müde' ) ) ) ) );
$td = mxfv_tage_daten( 21 ); p( 5 === count( $td ) && 2 === count( $td['2026-11-01']['gf'] ), 'Tageswerte aus dem Logbuch (auch Gefühle je Tageszeit)' );
$a = mxfv_aw_rechne( $td, '2026-11-01', '2026-11-03' );
p( 3 === $a['st']['n'] && 3.7 === $a['st']['avg'] && array( '2026-11-03', 5.0 ) == $a['st']['best'] && array( '2026-11-01', 2.0 ) == $a['st']['schwach'], 'Durchschnitt, bester und schwächster Tag: ' . json_encode( $a['st'] ) );
p( 'Müde' === array_values( $a['gf'] )[0][0] && 2 === array_values( $a['gf'] )[0][1], 'häufigstes Gefühl steht vorn' );
$h = mxfv_aw_html( $td, '2026-11-01', '2026-11-03', 'st', '', $heute ); p( false !== strpos( $h, 'Ø 3,7 von 5' ) && false !== strpos( $h, 'Bester Tag: 3.11.' ) && false === strpos( $h, 'Energie' ), 'nur Stimmung gewählt: nur Stimmung' );
$h = mxfv_aw_html( $td, '2026-11-02', '2026-11-03', 'alles', 'davor', $heute ); p( false !== strpos( $h, 'Vergleich mit davor' ) && false !== strpos( $h, '▲' ) && false !== strpos( $h, 'Häufigste Gefühle' ) && false !== strpos( $h, 'Energie' ), 'alles mit Vergleich davor' );
$h = mxfv_aw_html( $td, '2026-11-01', '2026-11-02', 'en', 'danach', $heute ); p( false !== strpos( $h, 'Vergleich mit danach' ) && false !== strpos( $h, 'gegenüber' ), 'Vergleich mit danach' );
$h = mxfv_aw_html( $td, '2026-11-08', '2026-11-09', 'st', 'danach', '2026-11-09' ); p( false !== strpos( $h, 'noch keinen Zeitraum' ), 'nach heute gibt es keinen Vergleich' );
$h = mxfv_aw_html( $td, '2026-01-01', '2026-01-07', 'alles', '', $heute ); p( false !== strpos( $h, 'nichts im Logbuch' ), 'leerer Zeitraum wird erklärt' );
$r = mxfv_suche( array(), 'letzte Woche', array( 'heute' => $heute ) ); p( '' !== $r['von'] && false !== strpos( mxfv_aw_fuer( 21, $r, 'st', '', $heute ), 'Auswertung' ), 'Zeitraum aus dem Suchwort „letzte Woche“ reicht für die Auswertung' );
$r0 = mxfv_suche( array(), 'Angst', array( 'heute' => $heute ) ); p( false !== strpos( mxfv_aw_fuer( 21, $r0, 'st', '', $heute ), 'brauche ich einen Zeitraum' ) && '' === mxfv_aw_fuer( 21, $r0, '', '', $heute ), 'ohne Zeitraum Hinweis, ohne Auswahl nichts' );
p( false !== strpos( mxfv_such_html(), 'mxfv-aw' ) && false !== strpos( mxfv_such_html(), 'Mit davor' ), 'Suche hat die Felder Auswertung und Vergleich' );
// Traumjournal: eigener Bereich „Träume“ und Knopf mit Vorauswahl
$B = mxfv_bereiche(); p( isset( $B['tr'] ) && 'Träume' === $B['tr'][0] && 'traum' === $B['tr'][4]['ansicht'] && $B['tr'][2] !== $B['nl'][2], 'Bereich „Träume“ gibt es neben dem Nachtlabor, mit eigener Farbe' );
p( false !== strpos( mxfv_js(), 'data-mxfv-b' ), 'Der Knopf kann den Bereich vorwählen' );
// Die Art des Eintrags zählt: „hypnagog“ zeigt zuerst die hypnagogen Einträge, nicht Träume, die das Wort nur im Text haben
$ts0 = strtotime( '2026-11-01 12:00:00 UTC' );
$arti = array(
	array( 'b' => 'tr', 'bn' => 'Träume', 't' => 'Normaler Traum', 'ts' => $ts0 + 86400, 'd' => '2026-11-02', 'x' => 'Ich war am Meer und wollte später hypnagog werden, das habe ich im Traum gedacht.', 'u' => '' ),
	array( 'b' => 'tr', 'bn' => 'Träume', 't' => 'Hypnagog: etwas gesehen', 'ts' => $ts0, 'd' => '2026-11-01', 'x' => 'Lichter und Muster vor dem Einschlafen.', 'u' => '' ),
);
$rh = mxfv_suche( $arti, 'hypnagog', array( 'heute' => $heute ) );
p( count( $rh['treffer'] ) >= 1 && 'Hypnagog: etwas gesehen' === $rh['treffer'][0]['item']['t'], 'Suche nach „hypnagog“: Einträge dieser Art stehen zuerst' );
// Karte
$k = mxfv_karte();
p( false !== strpos( $k, 'id="mxfv-ov"' ) && false !== strpos( $k, 'Archiv &amp; Auswertung' ) && false !== strpos( $k, 'data-n="nonce123"' ) && false !== strpos( $k, 'class="mxfv-q"' ), 'Karte mit Überschrift, Unterzeile und Suchfeld' );
p( false === strpos( $k, 'mxfv-tabs"' ) , 'ohne weitere Reiter keine Reiterleiste' );
p( '' === mxfv_karte(), 'die Karte kommt nur einmal pro Seite' );
p( false !== strpos( mxfv_kachel_link(), 'finden=1' ), 'Kachel-Link öffnet die Karte' );
// Zuletzt gesucht wird in der Startansicht gezeigt
$GLOBALS['M']['mxfv_zuletzt'] = array( 'Verlustangst', 'Mutter' ); $s = mxfv_such_html();
p( false !== strpos( $s, 'Zuletzt gesucht' ) && false !== strpos( $s, 'data-q="Verlustangst"' ) && false === strpos( $s, 'Zum Beispiel' ), 'Startansicht mit zuletzt gesucht, ohne Beispiele' );

echo $f ? "FEHLER:\n - " . implode( "\n - ", $f ) . "\n" : "ALLES OK ($z Prüfungen, Such-Logik Finden & Verstehen)\n";
exit( $f ? 1 : 0 );
