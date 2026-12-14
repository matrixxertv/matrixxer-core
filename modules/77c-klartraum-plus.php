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
function mxkt2_sofort_ids() { return array( 'e2p', 'k0e' ); }
function mxkt2_heute() { return current_time( 'Y-m-d' ); }
function mxkt2_tag( $n ) { return wp_date( 'Y-m-d', strtotime( mxkt2_heute() . ' 12:00' ) + $n * DAY_IN_SECONDS ); }
function mxkt2_setzen( $feld, $wert, $d = '' ) { $d = '' !== $d ? $d : mxkt2_heute(); $l = mxkt_log(); if ( null === $wert ) { unset( $l[ $d ][ $feld ] ); if ( isset( $l[ $d ] ) && ! $l[ $d ] ) { unset( $l[ $d ] ); } } else { $l[ $d ][ $feld ] = $wert; } mxkt_log_save( $l ); }
function mxkt2_woche( $feld ) { $l = mxkt_log(); $n = 0; for ( $i = 0; $i < 7; $i++ ) { if ( ! empty( $l[ mxkt2_tag( -$i ) ][ $feld ] ) ) { $n++; } } return $n; }
function mxkt2_form( $aktion, $felder, $knopf, $cls = 'mxnm-b' ) { return mxkt_form( $aktion, $felder, $knopf, $cls ); }
function mxkt2_start_form( $aktion, $t, $inner, $knopf, $cls = 'mxnm-b' ) {
	return '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="mk2-f"><input type="hidden" name="action" value="' . esc_attr( $aktion ) . '"><input type="hidden" name="t" value="' . esc_attr( $t ) . '">' . wp_nonce_field( 'mxkt', '_wpnonce', true, false ) . $inner . '<button class="' . esc_attr( $cls ) . '">' . esc_html( $knopf ) . '</button></form>';
}
function mxkt2_zurueck( $t, $m ) { mxkt_zurueck( array( 'v' => 'heute', 't' => $t, 'm' => $m ) ); }
function mxkt2_msgs() {
	return array( 'sofortok' => '✓ Dein Sofort-Pfad läuft. Probenacht und Einschlaf-Labor stehen jetzt unter „Tagsüber“.', 'planok' => '✓ Eingetragen. Gute Nacht und viel Freude beim Üben.', 'ankok2' => '✓ Aufwach-Anker gezählt.', 'einsok' => '✓ Gespeichert. Das Einschlaf-Labor wertet es aus.', 'szok' => '✓ Luna hat deine drei Szenen geschrieben.', 'szfest' => '✓ Drei Szenen sind bereit (diesmal die festen Szenen mit deinen Zeichen).', 'probeok' => '✓ Traumprobe gezählt. Genau so trainierst du den Check im Traum.', 'inkok' => '✓ Dein Thema für heute Nacht steht.', 'inkerg' => '✓ Danke, das zählt für deine Auswertung.', 'spurok' => '✓ Eingetragen.', 'spurset' => '✓ Dein Binaural Beat ist hinterlegt.', 'spurdel' => '✓ Binaural Beat entfernt.', 'klangok' => '✓ Dein Klang ist gespeichert. Er läuft jetzt als Anker und in der Nacht.', 'spurleer' => 'Bitte eine Audiodatei hochladen oder einen Link (https) einfügen.' );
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
		. ( '' !== mxkt_ton_url() ? '<span class="mxnm-k">🎧 <b>Dazu unsere Empfehlung:</b> den Klarheits-Klang von Anfang an nutzen, täglich 5 Minuten als Anker und in den Probenächten leise im zweiten Fenster. <a href="' . esc_url( mxkt_heute_url( 'spur' ) ) . '" style="color:inherit">Zum Klang</a></span>' : '' )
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
function mxkt2_probe_html() {
	$m = mxkt2_szenen_laden(); $s = (array) ( $m['s'] ?? array() ); $n = mxkt2_woche( '_probe' ); $zn = mxkt2_zeichen_namen(); $nm = esc_html( mxkt_name() );
	$h = '<h3>🎭 Traumprobe</h3><p class="mxnm-k">Im Wachleben ist der Check oft zu „normal“. Forschende fanden: Wer ihn in traumartigen, seltsamen Szenen übte, hatte etwa viermal so viele Klarträume (kleine Studie, mit Meditation kombiniert). ' . $nm . ' schreibt dir deshalb kurze Szenen mit Unmöglichem. Du gehst hinein, machst mitten drin den Check und prüfst, was nicht stimmt. Ziel: 2 Mal pro Woche, 5 Minuten.</p>' . mxkt2_meldung();
	$h .= '<span class="mk2-pt">' . esc_html( mxkt2_punkte( $n, 2 ) ) . ' ' . (int) $n . ' von 2 Proben in den letzten 7 Tagen</span>';
	if ( ! $s ) { $s = mxkt2_szenen_fest( $zn ); $fest = true; } else { $fest = false; }
	$h .= '<div class="mk2-k" id="mk2-pr" data-s="' . esc_attr( wp_json_encode( array_values( $s ) ) ) . '"><b>Drei Szenen zur Auswahl</b><div class="mk2-wa">';
	foreach ( array_values( $s ) as $i => $x ) { $h .= '<button type="button" class="mxnm-b zwei" data-i="' . (int) $i . '">' . esc_html( $x['t'] ) . '</button>'; }
	$h .= '</div><div class="mk2-bx" id="mk2-px" style="display:none"></div><div class="mk2-wa" id="mk2-pa" style="display:none"><button type="button" class="mxnm-b zwei" id="mk2-pv" data-t="🔊 Vorlesen">🔊 Vorlesen</button><button type="button" class="mxnm-b" id="mk2-pg">Ich bin in der Szene</button></div>'
		. '<div class="mk2-bx" id="mk2-pc" style="display:none"><p class="mxnm-gr" style="font-size:20px">Jetzt der Check, mitten in der Szene:</p><p class="mxnm-k">Nase zuhalten und versuchen einzuatmen. Sieh dich um: Was ist hier unmöglich? Wie bist du hierher gekommen?</p><div class="mxnm-cd" id="mk2-pt" style="font-size:2.4rem">5</div>'
		. mxkt2_start_form( 'mxkt2_probe_ok', 'probe', '', '✓ Check in der Szene gemacht' ) . '</div></div>';
	$op = ''; foreach ( mxkt2_orte() as $k => $l ) { $op .= '<option value="' . esc_attr( $k ) . '">' . esc_html( $l ) . '</option>'; }
	$os = ''; foreach ( mxkt2_stimmungen() as $k => $l ) { $os .= '<option value="' . esc_attr( $k ) . '">' . esc_html( $l ) . '</option>'; }
	$h .= '<div class="mk2-k"><b>Neue Szenen von ' . $nm . '</b><span class="mxnm-k">' . ( $zn ? 'Sie baut deine Traumzeichen ein: ' . esc_html( implode( ', ', $zn ) ) . '. Wähle noch Ort und Stimmung.' : 'Du hast noch keine Traumzeichen eingetragen (das geht im Traumprotokoll). Bis dahin wählst du Ort und Stimmung, und ' . $nm . ' schreibt Szenen dazu. Sobald Zeichen da sind, baut sie diese ein.' ) . '</span>'
		. mxkt2_start_form( 'mxkt2_szenen', 'probe', '<label class="mxnm-k" for="mk2-or">Ort</label><select id="mk2-or" name="ort">' . $op . '</select><label class="mxnm-k" for="mk2-st" style="display:block;margin-top:8px">Stimmung</label><select id="mk2-st" name="st">' . $os . '</select>', '✨ Drei neue Szenen schreiben' ) . '<span class="mxnm-k">' . ( $fest ? 'Gerade siehst du feste Beispielszenen.' : 'Neue Szenen brauchen einen Moment.' ) . '</span></div>';
	return $h . '<script>(function(){var R=document.getElementById("mk2-pr");if(!R||R.getAttribute("data-i"))return;R.setAttribute("data-i","1");var S=JSON.parse(R.getAttribute("data-s")),X=document.getElementById("mk2-px"),A=document.getElementById("mk2-pa"),C=document.getElementById("mk2-pc"),V=document.getElementById("mk2-pv"),G=document.getElementById("mk2-pg"),T=document.getElementById("mk2-pt"),ti=null,cur=-1;
function stop(){if(ti){clearInterval(ti);ti=null}try{if(window.speechSynthesis)speechSynthesis.cancel()}catch(e){}V.textContent=V.getAttribute("data-t")}
R.querySelectorAll(".mk2-wa button[data-i]").forEach(function(b){b.addEventListener("click",function(){stop();cur=parseInt(b.getAttribute("data-i"),10);R.querySelectorAll(".mk2-wa button[data-i]").forEach(function(e){e.classList.toggle("an",e===b)});X.textContent=S[cur].x;X.style.display="block";A.style.display="flex";C.style.display="none"})});
V.addEventListener("click",function(){if(!window.speechSynthesis||cur<0)return;if(speechSynthesis.speaking){stop();return}var u=new SpeechSynthesisUtterance(S[cur].x);u.lang="de-DE";u.rate=.8;u.volume=.7;u.onend=function(){V.textContent=V.getAttribute("data-t")};V.textContent="⏹ Stopp";speechSynthesis.speak(u)});
G.addEventListener("click",function(){stop();C.style.display="block";var n=5;T.textContent=n;ti=setInterval(function(){n--;if(n<=0){clearInterval(ti);ti=null;T.textContent="Jetzt";try{if(navigator.vibrate)navigator.vibrate([200,100,200])}catch(e){}}else T.textContent=n},1000)});
if(!window.speechSynthesis)V.style.display="none"})();</script>';
}
add_action( 'admin_post_mxkt2_szenen', function () {
	mxkt_post_ok(); $uid = get_current_user_id(); $m = mxkt2_szenen_laden(); $d = mxkt2_heute(); $n = ( $m['d'] ?? '' ) === $d ? (int) ( $m['n'] ?? 0 ) : 0;
	$ort = sanitize_key( $_POST['ort'] ?? '' ); $st = sanitize_key( $_POST['st'] ?? '' ); $orte = mxkt2_orte(); $stim = mxkt2_stimmungen(); $zn = mxkt2_zeichen_namen(); $sz = array(); $meld = 'szfest';
	if ( $n < 5 && function_exists( 'mxw_claude' ) ) {
		$sys = 'Du bist ' . mxkt_name() . ', eine warme Klartraum-Lehrerin. Schreibe genau DREI kurze traumartige Übungsszenen auf Deutsch, je 70 bis 95 Wörter, in der Du-Form und Gegenwart, ruhig, bildhaft und mit allen Sinnen. Jede Szene baut die genannten Elemente ein und enthält genau zwei Unmöglichkeiten, die man nur bemerkt, wenn man genau hinsieht (zum Beispiel eine Uhr ohne Zeiger, Schrift, die sich beim Lesen verändert, eine Treppe, die nach unten nach oben führt, Schatten in die falsche Richtung, Wasser, das aufwärts fließt). Löse nichts auf, erkläre nichts, fordere nicht zu einem Check auf, das macht die App. Keine Gewalt, keine Angst, kein Horror. Format: Jede Szene beginnt mit einer Titelzeile aus 2 bis 4 Wörtern, danach der Text. Trenne die drei Szenen mit einer Zeile, die nur aus --- besteht. Kein weiterer Text.';
		$u = 'Traumzeichen der Schülerin: ' . ( $zn ? implode( '; ', $zn ) : 'keine eingetragen' ) . "\nOrt: " . ( $orte[ $ort ] ?? 'frei' ) . "\nStimmung: " . ( $stim[ $st ] ?? 'frei' );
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
	$h = '<h3>🌠 Traum einpflanzen</h3><p class="mxnm-k">Kurz vor dem Einschlafen, an der Schwelle, ist das Gehirn besonders offen für Bilder. Am MIT zeigte das Gerät Dormio: Ein Thema, das genau dort gesetzt wird, taucht deutlich öfter im Traum auf. Hier machst du es ohne Gerät, mit einem Löffel oder Schlüssel in der Hand (der „Dalí-Trick“). Eine Übung, kein Versprechen.</p>' . mxkt2_meldung();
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
function mxkt2_spur() { $o = get_option( 'mxkt2_spur', array() ); return is_array( $o ) ? $o + array( 'u' => '', 't' => '' ) : array( 'u' => '', 't' => '' ); }
// Zwei Klänge zum Testen, für ALLE Nutzerinnen: 1. „Binaural Beat mit SSL“ (im Admin hinterlegt, sonst die mitgelieferte Datei audio/klarheit/ssl.mp3),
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
function mxkt2_klang_ssl() { $s = mxkt2_spur(); return '' !== $s['u'] ? $s['u'] : mxkt2_spur_mitgeliefert(); }
function mxkt2_klang_freq() {
	if ( ! function_exists( 'get_posts' ) ) { return array( '', '' ); }
	foreach ( (array) get_posts( array( 'post_type' => 'mx_freq', 'post_status' => 'publish', 'numberposts' => 12, 'orderby' => 'date', 'order' => 'ASC', 'meta_key' => 'mxfq_kat', 'meta_value' => 'luzid' ) ) as $x ) {
		$u = (string) get_post_meta( $x->ID, 'mxfq_link', true ); if ( preg_match( '~^https://[^\s]+\.(mp3|m4a|ogg|wav)(\?.*)?$~i', $u ) ) { return array( $u, (string) ( $x->post_title ?? '' ) ); }
	}
	return array( '', '' );
}
function mxkt2_klaenge() {
	$k = array(); $s = mxkt2_spur(); $u = mxkt2_klang_ssl(); $f = mxkt2_klang_freq();
	if ( '' !== $u ) { $k['ssl'] = array( '' !== $s['t'] ? $s['t'] : 'Binaural Beat mit SSL', $u, 'Ein binauraler Beat, den wir selbst nutzen. Ruhig und gleichmäßig, mit Kopfhörern am besten.' ); }
	if ( '' !== $f[0] ) { $k['freq'] = array( '' !== $f[1] ? $f[1] : 'Klartraum-Frequenz von Gehirnkicker', $f[0], 'Ein ruhiger Klang aus unserer Mediathek zum Einschlafen und Ausprobieren, am besten mit Kopfhörern.' ); }
	return $k;
}
// Gewählter Klang: eigene Wahl der Nutzerin, sonst der Binaural Beat mit SSL, sonst die Frequenz aus der Mediathek
function mxkt2_klang_key() {
	$k = mxkt2_klaenge(); if ( ! $k ) { return ''; } $w = function_exists( 'get_user_meta' ) ? (string) get_user_meta( get_current_user_id(), 'mxkl2_klang', true ) : '';
	return isset( $k[ $w ] ) ? $w : ( isset( $k['ssl'] ) ? 'ssl' : (string) key( $k ) );
}
function mxkt2_spur_url() { $k = mxkt2_klaenge(); $w = mxkt2_klang_key(); return '' !== $w ? $k[ $w ][1] : ''; }
add_action( 'admin_post_mxkt2_klang', function () {
	mxkt_post_ok(); $w = sanitize_key( wp_unslash( $_POST['klang'] ?? '' ) ); if ( isset( mxkt2_klaenge()[ $w ] ) ) { update_user_meta( get_current_user_id(), 'mxkl2_klang', $w ); }
	mxkt2_zurueck( 'spur', 'klangok' );
} );
function mxkt2_klang_wahl_html() {
	$k = mxkt2_klaenge(); if ( count( $k ) < 1 ) { return ''; } $w = mxkt2_klang_key(); $h = '<div class="mk2-k"><b>🎧 Zwei Klänge zum Testen</b><span class="mxnm-k">Hör beide kurz an und bleib bei dem, der sich für dich ruhiger und klarer anfühlt. Du kannst jederzeit wechseln.</span>';
	foreach ( $k as $key => $x ) { $h .= '<div class="mxhz-ton" data-min="5" data-vol="0.5"><b>' . esc_html( $x[0] ) . '</b><p class="mxnm-k">' . esc_html( $x[2] ) . '</p><audio preload="none" src="' . esc_url( $x[1] ) . '"></audio><button type="button" class="mxnm-b zwei ton" data-t="▶ Zum Testen (5 Min.)">▶ Zum Testen (5 Min.)</button></div>'; }
	if ( count( $k ) > 1 ) {
		$o = ''; foreach ( $k as $key => $x ) { $o .= '<option value="' . esc_attr( $key ) . '"' . ( $key === $w ? ' selected' : '' ) . '>' . esc_html( $x[0] ) . '</option>'; }
		$h .= mxkt2_start_form( 'mxkt2_klang', 'spur', '<label class="mxnm-k" for="mk2-kl">Diesen Klang nutze ich für Anker und Nacht</label><select id="mk2-kl" name="klang">' . $o . '</select>', 'Auswahl speichern', 'mxnm-b' );
	}
	return $h . '</div>';
}
function mxkt2_spur_mediathek() {
	if ( ! function_exists( 'get_posts' ) || ! function_exists( 'wp_get_attachment_url' ) ) { return array(); }
	$r = array(); foreach ( (array) get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'post_mime_type' => 'audio', 'numberposts' => 60, 'orderby' => 'date', 'order' => 'DESC' ) ) as $x ) { $u = (string) wp_get_attachment_url( $x->ID ); if ( preg_match( '~^https://~i', $u ) ) { $r[ $u ] = (string) ( $x->post_title ?? basename( $u ) ); } }
	return $r;
}
function mxkt2_spur_titel() { $k = mxkt2_klaenge(); $w = mxkt2_klang_key(); return '' !== $w ? $k[ $w ][0] : 'Binaural Beat mit SSL'; }
function mxkt2_spur_html() {
	$s = mxkt2_spur(); $adm = current_user_can( 'manage_options' ); $n = mxkt2_woche( '_spur' ); $mt = ''; if ( $adm ) { foreach ( mxkt2_spur_mediathek() as $mu => $mn ) { $mt .= '<option value="' . esc_attr( $mu ) . '"' . ( $mu === $s['u'] ? ' selected' : '' ) . '>' . esc_html( $mn ) . '</option>'; } } $l = mxkt_log(); $heute = ! empty( $l[ mxkt2_heute() ]['_spur'] );
	$h = '<h3>🎼 Klarheits-Nachtspur</h3><p class="mxnm-k">Dein Klang, ' . esc_html( mxkt2_spur_titel() ) . ', wird mit dem Gefühl „Ich bin klar und wach“ verbunden. Nachts, im zweiten Fenster, spielt er leise und erinnert dein Gehirn an dieses Gefühl. In einer kleinen Studie (Konkoly u. a., 2024) gab es mit diesem Prinzip fast dreimal so viele Klarträume pro Woche. Die Ergebnisse sind noch vorläufig, und dein Klang ist ein Übungsweg, kein Beweis.</p>' . mxkt2_meldung();
	$h .= '<div class="mk2-k"><b>⭐ Unsere Empfehlung: von Anfang an immer</b><span class="mxnm-k">Nutze einen der beiden Klänge ab dem ersten Tag, nicht erst in einer späteren Klasse. Je öfter er mit „Ich bin klar und wach“ verbunden wird, desto besser kann er nachts wirken. Täglich 5 Minuten als Anker, in jeder Probenacht leise im zweiten Fenster, und gern auch zum Einschlafen.</span></div>';
	if ( '' === mxkt_ton_url() ) { $h .= '<p class="mxnm-k">' . ( $adm ? 'Noch kein Klang hinterlegt. Wähle unten eine Datei aus deiner Mediathek oder füge einen Link ein.' : 'Der Klang wird bald hier freigeschaltet.' ) . '</p>'; }
	else {
		$h .= '<div class="mk2-k"><b>So geht es</b><ol class="mk2-sl" style="margin:6px 0 6px 18px"><li><b>Tagsüber verankern.</b> Kopfhörer auf, Klang 5 Minuten laufen lassen und dabei das Gefühl halten: „Ich bin klar, ich bin wach.“ An 3 bis 5 Tagen, gern mehrmals am Tag.</li><li><b>Nachts im zweiten Fenster.</b> Beim Wach-zurück-ins-Bett den Klang <b>ganz leise</b> starten. Er schaltet sich nach 20 Minuten selbst ab. Wenn er dich weckt, ist er zu laut: leiser stellen oder weglassen.</li><li><b>Morgens eintragen,</b> wie die Nacht war. Der Muster-Motor vergleicht Nächte mit und ohne Spur.</li></ol><span class="mxnm-k">Für den Beat brauchst du Stereo-Kopfhörer oder kleine Ohrstöpsel. Nachts bequem und nicht drückend.</span></div>';
		$h .= mxkt2_klang_wahl_html() . mxkt_ton_html( 'tag' ) . mxkt_ton_html( 'nacht' );
		$h .= '<div class="mk2-k"><span class="mk2-pt">' . (int) $n . ' Nächte mit Spur in den letzten 7 Tagen</span>' . mxkt2_form( 'mxkt2_spur_ok', array( 't' => 'spur' ), $heute ? '✓ Heute Nacht mit Spur (antippen zum Zurücknehmen)' : 'Heute Nacht mit Spur', $heute ? 'mxnm-b' : 'mxnm-b zwei' ) . '</div>';
	}
	if ( $adm ) {
		$h .= '<div class="mk2-k"><b>⚙ Nur für dich: anderen Binaural Beat hinterlegen (ersetzt den mitgelieferten für alle)</b><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxkt2_spur_set"><input type="hidden" name="t" value="spur">' . wp_nonce_field( 'mxkt', '_wpnonce', true, false )
			. '<label class="mxnm-k" for="mk2-st1">Titel</label><input type="text" id="mk2-st1" name="titel" maxlength="80" value="' . esc_attr( '' !== $s['t'] ? $s['t'] : 'Binaural Beat mit SSL' ) . '">'
			. ( $mt ? '<label class="mxnm-k" for="mk2-sm" style="display:block;margin-top:8px">Datei aus deiner Mediathek (Audio)</label><select id="mk2-sm" name="m"><option value="">– nichts gewählt –</option>' . $mt . '</select>' : '<span class="mxnm-k" style="display:block;margin-top:8px">In deiner Mediathek liegt noch keine Audiodatei. Lade sie dort unter Mediathek → Datei hinzufügen hoch, dann erscheint sie hier zur Auswahl.</span>' )
			. '<label class="mxnm-k" for="mk2-su" style="display:block;margin-top:8px">oder Link zur Datei (https, endet auf .mp3 u. ä.)</label><input type="url" id="mk2-su" name="u" placeholder="https://…" value="' . esc_attr( $s['u'] ) . '"><button class="mxnm-b">Speichern</button></form>'
			. ( '' !== $s['u'] ? mxkt2_form( 'mxkt2_spur_del', array( 't' => 'spur' ), 'Entfernen', 'mxnm-b zwei' ) : '' ) . '<span class="mxnm-k">Der Klang ersetzt auch den Ton bei „Tagsüber“ und „Nachts wach“, für alle. Ohne eigene Datei bleibt der Ton aus der Mediathek.</span></div>';
	}
	return $h;
}
add_action( 'admin_post_mxkt2_spur_ok', function () { mxkt_post_ok(); $l = mxkt_log(); mxkt2_setzen( '_spur', empty( $l[ mxkt2_heute() ]['_spur'] ) ? 1 : null ); mxkt2_zurueck( 'spur', 'spurok' ); } );
add_action( 'admin_post_mxkt2_spur_set', function () {
	mxkt_post_ok(); if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Kein Zugriff.' ); }
	$t = mb_substr( sanitize_text_field( wp_unslash( $_POST['titel'] ?? '' ) ), 0, 80 ); $u = '';
	$m = esc_url_raw( wp_unslash( $_POST['m'] ?? '' ) ); if ( '' !== $m ) { $u = $m; }
	if ( '' === $u ) { $u = esc_url_raw( wp_unslash( $_POST['u'] ?? '' ) ); }
	if ( '' !== $u && preg_match( '~^https://~i', $u ) ) { update_option( 'mxkt2_spur', array( 'u' => $u, 't' => $t ), false ); mxkt2_zurueck( 'spur', 'spurset' ); }
	mxkt2_zurueck( 'spur', 'spurleer' );
} );
add_action( 'admin_post_mxkt2_spur_del', function () { mxkt_post_ok(); if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Kein Zugriff.' ); } delete_option( 'mxkt2_spur' ); mxkt2_zurueck( 'spur', 'spurdel' ); } );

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
		array( 'probe', '🎭', 'Traumprobe', mxkt2_woche( '_probe' ) . ' von 2 diese Woche' ),
		array( 'inkub', '🌠', 'Traum einpflanzen', $in ? $ij . ' von ' . $in . ' aufgetaucht' : 'Thema an der Schwelle' ),
		array( 'spur', '🎼', 'Klarheits-Nachtspur', mxkt2_woche( '_spur' ) . ' Nächte diese Woche' ),
	);
}
function mxkt2_panels() {
	$o = '';
	foreach ( array( 'labor2' => 'mxkt2_einsch_html', 'probe' => 'mxkt2_probe_html', 'inkub' => 'mxkt2_inkub_html', 'spur' => 'mxkt2_spur_html' ) as $k => $fn ) { $o .= '<div class="mxnm-p" data-p="' . esc_attr( $k ) . '">' . $fn() . '</div>'; }
	return mxkt2_css() . mxkt2_js() . $o;
}
function mxkt2_css() {
	$P = 'html body .mxkt.mxkt.mxkt.mxkt.mxkt.mxkt.mxkt .mxnm-p.on '; $t = '#241a4a';
	return '<style>' . $P . '.mk2-k{margin:12px 0;padding:12px 14px;border:1px solid #c4b8ec;border-left:4px solid #d9b95f;border-radius:14px;background:#f8f5fe}' . $P . '.mk2-k>b{display:block;margin-bottom:4px}' . $P . '.mk2-k>span.mxnm-k{display:block;margin:4px 0}'
		. $P . '.mk2-pt{display:block;margin:6px 0;font-weight:700;letter-spacing:.04em}' . $P . '.mk2-f{display:block;margin:8px 0}' . $P . '.mk2-f select,' . $P . '.mk2-f input[type=text],' . $P . '.mk2-k select,' . $P . '.mk2-k input[type=text],' . $P . '.mk2-k input[type=url]{width:100%;margin:4px 0}'
		. $P . '.mk2-bx{margin:10px 0;padding:12px 14px;border-radius:12px;border:1px dashed #b8932f;background:#fffaf0;line-height:1.6;font-size:1.02rem;color:' . $t . '!important;-webkit-text-fill-color:' . $t . '!important;white-space:pre-line}'
		. $P . '.mk2-wort{margin:10px 0;text-align:center;font-size:2rem;font-weight:800;letter-spacing:.12em}' . $P . '.mk2-wa{display:flex;flex-wrap:wrap;gap:8px;margin:8px 0}' . $P . '.mk2-wa button.an{background:#d9b95f!important;border-color:#b8932f!important;color:#1a1405!important;-webkit-text-fill-color:#1a1405!important}'
		. $P . '.mk2-sl li{margin:0 0 5px;padding:4px 6px;border-radius:8px}' . $P . '.mk2-sl li.jetzt{background:#efe6c8}' . $P . '.mk2-m{margin:6px 0}'
		. '</style>';
}
function mxkt2_js() {
	return '<script>(function(){if(window.mk2)return;window.mk2={sa:false,tm:null,stop:function(b){this.sa=false;if(this.tm){clearTimeout(this.tm);this.tm=null}try{if(window.speechSynthesis)speechSynthesis.cancel()}catch(e){}if(b)b.textContent=b.getAttribute("data-t");document.querySelectorAll(".mk2-sl li.jetzt").forEach(function(e){e.classList.remove("jetzt")})},
play:function(b,ol){var me=this;if(me.sa){me.stop(b);return}var S;try{S=JSON.parse(b.getAttribute("data-s"))}catch(e){return}var i=0;me.sa=true;b.textContent="⏹ Stopp";
function nx(){if(!me.sa)return;if(i>=S.length){me.stop(b);return}[].forEach.call(ol.children,function(e){e.classList.remove("jetzt")});if(ol.children[i])ol.children[i].classList.add("jetzt");var p=S[i][1]||4,t=S[i][0];i++;function w(){if(me.sa)me.tm=setTimeout(nx,p*1000)}
if(window.speechSynthesis){var u=new SpeechSynthesisUtterance(t);u.lang="de-DE";u.rate=.82;u.volume=.7;u.onend=w;u.onerror=w;speechSynthesis.speak(u)}else{me.tm=setTimeout(nx,(p+Math.min(8,t.length/14))*1000)}}
nx()}}})();var v=document.getElementById("mk2-iv");if(v&&!v.getAttribute("data-i")){v.setAttribute("data-i","1");v.addEventListener("click",function(){if(window.mk2)window.mk2.play(v,document.getElementById("mk2-is"))})}</script>';
}

