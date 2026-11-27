<?php
/* Matrixxer Core – Modul: Einstieg für Neue, „Schnell einrichten“ (Präfix mxon_).
   Karten-Strecke beim ersten Start und in Konto & Einstellungen: erst eine kurze Einführung ins BaseCamp (jede Seite eine Karte, immer „Weiter“),
   dann Fragen, geordnet nach den Bereichen des BaseCamps: Logbuch, Selbsterkenntnis, Matrix & Realität, Nachtlabor, Relax, Mails & Privatsphäre.
   Jeder Bereich beginnt mit einer eigenen Karte in seiner Farbe („Teil 2 von 6“). Am Ende richtet sich das BaseCamp sichtbar ein, dann werden die Antworten gespeichert.
   Wer den Durchlauf wiederholt, sieht seine aktuellen Einstellungen schon ausgewählt.
   Aufruf: mxa_willkommen_html() (neue Mitglieder) und ?willkommen=1 (wiederholen). */
if ( ! defined( 'ABSPATH' ) ) { exit; }

// Die Bereiche in der Reihenfolge des Durchlaufs: Schlüssel => array( Symbol, Name, Farbe, ein Satz, worum es geht )
function mxon_bereiche() {
	return array(
		'logbuch'    => array( '📓', 'Logbuch', '#7fc8a0', 'Hier hältst du fest, wie es dir geht: Körper, Geist und Seele. Mit der Zeit siehst du, was dir guttut.' ),
		'selbst'     => array( '🪞', 'Selbsterkenntnis', '#d9a0a8', 'Hier lernst du dich selbst kennen: Wer in dir ist gerade am Steuer, und was löst dich aus?' ),
		'matrix'     => array( '🌐', 'Matrix & Realität', '#9db4d6', 'Hier schulst du deinen Blick für das, was im Alltag nicht ins Bild passt.' ),
		'nachtlabor' => array( '🌙', 'Nachtlabor', '#a3a8e6', 'Hier geht es um deine Nächte: Träume erinnern, Klarträume und mehr.' ),
		'relax'      => array( '🌬', 'Relax', '#e0bd7a', 'Hier kommst du zur Ruhe: Atmen, Meditation und Hypnose.' ),
		'gemeinsam'  => array( '🤝', '52 Wochen & Talk', '#8fc7c4', 'Hier geht es um dein Jahresprogramm und den Austausch mit anderen.' ),
		'mails'      => array( '✉️', 'Mails & Privatsphäre', '#a9b8c4', 'Zum Schluss: was wir dir schicken dürfen und wie du dich zeigst.' ),
	);
}

