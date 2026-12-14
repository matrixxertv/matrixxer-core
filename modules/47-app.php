<?php
/**
 * Matrixxer Core: App-Startseite (Praefix mxa_).
 * Shortcode [mx_app]: grosse Kacheln fuer WPMobile.App. Kacheln im Admin pflegbar (Einstellungen -> App-Startseite).
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function mxa_url_fix( $u ) {
	$u = trim( (string) $u ); if ( '' === $u ) { return ''; }
	if ( 0 === strpos( $u, '/' ) ) { return home_url( $u ); }
	return esc_url_raw( $u );
}
function mxa_konto_url() { return function_exists( 'wc_get_page_permalink' ) && wc_get_page_permalink( 'myaccount' ) ? wc_get_page_permalink( 'myaccount' ) : home_url( '/mein-konto/' ); }
// Fuer Gaeste: Kacheln, die ein Konto brauchen, fuehren zuerst zur Kontoseite (Anmeldung) und danach zum Ziel
function mxa_login_ziel( $url ) {
	$konto = mxa_konto_url(); $com = function_exists( 'mxco_url' ) ? strtok( mxco_url(), '?' ) : '';
	$braucht = ( 0 === strpos( $url, $konto ) ) || ( $com && 0 === strpos( $url, $com ) );
	return $braucht ? add_query_arg( 'mxa_ziel', rawurlencode( $url ), $konto ) : $url;
}
add_filter( 'woocommerce_login_redirect', function ( $r ) {
	if ( ! empty( $_GET['mxa_ziel'] ) ) { $z = wp_validate_redirect( esc_url_raw( rawurldecode( wp_unslash( $_GET['mxa_ziel'] ) ) ), '' ); if ( $z ) { return $z; } }
	return $r;
}, 99 );
add_action( 'woocommerce_before_customer_login_form', function () {
	if ( ! function_exists( 'mxco_url' ) || ! function_exists( 'mxco_page_id' ) || ! mxco_page_id() ) { return; }
	echo '<div class="mxk-card" style="margin:0 0 22px;padding:18px 20px;border-radius:18px;border:1px solid rgba(124,77,255,.45);background:rgba(124,77,255,.12)"><h3 style="margin:0 0 6px">Noch kein Mitglied?</h3><p style="margin:0 0 12px">Mit dem kostenlosen BaseCamp bekommst du jede Woche einen Impuls, Tagebuch und Traumprotokoll. Lege dein Konto direkt dort an.</p><a class="button mxk-btn" style="display:inline-block" href="' . esc_url( mxco_url() ) . '">Zur Anmeldung für das BaseCamp</a></div>';
} );
function mxa_standard() {
	$k = array();
	$k[] = array( '📅', '52 Wochen Programm', 'Impuls, Aufgabe, Frage und Journal', function_exists( 'mxco_url' ) ? mxco_url( array( 'ansicht' => 'woche' ) ) : home_url( '/community/' ) );
	$k[] = array( '👤', 'Mein Fortschritt', 'Serie, Level, Abzeichen und alle Auswertungen', function_exists( 'mxco_url' ) ? mxco_url( array( 'ansicht' => 'bereich' ) ) : home_url( '/community/' ) );
	$k[] = array( '📖', 'Austausch & Beiträge', 'Neueste Beiträge, BaseCamp und Austausch', mxco_url( array( 'ansicht' => 'lesen' ) ) );
	if ( function_exists( 'mxat_html' ) ) { $k[] = array( '🌬', 'Relax', 'Atem, Meditation, Hypnose', mxco_url( array( 'ansicht' => 'zaehler', 'z' => 'atem' ) ) ); }
	if ( function_exists( 'mxtr_html' ) ) { $k[] = array( '🔬', 'Nachtlabor', 'Traumjournal, Intention, Zähler, Entspannen', mxco_url( array( 'ansicht' => 'nachtlabor' ) + ( function_exists( 'mxnn_ok' ) && mxnn_ok() ? array() : array( 'n' => 'traum' ) ) ) ); }
	$k[] = array( '🔮', 'Frage der Woche an FLUX', 'Allgemeine Frage zu Themen, keine persönlichen Fragen', function_exists( 'mxco_url' ) ? mxco_url( array( 'ansicht' => 'flux' ) ) : home_url( '/deine-fragen-an-flux/' ) );
	return $k;
}
// Journal im 52-Wochen-Programm für heute schon geschrieben? (Ortszeit der Person)
function mxa_kachel_status( $key ) {
	if ( ! is_user_logged_in() ) { return ''; } static $c = array(); if ( isset( $c[ $key ] ) ) { return $c[ $key ]; } $u = get_current_user_id(); $t = '';
	if ( 'woche' === $key ) { $t = mxa_woche_ok() ? '✅ Für heute erledigt' : ''; }
	elseif ( 'beobachter' === $key && function_exists( 'mxbo_start_heute' ) ) { $t = null !== mxbo_start_heute( $u ) ? '✅ Start-Aspekt' : ''; }
	elseif ( 'atmen' === $key ) { $l = mxa_relax_heute( $u ); $t = $l ? '✅ ' . implode( "\n✅ ", $l ) : ''; }
	elseif ( 'nachtlabor' === $key ) { $r = mxa_nl_ok( $u, true ); $t = $r['ok'] ? "✅ Traumjournal\n✅ Intention" : ( $r['traum'] ? "✅ Traumjournal\nIntention fehlt" : ( $r['vors'] ? "✅ Intention\nTraumjournal fehlt" : '' ) ); }
	elseif ( 'medial' === $key && function_exists( 'mxme_heute_ok' ) ) { $t = mxme_heute_ok( $u ) ? '✅ Heute geübt' : ''; }
	elseif ( 'privat' === $key && function_exists( 'mxtb_pane_inner' ) && function_exists( 'mxtb_eintraege' ) && function_exists( 'mxtb_set' ) ) { $t = mxa_logbuch_status(); }
	return $c[ $key ] = $t;
}
// Logbuch-Kachel: Allgemein = ein Häkchen; wer Morgens/Mittags/Abends trennt = drei Häkchen, jedes grün sobald dort etwas steht. Grün umrandet erst, wenn nichts mehr offen ist.
function mxa_logbuch_modus() {
	if ( ! function_exists( 'mxtb_eintraege' ) ) { return 'd'; } $e = mxtb_eintraege(); if ( ! is_array( $e ) || ! $e ) { return 'd'; } $d = wp_date( 'Y-m-d' );
	if ( isset( $e[ $d ]['mo'] ) ) { return 'g' === $e[ $d ]['mo'] ? 'g' : 'd'; }
	krsort( $e ); foreach ( $e as $x ) { if ( isset( $x['mo'] ) ) { return 'g' === $x['mo'] ? 'g' : 'd'; } break; } return 'd';
}
function mxa_logbuch_status() {
	$s = mxtb_set(); $d = wp_date( 'Y-m-d' ); $e = mxtb_eintraege(); $x = isset( $e[ $d ] ) ? $e[ $d ] : array(); if ( ! $x ) { return ''; }
	$hat = function ( $sl ) use ( $d, $x, $s ) { $r = mxtb_pane_inner( $sl, $d, $x, $s ); return ! empty( $r[1] ); };
	if ( 'g' === mxa_logbuch_modus() ) { return $hat( 'ganz' ) ? '✅ Für heute eingetragen' : ''; }
	$sl = function_exists( 'mxtb_slots' ) ? mxtb_slots() : array( 'morgen' => array( 'Morgens' ), 'mittag' => array( 'Mittags' ), 'abend' => array( 'Abends' ) ); $z = array(); $n = 0;
	foreach ( array( 'morgen', 'mittag', 'abend' ) as $k ) { if ( $hat( $k ) ) { $z[] = '✅ ' . $sl[ $k ][0]; $n++; } else { $z[] = $sl[ $k ][0] . ' offen'; } }
	return 0 === $n ? '' : implode( "\n", $z );
}
// Relax-Kachel: was wurde heute geübt? Liefert die Namen der erledigten Übungen (Reihenfolge: Meditation, Geführte Meditation, Hypnose, Atmen, BOLT).
// Hypnose und geführte Meditation landen zusätzlich im Meditations-Zähler (je ein Eintrag); sie werden hier herausgerechnet, damit "Meditation" nur echte Meditation meint.
function mxa_relax_heute( $u ) {
	global $wpdb; $heute = current_time( 'Y-m-d' ); $lokal = function_exists( 'mxco_heute' ) ? mxco_heute( $u ) : $heute; $tage = array_values( array_unique( array( $heute, $lokal ) ) ); $o = array();
	$zeilen = function ( $z ) use ( $wpdb, $u, $tage ) { if ( ! function_exists( 'mxz_t' ) ) { return 0; } $ph = implode( ',', array_fill( 0, count( $tage ), '%s' ) ); return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . mxz_t() . " WHERE user_id=%d AND zaehler=%s AND wert>0 AND tag IN ($ph)", array_merge( array( $u, $z ), $tage ) ) ); };
	$ent = get_user_meta( $u, 'mxnl_ent', true ); $ent = is_array( $ent ) ? (int) ( $ent[ $heute ] ?? 0 ) : 0; // Hypnose und geführte Meditationen heute zusammen
	$gef = 0; $gn = get_user_meta( $u, 'mxg_nutz', true );
	if ( is_array( $gn ) ) { foreach ( $gn as $zs ) { foreach ( (array) $zs as $t ) { if ( wp_date( 'Y-m-d', (int) $t ) === $heute ) { $gef++; } } } }
	$hyp = max( 0, $ent - $gef );
	if ( $zeilen( 'meditation' ) - $ent > 0 ) { $o[] = 'Meditation'; }
	if ( $gef > 0 ) { $o[] = 'Geführte Meditation'; }
	if ( $hyp > 0 ) { $o[] = 'Hypnose'; }
	if ( $zeilen( 'atem' ) > 0 ) { $o[] = 'Atmen'; }
	if ( function_exists( 'mxat_bolt' ) ) {
		$tz = function_exists( 'mxzt_tz' ) ? new DateTimeZone( mxzt_tz( $u ) ) : null;
		foreach ( mxat_bolt( $u ) as $b ) { $ts = (int) ( $b['ts'] ?? 0 ); if ( $ts && ( in_array( wp_date( 'Y-m-d', $ts ), $tage, true ) || ( $tz && in_array( wp_date( 'Y-m-d', $ts, $tz ), $tage, true ) ) ) ) { $o[] = 'BOLT'; break; } }
	}
	return $o;
}
// Nachtlabor-Kachel: Traumjournal geschrieben und Intention gesetzt? Zählt nach Server- und Ortszeit; am Vormittag zählt auch die Intention vom Vorabend.
function mxa_nl_ok( $u, $detail = false ) {
	global $wpdb; if ( ! function_exists( 'mxtr_t' ) ) { return false; }
	$lokal = function_exists( 'mxco_heute' ) ? mxco_heute( $u ) : current_time( 'Y-m-d' ); $tage = array_values( array_unique( array( current_time( 'Y-m-d' ), $lokal ) ) );
	$ph = implode( ',', array_fill( 0, count( $tage ), '%s' ) ); $tk = array();
	$pt = implode( ',', array_fill( 0, count( $tage ), '%s' ) ); $ta = array_merge( array( $u ), $tage, $tage );
	$traum = in_array( 'm2', $tk, true ) || (bool) $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . mxtr_t( 'eintrag' ) . " WHERE user_id=%d AND (tag IN ($pt) OR DATE(datum) IN ($pt)) LIMIT 1", $ta ) )
		|| (bool) $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . mxtr_t( 'seq' ) . " WHERE user_id=%d AND (tag IN ($pt) OR DATE(datum) IN ($pt)) LIMIT 1", $ta ) );
	// Intention: nur wenn sie heute gesetzt wurde (Eintragsdatum oder Tag = heute); die von gestern Abend zaehlt nicht mehr
	$vors = in_array( 'a5', $tk, true ) || (bool) $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . mxtr_t( 'vorsatz' ) . " WHERE user_id=%d AND (tag IN ($pt) OR DATE(datum) IN ($pt)) LIMIT 1", $ta ) );
	if ( $detail ) { return array( 'ok' => $traum && $vors, 'traum' => $traum, 'vors' => $vors ); }
	return $traum && $vors;
}
function mxa_woche_ok() {
	static $ok = null; if ( null !== $ok ) { return $ok; } if ( ! is_user_logged_in() || ! function_exists( 'mxco_heute' ) || ! function_exists( 'mxco_t' ) ) { return $ok = false; }
	global $wpdb; $u = get_current_user_id();
	return $ok = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . mxco_t( 'eintrag' ) . ' WHERE user_id=%d AND tag=%s', $u, mxco_heute( $u ) ) ) > 0;
}
function mxa_kacheln() {
	// Eine gemeinsame Liste fuer Computer, Handy-Browser und App: dieselben Kacheln in derselben Reihenfolge wie die BaseCamp-Reiter
	if ( function_exists( 'mxco_tabs_liste' ) && is_user_logged_in() ) {
		$ic = mxa_tab_icons(); $k = array();
		foreach ( mxco_tabs_liste() as $key => $x ) { $i = $ic[ $key ] ?? array( '✦', '' ); $ok5 = ''; $st5 = mxa_kachel_status( $key ); if ( '' !== $st5 ) { $i[1] = ( 'atmen' === $key ? '' : $i[1] ) . "\x01" . $st5; $ok5 = 0 === strpos( $st5, '✅' ) && false === strpos( $st5, 'offen' ) && false === strpos( $st5, 'fehlt' ) ? 'ok' : ''; } $k[] = array( $i[0], $x[0], $i[1], $x[1], 'programm' === $key ? 'prog' : $ok5 ); }
		if ( $k ) { return $k; }
	}
	// Auch eine gespeicherte Kachel-Liste: Tageskarte und Erfolge entfallen, Mein Bereich heisst Mein Fortschritt
	$k = array();
	foreach ( mxa_kacheln_roh() as $x ) {
		$u = (string) ( $x[3] ?? '' );
		if ( false !== strpos( $u, 'ansicht=tag' ) || false !== strpos( $u, 'ansicht=mediathek' ) ) { continue; }
		if ( false !== strpos( $u, 'ansicht=bereich' ) ) { $x[1] = 'Mein Fortschritt'; $x[2] = 'Serie, Level, Abzeichen und alle Auswertungen'; }
		if ( false !== strpos( $u, 'ansicht=atmen' ) || false !== strpos( $u, 'z=atem' ) ) { $x[1] = 'Relax'; $x[2] = 'Atem, Meditation, Hypnose'; $x[3] = mxco_url( array( 'ansicht' => 'zaehler', 'z' => 'atem' ) ); }
		$k[] = $x;
	}
	return $k;
}
function mxa_kacheln_roh() {
	$txt = trim( (string) get_option( 'mxa_kacheln', '' ) );
	if ( '' === $txt ) { return mxa_standard(); }
	$k = array();
	foreach ( preg_split( '/\r?\n/', $txt ) as $z ) {
		$p = array_map( 'trim', explode( '|', $z ) );
		if ( count( $p ) < 3 || '' === $p[0] || '' === mxa_url_fix( $p[2] ) ) { continue; }
		$k[] = array( $p[3] ?? '', $p[0], $p[1], mxa_url_fix( $p[2] ) );
	}
	return $k ?: mxa_standard();
}
function mxa_css_kacheln() {
	static $fertig = false; if ( $fertig ) { return ''; } $fertig = true;
	return '<style>'
	. '.mxa{max-width:640px;margin:0 auto;padding:6px 4px 28px;font-family:inherit;color:#e6e1ff}'
	. '.mxa *{box-sizing:border-box}'
	. '.mxa-gitter{display:grid;grid-template-columns:1fr 1fr;gap:12px}'
	. '.mxa a.mxa-k{display:flex;flex-direction:column;justify-content:space-between;min-height:96px;padding:14px;border-radius:20px;background:#120c2e!important;border:1px solid rgba(255,255,255,.14);color:#fff!important;text-decoration:none!important;-webkit-tap-highlight-color:transparent}'
	. '.mxa a.mxa-k:active{background:#1e1550!important}'
	. '.mxa-ic{font-size:24px;line-height:1;margin:0 8px 0 0;flex:none}.mxa a.mxa-k>div:first-child{display:flex;align-items:center}'
	. '.mxa-k b{display:block;font-size:15px;line-height:1.25;color:#fff}'
	. '.mxa-k span.mxa-u{display:block;white-space:pre-line;margin-top:4px;font-size:12.5px;line-height:1.3;color:#bdb5f0}'
	. '.mxa a.mxa-k.mxa-ok{border-color:#2e9e5b!important;box-shadow:0 0 0 1px #2e9e5b inset}.mxa a.mxa-k.mxa-ok span.mxa-st{color:#7ee2a4;font-weight:800;margin-top:6px}'
	. '.mxa-hinweis{margin:14px 2px 0;font-size:13px;color:#a89fe0;text-align:center}'
	. '@media(min-width:560px){.mxa-gitter{grid-template-columns:1fr 1fr 1fr}}'
	. '.mxa-comm{max-width:none;padding:0;margin:0 0 16px}.mxa-comm .mxa-gitter{grid-template-columns:repeat(2,1fr)}@media(min-width:700px){.mxa-comm .mxa-gitter{grid-template-columns:repeat(4,1fr)}}.mxa-comm a.mxa-k{min-height:90px;padding:14px}.mxa-comm .mxa-ic{font-size:22px;margin:0 8px 0 0}'
	. '.mxa a.mxa-k.mxa-prog{background:linear-gradient(135deg,#7c4dff,#5b35d6)!important;border-color:rgba(255,255,255,.35)!important}.mxa a.mxa-k.mxa-prog span.mxa-u{color:#efe9ff}'
	. '</style>';
}
function mxa_u_html( $t ) {
	$p = explode( "\x01", (string) $t ); $h = '' !== $p[0] ? '<span class="mxa-u">' . esc_html( $p[0] ) . '</span>' : '';
	if ( isset( $p[1] ) && '' !== $p[1] ) { $h .= '<span class="mxa-u mxa-st">' . esc_html( $p[1] ) . '</span>'; }
	return $h;
}
function mxa_tab_icons() {
	$icons = array( 'programm' => array( '🌱', 'Ein Jahr, Woche für Woche' ), 'tag' => array( '🔮', 'Karte, Check-in, Ritual' ), 'woche' => array( '📅', 'Impuls, Aufgabe, Journal' ), 'lesen' => array( '📖', 'Beiträge des BaseCamps' ), 'tagebuch' => array( '📓', '52-Wochen-Programm' ), 'klartraum' => array( '🌌', 'Dein Einzelunterricht' ), 'privat' => array( '🔒', ( is_user_logged_in() && function_exists( 'mxa_logbuch_modus' ) && 'g' === mxa_logbuch_modus() ) ? '1x am Tag eintragen' : 'Tagebuch, Körper, Muster' ), 'traum' => array( '🌙', 'Träume festhalten' ), 'zaehler' => array( '🔢', 'Deine Zähler' ), 'nachtlabor' => array( '🔬', 'Klartraum üben' ), 'academy' => array( '🎓', 'Wissen, Lektionen, Techniken' ), 'atmen' => array( '🌬', 'Atem, Meditation, Hypnose' ), 'admin' => array( '🛠', 'Fragen, Support, Freigaben' ),
		'bereich' => array( '👤', 'Woche, Übungen, Level, Reise' ), 'beobachter' => array( '🎭', 'Aspekte, Brüche, Beobachter' ), 'reise' => array( '🧭', 'Dein Weg' ), 'geschenke' => array( '🎁', 'Deine Geschenke' ), 'entdecken' => array( '🔭', 'Kostenlos für dich' ), 'flux' => array( '🔮', 'Frage der Woche' ), 'uebung' => array( '🎯', 'Schritt für Schritt' ), 'portal' => array( '🧭', 'Dein privater Bereich' ), 'transformation' => array( '🦋', 'Nur für dich' ), 'einstellungen' => array( '⚙️', 'E-Mails, Teilen, Konto' ) );
	return $icons;
}
// Kachel-Menue statt der Reiter auf der BaseCamp-Startseite (Computer); in der App bleiben die schmalen Reiter
function mxa_tab_kachel( $k, $x ) {
	$icons = mxa_tab_icons();
	$i = $icons[ $k ] ?? array( '✦', '' );
	$st5 = mxa_kachel_status( $k ); if ( '' !== $st5 ) { return '<a class="mxa-k' . ( 0 === strpos( $st5, '✅' ) && false === strpos( $st5, 'offen' ) && false === strpos( $st5, 'fehlt' ) ? ' mxa-ok' : '' ) . '" href="' . esc_url( $x[1] ) . '"><div><div class="mxa-ic">' . $i[0] . '</div><b>' . esc_html( $x[0] ) . '</b></div>' . mxa_u_html( ( 'atmen' === $k ? '' : $i[1] ) . "\x01" . $st5 ) . '</a>'; }
	return '<a class="mxa-k' . ( 'programm' === $k ? ' mxa-prog' : '' ) . '" href="' . esc_url( $x[1] ) . '"><div><div class="mxa-ic">' . $i[0] . '</div><b>' . esc_html( $x[0] ) . '</b></div>' . mxa_u_html( $i[1] ) . '</a>';
}
add_filter( 'mxco_tabs_html', function ( $h, $aktiv, $t ) {
	if ( 'uebersicht' !== $aktiv && function_exists( 'mxum_aktiv' ) && mxum_aktiv() ) { return ''; } // seit 1.566.0 steht auf allen Unterseiten das einheitliche Menü (modules/124-menue-einheitlich.php)
	if ( function_exists( 'mxp_im_portal' ) && function_exists( 'mxp_leiste_html' ) && mxp_im_portal( $aktiv ) ) { return mxp_leiste_html(); } // Mentor Portal: eigene Leiste mit Knopf „BaseCamp“
	if ( mxa_ist_app() ) { return 'uebersicht' === $aktiv ? $h : ''; } // App: oben nur die schlanke Leiste (Zurück, Zähler, Check In, Labor)
	if ( 'uebersicht' !== $aktiv ) {
		if ( function_exists( 'mxp_ansichten' ) && in_array( $aktiv, mxp_ansichten(), true ) ) { $aktiv = 'portal'; }
		$ic = array( 'programm' => '🌱', 'tag' => '🔮', 'woche' => '📅', 'lesen' => '📖', 'tagebuch' => '📓', 'privat' => '🔒', 'klartraum' => '🌌', 'traum' => '🌙', 'zaehler' => '🔢', 'nachtlabor' => '🔬', 'academy' => '🎓', 'atmen' => '🌬', 'bereich' => '👤', 'reise' => '🧭', 'geschenke' => '🎁', 'entdecken' => '🔭', 'flux' => '🔮', 'uebung' => '🎯', 'portal' => '🧭', 'mediathek' => '🎬', 'admin' => '🛠', 'transformation' => '🦋', 'einstellungen' => '⚙️' );
		$o = '<style>@media(max-width:700px){body.mxapp-web .mxa-mini,body:not(.mxapp) .mxa-mini{display:none!important}}.mxa-mini{display:grid;grid-template-columns:repeat(auto-fit,minmax(92px,1fr));gap:8px;margin:0 0 16px}.mxa-mini a{display:flex;flex-direction:column;align-items:center;gap:2px;padding:10px 6px;border-radius:14px;background:#120c2e;border:1px solid rgba(255,255,255,.14);color:#fff!important;text-decoration:none!important;font-size:13.5px;font-weight:700;line-height:1.2;text-align:center}.mxa-mini a i{font-style:normal;font-size:20px;line-height:1.1}.mxa-mini a.is-on{background:linear-gradient(180deg,#7c4dff,#4b2fd0);border-color:#9a7bff}@media(min-width:900px){.mxa-mini{grid-template-columns:repeat(var(--mxn,10),minmax(0,1fr));gap:5px}.mxa-mini a{padding:9px 2px;font-size:12px;overflow-wrap:anywhere;hyphens:auto}.mxa-mini a i{font-size:19px}}.mxa-mini a i{position:relative}.mxa-mini a em{position:absolute;top:-6px;right:-10px;font-style:normal;font-size:10px;font-weight:800;min-width:18px;height:18px;border-radius:9px;display:grid;place-items:center;background:#f0c862;color:#2a1c00;padding:0 4px}.mxa-mini a em.ok{background:#2e9e5b;color:#fff}@media(min-width:701px){body:not(.mxapp) .mxa-mini{display:flex;flex-wrap:wrap;justify-content:center;gap:10px 6px;margin:4px 0 18px}body:not(.mxapp) .mxa-mini a{flex:1 1 0;min-width:64px;max-width:112px;padding:0;gap:6px;background:none!important;border:0!important;border-radius:0;color:#2b2160!important;font-size:12px;font-weight:800;line-height:1.2}body:not(.mxapp) .mxa-mini a i{display:grid;place-items:center;width:58px;height:58px;border-radius:50%;font-size:25px;line-height:1;color:#fff;background:linear-gradient(135deg,#3f2f96,#17103f);border:1px solid rgba(255,255,255,.25);box-shadow:0 4px 12px rgba(30,16,90,.28);transition:transform .15s}body:not(.mxapp) .mxa-mini a:hover i{transform:translateY(-2px)}body:not(.mxapp) .mxa-mini a.is-on i{box-shadow:0 0 0 3px #fff,0 0 0 6px #f0c862,0 4px 12px rgba(30,16,90,.28)}body:not(.mxapp) .mxa-mini a.is-on{background:none!important}body:not(.mxapp) .mxa-mini a span{color:#2b2160;overflow-wrap:anywhere}body:not(.mxapp) .mxa-mini a em{top:-2px;right:-4px;font-size:11px;min-width:22px;height:22px;border-radius:11px}body:not(.mxapp) .mxa-mini a.k-programm i,body:not(.mxapp) .mxa-mini a.k-woche i{background:linear-gradient(135deg,#6d3fd1,#2b1065)}body:not(.mxapp) .mxa-mini a.k-beobachter i{background:linear-gradient(135deg,#c2578a,#5b2a6e)}body:not(.mxapp) .mxa-mini a.k-nachtlabor i{background:linear-gradient(135deg,#1e3a8a,#0b1033)}body:not(.mxapp) .mxa-mini a.k-atmen i,body:not(.mxapp) .mxa-mini a.k-zaehler i{background:linear-gradient(135deg,#0e9aa7,#1c5e8a)}body:not(.mxapp) .mxa-mini a.k-academy i{background:linear-gradient(135deg,#4338ca,#1e1b6e)}body:not(.mxapp) .mxa-mini a.k-privat i{background:linear-gradient(135deg,#d98a3d,#8a3d2a)}body:not(.mxapp) .mxa-mini a.k-portal i{background:radial-gradient(circle at 35% 30%,#fff3c6,#f0c862 45%,#a8741a)}body:not(.mxapp) .mxa-mini a.k-ruhepol i{background:linear-gradient(135deg,#7c4dff,#3a1f9e)}body:not(.mxapp) .mxa-mini a span{hyphens:none!important;-webkit-hyphens:none!important}body:not(.mxapp) .mxa-mini a.k-todo i{background:linear-gradient(135deg,#2e9e5b,#14603a)}}@media(min-width:701px){body:not(.mxapp) .mxa-mini{flex-wrap:wrap;gap:8px 4px!important;box-sizing:border-box;padding:12px 10px 10px!important;border-radius:22px;background:linear-gradient(160deg,#2c1a78,#120a3a)!important;border:1.5px solid rgba(167,139,250,.75)!important;box-shadow:0 6px 20px rgba(30,16,90,.3)}body:not(.mxapp) .mxa-mini a,body:not(.mxapp) .mxa-mini a span{color:#fff!important;opacity:1!important}body:not(.mxapp) .mxa-mini a{min-width:0!important;max-width:none!important;font-size:10.5px!important}body:not(.mxapp) .mxa-mini a i{width:44px!important;height:44px!important;font-size:20px!important}}</style><nav class="mxa-mini" style="--mxn:' . max( 1, count( $t ) ) . '" aria-label="BaseCamp">';
		$kn = array( 'bereich' => 'Fortschritt', 'einstellungen' => 'Konto', 'todo' => 'Mein Tag', 'academy' => 'Atlas', 'woche' => '52 Wochen', 'atmen' => 'Relax', 'lesen' => 'Talk', 'flux' => 'FLUX' ); // kurz, damit die Reihe einzeilig bleibt
		// Am Computer als Kreise wie in der Übersicht; dazu Mentor Portal und ToDo (offene Aufgaben von heute aus „Tag durchgehen“)
		$zus = array();
		if ( is_user_logged_in() && function_exists( 'mxp_url' ) && ! isset( $t['portal'] ) ) { $zus['portal'] = array( 'Mentor Portal', mxp_url() ); }
		$todo = -1;
		if ( is_user_logged_in() && function_exists( 'mxdl_plan' ) && function_exists( 'mxdl_url' ) && function_exists( 'mxht_items' ) ) { $pl = mxdl_plan( get_current_user_id() ); $todo = max( 0, (int) $pl['tot'] - (int) $pl['ok'] - count( $pl['nein'] ) ); $zus['todo'] = array( 'ToDo', mxdl_url() ); }
		if ( is_user_logged_in() && function_exists( 'mxst_sichtbar' ) && mxst_sichtbar() ) { $zus['ruhepol'] = array( 'Ruhepol', function_exists( 'mxst_voll' ) && mxst_voll() && function_exists( 'mxst_url' ) ? mxst_url() : home_url( '/produkt/nervensystem-beruhigen-ruhepol/' ) ); }
		$ic['lernen'] = '🎓'; $ic['todo'] = '☑️'; $ic['ruhepol'] = '🧘'; $ic['labor'] = '🔬'; $roh = $t + $zus; $alle = array();
		// Beobachter, Nachtlabor und Logbuch sind jetzt ein einziger Knopf „Labor“
		if ( is_user_logged_in() ) {
			$lab_an = isset( $roh['beobachter'] ) || isset( $roh['nachtlabor'] ) || isset( $roh['privat'] ); unset( $roh['beobachter'], $roh['nachtlabor'], $roh['privat'] );
			if ( $lab_an ) { $roh['labor'] = array( 'Labor', mxco_url( array( 'labor' => 1 ) ) ); }
			if ( in_array( $aktiv, array( 'beobachter', 'nachtlabor', 'privat', 'matrix', 'selbsterkenntnis', 'medial' ), true ) ) { $aktiv = 'labor'; }
		}
		// feste Reihenfolge: vorne die Hauptbereiche, hinten Fortschritt und Settings
		$hinten = array( 'bereich', 'einstellungen' );
		unset( $roh['ruhepol'], $roh['flux'] ); // Ruhepol und FLUX stehen nicht mehr in der Leiste
		$lern = array(); if ( isset( $roh['academy'] ) && ( ! function_exists( 'mxps_academy_bc' ) || mxps_academy_bc() ) ) { $lern[] = array( '🎓', 'Academy', 'Astralreisen, Dissoziation, Luzides Träumen, Hypnagoge Zustände', $roh['academy'][1], '#f3c46a' ); } if ( isset( $roh['entdecken'] ) ) { $lern[] = array( '🔭', 'Entdecken', 'FLUX, Tageskarte, Light Reset, ChangeNow, Mediathek, Funktionen', $roh['entdecken'][1], '#5ff0a4' ); }
		if ( $lern ) { $roh['lernen'] = array( 'Atlas', '#' ); if ( in_array( $aktiv, array( 'academy', 'entdecken' ), true ) ) { $aktiv = 'lernen'; } unset( $roh['academy'], $roh['entdecken'] ); }
		foreach ( array( 'todo', 'woche', 'labor', 'atmen', 'lernen', 'portal', 'lesen' ) as $k ) { if ( isset( $roh[ $k ] ) ) { $alle[ $k ] = $roh[ $k ]; } }
		foreach ( $roh as $k => $x ) { if ( ! isset( $alle[ $k ] ) && ! in_array( $k, $hinten, true ) ) { $alle[ $k ] = $x; } }
		foreach ( $hinten as $k ) { if ( isset( $roh[ $k ] ) ) { $alle[ $k ] = $roh[ $k ]; } }
		$o = str_replace( '--mxn:' . max( 1, count( $t ) ), '--mxn:' . max( 1, count( $alle ) ), $o );
		foreach ( $alle as $k => $x ) {
			$bd = 'todo' === $k ? ( $todo > 0 ? '<em>' . (int) $todo . '</em>' : '<em class="ok">✓</em>' ) : '';
			if ( 'portal' === $k && ! current_user_can( 'manage_options' ) && ! ( function_exists( 'mxp_ok' ) && mxp_ok() ) ) { $o .= '<a class="k-portal k-zu" aria-disabled="true" tabindex="-1" style="pointer-events:none;opacity:.45;cursor:default"><i>🔒</i><span>Mentor<br>Portal</span></a>'; continue; } // geschlossen, bis gekauft (seit 1.553.4 öffnet der Kauf die Kachel)
			$o .= '<a class="k-' . esc_attr( $k ) . ( $k === $aktiv ? ' is-on' : '' ) . '" href="' . esc_url( $x[1] ) . '"' . ( 'portal' === $k ? ' data-mportal="1"' : '' ) . ( 'labor' === $k ? ' data-labor="1"' : '' ) . ( 'lernen' === $k ? ' data-lern="1"' : '' ) . ( $k === $aktiv ? ' aria-current="page"' : '' ) . '><i>' . ( $ic[ $k ] ?? '✦' ) . $bd . '</i><span>' . ( 'portal' === $k ? 'Mentor<br>Portal' : esc_html( $kn[ $k ] ?? $x[0] ) ) . '</span></a>';
		}
		$lov = '';
		if ( $lern ) { $lov = '<style>#mxlr-ov{position:fixed;inset:0;z-index:99999;background:rgba(5,3,15,.78);display:flex;align-items:center;justify-content:center;padding:16px}#mxlr-ov[hidden]{display:none!important}.mxlr-c{position:relative;width:100%;max-width:460px;box-sizing:border-box;padding:18px 16px 16px;border-radius:22px;border:1.5px solid #f3c46a;background:#120d33;color:#fff}.mxlr-c h3{margin:0 0 12px;font-size:1.3rem;color:#fff}.mxlr-x{position:absolute;top:10px;right:10px;width:36px;height:36px;border-radius:50%;border:1px solid rgba(255,255,255,.3);background:rgba(255,255,255,.08);color:#fff;font-size:16px;cursor:pointer}.mxlr-g{display:grid;gap:10px}.mxlr-t{display:flex;align-items:center;gap:12px;min-height:76px;padding:10px 14px;box-sizing:border-box;border-radius:16px;border:1.5px solid var(--dc);background:rgba(255,255,255,.06);color:#fff!important;text-decoration:none!important}.mxlr-t i{font-style:normal;font-size:26px}.mxlr-t span{display:flex;flex-direction:column;gap:2px}.mxlr-t b{font-size:1rem}.mxlr-t small{font-size:.78rem;color:#e3defa}</style><div id="mxlr-ov" hidden><div class="mxlr-c" role="dialog" aria-label="Lernen"><button type="button" class="mxlr-x" aria-label="Schließen" onclick="var o=document.getElementById(\'mxlr-ov\');if(o)o.hidden=true;return false">&#10005;</button><h3>Lernen</h3><div class="mxlr-g">';
			foreach ( $lern as $lx ) { $lov .= '<a class="mxlr-t" style="--dc:' . $lx[4] . '" href="' . esc_url( $lx[3] ) . '"><i>' . $lx[0] . '</i><span><b>' . esc_html( $lx[1] ) . '</b><small>' . esc_html( $lx[2] ) . '</small></span></a>'; }
			$lov .= '</div></div></div><script>(function(){if(window.mxlrInit)return;window.mxlrInit=1;window.addEventListener("keydown",function(e){if(e.key==="Escape"){var o=document.getElementById("mxlr-ov");if(o)o.hidden=true}});window.addEventListener("click",function(e){var ov=document.getElementById("mxlr-ov");if(!ov)return;var a=e.target.closest&&e.target.closest("a[data-lern]");if(a){e.preventDefault();e.stopPropagation();e.stopImmediatePropagation();if(ov.parentNode!==document.body)document.body.appendChild(ov);ov.hidden=false;return}if(!ov.hidden&&(e.target===ov||(e.target.closest&&e.target.closest(".mxlr-x"))))ov.hidden=true},true)})();</script>'; }
		if ( isset( $alle['portal'] ) && ( current_user_can( 'manage_options' ) || ( function_exists( 'mxp_ok' ) && mxp_ok() ) ) && function_exists( 'mxp_menue' ) ) { // Aufklapp-Menü mit allen Bereichen des Mentor Portals (nur Leitung)
			$lov .= '<style>#mxmp-ov{position:fixed;inset:0;z-index:99999;background:rgba(5,3,15,.78);display:flex;align-items:center;justify-content:center;padding:16px}#mxmp-ov[hidden]{display:none!important}.mxmp-c{position:relative;width:100%;max-width:560px;max-height:88vh;overflow:auto;box-sizing:border-box;padding:18px 16px 16px;border-radius:22px;border:1.5px solid #f0c862;background:#120d33;color:#fff}.mxmp-c h3{margin:0 0 12px;font-size:1.3rem;color:#fff}.mxmp-x,.mxmp-x:hover,.mxmp-x:focus{position:absolute;top:10px;right:10px;width:36px!important;height:36px;padding:0;border-radius:50%!important;border:1px solid rgba(255,255,255,.3)!important;background:rgba(255,255,255,.08)!important;color:#fff!important;font-size:16px;cursor:pointer}.mxmp-g{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}.mxmp-g a:first-child{grid-column:1/-1}.mxmp-t{display:flex;align-items:center;gap:10px;min-height:58px;padding:8px 12px;box-sizing:border-box;border-radius:14px;border:1.5px solid rgba(240,200,98,.55);background:rgba(255,255,255,.06);color:#fff!important;text-decoration:none!important}.mxmp-t i{font-style:normal;font-size:22px}.mxmp-t span{display:flex;flex-direction:column;gap:1px;min-width:0}.mxmp-t b{font-size:.95rem;line-height:1.2}.mxmp-t small{font-size:.74rem;line-height:1.2;color:#e3defa}@media(max-width:480px){.mxmp-g{grid-template-columns:minmax(0,1fr)}}</style><div id="mxmp-ov" hidden><div class="mxmp-c" role="dialog" aria-label="Mentor Portal"><button type="button" class="mxmp-x" aria-label="Schließen">&#10005;</button><h3>🧭 Mentor Portal</h3><div class="mxmp-g">';
			foreach ( mxp_menue() as $mx ) { $lov .= '<a class="mxmp-t" href="' . esc_url( $mx[3] ) . '"><i>' . $mx[0] . '</i><span><b>' . esc_html( $mx[1] ) . '</b><small>' . esc_html( $mx[2] ) . '</small></span></a>'; }
			$lov .= '</div></div></div><script>(function(){if(window.mxmpInit)return;window.mxmpInit=1;window.addEventListener("keydown",function(e){if(e.key==="Escape"){var o=document.getElementById("mxmp-ov");if(o)o.hidden=true}});window.addEventListener("click",function(e){var ov=document.getElementById("mxmp-ov");if(!ov||!e.target.closest)return;var a=e.target.closest("a[data-mportal]");if(a){e.preventDefault();e.stopPropagation();e.stopImmediatePropagation();if(ov.parentNode!==document.body)document.body.appendChild(ov);ov.hidden=false;return}if(!ov.hidden&&(e.target===ov||e.target.closest(".mxmp-x")))ov.hidden=true},true)})();</script>';
		}
		return $o . '</nav>' . $lov . ( isset( $alle['labor'] ) ? mxa_labor_sheet() : '' ) . ( isset( $zus['todo'] ) && function_exists( 'mxdl_ov_assets' ) ? mxdl_ov_assets() : '' );
	}
	$it = array(); $ic = mxa_tab_icons();
	foreach ( $t as $k => $x ) { $st5 = mxa_kachel_status( $k ); $it[] = array( 'u' => $x[1], 'l' => $x[0], 'i' => ( $ic[ $k ] ?? array( '✦' ) )[0], 'ok' => '' !== $st5 && 0 === strpos( $st5, '✅' ) && false === strpos( $st5, 'offen' ) && false === strpos( $st5, 'fehlt' ), 'b' => 'academy' === $k ? 'NEU' : '' ); }
	return mxa_orbit_html( $it );
}, 10, 3 );

// Orbit-Startseite: Tageskarte in der Mitte, die sechs Hauptbereiche im Kreis, der Rest als Kachel-Reihe darunter
function mxa_orbit_html( $items, $gear = false, $prog = null, $split = false ) {
	$voll = is_array( $prog ) && (int) ( $prog[1] ?? 0 ) > 0 && (int) $prog[0] >= (int) $prog[1]; // alles in „Mein Tag“ geschafft: goldener Ring, anderer Text, einmal am Tag Funken
	// Planeten im Uhrzeigersinn: oben 52 Wochen, dann die Labor-Bereiche Selbsterkenntnis, Matrix & Realität und Nachtlabor (Ruhepol und Mentor Portal haben ihren eigenen Platz in der Leiste), dann Relax, Logbuch und Medialität (seit 1.514.0)
	$orb = array(
		'ansicht=woche' => array( '&#128197;', '52 Wochen', 'g1' ), 'ansicht=programm' => array( '&#128197;', '52 Wochen', 'g1' ),
		'ansicht=atmen' => array( '&#127788;', 'Relax', 'g4' ), 'z=atem' => array( '&#127788;', 'Relax', 'g4' ),
		'ansicht=academy' => array( '&#127891;', 'Academy', 'g5' ),
	);
	$kmap = array( 'beobachter' => array( '&#129694;', 'Selbsterkenntnis', 'g2' ), 'matrix' => array( '&#127744;', 'Matrix & Realität', 'g2b' ), 'nachtlabor' => array( '&#127769;', 'Nachtlabor', 'g3' ), 'privat' => array( '&#128211;', 'Logbuch', 'g6' ), 'medial' => array( '&#10024;', 'Medialität', 'g7' ) );
	$cap = array( '52 Wochen' => 'Dein Jahr, Schritt|für Schritt', 'Selbsterkenntnis' => 'Dein Ego verstehen', 'Matrix & Realität' => 'Reality Switch und|Traumzeichen', 'Nachtlabor' => 'Träume, Klarträume,|Astralreisen, Hypnagogie', 'Logbuch' => 'Körper, Geist und|Seele im Blick', 'Medialität' => 'Hellsinne, Telepathie,|Telekinese', 'Relax' => 'Atmen, Meditation|und zur Ruhe kommen', 'Academy' => 'Astralreisen, Dissoziation, Luzides Träumen, Hypnagoge Zustände' );
	$sat = array(); $rest = array(); $tag = '';
	foreach ( $items as $x ) {
		$hit = null;
		if ( ! empty( $x['k'] ) && 'beobachter' === $x['k'] && function_exists( 'mxbn_ok' ) && mxbn_ok() ) { $x['u'] = mxco_url( array( 'ansicht' => 'selbsterkenntnis' ) ); }
		if ( ! empty( $x['k'] ) && isset( $kmap[ $x['k'] ] ) ) { $hit = $kmap[ $x['k'] ]; }
		else { foreach ( $orb as $kk => $o ) { if ( false !== strpos( $x['u'], $kk ) ) { $hit = $o; break; } } }
		if ( false !== strpos( $x['u'], 'ansicht=tag' ) ) { $tag = $x['u']; continue; }
		if ( $gear && false !== strpos( $x['u'], 'ansicht=einstellungen' ) ) { $gear = $x['u']; continue; }
		if ( $hit && 'g5' !== $hit[2] && ! isset( $sat[ $hit[2] ] ) ) { $sat[ $hit[2] ] = array( $hit, $x ); } else { $rest[] = $x; } // Academy steht rechts bei den Werkzeugen, nicht im Orbit
	}
	if ( '' === $tag || false !== strpos( $tag, 'ansicht=tag' ) ) { $tag = function_exists( 'mxdl_url' ) ? mxdl_url() : mxco_url( array( 'ansicht' => 'zaehler' ) ); } // „Tag durchgehen“ (ansicht=tag leitet auf Fortschritt um)
	ksort( $sat ); $n = count( $sat ); $i = 0;
	$h = mxa_css_orbit() . '<div class="mxo">' . ( is_string( $gear ) ? '<div class="mxo-tb">' . ( function_exists( 'mxp_bud_balken' ) ? mxp_bud_balken() : '' ) . '<a class="mxo-gear" href="' . esc_url( $gear ) . '" aria-label="Einstellungen">&#9881;&#65039;</a></div>' : '' ) . '<div class="mxo-w"><svg class="mxo-inf" viewBox="0 0 124 100" preserveAspectRatio="none" aria-hidden="true"><ellipse cx="62" cy="50" rx="61" ry="49.5" fill="none" stroke="rgba(255,255,255,.1)" stroke-width="1" vector-effect="non-scaling-stroke"/><ellipse class="mxo-e2" cx="62" cy="50" rx="44.6" ry="36" fill="none" stroke="rgba(255,255,255,.26)" stroke-width="1" stroke-dasharray="3 5" vector-effect="non-scaling-stroke"/><path class="mxo-lem" transform="translate(-1.2 12) scale(.62 .76)" d="M100 50C60-5 10 10 10 50 10 90 60 105 100 50 140-5 190 10 190 50 190 90 140 105 100 50Z" fill="none" stroke="#f0c862" stroke-opacity=".3" stroke-width="1" stroke-dasharray="2 5" vector-effect="non-scaling-stroke"/><circle class="mxo-d1" r="1.7" fill="#fff3c6" cx="-9" cy="-9"/><circle class="mxo-d2" r="1.2" fill="#cdb8ff" cx="-9" cy="-9"/></svg><a class="mxo-core' . ( $voll ? ' voll' : '' ) . '" href="' . esc_url( $tag ) . '">' . ( $voll ? '<i class="mxo-fk" data-t="' . esc_attr( function_exists( 'mxtg_heute' ) ? mxtg_heute() : wp_date( 'Y-m-d' ) ) . '" aria-hidden="true"><u></u><u></u><u></u><u></u><u></u><u></u><u></u><u></u></i>' : '' ) . '<span>' . ( $voll ? '<b class="st" style="font-size:.98em!important;letter-spacing:.02em;line-height:1.1">&#10003; GESCHAFFT</b>' : '<b class="st" style="font-size:1.55em!important;letter-spacing:.06em;line-height:1.05">&#9654; START</b>' ) . '<b class="mt" style="font-size:.95em!important;font-weight:800;line-height:1.15">Mein Tag</b>' . ( $prog ? '<small>' . (int) $prog[0] . ' von ' . (int) $prog[1] . ( $voll ? ' · Tag komplett' : ' geschafft' ) . '</small>' : '' ) . '</span></a>' . ( $prog && $prog[1] ? '<svg class="mxo-ring' . ( $voll ? ' voll' : '' ) . '" viewBox="0 0 100 100"><circle cx="50" cy="50" r="47" fill="none" stroke="rgba(255,255,255,.15)" stroke-width="3"/><circle cx="50" cy="50" r="47" fill="none" stroke="' . ( $voll ? '#ffd76a' : '#27c1c9' ) . '" stroke-width="3" stroke-linecap="round" stroke-dasharray="' . round( 295.3 * min( 1, $prog[0] / $prog[1] ), 1 ) . ' 296" transform="rotate(-90 50 50)"/></svg>' . ( $voll ? '<script>(function(){var f=document.querySelector(".mxo-fk");if(!f)return;var k="mxo_fk",t=f.getAttribute("data-t"),a="";try{a=localStorage.getItem(k)||""}catch(e){}if(a===t)return;try{localStorage.setItem(k,t)}catch(e){}f.className+=" los"})();</script>' : '' ) : '' ) . '';
	foreach ( $sat as $g => $v ) {
		$a = $n > 0 ? 360 / $n * $i : 0; $i++; $rad = deg2rad( $a );
		$rx = $n >= 7 ? 37 : 41; // ab sieben Planeten etwas schmaler, damit am Handy keine Beschriftung über den Rand ragt
		$st = 'left:' . round( 50 + $rx * sin( $rad ), 2 ) . '%;top:' . round( 50 - 41 * cos( $rad ), 2 ) . '%';
		$ok = ! empty( $v[1]['ok'] ); $bd = $v[1]['b'] ?? '';
		$halb = false; // seit 1.493.0: angefangen, aber noch nicht fertig = halber Haken; der volle Haken kommt erst, wenn alle Punkte des Bereichs für heute erledigt sind
		if ( is_user_logged_in() && function_exists( 'mxht_gruppiert' ) ) { // alle Punkte des Bereichs erledigt oder „Heute nicht“: grüner Haken am Planeten
			static $mxgr = null; if ( null === $mxgr ) { try { $mxgr = (array) mxht_gruppiert( get_current_user_id() ); } catch ( \Throwable $e ) { $mxgr = array(); } }
			$gn = array( 'Selbsterkenntnis' => 'Beobachter', 'Matrix & Realität' => 'Beobachter' ); $gk = $gn[ $v[0][1] ] ?? $v[0][1]; $gl = (array) ( $mxgr[ $gk ] ?? array() );
			if ( $gl ) { $gn2 = 0; foreach ( $gl as $gx ) { if ( ! empty( $gx['ok'] ) ) { $gn2++; } } $halb = $gn2 < count( $gl ) && ( $gn2 > 0 || $ok ); $ok = $gn2 >= count( $gl ); }
		}
		$mo = '';
		$h .= '<a class="mxo-s ' . $g . ( ! empty( $v[1]['k'] ) ? ' k-' . esc_attr( $v[1]['k'] ) : '' ) . '" style="' . $st . '"' . ' href="' . esc_url( $v[1]['u'] ) . '"' . '><i>' . $v[0][0] . $mo . ( $ok ? '<em class="ok">&#10003;</em>' : ( $halb ? '<em class="ok halb" title="Angefangen, noch nicht fertig">&#10003;</em>' : ( '' !== $bd && 'NEU' !== $bd ? '<em>' . esc_html( $bd ) . '</em>' : '' ) ) ) . ( 'NEU' === $bd ? '<em class="neu">NEU</em>' : '' ) . '</i><span>' . $v[0][1] . ( isset( $cap[ $v[0][1] ] ) ? '<small class="cap">' . str_replace( '|', '<br>', esc_html( $cap[ $v[0][1] ] ) ) . '</small>' : '' ) . '</span></a>';
	}
	$h .= '</div>';
	$as = function_exists( 'mxdl_ov_assets' ) ? mxdl_ov_assets() : ''; // „Aufgaben heute“ (Mitte) öffnet als Fenster über der Übersicht
	if ( $split ) { return array( $h . '</div>' . $as, $rest ); }
	if ( $rest ) {
		$h .= '<div class="mxo-r"' . ( 4 === count( $rest ) ? ' style="grid-template-columns:repeat(2,minmax(0,1fr))"' : '' ) . '>';
		foreach ( $rest as $x ) { $h .= '<a href="' . esc_url( $x['u'] ) . '"><i>' . esc_html( $x['i'] ) . '</i>' . esc_html( $x['l'] ) . '</a>'; }
		$h .= '</div>';
	}
	return $h . '</div>' . $as;
}
function mxa_css_orbit() {
	static $f = false; if ( $f ) { return ''; } $f = true;
	return '<style>'
	. '.mxo{max-width:640px;margin:0 auto 14px}.mxo-w{position:relative;width:100%;max-width:400px;aspect-ratio:1;margin:56px auto 36px}.mxo-w:before{content:"";position:absolute;inset:14%;border:1px dashed rgba(167,159,214,.45);border-radius:50%}.mxo-w:after{content:"";position:absolute;inset:-1%;border:1px solid rgba(167,159,214,.18);border-radius:50%}'
	. '.mxo a.mxo-core{position:absolute;left:50%;top:50%;width:38%;aspect-ratio:1;translate:-50% -50%;border-radius:50%;display:grid;place-items:center;text-align:center;z-index:2;background:radial-gradient(circle at 35% 30%,#fff3c6,#f0c862 45%,#a8741a);color:#2a1c00!important;text-decoration:none!important;box-shadow:0 0 46px rgba(240,200,98,.55);animation:mxop 4s ease-in-out infinite}'
	. '.mxo-ring{position:absolute;left:50%;top:50%;width:44%;aspect-ratio:1;translate:-50% -50%;z-index:1;pointer-events:none}.mxo-core small{display:block;font-weight:600;font-size:11px;opacity:.8}.mxo-core b{display:block;font-size:15px;line-height:1.2;color:#2a1c00!important}@keyframes mxop{50%{box-shadow:0 0 76px rgba(240,200,98,.85);transform:scale(1.03)}}'
	. '.mxo-core.voll{box-shadow:0 0 62px rgba(255,215,106,.9),inset 0 0 0 3px rgba(255,240,190,.85)}.mxo-ring.voll{filter:drop-shadow(0 0 6px rgba(255,215,106,.95));animation:mxogl 3.6s ease-in-out infinite}@keyframes mxogl{0%,100%{opacity:.72}50%{opacity:1}}'
	. '.mxo-fk{position:absolute;inset:0;pointer-events:none}.mxo-fk u{position:absolute;left:50%;top:50%;width:7px;height:7px;margin:-3.5px 0 0 -3.5px;border-radius:50%;background:#fff3c6;box-shadow:0 0 9px 2px #ffd76a;opacity:0}.mxo-fk.los u{animation:mxofk 1.7s ease-out 1 both}'
	. '.mxo-fk u:nth-child(1){--w:0deg}.mxo-fk u:nth-child(2){--w:45deg}.mxo-fk u:nth-child(3){--w:90deg}.mxo-fk u:nth-child(4){--w:135deg}.mxo-fk u:nth-child(5){--w:180deg}.mxo-fk u:nth-child(6){--w:225deg}.mxo-fk u:nth-child(7){--w:270deg}.mxo-fk u:nth-child(8){--w:315deg}.mxo-fk u:nth-child(even){animation-delay:.18s}'
	. '@keyframes mxofk{0%{opacity:0;transform:rotate(var(--w)) translateY(-56px) scale(.5)}25%{opacity:1}100%{opacity:0;transform:rotate(var(--w)) translateY(-128px) scale(1.15)}}@media(prefers-reduced-motion:reduce){.mxo-ring.voll,.mxo-fk.los u{animation:none}}'
	. '.mxo a.mxo-s{position:absolute;width:22%;translate:-50% -50%;display:flex;flex-direction:column;align-items:center;gap:5px;text-decoration:none!important;z-index:1}'
	. '.mxo-s i{position:relative;display:grid;place-items:center;width:100%;aspect-ratio:1;border-radius:50%;font-style:normal;font-size:26px;color:#fff;border:1px solid rgba(255,255,255,.25);box-shadow:0 4px 14px rgba(0,0,0,.35)}'
	. '.mxo-s span{font-size:11.5px;font-weight:800;text-align:center;color:#2b2160!important;line-height:1.2}'
	. '.mxo-s em{position:absolute;top:-3px;right:-3px;font-style:normal;font-size:10px;font-weight:800;min-width:20px;height:20px;border-radius:10px;display:grid;place-items:center;background:#f0c862;color:#2a1c00;padding:0 5px}.mxo-s em.ok{background:#2e9e5b;color:#fff;font-size:12px}.mxo-s em.ok.halb{background:linear-gradient(90deg,#2e9e5b 0,#2e9e5b 50%,#fff 50%,#fff 100%);color:#10301c;box-shadow:0 0 0 1.5px #2e9e5b}@media(min-width:1000px){.mxo-s em{top:2px;right:2px;font-size:13px;min-width:26px;height:26px;border-radius:13px;padding:0 8px;letter-spacing:.3px}}'
	. '.mxo-s.g2b i{background:linear-gradient(135deg,#ff9ec7,#8a2f66)}.mxo-s.g1 i{background:linear-gradient(135deg,#d9b56a,#7a5320)}.mxo-s.g2 i{background:linear-gradient(135deg,#c9b8ff,#5a45b0)}.mxo-s.g3 i{background:linear-gradient(135deg,#7de0d0,#126a64)}.mxo-s.g4 i{background:linear-gradient(135deg,#7fb7c9,#1d4a63)}.mxo-s.g5 i{background:linear-gradient(135deg,#6a8cff,#1b2f7a)}.mxo-s.g6 i{background:linear-gradient(135deg,#f3c46a,#9a6a1c)}.mxo-s.g7 i{background:linear-gradient(135deg,#5fd6a8,#0f5a3f)}.mxo-s em.neu{right:auto;left:-6px;background:#e53935;color:#fff;box-shadow:0 0 0 2px rgba(255,255,255,.85);letter-spacing:.3px}@media(min-width:1000px){.mxo-s em.neu{right:auto;left:-4px}}'
	. '.mxo a.mxo-s[data-labor]{cursor:pointer;-webkit-tap-highlight-color:transparent}.mxo-s u.mo{position:absolute;width:26%;aspect-ratio:1;border-radius:50%;display:grid;place-items:center;font-size:11px;text-decoration:none;border:1px solid rgba(255,255,255,.55);box-shadow:0 0 8px rgba(0,0,0,.45);pointer-events:none}.mxo-s u.m1{left:-24%;top:-8%;background:#ff8fb8}.mxo-s u.m2{right:-24%;top:-8%;background:#8fd0ff}.mxo-s u.m3{right:-18%;bottom:2%;background:#ffd36e}.mxo-s.g3 span{margin-top:8px;position:relative;z-index:2}'
	. '.mxo-r{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px}.mxo-r a{display:flex;flex-direction:column;align-items:center;justify-content:center;gap:4px;min-height:64px;padding:10px 6px;border-radius:16px;background:#120c2e!important;border:1px solid rgba(255,255,255,.14);color:#fff!important;text-decoration:none!important;font-weight:800;font-size:13.5px;text-align:center;line-height:1.2}.mxo-r i{font-style:normal;font-size:20px}'
	. '.mxa:has(>.mxo){display:flex;flex-direction:column;gap:12px;max-width:640px;padding:14px;border-radius:26px;background:linear-gradient(180deg,#1a1442,#0f0b2b);border:1px solid rgba(255,255,255,.14);box-shadow:0 8px 28px rgba(18,12,46,.3)}'
	. '.mxa:has(>.mxo)>*{margin-top:0!important;margin-bottom:0!important}.mxa:has(>.mxo)>.mxa-top{order:1}.mxa:has(>.mxo)>.mxa-bar{order:2}.mxa:has(>.mxo)>.mxo{display:contents}.mxa:has(>.mxo) .mxo-w{order:3}.mxa:has(>.mxo) .mxo-r{order:6}.mxa:has(>.mxo)>.mxz-strip{order:4}.mxa:has(>.mxo)>.mxtg-wrap{order:5}.mxa:has(>.mxo)>.mxan-k{order:6}.mxa:has(>.mxo)>.mxa-bp{order:7}'
	. '.mxa:has(>.mxo)>.mxa-bar{padding:10px 14px!important;border-radius:16px!important;background:rgba(255,255,255,.07)!important;border:1px solid rgba(240,200,98,.55)!important;color:#f0c862!important}.mxa:has(>.mxo)>.mxa-bar b,.mxa:has(>.mxo)>.mxa-bar span{color:#f0c862!important}'
	. '.mxa:has(>.mxo) .mxo-s span{color:#e6e1ff!important}.mxa:has(>.mxo) .mxo-w{margin:44px auto 38px}.mxa:has(>.mxo) .mxo-w:before{border-color:rgba(255,255,255,.22)}.mxa:has(>.mxo) .mxo-w:after{border-color:rgba(255,255,255,.08)}'
	. '.mxa:has(>.mxo) .mxtg-kompakt{background:rgba(255,255,255,.07)!important;border:1px solid rgba(255,255,255,.14)!important;color:#f3efff!important}.mxa:has(>.mxo) .mxtg-kompakt *{color:#f3efff!important}.mxa:has(>.mxo) .mxtg-kompakt small{color:#a79fd6!important}'
	. '.mxa:has(>.mxo) .mxht-k{background:rgba(255,255,255,.07)!important;border:1px solid rgba(255,255,255,.14)!important;color:#f3efff!important}.mxa:has(>.mxo) .mxht-k b,.mxa:has(>.mxo) .mxht-k span,.mxa:has(>.mxo) .mxht-k small,.mxa:has(>.mxo) .mxht-k div{color:#f3efff!important}.mxa:has(>.mxo) .mxht-k .mxht-tick,.mxa:has(>.mxo) .mxht-k button,.mxa:has(>.mxo) .mxht-k a{color:inherit}'
	. '.mxo-tb{display:flex;gap:9px;align-items:stretch}.mxo-tb .mxp-bud{flex:1;margin:0!important;min-width:0}.mxo-tb .mxp-bud small{display:none!important}.mxo-gear{flex:none;width:48px;display:grid;place-items:center;border-radius:14px;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.14);font-size:20px;text-decoration:none!important;color:#fff!important}'
	. '.mxa:has(>.mxo) .mxo-tb{order:0}.mxa:has(>.mxo) .mxp-bud{background:rgba(255,255,255,.07)!important;border:1px solid rgba(255,255,255,.14)!important;color:#f3efff!important}.mxa:has(>.mxo) .mxp-bud b,.mxa:has(>.mxo) .mxp-bud small{color:#f3efff!important}'
	. '.mxa:has(>.mxo) .mxht-top{display:block!important;position:relative;padding:2px 56px 4px}.mxa:has(>.mxo) .mxht-hi{background:none!important;border:0!important;align-items:center;text-align:center;padding:0!important}.mxa:has(>.mxo) .mxht-hi b{font-family:Georgia,"Times New Roman",serif;font-size:1.45rem!important;color:#fff!important}.mxa:has(>.mxo) .mxht-hi span{color:#a79fd6!important}.mxa:has(>.mxo) .mxht-hi .mxht-kb{align-self:center}'
	. '.mxa:has(>.mxo) .mxnw-k{position:absolute!important;top:0;right:0;width:46px!important;height:46px!important;min-height:0!important;padding:0!important;border-radius:14px!important;display:grid!important;place-items:center;background:rgba(255,255,255,.07)!important;border:1px solid rgba(255,255,255,.14)!important}.mxa:has(>.mxo) .mxnw-k b,.mxa:has(>.mxo) .mxnw-k small,.mxa:has(>.mxo) .mxnw-k span:not(.i):not(.mxnw-badge){display:none!important}.mxa:has(>.mxo) .mxnw-k .mxnw-badge{display:block!important;top:-5px!important;right:-5px!important;box-shadow:0 0 0 2px #1a1442}.mxa:has(>.mxo) .mxnw-k .i{margin:0!important;font-size:22px}'
	. '.mxa:has(>.mxo) .mxtg-g{grid-template-columns:minmax(0,1fr)!important;gap:12px!important}.mxa:has(>.mxo) .mxtg-rs{grid-template-rows:none!important;gap:12px!important}.mxa:has(>.mxo) .mxtg-g>*{min-width:0}'
	. '.mxa:has(>.mxo) .mxz-strip{display:grid!important;grid-auto-flow:column;grid-template-columns:none!important;grid-auto-columns:calc(25% - 6px);gap:8px!important;overflow-x:auto;padding:6px 2px 4px;scroll-snap-type:x proximity;scrollbar-width:none}.mxa:has(>.mxo) .mxz-strip::-webkit-scrollbar{display:none}.mxa:has(>.mxo) .mxz-strip .mxz-mini{scroll-snap-align:start;min-height:78px!important;border-radius:14px!important;background:rgba(255,255,255,.07)!important;border:1px solid rgba(255,255,255,.14)!important}'
	. '.mxa:has(>.mxo) .mxo-r a{background:rgba(255,255,255,.07)!important}'
	. '.mxn-bm{display:flex;gap:8px;justify-content:center;margin:2px 0 0}.mxn-bm button{flex:1 1 0;max-width:300px;min-height:46px;border-radius:14px;border:1.5px solid rgba(255,255,255,.25);background:rgba(255,255,255,.06);color:#e6e1ff;font-weight:800;font-size:15px;cursor:pointer}.mxn-bm button.on{background:#f0c862;color:#2a1c00;border-color:#f0c862}.mxa.mxn[data-v="m"]>:not(.mxn-kopf):not(.mxn-bm):not(.mxt-r):not(.mxnw-p):not(script):not(style){display:none!important}.mxa.mxn.mxn-t[data-v="m"] .mxt-r>:not(.mxpt),.mxa.mxn[data-v="m"] .mxt-r>:not(.mxpt){display:none!important}.mxa.mxn[data-v="b"] .mxt-r .mxpt{display:none!important}'
	. '.mxo-s span{width:132%;overflow:visible}.mxo-s span small.cap{white-space:nowrap;display:block;margin-top:2px;font-size:9.5px;font-weight:600;line-height:1.2;color:#cfc8ff!important;opacity:.95;text-shadow:none}.mxa.mxn.mxn-t .mxt-r .mxn-dock{order:1;display:grid!important;grid-template-columns:repeat(var(--n,4),minmax(0,1fr))!important;width:100%!important;max-width:none!important;box-sizing:border-box;margin:0!important;gap:4px!important;padding:12px 8px;border-radius:18px;background:rgba(255,255,255,.05);border:1px solid rgba(255,255,255,.16)}.mxa.mxn.mxn-t .mxt-r .mxn-dock a.dk{flex:none!important;min-width:0!important;display:flex!important;flex-direction:column!important;align-items:center!important;justify-content:center!important;gap:4px!important;min-height:78px;padding:8px 2px!important;border-radius:14px;border:1.5px solid var(--dc,#a79fd6);background:rgba(255,255,255,.06);font-size:.78rem!important;font-weight:700!important;color:#fff!important}.mxa.mxn.mxn-t .mxt-r .mxn-dock a.dk i{width:auto!important;height:auto!important;background:none!important;border:0!important;box-shadow:none!important;border-radius:0!important;font-size:24px!important;aspect-ratio:auto!important}.mxa.mxn.mxn-t[data-v] .mxt-r{grid-column:2!important;grid-row:3/span 3!important}.mxa.mxn.mxn-t[data-v="m"] .mxt-r{grid-column:1/-1!important;grid-row:3!important}.mxa.mxn.mxn-t .mxt-r .mxpt{order:2}@media(min-width:1000px){.mxa.mxn.mxn-t .mxo a.mxo-core{width:29%!important}.mxa.mxn.mxn-t .mxo-ring{width:34%!important}}'
	. '@media(max-width:420px){.mxo-s i{font-size:22px}.mxo-s span{font-size:10.5px}.mxo-core b{font-size:13.5px}}@media(prefers-reduced-motion:reduce){.mxo a.mxo-core{animation:none}}</style>';
}

// Kompakte Startseite (früher nur Admin-Testansicht) gilt jetzt für alle Mitglieder; als Admin schaltet ?start=alt zur bisherigen Ansicht zurück und ?start=test wieder zur neuen
function mxa_start_test( $uid ) {
	if ( ! $uid ) { return false; }
	if ( ! user_can( $uid, 'manage_options' ) ) { return true; }
	$v = isset( $_GET['start'] ) ? sanitize_key( wp_unslash( $_GET['start'] ) ) : '';
	if ( 'alt' === $v ) { update_user_meta( $uid, 'mxa_start_alt', '1' ); } elseif ( 'test' === $v ) { delete_user_meta( $uid, 'mxa_start_alt' ); }
	return '1' !== (string) get_user_meta( $uid, 'mxa_start_alt', true );
}
function mxa_test_rechts( $chd, $uid, $zk = false, $dock = '' ) {
	// Zähler-Leiste und Wochenchallenge teilen sich eine Zeile
	$h = '<div class="mxt-r">'; $chk = '';
	if ( ! empty( $chd ) ) {
		$chk = ''; // die Wochenchallenge steht in der großen Atlas-Kachel (1.848.1)
	}
	$h .= mxa_rechts_oben( $uid, $chd, $zk ) . str_replace( '<!--MXCH-->', '', $dock ); // die Leiste (FLUX, Austausch, Fortschritt, Entdecken) steht dort, wo früher der Matrixblogger war
	// Anstelle von „Heute noch offen“ stehen hier die Portale des Mentor Portals (die Liste öffnet weiterhin die Sonne „Aufgaben heute“)
	if ( function_exists( 'mxps_html' ) && '0' !== (string) get_option( 'mxp_start_neu', '1' ) ) { $h .= '<div class="mxpt" style="background:none!important;border:0!important;box-shadow:none!important;padding:0!important;margin:0!important">' . mxps_html() . '</div>'; } elseif ( function_exists( 'mxp_tore_html' ) ) { $h .= mxp_tore_html(); } // 1.713.1 gleiche neue Startseite wie im Mentor Portal
	return $h . '</div>';
}
function mxa_css_test() {
	return '<style>.mxa.mxn.mxn-t .mxn-duo,.mxa.mxn.mxn-t .mxn-blog{display:none!important}.mxa.mxn.mxn-t .mxt-r{display:flex;flex-direction:column;gap:12px;min-width:0;order:5}.mxa.mxn.mxn-t .mxt-r .mxn-todo{order:2}.mxa.mxn.mxn-t .mxt-bl{order:3}.mxa.mxn.mxn-t .mxt-ch{order:1}.mxa.mxn.mxn-t .mxt-bl a.bc{height:auto!important;-webkit-line-clamp:2!important}.mxa.mxn.mxn-t .mxt-bl .cs{grid-template-columns:minmax(0,1fr)!important}.mxn-todo .mxt-g{flex-basis:100%!important}.mxa.mxn .mxn-kopf .mxnw-k:after,.mxa.mxn .mxn-kopf .mxnw-f:after{letter-spacing:-.02em!important;font-size:9px!important;white-space:nowrap!important;max-width:100%;text-align:center}@media(max-width:999px){.mxa.mxn.mxn-t .mxn-kopf{padding:62px 0 4px!important;min-height:0!important}.mxa.mxn.mxn-t .mxn-kopf>b{position:absolute!important;top:0!important;left:138px!important;right:140px!important;height:58px!important;display:flex!important;flex-direction:column!important;align-items:center!important;justify-content:center!important;line-height:1.1!important;font-size:17px!important;overflow:hidden!important;text-align:center!important}.mxa.mxn.mxn-t .mxn-kopf>b .g{display:block;font-family:inherit;font-size:11px;font-weight:600;opacity:.85;letter-spacing:.02em}.mxa.mxn.mxn-t .mxn-kopf>b .n{display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;max-width:100%;overflow-wrap:anywhere;hyphens:auto}.mxa.mxn.mxn-t .mxn-kopf .mxn-ew{display:block;margin-top:2px;font-size:.86rem!important}}@media(min-width:1000px){.mxa.mxn.mxn-t .mxt-r .mxn-todo,.mxa.mxn.mxn-t .mxt-bl,.mxa.mxn.mxn-t .mxt-ch{order:0}.mxa.mxn.mxn-t .mxt-bl .cs{grid-template-columns:repeat(3,minmax(0,1fr))!important}.mxa.mxn.mxn-t .mxt-bl a.bc{height:3.9em!important;-webkit-line-clamp:3!important}.mxn-todo .mxt-g{flex-basis:calc(50% - 8px)!important}'
	. '.mxa.mxn.mxn-t{grid-template-columns:minmax(0,1fr) minmax(0,1fr)!important;column-gap:24px!important;row-gap:12px!important;align-items:start!important}'
	. '.mxa.mxn.mxn-t .mxn-kopf,.mxa.mxn.mxn-t .mxnw-p{grid-column:1/-1!important}'
	. '.mxa.mxn.mxn-t .mxn-dock{grid-column:1!important;grid-row:2!important;align-self:center!important;margin:0!important}'
	. '.mxa.mxn.mxn-t .mxn-bm{grid-column:1/-1!important;grid-row:2!important}.mxa.mxn.mxn-t .mxo-w{grid-column:1!important;grid-row:3/span 3!important;width:100%!important;max-width:620px!important;margin:56px auto 56px!important;overflow:visible!important}'
	. '.mxa.mxn.mxn-t .mxn-zs{grid-column:2!important;grid-row:3!important;margin:0!important;padding:8px!important;align-self:start!important;display:flex!important;flex-wrap:nowrap!important;gap:6px!important}.mxa.mxn.mxn-t .mxn-zs>.mxn-zw,.mxa.mxn.mxn-t .mxn-zs .mxn-bo .mxbo-mt{flex:1 1 0!important;width:auto!important;min-width:0!important;max-width:none!important;margin:0!important}'
	. '.mxa.mxn.mxn-t .mxn-zs>.mxn-zw.mxn-chw{display:none!important}'
	. '.mxa.mxn.mxn-t .mxn-zs>.mxn-zw:nth-child(n):not(.mxn-chw){grid-column:span 1!important;min-width:0!important}'
	. '.mxa.mxn.mxn-t .mxn-zs>.mxn-bo{display:contents!important}.mxa.mxn.mxn-t .mxn-bo .mxbo-st,.mxa.mxn.mxn-t .mxn-bo .mxbo-st.mxbo-sp1{display:contents!important}'
	. '.mxa.mxn.mxn-t .mxn-zs a.mxn-z,.mxa.mxn.mxn-t .mxn-zs .mxn-bo .mxbo-mt,.mxa.mxn.mxn-t .mxn-zs>.mxn-zw:nth-child(n+5) a.mxn-z{min-height:0!important;height:100%!important;box-sizing:border-box!important;padding:4px 3px!important}.mxa.mxn.mxn-t .mxn-zs>.mxn-zw,.mxa.mxn.mxn-t .mxn-zs .mxn-bo .mxbo-mt{aspect-ratio:1/1!important;height:auto!important;min-height:0!important;position:relative}.mxa.mxn.mxn-t .mxn-zs>.mxn-zw a.mxn-z{position:absolute!important;inset:0!important;height:100%!important;display:flex!important;flex-direction:column!important;align-items:center!important;justify-content:center!important;text-align:center!important}'
	. '.mxa.mxn.mxn-t .mxn-bo .mxbo-mt{display:flex!important;flex-direction:column!important;align-items:center!important;justify-content:center!important;text-align:center!important}.mxa.mxn.mxn-t .mxn-bo .mxbo-mt .mi{display:none!important}.mxa.mxn.mxn-t .mxn-bo .mxbo-mt .mz{font-size:1.1rem!important;font-weight:800}.mxa.mxn.mxn-t .mxn-bo .mxbo-mt .mn{font-size:9.5px!important;line-height:1.1!important;margin:0!important}'
	. '.mxa.mxn.mxn-t .mxn-z b,.mxa.mxn.mxn-t .mxn-zs>.mxn-zw:nth-child(n+5) a.mxn-z>b{font-size:1.1rem!important}.mxa.mxn.mxn-t .mxn-zs>.mxn-zw:nth-child(n+5) a.mxn-z>span,.mxa.mxn.mxn-t .mxn-z span{font-size:9.5px!important;line-height:1.1!important;overflow-wrap:anywhere}'
	. '.mxa.mxn.mxn-t .mxn-blog,.mxa.mxn.mxn-t .mxn-duo{display:none!important}'
	. '.mxa.mxn.mxn-t .mxo-s span{width:150%!important;font-size:14px!important}.mxa.mxn.mxn-t .mxo-s span small.cap{font-size:12px!important}'
	. '.mxa.mxn.mxn-t .mxt-r{grid-column:2!important;grid-row:4/span 2!important;display:flex!important;flex-direction:column!important;gap:12px!important;min-width:0!important;align-self:stretch!important}'
	. '}.mxa.mxn.mxn-t .mxt-r a{text-decoration:none!important}'
	. '.mxa.mxn.mxn-t .mxt-ch{display:flex!important;flex:0 0 auto!important;align-items:center!important;gap:12px!important;height:64px!important;box-sizing:border-box!important;padding:0 16px!important;border-radius:18px!important;color:#fff!important;border:1px solid rgba(240,200,98,.45)!important;background:radial-gradient(260px 90px at 100% 0,rgba(39,193,201,.30),transparent 70%),#1d1748!important;overflow:hidden!important}'
	. '.mxa.mxn.mxn-t .mxt-ch .rg{flex:0 0 40px!important;width:40px!important;height:40px!important;border-radius:50%!important;background:conic-gradient(#f0c862 calc(var(--p)*1%),rgba(255,255,255,.14) 0)!important;display:grid!important;place-items:center!important;margin:0!important}.mxa.mxn.mxn-t .mxt-ch .rg span{width:32px!important;height:32px!important;border-radius:50%;background:#1d1748;display:grid;place-items:center;font-weight:800;font-size:.7rem!important;color:#f0c862!important;letter-spacing:0!important}'
	. '.mxa.mxn.mxn-t .mxt-ch .tx{flex:1 1 auto!important;min-width:0!important;display:flex!important;flex-direction:column!important;gap:1px!important}.mxa.mxn.mxn-t .mxt-ch small{display:block!important;white-space:nowrap!important;overflow:hidden;text-overflow:ellipsis;font-size:.62rem!important;letter-spacing:.04em!important;text-transform:uppercase;color:#a79fd6!important;font-weight:700;line-height:1.2!important}.mxa.mxn.mxn-t .mxt-ch .tx b{font-family:Georgia,serif!important;font-size:1.05rem!important;color:#fff!important;line-height:1.2!important}.mxa.mxn.mxn-t .mxt-ch .st{flex:0 0 auto!important;text-align:right!important;font-size:.74rem!important;line-height:1.3!important;color:#e9e4ff!important;white-space:nowrap!important}.mxa.mxn.mxn-t .mxt-ch .tx b .rest{font:700 .62rem system-ui,sans-serif!important;font-style:normal;letter-spacing:.03em;color:#1d1748!important;background:#f0c862;border-radius:99px;padding:2px 7px;margin-left:6px;vertical-align:middle;white-space:nowrap}.mxa.mxn.mxn-t .mxt-ch .st b{color:#f0c862!important;font-size:.9rem!important}'
	. '.mxa.mxn.mxn-t .mxt-bl{padding:10px 12px!important;border-radius:18px!important;background:rgba(255,255,255,.05)!important;border:1px solid rgba(255,255,255,.16)!important}.mxt-bl .kp{display:flex;justify-content:space-between;align-items:baseline;margin:0 0 8px}.mxt-bl .kp b{font-size:1rem;color:#fff}.mxt-bl .kp a{font-size:.78rem;font-weight:800;color:#f3d27a!important}'
	. '.mxt-bl .cs{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px}.mxa.mxn.mxn-t .mxt-bl a.bc{display:-webkit-box!important;-webkit-line-clamp:3!important;-webkit-box-orient:vertical!important;overflow:hidden!important;padding:8px 10px;border-radius:12px;background:rgba(255,255,255,.08);border:1px solid rgba(255,255,255,.14);color:#fff!important;font-size:.8rem;line-height:1.3;font-weight:700;height:3.9em;box-sizing:content-box}'
	. '.mxa.mxn.mxn-t .mxt-r .mxn-todo{display:flex!important;flex-direction:column;flex:0 0 auto;margin:0!important;box-sizing:border-box;padding:10px 12px;border-radius:18px;background:rgba(255,255,255,.05);border:1px solid rgba(255,255,255,.16);color:#fff}'
	. '.mxn-todo .mxt-kopf{display:flex;justify-content:space-between;align-items:baseline;gap:10px}.mxn-todo .mxt-kopf b{font-size:1.05rem;color:#fff}.mxn-todo .mxt-n{font-size:.8rem;font-weight:700;color:#f3d27a}.mxn-todo .mxt-bar{display:block;height:6px;border-radius:99px;background:rgba(255,255,255,.18);overflow:hidden;margin:6px 0 8px}.mxn-todo .mxt-bar i{display:block;height:100%;background:linear-gradient(90deg,#7c4dff,#f3d27a);transition:width .4s}'
	. '.mxn-todo .mxt-liste{display:flex;gap:16px;height:150px;overflow-x:auto;overflow-y:hidden;scroll-snap-type:x mandatory;scroll-behavior:smooth;scrollbar-width:none}.mxn-todo .mxt-liste::-webkit-scrollbar{display:none}.mxn-todo .mxt-kopf{align-items:center}.mxn-todo .mxt-kopf .mxt-n{margin-left:auto}.mxn-todo .mxt-pg{display:inline-flex;gap:6px;margin-left:10px}.mxn-todo .mxt-pg button{width:26px;height:26px;padding:0;border:0;border-radius:50%;background:rgba(124,77,255,.55);color:#fff;font-size:16px;line-height:1;cursor:pointer}.mxn-todo .mxt-g{flex:0 0 calc(50% - 8px);min-width:0;scroll-snap-align:start;margin:0}.mxn-todo .mxt-gk{display:flex;justify-content:space-between;align-items:center;gap:8px;padding:3px 8px;border-radius:9px;background:rgba(124,77,255,.28);color:#f3e2ab!important;text-decoration:none!important;font-size:.78rem}.mxn-todo .mxt-gk small{font-size:.7rem;color:#cfc8ff}'
	. '.mxn-todo ul{list-style:none;margin:2px 0 0;padding:0}.mxn-todo li{display:flex;align-items:center;gap:6px;padding:1px 0;border-top:1px solid rgba(255,255,255,.08)}.mxn-todo li:first-child{border-top:0}.mxn-todo li a.mxht-a{flex:1 1 0;min-width:0;color:#fff!important;text-decoration:none!important;font-size:.78rem;line-height:1.15;padding:2px 0}.mxn-todo li .tt{display:block;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.mxn-todo li a.mxht-a{overflow:hidden}.mxn-todo li.ok a.mxht-a{opacity:.5}.mxn-todo li.ok .tt{text-decoration:line-through}'
	. '.mxn-todo .mxht-tick,.mxn-todo .mxht-tick:hover,.mxn-todo .mxht-tick:focus{flex:0 0 24px!important;width:24px!important;min-width:24px!important;height:24px!important;padding:0!important;margin:0!important;border:0!important;background:none!important;font-size:15px!important;cursor:pointer;box-shadow:none!important}'
	. '.mxn-todo li .mxht-go{flex:0 0 22px;display:flex;align-items:center;justify-content:center;height:22px;color:#cfc8ff!important;text-decoration:none!important;font-size:18px;line-height:1}.mxn-todo li form{margin:0;flex:none}.mxn-todo li form button,.mxn-todo li button.mxht-prp,.mxn-todo li button.mxht-prp:hover{flex:0 0 40px!important;width:40px!important;min-width:40px!important;max-width:40px!important;min-height:24px!important;height:24px;padding:0!important;border-radius:8px;border:0;background:#7c4dff!important;color:#fff!important;font-weight:800;font-size:.72rem;cursor:pointer}.mxn-todo li.mxt-mehr{display:block;padding:2px 0 0 6px;font-size:.72rem}.mxn-todo li.mxt-mehr a{color:#cfc8ff!important;font-weight:700}.mxn-todo .mxt-g{max-height:100%;overflow-y:auto;scrollbar-width:none}.mxn-todo .mxt-g::-webkit-scrollbar{display:none}@media(max-width:999px){.mxa.mxn.mxn-t .mxt-bl{display:none!important}}.mxn-todo .mxt-liste{overflow-x:hidden}@media(max-width:999px){.mxn-todo .mxt-liste.mxt-s{display:block;height:auto;overflow:visible}.mxn-todo .mxt-liste.mxt-s .mxt-g{display:none;flex:none;max-height:none;margin:0 0 6px}.mxn-todo .mxt-liste.mxt-s .mxt-g.on{display:block;max-height:440px;overflow-y:auto}.mxn-todo .mxt-kopf{display:grid;grid-template-columns:1fr auto;align-items:center;column-gap:10px}.mxn-todo .mxt-kopf b{grid-area:1/1;white-space:nowrap;font-size:1rem}.mxn-todo .mxt-kopf .mxt-n{grid-area:2/1;margin:0;font-size:.74rem;white-space:nowrap}.mxn-todo .mxt-kopf .mxt-pg{grid-area:1/2/3/3;margin:0;gap:8px}.mxn-todo .mxt-kopf{cursor:pointer;-webkit-tap-highlight-color:transparent}.mxn-todo .mxt-kopf b::after{content:"";display:inline-block;width:8px;height:8px;margin:0 0 3px 9px;border-right:2.5px solid #f3d27a;border-bottom:2.5px solid #f3d27a;transform:rotate(45deg);transition:transform .2s}.mxn-todo.mxt-zu .mxt-kopf b::after{transform:rotate(-45deg);margin-bottom:0}.mxn-todo.mxt-zu .mxt-liste,.mxn-todo.mxt-zu .mxt-leer{display:none!important}.mxn-todo.mxt-zu .mxt-kopf .mxt-pg{display:none!important}.mxn-todo.mxt-zu .mxt-bar{margin-bottom:2px}.mxn-todo .mxt-pn{align-self:center;min-width:34px;text-align:center;font-size:.85rem;font-weight:800;color:#f3d27a;white-space:nowrap}.mxn-todo .mxt-pg button{width:56px;height:40px;border-radius:20px;font-size:26px;background:rgba(124,77,255,.7)}}@media(min-width:1000px){.mxn-todo .mxt-liste{display:block;columns:2;column-gap:16px;column-fill:auto;height:177px;overflow:hidden;position:relative}.mxn-todo .mxt-liste .mxt-g{display:block;flex:none;max-height:none;overflow:visible;margin:0 0 4px}.mxn-todo .mxt-liste .mxt-gk{break-after:avoid}.mxn-todo .mxt-liste li{break-inside:avoid}.mxn-todo li.mxt-cont{display:block;padding:3px 0 1px 4px;font-size:.72rem;font-weight:700;color:#f3d27a;border-top:0}.mxn-todo .mxt-pn{align-self:center;min-width:34px;text-align:center;font-size:.85rem;font-weight:800;color:#f3d27a;white-space:nowrap}}.mxn-todo .mxt-leer{margin:10px 0;font-weight:700;color:#f3d27a}'
	. '@media(max-width:999px){.mxa.mxn.mxn-t .mxt-r .mxn-todo,.mxa.mxn .mxn-todo{display:none!important}}'
	// Sichtbarkeit: jeder Bereich hat eine eigene Farbe (Rand und getönte, hellere Fläche): Zähler türkis, Wochenchallenge gold, Matrixblogger blau, Mentor Portal violett
	// Handy-Browser und App: Symbolreihe mittig; damit die ganze Übersicht ohne Scrollen passt, richtet sich die Orbit-Größe nach der Bildschirmhöhe, und in der App rückt alles etwas höher
	. '@media(max-width:999px){.mxa.mxn.mxn-t .mxn-dock{display:flex!important;justify-content:center!important;gap:4px!important}.mxa.mxn.mxn-t .mxn-dock a.dk{flex:0 1 72px!important;min-width:0!important}'
	. '.mxa.mxn.mxn-t .mxo-w{max-width:clamp(236px,calc((100vh - 445px)*1.12),400px)!important;max-width:clamp(236px,calc((100dvh - 445px)*1.12),400px)!important;margin:16px auto 10px!important}html.mxapp .mxa.mxn.mxn-t{margin-top:-20px!important}html.mxapp:not(.mxapp-web) .mxa.mxn.mxn-t{margin-top:-6px!important}/* seit 1.528.2: in der App war die Begrüßungskachel oben angeschnitten */}'
	// Zähler-Leiste und Wochenchallenge nebeneinander in einer Zeile (Desktop, Handy-Browser, App); die alte Zählerfläche ist leer und entfällt
	. '.mxa.mxn.mxn-t .mxn-pan{display:none!important}html body .mxa.mxn.mxn-t[data-v="b"] .mxt-r .mxpt{display:none!important}html body .mxa.mxn.mxn-t[data-v="m"] .mxt-r .mxpt{display:block!important;background:none!important;border:0!important;box-shadow:none!important;padding:0!important;margin:0!important;min-height:0!important}@media(min-width:1000px){.mxa.mxn.mxn-t .mxt-r{grid-row:2/span 3!important}}'
	. '.mxa.mxn.mxn-t .mxt-zc{order:-1;display:grid;grid-auto-flow:column;grid-auto-columns:minmax(0,1fr);gap:10px;min-width:0;flex:0 0 auto}.mxa.mxn .mxt-zc .mxzk-bar{grid-column:auto!important;grid-row:auto!important;min-height:64px;height:64px}'
	. '.mxa.mxn.mxn-t .mxt-zc .mxt-ch{min-width:0!important;height:64px!important;padding:0 12px!important;gap:10px!important}.mxa.mxn.mxn-t .mxt-zc .mxt-ch .tx{min-width:0!important;overflow:hidden}.mxa.mxn.mxn-t .mxt-zc .mxt-ch .tx b,.mxa.mxn.mxn-t .mxt-zc .mxt-ch .tx small{display:block!important;white-space:nowrap!important;overflow:hidden!important;text-overflow:ellipsis!important;color:#fff!important}.mxa.mxn.mxn-t .mxt-zc .mxt-ch .tx small{font-size:.62rem!important;letter-spacing:.02em!important}.mxa.mxn.mxn-t .mxt-ch .tx u.zn{display:none;text-decoration:none;font-size:.8rem;font-weight:800;line-height:1.15;color:#f0c862;white-space:nowrap}.mxa.mxn.mxn-t .mxt-zc .mxt-ch small em{font-style:normal;text-transform:none;letter-spacing:0;color:#f6e7b4}'
	. '.mxa.mxn.mxn-t .mxt-zc .mxt-ch .st{flex:0 0 auto!important;font-size:0!important;line-height:1!important;white-space:nowrap}.mxa.mxn.mxn-t .mxt-zc .mxt-ch .st b{font-size:1rem!important}.mxa.mxn.mxn-t .mxt-zc .mxt-ch .st br{display:none}'
	. '.mxa.mxn.mxn-t .mxt-zc .mxt-ch small em{display:none!important}@media(min-width:1000px){.mxa.mxn.mxn-t .mxt-zc{grid-auto-columns:unset;grid-template-columns:minmax(0,.9fr) minmax(0,1.1fr)}.mxa.mxn.mxn-t .mxt-zc .mxt-ch small{font-size:.58rem!important;letter-spacing:.01em!important}}'
	. '.mxa.mxn.mxn-t .mxt-zc .mxt-ch .st{display:none!important}.mxa.mxn.mxn-t .mxt-zc .mxt-ch .tx{gap:1px!important;justify-content:center}.mxa.mxn.mxn-t .mxt-zc .mxt-ch .tx u.zn{display:block;font-size:.84rem;line-height:1.15}.mxa.mxn.mxn-t .mxt-zc .mxt-ch .tx b{font-size:.98rem!important;line-height:1.15!important}'
	. '@media(max-width:999px){.mxa.mxn.mxn-t .mxt-zc{gap:8px}.mxa.mxn.mxn-t .mxt-zc .mxt-ch .st,.mxa.mxn.mxn-t .mxt-zc .mxt-ch small em,.mxa.mxn .mxt-zc .mxzk-bar small{display:none!important}.mxa.mxn .mxt-zc .mxzk-bar{padding:6px 8px 6px 8px!important;gap:8px}.mxa.mxn.mxn-t .mxt-zc .mxt-ch{padding:0 8px!important;gap:8px!important}.mxa.mxn.mxn-t .mxt-zc .mxt-ch .tx{gap:0!important;justify-content:center}.mxa.mxn.mxn-t .mxt-zc .mxt-ch .tx b{font-size:.86rem!important;line-height:1.12!important}.mxa.mxn.mxn-t .mxt-zc .mxt-ch .tx small{font-size:.54rem!important;letter-spacing:.02em!important;line-height:1.2!important}.mxa.mxn.mxn-t .mxt-zc .mxt-ch .tx u.zn{display:block;font-size:.74rem;line-height:1.12}}'
	. '.mxa.mxn.mxn-t .mxn-dock a.dk,.mxa.mxn.mxn-t .mxo-s span,.mxa.mxn.mxn-t .mxo .mxo-s span{color:#fff!important;opacity:1!important;font-weight:700!important;text-shadow:0 1px 4px rgba(0,0,0,.7)}'
	. '.mxa.mxn.mxn-t .mxt-ch{background:linear-gradient(160deg,rgba(45,212,191,.32),rgba(45,212,191,.15))!important;border:1.5px solid rgba(45,212,191,.85)!important}'
	. '.mxa.mxn.mxn-t .mxt-bl{background:linear-gradient(160deg,rgba(96,165,250,.28),rgba(96,165,250,.13))!important;border:1.5px solid rgba(96,165,250,.85)!important}.mxa.mxn.mxn-t .mxt-bl a.bc{background:rgba(255,255,255,.13)!important;border:1px solid rgba(255,255,255,.3)!important}'
	. '.mxa.mxn.mxn-t .mxpt{background:radial-gradient(ellipse at 50% 88%,#5a34a8 0%,#33207a 55%,#221456 100%)!important;border:1.5px solid rgba(176,123,255,.9)!important}.mxa.mxn.mxn-t .mxpt .mxpt-n>*{background:rgba(255,255,255,.14)!important}'
	. '.mxa.mxn.mxn-t .mxt-r div.mxn-dock{display:grid!important;grid-template-columns:repeat(2,minmax(0,1fr))!important;gap:10px!important;padding:0!important;background:none!important;border:0!important;justify-content:stretch!important;max-width:none!important;width:100%!important}'
	. '.mxa.mxn.mxn-t .mxt-r div.mxn-dock .dkh{grid-column:1/-1;margin:2px 2px 0;font-size:.74rem;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:#cfc8ff}'
	. '.mxa.mxn.mxn-t .mxt-r div.mxn-dock a.dk{flex:none!important;display:flex!important;flex-direction:row!important;align-items:center!important;justify-content:flex-start!important;gap:10px!important;min-height:84px!important;padding:10px 12px!important;text-align:left!important;font-size:1rem!important;border:1.5px solid var(--dc,#a79fd6)!important;border-radius:16px!important;background:color-mix(in srgb,var(--dc,#a79fd6) 14%,rgba(255,255,255,.04))!important;box-sizing:border-box}'
	. '.mxa.mxn.mxn-t .mxt-r div.mxn-dock a.dk i{flex:none;width:auto!important;font-size:26px!important}'
	. '.mxa.mxn.mxn-t .mxt-r div.mxn-dock a.dk .dkt{display:flex;flex-direction:column;gap:2px;min-width:0;font-weight:800;line-height:1.15;overflow-wrap:anywhere}'
	. '.mxa.mxn.mxn-t .mxt-r div.mxn-dock a.dk .dkt small{font-size:.74rem;font-weight:600;line-height:1.25;color:#e3defa;opacity:.95}'
	. '.mxa.mxn.mxn-t .mxt-r div.mxn-dock a.dk:last-of-type:nth-of-type(odd){grid-column:1/-1}'
	. '.mxa.mxn.mxn-t .mxt-zc .mxzk-bar,.mxa.mxn.mxn-t .mxt-zc .mxt-ch{height:auto!important;min-height:96px!important;align-self:stretch}'
	. '.mxa.mxn.mxn-t .mxt-zc .mxzk-bar small{display:block!important}'
	. '.mxa.mxn.mxn-t .mxt-zc .mxt-ch .tx small{white-space:normal!important;line-height:1.25!important}'
	. '.mxa.mxn.mxn-t .mxt-zc .mxt-ch .tx u.zn,.mxa.mxn.mxn-t .mxt-zc .mxt-ch .tx u.rt{display:block!important;text-decoration:none}.mxa.mxn.mxn-t .mxt-zc .mxt-ch .tx u.rt{font-size:.76rem;font-weight:700;color:#f6e7b4}'
	. '@media(max-width:999px){.mxa.mxn.mxn-t .mxt-r div.mxn-dock{display:grid!important;justify-content:stretch!important;gap:10px!important}.mxa.mxn.mxn-t .mxt-r div.mxn-dock a.dk{flex:none!important}}'
	. '.mxa.mxn .mxn-bm button[data-v="b"]{border-color:rgba(240,200,98,.85);background:rgba(240,200,98,.14);color:#f6e7b4}.mxa.mxn .mxn-bm button[data-v="b"].on{background:#f0c862;color:#2a1c00;border-color:#f0c862}'
	. '.mxa.mxn .mxn-bm button[data-v="m"]{border-color:#b07bff;background:rgba(176,123,255,.22);color:#eadcff;box-shadow:0 0 14px rgba(176,123,255,.35)}.mxa.mxn .mxn-bm button[data-v="m"].on{background:linear-gradient(135deg,#b07bff,#7c3aed);color:#fff;border-color:#d9c2ff;box-shadow:0 0 18px rgba(176,123,255,.6)}'
	. '.mxa.mxn.mxn-t .mxn-kopf button.mxnw-k,.mxa.mxn.mxn-t .mxn-kopf .mxn-kt,.mxa.mxn.mxn-t .mxn-kopf a.mxn-set{display:none!important}'
	. '.mxa.mxn.mxn-t .mxn-kopf{padding:6px 12px 10px!important}.mxa.mxn.mxn-t .mxn-kopf .mxn-bm{display:flex;gap:10px;margin:10px 0 0}'
	. '.mxa.mxn.mxn-t .mxn-kopf .mxn-bm button{flex:1 1 0;max-width:none;min-height:48px;font-size:15px;border-radius:14px;box-shadow:0 3px 0 rgba(0,0,0,.4),0 6px 14px rgba(0,0,0,.25);transition:transform .08s}.mxa.mxn.mxn-t .mxn-kopf .mxn-bm button:active{transform:translateY(2px);box-shadow:0 1px 0 rgba(0,0,0,.4)}'
	. '@media(min-width:1000px){.mxa.mxn.mxn-t .mxn-kopf{padding:8px 230px 10px!important;min-height:76px}.mxa.mxn.mxn-t .mxn-kopf .mxn-bm{display:contents}.mxa.mxn.mxn-t .mxn-kopf .mxn-bm button{position:absolute;top:50%;margin-top:-24px;width:190px;flex:none}.mxa.mxn.mxn-t .mxn-kopf .mxn-bm button[data-v="b"]{left:16px}.mxa.mxn.mxn-t .mxn-kopf .mxn-bm button[data-v="m"]{right:16px}}'
	. '.mxa.mxn.mxn-t .mxn-dock a.dk .dkb{font-style:normal;font-size:.68rem;font-weight:800;background:#d03a38;color:#fff;border-radius:999px;padding:1px 6px;margin-left:4px;vertical-align:middle}'
	. '@media(max-width:999px){html body .mxa.mxn.mxn-t .mxn-kopf>b{position:static!important;left:auto!important;right:auto!important;height:auto!important;overflow:visible!important;margin:0 0 2px!important}html body .mxa.mxn.mxn-t .mxn-kopf>b .n{-webkit-line-clamp:unset;display:inline}html body .mxa.mxn.mxn-t .mxn-kopf>b .g{display:inline;font-size:1.05rem;margin-right:4px}html body .mxa.mxn.mxn-t .mxn-kopf{min-height:0!important;padding:8px 12px 12px!important;text-align:center}'
	. 'html body .mxa.mxn.mxn-t .mxo-w{margin:30px auto 58px!important;aspect-ratio:1.06!important}html body .mxa.mxn.mxn-t .mxo-s span{font-size:12px!important;white-space:nowrap!important;width:160%!important}html body .mxa.mxn.mxn-t .mxo-s span small.cap{font-size:10.5px!important;white-space:nowrap!important}'
	. 'html body .mxa.mxn.mxn-t .mxn-kopf .mxn-bm{display:flex!important;width:100%!important;max-width:none!important;box-sizing:border-box}html body .mxa.mxn.mxn-t .mxn-kopf .mxn-bm button{font-size:15px;padding:0 6px;line-height:1.15;flex:1 1 0!important;max-width:none!important;width:auto!important;white-space:nowrap}html body .mxa.mxn.mxn-t .mxn-kopf>b{display:block!important;white-space:nowrap!important;font-size:21px!important;line-height:1.25!important;text-align:center}html body .mxa.mxn.mxn-t .mxn-kopf>b .g,html body .mxa.mxn.mxn-t .mxn-kopf>b .n{display:inline!important;font-size:inherit!important;opacity:1!important;margin:0!important}}'
	. '#mxe-ov{position:fixed;inset:0;z-index:99999;background:rgba(5,3,15,.78);display:flex;align-items:center;justify-content:center;padding:16px}#mxe-ov[hidden]{display:none!important}.mxe-c{position:relative;width:100%;max-width:520px;max-height:90vh;overflow:auto;box-sizing:border-box;padding:18px 16px 16px;border-radius:22px;border:1.5px solid #5ff0a4;background:#120d33;color:#fff}.mxe-c h3{margin:0 0 12px;font-size:1.3rem;color:#fff}'
	. '.mxe-x{position:absolute;top:10px;right:10px;width:36px;height:36px;border-radius:50%;border:1px solid rgba(255,255,255,.3);background:rgba(255,255,255,.08);color:#fff;font-size:16px;cursor:pointer}.mxe-g{display:grid;gap:10px;grid-template-columns:repeat(auto-fit,minmax(200px,1fr))}.mxe-c{max-width:640px!important}'
	. '.mxe-t{display:flex;align-items:center;gap:12px;min-height:76px;padding:10px 14px;box-sizing:border-box;border-radius:16px;border:1.5px solid var(--dc,#a79fd6);background:color-mix(in srgb,var(--dc,#a79fd6) 14%,rgba(255,255,255,.04));color:#fff!important;text-decoration:none!important}.mxe-t i{font-style:normal;font-size:26px}.mxe-t span{display:flex;flex-direction:column;gap:2px}.mxe-t b{font-size:1rem}.mxe-t small{font-size:.78rem;color:#e3defa}.mxe-t .dkb{font-style:normal;font-size:.68rem;font-weight:800;background:#d03a38;color:#fff;border-radius:999px;padding:1px 6px;margin-left:4px}.mxe-all{display:block;margin-top:12px;text-align:center;color:#cfc8ff!important;font-weight:700;text-decoration:none!important}'
	. '.mxa.mxn.mxn-t .mxt-r div.mxn-dock a.dk:last-of-type{grid-column:1/-1}.mxa.mxn.mxn-t .mxt-r div.mxn-dock a.dk:last-of-type .dkt small{white-space:normal}'
	. '.mxa.mxn.mxn-t .mxn-dock .dkh~.dkh,.mxa.mxn.mxn-t .mxn-dock a.dk~.dkh{margin-top:8px}'
	. 'html body .mxa.mxn .mxn-bm button[data-v="b"]{border-color:rgba(233,196,106,.9)!important;background:rgba(233,196,106,.16)!important;color:#f6e7b4!important}html body .mxa.mxn .mxn-bm button[data-v="b"].on{background:#e6c168!important;color:#2a1c00!important;border-color:#e6c168!important}'
	. '.mxa.mxn.mxn-t .mxt-r div.mxn-dock .dkh{margin:2px 0 0!important;padding:7px 12px!important;border-radius:10px!important;background:#6aa7ff!important;color:#0d1b33!important;font-size:.8rem!important;letter-spacing:.06em!important;text-shadow:none!important}.mxa.mxn.mxn-t .mxt-r div.mxn-dock a.dk{--dc:#6aa7ff!important}.mxa.mxn.mxn-t .mxt-r div.mxn-dock .dkh~.dkh{background:#f58bbf!important}.mxa.mxn.mxn-t .mxt-r div.mxn-dock .dkh~.dkh~a.dk{--dc:#f58bbf!important}.mxa.mxn.mxn-t .mxt-r div.mxn-dock .dkg{grid-column:1/-1;display:grid!important;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px!important;margin:0 0 10px!important;padding:0 12px 10px!important;border:3px solid #4b5fa6;border-radius:20px;background:rgba(255,255,255,.03);overflow:hidden}.mxa.mxn.mxn-t .mxt-r div.mxn-dock .dkg2{border-color:#85578f;margin-bottom:0!important}.mxa.mxn.mxn-t .mxt-r div.mxn-dock .dkg .dkh{grid-column:1/-1;margin:0 -12px 0!important;padding:8px 14px!important;border-radius:0!important;font-size:.82rem!important;background:#4b5fa6!important;color:#fff!important}.mxa.mxn.mxn-t .mxt-r div.mxn-dock .dkg2 .dkh{background:#85578f!important;color:#fff!important}.mxa.mxn.mxn-t .mxt-r div.mxn-dock .dkg1 a.dk{--dc:#7388cf!important}.mxa.mxn.mxn-t .mxt-r div.mxn-dock .dkg2 a.dk{--dc:#b383bd!important}.mxa.mxn.mxn-t .mxt-r div.mxn-dock .dkg1 a.dk:last-of-type,.mxa.mxn.mxn-t .mxt-r div.mxn-dock .dkg1 a.dk:last-of-type:nth-of-type(odd){grid-column:auto!important}.mxa.mxn.mxn-t .mxt-r div.mxn-dock .dkg2 a.dk:last-of-type{grid-column:auto!important}.mxa.mxn.mxn-t .mxt-r div.mxn-dock .dkg2 a.dk:last-of-type:nth-of-type(odd){grid-column:1/-1!important}
html body .mxa.mxn.mxn-t .mxt-r div.mxn-dock .dkg2 a.dk:last-of-type:nth-of-type(odd){grid-column:1/-1!important}html body .mxa.mxn.mxn-t .mxt-r div.mxn-dock a.dkmi{min-height:64px!important;border-radius:16px!important;justify-content:flex-start!important;padding:8px 12px!important;gap:10px!important;text-align:left!important}html body .mxa.mxn.mxn-t .mxt-r div.mxn-dock a.dkmi i{font-size:1.7rem!important;flex:none}html body .mxa.mxn.mxn-t .mxt-r div.mxn-dock a.dkmi span{display:flex;flex-direction:column;min-width:0;gap:1px}html body .mxa.mxn.mxn-t .mxt-r div.mxn-dock a.dkmi b{font-size:1rem;line-height:1.2;color:#fff}html body .mxa.mxn.mxn-t .mxt-r div.mxn-dock a.dkmi small{font-size:.74rem;line-height:1.2;color:#ebd38f;font-weight:600}@media(max-width:700px){html body .mxa.mxn.mxn-t .mxt-r div.mxn-dock .dkg1 .mxt-ch .tx u.rt{display:none!important}html body .mxa.mxn.mxn-t .mxt-r div.mxn-dock .dkg.dkg1 a.mxt-ch+a.dk[data-ov] .dkt small{display:none!important}html body .mxa.mxn.mxn-t .mxt-r div.mxn-dock .dkg.dkg1 a.mxt-ch+a.dk[data-ov]{flex-direction:column!important;align-items:center!important;justify-content:center!important;gap:4px!important;min-height:78px!important;padding:6px!important;text-align:center!important}html body .mxa.mxn.mxn-t .mxt-r div.mxn-dock .dkg.dkg1 a.mxt-ch+a.dk[data-ov] i{font-size:26px!important}html body .mxa.mxn.mxn-t .mxt-r div.mxn-dock .dkg.dkg1 a.mxt-ch+a.dk[data-ov] .dkt{font-size:1rem!important;text-align:center!important;width:100%!important}html body .mxa.mxn.mxn-t .mxt-r div.mxn-dock .dkg1 a.mxt-ch{min-height:78px!important}}
html body .mxa.mxn.mxn-t .mxt-r div.mxn-dock .dkg1 a.mxt-ch{grid-column:1!important;order:0!important;height:auto!important;min-height:70px!important;padding:6px 8px!important;margin:0!important;gap:8px!important}html body .mxa.mxn.mxn-t .mxt-r div.mxn-dock .dkg.dkg1 a.mxt-ch+a.dk[data-ov]{grid-column:2!important}html body .mxa.mxn.mxn-t .mxt-r div.mxn-dock .dkg.dkg1:has(a.mxt-ch) a.dk:not([data-ov]){grid-column:1/-1!important}html body .mxa.mxn.mxn-t .mxt-r div.mxn-dock .dkg1 .mxt-ch .rg{flex:0 0 34px!important;width:34px!important;height:34px!important}html body .mxa.mxn.mxn-t .mxt-r div.mxn-dock .dkg1 .mxt-ch .rg span{width:27px!important;height:27px!important;font-size:.6rem!important;background:#0b0b0f!important;color:#ebd38f!important}html body .mxa.mxn.mxn-t .mxt-r div.mxn-dock .dkg1 .mxt-ch .tx b{font-size:.85rem!important;color:#f1ede4!important;-webkit-text-fill-color:#f1ede4!important}html body .mxa.mxn.mxn-t .mxt-r div.mxn-dock .dkg1 .mxt-ch .tx small{color:#ebd38f!important;-webkit-text-fill-color:#ebd38f!important;font-size:.58rem!important}html body .mxa.mxn.mxn-t .mxt-r div.mxn-dock .dkg1 .mxt-ch .st{display:none!important}html body .mxa.mxn.mxn-t .mxt-r div.mxn-dock .dkg1 .mxt-ch .tx small{white-space:normal!important}html body .mxa.mxn.mxn-t .mxt-r div.mxn-dock .dkg1 .mxt-ch .tx u.zn,html body .mxa.mxn.mxn-t .mxt-r div.mxn-dock .dkg1 .mxt-ch .tx u.rt{display:inline-block!important;margin-right:8px;font-size:.78rem;text-decoration:none}
html body .mxa.mxn.mxn-t .mxt-r div.mxn-dock .dkg2 a.dk .dkt{hyphens:none!important;-webkit-hyphens:none!important;word-break:normal!important;overflow-wrap:normal!important;white-space:nowrap!important;font-size:.9rem!important;line-height:1.2!important;min-width:0!important}html body .mxa.mxn.mxn-t .mxt-r div.mxn-dock .dkg2 a.dk .dkt small{white-space:nowrap!important;font-size:.68rem!important;line-height:1.2!important;hyphens:none!important;-webkit-hyphens:none!important;display:block!important;margin-top:1px!important}html body .mxa.mxn.mxn-t .mxt-r div.mxn-dock .dkg2 a.dk{min-height:74px!important;flex-direction:column!important;align-items:center!important;justify-content:center!important;text-align:center!important;gap:2px!important;padding:7px 4px!important}html body .mxa.mxn.mxn-t .mxt-r div.mxn-dock .dkg2 a.dk i{font-size:23px!important;line-height:1!important;margin:0!important}html body .mxa.mxn.mxn-t .mxt-r div.mxn-dock .dkg2 a.dk .dkt{text-align:center!important;align-items:center!important;width:100%!important;overflow:hidden!important;text-overflow:ellipsis!important}@media(max-width:700px){.dkg2 a.dk{flex-direction:column!important;align-items:center!important;justify-content:center!important;text-align:center!important;gap:2px!important;padding:7px 4px!important;min-height:72px!important}.dkg2 a.dk i{font-size:23px!important}.dkg2 a.dk .dkt{align-items:center!important;text-align:center!important;overflow-wrap:normal!important;word-break:normal!important;hyphens:auto;font-size:1rem!important}.dkg2 a.dk .dkt small{font-size:.74rem!important}}'
	. '.mxa.mxn.mxn-t .mxt-r div.mxn-dock .dkg.dkg1 a.dk[data-ov]:last-of-type:nth-of-type(odd),.mxa.mxn.mxn-t .mxt-r div.mxn-dock .dkg.dkg1 a.dk[data-ov]{grid-column:1/-1!important}.mxa.mxn.mxn-t .mxt-r div.mxn-dock .dkm{grid-column:1/-1;display:grid;grid-template-columns:repeat(auto-fit,minmax(0,1fr));gap:10px}.mxa.mxn.mxn-t .mxt-r div.mxn-dock a.dkmi{display:flex;align-items:center;justify-content:center;gap:8px;min-height:40px;padding:4px 10px;border-radius:999px;border:1px solid color-mix(in srgb,var(--g) 55%,rgba(255,255,255,.22));background:rgba(255,255,255,.06);color:#fff!important;font-size:.88rem;font-weight:700;line-height:1.2;text-decoration:none!important;box-sizing:border-box}.mxa.mxn.mxn-t .mxt-r div.mxn-dock a.dkmi i{font-style:normal;font-size:1.05rem;line-height:1}'
	. '.mxa.mxn.mxn-t .mxt-r div.mxn-dock .dkg1{--g:#4f8cf0}.mxa.mxn.mxn-t .mxt-r div.mxn-dock .dkg2{--g:#d4628f}.mxa.mxn.mxn-t .mxt-r div.mxn-dock .dkg{border:1px solid color-mix(in srgb,var(--g) 60%,transparent)!important;background:linear-gradient(150deg,color-mix(in srgb,var(--g) 18%,rgba(16,12,40,.55)),rgba(9,7,26,.45))!important;-webkit-backdrop-filter:blur(16px);backdrop-filter:blur(16px);box-shadow:0 0 26px color-mix(in srgb,var(--g) 26%,transparent),inset 0 1px 0 rgba(255,255,255,.14)!important}.mxa.mxn.mxn-t .mxt-r div.mxn-dock .dkg .dkh{background:linear-gradient(90deg,color-mix(in srgb,var(--g) 30%,rgba(255,255,255,.04)),rgba(255,255,255,.02))!important;color:#fff!important;border-bottom:1px solid color-mix(in srgb,var(--g) 70%,transparent);box-shadow:0 1px 16px color-mix(in srgb,var(--g) 32%,transparent)}.mxa.mxn.mxn-t .mxt-r div.mxn-dock .dkg a.dk{position:relative;overflow:hidden;border:1px solid color-mix(in srgb,var(--g) 55%,rgba(255,255,255,.22))!important;background:linear-gradient(135deg,rgba(255,255,255,.12),rgba(255,255,255,.03) 48%),color-mix(in srgb,var(--g) 9%,rgba(255,255,255,.03))!important;-webkit-backdrop-filter:blur(12px);backdrop-filter:blur(12px);box-shadow:0 0 16px color-mix(in srgb,var(--g) 22%,transparent),inset 0 1px 0 rgba(255,255,255,.2),inset 1px 0 0 rgba(255,255,255,.08)!important}.mxa.mxn.mxn-t .mxt-r div.mxn-dock .dkg a.dk::before{content:"";position:absolute;inset:0;border-radius:inherit;background:radial-gradient(130px 64px at 0 0,rgba(255,255,255,.18),transparent 70%);pointer-events:none}'
	. '@media(max-width:999px){html body .mxa.mxn.mxn-t .mxpt{display:flex!important;flex-direction:column!important;justify-content:space-evenly!important;min-height:calc(100svh - 340px)!important;padding:12px 8px 14px!important}html body .mxa.mxn.mxn-t .mxpt .mxpt-r{display:grid!important;grid-template-columns:repeat(6,minmax(0,1fr))!important;gap:14px 4px!important;align-items:start!important}html body .mxa.mxn.mxn-t .mxpt .mxpt-r>*{grid-column:span 2}html body .mxa.mxn.mxn-t .mxpt .mxpt-p>svg{max-width:104px!important}html body .mxa.mxn.mxn-t .mxpt .mxpt-p b{font-size:.8rem!important;letter-spacing:0!important}html body .mxa.mxn.mxn-t .mxpt .mxpt-p small{display:block!important;font-size:.68rem!important}html body .mxa.mxn.mxn-t .mxpt .mxpt-n{margin-top:10px!important;gap:8px!important}html body .mxa.mxn.mxn-t .mxpt .mxpt-n>*{min-height:50px!important;font-size:.76rem!important;gap:4px!important;padding:4px 4px!important;line-height:1.15!important;white-space:normal!important;text-align:center!important;overflow:hidden!important;min-width:0!important}html body .mxa.mxn.mxn-t .mxpt .mxpt-n>* svg{flex:none;width:16px!important;height:16px!important}}'
	. '</style>';
}
// App und Handy: der Link /community/?labor=1 führt auf die App-Startseite, damit sich dort das Labor-Fenster öffnet (auf der BaseCamp-Seite der App gibt es das Fenster nicht)
add_action( 'template_redirect', function () {
	$kk = ''; foreach ( array( 'labor', 'atlas', 'mehr', 'lernen', 'finden' ) as $q ) { if ( ! empty( $_GET[ $q ] ) ) { $kk = $q; break; } }
	if ( '' === $kk || ! empty( $_GET['ansicht'] ) || ! is_user_logged_in() ) { return; }
	if ( ! function_exists( 'mxco_is_page' ) || ! mxco_is_page() || ! function_exists( 'mxa_ist_app' ) || ! mxa_ist_app() || mxa_seite_hat() ) { return; }
	wp_safe_redirect( add_query_arg( $kk, 1, mxa_start_url() ) ); exit;
}, 5 );
// Links für die untere Leiste der App: /community/?atlas=1 (früher ?lernen=1) und /community/?mehr=1 öffnen auf jeder Community-Seite die Karte "Atlas" bzw. "Mehr"
add_action( 'wp_footer', function () {
	if ( ! is_user_logged_in() || ! function_exists( 'mxco_url' ) ) { return; }
	$mehr = ! empty( $_GET['mehr'] );
	if ( ! $mehr && empty( $_GET['atlas'] ) && empty( $_GET['lernen'] ) ) { return; }
	$uid = get_current_user_id(); $t = array();
	if ( $mehr ) {
		$titel = 'Mehr'; $rand = '#a78bfa';
		$t[] = array( '🔥', 'Meine Woche', 'Serie, aktive Tage, was auffällt', '#f0a04b', function_exists( 'mxfn_ziel' ) ? mxfn_ziel( 'tag' ) : mxco_url() );
		$t[] = array( '📖', 'Talk &amp; Austausch', 'Beiträge und Gespräche', '#6aa7ff', mxco_url( array( 'ansicht' => 'lesen' ) ) );
		if ( function_exists( 'mxfv_kachel_link' ) ) { $t[] = array( '🔎', 'Finden &amp; Verstehen', 'Archiv &amp; Auswertung', '#9c6b4a', mxfv_kachel_link() ); }
		$t[] = array( '⚙️', 'Konto &amp; Settings', 'Dein Konto und alle Einstellungen', '#9aa3b8', mxco_url( array( 'ansicht' => 'einstellungen' ) ) );
	} else {
		$titel = 'Atlas'; $rand = '#f3c46a';
		$en = mxco_url( array( 'ansicht' => 'entdecken' ) );
		if ( ( ! function_exists( 'mxps_academy_bc' ) || mxps_academy_bc() ) ) { $t[] = array( '🎓', 'Academy', 'Astralreisen, Dissoziation, Luzides Träumen, Hypnagoge Zustände', '#f3c46a', function_exists( 'mxacd_url' ) ? mxacd_url() : mxco_url( array( 'ansicht' => 'academy' ) ) ); }
		if ( function_exists( 'mxfrei_alle' ) ) { foreach ( mxfrei_alle( $uid ) as $a ) { $t[] = array( $a[0], $a[1], $a[2], $a[3], '#' === $a[4] ? $en : $a[4] ); } }
	}
	$h = '<style>#mxlq{position:fixed;inset:0;z-index:2147483000;background:rgba(5,3,15,.78);display:flex;align-items:center;justify-content:center;padding:16px}#mxlq[hidden]{display:none!important}#mxlq .c{position:relative;width:100%;max-width:520px;max-height:92vh;overflow:auto;box-sizing:border-box;padding:18px 16px 16px;border-radius:22px;border:1.5px solid ' . $rand . ';background:#120d33;color:#fff;font-family:inherit}#mxlq h3{margin:0 0 12px;font-size:1.3rem;color:#fff}#mxlq .x{position:absolute;top:10px;right:10px;width:36px;height:36px;border-radius:50%;border:1px solid rgba(255,255,255,.3);background:rgba(255,255,255,.08);color:#fff;font-size:16px;cursor:pointer}#mxlq .g{display:grid;gap:8px}#mxlq a{display:flex;align-items:center;gap:12px;min-height:60px;padding:8px 14px;box-sizing:border-box;border-radius:16px;border:1.5px solid var(--dc);background:rgba(255,255,255,.06);color:#fff!important;text-decoration:none!important}#mxlq a i{font-style:normal;font-size:24px}#mxlq a span{display:flex;flex-direction:column;gap:1px}#mxlq a b{font-size:.98rem}#mxlq a small{font-size:.76rem;color:#e3defa}' . ( $mehr ? '' : '@media(min-width:700px){#mxlq .g{grid-template-columns:1fr 1fr}}' ) . '</style>'
		. '<div id="mxlq"><div class="c" role="dialog" aria-label="' . esc_attr( $titel ) . '"><button type="button" class="x" aria-label="Schließen" onclick="mxlqZu();return false">&#10005;</button><h3>' . esc_html( $titel ) . '</h3><div class="g">';
	foreach ( $t as $x ) { $h .= '<a style="--dc:' . esc_attr( $x[3] ) . '" href="' . esc_url( $x[4] ) . '"><i>' . $x[0] . '</i><span><b>' . $x[1] . '</b><small>' . esc_html( $x[2] ) . '</small></span></a>'; }
	if ( ! $mehr && function_exists( 'mxfrei_alle' ) ) { $h .= '</div><a class="mxlq-all" style="--dc:#f0c862;display:flex;align-items:center;justify-content:center;gap:8px;min-height:54px;margin-top:12px;border-radius:16px;border:0;background:#f0c862!important;color:#2a1c00!important;font-weight:800;font-size:1.05rem;text-decoration:none!important" href="' . esc_url( mxco_url( array( 'ansicht' => 'entdecken' ) ) ) . '">Ganzes Entdecken öffnen &rarr;</a><div>'; }
	echo $h . '</div></div></div><script>window.mxlqZu=function(){var o=document.getElementById("mxlq");if(o)o.hidden=true;try{var u=new URL(location.href);["atlas","lernen","mehr"].forEach(function(k){u.searchParams.delete(k)});history.replaceState(null,"",u.toString())}catch(e){}if(history.length>1){history.back()}};document.addEventListener("keydown",function(e){if(e.key==="Escape"){window.mxlqZu()}});var b=document.getElementById("mxlq");if(b)b.addEventListener("click",function(e){if(e.target===b)window.mxlqZu()});</script>';
}, 99 );
// Willkommenskarte: erscheint nur beim ersten Besuch neuer Mitglieder (Konto jünger als 14 Tage); mit ?willkommen=1 lässt sie sich zum Ansehen erzwingen
add_action( 'template_redirect', function () {
	if ( empty( $_GET['mxw'] ) || ! is_user_logged_in() ) { return; }
	update_user_meta( get_current_user_id(), 'mxa_willkommen', 1 );
	$z = '1' === (string) $_GET['mxw'] && function_exists( 'mxdl_url' ) ? mxdl_url() : mxa_start_url();
	wp_safe_redirect( $z ); exit;
}, 4 );
function mxa_willkommen_html( $uid ) {
	if ( ! $uid ) { return ''; }
	$u = get_userdata( $uid );
	$neu = $u && ( time() - strtotime( $u->user_registered ) ) < 14 * DAY_IN_SECONDS && ! get_user_meta( $uid, 'mxa_willkommen', true );
	if ( ! $neu && empty( $_GET['willkommen'] ) ) { return ''; }
	if ( function_exists( 'mxon_html' ) ) { return mxon_html( $uid ); }
	$st = function_exists( 'mxa_start_url' ) ? mxa_start_url() : home_url( '/community/' );
	$vn = $u ? trim( (string) $u->first_name ) : '';
	return '<style>#mxw-ov{position:fixed;inset:0;z-index:2147482500;background:rgba(5,3,15,.82);display:flex;align-items:center;justify-content:center;padding:16px}#mxw-ov .c{position:relative;width:100%;max-width:440px;box-sizing:border-box;padding:24px 20px 20px;border-radius:24px;border:1.5px solid #f0c862;background:#120d33;color:#fff;text-align:center}#mxw-ov h3{margin:0 0 10px;font-size:1.45rem;color:#fff}#mxw-ov p{margin:0 0 18px;font-size:1rem;line-height:1.5;color:#e3defa}#mxw-ov .go{display:block;padding:14px;border-radius:14px;background:#f0c862;color:#2a1c00!important;font-weight:800;font-size:1.05rem;text-decoration:none!important}#mxw-ov .sp{display:inline-block;margin-top:12px;color:#bdb2f0!important;font-size:.9rem;text-decoration:none!important}#mxw-ov .x{position:absolute;top:10px;right:10px;width:34px;height:34px;border-radius:50%;border:1px solid rgba(255,255,255,.3);background:rgba(255,255,255,.08);color:#fff!important;text-decoration:none!important;display:grid;place-items:center}</style>'
		. '<div id="mxw-ov"><div class="c" role="dialog" aria-label="Willkommen"><a class="x" href="' . esc_url( add_query_arg( 'mxw', 2, $st ) ) . '" aria-label="Schließen">&#10005;</a><h3>Willkommen im BaseCamp' . ( '' !== $vn ? ', ' . esc_html( $vn ) : '' ) . '</h3>'
		. '<p>Du musst nichts auf einmal verstehen.<br>Starte mit der Sonne: &bdquo;Mein Tag&ldquo; zeigt dir jeden Tag ein paar kleine Schritte.</p>'
		. '<a class="go" href="' . esc_url( add_query_arg( 'mxw', 1, $st ) ) . '">Los geht&rsquo;s</a><a class="sp" href="' . esc_url( add_query_arg( 'mxw', 2, $st ) ) . '">Später</a></div></div>';
}
// Zähler: auf der Startseite steht nur eine schmale Leiste mit großem Plus; sie öffnet eine Karte, in der jeder Zähler eine breite Zeile mit großem Plus-Knopf ist
function mxa_ch_anker( $chd ) {
	if ( empty( $chd ) ) { return ''; }
	return '<a class="mxt-ch" data-mxfn="challenge"' . ( '' !== $chd['u'] ? ' href="' . esc_url( $chd['u'] ) . '"' : '' ) . ' style="--p:' . (int) $chd['p'] . '"><span class="rg"><span>' . (int) $chd['p'] . '%</span></span><span class="tx"><small>&#129309; Wochenchallenge</small><b>' . esc_html( $chd['tt'] ) . '</b>' . ( preg_match( '/^\d+ von \d+/', $chd['t1'], $mz ) ? '<u class="zn">' . esc_html( $mz[0] ) . '</u>' : '' ) . ( preg_match( '/noch \d+ von 7 Tagen?/', $chd['t0'], $m1 ) ? '<u class="rt">' . esc_html( $m1[0] ) . '</u>' : '' ) . '</span><span class="st">' . ( preg_match( '/^\d+ von \d+/', $chd['t1'], $m0 ) ? '<b>' . esc_html( $m0[0] ) . '</b>' : '' ) . '<br>' . preg_replace( '/ &middot; Dein Beitrag.*$/', '', $chd['t2'] ) . '</span></a>';
}
// Drei Kacheln in einer Zeile (Frage an FLUX, Tageskarte, Talk)
function mxa_top3_kacheln( $uid, $kl, $chd = array() ) {
	$t = array();
	$cht = '';
	if ( ! empty( $chd ) ) {
		$cr = preg_match( '/noch (\d+) von 7 Tagen?/', $chd['t0'], $cm ) ? ( 1 === (int) $cm[1] ? 'noch 1 Tag' : 'noch ' . (int) $cm[1] . ' Tage' ) : ( preg_match( '/^\d+ von \d+/', $chd['t1'], $cm ) ? $cm[0] : '' );
		$cht = '<a class="mxt3-k mxt3-ct dkmi" data-mxfn="challenge"' . ( '' !== $chd['u'] ? ' href="' . esc_url( $chd['u'] ) . '"' : '' ) . ' style="--p:' . (int) $chd['p'] . '"><span class="rg"><span>' . (int) $chd['p'] . '%</span></span><em>Challenge</em><b>' . esc_html( $chd['tt'] ) . '</b><small>' . esc_html( $cr ) . '</small></a>';
	}
	if ( function_exists( 'mxfrei_alle' ) ) {
		foreach ( mxfrei_alle( $uid ) as $ea ) {
			if ( 'FLUX' === $ea[1] ) { $t[0] = array( '<i>' . $ea[0] . '</i>', 'Frage an FLUX', 'Frage der Woche', $ea[4], $ea[5] ); }
			elseif ( 'Tageskarte' === $ea[1] ) { $t[1] = array( '<i>&#127183;</i>', 'Tageskarte', 'Impuls für heute', $ea[4], $ea[5] ); }
		}
	}
	$tu = function_exists( 'mxco_tabs_liste' ) && isset( mxco_tabs_liste()['lesen'][1] ) ? mxco_tabs_liste()['lesen'][1] : ( function_exists( 'mxco_url' ) ? mxco_url( array( 'ansicht' => 'lesen' ) ) : '' );
	if ( '' !== $tu ) { $t[2] = array( '<i>&#128214;</i>', 'Talk', 'Beiträge &amp; Gespräche', $tu, '' ); }
	if ( ! $t && '' === $cht ) { return ''; }
	ksort( $t ); $x = $cht;
	foreach ( $t as $k ) { $x .= '<a class="mxt3-k dkmi" href="' . esc_url( $k[3] ) . '"' . $k[4] . '>' . $k[0] . '<b>' . $k[1] . '</b><small>' . $k[2] . '</small></a>'; }
	return '<div class="mxt3 ' . $kl . '" aria-label="Schnellzugriff"><p class="mxt3-h">Heute für dich</p>' . $x . '</div>';
}
// Außerhalb der rechten Spalte: am Handy ganz oben die drei Kacheln, am Computer links über dem Orbit die Zähler
function mxa_top3( $uid, $zk = true, $chd = array() ) {
	$c = 'html body .mxa.mxn .mxt3';
	$r = 'html body .mxa.mxn.mxn-t a.mxt-ch.mxt3c';
	$css = '<style>' . $c . '{display:flex;flex-wrap:wrap;gap:6px;width:100%;box-sizing:border-box;margin:2px 0 4px}'
	. $c . '.mxt3-o{display:none!important}' . $c . '.mxt3-i{display:flex;order:-3}'
	. $c . ' a.mxt3-k{flex:1 1 0;min-width:0;display:flex!important;flex-direction:column;align-items:center;justify-content:center;gap:1px;min-height:74px;padding:6px 4px;box-sizing:border-box;border-radius:14px;text-align:center;text-decoration:none!important;background:linear-gradient(165deg,rgba(255,255,255,.07),rgba(255,255,255,0) 32%),linear-gradient(180deg,#0b0b0f,#020203)!important;border:1px solid #dec892!important;box-shadow:0 0 8px rgba(222,200,146,.3)!important;color:#fff!important}'
	. $c . ' a.mxt3-k i{font-style:normal;font-size:1.5rem;line-height:1}' . $c . ' a.mxt3-k b{font-size:.84rem;line-height:1.15;color:#f1ede4!important;-webkit-text-fill-color:#f1ede4!important;white-space:nowrap}'
	. $c . ' a.mxt3-k small{font-size:.64rem;line-height:1.15;font-weight:600;color:#ebd38f!important;-webkit-text-fill-color:#ebd38f!important}'
	// Challenge: cremefarbene Karte mit goldenem Rand, links Ring, in der Mitte Titel, rechts der Stand
	. $r . '{order:-2;display:flex!important;align-items:center!important;gap:12px!important;width:100%!important;box-sizing:border-box!important;min-height:68px!important;height:auto!important;padding:10px 14px!important;margin:0!important;border-radius:16px!important;background:linear-gradient(180deg,#f8f2e4,#eee5cf)!important;border:1px solid #af8e3f!important;box-shadow:0 2px 10px rgba(0,0,0,.25),inset 0 1px 0 rgba(255,255,255,.7)!important;text-decoration:none!important}'
	. $r . ' *{text-decoration:none!important}' . $r . ' .rg{flex:0 0 46px!important;width:46px!important;height:46px!important;background:conic-gradient(#b98f2e calc(var(--p)*1%),rgba(0,0,0,.12) 0)!important}' . $r . ' .rg span{width:37px!important;height:37px!important;background:#f8f2e4!important;color:#6b5217!important;-webkit-text-fill-color:#6b5217!important;font-size:.72rem!important}'
	. $r . ' .tx{flex:1 1 auto!important;min-width:0!important;gap:2px!important}' . $r . ' .tx u{display:none!important}'
	. $r . ' .tx small{color:#8a6a1f!important;-webkit-text-fill-color:#8a6a1f!important;white-space:nowrap!important;font-size:.64rem!important;letter-spacing:.08em!important}'
	. $r . ' .tx b{color:#1a1530!important;-webkit-text-fill-color:#1a1530!important;font-size:1.15rem!important;font-family:Georgia,serif!important;line-height:1.15!important}'
	. $r . ' .st{display:block!important;flex:0 0 auto!important;text-align:right!important;font-size:.72rem!important;line-height:1.35!important;color:#6b5a30!important;-webkit-text-fill-color:#6b5a30!important;white-space:nowrap!important}'
	. $r . ' .st b{display:block!important;font-size:.98rem!important;font-weight:800!important;color:#1a1530!important;-webkit-text-fill-color:#1a1530!important}'
	. $r . '.mxt3c-o{order:1}' . $r . '.mxt3c-i{display:none!important}'
	. '@media(min-width:1000px){' . $r . '.mxt3c-o{display:none!important}' . $r . '.mxt3c-i{display:flex!important}html body .mxa.mxn .mxt3 a.mxt3-k{min-height:84px}html body .mxa.mxn .mxt3 a.mxt3-k b{font-size:1rem}html body .mxa.mxn .mxt3 a.mxt3-k small{font-size:.74rem}'
	. 'html body .mxa.mxn.mxn-t .mxt-r{grid-column:2!important;grid-row:2/span 4!important;align-self:start!important}html body .mxa.mxn.mxn-t .mxo-w{grid-row:2/span 4!important;margin-top:0!important;position:relative!important;top:78px!important}}@media(max-width:999px){html body .mxa.mxn.mxn-t .mxo-w{margin-bottom:29px!important}}'
	. $c . ' a.mxt3-k.mxt3-ct{background:linear-gradient(180deg,#f8f2e4,#eee5cf)!important;border:1px solid #af8e3f!important;box-shadow:0 2px 8px rgba(0,0,0,.25)!important}'
	. $c . ' a.mxt3-ct .rg{display:flex;align-items:center;justify-content:center;flex:0 0 auto;width:34px;height:34px;border-radius:50%;background:conic-gradient(#b98f2e calc(var(--p)*1%),rgba(0,0,0,.14) 0)}'
	. $c . ' a.mxt3-ct .rg span{display:flex;align-items:center;justify-content:center;width:27px;height:27px;border-radius:50%;background:#f8f2e4;color:#6b5217;-webkit-text-fill-color:#6b5217;font-size:.55rem;font-weight:800}'
	. $c . ' a.mxt3-ct em{font-style:normal;font-weight:800;font-size:.62rem;letter-spacing:.08em;text-transform:uppercase;color:#8a6a1f;-webkit-text-fill-color:#8a6a1f;line-height:1.1}'
	. $c . ' a.mxt3-ct b{overflow:hidden;display:-webkit-box;-webkit-line-clamp:1;-webkit-box-orient:vertical;white-space:normal;color:#1a1530!important;-webkit-text-fill-color:#1a1530!important}' . $c . ' a.mxt3-ct small{color:#6b5217!important;-webkit-text-fill-color:#6b5217!important}'
	. '@media(max-width:999px){' . $c . ' a.mxt3-k{padding:6px 2px;min-height:78px}' . $c . ' a.mxt3-k b{font-size:.68rem;white-space:normal}' . $c . ' a.mxt3-k small{font-size:.56rem}' . $c . ' a.mxt3-k i{font-size:1.35rem}}'
	. $c . ' p.mxt3-h{flex:0 0 100%;margin:0;padding:7px 12px;border-radius:10px;box-sizing:border-box;background:linear-gradient(180deg,#ebd38f,#d1ab56);color:#1a1200;-webkit-text-fill-color:#1a1200;font-size:.8rem;font-weight:800;letter-spacing:.06em;text-transform:uppercase;line-height:1.2}@media(max-width:999px){' . $c . ' p.mxt3-h{display:none!important}}'
	. 'html body .mxa.mxn.mxn-t .mxt-r div.mxn-dock .dkg2 p.dkh{background:linear-gradient(180deg,#ebd38f,#d1ab56)!important;color:#1a1200!important;-webkit-text-fill-color:#1a1200!important}'
	. '</style>';
	return $css . mxa_top3_kacheln( $uid, 'mxt3-o', $chd ) . ( $zk ? mxa_zk_streifen( $uid, true, 'o' ) : '' );
}
// Innerhalb der rechten Spalte, ganz oben: Handy Zähler, Computer die drei Kacheln; dazu immer die Challenge als cremefarbene Zeile
function mxa_rechts_oben( $uid, $chd, $zk ) {
	return mxa_top3_kacheln( $uid, 'mxt3-i', $chd ) . ( $zk ? mxa_zk_streifen( $uid, true, 'i' ) : '' );
}
// Die Zähler direkt auf der Startseite: eine Reihe kleiner Kacheln unter dem Orbit (ein bis fünf, mittig), jede mit Zahl und Plus
function mxa_zk_streifen( $uid, $da = true, $v = 'n' ) {
	if ( ! $da || ! function_exists( 'mxa_zk_zeilen' ) ) { return ''; }
	$z = mxa_zk_zeilen( $uid, true );
	if ( '' === $z || false === strpos( $z, 'mxn-zw' ) ) { return ''; }
	$z = str_replace( array( '<div class="mxn-zs">', '<!--CHZ-->' ), array( '<div class="mxzs mxzs-' . $v . '" aria-label="Deine Zähler">', '' ), $z );
	$c = 'html body .mxa.mxn .mxzs';
	$css = '<style>' . $c . '{display:flex!important;flex-wrap:nowrap!important;justify-content:center;gap:5px;order:2;grid-column:1/-1!important;grid-row:auto!important;width:100%;box-sizing:border-box;margin:2px 0 0!important;padding:0!important;background:none!important;border:0!important}'
	. $c . ' .mxn-zw{position:relative!important;display:block!important;flex:0 1 104px;min-width:0;box-sizing:border-box;border-radius:12px;background:linear-gradient(180deg,#f8f2e4,#eee5cf)!important;border:1px solid #af8e3f!important;box-shadow:0 2px 8px rgba(0,0,0,.25),inset 0 1px 0 rgba(255,255,255,.7)!important;overflow:hidden}'
	. $c . ' .mxn-zw,' . $c . ' .mxn-zw a.mxn-z{background:linear-gradient(165deg,rgba(255,255,255,.07),rgba(255,255,255,0) 32%),linear-gradient(180deg,#0b0b0f,#020203)!important;border:1px solid #dec892!important;box-shadow:0 0 8px rgba(222,200,146,.3)!important}' . $c . ' .mxn-zw *{color:#f6efdc!important;-webkit-text-fill-color:#f6efdc!important;font-weight:800!important}' . $c . '.mxzs-i{margin-bottom:12px!important}@media(max-width:999px){' . $c . '.mxzs-i{margin-bottom:0!important}html body .mxa.mxn .mxt3.mxt3-i{margin-top:-6px!important}}'
	. $c . ' .mxn-zw.mxn-chw,' . $c . ' .mxn-zw.mxn-kt,' . $c . ' .mxn-zlink,' . $c . ' .mxn-xt,' . $c . ' a.mxn-ed{display:none!important}'
	. $c . ' a.mxn-z{position:static!important;display:flex!important;flex-direction:column!important;align-items:center!important;justify-content:center!important;gap:0!important;min-height:46px!important;height:auto!important;box-sizing:border-box!important;padding:4px 3px 3px!important;background:none!important;border:0!important;text-align:center!important;text-decoration:none!important;color:#fff!important;-webkit-text-fill-color:#fff!important}'
	. $c . ' a.mxn-z b{order:1;font-size:1.05rem!important;line-height:1.1!important;font-weight:800;color:#f6efdc!important;-webkit-text-fill-color:#f6efdc!important;white-space:nowrap}' . $c . ' a.mxn-z b small{font-size:.62rem!important;opacity:.9;color:#dec892!important;-webkit-text-fill-color:#dec892!important}'
	. $c . ' a.mxn-z>span{order:2;font-size:.64rem!important;line-height:1.15!important;font-weight:700;color:#ebd38f!important;-webkit-text-fill-color:#ebd38f!important;text-align:center!important;overflow-wrap:anywhere}'
	. $c . ' .mxn-pl{position:absolute!important;right:3px!important;top:3px!important;left:auto!important;width:17px!important;height:17px!important;line-height:16px!important;font-size:13px!important;border-radius:50%;background:linear-gradient(180deg,#ebd38f,#d1ab56);color:#2a1c00;text-align:center;font-style:normal;font-weight:800;z-index:3;pointer-events:none}'
	. $c . ' .mxn-zf,' . $c . ' .mxn-zf form{position:absolute!important;inset:0!important;margin:0!important}' . $c . ' .mxn-zf button{position:absolute!important;inset:0!important;width:100%!important;height:100%!important;min-height:0!important;margin:0!important;padding:0!important;background:transparent!important;border:0!important;box-shadow:none!important;color:transparent!important;font-size:0!important;cursor:pointer;border-radius:0!important}'
	. '@media(max-width:699px){' . $c . ' .mxn-zw{flex:1 1 0;max-width:20%}' . $c . ' a.mxn-z{min-height:62px!important;padding:5px 2px!important}' . $c . ' a.mxn-z>span{font-size:.58rem!important}' . $c . ' .mxn-ci u{font-size:.5rem!important}}'
	. $c . ' .mxn-zw a.mxn-z{height:100%!important}' . $c . ' a.mxn-z>span{word-break:normal!important;overflow-wrap:break-word!important}'
	. $c . ' .mxn-ci{display:block;width:100%;margin-top:5px;font-style:normal;text-align:center}' . $c . ' .mxn-ci i{display:block;position:relative;height:5px;border-radius:3px;background:rgba(255,255,255,.2);overflow:hidden;margin:0 4px 3px}' . $c . ' .mxn-ci i::after{content:"";position:absolute;left:0;top:0;bottom:0;width:calc(var(--p)*1%);background:linear-gradient(90deg,#ebd38f,#d1ab56)}'
	. $c . ' .mxn-zw .mxn-ci u{display:block;text-decoration:none!important;font-size:.58rem;line-height:1.2;font-weight:800;color:#ebd38f!important;-webkit-text-fill-color:#ebd38f!important}'
	. $c . ' .mxn-zw.mxn-hc,' . $c . ' .mxn-zw.mxn-hc a.mxn-z{background:linear-gradient(180deg,#f3dd9c,#d9b45e)!important;border-color:#af8e3f!important}' . $c . ' .mxn-zw.mxn-hc{box-shadow:0 0 0 1px #af8e3f,0 0 14px rgba(235,211,143,.55)!important}'
	. $c . ' .mxn-zw.mxn-hc *{color:#000!important;-webkit-text-fill-color:#000!important}' . $c . ' .mxn-zw.mxn-hc a.mxn-z *,' . $c . ' .mxn-zw.mxn-hc a.mxn-z>span,' . $c . ' .mxn-zw.mxn-hc a.mxn-z b small,' . $c . ' .mxn-zw.mxn-hc .mxn-ci u{color:#000!important;-webkit-text-fill-color:#000!important}' . $c . ' .mxn-zw.mxn-hc .mxn-ci i{background:rgba(0,0,0,.22)}' . $c . ' .mxn-zw.mxn-hc .mxn-ci i::after{background:#1a1200}' . $c . ' .mxn-zw.mxn-hc .mxn-pl{background:#1a1200!important;color:#f3dd9c!important;-webkit-text-fill-color:#f3dd9c!important}'
	. $c . '.mxzs-i{order:-4}' . $c . '.mxzs-o{display:none!important}'
	. '@media(min-width:1000px){' . $c . '.mxzs-i .mxn-zw{flex:1 1 0;max-width:none}' . $c . '.mxzs-i a.mxn-z{min-height:68px!important}' . $c . '.mxzs-i a.mxn-z b{font-size:1.2rem!important}' . $c . '.mxzs-i a.mxn-z>span{font-size:.72rem!important}}'
	. '</style>';
	return ( 'i' === $v ? '' : $css ) . $z;
}
function mxa_zk_leiste() {
	return '<button type="button" class="mxzk-bar" data-mxzk="1" aria-haspopup="dialog"><i aria-hidden="true">+</i><span><b>Zähler</b><small>Zähle deine bewussten Momente</small></span><u aria-hidden="true">&rsaquo;</u></button>';
}
function mxa_zk_karte() {
	$css = '<style>.mxa.mxn .mxn-zs{display:none!important}'
	. '.mxa.mxn .mxzk-bar,.mxa.mxn .mxzk-bar:hover,.mxa.mxn .mxzk-bar:focus{display:flex;align-items:center;gap:12px;width:100%;min-height:58px;box-sizing:border-box;margin:0;padding:6px 16px 6px 8px;border-radius:18px!important;background:linear-gradient(160deg,rgba(45,212,191,.32),rgba(45,212,191,.15))!important;border:1.5px solid rgba(45,212,191,.85)!important;box-shadow:none!important;color:#fff!important;font:inherit;text-align:left;cursor:pointer;-webkit-tap-highlight-color:transparent}'
	. '.mxzk-bar i{flex:none;width:44px;height:44px;border-radius:50%;background:#f0c862;color:#1b1533;font-style:normal;font-weight:800;font-size:28px;line-height:42px;text-align:center}.mxzk-bar span{flex:1;display:flex;flex-direction:column;gap:1px;min-width:0}.mxzk-bar b{font-size:1.05rem;line-height:1.15;color:#fff}.mxzk-bar small{font-size:.78rem;line-height:1.15;color:#fff;opacity:.92}.mxzk-bar u{text-decoration:none;font-size:24px;line-height:1;color:#fff}'
	. '@media(min-width:1000px){.mxa.mxn .mxzk-bar{grid-column:2!important;grid-row:2!important;align-self:start}}'
	. '#mxzk-ov{position:fixed;inset:0;z-index:99999;display:flex;align-items:flex-end;justify-content:center;background:rgba(5,3,18,.72)}#mxzk-ov[hidden]{display:none!important}'
	. '.mxzk-sh{position:relative;width:100%;max-width:720px;max-height:88vh;overflow:auto;box-sizing:border-box;padding:16px 14px calc(18px + env(safe-area-inset-bottom));border-radius:24px 24px 0 0;background:linear-gradient(180deg,#17414c,#101c36);border:1.5px solid rgba(45,212,191,.85);border-bottom:0;color:#fff;font-family:inherit}'
	. '.mxzk-sh h3{margin:0 0 12px;padding:4px 50px 0 4px;font-size:20px;line-height:1.2;color:#fff}.mxzk-x,.mxzk-x:hover,.mxzk-x:focus{position:absolute;right:12px;top:12px;width:40px;height:40px;padding:0;border-radius:50%!important;border:0!important;background:rgba(255,255,255,.16)!important;color:#fff!important;font-size:24px;line-height:1;cursor:pointer}'
	. '@media(min-width:700px){#mxzk-ov{align-items:center}.mxzk-sh{border-radius:22px;border-bottom:1.5px solid rgba(45,212,191,.85);padding-bottom:18px}}'
	. '#mxzk-ov .mxn-zs{display:grid!important;grid-template-columns:minmax(0,1fr)!important;grid-auto-flow:row!important;grid-auto-columns:auto!important;grid-auto-rows:auto!important;gap:8px!important;padding:0!important;margin:0!important;background:none!important;border:0!important;overflow:visible!important}'
	. '@media(min-width:700px){#mxzk-ov .mxn-zs{grid-template-columns:repeat(2,minmax(0,1fr))!important}}'
	. '#mxzk-ov .mxn-zw{position:relative!important;display:block!important;grid-column:auto!important;min-width:0!important;min-height:64px!important;width:auto!important;max-width:none!important;margin:0!important;border-radius:16px;background:rgba(255,255,255,.1);border:1px solid rgba(255,255,255,.3)}#mxzk-ov .mxn-zw.mxn-chw,#mxzk-ov .mxn-zw.mxn-kt{display:none!important}'
	. '#mxzk-ov a.mxn-z{position:static!important;display:flex!important;flex-direction:row-reverse!important;align-items:center!important;justify-content:space-between!important;gap:10px!important;min-height:64px!important;height:auto!important;box-sizing:border-box!important;padding:8px 76px 8px 16px!important;border-radius:16px!important;background:none!important;border:0!important;color:#fff!important;text-align:left!important;text-decoration:none!important}#mxzk-ov .mxn-ei a.mxn-z{padding-right:118px!important}'
	. '#mxzk-ov a.mxn-z b{font-size:1.3rem!important;line-height:1.1;color:#fff!important;white-space:nowrap}#mxzk-ov a.mxn-z b small{font-size:.82rem;color:#fff!important;opacity:.9}#mxzk-ov a.mxn-z>span{font-size:1rem!important;font-weight:700;line-height:1.2!important;color:#fff!important;overflow-wrap:normal!important;text-align:left}'
	. '#mxzk-ov .mxn-pl{position:absolute!important;right:10px!important;top:50%!important;left:auto!important;transform:translateY(-50%);width:52px!important;height:52px!important;line-height:50px!important;font-size:30px!important;border-radius:50%;background:#f0c862;color:#1b1533;text-align:center;z-index:3;pointer-events:none}'
	. '#mxzk-ov .mxn-zw a.mxn-ed{position:absolute!important;left:auto!important;right:70px!important;top:50%!important;transform:translateY(-50%);z-index:4;width:40px;height:40px;display:grid;place-items:center;font-size:18px!important;opacity:1!important;color:#f3e2ab!important;text-decoration:none!important}'
	. '#mxzk-ov .mxn-zf{position:absolute!important;inset:0!important;margin:0!important}#mxzk-ov .mxn-zf form{position:absolute!important;inset:0!important;margin:0!important}#mxzk-ov .mxn-zf button{position:absolute!important;inset:0!important;width:100%!important;height:100%!important;min-height:0!important;margin:0!important;padding:0!important;background:transparent!important;border:0!important;box-shadow:none!important;color:transparent!important;font-size:0!important;cursor:pointer;border-radius:16px!important;z-index:2}'
	. '#mxzk-ov .mxn-bo,#mxzk-ov .mxbo-st,#mxzk-ov .mxbo-st.mxbo-sp1{display:contents!important}'
	. '#mxzk-ov .mxbo-mt{position:relative!important;display:flex!important;flex-direction:row!important;flex-wrap:nowrap!important;align-items:center!important;justify-content:flex-start!important;gap:10px!important;min-height:64px!important;height:auto!important;width:auto!important;max-width:none!important;box-sizing:border-box!important;margin:0!important;padding:8px 76px 8px 16px!important;border-radius:16px!important;background:rgba(255,255,255,.1)!important;border:1px solid rgba(255,255,255,.3)!important;text-align:left!important;cursor:pointer}'
	. '#mxzk-ov .mxbo-mt .mi{display:none!important}#mxzk-ov .mxbo-mt .mn{order:1;flex:1 1 auto;margin:0!important;font-size:1rem!important;font-weight:700;line-height:1.2;color:#fff!important;text-align:left}#mxzk-ov .mxbo-mt .mz{order:2;font-size:1.3rem!important;font-weight:800;line-height:1.1;color:#fff!important}'
	. '#mxzk-ov .mxbo-mt .pl{position:absolute!important;right:10px!important;top:50%!important;left:auto!important;transform:translateY(-50%)!important;width:52px!important;height:52px!important;line-height:50px!important;font-size:30px!important;border-radius:50%!important;background:#f0c862!important;color:#1b1533!important;text-align:center;font-weight:800!important}'
	. '</style>';
	$h = '<div id="mxzk-ov" hidden><div class="mxzk-sh" role="dialog" aria-modal="true" aria-label="Zähler"><button type="button" class="mxzk-x" data-mxzk-zu="1" aria-label="Schließen">&times;</button><h3>Zähler</h3><div class="mxzk-in"></div>' . ( function_exists( 'mxfn_ek' ) ? mxfn_ek( get_current_user_id(), 'zaehler', '', 'dk' ) : '' ) . '</div></div>';
	$js = '<script>(function(){var o=document.getElementById("mxzk-ov");if(!o||o.getAttribute("data-js"))return;o.setAttribute("data-js","1");var z=document.querySelector(".mxa.mxn .mxn-zs,.mxsb-z .mxn-zs");if(z)o.querySelector(".mxzk-in").appendChild(z);'
	. 'function auf(){if(o.parentNode!==document.body)document.body.appendChild(o);o.hidden=false;document.documentElement.classList.add("mxl-lock")}function zu(){o.hidden=true;document.documentElement.classList.remove("mxl-lock")}'
	. 'document.addEventListener("click",function(e){if(!e.target.closest)return;if(e.target.closest("[data-mxzk]")){e.preventDefault();auf();return}if(!o.hidden&&(e.target===o||e.target.closest("[data-mxzk-zu]")))zu()});'
	. 'document.addEventListener("click",function(e){var b=e.target.closest&&e.target.closest("[data-mxzx-plus]");if(!b||b.disabled)return;e.preventDefault();b.disabled=true;var k=b.getAttribute("data-mxzx-plus"),f=new FormData();f.append("action","mxa_zx");f.append("k",k);f.append("n",b.getAttribute("data-n"));fetch(b.getAttribute("data-u"),{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){b.disabled=false;if(j&&j.success){try{document.dispatchEvent(new CustomEvent("mx:zahl",{detail:{k:k,n:j.data.n}}))}catch(zx){}}}).catch(function(){b.disabled=false})});'
	. 'document.addEventListener("mx:zahl",function(e){var d=e.detail||{};if(!/^[a-z0-9_]+$/.test(String(d.k)))return;[].forEach.call(document.querySelectorAll("[data-mxzx=\\""+d.k+"\\"]"),function(x){x.textContent=d.n})});'
	. 'document.addEventListener("keydown",function(e){if(e.key==="Escape"&&!o.hidden)zu()})})();</script>';
	return $css . ( function_exists( 'mxz_css_js' ) ? mxz_css_js() : '' ) . $h . $js; // mit Zähl-Skript: Zählen ohne Neuladen, die Karte bleibt offen
}
// Schlanke Leiste auf allen Unterseiten: Zurück, Zähler (öffnet die Karte), Check In und Labor. Am Computer stehen Check In und Labor in der Kreis-Reihe darunter.
function mxa_sub_leiste( $uid ) {
	if ( ! $uid || ! function_exists( 'mxz_liste' ) ) { return ''; }
	if ( function_exists( 'mxum_aktiv' ) && mxum_aktiv() ) { return ''; } // das einheitliche Menü ersetzt diese Leiste (seit 1.566.0)
	$zeilen = mxa_zk_zeilen( $uid, true );
	$ci = function_exists( 'mxdl_url' ) ? mxdl_url() : mxco_url( array( 'ansicht' => 'zaehler' ) );
	$css = '<style>.mxsb{display:grid;grid-template-columns:auto minmax(0,1.3fr) minmax(0,1fr) minmax(0,1fr);gap:6px;align-items:stretch;margin:0 0 10px}.mxsb .mxco-zt{min-height:52px;height:auto;padding:0 8px;flex-direction:column;gap:1px;font-size:11.5px;border-radius:14px}.mxsb .mxco-zt .zi{font-size:18px;line-height:1}'
	. '.mxsb .mxzk-bar,.mxsb .mxzk-bar:hover,.mxsb .mxzk-bar:focus{display:flex;align-items:center;gap:6px;width:100%;min-width:0;min-height:52px;box-sizing:border-box;margin:0;padding:4px 6px 4px 5px;border-radius:14px!important;background:linear-gradient(160deg,#17525a,#0f2a3d)!important;border:1.5px solid rgba(45,212,191,.9)!important;box-shadow:none!important;color:#fff!important;font:inherit;text-align:left;cursor:pointer;-webkit-tap-highlight-color:transparent}'
	. '.mxsb .mxzk-bar i{flex:none;width:32px;height:32px;border-radius:50%;background:#f0c862;color:#1b1533;font-style:normal;font-weight:800;font-size:22px;line-height:30px;text-align:center}.mxsb .mxzk-bar span{flex:1;display:flex;flex-direction:column;min-width:0}.mxsb .mxzk-bar b{font-size:14px;line-height:1.15;color:#fff;white-space:nowrap}.mxsb .mxzk-bar small,.mxsb .mxzk-bar u{display:none}'
	. '.mxsb a.mxsb-x{display:flex;flex-direction:column;align-items:center;justify-content:center;gap:1px;min-height:52px;box-sizing:border-box;padding:4px 3px;border-radius:14px;text-decoration:none!important;color:#fff!important;font-weight:800;font-size:12.5px;line-height:1.15;text-align:center;white-space:nowrap}.mxsb a.mxsb-x i{font-style:normal;font-size:18px;line-height:1}.mxsb a.mxsb-ci{background:linear-gradient(160deg,#5a4310,#2a1c00);border:1.5px solid rgba(240,200,98,.9)}.mxsb a.mxsb-lb{background:linear-gradient(160deg,#4b2a8a,#1d1244);border:1.5px solid rgba(167,139,250,.9)}'
	. '.mxsb-z{display:none!important}@media(max-width:700px){.mxsb{position:relative;z-index:5;padding:6px;border-radius:20px;background:linear-gradient(160deg,#2c1a78,#120a3a);border:1.5px solid rgba(167,139,250,.75);box-shadow:0 6px 20px rgba(30,16,90,.3);margin:0 0 10px}}'
	. '@media(min-width:701px){body:not(.mxapp) .mxsb a.mxsb-x{display:none}body:not(.mxapp):has(.mxa-mini) .mxsb{display:none}body:not(.mxapp) .mxsb{grid-template-columns:auto minmax(0,340px);justify-content:start}.mxa-mini a.k-zurueck i,.mxa-mini a.k-zaehler i{font-style:normal}.mxa-mini a.k-zurueck i{background:linear-gradient(135deg,#e9cf86,#b88a2e)!important;color:#241800!important;border-color:#b88a2e!important}.mxa-mini a.k-zaehler i{background:#f0c862!important;color:#1b1533!important;font-weight:800;font-size:28px!important}}</style>';
	$js = '<script>(function(){function g(){var m=document.querySelector(".mxa-mini"),w=document.querySelector(".mxsb");if(!m||!w||m.querySelector(".k-zaehler"))return;var z=document.querySelector(".mxco-zt");var a1=document.createElement("a");a1.className="k-zurueck";a1.href=z?z.getAttribute("href"):"#";a1.innerHTML="<i>\\u2190</i><span>Zur\\u00fcck</span>";var a2=document.createElement("a");a2.className="k-zaehler";a2.href="#";a2.setAttribute("data-mxzk","1");a2.innerHTML="<i>+</i><span>Z\\u00e4hler</span>";m.insertBefore(a2,m.firstChild);m.insertBefore(a1,m.firstChild)}if(document.readyState==="loading"){document.addEventListener("DOMContentLoaded",function(){setTimeout(g,50)})}else{setTimeout(g,50)}})();</script>';
	return $css . '<div class="mxsb">' . mxa_zk_leiste() . '<a class="mxsb-x mxsb-ci" href="' . esc_url( $ci ) . '"><i aria-hidden="true">&#9989;</i><span>Mein Tag</span></a><a class="mxsb-x mxsb-lb" href="' . esc_url( mxco_url( array( 'labor' => 1 ) ) ) . '" data-labor="1"><i aria-hidden="true">&#128300;</i><span>Labor</span></a></div><div class="mxsb-z">' . $zeilen . '</div>' . mxa_zk_karte() . mxa_labor_sheet() . $js;
}
// Labor: ein Fenster von unten mit den Werkzeugen Logbuch, Selbsterkenntnis, Matrix & Realität, Nachtjournal und Medialität (seit 1.515.0) (Planet „Labor“ im Orbit, in den Unterseiten als Knopf)
function mxa_labor_sheet() {
	static $f = false; if ( $f || ! is_user_logged_in() ) { return ''; } $f = true;
	$kl = array(
		array( 'privat', '📓', 'Logbuch', 'Wie geht es mir?, Tagebuch, Ernährung, Zyklus', '#ffd36e', '#3a2800', mxco_url( array( 'ansicht' => 'privat' ) ) ),
		array( 'beobachter', '🪞', 'Selbsterkenntnis', 'Wer ist am Steuer, Trigger, Glaubenssätze', '#ff8fb8', '#3a0a22', mxco_url( array( 'ansicht' => 'selbsterkenntnis' ) ) ),
		array( 'matrix', '🌀', 'Matrix & Realität', 'Reality Switch und Traumzeichen im Alltag', '#b9a6ff', '#1f1150', mxco_url( array( 'ansicht' => 'matrix' ) ) ),
		array( 'nachtlabor', '🌙', 'Nachtlabor', 'Träume, Klarträume, Astralreisen', '#8fd0ff', '#06263d', mxco_url( array( 'ansicht' => 'nachtlabor' ) ) ),
	);
	if ( function_exists( 'mxme_html' ) ) { $kl[] = array( 'medial', '✨', 'Medialität', 'Hellsinne, Telepathie, Telekinese', '#7fdcb6', '#06301f', mxco_url( array( 'ansicht' => 'medial' ) ) ); }
	$zw = array( 4 => 'vier', 5 => 'fünf', 6 => 'sechs' ); $zw = $zw[ count( $kl ) ] ?? (string) count( $kl );
	$h = '<div class="mxl-ov" id="mxl-ov" hidden><div class="mxl-bg" data-zu="1"></div><div class="mxl-sh" role="dialog" aria-modal="true" aria-label="Labor"><button type="button" class="mxl-x" data-zu="1" aria-label="Schließen">&times;</button><h3>🔬 Labor</h3><p>Deine ' . $zw . ' Werkzeuge für Bewusstsein und Träume</p>';
	$h .= '<div class="mxl-g">';
	foreach ( $kl as $k ) {
		$st = (string) mxa_kachel_status( $k[0] ); $ok = '' !== $st && 0 === strpos( $st, '✅' );
		if ( 'nachtlabor' === $k[0] ) { $txt = false !== strpos( $st, '✅ Traumjournal' ) ? '✓ Traum heute eingetragen' : 'Heute: noch offen'; }
		elseif ( 'beobachter' === $k[0] ) { $txt = $ok ? '✓ Start-Aspekt gesetzt' : 'Heute: noch offen'; }
		elseif ( 'matrix' === $k[0] ) { $txt = 'Festhalten, wenn dir etwas auffällt'; }
		elseif ( 'medial' === $k[0] ) { $txt = $ok ? '✓ Heute geübt' : 'Heute: noch offen'; }
		else { $txt = $ok ? '✓ ' . trim( str_replace( '✅', '', strtok( $st, "\n" ) ) ) : 'Heute: noch offen'; }
		$h .= '<a class="mxl-k" style="--c:' . $k[4] . ';--d:' . $k[5] . '" href="' . esc_url( $k[6] ) . '"><i class="mxl-ic" aria-hidden="true">' . $k[1] . '</i><b>' . esc_html( $k[2] ) . '</b><span class="mxl-ds">' . esc_html( $k[3] ) . '</span><small class="mxl-st' . ( $ok || 0 === strpos( $txt, '✓' ) ? ' ok' : '' ) . '">' . esc_html( $txt ) . '</small></a>';
	}
	$h .= '</div>';
	$h .= '</div></div>';
	$css = '<style>.mxl-ov[hidden]{display:none!important}.mxl-ov{position:fixed;inset:0;z-index:2147482000;display:flex;align-items:flex-end;justify-content:center}.mxl-bg{position:absolute;inset:0;background:rgba(10,7,30,.62)}'
	. '.mxl-sh{position:relative;width:100%;max-width:560px;max-height:calc(100vh - 40px);max-height:calc(100dvh - 40px);overflow:auto;padding:18px 16px calc(env(safe-area-inset-bottom,0px) + 120px);border-radius:26px 26px 0 0;background:linear-gradient(#241a58,#17113d);border-top:2px solid #6d55e8;color:#fff;animation:mxls .24s ease-out}@keyframes mxls{from{transform:translateY(30px);opacity:.4}to{transform:none;opacity:1}}'
	. '.mxl-sh h3{margin:0 0 2px;font-size:20px;color:#fff}.mxl-sh>p{margin:0 0 12px;font-size:13px;color:#bdb2f0}.mxl-x{position:absolute;right:12px;top:10px;width:34px;height:34px;border-radius:50%;border:0;background:rgba(255,255,255,.12);color:#fff;font-size:22px;line-height:1;cursor:pointer}'
	. '.mxl-t{position:relative;margin:0 0 12px;border:2px solid var(--c);border-radius:18px;overflow:hidden;background:rgba(255,255,255,.05)}.mxl-ta{display:block;color:#fff!important;text-decoration:none!important}.mxl-ta>b{display:block;padding:7px 14px;background:var(--c);color:var(--d);font-size:14px}'
	. '.mxl-in{display:flex;align-items:center;gap:12px;padding:12px 70px 12px 14px}.mxl-in em{font-style:normal;font-size:30px}.mxl-in>span{font-size:13px;line-height:1.35;color:#e6e1ff}.mxl-in small{display:block;margin-top:3px;font-size:12px;color:#bdb2f0}.mxl-in small.ok{color:#7ee2a4;font-weight:800}'
	. '.mxl-p{position:absolute;right:12px;bottom:12px;width:46px;height:46px;border-radius:50%;display:grid;place-items:center;background:var(--c);color:var(--d)!important;font-size:28px;font-weight:800;text-decoration:none!important;line-height:1}'
	. 'html.mxl-lock,html.mxl-lock body{overflow:hidden!important}@media(min-width:700px){.mxl-ov{align-items:center}.mxl-sh{padding-bottom:18px;border-radius:22px;border:1px solid rgba(255,255,255,.18)}}</style>';
	$js = '<script>(function(){var o=document.getElementById("mxl-ov");if(!o||o.getAttribute("data-js"))return;o.setAttribute("data-js","1");function auf(){if(o.parentNode!==document.body)document.body.appendChild(o);o.hidden=false;document.documentElement.classList.add("mxl-lock")}function zu(){o.hidden=true;document.documentElement.classList.remove("mxl-lock")}'
	. 'document.addEventListener("click",function(e){var a=e.target.closest?e.target.closest("[data-labor]"):null;if(a){e.preventDefault();e.stopPropagation();auf();return}if(e.target.closest&&e.target.closest("[data-zu]")&&!o.hidden){zu()}});'
	. 'document.addEventListener("keydown",function(e){if(e.key==="Escape"&&!o.hidden)zu();if((e.key==="Enter"||e.key===" ")&&e.target&&e.target.getAttribute&&e.target.getAttribute("data-labor")){e.preventDefault();auf()}});'
	. 'if(/[?&]labor=1/.test(location.search)){auf();try{var u=new URL(location.href);u.searchParams.delete("labor");history.replaceState(null,"",u.toString())}catch(x){}}})();</script>';
	return $css . $h . $js;
}
// Neue Startseite (nur angemeldet): Begrüßung, Orbit, Zähler, Aufgaben, Challenge, Kacheln, Blog
// Die Zähler-Zeilen (für die Zähler-Karte): auf der Startseite und, mit $sub, in der Leiste der Unterseiten
// Zusatz-Zähler in der Zähler-Karte: wie oft heute die Intention für die Nacht und der tragende Satz gesprochen wurden.
// Jede Zeile: Schlüssel, Titel, Stand heute, Ziel (0 = ohne), Text. Nur wenn der Punkt gewählt ist und es einen Eintrag gibt.
// Die Intention zählt mit demselben Zähler wie „Intention wiederholen“ im Nachtjournal und in Mein Tag (mxmr_iw, Ziel 10)
function mxa_zk_int_text( $uid ) {
	if ( ! function_exists( 'mxmr_intention' ) || ! function_exists( 'mxmr_iw_heute' ) ) { return ''; }
	if ( function_exists( 'mxci_zeilen' ) ) { $z = (array) mxci_zeilen( $uid ); if ( isset( $z['intention'] ) && ! $z['intention'] ) { return ''; } }
	return trim( (string) mxmr_intention( $uid )['text'] );
}
function mxa_zk_extra( $uid ) {
	$o = array();
	try {
		$it = mxa_zk_int_text( $uid ); if ( '' !== $it ) { $o[] = array( 'int', 'Intention für die Nacht', (int) mxmr_iw_heute( $uid ), (int) mxmr_iw_ziel(), $it ); }
		if ( function_exists( 'mxjz_sz' ) && (int) $uid === (int) get_current_user_id() ) { $q = mxjz_sz( $uid ); if ( is_array( $q ) ) { $o[] = array( 'satz', 'Tragender Satz', (int) $q['n'], (int) $q['z'], (string) $q['t'] ); } }
	} catch ( \Throwable $e ) { return $o; }
	return $o;
}
// Nur für die Zähler-Karte: Intention und tragender Satz stehen immer da, wenn der Schalter an ist. Fehlt der Eintrag, kommt ein Hinweis zum Eintragen (Text leer, 6. Wert = Link)
function mxa_zk_extra_alle( $uid ) {
	$o = (array) mxa_zk_extra( $uid ); $h = array();
	foreach ( $o as $x ) { $h[ $x[0] ] = $x; }
	try {
		if ( ! isset( $h['int'] ) && function_exists( 'mxmr_intention' ) && function_exists( 'mxmr_iw_heute' ) ) {
			$an = true; if ( function_exists( 'mxci_zeilen' ) ) { $z = (array) mxci_zeilen( $uid ); if ( isset( $z['intention'] ) && ! $z['intention'] ) { $an = false; } }
			if ( $an ) { $h['int'] = array( 'int', 'Intention für die Nacht', 0, 0, '', mxco_url( array( 'ansicht' => 'nachtlabor' ) ), 'Intention setzen' ); }
		}
		if ( ! isset( $h['satz'] ) && function_exists( 'mxen_satz_eigen' ) && (int) $uid === (int) get_current_user_id() ) {
			$an = true; if ( function_exists( 'mxht_wahl' ) ) { $w = mxht_wahl( $uid ); if ( isset( $w['g_satz'] ) && ! $w['g_satz'] ) { $an = false; } } // ohne Satz gibt es den Punkt g_satz nicht, ausgeblendet nur bei ausdrücklichem Aus
			if ( $an && '' === (string) mxen_satz_eigen() ) { $h['satz'] = array( 'satz', 'Tragender Satz', 0, 0, '', function_exists( 'mxse_url' ) ? mxse_url( array( 'k' => 'heute', 's' => 'satz' ) ) : mxco_url(), 'Satz wählen' ); }
		}
	} catch ( \Throwable $e ) { return array_values( $h ); }
	return array_values( $h );
}
add_action( 'wp_ajax_mxa_zx', function () {
	check_ajax_referer( 'mxa_zx', 'n' ); $uid = get_current_user_id(); if ( ! $uid ) { wp_send_json_error(); }
	$k = sanitize_key( wp_unslash( $_POST['k'] ?? '' ) );
	if ( 'satz' === $k && function_exists( 'mxen_satz_plus' ) && function_exists( 'mxjz_sz' ) && null !== mxjz_sz( $uid ) ) { wp_send_json_success( array( 'n' => (int) mxen_satz_plus() ) ); }
	if ( 'int' === $k && '' !== mxa_zk_int_text( $uid ) && function_exists( 'mxmr_iw_plus' ) ) { wp_send_json_success( array( 'n' => (int) mxmr_iw_plus( $uid ) ) ); }
	wp_send_json_error();
} );
// Welche Zähler die Person ausgeblendet hat (Konto & Einstellungen, Zähler). Schlüssel: Kürzel des Zählers, x_int, x_satz, bo_a (Aspektwechsel), bo_s (Reality Switch)
function mxa_zk_aus( $uid ) { $m = get_user_meta( $uid, 'mxa_zk_aus', true ); return is_array( $m ) ? array_fill_keys( array_map( 'strval', $m ), 1 ) : array(); }
// Alle Zähler, die in der Zähler-Karte stehen können: Schlüssel => Name
// Die Zähler, die man in den Einstellungen ein- und ausblendet (seit 1.833.0: nur noch diese fünf)
function mxa_zk_sichtbar( $uid ) { $o = array(); $l = function_exists( 'mxz_liste' ) ? mxz_liste() : array(); foreach ( function_exists( 'mxz_karte_slugs' ) ? mxz_karte_slugs() : array() as $k ) { if ( isset( $l[ $k ] ) ) { $o[ $k ] = trim( (string) ( $l[ $k ]['icon'] ?? '' ) . ' ' . (string) $l[ $k ]['titel'] ); } } $a = mxa_zk_alle( $uid ); foreach ( array( 'x_int', 'x_satz' ) as $k ) { if ( isset( $a[ $k ] ) ) { $o[ $k ] = $a[ $k ]; } } return $o; }
function mxa_zk_alle( $uid ) {
	$o = array();
	if ( function_exists( 'mxz_liste' ) ) { foreach ( (array) mxz_liste() as $c ) { $o[ (string) $c['slug'] ] = trim( (string) ( $c['icon'] ?? '' ) . ' ' . (string) $c['titel'] ); } $ec = function_exists( 'mxz_eigen_c' ) ? mxz_eigen_c( $uid ) : null; if ( $ec ) { $o['eigen'] = trim( (string) ( $ec['icon'] ?? '' ) . ' ' . (string) $ec['titel'] ); } }
	if ( function_exists( 'mxmr_iw_heute' ) || function_exists( 'mxmr_intention' ) ) { $o['x_int'] = '🎯 Intention für die Nacht'; } if ( function_exists( 'mxjz_sz' ) || function_exists( 'mxen_satz_eigen' ) ) { $o['x_satz'] = '🌟 Tragender Satz'; }
	if ( function_exists( 'mxbo_uebersicht_html' ) ) { $o['bo_a'] = '🎭 Aspektwechsel'; $o['bo_s'] = '🔀 Reality Switch'; }
	return $o;
}
function mxa_zk_zeilen( $uid, $sub = false ) {
	$zsh = ''; $aus = mxa_zk_aus( $uid );
	if ( function_exists( 'mxz_liste' ) ) {
		$h = '<div class="mxn-zs">';
		$zl = array_intersect_key( mxz_liste(), array_flip( mxz_karte_slugs() ) ); $ec = null; // seit 1.833.0 nur Reality Check, Bewusst geworden, Dankbarkeit (plus Intention und tragender Satz unten)
		$chx = null; // laufende Wochenchallenge: ihr Zähler zeigt Stand und Resttage selbst
		if ( $sub && function_exists( 'mxtg_ch_aktuell' ) && function_exists( 'mxtg_ch_stand' ) && ( $cc = mxtg_ch_aktuell() ) && ( $cs = mxtg_ch_stand( $cc, $uid ) ) ) {
			$cr = max( 0, (int) round( ( strtotime( $cc['ende'] . ' 23:59:59 UTC' ) - strtotime( current_time( 'Y-m-d H:i:s' ) . ' UTC' ) ) / DAY_IN_SECONDS ) );
			$chx = array( (string) $cc['z'], (int) min( 100, $cs['pct'] ), (int) $cs['summe'] . ' von ' . (int) $cc['ziel'], 1 === $cr ? 'noch 1 Tag' : 'noch ' . $cr . ' Tage' );
		}
		foreach ( $zl as $c ) {
			if ( isset( $aus[ (string) $c['slug'] ] ) ) { continue; } // in den Einstellungen ausgeblendet
			$chi = ''; $chk = '';
			if ( $chx && $chx[0] === (string) $c['slug'] ) { $chk = ' mxn-hc'; $chi = '<em class="mxn-ci"><i style="--p:' . $chx[1] . '"></i><u>&#129309; Challenge</u><u>' . esc_html( $chx[2] ) . '</u><u>' . esc_html( $chx[3] ) . '</u></em>'; }
			$s = mxz_stand( $uid, $c ); $url = 'atem' === $c['slug'] ? mxco_url( array( 'ansicht' => 'zaehler', 'z' => 'atem' ) ) : mxz_url( $c );
			$kl = 'minuten' === $c['art'] ? 'Min' : (string) $s['klein']; $z = $c['slug']; $tp = 'tipp' === $c['art'];
			$h .= '<div class="mxn-zw' . ( ! empty( $c['eigen'] ) ? ' mxn-ei' : '' ) . $chk . '"><a class="mxn-z"' . ( '' !== $url ? ' href="' . esc_url( $url ) . '"' : '' ) . '><b><span data-mxz="' . esc_attr( $z ) . ':heute">' . esc_html( $s['heute_txt'] ) . '</span>' . ( '' !== $kl ? ' <small data-mxz="' . esc_attr( $z ) . ':klein">' . esc_html( $kl ) . '</small>' : '' ) . '</b><span>' . esc_html( $c['titel'] ) . '</span>' . $chi . '</a>';
			if ( ! empty( $c['eigen'] ) ) { $h .= '<a class="mxn-ed" href="' . esc_url( mxco_url( array( 'ansicht' => 'eigen' ) ) ) . '" aria-label="Eigenen Zähler ändern">&#9998;</a>'; }
			if ( $tp && function_exists( 'mxz_form' ) ) { $h .= '<div class="mxn-zf">' . mxz_form( 'mxz_plus', $c, '+ 1', '', array( 'art' => 'a', 'zurueck' => home_url( add_query_arg( null, null ) ) ) ) . '</div><i class="mxn-pl">+</i>'; } else { $h .= '<i class="mxn-pl">&rsaquo;</i>'; }
			$h .= '</div>';
		}
		foreach ( mxa_zk_extra_alle( $uid ) as $xz ) { // Intention und tragender Satz: immer bei Schalter an, ohne Eintrag mit Hinweis
			if ( isset( $aus[ 'x_' . $xz[0] ] ) ) { continue; }
			if ( ! empty( $xz[5] ) ) { $h .= '<div class="mxn-zw mxn-xz"><a class="mxn-z" href="' . esc_url( $xz[5] ) . '"><b><span>–</span></b><span>' . esc_html( $xz[1] ) . '<em class="mxn-xt">' . esc_html( $xz[6] ) . '</em></span></a><i class="mxn-pl">&rsaquo;</i></div>'; continue; }
			$h .= '<div class="mxn-zw mxn-xz" title="' . esc_attr( $xz[4] ) . '"><a class="mxn-z"><b><span data-mxzx="' . esc_attr( $xz[0] ) . '">' . (int) $xz[2] . '</span>' . ( $xz[3] ? ' <small>/ ' . (int) $xz[3] . '</small>' : '' ) . '</b><span>' . esc_html( $xz[1] ) . ( '' !== trim( (string) $xz[4] ) ? '<em class="mxn-xt">„' . esc_html( trim( (string) $xz[4] ) ) . '“</em>' : '' ) . '</span></a><div class="mxn-zf"><button type="button" data-mxzx-plus="' . esc_attr( $xz[0] ) . '" data-n="' . esc_attr( wp_create_nonce( 'mxa_zx' ) ) . '" data-u="' . esc_url( admin_url( 'admin-ajax.php' ) ) . '" aria-label="' . esc_attr( $xz[1] ) . ', plus 1">+ 1</button></div><i class="mxn-pl">+</i></div>';
		}
		$h .= '<!--CHZ-->';
		// Nur in der geöffneten Zähler-Karte sichtbar: Link zu den Einstellungen der Zähler
		if ( function_exists( 'mxse_url' ) ) { $h .= '<style>.mxn-zs .mxn-zlink,.mxn-zs .mxn-xt{display:none}#mxzk-ov .mxn-zs .mxn-xt{display:block;margin:4px 0 0;font-size:.86rem;font-weight:500;font-style:italic;line-height:1.3;color:#fff;opacity:.85;overflow-wrap:anywhere}#mxzk-ov .mxn-zs a.mxn-zlink{display:block;order:100;grid-column:1/-1;margin:4px 0 0;padding:10px 8px;text-align:center;font-size:14px;font-weight:700;color:#f0c862!important;text-decoration:underline!important}</style><a class="mxn-zlink" href="' . esc_url( mxse_url( array( 'k' => 'zaehler' ) ) ) . '">⚙️ Hier einstellen, welche Zähler angezeigt werden</a>'; }
		if ( ! $sub && function_exists( 'mxht_karte_btn' ) ) { $kb = mxht_karte_btn( $uid ); if ( '' !== $kb ) { $h .= '<div class="mxn-zw mxn-kt">' . $kb . '</div><script>(function(){var k=document.querySelector(".mxn-kt"),h=document.querySelector(".mxn-kopf");if(k&&h)h.appendChild(k)})();</script>'; } }
		$h .= '</div>'; $zsh = $h;
	}
	return $zsh;
}
function mxa_start_neu( $uid ) {
	$name = function_exists( 'mxco_name' ) ? mxco_name( $uid ) : wp_get_current_user()->display_name; $vn = trim( (string) strtok( (string) $name, ' ' ) );
	$std = (int) wp_date( 'G' ); $gr = $std < 5 ? 'Gute Nacht' : ( $std < 11 ? 'Guten Morgen' : ( $std < 18 ? 'Hallo' : 'Guten Abend' ) );
	$nwk = function_exists( 'mxnw_kachel' ) ? mxnw_kachel() : array( '', '' );
	$ht = function_exists( 'mxht_kachel' ) ? mxht_kachel( $uid ) : array( '', '' );
	$zh = function_exists( 'mxht_zahlen' ) ? mxht_zahlen( $uid ) : array( 0, 0, 0 );
	if ( function_exists( 'mxtg_perfekt_merken' ) ) { mxtg_perfekt_merken( $uid, (int) ( $zh[0] ?? 0 ), (int) ( $zh[1] ?? 0 ) ); } // alles geschafft: der Tag zählt als perfekter Tag
	$it = array();
	foreach ( mxa_kacheln() as $k ) { $p = explode( "\x01", (string) $k[2] ); $it[] = array( 'u' => $k[3], 'l' => $k[1], 'i' => $k[0], 'ok' => ! empty( $p[1] ) && 0 === strpos( $p[1], '✅' ) && false === strpos( $p[1], 'offen' ) && false === strpos( $p[1], 'fehlt' ), 'b' => false !== strpos( (string) $k[3], 'ansicht=academy' ) ? 'NEU' : '' ); }
	// Beobachter, Nachtlabor und Logbuch wohnen jetzt im Labor; Ruhepol und Mentor Portal sind Planeten im Orbit
	$it = array_values( array_filter( $it, function ( $x ) { return false === strpos( $x['u'], 'ansicht=beobachter' ) && false === strpos( $x['u'], 'ansicht=nachtlabor' ) && false === strpos( $x['u'], 'ansicht=privat' ) && false === strpos( $x['u'], 'ansicht=uebung' ) && 'Ruhepol' !== $x['l']; } ) );
	// Das Labor ist in der Übersicht in drei eigene Planeten aufgeteilt. Ruhepol und Mentor Portal stehen in der Leiste (Desktop rechts, Handy unten) und fehlen hier.
	foreach ( array( array( 'beobachter', 'Selbsterkenntnis', '🪞' ), array( 'matrix', 'Matrix & Realität', '🌀' ), array( 'nachtlabor', 'Nachtlabor', '🌙' ), array( 'privat', 'Logbuch', '📓' ), array( 'medial', 'Medialität', '✨' ) ) as $lb ) {
		if ( 'medial' === $lb[0] && ! function_exists( 'mxme_html' ) ) { continue; }
		$st = (string) mxa_kachel_status( $lb[0] );
		$it[] = array( 'u' => mxco_url( array( 'ansicht' => $lb[0] ) ), 'l' => $lb[1], 'i' => $lb[2], 'ok' => '' !== $st && 0 === strpos( $st, '✅' ) && false === strpos( $st, 'offen' ) && false === strpos( $st, 'fehlt' ), 'b' => ( 'medial' === $lb[0] && function_exists( 'mxme_neu' ) && mxme_neu( $uid ) ) ? 'NEU' : '', 'k' => $lb[0] ); // rotes „NEU“ am Planeten, für alle bis zum Stichtag in mxme_neu()
	}
	list( $orb, $rest ) = mxa_orbit_html( $it, false, $zh, true );
	// Seit 1.517.0: Mein Fortschritt hat keine eigene Kachel mehr. Auf der Startseite stehen Level (neben dem Namen), Meine Woche (in der Leiste), Meine Zähler (in der Zähler-Karte) und die Wochenchallenge; jede öffnet ihre Karte.
	$lvp = '';
	if ( function_exists( 'mxfn_blick' ) && function_exists( 'mxtg_werte' ) ) { try { $lb = mxfn_blick( $uid ); $lvp = ' <button type="button" class="mxn-lv" data-mxfn="level" aria-haspopup="dialog" aria-label="Level und Abzeichen öffnen">&#11088; Level' . ( ! empty( $lb['level'] ) ? ' ' . (int) $lb['level'] : '' ) . '</button>'; } catch ( \Throwable $e ) { $lvp = ''; } }
	$h = ( function_exists( 'mxfn_boot' ) ? mxfn_boot( $uid ) : '' ) . mxa_css() . mxa_css_kacheln() . mxa_css_neu() . '<style>.mxn-kopf .mxn-lv,.mxn-kopf .mxn-lv:hover,.mxn-kopf .mxn-lv:focus{all:unset;box-sizing:border-box!important;display:inline-block!important;vertical-align:middle;width:auto!important;min-height:30px;margin:0 0 4px 6px!important;padding:6px 12px!important;border-radius:999px!important;border:1px solid rgba(240,200,98,.8)!important;background:rgba(240,200,98,.18)!important;color:#f3e2ab!important;font:700 12.5px/1.3 system-ui,-apple-system,"Segoe UI",sans-serif!important;white-space:nowrap;cursor:pointer;box-shadow:none!important;text-transform:none!important;letter-spacing:0!important}.mxn-kopf .mxn-lv:focus-visible{outline:2px solid #f0c862;outline-offset:2px}</style><style>.entry-header,h1.entry-title,.ast-page-title,.page-title{display:none!important}</style><script>(function(){var u=navigator.userAgent||"";var f=/[?&]app=1/.test(location.search);var a=f||/wpmobile|wpmobileapp|; wv\\)/i.test(u)||(/(iPhone|iPad|iPod)/.test(u)&&!/Safari/.test(u))||window.navigator.standalone===true;if(a)document.documentElement.className+=" mxapp";})();</script>';
	$ewz = array( 'Du bist ewig, nur die Form wechselt.', 'Jeder Augenblick enthält das Unendliche.', 'Bewusstsein kennt weder Anfang noch Ende.', 'Das Universum atmet durch dich.', 'Du bist aus Sternenstaub gemacht.', 'Die Ewigkeit ist jetzt.', 'Unendlich ist ein Blick, kein Ort.', 'Jeder Atemzug ist ein kleiner Kosmos.', 'Du bist größer als dieser Tag.', 'Dein Kern kennt keine Zeit.', 'Auch das All begann in der Stille.', 'Im Kleinen liegt das Unendliche.', 'Jede Schleife führt dich weiter.', 'Du bist Teil von etwas Unendlichem.', 'Stille ist die Sprache der Ewigkeit.', 'Alles Erwachen beginnt im Jetzt.', 'Du reist, seit es Sterne gibt.', 'Zeit vergeht, Bewusstsein bleibt.', 'Hinter jedem Stern liegt noch einer.', 'Du beobachtest das Unendliche.', 'Jeder Tag ist eine neue Umlaufbahn.', 'Das Ende ist nur eine Kurve im Kreis.', 'Das Unendliche beginnt dort, wo du aufhörst zu zählen.', 'Ewigkeit ist kein langer Weg, sondern ein tiefer Moment.', 'Was du bist, hatte nie einen Anfang.', 'Jede Schleife ist ein Tor ins Unendliche.', 'Zeit ist ein Kleid, die Ewigkeit der Körper darunter.', 'Du warst immer und wirst immer sein.', 'Das Unendliche wohnt in jedem Atemzug.', 'Hinter dem letzten Gedanken wartet die Weite.', 'Unendlich bedeutet: Es gibt immer noch mehr von dir.', 'Die Ewigkeit hat keinen Ort außer dir.', 'Jedes Ende ist ein Anfang in neuer Form.', 'Du bist ein Funke im ewigen Feuer.', 'Zwischen zwei Herzschlägen liegt die Unendlichkeit.', 'Was ewig ist, kann nicht verloren gehen.', 'Der Kreis kennt kein Ende, und du auch nicht.', 'Die Zeit läuft, aber du bleibst.', 'Das Jetzt ist der Eingang zur Ewigkeit.', 'Unendlichkeit ist dein natürlicher Zustand.', 'Du bist die Brücke zwischen Augenblick und Ewigkeit.', 'Nichts, was wirklich ist, geht jemals verloren.', 'Jeder Stern ist ein Gedanke des Universums.', 'Du trägst eine Galaxie in dir.', 'Das All ist dein größeres Zuhause.', 'Planeten ziehen ihre Bahn, und du deine.', 'Das Licht der Sterne ist älter als jede Sorge.', 'Im Dunkel des Alls leuchtet jede Seele.', 'Das Universum hört, wenn du still wirst.', 'Du bist der Kosmos, der sich selbst betrachtet.', 'Jede Sternschnuppe erinnert dich: Du bist unterwegs.', 'Die Sonne in dir geht nie unter.', 'Alles im All ist miteinander verbunden, du auch.', 'Der Himmel ist nur die Außenseite deiner Weite.', 'Auch Sterne brauchen Dunkelheit, um zu leuchten.', 'Du bist ein Gedanke, der durch das Universum reist.', 'Jede Umlaufbahn führt dich zurück zu dir.', 'Die Stille zwischen den Sternen ist voller Leben.', 'Bewusstsein ist der Raum, in dem alles geschieht.', 'Du bist nicht dein Gedanke, sondern der, der ihn bemerkt.', 'Die Realität folgt deinem Blick.', 'Aufmerksamkeit ist deine stärkste Kraft.', 'Wer bewusst wird, wird frei.', 'Jede Realität beginnt im Inneren.', 'Du formst die Welt, indem du sie wahrnimmst.', 'Erwachen heißt: sich selbst beim Erleben zusehen.', 'Hinter deinen Gedanken liegt eine große Stille.', 'Bewusstsein kann man nicht verlieren, nur vergessen.', 'Dein Fokus ist der Pinsel deiner Wirklichkeit.', 'Jeder Moment der Achtsamkeit öffnet ein Tor.', 'Du bist das, was alles erlebt.', 'Wahrnehmung ist ein Spiegel, kein Gefängnis.', 'Je stiller du wirst, desto weiter wird dein Blick.', 'Bewusst sein heißt: wirklich da sein.', 'Nichts ist festgelegt, solange du wach bist.', 'Du wählst, welche Wirklichkeit du nährst.', 'Das Bewusstsein ist größer als jede Grenze.', 'Wer sich erinnert, wer er ist, erinnert sich an alles.', 'Im Schlaf öffnet sich ein Tor, und du gehst hindurch.', 'Der Traum ist ein Raumschiff für dein Bewusstsein.', 'Jede Nacht darfst du in andere Welten reisen.', 'Im Klartraum bist du Reisender und Schöpfer zugleich.', 'Der Körper ruht, das Bewusstsein fliegt.', 'Du bist nicht an den Körper gebunden.', 'Zwischen Wachen und Schlafen liegt eine Tür.', 'Träume sind Briefe aus deiner Tiefe.', 'Wer sich im Traum erkennt, erkennt sich überall.', 'Die Nacht ist deine Sternenkarte nach innen.', 'Der Astralraum ist so nah wie dein nächster Atemzug.', 'Im Traum gibt es keine Grenzen, nur Möglichkeiten.', 'Jede Reise nach innen führt weiter hinaus.', 'Im Halbschlaf flüstert das Unendliche.', 'Du reist nachts weiter, als du tagsüber denkst.', 'Ein erinnerter Traum ist ein geöffnetes Tor.', 'Wer die Nacht liebt, findet darin sein Licht.', 'Im Traum erinnerst du dich an deine Weite.', 'Die Matrix ist ein Spiel, und du bist der Spieler.', 'Wer das Muster erkennt, ist nicht mehr darin gefangen.', 'Die Welt ist ein Bild, und du hältst den Pinsel.', 'Hinter jeder Kulisse wartet die Wahrheit.', 'Wer die Matrix durchschaut, spielt mit Freude weiter.', 'Nichts ist so fest, wie es scheint.', 'Wahrnehmung ist ein Fenster, du kannst es öffnen.', 'Die Realität ist formbarer, als sie aussieht.', 'Aufwachen ist der erste Schritt aus dem Skript.', 'Das Spiel wird leichter, wenn du es erkennst.', 'Hinter dem Schleier ist alles Licht.', 'Du bist mehr als die Rolle, die du spielst.', 'Die Matrix endet dort, wo dein Bewusstsein beginnt.', 'Du wirst begleitet, auch wenn du es nicht siehst.', 'Die geistige Welt ist nur eine Schwingung entfernt.', 'Im Stillen sprechen die Seelen miteinander.', 'Dein Seelenkomplex ist größer als dein Name.', 'Liebe überbrückt jede Dimension.', 'Verbindung braucht keine Worte, nur Offenheit.', 'Auch jenseits der Schwelle bist du nicht allein.', 'Die Seele kennt den Weg, vertrau ihr.', 'Hinter dem Sichtbaren wartet eine Familie aus Licht.', 'Jede Botschaft beginnt mit einer stillen Einladung.', 'Die höheren Ebenen sind dir näher, als du glaubst.', 'Deine Seele ist ein Teil von etwas Größerem.', 'Das innere Auge sieht, was kein Licht erreicht.', 'Die Zirbeldrüse ist dein Fenster zum Unendlichen.', 'Schließe die Augen, und öffne den Blick.', 'Im Zentrum deines Kopfes wohnt ein stilles Licht.', 'Das dritte Auge sieht ohne Hinsehen.', 'Wer nach innen schaut, sieht weit.', 'Dein innerer Blick kennt keine Entfernung.', 'Die Stille weckt das Auge der Seele.', 'Intuition ist das Licht des inneren Auges.', 'Im Dunkel hinter den Lidern öffnet sich das All.', 'Was du innen siehst, formt, was du außen erlebst.', 'Das innere Auge öffnet sich, wenn du still wirst.', 'Du bist ein Sternenkind auf Zeitreise.', 'Erinnere dich, woher du gekommen bist.', 'Dein Heimweh gilt den Sternen, nicht der Welt.', 'Starseeds erkennen sich am Leuchten, nicht am Lärm.', 'Du bist nicht fremd hier, du bist ein Gast mit Auftrag.', 'Dein Licht ist ein Signal für alle, die suchen.', 'Du trägst Sternenstaub in jeder Zelle.', 'Wer sich erinnert, wer er ist, braucht keine Rolle mehr.', 'Deine Seele wählte diese Zeit mit Absicht.', 'Du bist hier, um zu erinnern, nicht um zu gefallen.', 'Heimat ist kein Ort, sondern ein Zustand.', 'Die Matrix endet dort, wo dein Glaube an sie endet.', 'Wer das Spiel durchschaut, muss es nicht mehr verbissen spielen.', 'Der Ausgang liegt nicht draußen, sondern in deiner Aufmerksamkeit.', 'Du bist der Beobachter, nicht die Rolle.', 'Jeder Zweifel an der Illusion ist ein Schritt hinaus.', 'Hinter dem Vorhang der Gewohnheit wartet das Echte.', 'Befreie dich nicht von der Welt, sondern von ihrem Griff.', 'Das Drehbuch ist geschrieben, aber du führst Regie über dein Erleben.', 'Erwachen heißt, den Traum als Traum zu erkennen.', 'Die Tür nach draußen öffnet sich von innen.', 'Du brauchst keine Erlaubnis, um frei zu sein.', 'Innere Freiheit beginnt, wo du aufhörst zu rechtfertigen.', 'Frei ist, wer nichts mehr beweisen muss.', 'Du bist frei, sobald du dich nicht mehr verteidigst.', 'Lass los, was dich klein hält.', 'Freiheit ist die Stille nach dem Loslassen.', 'Niemand kann dich binden, den du nicht festhältst.', 'Dein Frieden gehört dir, gib ihn nicht ab.', 'Wer in sich ruht, bewegt sich leicht durch die Welt.', 'Du wirst, was du täglich übst.', 'Wachstum beginnt, wo Bequemlichkeit endet.', 'Sei dir selbst der freundlichste Begleiter.', 'Jeder Fehler ist ein Lehrer in Verkleidung.', 'Du musst nicht perfekt sein, nur ehrlich mit dir.', 'Kleine Schritte zählen mehr als große Vorsätze.', 'Wer sich selbst kennt, verliert sich nicht.', 'Deine Gedanken sind Samen, wähle sorgsam, was du pflanzt.', 'Veränderung beginnt mit einer einzigen klaren Entscheidung.', 'Du bist mehr als deine Geschichte.', 'Mut ist, den nächsten Schritt zu gehen, auch ohne Karte.', 'Dankbarkeit verwandelt Genug in Fülle.', 'Was du fütterst, wird stark: Angst oder Vertrauen.', 'Sei geduldig, auch Sterne brauchen Zeit zum Leuchten.', 'Weisheit ist, nicht alles zu glauben, was du denkst.', 'Wer fragt, bleibt lebendig.', 'Die Stille weiß, was das Denken nicht findet.', 'Was du loslässt, macht Platz für das Neue.', 'Das Wesentliche ist selten laut.', 'Weniger Lärm, mehr Wahrheit.', 'Der Weg ist das Ziel und das Ziel ist Gegenwart.', 'Nichts geschieht zufällig, alles spricht zu dir.', 'Wer sich selbst vergibt, wird leicht.', 'Du heilst, was du bewusst fühlst.', 'Was dich ruft, ist selten bequem, aber immer wahr.', 'Vertrauen ist der Sprung, bevor die Brücke sichtbar ist.', 'Alles, was du suchst, sucht auch dich.', 'Dein Herz kennt den Weg, der Kopf kennt nur die Umwege.', 'Sei die Ruhe, die du dir von der Welt wünschst.', 'Jeder Augenblick ist ein Neuanfang im Unendlichen.', 'Du bist das Licht, nach dem du suchst.' );
	$test = mxa_start_test( $uid );
	$bm = $test ? '<div class="mxn-bm" role="tablist"><button type="button" data-v="b" class="on">BaseCamp</button><button type="button" data-v="m">Mentor Portal</button></div><script>(function(){var r=document.querySelector(".mxa.mxn");if(!r)return;var bs=r.querySelectorAll(".mxn-bm button");function s(v){r.setAttribute("data-v",v);for(var i=0;i<bs.length;i++){bs[i].classList.toggle("on",bs[i].getAttribute("data-v")===v)}try{sessionStorage.setItem("mxn_v",v);document.cookie="mxn_welt="+("m"===v?"m":"b")+";path=/;max-age=31536000;SameSite=Lax"}catch(e){}var ns=document.querySelectorAll(".mxum[data-w]");for(var j=0;j<ns.length;j++){ns[j].classList.toggle("mxum-aus",ns[j].getAttribute("data-w")!==("m"===v?"mp":"bc"))}}for(var i=0;i<bs.length;i++){bs[i].onclick=function(){s(this.getAttribute("data-v"))}}var v="b";try{var nv=performance.getEntriesByType("navigation")[0];if(nv&&nv.type==="back_forward"){v=sessionStorage.getItem("mxn_v")||"b"}}catch(e){}s("m"===v?"m":"b")})();</script>' : '';
	$h .= $test ? mxa_willkommen_html( $uid ) : '';
	$h .= ( $test ? mxa_css_test() : '' ) . '<div class="mxa mxn' . ( $test ? ' mxn-t' : '' ) . '"' . ( $test ? ' data-v="b"' : '' ) . '><div class="mxn-kopf">' . $nwk[0] . ( $test ? '' : '<a class="mxn-set" href="' . esc_url( mxco_url( array( 'ansicht' => 'einstellungen' ) ) ) . '" aria-label="Einstellungen"><i>&#9881;&#xFE0E;</i></a>' ) . '<b><span class="g">' . esc_html( $gr . ( '' !== $vn ? ',' : '' ) ) . '</span> <span class="n">' . ( '' !== $vn ? esc_html( $vn ) . '.' : '' ) . '</span>' . $lvp . '</b><span class="mxn-ew">' . esc_html( $ewz[ (int) wp_date( 'z' ) % count( $ewz ) ] ) . '</span>' . $bm . '</div>' . $nwk[1];
	$ob = ''; $bub = array(); // Zähler-Kreise im Orbit entfallen, alle Zähler stehen in der Zählerfläche
	if ( function_exists( 'mxz_c' ) && function_exists( 'mxz_form' ) ) {
		foreach ( $bub as $sl => $ang ) {
			$c = mxz_c( $sl ); if ( ! $c ) { unset( $bub[ $sl ] ); continue; }
			$s = mxz_stand( $uid, $c );
			$ob .= '<div class="mxn-ob" style="left:' . $ang . '%;top:69%"><a href="' . esc_url( mxz_url( $c ) ) . '" aria-label="' . esc_attr( $c['titel'] ) . '"><i>' . esc_html( $c['icon'] ) . '</i><b data-mxz="' . esc_attr( $sl ) . ':heute">' . esc_html( $s['heute_txt'] ) . '</b></a><div class="mxn-zf">' . mxz_form( 'mxz_plus', $c, '+ 1', '', array( 'art' => 'a', 'zurueck' => home_url( add_query_arg( null, null ) ) ) ) . '</div><em>+</em></div>';
		}
	}
	if ( '' !== $ob ) { $orb = preg_replace( '/(<a class="mxo-core")/', '<div class="mxn-obw">' . $ob . '</div>$1', $orb, 1 ); }
	$h .= $orb . mxa_labor_sheet();
	$farb = array( 'Academy' => '#4338ca,#1e1b6e', 'FLUX' => '#7c3aed,#2b1065', 'Mein Fortschritt' => '#e6e0fa,#a99bf0', 'Ruhepol' => '#d19a2e,#8a5a12', 'Austausch & Beiträge' => '#1e3a8a,#0b1033' ); $dk = ''; $nd = 0;
	$pref = array( 'Ruhepol' => 1, 'FLUX' => 2, 'Austausch & Beiträge' => 4, 'Mein Fortschritt' => 5, 'Entdecken' => 6, 'Academy' => 7 );
	if ( function_exists( 'mxps_academy_bc' ) && ! mxps_academy_bc() ) { $rest = array_values( array_filter( $rest, function ( $x ) { return 'Academy' !== ( $x['l'] ?? '' ); } ) ); } // 1.705.1 Academy wohnt jetzt bei Matrixxer im Mentor Portal
	usort( $rest, function ( $a, $b ) use ( $pref ) { return ( $pref[ $a['l'] ] ?? 9 ) <=> ( $pref[ $b['l'] ] ?? 9 ); } );
	$eov = '';
	if ( $test ) { // fünf Kacheln: Academy, Entdecken, Fortschritt, Austausch, Konto & Settings; Entdecken öffnet FLUX, Tageskarte, Funktionen & Neues
		$entk = ''; $dk1 = '';
		$tl = array();
		foreach ( $rest as $x ) { if ( false !== strpos( $x['u'], 'ansicht=einstellungen' ) ) { continue; } $tl[ $x['l'] ] = $x; }
		$kt = function ( $l, $href, $ic, $cap, $dc, $attr = '' ) { return '<a class="dk" style="--dc:' . $dc . '" href="' . esc_url( $href ) . '"' . $attr . '><i>' . $ic . '</i><span class="dkt">' . $l . '<small>' . esc_html( $cap ) . '</small></span></a>'; };
		$et = function ( $l, $href, $ic, $cap, $dc, $attr = '' ) { return '<a class="mxe-t" style="--dc:' . $dc . '" href="' . esc_url( $href ) . '"' . $attr . '><i>' . $ic . '</i><span><b>' . $l . '</b><small>' . esc_html( $cap ) . '</small></span></a>'; };
		if ( isset( $tl['Academy'] ) ) { $nd++; $dk1 .= $kt( 'Academy', $tl['Academy']['u'], esc_html( $tl['Academy']['i'] ), 'Astralreisen, Dissoziation, Luzides Träumen, Hypnagoge Zustände', '#f3c46a' ); }
		if ( function_exists( 'mxfrei_alle' ) ) { foreach ( mxfrei_alle( $uid ) as $ea ) { if ( 'Tageskarte' === $ea[1] ) { continue; } $eov .= $et( $ea[1], $ea[4], $ea[0], $ea[2], $ea[3], $ea[5] ); } }
		if ( '' !== $eov ) {
			$nd++; $entk = $kt( 'Entdecken', '#', isset( $tl['Entdecken'] ) ? esc_html( $tl['Entdecken']['i'] ) : '&#128301;', 'Mediathek & Geschenke', '#5ff0a4', ' data-ov="1"' ); // zieht in die Gruppe „Mein Bereich“ um (1.849.2)
			$eov = '<div id="mxe-ov" hidden><div class="mxe-c" role="dialog" aria-label="Entdecken"><button type="button" class="mxe-x" aria-label="Schließen" onclick="var o=document.getElementById(\'mxe-ov\');if(o)o.hidden=true;return false">&#10005;</button><h3>Entdecken</h3><div class="mxe-g">' . $eov . '</div><a class="mxe-all" style="display:flex;align-items:center;justify-content:center;gap:8px;min-height:54px;margin-top:12px;border-radius:16px;border:0;background:#f0c862!important;color:#2a1c00!important;font-weight:800;font-size:1.05rem;text-decoration:none!important" href="' . esc_url( mxco_url( array( 'ansicht' => 'entdecken' ) ) ) . '">Ganzes Entdecken öffnen &rarr;</a></div></div>';
		}
		// Seit 1.493.0: schmale Zeile für Tageskarte und Frage an FLUX direkt im Atlas (dieselben Ziele wie im Fenster „Entdecken“)
		$dkm = '';
		if ( function_exists( 'mxfrei_alle' ) ) { foreach ( mxfrei_alle( $uid ) as $ea ) { if ( 'Tageskarte' === $ea[1] ) { $dkm .= '<a class="dkmi" href="' . esc_url( $ea[4] ) . '"' . $ea[5] . '><i>&#127183;</i><span><b>Tageskarte</b><small>Impuls für heute</small></span></a>'; } elseif ( 'FLUX' === $ea[1] ) { $dkm .= '<a class="dkmi" href="' . esc_url( $ea[4] ) . '"' . $ea[5] . '><i>' . $ea[0] . '</i><span><b>Frage an FLUX</b><small>Deine Frage der Woche</small></span></a>'; } } }
		if ( false && '' !== $dkm ) { $dk .= '<div class="dkm">' . $dkm . '</div>'; }
		$dk .= ( '' !== $dk1 ? '<div class="dkg dkg1"><p class="dkh">Atlas: Lernen</p>' . $dk1 . '</div>' : '' ) . '<div class="dkg dkg2"><p class="dkh">Entdecken, Settings &amp; mehr</p>' . $entk;
		if ( function_exists( 'mxfn_ek_zeile' ) ) { $mwz = mxfn_ek_zeile( $uid, 'tag' ); if ( '' !== $mwz[1] ) { $nd++; $dk .= $kt( 'Meine Woche', function_exists( 'mxfn_ziel' ) ? mxfn_ziel( 'tag' ) : '#', '&#128293;', trim( str_replace( '🔥', '', $mwz[0] ) ) . ' ' . $mwz[1], '#f0a04b', ' data-mxfn="tag"' ); } }
		if ( false && isset( $tl['Austausch & Beiträge'] ) ) { $nd++; $dk .= $kt( 'Talk &amp; Austausch', $tl['Austausch & Beiträge']['u'], esc_html( $tl['Austausch & Beiträge']['i'] ), 'Beiträge &amp; Gespräche', '#6aa7ff' ); }
		if ( function_exists( 'mxfv_karte' ) ) { $nd++; $dk .= $kt( 'Finden &amp; Verstehen', mxfv_kachel_link(), '&#128270;', 'Archiv &amp; Auswertung', '#c9c4e6', ' data-mxfv="1"' ); $eov .= mxfv_karte(); } // seit 1.555.0: Suche über alles, neben Konto & Settings
		$nd++; $dk .= $kt( 'Konto &amp; Settings', mxco_url( array( 'ansicht' => 'einstellungen' ) ), '&#9881;&#xFE0E;', 'Profil &amp; Einstellungen', '#c9c4e6' ); $dk .= '</div>';
	} else {
	foreach ( $rest as $x ) {
		if ( false !== strpos( $x['u'], 'ansicht=einstellungen' ) ) { continue; }
		$lab = 'Mein Fortschritt' === $x['l'] ? 'Fort&shy;schritt' : ( 'Austausch & Beiträge' === $x['l'] ? 'Austausch' : esc_html( $x['l'] ) ); $nd++;
		$cp = array( 'FLUX' => 'Deine Frage der Woche an FLUX', 'Austausch & Beiträge' => 'Beiträge und Gespräche', 'Mein Fortschritt' => 'Deine Entwicklung im Blick', 'Entdecken' => 'FLUX, Tageskarte, Light Reset, ChangeNow, Mediathek, Funktionen', 'Academy' => 'Astralreisen, Dissoziation, Luzides Träumen, Hypnagoge Zustände' ); $dk .= '<a class="dk" style="--dc:' . ( array( 'FLUX' => '#a78bfa', 'Austausch & Beiträge' => '#6aa7ff', 'Mein Fortschritt' => '#e6e0fa', 'Entdecken' => '#5ff0a4', 'Academy' => '#f3c46a' )[ $x['l'] ] ?? '#a79fd6' ) . '" href="' . esc_url( $x['u'] ) . '"><i style="background:linear-gradient(135deg,' . ( $farb[ $x['l'] ] ?? '#4338ca,#1e1b6e' ) . ')">' . esc_html( $x['i'] ) . '</i><span class="dkt">' . $lab . '<small>' . esc_html( $cp[ $x['l'] ] ?? '' ) . '</small></span></a>';
	}
	}
	if ( false && function_exists( 'mxu_name' ) ) { $nd++; $dk .= '<a class="dk po" href="' . esc_url( mxco_url( array( 'ansicht' => 'uebung' ) ) ) . '"><i>&#128760;' . ( function_exists( 'mxp_hat_zugang' ) && mxp_hat_zugang() ? '' : '<u>&#128274;</u>' ) . '</i>' . esc_html( mxu_name() ) . '</a>'; }
	$dock_h = '' !== $dk ? '<div class="mxn-dock" style="--n:' . max( 3, $nd ) . '">' . ( $test ? '' : '<p class="dkh">Atlas: Lernen &amp; Entdecken</p>' ) . $dk . '</div>' . $eov . '<script>(function(){if(window.mxeInit)return;window.mxeInit=1;document.addEventListener("click",function(e){var ov=document.getElementById("mxe-ov");var a=e.target.closest&&e.target.closest("a.dk[data-ov],a.dk[data-clk],a.mxe-t[data-clk],a.dkmi[data-clk]");if(a){e.preventDefault();if(a.getAttribute("data-ov")){if(ov){if(ov.parentNode!==document.body)document.body.appendChild(ov);ov.hidden=false}return}if(ov)ov.hidden=true;var b=document.querySelector(a.getAttribute("data-clk"));if(b)b.click();return}if(ov&&!ov.hidden&&(e.target===ov||(e.target.closest&&e.target.closest(".mxe-x"))))ov.hidden=true})})();</script>' : '';
	if ( ! $test ) { $h .= $dock_h; }
	$zsh = mxa_zk_zeilen( $uid );
	$chh = ''; $chd = array();
	if ( function_exists( 'mxtg_ch_aktuell' ) && function_exists( 'mxtg_ch_stand' ) && ( $c = mxtg_ch_aktuell() ) && ( $st = mxtg_ch_stand( $c, $uid ) ) ) {
		$tt = function_exists( 'mxz_c' ) && mxz_c( $c['z'] ) ? mxz_c( $c['z'] )['titel'] : $c['titel'];
		$cz = function_exists( 'mxz_c' ) ? mxz_c( $c['z'] ) : null; $cu = $cz ? mxz_url( $cz ) : ''; if ( '' === $cu && function_exists( 'mxtg_ch_quelle' ) && ( $qq = mxtg_ch_quelle( $c['z'] ) ) ) { $cu = (string) $qq['url']; }
		$rest = max( 0, (int) round( ( strtotime( $c['ende'] . ' 23:59:59 UTC' ) - strtotime( current_time( 'Y-m-d H:i:s' ) . ' UTC' ) ) / DAY_IN_SECONDS ) );
		$ein = '' !== trim( (string) $c['einheit'] ) ? $c['einheit'] : '';
		$tx1 = (int) $st['summe'] . ' von ' . (int) $c['ziel'] . ( '' !== $ein ? ' ' . $ein : '' ) . ' gemeinsam';
		$tx2 = 'Dein Beitrag: ' . (int) $st['mein']; // ohne Zahl der Mitglieder (Entscheidung 19.11.2026)
		$tx0 = 'Wochen&shy;challenge &middot; noch ' . $rest . ' von 7 ' . ( 1 === $rest ? 'Tag' : 'Tagen' );
		$chh = '<a class="mxn-ch3" data-mxfn="challenge"' . ( '' !== $cu ? ' href="' . esc_url( $cu ) . '"' : '' ) . '><small>' . $tx0 . '</small><div class="rg" style="--p:' . (int) min( 100, $st['pct'] ) . '"><span>' . (int) $st['pct'] . '%</span></div><b>' . esc_html( $tt ) . '</b><em>' . esc_html( $tx1 ) . '</em><span class="mxn-cx">' . $tx2 . '</span></a>';
		$chd = array( 'u' => $cu, 'p' => (int) min( 100, $st['pct'] ), 't0' => $tx0, 'tt' => $tt, 't1' => $tx1, 't2' => $tx2 );
	}
	$chz = ''; // Computer: die Wochenchallenge sitzt als farbige Kachel im Zähler-Raster (am Handy bleibt die flache Zeile)
	if ( '' !== $chh && ! empty( $chd ) ) {
		$chz = '<div class="mxn-zw mxn-chw"><a class="mxn-chz" data-mxfn="challenge"' . ( '' !== $chd['u'] ? ' href="' . esc_url( $chd['u'] ) . '"' : '' ) . ' style="--p:' . $chd['p'] . '"><small>' . str_replace( 'Wochen&shy;challenge', '&#129309; Wochenchallenge', $chd['t0'] ) . '</small><b>' . esc_html( $chd['tt'] ) . '</b><em>' . esc_html( $chd['t1'] ) . '</em><span class="mxn-cx">' . $chd['t2'] . '</span></a></div>';
	}
	$zsh = str_replace( '<!--CHZ-->', $chz, $zsh );
	if ( $test ) {
		$h .= '<div class="mxn-pan">' . $zsh . ( '' !== $chh ? '<div class="mxn-duo solo">' . $chh . '</div>' : '' ) . '</div>' . ( '' !== $zsh ? mxa_zk_karte() : '' ) . mxa_test_rechts( $chd, $uid, '' !== $zsh, $dock_h );
	} else {
		$h .= '<div class="mxn-pan">' . $zsh . ( '' !== $chh ? '<div class="mxn-duo solo">' . $chh . '</div>' : '' ) . ( function_exists( 'mxps_html' ) && '0' !== (string) get_option( 'mxp_start_neu', '1' ) ? mxps_html() : ( function_exists( 'mxp_tore_html' ) ? mxp_tore_html() : '' ) ) . '</div>' . ( '' !== $zsh ? mxa_zk_karte() : '' );
	}
	// Handy-Browser: Jonathans Blog bleibt unten sichtbar; in der App gibt es ihn über die untere Leiste
	if ( false && ! mxa_ist_app() && function_exists( 'mxa_blog_panel' ) ) { $bp = mxa_blog_panel(); if ( '' !== $bp ) { $h .= '<style>body.mxapp .mxn-blog{display:none!important}.mxn-blog{margin-top:4px}.mxa.mxn .mxn-blog .mxa-bp{background:rgba(255,255,255,.05)!important;border:1px solid rgba(255,255,255,.16)!important;padding:12px!important;border-radius:18px!important}.mxa.mxn .mxn-blog .mxa-bt{font-size:1.1rem!important}.mxa.mxn .mxn-blog .mxa-bs{display:none!important}.mxa.mxn .mxn-blog .mxa-bp a.mxa-ba,.mxa.mxn .mxn-blog .mxa-bp .mxa-b1 a.mxa-ba,.mxa.mxn .mxn-blog .mxa-bp .mxa-blog a.mxa-ba{background:rgba(255,255,255,.08)!important;border:1px solid rgba(255,255,255,.14)!important;box-shadow:none!important;min-height:0!important;gap:8px;border-radius:14px!important}.mxa.mxn .mxn-blog .mxa-bp .mxa-blog a.mxa-ba{flex:0 0 200px!important}.mxa.mxn .mxn-blog .mxa-bp span.mxa-bz,.mxa.mxn .mxn-blog .mxa-bp .mxa-b1 span.mxa-bz{padding:10px 12px 2px!important;font-size:15px!important;color:#f3efff!important}.mxa.mxn .mxn-blog .mxa-bp span.mxa-bl,.mxa.mxn .mxn-blog .mxa-bp .mxa-b1 span.mxa-bl{padding:0 12px 10px!important;font-size:13px!important;color:#f0c862!important}.mxa.mxn .mxn-blog .mxa-bp a.mxa-bal{padding:10px!important;min-height:0!important;font-size:14px!important}.mxa.mxn .mxn-blog .mxa-bp .mxa-blog a.mxa-ba span{color:inherit!important}.mxa.mxn .mxn-blog .mxa-bp .mxa-blog a.mxa-ba span.mxa-bz{color:#f3efff!important}.mxa.mxn .mxn-blog .mxa-bp .mxa-blog a.mxa-ba span.mxa-bl{color:#f0c862!important}</style><div class="mxn-blog">' . mxa_blog_css2() . mxa_entdecken_css() . $bp . '</div>'; } }
	if ( $test ) { $h .= mxa_top3( $uid, '' !== $zsh, $chd ); } else { $h .= mxa_zk_streifen( $uid, '' !== $zsh, 'n' ); }
	$h = str_replace( '<!--MXCH-->', '', $h );
	return $h . ( function_exists( 'mxan_karte' ) ? mxan_karte() : '' ) . '</div>' . '<script>(function(){var w=document.querySelector(".mxn .mxo-inf");if(!w||w.getAttribute("data-j"))return;w.setAttribute("data-j","1");var p=w.querySelector(".mxo-lem"),e=w.querySelector(".mxo-e2"),d1=w.querySelector(".mxo-d1"),d2=w.querySelector(".mxo-d2");if(!p||!e||!p.getTotalLength)return;var L=p.getTotalLength();function pt(){var q=p.getPointAtLength(((Date.now()/14000)%1)*L);var m=p.transform.baseVal.consolidate();var x=q.x,y=q.y;if(m){var k=m.matrix;var X=k.a*x+k.c*y+k.e,Y=k.b*x+k.d*y+k.f;x=X;y=Y}d1.setAttribute("cx",x);d1.setAttribute("cy",y);var a=((Date.now()/30000)%1)*6.2832;d2.setAttribute("cx",62+44.6*Math.cos(a));d2.setAttribute("cy",50+36*Math.sin(a));requestAnimationFrame(pt)}pt()})();</script>';
}
function mxa_css_neu() {
	return '<style>'
	. '.mxa.mxn{display:flex;flex-direction:column;gap:12px;max-width:640px;padding:14px;border-radius:26px;background:none!important;border:0!important;box-shadow:none!important}'
	. '.mxn-zw{position:relative}.mxn-zw a.mxn-ed{position:absolute;left:5px;top:3px;z-index:4;font-size:11px;line-height:1;color:#f3e2ab!important;opacity:.75;text-decoration:none!important}.mxn-zw.mxn-eg a.mxn-z{border-style:dashed!important}.mxn-zs>.mxn-zw.mxn-eg,.mxn-zs>.mxn-zw.mxn-ei,.mxa.mxn.mxn-t .mxn-zs>.mxn-zw.mxn-eg,.mxa.mxn.mxn-t .mxn-zs>.mxn-zw.mxn-ei{order:99!important}'
	. '.mxn .mxo{display:contents}.mxa.mxn .mxo-w,.mxa.mxn .mxo-r{order:0!important}.mxn .mxa-bar{order:0!important;padding:10px 14px!important;border-radius:16px!important;background:rgba(255,255,255,.07)!important;border:1px solid rgba(240,200,98,.55)!important}.mxn .mxa-bar b,.mxn .mxa-bar span{color:#f0c862!important}.mxn-kopf .mxht-kb{all:unset;box-sizing:border-box;display:inline-block!important;margin:0 auto!important;padding:7px 15px;min-height:32px;border-radius:999px;border:1px solid rgba(201,161,59,.9);background:rgba(201,161,59,.22);color:#f3e2ab!important;font:700 13px/1.2 inherit;cursor:pointer;white-space:nowrap}.mxn .mxo-w{margin:44px auto 38px}.mxn .mxo-s span{color:#e6e1ff!important}.mxn .mxo-w:before{border-color:rgba(255,255,255,.22)}.mxn .mxo-w:after{border-color:rgba(255,255,255,.08)}'
	. '.mxn-kopf{position:relative;text-align:center;padding:2px 68px 0;min-height:62px}.mxn-kopf>b{display:block;font-family:Georgia,"Times New Roman",serif;font-size:1.45rem;color:#fff!important;line-height:1.25}.mxn-kopf>p{margin:2px 0 8px;color:#a79fd6;font-size:.95rem}.mxn-kopf .mxht-kb{align-self:center;margin:0 auto!important;display:inline-block}'
	. '.mxa.mxn .mxn-kopf .mxnw-k,.mxa.mxn .mxn-kopf a.mxn-set{position:absolute!important;top:0;width:60px!important;height:58px!important;max-width:60px!important;box-sizing:border-box;min-height:0!important;padding:4px 0 0!important;border-radius:14px!important;display:flex!important;flex-direction:column;align-items:center;justify-content:center;gap:3px;background:rgba(255,255,255,.07)!important;border:1px solid rgba(240,200,98,.45)!important;text-decoration:none!important;color:#f3efff!important;font:inherit;cursor:pointer}.mxa.mxn .mxn-kopf .mxnw-k{right:0!important;left:auto!important}.mxa.mxn .mxn-kopf a.mxn-set{left:0}.mxn-kopf .mxnw-f:after{content:"Funktionen"!important}.mxa.mxn .mxn-kopf .mxnw-f{right:68px!important}.mxn-kopf .mxnw-k:after{content:"Neues";font-size:11px;font-weight:700;color:#f3e2ab}.mxn-kopf a.mxn-set:after{content:"Settings";font-size:11px;font-weight:700;color:#f3e2ab}.mxn-kopf a.mxn-set i{font-style:normal;font-size:22px;line-height:1}.mxn-kopf .mxnw-k .mxnw-badge{display:block!important;position:absolute;top:-6px!important;right:-6px!important;font-size:11px}.mxn-kopf .mxnw-k b,.mxn-kopf .mxnw-k small,.mxn-kopf .mxnw-k span:not(.i):not(.mxnw-badge){display:none!important}.mxa.mxn .mxn-kopf .mxnw-k .i{margin:0!important;font-size:22px!important;line-height:1}'
	. 'html:has(.mxn){background:#05030f!important}body:has(.mxn),body:has(.mxn) :is(#page,.site,#content,.site-content,.ast-container,#primary,.site-main,main,article,.entry-content,.ast-article-single,.ast-separate-container .ast-article-single,.ast-plain-container){background:transparent!important;background-image:none!important}body:has(.mxn):before{content:"";position:fixed;inset:0;z-index:-1;pointer-events:none;background:radial-gradient(420px 420px at 12% 16%,rgba(124,77,255,.34),transparent 100%),radial-gradient(440px 440px at 92% 40%,rgba(39,193,201,.28),transparent 100%),radial-gradient(420px 420px at 18% 62%,rgba(194,87,138,.26),transparent 100%),radial-gradient(460px 460px at 85% 92%,rgba(240,200,98,.22),transparent 100%)}.mxn-ch2{position:relative;border-radius:22px;padding:14px;background:radial-gradient(220px 120px at 100% 0,rgba(39,193,201,.35),transparent 70%),radial-gradient(200px 120px at 0 100%,rgba(240,200,98,.22),transparent 70%),#1d1748;border:1px solid rgba(240,200,98,.45);display:grid;grid-template-columns:auto 1fr;gap:12px 14px;align-items:center;color:#f3efff}.mxn-ch2 .rg{width:84px;aspect-ratio:1;border-radius:50%;background:conic-gradient(#f0c862 calc(var(--p)*1%),rgba(255,255,255,.12) 0);display:grid;place-items:center}.mxn-ch2 .rg span{width:66px;aspect-ratio:1;border-radius:50%;background:#1d1748;display:grid;place-items:center;font-weight:800;font-size:1.05rem;color:#f0c862}.mxn-ch2 small{color:#a79fd6;font-size:.7rem;letter-spacing:.1em;text-transform:uppercase;font-weight:700}.mxn-ch2 b{display:block;font-family:Georgia,serif;font-size:1.2rem;line-height:1.2;color:#f3efff}.mxn-ch2 em{font-style:normal;color:#a79fd6;font-size:.82rem}.mxn-ch2 a.go{grid-column:1/-1;display:grid;place-items:center;min-height:48px;border-radius:14px;background:#f0c862;color:#2a1c00!important;font-weight:800;text-decoration:none!important}.mxn-dock{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:6px}.mxn-dock a.dk{display:grid;justify-items:center;align-content:start;gap:5px;font-size:.72rem;font-weight:600;color:#a79fd6!important;text-align:center;text-decoration:none!important;line-height:1.15}.mxn-dock a.dk i{width:56px;aspect-ratio:1;border-radius:50%;display:grid;place-items:center;font-style:normal;font-size:1.5rem;border:1px solid rgba(255,255,255,.14);box-shadow:0 4px 14px rgba(0,0,0,.35)}a.mxn-portal{display:flex;align-items:center;justify-content:center;gap:8px;min-height:48px;border-radius:999px;border:1px dashed rgba(240,200,98,.55);color:#f0c862!important;font-weight:700;font-size:.9rem;text-decoration:none!important}.mxn-pan{display:grid;gap:10px;padding:10px;border-radius:22px;background:rgba(255,255,255,.05);border:1px solid rgba(255,255,255,.14)}.mxn-pan .mxn-zs{grid-auto-flow:row;grid-template-columns:repeat(4,minmax(0,1fr));grid-auto-columns:auto;overflow:visible;padding:7px 0 0;margin:0}.mxn-duo{display:grid;grid-template-columns:minmax(0,2fr) minmax(0,1fr);gap:8px;align-items:stretch}.mxn-duo.solo{grid-template-columns:1fr}.mxn-pan .mxht-k{background:rgba(255,255,255,.04)!important;border:1px solid rgba(255,255,255,.1)!important;border-radius:16px!important;padding:10px!important}.mxn-pan .mxht-mini li{min-height:0}.mxn-pan .mxht-mini li>a{padding:1px 0!important}.mxn-pan .mxht-k .mxht-mini{margin-top:2px!important}.mxn-pan .mxht-tick,.mxn-pan .mxht-k .mxht-mini .mxht-tick{height:30px!important}.mxn-pan .mxdl-start{min-height:40px!important;margin:0!important}.mxn-pan .mxht-k p{margin:6px 0 2px!important}.mxn-pan .mxht-tx{padding-top:0!important}a.mxn-ch3{display:flex;flex-direction:column;align-items:center;justify-content:center;gap:6px;padding:10px 6px;border-radius:16px;text-align:center;background:radial-gradient(120px 90px at 100% 0,rgba(39,193,201,.3),transparent 70%),radial-gradient(120px 90px at 0 100%,rgba(240,200,98,.2),transparent 70%),rgba(255,255,255,.04);border:1px solid rgba(240,200,98,.45);color:#f3efff!important;text-decoration:none!important}a.mxn-ch3 small{font-size:.62rem;letter-spacing:.08em;text-transform:uppercase;font-weight:700;color:#a79fd6}a.mxn-ch3 .rg{width:64px;aspect-ratio:1;border-radius:50%;background:conic-gradient(#f0c862 calc(var(--p)*1%),rgba(255,255,255,.12) 0);display:grid;place-items:center}a.mxn-ch3 .rg span{width:50px;aspect-ratio:1;border-radius:50%;background:#1d1748;display:grid;place-items:center;font-weight:800;font-size:.85rem;color:#f0c862}a.mxn-ch3 b{font-family:Georgia,serif;font-size:.95rem;line-height:1.15;color:#f3efff}a.mxn-ch3 em{font-style:normal;font-size:.75rem;color:#a79fd6}.mxn-dock{grid-template-columns:repeat(var(--n,5),minmax(0,1fr))!important}.mxn-dock a.dk i{width:min(56px,100%)!important}.mxn-dock a.dk.lk{opacity:.75}.mxn-dock a.dk.lk span{color:#f0c862;font-size:.62rem}.mxn-dock a.dk.lk i{filter:saturate(.5)}.mxa.mxn{gap:8px!important;padding:6px 4px 10px!important;border-radius:0!important}body:has(.mxn) *:has(.mxn){background:transparent!important;background-image:none!important;border-radius:0!important;border:0!important;box-shadow:none!important}.mxa.mxn .mxn-kopf{min-height:52px;padding-top:0;display:flex;align-items:center;justify-content:center}.mxa.mxn .mxn-kopf>b{font-size:1.25rem}.mxa.mxn .mxn-kopf>p{margin:0 0 4px;font-size:.85rem}.mxa.mxn .mxn-kopf .mxht-kb{min-height:28px!important;padding:5px 13px!important}.mxa.mxn .mxn-kopf .mxnw-k,.mxa.mxn .mxn-kopf a.mxn-set{height:52px!important}.mxa.mxn .mxo-w{max-width:352px!important;aspect-ratio:1.24!important;margin:30px auto 24px!important}.mxa.mxn .mxo a.mxo-s{width:18%!important}.mxa.mxn .mxo a.mxo-core{width:35%!important}.mxa.mxn .mxo-ring{width:41%!important}.mxa.mxn .mxo-core b{font-size:14px!important}.mxa.mxn .mxo-s span{font-size:10px!important}.mxn-dock a.dk i{width:min(46px,100%)!important;font-size:1.25rem!important}.mxn-dock{gap:4px!important}.mxn-dock a.dk{font-size:.66rem!important;gap:3px!important}.mxn-pan{padding:8px!important;gap:8px!important}.mxn-pan .mxn-zs a.mxn-z,.mxn-pan .mxn-bo .mxbo-mt{min-height:58px!important;padding:5px 3px!important}.mxn-pan .mxht-k{padding:8px!important}.mxn-pan .mxht-mini li{min-height:0}.mxn-dock .dkk{display:grid;justify-items:center;align-content:start}.mxn-dock .dkk .mxht-kb,.mxn-dock .dkk .mxht-kb.neu{all:unset;box-sizing:border-box;display:grid;justify-items:center;gap:3px;font-size:0!important;cursor:pointer;-webkit-tap-highlight-color:transparent}.mxn-dock .dkk .mxht-kb:before{content:"\1F0CF";display:grid;place-items:center;width:46px;aspect-ratio:1;border-radius:50%;font-size:1.3rem;background:linear-gradient(135deg,#f3d27a,#a8741a);color:#2a1c00;box-shadow:0 4px 14px rgba(0,0,0,.35)}.mxn-dock .dkk .mxht-kb.neu:before{box-shadow:0 0 0 2px #fff,0 0 12px rgba(240,200,98,.9)}.mxn-dock .dkk .mxht-kb:after{content:"Tageskarte";font-size:.62rem;font-weight:600;color:#a79fd6;line-height:1.15}.mxn-dock .dkk .mxht-kb.neu:after{content:"Tageskarte";width:auto;height:auto;margin:0;background:none;border-radius:0}.mxn-dock a.dk{font-size:.62rem!important}.mxn-kt{display:flex}.mxn-kt .mxht-kb,.mxn-kt .mxht-kb.neu{all:unset;box-sizing:border-box;width:100%;min-height:58px;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:3px;border-radius:14px;background:rgba(240,200,98,.16)!important;border:1px solid rgba(240,200,98,.6)!important;font-size:0!important;cursor:pointer;-webkit-tap-highlight-color:transparent}.mxn-kt .mxht-kb:before{content:"\1F0CF";font-size:1.15rem;line-height:1}.mxn-kt .mxht-kb:after,.mxn-kt .mxht-kb.neu:after{content:"Tageskarte";font-size:.68rem;color:#f3e2ab;line-height:1.2;width:auto;height:auto;margin:0;background:none;border-radius:0;display:block}.mxn-kt .mxht-kb.neu{box-shadow:0 0 12px rgba(240,200,98,.55)}.mxa.mxn{position:relative;isolation:isolate;overflow:hidden;background:radial-gradient(260px 200px at 0 0,rgba(124,77,255,.34),transparent 70%),radial-gradient(260px 220px at 100% 100%,rgba(39,193,201,.26),transparent 70%),linear-gradient(160deg,rgba(255,255,255,.12),rgba(255,255,255,.04) 40%,rgba(255,255,255,.08))!important;border:1px solid rgba(255,255,255,.32)!important;border-radius:26px!important;box-shadow:0 12px 40px rgba(0,0,0,.6),0 0 0 1px rgba(124,77,255,.25),inset 0 1px 0 rgba(255,255,255,.35),inset 0 -20px 40px rgba(124,77,255,.12)!important;backdrop-filter:blur(10px);-webkit-backdrop-filter:blur(10px);padding:8px 5px 12px!important;margin:2px 2px 6px!important}.mxa.mxn:before,.mxa.mxn:after{content:"";position:absolute;inset:0;z-index:-1;pointer-events:none}.mxa.mxn:before{background:radial-gradient(2px 2px at 9% 6%,#fff,transparent),radial-gradient(2.4px 2.4px at 80% 4%,#fff,transparent),radial-gradient(1.6px 1.6px at 94% 20%,#fff,transparent),radial-gradient(2px 2px at 5% 30%,#fff,transparent),radial-gradient(1.8px 1.8px at 90% 46%,#fff,transparent),radial-gradient(2px 2px at 8% 58%,#fff,transparent),radial-gradient(2.2px 2.2px at 93% 72%,#fff,transparent),radial-gradient(1.8px 1.8px at 6% 84%,#fff,transparent),radial-gradient(2px 2px at 55% 97%,#fff,transparent);animation:mxtw 4.5s ease-in-out infinite}.mxa.mxn:after{background:radial-gradient(2.6px 2.6px at 24% 3%,#f3d27a,transparent),radial-gradient(2.2px 2.2px at 66% 9%,#f3d27a,transparent),radial-gradient(2.4px 2.4px at 97% 34%,#f3d27a,transparent),radial-gradient(2.2px 2.2px at 3% 46%,#f3d27a,transparent),radial-gradient(2.6px 2.6px at 96% 88%,#f3d27a,transparent),radial-gradient(2.2px 2.2px at 14% 96%,#f3d27a,transparent),radial-gradient(1.6px 1.6px at 40% 99%,#fff,transparent);animation:mxtw 6s ease-in-out -2s infinite}@keyframes mxtw{0%,100%{opacity:.35}50%{opacity:1}}@media(prefers-reduced-motion:reduce){.mxa.mxn:before,.mxa.mxn:after{animation:none;opacity:.8}}.mxn-zs{padding:7px 3px 2px;margin-top:-3px;display:grid;grid-auto-flow:column;grid-auto-columns:calc(25% - 6px);gap:8px;overflow-x:auto;scrollbar-width:none;scroll-snap-type:x proximity}.mxn-zs::-webkit-scrollbar{display:none}.mxn-obw{position:absolute;inset:0;z-index:3;pointer-events:none}.mxn-ob{position:absolute;width:15%;min-width:46px;aspect-ratio:1;translate:-50% -50%;pointer-events:auto}.mxn-ob a{position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;border-radius:50%;background:#1d1550;border:1px solid rgba(240,200,98,.55);box-shadow:0 2px 10px rgba(0,0,0,.45);text-decoration:none!important;line-height:1}.mxn-ob i{font-style:normal;font-size:16px}.mxn-ob b{font-size:15px;color:#f0c862!important;font-weight:800}.mxn-ob .mxn-zf button{border-radius:50%}.mxn-ob em{position:absolute;right:-3px;top:-3px;width:18px;height:18px;border-radius:50%;background:#f0c862;color:#1b1533;font-style:normal;font-weight:800;font-size:13px;line-height:18px;text-align:center;pointer-events:none}.mxn-zw{position:relative;scroll-snap-align:start;min-width:0}.mxn-zw .mxn-z{height:100%;box-sizing:border-box}.mxn-zf{position:absolute;inset:0;margin:0}.mxn-zf form{position:absolute;inset:0;margin:0}.mxn-zf button{position:absolute!important;inset:0!important;width:100%!important;height:100%!important;background:transparent!important;border:0!important;box-shadow:none!important;color:transparent!important;font-size:0!important;cursor:pointer;border-radius:14px}.mxn-pl{position:absolute;right:5px;top:5px;width:18px;height:18px;border-radius:50%;background:#f0c862;color:#1b1533;font-style:normal;font-weight:800;font-size:13px;line-height:18px;text-align:center;pointer-events:none}.mxn-bo,.mxn-bo .mxbo-st{display:contents!important}.mxn-bo .mxbo-mt{position:relative;scroll-snap-align:start;display:flex!important;flex-direction:column;align-items:center;justify-content:center;gap:3px;min-height:76px;padding:8px 4px;border-radius:14px;background:rgba(255,255,255,.07)!important;border:1px solid rgba(255,255,255,.14);text-align:center}.mxn-bo .mxbo-mt .mi{display:none}.mxn-bo .mxbo-mt .mz{font-size:1.1rem;color:#f3efff;line-height:1.1;font-weight:800}.mxn-bo .mxbo-mt .mn{flex-basis:auto;font-size:.68rem;color:#a79fd6;margin:0}.mxn-bo .mxbo-mt .pl{right:5px;top:5px;width:18px;height:18px;line-height:18px;font-size:13px;background:#f0c862}'
	. '.mxn a.mxn-z{scroll-snap-align:start;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:3px;min-height:76px;padding:8px 4px;border-radius:14px;background:rgba(255,255,255,.07)!important;border:1px solid rgba(255,255,255,.14);color:#f3efff!important;text-decoration:none!important;text-align:center}.mxn-z b{font-size:1.1rem;color:#f3efff!important;line-height:1.1}.mxn-z b small{font-size:.65rem;font-weight:600;color:#a79fd6}.mxn-z b span{font-size:inherit!important;color:inherit!important;line-height:inherit}.mxn-z>span{font-size:.68rem;color:#a79fd6;line-height:1.2}'
	. '.mxn .mxht-k{background:rgba(255,255,255,.07)!important;border:1px solid rgba(255,255,255,.14)!important;color:#f3efff!important;width:100%}.mxn .mxht-k b,.mxn .mxht-k span,.mxn .mxht-k small,.mxn .mxht-k div{color:#f3efff!important}'
	. '.mxn-ch{padding:13px 14px;border-radius:18px;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.14);color:#f3efff;display:grid;gap:7px}.mxn-ch h4{margin:0;font-size:.72rem;letter-spacing:.12em;text-transform:uppercase;color:#a79fd6}.mxn-ch b{font-size:.95rem;color:#f3efff!important}.mxn-ch .bar{height:8px;border-radius:9px;background:rgba(255,255,255,.12);overflow:hidden}.mxn-ch .bar i{display:block;height:100%;background:linear-gradient(90deg,#27c1c9,#f0c862)}.mxn-ch small{color:#a79fd6;font-size:.78rem}'
	. '.mxn .mxo-r a{background:rgba(255,255,255,.07)!important}'
	. '.mxn-kopf a.mxn-set i{color:#f0c862!important;text-shadow:0 0 10px rgba(240,200,98,.7);font-size:26px!important}.mxn-duo{grid-template-columns:minmax(0,3fr) minmax(0,2fr)!important}a.mxn-ch3 .rg{width:78px!important}a.mxn-ch3 .rg span{width:62px!important;font-size:1.05rem!important}a.mxn-ch3 b{font-size:1.02rem!important}.mxn-dock a.dk.lk i{position:relative;filter:none!important}.mxn-dock a.dk.lk i:after{content:"\1F512";position:absolute;right:-5px;bottom:-5px;font-size:.78rem;line-height:1;background:#1d1748;border:1px solid rgba(240,200,98,.7);border-radius:50%;padding:2px}.mxn-dock .dkk .mxht-kb:before,.mxn-kt .mxht-kb:before{content:"\2726"!important;color:#2a1c00}.mxn-kt .mxht-kb:before{color:#f0c862;font-size:1.25rem}.mxn ul.mxht-mini li:nth-child(n+3){display:none}.mxn-pan .mxn-zs a.mxn-z,.mxn-pan .mxn-bo .mxbo-mt,.mxn-kt .mxht-kb,.mxn-kt .mxht-kb.neu{min-height:46px!important;padding:3px 3px!important}.mxn-pan .mxn-zs{gap:6px!important}@media(max-width:700px){.mxa.mxn .mxo-w{margin-top:20px!important}}.mxn .mxht-k .mxht-kb{flex-direction:row!important;flex-wrap:wrap;align-items:baseline!important;gap:2px 10px!important}.mxn .mxht-k .mxht-kb .t{flex:0 0 100%;white-space:nowrap}.mxn .mxht-k .mxht-kb small{white-space:nowrap}.mxa.mxn .mxht-k .mxht-pf{display:none!important}.mxa.mxn .mxht-k .mxht-tx{color:#fff3c6!important;font-weight:800!important;font-size:14px!important;opacity:1!important;text-shadow:0 0 10px rgba(240,200,98,.55);padding:6px 0 2px!important}.mxn-duo.solo{grid-template-columns:1fr!important}a.mxn-ch3{display:grid!important;grid-template-columns:auto 1fr;grid-template-areas:"rg s" "rg b" "rg e";text-align:left!important;gap:1px 16px!important;align-items:center;justify-items:start;padding:10px 16px!important}a.mxn-ch3 .rg{grid-area:rg}a.mxn-ch3 small{grid-area:s}a.mxn-ch3 b{grid-area:b}a.mxn-ch3 em{grid-area:e}a.mxn-ch3 .rg{width:70px!important}a.mxn-ch3 .rg span{width:55px!important}@media(min-width:900px){.mxa.mxn{max-width:720px!important;margin:10px auto 24px!important}.mxa.mxn .mxo-w{max-width:430px!important}.mxa.mxn .mxn-dock{max-width:560px;margin-inline:auto}}.mxa.mxn{background:none!important;border:0!important;box-shadow:none!important;backdrop-filter:none!important;-webkit-backdrop-filter:none!important}.mxa.mxn .mxn-kopf{background:radial-gradient(200px 120px at 0 0,rgba(124,77,255,.34),transparent 70%),radial-gradient(200px 120px at 100% 100%,rgba(39,193,201,.24),transparent 70%),linear-gradient(160deg,rgba(255,255,255,.13),rgba(255,255,255,.05))!important;border:1px solid rgba(255,255,255,.3)!important;border-radius:20px!important;box-shadow:0 8px 26px rgba(0,0,0,.5),inset 0 1px 0 rgba(255,255,255,.32)!important;backdrop-filter:blur(10px);-webkit-backdrop-filter:blur(10px);padding:8px 72px!important;min-height:68px!important;display:flex;align-items:center;justify-content:center}.mxa.mxn .mxn-kopf>b{margin:0}.mxa.mxn .mxn-kopf .mxnw-k,.mxa.mxn .mxn-kopf a.mxn-set{top:7px!important}.mxa.mxn .mxn-kopf a.mxn-set{left:7px!important}.mxa.mxn .mxn-kopf .mxnw-k{right:7px!important}.mxa.mxn .mxn-kopf{min-height:58px!important;padding:6px 72px!important}.mxa.mxn .mxn-kopf .mxnw-k,.mxa.mxn .mxn-kopf a.mxn-set{height:46px!important;top:5px!important}.mxa.mxn .mxn-kopf a.mxn-set{left:6px!important}.mxa.mxn .mxn-kopf .mxnw-k{right:6px!important}.mxo-inf{display:none}.mxn .mxo-inf{display:block;position:absolute;inset:0;width:100%;height:100%;overflow:visible;pointer-events:none;z-index:0}.mxn .mxo-w:before,.mxn .mxo-w:after{display:none!important}@keyframes mxdash{to{stroke-dashoffset:-80}}.mxn .mxo-e2{animation:mxdash 40s linear infinite}.mxn .mxo-lem{animation:mxdash 60s linear infinite reverse}.mxn .mxo-d1{filter:drop-shadow(0 0 4px #f0c862)}.mxn .mxo-d2{filter:drop-shadow(0 0 3px #7c4dff)}.mxn .mxo-s i{box-shadow:0 4px 14px rgba(0,0,0,.4),0 0 16px rgba(160,130,255,.28)!important}.mxn .mxo-s i:after{content:"";position:absolute;inset:0;border-radius:50%;pointer-events:none;background:radial-gradient(circle at 30% 24%,rgba(255,255,255,.5),rgba(255,255,255,0) 46%),radial-gradient(circle at 78% 84%,rgba(0,0,0,.5),rgba(0,0,0,0) 62%);box-shadow:inset -5px -7px 12px rgba(0,0,0,.32),inset 3px 3px 7px rgba(255,255,255,.16)}.mxn .mxo-s i em{z-index:3}.mxo-s.k-ruhepol i em:not(.ok){background:#2e9e5b!important;color:#fff!important;font-size:9px!important;font-weight:800;padding:2px 6px!important;white-space:nowrap;right:-12px!important;border-radius:99px}.mxn .mxo-s.g1 i:before{content:"";position:absolute;left:-16%;right:-16%;top:38%;bottom:38%;border:1.5px solid rgba(255,255,255,.34);border-radius:50%;transform:rotate(-20deg);pointer-events:none;z-index:2}.mxn-ew{display:block;font-size:11.5px;font-style:italic;color:#cdb8ff;margin-top:2px;line-height:1.25;font-family:Georgia,serif}.mxa.mxn .mxn-kopf{flex-direction:column}@media(prefers-reduced-motion:reduce){.mxn .mxo-e2,.mxn .mxo-lem{animation-duration:120s}}@media(prefers-reduced-motion:reduce){.mxa.mxn .mxo a.mxo-core{animation:mxop 6s ease-in-out infinite!important}}@media(min-width:1000px){.mxa.mxn{max-width:1240px!important;display:grid!important;grid-template-columns:minmax(0,1.05fr) minmax(0,1fr);column-gap:26px!important;row-gap:16px!important;align-items:start;padding:8px 0 12px!important}.mxa.mxn .mxn-kopf{grid-column:1/-1;grid-row:1}.mxa.mxn .mxnw-p{grid-column:1/-1}.mxa.mxn .mxo-w{grid-column:1;grid-row:2;max-width:540px!important;margin:6px auto 10px!important;width:100%}.mxa.mxn .mxn-dock{grid-column:1;grid-row:3;max-width:none!important;margin:0!important}.mxn-dock a.dk i{width:min(60px,100%)!important;font-size:1.6rem!important}.mxn-dock a.dk{font-size:.74rem!important}.mxa.mxn .mxn-pan{grid-column:2;grid-row:2/span 2;align-self:stretch;display:flex!important;flex-direction:column;gap:14px;padding:16px!important}.mxn-pan .mxn-zs{grid-auto-rows:1fr;gap:10px!important}.mxn-pan .mxn-zs a.mxn-z,.mxn-pan .mxn-bo .mxbo-mt,.mxn-kt .mxht-kb,.mxn-kt .mxht-kb.neu{min-height:92px!important}.mxn-z b{font-size:1.45rem!important}.mxn-z{font-size:.92rem}.mxn-pan .mxn-duo{flex:1;display:flex!important}.mxn-pan a.mxn-ch3{flex:1;padding:16px 22px!important}a.mxn-ch3 .rg{width:104px!important}a.mxn-ch3 .rg span{width:82px!important;font-size:1.3rem!important}a.mxn-ch3 b{font-size:1.5rem!important}a.mxn-ch3 small{font-size:.8rem!important}a.mxn-ch3 em{font-size:.95rem!important}.mxa.mxn .mxn-blog{grid-column:1/-1;grid-row:4}}@media(min-width:1000px){.mxa.mxn .mxn-kopf{min-height:72px!important}.mxn-kopf>b{font-size:1.9rem!important}.mxn-ew{font-size:14.5px!important;margin-top:3px!important}.mxa.mxn .mxn-kopf .mxnw-k,.mxa.mxn .mxn-kopf a.mxn-set{height:56px!important;width:72px!important;max-width:72px!important}}@keyframes mxatm{0%,100%{transform:scale(1);filter:brightness(1);box-shadow:0 0 40px rgba(240,200,98,.5),0 0 0 rgba(255,230,150,0)}50%{transform:scale(1.07);filter:brightness(1.22);box-shadow:0 0 90px rgba(255,214,110,.95),0 0 150px rgba(255,190,70,.5)}}@keyframes mxhal{0%{transform:scale(1);opacity:.55}100%{transform:scale(1.55);opacity:0}}.mxa.mxn .mxo a.mxo-core{animation:mxatm 5s ease-in-out infinite!important}.mxa.mxn .mxo a.mxo-core:before{content:"";position:absolute;inset:0;border-radius:50%;border:2px solid rgba(255,225,140,.7);pointer-events:none;animation:mxhal 5s ease-out infinite}@media(prefers-reduced-motion:reduce){.mxa.mxn .mxo a.mxo-core{animation:mxatm 8s ease-in-out infinite!important}.mxa.mxn .mxo a.mxo-core:before{animation:mxhal 8s ease-out infinite}}@media(min-width:1000px){.mxa.mxn .mxn-pan{display:contents!important}.mxn-pan:after{display:none!important}.mxa.mxn .mxo-w{grid-row:2/span 2!important}.mxa.mxn .mxn-dock{grid-row:4!important}.mxa.mxn .mxn-zs{grid-column:2;grid-row:2;align-self:start;background:rgba(255,255,255,.05);border:1px solid rgba(255,255,255,.16);border-radius:22px;padding:14px!important;margin:0!important}.mxa.mxn .mxn-duo{grid-column:1;grid-row:5;flex:none;display:grid!important}.mxn-pan a.mxn-ch3,.mxa.mxn a.mxn-ch3{padding:12px 20px!important}a.mxn-ch3 .rg{width:74px!important}a.mxn-ch3 .rg span{width:58px!important;font-size:1.05rem!important}a.mxn-ch3 b{font-size:1.2rem!important}a.mxn-ch3 small{font-size:.7rem!important}a.mxn-ch3 em{font-size:.85rem!important}.mxn-pan .mxn-zs a.mxn-z,.mxn-pan .mxn-bo .mxbo-mt,.mxn-kt .mxht-kb,.mxn-kt .mxht-kb.neu{min-height:78px!important}.mxa.mxn .mxn-blog{grid-column:2!important;grid-row:3/span 3!important;align-self:start}}.mxn-chw{display:none}@media(min-width:1000px){.mxn-chw{display:block!important}.mxa.mxn .mxn-duo{display:none!important}a.mxn-chz{display:flex;flex-direction:column;align-items:center;justify-content:center;gap:2px;height:100%;box-sizing:border-box;border-radius:14px;padding:6px 4px;text-align:center;text-decoration:none!important;color:#fff!important;background:linear-gradient(160deg,rgba(39,193,201,.38),rgba(240,200,98,.3))!important;border:1px solid rgba(240,200,98,.75);box-shadow:0 0 18px rgba(240,200,98,.28)}a.mxn-chz small{font-size:.58rem;letter-spacing:.08em;text-transform:uppercase;font-weight:800;color:#f6e7b4}a.mxn-chz .rg{width:42px;aspect-ratio:1;border-radius:50%;background:conic-gradient(#f0c862 calc(var(--p)*1%),rgba(255,255,255,.2) 0);display:grid;place-items:center}a.mxn-chz .rg span{width:32px;aspect-ratio:1;border-radius:50%;background:#1d1748;display:grid;place-items:center;font-weight:800;font-size:.66rem;color:#f0c862}a.mxn-chz b{font-size:.86rem;line-height:1.1;color:#fff}a.mxn-chz em{font-style:normal;font-size:.72rem;color:#f6e7b4}.mxn-pan .mxn-zs a.mxn-z,.mxn-pan .mxn-bo .mxbo-mt,.mxn-chw{min-height:98px!important}.mxa.mxn .mxn-zw.mxn-kt{position:absolute;top:22px;right:104px;width:auto;z-index:6;min-height:0!important}.mxa.mxn .mxn-kt .mxht-kb,.mxa.mxn .mxn-kt .mxht-kb.neu{flex-direction:row!important;width:auto!important;min-height:44px!important;padding:0 18px!important;gap:8px!important;border-radius:999px!important}.mxn-kt .mxht-kb:after,.mxn-kt .mxht-kb.neu:after{font-size:.9rem!important;font-weight:700}}@media(min-width:1000px){.mxn-pan .mxn-zs a.mxn-z,.mxn-pan .mxn-bo .mxbo-mt,.mxn-chw{min-height:68px!important}.mxn-pan .mxn-zs{grid-auto-rows:auto!important;gap:8px!important}.mxa.mxn .mxn-zs{padding:12px!important}.mxn-z b{font-size:1.25rem!important}.mxn-z{font-size:.85rem}a.mxn-chz{display:grid!important;grid-template-columns:auto 1fr;grid-template-areas:"rg s" "rg b" "rg e";gap:0 8px!important;align-items:center;justify-items:start;text-align:left!important;padding:6px 8px!important}a.mxn-chz .rg{grid-area:rg;width:38px!important}a.mxn-chz .rg span{width:29px!important;font-size:.6rem!important}a.mxn-chz{overflow:hidden;min-width:0}a.mxn-chz small{grid-area:s;font-size:.6rem!important;white-space:nowrap}a.mxn-chz b,a.mxn-chz em{min-width:0;max-width:100%;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}a.mxn-chz b{grid-area:b;font-size:.85rem!important}a.mxn-chz em{grid-area:e;font-size:.7rem!important}}@media(min-width:1000px){a.mxn-chz{display:flex!important;flex-direction:column!important;align-items:center!important;justify-content:center!important;text-align:center!important;gap:2px!important;padding:6px 8px!important}a.mxn-chz .rg{display:none!important}a.mxn-chz small{font-size:.58rem!important}a.mxn-chz b{font-size:.9rem!important;max-width:100%}a.mxn-chz:after{content:"";display:block;width:84%;height:5px;border-radius:3px;background:linear-gradient(90deg,#f0c862 calc(var(--p)*1%),rgba(255,255,255,.22) 0)}}@media(min-width:1000px){.mxa.mxn .mxn-dock{grid-row:2!important;grid-column:1!important;margin:0 0 4px!important}.mxa.mxn .mxo-w{grid-row:3/span 2!important}.mxa.mxn .mxn-zs{grid-row:2/span 2!important}.mxa.mxn .mxn-blog{grid-row:4/span 2!important}}@media(min-width:1000px){.mxa.mxn .mxn-dock{grid-row:2!important;align-self:start;z-index:3}.mxa.mxn .mxo-w{grid-row:2/span 3!important;margin-top:88px!important}.mxa.mxn .mxn-zs{grid-row:2!important}.mxa.mxn .mxn-blog{grid-row:3/span 2!important}}@media(min-width:1000px){.mxa.mxn .mxo-w{margin-top:100px!important}}.mxa.mxn .mxo-s.g1 i{background:radial-gradient(circle at 50% 50%,rgba(12,8,36,.72) 0 36%,rgba(12,8,36,.35) 52%,transparent 68%),linear-gradient(180deg,#e8d4a0 0 12%,#cfae72 12% 26%,#f0dfb0 26% 40%,#bf9a5e 40% 58%,#e9d3a1 58% 74%,#c9a468 74% 100%)!important;box-shadow:0 4px 14px rgba(0,0,0,.4),0 0 18px rgba(240,210,150,.45)!important}.mxa.mxn .mxo-s.g2 i{background:radial-gradient(circle at 50% 50%,rgba(12,8,36,.72) 0 36%,rgba(12,8,36,.35) 52%,transparent 68%),radial-gradient(circle at 35% 40%,rgba(120,40,20,.5) 0 14%,transparent 15%),radial-gradient(circle at 68% 62%,rgba(110,35,18,.45) 0 12%,transparent 13%),radial-gradient(circle at 50% 10%,rgba(255,240,230,.8) 0 9%,transparent 10%),radial-gradient(circle at 38% 32%,#e8825a,#a8381f 72%)!important;box-shadow:0 4px 14px rgba(0,0,0,.4),0 0 18px rgba(240,110,70,.45)!important}.mxa.mxn .mxo-s.g3 i{background:radial-gradient(circle at 50% 50%,rgba(12,8,36,.72) 0 36%,rgba(12,8,36,.35) 52%,transparent 68%),radial-gradient(circle at 30% 35%,rgba(60,60,70,.45) 0 9%,transparent 10%),radial-gradient(circle at 62% 28%,rgba(60,60,70,.4) 0 6%,transparent 7%),radial-gradient(circle at 55% 62%,rgba(60,60,70,.45) 0 12%,transparent 13%),radial-gradient(circle at 25% 68%,rgba(60,60,70,.35) 0 7%,transparent 8%),radial-gradient(circle at 35% 30%,#dcdce4,#7c7c8c 80%)!important;box-shadow:0 4px 14px rgba(0,0,0,.4),0 0 18px rgba(200,200,230,.35)!important}.mxa.mxn .mxo-s.g4 i{background:radial-gradient(circle at 50% 50%,rgba(12,8,36,.72) 0 36%,rgba(12,8,36,.35) 52%,transparent 68%),radial-gradient(ellipse 28% 20% at 34% 38%,#4a9a4f 0 70%,transparent 72%),radial-gradient(ellipse 18% 26% at 66% 58%,#3f8a45 0 70%,transparent 72%),radial-gradient(ellipse 14% 10% at 58% 25%,#58a95a 0 70%,transparent 72%),radial-gradient(ellipse 30% 8% at 40% 20%,rgba(255,255,255,.6),transparent),radial-gradient(ellipse 26% 7% at 62% 78%,rgba(255,255,255,.55),transparent),radial-gradient(circle at 35% 30%,#4aa3e0,#134b8f 75%)!important;box-shadow:0 4px 14px rgba(0,0,0,.4),0 0 18px rgba(90,170,255,.6)!important}.mxa.mxn .mxo-s.g5 i{background:radial-gradient(circle at 50% 50%,rgba(12,8,36,.72) 0 36%,rgba(12,8,36,.35) 52%,transparent 68%),linear-gradient(180deg,rgba(255,255,255,.14) 0 14%,transparent 14% 30%,rgba(255,255,255,.1) 30% 40%,transparent 40% 62%,rgba(255,255,255,.14) 62% 70%,transparent 70%),radial-gradient(ellipse 18% 11% at 36% 60%,#0b1f6b 0 70%,transparent 72%),radial-gradient(circle at 35% 30%,#5a82ee,#16318f 75%)!important;box-shadow:0 4px 14px rgba(0,0,0,.4),0 0 18px rgba(100,130,255,.5)!important}.mxa.mxn .mxo-s.g6 i{background:radial-gradient(circle at 50% 50%,rgba(12,8,36,.72) 0 36%,rgba(12,8,36,.35) 52%,transparent 68%),radial-gradient(ellipse 16% 11% at 66% 66%,#b8402a 0 60%,transparent 100%),linear-gradient(180deg,#d9a26b 0 10%,#f3dcc0 10% 22%,#b9743f 22% 34%,#ecd0aa 34% 48%,#a8643a 48% 60%,#f0d9b6 60% 74%,#b87a48 74% 88%,#d9a26b 88%)!important;box-shadow:0 4px 14px rgba(0,0,0,.4),0 0 18px rgba(240,170,100,.45)!important}.mxn .mxo-s i{text-shadow:0 1px 5px rgba(0,0,0,.65);font-size:30px;filter:drop-shadow(0 0 3px rgba(255,255,255,.45))}@media(max-width:999px){.mxa.mxn .mxn-kopf{order:0}.mxa.mxn .mxn-dock{order:1}.mxa.mxn .mxo-w{order:2!important}.mxa.mxn .mxn-dock{order:1!important}.mxa.mxn .mxn-pan,.mxa.mxn .mxn-zs{order:3}.mxa.mxn .mxn-blog{order:4}}@media(min-width:1000px){.mxa.mxn .mxn-dock{margin-top:18px!important}.mxa.mxn .mxo-w{margin-top:150px!important}}@media(max-width:999px){.mxa.mxn .mxn-pan .mxn-zs{order:1!important}.mxa.mxn .mxn-pan .mxn-duo{order:2!important}}@media(min-width:0px){.mxo-bh{position:absolute;left:91%;top:3%;width:15%;translate:-50% -50%;display:flex;flex-direction:column;align-items:center;text-decoration:none!important;z-index:3}.mxo-bh i{position:relative;display:grid;place-items:center;width:100%;aspect-ratio:1;font-style:normal;font-size:34px;line-height:1;filter:drop-shadow(0 0 8px rgba(140,255,200,.75)) drop-shadow(0 3px 4px rgba(0,0,0,.6));animation:mxufo 3.6s ease-in-out infinite}.mxo-bh i:before{content:%22%22;position:absolute;left:50%;top:78%;width:70%;height:46%;translate:-50% 0;background:linear-gradient(180deg,rgba(150,255,210,.5),transparent);clip-path:polygon(25% 0,75% 0,100% 100%,0 100%);z-index:-1}.mxo-bh i u{position:absolute;right:-6%;bottom:6%;font-size:12px;text-decoration:none;filter:none}.mxo-bh span{margin-top:3px;font:700 10px/1.1 sans-serif;color:#f0c862;text-shadow:0 1px 4px #000;white-space:nowrap}}@keyframes mxufo{0%,100%{transform:translate(0,0) rotate(-6deg)}50%{transform:translate(-5px,-6px) rotate(6deg)}}@media(max-width:999px){.mxa.mxn .mxn-dock{grid-template-columns:repeat(var(--n,5),64px)!important;justify-content:space-evenly;gap:2px!important}.mxa.mxn .mxn-dock a.dk i{width:44px!important}.mxa.mxn .mxn-dock a.dk{font-size:.64rem!important}}.mxo-bh i{background:radial-gradient(circle at 50% 45%,rgba(60,40,120,.85),rgba(10,6,34,.92) 70%)!important;border:1px solid rgba(150,255,210,.45);box-shadow:0 0 14px rgba(120,255,200,.35),inset 0 0 10px rgba(0,0,0,.6);font-size:26px!important}.mxo-bh{left:91%!important;top:7%!important;width:13%!important}.mxo-bh i{border-radius:50%!important}.mxa.mxn .mxo-bh{left:91%!important;top:8%!important;width:17%!important;aspect-ratio:1;border-radius:50%;justify-content:center;gap:0;background:radial-gradient(circle at 32% 24%,rgba(255,255,255,.38),rgba(255,255,255,.07) 36%,rgba(18,10,56,.82) 78%);border:1px solid rgba(170,255,225,.55);box-shadow:0 0 16px rgba(120,255,200,.4),inset 0 -6px 12px rgba(0,0,0,.4),inset 0 4px 8px rgba(255,255,255,.18)}.mxa.mxn .mxo-bh i{width:auto!important;aspect-ratio:auto!important;background:none!important;border:0!important;box-shadow:none!important;border-radius:0!important;font-size:25px!important;line-height:1;animation:mxufo 3.6s ease-in-out infinite}.mxa.mxn .mxo-bh i:before{display:none}.mxa.mxn .mxo-bh i u{right:-14px;bottom:-2px;font-size:11px}.mxa.mxn .mxo-bh span{margin-top:2px!important;font-size:9.5px!important}@media(max-width:999px){.mxa.mxn .mxn-dock{grid-template-columns:repeat(6,minmax(0,1fr))!important;justify-content:stretch!important;gap:2px!important}.mxa.mxn .mxn-dock a.dk i{width:42px!important}.mxa.mxn .mxo-bh{left:93.5%!important;top:-36px!important;width:15%!important;z-index:4}}.mxn-dock a.dk.po i{position:relative;background:radial-gradient(circle at 32% 24%,rgba(255,255,255,.35),rgba(255,255,255,.06) 38%,rgba(18,10,56,.85) 80%)!important;border:1px solid rgba(170,255,225,.55)!important;box-shadow:0 0 12px rgba(120,255,200,.4),inset 0 -4px 8px rgba(0,0,0,.4)!important;filter:none!important}.mxn-dock a.dk.po i{animation:mxufo 3.6s ease-in-out infinite}.mxn-dock a.dk.po i u{position:absolute;right:-4px;bottom:-3px;font-size:.62rem;text-decoration:none;filter:none}.mxn-dock a.dk.po i{background:radial-gradient(circle at 35% 28%,#fff3c4 0%,rgba(255,226,140,.55) 28%,rgba(120,80,255,.75) 72%,rgba(40,20,110,.95) 100%)!important;border:1.5px solid rgba(255,236,170,.95)!important;box-shadow:0 0 14px rgba(255,214,110,.85),0 0 30px rgba(140,255,210,.5),inset 0 0 10px rgba(255,255,255,.35)!important;animation:mxufo 3.6s ease-in-out infinite,mxglow 2.6s ease-in-out infinite!important}.mxn-dock a.dk.po{text-shadow:0 0 10px rgba(240,200,98,.8);font-weight:800!important}@keyframes mxglow{0%,100%{box-shadow:0 0 12px rgba(255,214,110,.7),0 0 24px rgba(140,255,210,.4),inset 0 0 8px rgba(255,255,255,.3)}50%{box-shadow:0 0 22px rgba(255,224,130,1),0 0 46px rgba(160,255,220,.75),inset 0 0 14px rgba(255,255,255,.5)}}@media(prefers-reduced-motion:reduce){.mxn-dock a.dk.po i{animation:none!important}}.mxn-dock a.dk.po{color:#f0c862!important;opacity:1}#mxid,.mxnd{background:linear-gradient(135deg,rgba(170,140,255,.34),rgba(110,200,230,.18))!important;border:1px solid rgba(255,255,255,.38)!important;color:#efeaff!important;-webkit-backdrop-filter:blur(14px);backdrop-filter:blur(14px);box-shadow:0 8px 30px rgba(0,0,0,.28),inset 0 1px 0 rgba(255,255,255,.14)}#mxid b,#mxid span,#mxid p,.mxnd-h{color:#f4efff!important}.mxnd button.mxnd-k{background:rgba(255,255,255,.2)!important;border:1px solid rgba(255,255,255,.4)!important;color:#fff!important;box-shadow:inset 0 1px 0 rgba(255,255,255,.12)}.mxnd button.mxnd-k b{color:#fff!important}.mxnd button.mxnd-k::after{border-color:#f0c862!important}.mxnd button.mxnd-k[aria-expanded=true]{background:rgba(240,200,98,.22)!important;border-color:#f0c862!important}.mxnd button.mxnd-k[aria-expanded=true] b{color:#fff!important}.mxnd-p{background:rgba(20,12,60,.45)!important;border:1px solid rgba(255,255,255,.25)!important;color:#ece8ff!important}.mxnd-p,.mxnd-p *:not(.mxnw-st):not(a){color:#ece8ff!important}.mxnd-p a{color:#f0c862!important}.mxnd-p b,.mxnd-p strong{color:#fff!important}#mxid textarea{background:rgba(255,255,255,.16)!important;border:1px solid rgba(255,255,255,.4)!important;color:#fff!important}#mxid textarea::placeholder{color:rgba(255,255,255,.75)}#mxid button[type=submit]{background:linear-gradient(135deg,#f6dc8f,#c9a13b)!important;color:#1b1533!important;box-shadow:0 4px 14px rgba(201,161,59,.4)}#mxid{background:rgba(255,255,255,.07)!important;border:1px solid rgba(255,255,255,.18)!important;border-radius:20px!important;padding:14px 18px!important;box-sizing:border-box}@media(min-width:1000px){#mxid{max-width:1240px!important;margin:22px auto 10px!important;display:flex!important;align-items:center;gap:8px 22px;flex-wrap:wrap}#mxid .mxid-t{flex:0 0 270px}#mxid form{flex:1 1 420px;margin:0!important;display:flex!important;flex-wrap:nowrap!important;align-items:center!important;gap:12px}#mxid form textarea{flex:1 1 auto!important;min-height:46px!important;height:46px!important;max-height:46px!important;padding:11px 14px!important;resize:none!important}#mxid .mxid-m{flex:1 1 100%;margin:0!important}}#mxid .mxid-t span{font-size:14px;opacity:.85}.mxa.mxn .mxn-kopf .mxnw-k.mxnw-f{font-size:inherit}.mxa.mxn .mxn-kopf .mxnw-f:after{font-size:9px!important;letter-spacing:-.02em!important;white-space:nowrap!important}@media(max-width:999px){.mxa.mxn{position:relative!important}.mxa.mxn .mxn-kopf{padding:66px 12px 10px!important;min-height:0!important}.mxa.mxn .mxn-kopf .mxnw-k,.mxa.mxn .mxn-kopf a.mxn-set{top:7px!important;height:52px!important}.mxa.mxn .mxn-kopf .mxnw-k{right:7px!important}.mxa.mxn .mxn-kopf .mxnw-k.mxnw-f{right:73px!important}.mxa.mxn .mxn-kopf a.mxn-set{left:7px!important}.mxa.mxn .mxn-zw.mxn-kt{position:absolute!important;top:8px!important;left:73px!important;right:auto!important;width:60px!important;height:52px;min-height:0!important;z-index:7}.mxa.mxn .mxn-kt .mxht-kb,.mxa.mxn .mxn-kt .mxht-kb.neu{flex-direction:column!important;width:60px!important;height:52px!important;min-height:0!important;padding:4px 0 0!important;gap:3px!important;border-radius:14px!important}.mxn-kt .mxht-kb:after,.mxn-kt .mxht-kb.neu:after{font-size:10.5px!important}.mxn-kt .mxht-kb:before{font-size:1.3rem!important}}@media(min-width:1000px){.mxa.mxn .mxn-kopf .mxnw-k.mxnw-f{right:86px!important}.mxa.mxn .mxn-zw.mxn-kt{top:14px!important;left:86px!important;right:auto!important}}#mxid{display:flex!important;flex-direction:column;gap:8px!important;padding:12px 16px!important;border-radius:18px!important;max-width:1240px;margin:18px auto 8px!important;box-sizing:border-box}#mxid .mxid-t{flex:none!important;white-space:nowrap}#mxid .mxid-t b{font-size:15px!important;font-weight:700;color:#f3e2ab!important;letter-spacing:.2px}#mxid form{display:flex!important;flex-wrap:nowrap!important;align-items:center!important;gap:10px!important;margin:0!important;width:100%}#mxid form textarea{flex:1 1 auto!important;min-width:0;height:44px!important;min-height:44px!important;max-height:44px!important;padding:11px 14px!important;resize:none!important;border-radius:999px!important;font-size:14px!important;line-height:20px!important;overflow:hidden}#mxid form button[type=submit]{flex:none!important;white-space:nowrap!important;height:44px!important;padding:0 22px!important;border-radius:999px!important;font-size:14.5px!important}#mxid .mxid-m{margin:0!important;font-size:13px}#mxid .mxid-m:empty{display:none}@media(min-width:1000px){#mxid{flex-direction:row!important;align-items:center!important;gap:22px!important;flex-wrap:nowrap!important;padding:12px 18px!important}#mxid .mxid-t{flex:none!important}#mxid form{flex:1 1 auto!important;width:auto}#mxid .mxid-m{flex:none!important}}@media(min-width:1000px){.mxa.mxn .mxn-kopf .mxn-zw.mxn-kt{top:7px!important;left:86px!important;width:72px!important;height:56px!important}.mxa.mxn .mxn-kopf .mxn-kt .mxht-kb,.mxa.mxn .mxn-kopf .mxn-kt .mxht-kb.neu{flex-direction:column!important;width:72px!important;height:56px!important;min-height:0!important;padding:4px 0 0!important;gap:3px!important;border-radius:14px!important;background:rgba(255,255,255,.07)!important;border:1px solid rgba(240,200,98,.45)!important}.mxa.mxn .mxn-kopf .mxn-kt .mxht-kb:before{font-size:26px!important;line-height:1!important;text-shadow:0 0 10px rgba(240,200,98,.7)}.mxa.mxn .mxn-kopf .mxn-kt .mxht-kb:after,.mxa.mxn .mxn-kopf .mxn-kt .mxht-kb.neu:after{font-size:11px!important;font-weight:700!important;line-height:1.2!important;font-family:inherit!important;color:#f3e2ab!important;letter-spacing:0!important}}@media(min-width:1000px){.mxa.mxn .mxn-pan .mxn-zs,.mxa.mxn .mxn-zs{grid-template-columns:repeat(12,minmax(0,1fr))!important;grid-auto-columns:auto!important}.mxa.mxn .mxn-zs>.mxn-zw{grid-column:span 3;min-width:0}.mxa.mxn .mxn-zs>.mxn-zw:nth-child(n+5){grid-column:span 2}.mxa.mxn .mxn-zs>.mxn-zw.mxn-chw{grid-column:span 6!important}.mxa.mxn .mxn-zs>.mxn-zw:nth-child(n+5) a.mxn-z{min-height:68px!important;padding:6px 4px!important;align-items:center!important;justify-content:center!important;text-align:center!important}.mxa.mxn .mxn-zs>.mxn-zw:nth-child(n+5) a.mxn-z>b{font-size:1.35rem!important;line-height:1.1;text-align:center}.mxa.mxn .mxn-zs>.mxn-zw:nth-child(n+5) a.mxn-z>span{font-size:11.5px!important;text-align:center!important;line-height:1.2;width:100%}.mxa.mxn .mxn-zs>.mxn-zw.mxn-chw a.mxn-chz{min-height:68px}}@media(min-width:1000px){.mxa.mxn .mxn-zs .mxn-bo .mxbo-st{display:contents!important}.mxa.mxn .mxn-zs .mxn-bo .mxbo-mt{grid-column:span 2!important;min-height:68px!important;padding:6px 4px!important;align-items:center!important;justify-content:center!important;text-align:center!important}.mxa.mxn .mxn-zs .mxn-bo .mxbo-mt .mz{font-size:1.35rem!important}.mxa.mxn .mxn-zs .mxn-bo .mxbo-mt .mn{font-size:11.5px!important;color:#a79fd6!important;line-height:1.2;text-align:center}}.mxa.mxn .mxn-kopf .mxn-zw.mxn-kt{width:50px!important;height:auto!important;transform:rotate(-4deg);transform-origin:50% 60%}.mxa.mxn .mxn-kopf .mxn-kt .mxht-kb,.mxa.mxn .mxn-kopf .mxn-kt .mxht-kb.neu{position:relative;width:50px!important;height:64px!important;padding:0!important;gap:2px!important;justify-content:center!important;border-radius:9px!important;border:1.5px solid #f0c862!important;background:linear-gradient(165deg,#3b1f86,#1a1040 70%)!important;box-shadow:0 0 0 3px rgba(240,200,98,.12) inset,0 4px 14px rgba(0,0,0,.4),0 0 12px rgba(240,200,98,.25)!important}.mxa.mxn .mxn-kopf .mxn-kt .mxht-kb:before{font-size:24px!important;color:#f6dc8f!important}.mxa.mxn .mxn-kopf .mxn-kt .mxht-kb:after,.mxa.mxn .mxn-kopf .mxn-kt .mxht-kb.neu:after{content:"Tages\A karte"!important;white-space:pre;text-align:center;font-size:9.5px!important;line-height:1.15!important;font-weight:700!important;color:#f3e2ab!important}.mxa.mxn .mxn-kopf .mxn-kt .mxht-kb.neu{box-shadow:0 0 0 3px rgba(240,200,98,.2) inset,0 0 16px rgba(240,200,98,.7)!important}@media(max-width:999px){.mxa.mxn .mxn-zw.mxn-kt{top:5px!important;left:78px!important}.mxa.mxn .mxn-kopf .mxn-kt .mxht-kb,.mxa.mxn .mxn-kopf .mxn-kt .mxht-kb.neu{height:56px!important}}@media(min-width:1000px){.mxa.mxn .mxn-kopf .mxn-zw.mxn-kt{top:4px!important;left:90px!important;width:50px!important}.mxa.mxn .mxn-kopf .mxn-kt .mxht-kb,.mxa.mxn .mxn-kopf .mxn-kt .mxht-kb.neu{width:50px!important;height:64px!important;padding:0!important}}a.mxn-ch3 .mxn-cx{grid-area:x;font-size:.7rem;color:#cfc8ff;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:100%}a.mxn-ch3{grid-template-areas:"rg s" "rg b" "rg e" "rg x"!important}a.mxn-ch3 em{white-space:normal!important}@media(min-width:1000px){a.mxn-chz{gap:3px!important;padding:8px 10px!important}a.mxn-chz small{order:1;font-size:.62rem!important;white-space:normal!important}a.mxn-chz b{order:2}a.mxn-chz em{order:3;font-size:.78rem!important;white-space:normal!important}a.mxn-chz:after{order:4;margin:2px 0}a.mxn-chz .mxn-cx{order:5;font-size:.74rem;color:#e6e1ff;white-space:normal;line-height:1.25}.mxa.mxn .mxn-zs>.mxn-zw.mxn-chw a.mxn-chz{min-height:96px}.mxa.mxn .mxn-zs>.mxn-zw.mxn-chw{align-self:stretch}}@media(min-width:1000px){a.mxn-chz{gap:2px!important;padding:6px 8px!important;overflow:hidden}a.mxn-chz small{font-size:.56rem!important;letter-spacing:.03em!important;white-space:nowrap!important;overflow:hidden;text-overflow:ellipsis;max-width:100%}a.mxn-chz b{font-size:.88rem!important;line-height:1.15!important}a.mxn-chz em{font-size:.7rem!important;white-space:nowrap!important;overflow:hidden;text-overflow:ellipsis;max-width:100%;line-height:1.2}a.mxn-chz:after{margin:1px 0!important;height:4px!important}a.mxn-chz .mxn-cx{font-size:.7rem!important;white-space:nowrap!important;overflow:hidden;text-overflow:ellipsis;max-width:100%;line-height:1.2}.mxa.mxn .mxn-zs>.mxn-zw.mxn-chw a.mxn-chz{min-height:0!important}}@keyframes mxin{0%,100%{opacity:.05}50%{opacity:.13}}.mxn-pan{position:relative;overflow:hidden}.mxn-pan:after{content:"\\221E";position:absolute;right:6px;bottom:-34px;font-size:170px;line-height:1;font-family:Georgia,serif;color:#f0c862;opacity:.07;pointer-events:none;z-index:0;animation:mxin 9s ease-in-out infinite}@media(prefers-reduced-motion:reduce){.mxn-pan:after{animation:none}}@keyframes mxsh{0%,86%{opacity:0;transform:translate(0,0) rotate(24deg)}88%{opacity:1}100%{opacity:0;transform:translate(-190px,86px) rotate(24deg)}}.mxn-kopf:before{content:"";position:absolute;right:16%;top:-4px;width:70px;height:2px;border-radius:2px;background:linear-gradient(90deg,transparent,#fff);opacity:0;pointer-events:none;animation:mxsh 17s linear infinite 4s}@keyframes mxgl{0%,100%{box-shadow:0 0 0 rgba(240,200,98,0)}50%{box-shadow:0 0 14px rgba(240,200,98,.45)}}a.mxn-ch3 .rg{animation:mxgl 6s ease-in-out infinite}@media(prefers-reduced-motion:reduce){.mxn-kopf:before,a.mxn-ch3 .rg{animation:none}}</style>';
}
function mxa_css() {
	return '<style>'
	. '.mxa{max-width:640px;margin:0 auto;padding:6px 4px 28px;font-family:inherit;color:#e6e1ff}'
	. '.mxa *{box-sizing:border-box}'
	. '.mxa-kopf{padding:20px 18px;border-radius:22px;background:radial-gradient(320px 140px at 95% 0,rgba(124,77,255,.45),transparent 70%),#0b0720;border:1px solid rgba(255,255,255,.14);margin-bottom:14px}'
	. '.mxa-kopf h2{margin:0 0 4px!important;color:#fff!important;font-size:22px!important;line-height:1.25}'
	. '.mxa-kopf p{margin:4px 0 0!important;color:#cfc8ff!important;font-size:15px}'
	. '.mxa a.mxa-weiter{display:block;margin-top:14px;padding:13px 16px;border-radius:14px;background:linear-gradient(180deg,#7c4dff,#4b2fd0)!important;color:#fff!important;text-decoration:none!important;font-weight:700;font-size:15px}'
	. '.mxa a.mxa-weiter span{display:block;font-weight:400;font-size:13px;opacity:.85}'
	. '.mxa-gitter{display:grid;grid-template-columns:1fr 1fr;gap:12px}'
	. '.mxa a.mxa-k{display:flex;flex-direction:column;justify-content:space-between;min-height:96px;padding:14px;border-radius:20px;background:#120c2e!important;border:1px solid rgba(255,255,255,.14);color:#fff!important;text-decoration:none!important;-webkit-tap-highlight-color:transparent}'
	. '.mxa a.mxa-k:active{background:#1e1550!important}'
	. '.mxa-ic{font-size:24px;line-height:1;margin:0 8px 0 0;flex:none}.mxa a.mxa-k>div:first-child{display:flex;align-items:center}'
	. '.mxa-k b{display:block;font-size:15px;line-height:1.25;color:#fff}'
	. '.mxa-k span.mxa-u{display:block;white-space:pre-line;margin-top:4px;font-size:12.5px;line-height:1.3;color:#bdb5f0}'
	. '.mxa a.mxa-k.mxa-ok{border-color:#2e9e5b!important;box-shadow:0 0 0 1px #2e9e5b inset}.mxa a.mxa-k.mxa-ok span.mxa-st{color:#7ee2a4;font-weight:800;margin-top:6px}'
	. '.mxa-hinweis{margin:14px 2px 0;font-size:13px;color:#a89fe0;text-align:center}'
	. '.mxa a.mxa-anm{display:inline-block;margin-top:12px;padding:12px 20px;border-radius:14px;background:linear-gradient(180deg,#7c4dff,#4b2fd0)!important;color:#fff!important;text-decoration:none!important;font-weight:700}'
	. '.mxa a.mxa-traum{display:flex;justify-content:space-between;align-items:center;gap:10px;margin:0 0 12px;padding:10px 14px;border-radius:14px;background:#120c2e!important;border:1px solid rgba(243,223,166,.4);color:#f3dfa6!important;text-decoration:none!important;font-size:14px}'
	. '.mxa a.mxa-traum span+span{font-size:12.5px;opacity:.85;color:#e6e1ff}'
	. '@media(min-width:560px){.mxa-gitter{grid-template-columns:1fr 1fr 1fr}}'
	. '#secondary,.widget-area:not(.footer-widget-area),aside.sidebar,.ast-right-sidebar #secondary,.ast-left-sidebar #secondary{display:none!important}'
	. '#primary,.ast-separate-container #primary{width:100%!important;max-width:100%!important;float:none!important;margin:0!important;padding-left:0!important;padding-right:0!important}'
	. '.ast-separate-container .ast-article-single,.ast-separate-container .ast-article-post{background:transparent!important;border:0!important;box-shadow:none!important;padding:0!important}'
	. 'html.mxapp,body.mxapp{margin-top:0!important;padding-top:0!important;background:#07041a!important}'
	. 'body.mxapp .site-content .ast-container{display:block!important}'
	. '</style>';
}
function mxa_blog_karte( $a, $neu = false, $liste = false ) {
	$u = $a['id'] ? mxa_artikel_url( $a['id'] ) : $a['url'];
	return '<a class="mxa-ba" href="' . esc_url( $u ) . '"' . ( $a['id'] ? '' : mxa_ext( $a['url'] ) ) . '><span class="mxa-bz">' . ( $neu ? '<span class="mxa-bn" style="margin-right:6px">NEU</span>' : '' ) . esc_html( $a['titel'] ) . '</span><span class="mxa-bl">Jetzt lesen &rarr;</span></a>';
}
function mxa_blog_panel() {
	$b = mxa_blog_artikel(); if ( ! $b ) { return ''; }
	$h = '<div class="mxa-bp" id="matrixblogger"><div class="mxa-bt">&#128240; Der Matrixblogger</div><p class="mxa-bs">Jonathans neueste Artikel. Lies sie direkt hier in der App.</p><div class="mxa-blog">';
	$h = str_replace( '<div class="mxa-blog">', '<div class="mxa-b1">' . mxa_blog_karte( $b[0], true ) . '</div><div class="mxa-blog mxa-sl">', $h );
	foreach ( array_slice( $b, 1, 6 ) as $a ) { $h .= mxa_blog_karte( $a, false ); }
	return $h . '</div><a class="mxa-bal" href="' . esc_url( mxa_liste_url() ) . '">Alle Artikel ansehen</a></div>';
}
function mxa_blog_get( $pfad ) {
	$r = wp_remote_get( 'https://www.matrixblogger.de/wp-json/wp/v2/' . $pfad, array( 'timeout' => 5 ) );
	if ( is_wp_error( $r ) || 200 !== (int) wp_remote_retrieve_response_code( $r ) ) { return null; }
	return array( json_decode( wp_remote_retrieve_body( $r ), true ), (int) wp_remote_retrieve_header( $r, 'x-wp-totalpages' ) );
}
function mxa_blog_kategorien() {
	$c = get_transient( 'mxa_blog_kat' ); if ( is_array( $c ) ) { return $c; }
	$out = array(); $g = mxa_blog_get( 'categories?per_page=60&hide_empty=true&orderby=count&order=desc&_fields=id,name,count' );
	if ( $g && is_array( $g[0] ) ) { foreach ( $g[0] as $k ) { if ( ! empty( $k['id'] ) && ! empty( $k['name'] ) && (int) ( $k['count'] ?? 0 ) > 0 && 'uncategorized' !== sanitize_title( $k['name'] ) && 'unkategorisiert' !== sanitize_title( $k['name'] ) ) { $out[] = array( 'id' => (int) $k['id'], 'name' => wp_strip_all_tags( html_entity_decode( $k['name'], ENT_QUOTES, 'UTF-8' ) ) ); } } }
	set_transient( 'mxa_blog_kat', $out, $out ? 6 * HOUR_IN_SECONDS : 10 * MINUTE_IN_SECONDS );
	return $out;
}
function mxa_blog_seite( $kat, $seite ) {
	$k = 'mxa_bl_' . (int) $kat . '_' . (int) $seite; $c = get_transient( $k ); if ( is_array( $c ) ) { return $c; }
	$out = array( 'items' => array(), 'pages' => 1 );
	$g = mxa_blog_get( 'posts?per_page=10&page=' . (int) $seite . ( $kat ? '&categories=' . (int) $kat : '' ) . '&_fields=id,link,title' );
	if ( $g && is_array( $g[0] ) ) { $out = array( 'items' => mxa_blog_parse( $g[0] ), 'pages' => max( 1, (int) $g[1] ) ); }
	set_transient( $k, $out, $out['items'] ? 30 * MINUTE_IN_SECONDS : 5 * MINUTE_IN_SECONDS );
	return $out;
}
function mxa_liste_url( $kat = 0, $seite = 1 ) {
	$base = mxa_seite_hat() ? get_permalink( get_queried_object_id() ) : home_url( '/app/' );
	return add_query_arg( array_filter( array( 'artikel' => 'liste', 'kat' => (int) $kat ?: '', 'seite' => (int) $seite > 1 ? (int) $seite : '', 'app' => mxa_ist_app() ? 1 : '' ), 'strlen' ), $base );
}
function mxa_artikel_liste_html() {
	$home = remove_query_arg( array( 'artikel', 'kat', 'seite' ) );
	$kat = isset( $_GET['kat'] ) ? absint( $_GET['kat'] ) : 0; $seite = isset( $_GET['seite'] ) ? max( 1, absint( $_GET['seite'] ) ) : 1;
	$h = mxa_css() . mxa_entdecken_css() . '<style>.entry-header,h1.entry-title,.ast-page-title,.page-title{display:none!important}@media(min-width:1000px){.mxa:has(>.mxa-art),.mxa:has(.mxa-ln){max-width:1080px!important;width:100%}.mxa-art{padding:30px 40px!important;font-size:18px!important}.mxa-art h1{font-size:32px!important}.mxa-art img{max-width:100%;height:auto}.mxa .mxa-ln{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}.mxa .mxa-ln .mxa-b1{margin:0}}.mxa-b1{margin:0 0 12px}.mxa-bp .mxa-b1 a.mxa-ba{display:flex;flex-direction:column;justify-content:space-between;min-height:110px;background:#fff!important;border:0;box-shadow:0 4px 14px rgba(0,0,0,.28);text-decoration:none!important;border-radius:16px}.mxa-bp .mxa-b1 span.mxa-bz{padding:14px 14px 6px;font-size:17px;line-height:1.3;font-weight:700;color:#1a0b4d}.mxa-bp .mxa-b1 span.mxa-bl{padding:0 14px 14px;font-size:14px;font-weight:800;color:#b8741a}html.mxapp .mxa-blog.mxa-sl,.mxa-blog.mxa-sl{display:flex!important;flex-wrap:nowrap!important;overflow-x:auto!important;overflow-y:hidden!important;scroll-snap-type:x mandatory;-webkit-overflow-scrolling:touch;touch-action:pan-x pan-y;gap:12px}.mxa-bp .mxa-sl a.mxa-ba{flex:0 0 78%!important;scroll-snap-align:start;min-height:130px}.mxa-kd{margin:0 0 14px}.mxa-kd summary{list-style:none;cursor:pointer;display:flex;align-items:center;justify-content:space-between;gap:10px;padding:14px 16px;border-radius:14px;background:#f3dfa6;color:#2a1f08;font-weight:800;font-size:15.5px}.mxa-kd summary::-webkit-details-marker{display:none}.mxa-kd summary:after{content:"\25BE";font-size:18px;transition:transform .2s}.mxa-kd[open] summary:after{transform:rotate(180deg)}.mxa-kd .mxa-chips{padding-top:12px}.mxa-chips{display:flex;flex-wrap:wrap;gap:8px;overflow:visible;padding:2px 0 12px}.mxa .mxa-bp a.mxa-chip{flex:0 0 auto;padding:8px 14px;border-radius:99px;background:rgba(255,255,255,.16);color:#fff!important;text-decoration:none!important;font-size:14px;font-weight:700;border:1px solid rgba(255,255,255,.35)}.mxa .mxa-bp a.mxa-chip.an{background:#f3dfa6;color:#2a1f08!important;border-color:#f3dfa6}.mxa-pg{display:flex;gap:10px;margin-top:12px}.mxa-bp a.mxa-bal.mxa-pgl{margin:0;flex:1}.mxa-pgi{align-self:center;color:#efe8ff;font-size:13px;white-space:nowrap}</style>';
	$h .= '<div class="mxa"><a class="mxa-gl" style="display:inline-block;margin:0 0 12px" href="' . esc_url( $home ) . '">&larr; Zur Startseite</a><div class="mxa-bp" style="margin-top:0"><div class="mxa-bt">&#128240; Der Matrixblogger</div><p class="mxa-bs">Jonathans Artikel, nach Themen sortiert</p><details class="mxa-kd"><summary>' . esc_html( 'Kategorie auswählen' ) . '</summary><div class="mxa-chips"><a class="mxa-chip' . ( $kat ? '' : ' an' ) . '" href="' . esc_url( mxa_liste_url() ) . '">Alle</a>';
	$kn = '';
	foreach ( mxa_blog_kategorien() as $k ) { if ( $kat === $k['id'] ) { $kn = $k['name']; } $h .= '<a class="mxa-chip' . ( $kat === $k['id'] ? ' an' : '' ) . '" href="' . esc_url( mxa_liste_url( $k['id'] ) ) . '">' . esc_html( $k['name'] ) . '</a>'; }
	$h .= '</div></details>' . ( '' !== $kn ? '<p class="mxa-bs" style="margin:-4px 0 12px">Kategorie: <b>' . esc_html( $kn ) . '</b></p>' : '' ) . '<div class="mxa-ln">';
	$d = mxa_blog_seite( $kat, $seite );
	if ( ! $d['items'] ) { $h .= '<p class="mxa-bs">Hier gibt es gerade keine Artikel.</p>'; }
	foreach ( $d['items'] as $a ) { $h .= mxa_blog_karte( $a ); }
	$h .= '</div>';
	if ( $d['pages'] > 1 ) {
		$h .= '<div class="mxa-pg">' . ( $seite > 1 ? '<a class="mxa-bal mxa-pgl" href="' . esc_url( mxa_liste_url( $kat, $seite - 1 ) ) . '">&larr; Neuere</a>' : '' ) . '<span class="mxa-pgi">Seite ' . (int) $seite . ' von ' . (int) $d['pages'] . '</span>' . ( $seite < $d['pages'] ? '<a class="mxa-bal mxa-pgl" href="' . esc_url( mxa_liste_url( $kat, $seite + 1 ) ) . '">Ältere &rarr;</a>' : '' ) . '</div>';
	}
	return $h . '</div></div>';
}
function mxa_artikel_url( $id ) {
	$base = mxa_seite_hat() ? get_permalink( get_queried_object_id() ) : home_url( '/app/' );
	return add_query_arg( array_filter( array( 'artikel' => (int) $id, 'app' => mxa_ist_app() ? 1 : 0 ) ), $base );
}
function mxa_artikel_holen( $id ) {
	$id = (int) $id; if ( $id < 1 ) { return null; }
	$k = 'mxa_art_' . $id; $c = get_transient( $k ); if ( is_array( $c ) ) { return $c ?: null; }
	$out = array();
	$r = wp_remote_get( 'https://www.matrixblogger.de/wp-json/wp/v2/posts/' . $id . '?_fields=id,link,title,content,date', array( 'timeout' => 6 ) );
	if ( ! is_wp_error( $r ) && 200 === (int) wp_remote_retrieve_response_code( $r ) ) {
		$d = json_decode( wp_remote_retrieve_body( $r ), true );
		if ( ! empty( $d['content']['rendered'] ) && ! empty( $d['title']['rendered'] ) ) {
			$html = preg_replace( '#<(script|style|iframe|form)\b.*?</\1>#is', '', (string) $d['content']['rendered'] );
			$out = array( 'titel' => wp_strip_all_tags( html_entity_decode( $d['title']['rendered'], ENT_QUOTES, 'UTF-8' ) ), 'html' => wp_kses_post( $html ), 'url' => esc_url_raw( (string) ( $d['link'] ?? '' ) ), 'datum' => (string) ( $d['date'] ?? '' ) );
		}
	}
	set_transient( $k, $out, $out ? 6 * HOUR_IN_SECONDS : 10 * MINUTE_IN_SECONDS );
	return $out ?: null;
}
function mxa_artikel_html( $id ) {
	$home = remove_query_arg( array( 'artikel', 'kat', 'seite' ) );
	$a = mxa_artikel_holen( $id );
	if ( $a && function_exists( 'mxcs_blog_log' ) ) { mxcs_blog_log( $id, $a['titel'] ); }
	$h = mxa_css() . mxa_entdecken_css() . '<style>.entry-header,h1.entry-title,.ast-page-title,.page-title{display:none!important}@media(min-width:1000px){.mxa:has(>.mxa-art),.mxa:has(.mxa-ln){max-width:1080px!important;width:100%}.mxa-art{padding:30px 40px!important;font-size:18px!important}.mxa-art h1{font-size:32px!important}.mxa-art img{max-width:100%;height:auto}.mxa .mxa-ln{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}.mxa .mxa-ln .mxa-b1{margin:0}}.mxa-art{background:#120c2e;border:1px solid rgba(255,255,255,.14);border-radius:20px;padding:18px 16px;color:#e6e1ff;line-height:1.6;font-size:16px}.mxa-art h1{font-size:22px!important;line-height:1.25;color:#fff!important;margin:0 0 6px!important}.mxa-art h2,.mxa-art h3{color:#f3dfa6!important;line-height:1.3;margin:20px 0 8px!important}.mxa-art p{margin:0 0 14px!important;color:#e6e1ff!important}.mxa-art img,.mxa-art video{max-width:100%!important;height:auto!important;border-radius:12px}.mxa-art a{color:#c9b8ff!important}.mxa-art figure{margin:0 0 14px!important}.mxa-art .mxa-dat{font-size:12.5px;color:#a89fe0;margin:0 0 16px}.mxa-art ul,.mxa-art ol{margin:0 0 14px 20px!important;color:#e6e1ff}.mxa-art blockquote{margin:0 0 14px;padding:8px 14px;border-left:3px solid #7c4dff;color:#cfc8ff}</style>';
	$nav = '<a class="mxa-gl" style="display:inline-block;margin:0 6px 12px 0" href="' . esc_url( $home ) . '">&larr; Zur Startseite</a><a class="mxa-gl" style="display:inline-block;margin:0 0 12px" href="' . esc_url( mxa_liste_url() ) . '">Zur Artikelübersicht</a>';
	$h .= '<div class="mxa">' . $nav;
	if ( ! $a ) { return $h . '<div class="mxa-art"><p>Dieser Artikel konnte gerade nicht geladen werden. Bitte versuche es später noch einmal.</p></div></div>'; }
	$h .= '<article class="mxa-art"><h1>' . esc_html( $a['titel'] ) . '</h1>' . ( $a['datum'] ? '<p class="mxa-dat">' . esc_html( date_i18n( 'j. F Y', strtotime( $a['datum'] ) ) ) . ' · Artikel von Jonathan, Matrixblogger</p>' : '' ) . $a['html'];
	if ( $a['url'] ) { $h .= '<p class="mxa-dat" style="margin-top:20px"><a href="' . esc_url( $a['url'] ) . '" target="_blank" rel="noopener noreferrer">Original auf matrixblogger.de ansehen</a></p>'; }
	$h .= '</article><div class="mxa-bp"><div class="mxa-bt">Weitere Artikel</div><div class="mxa-ln" style="margin-top:10px">';
	$n = 0; foreach ( mxa_blog_artikel() as $x ) { if ( (int) $x['id'] === (int) $id ) { continue; } $h .= mxa_blog_karte( $x ); if ( ++$n >= 4 ) { break; } }
	return $h . '</div></div><div style="margin-top:14px"><a class="mxa-gl" style="display:inline-block;margin:0 6px 0 0" href="' . esc_url( $home ) . '">&larr; Zur Startseite</a><a class="mxa-gl" style="display:inline-block" href="' . esc_url( mxa_liste_url() ) . '">Zur Artikelübersicht</a></div></div>';
}
function mxa_wissen_html() {
	$home = remove_query_arg( array( 'wissen' ) );
	$h = mxa_css() . '<div class="mxa"><a class="mxa-gl" style="display:inline-block;margin:0 0 12px" href="' . esc_url( $home ) . '">&larr; Zur Startseite</a>';
	if ( ! is_user_logged_in() ) {
		$login = add_query_arg( 'mxa_ziel', rawurlencode( ( get_queried_object_id() ? get_permalink( get_queried_object_id() ) : '' ) ?: home_url( '/app/' ) ), mxa_konto_url() );
		return $h . '<p>Bitte zuerst anmelden.</p><a class="mxa-anm" href="' . esc_url( $login ) . '">Anmelden</a></div>';
	}
	if ( ! function_exists( 'mxw_chat_html' ) || ! mxw_darf() ) { return $h . '<p>Dieser Bereich ist noch nicht freigeschaltet.</p></div>'; }
	return $h . mxw_chat_html( true ) . '</div>';
}
function mxa_shortcode() {
	if ( ! empty( $_GET['wissen'] ) ) { return mxa_wissen_html(); }
	if ( isset( $_GET['artikel'] ) && 'liste' === sanitize_key( wp_unslash( $_GET['artikel'] ) ) ) { return mxa_artikel_liste_html(); }
	if ( ! empty( $_GET['artikel'] ) ) { return mxa_artikel_html( absint( $_GET['artikel'] ) ); }
	$uid = get_current_user_id();
	if ( $uid && function_exists( 'mxa_start_neu' ) ) { return mxa_start_neu( $uid ); }
	$h = mxa_css() . '<style>.entry-header,h1.entry-title,.ast-page-title,.page-title{display:none!important}</style><script>(function(){var u=navigator.userAgent||"";var f=/[?&]app=1/.test(location.search);var a=f||/wpmobile|wpmobileapp|; wv\)/i.test(u)||(/(iPhone|iPad|iPod)/.test(u)&&!/Safari/.test(u))||window.navigator.standalone===true;if(a)document.documentElement.className+=" mxapp";})();</script>';
	$nwk = $uid && function_exists( 'mxnw_kachel' ) ? mxnw_kachel() : array( '', '' );
	$GLOBALS['mxht_app'] = 1;
	$ht = $uid && function_exists( 'mxht_kachel' ) ? mxht_kachel( $uid ) : array( '', '' );
	if ( '' !== $ht[0] ) {
		$GLOBALS['mxht_k'] = $ht[0]; $GLOBALS['mxht_p'] = $ht[1]; // Aufgaben-Kachel und Liste kommen weiter unten statt Check-in
		$h .= '<div class="mxa"><div class="mxa-top mxht-top">' . mxht_hallo( $uid ) . $nwk[0] . '</div>' . $nwk[1] . '<div class="mxa-kopf" style="display:none">';
	} else {
	$h .= '<div class="mxa">' . ( '' !== $nwk[0] ? '<div class="mxa-top">' : '' ) . '<div class="mxa-kopf">';
	}
	if ( $uid ) {
		$name = function_exists( 'mxco_name' ) ? mxco_name( $uid ) : wp_get_current_user()->display_name;
		$h .= '<h2>Hallo ' . esc_html( $name ) . '</h2><p>Schön, dass du da bist. Wo möchtest du heute hin?</p>';
	} else {
		$login = add_query_arg( 'mxa_ziel', rawurlencode( ( get_queried_object_id() ? get_permalink( get_queried_object_id() ) : '' ) ?: home_url( '/app/' ) ), mxa_konto_url() );
		$h .= '<h2>Willkommen bei Matrixxer</h2><p>Melde dich an, um dein BaseCamp, dein Traumprotokoll und deine Kurse zu sehen. Den kostenlosen Astralreise-Test kannst du auch ohne Konto starten.</p><a class="mxa-anm" href="' . esc_url( $login ) . '">Anmelden</a>';
	}
	$h .= '</div>' . ( '' !== $ht[0] ? '' : ( '' !== $nwk[0] ? $nwk[0] . '</div>' . $nwk[1] : '' ) ) . ( $uid && function_exists( 'mxu_name' ) ? ( current_user_can( 'manage_options' ) ? '<a class="mxa-bar" href="' . esc_url( mxco_url( array( 'ansicht' => 'uebung' ) ) ) . '"><span>&#129517; <b>' . esc_html( mxu_name() ) . '</b></span><span>dein Zugang</span></a>' : '<div class="mxa-bar" style="opacity:.6"><span>&#128274; <b>' . esc_html( mxu_name() ) . '</b></span><span>noch geschlossen</span></div>' ) : '' ) . ( $uid && function_exists( 'mxz_strip_html' ) ? mxz_strip_html( $uid ) : '' ) . ( $uid && function_exists( 'mxtg_ring_html' ) ? mxtg_css() . mxtg_ring_html( $uid, true ) : '' )  . '';
	if ( ! $uid ) { return $h . '</div>'; } // abgemeldet: nur die Willkommen-Seite mit Anmelden
	$it = array();
	foreach ( mxa_kacheln() as $k ) { $p = explode( "\x01", (string) $k[2] ); $it[] = array( 'u' => $uid ? $k[3] : mxa_login_ziel( $k[3] ), 'l' => $k[1], 'i' => $k[0], 'ok' => ! empty( $p[1] ) && 0 === strpos( $p[1], '✅' ) && false === strpos( $p[1], 'offen' ) && false === strpos( $p[1], 'fehlt' ), 'b' => false !== strpos( (string) $k[3], 'ansicht=academy' ) ? 'NEU' : '' ); }
	return $h . mxa_orbit_html( $it ) . ( function_exists( 'mxan_karte' ) ? mxan_karte() : '' ) . mxa_css_kacheln() . mxa_entdecken_css() . mxa_blog_css2() . mxa_blog_panel() . '</div>';
}
add_shortcode( 'mx_app', 'mxa_shortcode' );

// ---------------------------------------------------------------------------
// Bereich "Entdecken": allgemeine Kacheln (hell, klar abgesetzt) und Artikel von matrixblogger.de
// ---------------------------------------------------------------------------
function mxa_ext( $u ) { $h = wp_parse_url( (string) $u, PHP_URL_HOST ); $e = wp_parse_url( home_url(), PHP_URL_HOST ); return $h && $h !== $e && 'www.' . $h !== $e && $h !== 'www.' . $e ? ' target="_blank" rel="noopener noreferrer"' : ''; }
function mxa_allgemein() {
	$m = 'https://matrixxer.com';
	$l = array(
		array( '✨', 'Welche Essenz passt zu mir?', 'Der kurze Test', $m . '/welche-essenz-passt-zu-mir/' ),
		array( '✨', 'Energie-Essenzen', 'Alle Essenzen im Überblick', $m . '/matrixxer-energie-essenzen/' ),
		array( '🔮', 'FLUX-Transmissionen', 'Energetische Übertragung von FLUX', $m . '/produkt-kategorie/flux-transmissionen/' ),
		array( '🎓', 'Onlinekurse', 'Alle Kurse zum Kaufen', $m . '/produkt-kategorie/onlinekurse/' ),
		array( '🎬', 'Lernvideos', 'Unsere Videos im Überblick', $m . '/matrixxer-youtube-videos-uebersicht/' ),
		array( '📚', 'Matrix Wissen', 'Artikel und Hintergründe', $m . '/matrix-wissen/' ),
		array( '✍️', 'Blog', 'Alle Beiträge', $m . '/blog-2/' ),
		array( '🎬', 'Mediathek', 'Awakening, Interviews und Frequenzen', function_exists( 'mxmd_basis_url' ) ? mxmd_basis_url() : $m . '/mediathek/' ),
		array( '💼', 'Partner werden', 'Geld verdienen als Affiliate', $m . '/partner-anmeldung/' ),
	);
	return apply_filters( 'mxa_allgemein', $l );
}
function mxa_gratis() {
	return apply_filters( 'mxa_gratis', array(
		array( 'Kostenloses Matrix-Seminar', 'https://matrixxer.com/courses/was-ist-die-matrix-kostenfreies-seminar/' ),
		array( 'ChangeNow, Geschenk von FLUX', 'https://matrixxer.com/produkt/changenow-geschenk-von-flux/' ),
		array( 'FLUX Light Reset', 'https://matrixxer.com/produkt/flux-light-reset-sanfte-rueckverbindung-mit-deinem-inneren-licht/' ),
	) );
}
function mxa_blog_artikel() {
	$c = get_transient( 'mxa_blog_feed2' );
	if ( is_array( $c ) ) { return $c; }
	$out = array();
	$r = wp_remote_get( 'https://www.matrixblogger.de/wp-json/wp/v2/posts?per_page=10&_embed=wp:featuredmedia&_fields=id,link,title,_links,_embedded', array( 'timeout' => 4 ) );
	if ( ! is_wp_error( $r ) && 200 === (int) wp_remote_retrieve_response_code( $r ) ) {
		$d = json_decode( wp_remote_retrieve_body( $r ), true );
		$out = mxa_blog_parse( $d );
	}
	set_transient( 'mxa_blog_feed2', $out, $out ? HOUR_IN_SECONDS : 10 * MINUTE_IN_SECONDS );
	return $out;
}
function mxa_blog_parse( $d ) {
	$out = array();
	if ( ! is_array( $d ) ) { return $out; }
	foreach ( $d as $p ) {
		if ( empty( $p['link'] ) || empty( $p['title']['rendered'] ) ) { continue; }
		$bild = '';
		$m = $p['_embedded']['wp:featuredmedia'][0] ?? array();
		if ( ! empty( $m['media_details']['sizes'] ) ) {
			foreach ( array( 'medium_large', 'medium', 'large', 'full' ) as $g ) { if ( ! empty( $m['media_details']['sizes'][ $g ]['source_url'] ) ) { $bild = $m['media_details']['sizes'][ $g ]['source_url']; break; } }
		}
		if ( '' === $bild && ! empty( $m['source_url'] ) ) { $bild = $m['source_url']; }
		$out[] = array( 'id' => (int) ( $p['id'] ?? 0 ), 'titel' => wp_strip_all_tags( html_entity_decode( $p['title']['rendered'], ENT_QUOTES, 'UTF-8' ) ), 'url' => esc_url_raw( $p['link'] ), 'bild' => esc_url_raw( $bild ) );
	}
	return $out;
}
function mxa_entdecken_css() {
	return '<style>'
	. '.mxa-ent{margin-top:26px}.mxa-gratis,.mxa-bp{scroll-margin-top:12px}.mxa-ent h3{margin:0 0 4px!important;color:#2a1f08!important;font-size:20px!important}.mxa-ent .mxa-sub{margin:0 0 12px;font-size:13.5px;color:#5b4713}'
	. '.mxa-liste{display:grid;grid-template-columns:1fr;gap:10px}@media(min-width:560px){.mxa-liste{grid-template-columns:1fr 1fr}}'
	. '.mxa a.mxa-r{display:flex;align-items:center;gap:12px;padding:13px 14px;border-radius:16px;background:linear-gradient(180deg,#f7ecc9,#e7d29a)!important;color:#2a1f08!important;text-decoration:none!important;border:1px solid #c9a95a;-webkit-tap-highlight-color:transparent}'
	. '.mxa a.mxa-r:active{background:#e0c680!important}.mxa-r .mxa-ri{font-size:26px;line-height:1;flex:0 0 auto}.mxa-r b{display:block;font-size:15.5px;line-height:1.2;color:#2a1f08}.mxa-r span.mxa-ru{display:block;font-size:12.5px;line-height:1.3;color:#5b4713;margin-top:2px}'
	. '.mxa-gratis{margin:10px 0 0;padding:14px;border-radius:16px;background:linear-gradient(180deg,#fff7de,#f0dca3);border:1px solid #c9a95a;color:#2a1f08}.mxa-gratis b.mxa-gt{display:block;font-size:15.5px;margin-bottom:8px}'
	. '.mxa a.mxa-gl{display:block;margin-top:6px;padding:10px 12px;border-radius:12px;background:#2a1f08!important;color:#f7ecc9!important;text-decoration:none!important;font-size:14.5px;font-weight:600}'
	. '.mxa-blog{display:flex;gap:12px;overflow-x:auto;overflow-y:hidden;overscroll-behavior-x:contain;scrollbar-width:none;padding:2px 0 6px}.mxa-blog::-webkit-scrollbar{display:none}'
	. '.mxa a.mxa-ba{flex:0 0 220px;min-height:96px;border-radius:16px;overflow:hidden;background:#120c2e!important;border:1px solid rgba(255,255,255,.14);color:#fff!important;text-decoration:none!important}'
	. '.mxa-ba img{display:block;width:100%;aspect-ratio:16/9;object-fit:cover;background:#1e1550}.mxa-ba span{display:block;padding:14px 14px 16px;font-size:14.5px;line-height:1.35;color:#fff}'
	. '.mxa a.mxa-bar{display:flex;justify-content:space-between;align-items:center;margin:-4px 0 14px;padding:11px 16px;border-radius:14px;background:linear-gradient(135deg,#e9cf86,#b88a2e)!important;color:#241800!important;text-decoration:none!important;font-size:15px}.mxa a.mxa-bar span+span{font-size:12.5px;opacity:.8}'
	. '.mxa a.mxa-portal{grid-column:1/-1;min-height:96px!important;flex-direction:row!important;align-items:center;background:linear-gradient(135deg,#e9cf86,#b88a2e)!important;border:1px solid #f3dfa6!important}'
	. '.mxa a.mxa-portal b{color:#241800!important;font-size:18px!important}.mxa a.mxa-portal .mxa-u{color:#4a3508!important}.mxa a.mxa-portal .mxa-ic{margin:0 12px 0 0;font-size:32px}.mxa a.mxa-portal>div{display:flex;align-items:center}'
	. '.mxa-bp{margin-top:26px;padding:18px 14px 16px;border-radius:24px;background:linear-gradient(140deg,#1a0b4d 0%,#5b2fd0 58%,#d4a73f 130%);border:2px solid #f3dfa6;box-shadow:0 8px 26px rgba(91,47,208,.45)}'
	. '.mxa-bp .mxa-bt{display:flex;align-items:center;gap:8px;margin:0 0 2px;font-size:23px;font-weight:800;color:#fff!important;line-height:1.2}.mxa-bp .mxa-bn{display:inline-block;padding:3px 9px;border-radius:99px;background:#f3dfa6;color:#2a1f08;font-size:12px;font-weight:800;letter-spacing:.04em}'
	. '.mxa-bp .mxa-bs{margin:0 0 14px;color:#efe8ff;font-size:14px}'
	. '.mxa-bp .mxa-blog a.mxa-ba{flex:0 0 232px;min-height:150px;display:flex;flex-direction:column;justify-content:space-between;background:#fff!important;border:0;box-shadow:0 4px 14px rgba(0,0,0,.28)}'
	. '.mxa-bp .mxa-ba span.mxa-bz{padding:14px 14px 6px;font-size:16px;line-height:1.3;font-weight:700;color:#1a0b4d}.mxa-bp .mxa-ba span.mxa-bl{padding:0 14px 14px;font-size:14px;font-weight:800;color:#b8741a}'
	. '.mxa-bp a.mxa-bal{display:block;margin-top:12px;padding:13px 16px;border-radius:14px;background:#f3dfa6!important;color:#2a1f08!important;text-decoration:none!important;font-weight:800;font-size:15.5px;text-align:center}'
	. '.mxa-ln{display:grid;gap:10px}.mxa-bp .mxa-ln a.mxa-ba{flex:none;min-height:0;display:flex;flex-direction:column;background:#fff!important;border:0}.mxa-bp .mxa-ba span.mxa-bn{display:inline-block;padding:3px 9px;font-size:12px;color:#2a1f08}'
	. '</style>';
}
function mxa_blog_css2() { static $f = false; if ( $f ) { return ''; } $f = true; return '<style>.mxa-b1{margin:0 0 12px}.mxa-bp .mxa-b1 a.mxa-ba{display:flex;flex-direction:column;justify-content:space-between;min-height:110px;background:#fff!important;border:0;box-shadow:0 4px 14px rgba(0,0,0,.28);text-decoration:none!important;border-radius:16px}.mxa-bp .mxa-b1 span.mxa-bz{padding:14px 14px 6px;font-size:17px;line-height:1.3;font-weight:700;color:#1a0b4d}.mxa-bp .mxa-b1 span.mxa-bl{padding:0 14px 14px;font-size:14px;font-weight:800;color:#b8741a}html.mxapp .mxa-blog.mxa-sl,.mxa-blog.mxa-sl{display:flex!important;flex-wrap:nowrap!important;overflow-x:auto!important;overflow-y:hidden!important;scroll-snap-type:x mandatory;-webkit-overflow-scrolling:touch;touch-action:pan-x pan-y;gap:12px}.mxa-bp .mxa-sl a.mxa-ba{flex:0 0 78%!important;scroll-snap-align:start;min-height:130px}.mxa-kd{margin:0 0 14px}.mxa-kd summary{list-style:none;cursor:pointer;display:flex;align-items:center;justify-content:space-between;gap:10px;padding:14px 16px;border-radius:14px;background:#f3dfa6;color:#2a1f08;font-weight:800;font-size:15.5px}.mxa-kd summary::-webkit-details-marker{display:none}.mxa-kd summary:after{content:"\25BE";font-size:18px;transition:transform .2s}.mxa-kd[open] summary:after{transform:rotate(180deg)}.mxa-kd .mxa-chips{padding-top:12px}</style>'; }
function mxa_entdecken_html() {
	$h = mxa_entdecken_css() . mxa_blog_panel() . '<div class="mxa-ent"><h3>Entdecken</h3><p class="mxa-sub">Shop, Kurse, Wissen und mehr.</p><div class="mxa-liste">';
	foreach ( mxa_allgemein() as $k ) {
		$h .= '<a class="mxa-r" href="' . esc_url( $k[3] ) . '"' . mxa_ext( $k[3] ) . '><span class="mxa-ri">' . esc_html( $k[0] ) . '</span><span><b>' . esc_html( $k[1] ) . '</b><span class="mxa-ru">' . esc_html( $k[2] ) . '</span></span></a>';
	}
	$h .= '</div><div class="mxa-gratis" id="kostenlos"><b class="mxa-gt">🎁 Kostenlos für dich</b>';
	foreach ( mxa_gratis() as $g ) { $h .= '<a class="mxa-gl" href="' . esc_url( $g[1] ) . '">' . esc_html( $g[0] ) . '</a>'; }
	$h .= '</div>';
	return $h . '</div>';
}
add_action( 'wp_head', function () { if ( is_singular() && has_shortcode( (string) get_post_field( 'post_content', get_queried_object_id() ), 'mx_app' ) ) { echo '<meta name="robots" content="noindex,nofollow">' . "\n"; } } );


// App-Erkennung: ?app=1 (merkt sich ein Cookie), Cookie "mxapp", oder App-Browser. ?app=0 schaltet aus.
function mxa_mobil() { return (bool) preg_match( '/Mobile|Android|iPhone|iPad|iPod/i', isset( $_SERVER['HTTP_USER_AGENT'] ) ? (string) $_SERVER['HTTP_USER_AGENT'] : '' ); }
function mxa_ist_app() {
	if ( isset( $_GET['app'] ) ) { return '1' === $_GET['app']; }
	if ( ! empty( $_COOKIE['mxapp'] ) && mxa_mobil() ) { return true; }
	// Handy-Browser: auf BaseCamp, Konto und App-Startseite dieselbe Ansicht wie in der App
	if ( mxa_mobil() && did_action( 'wp' ) && ! is_admin() && ( ( function_exists( 'mxco_is_page' ) && mxco_is_page() ) || ( function_exists( 'is_account_page' ) && is_account_page() ) || mxa_seite_hat() ) ) { return true; }
	$ua = isset( $_SERVER['HTTP_USER_AGENT'] ) ? (string) $_SERVER['HTTP_USER_AGENT'] : '';
	return (bool) preg_match( '/wpmobile|wpmobileapp|; wv\)/i', $ua );
}
// Handy-Browser (nicht die echte App): bekommt die App-Ansicht, aber behaelt die Website-Kopfzeile
function mxa_web_modus() {
	if ( isset( $_GET['app'] ) || ! mxa_mobil() ) { return false; }
	$ua = isset( $_SERVER['HTTP_USER_AGENT'] ) ? (string) $_SERVER['HTTP_USER_AGENT'] : '';
	if ( preg_match( '/wpmobile|wpmobileapp|; wv\)/i', $ua ) || ( preg_match( '/iPhone|iPad|iPod/', $ua ) && false === stripos( $ua, 'Safari' ) ) ) { return false; }
	return mxa_ist_app();
}
function mxa_seite_hat() { return is_singular() && has_shortcode( (string) get_post_field( 'post_content', get_queried_object_id() ), 'mx_app' ); }
add_action( 'init', function () {
	if ( is_admin() || headers_sent() || ! isset( $_GET['app'] ) ) { return; }
	$v = '1' === $_GET['app'] && mxa_mobil() ? '1' : '';
	setcookie( 'mxapp', $v, $v ? time() + YEAR_IN_SECONDS : time() - DAY_IN_SECONDS, COOKIEPATH ?: '/', COOKIE_DOMAIN, is_ssl(), false );
	if ( $v ) { $_COOKIE['mxapp'] = '1'; } else { unset( $_COOKIE['mxapp'] ); }
} );
add_filter( 'body_class', function ( $c ) { if ( mxa_ist_app() ) { $c[] = 'mxapp'; if ( mxa_web_modus() ) { $c[] = 'mxapp-web'; } } return $c; } );
// App-Ansicht auf ALLEN Seiten: Kopfzeile, Video-Leiste, Fussbereich, Seitenleiste, Seitentitel weg, Reiter des BaseCamps einzeilig
add_action( 'wp_head', function () {
	if ( is_admin() ) { return; }
	echo '<script>(function(){var d=document,l=location,u=navigator.userAgent||"",m=l.search.match(/[?&]app=(\d)/);if(m&&m[1]==="0"){d.cookie="mxapp=; path=/; max-age=0";return;}var mob=/Mobile|Android|iPhone|iPad|iPod/i.test(u);var a=(m&&m[1]==="1")||(mob&&!m&&/^\/(community|konto|app)(\/|$)/.test(l.pathname))||(mob&&/(^|;\s*)mxapp=1/.test(d.cookie))||/wpmobile|wpmobileapp|; wv\)/i.test(u)||(/(iPhone|iPad|iPod)/.test(u)&&!/Safari/.test(u))||navigator.standalone===true;if(!a)return;var web=mob&&!m&&!/wpmobile|wpmobileapp|; wv\)/i.test(u)&&!(/(iPhone|iPad|iPod)/.test(u)&&!/Safari/.test(u))&&!navigator.standalone;if(mob&&!web)d.cookie="mxapp=1; path=/; max-age=31536000; SameSite=Lax";d.documentElement.className+=" mxapp"+(web?" mxapp-web":"");d.addEventListener("DOMContentLoaded",function(){d.body.className+=" mxapp"+(web?" mxapp-web":"");});})();</script>' . "\n";
	echo '<style>'
	. '.mxapp:not(.mxapp-web) #masthead,.mxapp:not(.mxapp-web) header.site-header,.mxapp:not(.mxapp-web) .site-header,.mxapp:not(.mxapp-web) .ast-mobile-header-wrap,.mxapp:not(.mxapp-web) #ast-mobile-header,.mxapp:not(.mxapp-web) .ast-above-header-wrap,.mxapp:not(.mxapp-web) .ast-below-header-wrap,.mxapp:not(.mxapp-web) .main-header-bar-wrap,.mxapp:not(.mxapp-web) #mxyp,.mxapp:not(.mxapp-web) #mxyp-row,.mxapp .site-footer,.mxapp #colophon,.mxapp footer,.mxapp .site-above-footer-wrap,.mxapp .site-primary-footer-wrap,.mxapp .site-below-footer-wrap,.mxapp .footer-adv,.mxapp .ast-footer-overlay,.mxapp .ast-small-footer,.mxapp .footer-widget-area-inner,.mxapp .footer-navigation,.mxapp [class*="ast-footer-"],.mxapp #ast-scroll-top,.mxapp .ast-scroll-top-icon,.mxapp .mxsz,.mxapp .mx-topbanner,.mxapp #wpadminbar,.mxapp #secondary,.mxapp .entry-header,.mxapp .entry-title,.mxapp .ast-breadcrumbs-wrapper,.mxapp .comments-area,.mxapp .mxtr-intro{display:none!important}'
	. 'html.mxapp{margin-top:0!important}.mxapp #primary{width:100%!important;max-width:100%!important;float:none!important;margin:0!important}'
	. '.mxapp .site-content .ast-container{padding:0 10px!important;display:block!important}.mxapp .ast-separate-container .ast-article-single,.mxapp .ast-separate-container .ast-article-post{background:transparent!important;border:0!important;box-shadow:none!important;padding:6px 0!important}'
	. '.mxapp .mxco-tabs{display:none!important}'
	. '.mxapp .mxkonto-sub,.mxapp .mxkonto-nav:not(.mxkonto-mnav) .mxkonto-gt{display:none!important}'
	. '.mxapp .mxkonto-nav:not(.mxkonto-mnav){display:flex!important;flex-direction:row!important;flex-wrap:wrap!important;overflow:visible!important;position:static!important;padding:5px!important;gap:6px!important;margin:8px 0 12px!important;border-radius:16px!important;-webkit-overflow-scrolling:auto}'
	. '.mxapp .mxkonto-nav:not(.mxkonto-mnav) .mxkonto-grp,.mxapp .mxkonto-nav:not(.mxkonto-mnav) .mxkonto-fuss{display:contents!important}'
	. '.mxapp .mxkonto-nav:not(.mxkonto-mnav) a.mxkonto-item,.mxapp .mxkonto-nav:not(.mxkonto-mnav) a.mxkonto-out,.mxapp .mxkonto-nav:not(.mxkonto-mnav) a.mxkonto-del{flex:1 1 auto!important;white-space:nowrap;margin:0!important;padding:9px 14px!important;font-size:14px!important;border-top:0!important;width:auto!important}'
	. '.mxapp .mxkonto-nav:not(.mxkonto-mnav) a.mxkonto-del{display:none!important}'
	. '.mxapp .woocommerce{display:block!important}'
	. 'html.mxapp .mxa-blog{display:grid!important;grid-template-columns:1fr;gap:10px;overflow:visible!important;-webkit-overflow-scrolling:auto}'
	. 'html.mxapp .mxa-blog a.mxa-ba,html.mxapp .mxa-bp .mxa-blog a.mxa-ba{flex:none!important;width:auto!important;min-height:0}'
	. 'html.mxapp .mxa-chips{display:flex!important;flex-wrap:wrap!important;overflow:visible!important;-webkit-overflow-scrolling:auto}'
	. '</style>' . "\n";
}, 1 );


// In der App oeffnet die Startseite der Website direkt die App-Startseite (WPMobile startet sonst mit der Website-Startseite)
add_action( 'template_redirect', function () {
	if ( is_admin() || 'nein' === get_option( 'mxa_front', 'ja' ) || 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) || ! is_front_page() || isset( $_GET['artikel'] ) || isset( $_GET['mxa_ziel'] ) || ! mxa_ist_app() ) { return; }
	$id = (int) get_option( 'mxa_seite', 0 ); if ( ! $id ) { $pg = get_page_by_path( 'app' ); $id = $pg ? (int) $pg->ID : 0; }
	if ( ! $id || 'publish' !== get_post_status( $id ) || is_page( $id ) ) { return; }
	wp_safe_redirect( get_permalink( $id ) ); exit;
}, 6 );

// Angemeldet bleiben, bis man sich abmeldet
add_filter( 'auth_cookie_expiration', function ( $len, $uid, $remember ) { return 'nein' === get_option( 'mxa_bleiben', 'ja' ) ? $len : YEAR_IN_SECONDS; }, 99, 3 );
add_action( 'wp_login', function ( $login, $user ) {
	if ( 'nein' === get_option( 'mxa_bleiben', 'ja' ) || ! $user || empty( $user->ID ) || headers_sent() ) { return; }
	wp_set_auth_cookie( $user->ID, true ); // dauerhaft statt nur bis zum Schliessen der App
}, 99, 2 );

// ---------------------------------------------------------------------------
// Admin
// ---------------------------------------------------------------------------
add_action( 'admin_menu', function () { add_submenu_page( 'options-general.php', 'App-Startseite', 'App-Startseite', 'manage_options', 'mxa-admin', 'mxa_admin_page' ); } );
add_action( 'admin_post_mxa_admin', function () {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Keine Berechtigung.' ); }
	check_admin_referer( 'mxa_admin' ); $was = sanitize_key( $_POST['was'] ?? '' );
	if ( 'kacheln' === $was ) { update_option( 'mxa_kacheln', sanitize_textarea_field( wp_unslash( $_POST['kacheln'] ?? '' ) ), false ); }
	if ( 'bleiben' === $was ) { update_option( 'mxa_bleiben', empty( $_POST['bleiben'] ) ? 'nein' : 'ja', false ); }
	if ( 'seite' === $was ) {
		$id = (int) get_option( 'mxa_seite', 0 );
		if ( ! $id || ! get_post( $id ) || 'trash' === get_post_status( $id ) ) {
			$id = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'App', 'post_name' => 'app', 'post_content' => '[mx_app]' ) );
			if ( $id && ! is_wp_error( $id ) ) { update_option( 'mxa_seite', (int) $id, false ); }
		}
	}
	wp_safe_redirect( admin_url( 'options-general.php?page=mxa-admin&ok=1' ) ); exit;
} );
function mxa_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) { return; }
	$id = (int) get_option( 'mxa_seite', 0 ); $link = $id && 'publish' === get_post_status( $id ) ? get_permalink( $id ) : '';
	echo '<div class="wrap"><h1>App-Startseite</h1>'; if ( isset( $_GET['ok'] ) ) { echo '<div class="notice notice-success"><p>Gespeichert.</p></div>'; }
	echo '<h2>1. Seite</h2>';
	if ( $link ) { echo '<p>Deine App-Seite: <a href="' . esc_url( $link ) . '" target="_blank">' . esc_html( $link ) . '</a><br>Diese Adresse trägst du in WPMobile.App als Startseite oder Menüpunkt ein. Zum Testen am Computer: <code>' . esc_html( $link ) . '?app=1</code> (zeigt die Seite ohne Kopf- und Fußzeile).</p>'; }
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxa_admin"><input type="hidden" name="was" value="seite">'; wp_nonce_field( 'mxa_admin' );
	echo '<p><button class="button' . ( $link ? '' : ' button-primary' ) . '">' . ( $link ? 'Seite prüfen' : 'Seite „App" anlegen' ) . '</button> <span class="description">Alternativ legst du selbst eine Seite an und fügst <code>[mx_app]</code> ein.</span></p></form>';
	echo '<h2>Angemeldet bleiben</h2><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxa_admin"><input type="hidden" name="was" value="bleiben">'; wp_nonce_field( 'mxa_admin' );
	echo '<p><label><input type="checkbox" name="bleiben" value="1"' . checked( get_option( 'mxa_bleiben', 'ja' ), 'ja', false ) . '> Mitglieder bleiben angemeldet (ein Jahr), bis sie sich selbst abmelden</label></p><p class="description" style="max-width:760px">Gilt für die Website und die App. Auf fremden Geräten sollte man sich weiterhin abmelden.</p><p><button class="button">Speichern</button></p></form>';
	$q = function ( $u ) { return esc_html( add_query_arg( 'app', '1', $u ) ); };
	echo '<h2>Adressen für die App-Leiste (WPMobile.App)</h2><p class="description" style="max-width:760px">Trage diese Adressen in der App für die Reiter ein. Das <code>?app=1</code> gehört immer dazu, damit die Seiten ohne Kopf- und Fußzeile erscheinen.</p><table class="widefat striped" style="max-width:860px"><tbody>';
	$zeilen = array( array( 'HOME', $link ?: home_url( '/app/' ) ), array( 'Kurse', function_exists( 'mxkonto_endpoint_url' ) ? mxkonto_endpoint_url( 'meine-kurse' ) : mxa_konto_url() ), array( 'Zugänge', function_exists( 'mxkonto_endpoint_url' ) ? mxkonto_endpoint_url( 'meine-zugaenge' ) : mxa_konto_url() ) );
	if ( function_exists( 'mxco_url' ) ) { $zeilen[] = array( 'BaseCamp', mxco_url() ); $zeilen[] = array( 'Journal (Tagebuch)', mxco_url( array( 'ansicht' => 'tagebuch' ) ) ); $zeilen[] = array( 'Zähler', mxco_url( array( 'ansicht' => 'zaehler' ) ) ); $zeilen[] = array( 'Atmen', mxco_url( array( 'ansicht' => 'atmen' ) ) ); $zeilen[] = array( 'Traumprotokoll', mxco_url( array( 'ansicht' => 'traum' ) ) . '#traumform' ); $zeilen[] = array( 'Training', mxco_url( array( 'ansicht' => 'uebung' ) ) ); }
	$zeilen[] = array( 'Konto', mxa_konto_url() );
	foreach ( $zeilen as $z ) { echo '<tr><td style="width:170px"><b>' . esc_html( $z[0] ) . '</b></td><td><code>' . $q( $z[1] ) . '</code></td></tr>'; }
	echo '</tbody></table>';
	echo '<h2>2. Kacheln</h2><p class="description" style="max-width:760px">Leer lassen = Standard (Meine Woche, Mein Bereich, Tageskarte, Beiträge, Tagebuch, Atmen, Traum, FLUX, Mediathek, Erfolge). Essenz-Test liegt unter Entdecken. Oder eine Zeile pro Kachel: <code>Titel | Untertitel | Adresse | Symbol</code>. Die Adresse darf mit / beginnen (z. B. <code>/community/</code>), das Symbol ist optional.</p>';
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxa_admin"><input type="hidden" name="was" value="kacheln">'; wp_nonce_field( 'mxa_admin' );
	echo '<textarea name="kacheln" rows="10" style="width:100%;max-width:760px;font-family:monospace" placeholder="BaseCamp | Wochenimpuls und Tagebuch | /community/ | 👥">' . esc_textarea( (string) get_option( 'mxa_kacheln', '' ) ) . '</textarea><p><button class="button button-primary">Speichern</button></p></form></div>';
}

// ---------------------------------------------------------------------------
// Mein Bereich: BaseCamp-Abschnitte ausgefuehrt (nicht Konto)
// ---------------------------------------------------------------------------
function mxa_bereich_woche_html( $uid ) {
	$s = function_exists( 'mxco_stand' ) ? mxco_stand( $uid ) : array();
	$weeks = function_exists( 'mxco_weeks' ) ? mxco_weeks() : array();
	if ( ! $s || ! $weeks ) {
		return '<div class="mxk-card mxa-ber-sec"><h3>Meine Woche</h3><p>Du hast das BaseCamp noch nicht gestartet.</p></div>';
	}
	$cur = count( $s ); $max = count( $weeks ); $wk = $weeks[ $cur ] ?? null;
	if ( ! $wk ) { return ''; }
	$streak = function_exists( 'mxco_streak' ) ? mxco_streak( $uid ) : 0;
	global $wpdb;
	$start = (int) $s[ $cur - 1 ]; $von = wp_date( 'Y-m-d', $start );
	$tage = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(DISTINCT tag) FROM ' . mxco_t( 'eintrag' ) . ' WHERE user_id=%d AND tag>=%s', $uid, $von ) );
	$pct = (int) round( 100 * $cur / max( 1, $max ) );
	$h = '<div class="mxk-card mxa-ber-sec"><h3>Meine Auswertung</h3>'
		. '<p style="margin:0 0 4px;font-size:18px"><b>Woche ' . (int) $cur . ' von ' . (int) $max . '</b></p>'
		. ( $wk['pfad'] ? '<p class="mxk-small" style="margin:0 0 8px">Pfad ' . (int) $wk['pfad_nr'] . ': ' . esc_html( $wk['pfad'] ) . '</p>' : '' )
		. '<div style="height:10px;border-radius:6px;background:rgba(128,128,128,.25);overflow:hidden;margin:6px 0 12px"><div style="height:100%;width:' . $pct . '%;background:#c9a13b"></div></div>'
		. '<ul class="mxtg-verl" style="list-style:none;padding:0;margin:0 0 12px">'
		. '<li style="padding:6px 0"><b>Diese Woche bearbeitet:</b> an ' . $tage . ' von 7 Tagen</li>'
		. '<li style="padding:6px 0"><b>Aktuelle Aufgabe:</b> ' . esc_html( $wk['titel'] ) . '</li>'
		. ( $streak >= 2 ? '<li style="padding:6px 0"><b>🔥 ' . (int) $streak . ' Tage in Folge</b></li>' : '' )
		. '</ul></div>';
	return $h;
}

function mxa_bereich_uebungen_html( $uid ) {
	if ( ! function_exists( 'mxz_c' ) || ! function_exists( 'mxz_stand' ) ) { return ''; }
	if ( function_exists( 'mxz_statistik_html' ) ) { return mxz_statistik_html( $uid ); }
	$z = array( 'atem' => 'Atmen', 'meditation' => 'Meditieren', 'reality' => 'Reality Check', 'bewusst' => 'Bewusst werden', 'dankbarkeit' => 'Dankbarkeit' ); $zeilen = '';
	foreach ( $z as $slug => $name ) {
		$c = mxz_c( $slug ); if ( ! $c ) { continue; }
		$st = mxz_stand( $uid, $c ); $min = 'minuten' === $c['art']; $u = $min ? ' Min.' : ' Mal';
		$zeilen .= '<li><b>' . esc_html( $c['icon'] . ' ' . $name ) . '</b><br><span class="mxk-small">Heute ' . (int) $st['heute'] . $u . ' · letzte 7 Tage ' . (int) $st['woche'] . $u . ' · insgesamt ' . (int) $st['gesamt'] . $u . '</span></li>';
	}
	if ( '' === $zeilen ) { return ''; }
	return '<div class="mxk-card mxa-ber-sec"><h3>Meine täglichen Übungen</h3><ul class="mxa-ber-ul">' . $zeilen . '</ul></div>';
}
function mxa_reise_karte( $uid ) {
	$uid = (int) $uid; if ( ! function_exists( 'mxtg_werte' ) ) { return ''; }
	$css = '<style>'
		. '.mxr-t{display:block;margin:10px 0 0}'
		. '.mxr-t button{all:unset;box-sizing:border-box;width:100%;cursor:pointer;display:flex;align-items:center;justify-content:space-between;gap:12px;padding:14px 16px;margin:10px 0 0;border-radius:14px;border:1.5px solid rgba(124,77,255,.55);background:rgba(124,77,255,.1)}'
		. '.mxr-t button:hover{background:rgba(124,77,255,.2)}.mxr-t button>span.mxr-tx{flex:1;min-width:0;display:block}.mxr-t button b{display:block;font-size:16px}.mxr-t button small{display:block;font-size:12px;opacity:.8;margin-top:2px}'
		. '.mxr-pf{flex:none;width:34px;height:34px;border-radius:50%;background:#7c4dff;color:#fff;display:flex;align-items:center;justify-content:center;font-size:18px;line-height:1;transition:transform .2s}.mxr-t button.on .mxr-pf{transform:rotate(180deg)}'
		. '.mxr-t button.on{border-color:#7c4dff;background:rgba(124,77,255,.2)}'
		. '.mxr-bar{height:10px;border-radius:6px;background:rgba(128,128,128,.28);overflow:hidden;margin:6px 0}.mxr-bar i{display:block;height:100%;background:linear-gradient(90deg,#7c4dff,#e9cf86)}'
		. '.mxr-p{margin:12px 0 0;padding:14px;border-radius:14px;border:1px solid rgba(128,128,128,.3)}.mxr-js .mxr-p{display:none}.mxr-js .mxr-p.on{display:block}'
		. '.mxr-p h4{margin:0 0 8px}.mxr-lv{list-style:none;margin:8px 0;padding:0}.mxr-lv li{display:flex;justify-content:space-between;gap:10px;padding:6px 8px;border-radius:8px;font-size:14px}.mxr-lv li.am{background:rgba(233,207,134,.28);font-weight:700}.mxr-lv li.ok{opacity:.75}'
		. '.mxr-g{display:grid;grid-template-columns:repeat(auto-fill,minmax(112px,1fr));gap:10px;margin:10px 0}'
		. '.mxr-b{text-align:center;padding:12px 8px;border-radius:14px;border:1px solid rgba(128,128,128,.35);font-size:12px;line-height:1.3}.mxr-b em{display:block;font-style:normal;font-size:28px;margin-bottom:4px}.mxr-b b{display:block;font-size:13px;margin-bottom:3px}.mxr-b small{display:block;opacity:.75}'
		. '.mxr-b.an{border-color:#e9cf86;background:rgba(233,207,134,.2)}.mxr-b.aus{opacity:.5;filter:grayscale(.7)}.mxr-b.aus em:after{content:" 🔒";font-size:14px}'
		. '.mxr-w{display:flex;flex-wrap:wrap;gap:5px;margin:8px 0 4px}.mxr-w a{display:inline-flex;align-items:center;justify-content:center;min-width:24px;height:24px;border-radius:12px;font-size:10px;text-decoration:none!important;border:1px solid rgba(128,128,128,.45);color:inherit!important;opacity:.55}'
		. '.mxr-w a.d{background:#7c4dff;border-color:#7c4dff;color:#fff!important;opacity:1}.mxr-w a.c{background:#e9cf86;border-color:#e9cf86;color:#241800!important;opacity:1;padding:0 10px;font-weight:700;font-size:11px}.mxr-w a.m{border-width:2px;opacity:.9}'
		. '.mxr-h{margin:14px 0 6px}.mxr-wk summary{cursor:pointer;margin:10px 0}'
		. '</style>';
	$w = mxtg_werte( $uid ); $lv = mxtg_level( $w['punkte'] );
	// Abzeichen sammeln
	$items = array();
	foreach ( mxtg_abzeichen( $w ) as $x ) { $items[] = array( $x[0], $x[1], $x[2], (bool) $x[3] ); }
	if ( function_exists( 'mxcb_defs' ) && function_exists( 'mxcb_pruefe' ) ) {
		$have = mxcb_pruefe( $uid );
		foreach ( mxcb_defs() as $k => $d ) { $t = $d[1]; if ( false !== strpos( $t, 'in Folge' ) ) { $t .= ' (Tagebuch)'; } $items[] = array( $d[0], $t, $d[2], isset( $have[ $k ] ) ); }
	}
	$ok = array_values( array_filter( $items, function ( $x ) { return $x[3]; } ) ); $offen = array_values( array_filter( $items, function ( $x ) { return ! $x[3]; } ) );
	$kachel = function ( $l ) { $o = ''; foreach ( $l as $a ) { $o .= '<div class="mxr-b ' . ( $a[3] ? 'an' : 'aus' ) . '"><em>' . $a[0] . '</em><b>' . esc_html( $a[1] ) . '</b><small>' . esc_html( $a[3] ? 'Geschafft' : $a[2] ) . '</small></div>'; } return $o; };
	// Wochen
	$weeks = function_exists( 'mxco_weeks' ) ? mxco_weeks() : array(); $cur = function_exists( 'mxco_stand' ) ? count( (array) mxco_stand( $uid ) ) : 0; $max = count( $weeks );
	$pf = '<span class="mxr-pf" aria-hidden="true"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"><path d="M5 9l7 7 7-7"/></svg></span>';
	$h = $css . '<div class="mxk-card mxa-ber-sec mxr" id="mxr"><h3>Meine Reise</h3><div class="mxr-t">'
		. '<button type="button" data-p="mxr-lv"><span class="mxr-tx"><b>⭐ Level ' . (int) $lv['nr'] . ': ' . esc_html( $lv['name'] ) . '</b><small>' . (int) $w['punkte'] . ' Punkte · ' . ( $lv['next'] ? 'noch ' . (int) $lv['fehlt'] . ' bis „' . esc_html( $lv['next'] ) . '“' : 'höchstes Level' ) . '</small></span>' . $pf . '</button>'
		. '<div class="mxr-p" id="mxr-lv">__LV__</div>'
		. '<button type="button" data-p="mxr-ab"><span class="mxr-tx"><b>🏅 Abzeichen: ' . count( $ok ) . ' von ' . count( $items ) . '</b><small>Tippen zum Ansehen</small></span>' . $pf . '</button>'
		. '<div class="mxr-p" id="mxr-ab">__AB__</div>'
		. ( $weeks && $cur ? '<button type="button" data-p="mxr-wo"><span class="mxr-tx"><b>🧭 Woche ' . (int) $cur . ' von ' . (int) $max . '</b><small>Du bist hier · alle Wochen ansehen</small></span>' . $pf . '</button><div class="mxr-p" id="mxr-wo">__WO__</div>' : '' )
		. '</div>';
	// Geschenk
	if ( function_exists( 'mxcx_aktiv' ) && mxcx_aktiv() ) {
		$st = mxcx_stufen(); $e = mxcx_erreicht( $uid ); $tage = mxcx_tage( $uid ); $n = null; $gw = mxcx_gewaehlt( $uid ); $wahl = false;
		foreach ( $st as $k => $x ) {
			if ( ! empty( $x['aktiv'] ) && '' !== $x['titel'] && ! isset( $e[ $k ] ) && null === $n ) { $n = $x; }
			if ( isset( $e[ $k ] ) && ! empty( $x['wahl'] ) && $x['kurse'] && ! isset( $gw[ $k ] ) ) { $wahl = true; }
		}
		$h .= '<h4 class="mxr-h">🎁 Mein Geschenk</h4>';
		if ( $n ) { $h .= '<p class="mxk-small" style="margin:0">Nächstes Geschenk nach ' . esc_html( $n['label'] ) . ': <b>' . esc_html( $n['titel'] ) . '</b> · ' . (int) $tage . ' von ' . (int) $n['tage'] . ' Tagen</p><div class="mxr-bar"><i style="width:' . (int) min( 100, round( 100 * $tage / $n['tage'] ) ) . '%"></i></div>'; }
		else { $h .= '<p class="mxk-small" style="margin:0">Alle Geschenke sind freigeschaltet. Danke, dass du dabeibleibst!</p>'; }
		$h .= $wahl ? '<p><a class="mxk-btn" href="' . esc_url( mxco_url( array( 'ansicht' => 'geschenke' ) ) ) . '">Wähle jetzt deinen Kurs</a></p>' : '';
	}
	// Bereich Level
	$pl = '<h4>Die 9 Level</h4><ul class="mxr-lv">';
	foreach ( mxtg_level_liste() as $i => $x ) { $cl = ( $i + 1 ) === (int) $lv['nr'] ? 'am' : ( $w['punkte'] >= $x[0] ? 'ok' : '' ); $pl .= '<li class="' . $cl . '"><span>' . ( $w['punkte'] >= $x[0] ? '✅ ' : '' ) . ( $i + 1 ) . '. ' . esc_html( $x[1] ) . '</span><span>ab ' . number_format_i18n( $x[0] ) . ' Punkten</span></li>'; }
	$pl .= '</ul><p class="mxk-small" style="margin:8px 0 0"><b>So bekommst du Punkte:</b> für alles, was du im BaseCamp tust. Was wie viel zählt und woher deine Punkte kommen, steht in Mein Fortschritt unter „Level &amp; Abzeichen“.</p>';
	// Bereich Abzeichen
	$rc = function_exists( 'mxtg_zaehler_heute' ) ? mxtg_zaehler_heute( array( 'reality' ) ) : null; $bw = function_exists( 'mxtg_zaehler_heute' ) ? mxtg_zaehler_heute( array( 'bewusst' ) ) : null;
	$pa = '<h4>Abzeichen (' . count( $ok ) . ' von ' . count( $items ) . ')</h4>';
	if ( null !== $rc || null !== $bw ) { $pa .= '<p class="mxk-small" style="margin:0 0 6px"><b>Heute:</b> ' . ( null !== $rc ? ( $rc ? '✅' : '⚪' ) . ' Reality Check gemacht' : '' ) . ( null !== $rc && null !== $bw ? ' &nbsp; ' : '' ) . ( null !== $bw ? ( $bw ? '✅' : '⚪' ) . ' Bewusst geworden' : '' ) . '</p>'; }
	$pa .= '<div class="mxr-g">' . $kachel( array_merge( $ok, array_slice( $offen, 0, 3 ) ) ) . '</div>';
	if ( count( $offen ) > 3 ) { $pa .= '<details class="mxr-wk"><summary>Alle weiteren Abzeichen (' . ( count( $offen ) - 3 ) . ')</summary><div class="mxr-g">' . $kachel( array_slice( $offen, 3 ) ) . '</div></details>'; }
	// Bereich Wochen
	$pw = '';
	if ( $weeks && $cur ) {
		$pw = '<h4>Du bist in Woche ' . (int) $cur . ' von ' . (int) $max . '</h4><div class="mxr-w">';
		foreach ( $weeks as $nr => $x ) {
			$cl = $nr < $cur ? 'd' : ( $nr === $cur ? 'c' : '' ); $mil = in_array( $nr, array( 4, 10, 26, $max ), true ) ? ' m' : '';
			$pw .= '<a role="presentation" style="cursor:default" class="' . $cl . $mil . '" title="' . esc_attr( 'Woche ' . $nr . ': ' . $x['titel'] ) . '">' . ( 'c' === $cl ? 'Du bist hier · ' . (int) $nr : (int) $nr ) . '</a>';
		}
		$pw .= '</div>';
	}
	$h .= '<script>(function(){var c=document.getElementById("mxr");if(!c)return;c.className+=" mxr-js";c.addEventListener("click",function(e){var b=e.target.closest&&e.target.closest("button[data-p]");if(!b)return;var id=b.getAttribute("data-p"),p=document.getElementById(id),an=p.className.indexOf(" on")>-1;[].forEach.call(c.querySelectorAll(".mxr-p"),function(x){x.className=x.className.replace(" on","")});[].forEach.call(c.querySelectorAll("button[data-p]"),function(x){x.className=""});if(!an){p.className+=" on";b.className="on";}});})();</script>';
	$h = str_replace( array( '__LV__', '__AB__', '__WO__' ), array( $pl, $pa, isset( $pw ) ? $pw : '' ), $h );
	return $h . '</div>';
}
function mxa_bereich_mails_html( $uid ) {
	$z = ''; $post = esc_url( admin_url( 'admin-post.php' ) );
	if ( function_exists( 'mxcx_mail_form' ) ) {
		$an = '1' === (string) get_user_meta( $uid, 'mxcx_mail', true );
		$z .= '<form method="post" action="' . $post . '" class="mxm-r"><input type="hidden" name="action" value="mxcx_mail"><input type="hidden" name="zurueck" value="bereich">' . wp_nonce_field( 'mxcx_mail', '_wpnonce', true, false ) . ( $an ? '' : '<input type="hidden" name="an" value="1">' )
			. '<div><b>📅 Wöchentliche Erinnerung</b><span class="mxk-small">Jeden Sonntag deine Woche per E-Mail.</span></div><button class="mxk-btn' . ( $an ? ' mxk-btn2' : '' ) . '">' . ( $an ? 'Ist an · ausschalten' : 'Einschalten' ) . '</button></form>';
	}
	if ( function_exists( 'mxtr_erinnern' ) ) {
		$an = '1' === (string) get_user_meta( $uid, 'mxtr_mail', true );
		$z .= '<form method="post" action="' . $post . '" class="mxm-r"><input type="hidden" name="action" value="mxtr_einst"><input type="hidden" name="zurueck" value="bereich">' . wp_nonce_field( 'mxtr_einst', '_wpnonce', true, false ) . ( $an ? '' : '<input type="hidden" name="mail" value="1">' )
			. '<div><b>🌙 Traumtagebuch am Morgen</b><span class="mxk-small">Morgens eine kurze Mail, damit du deinen Traum festhältst.</span></div><button class="mxk-btn' . ( $an ? ' mxk-btn2' : '' ) . '">' . ( $an ? 'Ist an · ausschalten' : 'Einschalten' ) . '</button></form>';
	}
	if ( function_exists( 'mxpm_zeile' ) ) { $z .= mxpm_zeile( $uid ); }
	if ( '' === $z ) { return ''; }
	return '<style>.mxm-r{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin:0 0 10px;padding:10px 0;border-bottom:1px solid rgba(128,128,128,.25)}.mxm-r:last-child{border:0;margin:0}.mxm-r>div{min-width:0;flex:1 1 200px}.mxm-r b{display:block}</style><div class="mxk-card mxa-ber-sec"><h3>E-Mail-Erinnerungen</h3>' . $z . '</div>';
}
function mxa_bereich_html( $uid ) {
	$uid = (int) $uid;
	$h = '<style>'
		. '.mxa-ber{margin:0 0 18px}.mxa-ber>h2{margin:0 0 4px;color:#14112b;font-size:22px}.mxa-ber>.mxa-ber-lead{margin:0 0 16px;color:#5a567a}'
		. '.mxa-ber-sec{margin:0 0 14px}.mxa-ber-sec h3{margin:0 0 6px}.mxa-ber-ul{margin:8px 0 12px;padding-left:18px}.mxa-ber-ul li{margin:0 0 6px}'
		. '.mxa .mxa-ber>h2{color:#fff}.mxa .mxa-ber>.mxa-ber-lead{color:#cfc8ff}'
		. '.mxa .mxa-ber-sec{background:#120c2e;border:1px solid rgba(255,255,255,.14);color:#e6e1ff}'
		. '.mxa .mxa-ber-sec h3,.mxa .mxa-ber-sec h4,.mxa .mxa-ber-sec p,.mxa .mxa-ber-sec .mxk-small{color:#e6e1ff}'
		. '.mxa .mxa-ber-sec a.mxk-btn{background:#7c4dff!important;color:#fff!important;border:0!important}'
		. '.mxa .mxa-ber-sec a.mxk-btn2{background:transparent!important;color:#e6e1ff!important;border:1px solid rgba(255,255,255,.28)!important}'
		. '</style><div class="mxa-ber"><h2>Mein Fortschritt</h2>'
		. '<p class="mxa-ber-lead">Alle deine Auswertungen und Statistiken an einem Ort.</p>';
	// Als Kacheln, die darunter aufklappen; E-Mails stehen jetzt unter Einstellungen
	$GLOBALS['mxz_ohne_dank'] = 1; $ueb = mxa_bereich_uebungen_html( $uid ); unset( $GLOBALS['mxz_ohne_dank'] );
	$traum = ''; if ( function_exists( 'mxnl_kurve_html' ) ) { $GLOBALS['mxtr_aus_base'] = mxco_url( array( 'ansicht' => 'bereich', 'k' => 'traum' ) ); $traum = mxnl_kurve_html(); unset( $GLOBALS['mxtr_aus_base'] ); }
	$logb = ''; if ( function_exists( 'mxtb_muster' ) && function_exists( 'mxtb_ok' ) && mxtb_ok() ) { $logb = ( function_exists( 'mxtb_css' ) ? mxtb_css() : '' ) . '<div class="mxtb">' . mxtb_muster() . '</div>'; }
	$F = function_exists( 'mxfz_farben' ) ? mxfz_farben() : array_fill_keys( array( 'ueber', 'logbuch', 'beob', 'nacht', 'relax', 'woche' ), '#7c5cff' );
	$g = function ( $grp, $key, $liste ) use ( $F ) { foreach ( $liste as $i => $x ) { $liste[ $i ]['g'] = $grp; $liste[ $i ]['c'] = $F[ $key ]; } return $liste; };
	$at = function_exists( 'mxfz_atmen' ) ? mxfz_atmen( $uid ) : ''; $rp = function_exists( 'mxfz_ruhepol' ) ? mxfz_ruhepol( $uid ) : '';
	$k = array_merge(
		$g( 'Überblick', 'ueber', array(
			array( 'k' => 'stat', 'i' => '📊', 't' => 'Statistik', 's' => 'Heute, 7 Tage, gesamt', 'h' => function_exists( 'mxtg_fortschritt_html' ) ? mxtg_fortschritt_html( $uid ) : '' ),
			array( 'k' => 'reise', 'i' => '🧭', 't' => 'Meine Reise', 's' => 'Level, Abzeichen', 'h' => mxa_reise_karte( $uid ) ),
			array( 'k' => 'challenge', 'i' => '🤝', 't' => 'Wochenchallenge', 's' => 'Diese und frühere', 'h' => function_exists( 'mxtg_ch_kachel_html' ) ? mxtg_ch_kachel_html( $uid ) : '' ),
		) ),
		$g( 'Logbuch', 'logbuch', array(
			array( 'k' => 'logbuch', 'i' => '📓', 't' => 'Logbuch', 's' => 'Was fällt auf?', 'h' => $logb ),
			array( 'k' => 'dank', 'i' => '🙏', 't' => 'Dankbarkeit', 's' => 'Zähler und Logbuch', 'h' => function_exists( 'mxz_dank_liste_html' ) ? mxz_dank_liste_html( $uid, true ) : '' ),
		) ),
		$g( 'Beobachter', 'beob', array(
			array( 'k' => 'beobachter', 'i' => '🪞', 't' => 'Selbsterkenntnis', 's' => 'Steuer, Trigger, Glaubenssätze', 'h' => '', 'u' => mxco_url( array( 'ansicht' => 'selbsterkenntnis' ) ) ),
			array( 'k' => 'matrix', 'i' => '🌐', 't' => 'Matrix & Realität', 's' => 'Reality Switch, Traumzeichen', 'h' => '', 'u' => mxco_url( array( 'ansicht' => 'matrix' ) ) ),
		) ),
		$g( 'Nachtlabor', 'nacht', array(
			array( 'k' => 'traum', 'i' => '🌙', 't' => 'Nachtlabor', 's' => 'Traumkurve, Woche, Monat', 'h' => $traum ),
		) ),
		$g( 'Relax & Ruhepol', 'relax', array(
			array( 'k' => 'uebungen', 'i' => '🧘', 't' => 'Meine Übungen', 's' => 'Zähler im Verlauf', 'h' => $ueb ),
			array( 'k' => 'atmen', 'i' => '🌬', 't' => 'Atmen', 's' => 'BOLT und Minuten', 'h' => $at ),
			array( 'k' => 'ruhepol', 'i' => '🕊', 't' => 'Ruhepol', 's' => 'Wert, Serien, Verlauf', 'h' => $rp ),
		) ),
		$g( '52 Wochen Programm', 'woche', array(
			array( 'k' => 'woche', 'i' => '📅', 't' => 'Meine Woche', 's' => 'Wochen und Journal', 'h' => mxa_bereich_woche_html( $uid ) ),
		) )
	);
	$h .= mxco_kacheln( 'mxa-ber-k', $k );
	if ( function_exists( 'mxse_url' ) ) { $h .= '<p style="text-align:center;margin:16px 0 0"><a class="mxk-btn mxk-btn2" href="' . esc_url( mxse_url() ) . '">⚙️ Einstellungen öffnen</a><br><span class="mxk-small">Konto, E-Mails und deine Bereiche</span></p>'; }
	return $h . '</div>';
}
add_filter( 'mxco_tabs', function ( $t ) {
	$n = array();
	foreach ( $t as $k => $x ) {
		if ( in_array( $k, array( 'reise', 'geschenke' ), true ) ) { continue; }
		$n[ $k ] = $x;
		if ( 'woche' === $k ) { $n['bereich'] = array( 'Mein Fortschritt', mxco_url( array( 'ansicht' => 'bereich' ) ) ); }
	}
	if ( ! isset( $n['bereich'] ) ) { $n = array( 'bereich' => array( 'Mein Fortschritt', mxco_url( array( 'ansicht' => 'bereich' ) ) ) ) + $n; }
	return $n;
}, 40 );
add_filter( 'mxco_tabs', function ( $t ) { unset( $t['tagebuch'], $t['mediathek'] ); return $t; }, 999 ); // Journal steht jetzt in Woche & Journal
add_filter( 'mxco_ansicht', function ( $x, $ans, $uid ) { return 'bereich' === $ans ? mxa_bereich_html( $uid ) : $x; }, 10, 3 );
// Meine Analyse wohnt im Mentor Portal: der alte Link aus Mein Fortschritt führt dorthin
add_action( 'template_redirect', function () { if ( is_user_logged_in() && 'bereich' === ( $_GET['ansicht'] ?? '' ) && 'analyse' === ( $_GET['k'] ?? '' ) && function_exists( 'mxan_zugang' ) && mxan_zugang() ) { wp_safe_redirect( mxco_url( array( 'ansicht' => 'analyse' ) ) ); exit; } } );

// Kurze Namen fuer die BaseCamp-Reiter und -Kacheln
add_filter( 'mxco_tabs', function ( $t ) {
	$kurz = array( 'woche' => '52 Wochen Programm', 'bereich' => 'Mein Fortschritt', 'lesen' => 'Austausch & Beiträge', 'tagebuch' => 'Journal', 'klartraum' => 'Klartraum', 'traum' => 'Träume', 'reise' => 'Reise', 'tag' => 'Tagesritual', 'frequenzen' => 'Frequenzen', 'flux' => 'FLUX', 'geschenke' => 'Geschenke' );
	foreach ( $kurz as $k => $n ) { if ( isset( $t[ $k ] ) ) { $t[ $k ][0] = $n; } }
	return $t;
}, 99 );


// ---------------------------------------------------------------------------
// BaseCamp: Reihenfolge der Kacheln, Mentor Portal oben abgesetzt, Zurueck-Knopf
// ---------------------------------------------------------------------------
add_filter( 'mxco_tabs', function ( $t ) {
	$reihe = array( 'woche', 'beobachter', 'privat', 'nachtlabor', 'academy', 'atmen', 'lesen', 'flux', 'tag', 'tagebuch', 'klartraum', 'traum', 'mediathek' ); $n = array();
	foreach ( $reihe as $k ) { if ( isset( $t[ $k ] ) ) { $n[ $k ] = $t[ $k ]; } }
	foreach ( $t as $k => $x ) {
		if ( 'uebung' === $k || in_array( $k, array( 'reise', 'geschenke', 'zaehler', 'frequenzen' ), true ) || isset( $n[ $k ] ) ) { continue; }
		$n[ $k ] = $x;
	}
	foreach ( array( 'bereich', 'einstellungen' ) as $zk ) { if ( isset( $n[ $zk ] ) ) { $zv = $n[ $zk ]; unset( $n[ $zk ] ); $n[ $zk ] = $zv; } } // Mein Fortschritt und Einstellungen immer ganz am Ende
	return $n;
}, 100 );

// "Zurück" als goldene Kachel: steht in der ersten Kachel- oder Reiterreihe der Seite, sonst als eigener goldener Knopf oben
function mxa_zt_html( $url ) {
	$css = '<style>.mxco-zt-wrap{margin:0 0 12px}.mxco-zt{display:inline-flex;align-items:center;justify-content:center;gap:6px;min-height:46px;padding:0 18px;border-radius:14px;background:linear-gradient(135deg,#e9cf86,#b88a2e);color:#241800!important;border:1.5px solid #b88a2e;font-weight:800;font-size:15px;line-height:1.15;text-decoration:none!important;box-sizing:border-box;box-shadow:0 2px 8px rgba(184,138,46,.35)}'
		. '.mxz-strip.mxz-hb{grid-template-columns:none!important;grid-auto-flow:column;grid-auto-columns:minmax(0,1fr)}.mxz-strip .mxco-zt{flex-direction:column;gap:2px;width:100%;min-height:52px;height:100%;padding:4px;font-size:12px;border-radius:14px}.mxz-strip .mxco-zt .zi{font-size:20px;line-height:1}</style>';
	$js = '<script>(function(){function g(){var w=document.querySelector(".mxco-zt-wrap");if(!w)return;var a=w.querySelector("a"),c=document.querySelector(".mxsb,.mxz-strip");if(!c||w.contains(c))return;c.insertBefore(a,c.firstChild);if(c.classList.contains("mxz-strip"))c.classList.add("mxz-hb");w.remove()}if(document.readyState==="loading"){document.addEventListener("DOMContentLoaded",g)}else{g()}})();</script>';
	return $css . '<div class="mxco-zt-wrap"><a class="mxco-zt" href="' . esc_url( $url ) . '"><span class="zi">&larr;</span><span class="zl">Zurück</span></a></div>' . $js;
}
add_filter( 'mxco_oben', function ( $h, $uid ) {
	if ( ! function_exists( 'mxco_url' ) ) { return $h; }
	$a = isset( $_GET['ansicht'] ) ? sanitize_key( wp_unslash( $_GET['ansicht'] ) ) : '';
	$css = '<style>'
		. '.mxco-zur{margin:0 0 14px;display:flex;flex-wrap:wrap;gap:10px}.mxco-zur a{display:inline-block;padding:12px 18px;border-radius:14px;background:#fff;color:#14112b!important;border:1px solid #cdbfff;text-decoration:none!important;font-weight:700}'
		. '.mxco-portal{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin:0 0 14px;padding:14px 18px;border-radius:16px;background:linear-gradient(135deg,#e9cf86,#b88a2e);color:#241800!important;text-decoration:none!important;font-size:16px}.mxco-portal b{font-size:17px}.mxco-portal span+span{font-size:13px;font-weight:700;opacity:.85}'
		. '.mxa a.mxa-k[href*="ansicht=reise"],.mxa a.mxa-k[href*="ansicht=geschenke"]{background:#2a0f3d!important;border-color:rgba(255,150,210,.45)!important}'
		. '.mxa-mini a[href*="ansicht=reise"]:not(.is-on),.mxa-mini a[href*="ansicht=geschenke"]:not(.is-on){background:#2a0f3d;border-color:rgba(255,150,210,.45)}'
		. '.mxco-tabs a[href*="ansicht=reise"],.mxco-tabs a[href*="ansicht=geschenke"]{box-shadow:inset 0 -3px 0 #ff8fd0}'
		. '</style>';
	if ( '' !== $a ) {
		$ziel = mxa_ist_app() ? mxa_start_url() : mxco_url();
		if ( 'admin' === $a && function_exists( 'mxse_url' ) ) { $ziel = mxse_url(); }
		// Im Mentor Portal führt Zurück auf die Mentor-Portal-Startseite, nur von dort aus geht es zurück in das BaseCamp
		if ( function_exists( 'mxp_ansichten' ) && function_exists( 'mxp_ok' ) && mxp_ok() && in_array( $a, mxp_ansichten(), true ) && ( 'uebung' !== $a || ! empty( $_GET['reihe'] ) || ! empty( $_GET['meld'] ) ) ) { $ziel = mxco_url( array( 'ansicht' => 'uebung' ) ); }
		return $css . mxa_zt_html( $ziel ) . $h;
	}
	$portal = '';
	if ( function_exists( 'mxu_name' ) ) {
		$hat = function_exists( 'mxp_hat_zugang' ) ? mxp_hat_zugang() : current_user_can( 'manage_options' );
		$offen = ( function_exists( 'mxu_aktive_reihen' ) && mxu_aktive_reihen() ) || $hat;
		// Mit Zugang führt die Leiste ins Mentor Portal, sonst zur Produktseite (Frühzugang)
		$kauf = function_exists( 'mxp_produkt_woo' ) && 'publish' === get_post_status( mxp_produkt_woo() ) ? get_permalink( mxp_produkt_woo() ) : '';
		$in = '<span>&#129517; <b>' . esc_html( mxu_name() ) . '</b></span><span>' . ( $hat ? 'dein Zugang' : 'Frühzugang' ) . '</span>';
		$ziel = $offen ? mxco_url( array( 'ansicht' => 'uebung' ) ) : $kauf;
		if ( ! current_user_can( 'manage_options' ) ) { $ziel = ''; $in = '<span>&#128274; <b>' . esc_html( mxu_name() ) . '</b></span><span>noch geschlossen</span>'; } // geschlossen: kein Link, kein Kauf
		$portal = $ziel ? '<a class="mxco-portal" href="' . esc_url( $ziel ) . '">' . $in . '</a>' : '<div class="mxco-portal">' . $in . '</div>';
	}
	return $css . $portal . $h;
}, 5, 2 );

function mxa_start_url() {
	$u = get_transient( 'mxa_start_url' ); if ( $u ) { return $u; }
	global $wpdb; $id = (int) $wpdb->get_var( "SELECT ID FROM {$wpdb->posts} WHERE post_type='page' AND post_status='publish' AND post_content LIKE '%[mx\\_app%' ORDER BY (post_name='app') DESC, ID ASC LIMIT 1" );
	$u = $id ? get_permalink( $id ) : home_url( '/app/' ); set_transient( 'mxa_start_url', $u, HOUR_IN_SECONDS ); return $u;
}
