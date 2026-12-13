<?php
/* Matrixxer Core – Modul: Shop neu (Übersicht, Masterprotokoll, Bereiche) */
if ( ! defined( 'ABSPATH' ) ) { exit; }
/**
 * Matrixxer: neuer Shop (deutsch).
 *
 * Aufbau von oben nach unten (Shop-Übersicht /shop/ und Kategorie-Seiten):
 *   1. Überschrift "Matrixxer Shop" (vom Theme) und Suchfeld
 *   2. Reihe mit Kacheln: Shop Übersicht, Neueste Produkte, Essenzen, Transmissionen, Kurse, Coaching, Kostenlos, Masterprotokoll
 *   3. Darunter der gewählte Bereich. Ein Tipp auf eine Kachel lädt die Seite nicht neu, der Bereich öffnet darunter.
 *      Shop Übersicht = Basic (Auswahl im Produkt unter Allgemein, Feld "Shop-Kopf (Basic): Position") plus alle Bereiche.
 *      Neueste Produkte = Auswahl im Produkt (Feld "Shop (Neueste Produkte): Position"), in der Übersicht direkt unter Basic.
 *      Essenzen = in den Stufen des Masterprotokolls (Phase 1 und 2, 3, 4, 5, Begleitend, Weitere Essenzen).
 * Ein Produkt erscheint in jedem Bereich, zu dem es gehört (Kostenlose nur unter Kostenlos).
 * Die Registerkarten oben (Modul 29) entfallen im Shop, bleiben aber bei der Suche. Englischer Shop: unverändert.
 */

/* ---------- Hilfen ---------- */

function mxshn_norm( $s ) {
	$s = html_entity_decode( (string) $s, ENT_QUOTES, 'UTF-8' );
	if ( function_exists( 'remove_accents' ) ) { $s = remove_accents( $s ); }
	return preg_replace( '/[^a-z0-9]/', '', strtolower( $s ) );
}

/* Stufen des Masterprotokolls: Schlüssel => array( Überschrift, Zeile, Namen (normalisiert), Farbe, Pastell ) */
function mxshn_protokoll() {
	return array(
		'p12' => array( 'Phase 1 und 2 nach Masterprotokoll', 'Einführung und Integration, Woche 1 bis 8', array( 'ultimate', 'omniguard', 'mindshift', 'harmonix' ), '#7c5cc4', '#f3effb' ),
		'p3'  => array( 'Phase 3 nach Masterprotokoll', 'Seelencodierung und Persönlichkeit, ab Monat 3', array( 'medicon', 'chakrastar', 'selfmastery', 'cosmiclove', 'goddessglow' ), '#3f6fb5', '#ecf2fa' ),
		'p4'  => array( 'Phase 4 nach Masterprotokoll', 'Spezialmodule', array( 'loveeros', 'psychicpower', 'speechcraft', 'richrise', 'holistix', 'holistics' ), '#2a8c8c', '#e9f5f5' ),
		'p5'  => array( 'Phase 5 nach Masterprotokoll', 'Abschluss, wenn du dich bereit fühlst', array( 'offmatrix', 'allonesoul' ), '#b05d7e', '#f9edf2' ),
		'beg' => array( 'Begleitend nach Masterprotokoll', 'Jederzeit, zu jeder Phase', array( 'elementum', 'vitazen', 'biobalance', 'changenow' ), '#c9a24a', '#fbf6e8' ),
	);
}

/* Ordnet Essenzen (id => Titel) den Stufen zu. Rückgabe: array( 'p12' => array(ids), ..., 'weitere' => array(ids) ) */
function mxshn_zuordnen( $titel_nach_id ) {
	$out    = array();
	$benutzt = array();
	foreach ( mxshn_protokoll() as $k => $def ) {
		$out[ $k ] = array();
		foreach ( $def[2] as $key ) {
			foreach ( $titel_nach_id as $id => $t ) {
				if ( isset( $benutzt[ $id ] ) ) { continue; }
				if ( false !== strpos( mxshn_norm( $t ), $key ) ) {
					$out[ $k ][]    = $id;
					$benutzt[ $id ] = 1;
					break;
				}
			}
		}
	}
	$out['weitere'] = array();
	foreach ( $titel_nach_id as $id => $t ) {
		if ( ! isset( $benutzt[ $id ] ) ) { $out['weitere'][] = $id; }
	}
	return $out;
}

/* Bereiche der Übersicht: Schlüssel => array( Name, Kategorie-Slugs, Farbe, Pastell, Zeile ) */
function mxshn_bereiche() {
	return array(
		'neu'            => array( 'Neueste Produkte', array(), '#c0653b', '#fbf0e9', 'Frisch im Shop' ),
		'essenzen'       => array( 'Essenzen', array( 'energie-essenzen' ), '#7c5cc4', '#f3effb', 'Nach Masterprotokoll geordnet' ),
		'transmissionen' => array( 'Transmissionen', array( 'flux-transmissionen' ), '#2a8c8c', '#e9f5f5', 'Direkt von FLUX' ),
		'kurse'          => array( 'Kurse', array( 'onlinekurse' ), '#3f6fb5', '#ecf2fa', 'Seminare und Onlinekurse' ),
		'coaching'       => array( 'Coaching', array( 'coaching-astralreisen', 'coaching-training', 'coaching-und-training' ), '#b05d7e', '#f9edf2', 'Mentor Portal, Ruhepol, Beratung' ),
		'kostenlos'      => array( 'Kostenlos', array( 'free-kostenlose' ), '#4a9a62', '#ecf6ef', 'Zum Reinschnuppern' ),
	);
}

