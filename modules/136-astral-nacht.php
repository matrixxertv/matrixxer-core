<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
/**
 * Astralreisen mit Luna, Erweiterung 1.731.0 (Nacht, Üben, Mein Weg). Hängt an modules/131-astral-luna.php.
 * Nacht: Abend (Weck-Rechner, Gewissheit, Absicht, Wenn-Dann-Karte), Weck-Nacht, Morgen-Interview, Wellen-Treppe, FLUX-Nacht, Gemeinsame Nacht.
 * Üben: Stillstands-Training, Ganzfeld-Raum, Selbst-Ort-Training, Klang-Anker (Nada), Wiege und Rotation, Zielkarten.
 * Mein Weg: Engpass-Diagnose, Dranbleiben, Wenn-Dann-Karte, Sinnes-Profil mit Kernpfad, Wochen-Test mit einer Variable, Gewissheit.
 * Die geführten Abläufe (Wellen-Treppe, Audio-Reise, Übungen mit Stimme) laufen im Browser mit Sprachausgabe und Glocke, der Bildschirm wird dunkel.
 * Alle Daten stehen im Nutzer-Feld mxan; Check-ins und Protokolle werden zusätzlich ins Nachtlabor (Astral-Weg) geschrieben.
 */
function mxan_d() {
	$m = get_user_meta( get_current_user_id(), 'mxan', true ); $m = is_array( $m ) ? $m : array();
	return $m + array( 'gew' => array(), 'abend' => array(), 'nacht' => array(), 'still' => array(), 'ueb' => array(), 'profil' => array(), 'wd' => array(), 'woche' => array(), 'flux' => array(), 'gn' => array(), 'ziel' => array(), 'plan' => array() );
}
function mxan_psave( $m ) { update_user_meta( get_current_user_id(), 'mxan', $m ); }
function mxas_rep_add( &$p, $id, $tech, $ziel, $s, $tx, $titel, $meth = '' ) {
	$ev = '';
	if ( function_exists( 'mxw_claude' ) && '' !== trim( $tx ) ) {
		$sys = mxas_charakter() . mxas_wissen() . mxan_luna_kontext() . "\nSie hat gerade ihr Protokoll geschrieben. Stufe, die sie angibt: " . ( mxas_stufen()[ $s ] ?? '' ) . ". Antworte in höchstens 4 Sätzen: Was war schon stark, was ist die wahrscheinlichste Bremse, und der eine nächste Schritt. Keine Wertung ihres Erlebens als wahr oder falsch.";
		$r = mxw_claude( $sys, array( array( 'role' => 'user', 'content' => 'Protokoll: ' . $tx ) ), 500, 'klartraum' ); if ( ! empty( $r[0] ) ) { $ev = trim( (string) $r[1] ); }
	}
	$p['rep'][] = array( 't' => time(), 'id' => $id, 'titel' => $titel, 'tech' => $tech, 'ziel' => $ziel, 'stufe' => (int) $s, 'text' => $tx, 'ev' => $ev, 'meth' => $meth );
	$p['rep'] = array_slice( $p['rep'], -200 );
	return $ev;
}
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
function mxan_events() {
	$p = mxas_p(); $e = array();
	foreach ( (array) $p['log'] as $lg ) { foreach ( (array) $lg as $d => $x ) { $e[] = array( 'd' => (string) $d, 's' => (int) ( $x['s'] ?? 0 ), 'n' => (string) ( $x['n'] ?? '' ), 'm' => '' ); } }
	foreach ( (array) $p['rep'] as $r ) { $e[] = array( 'd' => wp_date( 'Y-m-d', (int) ( $r['t'] ?? 0 ) ), 's' => (int) ( $r['stufe'] ?? 0 ), 'n' => (string) ( $r['text'] ?? '' ), 'm' => (string) ( $r['meth'] ?? '' ) ); }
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
	foreach ( mxan_events() as $e ) { $max[ $e['d'] ] = max( $max[ $e['d'] ] ?? 0, $e['s'] ); }
	$o = array(); for ( $i = 27; $i >= 0; $i-- ) { $d = mxan_plus( $heute, -$i ); $o[] = array( 'd' => $d, 's' => $max[ $d ] ?? -1, 'a' => isset( $t[ $d ] ) ); }
	return $o;
}
function mxan_diag_ereignisse( $ev ) {
	$n = count( $ev ); $max = 0; $sum = 0; $l01 = 0; $g5 = 0; $ang = 0; $ein = 0;
	foreach ( $ev as $i => $e ) { $max = max( $max, $e['s'] ); $sum += $e['s']; if ( $e['s'] <= 1 ) { $l01++; } if ( $e['s'] >= 5 ) { $g5++; } }
	foreach ( array_slice( $ev, -12 ) as $e ) {
		if ( preg_match( '/angst|panik|erschr|schreck|druck|atemnot|keine luft|beklemm|eng /iu', $e['n'] ) ) { $ang++; }
		if ( preg_match( '/eingeschlafen|eingenickt|weggedriftet|zu müde|müde/iu', $e['n'] ) ) { $ein++; }
	}
	return array( 'n' => $n, 'max' => $max, 'avg' => $n ? round( $sum / $n, 1 ) : 0, 'l01' => $n ? $l01 / $n : 0, 'g5' => $n ? $g5 / $n : 0, 'ang' => $ang, 'ein' => $ein );
}
function mxan_diag( $ev = null ) {
	$ev = null === $ev ? mxan_events() : $ev; $z = mxan_diag_ereignisse( $ev );
	$D = array(
		'daten' => array( 'Noch zu wenig Daten', 'Trag mindestens 3 Check-ins oder Protokolle ein, dann erkenne ich deinen Engpass. Bis dahin: die Probenacht und die Wellen-Treppe bis Sprosse 3.', array( array( 'Probenacht machen', 'item:a22' ), array( 'Wellen-Treppe starten', 'nav:nacht:welle' ), array( 'Check-in eintragen', 'tab:plan' ) ) ),
		'angst' => array( 'Angst oder Druck an der Schwelle', 'In deinen Notizen tauchen Angst, Schreck oder Druck auf der Brust auf. Das ist der häufigste Abbruch und trainierbar: Der Körper lernt, dass nichts passiert.', array( array( 'Stillstands-Training', 'nav:ueben:still' ), array( 'Rückkehr-Anker üben (Klasse 0)', 'item:d4' ), array( 'Wenn-Dann-Karte schärfen', 'nav:weg:wd' ) ) ),
		'einschlafen' => array( 'Du schläfst ein, bevor die Schwelle kommt', 'Mehrere Notizen sagen müde oder eingeschlafen. Dann hilft ein ausgeruhter Zeitpunkt und etwas, das dich zurückholt.', array( array( 'Weck-Nacht statt später Abend', 'nav:nacht:weck' ), array( 'Wellen-Treppe: die Glocke holt dich zurück', 'nav:nacht:welle' ), array( 'Mittagsschlaf-Fenster im Weck-Rechner', 'nav:nacht:abend' ) ) ),
		'tief' => array( 'Der Körper lässt noch nicht tief genug los', 'Deine Check-ins bleiben bei Stufe 0 bis 1. Es fehlt tiefe Schwere, nicht eine bessere Technik.', array( array( 'Progressive Entspannung und Atem 4 zu 6', 'item:r1' ), array( 'Ganzfeld-Raum vor dem Mittagsschlaf', 'nav:ueben:ganz' ), array( 'Wiege-Nickerchen', 'nav:ueben:wiege' ) ) ),
		'schwelle' => array( 'Wärme und Kribbeln, aber es baut sich nichts auf', 'Du erreichst die ersten Stufen, die Vibration kommt aber nicht in Gang. Der Geist braucht mehr Stille oder der Körper einen Auslöser.', array( array( 'Atem-Wellen', 'item:v3' ), array( 'Gedankenstille: die reine Zeit', 'item:w3' ), array( 'Nada: der innere Klang', 'item:v8' ) ) ),
		'vibration' => array( 'Die Vibration kommt, aber das Lösen folgt nicht', 'Du erreichst Vibrationen (Stufe 3 bis 4). Jetzt entscheidet, ob du sie ruhig halten und den nächsten kleinen Schritt gehen kannst.', array( array( 'Vibration halten und durchlassen', 'item:v6' ), array( 'Phantom-Bewegung: ein Finger', 'item:a7' ), array( 'Wellen-Treppe komplett', 'nav:nacht:welle' ) ) ),
		'loesen' => array( 'Teilaustritt ist da, der volle Austritt hakt', 'Hand, Arm oder Bein lösen sich schon. Der letzte Schritt ist meist Mut und die passende Technik für die Sprosse 5.', array( array( 'Roll-out und Lift-out', 'item:a3' ), array( 'Zwei Türen: bewusst in den Traum rutschen', 'item:x7' ), array( 'Dissoziations-Sprung', 'item:a11' ) ) ),
		'halten' => array( 'Du löst dich, aber der Zustand trägt nicht lange', 'Du erreichst den Austritt, das Bild verblasst aber schnell. Jetzt geht es um Stabilisieren und Ruhe.', array( array( 'Stabilisieren', 'item:x1' ), array( 'Wiederverbindung', 'item:a19' ), array( 'Ortswechsel und Fliegen', 'item:x2' ) ) ),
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

// ---- Sinnes-Profil und Kernpfad ---------------------------------------------------------------------------------------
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
function mxan_kern() {
	$typ = (string) ( mxan_d()['profil']['typ'] ?? '' );
	$pick = array( 'bild' => array( 'a15', 'a10' ), 'koerper' => array( 'v3', 'a3' ), 'klang' => array( 'v4', 'v8' ) );
	return array_merge( array( 'a12', 'a22' ), $pick[ $typ ] ?? array( 'a15', 'v3' ) );
}

// ---- Nachtlabor-Anbindung ----------------------------------------------------------------------------------------------
function mxan_pr_aus_stufe( $s ) {
	$s = (int) $s; if ( $s <= 0 ) { return ''; }
	return array( 1 => 'a_schwere', 2 => 'a_vibration', 3 => 'a_vibration', 4 => 'a_schweben', 5 => 'a_schweben', 6 => 'a_schweben,a_austritt', 7 => 'a_austritt' )[ min( 7, $s ) ];
}
function mxan_seq_sync( $tag, $stufe, $text, $tech, $src, $pr = '' ) {
	if ( ! function_exists( 'mxtr_seq_add' ) || ! function_exists( 'mxtr_t' ) ) { return; }
	global $wpdb; $uid = get_current_user_id(); $stufe = (int) $stufe; if ( $stufe < 0 ) { return; }
	$ein = wp_json_encode( array( 'pr' => '' !== $pr ? $pr : mxan_pr_aus_stufe( $stufe ), 'tk' => (string) $tech, 'src' => (string) $src ) );
	$art = $stufe >= 6 ? 'astral' : 'astral_v'; $tx = mb_substr( trim( (string) $text ), 0, 1500 );
	$id = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . mxtr_t( 'seq' ) . ' WHERE user_id=%d AND tag=%s AND art IN (\'astral\',\'astral_v\') AND eindruck LIKE %s', $uid, $tag, '%' . $wpdb->esc_like( '"src":"' . $src . '"' ) . '%' ) );
	if ( $id ) { $wpdb->update( mxtr_t( 'seq' ), array( 'art' => $art, 'text' => $tx, 'eindruck' => $ein ), array( 'id' => $id ) ); if ( function_exists( 'mxtr_seq_sync' ) ) { mxtr_seq_sync( $uid, $tag ); } return; }
	mxtr_seq_add( $uid, $tag, array( 'art' => $art, 'wann' => 'nacht', 'text' => $tx, 'eindruck' => $ein ) );
}

