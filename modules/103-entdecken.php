<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
/**
 * Entdecken: die kostenlosen Angebote (Seminar „Was ist die Matrix“, Light Reset, ChangeNow, Mediathek).
 * Seit 1.471.0 eine einzige Seite: oben die Bühne, die jeden Inhalt direkt lädt, darunter Regale mit Bild-Karten.
 * Wer in der Community angemeldet ist, hat sie automatisch, ohne Digistore-Kauf.
 * Der Zugang steht im Konto unter „Meine Zugänge“ (ein Bereich „Entdecken: Kostenlose Angebote“)
 * und je Angebot unter „Meine Kurse“ bzw. „Meine Zugänge“.
 */

define( 'MXFREI_STAND', 1 ); // höher setzen, wenn später ein weiteres kostenloses Angebot dazukommt: dann bekommen es alle beim nächsten Besuch

// Woo-Produkt (aus „Produkte → Zugang“) → Kurs oder Bereich dahinter
function mxfrei_ziel( $woo ) {
	$map = (array) get_option( 'mxk_produkte', array() );
	foreach ( (array) ( $map[ $woo ] ?? $map[ (string) $woo ] ?? array() ) as $id ) {
		$id = (int) $id;
		if ( $id && 'publish' === get_post_status( $id ) && in_array( get_post_type( $id ), array( 'mx_kurs', 'mx_bereich' ), true ) ) { return $id; }
	}
	return 0;
}

// Die vier Angebote: Schlüssel, Symbol, Titel, Unterzeile, Ziel-ID, Ausweich-Adresse (falls das Ziel noch nicht zugeordnet ist)
function mxfrei_angebote() {
	$m = 'https://matrixxer.com';
	return array(
		array( 'seminar',    '🎓', 'Was ist die Matrix', 'Kostenloses Seminar',  mxfrei_ziel( 27811 ), $m . '/courses/was-ist-die-matrix-kostenfreies-seminar/' ),
		array( 'lightreset', '✨', 'Light Reset',        'FLUX-Transmission',    mxfrei_ziel( 28749 ), $m . '/produkt/flux-light-reset-sanfte-rueckverbindung-mit-deinem-inneren-licht/' ),
		array( 'changenow',  '🎁', 'ChangeNow',          'Essenz von FLUX',      mxfrei_ziel( 25799 ), $m . '/produkt/changenow-geschenk-von-flux/' ),
		array( 'mediathek',  '🎬', 'Mediathek',          'Kongress, Interviews, Frequenzen', function_exists( 'mxmd_aktiv_id' ) ? (int) mxmd_aktiv_id() : 0, function_exists( 'mxmd_basis_url' ) ? mxmd_basis_url() : $m . '/mediathek/' ),
	);
}

// Adresse innerhalb von BaseCamp: ?ansicht=entdecken&a=<angebot>[&l=<lektion>]
function mxfrei_bc_url( $key = '', $lektion = 0 ) {
	return mxco_url( array( 'ansicht' => 'entdecken' ) + ( $key ? array( 'a' => $key ) : array() ) + ( $lektion ? array( 'l' => (int) $lektion ) : array() ) );
}

// Zu welchem Angebot gehört ein Kurs, Bereich oder eine Lektion? ('' = zu keinem)
function mxfrei_key_fuer( $id ) {
	$id = (int) $id;
	if ( 'mx_lektion' === get_post_type( $id ) ) { $id = (int) get_post_meta( $id, '_mxk_kurs', true ); }
	if ( ! $id ) { return ''; }
	foreach ( mxfrei_angebote() as $a ) { if ( $a[4] && (int) $a[4] === $id ) { return $a[0]; } }
	return '';
}

function mxfrei_url( $a, $uid ) {
	if ( ! $a[4] ) { return $a[5]; } // ohne Zuordnung die alte Produktseite
	return 'mediathek' === $a[0] ? mxfrei_bc_url() . '#mxen-med' : mxfrei_bc_url( $a[0] ); // alles bleibt in BaseCamp, auf der einen Entdecken-Seite
}

// Solange ein Angebot in BaseCamp angezeigt wird, zeigen alle Links der Kurs-, Lektions- und Bereichsseiten wieder in BaseCamp
add_filter( 'post_type_link', function ( $link, $post ) {
	if ( empty( $GLOBALS['mxfrei_bc'] ) || ! $post || ! in_array( $post->post_type, array( 'mx_kurs', 'mx_lektion', 'mx_bereich' ), true ) ) { return $link; }
	$k = mxfrei_key_fuer( $post->ID );
	return $k ? mxfrei_bc_url( $k, 'mx_lektion' === $post->post_type ? $post->ID : 0 ) : $link;
}, 10, 2 );

// Wer angemeldet ist und eine der alten Adressen öffnet (Konto, E-Mail, Lesezeichen, öffentliche Mediathek), landet in BaseCamp
add_action( 'template_redirect', function () {
	if ( ! is_user_logged_in() || ! function_exists( 'mxco_url' ) || isset( $_GET['preview'] ) || isset( $_GET['nobc'] ) ) { return; }
	$ziel = '';
	if ( is_singular( array( 'mx_kurs', 'mx_bereich', 'mx_lektion' ) ) ) {
		$id = (int) get_queried_object_id(); $k = mxfrei_key_fuer( $id );
		if ( $k ) { $ziel = mxfrei_bc_url( $k, 'mx_lektion' === get_post_type( $id ) ? $id : 0 ); }
		elseif ( $id && $id === mxfrei_bereich_id() ) { $ziel = mxfrei_bc_url(); }
	} elseif ( function_exists( 'mxmd_seite_id' ) && mxmd_seite_id() && is_page( mxmd_seite_id() ) ) {
		$ziel = mxfrei_bc_url( 'mediathek' );
		foreach ( array( 'teil', 'kat' ) as $q ) { if ( ! empty( $_GET[ $q ] ) ) { $ziel = add_query_arg( $q, sanitize_key( wp_unslash( $_GET[ $q ] ) ), $ziel ); } }
		if ( empty( $_GET['teil'] ) ) { $ziel = mxfrei_bc_url() . '#mxen-med'; } // ohne Teil: die Entdecken-Seite, gleich beim Regal Mediathek
	}
	if ( '' === $ziel ) { return; }
	if ( ! empty( $_GET['mxk_msg'] ) ) { $ziel = add_query_arg( 'mxk_msg', sanitize_key( wp_unslash( $_GET['mxk_msg'] ) ), $ziel ); }
	wp_safe_redirect( $ziel ); exit;
}, 6 );

// ---------------------------------------------------------------------------
// Der Bereich „Entdecken: Kostenlose Angebote“ (damit der Zugang unter „Meine Zugänge“ steht)
// ---------------------------------------------------------------------------
function mxfrei_bereich_id() {
	$id = (int) get_option( 'mxfrei_bereich', 0 );
	return $id && 'publish' === get_post_status( $id ) ? $id : 0;
}
add_action( 'init', function () {
	if ( mxfrei_bereich_id() || get_option( 'mxfrei_bereich_versucht' ) || ! post_type_exists( 'mx_bereich' ) ) { return; }
	update_option( 'mxfrei_bereich_versucht', 1, false );
	$id = wp_insert_post( array( 'post_type' => 'mx_bereich', 'post_status' => 'publish', 'post_title' => 'Entdecken: Kostenlose Angebote', 'post_content' => '[mx_entdecken]' ) );
	if ( $id && ! is_wp_error( $id ) ) {
		update_post_meta( $id, '_mxk_zugang', 'frei' ); update_post_meta( $id, '_mxk_sprache', 'de' );
		update_option( 'mxfrei_bereich', (int) $id, false );
	}
}, 50 );

