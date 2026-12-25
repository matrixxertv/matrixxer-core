<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
/**
 * Astralreisen mit Luna: die Bereiche „Üben“ und „Erkenntnisse“ (Seite und Kurs: modules/131-astral-luna.php).
 * Üben: Die Nacht (Abend, Weck-Nacht, Morgen-Interview), Reisen (Auf Reise gehen, Wellen-Treppe), Training am Tag, einmal pro Woche (FLUX-Nacht, Gemeinsame Nacht).
 * Erkenntnisse: Protokoll und Übungstage (131), Engpass, Dranbleiben, Wochen-Test, Gewissheit, Sinnes-Profil, Wenn-Dann-Karte.
 * Jeder Bereich hat einen festen Schlüssel (nacht:abend, ueben:still, weg:diag …), Knöpfe mit data-zu führen dorthin. Nach dem Speichern werden nur diese Bereiche neu geladen.
 * Die geführten Abläufe (Wellen-Treppe, Audio-Reise, Übungen mit Stimme) laufen im Browser mit Sprachausgabe und Glocke, der Bildschirm wird dunkel.
 * Alle Daten stehen im Nutzer-Feld mxan; Check-ins und Protokolle werden zusätzlich ins Nachtlabor (Astral-Weg) geschrieben.
 */
function mxan_d() {
	$m = get_user_meta( get_current_user_id(), 'mxan', true ); $m = is_array( $m ) ? $m : array();
	return $m + array( 'gew' => array(), 'abend' => array(), 'nacht' => array(), 'still' => array(), 'ueb' => array(), 'profil' => array(), 'wd' => array(), 'woche' => array(), 'flux' => array(), 'gn' => array(), 'ziel' => array(), 'plan' => array(), 'weck' => array() );
}
function mxan_psave( $m ) { update_user_meta( get_current_user_id(), 'mxan', $m ); }
function mxan_dat( $s ) {
	$s = sanitize_text_field( (string) $s ); $ts = preg_match( '/^\d{4}-\d{2}-\d{2}$/', $s ) ? strtotime( $s . ' 12:00:00 UTC' ) : 0;
	return ( $ts && abs( $ts - time() ) <= 2 * DAY_IN_SECONDS ) ? $s : current_time( 'Y-m-d' );
}
function mxan_plus( $d, $n ) { return gmdate( 'Y-m-d', strtotime( $d . ' 12:00:00 UTC' ) + $n * DAY_IN_SECONDS ); }

// ---- Texte -------------------------------------------------------------------------------------------------------
function mxan_tech_text( $k ) {
	$t = array(
		'seil' => 'Greife im Geist das Seil über dir und zieh dich Hand über Hand nach oben. Spür es in den Händen. Der Körper bleibt liegen.',
		'rollout' => 'Roll dich im Geist langsam zur Seite, aus dem Körper heraus, wie aus einer Matratze.',
		'lift' => 'Spür, wie dein zweiter Körper leichter wird als der erste und senkrecht nach oben schwebt, wie ein Ballon.',
		'fahrstuhl' => 'Du steigst in den Fahrstuhl. Mit jedem Stockwerk wirst du leichter. Oben öffnet sich die Tür.',
		'raum3d' => 'Stell dir dein Zimmer dreidimensional vor, Zentimeter für Zentimeter, und tritt in das Bild hinein.',
		'phantom' => 'Bewege im Geist eine Hand, ohne den Körper zu bewegen, und lass sie größer und weiter werden.',
		'pointshift' => 'Verlege deinen Ich-Punkt aus dem Kopf: in die Fußspitzen oder in eine Zimmerecke, und bleib dort.',
		'phasing' => 'Schau auf die Bilder hinter den Lidern und tritt mit deiner Wahrnehmung in eine Szene hinein.',
		'disso' => 'Nach einem Moment reiner Stille, ohne Wort und ohne Bild, setze eine einzige klare Absicht: Ich löse mich jetzt.',
		'blick' => 'Fixiere innen einen Lichtpunkt und lass dich von ihm nach innen ziehen.',
		'sternen' => 'Sieh die Lichtpunkte als Sternenfeld und flieg durch sie hindurch, auf ein Licht zu.',
		'spots' => 'Schau in die Schwärze, lass einen dunklen Fleck wachsen, bis er ein Tor wird, und geh hindurch.',
		'schlaf' => 'Atme wie im tiefen Schlaf und bleib innen wach. Dein Körper glaubt, du schläfst.',
		'beben' => 'Spür die gespannte Stille vor einem Beben, bis es von den Füßen her zu vibrieren beginnt, und lass es durch dich gehen.',
		'wieder' => 'Ruf das Gefühl deines letzten Lösens zurück, die Losgelöstheit, die Nähe zum zweiten Körper, und steigere dich hinein.',
		'bija' => 'Denke gleichmäßig und schnell die Silben OB OV OM OH, ohne sie auszusprechen.',
	);
	return $t[ $k ] ?? $t['seil'];
}
function mxan_rungen() {
	return array(
		1 => array( 'Schwere', 'Lass den Körper in die Unterlage sinken: Füße, Beine, Becken, Rücken, Arme, Kopf. Zähl die Atemzüge bis zehn.' ),
		2 => array( 'Wärme und Kribbeln', 'Atme lang aus. Spür, wie Wärme von den Füßen aufsteigt und es in Händen und Füßen kribbelt.' ),
		3 => array( 'Vibration', 'Mit dem Einatmen steigt eine Welle von den Füßen zum Kopf, mit dem Ausatmen fließt sie zurück. Lass die Wellen schneller werden.' ),
		4 => array( 'Ein Finger löst sich', 'Bewege im Geist nur einen Finger, ohne den Körper zu bewegen, und lass ihn weiter hinausgleiten.' ),
		5 => array( 'Lösen', '' ),
	);
}
function mxan_ziel_texte() {
	return array(
		'zimmer' => array( array( 'Nimm nur dein Zimmer wahr: die Wände, die Möbel, deinen Körper im Bett. Schau dich um.', 90 ), array( 'Berühre in Gedanken etwas Nahes und spür, ob es sich anders anfühlt als sonst.', 60 ) ),
		'schweben' => array( array( 'Heb dich eine Handbreit, dreh dich, gleite durch den Raum, auch durch die Wand. Alles darf leicht gehen.', 120 ) ),
		'ort' => array( array( 'Denk an einen Ort, den du gut kennst, schau dorthin und gleite hin. Schau, wie er dort wirkt.', 120 ) ),
		'licht' => array( array( 'Gleite in einen offenen Raum aus Licht und Weite. Gedanken und Gefühle wirken hier direkt. Nimm nur wahr.', 150 ) ),
		'frage' => array( array( 'Stell eine einzige klare Frage und beobachte, was kommt, ohne es zu deuten.', 150 ) ),
		'frei' => array( array( 'Du bestimmst Ziel und Richtung. Ich bin nur noch an den Rändern.', 180 ) ),
		'zielkarte' => array( array( 'Gleite zu dem Ort, an dem die Zielkarte liegt, hoch oben im Raum. Schau auf die Karte und präge dir ein, was du siehst: Zahl, Form, Farbe.', 120 ), array( 'Schau noch einmal hin und halte es fest. Gleich kehrst du zurück und schreibst es auf.', 30 ) ),
	);
}

// ---- Abläufe (Schritte für den Browser-Player): t = Text, p = Pause in Sekunden, b = Glocke vor dem Text --------------
function mxan_audio_map() {
	static $m = null; if ( null !== $m ) { return $m; }
	$f = plugin_dir_path( MXC_FILE ) . 'audio/astral/manifest.json'; $j = is_readable( $f ) ? json_decode( (string) file_get_contents( $f ), true ) : array(); $m = is_array( $j ) ? $j : array(); return $m;
}
function mxan_s( $t, $p = 0, $b = 0 ) {
	$a = mxan_audio_map()[ md5( $t ) ] ?? ''; $o = array( 't' => $t, 'p' => (int) $p, 'b' => (int) $b );
	if ( '' !== $a ) { $o['a'] = $a; } return $o;
}
function mxan_rueck_schritte() {
	return array( mxan_s( 'Komm jetzt zurück. Denk an deinen Körper, spür das Gewicht. Bewege Finger und Zehen, atme tief ein und aus. Öffne die Augen und nenne leise, wo du bist.', 12, 1 ), mxan_s( 'Trink etwas und schreib sofort auf, welche Stufe du erreicht hast und was du erlebt hast.', 0 ) );
}
function mxan_skript_wellen( $bis, $dauer, $tech ) {
	$bis = max( 1, min( 5, (int) $bis ) ); $dauer = max( 45, min( 150, (int) $dauer ) ); $R = mxan_rungen(); $o = array();
	$o[] = mxan_s( 'Leg dich bequem auf den Rücken. Handy still, Licht aus. Ruf deinen Rückkehr-Anker ab: dein Wort, deine Geste, dein Körpergefühl.', 12 );
	$o[] = mxan_s( 'Setz deine Absicht: Ich bleibe wach, während mein Körper loslässt. Jede Welle ist ein Versuch. Nichts ist verloren.', 8 );
	for ( $i = 1; $i <= $bis; $i++ ) {
		$o[] = mxan_s( 'Welle ' . $i . '.', 0, 0 );
		if ( 5 === $i ) { $o[] = mxan_s( 'Sprosse 5: Lösen.', 0, 0 ); $o[] = mxan_s( mxan_tech_text( $tech ), 0, 0 ); $o[] = mxan_s( 'Bleib ruhig, wenn es beginnt. Aufregung beendet den Zustand.', (int) round( $dauer / 2 ), 0 ); }
		else { $o[] = mxan_s( 'Sprosse ' . $i . ': ' . $R[ $i ][0] . '. ' . $R[ $i ][1], (int) round( $dauer / 2 ), 0 ); }
		$o[] = mxan_s( 'Bleib dabei. Nichts erzwingen, nur weitergehen.', (int) round( $dauer / 2 ), 0 );
		if ( $i < $bis ) { $o[] = mxan_s( 'Auftauchen. Bleib still und bewege dich nicht. Benenne in Gedanken deine Stufe: nichts, schwer, warm, Vibration, Finger, gelöst.', 20, 1 ); }
	}
	return array_merge( $o, mxan_rueck_schritte() );
}
function mxan_skript_reise( $tech, $ziel ) {
	$Z = mxan_ziel_texte(); $o = array();
	$o[] = mxan_s( 'Leg dich bequem auf den Rücken, Handy still, Licht aus. Ruf deinen Rückkehr-Anker ab und setz eine einfache Absicht für diese Reise.', 20 );
	$o[] = mxan_s( 'Entspanne den Körper. Wandere mit der Aufmerksamkeit von den Füßen bis zum Scheitel und lass jedes Körperteil schwer werden.', 90 );
	$o[] = mxan_s( 'Atme vier Sekunden ein und sechs Sekunden aus. Das lange Ausatmen macht den Körper schwer.', 60 );
	$o[] = mxan_s( 'Halte den Geist wach: Zähl die Atemzüge von eins bis zehn und fang dann wieder bei eins an.', 60 );
	$o[] = mxan_s( 'Baue jetzt Vibration oder Schwere auf. Lass Wellen von den Füßen zum Kopf steigen. Nicht verspannen, nicht freuen, nur durchlassen.', 90 );
	$o[] = mxan_s( 'Jetzt der Austritt.', 0 ); $o[] = mxan_s( mxan_tech_text( $tech ), 90 );
	foreach ( $Z[ $ziel ] ?? $Z['frei'] as $s ) { $o[] = mxan_s( $s[0], $s[1] ); }
	return array_merge( $o, mxan_rueck_schritte() );
}
function mxan_skript_ueb( $text, $min ) {
	$min = max( 3, min( 30, (int) $min ) );
	return array( mxan_s( 'Leg dich bequem hin, Augen zu. Ich lese dir die Übung einmal vor.', 0 ), mxan_s( $text, 15 ), mxan_s( 'Jetzt übst du in Stille. Ich melde mich mit einer Glocke, wenn die Zeit vorbei ist.', ( $min * 60 ) - 20 ), mxan_s( 'Die Zeit ist um. Komm langsam zurück, bewege Finger und Zehen und trag danach deinen Check-in ein.', 0, 1 ) );
}
function mxan_skript_still( $min ) {
	$min = max( 5, min( 30, (int) $min ) );
	return array( mxan_s( 'Leg dich auf den Rücken, Augen zu. Jetzt liegst du völlig still. Kein Zucken, kein Kratzen, kein Schlucken, wenn du es verhindern kannst. Wenn etwas juckt oder die Atmung enger wird, spür es nur und reagiere nicht. Zähle im Kopf mit, wie oft du doch reagierst.', 20 ), mxan_s( 'Lang ausatmen. Nur still liegen.', ( $min * 60 ) - 25 ), mxan_s( 'Die Zeit ist um. Bewege dich langsam und trag ein, wie oft du reagiert hast.', 0, 1 ) );
}
function mxan_skript_nada( $min ) {
	$min = max( 5, min( 30, (int) $min ) );
	return array( mxan_s( 'Leg dich bequem hin, Augen zu. Lausche in die Stille. Unter allen Geräuschen gibt es einen hohen, feinen inneren Ton. Such ihn, ohne ihn zu erzwingen.', 40 ), mxan_s( 'Folge dem Ton. Wenn er stärker wird, lass dich von ihm tragen, bis er alles ausfüllt. Wenn Gedanken kommen, kehre zum Ton zurück.', ( $min * 60 ) - 45 ), mxan_s( 'Die Zeit ist um. Komm langsam zurück und notiere, ob der Ton stärker wurde.', 0, 1 ) );
}
function mxan_skript_ganz( $min ) {
	$min = max( 10, min( 30, (int) $min ) );
	return array( mxan_s( 'Setz dich oder leg dich hin. Lass die Augen offen und schau mit weichem Blick auf die rote Fläche, ohne etwas zu fixieren. Das Rauschen trägt dich. Nach einigen Minuten tauchen oft Bilder und Muster auf. Lass sie kommen.', ( $min * 60 ) - 40 ), mxan_s( 'Schließe jetzt die Augen und schau auf die Bilder dahinter. Bleib so, bis die Glocke läutet.', 30 ), mxan_s( 'Die Zeit ist um. Wenn du gleich schläfst, nutze den Zustand für die Wellen-Treppe.', 0, 1 ) );
}
function mxan_bg_url() {
	if ( ! function_exists( 'get_posts' ) ) { return ''; }
	$q = get_posts( array( 'post_type' => 'mx_freq', 'post_status' => 'publish', 'numberposts' => 20, 's' => 'Astral', 'suppress_filters' => true ) );
	foreach ( (array) $q as $x ) { $u = (string) get_post_meta( $x->ID, 'mxfq_link', true ); if ( preg_match( '~^https://[^\s]+\.(mp3|m4a|ogg|wav)(\?.*)?$~i', $u ) ) { return $u; } }
	return '';
}

