<?php
/**
 * Klartraum mit Luna: Plus (1.824.0)
 * Sofort-Pfad, Aufwach-Anker, Einschlaf-Labor, Traumprobe (traumartige Szenen), Traum einpflanzen (hypnagoge Inkubation),
 * Klarheits-Nachtspur (Binaural Beat mit SSL) und der Muster-Motor mit Nachtprognose.
 * Alles hängt an Heute (Klartraum mit Luna) und speichert wie die übrigen Heute-Felder im Tageslog (mxkt_log).
 * Nur für Mitglieder mit Mentor-Portal-Zugang (mxkt_ok).
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
if ( ! function_exists( 'mxkt_ok' ) ) { return; }

// Übungen, die ab Tag 1 parallel laufen dürfen, egal in welcher Klasse man ist
function mxkt2_sofort_ids() { return array( 'e2p', 'k0e', 'k0s', 'k0b' ); }
function mxkt2_heute() { return current_time( 'Y-m-d' ); }
function mxkt2_tag( $n ) { return wp_date( 'Y-m-d', strtotime( mxkt2_heute() . ' 12:00' ) + $n * DAY_IN_SECONDS ); }
function mxkt2_setzen( $feld, $wert, $d = '' ) { $d = '' !== $d ? $d : mxkt2_heute(); $l = mxkt_log(); if ( null === $wert ) { unset( $l[ $d ][ $feld ] ); if ( isset( $l[ $d ] ) && ! $l[ $d ] ) { unset( $l[ $d ] ); } } else { $l[ $d ][ $feld ] = $wert; } mxkt_log_save( $l ); }
function mxkt2_woche( $feld ) { $l = mxkt_log(); $n = 0; for ( $i = 0; $i < 7; $i++ ) { if ( ! empty( $l[ mxkt2_tag( -$i ) ][ $feld ] ) ) { $n++; } } return $n; }
function mxkt2_form( $aktion, $felder, $knopf, $cls = 'mxnm-b' ) { return mxkt_form( $aktion, $felder, $knopf, $cls ); }
function mxkt2_start_form( $aktion, $t, $inner, $knopf, $cls = 'mxnm-b', $wait = '' ) {
	$on = '' !== $wait ? ' onsubmit="var b=this.querySelector(\'button\');setTimeout(function(){b.disabled=true},0);this.querySelector(\'.mk2-wt\').style.display=\'block\'"' : '';
	return '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="mk2-f"' . $on . '><input type="hidden" name="action" value="' . esc_attr( $aktion ) . '"><input type="hidden" name="t" value="' . esc_attr( $t ) . '">' . wp_nonce_field( 'mxkt', '_wpnonce', true, false ) . $inner . '<button class="' . esc_attr( $cls ) . '">' . esc_html( $knopf ) . '</button>' . ( '' !== $wait ? '<span class="mxnm-k mk2-wt" style="display:none;margin-top:8px">⏳ ' . esc_html( $wait ) . '</span>' : '' ) . '</form>';
}
function mxkt2_zurueck_rt( $m ) { if ( isset( $_POST['rt'] ) && 'tag' === $_POST['rt'] ) { mxkt_zurueck( array( 'v' => 'heute', 't' => 'tag', 'm' => $m, 'po' => 'sitz' ) ); } mxkt2_zurueck( 'probe', $m ); }
function mxkt2_zurueck( $t, $m ) { mxkt_zurueck( array( 'v' => 'heute', 't' => $t, 'm' => $m ) ); }
function mxkt2_msgs() {
	return array( 'sofortok' => '✓ Dein Sofort-Pfad läuft. Probenacht und Einschlaf-Labor stehen jetzt unter „Tagsüber“.', 'planok' => '✓ Eingetragen. Gute Nacht und viel Freude beim Üben.', 'ankok2' => '✓ Aufwach-Anker gezählt.', 'einsok' => '✓ Gespeichert. Das Einschlaf-Labor wertet es aus.', 'szok' => '✓ Luna hat deine drei Szenen geschrieben.', 'szfest' => '✓ Drei Szenen sind bereit (diesmal die festen Szenen mit deinen Zeichen).', 'pgok' => '✓ Deine Sitzung ist bereit. Setz dich bequem hin und geh hinein.', 'pgfest' => '✓ Deine Sitzung ist bereit (diesmal eine feste Szene).', 'pgdone' => '✓ Sitzung gezählt. Schreib gern deinen nächsten Traum ins Traumtagebuch.', 'pgfertig' => '✓ Alle 12 Sitzungen geschafft. Das ist stark.', 'pgneu' => '✓ Das Programm beginnt von vorn.', 'probeok' => '✓ Traumprobe gezählt. Genau so trainierst du den Check im Traum.', 'inkok' => '✓ Dein Thema für heute Nacht steht.', 'inkerg' => '✓ Danke, das zählt für deine Auswertung.', 'spurok' => '✓ Eingetragen.', 'klangok' => '✓ Gespeichert. Dieser Klang läuft jetzt in der Klarheits-Nachtspur als Anker und in der Nacht.', );
}
function mxkt2_meldung() { return ''; } // die Meldungen zeigt Heute oben an (über mxkt2_msgs)

// ---------------------------------------------------------------------------
// 1. Sofort-Pfad: die wirksamste Technik läuft ab Tag 1 nebenher
// ---------------------------------------------------------------------------
function mxkt2_sofort_laeuft() { $p = mxkt_prog(); $it = mxkt_items(); foreach ( mxkt2_sofort_ids() as $id ) { if ( isset( $it[ $id ] ) && ! isset( $p['done'][ $id ] ) && ! in_array( $id, (array) ( $p['aktiv'] ?? array() ), true ) && ( mxkt_aktuell()['id'] ?? '' ) !== $id ) { return false; } } return true; }
function mxkt2_punkte( $n, $ziel ) { $o = ''; for ( $i = 0; $i < max( $ziel, $n ); $i++ ) { $o .= $i < $n ? '●' : '○'; } return $o; }
function mxkt2_sofort_html( $kompakt = false ) {
	$n = mxkt2_woche( '_sofort' ); $heute = ! empty( mxkt_log()[ mxkt2_heute() ]['_sofort'] ); $lauft = mxkt2_sofort_laeuft();
	$h = '<div class="mk2-k"><b>🚀 Dein Sofort-Pfad</b><span class="mxnm-k">Die wirksamste Technik muss nicht auf die Klasse warten. Ab heute, neben dem Unterricht: <b>2 Nächte pro Woche</b> Wecker nach 5 bis 6 Stunden, 15 Minuten wach, dann MILD („Beim nächsten Traum erkenne ich, dass ich träume“). Dazu jeden Morgen kurz die Erinnerung festhalten. In einer großen Studie hatten Teilnehmende so schon in der zweiten Woche an etwa jedem sechsten Morgen einen Klartraum.</span>'
		. ( '' !== mxkt_ton_url() ? '<span class="mxnm-k">🎧 <b>Dazu unsere Empfehlung:</b> die Klarheits-Nachtspur von Anfang an nutzen, täglich 5 Minuten als Anker und in den Probenächten leise im zweiten Fenster. <a href="' . esc_url( mxkt_heute_url( 'spur' ) ) . '" style="color:inherit">Zur Nachtspur</a> · <a href="' . esc_url( mxkt_heute_url( 'beats' ) ) . '" style="color:inherit">Binaurale Beats</a></span>' : '' )
		. '<span class="mk2-pt" aria-label="' . (int) $n . ' von 2 Nächten">' . esc_html( mxkt2_punkte( $n, 2 ) ) . ' ' . (int) $n . ' von 2 Nächten in den letzten 7 Tagen</span>';
	if ( ! $lauft ) { $h .= mxkt2_form( 'mxkt2_sofort_start', array( 't' => 'abend' ), 'Sofort-Pfad starten', 'mxnm-b' ); }
	$h .= mxkt2_form( 'mxkt2_sofort_plan', array( 't' => 'abend' ), $heute ? '✓ Heute Nacht eingeplant (antippen zum Zurücknehmen)' : 'Heute Nacht mache ich es', $heute ? 'mxnm-b zwei' : 'mxnm-b' );
	$h .= '<a class="mxnm-b zwei" style="display:inline-block;text-decoration:none" href="' . esc_url( mxkt_heute_url( 'nacht' ) ) . '">So geht es nachts, Schritt für Schritt</a>';
	$pg = mxkt2_prognose_zeile(); if ( '' !== $pg ) { $h .= $pg; }
	return $h . '</div>';
}
add_action( 'admin_post_mxkt2_sofort_start', function () {
	mxkt_post_ok(); $p = mxkt_prog(); $it = mxkt_items(); $l = (array) ( $p['aktiv'] ?? array() );
	foreach ( mxkt2_sofort_ids() as $id ) { if ( isset( $it[ $id ] ) && ! isset( $p['done'][ $id ] ) && ( mxkt_aktuell()['id'] ?? '' ) !== $id && ! in_array( $id, $l, true ) ) { $l[] = $id; } }
	$p['aktiv'] = array_values( $l ); mxkt_prog_save( $p ); mxkt2_zurueck( 'tag', 'sofortok' );
} );
add_action( 'admin_post_mxkt2_sofort_plan', function () {
	mxkt_post_ok(); $l = mxkt_log(); $d = mxkt2_heute(); mxkt2_setzen( '_sofort', empty( $l[ $d ]['_sofort'] ) ? 1 : null ); mxkt2_zurueck( 'abend', 'planok' );
} );
function mxkt2_start_zeile() {
	$n = mxkt2_woche( '_sofort' ); return '<p class="mxor-se">🚀 Sofort-Pfad: ' . (int) $n . ' von 2 Nächten diese Woche · <a href="' . esc_url( mxkt_heute_url( 'abend' ) ) . '" style="color:inherit">Heute Nacht planen</a></p>';
}

// ---------------------------------------------------------------------------
// 2. Aufwach-Anker: nach jedem Aufwachen erst ein Check, dann still bleiben (falsche Erwachen sind oft der Türöffner)
// ---------------------------------------------------------------------------
function mxkt2_anker_html() {
	$n = mxkt2_woche( '_wanker' );
	return '<div class="mk2-k"><b>⚓ Aufwach-Anker</b><span class="mxnm-k">Nach jedem Aufwachen, auch mitten in der Nacht, bevor du dich bewegst:</span>'
		. '<ol class="mk2-sl" style="margin:6px 0 6px 18px"><li>Nicht bewegen, Augen zu, einmal tief atmen.</li><li>Nase zuhalten und versuchen einzuatmen. Geht es? Dann träumst du.</li><li>Augen auf: Hände ansehen, einen Text zweimal lesen. Bleibt alles gleich?</li><li>Bist du noch im Traum: ruhig bleiben, Hände reiben, Boden fühlen.</li></ol>'
		. '<span class="mxnm-k">Auch ein „falsches Erwachen“ (du wachst auf, und alles ist doch noch Traum) ist ein Türöffner. Wer jedes Aufwachen prüft, erkennt ihn.</span>'
		. '<span class="mk2-pt">' . (int) $n . ' mal in den letzten 7 Tagen</span>' . mxkt2_form( 'mxkt2_anker', array( 't' => 'nacht' ), '✓ Anker gemacht', 'mxnm-b zwei' ) . '</div>';
}
add_action( 'admin_post_mxkt2_anker', function () {
	mxkt_post_ok(); $d = mxkt2_heute(); $l = mxkt_log(); mxkt2_setzen( '_wanker', (int) ( $l[ $d ]['_wanker'] ?? 0 ) + 1 ); mxkt2_zurueck( sanitize_key( $_POST['t'] ?? 'nacht' ), 'ankok2' );
} );

// ---------------------------------------------------------------------------
// 3. Einschlaf-Labor: schnell (wieder) einschlafen trainieren
// ---------------------------------------------------------------------------
function mxkt2_einsch_methoden() { return array( 'mischen' => 'Kognitives Mischen: Wörter in zufällige Bilder zerlegen', 'koerper' => 'Körperreise: den Körper von den Füßen aufwärts loslassen', 'atem' => 'Ruhiges Atmen: lang ausatmen, Zählen bis 6' ); }
function mxkt2_einsch_dauern() { return array( '3' => 'Unter 5 Minuten', '8' => '5 bis 10 Minuten', '15' => '10 bis 20 Minuten', '30' => '20 bis 40 Minuten', '50' => 'Über 40 Minuten' ); }
function mxkt2_einsch_stand() {
	$s = array(); $n = 0;
	foreach ( mxkt_log() as $d => $x ) { if ( isset( $x['_einsch']['m'], $x['_einsch']['min'] ) ) { $s[ $x['_einsch']['m'] ][] = (int) $x['_einsch']['min']; $n++; } }
	return array( $n, $s );
}
function mxkt2_einsch_html() {
	$me = mxkt2_einsch_methoden(); $du = mxkt2_einsch_dauern(); list( $n, $s ) = mxkt2_einsch_stand();
	$h = '<h3>🌀 Einschlaf-Labor</h3><p class="mxnm-k">Wer nach der Technik schnell wieder einschläft, hat deutlich öfter Klarträume (in einer großen Studie 18 % statt 11 % der Morgen, wenn der Schlaf in unter 10 Minuten kam). Hier trainierst du drei Wege und findest heraus, welcher bei dir am schnellsten wirkt.</p>' . mxkt2_meldung();
	$h .= '<div class="mk2-k"><label for="mk2-em" class="mxnm-k"><b>Weg wählen</b></label><select id="mk2-em">';
	foreach ( $me as $k => $l ) { $h .= '<option value="' . esc_attr( $k ) . '">' . esc_html( $l ) . '</option>'; }
	$mi = array( 'Mischen: Denk dir ein Wort, zum Beispiel KERZE. Für jeden Buchstaben fällt dir ein Ding ein (K: Kuh, E: Esel …). Nimm dir pro Ding 5 bis 10 Sekunden Zeit, stell es dir kurz vor, und lass es wieder los. Es soll keine Geschichte entstehen. Das hält den Verstand beschäftigt und doch locker, so rutschst du in den Schlaf.', 'Körperreise: Spüre die Füße, löse sie ganz, dann Waden, Knie, Oberschenkel, Becken, Bauch, Brust, Hände, Arme, Schultern, Nacken, Gesicht. Bei jeder Stelle einmal ausatmen und das Gewicht loslassen. Du musst die Reise nicht zu Ende bringen.', 'Atmen: Atme durch die Nase ein und doppelt so lang durch den Mund oder die Nase aus. Zum Beispiel 3 Sekunden ein, 6 Sekunden aus. Zähle nur die Ausatmung. Mit jeder Runde wird der Körper schwerer.' );
	$h .= '</select><div class="mk2-bx" id="mk2-ei"></div><div class="mk2-wort" id="mk2-wo" style="display:none"></div><button type="button" class="mxnm-b zwei" id="mk2-wn" style="display:none">🔀 Neues Wort</button>'
		. '<button type="button" class="mxnm-b zwei" id="mk2-ev" data-t="🔊 Körperreise vorlesen" data-s="' . esc_attr( wp_json_encode( array( array( 'Leg dich bequem hin. Atme einmal tief ein und lang wieder aus.', 6 ), array( 'Spüre deine Füße. Lass sie schwer werden, und lass sie los.', 8 ), array( 'Spüre die Waden und die Knie. Atme aus, und lass los.', 8 ), array( 'Spüre die Oberschenkel und das Becken. Lass das Gewicht in die Matratze sinken.', 8 ), array( 'Spüre den Bauch und die Brust. Mit jedem Ausatmen wirst du schwerer.', 8 ), array( 'Spüre die Hände und die Arme. Lass sie ganz weich werden.', 8 ), array( 'Spüre die Schultern und den Nacken. Lass alles los.', 8 ), array( 'Spüre das Gesicht. Der Kiefer ist locker, die Augen ruhen.', 8 ), array( 'Du bist ganz schwer und ganz ruhig. Lass dich einfach hinübergleiten.', 10 ) ) ) ) . '" style="display:none">🔊 Körperreise vorlesen</button><ol class="mk2-sl" id="mk2-es" style="display:none;margin:8px 0 0 18px">';
	foreach ( array( 'Füße', 'Waden und Knie', 'Oberschenkel und Becken', 'Bauch und Brust', 'Hände und Arme', 'Schultern und Nacken', 'Gesicht', 'Ganz schwer, hinübergleiten' ) as $t ) { $h .= '<li>' . esc_html( $t ) . '</li>'; }
	$h .= '</ol>' . ( function_exists( 'mxco_url' ) ? '<a class="mxnm-b zwei" style="display:none;text-decoration:none" id="mk2-ea" href="' . esc_url( mxco_url( array( 'ansicht' => 'atmen' ) ) ) . '">🌬 Zur Atem-Seite</a>' : '' ) . '</div>';
	$h .= mxkt2_start_form( 'mxkt2_einsch', 'labor2', '<p class="mxnm-k"><b>Nach dem Einschlafen eintragen</b> (morgens oder nachts, grob geschätzt)</p><label class="mxnm-k" for="mk2-em2">Welchen Weg hast du benutzt?</label><select id="mk2-em2" name="m">' . implode( '', array_map( function ( $k, $l ) { return '<option value="' . esc_attr( $k ) . '">' . esc_html( $l ) . '</option>'; }, array_keys( $me ), $me ) ) . '</select><label class="mxnm-k" for="mk2-ed" style="display:block;margin-top:8px">Wie lange hat es bis zum Einschlafen gedauert?</label><select id="mk2-ed" name="min">' . implode( '', array_map( function ( $k, $l ) { return '<option value="' . esc_attr( $k ) . '"' . ( '8' === (string) $k ? ' selected' : '' ) . '>' . esc_html( $l ) . '</option>'; }, array_keys( $du ), $du ) ) . '</select>', 'Eintragen' );
	if ( $n >= 3 ) {
		$h .= '<div class="mk2-k"><b>Deine Auswertung (' . (int) $n . ' Einträge)</b>'; $best = ''; $bw = 999;
		foreach ( $me as $k => $l ) { if ( empty( $s[ $k ] ) ) { continue; } $a = array_sum( $s[ $k ] ) / count( $s[ $k ] ); $h .= '<span class="mxnm-k">' . esc_html( strtok( $l, ':' ) ) . ': im Schnitt etwa ' . (int) round( $a ) . ' Minuten (' . count( $s[ $k ] ) . ' Mal)</span>'; if ( count( $s[ $k ] ) >= 2 && $a < $bw ) { $bw = $a; $best = strtok( $l, ':' ); } }
		if ( '' !== $best ) { $h .= '<span class="mxnm-gr" style="font-size:19px">Bei dir am schnellsten: ' . esc_html( $best ) . '</span>'; }
		$h .= '</div>';
	} else { $h .= '<p class="mxnm-k">Nach 3 Einträgen siehst du hier, welcher Weg bei dir am schnellsten wirkt (bisher ' . (int) $n . ').</p>'; }
	$js = array( 'mi' => $mi, 'w' => array( 'Kerze', 'Wiese', 'Mondlicht', 'Schiff', 'Brücke', 'Sternenstaub', 'Garten', 'Fenster', 'Glocke', 'Muschel', 'Wolke', 'Laterne', 'Bergsee', 'Feder', 'Spiegel', 'Segel', 'Kristall', 'Nebel', 'Honig', 'Wasserfall' ) );
	return $h . '<script>(function(){var D=' . wp_json_encode( $js ) . ',E=document.getElementById("mk2-em");if(!E||E.getAttribute("data-i"))return;E.setAttribute("data-i","1");var I=document.getElementById("mk2-ei"),W=document.getElementById("mk2-wo"),N=document.getElementById("mk2-wn"),V=document.getElementById("mk2-ev"),S=document.getElementById("mk2-es"),A=document.getElementById("mk2-ea");
function nw(){var w=D.w[Math.floor(Math.random()*D.w.length)].toUpperCase();W.textContent=w.split("").join(" ")}
function zeig(){var k=E.selectedIndex;I.textContent=D.mi[k];var m=E.value;W.style.display=m==="mischen"?"block":"none";N.style.display=m==="mischen"?"inline-block":"none";V.style.display=m==="koerper"?"inline-block":"none";S.style.display=m==="koerper"?"block":"none";if(A)A.style.display=m==="atem"?"inline-block":"none";if(m==="mischen"&&!W.textContent)nw();if(window.mk2)window.mk2.stop(V)}
E.addEventListener("change",zeig);N.addEventListener("click",nw);V.addEventListener("click",function(){if(window.mk2)window.mk2.play(V,S)});zeig()})();</script>';
}
add_action( 'admin_post_mxkt2_einsch', function () {
	mxkt_post_ok(); $m = sanitize_key( $_POST['m'] ?? '' ); $min = (string) (int) ( $_POST['min'] ?? 0 );
	if ( isset( mxkt2_einsch_methoden()[ $m ], mxkt2_einsch_dauern()[ $min ] ) ) { mxkt2_setzen( '_einsch', array( 'm' => $m, 'min' => (int) $min ) ); }
	mxkt2_zurueck( 'labor2', 'einsok' );
} );

// ---------------------------------------------------------------------------
// 4. Traumprobe: traumartige Szenen mit Unmöglichem, in denen man den Check übt (3 zur Auswahl)
// ---------------------------------------------------------------------------
function mxkt2_orte() { return array( 'haus' => 'Ein Haus mit vielen Zimmern (Kindheit, Wohnung, Villa)', 'wasser' => 'Am Wasser (Meer, See, Fluss)', 'stadt' => 'Eine Stadt bei Nacht', 'natur' => 'Wald, Wiese oder Berge', 'reise' => 'Unterwegs (Bahnhof, Flughafen, Straße)' ); }
function mxkt2_stimmungen() { return array( 'ruhig' => 'Ruhig und weich', 'neugierig' => 'Neugierig und leicht', 'geheimnis' => 'Geheimnisvoll', 'warm' => 'Warm und geborgen' ); }
function mxkt2_zeichen_namen() {
	$o = array(); if ( function_exists( 'mxkl_zeichen' ) ) { foreach ( (array) mxkl_zeichen() as $z ) { $n = trim( (string) ( is_array( $z ) ? ( $z['n'] ?? '' ) : $z ) ); if ( '' !== $n ) { $o[] = mb_substr( $n, 0, 40 ); } } }
	return array_slice( array_values( array_unique( $o ) ), 0, 6 );
}
function mxkt2_szenen_fest( $z ) {
	$a = '' !== ( $z[0] ?? '' ) ? $z[0] : 'ein Gegenstand aus deinem Alltag'; $b = '' !== ( $z[1] ?? '' ) ? $z[1] : $a;
	return array(
		array( 't' => 'Das Haus mit den vielen Türen', 'x' => 'Du stehst in einem Flur, den du zu kennen glaubst. Das Licht kommt von nirgendwo und wirft keine Schatten. Vor dir liegt ' . $a . ', größer, als es sein dürfte. An der Wand tickt eine Uhr mit dreizehn Zahlen, und ihre Zeiger drehen sich langsam rückwärts. Jede Tür, an der du vorbeigehst, steht offen, und hinter jeder liegt derselbe Raum. Du hörst Wasser, obwohl der Boden trocken ist. Du gehst weiter und fragst dich, wie du eigentlich hierher gekommen bist.' ),
		array( 't' => 'Der Bahnhof am Meer', 'x' => 'Du wartest auf einem Bahnsteig, der mitten im Wasser endet. Das Meer steht still wie Glas. Auf der Anzeigetafel wechseln die Buchstaben, sobald du sie ansiehst. Der Zug, der einfährt, hat keine Räder, er gleitet knapp über der Oberfläche. Neben dir steht jemand, den du gut kennst, doch sein Gesicht bleibt unscharf, wenn du direkt hinsiehst. In deiner Tasche spürst du ' . $b . '. Du hältst ein Ticket in der Hand, und die Schrift darauf verändert sich, während du sie liest.' ),
		array( 't' => 'Der Garten bei Nacht', 'x' => 'Du gehst durch einen Garten, in dem zugleich Tag und Nacht ist: Der Himmel ist tiefschwarz, aber jede Blume leuchtet, als stünde sie im Sonnenlicht. Der Pfad führt bergauf, doch die Stufen unter deinen Füßen gehen nach unten. Ein Schild trägt ein einziges Wort. Du liest es zweimal, und es ist jedes Mal ein anderes. Am Wegrand liegt ' . $a . ' und scheint leise zu atmen. Irgendwo sagt jemand deinen Namen, die Stimme kommt aus dem Boden.' ),
	);
}
function mxkt2_szenen_laden() { $m = get_user_meta( get_current_user_id(), 'mxkl2_sz', true ); $m = is_array( $m ) ? $m : array(); return $m; }
function mxkt2_probe_frei_html() {
	$m = mxkt2_szenen_laden(); $s = (array) ( $m['s'] ?? array() ); $n = mxkt2_woche( '_probe' ); $zn = mxkt2_zeichen_namen(); $nm = esc_html( mxkt_name() );
	$h = '<p class="mxnm-k">Eine einzelne Szene üben, wann immer du magst: Du wählst ein Traumzeichen oder tippst eins ein, und ' . $nm . ' schreibt dir drei kurze Szenen mit Unmöglichem. Du gehst hinein, machst mitten drin den Check und prüfst, was nicht stimmt. Ziel: 5 Minuten, gern mehrmals pro Woche.</p>' . mxkt2_meldung();
	$h .= '<span class="mk2-pt">' . esc_html( mxkt2_punkte( $n, 3 ) ) . ' ' . (int) $n . ' von 3 Proben in den letzten 7 Tagen</span>';
	if ( ! $s ) { $s = mxkt2_szenen_fest( $zn ); $fest = true; } else { $fest = false; }
	$h .= '<div class="mk2-k" id="mk2-pr" data-s="' . esc_attr( wp_json_encode( array_values( $s ) ) ) . '"><b>Drei Szenen zur Auswahl</b><div class="mk2-wa">';
	foreach ( array_values( $s ) as $i => $x ) { $h .= '<button type="button" class="mxnm-b zwei" data-i="' . (int) $i . '">' . esc_html( $x['t'] ) . '</button>'; }
	$h .= '</div><div class="mk2-bx" id="mk2-px" style="display:none"></div><div class="mk2-wa" id="mk2-pa" style="display:none"><button type="button" class="mxnm-b zwei" id="mk2-pv" data-t="🔊 Vorlesen">🔊 Vorlesen</button><button type="button" class="mxnm-b" id="mk2-pg">Ich bin in der Szene</button></div>'
		. '<div class="mk2-bx" id="mk2-pc" style="display:none"><p class="mxnm-gr" style="font-size:20px">Jetzt der Check, mitten in der Szene:</p><p class="mxnm-k">Nase zuhalten und versuchen einzuatmen. Sieh dich um: Was ist hier unmöglich? Wie bist du hierher gekommen?</p><div class="mxnm-cd" id="mk2-pt" style="font-size:2.4rem">5</div>'
		. mxkt2_start_form( 'mxkt2_probe_ok', 'probe', '', '✓ Check in der Szene gemacht' ) . '</div></div>';
	$op = ''; foreach ( mxkt2_orte() as $k => $l ) { $op .= '<option value="' . esc_attr( $k ) . '">' . esc_html( $l ) . '</option>'; }
	$os = ''; foreach ( mxkt2_stimmungen() as $k => $l ) { $os .= '<option value="' . esc_attr( $k ) . '">' . esc_html( $l ) . '</option>'; }
	$zo = '<option value="">– keins –</option>'; foreach ( $zn as $z ) { $zo .= '<option value="' . esc_attr( $z ) . '">' . esc_html( $z ) . '</option>'; }
	$inner = ( $zn ? '<label class="mxnm-k" for="mk2-z1">Dein Traumzeichen (aus deinen Träumen)</label><select id="mk2-z1" name="z1">' . $zo . '</select><label class="mxnm-k" for="mk2-z2" style="display:block;margin-top:8px">Ein zweites Traumzeichen (freiwillig)</label><select id="mk2-z2" name="z2">' . $zo . '</select>' : '' )
		. '<label class="mxnm-k" for="mk2-zf" style="display:block;margin-top:8px">' . ( $zn ? 'Oder etwas Eigenes' : 'Dein Traumzeichen oder etwas Eigenes' ) . ' (frei tippen)</label><input type="text" id="mk2-zf" name="zf" maxlength="80" placeholder="zum Beispiel: eine Treppe, mein Hund, ein Fahrstuhl" style="width:100%">'
		. '<label class="mxnm-k" for="mk2-or" style="display:block;margin-top:10px">Ohne Traumzeichen: Ort</label><select id="mk2-or" name="ort">' . $op . '</select><label class="mxnm-k" for="mk2-st" style="display:block;margin-top:8px">Stimmung</label><select id="mk2-st" name="st">' . $os . '</select>';
	$h .= '<div class="mk2-k"><b>Neue Szenen von ' . $nm . '</b><span class="mxnm-k">Wähle ein Traumzeichen aus deinen Träumen oder tippe ein eigenes. ' . $nm . ' baut es in drei Szenen ein, das Zeichen bleibt, die Szene darum ist jedes Mal neu. Hast du noch keins, genügen Ort und Stimmung.</span>'
		. mxkt2_start_form( 'mxkt2_szenen', 'probe', $inner, '✨ Drei neue Szenen schreiben', 'mxnm-b', 'Bitte warten … ' . mxkt_name() . ' schreibt gerade deine drei Szenen. Das dauert bis zu einer Minute. Bitte diese Seite nicht schließen.' ) . '<span class="mxnm-k">' . ( $fest ? 'Gerade siehst du feste Beispielszenen.' : 'Neue Szenen brauchen einen Moment.' ) . '</span></div>';
	return $h . '<script>(function(){var R=document.getElementById("mk2-pr");if(!R||R.getAttribute("data-i"))return;R.setAttribute("data-i","1");var S=JSON.parse(R.getAttribute("data-s")),X=document.getElementById("mk2-px"),A=document.getElementById("mk2-pa"),C=document.getElementById("mk2-pc"),V=document.getElementById("mk2-pv"),G=document.getElementById("mk2-pg"),T=document.getElementById("mk2-pt"),ti=null,cur=-1;
function stop(){if(ti){clearInterval(ti);ti=null}try{if(window.speechSynthesis)speechSynthesis.cancel()}catch(e){}V.textContent=V.getAttribute("data-t")}
R.querySelectorAll(".mk2-wa button[data-i]").forEach(function(b){b.addEventListener("click",function(){stop();cur=parseInt(b.getAttribute("data-i"),10);R.querySelectorAll(".mk2-wa button[data-i]").forEach(function(e){e.classList.toggle("an",e===b)});X.textContent=S[cur].x;X.style.display="block";A.style.display="flex";C.style.display="none"})});
V.addEventListener("click",function(){if(!window.speechSynthesis||cur<0)return;if(speechSynthesis.speaking){stop();return}var u=new SpeechSynthesisUtterance(S[cur].x);u.lang="de-DE";u.rate=.8;u.volume=.7;u.onend=function(){V.textContent=V.getAttribute("data-t")};V.textContent="⏹ Stopp";speechSynthesis.speak(u)});
G.addEventListener("click",function(){stop();C.style.display="block";var n=5;T.textContent=n;ti=setInterval(function(){n--;if(n<=0){clearInterval(ti);ti=null;T.textContent="Jetzt";try{if(navigator.vibrate)navigator.vibrate([200,100,200])}catch(e){}}else T.textContent=n},1000)});
if(!window.speechSynthesis)V.style.display="none"})();</script>';
}

// ---------------------------------------------------------------------------
// 4b. Traumprobe-Programm: vier Wochen, 12 Sitzungen, angelehnt an die VR-Studie (Radboud-Universität, 2021)
// Woche 1 und 2: ein Café, das in jeder Sitzung ein Stück verrückter wird. Woche 3 und 4: wechselnde, vielschichtigere Szenen.
// ---------------------------------------------------------------------------
function mxkt2_prog_laden() { $m = get_user_meta( get_current_user_id(), 'mxkl2_prog', true ); $m = is_array( $m ) ? $m : array(); $m['done'] = array_values( (array) ( $m['done'] ?? array() ) ); return $m; }
function mxkt2_prog_speichern( $m ) { update_user_meta( get_current_user_id(), 'mxkl2_prog', $m ); }
function mxkt2_prog_orte() { return array( 'Ein großer Bahnhof mit vielen Gleisen', 'Eine endlose Bibliothek', 'Ein Schiff auf ruhiger See', 'Ein Markt in einer fremden Stadt', 'Ein Hochhaus mit vielen Stockwerken', 'Ein Garten mit Glashäusern' ); }
function mxkt2_prog_veraend() {
	return array( 'Die Wanduhr tickt, und du bemerkst erst nach einer Weile, dass sich der Sekundenzeiger langsam rückwärts dreht.', 'Die Uhr über der Tür hat plötzlich dreizehn Zahlen, und alle Zeiger laufen rückwärts.', 'Mehrere Gäste sitzen ganz still da und starren dich an, ohne ein einziges Mal zu blinzeln.', 'Als du dich umdrehst, hat sich ein Gast verändert: Er sitzt steif und glatt da, ohne Gesicht, wie eine Schaufensterpuppe.', 'Eine Tasse löst sich von deinem Tablett und schwebt langsam nach oben, als ließe die Schwerkraft nach.', 'Der Tee in deiner Kanne fließt als dünner Strahl aufwärts bis zur Decke.', 'Die Schrift auf der Speisekarte verändert sich, während du sie liest, und alle Gäste sind jetzt Puppen, die sich leise zu dir drehen.', 'Du gehst fast schwebend, und die Fenster zeigen plötzlich ein stilles Meer statt der Straße.' );
}
function mxkt2_prog_fest( $n, $stufe, $zn ) {
	$z = '' !== ( $zn[0] ?? '' ) ? $zn[0] : 'ein Gegenstand aus deinem Alltag';
	$b = array(
		array( 'Die Tür zum Café', 'Du öffnest eine schwere Holztür. Warme Luft schlägt dir entgegen, es riecht nach Kaffee, Zimt und frischem Gebäck. Hinter der Theke blitzt Messing, an den Fenstern liegt mildes Winterlicht. Du bindest dir eine Schürze um: Heute bist du hier die Bedienung. Spür den rauen Stoff unter deinen Fingern.' ),
		array( 'Der Tresen', 'Auf dem Tresen stehen Tassen in Reihen, jede mit einem feinen Dampffaden. Du nimmst ein Tablett und spürst sein Gewicht und das kühle Metall. Ein Zettel liegt bereit mit der ersten Bestellung, die Handschrift ist rund und ordentlich. Irgendwo klirrt leise ein Löffel.' ),
		array( 'Die ersten Gäste', 'Am Fenster sitzt ein Paar, ein älterer Herr liest Zeitung, Studierende teilen sich einen langen Tisch. Stimmengemurmel füllt den Raum wie warmes Wasser. Du trägst das Tablett durch die Reihen, vorbei an Stuhlbeinen, Taschen und einem schlafenden Hund unter einem Tisch.' ),
		array( 'Der Kuchen', 'Du stellst Tee und Kuchen ab: Puderzucker, ein Hauch von Zitrone, ein einzelner Krümel auf dem dunklen Holz. Jemand sagt leise Danke. Du merkst, wie ruhig und gleichmäßig du atmest, und du schaust dich in Ruhe um, so wie du dich in einem vertrauten Raum umsiehst.' ),
		array( 'Das Fenster', 'Du stellst dich ans Fenster. Draußen geht jemand mit einem Schirm vorbei, Tropfen laufen am Glas hinunter. Dein Spiegelbild liegt blass über der Straße. Du siehst genauer hin: Wie sieht dein eigenes Gesicht dort aus? Und die Straße dahinter?' ),
		array( 'Die Küche', 'Eine Schwingtür führt in die Küche: Dampf, Metall, ein Radio, das leise läuft. Ein Koch wendet etwas in der Pfanne und nickt dir zu. Du holst eine Kanne Tee und spürst die Wärme durch das Porzellan in deine Hände ziehen.' ),
		array( 'Der Hinterraum', 'Du trägst die Kanne in einen kleinen Nebenraum mit Samtsesseln und gedämpftem Licht. Auf einem Regal stehen Bücher und eine Kerze. Alles wirkt vertraut und doch ein wenig anders als vorhin. Du gehst langsam, schaust nach oben, nach unten, zur Seite.' ),
		array( 'Die Bestellung', 'Eine Frau winkt dich heran und bestellt etwas, das du zuerst nicht verstehst. Du beugst dich vor, hörst genauer hin, und ihre Stimme klingt wie durch Wasser. Du notierst die Bestellung und siehst auf deine eigene Hand: Wie viele Finger zählst du, und sieht sie so aus wie immer?' ),
		array( 'Der große Tisch', 'Am großen Tisch in der Mitte sind inzwischen alle Plätze besetzt. Du stellst Tassen ab, eine nach der anderen, und schaust dabei in die Gesichter. Du erinnerst dich nicht mehr genau, wie du heute hierhergekommen bist. Du denkst darüber nach und lässt die Frage in dir arbeiten.' ),
		array( 'Das Gepäck', 'Neben der Tür steht ein Gepäckstück, das dir seltsam bekannt vorkommt. Es erinnert dich an ' . $z . '. Du trittst näher, berührst es und prüfst, ob sich die Berührung echt anfühlt, kühl, rau, schwer.' ),
		array( 'Die Treppe', 'Hinter dem Tresen führt eine Wendeltreppe nach oben, die du bisher nie bemerkt hast. Du stellst den Fuß auf die erste Stufe und gehst langsam hinauf, Hand am Geländer. Du zählst die Stufen mit und achtest darauf, ob die Zahl stimmt.' ),
		array( 'Der Moment der Frage', 'Oben bleibst du stehen. Von hier siehst du das ganze Café, die Tische, die Gäste, die Uhr, das Licht. Du atmest ruhig und stellst dir mit voller Aufmerksamkeit eine einzige Frage: Träume ich gerade? Du hältst dir die Nase zu und atmest einen Moment durch sie ein, und du achtest auf alles, was nicht stimmt.' ),
	);
	$v = mxkt2_prog_veraend(); $akt = $n <= 6 ? max( 1, $stufe ) : 8; $anz = $n <= 8 ? $n : 8;
	return $b; // Aufbereitung in mxkt2_prog_stationen_fest
}
function mxkt2_prog_stationen_fest( $n, $zn ) {
	$b = mxkt2_prog_fest( $n, $n, $zn ); $v = mxkt2_prog_veraend(); $akt = $n <= 6 ? $n : 8; $cnt = (int) ( mxkt2_prog_laden()['dauer'] ?? 30 ) >= 45 ? 12 : 8; $o = array();
	for ( $i = 0; $i < $cnt; $i++ ) { $o[] = $b[ (int) floor( $i * 12 / $cnt ) ]; }
	$ab = (int) ceil( $cnt / 3 ); foreach ( $o as $i => $s ) { $j = $i - $ab; if ( $j >= 0 && $j < $akt && isset( $v[ $j ] ) ) { $o[ $i ][1] .= ' ' . $v[ $j ]; } }
	$r = array(); foreach ( $o as $s ) { $r[] = array( 't' => $s[0], 'x' => $s[1] ); } return $r;
}
function mxkt2_prog_texte() {
	static $d = null; if ( null === $d ) { $f = dirname( __DIR__ ) . '/data/traumprobe-sitzungen.json'; $d = is_readable( $f ) ? json_decode( (string) file_get_contents( $f ), true ) : array(); if ( ! is_array( $d ) ) { $d = array(); } }
	return $d;
}
function mxkt2_prog_stationen( $n, $dauer, $zn ) {
	$t = mxkt2_prog_texte(); $s = $t[ $n ] ?? ( $t[ (string) $n ] ?? null );
	if ( ! $s || empty( $s['st'] ) ) { return array( mxkt2_prog_stationen_fest( $n, $zn ), false ); }
	$r = array(); foreach ( $s['st'] as $x ) { if ( $dauer >= 45 || ! empty( $x['k'] ) ) { $r[] = array( 't' => (string) $x['t'], 'x' => (string) $x['x'] ); } }
	$z = trim( (string) ( $zn[0] ?? '' ) ); $pos = $dauer >= 45 ? 5 : 3;
	if ( '' !== $z && isset( $r[ $pos ] ) ) { $r[ $pos ]['x'] .= ' Dir fällt etwas auf, das dich an „' . $z . '“ erinnert, und es ist ein wenig anders, als es sein sollte.'; }
	return array( $r, true );
}
function mxkt2_kachel( $id, $ic, $t, $u ) { return '<button type="button" class="mk2-kt" data-po="' . esc_attr( $id ) . '"><span class="mk2-ki">' . $ic . '</span><span class="mk2-kx"><b>' . esc_html( $t ) . '</b><small>' . esc_html( $u ) . '</small></span></button>'; }
function mxkt2_popup( $id, $t, $inhalt ) { return '<div class="mk2-po" id="mk2-po-' . esc_attr( $id ) . '"><div class="mk2-pi"><button type="button" class="mk2-pz" aria-label="Schließen">✕ Schließen</button>' . ( '' !== $t ? '<h3>' . esc_html( $t ) . '</h3>' : '' ) . $inhalt . '</div></div>'; }
function mxkt2_prog_sess( $rt = 'probe' ) {
	$m = mxkt2_prog_laden(); $nd = count( $m['done'] ); $n = min( 12, $nd + 1 ); $fertig = $nd >= 12; $sz = (array) ( $m['sz'] ?? array() ); $zn = mxkt2_zeichen_namen(); $h = '';
	$rtf = 'tag' === $rt ? '<input type="hidden" name="rt" value="tag">' : '';
	if ( ! empty( $sz['st'] ) && (int) ( $sz['n'] ?? 0 ) === $n && ! $fertig ) {
		$cnt = count( $sz['st'] ); $sek = (int) round( (int) $sz['dauer'] * 60 / max( 1, $cnt ) );
		$h .= '<div class="mk2-k" id="mk2-pg" data-s="' . esc_attr( wp_json_encode( array_values( $sz['st'] ) ) ) . '" data-sek="' . (int) $sek . '"><b>Sitzung ' . (int) $n . ' von 12 · ' . esc_html( (string) ( mxkt2_prog_texte()[ $n ]['titel'] ?? ( $n <= 6 ? 'das Café' : 'wechselnde Szenen' ) ) ) . '</b><span class="mxnm-k">Setz oder leg dich bequem hin. Schließ die Augen oder lies in Ruhe und geh in Gedanken hinein, als wärst du wirklich dort.</span><div class="mk2-bx" id="mk2-pgt"></div><span class="mk2-pt" id="mk2-pgz"></span>'
			. '<div class="mk2-wa"><button type="button" class="mxnm-b zwei" id="mk2-pgv" data-t="🔊 Vorlesen">🔊 Vorlesen</button><button type="button" class="mxnm-b" id="mk2-pgw">Weiter</button></div>'
			. '<div id="mk2-pgf" style="display:none">' . mxkt2_start_form( 'mxkt2_prog_ok', 'probe', $rtf, '✓ Sitzung abschließen' ) . '</div></div>';
	} elseif ( ! $fertig ) {
		$tx = mxkt2_prog_texte(); $au = (string) ( $tx[ $n ]['aufgabe'] ?? '' );
		$h .= '<div class="mk2-k"><b>Sitzung ' . (int) $n . ' von 12 starten</b><span class="mxnm-k">' . ( $n <= 6 ? 'Heute geht es wieder ins Café Spinoza.' : 'Heute wartet ein neuer Schauplatz.' ) . ( '' !== $au ? ' <b>Deine Aufgabe:</b> ' . esc_html( $au ) : '' ) . ( $zn ? ' Dein Traumzeichen taucht beiläufig auf.' : '' ) . '</span>'
			. mxkt2_start_form( 'mxkt2_prog_neu', 'probe', $rtf . '<label class="mxnm-k" for="mk2-pd">Wie lange?</label><select id="mk2-pd" name="dauer"><option value="30">30 Minuten (8 Stationen)</option><option value="45" selected>45 Minuten (12 Stationen, wie in der Studie)</option></select>', '🎭 Sitzung ' . (int) $n . ' beginnen' ) . '</div>';
	}
	return $h;
}
function mxkt2_prog_js() {
	$h = '<script>(function(){var R=document.getElementById("mk2-pg");if(!R||R.getAttribute("data-i"))return;R.setAttribute("data-i","1");var S=JSON.parse(R.getAttribute("data-s")),E=parseInt(R.getAttribute("data-sek"),10)||200,X=document.getElementById("mk2-pgt"),Z=document.getElementById("mk2-pgz"),W=document.getElementById("mk2-pgw"),V=document.getElementById("mk2-pgv"),F=document.getElementById("mk2-pgf"),i=0,ti=null,r=0;
function mm(s){return Math.floor(s/60)+":"+("0"+(s%60)).slice(-2)}function stop(){try{if(window.speechSynthesis)speechSynthesis.cancel()}catch(e){}V.textContent=V.getAttribute("data-t")}
function zeig(){stop();if(ti){clearInterval(ti);ti=null}X.textContent=S[i].t+"\n\n"+S[i].x+"\n\n🔍 Halte kurz inne und sieh genau hin: Was stimmt hier nicht? Frag dich ernsthaft: Träume ich? Mach den Check (Nase zuhalten, atmen, Hände ansehen). Dann geh langsam weiter in der Szene.";r=E;Z.textContent="Station "+(i+1)+" von "+S.length+" · Bleib etwa "+mm(r)+" in der Szene";W.style.display=i>=S.length-1?"none":"block";F.style.display=i>=S.length-1?"block":"none";ti=setInterval(function(){r--;if(r<=0){clearInterval(ti);ti=null;Z.textContent="Station "+(i+1)+" von "+S.length+" · Du kannst weitergehen";try{if(navigator.vibrate)navigator.vibrate(200)}catch(e){}}else Z.textContent="Station "+(i+1)+" von "+S.length+" · Bleib etwa "+mm(r)+" in der Szene"},1000)}
W.addEventListener("click",function(){if(i<S.length-1){i++;zeig()}});V.addEventListener("click",function(){if(!window.speechSynthesis)return;if(speechSynthesis.speaking){stop();return}var u=new SpeechSynthesisUtterance(S[i].x);u.lang="de-DE";u.rate=.8;u.volume=.7;u.onend=function(){V.textContent=V.getAttribute("data-t")};V.textContent="⏹ Stopp";speechSynthesis.speak(u)});
if(!window.speechSynthesis)V.style.display="none";zeig()})();</script>';
	return $h;
}
// Aktuelle Traumprobe-Sitzung als Karte (Reiter Tagsüber): eigene Element-IDs, damit nichts doppelt vorkommt
function mxkt2_prog_karte() { return str_replace( array( 'mk2-pg', 'mk2-pd' ), array( 'mk2-pgx', 'mk2-pdx' ), mxkt2_prog_sess( 'tag' ) . mxkt2_prog_js() ); }
function mxkt2_prog_html() {
	$m = mxkt2_prog_laden(); $nd = count( $m['done'] ); $n = min( 12, $nd + 1 ); $fertig = $nd >= 12; $sz = (array) ( $m['sz'] ?? array() ); $nm = esc_html( mxkt_name() );
	$wo = (int) ceil( min( 12, max( 1, $n ) ) / 3 ); $zn = mxkt2_zeichen_namen();
	$pk1 = '<div class="mk2-k"><b>Die Studie dahinter</b><span class="mxnm-k">Forschende der Radboud-Universität (Niederlande) wollten wissen, ob der Check „Träume ich?“ besser wirkt, wenn man ihn in traumartigen Situationen übt. Im Alltag ist alles zu normal, im Traum dagegen ist vieles seltsam. 39 Menschen mit wenig Klartraum-Erfahrung bildeten drei Gruppen mit je 13 Personen: Virtual Reality, klassisches Klartraum-Training und eine Gruppe ohne Training. Vorher gab es eine Woche ohne Training als Vergleichswert. Die VR-Gruppe machte vier Wochen lang <b>drei Sitzungen pro Woche à 45 Minuten</b> mit einem VR-Headset. In <b>Woche 1 und 2</b> spielte sie immer dasselbe Café-Szenario: Man bedient Gäste, und die Welt wird nach und nach seltsamer. Uhren laufen rückwärts, Gäste starren oder werden zu Schaufensterpuppen, die Schwerkraft fällt aus. Die Veränderungen geschahen außerhalb des Blickfelds und fielen nur auf, wenn man genau hinsah. In <b>Woche 3 und 4</b> kamen schwierigere, optisch abwechslungsreichere Spiele. Beide Trainingsgruppen fragten sich außerdem <b>5 bis 10 Mal am Tag „Träume ich?“</b>, auch in bizarren Situationen, und protokollierten es mit dem Handy (im Schnitt rund 8 Mal). Alle führten ein <b>tägliches Traumtagebuch</b>. Ergebnis: Die VR-Gruppe hatte danach mehr Klartraum-Erfahrung als die Gruppe ohne Training, und die drei im Schlaflabor per Augensignal bestätigten Klarträume gab es nur in der VR-Gruppe. Gegenüber dem klassischen Training war der Unterschied aber nicht sicher. Es war eine kleine Studie, und es ist offen, ob die Inhalte oder ein traumähnlicher Zustand nach den Sitzungen wirkten. Ein vielversprechender Ansatz, kein Beweis.</span></div>';
	$pk2 = '<div class="mk2-k"><b>So machen wir es hier</b><span class="mxnm-k">Wir haben kein VR-Headset. ' . $nm . ' führt dich stattdessen durch dieselbe Art von Szenen in deiner Vorstellung: ' . $nm . ' führt dich Station für Station, du gehst hinein, siehst dich um und machst den Check. Der Aufbau folgt der Studie: 12 Sitzungen, 3 pro Woche (gern öfter), 30 oder 45 Minuten. <b>Woche 1 und 2:</b> dasselbe Café, in jeder Sitzung etwas verrückter. <b>Woche 3 und 4:</b> wechselnde, vielschichtigere Schauplätze. Dazu der tägliche Reality-Check mit Zähler und das Traumtagebuch in den Kacheln unten.</span></div>';
	$h = '<h3>🎭 Traumprobe-Programm</h3><div class="mk2-ks">' . mxkt2_kachel( 'studie', '📖', 'Was ist das Traumprobe-Programm?', 'Die Studie dahinter' ) . mxkt2_kachel( 'so', '🧭', 'So funktioniert die Traumprobe', 'Aufbau in 12 Sitzungen' ) . '</div>'
		. '<span class="mk2-pt">' . esc_html( mxkt2_punkte( $nd, 12 ) ) . ' ' . (int) $nd . ' von 12 Sitzungen' . ( $fertig ? ' · geschafft' : ' · als Nächstes Woche ' . (int) $wo . ', Sitzung ' . (int) $n ) . '</span>';
	if ( $fertig ) {
		$h .= '<div class="mk2-k"><b>✓ Programm geschafft</b><span class="mxnm-k">Du hast alle 12 Sitzungen gemacht. Du kannst weiterüben: Die Sitzungen bleiben abwechslungsreich.</span>' . mxkt2_start_form( 'mxkt2_prog_neustart', 'probe', '', 'Noch einmal von vorn beginnen', 'mxnm-b zwei' ) . '</div>';
	}
	$h .= mxkt2_prog_sess( 'probe' );
	// Reality-Check mit Zähler und Traumtagebuch direkt darunter
	$zk = ''; if ( function_exists( 'mxz_c' ) && function_exists( 'mxz_stand' ) && function_exists( 'mxz_form' ) ) { $c = mxz_c( 'reality' ); if ( $c ) { $sd = mxz_stand( get_current_user_id(), $c ); $zk = '<span class="mk2-pt">Heute: ' . esc_html( $sd['heute_txt'] ) . ' · Ziel: 5 bis 10 Mal</span>' . mxz_form( 'mxz_plus', $c, $c['knopf'], 'mxnm-b', array( 'art' => 'a', 'zurueck' => home_url( add_query_arg( null, null ) ) . ( false === strpos( (string) add_query_arg( null, null ), 'po=' ) ? ( false === strpos( (string) add_query_arg( null, null ), '?' ) ? '?' : '&' ) . 'po=rc' : '' ) ) ); } }
	$rc = '<div class="mk2-k"><b>🔍 Der tägliche Reality-Check: 5 bis 10 Mal am Tag</b><span class="mxnm-k">So geht er genau, jedes Mal in dieser Reihenfolge:</span><ol class="mk2-sl" style="margin:6px 0 6px 18px"><li><b>Innehalten und ernsthaft fragen:</b> „Träume ich gerade?“ Nicht nur aufsagen, sondern wirklich prüfen.</li><li><b>Nase zuhalten:</b> Halte dir Nase und Mund zu und versuche einzuatmen. Im Traum geht es trotzdem.</li><li><b>Hände ansehen:</b> Zähle die Finger und schau, ob Form und Haut so aussehen wie immer.</li><li><b>Schrift oder Uhr zweimal lesen:</b> Verändert sie sich?</li><li><b>Fragen:</b> „Wie bin ich hierher gekommen?“ Dann tippst du auf den Zähler.</li></ol><span class="mxnm-k">Mach ihn besonders in seltsamen Momenten, so wie in der Studie.</span>' . $zk . '</div>';
	$tb = '<div class="mk2-k"><b>📓 Traumtagebuch: Traum von letzter Nacht eintragen</b><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="mk2-f"><input type="hidden" name="action" value="mxkt_nacht_traum"><input type="hidden" name="art" value="traum">' . wp_nonce_field( 'mxkt', '_wpnonce', true, false )
		. '<label class="mxnm-k" for="mk2-tt">Titel (ein Wort oder Bild)</label><input type="text" id="mk2-tt" name="titel" maxlength="60" autocomplete="off"><label class="mxnm-k" for="mk2-tx" style="display:block;margin-top:8px">Dein Traum, auch nur Fetzen oder Gefühle</label><textarea id="mk2-tx" name="t" rows="4" style="width:100%"></textarea><button class="mxnm-b">Im Traumtagebuch speichern</button></form></div>';
	$h .= '<div class="mk2-ks mk2-ks3">' . mxkt2_kachel( 'rc', '🔍', 'Reality-Check', '5 bis 10 Mal am Tag' ) . mxkt2_kachel( 'tb', '📓', 'Traumtagebuch', 'Traum eintragen' ) . mxkt2_kachel( 'frei', '🎭', 'Einzelne Szene frei üben', 'Mit deinen Traumzeichen' ) . '</div>'
		. mxkt2_popup( 'studie', '', $pk1 ) . mxkt2_popup( 'so', '', $pk2 ) . mxkt2_popup( 'rc', '', $rc ) . mxkt2_popup( 'tb', '', $tb ) . mxkt2_popup( 'frei', '🎭 Einzelne Szene üben', mxkt2_probe_frei_html() );
	$h .= mxkt2_prog_js();
	return $h;
}
add_action( 'admin_post_mxkt2_prog_neu', function () {
	mxkt_post_ok(); $m = mxkt2_prog_laden(); $n = min( 12, count( $m['done'] ) + 1 ); $dauer = 45 === (int) ( $_POST['dauer'] ?? 45 ) ? 45 : 30; $m['dauer'] = $dauer;
	mxkt2_prog_speichern( $m ); list( $st, $ki ) = mxkt2_prog_stationen( $n, $dauer, mxkt2_zeichen_namen() );
	$m['sz'] = array( 'n' => $n, 'dauer' => $dauer, 'st' => $st ); mxkt2_prog_speichern( $m ); mxkt2_zurueck_rt( $ki ? 'pgok' : 'pgfest' );
} );
add_action( 'admin_post_mxkt2_prog_ok', function () {
	mxkt_post_ok(); $m = mxkt2_prog_laden(); if ( ! empty( $m['sz']['st'] ) && count( $m['done'] ) < 12 ) { $m['done'][] = array( 'd' => mxkt2_heute(), 'n' => (int) $m['sz']['n'] ); }
	$m['sz'] = array(); mxkt2_prog_speichern( $m ); $d = mxkt2_heute(); $l = mxkt_log(); mxkt2_setzen( '_probe', (int) ( $l[ $d ]['_probe'] ?? 0 ) + 1 );
	$a = mxkt_aktive(); if ( isset( $a['c0b'] ) ) { $l = mxkt_log(); $l[ $d ]['c0b'] = array_merge( (array) ( $l[ $d ]['c0b'] ?? array() ), array( 'g' => 'ja' ) ); mxkt_log_save( $l ); }
	mxkt2_zurueck_rt( count( $m['done'] ) >= 12 ? 'pgfertig' : 'pgdone' );
} );
add_action( 'admin_post_mxkt2_prog_neustart', function () { mxkt_post_ok(); $m = mxkt2_prog_laden(); $m['done'] = array(); $m['sz'] = array(); mxkt2_prog_speichern( $m ); mxkt2_zurueck( 'probe', 'pgneu' ); } );
function mxkt2_probe_html() {
	return mxkt2_prog_html();
}
add_action( 'admin_post_mxkt2_szenen', function () {
	mxkt_post_ok(); $uid = get_current_user_id(); $m = mxkt2_szenen_laden(); $d = mxkt2_heute(); $n = ( $m['d'] ?? '' ) === $d ? (int) ( $m['n'] ?? 0 ) : 0;
	$ort = sanitize_key( $_POST['ort'] ?? '' ); $st = sanitize_key( $_POST['st'] ?? '' ); $orte = mxkt2_orte(); $stim = mxkt2_stimmungen(); $alle = mxkt2_zeichen_namen(); $sz = array();
	$zn = array(); foreach ( array( 'z1', 'z2' ) as $f ) { $v = sanitize_text_field( wp_unslash( $_POST[ $f ] ?? '' ) ); if ( '' !== $v && in_array( $v, $alle, true ) ) { $zn[] = $v; } }
	$fr = trim( mb_substr( sanitize_text_field( wp_unslash( $_POST['zf'] ?? '' ) ), 0, 80 ) ); if ( '' !== $fr ) { $zn[] = $fr; } $zn = array_slice( array_values( array_unique( $zn ) ), 0, 3 ); $meld = 'szfest';
	if ( $n < 5 && function_exists( 'mxw_claude' ) ) {
		$sys = 'Du bist ' . mxkt_name() . ', eine warme Klartraum-Lehrerin. Schreibe genau DREI kurze traumartige Übungsszenen auf Deutsch, je 70 bis 95 Wörter, in der Du-Form und Gegenwart, ruhig, bildhaft und mit allen Sinnen. Jede Szene baut die genannten Elemente ein und enthält genau zwei Unmöglichkeiten, die man nur bemerkt, wenn man genau hinsieht (zum Beispiel eine Uhr ohne Zeiger, Schrift, die sich beim Lesen verändert, eine Treppe, die nach unten nach oben führt, Schatten in die falsche Richtung, Wasser, das aufwärts fließt). Löse nichts auf, erkläre nichts, fordere nicht zu einem Check auf, das macht die App. Keine Gewalt, keine Angst, kein Horror. Format: Jede Szene beginnt mit einer Titelzeile aus 2 bis 4 Wörtern, danach der Text. Trenne die drei Szenen mit einer Zeile, die nur aus --- besteht. Kein weiterer Text.';
		$u = 'Traumzeichen der Schülerin (in jede Szene deutlich einbauen, es soll in jeder der drei Szenen auftauchen, aber auf unmögliche Weise): ' . ( $zn ? implode( '; ', $zn ) : 'keine, erfinde passende Elemente selbst' ) . "\nOrt: " . ( $zn ? 'frei, passend zum Zeichen' : ( $orte[ $ort ] ?? 'frei' ) ) . "\nStimmung: " . ( $stim[ $st ] ?? 'frei' );
		$r = mxw_claude( $sys, array( array( 'role' => 'user', 'content' => $u ) ), 900, 'klartraum' );
		if ( $r && ! empty( $r[0] ) ) {
			foreach ( preg_split( '/^\s*---\s*$/mu', (string) $r[1] ) as $blk ) { $z = preg_split( '/\R/u', trim( $blk ), 2 ); $t = trim( (string) ( $z[0] ?? '' ), " \t#*"); $x = trim( (string) ( $z[1] ?? '' ) ); if ( '' !== $t && mb_strlen( $x ) > 60 ) { $sz[] = array( 't' => mb_substr( sanitize_text_field( $t ), 0, 60 ), 'x' => mb_substr( sanitize_textarea_field( $x ), 0, 900 ) ); } }
			if ( 3 === count( $sz ) ) { $meld = 'szok'; $n++; } else { $sz = array(); }
		}
	}
	if ( 3 !== count( $sz ) ) { $sz = mxkt2_szenen_fest( $zn ); }
	update_user_meta( $uid, 'mxkl2_sz', array( 'd' => $d, 'n' => $n, 's' => $sz ) ); mxkt2_zurueck( 'probe', $meld );
} );
add_action( 'admin_post_mxkt2_probe_ok', function () {
	mxkt_post_ok(); $d = mxkt2_heute(); $l = mxkt_log(); mxkt2_setzen( '_probe', (int) ( $l[ $d ]['_probe'] ?? 0 ) + 1 );
	$it = mxkt_items(); $a = mxkt_aktive(); if ( isset( $a['c0b'] ) ) { $l = mxkt_log(); $alt = (array) ( $l[ $d ]['c0b'] ?? array() ); $l[ $d ]['c0b'] = array_merge( $alt, array( 'g' => 'ja' ) ); mxkt_log_save( $l ); }
	mxkt2_zurueck( 'probe', 'probeok' );
} );

// ---------------------------------------------------------------------------
// 5. Traum einpflanzen: Thema an der Schwelle zum Schlaf setzen (Prinzip des MIT-Geräts Dormio, ohne Gerät: Löffel oder Schlüssel)
// ---------------------------------------------------------------------------
function mxkt2_inkub_themen() {
	$o = array( 'klar' => 'Ich bin im Traum klar und wach', 'haende' => 'Meine Hände im Traum ansehen', 'fliegen' => 'Fliegen oder schweben', 'frage' => 'Eine Traumfigur etwas fragen' );
	foreach ( mxkt2_zeichen_namen() as $i => $z ) { $o[ 'z' . $i ] = 'Dein Traumzeichen: ' . $z; }
	$o['eigen'] = 'Eigenes Thema (unten eintippen)'; return $o;
}
function mxkt2_inkub_stand() { $n = 0; $ja = 0; foreach ( mxkt_log() as $x ) { if ( isset( $x['_inkub']['e'] ) ) { $n++; if ( 'ja' === $x['_inkub']['e'] ) { $ja++; } } } return array( $n, $ja ); }
function mxkt2_inkub_html() {
	$them = mxkt2_inkub_themen(); $l = mxkt_log(); $heute = (array) ( $l[ mxkt2_heute() ]['_inkub'] ?? array() ); $gest = (array) ( $l[ mxkt2_tag( -1 ) ]['_inkub'] ?? array() ); list( $n, $ja ) = mxkt2_inkub_stand();
	$h = '<h3>🌠 Traum einpflanzen · Hypnagogie-Training</h3><section class="mk2-sec"><div class="mk2-sh"><span class="mk2-sn">ℹ</span><h4>Worum es geht</h4></div><p class="mxnm-k"><b>Hypnagogie</b> heißt der Zustand kurz vor dem Einschlafen: Du bist noch halb wach, und Bilder, Klänge und Gedanken beginnen von selbst zu treiben. Genau hier trainierst du. Du setzt ein Thema, hältst es im Dämmern locker fest und lässt dich bewusst hineingleiten. Das ist ein <b>Gateway zu luziden Träumen</b>: Wer lernt, an dieser Schwelle wach zu bleiben, kann von dort direkt in einen Klartraum finden.</p><p class="mxnm-k">Am MIT zeigte das Gerät Dormio, dass ein Thema, das genau an dieser Schwelle gesetzt wird, deutlich öfter im Traum auftaucht. Hier machst du es ohne Gerät, mit einem Löffel oder Schlüssel in der Hand (der „Dalí-Trick“). Eine Übung, kein Versprechen.</p></section>' . mxkt2_meldung();
	$op = ''; foreach ( $them as $k => $t ) { $op .= '<option value="' . esc_attr( $k ) . '"' . ( ( $heute['k'] ?? '' ) === $k ? ' selected' : '' ) . '>' . esc_html( $t ) . '</option>'; }
	$h .= mxkt2_start_form( 'mxkt2_inkub', 'inkub', '<label class="mxnm-k" for="mk2-it"><b>Thema für heute Nacht</b></label><select id="mk2-it" name="k">' . $op . '</select><label class="mxnm-k" for="mk2-ie" style="display:block;margin-top:8px">Eigenes Thema (nur bei „Eigenes Thema“, ein Wort oder Bild)</label><input type="text" id="mk2-ie" name="e" maxlength="40" value="' . esc_attr( (string) ( $heute['ct'] ?? '' ) ) . '" placeholder="zum Beispiel Treppe, Delfin, Licht">', ! empty( $heute ) ? 'Thema ändern' : 'Thema für heute Nacht festlegen' );
	if ( ! empty( $heute['t'] ) ) { $h .= '<p class="mxnm-gr" style="font-size:20px">Heute Nacht: „' . esc_html( $heute['t'] ) . '“</p>'; }
	$st = array( array( 'Setz dich oder leg dich im zweiten Fenster (nach dem Wach-zurück-ins-Bett) bequem hin. Nimm einen Löffel oder Schlüssel locker in die Hand, die Hand über den Bettrand oder eine Schale, damit er laut fällt.', 8 ), array( 'Schließe die Augen und atme ruhig. Lass den Körper schwer werden.', 8 ), array( 'Denke dein Thema als kleines Bild mit allen Sinnen. Sag es dir leise vor.', 10 ), array( 'Lass die Gedanken treiben. Wenn Bilder kommen, lass sie kommen. Halte nur das Thema locker im Blick.', 14 ), array( 'Wenn der Gegenstand fällt und du kurz aufwachst: Sag das Thema leise, sieh das Bild und halte fest, was gerade da war. Dann lass dich zurückgleiten. Das darfst du bis zu dreimal wiederholen.', 10 ), array( 'Lass jetzt ganz los und schlaf ein. Dein Thema ist gepflanzt.', 6 ) );
	$h .= '<div class="mk2-k"><b>Ablauf</b><ol class="mk2-sl" id="mk2-is" style="margin:6px 0 6px 18px">'; foreach ( $st as $x ) { $h .= '<li>' . esc_html( $x[0] ) . '</li>'; }
	$h .= '</ol><button type="button" class="mxnm-b zwei" id="mk2-iv" data-t="🔊 Ablauf vorlesen" data-s="' . esc_attr( wp_json_encode( $st ) ) . '">🔊 Ablauf vorlesen</button></div>';
	$h .= '<div class="mk2-k"><b>Am Morgen: Ist es aufgetaucht?</b>' . ( ! empty( $gest['t'] ) ? '<span class="mxnm-k">Dein Thema letzte Nacht: „' . esc_html( $gest['t'] ) . '“</span>' : '<span class="mxnm-k">Für letzte Nacht war kein Thema gesetzt.</span>' );
	if ( ! empty( $gest['t'] ) ) { $h .= '<div class="mxnm-tr">' . mxkt2_form( 'mxkt2_inkub_erg', array( 't' => 'inkub', 'w' => 'ja' ), 'Ja, aufgetaucht', ( $gest['e'] ?? '' ) === 'ja' ? 'mxnm-b' : 'mxnm-b zwei' ) . mxkt2_form( 'mxkt2_inkub_erg', array( 't' => 'inkub', 'w' => 'teils' ), 'Teilweise', 'mxnm-b zwei' ) . mxkt2_form( 'mxkt2_inkub_erg', array( 't' => 'inkub', 'w' => 'nein' ), 'Nein', 'mxnm-b zwei' ) . '</div>'; }
	$h .= $n >= 3 ? '<span class="mxnm-k">Bisher: Das Thema tauchte in ' . (int) $ja . ' von ' . (int) $n . ' Nächten auf.</span>' : '<span class="mxnm-k">Nach 3 Nächten mit Ergebnis siehst du hier, ob es bei dir wirkt (bisher ' . (int) $n . ').</span>';
	return $h . '</div>';
}
add_action( 'admin_post_mxkt2_inkub', function () {
	mxkt_post_ok(); $k = sanitize_key( $_POST['k'] ?? '' ); $them = mxkt2_inkub_themen(); $e = mb_substr( sanitize_text_field( wp_unslash( $_POST['e'] ?? '' ) ), 0, 40 );
	if ( isset( $them[ $k ] ) ) { $t = 'eigen' === $k ? $e : preg_replace( '/^Dein Traumzeichen:\s*/u', '', $them[ $k ] ); if ( '' !== $t ) { $l = mxkt_log(); $alt = (array) ( $l[ mxkt2_heute() ]['_inkub'] ?? array() ); mxkt2_setzen( '_inkub', array_merge( $alt, array( 'k' => $k, 'ct' => 'eigen' === $k ? $e : '', 't' => $t ) ) ); } }
	mxkt2_zurueck( 'inkub', 'inkok' );
} );
add_action( 'admin_post_mxkt2_inkub_erg', function () {
	mxkt_post_ok(); $w = sanitize_key( $_POST['w'] ?? '' ); $d = mxkt2_tag( -1 ); $l = mxkt_log();
	if ( in_array( $w, array( 'ja', 'teils', 'nein' ), true ) && ! empty( $l[ $d ]['_inkub']['t'] ) ) { $x = $l[ $d ]['_inkub']; $x['e'] = $w; $l[ $d ]['_inkub'] = $x; mxkt_log_save( $l ); }
	mxkt2_zurueck( 'inkub', 'inkerg' );
} );