// Luna weiß, was es gibt, und spricht bei Außerkörpererfahrung und Astralreise aus der Matrixxer-Lehre
add_filter( 'mxkt_system_extra', function ( $s, $k ) {
	$n = mxkt2_woche( '_sofort' ); $e = mxkt2_einsch_stand()[0]; $pr = mxkt2_woche( '_probe' ); $sp = mxkt2_woche( '_spur' ); $ink = mxkt2_inkub_stand();
	$o = "\nNEUE WERKZEUGE unter „Heute“ (verweise darauf, wenn es passt, ohne sie aufzuzählen): Empfehle allen von Anfang an den Klarheits-Klang (Binaural Beat, Klarheits-Nachtspur): täglich 5 Minuten als Anker, in Probenächten leise im zweiten Fenster, ohne Kopfhörer-Zwang beim Einschlafen. Sofort-Pfad (2 Nächte pro Woche Wach-zurück-ins-Bett mit MILD ab Tag 1, läuft neben dem Unterricht), Aufwach-Anker (nach jedem Aufwachen erst ein Check, dann still bleiben), Einschlaf-Labor (schnell einschlafen: Mischen, Körperreise, Atmen), Traumprobe (traumartige Szenen mit Unmöglichem, darin der Check), Traum einpflanzen (Thema an der Schwelle, Löffel-Trick), Klarheits-Nachtspur (Binaural Beat mit SSL: tagsüber verankern, nachts leise im zweiten Fenster) und der Muster-Motor in „Erkenntnisse“.\n"
		. 'Stand dieser Schülerin (letzte 7 Tage): Sofort-Pfad ' . $n . ' von 2 Nächten, Traumprobe ' . $pr . ' von 2, Nächte mit Nachtspur ' . $sp . ', Einschlaf-Labor-Einträge insgesamt ' . $e . ', Traum-einpflanzen-Auswertungen ' . $ink[0] . ".\n"
		. "STIMME bei Außerkörpererfahrung, Astralreise und den besonderen Wegen: Du sprichst aus der Matrixxer-Lehre („in unserer Erfahrung“, „in der Matrixxer-Lehre“), nicht distanziert („Menschen berichten“). Was wissenschaftlich offen oder nicht belegt ist, sagst du dazu ehrlich und ruhig.\n";
	return $s . $o;
}, 20, 2 );
