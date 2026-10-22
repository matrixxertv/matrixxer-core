<?php
/* Matrixxer Core – Modul: Privates Tagebuch (Baukasten, zunächst nur Admin)
   Ein Eintrag pro Tag: Stimmung, Energie, Text plus frei einschaltbare Bausteine (Zyklus, Ernährung, Trigger, Beziehung, Körper, Tägliche Praxis ...).
   Daten liegen als User-Meta (mxtb_e = Einträge nach Datum, mxtb_s = Einstellungen), nur der eigene Nutzer sieht sie. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function mxtb_ok() { return is_user_logged_in() && current_user_can( 'manage_options' ); }
function mxtb_url( $a = array() ) { return mxco_url( array_merge( array( 'ansicht' => 'privat' ), $a ) ); }

// ---------------------------------------------------------------------------
// Bausteine
// ---------------------------------------------------------------------------
function mxtb_bausteine() {
	return array(
		'zyklus' => array( '🌙', 'Zyklus', 'Periodenbeginn eintragen, das Tagebuch rechnet Zyklustag und Phase aus (eine Schätzung).', array() ),
		'ernaehrung' => array( '🥗', 'Ernährung', 'Was habe ich gegessen und wie hat mein Körper reagiert?', array(
			'ern_was' => array( 'text', 'Was habe ich gegessen?' ),
			'ern_tags' => array( 'chips', 'Was war dabei?', array( 'Milch', 'Histamin', 'Gluten', 'Zucker', 'Alkohol', 'Kaffee', 'Fleisch', 'Fertigessen' ) ),
			'ern_reakt' => array( 'chips', 'Wie hat mein Körper reagiert?', array( 'Gut vertragen', 'Verdauung', 'Blähbauch', 'Haut', 'Kopfschmerz', 'Müdigkeit', 'Unruhe' ) ),
		) ),
		'trigger' => array( '⚡', 'Trigger', 'Was hat mich heute getriggert, und was war darunter?', array(
			'tr_was' => array( 'text', 'Was hat mich getriggert?' ),
			'tr_ausl' => array( 'chips', 'Wodurch?', array( 'Partner', 'Familie', 'Arbeit', 'Geld', 'Kritik', 'Vergleich', 'Social Media', 'Körper', 'Einsamkeit', 'Ablehnung' ) ),
			'tr_reakt' => array( 'text', 'Wie habe ich reagiert?' ),
			'tr_dar' => array( 'text', 'Was war darunter (Gefühl, alte Geschichte)?' ),
			'tr_st' => array( 'skala', 'Wie stark? (1 = leicht, 5 = sehr stark)' ),
		) ),
		'beziehung' => array( '💞', 'Beziehung', 'Nähe oder Distanz, wie war es heute miteinander?', array(
			'be_naehe' => array( 'skala', 'Nähe (1 = distanziert, 5 = sehr nah)' ),
			'be_notiz' => array( 'text', 'Was war besonders? Wie hat sich der andere verhalten?' ),
		) ),
		'koerper' => array( '🫀', 'Körper', 'Schlaf und Beschwerden.', array(
			'ko_schlaf' => array( 'skala', 'Schlaf (1 = schlecht, 5 = sehr gut)' ),
			'ko_besch' => array( 'chips', 'Beschwerden', array( 'Kopfschmerz', 'Migräne', 'Rücken', 'Bauch', 'Gelenke', 'Hitze', 'Erschöpfung' ) ),
		) ),
		'praxis' => array( '✅', 'Tägliche Praxis', 'Was will ich heute tun? Zum Abhaken, du legst selbst fest, was dazugehört.', array(
			'pr_tun' => array( 'check', 'Heute gemacht', array( 'Sport', 'Reality Check', 'Meditieren', 'Atmen', 'Selbstpflege' ) ),
		) ),
		'dank' => array( '🌟', 'Lichtblicke', 'Drei Dinge, die heute gut waren.', array(
			'da_text' => array( 'text', 'Was war heute gut?' ),
		) ),
		'mittel' => array( '💊', 'Mittel und Ergänzungen', 'Was habe ich genommen, und wie hat es gewirkt?', array(
			'mi_tags' => array( 'chips', 'Genommen', array() ),
			'mi_notiz' => array( 'text', 'Wirkung, Notiz' ),
		) ),
	);
}
function mxtb_set() {
	$s = get_user_meta( get_current_user_id(), 'mxtb_s', true ); $s = is_array( $s ) ? $s : array();
	if ( ! isset( $s['an'] ) || ! is_array( $s['an'] ) ) { $s['an'] = array( 'zyklus', 'ernaehrung', 'trigger', 'beziehung', 'koerper', 'praxis' ); }
	foreach ( array( 'zyk', 'eigene', 'l' ) as $k ) { if ( ! isset( $s[ $k ] ) || ! is_array( $s[ $k ] ) ) { $s[ $k ] = array(); } }
	return $s;
}
function mxtb_set_save( $s ) { update_user_meta( get_current_user_id(), 'mxtb_s', $s ); }
function mxtb_liste( $feld, $std, $s = null ) { $s = $s ?: mxtb_set(); return isset( $s['l'][ $feld ] ) && is_array( $s['l'][ $feld ] ) ? $s['l'][ $feld ] : $std; }
// Alle Felder der eingeschalteten Bausteine: key => array( typ, label, optionen, baustein )
function mxtb_felder( $s = null ) {
	$s = $s ?: mxtb_set(); $o = array();
	foreach ( mxtb_bausteine() as $bid => $b ) {
		if ( ! in_array( $bid, $s['an'], true ) ) { continue; }
		foreach ( $b[3] as $k => $f ) { $o[ $k ] = array( $f[0], $f[1], isset( $f[2] ) ? mxtb_liste( $k, $f[2], $s ) : array(), $bid ); }
	}
	foreach ( $s['eigene'] as $e ) { $o[ 'e_' . $e['id'] ] = array( 'chips', $e['name'], $e['opt'], 'eigen-' . $e['id'] ); }
	return $o;
}
function mxtb_ein( $bid, $s = null ) { $s = $s ?: mxtb_set(); return in_array( $bid, $s['an'], true ); }

// ---------------------------------------------------------------------------
// Daten
// ---------------------------------------------------------------------------
function mxtb_eintraege() { $e = get_user_meta( get_current_user_id(), 'mxtb_e', true ); if ( ! is_array( $e ) ) { return array(); } ksort( $e ); return $e; }
function mxtb_eintraege_save( $e ) { ksort( $e ); update_user_meta( get_current_user_id(), 'mxtb_e', $e ); }
function mxtb_datum( $d ) { $d = (string) $d; if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $d ) && strtotime( $d ) && $d <= wp_date( 'Y-m-d' ) ) { return $d; } return wp_date( 'Y-m-d' ); }
function mxtb_tage( $a, $b ) { return (int) round( ( strtotime( $b . ' 12:00' ) - strtotime( $a . ' 12:00' ) ) / DAY_IN_SECONDS ); }

// Zyklus: Tag und Phase (Schätzung aus den Periodenstarts)
function mxtb_zyklus_laenge( $s ) {
	$z = $s['zyk']; sort( $z ); $iv = array();
	for ( $i = 1; $i < count( $z ); $i++ ) { $n = mxtb_tage( $z[ $i - 1 ], $z[ $i ] ); if ( $n >= 20 && $n <= 45 ) { $iv[] = $n; } }
	$iv = array_slice( $iv, -6 );
	return $iv ? (int) round( array_sum( $iv ) / count( $iv ) ) : 28;
}
function mxtb_phase( $datum, $s = null ) {
	$s = $s ?: mxtb_set(); if ( ! $s['zyk'] ) { return null; }
	$z = $s['zyk']; sort( $z ); $start = null;
	foreach ( $z as $x ) { if ( $x <= $datum ) { $start = $x; } }
	if ( null === $start ) { return null; }
	$tag = mxtb_tage( $start, $datum ) + 1; $len = mxtb_zyklus_laenge( $s );
	if ( $tag > $len + 10 ) { return null; }
	$ov = $len - 14;
	if ( $tag <= 5 ) { $p = 'periode'; } elseif ( $tag < $ov - 1 ) { $p = 'vor'; } elseif ( $tag <= $ov + 1 ) { $p = 'eisprung'; } else { $p = 'nach'; }
	return array( 'tag' => $tag, 'phase' => $p, 'len' => $len );
}
function mxtb_phasen() { return array( 'periode' => 'Periode', 'vor' => 'Vor dem Eisprung', 'eisprung' => 'Rund um den Eisprung', 'nach' => 'Nach dem Eisprung' ); }

function mxtb_wert( $v ) { $v = (int) $v; return $v >= 1 && $v <= 5 ? $v : 0; }
function mxtb_feld_leer( $typ, $v ) { if ( 'chips' === $typ || 'check' === $typ ) { return empty( $v ); } return '' === trim( (string) $v ) || '0' === (string) $v; }

// ---------------------------------------------------------------------------
// Ansicht
// ---------------------------------------------------------------------------
add_filter( 'mxco_tabs', function ( $t ) { if ( mxtb_ok() ) { $t['privat'] = array( 'Privates Tagebuch', mxtb_url() ); } return $t; }, 50 );
add_filter( 'mxco_ansicht', function ( $x, $ans, $uid ) { return 'privat' === $ans && mxtb_ok() ? mxtb_html( $uid ) : $x; }, 10, 3 );

function mxtb_css() {
	return '<style>
.mxtb-nav{display:flex;flex-wrap:wrap;gap:8px;margin:0 0 16px}
.mxtb-nav a{padding:9px 16px;border-radius:999px;border:1px solid rgba(124,77,255,.45);text-decoration:none!important;font-weight:700;font-size:15px;color:inherit!important;background:rgba(124,77,255,.08)}
.mxtb-nav a.is-on{background:linear-gradient(135deg,#7c4dff,#4b2fd0);color:#fff!important;border-color:#7c4dff}
.mxtb form label.mxtb-l{display:block;font-weight:700;margin:14px 0 6px}
.mxtb .mxtb-ch{display:flex;flex-wrap:wrap;gap:8px}
.mxtb .mxtb-ch label{position:relative;cursor:pointer}
.mxtb .mxtb-ch input{position:absolute;opacity:0;pointer-events:none}
.mxtb .mxtb-ch span{display:inline-block;padding:8px 14px;border-radius:999px;border:1px solid rgba(124,77,255,.5);background:rgba(124,77,255,.07);font-size:15px;line-height:1.3;min-width:44px;text-align:center}
.mxtb .mxtb-ch input:checked+span{background:linear-gradient(135deg,#7c4dff,#4b2fd0);color:#fff;border-color:#7c4dff;font-weight:700}
.mxtb .mxtb-ch input:focus-visible+span{outline:2px solid #7c4dff;outline-offset:2px}
.mxtb .mxtb-chk label{display:flex;align-items:center;gap:12px;padding:12px 14px;border-radius:14px;border:1px solid rgba(124,77,255,.4);background:rgba(124,77,255,.06);margin:0 0 8px;cursor:pointer;font-size:16px}
.mxtb .mxtb-chk input{width:22px;height:22px;accent-color:#7c4dff;flex:none}
.mxtb textarea,.mxtb input[type=text],.mxtb input[type=date]{width:100%;box-sizing:border-box;border-radius:12px;border:1px solid rgba(124,77,255,.4);padding:10px 12px;font:inherit;background:rgba(255,255,255,.9);color:#14112b}
.mxtb textarea{min-height:76px}
.mxtb .mxtb-bs{border-top:1px solid rgba(124,77,255,.25);margin-top:18px;padding-top:6px}
.mxtb .mxtb-bs h4{margin:12px 0 0;font-size:18px}
.mxtb .mxtb-info{padding:10px 14px;border-radius:14px;background:rgba(124,77,255,.12);border:1px solid rgba(124,77,255,.35);margin:0 0 12px}
.mxtb .mxtb-dn{display:flex;gap:8px;align-items:center;flex-wrap:wrap;margin:0 0 6px}
.mxtb .mxtb-dn a{padding:8px 14px;border-radius:999px;border:1px solid rgba(124,77,255,.45);text-decoration:none!important;color:inherit!important;font-weight:700}
.mxtb .mxtb-dn input{width:auto;flex:0 1 190px}
.mxtb table{width:100%;border-collapse:collapse;font-size:15px}
.mxtb th,.mxtb td{padding:8px 6px;border-bottom:1px solid rgba(124,77,255,.2);text-align:left;vertical-align:top}
.mxtb .mxtb-bar{display:inline-block;height:10px;border-radius:6px;background:#7c4dff;vertical-align:middle}
.mxtb .mxtb-gut{color:#1a7a3d;font-weight:700}.mxtb .mxtb-schl{color:#b3261e;font-weight:700}.mxtb .mxtb-neutral{opacity:.7}
.mxtb .mxtb-mini{font-size:14px;opacity:.85}
.mxtb .mxtb-sw{display:flex;gap:8px;flex-wrap:wrap;margin:6px 0 0}
@media(max-width:600px){.mxtb .mxtb-ch span{padding:9px 13px}}
</style>';
}

function mxtb_nav( $v ) {
	$t = array( 'heute' => 'Eintrag', 'verlauf' => 'Verlauf', 'muster' => 'Was fällt auf?', 'einst' => 'Einstellungen' );
	$h = '<nav class="mxtb-nav" aria-label="Privates Tagebuch">';
	foreach ( $t as $k => $n ) { $h .= '<a class="' . ( $k === $v ? 'is-on' : '' ) . '" href="' . esc_url( mxtb_url( 'heute' === $k ? array() : array( 'v' => $k ) ) ) . '">' . esc_html( $n ) . '</a>'; }
	return $h . '</nav>';
}

function mxtb_html( $uid ) {
	$v = isset( $_GET['v'] ) ? sanitize_key( wp_unslash( $_GET['v'] ) ) : 'heute';
	$meld = isset( $_GET['tm'] ) ? sanitize_key( wp_unslash( $_GET['tm'] ) ) : '';
	$m = array( 'ok' => 'Gespeichert. Nur du siehst diesen Eintrag.', 'weg' => 'Eintrag gelöscht.', 'einst' => 'Einstellungen gespeichert.', 'leer' => 'Bitte trage zuerst etwas ein.' );
	$h = mxtb_css() . '<div class="mxtb"><h2 style="margin:0 0 4px">🔒 Privates Tagebuch</h2><p class="mxk-small" style="margin:0 0 14px">Nur für dich. Kein anderer Mensch sieht diese Einträge, auch nicht im Admin-Bereich.</p>' . mxtb_nav( $v );
	if ( isset( $m[ $meld ] ) ) { $h .= '<p class="' . ( 'leer' === $meld ? 'mxk-fehler' : 'mxk-msg' ) . '">' . esc_html( $m[ $meld ] ) . '</p>'; }
	if ( 'verlauf' === $v ) { return $h . mxtb_verlauf() . '</div>'; }
	if ( 'muster' === $v ) { return $h . mxtb_muster() . '</div>'; }
	if ( 'einst' === $v ) { return $h . mxtb_einstellungen() . '</div>'; }
	return $h . mxtb_formular() . '</div>';
}

function mxtb_chips_html( $name, $opt, $sel, $check = false ) {
	if ( ! $opt ) { return '<p class="mxk-small">Noch keine Stichworte. Du kannst sie unter „Einstellungen“ anlegen.</p>'; }
	$h = '<div class="' . ( $check ? 'mxtb-chk' : 'mxtb-ch' ) . '">';
	foreach ( $opt as $o ) { $h .= '<label><input type="checkbox" name="' . esc_attr( $name ) . '[]" value="' . esc_attr( $o ) . '"' . ( in_array( $o, (array) $sel, true ) ? ' checked' : '' ) . '>' . ( $check ? '' : '<span>' ) . esc_html( $o ) . ( $check ? '' : '</span>' ) . '</label>'; }
	return $h . '</div>';
}
function mxtb_skala_html( $name, $val, $labels = null ) {
	$h = '<div class="mxtb-ch">';
	for ( $i = 1; $i <= 5; $i++ ) { $h .= '<label><input type="radio" name="' . esc_attr( $name ) . '" value="' . $i . '"' . ( (int) $val === $i ? ' checked' : '' ) . '><span>' . ( $labels ? $labels[ $i - 1 ] : $i ) . '</span></label>'; }
	return $h . '</div>';
}

function mxtb_formular() {
	$s = mxtb_set(); $e = mxtb_eintraege(); $d = mxtb_datum( $_GET['d'] ?? '' ); $x = isset( $e[ $d ] ) ? $e[ $d ] : array(); $f = $x['f'] ?? array();
	$heute = wp_date( 'Y-m-d' ); $gestern = wp_date( 'Y-m-d', strtotime( $d . ' 12:00' ) - DAY_IN_SECONDS ); $morgen = wp_date( 'Y-m-d', strtotime( $d . ' 12:00' ) + DAY_IN_SECONDS );
	$h = '<div class="mxk-card"><div class="mxtb-dn"><a href="' . esc_url( mxtb_url( array( 'd' => $gestern ) ) ) . '">‹ Tag davor</a>'
		. '<input type="date" value="' . esc_attr( $d ) . '" max="' . esc_attr( $heute ) . '" aria-label="Datum" onchange="if(this.value){location.href=\'' . esc_js( mxtb_url() ) . ( false === strpos( mxtb_url(), '?' ) ? '?' : '&' ) . 'd=\'+this.value}">'
		. ( $d < $heute ? '<a href="' . esc_url( mxtb_url( array( 'd' => $morgen ) ) ) . '">Tag danach ›</a>' : '' ) . '</div>';
	$h .= '<p style="margin:4px 0 0"><b>' . esc_html( date_i18n( 'l, j. F Y', strtotime( $d . ' 12:00' ) ) ) . '</b>' . ( $x ? ' · schon eingetragen, du kannst ergänzen' : '' ) . '</p>';
	$h .= '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxtb_save">' . wp_nonce_field( 'mxtb', '_wpnonce', true, false ) . '<input type="hidden" name="d" value="' . esc_attr( $d ) . '">';
	if ( mxtb_ein( 'zyklus', $s ) ) {
		$ph = mxtb_phase( $d, $s ); $pn = mxtb_phasen(); $ist_start = in_array( $d, $s['zyk'], true );
		$h .= '<div class="mxtb-bs"><h4>🌙 Zyklus</h4><div class="mxtb-info">' . ( $ph ? 'Zyklustag <b>' . (int) $ph['tag'] . '</b> · ' . esc_html( $pn[ $ph['phase'] ] ) . ' <span class="mxtb-mini">(Schätzung, Zykluslänge ca. ' . (int) $ph['len'] . ' Tage)</span>' : 'Trage unten den ersten Tag deiner Periode ein, dann erscheinen Zyklustag und Phase.' ) . '</div>'
			. '<div class="mxtb-chk"><label><input type="checkbox" name="zyk_start" value="1"' . ( $ist_start ? ' checked' : '' ) . '>Meine Periode hat an diesem Tag begonnen</label></div></div>';
	}
	$h .= '<label class="mxtb-l">Wie geht es mir?</label><p class="mxk-small" style="margin:0 0 4px">Stimmung (1 = sehr schlecht, 5 = sehr gut)</p>' . mxtb_skala_html( 'st', $x['st'] ?? 0, array( '😞 1', '🙁 2', '😐 3', '🙂 4', '😊 5' ) )
		. '<p class="mxk-small" style="margin:10px 0 4px">Energie (1 = leer, 5 = voller Energie)</p>' . mxtb_skala_html( 'en', $x['en'] ?? 0 )
		. '<label class="mxtb-l" for="mxtb-tx">Was ist heute da?</label><textarea id="mxtb-tx" name="tx" placeholder="Frei schreiben …">' . esc_textarea( $x['tx'] ?? '' ) . '</textarea>';
	foreach ( mxtb_bausteine() as $bid => $b ) {
		if ( ! mxtb_ein( $bid, $s ) || ! $b[3] ) { continue; }
		$h .= '<div class="mxtb-bs"><h4>' . $b[0] . ' ' . esc_html( $b[1] ) . '</h4>';
		foreach ( $b[3] as $k => $fl ) { $h .= mxtb_feld_html( $k, $fl[0], $fl[1], mxtb_liste( $k, $fl[2] ?? array(), $s ), $f[ $k ] ?? null ); }
		$h .= '</div>';
	}
	foreach ( $s['eigene'] as $ei ) {
		$k = 'e_' . $ei['id'];
		$h .= '<div class="mxtb-bs"><h4>✨ ' . esc_html( $ei['name'] ) . '</h4>' . mxtb_chips_html( 'f_' . $k, $ei['opt'], $f[ $k ] ?? array() ) . '</div>';
	}
	$h .= '<p style="margin:20px 0 0"><button class="mxk-btn">Speichern</button></p></form></div>';
	return $h;
}
function mxtb_feld_html( $k, $typ, $label, $opt, $val ) {
	$o = '';
	if ( 'text' === $typ ) { return '<label class="mxtb-l" for="mxtb-' . esc_attr( $k ) . '">' . esc_html( $label ) . '</label><textarea id="mxtb-' . esc_attr( $k ) . '" name="f_' . esc_attr( $k ) . '">' . esc_textarea( (string) $val ) . '</textarea>'; }
	if ( 'skala' === $typ ) { return '<label class="mxtb-l">' . esc_html( $label ) . '</label>' . mxtb_skala_html( 'f_' . $k, (int) $val ); }
	if ( 'chips' === $typ ) { return '<label class="mxtb-l">' . esc_html( $label ) . '</label>' . mxtb_chips_html( 'f_' . $k, $opt, (array) $val ); }
	if ( 'check' === $typ ) { return '<label class="mxtb-l">' . esc_html( $label ) . '</label>' . mxtb_chips_html( 'f_' . $k, $opt, (array) $val, true ); }
	return $o;
}

// ---------------------------------------------------------------------------
// Speichern, Löschen, Einstellungen, Export
// ---------------------------------------------------------------------------
function mxtb_post_ok() { if ( ! mxtb_ok() ) { wp_die( 'Kein Zugriff.' ); } check_admin_referer( 'mxtb' ); }
function mxtb_back( $a = array() ) { wp_safe_redirect( mxtb_url( $a ) ); exit; }

add_action( 'admin_post_mxtb_save', function () {
	mxtb_post_ok(); $s = mxtb_set(); $d = mxtb_datum( $_POST['d'] ?? '' ); $fe = mxtb_felder( $s );
	$x = array( 'st' => mxtb_wert( $_POST['st'] ?? 0 ), 'en' => mxtb_wert( $_POST['en'] ?? 0 ), 'tx' => trim( sanitize_textarea_field( wp_unslash( $_POST['tx'] ?? '' ) ) ), 'f' => array(), 'ts' => current_time( 'timestamp' ) );
	foreach ( $fe as $k => $fl ) {
		$raw = $_POST[ 'f_' . $k ] ?? null; $typ = $fl[0];
		if ( 'chips' === $typ || 'check' === $typ ) {
			$v = array(); foreach ( (array) $raw as $r ) { $r = sanitize_text_field( wp_unslash( $r ) ); if ( in_array( $r, $fl[2], true ) ) { $v[] = $r; } }
		} elseif ( 'skala' === $typ ) { $v = mxtb_wert( $raw ); } else { $v = trim( sanitize_textarea_field( wp_unslash( (string) $raw ) ) ); }
		if ( ! mxtb_feld_leer( $typ, $v ) ) { $x['f'][ $k ] = $v; }
	}
	if ( mxtb_ein( 'zyklus', $s ) ) {
		$z = $s['zyk']; $ist = in_array( $d, $z, true );
		if ( ! empty( $_POST['zyk_start'] ) && ! $ist ) { $z[] = $d; } elseif ( empty( $_POST['zyk_start'] ) && $ist ) { $z = array_values( array_diff( $z, array( $d ) ) ); }
		sort( $z ); $s['zyk'] = array_values( array_unique( $z ) ); mxtb_set_save( $s );
	}
	$e = mxtb_eintraege();
	if ( ! $x['st'] && ! $x['en'] && '' === $x['tx'] && ! $x['f'] ) {
		if ( in_array( $d, $s['zyk'], true ) || ! empty( $_POST['zyk_start'] ) ) { mxtb_back( array( 'd' => $d, 'tm' => 'ok' ) ); }
		mxtb_back( array( 'd' => $d, 'tm' => 'leer' ) );
	}
	$e[ $d ] = $x; mxtb_eintraege_save( $e );
	mxtb_back( array( 'd' => $d, 'tm' => 'ok' ) );
} );
add_action( 'admin_post_mxtb_del', function () {
	mxtb_post_ok(); $d = mxtb_datum( $_POST['d'] ?? '' ); $e = mxtb_eintraege(); unset( $e[ $d ] ); mxtb_eintraege_save( $e ); mxtb_back( array( 'v' => 'verlauf', 'tm' => 'weg' ) );
} );
function mxtb_liste_aus_text( $t ) {
	$p = preg_split( '/[,\n;]+/', (string) $t ); $o = array();
	foreach ( $p as $x ) { $x = mb_substr( trim( sanitize_text_field( $x ) ), 0, 40 ); if ( '' !== $x && ! in_array( $x, $o, true ) ) { $o[] = $x; } }
	return array_slice( $o, 0, 40 );
}
add_action( 'admin_post_mxtb_einst', function () {
	mxtb_post_ok(); $s = mxtb_set(); $bs = mxtb_bausteine(); $an = array();
	foreach ( (array) ( $_POST['an'] ?? array() ) as $b ) { $b = sanitize_key( $b ); if ( isset( $bs[ $b ] ) ) { $an[] = $b; } }
	$s['an'] = $an; $l = array();
	foreach ( $bs as $bid => $b ) { foreach ( $b[3] as $k => $fl ) { if ( isset( $fl[2] ) && isset( $_POST[ 'l_' . $k ] ) ) { $l[ $k ] = mxtb_liste_aus_text( wp_unslash( $_POST[ 'l_' . $k ] ) ); } } }
	$s['l'] = $l; $eig = array();
	foreach ( $s['eigene'] as $e ) {
		if ( ! empty( $_POST[ 'edel_' . $e['id'] ] ) ) { continue; }
		$e['name'] = isset( $_POST[ 'en_' . $e['id'] ] ) ? mb_substr( trim( sanitize_text_field( wp_unslash( $_POST[ 'en_' . $e['id'] ] ) ) ), 0, 60 ) : $e['name'];
		if ( isset( $_POST[ 'eo_' . $e['id'] ] ) ) { $e['opt'] = mxtb_liste_aus_text( wp_unslash( $_POST[ 'eo_' . $e['id'] ] ) ); }
		if ( '' !== $e['name'] ) { $eig[] = $e; }
	}
	$neu = trim( sanitize_text_field( wp_unslash( $_POST['neu_name'] ?? '' ) ) );
	if ( '' !== $neu ) { $eig[] = array( 'id' => substr( md5( $neu . microtime() ), 0, 6 ), 'name' => mb_substr( $neu, 0, 60 ), 'opt' => mxtb_liste_aus_text( wp_unslash( $_POST['neu_opt'] ?? '' ) ) ); }
	$s['eigene'] = array_slice( $eig, 0, 12 );
	// Periodenstarts: Liste als Text (ein Datum pro Zeile)
	if ( isset( $_POST['zyk_text'] ) ) { $z = array(); foreach ( preg_split( '/[\s,;]+/', (string) wp_unslash( $_POST['zyk_text'] ) ) as $dd ) { if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $dd ) && strtotime( $dd ) ) { $z[] = $dd; } } sort( $z ); $s['zyk'] = array_values( array_unique( $z ) ); }
	mxtb_set_save( $s ); mxtb_back( array( 'v' => 'einst', 'tm' => 'einst' ) );
} );
add_action( 'admin_post_mxtb_export', function () {
	mxtb_post_ok(); $s = mxtb_set(); $fe = mxtb_felder( $s ); $pn = mxtb_phasen(); $o = "Mein privates Tagebuch\n======================\n\n";
	$e = mxtb_eintraege(); krsort( $e );
	foreach ( $e as $d => $x ) {
		$ph = mxtb_phase( $d, $s ); $o .= '## ' . wp_date( 'j.n.Y', strtotime( $d . ' 12:00' ) ) . ( $ph ? ' · Zyklustag ' . $ph['tag'] . ' (' . $pn[ $ph['phase'] ] . ')' : '' ) . "\n";
		if ( ! empty( $x['st'] ) ) { $o .= 'Stimmung: ' . $x['st'] . "/5\n"; } if ( ! empty( $x['en'] ) ) { $o .= 'Energie: ' . $x['en'] . "/5\n"; }
		if ( ! empty( $x['tx'] ) ) { $o .= $x['tx'] . "\n"; }
		foreach ( $x['f'] ?? array() as $k => $v ) { $o .= ( $fe[ $k ][1] ?? $k ) . ': ' . ( is_array( $v ) ? implode( ', ', $v ) : $v ) . "\n"; }
		$o .= "\n";
	}
	nocache_headers(); header( 'Content-Type: text/plain; charset=utf-8' ); header( 'Content-Disposition: attachment; filename="privates-tagebuch-' . gmdate( 'Y-m-d' ) . '.txt"' ); echo $o; exit;
} );

function mxtb_einstellungen() {
	$s = mxtb_set(); $bs = mxtb_bausteine();
	$h = '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxtb_einst">' . wp_nonce_field( 'mxtb', '_wpnonce', true, false );
	$h .= '<div class="mxk-card"><h3>Welche Bausteine willst du nutzen?</h3><p class="mxk-small">Hake an, was in deinem Eintrag erscheinen soll. Bereits eingetragene Daten bleiben erhalten, auch wenn du einen Baustein ausschaltest.</p><div class="mxtb-chk">';
	foreach ( $bs as $bid => $b ) { $h .= '<label><input type="checkbox" name="an[]" value="' . esc_attr( $bid ) . '"' . ( in_array( $bid, $s['an'], true ) ? ' checked' : '' ) . '><span><b>' . $b[0] . ' ' . esc_html( $b[1] ) . '</b><br><small>' . esc_html( $b[2] ) . '</small></span></label>'; }
	$h .= '</div></div><div class="mxk-card"><h3>Stichworte und Abhak-Liste anpassen</h3><p class="mxk-small">Schreibe die Wörter mit Komma getrennt. Sie erscheinen als Auswahl im Eintrag und in der Auswertung.</p>';
	foreach ( $bs as $bid => $b ) { foreach ( $b[3] as $k => $fl ) { if ( isset( $fl[2] ) ) { $h .= '<label class="mxtb-l" for="mxtb-l-' . esc_attr( $k ) . '">' . $b[0] . ' ' . esc_html( $b[1] ) . ': ' . esc_html( $fl[1] ) . '</label><textarea id="mxtb-l-' . esc_attr( $k ) . '" name="l_' . esc_attr( $k ) . '" style="min-height:56px">' . esc_textarea( implode( ', ', mxtb_liste( $k, $fl[2], $s ) ) ) . '</textarea>'; } } }
	$h .= '</div><div class="mxk-card"><h3>Eigene Bausteine</h3><p class="mxk-small">Zum Beispiel „Meditation“ mit den Stichworten „kurz, lang, Atemmeditation“. Jeder eigene Baustein ist eine Auswahl zum Antippen und wird mit ausgewertet.</p>';
	foreach ( $s['eigene'] as $e ) { $h .= '<div class="mxtb-bs"><label class="mxtb-l">Name</label><input type="text" name="en_' . esc_attr( $e['id'] ) . '" value="' . esc_attr( $e['name'] ) . '"><label class="mxtb-l">Stichworte (mit Komma)</label><textarea name="eo_' . esc_attr( $e['id'] ) . '" style="min-height:56px">' . esc_textarea( implode( ', ', $e['opt'] ) ) . '</textarea><div class="mxtb-chk" style="margin-top:8px"><label><input type="checkbox" name="edel_' . esc_attr( $e['id'] ) . '" value="1">Diesen Baustein entfernen</label></div></div>'; }
	$h .= '<div class="mxtb-bs"><label class="mxtb-l" for="mxtb-nn">Neuer Baustein: Name</label><input type="text" id="mxtb-nn" name="neu_name" placeholder="z. B. Meditation"><label class="mxtb-l" for="mxtb-no">Stichworte (mit Komma)</label><textarea id="mxtb-no" name="neu_opt" style="min-height:56px" placeholder="z. B. kurz, lang, Atemmeditation"></textarea></div></div>';
	if ( in_array( 'zyklus', $s['an'], true ) ) { $h .= '<div class="mxk-card"><h3>Periodenbeginn (Zyklus)</h3><p class="mxk-small">Ein Datum pro Zeile im Format 2026-10-03. Normalerweise trägst du den Beginn direkt im Eintrag ein. Hier kannst du frühere Zyklen nachtragen oder Fehler korrigieren.</p><textarea name="zyk_text" style="min-height:90px">' . esc_textarea( implode( "\n", $s['zyk'] ) ) . '</textarea></div>'; }
	$h .= '<p><button class="mxk-btn">Einstellungen speichern</button></p></form>';
	$h .= '<div class="mxk-card"><h3>Deine Daten</h3><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxtb_export">' . wp_nonce_field( 'mxtb', '_wpnonce', true, false ) . '<button class="mxk-btn mxk-btn2">Alles als Text laden</button></form><p class="mxk-small">Löschen einzelner Tage geht im Verlauf.</p></div>';
	return $h;
}

// ---------------------------------------------------------------------------
// Verlauf
// ---------------------------------------------------------------------------
function mxtb_verlauf() {
	$s = mxtb_set(); $e = mxtb_eintraege(); krsort( $e ); $fe = mxtb_felder( $s ); $pn = mxtb_phasen();
	if ( ! $e ) { return '<div class="mxk-card"><p>Hier erscheinen deine Einträge, sobald du den ersten gespeichert hast.</p></div>'; }
	$alle = isset( $_GET['alle'] ); $n = 0; $h = '';
	foreach ( $e as $d => $x ) {
		if ( ! $alle && ++$n > 60 ) { $h .= '<p><a class="mxk-btn mxk-btn2" href="' . esc_url( mxtb_url( array( 'v' => 'verlauf', 'alle' => 1 ) ) ) . '">Alle Einträge zeigen</a></p>'; break; }
		$ph = mxtb_phase( $d, $s ); $zeile = array();
		if ( ! empty( $x['st'] ) ) { $zeile[] = 'Stimmung ' . (int) $x['st'] . '/5'; } if ( ! empty( $x['en'] ) ) { $zeile[] = 'Energie ' . (int) $x['en'] . '/5'; }
		$h .= '<div class="mxk-card"><p style="margin:0"><b>' . esc_html( date_i18n( 'D, j. F Y', strtotime( $d . ' 12:00' ) ) ) . '</b>' . ( $ph ? ' · Tag ' . (int) $ph['tag'] . ', ' . esc_html( $pn[ $ph['phase'] ] ) : '' ) . '</p>';
		if ( $zeile ) { $h .= '<p class="mxtb-mini" style="margin:2px 0 6px">' . esc_html( implode( ' · ', $zeile ) ) . '</p>'; }
		if ( ! empty( $x['tx'] ) ) { $h .= '<p>' . nl2br( esc_html( $x['tx'] ) ) . '</p>'; }
		foreach ( $x['f'] ?? array() as $k => $v ) { if ( ! isset( $fe[ $k ] ) ) { continue; } $h .= '<p class="mxtb-mini" style="margin:2px 0"><b>' . esc_html( $fe[ $k ][1] ) . ':</b> ' . esc_html( is_array( $v ) ? implode( ', ', $v ) : $v ) . '</p>'; }
		$h .= '<div class="mxtb-sw" style="margin-top:10px"><a class="mxk-btn mxk-btn2" style="padding:8px 18px;font-size:14px" href="' . esc_url( mxtb_url( array( 'd' => $d ) ) ) . '">Bearbeiten</a>'
			. '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" onsubmit="return confirm(\'Diesen Tag wirklich löschen?\')"><input type="hidden" name="action" value="mxtb_del"><input type="hidden" name="d" value="' . esc_attr( $d ) . '">' . wp_nonce_field( 'mxtb', '_wpnonce', true, false ) . '<button class="mxk-btn mxk-btn2" style="padding:8px 18px;font-size:14px">Löschen</button></form></div></div>';
	}
	return $h;
}

// ---------------------------------------------------------------------------
// Auswertung: Was fällt auf?
// ---------------------------------------------------------------------------
function mxtb_avg( $a ) { return $a ? array_sum( $a ) / count( $a ) : null; }
function mxtb_f1( $n ) { return null === $n ? '–' : number_format_i18n( $n, 1 ); }
function mxtb_muster_daten() {
	$s = mxtb_set(); $e = mxtb_eintraege(); $fe = mxtb_felder( $s ); $bs = mxtb_bausteine(); $o = array( 'n' => 0, 'vergleich' => array(), 'phasen' => array(), 'trigger_phase' => array(), 'gesamt' => array() );
	$tage = array(); foreach ( $e as $d => $x ) { if ( ! empty( $x['st'] ) || ! empty( $x['en'] ) ) { $tage[ $d ] = $x; } }
	$o['n'] = count( $tage ); if ( ! $tage ) { return $o; }
	$st = array(); $en = array(); foreach ( $tage as $x ) { if ( ! empty( $x['st'] ) ) { $st[] = $x['st']; } if ( ! empty( $x['en'] ) ) { $en[] = $x['en']; } }
	$o['gesamt'] = array( mxtb_avg( $st ), mxtb_avg( $en ) );
	// "benutzt" je Baustein: Eintrag hat dort etwas (Praxis: jeder Tag zaehlt)
	$benutzt = function ( $x, $bid ) use ( $fe ) { if ( 'praxis' === $bid ) { return true; } foreach ( $fe as $k => $fl ) { if ( $fl[3] === $bid && isset( $x['f'][ $k ] ) && ! mxtb_feld_leer( $fl[0], $x['f'][ $k ] ) ) { return true; } } return false; };
	$mw = function ( $liste ) { $a = array(); $b = array(); foreach ( $liste as $x ) { if ( ! empty( $x['st'] ) ) { $a[] = $x['st']; } if ( ! empty( $x['en'] ) ) { $b[] = $x['en']; } } return array( mxtb_avg( $a ), mxtb_avg( $b ), count( $liste ) ); };
	$diff = function ( $m, $oh ) { $ds = array(); if ( null !== $m[0] && null !== $oh[0] ) { $ds[] = $m[0] - $oh[0]; } if ( null !== $m[1] && null !== $oh[1] ) { $ds[] = $m[1] - $oh[1]; } return $ds ? array_sum( $ds ) / count( $ds ) : 0; };
	foreach ( $fe as $k => $fl ) {
		if ( 'chips' === $fl[0] || 'check' === $fl[0] ) {
			foreach ( $fl[2] as $opt ) {
				$mit = array(); $ohne = array();
				foreach ( $tage as $x ) { if ( isset( $x['f'][ $k ] ) && in_array( $opt, (array) $x['f'][ $k ], true ) ) { $mit[] = $x; } elseif ( $benutzt( $x, $fl[3] ) ) { $ohne[] = $x; } }
				if ( count( $mit ) >= 3 && count( $ohne ) >= 3 ) { $m = $mw( $mit ); $oh = $mw( $ohne ); $o['vergleich'][] = array( 'txt' => ( isset( $bs[ $fl[3] ] ) ? $bs[ $fl[3] ][1] : $fl[1] ) . ': ' . $opt, 'mit' => $m, 'ohne' => $oh, 'diff' => $diff( $m, $oh ), 'art' => 'mit' ); }
			}
		} elseif ( 'skala' === $fl[0] ) {
			$tief = array(); $hoch = array();
			foreach ( $tage as $x ) { $w = $x['f'][ $k ] ?? 0; if ( $w >= 1 && $w <= 2 ) { $tief[] = $x; } elseif ( $w >= 4 ) { $hoch[] = $x; } }
			if ( count( $tief ) >= 3 && count( $hoch ) >= 3 ) { $m = $mw( $hoch ); $oh = $mw( $tief ); $o['vergleich'][] = array( 'txt' => preg_replace( '/\s*\(.*$/u', '', $fl[1] ) . ' hoch (4 bis 5)', 'mit' => $m, 'ohne' => $oh, 'diff' => $diff( $m, $oh ), 'art' => 'skala' ); }
		}
	}
	usort( $o['vergleich'], function ( $a, $b ) { return abs( $b['diff'] ) <=> abs( $a['diff'] ); } );
	if ( mxtb_ein( 'zyklus', $s ) && $s['zyk'] ) {
		$grp = array(); foreach ( array_keys( mxtb_phasen() ) as $p ) { $grp[ $p ] = array(); }
		$tp = array( 'periode' => 0, 'vor' => 0, 'eisprung' => 0, 'nach' => 0 ); $tpn = $tp;
		foreach ( $e as $d => $x ) {
			$ph = mxtb_phase( $d, $s ); if ( ! $ph ) { continue; }
			$tpn[ $ph['phase'] ]++; if ( ! empty( $x['f']['tr_was'] ) || ! empty( $x['f']['tr_ausl'] ) ) { $tp[ $ph['phase'] ]++; }
			if ( isset( $tage[ $d ] ) ) { $grp[ $ph['phase'] ][] = $x; }
		}
		foreach ( $grp as $p => $l ) { if ( $l ) { $nae = array(); foreach ( $l as $x ) { if ( ! empty( $x['f']['be_naehe'] ) ) { $nae[] = $x['f']['be_naehe']; } } $m = $mw( $l ); $o['phasen'][ $p ] = array( $m[0], $m[1], mxtb_avg( $nae ), $m[2] ); } }
		foreach ( $tp as $p => $c ) { if ( $tpn[ $p ] ) { $o['trigger_phase'][ $p ] = array( $c, $tpn[ $p ] ); } }
	}
	return $o;
}
function mxtb_muster() {
	$d = mxtb_muster_daten(); $s = mxtb_set();
	if ( $d['n'] < 7 ) { return '<div class="mxk-card"><h3>Was fällt auf?</h3><p>Dafür brauche ich noch etwas mehr Daten. Du hast <b>' . (int) $d['n'] . '</b> Tag(e) mit Stimmung oder Energie eingetragen. Ab etwa 7 Tagen gibt es erste Hinweise, wirklich aussagekräftig wird es nach 3 bis 4 Wochen. Beim Zyklus nach zwei bis drei Zyklen.</p><p class="mxk-small">Tipp: Trage jeden Tag wenigstens Stimmung und Energie ein, das dauert nur eine Sekunde.</p></div>'; }
	$h = '<div class="mxk-card"><h3>Was fällt auf?</h3><p>Aus <b>' . (int) $d['n'] . '</b> Tagen. Im Schnitt: Stimmung <b>' . mxtb_f1( $d['gesamt'][0] ) . '</b>, Energie <b>' . mxtb_f1( $d['gesamt'][1] ) . '</b> (von 5).</p><p class="mxk-small">Das sind Durchschnitte aus deinen eigenen Einträgen. Sie zeigen, was zusammen auftritt, aber nicht sicher, was die Ursache ist. Ein Hinweis ist kein Beweis, und bei gesundheitlichen Fragen gehört die Deutung in ärztliche Hände.</p></div>';
	if ( $d['phasen'] ) {
		$pn = mxtb_phasen();
		$h .= '<div class="mxk-card"><h3>🌙 Nach Zyklusphase</h3><table><tr><th>Phase</th><th>Stimmung</th><th>Energie</th><th>Nähe</th><th>Tage</th></tr>';
		foreach ( $d['phasen'] as $p => $r ) { $h .= '<tr><td><b>' . esc_html( $pn[ $p ] ) . '</b></td><td>' . mxtb_f1( $r[0] ) . '</td><td>' . mxtb_f1( $r[1] ) . '</td><td>' . mxtb_f1( $r[2] ) . '</td><td>' . (int) $r[3] . '</td></tr>'; }
		$h .= '</table>';
		if ( $d['trigger_phase'] ) { $h .= '<p style="margin:12px 0 4px"><b>Triggertage je Phase</b></p><p class="mxtb-mini" style="margin:0">'; $t = array(); foreach ( $d['trigger_phase'] as $p => $r ) { $t[] = esc_html( $pn[ $p ] ) . ': ' . (int) $r[0] . ' von ' . (int) $r[1] . ' Tagen'; } $h .= implode( '<br>', $t ) . '</p>'; }
		$h .= '<p class="mxk-small">Phasen sind aus deinen Periodenstarts geschätzt. „Nähe“ ist dein Wert aus dem Baustein Beziehung. Phasen mit nur wenigen Tagen sind noch nicht verlässlich.</p></div>';
	}
	if ( $d['vergleich'] ) {
		$h .= '<div class="mxk-card"><h3>Stichworte im Vergleich</h3><p class="mxk-small" style="margin:0 0 8px">Gezeigt wird, wie Stimmung und Energie an Tagen <b>mit</b> dem Stichwort aussahen und <b>ohne</b>. Nur Stichworte, die an mindestens 3 Tagen vorkamen und an mindestens 3 Tagen fehlten.</p><table><tr><th>Stichwort</th><th>Mit</th><th>Ohne</th><th></th></tr>';
		foreach ( array_slice( $d['vergleich'], 0, 20 ) as $r ) {
			$df = $r['diff']; $auff = abs( $df ) >= 0.3; $cl = ! $auff ? 'mxtb-neutral' : ( $df > 0 ? 'mxtb-gut' : 'mxtb-schl' ); $lab = ! $auff ? 'kaum Unterschied' : ( $df > 0 ? 'besser' : 'schlechter' );
			$ohne_txt = 'skala' === $r['art'] ? 'niedrig' : 'ohne';
			$h .= '<tr><td><b>' . esc_html( $r['txt'] ) . '</b></td><td>Stimmung ' . mxtb_f1( $r['mit'][0] ) . '<br>Energie ' . mxtb_f1( $r['mit'][1] ) . '<br><span class="mxtb-mini">' . (int) $r['mit'][2] . ' Tage</span></td><td>Stimmung ' . mxtb_f1( $r['ohne'][0] ) . '<br>Energie ' . mxtb_f1( $r['ohne'][1] ) . '<br><span class="mxtb-mini">' . (int) $r['ohne'][2] . ' Tage' . ( 'skala' === $r['art'] ? ' (1 bis 2)' : '' ) . '</span></td><td class="' . $cl . '">' . esc_html( $lab ) . '</td></tr>';
		}
		$h .= '</table><p class="mxk-small">„besser/schlechter“ heißt: an Tagen mit dem Stichwort lagen Stimmung und Energie im Schnitt mindestens 0,3 Punkte höher oder tiefer.</p></div>';
	} else {
		$h .= '<div class="mxk-card"><h3>Stichworte im Vergleich</h3><p>Noch keine Auswertung möglich. Ein Stichwort braucht mindestens 3 Tage mit und 3 Tage ohne. Trage weiter ein, dann erscheint es hier.</p></div>';
	}
	return $h;
}