// ---- Daten: Ereignisse, Serie, Diagnose ------------------------------------------------------------------------------
// s = Stufe 0 bis 7, -1 = Übung ohne Stufe (zählt nur als Übungstag). Tage, die aus dem Morgen-Interview stammen (q), stehen schon im Protokoll und zählen nicht doppelt.
function mxan_events() {
	$p = mxas_p(); $e = array();
	foreach ( (array) $p['log'] as $lg ) { foreach ( (array) $lg as $d => $x ) { if ( ! empty( $x['q'] ) ) { continue; } $e[] = array( 'd' => (string) $d, 's' => isset( $x['g'] ) ? -1 : (int) ( $x['s'] ?? 0 ), 'n' => (string) ( $x['n'] ?? '' ), 'm' => '' ); } }
	foreach ( (array) $p['rep'] as $r ) { $e[] = array( 'd' => ! empty( $r['tag'] ) ? (string) $r['tag'] : wp_date( 'Y-m-d', (int) ( $r['t'] ?? 0 ) ), 's' => (int) ( $r['stufe'] ?? 0 ), 'n' => (string) ( $r['text'] ?? '' ), 'm' => (string) ( $r['meth'] ?? '' ) ); }
	usort( $e, function ( $a, $b ) { return strcmp( $a['d'], $b['d'] ); } );
	return $e;
}
function mxan_aktiv_tage() {
	$m = mxan_d(); $t = array();
	foreach ( mxan_events() as $e ) { $t[ $e['d'] ] = 1; }
	foreach ( (array) $m['still'] as $x ) { $t[ (string) $x['d'] ] = 1; }
	foreach ( (array) $m['ueb'] as $x ) { $t[ (string) $x['d'] ] = 1; }
	foreach ( array_keys( (array) $m['abend'] ) as $d ) { $t[ (string) $d ] = 1; }
	return $t;
}
function mxan_serie( $heute = '' ) {
	$heute = '' !== $heute ? $heute : current_time( 'Y-m-d' ); $t = mxan_aktiv_tage(); $d = isset( $t[ $heute ] ) ? $heute : mxan_plus( $heute, -1 ); $n = 0;
	while ( isset( $t[ $d ] ) ) { $n++; $d = mxan_plus( $d, -1 ); }
	$best = 0; $cur = 0; $ds = array_keys( $t ); sort( $ds ); $prev = '';
	foreach ( $ds as $x ) { $cur = ( '' !== $prev && mxan_plus( $prev, 1 ) === $x ) ? $cur + 1 : 1; $best = max( $best, $cur ); $prev = $x; }
	return array( 'jetzt' => $n, 'best' => $best, 'gesamt' => count( $t ), 'heute' => isset( $t[ $heute ] ) );
}
function mxan_kurve( $heute = '' ) {
	$heute = '' !== $heute ? $heute : current_time( 'Y-m-d' ); $max = array(); $t = mxan_aktiv_tage();
	foreach ( mxan_events() as $e ) { $max[ $e['d'] ] = max( $max[ $e['d'] ] ?? -1, $e['s'] ); }
	$o = array(); for ( $i = 27; $i >= 0; $i-- ) { $d = mxan_plus( $heute, -$i ); $o[] = array( 'd' => $d, 's' => $max[ $d ] ?? -1, 'a' => isset( $t[ $d ] ) ); }
	return $o;
}
// Erkennt Angst und Einschlafen in einer Notiz. „Keine Angst“, „nicht müde“ und Wörter wie „Eindruck“ zählen nicht.
function mxan_notiz_zeichen( $n ) {
	$n = preg_replace( '/\b(keine?n?|ohne|nicht|null|kaum)\s+(\w+\s+)?(angst|panik|druck|erschr\w*|schreck\w*|müde\w*|eingeschlafen|eingenickt)/iu', '', (string) $n );
	return array( 'ang' => (bool) preg_match( '/\b(angst|ängst\w*|panik\w*|erschr\w*|schreck\w*|atemnot|beklemm\w*|beklomm\w*)\b|keine luft|\bdruck (auf|in) der brust|\bbrust\b.{0,20}\b(eng|enge|enger|druck)\b/iu', $n ), 'ein' => (bool) preg_match( '/\b(eingeschlafen|eingenickt|weggedriftet|weggenickt|(zu|sehr|total|so) müde)\b/iu', $n ) );
}
function mxan_diag_ereignisse( $ev ) {
	$ev = array_values( array_filter( $ev, function ( $e ) { return $e['s'] >= 0; } ) ); $n = count( $ev ); $max = 0; $sum = 0; $l01 = 0; $g5 = 0; $ang = 0; $ein = 0;
	foreach ( $ev as $e ) { $max = max( $max, $e['s'] ); $sum += $e['s']; if ( $e['s'] <= 1 ) { $l01++; } if ( $e['s'] >= 5 ) { $g5++; } }
	foreach ( array_slice( $ev, -12 ) as $e ) { $z = mxan_notiz_zeichen( $e['n'] ); if ( $z['ang'] ) { $ang++; } if ( $z['ein'] ) { $ein++; } }
	return array( 'n' => $n, 'max' => $max, 'avg' => $n ? round( $sum / $n, 1 ) : 0, 'l01' => $n ? $l01 / $n : 0, 'g5' => $n ? $g5 / $n : 0, 'ang' => $ang, 'ein' => $ein );
}
function mxan_diag( $ev = null ) {
	$ev = null === $ev ? mxan_events() : $ev; $z = mxan_diag_ereignisse( $ev );
	$D = array(
		'daten' => array( 'Noch zu wenig Daten', 'Nach drei Einträgen zeige ich dir hier, wo es hakt. Bis dahin hilft dir die Probenacht am meisten.', array( array( 'Probenacht machen', 'item:a22' ), array( 'Wellen-Treppe starten', 'nacht:welle' ), array( 'Eine Übung eintragen', 'kurs' ) ) ),
		'angst' => array( 'Angst oder Druck an der Schwelle', 'In deinen Notizen tauchen Angst, Schreck oder Druck auf der Brust auf. Das ist der häufigste Abbruch und trainierbar: Der Körper lernt, dass nichts passiert.', array( array( 'Stillstands-Training', 'ueben:still' ), array( 'Rückkehr-Anker üben', 'item:d4' ), array( 'Wenn-Dann-Karte schärfen', 'weg:wd' ), array( 'Durch die Angst hindurch', 'item:d3' ) ) ),
		'einschlafen' => array( 'Du schläfst ein, bevor die Schwelle kommt', 'Mehrere Notizen sagen müde oder eingeschlafen. Dann hilft ein ausgeruhter Zeitpunkt und etwas, das dich zurückholt.', array( array( 'Weck-Nacht statt später Abend', 'nacht:weck' ), array( 'Wellen-Treppe: die Glocke holt dich zurück', 'nacht:welle' ), array( 'Mittagsschlaf-Fenster im Weck-Rechner', 'nacht:abend' ) ) ),
		'tief' => array( 'Der Körper lässt noch nicht tief genug los', 'Deine Einträge bleiben bei Stufe 0 bis 1. Es fehlt tiefe Schwere, nicht eine bessere Technik.', array( array( 'Progressive Entspannung', 'item:r1' ), array( 'Ganzfeld-Raum vor dem Mittagsschlaf', 'ueben:ganz' ), array( 'Wiege-Nickerchen', 'ueben:wiege' ) ) ),
		'schwelle' => array( 'Wärme und Kribbeln, aber es baut sich nichts auf', 'Du erreichst die ersten Stufen, die Vibration kommt aber nicht in Gang. Der Geist braucht mehr Stille oder der Körper einen Auslöser.', array( array( 'Atem-Wellen', 'item:v3' ), array( 'Gedankenstille: die reine Zeit', 'item:w3' ), array( 'Nada: der innere Klang', 'item:v8' ) ) ),
		'vibration' => array( 'Die Vibration kommt, aber das Lösen folgt nicht', 'Du erreichst Vibrationen (Stufe 3 bis 4). Jetzt entscheidet, ob du sie ruhig halten und den nächsten kleinen Schritt gehen kannst.', array( array( 'Vibration halten und durchlassen', 'item:v6' ), array( 'Phantom-Bewegung: ein Finger', 'item:a7' ), array( 'Wellen-Treppe komplett', 'nacht:welle' ) ) ),
		'loesen' => array( 'Teilaustritt ist da, der volle Austritt hakt', 'Hand, Arm oder Bein lösen sich schon. Der letzte Schritt ist meist Mut und die passende Technik für die Sprosse 5.', array( array( 'Roll-out', 'item:a3' ), array( 'Zwei Türen: bewusst in den Traum rutschen', 'item:x7' ), array( 'Dissoziations-Sprung', 'item:a11' ) ) ),
		'halten' => array( 'Du löst dich, aber der Zustand trägt nicht lange', 'Du erreichst den Austritt, das Bild verblasst aber schnell. Jetzt geht es um Stabilisieren und Ruhe.', array( array( 'Den Zustand halten', 'item:x1' ), array( 'Wiederverbindung', 'item:a19' ), array( 'Fliegen und Orte wechseln', 'item:x2' ) ) ),
	);
	if ( $z['n'] < 3 ) { $id = 'daten'; }
	elseif ( $z['ang'] >= 2 ) { $id = 'angst'; }
	elseif ( $z['ein'] >= 2 && $z['max'] <= 3 ) { $id = 'einschlafen'; }
	elseif ( $z['max'] >= 6 ) { $id = 'halten'; }
	elseif ( $z['max'] >= 5 ) { $id = 'loesen'; }
	elseif ( $z['max'] >= 3 ) { $id = 'vibration'; }
	elseif ( $z['max'] >= 2 ) { $id = 'schwelle'; }
	else { $id = 'tief'; }
	return array( 'id' => $id, 'titel' => $D[ $id ][0], 'text' => $D[ $id ][1], 'schritte' => $D[ $id ][2], 'z' => $z );
}

// ---- Sinnes-Profil und passende Techniken ---------------------------------------------------------------------------------------
function mxan_profil_fragen() {
	return array(
		array( 'Wenn ich mich an gestern erinnere, kommt zuerst …', 'ein Bild', 'ein Körpergefühl', 'ein Geräusch oder eine Stimme' ),
		array( 'Beim Einschlafen merke ich am ehesten …', 'Muster und Bilder hinter den Lidern', 'Schwere, Kribbeln, Wärme', 'Töne, Summen, Stimmen' ),
		array( 'Ich lerne am leichtesten durch …', 'Ansehen und Bilder', 'Ausprobieren und Bewegen', 'Zuhören und Sprechen' ),
		array( 'Meine Tagträume sind eher …', 'wie Filme', 'Gefühle im Körper', 'innere Gespräche oder Musik' ),
		array( 'Einen Ort stelle ich mir vor als …', 'scharf gesehen', 'spürbar (Luft, Temperatur)', 'hörbar (Geräusche)' ),
		array( 'Im Halbschlaf hatte ich schon …', 'Bilder oder Farben', 'Vibrationen, Fallen, Schweben', 'Klänge, Knall oder Stimmen' ),
	);
}
function mxan_profil_typ( $ant ) {
	$c = array( 'bild' => 0, 'koerper' => 0, 'klang' => 0 ); $k = array( 0 => 'bild', 1 => 'koerper', 2 => 'klang' );
	foreach ( (array) $ant as $a ) { $a = (int) $a; if ( isset( $k[ $a ] ) ) { $c[ $k[ $a ] ]++; } }
	arsort( $c ); $top = (string) array_key_first( $c );
	return array( 'typ' => array_sum( $c ) ? $top : '', 'z' => $c );
}
function mxan_typ_name( $t ) { return array( 'bild' => 'Bild-Typ', 'koerper' => 'Körper-Typ', 'klang' => 'Klang-Typ' )[ $t ] ?? ''; }
// Die beiden Techniken, die zum Sinnes-Profil passen. Ohne Profil: Sternenfeld und Roll-out.
function mxan_technik_wahl() {
	return array( 'bild' => array( 'a15', 'a10' ), 'koerper' => array( 'a3', 'a2' ), 'klang' => array( 'a11', 'a13' ) )[ (string) ( mxan_d()['profil']['typ'] ?? '' ) ] ?? array( 'a15', 'a3' );
}
function mxan_kern() { return array_merge( array( 'a22', 'a12' ), mxan_technik_wahl() ); }
// Vorauswahl der Technik: selbst gewählt, sonst nach Profil
function mxan_tech_vor() {
	$f = (array) ( mxas_p()['fav'] ?? array() ); if ( ! empty( $f[0] ) ) { return $f[0]; }
	$t = function_exists( 'mxas_tech_uebungen' ) ? ( mxas_tech_uebungen()[ mxan_technik_wahl()[0] ] ?? '' ) : ''; return '' !== $t ? $t : 'seil';
}

// ---- Nachtlabor-Anbindung ----------------------------------------------------------------------------------------------
function mxan_pr_aus_stufe( $s ) {
	$s = (int) $s; if ( $s <= 0 ) { return ''; }
	return array( 1 => 'a_schwere', 2 => 'a_vibration', 3 => 'a_vibration', 4 => 'a_schweben', 5 => 'a_schweben', 6 => 'a_schweben,a_austritt', 7 => 'a_austritt' )[ min( 7, $s ) ];
}
function mxan_seq_sync( $tag, $stufe, $text, $tech, $src, $pr = '', $wann = 'nacht' ) {
	if ( ! function_exists( 'mxtr_seq_add' ) || ! function_exists( 'mxtr_t' ) ) { return; }
	global $wpdb; $uid = get_current_user_id(); $stufe = (int) $stufe; if ( $stufe < 0 ) { return; }
	$ein = wp_json_encode( array( 'pr' => '' !== $pr ? $pr : mxan_pr_aus_stufe( $stufe ), 'tk' => (string) $tech, 'src' => (string) $src ) );
	$art = $stufe >= 6 ? 'astral' : 'astral_v'; $tx = mb_substr( trim( (string) $text ), 0, 1500 );
	$id = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . mxtr_t( 'seq' ) . ' WHERE user_id=%d AND tag=%s AND art IN (\'astral\',\'astral_v\') AND eindruck LIKE %s', $uid, $tag, '%' . $wpdb->esc_like( '"src":"' . $src . '"' ) . '%' ) );
	if ( $id ) { $wpdb->update( mxtr_t( 'seq' ), array( 'art' => $art, 'text' => $tx, 'eindruck' => $ein ), array( 'id' => $id ) ); if ( function_exists( 'mxtr_seq_sync' ) ) { mxtr_seq_sync( $uid, $tag ); } return; }
	mxtr_seq_add( $uid, $tag, array( 'art' => $art, 'wann' => $wann, 'text' => $tx, 'eindruck' => $ein ) );
}

