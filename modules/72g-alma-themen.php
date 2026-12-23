<?php
/* Matrixxer Core – Modul: Meine Themen mit Alma (seit 1.974.0)
   Kein Kurs mehr: Jede Person wählt ein Oberthema und, wenn sie mag, ein Unterthema. Alma geht es in fünf Phasen durch:
   Ankommen, Verstehen, Auflösen, Verankern, Rückblick. Beim Auflösen wählt sie ein bis drei passende Methoden aus ihrem Werkzeugkasten und wechselt, wenn eine nicht trägt.
   Statt Fortschritt gibt es je Thema einen Stand: offen, in Arbeit, integriert, dazu die Belastung vorher und nachher (0 bis 10).
   Die Themen selbst stehen in mxtf_programm() (72), die Erklärtexte in 72c und 72d. Außerdem hier: der Reiter „Methoden“ und „Ganz neu anfangen“ (nur Leitung). */
if ( ! defined( 'ABSPATH' ) ) { exit; }

// ---------------------------------------------------------------------------
// Themen
// ---------------------------------------------------------------------------
function mxth_rein( $t ) { return trim( (string) preg_replace( '/^[^\p{L}\p{N}]+/u', '', (string) $t ) ); }
// Ein Oberthema ohne Unterthema: Alma findet mit der Person heraus, worum es genau geht
function mxth_ober( $m ) {
	$n = array(); $ti = mxth_rein( $m['titel'] );
	foreach ( (array) $m['sitzungen'] as $s ) { if ( in_array( $s['typ'] ?? '', array( 'sitzung', 'positiv' ), true ) ) { $n[] = $s['titel']; } }
	$schwer = 'schwer' === $m['id'] && function_exists( 'mxsw_ober' ) ? mxsw_ober() : null; $gut = 'vertrauen' === $m['id']; // Schweres bekommt den behutsamen Ablauf, Gutes den Ablauf für tragende Sätze
	$o = array( 'id' => 'ober-' . $m['id'], 'typ' => $gut ? 'positiv' : 'sitzung', 'ober' => 1, 'titel' => $ti, 'modul' => $m['titel'], 'nr' => 0,
		'impuls' => $gut ? 'Wo fühlst du dich heute schon getragen, und wo wünschst du es dir noch? Daraus finden wir den Satz, der zu dir passt.' : 'Was beschäftigt dich bei diesem Thema gerade am meisten?', 'erkl' => 'Du musst dich auf kein Unterthema festlegen. Ich finde mit dir heraus, worum es bei dir genau geht.',
		'fokus' => 'Sie hat nur das Oberthema „' . $ti . '“ gewählt. Finde in den Phasen Ankommen und Verstehen mit ihr heraus, worum es bei ihr genau geht, und bleib dann bei diesem einen Punkt. Mögliche Unterthemen zur Orientierung, nicht als Liste vorlesen: ' . implode( '; ', $n ) . '. Biete höchstens zwei davon an, wenn sie es selbst nicht findet.' );
	if ( $schwer ) { $o['schwer'] = 1; $o['impuls'] = $schwer['impuls']; $o['erkl'] = $schwer['erkl']; $o['fokus'] .= ' ' . $schwer['fokus']; }
	return $o;
}
// Eigene Themen (unter Gespräche angelegt) laufen genauso durch die fünf Phasen
function mxth_eigene() {
	$o = array(); if ( ! function_exists( 'mxtf_eigene' ) ) { return $o; }
	foreach ( mxtf_eigene() as $id => $n ) {
		$o[ $id ] = array( 'id' => $id, 'typ' => 'sitzung', 'eigen' => 1, 'titel' => (string) $n, 'modul' => 'Eigenes Thema', 'nr' => 0, 'impuls' => '', 'erkl' => '',
			'fokus' => 'Dieses Thema hat sie selbst angelegt und ihm den Namen „' . $n . '“ gegeben. Nimm nichts darüber an, sondern lass dir in der Phase Ankommen erklären, was sie damit meint. Ist es etwas Schweres (Gewalt, Verlust, Todesangst), geh besonders langsam vor: erst sicherer Ort und Anker, dann nur kleine Dosen, keine Fragen nach Details.' );
	}
	return $o;
}
// ---------------------------------------------------------------------------
// Werkzeuge zum Sammeln (seit 1.977.0 im Gespräch statt im Formular): tragende Sätze, Stärken, andere Version, Trigger, Rückblick …
// Ein Gespräch ohne Phasen. Die Felder aus mxtf_werkzeuge() (71) sind Almas Fragen, am Ende ordnet sie die Antworten dort ein.
// ---------------------------------------------------------------------------
function mxth_werkzeuge() {
	static $o = null; if ( null !== $o ) { return $o; } $o = array(); if ( ! function_exists( 'mxtf_werkzeuge' ) ) { return $o; }
	$l = mxtf_werkzeuge(); $v = function_exists( 'mxtf_themen' ) ? (array) ( mxtf_themen()['verankern'][1] ?? array() ) : array();
	foreach ( $l + $v as $id => $w ) { if ( 'ankommen' === $id || 'switch' === $id ) { continue; } $o[ $id ] = array( 'id' => $id, 'typ' => 'werkzeug', 'titel' => mxth_rein( $w[0] ), 'text' => (string) $w[1], 'modul' => 'Sammeln mit Alma', 'nr' => 0 ); }
	return $o;
}
function mxth_werkzeug_frage( $s ) {
	$f = array(
		'tragende' => 'Welcher Satz trägt dich schon heute, auch wenn es schwer wird? Zum Beispiel: Ich bin immer versorgt.',
		'staerken' => 'Wofür bedanken sich Menschen bei dir? Auch kleine Dinge zählen.',
		'andere-version' => 'Stell dir die Version von dir vor, bei der alles stimmt. Wie denkt sie über sich selbst, wenn sie morgens in den Spiegel schaut?',
		'trigger' => 'Was hat dich gerade erwischt? Ein Satz genügt.',
		'wahr-check' => 'Welcher Satz macht dich klein? Schreib ihn so, wie er in dir klingt.',
		'belege' => 'Was hast du heute getan oder gesagt, als wäre das Thema schon gelöst? Auch etwas ganz Kleines.',
		'nichts-fuehlen' => 'Schreib spontan weiter, ohne nachzudenken: Wenn ich mich zeige, dann …',
		'mini' => 'Wie ist dein Selbstwert heute, 1 bis 10?',
		'rueckblick' => 'Was hat sich diese Woche bei dir bewegt?',
		'wieder-da' => 'Was ist passiert, und woran hast du gemerkt, dass es wieder da ist?',
	);
	return $f[ $s['id'] ] ?? 'Erzähl mir, was dir dazu gerade einfällt.';
}
function mxth_werkzeug_letzte( $id, $n = 6 ) { $o = array(); foreach ( array_reverse( mxtf_daten() ) as $x ) { if ( ( $x['t'] ?? '' ) === $id && ! empty( $x['f'] ) ) { $o[] = $x; if ( count( $o ) >= $n ) { break; } } } return $o; }
function mxth_werkzeug_text( $id, $x ) { $t = ''; foreach ( mxtf_felder_fuer( $id ) as $k => $f ) { $v = trim( (string) ( $x['f'][ $k ] ?? '' ) ); if ( '' !== $v ) { $t .= '- ' . $f[0] . ': ' . mb_strimwidth( $v, 0, 500, ' …' ) . "\n"; } } return $t; }
function mxth_werkzeug_prompt( $s ) {
	$id = (string) $s['id']; $p = ''; foreach ( mxtf_felder_fuer( $id ) as $f ) { $p .= '- ' . preg_replace( '/^\d+\.\s*/', '', $f[0] ) . ( ! empty( $f[1] ) ? ' (' . $f[1] . ')' : '' ) . "\n"; }
	$kurz = in_array( $id, array( 'trigger', 'mini', 'belege' ), true ); $o = '';
	foreach ( mxth_werkzeug_letzte( $id, mxtf_einzeln( $id ) ? 1 : 5 ) as $x ) { $o .= mxth_werkzeug_text( $id, $x ); }
	return "\n\nSAMMEL-GESPRÄCH: Hier wird nichts aufgelöst und es gibt keine Phasen. Du sammelst mit {{NAME}} etwas für ihre eigene Liste, sie muss nichts selbst ausfüllen. " . $s['text'] . "\nDiese Punkte möchtest du von ihr erfahren, in deinen eigenen Worten und in der Reihenfolge, die sich ergibt:\n" . $p
		. "Stelle pro Nachricht nur EINE Frage. Was sie schon gesagt hat, fragst du nicht noch einmal. Fällt ihr nichts ein, hilf mit einer Nachfrage oder einem kleinen Beispiel, erfinde aber nichts für sie. Sie darf Punkte auslassen. " . ( $kurz ? 'Halte es sehr kurz, höchstens drei bis vier Fragen.' : 'Bleib bei jedem Punkt, bis etwas Konkretes da ist, dann geh weiter.' )
		. "\nSobald genug da ist, fasse in zwei bis drei Sätzen zusammen, was du festhältst, sag ihr, dass sie unten auf „Fertig, festhalten“ tippen kann, und setze in eine eigene letzte Zeile genau [WEITER]. Sag nie „Sitzung“, „Phase“ oder „Schritt abschließen“."
		. "\nZeigt sich etwas, das sie stark belastet, sei kurz da dafür und biete ihr an, daraus ein eigenes Thema zu machen."
		. ( '' !== $o ? "\n\nDAS STEHT SCHON IN IHRER LISTE (nicht noch einmal abfragen, darauf aufbauen" . ( mxtf_einzeln( $id ) ? ', sie darf es ergänzen oder ändern' : '' ) . "):\n" . $o : '' );
}
// Ordnet das Gespräch in die Felder des Werkzeugs ein. Rückgabe: Feld => Text, oder false, wenn die KI nicht antwortet
function mxth_werkzeug_bauen( $s, $z ) {
	if ( ! function_exists( 'mxw_claude' ) ) { return false; } $id = (string) $s['id']; $fe = mxtf_felder_fuer( $id );
	$l = ''; foreach ( $fe as $k => $f ) { $l .= '"' . $k . '" = ' . $f[0] . ( 'wert' === $k ? ' (nur die Zahl)' : '' ) . "\n"; }
	$alt = mxtf_einzeln( $id ) ? ( mxth_werkzeug_letzte( $id, 1 )[0] ?? null ) : null;
	$sys = 'Du ordnest ein Gespräch zwischen {{NAME}} und Alma in eine Liste ein. Thema: ' . $s['titel'] . ". Antworte NUR mit JSON, ein Objekt mit diesen Schlüsseln:\n" . $l . 'Regeln: Nutze nur, was {{NAME}} selbst gesagt oder ausdrücklich bestätigt hat, und erfinde nichts. Bleib nah an ihren Worten, in der Ich-Form, vollständig, aber ohne Füllwörter. Mehrere Punkte in einem Feld trennst du mit einem Zeilenumbruch. Was nicht vorkam, bekommt einen leeren Text.'
		. ( $alt ? "\nBisher steht dort:\n" . mxth_werkzeug_text( $id, $alt ) . 'Verbinde das Bisherige mit dem Neuen zu einem Text je Feld. Behalte alles, was sie nicht geändert hat.' : '' );
	$r = mxw_claude( $sys, array( array( 'role' => 'user', 'content' => "Gespräch:\n" . mxtf_transkript( $z['msgs'] ) ) ), 1500, 'wandel' ); if ( empty( $r[0] ) ) { return false; }
	$t = (string) $r[1]; $a = strpos( $t, '{' ); $b = strrpos( $t, '}' ); $j = ( false !== $a && $b > $a ) ? json_decode( substr( $t, $a, $b - $a + 1 ), true ) : null; if ( ! is_array( $j ) ) { return false; }
	$o = $alt ? (array) $alt['f'] : array();
	foreach ( array_keys( $fe ) as $k ) {
		$v = $j[ $k ] ?? ''; if ( is_array( $v ) ) { $v = implode( "\n", array_filter( $v, 'is_scalar' ) ); } $v = trim( sanitize_textarea_field( (string) $v ) );
		if ( 'wert' === $k ) { $v = preg_match( '/\d+/', $v, $m ) ? (string) max( 1, min( 10, (int) $m[0] ) ) : ''; } if ( '' !== $v ) { $o[ $k ] = mb_substr( $v, 0, 3000 ); }
	}
	return $o;
}
function mxth_werkzeug_ende( $id, $s, $z ) {
	if ( ! array_filter( (array) $z['msgs'], function ( $m ) { return 'u' === ( $m['r'] ?? '' ); } ) ) { wp_send_json_error( 'Erzähl mir zuerst etwas, dann halte ich es fest.' ); }
	@set_time_limit( 120 ); $f = mxth_werkzeug_bauen( $s, $z ); $ziel = mxtf_url( array( 'v' => 'sitzung', 'sz' => $id, 'tm' => 'fest' ) );
	if ( ! $f ) { wp_send_json_error( false === $f ? 'Das Festhalten hat gerade nicht geklappt. Dein Gespräch ist gespeichert, tippe gleich noch einmal auf „Fertig, festhalten“.' : 'Dazu habe ich noch nichts gefunden, das ich festhalten kann. Erzähl mir noch etwas mehr.' ); }
	$all = mxtf_sess(); if ( ! isset( $all[ $id ] ) ) { wp_send_json_success( $ziel ); } // doppelt getippt, schon gespeichert
	$d = mxtf_daten(); if ( mxtf_einzeln( $id ) ) { $d = array_values( array_filter( $d, function ( $x ) use ( $id ) { return $x['t'] !== $id; } ) ); }
	$d[] = array( 'id' => wp_generate_password( 8, false ), 't' => $id, 'ts' => current_time( 'timestamp' ), 'f' => $f ); mxtf_save_daten( $d );
	mxtf_archiv_add( $s['titel'], $z['msgs'] ); mxtf_chat_merken( $id, $s['titel'], $z['msgs'] ); unset( $all[ $id ] ); mxtf_sess_save( $all );
	mxtf_ende_antwort( $ziel, $s['titel'], $z['msgs'] );
}
function mxth_switch_html() { // Übung auf der Seite „Meine andere Version“
	$l = get_user_meta( get_current_user_id(), 'mxtf_switch', true ); $l = is_array( $l ) ? $l : array(); $heute = 0; $tag = current_time( 'Y-m-d' );
	foreach ( $l as $ts ) { if ( wp_date( 'Y-m-d', (int) $ts ) === $tag ) { $heute++; } }
	return '<div class="mxk-card"><h3>Der Switch in 3 Schritten</h3><div class="mxtf-sw"><div><b>1. Atem</b><br>Drei langsame Atemzüge, lang ausatmen. Der Körper wird weich.</div><div><b>2. Körper</b><br>Stell dich oder setz dich wie sie: Schultern, Blick, Kiefer, Stimme.</div><div><b>3. Satz und Bild</b><br>Ihren Satz innerlich sagen, ihr Bild sehen und fühlen. Dann wollen: Ich bin sie.</div></div><p>' . mxtf_form( 'mxtf_switch', array(), 'Switch gemacht', 'mxk-btn' ) . ' <span class="mxk-small">Heute: ' . (int) $heute . ' · insgesamt: ' . count( $l ) . '</span></p></div>';
}
function mxth_name( $id ) { // Titel für Einträge zu Oberthemen und schweren Themen
	if ( 0 === strpos( (string) $id, 'ober-' ) && function_exists( 'mxtf_sitzungen' ) ) { $a = mxtf_sitzungen(); return isset( $a[ $id ] ) ? array( $a[ $id ]['titel'], $a[ $id ]['impuls'] ) : null; }
	if ( function_exists( 'mxsw_thema' ) && ( $t = mxsw_thema( $id ) ) ) { return array( $t['titel'], $t['impuls'] ); }
	return null;
}
function mxth_ist( $s ) { return is_array( $s ) && in_array( $s['typ'] ?? '', array( 'sitzung', 'positiv', 'werkzeug' ), true ); }