function mxshn_masterprotokoll_url() { return home_url( '/essenzen-masterprotokoll/' ); }

function mxshn_term_url( $slugs ) {
	foreach ( (array) $slugs as $s ) {
		$t = get_term_by( 'slug', $s, 'product_cat' );
		if ( $t && ! is_wp_error( $t ) ) {
			$l = get_term_link( $t );
			if ( ! is_wp_error( $l ) ) { return $l; }
		}
	}
	return function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/shop/' );
}

function mxshn_gratis( $p ) {
	return '' !== $p->get_price() && 0.0 === (float) $p->get_price();
}

/* Alle deutschen, sichtbaren Produkte, neueste zuerst (einmal pro Aufruf) */
function mxshn_alle() {
	static $c = null;
	if ( null !== $c ) { return $c; }
	$excl = function_exists( 'mx_english_product_ids' ) ? mx_english_product_ids() : array();
	$c    = wc_get_products( array(
		'status'     => 'publish',
		'limit'      => -1,
		'orderby'    => 'date',
		'order'      => 'DESC',
		'visibility' => 'catalog',
		'exclude'    => $excl,
	) );
	return is_array( $c ) ? $c : array();
}

function mxshn_in( $p, $slugs ) {
	return has_term( $slugs, 'product_cat', $p->get_id() );
}

/* Basic-Produkte in der eingestellten Reihenfolge */
function mxshn_basic() {
	$ids = get_posts( array(
		'post_type'   => 'product',
		'post_status' => 'publish',
		'numberposts' => -1,
		'fields'      => 'ids',
		'meta_key'    => '_mxshn_basic',
		'orderby'     => 'meta_value_num',
		'order'       => 'ASC',
		'meta_query'  => array( array( 'key' => '_mxshn_basic', 'value' => '', 'compare' => '!=' ) ),
	) );
	$out = array();
	foreach ( $ids as $id ) {
		$p = wc_get_product( $id );
		if ( $p && $p->is_visible() ) { $out[] = $p; }
	}
	return $out;
}

/* Neueste Produkte in der eingestellten Reihenfolge (Auswahl im Produkt unter Allgemein, Feld "Shop (Neueste Produkte): Position") */
function mxshn_neu() {
	$ids = get_posts( array(
		'post_type'   => 'product',
		'post_status' => 'publish',
		'numberposts' => -1,
		'fields'      => 'ids',
		'meta_key'    => '_mxshn_neu',
		'orderby'     => 'meta_value_num',
		'order'       => 'ASC',
		'meta_query'  => array( array( 'key' => '_mxshn_neu', 'value' => '', 'compare' => '!=' ) ),
	) );
	$out = array();
	foreach ( $ids as $id ) {
		$p = wc_get_product( $id );
		if ( $p && $p->is_visible() ) { $out[] = $p; }
	}
	return $out;
}

/* ---------- Kacheln und Bereiche (HTML) ---------- */

/* Titel in der Shop-Kachel: Kurztitel aus dem Produkt (Feld "Shop-Kachel: Kurztitel"), sonst der volle Produktname */
function mxshn_kurztitel( $p ) {
	$k = trim( (string) get_post_meta( $p->get_id(), '_mxshn_kurz', true ) );
	return '' !== $k ? $k : $p->get_name();
}

function mxshn_karte( $p ) {
	$preis = mxshn_gratis( $p ) ? 'Kostenlos' : $p->get_price_html();
	return '<a class="mxshn-c" href="' . esc_url( get_permalink( $p->get_id() ) ) . '">'
		. '<span class="mxshn-i">' . $p->get_image( 'woocommerce_thumbnail', array( 'loading' => 'lazy' ) ) . '</span>'
		. '<span class="mxshn-x"><span class="mxshn-t" title="' . esc_attr( $p->get_name() ) . '">' . esc_html( mxshn_kurztitel( $p ) ) . '</span>'
		. '<span class="mxshn-p">' . $preis . '</span></span></a>';
}

function mxshn_sektion( $titel, $zeile, $farbe, $pastell, $produkte, $link = '', $karussell = false, $spalten = 0 ) {
	if ( ! $produkte ) { return ''; }
	$n  = count( $produkte );
	// bis 4 Produkte: breite Karten (Bild links), so füllt die Reihe die ganze Breite; 5 bis 8: eine volle Reihe; mehr: 6 pro Reihe
	$kl = ''; $sp = 6;
	if ( $n <= 4 ) { $sp = max( 3, $n ); $kl = ' mxshn-w'; } elseif ( $n <= 8 ) { $sp = $n; if ( $n >= 7 ) { $kl = ' mxshn-eng'; } }
	if ( $spalten > 0 && ! $karussell ) { $sp = $spalten; $kl = ' mxshn-m'; } // feste Zeilen (z. B. 4 + 4)
	$h  = '<section class="mxshn-s' . $kl . ( $karussell ? ' mxshn-k' : '' ) . '" style="--c:' . esc_attr( $farbe ) . ';--t:' . esc_attr( $pastell ) . ';--n:' . (int) $sp . ';--m:' . ( $sp > 3 ? 2 : (int) $sp ) . '">';
	$h .= '<header><h2>' . esc_html( $titel ) . '</h2>';
	if ( $zeile ) { $h .= '<span class="mxshn-u">' . esc_html( $zeile ) . '</span>'; }
	if ( $link ) { $h .= '<span class="mxshn-l">' . $link . '</span>'; }
	$h .= '</header>';
	if ( $karussell ) { $h .= '<div class="mxshn-kw"><button type="button" class="mxshn-pf l" aria-label="Nach links">&#10094;</button><div class="mxshn-g">'; } else { $h .= '<div class="mxshn-g">'; }
	foreach ( $produkte as $p ) { $h .= mxshn_karte( $p ); }
	$h .= '</div>';
	if ( $karussell ) { $h .= '<button type="button" class="mxshn-pf r" aria-label="Nach rechts">&#10095;</button></div>'; }
	return $h . '</section>';
}

