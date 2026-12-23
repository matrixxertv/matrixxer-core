<?php
/** Test Grundkurs in Wandel mit Alma: php tests/alma-grundkurs-test.php */
require __DIR__ . '/bootstrap.php';
if ( ! function_exists( 'esc_html' ) ) { function esc_html( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES ); } }
if ( ! function_exists( 'esc_attr' ) ) { function esc_attr( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES ); } }
if ( ! function_exists( 'esc_textarea' ) ) { function esc_textarea( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES ); } }
if ( ! function_exists( 'esc_url' ) ) { function esc_url( $s ) { return (string) $s; } }
if ( ! function_exists( 'mxtf_url' ) ) { function mxtf_url( $q = array() ) { return '/alma/?' . http_build_query( $q ); } }
if ( ! function_exists( 'mxtf_name' ) ) { function mxtf_name() { return 'Alma'; } }
require dirname( __DIR__ ) . '/modules/141-alma-grundkurs.php';
$f = 0; $t = function ( $ok, $n ) use ( &$f ) { if ( ! $ok ) { $f++; echo "FEHLER: $n\n"; } };
$d = mxagk_daten(); $gesehen = function () { $GLOBALS['MXT_META'][1]['mxagk_vtok'] = array_fill_keys( mxagk_player(), 1 ); }; $gesehen();
foreach ( mxagk_reihenfolge() as $k ) { $t( isset( $d[ $k ] ), "Seite $k fehlt" ); }
foreach ( mxagk_teil1() as $k ) { $t( 4 === count( $d[ $k ]['ex'] ) && 6 === count( $d[ $k ]['pr'] ), "Modul $k: 4 Übungen, 6 Prompts" ); }
$t( 10 === count( $d['werkzeuge']['tools'] ), '10 Werkzeuge' );
$o = mxagk_html(); $t( false !== strpos( $o, 'id="agk-t3"' ) && 3 === substr_count( $o, 'class="agk-t3p"' ) && 3 === preg_match_all( '/<button type="button"[^>]*data-g=/', $o ) && false !== strpos( $o, 'Kapitel 1 · Ankommen' ) && false !== strpos( $o, 'Modul 8 · ' ) && false !== strpos( $o, 'Du bist Schöpfer Deiner eigenen Realität' ) && false === strpos( $o, 'Aufbau des Kurses' ), 'Übersicht = Einführung mit dem festen Text und den Kacheln Teil 1, 2, 3 mit Kapiteln' );
$mn = mxagk_menu_html(); $t( 3 === substr_count( $mn, '<button' ) && 3 === substr_count( $mn, 'class="mxb-gkp' ) && 4 === substr_count( $mn, 'mxb-rt' ) && false !== strpos( $mn, 'Übungsübersicht' ) && false !== strpos( $mn, 'Begriffsverzeichnis' ) && false !== strpos( $mn, 'Kapitel 1 · ' ) && false !== strpos( $mn, 'Modul 8 · ' ) && false === strpos( $mn, 'Übersicht Teil' ), 'Menü: Übersicht, Anhang und Begriffsverzeichnis als Reiter, Teil 1 bis 3 als Kacheln mit Kapiteln, nummeriert' );
foreach ( array_merge( mxagk_reihenfolge(), array( 'teil1', 'teil3' ) ) as $k ) { $h = mxagk_html( $k ); $t( strlen( $h ) > 400 && false === stripos( $h, 'ärztlich' ), "Render $k" ); }
$t( false !== strpos( mxagk_menu_html(), 'gk=m8' ), 'Menü enthält Modul 8' );
foreach ( array( 'm1','m2','m3','m4','m5','m6','m7','m8','modul9','sonder','aspekte','beobachter','theorie' ) as $k ) { $t( ! empty( $d[ $k ]['tx'] ), "Theorie $k" ); }
foreach ( mxagk_teil1() as $k ) { $t( ! empty( $d[ $k ]['kern'] ) && false !== strpos( mxagk_html( $k ), 'Kernaussage' ), "Kernaussage $k" ); }
// Geführte Lektion (Alma): Schritte, Zustände, Abläufe
if ( ! function_exists( 'sanitize_textarea_field' ) ) { function sanitize_textarea_field( $s ) { return trim( strip_tags( (string) $s ) ); } }
$vt = mxagk_vt_lesen( 'm1' );
$t( 3 === count( $vt['teile'] ) && 6 === count( $vt['teile'][2]['abschnitte'] ) && 'u' === $vt['teile'][2]['abschnitte'][0]['art'], 'Modul 1: zwei Teile Lehrtext, ein Teil mit 6 Übungen und Werkzeugen' );
$o = mxagk_html( 'm1' ); $t( false !== strpos( $o, 'Los geht’s' ) && false !== strpos( $o, 'Lehrtext nachlesen' ) && false === strpos( $o, 'KI-Prompts' ), 'Startansicht, Nachlesen, keine Prompts im Lehrtext' );
$GLOBALS['MXT_META'] = array();
$lauf = function ( $a, $post ) { $_POST = $post; try { foreach ( $GLOBALS['MXT_HOOKS'][ 'wp_ajax_' . $a ] as $cb ) { $cb(); } } catch ( MxtStop $e ) { return $e->payload; } return null; };
$r = $lauf( 'mxagk_vt', array( 'k' => 'm1', 'op' => 'keine' ) ); $t( empty( $r['success'] ), 'Vor dem ersten Teil geht es nicht weiter' );
$r = $lauf( 'mxagk_vt', array( 'k' => 'm1', 'op' => 'weiter' ) ); $gz = true; foreach ( $vt['teile'][0]['abschnitte'] as $x ) { foreach ( explode( "\n\n", $x['text'] ) as $pp ) { if ( false === strpos( $r['data']['html'], esc_html( preg_replace( '/^(• |\d+\. |Kernaussage: )/u', '', trim( $pp ) ) ) ) ) { $gz = false; } } }
$t( ! empty( $r['success'] ) && $gz && ! empty( $GLOBALS['MXT_META'][1]['mxagk_vt']['m1']['fr'] ) && false !== strpos( $r['data']['ui'], 'Weiter zu Teil 2' ) && false !== strpos( $r['data']['ui'], 'agk-q' ), 'Ein Klick zeigt den ganzen Teil unverändert, mit Fragefeld und Weiter' );
if ( ! function_exists( 'mxw_claude' ) ) { function mxw_claude( $s, $m, $x = 0, $t = '' ) { $GLOBALS['MXT_SYS'] = $s; return array( true, 'Das ist eine Antwort.' ); } }
$r = $lauf( 'mxagk_vt', array( 'k' => 'm1', 'op' => 'frage', 'msg' => 'Was heißt das?' ) ); $t( ! empty( $r['success'] ) && 1 === count( $GLOBALS['MXT_META'][1]['mxagk_vtqa']['m1'] ), 'Frage wird beantwortet und gespeichert' );
$r = $lauf( 'mxagk_vt', array( 'k' => 'm1', 'op' => 'keine' ) ); $t( 1 === (int) $GLOBALS['MXT_META'][1]['mxagk_vt']['m1']['t'] && false !== strpos( $r['data']['html'], 'Teil 2 von 3' ) && false === strpos( $r['data']['html'], 'letzte Teil' ), 'Weiter zeigt sofort den nächsten Teil' );
$t( false !== strpos( mxagk_html( 'm1' ), 'Teil 2 von 3' ), 'Nach dem Neuladen steht der angefangene Teil wieder da' );
$r = $lauf( 'mxagk_vt', array( 'k' => 'm1', 'op' => 'keine' ) ); $t( false !== strpos( $r['data']['html'], 'Und nun der letzte Teil' ) && false !== strpos( $r['data']['html'], 'agk-ue-box' ) && false !== strpos( $r['data']['ui'], 'Lektion abschließen' ), 'Letzter Teil: Übungen mit Formular, Knopf zum Abschließen' );
$r = $lauf( 'mxagk_vt', array( 'k' => 'm1', 'op' => 'keine' ) ); $t( ! empty( $r['data']['ende'] ) && ! empty( $GLOBALS['MXT_META'][1]['mxagk_vt']['m1']['done'] ), 'Lektion lässt sich abschließen' );
$o = mxagk_html( 'm1' ); $t( false !== strpos( $o, 'Lektion abgeschlossen' ) && 6 === substr_count( $o, 'class="agk-ul"' ), 'Abschlusskarte mit 6 Übungen und Werkzeugen' );
$lauf( 'mxagk_vt', array( 'k' => 'm1', 'op' => 'neu' ) ); $t( 0 === (int) $GLOBALS['MXT_META'][1]['mxagk_vt']['m1']['t'] && empty( $GLOBALS['MXT_META'][1]['mxagk_vt']['m1']['done'] ), 'Noch einmal durchgehen setzt zurück' );
$t( false !== strpos( mxagk_html( 'm1' ), 'Lehrtext nachlesen' ), 'Lehrtext nachlesen bleibt nach dem ersten Durchgang sichtbar (auch nach Noch einmal durchgehen)' );
$GLOBALS['MXT_META'] = array(); $t( false === strpos( mxagk_html( 'm1' ), 'Lehrtext nachlesen' ) && false !== strpos( mxagk_html( 'm1' ), 'Los geht’s' ), 'Lehrtext nachlesen vor dem ersten Durchgang nicht sichtbar' ); $gesehen();
// Anhang: Vorlagen zum Ausfüllen
$o = mxagk_html( 'anhang' ); $t( 24 === substr_count( $o, 'data-f="top"' ) && 7 === substr_count( $o, 'data-f="t"' ), 'Anhang: Inventur (2 x 12 Aspekte) und Rollen-Tagebuch (7 Tage) als Eingabefelder' );
$r = $lauf( 'mxagk_vorl', array( 'part' => 'inv', 'set' => 'a', 'k' => '1', 'f' => 's', 'v' => '14' ) ); $t( ! empty( $r['success'] ) && '10' === $GLOBALS['MXT_META'][1]['mxagk_vorl']['inv']['a'][1]['s'], 'Inventur: Stärke wird gespeichert und auf 1 bis 10 begrenzt' );
foreach ( array( 1, 2, 3, 4 ) as $nn ) { $r = $lauf( 'mxagk_vorl', array( 'part' => 'inv', 'set' => 'a', 'k' => (string) $nn, 'f' => 'top', 'v' => '1' ) ); }
$t( empty( $r['success'] ), 'Inventur: höchstens 3 Top-Aspekte' );
$r = $lauf( 'mxagk_vorl', array( 'part' => 'rt', 'set' => '3', 'k' => '1', 'f' => 'c', 'v' => 'Der Antreiber' ) ); $t( ! empty( $r['success'] ) && 'Der Antreiber' === $GLOBALS['MXT_META'][1]['mxagk_vorl']['rt'][3][1]['c'], 'Rollen-Tagebuch: Eintrag wird gespeichert' );
$r = $lauf( 'mxagk_vorl', array( 'part' => 'rt', 'set' => '9', 'k' => '1', 'f' => 'c', 'v' => 'x' ) ); $t( empty( $r['success'] ), 'Rollen-Tagebuch: ungültiger Tag wird abgelehnt' );
$o = mxagk_html( 'anhang' ); $t( false !== strpos( $o, 'Der Antreiber' ), 'Gespeicherte Eingaben erscheinen wieder' );
// Lektionen für alle Module und Teil III, Mitleid-Abschnitt
$GLOBALS['MXT_META'] = array(); $gesehen();
foreach ( mxagk_player() as $kk ) { $n = count( mxagk_vt_lesen( $kk )['teile'] ); $t( $n > 0, "Lektion $kk hat Teile ($n)" ); $o = mxagk_html( $kk ); $t( false !== strpos( $o, 'Los geht’s' ), "Lektion $kk: Startansicht" ); }
$t( count( mxagk_vt_lesen( 'e1' )['teile'] ) > 0 && count( mxagk_vt_lesen( 'ego' )['teile'] ) > 0 && ! in_array( 'anhang', mxagk_player(), true ), 'Einstieg, Teil I bis III als Lektion, Anhang zum Lesen' );
$t( false === strpos( mxagk_html( 'm1' ), 'KI-Fragen' ) && false !== strpos( mxagk_wissen(), 'Persönliche Fragen' ), 'KI-Fragen nicht sichtbar, aber bei Alma' );
$m3 = array(); foreach ( mxagk_vt_lesen( 'm3' )['teile'] as $x ) { foreach ( $x['abschnitte'] as $y ) { $m3[] = $y['h']; } }; $t( in_array( 'Auch die anderen sind Schöpfer – Mitleid und Anerkennung', $m3, true ), 'Modul 3 enthält den Abschnitt Mitleid und Anerkennung' );
$t( false !== strpos( mxagk_html( 'm5' ), 'Auch die anderen sind Schöpfer' ) && false === strpos( mxagk_wissen(), 'ärztlich' ), 'Hinweis in Modul 5 vorhanden' );
$t( false !== strpos( mxagk_wissen(), 'Mitleid' ), 'Wissens-KI kennt den Mitleid-Abschnitt' );
$o = mxagk_html( 'uebungen' ); $t( false !== strpos( $o, 'id="agk-t3u"' ) && 3 === substr_count( $o, 'class="agk-t3p"' ) && 3 === preg_match_all( '/<button type="button"[^>]*data-g=/', $o ) && substr_count( $o, 'class="agk-ueb"' ) >= 18 && substr_count( $o, '<details class="agk-d"' ) >= 75 && false !== strpos( $o, 'Modul 1 · ' ) && false !== strpos( $o, 'Übung: Das verletzte innere Kind' ) && false === strpos( $o, 'So ist Teil III aufgebaut' ), 'Übungsübersicht: Kacheln Teil 1, 2, 3, darunter die Übungen' );
// Aufbau aller Lektionen (seit 1.986.0)
$ges = 0; $redaktion = '';
foreach ( mxagk_player() as $kk ) {
	$te = mxagk_vt_lesen( $kk )['teile']; if ( ! in_array( $kk, mxagk_freiwillig(), true ) ) { $ges += count( $te ); }
	foreach ( $te as $i => $x ) {
		$t( '' !== $x['titel'], "Teil $kk/$i hat einen Titel" ); $ue = '';
		foreach ( $x['abschnitte'] as $y ) { $redaktion .= $y['h'] . "\n" . $y['text'] . "\n"; if ( 'u' === $y['art'] ) { $t( ! preg_match( '/^(Übung|Übung: |Jetzt üben|Übung: Übung.*)$/u', $y['h'] ), "Übung in $kk/$i hat einen Namen: " . $y['h'] ); $ue = $y['h']; } }
	}
}
$t( $ges <= 100, "Höchstens 100 Teile im ganzen Kurs ($ges)" );
$t( ! preg_match( '/\[(Button|Link|Reflexion)|Ende Modul|Ende der vertieften|wie zuvor|Prüfstein/u', $redaktion ), 'Keine Redaktionsnotizen im Lehrtext' );
$e3 = mxagk_vt_lesen( 'e3' )['teile']; $t( 6 === count( $e3 ) && 'Übung: Eifersucht und Neid' === array_values( array_filter( $e3[2]['abschnitte'], function ( $x ) { return 'u' === $x['art']; } ) )[0]['h'], 'Kapitel 3: jede Lektion ist ein Teil und bleibt mit ihrer Übung zusammen' );
$e1 = mxagk_vt_lesen( 'e1' )['teile']; $fo = array(); foreach ( $e1 as $x ) { foreach ( $x['abschnitte'] as $y ) { if ( 'f' === $y['art'] ) { $fo[] = mb_substr( $y['h'], 0, 9 ); } elseif ( 'az' === $y['art'] ) { $fo[] = 'Schritt 2'; } } } $t( array( 'Schritt 1', 'Schritt 2', 'Schritt 3', 'Schritt 4', 'Schritt 5' ) === $fo, 'Kapitel 1: Schritte in der richtigen Reihenfolge' );
$GLOBALS['MXT_META'] = array(); $r = $lauf( 'mxagk_vt', array( 'k' => 'e1', 'op' => 'weiter' ) ); $t( false !== strpos( $r['data']['html'], 'Hier eintragen' ), 'Kapitel 1: eintragen geht gleich im Unterricht' );
$r = $lauf( 'mxagk_vt', array( 'k' => 'e1', 'op' => 'keine' ) ); $t( false !== strpos( $r['data']['html'], 'agk-az-row' ), 'Kapitel 1: Ausgangszahlen stehen im Unterricht' );
$GLOBALS['MXT_META'][1]['mxagk_vt'] = array( 'e3' => array( 't' => 2, 'a' => 1, 'fr' => 0, 'done' => 0 ) ); $t( array( 't' => 2, 'fr' => 1, 'done' => 0 ) === mxagk_vt_stand( 'e3' ), 'Alter Stand wird anteilig übernommen' );
$t( 'e3_' . substr( md5( 'x' ), 0, 8 ) === mxagk_ue_id( 'e3', array( 'x' ) ) && 'alma5_b5304e23' === mxagk_ue_id( 'alma5', array_values( array_filter( mxagk_vt_lesen( 'alma5' )['teile'][0]['abschnitte'], function ( $x ) { return 'u' === $x['art']; } ) )[0]['s'] ), 'Frühere Einträge bleiben bei ihrer Übung' );
$k5 = mxagk_uebungen_von( 'e6' )[0]; $t( 'e6_' . substr( md5( 'Welche zwei, drei Aspekte (Rollen) erkennst du bei dir am häufigsten? Gib ihnen einen Namen, zum Beispiel der Pflichtbewusste, die Rebellin, der Zweifler.' ), 0, 8 ) === mxagk_ue_id( 'e6', $k5[1] ) && 1 === mxagk_ue_felder( $k5[1] )[0]['i'], 'Kapitel 5: Einträge bleiben bei der Übung, der erste Schritt hat ein Feld' );
$GLOBALS['MXT_META'] = array(); $GLOBALS['MXT_ADMIN'] = false; $t( 'e1' === mxagk_naechste() && ! mxagk_begonnen() && 'Hier starten' === mxagk_kurzstand(), 'Neu: Hier starten' );
$GLOBALS['MXT_META'][1]['mxagk_vtok'] = array_fill_keys( array_diff( mxagk_player(), array( 'alma5', 'trauma' ) ), 1 ); $t( 'trauma' === mxagk_naechste() && mxagk_frei( 'trauma' ) && mxagk_frei( 'alma5' ), 'Die Alma-Lektionen sind freiwillig und sperren nichts' );
$GLOBALS['MXT_META'][1]['mxagk_vtok']['trauma'] = 1; $GLOBALS['MXT_META'][1]['mxagk_vt']['trauma'] = array( 't' => 0, 'fr' => 0, 'done' => 5, 'v' => 2 ); $o = mxagk_html( 'trauma' ); $t( '' === mxagk_naechste() && 'Geschafft ✓' === mxagk_kurzstand() && false !== strpos( $o, 'data-p="v=pfad"' ) && false === strpos( $o, 'Weiter: Anhang' ), 'Nach der letzten Lektion geht es zu Meine Themen' );
$GLOBALS['MXT_ADMIN'] = true;
// Freischaltung der Reihe nach
$GLOBALS['MXT_ADMIN'] = false; $GLOBALS['MXT_META'] = array();
$mn = mxagk_menu_html(); $t( false !== strpos( $mn, 'data-p="v=grundkurs&amp;gk=e1"' ) && false === strpos( $mn, 'data-p="v=grundkurs&amp;gk=e2"' ) && false !== strpos( $mn, 'mxb-lock' ) && false === strpos( $mn, 'data-p="v=grundkurs&amp;gk=m1"' ), 'Freischaltung: nur Kapitel 1 offen, der Rest mit Schloss' );
$t( false !== strpos( mxagk_html( 'e2' ), 'Noch geschlossen' ) && false === strpos( mxagk_html( 'e2' ), 'Lehrtext nachlesen' ) && false === strpos( mxagk_html( 'm1' ), 'Los geht' ), 'Gesperrte Lektion zeigt nur den Hinweis' );
$t( false === strpos( mxagk_html( 'e1' ), 'Noch geschlossen' ), 'Kapitel 1 ist offen' );
$o = mxagk_html( 'uebungen' ); $t( false !== strpos( $o, 'sobald du sie abgeschlossen' ) && false === strpos( $o, 'class="agk-ueb"' ), 'Übungsübersicht leer, solange nichts abgeschlossen ist' );
$GLOBALS['MXT_META'][1]['mxagk_vtok'] = array( 'e1' => 1 );
$mn = mxagk_menu_html(); $t( false !== strpos( $mn, 'data-p="v=grundkurs&amp;gk=e2"' ) && false === strpos( $mn, 'data-p="v=grundkurs&amp;gk=e3"' ), 'Nach Kapitel 1 öffnet sich nur Kapitel 2' );
$o = mxagk_html( 'uebungen' ); $t( false === strpos( $o, 'Schritt 1 – Ankommen' ) && false === strpos( $o, 'Kapitel 2 · ' ), 'Übungen erscheinen erst nach Abschluss; Schritt 1 – Ankommen nie' );
$GLOBALS['MXT_META'][1]['mxagk_vtok'] = array( 'e1' => 1, 'e2' => 1 );
$o = mxagk_html( 'uebungen' ); $t( false !== strpos( $o, 'Kapitel 2 · ' ) && false === strpos( $o, 'Kapitel 3 · ' ) && false === strpos( $o, 'Modul 1 · ' ), 'Nach Kapitel 2 erscheinen genau dessen Übungen' );
$GLOBALS['MXT_META'][1]['mxagk_vtok'] = array( 'e1' => 1, 'e2' => 1, 'e3' => 1, 'e4' => 1, 'm1' => 1 );
$mn = mxagk_menu_html(); $t( false !== strpos( $mn, 'data-p="v=grundkurs&amp;gk=m2"' ) && false === strpos( $mn, 'data-p="v=grundkurs&amp;gk=m3"' ), 'Nach Kapitel 4 öffnet sich Modul 1, nach Modul 1 Modul 2' );
$GLOBALS['MXT_ADMIN'] = true; $GLOBALS['MXT_META'] = array(); $gesehen();
$mn = mxagk_menu_html(); $t( false === strpos( $mn, 'mxb-lock' ), 'Administratoren sehen alles offen' );
// Häkchen und Fortschritt
$GLOBALS['MXT_ADMIN'] = false; $GLOBALS['MXT_META'] = array();
$mn = mxagk_menu_html(); $t( false !== strpos( $mn, '0 von 4' ) && false === strpos( $mn, 'mxb-ok' ), 'Menü ohne Abschluss: 0 von 4, kein Häkchen' );
$GLOBALS['MXT_META'][1]['mxagk_vtok'] = array( 'e1' => 1, 'e2' => 1 );
$mn = mxagk_menu_html(); $t( false !== strpos( $mn, '2 von 4' ) && 2 === substr_count( $mn, 'mxb-ok' ) && false !== strpos( $mn, '<i>✓</i>' ), 'Nach zwei Kapiteln: zwei Häkchen, 2 von 4' );
$GLOBALS['MXT_META'][1]['mxagk_vtok'] = array_fill_keys( mxagk_einstieg(), 1 );
$mn = mxagk_menu_html(); $t( false !== strpos( $mn, '4 von 4' ) && false !== strpos( $mn, 'mxb-gkd' ), 'Teil 1 komplett: grün markiert' );
$o = mxagk_html( 'einfuehrung' ); $t( false !== strpos( $o, 'agk-fin' ) && false !== strpos( $o, '4 von 4' ), 'Übersichtsseite: Häkchen und Fortschritt' );
$GLOBALS['MXT_ADMIN'] = true; $GLOBALS['MXT_META'] = array(); $gesehen();
$o = mxagk_html( 'anhang' ); $t( 2 === substr_count( $o, '<button type="button" class="on" data-m=' ) + substr_count( $o, '<button type="button" data-m=' ) && 2 === substr_count( $o, 'class="agk-vpane"' ) && 1 === substr_count( $o, 'class="agk-vpane" data-m="rt" style="display:none"' ) && 24 === substr_count( $o, 'data-f="top"' ), 'Anhang: zwei Reiter Aspekt-Inventur und Rollen-Tagebuch, nur einer offen' );
// Lebenslinie-Formular (Kapitel 4, Übung 1)
$GLOBALS['MXT_ADMIN'] = false; $GLOBALS['MXT_META'] = array();
$t( false === strpos( mxagk_html( 'e4' ), 'agk-ll-add' ), 'Übersicht: Lebenslinie-Formular erscheint, sobald die Übung dran ist' );
$GLOBALS['MXT_META'][1]['mxagk_vtok'] = array( 'e1' => 1, 'e2' => 1, 'e3' => 1, 'e4' => 1 );
$o = mxagk_html( 'e4' ); $t( false !== strpos( $o, 'agk-ll-add' ) && false !== strpos( $o, 'Gewichtung (0 bis 10)' ) && false === strpos( $o, 'Gewicht (0' ), 'Lebenslinie-Formular nach Abschluss in der Lektion' );
$o = mxagk_html( 'uebungen' ); $t( false !== strpos( $o, 'agk-ll-add' ), 'Lebenslinie-Formular auch in der Übungsübersicht' );
$GLOBALS['MXT_ADMIN'] = true; $r = $lauf( 'mxagk_ll', array( 'op' => 'add' ) ); $t( ! empty( $r['success'] ) && 1 === $r['data']['id'], 'Lebenslinie: Eintrag hinzufügen' );
$r = $lauf( 'mxagk_ll', array( 'op' => 'add' ) ); $t( 2 === $r['data']['id'], 'Lebenslinie: zweiter Eintrag' );
$lauf( 'mxagk_ll', array( 'op' => 'set', 'id' => '1', 'f' => 'a', 'v' => '7' ) ); $lauf( 'mxagk_ll', array( 'op' => 'set', 'id' => '1', 'f' => 's', 'v' => 'Umzug' ) ); $r = $lauf( 'mxagk_ll', array( 'op' => 'set', 'id' => '1', 'f' => 'g', 'v' => '14' ) );
$t( '10' === $GLOBALS['MXT_META'][1]['mxagk_ll']['e'][1]['g'] && 'Umzug' === $GLOBALS['MXT_META'][1]['mxagk_ll']['e'][1]['s'], 'Lebenslinie: Alter, Stichwort und Gewichtung (auf 0 bis 10 begrenzt) werden gespeichert' );
$r = $lauf( 'mxagk_ll', array( 'op' => 'set', 'id' => '9', 'f' => 's', 'v' => 'x' ) ); $t( empty( $r['success'] ), 'Lebenslinie: unbekannter Eintrag abgelehnt' );
if ( ! function_exists( 'mxbo_aspekte' ) ) { function mxbo_aspekte() { return array( 'Der Wütende', 'Der Ängstliche', 'Der Optimist', 'Der Pessimist', 'Der Tollpatsch', 'Der Verliebte', 'Der Streber', 'Der Clown', 'Der Schüchterne', 'Der Lügner', 'Der Helfer', 'Der Kontrollierende' ); } }
$asp = mxagk_ll_aspekte(); $t( count( $asp ) >= 12 && false !== strpos( mxagk_ll_zeile( 1, array() ), '<select data-f="asp">' ) && false !== strpos( mxagk_ll_zeile( 1, array() ), esc_attr( $asp[0] ) ), 'Lebenslinie: Aspekt als Dropdown mit den 12 Aspekten' );
$lauf( 'mxagk_ll', array( 'op' => 'set', 'id' => '1', 'f' => 'asp', 'v' => $asp[0] ) ); $t( $asp[0] === $GLOBALS['MXT_META'][1]['mxagk_ll']['e'][1]['asp'], 'Lebenslinie: gewählter Aspekt gespeichert' );
$lauf( 'mxagk_ll', array( 'op' => 'set', 'id' => '1', 'f' => 'asp', 'v' => 'Frei erfunden' ) ); $t( '' === $GLOBALS['MXT_META'][1]['mxagk_ll']['e'][1]['asp'], 'Lebenslinie: Aspekt nur aus der Liste' );
$r = $lauf( 'mxagk_ll', array( 'op' => 'set', 'id' => '1', 'f' => 'zzz', 'v' => 'x' ) ); $t( empty( $r['success'] ), 'Lebenslinie: unbekanntes Feld abgelehnt' );
$lauf( 'mxagk_ll', array( 'op' => 'sel', 'w' => 'ein', 'v' => '1' ) ); $lauf( 'mxagk_ll', array( 'op' => 'sel', 'w' => 'an', 'v' => '2' ) ); $t( '1' === $GLOBALS['MXT_META'][1]['mxagk_ll']['ein'] && '2' === $GLOBALS['MXT_META'][1]['mxagk_ll']['an'], 'Lebenslinie: Einstieg und Nur-anschauen gespeichert' );
$o = mxagk_html( 'e4' ); $t( false !== strpos( $o, 'value="Umzug"' ) && false !== strpos( $o, '{"ein":"1","an":"2"}' ), 'Lebenslinie: Stand wird beim Laden wiederhergestellt' );
$lauf( 'mxagk_ll', array( 'op' => 'del', 'id' => '1' ) ); $t( ! isset( $GLOBALS['MXT_META'][1]['mxagk_ll']['e'][1] ) && '' === $GLOBALS['MXT_META'][1]['mxagk_ll']['ein'], 'Lebenslinie: Eintrag entfernen löscht auch die Auswahl' );
$GLOBALS['MXT_ADMIN'] = true; $GLOBALS['MXT_META'] = array(); $gesehen();
// Einklappen, keine Prüfsteine mehr
$GLOBALS['MXT_ADMIN'] = false; $GLOBALS['MXT_META'] = array(); $GLOBALS['MXT_META'][1]['mxagk_vtok'] = array( 'e1' => 1, 'e2' => 1, 'e3' => 1, 'e4' => 1 );
$o = mxagk_html( 'e4' ); $t( false !== strpos( $o, '<details class="agk-fm"' ) && false !== strpos( $o, 'Meine Lebenslinie' ), 'Lebenslinie ist eingeklappt' );
$GLOBALS['MXT_ADMIN'] = true; $GLOBALS['MXT_META'] = array(); $gesehen();
$alles = mxagk_wissen(); foreach ( mxagk_reihenfolge() as $k ) { $alles .= mxagk_html( $k ); } $t( ! isset( $d['e5'] ) && false === stripos( $alles, 'prüfstein' ) && 0 === count( array_filter( array_keys( $GLOBALS['MXT_HOOKS'] ), function ( $x ) { return false !== strpos( $x, 'mxagk_ps' ); } ) ), 'Prüfsteine sind überall weg' );
// Eintragen in jeder Übung (allgemeines Formular mit Datum und Verlauf)
$GLOBALS['MXT_ADMIN'] = true; $GLOBALS['MXT_META'] = array();
$fe = mxagk_ue_felder( array( 'Schließ kurz die Augen.', 'Wo spürst du etwas? Beschreib es in einfachen Worten.', 'Wie stark ist es, 0 bis 10?', 'Atme drei Mal ein und aus.', 'Der Identifikation. Das Ego wählt aus.' ) );
$t( 2 === count( $fe ) && 2 === $fe[0]['i'] && 3 === $fe[1]['i'] && $fe[1]['n'] && ! $fe[0]['n'], 'Übung: Felder nur für Schritte, in denen etwas benannt, beschrieben oder bewertet wird' );
$t( array() === mxagk_ue_felder( array( 'Nimm drei langsame Atemzüge.', 'Spüre die Reaktion im Körper.' ) ), 'Übung: reine Spür- und Atemschritte bekommen kein Feld' );
$o = mxagk_html( 'uebungen' ); $t( substr_count( $o, 'agk-ue-box' ) >= 40 && false !== strpos( $o, 'Übung als Formular zum Eintragen' ), 'Übungsübersicht: viele Übungen mit Eintragsformular' );
$t( false === strpos( $o, '<details class="agk-fm agk-ue-box" open' ), 'Eintragsformulare sind eingeklappt' );
$sc = array( 'Beschreib, wo du es spürst.', 'Wie stark ist es, 0 bis 10?' ); $id = mxagk_ue_id( 'm1', $sc );
$fj = function ( $n, $tx ) { return json_encode( array( array( 'i' => 1, 'l' => 'Beschreib', 't' => $tx, 'n' => '' ), array( 'i' => 2, 'l' => 'Wie stark', 't' => '', 'n' => (string) $n ) ) ); };
$r = $lauf( 'mxagk_ue', array( 'op' => 'add', 'id' => $id, 'd' => gmdate( 'Y-m-d' ), 'f' => $fj( 7, 'Enge in der Brust' ) ) ); $t( ! empty( $r['success'] ) && false !== strpos( $r['data']['html'], 'Enge in der Brust' ), 'Übung: Eintrag mit Datum speichern' );
$r = $lauf( 'mxagk_ue', array( 'op' => 'add', 'id' => $id, 'd' => gmdate( 'Y-m-d' ), 'f' => $fj( 15, 'Weniger' ) ) ); $t( false !== strpos( $r['data']['html'], 'Verlauf deiner Zahlen' ) && false !== strpos( $r['data']['html'], 'Veränderung seit dem ersten Eintrag: Schritt 2: +3' ), 'Übung: Verlauf und Veränderung, Zahl auf 0 bis 10 begrenzt' );
foreach ( array( '1999-01-01', gmdate( 'Y-m-d', time() + 5 * 86400 ), '2026-02-31', '' ) as $dd ) { $r = $lauf( 'mxagk_ue', array( 'op' => 'add', 'id' => $id, 'd' => $dd, 'f' => $fj( 5, 'Alt' ) ) ); $t( empty( $r['success'] ) && false !== strpos( (string) $r['data'], 'Datum' ), "Übung: unmögliches Datum ($dd) gibt einen Hinweis, statt still ersetzt zu werden" ); }
$vm = gmdate( 'Y-m-d', time() - 90 * 86400 ); $r = $lauf( 'mxagk_ue', array( 'op' => 'add', 'id' => $id, 'd' => $vm, 'f' => $fj( 5, 'Nachgetragen' ) ) ); $t( ! empty( $r['success'] ) && false !== strpos( $r['data']['html'], mxagk_ue_datum( $vm ) ), 'Übung: Nachtragen für früher geht' );
$r = $lauf( 'mxagk_ue', array( 'op' => 'add', 'id' => $id, 'd' => gmdate( 'Y-m-d' ), 'f' => json_encode( array( array( 'i' => 1, 'l' => 'x', 't' => '', 'n' => '' ) ) ) ) ); $t( empty( $r['success'] ), 'Übung: leerer Eintrag wird abgelehnt' );
$r = $lauf( 'mxagk_ue', array( 'op' => 'add', 'id' => '../zzz', 'd' => gmdate( 'Y-m-d' ), 'f' => $fj( 1, 'x' ) ) ); $t( empty( $r['success'] ), 'Übung: ungültige Kennung abgelehnt' );
$n0 = count( $GLOBALS['MXT_META'][1]['mxagk_ue'][ $id ] ); $lauf( 'mxagk_ue', array( 'op' => 'del', 'id' => $id, 'eid' => '1' ) ); $t( count( $GLOBALS['MXT_META'][1]['mxagk_ue'][ $id ] ) === $n0 - 1, 'Übung: Eintrag entfernen' );
preg_match_all( '#<script>(.*?)</script>#s', mxagk_ue_skript(), $mm ); file_put_contents( $argv[1] . '/ue.js', implode( "\n", $mm[1] ) ); $t( false !== strpos( $o, 'agk-ue-d' ) && false !== strpos( mxagk_ue_skript(), 'mxagkUe' ), 'Übung: Formular mit Datumsfeld, Skript einmal pro Seite' );
$GLOBALS['MXT_META'] = array(); $gesehen();
// Kapitel 1: Ausgangszahlen als Formular
$GLOBALS['MXT_ADMIN'] = true; $GLOBALS['MXT_META'] = array(); $gesehen();
$o = mxagk_html( 'e1' ); $t( false !== strpos( $o, 'agk-az-row' ) && false !== strpos( $o, 'Meine Ausgangszahlen' ) && false !== strpos( $o, '<details class="agk-fm"' ), 'Kapitel 1: Formular für die Ausgangszahlen (eingeklappt)' );
$t( 6 === substr_count( $o, 'agk-az-row' ) - substr_count( $o, '.agk-az-row' ), 'Kapitel 1: sechs Bereiche' );
$r = $lauf( 'mxagk_az', array( 'k' => 'selbstwert', 'v' => '4' ) ); $lauf( 'mxagk_az', array( 'k' => 'beziehung', 'v' => '15' ) );
$m = $GLOBALS['MXT_META'][1]['mxab_z']['start']; $t( ! empty( $r['success'] ) && 4 === $m['w']['selbstwert'] && 10 === $m['w']['beziehung'] && $m['ts'] > 0, 'Ausgangszahlen werden gespeichert (1–10 begrenzt, mit Zeitpunkt)' );
$r = $lauf( 'mxagk_az', array( 'k' => 'zzz', 'v' => '3' ) ); $t( empty( $r['success'] ), 'Ausgangszahlen: unbekannter Bereich abgelehnt' );
$lauf( 'mxagk_az', array( 'k' => 'beziehung', 'v' => '' ) ); $t( ! isset( $GLOBALS['MXT_META'][1]['mxab_z']['start']['w']['beziehung'] ), 'Ausgangszahl lässt sich wieder leeren' );
foreach ( array( 'az' => mxagk_az_html() ) as $nm => $ht ) { preg_match_all( '#<script>(.*?)</script>#s', $ht, $mm ); file_put_contents( $argv[1] . '/' . $nm . '.js', implode( "\n", $mm[1] ) ); }
$GLOBALS['MXT_META'] = array(); $gesehen();
// Meine Themen: für alle offen, Empfehlung bis Teil 1 und 2 geschafft sind
$GLOBALS['MXT_ADMIN'] = false; $GLOBALS['MXT_META'] = array();
$t( ! function_exists( 'mxagk_themen_gesperrt' ), 'Themen: keine Sperre mehr' );
$t( array( 0, 12 ) === array_map( 'intval', array_slice( mxagk_themen_stand(), 0, 2 ) ), 'Themen: Teil 1 und 2 sind 12 Lektionen' );
$GLOBALS['MXT_META'][1]['mxagk_vtok'] = array_fill_keys( array_merge( mxagk_einstieg(), mxagk_teil1() ), 1 ); $x = mxagk_themen_stand();
$t( ! mxagk_abgeschlossen() && (int) $x[0] === (int) $x[1], 'Themen: nach Teil 1 und 2 ist die Empfehlung erfüllt' ); $GLOBALS['MXT_META'] = array();
// Grundkurs für alle mit Zugang zum Mentor Portal
$GLOBALS['MXT_ADMIN'] = false; if ( ! function_exists( 'mxtf_ok' ) ) { function mxtf_ok() { return ! empty( $GLOBALS['MXT_KAEUFER'] ); } }
$GLOBALS['MXT_KAEUFER'] = false; $t( ! mxagk_ok(), 'Grundkurs: ohne Zugang zum Mentor Portal nicht freigegeben' );
$GLOBALS['MXT_KAEUFER'] = true; $t( mxagk_ok(), 'Grundkurs: für Käufer (Zugang zum Mentor Portal) freigegeben' );
$GLOBALS['MXT_ADMIN'] = true; $GLOBALS['MXT_KAEUFER'] = false; $t( mxagk_ok(), 'Grundkurs: Administratoren behalten den Zugang' );
$GLOBALS['MXT_META'] = array(); $gesehen();
echo $f ? "$f Fehler\n" : "Alle Tests bestanden\n";
exit( $f ? 1 : 0 );
