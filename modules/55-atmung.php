<?php
/**
 * Matrixxer Core: Atemuebungen (Praefix mxat_). Reiter "Atmen" im BaseCamp und Kachel in der App.
 * Ein Ball waechst beim Einatmen und schrumpft beim Ausatmen. Vier Programme, Rekord der Atempause, Minuten fliessen in den Zaehler "Atemuebung".
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
if ( ! function_exists( 'mxco_url' ) ) { return; }

function mxat_prog() {
	return array(
		's46'    => array( 'Ruhige Atmung 4-6', '4 Sekunden ein, 6 Sekunden aus. Beruhigt und erdet. Läuft, bis du beendest.', false,
			'Beim längeren Ausatmen schaltet dein Körper in den Ruhemodus. Der Puls wird ruhiger, die Gedanken werden langsamer und Anspannung löst sich. Gut zum Runterkommen im Alltag, bei Stress, vor dem Einschlafen und als Einstieg vor Meditation oder Klartraum-Übungen.' ),
		's483'   => array( 'Tiefe Ruhe 4-8-3', '4 Sekunden ein, 8 Sekunden aus, 3 Sekunden Atem anhalten. Läuft, bis du beendest.', false,
			'Das Ausatmen ist doppelt so lang wie das Einatmen, dazu kommt eine kurze, angenehme Pause. Das führt in eine besonders tiefe Entspannung. Ideal im Liegen vor dem Einschlafen, zum Loslassen von Gedanken und um den Körper für Intentionen, Meditation oder Astralreisen zu beruhigen.' ),
		's48'    => array( 'Atempause nach 2 Minuten', 'Buteyko-Stil, 3 Runden (etwa 10 Minuten): je 2 Minuten ganz sanft atmen (4 Sekunden ein, 6 Sekunden aus, nur etwa 70 % einatmen), dann Atempause, danach 30 Sekunden ganz normal atmen.', true,
			'Das ist die Buteyko-Art zu atmen: Du atmest nur etwa 70 Prozent von dem ein, was du sonst einatmen würdest (statt 100 Prozent), ganz langsam und leicht, sodass der Atem fast unmerklich wird. Dabei darf eine ganz leichte Luftnot entstehen, ein leichtes Verlangen nach mehr Luft. Das ist der Kern der Übung. Ausatmen ebenfalls sanft. Danach hältst du den Atem entspannt an. Dabei steigt das CO2 im Blut leicht an. Das trainiert, ruhig und gelassen zu bleiben und beruhigt die Atmung. Deine Atempause zeigt dir über die Wochen deinen Fortschritt. Wichtig: Nie kämpfen und nicht nach Luft ringen. Nach der Pause soll die Atmung gleich wieder ruhig sein. Die Zeit schwankt von Tag zu Tag, das ist ganz normal.' ),
		'stufen'  => array( 'Stufen-Training 1: Einstieg', 'Erst 3 ruhige Atemzüge, dann Atem anhalten in 8 Stufen. Die Stufen passen sich deinem BOLT-Wert an: Start bei etwa einem Drittel, Ziel etwas über deinem BOLT. Du machst nur so lange, wie es dir gut tut.', true,
			'Du atmest ruhig und hältst den Atem Stufe für Stufe etwas länger an. So gewöhnt sich dein Körper langsam an mehr CO2, du wirst gelassener und spürst deinen Körper besser. Die Zeiten richten sich nach deinem letzten BOLT-Wert, damit sie weder zu leicht noch zu schwer sind. Der Einstieg ist der sanfteste Weg.' ),
		'stufen2' => array( 'Stufen-Training 2: Aufbau', 'Wie der Einstieg, aber mit 10 feineren Stufen und einem etwas höheren Ziel (rund 15 % über deinem BOLT-Wert). Die Zeiten richten sich nach deinem BOLT.', true,
			'Mehr, kleinere Schritte und ein etwas höheres Ziel. Der Anstieg ist sanft, und du hast Zeit, dich an jede Stufe zu gewöhnen. Empfohlen, wenn du den Einstieg ein paar Mal gut geschafft hast.' ),
		'stufen3' => array( 'Stufen-Training 3: Intensiv', 'Jede Stufe zweimal hintereinander (8 Stufen, also 16 Runden), mit 3 Atemzügen dazwischen. Dauert rund 20 Minuten. Die Zeiten richten sich nach deinem BOLT-Wert.', true,
			'Die Intensivvariante: Jede Atempause machst du zweimal, bevor es eine Stufe weitergeht. Das gibt Sicherheit und trainiert Ausdauer und Ruhe. Sie dauert am längsten und ist am anspruchsvollsten. Sie wird dir erst empfohlen, wenn du den Aufbau ein paar Mal gut geschafft hast.' ),
		'co2'     => array( 'CO2-Treppe', 'CO2-Toleranz trainieren: 2 Minuten sanft einstimmen, dann 6 Runden mit gleich langer Atempause und immer kürzerer Erholung (80 bis 30 Sekunden, in 10er-Schritten). Vor jeder Atempause 3 Sekunden vorbereiten und 3 ruhige Atemzüge (4-6). Dauer etwa 14 bis 17 Minuten, je nach BOLT-Wert. Die Länge der Atempause richtet sich nach deinem letzten BOLT-Wert.', true,
			'Die Atempause bleibt in jeder Runde gleich, nur die Erholung dazwischen wird kürzer. So steigt der CO2-Spiegel von Runde zu Runde etwas höher, und dein Körper gewöhnt sich daran, ohne dass du kämpfen musst. Mit der Zeit löst CO2 weniger schnell Atemnot aus, du wirst ruhiger und dein BOLT-Wert steigt meist. Am besten 3 bis 4 Mal pro Woche, nicht täglich.' ),
		'resi'    => array( 'Impuls und Erholung', 'Stressresilienz trainieren: 3 Minuten gleichmäßig atmen, dann 3 Mal ein kleiner Stressreiz (Atempause) mit sofortiger Erholung durch den doppelten Seufzer-Atem, am Ende 1 Minute nachspüren. Dauer etwa 8 Minuten.', true,
			'Resilienz heißt, nach Stress schnell wieder herunterzufahren. Du setzt dem Körper einen kleinen, kontrollierten Reiz (die Atempause) und übst gleich danach die Erholung: zwei Einatemzüge und ein langes Ausatmen beruhigen das Nervensystem besonders schnell. Dieses Herunterfahren trainierst du hier, und es steht dir später im Alltag zur Verfügung. Die ruhige Basisatmung zu Beginn senkt außerdem das Grundniveau der Anspannung.' ),
		'box'    => array( 'Box-Atmung 4-4-4-4', 'Vier gleich lange Seiten wie bei einem Quadrat: 4 Sekunden ein, 4 Sekunden halten, 4 Sekunden aus, 4 Sekunden halten. 18 Runden, etwa 5 Minuten.', false,
			'Die Box-Atmung (Box Breathing) nutzen viele, um in angespannten Momenten ruhig und klar zu bleiben. Der gleichmäßige Rhythmus mit den beiden kurzen Pausen beruhigt den Puls, sammelt die Gedanken und hilft, wieder bei dir anzukommen. Gut vor Gesprächen, bei Aufregung, zwischendurch am Schreibtisch und zum Fokussieren. Sind dir 4 Sekunden Halten zu lang, halte kürzer.' ),
		'herz'    => array( 'Herzkohärenz', '5,5 Sekunden ein, 5,5 Sekunden aus, ohne Pausen (rund 5 bis 6 Atemzüge pro Minute). Wähle 5 oder 10 Minuten. Lege die Hand aufs Herz und halte ein warmes, dankbares Gefühl. Wirkt beruhigend und stärkt die Stressresistenz.', false,
			'Bei etwa 5 bis 6 Atemzügen pro Minute schwingen Atmung, Herzschlag und Blutdruck besonders gut zusammen (Resonanzatmung). Dadurch steigt die Herzratenvariabilität, ein Zeichen für ein flexibles Nervensystem. Das beruhigt, hilft beim Loslassen von Anspannung und beim Einschlafen. Die Hand aufs Herz und ein warmes, dankbares Gefühl (Herzkohärenz nach HeartMath) unterstützen das. 5 Sekunden oder 6 Sekunden ein und aus wirken genauso gut. Gern 1 bis 3 Mal täglich.' ),
		'sofort'  => array( 'Soforthilfe 1 Minute', 'Der doppelte Seufzer-Atem: zwei Einatemzüge durch die Nase, langes Ausatmen. Der schnellste bekannte Atemweg, um akuten Stress zu senken. Dauer etwa 1 Minute.', false,
			'Beim ersten Einatmen füllt sich die Lunge, der zweite kurze Zug öffnet kollabierte Lungenbläschen noch einmal, und das lange Ausatmen gibt dem Körper das Signal zur Beruhigung. Der Puls wird in wenigen Atemzügen ruhiger. Gut bei akutem Stress, Herzklopfen, Aufregung oder vor einem schwierigen Gespräch, jederzeit und überall.' ),
		'aktiv'   => array( 'Wach-Atmung', 'Sanfte Aktivierung am Morgen oder bei Müdigkeit: 3 Runden mit 30 Sekunden zügigem, rhythmischem Atmen durch die Nase, dazwischen 30 Sekunden Erholung. Ohne Atempausen. Dauer etwa 3 Minuten.', false,
			'Der etwas schnellere Atemrhythmus (etwa 20 Atemzüge pro Minute, deutlich ruhiger als echte Kraftatmung) weckt den Kreislauf und macht klarer im Kopf, ohne zu überfordern. Zwischen den Runden atmest du wieder ganz normal. Nicht für Schwangere, bei Bluthochdruck, Epilepsie oder Herzproblemen ohne ärztliche Rücksprache. Wird dir schwindelig oder kribbelig, sofort normal weiteratmen.' ),
		'zwerch'  => array( 'Zwerchfell-Atmung (Bauchatmung)', 'Die Grundlage aller Atemübungen: Hand auf den Bauch, der Bauch hebt sich beim Einatmen. 3 Minuten, 4 Sekunden ein, 6 Sekunden aus, mit Hinweisen für Bauch, Schultern und Kiefer.', false,
			'Viele Menschen atmen zu flach in die Brust. Beim Atmen mit dem Zwerchfell arbeitet der große Atemmuskel, die Lunge füllt sich tiefer, und der Körper schaltet leichter in die Ruhe. Es ist die Grundlage für alle anderen Übungen. Übe sie ruhig öfter, bis sie sich ganz selbstverständlich anfühlt.' ),
		'wechsel' => array( 'Wechselatmung', 'Der Yoga-Klassiker (Nadi Shodhana): abwechselnd durch das linke und das rechte Nasenloch atmen. Gleicht aus und beruhigt, gut vor Meditation und Klarträumen. Wähle 3, 5 oder 10 Minuten.', false,
			'Du atmest abwechselnd durch ein Nasenloch ein und durch das andere aus. Das verlangsamt den Atem von selbst, hilft dem Kopf, bei einer Sache zu bleiben, und gleicht Anspannung aus. Ein Klassiker vor der Meditation oder um Gedanken zu sortieren.' ),
		'e478'    => array( 'Einschlafen 4-7-8', 'Die bekannte Einschlaf-Atmung: 4 Sekunden ein, 7 Sekunden anhalten, 8 Sekunden aus. 8 Runden, etwa 2,5 Minuten. Am besten im Liegen.', false,
			'Das lange Ausatmen und die kurze Pause nach dem Einatmen führen den Körper in die Ruhe. Viele schlafen damit schneller ein. Wenn dir die 7 Sekunden zu lang sind, halte kürzer und behalte das Verhältnis. Gerade am Anfang reichen 4 Runden.' ),
		'summen'  => array( 'Summen-Atmung (Bienenatem)', 'Durch die Nase einatmen und beim Ausatmen mit geschlossenem Mund summen. Beruhigt sehr schnell und eignet sich zum Einschlafen. 10 Runden, etwa 2 Minuten.', false,
			'Das Summen beim Ausatmen verlängert die Ausatmung von selbst und lässt den Kopf angenehm vibrieren. Das beruhigt den Geist sofort, ist leise genug für das Bett und hilft, in den Schlaf zu gleiten. Spüre die Schwingung im Gesicht und im Kopf.' ),
		'bolt'    => array( 'BOLT-Messung (Kontrollpause)', 'Der einfache Test für deine CO2-Toleranz: 3 ruhige Atemzüge, nach dem normalen Ausatmen Atem anhalten und beim ersten deutlichen Wunsch zu atmen auf „Fertig“ tippen. Gern täglich (optimalerweise morgens direkt nach dem Aufwachen, jede andere Tageszeit geht auch), mindestens einmal pro Woche.', true,
			'BOLT heißt „Body Oxygen Level Test“. Du hältst den Atem nach einem ganz normalen Ausatmen an, bis du den ersten deutlichen Wunsch spürst, wieder zu atmen. Nicht kämpfen und nicht durchhalten: Die Atmung danach soll gleich wieder ruhig sein. Die Zeit zeigt, wie gut du mit CO2 zurechtkommst. Unter 10 Sekunden ist wenig, 20 bis 25 ist ordentlich, ab 25 bis 40 gut. Wichtig ist nicht die einzelne Zahl, sondern wie sie sich über die Wochen verändert. Miss immer unter ähnlichen Bedingungen, also möglichst zur gleichen Tageszeit und nicht direkt nach dem Essen. Optimalerweise misst du morgens direkt nach dem Aufwachen, aber jede andere Tageszeit funktioniert genauso, zum Beispiel abends. Viele messen täglich, so siehst du den Verlauf am genauesten. Mindestens einmal pro Woche reicht auch.' ),
	);
}

// CO2-Treppe: Dauer in Minuten passend zum letzten BOLT-Wert (Atempause = 75 % BOLT, 8 bis 45 s, ohne BOLT 15 s)
function mxat_co2_min( $uid ) { $bl = mxat_bolt( $uid ); $b = $bl ? (int) end( $bl )['v'] : 0; $h = $b ? max( 8, min( 45, (int) round( $b * .75 ) ) ) : 15; return (int) round( ( 120 + 6 * ( 33 + $h ) + 330 + 120 ) / 60 ); }
// Stufen-Training: Fortschritt pro Niveau (Anzahl gut geschaffter Durchgaenge) und Empfehlung
function mxat_stufen_daten( $uid ) { $d = get_user_meta( $uid, 'mxat_stufen', true ); $d = is_array( $d ) ? $d : array(); $d['n'] = array_merge( array( 'stufen' => 0, 'stufen2' => 0, 'stufen3' => 0 ), (array) ( $d['n'] ?? array() ) ); return $d; }
function mxat_stufen_empf( $uid ) { $n = mxat_stufen_daten( $uid )['n']; if ( (int) $n['stufen2'] >= 3 ) { return 'stufen3'; } if ( (int) $n['stufen'] >= 2 ) { return 'stufen2'; } return 'stufen'; }
function mxat_bolt( $uid ) { $b = get_user_meta( $uid, 'mxat_bolt', true ); return is_array( $b ) ? $b : array(); }
function mxat_plan_eigen( $uid ) { $p = get_user_meta( $uid, 'mxat_plan', true ); return is_array( $p ) ? $p : array(); }
// Atemplan aus Ruhepol (aktuelle Ruhepol-Woche), leer wenn es keinen Ruhepol-Plan gibt
// Dauer je Planeintrag (Minuten, 0 = frei üben), nur für Übungen mit Rhythmus
function mxat_dauer_progs() { return array( 'herz', 'wechsel', 's46', 's483', 'zwerch', 'e478', 'box', 'summen' ); }
function mxat_plan_dauer( $uid ) { $d = get_user_meta( $uid, 'mxat_plan_d', true ); return is_array( $d ) ? $d : array(); }
function mxat_dauer_text( $m ) { return 0 === (int) $m ? 'frei' : (int) $m . ' Min.'; }
function mxat_modus( $uid ) { return 'neu' === get_user_meta( $uid, 'mxat_modus', true ) ? 'neu' : 'behalten'; }
function mxat_ruhe_plan( $uid ) {
	if ( ! function_exists( 'mxst_daten' ) || ! function_exists( 'mxst_atem_vorschlag' ) || ! function_exists( 'mxst_sichtbar' ) || ! mxst_sichtbar() ) { return array(); }
	$d = mxst_daten( $uid ); if ( empty( $d['plan']['t'] ) ) { return array(); }
	$ak = max( 1, min( 4, (int) mxst_woche_nr( $d ) ) ); $pl = mxst_atem_vorschlag( (array) ( $d['f'] ?? array() ), $ak, $uid ); if ( ! $pl ) { $pl = mxat_detail_plan( $uid, $ak ); } return is_array( $pl ) ? $pl : array();
}
// Quelle des Wochenplans: eigener Plan, Ruhepol-Plan oder beides (Ruhepol füllt die freien Zeiten des eigenen Plans)
function mxat_quelle( $uid ) { $q = (string) get_user_meta( $uid, 'mxat_quelle', true ); return in_array( $q, array( 'ruhepol', 'beide' ), true ) && mxat_ruhe_plan( $uid ) ? $q : 'eigen'; }
function mxat_plan( $uid ) {
	$e = mxat_plan_eigen( $uid ); $q = mxat_quelle( $uid ); if ( 'eigen' === $q ) { return $e; }
	$r = mxat_ruhe_plan( $uid ); if ( 'ruhepol' === $q ) { return $r; }
	foreach ( $r as $d => $sl ) { foreach ( (array) $sl as $k => $v ) { if ( empty( $e[ $d ][ $k ] ) ) { $e[ $d ][ $k ] = $v; } } } ksort( $e ); return $e;
}
function mxat_slots() { return array( 'm' => 'Morgens', 'mi' => 'Mittags', 'a' => 'Abends' ); }
function mxat_tage() { return array( 1 => 'Montag', 2 => 'Dienstag', 3 => 'Mittwoch', 4 => 'Donnerstag', 5 => 'Freitag', 6 => 'Samstag', 7 => 'Sonntag' ); }
// Mini-Analyse zum BOLT-Verlauf (ohne KI): Einordnung des letzten Werts, Trend der letzten 3 Messtage, Ausreißer
function mxat_bolt_analyse( $b ) {
	$v = array_map( 'intval', array_column( $b, 'v' ) ); $n = count( $v ); $l = $v[ $n - 1 ];
	$e = $l < 10 ? 'noch niedrig' : ( $l < 20 ? 'ausbaufähig' : ( $l < 25 ? 'ordentlich' : ( $l < 40 ? 'gut' : 'sehr gut' ) ) );
	$t = '<b>' . $l . ' s ist ' . $e . '.</b> ';
	$k = min( 3, $n - 1 ); $neu = array_slice( $v, -$k ); $alt = array_slice( $v, 0, $n - $k ); $a = array_sum( $neu ) / count( $neu ); $o = array_sum( $alt ) / count( $alt ); $d = $a - $o;
	if ( 1 === $k ) { $t .= 'Davor lagst du im Schnitt bei ' . (int) round( $o ) . ' s: ' . ( $d >= 3 ? 'das ist ein Anstieg.' : ( $d <= -3 ? 'das ist etwas weniger.' : 'das ist stabil.' ) ); }
	else { $t .= 'Im Schnitt der letzten ' . $k . ' Tage liegst du bei ' . (int) round( $a ) . ' s, davor bei ' . (int) round( $o ) . ' s: ' . ( $d >= 3 ? 'die Tendenz geht nach oben.' : ( $d <= -3 ? 'die Tendenz geht leicht nach unten.' : 'das ist stabil.' ) ); }
	if ( $n >= 4 ) {
		$so = $v; sort( $so ); $m = $n % 2 ? $so[ intdiv( $n, 2 ) ] : ( $so[ $n / 2 - 1 ] + $so[ $n / 2 ] ) / 2; $ai = 0; $ab = 0;
		foreach ( $v as $i => $x ) { if ( $i < $n - 1 && abs( $x - $m ) > $ab ) { $ab = abs( $x - $m ); $ai = $i; } }
		if ( $ab >= 8 && $ab >= 0.25 * $m ) { return $t . ' Der Wert von ' . $v[ $ai ] . ' s am ' . esc_html( wp_date( 'j.n.', (int) $b[ $ai ]['ts'] ) ) . ' war ein Ausreißer ' . ( $v[ $ai ] > $m ? 'nach oben' : 'nach unten' ) . ', einzelne Tage schwanken.'; }
	}
	return $t . ' Einzelne Tage schwanken normal.';
}
// Kleine Auswertung für die BOLT-Karte (aufgeklappt): letzte Messung, Trend, Einordnung
function mxat_bolt_kurz( $uid ) {
	$tg = array(); foreach ( mxat_bolt( $uid ) as $x ) { $tg[ wp_date( 'Y-m-d', (int) $x['ts'] ) ] = $x; } $b = array_slice( array_values( $tg ), -14 );
	if ( ! $b ) { return '<div class="mxat-bk"><b>&#128200; Deine Auswertung</b><br>Noch keine Messung. Nach deiner ersten BOLT-Messung steht hier deine Einordnung.</div>'; }
	$n = count( $b ); $l = (int) $b[ $n - 1 ]['v'];
	$t = $n > 1 ? mxat_bolt_analyse( $b ) : 'Erste Messung: <b>' . $l . ' s</b>. Miss gern täglich, dann entsteht dein Verlauf.';
	return '<div class="mxat-bk"><b>&#128200; Deine Auswertung</b><br>' . $t . '</div>';
}
// Verlauf: BOLT-Werte und Übungsminuten pro Woche
function mxat_verlauf_html( $uid ) {
	global $wpdb; $h = '<div class="mxk-card mxat-vl"><h3>&#128200; Dein Verlauf</h3>';
	$tg = array(); foreach ( mxat_bolt( $uid ) as $x ) { $tg[ wp_date( 'Y-m-d', (int) $x['ts'] ) ] = $x; } $b = array_slice( array_values( $tg ), -14 ); // pro Tag zählt die letzte Messung
	if ( $b ) {
		$max = max( 30, max( array_column( $b, 'v' ) ) ); $h .= '<p class="mxk-small" style="margin:0 0 4px"><b>BOLT-Wert (Sekunden)</b></p><div class="mxat-bars">';
		foreach ( $b as $x ) { $h .= '<div><b>' . (int) $x['v'] . '</b><i style="height:' . max( 4, (int) round( 70 * $x['v'] / $max ) ) . 'px"></i><span>' . esc_html( wp_date( 'j.n.', (int) $x['ts'] ) ) . '</span></div>'; }
		$h .= '</div>'; $n = count( $b ); $l = (int) $b[ $n - 1 ]['v'];
		if ( $n > 1 ) { $h .= '<p class="mxk-small" style="margin:8px 0 0;padding:8px 10px;background:#f3efff;border-left:4px solid #7c4dff;border-radius:8px;line-height:1.5">' . mxat_bolt_analyse( $b ) . '</p>'; }
		else { $h .= '<p class="mxk-small" style="margin:6px 0 0">Erste Messung: <b>' . $l . ' s</b>. Miss gern täglich (optimalerweise morgens), dann entsteht dein Verlauf.</p>'; }
	} else { $h .= '<p class="mxk-small" style="margin:0 0 6px">Noch keine BOLT-Messung. Starte unten die „BOLT-Messung“, gern täglich (optimalerweise morgens, aber jede Tageszeit geht).</p>'; }
	$mo = ( new DateTime( 'monday this week 12:00', wp_timezone() ) )->getTimestamp(); $von = wp_date( 'Y-m-d', $mo - 7 * 7 * DAY_IN_SECONDS );
	$z = array(); if ( function_exists( 'mxz_t' ) ) { $rows = $wpdb->get_results( $wpdb->prepare( 'SELECT tag, wert FROM ' . mxz_t() . " WHERE user_id=%d AND zaehler='atem' AND tag>=%s", $uid, $von ), ARRAY_A ); foreach ( (array) $rows as $r ) { $w = wp_date( 'o-W', strtotime( $r['tag'] . ' 12:00' ) ); $z[ $w ] = ( $z[ $w ] ?? 0 ) + (int) $r['wert']; } }
	$wk = array(); for ( $i = 7; $i >= 0; $i-- ) { $t = $mo - $i * 7 * DAY_IN_SECONDS; $wk[] = array( wp_date( 'j.n.', $t ), (int) ( $z[ wp_date( 'o-W', $t ) ] ?? 0 ) ); }
	$mx = max( 10, max( array_column( $wk, 1 ) ) ); $h .= '<p class="mxk-small" style="margin:14px 0 4px"><b>Atem-Minuten pro Woche</b> (die Wochen beginnen am Montag)</p><div class="mxat-bars">';
	foreach ( $wk as $x ) { $h .= '<div><b>' . $x[1] . '</b><i style="height:' . max( 3, (int) round( 70 * $x[1] / $mx ) ) . 'px;background:#c9a13b"></i><span>' . esc_html( $x[0] ) . '</span></div>'; }
	return $h . '</div></div>';
}
// Heute dran (nach Wochenplan) und Plan zum Bearbeiten
function mxat_heute_html( $uid ) {
	global $wpdb; $plan = mxat_plan( $uid ); $d = (int) wp_date( 'N' ); $sl = mxat_slots(); $pr = mxat_prog(); $heute = (array) ( $plan[ $d ] ?? array() ); $soll = array();
	foreach ( $sl as $k => $nm ) { if ( ! empty( $heute[ $k ] ) && isset( $pr[ $heute[ $k ] ] ) ) { $soll[ $k ] = $heute[ $k ]; } }
	if ( ! $soll ) { return ''; }
	$ist = array(); if ( function_exists( 'mxz_t' ) ) { foreach ( (array) $wpdb->get_col( $wpdb->prepare( 'SELECT notiz FROM ' . mxz_t() . " WHERE user_id=%d AND zaehler='atem' AND tag=%s", $uid, current_time( 'Y-m-d' ) ) ) as $n ) { $ist[ $n ] = ( $ist[ $n ] ?? 0 ) + 1; } }
	$pd = mxat_plan_dauer( $uid ); $h = '<div id="mxat-heute" class="mxk-card"><h3>&#128197; Heute dran</h3>';
	foreach ( $soll as $k => $key ) {
		$t = $pr[ $key ][0]; $ok = ! empty( $ist[ $t ] ); if ( $ok ) { $ist[ $t ]--; }
		$h .= '<div class="mxat-hrow" style="display:flex;justify-content:space-between;align-items:center;gap:10px;margin:0 0 8px"><span>' . ( $ok ? '&#9989; ' : '' ) . '<b>' . esc_html( $sl[ $k ] ) . ':</b> ' . esc_html( $t ) . '</span>' . ( $ok ? '' : '<button type="button" class="mxk-btn" data-mxat="' . esc_attr( $key ) . '"' . ( isset( $pd[ $d ][ $k ] ) && ( mxat_plan_eigen( $uid )[ $d ][ $k ] ?? '' ) === $key ? ' data-dauer="' . (int) $pd[ $d ][ $k ] . '"' : '' ) . ' data-info="' . esc_attr( $pr[ $key ][1] ) . '">Zur Übung</button>' ) . '</div>';
	}
	return $h . '</div>';
}
// Atem-Detailplan für 4 Wochen: alle Übungen, soweit sinnvoll (ohne BOLT und Soforthilfe). Je Zeile ein Slot, je Eintrag ein Tag (Mo bis So). '-' = frei, 'E' = Stufen-Training nach Empfehlung
function mxat_detail_tabelle() {
	return array(
		1 => array( 'm' => 'zwerch s46 zwerch s46 zwerch s46 zwerch', 'mi' => 's46 - s46 - s46 - -', 'a' => 's46 summen s46 stufen summen s46 e478' ),
		2 => array( 'm' => 'aktiv herz zwerch aktiv herz zwerch aktiv', 'mi' => 's483 herz s483 herz s483 - -', 'a' => 'E s483 summen E wechsel s46 e478' ),
		3 => array( 'm' => 'herz wechsel aktiv herz aktiv wechsel herz', 'mi' => 'resi s483 herz resi s483 summen -', 'a' => 'E s483 summen E wechsel e478 s48' ),
		4 => array( 'm' => 'herz s48 wechsel herz aktiv wechsel herz', 'mi' => 'resi co2 s483 resi co2 herz -', 'a' => 'E s48 e478 E s483 summen e478' ),
	);
}
function mxat_detail_plan( $uid, $w ) {
	$t = mxat_detail_tabelle(); $w = max( 1, min( 4, (int) $w ) ); $pr = mxat_prog(); $emp = mxat_stufen_empf( $uid ); $o = array();
	foreach ( $t[ $w ] as $sl => $zeile ) {
		foreach ( explode( ' ', $zeile ) as $i => $k ) { if ( 'E' === $k ) { $k = ( 1 === $w ) ? 'stufen' : $emp; } if ( '-' !== $k && isset( $pr[ $k ] ) ) { $o[ $i + 1 ][ $sl ] = $k; } }
	}
	return $o;
}
// Atemplan-Vorschlag: gewählte Übungen, 1 bis 3 Mal am Tag, intelligent über die Woche gemischt.
// Regeln: anstrengende Übungen (Atem anhalten) höchstens eine pro Tag und nie an Folgetagen; morgens aktivierend, mittags Stress-Reset, abends ruhig;
// dieselbe Übung nicht zweimal hintereinander zur selben Tageszeit; jede gewählte Übung kommt mindestens einmal in der Woche vor.
function mxat_plan_bauen( $sel, $n, $bolt = '', $ruhig = false ) {
	$pr = mxat_prog(); $bolt = in_array( $bolt, array( 'm', 'mi', 'a' ), true ) ? $bolt : ''; $n = max( 1, min( $bolt ? 2 : 3, (int) $n ) );
	$sel = array_values( array_unique( array_filter( array_diff( (array) $sel, array( 'bolt' ) ), function ( $k ) use ( $pr ) { return isset( $pr[ $k ] ); } ) ) );
	$hart = array_values( array_intersect( array( 'co2', 'stufen3', 'stufen2', 'stufen', 'resi', 's48' ), $sel ) ); $weich = array_values( array_diff( $sel, $hart ) );
	$rolle = array( // Eignung je Tageszeit, in Reihenfolge der Vorliebe
		'm'  => array( 'aktiv', 'wechsel', 'zwerch', 'herz', 's46', 'sofort', 'box' ),
		'mi' => array( 'herz', 'sofort', 'box', 'wechsel', 'zwerch', 'aktiv', 's46' ),
		'a'  => array( 's483', 'e478', 'summen', 's46', 'herz', 'box', 'zwerch', 'wechsel' ),
	);
	$frei = array_values( array_diff( array( 'm', 'mi', 'a' ), array( $bolt ) ) ); // BOLT hat täglich seinen eigenen Zeitpunkt
	if ( $bolt ) { $slots = 1 === $n ? array( end( $frei ) ) : $frei; } else { $slots = 1 === $n ? array( 'a' ) : ( 2 === $n ? array( 'm', 'a' ) : array( 'm', 'mi', 'a' ) ); }
	if ( 'a' === $bolt ) { $ruhig = false; }
	if ( $ruhig && ! in_array( 'a', $slots, true ) ) { $slots[] = 'a'; }
	$andere = array_values( array_diff( $slots, array( 'a' ) ) ); if ( ! $andere ) { $andere = array_values( array_diff( $frei, array( 'a' ) ) ); }
	$hs = $ruhig ? ( in_array( 'mi', $andere, true ) ? 'mi' : ( $andere[0] ?? 'm' ) ) : ( in_array( 'a', $slots, true ) && 3 !== count( $slots ) ? 'a' : ( in_array( 'mi', $slots, true ) ? 'mi' : $slots[0] ) );
	$plan = array(); $hd = array();
	if ( $hart ) { // nur Mo, Mi, Fr (bei mehreren auch So), reihum auf die gewählten Übungen verteilt
		$tg = count( $hart ) > 1 ? array( 1, 3, 5, 7 ) : array( 1, 3, 5 );
		foreach ( $tg as $i => $d ) { $hd[ $d ] = $hart[ $i % count( $hart ) ]; $plan[ $d ][ $hs ] = $hd[ $d ]; }
	}
	$pool = function ( $sl ) use ( $rolle, $weich, $ruhig ) {
		$l = array_values( array_intersect( $rolle[ $sl ], $weich ) );
		if ( 'a' === $sl && $ruhig ) { $l = array_values( array_intersect( array( 's483', 'e478', 'summen', 's46', 'box', 'herz', 'zwerch', 'wechsel' ), $weich ) ) ?: array( 's483', 'e478', 'summen' ); }
		return $l ?: ( 'a' === $sl ? array() : $weich ); // abends nie aktivierende Übungen als Notlösung
	};
	$letzt = array(); $zaehl = array();
	foreach ( range( 1, 7 ) as $d ) {
		foreach ( $slots as $sl ) {
			if ( isset( $plan[ $d ][ $sl ] ) ) { continue; }
			$l = $pool( $sl ); if ( ! $l ) { continue; }
			usort( $l, function ( $x, $y ) use ( $zaehl, $letzt, $sl ) { // am seltensten benutzt zuerst, nicht dieselbe wie gestern zur selben Zeit
				$cx = ( $zaehl[ $x ] ?? 0 ) + ( ( $letzt[ $sl ] ?? '' ) === $x ? 100 : 0 ); $cy = ( $zaehl[ $y ] ?? 0 ) + ( ( $letzt[ $sl ] ?? '' ) === $y ? 100 : 0 ); return $cx <=> $cy;
			} );
			$plan[ $d ][ $sl ] = $l[0]; $zaehl[ $l[0] ] = ( $zaehl[ $l[0] ] ?? 0 ) + 1; $letzt[ $sl ] = $l[0];
		}
	}
	foreach ( $weich as $k ) { // jede gewählte Übung muss vorkommen: sonst ersetzt sie die am häufigsten wiederholte Übung in der passenden Tageszeit
		if ( ! empty( $zaehl[ $k ] ) ) { continue; }
		foreach ( $slots as $sl ) {
			if ( ! in_array( $k, $pool( $sl ), true ) ) { continue; }
			$best = 0; $bd = 0; foreach ( $plan as $d => $x ) { if ( isset( $x[ $sl ] ) && ! in_array( $x[ $sl ], $hart, true ) && ( $zaehl[ $x[ $sl ] ] ?? 0 ) > $best ) { $best = $zaehl[ $x[ $sl ] ]; $bd = $d; } }
			if ( $best > 1 ) { $zaehl[ $plan[ $bd ][ $sl ] ]--; $plan[ $bd ][ $sl ] = $k; $zaehl[ $k ] = 1; break; }
		}
	}
	if ( $bolt ) { foreach ( range( 1, 7 ) as $d ) { $plan[ $d ][ $bolt ] = 'bolt'; } }
	ksort( $plan ); return $plan;
}
add_action( 'admin_post_mxat_plan_vorschlag', function () {
	if ( ! is_user_logged_in() ) { wp_send_json_error(); }
	check_admin_referer( 'mxat' ); $uid = get_current_user_id(); $sel = array_map( 'sanitize_key', (array) json_decode( wp_unslash( (string) ( $_POST['sel'] ?? '[]' ) ), true ) );
	$plan = mxat_plan_bauen( $sel, (int) ( $_POST['n'] ?? 1 ), sanitize_key( (string) ( $_POST['bolt'] ?? '' ) ), ! empty( $_POST['ruhig'] ) ); if ( ! $plan ) { wp_send_json_error(); }
	delete_user_meta( $uid, 'mxat_plan_d' ); update_user_meta( $uid, 'mxat_plan', $plan ); wp_send_json_success();
} );
add_action( 'admin_post_mxat_plan_detail', function () {
	if ( ! is_user_logged_in() ) { wp_send_json_error(); }
	check_admin_referer( 'mxat' ); $uid = get_current_user_id(); $wr = (string) ( $_POST['w'] ?? '' );
	if ( 'r' === $wr ) { // persönlicher Atemplan aus Ruhepol (aktuelle Woche)
		if ( ! function_exists( 'mxst_daten' ) || ! function_exists( 'mxst_atem_vorschlag' ) ) { wp_send_json_error(); }
		$d = mxst_daten( $uid ); $ak = max( 1, min( 4, (int) mxst_woche_nr( $d ) ) ); $pl = mxst_atem_vorschlag( (array) ( $d['f'] ?? array() ), $ak, $uid ); if ( ! $pl ) { $pl = mxat_detail_plan( $uid, $ak ); }
		if ( ! $pl ) { wp_send_json_error(); }
		delete_user_meta( $uid, 'mxat_plan_d' ); update_user_meta( $uid, 'mxat_plan', $pl ); wp_send_json_success();
	}
	$w = (int) $wr; if ( $w < 1 || $w > 4 ) { wp_send_json_error(); }
	delete_user_meta( $uid, 'mxat_plan_d' ); update_user_meta( $uid, 'mxat_plan', mxat_detail_plan( $uid, $w ) ); wp_send_json_success();
} );
function mxat_plan_uebersicht( $uid ) {
	$plan = mxat_plan( $uid ); if ( ! $plan ) { return '<p class="mxk-small">Noch kein Plan gespeichert.</p>'; }
	$pr = mxat_prog(); $sl = mxat_slots(); $heute = (int) wp_date( 'N' ); $pd = mxat_plan_dauer( $uid ); $eig = mxat_plan_eigen( $uid ); $h = '<div class="mxat-wp" role="table"><div class="mxat-wk0" role="row"><span></span>';
	foreach ( $sl as $k => $nm ) { $h .= '<span role="columnheader">' . esc_html( $nm ) . '</span>'; }
	$h .= '</div>';
	foreach ( mxat_tage() as $d => $dn ) {
		$h .= '<div class="mxat-wz' . ( $d === $heute ? ' heute' : '' ) . '" role="row"><b role="rowheader">' . esc_html( $dn ) . ( $d === $heute ? '<em>heute</em>' : '' ) . '</b>';
		foreach ( $sl as $k => $nm ) {
			if ( ! empty( $plan[ $d ][ $k ] ) && isset( $pr[ $plan[ $d ][ $k ] ] ) ) { $h .= '<span class="c" role="cell" data-l="' . esc_attr( $nm ) . '">' . esc_html( $pr[ $plan[ $d ][ $k ] ][0] ) . ( isset( $pd[ $d ][ $k ] ) && ( $eig[ $d ][ $k ] ?? '' ) === $plan[ $d ][ $k ] ? ' <small>' . esc_html( mxat_dauer_text( $pd[ $d ][ $k ] ) ) . '</small>' : '' ) . '</span>'; }
			else { $h .= '<span class="c leer" role="cell" data-l="' . esc_attr( $nm ) . '">–</span>'; }
		}
		$h .= '</div>';
	}
	return $h . '</div>';
}
add_action( 'admin_post_mxat_modus', function () {
	if ( ! is_user_logged_in() ) { wp_send_json_error(); }
	check_admin_referer( 'mxat' ); $uid = get_current_user_id(); $m = 'neu' === ( $_POST['m'] ?? '' ) ? 'neu' : 'behalten';
	update_user_meta( $uid, 'mxat_modus', $m ); update_user_meta( $uid, 'mxat_quelle_w', wp_date( 'o-W' ) ); wp_send_json_success();
} );
function mxat_modus_html( $uid ) {
	$m = mxat_modus( $uid ); $h = '<div class="mxat-bx" style="background:#fff7e0;border-color:#c9a24a"><b style="color:#8a6a1a">&#128260; Wie soll dein Wochenplan laufen?</b><div class="mxat-chips" style="margin-top:8px">';
	foreach ( array( 'behalten' => array( 'Plan behalten', 'Dein Plan bleibt, bis du ihn änderst.' ), 'neu' => array( 'Jede Woche neu', 'Zu Beginn jeder Woche wirst du nach einem neuen Plan gefragt.' ) ) as $k => $x ) { $h .= '<button type="button" class="mxat-chip' . ( $k === $m ? ' on' : '' ) . '" data-mxm="' . $k . '" aria-pressed="' . ( $k === $m ? 'true' : 'false' ) . '" title="' . esc_attr( $x[1] ) . '">' . esc_html( $x[0] ) . '</button>'; }
	return $h . '</div><p class="mxk-small" style="margin:8px 0 0">Plan behalten: Dein Plan bleibt, bis du ihn änderst. Jede Woche neu: Du wirst zu Wochenbeginn gefragt, ob du ihn behalten oder neu zusammenstellen möchtest.</p></div>';
}
// Auswahl der Quelle (Eigener Plan, Ruhepol-Plan, Beides) als farbiger Bereich; $frage = wöchentliche Rückfrage
function mxat_quelle_html( $uid, $frage = false ) {
	if ( ! mxat_ruhe_plan( $uid ) ) { return ''; }
	$q = mxat_quelle( $uid ); $o = array( 'eigen' => array( '&#9997;&#65039; Eigener Plan', 'Nur dein selbst gebauter Plan.' ), 'ruhepol' => array( '&#128309; Ruhepol-Plan', 'Der Atemplan deiner aktuellen Ruhepol-Woche.' ), 'beide' => array( '&#129309; Beides', 'Dein Plan, und Ruhepol füllt die freien Zeiten.' ) );
	$h = '<div class="mxat-bx" style="background:#eaf0ff;border-color:#3a5bd0"><b style="color:#3a5bd0">' . ( $frage ? '&#128197; Neue Woche: Welchen Atemplan möchtest du?' : '&#128229; Welcher Plan gilt für dich?' ) . '</b><div class="mxat-chips" style="margin-top:8px">';
	foreach ( $o as $k => $x ) { $h .= '<button type="button" class="mxat-chip' . ( ! $frage && $k === $q ? ' on' : '' ) . '" data-mxq="' . esc_attr( $k ) . '" aria-pressed="' . ( ! $frage && $k === $q ? 'true' : 'false' ) . '" title="' . esc_attr( $x[1] ) . '">' . $x[0] . '</button>'; }
	return $h . '</div><p class="mxk-small" style="margin:8px 0 0">Eigener Plan: nur deiner. Ruhepol-Plan: der aktuelle Atemplan aus Ruhepol. Beides: dein Plan, Ruhepol ergänzt die freien Zeiten. Du wirst jede Woche neu gefragt.</p></div>';
}
add_action( 'admin_post_mxat_quelle', function () {
	if ( ! is_user_logged_in() ) { wp_send_json_error(); }
	check_admin_referer( 'mxat' ); $uid = get_current_user_id(); $q = sanitize_key( (string) ( $_POST['q'] ?? '' ) ); if ( ! in_array( $q, array( 'eigen', 'ruhepol', 'beide' ), true ) ) { wp_send_json_error(); }
	update_user_meta( $uid, 'mxat_quelle', $q ); update_user_meta( $uid, 'mxat_quelle_w', wp_date( 'o-W' ) ); wp_send_json_success();
} );
// Bereich "Atemplan vorschlagen lassen": Übungen antippen, wie oft am Tag, Plan wird verteilt
// Die Atemübungen nach Kategorien (dieselben vier Ziele wie beim Plan-Vorschlag, dazu Messen): Name => Liste der Übungen. Was nirgends steht, landet unter „Weitere“.
function mxat_kategorien() {
	$k = array( 'Entspannen' => array( 's46', 's483', 'box', 'herz', 'e478', 'summen' ), 'Aktivierung' => array( 'aktiv', 'zwerch', 'wechsel' ), 'CO2-Toleranz' => array( 's48', 'stufen', 'stufen2', 'stufen3', 'co2' ), 'Stressresilienz' => array( 'resi', 'sofort' ), 'Messen' => array( 'bolt' ) );
	$pr = mxat_prog(); $o = array(); $da = array();
	foreach ( $k as $n => $l ) { $l = array_values( array_filter( $l, function ( $x ) use ( $pr ) { return isset( $pr[ $x ] ); } ) ); if ( $l ) { $o[ $n ] = $l; $da = array_merge( $da, $l ); } }
	$rest = array_values( array_diff( array_keys( $pr ), $da ) ); if ( $rest ) { $o['Weitere'] = $rest; }
	return $o;
}
function mxat_vorschlag_html() {
	$pr = mxat_prog(); $h = '<div class="mxat-bx" style="background:#eefbf3;border-color:#2f9e5f"><b style="color:#2f9e5f">&#10024; Atemplan vorschlagen lassen</b><p class="mxk-small" style="margin:4px 0 6px"><b>1. Was ist dir wichtig?</b> Wähle ein Ziel oder mehrere, auch alle.</p><div class="mxat-chips"><button type="button" class="mxat-chip" data-mxf="ruhe" aria-pressed="false">&#128154; Entspannen</button><button type="button" class="mxat-chip" data-mxf="aktiv" aria-pressed="false">&#9728;&#65039; Aktivierung</button><button type="button" class="mxat-chip" data-mxf="co2" aria-pressed="false">&#128168; CO2-Toleranz</button><button type="button" class="mxat-chip" data-mxf="stress" aria-pressed="false">&#128737;&#65039; Stressresilienz</button></div><div class="mxat-chips" style="margin-top:8px"><button type="button" class="mxat-chip" id="mxat-ruhig" aria-pressed="false">&#127769; Abends immer entspannen</button></div><p class="mxk-small" style="margin:12px 0 8px"><b>2. Welche Übungen sollen drin sein?</b> Die Übungen deines Fokus sind schon markiert, du kannst sie ändern. Tippe die Übungen an. Anstrengende Übungen mit Atem anhalten werden nie an Folgetagen gesetzt.</p><div class="mxat-chips">';
	$erst = true;
	foreach ( mxat_kategorien() as $kn => $kl ) {
		$kl = array_values( array_diff( $kl, array( 'bolt' ) ) ); if ( ! $kl ) { continue; }
		$h .= ( $erst ? '' : '</div><div class="mxat-chips">' ) . '<span class="mxat-kat">' . esc_html( $kn ) . '</span>'; $erst = false;
		foreach ( $kl as $k ) { $x = $pr[ $k ]; $h .= '<button type="button" class="mxat-chip' . ( $x[2] ? ' hart' : '' ) . '" data-mxsel="' . esc_attr( $k ) . '" aria-pressed="false">' . esc_html( preg_replace( '/:.*$/', '', $x[0] ) ) . '</button>'; }
	}
	$h .= '</div><p class="mxk-small" style="margin:10px 0 4px"><b>3. BOLT-Messung dazu?</b> Sie kann täglich zu einer festen Tageszeit dabei sein, zusätzlich zu den Übungen.</p><div class="mxat-chips"><button type="button" class="mxat-chip on" data-mxb="" aria-pressed="true">Ohne BOLT</button><button type="button" class="mxat-chip" data-mxb="m" aria-pressed="false">BOLT morgens</button><button type="button" class="mxat-chip" data-mxb="mi" aria-pressed="false">BOLT mittags</button><button type="button" class="mxat-chip" data-mxb="a" aria-pressed="false">BOLT abends</button></div>'
		. '<p class="mxk-small" style="margin:10px 0 4px"><b>4. Wie viele Übungen pro Tag?</b> (zusätzlich zu BOLT, mit BOLT höchstens 2)</p><div class="mxat-chips" id="mxat-oft"><button type="button" class="mxat-chip on" data-mxn="1" aria-pressed="true">1 Übung</button><button type="button" class="mxat-chip" data-mxn="2" aria-pressed="false">2 Übungen</button><button type="button" class="mxat-chip" data-mxn="3" aria-pressed="false" id="mxat-n3">3 Übungen</button></div>'
		. '<p style="margin:12px 0 0"><button type="button" class="mxk-btn" id="mxat-vorschlag" style="width:100%">Plan vorschlagen und verteilen</button></p><p class="mxk-small" id="mxat-vorschlag-m" style="margin:6px 0 0"></p></div>';
	return $h;
}
function mxat_plan_leer_hinweis( $wp ) { return $wp ? '' : '<p class="mxk-small">Noch kein Plan. Tippe bei einem Tag auf &#9999;&#65039; und wähle deine Übungen, oder lass dir einen Plan vorschlagen.</p>'; }
function mxat_plan_html( $uid ) {
	$plan = mxat_plan_eigen( $uid ); $pr = mxat_prog(); $sl = mxat_slots();
	$kat = mxat_kategorien();
	$opt = function ( $sel ) use ( $pr, $kat ) { $o = '<option value="">–</option>'; foreach ( $kat as $kn => $kl ) { $o .= '<optgroup label="' . esc_attr( $kn ) . '">'; foreach ( $kl as $k ) { $o .= '<option value="' . esc_attr( $k ) . '"' . ( $sel === $k ? ' selected' : '' ) . '>' . esc_html( $pr[ $k ][0] ) . '</option>'; } $o .= '</optgroup>'; } return $o; }; // nach Kategorien
	$pd = mxat_plan_dauer( $uid ); $dsel = function ( $v, $attr ) { $o = '<select class="mxat-ds" ' . $attr . ' aria-label="Dauer"><option value="">Dauer: Standard</option>'; foreach ( array( 3 => '3 Min.', 5 => '5 Min.', 10 => '10 Min.', 0 => 'Frei üben' ) as $m => $t ) { $o .= '<option value="' . $m . '"' . ( null !== $v && (int) $v === $m ? ' selected' : '' ) . '>' . $t . '</option>'; } return $o . '</select>'; };
	$wp = mxat_plan( $uid ); $heute = (int) wp_date( 'N' ); $eig = $plan;
	$h = '<div class="mxk-card"><h3>&#128197; Mein Wochenplan</h3><div class="mxat-wtop"><button type="button" class="mxat-ed" id="mxat-ed-alle" aria-expanded="false">&#9999;&#65039; Alle Tage ändern</button></div>'
		. '<div class="mxat-alle" id="mxat-alle" hidden><b>&#9889; Für alle 7 Tage auf einmal</b><small>Die Auswahl gilt sofort für jeden Tag. Danach speichern.</small>';
	foreach ( $sl as $k => $nm ) { $h .= '<div class="mxat-pr"><span>' . esc_html( $nm ) . '</span><select id="mxat-all-' . esc_attr( $k ) . '" data-mxatall="' . esc_attr( $k ) . '" aria-label="' . esc_attr( $nm ) . '">' . $opt( '' ) . '</select>' . $dsel( null, 'data-mxatalld="' . esc_attr( $k ) . '"' ) . '</div>'; }
	$h .= '<div class="mxat-eb"><button type="button" class="mxk-btn" data-mxsave="1">Für alle Tage speichern</button><button type="button" class="mxat-del" data-mxcancel="1">Abbrechen</button></div></div>'
		. '<div class="mxat-wp" role="table"><div class="mxat-wk0" role="row"><span></span>';
	foreach ( $sl as $k => $nm ) { $h .= '<span role="columnheader">' . esc_html( $nm ) . '</span>'; }
	$h .= '<span class="ed"></span></div>';
	foreach ( mxat_tage() as $d => $dn ) {
		$h .= '<div class="mxat-wz' . ( $d === $heute ? ' heute' : '' ) . '" role="row" data-tag="' . (int) $d . '"><b role="rowheader">' . esc_html( $dn ) . ( $d === $heute ? '<em>heute</em>' : '' ) . '</b>';
		foreach ( $sl as $k => $nm ) {
			if ( ! empty( $wp[ $d ][ $k ] ) && isset( $pr[ $wp[ $d ][ $k ] ] ) ) { $h .= '<span class="c" role="cell" data-l="' . esc_attr( $nm ) . '">' . esc_html( $pr[ $wp[ $d ][ $k ] ][0] ) . ( isset( $pd[ $d ][ $k ] ) && ( $eig[ $d ][ $k ] ?? '' ) === $wp[ $d ][ $k ] ? ' <small>' . esc_html( mxat_dauer_text( $pd[ $d ][ $k ] ) ) . '</small>' : '' ) . '</span>'; }
			else { $h .= '<span class="c leer" role="cell" data-l="' . esc_attr( $nm ) . '">–</span>'; }
		}
		$h .= '<span class="ed"><button type="button" class="mxat-ed" data-mxed="' . (int) $d . '" aria-label="' . esc_attr( $dn . ' ändern' ) . '" aria-expanded="false">&#9999;&#65039;<span> Ändern</span></button></span>'
			. '<div class="mxat-ep" hidden>';
		foreach ( $sl as $k => $nm ) { $h .= '<div class="mxat-pr"><span>' . esc_html( $nm ) . '</span><select data-mxatp="' . (int) $d . '-' . esc_attr( $k ) . '" aria-label="' . esc_attr( $dn . ' ' . $nm ) . '">' . $opt( (string) ( $plan[ $d ][ $k ] ?? '' ) ) . '</select>' . $dsel( $pd[ $d ][ $k ] ?? null, 'data-mxatd="' . (int) $d . '-' . esc_attr( $k ) . '"' ) . '</div>'; }
		$h .= '<div class="mxat-eb"><button type="button" class="mxk-btn" data-mxsave="1">Speichern</button><button type="button" class="mxat-del" data-mxcancel="1">Abbrechen</button></div></div></div>';
	}
	$h .= '</div><p class="mxk-small" id="mxat-plan-m" style="margin:6px 0 0"></p><p style="margin:6px 0 0;text-align:right"><button type="button" class="mxat-del" id="mxat-plan-del">Plan löschen und neu beginnen</button></p><button type="button" id="mxat-plan-save" hidden>Speichern</button>'
		. mxat_plan_leer_hinweis( $wp ) . mxat_modus_html( $uid ) . mxat_quelle_html( $uid )
		. '<details class="mxat-wk"><summary><i>&#10024;</i><span><b>Plan vorschlagen lassen</b><small>Wähle dein Ziel, wir verteilen die Übungen.</small></span></summary>' . mxat_vorschlag_html() . '</details>';
	return $h . '</div>';
}
add_action( 'admin_post_mxat_ergebnis', function () {
	if ( ! is_user_logged_in() ) { wp_send_json_error(); }
	check_admin_referer( 'mxat' ); global $wpdb; $uid = get_current_user_id(); $p = sanitize_key( $_POST['prog'] ?? '' );
	if ( ! isset( mxat_prog()[ $p ] ) ) { wp_send_json_error(); }
	$hold = max( 0, min( 900, (int) ( $_POST['hold'] ?? 0 ) ) ); $dauer = max( 0, min( 7200, (int) ( $_POST['dauer'] ?? 0 ) ) );
	$best = (int) get_user_meta( $uid, 'mxat_best_' . $p, true ); if ( $hold > $best ) { $best = $hold; update_user_meta( $uid, 'mxat_best_' . $p, $best ); }
	if ( 'bolt' === $p && $hold >= 1 ) { $bl = mxat_bolt( $uid ); $bl[] = array( 'ts' => time(), 'v' => min( 300, $hold ) ); update_user_meta( $uid, 'mxat_bolt', array_slice( $bl, -200 ) ); }
	if ( in_array( $p, array( 'stufen', 'stufen2', 'stufen3' ), true ) && isset( $_POST['sn'] ) ) {
		$sn = max( 0, min( 40, (int) $_POST['sn'] ) ); $sg = max( 0, min( $sn, (int) ( $_POST['sg'] ?? 0 ) ) );
		if ( $sn > 0 ) { $sd = mxat_stufen_daten( $uid ); if ( $sg >= 0.8 * $sn ) { $sd['n'][ $p ] = (int) $sd['n'][ $p ] + 1; } $sd['last'][ $p ] = array( 'ts' => time(), 'sg' => $sg, 'sn' => $sn ); update_user_meta( $uid, 'mxat_stufen', $sd ); }
	}
	$gesp = false; $grund = $dauer < 30 ? 'kurz' : 'zaehler';
	if ( $dauer >= 30 && function_exists( 'mxz_c' ) && mxz_c( 'atem' ) ) {
		$titel = mxat_prog()[ $p ][0] ?? $p;
		$wpdb->insert( mxz_t(), array( 'user_id' => $uid, 'zaehler' => 'atem', 'tag' => current_time( 'Y-m-d' ), 'zeit' => current_time( 'mysql' ), 'art' => 'a', 'wert' => max( 1, (int) round( $dauer / 60 ) ), 'notiz' => $titel ) ); $gesp = true;
	}
	wp_send_json_success( array( 'best' => $best, 'saved' => $gesp, 'grund' => $gesp ? '' : $grund, 'heute' => $gesp ? mxat_heute_html( $uid ) : '', 'empf' => mxat_stufen_empf( $uid ) ) );
} );
add_action( 'admin_post_mxat_plan', function () {
	if ( ! is_user_logged_in() ) { wp_send_json_error(); }
	check_admin_referer( 'mxat' ); $uid = get_current_user_id(); $j = json_decode( (string) wp_unslash( $_POST['plan'] ?? '{}' ), true ); $j = is_array( $j ) ? $j : array(); $pr = mxat_prog(); $neu = array();
	foreach ( mxat_tage() as $d => $dn ) { foreach ( mxat_slots() as $k => $nm ) { $v = (string) ( $j[ $d ][ $k ] ?? '' ); if ( '' !== $v && isset( $pr[ $v ] ) ) { $neu[ $d ][ $k ] = $v; } } }
	$dj = json_decode( (string) wp_unslash( $_POST['dauer'] ?? '{}' ), true ); $dj = is_array( $dj ) ? $dj : array(); $dn2 = array();
	foreach ( $neu as $d => $x ) { foreach ( $x as $k => $v ) { if ( in_array( $v, mxat_dauer_progs(), true ) && isset( $dj[ $d ][ $k ] ) && '' !== (string) $dj[ $d ][ $k ] && in_array( (int) $dj[ $d ][ $k ], array( 0, 3, 5, 10 ), true ) ) { $dn2[ $d ][ $k ] = (int) $dj[ $d ][ $k ]; } } }
	update_user_meta( $uid, 'mxat_plan_d', $dn2 ); update_user_meta( $uid, 'mxat_plan', $neu ); wp_send_json_success();
} );

function mxat_html( $uid ) {
	$css = '.mxat-g{border:1px solid;border-radius:20px;padding:12px 12px 14px;margin:0!important}.mxat-g>summary{cursor:pointer;list-style:none;display:flex;flex-direction:column;gap:2px;padding:2px 4px 10px;position:relative}.mxat-g>summary::-webkit-details-marker{display:none}.mxat-g>summary::after{content:"\\25B4";position:absolute;right:6px;top:2px;font-size:16px}.mxat-g:not([open])>summary::after{content:"\\25BE"}.mxat-g:not([open])>summary{padding-bottom:2px}.mxat-g>summary b{font-size:1.08rem}.mxat-g>summary small{color:#5a567a;font-size:.8rem}.mxat-tg{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;align-items:stretch}@media(min-width:720px){.mxat-tg{grid-template-columns:repeat(3,minmax(0,1fr))}}.mxat-t{display:flex;flex-direction:column;background:#fff;border-radius:16px;padding:12px;box-shadow:0 1px 4px rgba(40,20,110,.08);color:#14112b;min-width:0}.mxat-tk{display:flex;align-items:center;gap:8px}.mxat-tk i{font-style:normal;font-size:22px}.mxat-tk b{font-size:.98rem;line-height:1.2}.mxat-t.auf{grid-column:1/-1}.mxat-tg:not(:has(.auf)){grid-auto-rows:1fr}.mxat-tk{min-height:2.4em}@media(max-width:719px){.mxat-tk{min-height:4.1em}.mxat-tt{min-height:5.2em}}.mxat-tt{flex:1 1 auto;min-height:4.1em;margin:6px 0 4px!important;font-size:.84rem;line-height:1.35;color:#3d3860}.mxat-tm select{width:100%;max-width:100%;padding:5px 6px;border-radius:10px;border:1px solid #d9d2f5;background:#faf9ff;color:#2a1670;font-size:.8rem;font-weight:700}.mxat-tm label{margin-right:8px;white-space:nowrap;cursor:pointer}.mxat-tm input{margin:0 3px 0 0;vertical-align:-1px}.mxat-tm{font-size:.74rem;font-weight:700;color:#5b34d1;margin:0 0 2px}.mxat-t .mxat-opt{font-size:12.5px;margin:4px 0 0}.mxat-t .mxat-opt label{margin-right:8px;white-space:nowrap}.mxat-t .mxat-go2{padding:9px 6px;font-size:14px;margin:8px 0 0!important}.mxat-ib{display:block;width:100%;margin:6px 0 0;padding:4px;border:0;background:none;color:#5b34d1;font-size:.8rem;font-weight:700;cursor:pointer;text-align:center}.mxat-tp{margin:6px 0 0;padding-top:6px;border-top:1px solid #eee9fb}.mxat-tp p{margin:0 0 6px!important}.mxat-wahl{display:grid;gap:12px}.mxat-wahl .mxk-card{margin:0!important}.mxat-wahl h3{margin:0 0 6px!important}.mxat-bs{margin:0 0 12px!important;line-height:1.5}.mxat-go2{display:block;width:100%;text-align:center;margin:0 0 10px!important}.mxat-bolt>summary{cursor:pointer;font-weight:700;font-size:1.17rem;list-style:none}.mxat-bolt>summary::-webkit-details-marker{display:none}.mxat-bolt>summary::after{content:"\\25BE";float:right;color:#5b34d1}.mxat-bolt[open]>summary::after{content:"\\25B4"}.mxat-bolt>summary{margin:0 0 8px}'
	. '.mxat-buehne{display:none;text-align:center;padding:22px 14px 18px;border-radius:24px;background:radial-gradient(420px 220px at 50% 25%,rgba(124,77,255,.4),transparent 70%),#0b0720;color:#fff;border:1px solid rgba(255,255,255,.14)}'
	. '.mxat-buehne.an{display:block}.mxat-name{margin:0 0 4px;font-size:14px;color:#bdb5f0}'
	. '.mxat-ballwrap{position:relative;width:min(78vw,300px);height:min(78vw,300px);margin:12px auto}'
	. '.mxat-ball{position:absolute;inset:0;border-radius:50%;background:radial-gradient(circle at 35% 30%,#c9b8ff,#7c4dff 55%,#3a22a8);box-shadow:0 0 60px rgba(124,77,255,.55);transform:scale(.5);transition:transform 4s ease-in-out}'
	. '.mxat-mitte{position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;pointer-events:none}'
	. '.mxat-wort{font-size:24px;font-weight:700;color:#fff}.mxat-zahl{font-size:46px;font-weight:800;line-height:1.1;color:#fff}'
	. '.mxat-info{min-height:1.5em;margin:6px 0 14px;font-size:15px;color:#e6e1ff}'
	. '.mxat-btn{display:inline-block;margin:4px;padding:13px 22px;border-radius:14px;border:0;font-size:16px;font-weight:700;cursor:pointer;background:linear-gradient(180deg,#7c4dff,#4b2fd0);color:#fff}.mxat-btn.zw{background:rgba(255,255,255,.14)}'
	. '.mxat-erg{display:none;margin-top:14px;padding:14px;border-radius:16px;background:rgba(255,255,255,.1);font-size:15px;line-height:1.5}.mxat-erg.an{display:block}'
	. '.mxat-t .mxat-tdl{display:flex!important;flex-direction:column;align-items:stretch;gap:4px;width:100%;min-width:0;margin:8px 0 0;font-size:.8rem;font-weight:700;color:#3d3860}.mxat-t .mxat-tdl span{display:block;color:#3d3860}.mxat-t .mxat-tdl select.mxat-td{display:block;box-sizing:border-box;width:100%!important;max-width:100%!important;min-width:0;height:auto;padding:8px 10px;margin:0;border-radius:10px;border:1px solid #d9d2f5;background:#faf9ff;color:#2a1670;font-size:.9rem;font-weight:700;text-overflow:ellipsis}'
	. '.mxat-buehne label,.mxat-buehne #mxat-dw,.mxat-buehne #mxat-dw b,.mxat-buehne .mxat-erg,.mxat-buehne .mxat-erg *{color:#fff!important;opacity:1!important}.mxat-buehne #mxat-dw label{background:rgba(255,255,255,.08);border-color:rgba(255,255,255,.55)!important;font-weight:600}.mxat-buehne #mxat-dw label:has(input:checked){background:rgba(167,139,250,.38);border-color:#fff!important}.mxat-buehne input[type=radio]{accent-color:#c4b5fd}'
	. '.mxat-bx{margin:12px 0;padding:12px;border:2px solid;border-radius:14px}.mxat-chips{display:flex;flex-wrap:wrap;gap:6px}.mxat-chips+.mxat-chips{margin-top:10px}.mxat-kat{flex:0 0 100%;font-size:12.5px;font-weight:800;letter-spacing:.04em;text-transform:uppercase;color:#2f7f55}.mxat-chip{padding:8px 12px;border-radius:999px;border:1.5px solid #bfe3cf;background:#fff;color:#14112b;font-size:14px;font-weight:600;cursor:pointer;min-height:40px}.mxat-chip.hart{border-color:#f3d9b0}.mxat-chip.on{background:#2f9e5f;border-color:#2f9e5f;color:#fff}.mxat-bk{margin:12px 0 0;padding:10px 12px;background:#f3efff;border-left:4px solid #7c4dff;border-radius:8px;line-height:1.5;font-size:14px}.mxat-warn{margin:10px 0 0!important;padding:0;background:none;color:#7a7399;font-size:12.5px}.mxat-wozu{margin:2px 0 0}.mxat-wozu summary{cursor:pointer;font-weight:700;color:#5b34d1;font-size:.9rem}.mxat-wozu p{margin:6px 0 0!important}.mxat-opt{margin:0 0 12px;font-size:14px}.mxat-opt label{margin-right:14px}.mxat-bars{display:flex;align-items:flex-end;gap:4px;min-height:110px;margin:6px 0 0}.mxat-bars>div{flex:1 1 0;min-width:0;display:flex;flex-direction:column;align-items:center;justify-content:flex-end;font-size:11px}.mxat-bars b{font-size:12px;color:#14112b}.mxat-bars i{display:block;width:70%;max-width:26px;border-radius:6px 6px 2px 2px;background:linear-gradient(180deg,#8a63ff,#5b34d1);margin:2px 0}.mxat-bars span{color:#6b6490;font-size:10px;white-space:nowrap}.mxat-kt{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px;margin:12px 0}.mxat-kt button{border:1px solid #d9d2f5;background:#f5f3fb;color:#2a1670;border-radius:16px;padding:12px 4px;font-size:13px;font-weight:700;cursor:pointer;display:flex;flex-direction:column;align-items:center;gap:4px}.mxat-kt button i{font-style:normal;font-size:20px}.mxat-kt button.on{background:#e6defb;border-color:#7c4dff}.mxat-pan{margin:0 0 12px}.mxat-pan .mxk-card{margin:0!important}.mxat-uv>div{display:flex;gap:10px;padding:8px 10px;border-radius:12px;margin:0 0 4px;font-size:14px;line-height:1.4}.mxat-uv>div.heute{background:#e6defb}.mxat-uv>div>b{flex:0 0 24px}.mxat-uv span{color:#6b6490}.mxat-pz{display:flex;align-items:center;gap:8px;margin:0 0 6px}.mxat-pz>span{flex:0 0 74px;font-size:14px}.mxat-pz select{flex:1 1 auto;min-width:0;max-width:100%}';
	$h = '<style>' . $css . '</style><div class="mxat" id="mxat" data-url="' . esc_url( admin_url( 'admin-post.php' ) ) . '" data-nonce="' . esc_attr( wp_create_nonce( 'mxat' ) ) . '" data-bolt="' . (int) ( ( $bl0 = mxat_bolt( $uid ) ) ? end( $bl0 )['v'] : 0 ) . '">';
	$h .= '<div id="mxat-start">' . mxat_heute_html( $uid ) . '@@TILES@@<div class="mxat-wahl">';
	$wahl = ''; $boltkarte = ''; $kacheln = array();
	foreach ( mxat_prog() as $k => $p ) {
		$best = (int) get_user_meta( $uid, 'mxat_best_' . $k, true );
		$rek = 'bolt' === $k ? ( ( $bl = mxat_bolt( $uid ) ) ? ' Letzte Messung: <b>' . (int) end( $bl )['v'] . ' Sekunden</b>.' : '' ) : ( $p[2] && $best ? ' Dein Rekord: <b>' . $best . ' Sekunden</b>.' : '' );
		$dauer = 'herz' === $k ? '<p class="mxat-opt"><b>Dauer:</b> <label><input type="radio" name="mxat-dauer" value="5" checked> 5 Minuten</label><label><input type="radio" name="mxat-dauer" value="10"> 10 Minuten</label><label style="display:inline-flex;align-items:center;gap:6px;min-height:44px;margin:0 6px;padding:0 14px;border:1px solid rgba(255,255,255,.4);border-radius:99px;cursor:pointer"><input type="radio" name="mxat-dauer" value="0"> Ohne Timer (frei)</label></p>' : '';
		$kern = $dauer . '<p class="mxk-small mxat-bs">' . esc_html( $p[1] ) . $rek . '</p>'
			. '<button type="button" class="mxk-btn mxat-go2" data-mxat="' . esc_attr( $k ) . '" data-info="' . esc_attr( $p[1] ) . '">Zur Übung</button>'
			. '<details class="mxat-wozu"><summary>Wozu ist das? Was bewirkt es?</summary><p class="mxk-small">' . esc_html( $p[3] ) . '</p></details>'
			. ( $p[2] ? '<p class="mxk-small mxat-warn">&#127807; Der Atem wird angehalten. Wird dir schwindelig oder unwohl, hör bitte auf und atme ruhig normal weiter.</p>' : '' );
		if ( 'bolt' === $k ) { $boltkarte = '<div class="mxk-card"><h3>' . esc_html( $p[0] ) . '</h3>' . $kern . mxat_bolt_kurz( $uid ) . '</div>'; }
		else {
			$kz = array(
				's46' => array( '&#127754;', '4 s ein, 6 s aus. Beruhigt und erdet.', '3, 5, 10 Min. oder ohne Timer' ), 's483' => array( '&#127769;', '4 s ein, 8 s aus, 3 s Pause. Tiefe Entspannung.', '3, 5, 10 Min. oder ohne Timer' ),
				'herz' => array( '&#128151;', '5,5 s ein und aus. Beruhigt Herz und Nervensystem.', '3, 5, 10 Min. oder ohne Timer' ), 'resi' => array( '&#128737;&#65039;', 'Kleiner Stressreiz, dann schnelle Erholung.', 'ca. 8 Min.' ),
				's48' => array( '&#127788;&#65039;', '3 Runden: sanft atmen, Atempause, erholen.', 'ca. 10 Min.' ), 'stufen' => array( '&#129692;', '8 Stufen, anhalten nach deinem BOLT.', 'ca. 7 bis 10 Min.' ),
				'stufen2' => array( '&#129692;', '10 kleine Stufen, anhalten nach deinem BOLT.', 'ca. 10 bis 14 Min.' ), 'stufen3' => array( '&#128257;', 'Jede Stufe zweimal, anhalten nach deinem BOLT.', 'ca. 17 bis 22 Min.' ),
				'co2' => array( '&#128200;', '6 Runden, die Erholung wird kürzer.', 'ca. ' . mxat_co2_min( $uid ) . ' Min.' ),
				'sofort' => array( '&#9889;', 'Doppelter Seufzer-Atem. Senkt akuten Stress schnell.', 'ca. 1 Min.' ), 'aktiv' => array( '&#9728;&#65039;', 'Sanft wach werden: 3 Runden zügig atmen.', 'ca. 3 Min.' ),
				'box' => array( '&#128306;', '4 s ein, halten, aus, halten. Macht ruhig und klar.', '3, 5, 10 Min. oder ohne Timer' ), 'zwerch' => array( '&#127880;', 'Bauchatmung lernen, die Basis für alles.', '3, 5, 10 Min. oder ohne Timer' ), 'wechsel' => array( '&#9775;&#65039;', 'Links und rechts im Wechsel. Gleicht aus.', '3, 5, 10 Min. oder ohne Timer' ),
				'e478' => array( '&#128564;', '4 s ein, 7 s halten, 8 s aus. Zum Einschlafen.', '3, 5, 10 Min. oder ohne Timer' ), 'summen' => array( '&#128029;', 'Beim Ausatmen summen. Beruhigt sofort.', '3, 5, 10 Min. oder ohne Timer' ),
			);
			$z = $kz[ $k ] ?? array( '&#127807;', '', '' ); $meta = $z[2] . ( $p[2] && $best ? ' · Rekord ' . $best . ' s' : '' );
			$kacheln[ $k ] = '<div class="mxat-t"><div class="mxat-tk"><i>' . $z[0] . '</i><b>' . esc_html( $p[0] ) . '</b></div><p class="mxat-tt">' . esc_html( $z[1] ) . '</p><div class="mxat-tm">' . esc_html( $meta ) . '</div>'
				. ( in_array( $k, mxat_dauer_progs(), true ) ? '<label class="mxat-tdl"><span>Dauer</span><select class="mxat-td" aria-label="Dauer wählen">' . implode( '', array_map( function ( $m, $t ) use ( $k ) { $std = in_array( $k, array( 'herz', 's46', 's483' ), true ) ? 5 : 3; return '<option value="' . $m . '"' . ( $m === $std ? ' selected' : '' ) . '>' . $t . '</option>'; }, array( 3, 5, 10, 0 ), array( '3 Minuten', '5 Minuten', '10 Minuten', 'Ohne Timer (frei)' ) ) ) . '</select></label>' : '' )
				. '<button type="button" class="mxk-btn mxat-go2" data-mxat="' . esc_attr( $k ) . '" data-info="' . esc_attr( $p[1] ) . '">Zur Übung</button>'
				. '<button type="button" class="mxat-ib" aria-expanded="false" aria-label="Mehr Informationen zu ' . esc_attr( $p[0] ) . '">&#9432; Mehr</button>'
				. '<div class="mxat-tp" hidden><p class="mxk-small mxat-bs">' . esc_html( $p[1] ) . $rek . '</p><p class="mxk-small"><b>Wozu ist das?</b> ' . esc_html( $p[3] ) . '</p>'
				. ( $p[2] ? '<p class="mxk-small mxat-warn">&#127807; Der Atem wird angehalten. Wird dir schwindelig oder unwohl, hör bitte auf und atme ruhig normal weiter.</p>' : '' ) . '</div></div>';
		}
	}
	$emp = mxat_stufen_empf( $uid ); $niv = array( 'stufen' => 'Einstieg', 'stufen2' => 'Aufbau', 'stufen3' => 'Intensiv' ); $opts = '';
	foreach ( $niv as $nk => $nn ) { $opts .= '<option value="' . $nk . '"' . ( $nk === $emp ? ' selected' : '' ) . '>' . $nn . ( $nk === $emp ? ' &#9733;' : '' ) . '</option>'; }
	$sinfo = ''; foreach ( $niv as $nk => $nn ) { $br = (int) get_user_meta( $uid, 'mxat_best_' . $nk, true ); $sinfo .= '<p class="mxk-small"><b>' . esc_html( $nn ) . ':</b> ' . esc_html( mxat_prog()[ $nk ][1] ) . ( $br ? ' Dein Rekord: <b>' . $br . ' Sekunden</b>.' : '' ) . '</p>'; }
	$kacheln['stufen'] = '<div class="mxat-t"><div class="mxat-tk"><i>&#129692;</i><b>Stufen-Training</b></div><p class="mxat-tt">Atempause Stufe für Stufe verlängern, passend zu deinem BOLT-Wert.</p><div class="mxat-tm"><select name="mxat-niv" aria-label="Niveau">' . $opts . '</select></div>'
		. '<button type="button" class="mxk-btn mxat-go2" data-mxat="stufen" data-niv="1" data-info="Atem anhalten in Stufen, Zeiten nach deinem BOLT-Wert.">Zur Übung</button>'
		. '<button type="button" class="mxat-ib" aria-expanded="false" aria-label="Mehr Informationen zum Stufen-Training">&#9432; Mehr</button>'
		. '<div class="mxat-tp" hidden><p class="mxk-small"><b>Die Zeiten passen sich deinem letzten BOLT-Wert an</b> (Start bei etwa einem Drittel, Ziel etwas darüber). Ohne BOLT-Wert rechnet die App mit 20 Sekunden: miss ihn am besten zuerst. Am Ende siehst du, welche Stufe du geschafft hast. Das Niveau wird dir nach ein paar gut geschafften Durchgängen empfohlen (★): Einstieg, dann Aufbau, dann Intensiv. Du kannst jedes Niveau jederzeit selbst wählen.</p>' . $sinfo
		. '<p class="mxk-small"><b>Wozu ist das?</b> ' . esc_html( mxat_prog()['stufen'][3] ) . '</p><p class="mxk-small mxat-warn">&#127807; Der Atem wird angehalten. Wird dir schwindelig oder unwohl, hör bitte auf und atme ruhig normal weiter.</p></div></div>';
	$gruppen = array(
		array( '&#9889; Schnell wirken', 'Sofort ruhiger oder wacher', '#fdf0f3', '#f3c9d3', '#c23a5a', array( 'sofort', 'aktiv' ) ),
		array( '&#127807; Beruhigen', 'Zum Runterkommen und Loslassen', '#eaf6f1', '#bfe3d3', '#1f8a5b', array( 'zwerch', 's46', 's483', 'wechsel' ) ),
		array( '&#127769; Einschlafen', 'Zur Ruhe kommen und gut schlafen', '#eeeafb', '#d3c9f0', '#5b34d1', array( 'e478', 'summen' ) ),
		array( '&#128737;&#65039; Stressresilienz', 'Ruhig bleiben und schnell wieder herunterfahren', '#fff3e3', '#f3d9b0', '#c9731a', array( 'herz', 'box', 'resi' ) ),
		array( '&#128168; CO2-Toleranz und Atempause', 'Atem anhalten und CO2 besser vertragen', '#eaf0ff', '#c5d4f7', '#3a5bd0', array( 's48', 'stufen', 'co2' ) ),
	);
	foreach ( $gruppen as $g ) {
		$in = ''; foreach ( $g[5] as $kk ) { $in .= $kacheln[ $kk ] ?? ''; }
		if ( '' !== $in ) { $wahl .= '<details class="mxat-g" open style="background:' . $g[2] . ';border-color:' . $g[3] . '"><summary style="color:' . $g[4] . '"><b>' . $g[0] . '</b><small>' . esc_html( $g[1] ) . '</small></summary><div class="mxat-tg">' . $in . '</div></details>'; }
	}
	$kt = '<div class="mxat-kt"><button type="button" data-pan="bolt"><i>&#127788;&#65039;</i><span>BOLT-Messung</span></button><button type="button" data-pan="plan"><i>&#128197;</i><span>Wochenplan</span></button></div>'
		. '<div class="mxat-pan" id="mxat-pan-bolt" hidden><button type="button" class="mxat-pc" data-pan-close="1" aria-label="Bereich zuklappen">&#9652; Zuklappen</button>' . $boltkarte . '<button type="button" class="mxat-pc" data-pan-close="1" aria-label="Bereich zuklappen">&#9652; Zuklappen</button></div><div class="mxat-pan" id="mxat-pan-plan" hidden><button type="button" class="mxat-pc" data-pan-close="1" aria-label="Bereich zuklappen">&#9652; Zuklappen</button>' . mxat_plan_html( $uid ) . '<button type="button" class="mxat-pc" data-pan-close="1" aria-label="Bereich zuklappen">&#9652; Zuklappen</button></div>';
	$fr = '';
	if ( 'neu' === mxat_modus( $uid ) && (string) get_user_meta( $uid, 'mxat_quelle_w', true ) !== wp_date( 'o-W' ) ) {
		$fr = mxat_ruhe_plan( $uid ) ? mxat_quelle_html( $uid, true ) : '<div class="mxat-bx" style="background:#fff7e0;border-color:#c9a24a"><b style="color:#8a6a1a">&#128197; Neue Woche: Wie soll dein Atemplan sein?</b><div class="mxat-chips" style="margin-top:8px"><button type="button" class="mxat-chip" data-mxm="neu">&#9989; Plan behalten</button><button type="button" class="mxat-chip" data-pan="plan">&#10024; Neuen Plan erstellen</button></div></div>';
	}
	$h = str_replace( '@@TILES@@', $fr . $kt, $h ) . $wahl;
	$h .= '</div><div class="mxk-card"><p class="mxk-small"><b>Bitte beachte:</b> Übe im Sitzen oder Liegen, nie beim Autofahren, im Wasser oder im Stehen. Höre sofort auf, wenn dir schwindelig wird oder es sich nicht gut anfühlt. Atem anhalten ist nichts für Schwangere und für Menschen mit Herz-Kreislauf- oder Lungenproblemen ohne ärztliche Rücksprache. Es ist keine Therapie.</p></div></div>';
	$h .= '<div class="mxat-buehne" id="mxat-buehne"><p class="mxat-name" id="mxat-name"></p><div class="mxat-ballwrap"><div class="mxat-ball" id="mxat-ball"></div><div class="mxat-mitte"><span class="mxat-wort" id="mxat-wort"></span><span class="mxat-zahl" id="mxat-zahl"></span></div></div>'
		. '<p class="mxat-info" id="mxat-info"></p><p id="mxat-dw" style="display:none;margin:0 0 14px;color:#fff;font-size:16px"><b>Dauer:</b> <label id="mxat-d3" style="display:none;align-items:center;gap:6px;min-height:44px;margin:0 6px;padding:0 14px;border:1px solid rgba(255,255,255,.4);border-radius:99px;cursor:pointer"><input type="radio" name="mxat-dauer" value="3"> 3 Minuten</label><label style="display:inline-flex;align-items:center;gap:6px;min-height:44px;margin:0 6px;padding:0 14px;border:1px solid rgba(255,255,255,.4);border-radius:99px;cursor:pointer"><input type="radio" name="mxat-dauer" value="5"> 5 Minuten</label><label style="display:inline-flex;align-items:center;gap:6px;min-height:44px;margin:0 6px;padding:0 14px;border:1px solid rgba(255,255,255,.4);border-radius:99px;cursor:pointer"><input type="radio" name="mxat-dauer" value="10"> 10 Minuten</label><label style="display:inline-flex;align-items:center;gap:6px;min-height:44px;margin:0 6px;padding:0 14px;border:1px solid rgba(255,255,255,.4);border-radius:99px;cursor:pointer"><input type="radio" name="mxat-dauer" value="0"> Ohne Timer (frei)</label></p><div><button type="button" class="mxat-btn" id="mxat-go" style="display:none">Starten</button><button type="button" class="mxat-btn" id="mxat-nochmal" style="display:none">Übung noch einmal starten</button><button type="button" class="mxat-btn" id="mxat-weiter" style="display:none">Weiter</button><button type="button" class="mxat-btn zw" id="mxat-pause">Pause</button><button type="button" class="mxat-btn zw" id="mxat-ende">Beenden</button></div><div class="mxat-erg" id="mxat-erg"></div></div></div>';
	$js = <<<'JS'
(function(){var root=document.getElementById("mxat");if(!root)return;
var $=function(i){return document.getElementById(i)},ball=$("mxat-ball"),wort=$("mxat-wort"),zahl=$("mxat-zahl"),info=$("mxat-info"),weiter=$("mxat-weiter"),ende=$("mxat-ende"),go=$("mxat-go"),nochmal=$("mxat-nochmal"),lastP=null,vorP=null,pbtn=$("mxat-pause"),erg=$("mxat-erg");
var NAMEN={s46:"Ruhige Atmung 4-6",s483:"Tiefe Ruhe 4-8-3",s48:"Atempause nach 2 Minuten (Buteyko)",stufen:"Stufen-Training 1",stufen2:"Stufen-Training 2",stufen3:"Stufen-Training 3",co2:"CO2-Treppe",resi:"Impuls und Erholung",herz:"Herzkohärenz",sofort:"Soforthilfe 1 Minute",aktiv:"Wach-Atmung",zwerch:"Zwerchfell-Atmung",wechsel:"Wechselatmung",e478:"Einschlafen 4-7-8",summen:"Summen-Atmung",box:"Box-Atmung 4-4-4-4",bolt:"BOLT-Messung (Kontrollpause)"};
var CREST=[80,70,60,50,40,30];
function co2H(){var b=parseInt(root.getAttribute("data-bolt"),10)||0;return b?Math.max(8,Math.min(45,Math.round(b*.75))):15}
function mxDauer(){var d=$("mxat-dw"),r=d?d.querySelector("input:checked"):null,v=r?parseInt(r.value,10):5;return v}
function mxN(c){var M=mxDauerSel();return M===0?0:Math.max(1,Math.round(M*60/c))}
function mxDauerSel(){var d=$("mxat-dw"),r=d?d.querySelector("input:checked"):null;return r?parseInt(r.value,10):0}
var PD=null;
function mxDauerW(){var d=$("mxat-dw"),r=d?d.querySelector("input:checked"):null,v=r?parseInt(r.value,10):3;return v===0?0:(v===5||v===10?v:3)}
var QB={co2:1,resi:1,herz:1,sofort:1,aktiv:1,zwerch:1,wechsel:1,e478:1,summen:1,box:1};
function mx_offen(p){return p==="s48"||p==="bolt"||p==="resi"}
var NIV={stufen:"Einstieg",stufen2:"Aufbau",stufen3:"Intensiv"};
function istStufen(p){return p==="stufen"||p==="stufen2"||p==="stufen3"}
function stufenListe(p){var B=parseInt(root.getAttribute("data-bolt"),10)||20,lo=Math.max(3,Math.round(B*.3)),c={stufen:[8,1.1,1],stufen2:[11,1.25,1,1],stufen3:[8,1.15,2]}[p],n=c[0],hi=Math.max(lo+n,Math.min(45,Math.round(B*c[1]))),L=[],prev=0,i,r,v;for(i=0;i<n;i++){v=Math.round(lo+(hi-lo)*i/(n-1));if(v<=prev)v=prev+1;prev=v;for(r=0;r<c[2];r++)L.push(v)}if(c[3])L.splice(L.length-c[3]*c[2]);return L} // Stufen-Training 2: die letzte (längste) Atempause entfällt seit 1.482.0, es bleiben 10 Stufen
function mx_frei(p,i){return !!(S&&S.fi!==undefined&&i>=S.fi)}
function mx_max(){return S&&S.prog==="s48"?.7:1}
function mx_rest(){if(S&&["herz","wechsel","zwerch","e478","box","summen"].indexOf(S.prog)>=0&&mxDauerSel()===0)return null;if(!S||S.prog==="s46"||S.prog==="s483"||S.prog==="bolt")return null;var ph=S.ph,t=(Date.now()-S.t0)/1000;
 if(QB[S.prog]){var r2=ph.t==="hold"?Math.max(0,(ph.ziel||0)-t):Math.max(0,ph.d-t);S.queue.forEach(function(q){r2+=q.t==="hold"?(q.ziel||0):q.d});return r2}
 if(S.prog==="s48"){if(ph.t==="hold")return null;return Math.max(0,120-S.atemzeit-(ph.t==="ready"?0:Math.min(t,ph.d)))}
 var r=0;if(ph.t==="hold")r+=Math.max(0,ph.ziel-t);else r+=Math.max(0,ph.d-t);
 S.queue.forEach(function(q){r+=q.t==="hold"?q.ziel:q.d});var L=S.L;for(var i=S.runde;i<L.length;i++){r+=33+(mx_frei(S.prog,i)?30:0)+(mxPos()==="ein"?4:0)+L[i]}return r}
function mx_status(){var p=S.prog,ph=S.ph,a=[];
 if(istStufen(p)){a.push((p==="stufen3"?"Runde ":"Stufe ")+S.runde+" von "+S.L.length);if(ph.t==="ein"||ph.t==="aus")a.push("Atemzug "+Math.min(3,S.rz+1)+" von 3")}
 if(ph.s)a.push(ph.s);if(p==="s48")a.push("Runde "+((S.zyk||0)+1)+" von 3");a.push("Atemzüge gesamt: "+S.zug);var r=mx_rest();a.push(r===null?"Zeit "+mx_fmt(S.gesamt):"Noch "+mx_fmt(r));return a.join(" · ")}
function mx_info(){if(!S||pausiert)return;info.innerHTML=(S.hint?S.hint+"<br>":"")+mx_status()}
var S=null,timer=null,wl=null,pausiert=false,pStart=0;
function mxPos(){var r=document.querySelector("input[name=mxat-pos]:checked");return r?r.value:"aus"}
function mx_fmt(s){s=Math.max(0,Math.floor(s));return Math.floor(s/60)+":"+("0"+s%60).slice(-2)}
function mx_scale(v,dur){ball.style.transition="transform "+dur+"s ease-in-out";ball.style.transform="scale("+v+")"}
var HP=false,hT=null,hIos=null;
(function(){try{var l=document.createElement("label");l.setAttribute("aria-hidden","true");l.style.cssText="position:absolute;left:-9999px;opacity:0";var i=document.createElement("input");i.type="checkbox";i.setAttribute("switch","");l.appendChild(i);root.appendChild(l);hIos=l}catch(e){}
 var c=$("mxat-haptik");if(c){try{c.checked=localStorage.getItem("mxat_hap")==="1"}catch(e){}c.addEventListener("change",function(){try{localStorage.setItem("mxat_hap",c.checked?"1":"0")}catch(e){}if(c.checked&&navigator.vibrate)try{navigator.vibrate(60)}catch(e){}else if(c.checked&&hIos)try{hIos.click()}catch(e){}})}})();
function mx_h1(ms){if(!HP)return;if(navigator.vibrate){try{navigator.vibrate(ms)}catch(e){}}else if(hIos){try{hIos.click()}catch(e){}}}
function mx_hstop(){if(hT){clearInterval(hT);hT=null}if(HP&&navigator.vibrate)try{navigator.vibrate(0)}catch(e){}}
function mx_hphase(ph){mx_hstop();if(!HP||!ph)return;
 if(ph.t==="ein"){mx_h1(70);hT=setInterval(function(){mx_h1(35)},450)}
 else if(ph.t==="aus"){mx_h1(70);hT=setInterval(function(){mx_h1(18)},1000)}
 else{mx_h1(70)}}
function mx_nextPhase(){var p=S.prog,q=S.queue;
 if(!q.length){
  if((p==="s46"||p==="s483")&&S.maxMin&&(Date.now()-S.start)/1000>=S.maxMin*60)return null;
  if(p==="s46"){q.push({t:"ein",d:4},{t:"aus",d:6})}
  else if(p==="s483"){q.push({t:"ein",d:4},{t:"aus",d:8},{t:"halt",d:3})}
  else if(p==="co2"){ if(S.built)return null; S.built=1; var H=co2H(),i;
   for(i=0;i<10;i++){q.push({t:"ein",d:4,m:.7,s:"Einstimmen",h:"<b>Nur durch die Nase, ganz sanft und leicht: etwa 70 % der gewohnten Menge.</b>"},{t:"aus",d:8,s:"Einstimmen",h:"<b>Nur durch die Nase, ganz sanft und leicht: etwa 70 % der gewohnten Menge.</b>"})}
   for(i=0;i<6;i++){q.push({t:"vorb",d:3,s:"Runde "+(i+1)+" von 6"});for(var z3=0;z3<3;z3++){q.push({t:"ein",d:4,s:"Runde "+(i+1)+" von 6"},{t:"aus",d:6,s:"Runde "+(i+1)+" von 6"})}q.push({t:"hold",d:H,ziel:H,stufe:true,s:"Runde "+(i+1)+" von 6",h:"<b>Atem nach normalem Ausatmen anhalten: "+H+" Sekunden.</b> Mit „Weiter“ geht es früher weiter. Ein leichter Luftmangel ist ab etwa Runde 4 in Ordnung. Wird dir schwindelig, atme normal weiter oder pausiere."});
    q.push({t:"frei",d:CREST[i],w:i<5?"Erholen":"Letzte Erholung",s:"Runde "+(i+1)+" von 6",h:"Ruhig durch die Nase atmen. Am Ende normal ausatmen, dann beginnt die nächste Atempause."})}
   for(i=0;i<12;i++){q.push({t:"ein",d:4,s:"Ausklang"},{t:"aus",d:6,s:"Ausklang"})}
  }
  else if(p==="herz"){ var M=mxDauer(),c,Hh="<b>Hand aufs Herz.</b> Atme weich und gleichmäßig, ohne Pause. Halte dabei ein warmes, dankbares Gefühl im Herzraum.";
   if(M===0){q.push({t:"ein",d:5.5,s:"Herzkohärenz frei üben",h:Hh},{t:"aus",d:5.5,s:"Herzkohärenz frei üben",h:Hh})}
   else{ if(S.built)return null; S.built=1;
   for(c=0;c<Math.round(M*60/11);c++){q.push({t:"ein",d:5.5,s:"Herzkohärenz "+M+" Min.",h:Hh},{t:"aus",d:5.5,s:"Herzkohärenz "+M+" Min.",h:Hh})}
   q.push({t:"frei",d:30,w:"Nachspüren",s:"Ausklang",h:"Atme wieder ganz natürlich und spüre nach. Mit „Überspringen“ kannst du früher beenden."})
  }
}
  else if(p==="sofort"){ if(S.built)return null; S.built=1;
   for(var a=0;a<6;a++){q.push({t:"ein",d:2.5,m:.85,w:"Einatmen",s:"Runde "+(a+1)+" von 6",h:"Tief durch die Nase einatmen."},{t:"ein",d:1,m:1,w:"Nachatmen",s:"Runde "+(a+1)+" von 6",h:"Gleich noch ein kurzer zweiter Zug obendrauf."},{t:"aus",d:6,s:"Runde "+(a+1)+" von 6",h:"Lang und langsam ausatmen, am besten durch den Mund. Lass die Schultern sinken."})}
  }
  else if(p==="aktiv"){ if(S.built)return null; S.built=1;
   for(var a=0;a<3;a++){for(var b=0;b<10;b++){q.push({t:"ein",d:1.5,s:"Runde "+(a+1)+" von 3",h:"<b>Zügig und gleichmäßig durch die Nase atmen.</b> Nicht übertreiben. Wird dir schwindelig oder kribbelig, atme sofort normal weiter."},{t:"aus",d:1.5,s:"Runde "+(a+1)+" von 3",h:"<b>Zügig und gleichmäßig durch die Nase atmen.</b> Nicht übertreiben. Wird dir schwindelig oder kribbelig, atme sofort normal weiter."})}
    q.push({t:"frei",d:30,w:"Erholen",s:"Runde "+(a+1)+" von 3",h:"Atme ganz normal und spüre nach. Mit „Überspringen“ geht es früher weiter."})}
  }
  else if(p==="zwerch"){ var ZN=mxN(10); if(ZN){ if(S.built)return null; S.built=1; }
   var zh=["<b>Eine Hand auf den Bauch, die andere auf die Brust.</b> Atme durch die Nase so ein, dass sich vor allem der Bauch hebt. Die Brust bleibt fast ruhig.","<b>Lass die Schultern weich sinken.</b> Beim Ausatmen sinkt der Bauch von selbst wieder zur Wirbelsäule.","<b>Löse den Kiefer und die Zunge.</b> Der Atem darf ganz leicht und fließend werden."];
   for(var a=0;a<(ZN||3);a++){var hh=zh[ZN?Math.min(2,Math.floor(a*3/ZN)):Math.floor((S.zc=(S.zc||0)+1)/6)%3],zs=ZN?"Atemzug "+(a+1)+" von "+ZN:"Frei üben";q.push({t:"ein",d:4,s:zs,h:hh},{t:"aus",d:6,s:zs,h:hh})}
  }
  else if(p==="wechsel"){ var WM=mxDauerW(); if(WM!==0){ if(S.built)return null; S.built=1; }
   var wh=["Rechtes Nasenloch mit dem Daumen schließen. <b>Links einatmen.</b>","Linkes Nasenloch mit dem Ringfinger schließen. <b>Rechts ausatmen.</b>","Rechtes Nasenloch bleibt offen. <b>Rechts einatmen.</b>","Rechtes Nasenloch mit dem Daumen schließen. <b>Links ausatmen.</b>"];
   var WN=WM===0?1:(WM===3?10:WM*3),WS=function(a){return WM===0?"Frei üben":"Runde "+(a+1)+" von "+WN};for(var a=0;a<WN;a++){q.push({t:"ein",d:4,w:"Links ein",s:WS(a),h:wh[0]},{t:"aus",d:6,w:"Rechts aus",s:WS(a),h:wh[1]},{t:"ein",d:4,w:"Rechts ein",s:WS(a),h:wh[2]},{t:"aus",d:6,w:"Links aus",s:WS(a),h:wh[3]})}
  }
  else if(p==="e478"){ var EN=mxN(19); if(EN){ if(S.built)return null; S.built=1; }
   for(var a=0;a<(EN||1);a++){var es=EN?"Runde "+(a+1)+" von "+EN:"Frei üben";q.push({t:"ein",d:4,s:es,h:"Leise durch die Nase einatmen. Die Zunge liegt hinter den oberen Schneidezähnen."},{t:"halt",d:7,s:es,h:"Atem sanft anhalten, ohne Druck. Wird es zu lang, halte kürzer und behalte das Verhältnis."},{t:"aus",d:8,s:es,h:"Lang und leise durch den Mund ausatmen, wie ein sanftes Rauschen."})}
  }
  else if(p==="box"){ var BN=mxN(16); if(BN){ if(S.built)return null; S.built=1; }
   for(var a=0;a<(BN||1);a++){var bs=BN?"Runde "+(a+1)+" von "+BN:"Frei üben";q.push({t:"ein",d:4,s:bs,h:"Ruhig durch die Nase einatmen."},{t:"halt",d:4,s:bs,h:"Luft sanft halten, ohne Druck."},{t:"aus",d:4,s:bs,h:"Langsam und gleichmäßig ausatmen."},{t:"halt",d:4,w:"Pause",s:bs,h:"Kurz leer bleiben, ganz entspannt."})}
  }
  else if(p==="summen"){ var SN=mxN(12); if(SN){ if(S.built)return null; S.built=1; }
   for(var a=0;a<(SN||1);a++){var ss=SN?"Runde "+(a+1)+" von "+SN:"Frei üben";q.push({t:"ein",d:4,s:ss,h:"Durch die Nase einatmen."},{t:"aus",d:8,w:"Summen",s:ss,h:"<b>Mund geschlossen, beim Ausatmen summen.</b> Spüre die Schwingung im Gesicht und im Kopf."})}
  }
  else if(p==="resi"){ if(S.built)return null; S.built=1; var j,k;
   for(j=0;j<16;j++){q.push({t:"ein",d:5.5,s:"Basis",h:"Gleichmäßig und weich atmen, etwa 5 bis 6 Atemzüge pro Minute."},{t:"aus",d:5.5,s:"Basis",h:"Gleichmäßig und weich atmen, etwa 5 bis 6 Atemzüge pro Minute."})}
   for(j=0;j<3;j++){q.push({t:"hold",d:0,ziel:0,s:"Impuls "+(j+1)+" von 3",h:"<b>Nach dem Ausatmen den Atem anhalten, bis du den ersten deutlichen Wunsch zu atmen spürst.</b> Nicht kämpfen. Dann tippe auf „Fertig“. Wird dir schwindelig, atme normal weiter."});
    for(k=0;k<6;k++){q.push({t:"ein",d:2.5,m:.85,w:"Einatmen",s:"Erholung "+(j+1)+" von 3",h:"Tief durch die Nase einatmen."},{t:"ein",d:1,m:1,w:"Nachatmen",s:"Erholung "+(j+1)+" von 3",h:"Gleich noch ein kurzer zweiter Zug obendrauf."},{t:"aus",d:6,s:"Erholung "+(j+1)+" von 3",h:"Lang und langsam ausatmen. Der Atem darf schnell wieder ruhig werden."})}}
   q.push({t:"frei",d:60,w:"Nachspüren",s:"Ausklang",h:"Spüre in den Körper, mit weichem Blick. Was hat sich verändert? Mit „Überspringen“ kannst du früher beenden."})
  }
  else if(p==="bolt"){ if(S.zug>=3){q.push({t:"hold",d:0,ziel:0,bolt:true})}else{q.push({t:"ein",d:4},{t:"aus",d:6})} }
  else if(p==="s48"){ if(S.atemzeit>=120){ if(mxPos()==="ein")q.push({t:"ein",d:4}); q.push({t:"hold",d:0,ziel:30}); } else {q.push({t:"ein",d:4},{t:"aus",d:6})} }
  else if(istStufen(p)){ var L=S.L; if(S.runde>=L.length)return null;
   if(mx_frei(p,S.runde))q.push({t:"frei",d:30});
   q.push({t:"vorb",d:3});
   for(var i=0;i<3;i++){q.push({t:"ein",d:4},{t:"aus",d:6})}
   if(mxPos()==="ein")q.push({t:"ein",d:4,extra:true});
   q.push({t:"hold",d:L[S.runde],ziel:L[S.runde],stufe:true});S.runde++;S.rz=0}
 }
 return q.shift()}
function mx_setPhase(ph){S.ph=ph;S.t0=Date.now();S.hint="";
 if(ph.t==="ready"){wort.textContent="Mach dich bereit";ball.style.transition="transform .5s";ball.style.transform="scale(.5)";weiter.style.display="none";return}
 mx_hphase(ph);
 var but=S.prog==="s48"?"<b>Atme nur etwa 70 % ein (sonst 100 %).</b><br><b>Es darf sich nach einer ganz leichten Luftnot anfühlen. Das ist der Kern der Übung.</b><br>Ganz leicht und langsam, der Atem darf fast unmerklich werden.":"";
 if(ph.t==="ein"){wort.textContent="Einatmen";mx_scale(ph.m||mx_max(),ph.d);weiter.style.display="none";S.hint=but}
 else if(ph.t==="aus"){wort.textContent="Ausatmen";mx_scale(.5,ph.d);weiter.style.display="none";S.hint=but}
 else if(ph.t==="vorb"){wort.textContent="Vorbereiten";mx_scale(.6,ph.d);weiter.style.display="none";S.hint="<b>Gleich hältst du den Atem an.</b> Zuerst 3 ruhige Atemzüge (4 Sekunden ein, 6 Sekunden aus)."}
 else if(ph.t==="halt"){wort.textContent="Anhalten";weiter.style.display="none"}
 else if(ph.t==="frei"){wort.textContent="Normal atmen";mx_scale(.7,2);weiter.style.display="inline-block";weiter.textContent="Überspringen";S.hint="30 Sekunden ganz normal atmen, ohne zu zählen. Erhol dich in Ruhe."}
 else{wort.textContent="Atem anhalten";weiter.style.display="inline-block";weiter.textContent=mx_offen(S.prog)?"Fertig":"Weiter";
  S.hint=(S.prog==="bolt"?"<b>Halte dir nach dem normalen Ausatmen die Nase zu.</b> Tippe auf „Fertig“, sobald du den ersten deutlichen Wunsch zu atmen spürst. Nicht kämpfen: Die Atmung danach soll gleich wieder ruhig sein.":S.prog==="s48"?"<b>Halte den Atem so lange, wie du angenehm kannst.</b> Tippe dann auf „Fertig“. Es geht mit 2 Minuten sanftem Atmen weiter und wieder mit einer Atempause, bis du auf „Beenden“ tippst.":(ph.stufe?(ph.ziel+" Sekunden anhalten. Mit „Weiter“ geht es früher weiter."):"Ziel: "+ph.ziel+" Sekunden, danach gern weiter, solange es angenehm ist."))+" Wird dir schwindelig, atme normal weiter oder pausiere."}if(ph.w)wort.textContent=ph.w;if(ph.h)S.hint=ph.h}
function mx_pause(){if(!S||pausiert)return;mx_hstop();pausiert=true;pStart=Date.now();var m=getComputedStyle(ball).transform;ball.style.transition="none";ball.style.transform=(m&&m!=="none")?m:"scale(.5)";pbtn.textContent="Fortsetzen";info.textContent="Pause. Nimm dir die Zeit, die du brauchst."}
function mx_resume(){if(!S||!pausiert)return;var dt=Date.now()-pStart;S.t0+=dt;S.start+=dt;pausiert=false;pbtn.textContent="Pause";info.textContent="";var ph=S.ph,rest=Math.max(.2,ph.d-(Date.now()-S.t0)/1000);void ball.offsetWidth;if(ph.t==="ein")mx_scale(ph.m||mx_max(),rest);else if(ph.t==="aus")mx_scale(.5,rest);mx_hphase(ph)}
function mx_tick(){if(!S||pausiert)return;var now=Date.now(),ph=S.ph,t=(now-S.t0)/1000;
 if(ph.t==="ready"){zahl.textContent=Math.max(1,Math.ceil(ph.d-t));var r0=mx_rest();info.innerHTML=(r0===null?"":"Gesamtdauer etwa "+mx_fmt(r0)+"<br>")+(S.prog==="s46"||S.prog==="s483"?"":"Sanfter Hinweis: Wird dir schwindelig, hör bitte auf oder pausiere.");if(t>=ph.d){S.start=Date.now();var n0=mx_nextPhase();if(!n0){mx_finish();return}mx_setPhase(n0)}return}
 S.gesamt=(now-S.start)/1000;
 if(ph.t==="hold"){
  if(mx_offen(S.prog)){zahl.textContent=Math.floor(t)+" s";mx_info()}
  else{zahl.textContent=Math.max(0,Math.ceil(ph.d-t))+" s";mx_info();if(t>=ph.d){mx_haltEnde(ph.d);return}}
  return}
 zahl.textContent=Math.max(0,Math.ceil(ph.d-t));mx_info();
 if(t>=ph.d){if(ph.t==="ein"||ph.t==="aus")S.atemzeit+=ph.d;if(ph.t==="aus"){S.zug++;S.rz++}var n=mx_nextPhase();if(!n){mx_finish();return}mx_setPhase(n)}}
function mx_haltEnde(t){if(S.ph&&S.ph.stufe&&S.L&&t>=S.ph.ziel-.5)S.gs=S.runde;S.hold=Math.max(S.hold,Math.floor(t));if(S.prog==="bolt"){mx_finish();return}if(S.prog==="s48"){(S.holds=S.holds||[]).push(Math.floor(t));S.zyk=(S.zyk||0)+1;S.atemzeit=0;S.queue=[];S.rz=0;if(S.zyk>=3){mx_finish();return}S.queue.push({t:"frei",d:30});var n8=mx_nextPhase();if(!n8){mx_finish();return}mx_setPhase(n8);return}var n=mx_nextPhase();if(!n){mx_finish();return}mx_setPhase(n)}
function mx_vor(p,inf){nochmal.style.display="none";vorP=p;S=null;$("mxat-start").style.display="none";$("mxat-buehne").classList.add("an");erg.classList.remove("an");erg.innerHTML="";$("mxat-name").textContent=NAMEN[p];ball.style.transition="none";ball.style.transform="scale(.5)";wort.textContent="Bereit?";zahl.textContent="";if(istStufen(p)){var L0=stufenListe(p);inf=(inf||"")+" Niveau "+NIV[p]+": "+L0.length+" Runden, "+L0[0]+" bis "+L0[L0.length-1]+" Sekunden"+(parseInt(root.getAttribute("data-bolt"),10)?" (nach deinem BOLT-Wert).":". Miss zuerst einmal deinen BOLT-Wert, dann passen die Zeiten genau zu dir.")}if(p==="co2")inf=(inf||"")+" Deine Atempause heute: "+co2H()+" Sekunden"+(parseInt(root.getAttribute("data-bolt"),10)?" (rund 75 % deines letzten BOLT-Werts).":". Miss zuerst einmal deinen BOLT-Wert, dann passt sie genau zu dir.");info.textContent=inf||"";var dw=$("mxat-dw");if(dw){if(["herz","wechsel","s46","s483","zwerch","e478","box","summen"].indexOf(p)>=0){var v0=PD!==null?PD:(p==="herz"||p==="s46"||p==="s483"?5:3),l3=$("mxat-d3"),dr=dw.querySelector("input[value=\""+v0+"\"]");if(!dr){dr=dw.querySelector("input[value=\"5\"]")}if(dr)dr.checked=true;if(l3)l3.style.display="inline-flex";dw.style.display="block"}else dw.style.display="none"}weiter.style.display="none";pbtn.style.display="none";go.style.display="inline-block";ende.textContent="Zurück zur Auswahl"}
function mx_start(p){if($("mxat-dw"))$("mxat-dw").style.display="none";HP=!!($("mxat-haptik")&&$("mxat-haptik").checked);go.style.display="none";nochmal.style.display="none";lastP=p;S={prog:p,queue:[],zug:0,rz:0,hint:"",atemzeit:0,runde:0,hold:0,start:Date.now(),t0:Date.now(),ph:null,gesamt:0};S.maxMin=(p==="s46"||p==="s483")?mxDauerSel():0;S.ohne=["herz","wechsel","s46","s483","zwerch","e478","box","summen"].indexOf(p)>=0&&mxDauerSel()===0;if(istStufen(p)){S.L=stufenListe(p);S.fi=4;S.gs=0}
 $("mxat-start").style.display="none";$("mxat-buehne").classList.add("an");erg.classList.remove("an");erg.innerHTML="";ende.textContent="Beenden";pausiert=false;pbtn.textContent="Pause";pbtn.style.display="inline-block";
 $("mxat-name").textContent=NAMEN[p];ball.style.transition="none";ball.style.transform="scale(.5)";void ball.offsetWidth;
 try{if(navigator.wakeLock)navigator.wakeLock.request("screen").then(function(l){wl=l}).catch(function(){})}catch(e){}
 mx_setPhase({t:"ready",d:3});if(timer)clearInterval(timer);timer=setInterval(mx_tick,100)}
function mx_finish(){mx_hstop();if(!S)return;if(pausiert){var dt=Date.now()-pStart;S.t0+=dt;S.start+=dt;pausiert=false}pbtn.style.display="none";pbtn.textContent="Pause";clearInterval(timer);timer=null;
 if(S.ph&&S.ph.t==="hold"){if(S.ph.stufe&&S.L&&(Date.now()-S.t0)/1000>=S.ph.ziel)S.gs=S.runde;S.hold=Math.max(S.hold,Math.floor((Date.now()-S.t0)/1000));if(S.prog==="s48"){var cur=Math.floor((Date.now()-S.t0)/1000);if(cur>=3)(S.holds=S.holds||[]).push(cur)}}
 var d=S.ph&&S.ph.t==="ready"?0:Math.round((Date.now()-S.start)/1000),p=S.prog,hold=S.hold,z=S.zug,hs=S.holds||[],sg=S.gs||0,sl=S.L?S.L.length:0,sh=sg&&S.L?S.L[sg-1]:0;S=null;nochmal.style.display="inline-block";
 if(wl){try{wl.release()}catch(e){}wl=null}
 ball.style.transition="transform 1s";ball.style.transform="scale(.5)";
 wort.textContent="Geschafft";zahl.textContent="";weiter.style.display="none";ende.textContent="Zurück zur Auswahl";info.textContent="";
 var t="<b>Gut gemacht.</b><br>Dauer: "+mx_fmt(d)+" · Atemzüge: "+z+(hold?"<br>Längste Atempause: <b>"+hold+" Sekunden</b>":"")+(hs.length>1?"<br>Alle Atempausen: "+hs.join(" s, ")+" s":"");
 if(istStufen(p)&&sl){t+=sg>0?"<br><b>Du hast Stufe "+sg+" von "+sl+" geschafft ("+sh+" Sekunden).</b><br>"+(sg>=sl?"Alle Stufen geschafft, sehr gut! Beim nächsten Mal darfst du ein Niveau höher gehen.":"Dein Bereich fürs nächste Mal: Stufe "+Math.max(1,sg-2)+" bis "+Math.min(sl,sg+2)+"."):"<br>Heute noch keine Stufe geschafft, und das ist völlig in Ordnung. Beim nächsten Mal gern etwas ruhiger einsteigen."}
 erg.innerHTML=t;erg.classList.add("an");
 if(p==="bolt"&&hold>0){var bw=hold<10?"Das ist ein niedriger Wert. Mit regelmäßigem Üben steigt er meist.":hold<20?"Das ist ein Wert im unteren Bereich, es ist noch viel Luft nach oben.":hold<25?"Das ist ein ordentlicher Wert.":hold<40?"Das ist ein guter Wert.":"Das ist ein sehr guter Wert.";erg.innerHTML=t.replace("Längste Atempause","Deine Kontrollpause (BOLT)")+"<br>"+bw}
 if(window.fetch&&(d>=30||p==="bolt")){var f=new FormData();f.append("action","mxat_ergebnis");f.append("_wpnonce",root.getAttribute("data-nonce"));f.append("prog",p);f.append("hold",hold);f.append("dauer",d);if(istStufen(p)){f.append("sg",sg);f.append("sn",sl)}
  fetch(root.getAttribute("data-url"),{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){var ms=function(m){erg.insertAdjacentHTML("beforeend","<br><span>"+m+"</span>")};
   if(j&&j.success&&hold){if(p==="bolt"){erg.insertAdjacentHTML("beforeend","<br>Gespeichert in deinem Verlauf.")}else{erg.insertAdjacentHTML("beforeend",j.data.best===hold?"<br>&#127881; Neuer Rekord!":"<br>Dein Rekord: "+j.data.best+" Sekunden")}}
   if(!j||!j.success){ms("&#9888;&#65039; Nicht gespeichert. Bitte lade die Seite neu und probiere es noch einmal.")}else if(!j.data.saved){ms(j.data.grund==="kurz"?"Nicht als erledigt gezählt: Eine Übung zählt ab 30 Sekunden.":"Nicht als erledigt gezählt: Der Atem-Zähler ist nicht aktiv.")}else{ms("&#9989; Als erledigt gespeichert.")}
   if(j&&j.success&&j.data.saved&&j.data.heute){var hd=document.getElementById("mxat-heute");if(hd){hd.outerHTML=j.data.heute}}
   if(j&&j.success&&istStufen(p)&&j.data.empf&&j.data.empf!==p){ms("Empfehlung für das nächste Mal: <b>"+NIV[j.data.empf]+"</b>.")}})
  .catch(function(){erg.insertAdjacentHTML("beforeend","<br><span>&#9888;&#65039; Nicht gespeichert (keine Verbindung oder die Seite ist abgelaufen). Bitte lade die Seite neu und probiere es noch einmal.</span>")})}else{erg.insertAdjacentHTML("beforeend","<br><span>Nicht als erledigt gezählt: Eine Übung zählt ab 30 Sekunden.</span>")}}
ende.addEventListener("click",function(){if(S){mx_finish()}else{nochmal.style.display="none";$("mxat-buehne").classList.remove("an");$("mxat-start").style.display="block";ball.style.transition="none";ball.style.transform="scale(.5)"}});
pbtn.addEventListener("click",function(){if(pausiert)mx_resume();else mx_pause()});
weiter.addEventListener("click",function(){if(S&&!pausiert&&S.ph&&S.ph.t==="hold"){mx_haltEnde((Date.now()-S.t0)/1000)}else if(S&&!pausiert&&S.ph&&S.ph.t==="frei"){var n=mx_nextPhase();if(!n){mx_finish();return}mx_setPhase(n)}});
root.addEventListener("click",function(e){var ib=e.target.closest&&e.target.closest(".mxat-ib");if(ib){var tp=ib.parentNode.querySelector(".mxat-tp");if(tp){tp.hidden=!tp.hidden;ib.parentNode.classList.toggle("auf",!tp.hidden);ib.setAttribute("aria-expanded",tp.hidden?"false":"true");ib.innerHTML=tp.hidden?"&#9432; Mehr":"&#9650; Weniger"}return}});
root.addEventListener("click",function(e){var b=e.target.closest&&e.target.closest("[data-mxat]");if(b){PD=b.hasAttribute("data-dauer")?parseInt(b.getAttribute("data-dauer"),10):null;if(PD===null&&b.parentNode){var tds=b.parentNode.querySelector("select.mxat-td");if(tds)PD=parseInt(tds.value,10)}var kk=b.getAttribute("data-mxat");if(b.hasAttribute("data-niv")){var sl2=document.querySelector("select[name=mxat-niv]");if(sl2)kk=sl2.value}mx_vor(kk,b.getAttribute("data-info"))}});
go.addEventListener("click",function(){if(vorP&&!S)mx_start(vorP)});
nochmal.addEventListener("click",function(){if(lastP&&!S)mx_start(lastP)});
root.querySelectorAll("[data-mxatalld]").forEach(function(x){x.addEventListener("change",function(){var k=x.getAttribute("data-mxatalld");root.querySelectorAll("select[data-mxatd$=\"-"+k+"\"]").forEach(function(s){s.value=x.value})})});root.querySelectorAll("[data-mxm]").forEach(function(b){b.addEventListener("click",function(){var f=new FormData();f.append("action","mxat_modus");f.append("_wpnonce",root.getAttribute("data-nonce"));f.append("m",b.getAttribute("data-mxm"));fetch(root.getAttribute("data-url"),{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){if(j&&j.success){try{sessionStorage.setItem("mxat_open","plan")}catch(e){}location.reload()}else{alert("Das hat leider nicht geklappt. Bitte noch einmal versuchen.")}})})});root.addEventListener("click",function(e){var c=e.target.closest&&e.target.closest("[data-pan-close]");if(c){root.querySelectorAll(".mxat-pan").forEach(function(x){x.hidden=true});root.querySelectorAll(".mxat-kt button").forEach(function(x){x.classList.remove("on")});var k=root.querySelector(".mxat-kt");if(k&&k.scrollIntoView)try{k.scrollIntoView({block:"center",behavior:"smooth"})}catch(x){}return}});
root.addEventListener("click",function(e){var t=e.target.closest&&e.target.closest("[data-pan]");if(!t)return;var id=t.getAttribute("data-pan"),pn=$("mxat-pan-"+id),an=!pn.hidden;root.querySelectorAll(".mxat-pan").forEach(function(x){x.hidden=true});root.querySelectorAll(".mxat-kt button").forEach(function(x){x.classList.remove("on")});if(!an){pn.hidden=false;t.classList.add("on")}});
root.addEventListener("change",function(e){var a=e.target.closest&&e.target.closest("[data-mxatall]");if(!a)return;var k=a.getAttribute("data-mxatall"),v=a.value;root.querySelectorAll("select[data-mxatp]").forEach(function(s){if(s.getAttribute("data-mxatp").split("-")[1]===k)s.value=v})});
try{var ue=new URLSearchParams(location.search).get("ue");if(ue&&NAMEN[ue]){var ub=root.querySelector("[data-mxat=\""+ue+"\"]");mx_vor(ue,ub?ub.getAttribute("data-info"):"");try{root.scrollIntoView({block:"start"})}catch(e2){}}}catch(e){}
try{var oo=sessionStorage.getItem("mxat_open");if(oo){sessionStorage.removeItem("mxat_open");var ot=root.querySelector('[data-pan="'+oo+'"]');if(ot)ot.click()}}catch(e){}
var mxpost=function(plan,w,msg){var f=new FormData();f.append("action",w?"mxat_plan_detail":"mxat_plan");f.append("_wpnonce",root.getAttribute("data-nonce"));if(w)f.append("w",w);else f.append("plan",plan);fetch(root.getAttribute("data-url"),{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){if(j&&j.success){try{sessionStorage.setItem("mxat_open","plan")}catch(e){}location.reload()}else{alert("Das hat leider nicht geklappt. Bitte noch einmal versuchen.")}}).catch(function(){alert("Keine Verbindung. Bitte noch einmal versuchen.")})};root.querySelectorAll("[data-mxatdp]").forEach(function(b){b.addEventListener("click",function(){var w=b.getAttribute("data-mxatdp");if(confirm("Deinen jetzigen Wochenplan durch "+(w==="r"?"deinen persönlichen Ruhepol-Atemplan":"den Atemplan von Woche "+w)+" ersetzen?"))mxpost("",w)})});root.querySelectorAll("[data-mxsel]").forEach(function(b){b.addEventListener("click",function(){var on=!b.classList.contains("on");b.classList.toggle("on",on);b.setAttribute("aria-pressed",on?"true":"false")})});var FOK={ruhe:["s46","s483","herz","summen","e478"],aktiv:["aktiv","wechsel","zwerch"],co2:["s48","stufen","stufen2","co2"],stress:["resi","herz","sofort"]};function mxFok(){var on=[];root.querySelectorAll("[data-mxf].on").forEach(function(x){on.push(x.getAttribute("data-mxf"))});return on}root.querySelectorAll("[data-mxf]").forEach(function(b){b.addEventListener("click",function(){var an=!b.classList.contains("on");b.classList.toggle("on",an);b.setAttribute("aria-pressed",an?"true":"false");var k=b.getAttribute("data-mxf"),act=mxFok(),keep={};act.forEach(function(f){FOK[f].forEach(function(e){keep[e]=1})});FOK[k].forEach(function(e){var c=root.querySelector("[data-mxsel=\""+e+"\"]");if(!c)return;var want=!!keep[e];c.classList.toggle("on",want);c.setAttribute("aria-pressed",want?"true":"false")})})});var rb=$("mxat-ruhig");if(rb){rb.addEventListener("click",function(){var an=!rb.classList.contains("on");rb.classList.toggle("on",an);rb.setAttribute("aria-pressed",an?"true":"false")})}root.querySelectorAll("[data-mxq]").forEach(function(b){b.addEventListener("click",function(){var f=new FormData();f.append("action","mxat_quelle");f.append("_wpnonce",root.getAttribute("data-nonce"));f.append("q",b.getAttribute("data-mxq"));fetch(root.getAttribute("data-url"),{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){if(j&&j.success){try{sessionStorage.setItem("mxat_open","plan")}catch(e){}location.reload()}else{alert("Das hat leider nicht geklappt. Bitte noch einmal versuchen.")}}).catch(function(){alert("Keine Verbindung. Bitte noch einmal versuchen.")})})});var n3=$("mxat-n3");function mxB(){var o=root.querySelector("[data-mxb].on");return o?o.getAttribute("data-mxb"):""}function mxN3(){if(!n3)return;var bo=!!mxB();n3.style.display=bo?"none":"";if(bo&&n3.classList.contains("on")){n3.classList.remove("on");var two=root.querySelector("[data-mxn=\"2\"]");if(two)two.classList.add("on")}}root.querySelectorAll("[data-mxn]").forEach(function(b){b.addEventListener("click",function(){root.querySelectorAll("[data-mxn]").forEach(function(x){x.classList.remove("on");x.setAttribute("aria-pressed","false")});b.classList.add("on");b.setAttribute("aria-pressed","true")})});root.querySelectorAll("[data-mxb]").forEach(function(b){b.addEventListener("click",function(){root.querySelectorAll("[data-mxb]").forEach(function(x){x.classList.remove("on");x.setAttribute("aria-pressed","false")});b.classList.add("on");b.setAttribute("aria-pressed","true");mxN3()})});var vb=$("mxat-vorschlag");if(vb){vb.addEventListener("click",function(){var sel=[];root.querySelectorAll("[data-mxsel].on").forEach(function(x){sel.push(x.getAttribute("data-mxsel"))});var m=$("mxat-vorschlag-m");if(!sel.length){m.textContent="Tippe zuerst mindestens eine Übung an.";return}var bo=mxB();var on=root.querySelector("[data-mxn].on"),n=on?on.getAttribute("data-mxn"):"1";if(!confirm("Deinen jetzigen Wochenplan durch diesen Vorschlag ersetzen?"))return;vb.disabled=true;m.textContent="Wird verteilt …";var f=new FormData();f.append("action","mxat_plan_vorschlag");f.append("_wpnonce",root.getAttribute("data-nonce"));f.append("sel",JSON.stringify(sel));f.append("n",n);f.append("bolt",bo);if(rb&&rb.classList.contains("on"))f.append("ruhig","1");fetch(root.getAttribute("data-url"),{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){if(j&&j.success){try{sessionStorage.setItem("mxat_open","plan")}catch(e){}location.reload()}else{vb.disabled=false;m.textContent="Das hat leider nicht geklappt. Bitte noch einmal versuchen."}}).catch(function(){vb.disabled=false;m.textContent="Keine Verbindung. Bitte noch einmal versuchen."})})}var pd=$("mxat-plan-del");if(pd){pd.addEventListener("click",function(){if(confirm("Deinen Wochenplan komplett löschen und neu beginnen?"))mxpost("{}","")})}var pl=$("mxat-plan-save");if(pl){pl.addEventListener("click",function(){var P={};root.querySelectorAll("select[data-mxatp]").forEach(function(s){if(!s.value)return;var a=s.getAttribute("data-mxatp").split("-");(P[a[0]]=P[a[0]]||{})[a[1]]=s.value});var D={};root.querySelectorAll("select[data-mxatd]").forEach(function(s){if(s.value==="")return;var a=s.getAttribute("data-mxatd").split("-");(D[a[0]]=D[a[0]]||{})[a[1]]=s.value});var m=$("mxat-plan-m");if(!Object.keys(P).length){m.textContent="Du hast noch keine Übung ausgewählt. Wähle oben bei Mittags oder Abends eine Übung und tippe dann auf „Wochenplan speichern“.";return}pl.disabled=true;m.textContent="Wird gespeichert …";var f=new FormData();f.append("action","mxat_plan");f.append("_wpnonce",root.getAttribute("data-nonce"));f.append("plan",JSON.stringify(P));f.append("dauer",JSON.stringify(D));fetch(root.getAttribute("data-url"),{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){pl.disabled=false;if(j&&j.success){m.textContent="Gespeichert. Ich lade die Seite neu …";try{sessionStorage.setItem("mxat_open","plan")}catch(e){}location.reload()}else{m.textContent="Das hat leider nicht geklappt. Bitte noch einmal versuchen."}}).catch(function(){pl.disabled=false;m.textContent="Keine Verbindung. Bitte noch einmal versuchen."})})}
root.querySelectorAll("[data-mxed]").forEach(function(b){b.addEventListener("click",function(){var z=b.closest(".mxat-wz"),ep=z&&z.querySelector(".mxat-ep");if(!ep)return;var auf=ep.hidden;root.querySelectorAll(".mxat-ep").forEach(function(x){x.hidden=true});root.querySelectorAll("[data-mxed]").forEach(function(x){x.setAttribute("aria-expanded","false")});var al=$("mxat-alle");if(al)al.hidden=true;if(auf){ep.hidden=false;b.setAttribute("aria-expanded","true")}})});var eda=$("mxat-ed-alle");if(eda){eda.addEventListener("click",function(){var al=$("mxat-alle"),auf=al.hidden;root.querySelectorAll(".mxat-ep").forEach(function(x){x.hidden=true});al.hidden=!auf;eda.setAttribute("aria-expanded",auf?"true":"false")})}root.querySelectorAll("[data-mxcancel]").forEach(function(b){b.addEventListener("click",function(){try{sessionStorage.setItem("mxat_open","plan")}catch(e){}location.reload()})});root.querySelectorAll("[data-mxsave]").forEach(function(b){b.addEventListener("click",function(){var sv=$("mxat-plan-save");if(sv)sv.click()})});
})();
JS;
	return $h . '<script>' . $js . '</script>';
}
add_filter( 'mxco_tabs', function ( $t ) {
	$n = array(); $e = array( 'Relax', mxco_url( array( 'ansicht' => 'zaehler', 'z' => 'atem' ) ) );
	foreach ( $t as $k => $x ) { $n[ $k ] = $x; if ( 'zaehler' === $k ) { $n['atmen'] = $e; } }
	return isset( $n['atmen'] ) ? $n : $t + array( 'atmen' => $e );
}, 30 );
add_filter( 'mxco_ansicht', function ( $x, $ans, $uid ) { if ( 'atmen' !== $ans ) { return $x; } if ( function_exists( 'mxz_ansicht' ) ) { $_GET['z'] = 'atem'; return mxz_ansicht( $uid ); } return mxat_html( $uid ); }, 10, 3 );