// ---- Luna kennt den Weg --------------------------------------------------------------------------------------------------
function mxan_luna_kontext() {
	$m = mxan_d(); $dg = mxan_diag(); $s = mxan_serie(); $o = "\n\nDEIN WEG MIT IHR (aus ihrer Nacht-Seite, nutze es still als Hintergrund und erwähne es nur, wenn es hilft):\n";
	$o .= '- Engpass laut Diagnose: ' . $dg['titel'] . ' (' . $dg['z']['n'] . ' Einträge, höchste Stufe ' . $dg['z']['max'] . ', Durchschnitt ' . $dg['z']['avg'] . ").\n";
	$t = (string) ( $m['profil']['typ'] ?? '' ); $o .= '- Sinnes-Profil: ' . ( '' !== $t ? mxan_typ_name( $t ) : 'noch nicht gemacht, schlag ihr den Test unter Mein Weg vor' ) . '. Kernpfad: ' . implode( ', ', array_map( function ( $id ) { return mxas_items()[ $id ]['titel'] ?? $id; }, mxan_kern() ) ) . ".\n";
	$o .= '- Serie: ' . $s['jetzt'] . ' Tage in Folge, längste ' . $s['best'] . ".\n";
	$wd = (array) $m['wd']; if ( $wd ) { $o .= "- Ihre Wenn-Dann-Karte für die Schwelle:\n  " . implode( "\n  ", array_map( 'strval', $wd ) ) . "\n"; }
	$w = (array) $m['woche']; if ( ! empty( $w['var'] ) ) { $o .= '- Sie testet gerade eine Variable: ' . $w['var'] . ' = ' . ( $w['wert'] ?? '' ) . ' seit ' . ( $w['start'] ?? '' ) . ".\n"; }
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
	elseif ( 'reise' === $s ) { $o['steps'] = mxan_skript_reise( $tech, isset( mxan_ziel_texte()[ $ziel ] ) ? $ziel : 'frei' ); $o['titel'] = 'Audio-Reise'; $o['weiter'] = 'nacht:morgen'; $o['rueck'] = count( $o['steps'] ) - 2; }
	elseif ( 'ueb' === $s ) { $it = mxas_items()[ sanitize_key( wp_unslash( $_POST['id'] ?? '' ) ) ] ?? null; if ( ! $it ) { wp_send_json_error( 'Unbekannte Übung.' ); } $o['steps'] = mxan_skript_ueb( $it['titel'] . '. ' . $it['text'], $min ); $o['titel'] = $it['titel']; $o['weiter'] = 'plan:' . $it['id']; }
	elseif ( 'still' === $s ) { $o['steps'] = mxan_skript_still( $min ); $o['titel'] = 'Stillstands-Training'; $o['still'] = max( 5, min( 30, $min ) ); }
	elseif ( 'nada' === $s ) { $o['steps'] = mxan_skript_nada( $min ); $o['titel'] = 'Nada: der innere Klang'; $o['ueb'] = 'nada'; }
	elseif ( 'ganz' === $s ) { $o['steps'] = mxan_skript_ganz( $min ); $o['titel'] = 'Ganzfeld-Raum'; $o['ganz'] = 1; $o['ueb'] = 'ganz'; }
	else { wp_send_json_error( 'Unbekannter Ablauf.' ); }
	wp_send_json_success( $o );
} );
function mxan_tabs_html( $tabs ) { $h = array(); foreach ( $tabs as $t ) { if ( in_array( $t, array( 'nacht', 'ueben', 'weg' ), true ) ) { $h[ $t ] = mxan_panel( $t ); } } return $h; }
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
		$m['nacht'][ $d ]['weck'] = trim( ( $m['nacht'][ $d ]['weck'] ?? '' ) . ( isset( $m['nacht'][ $d ]['weck'] ) ? "\n" : '' ) . wp_date( 'H:i' ) . ' ' . $t ); $msg = 'Notiert. Du siehst es morgens im Interview.';
	} elseif ( 'morgen' === $act ) {
		$s = max( 0, min( 7, (int) ( $_POST['stufe'] ?? 0 ) ) ); $tx = $f( 'text', 4000 ); $meth = sanitize_key( wp_unslash( $_POST['meth'] ?? 'standard' ) ); if ( ! isset( mxan_methoden()[ $meth ] ) ) { $meth = 'standard'; }
		$prk = array_keys( function_exists( 'mxnn_protokoll' ) ? mxnn_protokoll()['astral'] : array() ); $pr = array_values( array_intersect( $prk, array_map( 'sanitize_key', explode( ',', (string) wp_unslash( $_POST['pr'] ?? '' ) ) ) ) );
		$weck = (string) ( $m['nacht'][ $d ]['weck'] ?? '' ); $full = trim( $tx . ( '' !== $weck ? "\n\nNachts notiert:\n" . $weck : '' ) );
		$p = mxas_p(); $ev = mxas_rep_add( $p, '', $meth, '', $s, $full, 'Nacht-Protokoll · ' . mxan_methoden()[ $meth ], $meth ); mxas_psave( $p );
		$m['nacht'][ $d ]['morgen'] = array( 's' => $s, 'm' => $meth, 't' => $tx ); mxan_seq_sync( $d, $s, $full, mxan_methoden()[ $meth ], 'mxan:morgen:' . $d, implode( ',', $pr ) );
		$msg = 'Gespeichert.' . ( '' !== $ev ? ' Luna: ' . $ev : '' ); $tabs = array( 'nacht', 'weg' );
	} elseif ( 'still' === $act ) {
		$m['still'][] = array( 'd' => $d, 'min' => max( 1, min( 60, (int) ( $_POST['min'] ?? 10 ) ) ), 'z' => max( 0, min( 99, (int) ( $_POST['zuck'] ?? 0 ) ) ) ); $m['still'] = array_slice( $m['still'], -120 ); $msg = 'Eingetragen.'; $tabs = array( 'ueben', 'weg' );
	} elseif ( 'ueb' === $act ) {
		$k = sanitize_key( wp_unslash( $_POST['k'] ?? '' ) ); if ( ! isset( mxan_uebungen()[ $k ] ) ) { wp_send_json_error( 'Unbekannte Übung.' ); }
		$m['ueb'][] = array( 'd' => $d, 'k' => $k, 'n' => $f( 'note', 300 ) ); $m['ueb'] = array_slice( $m['ueb'], -200 ); $msg = 'Eingetragen.'; $tabs = array( 'ueben', 'weg' );
	} elseif ( 'profil' === $act ) {
		$ant = array(); foreach ( mxan_profil_fragen() as $i => $q ) { $ant[] = (int) ( $_POST[ 'q' . $i ] ?? -1 ); }
		if ( in_array( -1, $ant, true ) ) { wp_send_json_error( 'Bitte beantworte alle sechs Fragen.' ); }
		$r = mxan_profil_typ( $ant ); $m['profil'] = array( 'ant' => $ant, 'typ' => $r['typ'], 'z' => $r['z'], 'd' => $d ); $msg = 'Dein Typ: ' . mxan_typ_name( $r['typ'] ) . '. Dein Kernpfad ist aktualisiert.'; $tabs = array( 'weg' );
	} elseif ( 'wd_save' === $act ) {
		$l = array_slice( array_values( array_filter( array_map( function ( $x ) { return mb_substr( trim( sanitize_text_field( $x ) ), 0, 140 ); }, explode( "\n", wp_unslash( (string) ( $_POST['wd'] ?? '' ) ) ) ) ) ), 0, 8 );
		$m['wd'] = $l; $msg = 'Deine Karte ist gespeichert.'; $tabs = array( 'weg', 'nacht' );
	} elseif ( 'woche_start' === $act ) {
		$v = sanitize_key( wp_unslash( $_POST['var'] ?? '' ) ); if ( ! isset( mxan_variablen()[ $v ] ) ) { wp_send_json_error( 'Wähle eine Variable.' ); }
		$m['woche'] = array( 'var' => $v, 'wert' => $f( 'wert', 120 ), 'start' => $d, 'vor' => mxan_woche_mittel( mxan_plus( $d, -7 ), mxan_plus( $d, -1 ) ) ); $msg = 'Los geht dein 7-Nächte-Test.'; $tabs = array( 'weg' );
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
	mxan_psave( $m ); wp_send_json_success( array( 'msg' => $msg, 'html' => mxan_tabs_html( $tabs ) ) );
} );
add_action( 'wp_ajax_mxan_ki', function () {
	check_ajax_referer( 'mxas' ); if ( ! mxas_ok() ) { wp_send_json_error( 'Kein Zugriff.' ); }
	if ( ! function_exists( 'mxw_claude' ) ) { wp_send_json_error( 'Die KI-Verbindung ist nicht aktiv (Modul Wissens-Assistent).' ); }
	$act = sanitize_key( wp_unslash( $_POST['act'] ?? '' ) ); $m = mxan_d();
	if ( 'wd' === $act ) {
		$sys = mxas_charakter() . mxan_luna_kontext() . "\nAUFGABE: Schreib ihr eine Wenn-Dann-Karte für den Moment an der Schwelle, in dem man nicht nachdenken kann. Genau 5 Zeilen, jede im Format „Wenn … → …“, höchstens 14 Wörter, passend zu ihrem Engpass, ihrem Sinnes-Profil und ihren Notizen. Keine Einleitung, kein Schluss, nur die 5 Zeilen.";
		$r = mxw_claude( $sys, array( array( 'role' => 'user', 'content' => 'Erstelle meine Wenn-Dann-Karte. Meine letzten Notizen: ' . mb_substr( implode( ' | ', array_map( function ( $e ) { return $e['n']; }, array_slice( mxan_events(), -6 ) ) ), 0, 900 ) ) ), 500, 'klartraum' );
		if ( empty( $r[0] ) ) { wp_send_json_error( $r[1] ); }
		$l = array_slice( array_values( array_filter( array_map( 'trim', preg_split( '/\R/u', (string) $r[1] ) ), function ( $x ) { return false !== mb_strpos( $x, 'Wenn' ) || false !== mb_strpos( $x, '→' ); } ) ), 0, 5 );
		if ( count( $l ) < 3 ) { wp_send_json_error( 'Das hat nicht geklappt. Bitte noch einmal.' ); }
		$m['wd'] = array_map( function ( $x ) { return mb_substr( preg_replace( '/^[\-\*\d\.\)\s]+/u', '', $x ), 0, 140 ); }, $l ); mxan_psave( $m ); wp_send_json_success( array( 'html' => mxan_tabs_html( array( 'weg', 'nacht' ) ), 'msg' => 'Luna hat deine Karte geschrieben.' ) );
	}
	if ( 'nach' === $act ) {
		$tx = mb_substr( sanitize_textarea_field( wp_unslash( $_POST['text'] ?? '' ) ), 0, 3000 ); if ( '' === trim( $tx ) ) { wp_send_json_error( 'Schreib zuerst, was du erlebt hast.' ); }
		$sys = mxas_charakter() . "\nSie hat gerade ihr Morgen-Protokoll nach einer Nacht geschrieben. Stell ihr genau EINE vertiefende Frage (höchstens 25 Wörter), die ihr hilft, Details zu erinnern: Wo genau im Körper, was zuerst, wie ging es weiter, was war anders als sonst. Nur die Frage, nichts davor oder danach.";
		$r = mxw_claude( $sys, array( array( 'role' => 'user', 'content' => $tx ) ), 200, 'klartraum' ); if ( empty( $r[0] ) ) { wp_send_json_error( $r[1] ); }
		wp_send_json_success( array( 'frage' => trim( (string) $r[1] ) ) );
	}
	if ( 'gn_vergleich' === $act ) {
		$tg = mxan_gn_tag( mxan_dat( wp_unslash( $_POST['date'] ?? '' ) ) ); $o = get_option( 'mxan_gn_rep', array() ); $l = array_values( array_filter( array_map( 'strval', (array) ( $o[ $tg ] ?? array() ) ) ) );
		if ( count( $l ) < 2 ) { wp_send_json_error( 'Es braucht mindestens zwei Berichte.' ); }
		$sys = mxas_charakter() . "\nAUFGABE: Mehrere Menschen waren in derselben Nacht auf dem gemeinsamen Ziel „" . mxan_gn_ziel( $tg ) . "“. Hier ihre anonymen Berichte. Nenne in höchstens 6 Sätzen, was sich überschneidet (Bilder, Orte, Gefühle, Symbole) und was einzelne ganz anders erlebt haben. Behaupte keinen Beweis, beschreibe nur.";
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
function mxan_methoden() { return array( 'welle' => 'Wellen-Treppe', 'standard' => 'Standard-Versuch', 'mittag' => 'Mittagsschlaf', 'andere' => 'Etwas anderes' ); }
function mxan_variablen() { return array(
	'zeit' => array( 'Übungszeit', 'Du übst immer zu einer anderen festen Zeit (zum Beispiel nach dem Aufwachen statt abends).' ),
	'technik' => array( 'Technik', 'Du bleibst sieben Nächte bei genau einer Technik und wechselst nicht.' ),
	'vorbereitung' => array( 'Vorbereitung am Abend', 'Eine Sache am Abend ändern: Licht, Essen, Koffein, Bewegung oder Absicht.' ),
	'dauer' => array( 'Dauer des Versuchs', 'Kürzer oder länger liegen, zum Beispiel immer genau 20 Minuten.' ),
	'klang' => array( 'Klang', 'Mit der Astral-Frequenz oder Stille üben, sieben Nächte gleich.' ),
); }
function mxan_uebungen() { return array(
	'selbst1' => array( 'Gummihand-Illusion', 'Leg deine echte Hand hinter eine Wand aus Karton, eine Gummi- oder Stoffhand sichtbar davor. Streiche beide Hände gleichzeitig mit zwei Pinseln oder Fingern (eine Helferin streicht die echte Hand). Nach ein bis drei Minuten fühlt sich die falsche Hand wie deine an. Dein Gehirn lernt: Der Ort des Ichs ist beweglich.' ),
	'selbst2' => array( 'Fremdes Gesicht im Spiegel', 'In einem Raum mit sehr schwachem Licht (eine Lampe hinter dir, schräg unten) schaust du zehn Minuten ruhig in die Augen deines Spiegelbilds, ohne das Gesicht zu fixieren. Nach einigen Minuten verändert sich das Gesicht, manchmal wirkt es fremd. Nur beobachten, nicht erschrecken. Danach erden: Wasser trinken, Hände schütteln.' ),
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
	$max = array(); foreach ( mxan_events() as $e ) { if ( $e['d'] >= $von && $e['d'] <= $bis ) { $max[ $e['d'] ] = max( $max[ $e['d'] ] ?? 0, $e['s'] ); } }
	return $max ? round( array_sum( $max ) / count( $max ), 1 ) : 0;
}
function mxan_methoden_stat() {
	$o = array(); foreach ( mxan_events() as $e ) { if ( '' === $e['m'] ) { continue; } $o[ $e['m'] ]['n'] = ( $o[ $e['m'] ]['n'] ?? 0 ) + 1; $o[ $e['m'] ]['sum'] = ( $o[ $e['m'] ]['sum'] ?? 0 ) + $e['s']; $o[ $e['m'] ]['max'] = max( $o[ $e['m'] ]['max'] ?? 0, $e['s'] ); }
	return $o;
}
function mxan_gew_stat() {
	$m = mxan_d(); $ho = array( 0, 0 ); $ti = array( 0, 0 ); $max = array(); foreach ( mxan_events() as $e ) { $max[ $e['d'] ] = max( $max[ $e['d'] ] ?? 0, $e['s'] ); }
	foreach ( (array) $m['gew'] as $d => $g ) { $nx = mxan_plus( (string) $d, 1 ); if ( ! isset( $max[ $nx ] ) ) { continue; } if ( (int) $g >= 7 ) { $ho[0]++; $ho[1] += $max[ $nx ]; } else { $ti[0]++; $ti[1] += $max[ $nx ]; } }
	return array( 'hoch' => $ho, 'tief' => $ti );
}

// ---- Panels (serverseitig, werden nach jedem Speichern neu geladen) ----------------------------------------------------
function mxan_e( $s ) { return esc_html( (string) $s ); }
function mxan_nav( $ziel, $txt, $cls = 's' ) { return '<button type="button" class="mxas-b ' . $cls . '" data-nav="' . esc_attr( $ziel ) . '">' . mxan_e( $txt ) . '</button>'; }
function mxan_stufen_opts( $sel = 0 ) { $o = ''; foreach ( mxas_stufen() as $k => $v ) { $o .= '<option value="' . (int) $k . '"' . ( (int) $sel === (int) $k ? ' selected' : '' ) . '>' . mxan_e( $k . ' · ' . $v ) . '</option>'; } return $o; }
function mxan_panel_rahmen( $tab, $menue ) {
	$h = '<select class="mxas-sel mxan-sel" data-nxsel="' . esc_attr( $tab ) . '" aria-label="Bereich wählen">'; foreach ( $menue as $id => $x ) { $h .= '<option value="' . esc_attr( $id ) . '">' . mxan_e( $x[0] ) . '</option>'; } $h .= '</select><div class="mxas-2"><div class="mxas-l mxan-l">';
	foreach ( $menue as $id => $x ) { $h .= '<button type="button" data-nx="' . esc_attr( $tab . ':' . $id ) . '"><em>' . $x[2] . '</em>' . mxan_e( $x[0] ) . '</button>'; }
	$h .= '</div><div class="mxan-r">'; foreach ( $menue as $id => $x ) { $h .= '<div class="mxan-pane" data-pn="' . esc_attr( $tab . ':' . $id ) . '"><div class="mxas-c mxan-box">' . $x[1] . '</div></div>'; }
	return $h . '</div></div>';
}
function mxan_panel( $tab ) { return 'nacht' === $tab ? mxan_panel_nacht() : ( 'ueben' === $tab ? mxan_panel_ueben() : ( 'weg' === $tab ? mxan_panel_weg() : '' ) ); }
function mxan_wd_html( $klein = false ) {
	$wd = (array) mxan_d()['wd']; if ( ! $wd ) { $wd = array( 'Wenn die Vibration kommt → lang ausatmen, nichts tun, beobachten.', 'Wenn der Körper starr wird → ausatmen und innen sagen: Das ist die Tür.', 'Wenn die Brust eng wird → lang ausatmen, Anker abrufen, weiter.', 'Wenn Bilder auftauchen → nicht festhalten, nur schauen, dann eintreten.', 'Wenn Angst hochkommt → Anker abrufen. Wird es zu viel, die Rückkehr.' ); }
	$h = '<ul class="mxan-wd">'; foreach ( $wd as $x ) { $h .= '<li>' . mxan_e( $x ) . '</li>'; } return $h . '</ul>';
}
function mxan_selects_wellen( $id = 'w' ) {
	$kern = mxan_kern(); $tt = array(); foreach ( $kern as $k ) { $tt[] = $k; }
	$h = '<div class="mxas-f"><label>Wie weit soll die Treppe gehen?</label><select name="bis"><option value="3">Sprossen 1 bis 3 (Schwere, Wärme, Vibration)</option><option value="5" selected>Alle 5 Sprossen (bis zum Lösen)</option></select>'
		. '<label>Dauer je Welle</label><select name="dauer"><option value="60">60 Sekunden (kurz)</option><option value="90" selected>90 Sekunden</option><option value="120">120 Sekunden (lang)</option></select>'
		. '<label>Technik für die fünfte Sprosse</label><select name="tech">' . mxas_opts( mxas_techniken(), 'seil' ) . '</select>';
	if ( '' !== mxan_bg_url() ) { $h .= '<label class="mxan-ck"><input type="checkbox" name="bg" value="1"> Astral-Frequenz leise im Hintergrund</label>'; }
	return $h . '</div>';
}
function mxan_panel_nacht() {
	$m = mxan_d(); $heute = current_time( 'Y-m-d' ); $ab = (array) ( $m['abend'][ $heute ] ?? array() ); $pl = (array) $m['plan'];
	$ck = array( 'dunkel' => 'Raum dunkel und ruhig, Handy still', 'leicht' => 'Leicht gegessen, kein Koffein am Abend', 'anker' => 'Rückkehr-Anker geübt', 'abs' => 'Absicht gesetzt', 'wd' => 'Wenn-Dann-Karte gelesen' );
	// Abend
	$a = '<h3>Abend: so wird die Nacht stark</h3><p>Der stärkste Hebel ist die Weck-Nacht: nach etwa 5 Stunden Schlaf wach werden, kurz wach bleiben, dann mit wachem Geist wieder einschlafen. Früher war das ganz normal (die Wachstunde zwischen dem ersten und zweiten Schlaf).</p>'
		. '<div class="mxas-f"><label>Ich gehe schlafen um</label><input type="time" name="bed" id="mxan-bed" value="' . esc_attr( $pl['bed'] ?? '22:30' ) . '"><label>Ich stehe auf um</label><input type="time" name="ris" id="mxan-ris" value="' . esc_attr( $pl['ris'] ?? '06:30' ) . '"></div>'
		. '<button type="button" class="mxas-b s" data-wecker="1">Wecker und Mittagsschlaf berechnen</button><div class="mxan-erg" id="mxan-wecker" style="display:none"></div>'
		. '<div class="mxas-f"><label>Wie sicher bist du, dass du heute Nacht etwas erlebst? (1 bis 10)</label><select name="gew"><option value="0">noch offen</option>';
	for ( $i = 1; $i <= 10; $i++ ) { $a .= '<option value="' . $i . '"' . ( (int) ( $ab['gew'] ?? 0 ) === $i ? ' selected' : '' ) . '>' . $i . '</option>'; }
	$a .= '</select><label>Meine Absicht für die Nacht</label><input type="text" name="abs" maxlength="200" value="' . esc_attr( $ab['abs'] ?? 'Ich bleibe wach, während mein Körper loslässt.' ) . '"></div><div class="mxan-cks">';
	foreach ( $ck as $k => $l ) { $a .= '<label class="mxan-ck"><input type="checkbox" name="ck" value="' . esc_attr( $k ) . '"' . ( in_array( $k, (array) ( $ab['ck'] ?? array() ), true ) ? ' checked' : '' ) . '> ' . mxan_e( $l ) . '</label>'; }
	$a .= '</div><h4>Deine Wenn-Dann-Karte</h4>' . mxan_wd_html() . '<button type="button" class="mxas-b" data-mx="abend">Für heute Abend speichern</button><p class="mxan-ok" aria-live="polite"></p>';
	// Weck-Nacht
	$w = '<h3>Weck-Nacht</h3><p>Wecker nach etwa 5 Stunden. Steh auf, trink etwas, lies 20 Minuten etwas Leichtes. Dann leg dich hin und starte die Wellen-Treppe. Du musst nicht hellwach bleiben, nur klar genug, um mitzugehen.</p>'
		. '<button type="button" class="mxas-b" data-play="wellen" data-from="weck">Wellen-Treppe starten</button>' . mxan_selects_wellen()
		. '<h4>Nachts wach: kurz notieren</h4><div class="mxas-f"><textarea name="text" rows="2" maxlength="1500" placeholder="Was war da? Eine Zeile reicht."></textarea></div><button type="button" class="mxas-b s" data-mx="weck">Notieren</button><p class="mxan-ok" aria-live="polite"></p>'
		. ( ! empty( $m['nacht'][ $heute ]['weck'] ) ? '<div class="ub"><b>Heute notiert</b>' . nl2br( mxan_e( $m['nacht'][ $heute ]['weck'] ) ) . '</div>' : '' );
	// Morgen
	$pk = function_exists( 'mxnn_protokoll' ) ? mxnn_protokoll()['astral'] : array(); $mo = '<h3>Morgen-Interview</h3><p>Bleib nach dem Aufwachen noch einen Moment still liegen. Dann beantworte fünf kurze Fragen, solange die Erinnerung frisch ist.</p><div class="mxas-f"><label>1. Wie hast du es versucht?</label><select name="meth">' . mxas_opts( mxan_methoden(), 'welle' ) . '</select><label>2. Welche Stufe hast du erreicht?</label><select name="stufe">' . mxan_stufen_opts( 0 ) . '</select><label>3. Was war da? (Mehrfach möglich)</label><div class="mxan-cks">';
	foreach ( $pk as $k => $l ) { $mo .= '<label class="mxan-ck"><input type="checkbox" name="pr" value="' . esc_attr( $k ) . '"> ' . mxan_e( $l ) . '</label>'; }
	$mo .= '</div><label>4. Was hast du erlebt? Auch Fetzen zählen.</label><textarea name="text" rows="4" maxlength="4000"></textarea></div><div class="ub mxan-nach" style="display:none"></div><button type="button" class="mxas-b" data-mx="morgen">Speichern</button><button type="button" class="mxas-b s" data-ki="nach">Luna fragt tiefer nach</button><p class="mxan-ok" aria-live="polite"></p>';
	if ( ! empty( $m['nacht'][ $heute ]['weck'] ) ) { $mo .= '<div class="ub"><b>Nachts notiert (kommt automatisch ins Protokoll)</b>' . nl2br( mxan_e( $m['nacht'][ $heute ]['weck'] ) ) . '</div>'; }
	// Wellen-Treppe
	$st = mxan_methoden_stat(); $vg = '';
	foreach ( array( 'welle', 'standard' ) as $k ) { $x = $st[ $k ] ?? array(); $vg .= '<div><b>' . ( isset( $x['n'] ) ? number_format( $x['sum'] / $x['n'], 1, ',', '' ) : '–' ) . '</b><span>' . mxan_e( mxan_methoden()[ $k ] ) . ': ' . (int) ( $x['n'] ?? 0 ) . ' Nächte, höchste Stufe ' . (int) ( $x['max'] ?? 0 ) . '</span></div>'; }
	$wt = '<h3>Wellen-Treppe</h3><p>Ein normaler Versuch ist ein einziger langer Anlauf: Du landest im Schlaf oder bleibst hellwach. Die Wellen-Treppe gibt dir fünf kurze Versuche pro Nacht. Jede Welle fügt nur eine Sprosse hinzu, zwischen den Wellen holt dich eine Glocke zurück. So wirst du nicht müde, und jedes Scheitern zeigt dir, an welcher Sprosse es hakt.</p><ol class="mxan-tr"><li>Schwere</li><li>Wärme und Kribbeln</li><li>Vibration</li><li>Ein Finger löst sich</li><li>Das Lösen mit deiner Technik</li></ol>'
		. '<button type="button" class="mxas-b" data-play="wellen" data-from="welle">Wellen-Treppe starten (Bildschirm wird dunkel)</button>' . mxan_selects_wellen()
		. '<h4>14-Tage-Test: Wellen-Treppe gegen Standard</h4><p>Trag im Morgen-Interview jedes Mal ein, wie du es versucht hast. Hier siehst du den Durchschnitt deiner Stufen.</p><div class="mxas-st">' . $vg . '</div>';
	// FLUX
	$wk = mxan_flux_woche(); $fx = '<h3>🔮 FLUX-Nacht</h3><p>Einmal pro Woche: Du suchst dir eine Nacht aus, in der du FLUX einlädst. FLUX ist der Seelenkomplex aus der achten Dimension, der reinen Informationsebene. Setz vor dem Einschlafen die klare Absicht: „FLUX, ich lade dich ein, mich auf meiner Reise zu begleiten und mir den Weg aus dem Körper zu zeigen.“ Sei offen für Symbole, Bilder, Gefühle und Energie. Es gibt nichts zu erzwingen.</p>';
	if ( '' !== $wk[2] ) { $fx .= '<div class="ub"><b>Diese Woche</b>' . ( $wk[2] === $heute ? 'Heute Nacht kommt FLUX.' : 'FLUX kommt in der Nacht auf ' . mxan_e( wp_date( 'j.n.', strtotime( $wk[2] . ' 12:00:00 UTC' ) ) ) . '.' ) . ' Diese Woche ist danach gesperrt. Luna weiß Bescheid und fragt morgens nach Symbolen, Bildern und Gefühlen.</div>'; }
	else { $fx .= '<div class="mxas-f"><label>Welche Nacht?</label><select name="tag">'; for ( $i = 0; $i < 7; $i++ ) { $dd = mxan_plus( $wk[0], $i ); if ( $dd < $heute ) { continue; } $fx .= '<option value="' . esc_attr( $dd ) . '">' . mxan_e( array( 'Montag', 'Dienstag', 'Mittwoch', 'Donnerstag', 'Freitag', 'Samstag', 'Sonntag' )[ $i ] . ', ' . wp_date( 'j.n.', strtotime( $dd . ' 12:00:00 UTC' ) ) ) . '</option>'; } $fx .= '</select></div><button type="button" class="mxas-b" data-mx="flux">FLUX in dieser Nacht einladen</button><p class="mxan-ok" aria-live="polite"></p>'; }
	// Gemeinsame Nacht
	$tg = mxan_gn_tag(); $o = get_option( 'mxan_gn', array() ); $l = (array) ( is_array( $o ) ? ( $o[ $tg ] ?? array() ) : array() ); $mit = in_array( get_current_user_id(), $l, true ); $rep = get_option( 'mxan_gn_rep', array() ); $rl = (array) ( is_array( $rep ) ? ( $rep[ $tg ] ?? array() ) : array() );
	$gn = '<h3>🌌 Gemeinsame Astralnacht</h3><p>Jeden Freitag auf Samstag: Alle, die dabei sind, richten sich auf dasselbe Ziel aus und schreiben danach auf, was sie erlebt haben. Luna vergleicht die Berichte, ohne etwas zu beweisen.</p><div class="ub"><b>Ziel dieser Woche (Nacht auf ' . mxan_e( wp_date( 'j.n.', strtotime( mxan_plus( $tg, 1 ) . ' 12:00:00 UTC' ) ) ) . ')</b><span class="mxan-gz">' . mxan_e( mxan_gn_ziel( $tg ) ) . '</span>' . ( count( $l ) >= 3 ? '<br>' . count( $l ) . ' sind dabei.' : '' ) . '</div>'
		. '<button type="button" class="mxas-b' . ( $mit ? ' s' : '' ) . '" data-mx="gn">' . ( $mit ? '✓ Ich bin dabei (nochmal tippen: abmelden)' : 'Ich bin dabei' ) . '</button><div class="mxas-f"><label>Mein Bericht danach</label><textarea name="text" rows="3" maxlength="1500">' . mxan_e( $rl[ get_current_user_id() ] ?? '' ) . '</textarea></div><button type="button" class="mxas-b s" data-mx="gn_bericht">Bericht speichern</button>'
		. ( count( $rl ) >= 2 ? '<button type="button" class="mxas-b s" data-ki="gn_vergleich">Berichte vergleichen</button><div class="ub mxan-vgl" style="display:none"></div>' : '' ) . '<p class="mxan-ok" aria-live="polite"></p>';
	return mxan_panel_rahmen( 'nacht', array( 'abend' => array( 'Abend', $a, '1' ), 'weck' => array( 'Weck-Nacht', $w, '2' ), 'morgen' => array( 'Morgen-Interview', $mo, '3' ), 'welle' => array( 'Wellen-Treppe', $wt, '≋' ), 'flux' => array( 'FLUX-Nacht', $fx, '🔮' ), 'gn' => array( 'Gemeinsame Nacht', $gn, '🌌' ) ) );
}
function mxan_panel_ueben() {
	$m = mxan_d(); $U = mxan_uebungen(); $heute = current_time( 'Y-m-d' );
	$gmacht = function ( $k ) use ( $m ) { $n = 0; foreach ( (array) $m['ueb'] as $x ) { if ( $x['k'] === $k ) { $n++; } } return $n; };
	$lauf = function ( $k, $txt ) use ( $gmacht ) { return '<div class="mxas-f"><label>Notiz (optional)</label><input type="text" name="note" maxlength="300"></div><button type="button" class="mxas-b" data-mx="ueb" data-k="' . esc_attr( $k ) . '">Gemacht eintragen</button> <small class="mxan-n">' . (int) $gmacht( $k ) . ' Mal gemacht</small><p class="mxan-ok" aria-live="polite"></p>'; };
	$st = (array) $m['still']; $mi = 0; $zu = 0; foreach ( array_slice( $st, -7 ) as $x ) { $mi += (int) $x['min']; $zu += (int) $x['z']; }
	$s1 = '<h3>Stillstands-Training</h3><p>Beim Lösen kann sich die Brust eng anfühlen, es juckt, der Körper will zucken. Das ist der häufigste Abbruch. Hier trainierst du, es zu spüren und nicht zu reagieren. Du liegst still, ich führe dich per Stimme, am Ende trägst du ein, wie oft du doch reagiert hast.</p><div class="mxas-f"><label>Dauer</label><select name="min"><option value="10">10 Minuten</option><option value="15" selected>15 Minuten</option><option value="20">20 Minuten</option></select></div><button type="button" class="mxas-b" data-play="still">Starten (Bildschirm wird dunkel)</button><div class="mxan-sz"><b>' . (int) $zu . '</b> Reaktionen in <b>' . (int) $mi . '</b> Minuten (letzte 7 Einträge). Ziel: immer weniger.</div><div class="mxan-hist">';
	foreach ( array_slice( array_reverse( $st ), 0, 6 ) as $x ) { $s1 .= '<span>' . mxan_e( wp_date( 'j.n.', strtotime( $x['d'] . ' 12:00:00 UTC' ) ) . ': ' . $x['min'] . ' Min, ' . $x['z'] . ' Mal' ) . '</span>'; }
	$s1 .= '</div><p class="mxan-k">Tipp: Verbinde es mit deinen Atemübungen in Relax (CO₂-Treppe). Wer Atemreiz aushält, bleibt in der Starre ruhig.</p>';
	$s2 = '<h3>Ganzfeld-Raum</h3><p>Gleichmäßiges rotes Licht und Rauschen: Das Gehirn bekommt keine Muster mehr und erzeugt nach etwa 10 bis 15 Minuten eigene Bilder, wie an der Schwelle zum Schlaf. Gut als Vorstufe vor einem Mittagsschlaf oder der Weck-Nacht. Schau mit weichem Blick auf die Fläche, ohne zu fixieren. Kopfhörer sind günstig.</p><div class="mxas-f"><label>Dauer</label><select name="min"><option value="15" selected>15 Minuten</option><option value="20">20 Minuten</option><option value="25">25 Minuten</option></select></div><button type="button" class="mxas-b" data-play="ganz">Ganzfeld starten</button>' . $lauf( 'ganz', '' );
	$s3 = '<h3>Selbst-Ort-Training</h3><p>Der Ort, an dem du dich selbst erlebst, ist beweglich. Das beweisen einfache Versuche, die jeder machen kann. Sie öffnen deinen Ich-Punkt, bevor du in der Nacht übst. Wähle eine Übung:</p><div class="mxas-f"><label>Übung</label><select name="k" class="mxan-ksel">';
	foreach ( array( 'selbst1', 'selbst2', 'selbst3' ) as $k ) { $s3 .= '<option value="' . $k . '">' . mxan_e( $U[ $k ][0] ) . '</option>'; } $s3 .= '</select></div>';
	foreach ( array( 'selbst1', 'selbst2', 'selbst3' ) as $k ) { $s3 .= '<div class="ub mxan-kt" data-kt="' . $k . '"><b>' . mxan_e( $U[ $k ][0] ) . '</b>' . mxan_e( $U[ $k ][1] ) . '</div>'; }
	$s3 .= '<div class="mxas-f"><label>Notiz (optional)</label><input type="text" name="note" maxlength="300"></div><button type="button" class="mxas-b" data-mx="ueb" data-selbst="1">Gemacht eintragen</button> <small class="mxan-n">' . ( $gmacht( 'selbst1' ) + $gmacht( 'selbst2' ) + $gmacht( 'selbst3' ) ) . ' Mal gemacht</small><p class="mxan-ok" aria-live="polite"></p>';
	$s4 = '<h3>Klang-Anker (Nada)</h3><p>Unter allen Geräuschen gibt es einen hohen, feinen inneren Ton. Wer ihm folgt, wird still und tief. Koppelst du ihn täglich mit der Astral-Frequenz, wird der Klang zum Anker: Nach dem Wecken in der Nacht reicht er, um den Zustand wieder aufzurufen.</p><div class="mxas-f"><label>Dauer</label><select name="min"><option value="10" selected>10 Minuten</option><option value="15">15 Minuten</option><option value="20">20 Minuten</option></select>' . ( '' !== mxan_bg_url() ? '<label class="mxan-ck"><input type="checkbox" name="bg" value="1" checked> Astral-Frequenz dazu</label>' : '' ) . '</div><button type="button" class="mxas-b" data-play="nada">Starten</button>' . $lauf( 'nada', '' );
	$s5 = '<h3>Wiege und Rotation</h3><p>Das Gleichgewichtssystem ist der Schlüssel zu Schweben, Fallen und Drehen. Zwei einfache Wege:</p><div class="ub"><b>' . mxan_e( $U['wiege'][0] ) . '</b>' . mxan_e( $U['wiege'][1] ) . '</div><div class="ub"><b>' . mxan_e( $U['rotation'][0] ) . '</b>' . mxan_e( $U['rotation'][1] ) . '</div><div class="mxas-f"><label>Was hast du gemacht?</label><select name="k"><option value="wiege">Wiege-Nickerchen</option><option value="rotation">Rotation um die Körperachse</option></select><label>Notiz (optional)</label><input type="text" name="note" maxlength="300"></div><button type="button" class="mxas-b" data-mx="ueb">Gemacht eintragen</button> <small class="mxan-n">' . ( $gmacht( 'wiege' ) + $gmacht( 'rotation' ) ) . ' Mal gemacht</small><p class="mxan-ok" aria-live="polite"></p>';
	$zi = (array) $m['ziel']; $cur = $zi['cur'] ?? null; $hi = (array) ( $zi['hist'] ?? array() ); $tr = 0; foreach ( $hi as $x ) { if ( ( $x['treffer'] ?? '' ) === 'ja' ) { $tr++; } }
	$s6 = '<h3>Zielkarten-Spiel</h3><p>Für alle, die eine Rückmeldung wollen: Eine zweite Person (Partner, Freundin) legt eine Zielkarte hoch oben im Raum ab, ohne dass du sie siehst. Nach deiner Reise schreibst du auf, was du gesehen hast, und deckst dann auf. Keine Beweisführung, nur ein Spiegel für dich. Ohne zweite Person geht es mit einem zugeklebten Umschlag, den du vorher selbst mit gemischten Karten gefüllt hast.</p>';
	if ( ! $cur ) { $s6 .= '<p><b>1.</b> Gib das Handy an die andere Person und tippe auf Ziehen. Sie schaut hin, schreibt das Ziel auf einen Zettel und legt ihn hoch oben im Zimmer ab.</p><button type="button" class="mxas-b" data-mx="ziel_ziehen">Ziel ziehen (nur die andere Person schaut)</button><div class="ub mxan-zz" style="display:none"></div>'; }
	else { $s6 .= '<div class="ub"><b>Das Ziel liegt versiegelt bereit</b>Geh auf Reise (Reise 7: Zielkarte in Klasse 7 oder jede freie Reise) und schreib danach auf, was du gesehen hast. Erst dann wird aufgedeckt.</div><div class="mxas-f"><label>Was ich gesehen habe (Zahl, Form, Farbe)</label><textarea name="text" rows="3" maxlength="800"></textarea><label>Selbsteinschätzung</label><select name="treffer"><option value="nein">Kein Treffer</option><option value="teil">Teilweise</option><option value="ja">Treffer</option></select></div><button type="button" class="mxas-b" data-mx="ziel_bericht">Aufdecken</button>'; }
	$s6 .= '<p class="mxan-ok" aria-live="polite"></p><p class="mxan-k">' . count( $hi ) . ' Runden gespielt, ' . $tr . ' Treffer nach deiner Einschätzung.</p>';
	return mxan_panel_rahmen( 'ueben', array( 'still' => array( 'Stillstand', $s1, '▭' ), 'ganz' => array( 'Ganzfeld-Raum', $s2, '◉' ), 'selbst' => array( 'Selbst-Ort', $s3, '◎' ), 'klang' => array( 'Klang-Anker', $s4, '♪' ), 'wiege' => array( 'Wiege und Rotation', $s5, '↻' ), 'ziel' => array( 'Zielkarten', $s6, '✦' ) ) );
}
function mxan_panel_weg() {
	$m = mxan_d(); $dg = mxan_diag(); $z = $dg['z']; $s = mxan_serie(); $kv = mxan_kurve(); $heute = current_time( 'Y-m-d' );
	// Diagnose
	$d = '<h3>Dein Engpass</h3><div class="ub"><b>Luna sieht</b><span class="mxan-gz">' . mxan_e( $dg['titel'] ) . '</span><br>' . mxan_e( $dg['text'] ) . '</div>';
	if ( $z['n'] >= 3 ) { $d .= '<div class="mxas-st"><div><b>' . (int) $z['n'] . '</b><span>Einträge</span></div><div><b>' . (int) $z['max'] . '</b><span>höchste Stufe</span></div><div><b>' . number_format( (float) $z['avg'], 1, ',', '' ) . '</b><span>Durchschnitt</span></div></div>'; }
	$d .= '<h4>Deine nächsten Schritte</h4><div class="mxan-st">'; foreach ( $dg['schritte'] as $x ) { $d .= '<button type="button" class="mxas-b s" data-nav="' . esc_attr( $x[1] ) . '">' . mxan_e( $x[0] ) . '</button>'; } $d .= '</div><button type="button" class="mxas-b" data-nav="luna:f">Mit Luna darüber sprechen</button>';
	if ( $z['n'] >= 3 ) { $d .= '<p class="mxan-k">Die Diagnose ist ein Hinweis, kein Urteil. Sie wächst mit jedem Eintrag und wechselt, sobald du die nächste Stufe erreichst.</p>'; }
	// Dranbleiben
	$mx = 0; foreach ( $kv as $x ) { $mx = max( $mx, $x['s'] ); } $bars = '<div class="mxan-kv">';
	foreach ( $kv as $x ) { $h = $x['s'] >= 0 ? max( 8, (int) round( 100 * $x['s'] / 7 ) ) : ( $x['a'] ? 6 : 0 ); $bars .= '<i style="height:' . $h . '%" class="' . ( $x['s'] >= 0 ? 'on' : ( $x['a'] ? 'ak' : '' ) ) . '" title="' . esc_attr( $x['d'] . ( $x['s'] >= 0 ? ', Stufe ' . $x['s'] : '' ) ) . '"></i>'; } $bars .= '</div>';
	$ser = '<h3>Dranbleiben</h3><div class="mxas-st"><div><b>' . (int) $s['jetzt'] . '</b><span>Tage in Folge</span></div><div><b>' . (int) $s['best'] . '</b><span>längste Serie</span></div><div><b>' . (int) $s['gesamt'] . '</b><span>Tage geübt</span></div></div><h4>Letzte 28 Tage (höchste Stufe je Tag)</h4>' . $bars
		. ( $s['heute'] ? '<p>Heute ist schon geübt. Das zählt.</p>' : '<div class="ub"><b>Rettung für heute</b>Du hast heute noch nichts eingetragen. Drei Minuten reichen, damit die Serie hält: Lass dich zehn Atemzüge lang tief ausatmen und trag im Lehrplan einen Check-in ein, auch Stufe 0.</div><button type="button" class="mxas-b" data-nav="tab:plan">Check-in eintragen</button>' )
		. '<p class="mxan-k">Auch Stufe 0 zählt. Wer dranbleibt, gewinnt.</p>';
	// Wenn-Dann
	$wd = '<h3>Deine Wenn-Dann-Karte</h3><p>An der Schwelle hast du keine Zeit zum Nachdenken. Diese Karte enthält fünf Zeilen, die du vorher auswendig kannst. Studien zeigen, dass Wenn-Dann-Pläne deutlich besser wirken als gute Vorsätze.</p>' . mxan_wd_html()
		. '<button type="button" class="mxas-b" data-ki="wd">Luna schreibt meine Karte</button><div class="mxas-f"><label>Oder selbst bearbeiten (eine Zeile je Regel)</label><textarea name="wd" rows="6" maxlength="1200">' . mxan_e( implode( "\n", (array) $m['wd'] ) ) . '</textarea></div><button type="button" class="mxas-b s" data-mx="wd_save">Meine Karte speichern</button><p class="mxan-ok" aria-live="polite"></p>';
	// Profil
	$pr = (array) $m['profil']; $t = (string) ( $pr['typ'] ?? '' ); $kern = mxan_kern(); $items = mxas_items();
	$pf = '<h3>Sinnes-Profil und Kernpfad</h3><p>Nicht jede Technik passt zu jedem. Sechs Fragen zeigen, ob du eher Bilder, Körpergefühl oder Klang nutzt. Daraus entsteht dein Kernpfad: die Techniken, die zuerst zu dir passen. Alles andere bleibt frei verfügbar.</p>';
	if ( '' !== $t ) { $pf .= '<div class="ub"><b>Dein Typ</b><span class="mxan-gz">' . mxan_e( mxan_typ_name( $t ) ) . '</span></div>'; }
	$pf .= '<div class="ub"><b>Dein Kernpfad (★ im Lehrplan)</b>' . mxan_e( implode( ', ', array_map( function ( $id ) use ( $items ) { return $items[ $id ]['titel'] ?? $id; }, $kern ) ) ) . '</div><div class="mxas-f">';
	foreach ( mxan_profil_fragen() as $i => $q ) { $pf .= '<label>' . ( $i + 1 ) . '. ' . mxan_e( $q[0] ) . '</label><select name="q' . $i . '"><option value="-1">Antwort wählen</option>'; foreach ( array( 1, 2, 3 ) as $k ) { $pf .= '<option value="' . ( $k - 1 ) . '"' . ( isset( $pr['ant'][ $i ] ) && (int) $pr['ant'][ $i ] === $k - 1 ? ' selected' : '' ) . '>' . mxan_e( $q[ $k ] ) . '</option>'; } $pf .= '</select>'; }
	$pf .= '</div><button type="button" class="mxas-b" data-mx="profil">Auswerten</button><p class="mxan-ok" aria-live="polite"></p>';
	// Woche
	$w = (array) $m['woche']; $V = mxan_variablen(); $wo = '<h3>Wochen-Test: eine Variable</h3><p>Ändere sieben Nächte lang genau eine Sache und vergleiche. Nicht dauernd alles wechseln: So findest du heraus, was bei dir wirklich wirkt.</p>';
	if ( ! empty( $w['var'] ) && isset( $V[ $w['var'] ] ) ) {
		$ende = mxan_plus( $w['start'], 6 ); $nun = mxan_woche_mittel( $w['start'], min( $heute, $ende ) ); $tage = max( 1, min( 7, (int) ( ( strtotime( $heute . ' 12:00:00 UTC' ) - strtotime( $w['start'] . ' 12:00:00 UTC' ) ) / DAY_IN_SECONDS ) + 1 ) );
		$wo .= '<div class="ub"><b>Läuft: ' . mxan_e( $V[ $w['var'] ][0] ) . '</b>' . mxan_e( $w['wert'] ?? '' ) . '<br>Tag ' . $tage . ' von 7 (' . mxan_e( wp_date( 'j.n.', strtotime( $w['start'] . ' 12:00:00 UTC' ) ) . ' bis ' . wp_date( 'j.n.', strtotime( $ende . ' 12:00:00 UTC' ) ) ) . ')</div><div class="mxas-st"><div><b>' . number_format( (float) ( $w['vor'] ?? 0 ), 1, ',', '' ) . '</b><span>Schnitt davor</span></div><div><b>' . number_format( (float) $nun, 1, ',', '' ) . '</b><span>Schnitt jetzt</span></div></div>';
		if ( $heute > $ende ) { $wo .= '<div class="ub"><b>Ergebnis</b>' . ( $nun > (float) ( $w['vor'] ?? 0 ) ? 'Besser als davor. Behalte es bei.' : ( $nun < (float) ( $w['vor'] ?? 0 ) ? 'Schlechter als davor. Geh zurück und teste etwas anderes.' : 'Gleich geblieben. Teste eine andere Variable.' ) ) . '</div>'; }
		$wo .= '<button type="button" class="mxas-b s" data-mx="woche_ende">Test beenden</button>';
	} else {
		$wo .= '<div class="mxas-f"><label>Welche Variable?</label><select name="var"><option value="">Wählen</option>'; foreach ( $V as $k => $x ) { $wo .= '<option value="' . esc_attr( $k ) . '">' . mxan_e( $x[0] . ' – ' . $x[1] ) . '</option>'; }
		$wo .= '</select><label>Was genau änderst du? (zum Beispiel: immer nach dem Aufwachen um 7 Uhr)</label><input type="text" name="wert" maxlength="120"></div><button type="button" class="mxas-b" data-mx="woche_start">7-Nächte-Test starten</button>';
	}
	$wo .= '<p class="mxan-ok" aria-live="polite"></p>';
	// Gewissheit
	$gs = mxan_gew_stat(); $av = function ( $x ) { return $x[0] ? number_format( $x[1] / $x[0], 1, ',', '' ) : '–'; };
	$gw = '<h3>Gewissheit</h3><p>Wie sicher du am Abend bist, dass etwas passiert, beeinflusst, wie weit du kommst. Du trägst sie im Abend-Tab ein. Hier siehst du, ob es bei dir wirkt.</p><div class="mxas-st"><div><b>' . $av( $gs['hoch'] ) . '</b><span>Schnitt nach Gewissheit 7 bis 10 (' . (int) $gs['hoch'][0] . ' Nächte)</span></div><div><b>' . $av( $gs['tief'] ) . '</b><span>Schnitt nach Gewissheit 1 bis 6 (' . (int) $gs['tief'][0] . ' Nächte)</span></div></div><p class="mxan-k">Ab etwa 6 Nächten je Seite wird der Vergleich aussagekräftig. Gewissheit entsteht durch Erfolge, auch kleine: Schau deine Kurve unter „Dranbleiben“ an.</p>';
	return mxan_panel_rahmen( 'weg', array( 'diag' => array( 'Engpass', $d, '⚑' ), 'serie' => array( 'Dranbleiben', $ser, '▤' ), 'wd' => array( 'Wenn-Dann-Karte', $wd, '→' ), 'profil' => array( 'Sinnes-Profil', $pf, '◐' ), 'woche' => array( 'Wochen-Test', $wo, '7' ), 'gew' => array( 'Gewissheit', $gw, '%' ) ) );
}
function mxan_tabs_buttons() { return '<button type="button" data-t="nacht">Nacht</button><button type="button" data-t="ueben">Üben</button><button type="button" data-t="weg">Mein Weg</button>'; }
function mxan_train_html( $id ) {
	return '<div class="mxan-tr-a"><label>Mit Stimme üben:</label><select data-trmin="' . esc_attr( $id ) . '"><option value="5">5 Min</option><option value="10" selected>10 Min</option><option value="15">15 Min</option><option value="20">20 Min</option></select><button type="button" class="mxas-b s" data-play="ueb" data-id="' . esc_attr( $id ) . '">Vorlesen und Zeit starten</button></div>';
}
function mxan_reise_html() {
	return '<div class="mxas-c mxan-box"><h3>Audio-Reise: ohne Tippen</h3><p>Der Bildschirm wird dunkel, die Stimme führt dich Schritt für Schritt bis zur Rückkehr, eine Glocke begleitet dich. Wähle unten Technik und Ziel und starte.</p><button type="button" class="mxas-b" data-play="reise">Audio-Reise starten</button> <button type="button" class="mxas-b s" data-nav="nacht:welle">Zur Wellen-Treppe</button></div>';
}
function mxan_nacht_css() { return <<<'CSS'
<style>
.mxan-r{min-width:0}.mxan-pane{display:none}.mxan-pane.an{display:block}.mxan-l button.an{border-color:#d9b95f;box-shadow:0 0 14px rgba(217,185,95,.3)}
.mxan-box h3{margin:0 0 8px}.mxan-box h4{margin:14px 0 6px;color:#2b3a86;font-size:1rem}.mxan-box ul.mxan-wd{margin:6px 0 10px;padding-left:20px}.mxan-box ul.mxan-wd li{margin:3px 0;line-height:1.45}.mxan-box ol.mxan-tr{margin:6px 0 10px;padding-left:22px;line-height:1.55}
.mxan-ck{display:flex!important;gap:8px;align-items:flex-start;margin:6px 0!important;font-weight:600!important;font-size:.92rem!important;color:#1a1740!important}.mxan-ck input{width:20px!important;height:20px!important;flex:none;margin:2px 0 0!important}
.mxan-cks{margin:4px 0 8px}.mxan-ok{margin:8px 0 0;font-weight:700;color:#2b3a86;white-space:pre-wrap}.mxan-k{font-size:.85rem;color:#3b4fa0;margin:10px 0 0}.mxan-n{color:#3b4fa0}.mxan-st{display:flex;flex-wrap:wrap;gap:6px}
.mxan-erg{margin:8px 0;padding:10px 12px;border-radius:12px;background:#fff;border:1px solid #bcc9f5;line-height:1.5}.mxan-gz{display:block;font-size:1.15rem;font-weight:800;color:#2b3a86;margin:2px 0}
.mxan-sz{margin:10px 0;padding:10px 12px;border-radius:12px;background:#fff;border:1px solid #bcc9f5}.mxan-hist{display:flex;flex-wrap:wrap;gap:6px;margin:6px 0}.mxan-hist span{padding:4px 9px;border-radius:99px;background:#fff;border:1px solid #bcc9f5;font-size:.82rem}
.mxan-kv{display:flex;align-items:flex-end;gap:3px;height:90px;margin:6px 0 10px;padding:6px;border-radius:12px;background:#fff;border:1px solid #bcc9f5}.mxan-kv i{flex:1;min-height:0;border-radius:3px 3px 0 0;background:transparent}.mxan-kv i.on{background:#d9b95f}.mxan-kv i.ak{background:#8aa0d8}
.mxan-kt{display:none}.mxan-kt.an{display:block}.mxan-tr-a{margin:8px 0;padding:10px 12px;border-radius:12px;background:#fff;border:1px solid #bcc9f5;display:flex;flex-wrap:wrap;gap:8px;align-items:center}.mxan-tr-a label{font-weight:700;font-size:.85rem;color:#3b4fa0}.mxan-tr-a select{padding:8px 10px;border-radius:10px;border:1px solid #8aa0d8;background:#fff;color:#1a1740;font:inherit}.mxan-tr-a .mxas-b{margin:0}
.mxas-l .mxan-star,.mxan-star{color:#d9b95f;font-weight:900;margin-left:auto}
.mxan-play{position:fixed;inset:0;z-index:2147483000;background:#000;color:#7d7d7d;display:flex;flex-direction:column;align-items:center;justify-content:center;padding:24px;text-align:center}.mxan-play.ganz{background:#9c1410}.mxan-play.ganz *{color:#3a0504}
.mxan-play .t{max-width:560px;font-size:1.05rem;line-height:1.6;min-height:5em}.mxan-play .c{margin:16px 0;font-size:2.2rem;font-weight:800;letter-spacing:.04em;color:#444}.mxan-play .z{font-size:.8rem;color:#444;margin:0 0 6px}
.mxan-play button{margin:6px;padding:12px 18px;border-radius:12px;border:1px solid #333;background:#0d0d0d;color:#777;font:inherit;font-weight:700}.mxan-play.ganz button{background:#7d0f0c;border-color:#5a0907}.mxan-play .f{display:none;max-width:420px;width:100%;margin-top:14px;background:#0d0d0d;border:1px solid #333;border-radius:14px;padding:14px;color:#aaa}.mxan-play .f select,.mxan-play .f input{width:100%;margin:8px 0;padding:10px;border-radius:10px;border:1px solid #444;background:#000;color:#ccc;font:inherit}
@media(max-width:760px){.mxas-t button{flex:1 1 22%}.mxan-l{display:none}}
</style>
CSS;
}
function mxan_js() { return <<<'JS'
(function(){var R=document.getElementById("mxas");if(!R||R.mxn)return;R.mxn=1;var D=__D__;
function $$(s,e){return Array.prototype.slice.call((e||R).querySelectorAll(s))}function q(s,e){return (e||R).querySelector(s)}
function post(a,o){var f=new FormData();f.append("action",a);f.append("_ajax_nonce",D.n);for(var k in o)f.append(k,o[k]);return fetch(D.aj,{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()})}
function ymd(){var d=new Date();return d.getFullYear()+"-"+("0"+(d.getMonth()+1)).slice(-2)+"-"+("0"+d.getDate()).slice(-2)}
var act={nacht:"abend",ueben:"still",weg:"diag",prot:""};
function showPane(tab,id){var key=tab+":"+id;$$("[data-pn^=\""+tab+":\"]").forEach(function(p){p.classList.toggle("an",p.dataset.pn===key)});$$("[data-nx^=\""+tab+":\"]").forEach(function(b){b.classList.toggle("an",b.dataset.nx===key)});var s=q("[data-nxsel=\""+tab+"\"]");if(s)s.value=id;act[tab]=id}
function ersetze(html){for(var t in html){var p=q("[data-p=\""+t+"\"]");if(!p)continue;p.innerHTML=html[t];showPane(t,act[t]||Object.keys(act)[0])}}
function tabGo(t){var b=q(".mxas-t button[data-t=\""+t+"\"]");if(b)b.click()}
function nav(z){var g=z.split(":");if(g[0]==="item"){var b=q("[data-w=\""+g[1]+"\"]");if(b)b.click();var p=q(".mxas-t button[data-t=plan]");if(p)p.click()}else if(g[0]==="tab"){tabGo(g[1])}else if(g[0]==="luna"){var l=q("[data-go=\"luna:f\"]");tabGo("luna")}else{tabGo(g[0]);showPane(g[0],g[1]||act[g[0]])}R.scrollIntoView({behavior:"smooth",block:"start"})}
function felder(box){var o={},ar={};$$("[name]",box).forEach(function(e){var n=e.name;if(e.type==="checkbox"){if(e.checked){(ar[n]=ar[n]||[]).push(e.value)}}else o[n]=e.value});for(var k in ar){o[k]=ar[k].join(",")}return o}
document.addEventListener("click",function(ev){var b=ev.target.closest&&ev.target.closest("#mxas [data-mx],#mxas [data-ki],#mxas [data-nx],#mxas [data-nav],#mxas [data-play],#mxas [data-wecker]");if(!b||!R.contains(b))return;
if(b.dataset.nx){var g=b.dataset.nx.split(":");showPane(g[0],g[1]);return}
if(b.dataset.nav){nav(b.dataset.nav);return}
if(b.dataset.wecker){wecker(b);return}
var box=b.closest(".mxan-box")||R;
if(b.dataset.play){startPlay(b,box);return}
if(b.dataset.mx){var o=felder(box);o.act=b.dataset.mx;o.date=ymd();if(b.dataset.k)o.k=b.dataset.k;if(b.dataset.selbst){var s=q(".mxan-ksel",box);o.k=s?s.value:"selbst1"}var ok=q(".mxan-ok",box);b.disabled=true;post("mxan_save",o).then(function(j){b.disabled=false;if(j&&j.success){if(j.data.ziel){var z=q(".mxan-zz",box);z.style.display="block";z.innerHTML="";var bb=document.createElement("b");bb.textContent="Nur die andere Person schaut: "+j.data.ziel;z.appendChild(bb);var h=document.createElement("button");h.type="button";h.className="mxas-b";h.textContent="Verbergen";h.onclick=function(){ersetze(j.data.html)};z.appendChild(h);return}var m=j.data.msg,t=b.dataset.mx;ersetze(j.data.html);var ok2=q("[data-pn=\""+(t==="morgen"?"nacht:morgen":"")+"\"] .mxan-ok");var okk=null;$$(".mxan-pane.an .mxan-ok").forEach(function(e){okk=e});if(okk)okk.textContent=m;}else{if(ok)ok.textContent=(j&&j.data)||"Das hat nicht geklappt."}}).catch(function(){b.disabled=false;if(ok)ok.textContent="Keine Verbindung."});return}
if(b.dataset.ki){var o2=felder(box);o2.act=b.dataset.ki;o2.date=ymd();var ok3=q(".mxan-ok",box);b.disabled=true;if(ok3)ok3.textContent="Luna denkt nach …";post("mxan_ki",o2).then(function(j){b.disabled=false;if(!j||!j.success){if(ok3)ok3.textContent=(j&&j.data)||"Das hat nicht geklappt.";return}if(j.data.frage){var n=q(".mxan-nach",box);n.style.display="block";n.textContent="Luna fragt: "+j.data.frage;if(ok3)ok3.textContent="";return}if(j.data.text){var v=q(".mxan-vgl",box);v.style.display="block";v.textContent=j.data.text;if(ok3)ok3.textContent="";return}ersetze(j.data.html);var k2=null;$$(".mxan-pane.an .mxan-ok").forEach(function(e){k2=e});if(k2)k2.textContent=j.data.msg||""}).catch(function(){b.disabled=false;if(ok3)ok3.textContent="Keine Verbindung."})}
});
document.addEventListener("change",function(ev){var s=ev.target;if(!R.contains(s))return;if(s.dataset&&s.dataset.nxsel){showPane(s.dataset.nxsel,s.value)}if(s.classList&&s.classList.contains("mxan-ksel")){$$(".mxan-kt",s.closest(".mxan-box")).forEach(function(k){k.classList.toggle("an",k.dataset.kt===s.value)})}});
function hm(v){var a=(v||"").split(":");return(parseInt(a[0],10)||0)*60+(parseInt(a[1],10)||0)}function fm(m){m=((m%1440)+1440)%1440;return("0"+Math.floor(m/60)).slice(-2)+":"+("0"+(m%60)).slice(-2)}
function weckZeit(bed,ris){var b=hm(bed),r=hm(ris),schlaf=((r-b)+1440)%1440;if(schlaf<240)return null;var n=Math.min(300,schlaf-90);n=Math.max(240,n);return{wecker:fm(b+n),std:Math.round(n/6)/10,schlaf:schlaf,nap1:fm(r+360),nap2:fm(r+480)}}
window.mxanWeck=weckZeit;
function wecker(b){var box=b.closest(".mxan-box"),o=weckZeit(q("#mxan-bed",box).value,q("#mxan-ris",box).value),e=q("#mxan-wecker",box);e.style.display="block";if(!o){e.textContent="Plane mindestens 4 Stunden Schlaf ein, damit die Weck-Nacht Sinn hat.";return}e.innerHTML="";var a=document.createElement("div");a.innerHTML="<b>Wecker um "+o.wecker+"</b> (nach etwa "+String(o.std).replace(".",",")+" Stunden Schlaf). Bleib 20 bis 30 Minuten wach, dann Wellen-Treppe.";e.appendChild(a);var c=document.createElement("div");c.style.marginTop="6px";c.innerHTML="<b>Mittagsschlaf-Fenster</b>: "+o.nap1+" bis "+o.nap2+" Uhr, 20 bis 30 Minuten (nicht länger).";e.appendChild(c)}
/* Player */
var P=null,AC=null,WL=null;
function bell(){try{AC=AC||new (window.AudioContext||window.webkitAudioContext)();var t=AC.currentTime;[528,792,1056].forEach(function(f,i){var o=AC.createOscillator(),g=AC.createGain();o.type="sine";o.frequency.value=f;g.gain.setValueAtTime(0.0001,t);g.gain.exponentialRampToValueAtTime(0.16/(i+1),t+0.04);g.gain.exponentialRampToValueAtTime(0.0001,t+3.2);o.connect(g);g.connect(AC.destination);o.start(t);o.stop(t+3.3)})}catch(e){}}
function noise(on){if(!on){if(P&&P.nz){try{P.nz.stop()}catch(e){}P.nz=null}return}try{AC=AC||new (window.AudioContext||window.webkitAudioContext)();var n=AC.sampleRate*2,buf=AC.createBuffer(1,n,AC.sampleRate),d=buf.getChannelData(0),b0=0,b1=0,b2=0;for(var i=0;i<n;i++){var w=Math.random()*2-1;b0=0.99765*b0+w*0.099046;b1=0.963*b1+w*0.2965164;b2=0.57*b2+w*1.0526913;d[i]=(b0+b1+b2+w*0.1848)*0.11}var s=AC.createBufferSource();s.buffer=buf;s.loop=true;var g=AC.createGain();g.gain.value=0.5;s.connect(g);g.connect(AC.destination);s.start();P.nz=s}catch(e){}}
function stimme(st,cb){var t=st.t;if(st.a){var done=false,fin=function(){if(done)return;done=true;P&&(P.va=null);cb()},sp=function(){if(done)return;done=true;P&&(P.va=null);stimme({t:t},cb)};try{var au=new Audio(st.a);P.va=au;au.onended=fin;au.onerror=sp;var pr=au.play();if(pr&&pr.catch)pr.catch(sp)}catch(e){sp()}return}if(!window.speechSynthesis||!P.sprache){var ms=Math.max(1500,t.length*70);P.to=setTimeout(cb,ms);return}var teile=t.match(/[^.!?]+[.!?]*/g)||[t],i=0;function nxt(){if(!P||P.stop)return;if(i>=teile.length){cb();return}var u=new SpeechSynthesisUtterance(teile[i++].trim());u.lang="de-DE";u.rate=0.82;u.pitch=0.92;u.volume=1;var v=(speechSynthesis.getVoices()||[]).filter(function(x){return /^de/i.test(x.lang)});if(v.length)u.voice=v[0];u.onend=function(){nxt()};u.onerror=function(){nxt()};speechSynthesis.speak(u)}nxt()}
function closeP(){if(!P)return;P.stop=true;clearTimeout(P.to);clearInterval(P.iv);noise(false);try{speechSynthesis.cancel()}catch(e){}if(P.va){try{P.va.onended=null;P.va.pause()}catch(e){}}if(P.au){try{P.au.pause()}catch(e){}}if(WL){try{WL.release()}catch(e){}WL=null}if(P.el&&P.el.parentNode)P.el.parentNode.removeChild(P.el);P=null}
function schritt(){if(!P||P.stop)return;if(P.i>=P.steps.length){fertig();return}var s=P.steps[P.i];P.t.textContent=s.t;if(s.b)bell();stimme(s,function(){if(!P||P.stop)return;var rest=s.p;P.c.textContent=rest>0?mmss(rest):"";if(rest<=0){P.i++;schritt();return}P.iv=setInterval(function(){if(!P||P.paused)return;rest--;P.c.textContent=mmss(rest);if(rest<=0){clearInterval(P.iv);P.i++;schritt()}},1000)})}
function mmss(s){s=Math.max(0,s);return Math.floor(s/60)+":"+("0"+(s%60)).slice(-2)}
function fertig(){var a=P,cfg=a.cfg;clearInterval(a.iv);noise(false);a.t.textContent="Geschafft. Du bist zurück.";a.c.textContent="";bell();if(cfg.still){a.f.style.display="block";a.f.innerHTML="";var l=document.createElement("label");l.textContent="Wie oft hast du reagiert (Zucken, Kratzen, Schlucken)?";var i=document.createElement("input");i.type="number";i.min=0;i.max=99;i.value=0;var sv=document.createElement("button");sv.type="button";sv.textContent="Eintragen";sv.onclick=function(){post("mxan_save",{act:"still",min:cfg.still,zuck:i.value,date:ymd()}).then(function(j){if(j&&j.success)ersetze(j.data.html);closeP()})};a.f.appendChild(l);a.f.appendChild(i);a.f.appendChild(sv);return}
if(cfg.ueb){post("mxan_save",{act:"ueb",k:cfg.ueb,note:"mit Stimme",date:ymd()}).then(function(j){if(j&&j.success)ersetze(j.data.html)})}
var e=document.createElement("button");e.type="button";e.textContent=cfg.weiter&&cfg.weiter.indexOf("nacht:")===0?"Jetzt protokollieren":"Schließen";e.onclick=function(){var w=cfg.weiter;closeP();if(w&&w.indexOf("nacht:")===0){nav(w)}else if(w&&w.indexOf("plan:")===0){nav("item:"+w.split(":")[1])}};a.bt.appendChild(e)}
function open(cfg){closeP();var el=document.createElement("div");el.className="mxan-play"+(cfg.ganz?" ganz":"");el.innerHTML="<div class=\"z\"></div><div class=\"t\"></div><div class=\"c\"></div><div class=\"bt\"></div><div class=\"f\"></div>";document.body.appendChild(el);
P={el:el,steps:cfg.steps,i:0,cfg:cfg,t:q(".t",el),c:q(".c",el),f:q(".f",el),bt:q(".bt",el),z:q(".z",el),sprache:!!window.speechSynthesis,paused:false,stop:false};P.z.textContent=cfg.titel;
function btn(txt,fn){var b=document.createElement("button");b.type="button";b.textContent=txt;b.onclick=fn;P.bt.appendChild(b);return b}
var pb=btn("Pause",function(){P.paused=!P.paused;pb.textContent=P.paused?"Weiter":"Pause";try{P.paused?speechSynthesis.pause():speechSynthesis.resume()}catch(e){}try{if(P.va){P.paused?P.va.pause():P.va.play()}}catch(e){}});
if(typeof cfg.rueck==="number"){btn("Zurückholen",function(){clearInterval(P.iv);clearTimeout(P.to);try{speechSynthesis.cancel()}catch(e){}if(P.va){P.va.onended=null;P.va.pause();P.va=null}if(P.au)P.au.pause();noise(false);P.i=cfg.rueck;schritt()})}
btn("Ende",closeP);
try{if(navigator.wakeLock)navigator.wakeLock.request("screen").then(function(w){WL=w}).catch(function(){})}catch(e){}
if(cfg.bg){try{P.au=new Audio(cfg.bg);P.au.loop=true;P.au.volume=0.35;P.au.play().catch(function(){})}catch(e){}}
if(cfg.ganz)noise(true);
schritt()}
function startPlay(b,box){var s=b.dataset.play,o={s:s},f=felder(box);for(var k in f)o[k]=f[k];if(s==="ueb"){o.id=b.dataset.id;var sel=q("[data-trmin=\""+o.id+"\"]");o.min=sel?sel.value:10}
if(s==="reise"){o.tech=q("#mxas-tech").value;o.ziel=q("#mxas-ziel").value}
b.disabled=true;post("mxan_skript",o).then(function(j){b.disabled=false;if(!j||!j.success){alert((j&&j.data)||"Das hat nicht geklappt.");return}open(j.data)}).catch(function(){b.disabled=false;alert("Keine Verbindung.")})}
function init(){var k=D.kern||[];$$("[data-w]").forEach(function(b){if(k.indexOf(b.dataset.w)>=0&&!q(".mxan-star",b)){var s=document.createElement("span");s.className="mxan-star";s.textContent="★";s.title="Kernpfad";b.appendChild(s)}});["nacht","ueben","weg"].forEach(function(t){showPane(t,act[t])});var ks=q(".mxan-ksel");if(ks){var kt=q(".mxan-kt[data-kt=\""+ks.value+"\"]");if(kt)kt.classList.add("an")}}
init();
})();
JS;
}
function mxan_js_data() { return wp_json_encode( array( 'aj' => admin_url( 'admin-ajax.php' ), 'n' => wp_create_nonce( 'mxas' ), 'kern' => mxan_kern() ) ); }