function mxan_seq_weg( $src, $tag ) {
	if ( ! function_exists( 'mxtr_t' ) || '' === (string) $src ) { return; }
	global $wpdb; $uid = get_current_user_id();
	$wpdb->query( $wpdb->prepare( 'DELETE FROM ' . mxtr_t( 'seq' ) . ' WHERE user_id=%d AND tag=%s AND art IN (\'astral\',\'astral_v\') AND eindruck LIKE %s', $uid, $tag, '%' . $wpdb->esc_like( '"src":"' . $src . '"' ) . '%' ) );
	if ( function_exists( 'mxtr_seq_sync' ) ) { mxtr_seq_sync( $uid, $tag ); }
}

// ---- Luna kennt den Weg --------------------------------------------------------------------------------------------------
function mxan_luna_kontext() {
	$m = mxan_d(); $dg = mxan_diag(); $s = mxan_serie(); $o = "\n\nHINTERGRUND AUS „ÜBEN“ UND „ERKENNTNISSE“ (nutze es still und erwähne es nur, wenn es hilft):\n";
	$o .= '- Engpass laut Diagnose: ' . $dg['titel'] . ' (' . $dg['z']['n'] . ' Einträge, höchste Stufe ' . $dg['z']['max'] . ', Durchschnitt ' . $dg['z']['avg'] . ").\n";
	$t = (string) ( $m['profil']['typ'] ?? '' ); $o .= '- Sinnes-Profil: ' . ( '' !== $t ? mxan_typ_name( $t ) : 'noch nicht gemacht (steht unter „Erkenntnisse“)' ) . '. Passende Übungen: ' . implode( ', ', array_map( function ( $id ) { return mxas_items()[ $id ]['titel'] ?? $id; }, mxan_kern() ) ) . ".\n";
	$o .= '- Serie: ' . $s['jetzt'] . ' Tage in Folge, längste ' . $s['best'] . ".\n";
	$wd = (array) $m['wd']; if ( $wd ) { $o .= "- Wenn-Dann-Karte für die Schwelle:\n  " . implode( "\n  ", array_map( 'strval', $wd ) ) . "\n"; }
	$w = (array) $m['woche']; if ( ! empty( $w['var'] ) ) { $o .= '- Laufender Wochen-Test: ' . $w['var'] . ' = ' . ( $w['wert'] ?? '' ) . ' seit ' . ( $w['start'] ?? '' ) . ".\n"; }
	$ab = (array) $m['abend']; ksort( $ab ); $lt = end( $ab ); if ( is_array( $lt ) && isset( $lt['gew'] ) ) { $o .= '- Letzte Gewissheit am Abend: ' . (int) $lt['gew'] . " von 10.\n"; }
	$fx = (array) $m['flux']; $o .= '- FLUX-Nacht: ' . ( $fx ? 'zuletzt gewählt für ' . end( $fx ) . ' (Luna weiß Bescheid und fragt morgens nach Symbolen, Bildern, Gefühlen)' : 'noch nie gewählt' ) . ".\n";
	$lb = function_exists( 'mxlb_kontext' ) ? mxlb_kontext( get_current_user_id(), 'astral' ) : ''; if ( '' !== $lb ) { $o .= "\n" . $lb . "\n"; }
	return $o;
}

// ---- Ajax ------------------------------------------------------------------------------------------------------------------
add_action( 'wp_ajax_mxan_skript', function () {
	check_ajax_referer( 'mxas' ); if ( ! mxas_ok() ) { wp_send_json_error( 'Kein Zugriff.' ); }
	$s = sanitize_key( wp_unslash( $_POST['s'] ?? '' ) ); $min = (int) ( $_POST['min'] ?? 10 ); $tech = sanitize_key( wp_unslash( $_POST['tech'] ?? 'seil' ) ); $ziel = sanitize_key( wp_unslash( $_POST['ziel'] ?? 'frei' ) );
	if ( ! isset( mxas_techniken()[ $tech ] ) ) { $tech = 'seil'; }
	$bg = ! empty( $_POST['bg'] ) ? mxan_bg_url() : ''; $o = array( 'bg' => $bg, 'ganz' => 0, 'weiter' => '' );
	if ( 'wellen' === $s ) { $bis = (int) ( $_POST['bis'] ?? 5 ); $o['steps'] = mxan_skript_wellen( $bis, (int) ( $_POST['dauer'] ?? 90 ), $tech ); $o['titel'] = 'Wellen-Treppe'; $o['weiter'] = 'nacht:morgen'; $o['rueck'] = count( $o['steps'] ) - 2; }
	elseif ( 'reise' === $s ) { $o['steps'] = mxan_skript_reise( $tech, isset( mxan_ziel_texte()[ $ziel ] ) ? $ziel : 'frei' ); $o['titel'] = 'Reise mit Stimme'; $o['weiter'] = 'reise'; $o['rueck'] = count( $o['steps'] ) - 2; }
	elseif ( 'ueb' === $s ) { $it = mxas_items()[ sanitize_key( wp_unslash( $_POST['id'] ?? '' ) ) ] ?? null; if ( ! $it ) { wp_send_json_error( 'Unbekannte Übung.' ); } $o['steps'] = mxan_skript_ueb( mxas_sprech( $it ), $min ); $o['titel'] = $it['titel']; $o['weiter'] = 'item:' . $it['id']; }
	elseif ( 'still' === $s ) { $o['steps'] = mxan_skript_still( $min ); $o['titel'] = 'Stillstands-Training'; $o['still'] = max( 5, min( 30, $min ) ); }
	elseif ( 'nada' === $s ) { $o['steps'] = mxan_skript_nada( $min ); $o['titel'] = 'Nada: der innere Klang'; $o['ueb'] = 'nada'; }
	elseif ( 'ganz' === $s ) { $o['steps'] = mxan_skript_ganz( $min ); $o['titel'] = 'Ganzfeld-Raum'; $o['ganz'] = 1; $o['ueb'] = 'ganz'; }
	else { wp_send_json_error( 'Unbekannter Ablauf.' ); }
	wp_send_json_success( $o );
} );
function mxan_tabs_html( $tabs ) { $h = array(); foreach ( $tabs as $t ) { foreach ( mxan_panel( $t ) as $id => $x ) { $h[ $t . ':' . $id ] = $x[1]; } } return $h; } // Bereich => Inhalt
// Nächtliche Notizen seit dem letzten Interview (höchstens 20 Stunden alt, also auch die von vor Mitternacht)
function mxan_weck_offen( $m ) { $o = array(); foreach ( (array) ( $m['weck'] ?? array() ) as $x ) { if ( (int) $x['t'] > time() - 20 * HOUR_IN_SECONDS ) { $o[] = wp_date( 'H:i', (int) $x['t'] ) . ' ' . $x['x']; } } return implode( "\n", $o ); }
add_action( 'wp_ajax_mxan_save', function () {
	check_ajax_referer( 'mxas' ); if ( ! mxas_ok() ) { wp_send_json_error( 'Kein Zugriff.' ); }
	$act = sanitize_key( wp_unslash( $_POST['act'] ?? '' ) ); $m = mxan_d(); $d = mxan_dat( wp_unslash( $_POST['date'] ?? '' ) ); $msg = 'Gespeichert.'; $tabs = array( 'nacht' ); $f = function ( $k, $n = 600 ) { return mb_substr( sanitize_textarea_field( wp_unslash( $_POST[ $k ] ?? '' ) ), 0, $n ); };
	if ( 'abend' === $act ) {
		$g = max( 0, min( 10, (int) ( $_POST['gew'] ?? 0 ) ) ); $ck = array_values( array_filter( array_map( 'sanitize_key', explode( ',', (string) wp_unslash( $_POST['ck'] ?? '' ) ) ) ) );
		$m['abend'][ $d ] = array( 'gew' => $g, 'ck' => $ck, 'abs' => $f( 'abs', 200 ) ); if ( $g > 0 ) { $m['gew'][ $d ] = $g; }
		$bed = preg_match( '/^\d{1,2}:\d{2}$/', (string) ( $_POST['bed'] ?? '' ) ) ? (string) $_POST['bed'] : ''; $ris = preg_match( '/^\d{1,2}:\d{2}$/', (string) ( $_POST['ris'] ?? '' ) ) ? (string) $_POST['ris'] : '';
		if ( '' !== $bed && '' !== $ris ) { $m['plan'] = array( 'bed' => $bed, 'ris' => $ris ); }
		$msg = 'Für heute Abend gespeichert. Gute Nacht.'; $tabs = array( 'nacht', 'weg' );
	} elseif ( 'weck' === $act ) {
		$t = $f( 'text', 1500 ); if ( '' === trim( $t ) ) { wp_send_json_error( 'Schreib bitte etwas.' ); }
		$m['weck'] = array_slice( array_merge( (array) ( $m['weck'] ?? array() ), array( array( 't' => time(), 'x' => $t ) ) ), -20 ); $msg = 'Notiert. Du siehst es morgens im Interview.';
	} elseif ( 'morgen' === $act ) {
		$s = max( 0, min( 7, (int) ( $_POST['stufe'] ?? 0 ) ) ); $tx = $f( 'text', 4000 ); $meth = sanitize_key( wp_unslash( $_POST['meth'] ?? 'standard' ) ); if ( ! isset( mxan_methoden()[ $meth ] ) ) { $meth = 'standard'; }
		$prk = array_keys( function_exists( 'mxnn_protokoll' ) ? mxnn_protokoll()['astral'] : array() ); $pr = array_values( array_intersect( $prk, array_map( 'sanitize_key', explode( ',', (string) wp_unslash( $_POST['pr'] ?? '' ) ) ) ) );
		$weck = mxan_weck_offen( $m ); $full = trim( $tx . ( '' !== $weck ? "\n\nNachts notiert:\n" . $weck : '' ) ); $m['weck'] = array();
		$m['nacht'][ $d ]['morgen'] = array( 's' => $s, 'm' => $meth, 't' => $tx ); mxan_psave( $m );
		$src = 'mxan:morgen:' . $d; $p = mxas_p(); foreach ( $p['rep'] as $x ) { if ( ( $x['src'] ?? '' ) === $src ) { $src .= ':' . time(); break; } }
		$rt = mxas_rep_neu( array( 'titel' => ( 'mittag' === $meth ? 'Mittagsschlaf' : 'Nacht · ' . mxan_methoden()[ $meth ] ), 'stufe' => $s, 'text' => $full, 'meth' => $meth, 'src' => $src, 'tag' => $d, 'pr' => implode( ',', $pr ) ) );
		$p = mxas_p(); mxas_rep_sync( end( $p['rep'] ) );
		if ( 'welle' === $meth || 'standard' === $meth ) { // die Nacht zählt für Probenacht und Wecker-Nacht im Kurs
			$it = mxas_items(); $k = isset( $p['done']['a22'] ) ? 'a12' : 'a22';
			if ( isset( $it[ $k ] ) && ! isset( $p['log'][ $k ][ $d ] ) && ! isset( $p['done'][ $k ] ) && ( 'a12' === $k || 'welle' === $meth ) ) { $p['log'][ $k ][ $d ] = array( 's' => $s, 'n' => 'Aus dem Morgen-Interview', 'q' => 1 ); if ( count( $p['log'][ $k ] ) >= max( 1, (int) $it[ $k ]['tage'] ) ) { $p['done'][ $k ] = time(); } mxas_psave( $p ); }
		}
		wp_send_json_success( array( 'msg' => 'Gespeichert.', 't' => $rt, 'leer' => '' === $full, 'html' => mxan_tabs_html( array( 'nacht', 'weg' ) ), 'p' => mxas_js_p(), 'weg' => mxas_weg() ) );
	} elseif ( 'still' === $act ) {
		$m['still'][] = array( 'd' => $d, 'min' => max( 1, min( 60, (int) ( $_POST['min'] ?? 10 ) ) ), 'z' => max( 0, min( 99, (int) ( $_POST['zuck'] ?? 0 ) ) ) ); $m['still'] = array_slice( $m['still'], -120 ); $msg = 'Eingetragen.'; $tabs = array( 'ueben', 'weg' );
	} elseif ( 'ueb' === $act ) {
		$k = sanitize_key( wp_unslash( $_POST['k'] ?? '' ) ); if ( ! isset( mxan_uebungen()[ $k ] ) ) { wp_send_json_error( 'Unbekannte Übung.' ); }
		$m['ueb'][] = array( 'd' => $d, 'k' => $k, 'n' => $f( 'note', 300 ) ); $m['ueb'] = array_slice( $m['ueb'], -200 ); $msg = 'Eingetragen.'; $tabs = array( 'ueben', 'weg' );
	} elseif ( 'profil' === $act ) {
		$ant = array(); foreach ( mxan_profil_fragen() as $i => $q ) { $ant[] = (int) ( $_POST[ 'q' . $i ] ?? -1 ); }
		if ( in_array( -1, $ant, true ) ) { wp_send_json_error( 'Bitte beantworte alle sechs Fragen.' ); }
		$r = mxan_profil_typ( $ant ); $m['profil'] = array( 'ant' => $ant, 'typ' => $r['typ'], 'z' => $r['z'], 'd' => $d ); $msg = 'Dein Typ: ' . mxan_typ_name( $r['typ'] ) . '. Die passenden Techniken tragen im Kurs jetzt den goldenen Stern.'; $tabs = array( 'weg', 'nacht' );
	} elseif ( 'wd_save' === $act ) {
		$l = array_slice( array_values( array_filter( array_map( function ( $x ) { return mb_substr( trim( sanitize_text_field( $x ) ), 0, 140 ); }, explode( "\n", wp_unslash( (string) ( $_POST['wd'] ?? '' ) ) ) ) ) ), 0, 8 );
		$m['wd'] = $l; $msg = 'Deine Karte ist gespeichert.'; $tabs = array( 'weg', 'nacht' );
	} elseif ( 'woche_start' === $act ) {
		$v = sanitize_key( wp_unslash( $_POST['var'] ?? '' ) ); if ( ! isset( mxan_variablen()[ $v ] ) ) { wp_send_json_error( 'Wähle, was du ändern willst.' ); }
		$m['woche'] = array( 'var' => $v, 'wert' => $f( 'wert', 120 ), 'start' => $d, 'vor' => mxan_woche_mittel( mxan_plus( $d, -6 ), $d ) ); $msg = 'Los geht dein 7-Nächte-Test.'; $tabs = array( 'weg' );
	} elseif ( 'woche_ende' === $act ) {
		$m['woche'] = array(); $msg = 'Test beendet.'; $tabs = array( 'weg' );
	} elseif ( 'flux' === $act ) {
		$wk = mxan_flux_woche( $d ); $gew = sanitize_text_field( wp_unslash( $_POST['tag'] ?? '' ) );
		if ( '' !== $wk[2] ) { wp_send_json_error( 'Diese Woche hast du schon eine FLUX-Nacht gewählt.' ); }
		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $gew ) || $gew < $wk[0] || $gew > $wk[1] ) { wp_send_json_error( 'Wähle einen Tag dieser Woche.' ); }
		$m['flux'][] = $gew; $m['flux'] = array_slice( $m['flux'], -60 ); $msg = 'FLUX kommt. Luna weiß Bescheid.';
	} elseif ( 'gn' === $act ) {
		$o = get_option( 'mxan_gn', array() ); $o = is_array( $o ) ? $o : array(); $tg = mxan_gn_tag( $d ); $uid = get_current_user_id(); $l = (array) ( $o[ $tg ] ?? array() );
		if ( in_array( $uid, $l, true ) ) { $l = array_values( array_diff( $l, array( $uid ) ) ); $msg = 'Abgemeldet.'; } else { $l[] = $uid; $msg = 'Du bist dabei.'; }
		$o[ $tg ] = $l; $o = array_slice( $o, -12, null, true ); update_option( 'mxan_gn', $o, false );
	} elseif ( 'gn_bericht' === $act ) {
		$tg = mxan_gn_tag( $d ); $t = $f( 'text', 1500 ); $o = get_option( 'mxan_gn_rep', array() ); $o = is_array( $o ) ? $o : array(); $o[ $tg ][ get_current_user_id() ] = $t; $o = array_slice( $o, -12, null, true ); update_option( 'mxan_gn_rep', $o, false ); $msg = 'Dein Bericht ist gespeichert.';
	} elseif ( 'ziel_ziehen' === $act ) {
		$a = array( 'ein blauer Kreis', 'ein rotes Dreieck', 'ein grünes Quadrat', 'ein gelber Stern', 'eine violette Welle', 'ein oranger Pfeil' ); $z = wp_rand( 1000, 9999 );
		$m['ziel']['cur'] = array( 'code' => (string) $z, 'form' => $a[ array_rand( $a ) ], 'd' => $d, 'bericht' => '' );
		wp_send_json_success( array( 'ziel' => $m['ziel']['cur']['code'] . ' · ' . $m['ziel']['cur']['form'], 'html' => ( function () use ( $m ) { mxan_psave( $m ); return mxan_tabs_html( array( 'ueben' ) ); } )() ) );
	} elseif ( 'ziel_bericht' === $act ) {
		if ( empty( $m['ziel']['cur'] ) ) { wp_send_json_error( 'Zieh zuerst ein Ziel.' ); }
		$c = $m['ziel']['cur']; $b = $f( 'text', 800 ); if ( '' === trim( $b ) ) { wp_send_json_error( 'Schreib auf, was du gesehen hast.' ); }
		$tr = sanitize_key( wp_unslash( $_POST['treffer'] ?? 'nein' ) ); $c['bericht'] = $b; $c['treffer'] = in_array( $tr, array( 'ja', 'teil', 'nein' ), true ) ? $tr : 'nein';
		$m['ziel']['hist'][] = $c; $m['ziel']['hist'] = array_slice( (array) $m['ziel']['hist'], -50 ); unset( $m['ziel']['cur'] ); $msg = 'Aufgedeckt. Das Ziel war: ' . $c['code'] . ' · ' . $c['form'] . '.'; $tabs = array( 'ueben', 'weg' );
	} else { wp_send_json_error( 'Unbekannte Aktion.' ); }
	mxan_psave( $m ); wp_send_json_success( array( 'msg' => $msg, 'html' => mxan_tabs_html( $tabs ), 'p' => mxas_js_p(), 'weg' => mxas_weg() ) );
} );
add_action( 'wp_ajax_mxan_ki', function () {
	check_ajax_referer( 'mxas' ); if ( ! mxas_ok() ) { wp_send_json_error( 'Kein Zugriff.' ); }
	if ( ! function_exists( 'mxw_claude' ) ) { wp_send_json_error( 'Die KI-Verbindung ist nicht aktiv (Modul Wissens-Assistent).' ); }
	$act = sanitize_key( wp_unslash( $_POST['act'] ?? '' ) ); $m = mxan_d();
	if ( 'wd' === $act ) {
		$sys = mxas_charakter() . mxas_ich_text() . mxan_luna_kontext() . "\nAUFGABE: Schreib eine Wenn-Dann-Karte für den Moment an der Schwelle, in dem man nicht nachdenken kann. Genau 5 Zeilen, jede im Format „Wenn … → …“, höchstens 14 Wörter, passend zu Engpass, Sinnes-Profil und Notizen der Person. Keine Einleitung, kein Schluss, nur die 5 Zeilen.";
		$r = mxw_claude( $sys, array( array( 'role' => 'user', 'content' => 'Erstelle meine Wenn-Dann-Karte. Meine letzten Notizen: ' . mb_substr( implode( ' | ', array_map( function ( $e ) { return $e['n']; }, array_slice( mxan_events(), -6 ) ) ), 0, 900 ) ) ), 500, 'klartraum' );
		if ( empty( $r[0] ) ) { wp_send_json_error( $r[1] ); }
		$l = array_slice( array_values( array_filter( array_map( 'trim', preg_split( '/\R/u', (string) $r[1] ) ), function ( $x ) { return false !== mb_strpos( $x, 'Wenn' ) || false !== mb_strpos( $x, '→' ); } ) ), 0, 5 );
		if ( count( $l ) < 3 ) { wp_send_json_error( 'Das hat nicht geklappt. Bitte noch einmal.' ); }
		mxas_frisch(); $m = mxan_d(); $m['wd'] = array_map( function ( $x ) { return mb_substr( preg_replace( '/^[\-\*\d\.\)\s]+/u', '', $x ), 0, 140 ); }, $l ); mxan_psave( $m ); wp_send_json_success( array( 'html' => mxan_tabs_html( array( 'weg', 'nacht' ) ), 'msg' => 'Luna hat deine Karte geschrieben.' ) );
	}
	if ( 'nach' === $act ) {
		$tx = mb_substr( sanitize_textarea_field( wp_unslash( $_POST['text'] ?? '' ) ), 0, 3000 ); if ( '' === trim( $tx ) ) { wp_send_json_error( 'Schreib zuerst, was du erlebt hast.' ); }
		$sys = mxas_charakter() . "\nDie Person schreibt gerade ihr Morgen-Protokoll nach einer Nacht. Stell genau EINE vertiefende Frage (höchstens 25 Wörter), die hilft, Details zu erinnern: Wo genau im Körper, was zuerst, wie ging es weiter, was war anders als sonst. Nur die Frage, nichts davor oder danach.";
		$r = mxw_claude( $sys, array( array( 'role' => 'user', 'content' => $tx ) ), 200, 'klartraum' ); if ( empty( $r[0] ) ) { wp_send_json_error( $r[1] ); }
		wp_send_json_success( array( 'frage' => trim( (string) $r[1] ) ) );
	}
	if ( 'gn_vergleich' === $act ) {
		$tg = mxan_gn_tag( mxan_dat( wp_unslash( $_POST['date'] ?? '' ) ) ); $o = get_option( 'mxan_gn_rep', array() ); $l = array_values( array_filter( array_map( 'strval', (array) ( $o[ $tg ] ?? array() ) ) ) );
		if ( count( $l ) < 2 ) { wp_send_json_error( 'Es braucht mindestens zwei Berichte.' ); }
		$sys = mxas_charakter() . "\nAUFGABE: Mehrere Menschen waren in derselben Nacht auf dem gemeinsamen Ziel „" . mxan_gn_ziel( $tg ) . "“. Hier ihre anonymen Berichte. Nenne in höchstens 6 Sätzen, was sich überschneidet (Bilder, Orte, Gefühle, Symbole) und was einzelne ganz anders erlebt haben. Beschreibe nur.";
		$r = mxw_claude( $sys, array( array( 'role' => 'user', 'content' => implode( "\n---\n", $l ) ) ), 600, 'klartraum' ); if ( empty( $r[0] ) ) { wp_send_json_error( $r[1] ); }
		wp_send_json_success( array( 'text' => trim( (string) $r[1] ) ) );
	}
	wp_send_json_error( 'Unbekannte Aktion.' );
} );
add_action( 'wp_ajax_mxan_panel', function () {
	check_ajax_referer( 'mxas' ); if ( ! mxas_ok() ) { wp_send_json_error( 'Kein Zugriff.' ); }
	wp_send_json_success( array( 'html' => mxan_tabs_html( array( 'nacht', 'ueben', 'weg' ) ) ) );
} );

