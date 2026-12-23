<?php
/* Matrixxer Core – Modul: Weihnachtsaktion XMas-Glitch (Hinweis mit Gutscheincode) */
if ( ! defined( 'ABSPATH' ) ) { exit; }
/**
 * Zeigt einen kompakten Aktions-Hinweis mit Gutscheincode und Kopier-Knopf:
 *   - oben im deutschen Shop (Shop Übersicht und Kategorie-Seiten, über der Kachelreihe)
 *   - auf den Produktseiten der Essenzen und Onlinekurse (kostenlose Produkte ausgenommen)
 * Der Code wird im Digistore24-Bestellformular eingegeben.
 * Nach dem Ende (siehe mxweih_aktion) verschwindet der Hinweis von selbst, auf dem Server
 * und zusätzlich im Browser, falls eine zwischengespeicherte Seite ausgeliefert wird.
 * Englischer Shop: kein Hinweis. Gilt für Desktop, Handy-Browser und App (gleiche Seiten).
 */

/* Aktion: Name, Code, Text, Ende (deutsche Zeit, wie bei Digistore24), Kategorien der Produktseiten */
function mxweih_aktion() {
	return array(
		'titel'  => 'XMas-Glitch: 33 % auf alle Essenzen und Onlinekurse',
		'code'   => 'XMas-Glitch26',
		'zeile'  => 'Bis 1. Januar. Gib den Code im Digistore-Bestellformular ein.',
		'ende'   => '2027-01-01 23:59:59',
		'zone'   => 'Europe/Berlin',
		'kats'   => array( 'energie-essenzen', 'onlinekurse' ),
	);
}

function mxweih_ende_ts() {
	$a = mxweih_aktion();
	try {
		$d = new DateTime( $a['ende'], new DateTimeZone( $a['zone'] ) );
		return $d->getTimestamp();
	} catch ( Exception $e ) {
		return 0;
	}
}

function mxweih_aktiv() {
	return time() <= mxweih_ende_ts();
}

function mxweih_en() {
	if ( function_exists( 'mxsh_is_en_product_context' ) && mxsh_is_en_product_context() ) { return true; }
	return function_exists( 'mx_is_english_page' ) && mx_is_english_page();
}

function mxweih_css() {
	return '<style>'
	. '.mxweih{box-sizing:border-box;max-width:1176px;margin:14px auto 18px;width:calc(100% - 24px);display:flex;align-items:center;gap:12px 20px;flex-wrap:wrap;'
	. 'background:#fff;border:1px solid #a62523;border-left:6px solid #a62523;border-radius:16px;padding:14px 18px;box-shadow:0 2px 10px rgba(20,16,46,.08);color:#1c1830;font-size:15px;line-height:1.35}'
	. '.mxweih *{box-sizing:border-box}'
	. '.mxweih-x{flex:1 1 320px;min-width:0}'
	. '.mxweih-t{display:block;font-weight:700;font-size:17px;color:#1c1830}'
	. '.mxweih-t i{font-style:normal;color:#a62523}'
	. '.mxweih-z{display:block;font-size:14px;color:#5a5670;margin-top:3px}'
	. '.mxweih-c{flex:0 0 auto;display:flex;align-items:stretch;border:1px dashed #c9a24a;border-radius:999px;background:#fbf6e8;overflow:hidden}'
	. '.mxweih-k{padding:9px 16px;font-weight:700;font-size:16px;letter-spacing:.03em;color:#1c1830;font-family:inherit;user-select:all;white-space:nowrap}'
	. '.mxweih-b{border:0;margin:0;background:linear-gradient(135deg,#d03a38,#a62523);color:#fff!important;font:inherit;font-weight:600;font-size:14px;padding:9px 18px;cursor:pointer;white-space:nowrap;border-radius:0}'
	. '.mxweih-b:hover{filter:brightness(1.08)}'
	. '.mxweih-w{max-width:1200px;margin:0 auto;padding:8px 12px 0}.mxweih-w .mxweih{width:100%;margin:0 0 6px}'
	. '@media(max-width:600px){.mxweih-w{padding:6px 8px 0}.mxweih{padding:12px 14px;gap:10px}.mxweih-t{font-size:16px}.mxweih-x{flex-basis:100%}.mxweih-c{flex:1 1 100%}.mxweih-k{flex:1;text-align:center}}'
	. '</style>';
}

function mxweih_html() {
	$a   = mxweih_aktion();
	$end = (int) mxweih_ende_ts() * 1000;
	$t   = esc_html( $a['titel'] );
	$t   = preg_replace( '/^([^:]+:)/', '<i>$1</i>', $t, 1 );
	$h   = '<div class="mxweih" role="note" aria-label="Weihnachtsaktion" data-ende="' . esc_attr( $end ) . '">'
		. '<div class="mxweih-x"><b class="mxweih-t">' . $t . '</b><span class="mxweih-z">' . esc_html( $a['zeile'] ) . '</span></div>'
		. '<div class="mxweih-c"><span class="mxweih-k">' . esc_html( $a['code'] ) . '</span>'
		. '<button type="button" class="mxweih-b" data-code="' . esc_attr( $a['code'] ) . '">Code kopieren</button></div>'
		. '</div>';
	$h .= '<script>(function(){var s=document.currentScript,w=s&&s.previousElementSibling;if(!w||!w.classList.contains("mxweih"))return;'
		. 'var e=+w.getAttribute("data-ende");if(e&&Date.now()>e){w.parentNode.removeChild(w);return;}'
		. 'var b=w.querySelector(".mxweih-b");if(!b)return;'
		. 'function ok(){var o=b.textContent;b.textContent="Kopiert ✓";setTimeout(function(){b.textContent=o;},1800);}'
		. 'function alt(c){var t=document.createElement("textarea");t.value=c;t.setAttribute("readonly","");t.style.position="fixed";t.style.opacity="0";document.body.appendChild(t);t.select();try{document.execCommand("copy");ok();}catch(x){}document.body.removeChild(t);}'
		. 'b.addEventListener("click",function(){var c=b.getAttribute("data-code");if(navigator.clipboard&&navigator.clipboard.writeText){navigator.clipboard.writeText(c).then(ok,function(){alt(c);});}else{alt(c);}});'
		. '})();</script>';
	return $h;
}