// Die Fragen. Jede: id, g (Bereich), i (Symbol), t (Frage), x (kurze Erklärung), k (Kurzname für die Zusammenfassung),
// re (Muster für Punkte in „Mein Tag“), sid (feste Punkte in „Mein Tag“), bs (Logbuch-Baustein), typ (ja oder wahl), wenn (nur zeigen, wenn diese Frage mit Ja beantwortet wurde)
function mxon_fragen( $uid ) {
	$it = function_exists( 'mxht_items_roh' ) ? (array) mxht_items_roh( $uid ) : array();
	$hat = function ( $re ) use ( $it ) { foreach ( $it as $x ) { if ( ! empty( $x['sid'] ) && preg_match( $re, ( $x['sl'] ?? '' ) . ' ' . ( $x['t'] ?? '' ) ) ) { return true; } } return false; };
	$f = array(); $bs = function_exists( 'mxtb_bausteine' ) ? (array) mxtb_bausteine() : array();
	$add = function ( $a ) use ( &$f ) { $f[] = $a + array( 'typ' => 'ja', 're' => '', 'sid' => array(), 'bs' => '', 'wenn' => '' ); };
	// 1) Logbuch
	if ( function_exists( 'mxtb_ok' ) && mxtb_ok() ) {
		$add( array( 'id' => 'tagebuch', 'g' => 'logbuch', 'i' => '📓', 't' => 'Schreibst du gern Tagebuch?', 'x' => 'Ein ruhiger Ort für deine Gedanken, nur für dich.', 'k' => 'Tagebuch', 're' => '/tagebuch geschrieben/iu', 'sid' => array( 'lb_tagebuch' ) ) );
		if ( $hat( '/lichtblick|dankbar/iu' ) || isset( $bs['dank'] ) ) { $add( array( 'id' => 'dank', 'g' => 'logbuch', 'i' => '🌟', 't' => 'Magst du Lichtblicke sammeln?', 'x' => 'Jeden Tag ein paar schöne Momente und Dankbarkeit festhalten.', 'k' => 'Lichtblicke', 're' => '/lichtblick|dankbar/iu', 'bs' => 'dank' ) ); }
		if ( isset( $bs['ernaehrung'] ) ) { $add( array( 'id' => 'ern', 'g' => 'logbuch', 'i' => '🥗', 't' => 'Möchtest du deine Ernährung festhalten?', 'x' => 'Was du isst und wie es dir damit geht.', 'k' => 'Ernährung', 'sid' => array( 'lb_ernaehrung' ), 'bs' => 'ernaehrung' ) ); }
		if ( isset( $bs['sport'] ) ) { $add( array( 'id' => 'sport', 'g' => 'logbuch', 'i' => '🏃', 't' => 'Machst du Sport und magst ihn eintragen?', 'x' => 'Art und Dauer, damit du siehst, was Bewegung mit dir macht.', 'k' => 'Sport', 're' => '/\bsport\b/iu', 'sid' => array( 'lb_sport' ), 'bs' => 'sport' ) ); }
		if ( $hat( '/selbstpflege/iu' ) ) { $add( array( 'id' => 'pflege', 'g' => 'logbuch', 'i' => '🛁', 't' => 'Möchtest du dir jeden Tag etwas Gutes tun?', 'x' => 'Selbstpflege steht dann als kleiner Punkt zum Abhaken in deiner Liste.', 'k' => 'Selbstpflege', 're' => '/selbstpflege/iu' ) ); }
		if ( isset( $bs['beziehung'] ) ) { $add( array( 'id' => 'beziehung', 'g' => 'logbuch', 'i' => '💞', 't' => 'Möchtest du festhalten, wie Beziehung und Nähe auf dich wirken?', 'x' => 'Passt auch ohne Partner: Es geht um Verbundenheit und was sie mit dir macht.', 'k' => 'Beziehung', 'bs' => 'beziehung' ) ); }
		if ( isset( $bs['zyklus'] ) ) { $add( array( 'id' => 'zyklus', 'g' => 'logbuch', 'i' => '🌸', 't' => 'Möchtest du deinen Zyklus begleiten?', 'x' => 'Zyklustag und Phase werden für dich mitgerechnet.', 'k' => 'Zyklus', 'sid' => array( 'lb_zyklus' ), 'bs' => 'zyklus' ) ); }
	}
	// 2) Selbsterkenntnis und 3) Matrix & Realität
	if ( ! function_exists( 'mxbn_ok' ) || mxbn_ok() ) {
		$add( array( 'id' => 'selbst', 'g' => 'selbst', 'i' => '🪞', 't' => 'Möchtest du dich selbst beobachten?', 'x' => 'Einmal am Tag kurz hinschauen: Wer in mir ist gerade am Steuer, und was hat mich ausgelöst?', 'k' => 'Mich selbst beobachten', 'sid' => array( 'as_start', 'as_wechsel', 'as_trigger' ) ) );
		$add( array( 'id' => 'matrix', 'g' => 'matrix', 'i' => '🌐', 't' => 'Möchtest du auf Seltsames im Alltag achten?', 'x' => 'Momente, in denen etwas nicht ins Bild passt. Du hältst sie kurz fest und lernst, sie zu unterscheiden.', 'k' => 'Reality Switch', 'sid' => array( 'rl_wechsel' ) ) );
		if ( $hat( '/bewusst geworden/iu' ) ) { $add( array( 'id' => 'bewusst', 'g' => 'matrix', 'i' => '✨', 't' => 'Möchtest du bewusste Momente zählen?', 'x' => 'Ein Tipp, jedes Mal wenn dir auffällt: Ich bin gerade wach und da.', 'k' => 'Bewusste Momente', 're' => '/bewusst geworden/iu' ) ); }
	}
	// 4) Nachtlabor
	if ( function_exists( 'mxnn_ok' ) && mxnn_ok() ) {
		if ( $hat( '/traumzeichen|traum eingetragen/iu' ) ) { $add( array( 'id' => 'traum', 'g' => 'nachtlabor', 'i' => '🌙', 't' => 'Willst du deine Träume festhalten?', 'x' => 'Morgens kurz aufschreiben, was du geträumt hast.', 'k' => 'Träume festhalten', 're' => '/traum eingetragen|still aufgewacht/iu', 'sid' => array( 'nl_zeichen' ) ) ); }
		if ( $hat( '/intention/iu' ) ) { $add( array( 'id' => 'intention', 'g' => 'nachtlabor', 'i' => '🎯', 't' => 'Eine Intention für die Nacht setzen?', 'x' => 'Abends dem Traum eine Richtung geben.', 'k' => 'Intention für die Nacht', 're' => '/intention/iu' ) ); }
		if ( $hat( '/reality check|realitätscheck/iu' ) ) { $add( array( 'id' => 'reality', 'g' => 'nachtlabor', 'i' => '👁', 't' => 'Reality Checks im Alltag?', 'x' => 'Mehrmals am Tag fragen: Träume ich gerade? Das trainiert Klarträume.', 'k' => 'Reality Checks', 're' => '/reality check|realitätscheck/iu' ) ); }
		$add( array( 'id' => 'wecker', 'g' => 'nachtlabor', 'i' => '⏰', 't' => 'Möchtest du einen Wecker-Plan fürs Traumfenster?', 'x' => 'Er weckt dich zur besten Zeit, um dich an Träume zu erinnern.', 'k' => 'Wecker-Plan', 're' => '/wecker/iu' ) );
		$add( array( 'id' => 'bett', 'g' => 'nachtlabor', 'i' => '🛏', 't' => 'Wann gehst du meist ins Bett?', 'x' => 'Danach richtet sich dein Wecker-Plan. Du kannst es später ändern.', 'k' => 'Bettzeit', 'typ' => 'wahl', 'wenn' => 'wecker',
			'opt' => array( '21:30' => '21:30 Uhr', '22:00' => '22:00 Uhr', '22:30' => '22:30 Uhr', '23:00' => '23:00 Uhr', '23:30' => '23:30 Uhr', '00:00' => '00:00 Uhr', '01:00' => '01:00 Uhr' ) ) );
	}
	// 5) Relax
	if ( $hat( '/meditier/iu' ) ) { $add( array( 'id' => 'med', 'g' => 'relax', 'i' => '🧘', 't' => 'Hast du Lust auf Meditieren?', 'x' => 'Wenn ja, steht es jeden Tag in deiner Liste „Mein Tag“.', 'k' => 'Meditieren', 're' => '/meditier/iu' ) ); }
	if ( $hat( '/atm(en|ung)|geatmet/iu' ) ) { $add( array( 'id' => 'atem', 'g' => 'relax', 'i' => '🌬', 't' => 'Möchtest du bewusst atmen?', 'x' => 'Kurze Atemübungen, die dich zur Ruhe bringen.', 'k' => 'Atmen', 're' => '/atm(en|ung)|geatmet/iu' ) ); }
	if ( $hat( '/hypnose/iu' ) ) { $add( array( 'id' => 'hypnose', 'g' => 'relax', 'i' => '🌀', 't' => 'Magst du Hypnose zum Entspannen?', 'x' => 'Tiefenentspannung zum Hören, abends oder zwischendurch.', 'k' => 'Hypnose', 're' => '/hypnose/iu' ) ); }
	// 6) 52 Wochen und Talk
	if ( function_exists( 'mxco_weeks' ) && mxco_weeks() ) { $add( array( 'id' => 'woche', 'g' => 'gemeinsam', 'i' => '📅', 't' => 'Möchtest du mit dem 52-Wochen-Programm starten?', 'x' => 'Jede Woche ein Impuls, eine kleine Aufgabe und eine Frage. Du gehst in deinem Tempo.', 'k' => '52-Wochen-Programm', 're' => '/wochen-journal/iu', 'sid' => array( 'wb_woche' ) ) ); }
	if ( $hat( '/beitrag geschrieben/iu' ) ) { $add( array( 'id' => 'talk', 'g' => 'gemeinsam', 'i' => '💬', 't' => 'Möchtest du dich mit anderen austauschen?', 'x' => 'Beiträge lesen und selbst schreiben in Talk & Austausch.', 'k' => 'Talk & Austausch', 're' => '/beitrag geschrieben/iu' ) ); }
	// 7) Mails & Privatsphäre
	$add( array( 'id' => 'mails', 'g' => 'mails', 'i' => '✉️', 't' => 'Dürfen wir dir kleine Hinweise mailen?', 'x' => 'Wenn jemand auf deinen Beitrag antwortet, FLUX deine Frage beantwortet hat oder ein Geschenk auf dich wartet. Wichtige Mails zu Bestellungen kommen immer.', 'k' => 'Hinweise per Mail' ) );
	if ( mxon_erinn_arten() ) { $add( array( 'id' => 'erinn', 'g' => 'mails', 'i' => '🔔', 't' => 'Magst du freundliche Erinnerungen per Mail?', 'x' => 'Einmal pro Woche deine Woche, morgens ein Anstoß fürs Traumtagebuch und eine Mail, wenn du länger nicht da warst.', 'k' => 'Erinnerungen per Mail' ) ); }
	$add( array( 'id' => 'anon', 'g' => 'mails', 'i' => '🎭', 't' => 'Wie sollen wir dich zeigen, wenn du etwas teilst?', 'x' => 'Nur die Voreinstellung. Bei jedem Beitrag kannst du es ändern. Alles andere bleibt privat.', 'k' => 'Anzeige beim Teilen', 'typ' => 'wahl',
		'opt' => array( '0' => '👤 Mit meinem Vornamen', '1' => '🎭 Anonym' ) ) );
	return $f;
}
// Erinnerungs-Mails, die es auf dieser Seite gibt: Schlüssel der Einstellung => array( Funktion, die es geben muss, Wert für „aus“ (null = Eintrag löschen) )
function mxon_erinn_arten() {
	$o = array();
	foreach ( array( 'mxcx_mail' => array( 'mxcx_mail_form', null ), 'mxtr_mail' => array( 'mxtr_erinnern', '0' ), 'mxpm_mail' => array( 'mxpm_zeile', null ) ) as $k => $x ) { if ( function_exists( $x[0] ) ) { $o[ $k ] = $x[1]; } }
	return $o;
}

