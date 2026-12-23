<?php
/**
 * Prüfung für „Meine Themen“ (freie Themenwahl, fünf Phasen, Stand, Methoden, Neuanfang). Aufruf: php tests/alma-themen-test.php
 */
if ( PHP_SAPI !== 'cli' ) { exit; }
require __DIR__ . '/bootstrap.php';
if ( ! function_exists( 'current_time' ) ) { function current_time( $t ) { return 'timestamp' === $t ? $GLOBALS['MXT_NOW'] : gmdate( 'Y-m-d', $GLOBALS['MXT_NOW'] ); } }
foreach ( array( 'wp_nonce_field' => '', 'esc_url_raw' => '' ) as $fn => $r ) { if ( ! function_exists( $fn ) ) { eval( "function $fn() { return ''; }" ); } }
foreach ( array( '71-transformation', '72c-alma-erkl', '72b-alma-basis', '72d-alma-schwer', '72f-alma-verstehen', '72-transformation-weg', '72a-wandel-flex', '72g-alma-themen' ) as $m ) { require __DIR__ . "/../modules/$m.php"; }
$fehler = array(); $zahl = 0;
function pruefe( $ok, $text ) { global $fehler, $zahl; $zahl++; if ( ! $ok ) { $fehler[] = $text; } }

$pr = mxtf_programm(); $alle = mxtf_sitzungen(); $ids = array();
foreach ( $pr as $m ) { foreach ( $m['sitzungen'] as $s ) { $ids[] = $s['id']; } }
pruefe( 16 === count( $pr ) && count( $ids ) === count( array_unique( $ids ) ), '16 Oberthemen, kein Unterthema doppelt' );
$fehlt = array(); foreach ( mxtf_themen() as $k => $b ) { if ( 'verankern' === $k ) { continue; } foreach ( array_keys( (array) ( $b[1] ?? array() ) ) as $id ) { if ( is_string( $id ) && ! in_array( $id, $ids, true ) && 'ankommen' !== $id ) { $fehlt[] = $id; } } }
pruefe( ! $fehlt, 'Kein Unterthema verloren: ' . implode( ', ', $fehlt ) );
foreach ( $pr as $m ) { pruefe( isset( $alle[ 'ober-' . $m['id'] ] ) && mxtf_thema( 'ober-' . $m['id'] ), 'Oberthema allein wählbar: ' . $m['id'] ); }

// Fünf Phasen für jedes Thema, auch in der Wiederholung und bei schweren Themen
foreach ( $alle as $id => $s ) {
	if ( ! mxth_ist( $s ) || 'werkzeug' === $s['typ'] ) { continue; }
	foreach ( array( false, true ) as $w ) { $st = mxtf_schritte( $s, $w, array( 'neu' => 'X' ) ); if ( 5 !== count( $st ) || array_column( $st, 1 ) !== mxth_phasen_namen( $s['id'] ) ) { pruefe( false, "Fünf Phasen: $id" ); } }
	foreach ( mxtf_schritte( $s, false, array() ) as $x ) { if ( '' === trim( $x[2] ) || '' === mxth_prompt( $x, $s, array() ) || preg_match( '/Sitzung|Lektion/u', $x[2] ) ) { pruefe( false, "Frage und Auftrag je Phase: $id " . $x[0] ); } }
}
$v = $alle['vergleichen']; $st = mxtf_schritte( $v, false, array() );
pruefe( false !== strpos( mxth_prompt( $st[2], $v, array() ), 'Ein bis drei Methoden' ) && false !== strpos( mxth_prompt( $st[2], $v, array() ), mxtf_werkzeugkasten() ), 'Auflösen: Werkzeugkasten, ein bis drei Methoden, wechseln' );
pruefe( false === strpos( mxth_prompt( $st[0], $v, array() ), mxtf_werkzeugkasten() ), 'Werkzeugkasten nur beim Auflösen' );
$gw = $alle['gewalt']; $sg = mxtf_schritte( $gw, false, array() );
pruefe( false !== strpos( mxth_prompt( $sg[2], $gw, array() ), 'DOSIERUNG' ) && false !== strpos( mxth_prompt( $sg[0], $gw, array() ), 'HALT ZUERST' ), 'Schwere Themen: erst Halt, dann kleine Dosen' );
$pa = $alle['panik-erstarrung']; $sp = mxtf_schritte( $pa, false, array() );
pruefe( false !== strpos( mxth_prompt( $sp[2], $pa, array() ), 'NUR KÖRPERMETHODEN' ) && false === strpos( mxth_prompt( $sp[1], $pa, array() ), 'woher sie ihn kennt' ), 'Panik: nur Körper, keine Geschichte' );