function mxshn_link( $url, $text ) {
	return '<a href="' . esc_url( $url ) . '">' . esc_html( $text ) . ' &rarr;</a>';
}

function mxshn_css() {
	return '<style>'
	. '.mxshn{max-width:1200px;margin:0 auto;padding:8px 12px 30px;font-size:15px;color:#1c1830}.mxshn *{box-sizing:border-box}'
	. '.mxshn-s{background:#fff;border:1px solid var(--c);border-top:6px solid var(--c);border-radius:16px;margin:0 0 22px;padding:16px 16px 18px;box-shadow:0 2px 10px rgba(20,16,46,.06)}'
	. '.mxshn-s>header{display:flex;flex-wrap:wrap;align-items:baseline;gap:4px 12px;margin:0 0 12px}.mxshn-s>header h2{order:1;flex:0 1 auto;max-width:100%;white-space:normal!important;overflow:visible!important;text-overflow:clip!important;overflow-wrap:anywhere}.mxshn-s>header .mxshn-l{order:2}.mxshn-s>header .mxshn-u{order:3;flex:1 0 100%;white-space:normal!important;overflow:visible!important;text-overflow:clip!important;line-height:1.35}'
	. '.mxshn-s h2{margin:0;font-size:22px;line-height:1.2;color:#1c1830}'
	. '.mxshn-u{color:#5a5670;font-size:14px}'
	. '.mxshn-l{margin-left:auto;font-weight:600;font-size:14px}.mxshn-l a{color:#3b2f7a!important;text-decoration:none!important}.mxshn-l a:hover{text-decoration:underline!important}'
	. '.mxshn-g{display:grid;grid-template-columns:repeat(var(--n,6),minmax(0,1fr));gap:12px}.mxshn-eng .mxshn-g{gap:10px}.mxshn-x{display:flex;flex-direction:column;flex:1;min-width:0}.mxshn-eng .mxshn-t{font-size:13px;padding:8px 8px 2px}.mxshn-eng .mxshn-p{font-size:13px;padding:2px 8px 9px}'
	. '.mxshn-c{display:flex;flex-direction:column;background:var(--t);border:1px solid var(--c);border-radius:12px;overflow:hidden;text-decoration:none!important;color:#1c1830!important;transition:transform .15s,box-shadow .15s}'
	. '.mxshn-c:hover{transform:translateY(-2px);box-shadow:0 6px 16px rgba(20,16,46,.14)}'
	. '.mxshn-i{display:block;aspect-ratio:1/1;background:#fff;overflow:hidden}.mxshn-i img{width:100%;height:100%;object-fit:cover;display:block;margin:0}'
	. '.mxshn-t{padding:9px 10px 2px;font-weight:700;font-size:14px;line-height:1.3;overflow:visible;overflow-wrap:anywhere;hyphens:auto;min-height:2.9em}'
	. '.mxshn-p{padding:2px 10px 10px;font-size:14px;color:#3b3560;margin-top:auto}.mxshn-p .woocommerce-Price-amount{font-weight:700}'
	. '.mxshn-w .mxshn-c{flex-direction:row;align-items:center}.mxshn-w .mxshn-i{width:36%;flex:none}.mxshn-w .mxshn-x{padding:6px 4px}.mxshn-w .mxshn-t{font-size:16px;min-height:0;padding:6px 12px 2px;}.mxshn-w .mxshn-p{font-size:15px;padding:2px 12px 8px;margin-top:0}'
	. '.mxshn-kw{position:relative}.mxshn-k .mxshn-g{display:flex;gap:12px;overflow-x:auto;scroll-snap-type:x proximity;scroll-behavior:smooth;padding:4px 2px 10px;scrollbar-width:thin}.mxshn-k .mxshn-c{flex:0 0 170px;scroll-snap-align:start}'
	. '.mxshn-pf{position:absolute;top:38%;z-index:3;width:54px;height:54px;border-radius:50%;border:2px solid var(--c);background:#fff;color:var(--c);font-size:26px;line-height:1;cursor:pointer;box-shadow:0 4px 14px rgba(20,16,46,.25);padding:0;display:flex;align-items:center;justify-content:center}.mxshn-pf:hover{background:var(--c);color:#fff}.mxshn-pf.l{left:-14px}.mxshn-pf.r{right:-14px}'
	. '.mxshn-bg{display:grid;grid-template-columns:repeat(7,minmax(0,1fr));gap:12px;margin:0 0 22px}'
	. '.mxshn-b.is-on{box-shadow:0 0 0 3px var(--c),0 6px 16px rgba(20,16,46,.16);background:#fff}'
	. '.mxshn-pn[hidden]{display:none!important}'
	. '.mxshn-top{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px 20px;margin:0 0 16px}.mxshn-top{justify-content:flex-end}.mxshn-in{position:relative!important}.mxshn-in .mxshn-sf{position:absolute;right:28px;top:50%;transform:translateY(-50%);margin:0;width:380px;max-width:42%}@media(max-width:700px){.mxshn-in .mxshn-sf{position:static;transform:none;width:auto;max-width:none;margin:0 16px 16px;flex:none!important;height:auto!important;min-height:0!important;align-self:stretch}.mxshn-in .mxshn-sf input[type=search]{height:auto!important;line-height:1.3!important}.mxshn-in .mxshn-sf button{flex:none;height:auto}}.mxshn-sf{display:flex;flex:0 1 420px;align-items:stretch;width:100%;max-width:420px;margin:0;border:1px solid #cfc9e6;border-radius:999px;background:#fff;overflow:hidden}'
	. '.mxshn-sf input[type=search]{flex:1;min-width:0;border:0!important;background:transparent!important;padding:11px 18px!important;font:inherit;font-size:15px;outline:0;box-shadow:none!important;height:auto!important;min-height:0!important;color:#1c1830!important}'
	. '.mxshn-sf button{border:0;background:linear-gradient(135deg,#d03a38,#a62523);color:#fff;font:inherit;font-weight:600;padding:11px 22px;cursor:pointer}'
	. 'body.mxshn-on #secondary,body.mxshn-on .ast-header-breadcrumb{display:none!important}'
	. 'body.mxshn-on #primary{width:100%!important;max-width:100%!important;margin:0!important;padding-left:0!important;padding-right:0!important;border:0!important}'
	. '.mxshn-b{display:flex;flex-direction:column;gap:3px;background:var(--t);border:1px solid var(--c);border-top:6px solid var(--c);border-radius:12px;padding:12px 12px 14px;text-decoration:none!important;color:#1c1830!important;transition:transform .15s,box-shadow .15s}'
	. '.mxshn-b:hover{transform:translateY(-2px);box-shadow:0 6px 16px rgba(20,16,46,.14)}'
	. '.mxshn-b b{font-size:16px;line-height:1.2}.mxshn-b span{font-size:13px;color:#5a5670;line-height:1.3}.mxshn-b em{font-style:normal;font-size:13px;font-weight:600;color:#3b2f7a}'
	. '.mxshn-n{margin:0 0 16px;font-size:14px;color:#5a5670}.mxshn-n a{color:#3b2f7a!important;font-weight:600}'
	. 'body.mxshn-on ul.products,body.mxshn-on .woocommerce-pagination,body.mxshn-on .woocommerce-result-count,body.mxshn-on .woocommerce-ordering{display:none!important}'
	. '@media(max-width:1000px){.mxshn-w .mxshn-g{grid-template-columns:repeat(2,minmax(0,1fr))}.mxshn-pf{width:46px;height:46px;font-size:22px}.mxshn-g{grid-template-columns:repeat(3,minmax(0,1fr))}.mxshn-eng .mxshn-g{grid-template-columns:repeat(4,minmax(0,1fr))}.mxshn-bg{grid-template-columns:repeat(3,minmax(0,1fr))}.mxshn-bg .mxshn-b:first-child{grid-column:1/-1}.mxshn-m .mxshn-g{grid-template-columns:repeat(var(--m,2),minmax(0,1fr))}}'
	. '@media(max-width:600px){.mxshn-w .mxshn-g{grid-template-columns:1fr}.mxshn-k .mxshn-c{flex-basis:140px}.mxshn-pf.l{left:-6px}.mxshn-pf.r{right:-6px}.mxshn{padding:6px 8px 24px}.mxshn-sf{max-width:none}.mxshn-g,.mxshn-eng .mxshn-g,.mxshn-m .mxshn-g,.mxshn-bg{grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}.mxshn-s{padding:12px 10px 14px}.mxshn-s h2{font-size:19px}.mxshn-l{margin-left:0;width:100%}}'
	. '</style>';
}

