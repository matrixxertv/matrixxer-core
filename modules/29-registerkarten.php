<?php
/* Matrixxer Core – Modul: Registerkarten Shop und Blog */
if ( ! defined( 'ABSPATH' ) ) { exit; }
/**
 * Matrixxer: Registerkarten für Shop und Blog (Deutsch und Englisch), ohne Seitenleiste
 * WPCode: "PHP-Snippet", Ort: "Überall ausführen". Ersetzt das bisherige Snippet "Shop-Registerkarten".
 *
 * Gilt für:
 *  - deutscher Shop (/shop/), deutsche Produkt-Kategorien, Produktsuche:
 *      Alle, Essenzen, Transmissionen, Kurse, Coaching, Kostenlos + Suchfeld
 *  - deutscher Blog (Blog-Übersicht und Kategorien):
 *      Alle Beiträge bzw. "Zurück zum Blog" + alle Blog-Kategorien als Registerkarten
 *  - englischer Blog (Kategorie "English" und ihre Unterkategorien):
 *      All posts bzw. "Back to blog" + alle englischen Kategorien
 *  - englischer Shop (Seite mit dem Shortcode [mx_english_products]):
 *      All, Essences, Transmissions, Courses, Free + Suchfeld (filtert sofort auf der Seite)
 * Die Seitenleiste und die Brotkrumen-Zeile werden dort ausgeblendet, der Inhalt nutzt die ganze Breite.
 * Die Kategorien im Blog werden automatisch aus WordPress gelesen: neue Kategorien erscheinen von selbst.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/* ---------- Erkennung: wo sollen Registerkarten erscheinen? ---------- */

function mxsh_is_en_product_context() {
	if ( function_exists( 'mx_is_english_page' ) && mx_is_english_page() ) return true;
	if ( is_tax( 'product_cat', array( 'energy-essences', 'flux-transmissions', 'online-courses', 'free-products' ) ) ) return true;
	return false;
}

function mxsh_english_cat_id() {
	$c = get_category_by_slug( 'english' );
	return $c ? (int) $c->term_id : 0;
}

/* Liefert 'de_shop', 'de_blog', 'en_blog', 'en_shop' oder '' */
function mxsh_context() {
	static $ctx = null;
	if ( null !== $ctx ) return $ctx;
	$ctx = '';
	if ( is_admin() ) return $ctx;

	// Englischer Shop: Seite mit dem Shortcode
	if ( is_page() ) {
		$p = get_queried_object();
		if ( $p && ( is_page( 'matrixxer-shop' ) || ( ! empty( $p->post_content ) && has_shortcode( $p->post_content, 'mx_english_products' ) ) ) ) {
			$ctx = 'en_shop';
			return $ctx;
		}
	}

	// Blog
	if ( is_home() && ! is_front_page() ) { $ctx = 'de_blog'; return $ctx; }
	if ( is_category() ) {
		$t  = get_queried_object();
		$en = mxsh_english_cat_id();
		if ( $t && $en && ( (int) $t->term_id === $en || term_is_ancestor_of( $en, (int) $t->term_id, 'category' ) ) ) {
			$ctx = 'en_blog';
		} else {
			$ctx = 'de_blog';
		}
		return $ctx;
	}

	// Einzelne Blog-Artikel
	if ( is_singular( 'post' ) ) {
		$en = mxsh_english_cat_id();
		$ids = $en ? get_terms( array( 'taxonomy' => 'category', 'child_of' => $en, 'fields' => 'ids', 'hide_empty' => false ) ) : array();
		if ( is_wp_error( $ids ) ) $ids = array();
		$ids[] = $en;
		$ctx = ( $en && has_category( $ids, get_queried_object_id() ) ) ? 'en_blog' : 'de_blog';
		return $ctx;
	}

	// Deutscher Shop
	if ( function_exists( 'is_shop' ) && ! mxsh_is_en_product_context() ) {
		if ( is_shop() || is_product_category() ) { $ctx = 'de_shop'; return $ctx; }
		if ( is_search() && 'product' === get_query_var( 'post_type' ) ) { $ctx = 'de_shop'; return $ctx; }
	}
	return $ctx;
}

