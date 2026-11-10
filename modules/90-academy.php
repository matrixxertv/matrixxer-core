<?php
/**
 * Matrixxer Core: Academy (?ansicht=academy). Eine fertige, feste Wissensbibliothek wie ein Kurs.
 * Bereiche mit nummerierten Lektionen, Fortschritt, "Lektion abgeschlossen" und Vorschlag für die nächste.
 * Die Texte stehen fest im Plugin (90a/90b/90c-academy-*.php) und werden nicht im Backend gepflegt.
 */
defined( 'ABSPATH' ) || exit;

foreach ( array( '90a-academy-traeume', '90b-academy-astral', '90c-academy-hypnagog', '90d-academy-erweitert', '90e-academy-erweitert2', '90f-academy-dissoziation', '90g-academy-praxis' ) as $mxacd_f ) { require_once __DIR__ . '/' . $mxacd_f . '.php'; }

// Sichtbar für die Admin-Person und für alle mit Portal-Zugang (Kauf). Alle anderen sehen weiter das Lehrplan-Angebot im Nachtlabor.
function mxacd_sichtbar() { return is_user_logged_in(); } // seit 1.281.0 für alle angemeldeten Mitglieder (vorher Portal)
// Lightversion: Wer keinen Portal-Zugang hat, sieht nur eine Lektion pro Bereich
function mxacd_licht() { return false; } // keine abgespeckte Ansicht mehr: alle sehen die ganze Academy

function mxacd_url( $b = '', $l = '' ) { return mxco_url( array( 'ansicht' => 'academy' ) + ( $b ? array( 'b' => $b ) : array() ) + ( $l ? array( 'l' => $l ) : array() ) ); }

// Bereiche in fester Reihenfolge; jede Inhaltsdatei liefert ihren Bereich über eine Funktion
function mxacd_bereiche() {
	static $b = null; if ( null !== $b ) { return $b; }
	$b = array();
	foreach ( array( 'traeume', 'astral', 'hypnagog', 'dissoziation' ) as $k ) {
		$f = 'mxacd_c_' . $k;
		if ( function_exists( $f ) ) { $x = $f(); $x['slug'] = $k; if ( function_exists( 'mxacd_zusatz' ) && ( $zg = mxacd_zusatz( $k ) ) ) { $x['gruppen'][] = $zg; } if ( function_exists( 'mxacd_zusatz2' ) ) { foreach ( mxacd_zusatz2( $k ) as $zg ) { $x['gruppen'][] = $zg; } } if ( function_exists( 'mxacd_zusatz3' ) ) { foreach ( mxacd_zusatz3( $k ) as $zg ) { $x['gruppen'][] = $zg; } } $b[ $k ] = $x; }
	}
	if ( mxacd_licht() ) { foreach ( $b as $k => $x ) { $fl = mxacd_lektionen( $x ); if ( $fl ) { $l = $fl[0]; unset( $l['nr'], $l['g'] ); $b[ $k ]['gruppen'] = array( array( '', array( $l ) ) ); } } }
	return $b;
}
// Alle Lektionen eines Bereichs flach, mit laufender Nummer
function mxacd_lektionen( $b ) {
	$r = array(); $n = 0;
	foreach ( $b['gruppen'] as $g ) { foreach ( $g[1] as $l ) { $n++; $l['nr'] = $n; $l['g'] = $g[0]; $r[] = $l; } }
	return $r;
}
// Fortschritt: Die acht Grundkurs-Lektionen (g1 bis g8) teilen sich den Stand mit dem früheren Lehrplan (mxnl_done)
function mxacd_erledigt( $uid = 0 ) {
	$uid = $uid ?: get_current_user_id(); $d = get_user_meta( $uid, 'mxacd_done', true ); $d = is_array( $d ) ? $d : array();
	$alt = get_user_meta( $uid, 'mxnl_done', true );
	if ( is_array( $alt ) ) { foreach ( $alt as $i ) { $i = (int) $i; if ( $i >= 1 && $i <= 8 ) { $d[] = 'traeume:g' . $i; } } }
	return array_values( array_unique( $d ) );
}
function mxacd_setze( $uid, $b, $id, $an ) {
	$k = $b . ':' . $id;
	if ( 'traeume' === $b && preg_match( '/^g([1-8])$/', $id, $m ) ) {
		$a = get_user_meta( $uid, 'mxnl_done', true ); $a = is_array( $a ) ? array_map( 'intval', $a ) : array(); $i = (int) $m[1];
		$a = $an ? array_values( array_unique( array_merge( $a, array( $i ) ) ) ) : array_values( array_diff( $a, array( $i ) ) );
		update_user_meta( $uid, 'mxnl_done', $a ); return;
	}
	$d = get_user_meta( $uid, 'mxacd_done', true ); $d = is_array( $d ) ? $d : array();
	$d = $an ? array_values( array_unique( array_merge( $d, array( $k ) ) ) ) : array_values( array_diff( $d, array( $k ) ) );
	update_user_meta( $uid, 'mxacd_done', $d );
}
function mxacd_zaehle( $b, $er ) { $n = 0; $all = mxacd_lektionen( $b ); foreach ( $all as $l ) { if ( in_array( $b['slug'] . ':' . $l['id'], $er, true ) ) { $n++; } } return array( $n, count( $all ) ); }
// Erste noch nicht erledigte Lektion (oder null)
function mxacd_naechste( $b, $er ) { foreach ( mxacd_lektionen( $b ) as $l ) { if ( ! in_array( $b['slug'] . ':' . $l['id'], $er, true ) ) { return $l; } } return null; }

