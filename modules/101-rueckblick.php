<?php
/**
 * Alma und Luna: Rückblick zu Beginn jeder Sitzung
 * Zu Beginn schaut die Begleiterin, was seit der letzten Sitzung mit ihr eingetragen wurde
 * (Logbuch, Traumjournal, Beobachter, 52-Wochen-Journal u. a.), und bespricht das Auffällige kurz.
 * Es gelten nur die Daten, die die Person für Alma und Luna freigegeben hat (Einstellungen).
 * War die letzte Sitzung gestern, geht es nur um gestern; nach drei Tagen um alle drei Tage; höchstens 14 Tage.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

// Zeitpunkt der letzten eigenen Nachricht der Person in einer Sitzung mit Alma oder Luna (0 = noch nie)
function mxsr_u_ts( $msgs ) {
	$m = 0; if ( ! is_array( $msgs ) ) { return 0; }
	foreach ( $msgs as $x ) { if ( is_array( $x ) && 'u' === ( $x['r'] ?? '' ) && ! empty( $x['ts'] ) ) { $m = max( $m, (int) $x['ts'] ); } }
	return $m;
}
function mxsr_liste( $uid, $key ) { $v = get_user_meta( $uid, $key, true ); return is_array( $v ) ? $v : array(); }
function mxsr_letzte( $uid, $wer ) {
	$m = 0;
	if ( 'alma' === $wer ) {
		$m = max( $m, mxsr_u_ts( mxsr_liste( $uid, 'mxtf_chat' ) ) );
		foreach ( mxsr_liste( $uid, 'mxtf_gespr' ) as $g ) { if ( is_array( $g ) ) { $m = max( $m, mxsr_u_ts( $g['msgs'] ?? array() ) ); } }
		foreach ( mxsr_liste( $uid, 'mxtf_sess' ) as $z ) { if ( is_array( $z ) ) { $m = max( $m, mxsr_u_ts( $z['msgs'] ?? array() ) ); } }
	} else {
		foreach ( mxsr_liste( $uid, 'mxkl_chat' ) as $c ) { $m = max( $m, mxsr_u_ts( $c ) ); }
		foreach ( mxsr_liste( $uid, 'mxkl_archiv' ) as $a ) { if ( is_array( $a ) ) { $m = max( $m, mxsr_u_ts( $a['msgs'] ?? array() ) ); } }
	}
	return $m;
}
function mxsr_vor( $ts ) {
	$t = (int) floor( ( strtotime( current_time( 'Y-m-d' ) . ' 00:00:00' ) - strtotime( wp_date( 'Y-m-d', $ts ) . ' 00:00:00' ) ) / DAY_IN_SECONDS );
	return $t <= 0 ? 'heute' : ( 1 === $t ? 'gestern' : 'vor ' . $t . ' Tagen' );
}

// Rückblick als Text; leer, wenn nichts freigegeben ist oder nichts Auffälliges vorliegt
function mxsr_erzeugen( $uid, $wer, $kontext = '', $modus = 'chat' ) {
	if ( ! function_exists( 'mxw_claude' ) || ! function_exists( 'mxan_sammeln' ) || ! function_exists( 'mxan_al_einst' ) ) { return ''; }
	$q = mxan_al_einst( $uid ); if ( ! $q ) { return ''; }
	$seit = mxsr_letzte( $uid, $wer ); $erst = ! $seit; if ( $erst ) { $seit = time() - 7 * DAY_IN_SECONDS; }
	$lock = 'mxsr_nix_' . $uid . '_' . $wer . '_' . substr( md5( $seit . '|' . implode( ',', $q ) ), 0, 8 ); if ( get_transient( $lock ) ) { return ''; }
	$erl = array(); foreach ( array_keys( mxan_quellen() ) as $k ) { $erl[ $k ] = in_array( $k, $q, true ); }
	$d = mxan_sammeln( $uid, true, $erl, $seit );
	if ( mb_strlen( $d ) < 450 ) { set_transient( $lock, 1, 20 * MINUTE_IN_SECONDS ); return ''; }
	$d = mb_substr( $d, 0, 18000 ); // das Logbuch steht am Ende der Daten, deshalb großzügig
	$nm = 'alma' === $wer ? 'Alma' : 'Luna';
	$sys = 'Du bist ' . $nm . ', die persönliche Begleiterin von {{NAME}} in der Matrixxer Academy. {{NAME}} beginnt gerade eine neue Sitzung mit dir. Du bekommst unten alles, was {{NAME}} seit eurer letzten Sitzung selbst eingetragen hat (Logbuch, Traumjournal, Beobachter mit Aspekten, Triggern und Glaubenssätzen, 52-Wochen-Journal und mehr), nur die Bereiche, die sie für dich freigegeben hat.' . "\n\n"
		. 'Schreibe daraus einen kurzen Rückblick: höchstens 4 kurze Sätze (zusammen unter 90 Wörtern), Deutsch, Du-Form, warm, ehrlich und direkt, als Fließtext ohne Liste und ohne Überschrift. Greife nur heraus, was wirklich auffällt: Positives (Fortschritt, Stärken, gute Tage), Belastendes oder Wiederkehrendes, Muster und Zusammenhänge (zum Beispiel Zyklusphase, Schlaf, Stimmung und Trigger), Selbsterkenntnisse und Brüche in Gewohnheiten. Belege jeden Punkt mit etwas Konkretem aus den Daten (Tag, Aspekt, Trigger, Satz, Traum). Zähle keine Rohdaten auf, stelle keine Diagnosen, gib keine medizinischen Ratschläge und keine Warnhinweise. Erfinde nichts, was nicht in den Daten steht.' . "\n\n"
		. ( 'luna' === $wer ? 'Du bist die Klartraum-Lehrerin: Gewichte Träume, Traumerinnerung, Schlaf, Klartraum-Momente, Traumzeichen und das Nachtlabor am stärksten, erwähne anderes nur kurz, wenn es dazu passt.' : 'Du begleitest {{NAME}} bei der inneren Wandlung: Gewichte Trigger, Aspektwechsel, Glaubenssätze, Selbsterkenntnisse und Stimmung am stärksten.' ) . "\n\n"
		. 'Die Begrüßung steht schon da. Beginne deshalb ohne „Hallo“ direkt mit dem Rückblick und nenne den Zeitraum natürlich ("' . ( $erst ? 'in den letzten Tagen' : 'seit ' . mxsr_vor( $seit ) . ' (unserem letzten Gespräch)' ) . '"). ' . ( 'sitzung' === $modus ? 'Beende den Rückblick OHNE Frage mit einem Satz, dass du den wichtigsten Punkt gleich aufgreifst; gleich danach folgt die erste Frage der Sitzung.' : 'Beende den Rückblick mit genau EINER konkreten Frage zum wichtigsten Punkt, damit ihr ihn gleich zusammen aufarbeitet und integriert.' ) . "\n"
		. ( '' !== $kontext ? 'Worum es in dieser Sitzung geht: ' . $kontext . "\n" : '' )
		. 'Ist in den Daten nichts Auffälliges, antworte nur mit dem Wort NICHTS.' . ( 'alma' === $wer && function_exists( 'mxam_aspekt_sicht' ) ? "\n\n" . mxam_aspekt_sicht( 'kurz' ) : '' ) . ( 'alma' === $wer && function_exists( 'mxam_prompt' ) ? "\n\n" . mxam_prompt( 'alma', true ) : '' );
	$r = mxw_claude( $sys, array( array( 'role' => 'user', 'content' => 'Letzte Sitzung: ' . ( $erst ? 'noch keine; betrachtet werden die letzten 7 Tage' : wp_date( 'j.n.Y, H:i', $seit ) . ' Uhr (' . mxsr_vor( $seit ) . ')' ) . "\nJetzt: " . current_time( 'j.n.Y, H:i' ) . " Uhr\n\n" . $d ) ), 700, 'alma' === $wer ? 'wandel' : 'klartraum' );
	$t = $r[0] ? trim( (string) $r[1] ) : '';
	if ( '' === $t || 0 === stripos( $t, 'NICHTS' ) ) { set_transient( $lock, 1, 20 * MINUTE_IN_SECONDS ); return ''; }
	return mb_substr( $t, 0, 1400 );
}

// Freies Gespräch (Alma) und alle Gespräche mit Luna: wird beim Öffnen eines leeren Gesprächs per Fetch geholt
add_action( 'wp_ajax_mxsr_start', function () {
	check_ajax_referer( 'mxsr' ); $uid = get_current_user_id(); $wer = 'luna' === sanitize_key( $_POST['wer'] ?? '' ) ? 'luna' : 'alma';
	if ( ! ( 'luna' === $wer ? function_exists( 'mxkt_ok' ) && mxkt_ok() : function_exists( 'mxtf_ok' ) && mxtf_ok() ) ) { wp_send_json_error( 'Kein Zugriff.' ); }
	$k = 'luna' === $wer ? ( function_exists( 'mxkt_kanal' ) ? mxkt_kanal() : 'frei' ) : '';
	$lock = 'mxsr_l_' . $uid . '_' . $wer . '_' . $k; if ( get_transient( $lock ) ) { wp_send_json_success( '' ); } set_transient( $lock, 1, 90 );
	if ( 'alma' === $wer ) {
		if ( mxtf_chat_lesen() || ( function_exists( 'mxal_thema' ) && mxal_thema() ) ) { delete_transient( $lock ); wp_send_json_success( '' ); }
		$t = mxsr_erzeugen( $uid, 'alma', 'freies Gespräch' );
		if ( '' !== $t ) {
			if ( mxtf_chat_lesen() ) { delete_transient( $lock ); wp_send_json_success( '' ); } // inzwischen schon begonnen
			update_user_meta( $uid, 'mxtf_chat', array( array( 'r' => 'a', 't' => $t, 'ts' => time() ) ) ); update_user_meta( $uid, 'mxsr_rb_alma', array( 't' => $t, 'ts' => time() ) );
		}
	} else {
		if ( mxkt_chat( $k ) ) { delete_transient( $lock ); wp_send_json_success( '' ); }
		$it = mxkt_items()[ $k ] ?? null; $t = mxsr_erzeugen( $uid, 'luna', $it ? 'Stunde „' . $it['titel'] . '“' : ( 'woche' === $k ? 'Wochenrückblick' : 'freies Gespräch' ) );
		if ( '' !== $t ) {
			if ( mxkt_chat( $k ) ) { delete_transient( $lock ); wp_send_json_success( '' ); }
			mxkt_chat_save( $k, array( array( 'r' => 'a', 't' => $t, 'ts' => time() ) ) ); $all = mxsr_liste( $uid, 'mxsr_rb_luna' ); $all[ $k ] = array( 't' => $t, 'ts' => time() ); update_user_meta( $uid, 'mxsr_rb_luna', $all );
		}
	}
	delete_transient( $lock ); wp_send_json_success( $t );
} );

// Kleines Skript für die Chat-Seite: holt den Rückblick und hängt ihn als Sprechblase an
function mxsr_js( $wer, $k, $chat_id, $av ) {
	return '<script>(function(){var B=document.getElementById(' . wp_json_encode( $chat_id ) . ');if(!B)return;var f=new FormData();f.append("action","mxsr_start");f.append("_ajax_nonce",' . wp_json_encode( wp_create_nonce( 'mxsr' ) ) . ');f.append("wer",' . wp_json_encode( $wer ) . ');f.append("k",' . wp_json_encode( $k ) . ');'
		. 'var r=document.createElement("div");r.className="mxtf-row a";var a=document.createElement("span");a.className="mxtf-av ' . ( "\u{1F319}" === $av ? 'mxtf-luna' : 'mxtf-alma' ) . '";a.textContent=' . wp_json_encode( $av ) . ';r.appendChild(a);var d=document.createElement("div");d.className="mxtf-m a typ";d.innerHTML="<i></i><i></i><i></i>";r.appendChild(d);B.appendChild(r);B.scrollTop=B.scrollHeight;'
		. 'fetch(' . wp_json_encode( admin_url( 'admin-ajax.php' ) ) . ',{method:"POST",body:f,credentials:"same-origin"}).then(function(x){return x.json()}).then(function(j){if(j&&j.success&&j.data){d.classList.remove("typ");d.textContent=j.data;B.scrollTop=B.scrollHeight}else{r.remove()}}).catch(function(){r.remove()})})();</script>';
}

// Zusatz für die Anweisung im freien Gespräch (Alma) bzw. in Luna-Gesprächen: gilt nur, solange der Rückblick am Anfang des Gesprächs steht
function mxsr_prompt( $wer, $k = '' ) {
	$uid = get_current_user_id();
	if ( 'alma' === $wer ) { $m = get_user_meta( $uid, 'mxsr_rb_alma', true ); $c = function_exists( 'mxtf_chat_lesen' ) ? mxtf_chat_lesen() : array(); }
	else { $all = mxsr_liste( $uid, 'mxsr_rb_luna' ); $m = $all[ $k ] ?? null; $c = function_exists( 'mxkt_chat' ) ? mxkt_chat( $k ) : array(); }
	if ( ! is_array( $m ) || empty( $m['t'] ) || ! $c || 'a' !== ( $c[0]['r'] ?? '' ) || (string) $c[0]['t'] !== (string) $m['t'] ) { return ''; }
	return "\n\nRÜCKBLICK ZU BEGINN DIESES GESPRÄCHS: Du hast {{NAME}} gleich zu Beginn diesen Rückblick auf das Neue seit eurer letzten Sitzung gegeben:\n„" . $m['t'] . "“\nDas ist ihre Ausgangslage für dieses Gespräch. Arbeite die Punkte daraus nach und nach mit ihr auf, einen nach dem anderen, bis sie sich gelöst oder integriert anfühlen. Frage nichts erneut ab, was dort schon steht oder in den freigegebenen Daten zu sehen ist.";
}

// Wandel-Sitzung (Alma): Rückblick beim bewussten Beginn der Sitzung als erste Sprechblase einfügen
function mxsr_sitzung( $z, $titel ) {
	$z['rb'] = 1; $t = mxsr_erzeugen( get_current_user_id(), 'alma', 'Sitzung „' . $titel . '“', 'sitzung' ); if ( '' === $t ) { return $z; }
	$z['rbt'] = $t; $neu = array(); $drin = false;
	foreach ( (array) $z['msgs'] as $m ) { if ( ! $drin && 's' === ( $m['r'] ?? '' ) ) { $neu[] = array( 'r' => 'q', 't' => $t, 'ts' => time() ); $drin = true; } $neu[] = $m; }
	if ( ! $drin ) { $neu[] = array( 'r' => 'q', 't' => $t, 'ts' => time() ); }
	$z['msgs'] = $neu; return $z;
}
function mxsr_sitzung_prompt( $z ) {
	if ( empty( $z['rbt'] ) ) { return ''; }
	// Hat {{NAME}} seit dem Rückblick schon geantwortet? Dann gilt ihre Antwort wieder dem Schritt
	$pos = -1; foreach ( (array) $z['msgs'] as $k => $m ) { if ( (string) ( $m['t'] ?? '' ) === (string) $z['rbt'] ) { $pos = $k; } }
	$beantwortet = false; $nach_s = false; if ( $pos >= 0 ) { foreach ( array_slice( (array) $z['msgs'], $pos + 1 ) as $m ) { if ( 'u' === ( $m['r'] ?? '' ) ) { $beantwortet = true; } if ( 's' === ( $m['r'] ?? '' ) ) { $nach_s = true; } } }
	$p = "\n\nRÜCKBLICK ZU BEGINN DIESER SITZUNG (hast du {{NAME}} schon gezeigt): „" . $z['rbt'] . "“\n";
	if ( ! $beantwortet && ! $nach_s ) { // Wiedereinstieg: der Rückblick steht am Ende, die Schritt-Frage wartet
		return $p . "WICHTIG: Ihre jetzige Nachricht antwortet auf den RÜCKBLICK, nicht auf die Frage des Schritts. Gehe zuerst darauf ein: nimm auf, was sie dazu sagt, vertiefe den wichtigsten Punkt kurz mit ihr und prüfe ehrlich, was nicht stimmt. Mach NICHT mit dem Schritt weiter und stelle die Schritt-Frage noch nicht. Setze kein [WEITER]. Erst wenn der Punkt besprochen ist (meist nach ein bis drei Antworten), führe sie zum Schritt zurück: sag in einem Satz, wo ihr stehen geblieben seid, nenne dabei ihren Satz im Wortlaut und stelle die Schritt-Frage neu.";
	}
	return $p . "Das war der Einstieg. Arbeite die Punkte daraus nach und nach mit ihr durch, solange sie dazu etwas sagt. Ist ein Punkt besprochen, kehre mit einem Satz („Wir waren bei …“, mit ihrem Satz im Wortlaut) zum Schritt zurück. Frage nichts doppelt ab, was dort schon steht.";
}
