<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
/*
 * Gefühle: eine zentrale Liste für das ganze Plugin (seit 1.527.0).
 *
 * Kategorien, Gefühle und der Hauptaspekt jedes Gefühls stehen in data/gefuehle.php. Jede Auswahl im Plugin liest sie hier:
 * Check-in (Morgen, Tag, Abend), Logbuch, Tagebuch, Zyklus (Stimmung im Hintergrund), Widerstände (Selbsterkenntnis) und Traum-Formular.
 * Im Admin (Inhalte, Gefühle) kann jede Zuordnung zu einem Hauptaspekt geändert und ein neues Gefühl ergänzt werden.
 * Seit 1.538.0 wird die Liste nicht mehr zum Auswählen gezeigt: Mitglieder tippen ihr Gefühl, die Liste sortiert es im Hintergrund ein (modules/122-tippfeld.php).
 * Gespeichert werden nur die Abweichungen von der Standardliste (Option mxgf_zu) und die selbst ergänzten Wörter (Option mxgf_eigen).
 */

// Nummer in data/gefuehle.php (1 bis 12) -> Hauptaspekt; '-' = keinem Aspekt (Beobachter und Verbundenheit)
function mxgf_codes() {
	$o = array( '-' => '' ); if ( ! function_exists( 'mxha_liste' ) ) { return $o; }
	foreach ( mxha_liste() as $a ) { $o[ (string) $a['nr'] ] = (string) $a['name']; }
	return $o;
}
// Die 12 Hauptaspekte (gemeinsames Modell, modules/142-hauptaspekte.php)
function mxgf_ober() { return function_exists( 'mxha_namen' ) ? array_values( mxha_namen() ) : array_values( array_filter( mxgf_codes() ) ); }
// Alter oder neuer Aspektname -> Hauptaspekt ('' bleibt leer)
function mxgf_norm_a( $a ) { $a = (string) $a; return '' !== $a && function_exists( 'mxha_norm' ) ? (string) mxha_norm( $a ) : $a; }
// Standardliste: array( array( 'e' => Symbol, 'n' => Name, 'w' => array( Wort => array( 'a' => Hauptaspekt, 'neu' => 0/1 ) ) ) )
function mxgf_roh() {
	static $r = null; if ( null !== $r ) { return $r; }
	$r = array(); $c = mxgf_codes(); $f = defined( 'MXC_DIR' ) ? MXC_DIR . 'data/gefuehle.php' : dirname( __DIR__ ) . '/data/gefuehle.php'; $d = file_exists( $f ) ? include $f : array();
	foreach ( (array) $d as $k ) {
		$w = array();
		foreach ( explode( '|', (string) $k[2] ) as $x ) {
			$x = trim( $x ); if ( '' === $x ) { continue; } $neu = 0 === strpos( $x, '+' ) ? 1 : 0; if ( $neu ) { $x = substr( $x, 1 ); }
			list( $wort, $code ) = array_pad( explode( '=', $x, 2 ), 2, '-' ); $in = 'i' === substr( $code, -1 ) ? 1 : 0; if ( $in ) { $code = substr( $code, 0, -1 ); } // seit 1.1015.0: „1i“ = integrierte Seite
			$w[ $wort ] = array( 'a' => $c[ $code ] ?? '', 'neu' => $neu, 'in' => $in );
		}
		$r[] = array( 'e' => (string) $k[0], 'n' => (string) $k[1], 'w' => $w );
	}
	return $r;
}
function mxgf_opt( $name ) { $o = function_exists( 'get_option' ) ? get_option( $name, array() ) : array(); return is_array( $o ) ? $o : array(); }
// Selbst ergänzte Wörter: array( Kategorie => array( Wort, … ) )
function mxgf_eigen() { return mxgf_opt( 'mxgf_eigen' ); }
// Geänderte Zuordnungen: array( Wort => Hauptaspekt oder '-' für keinen )
function mxgf_zu_opt() { return mxgf_opt( 'mxgf_zu' ); }
// Kategorien mit Wörtern (Standard plus selbst ergänzte): array( array( Symbol, Name, array( Wörter ) ) ), ohne „Sonstige“
function mxgf_def() {
	$o = array(); $eig = mxgf_eigen(); $alle = array();
	foreach ( mxgf_roh() as $k ) { $w = array_keys( $k['w'] ); foreach ( (array) ( $eig[ $k['n'] ] ?? array() ) as $x ) { if ( ! isset( $k['w'][ $x ] ) ) { $w[] = (string) $x; } } $o[] = array( $k['e'], $k['n'], $w ); }
	return $o;
}
function mxgf_alle_woerter() { $o = array(); foreach ( mxgf_def() as $k ) { foreach ( $k[2] as $w ) { $o[] = $w; } } return array_values( array_unique( $o ) ); }
// Wort -> Hauptaspekt ('' = keinem Aspekt): Standard, ältere Zusatzwörter, dann die Änderungen aus dem Admin
function mxgf_standard_zu() {
	static $z = null; if ( null !== $z ) { return $z; }
	$z = array();
	foreach ( mxgf_roh() as $k ) { foreach ( $k['w'] as $w => $x ) { $z[ $w ] = $x['a']; } }
	return $z;
}
function mxgf_zuordnung() {
	$z = mxgf_standard_zu(); $z += array( 'Resignierend' => mxgf_norm_a( 'Der Pessimist' ) ); // älteres Zusatzwort, das es in der Liste nicht gibt
	if ( function_exists( 'mxtp_auto_zu' ) ) { foreach ( mxtp_auto_zu() as $w => $a ) { if ( ! isset( $z[ $w ] ) ) { $z[ $w ] = mxgf_norm_a( $a ); } } } // frei getippte Gefühle, von der KI einsortiert (seit 1.538.0)
	foreach ( mxgf_zu_opt() as $w => $a ) { $z[ (string) $w ] = '-' === $a ? '' : mxgf_norm_a( $a ); }
	return $z;
}
// Seite eines Gefühls (seit 1.1015.0): 'i' = integrierte Seite, 'a' = die Seite, die unbewusst steuert, '' = keinem Aspekt (Beobachter).
// Wurde der Hauptaspekt im Admin geändert, gilt die Seite aus der Liste nur, wenn der Aspekt noch derselbe ist, sonst 'a'.
function mxgf_seite( $wort ) {
	$a = (string) ( mxgf_zuordnung()[ $wort ] ?? '' ); if ( '' === $a ) { return ''; }
	foreach ( mxgf_roh() as $k ) { if ( isset( $k['w'][ $wort ] ) ) { return $k['w'][ $wort ]['a'] === $a && ! empty( $k['w'][ $wort ]['in'] ) ? 'i' : 'a'; } }
	return 'a';
}
// Alle Gefühle nach Aspekt und Seite (für den Reiter „Gefühle“ im Profil aller Aspekte): array( Hauptaspekt => array( 'a' => Wörter, 'i' => Wörter ), '' => Wörter ohne Aspekt )
function mxgf_nach_seite() {
	$zu = mxgf_zuordnung(); $o = array( '' => array() ); foreach ( mxgf_ober() as $a ) { $o[ $a ] = array( 'a' => array(), 'i' => array() ); }
	foreach ( mxgf_alle_woerter() as $w ) { $a = (string) ( $zu[ $w ] ?? '' ); if ( '' === $a || ! isset( $o[ $a ] ) ) { $o[''][] = $w; continue; } $o[ $a ][ mxgf_seite( $w ) ][] = $w; }
	return $o;
}
// Gefühle, die mit 1.1015.0 dazukamen (für Listen, die Mitglieder schon gespeichert haben)
function mxgf_neu_1015() { return array( 'Leichtfertig', 'Unernst', 'Vorsichtig', 'Geschützt', 'Getröstet', 'Still', 'Besinnlich', 'Bei mir', 'Ausgeruht', 'Erholt', 'Regeneriert', 'Besonnen', 'Behutsam', 'Angenommen', 'Genährt', 'Umsorgt', 'Versöhnt', 'Gesammelt', 'Andächtig', 'In mich gekehrt', 'Erfrischt', 'Gemütlich', 'Wohlig', 'Wachsam', 'Umsichtig', 'Willensstark', 'Abgegrenzt', 'Durchsetzungsstark', 'Produktiv', 'Lernbereit', 'Wissbegierig', 'Strukturiert', 'Geordnet', 'Mit Überblick', 'Würdevoll', 'Strahlend', 'Klarsichtig', 'Scharfsinnig', 'Durchschauend', 'Aufmerksam', 'Bedacht', 'Vorausschauend', 'Kraftvoll', 'Bestimmt', 'Aufrecht', 'Unerschütterlich', 'Konsequent', 'Zielstrebig', 'Engagiert', 'Ausdauernd', 'Diszipliniert', 'Schaffensfroh', 'Aufgeschlossen', 'Unvoreingenommen', 'Bescheiden', 'Ermutigt', 'Fehlerfreundlich', 'Interessiert', 'Aufgeräumt', 'Einsichtig', 'Geistig wach', 'Verstehend', 'Sortiert', 'Wissend', 'Selbstsicher', 'In meiner Würde', 'Wertvoll', 'Wahrhaftig', 'Unbestechlich', 'Urteilsfrei', 'Hellwach', 'Ehrlich', 'Sachlich', 'Gerecht', 'Selbstmitfühlend', 'Gut zu mir selbst', 'Selbstfürsorglich', 'Selbstliebend', 'Sanft zu mir', 'Bedürftig', 'Harmoniesüchtig', 'Gehetzt', 'Arrogant', 'Selbstverliebt', 'Abgelenkt', 'Verkopft', 'Gedankenkreisend', 'Nüchtern', 'Abgehoben', 'Gefühlskalt' ); }
// Wörter, die seit 1.527.0 neu sind (für Listen, die Mitglieder schon gespeichert haben)
function mxgf_neu_1527() { $o = array(); foreach ( mxgf_roh() as $k ) { foreach ( $k['w'] as $w => $x ) { if ( $x['neu'] ) { $o[] = $w; } } } return $o; }
// Sechs Wörter, die nach der ersten Auslieferung von 1.527.0 dazukamen (für Listen, die die erste Übernahme schon hinter sich haben)
function mxgf_neu_1527b() { return array( 'Selbstmitleidig', 'Zu kurz gekommen', 'Unsichtbar', 'Verraten', 'Fremdbestimmt', 'Nicht gut genug' ); }
// Kategorie eines Wortes
function mxgf_kategorie( $wort ) { foreach ( mxgf_def() as $k ) { if ( in_array( $wort, $k[2], true ) ) { return $k[1]; } } return function_exists( 'mxtp_auto_kat' ) ? mxtp_auto_kat( $wort ) : ''; }
// Stand der Admin-Ergänzungen: steigt mit jedem neuen Wort, damit gespeicherte Listen es einmal übernehmen
function mxgf_ver() { return (int) ( function_exists( 'get_option' ) ? get_option( 'mxgf_ver', 0 ) : 0 ); }
function mxgf_eigene_woerter() { $o = array(); foreach ( mxgf_eigen() as $l ) { foreach ( (array) $l as $w ) { $o[] = (string) $w; } } return array_values( array_unique( $o ) ); }

