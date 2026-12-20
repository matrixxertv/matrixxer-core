<?php
/**
 * Matrixxer Core: Zaehler (Praefix mxz_). Ersetzt den einzelnen Reality-Check-Zaehler.
 * Im Admin frei anlegbare Zaehler (Tipp, Minuten, einmal pro Tag, Versuch/Erfolg). Reiter "Zaehler" im BaseCamp,
 * Minikacheln auf der BaseCamp-Startseite und in der App.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
if ( ! function_exists( 'mxco_url' ) ) { return; }

function mxz_t() { global $wpdb; return $wpdb->prefix . 'mxz_log'; }
add_action( 'init', function () {
	if ( get_option( 'mxz_db_version' ) !== '2' ) {
		global $wpdb; require_once ABSPATH . 'wp-admin/includes/upgrade.php'; $c = $wpdb->get_charset_collate();
		dbDelta( 'CREATE TABLE ' . mxz_t() . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			user_id bigint(20) unsigned NOT NULL,
			zaehler varchar(40) NOT NULL,
			tag date NOT NULL,
			zeit datetime NOT NULL,
			art varchar(2) NOT NULL DEFAULT 'a',
			wert int(11) NOT NULL DEFAULT 1,
			notiz text NULL,
			PRIMARY KEY  (id),
			KEY user_z_tag (user_id,zaehler,tag)
		) $c;" );
		if ( ! $wpdb->get_var( 'SHOW COLUMNS FROM ' . mxz_t() . " LIKE 'notiz'" ) ) { $wpdb->query( 'ALTER TABLE ' . mxz_t() . ' ADD notiz text NULL' ); }
		update_option( 'mxz_db_version', '2', false );
	}
	// Daten des frueheren Reality-Check-Zaehlers uebernehmen (einmalig)
	if ( ! get_option( 'mxz_migriert' ) ) {
		global $wpdb; $alt = $wpdb->prefix . 'mxrc_check';
		if ( $wpdb->get_var( "SHOW TABLES LIKE '" . esc_sql( $alt ) . "'" ) === $alt ) {
			$wpdb->query( 'INSERT INTO ' . mxz_t() . " (user_id,zaehler,tag,zeit,art,wert) SELECT user_id,'reality',tag,zeit,IF(art='klar','b','a'),1 FROM $alt" );
			foreach ( $wpdb->get_results( "SELECT user_id, meta_value FROM {$wpdb->usermeta} WHERE meta_key='mxrc_ziel'" ) as $m ) { update_user_meta( (int) $m->user_id, 'mxz_ziel_reality', (int) $m->meta_value ); }
		}
		update_option( 'mxz_migriert', 1, false );
	}
	mxz_dank_sicher();
}, 0 );
add_action( 'delete_user', function ( $uid ) { global $wpdb; $wpdb->delete( mxz_t(), array( 'user_id' => $uid ) ); } );

// ---------------------------------------------------------------------------
// Definitionen
// ---------------------------------------------------------------------------
function mxz_arten() { return array( 'tipp' => 'Tippen (ein Tipp = +1)', 'minuten' => 'Minuten (Timer oder Eingabe)', 'tagesmal' => 'Einmal pro Tag abhaken', 'erfolg' => 'Versuch und Erfolg' ); }
function mxz_standard() {
	return array(
		array( 'slug' => 'reality', 'titel' => 'Reality Check', 'icon' => '👁', 'art' => 'tipp', 'knopf' => 'Reality Check gemacht', 'knopf2' => 'Klartraum', 'label2' => 'Klarträume', 'ziel' => 10, 'aktiv' => 1, 'anker' => 1, 'gemeinsam' => 1,
			'hilfe' => "Such dir einen Anker: einen Ort oder ein Ereignis, das in deinen Träumen oft vorkommt, zum Beispiel eine Toilette. Jedes Mal, wenn du im Alltag dort bist, machst du einen Reality Check. So machst du ihn irgendwann auch im Traum.\nHalte inne und frage dich ernsthaft: „Träume ich gerade?“ Dann prüfe wirklich:\nSchau auf deine Hände. Sind es normale Hände mit fünf Fingern?\nLies einen Text, schau weg und lies ihn nochmal. Bleibt er gleich?\nHalte dir die Nase zu und versuche zu atmen. Geht es trotzdem?\nTippe erst, wenn du es wirklich geprüft hast. Zehn echte am Tag sind besser als dreißig im Vorbeigehen." ),
		array( 'slug' => 'bewusst', 'titel' => 'Bewusst geworden', 'icon' => '🌟', 'art' => 'tipp', 'knopf' => 'Ich bin bewusst', 'knopf2' => '', 'label2' => '', 'ziel' => 10, 'aktiv' => 1, 'gemeinsam' => 1,
			'hilfe' => "Wie oft wirst du heute bewusst? Tippe, wenn du dich aus dem Autopiloten holst:\nIch bemerke meinen Atem.\nIch spüre meinen Körper.\nIch merke, wo meine Gedanken gerade sind.\nEin Moment reicht. Es geht um das Aufwachen, nicht um Perfektion." ),
		array( 'slug' => 'dankbarkeit', 'titel' => 'Dankbarkeit', 'icon' => '🙏', 'art' => 'tipp', 'knopf' => 'Festhalten', 'knopf2' => '', 'label2' => '', 'ziel' => 3, 'aktiv' => 1, 'gemeinsam' => 1,
			'hilfe' => "Dankbarkeit ist kein Abhaken. Es ist ein kurzes Innehalten: was ist schon da, das du sonst übergehst.\nInnere Demut heißt nicht, dich klein zu machen. Es heißt zu merken, dass vieles nicht nur von dir kommt. Ein Mensch, ein Moment, der Körper, der Atem, dass du hier bist.\nSchreib einen konkreten Satz, keine allgemeine Liste. Ein echter Satz ist mehr als zehn allgemeine." ),
		array( 'slug' => 'meditation', 'titel' => 'Meditation', 'icon' => '🧘', 'art' => 'minuten', 'knopf' => 'Meditation eintragen', 'knopf2' => '', 'label2' => '', 'ziel' => 0, 'aktiv' => 1, 'gemeinsam' => 1,
			'hilfe' => "Starte den Timer, wenn du dich hinsetzt, und beende ihn, wenn du fertig bist. Oder trage die Minuten danach ein.\nKurz und regelmäßig ist besser als selten und lang." ),
		array( 'slug' => 'einschlafen', 'titel' => 'Einschlaf-Intention', 'icon' => '🌙', 'art' => 'tagesmal', 'knopf' => 'Intention gesetzt', 'knopf2' => '', 'label2' => '', 'ziel' => 1, 'aktiv' => 1,
			'hilfe' => "Setze vor dem Einschlafen eine klare Absicht, zum Beispiel: „Ich erinnere mich an meine Träume.“ oder „Ich merke im Traum, dass ich träume.“\nTippe danach hier. Morgens im Traumprotokoll siehst du, wie oft es geklappt hat." ),
		array( 'slug' => 'austritte', 'titel' => 'Austritts-Versuche', 'icon' => '🚀', 'art' => 'erfolg', 'knopf' => 'Versuch gemacht', 'knopf2' => 'Hat geklappt', 'label2' => 'Geklappt', 'ziel' => 1, 'aktiv' => 1,
			'hilfe' => "Tippe auf „Versuch gemacht“ nach jedem Versuch, auch wenn es nicht geklappt hat. Jeder Versuch zählt. Wenn es geklappt hat, tippe zusätzlich auf „Hat geklappt“ und schreibe es morgens ins Traumprotokoll." ),
		array( 'slug' => 'atem', 'titel' => 'Atemübung', 'icon' => '🌬', 'art' => 'minuten', 'knopf' => 'Atemübung eintragen', 'knopf2' => '', 'label2' => '', 'ziel' => 10, 'aktiv' => 1, 'gemeinsam' => 1,
			'hilfe' => "Die Minuten deiner Atemübungen (Reiter „Atmen“) werden hier automatisch mitgezählt.\nDu kannst auch von Hand Minuten eintragen." ),
	);
}
function mxz_liste( $nur_aktive = true ) {
	$d = get_option( 'mxz_def', false ); if ( ! is_array( $d ) || ! $d ) { $d = mxz_standard(); }
	$o = array();
	foreach ( $d as $c ) { if ( empty( $c['slug'] ) ) { continue; } $c += array( 'titel' => '', 'icon' => '', 'art' => 'tipp', 'knopf' => 'Tippen', 'knopf2' => '', 'label2' => '', 'ziel' => 10, 'hilfe' => '', 'aktiv' => 1, 'anker' => 0, 'gemeinsam' => 0 ); if ( $nur_aktive && ( empty( $c['aktiv'] ) || 'einschlafen' === $c['slug'] || 'austritte' === $c['slug'] ) ) { continue; } /* Einschlaf-Intention steckt jetzt im Traumprotokoll */ if ( 'reality' === $c['slug'] ) { if ( in_array( $c['knopf2'], array( 'Ich habe gemerkt: Ich träume!', 'Klartraum-Moment (letzte Nacht)', 'Klartraum-Moment' ), true ) ) { $c['knopf2'] = 'Klartraum'; } if ( 'Klartraum-Momente' === $c['label2'] ) { $c['label2'] = 'Klarträume'; } } $o[ $c['slug'] ] = $c; }
	return $o;
}
function mxz_c( $slug ) { if ( 'eigen' === $slug ) { return mxz_eigen_c( get_current_user_id() ); } $l = mxz_liste(); return $l[ $slug ] ?? null; }
// Eigener Zähler: jedes Mitglied kann genau einen anlegen (Name, Symbol, Tagesziel), gespeichert beim Mitglied
function mxz_eigen_c( $uid ) {
	$m = $uid ? get_user_meta( $uid, 'mxz_eigen', true ) : null; if ( ! is_array( $m ) || empty( $m['name'] ) ) { return null; }
	$c = array( 'slug' => 'eigen', 'titel' => (string) $m['name'], 'icon' => ! empty( $m['icon'] ) ? (string) $m['icon'] : '⭐', 'art' => 'tipp', 'knopf' => '+ 1', 'knopf2' => '', 'label2' => '', 'ziel' => max( 1, min( 99, (int) ( $m['ziel'] ?? 5 ) ) ), 'hilfe' => '', 'aktiv' => 1, 'anker' => 0, 'gemeinsam' => 0, 'eigen' => 1 );
	if ( ! empty( $m['pr'] ) ) { $q = mxz_eigen_quellen( $uid ); if ( isset( $q[ $m['pr'] ] ) ) { $c['pr'] = (string) $m['pr']; $c['ziel'] = (int) $q[ $m['pr'] ]; } }
	return $c;
}
// Zählende Punkte aus dem Logbuch (Tägliche Praxis mit Tagesziel ab 2), zum Übernehmen als eigener Zähler: Name => Ziel
function mxz_eigen_quellen( $uid ) {
	$o = array(); if ( ! $uid || get_current_user_id() !== (int) $uid || ! function_exists( 'mxtb_set' ) || ! function_exists( 'mxtb_ok' ) || ! mxtb_ok() ) { return $o; }
	$st = mxtb_set(); if ( ! mxtb_ein( 'praxis', $st ) ) { return $o; } $bs = mxtb_bausteine();
	foreach ( mxtb_liste( 'pr_tun', $bs['praxis'][3]['pr_tun'][2], $st ) as $nm ) { $g = (int) ( $st['prx'][ $nm ] ?? 0 ); if ( $g >= 2 ) { $o[ $nm ] = $g; } }
	return $o;
}
function mxz_stand_pr( $uid, $c ) {
	$e = function_exists( 'mxtb_eintraege' ) ? mxtb_eintraege() : array(); $nm = $c['pr']; $heute = current_time( 'Y-m-d' ); $tage = array();
	for ( $i = 6; $i >= 0; $i-- ) { $d = gmdate( 'Y-m-d', strtotime( $heute ) - $i * DAY_IN_SECONDS ); $tage[ $d ] = (int) ( $e[ $d ]['f']['pr_n'][ $nm ] ?? 0 ); }
	$n = (int) $tage[ $heute ]; $ziel = (int) $c['ziel']; $serie = 0; $d = strtotime( $heute ); if ( empty( $tage[ gmdate( 'Y-m-d', $d ) ] ) ) { $d -= DAY_IN_SECONDS; } while ( ! empty( $e[ gmdate( 'Y-m-d', $d ) ]['f']['pr_n'][ $nm ] ) ) { $serie++; $d -= DAY_IN_SECONDS; }
	$ges = 0; foreach ( $e as $x ) { $ges += (int) ( $x['f']['pr_n'][ $nm ] ?? 0 ); }
	return array( 'heute' => $n, 'b_heute' => 0, 'ziel' => $ziel, 'serie' => $serie, 'woche' => array_sum( $tage ), 'gesamt' => $ges, 'gesamt_b' => 0, 'tage' => $tage, 'pct' => min( 100, (int) round( 100 * $n / max( 1, $ziel ) ) ), 'heute_txt' => (string) $n, 'klein' => '/ ' . $ziel, 'sub' => '' );
}
add_action( 'admin_post_mxz_eigen', function () {
	mxco_need_login(); mxz_pruefen(); $uid = get_current_user_id();
	if ( ! empty( $_POST['loeschen'] ) ) { delete_user_meta( $uid, 'mxz_eigen' ); }
	else {
		$n = mxz_len( trim( sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) ) ), 24 ); $q = mxz_eigen_quellen( $uid ); $qn = sanitize_text_field( wp_unslash( $_POST['quelle'] ?? '' ) ); $pr = ( '' !== $qn && isset( $q[ $qn ] ) ) ? $qn : ''; if ( '' !== $pr ) { $n = mxz_len( $pr, 24 ); }
		$i = mxz_len( trim( sanitize_text_field( wp_unslash( $_POST['icon'] ?? '' ) ) ), 4 );
		$z = max( 1, min( 99, (int) ( $_POST['ziel'] ?? 5 ) ) );
		if ( '' !== $n ) { update_user_meta( $uid, 'mxz_eigen', array( 'name' => $n, 'icon' => '' !== $i ? $i : '⭐', 'ziel' => '' !== $pr ? (int) $q[ $pr ] : $z, 'pr' => $pr ) ); }
	}
	$zu = isset( $_POST['zurueck'] ) ? wp_validate_redirect( esc_url_raw( wp_unslash( $_POST['zurueck'] ) ), '' ) : '';
	wp_safe_redirect( $zu ? $zu : ( function_exists( 'mxa_start_url' ) ? mxa_start_url() : mxco_url( array( 'ansicht' => 'eigen' ) ) ) ); exit;
} );
function mxz_eigen_quellen_html( $uid, $c ) {
	$q = mxz_eigen_quellen( $uid ); if ( ! $q ) { return ''; }
	$h = '<p><label>Aus meinem Logbuch übernehmen (optional)<select name="quelle" style="display:block;width:100%;box-sizing:border-box;margin-top:6px;padding:12px 14px;border-radius:12px;border:1px solid #cfc8f5;background:#fff;color:#1a0b4d;font-size:16px"><option value="">Nein, neuer eigener Zähler</option>';
	foreach ( $q as $nm => $g ) { $h .= '<option value="' . esc_attr( $nm ) . '"' . ( $c && ( $c['pr'] ?? '' ) === $nm ? ' selected' : '' ) . '>' . esc_html( $nm . ' (Ziel ' . $g . ')' ) . '</option>'; }
	return $h . '</select></label></p><p class="mxk-small" style="margin:-4px 0 12px">Wählst du hier einen Punkt, zählt dein Zähler genau diesen Punkt aus dem Logbuch mit. Oder lege unten einen ganz neuen Zähler an. Es geht immer nur einer.</p>';
}
function mxz_eigen_html( $uid ) {
	$c = mxz_eigen_c( $uid ); $m = $c ? get_user_meta( $uid, 'mxz_eigen', true ) : array();
	$zu = function_exists( 'mxa_start_url' ) ? mxa_start_url() : home_url( '/' );
	$f = '<style>form.mxz-ef{display:block!important;max-width:520px}form.mxz-ef .r{display:grid;grid-template-columns:1fr 1fr;gap:12px;margin:0 0 12px}form.mxz-ef p{margin:0 0 12px}form.mxz-ef label{display:block;font-weight:700;font-size:14px}form.mxz-ef input{display:block;width:100%!important;max-width:none!important;box-sizing:border-box;margin-top:6px;padding:12px 14px;border-radius:12px;border:1px solid #cfc8f5;background:#fff;color:#1a0b4d;font-size:16px}form.mxz-ef button{display:block;width:100%;box-sizing:border-box;margin:4px 0 0}</style><form method="post" class="mxz-f mxz-ef" action="' . esc_url( mxz_post_url() ) . '"><input type="hidden" name="mxz_fe" value="1"><input type="hidden" name="action" value="mxz_eigen"><input type="hidden" name="zurueck" value="' . esc_attr( $zu ) . '">' . wp_nonce_field( 'mxz_plus', '_wpnonce', true, false )
		. mxz_eigen_quellen_html( $uid, $c ) . '<p><label>Name<input type="text" name="name" maxlength="24" placeholder="z. B. Powermoves" value="' . esc_attr( $c && empty( $c['pr'] ) ? $c['titel'] : '' ) . '"></label></p>'
		. '<div class="r"><label>Symbol (Emoji)<input type="text" name="icon" maxlength="4" placeholder="⭐" value="' . esc_attr( $c ? $c['icon'] : '' ) . '"></label>'
		. '<label>Tagesziel<input type="number" name="ziel" min="1" max="99" inputmode="numeric" value="' . (int) ( $c ? $c['ziel'] : 5 ) . '"></label></div>'
		. '<button class="mxk-btn mxz-gross">' . ( $c ? 'Speichern' : 'Eigenen Zähler anlegen' ) . '</button></form>';
	$h = '';
	if ( $c ) {
		$h .= mxz_detail( $uid, $c, true ) . '<div class="mxk-card"><h3>Meinen Zähler ändern</h3>' . $f
			. '<form method="post" class="mxz-f" action="' . esc_url( mxz_post_url() ) . '" onsubmit="return confirm(\'Eigenen Zähler wirklich entfernen?\')"><input type="hidden" name="mxz_fe" value="1"><input type="hidden" name="action" value="mxz_eigen"><input type="hidden" name="zurueck" value="' . esc_attr( $zu ) . '"><input type="hidden" name="loeschen" value="1">' . wp_nonce_field( 'mxz_plus', '_wpnonce', true, false ) . '<button class="mxk-btn mxk-btn2">Zähler entfernen</button></form></div>';
	} else {
		$h .= '<div class="mxk-card"><h3>Mein eigener Zähler</h3><p class="mxk-small">Zähle, was dir wichtig ist, zum Beispiel deine Powermoves. Du legst Name, Symbol und Tagesziel fest und tippst auf der Startseite jedes Mal +1.</p>' . $f . '</div>';
	}
	return $h;
}
add_filter( 'mxco_ansicht', function ( $x, $ans, $uid ) { return 'eigen' === $ans && $uid ? mxz_eigen_html( $uid ) : $x; }, 10, 3 );
function mxz_ziele( $art ) { return 'minuten' === $art ? array( 0, 5, 10, 15, 20, 30, 45, 60 ) : ( 'tipp' === $art ? array( 5, 10, 15, 20, 30 ) : array() ); }
function mxz_ziel_wahl( $c ) { $l = mxz_ziele( $c['art'] ); if ( 'meditation' !== $c['slug'] ) { $l = array_values( array_diff( $l, array( 0 ) ) ); } return $l; }
// seit 1.833.0: nur drei Zähler zum Antippen (Zähler-Karte, Leiste, Mein Tag), alle mit festem Tagesziel 10
function mxz_karte_slugs() { return array( 'reality', 'bewusst', 'dankbarkeit' ); }
function mxz_ziel( $uid, $c ) { if ( ! empty( $c['eigen'] ) ) { return (int) $c['ziel']; } if ( in_array( $c['slug'], mxz_karte_slugs(), true ) ) { return 10; } $z = (int) get_user_meta( $uid, 'mxz_ziel_' . $c['slug'], true ); $ok = mxz_ziel_wahl( $c ); if ( 'meditation' === $c['slug'] ) { return $z > 0 && in_array( $z, $ok, true ) ? $z : 0; } return $ok && in_array( $z, $ok, true ) ? $z : ( 'dankbarkeit' === $c['slug'] ? 10 : max( 1, (int) $c['ziel'] ) ); }
function mxz_dank_eintrag() {
	foreach ( mxz_standard() as $c ) { if ( 'dankbarkeit' === $c['slug'] ) { return $c; } }
	return null;
}
function mxz_dank_sicher() {
	if ( get_option( 'mxz_dank_16511' ) ) { return; }
	update_option( 'mxz_dank_16511', 1, false );
	$d = get_option( 'mxz_def', false );
	if ( ! is_array( $d ) || ! $d ) { return; }
	foreach ( $d as $c ) { if ( ( $c['slug'] ?? '' ) === 'dankbarkeit' ) { return; } }
	$e = mxz_dank_eintrag(); if ( ! $e ) { return; }
	$neu = array(); $drin = false;
	foreach ( $d as $c ) {
		$neu[] = $c;
		if ( ! $drin && ( $c['slug'] ?? '' ) === 'bewusst' ) { $neu[] = $e; $drin = true; }
	}
	if ( ! $drin ) { array_splice( $neu, min( 2, count( $neu ) ), 0, array( $e ) ); }
	update_option( 'mxz_def', $neu, false );
}
// Wofür du dankbar warst: Notizen aus dem Zähler Dankbarkeit und aus dem Logbuch (Lichtblicke und Dankbarkeit), neueste zuerst
function mxz_dank_liste_html( $uid, $immer = false ) {
	global $wpdb; $l = array();
	foreach ( (array) $wpdb->get_results( $wpdb->prepare( 'SELECT tag, zeit, notiz FROM ' . mxz_t() . " WHERE user_id=%d AND zaehler='dankbarkeit' AND notiz<>'' ORDER BY id DESC LIMIT 30", $uid ) ) as $n ) { $l[] = array( $n->tag . ' ' . mysql2date( 'H:i', $n->zeit ), date_i18n( 'j. F', strtotime( $n->tag . ' 12:00:00' ) ) . ' · ' . mysql2date( 'H:i', $n->zeit ) . ' · Zähler', $n->notiz, $n->tag ); }
	if ( function_exists( 'mxtb_eintraege' ) && get_current_user_id() === (int) $uid ) {
		foreach ( mxtb_eintraege() as $d => $x ) { $t = trim( (string) ( $x['f']['da_text'] ?? '' ) ); if ( '' !== $t ) { $l[] = array( $d . ' 23:59', date_i18n( 'j. F', strtotime( $d . ' 12:00:00' ) ) . ' · Logbuch', $t ); } }
	}
	if ( ! $l ) { return $immer ? '<div class="mxk-card"><h3>🙏 Wofür du dankbar warst</h3><p class="mxk-small" style="margin:0">Noch nichts eingetragen. Schreib im Logbuch bei „Lichtblicke und Dankbarkeit“ oder beim Zähler Dankbarkeit auf, wofür du dankbar bist. Dann erscheint es hier.</p></div>' : ''; }
	usort( $l, function ( $a, $b ) { return strcmp( $b[0], $a[0] ); } );
	$heute = current_time( 'Y-m-d' ); $sm = mxz_summen( $uid, 'dankbarkeit', 'a', gmdate( 'Y-m-d', strtotime( $heute ) - 60 * DAY_IN_SECONDS ) ); $wt = array( 'So', 'Mo', 'Di', 'Mi', 'Do', 'Fr', 'Sa' ); $st = '';
	for ( $i = 6; $i >= 0; $i-- ) { $dd = gmdate( 'Y-m-d', strtotime( $heute ) - $i * DAY_IN_SECONDS ); $st .= '<span style="display:inline-block;margin:0 6px 4px 0;padding:4px 10px;border-radius:999px;background:rgba(124,77,255,.12);font-size:13px"><b>' . esc_html( $wt[ (int) gmdate( 'w', strtotime( $dd ) ) ] ) . '</b> ' . (int) ( $sm[ $dd ] ?? 0 ) . '×</span>'; }
	$h = '<div class="mxk-card"><h3>🙏 Wofür du dankbar warst</h3><p class="mxk-small" style="margin:0 0 4px"><b>Im Zähler gezählt, pro Tag:</b></p><div style="margin:0 0 10px">' . $st . '</div><p class="mxk-small" style="margin:0 0 8px">Aus dem Logbuch (Lichtblicke und Dankbarkeit) und dem Zähler Dankbarkeit.</p><ul class="mxz-notizen">';
	foreach ( array_slice( $l, 0, 30 ) as $n ) { $h .= '<li><small>' . esc_html( $n[1] ) . ( ! empty( $n[3] ) && ! empty( $sm[ $n[3] ] ) ? ' · ' . (int) $sm[ $n[3] ] . '× an dem Tag gezählt' : '' ) . '</small><p>' . nl2br( esc_html( $n[2] ) ) . '</p></li>'; }
	return $h . '</ul></div>';
}
function mxz_notiz_text() {
	$t = isset( $_POST['notiz'] ) ? sanitize_textarea_field( wp_unslash( $_POST['notiz'] ) ) : '';
	$t = trim( preg_replace( '/\s+/u', ' ', $t ) );
	return mxz_len( $t, 400 );
}