// ---- Listen -----------------------------------------------------------------------------------------------------------
function mxan_methoden() { return array( 'welle' => 'Wellen-Treppe', 'standard' => 'Ein langer Versuch', 'mittag' => 'Mittagsschlaf', 'audio' => 'Reise mit Stimme', 'live' => 'Reise live mit Luna', 'andere' => 'Etwas anderes' ); }
function mxan_variablen() { return array(
	'zeit' => array( 'Übungszeit', 'Du übst immer zu einer anderen festen Zeit (zum Beispiel nach dem Aufwachen statt abends).' ),
	'technik' => array( 'Technik', 'Du bleibst sieben Nächte bei genau einer Technik und wechselst nicht.' ),
	'vorbereitung' => array( 'Vorbereitung am Abend', 'Eine Sache am Abend ändern: Licht, Essen, Koffein, Bewegung oder Absicht.' ),
	'dauer' => array( 'Dauer des Versuchs', 'Kürzer oder länger liegen, zum Beispiel immer genau 20 Minuten.' ),
	'klang' => array( 'Klang', 'Mit der Astral-Frequenz oder Stille üben, sieben Nächte gleich.' ),
); }
function mxan_uebungen() { return array(
	'selbst1' => array( 'Gummihand-Illusion', 'Leg deine echte Hand hinter eine Wand aus Karton, eine Gummi- oder Stoffhand sichtbar davor. Jemand streicht beide Hände gleichzeitig mit zwei Pinseln oder Fingern. Nach ein bis drei Minuten fühlt sich die falsche Hand wie deine an. Dein Gehirn lernt: Der Ort des Ichs ist beweglich.' ),
	'selbst2' => array( 'Fremdes Gesicht im Spiegel', 'In einem Raum mit sehr schwachem Licht (eine Lampe hinter dir, schräg unten) schaust du zehn Minuten ruhig in die Augen deines Spiegelbilds, ohne das Gesicht zu fixieren. Nach einigen Minuten verändert sich das Gesicht, manchmal wirkt es fremd. Nur beobachten, nicht erschrecken. Danach trink einen Schluck Wasser und schüttle die Hände aus.' ),
	'selbst3' => array( 'Rückenansicht', 'Stell dich oder setz dich hin und sieh dich im Geist von zwei Metern hinter dir, wie du gerade Zähne putzt, gehst oder liest. Wechsle zwischen Ich-Sicht und Rückenansicht, bis der Wechsel mühelos geht. Zwei bis drei Minuten, mehrmals am Tag.' ),
	'wiege' => array( 'Wiege-Nickerchen', 'Leg dich in eine Hängematte oder lass dich ganz leicht wiegen (zum Beispiel ein Schaukelstuhl oder jemand, der die Matratze sanft bewegt) und nimm ein Nickerchen von 20 bis 30 Minuten. Das Gleichgewichtssystem beruhigt sich, der Körper lässt tiefer los. Bleib dabei innen wach.' ),
	'rotation' => array( 'Rotation um die Körperachse', 'Im Liegen, Körper entspannt: Stell dir vor, du drehst dich langsam um die Längsachse, wie ein Hähnchen am Spieß, immer weiter und gleichmäßig. Der Körper bleibt ruhig. Nach einer Weile verändert sich das Gleichgewichtsgefühl, oft kommt das Schwebegefühl.' ),
	'nada' => array( 'Nada: innerer Klang', 'Du lauschst dem feinen inneren Ton in der Stille, bis er alles ausfüllt.' ),
	'ganz' => array( 'Ganzfeld-Raum', 'Gleichmäßiges rotes Licht und Rauschen.' ),
); }
function mxan_flux_woche( $d = '' ) {
	$d = '' !== $d ? $d : current_time( 'Y-m-d' ); $n = (int) wp_date( 'N', strtotime( $d . ' 12:00:00 UTC' ) ); $mo = mxan_plus( $d, -( $n - 1 ) ); $so = mxan_plus( $mo, 6 ); $gew = '';
	foreach ( (array) mxan_d()['flux'] as $x ) { if ( $x >= $mo && $x <= $so ) { $gew = $x; } }
	return array( $mo, $so, $gew );
}
function mxan_gn_tag( $d = '' ) {
	$d = '' !== $d ? $d : current_time( 'Y-m-d' ); $w = (int) gmdate( 'N', strtotime( $d . ' 12:00:00 UTC' ) );
	return $w <= 5 ? mxan_plus( $d, 5 - $w ) : mxan_plus( $d, -( $w - 5 ) ); // Freitag dieser Woche; Samstag und Sonntag zeigen noch die vergangene Nacht
}
function mxan_gn_ziel( $tag ) {
	$z = array( 'Der Leuchtturm am Meer', 'Ein Garten aus Licht', 'Die Bibliothek der Sterne', 'Ein weißer Tempel auf einem Berg', 'Die Brücke über dem Nebel', 'Ein stiller See bei Nacht', 'Die Wendeltreppe ins Nichts', 'Ein Wald mit leuchtenden Bäumen', 'Das Sternentor', 'Eine Wüste bei Vollmond', 'Das Haus mit den tausend Fenstern', 'Der Ort, an dem alle Wege zusammenlaufen' );
	return $z[ ( (int) gmdate( 'W', strtotime( $tag . ' 12:00:00 UTC' ) ) ) % count( $z ) ];
}
function mxan_woche_mittel( $von, $bis ) {
	$max = array(); foreach ( mxan_events() as $e ) { if ( $e['s'] >= 0 && $e['d'] >= $von && $e['d'] <= $bis ) { $max[ $e['d'] ] = max( $max[ $e['d'] ] ?? 0, $e['s'] ); } }
	return $max ? round( array_sum( $max ) / count( $max ), 1 ) : 0;
}
function mxan_methoden_stat() {
	$o = array(); foreach ( mxan_events() as $e ) { if ( '' === $e['m'] || $e['s'] < 0 ) { continue; } $o[ $e['m'] ]['n'] = ( $o[ $e['m'] ]['n'] ?? 0 ) + 1; $o[ $e['m'] ]['sum'] = ( $o[ $e['m'] ]['sum'] ?? 0 ) + $e['s']; $o[ $e['m'] ]['max'] = max( $o[ $e['m'] ]['max'] ?? 0, $e['s'] ); }
	return $o;
}
function mxan_gew_stat() {
	$m = mxan_d(); $ho = array( 0, 0 ); $ti = array( 0, 0 ); $max = array(); foreach ( mxan_events() as $e ) { if ( $e['s'] >= 0 ) { $max[ $e['d'] ] = max( $max[ $e['d'] ] ?? 0, $e['s'] ); } }
	foreach ( (array) $m['gew'] as $d => $g ) { $nx = mxan_plus( (string) $d, 1 ); if ( ! isset( $max[ $nx ] ) ) { continue; } if ( (int) $g >= 7 ) { $ho[0]++; $ho[1] += $max[ $nx ]; } else { $ti[0]++; $ti[1] += $max[ $nx ]; } }
	return array( 'hoch' => $ho, 'tief' => $ti );
}