// Stand eines Themas: offen | arbeit | pruefen (integriert, kurze Nachprüfung steht an) | integriert
function mxth_begonnen( $z ) { if ( ! is_array( $z ) ) { return false; } if ( ! empty( $z['gest'] ) || (int) ( $z['step'] ?? 0 ) > 0 ) { return true; } foreach ( (array) ( $z['msgs'] ?? array() ) as $m ) { if ( 'u' === ( $m['r'] ?? '' ) ) { return true; } } return false; }
function mxth_stand( $id, $p = null, $sess = null ) {
	$p = null === $p ? mxtf_prog() : $p; $sess = null === $sess ? mxtf_sess() : $sess;
	if ( isset( $sess[ $id ] ) && mxth_begonnen( $sess[ $id ] ) ) { return 'arbeit'; }
	if ( isset( $p['wdh'][ $id ] ) ) { return 'arbeit'; }
	if ( isset( mxth_werkzeuge()[ $id ] ) ) { return mxtf_zahl( $id ) ? 'gesammelt' : 'offen'; }
	if ( ! isset( $p['done'][ $id ] ) ) { return 'offen'; }
	if ( empty( $p['done'][ $id ]['geloest'] ) ) { return 'arbeit'; }
	return isset( $p['np'][ $id ] ) && (int) $p['np'][ $id ] <= current_time( 'timestamp' ) ? 'pruefen' : 'integriert';
}
function mxth_stand_name( $s ) { return array( 'offen' => array( '○', 'offen' ), 'arbeit' => array( '◐', 'in Arbeit' ), 'pruefen' => array( '🔁', 'integriert, Alma fragt kurz nach' ), 'integriert' => array( '●', 'integriert' ), 'gesammelt' => array( '📝', 'festgehalten' ) )[ $s ] ?? array( '○', 'offen' ); }
// Alle begonnenen Themen, neueste zuerst: array( id => array( stand, ts, sitzung ) )
function mxth_meine() {
	$p = mxtf_prog(); $se = mxtf_sess(); $o = array();
	foreach ( mxtf_sitzungen() as $id => $s ) {
		if ( ! mxth_ist( $s ) ) { continue; } $st = mxth_stand( $id, $p, $se ); if ( 'offen' === $st ) { continue; }
		$ts = (int) ( $p['done'][ $id ]['ts'] ?? ( 'werkzeug' === $s['typ'] ? ( mxth_werkzeug_letzte( $id, 1 )[0]['ts'] ?? 0 ) : 0 ) ); foreach ( (array) ( $se[ $id ]['msgs'] ?? array() ) as $m ) { $ts = max( $ts, (int) ( $m['ts'] ?? 0 ) ); }
		$o[ $id ] = array( $st, $ts, $s );
	}
	uasort( $o, function ( $a, $b ) { return $b[1] <=> $a[1]; } );
	return $o;
}
function mxth_zahlen() { $n = array( 'arbeit' => 0, 'integriert' => 0 ); foreach ( mxth_meine() as $x ) { if ( 'gesammelt' === $x[0] ) { continue; } $n[ 'arbeit' === $x[0] ? 'arbeit' : 'integriert' ]++; } return $n; }

