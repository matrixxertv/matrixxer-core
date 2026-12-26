<?php
/**
 * Matrixxer Core: Aspekt per Gefühl finden (Funktionen mxaf_, Oberfläche mxaf-). Seit 1.1016.0.
 *
 * Wer beim Start-Aspekt oder beim Aspektwechsel nicht weiß, wer gerade da ist, schreibt ein Wort oder einen Satz, wie er sich fühlt.
 * 1. Zuerst die Gefühle-Tabelle (data/gefuehle.php, modules/119-gefuehle.php): jedes Gefühl gehört zu einem der 12 Aspekte und zu einer Seite
 *    (die Seite, die unbewusst steuert, oder die integrierte Seite). Füllwörter und Wortformen bereinigt die Wortsuche (modules/122-tippfeld.php).
 * 2. Nur wenn die Tabelle nichts findet oder zwei Aspekte gleich stark sind, hilft die KI (höchstens 10 Mal am Tag je Person, Admins frei; gleiche Sätze aus dem Speicher).
 *    Ein unbekanntes Wort kommt wie bisher in „Neue Wörter“ im Admin.
 * Angezeigt wird der Vorschlag mit Begründung, welche Wörter wohin gehören, und „Woran du ihn erkennst“, damit man selbst lernt, die Aspekte zu erkennen.
 * Übernehmen trägt den Aspekt in der Karte ein, in der das Feld steht.
 *
 * Eingebaut in: Start-Aspekt-Karte (153), „Wer ist gerade am Steuer?“ in Selbsterkenntnis (106), „Was ist gerade?“ in Mein Tag (109), Schnelleintrag Aspekt (120).
 * Einbauen: window.mxaf.bau( host, { pick: function ( w ) { … return false, wenn es nicht ging }, root: Element mit den Aspekt-Kacheln (zum Hervorheben) } ).
 */
defined( 'ABSPATH' ) || exit;

function mxaf_ok() { return is_user_logged_in() && function_exists( 'mxha_liste' ) && function_exists( 'mxgf_zuordnung' ) && function_exists( 'mxtp_finden' ); }
function mxaf_beob() { return 'Beobachter (Hauptaspekt)'; }
// „Ängstlicher Aspekt“ -> „Ängstlichen Aspekt“ (nach „vom“ und „zum“)
function mxaf_dativ( $a ) { return preg_replace( '/(\w+)er(?= Aspekt| \/)/u', '$1en', (string) $a ); }
function mxaf_kurz( $a ) { return trim( preg_replace( '/[\s-]*Aspekt$/u', '', explode( ' /', (string) $a )[0] ) ); }

// Ein Gefühlswort -> array( a => Hauptaspekt ('' = Beobachter), s => 'a' | 'i' | 'b' )
function mxaf_ziel( $w ) {
	$a = (string) ( mxgf_zuordnung()[ $w ] ?? '' ); if ( '' === $a ) { return array( 'a' => '', 's' => 'b' ); }
	return array( 'a' => $a, 's' => function_exists( 'mxgf_seite' ) && 'i' === mxgf_seite( $w ) ? 'i' : 'a' );
}
// Gespeicherter Wert und Beschriftung eines Ziels
function mxaf_wert( $a, $s ) {
	if ( 'b' === $s || '' === $a ) { return mxaf_beob(); }
	if ( 'i' === $s && function_exists( 'mxha_int_name' ) && '' !== mxha_int_name( $a ) ) { return mxha_int_name( $a ); }
	return $a;
}
function mxaf_label( $a, $s ) {
	if ( 'b' === $s || '' === $a ) { return 'Beobachter'; }
	return 'i' === $s && function_exists( 'mxha_int_name' ) && '' !== mxha_int_name( $a ) ? mxha_int_name( $a ) . ' (integriert)' : $a;
}