// ---- Panels (serverseitig, werden nach jedem Speichern neu geladen) ----------------------------------------------------
function mxan_e( $s ) { return esc_html( (string) $s ); }
function mxan_stufen_opts( $sel = 0 ) { $o = ''; foreach ( mxas_stufen() as $k => $v ) { $o .= '<option value="' . (int) $k . '"' . ( (int) $sel === (int) $k ? ' selected' : '' ) . '>' . mxan_e( $k . ' · ' . $v ) . '</option>'; } return $o; }
function mxan_panel( $tab ) { return 'nacht' === $tab ? mxan_panel_nacht() : ( 'ueben' === $tab ? mxan_panel_ueben() : ( 'weg' === $tab ? mxan_panel_weg() : array() ) ); }
/* Seite „Üben“ oder „Erkenntnisse“: links die Bereiche in Gruppen, rechts der Inhalt. $reise = fertiger Bereich „Auf Reise gehen“, $prot = Protokoll und Übungstage aus 131 */
function mxan_seite( $seite, $reise = '', $prot = array() ) {
	$alle = $prot; foreach ( 'erk' === $seite ? array( 'weg' ) : array( 'nacht', 'ueben' ) as $t ) { foreach ( mxan_panel( $t ) as $id => $x ) { $alle[ $t . ':' . $id ] = $x; } }
	if ( '' !== $reise ) { $alle['reise:los'] = array( 'Auf Reise gehen', '', '✦' ); }
	$gr = 'erk' === $seite
		? array( 'Deine Einträge' => array_keys( $prot ), 'Was dich weiterbringt' => array( 'weg:diag', 'weg:serie', 'weg:woche', 'weg:gew' ), 'Was zu dir passt' => array( 'weg:profil', 'weg:wd' ) )
		: array( 'Die Nacht' => array( 'nacht:abend', 'nacht:weck', 'nacht:morgen' ), 'Reisen' => array( 'reise:los', 'nacht:welle' ), 'Training am Tag' => array( 'ueben:still', 'ueben:ganz', 'ueben:selbst', 'ueben:klang', 'ueben:wiege', 'ueben:ziel' ), 'Einmal pro Woche' => array( 'nacht:flux', 'nacht:gn' ) );
	$l = ''; $p = ''; foreach ( $gr as $n => $ids ) { $l .= '<h4>' . mxan_e( $n ) . '</h4>'; foreach ( $ids as $id ) { $x = $alle[ $id ]; $l .= '<button type="button" data-nx="' . esc_attr( $id ) . '"><em>' . $x[2] . '</em><span class="t">' . mxan_e( $x[0] ) . '</span></button>'; $p .= '<div class="mxan-pane" data-pn="' . esc_attr( $id ) . '">' . ( 'reise:los' === $id ? $reise : '<div class="mxas-c mxan-box">' . $x[1] . '</div>' ) . '</div>'; } }
	return '<div class="mxas-2"><div class="mxas-l">' . $l . '</div><div class="mxan-r"><button type="button" class="mxas-b s mxas-back" data-back="1">← Alle Bereiche</button>' . $p . '</div></div>';
}
// Vier Kacheln auf der Startseite, die erste richtet sich nach der Tageszeit
function mxan_start_kacheln() {
	$m = mxan_d(); $d = current_time( 'Y-m-d' ); $h = (int) current_time( 'G' ); $dg = mxan_diag(); $k = function ( $z, $t, $x ) { return '<button type="button" data-zu="' . $z . '"><b>' . mxan_e( $t ) . '</b><span>' . mxan_e( $x ) . '</span></button>'; };
	return ( $h >= 5 && $h < 14 ? $k( 'nacht:morgen', 'Morgen-Interview', isset( $m['nacht'][ $d ]['morgen'] ) ? 'Heute schon ausgefüllt' : 'Was war heute Nacht?' ) : $k( 'nacht:abend', 'Heute Abend', isset( $m['abend'][ $d ] ) ? 'Deine Nacht ist vorbereitet' : 'Wecker, Absicht und Karte' ) )
		. $k( 'nacht:welle', 'Wellen-Treppe', 'Fünf kurze Versuche in einer Nacht' ) . $k( 'reise:los', 'Auf Reise gehen', 'Mit Stimme oder live mit Luna' ) . $k( 'weg:diag', 'Wo es hakt', 'daten' === $dg['id'] ? 'Zeigt sich ab drei Einträgen' : $dg['titel'] );
}
function mxan_wd_html( $klein = false ) {
	$wd = (array) mxan_d()['wd']; if ( ! $wd ) { $wd = array( 'Wenn die Vibration kommt → lang ausatmen, nichts tun, beobachten.', 'Wenn der Körper starr wird → ausatmen und innen sagen: Das ist die Tür.', 'Wenn die Brust eng wird → lang ausatmen, Anker abrufen, weiter.', 'Wenn Bilder auftauchen → nicht festhalten, nur schauen, dann eintreten.', 'Wenn Angst hochkommt → Anker abrufen. Wird es zu viel, die Rückkehr.' ); }
	$h = '<ul class="mxan-wd">'; foreach ( $wd as $x ) { $h .= '<li>' . mxan_e( $x ) . '</li>'; } return $h . '</ul>';
}
function mxan_selects_wellen( $id = 'w' ) {
	$h = '<div class="mxas-f"><label>Wie weit soll die Treppe gehen?</label><select name="bis"><option value="3">Sprossen 1 bis 3 (Schwere, Wärme, Vibration)</option><option value="5" selected>Alle 5 Sprossen (bis zum Lösen)</option></select>'
		. '<label>Dauer je Welle</label><select name="dauer"><option value="60">60 Sekunden (kurz)</option><option value="90" selected>90 Sekunden</option><option value="120">120 Sekunden (lang)</option></select>'
		. '<label>Technik für die fünfte Sprosse</label><select name="tech">' . mxas_kurz_opts( mxas_techniken(), mxan_tech_vor() ) . '</select>';
	if ( '' !== mxan_bg_url() ) { $h .= '<label class="mxan-ck"><input type="checkbox" name="bg" value="1"> Astral-Frequenz leise im Hintergrund</label>'; }
	return $h . '</div>';
}
function mxan_panel_nacht() {
	$m = mxan_d(); $heute = current_time( 'Y-m-d' ); $ab = (array) ( $m['abend'][ $heute ] ?? array() ); $pl = (array) $m['plan']; $wo = mxan_weck_offen( $m );
	$ck = array( 'dunkel' => 'Raum dunkel und ruhig, Handy still', 'leicht' => 'Leicht gegessen, kein Koffein am Abend', 'anker' => 'Rückkehr-Anker geübt', 'abs' => 'Absicht gesetzt', 'wd' => 'Wenn-Dann-Karte gelesen' );
	// Abend
	$a = '<h3>Dein Abend</h3><p>Der stärkste Hebel ist die Weck-Nacht: nach etwa 5 Stunden Schlaf wach werden, kurz wach bleiben, dann mit wachem Geist wieder einschlafen. Früher war das ganz normal (die Wachstunde zwischen dem ersten und zweiten Schlaf).</p>'
		. '<div class="mxas-f"><label>Ich gehe schlafen um</label><input type="time" name="bed" id="mxan-bed" value="' . esc_attr( $pl['bed'] ?? '22:30' ) . '"><label>Ich stehe auf um</label><input type="time" name="ris" id="mxan-ris" value="' . esc_attr( $pl['ris'] ?? '06:30' ) . '"></div>'
		. '<button type="button" class="mxas-b s" data-wecker="1">Wecker und Mittagsschlaf berechnen</button><div class="mxan-erg" id="mxan-wecker" style="display:none"></div>'
		. '<div class="mxas-f"><label>Wie sicher bist du, dass du heute Nacht etwas erlebst? (1 bis 10)</label><select name="gew"><option value="0">noch offen</option>';
	for ( $i = 1; $i <= 10; $i++ ) { $a .= '<option value="' . $i . '"' . ( (int) ( $ab['gew'] ?? 0 ) === $i ? ' selected' : '' ) . '>' . $i . '</option>'; }
	$a .= '</select><label>Meine Absicht für die Nacht</label><input type="text" name="abs" maxlength="200" value="' . esc_attr( $ab['abs'] ?? 'Ich bleibe wach, während mein Körper loslässt.' ) . '"></div><div class="mxan-cks">';
	foreach ( $ck as $k => $l ) { $a .= '<label class="mxan-ck"><input type="checkbox" name="ck" value="' . esc_attr( $k ) . '"' . ( in_array( $k, (array) ( $ab['ck'] ?? array() ), true ) ? ' checked' : '' ) . '> ' . mxan_e( $l ) . '</label>'; }
	$a .= '</div><h4>Deine Wenn-Dann-Karte</h4>' . mxan_wd_html() . '<button type="button" class="mxas-b" data-mx="abend">Für heute Abend speichern</button><p class="mxan-ok" aria-live="polite"></p>';
	// Weck-Nacht
	$w = '<h3>Weck-Nacht</h3><p>Wecker nach etwa 5 Stunden. Steh auf, trink etwas, lies 20 Minuten etwas Leichtes. Dann leg dich hin und starte die Wellen-Treppe. Du musst nicht hellwach bleiben, nur klar genug, um mitzugehen.</p>'
		. '<div class="mxas-bs"><button type="button" class="mxas-b" data-zu="nacht:welle">Zur Wellen-Treppe</button></div><h4>Nachts wach: kurz notieren</h4><div class="mxas-f"><textarea name="text" rows="2" maxlength="1500" placeholder="Was war da? Eine Zeile reicht."></textarea></div><button type="button" class="mxas-b s" data-mx="weck">Notieren</button><p class="mxan-ok" aria-live="polite"></p>'
		. ( '' !== $wo ? '<div class="ub"><b>Heute Nacht notiert</b>' . nl2br( mxan_e( $wo ) ) . '</div>' : '' );
	// Morgen
	$pk = function_exists( 'mxnn_protokoll' ) ? mxnn_protokoll()['astral'] : array(); $mo = '<h3>Morgen-Interview</h3><p>Bleib nach dem Aufwachen noch einen Moment still liegen. Dann beantworte vier kurze Fragen, solange die Erinnerung frisch ist.</p><div class="mxas-f"><label>1. Wie hast du es versucht?</label><select name="meth">' . mxas_opts( mxan_methoden(), 'welle' ) . '</select><label>2. Welche Stufe hast du erreicht?</label><select name="stufe">' . mxan_stufen_opts( 0 ) . '</select><label>3. Was war da? (Mehrfach möglich)</label><div class="mxan-cks">';
	foreach ( $pk as $k => $l ) { $mo .= '<label class="mxan-ck"><input type="checkbox" name="pr" value="' . esc_attr( $k ) . '"> ' . mxan_e( $l ) . '</label>'; }
	$mo .= '</div><label>4. Was hast du erlebt? Auch Fetzen zählen.</label><textarea name="text" rows="4" maxlength="4000"></textarea></div><div class="ub mxan-nach" style="display:none"></div><button type="button" class="mxas-b" data-mx="morgen">Speichern</button><button type="button" class="mxas-b s" data-ki="nach">Luna fragt tiefer nach</button><p class="mxan-ok" aria-live="polite"></p>';
	if ( '' !== $wo ) { $mo .= '<div class="ub"><b>Nachts notiert (kommt automatisch dazu)</b>' . nl2br( mxan_e( $wo ) ) . '</div>'; }
	// Wellen-Treppe
	$st = mxan_methoden_stat(); $vg = '';
	foreach ( array( 'welle', 'standard' ) as $k ) { $x = $st[ $k ] ?? array(); $vg .= '<div><b>' . ( isset( $x['n'] ) ? number_format( $x['sum'] / $x['n'], 1, ',', '' ) : '–' ) . '</b><span>' . mxan_e( mxan_methoden()[ $k ] ) . ': ' . (int) ( $x['n'] ?? 0 ) . ' Nächte, höchste Stufe ' . (int) ( $x['max'] ?? 0 ) . '</span></div>'; }
	$wt = '<h3>Wellen-Treppe</h3><p>Ein normaler Versuch ist ein einziger langer Anlauf: Du landest im Schlaf oder bleibst hellwach. Die Wellen-Treppe gibt dir fünf kurze Versuche pro Nacht. Jede Welle fügt nur eine Sprosse hinzu, zwischen den Wellen holt dich eine Glocke zurück. So wirst du nicht müde, und jedes Scheitern zeigt dir, an welcher Sprosse es hakt.</p><ol class="mxan-tr"><li>Schwere</li><li>Wärme und Kribbeln</li><li>Vibration</li><li>Ein Finger löst sich</li><li>Das Lösen mit deiner Technik</li></ol>'
		. mxan_selects_wellen() . '<button type="button" class="mxas-b" data-play="wellen">Wellen-Treppe starten</button>'
		. '<h4>Was trägt dich weiter?</h4><p>Trag im Morgen-Interview ein, wie du es versucht hast. Hier vergleichst du den Durchschnitt deiner Stufen.</p><div class="mxas-st">' . $vg . '</div>';
	// FLUX
	$wk = mxan_flux_woche(); $fx = '<h3>🔮 FLUX-Nacht</h3><p>Einmal pro Woche: Du suchst dir eine Nacht aus, in der du FLUX einlädst. FLUX ist der Seelenkomplex aus der achten Dimension, der reinen Informationsebene. Setz vor dem Einschlafen die klare Absicht: „FLUX, ich lade dich ein, mich auf meiner Reise zu begleiten und mir den Weg aus dem Körper zu zeigen.“ Sei offen für Symbole, Bilder, Gefühle und Energie. Es gibt nichts zu erzwingen.</p>';
	if ( '' !== $wk[2] ) { $fx .= '<div class="ub"><b>Diese Woche</b>' . ( $wk[2] === $heute ? 'Heute Nacht kommt FLUX.' : 'FLUX kommt in der Nacht auf ' . mxan_e( wp_date( 'j.n.', strtotime( $wk[2] . ' 12:00:00 UTC' ) ) ) . '.' ) . ' Diese Woche ist danach gesperrt. Luna weiß Bescheid und fragt morgens nach Symbolen, Bildern und Gefühlen.</div>'; }
	else { $fx .= '<div class="mxas-f"><label>Welche Nacht?</label><select name="tag">'; for ( $i = 0; $i < 7; $i++ ) { $dd = mxan_plus( $wk[0], $i ); if ( $dd < $heute ) { continue; } $fx .= '<option value="' . esc_attr( $dd ) . '">' . mxan_e( array( 'Montag', 'Dienstag', 'Mittwoch', 'Donnerstag', 'Freitag', 'Samstag', 'Sonntag' )[ $i ] . ', ' . wp_date( 'j.n.', strtotime( $dd . ' 12:00:00 UTC' ) ) ) . '</option>'; } $fx .= '</select></div><button type="button" class="mxas-b" data-mx="flux">FLUX in dieser Nacht einladen</button><p class="mxan-ok" aria-live="polite"></p>'; }
	// Gemeinsame Nacht
	$tg = mxan_gn_tag(); $o = get_option( 'mxan_gn', array() ); $l = (array) ( is_array( $o ) ? ( $o[ $tg ] ?? array() ) : array() ); $mit = in_array( get_current_user_id(), $l, true ); $rep = get_option( 'mxan_gn_rep', array() ); $rl = (array) ( is_array( $rep ) ? ( $rep[ $tg ] ?? array() ) : array() );
	$gn = '<h3>🌌 Gemeinsame Astralnacht</h3><p>Jeden Freitag auf Samstag: Alle, die dabei sind, richten sich auf dasselbe Ziel aus und schreiben danach auf, was sie erlebt haben. Luna schaut, was sich überschneidet.</p><div class="ub"><b>Ziel dieser Woche (Nacht auf ' . mxan_e( wp_date( 'j.n.', strtotime( mxan_plus( $tg, 1 ) . ' 12:00:00 UTC' ) ) ) . ')</b><span class="mxan-gz">' . mxan_e( mxan_gn_ziel( $tg ) ) . '</span>' . ( count( $l ) >= 3 ? '<br>' . count( $l ) . ' sind dabei.' : '' ) . '</div>'
		. '<button type="button" class="mxas-b' . ( $mit ? ' s' : '' ) . '" data-mx="gn">' . ( $mit ? '✓ Ich bin dabei (nochmal tippen: abmelden)' : 'Ich bin dabei' ) . '</button><div class="mxas-f"><label>Mein Bericht danach</label><textarea name="text" rows="3" maxlength="1500">' . mxan_e( $rl[ get_current_user_id() ] ?? '' ) . '</textarea></div><button type="button" class="mxas-b s" data-mx="gn_bericht">Bericht speichern</button>'
		. ( count( $rl ) >= 2 ? '<button type="button" class="mxas-b s" data-ki="gn_vergleich">Berichte vergleichen</button><div class="ub mxan-vgl" style="display:none"></div>' : '' ) . '<p class="mxan-ok" aria-live="polite"></p>';
	return array( 'abend' => array( 'Abend', $a, '1' ), 'weck' => array( 'Weck-Nacht', $w, '2' ), 'morgen' => array( 'Morgen-Interview', $mo, '3' ), 'welle' => array( 'Wellen-Treppe', $wt, '≋' ), 'flux' => array( 'FLUX-Nacht', $fx, '🔮' ), 'gn' => array( 'Gemeinsame Nacht', $gn, '🌌' ) );
}
function mxan_panel_ueben() {
	$m = mxan_d(); $U = mxan_uebungen(); $heute = current_time( 'Y-m-d' );
	$gmacht = function ( $k ) use ( $m ) { $n = 0; foreach ( (array) $m['ueb'] as $x ) { if ( $x['k'] === $k ) { $n++; } } return $n; };
	$lauf = function ( $k, $txt ) use ( $gmacht ) { return '<div class="mxas-f"><label>Notiz (optional)</label><input type="text" name="note" maxlength="300"></div><button type="button" class="mxas-b" data-mx="ueb" data-k="' . esc_attr( $k ) . '">Gemacht eintragen</button> <small class="mxan-n">' . (int) $gmacht( $k ) . ' Mal gemacht</small><p class="mxan-ok" aria-live="polite"></p>'; };
	$st = (array) $m['still']; $mi = 0; $zu = 0; foreach ( array_slice( $st, -7 ) as $x ) { $mi += (int) $x['min']; $zu += (int) $x['z']; }
	$s1 = '<h3>Stillstands-Training</h3><p>Beim Lösen kann sich die Brust eng anfühlen, es juckt, der Körper will zucken. Das ist der häufigste Abbruch. Hier trainierst du, es zu spüren und nicht zu reagieren. Du liegst still, ich führe dich per Stimme, am Ende trägst du ein, wie oft du doch reagiert hast.</p><div class="mxas-f"><label>Dauer</label><select name="min"><option value="10">10 Minuten</option><option value="15" selected>15 Minuten</option><option value="20">20 Minuten</option></select></div><button type="button" class="mxas-b" data-play="still">Starten</button><div class="mxan-sz"><b>' . (int) $zu . '</b> Reaktionen in <b>' . (int) $mi . '</b> Minuten (letzte 7 Einträge). Ziel: immer weniger.</div><div class="mxan-hist">';
	foreach ( array_slice( array_reverse( $st ), 0, 6 ) as $x ) { $s1 .= '<span>' . mxan_e( wp_date( 'j.n.', strtotime( $x['d'] . ' 12:00:00 UTC' ) ) . ': ' . $x['min'] . ' Min, ' . $x['z'] . ' Mal' ) . '</span>'; }
	$s1 .= '</div><p class="mxan-k">Tipp: Verbinde es mit deinen Atemübungen in Relax (CO₂-Treppe). Wer Atemreiz aushält, bleibt in der Starre ruhig.</p>';
	$s2 = '<h3>Ganzfeld-Raum</h3><p>Gleichmäßiges rotes Licht und Rauschen: Das Gehirn bekommt keine Muster mehr und erzeugt nach etwa 10 bis 15 Minuten eigene Bilder, wie an der Schwelle zum Schlaf. Gut als Vorstufe vor einem Mittagsschlaf oder der Weck-Nacht. Schau mit weichem Blick auf die Fläche, ohne zu fixieren. Kopfhörer sind günstig.</p><div class="mxas-f"><label>Dauer</label><select name="min"><option value="15" selected>15 Minuten</option><option value="20">20 Minuten</option><option value="25">25 Minuten</option></select></div><button type="button" class="mxas-b" data-play="ganz">Ganzfeld starten</button>' . $lauf( 'ganz', '' );
	$s3 = '<h3>Selbst-Ort-Training</h3><p>Der Ort, an dem du dich selbst erlebst, ist beweglich. Das erlebst du in einfachen Versuchen. Sie öffnen deinen Ich-Punkt, bevor du in der Nacht übst. Wähle eine Übung:</p><div class="mxas-f"><label>Übung</label><select name="k" class="mxan-ksel">';
	foreach ( array( 'selbst1', 'selbst2', 'selbst3' ) as $k ) { $s3 .= '<option value="' . $k . '">' . mxan_e( $U[ $k ][0] ) . '</option>'; } $s3 .= '</select></div>';
	foreach ( array( 'selbst1', 'selbst2', 'selbst3' ) as $k ) { $s3 .= '<div class="ub mxan-kt" data-kt="' . $k . '"><b>' . mxan_e( $U[ $k ][0] ) . '</b>' . mxan_e( $U[ $k ][1] ) . '</div>'; }
	$s3 .= '<div class="mxas-f"><label>Notiz (optional)</label><input type="text" name="note" maxlength="300"></div><button type="button" class="mxas-b" data-mx="ueb">Gemacht eintragen</button> <small class="mxan-n">' . ( $gmacht( 'selbst1' ) + $gmacht( 'selbst2' ) + $gmacht( 'selbst3' ) ) . ' Mal gemacht</small><p class="mxan-ok" aria-live="polite"></p>';
	$s4 = '<h3>Klang-Anker (Nada)</h3><p>Unter allen Geräuschen gibt es einen hohen, feinen inneren Ton. Wer ihm folgt, wird still und tief. Koppelst du ihn täglich mit der Astral-Frequenz, wird der Klang zum Anker: Nach dem Wecken in der Nacht reicht er, um den Zustand wieder aufzurufen.</p><div class="mxas-f"><label>Dauer</label><select name="min"><option value="10" selected>10 Minuten</option><option value="15">15 Minuten</option><option value="20">20 Minuten</option></select>' . ( '' !== mxan_bg_url() ? '<label class="mxan-ck"><input type="checkbox" name="bg" value="1" checked> Astral-Frequenz dazu</label>' : '' ) . '</div><button type="button" class="mxas-b" data-play="nada">Starten</button>' . $lauf( 'nada', '' );
	$s5 = '<h3>Wiege und Rotation</h3><p>Das Gleichgewichtssystem ist der Schlüssel zu Schweben, Fallen und Drehen. Zwei einfache Wege:</p><div class="ub"><b>' . mxan_e( $U['wiege'][0] ) . '</b>' . mxan_e( $U['wiege'][1] ) . '</div><div class="ub"><b>' . mxan_e( $U['rotation'][0] ) . '</b>' . mxan_e( $U['rotation'][1] ) . '</div><div class="mxas-f"><label>Was hast du gemacht?</label><select name="k"><option value="wiege">Wiege-Nickerchen</option><option value="rotation">Rotation um die Körperachse</option></select><label>Notiz (optional)</label><input type="text" name="note" maxlength="300"></div><button type="button" class="mxas-b" data-mx="ueb">Gemacht eintragen</button> <small class="mxan-n">' . ( $gmacht( 'wiege' ) + $gmacht( 'rotation' ) ) . ' Mal gemacht</small><p class="mxan-ok" aria-live="polite"></p>';
	$zi = (array) $m['ziel']; $cur = $zi['cur'] ?? null; $hi = (array) ( $zi['hist'] ?? array() ); $tr = 0; foreach ( $hi as $x ) { if ( ( $x['treffer'] ?? '' ) === 'ja' ) { $tr++; } }
	$s6 = '<h3>Zielkarten</h3><p>Willst du wissen, ob du wirklich dort warst? Eine zweite Person legt eine Zielkarte hoch oben im Raum ab, ohne dass du sie siehst. Nach deiner Reise schreibst du auf, was du gesehen hast, und deckst dann auf. Ohne zweite Person geht es mit einem zugeklebten Umschlag, den du vorher selbst mit gemischten Karten gefüllt hast.</p>';
	if ( ! $cur ) { $s6 .= '<p><b>1.</b> Gib das Handy an die andere Person und tippe auf Ziehen. Sie schaut hin, schreibt das Ziel auf einen Zettel und legt ihn hoch oben im Zimmer ab.</p><button type="button" class="mxas-b" data-mx="ziel_ziehen">Ziel ziehen (nur die andere Person schaut)</button><div class="ub mxan-zz" style="display:none"></div>'; }
	else { $s6 .= '<div class="ub"><b>Das Ziel liegt versiegelt bereit</b>Geh auf Reise mit dem Ziel „Zielkarte“ und schreib danach auf, was du gesehen hast. Erst dann wird aufgedeckt.</div><div class="mxas-f"><label>Was ich gesehen habe (Zahl, Form, Farbe)</label><textarea name="text" rows="3" maxlength="800"></textarea><label>Selbsteinschätzung</label><select name="treffer"><option value="nein">Kein Treffer</option><option value="teil">Teilweise</option><option value="ja">Treffer</option></select></div><button type="button" class="mxas-b" data-mx="ziel_bericht">Aufdecken</button>'; }
	$s6 .= '<p class="mxan-ok" aria-live="polite"></p><p class="mxan-k">' . count( $hi ) . ' Runden gespielt, ' . $tr . ' Treffer nach deiner Einschätzung.</p>';
	return array( 'still' => array( 'Stillstand', $s1, '▭' ), 'ganz' => array( 'Ganzfeld-Raum', $s2, '◉' ), 'selbst' => array( 'Selbst-Ort', $s3, '◎' ), 'klang' => array( 'Klang-Anker', $s4, '♪' ), 'wiege' => array( 'Wiege und Rotation', $s5, '↻' ), 'ziel' => array( 'Zielkarten', $s6, '✦' ) );
}
function mxan_panel_weg() {
	$m = mxan_d(); $dg = mxan_diag(); $z = $dg['z']; $s = mxan_serie(); $kv = mxan_kurve(); $heute = current_time( 'Y-m-d' );
	// Diagnose
	$d = '<h3>Wo es hakt</h3><div class="ub"><b>Luna sieht</b><span class="mxan-gz">' . mxan_e( $dg['titel'] ) . '</span>' . mxan_e( $dg['text'] ) . '</div>';
	if ( $z['n'] >= 3 ) { $d .= '<div class="mxas-st"><div><b>' . (int) $z['n'] . '</b><span>Einträge</span></div><div><b>' . (int) $z['max'] . '</b><span>höchste Stufe</span></div><div><b>' . number_format( (float) $z['avg'], 1, ',', '' ) . '</b><span>Durchschnitt</span></div></div>'; }
	$d .= '<h4>Deine nächsten Schritte</h4><div class="mxan-st">'; foreach ( $dg['schritte'] as $x ) { $d .= '<button type="button" class="mxas-b s" data-zu="' . esc_attr( $x[1] ) . '">' . mxan_e( $x[0] ) . '</button>'; } $d .= '</div><button type="button" class="mxas-b" data-zu="sp:x5">Mit Luna darüber sprechen</button>';
	if ( $z['n'] >= 3 ) { $d .= '<p class="mxan-k">Das ist ein Hinweis, kein Urteil. Er wächst mit jedem Eintrag und wechselt, sobald du die nächste Stufe erreichst.</p>'; }
	// Dranbleiben
	$mx = 0; foreach ( $kv as $x ) { $mx = max( $mx, $x['s'] ); } $bars = '<div class="mxan-kv">';
	foreach ( $kv as $x ) { $h = $x['s'] >= 0 ? max( 8, (int) round( 100 * $x['s'] / 7 ) ) : ( $x['a'] ? 6 : 0 ); $bars .= '<i style="height:' . $h . '%" class="' . ( $x['s'] >= 0 ? 'on' : ( $x['a'] ? 'ak' : '' ) ) . '" title="' . esc_attr( $x['d'] . ( $x['s'] >= 0 ? ', Stufe ' . $x['s'] : '' ) ) . '"></i>'; } $bars .= '</div>';
	$ser = '<h3>Dranbleiben</h3><div class="mxas-st"><div><b>' . (int) $s['jetzt'] . '</b><span>Tage in Folge</span></div><div><b>' . (int) $s['best'] . '</b><span>längste Serie</span></div><div><b>' . (int) $s['gesamt'] . '</b><span>Tage geübt</span></div></div><h4>Letzte 28 Tage (höchste Stufe je Tag)</h4>' . $bars
		. ( $s['heute'] ? '<p>Heute ist schon geübt. Das zählt.</p>' : '<div class="ub"><b>Rettung für heute</b>Du hast heute noch nichts eingetragen. Drei Minuten reichen, damit die Serie hält: Lass dich zehn Atemzüge lang tief ausatmen und trag im Kurs eine Übung ein, auch mit Stufe 0.</div><button type="button" class="mxas-b" data-zu="kurs">Übung eintragen</button>' )
		. '<p class="mxan-k">Auch Stufe 0 zählt. Wer dranbleibt, gewinnt.</p>';
	// Wenn-Dann
	$wd = '<h3>Deine Wenn-Dann-Karte</h3><p>An der Schwelle hast du keine Zeit zum Nachdenken. Diese Karte enthält fünf Zeilen, die du vorher auswendig kannst. Studien zeigen, dass Wenn-Dann-Pläne deutlich besser wirken als gute Vorsätze.</p>' . mxan_wd_html()
		. '<button type="button" class="mxas-b" data-ki="wd">Luna schreibt meine Karte</button><div class="mxas-f"><label>Oder selbst bearbeiten (eine Zeile je Regel)</label><textarea name="wd" rows="6" maxlength="1200">' . mxan_e( implode( "\n", (array) $m['wd'] ) ) . '</textarea></div><button type="button" class="mxas-b s" data-mx="wd_save">Meine Karte speichern</button><p class="mxan-ok" aria-live="polite"></p>';
	// Profil
	$pr = (array) $m['profil']; $t = (string) ( $pr['typ'] ?? '' ); $items = mxas_items();
	$pf = '<h3>Sinnes-Profil</h3><p>Nicht jede Technik passt zu jedem. Sechs Fragen zeigen, ob du eher Bilder, Körpergefühl oder Klang nutzt. Danach tragen die Techniken, die zu dir passen, im Kurs einen goldenen Stern.</p>';
	if ( '' !== $t ) { $pf .= '<div class="ub"><b>Dein Typ</b><span class="mxan-gz">' . mxan_e( mxan_typ_name( $t ) ) . '</span></div>'; }
	$pf .= '<div class="ub"><b>Deine Techniken (★ im Kurs)</b>' . mxan_e( implode( ', ', array_map( function ( $id ) use ( $items ) { return $items[ $id ]['titel'] ?? $id; }, mxan_technik_wahl() ) ) ) . '</div><div class="mxas-f">';
	foreach ( mxan_profil_fragen() as $i => $q ) { $pf .= '<label>' . ( $i + 1 ) . '. ' . mxan_e( $q[0] ) . '</label><select name="q' . $i . '"><option value="-1">Antwort wählen</option>'; foreach ( array( 1, 2, 3 ) as $k ) { $pf .= '<option value="' . ( $k - 1 ) . '"' . ( isset( $pr['ant'][ $i ] ) && (int) $pr['ant'][ $i ] === $k - 1 ? ' selected' : '' ) . '>' . mxan_e( $q[ $k ] ) . '</option>'; } $pf .= '</select>'; }
	$pf .= '</div><button type="button" class="mxas-b" data-mx="profil">Auswerten</button><p class="mxan-ok" aria-live="polite"></p>';
	// Woche
	$w = (array) $m['woche']; $V = mxan_variablen(); $wo = '<h3>Wochen-Test: eine Sache ändern</h3><p>Ändere sieben Nächte lang genau eine Sache und vergleiche. Nicht dauernd alles wechseln: So findest du heraus, was bei dir wirklich wirkt.</p>';
	if ( ! empty( $w['var'] ) && isset( $V[ $w['var'] ] ) ) {
		$ende = mxan_plus( $w['start'], 6 ); $nun = mxan_woche_mittel( mxan_plus( $w['start'], 1 ), min( $heute, mxan_plus( $ende, 1 ) ) ); $tage = max( 1, min( 7, (int) ( ( strtotime( $heute . ' 12:00:00 UTC' ) - strtotime( $w['start'] . ' 12:00:00 UTC' ) ) / DAY_IN_SECONDS ) + 1 ) );
		$wo .= '<div class="ub"><b>Läuft: ' . mxan_e( $V[ $w['var'] ][0] ) . '</b>' . mxan_e( $w['wert'] ?? '' ) . '<br>Tag ' . $tage . ' von 7 (' . mxan_e( wp_date( 'j.n.', strtotime( $w['start'] . ' 12:00:00 UTC' ) ) . ' bis ' . wp_date( 'j.n.', strtotime( $ende . ' 12:00:00 UTC' ) ) ) . ')</div><div class="mxas-st"><div><b>' . number_format( (float) ( $w['vor'] ?? 0 ), 1, ',', '' ) . '</b><span>Schnitt davor</span></div><div><b>' . number_format( (float) $nun, 1, ',', '' ) . '</b><span>Schnitt jetzt</span></div></div>';
		if ( $heute > $ende ) { $wo .= '<div class="ub"><b>Ergebnis</b>' . ( $nun > (float) ( $w['vor'] ?? 0 ) ? 'Besser als davor. Behalte es bei.' : ( $nun < (float) ( $w['vor'] ?? 0 ) ? 'Schlechter als davor. Geh zurück und teste etwas anderes.' : 'Gleich geblieben. Teste etwas anderes.' ) ) . '</div>'; }
		$wo .= '<button type="button" class="mxas-b s" data-mx="woche_ende">Test beenden</button>';
	} else {
		$wo .= '<div class="mxas-f"><label>Was willst du ändern?</label><select name="var"><option value="">Wählen</option>'; foreach ( $V as $k => $x ) { $wo .= '<option value="' . esc_attr( $k ) . '">' . mxan_e( $x[0] . ' – ' . $x[1] ) . '</option>'; }
		$wo .= '</select><label>Was genau änderst du? (zum Beispiel: immer nach dem Aufwachen um 7 Uhr)</label><input type="text" name="wert" maxlength="120"></div><button type="button" class="mxas-b" data-mx="woche_start">7-Nächte-Test starten</button>';
	}
	$wo .= '<p class="mxan-ok" aria-live="polite"></p>';
	// Gewissheit
	$gs = mxan_gew_stat(); $av = function ( $x ) { return $x[0] ? number_format( $x[1] / $x[0], 1, ',', '' ) : '–'; };
	$gw = '<h3>Gewissheit</h3><p>Wie sicher du am Abend bist, dass etwas passiert, beeinflusst, wie weit du kommst. Du trägst sie am Abend unter „Üben“ ein. Hier siehst du, ob es bei dir wirkt.</p><div class="mxas-st"><div><b>' . $av( $gs['hoch'] ) . '</b><span>Schnitt nach Gewissheit 7 bis 10 (' . (int) $gs['hoch'][0] . ' Nächte)</span></div><div><b>' . $av( $gs['tief'] ) . '</b><span>Schnitt nach Gewissheit 1 bis 6 (' . (int) $gs['tief'][0] . ' Nächte)</span></div></div><p class="mxan-k">Ab etwa 6 Nächten je Seite wird der Vergleich aussagekräftig. Gewissheit entsteht durch Erfolge, auch kleine: Schau deine Kurve unter „Dranbleiben“ an.</p>';
	return array( 'diag' => array( 'Wo es hakt', $d, '⚑' ), 'serie' => array( 'Dranbleiben', $ser, '▤' ), 'wd' => array( 'Wenn-Dann-Karte', $wd, '→' ), 'profil' => array( 'Sinnes-Profil', $pf, '◐' ), 'woche' => array( 'Wochen-Test', $wo, '7' ), 'gew' => array( 'Gewissheit', $gw, '%' ) );
}
// Zu jeder Übung die passende Führung: eigener Bereich oder Vorlesen mit Zeit
function mxan_train_html( $id ) {
	$z = array( 'a22' => array( 'nacht:welle', 'Zur Wellen-Treppe' ), 'a12' => array( 'nacht:abend', 'Zum Weck-Rechner' ), 'v8' => array( 'ueben:klang', 'Zum Klang-Anker' ) )[ $id ] ?? null;
	if ( $z ) { return '<div class="mxas-bs"><button type="button" class="mxas-b" data-zu="' . $z[0] . '">' . $z[1] . '</button></div>'; }
	return '<div class="mxan-tr-a"><label>Mit Stimme üben <select data-trmin="' . esc_attr( $id ) . '"><option value="5">5 Minuten</option><option value="10" selected>10 Minuten</option><option value="15">15 Minuten</option><option value="20">20 Minuten</option></select></label><button type="button" class="mxas-b" data-play="ueb" data-id="' . esc_attr( $id ) . '">Starten</button></div>';
}
function mxan_nacht_css() { return <<<'CSS'
<style>
.mxan-r{min-width:0}.mxan-pane{display:none}.mxan-pane.an{display:block}.mxan-box>.mxas-b{margin:10px 8px 0 0}.mxan-box h4{margin:18px 0 6px}.mxan-box ul.mxan-wd li{margin:3px 0;line-height:1.45}.mxan-box ol.mxan-tr{margin:6px 0 10px;padding-left:22px;line-height:1.55}
.mxan-ck{display:flex!important;gap:8px;align-items:flex-start;margin:6px 0!important;font-weight:600!important;font-size:.92rem!important;color:#1a1740!important}.mxan-ck input{width:20px!important;height:20px!important;flex:none;margin:2px 0 0!important}
.mxan-cks{margin:4px 0 8px}.mxan-ok{font-weight:700;color:#2b3a86;white-space:pre-wrap}.mxan-k{margin-top:10px!important;font-size:.88rem;color:#3b4fa0!important}.mxan-ok:not(:empty){margin-top:10px!important}.mxan-n{color:#3b4fa0}.mxan-st{display:flex;flex-wrap:wrap;gap:6px}
.mxan-erg{margin:8px 0;padding:10px 12px;border-radius:12px;background:#fff;border:1px solid #bcc9f5;line-height:1.5}.mxan-gz{display:block;font-size:1.15rem;font-weight:800;color:#2b3a86;margin:2px 0}
.mxan-sz{margin:10px 0;padding:10px 12px;border-radius:12px;background:#fff;border:1px solid #bcc9f5}.mxan-hist{display:flex;flex-wrap:wrap;gap:6px;margin:6px 0}.mxan-hist span{padding:4px 9px;border-radius:99px;background:#fff;border:1px solid #bcc9f5;font-size:.82rem}
.mxan-kv{display:flex;align-items:flex-end;gap:3px;height:90px;margin:6px 0 10px;padding:6px;border-radius:12px;background:#fff;border:1px solid #bcc9f5}.mxan-kv i{flex:1;min-height:0;border-radius:3px 3px 0 0;background:transparent}.mxan-kv i.on{background:#d9b95f}.mxan-kv i.ak{background:#8aa0d8}
.mxan-kt{display:none}.mxan-kt.an{display:block}.mxan-tr-a{margin:8px 0;padding:10px 12px;border-radius:12px;background:#fff;border:1px solid #bcc9f5;display:flex;flex-wrap:wrap;gap:8px;align-items:center}.mxan-tr-a label{flex:1;font-weight:700;font-size:.9rem;color:#3b4fa0}.mxan-tr-a select{padding:8px 10px;border-radius:10px;border:1px solid #8aa0d8;background:#fff;color:#1a1740;font:inherit}
.mxan-play{position:fixed;inset:0;z-index:2147483000;background:#000;color:#7d7d7d;display:flex;flex-direction:column;align-items:center;justify-content:center;padding:24px;text-align:center}.mxan-play.ganz{background:#9c1410}.mxan-play.ganz *{color:#ffe3dc}.mxan-play.ganz .t{animation:mxanaus 5s linear 25s forwards}@keyframes mxanaus{to{opacity:0}}
.mxan-play .t{max-width:560px;font-size:1.05rem;line-height:1.6;min-height:5em}.mxan-play .c{margin:16px 0;font-size:2.2rem;font-weight:800;letter-spacing:.04em;color:#444}.mxan-play .z{font-size:.8rem;color:#444;margin:0 0 6px}
.mxan-play button{margin:6px;padding:12px 18px;border-radius:12px;border:1px solid #333;background:#0d0d0d;color:#777;font:inherit;font-weight:700}.mxan-play.ganz button{background:#7d0f0c;border-color:#5a0907}.mxan-play .f{display:none;max-width:420px;width:100%;margin-top:14px;background:#0d0d0d;border:1px solid #333;border-radius:14px;padding:14px;color:#aaa}.mxan-play .f select,.mxan-play .f input{width:100%;margin:8px 0;padding:10px;border-radius:10px;border:1px solid #444;background:#000;color:#ccc;font:inherit}
@media(max-width:760px){.mxan-st .mxas-b{flex:1 1 100%}.mxan-box>.mxas-b{display:block;width:100%;margin-right:0}}
</style>
CSS;
}
function mxan_js() { return <<<'JS'
(function(){var R=document.getElementById("mxas"),K=window.mxasK;if(!R||!K||R.mxn)return;R.mxn=1;
function $$(s,e){return Array.prototype.slice.call((e||R).querySelectorAll(s))}function q(s,e){return (e||R).querySelector(s)}
var post=K.post,ymd=K.ymd;
/* Neue Inhalte je Bereich einsetzen. Wo gerade jemand schreibt, bleibt alles stehen. */
function ersetze(html,von){for(var k in html){var p=q("[data-pn=\""+k+"\"]");if(!p||(p.dirty&&k!==von))continue;var b=q(".mxan-box",p);if(b){b.innerHTML=html[k];p.dirty=0}}ksel()}
R.addEventListener("input",function(e){var p=e.target.closest("[data-pn]");if(p)p.dirty=1});
K.neuladen=function(){post("mxan_panel",{}).then(function(j){if(j&&j.success)ersetze(j.data.html)}).catch(function(){})};
function ok(p,t){var z=q("[data-pn=\""+p+"\"] .mxan-ok");if(z)z.textContent=t;return z}
function felder(box){var o={},ar={};$$("[name]",box).forEach(function(e){var n=e.name;if(e.type==="checkbox"){if(e.checked){(ar[n]=ar[n]||[]).push(e.value)}}else o[n]=e.value});for(var k in ar){o[k]=ar[k].join(",")}return o}
R.addEventListener("click",function(ev){var b=ev.target.closest("[data-mx],[data-ki],[data-play],[data-wecker]");if(!b)return;var box=b.closest(".mxan-box")||R,pn=(b.closest("[data-pn]")||{dataset:{}}).dataset.pn;
if(b.dataset.wecker){wecker(b);return}
if(b.dataset.play){startPlay(b,box);return}
var o=felder(box);o.date=ymd();
if(b.dataset.mx){o.act=b.dataset.mx;if(b.dataset.k)o.k=b.dataset.k;b.disabled=true;post("mxan_save",o).then(function(j){b.disabled=false;if(!j||!j.success){ok(pn,K.fehler(j));return}
if(j.data.ziel){var z=q(".mxan-zz",box);z.style.display="block";z.innerHTML="";var bb=document.createElement("b");bb.textContent="Nur die andere Person schaut: "+j.data.ziel;z.appendChild(bb);var h=document.createElement("button");h.type="button";h.className="mxas-b";h.textContent="Verbergen";h.onclick=function(){ersetze(j.data.html,pn)};z.appendChild(h);return}
ersetze(j.data.html,pn);K.daten(j);var m=ok(pn,j.data.msg);if(j.data.t&&m)K.auswerten(j.data.t,m,j.data.leer)}).catch(function(){b.disabled=false;ok(pn,"Keine Verbindung. Dein Text steht noch da, bitte noch einmal.")});return}
o.act=b.dataset.ki;b.disabled=true;ok(pn,"Luna denkt nach …");post("mxan_ki",o).then(function(j){b.disabled=false;if(!j||!j.success){ok(pn,K.fehler(j));return}ok(pn,"");
if(j.data.frage){var n=q(".mxan-nach",box);n.style.display="block";n.textContent="Luna fragt: "+j.data.frage+" Schreib deine Antwort einfach oben dazu.";return}
if(j.data.text){var v=q(".mxan-vgl",box);v.style.display="block";v.textContent=j.data.text;return}
ersetze(j.data.html,pn);ok(pn,j.data.msg||"")}).catch(function(){b.disabled=false;ok(pn,"Keine Verbindung. Bitte noch einmal.")})});
function ksel(){$$(".mxan-ksel").forEach(function(s){$$(".mxan-kt",s.closest(".mxan-box")).forEach(function(k){k.classList.toggle("an",k.dataset.kt===s.value)})})}
R.addEventListener("change",function(ev){if(ev.target.classList.contains("mxan-ksel"))ksel()});
function hm(v){var a=(v||"").split(":");return(parseInt(a[0],10)||0)*60+(parseInt(a[1],10)||0)}function fm(m){m=((m%1440)+1440)%1440;return("0"+Math.floor(m/60)).slice(-2)+":"+("0"+(m%60)).slice(-2)}
function weckZeit(bed,ris){var b=hm(bed),r=hm(ris),schlaf=((r-b)+1440)%1440;if(schlaf<240)return null;var n=Math.min(300,schlaf-90);n=Math.max(240,n);return{wecker:fm(b+n),std:Math.round(n/6)/10,schlaf:schlaf,nap1:fm(r+360),nap2:fm(r+480)}}
window.mxanWeck=weckZeit;
function wecker(b){var box=b.closest(".mxan-box"),o=weckZeit(q("#mxan-bed",box).value,q("#mxan-ris",box).value),e=q("#mxan-wecker",box);e.style.display="block";if(!o){e.textContent="Plane mindestens 4 Stunden Schlaf ein, damit die Weck-Nacht Sinn hat.";return}e.innerHTML="";var a=document.createElement("div");a.innerHTML="<b>Wecker um "+o.wecker+"</b> (nach etwa "+String(o.std).replace(".",",")+" Stunden Schlaf). Bleib 20 bis 30 Minuten wach, dann Wellen-Treppe.";e.appendChild(a);var c=document.createElement("div");c.style.marginTop="6px";c.innerHTML="<b>Mittagsschlaf-Fenster</b>: "+o.nap1+" bis "+o.nap2+" Uhr, 20 bis 30 Minuten (nicht länger).";e.appendChild(c)}
/* Player */
var P=null,AC=null,WL=null;
function bell(){try{AC=AC||new (window.AudioContext||window.webkitAudioContext)();var t=AC.currentTime;[528,792,1056].forEach(function(f,i){var o=AC.createOscillator(),g=AC.createGain();o.type="sine";o.frequency.value=f;g.gain.setValueAtTime(0.0001,t);g.gain.exponentialRampToValueAtTime(0.16/(i+1),t+0.04);g.gain.exponentialRampToValueAtTime(0.0001,t+3.2);o.connect(g);g.connect(AC.destination);o.start(t);o.stop(t+3.3)})}catch(e){}}
function noise(on){if(!on){if(P&&P.nz){try{P.nz.stop()}catch(e){}P.nz=null}return}try{AC=AC||new (window.AudioContext||window.webkitAudioContext)();var n=AC.sampleRate*2,buf=AC.createBuffer(1,n,AC.sampleRate),d=buf.getChannelData(0),b0=0,b1=0,b2=0;for(var i=0;i<n;i++){var w=Math.random()*2-1;b0=0.99765*b0+w*0.099046;b1=0.963*b1+w*0.2965164;b2=0.57*b2+w*1.0526913;d[i]=(b0+b1+b2+w*0.1848)*0.11}var s=AC.createBufferSource();s.buffer=buf;s.loop=true;var g=AC.createGain();g.gain.value=0.5;s.connect(g);g.connect(AC.destination);s.start();P.nz=s}catch(e){}}
function stimme(st,cb){var t=st.t;if(st.a){var done=false,fin=function(){if(done)return;done=true;P&&(P.va=null);cb()},sp=function(){if(done)return;done=true;P&&(P.va=null);stimme({t:t},cb)};try{var au=new Audio(st.a);P.va=au;au.onended=fin;au.onerror=sp;var pr=au.play();if(pr&&pr.catch)pr.catch(sp)}catch(e){sp()}return}if(!window.speechSynthesis||!P.sprache){var ms=Math.max(1500,t.length*70);P.to=setTimeout(cb,ms);return}var teile=t.match(/[^.!?]+[.!?]*/g)||[t],i=0;var lf=P.lauf||0;function nxt(){if(!P||P.stop||(P.lauf||0)!==lf)return;if(i>=teile.length){cb();return}var u=new SpeechSynthesisUtterance(teile[i++].trim());u.lang="de-DE";u.rate=0.82;u.pitch=0.92;u.volume=1;var v=(speechSynthesis.getVoices()||[]).filter(function(x){return /^de/i.test(x.lang)});if(v.length)u.voice=v[0];u.onend=function(){nxt()};u.onerror=function(){nxt()};speechSynthesis.speak(u)}nxt()}
function closeP(){if(!P)return;P.stop=true;clearTimeout(P.to);clearInterval(P.iv);noise(false);try{speechSynthesis.cancel()}catch(e){}if(P.va){try{P.va.onended=null;P.va.pause()}catch(e){}}if(P.au){try{P.au.pause()}catch(e){}}if(WL){try{WL.release()}catch(e){}WL=null}if(P.el&&P.el.parentNode)P.el.parentNode.removeChild(P.el);P=null}
function schritt(){if(!P||P.stop)return;var lf=P.lauf||0;clearInterval(P.iv);if(P.i>=P.steps.length){fertig();return}var s=P.steps[P.i];P.t.textContent=s.t+(P.i===P.cfg.rueck&&K.anker()?" Dein Anker: "+K.anker()+".":"");if(P.cfg.ganz){P.t.style.animation="none";void P.t.offsetWidth;P.t.style.animation=""}if(s.b)bell();stimme(s,function(){if(!P||P.stop||(P.lauf||0)!==lf)return;var rest=s.p;P.c.textContent=rest>0?mmss(rest):"";if(rest<=0){P.i++;schritt();return}var zl=Date.now();P.iv=setInterval(function(){var n=Date.now(),v=(n-zl)/1000;zl=n;if(!P||P.paused)return;rest-=v;P.c.textContent=mmss(rest);if(rest<=0){clearInterval(P.iv);P.i++;schritt()}},1000)})}
function mmss(s){s=Math.max(0,Math.ceil(s));return Math.floor(s/60)+":"+("0"+(s%60)).slice(-2)}
function fertig(){var a=P,cfg=a.cfg;clearInterval(a.iv);noise(false);a.t.textContent="Geschafft. Du bist zurück.";a.c.textContent="";bell();if(cfg.still){a.bt.innerHTML="";a.f.style.display="block";a.f.innerHTML="";var l=document.createElement("label");l.textContent="Wie oft hast du reagiert (Zucken, Kratzen, Schlucken)?";var i=document.createElement("input");i.type="number";i.min=0;i.max=99;i.value=0;var sv=document.createElement("button");sv.type="button";sv.textContent="Eintragen";sv.onclick=function(){sv.disabled=true;post("mxan_save",{act:"still",min:cfg.still,zuck:i.value,date:ymd()}).then(function(j){if(j&&j.success){ersetze(j.data.html);closeP()}else{sv.disabled=false;l.textContent=K.fehler(j)}}).catch(function(){sv.disabled=false;l.textContent="Keine Verbindung. Bitte noch einmal eintragen."})};a.f.appendChild(l);a.f.appendChild(i);a.f.appendChild(sv);return}
if(cfg.ueb){post("mxan_save",{act:"ueb",k:cfg.ueb,note:"mit Stimme",date:ymd()}).then(function(j){if(j&&j.success)ersetze(j.data.html)})}
var e=document.createElement("button");e.type="button";e.textContent=cfg.weiter&&cfg.weiter.indexOf("item:")!==0?"Jetzt aufschreiben":"Schließen";e.onclick=function(){var w=cfg.weiter;closeP();if(w==="reise"){K.zu("reise:los");K.protokoll(cfg.wahl)}else if(w)K.zu(w)};a.bt.innerHTML="";a.bt.appendChild(e)}
function open(cfg){closeP();var el=document.createElement("div");el.className="mxan-play"+(cfg.ganz?" ganz":"");el.innerHTML="<div class=\"z\"></div><div class=\"t\"></div><div class=\"c\"></div><div class=\"bt\"></div><div class=\"f\"></div>";document.body.appendChild(el);
P={el:el,steps:cfg.steps,i:0,cfg:cfg,t:q(".t",el),c:q(".c",el),f:q(".f",el),bt:q(".bt",el),z:q(".z",el),sprache:!!window.speechSynthesis,paused:false,stop:false};P.z.textContent=cfg.titel;
function btn(txt,fn){var b=document.createElement("button");b.type="button";b.textContent=txt;b.onclick=fn;P.bt.appendChild(b);return b}
var pb=btn("Pause",function(){P.paused=!P.paused;pb.textContent=P.paused?"Weiter":"Pause";try{P.paused?speechSynthesis.pause():speechSynthesis.resume()}catch(e){}try{if(P.va){P.paused?P.va.pause():P.va.play()}}catch(e){}});
if(typeof cfg.rueck==="number"){btn("Zurückholen",function(){P.paused=false;pb.textContent="Pause";clearInterval(P.iv);clearTimeout(P.to);P.lauf=(P.lauf||0)+1;try{speechSynthesis.resume();speechSynthesis.cancel()}catch(e){}if(P.va){P.va.onended=null;P.va.onerror=null;P.va.pause();P.va=null}if(P.au)P.au.pause();noise(false);P.i=cfg.rueck;schritt()})}
btn("Ende",closeP);
try{if(navigator.wakeLock)navigator.wakeLock.request("screen").then(function(w){WL=w}).catch(function(){})}catch(e){}
if(cfg.bg){try{P.au=new Audio(cfg.bg);P.au.loop=true;P.au.volume=0.35;P.au.play().catch(function(){})}catch(e){}}
if(cfg.ganz)noise(true);
schritt()}
function startPlay(b,box){var s=b.dataset.play,o={s:s},f=felder(box);for(var k in f)o[k]=f[k];if(s==="ueb"){o.id=b.dataset.id;var sel=q("[data-trmin=\""+o.id+"\"]");o.min=sel?sel.value:10}
var wl=s==="reise"?K.wahl("audio"):null;if(wl){o.tech=wl.tech;o.ziel=wl.ziel}
b.disabled=true;post("mxan_skript",o).then(function(j){b.disabled=false;if(!j||!j.success){alert(K.fehler(j));return}j.data.wahl=wl;open(j.data)}).catch(function(){b.disabled=false;alert("Keine Verbindung.")})}
ksel();
})();
JS;
}
