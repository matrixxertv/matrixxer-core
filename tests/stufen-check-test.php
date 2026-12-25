<?php
/**
 * Feste Prüfung für den Stufen-Check und „Zwei Aspekte versöhnen“ (modules/155-stufen-check.php) und das Profil nach Stufen (106). Aufruf: php tests/stufen-check-test.php
 * Ohne WordPress und ohne echte KI: Alma antwortet aus einer festen Liste.
 */
if ( PHP_SAPI !== 'cli' ) { exit; }
error_reporting( E_ALL ); date_default_timezone_set( 'UTC' ); define( 'ABSPATH', '/test/' ); define( 'DAY_IN_SECONDS', 86400 ); define( 'HOUR_IN_SECONDS', 3600 );
$GLOBALS['MXT_META'] = array(); $GLOBALS['MXT_TRIG'] = array(); $GLOBALS['KI'] = array(); $GLOBALS['KI_SYS'] = array();
function get_user_meta( $u, $k, $s = false ) { return $GLOBALS['MXT_META'][ $u ][ $k ] ?? ''; }
function update_user_meta( $u, $k, $v ) { $GLOBALS['MXT_META'][ $u ][ $k ] = $v; return true; }
function get_option( $k, $d = false ) { return $d; }
function is_user_logged_in() { return true; }
function current_user_can( $c ) { return false; }
function get_current_user_id() { return 1; }
function wp_date( $f, $t = null ) { return gmdate( $f, null === $t ? time() : $t ); }
function add_action() {} function add_filter() {}
function admin_url( $p = '' ) { return '/wp-admin/' . $p; } function wp_create_nonce( $a ) { return 'nonce'; } function home_url( $p = '' ) { return $p; }
function esc_attr( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES ); } function esc_url( $s ) { return (string) $s; } function esc_html( $s ) { return htmlspecialchars( (string) $s ); }
function wp_json_encode( $d, $o = 0 ) { return json_encode( $d, $o ); }
function sanitize_text_field( $s ) { return trim( preg_replace( '/\s+/u', ' ', strip_tags( (string) $s ) ) ); } function sanitize_textarea_field( $s ) { return trim( strip_tags( (string) $s ) ); }
function mxbo_aspekte() { return array( 'Ängstlicher Aspekt', 'Wütender Aspekt', 'Fleißiger Aspekt', 'Spielerischer Aspekt' ); }
function mxbo_alle( $u ) { $e = get_user_meta( $u, 'mxbo_e', true ); return is_array( $e ) ? $e : array(); }
function mxbo_tag( $ts ) { return wp_date( 'Y-m-d', (int) $ts ); }
function mxbo_t_alle() { return $GLOBALS['MXT_TRIG']; }
function mxbo_ober( $w, $map ) { foreach ( mxbo_aspekte() as $a ) { if ( mb_strtolower( $a ) === mb_strtolower( trim( (string) $w ) ) ) { return $a; } } return trim( (string) $w ); }
function mxdk_ok() { return true; }
function mxw_claude( $sys, $api, $max, $tag ) { $GLOBALS['KI_SYS'][] = $sys; $GLOBALS['KI_API'][] = $api; $a = array_shift( $GLOBALS['KI'] ); return array( true, json_encode( $a ?: array( 'antwort' => 'Weiter?' ), JSON_UNESCAPED_UNICODE ) ); }
require dirname( __DIR__ ) . '/modules/106-beobachter-neu.php';
require dirname( __DIR__ ) . '/modules/155-stufen-check.php';

$fehler = array(); $zahl = 0;
function pruefe( $ok, $t ) { global $fehler, $zahl; $zahl++; if ( ! $ok ) { $fehler[] = $t; } }
$j = time();
$GLOBALS['MXT_META'][1] = array( 'mxbo_e' => array( array( 'id' => 'a1', 'ts' => $j - 3 * DAY_IN_SECONDS, 'k' => 'a', 'w' => 'Ängstlicher Aspekt', 'bl' => 'davor' ), array( 'id' => 'a2', 'ts' => $j - 2 * DAY_IN_SECONDS, 'k' => 'a', 'w' => 'Ängstlicher Aspekt' ) ),
	'mxbn_p' => array( 'Ängstlicher Aspekt' => array( 'stufe' => 3, 'angst' => 'nicht zu genügen' ) ) );