// Gefühlswörter aus der Tabelle in einem Text finden (ohne KI). Rückgabe: Liste der Wörter in der Reihenfolge des Auftretens.
function mxaf_woerter( $t ) {
	$gf = function_exists( 'mxgf_alle_woerter' ) ? array_flip( mxgf_alle_woerter() ) : array(); $zu = mxgf_zuordnung(); $o = array();
	$teste = function ( $x ) use ( &$o, $gf, $zu ) {
		$x = trim( (string) $x ); if ( '' === $x ) { return false; }
		$f = mxtp_finden( 'gf', $x, false ); if ( ! $f || ! empty( $f['f'] ) ) { return false; } // nur Gefühle, keine Körperwörter
		$w = (string) $f['w']; if ( ! isset( $gf[ $w ] ) && ! isset( $zu[ $w ] ) ) { return false; }
		if ( ! in_array( $w, $o, true ) ) { $o[] = $w; } return true;
	};
	$teile = preg_split( '/[,;.!?\n\/]+|\s+(?:und|aber|oder|sowie|dabei|trotzdem|dann|weil|als|wie)\s+/iu', (string) $t, -1, PREG_SPLIT_NO_EMPTY );
	foreach ( array_slice( (array) $teile, 0, 12 ) as $p ) {
		if ( $teste( $p ) ) { continue; }
		$ws = preg_split( '/\s+/u', trim( $p ), -1, PREG_SPLIT_NO_EMPTY ); $n = count( $ws ); if ( $n < 2 ) { continue; }
		$frei = array_fill( 0, $n, true );
		for ( $len = min( 3, $n - 1 ); $len >= 1; $len-- ) { // erst Wortgruppen („nicht gut genug“), dann einzelne Wörter
			for ( $i = 0; $i + $len <= $n; $i++ ) {
				$ok = true; for ( $k = $i; $k < $i + $len; $k++ ) { if ( ! $frei[ $k ] ) { $ok = false; } } if ( ! $ok ) { continue; }
				$g = implode( ' ', array_slice( $ws, $i, $len ) ); if ( 1 === $len && mb_strlen( $g ) < 4 ) { continue; }
				if ( $teste( $g ) ) { for ( $k = $i; $k < $i + $len; $k++ ) { $frei[ $k ] = false; } }
			}
		}
	}
	return array_slice( $o, 0, 8 );
}