/* ---------- Bereiche (Inhalte) ---------- */

/* Essenzen in den Stufen des Masterprotokolls */
function mxshn_essenzen_html( $prod ) {
	$titel = array();
	$nach  = array();
	foreach ( $prod as $p ) { $titel[ $p->get_id() ] = $p->get_name(); $nach[ $p->get_id() ] = $p; }
	$z = mxshn_zuordnen( $titel );
	$h = '<p class="mxshn-n">Die Essenzen stehen in den Stufen des Masterprotokolls. <a href="' . esc_url( mxshn_masterprotokoll_url() ) . '">Zum Masterprotokoll &rarr;</a></p>';
	foreach ( mxshn_protokoll() as $k => $def ) {
		$l = array();
		foreach ( $z[ $k ] as $id ) { $l[] = $nach[ $id ]; }
		$h .= mxshn_sektion( $def[0], $def[1], $def[3], $def[4], $l, mxshn_link( mxshn_masterprotokoll_url(), 'Zum Masterprotokoll' ) );
	}
	$w = array();
	foreach ( $z['weitere'] as $id ) { $w[] = $nach[ $id ]; }
	return $h . mxshn_sektion( 'Weitere Essenzen', 'Nicht im Masterprotokoll', '#6b7a8f', '#eff2f6', $w );
}