// ---------------------------------------------------------------------------
// 6. Klarheits-Nachtspur: Binaural Beat mit SSL als Tages-Anker und leise im zweiten Nachtfenster
//    (Prinzip der Targeted Lucidity Reactivation: ein Klang, der tagsüber mit dem Gefühl von Klarheit gekoppelt wird)
// ---------------------------------------------------------------------------
// Binaurale Beats (eigener Bereich), für ALLE Nutzerinnen: 1. „Binaural Beat mit SSL“ (volle Datei im Uploads-Ordner der Seite),
// 2. die Klartraum-Frequenz von Gehirnkicker aus der Mediathek (Entdecken). Jede wählt, welcher es sein soll.
function mxkt2_spur_mitgeliefert() {
	// Die volle Fassung liegt auf dem Server im Uploads-Ordner (wp-content/uploads/Gehirnkicker_LuziderTraum_SSL.mp3). Sie wird nur genutzt, wenn die Datei dort wirklich liegt.
	if ( function_exists( 'wp_upload_dir' ) ) {
		$up = wp_upload_dir(); $f = 'Gehirnkicker_LuziderTraum_SSL.mp3';
		if ( ! empty( $up['basedir'] ) && ! empty( $up['baseurl'] ) && file_exists( rtrim( $up['basedir'], '/' ) . '/' . $f ) ) { return rtrim( set_url_scheme( $up['baseurl'], 'https' ), '/' ) . '/' . $f; }
	}
	if ( ! defined( 'MXC_DIR' ) || ! function_exists( 'plugins_url' ) ) { return ''; }
	foreach ( array( 'mp3', 'm4a', 'ogg', 'wav' ) as $e ) { if ( file_exists( MXC_DIR . 'audio/klarheit/ssl.' . $e ) ) { return plugins_url( 'audio/klarheit/ssl.' . $e, MXC_FILE ); } }
	return '';
}
function mxkt2_klang_ssl() { return mxkt2_spur_mitgeliefert(); }
function mxkt2_klang_freq() {
	if ( ! function_exists( 'get_posts' ) ) { return array( '', '' ); }
	foreach ( (array) get_posts( array( 'post_type' => 'mx_freq', 'post_status' => 'publish', 'numberposts' => 12, 'orderby' => 'date', 'order' => 'ASC', 'meta_key' => 'mxfq_kat', 'meta_value' => 'luzid' ) ) as $x ) {
		$u = (string) get_post_meta( $x->ID, 'mxfq_link', true ); if ( preg_match( '~^https://[^\s]+\.(mp3|m4a|ogg|wav)(\?.*)?$~i', $u ) ) { return array( $u, (string) ( $x->post_title ?? '' ) ); }
	}
	return array( '', '' );
}
function mxkt2_klaenge() {
	$k = array(); $u = mxkt2_klang_ssl(); $f = mxkt2_klang_freq();
	if ( '' !== $u ) { $k['ssl'] = array( 'Binaural Beat mit SSL', $u, 'Ein binauraler Beat, den wir selbst nutzen. Ruhig und gleichmäßig, mit Kopfhörern am besten.' ); }
	if ( '' !== $f[0] ) { $k['freq'] = array( '' !== $f[1] ? $f[1] : 'Klartraum-Frequenz von Gehirnkicker', $f[0], 'Ein ruhiger Klang aus unserer Mediathek zum Einschlafen und Ausprobieren, am besten mit Kopfhörern.' ); }
	return $k;
}
// Die Klarheits-Nachtspur nutzt einen EIGENEN kurzen Signalton (kein Beat, keine Frequenz): audio/klarheit/ton.mp3, etwa 7 Sekunden
function mxkt2_spur_url() { return ( defined( 'MXC_DIR' ) && function_exists( 'plugins_url' ) && file_exists( MXC_DIR . 'audio/klarheit/ton.mp3' ) ) ? plugins_url( 'audio/klarheit/ton.mp3', MXC_FILE ) : ''; }
function mxkt2_beats_html() {
	$k = mxkt2_klaenge();
	$h = '<h3>🎧 Binaurale Beats</h3><p class="mxnm-k">Zwei Klänge für Klarträume, jeweils in voller Länge. Du brauchst <b>Stereo-Kopfhörer</b> (nachts kleine Ohrstöpsel, bequem und nicht drückend), sonst wirkt der Beat nicht. Hör beide an und bleib bei dem, der sich für dich ruhiger und klarer anfühlt. Die Klarheits-Nachtspur ist eine eigene Technik mit einem eigenen kurzen Ton.</p>' . mxkt2_meldung();
	$h .= '<div class="mk2-k"><b>⏰ Wann nutzen?</b><ul class="mk2-sl" style="margin:6px 0 0 18px"><li><b>Vor dem Schlafen:</b> beim Zähneputzen oder im Bett 15 bis 20 Minuten hören und zur Ruhe kommen.</li><li><b>Zum Einschlafen:</b> im Bett mit Kopfhörern starten und dabei einschlafen. Das ist auch ein guter vierter Weg im Einschlaf-Labor.</li><li><b>Die ganze Nacht:</b> auf Wiederholung stellen, sehr leise, so dass du ihn gerade noch hörst.</li></ul></div>';
	if ( ! $k ) { return $h . '<p class="mxnm-k">Die Klänge werden bald hier freigeschaltet.</p>'; }
	foreach ( $k as $key => $x ) {
		$h .= '<div class="mk2-k"><b>' . esc_html( $x[0] )  . '</b><span class="mxnm-k">' . esc_html( $x[2] ) . ' <b class="mk2-len" data-fest="' . ( 'ssl' === $key ? '65' : '' ) . '">Länge: ' . ( 'ssl' === $key ? 'etwa 65 Minuten' : 'wird geladen …' ) . '</b></span>'
			. '<audio class="mk2-au" controls preload="metadata" loop style="width:100%;margin-top:6px" src="' . esc_url( $x[1] ) . '"></audio>'
			. '<label class="mxnm-k" style="display:block;margin-top:6px"><input type="checkbox" class="mk2-lp" checked> Auf Wiederholung (läuft die ganze Nacht)</label></div>';
	}
	$h .= '<script>(function(){[].forEach.call(document.querySelectorAll(".mk2-au"),function(a){var c=a.parentNode,l=c.querySelector(".mk2-lp"),t=c.querySelector(".mk2-len");if(l)l.addEventListener("change",function(){a.loop=l.checked});a.addEventListener("loadedmetadata",function(){if(t&&isFinite(a.duration)&&a.duration>0)t.textContent="Länge: "+Math.round(a.duration/60)+" Minuten"})});})();</script>';
	return $h;
}
function mxkt2_spur_html() {
	$n = mxkt2_woche( '_spur' ); $l = mxkt_log(); $heute = ! empty( $l[ mxkt2_heute() ]['_spur'] );
	$hd = function ( $nr, $t, $u, $inner = '' ) { return '<section class="mk2-sec"><div class="mk2-sh"><span class="mk2-sn">' . $nr . '</span><h4>' . esc_html( $t ) . '</h4></div><p class="mxnm-k">' . $u . '</p>' . $inner . '</section>'; };
	$h = '<h3>🎼 Klarheits-Nachtspur</h3><section class="mk2-sec"><div class="mk2-sh"><span class="mk2-sn">ℹ</span><h4>Worum es geht</h4></div><p class="mxnm-k">Eine Technik für sich: Du verbindest einen eigenen, kurzen Signalton (ein sanftes Glockenspiel von etwa 7 Sekunden) tagsüber mit dem Gefühl „Ich bin klar und wach“. Nachts, im zweiten Fenster, erklingt er leise immer wieder und erinnert dein Gehirn an dieses Gefühl. Das ist bewusst kein Beat und keine Frequenz, sondern ein klarer Ton, den du gut wiedererkennst. In einer kleinen Studie (Konkoly u. a., 2024) gab es mit diesem Prinzip fast dreimal so viele Klarträume pro Woche. Die Ergebnisse sind noch vorläufig, und die Nachtspur ist ein Übungsweg, kein Beweis.</p>' . mxkt2_meldung()
		. '<div class="mk2-k"><b>⭐ Unsere Empfehlung: von Anfang an immer</b><span class="mxnm-k">Nutze die Nachtspur ab dem ersten Tag, nicht erst in einer späteren Klasse. Je öfter der Ton mit „Ich bin klar und wach“ verbunden wird, desto besser kann er nachts wirken.</span></div></section>';
	if ( '' === mxkt_ton_url() ) { return $h . '<p class="mxnm-k">Der Ton wird bald hier freigeschaltet.</p>'; }
	$h .= $hd( '1', 'Tagsüber nutzen und verankern', 'Der Ton erklingt 5 Minuten lang alle paar Sekunden. Halte dabei das Gefühl: „Ich bin klar, ich bin wach.“ Das geht auch ohne Kopfhörer. An 3 bis 5 Tagen, gern mehrmals am Tag.', mxkt_ton_html( 'tag' ) );
	$h .= $hd( '2', 'Nachts im zweiten Fenster hören', 'Beim Wach-zurück-ins-Bett den Ton leise starten, so dass du ihn gerade noch hörst. Er erklingt etwa einmal pro Minute und schaltet sich nach 20 Minuten selbst ab. Wenn er dich weckt, ist er zu laut.', mxkt_ton_html( 'nacht' ) );
	$z3 = '<div class="mk2-k"><span class="mk2-pt">' . (int) $n . ' ' . ( 1 === (int) $n ? 'Nacht' : 'Nächte' ) . ' mit Ton in den letzten 7 Tagen</span>' . mxkt2_form( 'mxkt2_spur_ok', array( 't' => 'spur' ), $heute ? '✓ Heute Nacht höre ich den Ton (antippen zum Zurücknehmen)' : 'Heute Nacht höre ich den Ton', $heute ? 'mxnm-b' : 'mxnm-b zwei' ) . '</div>';
	$h .= $hd( '3', 'Eintragen: abends, bevor du schlafen gehst', 'Tippe hier, wenn du den Ton diese Nacht nutzt. Am Morgen trägst du deinen Traum wie gewohnt ein. Der Muster-Motor vergleicht dann Nächte mit und ohne Ton.', $z3 );
	$h .= '<p class="mxnm-k">Die <a href="' . esc_url( mxkt_heute_url( 'beats' ) ) . '" style="color:inherit"><b>Binauralen Beats</b></a> sind eine eigene Technik zum Einschlafen.</p>';
	return $h;
}
add_action( 'admin_post_mxkt2_spur_ok', function () { mxkt_post_ok(); $l = mxkt_log(); mxkt2_setzen( '_spur', empty( $l[ mxkt2_heute() ]['_spur'] ) ? 1 : null ); mxkt2_zurueck( 'spur', 'spurok' ); } );