// ---------------------------------------------------------------------------
// Auswertung
// ---------------------------------------------------------------------------
function mxz_summen( $uid, $z, $art, $von ) {
	global $wpdb; $o = array();
	foreach ( (array) $wpdb->get_results( $wpdb->prepare( 'SELECT tag, SUM(wert) n FROM ' . mxz_t() . ' WHERE user_id=%d AND zaehler=%s AND art=%s AND tag>=%s GROUP BY tag', $uid, $z, $art, $von ) ) as $r ) { $o[ $r->tag ] = (int) $r->n; }
	return $o;
}
function mxz_stand( $uid, $c ) {
	if ( ! empty( $c['pr'] ) ) { return mxz_stand_pr( $uid, $c ); }
	global $wpdb; $z = $c['slug']; $heute = current_time( 'Y-m-d' ); $t = mxz_t(); $art = $c['art'];
	$tage = array(); for ( $i = 6; $i >= 0; $i-- ) { $tage[ gmdate( 'Y-m-d', strtotime( $heute ) - $i * DAY_IN_SECONDS ) ] = 0; }
	foreach ( mxz_summen( $uid, $z, 'a', array_key_first( $tage ) ) as $d => $n ) { if ( isset( $tage[ $d ] ) ) { $tage[ $d ] = 'tagesmal' === $art ? 1 : $n; } }
	$days = $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT tag FROM $t WHERE user_id=%d AND zaehler=%s ORDER BY tag DESC LIMIT 400", $uid, $z ) );
	$have = array_flip( $days ); $d = strtotime( $heute ); $serie = 0; if ( ! isset( $have[ gmdate( 'Y-m-d', $d ) ] ) ) { $d -= DAY_IN_SECONDS; } while ( isset( $have[ gmdate( 'Y-m-d', $d ) ] ) ) { $serie++; $d -= DAY_IN_SECONDS; }
	$a_heute = (int) ( $tage[ $heute ] ?? 0 ); $b_heute = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COALESCE(SUM(wert),0) FROM $t WHERE user_id=%d AND zaehler=%s AND tag=%s AND art='b'", $uid, $z, $heute ) );
	$gesamt_a = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COALESCE(SUM(wert),0) FROM $t WHERE user_id=%d AND zaehler=%s AND art='a'", $uid, $z ) );
	$gesamt_b = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COALESCE(SUM(wert),0) FROM $t WHERE user_id=%d AND zaehler=%s AND art='b'", $uid, $z ) );
	$tage_gesamt = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(DISTINCT tag) FROM $t WHERE user_id=%d AND zaehler=%s AND art='a'", $uid, $z ) );
	$ziel = mxz_ziel( $uid, $c ); $woche = 'tagesmal' === $art ? count( array_filter( $tage ) ) : array_sum( $tage );
	$s = array( 'heute' => $a_heute, 'b_heute' => $b_heute, 'ziel' => $ziel, 'serie' => $serie, 'woche' => $woche, 'gesamt' => 'tagesmal' === $art ? $tage_gesamt : ( 'erfolg' === $art ? $gesamt_b : $gesamt_a ), 'gesamt_b' => $gesamt_b, 'tage' => $tage,
		'pct' => ( $ziel < 1 ) ? 0 : ( in_array( $art, array( 'tipp', 'minuten' ), true ) ? min( 100, (int) round( 100 * $a_heute / max( 1, $ziel ) ) ) : ( $a_heute > 0 ? 100 : 0 ) ) );
	$s['heute_txt'] = 'tagesmal' === $art ? ( $a_heute > 0 ? '✓' : '–' ) : (string) $a_heute;
	$s['klein'] = ( $ziel < 1 ) ? ( $ziel < 1 && 'minuten' === $art ? 'Min.' : '' ) : ( 'tipp' === $art || 'minuten' === $art ? '/ ' . $ziel . ( 'minuten' === $art ? ' Min.' : '' ) : ( 'erfolg' === $art ? ( $b_heute ? $b_heute . ' geklappt' : 'Versuche' ) : 'heute' ) );
	$s['sub'] = $c['label2'] && $b_heute ? '✨ ' . $b_heute . ' ' . $c['label2'] . ' heute' : '';
	return $s;
}
function mxz_stats_text( $c, $s ) {
	switch ( $c['art'] ) {
		case 'minuten': return array( array( $s['serie'], 'Tage in Folge' ), array( $s['woche'], 'Min. letzte 7 Tage' ), array( $s['gesamt'], 'Min. insgesamt' ) );
		case 'tagesmal': return array( array( $s['serie'], 'Tage in Folge' ), array( $s['woche'], 'Tage letzte 7 Tage' ), array( $s['gesamt'], 'Tage insgesamt' ) );
		case 'erfolg': return array( array( $s['serie'], 'Tage in Folge' ), array( $s['woche'], 'Versuche, 7 Tage' ), array( $s['gesamt'], 'Erfolge insgesamt' ) );
		default: return array( array( $s['serie'], 'Tage in Folge' ), array( $s['woche'], 'letzte 7 Tage' ), array( $s['gesamt'], 'insgesamt' ) );
	}
}
// Gemeinsam heute (anonym, erst ab 3 Mitgliedern)
function mxz_gemeinsam( $c ) {
	if ( empty( $c['gemeinsam'] ) ) { return ''; }
	$heute = current_time( 'Y-m-d' ); $key = 'mxz_g_' . $c['slug'] . '_' . $heute; $g = get_transient( $key );
	if ( false === $g ) {
		global $wpdb; $r = $wpdb->get_row( $wpdb->prepare( 'SELECT ' . ( 'tagesmal' === $c['art'] ? 'COUNT(DISTINCT user_id)' : 'COALESCE(SUM(wert),0)' ) . ' s, COUNT(DISTINCT user_id) u FROM ' . mxz_t() . " WHERE zaehler=%s AND tag=%s AND art='a'", $c['slug'], $heute ) );
		$g = array( (int) ( $r->s ?? 0 ), (int) ( $r->u ?? 0 ) ); set_transient( $key, $g, 60 );
	}
	if ( $g[1] < 1 ) { return ''; }
	$was = 'minuten' === $c['art'] ? ' Minuten' : ( 'tagesmal' === $c['art'] ? ' Mitglieder' : ' × ' . esc_html( $c['titel'] ) );
	return '<div class="mxk-card mxz-gem"><p class="mxk-small" style="margin:0">&#127758; Gemeinsam heute: <b>' . number_format_i18n( $g[0] ) . $was . '</b> von <b>' . (int) $g[1] . '</b> ' . ( 1 === (int) $g[1] ? 'Mitglied' : 'Mitgliedern' ) . '. Du bist Teil davon.</p></div>';
}
// Einschlaf-Intention: wie oft danach erinnert (Eintrag im Traumprotokoll am Morgen danach)
function mxz_erinnert( $uid, $c ) {
	if ( 'tagesmal' !== $c['art'] || 'einschlafen' !== $c['slug'] || ! function_exists( 'mxtr_t' ) ) { return ''; }
	global $wpdb; $von = gmdate( 'Y-m-d', strtotime( current_time( 'Y-m-d' ) ) - 30 * DAY_IN_SECONDS );
	$tage = $wpdb->get_col( $wpdb->prepare( 'SELECT DISTINCT tag FROM ' . mxz_t() . " WHERE user_id=%d AND zaehler=%s AND art='a' AND tag>=%s AND tag<%s", $uid, $c['slug'], $von, current_time( 'Y-m-d' ) ) );
	if ( ! $tage ) { return ''; }
	$n = 0; foreach ( $tage as $d ) { $m = gmdate( 'Y-m-d', strtotime( $d ) + DAY_IN_SECONDS ); if ( (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . mxtr_t( 'eintrag' ) . " WHERE user_id=%d AND tag=%s AND art<>'nichts'", $uid, $m ) ) ) { $n++; } }
	return '<p class="mxz-erinn">In den letzten 30 Tagen hast du an <b>' . count( $tage ) . '</b> Abenden eine Intention gesetzt. Am Morgen danach hast du dich in <b>' . (int) $n . '</b> Fällen an etwas erinnert.</p>';
}

// ---------------------------------------------------------------------------
// Aktionen
// ---------------------------------------------------------------------------
function mxz_pruefen() {
	if ( isset( $_REQUEST['_wpnonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['_wpnonce'] ) ), 'mxz_plus' ) ) { return true; }
	// Zwischengespeicherte Seiten (App, Cache) haben oft einen alten Nonce: dann zählt der Absender von der eigenen Seite.
	$h = wp_parse_url( home_url(), PHP_URL_HOST ); $r = wp_parse_url( (string) ( $_SERVER['HTTP_ORIGIN'] ?? ( $_SERVER['HTTP_REFERER'] ?? '' ) ), PHP_URL_HOST );
	if ( $h && $r && strtolower( $h ) === strtolower( $r ) ) { return true; }
	wp_die( 'Link abgelaufen. Bitte lade die Seite neu.', '', array( 'response' => 403 ) );
}
function mxz_antwort( $uid, $c ) {
	delete_transient( 'mxz_g_' . $c['slug'] . '_' . current_time( 'Y-m-d' ) );
	if ( function_exists( 'mxtg_ch_aktuell' ) ) { foreach ( array( 0, -1 ) as $vs ) { $ch = mxtg_ch_aktuell( $vs ); if ( $ch ) { delete_transient( 'mxtg_ch_' . md5( $ch['z'] . $ch['start'] ) ); } } }
	if ( isset( $_POST['ajax'] ) ) { while ( ob_get_level() > 0 ) { @ob_end_clean(); } wp_send_json_success( array( 'z' => $c['slug'], 'dbg' => (string) ( $GLOBALS['mxz_dbg'] ?? '' ) ) + mxz_stand( $uid, $c ) ); }
	$zu = isset( $_POST['zurueck'] ) ? wp_validate_redirect( esc_url_raw( wp_unslash( $_POST['zurueck'] ) ), '' ) : '';
	wp_safe_redirect( $zu ? $zu : mxco_url( array( 'ansicht' => 'zaehler', 'z' => $c['slug'] ) ) ); exit;
}
function mxz_post_c() { $c = mxz_c( sanitize_key( $_POST['z'] ?? '' ) ); if ( ! $c ) { wp_safe_redirect( mxco_url( array( 'ansicht' => 'zaehler' ) ) ); exit; } return $c; }
add_action( 'admin_post_mxz_plus', function () {
	mxco_need_login(); mxz_pruefen(); global $wpdb; $uid = get_current_user_id(); $c = mxz_post_c();
	if ( ! empty( $c['pr'] ) && function_exists( 'mxht_pr_schreiben' ) ) { mxht_pr_schreiben( $uid, $c['pr'], 'plus' ); mxz_antwort( $uid, $c ); }
	$art = 'a';
	if ( 'b' === ( $_POST['art'] ?? '' ) && '' !== $c['knopf2'] ) { $art = 'b'; }
	if ( 'c' === ( $_POST['art'] ?? '' ) && ( 'reality' === $c['slug'] || ! empty( $c['knopf3'] ) ) ) { $art = 'c'; }
	if ( in_array( $_POST['art'] ?? '', array( 'p', 'z' ), true ) && 'reality' === $c['slug'] ) { $art = sanitize_key( $_POST['art'] ); } /* p = präluzid, z = Traumzeichen aufgetaucht, nicht luzid geworden */
	$heute = current_time( 'Y-m-d' );
	$wert = 'minuten' === $c['art'] ? max( 1, min( 240, (int) ( $_POST['wert'] ?? 0 ) ) ) : 1;
	$vor = $wpdb->get_var( $wpdb->prepare( 'SELECT TIMESTAMPDIFF(SECOND, zeit, %s) FROM ' . mxz_t() . ' WHERE user_id=%d AND zaehler=%s ORDER BY id DESC LIMIT 1', current_time( 'mysql' ), $uid, $c['slug'] ) ); $vor = null === $vor ? 999 : (int) $vor;
	$tagesn = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . mxz_t() . ' WHERE user_id=%d AND zaehler=%s AND tag=%s', $uid, $c['slug'], $heute ) );
	if ( 'tagesmal' === $c['art'] ) {
		$id = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . mxz_t() . " WHERE user_id=%d AND zaehler=%s AND tag=%s AND art='a' LIMIT 1", $uid, $c['slug'], $heute ) );
		if ( $id ) { $wpdb->delete( mxz_t(), array( 'id' => $id ) ); } else { $wpdb->insert( mxz_t(), array( 'user_id' => $uid, 'zaehler' => $c['slug'], 'tag' => $heute, 'zeit' => current_time( 'mysql' ), 'art' => 'a', 'wert' => 1 ) ); }
	} elseif ( ( $vor >= 1 || $vor < 0 ) && $tagesn < 300 ) {
		$row = array( 'user_id' => $uid, 'zaehler' => $c['slug'], 'tag' => $heute, 'zeit' => current_time( 'mysql' ), 'art' => $art, 'wert' => $wert );
		if ( 'dankbarkeit' === $c['slug'] ) { $notiz = mxz_notiz_text(); if ( '' !== $notiz ) { $row['notiz'] = $notiz; } }
		if ( false === $wpdb->insert( mxz_t(), $row ) ) { $GLOBALS['mxz_dbg'] = 'Datenbank: ' . $wpdb->last_error; } elseif ( 'reality' === $c['slug'] && 'b' === $art ) { do_action( 'mxz_klartraum_moment', $uid, $heute ); }
	} else { $GLOBALS['mxz_dbg'] = 'Zu schnell hintereinander oder Tageslimit (Sperre ' . $vor . ' s, heute ' . $tagesn . ').'; }
	mxz_antwort( $uid, $c );
} );
add_action( 'admin_post_mxz_zurueck', function () {
	mxco_need_login(); mxz_pruefen(); global $wpdb; $uid = get_current_user_id(); $c = mxz_post_c();
	$id = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . mxz_t() . ' WHERE user_id=%d AND zaehler=%s AND tag=%s ORDER BY id DESC LIMIT 1', $uid, $c['slug'], current_time( 'Y-m-d' ) ) );
	if ( $id ) { $wpdb->delete( mxz_t(), array( 'id' => $id, 'user_id' => $uid ) ); }
	mxz_antwort( $uid, $c );
} );
add_action( 'admin_post_mxz_anker', function () {
	mxco_need_login(); mxz_pruefen(); $c = mxz_post_c();
	update_user_meta( get_current_user_id(), 'mxz_anker_' . $c['slug'], mxz_len( sanitize_text_field( wp_unslash( $_POST['anker'] ?? '' ) ), 60 ) );
	wp_safe_redirect( mxco_url( array( 'ansicht' => 'zaehler', 'z' => $c['slug'] ) ) ); exit;
} );
add_action( 'admin_post_mxz_ziel', function () {
	mxco_need_login(); mxz_pruefen(); $c = mxz_post_c(); $z = (int) ( $_POST['ziel'] ?? 0 );
	if ( in_array( $z, mxz_ziel_wahl( $c ), true ) ) { update_user_meta( get_current_user_id(), 'mxz_ziel_' . $c['slug'], $z ); }
	mxz_antwort( get_current_user_id(), $c );
} );