// Die Angebote sind „kostenlos nach Anmeldung“ (einmalig gesetzt) und die Mediathek-Videos brauchen ein Konto
add_action( 'init', function () {
	if ( get_option( 'mxfrei_frei_1' ) || ! post_type_exists( 'mx_kurs' ) ) { return; }
	$ok = true;
	foreach ( mxfrei_angebote() as $a ) { if ( 'mediathek' !== $a[0] && ! $a[4] ) { $ok = false; } }
	if ( ! $ok ) { return; } // erst wenn alle drei unter „Produkte → Zugang“ zugeordnet sind
	update_option( 'mxfrei_frei_1', 1, false );
	foreach ( mxfrei_angebote() as $a ) { if ( $a[4] ) { update_post_meta( $a[4], '_mxk_zugang', 'frei' ); } }
	$med = function_exists( 'mxmd_aktiv_id' ) ? (int) mxmd_aktiv_id() : 0;
	if ( $med ) {
		foreach ( get_posts( array( 'post_type' => 'mx_lektion', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids', 'meta_key' => '_mxk_kurs', 'meta_value' => $med, 'suppress_filters' => true ) ) as $lid ) { delete_post_meta( $lid, '_mxk_vorschau' ); }
	}
}, 55 );

// ---------------------------------------------------------------------------
// Zugang automatisch vergeben: bei Anmeldung in der Community, bei jedem Login und einmalig für bestehende Mitglieder
// ---------------------------------------------------------------------------
function mxfrei_vergeben( $uid ) {
	$uid = (int) $uid;
	if ( ! $uid || ! function_exists( 'mxk_grant' ) ) { return; }
	$ids = array( mxfrei_bereich_id() );
	foreach ( mxfrei_angebote() as $a ) { $ids[] = (int) $a[4]; }
	foreach ( array_unique( array_filter( $ids ) ) as $id ) { mxk_grant( $uid, $id, 'community' ); }
	update_user_meta( $uid, 'mxfrei_stand', MXFREI_STAND );
}
add_action( 'user_register', 'mxfrei_vergeben', 30 );
add_action( 'wp_login', function ( $login, $user ) { if ( $user && ! empty( $user->ID ) ) { mxfrei_vergeben( $user->ID ); } }, 30, 2 );
add_action( 'init', function () {
	if ( wp_doing_cron() || ! is_user_logged_in() ) { return; }
	$uid = get_current_user_id();
	if ( (int) get_user_meta( $uid, 'mxfrei_stand', true ) < MXFREI_STAND ) { mxfrei_vergeben( $uid ); }
}, 60 );

// ---------------------------------------------------------------------------
// Anzeige (seit 1.471.0): Entdecken ist eine einzige Seite.
// Oben die Bühne: Jede Karte lädt ihren Inhalt direkt dort hinein (Lektion, Video, Light Reset, ChangeNow, FLUX, Frequenzen),
// ohne Kursübersicht, ohne Zwischenseite, ohne Neuladen. Darunter Regale mit Bild-Karten:
// Weiter ansehen, Seminar, Geschenke von FLUX, Mediathek, Funktionen & Neues.
// ---------------------------------------------------------------------------
function mxfrei_farben() {
	return array( 'weiter' => array( '#b98f2e', '#fbf5e4' ), 'seminar' => array( '#2b8a9a', '#e9f5f7' ), 'flux' => array( '#2b8a8a', '#e3f3f1' ), 'mediathek' => array( '#b98f2e', '#fbf5e4' ), 'neu' => array( '#94785a', '#f6f1ea' ) );
}
function mxfrei_farbe_fuer( $key ) {
	$f = mxfrei_farben();
	return $f[ in_array( $key, array( 'lightreset', 'changenow', 'flux' ), true ) ? 'flux' : ( isset( $f[ $key ] ) ? $key : 'seminar' ) ];
}
function mxfrei_bild( $n ) {
	return defined( 'MXC_FILE' ) && function_exists( 'plugins_url' ) ? plugins_url( 'img/entdecken/' . $n . '.svg', MXC_FILE ) : '';
}
function mxfrei_med_namen() {
	return array( 'frequenzen' => array( 'Binaurale Beats', 'Frequenzen und Klänge' ), 'kongress' => array( 'Awakening Kongress', 'Global Awakening Onlinekongress' ), 'zoom' => array( 'Zoom Meetings', 'Live-Meetings 2021 bis 2024' ), 'interviews' => array( 'Interviews', 'Mit den Matrixxern' ) );
}

// Vorschaubild einer Lektion: Beitragsbild, sonst das Bild des Videos (YouTube direkt, Vimeo einmal nachgefragt und gemerkt)
function mxfrei_video_url( $lid ) {
	$u = trim( (string) get_post_meta( $lid, '_mxk_video', true ) );
	if ( '' !== $u ) { return $u; }
	$p = get_post( $lid );
	if ( $p && preg_match( '#https?://(?:www\.)?(?:youtube\.com/(?:watch\?[^\s"\'<\]]*v=|embed/|shorts/|live/)|youtu\.be/|vimeo\.com/|player\.vimeo\.com/video/)[^\s"\'<\]]+#i', (string) $p->post_content, $m ) ) { return $m[0]; }
	return '';
}
function mxfrei_thumb( $lid, $netz = false ) {
	$lid = (int) $lid;
	if ( ! $lid ) { return ''; }
	if ( function_exists( 'has_post_thumbnail' ) && has_post_thumbnail( $lid ) ) { $t = get_the_post_thumbnail_url( $lid, 'medium_large' ); if ( $t ) { return $t; } }
	$u = mxfrei_video_url( $lid );
	if ( '' === $u ) { return ''; }
	if ( preg_match( '#(?:youtube\.com/(?:watch\?(?:[^\s]*&)?v=|embed/|shorts/|live/)|youtu\.be/)([A-Za-z0-9_-]{11})#', $u, $m ) ) { return 'https://i.ytimg.com/vi/' . $m[1] . '/mqdefault.jpg'; }
	if ( false === stripos( $u, 'vimeo.com' ) || ! function_exists( 'wp_remote_get' ) ) { return ''; }
	$c = get_post_meta( $lid, '_mxfrei_bild', true );
	if ( is_array( $c ) && ( $c['u'] ?? '' ) === $u && ( '' !== ( $c['b'] ?? '' ) || (int) ( $c['t'] ?? 0 ) > time() - DAY_IN_SECONDS ) ) { return (string) $c['b']; }
	if ( ! $netz ) { $GLOBALS['mxfrei_offen'][ $lid ] = 1; return ''; } // beim Aufbau der Seite wird nie nachgefragt (sonst lädt sie langsam): das Bild holt die Seite danach im Hintergrund
	$b = '';
	$r = wp_remote_get( 'https://vimeo.com/api/oembed.json?width=640&url=' . rawurlencode( $u ), array( 'timeout' => 3, 'headers' => array( 'Referer' => home_url( '/' ) ) ) );
	if ( ! is_wp_error( $r ) && 200 === (int) wp_remote_retrieve_response_code( $r ) ) {
		$j = json_decode( (string) wp_remote_retrieve_body( $r ), true );
		if ( is_array( $j ) && ! empty( $j['thumbnail_url'] ) ) { $b = esc_url_raw( $j['thumbnail_url'] ); }
	}
	update_post_meta( $lid, '_mxfrei_bild', array( 'u' => $u, 'b' => $b, 't' => time() ) );
	return $b;
}

// Zu welchem Teil der Mediathek gehört ein Video? ('' = zu keinem)
function mxfrei_teil_von( $lid ) {
	if ( ! function_exists( 'mxmd_teile' ) || ! function_exists( 'mxmd_abschnitt_treffer' ) ) { return ''; }
	$abs = (string) get_post_meta( $lid, '_mxk_abschnitt', true );
	foreach ( mxmd_teile() as $sl => $x ) { if ( ! empty( $x[3] ) && mxmd_abschnitt_treffer( $abs, $x[3] ) ) { return $sl; } }
	return '';
}
// Die Liste, in der eine Lektion steht: alle Lektionen des Kurses oder alle Videos eines Mediathek-Teils
function mxfrei_liste( $key, $id, $teil = '' ) {
	$o = array();
	if ( 'mediathek' === $key ) {
		if ( $teil && function_exists( 'mxmd_lektionen_fuer' ) ) { foreach ( mxmd_lektionen_fuer( $teil ) as $l ) { $o[] = array( 'id' => (int) $l->ID, 'title' => (string) $l->post_title, 'abschnitt' => '' ); } }
		return $o;
	}
	if ( function_exists( 'mxk_lektionen' ) ) { foreach ( mxk_lektionen( $id ) as $l ) { $o[] = array( 'id' => (int) $l['id'], 'title' => (string) $l['title'], 'abschnitt' => (string) $l['abschnitt'] ); } }
	return $o;
}
// Merken, was zuletzt geöffnet wurde (für „Weiter ansehen“)
function mxfrei_merken( $uid, $platz, $lid ) {
	$z = get_user_meta( $uid, 'mxfrei_zuletzt', true ); if ( ! is_array( $z ) ) { $z = array(); }
	$z[ $platz ] = array( 'l' => (int) $lid, 't' => time() );
	uasort( $z, function ( $a, $b ) { return (int) $b['t'] - (int) $a['t']; } );
	update_user_meta( $uid, 'mxfrei_zuletzt', array_slice( $z, 0, 6, true ) );
}
function mxfrei_q() {
	return array( 'a' => isset( $_GET['a'] ) ? sanitize_key( wp_unslash( $_GET['a'] ) ) : '', 'l' => isset( $_GET['l'] ) ? (int) $_GET['l'] : 0, 'teil' => isset( $_GET['teil'] ) ? sanitize_key( wp_unslash( $_GET['teil'] ) ) : '' );
}

// Eine Lektion oder ein Video auf der Bühne: links Video und Text, rechts die Liste; Vor, Zurück und Erledigt wechseln nur den Inhalt
function mxfrei_lektion_html( $uid, $key, $lid, $liste, $wort ) {
	$p = get_post( $lid ); $kurs = (int) get_post_meta( $lid, '_mxk_kurs', true );
	if ( function_exists( 'mxk_can_view_lektion' ) && ! mxk_can_view_lektion( $lid ) ) {
		return function_exists( 'mxk_access_box' ) ? mxk_access_box( $kurs, 'Diese Lektion ist gesperrt', 'This lesson is locked' ) : '<p>Diese Lektion ist gesperrt.</p>';
	}
	$ids = array(); foreach ( $liste as $l ) { $ids[] = $l['id']; }
	$pos = array_search( (int) $lid, $ids, true ); $prev = false !== $pos && $pos > 0 ? $ids[ $pos - 1 ] : 0; $next = false !== $pos && isset( $ids[ $pos + 1 ] ) ? $ids[ $pos + 1 ] : 0;
	$darf = $kurs && function_exists( 'mxk_has_access' ) && mxk_has_access( $kurs, $uid );
	$done = $darf && function_exists( 'mxk_done_ids' ) ? mxk_done_ids( $uid, $kurs ) : array();
	$ist = in_array( (int) $lid, $done, true );
	$h = '<div class="mxen-pl"><div class="mxen-main">';
	$h .= function_exists( 'mxk_embed' ) ? mxk_embed( get_post_meta( $lid, '_mxk_video', true ) ) : '';
	$au = (string) get_post_meta( $lid, '_mxk_audio', true );
	if ( '' !== $au ) { $h .= '<div class="mxk-audio"><audio controls preload="none" style="width:100%" src="' . esc_url( $au ) . '"></audio></div>'; }
	$c = trim( (string) apply_filters( 'the_content', $p->post_content ) );
	if ( '' !== $c ) { $h .= '<div class="mxk-body">' . $c . '</div>'; }
	$h .= '<div class="mxen-nav">' . ( $prev ? '<a class="mxen-nb" data-b="1" href="' . esc_url( mxfrei_bc_url( $key, $prev ) ) . '">&larr; Vorherige</a>' : '<span></span>' );
	if ( $darf ) {
		$h .= $ist ? '<button type="button" class="mxen-nb" data-done="' . (int) $lid . '" data-undo="1">Als unerledigt markieren</button>'
			: '<button type="button" class="mxen-nb mxen-pr" data-done="' . (int) $lid . '">&#10003; ' . ( $next ? 'Erledigt, weiter' : 'Erledigt' ) . '</button>';
	}
	$h .= ( $next ? '<a class="mxen-nb" data-b="1" href="' . esc_url( mxfrei_bc_url( $key, $next ) ) . '">Nächste &rarr;</a>' : '<span></span>' ) . '</div></div>';
	if ( count( $liste ) > 1 ) {
		$n = count( array_intersect( $ids, $done ) ); $tot = count( $ids );
		$h .= '<aside class="mxen-ls"><div class="mxen-lk"><b>Alle ' . esc_html( $wort[1] ) . '</b><span>' . ( $darf ? (int) $n . ' von ' . (int) $tot . ' erledigt' : (int) $tot . ' ' . esc_html( $wort[1] ) ) . '</span></div>'
			. ( $darf ? '<div class="mxen-bar"><span style="width:' . (int) round( 100 * $n / max( 1, $tot ) ) . '%"></span></div>' : '' ) . '<div class="mxen-ll">';
		$abs = null; $mehr = count( array_unique( array_column( $liste, 'abschnitt' ) ) ) > 1;
		foreach ( $liste as $i => $l ) {
			if ( $mehr && $l['abschnitt'] !== $abs ) { $abs = $l['abschnitt']; if ( '' !== $abs ) { $h .= '<div class="mxen-la">' . esc_html( $abs ) . '</div>'; } }
			$d = in_array( $l['id'], $done, true );
			$h .= '<a class="mxen-li' . ( $d ? ' done' : '' ) . ( $l['id'] === (int) $lid ? ' cur' : '' ) . '" data-b="1" href="' . esc_url( mxfrei_bc_url( $key, $l['id'] ) ) . '"><i>' . ( $d ? '&#10003;' : (int) ( $i + 1 ) ) . '</i><span>' . esc_html( $l['title'] ) . '</span></a>';
		}
		$h .= '</div></aside>';
	}
	return $h . '</div>';
}

// Was auf der Bühne steht: array( k Schlüssel, t Titel, s Unterzeile, h Inhalt, u Adresse, f Farbe ) oder null (nichts geöffnet)
function mxfrei_buehne( $uid, $q ) {
	$key = (string) ( $q['a'] ?? '' ); $lek = (int) ( $q['l'] ?? 0 ); $teil = (string) ( $q['teil'] ?? '' );
	if ( '' === $key || ! $uid ) { return null; }
	if ( function_exists( 'mxcs_ans_log' ) && ( 'mediathek' !== $key || '' !== $teil ) ) { mxcs_ans_log( $uid, 'frei:' . ( 'mediathek' === $key ? 'med:' . sanitize_key( $teil ) : sanitize_key( $key ) ) ); } // Statistik: Angebot angesehen
	if ( 'funktionen' === $key ) {
		if ( ! function_exists( 'mxnw_funktionen_liste' ) ) { return null; }
		$t = 'm' === $teil ? 'm' : 'b';
		return array( 'k' => 'funktionen', 't' => 'm' === $t ? 'Mentor Portal' : 'BaseCamp', 's' => 'Alle Funktionen', 'h' => ( function_exists( 'mxnw_css' ) ? mxnw_css() : '' ) . mxnw_funktionen_liste( false, $t ), 'u' => add_query_arg( 'teil', $t, mxfrei_bc_url( 'funktionen' ) ), 'teil' => $t, 'f' => '#b98f2e', 'p' => '#fbf5e4' );
	}
	$farbe = mxfrei_farbe_fuer( $key ); $b = null;
	if ( 'flux' === $key ) {
		$x = apply_filters( 'mxco_ansicht', null, 'flux', $uid );
		if ( ! is_string( $x ) ) { return null; }
		$b = array( 'k' => 'flux', 't' => 'Frage an FLUX', 's' => 'Deine Frage der Woche', 'h' => $x, 'u' => mxfrei_bc_url( 'flux' ) );
	} else {
		$ang = null; foreach ( mxfrei_angebote() as $a ) { if ( $a[0] === $key && $a[4] ) { $ang = $a; } }
		if ( ! $ang ) { return null; }
		$GLOBALS['mxfrei_bc'] = 1; $GLOBALS['mxfq_public'] = 1; // Links bleiben auf der Entdecken-Seite
		mxfrei_vergeben( $uid );
		$id = (int) $ang[4]; $nm = mxfrei_med_namen(); $liste = array(); $wort = array( 'Lektion', 'Lektionen' ); $kopf = $ang[2];
		if ( 'mediathek' === $key ) {
			$wort = array( 'Video', 'Videos' );
			if ( $lek && 'mx_lektion' === get_post_type( $lek ) && 'mediathek' === mxfrei_key_fuer( $lek ) ) { $teil = mxfrei_teil_von( $lek ); }
			elseif ( 'frequenzen' === $teil && function_exists( 'mxfq_html' ) && ( ! function_exists( 'mxfq_aktiv' ) || mxfq_aktiv() || current_user_can( 'manage_options' ) ) ) {
				$b = array( 'k' => $key, 't' => $nm['frequenzen'][0], 's' => 'Mediathek', 'h' => mxfq_html( $uid ), 'u' => add_query_arg( 'teil', 'frequenzen', mxfrei_bc_url( 'mediathek' ) ), 'teil' => 'frequenzen' );
			} elseif ( isset( $nm[ $teil ] ) && 'frequenzen' !== $teil ) { $lek = 0; }
			else { return null; }
			if ( ! $b ) {
				$liste = mxfrei_liste( $key, $id, $teil );
				if ( ! $lek && $liste ) { $z = get_user_meta( $uid, 'mxfrei_zuletzt', true ); $zl = is_array( $z ) ? (int) ( $z[ 'med:' . $teil ]['l'] ?? 0 ) : 0; $lek = $zl && in_array( $zl, array_column( $liste, 'id' ), true ) ? $zl : $liste[0]['id']; }
				if ( ! $lek ) { return null; }
				if ( ! $liste ) { $liste = array( array( 'id' => $lek, 'title' => get_the_title( $lek ), 'abschnitt' => '' ) ); }
				$kopf = isset( $nm[ $teil ] ) ? $nm[ $teil ][0] : 'Mediathek';
			}
		} elseif ( 'mx_kurs' === get_post_type( $id ) && ( $liste = mxfrei_liste( $key, $id ) ) ) {
			if ( ! $lek || ! in_array( $lek, array_column( $liste, 'id' ), true ) ) { $lek = function_exists( 'mxk_next_open' ) ? (int) mxk_next_open( $id, $uid ) : 0; if ( ! $lek ) { $lek = $liste[0]['id']; } }
		} else {
			$p = get_post( $id ); $c = apply_filters( 'the_content', $p->post_content );
			$h = 'mx_kurs' === $p->post_type && function_exists( 'mxk_render_kurs' ) ? mxk_render_kurs( $p, $c ) : ( function_exists( 'mxk_render_bereich' ) ? mxk_render_bereich( $p, $c ) : $c );
			$b = array( 'k' => $key, 't' => $ang[2], 's' => $ang[3], 'h' => $h, 'u' => mxfrei_bc_url( $key ) );
		}
		if ( ! $b ) {
			$pos = array_search( $lek, array_column( $liste, 'id' ), true );
			mxfrei_merken( $uid, 'mediathek' === $key ? 'med:' . $teil : $key, $lek );
			$b = array( 'k' => $key, 't' => get_the_title( $lek ), 's' => $wort[0] . ' ' . ( (int) $pos + 1 ) . ' von ' . count( $liste ) . ' · ' . $kopf, 'h' => mxfrei_lektion_html( $uid, $key, $lek, $liste, $wort ), 'u' => mxfrei_bc_url( $key, $lek ), 'l' => $lek, 'teil' => 'mediathek' === $key ? $teil : ( 'seminar' === $key ? 'seminar' : '' ) );
		}
	}
	// Tabs ([mxtabs]) brauchen ihr Skript und ihre Gestaltung auch auf der Bühne
	if ( false !== strpos( $b['h'], 'mxt-body' ) && function_exists( 'mxt_js' ) && function_exists( 'mxt_css' ) ) { $b['h'] .= '<style>' . mxt_css() . '</style><script>' . mxt_js() . '</script>'; }
	$b['f'] = $farbe[0]; $b['p'] = $farbe[1];
	return $b;
}

// Alles, was die Regale und das Startbild brauchen
function mxfrei_daten( $uid ) {
	$d = array( 'ang' => array(), 'sem' => null, 'med' => array(), 'meddone' => array(), 'weiter' => array() );
	foreach ( mxfrei_angebote() as $a ) { $d['ang'][ $a[0] ] = $a; }
	$z = get_user_meta( $uid, 'mxfrei_zuletzt', true ); if ( ! is_array( $z ) ) { $z = array(); }
	$s = $d['ang']['seminar'];
	if ( $s[4] && 'mx_kurs' === get_post_type( $s[4] ) && ( $L = mxfrei_liste( 'seminar', $s[4] ) ) ) {
		$done = function_exists( 'mxk_done_ids' ) ? mxk_done_ids( $uid, $s[4] ) : array(); $ids = array_column( $L, 'id' ); $n = count( array_intersect( $ids, $done ) ); $tot = count( $L );
		$next = function_exists( 'mxk_next_open' ) ? (int) mxk_next_open( $s[4], $uid ) : 0; if ( ! in_array( $next, $ids, true ) ) { $next = $ids[0]; }
		$pos = (int) array_search( $next, $ids, true ) + 1; $neu = ! $n && empty( $z['seminar'] );
		$d['sem'] = array( 'id' => (int) $s[4], 'L' => $L, 'done' => $done, 'n' => $n, 'tot' => $tot, 'next' => $next, 'start' => ! $neu );
		$d['weiter'][] = array( 't' => (int) ( $z['seminar']['t'] ?? 0 ), 'href' => mxfrei_bc_url( 'seminar', $next ), 'titel' => $s[2], 'bild' => mxfrei_thumb( $next ), 'fb' => mxfrei_bild( 'seminar' ),
			'sub' => $n >= $tot ? 'Abgeschlossen, noch einmal ansehen' : ( $neu ? $tot . ( 1 === $tot ? ' Lektion' : ' Lektionen' ) . ', jetzt starten' : 'Lektion ' . $pos . ' von ' . $tot ),
			'btn' => $neu ? 'Seminar starten' : 'Weiter ansehen' );
	}
	$m = $d['ang']['mediathek'];
	if ( $m[4] && function_exists( 'mxmd_teile' ) && function_exists( 'mxmd_lektionen_fuer' ) ) {
		$tm = mxmd_teile(); $nm = mxfrei_med_namen();
		$d['meddone'] = function_exists( 'mxk_done_ids' ) ? mxk_done_ids( $uid, $m[4] ) : array();
		foreach ( array( 'frequenzen', 'kongress', 'zoom', 'interviews' ) as $sl ) {
			if ( ! isset( $tm[ $sl ] ) ) { continue; }
			if ( 'frequenzen' === $sl ) {
				if ( function_exists( 'mxfq_html' ) && ( ! function_exists( 'mxfq_aktiv' ) || mxfq_aktiv() || current_user_can( 'manage_options' ) ) ) { $d['med'][ $sl ] = array( 'name' => $nm[ $sl ][0], 'sub' => $nm[ $sl ][1], 'L' => null ); }
				continue;
			}
			$L = mxfrei_liste( 'mediathek', $m[4], $sl );
			if ( $L ) { $d['med'][ $sl ] = array( 'name' => $nm[ $sl ][0], 'sub' => $nm[ $sl ][1], 'L' => $L ); }
		}
		foreach ( $z as $platz => $e ) {
			$sl = 0 === strpos( (string) $platz, 'med:' ) ? substr( $platz, 4 ) : ''; $lid = (int) ( $e['l'] ?? 0 );
			if ( '' === $sl || empty( $d['med'][ $sl ]['L'] ) ) { continue; }
			$ids = array_column( $d['med'][ $sl ]['L'], 'id' ); $pos = array_search( $lid, $ids, true );
			if ( false === $pos ) { continue; }
			$d['weiter'][] = array( 't' => (int) ( $e['t'] ?? 0 ), 'href' => mxfrei_bc_url( 'mediathek', $lid ), 'titel' => $d['med'][ $sl ]['L'][ $pos ]['title'], 'bild' => mxfrei_thumb( $lid ), 'fb' => mxfrei_bild( $sl ),
				'sub' => $d['med'][ $sl ]['name'] . ' · Video ' . ( $pos + 1 ) . ' von ' . count( $ids ), 'btn' => 'Weiter ansehen' );
		}
	}
	usort( $d['weiter'], function ( $a, $b ) { return $b['t'] - $a['t']; } );
	$d['weiter'] = array_slice( $d['weiter'], 0, 4 );
	return $d;
}

// Eine Bild-Karte: Bild (16:9) oben, Titel und Zeile darunter
function mxfrei_karte( $href, $titel, $sub, $bild, $fb, $o = array() ) {
	$attr = isset( $o['clk'] ) ? ' data-clk="' . esc_attr( $o['clk'] ) . '"' : ( empty( $o['ext'] ) ? ' data-b="1"' : '' );
	$bl = ! $bild && ! empty( $o['lid'] ) && ! empty( $GLOBALS['mxfrei_offen'][ (int) $o['lid'] ] ) ? ' data-bl="' . (int) $o['lid'] . '"' : '';
	return '<a class="mxen-c' . ( ! empty( $o['done'] ) ? ' done' : '' ) . '" href="' . esc_url( $href ) . '"' . $attr . '><span class="mxen-ci"' . $bl . ( $fb ? ' style="background-image:url(' . esc_url( $fb ) . ')"' : '' ) . '>'
		. ( $bild ? '<img src="' . esc_url( $bild ) . '" alt="" loading="lazy" onerror="this.remove()">' : '' )
		. ( isset( $o['nr'] ) ? '<i class="nr">' . (int) $o['nr'] . '</i>' : '' ) . ( ! empty( $o['done'] ) ? '<i class="ok">&#10003;</i>' : '' ) . ( ! empty( $o['play'] ) ? '<i class="pl">&#9654;</i>' : '' ) . ( $o['marke'] ?? '' )
		. '</span><b>' . $titel . '</b>' . ( '' !== (string) $sub ? '<small>' . esc_html( $sub ) . '</small>' : '' ) . '</a>';
}
function mxfrei_regal( $id, $farbe, $titel, $rechts, $innen, $pfeile = false, $knopf = '' ) { // $knopf: fertiges HTML für einen Knopf im Kopf (z. B. „Neu beginnen“)
	return '<section class="mxen-rg"' . ( $id ? ' id="' . esc_attr( $id ) . '"' : '' ) . ' style="--f:' . $farbe[0] . ';--p:' . $farbe[1] . '"><div class="mxen-rh"><h3>' . esc_html( $titel ) . '</h3>' . ( '' !== $rechts ? '<em>' . esc_html( $rechts ) . '</em>' : '' ) . $knopf
		. ( $pfeile ? '<span class="mxen-pf"><button type="button" data-pf="-1" aria-label="Zurück blättern">&#8249;</button><button type="button" data-pf="1" aria-label="Weiter blättern">&#8250;</button></span>' : '' ) . '</div><div class="mxen-ri">' . $innen . '</div></section>';
}
function mxfrei_zeile( $href, $titel, $sub, $bild, $fb, $attr = ' data-b="1"', $symbol = '' ) {
	return '<a class="mxen-wt" href="' . esc_url( $href ) . '"' . $attr . '><span class="mxen-wi"' . ( $fb ? ' style="background-image:url(' . esc_url( $fb ) . ')"' : '' ) . '>' . ( $bild ? '<img src="' . esc_url( $bild ) . '" alt="" loading="lazy" onerror="this.remove()">' : '' ) . $symbol . '</span><span class="mxen-wx"><b>' . $titel . '</b><small>' . esc_html( $sub ) . '</small></span></a>';
}

// Die linke Spalte: kleine Kacheln nach Bereichen (Weiter ansehen, Mediathek, Geschenke von FLUX, Funktionen); rechts steht der Inhalt
function mxfrei_nt( $href, $titel, $sub, $sym, $k = '', $te = '', $o = '' ) {
	return '<a class="mxen-nt" href="' . esc_url( $href ) . '"' . ( '' !== $k ? ' data-b="1" data-k="' . esc_attr( $k ) . '" data-te="' . esc_attr( $te ) . '"' : '' ) . $o . '><i>' . $sym . '</i><span><b>' . $titel . '</b>' . ( '' !== (string) $sub ? '<small>' . esc_html( $sub ) . '</small>' : '' ) . '</span></a>';
}
function mxfrei_regale_html( $uid, $d = null, $akt = null ) {
	$d = $d ?: mxfrei_daten( $uid ); $f = mxfrei_farben(); $h = '';
	$ak = is_array( $akt ) ? (string) ( $akt['k'] ?? '' ) : ''; $at = is_array( $akt ) && 'seminar' !== $ak ? (string) ( $akt['teil'] ?? '' ) : '';
	$an = function ( $k, $te = '' ) use ( $ak, $at ) { return $ak === $k && $at === $te ? ' an' : ''; };
	$mk = function ( $t, $k, $te = '' ) use ( $an ) { return str_replace( 'class="mxen-nt"', 'class="mxen-nt' . $an( $k, $te ) . '"', $t ); };
	// 1. Weiter ansehen
	if ( count( $d['weiter'] ) >= 2 ) {
		$x = ''; foreach ( $d['weiter'] as $w ) { $x .= mxfrei_nt( $w['href'], esc_html( $w['titel'] ), $w['sub'], '&#9654;', 'weiter', '' ); }
		$h .= mxfrei_regal( 'mxen-wei', $f['weiter'], 'Weiter ansehen', '', '<div class="mxen-nl">' . $x . '</div>' );
	}
	// 2. Mediathek: Seminar, Kongress, Interviews, Zoom, Frequenzen
	$s = $d['ang']['seminar']; $x = '';
	$sy = array( 'seminar' => '&#127891;', 'kongress' => '&#127908;', 'interviews' => '&#128172;', 'zoom' => '&#127909;', 'frequenzen' => '&#127925;' );
	if ( $d['sem'] ) {
		$x .= $mk( mxfrei_nt( mxfrei_bc_url( 'seminar', $d['sem']['next'] ), esc_html( $s[2] ), (int) $d['sem']['n'] . ' von ' . (int) $d['sem']['tot'] . ' erledigt', $sy['seminar'], 'seminar' ), 'seminar' );
		if ( ! empty( $d['sem']['start'] ) ) { $x .= '<button type="button" class="mxen-rs2" data-reset="seminar" data-frage="Seminar neu beginnen? Dein Fortschritt wird zurückgesetzt, alle Lektionen sind wieder offen.">&#8634; Seminar neu beginnen</button>'; }
	} else {
		$x .= mxfrei_nt( $s[4] ? mxfrei_bc_url( 'seminar' ) : $s[5], esc_html( $s[2] ), 'Seminar', $sy['seminar'], $s[4] ? 'seminar' : '' );
	}
	foreach ( (array) $d['med'] as $sl => $t ) {
		$x .= $mk( mxfrei_nt( add_query_arg( 'teil', $sl, mxfrei_bc_url( 'mediathek' ) ), esc_html( $t['name'] ), $t['L'] ? count( $t['L'] ) . ' Videos' : 'Frequenzen', $sy[ $sl ] ?? '&#127916;', 'mediathek', $sl ), 'mediathek', $sl );
	}
	if ( ! $d['med'] && ! $d['ang']['mediathek'][4] ) { $a = $d['ang']['mediathek']; $x .= mxfrei_nt( $a[5], esc_html( $a[2] ), $a[3], '&#127916;' ); }
	$h .= mxfrei_regal( 'mxen-med', $f['mediathek'], 'Mediathek', '', '<div class="mxen-nl">' . $x . '</div>' );
	// 3. Geschenke von FLUX
	$x = '';
	foreach ( array( 'lightreset' => '&#10024;', 'changenow' => '&#127873;' ) as $k => $sym ) { $a = $d['ang'][ $k ]; $x .= $mk( mxfrei_nt( $a[4] ? mxfrei_bc_url( $k ) : $a[5], esc_html( $a[2] ), $a[3], $sym, $a[4] ? $k : '' ), $k ); }
	if ( function_exists( 'mxco_url' ) && function_exists( 'mxcb_fq_html' ) ) { $x .= $mk( mxfrei_nt( mxfrei_bc_url( 'flux' ), 'Frage an FLUX', 'Jede Woche eine Frage', '&#128302;', 'flux' ), 'flux' ); }
	if ( function_exists( 'mxtg_karte' ) && function_exists( 'mxtg_heute' ) && function_exists( 'mxht_karte_btn' ) && mxtg_karte( mxtg_heute() ) ) { $x .= mxfrei_nt( '#', 'Tageskarte', 'Impuls für heute', '&#127183;', '', '', ' data-clk="#mxht-kb"' ); }
	$h .= mxfrei_regal( 'mxen-ges', $f['flux'], 'Geschenke von FLUX', '', '<div class="mxen-nl">' . $x . '</div>' );
	// 4. Funktionen: BaseCamp und Mentor Portal, der Inhalt steht rechts
	if ( function_exists( 'mxnw_funktionen_liste' ) ) {
		$x = $mk( mxfrei_nt( add_query_arg( 'teil', 'b', mxfrei_bc_url( 'funktionen' ) ), 'BaseCamp', 'Alle Funktionen', '&#127957;', 'funktionen', 'b' ), 'funktionen', 'b' )
			. $mk( mxfrei_nt( add_query_arg( 'teil', 'm', mxfrei_bc_url( 'funktionen' ) ), 'Mentor Portal', 'Alle Funktionen', '&#127756;', 'funktionen', 'm' ), 'funktionen', 'm' );
		$h .= mxfrei_regal( 'mxen-neu', $f['neu'], 'Funktionen', '', '<div class="mxen-nl">' . $x . '</div>' );
	}
	return $h;
}

// Startbild der Bühne (solange nichts geöffnet ist): Erklärung links, rechts das Bild zum Weitermachen
function mxfrei_poster_html( $uid, $d = null ) {
	$d = $d ?: mxfrei_daten( $uid ); $w = $d['weiter'] ? $d['weiter'][0] : null;
	$h = '<div class="mxen-pt"><h2>Entdecken</h2><p>Seminar, Mediathek, Geschenke von FLUX und alle Funktionen. Wähle einen Bereich, der Inhalt öffnet direkt hier.</p>';
	if ( $w ) { $h .= '<a class="mxen-btn" data-b="1" href="' . esc_url( $w['href'] ) . '">&#9654; ' . esc_html( $w['btn'] ) . '</a><span class="mxen-pz"><b>' . esc_html( $w['titel'] ) . '</b> · ' . esc_html( $w['sub'] ) . '</span>'; }
	$h .= '</div>';
	if ( $w ) { $h .= '<a class="mxen-pi" data-b="1" href="' . esc_url( $w['href'] ) . '" aria-label="' . esc_attr( $w['btn'] ) . '"' . ( $w['fb'] ? ' style="background-image:url(' . esc_url( $w['fb'] ) . ')"' : '' ) . '>' . ( $w['bild'] ? '<img src="' . esc_url( $w['bild'] ) . '" alt="" onerror="this.remove()">' : '' ) . '<i>&#9654;</i></a>'; }
	else { $h .= '<span class="mxen-pi" style="background-image:url(' . esc_url( mxfrei_bild( 'flux' ) ) . ')"></span>'; }
	return $h;
}

function mxfrei_css() {
	static $f = false; if ( $f ) { return ''; } $f = true;
	return '<style>' . <<<'CSS'
.mxen{margin:0 0 18px;color:#14112b}.mxen *{box-sizing:border-box}
.mxen-bu{scroll-margin-top:84px;margin:0 0 16px;border:2px solid var(--f,#8f7fe0);border-radius:20px;background:var(--p,#f3f0ff);overflow:hidden}
.mxen [hidden]{display:none!important}
.mxen-po{display:grid;gap:14px;padding:16px}
.mxen-po h2{margin:0 0 4px!important;font-size:26px!important;line-height:1.15!important;color:#2a1670!important;text-align:left}
.mxen-po p{margin:0 0 14px!important;font-size:14.5px;line-height:1.4;color:#3d3766;text-align:left}
.mxen-pz{display:block;margin:10px 0 0;font-size:13.5px;line-height:1.35;color:#3d3766}
.mxen a.mxen-btn{display:inline-flex;align-items:center;gap:8px;min-height:46px;padding:10px 22px;border-radius:999px;background:#5b47c9!important;color:#fff!important;font-weight:800;font-size:15.5px;text-decoration:none!important;-webkit-tap-highlight-color:transparent}
.mxen-pi{position:relative;display:block;aspect-ratio:16/9;border-radius:16px;overflow:hidden;background:#d9d2ff center/cover no-repeat}
.mxen-pi>img,.mxen-ci>img,.mxen-wi>img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;display:block}
.mxen-pi i{position:absolute;left:50%;top:50%;transform:translate(-50%,-50%);width:64px;height:64px;border-radius:50%;background:rgba(255,255,255,.93);color:#5b47c9;font-style:normal;font-size:26px;line-height:1;display:flex;align-items:center;justify-content:center;padding-left:5px}
@media(min-width:1300px){.mxen-po{grid-template-columns:minmax(0,1fr) minmax(0,1.1fr);align-items:center;gap:26px;padding:22px 22px 22px 28px}.mxen-po h2{font-size:32px!important}.mxen-po p{font-size:16px}}
.mxen-kopf{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:9px 10px 9px 16px;background:var(--f,#6f5fd0);color:#fff}
.mxen-kopf b{display:block;font-size:16.5px;line-height:1.25;color:#fff}.mxen-kopf span{display:block;font-size:12.5px;line-height:1.3;color:#fff}
.mxen button.mxen-x{all:unset;box-sizing:border-box;flex:none;cursor:pointer;min-height:38px;padding:8px 14px;border-radius:999px;background:#fff;color:#14112b;font-weight:800;font-size:13.5px;line-height:1.2;white-space:nowrap;-webkit-tap-highlight-color:transparent}
.mxen-b{padding:14px;background:#fff;min-height:120px}.mxen-b>.mxk{max-width:none}
.mxen-lade{margin:0;padding:44px 16px;text-align:center;color:#3d3766}
.mxen-meld{margin:0 0 12px;padding:10px 14px;border-radius:12px;background:#e9f6ee;border:1px solid #9fd0b1;font-weight:700}
.mxen-pl{display:grid;gap:16px}.mxen-main{min-width:0}.mxen-main .mxk-video{margin:0 0 12px;box-shadow:none;border-radius:14px}.mxen-main .mxk-body{margin:0 0 12px}
.mxen-nav{display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:8px}.mxen .mxen-nav>[data-done]{order:-1;flex:1 0 100%}
.mxen .mxen-nb{all:unset;box-sizing:border-box;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;min-height:44px;padding:9px 16px;border-radius:999px;border:1.5px solid var(--f);background:#fff;color:#14112b!important;font-weight:700;font-size:14px;line-height:1.2;text-align:center;white-space:nowrap;text-decoration:none!important;-webkit-tap-highlight-color:transparent}
.mxen .mxen-nb.mxen-pr{background:var(--f);color:#fff!important}.mxen .mxen-nb[disabled]{opacity:.55;cursor:default}
.mxen-ls{min-width:0;border:1.5px solid var(--f);border-radius:14px;background:var(--p);overflow:hidden}
.mxen-lk{display:flex;justify-content:space-between;align-items:baseline;gap:8px;padding:10px 12px 6px}.mxen-lk b{font-size:14.5px}.mxen-lk span{font-size:12.5px;color:#3d3766}
.mxen-bar{height:6px;margin:0 12px 8px;border-radius:99px;background:rgba(0,0,0,.1);overflow:hidden}.mxen-bar span{display:block;height:100%;background:var(--f);border-radius:99px}
.mxen-ll{max-height:340px;overflow:auto;padding:0 8px 8px}.mxen-la{margin:8px 4px 4px;font-size:12.5px;font-weight:800;color:#3d3766}
.mxen a.mxen-li{display:flex;align-items:center;gap:9px;min-height:42px;margin:0 0 4px;padding:6px 10px;border-radius:10px;background:#fff;color:#14112b!important;font-size:13.5px;line-height:1.3;text-decoration:none!important}
.mxen a.mxen-li i{flex:none;width:24px;height:24px;border-radius:50%;background:var(--p);border:1px solid var(--f);font-style:normal;font-size:12.5px;font-weight:800;display:flex;align-items:center;justify-content:center}
.mxen a.mxen-li.done i{background:var(--f);color:#fff}.mxen a.mxen-li.cur{background:var(--f);color:#fff!important;font-weight:800}.mxen a.mxen-li.cur i{background:#fff;color:#14112b;border-color:#fff}
@media(min-width:900px){.mxen-b{padding:18px}.mxen-pl{grid-template-columns:minmax(0,1.9fr) minmax(0,1fr);align-items:start}.mxen-ll{max-height:460px}}
.mxen-rg{margin:0 0 14px;border:2px solid var(--f);border-radius:18px;background:var(--p);overflow:hidden}
.mxen-rh{display:flex;align-items:center;gap:10px;min-height:42px;padding:6px 10px 6px 16px;background:var(--f);color:#fff}
.mxen-rh h3{flex:1;min-width:0;margin:0!important;font-size:17px!important;line-height:1.25!important;font-weight:800;color:#fff!important}.mxen-rh em{flex:none;font-style:normal;font-size:12.5px;color:#fff}
.mxen-rh .mxen-rs{all:unset;flex:none;box-sizing:border-box;min-height:32px;padding:4px 12px;border:1.5px solid rgba(255,255,255,.75);border-radius:999px;color:#fff;font-size:12.5px;font-weight:700;line-height:1.2;white-space:nowrap;cursor:pointer;-webkit-tap-highlight-color:transparent}.mxen-rh .mxen-rs:disabled{opacity:.6}
.mxen-rg{position:relative}.mxen-rg.pf{padding-bottom:66px}.mxen-pf{display:none}.mxen-rg.pf .mxen-pf{display:flex;position:absolute;left:0;right:0;bottom:10px;justify-content:center;gap:20px}
.mxen-pf button{all:unset;cursor:pointer;width:64px;height:48px;border-radius:999px;background:var(--f);color:#fff;font-weight:800;font-size:34px;line-height:42px;text-align:center;-webkit-tap-highlight-color:transparent}.mxen-pf button:active{filter:brightness(.9)}
.mxen-ri{padding:12px}
.mxen-rw{display:flex;gap:10px;overflow-x:auto;scroll-snap-type:x proximity;-webkit-overflow-scrolling:touch;scrollbar-width:thin;padding-bottom:4px}
.mxen a.mxen-c{flex:0 0 46%;max-width:210px;scroll-snap-align:start;display:flex;flex-direction:column;border-radius:14px;overflow:hidden;background:#fff;border:1px solid var(--f);color:#14112b!important;text-decoration:none!important;-webkit-tap-highlight-color:transparent}
.mxen-g4{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}.mxen-g4 a.mxen-c{max-width:none}.mxen .mxen-g4 a.mxen-c b{min-height:0}
.mxen-ci{position:relative;display:block;aspect-ratio:16/9;background:var(--p) center/cover no-repeat}
.mxen-ci i{position:absolute;font-style:normal;line-height:1;display:flex;align-items:center;justify-content:center}
.mxen-ci i.nr{left:6px;top:6px;min-width:24px;height:24px;padding:0 6px;border-radius:99px;background:rgba(255,255,255,.94);color:#14112b;font-size:12.5px;font-weight:800}
.mxen-ci i.ok{right:6px;top:6px;width:24px;height:24px;border-radius:50%;background:#2e9d62;color:#fff;font-size:13px;font-weight:800}
.mxen-ci i.pl{left:50%;top:50%;transform:translate(-50%,-50%);width:36px;height:36px;border-radius:50%;background:rgba(255,255,255,.9);color:var(--f);font-size:14px;padding-left:3px}
.mxen a.mxen-c b{display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;margin:8px 10px 0;min-height:2.5em;font-size:13.5px;line-height:1.25;color:#14112b}
.mxen a.mxen-c small{display:block;margin:2px 10px 0;font-size:12.5px;line-height:1.3;color:#4a4664}.mxen a.mxen-c:after{content:"";display:block;height:10px}
.mxen a.mxen-c:active,.mxen a.mxen-wt:active{filter:brightness(.96)}
.mxen-chs{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px;margin:0 0 12px}
.mxen button.mxen-ch{all:unset;box-sizing:border-box;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:5px;min-height:46px;padding:6px 10px;border-radius:14px;border:1.5px solid var(--f);background:#fff;color:#14112b;font-weight:700;font-size:13.5px;line-height:1.2;text-align:center;-webkit-tap-highlight-color:transparent}
.mxen button.mxen-ch.an{background:var(--f);color:#fff}.mxen-ch i{font-style:normal;font-weight:400;opacity:.85}
.mxen-wg{display:grid;grid-template-columns:1fr;gap:8px}
.mxen a.mxen-wt{display:flex;align-items:center;gap:12px;min-height:64px;padding:8px 12px 8px 8px;border-radius:14px;background:#fff;border:1px solid var(--f);color:#14112b!important;text-decoration:none!important;-webkit-tap-highlight-color:transparent}
.mxen-wi{position:relative;flex:none;width:86px;aspect-ratio:16/9;border-radius:9px;overflow:hidden;background:var(--p) center/cover no-repeat;display:flex;align-items:center;justify-content:center}.mxen-wi i{font-style:normal;font-size:24px;line-height:1;display:flex;align-items:center;justify-content:center}.mxen-wi i img{position:static!important;width:1em!important;height:1em!important;margin:0!important}
.mxen-wx{min-width:0}.mxen-wx b{display:block;font-size:14px;line-height:1.25;color:#14112b;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.mxen-wx small{display:block;font-size:12.5px;line-height:1.3;color:#4a4664}
.mxen-neu{display:inline-block;margin-left:4px;padding:1px 7px;border-radius:99px;background:#d03a38;color:#fff;font-style:normal;font-size:12px;font-weight:800}
@media(min-width:700px){.mxen-g4{grid-template-columns:repeat(auto-fit,minmax(150px,1fr))}.mxen-wg{grid-template-columns:repeat(auto-fit,minmax(240px,1fr))}.mxen a.mxen-c{flex-basis:200px;max-width:200px}.mxen-g4 a.mxen-c{max-width:none}.mxen-chs{display:flex;flex-wrap:wrap}.mxen button.mxen-ch{min-height:40px;padding:8px 16px;border-radius:999px;white-space:nowrap}.mxen-rg.pf{padding-bottom:0}.mxen-rg.pf .mxen-pf{position:static;gap:6px}.mxen-pf button{width:30px;height:30px;background:#fff;color:#14112b;font-size:20px;line-height:28px}.mxen .mxen-nav>[data-done]{order:0;flex:0 0 auto}.mxen a.mxen-c b{font-size:14px}}
#mxnw-p:not([hidden]){position:fixed;z-index:2147482000;left:50%;top:50%;transform:translate(-50%,-50%);box-sizing:border-box;width:min(860px,calc(100vw - 24px));max-height:90vh;overflow:auto;background:#f6f4ff;color:#14112b;border-radius:22px;padding:16px;box-shadow:0 0 0 100vmax rgba(10,7,30,.72)}
.mxen-wl{margin:0 0 16px}.mxen-wl>b{display:block;margin:0 0 6px 4px;font-size:13.5px;font-weight:800;color:#3d3766}.mxen-wl .mxen-wg{display:flex;gap:8px;overflow-x:auto;-webkit-overflow-scrolling:touch;padding-bottom:4px}.mxen-wl .mxen-wg>a{flex:0 0 min(78%,260px)}
.mxen-rg{margin:0 0 22px}
.mxen-sk{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px 10px;margin:0 0 10px;font-size:13px;line-height:1.3;color:#3d3766}.mxen-sk b{font-weight:800}
.mxen-sk .mxen-rs{all:unset;box-sizing:border-box;cursor:pointer;flex:none;min-height:32px;padding:4px 12px;border:1.5px solid var(--f);border-radius:999px;color:#14112b;font-size:12.5px;font-weight:700;-webkit-tap-highlight-color:transparent}
.mxen{display:grid;grid-template-columns:minmax(0,1fr);gap:14px;align-items:start}.mxen>#mxen-r{order:0;min-width:0}.mxen>.mxen-bu{order:1;margin:0;min-width:0}
.mxen-nl{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:7px}.mxen-rg{margin:0 0 10px}.mxen-ri{padding:9px}
.mxen a.mxen-nt{display:flex;align-items:center;gap:9px;min-height:48px;padding:6px 9px;border-radius:12px;background:#fffdf8;border:1px solid #af8e3f;color:#1a1530!important;text-decoration:none!important;-webkit-tap-highlight-color:transparent}
.mxen-nt i{flex:none;width:30px;height:30px;border-radius:9px;display:flex;align-items:center;justify-content:center;font-style:normal;font-size:17px;line-height:1;background:#f3ecdc}
.mxen-nt span{min-width:0}.mxen-nt b{display:block;font-size:13.5px;line-height:1.2;color:#1a1530;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.mxen-nt small{display:none;font-size:12px;line-height:1.25;color:#4a4630;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.mxen a.mxen-nt.an{background:linear-gradient(180deg,#ebd38f,#d1ab56);border-color:#6b5217}
.mxen button.mxen-rs2{all:unset;box-sizing:border-box;cursor:pointer;grid-column:1/-1;min-height:32px;padding:4px 12px;border:1px dashed #af8e3f;border-radius:10px;color:#1a1530;font-size:12.5px;font-weight:700;text-align:center;-webkit-tap-highlight-color:transparent}.mxen button.mxen-rs2:disabled{opacity:.6}
@media(min-width:900px){.mxen{grid-template-columns:290px minmax(0,1fr)}.mxen>#mxen-r{position:sticky;top:76px;max-height:calc(100vh - 92px);overflow:auto;scrollbar-width:thin}.mxen-nl{grid-template-columns:1fr}.mxen-nt small{display:block}}
.mxen [hidden]{display:none!important}
CSS
	. '</style>';
}

function mxfrei_js() {
	return '<script>' . <<<'JS'
(function(){
  if(window.mxenInit)return;window.mxenInit=1;
  var W=document.getElementById("mxen");if(!W||!window.fetch||!window.history||!history.pushState)return;
  var BU=document.getElementById("mxen-bu"),PO=document.getElementById("mxen-po"),OF=document.getElementById("mxen-of"),B=document.getElementById("mxen-b"),T=document.getElementById("mxen-t"),S=document.getElementById("mxen-s"),R=document.getElementById("mxen-r");
  var akt=null;function markieren(b){akt=b||null;var k=b?b.k:"",te=b&&b.k!=="seminar"?(b.teil||""):"";R.querySelectorAll("[data-k]").forEach(function(a){a.classList.toggle("an",!!b&&a.getAttribute("data-k")===k&&(a.getAttribute("data-te")||"")===te)})}
  var BASIS=new URL(W.getAttribute("data-u"),location.href),offen=!OF.hidden,gepusht=false,y0=0,teil="",lauf=0,jetzt=offen?location.href:"";
  function istEnt(u){return u.origin===BASIS.origin&&u.pathname===BASIS.pathname&&u.searchParams.get("ansicht")==="entdecken"}
  function mitMxb(href,voll){var u=new URL(href,location.href);u.hash="";u.searchParams.set("mxb","1");if(voll)u.searchParams.set("mxr","1");return u.toString()}
  function sauber(href){var u=new URL(href,location.href);u.searchParams.delete("mxb");u.searchParams.delete("mxr");return u.toString()}
  function fuell(html,auto){
    var d=document.createElement("div");d.innerHTML=html;
    if(auto){var f=d.querySelector(".mxen-main iframe");if(f&&/youtube|youtu\.be|vimeo/.test(f.src||"")){try{var u=new URL(f.src);u.searchParams.set("autoplay","1");f.setAttribute("allow",(f.getAttribute("allow")||"")+"; autoplay; fullscreen");f.src=u.toString()}catch(e){}}}
    B.innerHTML="";while(d.firstChild)B.appendChild(d.firstChild);
    B.querySelectorAll("script").forEach(function(s){var n=document.createElement("script");if(s.src)n.src=s.src;else n.textContent=s.textContent;s.parentNode.replaceChild(n,s)});
  }
  function zeig(b,auto,meld){
    BU.style.setProperty("--f",b.f);BU.style.setProperty("--p",b.p);T.textContent=b.t;S.textContent=b.s;
    markieren(b);fuell((meld?'<p class="mxen-meld">'+meld+"</p>":"")+b.h,auto);PO.hidden=true;OF.hidden=false;offen=true;if(b.teil)setTeil(b.teil);
  }
  function regale(j){
    if(j&&typeof j.r==="string"){R.innerHTML=j.r;markieren(akt);if(teil)setTeil(teil);pfeile();bilder(0)}
    if(j&&typeof j.p==="string")PO.innerHTML=j.p;
  }
  function zuUI(){
    lauf++;markieren(null);B.innerHTML="";OF.hidden=true;PO.hidden=false;offen=false;jetzt="";BU.style.removeProperty("--f");BU.style.removeProperty("--p");
    try{window.scrollTo(0,y0)}catch(e){}
    fetch(mitMxb(BASIS.toString(),true),{credentials:"same-origin"}).then(function(r){return r.json()}).then(regale).catch(function(){});
  }
  function lade(href,push,auto){
    var nr=++lauf,ziel=sauber(href);
    if(!offen){y0=window.pageYOffset||0}
    if(push){if(offen)history.replaceState({mxen:1},"",ziel);else{history.pushState({mxen:1},"",ziel);gepusht=true}}
    jetzt=ziel;PO.hidden=true;OF.hidden=false;offen=true;B.innerHTML='<p class="mxen-lade">Lädt …</p>';
    try{BU.scrollIntoView({behavior:"smooth",block:"start"})}catch(e){}
    fetch(mitMxb(href),{credentials:"same-origin"}).then(function(r){if(!r.ok)throw 0;return r.json()}).then(function(j){
      if(nr!==lauf)return;if(!j||!j.b){throw 0}zeig(j.b,auto);
    }).catch(function(){if(nr!==lauf)return;location.href=ziel});
  }
  function zu(){if(gepusht){gepusht=false;history.back()}else{history.replaceState(null,"",BASIS.toString());zuUI()}}
  function setTeil(t){
    var m=document.getElementById("mxen-med");if(!m||!m.querySelector('.mxen-rw[data-t="'+t+'"]'))return;teil=t;
    m.querySelectorAll(".mxen-ch").forEach(function(c){c.classList.toggle("an",c.getAttribute("data-t")===t)});
    m.querySelectorAll(".mxen-rw,.mxen-sk").forEach(function(r){r.hidden=r.getAttribute("data-t")!==t});pfeile();
  }
  function pfeile(){W.querySelectorAll(".mxen-rg").forEach(function(g){var r=g.querySelector(".mxen-rw:not([hidden])");g.classList.toggle("pf",!!r&&r.scrollWidth>r.clientWidth+4)})}
  window.addEventListener("popstate",function(){
    var u=new URL(location.href);if(!istEnt(u))return;
    if(u.searchParams.get("a")){gepusht=true;lade(location.href,false,false)}else{gepusht=false;if(offen)zuUI()}
  });
  window.addEventListener("resize",pfeile);
  document.addEventListener("click",function(e){
    var t=e.target;if(!t.closest)return;
    if(t.closest(".mxen-x")&&W.contains(t)){e.preventDefault();zu();return}
    var ch=t.closest(".mxen-ch");if(ch&&W.contains(ch)){e.preventDefault();setTeil(ch.getAttribute("data-t"));return}
    var pf=t.closest("[data-pf]");if(pf&&W.contains(pf)){e.preventDefault();var r=pf.closest(".mxen-rg").querySelector(".mxen-rw:not([hidden])");if(r)r.scrollBy({left:(+pf.getAttribute("data-pf"))*Math.max(220,r.clientWidth-120),behavior:"smooth"});return}
    var dn=t.closest("[data-done]");if(dn&&W.contains(dn)){e.preventDefault();erledigt(dn);return}
    var rs=t.closest("[data-reset]");if(rs&&W.contains(rs)){e.preventDefault();neuBeginnen(rs);return}
    var a=t.closest("a");if(!a||!W.contains(a))return;
    var ck=a.getAttribute("data-clk");if(ck){e.preventDefault();var k=document.querySelector(ck);if(k)k.click();return}
    if(e.metaKey||e.ctrlKey||e.shiftKey||e.button)return;
    var h=a.getAttribute("href");if(!h||h.charAt(0)==="#")return;
    var u;try{u=new URL(a.href)}catch(er){return}
    if(istEnt(u)&&u.searchParams.get("a")){e.preventDefault();lade(u.toString(),true,true)}
  });
  var holt=false;
  function bilder(runde){
    var el=W.querySelectorAll(".mxen-ci[data-bl]"),ids=[];if(!el.length||runde>5||holt)return;holt=true;
    el.forEach(function(e){var i=e.getAttribute("data-bl");if(ids.length<6&&ids.indexOf(i)<0)ids.push(i)});
    var f=new FormData();f.append("action","mxfrei_bilder");f.append("n",W.getAttribute("data-n"));f.append("ids",ids.join(","));
    fetch(W.getAttribute("data-ajax"),{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){
      holt=false;if(!j||!j.success)return;
      ids.forEach(function(id){W.querySelectorAll('.mxen-ci[data-bl="'+id+'"]').forEach(function(e){e.removeAttribute("data-bl");var u=j.data&&j.data[id];if(u){var i=document.createElement("img");i.alt="";i.onerror=function(){i.remove()};i.src=u;e.insertBefore(i,e.firstChild)}})});
      bilder(runde+1);
    }).catch(function(){holt=false});
  }
  // Kurs neu beginnen: Fortschritt und „Weiter ansehen“ zurücksetzen, die Seite zeigt sich wieder wie beim ersten Besuch
  function neuBeginnen(btn){
    if(btn.disabled||!window.confirm(btn.getAttribute("data-frage")||"Neu beginnen?"))return;btn.disabled=true;var f=new FormData();
    f.append("action","mxfrei_reset");f.append("n",W.getAttribute("data-n"));f.append("a",btn.getAttribute("data-reset"));
    fetch(W.getAttribute("data-ajax"),{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){
      if(!j||!j.success||!j.data)throw 0;regale(j.data);if(offen)zu();
    }).catch(function(){btn.disabled=false});
  }
  function erledigt(btn){
    if(btn.disabled)return;btn.disabled=true;var nr=++lauf,f=new FormData();
    f.append("action","mxfrei_done");f.append("n",W.getAttribute("data-n"));f.append("l",btn.getAttribute("data-done"));if(btn.getAttribute("data-undo"))f.append("undo","1");
    fetch(W.getAttribute("data-ajax"),{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){
      if(!j||!j.success||!j.data||!j.data.b)throw 0;if(nr!==lauf)return;var d=j.data;
      history.replaceState({mxen:1},"",d.b.u);jetzt=d.b.u;zeig(d.b,!btn.getAttribute("data-undo")&&!d.m,d.m||"");regale(d);
      try{BU.scrollIntoView({behavior:"smooth",block:"start"})}catch(e){}
    }).catch(function(){btn.disabled=false});
  }
  // Formulare auf der Bühne (Frage an FLUX, Frequenz vorschlagen): senden, ohne die Seite zu verlassen
  document.addEventListener("submit",function(e){
    var fo=e.target;if(!fo||!B.contains(fo)||(fo.method||"").toLowerCase()!=="post"||!jetzt)return;
    e.preventDefault();var nr=++lauf,hier=jetzt,kn=fo.querySelector("button[type=submit],button:not([type]),input[type=submit]");if(kn){kn.disabled=true;if(kn.tagName==="BUTTON")kn.textContent="Wird gesendet …"}
    var fd=new FormData(fo);if(e.submitter&&e.submitter.name)fd.append(e.submitter.name,e.submitter.value);
    fetch(fo.getAttribute("action"),{method:"POST",body:fd,credentials:"same-origin"}).then(function(r){
      if(!r.ok)throw {f:1};
      var z=new URL(hier);try{new URL(r.url).searchParams.forEach(function(v,k){if(["ansicht","a","l","teil","page_id","mxb","mxr"].indexOf(k)<0)z.searchParams.set(k,v)})}catch(er){}
      return fetch(mitMxb(z.toString()),{credentials:"same-origin"});
    }).then(function(r){return r.json()}).then(function(j){if(nr!==lauf)return;if(!j||!j.b)throw 0;zeig(j.b,false);try{BU.scrollIntoView({behavior:"smooth",block:"start"})}catch(e){}}).catch(function(er){if(er&&er.f){try{fo.submit()}catch(e2){location.href=hier}return}if(nr===lauf)location.href=hier});
  },true);
  var m0=document.querySelector("#mxen-med .mxen-ch.an");if(m0)teil=m0.getAttribute("data-t");
  if(W.getAttribute("data-teil"))setTeil(W.getAttribute("data-teil"));
  pfeile();bilder(0);
  if(location.hash==="#mxen-med"){var md=document.getElementById("mxen-med");if(md)try{md.scrollIntoView({block:"start"})}catch(e){}}
})();
JS
	. '</script>';
}

function mxfrei_html( $uid = 0, $b = null ) {
	$uid = $uid ? (int) $uid : get_current_user_id();
	if ( ! $uid ) {
		$login = function_exists( 'mxco_url' ) ? mxco_url() : home_url( '/community/' );
		return '<div class="mxfrei"><h3>Entdecken</h3><p class="mxfrei-sub">Seminar, Light Reset, ChangeNow und Mediathek: kostenlos nach der Anmeldung.</p><p><a class="mxk-btn" href="' . esc_url( $login ) . '">Kostenlos in der Community anmelden</a></p></div>';
	}
	mxfrei_vergeben( $uid );
	$d = mxfrei_daten( $uid );
	$h = mxfrei_css() . '<div class="mxen" id="mxen" data-u="' . esc_url( mxfrei_bc_url() ) . '" data-n="' . esc_attr( function_exists( 'wp_create_nonce' ) ? wp_create_nonce( 'mxfrei' ) : '' ) . '" data-ajax="' . esc_url( function_exists( 'admin_url' ) ? admin_url( 'admin-ajax.php' ) : '' ) . '"' . ( $b && ! empty( $b['teil'] ) ? ' data-teil="' . esc_attr( $b['teil'] ) . '"' : '' ) . '>';
	$h .= '<section class="mxen-bu" id="mxen-bu"' . ( $b ? ' style="--f:' . esc_attr( $b['f'] ) . ';--p:' . esc_attr( $b['p'] ) . '"' : '' ) . '><div class="mxen-po" id="mxen-po"' . ( $b ? ' hidden' : '' ) . '>' . mxfrei_poster_html( $uid, $d ) . '</div>'
		. '<div class="mxen-of" id="mxen-of"' . ( $b ? '' : ' hidden' ) . '><div class="mxen-kopf"><div><b id="mxen-t">' . esc_html( $b ? $b['t'] : '' ) . '</b><span id="mxen-s">' . esc_html( $b ? $b['s'] : '' ) . '</span></div><button type="button" class="mxen-x">&#10005; Schließen</button></div>'
		. '<div class="mxen-b mxk" id="mxen-b">' . ( $b ? $b['h'] : '' ) . '</div></div></section>';
	$h .= '<div id="mxen-r">' . mxfrei_regale_html( $uid, $d, $b ) . '</div></div>';
	// Tageskarte und Funktionen & Neues öffnen ihre Fenster auch hier
	if ( function_exists( 'mxht_karte_btn' ) ) { $h .= '<div hidden>' . mxht_karte_btn( $uid ) . '</div>'; }
	if ( function_exists( 'mxnw_kachel' ) ) { $nk = mxnw_kachel(); $h .= '<div hidden>' . $nk[0] . '</div>' . $nk[1]; }
	return $h . mxfrei_js();
}
add_shortcode( 'mx_entdecken', function () { return mxfrei_html(); } );

// Die Entdecken-Seite; steht ein Angebot in der Adresse (auch aus alten Links), ist es auf der Bühne schon geöffnet
function mxfrei_view( $uid ) {
	$q = mxfrei_q();
	return mxfrei_html( $uid, '' !== $q['a'] ? mxfrei_buehne( $uid, $q ) : null );
}

// Nur der Inhalt der Bühne (mxb=1, als Daten) für das Öffnen ohne Neuladen; mit mxr=1 kommen Startbild und Regale frisch mit
add_action( 'template_redirect', function () {
	if ( ( ! isset( $_GET['mxb'] ) && ! isset( $_GET['mxfrag'] ) ) || ! is_user_logged_in() || ! function_exists( 'mxco_url' ) ) { return; }
	if ( 'entdecken' !== ( isset( $_GET['ansicht'] ) ? sanitize_key( wp_unslash( $_GET['ansicht'] ) ) : '' ) ) { return; }
	$uid = get_current_user_id(); $GLOBALS['mxfrag'] = 1; $q = mxfrei_q();
	$b = '' !== $q['a'] ? mxfrei_buehne( $uid, $q ) : null;
	nocache_headers();
	if ( isset( $_GET['mxfrag'] ) && ! isset( $_GET['mxb'] ) ) { // alte Form: nur der Inhalt als HTML
		if ( ! $b ) { return; }
		header( 'Content-Type: text/html; charset=utf-8' ); echo '<div class="mxk mxco mxfrag">' . $b['h'] . '</div>'; exit;
	}
	$o = array( 'b' => $b );
	if ( ! empty( $_GET['mxr'] ) ) { $d = mxfrei_daten( $uid ); $o['p'] = mxfrei_poster_html( $uid, $d ); $o['r'] = mxfrei_regale_html( $uid, $d ); }
	wp_send_json( $o );
}, 4 );

// „Erledigt“ ohne Neuladen: merkt den Stand und liefert gleich die nächste Lektion für die Bühne
add_action( 'wp_ajax_mxfrei_done', function () {
	check_ajax_referer( 'mxfrei', 'n' );
	$uid = get_current_user_id(); $lid = (int) ( $_POST['l'] ?? 0 ); $undo = ! empty( $_POST['undo'] );
	$key = $lid && 'mx_lektion' === get_post_type( $lid ) ? mxfrei_key_fuer( $lid ) : '';
	$kurs = $key ? (int) get_post_meta( $lid, '_mxk_kurs', true ) : 0;
	if ( ! $uid || ! $kurs || ! function_exists( 'mxk_set_done' ) ) { wp_send_json_error(); }
	mxfrei_vergeben( $uid );
	if ( ! mxk_has_access( $kurs, $uid ) ) { wp_send_json_error(); }
	mxk_set_done( $uid, $lid, ! $undo );
	$ziel = $lid; $meld = '';
	if ( ! $undo ) {
		$liste = mxfrei_liste( $key, $kurs, 'mediathek' === $key ? mxfrei_teil_von( $lid ) : '' ); $ids = array_column( $liste, 'id' ); $pos = array_search( $lid, $ids, true );
		if ( false !== $pos && isset( $ids[ $pos + 1 ] ) ) { $ziel = $ids[ $pos + 1 ]; }
		elseif ( 'mediathek' !== $key && ! array_diff( $ids, mxk_done_ids( $uid, $kurs ) ) ) { $meld = 'Glückwunsch, du hast alle Lektionen abgeschlossen.'; }
	}
	$b = mxfrei_buehne( $uid, array( 'a' => $key, 'l' => $ziel, 'teil' => '' ) );
	if ( ! $b ) { wp_send_json_error(); }
	$d = mxfrei_daten( $uid );
	wp_send_json_success( array( 'b' => $b, 'm' => $meld, 'p' => mxfrei_poster_html( $uid, $d ), 'r' => mxfrei_regale_html( $uid, $d ) ) );
} );

// Kurs neu beginnen (seit 1.493.0): alle erledigten Lektionen des Seminars wieder offen, „Weiter ansehen“ vergisst den Kurs. Gilt nur für die eigene Person.
function mxfrei_zuruecksetzen( $uid, $key ) {
	if ( 'seminar' !== $key || ! function_exists( 'mxk_done_ids' ) || ! function_exists( 'mxk_set_done' ) ) { return false; }
	$kurs = 0; foreach ( mxfrei_angebote() as $a ) { if ( 'seminar' === $a[0] ) { $kurs = (int) $a[4]; } }
	if ( ! $uid || ! $kurs ) { return false; }
	foreach ( (array) mxk_done_ids( $uid, $kurs ) as $lid ) { mxk_set_done( $uid, (int) $lid, false ); }
	$z = get_user_meta( $uid, 'mxfrei_zuletzt', true ); if ( is_array( $z ) && isset( $z['seminar'] ) ) { unset( $z['seminar'] ); update_user_meta( $uid, 'mxfrei_zuletzt', $z ); }
	return true;
}
add_action( 'wp_ajax_mxfrei_reset', function () {
	check_ajax_referer( 'mxfrei', 'n' );
	$uid = get_current_user_id();
	if ( ! mxfrei_zuruecksetzen( $uid, sanitize_key( wp_unslash( $_POST['a'] ?? '' ) ) ) ) { wp_send_json_error(); }
	$d = mxfrei_daten( $uid );
	wp_send_json_success( array( 'p' => mxfrei_poster_html( $uid, $d ), 'r' => mxfrei_regale_html( $uid, $d ) ) );
} );

// Vorschaubilder, die noch fehlen (Vimeo), holt die Seite nach dem Laden im Hintergrund: höchstens sechs je Aufruf, danach sind sie gemerkt
add_action( 'wp_ajax_mxfrei_bilder', function () {
	check_ajax_referer( 'mxfrei', 'n' );
	$o = array();
	foreach ( array_slice( array_unique( array_filter( array_map( 'intval', explode( ',', (string) ( $_POST['ids'] ?? '' ) ) ) ) ), 0, 6 ) as $lid ) {
		if ( 'mx_lektion' === get_post_type( $lid ) && '' !== mxfrei_key_fuer( $lid ) ) { $o[ $lid ] = mxfrei_thumb( $lid, true ); }
	}
	wp_send_json_success( $o );
} );

// Alle Bereiche von Entdecken als Liste (für die Atlas-Karte und die Startseite): jeder Eintrag führt direkt auf die Entdecken-Seite, das Angebot ist dort schon geöffnet
function mxfrei_alle( $uid, $ohne_med = false ) {
	$t = array();
	if ( function_exists( 'mxco_url' ) ) { $t['flux'] = array( '🔮', 'FLUX', 'Deine Frage der Woche an FLUX', '#a78bfa', mxfrei_bc_url( 'flux' ), '' ); }
	if ( function_exists( 'mxtg_karte' ) && function_exists( 'mxtg_heute' ) && mxtg_karte( mxtg_heute() ) ) { $t['karte'] = array( '🔮', 'Tageskarte', 'Dein Impuls für heute', '#f0c862', '#', ' data-clk="#mxht-kb"' ); }
	if ( function_exists( 'mxnw_kachel' ) ) { $t['neu'] = array( '🧭', 'Funktionen', 'Was es gibt', '#5ff0a4', '#', ' data-clk="#mxnw-f"' ); }
	foreach ( mxfrei_angebote() as $a ) { if ( $ohne_med && 'mediathek' === $a[0] ) { continue; } $t[ $a[0] ] = array( $a[1], esc_html( $a[2] ), $a[3], '#e7d29a', mxfrei_url( $a, $uid ), '' ); }
	// feste Reihenfolge (zeilenweise von links oben nach rechts unten)
	$o = array();
	foreach ( array( 'seminar', 'changenow', 'lightreset', 'flux', 'karte', 'mediathek', 'neu' ) as $k ) { if ( isset( $t[ $k ] ) ) { $o[] = $t[ $k ]; unset( $t[ $k ] ); } }
	return array_merge( $o, array_values( $t ) );
}

// Kachel „Entdecken“ in der Community (Computer, Handy-Browser, App) und der Inhalt dahinter
add_filter( 'mxco_tabs', function ( $t ) {
	if ( ! is_user_logged_in() || ! function_exists( 'mxco_url' ) ) { return $t; }
	return $t + array( 'entdecken' => array( 'Entdecken', mxco_url( array( 'ansicht' => 'entdecken' ) ) ) ); // die Reihenfolge ordnet 47-app.php (Mein Fortschritt und Einstellungen bleiben am Ende)
}, 30 );
add_filter( 'mxco_ansicht', function ( $x, $ans, $uid ) { return 'entdecken' === $ans && $uid ? mxfrei_view( $uid ) : $x; }, 10, 3 );
