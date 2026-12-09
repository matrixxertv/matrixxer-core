<?php
/* Matrixxer Core – Modul: Alma im Alltag (seit 1.751.0)
   1. Fenster-Schleife: Nach einem Trigger öffnet sich ein Fenster von etwa fünf Stunden. Alma erinnert an einen kleinen, bewussten Wechsel
      (eine kleine Handlung aus dem Gegenpol). Danach hält man fest, wie lange die Erholung gedauert hat.
   2. Bemerken-Kurve: Man markiert, ob der Wechsel bewusst gewählt, beim Wechsel oder erst danach bemerkt wurde.
      Die Kurve zeigt über die Wochen, ob das Bemerken früher kommt.
   Alles läuft als Karte auf der Wandel-Startseite, ohne neue Seite. Speicher: Nutzer-Meta 'mxfa_fenster' (offenes Fenster) und 'mxfa_log' (Einträge).
   Alle Texte sind neutral formuliert. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function mxfa_dauer() { return 5 * HOUR_IN_SECONDS; }

// Arten des Bemerkens: Wert 2 = bewusst gewählt, 1 = beim Wechsel, 0 = erst danach
function mxfa_arten() {
	return array(
		'bewusst' => array( 2, 'Bewusst gewählt', 'Ich habe den Wechsel selbst gewählt, bevor er mich mitgenommen hat.' ),
		'beim'    => array( 1, 'Beim Wechsel bemerkt', 'Ich habe mitten im Wechsel gemerkt: Das passiert gerade.' ),
		'danach'  => array( 0, 'Erst danach bemerkt', 'Ich habe es erst später gemerkt. Auch das zählt.' ),
	);
}

// Erholungszeit in Minuten (Mittelwert je Stufe, nur zum Vergleichen)
function mxfa_erholung() {
	return array(
		''     => array( null, 'Keine Angabe' ),
		'5'    => array( 5, 'Unter 5 Minuten' ),
		'30'   => array( 30, '5 bis 30 Minuten' ),
		'120'  => array( 120, '30 Minuten bis 2 Stunden' ),
		'360'  => array( 360, 'Mehrere Stunden' ),
		'1440' => array( 1440, 'Bis zum nächsten Tag oder länger' ),
	);
}

// Kleine Handlungen aus dem Gegenpol. Sie sind bewusst winzig und gehen in unter zwei Minuten.
function mxfa_aktionen() {
	return array(
		'Lege eine Hand auf den Bauch und atme dreimal lang aus.',
		'Stelle beide Füße fest auf den Boden und spüre, wo sie Kontakt haben.',
		'Trinke ein Glas Wasser, ganz langsam, und schmecke den ersten Schluck.',
		'Gehe kurz ans Fenster oder vor die Tür und sieh dir drei Dinge in der Ferne an.',
		'Sage dir in der dritten Person mit deinem Vornamen: „[Name] ist gerade aufgewühlt, und [Name] ist hier.“',
		'Drücke beide Handflächen fest gegeneinander, zähle bis zehn und lass los.',
		'Strecke dich einmal, so weit es geht, und lass die Schultern fallen.',
		'Schreibe einen Satz auf, was gerade da ist, ohne es zu bewerten.',
		'Wasche dir Hände und Gesicht mit kühlem Wasser.',
		'Suche in deinem Raum fünf Dinge einer Farbe und benenne sie leise.',
		'Gehe zwei Minuten langsam durch den Raum und spüre jeden Schritt.',
		'Nimm deinen Anker (Wort, Bild oder Berührung) und bleib eine Minute dabei.',
	);
}

function mxfa_fenster_get( $uid = 0 ) {
	$uid = $uid ?: get_current_user_id(); $f = get_user_meta( $uid, 'mxfa_fenster', true );
	if ( ! is_array( $f ) || empty( $f['bis'] ) ) { return array(); }
	return $f;
}
function mxfa_log_get( $uid = 0 ) {
	$uid = $uid ?: get_current_user_id(); $l = get_user_meta( $uid, 'mxfa_log', true );
	return is_array( $l ) ? $l : array();
}
function mxfa_log_add( $uid, $art, $trigger, $erh, $off ) {
	$arten = mxfa_arten(); if ( ! isset( $arten[ $art ] ) ) { return false; }
	$er = mxfa_erholung(); $erh = isset( $er[ $erh ] ) ? $erh : '';
	$l = mxfa_log_get( $uid );
	$l[] = array( 't' => time(), 'o' => (int) $off, 'a' => $art, 'x' => mb_substr( trim( $trigger ), 0, 160 ), 'e' => $erh );
	update_user_meta( $uid, 'mxfa_log', array_slice( $l, -400 ) );
	return true;
}

// Wochenwerte der Kurve: je Woche der Durchschnitt (0 bis 2) und die Anzahl, nach Gerätezeit (o = Minuten Versatz zu UTC)
function mxfa_wochen( $log, $n = 8, $jetzt = 0 ) {
	$jetzt = $jetzt ?: time(); $w = array();
	foreach ( $log as $e ) {
		$arten = mxfa_arten(); if ( ! isset( $arten[ $e['a'] ] ) ) { continue; }
		$lokal = (int) $e['t'] + 60 * (int) ( $e['o'] ?? 0 ); $wk = (int) floor( ( $lokal / 86400 + 3 ) / 7 ); // Montag als Wochenanfang
		$w[ $wk ][] = $arten[ $e['a'] ][0];
	}
	if ( ! $w ) { return array(); }
	ksort( $w ); $w = array_slice( $w, -$n, null, true ); $o = array();
	foreach ( $w as $k => $v ) { $o[] = array( 'woche' => $k, 'mittel' => array_sum( $v ) / count( $v ), 'n' => count( $v ) ); }
	return $o;
}

// Ein Satz zur Entwicklung, ruhig und ohne Druck
function mxfa_trend_text( $log ) {
	$n = count( $log ); if ( $n < 3 ) { return 'Nach den ersten Einträgen zeigt sich hier, ob das Bemerken früher kommt.'; }
	$arten = mxfa_arten(); $w = array_map( function ( $e ) use ( $arten ) { return $arten[ $e['a'] ][0] ?? 0; }, $log );
	$h = (int) floor( $n / 2 ); $a = array_sum( array_slice( $w, 0, $h ) ) / max( 1, $h ); $b = array_sum( array_slice( $w, $h ) ) / max( 1, $n - $h );
	if ( $b - $a >= 0.3 ) { return 'Du bemerkst den Wechsel inzwischen früher als am Anfang.'; }
	if ( $a - $b >= 0.3 ) { return 'Gerade kommt das Bemerken später. Das gehört zum Weg und sagt nichts über dich.'; }
	return 'Das Bemerken hält sich gerade auf einem Niveau. Jeder Eintrag zählt.';
}

// Erholungszeiten: Verlauf der letzten Einträge mit Angabe
function mxfa_erh_text( $log ) {
	$er = mxfa_erholung(); $m = array();
	foreach ( $log as $e ) { if ( '' !== ( $e['e'] ?? '' ) && isset( $er[ $e['e'] ] ) ) { $m[] = $er[ $e['e'] ][0]; } }
	if ( count( $m ) < 2 ) { return ''; }
	$l = array_slice( $m, -6 ); $h = (int) floor( count( $l ) / 2 );
	$a = array_sum( array_slice( $l, 0, $h ) ) / max( 1, $h ); $b = array_sum( array_slice( $l, $h ) ) / max( 1, count( $l ) - $h );
	if ( $b < $a * 0.8 ) { return 'Die Erholung dauert zuletzt kürzer.'; }
	if ( $b > $a * 1.25 ) { return 'Die Erholung dauert zuletzt länger. Gönne dir mehr Pausen.'; }
	return 'Die Erholungszeit bleibt ähnlich.';
}

function mxfa_kurve_svg( $wochen ) {
	if ( count( $wochen ) < 2 ) { return ''; }
	$bw = 300; $bh = 70; $n = count( $wochen ); $pts = array(); $pt = '';
	foreach ( $wochen as $i => $w ) {
		$x = 14 + ( $bw - 28 ) * ( $i / max( 1, $n - 1 ) ); $y = 8 + ( $bh - 16 ) * ( 1 - $w['mittel'] / 2 );
		$pts[] = round( $x, 1 ) . ',' . round( $y, 1 ); $pt .= '<circle cx="' . round( $x, 1 ) . '" cy="' . round( $y, 1 ) . '" r="3.5" fill="#d9b95f"/>';
	}
	return '<svg class="mxfa-svg" viewBox="0 0 ' . $bw . ' ' . $bh . '" role="img" aria-label="Kurve des Bemerkens über die Wochen"><line x1="14" y1="8" x2="' . ( $bw - 14 ) . '" y2="8" stroke="currentColor" stroke-opacity=".2"/><line x1="14" y1="' . ( $bh - 8 ) . '" x2="' . ( $bw - 14 ) . '" y2="' . ( $bh - 8 ) . '" stroke="currentColor" stroke-opacity=".2"/><polyline points="' . implode( ' ', $pts ) . '" fill="none" stroke="#d9b95f" stroke-width="2"/>' . $pt . '</svg>'
		. '<div class="mxfa-ax"><span>früher</span><span>später</span></div>';
}

// Die Alma-Hinweise im Gespräch
function mxfa_kontext() {
	$uid = get_current_user_id(); if ( ! $uid ) { return ''; }
	$log = mxfa_log_get( $uid ); if ( ! $log ) { return ''; }
	$arten = mxfa_arten(); $z = array_slice( $log, -8 ); $s = array();
	foreach ( $z as $e ) { $s[] = $arten[ $e['a'] ][1] . ( '' !== ( $e['x'] ?? '' ) ? ' (' . $e['x'] . ')' : '' ); }
	return "\n\nALLTAG VON {{NAME}} (letzte Wechsel, bewusst oder später bemerkt; nutze es nur, wenn es passt, ohne Druck): " . implode( '; ', $s ) . '. ' . mxfa_trend_text( $log );
}

// Die Karte (innen), wird auch von den Aktionen neu geliefert
function mxfa_karte_inner() {
	$f = mxfa_fenster_get(); $log = mxfa_log_get(); $arten = mxfa_arten(); $er = mxfa_erholung(); $jetzt = time();
	$h = '';
	$offen = $f && (int) $f['bis'] > $jetzt;
	if ( $offen ) {
		$h .= '<div class="mxfa-f"><b>Dein Fenster ist offen</b><span class="mxfa-z" data-bis="' . (int) $f['bis'] . '">noch ' . esc_html( human_time_diff( $jetzt, (int) $f['bis'] ) ) . '</span></div>'
			. '<p class="mxfa-a">' . esc_html( (string) ( $f['aktion'] ?? '' ) ) . '</p>'
			. ( ! empty( $f['trigger'] ) ? '<p class="mxfa-t">Anlass: ' . esc_html( $f['trigger'] ) . '</p>' : '' )
			. '<button type="button" class="mxfa-b" data-mxfa="zu">Fenster schließen</button>';
	} else {
		$h .= '<p class="mxfa-t">Nach einem Trigger öffnet sich ein Fenster von fünf Stunden. ' . esc_html( function_exists( 'mxtf_name' ) ? mxtf_name() : 'Alma' ) . ' schlägt dir eine kleine Handlung vor, mit der du bewusst wechselst.</p>'
			. '<input type="text" class="mxfa-in" maxlength="160" placeholder="Was hat dich getroffen? (kurz, freiwillig)">'
			. '<button type="button" class="mxfa-b mxfa-g" data-mxfa="auf">Fenster öffnen</button>';
	}
	$h .= '<hr class="mxfa-hr"><b class="mxfa-k">Wechsel festhalten</b>'
		. '<select class="mxfa-art" aria-label="Wie hast du den Wechsel bemerkt?">';
	foreach ( $arten as $k => $a ) { $h .= '<option value="' . esc_attr( $k ) . '">' . esc_html( $a[1] . ': ' . $a[2] ) . '</option>'; }
	$h .= '</select><select class="mxfa-erh" aria-label="Wie lange hat die Erholung gedauert?">';
	foreach ( $er as $k => $a ) { $h .= '<option value="' . esc_attr( (string) $k ) . '">' . esc_html( ( '' === $k ? 'Erholungszeit: ' : 'Erholung: ' ) . $a[1] ) . '</option>'; }
	$h .= '</select><button type="button" class="mxfa-b" data-mxfa="log">Festhalten</button>';
	if ( $log ) {
		$w = mxfa_wochen( $log );
		$h .= '<hr class="mxfa-hr"><b class="mxfa-k">Deine Bemerken-Kurve</b>' . mxfa_kurve_svg( $w ) . '<p class="mxfa-t">' . esc_html( mxfa_trend_text( $log ) ) . ' ' . esc_html( mxfa_erh_text( $log ) ) . '</p>'
			. '<p class="mxfa-t">' . (int) count( $log ) . ' Einträge, davon ' . (int) count( array_filter( $log, function ( $e ) { return 'danach' !== $e['a']; } ) ) . ' schon beim oder vor dem Wechsel.</p>';
	}
	return $h;
}

function mxfa_css() {
	static $da = false; if ( $da ) { return ''; } $da = true;
	return '<style>.mxfa{margin:0}.mxfa .mxfa-f{display:flex;justify-content:space-between;gap:8px;align-items:baseline}.mxfa .mxfa-z{font-weight:700;color:#d9b95f}.mxfa .mxfa-a{margin:6px 0;font-weight:600}.mxfa .mxfa-t{margin:6px 0;font-size:.92rem;opacity:.9}.mxfa .mxfa-k{display:block;margin:2px 0 6px}.mxfa .mxfa-hr{border:0;border-top:1px solid currentColor;opacity:.18;margin:12px 0}.mxfa input,.mxfa select{width:100%;box-sizing:border-box;margin:0 0 8px;padding:9px 10px;border-radius:12px;border:1px solid rgba(217,185,95,.6);background:rgba(10,8,24,.55);color:inherit;font:inherit}.mxfa .mxfa-b{display:block;width:100%;padding:10px 12px;border-radius:999px;border:1px solid #d9b95f;background:transparent;color:inherit;font:inherit;font-weight:700;cursor:pointer}.mxfa .mxfa-g{background:linear-gradient(135deg,#f6e2a0,#d9b95f);color:#241800}.mxfa .mxfa-svg{width:100%;height:auto;display:block}.mxfa .mxfa-ax{display:flex;justify-content:space-between;font-size:.75rem;opacity:.7}</style>';
}

function mxfa_js() {
	static $da = false; if ( $da ) { return ''; } $da = true;
	$d = array( 'u' => admin_url( 'admin-ajax.php' ), 'n' => wp_create_nonce( 'mxtf_chat' ) );
	return '<script>(function(){if(window.mxfaInit)return;window.mxfaInit=1;var D=' . wp_json_encode( $d ) . ';'
		. 'function tick(){document.querySelectorAll(".mxfa-z[data-bis]").forEach(function(e){var s=parseInt(e.getAttribute("data-bis"),10)-Math.floor(Date.now()/1000);if(s<=0){e.textContent="abgelaufen";return}var h=Math.floor(s/3600),m=Math.floor(s%3600/60);e.textContent="noch "+(h?h+" Std ":"")+m+" Min"})}setInterval(tick,30000);tick();'
		. 'document.addEventListener("click",function(ev){var b=ev.target.closest&&ev.target.closest("[data-mxfa]");if(!b)return;var box=b.closest(".mxfa");if(!box)return;var f=new FormData();f.append("action","mxfa_aktion");f.append("_ajax_nonce",D.n);f.append("op",b.getAttribute("data-mxfa"));f.append("off",String(-new Date().getTimezoneOffset()));var i=box.querySelector(".mxfa-in");if(i)f.append("trigger",i.value);var a=box.querySelector(".mxfa-art");if(a)f.append("art",a.value);var e=box.querySelector(".mxfa-erh");if(e)f.append("erh",e.value);b.disabled=true;fetch(D.u,{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){if(j&&j.success){box.querySelector(".mxfa-in-h").innerHTML=j.data.html;tick()}else{b.disabled=false;alert("Das hat leider nicht geklappt. Bitte noch einmal.")}}).catch(function(){b.disabled=false;alert("Keine Verbindung. Bitte noch einmal.")})});'
		. '})();</script>';
}

// Die Karte für die Wandel-Startseite
function mxfa_karte_html() {
	if ( ! function_exists( 'mxtf_ok' ) || ! mxtf_ok() ) { return ''; }
	return mxfa_css() . '<section class="mxg-k mxfa"><h3>Alma im Alltag</h3><div class="mxfa-in-h">' . mxfa_karte_inner() . '</div></section>' . mxfa_js();
}

add_action( 'wp_ajax_mxfa_aktion', function () {
	check_ajax_referer( 'mxtf_chat' );
	if ( ! function_exists( 'mxtf_ok' ) || ! mxtf_ok() ) { wp_send_json_error( 'Kein Zugriff.' ); }
	$uid = get_current_user_id(); $op = sanitize_key( wp_unslash( $_POST['op'] ?? '' ) ); $off = max( -840, min( 840, (int) ( $_POST['off'] ?? 0 ) ) );
	$trigger = sanitize_text_field( wp_unslash( $_POST['trigger'] ?? '' ) );
	if ( 'auf' === $op ) {
		$ak = mxfa_aktionen(); $a = $ak[ abs( crc32( $uid . '|' . time() ) ) % count( $ak ) ];
		$u = wp_get_current_user(); $vn = trim( (string) $u->first_name ); $a = str_replace( '[Name]', '' !== $vn ? $vn : 'dein Name', $a );
		update_user_meta( $uid, 'mxfa_fenster', array( 'start' => time(), 'bis' => time() + mxfa_dauer(), 'trigger' => mb_substr( $trigger, 0, 160 ), 'aktion' => $a ) );
		if ( '' !== $trigger && function_exists( 'mxwt_add' ) ) { mxwt_add( 'trigger', $trigger, '', 'alltag' ); }
	} elseif ( 'zu' === $op ) {
		delete_user_meta( $uid, 'mxfa_fenster' );
	} elseif ( 'log' === $op ) {
		$f = mxfa_fenster_get( $uid ); $tg = $trigger ?: (string) ( $f['trigger'] ?? '' );
		if ( ! mxfa_log_add( $uid, sanitize_key( wp_unslash( $_POST['art'] ?? '' ) ), $tg, sanitize_key( wp_unslash( $_POST['erh'] ?? '' ) ), $off ) ) { wp_send_json_error( 'Ungültige Auswahl.' ); }
	} else { wp_send_json_error( 'Unbekannte Aktion.' ); }
	wp_send_json_success( array( 'html' => mxfa_karte_inner() ) );
} );