// Trifft ein Punkt aus „Mein Tag“ auf eine Frage zu? (fester Punkt oder Muster im Namen; der Sammelpunkt „Geatmet oder meditiert“ und der Reality Switch gehören zu keinem Muster)
function mxon_passt( $q, $x ) {
	$sid = (string) ( $x['sid'] ?? '' ); if ( '' === $sid ) { return false; }
	if ( in_array( $sid, (array) $q['sid'], true ) ) { return true; }
	if ( '' === $q['re'] || 'Geatmet oder meditiert' === ( $x['sl'] ?? '' ) || 0 === strpos( $sid, 'rl_' ) || 0 === strpos( $sid, 'as_' ) ) { return false; }
	return (bool) preg_match( $q['re'], ( $x['sl'] ?? '' ) . ' ' . ( $x['t'] ?? '' ) );
}

// Aktuelle Einstellungen als Antworten (fürs Wiederholen): id => '1' / '0' oder der gewählte Wert
function mxon_vorbelegung( $uid, $F ) {
	$v = array(); $it = function_exists( 'mxht_items_roh' ) ? (array) mxht_items_roh( $uid ) : array();
	$w = function_exists( 'mxht_wahl' ) ? (array) mxht_wahl( $uid ) : array(); $an = function_exists( 'mxtb_set' ) ? (array) ( mxtb_set()['an'] ?? array() ) : array();
	foreach ( $F as $q ) {
		if ( 'ja' !== $q['typ'] || in_array( $q['id'], array( 'mails', 'erinn' ), true ) ) { continue; }
		if ( '' !== $q['bs'] ) { $v[ $q['id'] ] = in_array( $q['bs'], $an, true ) ? '1' : '0'; continue; }
		$da = false; $ein = false;
		foreach ( $it as $x ) { if ( ! mxon_passt( $q, $x ) ) { continue; } $da = true; $sid = (string) $x['sid']; if ( function_exists( 'mxht_sichtbar' ) ? mxht_sichtbar( $x, $w ) : ( isset( $w[ $sid ] ) ? (bool) $w[ $sid ] : empty( $x['aus'] ) ) ) { $ein = true; } }
		if ( ! $da ) { foreach ( (array) $q['sid'] as $sid ) { if ( isset( $w[ $sid ] ) ) { $da = true; if ( $w[ $sid ] ) { $ein = true; } } } }
		if ( $da ) { $v[ $q['id'] ] = $ein ? '1' : '0'; }
	}
	$b = (string) get_user_meta( $uid, 'mxnn_bett', true ); if ( preg_match( '/^\d{2}:\d{2}$/', $b ) ) { $v['bett'] = $b; }
	$aus = 0; foreach ( array( 'mxse_antwort_mail', 'mxse_mail_geschenk', 'mxse_mail_flux' ) as $k ) { if ( '0' === (string) get_user_meta( $uid, $k, true ) ) { $aus++; } } $v['mails'] = 3 === $aus ? '0' : '1';
	$ea = mxon_erinn_arten(); if ( $ea ) { $n = 0; foreach ( $ea as $k => $x ) { if ( '1' === (string) get_user_meta( $uid, $k, true ) ) { $n++; } } $v['erinn'] = $n ? '1' : '0'; }
	$st = get_user_meta( $uid, 'mxse_std', true ); $v['anon'] = is_array( $st ) && ! empty( $st['anon'] ) ? '1' : '0';
	return $v;
}