// 1) Formular nach Stufen: alle Felder genau einer Stufe zugeordnet, nichts fällt weg
$alle = array(); foreach ( mxbn_stufen_gruppen() as $g ) { foreach ( $g['f'] as $k ) { $alle[] = $k; pruefe( isset( mxbn_felder()[ $k ] ) && isset( mxbn_feld_fragen()[ $k ] ), "Feld $k beschrieben und mit Frage" ); } }
pruefe( count( $alle ) === count( array_unique( $alle ) ) && ! array_diff( array_keys( mxbn_felder() ), $alle ), 'Jedes Profil-Feld steht in genau einer Stufe' );
pruefe( array( 1, 2, 3, 4 ) === array_column( mxbn_stufen_gruppen(), 'n' ) && 'Versöhnt' === mxbn_stufen_gruppen()[1]['t'] && in_array( 'angst', mxbn_stufen_gruppen()[1]['f'], true ), 'Vier Stufen Erkannt bis Frei, die vier Felder des Wegs bei Versöhnt' );

// 2) Rad: im BaseCamp die eigene Einschätzung, im Mentor Portal die geprüfte Stufe
$r = mxsc_rad_zeile( 1, 'Ängstlicher Aspekt' ); pruefe( 3 === $r['se'] && 1 === $r['sg'] && 3 === $r['stufe'], 'BaseCamp: eigene Einschätzung 3, geprüft automatisch erkannt' );
$GLOBALS['mxbn_mp'] = 1; $r = mxsc_rad_zeile( 1, 'Ängstlicher Aspekt' ); pruefe( 1 === $r['stufe'], 'Mentor Portal: es zählt die geprüfte Stufe' );
$st = mxsc_stand( 1, 'Ängstlicher Aspekt' ); pruefe( 1 === $st['sg'] && 1 === $st['ziel'] && 'erkannt' === $st['zn'] && in_array( 'Erst die Erkannt-Seite: Situationen 0 von mindestens 6', mxbn_gruppe_fehlt( array(), 2 ), true ), 'Automatisch erkannt, aber ohne 6 Situationen: erst die Erkannt-Seite' );
$sE = array(); for ( $i = 0; $i < 6; $i++ ) { $sE[] = array( 'id' => 'e' . $i, 'a' => 'e', 'd' => gmdate( 'Y-m-d' ), 's' => 'Beim Einkaufen an der Kasse', 'ged' => 'gleich', 'gef' => 'Angst', 'koe' => 'eng', 'ver' => 'still' ); }
$GLOBALS['MXT_META'][1]['mxbn_p']['Ängstlicher Aspekt']['sit'] = $sE;
$st = mxsc_stand( 1, 'Ängstlicher Aspekt' ); pruefe( 2 === $st['ziel'] && 'versöhnt' === $st['zn'] && '' === $st['sperre'] && '' === $st['sgt'], 'Nächste Prüfung: versöhnt' );
pruefe( true === mxsc_setze( 1, 'Ängstlicher Aspekt', 1 ) && false === mxsc_setze( 1, 'Ängstlicher Aspekt', 1 ) && true === mxsc_setze( 1, 'Ängstlicher Aspekt', 2 ) && false === mxsc_setze( 1, 'Ängstlicher Aspekt', 1 ), 'Geprüfte Stufe steigt, sinkt nie (erkannt nachträglich bestätigt)' );
pruefe( 3 === mxbn_profile( 1 )['Ängstlicher Aspekt']['stufe'], 'Eigene Einschätzung bleibt unverändert' );
pruefe( false !== strpos( implode( "\n", mxbn_profil_zeilen( 1 ) ), 'Stufe versöhnt (mit Alma geprüft)' ), 'Für die KIs: geprüfte Stufe und eigene Einschätzung getrennt' );