// KI-Hilfe frei? Höchstens 10 Mal am Tag je Person, Admins ohne Grenze
function mxaf_ki_frei( $uid ) {
	if ( ! function_exists( 'mxw_claude' ) ) { return false; }
	if ( user_can( $uid, 'manage_options' ) ) { return true; }
	$z = (array) get_user_meta( $uid, 'mxaf_kn', true ); return (int) ( $z[ gmdate( 'Y-m-d' ) ] ?? 0 ) < 10;
}
// Die KI liest den Text und wählt Aspekt und Seite. Rückgabe: array( a, s, g Grund, z zweiter Aspekt ) oder null
function mxaf_ki( $t ) {
	$key = 'mxaf_' . md5( mb_strtolower( trim( (string) $t ) ) ); $c = get_transient( $key ); if ( is_array( $c ) ) { return $c; }
	$uid = get_current_user_id(); if ( ! mxaf_ki_frei( $uid ) ) { return null; }
	$heute = gmdate( 'Y-m-d' ); $z = (array) get_user_meta( $uid, 'mxaf_kn', true ); update_user_meta( $uid, 'mxaf_kn', array( $heute => (int) ( $z[ $heute ] ?? 0 ) + 1 ) );
	$ns = function_exists( 'mxgf_nach_seite' ) ? mxgf_nach_seite() : array(); $zeilen = array(); $namen = array();
	foreach ( mxha_liste() as $a ) {
		$n = (string) $a['name']; $namen[] = $n; $x = $ns[ $n ] ?? array( 'a' => array(), 'i' => array() );
		$zeilen[] = '- ' . $n . ' | integrierte Seite: ' . (string) ( $a['in'] ?? '' ) . ' | unbewusst zum Beispiel: ' . implode( ', ', array_slice( (array) $x['a'], 0, 14 ) ) . ' | integriert zum Beispiel: ' . implode( ', ', array_slice( (array) $x['i'], 0, 10 ) );
	}
	$sys = "Jemand beschreibt in einem Wort oder Satz, wie er sich gerade fühlt. Du ordnest das einem der 12 Aspekte zu und entscheidest, ob es die Seite ist, die unbewusst steuert, oder die integrierte Seite (derselbe Aspekt, erkannt und bewusst gelenkt).\n"
		. "Die Aspekte mit Beispielgefühlen:\n" . implode( "\n", $zeilen ) . "\n"
		. "Beobachter: weite, stille, verbundene Zustände ohne Aspekt, zum Beispiel " . implode( ', ', array_slice( (array) ( $ns[''] ?? array() ), 0, 8 ) ) . ".\n\n"
		. "Antworte NUR mit einem JSON-Objekt, ohne Text davor oder danach:\n{\"aspekt\":\"\",\"seite\":\"\",\"grund\":\"\",\"zweit\":\"\"}\n"
		. "aspekt: genau einer der Namen oben oder \"Beobachter\". seite: \"unbewusst\" oder \"integriert\" (beim Beobachter leer). "
		. "grund: ein kurzer Satz in Du-Form, der erklärt, woran man den Aspekt in dem Geschriebenen erkennt, ohne Fachwörter und ohne Hinweise auf Ärzte oder Belege. "
		. "zweit: nur wenn ein zweiter Aspekt fast genauso gut passt, sein Name, sonst leer.";
	list( $ok, $out ) = mxw_claude( $sys, array( array( 'role' => 'user', 'content' => mb_substr( (string) $t, 0, 200 ) ) ), 220, 'tippfeld' );
	if ( ! $ok ) { return null; }
	$j = preg_match( '/\{.*\}/s', (string) $out, $m ) ? json_decode( $m[0], true ) : null; if ( ! is_array( $j ) ) { return null; }
	$fn = function ( $x ) use ( $namen ) { $x = is_scalar( $x ) ? trim( (string) $x ) : ''; if ( '' === $x ) { return null; } if ( 0 === stripos( $x, 'beobachter' ) ) { return ''; } foreach ( $namen as $n ) { if ( 0 === strcasecmp( $n, $x ) || 0 === strcasecmp( mxaf_kurz( $n ), mxaf_kurz( $x ) ) ) { return $n; } } return null; };
	$a = $fn( $j['aspekt'] ?? '' ); if ( null === $a ) { return null; }
	$s = '' === $a ? 'b' : ( false !== stripos( (string) ( $j['seite'] ?? '' ), 'integ' ) ? 'i' : 'a' );
	$z2 = $fn( $j['zweit'] ?? '' ); $g = is_scalar( $j['grund'] ?? '' ) ? mb_substr( trim( (string) $j['grund'] ), 0, 220 ) : '';
	$r = array( 'a' => $a, 's' => $s, 'g' => $g, 'z' => null !== $z2 && $z2 !== $a ? $z2 : '' );
	set_transient( $key, $r, 30 * DAY_IN_SECONDS );
	return $r;
}