/* Produkte je Bereich. Kostenlose stehen nur unter Kostenlos, alle anderen in jedem Bereich, zu dem sie gehören. */
/* Feste Reihenfolge und Spalten je Bereich: Kurse 4 + 4, Coaching 3 + 3. Jede Zeile von mxshn_folge() = Schlüsselteile, die alle im Namen vorkommen müssen. */
function mxshn_spalten( $k ) { $m = array( 'kurse' => 4, 'coaching' => 3 ); return $m[ $k ] ?? 0; }
function mxshn_folge( $k ) {
	$f = array(
		'kurse'    => array( array( 'rausausdermatrix' ), array( 'hinterdenkulissen' ), array( 'dissoziation' ), array( 'astralreisen', 'teil1' ), array( 'zirbeldr' ), array( 'astralreisen', 'seminar2' ), array( 'deepstate' ), array( 'wasistdiematrix' ) ),
		'coaching' => array( array( 'mentorportal' ), array( 'ruhepol' ), array( 'reiseservice' ), array( 'antwortenvonflux' ), array( 'infinityportal' ), array( 'selbstheilung' ) ),
	);
	return $f[ $k ] ?? array();
}
function mxshn_ordnen( $prod, $folge ) {
	if ( ! $folge ) { return $prod; }
	$aus = array(); $rest = $prod;
	foreach ( $folge as $teile ) {
		$best = null; $bi = null;
		foreach ( $rest as $i => $p ) {
			$n = mxshn_norm( $p->get_name() ); $ok = true;
			foreach ( $teile as $t ) { if ( false === strpos( $n, $t ) ) { $ok = false; break; } }
			if ( $ok && ( null === $best || strlen( $n ) < strlen( mxshn_norm( $best->get_name() ) ) ) ) { $best = $p; $bi = $i; }
		}
		if ( $best ) { $aus[] = $best; unset( $rest[ $bi ] ); }
	}
	return array_merge( $aus, array_values( $rest ) );
}

function mxshn_liste( $reiter = true ) {
	$bereiche = mxshn_bereiche();
	$liste    = array();
	foreach ( $bereiche as $k => $b ) { $liste[ $k ] = array(); }
	$liste['neu'] = mxshn_neu();
	foreach ( mxshn_alle() as $p ) {
		if ( mxshn_gratis( $p ) || mxshn_in( $p, $bereiche['kostenlos'][1] ) ) { $liste['kostenlos'][] = $p; continue; }
		foreach ( array( 'essenzen', 'transmissionen', 'kurse', 'coaching' ) as $k ) {
			if ( mxshn_in( $p, $bereiche[ $k ][1] ) ) { $liste[ $k ][] = $p; }
		}
		if ( false !== strpos( mxshn_norm( $p->get_name() ), 'infinityportal' ) && ! in_array( $p, $liste['coaching'], true ) ) { $liste['coaching'][] = $p; } // FLUX Infinity Portal auch bei Coaching
	}
	if ( ! $reiter ) { return $liste; } // Shop Übersicht: Liste wie sie ist
	// nur in den Reitern: kostenlose Kurse stehen auch unter Kurse (und weiter unter Kostenlos), feste Reihenfolge
	foreach ( $liste['kostenlos'] as $p ) { if ( mxshn_in( $p, $bereiche['kurse'][1] ) && ! in_array( $p, $liste['kurse'], true ) ) { $liste['kurse'][] = $p; } }
	foreach ( array( 'kurse', 'coaching' ) as $k ) { $liste[ $k ] = mxshn_ordnen( $liste[ $k ], mxshn_folge( $k ) ); }
	return $liste;
}

function mxshn_panel_uebersicht( $liste, $reiter = null ) {
	$bereiche = mxshn_bereiche();
	$h = mxshn_sektion( 'Basic: dein Einstieg', 'Die wichtigsten Essenzen und Begleitung für den Start', '#c9a24a', '#fbf6e8', mxshn_basic() );
	if ( ! empty( $liste['neu'] ) ) {
		$bn = $bereiche['neu'];
		$h .= mxshn_sektion( $bn[0], $bn[4], $bn[2], $bn[3], $liste['neu'], '<a href="' . esc_url( mxshn_term_url( $bn[1] ) ) . '" data-go="neu">Alle ansehen &rarr;</a>' );
	}
	foreach ( array( 'kurse', 'essenzen', 'coaching', 'transmissionen', 'kostenlos' ) as $k ) {
		$b    = $bereiche[ $k ];
		$prod = $liste[ $k ];
		$n    = $reiter ? count( $reiter[ $k ] ) : count( $prod );
		$txt  = ( 'essenzen' === $k ) ? 'Alle ' . $n . ' Essenzen nach Masterprotokoll' : 'Alle ' . $n . ' ansehen';
		$link = '<a href="' . esc_url( mxshn_term_url( $b[1] ) ) . '" data-go="' . esc_attr( $k ) . '">' . esc_html( $txt ) . ' &rarr;</a>';
		if ( 'essenzen' === $k ) {
			// alle Essenzen in der Reihenfolge des Masterprotokolls, zum Verschieben mit Pfeilen
			$titel = array(); $nach = array();
			foreach ( $prod as $p ) { $titel[ $p->get_id() ] = $p->get_name(); $nach[ $p->get_id() ] = $p; }
			$z = mxshn_zuordnen( $titel ); $ges = array();
			foreach ( array_merge( array_keys( mxshn_protokoll() ), array( 'weitere' ) ) as $gk ) { foreach ( $z[ $gk ] as $id ) { $ges[] = $nach[ $id ]; } }
			$h .= mxshn_sektion( $b[0], $b[4], $b[2], $b[3], $ges, $link, true );
			continue;
		}
		$h .= mxshn_sektion( $b[0], $b[4], $b[2], $b[3], $prod, $link );
	}
	return $h;
}

/* ---------- Seite ---------- */