// ---------------------------------------------------------------------------
// Die fünf Phasen: array( Schlüssel, Name, Frage, Feld im Eintrag )
// ---------------------------------------------------------------------------
function mxth_phasen_namen( $id = '' ) { return array( 'Ankommen', 'Verstehen', mxth_trauer( $id ) ? 'Raum geben' : 'Auflösen', 'Verankern', 'Rückblick' ); }
// Trauer wird nicht „aufgelöst“: Bei diesen Themen bekommt sie Raum (seit 1.987.0)
function mxth_trauer( $id ) { return in_array( (string) $id, array( 'verlust-tod', 'geburt-frueh', 'trauer' ), true ); }
function mxth_schritte( $s, $wdh = false, $alt = array() ) {
	if ( 'werkzeug' === ( $s['typ'] ?? '' ) ) { return array( array( 'wz', 'Gespräch', ( mxtf_zahl( $s['id'] ) ? 'Schön, dass du wieder da bist. Was schon in deiner Liste steht, habe ich im Blick.' : 'Schön, dass du da bist. Ich frage dich ein bisschen aus und halte alles für dich fest.' ) . "\n\n" . mxth_werkzeug_frage( $s ), '' ) ); }
	$T = (string) $s['titel']; $N = mxth_phasen_namen( $s['id'] ?? '' ); $imp = trim( (string) ( $s['impuls'] ?? '' ) ); $erkl = trim( (string) ( $s['erkl'] ?? '' ) );
	$sw = function_exists( 'mxsw_thema' ) && ! empty( $s['schwer'] ) ? mxsw_thema( (string) $s['id'] ) : null; $panik = 'panik-erstarrung' === (string) $s['id'];
	$atem = 'Nimm drei langsame Atemzüge, lang ausatmen.'; $tr = mxth_trauer( $s['id'] ?? '' );
	if ( 'positiv' === ( $s['typ'] ?? '' ) ) {
		$satz = trim( (string) ( $alt['neu'] ?? '' ) );
		return array(
			array( 'pp1', $N[0], $atem . "\n\n" . ( $wdh ? "Wir kommen auf „{$T}“ zurück." . ( '' !== $satz ? " Dein Satz war: „{$satz}“." : '' ) . ' Was hat sich seitdem gezeigt?' : "Heute geht es um etwas Gutes, das dich tragen darf: {$T}.\n\n{$imp}" ) . "\n\n" . ( ! empty( $s['ober'] ) && ! $wdh ? 'Schreib dazu einen Satz in deinen eigenen Worten auf, zum Beispiel: Ich bin immer versorgt.' : 'Schreib den Satz in deinen eigenen Worten auf.' ) . " Wie stark glaubst du ihn gerade, 0 (gar nicht) bis 10 (ganz)?", 'neu' ),
			array( 'pp2', $N[1], 'Wann hast du das schon erlebt? Erinnere dich an konkrete Situationen, in denen es sich bestätigt hat, auch kleine.', 'herkunft' ),
			array( 'pp3', $N[2], 'Gibt es etwas in dir, das widerspricht? Ein Zweifel, ein alter Gedanke, ein Gefühl im Körper? Schreib auf, was sich meldet, dann lösen wir es zusammen.', 'wahr' ),
			array( 'pp4', $N[3], "Stell dir vor, es ist ganz wahr. Wie sitzt du, wie atmest du, was fühlst du im Körper? Und woran erinnerst du dich im Alltag daran: eine Geste, ein Ort, ein Atemzug oder ein Wort? Wir machen daraus einen Wenn-Dann-Satz.", 'tun' ),
			array( 'pp5', $N[4], 'Wie stark glaubst du deinen Satz jetzt, 0 (gar nicht) bis 10 (ganz)? Und fühlt er sich fest an, oder möchtest du noch einmal üben?', '' ),
		);
	}
	if ( $wdh ) {
		$satz = trim( (string) ( $alt['neu'] ?? '' ) ); $task = trim( (string) ( $alt['task'] ?? '' ) );
		$a1 = "Wir kommen auf „{$T}“ zurück. {$atem}" . ( '' !== $satz ? "\n\nDein neuer Satz war: „{$satz}“" : '' ) . ( '' !== $task ? "\nDeine Übung war: {$task}" : '' ) . "\n\nWas hat sich seitdem bewegt, und wann war das Thema wieder da? Wie stark belastet es dich gerade, 0 (gar nicht) bis 10 (sehr stark)?";
	} elseif ( $sw ) {
		$a1 = "Schön, dass du da bist. Heute geht es um: {$T}.\n\n" . $sw['impuls'] . "\n\nDu bestimmst Tempo, Tiefe und wie viel du sagst. Du musst nichts erzählen, was du nicht erzählen willst.\n\n{$atem} Wie stark belastet dich das Thema gerade, 0 (gar nicht) bis 10 (sehr stark)? Danach suchen wir zuerst einen sicheren Halt für dich.";
	} else {
		$satz0 = false !== mb_strpos( $imp, '…' ); // Satzanfänge zum Weiterschreiben statt einer Frage
		$a1 = 'Schön, dass du da bist. Heute geht es um: ' . $T . ( preg_match( '/[?!.]$/u', $T ) ? '' : '.' ) . "\n\n" . ( '' !== $erkl ? $erkl . "\n\n" : '' ) . $atem . ( '' === $imp ? '' : ( $satz0 ? "\n\nSchreib spontan weiter, ohne lange nachzudenken: „{$imp}“" : ( ! empty( $s['ober'] ) ? "\n\n{$imp}" : "\n\nEine Frage zum Einstieg: „{$imp}“" ) ) ) . ( $satz0 ? "\n\nWelcher deiner Sätze ist der stärkste?" : "\n\nWie zeigt sich das bei dir?" ) . " Und wie stark belastet es dich gerade, 0 (gar nicht) bis 10 (sehr stark)?";
	}
	$a2 = $panik ? 'Beschreib deinen Zustand in Körperworten: Panik, Erstarrung oder ein Wechsel zwischen beiden. Wo sitzt er, wie fühlt er sich an? Du musst nicht wissen, woher er kommt.'
		: ( $sw ? $sw['naeher'] . "\n\nSchau dabei von außen darauf, wie auf eine Szene in einem Film. Ein Satz reicht." : 'Denk an eine konkrete Situation aus letzter Zeit, in der es da war. Was ist passiert, und was hast du dabei gefühlt? Von dort aus finden wir heraus, was dahintersteckt und woher es kommt.' );
	return array(
		array( 'ph1', $N[0], $a1, 'sit' ),
		array( 'ph2', $N[1], $a2, 'gedanke' ),
		array( 'ph3', $N[2], $panik ? 'Jetzt darf sich dein Körper in ganz kleinen Schritten wieder bewegen. Schau dich langsam im Raum um und nenn mir drei Dinge, die du siehst. Was verändert sich dabei in dir?' : ( $tr ? 'Jetzt geben wir dem Raum, was noch da ist. Es muss nichts weg. Setz dich bequem hin, Füße am Boden. Wo spürst du es gerade im Körper, und wie fühlt es sich dort an? Wenn du nichts spürst, schreib mir einfach das, dann gehen wir einen anderen Weg.' : 'Jetzt lösen wir es auf, nicht nur im Kopf. Setz dich bequem hin, Füße am Boden. Wo spürst du das Thema gerade im Körper, und wie fühlt es sich dort an? Wenn du nichts spürst, schreib mir einfach das, dann gehen wir einen anderen Weg.' ), '' ),
		array( 'ph4', $N[3], ( $tr ? 'Was darf bleiben, und was darf leichter werden? Schau als Beobachter von außen liebevoll auf dich: Welcher ehrliche Satz tut dir jetzt gut?' : 'Was hat jetzt Platz, wo vorher das Alte war? Schau als Beobachter von außen auf dich: Welcher neue, ehrliche Satz fühlt sich stimmig an?' ) . "\n\nDanach machen wir daraus eine kleine Übung für deinen Alltag, als Wenn-Dann-Satz.", 'tun' ),
		array( 'ix', $N[4], $tr ? "Jetzt schauen wir, wie es dir damit geht. Es muss nicht vorbei sein.\n\n1. Wie stark belastet es dich jetzt, 0 (gar nicht) bis 10 (sehr stark)?\n2. Kann es da sein, ohne alles andere zu überdecken?\n3. Wenn die Welle wiederkommt: Wie lange brauchst du ungefähr, bis du wieder Halt spürst (Minuten, Stunden, Tage)?" : "Jetzt schauen wir, wie du zu dem Thema stehst. Es muss nicht verschwunden sein.\n\n1. Wie stark belastet es dich jetzt, 0 (gar nicht) bis 10 (sehr stark)?\n2. Kann es da sein, ohne dass es dich steuert?\n3. Wenn es dich das nächste Mal erwischt: Wie lange brauchst du wohl, bis du wieder bei dir bist (Sekunden, Minuten, Stunden, Tage)?", 'erholung' ),
	);
}
function mxth_neu( $key ) { return in_array( (string) $key, array( 'ph1', 'ph2', 'ph3', 'ph4', 'ix', 'pp1', 'pp2', 'pp3', 'pp4', 'pp5', 'wz' ), true ); }