// Zahl vorher und nachher
$t = "Danke dir.\n[ZAHL:0]"; pruefe( 0 === mxth_zahl( $t ) && 'Danke dir.' === $t, 'Null zählt, die Marke verschwindet' );
$t = "Gut.\n[ZAHL:10]\n[WEITER]"; pruefe( 10 === mxth_zahl( $t ) && false === strpos( $t, 'ZAHL' ) && false !== strpos( $t, '[WEITER]' ), 'Zehn gelesen, [WEITER] bleibt' );
$t = 'Ohne Zahl'; pruefe( null === mxth_zahl( $t ), 'Ohne Marke keine Zahl' );

// Stand: offen, in Arbeit, integriert, nachprüfen
$j = $GLOBALS['MXT_NOW']; $p = array( 'done' => array(), 'wdh' => array(), 'np' => array() );
pruefe( 'offen' === mxth_stand( 'wut', $p, array() ) && 'offen' === mxth_stand( 'wut', $p, array( 'wut' => array( 'step' => 0, 'msgs' => array( array( 'r' => 'q', 't' => 'x' ) ) ) ) ), 'Nur angesehen ist noch offen' );
pruefe( 'arbeit' === mxth_stand( 'wut', $p, array( 'wut' => array( 'step' => 0, 'gest' => 1, 'msgs' => array() ) ) ), 'Begonnen ist in Arbeit' );
$p['done']['wut'] = array( 'geloest' => false, 'ts' => $j ); pruefe( 'arbeit' === mxth_stand( 'wut', $p, array() ), 'Noch eine Runde bleibt in Arbeit' );
$p['done']['wut'] = array( 'geloest' => true, 'ts' => $j, 'bv' => 8, 'bn' => 2 ); $p['np']['wut'] = $j + 99; pruefe( 'integriert' === mxth_stand( 'wut', $p, array() ), 'Gelöst ist integriert' );
$p['np']['wut'] = $j - 1; pruefe( 'pruefen' === mxth_stand( 'wut', $p, array() ), 'Fällige Nachprüfung wird gezeigt' );
update_user_meta( 1, 'mxtf_prog', $p ); $n = mxtf_naechste(); pruefe( $n && 'wut' === $n[0]['id'] && true === $n[1], 'Fällige Nachprüfung kommt von selbst' );
$h = mxth_html(); pruefe( false !== strpos( $h, '8 → 2' ) && false !== strpos( $h, 'mxth-o' ) && ! preg_match( '/von 114|Sitzung \d/u', $h ), 'Seite: Auswahl, Zahlen vorher und nachher, keine Nummern' );
delete_user_meta( 1, 'mxtf_prog' ); pruefe( null === mxtf_naechste(), 'Nichts begonnen: es wird nichts vorgegeben' );