// ---------------------------------------------------------------------------
// Darstellung
// ---------------------------------------------------------------------------
function mxz_post_url() { return home_url( add_query_arg( null, null ) ); }
// Zaehler-Aktionen laufen ueber die normale Seite (Front-End-Anmeldung), nicht ueber admin-post.php
add_action( 'init', function () {
	if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || empty( $_POST['mxz_fe'] ) || is_admin() ) { return; }
	$a = sanitize_key( $_POST['action'] ?? '' );
	if ( in_array( $a, array( 'mxz_plus', 'mxz_zurueck', 'mxz_nachtrag', 'mxz_anker', 'mxz_ziel', 'mxz_eigen' ), true ) ) { do_action( 'admin_post_' . $a ); }
}, 1 );
function mxz_form( $aktion, $c, $knopf, $klasse, $felder = array() ) {
	$h = '<form method="post" class="mxz-f"' . ( 'mxz_plus' === $aktion && 'tipp' === $c['art'] ? ' data-opt="1"' : '' ) . ' action="' . esc_url( mxz_post_url() ) . '"><input type="hidden" name="mxz_fe" value="1"><input type="hidden" name="action" value="' . esc_attr( $aktion ) . '"><input type="hidden" name="z" value="' . esc_attr( $c['slug'] ) . '">' . wp_nonce_field( 'mxz_plus', '_wpnonce', true, false );
	foreach ( $felder as $k => $v ) { $h .= '<input type="hidden" name="' . esc_attr( $k ) . '" value="' . esc_attr( $v ) . '">'; }
	return $h . '<button class="' . esc_attr( $klasse ) . '">' . esc_html( $knopf ) . '</button></form>';
}
function mxz_css_js() {
	static $fertig = false; if ( $fertig ) { return ''; } $fertig = true;
	$css = '.mxz-strip{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px;margin:0 0 14px}@media(min-width:620px){.mxz-strip{grid-template-columns:repeat(var(--mxn,5),minmax(0,1fr))}}'
	. '.mxz-mini{position:relative;display:flex;flex-direction:column;align-items:center;justify-content:center;min-height:104px;padding:10px 6px 8px;border-radius:18px;background:#120c2e;border:1px solid rgba(255,255,255,.14);text-align:center}'
	. '.mxz-mini a.mxz-ml{display:block;color:#fff!important;text-decoration:none!important;width:100%}.mxz-mini .mxz-mi{font-size:20px;line-height:1}'
	. '.mxz-mini .mxz-mz{display:block;font-size:24px;font-weight:800;color:#fff;line-height:1.15;margin-top:3px}.mxz-mini .mxz-mk{display:block;font-size:11px;color:#bdb5f0;line-height:1.2}.mxz-mini .mxz-mn{display:block;font-size:11.5px;color:#e6e1ff;margin-top:3px;line-height:1.2}'
	. '.mxz-mini{padding:0;overflow:hidden;justify-content:flex-start}.mxz-mini a.mxz-ml{flex:1 1 auto;padding:10px 6px 8px;display:flex;flex-direction:column;align-items:center;justify-content:center}'
	. '.mxz-mini form{margin:0;width:100%;border-top:1px solid rgba(255,255,255,.18)}.mxz-mini form button{display:block;width:100%;height:36px;border:0;border-radius:0;background:linear-gradient(180deg,#7c4dff,#4b2fd0);color:#fff;font-size:14px;font-weight:700;line-height:1;cursor:pointer;padding:0}.mxz-mini form button:active{filter:brightness(1.25)}'
	. '.mxz-haupt{text-align:center}.mxz-zahl{font-size:64px;font-weight:800;line-height:1.05;color:#2a1f5c}.mxz-zahl small{font-size:24px;font-weight:600;opacity:.6}'
	. '.mxz-f{margin:0}.mxz-f .mxk-btn.mxz-gross{display:block!important;width:100%;margin:14px 0 8px!important;padding:20px 14px!important;font-size:20px!important;border-radius:18px!important}.mxz-f .mxk-btn.mxz-zweit{display:block!important;width:100%;padding:13px 14px!important}'
	. '.mxz-meld{min-height:1.4em;margin:10px 0 0!important}.mxz-stats{display:grid;grid-template-columns:repeat(3,1fr);gap:10px;margin:0 0 14px}.mxz-stats .mxk-card{text-align:center;padding:14px 8px!important;margin:0!important}.mxz-stats b{display:block;font-size:26px;color:#2a1f5c}.mxz-stats span{font-size:12px;opacity:.75}'
	. '.mxz-tage{display:flex;justify-content:space-between;gap:6px;align-items:flex-end}.mxz-tag{flex:1;text-align:center;display:flex;flex-direction:column;align-items:center;gap:3px}.mxz-sb{display:flex;align-items:flex-end;width:100%;max-width:34px;height:70px;background:#ece8fa;border-radius:8px;overflow:hidden}.mxz-sb i{display:block;width:100%;background:linear-gradient(180deg,#7c4dff,#4b2fd0);border-radius:8px}.mxz-tag small{font-size:11.5px;opacity:.7}'
	. '.mxz-fuss{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap}.mxz-min{display:flex;gap:8px;flex-wrap:wrap;margin:10px 0}.mxz-min .mxz-f{flex:1 1 60px}.mxz-min .mxk-btn{width:100%;padding:14px 6px!important}'
	. '.mxz-eig{display:flex;gap:8px;margin:8px 0}.mxz-nach select,.mxz-nach input{display:block;width:100%;box-sizing:border-box;padding:12px;border-radius:12px;border:1px solid #cfc8f0;font-size:16px;margin:4px 0 10px}.mxz-eig select{flex:1 1 0;width:0;min-width:0;padding:12px;border-radius:12px;border:1px solid #cfc8f0;font-size:16px;background:#fff}.mxz-wl{margin:16px 0 10px;font-size:17px;text-align:center}.mxz-nt{font-size:15px;margin-top:20px;padding-top:14px;border-top:1px solid rgba(106,61,240,.15)}.mxz-kach{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin:0 0 14px}.mxz-k{display:block;padding:10px 12px 6px;border-radius:16px;background:#fff;border:1px solid #e3defa;box-shadow:0 1px 4px rgba(27,21,51,.06)}.mxz-kw{grid-column:1/-1}@media(min-width:620px){.mxz-kach{grid-template-columns:repeat(3,1fr)}.mxz-kw{grid-column:auto}}.mxz-kt{display:block;font-size:12px;font-weight:700;letter-spacing:.02em;color:#6a3df0;text-align:left;margin-bottom:2px}.mxz-k select{display:block;width:100%;border:0!important;background:transparent!important;font-size:17px!important;font-weight:700;color:#1b1533;padding:6px 0!important;margin:0!important;box-shadow:none!important}.mxz-start{margin:0 0 6px}.mxz-timer-out{font-size:34px;font-weight:800;text-align:center;color:#1b1533;margin:0;min-height:0}.mxz-timer-out:empty{display:none}.mxz-gh{text-align:center;margin:6px 0 0!important}.mxz-zwei{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin:0 0 8px}.mxz-zwei label{font-size:13px;font-weight:600}.mxz-zwei select{display:block;width:100%;box-sizing:border-box;padding:12px 8px;border-radius:12px;border:1px solid #cfc8f0;font-size:16px;margin-top:4px;background:#fff}.mxz-musik select{display:block;width:100%;box-sizing:border-box;padding:12px;border-radius:12px;border:1px solid #cfc8f0;font-size:16px;margin-top:4px;background:#fff}.mxz-eig input{flex:1 1 0;width:0;min-width:0;padding:12px;border-radius:12px;border:1px solid #cfc8f0;font-size:16px}.mxz-eig button{flex:0 0 auto;width:auto!important;padding:12px 20px!important}'
	. '.mxz-liste{display:grid;gap:12px}.mxz-liste .mxk-card{display:flex;justify-content:space-between;align-items:center;gap:12px;margin:0!important}.mxz-liste h3{margin:0 0 2px!important}.mxz-liste p{margin:0!important}'
	. '.mxz-balken{height:8px;background:#ece8fa;border-radius:6px;overflow:hidden;margin:10px 0}.mxz-balken span{display:block;height:100%;background:linear-gradient(90deg,#7c4dff,#4b2fd0);border-radius:6px}'
	. '.mxz-erk{text-align:left;font-size:15px;line-height:1.45;margin:10px 0!important;color:#2a1f5c}.mxz-dank textarea{display:block;width:100%;box-sizing:border-box;min-height:96px;padding:12px;border-radius:12px;border:1px solid #cfc8f0;font-size:16px;margin:8px 0 10px;text-align:left}'
	. '.mxz-notizen{list-style:none;margin:0;padding:0;text-align:left}.mxz-notizen li{padding:10px 0;border-top:1px solid #ece8fa}.mxz-notizen small{display:block;font-size:12px;opacity:.7}.mxz-notizen p{margin:3px 0 0!important}';
	$klang = <<<'MXKJS'
(function(){if(window.mxKlang)return;var C=null,M=null,T=[],ST=null;
function ac(){var A=window.AudioContext||window.webkitAudioContext;if(!A)return null;if(!C)C=new A();if(C.state==="suspended")C.resume();return C}
function rausch(c,braun){var n=c.sampleRate*3,b=c.createBuffer(1,n,c.sampleRate),d=b.getChannelData(0),l=0;for(var i=0;i<n;i++){var w=Math.random()*2-1;if(braun){l=(l+0.02*w)/1.02;d[i]=l*3.5}else d[i]=w}var s=c.createBufferSource();s.buffer=b;s.loop=true;return s}
function osz(c,f,t,g,ziel){var o=c.createOscillator(),v=c.createGain();o.type=t||"sine";o.frequency.value=f;v.gain.value=g;o.connect(v);v.connect(ziel);o.start();T.push(o);return{o:o,v:v}}
function schlag(c,f){var t=c.currentTime;[[1,0.5,9],[2.76,0.22,6],[5.4,0.1,3.5]].forEach(function(p){var o=c.createOscillator(),v=c.createGain();o.frequency.value=f*p[0];v.gain.setValueAtTime(0,t);v.gain.linearRampToValueAtTime(p[1],t+0.02);v.gain.exponentialRampToValueAtTime(0.0008,t+p[2]);o.connect(v);v.connect(M);o.start(t);o.stop(t+p[2]+0.2)})}
function stopp(){if(ST){clearInterval(ST);ST=null}if(C&&M){try{M.gain.cancelScheduledValues(C.currentTime);M.gain.setTargetAtTime(0,C.currentTime,0.4)}catch(e){}var t=T;T=[];setTimeout(function(){t.forEach(function(o){try{o.stop()}catch(e){}})},2500)}}
window.mxKlang=function(art){stopp();if(!art)return;var c=ac();if(!c)return;M=c.createGain();M.gain.value=0;M.connect(c.destination);M.gain.setTargetAtTime(0.7,c.currentTime,1.5);
if(art==="schale"){schlag(c,196);ST=setInterval(function(){schlag(c,[196,220,174.6,247][Math.floor(Math.random()*4)])},14000)}
else if(art==="pad"){var f=c.createBiquadFilter();f.type="lowpass";f.frequency.value=900;f.connect(M);[110,164.8,220,277.2,329.6].forEach(function(h,i){var x=osz(c,h,"sine",0.07,f);var l=c.createOscillator(),lg=c.createGain();l.frequency.value=0.05+i*0.02;lg.gain.value=0.04;l.connect(lg);lg.connect(x.v.gain);l.start();T.push(l);x.o.detune.value=(i%2?4:-4)})}
else{var n=rausch(c,art==="meer"),fl=c.createBiquadFilter(),g=c.createGain();if(art==="regen"){fl.type="bandpass";fl.frequency.value=3500;fl.Q.value=0.4;g.gain.value=0.35}else{fl.type="lowpass";fl.frequency.value=700;g.gain.value=0.5;var l=c.createOscillator(),lg=c.createGain();l.frequency.value=0.09;lg.gain.value=0.3;l.connect(lg);lg.connect(g.gain);l.start();T.push(l)}n.connect(fl);fl.connect(g);g.connect(M);n.start();T.push(n)}};
window.mxGong=function(n){var c=ac();if(!c)return;var G=c.createGain();G.gain.value=0.9;G.connect(c.destination);for(var k=0;k<(n||1);k++){(function(k){var t=c.currentTime+k*2.2;[[1,0.6,10],[2.4,0.25,7],[3.9,0.15,5],[6.1,0.07,3]].forEach(function(p){var o=c.createOscillator(),v=c.createGain();o.frequency.value=146.8*p[0];v.gain.setValueAtTime(0,t);v.gain.linearRampToValueAtTime(p[1],t+0.015);v.gain.exponentialRampToValueAtTime(0.0008,t+p[2]);o.connect(v);v.connect(G);o.start(t);o.stop(t+p[2]+0.2)})})(k)}};window.mxAudioInit=ac;
window.mxKlangLaut=function(v){if(C&&M)M.gain.setTargetAtTime(v,C.currentTime,0.15)};window.addEventListener("pagehide",stopp)})();
MXKJS;
	$js = '(function(){if(window.mxzInit)return;window.mxzInit=1;var mlz=0;function mxLive(){if(!window.fetch||!window.DOMParser||mlz)return;mlz=1;setTimeout(function(){mlz=0;var u=location.href+(location.href.indexOf("?")<0?"?":"&")+"mxlive="+Date.now();fetch(u,{credentials:"same-origin",cache:"no-store"}).then(function(r){return r.text()}).then(function(t){var d=new DOMParser().parseFromString(t,"text/html");[".mxz-gem",".mxtg-paar",".mxtg-ring-card",".mxtg-chcard",".mxtg-ch",".mxn-ci",".mxt3-ct"].forEach(function(q){var o=document.querySelectorAll(q),n=d.querySelectorAll(q);if(o.length&&o.length===n.length){for(var i=0;i<o.length;i++){o[i].replaceWith(document.importNode(n[i],true))}}})}).catch(function(){})},400)}window.mxzLive=mxLive;if(window.fetch&&!window.mxzFetchWrap){window.mxzFetchWrap=1;var f0=window.fetch;window.fetch=function(u,o){var p=f0.apply(this,arguments);try{if(o&&o.method&&String(o.method).toUpperCase()==="POST"&&o.body&&typeof o.body.get==="function"&&/^mxz_(plus|zurueck)$/.test(String(o.body.get("action")||""))){p.then(function(){mxLive()},function(){})}}catch(e){}return p}}var tm=null,t0=0,dur=0,gi=0,nx=0;function set(z,k,v){document.querySelectorAll("[data-mxz=\""+z+":"+k+"\"]").forEach(function(n){n.textContent=v})}'
	. 'document.addEventListener("mx:zahl",function(e){var d=e.detail||{};if(d.src==="mxz"||!/^[a-z0-9_]+$/.test(String(d.k)))return;set(d.k,"heute",String(d.n))});'
	. 'function mxzGo(f){if(!window.fetch){f.submit();return}var b=f.querySelector("button");var d=new FormData(f);d.append("ajax","1");'
	. 'var opt=null;if(f.getAttribute("data-opt")){var zz=f.querySelector("[name=z]").value,el=document.querySelector("[data-mxz=\""+zz+":heute\"]");if(el&&/^\d+$/.test(el.textContent.trim())){opt=[zz,el.textContent.trim()];set(zz,"heute",String(parseInt(opt[1],10)+1))}}if(b)b.disabled=false;var fa=f.getAttribute("action")||location.href,url=fa;try{var uu=new URL(fa,location.href);url=location.origin+uu.pathname+uu.search}catch(q){}fetch(url,{method:"POST",body:d,credentials:"same-origin"}).then(function(x){if(!x.ok){throw new Error("Fehler "+x.status)}if(x.redirected){throw new Error("Umgeleitet nach "+x.url)}return x.text()}).then(function(t){var i=t.indexOf("{"),k=t.lastIndexOf("}");var vor=function(){return t.replace(/<style[^>]*>[^<]*<\/style>/g," ").replace(/<[^>]*>/g," ").replace(/\s+/g," ").trim().slice(0,110)};if(i<0||k<i){throw new Error("Antwort ohne Daten: "+vor())}try{return JSON.parse(t.slice(i,k+1))}catch(z){throw new Error("Keine Daten, Seite: "+vor())}}).then(function(j){if(!j||!j.success){if(opt)set(opt[0],"heute",opt[1]);set(f.querySelector("[name=z]").value,"sub","Das hat gerade nicht geklappt. Bitte Seite neu laden.");return}var s=j.data,z=s.z;set(z,"heute",s.heute_txt);set(z,"klein",s.klein);set(z,"serie",s.serie);set(z,"woche",s.woche);set(z,"gesamt",s.gesamt);try{document.dispatchEvent(new CustomEvent("mx:zahl",{detail:{k:z,n:s.heute,src:"mxz"}}))}catch(zx){}set(z,"sub",s.dbg?("Nicht gespeichert: "+s.dbg):s.sub);mxLive();'
	. 'document.querySelectorAll("[data-mxzbar=\""+z+"\"] span").forEach(function(n){n.style.width=s.pct+"%"});if(navigator.vibrate)try{navigator.vibrate(20)}catch(x){}}).catch(function(err){if(opt)set(opt[0],"heute",opt[1]);set(f.querySelector("[name=z]").value,"sub","Fehler: "+(err&&err.message?err.message:"Keine Verbindung")+". Bitte Seite neu laden.")})}'
	. 'document.addEventListener("submit",function(e){var f=e.target;if(!f.classList||!f.classList.contains("mxz-f")||f.classList.contains("mxz-zf"))return;e.preventDefault();mxzGo(f)});'
	. '/* Tippen auf den Zähler: der Klick wird schon vorher abgefangen, damit gar kein Formular-Absenden entsteht (die App zeigte dabei einen endlosen Ladebalken) */'
	. 'document.addEventListener("click",function(e){var b=e.target.closest&&e.target.closest(".mxz-f button");if(!b||b.type!=="submit")return;var f=b.closest("form");if(!f||!f.classList.contains("mxz-f")||f.classList.contains("mxz-zf"))return;e.preventDefault();e.stopPropagation();mxzGo(f)},true);'
	. 'document.addEventListener("click",function(e){var t=e.target.closest&&e.target.closest("[data-mxztimer]");if(!t)return;e.preventDefault();var out=document.getElementById("mxz-timer-out");if(!tm){t0=Date.now();t.textContent="Beenden und eintragen";var ks=document.getElementById("mxz-klang"),du=document.getElementById("mxz-dauer"),go=document.getElementById("mxz-gong");dur=du?parseInt(du.value,10)||0:0;gi=go?parseInt(go.value,10)||0:0;nx=gi;try{if(ks)localStorage.setItem("mxzk",ks.value);if(du)localStorage.setItem("mxzd",du.value);if(go)localStorage.setItem("mxzg",go.value)}catch(x){}if(window.mxAudioInit)window.mxAudioInit();if(ks&&window.mxKlang)window.mxKlang(ks.value);try{if(navigator.wakeLock)navigator.wakeLock.request("screen").then(function(l){window.mxWL=l}).catch(function(){})}catch(x){}tm=setInterval(function(){var s=Math.floor((Date.now()-t0)/1000);var an=dur?Math.max(0,dur*60-s):s;if(out)out.textContent=Math.floor(an/60)+":"+("0"+an%60).slice(-2)+(dur?" übrig":" meditiert");if(dur&&s>=dur*60){if(window.mxGong)window.mxGong(3);t.click();return}if(gi&&s>=nx*60){nx+=gi;if(window.mxGong)window.mxGong(1)}},500);}else{clearInterval(tm);tm=null;if(window.mxKlang)window.mxKlang("");try{if(window.mxWL){window.mxWL.release();window.mxWL=null}}catch(x){}var min=Math.max(1,Math.round((Date.now()-t0)/60000));var f=document.getElementById("mxz-timer-form");if(f){f.querySelector("[name=wert]").value=min;if(f.requestSubmit)f.requestSubmit();else f.submit()}t.textContent="Timer starten";if(out)out.textContent=""}});var ks0=function(){["klang:mxzk","dauer:mxzd","gong:mxzg"].forEach(function(p){var q=p.split(":"),k=document.getElementById("mxz-"+q[0]);if(k){try{var v=localStorage.getItem(q[1]);if(v!==null)k.value=v}catch(x){}}})};ks0();})();' . $klang;
	return '<style>' . $css . '</style><script>' . $js . '</script>';
}
function mxz_url( $c ) {
	if ( 'atem' === $c['slug'] && function_exists( 'mxat_html' ) ) { return mxco_url( array( 'ansicht' => 'atmen' ) ); }
	if ( 'meditation' === $c['slug'] ) { return mxco_url( array( 'ansicht' => 'zaehler', 'z' => 'meditation' ) ); }
	return '';
}
function mxz_strip_html( $uid, $nurplus = false ) {
	$liste = array_intersect_key( mxz_liste(), array_flip( mxz_karte_slugs() ) ); if ( ! $liste ) { return ''; }
	$css = '';
	if ( $nurplus ) {
		$css = '<style>.mxz-strip.mxz-slim{grid-template-columns:repeat(6,minmax(0,1fr))!important;gap:6px!important;margin:0 0 10px!important}.mxz-slim .mxz-mini{min-height:0!important;border-radius:12px!important}.mxz-slim .mxz-mini a.mxz-ml{padding:6px 2px 4px!important;flex-direction:row!important;flex-wrap:wrap;gap:2px 5px;justify-content:center!important}.mxz-slim .mxz-mi{font-size:14px!important}.mxz-slim .mxz-mz{font-size:16px!important;margin:0!important}.mxz-slim .mxz-mk{display:none!important}.mxz-slim .mxz-mn{flex-basis:100%;font-size:10px!important;margin:0!important;text-align:center}.mxz-slim .mxz-mini form button{height:24px!important;font-size:12px!important}.mxz-slim .mxz-nl{padding-bottom:0}@media(max-width:860px){.mxz-strip.mxz-slim{grid-template-columns:repeat(3,minmax(0,1fr))!important}.mxz-slim .mxz-nl{display:none!important}.mxz-slim .mxz-mn{display:none!important}.mxz-slim .mxz-mini a.mxz-ml{padding:4px 2px!important}.mxz-slim .mxz-mz{font-size:18px!important}.mxz-slim .mxz-mi{font-size:18px!important}.mxz-slim .mxz-mini a.mxz-ml{padding:8px 2px 6px!important}.mxz-slim .mxz-mini form button{height:46px!important;font-size:18px!important}.mxz-strip.mxz-slim{gap:8px!important}}</style>';
	}
	$css .= '<style>.mxz-strip .mxz-mini.mxz-t{position:relative}.mxz-strip .mxz-mini.mxz-t form{position:absolute;inset:0;margin:0!important}.mxz-strip .mxz-mini.mxz-t form button{position:absolute!important;inset:0!important;width:100%!important;height:100%!important;background:transparent!important;border:0!important;box-shadow:none!important;color:transparent!important;font-size:0!important;cursor:pointer;border-radius:inherit}.mxz-pl{position:absolute;right:4px;top:4px;width:22px;height:22px;border-radius:50%;background:#c9a13b;color:#1b1533;font-weight:700;font-size:17px;line-height:22px;text-align:center;pointer-events:none}.mxz-strip.mxz-hm:not(.mxz-slim) .mxz-mini{min-height:0!important}.mxz-strip.mxz-hm:not(.mxz-slim) .mxz-mini a.mxz-ml{box-sizing:border-box;flex-direction:row!important;flex-wrap:wrap;justify-content:flex-start!important;align-items:baseline;align-content:flex-start;gap:0 3px;padding:9px 3px 6px 7px!important;text-align:left}.mxz-strip.mxz-hm:not(.mxz-slim) .mxz-mini .mxz-mi{font-size:14px!important}.mxz-strip.mxz-hm:not(.mxz-slim) .mxz-mini .mxz-mz{font-size:17px!important;margin:0!important}.mxz-strip.mxz-hm:not(.mxz-slim) .mxz-mini .mxz-mk{font-size:10px!important;margin:0!important}.mxz-strip.mxz-hm:not(.mxz-slim) .mxz-mini .mxz-mn{flex-basis:100%;font-size:11px!important;margin:3px 0 0!important;text-align:left;line-height:1.15}.mxz-strip.mxz-hm:not(.mxz-slim) .mxz-md a.mxz-ml{box-sizing:border-box;padding:9px 20px 6px 8px!important;justify-content:flex-start!important}.mxz-strip.mxz-hm:not(.mxz-slim) .mxz-pl{width:20px;height:20px;line-height:20px;font-size:15px;right:-3px;top:-8px;box-shadow:0 1px 3px rgba(0,0,0,.35)}.mxz-strip.mxz-hm:not(.mxz-slim){margin-top:12px!important}.mxz-strip.mxz-hm:not(.mxz-slim) .mxz-mini{overflow:visible!important}.mxz-strip.mxz-hm:not(.mxz-slim) .mxz-mini .mxz-mz,.mxz-strip.mxz-hm:not(.mxz-slim) .mxz-mini .mxz-mk{white-space:nowrap}.mxz-strip.mxz-hm,.mxz-strip.mxz-slim.mxz-hm{grid-template-columns:repeat(5,minmax(0,1fr))!important;gap:5px!important}.mxz-strip .mxz-mini.mxz-md{position:relative;display:flex!important}.mxz-strip .mxz-t a.mxz-ml{padding-top:20px!important}.mxz-md a.mxz-ml{display:flex!important;flex-direction:column!important;align-items:center;justify-content:center;gap:3px;padding:20px 2px 8px!important}.mxz-md .mxz-ml i{display:block;font-style:normal;font-size:11.5px;font-weight:700;color:#fff;line-height:1.25;white-space:nowrap}.mxz-md .mxz-mn{flex-basis:auto!important;display:block!important;font-size:10.5px!important;margin:2px 0 0!important}.mxz-md .mxz-pl{pointer-events:none}.mxz-slim .mxz-md a.mxz-ml{padding:22px 6px 8px 6px!important;flex-direction:column!important}.mxz-slim .mxz-md .mxz-mn{display:block!important}.mxz-slim .mxz-md .mxz-ml i{font-size:12px!important}</style>';
	$h = $css . mxz_css_js() . '<div class="mxz-strip' . ( $nurplus ? ' mxz-slim' : '' ) . ( isset( $liste['meditation'] ) ? ' mxz-hm' : '' ) . '" style="--mxn:' . max( 1, min( 7, count( $liste ) ) ) . '">';
	foreach ( $liste as $c ) {
		$s = mxz_stand( $uid, $c ); $z = $c['slug']; $url = mxz_url( $c ); if ( 'atem' === $z ) { $url = mxco_url( array( 'ansicht' => 'zaehler', 'z' => 'atem' ) ); }
		$h .= '<div class="mxz-mini' . ( 'tipp' === $c['art'] ? ' mxz-t' : ' mxz-nl' ) . '"><a class="mxz-ml"' . ( '' === $url ? ' style="pointer-events:none;cursor:default"' : ' href="' . esc_url( $url ) . '"' ) . '><span class="mxz-mi">' . esc_html( $c['icon'] ) . '</span><span class="mxz-mz" data-mxz="' . esc_attr( $z ) . ':heute">' . esc_html( $s['heute_txt'] ) . '</span><span class="mxz-mk" data-mxz="' . esc_attr( $z ) . ':klein">' . esc_html( 'minuten' === $c['art'] ? 'Min.' : $s['klein'] ) . '</span><span class="mxz-mn">' . esc_html( $c['titel'] ) . '</span></a>';
		if ( 'tipp' === $c['art'] ) { $h .= mxz_form( 'mxz_plus', $c, '+ 1', '', array( 'art' => 'a', 'zurueck' => home_url( add_query_arg( null, null ) ) ) ) . '<span class="mxz-pl" aria-hidden="true">+</span>'; }
		if ( 'tipp' !== $c['art'] && '' !== $url && ! $nurplus ) { $h .= '<span class="mxz-pl" aria-hidden="true">›</span>'; }
		$h .= '</div>';
	}
	return $h . '</div>';
}
function mxz_min_select( $leer = '', $sel = 0 ) {
	$o = '<select name="wert" required>' . ( '' !== $leer ? '<option value="">' . esc_html( $leer ) . '</option>' : '' );
	for ( $i = 1; $i <= 60; $i++ ) { $o .= '<option value="' . $i . '"' . ( $i === $sel ? ' selected' : '' ) . '>' . $i . ' Min.</option>'; }
	return $o . '</select>';
}
function mxz_nachtrag_html( $c ) {
	$z = $c['slug']; $art = $c['art']; $opt = '';
	for ( $i = 1; $i <= 14; $i++ ) { $t = strtotime( current_time( 'Y-m-d' ) . " -$i day" ); $opt .= '<option value="' . esc_attr( gmdate( 'Y-m-d', $t ) ) . '">' . ( 1 === $i ? 'Gestern' : esc_html( date_i18n( 'l, j. F', $t ) ) ) . '</option>'; }
	$f = '<form method="post" class="mxz-f mxz-zf mxz-nach" action="' . esc_url( mxz_post_url() ) . '"><input type="hidden" name="mxz_fe" value="1"><input type="hidden" name="action" value="mxz_nachtrag"><input type="hidden" name="z" value="' . esc_attr( $z ) . '">' . wp_nonce_field( 'mxz_plus', '_wpnonce', true, false )
		. '<label class="mxk-small">Für welchen Tag?</label><select name="tag">' . $opt . '</select>';
	if ( 'tagesmal' !== $art ) { $f .= '<label class="mxk-small">' . ( 'minuten' === $art ? 'Wie viele Minuten?' : 'Wie oft?' ) . '</label>' . ( 'minuten' === $art ? mxz_min_select( '', 10 ) : '<input type="number" name="wert" min="1" max="50" value="1" inputmode="numeric" required>' ); }
	if ( 'tipp' === $art && '' !== $c['knopf2'] ) { $f .= '<label class="mxk-small">Welche Art?</label><select name="art"><option value="a">' . esc_html( $c['knopf'] ) . '</option><option value="b">' . esc_html( $c['knopf2'] ) . '</option></select>'; }
	return '<div class="mxk-card"><details><summary><b>Von einem früheren Tag nachtragen</b></summary><p class="mxk-small">Du hast etwas vergessen einzutragen? Hier kannst du die letzten 14 Tage ergänzen.</p>' . $f . '<p><button class="mxk-btn mxk-btn2">Nachtragen</button></p></form></details></div>';
}
add_action( 'admin_post_mxz_nachtrag', function () {
	mxco_need_login(); mxz_pruefen(); global $wpdb; $uid = get_current_user_id(); $c = mxz_post_c();
	$tag = sanitize_text_field( wp_unslash( $_POST['tag'] ?? '' ) ); $heute = current_time( 'Y-m-d' );
	if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $tag ) || $tag >= $heute || $tag < gmdate( 'Y-m-d', strtotime( $heute . ' -14 day' ) ) ) { mxz_antwort( $uid, $c ); }
	$zeit = $tag . ' 12:00:00';
	if ( 'tagesmal' === $c['art'] ) {
		if ( ! $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . mxz_t() . " WHERE user_id=%d AND zaehler=%s AND tag=%s AND art='a' LIMIT 1", $uid, $c['slug'], $tag ) ) ) { $wpdb->insert( mxz_t(), array( 'user_id' => $uid, 'zaehler' => $c['slug'], 'tag' => $tag, 'zeit' => $zeit, 'art' => 'a', 'wert' => 1 ) ); }
	} elseif ( 'minuten' === $c['art'] ) {
		$wpdb->insert( mxz_t(), array( 'user_id' => $uid, 'zaehler' => $c['slug'], 'tag' => $tag, 'zeit' => $zeit, 'art' => 'a', 'wert' => max( 1, min( 240, (int) ( $_POST['wert'] ?? 0 ) ) ) ) );
	} else {
		$art = 'b' === ( $_POST['art'] ?? '' ) && '' !== $c['knopf2'] ? 'b' : 'a'; $n = max( 1, min( 50, (int) ( $_POST['wert'] ?? 1 ) ) );
		$vorh = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . mxz_t() . ' WHERE user_id=%d AND zaehler=%s AND tag=%s', $uid, $c['slug'], $tag ) );
		for ( $i = 0; $i < $n && $vorh + $i < 300; $i++ ) { $wpdb->insert( mxz_t(), array( 'user_id' => $uid, 'zaehler' => $c['slug'], 'tag' => $tag, 'zeit' => $zeit, 'art' => $art, 'wert' => 1 ) ); }
	}
	mxz_antwort( $uid, $c );
} );
function mxz_detail( $uid, $c, $kurz = false ) {
	$s = mxz_stand( $uid, $c ); $z = $c['slug']; $max = max( 1, max( $s['tage'] ) ); $art = $c['art'];
	$h = ( $kurz ? '' : mxz_css_js() ) . ( function_exists( 'mxa_start_url' ) || $kurz ? '' : '<p><a class="mxk-btn mxk-btn2 mxco-sm" href="' . esc_url( mxco_url( array( 'ansicht' => 'zaehler' ) ) ) . '">Alle Zähler</a></p>' ) . ( 'atem' === $z && function_exists( 'mxat_html' ) ? '<div class="mxk-card"><h3>Atemübungen mit dem Ball</h3><p>Wähle eine Übung. Die Minuten landen automatisch hier im Zähler.</p><p><a class="mxk-btn" href="' . esc_url( mxco_url( array( 'ansicht' => 'atmen' ) ) ) . '">Zu den Atemübungen</a></p></div>' : '' ) . '<div class="mxz" id="mxz-' . esc_attr( $z ) . '"><div class="mxk-card mxz-haupt"><p class="mxk-small">' . esc_html( $c['icon'] . ' ' . $c['titel'] ) . ' · heute</p>'
		. '<div class="mxz-zahl"><span data-mxz="' . esc_attr( $z ) . ':heute">' . esc_html( $s['heute_txt'] ) . '</span><small data-mxz="' . esc_attr( $z ) . ':klein"> ' . esc_html( $s['klein'] ) . '</small></div>';
	if ( $s['ziel'] > 0 && in_array( $art, array( 'tipp', 'minuten' ), true ) ) { $h .= '<div class="mxz-balken" data-mxzbar="' . esc_attr( $z ) . '"><span style="width:' . (int) $s['pct'] . '%"></span></div>'; }
	if ( 'minuten' === $art ) {
		$h .= '<form id="mxz-timer-form" class="mxz-f" method="post" action="' . esc_url( mxz_post_url() ) . '"><input type="hidden" name="mxz_fe" value="1"><input type="hidden" name="action" value="mxz_plus"><input type="hidden" name="z" value="' . esc_attr( $z ) . '"><input type="hidden" name="wert" value="0">' . wp_nonce_field( 'mxz_plus', '_wpnonce', true, false ) . '</form>'
			. '<h3 class="mxz-wl">Wähle, wie lange du meditieren möchtest</h3><div class="mxz-kach"><label class="mxz-k"><span class="mxz-kt">⏱ Wie lange</span><select id="mxz-dauer"><option value="0" selected>Offen – Zeit zählt hoch</option>' . implode( '', array_map( function ( $m ) { return '<option value="' . $m . '">' . $m . ' Min.</option>'; }, array( 5, 10, 15, 20, 30, 45, 60 ) ) ) . '</select></label><label class="mxz-k"><span class="mxz-kt">🔔 Erinnerungsgong</span><select id="mxz-gong"><option value="0">Ohne</option>' . implode( '', array_map( function ( $m ) { return '<option value="' . $m . '">alle ' . $m . ' Min.</option>'; }, range( 1, 10 ) ) ) . '</select></label><label class="mxz-k mxz-kw"><span class="mxz-kt">🎵 Klang</span><select id="mxz-klang"><option value="">Stille</option><option value="schale">Klangschale</option><option value="pad">Weicher Klangteppich</option><option value="regen">Regen</option><option value="meer">Meeresrauschen</option></select></label></div><p class="mxz-start"><button type="button" class="mxk-btn mxz-gross" data-mxztimer="1">Timer starten</button></p><p class="mxz-timer-out" id="mxz-timer-out"></p><p class="mxk-small mxz-gh">Bei „Offen“ läuft die Zeit hoch, bis du „Beenden und eintragen“ drückst. Der Erinnerungsgong erinnert dich sanft: Du meditierst gerade noch. Am Ende ertönt ein tieferer Schlussgong.</p><h3 class="mxz-wl mxz-nt">Oder Minuten für heute eintragen</h3><div class="mxz-min">';
		
		$h .= '</div><form method="post" class="mxz-f mxz-eig" action="' . esc_url( mxz_post_url() ) . '"><input type="hidden" name="mxz_fe" value="1"><input type="hidden" name="action" value="mxz_plus"><input type="hidden" name="z" value="' . esc_attr( $z ) . '">' . wp_nonce_field( 'mxz_plus', '_wpnonce', true, false ) . '' . mxz_min_select( 'Minuten wählen' ) . '<button class="mxk-btn mxk-btn2">Eintragen</button></form>';
	} elseif ( 'tagesmal' === $art ) {
		$h .= mxz_form( 'mxz_plus', $c, ( $s['heute'] ? 'Erledigt, nochmal tippen zum Zurücknehmen' : $c['knopf'] ), 'mxk-btn mxz-gross', array( 'art' => 'a' ) );
	} elseif ( 'dankbarkeit' === $z ) {
		$h .= mxz_form( 'mxz_plus', $c, '+ 1', 'mxk-btn mxz-gross', array( 'art' => 'a' ) );
		foreach ( array_values( array_filter( array_map( 'trim', preg_split( '/\r?\n/', (string) $c['hilfe'] ) ) ) ) as $zl ) { $h .= '<p class="mxz-erk">' . esc_html( $zl ) . '</p>'; }
		$h .= '<form method="post" class="mxz-f mxz-zf mxz-dank" action="' . esc_url( mxz_post_url() ) . '"><input type="hidden" name="mxz_fe" value="1"><input type="hidden" name="action" value="mxz_plus"><input type="hidden" name="z" value="' . esc_attr( $z ) . '"><input type="hidden" name="art" value="a">' . wp_nonce_field( 'mxz_plus', '_wpnonce', true, false )
			. '<textarea name="notiz" maxlength="400" rows="3" placeholder="Wofür bist du gerade dankbar?"></textarea><button class="mxk-btn mxz-gross">Festhalten</button></form>';
	} else {
		$h .= mxz_form( 'mxz_plus', $c, $c['knopf'], 'mxk-btn mxz-gross', array( 'art' => 'a' ) );
		if ( '' !== $c['knopf2'] ) { $h .= mxz_form( 'mxz_plus', $c, $c['knopf2'], 'mxk-btn mxk-btn2 mxz-zweit', array( 'art' => 'b' ) ); }
		if ( 'reality' === $z || ! empty( $c['knopf3'] ) ) { $h .= mxz_form( 'mxz_plus', $c, ! empty( $c['knopf3'] ) ? $c['knopf3'] : 'Gerade war ich im Programm', 'mxk-btn mxk-btn2 mxz-zweit', array( 'art' => 'c' ) ); }
	}
	$h .= '<p class="mxk-small mxz-meld" aria-live="polite" data-mxz="' . esc_attr( $z ) . ':sub">' . esc_html( $s['sub'] ) . '</p></div>';
if ( ! $kurz ) { 	if ( 'dankbarkeit' === $z ) { $h .= mxz_dank_liste_html( $uid ); } }
	if ( ! empty( $c['anker'] ) ) {
		$an = (string) get_user_meta( $uid, 'mxz_anker_' . $z, true );
		$h .= '<div class="mxk-card"><h3>Mein Anker</h3><p class="mxk-small">Ein Ort oder Moment, der in deinen Träumen oft vorkommt, zum Beispiel die Toilette. Immer dort machst du einen Reality Check.</p>'
			. '<form method="post" class="mxz-f mxz-zf mxz-eig" action="' . esc_url( mxz_post_url() ) . '"><input type="hidden" name="mxz_fe" value="1"><input type="hidden" name="action" value="mxz_anker"><input type="hidden" name="z" value="' . esc_attr( $z ) . '">' . wp_nonce_field( 'mxz_plus', '_wpnonce', true, false )
			. '<input type="text" name="anker" value="' . esc_attr( $an ) . '" maxlength="60" placeholder="z. B. Toilette, Spiegel, Türklinke"><button class="mxk-btn mxk-btn2">Speichern</button></form></div>';
	}
	$h .= mxz_gemeinsam( $c ); $vor = ''; if ( $kurz ) { $vor = $h; $h = ''; if ( ! empty( $GLOBALS['mxrx_aktiv'] ) && 'minuten' === $art ) { $vor = mxrx_med_spalten( $vor ); } } $h .= mxz_nachtrag_html( $c );
if ( ! $kurz ) { 	$h .= '<div class="mxz-stats">'; foreach ( mxz_stats_text( $c, $s ) as $i => $x ) { $h .= '<div class="mxk-card"><b' . ( 0 === $i ? ' data-mxz="' . esc_attr( $z ) . ':serie"' : ( 1 === $i ? ' data-mxz="' . esc_attr( $z ) . ':woche"' : ' data-mxz="' . esc_attr( $z ) . ':gesamt"' ) ) . '>' . (int) $x[0] . '</b><span>' . esc_html( $x[1] ) . '</span></div>'; } $h .= '</div>'; }
	if ( ! $kurz ) { $h .= mxz_erinnert( $uid, $c );
	$h .= '<div class="mxk-card"><h3>Die letzten 7 Tage</h3><div class="mxz-tage">';
	foreach ( $s['tage'] as $d => $n ) { $h .= '<div class="mxz-tag"><span class="mxz-sb"><i style="height:' . (int) round( 100 * $n / $max ) . '%"></i></span><b>' . (int) $n . '</b><small>' . esc_html( date_i18n( 'D', strtotime( $d ) ) ) . '</small></div>'; }
	$h .= '</div></div>'; }
	$opt = ''; foreach ( ! empty( $c['eigen'] ) ? array() : mxz_ziel_wahl( $c ) as $zz ) { $opt .= '<option value="' . $zz . '"' . selected( $s['ziel'], $zz, false ) . '>' . ( $zz ? $zz : 'Kein Ziel' ) . '</option>'; }
	$h .= '<div class="mxk-card mxz-fuss">' . '<span></span>' . ( 'tagesmal' === $art ? '' : mxz_form( 'mxz_zurueck', $c, 'Letzten Eintrag rückgängig', 'mxk-btn mxk-btn2 mxco-sm' ) ) . '</div>';
	if ( 'dankbarkeit' !== $z && '' !== trim( $c['hilfe'] ) ) { $zeilen = array_values( array_filter( array_map( 'trim', preg_split( '/\r?\n/', $c['hilfe'] ) ) ) ); $h .= '<div class="mxk-card"><details><summary><b>So geht das</b></summary>'; foreach ( $zeilen as $zl ) { $h .= '<p>' . esc_html( $zl ) . '</p>'; } $h .= '</details></div>'; }
	if ( $kurz ) { return $vor . '<details class="mxz-mehr"><summary style="display:block;text-align:center;margin:0 0 10px;padding:14px 12px;border-radius:14px;background:#c9a13b;color:#1b1533;font-weight:800;font-size:16px;cursor:pointer;box-shadow:0 2px 8px rgba(201,161,59,.35)">Mehr: nachtragen, Tagesziel, Anleitung</summary>' . $h . '</details></div>'; }
	return $h . '</div>';
}
function mxz_statistik_html( $uid ) {
	$liste = mxz_liste(); if ( ! $liste ) { return ''; }
	$h = mxz_css_js() . '<div class="mxk-card"><h3>Meine Übungen</h3><p class="mxk-small">Serie, Woche und Gesamt für jeden Zähler.</p></div>';
	foreach ( $liste as $c ) {
		$s = mxz_stand( $uid, $c ); $max = max( 1, max( $s['tage'] ) );
		$h .= '<div class="mxk-card"><h3>' . esc_html( $c['icon'] . ' ' . $c['titel'] ) . '</h3><div class="mxz-stats" style="margin-bottom:10px">';
		foreach ( mxz_stats_text( $c, $s ) as $x ) { $h .= '<div class="mxk-card"><b>' . (int) $x[0] . '</b><span>' . esc_html( $x[1] ) . '</span></div>'; }
		$h .= '</div><div class="mxz-tage">';
		foreach ( $s['tage'] as $d => $n ) { $h .= '<div class="mxz-tag"><span class="mxz-sb"><i style="height:' . (int) round( 100 * $n / $max ) . '%"></i></span><b>' . (int) $n . '</b><small>' . esc_html( date_i18n( 'D', strtotime( $d . ' 12:00:00' ) ) ) . '</small></div>'; }
		$h .= '</div>' . mxz_erinnert( $uid, $c ) . '</div>';
		if ( 'dankbarkeit' === $c['slug'] && empty( $GLOBALS['mxz_ohne_dank'] ) ) { $h .= mxz_dank_liste_html( $uid ); }
	}
	return $h;
}
// Zeit-Leiste (seit 1.839.0): Heute, 7 Tage, 30 Tage, Gesamt in einer schmalen Reihe, für Meditation, Atmen und Geführt
function mxz_min_text( $m ) { $m = max( 0, (int) $m ); return $m < 60 ? $m . ' Min.' : floor( $m / 60 ) . ':' . str_pad( (string) ( $m % 60 ), 2, '0', STR_PAD_LEFT ) . ' Std.'; }
function mxz_leiste_werte( $uid, $quelle ) {
	$heute = function_exists( 'mxco_heute' ) ? mxco_heute( $uid ) : current_time( 'Y-m-d' ); $t7 = gmdate( 'Y-m-d', strtotime( $heute . ' 12:00:00' ) - 6 * DAY_IN_SECONDS ); $t30 = gmdate( 'Y-m-d', strtotime( $heute . ' 12:00:00' ) - 29 * DAY_IN_SECONDS );
	$w = array( 'h' => 0, 'w' => 0, 'm' => 0, 'g' => 0 );
	if ( 'gefuehrt' === $quelle ) { $tage = get_user_meta( $uid, 'mxg_min', true ); $tage = is_array( $tage ) ? $tage : array(); }
	else { $tage = array(); global $wpdb; foreach ( (array) $wpdb->get_results( $wpdb->prepare( 'SELECT tag, SUM(wert) n FROM ' . mxz_t() . " WHERE user_id=%d AND zaehler=%s AND art='a' GROUP BY tag", $uid, $quelle ) ) as $r ) { $tage[ $r->tag ] = (int) $r->n; } }
	foreach ( $tage as $d => $n ) { $n = (int) $n; $w['g'] += $n; if ( $d >= $t30 && $d <= $heute ) { $w['m'] += $n; } if ( $d >= $t7 && $d <= $heute ) { $w['w'] += $n; } if ( $d === $heute ) { $w['h'] += $n; } }
	return $w;
}
function mxz_leiste_html( $uid, $quelle, $name ) {
	$w = mxz_leiste_werte( $uid, $quelle ); $c = '';
	foreach ( array( array( 'h', 'Heute' ), array( 'w', '7 Tage' ), array( 'm', '30 Tage' ), array( 'g', 'Gesamt' ) ) as $x ) { $c .= '<span><b>' . esc_html( mxz_min_text( $w[ $x[0] ] ) ) . '</b><small>' . esc_html( $x[1] ) . '</small></span>'; }
	return '<style>.mxz-lst{grid-column:1/-1;display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:6px;margin:0 0 12px}.mxz-lst>span{display:flex;flex-direction:column;align-items:center;justify-content:center;padding:6px 4px;border-radius:12px;background:color-mix(in srgb,var(--c,#2f8f6b) 10%,#fff);border:1px solid color-mix(in srgb,var(--c,#2f8f6b) 30%,#fff);text-align:center}.mxz-lst b{font-size:15px;line-height:1.2;color:#14112b!important;font-weight:800}.mxz-lst small{font-size:11.5px;line-height:1.2;color:#4a4566!important}@media(max-width:380px){.mxz-lst b{font-size:13.5px}}</style>'
		. '<div class="mxz-lst" role="group" aria-label="' . esc_attr( $name ) . '">' . $c . '</div>';
}
// Relax: Erklärkachel links, Bild-Karten rechts (Meditation, Hypnose, Geführt, Atmen und breit Ruhepol); der gewählte Bereich öffnet darunter im Rahmen seiner Farbe
function mxrx_bereiche() {
	return array(
		'meditation' => array( '🧘', 'Meditation', 'Mit Timer, die Zeit zählt mit', '#2f8f6b' ),
		'entspannen' => array( '🌀', 'Hypnose', 'Tiefenentspannung zum Hören', '#3a5bd0' ),
		'gefuehrt'   => array( '🎧', 'Geführt', 'Audios zum Zurücklehnen', '#b5483a' ),
		'atem'       => array( '🌬', 'Atmen', 'Atemball, BOLT, Wochenplan', '#0f7b8a' ),
		'stress'     => array( '🌿', 'Ruhepol', 'Dein Nervensystem-Reset', '#a8741a' ),
	);
}
function mxrx_szenen() {
	$sp = function ( $q ) { $o = ''; foreach ( $q as $a ) { $o .= '<path transform="translate(' . $a[0] . ' ' . $a[1] . ') scale(' . $a[2] . ')" d="M0-10 2.4-2.4 10 0 2.4 2.4 0 10-2.4 2.4-10 0-2.4-2.4z" fill="#fff" opacity="' . ( $a[3] ?? '.85' ) . '"/>'; } return $o; };
	$k = function () { return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 400 240" preserveAspectRatio="xMidYMid slice">'; };
	$o = array();
	$o['meditation'] = $k() . '<circle cx="200" cy="122" r="92" fill="#fff" opacity=".18"/><circle cx="200" cy="80" r="22" fill="#fff"/><path d="M162 196c0-44 14-82 38-82s38 38 38 82z" fill="#fff"/><path d="M120 200c26-22 60-26 80-10 20-16 54-12 80 10-30 10-60 12-80 4-20 8-50 6-80-4z" fill="#fff" opacity=".92"/>' . $sp( array( array( 80, 58, 1.1 ), array( 330, 66, .9 ), array( 338, 188, 1.1, '.8' ), array( 64, 182, .8, '.7' ) ) ) . '</svg>';
	$o['entspannen'] = $k() . '<circle cx="200" cy="120" r="94" fill="#fff" opacity=".16"/><path d="M200 120m0 0a8 8 0 0 1 16 0 20 20 0 0 1-40 0 34 34 0 0 1 68 0 48 48 0 0 1-96 0 62 62 0 0 1 124 0" fill="none" stroke="#fff" stroke-width="9" stroke-linecap="round"/>' . $sp( array( array( 66, 56, 1 ), array( 338, 62, 1.2 ), array( 342, 190, .9, '.8' ) ) ) . '</svg>';
	$o['gefuehrt'] = $k() . '<circle cx="200" cy="122" r="92" fill="#fff" opacity=".18"/><path d="M130 142v-18a70 70 0 0 1 140 0v18" fill="none" stroke="#fff" stroke-width="12" stroke-linecap="round"/><rect x="116" y="136" width="30" height="52" rx="14" fill="#fff"/><rect x="254" y="136" width="30" height="52" rx="14" fill="#fff"/><path d="M178 112q22 18 44 0M184 134q16 12 32 0" stroke="#fff" stroke-width="6" fill="none" stroke-linecap="round" opacity=".8"/>' . $sp( array( array( 76, 58, 1 ), array( 336, 60, 1.1 ), array( 342, 194, .9, '.8' ) ) ) . '</svg>';
	$o['atem'] = $k() . '<circle cx="200" cy="120" r="88" fill="#fff" opacity=".14"/><circle cx="200" cy="120" r="62" fill="#fff" opacity=".22"/><circle cx="200" cy="120" r="36" fill="#fff" opacity=".95"/><path d="M60 196q70-34 140-10t140 4" stroke="#fff" stroke-width="5" fill="none" opacity=".6" stroke-linecap="round"/><path d="M70 52q60-26 120 0" stroke="#fff" stroke-width="5" fill="none" opacity=".5" stroke-linecap="round"/>' . $sp( array( array( 330, 62, 1.1 ), array( 70, 150, .9, '.7' ), array( 344, 186, 1, '.8' ) ) ) . '</svg>';
	$o['stress'] = $k() . '<circle cx="110" cy="120" r="78" fill="#fff" opacity=".14"/><path d="M110 190c-34-30-44-70-14-108 18 22 46 40 14 108z" fill="#fff"/><path d="M110 190c34-30 44-70 14-108-18 22-46 40-14 108z" fill="#fff" opacity=".8"/><path d="M200 120q30-44 60 0t60 0t60 0" stroke="#fff" stroke-width="8" fill="none" stroke-linecap="round"/><path d="M210 160q30-30 60 0t60 0t40 0" stroke="#fff" stroke-width="5" fill="none" stroke-linecap="round" opacity=".6"/>' . $sp( array( array( 220, 56, 1 ), array( 350, 52, 1.1 ), array( 360, 190, .9, '.8' ) ) ) . '</svg>';
	return $o;
}
function mxrx_css() {
	static $f = false; if ( $f ) { return ''; } $f = true;
	$c = '<style>.mxrx{max-width:none;margin:0}.mxrx *{box-sizing:border-box}.mxrx-top{display:grid;grid-template-columns:minmax(0,1fr);gap:14px;margin:0 0 16px}'
	. '.mxrx .mxrx-in{padding:16px;border-radius:20px;background:linear-gradient(135deg,#150b3d,#2a1670 55%,#4b2fd0);box-shadow:0 6px 18px rgba(42,22,112,.18);color:#fff}.mxrx .mxrx-in h2{margin:0;font-size:24px;font-weight:800;line-height:1.15;color:#fff!important}.mxrx .mxrx-in .mxrx-sub{margin:3px 0 0;font-size:14.5px;color:#d9ccff;white-space:nowrap;overflow:hidden}.mxrx .mxrx-in .mxrx-ew{margin:0 0 4px;font-size:12px;font-weight:800;letter-spacing:.06em;text-transform:uppercase;color:#f7c86a}.mxrx .mxrx-in p.mxrx-tx{margin:0 0 12px;font-size:15.5px;line-height:1.55;color:#fff}'
	. '.mxrx .mxrx-ik{display:flex;align-items:center;justify-content:space-between;gap:10px;width:100%;margin:0 0 12px;padding:0;border:0;background:transparent;color:#fff!important;text-align:left;cursor:pointer;box-shadow:none}.mxrx .mxrx-in.zu .mxrx-ik{margin:0}.mxrx .mxrx-it{display:block;min-width:0;flex:1}.mxrx .mxrx-ie{flex:0 0 auto;display:flex;align-items:center;gap:6px;padding:7px 12px;border-radius:999px;background:rgba(255,255,255,.16);color:#fff;font-size:12.5px;font-weight:800}.mxrx .mxrx-ie i{font-style:normal;font-size:12px}.mxrx .mxrx-ib[hidden]{display:none}'
	. '.mxrx .mxrx-is{display:grid;gap:8px;margin:0}.mxrx .mxrx-is>div{display:flex;align-items:center;gap:12px;padding:9px 12px;border-radius:14px;background:rgba(255,255,255,.12)}.mxrx .mxrx-is i{flex:0 0 30px;height:30px;border-radius:50%;display:flex;align-items:center;justify-content:center;background:#f7c86a;color:#2a1670;font-style:normal;font-weight:800}.mxrx .mxrx-is b{display:block;font-size:15px;color:#fff}.mxrx .mxrx-is small{display:block;font-size:12.5px;color:#d9ccff}'
	. '.mxrx-g{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}.mxrx a.mxrx-pk{display:flex;flex-direction:column;padding:0;overflow:hidden;border:3px solid var(--c);border-radius:18px;background:color-mix(in srgb,var(--c) 7%,#fff);color:#14112b!important;text-decoration:none!important;position:relative;min-width:0}.mxrx a.mxrx-pk .mxrx-pi{display:block;min-height:78px;flex:1;background-color:var(--c)}.mxrx a.mxrx-pk b{display:block;padding:7px 10px 0;font-size:14.5px;font-weight:800;line-height:1.2}.mxrx a.mxrx-pk small{display:block;padding:1px 10px 9px;font-size:11.5px;line-height:1.3;color:#5d5878}.mxrx a.mxrx-pk.on{box-shadow:0 0 0 2px var(--c)}.mxrx a.mxrx-pk.on:after{content:"\\2713";position:absolute;right:8px;top:8px;width:24px;height:24px;border-radius:50%;background:#fff;color:var(--c);font-weight:800;display:flex;align-items:center;justify-content:center;font-size:14px}'
	. '.mxrx .mxrx-g>a.mxrx-wide{grid-column:1/-1;flex-direction:row;align-items:stretch}.mxrx a.mxrx-wide .mxrx-pi{flex:0 0 38%;min-height:70px}.mxrx a.mxrx-wide .mxrx-tt{flex:1;display:flex;flex-direction:column;justify-content:center;padding:6px 0}.mxrx a.mxrx-wide b{font-size:16px}'
	. '.mxrx .mxrx-p{margin:0 0 14px;border:3px solid var(--c);border-radius:20px;overflow:hidden;background:color-mix(in srgb,var(--c) 6%,#fff)}.mxrx .mxrx-p[hidden]{display:none}.mxrx .mxrx-ph{padding:11px 16px;background:var(--c);color:#fff;font-size:16px;font-weight:800}.mxrx .mxrx-pb{padding:14px}.mxrx .mxrx-pb>:first-child{margin-top:0}'
	. '@media(max-width:700px){.mxrx .mxrx-ie span{display:none}.mxrx .mxrx-ie{width:36px;height:36px;padding:0;justify-content:center}.mxrx .mxrx-ie i{font-size:15px}.mxrx .mxrx-in h2{font-size:clamp(18px,5.4vw,24px)}.mxrx .mxrx-in .mxrx-sub{font-size:min(13px,2.9vw)}.mxrx .mxrx-pb{padding:10px}}'
	. '@media(min-width:980px){.mxrx-top{grid-template-columns:minmax(0,5fr) minmax(0,7fr);align-items:stretch}.mxrx-g{gap:14px;grid-template-rows:repeat(2,1fr) auto}.mxrx a.mxrx-wide .mxrx-pi{min-height:84px}.mxrx a.mxrx-pk .mxrx-pi{min-height:96px}.mxrx .mxrx-ie{display:none!important}.mxrx .mxrx-ik{cursor:default}}';

	$c .= '.mxrx .mxrx-p .mxk-btn:not(.mxk-btn2){background:var(--c)!important;box-shadow:none!important;border-color:var(--c)!important;color:#fff!important}.mxrx .mxrx-p .mxk-btn.mxk-btn2{border:2px solid var(--c)!important;background:#fff!important;color:var(--c)!important;box-shadow:none!important}.mxrx .mxrx-pb .mxk-card{background:#fff;border:0;border-radius:16px;box-shadow:0 1px 3px rgba(20,17,43,.08)}.mxrx .mxrx-pb .mxk-card>h3,.mxrx .mxrx-pb .mxk-card>h3.mxz-wl{color:var(--c);font-size:17px;font-weight:800}.mxrx .mxrx-pb select{border-color:color-mix(in srgb,var(--c) 35%,#fff)}'
	. '.mxrx .mxz-mehr>summary{background:#fff!important;border:2px solid var(--c);color:var(--c)!important;box-shadow:none!important;border-radius:14px!important}.mxrx .mxz-haupt{padding:16px}.mxrx .mxz-cl,.mxrx .mxz-cr{display:contents}.mxrx .mxz-haupt{display:flex;flex-direction:column}.mxrx .mxz-wl:not(.mxz-nt),.mxrx .mxz-kach{order:1}.mxrx .mxz-start,.mxrx .mxz-timer-out,.mxrx .mxz-gh{order:2}.mxrx .mxz-nt,.mxrx .mxz-min,.mxrx .mxz-eig,.mxrx .mxz-meld{order:3}'
	. '.mxrx .mxrx-modi{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin:0 0 14px}.mxrx .mxrx-modi button{display:block;text-align:left;padding:12px 14px;border-radius:16px;border:3px solid color-mix(in srgb,var(--c) 35%,#fff);background:#fff;color:#14112b;cursor:pointer;font-family:inherit;box-shadow:none}.mxrx .mxrx-modi button b{display:block;font-size:16px;font-weight:800}.mxrx .mxrx-modi button small{display:block;font-size:12.5px;line-height:1.35;color:#5d5878;margin-top:2px}.mxrx .mxrx-modi button.on{border-color:var(--c);background:color-mix(in srgb,var(--c) 10%,#fff)}.mxrx .mxrx-hm .mxe-k.mxe-kw{display:none!important}.mxrx .mxe-chip input:checked+span{background:var(--c);border-color:var(--c)}.mxrx .mxe-chip span{border-color:color-mix(in srgb,var(--c) 40%,#fff)}'
	. '.mxrx [data-p=gefuehrt] .mxg-tipps{list-style:none;display:flex;flex-wrap:wrap;gap:8px;padding:0;margin:10px 0 0}.mxrx [data-p=gefuehrt] .mxg-tipps li{margin:0;padding:6px 12px;border-radius:999px;background:color-mix(in srgb,var(--c) 10%,#fff);font-size:13px}.mxrx [data-p=gefuehrt] .mxrx-pb>.mxk-card h3{margin:0 0 6px}'
	. '.mxrx #mxat-heute>h3{color:var(--c);margin:0 0 10px}.mxrx .mxat .mxk-card{margin-bottom:12px}'
	. '@media(min-width:980px){.mxrx .mxrx-p[data-p=meditation] .mxz-haupt{display:grid;grid-template-columns:minmax(0,5fr) minmax(0,7fr);column-gap:24px;align-items:stretch;padding:14px}.mxrx .mxz-cl{display:flex;flex-direction:column;justify-content:center;align-items:center;text-align:center;padding:20px;border-radius:16px;background:color-mix(in srgb,var(--c) 9%,#fff)}.mxrx .mxz-cl .mxz-zahl{font-size:1.25em}.mxrx .mxz-cl .mxz-gross{padding:15px 34px;font-size:17px}.mxrx .mxz-cr{display:block;padding:6px 0}.mxrx .mxz-cr .mxz-kach{grid-template-columns:1fr!important;display:grid;gap:8px}.mxrx .mxz-cr .mxz-wl{text-align:left;margin-top:0}.mxrx .mxz-cl .mxz-gh{text-align:center}'
	. '.mxrx .mxrx-p[data-p=atem] .mxat-bx{background:color-mix(in srgb,var(--c) 7%,#fff)!important;border-color:var(--c)!important;padding:10px 14px!important}.mxrx .mxrx-p[data-p=atem] .mxat-bx>b{color:var(--c)!important}.mxrx .mxrx-p[data-p=entspannen] .mxrx-pb{display:grid;grid-template-columns:minmax(0,5fr) minmax(0,7fr);gap:14px;align-items:start}.mxrx .mxrx-p[data-p=entspannen] .mxrx-pb>p.mxk-small{grid-column:1/-1;margin:0!important}.mxrx .mxrx-p[data-p=entspannen] .mxrx-pb>.mxk-card{margin:0}'
	. '.mxrx .mxrx-p[data-p=gefuehrt] .mxrx-pb{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:14px;align-items:stretch}.mxrx .mxrx-p[data-p=gefuehrt] .mxrx-pb>.mxk-card{margin:0}.mxrx .mxrx-p[data-p=gefuehrt] .mxrx-pb>.mxk-card{display:flex;flex-direction:column}.mxrx .mxrx-p[data-p=gefuehrt] audio{margin-top:auto}.mxrx .mxrx-p[data-p=gefuehrt] .mxrx-pb>.mxk-card:first-of-type{grid-column:1/-1}'
	. '.mxrx #mxat-heute{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px}.mxrx #mxat-heute>h3{grid-column:1/-1;margin:0}.mxrx #mxat-heute .mxat-hrow{flex-direction:column!important;align-items:flex-start!important;justify-content:space-between!important;gap:10px!important;margin:0!important;padding:12px 14px;border:2px solid color-mix(in srgb,var(--c) 28%,#fff);border-radius:14px;background:color-mix(in srgb,var(--c) 5%,#fff)}'
	. '.mxrx .mxat-wahl{display:block}.mxrx .mxat-t{display:flex;flex-direction:column}.mxrx .mxat-t .mxk-btn{margin-top:auto}.mxrx .mxat-tg{grid-template-columns:repeat(3,minmax(0,1fr))!important}}'
	. '@media(max-width:979px){.mxrx .mxrx-modi{grid-template-columns:1fr}}';
	$c .= '.mxrx .mxat-g>summary{display:none!important}.mxrx .mxat-wahl>.mxat-g{display:none}.mxrx .mxat-wahl>.mxat-g.mxrx-on{display:block}.mxrx .mxat-wahl>.mxat-g{padding:14px!important}.mxrx .mxrx-gk{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;margin:0 0 12px}.mxrx .mxrx-gt{display:flex;flex-direction:column;gap:2px;text-align:left;padding:12px 14px;border:3px solid;border-radius:16px;cursor:pointer;font-family:inherit;box-shadow:none}.mxrx .mxrx-gt b{font-size:15px;font-weight:800;line-height:1.2;color:inherit}.mxrx .mxrx-gt small{font-size:12.5px;line-height:1.3;color:#5d5878}.mxrx .mxrx-gt em{font-style:normal;font-size:12px;font-weight:700;margin-top:4px;color:#5d5878}.mxrx .mxrx-gt.on{box-shadow:inset 0 0 0 2px currentColor}'
	. '.mxrx #mxat-heute .mxat-hrow{border:0!important;background:color-mix(in srgb,var(--c) 9%,#fff)!important}.mxrx .mxat-bx{display:flex;flex-wrap:wrap;align-items:center;gap:8px 14px;border:0!important;background:#fff!important;box-shadow:0 1px 3px rgba(20,17,43,.08);padding:10px 14px!important}.mxrx .mxat-bx>b{color:var(--c)!important}.mxrx .mxat-bx>.mxat-chips{margin:0!important}.mxrx .mxat-bx>p.mxk-small{display:none}.mxrx .mxat-kt button{flex-direction:row!important;gap:8px;min-height:0!important;padding:10px 12px!important}'
	. '.mxrx [data-p=gefuehrt] .mxrx-pb>.mxk-card{padding:0 0 16px!important;overflow:hidden}.mxrx [data-p=gefuehrt] .mxrx-pb>.mxk-card>h3{background:var(--c);color:#fff!important;margin:0 0 12px!important;padding:10px 16px;font-size:16px}.mxrx [data-p=gefuehrt] .mxrx-pb>.mxk-card>:not(h3){margin-left:16px!important;margin-right:16px!important}.mxrx [data-p=gefuehrt] .mxrx-pb>.mxk-card>select,.mxrx [data-p=gefuehrt] .mxrx-pb>.mxk-card>audio{width:calc(100% - 32px)!important}.mxrx [data-p=gefuehrt] .mxrx-pb>.mxk-card>audio{margin-top:auto!important}'
	. '@media(min-width:980px){.mxrx .mxrx-gk{grid-template-columns:repeat(5,minmax(0,1fr))}.mxrx [data-p=gefuehrt] .mxrx-pb>.mxk-card:first-of-type{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);column-gap:8px;align-content:start}.mxrx [data-p=gefuehrt] .mxrx-pb>.mxk-card:first-of-type>h3{grid-column:1/-1}.mxrx [data-p=gefuehrt] .mxrx-pb>.mxk-card:first-of-type>:not(h3){align-self:start}.mxrx [data-p=gefuehrt] .mxrx-pb>.mxk-card:first-of-type>p:nth-of-type(1),.mxrx [data-p=gefuehrt] .mxrx-pb>.mxk-card:first-of-type>ul{grid-column:1}.mxrx [data-p=gefuehrt] .mxrx-pb>.mxk-card:first-of-type>p:nth-of-type(2),.mxrx [data-p=gefuehrt] .mxrx-pb>.mxk-card:first-of-type>select,.mxrx [data-p=gefuehrt] .mxrx-pb>.mxk-card:first-of-type>p:nth-of-type(3){grid-column:2}.mxrx [data-p=gefuehrt] .mxrx-pb>.mxk-card:first-of-type>p:nth-of-type(1){grid-row:2}.mxrx [data-p=gefuehrt] .mxrx-pb>.mxk-card:first-of-type>ul{grid-row:3}.mxrx [data-p=gefuehrt] .mxrx-pb>.mxk-card:first-of-type>p:nth-of-type(2){grid-row:2}.mxrx [data-p=gefuehrt] .mxrx-pb>.mxk-card:first-of-type>select{grid-row:3}.mxrx [data-p=gefuehrt] .mxrx-pb>.mxk-card:first-of-type>p:nth-of-type(3){grid-row:4}}';
	$c .= '.mxrx .mxrx-gt{padding:0;overflow:hidden;gap:0;border:3px solid var(--c);background:color-mix(in srgb,var(--c) 7%,#fff);color:#14112b}.mxrx .mxrx-gt .mxrx-gi{display:flex;align-items:center;justify-content:center;height:84px;background:linear-gradient(180deg,color-mix(in srgb,var(--c) 45%,#fff),var(--c))}.mxrx .mxrx-gt .mxrx-gi i{font-style:normal;font-size:32px;width:58px;height:58px;border-radius:50%;background:rgba(255,255,255,.35);display:flex;align-items:center;justify-content:center}.mxrx .mxrx-gt b{padding:8px 10px 0;color:#14112b}.mxrx .mxrx-gt small{padding:1px 10px 0}.mxrx .mxrx-gt em{padding:3px 10px 9px;margin:0}.mxrx .mxrx-gt.on{box-shadow:0 0 0 2px var(--c)}'
	. '.mxrx #mxat-heute{background:transparent!important;box-shadow:none!important;border:0!important;padding:0!important}.mxrx #mxat-heute>h3{font-size:15px}.mxrx #mxat-heute .mxat-hrow{font-size:15px}.mxrx #mxat-heute .mxk-btn{padding:8px 16px!important;min-height:0!important;font-size:14px!important}.mxrx .mxat-bx{background:color-mix(in srgb,var(--c) 9%,#fff)!important;box-shadow:none!important;font-size:15px}.mxrx .mxat-bx>b{font-size:15px}.mxrx .mxat-kt button{background:color-mix(in srgb,var(--c) 9%,#fff)!important;border:0!important;border-radius:14px!important;font-size:14px}';
	$c .= '.mxrx .mxrx-ak{display:grid;gap:12px;margin:0 0 12px;padding:14px;border:3px solid var(--c);border-radius:18px;background:color-mix(in srgb,var(--c) 6%,#fff)}.mxrx .mxrx-ak #mxat-heute{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px;background:transparent!important}.mxrx .mxrx-ak #mxat-heute>h3{grid-column:1/-1;margin:0}.mxrx .mxrx-ak #mxat-heute .mxat-hrow{background:#fff!important;padding:10px 12px;border-radius:14px;flex-direction:row!important;flex-wrap:wrap;align-items:center!important;justify-content:space-between!important;gap:6px 10px!important;font-size:14.5px}.mxrx .mxrx-ak .mxrx-ak2{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px 16px;padding-top:12px;border-top:1px solid color-mix(in srgb,var(--c) 22%,#fff)}.mxrx .mxrx-ak .mxat-bx{background:transparent!important;box-shadow:none!important;padding:0!important;margin:0!important;flex:1 1 360px}.mxrx .mxrx-ak .mxat-bx>b{font-size:14.5px}.mxrx .mxrx-ak .mxat-kt{display:flex;gap:8px;margin:0!important;flex:0 0 auto}.mxrx .mxrx-ak .mxat-kt button{background:#fff!important;flex:0 0 auto;width:auto!important}@media(max-width:700px){.mxrx .mxrx-ak #mxat-heute{grid-template-columns:1fr}.mxrx .mxrx-ak .mxat-kt{width:100%}.mxrx .mxrx-ak .mxat-kt button{flex:1 1 0}html body .mxrx .mxrx-ak{gap:6px;padding:10px}.mxrx .mxrx-ak #mxat-heute{gap:6px}.mxrx .mxrx-ak #mxat-heute>h3{font-size:14px;margin:0 0 2px}.mxrx .mxrx-ak #mxat-heute .mxat-hrow{flex-direction:row!important;flex-wrap:nowrap!important;align-items:center!important;justify-content:space-between!important;gap:8px!important;margin:0!important;padding:6px 6px 6px 10px;font-size:13.5px;line-height:1.25}.mxrx .mxrx-ak #mxat-heute .mxat-hrow>span{flex:1 1 auto;min-width:0}.mxrx .mxrx-ak #mxat-heute .mxat-hrow .mxk-btn{flex:none;width:auto!important;margin:0!important;padding:6px 12px!important;min-height:0!important;font-size:13px!important}.mxrx .mxrx-ak .mxrx-ak2{padding-top:6px;gap:6px}.mxrx .mxrx-ak .mxat-kt{gap:6px}.mxrx .mxrx-ak .mxat-kt button{padding:6px 8px!important;font-size:13px!important;line-height:1.2}.mxrx .mxrx-ak .mxat-kt button img,.mxrx .mxrx-ak .mxat-kt button svg{width:22px!important;height:22px!important}}';
	foreach ( mxrx_szenen() as $k => $svg ) { $c .= '.mxrx a.mxrx-pk.k-' . $k . ' .mxrx-pi{background-image:url("data:image/svg+xml,' . rawurlencode( $svg ) . '"),linear-gradient(180deg,color-mix(in srgb,var(--c) 45%,#fff),var(--c));background-size:auto 100%,cover;background-repeat:no-repeat,no-repeat;background-position:center,center}'; }
	return $c . '</style>';
}
// Kommt man mit ?z=... (z. B. Ruhepol aus dem Mentor Portal), springt die Seite direkt zum geöffneten Bereich
function mxrx_gehzu( $z ) {
	$z = sanitize_key( (string) $z ); if ( '' === $z ) { return ''; }
	return '<script>(function(){var z=' . wp_json_encode( $z ) . ';if(!/[?&]z=/.test(location.search))return;function go(){var p=document.getElementById("mxrx-p-"+z);if(!p||p.hidden)return;p.style.scrollMarginTop="96px";try{p.scrollIntoView({behavior:"auto",block:"start"})}catch(e){}}function st(){setTimeout(go,150);setTimeout(go,800)}if(document.readyState==="complete")st();else addEventListener("load",st)})();</script>';
}
function mxrx_html( $tabs, $in, $z ) {
	$bs = mxrx_bereiche(); $g = '<div class="mxrx-g" id="mxrx-g">'; $pn = '';
	foreach ( $bs as $k => $b ) {
		if ( ! isset( $tabs[ $k ] ) ) { continue; }
		$auf = $k === $z; $breit = 'stress' === $k;
		$g .= '<a class="mxrx-pk k-' . esc_attr( $k ) . ( $breit ? ' mxrx-wide' : '' ) . ( $auf ? ' on' : '' ) . '" data-p="' . esc_attr( $k ) . '" style="--c:' . esc_attr( $b[3] ) . '" href="' . esc_url( mxco_url( array( 'ansicht' => 'zaehler', 'z' => $k ) ) ) . '"><span class="mxrx-pi"></span>' . ( 'gefuehrt' === $k && function_exists( 'mxz_gefuehrt_neu_zahl' ) && mxz_gefuehrt_neu_zahl() > 0 ? '<em class="mxrx-neu">+' . (int) mxz_gefuehrt_neu_zahl() . ' Neu</em>' : '' )
			. ( $breit ? '<span class="mxrx-tt"><b>' . esc_html( $b[1] ) . '</b><small>' . esc_html( $b[2] ) . '</small></span>' : '<b>' . esc_html( $b[1] ) . '</b><small>' . esc_html( $b[2] ) . '</small>' ) . '</a>';
		$pn .= '<div class="mxrx-p mxz-pane" id="mxrx-p-' . esc_attr( $k ) . '" data-p="' . esc_attr( $k ) . '"' . ( $auf ? '' : ' hidden' ) . ' style="--c:' . esc_attr( $b[3] ) . '"><div class="mxrx-ph">' . $b[0] . ' ' . esc_html( $b[1] ) . '</div><div class="mxrx-pb">' . ( $in[ $k ] ?? '' ) . '</div></div>';
	}
	$g .= '</div>';
	$st = '';
	foreach ( array( array( '1', 'Übung wählen', 'Meditation, Hypnose, Geführt, Atmen oder Ruhepol' ), array( '2', 'Zur Ruhe kommen', 'Schon ein paar Minuten am Tag wirken' ), array( '3', 'Zeit zählt mit', 'Deine Übungszeit siehst du unten bei Mein Fortschritt' ) ) as $x ) { $st .= '<div><i>' . $x[0] . '</i><span><b>' . $x[1] . '</b><small>' . $x[2] . '</small></span></div>'; }
	return mxrx_css() . mxrx_gehzu( $z ) . '<div class="mxrx" id="mxrx"><div class="mxrx-top"><div class="mxrx-in" id="mxrx-in"><button type="button" class="mxrx-ik" aria-expanded="true"><span class="mxrx-it"><h2>🌬 Relax</h2><p class="mxrx-sub">Zur Ruhe kommen und regenerieren.</p></span><span class="mxrx-ie"><i>▲</i><span>Zuklappen</span></span></button>'
		. '<div class="mxrx-ib"><p class="mxrx-ew">Worum geht es hier?</p><p class="mxrx-tx">Hier fährst du dein Nervensystem herunter und lässt Körper und Kopf regenerieren, mit Meditation, Hypnose, geführten Audios, Atemübungen und dem Ruhepol-Programm.</p><div class="mxrx-is">' . $st . '</div></div></div>' . $g . '</div>' . $pn . ( function_exists( 'mxfn_ek' ) ? mxfn_ek( get_current_user_id(), 'relax', '', 'mxrx-fo' ) : '' ) . '</div>'
		. '<script>(function(){var r=document.getElementById("mxrx-in"),g=document.getElementById("mxrx-g"),m=document.getElementById("mxrx");if(!r||!g||!m)return;var k=r.querySelector(".mxrx-ik"),b=r.querySelector(".mxrx-ib"),e=r.querySelector(".mxrx-ie");var dk=function(){return !!(window.matchMedia&&window.matchMedia("(min-width:980px)").matches)};var set=function(zu){b.hidden=zu;r.classList.toggle("zu",zu);k.setAttribute("aria-expanded",zu?"false":"true");e.innerHTML=zu?"<i>▼</i><span>Aufklappen</span>":"<i>▲</i><span>Zuklappen</span>"};var z=0;try{z=localStorage.getItem("mxrx_zu")==="1"?1:0}catch(x){}if(!dk()&&z)set(true);k.onclick=function(){if(dk())return;var zu=!b.hidden;set(zu);try{localStorage.setItem("mxrx_zu",zu?"1":"0")}catch(x){}};'
		. '(function(){var pn=document.getElementById("mxrx-p-entspannen");if(!pn)return;var sel=pn.querySelector("select[name=modus]"),kach=pn.querySelector(".mxe-kach");if(!sel||!kach)return;var sub={abend:"Dunkel und langsam, mit Ausblenden. Du schläfst mit deinem Satz ein.",tag:"Hell und kurz, mit der Frage Träume ich? Ein bewusster Moment im Alltag."};var w=document.createElement("div");w.className="mxrx-modi";Array.prototype.forEach.call(sel.options,function(o){var b=document.createElement("button");b.type="button";b.setAttribute("data-v",o.value);var t=o.text,i=t.indexOf(" ");b.innerHTML="<b>"+t+"</b><small>"+(sub[o.value]||"")+"</small>";b.onclick=function(){sel.value=o.value;sel.dispatchEvent(new Event("change",{bubbles:true}));sync()};w.appendChild(b)});function sync(){Array.prototype.forEach.call(w.children,function(b){b.classList.toggle("on",b.getAttribute("data-v")===sel.value)})}sync();kach.parentNode.insertBefore(w,kach);pn.classList.add("mxrx-hm");var c1=pn.querySelector(".mxrx-pb>.mxk-card");if(c1){var ps=c1.querySelectorAll("p");if(ps[1])ps[1].hidden=true;if(ps[2])ps[2].hidden=true}})();(function(){var pn=document.getElementById("mxrx-p-atem");if(!pn)return;var h=pn.querySelector("#mxat-heute"),kt0=pn.querySelector(".mxat-kt"),an=h||kt0;if(!an)return;var par=an.parentNode,bx=par.querySelector(":scope>.mxat-bx"),kt=par.querySelector(":scope>.mxat-kt"),ak=document.createElement("div"),r2=document.createElement("div");ak.className="mxrx-ak";r2.className="mxrx-ak2";par.insertBefore(ak,an);if(h)ak.appendChild(h);if(bx)r2.appendChild(bx);if(kt)r2.appendChild(kt);if(bx||kt)ak.appendChild(r2)})();(function(){var pn=document.getElementById("mxrx-p-atem");if(!pn)return;var w=pn.querySelector(".mxat-wahl");if(!w)return;var gs=Array.prototype.slice.call(w.children).filter(function(x){return x.classList.contains("mxat-g")});if(!gs.length)return;var row=document.createElement("div");row.className="mxrx-gk";gs.forEach(function(g){var s=g.querySelector("summary"),b=s?s.querySelector("b"):null,sm=s?s.querySelector("small"):null,n=g.querySelectorAll(".mxat-t").length,t=document.createElement("button");t.type="button";t.className="mxrx-gt";var tx=b?b.textContent.trim():"",sp=tx.indexOf(" "),ic=sp>0?tx.slice(0,sp):"",ti=sp>0?tx.slice(sp+1):tx;t.style.setProperty("--c",(s&&s.style.color)||"#0f7b8a");t.innerHTML="<span class=\"mxrx-gi\"><i>"+ic+"</i></span><b>"+ti+"</b><small>"+(sm?sm.textContent:"")+"</small><em>"+n+" Übungen</em>";t.onclick=function(){var an=!g.classList.contains("mxrx-on");gs.forEach(function(x){x.classList.remove("mxrx-on")});Array.prototype.forEach.call(row.children,function(x){x.classList.remove("on")});if(an){g.classList.add("mxrx-on");t.classList.add("on")}};row.appendChild(t)});w.parentNode.insertBefore(row,w);row.firstChild.click()})();g.addEventListener("click",function(ev){var a=ev.target.closest("a[data-p]");if(!a||ev.metaKey||ev.ctrlKey)return;ev.preventDefault();var p=a.getAttribute("data-p"),on=a.classList.contains("on");g.querySelectorAll("a").forEach(function(x){x.classList.remove("on")});m.querySelectorAll(".mxrx-p").forEach(function(x){x.hidden=true});if(!on){a.classList.add("on");var q=document.getElementById("mxrx-p-"+p);if(q){q.hidden=false;q.scrollIntoView({behavior:"smooth",block:"nearest"})}}})})();</script>';
}
// Meditation in Relax: links Zeit und Timer, rechts Einstellungen und Eintragen (am Handy bleibt die alte Reihenfolge)
function mxrx_med_spalten( $x ) {
	$m0 = '<div class="mxk-card mxz-haupt">'; $p0 = strpos( $x, $m0 ); $a1 = strpos( $x, '<form id="mxz-timer-form"' ); $a2 = strpos( $x, '<h3 class="mxz-wl">' ); $a3 = strpos( $x, '<p class="mxz-start">' ); $a4 = strpos( $x, '<h3 class="mxz-wl mxz-nt">' ); $a5 = strpos( $x, '<p class="mxk-small mxz-meld"' );
	if ( false === $p0 || false === $a1 || false === $a2 || false === $a3 || false === $a4 || false === $a5 || ! ( $a1 < $a2 && $a2 < $a3 && $a3 < $a4 && $a4 < $a5 ) ) { return $x; }
	$e = strpos( $x, '</p>', $a5 ); if ( false === $e ) { return $x; } $e += 4; $b = $p0 + strlen( $m0 );
	return substr( $x, 0, $b ) . '<div class="mxz-cl">' . substr( $x, $b, $a1 - $b ) . substr( $x, $a1, $a2 - $a1 ) . substr( $x, $a3, $a4 - $a3 ) . '</div><div class="mxz-cr">' . substr( $x, $a2, $a3 - $a2 ) . substr( $x, $a4, $e - $a4 ) . '</div>' . substr( $x, $e );
}
function mxz_uebersicht( $uid ) {
	$liste = array_intersect_key( mxz_liste(), array( 'meditation' => 1 ) ); if ( ! $liste ) { return '<div class="mxk-card"><p>Es sind gerade keine Zähler aktiv.</p></div>'; }
	$z = isset( $_GET['z'] ) ? sanitize_key( wp_unslash( $_GET['z'] ) ) : 'meditation';
	$tabs = array( 'meditation' => '🧘 Meditation' );
	if ( function_exists( 'mxnl_entspannen_html' ) ) { $tabs['entspannen'] = '🌀 Hypnose'; }
	if ( function_exists( 'mxz_gefuehrt_html' ) && mxz_gefuehrt_liste() ) { $tabs['gefuehrt'] = '🎧 Geführt'; }
	if ( function_exists( 'mxat_html' ) ) { $tabs['atem'] = '🌬 Atmen'; }
	if ( function_exists( 'mxst_sichtbar' ) && mxst_sichtbar() ) { $tabs['stress'] = '🧘 Ruhepol'; }
	if ( ! isset( $tabs[ $z ] ) ) { $z = 'meditation'; }
	$GLOBALS['mxrx_aktiv'] = 1; $in = array( 'meditation' => mxz_leiste_html( $uid, 'meditation', 'Meditationszeit in Minuten' ) . mxz_detail( $uid, $liste['meditation'], true ) ); unset( $GLOBALS['mxrx_aktiv'] );
	if ( isset( $tabs['entspannen'] ) ) { $in['entspannen'] = '<p class="mxk-small" style="margin:0 0 10px">Die Zeit, die du hier entspannst (ab einer Minute), zählt auch zu deiner Meditationszeit.</p>' . mxnl_entspannen_html(); }
	if ( isset( $tabs['gefuehrt'] ) ) { $in['gefuehrt'] = mxz_leiste_html( $uid, 'gefuehrt', 'Hörzeit der geführten Meditationen' ) . mxz_gefuehrt_html(); }
	if ( isset( $tabs['atem'] ) ) { $in['atem'] = mxz_leiste_html( $uid, 'atem', 'Atemzeit in Minuten' ) . mxat_html( $uid ); }
	if ( isset( $tabs['stress'] ) ) { $in['stress'] = mxst_html( $uid ) . ( function_exists( 'mxfn_ek' ) ? mxfn_ek( $uid, 'ruhepol' ) : '' ); } // Ruhepol: die Auswertung aus Mein Fortschritt öffnet hier als Karte
	return mxz_css_js() . mxrx_html( $tabs, $in, $z ) . ( function_exists( 'mxem_karte' ) ? mxem_karte( 'relax' ) : '' );
}
// ---------------------------------------------------------------------------
// Geführte Meditationen (Audio, einmal gesprochen und als Datei im Plugin). Die Hörzeit zählt zur Meditationszeit.
// Neue Meditation = ein Eintrag hier + die Datei unter data/meditation/
// ---------------------------------------------------------------------------
function mxz_gefuehrt_liste() {
	$l = array(
		'koerperreise' => array( 'titel' => 'Körperreise zur Tiefenentspannung', 'bild' => 'img/relax/koerperreise.jpg', 'min' => 10, 'datei' => 'data/meditation/koerperreise.mp3', 'text' => 'Du wanderst mit deiner Aufmerksamkeit langsam durch deinen ganzen Körper, von den Füßen bis zum Gesicht, und lässt dabei Stück für Stück los. Am Ende zählst du dich in eine tiefe Ruhe hinein. Gut vor dem Einschlafen oder als Pause mitten am Tag.' ),
		'klartraum' => array( 'titel' => 'Einschlafmeditation für Klarträume', 'bild' => 'img/relax/klartraum.jpg', 'min' => 14, 'datei' => 'data/meditation/klartraum-1.mp3', 'teile' => array( 'data/meditation/klartraum-1.mp3', 'data/meditation/klartraum-2.mp3', 'data/meditation/klartraum-3.mp3' ), 'text' => 'Du entspannst deinen Körper, sinkst in den Zustand zwischen Wachen und Schlafen und nimmst dort Suggestionen auf, die dich im Traum erkennen lassen, dass du träumst. Den Suggestions-Teil (Teil 2) kannst du mehrmals hintereinander hören. Gedacht zum Einschlafen.' ),
	);
	// Drei kurze gesprochene Meditationen aus Ruhepol sind für alle frei (jeweils kurz und lang)
	if ( ! function_exists( 'mxsb_meditationen' ) && defined( 'MXC_DIR' ) && file_exists( MXC_DIR . 'data/stress-meditation.php' ) ) { require_once MXC_DIR . 'data/stress-meditation.php'; }
	if ( function_exists( 'mxsb_meditationen' ) ) {
		foreach ( mxsb_meditationen() as $k => $x ) {
			if ( ! empty( $x['frei'] ) ) { $l[ 'rp_' . $k ] = array( 'titel' => $x['titel'], 'min' => (int) $x['k'], 'min_l' => (int) $x['l'], 'datei' => mxsb_gm_datei( $k, 'k' ), 'lang' => mxsb_gm_datei( $k, 'l' ), 'text' => $x['text'], 'bild' => 'img/ruhepol/u_gm_' . $k . '.jpg', 'neu' => '2026-11-18' ); }
		}
	}
	$GLOBALS['mxz_gl_fehlt'] = array();
	if ( ! function_exists( 'mxsb_meditationen' ) ) { $GLOBALS['mxz_gl_fehlt'][] = 'Ruhepol-Daten nicht geladen'; }
	foreach ( $l as $k => $x ) { if ( ! defined( 'MXC_DIR' ) || ! file_exists( MXC_DIR . $x['datei'] ) ) { $GLOBALS['mxz_gl_fehlt'][] = $k . ': ' . $x['datei']; unset( $l[ $k ] ); } }
	return $l;
}
// Neu-Kennzeichen: 3 Wochen ab dem Datum im Eintrag
function mxz_gefuehrt_neu( $x ) {
	$d = (string) ( $x['neu'] ?? '' );
	return '' !== $d && time() - (int) strtotime( $d ) < 21 * DAY_IN_SECONDS;
}
function mxz_gefuehrt_neu_zahl() {
	$n = 0; foreach ( mxz_gefuehrt_liste() as $x ) { if ( mxz_gefuehrt_neu( $x ) ) { $n++; } }
	return $n;
}
function mxz_gefuehrt_html() {
	$liste = mxz_gefuehrt_liste(); if ( ! $liste ) { return ''; }
	$feld = 'width:100%;min-height:46px;border-radius:12px;border:1px solid #cfc8f0;padding:8px 10px;font-size:16px;background:#fff;color:#14112b';
	// Kacheln: Bild, Titel, Dauer. Ein Tipp öffnet die Karte mit dem Player.
	$h = '<style>.mxg-a{display:block;width:100%;margin:10px 0 4px;height:48px}.mxg-tipps{margin:8px 0 0;padding-left:20px}.mxg-tipps li{margin:3px 0}'
		. '.mxg-g{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;margin:0}.mxg-g button.mxg-k{position:relative;display:flex;flex-direction:column;padding:0;margin:0;overflow:hidden;border:3px solid var(--c,#b5483a);border-radius:18px;background:#fff;color:#14112b;text-align:left;cursor:pointer;box-shadow:none;min-width:0;font:inherit}'
		. '.mxg-k .mxg-bi{display:flex;align-items:center;justify-content:center;width:100%;aspect-ratio:4/3;background:var(--c,#b5483a) center/cover no-repeat;font-size:40px}.mxg-k b{display:block;padding:8px 10px 0;font-size:14.5px;font-weight:800;line-height:1.25;color:#14112b}.mxg-k small{display:block;padding:2px 10px 10px;margin-top:auto;font-size:12px;color:#5d5878}'
		. '.mxg-k em,.mxrx a.mxrx-pk em.mxrx-neu{position:absolute;left:8px;top:8px;padding:3px 9px;border-radius:999px;background:#f7c86a;color:#2a1670;font-style:normal;font-size:11.5px;font-weight:800;line-height:1.3;box-shadow:0 1px 4px rgba(0,0,0,.25)}'
		. '.mxg-ov{position:fixed;top:0;left:0;right:0;bottom:0;z-index:999999;display:flex;align-items:flex-end;justify-content:center;background:rgba(20,12,60,.6)}.mxg-ov[hidden]{display:none!important}.mxg-kt{box-sizing:border-box;position:relative;display:flex;flex-direction:column;width:100%;max-width:560px;max-height:calc(100% - 14px);overflow:hidden;background:#f3ecdc;border-radius:22px 22px 0 0}.mxg-bgz{position:absolute;top:0;left:0;right:0;bottom:0}.mxg-ks{flex:1 1 auto;min-height:0;overflow-y:auto;-webkit-overflow-scrolling:touch;background:#f3ecdc;padding-bottom:calc(24px + env(safe-area-inset-bottom))}.mxg-kh{flex:none}'
		. '.mxg-kh{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:12px 16px;background:var(--c,#b5483a);color:#fff;font-size:16px;font-weight:800;position:sticky;top:0;z-index:2}.mxg-kh button{flex:0 0 auto;width:36px;height:36px;padding:0;border:0;border-radius:50%;background:rgba(255,255,255,.22);color:#fff;font-size:18px;font-weight:800;cursor:pointer;box-shadow:none}'
		. '.mxg-kbild{width:100%;height:150px;background:var(--c,#b5483a) center/cover no-repeat}.mxg-kb{padding:14px 16px 4px}.mxg-kb .mxk-card{margin:0 0 12px;padding:0;background:transparent!important;box-shadow:none!important;border:0}.mxg-kb .mxk-card[hidden]{display:none}.mxg-kb .mxk-card>h3{margin:0 0 6px}.mxg-kb details{margin:0 0 10px;border-top:1px solid #ece8f8;padding-top:10px}.mxg-kb summary{font-weight:800;cursor:pointer;color:#14112b}.mxg-zu{display:block;width:100%;min-height:48px;margin:6px 0 0;border:0;border-radius:999px;background:#f0ebff;color:#4b2fd0;font-size:16px;font-weight:800;cursor:pointer}'
		. '.mxme-ov[hidden]{display:none!important}.mxme-ov{position:fixed;top:0;left:0;right:0;bottom:0;z-index:2147482000;display:flex;align-items:flex-end;justify-content:center}.mxme-bg{position:absolute;top:0;left:0;right:0;bottom:0;background:rgba(10,7,30,.6)}.mxme-sh{position:relative;display:flex;flex-direction:column;width:100%;max-width:760px;max-height:calc(100% - 14px);border-radius:22px 22px 0 0;overflow:hidden;background:#fff;color:#14112b;font-size:15px;line-height:1.45}.mxme-sh *{box-sizing:border-box}.mxme-kh{display:flex;align-items:center;gap:8px;padding:10px 12px;background:#b5483a;color:#fff}.mxme-kh b{flex:1;min-width:0;font-size:16.5px;line-height:1.2;color:#fff}.mxme-sh button.mxme-x{flex:none;display:grid;place-items:center;width:40px;height:40px;margin:0;padding:0;border:0;border-radius:50%;background:rgba(255,255,255,.2);color:#fff;font-size:22px;line-height:1;cursor:pointer}.mxme-kb{flex:1;overflow:auto;padding:14px 14px calc(env(safe-area-inset-bottom,0px) + 28px);-webkit-overflow-scrolling:touch}html.mxme-lock,html.mxme-lock body{overflow:hidden!important}.mxme-ov .mxg-kbild{width:100%;height:150px;margin:0 0 12px;border-radius:14px;background:#b5483a center/cover no-repeat}.mxme-ov .mxk-card{margin:0 0 12px;padding:0;background:transparent;border:0;box-shadow:none}.mxme-ov .mxk-card[hidden]{display:none}.mxme-ov details{margin:0 0 10px;border-top:1px solid #d9cba3;padding-top:10px}.mxme-ov summary{font-weight:800;cursor:pointer}html body .mxme-ov .mxg-zu{display:block;width:100%;min-height:48px;margin:10px 0 0;border:0;border-radius:999px;background:#d9cba3!important;color:#14112b!important;font-size:16px;font-weight:800}html body .mxme-ov audio{display:block;width:100%;height:48px;margin:10px 0 4px}html body .mxme-ov select{width:100%;background:#fff!important;color:#14112b!important}@media(min-width:700px){.mxme-ov{align-items:center}.mxme-sh{border-radius:22px;max-width:560px}}html body .mxg-ov{background:rgba(8,6,24,.78)!important;-webkit-backdrop-filter:none!important;backdrop-filter:none!important}html body .mxg-ov .mxg-kt{background:#f3ecdc!important;color:#14112b!important;opacity:1!important;display:flex!important;flex-direction:column!important;overflow:hidden!important;-webkit-backdrop-filter:none!important;backdrop-filter:none!important}html body .mxg-ov .mxg-ks{background:#f3ecdc!important}html body .mxg-ov .mxg-kb,html body .mxg-ov .mxg-kb p,html body .mxg-ov .mxg-kb li,html body .mxg-ov .mxg-kb b,html body .mxg-ov .mxg-kb summary,html body .mxg-ov .mxg-kb h3{color:#14112b!important;text-shadow:none!important}html body .mxg-ov .mxg-kb .mxk-small{color:#5d5878!important}html body .mxg-ov .mxg-kb select{background:#fff!important;color:#14112b!important;border:1px solid #c9bfa6!important}html body .mxg-ov .mxg-kh{background:var(--c,#b5483a)!important;color:#fff!important}html body .mxg-ov .mxg-zu{background:#e4d8bb!important;color:#14112b!important}html body .mxg-ov audio{display:block;width:100%!important;height:48px;margin:10px 0 4px!important;border-radius:12px;background:#f1f3f4}@media(min-width:700px){.mxg-g{grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:14px}.mxg-ov{align-items:center}.mxg-kt{border-radius:22px;padding-bottom:16px}}</style>'
		. '<div class="mxg-w" style="grid-column:1/-1"><p style="margin:0 0 12px">Eine ruhige Stimme führt dich durch die Übung. Tippe eine Kachel an und lehn dich zurück. Die Hörzeit zählt zu deiner Meditationszeit.</p>';
	$g = ''; $k0 = '';
	foreach ( $liste as $k => $x ) {
		$bu = ! empty( $x['bild'] ) && file_exists( MXC_DIR . $x['bild'] ) ? plugins_url( $x['bild'], MXC_FILE ) . '?v=' . MXC_VERSION : '';
		$dz = ! empty( $x['lang'] ) ? (int) $x['min'] . ' oder ' . (int) $x['min_l'] . ' Min.' : ( ! empty( $x['teile'] ) ? 'ab ' . (int) $x['min'] . ' Min.' : (int) $x['min'] . ' Min.' );
		$g .= '<button type="button" class="mxg-k" data-k="' . esc_attr( $k ) . '" data-b="' . esc_url( $bu ) . '" data-t="' . esc_attr( $x['titel'] ) . '"><span class="mxg-bi"' . ( $bu ? ' style="background-image:url(' . esc_url( $bu ) . ')"' : '' ) . '>' . ( $bu ? '' : '🎧' ) . '</span>' . ( mxz_gefuehrt_neu( $x ) ? '<em>Neu</em>' : '' ) . '<b>' . esc_html( $x['titel'] ) . '</b><small>🎧 ' . esc_html( $dz ) . '</small></button>';
	}
	$h .= '<div class="mxg-g">' . $g . '</div></div><div id="mxg-tpl" hidden>';
	foreach ( $liste as $k => $x ) {
		$tl = ''; $src = plugins_url( $x['datei'], MXC_FILE ) . '?v=' . MXC_VERSION;
		if ( ! empty( $x['teile'] ) ) {
			$u = array(); foreach ( $x['teile'] as $t ) { $u[] = plugins_url( $t, MXC_FILE ) . '?v=' . MXC_VERSION; }
			$tl = ' data-teile="' . esc_attr( wp_json_encode( $u ) ) . '"';
		}
		$h .= '<div class="mxk-card" data-k="' . esc_attr( $k ) . '" hidden><p style="margin:0 0 6px">' . esc_html( $x['text'] ) . '</p>';
		if ( ! empty( $x['lang'] ) ) {
			$h .= '<p style="margin:10px 0 4px"><b>⏱ Länge</b></p><select class="mxg-ver" aria-label="Länge wählen" style="' . $feld . '"><option value="' . esc_url( $src ) . '">Kurz: ' . (int) $x['min'] . ' Min., wenn es schnell gehen soll</option><option value="' . esc_url( plugins_url( $x['lang'], MXC_FILE ) . '?v=' . MXC_VERSION ) . '">Lang: ' . (int) $x['min_l'] . ' Min., mit mehr Stille zum Nachspüren</option></select>';
		}
		if ( $tl ) {
			$h .= '<ul class="mxg-tipps"><li><b>Teil 1: Einleitung und Entspannung</b>, ca. 8 Minuten</li><li><b>Teil 2: Hypnose und Suggestionen</b>, ca. 4,5 Minuten pro Durchgang</li><li><b>Teil 3: Ausleitung in den Schlaf</b>, ca. 1 Minute</li></ul><p style="margin:10px 0 4px"><b>🔁 Teil 2 (Hypnose und Suggestionen) wiederholen</b></p><select class="mxg-wd" style="' . $feld . '">';
			foreach ( array( 1 => '1× (ca. 14 Minuten gesamt)', 2 => '2× (ca. 18 Minuten gesamt)', 3 => '3× (ca. 23 Minuten gesamt)', 4 => '4× (ca. 28 Minuten gesamt)', 5 => '5× (ca. 32 Minuten gesamt)', 7 => '7× (ca. 41 Minuten gesamt)', 10 => '10× (ca. 55 Minuten gesamt)' ) as $n => $lb ) { $h .= '<option value="' . (int) $n . '">' . esc_html( $lb ) . '</option>'; }
			$h .= '</select><p class="mxk-small mxg-st" style="margin:6px 0 0"></p>';
		}
		$h .= '<audio class="mxg-a" controls preload="none" controlslist="nodownload" data-k="' . esc_attr( $k ) . '"' . $tl . ' src="' . esc_url( $src ) . '">Dein Browser kann die Aufnahme nicht abspielen.</audio></div>';
	}
	$h .= '<details><summary>🎵 Hintergrundklang</summary><p style="margin:8px 0 4px" class="mxk-small">Läuft leise unter der Stimme.</p><select id="mxg-kl" style="' . $feld . '"><option value="">Ohne Musik</option><option value="pad">Sanfter Klangteppich</option><option value="meer">Meeresrauschen</option><option value="regen">Regen</option><option value="schale">Klangschale</option></select>'
		. '<p style="margin:10px 0 0" class="mxk-small">Lautstärke des Hintergrunds: <input type="range" id="mxg-lt" min="5" max="100" value="35" style="vertical-align:middle;width:55%"></p></details>'
		. '<details><summary>💡 Tipps</summary><ul class="mxg-tipps"><li>Lege dich bequem hin oder setze dich entspannt hin.</li><li>Stell das Handy auf „Bitte nicht stören“ und die Lautstärke leise.</li><li>Du darfst dabei einschlafen. Die Aufnahme endet von selbst.</li><li>Die Zeit, die du zuhörst (ab etwa einer Minute), zählt zu deiner Meditationszeit.</li></ul></details>'
		. '<button type="button" class="mxg-zu mxg-x">Schließen</button></div>'
		. '<script>(function(){var tp=document.getElementById("mxg-tpl");if(!tp||tp.getAttribute("data-i"))return;tp.setAttribute("data-i","1");var ov=document.createElement("div");ov.className="mxme-ov";ov.hidden=true;ov.innerHTML="<div class=\"mxme-bg\" data-zu=\"1\"></div><div class=\"mxme-sh\" role=\"dialog\" aria-modal=\"true\"><div class=\"mxme-kh\"><b id=\"mxg-kn\"></b><button type=\"button\" class=\"mxme-x\" data-zu=\"1\" aria-label=\"Schließen\">×</button></div><div class=\"mxme-kb\"><div class=\"mxg-kbild\" id=\"mxg-kbild\"></div></div></div>";var kb=ov.querySelector(".mxme-kb");while(tp.firstChild)kb.appendChild(tp.firstChild);document.body.appendChild(ov);function zu(){ov.querySelectorAll("audio").forEach(function(a){a.pause()});ov.hidden=true;document.documentElement.classList.remove("mxme-lock")}document.addEventListener("click",function(e){var k=e.target.closest?e.target.closest("button.mxg-k"):null;if(!k)return;var id=k.getAttribute("data-k"),b=k.getAttribute("data-b");kb.querySelectorAll(".mxk-card").forEach(function(x){x.hidden=x.getAttribute("data-k")!==id});document.getElementById("mxg-kn").textContent=k.getAttribute("data-t");var bi=document.getElementById("mxg-kbild");bi.style.backgroundImage=b?"url("+b+")":"";bi.style.display=b?"block":"none";ov.hidden=false;kb.scrollTop=0;document.documentElement.classList.add("mxme-lock")});ov.addEventListener("click",function(e){if(e.target.closest&&(e.target.closest("[data-zu]")||e.target.closest(".mxg-x")))zu()});document.addEventListener("keydown",function(e){if(e.key==="Escape"&&!ov.hidden)zu()})})();</script>';
	return $h . '<script>(function(){var u=' . wp_json_encode( admin_url( 'admin-ajax.php' ) ) . ',n=' . wp_json_encode( wp_create_nonce( 'mxnl_ent' ) ) . ';document.querySelectorAll("audio.mxg-a").forEach(function(a){var t0=0,sek=0;
function stop(){if(t0){sek+=(Date.now()-t0)/1000;t0=0}if(sek>=50){var f=new FormData();f.append("action","mxnl_ent");f.append("min",Math.max(1,Math.round(sek/60)));f.append("k",a.getAttribute("data-k")||"");f.append("_ajax_nonce",n);try{fetch(u,{method:"POST",body:f,credentials:"same-origin"}).catch(function(){})}catch(e){}sek=0}}
var ks=document.getElementById("mxg-kl"),lt=document.getElementById("mxg-lt");function kl(an){if(!window.mxKlang)return;if(!an||!ks||!ks.value){window.mxKlang("");return}if(window.mxAudioInit)window.mxAudioInit();window.mxKlang(ks.value);if(window.mxKlangLaut&&lt)window.mxKlangLaut(lt.value/100)}
if(ks&&!ks.getAttribute("data-i")){ks.setAttribute("data-i","1");try{var sv=localStorage.getItem("mxgkl"),sl=localStorage.getItem("mxglt");if(sv)ks.value=sv;if(sl&&lt)lt.value=sl}catch(e){}ks.addEventListener("change",function(){try{localStorage.setItem("mxgkl",ks.value)}catch(e){}var l=document.querySelector("audio.mxg-a");kl(l&&!l.paused&&!l.ended)});if(lt)lt.addEventListener("input",function(){try{localStorage.setItem("mxglt",lt.value)}catch(e){}if(window.mxKlangLaut)window.mxKlangLaut(lt.value/100)})}
var tl=null,ti=0,td=0,sel=null,st=null;try{tl=JSON.parse(a.getAttribute("data-teile")||"null")}catch(e){}if(tl){var cd=a.closest(".mxk-card");sel=cd.querySelector(".mxg-wd");st=cd.querySelector(".mxg-st");try{var sw=localStorage.getItem("mxgwd");if(sw&&sel)sel.value=sw}catch(e){}if(sel)sel.addEventListener("change",function(){try{localStorage.setItem("mxgwd",sel.value)}catch(e){}stx()})}
function stx(){if(!st)return;var N=sel?parseInt(sel.value,10)||1:1;st.textContent=ti===0?"Jetzt: Teil 1 (Entspannung)":ti===1?"Jetzt: Teil 2, Durchgang "+(td+1)+" von "+N:"Jetzt: Teil 3 (Ausleitung)"}
function go(i){ti=i;a.src=tl[i];a.play();stx()}
var vs=a.parentNode.querySelector("select.mxg-ver");if(vs)vs.addEventListener("change",function(){a.pause();a.src=vs.value;a.load()});
a.addEventListener("playing",function(){if(!t0)t0=Date.now();kl(true);stx()});a.addEventListener("pause",function(){if(tl&&a.ended&&ti<2)return;stop();kl(false)});
a.addEventListener("ended",function(){if(tl){var N=sel?parseInt(sel.value,10)||1:1;if(ti===0){td=0;go(1);return}if(ti===1){td++;if(td<N){a.currentTime=0;a.play();stx()}else{go(2)}return}ti=0;td=0;a.src=tl[0];if(st)st.textContent="Fertig. Gute Nacht."}stop();kl(false)});window.addEventListener("pagehide",stop)})})();</script>';
}
function mxz_ansicht( $uid ) {
	return mxz_uebersicht( $uid );
}
add_filter( 'mxco_tabs', function ( $t ) {
	$n = array(); $e = array( 'Zähler', mxco_url( array( 'ansicht' => 'zaehler' ) ) );
	foreach ( $t as $k => $x ) { $n[ $k ] = $x; if ( 'traum' === $k ) { $n['zaehler'] = $e; } }
	return isset( $n['zaehler'] ) ? $n : $t + array( 'zaehler' => $e );
} );
add_filter( 'mxco_ansicht', function ( $x, $ans, $uid ) {
	if ( 'rc' === $ans ) { $_GET['z'] = 'reality'; return mxz_ansicht( $uid ); }
	return 'zaehler' === $ans ? mxz_ansicht( $uid ) : $x;
}, 10, 3 );
// Minikacheln oben auf der BaseCamp-Startseite (Meine Woche)
add_filter( 'mxco_oben', function ( $h, $uid ) {
	$a = isset( $_GET['ansicht'] ) ? sanitize_key( wp_unslash( $_GET['ansicht'] ) ) : '';
	if ( '' !== $a && function_exists( 'mxum_aktiv' ) && mxum_aktiv() ) { return $h; } // das einheitliche Menü steht stattdessen (modules/124-menue-einheitlich.php)
	if ( '' === $a && function_exists( 'mxtg_ring_html' ) ) { return $h; } // Startseite: Zähler stehen schon über den Kacheln (49-tag.php)
	if ( '' !== $a && function_exists( 'mxa_sub_leiste' ) ) { $l = mxa_sub_leiste( $uid ); if ( '' !== $l ) { return $h . $l; } } // Unterseiten: schlanke Leiste statt der Zähler-Reihe
	if ( function_exists( 'mxp_ansichten' ) && in_array( $a, mxp_ansichten(), true ) ) { return $h . mxz_strip_html( $uid, false ); } // im Mentor Portal alle sechs Zaehler
	return $h . mxz_strip_html( $uid, '' !== $a ); // auf Unterseiten nur die +1-Knoepfe, ohne Link zur Zaehler-Seite
}, 20, 2 );