// Almas Auftrag je Phase
function mxth_prompt( $step, $s, $z ) {
	$k = (string) $step[0]; if ( ! mxth_neu( $k ) ) { return ''; } if ( 'wz' === $k ) { return mxth_werkzeug_prompt( $s ); }
	$sw = function_exists( 'mxsw_thema' ) && ! empty( $s['schwer'] ) ? mxsw_thema( (string) $s['id'] ) : null; $schwer = function_exists( 'mxsw_ist_schwer' ) && mxsw_ist_schwer( (string) $s['id'] ); $panik = 'panik-erstarrung' === (string) $s['id'];
	$dos = "\nDOSIERUNG BEI DIESEM SCHWEREN THEMA: Frage, bevor es in die Tiefe geht, einmal nach ihrem Platz (0 bis 10: innen eng und dicht bis ruhig und klar). Ab 6 geht es weiter. Bei 4 oder 5 kurz erden (lang ausatmen, Füße in den Boden, drei Dinge sehen) und behutsamer weitermachen. Bei 3 oder weniger heute nur stabilisieren (sicherer Ort, Anker) und ihr sagen, dass sie jederzeit hierher zurückkommen kann. Arbeite in kleinen Dosen von ein bis zwei Minuten, pendle zwischen dem Schweren und dem sicheren Ort, lass Szenen nur von außen ansehen und frage nie nach Details. Jede Dosis endet im Sicheren. Zeigt sich Überflutung (Zittern, Wegtreten, Leere, sehr kurze Antworten), verlangsame sofort und hol sie ins Hier und Jetzt.";
	$zahl = "\nZAHL FESTHALTEN: Sobald {{NAME}} in dieser Phase die Zahl von 0 bis 10 nennt, schreibe ganz am Ende in eine eigene Zeile [ZAHL:n], mit ihrer Zahl statt n. Nur mit einer Zahl, die sie selbst zu dieser Frage genannt hat, nie mit einer Zeitangabe oder dem Platz. Fehlt sie, frage einmal kurz nach.";
	$o = "\n\nTHEMEN-GESPRÄCH: Das ist kein Kurs und kein Programm. {{NAME}} hat sich dieses Thema selbst ausgesucht. Es gibt fünf Phasen (" . implode( ', ', mxth_phasen_namen( $s['id'] ?? '' ) ) . "). Innerhalb einer Phase führst du ein echtes Gespräch in ihrem Tempo, eine Frage nach der anderen, kein Abfragen. Sag nie „Sitzung“, „Lektion“ oder „Kurs“, nenne es Thema oder Gespräch.";
	if ( 'ph1' === $k ) {
		$o .= "\nPHASE ANKOMMEN: Sie soll da sein und kurz sagen, was los ist. Kläre, wie sich das Thema bei ihr heute zeigt und was sie sich davon wünscht. Zwei bis drei Austausche genügen, noch nichts auflösen und nicht nach der Herkunft fragen." . $zahl;
		if ( $sw && ! $panik ) { $o .= "\nHALT ZUERST: Baue mit ihr einen sicheren Ort und einen Anker (Geste, Wort oder Bild) auf, bevor ihr weitergeht. Hilfsfrage: " . $sw['ress']; }
	} elseif ( 'ph2' === $k ) {
		$o .= $panik ? "\nPHASE VERSTEHEN: Bleib nur beim Körper, ohne Geschichte und ohne Ursachensuche. Finde mit ihr heraus, welcher Zustand es ist, woran sie ihn früh merkt und welchen Satz ihr Körper damit sagt (zum Beispiel: Ich muss mich schützen)."
			: "\nPHASE VERSTEHEN: Führe sie im Gespräch zu vier Dingen, in der Reihenfolge, die sich natürlich ergibt: (1) was sie in der Situation fühlt und wo im Körper, (2) welcher Satz über sie selbst dahintersteckt, wörtlich in ihren Worten, (3) woher sie ihn kennt, wer ihn gesagt oder vorgelebt hat, das muss nicht die Kindheit sein, (4) welcher Aspekt ihn spricht, was er ihr bringt, wovor er sie schützt und was sein Gegenpol ist. Prüfe dann kurz mit ihr, ob der Satz wirklich wahr ist. Was sie schon gesagt hat, fragst du nicht noch einmal. Der Beobachter ist kein Aspekt. Die Urangst behauptest du nicht. Fasse am Ende in zwei Sätzen zusammen, was ihr gefunden habt.";
		if ( $sw && ! $panik ) { $o .= "\nHilfsfrage für den Satz: " . $sw['schluss']; }
		if ( $schwer && ! $panik ) { $o .= $dos; }
	} elseif ( 'ph3' === $k || 'pp3' === $k ) {
		$o .= "\nPHASE " . ( mxth_trauer( $s['id'] ?? '' ) ? 'RAUM GEBEN' : 'AUFLÖSEN' ) . ": Wähle aus deinem Werkzeugkasten EINE Methode, die zu dem passt, was sie gesagt hat: Sitzt es im Körper, nimm eine Körpermethode. Hängt es an einer Szene oder einem Alter, arbeite mit dem Anteil oder der Szene. Gehört der Satz jemand anderem, gib ihn zurück. Hält ein Schwur, ein Gewinn oder ein Band es fest, löse das. Sag in einem Satz, was ihr jetzt macht und warum es passt, dann leite an. Frage danach, was sich verändert hat, auch mit der Zahl 0 bis 10. Trägt eine Methode nicht (die Zahl bewegt sich nicht, sie kommt nicht hinein oder mag sie nicht), wechsle ohne Aufhebens zu einer anderen Art von Methode. Ein bis drei Methoden pro Gespräch, nie mehrere gleichzeitig und keine Liste zum Aussuchen. [WEITER] erst, wenn es spürbar leichter ist, sie es halten kann oder nach drei Methoden klar ist, was heute noch offen bleibt. Das ist dann auch in Ordnung.";
		if ( mxth_trauer( $s['id'] ?? '' ) ) { $o .= "\nHIER GEHT ES UM TRAUER: Hier wird nichts aufgelöst, die Trauer bekommt Raum. Sprich nie von Auflösen, Loswerden oder Abschließen. Ziel ist, dass sie es halten kann und die Liebe bleiben darf. Geht es ihr nicht um einen Verlust, sondern um die eigene Geburt oder frühe Zeit, gib ebenso dem Raum, was da ist."; }
		if ( $sw && ! $panik ) { $o .= "\nFür die Begegnung mit dem Teil von damals: " . $sw['teil']; }
		if ( $panik ) { $o .= "\nNUR KÖRPERMETHODEN: Orientierung im Raum, kleine Bewegungen (Finger, Hände, Kopf, Füße), Ausatmen mit Ton, Pendeln zu einer neutralen Stelle. Keine Szenen, keine Geschichte, immer winzige Schritte."; }
		if ( 'ph3' === $k && $schwer ) { $o .= $dos; }
		$o .= function_exists( 'mxtf_werkzeugkasten' ) ? mxtf_werkzeugkasten() : '';
	} elseif ( 'ph4' === $k || 'pp4' === $k ) {
		$o .= 'ph4' === $k ? "\nPHASE VERANKERN: Zuerst der neue Satz: Lass sie ihn als Beobachter zuerst in der dritten Person mit dem eigenen Vornamen sagen, danach in der Ich-Form. Er muss ehrlich sein, nicht perfekt. Lass sie ihn kurz im Körper spüren. Erst danach die kleine Wenn-Dann-Übung für den Alltag." : "\nPHASE VERANKERN: Lass sie den Satz im Körper spüren (Haltung, Atem, Bild) und mit einer Geste oder einem Wort verbinden. Daraus wird die kleine Wenn-Dann-Übung.";
	} elseif ( 'ix' === $k ) {
		$o .= "\nPHASE RÜCKBLICK: Vergleiche ehrlich mit dem Anfang" . ( isset( $z['bv'] ) ? ' (Belastung am Anfang: ' . (int) $z['bv'] . ')' : '' ) . ". Fasse in zwei bis drei Sätzen zusammen, was sie erkannt hat, was sich gelöst hat, ihren neuen Satz und ihre Übung." . $zahl;
	} elseif ( 'pp1' === $k ) { $o .= "\nPHASE ANKOMMEN: Es geht um einen Satz, der sie trägt, nicht um ein Problem. Hilf ihr, ihn in eigenen Worten zu formulieren." . $zahl;
	} elseif ( 'pp2' === $k ) { $o .= "\nPHASE VERSTEHEN: Sammle mit ihr zwei bis drei echte Erlebnisse, die den Satz bestätigen, je konkreter, desto besser.";
	} elseif ( 'pp5' === $k ) { $o .= "\nPHASE RÜCKBLICK: Fasse kurz zusammen, was den Satz trägt, und nenne ihren Anker." . $zahl; }
	return $o . "\nHat sie zu diesem Thema gerade nichts, ist das in Ordnung: Sag ihr, dass sie das Gespräch pausieren und oben jederzeit ein anderes Thema wählen kann.";
}
// Liest [ZAHL:n] aus Almas Antwort und entfernt die Marke. Gibt die Zahl zurück oder null.
function mxth_zahl( &$t ) {
	$n = null; if ( preg_match( '/\[\s*ZAHL\s*:\s*(10|[0-9])\s*\]/iu', (string) $t, $m ) ) { $n = (int) $m[1]; }
	$t = trim( (string) preg_replace( '/\s*\[\s*ZAHL\s*:[^\]]*\]/iu', '', (string) $t ) ); return $n;
}
// Der rote Faden füllt beim Abschluss den Eintrag zum Thema (Situation, Satz, Herkunft, Aspekt, Gefühl, neuer Satz)
function mxth_faden_felder( $f, $faden, $pos = false ) {
	$k = array( 'SITUATION' => 'sit', 'SATZ' => $pos ? 'neu' : 'gedanke', 'HERKUNFT' => 'herkunft', 'ASPEKT' => 'schutz', 'GEFUEHL' => 'gef', 'WAHR' => 'wahr', 'NEU' => 'neu', 'FREI' => 'frei' );
	foreach ( $k as $a => $b ) { $v = trim( (string) ( $faden[ $a ] ?? '' ), " \t\n\r\"“”„" ); if ( '' !== $v ) { $f[ $b ] = $v; } }
	return $f;
}
function mxth_leiste( $ak, $zw = false, $id = '' ) {
	$h = '<div class="mxth-ph">'; foreach ( mxth_phasen_namen( $id ) as $i => $n ) { $ok = $i < $ak || ( $i === $ak && $zw ); $h .= '<div class="' . ( $ok ? 'ok' : ( $i === $ak ? 'on' : '' ) ) . '"><i>' . ( $ok ? '✓' : ( $i + 1 ) ) . '</i><span>' . esc_html( $n ) . '</span></div>'; }
	return $h . '</div>';
}