// Die Einführung: jede Seite eine Karte. l = Liste (Symbol, Name, eine Zeile)
function mxon_intro() {
	$B = mxon_bereiche(); $l = array(); foreach ( array( 'logbuch' => 'Körper, Geist und Seele', 'selbst' => 'Dich selbst erkennen', 'matrix' => 'Den Alltag durchschauen', 'nachtlabor' => 'Träume und Klarträume' ) as $k => $z ) { $l[] = array( $B[ $k ][0], $B[ $k ][1], $z ); }
	return array(
		array( 'i' => '🌌', 't' => 'Willkommen', 'x' => 'Schön, dass du da bist. In etwa drei Minuten richten wir dein BaseCamp so ein, dass es zu dir passt.' ),
		array( 'i' => '🏕', 't' => 'Dein BaseCamp', 'x' => 'Hier beobachtest du dich selbst, in kleinen Schritten. Vier Bereiche warten auf dich:', 'l' => $l ),
		array( 'i' => '🌬', 't' => 'Relax und 52 Wochen', 'x' => 'In Relax kommst du mit Atmen, Meditation und Hypnose zur Ruhe. Das 52-Wochen-Programm führt dich Woche für Woche, mit einem Thema und einer kleinen Aufgabe.' ),
		array( 'i' => '☀️', 't' => 'Mein Tag', 'x' => 'Deine Liste für jeden Tag. Sie richtet sich nach dem, was du dir aussuchst. Gleich legst du fest, was darauf steht.' ),
		array( 'i' => '🔒', 't' => 'Deine Daten', 'x' => 'Träume, Logbuch und Tagebuch siehst nur du. Geteilt wird nur, was du selbst teilst.' ),
		array( 'i' => '✨', 't' => 'Jetzt bist du dran', 'x' => 'Es kommen ein paar einfache Fragen, Bereich für Bereich. Es gibt kein Richtig oder Falsch, und du kannst alles später ändern.' ),
	);
}