// ---------------------------------------------------------------------------
// Admin
// ---------------------------------------------------------------------------
add_action( 'admin_menu', function () { add_submenu_page( 'edit.php?post_type=mx_woche', 'Zähler', 'Zähler', 'manage_options', 'mxz-admin', 'mxz_admin_page' ); } );
add_action( 'admin_post_mxz_admin', function () {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Keine Berechtigung.' ); }
	check_admin_referer( 'mxz_admin' ); $neu = array(); $roh = isset( $_POST['c'] ) && is_array( $_POST['c'] ) ? wp_unslash( $_POST['c'] ) : array();
	foreach ( $roh as $slug => $x ) {
		$titel = sanitize_text_field( $x['titel'] ?? '' ); if ( '' === $titel || ! empty( $x['weg'] ) ) { continue; }
		$s = 'neu' === $slug ? sanitize_title( $titel ) : sanitize_key( $slug ); if ( '' === $s ) { $s = 'z' . wp_rand( 100, 999 ); }
		$art = isset( mxz_arten()[ $x['art'] ?? '' ] ) ? $x['art'] : 'tipp';
		$neu[] = array( 'slug' => mxz_len( $s, 40 ), 'titel' => mxz_len( $titel, 40 ), 'icon' => mxz_len( sanitize_text_field( $x['icon'] ?? '' ), 8 ), 'art' => $art, 'knopf' => mxz_len( sanitize_text_field( $x['knopf'] ?? '' ) ?: 'Tippen', 60 ), 'knopf2' => mxz_len( sanitize_text_field( $x['knopf2'] ?? '' ), 60 ),
			'label2' => mxz_len( sanitize_text_field( $x['label2'] ?? '' ), 40 ), 'ziel' => max( 1, min( 500, (int) ( $x['ziel'] ?? 10 ) ) ), 'hilfe' => sanitize_textarea_field( $x['hilfe'] ?? '' ), 'aktiv' => empty( $x['aktiv'] ) ? 0 : 1, 'anker' => empty( $x['anker'] ) ? 0 : 1, 'gemeinsam' => empty( $x['gemeinsam'] ) ? 0 : 1 );
	}
	update_option( 'mxz_def', $neu, false );
	wp_safe_redirect( admin_url( 'edit.php?post_type=mx_woche&page=mxz-admin&ok=1' ) ); exit;
} );
function mxz_len( $s, $n ) { return function_exists( 'mb_substr' ) ? mb_substr( $s, 0, $n ) : substr( $s, 0, $n ); }
function mxz_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) { return; }
	$l = mxz_liste( false ); $l['neu'] = array( 'slug' => 'neu', 'titel' => '', 'icon' => '', 'art' => 'tipp', 'knopf' => '', 'knopf2' => '', 'label2' => '', 'ziel' => 10, 'hilfe' => '', 'aktiv' => 1, 'anker' => 0, 'gemeinsam' => 1 );
	echo '<div class="wrap"><h1>Zähler</h1>'; if ( isset( $_GET['ok'] ) ) { echo '<div class="notice notice-success"><p>Gespeichert.</p></div>'; }
	echo '<p style="max-width:780px">Jeder Zähler erscheint als Minikachel auf der BaseCamp-Startseite und in der App, mit eigener Seite und Auswertung. Die Reihenfolge ist die der Liste. Zum Entfernen den Haken „Entfernen“ setzen (die Einträge der Mitglieder bleiben erhalten). Ein neuer Zähler: die letzte, leere Karte ausfüllen.</p>';
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxz_admin">'; wp_nonce_field( 'mxz_admin' );
	foreach ( $l as $slug => $c ) {
		$n = 'c[' . esc_attr( $slug ) . ']';
		echo '<div class="card" style="max-width:820px;margin:12px 0;padding:12px 16px"><h2 style="margin-top:0">' . ( 'neu' === $slug ? 'Neuer Zähler' : esc_html( $c['icon'] . ' ' . $c['titel'] ) ) . '</h2><table class="form-table" style="margin:0"><tbody>'
		. '<tr><th>Name</th><td><input type="text" name="' . $n . '[titel]" value="' . esc_attr( $c['titel'] ) . '" class="regular-text" maxlength="40"> Symbol <input type="text" name="' . $n . '[icon]" value="' . esc_attr( $c['icon'] ) . '" style="width:60px" maxlength="8"></td></tr>'
		. '<tr><th>Art</th><td><select name="' . $n . '[art]">'; foreach ( mxz_arten() as $k => $t ) { echo '<option value="' . esc_attr( $k ) . '"' . selected( $c['art'], $k, false ) . '>' . esc_html( $t ) . '</option>'; }
		echo '</select> Tagesziel <input type="number" name="' . $n . '[ziel]" value="' . (int) $c['ziel'] . '" style="width:70px" min="1"></td></tr>'
		. '<tr><th>Knopf</th><td><input type="text" name="' . $n . '[knopf]" value="' . esc_attr( $c['knopf'] ) . '" class="regular-text" placeholder="z. B. Reality Check gemacht"></td></tr>'
		. '<tr><th>Zweiter Knopf (optional)</th><td><input type="text" name="' . $n . '[knopf2]" value="' . esc_attr( $c['knopf2'] ) . '" class="regular-text"> Zählt als <input type="text" name="' . $n . '[label2]" value="' . esc_attr( $c['label2'] ) . '" style="width:170px" placeholder="z. B. Klartraum-Momente"></td></tr>'
		. '<tr><th>Anleitung</th><td><textarea name="' . $n . '[hilfe]" rows="4" style="width:100%;max-width:560px">' . esc_textarea( $c['hilfe'] ) . '</textarea><p class="description">Eine Zeile = ein Absatz.</p></td></tr>'
		. '<tr><th>Mehr</th><td><label><input type="checkbox" name="' . $n . '[gemeinsam]" value="1"' . checked( ! empty( $c['gemeinsam'] ), true, false ) . '> „Gemeinsam heute“ aller Mitglieder anzeigen (anonyme Summe aller Mitglieder)</label><br><label><input type="checkbox" name="' . $n . '[anker]" value="1"' . checked( ! empty( $c['anker'] ), true, false ) . '> Eigenes „Anker“-Feld anbieten (Ort, an dem man immer prüft)</label></td></tr>'
		. '<tr><th>Anzeigen</th><td><label><input type="checkbox" name="' . $n . '[aktiv]" value="1"' . checked( ! empty( $c['aktiv'] ), true, false ) . '> Sichtbar für Mitglieder</label>' . ( 'neu' === $slug ? '' : ' &nbsp; <label><input type="checkbox" name="' . $n . '[weg]" value="1"> Entfernen</label>' ) . '</td></tr>'
		. '</tbody></table></div>';
	}
	echo '<p><button class="button button-primary">Speichern</button></p></form></div>';
}