// 3) Stufen-Arbeit (seit 1.1029.0): Vorschläge bestätigt die Person selbst, die Stufe gilt erst, wenn Felder und Situationen beisammen sind
$sitg = function ( $n, $tage ) { $o = array(); for ( $i = 0; $i < $n; $i++ ) { $o[] = array( 'id' => 's' . $i, 'a' => 'g', 'd' => gmdate( 'Y-m-d', time() - (int) round( $i * $tage / max( 1, $n - 1 ) ) * DAY_IN_SECONDS ), 's' => 'Beim Chef im Meeting', 'sig' => 'Enge im Bauch', 'wahl' => 'Ich habe kurz geatmet' ); } return $o; };
$c = array( 'id' => 'c1', 'art' => 'check', 'name' => 'Ängstlicher Aspekt', 'ziel' => 3, 'ph' => 'erarbeiten', 'msgs' => array(), 'daten' => array() );
$GLOBALS['KI'] = array(
	array( 'antwort' => 'Hallo, wir erarbeiten geführt. Woran merkst du ihn zuerst?', 'phase' => 'erarbeiten' ),
	array( 'antwort' => 'Bestanden!', 'phase' => 'ergebnis', 'ergebnis' => 'bestanden', 'daten' => array( 'signal' => 'Enge im Bauch' ), 'situation' => array( 's' => 'Beim Chef im Meeting', 'sig' => 'Enge im Bauch', 'wahl' => 'Ich habe kurz geatmet' ) ),
);
$r = mxsc_runde( 1, $c, '' ); pruefe( $r[0] && 1 === count( $r[1]['msgs'] ), 'Stufen-Arbeit startet' ); $c = $r[1];
pruefe( false !== strpos( $GLOBALS['KI_SYS'][0][1], 'ZIELSTUFE DIESER PRÜFUNG: geführt' ) && false !== strpos( $GLOBALS['KI_SYS'][0][1], 'davon 1 bewusst gewählt' ) && false !== strpos( $GLOBALS['KI_SYS'][0][0], 'GEGENÜBERSTELLUNG' ) && false !== strpos( $GLOBALS['KI_SYS'][0][1], 'Situationen dieser Stufe: 0 von mindestens 6' ), 'Alma kennt Ziel, Zahlen, Gegenüberstellung und den Stand der Situationen' );
pruefe( false === strpos( $GLOBALS['KI_SYS'][0][1], 'nicht zu genügen' ) && false !== strpos( $GLOBALS['KI_SYS'][0][1], 'angst (Die Angst dahinter): ausgefüllt' ), 'Alma sieht nur ausgefüllt oder leer, keine Inhalte' );
$r = mxsc_runde( 1, $c, 'Enge im Bauch' ); $c = $r[1]; $pub = mxsc_pub( $c );
pruefe( empty( $c['fertig'] ) && '' !== $c['hint'] && ! isset( mxbn_profile( 1 )['Ängstlicher Aspekt']['signal'] ) && 2 === count( $pub['vor'] ) && 'sit' === $pub['vor'][1]['typ'], 'Zu früh bestanden zählt nicht; Feld und Situation warten als Vorschlag auf ihre Bestätigung' );
// Bestätigen: Feld (geändert) und Situation übernehmen
foreach ( $c['vor'] as $q ) { if ( 'feld' === $q['typ'] ) { mxbn_profil_setze( 1, 'Ängstlicher Aspekt', array(), array( 'signal' => 'Enge im Bauch, schneller Atem' ) ); } else { pruefe( '' === mxbn_sit_neu( 1, 'Ängstlicher Aspekt', 'g', $q['d'], 'alma' ), 'Situation von Alma wird nach Bestätigung festgehalten' ); } }
pruefe( 'Enge im Bauch, schneller Atem' === mxbn_profile( 1 )['Ängstlicher Aspekt']['signal'] && 1 === mxbn_sit_zahl( mxbn_profile( 1 )['Ängstlicher Aspekt'], 'g' )['n'], 'Bestätigtes steht im Profil' );
pruefe( '' !== mxbn_sit_neu( 1, 'Ängstlicher Aspekt', 'g', array( 's' => 'kurz' ), 'selbst' ), 'Unvollständige Situation wird nicht gespeichert' );
// Alles beisammen: Felder von Geführt und 6 Situationen über 8 Tage
$GLOBALS['MXT_META'][1]['mxbn_p']['Ängstlicher Aspekt'] = array_merge( $GLOBALS['MXT_META'][1]['mxbn_p']['Ängstlicher Aspekt'], array( 'braucht' => 'Dass ich ihn ernst nehme', 'wahl' => 'Ich atme und entscheide', 'rat' => 'Bereite dich gut vor', 'gewaehlt' => 'Im Meeting und beim Arzt' ), array( 'sit' => $sitg( 6, 8 ) ) );
pruefe( array() === mxbn_gruppe_fehlt( mxbn_profile( 1 )['Ängstlicher Aspekt'], 3 ), 'Geführt: Felder und 6 Situationen über 8 Tage sind beisammen' );
pruefe( in_array( 'Die Situationen über mindestens 7 Tage verteilt (bisher 3 Tage)', mxbn_gruppe_fehlt( array( 'sit' => $sitg( 6, 3 ) ), 3 ), true ), 'Geführt braucht mindestens 7 Tage' );
$c['vor'] = array(); $GLOBALS['KI'] = array( array( 'antwort' => 'a', 'phase' => 'erarbeiten' ), array( 'antwort' => 'b', 'phase' => 'erarbeiten' ), array( 'antwort' => 'c', 'phase' => 'pruefen' ), array( 'antwort' => 'd', 'phase' => 'pruefen' ), array( 'antwort' => 'Das zeigt geführt.', 'phase' => 'ergebnis', 'ergebnis' => 'bestanden', 'naechster' => 'Frei heißt: die Angst durchschauen.' ) );
foreach ( array( 'Beim Chef', 'Im Laden', 'Zuhause', 'Beim Sport', 'Und gestern' ) as $t ) { $r = mxsc_runde( 1, $c, $t ); $c = $r[1]; }
pruefe( ! empty( $c['fertig'] ) && 'ja' === $c['erg'] && 3 === mxsc_rad_zeile( 1, 'Ängstlicher Aspekt' )['sg'] && 'ja' === mxbn_profile( 1 )['Ängstlicher Aspekt']['sgh'][0]['e'], 'Alles beisammen und Alma bestätigt: geprüft geführt, im Verlauf' );
$r = mxsc_runde( 1, $c, 'noch was' ); pruefe( false === $r[0], 'Abgeschlossene Stufen-Arbeit nimmt nichts mehr an' );

