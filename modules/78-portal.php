<?php
/**
 * Mentor Portal: eigener, privater Bereich (nur Admin) mit Wissens-KI, Wandel, Klartraum-Unterricht und Uebungsreihen,
 * dazu der Kostenzaehler fuer die KI-Aufrufe (in US-Dollar).
 */
defined( 'ABSPATH' ) || exit;

// ---------------------------------------------------------------------------
// Zugang zum Mentor Portal: die Administratorin oder jede Person mit gekauftem Zugang.
// Der Kauf läuft so: Digistore24 (Produkt 575883) -> WooCommerce-Produkt 39562 -> Mitgliederbereich "Mentor Portal". (575635 ist das Gesprächspaket, siehe 121-gespraechspakete.php)
// Wer Zugang zu diesem Bereich hat (Kauf, Admin-Verwaltung unter Kurse -> Verwaltung -> Zugänge), sieht das ganze Mentor Portal.
// Erstattung, Rückbuchung und letzter bezahlter Tag nehmen den Zugang wieder weg (Modul Digistore24 Plus).
// ---------------------------------------------------------------------------
function mxp_produkt_woo() { return 39562; }
function mxp_produkt_digistore() { return '575883'; }
function mxp_bereich_id() { return (int) get_option( 'mxp_bereich', 0 ); }
// Die sechs Bereiche: Schlüssel => array( Name, Standard-Budget in US-Dollar pro Person und Monat bei Einzelkauf )
function mxp_bereiche() {
	return array(
		'wissen'    => array( 'Matrixxer AI Mind', 4.0 ),
		'wandel'    => array( 'Wandel mit Alma', 10.0 ),
		'klartraum' => array( 'Klartraum mit Luna', 5.0 ),
		'durchlauf' => array( 'Deep Dive', 10.0 ),
		'stress'    => array( 'Ruhepol', 2.0 ),
		'traumdeutung' => array( 'Traumdeutung', 3.0 ),
	);
}
// Schlüssel => ID des Mitgliederbereichs (Beitrag mx_bereich) je Einzelbereich
function mxp_bz_ids() { $o = get_option( 'mxp_bz', array() ); return is_array( $o ) ? $o : array(); }
// Noch nicht freigegebene Bereiche: alle Mentor-Portal-Bereiche ausser Ruhepol (Wissen, Wandel/Alma, Klartraum/Luna, Deep Dive, Traumdeutung, Academy). Nur die Leitung kommt hinein, bis die Freigabe da ist
// (Option mxp_frei_<bereich> = 1 oder ab 27.11.2026). Gilt für Kacheln und direkte Links, weil alle Prüfungen über mxp_hat_zugang laufen.
function mxp_gesperrt_keys() { return array_values( array_diff( array_keys( mxp_bereiche() ), array( 'stress' ) ) ); } // alles ausser Ruhepol
// FREIGABEN (seit 1.488.0): Nichts öffnet sich von selbst, kein Datum, kein Schalter. Offen für Käufer ist nur, was in dieser Liste steht.
// Die Liste wird ausschließlich im Code geändert, und nur nach ausdrücklicher schriftlicher Freigabe durch Nicki.
// Mögliche Einträge: 'portal' (Mentor Portal als Ganzes), 'wissen', 'wandel', 'klartraum', 'durchlauf', 'traumdeutung', 'analyse'. Die Academy gehört nicht zum Mentor Portal (frei im BaseCamp). Ruhepol ('stress') ist schon offen.
// 24.11.2026: Nicki hat schriftlich freigegeben: Wer das Mentor Portal kauft, bekommt sofort alle vorhandenen Bereiche.
function mxp_freigaben() { return array( 'portal', 'wissen', 'wandel', 'klartraum', 'durchlauf', 'traumdeutung', 'analyse' ); }
// ÖFFNET BALD (seit 1.762.0): Astralreisen mit Luna, Dissoziation und Erwachen (Cognitus) sind für alle Käufer wieder zu. Nur die Leitung kommt hinein.
// Wieder öffnen: den Schlüssel aus dieser Liste nehmen, und nur nach ausdrücklicher Freigabe durch Nicki. Die Admin-Vorschau „als Mitglied ansehen“ zeigt auch hier die Sicht ohne Zugang.
function mxp_bald_keys() { return array( 'astral', 'dissoziation', 'erwachen' ); }
function mxp_bald( $key ) {
	if ( ! in_array( (string) $key, mxp_bald_keys(), true ) ) { return false; }
	if ( ! current_user_can( 'manage_options' ) ) { return true; }
	return function_exists( 'mxu_vorschau_aus' ) && mxu_vorschau_aus( get_current_user_id() );
}
function mxp_ist_frei( $key ) {
	if ( ! in_array( $key, mxp_gesperrt_keys(), true ) ) { return true; }
	return in_array( $key, mxp_freigaben(), true );
}
// Die Bereiche für das Aufklapp-Menü am Knopf „Mentor Portal“ (nur für die Leitung)
// Menü nach Zugang gefiltert: Käufer sehen nur, was für sie offen ist (Admin alles)
function mxp_menue() {
	$map = array( 'Wandel mit Alma' => 'wandel', 'Klartraum mit Luna' => 'klartraum', 'Matrixxer AI Mind' => 'wissen', 'Deep Dive' => 'durchlauf', 'Traumdeutung mit Luna' => 'traumdeutung', 'Meine Analyse mit Alma' => 'analyse' );
	$adm = current_user_can( 'manage_options' ); $o = array(); $bm = array( 'Astralreisen mit Luna' => 'astral', 'Dissoziation' => 'dissoziation', 'Erwachen mit Cognitus' => 'erwachen' );
	foreach ( mxp_menue_roh() as $m ) {
		if ( isset( $bm[ $m[1] ] ) && mxp_bald( $bm[ $m[1] ] ) ) { continue; }
		if ( ! $adm ) {
			if ( isset( $map[ $m[1] ] ) && ! mxp_hat_zugang( $map[ $m[1] ] ) ) { continue; }
			if ( 'Meine Analyse mit Alma' === $m[1] && ( ! function_exists( 'mxan_zugang' ) || ! mxan_zugang() ) ) { continue; }
		}
		$o[] = $m;
	}
	return $o;
}
// Eigene Leiste im Mentor Portal (seit 1.553.5): ersetzt die BaseCamp-Leiste, dazu der Knopf „BaseCamp“
function mxp_im_portal( $aktiv = '' ) {
	return is_user_logged_in() && ( current_user_can( 'manage_options' ) || mxp_ok() ) && ( in_array( (string) $aktiv, mxp_ansichten(), true ) );
}
function mxp_leiste_html() {
	$q = $_GET; unset( $q['tab'], $q['teil'] ); $on = -1; $best = -1; $it = mxp_menue();
	foreach ( $it as $i => $m ) {
		$qs = array(); parse_str( (string) wp_parse_url( $m[3], PHP_URL_QUERY ), $qs ); unset( $qs['tab'], $qs['teil'] );
		$tr = 0; foreach ( $qs as $k => $v ) { if ( isset( $q[ $k ] ) && (string) $q[ $k ] === (string) $v ) { $tr++; } else { $tr = -99; break; } }
		if ( $tr > $best ) { $best = $tr; $on = $i; }
	}
	$kurz = array( 'Wandel mit Alma' => 'Alma', 'Klartraum mit Luna' => 'Luna', 'Meine Analyse mit Alma' => 'Analyse' );
	$svg = array( 'Wandel mit Alma' => 'wandel', 'Klartraum mit Luna' => 'klartraum', 'Matrixxer AI Mind' => 'wissen', 'Deep Dive' => 'durchlauf', 'Astralreisen' => 'astral', 'Astralreisen mit Luna' => 'astral', 'Dissoziation' => 'dissoziation', 'Erwachen mit Cognitus' => 'dissoziation' );
	// BaseCamp-Bereiche für das Aufklapp-Fenster (wie beim Knopf „Mentor Portal“ im BaseCamp)
	$bc = array( array( '🏕️', 'BaseCamp-Startseite', 'Alle Bereiche auf einen Blick', mxco_url() ) );
	if ( function_exists( 'mxdl_url' ) ) { $bc[] = array( '☑️', 'Mein Tag', 'Aufgaben und Einträge von heute', mxdl_url() ); }
	$bc[] = array( '🔬', 'Labor', 'Selbsterkenntnis, Nachtlabor, Logbuch', mxco_url( array( 'labor' => 1 ) ) );
	if ( function_exists( 'mxa_tab_icons' ) && function_exists( 'mxco_tabs_liste' ) ) {
		$ik = mxa_tab_icons(); $nm = array( 'woche' => '52 Wochen', 'programm' => '52 Wochen', 'atmen' => 'Relax', 'academy' => 'Atlas', 'lesen' => 'Talk', 'bereich' => 'Fortschritt', 'einstellungen' => 'Konto' ); $gez = array();
		foreach ( mxco_tabs_liste() as $k => $x ) {
			if ( in_array( $k, array( 'portal', 'beobachter', 'nachtlabor', 'privat', 'tag', 'zaehler', 'flux' ), true ) ) { continue; }
			$n = $nm[ $k ] ?? $x[0]; if ( isset( $gez[ $n ] ) ) { continue; } $gez[ $n ] = 1;
			$bc[] = array( $ik[ $k ][0] ?? '✦', $n, $ik[ $k ][1] ?? '', $x[1] );
		}
	}
	$h = '<style>.mxpl{display:flex;gap:4px;margin:0 0 14px;padding:12px 10px 10px;border-radius:22px;background:linear-gradient(160deg,#2c1a78,#120a3a);border:1.5px solid rgba(167,139,250,.75);box-shadow:0 6px 20px rgba(30,16,90,.3);overflow-x:auto;scrollbar-width:none;-webkit-overflow-scrolling:touch}.mxpl::-webkit-scrollbar{display:none}.mxpl a{flex:1 0 66px;display:flex;flex-direction:column;align-items:center;gap:6px;color:#fff!important;text-decoration:none!important;font-size:11px;font-weight:800;line-height:1.2;text-align:center;min-width:0}.mxpl a i{display:grid;place-items:center;width:50px;height:50px;border-radius:50%;font-style:normal;font-size:22px;line-height:1;background:linear-gradient(135deg,#3f2f96,#17103f);border:1px solid rgba(255,255,255,.25);box-shadow:0 4px 12px rgba(30,16,90,.28);transition:transform .15s;overflow:hidden}.mxpl a:hover i{transform:translateY(-2px)}.mxpl a i svg{width:auto;height:40px;display:block}.mxpl a.on i{box-shadow:0 0 0 3px #fff,0 0 0 6px #f0c862,0 4px 12px rgba(30,16,90,.28)}.mxpl a.bc i{background:radial-gradient(circle at 35% 30%,#fff3c6,#f0c862 45%,#a8741a)}.mxpl a.zk i{background:linear-gradient(135deg,#0e9aa7,#1c5e8a);font-size:28px;font-weight:800}.mxpl a.sn i{background:radial-gradient(circle at 35% 30%,#fff3c6,#f0c862 45%,#d9a32a)}body:has(.mxpl) .mxsb{display:none!important}#mxbc-ov{position:fixed;inset:0;z-index:99999;background:rgba(5,3,15,.78);display:flex;align-items:center;justify-content:center;padding:16px}#mxbc-ov[hidden]{display:none!important}.mxbc-c{position:relative;width:100%;max-width:560px;max-height:88vh;overflow:auto;box-sizing:border-box;padding:18px 16px 16px;border-radius:22px;border:1.5px solid #f0c862;background:#120d33;color:#fff}.mxbc-c h3{margin:0 0 12px;font-size:1.3rem;color:#fff}.mxbc-x,.mxbc-x:hover,.mxbc-x:focus{position:absolute;top:10px;right:10px;width:36px!important;height:36px;padding:0;border-radius:50%!important;border:1px solid rgba(255,255,255,.3)!important;background:rgba(255,255,255,.08)!important;color:#fff!important;font-size:16px;cursor:pointer}.mxbc-g{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}.mxbc-g a:first-child{grid-column:1/-1}.mxbc-t{display:flex;align-items:center;gap:10px;min-height:58px;padding:8px 12px;box-sizing:border-box;border-radius:14px;border:1.5px solid rgba(240,200,98,.55);background:rgba(255,255,255,.06);color:#fff!important;text-decoration:none!important}.mxbc-t i{font-style:normal;font-size:22px}.mxbc-t span{display:flex;flex-direction:column;gap:1px;min-width:0}.mxbc-t b{font-size:.95rem;line-height:1.2}.mxbc-t small{font-size:.74rem;line-height:1.2;color:#e3defa}@media(max-width:480px){.mxbc-g{grid-template-columns:minmax(0,1fr)}}</style><nav class="mxpl" aria-label="Mentor Portal"><a class="bc" href="' . esc_url( mxco_url() ) . '" data-mbc="1"><i aria-hidden="true">🏕️</i>BaseCamp</a>'
		. '<a class="zk" href="#" data-mxzk="1" role="button"><i aria-hidden="true">+</i>Zähler</a>'
		. ( function_exists( 'mxqe_css' ) ? '<a class="sn" href="#" data-mxqe="1" role="button" title="Schnelleintrag: jetzt eintragen, später vervollständigen"><i aria-hidden="true"><svg viewBox="0 0 24 24" width="26" height="26" focusable="false"><path d="M13.6 1.5 4 13.8h6.1L8.9 22.5 19.5 9.6h-6.4z" fill="#241800"/></svg></i>Schnell</a>' : '' );
	foreach ( $it as $i => $m ) { $ik = isset( $svg[ $m[1] ] ) ? mxp_tor_svg( $svg[ $m[1] ] ) : $m[0]; $h .= '<a' . ( $i === $on && $best > 0 ? ' class="on" aria-current="page"' : '' ) . ' href="' . esc_url( $m[3] ) . '"><i aria-hidden="true">' . $ik . '</i>' . esc_html( $kurz[ $m[1] ] ?? $m[1] ) . '</a>'; }
	$h .= '</nav><div id="mxbc-ov" hidden><div class="mxbc-c" role="dialog" aria-label="BaseCamp"><button type="button" class="mxbc-x" aria-label="Schließen">&#10005;</button><h3>🏕️ BaseCamp</h3><div class="mxbc-g">';
	foreach ( $bc as $x ) { $h .= '<a class="mxbc-t" href="' . esc_url( $x[3] ) . '"><i>' . $x[0] . '</i><span><b>' . esc_html( $x[1] ) . '</b><small>' . esc_html( $x[2] ) . '</small></span></a>'; }
	return $h . '</div></div></div><script>(function(){if(window.mxbcInit)return;window.mxbcInit=1;window.addEventListener("keydown",function(e){if(e.key==="Escape"){var o=document.getElementById("mxbc-ov");if(o)o.hidden=true}});window.addEventListener("click",function(e){var ov=document.getElementById("mxbc-ov");if(!ov||!e.target.closest)return;var a=e.target.closest("a[data-mbc]");if(a){e.preventDefault();e.stopPropagation();if(ov.parentNode!==document.body)document.body.appendChild(ov);ov.hidden=false;return}if(!ov.hidden&&(e.target===ov||e.target.closest(".mxbc-x")))ov.hidden=true},true)})();</script>';
}
function mxp_menue_roh() {
	$o = array( array( '🧭', 'Übersicht', 'Alle Portale auf einen Blick', mxp_url( 'uebung' ) ), array( '🦋', 'Wandel mit Alma', 'Gespräche, tragende Sätze, Entwicklung', mxp_url( 'transformation' ) ), array( '🌌', 'Klartraum mit Luna', 'Klartraum-Begleitung', mxp_url( 'klartraum' ) ), array( '🧠', 'Matrixxer AI Mind', 'Fragen an das Matrixxer-Wissen', mxp_url( 'wissen' ) ) );
	if ( function_exists( 'mxbo_url' ) ) { $o[] = array( '🤿', 'Deep Dive', 'Alma führt dich durch 5 Stationen', mxp_teil_url( 'deepdive' ) ); }
	if ( function_exists( 'mxkt_url' ) ) { $o[] = array( '🔮', 'Traumdeutung mit Luna', 'Träume deuten lassen', mxkt_url( array( 'v' => 'deutung' ) ) ); }
	$o[] = array( '📈', 'Meine Analyse mit Alma', 'Auswertung mit Alma', mxp_url( 'analyse' ) );
	$o[] = array( '🚀', 'Astralreisen mit Luna', 'Übungsreihe', mxco_url( array( 'ansicht' => 'uebung', 'reihe' => 'astral' ) ) );
	$o[] = array( '🌀', 'Dissoziation', 'Die Übungsreihe', mxco_url( array( 'ansicht' => 'uebung', 'reihe' => 'dissoziation' ) ) );
	$o[] = array( '🌅', 'Erwachen mit Cognitus', 'Sich selbst verlernen', mxco_url( array( 'ansicht' => 'uebung', 'reihe' => 'dissoziation', 'sv' => 1 ) ) );
	if ( function_exists( 'mxst_url' ) ) { $o[] = array( '🧘', 'Ruhepol', 'Nervensystem beruhigen', mxst_url() ); }
	return $o;
}
// Zugang: Admin, Paket (alle Bereiche) oder der einzeln gekaufte Bereich. $key leer = irgendein Bereich.
function mxp_hat_zugang( $key = '', $uid = 0 ) {
	static $c = array();
	if ( is_int( $key ) ) { $uid = $key; $key = ''; }
	$key = (string) $key; $uid = (int) ( $uid ?: get_current_user_id() );
	if ( $uid < 1 ) { return false; }
	$ck = $uid . '|' . $key; if ( isset( $c[ $ck ] ) ) { return $c[ $ck ]; }
	$ok = user_can( $uid, 'manage_options' );
	if ( ! $ok && '' !== $key && ! mxp_ist_frei( $key ) ) { return $c[ $ck ] = false; }
	if ( ! $ok && '' === $key && ! in_array( 'portal', mxp_freigaben(), true ) ) { return $c[ $ck ] = false; } // das Mentor Portal selbst ist zu, bis es freigegeben ist
	if ( ! $ok && function_exists( 'mxk_has_access' ) ) {
		$b = mxp_bereich_id(); $ok = $b > 0 && mxk_has_access( $b, $uid );
		if ( ! $ok ) {
			$ids = mxp_bz_ids(); $keys = '' === $key ? array_values( array_filter( array_keys( mxp_bereiche() ), 'mxp_ist_frei' ) ) : array( $key );
			foreach ( $keys as $k ) { $id = (int) ( $ids[ $k ] ?? 0 ); if ( $id > 0 && mxk_has_access( $id, $uid ) ) { $ok = true; break; } }
		}
	}
	return $c[ $ck ] = (bool) $ok;
}
// Hat die Person das ganze Paket (oder ist Admin)?
function mxp_hat_paket( $uid = 0 ) {
	$uid = (int) ( $uid ?: get_current_user_id() ); if ( $uid < 1 ) { return false; }
	if ( user_can( $uid, 'manage_options' ) ) { return true; }
	$b = mxp_bereich_id(); return $b > 0 && function_exists( 'mxk_has_access' ) && mxk_has_access( $b, $uid );
}
function mxp_ok() { return is_user_logged_in() && mxp_hat_zugang(); }
function mxp_ansichten() { return array( 'uebung', 'transformation', 'klartraum', 'wissen', 'analyse' ); }

// Einmalig einrichten: Mitgliederbereich anlegen, Produkt 38790 zuordnen, Digistore24-Zuordnung eintragen, bereits bezahlte Bestellungen freischalten
add_action( 'wp_loaded', function () {
	if ( '1' === (string) get_option( 'mxp_zugang_ver', '' ) || ! post_type_exists( 'mx_bereich' ) || ! function_exists( 'mxk_order_paid' ) ) { return; }
	$id = mxp_bereich_id();
	if ( ! $id || 'mx_bereich' !== get_post_type( $id ) ) {
		$link = function_exists( 'mxco_url' ) ? mxco_url( array( 'ansicht' => 'uebung' ) ) : home_url( '/community/' );
		$id = wp_insert_post( array(
			'post_type' => 'mx_bereich', 'post_status' => 'publish', 'post_title' => 'Matrixxer Portal', 'post_name' => 'matrixxer-portal',
			'post_content' => '<p>Dein Zugang zum Mentor Portal ist aktiv.</p><p><a class="mxk-btn" href="' . esc_url( $link ) . '">Zum Mentor Portal</a></p>',
		), true );
		if ( is_wp_error( $id ) || ! $id ) { return; }
		update_option( 'mxp_bereich', (int) $id, false );
	}
	$id = (int) $id;
	$map = (array) get_option( 'mxk_produkte', array() );
	if ( empty( $map[ mxp_produkt_woo() ] ) ) { $map[ mxp_produkt_woo() ] = array( $id ); update_option( 'mxk_produkte', $map, false ); }
	$ds = get_option( 'mxds_map', array() ); $ds = is_array( $ds ) ? $ds : array();
	if ( empty( $ds[ mxp_produkt_digistore() ] ) ) { $ds[ mxp_produkt_digistore() ] = mxp_produkt_woo(); update_option( 'mxds_map', $ds, false ); }
	if ( function_exists( 'wc_get_orders' ) ) {
		// Nur Bestellungen mit dem Mentor-Portal-Produkt (andere Zugänge bleiben unberührt)
		try {
			foreach ( wc_get_orders( array( 'type' => 'shop_order', 'status' => array( 'completed', 'processing' ), 'limit' => 200, 'orderby' => 'date', 'order' => 'DESC' ) ) as $o ) {
				if ( ! $o instanceof WC_Order ) { continue; }
				foreach ( $o->get_items() as $it ) { if ( (int) $it->get_product_id() === mxp_produkt_woo() ) { mxk_order_paid( $o ); break; } }
			}
		} catch ( \Throwable $e ) { unset( $e ); }
	}
	update_option( 'mxp_zugang_ver', '1', false );
}, 30 );
// Einmalige Umstellung auf die neuen Nummern (Mentor Portal: Digistore 575883 / WooCommerce 39562, Gesprächspaket: Digistore 575635): Zuordnung korrigieren, bisherige Käufer behalten ihren Zugang
add_action( 'wp_loaded', function () {
	if ( '1' === (string) get_option( 'mxp_zugang_ver3', '' ) || ! post_type_exists( 'mx_bereich' ) || ! function_exists( 'mxk_order_paid' ) ) { return; }
	$id = (int) mxp_bereich_id(); if ( ! $id ) { return; }
	$map = (array) get_option( 'mxk_produkte', array() );
	if ( array( $id ) !== array_map( 'intval', (array) ( $map[ mxp_produkt_woo() ] ?? array() ) ) ) { $map[ mxp_produkt_woo() ] = array( $id ); update_option( 'mxk_produkte', $map, false ); }
	$ds = get_option( 'mxds_map', array() ); $ds = is_array( $ds ) ? $ds : array();
	if ( isset( $ds['575635'] ) ) { unset( $ds['575635'] ); } // 575635 ist jetzt das Gesprächspaket und öffnet keinen Bereich
	$ds[ mxp_produkt_digistore() ] = mxp_produkt_woo(); update_option( 'mxds_map', $ds, false );
	update_option( 'mxp_zugang_ver3', '1', false );
}, 31 );
// Einmalig (1.552.5): Ruhepol = Digistore 575545 / WooCommerce 39514; WooCommerce 39504 ist jetzt das Gesprächspaket und öffnet keinen Bereich mehr (war Deep Dive)
add_action( 'wp_loaded', function () {
	if ( '1' === (string) get_option( 'mxp_zugang_ver4', '' ) || ! post_type_exists( 'mx_bereich' ) ) { return; }
	$ids = mxp_bz_ids(); $map = (array) get_option( 'mxk_produkte', array() ); $zp = get_option( 'mxp_bzprod', array() ); $zp = is_array( $zp ) ? $zp : array();
	foreach ( $zp as $k => $v ) {
		if ( (int) ( $v['woo'] ?? 0 ) === 39504 ) { $zp[ $k ]['woo'] = 0; }
	}
	unset( $map[39504] );
	$rid = (int) ( $ids['stress'] ?? 0 );
	if ( $rid > 0 ) {
		$alt = (int) ( $zp['stress']['woo'] ?? 0 );
		if ( $alt && 39514 !== $alt && isset( $map[ $alt ] ) && array( $rid ) === array_map( 'intval', (array) $map[ $alt ] ) ) { unset( $map[ $alt ] ); }
		$map[39514] = array( $rid ); $zp['stress'] = array( 'woo' => 39514, 'ds' => '' );
	}
	update_option( 'mxk_produkte', $map, false ); update_option( 'mxp_bzprod', $zp, false );
	$ds = get_option( 'mxds_map', array() ); $ds = is_array( $ds ) ? $ds : array(); $ds['575545'] = 39514; update_option( 'mxds_map', $ds, false );
	update_option( 'mxp_zugang_ver4', '1', false );
}, 32 );
// "Öffnen" in Mein Konto → Meine Zugänge führt direkt ins Mentor Portal bzw. in den gekauften Bereich (statt über die Zwischenseite)
add_action( 'template_redirect', function () {
	if ( ! is_user_logged_in() || ! is_singular( 'mx_bereich' ) || isset( $_GET['preview'] ) || ! function_exists( 'mxk_has_access' ) ) { return; }
	$id = (int) get_queried_object_id(); if ( ! $id || ! mxk_has_access( $id ) ) { return; }
	$ziel = '';
	if ( $id === mxp_bereich_id() ) { $ziel = mxp_url(); }
	else {
		$an = array( 'wissen' => 'wissen', 'wandel' => 'transformation', 'klartraum' => 'klartraum' );
		foreach ( mxp_bz_ids() as $k => $bid ) { if ( (int) $bid === $id && isset( $an[ $k ] ) ) { $ziel = mxp_url( $an[ $k ] ); break; } }
	}
	if ( '' !== $ziel ) { wp_safe_redirect( $ziel ); exit; }
}, 2 );
// Einmalige Korrektur: Produkt 38790 muss genau den Bereich "Mentor Portal" öffnen (nicht einen älteren Bereich wie "Astralreisen Intensiv")
function mxp_zuordnung_reparieren() {
	if ( '1' === (string) get_option( 'mxp_zugang_ver2', '' ) || ! post_type_exists( 'mx_bereich' ) || ! function_exists( 'mxk_order_paid' ) ) { return; }
	$id = mxp_bereich_id();
	if ( ! $id || 'mx_bereich' !== get_post_type( $id ) || 'Matrixxer Portal' !== get_the_title( $id ) ) {
		$vor = get_posts( array( 'post_type' => 'mx_bereich', 'post_status' => 'publish', 'title' => 'Mentor Portal', 'numberposts' => 1, 'fields' => 'ids' ) );
		if ( $vor ) { $id = (int) $vor[0]; } else {
			$link = function_exists( 'mxco_url' ) ? mxco_url( array( 'ansicht' => 'uebung' ) ) : home_url( '/community/' );
			$id = wp_insert_post( array( 'post_type' => 'mx_bereich', 'post_status' => 'publish', 'post_title' => 'Matrixxer Portal', 'post_name' => 'matrixxer-portal',
				'post_content' => '<p>Dein Zugang zum Mentor Portal ist aktiv.</p><p><a class="mxk-btn" href="' . esc_url( $link ) . '">Zum Mentor Portal</a></p>' ), true );
			if ( is_wp_error( $id ) || ! $id ) { return; }
		}
		update_option( 'mxp_bereich', (int) $id, false ); update_option( 'mxp_hat_cache_reset', time(), false );
	}
	$id = (int) $id; $map = (array) get_option( 'mxk_produkte', array() );
	if ( array( $id ) !== array_map( 'intval', (array) ( $map[ mxp_produkt_woo() ] ?? array() ) ) ) { $map[ mxp_produkt_woo() ] = array( $id ); update_option( 'mxk_produkte', $map, false ); }
	if ( function_exists( 'wc_get_orders' ) ) {
		try {
			foreach ( wc_get_orders( array( 'type' => 'shop_order', 'status' => array( 'completed', 'processing' ), 'limit' => 200, 'orderby' => 'date', 'order' => 'DESC' ) ) as $o ) {
				if ( ! $o instanceof WC_Order ) { continue; }
				foreach ( $o->get_items() as $it ) { if ( (int) $it->get_product_id() === mxp_produkt_woo() ) { mxk_order_paid( $o ); break; } }
			}
		} catch ( \Throwable $e ) { unset( $e ); }
	}
	update_option( 'mxp_zugang_ver2', '1', false );
}
add_action( 'wp_loaded', 'mxp_zuordnung_reparieren', 33 );
// Einzelbereiche als Mitgliederbereiche anlegen (einmalig je Bereich); Zuordnung zu Produkten steht im Kosten-Bereich
function mxp_bz_sichern() {
	if ( ! post_type_exists( 'mx_bereich' ) ) { return; }
	$ids = mxp_bz_ids(); $neu = false;
	foreach ( mxp_bereiche() as $k => $b ) {
		$id = (int) ( $ids[ $k ] ?? 0 ); if ( $id > 0 && 'mx_bereich' === get_post_type( $id ) ) { continue; }
		$link = function_exists( 'mxco_url' ) ? mxco_url( array( 'ansicht' => 'uebung' ) ) : home_url( '/community/' );
		$n = wp_insert_post( array( 'post_type' => 'mx_bereich', 'post_status' => 'publish', 'post_title' => 'Portal: ' . $b[0], 'post_name' => 'portal-' . $k,
			'post_content' => '<p>Dein Zugang zu ' . esc_html( $b[0] ) . ' ist aktiv.</p><p><a class="mxk-btn" href="' . esc_url( $link ) . '">Zum Mentor Portal</a></p>' ), true );
		if ( ! is_wp_error( $n ) && $n ) { $ids[ $k ] = (int) $n; $neu = true; }
	}
	if ( $neu ) { update_option( 'mxp_bz', $ids, false ); }
	return $ids;
}
add_action( 'wp_loaded', 'mxp_bz_sichern', 31 );
// Digistore24: ein Produkt (575883) mit mehreren Zahlungsplänen. Die Zahlungsplan-Nr. (payplan_id) sagt, was gekauft wurde.
function mxp_plaene() {
	$o = get_option( 'mxp_plan', null );
	if ( ! is_array( $o ) ) { return array( 'paket' => '1554612', 'wissen' => '1189206', 'durchlauf' => '1556386', 'wandel' => '1554617', 'klartraum' => '1554628', 'stress' => '1554630', 'academy' => '1554615' ); }
	return $o;
}
// Gibt die WooCommerce-Produkt-Nr. zurück, null = kein Mentor-Portal-Produkt (normale Zuordnung gilt), 0 = Mentor-Portal-Produkt, aber unbekannter Zahlungsplan
function mxp_plan_woo( $ds_produkt, $plan ) {
	if ( (string) $ds_produkt !== mxp_produkt_digistore() ) { return null; }
	$plan = preg_replace( '/\D/', '', (string) $plan );
	// Schickt Digistore keine Zahlungsplan-Nr. mit, gilt im Modus "nur Gesamtpaket verkaufen" jeder Kauf dieses Produkts als Paket
	if ( '' === $plan && mxp_nur_paket() ) { return mxp_produkt_woo(); }
	$k = '' === $plan ? false : array_search( $plan, array_map( 'strval', mxp_plaene() ), true );
	// Im Modus "nur Gesamtpaket" öffnet jeder Kauf dieses Produkts alles, egal welche Zahlungsplan-Nr. Digistore mitschickt
	if ( false === $k && mxp_nur_paket() ) { return mxp_produkt_woo(); }
	if ( false === $k ) {
		$l = get_option( 'mxp_plan_unbekannt', array() ); $l = is_array( $l ) ? $l : array(); array_unshift( $l, wp_date( 'j.n. H:i' ) . ' · Plan ' . ( '' === $plan ? 'leer' : $plan ) ); update_option( 'mxp_plan_unbekannt', array_slice( $l, 0, 10 ), false );
		return 0;
	}
	if ( 'paket' === $k || 'paket_reg' === $k ) { return mxp_produkt_woo(); }
	$z = get_option( 'mxp_bzprod', array() ); return (int) ( is_array( $z ) ? ( $z[ $k ]['woo'] ?? 0 ) : 0 );
}
function mxp_nur_paket() { return '0' !== (string) get_option( 'mxp_nur_paket', '1' ); }
// Einführungspreis mit begrenzten Plätzen: Plan 'paket' = Einführungsplan, 'paket_reg' = regulärer Paketpreis (öffnet ebenfalls alles)
function mxp_fr_max() { return max( 0, (int) get_option( 'mxp_fr_max', 10 ) ); }
function mxp_fr_markieren( $order, $plan ) {
	$plan = preg_replace( '/\D/', '', (string) $plan ); $pl = mxp_plaene();
	if ( '' === $plan ) {
		// Ohne Zahlungsplan-Nr. (Modus "nur Gesamtpaket"): Paket-Bestellung zählt als Einführungsplatz, solange welche frei sind
		if ( ! mxp_nur_paket() || mxp_fr_frei() < 1 ) { return; }
		$ist = false; foreach ( $order->get_items() as $it ) { if ( (int) $it->get_product_id() === mxp_produkt_woo() ) { $ist = true; break; } }
		if ( ! $ist ) { return; }
	} elseif ( empty( $pl['paket'] ) || (string) $pl['paket'] !== $plan ) { return; }
	$order->update_meta_data( '_mxp_fr', 1 ); $order->save();
	mxp_fr_voll_mail();
}
// Seit 1.741.0: E-Mail an Nicki, sobald alle Einführungsplätze vergeben sind (nur einmal; wird wieder scharf, falls Plätze frei werden)
function mxp_fr_voll_mail() {
	if ( mxp_fr_max() < 1 ) { return; }
	if ( mxp_fr_frei() > 0 ) { delete_option( 'mxp_fr_mail' ); return; }
	if ( get_option( 'mxp_fr_mail' ) ) { return; }
	update_option( 'mxp_fr_mail', time(), false );
	$an = function_exists( 'mxsp_empfaenger' ) ? mxsp_empfaenger() : get_option( 'admin_email' );
	wp_mail( $an, 'Alle ' . mxp_fr_max() . ' Einführungsplätze sind vergeben', "Gerade wurde der letzte Einführungsplatz für das Matrixxer Mentor Portal belegt.\n\nAb jetzt gilt der aktuelle Preis. Unter Admin → Mentor Portal kannst du die Zahl der Plätze ändern oder den Preis anpassen.\n\nProduktseite: " . home_url( '/produkt/matrixxer-mentor-portal/' ) );
}
// Belegte Einführungsplätze: Bestellungen mit Einführungsplan, außer erstattet, zurückgebucht oder fehlgeschlagen (gekündigte zählen weiter)
function mxp_fr_belegt() {
	if ( ! function_exists( 'wc_get_orders' ) ) { return 0; }
	$ids = wc_get_orders( array( 'meta_key' => '_mxp_fr', 'meta_value' => '1', 'status' => array( 'completed', 'processing', 'on-hold', 'pending', 'cancelled' ), 'limit' => -1, 'return' => 'ids' ) );
	return is_array( $ids ) ? count( $ids ) : 0;
}
function mxp_fr_frei() { return max( 0, mxp_fr_max() - mxp_fr_belegt() ); }
function mxp_fr_html( $a = array() ) {
	$max = mxp_fr_max(); if ( $max < 1 ) { return ''; }
	$a = shortcode_atts( array( 'preis' => '39 €', 'spaeter' => '', 'design' => '' ), (array) $a ); $frei = mxp_fr_frei();
	$dunkel = ( 'dunkel' === (string) $a['design'] );
	$st = $dunkel
		? 'margin:8px 0 0;padding:0;text-align:center;color:#fff;line-height:1.35'
		: 'margin:10px 0;padding:12px 14px;border-radius:14px;text-align:center;border:1px solid #b9a6f5;background:#f3f0ff;color:#2b1b6e';
	$sp = '' !== trim( (string) $a['spaeter'] ) ? ' Später ' . esc_html( $a['spaeter'] ) . ' im Monat.' : '';
	if ( $frei > 0 ) {
		$zahl = $dunkel
			? '<span style="display:block;font-size:15px;font-weight:700;color:#e0b85a">Noch ' . (int) $frei . ' von ' . (int) $max . ' Plätzen frei</span>'
			: 'Noch <b>' . (int) $frei . ' von ' . (int) $max . '</b> Plätzen frei.';
		if ( $dunkel ) { return '<div class="mxp-fr" style="' . $st . '">' . $zahl . '</div>'; }
		return '<div class="mxp-fr" style="' . $st . '"><b>Einführungspreis ' . esc_html( $a['preis'] ) . ' im Monat</b><br>' . $zahl . ' Wer jetzt dabei ist, behält diesen Preis für immer.' . $sp . '</div>';
	}
	return '<div class="mxp-fr" style="' . $st . '"><b>Die ersten ' . (int) $max . ' Einführungsplätze sind vergeben.</b><br>Wer jetzt einsteigt, zahlt den aktuellen Preis.' . $sp . '</div>';
}
add_shortcode( 'matrixxer_plaetze', 'mxp_fr_html' );
// Für jeden Einzelbereich ein verstecktes WooCommerce-Produkt anlegen (damit die Bestellung entsteht und der Zugang vergeben wird)
function mxp_woo_sichern() {
	if ( ! class_exists( 'WC_Product_Simple' ) || '1' === (string) get_option( 'mxp_woo_ver', '' ) ) { return; }
	$ids = mxp_bz_sichern(); $ids = is_array( $ids ) ? $ids : mxp_bz_ids(); if ( count( $ids ) < count( mxp_bereiche() ) ) { return; }
	$preis = array( 'wissen' => '27.90', 'wandel' => '24.90', 'klartraum' => '24.90', 'durchlauf' => '21.90', 'stress' => '9.90', 'academy' => '9.90' );
	$z = get_option( 'mxp_bzprod', array() ); $z = is_array( $z ) ? $z : array(); $map = (array) get_option( 'mxk_produkte', array() );
	foreach ( mxp_bereiche() as $k => $b ) {
		$w = (int) ( $z[ $k ]['woo'] ?? 0 );
		if ( ! $w || ! wc_get_product( $w ) ) {
			try { $pr = new WC_Product_Simple(); $pr->set_name( 'Matrixxer Portal: ' . $b[0] ); $pr->set_status( 'private' ); $pr->set_virtual( true ); $pr->set_catalog_visibility( 'hidden' ); $pr->set_regular_price( $preis[ $k ] ?? '0' ); $w = (int) $pr->save(); } catch ( \Throwable $e ) { $w = 0; }
		}
		if ( $w > 0 ) { $z[ $k ] = array( 'woo' => $w, 'ds' => '' ); if ( empty( $map[ $w ] ) ) { $map[ $w ] = array( (int) $ids[ $k ] ); } }
	}
	update_option( 'mxp_bzprod', $z, false ); update_option( 'mxk_produkte', $map, false ); update_option( 'mxp_woo_ver', '1', false );
}
add_action( 'wp_loaded', 'mxp_woo_sichern', 32 );
function mxp_url( $a = 'uebung' ) { return mxco_url( array( 'ansicht' => $a ) ); }