// ---------------------------------------------------------------------------
// Die Seite „Meine Themen“
// ---------------------------------------------------------------------------
function mxth_css() {
	$w = 'html body .mxkt.mxal.mxal.mxal.mxal.mxal.mxal .mxk-card '; // die Karten liegen direkt auf der Bühne, damit sie den Look von Alma bekommen (77b)
	return '<style>.mxth-g{display:grid;grid-template-columns:1fr 1fr;gap:12px}@media(max-width:700px){.mxth-g{grid-template-columns:1fr}}'
		. $w . 'select{width:100%;box-sizing:border-box;padding:12px 14px;border:1px solid #b8932f!important;border-radius:12px;background:#fffdf6!important;color:#241800!important;-webkit-text-fill-color:#241800!important;font:inherit;font-size:16px}' . $w . 'select:disabled{opacity:.55}'
		. '.mxth-g label{display:block;margin:0 0 5px;font-weight:700}.mxth-e{margin:12px 0 0;min-height:3em;line-height:1.5}.mxth-d{border-top:1px solid rgba(184,147,47,.35);padding:8px 0}.mxth-d>summary{cursor:pointer;font-weight:700;padding:4px 0}.mxth-l{list-style:none;margin:0;padding:0}'
		. $w . 'a.mxth-z{display:grid;grid-template-columns:22px minmax(0,1fr) auto;gap:10px;align-items:center;padding:11px 4px;border-top:1px solid rgba(184,147,47,.35);text-decoration:none!important;color:#241800!important;-webkit-text-fill-color:#241800!important}' . $w . '.mxth-l li:first-child a.mxth-z{border-top:0}'
		. '.mxth-z b{display:block;line-height:1.3}.mxth-z small{display:block;opacity:.8}.mxth-z em{font-style:normal;font-weight:800;white-space:nowrap}.mxth-z i{font-style:normal;text-align:center}'
		. '.mxth-ph{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:6px;margin:10px 0 0}.mxth-ph div{text-align:center;font-size:.78rem;line-height:1.2;color:#5a567a}.mxth-ph i{display:block;width:26px;height:26px;margin:0 auto 3px;border-radius:50%;border:2px solid #c9b98a;font-style:normal;font-weight:800;line-height:22px;box-sizing:border-box}.mxth-ph span{overflow-wrap:anywhere}.mxth-ph .on{color:#241800;font-weight:800}.mxth-ph .on i{background:#d9b95f;border-color:#b8932f;color:#241800}html body .mxth-ph.mxth-ph .ok i{background:#1f8a5b;border-color:#1f8a5b;color:#fff!important;-webkit-text-fill-color:#fff!important}'
		. '.mxth-m{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:0 22px}.mxth-m>div{padding:10px 0;border-top:1px solid rgba(184,147,47,.35)}.mxth-m b{display:block;line-height:1.3}.mxth-m p{margin:2px 0 0;line-height:1.45}@media(max-width:700px){.mxth-m{grid-template-columns:1fr}.mxth-ph{gap:1px;margin:10px -8px 0}.mxth-ph div{font-size:.66rem;letter-spacing:-.01em}.mxth-ph span{white-space:nowrap}}</style>';
}
function mxth_html() {
	$p = mxtf_prog(); $se = mxtf_sess(); $nm = mxtf_name(); $D = array(); $o1 = '<option value="">Bitte wählen</option>';
	foreach ( mxtf_programm() as $m ) {
		$u = array();
		foreach ( $m['sitzungen'] as $s ) { $st = mxth_ist( $s ) ? mxth_stand( $s['id'], $p, $se ) : 'offen'; $u[] = array( $s['id'], $s['titel'] . ( 'offen' === $st ? '' : ' (' . mxth_stand_name( $st )[1] . ')' ), trim( (string) ( ! empty( $s['erkl'] ) ? $s['erkl'] : ( $s['text'] ?? ( $s['impuls'] ?? '' ) ) ) ), 'offen' === $st ? 0 : 1 ); }
		$D[ $m['id'] ] = $u; $o1 .= '<option value="' . esc_attr( $m['id'] ) . '">' . esc_html( mxth_rein( $m['titel'] ) ) . '</option>';
	}
	$u = array(); foreach ( mxth_eigene() as $id => $s ) { $st = mxth_stand( $id, $p, $se ); $u[] = array( $id, $s['titel'] . ( 'offen' === $st ? '' : ' (' . mxth_stand_name( $st )[1] . ')' ), 'Dein eigenes Thema.', 'offen' === $st ? 0 : 1 ); }
	$D['eigen'] = $u; $o1 .= '<option value="eigen">✍️ Eigenes Thema</option>';
	$h = mxth_css() . mxth_empfehlung_html() . '<div class="mxk-card"><h3 style="margin-top:0">Was möchtest du anschauen?</h3>'
		. '<div class="mxth-g"><div><label for="mxth-o">Oberthema</label><select id="mxth-o">' . $o1 . '</select></div><div><label for="mxth-u">Unterthema (wenn du magst)</label><select id="mxth-u" disabled><option value="">Erst das Oberthema wählen</option></select></div></div>'
		. '<p class="mxth-e" id="mxth-e">' . esc_html( $nm ) . ' geht dein Thema in fünf Phasen mit dir durch: Ankommen, Verstehen, Auflösen, Verankern, Rückblick. Du kannst jederzeit pausieren.</p>'
		. '<p style="margin:12px 0 0"><button type="button" class="mxk-btn" id="mxth-los" disabled>Mit ' . esc_html( $nm ) . ' beginnen</button></p></div>';
	$l = '';
	foreach ( mxth_meine() as $id => $x ) {
		$n = mxth_stand_name( $x[0] ); $d = $p['done'][ $id ] ?? array(); $z = $se[ $id ] ?? null;
		$sub = $n[1]; if ( is_array( $z ) && mxth_begonnen( $z ) && 'werkzeug' !== $x[2]['typ'] ) { $sub .= ' · Phase ' . esc_html( mxth_phasen_namen( $id )[ min( 4, (int) $z['step'] ) ] ); } $sub .= $x[1] ? ' · ' . wp_date( 'j.n.Y', $x[1] ) : '';
		$zl = isset( $d['bv'], $d['bn'] ) ? '<em title="vorher und nachher, 0 bis 10">' . (int) $d['bv'] . ' → ' . (int) $d['bn'] . '</em>' : '<em></em>';
		$l .= '<li><a class="mxth-z" href="' . esc_url( mxtf_url_sitzung( $id ) ) . '"><i aria-hidden="true">' . $n[0] . '</i><span><b>' . esc_html( $x[2]['titel'] ) . '</b><small>' . esc_html( $sub ) . '</small></span>' . $zl . '</a></li>';
	}
	$h .= '<div class="mxk-card"><h3 style="margin-top:0">Meine Themen</h3>' . ( '' !== $l ? '<p class="mxk-small" style="margin:0 0 6px">Rechts steht, wie stark dich das Thema vorher und nachher belastet hat, 0 bis 10. Bei guten Sätzen, wie stark du sie glaubst.</p><ul class="mxth-l">' . $l . '</ul>' : '<p style="margin:0">Hier sammeln sich deine Themen, sobald du eines beginnst: in Arbeit oder integriert, mit den Zahlen vorher und nachher.</p>' ) . '</div>';
	$h .= ( function_exists( 'mxfx_vorschlag_html' ) ? mxfx_vorschlag_html() : '' ) . mxth_neu_html() . '<template id="mxth-mn">' . mxth_menu_html() . '</template>';
	// Das Menü links bekommt nach jedem Gespräch den neuen Stand
	return $h . '<script>(function(){var g=document.querySelector(".mxb-grp[data-g=k]"),t=document.getElementById("mxth-mn");if(g&&t){g.innerHTML=t.innerHTML;var x=g.querySelector("a.mxb-i");if(x)x.classList.add("on")}' . ( 'neu' === sanitize_key( $_GET['tm'] ?? '' ) ? 'var ei=document.querySelector(".mxb-eig");if(ei)ei.innerHTML="";' : '' ) . '})();(function(){var D=' . wp_json_encode( $D, JSON_HEX_TAG | JSON_HEX_AMP ) . ',U=' . wp_json_encode( mxtf_url_sitzung( 'XIDX' ) ) . ',o=document.getElementById("mxth-o"),u=document.getElementById("mxth-u"),e=document.getElementById("mxth-e"),b=document.getElementById("mxth-los"),T=' . wp_json_encode( $nm ) . ',NE=' . wp_json_encode( mxtf_url( array( 'v' => 'eigene' ) ) ) . ';if(!o)return;'
		. 'function opt(v,t){var x=document.createElement("option");x.value=v;x.textContent=t;return x}'
		. 'function info(){var l=D[o.value];b.disabled=!l;if(!l)return;var f=null;l.forEach(function(x){if(x[0]===u.value)f=x});if(o.value==="eigen"&&!f){e.textContent="Etwas, das in keiner Liste steht? Gib ihm einen Namen, dann geht "+T+" es genauso mit dir durch.";b.textContent="Eigenes Thema anlegen";return}e.textContent=f?f[2]:T+" findet mit dir heraus, worum es dir bei diesem Oberthema genau geht.";b.textContent=f&&f[3]?"Weitermachen mit "+T:"Mit "+T+" beginnen"}'
		. 'o.addEventListener("change",function(){var l=D[o.value];u.innerHTML="";u.disabled=!l;u.appendChild(opt("",l?(o.value==="eigen"?"Neues Thema anlegen":"Noch offen, "+T+" hilft mir"):"Erst das Oberthema wählen"));(l||[]).forEach(function(x){u.appendChild(opt(x[0],x[1]))});info()});u.addEventListener("change",info);'
		. 'b.addEventListener("click",function(){if(!o.value)return;var x=o.value==="eigen"&&!u.value?NE:U.replace("XIDX",u.value||("ober-"+o.value));b.disabled=true;b.textContent="Einen Moment …";(window.mxbNav||function(y){location.href=y})(x)})})();</script>';
}