add_action( 'admin_post_mxacd_fertig', function () {
	if ( ! is_user_logged_in() ) { wp_safe_redirect( home_url( '/' ) ); exit; }
	if ( ! mxacd_sichtbar() ) { wp_safe_redirect( home_url( '/' ) ); exit; }
	check_admin_referer( 'mxac' );
	$bs = mxacd_bereiche(); $bk = isset( $_POST['b'] ) ? sanitize_key( wp_unslash( $_POST['b'] ) ) : ''; $id = isset( $_POST['l'] ) ? sanitize_key( wp_unslash( $_POST['l'] ) ) : '';
	if ( ! isset( $bs[ $bk ] ) ) { wp_safe_redirect( mxacd_url() ); exit; }
	$all = mxacd_lektionen( $bs[ $bk ] ); $pos = -1;
	foreach ( $all as $i => $l ) { if ( $l['id'] === $id ) { $pos = $i; } }
	if ( $pos < 0 ) { wp_safe_redirect( mxacd_url( $bk ) ); exit; }
	$er = mxacd_erledigt( get_current_user_id() ); $schon = in_array( $bk . ':' . $id, $er, true );
	mxacd_setze( get_current_user_id(), $bk, $id, ! $schon );
	wp_safe_redirect( mxacd_url( $bk, ! $schon && isset( $all[ $pos + 1 ] ) ? $all[ $pos + 1 ]['id'] : $id ) . '#mxac-' . $bk . '-' . ( ! $schon && isset( $all[ $pos + 1 ] ) ? $all[ $pos + 1 ]['id'] : $id ) ); exit;
} );