// ---------------------------------------------------------------------------
// Kostenzaehler
// ---------------------------------------------------------------------------
function mxp_tags() { return array( 'wissen' => 'Wissens-KI', 'wandel' => 'Wandel', 'klartraum' => 'Klartraum mit Luna', 'analyse' => 'Meine Analyse (Mentor Portal)', 'trigger' => 'Trigger-Vorschläge (alle Nutzer)', 'admin' => 'Admin-Helfer', 'stress' => 'Ruhepol', 'durchlauf' => 'Deep Dive (Beobachter)', 'traumdeutung' => 'Traumdeutung', 'aspekte' => 'Aspekte-Helfer (Beobachter)', 'lebensmittel' => 'Lebensmittel-Nährwerte (Logbuch, alle Nutzer)', 'tippfeld' => 'Getippte Gefühle und Beschwerden einsortieren (alle Nutzer)', 'keintrag' => 'KI-Eintrag: Alles eintragen (Mein Tag)' ); }
function mxp_preise() {
	// US-Dollar pro 1 Million Tokens (Claude Sonnet 5): Eingabe, Ausgabe, Cache lesen, Cache schreiben
	return apply_filters( 'mxp_preise', array( 'in' => 2.0, 'out' => 10.0, 'cread' => 0.2, 'cwrite' => 2.5 ) );
}
function mxp_kosten_log( $tag, $u ) {
	$tag = sanitize_key( $tag ); if ( '' === $tag ) { $tag = 'wissen'; }
	$d = array( (int) ( $u['input_tokens'] ?? 0 ), (int) ( $u['output_tokens'] ?? 0 ), (int) ( $u['cache_read_input_tokens'] ?? 0 ), (int) ( $u['cache_creation_input_tokens'] ?? 0 ) );
	$o = get_option( 'mxp_kosten', array() ); if ( ! is_array( $o ) ) { $o = array(); }
	$m = wp_date( 'Y-m' );
	foreach ( array( 'gesamt', $m ) as $z ) {
		$x = isset( $o[ $z ][ $tag ] ) ? $o[ $z ][ $tag ] : array( 0, 0, 0, 0, 0 );
		foreach ( $d as $i => $v ) { $x[ $i ] += $v; }
		$x[4] += 1; $o[ $z ][ $tag ] = $x;
	}
	if ( ! isset( $o['seit'] ) ) { $o['seit'] = wp_date( 'Y-m-d' ); }
	update_option( 'mxp_kosten', $o, false );
	mxp_guth_pruefen();
	if ( function_exists( 'mxp_bud_zaehlen' ) ) { mxp_bud_zaehlen( $tag, $d ); }
	if ( function_exists( 'mxp_cstat' ) ) { mxp_cstat( $tag, $d ); }
}
// Messung der Eingabe je Bereich und Art (chat = Antwort im Gespräch, neben = Hintergrund wie Gedächtnis-Update):
// Anzahl, Zeichen Systemtext fest / Stand-Block / Verlauf, Token (Eingabe, Ausgabe, Speicher gelesen, Speicher geschrieben), Pausen über 5 Minuten, erste Antwort, geänderter fester Text
function mxp_ein_log( $tag, $kind, $lf, $lv, $lm, $u, $hash = '' ) {
	$tag = sanitize_key( $tag ); if ( '' === $tag ) { return; }
	$o = get_option( 'mxp_ein', array() ); $o = is_array( $o ) ? $o : array();
	$x = $o[ $tag ][ $kind ] ?? array_fill( 0, 11, 0 );
	$x[0]++; $x[1] += (int) $lf; $x[2] += (int) $lv; $x[3] += (int) $lm;
	$x[4] += (int) ( $u['input_tokens'] ?? 0 ); $x[5] += (int) ( $u['output_tokens'] ?? 0 ); $x[6] += (int) ( $u['cache_read_input_tokens'] ?? 0 ); $x[7] += (int) ( $u['cache_creation_input_tokens'] ?? 0 );
	$uid = get_current_user_id();
	if ( 'chat' === $kind && $uid > 0 ) {
		$lc = get_user_meta( $uid, 'mxp_lc', true ); $lc = is_array( $lc ) ? $lc : array(); $alt = $lc[ $tag ] ?? array( 0, '' ); $now = time();
		if ( (int) $alt[0] < 1 ) { $x[9]++; } elseif ( $now - (int) $alt[0] > 300 ) { $x[8]++; }
		if ( (int) $alt[0] > 0 && '' !== $hash && (string) $alt[1] !== $hash ) { $x[10]++; }
		$lc[ $tag ] = array( $now, $hash ); update_user_meta( $uid, 'mxp_lc', $lc );
	}
	$o[ $tag ][ $kind ] = $x; if ( ! isset( $o['seit'] ) ) { $o['seit'] = wp_date( 'Y-m-d' ); }
	update_option( 'mxp_ein', $o, false );
}
function mxp_ein_html() {
	$o = get_option( 'mxp_ein', array() ); if ( ! is_array( $o ) || count( $o ) < 1 ) { return '<div class="mxp-tab"><b>Eingabe pro Antwort</b><p class="mxk-small" style="margin:6px 0 0">Noch keine Messwerte. Sie erscheinen nach den nächsten KI-Antworten.</p></div>'; }
	$nm = mxp_tags(); $kn = array( 'chat' => 'Antwort im Gespräch', 'neben' => 'Hintergrund (z. B. Gedächtnis)' );
	$h = '<div class="mxp-tab"><b>Eingabe pro Antwort (gemessen' . ( ! empty( $o['seit'] ) ? ' seit ' . esc_html( date_i18n( 'j. F', strtotime( $o['seit'] . ' 12:00' ) ) ) : '' ) . ')</b>';
	foreach ( array( 'wandel', 'klartraum', 'durchlauf', 'wissen' ) as $t ) {
		foreach ( array( 'chat', 'neben' ) as $k ) {
			$x = $o[ $t ][ $k ] ?? null; if ( ! is_array( $x ) || $x[0] < 1 ) { continue; }
			$n = $x[0]; $ein = $x[4] + $x[6] + $x[7]; $tok = function ( $z ) use ( $n ) { return (int) round( $z / $n ); };
			$kost = mxp_betrag( array( $x[4], $x[5], $x[6], $x[7] ) ) / $n;
			$h .= '<div class="mxp-z" style="grid-template-columns:minmax(0,1fr)"><span><b>' . esc_html( ( $nm[ $t ] ?? $t ) . ' · ' . $kn[ $k ] ) . '</b> · ' . (int) $n . ' Antworten · Ø ' . esc_html( mxp_usd( $kost ) ) . '<br><small style="opacity:.8">Eingabe Ø ' . number_format( $tok( $ein ), 0, ',', '.' ) . ' Token: '
				. ( $ein > 0 ? round( 100 * $x[6] / $ein ) : 0 ) . ' % aus dem Speicher gelesen, ' . ( $ein > 0 ? round( 100 * $x[7] / $ein ) : 0 ) . ' % neu im Speicher abgelegt, ' . ( $ein > 0 ? round( 100 * $x[4] / $ein ) : 0 ) . ' % ohne Speicher · Ausgabe Ø ' . $tok( $x[5] ) . ' Token<br>'
				. 'Größe (ca. Token): fester Text ' . number_format( (int) round( $x[1] / $n / 3.3 ), 0, ',', '.' ) . ', Stand-Block ' . number_format( (int) round( $x[2] / $n / 3.3 ), 0, ',', '.' ) . ', Verlauf ' . number_format( (int) round( $x[3] / $n / 3.3 ), 0, ',', '.' )
				. ( 'chat' === $k ? '<br>Pause über 5 Minuten vor der Antwort: ' . (int) $x[8] . ' von ' . (int) $n . ' · fester Text hat sich geändert: ' . (int) $x[10] . ' von ' . (int) $n : '' ) . '</small></span></div>';
		}
	}
	return $h . '<p class="mxk-small" style="margin:6px 0 0">Der feste Text steht vorn und kann zwischengespeichert werden. Ändert er sich zwischen zwei Antworten, wird er jedes Mal neu bezahlt. Nach 5 Minuten Pause ist der Speicher abgelaufen.</p></div>';
}
// Sparmodus: wechselnder Kontext steht hinter dem Gespraech, damit der Verlauf zwischengespeichert werden kann (standardmaessig an)
function mxp_spar_an() { return '0' !== (string) get_option( 'mxp_spar', '1' ); }
// Messung: Kosten und Zwischenspeicher-Anteil getrennt fuer "mit Sparmodus" (ab Einfuehrung), der Rest ("bisher") ergibt sich aus dem Gesamtzaehler
function mxp_cstat( $tag, $d ) {
	if ( ! mxp_spar_an() ) { return; }
	$c = get_option( 'mxp_cstat', array() ); $c = is_array( $c ) ? $c : array(); $x = isset( $c['t'][ $tag ] ) ? $c['t'][ $tag ] : array( 0, 0, 0, 0, 0 );
	foreach ( $d as $i => $v ) { $x[ $i ] += $v; } $x[4] += 1; $c['t'][ $tag ] = $x; if ( empty( $c['seit'] ) ) { $c['seit'] = wp_date( 'Y-m-d' ); }
	update_option( 'mxp_cstat', $c, false );
}
function mxp_betrag( $x ) {
	$p = mxp_preise();
	return ( $x[0] * $p['in'] + $x[1] * $p['out'] + $x[2] * $p['cread'] + $x[3] * $p['cwrite'] ) / 1000000;
}
function mxp_usd( $v ) {
	if ( $v > 0 && $v < 0.01 ) { return '< 0,01 $'; }
	return number_format( $v, 2, ',', '.' ) . ' $';
}

// ---------------------------------------------------------------------------
// KI-Monatsbudget pro Person (gemeinsam fuer alle Mentor-Portal-Bereiche)
// Zaehlt die echten Kosten jeder Antwort pro Person und Kalendermonat. Ist das Budget aufgebraucht, antwortet die KI bis zum 1. des naechsten Monats nicht mehr.
// Standard: aus. Die Admin-Person ist ausgenommen, ausser sie schaltet "Auch fuer mich pruefen" ein (Test).
// ---------------------------------------------------------------------------
function mxp_bud_tags() { return array( 'wissen', 'wandel', 'klartraum', 'stress', 'durchlauf', 'traumdeutung', 'astral', 'dissoziation', 'analyse' ); }
// Kleiner Hinweis ganz unten in jedem KI-Bereich: was es von der Gesprächszeit kostet (ungefähre Werte)
function mxp_kostenhinweis( $k ) {
	// Seit 1.813.2 ausgeblendet (Nicki: Zeile "Jede Nachricht kostet etwa 1 bis 3 Cent deiner Gesprächszeit" soll überall raus, ein neuer Hinweis folgt).
	// Die Aufrufer bleiben; für einen neuen Hinweis hier den Text in $t ändern und die nächste Zeile entfernen.
	return '';
	$be = mxp_bud_einst(); if ( ! is_user_logged_in() || empty( $be['aktiv'] ) ) { return ''; } // auch die Leitung sieht den Hinweis (bei ihr wird nur nichts abgezogen)
	$t = array( 'analyse' => 'Eine Analyse kostet etwa 5 bis 15 Cent deiner Gesprächszeit.', 'traumdeutung' => 'Eine Traumdeutung kostet etwa 2 bis 6 Cent deiner Gesprächszeit.', 'chat' => 'Jede Nachricht kostet etwa 1 bis 3 Cent deiner Gesprächszeit.' );
	return '<p class="mxp-kost" style="margin:18px 0 6px;text-align:center;font-size:.85rem;line-height:1.4;color:#cfc6ff">⏳ ' . esc_html( $t[ $k ] ?? $t['chat'] ) . '</p>';
}
function mxp_bud_einst() {
	$e = get_option( 'mxp_bud', null );
	// Noch nie gespeichert: das Budget ist von Anfang an eingeschaltet (Schutz vor unbegrenzten KI-Kosten, sobald Käufer das Mentor Portal nutzen)
	if ( ! is_array( $e ) ) { return array( 'aktiv' => 1, 'usd' => 15.0, 'test' => 0 ); }
	return array( 'aktiv' => ! empty( $e['aktiv'] ) ? 1 : 0, 'usd' => isset( $e['usd'] ) && (float) $e['usd'] > 0 ? (float) $e['usd'] : 15.0, 'test' => ! empty( $e['test'] ) ? 1 : 0 ); }