// Antworten speichern
add_action( 'admin_post_mxon_fertig', function () {
	if ( ! is_user_logged_in() ) { wp_die( 'Bitte melde dich an.' ); } check_admin_referer( 'mxon' ); $uid = get_current_user_id();
	$a = isset( $_POST['a'] ) && is_array( $_POST['a'] ) ? array_map( 'sanitize_text_field', wp_unslash( $_POST['a'] ) ) : array();
	$F = mxon_fragen( $uid ); $ja = function ( $id ) use ( $a ) { return isset( $a[ $id ] ) && '1' === (string) $a[ $id ]; };
	$beantwortet = function ( $id ) use ( $a ) { return isset( $a[ $id ] ) && in_array( (string) $a[ $id ], array( '0', '1' ), true ); };
	// Mein Tag: Punkte an oder aus. Feste Punkte (sid) werden auch gesetzt, wenn sie gerade noch nicht in der Liste stehen (z. B. weil ihr Logbuch-Baustein erst jetzt angeht)
	if ( function_exists( 'mxht_items_roh' ) ) {
		$alt = get_user_meta( $uid, 'mxht_sel', true ); $alt = is_array( $alt ) ? $alt : array();
		$s = (array) ( $alt['s'] ?? array() ); $g = (array) ( $alt['g'] ?? array() ); $d = (array) ( $alt['d'] ?? array() ); $ge = false;
		foreach ( $F as $q ) {
			if ( ! $beantwortet( $q['id'] ) ) { continue; }
			foreach ( (array) $q['sid'] as $sid ) { $s[ $sid ] = $ja( $q['id'] ) ? 1 : 0; if ( ! isset( $g[ $sid ] ) ) { $g[ $sid ] = ''; } if ( ! isset( $d[ $sid ] ) ) { $d[ $sid ] = 0; } $ge = true; }
		}
		foreach ( mxht_items_roh( $uid ) as $x ) {
			$sid = (string) ( $x['sid'] ?? '' ); if ( '' === $sid ) { continue; }
			foreach ( $F as $q ) {
				if ( ! $beantwortet( $q['id'] ) || ! mxon_passt( $q, $x ) ) { continue; }
				$s[ $sid ] = $ja( $q['id'] ) ? 1 : 0; $g[ $sid ] = (string) ( $x['g'] ?? '' ); $d[ $sid ] = empty( $x['aus'] ) ? 1 : 0; $ge = true;
			}
		}
		if ( $ge ) { update_user_meta( $uid, 'mxht_sel', array( 's' => $s, 'g' => $g, 'd' => $d, 'ts' => time() ) ); }
	}
	// Logbuch: Bausteine
	if ( function_exists( 'mxtb_set' ) && function_exists( 'mxtb_bausteine' ) ) {
		$ls = mxtb_set(); $an = (array) $ls['an']; $ge = false;
		foreach ( $F as $q ) {
			if ( '' === $q['bs'] || ! $beantwortet( $q['id'] ) || ! isset( mxtb_bausteine()[ $q['bs'] ] ) ) { continue; }
			$an = array_values( array_diff( $an, array( $q['bs'] ) ) ); if ( $ja( $q['id'] ) ) { $an[] = $q['bs']; } $ge = true;
		}
		if ( $ge ) { $ls['an'] = array_values( array_unique( $an ) ); update_user_meta( $uid, 'mxtb_s', $ls ); }
	}
	// 52-Wochen-Programm: bei Ja mit Woche 1 starten (wer schon dabei ist, bleibt, wo er ist)
	if ( $ja( 'woche' ) && function_exists( 'mxco_stand' ) && function_exists( 'mxco_weeks' ) && ! mxco_stand( $uid ) && mxco_weeks() ) { update_user_meta( $uid, 'mxco_stand', array( time() ) ); }
	// Bettzeit
	if ( $ja( 'wecker' ) && isset( $a['bett'] ) && preg_match( '/^([01]\d|2[0-3]):[0-5]\d$/', $a['bett'] ) ) { update_user_meta( $uid, 'mxnn_bett', $a['bett'] ); }
	// Mails: Hinweise (Antwort, Geschenk, FLUX) und Erinnerungen (Woche, Traumtagebuch, Pause)
	if ( $beantwortet( 'mails' ) ) { $v = $ja( 'mails' ) ? '1' : '0'; foreach ( array( 'mxse_antwort_mail', 'mxse_mail_geschenk', 'mxse_mail_flux' ) as $k ) { update_user_meta( $uid, $k, $v ); } }
	if ( $beantwortet( 'erinn' ) ) {
		foreach ( mxon_erinn_arten() as $k => $aus ) {
			if ( $ja( 'erinn' ) ) { update_user_meta( $uid, $k, '1' ); if ( 'mxpm_mail' === $k ) { update_user_meta( $uid, 'mxpm_gesehen', time() ); } }
			elseif ( null === $aus ) { delete_user_meta( $uid, $k ); } else { update_user_meta( $uid, $k, $aus ); }
		}
	}
	// Anzeige beim Teilen
	if ( isset( $a['anon'] ) && in_array( $a['anon'], array( '0', '1' ), true ) ) { $st = get_user_meta( $uid, 'mxse_std', true ); $st = is_array( $st ) ? $st : array(); $st['anon'] = (int) $a['anon']; update_user_meta( $uid, 'mxse_std', $st ); }
	update_user_meta( $uid, 'mxa_willkommen', 1 ); update_user_meta( $uid, 'mxon_fertig', time() );
	wp_safe_redirect( function_exists( 'mxdl_url' ) ? mxdl_url() : home_url( '/' ) ); exit;
} );