// ---------------------------------------------------------------------------
// 7. Muster-Motor: welche Bedingungen bei dir mehr Klar- und Präluzidträume bringen, plus Nachtprognose
// ---------------------------------------------------------------------------
function mxkt2_bedingungen() {
	$f = function ( $k ) { return function ( $x ) use ( $k ) { return in_array( $k, (array) ( $x['_f'] ?? array() ), true ); }; };
	return array(
		'gew'    => array( 'Gewissheit 7 bis 10 am Abend', function ( $x ) { return isset( $x['_gew'] ) && (int) $x['_gew'] >= 7; }, 'hebel' ),
		'sofort' => array( 'Wach-zurück-ins-Bett geplant', function ( $x ) { return ! empty( $x['_sofort'] ); }, 'hebel' ),
		'spur'   => array( 'Klarheits-Nachtspur', function ( $x ) { return ! empty( $x['_spur'] ); }, 'hebel' ),
		'anker'  => array( 'Klarheits-Anker tagsüber', function ( $x ) { return ! empty( $x['_anker'] ); }, 'hebel' ),
		'probe'  => array( 'Traumprobe gemacht', function ( $x ) { return ! empty( $x['_probe'] ); }, 'hebel' ),
		'inkub'  => array( 'Traum einpflanzen', function ( $x ) { return ! empty( $x['_inkub']['t'] ); }, 'hebel' ),
		'einsch' => array( 'Einschlaf-Labor geübt', function ( $x ) { return ! empty( $x['_einsch'] ); }, 'hebel' ),
		'wanker' => array( 'Aufwach-Anker gemacht', function ( $x ) { return ! empty( $x['_wanker'] ); }, 'hebel' ),
		'ritual' => array( 'Einschlaf-Ritual', $f( 'ritual' ), 'hebel' ),
		'frei'   => array( 'Ausgeschlafen ohne Wecker', $f( 'frei' ), 'hebel' ),
		'alkohol' => array( 'Alkohol am Abend', $f( 'alkohol' ), 'bremse' ),
		'spaet'  => array( 'Spät gegessen', $f( 'spaet' ), 'bremse' ),
		'koffein' => array( 'Koffein am Nachmittag', $f( 'koffein' ), 'bremse' ),
		'screen' => array( 'Bildschirm bis zum Einschlafen', $f( 'screen' ), 'bremse' ),
		'stress' => array( 'Stress oder Grübeln', $f( 'stress' ), 'bremse' ),
		'kurz'   => array( 'Unter 6 Stunden geschlafen', $f( 'kurz' ), 'bremse' ),
	);
}
function mxkt2_naechte() {
	$l = mxkt_log(); $erg = array(); $mor = array();
	foreach ( mxkt_seqs() as $s ) { $mor[ $s['tag'] ] = 1; if ( in_array( $s['art'], array( 'klar', 'praeluzid' ), true ) ) { $erg[ $s['tag'] ] = 1; } }
	$o = array(); foreach ( $l as $d => $x ) { if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $d ) ) { continue; } $nx = wp_date( 'Y-m-d', strtotime( $d . ' 12:00' ) + DAY_IN_SECONDS ); if ( ! isset( $mor[ $nx ] ) ) { continue; } $o[ $d ] = array( 'x' => (array) $x, 'e' => isset( $erg[ $nx ] ) ? 1 : 0 ); }
	return $o;
}
// Spezialnächte, die nicht im Log stehen
function mxkt2_spezial() {
	$fl = mxkt_flux_liste(); $gn = get_user_meta( get_current_user_id(), 'mxkl_gnacht', true ); $gn = is_array( $gn ) ? $gn : array();
	return array(
		'flux' => array( 'FLUX-Nacht', function ( $d ) use ( $fl ) { return in_array( $d, $fl, true ); } ),
		'gn'   => array( 'Gemeinsame Nacht', function ( $d ) use ( $gn ) { return in_array( $d, $gn, true ); } ),
		'voll' => array( 'Vollmond-Nacht', function ( $d ) { return function_exists( 'mxtr_mond' ) && 0 === strpos( mxtr_mond( $d ), '🌕' ); } ),
	);
}
function mxkt2_vergleich( $nacht, $fn ) { $a = array( 0, 0 ); $b = array( 0, 0 ); foreach ( $nacht as $d => $n ) { if ( $fn( $d, $n['x'] ) ) { $a[0]++; $a[1] += $n['e']; } else { $b[0]++; $b[1] += $n['e']; } } return array( $a, $b ); }
function mxkt2_prozent( $v ) { return $v[0] ? (int) round( 100 * $v[1] / $v[0] ) : 0; }
function mxkt2_auswertung() {
	$nacht = mxkt2_naechte(); $n = count( $nacht ); $k = 0; foreach ( $nacht as $x ) { $k += $x['e']; }
	$hebel = array(); $bremse = array();
	foreach ( mxkt2_bedingungen() as $key => $b ) {
		list( $a, $o ) = mxkt2_vergleich( $nacht, function ( $d, $x ) use ( $b ) { return (bool) $b[1]( $x ); } );
		if ( $a[0] < 3 || $o[0] < 3 ) { continue; } $pa = mxkt2_prozent( $a ); $po = mxkt2_prozent( $o ); $diff = $pa - $po;
		if ( 'hebel' === $b[2] && $diff >= 15 ) { $hebel[ sprintf( '%03d', $diff ) . $key ] = array( $key, $b[0], $pa, $a[0], $po, $o[0] ); }
		if ( 'bremse' === $b[2] && $diff <= -15 ) { $bremse[ sprintf( '%03d', -$diff ) . $key ] = array( $key, $b[0], $pa, $a[0], $po, $o[0] ); }
	}
	krsort( $hebel ); krsort( $bremse );
	return array( 'n' => $n, 'k' => $k, 'hebel' => array_slice( array_values( $hebel ), 0, 3 ), 'bremse' => array_slice( array_values( $bremse ), 0, 2 ), 'nacht' => $nacht );
}
function mxkt2_heute_stand( $key ) {
	$l = mxkt_log(); $x = (array) ( $l[ mxkt2_heute() ] ?? array() ); $b = mxkt2_bedingungen();
	return isset( $b[ $key ] ) ? (bool) $b[ $key ][1]( $x ) : false;
}
function mxkt2_prognose_zeile() {
	static $z = null; if ( null === $z ) { $a = mxkt2_auswertung(); $z = $a; } $a = $z;
	if ( $a['n'] < 20 || ! $a['hebel'] ) { return ''; }
	$ok = 0; $t = array(); foreach ( $a['hebel'] as $x ) { $s = mxkt2_heute_stand( $x[0] ); if ( $s ) { $ok++; } $t[] = ( $s ? '✓ ' : '○ ' ) . $x[1]; }
	return '<span class="mxnm-k"><b>🔮 Nachtprognose:</b> ' . (int) $ok . ' von ' . count( $a['hebel'] ) . ' deiner stärksten Hebel sind für heute Nacht gesetzt (' . esc_html( implode( ', ', $t ) ) . ').</span>';
}
function mxkt2_motor_html() {
	$a = mxkt2_auswertung(); $h = '<div class="mxkt-m" style="margin-top:14px"><p><b>🧭 Dein Muster-Motor</b></p>';
	if ( $a['n'] < 20 ) { return $h . '<p class="mxk-small">Hier wertet er deine Nächte aus: Was bringt bei dir mehr Klar- und Präluzidträume, was bremst, und ob FLUX-, Gemeinsame und Vollmond-Nächte etwas ändern. Dafür braucht er etwa 20 Nächte mit Eintrag im Abend-Check und im Traumprotokoll (jetzt: ' . (int) $a['n'] . ' von 20).</p></div>'; }
	$h .= '<p>' . (int) $a['n'] . ' Nächte ausgewertet, in ' . (int) $a['k'] . ' davon ein Klar- oder Präluzidtraum (' . (int) round( 100 * $a['k'] / max( 1, $a['n'] ) ) . ' %).</p>';
	if ( $a['hebel'] ) { $h .= '<p><b>Das hilft dir:</b></p><ul>'; foreach ( $a['hebel'] as $x ) { $h .= '<li>' . esc_html( $x[1] ) . ': ' . (int) $x[2] . ' % der Nächte (' . (int) $x[3] . ' Nächte), sonst ' . (int) $x[4] . ' % (' . (int) $x[5] . ' Nächte)</li>'; } $h .= '</ul>'; }
	else { $h .= '<p class="mxk-small">Noch kein klarer Hebel. Nutze mehr verschiedene Bausteine (Gewissheit, Spur, Traumprobe), dann zeigt sich einer.</p>'; }
	if ( $a['bremse'] ) { $h .= '<p><b>Das bremst dich:</b></p><ul>'; foreach ( $a['bremse'] as $x ) { $h .= '<li>' . esc_html( $x[1] ) . ': ' . (int) $x[2] . ' % der Nächte (' . (int) $x[3] . '), sonst ' . (int) $x[4] . ' %</li>'; } $h .= '</ul>'; }
	$h .= '<p><b>Besondere Nächte im Vergleich:</b></p><ul>';
	foreach ( mxkt2_spezial() as $s ) { list( $m, $o ) = mxkt2_vergleich( $a['nacht'], function ( $d, $x ) use ( $s ) { return (bool) $s[1]( $d ); } ); $h .= '<li>' . esc_html( $s[0] ) . ': ' . ( $m[0] >= 3 ? mxkt2_prozent( $m ) . ' % (' . (int) $m[0] . ' Nächte) gegenüber ' . mxkt2_prozent( $o ) . ' % in den übrigen Nächten' : 'noch zu wenige Nächte (' . (int) $m[0] . ', ab 3 wird verglichen)' ) . '</li>'; }
	$h .= '</ul><p class="mxk-small">Das ist dein eigenes Muster, kein Beweis: bei wenigen Nächten kann Zufall im Spiel sein. Je mehr du einträgst, desto verlässlicher wird es.</p>';
	$pg = mxkt2_prognose_zeile(); if ( '' !== $pg ) { $h .= '<p>' . $pg . '</p>'; }
	return $h . '</div>';
}