// Seit 1.536.0: ein Preis für das ganze Mentor Portal mit 10 US-Dollar Gesprächszeit im Monat (vorher 20), mehr gibt es über Gesprächspakete (Modul Gesprächspakete).
// Einmalig: Steht die gespeicherte Einstellung noch auf dem alten Standard 20, wird sie auf 10 gesenkt. Ein danach selbst eingetragener Wert bleibt unberührt.
function mxp_bud_auf_zehn() {
	if ( get_option( 'mxp_bud_v10' ) ) { return; }
	$e = get_option( 'mxp_bud', null );
	if ( is_array( $e ) && abs( (float) ( $e['usd'] ?? 0 ) - 20.0 ) < 0.005 ) { $e['usd'] = 10.0; update_option( 'mxp_bud', $e, false ); }
	update_option( 'mxp_bud_v10', 1, false );
}
add_action( 'wp_loaded', 'mxp_bud_auf_zehn', 34 );
// Seit 1.731.1: 15 US-Dollar Gesprächszeit im Monat (vorher 10). Einmalig: steht die gespeicherte Einstellung noch auf 10 oder 20, wird sie auf 15 gesetzt. Ein danach selbst eingetragener Wert bleibt unberührt.
function mxp_bud_auf_fuenfzehn() {
	if ( get_option( 'mxp_bud_v15' ) ) { return; }
	$e = get_option( 'mxp_bud', null );
	if ( is_array( $e ) ) { $u = (float) ( $e['usd'] ?? 0 ); if ( abs( $u - 10.0 ) < 0.005 || abs( $u - 20.0 ) < 0.005 ) { $e['usd'] = 15.0; update_option( 'mxp_bud', $e, false ); } }
	update_option( 'mxp_bud_v15', 1, false );
}
add_action( 'wp_loaded', 'mxp_bud_auf_fuenfzehn', 35 );
// Budget je Bereich bei Einzelkauf (US-Dollar pro Monat); gespeichert oder Standard
function mxp_bud_caps() {
	$o = get_option( 'mxp_bud_b', array() ); $o = is_array( $o ) ? $o : array(); $r = array();
	foreach ( mxp_bereiche() as $k => $b ) { $r[ $k ] = isset( $o[ $k ] ) ? max( 0.0, (float) $o[ $k ] ) : (float) $b[1]; }
	return $r;
}
// Monatsbudget dieser Person: Paket/Admin = gemeinsames Budget, Einzelkauf = Summe der Budgets der gekauften Bereiche (höchstens das Paket-Budget)
function mxp_bud_limit( $uid = 0 ) {
	$uid = (int) ( $uid ?: get_current_user_id() ); $e = mxp_bud_einst();
	if ( mxp_hat_paket( $uid ) ) { return (float) $e['usd']; }
	$caps = mxp_bud_caps(); $sum = 0.0;
	foreach ( mxp_bz_ids() as $k => $id ) { if ( (int) $id > 0 && function_exists( 'mxk_has_access' ) && mxk_has_access( (int) $id, $uid ) ) { $sum += (float) ( $caps[ $k ] ?? 0 ); } }
	return min( $sum, (float) $e['usd'] );
}
function mxp_bud_gilt( $uid = 0 ) {
	$uid = $uid ?: get_current_user_id(); if ( $uid < 1 ) { return false; }
	$e = mxp_bud_einst(); if ( ! $e['aktiv'] ) { return false; }
	return user_can( $uid, 'manage_options' ) ? (bool) $e['test'] : true;
}
function mxp_bud_verbrauch( $uid ) {
	$m = wp_date( 'Y-m' ); $b = get_user_meta( $uid, 'mxp_bud', true );
	return ( is_array( $b ) && ( $b['m'] ?? '' ) === $m ) ? (float) ( $b['usd'] ?? 0 ) : 0.0;
}
function mxp_bud_zaehlen( $tag, $d ) {
	$uid = get_current_user_id(); if ( $uid < 1 || ! in_array( $tag, mxp_bud_tags(), true ) ) { return; }
	$m = wp_date( 'Y-m' ); $b = get_user_meta( $uid, 'mxp_bud', true ); $b = ( is_array( $b ) && ( $b['m'] ?? '' ) === $m ) ? $b : array( 'm' => $m, 'usd' => 0, 't' => array() );
	$v = mxp_betrag( $d ); $alt = (float) $b['usd']; $b['usd'] = $alt + $v; $b['t'][ $tag ] = (float) ( $b['t'][ $tag ] ?? 0 ) + $v;
	update_user_meta( $uid, 'mxp_bud', $b );
	// Was über die Monats-Gesprächszeit hinausgeht, kommt vom nachgebuchten Zusatz-Guthaben (Gesprächspakete)
	if ( function_exists( 'mxgp_abziehen' ) && mxp_bud_gilt( $uid ) ) { $ueber = $b['usd'] - max( $alt, mxp_bud_limit( $uid ) ); if ( $ueber > 0 ) { mxgp_abziehen( $uid, $ueber ); } }
}
// Leer = die KI darf antworten. Sonst der Text fuer die Person.
function mxp_bud_pruefen( $tag ) {
	if ( ! in_array( $tag, mxp_bud_tags(), true ) || ! mxp_bud_gilt() ) { return ''; }
	$e = mxp_bud_einst(); if ( mxp_bud_verbrauch( get_current_user_id() ) < mxp_bud_limit( get_current_user_id() ) ) { return ''; }
	if ( function_exists( 'mxgp_rest' ) && mxgp_rest( get_current_user_id() ) > 0 ) { return ''; } // nachgebuchte Gesprächszeit ist noch da
	$next = date_i18n( 'j. F', strtotime( 'first day of next month', current_time( 'timestamp' ) ) );
	$mehr = function_exists( 'mxgp_darf_sehen' ) && mxgp_darf_sehen() && mxgp_kaufbar() ? ' Wenn du vorher weitermachen möchtest, tippe unten bei der Gesprächszeit auf „Gesprächszeit nachbuchen“.' : '';
	return 'Deine Gesprächszeit für diesen Monat ist aufgebraucht. Am ' . $next . ' geht es weiter.' . $mehr . ' Alles bisher Festgehaltene ist gespeichert.';
}
function mxp_bud_balken( $immer = false ) {
	if ( ! is_user_logged_in() ) { return ''; }
	$uid = get_current_user_id(); $adm = user_can( $uid, 'manage_options' ); $e = mxp_bud_einst();
	if ( ! $adm && ! $e['aktiv'] ) { return ''; }
	$gilt = mxp_bud_gilt( $uid ); $used = mxp_bud_verbrauch( $uid ); $lim = mxp_bud_limit( $uid ); $pct = $lim > 0 ? min( 100, max( 0, round( $used / $lim * 100 ) ) ) : 0; $rest = 100 - $pct;
	$farbe = $rest <= 10 ? '#e07a8c' : ( $rest <= 30 ? '#ebd38f' : '#cdbcff' ); // Flieder, Gold ab 30 %, weiches Rot ab 10 %
	$next = date_i18n( 'j. F', strtotime( 'first day of next month', current_time( 'timestamp' ) ) );
	$h = '<style>html body .mxp-bud.mxp-bud{display:flex;flex-wrap:wrap;align-items:center;gap:4px 12px;width:auto;max-width:100%;margin:18px 0 0;padding:10px 2px 0;border:0;border-top:1px solid #3a3176;border-radius:0;background:transparent;box-shadow:none;color:#b9aee6;font-size:12px;line-height:1.3}html body .mxp-bud>b{font-size:12px;font-weight:600;color:#b9aee6;-webkit-text-fill-color:#b9aee6;white-space:nowrap}html body .mxp-bud small{display:none}html body .mxp-bud small.mxp-warn,html body .mxp-bud small.mxp-adm{display:block;flex:0 0 100%;font-size:11.5px;color:#8f7fe0;-webkit-text-fill-color:#8f7fe0}html body .mxp-bud small.mxp-warn{color:#f0b3bd;-webkit-text-fill-color:#f0b3bd}html body .mxp-bud .mxp-bud-z{display:inline;margin:0;color:#ebd38f;-webkit-text-fill-color:#ebd38f;font-weight:600}html body .mxp-bud .mxp-br2{flex:0 0 100%;height:0;margin:0;padding:0}html body .mxp-bud.mxp-bud-2>b{min-width:172px;box-sizing:border-box}html body .mxp-bud.mxp-bud-2 .ba{flex:1 1 60px;max-width:220px}html body .mxp-bud .ba{flex:0 1 220px;width:220px;max-width:100%;height:4px;margin:0;border-radius:99px;background:#3a3176;overflow:hidden}html body .mxp-bud .ba i{display:block;height:100%;border-radius:99px}html body .mxp-bud .mxgp-kn{display:inline-block;width:auto;min-height:0;margin:0;padding:5px 14px;border-radius:999px;border:1px solid #d1ab56;background:linear-gradient(135deg,#b79cf5,#8f6ee0);color:#1c0f4f;-webkit-text-fill-color:#1c0f4f;font-size:12px;font-weight:700;box-shadow:0 0 10px rgba(183,156,245,.35)}</style>';
	$zus = function_exists( 'mxgp_rest' ) ? mxgp_rest( $uid ) : 0.0;
	$h .= '<div class="mxp-bud' . ( $zus > 0 ? ' mxp-bud-2' : '' ) . '" title="Gesprächszeit diesen Monat, gilt für alle Mentor-Portal-Bereiche. Am ' . esc_attr( $next ) . ' startet dein neuer Monat."><b>💬 Gesprächszeit: noch ' . (int) $rest . ' %</b><div class="ba"><i style="width:' . (int) $rest . '%;background:' . $farbe . '"></i></div>';
	if ( $gilt && $rest <= 10 && $zus <= 0 ) { $h .= '<small class="mxp-warn">Deine Gesprächszeit ist fast aufgebraucht. Am ' . esc_html( $next ) . ' startet dein neuer Monat.</small>'; } // die Erklärung steht sonst nur als Tooltip
		if ( $zus > 0 ) { $zp = (int) mxgp_prozent( $zus, $uid ); $h .= '<span class="mxp-br2"></span><b class="mxp-bud-z" title="Nachgebuchte Gesprächszeit, sie verfällt nicht am Monatsende und wird erst genutzt, wenn die Monatszeit aufgebraucht ist.">＋ Zusatzzeit: noch ' . $zp . ' %</b><div class="ba"><i style="width:' . min( 100, max( 0, $zp ) ) . '%;background:#ebd38f"></i></div>'; }
	if ( function_exists( 'mxgp_knopf_html' ) ) { $h .= mxgp_knopf_html( $rest, $immer ); }
	if ( $adm ) { $h .= '<small class="mxp-adm">' . ( $e['aktiv'] && $e['test'] ? 'Test für dich aktiv' : ( $e['aktiv'] ? 'Als Administratorin hast du kein Limit' : 'Vorschau, das Budget ist noch ausgeschaltet' ) ) . ' · verbraucht ' . esc_html( mxp_usd( $used ) ) . ' von ' . esc_html( mxp_usd( $lim ) ) . '</small>'; }
	return $h . '</div>';
}
// Speichern per normalem Formular (funktioniert ohne JavaScript, auch in der App)
add_action( 'admin_post_mxp_bud', function () {
	check_admin_referer( 'mxp_bud', 'n' ); if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Nur für die Administratorin.' ); }
	$ziel = remove_query_arg( 'mxp_ok', wp_get_referer() ?: home_url( '/community/' ) ); $do = sanitize_key( $_POST['mxp_do'] ?? 'save' );
	if ( 'reset' === $do ) { delete_user_meta( get_current_user_id(), 'mxp_bud' ); }
	else {
		// Der Betrag der Monats-Gesprächszeit steht seit 1.537.0 im Reiter „Gesprächszeit“ und bleibt hier unberührt, wenn er nicht mitgeschickt wird
		$usd = isset( $_POST['usd'] ) ? round( (float) str_replace( ',', '.', (string) $_POST['usd'] ), 2 ) : (float) mxp_bud_einst()['usd']; if ( $usd < 1 ) { $usd = 1; } if ( $usd > 500 ) { $usd = 500; }
		update_option( 'mxp_bud', array( 'aktiv' => ! empty( $_POST['aktiv'] ) ? 1 : 0, 'usd' => $usd, 'test' => ! empty( $_POST['test'] ) ? 1 : 0 ), false ); update_option( 'mxp_bud_v15', 1, false );
		update_option( 'mxp_spar', ! empty( $_POST['spar'] ) ? '1' : '0', false );
		// Budget je Einzelbereich, Zuordnung Woo-Produkt und Digistore-Zahlungsplan
		$ids = mxp_bz_sichern(); $ids = is_array( $ids ) ? $ids : mxp_bz_ids(); $caps = array(); $alt = get_option( 'mxp_bzprod', array() ); $alt = is_array( $alt ) ? $alt : array(); $neu = array(); $plan = array();
		$map = (array) get_option( 'mxk_produkte', array() );
		$capalt = mxp_bud_caps();
		foreach ( mxp_bereiche() as $k => $b ) {
			$caps[ $k ] = isset( $_POST['cap'][ $k ] ) ? max( 0.0, round( (float) str_replace( ',', '.', (string) $_POST['cap'][ $k ] ), 2 ) ) : (float) $capalt[ $k ]; // die Felder je Bereich sind seit 1.537.0 weg, die Werte bleiben
			$woo = (int) ( $_POST['woo'][ $k ] ?? 0 ); $bid = (int) ( $ids[ $k ] ?? 0 ); $ow = (int) ( $alt[ $k ]['woo'] ?? 0 );
			if ( $ow && $ow !== $woo && isset( $map[ $ow ] ) && array( $bid ) === array_map( 'intval', (array) $map[ $ow ] ) ) { unset( $map[ $ow ] ); }
			if ( $woo > 0 && $bid > 0 ) { $map[ $woo ] = array( $bid ); }
			$neu[ $k ] = array( 'woo' => $woo, 'ds' => '' );
			$plan[ $k ] = preg_replace( '/\D/', '', (string) ( $_POST['plan'][ $k ] ?? '' ) );
		}
		$plan['paket'] = preg_replace( '/\D/', '', (string) ( $_POST['plan']['paket'] ?? '' ) ); $plan['paket_reg'] = preg_replace( '/\D/', '', (string) ( $_POST['plan']['paket_reg'] ?? '' ) );
		update_option( 'mxp_fr_max', max( 0, (int) ( $_POST['fr_max'] ?? 10 ) ), false ); update_option( 'mxp_nur_paket', ! empty( $_POST['nur_paket'] ) ? '1' : '0', false );
		update_option( 'mxp_plan', array_filter( $plan, 'strlen' ), false );
		update_option( 'mxp_bud_b', $caps, false ); update_option( 'mxp_bzprod', $neu, false ); update_option( 'mxk_produkte', $map, false );
	}
	wp_safe_redirect( add_query_arg( 'mxp_ok', $do, $ziel ) ); exit;
} );
function mxp_bud_admin_html() {
	$e = mxp_bud_einst(); $m = wp_date( 'Y-m' );
	$ok = sanitize_key( $_GET['mxp_ok'] ?? '' ); $ziel = remove_query_arg( 'mxp_ok', ( is_ssl() ? 'https://' : 'http://' ) . ( $_SERVER['HTTP_HOST'] ?? '' ) . ( $_SERVER['REQUEST_URI'] ?? '' ) );
	$h = '<div class="mxk-card" id="mxp-budk"><h3>⚙️ Weitere Einstellungen</h3>';
	if ( 'save' === $ok ) { $h .= '<p style="margin:8px 0;padding:10px 12px;border-radius:10px;background:#e3f7e9;color:#1c7a3d;font-weight:700">✅ Gespeichert.</p>'; }
	if ( 'reset' === $ok ) { $h .= '<p style="margin:8px 0;padding:10px 12px;border-radius:10px;background:#e3f7e9;color:#1c7a3d;font-weight:700">✅ Dein Verbrauch ist zurückgesetzt.</p>'; }
	$h .= '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxp_bud">' . wp_nonce_field( 'mxp_bud', 'n', false, false ) . '<input type="hidden" name="_wp_http_referer" value="' . esc_url( $ziel ) . '">';
	$h .= '<label style="display:block;margin:8px 0"><input type="checkbox" name="aktiv" value="1"' . ( $e['aktiv'] ? ' checked' : '' ) . '> Gesprächszeit begrenzen</label>';
	$caps = mxp_bud_caps(); $zp = get_option( 'mxp_bzprod', array() ); $zp = is_array( $zp ) ? $zp : array();
	// Seit 1.552.4: nur noch das Nötige sichtbar. Die Zuordnung der Käufe (Mentor Portal 575883 / 39562, frühere Einzelbereiche) läuft im Hintergrund weiter; ihre Werte werden unsichtbar mitgeschickt, damit das Speichern nichts löscht.
	$pl = mxp_plaene();
	$h .= '<label style="display:block;margin:8px 0">Einführungsplätze (belegt ' . (int) mxp_fr_belegt() . ') <input type="text" inputmode="numeric" name="fr_max" value="' . (int) mxp_fr_max() . '" style="width:70px;padding:6px 8px;border:1px solid #c9c2e8;border-radius:8px"></label>';
	if ( mxp_nur_paket() ) { $h .= '<input type="hidden" name="nur_paket" value="1">'; }
	foreach ( array( 'paket', 'paket_reg' ) as $pk ) { $h .= '<input type="hidden" name="plan[' . $pk . ']" value="' . esc_attr( $pl[ $pk ] ?? '' ) . '">'; }
	foreach ( mxp_bereiche() as $k => $b ) {
		$h .= '<input type="hidden" name="woo[' . esc_attr( $k ) . ']" value="' . esc_attr( ! empty( $zp[ $k ]['woo'] ) ? (int) $zp[ $k ]['woo'] : '' ) . '">'
			. '<input type="hidden" name="plan[' . esc_attr( $k ) . ']" value="' . esc_attr( $pl[ $k ] ?? '' ) . '">';
	}
	$h .= '<label style="display:block;margin:8px 0"><input type="checkbox" name="test" value="1"' . ( $e['test'] ? ' checked' : '' ) . '> Als Admin testen</label>';
	$h .= '<label style="display:block;margin:8px 0"><input type="checkbox" name="spar" value="1"' . ( mxp_spar_an() ? ' checked' : '' ) . '> Sparmodus</label>';
	$h .= '<p style="margin:10px 0 0"><button type="submit" name="mxp_do" value="save" class="mxk-btn">Speichern</button> <button type="submit" name="mxp_do" value="reset" class="mxk-btn" style="background:#efe9ff!important;color:#3b1fb0!important;border:2px solid #7c4dff;font-weight:800;text-shadow:none">Meinen Verbrauch zurücksetzen</button></p></form>';
	return $h . '</div>';
}
function mxp_bud_verbrauch_html() {
	$m = wp_date( 'Y-m' ); $h = '';
	$rows = array();
	foreach ( get_users( array( 'meta_key' => 'mxp_bud', 'fields' => array( 'ID', 'display_name' ), 'number' => 200 ) ) as $us ) {
		$b = get_user_meta( $us->ID, 'mxp_bud', true ); if ( ! is_array( $b ) || ( $b['m'] ?? '' ) !== $m ) { continue; }
		$rows[] = array( $us->display_name, (float) $b['usd'], (array) ( $b['t'] ?? array() ), mxp_bud_limit( (int) $us->ID ) );
	}
	usort( $rows, function ( $a, $b ) { return $b[1] <=> $a[1]; } );
	if ( $rows ) {
		$nm = mxp_tags(); $h .= '<div class="mxp-tab"><b>Verbrauch diesen Monat</b>';
		foreach ( array_slice( $rows, 0, 20 ) as $r ) {
			$pc = $r[3] > 0 ? round( $r[1] / $r[3] * 100 ) : 0; $t = array(); arsort( $r[2] );
			foreach ( $r[2] as $k => $v ) { $t[] = ( $nm[ $k ] ?? $k ) . ' ' . mxp_usd( $v ); }
			$h .= '<div class="mxp-z" style="grid-template-columns:minmax(0,1.2fr) minmax(0,.6fr) minmax(0,.6fr)"><span>' . esc_html( $r[0] ) . '<br><small style="opacity:.7">' . esc_html( implode( ' · ', array_slice( $t, 0, 4 ) ) ) . '</small></span><span>' . esc_html( mxp_usd( $r[1] ) ) . '</span><span>' . (int) $pc . ' %</span></div>';
		}
		$h .= '</div>';
	}
	return $h;
}
// Restguthaben bei Anthropic: Anthropic bietet keinen Abruf, deshalb trägt die Administratorin ihren Stand ein, der Zähler rechnet die danach angefallenen Kosten ab
function mxp_kosten_summe() {
	$o = get_option( 'mxp_kosten', array() ); $sum = 0.0;
	foreach ( (array) ( $o['gesamt'] ?? array() ) as $g ) { if ( is_array( $g ) ) { $g = array_pad( array_map( 'floatval', $g ), 5, 0 ); $sum += mxp_betrag( $g ); } }
	return $sum;
}
function mxp_guth_rest() {
	$g = get_option( 'mxp_guth', array() ); if ( ! is_array( $g ) || ! isset( $g['stand'] ) ) { return null; }
	$grenze = isset( $g['grenze'] ) ? (float) $g['grenze'] : 5.0;
	$rest = (float) $g['stand'] - max( 0.0, mxp_kosten_summe() - (float) ( $g['kosten'] ?? 0 ) );
	return array( 'rest' => $rest, 'stand' => (float) $g['stand'], 'datum' => (string) ( $g['datum'] ?? '' ), 'grenze' => $grenze, 'niedrig' => $rest < $grenze );
}
function mxp_guth_zahl( $r, $gross = false ) {
	$st = 'font-weight:800;' . ( $r['niedrig'] ? 'color:#c0121f;' : '' ) . ( $gross ? 'font-size:22px;' : '' );
	return '<b style="' . $st . '">' . esc_html( ( $r['rest'] < 0 ? '0,00 $' : mxp_usd( $r['rest'] ) ) ) . '</b>';
}
function mxp_guth_pruefen() {
	$r = mxp_guth_rest(); if ( ! $r || ! $r['niedrig'] ) { return; }
	$g = get_option( 'mxp_guth', array() ); $heute = wp_date( 'Y-m-d' );
	if ( ( $g['mail'] ?? '' ) === $heute ) { return; }
	$g['mail'] = $heute; update_option( 'mxp_guth', $g, false );
	wp_mail( get_option( 'admin_email' ), 'Matrixxer: KI-Guthaben fast aufgebraucht (noch ca. ' . mxp_usd( max( 0, $r['rest'] ) ) . ')',
		"Das geschätzte Restguthaben bei Anthropic liegt unter " . mxp_usd( $r['grenze'] ) . ".\n\nGeschätzt noch: " . mxp_usd( max( 0, $r['rest'] ) ) . "\n\nBitte bald aufladen, sonst stehen die KI-Funktionen (AI Mind, Meine Analyse, Traumdeutung u. a.) still:\nhttps://platform.claude.com/settings/billing\n\nDanach unter Admin > Zahlen > KI-Kosten den neuen Stand eintragen.\n\nDie Zahl ist eine Schätzung aus deinem Eintrag minus den gezählten Kosten. Maßgeblich ist das Guthaben in deinem Anthropic-Konto." );
}
function mxp_guth_html() {
	$r = mxp_guth_rest();
	$h = '<div class="mxp-guth" style="margin:0 0 14px">';
	if ( $r ) {
		$h .= '<p style="margin:0 0 6px;font-size:18px">Restguthaben ca. ' . mxp_guth_zahl( $r, true ) . ( $r['niedrig'] ? ' <b style="color:#c0121f">· Bald aufladen!</b>' : '' ) . '</p><small class="mxk-small">Eingetragen: ' . esc_html( mxp_usd( $r['stand'] ) ) . ( $r['datum'] ? ' am ' . esc_html( date_i18n( 'j. F', strtotime( $r['datum'] . ' 12:00' ) ) ) : '' ) . ', seitdem abgerechnet. Warnung per E-Mail unter ' . esc_html( mxp_usd( $r['grenze'] ) ) . '.</small>';
	}
	$h .= '<details class="mxap-ul"' . ( $r ? '' : ' open' ) . '><summary>Guthaben eintragen</summary><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:grid;gap:8px;margin:8px 0 0"><input type="hidden" name="action" value="mxp_guth">' . wp_nonce_field( 'mxp_guth', 'n', true, false )
		. '<label>Mein Guthaben laut Anthropic jetzt (in $)<input type="text" inputmode="decimal" name="stand" value="" placeholder="z. B. 25,00" style="width:100%"></label>'
		. '<label>Warnen unter (in $)<input type="text" inputmode="decimal" name="grenze" value="' . esc_attr( $r ? number_format( $r['grenze'], 2, ',', '' ) : '5,00' ) . '" style="width:100%"></label>'
		. '<button type="submit" class="mxk-btn">Speichern</button></form></details></div>';
	return $h;
}
add_action( 'admin_post_mxp_guth', function () {
	check_admin_referer( 'mxp_guth', 'n' ); if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Nur für die Administratorin.' ); }
	$ziel = wp_get_referer() ?: home_url( '/community/' );
	$gr = round( max( 0, (float) str_replace( ',', '.', (string) ( $_POST['grenze'] ?? '5' ) ) ), 2 );
	$alt = get_option( 'mxp_guth', array() ); $alt = is_array( $alt ) ? $alt : array();
	$roh = trim( (string) ( $_POST['stand'] ?? '' ) );
	if ( '' === $roh ) { $alt['grenze'] = $gr; update_option( 'mxp_guth', $alt, false ); }
	else { update_option( 'mxp_guth', array( 'stand' => round( (float) str_replace( ',', '.', $roh ), 2 ), 'kosten' => mxp_kosten_summe(), 'datum' => wp_date( 'Y-m-d' ), 'grenze' => $gr, 'mail' => '' ), false ); }
	wp_safe_redirect( $ziel ); exit;
} );
function mxp_kosten_html() {
	$o = get_option( 'mxp_kosten', array() ); if ( ! is_array( $o ) ) { $o = array(); }
	$m = wp_date( 'Y-m' ); $leer = array( 0, 0, 0, 0, 0 );
	$h = '@@KOPF@@<div class="mxk-card mxp-kosten"><h3>Kostenzähler (KI)</h3><p class="mxk-small">Was die KI-Aufrufe bei Anthropic bisher gekostet haben, in US-Dollar. Gezählt wird mit den echten Verbrauchsdaten jeder Antwort.</p><p><a class="mxk-btn" href="https://platform.claude.com/settings/billing" target="_blank" rel="noopener noreferrer">Guthaben bei Anthropic aufladen ↗</a></p>' . mxp_guth_html() . '<div class="mxp-tab"><div class="mxp-z mxp-kopf"><span></span><span>Dieser Monat</span><span>Insgesamt</span><span>Antworten</span></div>';
	$sm = 0; $sg = 0; $sn = 0;
	foreach ( mxp_tags() as $t => $n ) {
		$a = $o[ $m ][ $t ] ?? $leer; $g = $o['gesamt'][ $t ] ?? $leer; $va = mxp_betrag( $a ); $vg = mxp_betrag( $g ); $sm += $va; $sg += $vg; $sn += $g[4];
		$h .= '<div class="mxp-z"><span>' . esc_html( $n ) . '</span><span>' . esc_html( mxp_usd( $va ) ) . '</span><span>' . esc_html( mxp_usd( $vg ) ) . '</span><span>' . (int) $g[4] . '</span></div>';
	}
	// Alles, was nicht in der Liste steht (zum Beispiel Alma oder Flux), kommt unter „Weitere“ dazu, damit die Summe stimmt
	$bek = mxp_tags(); $wm = $leer; $wg = $leer;
	foreach ( (array) ( $o[ $m ] ?? array() ) as $t => $a ) { if ( ! isset( $bek[ $t ] ) && is_array( $a ) ) { foreach ( $a as $i => $v ) { $wm[ $i ] += $v; } } }
	foreach ( (array) ( $o['gesamt'] ?? array() ) as $t => $g ) { if ( ! isset( $bek[ $t ] ) && is_array( $g ) ) { foreach ( $g as $i => $v ) { $wg[ $i ] += $v; } } }
	if ( $wg[4] > 0 ) { $va = mxp_betrag( $wm ); $vg = mxp_betrag( $wg ); $sm += $va; $sg += $vg; $sn += $wg[4]; $h .= '<div class="mxp-z"><span>Weitere (Alma, Flux u. a.)</span><span>' . esc_html( mxp_usd( $va ) ) . '</span><span>' . esc_html( mxp_usd( $vg ) ) . '</span><span>' . (int) $wg[4] . '</span></div>'; }
	$h .= '<div class="mxp-z mxp-sum"><span>Zusammen</span><span>' . esc_html( mxp_usd( $sm ) ) . '</span><span>' . esc_html( mxp_usd( $sg ) ) . '</span><span>' . (int) $sn . '</span></div></div>';
	$seit = isset( $o['seit'] ) ? date_i18n( 'j. F Y', strtotime( $o['seit'] . ' 12:00' ) ) : 'jetzt';
	// Preisgrundlage: Kosten je Deep Dive und je Ruhepol-Antwort
	$dl = (int) get_option( 'mxdl_starts', 0 ); $dg = $o['gesamt']['durchlauf'] ?? $leer; $rg = $o['gesamt']['stress'] ?? $leer;
	$h .= ( function_exists( 'mxgp_admin_html' ) ? '' : '<details class="mxap-ul"><summary>Weitere Einstellungen</summary>' . mxp_bud_admin_html() . '</details>' ) . '<details class="mxap-ul"><summary>Einstellungen: Sparmodus und Preise</summary>' . mxp_ein_html() . '</details><details class="mxap-ul"><summary>Preisgrundlage und Sparmodus-Vergleich</summary>';
	$h .= '<div class="mxp-tab"><b>Als Preisgrundlage</b>';
	$h .= '<div class="mxp-z"><span>Deep Dive: Ø pro Start</span><span></span><span>' . ( $dl > 0 ? esc_html( mxp_usd( mxp_betrag( $dg ) / $dl ) ) : 'noch keine Daten' ) . '</span><span>' . $dl . '</span></div>';
	$h .= '<div class="mxp-z"><span>Deep Dive: Ø pro KI-Antwort</span><span></span><span>' . ( $dg[4] > 0 ? esc_html( mxp_usd( mxp_betrag( $dg ) / $dg[4] ) ) : 'noch keine Daten' ) . '</span><span>' . (int) $dg[4] . '</span></div>';
	$h .= '<div class="mxp-z"><span>Ruhepol: Ø pro KI-Aufruf</span><span></span><span>' . ( $rg[4] > 0 ? esc_html( mxp_usd( mxp_betrag( $rg ) / $rg[4] ) ) : 'noch keine Daten' ) . '</span><span>' . (int) $rg[4] . '</span></div></div>';
	// Vergleich: bisher (ohne Sparmodus) gegen mit Sparmodus, je Antwort und Anteil aus dem Zwischenspeicher
	$cs = get_option( 'mxp_cstat', array() ); $cs = is_array( $cs ) ? $cs : array();
	$h .= '<div class="mxp-tab"><b>Sparmodus: Kosten je Antwort und Zwischenspeicher-Anteil</b><div class="mxp-z mxp-kopf"><span></span><span>Bisher</span><span>Mit Sparmodus</span><span>Antw.</span></div>';
	foreach ( array( 'durchlauf' => 'Deep Dive', 'wandel' => 'Wandel (Alma)', 'klartraum' => 'Klartraum (Luna)' ) as $t => $nm ) {
		$g = $o['gesamt'][ $t ] ?? $leer; $nw = $cs['t'][ $t ] ?? $leer; $alt = array(); foreach ( $g as $i => $v ) { $alt[ $i ] = max( 0, $v - $nw[ $i ] ); }
		$f = function ( $x ) { $in = $x[0] + $x[2] + $x[3]; return $x[4] > 0 ? mxp_usd( mxp_betrag( $x ) / $x[4] ) . ' · ' . ( $in > 0 ? round( 100 * $x[2] / $in ) : 0 ) . ' %' : 'noch keine Daten'; };
		$h .= '<div class="mxp-z"><span>' . esc_html( $nm ) . '</span><span>' . esc_html( $f( $alt ) ) . '</span><span>' . esc_html( $f( $nw ) ) . '</span><span>' . (int) $nw[4] . '</span></div>';
	}
	$h .= '<p class="mxk-small" style="margin:6px 0 0">Je Spalte: Kosten pro KI-Antwort · Anteil der Eingabe, der günstig aus dem Zwischenspeicher gelesen wurde. Je höher der Anteil, desto weniger kostet eine Antwort. „Mit Sparmodus“ zählt ab der Einführung' . ( ! empty( $cs['seit'] ) ? ' (' . esc_html( date_i18n( 'j. F', strtotime( $cs['seit'] . ' 12:00' ) ) ) . ')' : '' ) . '.</p></div>';
	$kp = function ( $z, $l ) { return '<div style="flex:1 1 120px;background:#fff;border:1px solid #dcdcde;border-radius:12px;padding:12px 14px"><b style="display:block;font-size:22px;color:#14112b">' . esc_html( $z ) . '</b><span style="font-size:13px;color:#50575e">' . esc_html( $l ) . '</span></div>'; };
	$gr = mxp_guth_rest(); $kopf = '<div style="display:flex;flex-wrap:wrap;gap:10px;margin:0 0 12px">' . ( $gr ? '<div style="flex:1 1 120px;background:#fff;border:1px solid ' . ( $gr['niedrig'] ? '#c0121f' : '#dcdcde' ) . ';border-radius:12px;padding:12px 14px">' . mxp_guth_zahl( $gr, true ) . '<br><span style="font-size:13px;color:#50575e">Restguthaben ca.</span></div>' : '' ) . $kp( mxp_usd( $sm ), 'diesen Monat' ) . $kp( mxp_usd( $sg ), 'insgesamt' ) . $kp( (string) (int) $sn, 'KI-Antworten' ) . '</div>';
	$h = str_replace( '@@KOPF@@', $kopf, $h ) . '</details>';
	return $h . '<p class="mxk-small">Gezählt seit ' . esc_html( $seit ) . '. Das ist eine Berechnung mit dem Preis von Sonnet 5 (2 $ pro Million Eingabe-Token, 10 $ pro Million Ausgabe-Token). Maßgeblich ist immer die Rechnung in deinem Anthropic-Konto.</p></div>';
}

// ---------------------------------------------------------------------------
// Aussehen
// ---------------------------------------------------------------------------
function mxp_css() {
	return '<style>'
	. '.mxp-mini{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:6px;margin:16px 0 18px;padding-top:14px;border-top:1px solid rgba(128,128,160,.3)}'
	. '.mxp-mini a{display:flex;flex-direction:column;align-items:center;gap:2px;padding:10px 2px;border-radius:14px;background:#120c2e!important;border:1px solid rgba(255,255,255,.14);color:#fff!important;text-decoration:none!important;font-size:12.5px;font-weight:700;line-height:1.2;text-align:center}'
	. '.mxp-mini a i{font-style:normal;font-size:22px;line-height:1.1}.mxp-mini a.is-on{background:linear-gradient(135deg,#7c4dff,#5b35d6)!important;border-color:rgba(255,255,255,.4)}'
	. '.mxp-tab{margin:10px 0}.mxp-z{display:grid;grid-template-columns:minmax(0,1.6fr) minmax(0,1fr) minmax(0,1fr) minmax(0,.7fr);gap:8px;padding:8px 0;border-bottom:1px solid rgba(128,128,160,.3);font-size:15px;text-align:left}'
	. '.mxp-z span+span{text-align:right}.mxp-kopf{font-size:12.5px;opacity:.75;font-weight:700}.mxp-sum{font-weight:800;border-bottom:0}'
	. '@media(max-width:520px){.mxp-z{font-size:13.5px;gap:4px}.mxp-mini{gap:4px}.mxp-mini a{font-size:10.5px;padding:8px 1px;border-radius:12px;letter-spacing:-.2px}.mxp-mini a i{font-size:19px}}'
	. '</style>';
}
function mxp_mini( $aktiv ) {
	$akt = function_exists( 'mxu_aktive_reihen' ) ? mxu_aktive_reihen() : array();
	$reihe = isset( $_GET['reihe'] ) ? sanitize_key( wp_unslash( $_GET['reihe'] ) ) : '';
	if ( 'uebung' === $aktiv ) { $aktiv = in_array( $reihe, array( 'astral', 'dissoziation' ), true ) ? $reihe : ( 'luzid' === $reihe ? 'klartraum' : '' ); }
	$t = array(
		'wissen' => array( '🧠', 'Matrixxer AI Mind', mxp_url( 'wissen' ) ),
		'transformation' => array( '🦋', 'Wandel', mxp_url( 'transformation' ) ),
		'klartraum' => array( '🌙', 'Klartraum', mxp_url( 'klartraum' ) ),
		'astral' => array( '🌌', 'Astral', isset( $akt['astral'] ) ? mxco_url( array( 'ansicht' => 'uebung', 'reihe' => 'astral' ) ) : mxp_url( 'uebung' ) ),
		'dissoziation' => array( '🧘', 'Dissoziation', isset( $akt['dissoziation'] ) ? mxco_url( array( 'ansicht' => 'uebung', 'reihe' => 'dissoziation' ) ) : mxp_url( 'uebung' ) ),
	);
	$o = mxp_css() . '<nav class="mxp-mini" aria-label="Mentor Portal">';
	$kz = array( 'wissen' => 'wissen', 'transformation' => 'wandel', 'klartraum' => 'klartraum' );
	foreach ( $t as $k => $x ) { if ( isset( $kz[ $k ] ) && ! mxp_hat_zugang( $kz[ $k ] ) ) { continue; } $o .= '<a class="' . ( $k === $aktiv ? 'is-on' : '' ) . '" href="' . esc_url( $x[2] ) . '"' . ( $k === $aktiv ? ' aria-current="page"' : '' ) . '><i>' . $x[0] . '</i>' . esc_html( $x[1] ) . '</a>'; }
	return $o . '</nav>';
}