/* ---------- Ausgabe ---------- */

add_action( 'astra_content_before', 'mxsh_render', 20 );
function mxsh_render() {
	$ctx = mxsh_context();
	if ( ! $ctx ) return;

	$tabs   = array();   // je Eintrag: label, url, on(bool), data (optional)
	$back   = null;      // roter "Zurück"-Reiter: array( label, url )
	$search = '';        // HTML des Suchfelds
	$page_mode = false;  // true = Reiter sitzen auf einer Seite im neuen Design (.mxh)
	$aria   = 'Navigation';
	$js     = false;

	if ( 'de_shop' === $ctx ) {
		$aria = 'Shop-Kategorien';
		$defs = array(
			'Essenzen'       => array( 'energie-essenzen' ),
			'Transmissionen' => array( 'flux-transmissionen' ),
			'Kurse'          => array( 'onlinekurse' ),
			'Coaching'       => array( 'coaching-astralreisen', 'coaching-training', 'coaching-und-training' ),
			'Kostenlos'      => array( 'free-kostenlose' ),
		);
		$tabs[] = array( 'Alle', wc_get_page_permalink( 'shop' ), is_shop() || is_search() );
		foreach ( $defs as $label => $slugs ) {
			$t = null;
			foreach ( $slugs as $s ) {
				$t = get_term_by( 'slug', $s, 'product_cat' );
				if ( $t && ! is_wp_error( $t ) ) break;
				$t = null;
			}
			if ( ! $t ) continue;
			$link = get_term_link( $t );
			if ( is_wp_error( $link ) ) continue;
			$tabs[] = array( $label, $link, is_product_category() && is_tax( 'product_cat', $t->term_id ) );
		}
		$search = '<form class="mxsh-s" role="search" method="get" action="' . esc_url( home_url( '/' ) ) . '">'
			. '<input type="search" name="s" value="' . esc_attr( is_search() ? get_search_query() : '' ) . '" placeholder="Produkte suchen" aria-label="Produkte suchen">'
			. '<input type="hidden" name="post_type" value="product">'
			. '<button type="submit">Suchen</button></form>';
	}

	if ( 'de_blog' === $ctx || 'en_blog' === $ctx ) {
		$en_id = mxsh_english_cat_id();
		$is_en = ( 'en_blog' === $ctx );
		$aria  = $is_en ? 'Blog categories' : 'Blog-Kategorien';

		if ( $is_en ) {
			$blog_url = $en_id ? get_category_link( $en_id ) : home_url( '/english/' );
			$terms    = $en_id ? get_terms( array( 'taxonomy' => 'category', 'child_of' => $en_id, 'hide_empty' => true, 'orderby' => 'count', 'order' => 'DESC' ) ) : array();
		} else {
			$pfp      = (int) get_option( 'page_for_posts' );
			$blog_url = $pfp ? get_permalink( $pfp ) : home_url( '/blog-2/' );
			$excl     = array( (int) get_option( 'default_category' ) );
			if ( $en_id ) $excl[] = $en_id;
			$terms    = get_terms( array( 'taxonomy' => 'category', 'parent' => 0, 'hide_empty' => true, 'exclude' => $excl, 'orderby' => 'count', 'order' => 'DESC' ) );
		}
		$cur = is_category() ? (int) get_queried_object_id() : 0;

		if ( ( $cur && $cur !== $en_id ) || is_singular( 'post' ) ) {
			$back = array( $is_en ? 'Back to blog' : 'Zurück zum Blog', $blog_url );
		} else {
			$tabs[] = array( $is_en ? 'All posts' : 'Alle Beiträge', $blog_url, ! $cur || $cur === $en_id );
		}
		$short = array( 'Matrixxer YouTube Blog' => 'YouTube Blog' );
		if ( ! is_wp_error( $terms ) ) {
			foreach ( $terms as $t ) {
				$link = get_term_link( $t );
				if ( is_wp_error( $link ) ) continue;
				$label = html_entity_decode( $t->name, ENT_QUOTES, 'UTF-8' );
				if ( isset( $short[ $label ] ) ) $label = $short[ $label ];
				$tabs[] = array( $label, $link, $cur === (int) $t->term_id );
			}
		}
	}

	if ( 'en_shop' === $ctx ) {
		$aria      = 'Shop categories';
		$page_mode = true;
		$js        = true;
		$defs      = array(
			'Essences'      => 'energy-essences',
			'Transmissions' => 'flux-transmissions',
			'Courses'       => 'online-courses',
			'Free'          => 'free-kostenlose',
		);
		foreach ( array( 'free-kostenlose', 'free-products', 'free' ) as $fs ) {
			$ft = get_term_by( 'slug', $fs, 'product_cat' );
			if ( $ft && ! is_wp_error( $ft ) ) { $defs['Free'] = $fs; break; }
		}
		$tabs[] = array( 'All', '#', true, '' );
		foreach ( $defs as $label => $slug ) {
			$tabs[] = array( $label, '#', false, $slug );
		}
		$search = '<form class="mxsh-s" role="search" onsubmit="return false"><input type="search" placeholder="Search products" aria-label="Search products"></form>';
	}

	if ( ! $tabs && ! $back ) return;

	$h  = '<style>'
	. '.mxsh{margin:18px 18px 0;display:flex;gap:6px;align-items:flex-end;overflow-x:auto;scrollbar-width:none;font-size:15px;position:relative;z-index:1}'
	. '.mxsh.mxsh-p{box-sizing:border-box;max-width:1200px;margin:0 auto;padding:14px 12px 0}'
	. '.mxsh::-webkit-scrollbar{display:none}'
	. '.mxsh a.mxsh-t{flex:none;white-space:nowrap;display:inline-block;padding:12px 20px 13px;border-radius:14px 14px 0 0;text-decoration:none!important;font-weight:600;line-height:1.2;border:1px solid rgba(124,77,255,.35);border-bottom:0;background:#14102e;color:#c9c3ee!important;transition:background .15s,color .15s}'
	. '.mxsh a.mxsh-t:hover{background:#2a1d66;color:#fff!important}'
	. '.mxsh a.mxsh-t.is-on{background:#0b0720;border-color:#7c4dff;color:#fff!important;box-shadow:inset 0 3px 0 #7c4dff}'
	. '.mxsh a.mxsh-t.mxsh-back{background:linear-gradient(135deg,#d03a38,#a62523);border-color:transparent;color:#fff!important;margin-right:6px}'
	. '.mxsh .mxsh-sep{flex:1 1 20px}'
	. '.mxsh form.mxsh-s{flex:none;display:flex;align-items:center;margin:0 0 6px;border:1px solid rgba(124,77,255,.45);border-radius:999px;background:#14102e;overflow:hidden}'
	. '.mxsh form.mxsh-s input[type=search]{width:190px;max-width:42vw;border:0!important;background:transparent!important;color:#fff!important;padding:9px 16px!important;font:inherit;font-size:14px;outline:0;box-shadow:none!important;height:auto!important;min-height:0!important}'
	. '.mxsh form.mxsh-s input[type=search]::placeholder{color:#9f98cc}'
	. '.mxsh form.mxsh-s button{border:0;background:linear-gradient(135deg,#d03a38,#a62523);color:#fff;font:inherit;font-size:14px;font-weight:600;padding:9px 16px;cursor:pointer;border-radius:0}'
	. '.mxsh .mxsh-arr{position:sticky;flex:none;align-self:center;width:34px;height:34px;border-radius:50%;border:1px solid rgba(124,77,255,.6);background:#0b0720;color:#fff;font-size:18px;line-height:1;cursor:pointer;z-index:2;display:none;padding:0}'
	. '.mxsh .mxsh-arr.mxsh-l{left:0;margin-right:-6px}.mxsh .mxsh-arr.mxsh-r{right:0;margin-left:-6px}'
	. '.mxsh.mxsh-w{overflow:visible;flex-wrap:wrap;gap:8px;margin:18px 18px 16px;font-size:14.5px;align-items:center}'
	. '.mxsh.mxsh-w a.mxsh-t,.mxsh.mxsh-w a.mxsh-t.mxsh-back{padding:9px 16px;border-radius:999px;border-bottom:1px solid rgba(124,77,255,.35);margin:0}'
	. '.mxsh.mxsh-w a.mxsh-t.is-on{background:#7c4dff;border-color:#b794ff;box-shadow:none}'
	. '.mxsh.mxsh-w a.mxsh-t.mxsh-back{border-color:transparent}'
	. '.mxsh.mxsh-w .mxsh-arr,.mxsh.mxsh-w .mxsh-sep{display:none!important}'
	. 'body:has(.mxsh-w) .ast-archive-entry-banner,body:has(.mxsh-w) .ast-single-entry-banner{border-top-left-radius:18px!important;border-top-right-radius:18px!important}'
	. 'body:has(.mxsh) .ast-header-breadcrumb{display:none!important}'
	. 'body:has(.mxsh) .ast-archive-entry-banner,body:has(.mxsh) .ast-single-entry-banner{margin-top:0!important;border-top-left-radius:0!important;border-top-right-radius:0!important}'
	. 'body:has(.mxsh) #secondary{display:none!important}'
	. 'body:has(.mxsh) #primary{width:100%!important;max-width:100%!important;margin:0!important;padding-left:0!important;padding-right:0!important;border:0!important}'
	. 'body:has(.mxsh-p) .mxh{padding-top:0!important}'
	. 'body:has(.mxsh-p) .mxh>section:first-child{margin-top:0!important;border-top-left-radius:0!important;border-top-right-radius:0!important}'
	. '@media(max-width:700px){.mxsh,.mxsh.mxsh-p{overflow:visible;flex-wrap:wrap;gap:5px;margin:12px 10px 10px;padding:0;font-size:12.5px}.mxsh.mxsh-p{padding:12px 12px 10px;margin:0 auto}.mxsh a.mxsh-t,.mxsh a.mxsh-t.mxsh-back{padding:6px 11px;border-radius:999px;border-bottom:1px solid rgba(124,77,255,.35);margin:0}.mxsh a.mxsh-t.is-on{background:#7c4dff;border-color:#b794ff;box-shadow:none}.mxsh a.mxsh-t.mxsh-back{border-color:transparent}.mxsh .mxsh-sep,.mxsh .mxsh-arr{display:none!important}.mxsh form.mxsh-s{flex:1 1 100%;margin:2px 0 0}.mxsh form.mxsh-s input[type=search]{flex:1;width:100%;max-width:none}body:has(.mxsh) .ast-archive-entry-banner,body:has(.mxsh) .ast-single-entry-banner{margin-top:0!important;border-top-left-radius:18px!important;border-top-right-radius:18px!important}body:has(.mxsh-p) .mxh>section:first-child{border-top-left-radius:18px!important;border-top-right-radius:18px!important}}'
	. '</style>';

	$h .= '<nav class="mxsh' . ( $page_mode ? ' mxsh-p' : '' ) . ( ( 'de_blog' === $ctx || 'en_blog' === $ctx ) ? ' mxsh-w' : '' ) . '" aria-label="' . esc_attr( $aria ) . '">';
	if ( $back ) {
		$h .= '<a class="mxsh-t mxsh-back" href="' . esc_url( $back[1] ) . '">&larr; ' . esc_html( $back[0] ) . '</a>';
	}
	foreach ( $tabs as $t ) {
		$on   = ! empty( $t[2] );
		$data = isset( $t[3] ) ? ' data-f="' . esc_attr( $t[3] ) . '"' : '';
		$h   .= '<a class="mxsh-t' . ( $on ? ' is-on' : '' ) . '" href="' . esc_url( $t[1] ) . '"' . $data . ( $on ? ' aria-current="true"' : '' ) . '>' . esc_html( $t[0] ) . '</a>';
	}
	if ( $search ) {
		$h .= '<span class="mxsh-sep"></span>' . $search;
	}
	$h .= '</nav>';

	/* Pfeile (nur wenn die Leiste breiter ist als der Bildschirm) und aktive Karte in die Mitte holen */
	$h .= '<script>(function(){var n=document.querySelector(".mxsh");if(!n)return;'
	. 'var l=document.createElement("button"),r=document.createElement("button");l.type=r.type="button";l.className="mxsh-arr mxsh-l";r.className="mxsh-arr mxsh-r";l.innerHTML="&lsaquo;";r.innerHTML="&rsaquo;";l.setAttribute("aria-label","zurück");r.setAttribute("aria-label","weiter");'
	. 'n.insertBefore(l,n.firstChild);n.appendChild(r);'
	. 'function up(){var o=n.scrollWidth>n.clientWidth+4;l.style.display=(o&&n.scrollLeft>8)?"block":"none";r.style.display=(o&&n.scrollLeft<n.scrollWidth-n.clientWidth-8)?"block":"none";}'
	. 'l.onclick=function(){n.scrollBy({left:-300,behavior:"smooth"})};r.onclick=function(){n.scrollBy({left:300,behavior:"smooth"})};'
	. 'n.addEventListener("scroll",up);window.addEventListener("resize",up);'
	. 'var a=n.querySelector(".is-on");if(a&&n.scrollWidth>n.clientWidth){n.scrollLeft=Math.max(0,a.offsetLeft-80);}up();'
	. '})();</script>';

	/* Englischer Shop: Filter direkt auf der Seite */
	if ( $js ) {
		$h .= '<script>(function(){function go(){var n=document.querySelector(".mxsh");var cards=document.querySelectorAll("ul.products li.product");if(!n||!cards.length)return;'
		. 'var tabs=n.querySelectorAll("a.mxsh-t");var q=n.querySelector("input[type=search]");var cur="";'
		. 'function apply(){var s=(q&&q.value||"").toLowerCase().trim();for(var i=0;i<cards.length;i++){var c=cards[i];var okc=!cur||c.classList.contains("product_cat-"+cur);var oks=!s||c.textContent.toLowerCase().indexOf(s)>-1;c.style.display=(okc&&oks)?"":"none";}}'
		. 'for(var i=0;i<tabs.length;i++){(function(t){var f=t.getAttribute("data-f");if(f){var has=false;for(var j=0;j<cards.length;j++){if(cards[j].classList.contains("product_cat-"+f)){has=true;break;}}if(!has){t.style.display="none";return;}}'
		. 't.addEventListener("click",function(e){e.preventDefault();cur=f||"";for(var k=0;k<tabs.length;k++){tabs[k].classList.remove("is-on");tabs[k].removeAttribute("aria-current");}t.classList.add("is-on");t.setAttribute("aria-current","true");apply();});})(tabs[i]);}'
		. 'var m=location.hash.match(/cat=([\w-]+)/);if(m){for(var z=0;z<tabs.length;z++){if(tabs[z].getAttribute("data-f")===m[1]){tabs[z].click();break;}}}'
		. 'if(q)q.addEventListener("input",apply);}'
		. 'if(document.readyState==="loading")document.addEventListener("DOMContentLoaded",go);else go();})();</script>';
	}

	echo $h;
}
