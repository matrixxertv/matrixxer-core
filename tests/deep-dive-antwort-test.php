<?php
/**
 * Deep Dive (seit 1.990.0): Alma antwortet verlässlich in der festen Form, nur Text wird nachgelesen, und nichts Persönliches aus anderen Bereichen kommt ins Gespräch.
 * Aufruf: php tests/deep-dive-antwort-test.php
 */
if ( PHP_SAPI !== 'cli' ) { exit; }
$t = (string) file_get_contents( __DIR__ . '/deep-dive-test.php' ); $kopf = substr( $t, 5, strpos( $t, '// Die KI: nimmt' ) - 5 ); eval( str_replace( '__DIR__', var_export( __DIR__, true ), $kopf ) );
function mxw_claude( $sys, $api, $max, $tag ) { $GLOBALS['KI_SYS'][] = $sys; $GLOBALS['KI_API'][] = $api; $a = array_shift( $GLOBALS['KI'] ); return array( null !== $a, null === $a ? 'Fehler' : ( is_array( $a ) ? json_encode( $a, JSON_UNESCAPED_UNICODE ) : $a ) ); }
function mxtf_name() { return 'Alma'; } function mxtf_gedaechtnis() { return 'GEHEIM Notizzettel'; } function mxan_al_prompt() { return 'GEHEIM Datenpaket'; } function mxlb_kontext() { return 'GEHEIM Lebensbild'; }
function mxbn_profil_zeilen() { return array( 'GEHEIM Profil' ); } function mxse_alle() { return array( array( 'ts' => 1, 'typ' => 't', 'titel' => 'GEHEIM Trigger' ) ); } function mxse_kurz( $x ) { return $x; }
function mxbn_ws_liste() { return array( array( 'ts' => 1, 'tx' => 'GEHEIM Widerstand', 'st' => 'offen' ) ); } function mxbn_ws_text( $x ) { return $x['tx']; }
$R = dirname( __DIR__ ); foreach ( array( '/includes/glaubenskarte.php', '/modules/98-durchlauf.php' ) as $f ) { require_once $R . $f; }
$fehler = array(); $zahl = 0; if ( ! function_exists( 'pruefe' ) ) { function pruefe( $ok, $text ) { global $fehler, $zahl; $zahl++; if ( ! $ok ) { $fehler[] = $text; } } }
$GLOBALS['M']['mxbo_gs'] = array( array( 'id' => 'aaaaaaaaaa', 't' => 'GEHEIM Satz', 'th' => 'Geld', 'ut' => 'Schulden', 'w' => '' ) ); $GLOBALS['M']['mxbo_v'] = array( array( 'id' => 'b', 'ts' => 1, 'w' => 'x', 'ang' => 'GEHEIM Vereinbarung', 'a1' => 'GEHEIM' ) ); $GLOBALS['M']['mxdl_heil'] = array( 'z' => array( 'ts' => 1, 'asp' => 'GEHEIM', 'tr' => 'GEHEIM' ) );
$neu = function ( $teil ) { return array( 'id' => 'abc' . $teil, 'lauf' => '', 'ts' => time(), 'upd' => 0, 'msgs' => array(), 'daten' => array(), 'vs' => array(), 'fertig' => 0, 'ph' => 'ankommen', 'ref' => array(), 'teil' => $teil, 'gs' => array() ); };

// Nichts Persönliches, Form steht ganz am Schluss
foreach ( array( 1, 2, 3, 5, 6 ) as $k ) {
	$s = mxdk_system_k( $neu( $k ), 1 ); $al = json_encode( $s, JSON_UNESCAPED_UNICODE );
	pruefe( false === strpos( $al, 'GEHEIM' ), "Teil $k: nichts aus anderen Bereichen in der Anweisung" );
	pruefe( is_string( $s[0] ) && false !== strpos( substr( $s[1], -400 ), 'JSON-Objekt' ), "Teil $k: Form steht am Schluss" );
}
$s3 = $neu( 3 ); $s3['daten'] = array( 'g_thema' => 'Geld', 'g_unter' => 'Schulden' ); pruefe( false !== strpos( mxdk_system( $s3, 1 )[1], 'GEHEIM Satz' ), 'Teil 3: Sätze des gewählten Unterthemas werden abgeglichen' );
$s3['daten']['g_unter'] = 'Geld verdienen'; pruefe( false === strpos( mxdk_system( $s3, 1 )[1], 'GEHEIM Satz' ), 'Teil 3: Sätze anderer Unterthemen bleiben draußen' );

// Lesen
$p = mxdk_parse( "{\"antwort\": \"Das ist \"wichtig\", oder?\nWirklich.\", \"vorschlaege\": [\"Ja\"], \"daten\": {\"koerper\": \"Brust\"}, \"phase\": \"trigger\"}" );
pruefe( "Das ist \"wichtig\", oder?\nWirklich." === $p['antwort'] && 'Brust' === ( $p['daten']['koerper'] ?? '' ) && 'trigger' === ( $p['phase'] ?? '' ), 'Gerade Anführungszeichen im Text: nichts geht verloren' );
pruefe( array( 'antwort' => 'Nur Text?' ) === mxdk_parse( 'Nur Text?' ) && '' === mxdk_parse( '{kaputt' )['antwort'], 'Nur Text bleibt Text, Kaputtes wird nie angezeigt' );