// ---------------------------------------------------------------------------
// Ein Thema: Gespräch mit Alma, darunter alles, was dabei festgehalten wurde (kein Formular zum Selbstausfüllen mehr, seit 1.976.0)
// ---------------------------------------------------------------------------
function mxth_empfehlung_offen() { if ( ! function_exists( 'mxagk_themen_stand' ) || ! function_exists( 'mxagk_ok' ) || ! mxagk_ok() ) { return false; } $x = mxagk_themen_stand(); return $x[1] > 0 && $x[0] < $x[1]; }
function mxth_empfehlung_html() {
	if ( ! mxth_empfehlung_offen() ) { return ''; } $x = mxagk_themen_stand();
	return '<div class="mxk-card"><h3 style="margin-top:0">⭐ Mach bitte zuerst den Grundkurs</h3><p style="margin:0 0 6px"><b>Unsere dringende Empfehlung: zumindest Teil 1 und Teil 2.</b> Sie sind das Fundament, auf dem alle Themen aufbauen. Ohne sie kratzt du leicht nur an der Oberfläche.</p><p style="margin:0 0 12px">Drückt gerade etwas Akutes, kannst du hier trotzdem sofort beginnen.</p>'
		. '<p style="margin:0"><a class="mxk-btn" href="' . esc_url( mxtf_url( array( 'v' => 'grundkurs', 'gk' => mxagk_begonnen() && '' !== mxagk_naechste() ? mxagk_naechste() : 'einfuehrung' ) ) ) . '">Zum Grundkurs</a> <span class="mxk-small" style="margin-left:8px">' . (int) $x[0] . ' von ' . (int) $x[1] . ' Lektionen geschafft</span></p></div>';
}
function mxth_eigen_leiste( $id ) { // eigenes Thema umbenennen oder löschen
	$e = mxtf_eigene(); if ( ! isset( $e[ $id ] ) ) { return ''; }
	$kn = 'min-height:36px!important;padding:0 14px!important;font-size:13px!important;line-height:1!important;border-radius:10px!important;width:auto!important'; $u = esc_url( admin_url( 'admin-post.php' ) ); $n = wp_nonce_field( 'mxtf', '_wpnonce', true, false );
	return '<div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;margin:0 0 10px">'
		. '<form method="post" action="' . $u . '" style="flex:1 1 220px;display:flex;gap:6px;margin:0"><input type="hidden" name="action" value="mxtf_eigen_name"><input type="hidden" name="t" value="' . esc_attr( $id ) . '">' . $n . '<input type="text" name="name" maxlength="80" value="' . esc_attr( $e[ $id ] ) . '" aria-label="Name des Themas" style="flex:1;min-width:0;box-sizing:border-box;min-height:36px;padding:0 10px;font-size:14px"><button class="mxk-btn mxk-btn2" style="' . $kn . '">Umbenennen</button></form>'
		. '<form method="post" action="' . $u . '" style="margin:0" onsubmit="return confirm(\'Thema wirklich löschen? Dein Stand und alles, was dazu festgehalten ist, wird auch gelöscht. Das geht nicht rückgängig.\')"><input type="hidden" name="action" value="mxtf_eigen_weg"><input type="hidden" name="t" value="' . esc_attr( $id ) . '">' . $n . '<button class="mxk-btn mxk-btn2" style="' . $kn . '" aria-label="Thema löschen">🗑 Löschen</button></form></div>';
}
function mxth_seite_html( $id ) {
	$s = mxtf_sitzungen()[ $id ] ?? null; if ( ! mxth_ist( $s ) ) { return mxtf_sitzung_html( $id ); }
	$neu = 'werkzeug' !== $s['typ'] && 'offen' === mxth_stand( $id ) && ! isset( $_GET['los'] );
	return mxth_css() . ( ! empty( $s['eigen'] ) ? mxth_eigen_leiste( $id ) : '' ) . ( $neu ? mxth_empfehlung_html() : '' ) . ( 'andere-version' === $id ? mxth_switch_html() : '' ) . mxtf_sitzung_html( $id ) . mxth_eintraege_html( $s );
}
function mxth_eintrag_html( $x, $pos, $wz = '' ) {
	$l = '' !== $wz ? array_map( function ( $f ) { return preg_replace( '/^\d+\.\s*/', '', $f[0] ); }, mxtf_felder_fuer( $wz ) ) : ( $pos ? array( 'neu' => 'Mein Satz', 'herkunft' => 'Wann ich es erlebt habe', 'gef' => 'Gefühl im Körper', 'wahr' => 'Was sich dagegen meldet', 'tun' => 'Meine kleine Übung', 'frei' => 'Was ich noch erkannt habe' )
		: array( 'sit' => 'Situation', 'gef' => 'Gefühl und Körper', 'gedanke' => 'Alter Satz', 'herkunft' => 'Woher er kommt', 'schutz' => 'Der Aspekt dahinter', 'wahr' => 'Ist er wahr?', 'neu' => 'Neuer Satz', 'tun' => 'Meine kleine Übung', 'erholung' => 'Wie ich jetzt dazu stehe', 'frei' => 'Was ich noch erkannt habe' ) );
	$h = ''; foreach ( $l as $k => $n ) { $v = trim( (string) ( $x['f'][ $k ] ?? '' ) ); if ( '' !== $v ) { $h .= '<div><b>' . esc_html( $n ) . '</b><p style="white-space:pre-wrap">' . esc_html( $v ) . '</p></div>'; } }
	return '<div class="mxth-m">' . $h . '</div>';
}
// Beim Unterthema seine Einträge, beim Oberthema alle aus dem ganzen Oberthema, nach Unterthema geordnet, neueste zuerst
function mxth_eintraege_html( $s ) {
	$alle = mxtf_sitzungen(); $id = (string) $s['id']; $ids = array( $id );
	if ( ! empty( $s['ober'] ) ) { foreach ( mxtf_programm() as $m ) { if ( 'ober-' . $m['id'] === $id ) { foreach ( $m['sitzungen'] as $u ) { if ( mxth_ist( $u ) ) { $ids[] = $u['id']; } } } } }
	$g = array(); foreach ( array_reverse( mxtf_daten() ) as $x ) { if ( in_array( $x['t'] ?? '', $ids, true ) && ! empty( $x['f'] ) ) { $g[ $x['t'] ][] = $x; } }
	$nm = esc_html( mxtf_name() ); $h = '<div class="mxk-card"><h3 style="margin-top:0">📝 Festgehalten zu „' . esc_html( $s['titel'] ) . '“</h3>';
	if ( ! $g ) { return $h . '<p style="margin:0">Du musst hier nichts selbst ausfüllen. ' . $nm . ' fragt dich im Gespräch und hält alles für dich fest' . ( 'werkzeug' === $s['typ'] ? '' : ': Situation, Gefühl im Körper, alter Satz, Herkunft, Aspekt, neuer Satz und deine kleine Übung' ) . '. Nach dem Abschluss steht es hier.</p></div>'; }
	if ( 'mini' === $id ) { $w = array(); foreach ( array_slice( $g['mini'], 0, 14 ) as $x ) { if ( ! empty( $x['f']['wert'] ) ) { $w[] = wp_date( 'j.n.', (int) $x['ts'] ) . ': ' . $x['f']['wert']; } } if ( $w ) { $h .= '<p><b>Verlauf Selbstwert:</b> ' . esc_html( implode( ' · ', $w ) ) . '</p>'; } }
	$n = 0;
	foreach ( $ids as $i ) {
		if ( empty( $g[ $i ] ) ) { continue; } if ( count( $ids ) > 1 ) { $h .= '<h4 style="margin:14px 0 4px">' . esc_html( $i === $id ? 'Zum ganzen Oberthema' : $alle[ $i ]['titel'] ) . '</h4>'; }
		foreach ( $g[ $i ] as $x ) {
			$zl = isset( $x['bv'], $x['bn'] ) ? ' · ' . (int) $x['bv'] . ' → ' . (int) $x['bn'] : '';
			$h .= '<details class="mxth-d"' . ( 0 === $n++ ? ' open' : '' ) . '><summary>' . esc_html( wp_date( 'j. F Y', (int) $x['ts'] ) . $zl ) . '</summary>' . mxth_eintrag_html( $x, 'positiv' === ( $alle[ $i ]['typ'] ?? '' ), 'werkzeug' === ( $alle[ $i ]['typ'] ?? '' ) ? $i : '' ) . '<p style="margin:4px 0 12px">' . mxtf_form( 'mxtf_del', array( 'id' => $x['id'], 't' => $id ), 'Eintrag löschen' ) . '</p></details>';
		}
	}
	return $h . '</div>';
}
// Almas Methoden im freien Gespräch und beim Sprechen über einen Eintrag (fester Text, bleibt im Zwischenspeicher der KI)
function mxth_frei_prompt() {
	return "\n\nAUFLÖSEN IM FREIEN GESPRÄCH: {{NAME}} spricht hier frei mit dir, ohne Phasen und ohne Plan. Will sie nur erzählen, hör zu und bleib im Gespräch. Zeigt sich etwas, das sie belastet, versteh zuerst kurz, was los ist, und biete ihr dann in einem Satz an, es gleich hier gemeinsam aufzulösen. Sagt sie ja, nimm EINE passende Methode aus deinem Werkzeugkasten, sag kurz, was ihr macht, leite an und frage vorher und nachher nach der Zahl 0 bis 10. Trägt sie nicht, wechsle zu einer anderen Art von Methode. Höchstens drei Methoden pro Gespräch, nie als Liste zum Aussuchen. Bei schweren Erfahrungen zuerst einen sicheren Ort und einen Anker, dann nur kleine Dosen, nie nach Details fragen. Bei Panik oder Erstarrung nur Körper und Orientierung im Raum, keine Geschichte. Braucht es mehr Raum, biete ihr das passende Thema an, sie kann auch ein eigenes Thema anlegen (Gespräche, Eigenes Thema anlegen)." . ( function_exists( 'mxtf_werkzeugkasten' ) ? mxtf_werkzeugkasten() : '' );
}