// Festgehalten statt Formular
$GLOBALS['MXT_META'][1]['mxtf_eigen'] = array( 'eigen-abc123' => 'Mein Umgang mit Ärger' );
$e = mxtf_sitzungen()['eigen-abc123'] ?? null; pruefe( $e && mxth_ist( $e ) && 5 === count( mxtf_schritte( $e, false, array() ) ), 'Eigenes Thema läuft durch die fünf Phasen' );
pruefe( false !== strpos( mxth_html(), 'Mein Umgang mit Ärger' ), 'Eigenes Thema steht in der Auswahl' );
$leer = mxth_eintraege_html( $alle['wut'] ); pruefe( false === strpos( $leer, '<textarea' ) && false !== strpos( $leer, 'nichts selbst ausfüllen' ), 'Noch leer: Hinweis statt Formular' );
$GLOBALS['MXT_META'][1]['mxtf_d'] = array( array( 'id' => 'a1', 't' => 'wut', 'ts' => $j, 'bv' => 8, 'bn' => 2, 'f' => mxth_faden_felder( array(), array( 'SATZ' => '„Ich darf nicht wütend sein“', 'WAHR' => 'Freunde blieben trotzdem', 'FREI' => 'Wut schützt mich' ) ) ), array( 'id' => 'a2', 't' => 'vergleichen', 'ts' => $j, 'f' => array( 'sit' => 'Anderes Thema' ) ) );
$u = mxth_eintraege_html( $alle['wut'] ); $o = mxth_eintraege_html( $alle['ober-gefuehle'] );
foreach ( array( $u, $o ) as $x ) { pruefe( false !== strpos( $x, 'Ich darf nicht wütend sein' ) && false !== strpos( $x, 'Freunde blieben trotzdem' ) && false !== strpos( $x, 'Wut schützt mich' ) && false !== strpos( $x, '8 → 2' ) && false === strpos( $x, 'Anderes Thema' ), 'Eintrag steht beim Unterthema und beim Oberthema, nichts Fremdes' ); }
$GLOBALS['MXT_META'][1] = array(); pruefe( ! isset( mxtf_sitzungen()['eigen-abc123'] ), 'Gelöschtes eigenes Thema ist sofort weg' );
pruefe( false !== strpos( mxth_frei_prompt(), mxtf_werkzeugkasten() ) && false !== strpos( file_get_contents( __DIR__ . '/../modules/71-transformation.php' ), 'mxth_frei_prompt()' ), 'Freies Gespräch hat den Werkzeugkasten' );