// ---------------------------------------------------------------------------
// Einbindung in Heute: Menüpunkte, Bereiche, Stile, Mini-Spieler
// ---------------------------------------------------------------------------
function mxkt2_nav() {
	list( $en ) = mxkt2_einsch_stand(); list( $in, $ij ) = mxkt2_inkub_stand();
	return array(
		array( 'labor2', '🌀', 'Einschlaf-Labor', $en ? $en . ' Einträge' : 'Schneller einschlafen' ),
		array( 'probe', '🎭', 'Traumprobe', mxkt2_woche( '_probe' ) . ' von 3 diese Woche' ),
		array( 'inkub', '🌠', 'Traum einpflanzen', $in ? $ij . ' von ' . $in . ' aufgetaucht' : 'Hypnagogie-Training' ),
		array( 'spur', '🎼', 'Klarheits-Nachtspur', ( 1 === mxkt2_woche( '_spur' ) ? '1 Nacht' : mxkt2_woche( '_spur' ) . ' Nächte' ) . ' diese Woche' ),
		array( 'beats', '🎧', 'Binaurale Beats', 'Zwei Klänge in voller Länge' ),
	);
}
function mxkt2_panels() {
	$o = '';
	foreach ( array( 'labor2' => 'mxkt2_einsch_html', 'probe' => 'mxkt2_probe_html', 'inkub' => 'mxkt2_inkub_html', 'spur' => 'mxkt2_spur_html', 'beats' => 'mxkt2_beats_html' ) as $k => $fn ) { $o .= '<div class="mxnm-p" data-p="' . esc_attr( $k ) . '">' . $fn() . '</div>'; }
	return mxkt2_css() . mxkt2_js() . $o;
}
function mxkt2_css() {
	$P = 'html body .mxkt.mxkt.mxkt.mxkt.mxkt.mxkt.mxkt .mxnm-p.on '; $t = '#241a4a';
	return '<style>' . $P . '.mk2-k{margin:12px 0;padding:12px 14px;border:1px solid #c4b8ec;border-left:4px solid #d9b95f;border-radius:14px;background:#f8f5fe}' . $P . '.mk2-k>b{display:block;margin-bottom:4px}' . $P . '.mk2-k>span.mxnm-k{display:block;margin:4px 0}'
		. $P . '.mk2-pt{display:block;margin:6px 0;font-weight:700;letter-spacing:.04em}' . $P . '.mk2-f{display:block;margin:8px 0}' . $P . '.mk2-f select,' . $P . '.mk2-f input[type=text],' . $P . '.mk2-k select,' . $P . '.mk2-k input[type=text],' . $P . '.mk2-k input[type=url]{width:100%;margin:4px 0}'
		. $P . '.mk2-bx{margin:10px 0;padding:12px 14px;border-radius:12px;border:1px dashed #b8932f;background:#fffaf0;line-height:1.6;font-size:1.02rem;color:' . $t . '!important;-webkit-text-fill-color:' . $t . '!important;white-space:pre-line}'
		. $P . '.mk2-wort{margin:10px 0;text-align:center;font-size:2rem;font-weight:800;letter-spacing:.12em}' . $P . '.mk2-wa{display:flex;flex-wrap:wrap;gap:8px;margin:8px 0}' . $P . '.mk2-wa button.an{background:#d9b95f!important;border-color:#b8932f!important;color:#1a1405!important;-webkit-text-fill-color:#1a1405!important}'
		. $P . '.mk2-sl li{margin:0 0 5px;padding:4px 6px;border-radius:8px}' . $P . '.mk2-sl li.jetzt{background:#efe6c8}' . $P . '.mk2-m{margin:6px 0}'
		. $P . '.mk2-ks{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px;margin:10px 0}' . $P . '.mk2-ks1{grid-template-columns:1fr}' . $P . '.mk2-ks3{grid-template-columns:repeat(3,minmax(0,1fr))}'
		. $P . 'button.mk2-kt{display:flex;align-items:center;gap:10px;text-align:left;padding:10px 12px;margin:0;border-radius:14px;border:1px solid #c4b8ec;border-left:4px solid #d9b95f;background:#f8f5fe;cursor:pointer;font:inherit;min-width:0;color:' . $t . '!important;-webkit-text-fill-color:' . $t . '!important}'
		. $P . 'button.mk2-kt:hover{background:#efe6c8}' . $P . '.mk2-ki{font-size:1.5rem;flex:none}' . $P . '.mk2-kx{display:block;min-width:0}' . $P . '.mk2-kx b{display:block;font-size:.95rem;line-height:1.25}' . $P . '.mk2-kx small{display:block;margin-top:2px;font-size:.8rem;opacity:.8}'
		. $P . '.mk2-po{display:none;position:fixed;inset:0;z-index:99998;background:rgba(10,6,30,.75);padding:14px;overflow:auto;-webkit-overflow-scrolling:touch}' . $P . '.mk2-po.on{display:block}'
		. $P . '.mk2-pi{max-width:780px;margin:16px auto;padding:16px;border-radius:16px;border:1px solid #c4b8ec;border-top:4px solid #d9b95f;background:#f8f5fe}' . $P . '.mk2-pi .mk2-k{margin:0 0 10px;padding:0;border:0;background:none}'
		. $P . 'button.mk2-pz{display:block;margin:0 0 10px auto;padding:8px 14px;border-radius:12px;border:1px solid #b8932f;background:#d9b95f;cursor:pointer;font:inherit;font-weight:700;color:#1a1405!important;-webkit-text-fill-color:#1a1405!important}'
		. $P . '.mk2-sec{margin:18px 0;padding:14px 16px 16px;border-radius:18px;border:1px solid #d9b95f;border-top:5px solid #d9b95f;background:#fbf6e6;box-shadow:0 2px 0 rgba(184,147,47,.18)}'
		. $P . '.mk2-sh{display:flex;align-items:center;gap:10px;margin:0 0 8px;padding:0 0 8px;border-bottom:1px solid #e5d49b}' . $P . '.mk2-sh h4{margin:0;font-size:1.15em;font-weight:800;line-height:1.25}'
		. $P . '.mk2-sn{flex:none;display:inline-flex;align-items:center;justify-content:center;width:32px;height:32px;border-radius:50%;background:#d9b95f;font-weight:800;color:#1a1405!important;-webkit-text-fill-color:#1a1405!important}'
		. $P . '.mk2-sec>p.mxnm-k{margin:0 0 8px}' . $P . '.mk2-sec .mk2-k{background:#fff;margin:10px 0 0}'
		. '@media(max-width:560px){' . $P . '.mk2-ks3{grid-template-columns:1fr}' . $P . '.mk2-ks{grid-template-columns:1fr}}'
		. '</style>';
}
function mxkt2_js() {
	return '<script>(function(){if(window.mk2)return;window.mk2={sa:false,tm:null,stop:function(b){this.sa=false;if(this.tm){clearTimeout(this.tm);this.tm=null}try{if(window.speechSynthesis)speechSynthesis.cancel()}catch(e){}if(b)b.textContent=b.getAttribute("data-t");document.querySelectorAll(".mk2-sl li.jetzt").forEach(function(e){e.classList.remove("jetzt")})},
play:function(b,ol){var me=this;if(me.sa){me.stop(b);return}var S;try{S=JSON.parse(b.getAttribute("data-s"))}catch(e){return}var i=0;me.sa=true;b.textContent="⏹ Stopp";
function nx(){if(!me.sa)return;if(i>=S.length){me.stop(b);return}[].forEach.call(ol.children,function(e){e.classList.remove("jetzt")});if(ol.children[i])ol.children[i].classList.add("jetzt");var p=S[i][1]||4,t=S[i][0];i++;function w(){if(me.sa)me.tm=setTimeout(nx,p*1000)}
if(window.speechSynthesis){var u=new SpeechSynthesisUtterance(t);u.lang="de-DE";u.rate=.82;u.volume=.7;u.onend=w;u.onerror=w;speechSynthesis.speak(u)}else{me.tm=setTimeout(nx,(p+Math.min(8,t.length/14))*1000)}}
nx()}}})();var v=document.getElementById("mk2-iv");if(v&&!v.getAttribute("data-i")){v.setAttribute("data-i","1");v.addEventListener("click",function(){if(window.mk2)window.mk2.play(v,document.getElementById("mk2-is"))})};if(!window.mk2po){window.mk2po=1;var sc=function(po,on){if(!po)return;po.classList[on?"add":"remove"]("on");document.documentElement.style.overflow=on?"hidden":""};document.addEventListener("click",function(e){var k=e.target.closest&&e.target.closest("[data-po]");if(k){sc(document.getElementById("mk2-po-"+k.getAttribute("data-po")),true);return}var z=e.target.closest&&e.target.closest(".mk2-pz");if(z){sc(z.closest(".mk2-po"),false);return}if(e.target.classList&&e.target.classList.contains("mk2-po"))sc(e.target,false)});document.addEventListener("keydown",function(e){if(e.key==="Escape")document.querySelectorAll(".mk2-po.on").forEach(function(p){sc(p,false)})});try{var q0=new URLSearchParams(location.search),o=q0.get("po")||({szok:"frei",szfest:"frei",probeok:"frei"})[q0.get("m")];if(o&&(q0.get("t")==="probe"||o==="sitz"||o==="ent"))sc(document.getElementById("mk2-po-"+o),true)}catch(e){}}(function(){try{var q=new URLSearchParams(location.search),t=q.get("t");if(!t||!q.get("m"))return;setTimeout(function(){var p=document.querySelector(".mxnm-p[data-p="+t+"]");if(p&&p.scrollIntoView)p.scrollIntoView({block:"start"})},350)}catch(e){}})();</script>';
}