function mxshn_seite() {
	$bereiche = mxshn_bereiche();
	$liste    = mxshn_liste();        // Reiter (feste Reihenfolge, Kurse mit kostenlosem Kurs)
	$uliste   = mxshn_liste( false ); // Shop Übersicht wie zuvor
	$shop_url = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/shop/' );

	// Welcher Bereich ist zuerst offen?
	$aktiv = 'uebersicht';
	$extra = '';
	if ( 'kategorie' === mxshn_modus() ) {
		$term = get_queried_object();
		$aktiv = '';
		if ( $term && ! empty( $term->slug ) ) {
			foreach ( $bereiche as $k => $b ) {
				if ( in_array( $term->slug, $b[1], true ) ) { $aktiv = $k; }
			}
			if ( '' === $aktiv ) {
				$aktiv = 'kat';
				$prod  = array();
				foreach ( mxshn_alle() as $p ) { if ( has_term( $term->term_id, 'product_cat', $p->get_id() ) ) { $prod[] = $p; } }
				$extra = '<div class="mxshn-pn" data-p="kat">' . mxshn_sektion( $term->name, '', '#c9a24a', '#fbf6e8', $prod ) . '</div>';
			}
		}
		if ( '' === $aktiv ) { $aktiv = 'uebersicht'; }
	}

	// Die Suche wandert per Skript in die Titelzeile des Themes (lila Zeile "Matrixxer Shop"); ohne diese Zeile bleibt sie hier stehen
	$h  = '<div class="mxshn-top"><form class="mxshn-sf" role="search" method="get" action="' . esc_url( home_url( '/' ) ) . '">'
		. '<input type="search" name="s" placeholder="Produkte suchen" aria-label="Produkte suchen" value="">'
		. '<input type="hidden" name="post_type" value="product"><button type="submit">Suchen</button></form></div>';

	// Reihe mit Kacheln
	$gesamt = count( mxshn_alle() );
	$h .= '<div class="mxshn-bg">';
	$h .= '<a class="mxshn-b' . ( 'uebersicht' === $aktiv ? ' is-on' : '' ) . '" data-p="uebersicht" style="--c:#c9a24a;--t:#fbf6e8" href="' . esc_url( $shop_url ) . '"><b>Shop Übersicht</b><span>Alles auf einen Blick</span><em>' . (int) $gesamt . ' Produkte</em></a>';
	foreach ( $bereiche as $k => $b ) {
		$n  = count( $liste[ $k ] );
		$h .= '<a class="mxshn-b' . ( $k === $aktiv ? ' is-on' : '' ) . '" data-p="' . esc_attr( $k ) . '" style="--c:' . esc_attr( $b[2] ) . ';--t:' . esc_attr( $b[3] ) . '" href="' . esc_url( mxshn_term_url( $b[1] ) ) . '">'
			. '<b>' . esc_html( $b[0] ) . '</b><span>' . esc_html( $b[4] ) . '</span><em>' . (int) $n . ( 1 === $n ? ' Produkt' : ' Produkte' ) . '</em></a>';
	}
	$h .= '</div>';

	// Bereiche darunter
	$h .= '<div class="mxshn-pn" data-p="uebersicht">' . mxshn_panel_uebersicht( $uliste, $liste ) . '</div>';
	foreach ( $bereiche as $k => $b ) {
		$inhalt = ( 'essenzen' === $k ) ? mxshn_essenzen_html( $liste[ $k ] ) : mxshn_sektion( $b[0], $b[4], $b[2], $b[3], $liste[ $k ], '', false, mxshn_spalten( $k ) );
		$h .= '<div class="mxshn-pn" data-p="' . esc_attr( $k ) . '">' . $inhalt . '</div>';
	}
	$h .= $extra;

	// Umschalten ohne Neuladen
	$h .= '<script>(function(){var r=document.querySelector(".mxshn");if(!r)return;'
		. 'var ti=r.querySelectorAll(".mxshn-b[data-p]"),pa=r.querySelectorAll(".mxshn-pn"),row=r.querySelector(".mxshn-bg");'
		. 'function show(k,push){var f=false;for(var i=0;i<pa.length;i++){var on=pa[i].getAttribute("data-p")===k;pa[i].hidden=!on;if(on)f=true;}'
		. 'if(!f)return false;for(var j=0;j<ti.length;j++){ti[j].classList.toggle("is-on",ti[j].getAttribute("data-p")===k);}'
		. 'if(push){try{history.replaceState(null,"","#"+k);}catch(e){}'
		. 'var b=row.getBoundingClientRect();if(b.bottom>window.innerHeight*0.6||b.bottom<0){window.scrollTo({top:window.pageYOffset+b.bottom-70,behavior:"smooth"});}}return true;}'
		. 'for(var i=0;i<ti.length;i++){(function(t){t.addEventListener("click",function(e){e.preventDefault();show(t.getAttribute("data-p"),true);});})(ti[i]);}'
		. 'var go=r.querySelectorAll("[data-go]");for(var g=0;g<go.length;g++){(function(a){a.addEventListener("click",function(e){e.preventDefault();show(a.getAttribute("data-go"),true);});})(go[g]);}'
		. '(function(){var f=r.querySelector(".mxshn-sf"),t=r.querySelector(".mxshn-top");if(!f)return;var hs=document.querySelectorAll("h1,h2"),h=null;for(var i=0;i<hs.length;i++){if(!r.contains(hs[i])&&/^\\s*matrixxer shop\\s*$/i.test(hs[i].textContent||"")){h=hs[i];break}}if(!h)return;var b=h.parentNode,n=0;while(b&&b!==document.body&&n<6){var c=getComputedStyle(b);if((c.backgroundImage&&c.backgroundImage!=="none")||(c.backgroundColor&&c.backgroundColor!=="rgba(0, 0, 0, 0)"&&c.backgroundColor!=="transparent")){break}b=b.parentNode;n++}if(!b||b===document.body)b=h.parentNode;b.classList.add("mxshn-in");b.appendChild(f);if(t)t.style.display="none"})();'
		. 'show(' . wp_json_encode( $aktiv ) . ',false);var h=(location.hash||"").replace("#","");if(h)show(h,false);'
		. '})();</script>';
	return $h;
}