function mxacd_css() {
	static $f = false; if ( $f ) { return ''; } $f = true;
	return '<style>.mxac{max-width:none;margin:0}.mxac *{box-sizing:border-box}'
	. '.mxac-g{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px;margin:0 0 16px}'
	. '@media(max-width:700px){.mxac-g{grid-template-columns:1fr 1fr;gap:10px;margin:0 0 12px}.mxac a.mxac-b{padding:10px 11px;gap:2px;border-width:2px;border-radius:16px;min-width:0}.mxac a.mxac-b .i{font-size:22px}.mxac a.mxac-b b{font-size:15px;line-height:1.2;overflow-wrap:anywhere}.mxac a.mxac-b small{font-size:11.5px;line-height:1.3}.mxac-bar{margin:6px 0 0}.mxac-st{font-size:11.5px;margin-top:4px}}'
	. '.mxac a.mxac-b{display:flex;flex-direction:column;gap:4px;padding:16px;border-radius:18px;border:3px solid var(--c);background:#fff;color:#14112b!important;text-decoration:none!important}.mxac a.mxac-b .i{font-size:28px;line-height:1}.mxac a.mxac-b b{font-size:18px}.mxac a.mxac-b small{font-size:13.5px;line-height:1.35;color:#5a567a}'
	. '.mxac-bar{height:8px;border-radius:99px;background:#e8e2fb;overflow:hidden;margin:8px 0 0}.mxac-bar i{display:block;height:100%;background:var(--c,#5b34d1);border-radius:99px}'
	. '.mxac-st{font-size:13px;font-weight:700;color:#5a567a;margin-top:6px}'
	. '.mxac-hd{display:flex;align-items:center;gap:12px;margin:0 0 4px}.mxac-hd .i{font-size:34px;line-height:1}.mxac-hd h2{margin:0;font-size:24px}'
	. '.mxac-zu{display:inline-block;margin:0 0 12px;font-size:14px;font-weight:700;color:#4b2fd0!important;text-decoration:none!important}'
	. '.mxac-gr{margin:18px 0 6px;font-size:13px;font-weight:800;letter-spacing:.06em;text-transform:uppercase;color:#6b5fb0}'
	. '.mxac details.mxac-l{margin:0 0 8px;border-radius:14px;border:1px solid #e3defa;background:#fff}.mxac details.mxac-l.ok{background:#f1fbf5;border-color:#a9dfbd}.mxac details.mxac-l>summary{display:flex;gap:12px;align-items:center;padding:12px 14px;cursor:pointer;list-style:none}.mxac details.mxac-l>summary::-webkit-details-marker{display:none}.mxac details.mxac-l>summary:after{content:"\2304";margin-left:auto;font-size:18px;color:#5b34d1}.mxac details.mxac-l[open]>summary:after{content:"\2303"}.mxac details>.mxac-art{padding:0 14px 14px}.mxac .mxac-p{margin:14px 0 0}.mxac .mxac-p[hidden]{display:none}.mxac a.mxac-b.on{background:var(--c);color:#fff!important}.mxac a.mxac-b.on small,.mxac a.mxac-b.on .mxac-st{color:#fff}'
	. '.mxac-n{flex:0 0 32px;height:32px;border-radius:50%;display:flex;align-items:center;justify-content:center;background:#efe9ff;color:#4b2fd0;font-weight:800;font-size:14px}.mxac details.ok .mxac-n{background:#2e9e5b;color:#fff}'
	. '.mxac-lt{flex:1;font-weight:700;font-size:15.5px;line-height:1.3}'
	. '.mxac-w{display:block;text-align:center;padding:14px;border-radius:14px;background:linear-gradient(135deg,#7c4dff,#5b35d6);color:#fff!important;font-weight:800;text-decoration:none!important;margin:12px 0}'
	. '.mxac-ach{margin:16px 0;padding:14px 16px;border-radius:14px;background:#fff7e6;border:1px solid #f0d49a;color:#4a3300}.mxac-ach b{display:block;margin:0 0 4px}.mxac-ach p{margin:0 0 6px;font-size:14.5px;line-height:1.5}'
	. '.mxac-art h3{font-size:22px;margin:4px 0 10px}.mxac-art p{font-size:16.5px;line-height:1.65;margin:0 0 12px}'
	. '.mxac-tc{margin:0 0 10px;padding:12px 14px;border-radius:14px;border:1px solid #d9cffb;background:#faf8ff}.mxac-tc h4{margin:0 0 6px;font-size:16.5px;color:#2a1670}.mxac-tc p{margin:0 0 6px;font-size:15.5px;line-height:1.55}.mxac-tc .tp{font-size:14.5px;color:#4b2fd0}'
	. '.mxac-ue{margin:14px 0;padding:12px 14px;border-radius:14px;background:#e8f6f3;border:1px solid #9fd8cd;color:#0b4a40;font-size:15.5px;line-height:1.55}'
	. '.mxac-nv{display:flex;gap:8px;margin:14px 0 0}.mxac-nv a{flex:1;text-align:center;padding:11px 8px;border-radius:12px;border:1px solid #cfc3f5;background:#fff;color:#4b2fd0!important;font-weight:700;font-size:14.5px;text-decoration:none!important}'
	. '.mxac-fe button{width:100%;padding:14px;border-radius:14px;border:0;background:#2e9e5b;color:#fff;font-weight:800;font-size:16px;cursor:pointer;font-family:inherit}.mxac-fe button.und{background:#fff;color:#2e7d4f;border:2px solid #2e9e5b}'
	. '.mxac-fn{font-size:12.5px;color:#6b678a;text-align:center;margin:14px 0 0}'
	. '</style>';
}