// Das Menü links im Reiter „Meine Themen“: Themen in Arbeit, darunter alle Themen zum Stöbern (ohne Nummern)
function mxth_menu_html( $a = null ) {
	if ( ! $a ) { $a = function ( $ic, $t, $p, $s = '' ) { $q = array(); parse_str( $p, $q ); return '<a class="mxb-i" data-p="' . esc_attr( $p ) . '" href="' . esc_url( mxtf_url( $q ) ) . '"><i>' . $ic . '</i><span>' . esc_html( $t ) . ( '' !== $s ? '<small>' . esc_html( $s ) . '</small>' : '' ) . '</span></a>'; }; }
	$p = mxtf_prog(); $se = mxtf_sess(); $h = $a( '🧭', 'Thema wählen', 'v=pfad', 'Auswahl und meine Themen' ); $n = '';
	$zeile = function ( $id, $t, $st ) { return '<a class="mxb-i mxb-s' . ( in_array( $st, array( 'integriert', 'pruefen', 'gesammelt' ), true ) ? ' mxb-ok' : '' ) . '" data-p="' . esc_attr( 'v=sitzung&sz=' . $id ) . '" href="' . esc_url( mxtf_url_sitzung( $id ) ) . '"><i>' . ( in_array( $st, array( 'integriert', 'pruefen', 'gesammelt' ), true ) ? '✓' : ( 'arbeit' === $st ? '◐' : '○' ) ) . '</i><span>' . esc_html( $t ) . '</span></a>'; };
	foreach ( mxth_meine() as $id => $x ) { if ( 'arbeit' === $x[0] ) { $n .= $zeile( $id, $x[2]['titel'], 'arbeit' ); } }
	if ( '' !== $n ) { $h .= '<div class="mxb-g">In Arbeit</div>' . $n; }
	$h .= '<div class="mxb-g">Alle Themen</div>';
	foreach ( mxtf_programm() as $m ) {
		$l = $zeile( 'ober-' . $m['id'], 'Ganzes Oberthema', mxth_stand( 'ober-' . $m['id'], $p, $se ) ); foreach ( $m['sitzungen'] as $s ) { $l .= $zeile( $s['id'], $s['titel'], mxth_ist( $s ) ? mxth_stand( $s['id'], $p, $se ) : 'offen' ); }
		$h .= '<details class="mxb-m"><summary><b>' . esc_html( mxth_rein( $m['titel'] ) ) . '</b><em aria-hidden="true">▾</em></summary>' . $l . '</details>';
	}
	return $h;
}