// Vorschlag für einen Text. Rückgabe: array( v => Vorschlag, alt => zweiter Vorschlag oder null, lern => array( array( Wort, Ziel ) ), q => 'tab' | 'ki' ) oder Fehlertext
function mxaf_vorschlag( $t ) {
	$t = trim( preg_replace( '/\s+/u', ' ', (string) $t ) ); if ( '' === $t ) { return 'Schreib ein Wort oder einen Satz, wie du dich fühlst.'; }
	$ws = mxaf_woerter( $t ); $sc = array(); $lern = array();
	foreach ( $ws as $i => $w ) { $z = mxaf_ziel( $w ); $k = $z['a'] . '|' . $z['s']; if ( ! isset( $sc[ $k ] ) ) { $sc[ $k ] = array( 'a' => $z['a'], 's' => $z['s'], 'n' => 0, 'w' => array(), 'i' => $i ); } $sc[ $k ]['n']++; $sc[ $k ]['w'][] = $w; $lern[] = array( $w, mxaf_label( $z['a'], $z['s'] ) ); }
	uasort( $sc, function ( $x, $y ) { return $y['n'] <=> $x['n'] ?: $x['i'] <=> $y['i']; } ); $sc = array_values( $sc );
	$gleich = count( $sc ) > 1 && $sc[0]['n'] === $sc[1]['n'] && $sc[0]['a'] !== $sc[1]['a'];
	if ( ! $sc || $gleich ) {
		$k = mxaf_ki( $t );
		if ( $k ) {
			$alt = '' !== $k['z'] ? mxaf_paket( $k['z'], 'a', '' ) : ( $gleich ? mxaf_paket( $sc[1]['a'], $sc[1]['s'], '' ) : null );
			if ( $alt && $alt['w'] === mxaf_wert( $k['a'], $k['s'] ) ) { $alt = null; }
			return array( 'v' => mxaf_paket( $k['a'], $k['s'], $k['g'] ), 'alt' => $alt, 'lern' => $lern, 'q' => 'ki' );
		}
		if ( ! $sc ) {
			$kern = function_exists( 'mxtp_kern' ) ? mxtp_kern( $t ) : $t; if ( function_exists( 'mxtp_merken' ) && count( preg_split( '/\s+/u', $kern ) ) <= 3 ) { mxtp_merken( 'gf', array( $kern ) ); } // kommt in „Neue Wörter“
			return 'Dieses Gefühl kenne ich noch nicht. Versuch ein anderes Wort, zum Beispiel unruhig, gereizt, leer oder gelassen, oder tippe unten selbst den Aspekt an.';
		}
	}
	$top = $sc[0]; $q = array(); foreach ( $top['w'] as $w ) { $q[] = '„' . $w . '“'; }
	$qq = count( $q ) > 1 ? implode( ', ', array_slice( $q, 0, -1 ) ) . ' und ' . end( $q ) : $q[0]; $pl = count( $q ) > 1;
	if ( 'b' === $top['s'] ) { $g = $qq . ( $pl ? ' gehören' : ' gehört' ) . ' zu keinem Aspekt: Das ist der Beobachter, der von oben zuschaut.'; }
	elseif ( 'i' === $top['s'] ) { $g = $qq . ( $pl ? ' gehören' : ' gehört' ) . ' zur integrierten Seite vom ' . mxaf_dativ( $top['a'] ) . ': ' . mxha_int_name( $top['a'] ) . '.'; }
	else { $g = $qq . ( $pl ? ' gehören' : ' gehört' ) . ' zum ' . mxaf_dativ( $top['a'] ) . ', zu der Seite, die unbewusst steuert.'; }
	$alt = isset( $sc[1] ) && $sc[1]['n'] >= max( 1, $top['n'] - 1 ) ? mxaf_paket( $sc[1]['a'], $sc[1]['s'], '' ) : null;
	return array( 'v' => mxaf_paket( $top['a'], $top['s'], $g ), 'alt' => $alt, 'lern' => count( $lern ) > 1 || $alt ? $lern : array(), 'q' => 'tab' );
}
// Gegenpol (seit 1.1022.0): je Aspekt kurz, wie man zur integrierten Seite kommt (w) und wie man dort bleibt (b). Aus Sicht von Nicki & Jonathan, von Nicki freigegeben.
function mxaf_gegenpol( $nr ) {
	$g = array(
		1 => array( 'Atme tief in den Bauch und frag dich, ob die Gefahr jetzt wirklich da ist. Danke der Angst für die Auskunft und entscheide du, was du tust.', 'Lass dir Auskunft geben, aber entscheide immer selbst.' ),
		2 => array( 'Halte kurz inne und fühl den Schmerz unter der Wut. Dann sag klar, wo deine Grenze ist, ruhig statt laut.', 'Fühl zuerst, dann setz deine Grenze mit ruhiger Kraft.' ),
		3 => array( 'Nimm deinen Schmerz ernst und frag dich, was du jetzt brauchst. Gib es dir selbst, statt darauf zu warten, dass es jemand anderes tut.', 'Sorg weiter gut für dich und bleib der Schöpfer deiner Lage.' ),
		4 => array( 'Hör auf, gegen die Schwere zu kämpfen, und geh bewusst nach innen. Frag dich, was gehen darf, und lass es los.', 'Nutze die Stille als Einkehr, nicht als Flucht.' ),
		5 => array( 'Frag dich, ob du gerade aus Fülle gibst oder um etwas zu bekommen. Spür deine eigene Grenze und gib nur, was du gern gibst.', 'Bleib offen und behalte deine eigenen Grenzen im Blick.' ),
		6 => array( 'Halte an und frag dich, wofür du das gerade tust. Leg selbst fest, wann es genug ist, und gönn dir dann die Pause.', 'Setz um, was dir wichtig ist, und bestimme du den Feierabend.' ),
		7 => array( 'Frag dich, ob dein Körper wirklich Ruhe braucht oder ob du gerade etwas ausweichst. Ruh dich bewusst aus oder fang mit einem kleinen ersten Schritt an.', 'Gönn dir bewusst Ruhe und sag klar Nein, wo es nötig ist.' ),
		8 => array( 'Sag dir: Fehler gehören zum Lernen. Gib ihn offen zu, bitte um Hilfe, wenn du sie brauchst, und bleib neugierig.', 'Bleib mit Anfängergeist dabei, Fehler dürfen sein.' ),
		9 => array( 'Frag dich, ob du gerade etwas überspielst. Schau kurz ehrlich hin, dann darf die Leichtigkeit bleiben.', 'Genieß die Leichtigkeit, ohne die Wahrheit wegzulachen.' ),
		10 => array( 'Hör kurz auf zu denken und spür in deinen Körper, was gerade da ist. Ordne erst danach, was du gefühlt hast.', 'Fühl zuerst, dann ordne.' ),
		11 => array( 'Frag dich, für wen du dich gerade zeigst. Steh zu dir, auch ohne Applaus, und spür deinen Wert von innen.', 'Zeig dich, ohne Applaus zu brauchen.' ),
		12 => array( 'Beschreib, was ist, statt es zu bewerten. Frag dich, ob du gerade prüfst oder richtest, auch über dich selbst.', 'Unterscheide klar und beschreibe, was ist, statt zu urteilen.' ),
	);
	return $g[ (int) $nr ] ?? array( '', '' );
}
// Alles, was die Karte zu einem Vorschlag zeigt
function mxaf_paket( $a, $s, $g ) {
	$x = '' !== $a && function_exists( 'mxha_get' ) ? mxha_get( $a ) : null;
	return array( 'w' => mxaf_wert( $a, $s ), 'a' => (string) $a, 'ad' => mxaf_dativ( $a ), 's' => $s, 'n' => mxaf_label( $a, $s ), 'g' => (string) $g,
		'in' => $x ? (string) ( $x['in'] ?? '' ) : '', 'is' => $x ? (string) ( $x['is'] ?? '' ) : '', 'em' => $x ? (string) ( $x['em'] ?? '' ) : '', 'ha' => $x ? (string) ( $x['ha'] ?? '' ) : '', 'fr' => $x ? (string) ( $x['fr'] ?? '' ) : '', 'gp' => $x ? mxaf_gegenpol( (int) $x['nr'] ) : array( '', '' ) );
}