function mxacd_html( $uid ) {
	$bs = mxacd_bereiche(); $er = mxacd_erledigt( $uid );
	$bk = isset( $_GET['b'] ) ? sanitize_key( wp_unslash( $_GET['b'] ) ) : ''; $id = isset( $_GET['l'] ) ? sanitize_key( wp_unslash( $_GET['l'] ) ) : '';
	$ges = 0; $fer = 0; $g = '<div class="mxac-g" id="mxac-g">'; $pn = '';
	foreach ( $bs as $b ) {
		list( $n, $a ) = mxacd_zaehle( $b, $er ); $ges += $a; $fer += $n; $auf = $b['slug'] === $bk;
		$g .= '<a class="mxac-b' . ( $auf ? ' on' : '' ) . '" data-k="' . esc_attr( $b['slug'] ) . '" style="--c:' . esc_attr( $b['farbe'] ) . '" href="' . esc_url( mxacd_url( $b['slug'] ) ) . '"><span class="i">' . $b['icon'] . '</span><b>' . esc_html( $b['titel'] ) . '</b><small>' . esc_html( $b['sub'] ) . '</small>'
			. '<div class="mxac-bar"><i style="width:' . ( $a ? round( 100 * $n / $a ) : 0 ) . '%"></i></div><div class="mxac-st">' . (int) $n . ' von ' . (int) $a . ' Lektionen</div></a>';
		$pn .= '<div class="mxac-p" id="mxac-p-' . esc_attr( $b['slug'] ) . '"' . ( $auf ? '' : ' hidden' ) . ' style="--c:' . esc_attr( $b['farbe'] ) . '">' . mxacd_bereich_html( $b, $er, $auf ? $id : '' ) . '</div>';
	}
	$g .= '</div>';
	$h = mxacd_css() . '<div class="mxac">' . ( mxacd_licht() ? '<div class="mxk-card" style="border:2px solid #f3d06b;background:#fffaf0"><p style="margin:0"><b>🎓 Die komplette Academy mit der gesamten Wissensbibliothek ist im Portal verfügbar, voraussichtlich ab 2027.</b><br>Hier bekommst du eine Kostprobe: eine Lektion pro Bereich.</p></div>' : '' ) . '<div class="mxk-card"><div class="mxac-hd"><span class="i">🎓</span><h2>Academy</h2></div><p class="mxk-small" style="margin:0"><b>Das Wichtigste aus unserem gesamten Wissen.</b> Wir haben alle Artikel und Videos von Nicki &amp; Jonathan durchgearbeitet und nur das Wesentliche daraus als Lektionen zusammengestellt, aufgebaut wie ein Kurs. Darum ist die Academy kürzer als alles zusammen: Du bekommst das Wichtigste kompakt, ohne dich durch jeden einzelnen Beitrag zu arbeiten. Tippe einen Bereich an, die Lektionen klappen darunter auf. ' . (int) $fer . ' von ' . (int) $ges . ' Lektionen abgeschlossen.</p><div class="mxac-bar"><i style="width:' . ( $ges ? round( 100 * $fer / $ges ) : 0 ) . '%"></i></div></div>' . $g . $pn
		. '</div>'
		. '<script>(function(){var g=document.getElementById("mxac-g");if(!g)return;g.addEventListener("click",function(e){var a=e.target.closest("a[data-k]");if(!a||e.metaKey||e.ctrlKey)return;e.preventDefault();var k=a.getAttribute("data-k"),p=document.getElementById("mxac-p-"+k),on=a.classList.contains("on");g.querySelectorAll("a").forEach(function(x){x.classList.remove("on")});document.querySelectorAll(".mxac-p").forEach(function(x){x.hidden=true});if(!on){a.classList.add("on");p.hidden=false;p.scrollIntoView({behavior:"smooth",block:"nearest"})}})})();</script>';
	return $h;
}