// Werkzeuge: Sammeln im Gespräch statt Formular
if ( ! function_exists( 'sanitize_textarea_field' ) ) { function sanitize_textarea_field( $s ) { return trim( strip_tags( (string) $s ) ); } }
$GLOBALS['KI'] = array( false, '' ); if ( ! function_exists( 'mxw_claude' ) ) { function mxw_claude( $s ) { $GLOBALS['KI_S'] = $s; return $GLOBALS['KI']; } }
$alle = mxtf_sitzungen(); foreach ( array_diff( array_keys( mxtf_werkzeuge() ), array( 'ankommen' ) ) as $id ) {
	$s = $alle[ $id ] ?? null; $st = $s ? mxtf_schritte( $s, false, array() ) : array(); $pw = $s ? mxth_prompt( $st[0], $s, array() ) : ''; $ok = $s && 'werkzeug' === $s['typ'] && 1 === count( $st );
	foreach ( mxtf_felder_fuer( $id ) as $fx ) { $ok = $ok && false !== strpos( $pw, $fx[0] ); } pruefe( $ok, "Werkzeug $id: ein Gespräch, Alma fragt alle Felder" );
}
$sx = $alle['staerken']; $z = array( 'msgs' => array( array( 'r' => 'u', 't' => 'Freunde sagen, ich höre gut zu' ) ) );
pruefe( false === mxth_werkzeug_bauen( $sx, $z ), 'KI nicht erreichbar: nichts wird festgehalten, das Gespräch bleibt' );
$GLOBALS['KI'] = array( true, 'Hier: {"sit":"Ich höre gut zu","gef":["Ordnen","Planen"],"fremd":"weg"}' ); $fx = mxth_werkzeug_bauen( $sx, $z );
pruefe( array( 'sit' => 'Ich höre gut zu', 'gef' => "Ordnen\nPlanen" ) === $fx, 'Antworten landen in den richtigen Feldern, Fremdes nicht' );
$GLOBALS['KI'] = array( true, '{"wert":"12 von 10"}' ); pruefe( array( 'wert' => '10' ) === mxth_werkzeug_bauen( $alle['mini'], $z ), 'Selbstwert bleibt zwischen 1 und 10' );
$GLOBALS['MXT_META'][1]['mxtf_d'] = array( array( 'id' => 'v1', 't' => 'andere-version', 'ts' => $j, 'f' => array( 'sit' => 'Sie mag sich', 'neu' => 'Ich bin frei' ) ) );
$GLOBALS['KI'] = array( true, '{"sit":"","neu":"Ich bin ganz frei"}' ); pruefe( array( 'sit' => 'Sie mag sich', 'neu' => 'Ich bin ganz frei' ) === mxth_werkzeug_bauen( $alle['andere-version'], $z ), 'Andere Version wird ergänzt, nichts geht verloren' );
pruefe( 'gesammelt' === mxth_stand( 'andere-version' ) && 0 === mxth_zahlen()['integriert'], 'Gesammeltes zählt nicht als integriertes Thema' );
$hw = mxth_eintraege_html( $alle['andere-version'] ); pruefe( false !== strpos( $hw, 'Wie denkt sie über sich selbst?' ) && false !== strpos( $hw, 'Ich bin frei' ), 'Liste zeigt die Felder des Werkzeugs' );
$GLOBALS['MXT_META'][1] = array();
pruefe( false === strpos( file_get_contents( __DIR__ . '/../modules/71-transformation.php' ), 'mxtf_save\'' ), 'Kein Formular zum Selbstausfüllen mehr' );
$GLOBALS['MXT_META'][1]['mxtf_eigen'] = array( 'eigen-x' => 'Privat' ); pruefe( ! mxav_gilt( mxtf_sitzungen()['eigen-x'] ), 'Eigene Themen bekommen keine gespeicherte Erklärung für alle' ); $GLOBALS['MXT_META'][1] = array();

// Methoden
$c = 0; foreach ( mxth_methoden() as $g ) { $c += count( $g[3] ); } pruefe( 66 === $c && 8 === count( mxth_methoden() ), '66 Methoden in 8 Gruppen' );
pruefe( 66 === substr_count( mxth_methoden_html(), '<div><b>' ) && 8 === substr_count( mxth_methoden_html( 'koerper' ), '<div><b>' ), 'Reiter Methoden: alle oder eine Gruppe' );

// Neuanfang rührt fremde Bereiche nicht an
foreach ( array( false, true ) as $w ) { foreach ( mxth_neu_schluessel( $w ) as $k ) { pruefe( ! preg_match( '/^(mxagk|mxab_z|mxsw_lebenslinie|mxen_wsatz|mxen_satz|mxdk|mxtb|mxbo)/', $k ), "Neuanfang lässt $k aus" ); } }
pruefe( in_array( 'mxtf_sess', mxth_neu_schluessel(), true ) && ! in_array( 'mxen_d', mxth_neu_schluessel(), true ) && in_array( 'mxen_d', mxth_neu_schluessel( true ), true ), 'Sätze und Stärken nur mit Haken' );
$GLOBALS['MXT_ADMIN'] = false; pruefe( '' === mxth_neu_html(), 'Neuanfang nur für die Leitung sichtbar' );