// Schlüssel für das Traum-Formular (Schlagwort „gefuehl:<schluessel>“)
function mxgf_slug( $w ) {
	$s = function_exists( 'mb_strtolower' ) ? mb_strtolower( (string) $w ) : strtolower( (string) $w );
	$s = strtr( $s, array( 'ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'ß' => 'ss' ) );
	return trim( preg_replace( '/[^a-z0-9]+/', '_', $s ), '_' );
}
// Gefühle fürs Traum-Formular: die acht bisherigen Schlüssel bleiben, alle Wörter der Liste kommen dazu. Rückgabe: array( Schlüssel => Anzeige )
function mxgf_traum_liste( $alt ) {
	$o = (array) $alt; $vor = array(); foreach ( $o as $l ) { $vor[ strtolower( (string) $l ) ] = 1; }
	foreach ( mxgf_alle_woerter() as $w ) { $k = mxgf_slug( $w ); if ( '' === $k || isset( $o[ $k ] ) || isset( $vor[ strtolower( $w ) ] ) ) { continue; } $o[ $k ] = $w; }
	return $o;
}
// Dasselbe mit Kategorie, fürs Dropdown im Nachtlabor: array( array( Schlüssel, Anzeige, Gruppe ) )
function mxgf_traum_paare( $alt ) {
	$o = array(); $vor = array(); foreach ( (array) $alt as $k => $l ) { $o[] = array( (string) $k, (string) $l, 'Häufig im Traum' ); $vor[ strtolower( (string) $l ) ] = 1; $vor[ 'k:' . $k ] = 1; }
	foreach ( mxgf_def() as $g ) { foreach ( $g[2] as $w ) { $k = mxgf_slug( $w ); if ( '' === $k || isset( $vor[ 'k:' . $k ] ) || isset( $vor[ strtolower( $w ) ] ) ) { continue; } $vor[ 'k:' . $k ] = 1; $o[] = array( $k, $w, $g[0] . ' ' . $g[1] ); } }
	return $o;
}

// ---------------------------------------------------------------------------
// Admin: Inhalte -> Gefühle
// ---------------------------------------------------------------------------
function mxgf_admin_farben() {
	return array( '#b5543f', '#3f6fb5', '#2f7f7a', '#9a7414', '#7a5fb5', '#b5547a', '#4f8a4f', '#8a6a3f', '#3f8aa3', '#a05a8a', '#6a7f3f', '#b57a3f', '#5f6fa3', '#a3573f', '#3f7f6a', '#7f5f3f' );
}
function mxgf_admin_html( $n ) {
	$zu = mxgf_zuordnung(); $std = mxgf_standard_zu(); $ober = mxgf_ober(); $eig = mxgf_eigene_woerter(); $farb = mxgf_admin_farben();
	$nach = array(); foreach ( $ober as $a ) { $nach[ $a ] = array(); } $nach[''] = array();
	foreach ( mxgf_def() as $k ) { foreach ( $k[2] as $w ) { $a = (string) ( $zu[ $w ] ?? '' ); if ( ! isset( $nach[ $a ] ) ) { $a = ''; } $nach[ $a ][] = array( $w, $k[0] . ' ' . $k[1] ); } }
	$h = '<div class="mxk-card"><h3>Gefühle und Hauptaspekte</h3><p class="mxk-small" style="margin:0">Jedes Gefühl gehört zu einem Hauptaspekt. Diese Liste gilt überall: Check-in, Logbuch, Zyklus, Widerstände, Tagebuch und Traum. Mitglieder tippen ihr Gefühl ein, die Liste hier sortiert es im Hintergrund ein. Hauptaspekt aufklappen, bei einem Gefühl den passenden Aspekt wählen und speichern.</p><p class="mxk-small" style="margin:8px 0 0"><b>' . count( mxgf_alle_woerter() ) . '</b> Gefühle in <b>' . count( mxgf_def() ) . '</b> Kategorien.</p></div>';
	$opt = function ( $sel, $mit_keiner = true ) use ( $ober ) { $o = ''; foreach ( $ober as $a ) { $o .= '<option value="' . esc_attr( $a ) . '"' . selected( $sel, $a, false ) . '>' . esc_html( $a ) . '</option>'; } if ( $mit_keiner ) { $o .= '<option value="-"' . selected( $sel, '', false ) . '>Keinem Aspekt (Beobachter)</option>'; } return $o; };
	$i = 0;
	foreach ( $nach as $a => $liste ) {
		$c = '' === $a ? '#6b6b80' : $farb[ $i % count( $farb ) ]; if ( '' !== $a ) { $i++; }
		$h .= '<details class="mxk-card mxgf-d" style="border:2px solid ' . $c . ';padding:0 14px"><summary style="cursor:pointer;font-weight:800;font-size:16px;min-height:44px;display:flex;align-items:center;gap:8px;color:' . $c . '">' . esc_html( '' === $a ? 'Beobachter und Verbundenheit (keinem Aspekt zugeordnet)' : $a ) . ' <span class="mxap-b n">' . count( $liste ) . '</span></summary>';
		if ( ! $liste ) { $h .= '<p class="mxk-small">Hier ist noch kein Gefühl. Ordne in einem anderen Hauptaspekt eines hierher zu.</p></details>'; continue; }
		$h .= mxap_form_kopf( 'gfzu', 0, $n ) . '<div style="padding:4px 0 10px">';
		foreach ( $liste as $x ) {
			$ge = ( $zu[ $x[0] ] ?? '' ) !== ( $std[ $x[0] ] ?? '' ) || ! array_key_exists( $x[0], $std );
			$h .= '<div class="mxap-f" style="padding:8px 0;display:flex;flex-wrap:wrap;gap:6px 10px;align-items:center"><span style="flex:1 1 150px;min-width:0"><b>' . esc_html( $x[0] ) . '</b>' . ( $ge ? ' <span class="mxk-small">· geändert</span>' : '' ) . '<br><span class="mxk-small">' . esc_html( $x[1] ) . '</span></span>'
				. '<input type="hidden" name="w[]" value="' . esc_attr( $x[0] ) . '"><select name="a[]" style="flex:1 1 190px;min-width:0;padding:10px;border-radius:10px;border:1px solid #c9c2e6;font-size:16px">' . $opt( $a )
				. ( in_array( $x[0], $eig, true ) ? '<option value="!">Gefühl entfernen (nur selbst ergänzte)</option>' : '' ) . '</select></div>';
		}
		$h .= '</div><button type="submit" class="mxap-btn" style="margin:0 0 14px">Speichern</button></form></details>';
	}
	$kat = ''; foreach ( mxgf_def() as $k ) { $kat .= '<option value="' . esc_attr( $k[1] ) . '">' . esc_html( $k[0] . ' ' . $k[1] ) . '</option>'; }
	$h .= '<details class="mxk-card" style="padding:0 14px"><summary style="cursor:pointer;font-weight:800;font-size:16px;min-height:44px;display:flex;align-items:center">+ Neues Gefühl ergänzen</summary>' . mxap_form_kopf( 'gfneu', 0, $n )
		. '<p class="mxk-small" style="margin:0 0 6px">Das neue Gefühl erscheint danach überall als Vorschlag beim Tippen.</p>'
		. '<p><input type="text" name="wort" maxlength="40" placeholder="Gefühl" autocomplete="off"></p><p><select name="kat" style="width:100%;padding:10px;border-radius:10px;border:1px solid #c9c2e6;font-size:16px">' . $kat . '</select></p>'
		. '<p><select name="asp" style="width:100%;padding:10px;border-radius:10px;border:1px solid #c9c2e6;font-size:16px">' . $opt( '' ) . '</select></p><button type="submit" class="mxap-btn" style="margin:0 0 14px">Ergänzen</button></form></details>';
	return $h;
}
// Speichern (Formular „gfzu“: Zuordnungen, „gfneu“: neues Gefühl). Gibt die Meldung zurück.
function mxgf_admin_speichern( $akt, $P ) {
	$ober = mxgf_ober(); $std = mxgf_standard_zu(); $eig = mxgf_eigen();
	if ( 'gfneu' === $akt ) {
		$w = trim( preg_replace( '/\s+/', ' ', preg_replace( '/[:~,|=+]+/', ' ', sanitize_text_field( (string) ( $P['wort'] ?? '' ) ) ) ) ); $w = function_exists( 'mb_substr' ) ? mb_substr( $w, 0, 40 ) : substr( $w, 0, 40 );
		if ( '' === $w ) { return 'Bitte ein Gefühl eintippen.'; }
		foreach ( mxgf_alle_woerter() as $x ) { if ( 0 === strcasecmp( $x, $w ) ) { return '„' . $x . '“ gibt es schon.'; } }
		$kats = array(); foreach ( mxgf_def() as $k ) { $kats[] = $k[1]; } $kat = (string) ( $P['kat'] ?? '' ); if ( ! in_array( $kat, $kats, true ) ) { return 'Bitte eine Kategorie wählen.'; }
		$a = (string) ( $P['asp'] ?? '-' ); if ( '-' !== $a && ! in_array( $a, $ober, true ) ) { return 'Bitte einen Hauptaspekt wählen.'; }
		$eig[ $kat ][] = $w; update_option( 'mxgf_eigen', $eig, false ); $zu = mxgf_zu_opt(); $zu[ $w ] = $a; update_option( 'mxgf_zu', $zu, false ); update_option( 'mxgf_ver', mxgf_ver() + 1, false );
		return '„' . $w . '“ ist ergänzt (' . ( '-' === $a ? 'ohne Aspekt' : $a ) . ').';
	}
	$ws = array_values( (array) ( $P['w'] ?? array() ) ); $as = array_values( (array) ( $P['a'] ?? array() ) ); $zu = mxgf_zu_opt(); $n = 0; $weg = 0; $alle = mxgf_alle_woerter();
	foreach ( $ws as $i => $w ) {
		$w = (string) $w; $a = (string) ( $as[ $i ] ?? '' ); if ( ! in_array( $w, $alle, true ) ) { continue; }
		if ( '!' === $a ) { // nur selbst ergänzte Wörter lassen sich entfernen
			foreach ( $eig as $k => $l ) { $eig[ $k ] = array_values( array_diff( (array) $l, array( $w ) ) ); if ( ! $eig[ $k ] ) { unset( $eig[ $k ] ); } }
			unset( $zu[ $w ] ); $weg++; continue;
		}
		if ( '-' !== $a && ! in_array( $a, $ober, true ) ) { continue; }
		$ist = array_key_exists( $w, $zu ) ? ( '-' === (string) $zu[ $w ] ? '-' : mxgf_norm_a( (string) $zu[ $w ] ) ) : ( isset( $std[ $w ] ) ? ( '' === $std[ $w ] ? '-' : $std[ $w ] ) : '-' ); $in_std = isset( $std[ $w ] ); $std_a = $in_std ? ( '' === $std[ $w ] ? '-' : $std[ $w ] ) : null;
		if ( $a === $ist ) { continue; }
		if ( $in_std && $a === $std_a ) { unset( $zu[ $w ] ); } else { $zu[ $w ] = $a; }
		$n++;
	}
	update_option( 'mxgf_zu', $zu, false ); update_option( 'mxgf_eigen', $eig, false );
	return $n || $weg ? ( $n ? $n . ' Zuordnung' . ( 1 === $n ? '' : 'en' ) . ' gespeichert.' : '' ) . ( $weg ? ' ' . $weg . ' Gefühl entfernt.' : '' ) : 'Nichts geändert.';
}