// Ein Bereich: Fortschritt, Weiter-Vorschlag, Lektionen zum Aufklappen
function mxacd_bereich_html( $b, $er, $offen = '' ) {
	list( $n, $a ) = mxacd_zaehle( $b, $er ); $nx = mxacd_naechste( $b, $er );
	$h = '<div class="mxk-card"><p style="margin:0">' . esc_html( $b['intro'] ) . '</p><div class="mxac-st">' . (int) $n . ' von ' . (int) $a . ' Lektionen abgeschlossen</div>';
	if ( $nx ) { $h .= '<a class="mxac-w" href="' . esc_url( mxacd_url( $b['slug'], $nx['id'] ) ) . '">' . ( $n ? 'Weiter mit Lektion ' : 'Starten mit Lektion ' ) . (int) $nx['nr'] . ': ' . esc_html( $nx['t'] ) . '</a>'; }
	else { $h .= '<div class="mxac-ach" style="background:#f1fbf5;border-color:#a9dfbd;color:#0b4a2a"><b>🎉 Bereich abgeschlossen</b>Alle Lektionen sind durch. Du kannst jederzeit nachlesen und üben.</div>'; }
	$h .= '</div>'; $all = mxacd_lektionen( $b ); $gr = null;
	foreach ( $all as $l ) {
		if ( $l['g'] !== $gr ) { $gr = $l['g']; if ( '' !== $gr ) { $h .= '<div class="mxac-gr">' . esc_html( $gr ) . '</div>'; } }
		$ok = in_array( $b['slug'] . ':' . $l['id'], $er, true );
		$h .= '<details class="mxac-l' . ( $ok ? ' ok' : '' ) . '" id="mxac-' . esc_attr( $b['slug'] . '-' . $l['id'] ) . '"' . ( $offen === $l['id'] ? ' open' : '' ) . '><summary><span class="mxac-n">' . ( $ok ? '✓' : (int) $l['nr'] ) . '</span><span class="mxac-lt">' . esc_html( $l['t'] ) . '</span></summary><div class="mxac-art">';
		foreach ( $l['p'] as $p ) { $h .= '<p>' . esc_html( $p ) . '</p>'; }
		if ( ! empty( $l['tech'] ) ) {
			foreach ( $l['tech'] as $i => $t ) { $h .= '<div class="mxac-tc"><h4>' . ( $i + 1 ) . '. ' . esc_html( $t[0] ) . '</h4><p>' . esc_html( $t[1] ) . '</p>' . ( ! empty( $t[2] ) ? '<p class="tp">💡 ' . esc_html( $t[2] ) . '</p>' : '' ) . '</div>'; }
		}
		if ( ! empty( $l['ue'] ) ) { $h .= '<div class="mxac-ue"><b>🎯 Übung</b><br>' . esc_html( $l['ue'] ) . '</div>'; }
		$h .= '<form class="mxac-fe" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxacd_fertig"><input type="hidden" name="b" value="' . esc_attr( $b['slug'] ) . '"><input type="hidden" name="l" value="' . esc_attr( $l['id'] ) . '">' . wp_nonce_field( 'mxac', '_wpnonce', true, false )
			. '<button class="' . ( $ok ? 'und' : '' ) . '">' . ( $ok ? '✓ Abgeschlossen (zurücknehmen)' : '✓ Lektion abgeschlossen' ) . '</button></form></div></details>';
	}
	return $h . mxacd_achtung( $b );
}
function mxacd_achtung( $b ) {
	return ''; // Sicherheitshinweise kommen gebündelt in einen eigenen Reiter (später); die Texte bleiben in den Bereichsdateien unter 'achtung'
	if ( empty( $b['achtung'] ) ) { return ''; }
	$h = '<div class="mxac-ach"><b>⚠️ Worauf du achten solltest</b>';
	foreach ( (array) $b['achtung'] as $p ) { $h .= '<p>' . esc_html( $p ) . '</p>'; }
	return $h . '</div>';
}

// Kachel auf der Übersicht, auf dem Handy und in der App (nach dem Nachtlabor)
add_filter( 'mxco_tabs', function ( $t ) {
	if ( ! mxacd_sichtbar() ) { return $t; }
	$e = array( 'Academy', mxacd_url() ); $n = array(); $drin = false;
	foreach ( $t as $k => $x ) { $n[ $k ] = $x; if ( 'nachtlabor' === $k ) { $n['academy'] = $e; $drin = true; } }
	return $drin ? $n : $t + array( 'academy' => $e );
}, 25 );
add_filter( 'mxco_ansicht', function ( $x, $ans, $uid ) { return 'academy' === $ans && $uid && mxacd_sichtbar() ? mxacd_html( $uid ) : $x; }, 10, 3 );