// Seit 1.986.0: eine Phase zählt erst, wenn darin etwas geschrieben wurde; Hilfe in akuter Gefahr
$sg = array( array( 'r' => 's', 't' => 'Phase 1' ), array( 'r' => 'q', 't' => 'Frage' ) );
pruefe( ! mxtf_s_geschrieben( array( 'msgs' => $sg ) ), 'Phase ohne eigenes Wort lässt sich nicht abschließen' );
$sg[] = array( 'r' => 'u', 't' => 'Ja' ); $sg[] = array( 'r' => 'a', 't' => 'Gut' ); pruefe( mxtf_s_geschrieben( array( 'msgs' => $sg ) ), 'Mit einem Satz geht es weiter' );
$sg[] = array( 'r' => 's', 't' => 'Phase 2' ); $sg[] = array( 'r' => 'q', 't' => 'Frage' ); pruefe( ! mxtf_s_geschrieben( array( 'msgs' => $sg ) ), 'Jede neue Phase braucht wieder ein eigenes Wort' );

// Seit 1.987.0: Schweres, Trauer, Gutes und Satzanfänge bekommen den passenden Ablauf
$al = mxtf_sitzungen(); $tx = function ( $id ) use ( $al ) { return implode( "\n", array_column( mxtf_schritte( $al[ $id ], false, array() ), 2 ) ); };
$os = $tx( 'ober-schwer' ); pruefe( mxsw_ist_schwer( 'ober-schwer' ) && false !== strpos( $os, 'sicheren Halt' ) && false !== strpos( $os, 'ohne Details' ) && false === strpos( $os, 'Was ist passiert' ), 'Schwere Erfahrungen ohne Unterthema: behutsamer Ablauf' );
$pt = mxth_prompt( mxtf_schritte( $al['ober-schwer'], false, array() )[0], $al['ober-schwer'], array() ) . mxth_prompt( mxtf_schritte( $al['ober-schwer'], false, array() )[1], $al['ober-schwer'], array() ); pruefe( false !== strpos( $pt, 'HALT ZUERST' ) && false !== strpos( $pt, 'DOSIERUNG' ), 'Alma bekommt dort Halt und Dosierung als Auftrag' );
foreach ( array( 'verlust-tod', 'geburt-frueh', 'trauer' ) as $k ) { $x = $tx( $k ); pruefe( false === strpos( $x, 'lösen wir es auf' ) && false === strpos( $x, 'erwischt' ) && false !== strpos( $x, 'Raum' ), "Trauer bekommt Raum: $k" ); }
pruefe( false !== strpos( $tx( 'wut' ), 'lösen wir es auf' ), 'Andere Themen lösen weiter auf' );
$ov = $tx( 'ober-vertrauen' ); pruefe( 'positiv' === $al['ober-vertrauen']['typ'] && false === strpos( $ov, 'belastet' ) && false !== strpos( $ov, 'Wie stark glaubst du' ), 'Vertrauen als Ganzes fragt nicht nach Belastung' );
foreach ( $al as $k => $s ) { if ( ! in_array( $s['typ'], array( 'sitzung', 'positiv' ), true ) ) { continue; } $x = mxtf_schritte( $s, false, array() )[0][2]; pruefe( false === strpos( $x, 'Was davon' ) && false === strpos( $x, 'Alma findet' ) && false === strpos( $x, '?.' ) && ! preg_match( '/Frage zum Einstieg: „[^“]*…/u', $x ), "Einstieg passt: $k" ); }
foreach ( mxtf_programm() as $m ) { $ids = array_column( $m['sitzungen'], 'id' ); if ( in_array( 'ueber-welt', $ids, true ) ) { pruefe( 'glauben' === $m['id'], 'Über die Welt steht bei den Sätzen' ); } }

pruefe( false !== strpos( mxth_leiste( 2, false, 'trauer' ), 'Raum geben' ) && false === strpos( mxth_leiste( 2, false, 'trauer' ), 'Auflösen' ) && false !== strpos( mxth_leiste( 2, false, 'wut' ), 'Auflösen' ), 'Trauer: Phase heißt Raum geben, sonst Auflösen' );
if ( $fehler ) { echo 'FEHLER (' . count( $fehler ) . " von $zahl):\n - " . implode( "\n - ", $fehler ) . "\n"; exit( 1 ); }
echo "ALLES OK (Alma Themen, $zahl Prüfungen)\n";