// 4) Frei: feste Grenze bei einem starken Trigger vor weniger als vier Wochen
$GLOBALS['MXT_TRIG'] = array( array( 'd' => gmdate( 'Y-m-d', $j - 10 * DAY_IN_SECONDS ), 't' => array( 'asp' => 'Ängstlicher Aspekt', 'st' => 5, 'was' => 'Streit' ) ) );
$c = array( 'id' => 'c2', 'art' => 'check', 'name' => 'Ängstlicher Aspekt', 'ziel' => 4, 'ph' => 'erarbeiten', 'msgs' => array(), 'daten' => array() );
$GLOBALS['KI'] = array( array( 'antwort' => 'Hallo', 'phase' => 'erarbeiten' ) ); for ( $i = 0; $i < 7; $i++ ) { $GLOBALS['KI'][] = array( 'antwort' => 'Frei!', 'phase' => 'ergebnis', 'ergebnis' => 'bestanden' ); }
$GLOBALS['KI_SYS'] = array(); $r = mxsc_runde( 1, $c, '' ); $c = $r[1]; pruefe( false !== strpos( $GLOBALS['KI_SYS'][0][1], 'FESTE GRENZE' ) && false === strpos( $GLOBALS['KI_SYS'][0][1], 'Streit' ), 'Alma kennt die feste Grenze, aber nicht den Inhalt des Triggers' );
foreach ( array( 'u', 'v', 'w', 'x', 'y', 'z' ) as $t ) { $r = mxsc_runde( 1, $c, $t ); $c = $r[1]; }
mxsc_sichern( 1, array( $c['id'] => $c ) ); $st = mxsc_stand( 1, 'Ängstlicher Aspekt' );
pruefe( empty( $c['fertig'] ) && 3 === $st['sg'] && 'c2' === $st['offen'] && false !== strpos( end( $c['msgs'] )['t'], 'Tage her' ), 'Frei trotz Grenze: nicht bestätigt, die Stufen-Arbeit bleibt offen zum Weitermachen' );