/* ---------- Shop (Übersicht und Kategorien): ganz oben, über der Kachelreihe ---------- */
add_action( 'woocommerce_before_shop_loop', function () {
	static $done = false;
	if ( $done || ! mxweih_aktiv() ) { return; }
	if ( ! function_exists( 'mxshn_modus' ) || ! mxshn_modus() ) { return; }
	$done = true;
	echo mxweih_css() . '<div class="mxweih-w">' . mxweih_html() . '</div>';
}, 4 );

/* ---------- Produktseiten der Essenzen und Onlinekurse ---------- */
function mxweih_produkt_passt() {
	if ( ! function_exists( 'is_product' ) || ! is_product() || mxweih_en() ) { return false; }
	$id = get_queried_object_id();
	if ( ! $id || ! has_term( mxweih_aktion()['kats'], 'product_cat', $id ) ) { return false; }
	$p = function_exists( 'wc_get_product' ) ? wc_get_product( $id ) : null;
	if ( $p && '' !== $p->get_price() && 0.0 === (float) $p->get_price() ) { return false; }
	return true;
}

add_action( 'woocommerce_before_single_product', function () {
	static $done = false;
	if ( $done || ! mxweih_aktiv() || ! mxweih_produkt_passt() ) { return; }
	$done = true;
	echo mxweih_css() . mxweih_html();
}, 4 );

/* ---------- Website-Kopf: kleine goldene Zeile unter den Social-Symbolen (seit 1.995.0) ----------
 * Desktop: direkt unter den Social-Symbolen rechts im Kopf. Handy-Browser: schmale Zeile unter der Kopfleiste
 * (dort sind die Social-Symbole ausgeblendet). In der App gibt es keinen Website-Kopf, dort zeigt der Shop den Hinweis.
 * Klick führt in den Shop. Verschwindet nach dem Ende von selbst (Server und Browser). */
add_action( 'wp_footer', function () {
	if ( is_admin() || ! mxweih_aktiv() ) { return; }
	if ( function_exists( 'mx_is_english_page' ) && mx_is_english_page() ) { return; }
	$a    = mxweih_aktion();
	$shop = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/shop/' );
	$d    = array(
		'url'  => $shop,
		'zeile'=> 'XMas-Glitch: 33 % bis 1. Januar',
		'code' => $a['code'],
		'ende' => (int) mxweih_ende_ts() * 1000,
	);
	echo '<style id="mxxg-css">'
	. '.mxxg{text-decoration:none!important;font-family:inherit;line-height:1.25}'
	. '.mxxg b{display:block;font-size:13px;font-weight:700;letter-spacing:.02em;color:#e9cf86}'
	. '.mxxg small{display:block;font-size:11.5px;font-weight:600;letter-spacing:.03em;color:rgba(241,223,160,.78)}'
	. '.mxxg:hover b{color:#f6e7b0}.mxxg:hover small{color:#f1dfa0}'
	. '.mxxg-hat{position:relative!important;overflow:visible!important}'
	. '.mxxg-d{position:absolute;top:100%;left:0;right:0;margin-top:8px;text-align:center;white-space:nowrap;z-index:5}'
	. '.mxxg-m{display:none;text-align:center;padding:7px 12px;background:linear-gradient(180deg,#120c35,#0c0824);border-bottom:1px solid rgba(233,207,134,.55)}'
	. '.mxxg-m b,.mxxg-m small{display:inline;font-size:12.5px}.mxxg-m small{margin-left:8px}'
	. '@media(max-width:921px){.mxxg-d{display:none!important}.mxxg-m{display:block}}'
	. '@media(min-width:922px){.mxxg-m.mxxg-ohne{display:block}}'
	. '.mxapp:not(.mxapp-web) .mxxg{display:none!important}'
	. '</style>';
	echo '<script>(function(){var D=' . wp_json_encode( $d ) . ';if(Date.now()>D.ende)return;'
	. 'function el(c){var a=document.createElement("a");a.className="mxxg "+c;a.href=D.url;a.setAttribute("aria-label",D.zeile+", Code "+D.code+", zum Shop");'
	. 'var b=document.createElement("b");b.textContent=D.zeile;var s=document.createElement("small");s.textContent="Code: "+D.code;a.appendChild(b);a.appendChild(s);return a;}'
	. 'function go(){if(document.querySelector(".mxxg"))return;var mh=document.getElementById("masthead");if(!mh)return;'
	. 'var so=document.querySelector("#ast-desktop-header .ast-header-social-1-wrap")||document.querySelector("#ast-desktop-header [class*=header-social]");'
	. 'if(so){so.classList.add("mxxg-hat");so.appendChild(el("mxxg-d"));}'
	. 'var m=el("mxxg-m"+(so?"":" mxxg-ohne"));mh.parentNode.insertBefore(m,mh.nextSibling);}'
	. 'if(document.readyState==="loading")document.addEventListener("DOMContentLoaded",go);else go();'
	. '})();</script>';
}, 130 );