add_action( 'wp_ajax_mxaf', function () {
	check_ajax_referer( 'mxaf', 'n' ); if ( ! mxaf_ok() ) { wp_send_json_error( 'Bitte melde dich an.' ); }
	$r = mxaf_vorschlag( mb_substr( sanitize_text_field( wp_unslash( $_POST['t'] ?? '' ) ), 0, 200 ) );
	if ( is_string( $r ) ) { wp_send_json_error( $r ); } wp_send_json_success( $r );
} );

function mxaf_hier() {
	if ( ! mxaf_ok() || is_admin() ) { return false; }
	return ( function_exists( 'mxco_is_page' ) && mxco_is_page() ) || ( function_exists( 'mxa_seite_hat' ) && mxa_seite_hat() );
}
add_action( 'wp_footer', function () { if ( mxaf_hier() ) { echo mxaf_html(); } }, 39 ); // phpcs:ignore WordPress.Security.EscapeOutput — vor Start-Aspekt (41) und Schnelleintrag (40)

function mxaf_html() {
	$cfg = array( 'n' => wp_create_nonce( 'mxaf' ), 'u' => admin_url( 'admin-ajax.php' ) );
	return '<style id="mxaf-css">'
	. '.mxaf{margin:0 0 12px;padding:10px 12px;border-radius:14px;background:#fffaf0;border:1.5px solid #d9b95f;color:#14112b;font-size:14.5px;line-height:1.4;text-align:left}.mxaf *{box-sizing:border-box}'
	. '.mxaf-l{display:block;margin:0 0 6px;font-size:14px;font-weight:800;color:#4a3d12}'
	. '.mxaf .mxaf-r{display:grid!important;grid-template-columns:minmax(0,1fr) auto!important;gap:8px;width:100%!important;margin:0}.mxaf .mxaf-r input{display:block!important;width:100%!important;max-width:none!important;min-width:0!important;min-height:44px;height:auto;margin:0!important;padding:6px 12px;border:1.5px solid #d9c290;border-radius:12px;background:#fff;color:#14112b;font:inherit;font-size:16px;box-shadow:none}'
	. '.mxaf button{font-family:inherit;text-transform:none;letter-spacing:0;box-shadow:none;cursor:pointer}'
	. '.mxaf.mxaf .mxaf-go{width:auto!important;max-width:none!important;flex:none;min-height:44px;margin:0!important;padding:0 16px;white-space:nowrap;border-radius:999px;border:1.5px solid #b8902f;background:linear-gradient(135deg,#f6dc8c,#dcb04a);color:#2a1c00;font-size:14.5px;font-weight:800}.mxaf.mxaf .mxaf-go:disabled{opacity:.6;cursor:default}'
	. '.mxaf-m{margin:8px 0 0;font-size:13.5px;color:#6b5a35}.mxaf-m.f{color:#9a2a2a;font-weight:700}'
	. '.mxaf-e{margin:10px 0 0}.mxaf-v{display:flex;align-items:center;gap:10px;padding:10px 12px;border-radius:12px;background:#fff;border:1.5px solid #e6d3a6}'
	. '.mxaf-v i{flex:none;display:flex;align-items:center;justify-content:center;width:46px;height:46px;border-radius:50%;border:2px solid #c9a14a;background:#faf5ea;font-style:normal;font-size:22px}.mxaf-v.int i{box-shadow:0 0 0 2px rgba(217,185,95,.55)}'
	. '.mxaf-v b{display:block;font-size:15.5px;font-weight:800;line-height:1.25}.mxaf-v small{display:block;margin-top:2px;font-size:12.5px;color:#6b5a35}'
	. '.mxaf-g{margin:8px 0 0;font-size:14px}.mxaf-ln{margin:8px 0 0;padding:8px 10px;border-radius:10px;background:#f6efe0;font-size:13.5px}.mxaf-ln b{display:block;font-size:12.5px;color:#4a3d12;margin:0 0 2px}'
	. '.mxaf-tip{margin:8px 0 0;font-size:13.5px;color:#3b3220}'
	. '.mxaf-w{margin:6px 0 0;font-size:13.5px}.mxaf-w summary{cursor:pointer;list-style:none;font-weight:800;color:#6b5418;min-height:32px;display:flex;align-items:center;gap:6px}.mxaf-w summary::-webkit-details-marker{display:none}.mxaf-w summary::after{content:"\\25BE";color:#6b5418}.mxaf-w[open]>summary::after{content:"\\25B4"}'
	. '.mxaf-gp{margin:8px 0 0;padding:10px 12px;border-radius:12px;background:#f1e1b0;border:1px solid #cfae62;color:#1f1a14;font-size:14px;line-height:1.45}.mxaf-gp b{display:block;font-size:14.5px;font-weight:800;color:#3a2c08}.mxaf-gp p{margin:4px 0 0}.mxaf-gp .mxaf-gpi{font-style:italic}.mxaf-w p{margin:4px 0 0}'
	. '.mxaf-bt{display:grid;grid-template-columns:1fr 1fr;gap:8px;margin:10px 0 0}.mxaf-bt.mxaf-bt button{min-height:42px;margin:0;padding:0 10px;border-radius:999px;font-size:14px;font-weight:800;border:1.5px solid #b8902f}'
	. '.mxaf-ok.mxaf-ok{background:linear-gradient(135deg,#f6dc8c,#dcb04a);color:#2a1c00}.mxaf-no.mxaf-no{background:#fff;color:#3a2c08}'
	. '.mxaf-alt.mxaf-alt{display:block;width:100%;min-height:38px;margin:8px 0 0;padding:0 12px;border-radius:12px;border:1px dashed #c9a14a;background:transparent;color:#3a2c08;font-size:13.5px;font-weight:700;text-align:left}'
	. '.mxaf-hl i{box-shadow:0 0 0 4px #dcb04a,0 0 14px rgba(220,176,74,.8)!important}'
	. '</style><div id="mxaf-c" hidden data-c="' . esc_attr( wp_json_encode( $cfg ) ) . '"></div><script>' . <<<'JS'
(function(){var R=document.getElementById("mxaf-c");if(!R||window.mxaf)return;var C={};try{C=JSON.parse(R.getAttribute("data-c")||"{}")}catch(e){}
 var IK=[["selbstmitleid","🥺"],["depress","🌧️"],["liebevoll","💗"],["fleißig","📚"],["faul","😴"],["tollpatschig","🙃"],["spielerisch","🎈"],["intellektuell","🧠"],["eitl","🪞"],["kritisch","🔍"],["wüt","🔥"],["ängst","😨"],["beobacht","👁️"]];
 var ikon=function(x){var l=String(x||"").toLowerCase();for(var i=0;i<IK.length;i++){if(l.indexOf(IK[i][0])>-1)return IK[i][1]}return "🎭"};
 var kn=function(x){return String(x||"").split(" /")[0].replace(/[\s-]*Aspekt$/,"")};
 var el=function(t,c,x){var e=document.createElement(t);if(c)e.className=c;if(x!=null)e.textContent=x;return e},btn=function(c,x){var b=el("button",c,x);b.type="button";return b};
 var post=function(t,cb){var f=new FormData();f.append("action","mxaf");f.append("n",C.n);f.append("t",t);
  fetch(C.u,{method:"POST",credentials:"same-origin",body:f}).then(function(r){return r.json()}).then(function(j){if(j&&j.success)cb("",j.data||{});else cb((j&&typeof j.data==="string"&&j.data)||"Das hat leider nicht geklappt. Bitte noch einmal tippen.",null)}).catch(function(){cb("Keine Verbindung. Bitte noch einmal tippen.",null)})};
 // passende Kachel in der Karte hervorheben (Aspekt- oder integrierter Name)
 var markiere=function(root,v){if(!root)return;Array.prototype.forEach.call(root.querySelectorAll(".mxaf-hl"),function(x){x.classList.remove("mxaf-hl")});if(!v)return;
  var ns=v.s==="b"?["Beobachter"]:[kn(v.a),v.in];Array.prototype.forEach.call(root.querySelectorAll("button"),function(b){if(b.closest(".mxaf"))return;var sp=b.querySelector("b")||b.querySelector("span");var t=sp?sp.textContent.trim():"";if(t&&ns.indexOf(t)>-1)b.classList.add("mxaf-hl")})};
 var bau=function(host,o){o=o||{};var W=el("div","mxaf"),lb=el("label","mxaf-l","🔎 Weißt du nicht, wer da ist? Schreib, wie du dich fühlst."),r=el("div","mxaf-r"),inp=el("input",""),go=btn("mxaf-go","Finden"),ms=el("p","mxaf-m",""),E=el("div","mxaf-e"),los=false;
  inp.type="text";inp.maxLength=200;inp.placeholder="z. B. unruhig und gereizt";inp.setAttribute("aria-label","Wie fühlst du dich?");inp.setAttribute("enterkeyhint","search");ms.hidden=true;E.hidden=true;ms.setAttribute("aria-live","polite");
  r.appendChild(inp);r.appendChild(go);W.appendChild(lb);W.appendChild(r);W.appendChild(ms);W.appendChild(E);host.appendChild(W);
  var meld=function(t,f){ms.textContent=t||"";ms.hidden=!t;ms.className="mxaf-m"+(f?" f":"")};
  var zeig=function(d,v){E.innerHTML="";E.hidden=false;markiere(o.root,v);var k=el("div","mxaf-v"+(v.s==="i"?" int":"")),t=el("div","");k.appendChild(el("i","",ikon(v.s==="b"?"beobachter":v.a)));
   t.appendChild(el("b","",v.s==="i"?"✦ "+v.in:(v.s==="b"?"Beobachter":v.a)));t.appendChild(el("small","",v.s==="i"?"Integrierte Seite vom "+(v.ad||v.a):(v.s==="b"?"Kein Aspekt: du schaust von oben zu":"Die Seite, die unbewusst steuert")));k.appendChild(t);E.appendChild(k);
   if(v.g)E.appendChild(el("p","mxaf-g",v.g));
   if(v.s!=="b"&&v.in&&v.gp&&(v.gp[0]||v.gp[1])){var gp=el("div","mxaf-gp");if(v.s==="i"){gp.appendChild(el("b","","✦ Du bist schon auf der integrierten Seite"));if(v.gp[1])gp.appendChild(el("p","","So bleibst du dort: "+v.gp[1]))}else{gp.appendChild(el("b","","✦ Gegenpol: "+v.in));if(v.is)gp.appendChild(el("p","mxaf-gpi",v.is));if(v.gp[0])gp.appendChild(el("p","","So kommst du hin: "+v.gp[0]))}E.appendChild(gp)} // seit 1.1022.0
   if((d.lern||[]).length){var ln=el("div","mxaf-ln");ln.appendChild(el("b","","So ordnen sich deine Worte ein"));ln.appendChild(document.createTextNode(d.lern.map(function(x){return x[0]+" → "+x[1]}).join(" · ")));E.appendChild(ln)}
   if(v.s!=="b"&&(v.em||v.ha||v.fr)){var w=el("details","mxaf-w"),sm=el("summary","","🔍 Woran du ihn erkennst");w.appendChild(sm);if(v.em)w.appendChild(el("p","","💭 Gefühle: "+v.em));if(v.ha)w.appendChild(el("p","","🏃 Handlungen: "+v.ha));if(v.s==="i"&&v.is)w.appendChild(el("p","","✦ "+v.in+": "+v.is));if(v.fr)w.appendChild(el("p","","❓ Frag dich: "+v.fr));E.appendChild(w)}
   E.appendChild(el("p","mxaf-tip","💡 Schau selbst nach, ob es passt. Wer seinen Aspekt selbst erkennt, ist schon der Beobachter."));
   if(d.alt&&d.alt.w!==v.w){var al=btn("mxaf-alt","Oder: "+ikon(d.alt.s==="b"?"beobachter":d.alt.a)+" "+(d.alt.s==="i"?d.alt.in+" (integriert)":(d.alt.s==="b"?"Beobachter":d.alt.a)));al.onclick=function(){var neu={lern:d.lern,alt:v};zeig(neu,d.alt)};E.appendChild(al)}
   var bt=el("div","mxaf-bt"),ok=btn("mxaf-ok","✓ Übernehmen"),no=btn("mxaf-no","Anderen wählen");
   ok.onclick=function(){if(!o.pick)return;var x=o.pick(v.w);if(x===false){meld("Diesen Aspekt kannst du hier nicht wählen. Tippe unten selbst einen an.",1);return}E.hidden=true;E.innerHTML="";inp.value="";meld("");markiere(o.root,null)};
   no.onclick=function(){E.hidden=true;E.innerHTML="";meld("Tippe unten den Aspekt an, der für dich passt.");try{(o.root||host).scrollIntoView({block:"nearest",behavior:"smooth"})}catch(z){}};
   bt.appendChild(ok);bt.appendChild(no);E.appendChild(bt)};
  var finde=function(){var t=inp.value.trim();if(!t){meld("Schreib ein Wort oder einen Satz, wie du dich fühlst.",1);inp.focus();return}if(los)return;los=true;go.disabled=true;meld("Ich schaue nach …");E.hidden=true;
   post(t,function(er,d){los=false;go.disabled=false;if(er){meld(er,1);markiere(o.root,null);return}meld("");zeig(d,d.v)})};
  go.onclick=finde;inp.addEventListener("keydown",function(e){if(e.key==="Enter"){e.preventDefault();finde()}});
  return W};
 window.mxaf={bau:bau};
})();
JS
	. '</script>';
}