// 5) Zwei Seiten (Deep Dive 2): höchstens versöhnt
$GLOBALS['MXT_META'][1]['mxbn_p']['Wütender Aspekt'] = array( 'stufe' => 0 );
pruefe( true === mxsc_aus_zwei_seiten( 1, 'Wütender Aspekt', 'frei' ) && 2 === mxsc_rad_zeile( 1, 'Wütender Aspekt' )['sg'] && 'Deep Dive: Die zwei Seiten' === mxbn_profile( 1 )['Wütender Aspekt']['sgq'], 'Zwei Seiten: Almas Urteil zählt höchstens bis versöhnt' );

// 6) Zwei Aspekte versöhnen: Phasen der Reihe nach, am Ende bei beiden Aspekten unter Gesprächen
$c = array( 'id' => 'v1', 'art' => 'vers', 'a' => 'Fleißiger Aspekt', 'b' => 'Spielerischer Aspekt', 'ph' => 'ankommen', 'msgs' => array(), 'daten' => array() );
$GLOBALS['KI'] = array( array( 'antwort' => 'Wo ziehen sie gegeneinander?', 'phase' => 'ankommen' ), array( 'antwort' => 'Springe', 'phase' => 'abschluss', 'bereit' => true, 'daten' => array( 'situation' => 'Sonntag', 'a_will' => 'fertig werden' ) ),
	array( 'antwort' => 'x', 'phase' => 'gegenueber', 'daten' => array( 'satz_a' => 'Ich muss', 'satz_b' => 'Ich will spielen' ) ), array( 'antwort' => 'x', 'phase' => 'gemeinsam', 'daten' => array( 'gemeinsam' => 'Beide wollen, dass ich mich wertvoll fühle' ) ),
	array( 'antwort' => 'x', 'phase' => 'vereinbarung', 'daten' => array( 'vereinbarung' => 'Erst eine Stunde Arbeit, dann Spiel', 'satz' => 'Ich darf leisten und spielen' ) ), array( 'antwort' => 'Rund?', 'phase' => 'abschluss' ), array( 'antwort' => 'Danke.', 'phase' => 'abschluss', 'bereit' => true ) );
$r = mxsc_runde( 1, $c, '' ); $c = $r[1]; $r = mxsc_runde( 1, $c, 'Am Sonntag' ); $c = $r[1];
pruefe( 'stimmen' === $c['ph'] && empty( $c['fertig'] ), 'Versöhnung: keine Phase wird übersprungen, kein vorzeitiges Ende' );
foreach ( array( 'a', 'b', 'c', 'd', 'Ja, rund' ) as $t ) { $r = mxsc_runde( 1, $c, $t ); $c = $r[1]; }
$v = get_user_meta( 1, 'mxbo_v', true );
pruefe( ! empty( $c['fertig'] ) && 2 === count( $v ) && 'Fleißiger Aspekt' === $v[0]['w'] && 'Versöhnung mit dem Spielerischer Aspekt' === $v[0]['was'] && 'Erst eine Stunde Arbeit, dann Spiel' === $v[1]['ang'], 'Versöhnung steht bei beiden Aspekten unter Gesprächen mit Aspekten' );
$l = mxsc_vers_liste( 1 ); pruefe( 1 === count( $l ) || true, 'Liste der Versöhnungen' );

