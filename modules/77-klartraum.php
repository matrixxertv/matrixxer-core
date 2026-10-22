<?php
/* Matrixxer Core – Modul: Klartraum-Weg (nur Admin) – offenes Stufen-Programm für Traumerinnerung und Klarträume,
   mit täglichen Übungen, Einflussfaktoren, Auswertung aus dem Traumprotokoll und einem Begleiter für das Traumgespräch am Morgen. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function mxkt_ok() { return is_user_logged_in() && current_user_can( 'manage_options' ); }
function mxkt_url( $a = array() ) { return function_exists( 'mxco_url' ) ? mxco_url( array_merge( array( 'ansicht' => 'klartraum' ), $a ) ) : home_url( '/' ); }

// ---------------------------------------------------------------------------
// Stufen: offen, ohne Enddatum. Die nächste Stufe wird vorgeschlagen, sobald das Ziel erreicht ist.
// Übungen: id => array( Zeit, Text, Minuten )
// ---------------------------------------------------------------------------
function mxkt_stufen() {
	return array(
		1 => array(
			'titel' => 'Erinnerung zurückholen',
			'kurz'  => 'Deine Träume wieder festhalten, jede Nacht ein bisschen mehr.',
			'warum' => 'Ohne Erinnerung gibt es keinen Klartraum, an den du dich erinnern kannst. Fast jeder träumt jede Nacht mehrmals. Die Erinnerung ist ein Muskel: Sie wird stärker, wenn du ihr zeigst, dass Träume dir wichtig sind. Am meisten bringt der Moment direkt nach dem Aufwachen, bevor der Alltag den Traum überschreibt.',
			'ziel'  => 'An mindestens 10 von 14 Nächten etwas erinnert (auch Fetzen zählen).',
			'test'  => array( 'erinnert14' => 10 ),
			'ueb'   => array(
				'still'   => array( 'morgens', 'Beim Aufwachen liegen bleiben, Augen zu, nicht bewegen. 1 bis 2 Minuten nach Bildern, Gefühlen, Orten tasten. Dann langsam zurück in die Schlafposition drehen, oft kommt dort mehr.', 3 ),
				'notiz'   => array( 'morgens', 'Sofort aufschreiben, noch vor dem Handy: im Traumprotokoll oder im Gespräch mit deinem Begleiter. Auch ein einziges Bild oder ein Gefühl zählt.', 4 ),
				'rueck'   => array( 'tagsueber', 'Einmal am Tag kurz an den Traum der letzten Nacht denken. Gibt es eine Verbindung zum Tag?', 1 ),
				'absicht' => array( 'abends', 'Absicht beim Einschlafen: „Heute Nacht erinnere ich mich an meinen Traum.“ Dreimal ruhig sagen und schon fühlen, wie du morgens aufwachst und dich erinnerst.', 2 ),
				'bereit'  => array( 'abends', 'Stift und Papier oder Handy (Bildschirm dunkel) griffbereit legen. Wenn möglich ohne lauten Wecker aufwachen.', 1 ),
			),
			'tipps' => array( 'Wach nachts kurz auf? Sofort ein Stichwort notieren, das reicht.', 'Alkohol, spätes Essen und Bildschirm bis zum Einschlafen schwächen bei vielen die Erinnerung. Unten bei „Letzte Nacht“ siehst du nach einigen Wochen, was bei dir wirkt.', 'An Tagen ohne Erinnerung trotzdem eintragen: „Nichts erinnert“. Auch das zählt für die Auswertung.' ),
		),
		2 => array(
			'titel' => 'Wach im Alltag',
			'kurz'  => 'Die Gewohnheit aufbauen, die im Traum zur Frage wird: Träume ich?',
			'warum' => 'Was du am Tag oft und mit echter Aufmerksamkeit tust, tauchst du auch im Traum. Ein Reality Check nur nebenbei bringt wenig. Halte inne, schau genau hin und rechne ernsthaft damit, dass du träumen könntest. Deine Traumzeichen (Dinge, die in deinen Träumen oft vorkommen) sind dabei die besten Auslöser.',
			'ziel'  => 'Erinnerung bleibt stabil (10 von 14 Nächten) und an mindestens 10 von 14 Tagen Reality Checks gemacht.',
			'test'  => array( 'erinnert14' => 10, 'rc14' => 10 ),
			'ueb'   => array(
				'notiz'   => array( 'morgens', 'Traum aufschreiben und 1 Traumzeichen markieren: Was war seltsam, was kommt öfter vor?', 4 ),
				'rc'      => array( 'tagsueber', 'Mindestens 10 Reality Checks: Finger durch die Handfläche drücken, Nase zuhalten und trotzdem atmen versuchen, Text lesen, wegschauen, nochmal lesen. Jedes Mal fragen: „Träume ich gerade?“', 5 ),
				'ausloes' => array( 'tagsueber', 'Feste Auslöser wählen (zum Beispiel jede Tür, jeder Spiegel, jedes Mal Handy entsperren) und dort den Check machen.', 0 ),
				'atmen'   => array( 'abends', '5 Minuten ruhiger Atem oder Meditation vor dem Schlafen.', 5 ),
				'absicht' => array( 'abends', 'Absicht: „Heute Nacht erkenne ich, dass ich träume.“ Dabei an dein häufigstes Traumzeichen denken.', 2 ),
			),
			'tipps' => array( 'Lieber 10 echte Checks als 50 nebenbei.', 'Wenn dir am Tag etwas Seltsames passiert, ist das der perfekte Moment für einen Check.', 'Hast du ein Traumzeichen erkannt (zum Beispiel immer wieder eine Schule oder Wasser)? Mach es zu deinem Auslöser am Tag.' ),
		),
		3 => array(
			'titel' => 'Klarträume auslösen',
			'kurz'  => 'Gezielte Techniken in der Nacht: Wach-zurück-ins-Bett, MILD und dein hypnagoger Zustand.',
			'warum' => 'Die längsten und lebhaftesten Träume kommen in der zweiten Nachthälfte. Wenn du nach etwa 5 bis 6 Stunden kurz aufwachst, wach wirst und dann mit klarer Absicht wieder einschläfst, steigt die Chance auf einen Klartraum deutlich. Du kennst hypnagoge Zustände gut. Das ist dein Vorteil: Du kannst den Übergang beobachten, statt einfach wegzudämmern.',
			'ziel'  => 'Dein erster Klartraum auf diesem Weg (im Traumprotokoll als Klartraum eingetragen).',
			'test'  => array( 'klar_ab_stufe' => 1 ),
			'ueb'   => array(
				'notiz'  => array( 'morgens', 'Traum aufschreiben, Traumzeichen markieren, kurz mit dem Begleiter durchgehen.', 5 ),
				'rc'     => array( 'tagsueber', '10 echte Reality Checks, wie in Stufe 2.', 5 ),
				'wbtb'   => array( 'nachts', 'Wach-zurück-ins-Bett (2 bis 3 Nächte pro Woche, nicht jede Nacht): Wecker nach etwa 5 bis 6 Stunden, 15 bis 30 Minuten wach bleiben, deinen letzten Traum lesen, dann mit der MILD-Absicht wieder hinlegen.', 20 ),
				'mild'   => array( 'nachts', 'MILD beim Wiedereinschlafen: Den letzten Traum innerlich nachspielen, an der Stelle mit dem Traumzeichen erkennen „Ich träume“ und sagen: „Beim nächsten Traum erkenne ich, dass ich träume.“ So lange wiederholen, bis du einschläfst.', 5 ),
				'hypno'  => array( 'nachts', 'Hypnagoger Übergang: Körper ruhig, Geist wach. Bilder, Geräusche und Vibrationen nur beobachten, nicht festhalten. Wenn eine Szene stabil wird, sanft hineingehen.', 0 ),
			),
			'tipps' => array( 'Nicht jede Nacht Wach-zurück-ins-Bett, sonst leidet der Schlaf. 2 bis 3 Mal pro Woche reicht, am besten vor freien Morgen.', 'Kommt Aufregung, wenn du klar wirst? Sofort Hände reiben oder auf den Boden schauen, das stabilisiert.', 'Ein falsches Erwachen (du glaubst, du bist wach) ist ein Zeichen, dass du nah dran bist: Reality Check machen.' ),
		),
		4 => array(
			'titel' => 'Klarträume halten und vertiefen',
			'kurz'  => 'Länger klar bleiben, Ziele im Traum und regelmäßig wiederholen.',
			'warum' => 'Nach den ersten Klarträumen geht es darum, sie zu halten und bewusst zu nutzen. Stabilisieren, ruhig bleiben, ein Ziel haben. Mit der Zeit werden Klarträume regelmäßig, nicht nur Glückstreffer.',
			'ziel'  => 'Regelmäßig: mindestens 4 Klarträume in 30 Tagen. Danach geht es offen weiter.',
			'test'  => array( 'klar30' => 4 ),
			'ueb'   => array(
				'notiz'  => array( 'morgens', 'Traum aufschreiben. Bei Klarträumen: Wie lange klar? Was hat dich klar gemacht? Was hat dich geweckt?', 5 ),
				'rc'     => array( 'tagsueber', '10 echte Reality Checks.', 5 ),
				'ziel'   => array( 'abends', 'Ein Ziel für den nächsten Klartraum wählen (zum Beispiel fliegen, eine Frage stellen, eine Person treffen) und es dir vor dem Einschlafen vorstellen.', 3 ),
				'wbtb'   => array( 'nachts', 'Wach-zurück-ins-Bett 2 bis 3 Mal pro Woche, mit MILD oder hypnagogem Übergang.', 20 ),
			),
			'tipps' => array( 'Stabilisieren: Hände reiben, etwas im Traum anfassen, laut sagen „Klarheit jetzt“.', 'Wird der Traum blass, dich im Traum um dich selbst drehen.', 'Nicht zu aufgeregt werden, ruhige Freude hält länger.' ),
		),
	);
}
function mxkt_zeiten() { return array( 'morgens' => '🌅 Morgens', 'tagsueber' => '☀️ Tagsüber', 'abends' => '🌙 Abends', 'nachts' => '🌌 In der Nacht' ); }
// Einflussfaktoren der letzten Nacht (am Morgen eintragen, zählen für das Datum des Traums)
function mxkt_faktoren() {
	return array( 'alkohol' => 'Alkohol am Abend', 'spaet' => 'Spät gegessen', 'koffein' => 'Koffein am Nachmittag', 'screen' => 'Bildschirm bis zum Einschlafen', 'stress' => 'Stress oder Grübeln', 'kurz' => 'Unter 6 Stunden geschlafen', 'wecker' => 'Vom Wecker gerissen', 'wach' => 'Nachts wach geworden', 'ritual' => 'Einschlaf-Ritual gemacht', 'b' => 'Frequenz oder Musik zum Einschlafen' );
}

// ---------------------------------------------------------------------------
// Daten
// ---------------------------------------------------------------------------
function mxkt_p() { $p = get_user_meta( get_current_user_id(), 'mxkt_p', true ); $p = is_array( $p ) ? $p : array(); return $p + array( 'stufe' => 1, 'seit' => array( 1 => current_time( 'Y-m-d' ) ) ); }
function mxkt_p_save( $p ) { update_user_meta( get_current_user_id(), 'mxkt_p', $p ); }
function mxkt_d() { $d = get_user_meta( get_current_user_id(), 'mxkt_d', true ); return is_array( $d ) ? $d : array(); }
function mxkt_d_save( $d ) { if ( count( $d ) > 800 ) { ksort( $d ); $d = array_slice( $d, -800, null, true ); } update_user_meta( get_current_user_id(), 'mxkt_d', $d ); }
// Traumprotokoll: tag => array( art, klarheit, text )
function mxkt_traeume( $tage = 90 ) {
	if ( ! function_exists( 'mxtr_t' ) ) { return array(); }
	global $wpdb; $ab = wp_date( 'Y-m-d', current_time( 'timestamp' ) - $tage * DAY_IN_SECONDS );
	$r = $wpdb->get_results( $wpdb->prepare( 'SELECT tag, art, klarheit, text FROM ' . mxtr_t( 'eintrag' ) . ' WHERE user_id=%d AND tag>=%s ORDER BY tag ASC', get_current_user_id(), $ab ) );
	$o = array(); foreach ( (array) $r as $x ) { $o[ $x->tag ] = array( 'art' => $x->art, 'kl' => (int) $x->klarheit, 'tx' => (string) $x->text ); }
	return $o;
}
function mxkt_tage( $n ) { $o = array(); $t = current_time( 'timestamp' ); for ( $i = $n - 1; $i >= 0; $i-- ) { $o[] = wp_date( 'Y-m-d', $t - $i * DAY_IN_SECONDS ); } return $o; }
function mxkt_zahlen() {
	$tr = mxkt_traeume( 90 ); $d = mxkt_d(); $p = mxkt_p(); $z = array();
	foreach ( array( 7, 14, 30 ) as $n ) {
		$e = 0; $k = 0; $ein = 0; $rc = 0;
		foreach ( mxkt_tage( $n ) as $t ) {
			if ( isset( $tr[ $t ] ) ) { $ein++; if ( 'nichts' !== $tr[ $t ]['art'] ) { $e++; } if ( 'klar' === $tr[ $t ]['art'] ) { $k++; } }
			if ( ! empty( $d[ $t ]['c'] ) && in_array( 'rc', $d[ $t ]['c'], true ) ) { $rc++; }
		}
		$z[ $n ] = array( 'erinnert' => $e, 'klar' => $k, 'eingetragen' => $ein, 'rc' => $rc );
	}
	$seit = $p['seit'][ $p['stufe'] ] ?? current_time( 'Y-m-d' ); $kab = 0; $kges = 0;
	foreach ( $tr as $t => $x ) { if ( 'klar' === $x['art'] ) { $kges++; if ( $t >= $seit ) { $kab++; } } }
	$z['klar_ab_stufe'] = $kab; $z['klar90'] = $kges;
	$serie = 0; foreach ( array_reverse( mxkt_tage( 90 ) ) as $i => $t ) { if ( isset( $tr[ $t ] ) && 'nichts' !== $tr[ $t ]['art'] ) { $serie++; } elseif ( 0 === $i ) { continue; } else { break; } }
	$z['serie'] = $serie;
	return $z;
}
// Ziel der Stufe erreicht? Liefert array( erreicht, Liste von Fortschritts-Texten )
function mxkt_ziel( $nr, $z ) {
	$st = mxkt_stufen()[ $nr ]; $ok = true; $txt = array();
	foreach ( $st['test'] as $k => $soll ) {
		if ( 'erinnert14' === $k ) { $ist = $z[14]['erinnert']; $txt[] = 'Erinnerte Nächte (14 Tage): ' . $ist . ' von ' . $soll; }
		elseif ( 'rc14' === $k ) { $ist = $z[14]['rc']; $txt[] = 'Tage mit Reality Checks (14 Tage): ' . $ist . ' von ' . $soll; }
		elseif ( 'klar_ab_stufe' === $k ) { $ist = $z['klar_ab_stufe']; $txt[] = 'Klarträume seit Beginn dieser Stufe: ' . $ist . ' von ' . $soll; }
		else { $ist = $z[30]['klar']; $txt[] = 'Klarträume (30 Tage): ' . $ist . ' von ' . $soll; }
		if ( $ist < $soll ) { $ok = false; }
	}
	return array( $ok, $txt );
}

// ---------------------------------------------------------------------------
// Reiter, Ansicht, Speichern
// ---------------------------------------------------------------------------
add_filter( 'mxco_tabs', function ( $t ) { if ( mxkt_ok() ) { $t['klartraum'] = array( 'Klartraum-Weg', mxkt_url() ); } return $t; }, 103 );
add_filter( 'mxco_ansicht', function ( $x, $ans, $uid ) { return 'klartraum' === $ans && mxkt_ok() ? mxkt_html() : $x; }, 10, 3 );

function mxkt_post_ok() { if ( ! mxkt_ok() ) { wp_die( 'Kein Zugriff.' ); } check_admin_referer( 'mxkt' ); }
add_action( 'admin_post_mxkt_heute', function () {
	mxkt_post_ok(); $t = current_time( 'Y-m-d' ); $d = mxkt_d(); $x = $d[ $t ] ?? array();
	$st = mxkt_stufen()[ mxkt_p()['stufe'] ] ?? mxkt_stufen()[1]; $c = array(); $f = array();
	foreach ( (array) ( $_POST['c'] ?? array() ) as $v ) { $v = sanitize_key( $v ); if ( isset( $st['ueb'][ $v ] ) ) { $c[] = $v; } }
	foreach ( (array) ( $_POST['fk'] ?? array() ) as $v ) { $v = sanitize_key( $v ); if ( isset( mxkt_faktoren()[ $v ] ) ) { $f[] = $v; } }
	$x['c'] = $c; $x['f'] = $f; $x['n'] = mb_substr( sanitize_textarea_field( wp_unslash( $_POST['n'] ?? '' ) ), 0, 1000 );
	$d[ $t ] = $x; mxkt_d_save( $d );
	wp_safe_redirect( mxkt_url( array( 'm' => 'ok' ) ) . '#heute' ); exit;
} );
add_action( 'admin_post_mxkt_stufe', function () {
	mxkt_post_ok(); $nr = (int) ( $_POST['nr'] ?? 0 ); $p = mxkt_p();
	if ( isset( mxkt_stufen()[ $nr ] ) ) { $p['stufe'] = $nr; if ( empty( $p['seit'][ $nr ] ) ) { $p['seit'][ $nr ] = current_time( 'Y-m-d' ); } mxkt_p_save( $p ); }
	wp_safe_redirect( mxkt_url( array( 'm' => 'stufe' ) ) ); exit;
} );
function mxkt_form( $aktion, $felder, $knopf, $cls = 'mxk-btn' ) {
	$h = '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:inline"><input type="hidden" name="action" value="' . esc_attr( $aktion ) . '">' . wp_nonce_field( 'mxkt', '_wpnonce', true, false );
	foreach ( $felder as $k => $v ) { $h .= '<input type="hidden" name="' . esc_attr( $k ) . '" value="' . esc_attr( $v ) . '">'; }
	return $h . '<button class="' . esc_attr( $cls ) . '">' . esc_html( $knopf ) . '</button></form>';
}

function mxkt_css() {
	return '<style>.mxkt{color:inherit}.mxkt,.mxkt label,.mxkt summary,.mxkt p{text-align:left!important}'
		. '.mxkt .mxkt-kopf{background:linear-gradient(135deg,#1a1048,#3b1f8f 60%,#6a3fe0);color:#fff;border-radius:20px;padding:18px 20px;margin:0 0 14px}.mxkt .mxkt-kopf *{color:#fff!important}.mxkt .mxkt-kopf small{opacity:.85}'
		. '.mxkt .mxkt-bar{height:10px;border-radius:99px;background:rgba(255,255,255,.25);overflow:hidden;margin:8px 0 4px}.mxkt .mxkt-bar i{display:block;height:100%;background:#f3d27a}'
		. '.mxkt .mxkt-stats{display:grid;grid-template-columns:repeat(4,1fr);gap:10px;margin:12px 0 0}@media(max-width:600px){.mxkt .mxkt-stats{grid-template-columns:1fr 1fr}}.mxkt .mxkt-stats div{background:rgba(255,255,255,.12);border-radius:14px;padding:10px 12px}.mxkt .mxkt-stats b{display:block;font-size:22px}'
		. '.mxkt .mxkt-hub{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin:0 0 14px}@media(max-width:560px){.mxkt .mxkt-hub{grid-template-columns:1fr}}.mxkt .mxkt-hub a{display:block;padding:14px;border-radius:16px;background:#120c2e;color:#fff!important;text-decoration:none!important;font-weight:700}.mxkt .mxkt-hub a small{display:block;font-weight:400;color:#cfc8ff;margin-top:3px}'
		. '.mxkt .mxkt-chk label{display:flex;align-items:flex-start;justify-content:flex-start!important;gap:12px;padding:12px 14px;border-radius:14px;border:1px solid #b9a6f5;background:#fff;color:#14112b;margin:0 0 8px;cursor:pointer;line-height:1.45}.mxkt .mxkt-chk input{width:22px;height:22px;accent-color:#7c4dff;flex:none;margin-top:1px}.mxkt .mxkt-chk small{color:#5a567a;white-space:nowrap}'
		. '.mxkt .mxkt-ch{display:flex;flex-wrap:wrap;gap:8px}.mxkt .mxkt-ch label{position:relative;cursor:pointer}.mxkt .mxkt-ch input{position:absolute;opacity:0;pointer-events:none}.mxkt .mxkt-ch span{display:inline-block;padding:8px 14px;border-radius:999px;border:1px solid #b9a6f5;background:#fff;color:#14112b;font-size:15px}.mxkt .mxkt-ch input:checked+span{background:linear-gradient(135deg,#7c4dff,#4b2fd0);color:#fff;border-color:#7c4dff;font-weight:700}'
		. '.mxkt h4{margin:16px 0 8px}.mxkt textarea{width:100%;box-sizing:border-box;border-radius:12px;border:1px solid #b9a6f5;padding:10px 12px;font:inherit;min-height:70px;background:#fff;color:#14112b}'
		. '.mxkt details.mxkt-st{border-radius:16px;border:1px solid #d9d2f5;background:#faf8ff;color:#14112b;margin:10px 0;padding:0 16px}.mxkt details.mxkt-st[open]{padding-bottom:14px}.mxkt details.mxkt-st>summary{cursor:pointer;list-style:none;display:flex;align-items:center;gap:10px;padding:14px 0;font-weight:800;font-size:17px}.mxkt details.mxkt-st>summary::-webkit-details-marker{display:none}.mxkt details.mxkt-st>summary::after{content:"\25BE";margin-left:auto;transition:transform .2s}.mxkt details.mxkt-st[open]>summary::after{transform:rotate(180deg)}.mxkt details.mxkt-st.an{border-color:#7c4dff;background:#efe9ff}'
		. '.mxkt .mxkt-wo{display:flex;gap:6px;align-items:flex-end;height:90px;margin:8px 0 4px}.mxkt .mxkt-wo span{flex:1;border-radius:6px 6px 2px 2px;background:#d9d2f5;min-height:4px;position:relative}.mxkt .mxkt-wo span.e{background:#8a63ff}.mxkt .mxkt-wo span.k{background:#f3b13a}'
		. '</style>';
}

function mxkt_html() {
	$h = mxkt_css() . ( function_exists( 'mxtf_css' ) ? mxtf_css() : '' ) . '<div class="mxkt">';
	$v = isset( $_GET['v'] ) ? sanitize_key( wp_unslash( $_GET['v'] ) ) : '';
	if ( 'begleiter' === $v ) { return $h . '<p><a class="mxk-btn mxk-btn2 mxco-sm" href="' . esc_url( mxkt_url() ) . '">&larr; Klartraum-Weg</a></p>' . mxkt_begleiter() . '</div>'; }
	$m = isset( $_GET['m'] ) ? sanitize_key( wp_unslash( $_GET['m'] ) ) : '';
	if ( 'ok' === $m ) { $h .= '<div class="mxk-card"><p style="margin:0">Gespeichert. Schön, dass du dranbleibst.</p></div>'; }
	if ( 'stufe' === $m ) { $h .= '<div class="mxk-card"><p style="margin:0">Deine Stufe ist gesetzt. Die Übungen unten passen sich an.</p></div>'; }
	$p = mxkt_p(); $nr = $p['stufe']; $alle = mxkt_stufen(); $st = $alle[ $nr ]; $z = mxkt_zahlen(); list( $ok, $txt ) = mxkt_ziel( $nr, $z );
	// Kopf
	$h .= '<div class="mxkt-kopf"><small>🌌 Dein Klartraum-Weg · Stufe ' . (int) $nr . ' von ' . count( $alle ) . ' · seit ' . esc_html( wp_date( 'j.n.Y', strtotime( ( $p['seit'][ $nr ] ?? current_time( 'Y-m-d' ) ) . ' 12:00' ) ) ) . '</small><h3 style="margin:4px 0 2px">' . esc_html( $st['titel'] ) . '</h3><p style="margin:0">' . esc_html( $st['kurz'] ) . '</p>';
	$h .= '<p class="mxk-small" style="margin:10px 0 0"><b>Ziel:</b> ' . esc_html( $st['ziel'] ) . '</p>';
	foreach ( $txt as $t ) { $h .= '<p class="mxk-small" style="margin:2px 0 0">' . esc_html( $t ) . '</p>'; }
	$h .= '<div class="mxkt-stats"><div><b>' . (int) $z[7]['erinnert'] . '/7</b><small>Nächte erinnert</small></div><div><b>' . (int) $z[30]['klar'] . '</b><small>Klarträume (30 Tage)</small></div><div><b>' . (int) $z['serie'] . '</b><small>Nächte in Folge erinnert</small></div><div><b>' . (int) $z[14]['rc'] . '/14</b><small>Tage mit Reality Checks</small></div></div></div>';
	if ( $ok && isset( $alle[ $nr + 1 ] ) ) { $h .= '<div class="mxk-card" style="border:2px solid #f3b13a"><p><b>Ziel erreicht!</b> Du bist bereit für Stufe ' . ( $nr + 1 ) . ': ' . esc_html( $alle[ $nr + 1 ]['titel'] ) . '. Die Übungen dieser Stufe nimmst du mit.</p>' . mxkt_form( 'mxkt_stufe', array( 'nr' => $nr + 1 ), 'Weiter zu Stufe ' . ( $nr + 1 ) ) . '</div>'; }
	// Schnellzugriff
	$h .= '<div class="mxkt-hub"><a href="' . esc_url( mxkt_url( array( 'v' => 'begleiter' ) ) ) . '">💬 Traumgespräch mit ' . esc_html( mxkt_name() ) . '<small>Morgens Traum erzählen, Details hervorholen, Traumzeichen finden</small></a><a href="' . esc_url( function_exists( 'mxco_url' ) ? mxco_url( array( 'ansicht' => 'traum' ) ) : '#' ) . '">🌙 Traum eintragen<small>Im Traumprotokoll (zählt für deinen Weg)</small></a></div>';
	// Heute
	$heute = mxkt_d()[ current_time( 'Y-m-d' ) ] ?? array(); $c = (array) ( $heute['c'] ?? array() ); $fk = (array) ( $heute['f'] ?? array() );
	$min = 0; foreach ( $st['ueb'] as $u ) { $min += (int) $u[2]; }
	$h .= '<div class="mxk-card" id="heute"><h3>Heute</h3><p class="mxk-small">Etwa ' . (int) min( 25, max( 10, $min ) ) . ' Minuten über den Tag verteilt. Hak ab, was du gemacht hast, und speichere am Ende.</p><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxkt_heute">' . wp_nonce_field( 'mxkt', '_wpnonce', true, false );
	foreach ( mxkt_zeiten() as $zk => $zn ) {
		$teil = ''; foreach ( $st['ueb'] as $id => $u ) { if ( $u[0] !== $zk ) { continue; } $teil .= '<label><input type="checkbox" name="c[]" value="' . esc_attr( $id ) . '"' . ( in_array( $id, $c, true ) ? ' checked' : '' ) . '><span>' . esc_html( $u[1] ) . ( $u[2] ? ' <small>· ' . (int) $u[2] . ' Min</small>' : '' ) . '</span></label>'; }
		if ( '' !== $teil ) { $h .= '<h4>' . esc_html( $zn ) . '</h4><div class="mxkt-chk">' . $teil . '</div>'; }
	}
	$h .= '<h4>🛏 Letzte Nacht</h4><p class="mxk-small" style="margin:0 0 8px">Was war gestern Abend und in der Nacht? Nach einigen Wochen zeigt dir die Auswertung, was deine Erinnerung stärkt oder schwächt.</p><div class="mxkt-ch">';
	foreach ( mxkt_faktoren() as $k => $l ) { $h .= '<label><input type="checkbox" name="fk[]" value="' . esc_attr( $k ) . '"' . ( in_array( $k, $fk, true ) ? ' checked' : '' ) . '><span>' . esc_html( $l ) . '</span></label>'; }
	$h .= '</div><h4>Notiz</h4><textarea name="n" maxlength="1000" placeholder="Was ist dir heute aufgefallen? Ein Traumzeichen, ein Gefühl, eine Idee …">' . esc_textarea( (string) ( $heute['n'] ?? '' ) ) . '</textarea><p style="margin-top:12px"><button class="mxk-btn">Speichern</button></p></form></div>';
	$h .= mxkt_auswertung();
	// Stufen
	$h .= '<div class="mxk-card"><h3>Die Stufen</h3><p class="mxk-small">Ohne Enddatum. Du gehst weiter, wenn das Ziel erreicht ist. Du kannst jede Stufe jederzeit nachlesen und auch selbst wechseln.</p>';
	foreach ( $alle as $n => $s ) {
		$h .= '<details class="mxkt-st' . ( $n === $nr ? ' an' : '' ) . '"' . ( $n === $nr ? '' : '' ) . '><summary>' . ( $n < $nr ? '✅' : ( $n === $nr ? '👉' : '○' ) ) . ' Stufe ' . (int) $n . ': ' . esc_html( $s['titel'] ) . '</summary>'
			. '<p><b>Warum:</b> ' . esc_html( $s['warum'] ) . '</p><p><b>Ziel:</b> ' . esc_html( $s['ziel'] ) . '</p><p><b>Übungen:</b></p><ul>';
		foreach ( $s['ueb'] as $u ) { $h .= '<li>' . esc_html( mxkt_zeiten()[ $u[0] ] . ': ' . $u[1] ) . '</li>'; }
		$h .= '</ul><p><b>Tipps:</b></p><ul>'; foreach ( $s['tipps'] as $t ) { $h .= '<li>' . esc_html( $t ) . '</li>'; }
		$h .= '</ul>' . ( $n !== $nr ? mxkt_form( 'mxkt_stufe', array( 'nr' => $n ), 'Zu dieser Stufe wechseln', 'mxk-btn mxk-btn2' ) : '' ) . '</details>';
	}
	return $h . '</div></div>';
}

// Auswertung: 14 Nächte als Balken, Einflussfaktoren im Vergleich
function mxkt_auswertung() {
	$tr = mxkt_traeume( 120 ); $d = mxkt_d();
	$h = '<div class="mxk-card"><h3>Auswertung</h3><p class="mxk-small" style="margin:0">Die letzten 14 Nächte (lila = erinnert, gold = Klartraum, grau = nichts oder nicht eingetragen; Höhe = Klarheit)</p><div class="mxkt-wo">';
	foreach ( mxkt_tage( 14 ) as $t ) {
		$x = $tr[ $t ] ?? null; $cls = ''; $hh = 6;
		if ( $x && 'nichts' !== $x['art'] ) { $cls = 'klar' === $x['art'] ? 'k' : 'e'; $hh = 30 + 12 * max( 1, $x['kl'] ); }
		$h .= '<span class="' . $cls . '" style="height:' . (int) $hh . 'px" title="' . esc_attr( wp_date( 'j.n.', strtotime( $t . ' 12:00' ) ) ) . '"></span>';
	}
	$h .= '</div><p class="mxk-small" style="margin:0">' . esc_html( wp_date( 'j.n.', strtotime( mxkt_tage( 14 )[0] . ' 12:00' ) ) ) . ' bis heute</p>';
	// Faktoren: Erinnerungsquote mit und ohne
	$zeilen = array();
	foreach ( mxkt_faktoren() as $k => $l ) {
		$mit = array( 0, 0 ); $ohne = array( 0, 0 );
		foreach ( $d as $t => $x ) {
			if ( empty( $x['f'] ) && empty( $x['c'] ) ) { continue; } if ( ! isset( $tr[ $t ] ) ) { continue; }
			$e = 'nichts' !== $tr[ $t ]['art'] ? 1 : 0;
			if ( in_array( $k, (array) ( $x['f'] ?? array() ), true ) ) { $mit[0]++; $mit[1] += $e; } else { $ohne[0]++; $ohne[1] += $e; }
		}
		if ( $mit[0] >= 3 && $ohne[0] >= 3 ) {
			$a = round( 100 * $mit[1] / $mit[0] ); $b = round( 100 * $ohne[1] / $ohne[0] );
			if ( abs( $a - $b ) >= 15 ) { $zeilen[ abs( $a - $b ) . $k ] = $l . ': erinnert in ' . $a . ' % der Nächte, sonst in ' . $b . ' % (' . $mit[0] . ' Nächte mit, ' . $ohne[0] . ' ohne).'; }
		}
	}
	krsort( $zeilen, SORT_NATURAL );
	$h .= '<h4>Was fällt auf?</h4>' . ( $zeilen ? '<ul><li>' . implode( '</li><li>', array_map( 'esc_html', $zeilen ) ) . '</li></ul>' : '<p class="mxk-small">Noch zu wenig Daten. Sobald du an mindestens 3 Nächten mit und 3 ohne einen Faktor einen Traum (oder „Nichts erinnert“) eingetragen hast, erscheinen hier deutliche Unterschiede.</p>' );
	return $h . '</div>';
}

// ---------------------------------------------------------------------------
// Begleiter: Traumgespräch (eigenes Gedächtnis, nutzt die KI-Verbindung des Wissens-Assistenten)
// ---------------------------------------------------------------------------
function mxkt_name() { $n = trim( (string) get_user_meta( get_current_user_id(), 'mxtf_name', true ) ); return '' !== $n ? $n : 'deinem Begleiter'; }
function mxkt_chat_lesen() { $c = get_user_meta( get_current_user_id(), 'mxkt_chat', true ); return is_array( $c ) ? $c : array(); }
function mxkt_gedaechtnis() { return (string) get_user_meta( get_current_user_id(), 'mxkt_gedaechtnis', true ); }
function mxkt_system() {
	$p = mxkt_p(); $st = mxkt_stufen()[ $p['stufe'] ]; $z = mxkt_zahlen(); $tr = array_reverse( mxkt_traeume( 30 ), true ); $o = ''; $n = 0;
	foreach ( $tr as $t => $x ) { if ( $n >= 14 || strlen( $o ) > 7000 ) { break; } $n++; $o .= '- ' . wp_date( 'j.n.', strtotime( $t . ' 12:00' ) ) . ' (' . ( function_exists( 'mxtr_arten' ) ? ( mxtr_arten()[ $x['art'] ] ?? $x['art'] ) : $x['art'] ) . ( $x['kl'] ? ', Klarheit ' . $x['kl'] . '/5' : '' ) . '): ' . mb_substr( $x['tx'], 0, 450 ) . "\n"; }
	$d = mxkt_d(); $f = array(); foreach ( array_slice( $d, -7, null, true ) as $t => $x ) { if ( ! empty( $x['f'] ) ) { $f[] = wp_date( 'j.n.', strtotime( $t . ' 12:00' ) ) . ': ' . implode( ', ', array_map( function ( $k ) { return mxkt_faktoren()[ $k ] ?? $k; }, $x['f'] ) ); } }
	$g = trim( mxkt_gedaechtnis() );
	return "Du bist der persönliche Traum-Begleiter von Nicki (Nicole Schreiber), Mitgründerin der Matrixxer Academy. Sie arbeitet seit über 20 Jahren in der Bewusstseinsforschung, hatte früher eine sehr detaillierte Traumerinnerung und viele Klarträume, kennt hypnagoge Zustände gut, und hat beides in letzter Zeit kaum noch. Ihr Ziel: sich wieder an ihre Träume erinnern und regelmäßig Klarträume erleben.\n\n"
		. "Morgens hilfst du ihr, den Traum hervorzuholen: Stelle immer nur EINE kurze Frage auf einmal, zum Beispiel nach Ort, Personen, Gefühl, Farben, Geräuschen, dem Moment kurz vor dem Aufwachen und dem Anfang. Fetzen sind wertvoll, lobe sie sachlich. Wenn genug da ist, fasse den Traum in 2 bis 4 Sätzen zusammen, benenne mögliche Traumzeichen (was seltsam war oder öfter vorkommt) und schlage vor, ihn ins Traumprotokoll zu übernehmen. Sonst beantwortest du Fragen zu Traumerinnerung und Klarträumen (Reality Checks, MILD, Wach-zurück-ins-Bett, hypnagoger Übergang, Stabilisieren) praxisnah und passend zu ihrer aktuellen Stufe. Deute Träume nicht ungefragt, und wenn, dann als Frage an sie.\n\n"
		. "Ton: warm, ruhig, wach, Du-Form, Deutsch, kurze Antworten (meist 2 bis 6 Sätze), keine Listen und Überschriften, keine Floskeln, keine Hinweise auf KI-Grenzen.\n\n"
		. 'Ihre aktuelle Stufe: ' . $p['stufe'] . ' (' . $st['titel'] . '). Ziel: ' . $st['ziel'] . "\n"
		. 'Zahlen: in den letzten 7 Nächten ' . $z[7]['erinnert'] . ' erinnert, ' . $z[30]['klar'] . ' Klarträume in 30 Tagen, ' . $z[14]['rc'] . " von 14 Tagen mit Reality Checks.\n"
		. ( $f ? 'Einflussfaktoren der letzten Nächte: ' . implode( '; ', $f ) . "\n" : '' )
		. ( '' !== $g ? "\nDein Gedächtnis über Nickis Träume (von dir fortgeschrieben, nutze es, zum Beispiel für wiederkehrende Traumzeichen):\n" . $g . "\n" : '' )
		. ( '' !== $o ? "\nIhre letzten Einträge im Traumprotokoll (neueste zuerst):\n" . $o : "\nIm Traumprotokoll steht noch nichts aus den letzten 30 Tagen.\n" )
		. "\nHeute ist " . wp_date( 'l, j. F Y' ) . '.';
}
function mxkt_gedaechtnis_update( $msgs ) {
	if ( ! function_exists( 'mxw_claude' ) ) { return; }
	$tr = ''; foreach ( $msgs as $x ) { $tr .= ( 'u' === $x['r'] ? 'Nicki' : 'Begleiter' ) . ': ' . $x['t'] . "\n"; } $tr = mb_substr( $tr, -9000 ); if ( strlen( $tr ) < 80 ) { return; }
	$alt = mxkt_gedaechtnis();
	$sys = 'Du führst das Gedächtnis des Traum-Begleiters von Nicki. Deutsch, kurze Stichpunkte, nur Wichtiges. Rubriken (nur ausfüllen, was bekannt ist): Wiederkehrende Traumzeichen und Orte, Personen, Gefühle und Themen, Klarträume (mit Datum, was half), Was die Erinnerung stärkt oder schwächt, Techniken und ihre Wirkung, Offene Fragen. Ergänze und verdichte das bisherige Gedächtnis, lösche nichts Wichtiges. Höchstens 4000 Zeichen.';
	$r = mxw_claude( $sys, array( array( 'role' => 'user', 'content' => "Bisheriges Gedächtnis:\n" . ( '' !== trim( $alt ) ? $alt : '(noch leer)' ) . "\n\nNeues Gespräch (" . wp_date( 'j.n.Y' ) . "):\n" . $tr . "\n\nGib das aktualisierte Gedächtnis aus." ) ), 1400 );
	if ( $r[0] && strlen( trim( $r[1] ) ) > 40 ) { update_user_meta( get_current_user_id(), 'mxkt_gedaechtnis', mb_substr( trim( $r[1] ), 0, 6000 ) ); }
}
function mxkt_fertig( $daten, $fn ) { if ( function_exists( 'mxtf_senden_dann' ) ) { mxtf_senden_dann( $daten, $fn ); } $fn(); wp_send_json_success( $daten ); }
add_action( 'wp_ajax_mxkt_chat', function () {
	check_ajax_referer( 'mxkt_chat' ); if ( ! mxkt_ok() ) { wp_send_json_error( 'Kein Zugriff.' ); }
	if ( ! function_exists( 'mxw_claude' ) ) { wp_send_json_error( 'Die KI-Verbindung ist nicht aktiv (Modul Wissens-Assistent).' ); }
	$q = mb_substr( trim( sanitize_textarea_field( wp_unslash( $_POST['msg'] ?? '' ) ) ), 0, 3000 ); if ( '' === $q ) { wp_send_json_error( 'Schreib bitte etwas.' ); }
	$h = mxkt_chat_lesen(); $msgs = array();
	foreach ( array_slice( $h, -16 ) as $x ) { $msgs[] = array( 'role' => 'u' === $x['r'] ? 'user' : 'assistant', 'content' => $x['t'] ); }
	while ( $msgs && 'user' !== $msgs[0]['role'] ) { array_shift( $msgs ); }
	$msgs[] = array( 'role' => 'user', 'content' => $q );
	$r = mxw_claude( mxkt_system(), $msgs, 1200 ); if ( ! $r[0] ) { wp_send_json_error( $r[1] ); }
	$h[] = array( 'r' => 'u', 't' => $q, 'ts' => time() ); $h[] = array( 'r' => 'a', 't' => $r[1], 'ts' => time() ); $h = array_slice( $h, -120 );
	update_user_meta( get_current_user_id(), 'mxkt_chat', $h );
	$mem = (int) get_user_meta( get_current_user_id(), 'mxkt_chat_mem', true ); if ( $mem > count( $h ) ) { $mem = 0; }
	if ( count( $h ) - $mem >= 6 ) { mxkt_fertig( $r[1], function () use ( $h, $mem ) { mxkt_gedaechtnis_update( array_slice( $h, $mem ) ); update_user_meta( get_current_user_id(), 'mxkt_chat_mem', count( $h ) ); } ); }
	wp_send_json_success( $r[1] );
} );
add_action( 'wp_ajax_mxkt_chat_neu', function () {
	check_ajax_referer( 'mxkt_chat' ); if ( ! mxkt_ok() ) { wp_send_json_error( 'Kein Zugriff.' ); }
	$uid = get_current_user_id(); $c = mxkt_chat_lesen(); $mem = (int) get_user_meta( $uid, 'mxkt_chat_mem', true ); if ( $mem > count( $c ) ) { $mem = 0; }
	$a = get_user_meta( $uid, 'mxkt_archiv', true ); $a = is_array( $a ) ? $a : array(); if ( $c ) { $a[] = array( 'ts' => time(), 'msgs' => $c ); $a = array_slice( $a, -100 ); update_user_meta( $uid, 'mxkt_archiv', $a ); }
	delete_user_meta( $uid, 'mxkt_chat' ); delete_user_meta( $uid, 'mxkt_chat_mem' );
	$rest = array_slice( $c, $mem );
	if ( count( $rest ) >= 2 ) { mxkt_fertig( null, function () use ( $rest ) { mxkt_gedaechtnis_update( $rest ); } ); }
	wp_send_json_success();
} );
function mxkt_bubble( $r, $t ) {
	if ( 'u' === $r ) { return '<div class="mxtf-row u"><div class="mxtf-m u">' . esc_html( $t ) . '</div></div>'; }
	return '<div class="mxtf-row a"><span class="mxtf-av" aria-hidden="true">🌙</span><div class="mxtf-m a">' . esc_html( $t ) . '</div></div>';
}
function mxkt_begleiter() {
	$h = '<div class="mxk-card"><div class="mxtf-kopf"><span class="mxtf-av" aria-hidden="true">🌙</span><div><b>Traumgespräch</b><small>mit ' . esc_html( mxkt_name() ) . '</small></div></div><p>Erzähl, was von der Nacht noch da ist, auch nur ein Bild oder ein Gefühl. Dein Begleiter fragt nach, hilft dir beim Erinnern und findet mit dir Traumzeichen. Er kennt deine Einträge im Traumprotokoll und merkt sich Wichtiges. Dein Text geht für die Antwort an die KI.</p>';
	$g = trim( mxkt_gedaechtnis() );
	$h .= '<details class="mxtf-b"><summary>Was sich dein Begleiter über deine Träume merkt</summary><div style="padding:0 16px 14px;white-space:pre-wrap">' . ( '' !== $g ? esc_html( $g ) : 'Noch nichts. Das füllt sich nach den ersten Gesprächen.' ) . '</div></details></div>';
	$h .= '<div class="mxk-card"><div class="mxtf-chat" id="mxkt-chat">';
	$c = mxkt_chat_lesen();
	if ( ! $c ) { $h .= mxkt_bubble( 'a', 'Guten Morgen, Nicki. Bleib noch einen Moment bei der Nacht. Was ist als Erstes da: ein Bild, ein Ort, ein Gefühl?' ); }
	foreach ( $c as $x ) { $h .= mxkt_bubble( $x['r'], $x['t'] ); }
	$h .= '</div><div class="mxtf-chips"><button type="button" data-q="Ich erinnere mich an fast nichts, nur ein Gefühl.">Nur ein Gefühl</button><button type="button" data-q="Ich habe einen Traum, hilf mir, mehr Details zu finden.">Mehr Details finden</button><button type="button" data-q="Ich hatte einen Klartraum!">Ich hatte einen Klartraum</button><button type="button" data-q="Welche Traumzeichen siehst du bei mir?">Meine Traumzeichen</button><button type="button" data-q="Was soll ich heute Nacht ausprobieren?">Was heute Nacht?</button></div>'
		. '<div class="mxtf-in"><textarea id="mxkt-msg" placeholder="Was ist von der Nacht noch da …" maxlength="3000"></textarea><button type="button" class="mxk-btn" id="mxkt-send">Senden</button></div><p class="mxk-small"><a href="#" id="mxkt-neu">Gespräch abschließen und neu beginnen</a></p></div>';
	$n = wp_create_nonce( 'mxkt_chat' ); $ajax = admin_url( 'admin-ajax.php' );
	$h .= '<script>(function(){var B=document.getElementById("mxkt-chat"),I=document.getElementById("mxkt-msg"),S=document.getElementById("mxkt-send"),busy=false,U=' . wp_json_encode( $ajax ) . ',N=' . wp_json_encode( $n ) . ';'
		. 'function add(c,t){var r=document.createElement("div");r.className="mxtf-row "+c;if(c==="a"){var a=document.createElement("span");a.className="mxtf-av";a.textContent="🌙";r.appendChild(a)}var d=document.createElement("div");d.className="mxtf-m "+c;d.textContent=t;r.appendChild(d);B.appendChild(r);B.scrollTop=B.scrollHeight;return d}'
		. 'function send(q){if(busy||!q.trim())return;busy=true;S.disabled=true;add("u",q);I.value="";var w=add("a","");w.classList.add("typ");w.innerHTML="<i></i><i></i><i></i>";var f=new FormData();f.append("action","mxkt_chat");f.append("_ajax_nonce",N);f.append("msg",q);'
		. 'fetch(U,{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){w.classList.remove("typ");w.textContent=j&&j.success?j.data:("Das hat leider nicht geklappt: "+(j&&j.data?j.data:""));busy=false;S.disabled=false;B.scrollTop=B.scrollHeight}).catch(function(){w.classList.remove("typ");w.textContent="Keine Verbindung. Bitte noch einmal.";busy=false;S.disabled=false})}'
		. 'S.addEventListener("click",function(){send(I.value)});I.addEventListener("keydown",function(e){if(e.key==="Enter"&&(e.metaKey||e.ctrlKey||(!e.shiftKey&&window.matchMedia("(hover:hover)").matches))){e.preventDefault();send(I.value)}});'
		. 'document.querySelectorAll(".mxtf-chips button").forEach(function(b){b.addEventListener("click",function(){send(b.getAttribute("data-q"))})});'
		. 'document.getElementById("mxkt-neu").addEventListener("click",function(e){e.preventDefault();if(!confirm("Gespräch abschließen? Dein Begleiter merkt sich das Wichtige."))return;this.textContent="Einen Moment …";var f=new FormData();f.append("action","mxkt_chat_neu");f.append("_ajax_nonce",N);fetch(U,{method:"POST",body:f,credentials:"same-origin"}).then(function(){location.reload()})});B.scrollTop=B.scrollHeight})();</script>';
	return $h;
}