/* ---------- Einhängen ---------- */

function mxshn_modus() {
	if ( is_admin() || ! function_exists( 'is_shop' ) || ! function_exists( 'wc_get_products' ) ) { return ''; }
	if ( function_exists( 'mxsh_is_en_product_context' ) && mxsh_is_en_product_context() ) { return ''; }
	if ( function_exists( 'mx_is_english_page' ) && mx_is_english_page() ) { return ''; }
	if ( is_shop() && ! is_search() ) { return 'uebersicht'; }
	if ( is_product_category() ) { return 'kategorie'; }
	return '';
}

add_filter( 'body_class', function ( $c ) {
	if ( mxshn_modus() ) { $c[] = 'mxshn-on'; }
	return $c;
} );

// Die normale Produktliste braucht hier nicht mehr geladen zu werden (sie ist ausgeblendet)
add_filter( 'loop_shop_per_page', function ( $n ) {
	return mxshn_modus() ? 1 : $n;
}, 999 );

add_action( 'wp', function () {
	if ( ! mxshn_modus() ) { return; }
	remove_action( 'woocommerce_before_shop_loop', 'woocommerce_result_count', 20 );
	remove_action( 'woocommerce_before_shop_loop', 'woocommerce_catalog_ordering', 30 );
	add_action( 'woocommerce_before_shop_loop', 'mxshn_ausgabe', 5 );
}, 20 );

function mxshn_ausgabe() {
	static $done = false;
	if ( $done ) { return; }
	$done = true;
	$m = mxshn_modus();
	if ( ! $m ) { return; }
	echo mxshn_css() . '<div class="mxshn">' . mxshn_seite() . '</div>';
}

/* ---------- Auswahl im Produkt (Admin) ---------- */

add_action( 'woocommerce_product_options_general_product_data', function () {
	if ( ! function_exists( 'woocommerce_wp_text_input' ) ) { return; }
	woocommerce_wp_text_input( array(
		'id'                => '_mxshn_basic',
		'label'             => 'Shop-Kopf (Basic): Position',
		'type'              => 'number',
		'desc_tip'          => true,
		'description'       => 'Zahl eintragen (1 = ganz links), damit das Produkt oben in der Shop-Übersicht unter "Basic" steht. Leer lassen, wenn nicht.',
		'custom_attributes' => array( 'min' => '1', 'step' => '1' ),
	) );
	woocommerce_wp_text_input( array(
		'id'                => '_mxshn_neu',
		'label'             => 'Shop (Neueste Produkte): Position',
		'type'              => 'number',
		'desc_tip'          => true,
		'description'       => 'Zahl eintragen (1 = ganz links), damit das Produkt im Shop unter "Neueste Produkte" steht. Leer lassen, wenn nicht.',
		'custom_attributes' => array( 'min' => '1', 'step' => '1' ),
	) );
	woocommerce_wp_text_input( array(
		'id'          => '_mxshn_kurz',
		'label'       => 'Shop-Kachel: Kurztitel',
		'desc_tip'    => true,
		'description' => 'Kurzer Titel für die Kachel im Shop, zum Beispiel "OmniGuard: Allumfassender Schutz". Leer lassen = voller Produktname.',
	) );
} );

add_action( 'woocommerce_process_product_meta', function ( $id ) {
	if ( isset( $_POST['_mxshn_kurz'] ) ) {
		$k = trim( sanitize_text_field( wp_unslash( $_POST['_mxshn_kurz'] ) ) );
		if ( '' === $k ) { delete_post_meta( $id, '_mxshn_kurz' ); } else { update_post_meta( $id, '_mxshn_kurz', $k ); }
	}
	if ( isset( $_POST['_mxshn_neu'] ) ) {
		$n = (int) trim( (string) wp_unslash( $_POST['_mxshn_neu'] ) );
		if ( $n < 1 ) { delete_post_meta( $id, '_mxshn_neu' ); } else { update_post_meta( $id, '_mxshn_neu', $n ); }
	}
	if ( ! isset( $_POST['_mxshn_basic'] ) ) { return; }
	$v = (int) trim( (string) wp_unslash( $_POST['_mxshn_basic'] ) );
	if ( $v < 1 ) { delete_post_meta( $id, '_mxshn_basic' ); } else { update_post_meta( $id, '_mxshn_basic', $v ); }
} );

/* Einmalige Vorbelegung (Stand 11.12.2026): VitaZen, UltiMate, OmniGuard, MindShift, HarmoniX, Mentor Portal, Ruhepol (Fragen an FLUX ist seit 12.12.2026 nicht mehr in Basic) */
add_action( 'init', function () {
	if ( get_option( 'mxshn_basic_seed2' ) || ! function_exists( 'wc_get_products' ) ) { return; }
	$excl = function_exists( 'mx_english_product_ids' ) ? mx_english_product_ids() : array();
	$prods = wc_get_products( array( 'status' => 'publish', 'limit' => -1, 'exclude' => $excl ) );
	if ( ! $prods ) { return; }
	$want = array( 'vitazen', 'ultimate', 'omniguard', 'mindshift', 'harmonix', 'mentorportal', 'ruhepol' );
	foreach ( $want as $i => $key ) {
		$best = null;
		foreach ( $prods as $p ) {
			$n = mxshn_norm( $p->get_name() );
			if ( false === strpos( $n, $key ) ) { continue; }
			if ( ! $best || strlen( $n ) < strlen( mxshn_norm( $best->get_name() ) ) ) { $best = $p; }
		}
		if ( $best ) { update_post_meta( $best->get_id(), '_mxshn_basic', $i + 1 ); }
	}
	update_option( 'mxshn_basic_seed2', 1 ); update_option( 'mxshn_basic_seed', 1 );
}, 30 );