// Die Portale (seit 1.530.0): sechs individuelle Tore (Wandel, Deep Dive mit Ego & Aspekte, AI Mind, Klartraum, Astralreisen, Dissoziation mit Matrix & Realität) und drei Kacheln (Meine Analyse, Traumdeutung, Ruhepol).
// Die Tor-Bilder 'matrix' und 'ego' bleiben für später im Code.
// Steht in der BaseCamp-Übersicht (anstelle von „Heute noch offen“) und groß auf der Startseite des Mentor Portals
function mxp_tor_svg( $k ) {
	$a = '<svg viewBox="0 0 100 130" aria-hidden="true" focusable="false">';
	if ( 'wandel' === $k ) { // Schmetterlingstor: die Flügel rahmen einen leuchtenden Kokon
		return $a . '<defs><radialGradient id="mxptw1"><stop offset="0" stop-color="#fff"/><stop offset=".4" stop-color="#7fe9dc"/><stop offset="1" stop-color="#1c3f8f" stop-opacity=".25"/></radialGradient><linearGradient id="mxptw2" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#8fd0ff"/><stop offset="1" stop-color="#2f5fd6"/></linearGradient></defs>'
			. '<ellipse cx="50" cy="123" rx="30" ry="4.5" fill="#5aa8ff" opacity=".45"/>'
			. '<path d="M47 24C44 14 38 10 34 10M53 24c3-10 9-14 13-14" fill="none" stroke="#bfe2ff" stroke-width="1.3" stroke-linecap="round"/>'
			. '<g fill="url(#mxptw2)" fill-opacity=".55" stroke="#bfe2ff" stroke-width="1.4" stroke-linejoin="round"><path d="M48 62C34 26 6 18 5 44c-1 22 22 30 43 24z"/><path d="M52 62C66 26 94 18 95 44c1 22-22 30-43 24z"/><path d="M48 72C30 74 12 86 19 104c6 14 25 2 29-18z"/><path d="M52 72C70 74 88 86 81 104c-6 14-25 2-29-18z"/></g>'
			. '<g fill="#fff" opacity=".4"><circle cx="22" cy="44" r="4"/><circle cx="78" cy="44" r="4"/><circle cx="30" cy="94" r="2.6"/><circle cx="70" cy="94" r="2.6"/></g>'
			. '<ellipse class="li" cx="50" cy="66" rx="13" ry="44" fill="url(#mxptw1)" stroke="#fff" stroke-width="1.6"/><ellipse cx="50" cy="66" rx="7.5" ry="30" fill="none" stroke="#fff" stroke-opacity=".7"/><ellipse cx="50" cy="66" rx="3" ry="14" fill="#fff" opacity=".9"/></svg>';
	}
	if ( 'klartraum' === $k ) { // Mondtor: die Sichel hält ein Fenster in den Nachthimmel
		return $a . '<defs><radialGradient id="mxptk1"><stop offset="0" stop-color="#5a5fe0"/><stop offset=".6" stop-color="#1b1c66"/><stop offset="1" stop-color="#070824"/></radialGradient><linearGradient id="mxptk2" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#fff3c4"/><stop offset="1" stop-color="#e0ad3c"/></linearGradient></defs>'
			. '<ellipse cx="50" cy="123" rx="30" ry="4.5" fill="#8f8cff" opacity=".45"/>'
			. '<g fill="#b9b7ff" opacity=".75"><rect x="43" y="104" width="14" height="3" rx="1.5"/><rect x="40" y="110" width="20" height="3" rx="1.5"/><rect x="37" y="116" width="26" height="3" rx="1.5"/></g>'
			. '<circle cx="50" cy="60" r="43" fill="none" stroke="#8f8cff" stroke-dasharray="1.5 5"/>'
			. '<circle class="li" cx="50" cy="60" r="36" fill="url(#mxptk1)" stroke="#b9b7ff" stroke-width="1.6"/>'
			. '<path d="M50 20A40 40 0 1 0 50 100A46 46 0 0 1 50 20z" fill="url(#mxptk2)"/>'
			. '<g fill="#fff"><path d="M62 38l1.5 4.5 4.5 1.5-4.5 1.5-1.5 4.5-1.5-4.5-4.5-1.5 4.5-1.5z"/><circle cx="73" cy="64" r="1.5"/><circle cx="58" cy="76" r="1.2"/><circle cx="66" cy="86" r="1"/><circle cx="48" cy="56" r="1"/></g></svg>';
	}
	if ( 'wissen' === $k ) { // Kristalltor: sechseckiges Netz aus Licht mit dem wachen Auge in der Mitte
		return $a . '<defs><radialGradient id="mxpta1"><stop offset="0" stop-color="#fffbe6"/><stop offset=".4" stop-color="#f6d77a"/><stop offset=".85" stop-color="#a8771f" stop-opacity=".55"/><stop offset="1" stop-color="#3a2606" stop-opacity=".6"/></radialGradient></defs>'
			. '<ellipse cx="50" cy="123" rx="30" ry="4.5" fill="#f6d77a" opacity=".5"/>'
			. '<polygon class="li" points="50,10 86,32 86,88 50,110 14,88 14,32" fill="url(#mxpta1)" stroke="#f6d77a" stroke-width="2.2" stroke-linejoin="round"/>'
			. '<polygon points="50,26 72,40 72,80 50,94 28,80 28,40" fill="none" stroke="#fff8dc"/>'
			. '<path d="M50 60V26M50 60l22-20M50 60l22 20M50 60v34M50 60L28 80M50 60L28 40M50 26V10M72 40l14-8M72 80l14 8M50 94v16M28 80l-14 8M28 40l-14-8" fill="none" stroke="#fff8dc" stroke-width=".9" opacity=".85"/>'
			. '<g fill="#fff"><circle cx="50" cy="26" r="2.6"/><circle cx="72" cy="40" r="2.6"/><circle cx="72" cy="80" r="2.6"/><circle cx="50" cy="94" r="2.6"/><circle cx="28" cy="80" r="2.6"/><circle cx="28" cy="40" r="2.6"/></g>'
			. '<g fill="#f6d77a" stroke="#fff" stroke-width="1"><circle cx="50" cy="10" r="3.2"/><circle cx="86" cy="32" r="3.2"/><circle cx="86" cy="88" r="3.2"/><circle cx="50" cy="110" r="3.2"/><circle cx="14" cy="88" r="3.2"/><circle cx="14" cy="32" r="3.2"/></g>'
			. '<circle cx="50" cy="60" r="10" fill="#fff"/><circle cx="50" cy="60" r="4.2" fill="#8a5f12"/></svg>';
	}
	if ( 'astral' === $k ) { // Sternentor: spitzer Bogen mit Galaxienwirbel und Silberschnur
		return $a . '<defs><linearGradient id="mxpts1" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#3a1590"/><stop offset="1" stop-color="#0a0420"/></linearGradient><radialGradient id="mxpts2"><stop offset="0" stop-color="#fff"/><stop offset=".35" stop-color="#b07bff" stop-opacity=".8"/><stop offset="1" stop-color="#b07bff" stop-opacity="0"/></radialGradient></defs>'
			. '<ellipse cx="50" cy="123" rx="30" ry="4.5" fill="#b07bff" opacity=".45"/>'
			. '<path d="M20 116V58C20 34 36 20 50 8C64 20 80 34 80 58V116z" fill="url(#mxpts1)" stroke="#c9a6ff" stroke-width="2" stroke-linejoin="round"/>'
			. '<path d="M27 116V59C27 40 39 28 50 18C61 28 73 40 73 59V116" fill="none" stroke="#c9a6ff" stroke-opacity=".5"/>'
			. '<circle class="li" cx="50" cy="62" r="25" fill="url(#mxpts2)"/>'
			. '<path d="M50 62a4 4 0 0 1 8 0a10 10 0 0 1-20 0a16 16 0 0 1 32 0a21 21 0 0 1-42 0" fill="none" stroke="#fff" stroke-width="1.4" stroke-linecap="round"/>'
			. '<path d="M50 116C42 106 58 98 50 88" fill="none" stroke="#e9defd" stroke-width="1.2" stroke-dasharray="2 3" stroke-linecap="round"/>'
			. '<g fill="#fff"><path d="M50 0l1.2 3.6 3.6 1.2-3.6 1.2L50 9.6l-1.2-3.6-3.6-1.2 3.6-1.2z"/><circle cx="14" cy="30" r="1.3"/><circle cx="86" cy="26" r="1.1"/><circle cx="91" cy="62" r="1.2"/><circle cx="9" cy="72" r="1"/></g></svg>';
	}
	if ( 'durchlauf' === $k ) { // Brunnentor: ein Bogen voll Wasser, das Licht wartet in der Tiefe
		return $a . '<defs><linearGradient id="mxptv1" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#1f8f9c"/><stop offset=".55" stop-color="#0c3a5c"/><stop offset="1" stop-color="#040a1e"/></linearGradient><radialGradient id="mxptv2"><stop offset="0" stop-color="#fff"/><stop offset=".4" stop-color="#7ff0e4" stop-opacity=".85"/><stop offset="1" stop-color="#7ff0e4" stop-opacity="0"/></radialGradient></defs>'
			. '<ellipse cx="50" cy="123" rx="30" ry="4.5" fill="#4fd6cf" opacity=".45"/>'
			. '<path d="M18 116V50a32 32 0 0 1 64 0v66z" fill="url(#mxptv1)" stroke="#9ff3ea" stroke-width="2" stroke-linejoin="round"/>'
			. '<path d="M25 116V51a25 25 0 0 1 50 0v65" fill="none" stroke="#9ff3ea" stroke-opacity=".5"/>'
			. '<path d="M25 44c4-3 8 3 12.5 0s8-3 12.5 0 8 3 12.5 0 8-3 12.5 0" fill="none" stroke="#dffdfa" stroke-width="1.3" stroke-linecap="round"/>'
			. '<g fill="none" stroke="#9ff3ea"><ellipse cx="50" cy="60" rx="20" ry="5" opacity=".8"/><ellipse cx="50" cy="73" rx="15" ry="4" opacity=".6"/><ellipse cx="50" cy="85" rx="10" ry="3" opacity=".45"/></g>'
			. '<circle class="li" cx="50" cy="99" r="14" fill="url(#mxptv2)"/><circle cx="50" cy="99" r="3" fill="#fff"/>'
			. '<path d="M50 22v29M44 45l6 7 6-7" fill="none" stroke="#fff" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>'
			. '<g fill="#fff" opacity=".7"><circle cx="36" cy="67" r="1.4"/><circle cx="65" cy="79" r="1.2"/><circle cx="39" cy="91" r="1"/></g></svg>';
	}
	if ( 'matrix' === $k ) { // Rastertor: das Raster der Matrix läuft auf eine Tür aus Licht zu, daneben schon die nächste Realität
		return $a . '<defs><linearGradient id="mxptm1" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#0f4433"/><stop offset="1" stop-color="#03110d"/></linearGradient><radialGradient id="mxptm2"><stop offset="0" stop-color="#fff"/><stop offset=".45" stop-color="#8ff0b8" stop-opacity=".8"/><stop offset="1" stop-color="#8ff0b8" stop-opacity="0"/></radialGradient></defs>'
			. '<ellipse cx="50" cy="123" rx="30" ry="4.5" fill="#6fe0a0" opacity=".45"/>'
			. '<rect x="18" y="10" width="64" height="106" rx="6" fill="url(#mxptm1)" stroke="#a6f5c8" stroke-width="2"/>'
			. '<g fill="#a6f5c8" opacity=".8"><rect x="26" y="16" width="1.6" height="9" rx=".8"/><rect x="33" y="20" width="1.6" height="14" rx=".8"/><rect x="72" y="16" width="1.6" height="12" rx=".8"/><rect x="66" y="22" width="1.6" height="7" rx=".8"/><rect x="26" y="32" width="1.6" height="6" rx=".8"/><rect x="72" y="36" width="1.6" height="8" rx=".8"/></g>'
			. '<g fill="none" stroke="#6fe0a0" stroke-width=".9" opacity=".8"><path d="M18 116L50 62L82 116M34 116L50 62L66 116M50 62V116"/><path d="M22.7 108h54.6M28.7 98h42.6M34.6 88h30.8M40 79h20M45 70.5h10"/></g>'
			. '<circle class="li" cx="50" cy="52" r="22" fill="url(#mxptm2)"/>'
			. '<rect x="47" y="30" width="18" height="28" rx="2" fill="none" stroke="#fff" stroke-dasharray="2 2.5" opacity=".85"/>'
			. '<rect x="39" y="34" width="18" height="28" rx="2" fill="#eafff3" fill-opacity=".92" stroke="#fff"/></svg>';
	}
	if ( 'ego' === $k ) { // Radtor: das Rad der Aspekte, in der Mitte der Beobachter
		return $a . '<defs><radialGradient id="mxpte1"><stop offset="0" stop-color="#fff"/><stop offset=".4" stop-color="#ffc89a" stop-opacity=".85"/><stop offset="1" stop-color="#ffc89a" stop-opacity="0"/></radialGradient><radialGradient id="mxpte2"><stop offset="0" stop-color="#6a3216"/><stop offset="1" stop-color="#170905"/></radialGradient></defs>'
			. '<ellipse cx="50" cy="123" rx="30" ry="4.5" fill="#ffb37a" opacity=".45"/>'
			. '<path d="M39 117l5-16h12l5 16z" fill="#c2703a" opacity=".75"/>'
			. '<circle cx="50" cy="60" r="42" fill="url(#mxpte2)" stroke="#ffc89a" stroke-width="2"/><circle cx="50" cy="60" r="30" fill="none" stroke="#ffc89a" stroke-opacity=".55"/>'
			. '<path d="M50 18v26M50 76v26M8 60h26M66 60h26M61.3 48.7l18.4-18.4M38.7 48.7L20.3 30.3M61.3 71.3l18.4 18.4M38.7 71.3L20.3 89.7" fill="none" stroke="#ffc89a" stroke-width=".9" opacity=".7"/>'
			. '<g stroke="#fff" stroke-width=".8"><circle cx="50" cy="30" r="3.4" fill="#f6d77a"/><circle cx="71.2" cy="38.8" r="3.4" fill="#ffb37a"/><circle cx="80" cy="60" r="3.4" fill="#7fe9dc"/><circle cx="71.2" cy="81.2" r="3.4" fill="#b9b7ff"/><circle cx="50" cy="90" r="3.4" fill="#f6d77a"/><circle cx="28.8" cy="81.2" r="3.4" fill="#ffb37a"/><circle cx="20" cy="60" r="3.4" fill="#7fe9dc"/><circle cx="28.8" cy="38.8" r="3.4" fill="#b9b7ff"/></g>'
			. '<circle class="li" cx="50" cy="60" r="18" fill="url(#mxpte1)"/>'
			. '<g fill="#fff"><circle cx="50" cy="54" r="5"/><path d="M41 72c0-8 4-11 9-11s9 3 9 11z"/></g></svg>';
	}
	// Spiegeltor: zwei versetzte Bögen, die Gestalt tritt aus sich heraus
	return $a . '<defs><linearGradient id="mxptd1" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#ffd0e4"/><stop offset="1" stop-color="#b0447d"/></linearGradient><radialGradient id="mxptd2"><stop offset="0" stop-color="#fff"/><stop offset=".5" stop-color="#ffd0e4" stop-opacity=".6"/><stop offset="1" stop-color="#f29ac0" stop-opacity="0"/></radialGradient></defs>'
		. '<ellipse cx="50" cy="123" rx="34" ry="4.5" fill="#f29ac0" opacity=".45"/>'
		. '<rect x="14" y="10" width="46" height="106" rx="23" fill="url(#mxptd1)" fill-opacity=".5" stroke="#ffd0e4" stroke-width="2"/>'
		. '<rect x="40" y="10" width="46" height="106" rx="23" fill="#f29ac0" fill-opacity=".14" stroke="#fff" stroke-width="1.6" stroke-dasharray="3 4"/>'
		. '<ellipse class="li" cx="50" cy="63" rx="10" ry="46" fill="url(#mxptd2)"/>'
		. '<g fill="#fff" opacity=".95"><circle cx="37" cy="48" r="6"/><path d="M27 82c0-13 4-22 10-22s10 9 10 22z"/></g>'
		. '<g fill="none" stroke="#fff" stroke-width="1.3" stroke-dasharray="2 2.5"><circle cx="63" cy="44" r="6"/><path d="M53 78c0-13 4-22 10-22s10 9 10 22z"/></g></svg>';
}
function mxp_tore_css() {
	static $da = false; if ( $da ) { return ''; } $da = true;
	return '<style>'
	. '.mxpt{position:relative;box-sizing:border-box;padding:12px 14px 14px;border-radius:18px;background:radial-gradient(ellipse at 50% 88%,#2b1557 0%,#130a30 55%,#080518 100%);border:1px solid rgba(255,255,255,.16);color:#fff;overflow:hidden;text-align:left}.mxpt *{box-sizing:border-box}.mxt-r>.mxpt{order:2;flex:0 0 auto}'
	. '.mxpt-k{display:flex;justify-content:space-between;align-items:baseline;gap:10px;margin:0 0 4px}.mxpt .mxpt-k a{color:#fff!important;text-decoration:none!important;font-weight:800;font-size:1.05rem;line-height:1.3}.mxpt-k span{font-size:.7rem;letter-spacing:.12em;text-transform:uppercase;color:#f3d27a;font-weight:700;white-space:nowrap}'
	. '.mxpt-r{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:6px;align-items:start}'
	. '.mxpt .mxpt-p{position:relative;display:flex;flex-direction:column;align-items:center;gap:1px;min-width:0;padding:2px 0;text-align:center;color:#fff!important;text-decoration:none!important;-webkit-tap-highlight-color:transparent}'
	. '.mxpt-p>svg{display:block;width:100%;max-width:104px;height:auto;transition:transform .25s ease;overflow:visible}.mxpt a.mxpt-p:hover>svg,.mxpt a.mxpt-p:focus-visible>svg{transform:translateY(-3px) scale(1.05)}'
	. '.mxpt-p b{font-size:.86rem;line-height:1.15;color:#fff;font-weight:800}.mxpt-p small{font-size:.72rem;line-height:1.15;color:rgba(255,255,255,.82);min-height:1.15em}'
	. '.mxpt-l{position:absolute;top:0;right:6%;width:22px;height:22px;border-radius:50%;background:#120c2e;border:1px solid rgba(243,210,122,.85);display:grid;place-items:center}.mxpt-l svg{width:12px;height:12px;display:block}'
	. '.mxpt-p .li{animation:mxptli 4.5s ease-in-out infinite}.mxpt-p:nth-child(2) .li{animation-delay:-.9s}.mxpt-p:nth-child(3) .li{animation-delay:-1.8s}.mxpt-p:nth-child(4) .li{animation-delay:-2.7s}.mxpt-p:nth-child(5) .li{animation-delay:-3.6s}.mxpt-p:nth-child(6) .li{animation-delay:-.5s}@keyframes mxptli{50%{opacity:.6}}'
	. '.mxpt-n{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px;margin-top:10px}'
	. '.mxpt .mxpt-n>a.rp,.mxa.mxn.mxn-t .mxpt .mxpt-n>a.rp,.mxa.mxn .mxpt .mxpt-n>a.rp{background:linear-gradient(160deg,#17684a,#0b3326)!important;border-color:#5ff0a4!important;color:#d8ffe9!important;box-shadow:0 0 16px rgba(95,240,164,.4)}.mxpt .mxpt-n>a.rp .rp-t{color:#e4fff0!important;opacity:1!important}.mxpt .mxpt-n>a.rp .rp-t small{color:#9df5c4!important;opacity:1!important}.mxpt .mxpt-n .rp-t{display:flex;flex-direction:column;align-items:flex-start;line-height:1.1}.mxpt .mxpt-n .rp-t small{font-size:.62rem;font-weight:800;opacity:.85;white-space:nowrap}.mxpt-z{margin:8px 0 0;text-align:center;font-size:.72rem;color:#9df5c4}'
	. '.mxpt .mxpt-n>*{display:flex;align-items:center;justify-content:center;gap:6px;min-height:44px;padding:4px 6px;border-radius:12px;background:rgba(255,255,255,.08)!important;border:1px solid rgba(243,210,122,.55);color:#fff!important;font-weight:700;font-size:.86rem;line-height:1.1;text-decoration:none!important;white-space:nowrap;min-width:0}.mxpt-n svg{width:16px;height:16px;flex:none}.mxpt-n svg.sl{width:13px;height:13px}'
	. '.mxpt.gr{max-width:780px;margin:14px auto 0;padding:18px 18px 20px;border-radius:24px}.mxpt.gr .mxpt-r{gap:10px}.mxpt.gr .mxpt-p>svg{max-width:132px}.mxpt.gr .mxpt-p b{font-size:1rem}.mxpt.gr .mxpt-p small{font-size:.8rem}.mxpt.gr .mxpt-n{margin-top:16px}'
	. '@media(max-width:560px){.mxpt-r,.mxpt.gr .mxpt-r{grid-template-columns:repeat(3,minmax(0,1fr))}.mxpt,.mxpt.gr{padding:10px 6px 12px}.mxpt-k{padding:0 4px}.mxpt-r,.mxpt.gr .mxpt-r{gap:8px 2px}.mxpt-p b,.mxpt.gr .mxpt-p b{font-size:.78rem}.mxpt-p small,.mxpt.gr .mxpt-p small{font-size:.6rem}.mxpt-l{width:18px;height:18px;right:0}.mxpt-l svg{width:10px;height:10px}.mxpt-n{gap:5px}.mxpt .mxpt-n>*{font-size:.72rem;gap:4px;padding:4px 2px}.mxpt-n .zu svg.ic{display:none}}'
	// Computer, normale Startseite: die Kachel gehört in die rechte Spalte unter den Matrixblogger (nicht links unter den Orbit)
	. '@media(min-width:1000px){.mxa.mxn:not(.mxn-t) .mxpt{grid-column:2!important;grid-row:6!important;align-self:start;margin:0!important}.mxa.mxn:not(.mxn-t) .mxo-w{grid-row-end:7!important}}'
	. '.mxpt button.mxpt-p,.mxpt button.mxpt-p:hover,.mxpt button.mxpt-p:focus{background:none!important;border:0!important;box-shadow:none!important;padding:2px 0!important;margin:0!important;width:100%;font:inherit;cursor:pointer;border-radius:14px!important}.mxpt .mxpt-n>button,.mxpt .mxpt-n>button:hover,.mxpt .mxpt-n>button:focus{font-family:inherit;cursor:pointer;width:100%;margin:0!important;border:1px solid rgba(243,210,122,.55)!important;border-radius:12px!important;box-shadow:none!important}'
	. '.mxpt-h{position:absolute;left:50%;top:46%;transform:translate(-50%,-50%);z-index:3;padding:12px 22px;border-radius:14px;background:#f3d27a;color:#2a1c00;font-weight:800;font-size:1rem;white-space:nowrap;box-shadow:0 8px 28px rgba(0,0,0,.5);opacity:0;pointer-events:none;transition:opacity .2s}.mxpt-h.an{opacity:1}'
	// Startseite am Handy und in der App: kompakter, damit die Übersicht ohne Scrollen passt (keine Kopfzeile, keine Unterzeilen, niedrigere Knöpfe)
	. '@media(max-width:999px){.mxa.mxn .mxpt .mxpt-z{display:none!important}.mxa.mxn .mxpt .rp-t{align-items:center!important}.mxa.mxn .mxpt{padding:8px 6px 8px!important}.mxa.mxn .mxpt .mxpt-k,.mxa.mxn .mxpt .mxpt-p small{display:none!important}.mxa.mxn .mxpt .mxpt-p>svg{max-width:66px}.mxa.mxn .mxpt .mxpt-n{margin-top:6px}.mxa.mxn .mxpt .mxpt-n>*{min-height:40px}}'
	. '@media(prefers-reduced-motion:reduce){.mxpt-p .li{animation:none}.mxpt-p>svg{transition:none}}'
	. '</style>';
}
function mxp_tore_html( $gross = false ) {
	if ( ! is_user_logged_in() ) { return ''; }
	$akt = function_exists( 'mxu_aktive_reihen' ) ? mxu_aktive_reihen() : array();
	$start = mxp_url( 'uebung' );
	// Solange das Mentor Portal noch nicht verkauft wird, tragen alle sechs Portale ein Schloss (Option mxp_tore_schloss = 0 schaltet das ab)
	$alle_zu = '0' !== (string) get_option( 'mxp_tore_schloss', '1' ) && ! in_array( 'portal', mxp_freigaben(), true ); // seit 1.553.3: Schloss richtet sich nach Kauf und Freigabe, nicht mehr nach Admin
	$dk = function_exists( 'mxdk_ok' ) && mxdk_ok() && function_exists( 'mxbo_url' );
	$td = function_exists( 'mxtd_ok' ) && mxtd_ok() && function_exists( 'mxkt_url' );
	$an = function_exists( 'mxan_zugang' ) && mxan_zugang() && function_exists( 'mxan_karte_html' );
	$tore = array(
		array( 'wandel', 'Wandel', 'mit Alma', mxp_hat_zugang( 'wandel' ) ? mxp_url( 'transformation' ) : '' ),
		array( 'durchlauf', 'Deep Dive', 'mit Alma', $dk ? mxp_teil_url( 'deepdive' ) : '' ),
		array( 'wissen', 'Matrixxer AI Mind', 'Gespräche mit Matrixxer', mxp_hat_zugang( 'wissen' ) ? mxp_url( 'wissen' ) : '' ),
		array( 'klartraum', 'Klartraum', 'mit Luna', mxp_hat_zugang( 'klartraum' ) ? mxp_url( 'klartraum' ) : '' ),
		array( 'astral', 'Astral&shy;reisen', 'mit Luna', isset( $akt['astral'] ) ? mxco_url( array( 'ansicht' => 'uebung', 'reihe' => 'astral' ) ) : '' ),
		array( 'dissoziation', 'Dissozia&shy;tion', '', isset( $akt['dissoziation'] ) ? mxco_url( array( 'ansicht' => 'uebung', 'reihe' => 'dissoziation' ) ) : '' ),
	);
	$adm = current_user_can( 'manage_options' );
	$schloss = '<svg viewBox="0 0 24 24" fill="none" stroke="#f3d27a" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>';
	$h = mxp_tore_css() . '<section class="mxpt' . ( $gross ? ' gr' : '' ) . '" aria-label="Mentor Portal">';
	if ( ! $gross ) { $h .= '<div class="mxpt-k">' . ( $adm ? '<a href="' . esc_url( $start ) . '">Mentor Portal</a>' : '<a aria-disabled="true" style="pointer-events:none">Mentor Portal</a>' ) . '<span>Sechs Portale</span></div>'; }
	$h .= '<div class="mxpt-r">';
	foreach ( $tore as $t ) {
		$zu = $alle_zu || '' === $t[3]; $u = $t[3]; // ohne Zugang: Antippen zeigt „Ab 2027 verfügbar“
		$in = mxp_tor_svg( $t[0] ) . ( $zu ? '<span class="mxpt-l" role="img" aria-label="gesperrt">' . $schloss . '</span>' : '' ) . '<b>' . $t[1] . '</b><small>' . esc_html( $t[2] ) . '</small>';
		$h .= '' !== $u ? '<a class="mxpt-p t-' . $t[0] . ( $zu ? ' zu' : '' ) . '" href="' . esc_url( $u ) . '">' . $in . '</a>' : '<button type="button" class="mxpt-p t-' . $t[0] . ' zu" data-mxpt-zu="1">' . $in . '</button>';
	}
	$h .= '</div>';
	$neben = array(
		array( 'Meine Analyse mit Alma', $an ? mxp_url( 'analyse' ) : '', $an, '<path d="M4 19V5"/><path d="M4 19h16"/><path d="M8 15l3.5-4 3 2.5L19 8"/>' ),
		array( 'Traumdeutung mit Luna', $td ? mxkt_url( array( 'v' => 'deutung' ) ) : '', $td, '<path d="M2.5 12s3.5-6 9.5-6 9.5 6 9.5 6-3.5 6-9.5 6-9.5-6-9.5-6z"/><circle cx="12" cy="12" r="2.5"/>' ),
		array( 'Ruhepol', function_exists( 'mxst_voll' ) && mxst_voll() && function_exists( 'mxst_url' ) ? mxst_url() : home_url( '/produkt/nervensystem-beruhigen-ruhepol/' ), function_exists( 'mxst_voll' ) && mxst_voll(), '<circle cx="12" cy="12" r="8.5"/><circle cx="12" cy="12" r="2.5"/>' ),
	);
	$h .= '<div class="mxpt-n">';
	foreach ( $neben as $n ) {
		$u = $n[1]; // ohne Zugang: Antippen zeigt „Ab 2027 verfügbar“ (Ruhepol führt zur Produktseite)
		$rp = 'Ruhepol' === $n[0];  // Ruhepol ist schon da: goldene Füllung, kein Schloss
		$in = '<svg class="ic" viewBox="0 0 24 24" fill="none" stroke="' . ( $rp ? '#7dffb8' : '#f3d27a' ) . '" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $n[3] . '</svg>' . ( $rp ? '<span class="rp-t">' . esc_html( $n[0] ) . '<small>' . ( $n[2] ? 'Dein Ruhepol &#10003;' : 'Bereits verfügbar' ) . '</small></span>' : esc_html( $n[0] ) ) . ( $n[2] || $rp ? '' : str_replace( '<svg ', '<svg class="sl" ', str_replace( 'aria-hidden="true"', 'role="img" aria-label="gesperrt"', $schloss ) ) );
		$h .= '' !== $u ? '<a' . ( $rp ? ' class="rp"' : ( $n[2] ? '' : ' class="zu"' ) ) . ' href="' . esc_url( $u ) . '">' . $in . '</a>' : '<button type="button" class="zu" data-mxpt-zu="1">' . $in . '</button>';
	}
	$h .= '</div><p class="mxpt-z">Ruhepol bereits verfügbar &middot; alle weiteren Bereiche ab 2027</p><div class="mxpt-h" role="status" aria-live="polite">Ab 2027 verfügbar</div></section>';
	return $h . '<script>(function(){if(window.mxptJs)return;window.mxptJs=1;var t;document.addEventListener("click",function(e){var b=e.target.closest?e.target.closest("[data-mxpt-zu]"):null;if(!b)return;e.preventDefault();var h=b.closest(".mxpt").querySelector(".mxpt-h");if(!h)return;h.classList.add("an");clearTimeout(t);t=setTimeout(function(){h.classList.remove("an")},2600)})})();</script>';
}