// Luna weiß, was es gibt, und spricht bei Außerkörpererfahrung und Astralreise aus der Matrixxer-Lehre
add_filter( 'mxkt_system_extra', function ( $s, $k ) {
	$n = mxkt2_woche( '_sofort' ); $e = mxkt2_einsch_stand()[0]; $pr = mxkt2_woche( '_probe' ); $sp = mxkt2_woche( '_spur' ); $ink = mxkt2_inkub_stand();
	$o = "\nNEUE WERKZEUGE unter „Heute“ (verweise darauf, wenn es passt, ohne sie aufzuzählen): Empfehle allen von Anfang an den Klarheits-Klang (Binaural Beat, Klarheits-Nachtspur): täglich 5 Minuten als Anker, in Probenächten leise im zweiten Fenster, ohne Kopfhörer-Zwang beim Einschlafen. Sofort-Pfad (2 Nächte pro Woche Wach-zurück-ins-Bett mit MILD ab Tag 1, läuft neben dem Unterricht), Aufwach-Anker (nach jedem Aufwachen erst ein Check, dann still bleiben), Einschlaf-Labor (schnell einschlafen: Mischen, Körperreise, Atmen), Traumprobe (traumartige Szenen mit Unmöglichem, darin der Check), Traum einpflanzen (Thema an der Schwelle, Löffel-Trick), Klarheits-Nachtspur (Binaural Beat mit SSL: tagsüber verankern, nachts leise im zweiten Fenster) und der Muster-Motor in „Erkenntnisse“.\n"
		. 'Stand dieser Schülerin (letzte 7 Tage): Sofort-Pfad ' . $n . ' von 2 Nächten, Traumprobe ' . $pr . ' von 2, Nächte mit Nachtspur ' . $sp . ', Einschlaf-Labor-Einträge insgesamt ' . $e . ', Traum-einpflanzen-Auswertungen ' . $ink[0] . ".\n"
		. "STIMME bei Außerkörpererfahrung, Astralreise und den besonderen Wegen: Du sprichst aus der Matrixxer-Lehre („in unserer Erfahrung“, „in der Matrixxer-Lehre“), nicht distanziert („Menschen berichten“). Was wissenschaftlich offen oder nicht belegt ist, sagst du dazu ehrlich und ruhig.\n";
	return $s . $o;
}, 20, 2 );