// ---------------------------------------------------------------------------
// Der Reiter „Methoden“
// ---------------------------------------------------------------------------
function mxth_methoden() { static $d = null; if ( null === $d ) { $f = dirname( __DIR__ ) . '/data/alma-methoden.php'; $d = is_readable( $f ) ? (array) include $f : array(); } return $d; }
function mxth_methoden_menu( $a ) {
	$n = 0; $h = ''; foreach ( mxth_methoden() as $k => $g ) { $n += count( $g[3] ); $h .= $a( $g[0], $g[1], 'v=methoden&wt=' . $k ); }
	return $a( '✨', 'Alle Methoden', 'v=methoden', $n . ' auf einen Blick' ) . $h;
}
function mxth_methoden_html( $wt = '' ) {
	$d = mxth_methoden(); $nm = mxtf_name(); $h = mxth_css(); $eine = isset( $d[ $wt ] );
	if ( ! $eine ) { $h .= '<div class="mxk-card"><h3 style="margin-top:0">So arbeitet ' . esc_html( $nm ) . ' mit dir</h3><p style="margin:0">Das sind ihre Methoden und Werkzeuge. Du musst nichts davon auswählen oder können: ' . esc_html( $nm ) . ' nimmt, was zu deinem Thema passt, leitet dich an und wechselt, wenn etwas nicht trägt.</p></div>'; }
	foreach ( $eine ? array( $wt => $d[ $wt ] ) : $d as $g ) {
		$h .= '<div class="mxk-card"><h3 style="margin-top:0">' . esc_html( $g[0] . ' ' . $g[1] ) . '</h3><div class="mxth-m">'; foreach ( $g[3] as $x ) { $h .= '<div><b>' . esc_html( $x[0] ) . '</b><p>' . esc_html( $x[1] ) . '</p></div>'; }
		$h .= '</div>' . ( '' !== $g[2] ? '<p class="mxk-small" style="margin:12px 0 0">' . esc_html( $g[2] ) . '</p>' : '' ) . '</div>';
	}
	return $h;
}

// ---------------------------------------------------------------------------
// „Ganz neu anfangen“ (nur Leitung, immer nur die eigenen Daten)
// Nicht dabei: Grundkurs (samt Ausgangszahlen und Lebenslinie), Deep Dive, BaseCamp (Logbuch, Trigger, Satz des Tages).
// ---------------------------------------------------------------------------
function mxth_neu_schluessel( $saetze = false ) {
	$k = array( 'mxtf_prog', 'mxtf_sess', 'mxtf_chats', 'mxtf_arch', 'mxtf_d', 'mxtf_eigen', 'mxtf_switch', 'mxtf_gespr', 'mxtf_chat', 'mxtf_chat_id', 'mxtf_chat_mem', 'mxtf_gedaechtnis', 'mxal_thema', 'mxwt_tage', 'mxwt_stand', 'mxsw_erholung', 'mxfx_vorschlag', 'mxfa_fenster', 'mxfa_log', 'mxfa_nacht', 'mxfa_audio', 'mxfa_audio_n', 'mxsr_rb_alma', 'mxab_m', 'mxen_rev', 'mxen_muster', 'mxen_vor', 'mxen_vor_abg' );
	return $saetze ? array_merge( $k, array( 'mxen_d', 'mxen_gs', 'mxen_pa', 'mxen_pa_abg', 'mxen_pa_done', 'mxen_pa_trag', 'mxen_pa_vor', 'mxen_sieht', 'mxen_st_extra', 'mxen_st_ok', 'mxen_st_ueb', 'mxen_sw', 'mxen_sw_ok', 'mxen_top5' ) ) : $k;
}
function mxth_neu_html() {
	if ( ! current_user_can( 'manage_options' ) ) { return ''; }
	return '<details class="mxk-card"><summary style="cursor:pointer;font-weight:700">🧹 Ganz neu anfangen (nur Admin)</summary><p style="margin:10px 0">Löscht deine eigenen Daten in Wandel mit Alma: alle Themen mit ihrem Stand, alle Gespräche, Einträge, eigenen Themen, Tage und Almas Gedächtnis über dich. Grundkurs, Deep Dive und dein BaseCamp bleiben unberührt. Andere Nutzer sind nie betroffen.</p>'
		. '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" onsubmit="if(!confirm(\'Wirklich alles löschen? Das lässt sich nicht rückgängig machen.\')){event.preventDefault();event.stopPropagation();return false}"><input type="hidden" name="action" value="mxth_neu">' . wp_nonce_field( 'mxtf', '_wpnonce', true, false )
		. '<label style="display:flex;gap:8px;align-items:flex-start;font-weight:400;margin:0 0 12px"><input type="checkbox" name="saetze" value="1" style="margin-top:4px"><span>Auch meine tragenden Sätze, Stärken und „Meine Version“ aus Mein Raum löschen</span></label><button class="mxk-btn mxk-btn2">Alles löschen und neu anfangen</button></form></details>';
}
add_action( 'admin_post_mxth_neu', function () {
	mxtf_post_ok(); if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Kein Zugriff.' ); }
	$uid = get_current_user_id(); foreach ( mxth_neu_schluessel( ! empty( $_POST['saetze'] ) ) as $k ) { delete_user_meta( $uid, $k ); }
	mxtf_back( array( 'v' => 'pfad', 'tm' => 'neu' ) );
} );