// Portale mit zwei Teilen (seit 1.532.0): Deep Dive enthält Ego & Aspekte, Dissoziation enthält Matrix & Realität.
// Beide Teile stehen auf derselben Portal-Seite, oben wählt man den Teil. Vorerst nur für die Leitung (alle Mentor-Portal-Bereiche sind noch geschlossen).
function mxp_teile() {
	return array(
		'deepdive'     => array( 'Deep Dive', '#4fd6cf', array( '' => array( 'Deep Dive', 'Das geführte Gespräch' ), ) ),
		'dissoziation' => array( 'Dissoziation', '#e7a3c4', array( '' => array( 'Dissoziation', 'Die Übungsreihe' )) ),
	);
}
// ---------------------------------------------------------------------------
// Seit 1.689.0: Einführung "Worum geht es hier?" oben in jedem Bereich des Mentor Portals (gleicher Aufbau überall, Fachbegriffe erklärt)
// ---------------------------------------------------------------------------
function mxp_intro_daten() {
	return array(
		'alma' => array( 'Wandel mit Alma', 'Alma ist deine persönliche Begleiterin für die innere Arbeit. Du sprichst mit ihr, und sie merkt sich, was dich trägt und was dich noch hält.', 'Du erkennst Muster und alte Sätze, die dich bremsen, und baust Schritt für Schritt neue, tragende Sätze und Stärken auf.',
			array( array( 'Sprechen', 'Frei mit Alma reden, über einen Eintrag (zum Beispiel einen Trigger) oder ein eigenes Thema in fünf Phasen durchgehen.' ), array( 'Festhalten', 'Alma schlägt vor, was festgehalten wird. Du bestätigst, was stimmt.' ), array( 'Sehen', 'Unter „Mein Raum“ siehst du deine Sätze, Stärken und deinen Verlauf.' ) ),
			'Trigger = eine plötzliche Reaktion, die du so nicht wolltest. Glaubenssatz = ein Satz, den du für wahr hältst, auch wenn er dich bremst.', 'Jeder von uns trägt Themen mit sich herum: alte Ängste, Blockaden, Sätze, die uns klein halten, und Muster, die sich immer wieder zeigen. Wie die Raupe, die am Boden kriecht und nur ihren kleinen Ausschnitt der Welt kennt.\n\nIn Wandel mit Alma bekommt all das endlich einen Platz. Alma hört dir zu, merkt sich, was dich bewegt, und begleitet dich Schritt für Schritt dabei, deine Themen zu verstehen und zu integrieren, statt sie weiter zu verdrängen oder gegen sie anzukämpfen. Was du ansiehst und annimmst, verliert seine Macht über dich.\n\nMit jedem Thema, das sich löst, wird es in dir leichter und weiter. Du reagierst anders, du fühlst dich freier, du wächst. Irgendwann spürst du: Die Raupe ist nicht mehr da. Du hast Flügel, und du bestimmst, wohin du fliegst.' ),
		'deepdive' => array( 'Deep Dive mit Alma', 'Geführte Gespräche mit Alma in fünf Stationen. Sie stellt immer nur eine Frage und hält fest, was du sagst. Geh alle nacheinander durch oder wähle, was heute passt.', 'Du gehst einem Auslöser, einem inneren Anteil oder deinen Glaubenssätzen auf den Grund und siehst, was dahinter liegt.',
			array( array( 'Kompletter Deep Dive', 'Alle fünf Stationen, eine baut auf der anderen auf.', 'raum=ddkomplett' ), array( '1 · Trigger verarbeiten', 'Etwas hat dich getroffen: vom Auslöser bis zur Lösung.', 'raum=deepdive&dd=1' ), array( '2 · Die zwei Seiten eines Aspekts', 'Welche Angst er tarnt und welche Stärke in ihm steckt.', 'raum=ddzs' ), array( '3 · Alle Glaubenssätze', 'Auch die kleinen und versteckten Sätze finden.', 'raum=deepdive&dd=3' ), array( '4 · Aspektarbeit', 'Dein Rad, deine Aspekte und das Gespräch mit ihnen.', 'raum=ddasp' ), array( '5 · Widerstände', 'Erkennen, wogegen du dich wehrst, und es auflösen.', 'raum=ddws' ) ),
			'Aspekt = ein innerer Anteil von dir (zum Beispiel der Kontrollierende). Trigger = eine plötzliche Reaktion. Glaubenssatz = ein Satz, den du für wahr hältst. Widerstand = etwas, wogegen du dich innerlich wehrst. Beobachter = der Teil von dir, der alles bemerkt.', 'Vieles, was du denkst, fühlst und tust, läuft nicht wirklich von dir aus, sondern wie ein Programm ab. Seit deiner Kindheit haben sich in dir Muster angesammelt: Sätze wie „Ich muss alles kontrollieren“, „Ich bin nicht genug“ oder „Ich darf niemanden enttäuschen“. Sie laufen im Hintergrund, steuern deine Reaktionen und halten dich klein, oft ohne dass du es merkst.\n\nDer Deep Dive hilft dir, das zu durchschauen. Du lernst deine inneren Anteile kennen (die Aspekte), erkennst, welcher gerade am Steuer sitzt, welche Angst hinter ihm steckt und welche Stärke in ihm liegt. Schritt für Schritt bereinigst du diese Programme, statt dich weiter von ihnen lenken zu lassen.\n\nDas Ego ist dabei kein Gegner und keine Person in dir. Es ist ein Werkzeug. Wenn du es durchschaut hast, kannst du es gezielt nutzen und kontrollieren, statt von ihm kontrolliert zu werden. Am Ende wirst du zum Beobachter, der ruhig zuschaut, bewusst entscheidet und seine Realität wirklich selbst gestaltet.' ),
		'luna' => array( 'Klartraum mit Luna', 'Luna begleitet dich Schritt für Schritt zum Klartraum, also zu einem Traum, in dem du merkst, dass du träumst.', 'Du erinnerst dich besser an deine Träume, lernst Techniken und übst, im Traum bewusst zu bleiben.',
			array( array( 'Lernen', 'Du gehst den Lehrplan in deinem Tempo durch.' ), array( 'Üben', 'Luna gibt dir Übungen und Techniken für den Alltag und die Nacht.' ), array( 'Sprechen', 'Du kannst Luna jederzeit Fragen zu deinem Weg stellen.' ) ),
			'Klartraum = ein Traum, in dem du weißt, dass du träumst.', 'Fast jede Nacht verbringen wir in einer Welt, die wir kaum kennen. Wir träumen, erinnern uns nicht und halten das, was dort geschieht, für Zufall. Dabei sind Träume ein Raum, in dem dein Bewusstsein ganz frei sein kann.\n\nEin Klartraum ist der Moment, in dem du mitten im Traum erkennst: Ich träume. Ab da bist du nicht mehr Zuschauer, sondern wach in einer Welt, die du selbst erschaffst. Du kannst fliegen, Orte besuchen, dir Fragen stellen und dich im Traum selbst besser kennenlernen.\n\nLuna begleitet dich auf diesem Weg. Sie führt dich Schritt für Schritt von der Traumerinnerung über die Techniken bis zu deinem ersten bewussten Traum, in deinem Tempo, auch wenn du noch nie einen Klartraum hattest. Jede Nacht wird so zu einer Einladung.' ),
		'dissoziation' => array( 'Erwachen mit Cognitus', 'Cognitus führt dich dahin, dein Ich als etwas zu erkennen, das du nicht bist, und die Welt um dich als Simulation zu sehen, die nicht von selbst existiert.', 'Du trittst einen Schritt zurück, siehst das Spiel von außen und erkennst, wer das alles bemerkt. Das gibt dir Abstand zu Gedanken, Rollen und Geschichten.',
			array( array( 'Erkennen', 'Du lernst, dein Ich, deine Rollen und deine Geschichte als etwas zu sehen, das du hast, aber nicht bist.' ), array( 'Beobachten', 'Du übst, dich selbst und die Welt aus der Beobachter-Position zu sehen.' ), array( 'Sprechen', 'Du kannst Cognitus jederzeit Fragen stellen und dir Schritt für Schritt zeigen lassen, wo du anfangen kannst.' ) ),
			'Dissoziation = einen Schritt zurücktreten und das eigene Erleben von außen sehen. Simulation = die Welt als Bild im Bewusstsein, nicht als etwas, das für sich allein existiert. Beobachter = der Teil von dir, der alles bemerkt.', 'Die meiste Zeit leben wir mitten im Spiel: Wir halten unsere Gedanken für uns, unsere Rolle für unser Wesen und die Welt für das, was sie von außen zu sein scheint. Dabei ist da immer jemand, der das alles bemerkt.\n\nDissoziation heißt hier nicht, wegzulaufen oder abzuschalten. Sie heißt, einen Schritt zurückzutreten und zu erkennen: Das Ich, mit dem ich mich verwechsle, bin nicht ich. Und die Welt, die ich erlebe, ist ein Bild, das im Bewusstsein entsteht, eine Simulation, die nicht wirklich existiert.\n\nCognitus begleitet dich auf diesem Weg. Er ist ein ruhiger, weiser Lehrer, der dir keine Antworten aufdrängt, sondern dich einlädt hinzuschauen. Er erklärt dir alle Begriffe, gibt dir kleine Übungen zum Beobachten und bleibt in deinem Tempo, auch wenn dir das Thema ganz neu ist.' ),
		'dissokurs' => array( 'Dissoziation mit Cognitus', 'Der geführte Kurs, in dem du Schritt für Schritt lernst, dein Denken anzuhalten und zum Beobachter in dir zu werden.', 'Du übst Gedankenstille, erkennst die Tarnungen deines Verstandes und kommst sicher wieder zurück. Mit der Zeit entsteht Distanz zu Gedanken, Rollen und Geschichten.',
			array( array( 'Üben', 'Fünfzehn Stufen mit je einer Übung und Praxis-Tagen.' ), array( 'Sprechen', 'Cognitus führt dich durch jede Stufe und beantwortet alle Fragen.' ), array( 'Festhalten', 'Du schreibst deine Erkenntnisse zu jeder Stufe auf.' ) ),
			'Dissoziation = hier Gedankenstille: das Denken anhalten und den Beobachter bemerken. Reine Zeit = die Zeit ohne ein einziges Wort oder Bild im Kopf. Zurücknahme = der Schritt aus dem Alltag heraus, bei dem du alles wie von außen siehst.', 'Fast immer denken wir ohne Pause. Ein Gedanke zieht den nächsten nach, und wir halten diesen Strom für uns selbst. Dissoziation heißt hier das Gegenteil: für eine Weile nicht zu denken und zu bemerken, wer dann noch da ist.\n\nDas ist die stärkste und zugleich schwerste Technik. Darum übst du sie mit Cognitus in kleinen Schritten: erst das sichere Zurückkommen, dann die ersten Sekunden ohne Wort, später Minuten. Wer eine bis drei Minuten reine Zeit schafft, erlebt oft die Zurücknahme, einen Schritt heraus aus der Rolle und dem Drama des Alltags.\n\nCognitus ist dein ruhiger Führer. Er erklärt dir jeden Begriff, gibt dir pro Gespräch eine Übung und bleibt in deinem Tempo, auch wenn du noch nie dissoziiert hast.' ),
		'astralkurs' => array( 'Astralreisen mit Luna', 'Der geführte Kurs, in dem du Schritt für Schritt lernst, deinen Körper zu verlassen und eine Astralreise wirklich zu erleben.', 'Du übst Entspannung, Gedankenstille und Vibration, testest Austrittstechniken und gehst am Ende echte Reisen, live geführt von Luna.',
			array( array( 'Lernen', 'Acht Klassen mit Lektionen und Trainings mit Check-in.' ), array( 'Reisen', 'Luna führt dich live Schritt für Schritt bis zur Rückkehr.' ), array( 'Festhalten', 'Dein Protokoll zeigt, welche Technik bei dir trägt.' ) ),
			'Astralreise = das Bewusstsein löst sich vom Körper und nimmt von außen wahr. Vibration = ein Summen im Körper vor dem Lösen. Rückkehr-Anker = dein Wort und deine Geste, mit denen du jederzeit sicher zurückkommst.', 'Viele Menschen spüren irgendwann etwas: Schweben beim Einschlafen, Kribbeln, Vibrationen, das Gefühl, neben dem Körper zu sein. Meist geht es vorbei, bevor man weiß, was geschieht.\n\nIn diesem Kurs lernst du, diese Schwelle bewusst zu betreten. Luna führt dich von der sicheren Rückkehr über Entspannung, Gedankenstille und die Vibration bis zu den Austrittstechniken, auch den ungewöhnlicheren. Jede Stufe des Lösens zählt als Ergebnis.\n\nAm Ende steht die geführte Reise: Luna begleitet dich live, Schritt für Schritt, vom Hinlegen bis zur Rückkehr. So wird aus Wissen eine Erfahrung, die du selbst erlebst.' ),
		'aimind' => array( 'Matrixxer AI Mind', 'Hier stellst du Fragen an das gesammelte Wissen von Nicki und Jonathan aus Blog und Videos. Die Antworten kommen in der Sprache von Matrixxer.', 'Du bekommst schnell eine verständliche Antwort, ohne selbst alle Artikel und Videos durchsuchen zu müssen.',
			array( array( 'Fragen', 'Schreib deine Frage in eigenen Worten.' ), array( 'Lesen', 'Du bekommst eine Antwort mit Hinweisen auf die Quellen.' ), array( 'Vertiefen', 'Stell Nachfragen oder öffne die Quelle.' ) ),
			'' ),
		'analyse' => array( 'Meine Analyse mit Alma', 'Die Analyse wertet die Daten aus, die du freigegeben hast (zum Beispiel Logbuch, Träume, Aspekte), und zeigt dir, was darin steckt.', 'Du erkennst Muster, die dir im Alltag entgehen, und siehst deine Entwicklung. Du bekommst höchstens drei Punkte zum Dranbleiben.',
			array( array( 'Freigeben', 'Du bestimmst, welche Daten die KI lesen darf.' ), array( 'Auswerten', 'Die Analyse wird geschrieben, alle 7 Tage ist eine neue möglich.' ), array( 'Nachlesen', 'Jede Analyse bleibt gespeichert unter „Vergangene Analysen“.' ) ),
			'Aspekt = ein innerer Anteil von dir. Glaubenssatz = ein Satz, den du für wahr hältst.' ),
	);
}
// 1.702.1 Alma und Luna zeigen ihr Gesicht mit Hintergrund oben auf ihrer Seite
function mxp_intro_gesicht_css() {
	static $done = false; if ( $done ) { return ''; } $done = true;
	$u = function ( $p ) { return esc_url( plugins_url( 'img/' . $p, MXC_FILE ) ); };
	return '<style>.mxin-tg{display:block;margin:10px 0 0;padding:6px 16px;border-radius:999px;border:1px solid #8a7440;background:rgba(217,185,95,.1);color:#ebd38f;-webkit-text-fill-color:#ebd38f;font-size:.82rem;font-weight:700;cursor:pointer}.mxin .mxin-kurz{display:none}.mxin.mxin-zu .mxin-kurz{display:block!important}.mxin.mxin-zu small,.mxin.mxin-zu div.mxin-id,.mxin.mxin-zu p:not(.mxin-kurz),.mxin.mxin-zu ol:not(.mxin-hatgo),.mxin.mxin-zu li span{display:none!important}.mxin.mxin-zu li:not(.mxin-go){display:none!important}.mxin.mxin-zu{padding-bottom:14px!important}.mxin.mxin-zu .mxin-kurz{margin:0 0 4px}.mxin-alma,.mxin-luna,.mxin-cognitus{position:relative;overflow:hidden;min-height:150px;padding-right:150px!important;background-size:cover!important;background-position:center!important}'
		. '.mxin-alma{background:linear-gradient(90deg,rgba(11,8,24,.93) 45%,rgba(11,8,24,.55)),url(' . $u( 'wandel/bg.webp' ) . ') center/cover!important}'
		. '.mxin-luna{background:linear-gradient(90deg,rgba(11,8,24,.93) 45%,rgba(11,8,24,.55)),url(' . $u( 'luna/bg.webp' ) . ') center/cover!important}'
		. '.mxin-cognitus{background:linear-gradient(90deg,rgba(11,8,24,.94) 45%,rgba(40,50,110,.55)),radial-gradient(circle at 85% 40%,#7f93e6 0,#1b1f4d 60%,#0b0818 100%)!important}'
		. '.mxin-cognitus .mxin-face{background-image:url(' . $u( 'cognitus.jpg' ) . ');box-shadow:0 0 30px rgba(170,190,255,.8);border-color:#cfd9ff}'
		. '.mxin-face{position:absolute;top:14px;right:16px;width:120px;height:120px;border-radius:50%;border:3px solid #d9b95f;background-size:cover;background-position:center 30%}'
		. '.mxin-alma .mxin-face{background-image:url(' . $u( 'alma-bild2.jpg' ) . ');box-shadow:0 0 30px rgba(255,214,120,.7)}'
		. '.mxin-luna .mxin-face{background-image:url(' . $u( 'luna-gesicht.jpg' ) . ');box-shadow:0 0 30px rgba(140,160,255,.7)}'
		. 'html body .mxp-ddk{position:relative}html body .mxp-ddk-face{position:absolute;top:10px;right:14px;width:72px;height:72px;border-radius:50%;border:3px solid #d9b95f;background:url(' . $u( 'alma-bild2.jpg' ) . ') center 30%/cover;box-shadow:0 0 24px rgba(255,214,120,.7)}html body .mxp-ddk{padding-right:100px!important;min-height:86px}'
		. '@media(max-width:700px){.mxin-alma,.mxin-luna,.mxin-cognitus{padding-right:18px!important;padding-top:104px!important}.mxin-face{width:80px;height:80px;top:12px;right:50%;margin-right:-40px}.mxin-tg{margin:12px auto 0}.mxin.mxin-zu ol.mxin-hatgo{grid-template-columns:none!important;grid-auto-flow:column;grid-auto-columns:minmax(0,1fr);gap:8px!important;margin:10px 0 0!important}.mxin.mxin-zu li.mxin-go{padding:0!important}.mxin.mxin-zu li.mxin-go a{padding:10px 6px!important;text-align:center}}}</style>';
}
function mxp_intro_knopf( $key, $zu ) {
	return '<button type="button" class="mxin-tg" data-k="' . esc_attr( $key ) . '" onclick="var c=this.closest(\'.mxin\'),z=c.classList.toggle(\'mxin-zu\');this.textContent=z?\'Mehr anzeigen ▾\':\'Einklappen ▴\';try{document.cookie=\'mxin_zu_\'+this.getAttribute(\'data-k\')+\'=\'+(z?\'1\':\'\')+\';path=/;max-age=\'+(z?31536000:0)+\';SameSite=Lax\'}catch(e){}">' . ( $zu ? 'Mehr anzeigen ▾' : 'Einklappen ▴' ) . '</button>';
}
function mxp_intro_html( $key ) {
	$d = mxp_intro_daten(); if ( ! isset( $d[ $key ] ) ) { return ''; } $x = $d[ $key ];
	// Seit 1.918.0: bei Alma und Luna am Handy einklappbar; nach dem ersten Einklappen bleibt es eingeklappt (Cookie), nur Bild und die Kacheln bleiben sichtbar
	$tg = in_array( $key, array( 'alma', 'luna' ), true ); $zu = $tg && ! empty( $_COOKIE[ 'mxin_zu_' . $key ] ); // seit 1.925.0: Knopf oben; standardmäßig aufgeklappt, wer einmal zugeklappt hat, behält es zugeklappt (Bild, Titel, ein kurzer Satz)
	$pal = array( '#d9b95f', '#7fb98a', '#7aa7e0', '#a493e6' ); if ( count( $x[3] ) > 4 ) { $pal[] = '#6fc3b8'; $pal[] = '#c9c3da'; } $st = ''; foreach ( $x[3] as $i => $s ) { $fc = ' style="--c:' . $pal[ $i % count( $pal ) ] . '"';
		if ( ! empty( $s[2] ) && function_exists( 'mxtf_url' ) ) { $pq = array(); parse_str( $s[2], $pq ); $st .= '<li class="mxin-go"' . $fc . '><a data-p="' . esc_attr( $s[2] ) . '" href="' . esc_url( function_exists( 'mxb_dd_url' ) && 0 === strpos( $s[2], 'raum=' ) && 0 !== strpos( $s[2], 'raum=heute' ) ? mxb_dd_url( $pq ) : mxtf_url( $pq ) ) . '"><b>' . esc_html( $s[0] ) . '&nbsp;›</b><span>' . esc_html( $s[1] ) . '</span></a></li>'; }
		else { $st .= '<li' . $fc . '><b>' . esc_html( $s[0] ) . '</b><span>' . esc_html( $s[1] ) . '</span></li>'; }
	}
	return '<style>.mxin{box-sizing:border-box;margin:0 0 14px;padding:16px 18px;border-radius:18px;background:linear-gradient(180deg,#171030,#0b0818);border:1px solid #8a7440;box-shadow:0 0 18px rgba(217,185,95,.12);color:#f1ecff;text-align:left}.mxin *{box-sizing:border-box}.mxin small{display:block;font-size:.72rem;font-weight:800;letter-spacing:.14em;text-transform:uppercase;color:#ebd38f}.mxin h3{margin:3px 0 8px;font-size:1.2rem;color:#fff;-webkit-text-fill-color:#fff}.mxin p{margin:0 0 7px;font-size:.95rem;line-height:1.5;color:#e6dfff;-webkit-text-fill-color:#e6dfff}.mxin p b{color:#ebd38f;-webkit-text-fill-color:#ebd38f}.mxin ol{list-style:none;margin:10px 0 8px;padding:0;display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px}.mxin ol.mxin-4{grid-template-columns:repeat(2,minmax(0,1fr))}.mxin ol{margin:14px 0 12px;gap:12px}.mxin details.mxin-dt{margin:12px 0 0}.mxin details.mxin-dt summary{padding:10px 14px;border-radius:12px;border:1px solid #8a7440;background:rgba(217,185,95,.1);color:#ebd38f;-webkit-text-fill-color:#ebd38f;font-weight:700;cursor:pointer}.mxin details.mxin-dt div.mxin-id{margin:10px 0 0}.mxin div.mxin-id{margin:0 0 12px}.mxin li{--c:#d9b95f;padding:12px 14px;border-radius:14px;background:rgba(255,255,255,.04);border:1px solid var(--c);border-top:5px solid var(--c);box-shadow:0 0 12px rgba(0,0,0,.25)}.mxin li b{display:block;margin:0 0 4px;font-size:.95rem;color:var(--c);-webkit-text-fill-color:var(--c)}.mxin li span{display:block;font-size:.86rem;line-height:1.4;color:#e6dfff;-webkit-text-fill-color:#e6dfff}.mxin div.mxin-id>b{display:block;margin:0 0 6px;font-size:.78rem;letter-spacing:.12em;text-transform:uppercase;color:#ebd38f;-webkit-text-fill-color:#ebd38f}.mxin div.mxin-id{padding:12px 14px;border-radius:12px;background:rgba(217,185,95,.1);border-left:3px solid #d9b95f;font-size:1rem}.mxin li.mxin-go a{display:block;padding:12px 14px;border-radius:12px;text-decoration:none;color:inherit}.mxin li.mxin-go{padding:0}.mxin li.mxin-go a:hover{background:rgba(255,255,255,.07)}.mxin .mxin-b{margin:6px 0 0;font-size:.85rem;color:#cfc6f3;-webkit-text-fill-color:#cfc6f3}@media(max-width:700px){.mxin ol{grid-template-columns:1fr}.mxin ol.mxin-6{grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}.mxin ol.mxin-6 b{font-size:.88rem;overflow-wrap:break-word;hyphens:manual}}</style>'
		. mxp_intro_gesicht_css() . '<div class="mxin' . ( $zu ? ' mxin-zu' : '' ) . ( in_array( $key, array( 'alma', 'luna', 'deepdive', 'dissoziation', 'dissokurs', 'astralkurs' ), true ) ? ' mxin-' . ( 'deepdive' === $key ? 'alma' : ( in_array( $key, array( 'dissoziation', 'dissokurs' ), true ) ? 'cognitus' : ( 'astralkurs' === $key ? 'luna' : $key ) ) ) : '' ) . '" role="note">' . ( in_array( $key, array( 'alma', 'luna', 'deepdive', 'dissoziation', 'dissokurs', 'astralkurs' ), true ) ? '<div class="mxin-face" aria-hidden="true"></div>' : '' ) . '<small>🧭 Worum geht es hier?</small><h3>' . esc_html( $x[0] ) . '</h3>' . ( $tg ? '<p class="mxin-kurz">' . esc_html( (string) ( preg_split( '/(?<=[.!?])\s+/u', (string) $x[1], 2 )[0] ?? '' ) ) . '</p>' . mxp_intro_knopf( $key, $zu ) : '' )
		. ( ! empty( $x[5] ) && 'deepdive' !== $key ? '<div class="mxin-id"><b>Die Idee dahinter</b><p>' . implode( '</p><p>', array_map( 'esc_html', explode( '\n\n', $x[5] ) ) ) . '</p></div>' : '' ) . '<p><b>Was ist das?</b> ' . esc_html( $x[1] ) . '</p>' . ( empty( $x[5] ) ? '<p><b>Wofür ist es gut?</b> ' . esc_html( $x[2] ) . '</p>' : '' ) . '<ol class="' . ( count( $x[3] ) === 4 ? 'mxin-4 ' : ( count( $x[3] ) === 6 ? 'mxin-6 ' : '' ) ) . ( false !== strpos( $st, 'mxin-go' ) ? 'mxin-hatgo' : '' ) . '">' . $st . '</ol>'
		. ( '' !== $x[4] ? '<p class="mxin-b"><b>Kurz erklärt:</b> ' . esc_html( $x[4] ) . '</p>' : '' )
		// Deep Dive (seit 1.983.0): zuerst die Kacheln, der ausführliche Text klappt darunter auf
		. ( ! empty( $x[5] ) && 'deepdive' === $key ? '<details class="mxin-dt"><summary>Die Idee dahinter</summary><div class="mxin-id"><p>' . implode( '</p><p>', array_map( 'esc_html', explode( '\n\n', $x[5] ) ) ) . '</p></div></details>' : '' )
		. '</div>';
}
// Die Einführung steht über den Bereichen, die als eigene Seite laufen (Alma und Deep Dive zeigen sie in ihrer Bühne)
add_filter( 'mxco_ansicht', function ( $x, $ans, $uid ) {
	$map = array( 'klartraum' => 'luna', 'wissen' => 'aimind', 'analyse' => 'analyse' );
	if ( ! is_string( $x ) || ! isset( $map[ $ans ] ) || ! mxp_ok() || false !== strpos( $x, 'noch geschlossen' ) ) { return $x; }
	// Seit 1.881.2: auf dem Kurs-Reiter von Klartraum mit Luna steht nur der Kurs, ohne die lange Einführung (weniger Scrollen)
	// Seit 1.914.2: die Einführung steht nur noch auf der Startseite von Klartraum mit Luna, auf allen anderen Reitern (Kurs, Training, Erkenntnisse, Träume deuten) nicht
	if ( 'klartraum' === $ans && ! in_array( sanitize_key( wp_unslash( $_GET['v'] ?? '' ) ), array( '', 'start' ), true ) ) { return $x; }
	return mxp_intro_html( $map[ $ans ] ) . $x;
}, 60, 3 );
// Deep Dive wohnt seit 1.689.0 in „Wandel mit Alma“ (Reiter Deep Dive)
function mxp_dd_in_alma() { return false; } // Deep Dive ist ein eigenes Portal
function mxp_teil_url( $p, $teil = '' ) {
	$a = 'dissoziation' === $p ? array( 'ansicht' => 'uebung', 'reihe' => 'dissoziation' ) : array( 'ansicht' => 'uebung', 'mp' => 'deepdive' );
	if ( '' !== $teil ) { $a['teil'] = $teil; } elseif ( 'deepdive' === $p ) { $a['tab'] = 'durchlauf'; } // die Gesprächs-Ansicht liest ?tab=durchlauf
	return mxco_url( $a );
}
// 1.703.0 Cognitus, der Führer der Dissoziation: sein Gesicht oben auf der Seite (und als Chat-Avatar, sobald der Chat da ist)
function mxp_cognitus_css() {
	static $d = false; if ( $d ) { return ''; } $d = true; $u = esc_url( plugins_url( 'img/cognitus.jpg', MXC_FILE ) );
	return '<style>.mxp-tk-cog{position:relative;padding-right:130px!important;min-height:110px}.mxp-tk-face{position:absolute;top:10px;right:14px;width:92px;text-align:center}'
		. '.mxp-tk-face i{display:block;width:84px;height:84px;margin:0 auto 4px;border-radius:50%;border:3px solid #cfd9ff;background:url(' . $u . ') center 25%/cover;box-shadow:0 0 26px rgba(170,190,255,.8)}'
		. '.mxp-tk-face b{font-size:.78rem;letter-spacing:.05em;color:#dfe6ff}'
		. '.mxtf-av.mxtf-cognitus{background-image:url(' . $u . ')!important}'
		. '@media(max-width:560px){.mxp-tk-cog{padding-right:96px!important}.mxp-tk-face{width:72px;right:8px}.mxp-tk-face i{width:64px;height:64px}}</style>';
}
function mxp_teil_kopf( $p, $teil ) {
	if ( 'deepdive' === $p ) { return mxp_dd_kopf( $teil ); } // seit 1.586.0: eine Reiterzeile in Lila
	$t = mxp_teile(); if ( ! isset( $t[ $p ] ) ) { return ''; } $x = $t[ $p ]; $c = $x[1];
	$h = '<style>.mxp-tk{box-sizing:border-box;margin:0 0 14px;padding:10px 12px 12px;border-radius:18px;background:#0e0a26;border:1.5px solid ' . $c . ';border-top-width:6px;color:#fff}.mxp-tk *{box-sizing:border-box}'
		. '.mxp-tk-o{display:flex;align-items:center;gap:10px;margin:0 0 10px}.mxp-tk .mxp-tk-o a{flex:none;display:inline-flex;align-items:center;min-height:40px;padding:0 14px;border-radius:999px;border:1px solid rgba(255,255,255,.35);color:#fff!important;font-weight:700;font-size:.86rem;text-decoration:none!important;white-space:nowrap}.mxp-tk-o b{font-size:1.15rem;line-height:1.2;color:#fff}'
		. '.mxp-tk-w{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}.mxp-tk .mxp-tk-w a{display:flex;flex-direction:column;justify-content:center;min-height:56px;padding:6px 12px;border-radius:14px;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.22);color:#fff!important;text-decoration:none!important;line-height:1.2;min-width:0}'
		. '.mxp-tk-w a b{font-size:.98rem;color:#fff}.mxp-tk-w a small{font-size:.76rem;color:rgba(255,255,255,.8)}.mxp-tk .mxp-tk-w a.on{background:' . $c . ';border-color:' . $c . '}.mxp-tk-w a.on b,.mxp-tk-w a.on small{color:#0b0820}'
		. '@media(max-width:560px){.mxp-tk{padding:8px 8px 10px}.mxp-tk-o b{font-size:1rem}.mxp-tk-w a{padding:6px 8px}.mxp-tk-w a b{font-size:.86rem}.mxp-tk-w a small{font-size:.68rem}}</style>';
	$h .= mxp_cognitus_css() . '<div class="mxp-tk' . ( 'dissoziation' === $p ? ' mxp-tk-cog' : '' ) . '">' . ( 'dissoziation' === $p ? '<div class="mxp-tk-face" aria-hidden="true"><i></i><b>Cognitus</b></div>' : '' ) . '<div class="mxp-tk-o"><a href="' . esc_url( mxp_url( 'uebung' ) ) . '">‹ Mentor Portal</a><b>' . esc_html( $x[0] ) . '</b></div><nav class="mxp-tk-w" aria-label="' . esc_attr( $x[0] ) . '">';
	foreach ( $x[2] as $k => $n ) { $on = (string) $k === (string) $teil; $h .= '<a class="' . ( $on ? 'on' : '' ) . '" href="' . esc_url( mxp_teil_url( $p, (string) $k ) ) . '"' . ( $on ? ' aria-current="page"' : '' ) . '><b>' . esc_html( $n[0] ) . '</b><small>' . esc_html( $n[1] ) . '</small></a>'; }
	return $h . '</nav></div>';
}
// ---------------------------------------------------------------------------------------------------------------------
// Deep Dive im Mentor Portal (seit 1.586.0): eine Reiterzeile (Gespräch, Protokoll, Ego & Aspekte), alles in Flieder/Lila.
// Ego & Aspekte sieht genau so aus wie die Selbsterkenntnis im BaseCamp, nur in den Farben des Mentor Portals:
// mxp_dd_css() nimmt dafür die Selbsterkenntnis-Regeln aus dem Design-System und tauscht Schwarz/Gold gegen Violett/Flieder.
// Ändert sich die Selbsterkenntnis, zieht Ego & Aspekte automatisch mit.
// ---------------------------------------------------------------------------------------------------------------------
function mxp_dd_seite() {
	return 'uebung' === ( isset( $_GET['ansicht'] ) ? sanitize_key( wp_unslash( $_GET['ansicht'] ) ) : '' ) && 'deepdive' === ( isset( $_GET['mp'] ) ? sanitize_key( wp_unslash( $_GET['mp'] ) ) : '' );
}
add_filter( 'body_class', function ( $k ) { if ( mxp_dd_seite() ) { $k[] = 'mxp-dd-seite'; } return $k; } );
function mxp_dd_kopf( $teil ) {
	$ego = 'ego' === (string) $teil; $u = mxp_teil_url( 'deepdive' ); $up = mxco_url( array( 'ansicht' => 'uebung', 'mp' => 'deepdive', 'tab' => 'durchlauf', 'dds' => 'protokoll' ) );
	$h = mxp_intro_gesicht_css() . '<div class="mxp-ddk"><div class="mxp-ddk-face" aria-hidden="true"></div><div class="mxp-ddk-t"><small>🧭 Im Mentor Portal</small><b>Deep Dive mit Alma</b></div><nav class="mxp-ddt" aria-label="Deep Dive">';
	if ( $ego ) { $h .= '<a href="' . esc_url( $u ) . '">Gespräch</a><a href="' . esc_url( $up ) . '">Protokoll</a>'; }
	else { $h .= '<button type="button" class="on" data-dds="eintragen">Gespräch</button><button type="button" data-dds="protokoll">Protokoll</button>'; }
	$h .= '</nav></div>'; // seit 1.605.5 ohne Reiter Ego & Aspekte (Seite und Code bleiben, nur der Reiter ist weg)
	// Gespräch und Protokoll schalten die beiden (hier ausgeblendeten) Unter-Reiter des Gesprächs; ?dds=protokoll öffnet gleich das Protokoll
	$h .= '<script>(function(){document.body.classList.add("mxp-dd-seite");var K=document.currentScript.previousElementSibling;if(!K)return;var B=K.querySelectorAll("[data-dds]");if(!B.length)return;'
		. 'function sub(s){return document.querySelector(\'.mxbo-pane[data-t="durchlauf"] .mxdl-sub button[data-s="\'+s+\'"]\')}'
		. 'function zeig(s){B.forEach(function(b){b.classList.toggle("on",b.getAttribute("data-dds")===s)})}'
		. 'B.forEach(function(b){b.addEventListener("click",function(){var s=b.getAttribute("data-dds"),x=sub(s);if(x)x.click();zeig(s)})});'
		. 'document.addEventListener("click",function(e){var t=e.target&&e.target.closest?e.target.closest(\'.mxbo-pane[data-t="durchlauf"] .mxdl-sub button\'):null;if(t)zeig(t.getAttribute("data-s"))});' // öffnet man einen Deep Dive aus dem Protokoll, springt der Reiter oben mit
		. 'function start(){var w=/[?&]dds=protokoll/.test(location.search)?"protokoll":"";if(w){var x=sub(w);if(x)x.click();zeig(w);return}var a=document.querySelector(\'.mxbo-pane[data-t="durchlauf"] .mxdl-sub button.on\');if(a)zeig(a.getAttribute("data-s"))}'
		. 'if(document.readyState==="loading"){document.addEventListener("DOMContentLoaded",function(){setTimeout(start,0)})}else{setTimeout(start,0)}})();</script>';
	return $h;
}
// Farbtausch Schwarz/Gold (BaseCamp) -> Violett/Flieder (Mentor Portal)
function mxp_dd_farben() {
	return array(
		// Gold-Flächen und -Ränder
		'#ebd38f' => '#cdbcff', '#d1ab56' => '#a58cf5', '#f3e2ab' => '#d6c8ff', '#d9b765' => '#a58cf5', '#af8e3f' => '#8f78ea', '#dec892' => '#b9a4ff', '#f6e7b8' => '#e6dcff', '#f0c862' => '#b9a4ff',
		'#c9aa5a' => '#9a85f0', '#c9b684' => '#b9a4ff', '#d8cba3' => '#c9bdf5', '#7a5a12' => '#5a44b0', '#e9dfbf' => '#ddd3fb',
		// Schrift auf Gold
		'#2a1c00' => '#1d1547', '#4a3a10' => '#33287a', '#8a3a06' => '#4a2fa8', '#4a4630' => '#3d3182',
		// helle Schrift auf Dunkel
		'#f1ede4' => '#f1ecff', '#d6cdb4' => '#d8cffb', '#d9d2c0' => '#d8cffb',
		// Schwarz -> ruhiges Violett (hebt sich vom Hintergrund ab)
		'#15161c' => '#3d3182', '#08090c' => '#33287a', '#0b0b0f' => '#2b2262', '#020203' => '#241c57', '#14151b' => '#3d3182', '#07080b' => '#2f2570', '#1d1e26' => '#47399a', '#0c0d11' => '#3a2f86',
		'#1a1b23' => '#3d3182', '#14141a' => '#2b2262', '#0b0b10' => '#241c57',
		// Sand (Lesen, Formulare) -> helles Flieder, Schrift bleibt dunkel
		'#ece6d6' => '#ded5fa', '#e2dac6' => '#d5cbf6', '#faf7ef' => '#f1ecff', '#f4efe2' => '#e9e2fd',
		'rgba(222,200,146,' => 'rgba(185,164,255,', 'rgba(235,211,143,' => 'rgba(185,164,255,', 'rgba(175,142,63,' => 'rgba(143,120,234,', 'rgba(240,200,98,' => 'rgba(185,164,255,', 'rgba(2,2,3,' => 'rgba(27,20,70,',
	);
}
function mxp_dd_css() {
	static $c = null; if ( null !== $c ) { return $c; }
	$um = '';
	if ( function_exists( 'mxds_css' ) ) {
		// Zeile für Zeile; Regeln, die in einem mehrzeiligen @media-Block stehen, behalten ihren Block (sonst gälten Handy-Regeln plötzlich überall, Fehler in 1.586.0).
		// Übernommen wird nur, was Farben setzt: reine Layout-Regeln gelten ohnehin schon.
		$tiefe = 0; $block = '';
		foreach ( preg_split( '/\R/', (string) mxds_css() ) as $l ) {
			$l = trim( $l ); $vor = $tiefe; $tiefe += substr_count( $l, '{' ) - substr_count( $l, '}' ); if ( $tiefe < 0 ) { $tiefe = 0; }
			if ( 0 === $vor && $tiefe > 0 ) { $block = '@' === ( $l[0] ?? '' ) ? substr( $l, 0, (int) strpos( $l, '{' ) + 1 ) : ''; continue; } // Block geht auf (Zeile endet offen)
			if ( '' === $l || ! preg_match( '/mxbn|mxfn-ek/', $l ) || ! preg_match( '/#[0-9a-f]{3,8}\b|rgba?\(/i', $l ) || 0 === strpos( $l, 'html.' ) ) { continue; }
			if ( $vor > 0 && ( '' === $block || $tiefe !== $vor ) ) { continue; } // in einem Block ohne @-Kopf oder unausgeglichen: auslassen
			$r = str_replace( 'html body ', 'html body.mxp-dd-seite ', $l );
			$um .= ( $vor > 0 ? $block . $r . '}' : $r ) . "\n";
		}
		$f = mxp_dd_farben(); $um = str_ireplace( array_keys( $f ), array_values( $f ), $um );
	}
	$c = '<style id="mxp-dd-css">' . $um . mxp_dd_css_fest() . '</style>';
	return $c;
}
function mxp_dd_css_fest() {
	return <<<'CSS'
html body .mxp-dd{color:#f1ecff}
html body .mxp-dd .mxp-ddk{box-sizing:border-box;display:flex;align-items:center;justify-content:space-between;gap:14px;margin:0 0 12px;padding:12px 14px;border-radius:18px;background:#7459c0;border:1px solid #d2bdfa;box-shadow:none}
html body .mxp-dd .mxp-ddk *{box-sizing:border-box}
html body .mxp-dd .mxp-ddk-t small{display:block;font-size:.72rem;font-weight:800;letter-spacing:.12em;text-transform:uppercase;color:#eadfff;-webkit-text-fill-color:#eadfff}
html body .mxp-dd .mxp-ddk-t b{display:block;margin:2px 0 0;font-size:1.4rem;line-height:1.15;font-weight:800;color:#fff;-webkit-text-fill-color:#fff}
html body .mxp-dd .mxp-ddt{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:6px;flex:0 1 520px;min-width:0}
html body .mxp-dd .mxp-ddt :is(a,button),html body .mxp-dd .mxp-ddt :is(a,button):is(:hover,:focus,:visited){display:flex;align-items:center;justify-content:center;min-height:44px;margin:0;padding:0 6px;border:0!important;border-radius:999px;background:#51439e!important;color:#f1ecff!important;-webkit-text-fill-color:#f1ecff!important;font:inherit;font-size:14.5px;font-weight:800;line-height:1.15;text-align:center;text-decoration:none!important;white-space:nowrap;cursor:pointer;box-shadow:none!important;min-width:0}
html body .mxp-dd .mxp-ddt :is(a,button).on,html body .mxp-dd .mxp-ddt :is(a,button).on:is(:hover,:focus,:visited){background:#efe8ff!important;color:#1d1547!important;-webkit-text-fill-color:#1d1547!important}
@media(max-width:700px){html body .mxp-dd .mxp-ddk{display:block;padding:12px}html body .mxp-dd .mxp-ddk-t{margin:0 0 10px}html body .mxp-dd .mxp-ddk-t b{font-size:1.25rem}html body .mxp-dd .mxp-ddt :is(a,button){font-size:13.5px;padding:0 2px}}
html body .mxp-dd .mxbo-pane[data-t="durchlauf"] .mxdl-sub{display:none!important}
html body .mxp-dd .mxbo>p.mxk-small{color:#c9c0ee!important;-webkit-text-fill-color:#c9c0ee!important}
@media(min-width:701px){html body .mxp-dd .mxbo-pane[data-t="durchlauf"] .mxdl-tabs,html body .mxp-dd .mxbo-pane[data-t="durchlauf"] .mxdl-tabs.v4{grid-template-columns:repeat(4,minmax(0,1fr))}}
html body.mxp-dd-seite .mxbn .mxbn-stk,html body.mxp-dd-seite .mxbn .mxbn-stk.mxbn-stk{--tc:#9a85f0!important;--cc:#9a85f0!important}
html body.mxp-dd-seite .mxbn .mxbn-rh{--rc:#9a85f0!important}
html body.mxp-dd-seite .mxbn-sh .mxbn-scard,html body.mxp-dd-seite .mxbn-sh .mxbn-scard.mxbn-scard{background:#efe8ff!important;border-color:#9a85f0!important;box-shadow:none!important}
html body.mxp-dd-seite .mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane .mxbn-sgold{border-color:#cdbcff!important}
html body .mxp-dd .mxbo-pane[data-t="durchlauf"] #mxdl-err{color:#ffc2cc!important;-webkit-text-fill-color:#ffc2cc!important}
html body .mxp-dd .mxbo-pane[data-t="durchlauf"] details.mxdl-fest.mxdl-fest{margin:12px 0 0!important;padding:10px 14px!important;border:0!important;border-radius:14px!important;background:#33287a!important;box-shadow:none!important;color:#f1ecff!important}
html body .mxp-dd .mxbo-pane[data-t="durchlauf"] details.mxdl-fest>summary{color:#e6dcff!important;-webkit-text-fill-color:#e6dcff!important;background:transparent!important;opacity:1!important}
html body .mxp-dd .mxbo-pane[data-t="durchlauf"] details.mxdl-fest .mxdl-sec{background:transparent!important;border-left-color:#6d4fd0!important;opacity:1!important;border-radius:0}
html body .mxp-dd .mxbo-pane[data-t="durchlauf"] details.mxdl-fest .mxdl-sec.on{background:#47399a!important;border-left-color:#cdbcff!important}
html body .mxp-dd .mxbo-pane[data-t="durchlauf"] details.mxdl-fest .mxdl-sec>b{color:#f1ecff!important;-webkit-text-fill-color:#f1ecff!important;opacity:1!important}
html body .mxp-dd .mxbo-pane[data-t="durchlauf"] details.mxdl-fest :is(p,span,em,i,li){color:#f1ecff!important;-webkit-text-fill-color:#f1ecff!important;opacity:1!important}
html body .mxp-dd .mxbo-pane[data-t="durchlauf"] details.mxdl-fest :is(.mxdl-leer,small){color:#d8cffb!important;-webkit-text-fill-color:#d8cffb!important;opacity:1!important}
/* 1.588.0 Deep Dive klarer: ein dunkler Rahmen, darin Schrift und feine Linien statt vieler gefuellter Flaechen; genau eine helle Farbe fuer Aktives und den Hauptknopf */
html body .mxp-dd .mxp-ddk.mxp-ddk{padding:2px 4px 10px;margin:0 0 10px;border:0;border-bottom:1px solid #3a3176;border-radius:0;background:transparent}
html body .mxp-dd .mxp-ddk-t small{color:#b9aee6;-webkit-text-fill-color:#b9aee6;font-size:.68rem}
html body .mxp-dd .mxp-ddk-t b{font-size:1.3rem}
html body .mxp-dd .mxp-ddt.mxp-ddt{flex:0 1 420px;gap:6px}
html body .mxp-dd .mxp-ddt.mxp-ddt :is(a,button),html body .mxp-dd .mxp-ddt.mxp-ddt :is(a,button):is(:hover,:focus,:visited){min-height:38px;background:transparent!important;border:1px solid #4a3fa0!important;color:#d8cffb!important;-webkit-text-fill-color:#d8cffb!important;font-size:14px;font-weight:700}
html body .mxp-dd .mxp-ddt.mxp-ddt :is(a,button).on,html body .mxp-dd .mxp-ddt.mxp-ddt :is(a,button).on:is(:hover,:focus,:visited){background:#cdbcff!important;border-color:#cdbcff!important;color:#1d1547!important;-webkit-text-fill-color:#1d1547!important}
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"]{background:#171233;border:1px solid #5a4cc0;border-radius:18px;padding:16px 18px;color:#f1ecff}
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxbo-card{display:block}
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-tabs,html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-tabs.v4{display:flex!important;flex-wrap:wrap;gap:4px 22px;margin:0 0 14px;padding:0;border-bottom:1px solid #3a3176}
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-tabs button,html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-tabs button:is(:hover,:focus){flex:0 0 auto;display:inline-flex;flex-direction:row;align-items:baseline;gap:6px;width:auto!important;min-height:0;margin:0 0 -1px;padding:6px 0 9px;border:0!important;border-bottom:2px solid transparent!important;border-radius:0;background:transparent!important;color:#b9aee6!important;-webkit-text-fill-color:#b9aee6;box-shadow:none!important}
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-tabs button small{display:none}
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-tabs button b{font-size:15px;font-weight:700;color:inherit!important;-webkit-text-fill-color:currentColor!important}
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-tabs button.t1 b::before{content:"1 "}html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-tabs button.t2 b::before{content:"2 "}html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-tabs button.t3 b::before{content:"3 "}
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-tabs button b::before{color:#8f7fe0;-webkit-text-fill-color:#8f7fe0;font-weight:800}
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-tabs button.on,html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-tabs button.on:is(:hover,:focus){background:transparent!important;border-bottom-color:#cdbcff!important;color:#fff!important;-webkit-text-fill-color:#fff}
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-tabs button.on small,html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-tabs button.on b{color:#fff!important;-webkit-text-fill-color:#fff!important}
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-tabs button.of:after{position:static;align-self:center;width:7px;height:7px;border:0;background:#e0b040}
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-kopf{float:right;margin:-4px 0 6px 12px}
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-go.zw.mxdl-sm{min-height:30px;padding:3px 10px;border:1px solid #4a3fa0;border-radius:999px;background:transparent;color:#d8cffb;-webkit-text-fill-color:#d8cffb;font-size:13px;font-weight:700}
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] #mxdl-intro,html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] #mxdl-ph{clear:none}
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-tls{display:block;margin:0}
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-tl{display:block;border:0;border-radius:0;background:transparent;overflow:visible}
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-tl .h{padding:0;background:transparent}
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-tl .h small{display:none}
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-tl .h b{font-size:19px;color:#fff}
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-tl p,html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-tl .mxdl-fb p.mxdl-fi{padding:6px 0 14px;max-width:760px;font-size:15px;line-height:1.5;color:#d8cffb}
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-tl .mxdl-go,html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-tl.t4 .mxdl-go,html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] #mxdl-ende{display:inline-block;width:auto!important;min-width:220px;min-height:46px;margin:0;padding:0 26px;border-radius:999px;background:#cdbcff;color:#1d1547;-webkit-text-fill-color:#1d1547;font-size:16px;font-weight:800}
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-fb{max-width:760px}
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-fsel,html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-fa,html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] #mxdl-t{background:#120e2b;border:1px solid #5a4cc0;border-radius:12px;color:#f1ecff;-webkit-text-fill-color:#f1ecff}
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-fmz div{background:#221b4d;border:1px solid #3a3176}html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-fmz div.pol{background:#2d2466;color:#f1ecff}
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] details.mxdl-phd.mxdl-phd,html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] details.mxdl-phd.mxdl-phd>summary{background:transparent!important;border:0!important;border-radius:0!important;box-shadow:none!important;padding:0!important}html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] details.mxdl-phd>summary::after,html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] details.mxdl-phd>summary::before,html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] details.mxdl-fest>summary::before{content:none!important;display:none!important}html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] details.mxdl-phd>summary{display:flex!important;align-items:center;gap:10px;min-height:28px}html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-pht{flex:none;color:#f1ecff!important;-webkit-text-fill-color:#f1ecff!important;font-weight:700}html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-phb{flex:1 1 80px;min-width:60px}html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] details.mxdl-phd[open] .mxdl-phs{margin:8px 0 0}
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-phd{margin:0 0 12px}
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-phz{color:#d8cffb;-webkit-text-fill-color:#d8cffb;font-size:13px}
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-phb i{background:#3a3176}html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-phb i.ok{background:#8f7fe0}html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-phb i.on{background:#cdbcff}
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-phr{color:#b9aee6;-webkit-text-fill-color:#b9aee6}
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-phs{grid-template-columns:repeat(3,minmax(0,1fr));gap:4px}
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-pc{padding:4px 6px;border:0;border-radius:8px;background:transparent;color:#b9aee6;font-size:12.5px;font-weight:600;text-align:left}
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-pc.on{background:#2d2466;color:#fff}html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-pc.ok{background:transparent;color:#8f7fe0}
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-b{max-width:min(88%,720px);padding:10px 14px;border-radius:14px;font-size:15.5px}
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-b.a{background:#241d52;border:0;color:#f1ecff;border-top-left-radius:4px;border-bottom-left-radius:14px}
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-b.u{background:#4a3fa8;color:#fff;border-bottom-right-radius:4px}
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] #mxdl-vs{gap:6px;margin:2px 0 12px}
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] #mxdl-vs button{padding:6px 12px;border:1px solid #4a3fa0;border-radius:999px;background:transparent;color:#d8cffb;-webkit-text-fill-color:#d8cffb;font-size:13.5px;font-weight:600}
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] #mxdl-in[style*="block"]{display:flex!important;align-items:stretch;gap:8px;margin:0 0 4px}
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] #mxdl-in #mxdl-t{flex:1;min-width:0;min-height:52px;height:52px;margin:0;padding:12px 14px;font-size:15.5px;resize:vertical}
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] #mxdl-in .mxdl-go{flex:none;width:auto!important;min-height:52px;margin:0;padding:0 22px;border-radius:12px;background:#cdbcff;color:#1d1547;-webkit-text-fill-color:#1d1547;font-size:15.5px;font-weight:800}
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] details.mxdl-fest.mxdl-fest{margin:14px 0 0!important;padding:0!important;border-top:1px solid #3a3176!important;border-radius:0!important;background:transparent!important}
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] details.mxdl-fest>summary{padding:10px 0;font-size:14px;font-weight:700;list-style:none;cursor:pointer}
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] details.mxdl-fest .mxdl-sec{margin:0 0 6px;padding:4px 0 4px 10px;border-left-width:3px;border-left-color:#3a3176!important}
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] details.mxdl-fest .mxdl-sec.on{background:transparent!important;border-left-color:#cdbcff!important}
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] details.mxdl-fest .mxdl-sec>b{font-size:13.5px}
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] details.mxdl-fest .mxdl-sec p{margin:0 0 4px;font-size:13.5px;line-height:1.4}
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] details.mxdl-fest .mxdl-leer{font-size:12.5px!important}
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-hint,html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-m{font-size:12.5px;color:#b9aee6;margin:10px 0 0!important}
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-m:empty{display:none}
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-li{gap:10px;padding:0;border-top:1px solid #2d2466}
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-li:first-child{border-top:0}
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-lo{min-height:52px;padding:8px 0}
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-lo>span{font-size:15px;font-weight:600;color:#f1ecff;-webkit-text-fill-color:#f1ecff}
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-lo small{margin-top:1px;font-size:12.5px;font-weight:500;color:#b9aee6;-webkit-text-fill-color:#b9aee6}
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-li.fe .mxdl-lo small{color:#cdbcff;-webkit-text-fill-color:#cdbcff}
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-lp{color:#8f7fe0}
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-ld.mxdl-ld{min-height:34px;width:34px;padding:0;border:0;border-radius:50%;background:transparent;opacity:.7;font-size:15px}
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-ld.mxdl-ld:hover{opacity:1;background:#2d2466}
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxp-bud.mxp-bud{display:flex;flex-wrap:wrap;align-items:center;gap:6px 12px;margin:14px 0 0;padding:10px 0 0;border:0;border-top:1px solid #3a3176;border-radius:0;background:transparent;font-size:12.5px}
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxp-bud>b{font-size:12.5px;font-weight:600;color:#b9aee6;-webkit-text-fill-color:#b9aee6;white-space:nowrap}
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxp-bud .ba{flex:1 1 120px;height:4px;margin:0;background:#3a3176}
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxp-bud .ba i{background:#cdbcff!important}
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxp-bud small{flex:0 0 100%;font-size:11.5px;color:#8f7fe0;-webkit-text-fill-color:#8f7fe0}
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxp-bud .mxgp-kn{display:inline-block;width:auto;min-height:0;margin:0;padding:0;border:0;border-radius:0;background:transparent;color:#cdbcff;-webkit-text-fill-color:#cdbcff;font-size:12.5px;font-weight:700;text-decoration:underline;box-shadow:none}
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxgk{background:#1d1840;border:1px solid #3a3176;border-radius:12px;margin-top:12px}
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxgk>summary,html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxgk-o>summary{background:transparent}
@media(min-width:901px){
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxbo-card:has(#mxdl-fest[style*="block"]){display:grid;grid-template-columns:minmax(0,1fr) 300px;column-gap:24px;align-items:start}
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxbo-card:has(#mxdl-fest[style*="block"])>*{grid-column:1;min-width:0}
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxbo-card:has(#mxdl-fest[style*="block"])>.mxdl-tabs{grid-column:1/-1}
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxbo-card:has(#mxdl-fest[style*="block"])>.mxdl-kopf{float:none;justify-content:flex-end;margin:0 0 6px}
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxbo-card:has(#mxdl-fest[style*="block"])>details.mxdl-fest.mxdl-fest{grid-column:2;grid-row:2 / span 20;position:sticky;top:90px;margin:0!important;padding:0 0 0 20px!important;border-top:0!important;border-left:1px solid #3a3176!important;max-height:calc(100vh - 120px);overflow:auto}
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxbo-card:has(#mxdl-fest[style*="block"])>details.mxdl-fest>summary{padding-top:0}
}
@media(max-width:700px){
html body .mxp-dd .mxp-ddk.mxp-ddk{padding:0 0 10px}
html body .mxp-dd .mxp-ddk-t{display:flex;align-items:baseline;gap:8px;margin:0 0 8px}
html body .mxp-dd .mxp-ddk-t small{order:2}
html body .mxp-dd .mxp-ddt.mxp-ddt :is(a,button){min-height:36px;font-size:13px}
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"]{padding:12px 12px 14px;border-radius:16px}
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-tabs,html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-tabs.v4{gap:2px 11px}
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-tabs button b{font-size:13px}
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-phr{display:none}
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] #mxdl-in #mxdl-t{height:64px;min-height:64px;font-size:15px;padding:10px 12px}
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-kopf{float:none;justify-content:flex-end;margin:-6px 0 8px}
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-tl .mxdl-go,html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-tl.t4 .mxdl-go,html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] #mxdl-ende{display:block;width:100%!important}
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-phs{grid-template-columns:repeat(2,minmax(0,1fr))}
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-b{max-width:92%}
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] #mxdl-in .mxdl-go{padding:0 14px}
}
/* 1.589.0 Ego & Aspekte klarer, nach demselben Prinzip wie das Gespraech: dunkle Flaechen mit feiner Linie statt Verlaeufen und Leuchten, eine helle Farbe (#cdbcff) nur fuer "Gerade am Steuer" und Aktives. Aufbau und Funktionen unveraendert. */
html body.mxp-dd-seite.mxp-dd-seite.mxp-dd-seite .mxbn.mxbn.mxbn.mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane.mxbn-pane .mxbn-eh,html body.mxp-dd-seite.mxp-dd-seite.mxp-dd-seite .mxbn.mxbn.mxbn.mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane.mxbn-pane .mxbn-vbk,html body.mxp-dd-seite.mxp-dd-seite.mxp-dd-seite .mxbn.mxbn.mxbn.mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane.mxbn-pane .mxbn-sq,html body.mxp-dd-seite.mxp-dd-seite.mxp-dd-seite .mxbn.mxbn.mxbn.mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane.mxbn-pane .mxbn-rh{background:#171233!important;border:1px solid #5a4cc0!important;border-radius:18px!important;box-shadow:none!important}
html body.mxp-dd-seite.mxp-dd-seite.mxp-dd-seite .mxbn.mxbn.mxbn.mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane.mxbn-pane .mxbn-vbk,html body.mxp-dd-seite.mxp-dd-seite.mxp-dd-seite .mxbn.mxbn.mxbn.mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane.mxbn-pane .mxbn-sq{border-color:#3a3176!important}
html body.mxp-dd-seite.mxp-dd-seite.mxp-dd-seite .mxbn.mxbn.mxbn.mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane.mxbn-pane .mxbn-eh .mxbn-ekt b{color:#fff!important;-webkit-text-fill-color:#fff!important}
html body.mxp-dd-seite.mxp-dd-seite.mxp-dd-seite .mxbn.mxbn.mxbn.mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane.mxbn-pane .mxbn-eh .mxbn-ekt small,html body.mxp-dd-seite.mxp-dd-seite.mxp-dd-seite .mxbn.mxbn.mxbn.mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane.mxbn-pane .mxbn-eh .mxbn-ehp,html body.mxp-dd-seite.mxp-dd-seite.mxp-dd-seite .mxbn.mxbn.mxbn.mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane.mxbn-pane .mxbn-eh p{color:#d8cffb!important;-webkit-text-fill-color:#d8cffb!important}
html body.mxp-dd-seite.mxp-dd-seite.mxp-dd-seite .mxbn.mxbn.mxbn.mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane.mxbn-pane .mxbn-eh .mxbn-ehl{color:#b9aee6!important;-webkit-text-fill-color:#b9aee6!important}
html body.mxp-dd-seite.mxp-dd-seite.mxp-dd-seite .mxbn.mxbn.mxbn.mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane.mxbn-pane .mxbn-ekp .mxbn-eke{background:transparent!important;border:1px solid #5a4cc0!important;box-shadow:none!important;color:#cdbcff!important}
html body.mxp-dd-seite.mxp-dd-seite.mxp-dd-seite .mxbn.mxbn.mxbn.mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane.mxbn-pane .mxbn-ekp .mxbn-eke *{color:#cdbcff!important;-webkit-text-fill-color:#cdbcff!important}
html body.mxp-dd-seite.mxp-dd-seite.mxp-dd-seite .mxbn.mxbn.mxbn.mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane.mxbn-pane .mxbn-ehs>div{background:transparent!important;border:0!important;border-top:1px solid #2d2466!important;border-radius:0!important;box-shadow:none!important;padding-left:0!important;padding-right:0!important}
html body.mxp-dd-seite.mxp-dd-seite.mxp-dd-seite .mxbn.mxbn.mxbn.mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane.mxbn-pane .mxbn-ehs>div:first-child{border-top:0!important}
html body.mxp-dd-seite.mxp-dd-seite.mxp-dd-seite .mxbn.mxbn.mxbn.mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane.mxbn-pane .mxbn-ehs i{background:transparent!important;border:1px solid #5a4cc0!important;color:#cdbcff!important;-webkit-text-fill-color:#cdbcff!important;box-shadow:none!important}
html body.mxp-dd-seite.mxp-dd-seite.mxp-dd-seite .mxbn.mxbn.mxbn.mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane.mxbn-pane .mxbn-ehs b{color:#fff!important;-webkit-text-fill-color:#fff!important}
html body.mxp-dd-seite.mxp-dd-seite.mxp-dd-seite .mxbn.mxbn.mxbn.mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane.mxbn-pane .mxbn-ehs span,html body.mxp-dd-seite.mxp-dd-seite.mxp-dd-seite .mxbn.mxbn.mxbn.mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane.mxbn-pane .mxbn-ehs small{color:#b9aee6!important;-webkit-text-fill-color:#b9aee6!important}
html body.mxp-dd-seite.mxp-dd-seite.mxp-dd-seite .mxbn.mxbn.mxbn.mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane.mxbn-pane .mxbn-sgold,html body.mxp-dd-seite.mxp-dd-seite.mxp-dd-seite .mxbn.mxbn.mxbn.mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane.mxbn-pane .mxbn-sgold:hover{background:transparent!important;border:1px solid #4a3fa0!important;border-radius:14px!important;box-shadow:none!important}
html body.mxp-dd-seite.mxp-dd-seite.mxp-dd-seite .mxbn.mxbn.mxbn.mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane.mxbn-pane .mxbn-sgold *{color:#d8cffb!important;-webkit-text-fill-color:#d8cffb!important}
html body.mxp-dd-seite.mxp-dd-seite.mxp-dd-seite .mxbn.mxbn.mxbn.mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane.mxbn-pane .mxbn-eha,html body.mxp-dd-seite.mxp-dd-seite.mxp-dd-seite .mxbn.mxbn.mxbn.mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane.mxbn-pane .mxbn-eha:hover{background:#cdbcff!important;border:0!important;border-radius:14px!important;box-shadow:none!important}
html body.mxp-dd-seite.mxp-dd-seite.mxp-dd-seite .mxbn.mxbn.mxbn.mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane.mxbn-pane .mxbn-eha *,html body.mxp-dd-seite.mxp-dd-seite.mxp-dd-seite .mxbn.mxbn.mxbn.mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane.mxbn-pane .mxbn-eha:hover *{color:#1d1547!important;-webkit-text-fill-color:#1d1547!important}
html body.mxp-dd-seite.mxp-dd-seite.mxp-dd-seite .mxbn.mxbn.mxbn.mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane.mxbn-pane .mxbn-eha.beob,html body.mxp-dd-seite.mxp-dd-seite.mxp-dd-seite .mxbn.mxbn.mxbn.mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane.mxbn-pane .mxbn-eha.beob:hover{background:#171233!important;border:1px solid #cdbcff!important;box-shadow:none!important}
html body.mxp-dd-seite.mxp-dd-seite.mxp-dd-seite .mxbn.mxbn.mxbn.mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane.mxbn-pane .mxbn-eha.beob *,html body.mxp-dd-seite.mxp-dd-seite.mxp-dd-seite .mxbn.mxbn.mxbn.mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane.mxbn-pane .mxbn-eha.beob:hover *{color:#f1ecff!important;-webkit-text-fill-color:#f1ecff!important}
html body.mxp-dd-seite.mxp-dd-seite.mxp-dd-seite .mxbn.mxbn.mxbn.mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane.mxbn-pane .mxbn-vbk *{color:#d8cffb!important;-webkit-text-fill-color:#d8cffb!important}
html body.mxp-dd-seite.mxp-dd-seite.mxp-dd-seite .mxbn.mxbn.mxbn.mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane.mxbn-pane .mxbn-vbk :is(.mxbn-vbt,b){color:#fff!important;-webkit-text-fill-color:#fff!important}
html body.mxp-dd-seite.mxp-dd-seite.mxp-dd-seite .mxbn.mxbn.mxbn.mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane.mxbn-pane .mxbn-vbk .mxbn-bar{background:#2d2466!important}
html body.mxp-dd-seite.mxp-dd-seite.mxp-dd-seite .mxbn.mxbn.mxbn.mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane.mxbn-pane .mxbn-vbk .mxbn-bar *{background:#8f7fe0!important}
html body.mxp-dd-seite.mxp-dd-seite.mxp-dd-seite .mxbn.mxbn.mxbn.mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane.mxbn-pane .mxbn-vbk .mxbn-bar i.bo{background:transparent!important}
html body.mxp-dd-seite.mxp-dd-seite.mxp-dd-seite .mxbn.mxbn.mxbn.mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane.mxbn-pane .mxbn-vbk .mxbn-bbt{color:#cdbcff!important;-webkit-text-fill-color:#cdbcff!important}
html body.mxp-dd-seite.mxp-dd-seite.mxp-dd-seite .mxbn.mxbn.mxbn.mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane.mxbn-pane .mxbn-bbl{background:#2d2466!important}
html body.mxp-dd-seite.mxp-dd-seite.mxp-dd-seite .mxbn.mxbn.mxbn.mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane.mxbn-pane .mxbn-bbl i.on{background:#fff!important;box-shadow:none!important}
html body.mxp-dd-seite.mxp-dd-seite.mxp-dd-seite .mxbn.mxbn.mxbn.mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane.mxbn-pane :is(.mxbn-vbk,.mxbn-sq) .mxbn-sel,html body.mxp-dd-seite.mxp-dd-seite.mxp-dd-seite .mxbn.mxbn.mxbn.mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane.mxbn-pane :is(.mxbn-vbk,.mxbn-sq) .mxbn-sel *{background:#120e2b!important;border-color:#5a4cc0!important;color:#f1ecff!important;-webkit-text-fill-color:#f1ecff!important;box-shadow:none!important}
html body.mxp-dd-seite.mxp-dd-seite.mxp-dd-seite .mxbn.mxbn.mxbn.mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane.mxbn-pane .mxbn-sq *{color:#d8cffb!important;-webkit-text-fill-color:#d8cffb!important}
html body.mxp-dd-seite.mxp-dd-seite.mxp-dd-seite .mxbn.mxbn.mxbn.mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane.mxbn-pane .mxbn-sq b{color:#fff!important;-webkit-text-fill-color:#fff!important}
html body.mxp-dd-seite.mxp-dd-seite.mxp-dd-seite .mxbn.mxbn.mxbn.mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane.mxbn-pane .mxbn-stk.mxbn-stk.mxbn-stk.mxbn-stk,html body.mxp-dd-seite.mxp-dd-seite.mxp-dd-seite .mxbn.mxbn.mxbn.mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane.mxbn-pane .mxbn-stk.mxbn-stk.mxbn-stk.mxbn-stk:is(:hover,:focus,:active),html body.mxp-dd-seite.mxp-dd-seite.mxp-dd-seite .mxbn.mxbn.mxbn.mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane.mxbn-pane .mxbn-stk.mxbn-stk.mxbn-stk.mxbn-stk.on{--tc:#cdbcff!important;--cc:#cdbcff!important;background:#1d1840!important;border:1px solid #3a3176!important;box-shadow:none!important}
html body.mxp-dd-seite.mxp-dd-seite.mxp-dd-seite .mxbn.mxbn.mxbn.mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane.mxbn-pane .mxbn-stk.mxbn-stk.mxbn-stk.mxbn-stk:is(:hover,:focus){border-color:#8f7fe0!important}
html body.mxp-dd-seite.mxp-dd-seite.mxp-dd-seite .mxbn.mxbn.mxbn.mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane.mxbn-pane .mxbn-stk.mxbn-stk.mxbn-stk.mxbn-stk.on{border-color:#cdbcff!important}
html body.mxp-dd-seite.mxp-dd-seite.mxp-dd-seite .mxbn.mxbn.mxbn.mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane.mxbn-pane .mxbn-stk.mxbn-stk.mxbn-stk.mxbn-stk::before{display:none!important}
html body.mxp-dd-seite.mxp-dd-seite.mxp-dd-seite .mxbn.mxbn.mxbn.mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane.mxbn-pane .mxbn-stk.mxbn-stk.mxbn-stk.mxbn-stk:not(.breit)::after{background:linear-gradient(to right,#cdbcff var(--p,0%),#2d2466 var(--p,0%))!important;box-shadow:none!important}
html body.mxp-dd-seite.mxp-dd-seite.mxp-dd-seite .mxbn.mxbn.mxbn.mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane.mxbn-pane .mxbn-stk.mxbn-stk.mxbn-stk.mxbn-stk:not(.breit)>i{background:#171233!important;border:1px solid #5a4cc0!important;box-shadow:none!important}
html body.mxp-dd-seite.mxp-dd-seite.mxp-dd-seite .mxbn.mxbn.mxbn.mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane.mxbn-pane .mxbn-stk.mxbn-stk.mxbn-stk.mxbn-stk b{color:#fff!important;-webkit-text-fill-color:#fff!important}
html body.mxp-dd-seite.mxp-dd-seite.mxp-dd-seite .mxbn.mxbn.mxbn.mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane.mxbn-pane .mxbn-stk.mxbn-stk.mxbn-stk.mxbn-stk small{color:#b9aee6!important;-webkit-text-fill-color:#b9aee6!important}
html body.mxp-dd-seite.mxp-dd-seite.mxp-dd-seite .mxbn.mxbn.mxbn.mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane.mxbn-pane .mxbn-stk.mxbn-stk.mxbn-stk.mxbn-stk .mxbn-pi{box-shadow:none!important}
html body.mxp-dd-seite.mxp-dd-seite.mxp-dd-seite .mxbn.mxbn.mxbn.mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane.mxbn-pane .mxbn-rh>.mxbn-ubar,html body.mxp-dd-seite.mxp-dd-seite.mxp-dd-seite .mxbn.mxbn.mxbn.mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane.mxbn-pane .mxbn-ubar.mxbn-ubar{background:transparent!important;border:0!important;border-bottom:1px solid #2d2466!important;border-radius:0!important;box-shadow:none!important;color:#fff!important;-webkit-text-fill-color:#fff!important}
html body.mxp-dd-seite.mxp-dd-seite.mxp-dd-seite .mxbn.mxbn.mxbn.mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane.mxbn-pane .mxbn-ubar :is(b,span,small){color:#fff!important;-webkit-text-fill-color:#fff!important}
html body.mxp-dd-seite.mxp-dd-seite.mxp-dd-seite .mxbn.mxbn.mxbn.mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane.mxbn-pane .mxbn-ueb .mxbn-ut,html body.mxp-dd-seite.mxp-dd-seite.mxp-dd-seite .mxbn.mxbn.mxbn.mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane.mxbn-pane .mxbn-ueb .mxbn-ut.mxbn-dg,html body.mxp-dd-seite.mxp-dd-seite.mxp-dd-seite .mxbn.mxbn.mxbn.mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane.mxbn-pane .mxbn-ug .mxfn-ek.mxfn-ek.mxfn-ek.mxfn-ek{background:#1d1840!important;border:1px solid #3a3176!important;box-shadow:none!important}
html body.mxp-dd-seite.mxp-dd-seite.mxp-dd-seite .mxbn.mxbn.mxbn.mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane.mxbn-pane .mxbn-ueb .mxbn-ut.mxbn-dg{border-color:#8f7fe0!important}
html body.mxp-dd-seite.mxp-dd-seite.mxp-dd-seite .mxbn.mxbn.mxbn.mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane.mxbn-pane .mxbn-ueb .mxbn-ut b,html body.mxp-dd-seite.mxp-dd-seite.mxp-dd-seite .mxbn.mxbn.mxbn.mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane.mxbn-pane .mxbn-ueb .mxbn-ut.mxbn-dg b,html body.mxp-dd-seite.mxp-dd-seite.mxp-dd-seite .mxbn.mxbn.mxbn.mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane.mxbn-pane .mxbn-ug .mxfn-ek.mxfn-ek.mxfn-ek.mxfn-ek .tx b{color:#fff!important;-webkit-text-fill-color:#fff!important}
html body.mxp-dd-seite.mxp-dd-seite.mxp-dd-seite .mxbn.mxbn.mxbn.mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane.mxbn-pane .mxbn-ueb .mxbn-ut small,html body.mxp-dd-seite.mxp-dd-seite.mxp-dd-seite .mxbn.mxbn.mxbn.mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane.mxbn-pane .mxbn-ueb .mxbn-ut.mxbn-dg :is(small,span,em),html body.mxp-dd-seite.mxp-dd-seite.mxp-dd-seite .mxbn.mxbn.mxbn.mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane.mxbn-pane .mxbn-ug .mxfn-ek.mxfn-ek.mxfn-ek.mxfn-ek .tx small{color:#b9aee6!important;-webkit-text-fill-color:#b9aee6!important}
/* 1.590.0 Protokoll: Suche, Filter und Monatsgruppen im klaren Stil; kein roter Hover auf den Zeilen */
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-lf input,html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-lf select{background:#120e2b!important;border:1px solid #5a4cc0!important;border-radius:12px!important;color:#f1ecff!important;-webkit-text-fill-color:#f1ecff!important;box-shadow:none!important}
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-lf input::placeholder{color:#8f7fe0;-webkit-text-fill-color:#8f7fe0}
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] details.mxdl-lg.mxdl-lg,html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] details.mxdl-lg.mxdl-lg>summary{background:transparent!important;border:0!important;border-radius:0!important;box-shadow:none!important}
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] details.mxdl-lg.mxdl-lg{margin:0!important;padding:0!important;border-top:1px solid #3a3176!important}
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] details.mxdl-lg.mxdl-lg:first-of-type{border-top:0!important}
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] details.mxdl-lg>summary{display:flex!important;align-items:baseline;gap:10px;padding:12px 0!important;color:#fff!important;-webkit-text-fill-color:#fff!important}
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] details.mxdl-lg>summary b{font-size:15px;font-weight:800;color:#fff!important;-webkit-text-fill-color:#fff!important}
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] details.mxdl-lg>summary small{color:#b9aee6!important;-webkit-text-fill-color:#b9aee6!important;font-size:12.5px}
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] details.mxdl-lg>summary::before{content:"\25B8"!important;display:inline-block!important;color:#8f7fe0;font-size:13px}
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] details.mxdl-lg[open]>summary::before{content:"\25BE"!important}
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] details.mxdl-lg>summary::after{content:none!important;display:none!important}
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] details.mxdl-lg .mxdl-li:first-of-type{border-top:0}
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] details.mxdl-lg[open]{padding-bottom:8px!important}
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-lo.mxdl-lo,html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-lo.mxdl-lo:is(:hover,:focus,:active){background:transparent!important;border:0!important;box-shadow:none!important;color:#f1ecff!important;border-radius:10px}
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-li:hover{background:#1d1840}
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-li{padding:0 6px;border-radius:10px}
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-lw,html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-lw:is(:hover,:focus){min-height:38px;border:1px solid #4a3fa0!important;border-radius:999px;background:transparent!important;color:#d8cffb!important;-webkit-text-fill-color:#d8cffb!important;font-size:13.5px}
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-lz{color:#b9aee6!important;-webkit-text-fill-color:#b9aee6!important}
html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-ld.mxdl-ld,html body .mxp-dd .mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-ld.mxdl-ld:is(:hover,:focus){background:transparent!important;border:0!important}
/* 1.591.0 Ego & Aspekte: Block "Vertiefung im Mentor Portal" (Gespraech mit einem Aspekt, Deep Dive, Mein Weg, Wissen) */
html body.mxp-dd-seite.mxp-dd-seite.mxp-dd-seite .mxbn.mxbn.mxbn.mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane.mxbn-pane .mxbn-mpx{border-color:#8f7fe0!important}
html body.mxp-dd-seite.mxp-dd-seite.mxp-dd-seite .mxbn.mxbn.mxbn.mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane.mxbn-pane .mxbn-mpx .mxbn-ubar{color:#cdbcff!important;-webkit-text-fill-color:#cdbcff!important}
html body.mxp-dd-seite.mxp-dd-seite.mxp-dd-seite .mxbn.mxbn.mxbn.mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane.mxbn-pane .mxbn-mpg.mxbn-mpg{display:grid!important;grid-template-columns:repeat(4,minmax(0,1fr))!important;gap:10px!important}
html body.mxp-dd-seite.mxp-dd-seite.mxp-dd-seite .mxbn.mxbn.mxbn.mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane.mxbn-pane .mxbn-mpg.mxbn-mpg>.mxbn-ut{display:flex!important;flex-direction:column!important;align-items:center!important;justify-content:flex-start!important;gap:4px!important;min-height:104px!important;padding:12px 8px!important;text-align:center!important;text-decoration:none!important;grid-column:auto!important}
html body.mxp-dd-seite.mxp-dd-seite.mxp-dd-seite .mxbn.mxbn.mxbn.mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane.mxbn-pane .mxbn-mpg.mxbn-mpg>.mxbn-ut i{font-style:normal;font-size:26px!important;width:auto!important;height:auto!important;margin:0!important;border:0!important;background:none!important}
html body.mxp-dd-seite.mxp-dd-seite.mxp-dd-seite .mxbn.mxbn.mxbn.mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane.mxbn-pane .mxbn-mpg.mxbn-mpg>.mxbn-ut b{display:block;width:100%;font-size:14px!important;line-height:1.2!important;text-align:center!important}
html body.mxp-dd-seite.mxp-dd-seite.mxp-dd-seite .mxbn.mxbn.mxbn.mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane.mxbn-pane .mxbn-mpg.mxbn-mpg>.mxbn-ut small{display:block!important;width:100%;font-size:12px!important;line-height:1.3!important;text-align:center!important}
@media(max-width:700px){html body.mxp-dd-seite.mxp-dd-seite.mxp-dd-seite .mxbn.mxbn.mxbn.mxbn.mxbn.mxbn .mxbn-pane.mxbn-pane.mxbn-pane .mxbn-mpg.mxbn-mpg{grid-template-columns:repeat(2,minmax(0,1fr))!important;gap:8px!important}}
html body.mxp-dd-seite .mxbn-sh a.mxbn-ddw,html body.mxp-dd-seite .mxbn a.mxbn-ddw{display:block!important;margin:12px 0 0!important;text-align:center!important;text-decoration:none!important}
html body.mxp-dd-seite .mxbn .mxbn-fuss{color:#c9c0ee!important;-webkit-text-fill-color:#c9c0ee!important}
/* 1.604.3 Schema schwarz mit Gold, Antworten und Eingabe als helle Lesefläche */
html body .mxp-dd .mxp-ddk.mxp-ddk{border-bottom-color:#3a3050}
html body .mxp-dd .mxp-ddk-t small{color:#ebd38f;-webkit-text-fill-color:#ebd38f}
html body .mxp-dd .mxp-ddt.mxp-ddt.mxp-ddt :is(a,button),html body .mxp-dd .mxp-ddt.mxp-ddt.mxp-ddt :is(a,button):is(:hover,:focus,:visited){border:1px solid #6b5a30!important;background:transparent!important;color:#fff!important;-webkit-text-fill-color:#fff!important}
html body .mxp-dd .mxp-ddt.mxp-ddt.mxp-ddt :is(a,button).on,html body .mxp-dd .mxp-ddt.mxp-ddt.mxp-ddt :is(a,button).on:is(:hover,:focus,:visited){background:#d9b95f!important;border-color:#d9b95f!important;color:#1a1405!important;-webkit-text-fill-color:#1a1405!important}
html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"]{background:#0b0818;border:1px solid #8a7440}
html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-tabs,html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-tabs.v4{border-bottom-color:#3a3050}
html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-tabs button b::before{color:#ebd38f;-webkit-text-fill-color:#ebd38f}
html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-tabs button.on,html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-tabs button.on:is(:hover,:focus){border-bottom-color:#d9b95f!important}
html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-go.zw.mxdl-sm{border:1px solid #6b5a30;color:#fff;-webkit-text-fill-color:#fff}
html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-pc{background:#2a2440;color:#e8e0f6}
html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-pc.on{background:#d9b95f;color:#1a1405}
html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-pc.ok{background:#8a7440;color:#fff}
html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-b.a{background:#e4dcf8!important;border:1px solid #e4dcf8!important;color:#241a52!important;-webkit-text-fill-color:#241a52!important}
html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-b.a *{color:#241a52!important;-webkit-text-fill-color:#241a52!important}
html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-b.u{background:#0b0818!important;border:1px solid #6b5a30!important;color:#fff!important;-webkit-text-fill-color:#fff!important}
html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] #mxdl-vs{display:none!important}
html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] #mxdl-vs button,html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-vs button{background:transparent!important;border:1px solid #6b5a30!important;color:#fff!important;-webkit-text-fill-color:#fff!important}
html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] #mxdl-vs button:hover,html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-vs button:hover{border-color:#d9b95f!important}
html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] #mxdl-t,html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-fa,html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-fsel{background:#e4dcf8!important;border:1px solid #e4dcf8!important;color:#241a52!important;-webkit-text-fill-color:#241a52!important}
html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] #mxdl-t::placeholder{color:#5d5290!important;-webkit-text-fill-color:#5d5290!important}
html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-go[data-dl="senden"],html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-tl .mxdl-go{background:#d9b95f!important;border:1px solid #d9b95f!important;color:#1a1405!important;-webkit-text-fill-color:#1a1405!important;font-weight:700}
html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] details.mxdl-fest.mxdl-fest{background:transparent!important;border:1px solid #6b5a30!important}
html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] details.mxdl-fest .mxdl-sec{border-left-color:#6b5a30!important}
html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] details.mxdl-fest .mxdl-sec.on{background:transparent!important;border-left-color:#d9b95f!important}
html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] details.mxdl-fest>summary,html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] details.mxdl-fest .mxdl-sec>b{color:#fff!important;-webkit-text-fill-color:#fff!important}
html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] details.mxdl-fest :is(.mxdl-leer,small){color:#e8e0f6!important;-webkit-text-fill-color:#e8e0f6!important}
/* 1.605.0 Deep Dive als Prozess in 4 Reitern, Lesbarkeit Selbst eintragen */
html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-tabs button{background:transparent!important;border:1px solid #6b5a30!important;border-radius:14px!important;color:#fff!important;-webkit-text-fill-color:#fff!important}
html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-tabs button small,html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-tabs button b{color:#fff!important;-webkit-text-fill-color:#fff!important}
html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-tabs button small{color:#ebd38f!important;-webkit-text-fill-color:#ebd38f!important}
html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-tabs button.on,html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-tabs button.on:is(:hover,:focus){background:#d9b95f!important;border-color:#d9b95f!important}
html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-tabs button.on small,html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-tabs button.on b{color:#1a1405!important;-webkit-text-fill-color:#1a1405!important}
html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-tabs button.ok b::after{content:" ✓";color:#ebd38f;-webkit-text-fill-color:#ebd38f;font-weight:800}
html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-tabs button.on.ok b::after{color:#1a1405;-webkit-text-fill-color:#1a1405}
html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-tabs button.of small::before{content:"● ";color:#d9b95f;-webkit-text-fill-color:#d9b95f}
html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-tabs button.t4{border-style:dashed!important}
html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-lk{margin:0 0 10px;padding:8px 12px;border:1px solid #6b5a30;border-radius:12px;color:#e8e0f6;-webkit-text-fill-color:#e8e0f6;font-size:13.5px;line-height:1.4}
html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-fa::placeholder,html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-fsel,html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] #mxdl-t::placeholder{color:#5d5290!important;-webkit-text-fill-color:#5d5290!important;opacity:1!important}
html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-fa,html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-fsel{color:#241a52!important;-webkit-text-fill-color:#241a52!important}
html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-fl,html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-fi{color:#fff!important;-webkit-text-fill-color:#fff!important}
html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-fmz div,html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-fmz div.pol{background:#0b0818!important;border:1px solid #6b5a30!important;color:#fff!important;-webkit-text-fill-color:#fff!important}
html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-fmz div small,html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-fmz i{color:#ebd38f!important;-webkit-text-fill-color:#ebd38f!important}
html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-fv{background:transparent!important;border:1px solid #6b5a30!important;color:#fff!important;-webkit-text-fill-color:#fff!important}
html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] #mxdl-fst,html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-m{color:#e8e0f6}
html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] #mxdl-fok{background:#d9b95f!important;border:1px solid #d9b95f!important;color:#1a1405!important;-webkit-text-fill-color:#1a1405!important}
/* 1.605.1 Reiter luftiger, Gesprächszeit-Knopf gold */
html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-tabs,html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-tabs.v4{display:flex!important;flex-wrap:wrap;gap:10px!important;margin:0 0 14px!important}
html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-tabs button{flex:0 0 auto;width:auto!important;min-height:46px!important;padding:8px 20px!important;font-size:15px}
html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-tabs button b::before{color:#ebd38f!important;-webkit-text-fill-color:#ebd38f!important;margin-right:7px}
html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-tabs button.on b::before{color:#1a1405!important;-webkit-text-fill-color:#1a1405!important}
@media(max-width:560px){html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-tabs button{flex:1 1 calc(50% - 10px);padding:8px 10px!important;font-size:14px}}
html body .mxp-bud.mxp-bud .mxgp-kn.mxgp-kn,html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxp-bud .mxgp-kn.mxgp-kn{display:inline-block!important;width:auto!important;min-height:40px!important;margin:6px 0 0!important;padding:9px 22px!important;border:1px solid #d9b95f!important;border-radius:999px!important;background:#d9b95f!important;color:#1a1405!important;-webkit-text-fill-color:#1a1405!important;font-size:14px!important;font-weight:800!important;text-decoration:none!important;box-shadow:none!important}
html body .mxp-bud.mxp-bud .mxgp-kn.mxgp-kn:hover{background:#ebd38f!important}
/* 1.605.2 Ego & Aspekte: nur noch, was es im BaseCamp (Selbsterkenntnis) nicht gibt: der Block Vertiefung. Rad, Wechsel, Trigger, Überblick bleiben im BaseCamp, die Daten sind dieselben */
html body .mxp-dd-ego .mxbn .mxbn-pane.mxbn-pane>*:not(.mxbn-mpx){display:none!important}
html body .mxp-dd-ego .mxbn .mxbn-pane.mxbn-pane>.mxbn-mpx{display:block!important;margin-top:0!important}
/* 1.692.0 Lavendel-Optik wie Aspektarbeit: helle Karte, violette Kopfleiste, dunkle Schrift */
html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"]{background:#efe8ff;border:1px solid #9a85f0;border-radius:18px;padding:0;overflow:hidden;color:#241a52}
html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"]::before{content:"🧭 Deep Dive mit Alma";display:block;padding:12px 16px;background:#7459c0;color:#fff;font-size:1.05rem;font-weight:800}
html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxbo-card{padding:14px 16px}
html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] :is(p,small,label,li,summary,b,h3,span,div):not(.mxdl-go):not(.mxdl-go *):not(.mxdl-b):not(.mxdl-b *):not(.mxdl-tabs *):not(.mxdl-tl .h *):not(.mxdl-pc):not(button *){color:#241a52!important;-webkit-text-fill-color:#241a52!important}
html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-tabs button,html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-tabs button:is(:hover,:focus){color:#4b3a9a!important;-webkit-text-fill-color:#4b3a9a!important;border-bottom-color:transparent!important}
html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-tabs{border-bottom-color:#cdbcff!important}
html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-tabs button.on,html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-tabs button.on b{color:#241a52!important;-webkit-text-fill-color:#241a52!important;border-bottom-color:#7459c0!important}
html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-tabs button b::before{color:#7459c0!important;-webkit-text-fill-color:#7459c0!important}
html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-tl{background:#fff!important;border:1px solid #cdbcff!important;border-radius:14px!important;color:#241a52!important}
html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-tl .h{background:#7459c0!important}
html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-tl .h *{color:#fff!important;-webkit-text-fill-color:#fff!important}
html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-tl p{color:#241a52!important;-webkit-text-fill-color:#241a52!important}
html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-go,html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-go:is(:hover,:focus){background:#7459c0!important;color:#fff!important;-webkit-text-fill-color:#fff!important}
html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-go.zw.mxdl-sm{background:transparent!important;border:1px solid #9a85f0!important;color:#4b3a9a!important;-webkit-text-fill-color:#4b3a9a!important}
html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-b.a{background:#fff!important;border:1px solid #cdbcff!important;color:#241a52!important}
html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-b.a *{color:#241a52!important;-webkit-text-fill-color:#241a52!important}
html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-b.u{background:#7459c0!important;color:#fff!important}
html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] #mxdl-t,html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-fsel,html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-fa,html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] #mxdl-lq,html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] #mxdl-la,html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] #mxdl-ls{background:#fff!important;color:#241a52!important;-webkit-text-fill-color:#241a52!important;border:1px solid #b6a6ee!important}
html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] details.mxdl-fest.mxdl-fest{background:#fff!important;border:1px solid #cdbcff!important;color:#241a52!important}
html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] details.mxdl-fest.mxdl-fest>summary,html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] details.mxdl-fest.mxdl-fest :is(p,span,em,i,li,b,small,.mxdl-leer){color:#241a52!important;-webkit-text-fill-color:#241a52!important}
html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] details.mxdl-fest.mxdl-fest .mxdl-sec.on{background:#efe8ff!important}
html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] #mxdl-err{color:#b3261e!important;-webkit-text-fill-color:#b3261e!important}
html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-hint,html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-m{color:#5d5290!important;-webkit-text-fill-color:#5d5290!important}
html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-li,html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-lg{background:#fff!important;border-color:#cdbcff!important}
/* 1.699.0 Protokoll lesbar: dunkle Schrift auf heller Zeile */
html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-li .mxdl-lo>span{color:#241a52!important;-webkit-text-fill-color:#241a52!important}
html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-li .mxdl-lo small,html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-li.fe .mxdl-lo small{color:#5d5290!important;-webkit-text-fill-color:#5d5290!important}
html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-li .mxdl-lp{color:#7459c0!important;-webkit-text-fill-color:#7459c0!important}
/* 1.692.1 Reiter lesbar: dunkle Schrift auf heller Karte, aktiver Reiter violett */
html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-tabs button,html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-tabs button:is(:hover,:focus){background:#fff!important;border:1px solid #9a85f0!important;border-style:solid!important;border-radius:14px!important;color:#4b3a9a!important;-webkit-text-fill-color:#4b3a9a!important}
html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-tabs button b,html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-tabs button small{color:#4b3a9a!important;-webkit-text-fill-color:#4b3a9a!important}
html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-tabs button b::before{color:#7459c0!important;-webkit-text-fill-color:#7459c0!important}
html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-tabs button.t5 b::before{content:"4 "}html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-tabs button.t6 b::before{content:"5 "}
html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-tabs button.on,html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-tabs button.on:is(:hover,:focus){background:#7459c0!important;border-color:#7459c0!important}
html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-tabs button.on b,html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-tabs button.on small,html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-tabs button.on b::before{color:#fff!important;-webkit-text-fill-color:#fff!important}
html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-tabs button.ok b::after{color:#2f7d5b!important;-webkit-text-fill-color:#2f7d5b!important}
html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-tabs button.on.ok b::after{color:#fff!important;-webkit-text-fill-color:#fff!important}
/* 1.692.2 Karten hübscher: Abstände, Kopfzeile, lesbare Felder; Landkarte behält ihr dunkles Feld mit heller Schrift */
html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] :is(p,small,label,li,summary,b,h3,span,div):not(#mxgk-box *):not(.mxdl-go):not(.mxdl-go *):not(.mxdl-b):not(.mxdl-b *):not(.mxdl-tabs *):not(.mxdl-tl .h *):not(.mxdl-pc):not(button *){color:#241a52!important;-webkit-text-fill-color:#241a52!important}
html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] #mxgk-box,html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] #mxgk-box :is(p,small,label,li,summary,b,h3,span,div,button){color:#f1ecff!important;-webkit-text-fill-color:#f1ecff!important}
html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] #mxgk-box{border-radius:16px;overflow:hidden;margin:12px 0 0}
html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-tl{margin:0 0 14px!important;overflow:hidden}
html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-tl .h{padding:12px 16px!important;display:block!important}
html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-tl .h small{display:block;font-size:.72rem;letter-spacing:.1em;text-transform:uppercase;opacity:.9}
html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-tl .h b{display:block;margin:2px 0 0;font-size:1.15rem!important;line-height:1.25}
html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-tl>p,html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-tl .mxdl-fb p.mxdl-fi{padding:14px 16px 6px!important;margin:0!important;line-height:1.55}
html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-tl>.mxdl-go,html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-tl .mxdl-go{display:block;width:auto!important;margin:8px 16px 16px!important;padding:11px 22px!important;border-radius:999px!important;background:#7459c0!important;color:#fff!important;-webkit-text-fill-color:#fff!important;border:0!important}
html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-fb{padding:6px 16px 16px!important}
html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-fmz{display:grid!important;grid-template-columns:minmax(0,1fr) auto minmax(0,1fr)!important;gap:10px;align-items:center;margin:12px 0}
html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-fmz>div{background:#efe8ff!important;border:1px solid #cdbcff!important;border-radius:14px!important;padding:10px 12px!important;text-align:center}
html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-fmz>div small,html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-fmz>div span{display:block;color:#241a52!important;-webkit-text-fill-color:#241a52!important}
html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-fmz>div span{font-weight:800;font-size:1.05rem}
html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-fmz>i{color:#7459c0!important;-webkit-text-fill-color:#7459c0!important;font-style:normal;font-size:1.3rem}
html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-fl{margin:14px 0 6px!important;font-weight:800}
html body .mxp-dd .mxbo-pane.mxbo-pane.mxbo-pane.mxbo-pane[data-t="durchlauf"] .mxdl-fv{background:#efe8ff!important;border:1px solid #9a85f0!important;color:#4b3a9a!important;-webkit-text-fill-color:#4b3a9a!important;border-radius:14px!important}
CSS;
}

function mxp_teil_html( $x ) {
	$adm = current_user_can( 'manage_options' );
	if ( ! $adm && ! mxp_hat_zugang( 'durchlauf' ) ) { return null; } // seit 1.553.4: auch Käufer kommen in den Deep Dive (Dissoziation bleibt vorerst nur für die Leitung)
	$mp = isset( $_GET['mp'] ) ? sanitize_key( wp_unslash( $_GET['mp'] ) ) : ''; $reihe = isset( $_GET['reihe'] ) ? sanitize_key( wp_unslash( $_GET['reihe'] ) ) : ''; $teil = isset( $_GET['teil'] ) ? sanitize_key( wp_unslash( $_GET['teil'] ) ) : '';
	if ( 'deepdive' === $mp && function_exists( 'mxb_seite_html' ) && function_exists( 'mxb_dd_ok' ) && mxb_dd_ok() ) { return mxb_seite_html( true ); } // Portal Deep Dive (seit 1.691.0 eigenständig, geführt von Alma)
	if ( 'deepdive' === $mp ) {
		if ( 'ego' === $teil && function_exists( 'mxbn_html' ) ) { return mxp_dd_css() . '<div class="mxp-dd mxp-dd-ego">' . mxp_teil_kopf( 'deepdive', 'ego' ) . mxbn_html( array( 'slim' => 1, 'zu' => 1, 'mp' => 1 ) ) . '</div>'; }
		if ( function_exists( 'mxbo_html' ) && function_exists( 'mxdk_ok' ) && mxdk_ok() ) { $_GET['tab'] = 'durchlauf'; return mxp_dd_css() . '<div class="mxp-dd mxp-dd-gs">' . mxp_teil_kopf( 'deepdive', '' ) . mxbo_html() . '</div>'; }
		return null;
	}
	if ( 'dissoziation' === $reihe && ! mxp_bald( 'dissoziation' ) && ( $adm || mxp_ok() ) ) {
		if ( 'matrix' === $teil && function_exists( 'mxbn_html' ) ) { return mxp_teil_kopf( 'dissoziation', 'matrix' ) . mxbn_html( array( 'rsonly' => 1 ) ); }
		if ( is_string( $x ) ) { return mxp_teil_kopf( 'dissoziation', '' ) . $x; }
	}
	return null;
}

// Astralreisen und Dissoziation (seit 1.611.0): drei Kacheln in einer Reihe. Kachel 1 trägt den vorhandenen Inhalt, ist aber für alle gesperrt
// (Öffnet bald), die Leitung sieht den Inhalt beim Antippen unter den Kacheln. Kachel 2 und 3 öffnen Mitte 2027.
function mxp_bald_html( $reihe, $x ) {
	$astral = 'astral' === $reihe;
	$sv = ! $astral && ! empty( $_GET['sv'] );
	$adm = ! mxp_bald( $astral ? 'astral' : ( $sv ? 'erwachen' : 'dissoziation' ) ); $echt_adm = current_user_can( 'manage_options' ) && $adm; // seit 1.762.0 wieder zu: nur die Leitung (vorher seit 1.731.0 auch Mitglieder) // 1.705.0 „Sich selbst verlernen“ mit Cognitus (Gespräch) ist ein eigener Bereich neben dem Kurs Dissoziation
	if ( $sv && $adm && function_exists( 'mxew_html' ) ) { return mxew_html(); } // 1.706.0 Erwachen mit Cognitus (Untertitel Sich selbst verlernen): eigener Bereich mit Reitern
	if ( $astral && $adm && empty( $_GET['alt'] ) && function_exists( 'mxas_html' ) ) { return mxp_intro_html( 'astralkurs' ) . mxas_html(); } // seit 1.744.0 ohne Link zur bisherigen Seite // 1.714.0 Astralreisen mit Luna
	if ( ! $astral && ! $sv && $adm && empty( $_GET['alt'] ) && function_exists( 'mxdz_html' ) ) { return mxp_intro_html( 'dissokurs' ) . mxdz_html(); } // 1.713.0 geführter Kurs Dissoziation mit Cognitus statt der drei Kacheln
	$titel = $astral ? 'Astralreisen' : ( $sv ? 'Erwachen mit Cognitus' : 'Dissoziation' );
	$ico = $astral ? '🚀' : ( $sv ? '🪞' : '🌀' );
	$k = array(
		array( $titel, 'Öffnet bald', 1 ),
		$astral ? array( 'Astrale Nächte', 'Öffnet bald', 0 ) : array( '', 'Öffnet bald', 0 ),
		array( '', 'Öffnet bald', 0 ),
	);
	if ( $sv ) { $k = array( $k[0] ); } // Erwachen mit Cognitus: nur eine Karte, kein Platz für weitere
	$lock = '<svg class="mxpb-s" viewBox="0 0 24 24" fill="none" stroke="#ebd38f" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>';
	$h = ( $sv && $adm ? mxp_intro_html( 'dissoziation' ) : '' ) . '<style>'
		. '.mxpb{box-sizing:border-box;margin:0 0 16px;padding:14px;border-radius:22px;background:#0b0818;border:1.5px solid #8a7440;color:#fff}.mxpb *{box-sizing:border-box}'
		. '.mxpb .mxpb-g{margin:0 0 12px;text-align:left}.mxpb .mxpb-g small{display:block;font-size:.72rem;font-weight:800;letter-spacing:.14em;text-transform:uppercase;color:#ebd38f}.mxpb .mxpb-g h2{margin:3px 0 0;font-size:1.35rem;line-height:1.2;color:#fff}'
		. '.mxpb .mxpb-r{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px}'
		. '.mxpb .mxpb-r.e1{grid-template-columns:1fr}'
		. '.mxpb .mxpb-k{display:flex;flex-direction:column;align-items:center;justify-content:center;gap:8px;min-height:170px;padding:16px 10px;border-radius:18px;background:linear-gradient(180deg,#171030,#0b0818);border:1px solid #8a7440;box-shadow:0 0 18px rgba(217,185,95,.12);color:#fff;text-align:center;font:inherit;cursor:default;width:100%}'
		. '.mxpb button.mxpb-k{cursor:pointer}.mxpb .mxpb-k b{display:block;font-size:1.15rem;line-height:1.2;color:#fff;-webkit-text-fill-color:#fff}.mxpb .mxpb-k em{display:block;font-style:normal;font-size:.9rem;font-weight:700;color:#ebd38f;-webkit-text-fill-color:#ebd38f}.mxpb .mxpb-s{width:26px;height:26px}'
		. '.mxpb .mxpb-k.an{border-color:#d9b95f;box-shadow:0 0 22px rgba(217,185,95,.35)}'
		. '.mxpb .mxpb-i{font-size:1.9rem;line-height:1}'
		. '.mxpb .mxpb-h{display:none;margin:12px 0 0;padding:14px 16px;border-radius:16px;background:#e4dcf8;color:#241a52;font-weight:700;text-align:center}.mxpb .mxpb-h.an{display:block}'
		. '.mxpb .mxpb-in{display:none;margin:12px 0 0;padding:14px;border-radius:16px;background:#e4dcf8;color:#241a52}.mxpb .mxpb-in.an{display:block}.mxpb .mxpb-in *{color:#241a52}.mxpb .mxpb-in h2,.mxpb .mxpb-in h3{color:#6a4f10}.mxpb .mxpb-in .mxk-btn,.mxpb .mxpb-in a.mxk-btn{color:#1a1405}'
		. '@media(max-width:700px){.mxpb{padding:10px}.mxpb .mxpb-r{gap:6px}.mxpb .mxpb-k{min-height:132px;padding:12px 4px;gap:6px;border-radius:14px}.mxpb .mxpb-k b{font-size:.88rem}.mxpb .mxpb-k em{font-size:.74rem}.mxpb .mxpb-s{width:20px;height:20px}.mxpb .mxpb-i{font-size:1.5rem}}'
		. '</style><div class="mxpb"><div class="mxpb-g"><small>🧭 Im Mentor Portal</small><h2>' . $ico . ' ' . esc_html( $titel ) . '</h2></div><div class="mxpb-r' . ( $sv ? ' e1' : '' ) . '">';
	foreach ( $k as $i => $c ) {
		$in = ( 0 === $i ? '<span class="mxpb-i" aria-hidden="true">' . $ico . '</span>' : '' ) . ( '' !== $c[0] ? '<b>' . esc_html( $c[0] ) . '</b>' : '' ) . $lock . '<em>' . esc_html( $c[1] ) . '</em>';
		$h .= 0 === $i ? '<button type="button" class="mxpb-k" data-mxpb="1" aria-expanded="false">' . $in . '</button>' : '<div class="mxpb-k">' . $in . '</div>';
	}
	$h .= '</div><div class="mxpb-h" role="status" aria-live="polite">&#128274; Öffnet bald</div>';
	if ( $adm && ! $sv && is_string( $x ) && '' !== $x ) { $h .= '<div class="mxpb-in">' . ( $echt_adm ? '<p style="margin:0 0 8px;font-size:.8rem;font-weight:800;color:#5d5290">Nur für dich sichtbar (für alle anderen gesperrt)</p>' : '' ) . $x . '</div>'; }
	if ( $sv && $adm && function_exists( 'mxcg_html' ) ) { $h .= mxcg_html(); } // 1.704.0 Gespräch mit Cognitus
	$h .= '</div><script>(function(){document.querySelectorAll("[data-mxpb]").forEach(function(b){if(b.mxpb)return;b.mxpb=1;b.addEventListener("click",function(){var w=b.closest(".mxpb"),i=w.querySelector(".mxpb-in"),t=w.querySelector(".mxpb-h"),a=i?i:t,o=a.classList.contains("an");if(i){i.classList.toggle("an",!o)}else{t.classList.toggle("an",!o)}b.classList.toggle("an",!o);b.setAttribute("aria-expanded",o?"false":"true")})})})();</script>';
	return $h;
}

// Startseite des Mentor Portals: Gesprächszeit, Begrüßung und die Portale
function mxp_start_html() {
	if ( function_exists( 'mxps_html' ) && '0' !== (string) get_option( 'mxp_start_neu', '1' ) ) { return mxps_html(); } // 1.705.0 neue Startseite (Option mxp_start_neu = 0 schaltet die alte wieder an)
	$u = wp_get_current_user(); $vn = trim( (string) strtok( (string) $u->display_name, ' ' ) );
	$std = (int) wp_date( 'G' ); $gr = $std < 5 ? 'Gute Nacht' : ( $std < 11 ? 'Guten Morgen' : ( $std < 18 ? 'Hallo' : 'Guten Abend' ) );
	$h = mxp_css() . '<style>'
	. 'html:has(.mxpm){background:#05030f!important}body:has(.mxpm),body:has(.mxpm) :is(#page,.site,#content,.site-content,.ast-container,#primary,.site-main,main,article,.entry-content,.ast-article-single,.ast-separate-container .ast-article-single,.ast-plain-container,.mxk.mxco){background:transparent!important;background-image:none!important;box-shadow:none!important}'
	. 'body:has(.mxpm):before{content:"";position:fixed;inset:0;z-index:-1;pointer-events:none;background:radial-gradient(420px 420px at 12% 16%,rgba(124,77,255,.34),transparent 100%),radial-gradient(440px 440px at 92% 40%,rgba(39,193,201,.26),transparent 100%),radial-gradient(420px 420px at 18% 70%,rgba(194,87,138,.24),transparent 100%),radial-gradient(460px 460px at 85% 92%,rgba(240,200,98,.2),transparent 100%)}'
	. '.mxco-titel:has(+ .mxpm),.mxpm .mxco-titel{display:none!important}'
	. '.mxpm{position:relative}'
	. '.mxp-gr{text-align:center;margin:6px 0 14px}.mxp-gr small{display:block;font-size:.72rem;font-weight:800;letter-spacing:.22em;text-transform:uppercase;color:#f0c862}.mxp-gr b{display:block;margin:4px 0 0;font-family:Georgia,"Times New Roman",serif;font-size:1.75rem;line-height:1.2;color:#fff}.mxp-gr p{margin:4px 0 0;color:#cfc6ff;font-size:1rem;font-style:italic}'
	. '.mxpm{box-sizing:border-box;margin:6px 0 16px;padding:14px 16px 16px;border-radius:30px;background:linear-gradient(180deg,rgba(58,36,140,.5),rgba(14,8,42,.82));border:1.5px solid rgba(240,200,98,.4);box-shadow:0 0 0 1px rgba(255,255,255,.05),0 18px 50px rgba(0,0,0,.5),0 0 60px rgba(124,77,255,.18)}.mxpm>.mxpt{background:none!important;border:0!important;box-shadow:none!important;padding:0 0 4px!important;overflow:visible!important}'
	. 'body:has(.mxpm) .mxa-mini a,body:has(.mxpm) .mxa-mini a span{color:#fff!important;opacity:1!important}'
	. 'html:has(.mxpm) body .mxco:has(.mxpm),html:has(.mxpm) body .mxk:has(.mxpm){background:#05030f!important;box-shadow:none!important}'
	. '@media(max-width:700px){html:has(.mxpm),html:has(.mxpm) body{background:#05030f!important;overflow-x:hidden!important}'
	. 'body:has(.mxpm) .mxsb{position:relative;z-index:5;padding:6px;border-radius:20px;background:linear-gradient(160deg,rgba(124,77,255,.5),rgba(39,193,201,.26));border:1.5px solid rgba(167,139,250,.75);margin:0 0 10px;box-shadow:0 6px 20px rgba(0,0,0,.35)}'
	. '.mxpm{position:relative;left:50%;width:100vw;max-width:100vw;margin:0 0 0 -50vw;box-sizing:border-box;min-height:100dvh;padding:12px 12px 90px;border:0;border-radius:0;box-shadow:none;background:linear-gradient(180deg,#1b1060 0%,#12093f 40%,#05030f 100%)}'
	. '.mxpm .mxp-bud{margin:0 0 4px auto;padding:2px 8px 4px}.mxp-gr{margin:2px 0 8px}.mxp-gr small{font-size:.66rem}.mxp-gr b{font-size:1.35rem;margin:2px 0 0}.mxp-gr p{font-size:.9rem;margin:2px 0 0}'
	. '.mxpm .mxpt-r,.mxpm .mxpt.gr .mxpt-r{display:grid!important;grid-template-columns:repeat(6,minmax(0,1fr))!important;gap:10px 4px!important;align-items:start!important}.mxpm .mxpt-r>.mxpt-p{grid-column:span 2!important}'
	. ''
	. '.mxpm .mxpt-p>svg{width:100%!important;max-width:92px!important;height:auto!important}.mxpm .mxpt-p b,.mxpm .mxpt.gr .mxpt-p b{font-size:.9rem!important;letter-spacing:0!important;margin-top:2px}.mxpm .mxpt-p small,.mxpm .mxpt.gr .mxpt-p small{display:block!important;font-size:.72rem!important;line-height:1.1}.mxpm .mxpt-l{width:22px!important;height:22px!important;right:10px!important}.mxpm .mxpt-l svg{width:12px!important;height:12px!important}'
	. '.mxpm .mxpt-n{grid-template-columns:repeat(3,minmax(0,1fr))!important;gap:6px!important;margin-top:12px!important}.mxpm .mxpt .mxpt-n>*{display:flex!important;flex-direction:column!important;align-items:center!important;justify-content:center!important;font-size:.76rem!important;min-height:52px!important;gap:3px!important;padding:6px 3px!important;text-align:center}.mxpm .mxpt-n .rp-t{align-items:center!important}.mxpm .mxpt-z{font-size:.7rem!important;margin-top:8px!important}.mxpm .mxpt-n svg.ic{display:block!important;width:18px!important;height:18px!important}.mxpm .mxpt-n svg.sl{width:11px!important;height:11px!important}'
	. '}</style>';
	$js = '<script>(function(){function f(){var m=document.querySelector(".mxpm");if(!m)return;m.style.marginTop="";m.style.paddingTop="";if(window.innerWidth>700)return;var r=m.getBoundingClientRect(),b=document.querySelector(".mxsb"),app=/mxapp/.test(document.documentElement.className+" "+document.body.className);var t=app?-(window.pageYOffset||0):(b?b.getBoundingClientRect().top-10:r.top);var d=Math.max(0,Math.round(r.top-t));m.style.marginTop=(-d)+"px";m.style.paddingTop=(12+d)+"px"}if(document.readyState==="loading"){document.addEventListener("DOMContentLoaded",f)}else{f()}window.addEventListener("load",f);window.addEventListener("resize",f);setTimeout(f,400)})();</script>';
	$bb = mxp_bud_balken(); $h .= '<div class="mxpm">';
	$h .= '<div class="mxp-gr"><small>&#129517; Im Mentor Portal</small><b>' . esc_html( $gr . ( '' !== $vn ? ', ' . $vn : '' ) ) . '.</b><p>Durch welches Portal gehst du heute?</p></div>' . mxp_tore_html( true ) . ( '' !== $bb ? '<div class="mxp-budw">' . $bb . '</div>' : '' ) . '</div>' . $js;
	return $h;
}

// Mini-Kacheln des Mentor Portals statt der BaseCamp-Reiter
add_filter( 'mxco_tabs_html', function ( $h, $aktiv, $t ) {
	if ( ! mxp_ok() || ! in_array( $aktiv, mxp_ansichten(), true ) ) { return $h; }
	$reihe = isset( $_GET['reihe'] ) ? sanitize_key( wp_unslash( $_GET['reihe'] ) ) : '';
	$ak = 'uebung' === $aktiv ? ( in_array( $reihe, array( 'astral', 'dissoziation', 'luzid' ), true ) ? $reihe : '' ) : $aktiv;
	return $h; // bei AI Mind und Analyse sitzt die Gesprächszeit im Rahmen // die Reiter AI-Mind, Wandel usw. sind erstmal weg
}, 20, 3 );

// Zugang: nur die Admin-Person. Alle anderen sehen nur den Hinweis.
add_filter( 'mxco_ansicht', function ( $x, $ans, $uid ) {
	if ( ! in_array( $ans, mxp_ansichten(), true ) ) { return $x; }
	$ak = array( 'wissen' => 'wissen', 'transformation' => 'wandel', 'klartraum' => 'klartraum' );
	if ( ! mxp_ok() || ( isset( $ak[ $ans ] ) && ! mxp_hat_zugang( $ak[ $ans ] ) ) || ( 'analyse' === $ans && ( ! function_exists( 'mxan_zugang' ) || ! mxan_zugang() ) ) ) {
		return '<div class="mxk-card"><h3>&#129517; ' . esc_html( function_exists( 'mxu_name' ) ? mxu_name() : 'Mentor Portal' ) . '</h3><p>&#128274; Das Mentor Portal ist noch geschlossen.</p></div>'; // kein Kauf, kein Frühzugang: es öffnet erst nach Freigabe
	}
	if ( 'wissen' === $ans ) { return ( function_exists( 'mxw_chat_html' ) ? mxw_chat_html( true ) : '<p>Die Wissens-KI ist nicht aktiv.</p>' ); }
	if ( 'analyse' === $ans ) { return mxan_karte_html( mxp_url( 'analyse' ), true ); } // nur Meine Analyse; die alte Logbuch-Auswertung unter der Seite ist entfernt (Nicki, 28.11.2026)
	if ( 'uebung' === $ans && in_array( isset( $_GET['reihe'] ) ? sanitize_key( wp_unslash( $_GET['reihe'] ) ) : '', array( 'astral', 'dissoziation' ), true ) ) { return mxp_bald_html( sanitize_key( wp_unslash( $_GET['reihe'] ) ), $x ); } // 1.611.0: drei Kacheln, alle gesperrt
	if ( 'uebung' === $ans ) { $tl = mxp_teil_html( $x ); if ( null !== $tl ) { return $tl; } } // Deep Dive mit Ego & Aspekte, Dissoziation mit Matrix & Realität
	if ( 'uebung' === $ans && empty( $_GET['reihe'] ) && empty( $_GET['meld'] ) && is_string( $x ) ) { return mxp_start_html(); }
	return $x;
}, 50, 3 );

// Hinweis auf die Gesprächszeit ganz unten (Analyse hat ihn im eigenen Rahmen, die Übersicht keinen)
add_filter( 'mxco_ansicht', function ( $x, $ans, $uid ) {
	if ( ! is_string( $x ) || ! in_array( $ans, array( 'wissen', 'transformation', 'klartraum', 'uebung' ), true ) || ! mxp_ok() ) { return $x; }
	if ( 'uebung' === $ans && empty( $_GET['reihe'] ) && empty( $_GET['meld'] ) ) { return $x; }
	if ( false !== strpos( $x, 'mxp-kost' ) || false !== strpos( $x, 'mxpb-r' ) || false !== strpos( $x, 'noch geschlossen' ) ) { return $x; }
	return $x . ( 'wissen' === $ans ? '' : mxp_bud_balken() ) . mxp_kostenhinweis( 'chat' ); // AI Mind hat die Gesprächszeit schon in der Kachel
}, 99, 3 );

// Wandel und Klartraum wohnen im Mentor Portal, nicht im BaseCamp
add_filter( 'mxco_tabs', function ( $t ) { unset( $t['transformation'], $t['klartraum'] ); return $t; }, 1000 );

// Keine Mentor-Portal-Kachel unten: der Zugang ist die goldene Leiste auf der Startseite
add_filter( 'mxco_tabs', function ( $t ) {
	unset( $t['uebung'], $t['portal'] );
	return $t;
}, 1001 );