// Die Karten-Strecke als Überlagerung
function mxon_html( $uid ) {
	$u = get_userdata( $uid ); $vn = $u ? trim( (string) $u->first_name ) : '';
	if ( '' === $vn && function_exists( 'mxco_name' ) ) { $vn = (string) mxco_name( $uid ); }
	$st = function_exists( 'mxa_start_url' ) ? mxa_start_url() : home_url( '/community/' ); $F = mxon_fragen( $uid );
	$wieder = (bool) get_user_meta( $uid, 'mxon_fertig', true ); // schon einmal eingerichtet: aktuelle Einstellungen vorbelegen
	$d = array( 'name' => $vn, 'intro' => mxon_intro(), 'q' => $F, 'b' => mxon_bereiche(), 'vor' => $wieder ? mxon_vorbelegung( $uid, $F ) : null,
		'post' => admin_url( 'admin-post.php' ), 'nonce' => wp_create_nonce( 'mxon' ), 'skip' => add_query_arg( 'mxw', 2, $st ) );
	$css = <<<'CSS'
#mxon{position:fixed;inset:0;z-index:2147482500;background:rgba(2,4,12,.9);display:flex;align-items:center;justify-content:center;padding:14px;font-family:inherit;--c:#dec892}
#mxon .c{position:relative;width:100%;max-width:460px;max-height:94vh;max-height:94dvh;overflow:auto;box-sizing:border-box;padding:20px 20px 16px;border-radius:26px;border:1px solid #dec892;background:linear-gradient(165deg,rgba(255,255,255,.07),rgba(255,255,255,0) 32%),linear-gradient(180deg,#0a1124,#02050e);box-shadow:0 0 10px rgba(222,200,146,.3),0 0 26px rgba(222,200,146,.1);color:#fff;text-align:center;}
#mxon .kopf{display:flex;align-items:center;gap:10px;margin:0 0 16px}
#mxon .pb{flex:1 1 auto;height:6px;border-radius:6px;background:rgba(241,237,228,.18);overflow:hidden}#mxon .pb i{display:block;height:100%;background:linear-gradient(180deg,#ebd38f,#d1ab56);border-radius:6px;transition:width .3s,background .25s}
#mxon .x,#mxon .x:hover,#mxon .x:focus{flex:none;width:34px;height:34px;border-radius:50%!important;border:1px solid rgba(222,200,146,.5)!important;background:transparent!important;color:#f1ede4!important;font-size:15px;line-height:32px;text-align:center;text-decoration:none!important;cursor:pointer;padding:0}
#mxon .k{animation:mxon-ein .28s ease}@keyframes mxon-ein{from{opacity:0;transform:translateY(8px)}to{opacity:1;transform:none}}
#mxon .g{display:inline-block;margin:0 0 10px;padding:4px 13px;border-radius:99px;background:transparent;border:1px solid rgba(222,200,146,.5);color:#ebd38f;font-size:.8rem;font-weight:700;letter-spacing:.02em}
#mxon .e{display:flex;align-items:center;justify-content:center;width:84px;height:84px;margin:2px auto 12px;border-radius:50%;background:linear-gradient(180deg,#121b36,#080d1c);border:1px solid #dec892;font-size:2.3rem;line-height:1}
#mxon .tl{margin:0 0 4px;font-size:.82rem;font-weight:700;letter-spacing:.06em;text-transform:uppercase;color:#ebd38f}
#mxon h3{margin:0 0 10px;font-size:1.4rem;line-height:1.25;color:#fff}#mxon p{margin:0 0 16px;font-size:1rem;line-height:1.5;color:#f1ede4}
#mxon .b,#mxon .b:hover,#mxon .b:focus{display:flex;align-items:center;gap:12px;width:100%;box-sizing:border-box;margin:0 0 9px;padding:13px 14px;border-radius:16px!important;border:1px solid rgba(222,200,146,.3)!important;background:linear-gradient(180deg,#121b36,#080d1c)!important;color:#fff!important;font:inherit;text-align:left;cursor:pointer;box-shadow:none!important}
#mxon .b i{flex:none;display:flex;align-items:center;justify-content:center;width:34px;height:34px;border-radius:50%;background:rgba(255,255,255,.1);font-style:normal;font-size:1.05rem}
#mxon .b span{flex:1 1 auto;min-width:0}#mxon .b b{display:block;font-size:1.02rem;line-height:1.25;color:#fff}#mxon .b small{display:block;margin-top:1px;font-size:.82rem;line-height:1.3;color:rgba(241,237,228,.8)}
#mxon .b.on,#mxon .b.on:hover,#mxon .b.on:focus{border-color:#ebd38f!important;background:linear-gradient(180deg,#1c2850,#0d1530)!important;box-shadow:0 0 8px rgba(222,200,146,.35)!important}#mxon .b.on i{background:linear-gradient(180deg,#ebd38f,#d1ab56);color:#2a1c00}
#mxon .go,#mxon .go:hover,#mxon .go:focus{display:block;width:100%;box-sizing:border-box;margin:0;padding:14px;border-radius:16px!important;border:1px solid #af8e3f!important;background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#2a1c00!important;font:inherit;font-weight:800;font-size:1.05rem;cursor:pointer;text-align:center;text-decoration:none!important;box-shadow:none!important}
#mxon select{width:100%;box-sizing:border-box;min-height:50px;margin:0 0 12px;padding:0 12px;border-radius:14px;border:1px solid #af8e3f;background:#faf8f3;color:#1a1530;font:inherit;font-size:1.05rem}
#mxon .zu,#mxon .zu:hover,#mxon .zu:focus{display:inline-block;margin-top:8px;background:none!important;border:0!important;color:#dec892!important;font:inherit;font-size:.92rem;cursor:pointer;padding:6px 10px;box-shadow:none!important}
#mxon ul{list-style:none;margin:0 0 16px;padding:0;text-align:left}#mxon li{display:flex;align-items:center;gap:10px;padding:8px 12px;margin:0 0 6px;border-radius:14px;background:linear-gradient(180deg,#121b36,#080d1c);border:1px solid rgba(222,200,146,.2);color:#fff;font-size:.98rem;line-height:1.3}
#mxon li i{flex:none;font-style:normal;font-size:1.2rem}#mxon li b{display:block}#mxon li small{display:block;font-size:.82rem;color:rgba(241,237,228,.8)}
#mxon .sg{margin:12px 0 5px;font-size:.8rem;font-weight:700;letter-spacing:.05em;text-transform:uppercase;text-align:left}
#mxon .lz li{opacity:.35;transition:opacity .3s}#mxon .lz li.da{opacity:1}#mxon .lz li u{flex:none;width:22px;text-decoration:none;font-weight:800}
#mxon,#mxon .c{--c:#dec892!important}#mxon .e,#mxon .b i,#mxon li i{filter:grayscale(1) sepia(1) saturate(1.45) hue-rotate(-4deg) brightness(1.3)}#mxon .b.on i{filter:grayscale(1) sepia(1) saturate(1.6) brightness(.5)}#mxon .sg{color:#ebd38f!important}
@media(prefers-reduced-motion:reduce){#mxon .k{animation:none}#mxon .pb i,#mxon .lz li{transition:none}}
CSS;
	$js = <<<'JS'
(function(){var D=window.mxonD,K=document.getElementById("mxon-k"),W=document.getElementById("mxon"),B=W.querySelector(".pb i"),A={},S=[],i=0,BK=Object.keys(D.b);
if(D.vor){Object.keys(D.vor).forEach(function(k){A[k]=String(D.vor[k])})}
D.intro.forEach(function(x,ix){var y={t:"i",d:x};if(ix===0&&D.name){y.d={i:x.i,t:(D.vor?"Schön, dich wiederzusehen, ":"Willkommen, ")+D.name,x:D.vor?"Hier siehst du, was gerade eingestellt ist, und kannst es Frage für Frage ändern.":x.x}}S.push(y)});
if(D.vor){S=[S[0]]} // beim Wiederholen keine Einführung mehr, gleich zu den Fragen
var teile=BK.filter(function(k){return D.q.some(function(q){return q.g===k})});
teile.forEach(function(k,n){S.push({t:"s",k:k,n:n+1});D.q.forEach(function(q){if(q.g===k)S.push({t:"q",d:q})})});S.push({t:"l"});S.push({t:"f"});
function E(t,c,x){var e=document.createElement(t);if(c)e.className=c;if(x!==undefined)e.textContent=x;return e}
function farbe(k){W.style.setProperty("--c",k&&D.b[k]?D.b[k][2]:"#f0c862")}
function ok(s){return s.t!=="q"||!s.d.wenn||A[s.d.wenn]==="1"}
function gehe(r){var k=i+r;while(k>=0&&k<S.length&&(!ok(S[k])||(r<0&&S[k].t==="l")))k+=r;if(k>=0&&k<S.length){i=k;R()}}
function weiter(t){var w=E("button","go",t||"Weiter");w.type="button";w.onclick=function(){gehe(1)};return w}
function knopf(v,ic,ti,su,q){var b=E("button","b"+(A[q.id]===v?" on":""));b.type="button";b.appendChild(E("i","",ic));var s=E("span");s.appendChild(E("b","",ti));if(su)s.appendChild(E("small","",su));b.appendChild(s);b.onclick=function(){A[q.id]=v;[].forEach.call(K.querySelectorAll(".b"),function(y){y.classList.toggle("on",y===b)});setTimeout(function(){gehe(1)},200)};return b}
function R(){var s=S[i],k=E("div","k");K.innerHTML="";K.appendChild(k);B.style.width=Math.round(i/(S.length-1)*100)+"%";W.querySelector(".c").scrollTop=0;
if(s.t==="i"){farbe("");k.appendChild(E("div","e",s.d.i));k.appendChild(E("h3","",s.d.t));k.appendChild(E("p","",s.d.x));if(s.d.l){var ul=E("ul");s.d.l.forEach(function(z){var li=E("li");li.appendChild(E("i","",z[0]));var sp=E("span");sp.appendChild(E("b","",z[1]));sp.appendChild(E("small","",z[2]));li.appendChild(sp);ul.appendChild(li)});k.appendChild(ul)}k.appendChild(weiter(D.vor?"Los geht’s":"Weiter"))}
else if(s.t==="s"){var b=D.b[s.k];farbe(s.k);k.appendChild(E("div","tl","Teil "+s.n+" von "+teile.length));k.appendChild(E("div","e",b[0]));k.appendChild(E("h3","",b[1]));k.appendChild(E("p","",b[3]));k.appendChild(weiter())}
else if(s.t==="q"){var q=s.d;farbe(q.g);k.appendChild(E("span","g",D.b[q.g][0]+" "+D.b[q.g][1]));k.appendChild(E("div","e",q.i));k.appendChild(E("h3","",q.t));k.appendChild(E("p","",q.x));
if(q.typ==="wahl"){var o=Object.keys(q.opt);if(o.length>3){var sel=E("select");sel.setAttribute("aria-label",q.t);o.forEach(function(v){var op=E("option","",q.opt[v]);op.value=v;if((A[q.id]||"23:00")===v)op.selected=true;sel.appendChild(op)});k.appendChild(sel);var w=E("button","go","Weiter");w.type="button";w.onclick=function(){A[q.id]=sel.value;gehe(1)};k.appendChild(w)}
else{o.forEach(function(v){var tx=q.opt[v],m=tx.match(/^(\S+)\s+(.*)$/);k.appendChild(knopf(v,m?m[1]:"•",m?m[2]:tx,"",q))});if(A[q.id]!==undefined)k.appendChild(weiter("So lassen"))}}
else{k.appendChild(knopf("1","✓","Ja, gern",q.re||q.sid.length?"Kommt in „Mein Tag“":"",q));k.appendChild(knopf("0","–","Eher nicht","Kannst du später jederzeit anschalten",q));if(A[q.id]!==undefined)k.appendChild(weiter("So lassen"))}}
else if(s.t==="l"){farbe("");k.appendChild(E("div","e","✨"));k.appendChild(E("h3","","Einen Moment …"));k.appendChild(E("p","","Dein BaseCamp wird für dich eingerichtet."));var ul2=E("ul","lz"),zl=[["☀️","Mein Tag wird zusammengestellt"],["📓","Deine Bereiche werden vorbereitet"],["🔒","Deine Privatsphäre wird gesichert"]];zl.forEach(function(z){var li=E("li");li.appendChild(E("u","","…"));li.appendChild(E("span","",z[1]));ul2.appendChild(li)});k.appendChild(ul2);
var hier=i,ruhig=window.matchMedia&&window.matchMedia("(prefers-reduced-motion:reduce)").matches,dt=ruhig?120:520;[].forEach.call(ul2.children,function(li,n){setTimeout(function(){if(i!==hier)return;li.className="da";li.firstChild.textContent="✓"},dt*(n+1))});setTimeout(function(){if(i===hier)gehe(1)},dt*(zl.length+1)+200);return}
else{farbe("");k.appendChild(E("div","e","🎉"));k.appendChild(E("h3","","Fertig"+(D.name?", "+D.name:"")+"!"));var n=0,box=E("div");teile.forEach(function(tk){var l=[];D.q.forEach(function(q){if(q.g===tk&&tk!=="mails"&&q.typ==="ja"&&A[q.id]==="1")l.push(q.k)});if(!l.length)return;n+=l.length;var h=E("div","sg",D.b[tk][0]+" "+D.b[tk][1]);h.style.color=D.b[tk][2];box.appendChild(h);var ul=E("ul");ul.style.marginBottom="4px";l.forEach(function(t){var li=E("li");li.appendChild(E("i","","✓"));li.appendChild(E("span","",t));ul.appendChild(li)});box.appendChild(ul)});
if(!n){k.appendChild(E("p","","Du hast noch nichts ausgewählt. Das ist völlig in Ordnung, du kannst alles später in den Einstellungen anschalten."))}else{k.appendChild(E("p","","Das hast du dir ausgesucht:"));k.appendChild(box);var hp=E("p","","Du findest alles in „Mein Tag“ und kannst es jederzeit unter Konto & Einstellungen ändern.");hp.style.cssText="margin-top:14px;font-size:.9rem";k.appendChild(hp)}
var f=E("form");f.method="post";f.action=D.post;[["action","mxon_fertig"],["_wpnonce",D.nonce]].forEach(function(p){var h=E("input");h.type="hidden";h.name=p[0];h.value=p[1];f.appendChild(h)});
Object.keys(A).forEach(function(kk){var h=E("input");h.type="hidden";h.name="a["+kk+"]";h.value=A[kk];f.appendChild(h)});var g=E("button","go",D.vor?"Speichern":"Los geht’s");g.type="submit";f.appendChild(g);k.appendChild(f)}
if(i>0){var z=E("button","zu","‹ Zurück");z.type="button";z.onclick=function(){gehe(-1)};k.appendChild(z)}}
R()})();
JS;
	return '<style>' . $css . '</style><div id="mxon"><div class="c" role="dialog" aria-label="Schnell einrichten"><div class="kopf"><div class="pb"><i></i></div><a class="x" href="' . esc_url( $d['skip'] ) . '" aria-label="Später">&#10005;</a></div><div id="mxon-k" aria-live="polite"></div></div></div>'
		. '<script>window.mxonD=' . wp_json_encode( $d ) . ';</script><script>' . $js . '</script>';
}