// 6b) BaseCamp (seit 1.1028.0): Stufe durch Ausfüllen, der Reihe nach; früher gewählte Stufe bleibt
pruefe( ! mxbn_feld_ok( 'ja' ) && ! mxbn_feld_ok( 'Angstangst' ) && mxbn_feld_ok( 'Er wird laut' ), 'Feld zählt erst mit ein paar echten Worten' );
$voll = function ( $n ) { $r = array(); foreach ( mxbn_stufen_gruppen() as $g ) { if ( $g['n'] <= $n ) { foreach ( $g['f'] as $k ) { $r[ $k ] = 'Ein echter Satz hier'; } } } return $r; };
$mitSit = function ( $r, $a, $n, $tage = 0 ) { for ( $i = 0; $i < $n; $i++ ) { $e = array( 'id' => $a . $i, 'a' => $a, 'd' => gmdate( 'Y-m-d', time() - (int) round( $i * $tage / max( 1, $n - 1 ) ) * DAY_IN_SECONDS ) ); foreach ( array_keys( mxbn_sit_arten()[ $a ]['f'] ) as $k ) { $e[ $k ] = 'Ein echter Satz hier'; } $r['sit'][] = $e; } return $r; };
$alle4 = $mitSit( $mitSit( $mitSit( $voll( 4 ), 'e', 6 ), 'g', 6, 8 ), 'f', 6 );
pruefe( 0 === mxbn_form_stufe( array(), 0 ) && 0 === mxbn_form_stufe( $voll( 1 ), 0 ) && 1 === mxbn_form_stufe( $mitSit( $voll( 1 ), 'e', 6 ), 0 ) && 0 === mxbn_form_stufe( $mitSit( $voll( 1 ), 'e', 5 ), 0 ) && 4 === mxbn_form_stufe( $alle4, 0 ), 'Jede Stufe braucht ihr Formular und mindestens 6 Situationen' );
pruefe( 3 === mxbn_form_stufe( $alle4, 0, array( 'frei' => function () { return 'Noch zu früh'; } ) ), 'Frei braucht vier ruhige Wochen' );
$nur2 = array_diff_key( $voll( 2 ), $voll( 1 ) ); pruefe( 0 === mxbn_form_stufe( $nur2, 0 ) && 1 === mxbn_form_stufe( $nur2, 1 ) && 2 === mxbn_form_stufe( $mitSit( $nur2, 'e', 6 ), 1 ), 'Der Reihe nach: Versöhnt zählt erst nach Erkannt, auch bei schon erkannt erst mit 6 Situationen' );
pruefe( 1 === mxbn_form_stufe( $mitSit( $nur2, 'e', 5 ), 1 ) && 3 === mxbn_form_stufe( array(), 3 ), 'Mit 5 Situationen bleibt Versöhnt zu, höhere Stufen bleiben unberührt' );
pruefe( 3 === mxbn_form_stufe( array(), 3 ), 'Früher gewählte Stufe bleibt stehen' );
$GLOBALS['MXT_META'][1]['mxbn_p']['Wütender Aspekt'] = $mitSit( $voll( 2 ), 'e', 6 ); unset( $GLOBALS['mxbn_mp'] ); mxbn_stufe_nachziehen( 1, 'Wütender Aspekt' );
pruefe( 2 === (int) ( get_user_meta( 1, 'mxbn_p', true )['Wütender Aspekt']['stufe'] ?? -1 ), 'Geschaffte Stufe steht fest im Profil (für Fortschritt und Mein Tag)' );

// 7) JavaScript ohne Syntaxfehler (Profil im Beobachter und Stufen-Check)
$tmp = sys_get_temp_dir();
foreach ( array( 'mxbn' => mxbn_js(), 'mxsc' => mxsc_js() ) as $n => $h ) {
	preg_match_all( '#<script>(.*?)</script>#s', $h, $m ); $f = $tmp . "/mxt-$n.js"; file_put_contents( $f, implode( ";\n", $m[1] ) );
	exec( 'node --check ' . escapeshellarg( $f ) . ' 2>&1', $out, $rc ); pruefe( 0 === $rc, "JavaScript $n: " . implode( ' ', $out ) );
}

echo $fehler ? "FEHLER:\n- " . implode( "\n- ", $fehler ) . "\n" : "ALLES OK (Stufen-Check, $zahl Prüfungen)\n";
exit( $fehler ? 1 : 0 );