/* Einmalige Vorbelegung der Kurztitel für Basic (nur, wo noch keiner steht) */
add_action( 'init', function () {
	if ( get_option( 'mxshn_kurz_seed' ) || ! function_exists( 'wc_get_products' ) ) { return; }
	$excl  = function_exists( 'mx_english_product_ids' ) ? mx_english_product_ids() : array();
	$prods = wc_get_products( array( 'status' => 'publish', 'limit' => -1, 'exclude' => $excl ) );
	if ( ! $prods ) { return; }
	$kurz = array(
		'vitazen'          => 'VitaZen: Ganzheitliche Vitalität & Gesundheit',
		'ultimate'         => 'UltiMate: All-in-One Wonder',
		'omniguard'        => 'OmniGuard: Allumfassender Schutz',
		'mindshift'        => 'MindShift: Ego-Transformation',
		'harmonix'         => 'Harmonix: Harmonie & Frieden',
		'antwortenvonflux' => 'Persönliche Antworten von FLUX',
		'ruhepol'          => 'Ruhepol: Reset Nervensystem',
	);
	foreach ( $kurz as $key => $text ) {
		$best = null;
		foreach ( $prods as $p ) {
			$n = mxshn_norm( $p->get_name() );
			if ( false === strpos( $n, $key ) ) { continue; }
			if ( ! $best || strlen( $n ) < strlen( mxshn_norm( $best->get_name() ) ) ) { $best = $p; }
		}
		if ( $best && '' === trim( (string) get_post_meta( $best->get_id(), '_mxshn_kurz', true ) ) ) { update_post_meta( $best->get_id(), '_mxshn_kurz', $text ); }
	}
	update_option( 'mxshn_kurz_seed', 1 );
}, 31 );

/* Kurztitel Ruhepol (Stand 11.12.2026): "Ruhepol: Reset Nervensystem" (ersetzt den ersten Vorschlag, eigene Änderungen bleiben) */
add_action( 'init', function () {
	if ( get_option( 'mxshn_kurz_seed2' ) || ! function_exists( 'wc_get_products' ) ) { return; }
	$excl  = function_exists( 'mx_english_product_ids' ) ? mx_english_product_ids() : array();
	$best = null;
	foreach ( wc_get_products( array( 'status' => 'publish', 'limit' => -1, 'exclude' => $excl ) ) as $p ) {
		$n = mxshn_norm( $p->get_name() );
		if ( false === strpos( $n, 'ruhepol' ) ) { continue; }
		if ( ! $best || strlen( $n ) < strlen( mxshn_norm( $best->get_name() ) ) ) { $best = $p; }
	}
	if ( $best ) {
		$alt = trim( (string) get_post_meta( $best->get_id(), '_mxshn_kurz', true ) );
		if ( '' === $alt || 'Ruhepol: Nervensystem beruhigen' === $alt ) { update_post_meta( $best->get_id(), '_mxshn_kurz', 'Ruhepol: Reset Nervensystem' ); }
	}
	update_option( 'mxshn_kurz_seed2', 1 );
}, 32 );


/* Einmalig (12.12.2026): "Fragen an FLUX" raus aus Basic, auch wenn die Vorbelegung schon gelaufen ist */
add_action( 'init', function () {
	if ( get_option( 'mxshn_basic_seed3' ) || ! function_exists( 'wc_get_products' ) ) { return; }
	$excl  = function_exists( 'mx_english_product_ids' ) ? mx_english_product_ids() : array();
	$prods = wc_get_products( array( 'status' => 'publish', 'limit' => -1, 'exclude' => $excl ) );
	if ( ! $prods ) { return; }
	foreach ( $prods as $p ) {
		if ( false !== strpos( mxshn_norm( $p->get_name() ), 'antwortenvonflux' ) ) { delete_post_meta( $p->get_id(), '_mxshn_basic' ); }
	}
	update_option( 'mxshn_basic_seed3', 1 );
}, 33 );

/* Einmalig (12.12.2026): Neueste Produkte = Mentor Portal, Ruhepol, Fragen an FLUX, FLUX Infinity Portal, AllOneSoul */
add_action( 'init', function () {
	if ( get_option( 'mxshn_neu_seed' ) || ! function_exists( 'wc_get_products' ) ) { return; }
	$excl  = function_exists( 'mx_english_product_ids' ) ? mx_english_product_ids() : array();
	$prods = wc_get_products( array( 'status' => 'publish', 'limit' => -1, 'exclude' => $excl ) );
	if ( ! $prods ) { return; }
	foreach ( array( 'mentorportal', 'ruhepol', 'antwortenvonflux', 'infinityportal', 'allonesoul' ) as $i => $key ) {
		$best = null;
		foreach ( $prods as $p ) {
			$n = mxshn_norm( $p->get_name() );
			if ( false === strpos( $n, $key ) ) { continue; }
			if ( ! $best || strlen( $n ) < strlen( mxshn_norm( $best->get_name() ) ) ) { $best = $p; }
		}
		if ( $best ) { update_post_meta( $best->get_id(), '_mxshn_neu', $i + 1 ); }
	}
	update_option( 'mxshn_neu_seed', 1 );
}, 34 );