// Ablauf: Start, gute Runde, nur Text, wieder gut
$GLOBALS['KI'] = array( array( 'antwort' => 'Was ist passiert?', 'vorschlaege' => array(), 'daten' => array(), 'phase' => 'ankommen' ) ); list( , $s ) = mxdk_runde( 1, $neu( 1 ), '' );
$GLOBALS['KI'] = array( array( 'antwort' => 'Wie stark?', 'vorschlaege' => array( '6' ), 'daten' => array( 'was' => 'Vorgedrängelt' ), 'phase' => 'ankommen' ) ); list( , $s ) = mxdk_runde( 1, $s, 'Jemand hat sich vorgedrängelt' );
$n = count( $GLOBALS['KI_API'] ); $GLOBALS['KI'] = array( 'Eine 6 also. Wer hat da reagiert?', array( 'antwort' => 'ok', 'vorschlaege' => array( 'Der Wütende' ), 'daten' => array( 'staerke_vor' => '6', 'koerper' => 'Brust' ), 'phase' => 'trigger' ) );
list( $ok, $s ) = mxdk_runde( 1, $s, 'Eine 6, in der Brust' );
pruefe( $ok && $n + 2 === count( $GLOBALS['KI_API'] ) && '6' === $s['daten']['staerke_vor'] && 'Brust' === $s['daten']['koerper'] && 'trigger' === $s['ph'] && array( 'Der Wütende' ) === $s['vs'], 'Nur Text: Angaben, Schritt und Vorschläge werden nachgelesen' );
pruefe( 'Eine 6 also. Wer hat da reagiert?' === end( $s['msgs'] )['t'], 'Nur Text: Almas Antwort bleibt unverändert' );
$GLOBALS['KI'] = array( array( 'antwort' => 'Gut.', 'daten' => array( 'aspekt' => 'Der Wütende' ), 'phase' => 'trigger' ) ); list( , $s ) = mxdk_runde( 1, $s, 'Der Wütende' );
$api = end( $GLOBALS['KI_API'] ); $alle = true; $mit = 0; foreach ( $api as $m ) { if ( 'assistant' === $m['role'] ) { $j = json_decode( $m['content'], true ); $alle = $alle && isset( $j['antwort'], $j['phase'] ); $mit += ! empty( $j['daten'] ) ? 1 : 0; } }
pruefe( $alle && 2 === $mit, 'Verlauf geht in derselben Form zurück, mit den Angaben der Runde' );
pruefe( false === strpos( json_encode( mxdk_pub( $s ) ), '"j":' ), 'Die Seite bekommt nur Text' );
$GLOBALS['KI'] = array( 'Nur Text?', 'wieder nur Text' ); list( $ok, $s2 ) = mxdk_runde( 1, $s, 'Hm' ); pruefe( $ok && 'trigger' === $s2['ph'] && 'Der Wütende' === $s2['daten']['aspekt'], 'Klappt auch das Nachlesen nicht, geht das Gespräch trotzdem weiter' );

// Feinschliff 1.994.0
$s1 = mxdk_system_k( $neu( 1 ), 1 ); pruefe( false !== strpos( $s1[1], 'Ich-Form der Person' ) && false !== strpos( $s1[1], 'aspekt_name' ) && isset( mxdk_felder_teil( 1 )['aspekt_name'], mxdk_felder_teil( 2 )['aspekt_name'], mxdk_felder_teil( 5 )['aspekt_name'] ), 'Ich-Form und eigener Name des Aspekts' );
pruefe( false !== strpos( $s1[0], 'fragst du NICHT ab' ) && false !== strpos( $s1[0], 'nur dieses eine Mal' ), 'Tag und Auslöser werden nicht abgefragt, das Muster nur einmal zusammengefasst' );
$dl = (string) file_get_contents( $R . '/modules/98-durchlauf.php' ); pruefe( false !== strpos( $dl, 'a==="fneu"){if(busy)return;FORTX[b.getAttribute("data-id")]=1;start(T)}' ), 'Neue Sitzung startet sofort' );
$ml = (string) file_get_contents( $R . '/modules/132-melden.php' ); pruefe( 5 === substr_count( $ml, 'mxmd_verborgen(' ), 'Meldungen eines Administrators sieht nur er selbst' );

// Vergessen
$an = (string) file_get_contents( $R . '/modules/89-analyse.php' ); preg_match( '/function mxan_merken_ok.*?(?=\nadd_action)/s', $an, $m ); function delete_user_meta( $u, $k ) { unset( $GLOBALS['M'][ $k ] ); return true; } eval( $m[0] );
$GLOBALS['M']['mxtf_gedaechtnis'] = 'x'; $GLOBALS['M']['mxkl_ged'] = 'y'; $GLOBALS['M']['mxtb_x'] = 'bleibt'; pruefe( mxan_merken_ok( 1 ), 'Notizen sind anfangs erlaubt' ); mxan_vergessen( 1 );
pruefe( ! isset( $GLOBALS['M']['mxtf_gedaechtnis'], $GLOBALS['M']['mxkl_ged'] ) && array() === $GLOBALS['M']['mxan_al']['q'] && ! mxan_merken_ok( 1 ) && 'bleibt' === $GLOBALS['M']['mxtb_x'] && isset( $GLOBALS['M']['mxbo_gs'] ), 'Vergessen: Notizen weg, Haken weg, eigene Einträge bleiben' );
pruefe( false === strpos( $an, "if ( user_can( (int) \$uid, 'manage_options' ) ) { return array_keys( mxan_al_quellen() ); }" ), 'Abgewählte Haken gelten auch für Administratoren' );
echo $fehler ? "FEHLER:\n- " . implode( "\n- ", $fehler ) . "\n" : "ALLES OK ($zahl Prüfungen, Deep Dive Antworten)\n"; exit( $fehler ? 1 : 0 );
