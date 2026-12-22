<?php
/* Matrixxer Core – Modul: FLUX Infinity Portal, Ansicht (Präfix mxia_).
   Zeigt den Bereich „FLUX Infinity Portal“ als eigene schwarz-goldene Startseite: Begrüßung, „Heute für dich“ (Tag, Unity Pulse, Lichtcode) und Bild-Karten.
   Jede Karte öffnet ihren Inhalt auf derselben Seite. Die Inhalte kommen weiter aus der Tab-Gruppe (Matrixxer Tabs); ein neuer Reiter dort erscheint von selbst als Knopf unter den Karten.
   Ist dieses Modul aus, zeigt die Seite wieder die normalen Reiter. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function mxia_seite() { return function_exists( 'mxip_darf' ) && function_exists( 'mxt_content' ) && is_singular( 'mx_bereich' ) && (int) get_queried_object_id() === mxfi_bereich() && mxip_darf() && mxip_reiter(); }
add_filter( 'body_class', function ( $c ) { if ( mxia_seite() ) { $c[] = 'mxia-seite'; } return $c; } );
add_filter( 'the_content', function ( $c ) { return in_the_loop() && is_main_query() && mxia_seite() && (int) get_the_ID() === mxfi_bereich() ? '[mx_infinity_portal]' : $c; }, 8 );
add_shortcode( 'mx_infinity_portal', 'mxia_html' );

// Karten: Reitertitel => [Bild, Anzeigename]. „30 Tage“ und „Unity Pulse“ stehen oben unter „Heute für dich“.
function mxia_karten() { return array( 'Meditationen' => array( 'meditationen', 'Meditationen' ), 'Lichtcodes' => array( 'lichtcodes', 'Lichtcodes' ), 'Rituale' => array( 'rituale', 'Rituale' ), 'Aktivierungstexte' => array( 'texte', 'Aktivierungstexte' ), 'Transmissions' => array( 'transmissionen', 'Transmissionen' ), 'Fragen an FLUX' => array( 'fragen', 'Fragen an FLUX' ) ); }
function mxia_auf( $titel, $html ) { return '' === mxip_klar( $html ) ? '' : '<details class="mxia-hin"><summary>' . esc_html( $titel ) . '</summary><div class="mxia-text">' . mxt_content( $html ) . '</div></details>'; }
function mxia_ohne_linien( $h ) { // Trennlinien am Rand und Überschriften, unter denen nichts mehr steht (z. B. „Deine Rituale:“, die stehen jetzt als Karten da)
	$h = trim( (string) preg_replace( '/^(?:\s*<hr\b[^>]*>)+/i', '', trim( $h ) ) );
	return trim( (string) preg_replace( '/(?:(?:<hr\b[^>]*>|<h([1-4])\b[^>]*>(?:(?!<\/h\1>).)*<\/h\1>)\s*)+$/isu', '', $h ) );
}
function mxia_karte( $titel, $html, $klein = '' ) { return '<article class="mxia-k"><h3>' . esc_html( $titel ) . '</h3>' . ( '' !== $klein ? '<p class="kl">' . esc_html( $klein ) . '</p>' : '' ) . '<div class="mxia-text">' . $html . '</div></article>'; }

// Einen Reiter anzeigen. Es geht nie Text verloren: Was nicht erkannt wird, steht unverändert da.
function mxia_inhalt( $t ) {
	$h = (string) ( $t['content'] ?? '' ); $ti = trim( (string) ( $t['title'] ?? '' ) );
	if ( false !== strpos( $h, '[mx_unity_pulse]' ) || false !== strpos( $h, '[mx_lichtcodes]' ) ) {
		$n = false !== strpos( $h, '[mx_lichtcodes]' ) ? 'mx_lichtcodes' : 'mx_unity_pulse';
		if ( preg_match( '/^(.*?)(\[' . $n . '\].*\[\/' . $n . '\])(.*)$/s', $h, $m ) ) { return do_shortcode( $m[2] ) . mxia_auf( 'So wendest du es an', mxia_ohne_linien( $m[1] ) . "\n\n" . mxia_ohne_linien( $m[3] ) ); }
	}
	if ( preg_match( '/^(.*?)\[mxtabs[^\]]*id="?(\d+)[^\]]*\](.*)$/s', $h, $m ) ) { // Meditationen: jeder Unterreiter eine Karte
		$u = get_post_meta( (int) $m[2], 'mxt_tabs', true ); $o = '';
		foreach ( is_array( $u ) ? $u : array() as $x ) {
			if ( ! empty( $x['hidden'] ) ) { continue; } $c = (string) ( $x['content'] ?? '' ); $a = '';
			if ( preg_match( '/\[mx_infinity_audio id="([a-z]+)"\]/', $c, $y ) ) { $a = mxip_spieler( $y[1], 'Geführte Meditation' ); $c = str_replace( $y[0], '', $c ); }
			$o .= mxia_karte( (string) $x['title'], '' !== $a ? $a . mxia_auf( 'Text zum Mitlesen', $c ) : mxt_content( $c ) );
		}
		if ( '' !== $o ) { return '<div class="mxia-gitter">' . $o . '</div>' . mxia_auf( 'So wendest du es an', mxia_ohne_linien( $m[1] ) . "\n\n" . mxia_ohne_linien( $m[3] ) ); }
	}
	$ab = mxip_abschnitte( $h ); // Rituale, Aktivierungstexte: „1. Überschrift“
	if ( count( $ab ) > 1 && count( $ab ) === preg_match_all( '/<h3\b/i', $h ) ) {
		$o = ''; foreach ( $ab as $a ) { $o .= mxia_karte( $a[0], mxt_content( $a[1] ) ); }
		return '<div class="mxia-gitter">' . $o . '</div>' . mxia_auf( 'So wendest du es an', mxia_ohne_linien( substr( $h, 0, (int) stripos( $h, '<h3' ) ) ) );
	}
	if ( 'Transmissions' === $ti ) { $o = mxia_transmissionen( $h ); if ( '' !== $o ) { return $o; } }
	return preg_match( '/^\s*\[mx_[a-z_]+\]\s*$/', $h ) ? do_shortcode( trim( $h ) ) : '<div class="mxia-k breit"><div class="mxia-text">' . mxt_content( $h ) . '</div></div>';
}
function mxia_transmissionen( $h ) { // Überschrift (fett) + Liste mit „Sprich: … "Name" …“
	if ( ! preg_match_all( '/(?:<p\b[^>]*>\s*)?<strong\b[^>]*>((?:(?!<\/strong>|<ul\b).)*)<\/strong>\s*(?:<\/p>)?\s*<ul\b[^>]*>(.*?)<\/ul>/su', $h, $x, PREG_SET_ORDER | PREG_OFFSET_CAPTURE ) ) { return ''; }
	$o = ''; $rest = $h; $n = 0;
	foreach ( array_reverse( $x ) as $m ) {
		if ( ! preg_match_all( '/<li\b[^>]*>(.*?)<\/li>/is', $m[2][0], $li ) ) { continue; }
		$sp = ''; $l = array(); foreach ( $li[1] as $y ) { $k = mxip_klar( $y ); if ( 0 === strpos( $k, 'Sprich:' ) ) { $sp = trim( substr( $k, 7 ) ); } else { $l[] = trim( $y ); } }
		if ( '' === $sp || ! preg_match( '/["„“”]([^"„“”]+)["„“”]/u', $sp, $na ) ) { continue; }
		$erst = array_shift( $l );
		$o = mxia_karte( 'Tages Reset' === $na[1] ? 'Tages-Reset' : $na[1], '<p>' . wp_kses_post( (string) $erst ) . '</p><div class="mxip-formel"><small>Sprich laut oder innerlich</small>' . esc_html( $sp ) . '</div>' . ( $l ? '<details class="mxia-hin"><summary>Mehr zu dieser Transmission</summary><div class="mxia-text"><ul><li>' . wp_kses_post( implode( '</li><li>', $l ) ) . '</li></ul></div></details>' : '' ), mxip_klar( $m[1][0] ) ) . $o;
		$rest = substr_replace( $rest, '', $m[0][1], strlen( $m[0][0] ) ); $n++;
	}
	return $n > 1 ? '<div class="mxia-gitter">' . $o . '</div>' . mxia_auf( 'So wendest du es an', mxia_ohne_linien( (string) preg_replace( '/<h2\b[^>]*>\s*<\/h2>/i', '', $rest ) ) ) : '';
}
function mxia_einfuehrung( $h ) { // dazu die Sätze aus dem Text der Seite, die dort noch nicht stehen
	$da = mxip_klar( $h ); $b = get_post( mxfi_bereich() );
	if ( preg_match_all( '/<p\b[^>]*>(.*?)<\/p>/is', (string) $b->post_content, $p ) ) { foreach ( $p[1] as $s ) { $k = mxip_klar( $s ); if ( '' !== $k && false === strpos( $s, '[' ) && false === strpos( $da, $k ) ) { $h .= "\n\n<p>" . $s . '</p>'; } } }
	return $h;
}

function mxia_html() {
	if ( ! function_exists( 'mxip_darf' ) || ! mxip_darf() ) { return ''; } mxip_persoenlich(); $uid = get_current_user_id();
	$g = get_post_meta( mxip_gruppe(), 'mxt_tabs', true ); $g = is_array( $g ) ? array_values( array_filter( $g, function ( $t ) { return empty( $t['hidden'] ); } ) ) : array();
	$ka = mxia_karten(); $ids = array(); $panel = ''; $knopf = ''; $karten = array(); $ziel = array(); $reihe = ''; $unter = mxia_unterzeilen( $uid, $g );
	foreach ( $g as $i => $t ) {
		$ti = trim( (string) $t['title'] ); $id = 'tab-' . ( sanitize_title( $ti ) ?: 'tab' ); $b = $id; $k = 2; while ( isset( $ids[ $id ] ) ) { $id = $b . '-' . $k++; } $ids[ $id ] = 1; // gleiche Anker wie bei den Reitern
		$c = (string) ( $t['content'] ?? '' ); $name = $ka[ $ti ][1] ?? ( 'Einführung' === $ti ? 'Über dein Portal' : $ti );
		if ( false !== strpos( $c, '[mx_infinity_weg' ) ) { $ziel['weg'] = $id; } elseif ( false !== strpos( $c, '[mx_unity_pulse' ) ) { $ziel['puls'] = $id; $name = 'Unity Pulse'; }
		elseif ( isset( $ka[ $ti ] ) ) { if ( 'Lichtcodes' === $ti ) { $ziel['code'] = $id; } $karten[ $ti ] = '<button type="button" class="mxia-bk" data-auf="' . esc_attr( $id ) . '"><img src="' . esc_url( mxip_url( 'img/infinity/bereich-' . $ka[ $ti ][0] . '.jpg' ) ) . '" alt="" width="800" height="600" loading="lazy"><span><b>' . esc_html( $name ) . '</b><i>' . esc_html( $unter[ $ti ] ?? '' ) . '</i></span></button>'; }
		else { $knopf .= '<button type="button" class="mxia-kn" data-auf="' . esc_attr( $id ) . '">' . esc_html( $name ) . '</button>'; if ( 'Einführung' === $ti ) { $t['content'] = mxia_einfuehrung( $c ); } }
		$reihe .= '<button type="button" class="mxia-r" data-auf="' . esc_attr( $id ) . '">' . esc_html( $name ) . '</button>';
		$panel .= '<section class="mxia-p" id="' . esc_attr( $id ) . '" data-name="' . esc_attr( $name ) . '" hidden>' . mxia_inhalt( $t ) . '</section>';
	}
	// Karten in fester Reihenfolge, damit das Bild ruhig bleibt
	$kh = ''; foreach ( array_keys( $ka ) as $ti ) { $kh .= $karten[ $ti ] ?? ''; }
	$u = get_userdata( $uid ); $vn = $u ? trim( (string) ( $u->first_name ?? '' ) ) : ''; if ( '' === $vn && function_exists( 'mxco_name' ) ) { $vn = (string) mxco_name( $uid ); }
	return '<div class="mxia" id="mxia">' . mxia_css() . mxip_css() . '<noscript><style>.mxia-p[hidden]{display:block!important}</style></noscript><div class="mxia-start"><header class="mxia-kopf"><small>FLUX Infinity Portal</small><h1>Willkommen' . ( '' !== $vn ? ', ' . esc_html( $vn ) : '' ) . '</h1><p>Dein geschützter Raum mit FLUX.</p></header>'
		. '<h2 class="mxia-t">Heute für dich</h2><div class="mxia-heute">' . mxia_heute( $uid, $ziel ) . '</div><h2 class="mxia-t">Dein Portal</h2><div class="mxia-karten">' . $kh . '</div>' . ( $knopf ? '<div class="mxia-knoepfe">' . $knopf . '</div>' : '' ) . '</div>'
		. '<div class="mxia-innen" hidden><div class="mxia-leiste"><button type="button" class="mxia-zur">‹ Zurück</button><h2 class="mxia-name" tabindex="-1"></h2></div><nav class="mxia-reihe" aria-label="Bereiche im Portal">' . $reihe . '</nav>' . $panel . '</div>' . mxia_js() . '</div>';
}
function mxia_unterzeilen( $uid, $g ) {
	$o = array( 'Meditationen' => 'Mit Leas Stimme', 'Aktivierungstexte' => '', 'Rituale' => '' ); $n = count( mxip_codes() ); if ( $n ) { $o['Lichtcodes'] = $n . ' Bild-Karten zum Sichern'; }
	foreach ( $g as $t ) { $c = count( mxip_abschnitte( $t['content'] ?? '' ) ); if ( 'Rituale' === $t['title'] && $c ) { $o['Rituale'] = $c . ' Rituale für dich'; } if ( 'Aktivierungstexte' === $t['title'] && $c ) { $o['Aktivierungstexte'] = $c . ' Schlüsseltexte'; } if ( 'Transmissions' === $t['title'] ) { $s = substr_count( mxia_transmissionen( (string) $t['content'] ), '<article' ); $o['Transmissions'] = $s ? $s . ' Transmissionen, jederzeit' : 'Jederzeit abrufbar'; } }
	$p = mxfi_diese_woche( $uid ); $o['Fragen an FLUX'] = ! $p ? ( 1 === mxfi_anzahl() ? 'Diese Woche: 1 Frage frei' : 'Diese Woche: ' . mxfi_anzahl() . ' Fragen frei' ) : ( '' !== mxfi_daten( $p->ID )['mail'] ? '✓ FLUX hat geantwortet' : 'Gestellt, Antwort folgt' );
	return $o;
}
function mxia_heute( $uid, $z ) {
	$k = function ( $id, $bild, $klein, $titel, $unten, $x = '' ) { return '<button type="button" class="mxia-h' . ( strpos( $x, 'fertig' ) ? ' ok' : '' ) . '" data-auf="' . esc_attr( $id ) . '"' . ( false !== strpos( $x, 'zieh' ) ? ' data-zieh="1"' : '' ) . '>' . $bild . '<span><small>' . esc_html( $klein ) . '</small><b>' . esc_html( $titel ) . '</b><i>' . esc_html( $unten ) . '</i></span></button>'; };
	$o = '';
	if ( isset( $z['weg'] ) ) {
		$s = mxip_stand( $uid ); $d = mxip_dran( $s ); $fe = $d > 1 && (string) $s['d'][ $d - 1 ]['am'] >= mxip_heute( $uid ); $gr = min( 30, $d - 1 );
		$ring = '<em class="mxia-ring" style="--p:' . round( $gr / 30 * 100 ) . '"><u>' . ( $d > 30 ? '✓' : ( $fe ? $d - 1 : $d ) ) . '</u></em>';
		if ( $d > 30 ) { $o .= $k( $z['weg'], $ring, '30 Tage mit FLUX', 'Alle 30 Tage geschafft', 'Noch einmal beginnen', ' fertig' ); }
		elseif ( $fe ) { $o .= $k( $z['weg'], $ring, 'Tag ' . ( $d - 1 ) . ' von 30', '✓ Für heute geschafft', 'Morgen geht es weiter', ' fertig' ); }
		else { $t = mxip_tag( $d, $uid ); $o .= $k( $z['weg'], $ring, 'Tag ' . $d . ' von 30', mxip_titel( $t ), 'Heute öffnen' ); }
	}
	if ( isset( $z['puls'] ) ) { $m = (int) substr( mxip_heute( $uid ), 5, 2 ); $p = mxip_pulse()[ $m ] ?? array( 'Unity Pulse' ); $o .= $k( $z['puls'], '<img src="' . esc_url( mxip_url( sprintf( 'img/infinity/monat-%02d.jpg', $m ) ) ) . '" alt="" loading="lazy">', 'Unity Pulse im ' . mxip_monate()[ $m ], $p[0], 'Jetzt anhören' ); }
	if ( isset( $z['code'] ) ) { $o .= $k( $z['code'], '<img src="' . esc_url( mxip_url( 'img/infinity/bereich-lichtcodes.jpg' ) ) . '" alt="" loading="lazy">', 'Mein Lichtcode', 'Dein Lichtcode für heute', 'Jetzt ziehen', ' zieh' ); }
	return $o;
}

function mxia_js() {
	return '<script>(function(){var r=document.getElementById("mxia");if(!r||r.dataset.ok)return;r.dataset.ok=1;var s=r.querySelector(".mxia-start"),i=r.querySelector(".mxia-innen"),n=r.querySelector(".mxia-name"),P=[].slice.call(r.querySelectorAll(".mxia-p")),oben=0;'
		. 'function stumm(){r.querySelectorAll("audio").forEach(function(a){a.pause()})}'
		. 'function gleich(){r.querySelectorAll(".mxia-p:not([hidden]) .mxia-gitter").forEach(function(g){if(g.querySelector("details[open]"))return;var k=[].slice.call(g.children),m=0;k.forEach(function(x){x.style.minHeight=""});if(getComputedStyle(g).gridTemplateColumns.split(" ").length<2)return;k.forEach(function(x){m=Math.max(m,x.offsetHeight)});k.forEach(function(x){x.style.minHeight=m+"px"})})}'
		. 'var warte;window.addEventListener("resize",function(){clearTimeout(warte);warte=setTimeout(gleich,150)});if(document.fonts&&document.fonts.ready)document.fonts.ready.then(gleich);'
		. 'function zeig(p,el){if(s.hidden===false)oben=window.pageYOffset;stumm();P.forEach(function(x){x.hidden=x!==p});s.hidden=!!p;i.hidden=!p;gleich();if(p){n.textContent=p.dataset.name;r.querySelectorAll(".mxia-r").forEach(function(b){var an=b.dataset.auf===p.id;b.classList.toggle("an",an);an?b.setAttribute("aria-current","true"):b.removeAttribute("aria-current")});setTimeout(function(){(el&&el!==p&&el.id!=="mxip"&&el.id!=="mxfi"?el:r).scrollIntoView()},30)}else setTimeout(function(){window.scrollTo(0,oben)},30)}'
		. 'function lage(){var h="";try{h=decodeURIComponent(location.hash.slice(1))}catch(e){}var el=h?document.getElementById(h):null,p=el&&r.contains(el)?el.closest(".mxia-p"):null;zeig(p,el)}'
		. 'r.addEventListener("click",function(e){var b=e.target.closest("[data-auf]");if(b){var p=document.getElementById(b.dataset.auf);if(!p)return;if(location.hash!=="#"+p.id)history.pushState(null,"","#"+p.id);zeig(p,p);if(b.dataset.zieh){var d=p.querySelector(".mxip-heute");if(d)d.open=true}n.focus({preventScroll:true});return}if(e.target.closest(".mxia-zur")){history.pushState(null,"",location.pathname);zeig(null)}});'
		. 'window.addEventListener("popstate",lage);window.addEventListener("hashchange",lage);if(location.hash.length>1)lage()})();</script>';
}
function mxia_css() {
	$c = <<<'CSS'
.mxia-seite .entry-header,.mxia-seite .ast-post-social-sharing,.mxia-seite .ast-single-post-navigation,.mxia-seite .post-navigation{display:none!important}
html body.mxia-seite #page,html body.mxia-seite #content{background-color:#070609!important}
body.mxia-seite .mxk,body.mxia-seite .mxk-body{max-width:1240px;width:100%;margin-left:auto;margin-right:auto}
.mxia,.mxia *{box-sizing:border-box}
.mxia [hidden]{display:none!important}
.mxia{--g:#d9b95f;--h:#f3dc9a;--s:#f1e7d2;--t:#2b2210;scroll-margin-top:90px;position:relative;color:#fff;border:1px solid rgba(217,185,95,.55);border-radius:26px;padding:34px 30px;overflow:hidden;text-align:left;background:radial-gradient(1px 1px at 12% 8%,#fff,transparent),radial-gradient(1.4px 1.4px at 78% 5%,#ffe9b8,transparent),radial-gradient(1px 1px at 34% 21%,#fff,transparent),radial-gradient(1.6px 1.6px at 91% 27%,#fff,transparent),radial-gradient(1px 1px at 5% 44%,#ffe9b8,transparent),radial-gradient(1.3px 1.3px at 57% 13%,#fff,transparent),radial-gradient(1px 1px at 66% 62%,#fff,transparent),radial-gradient(1.4px 1.4px at 22% 78%,#fff,transparent),radial-gradient(1px 1px at 88% 83%,#ffe9b8,transparent),radial-gradient(900px 420px at 50% -8%,rgba(217,185,95,.2),transparent 70%),#08070a;box-shadow:0 0 34px rgba(217,185,95,.13)}
.mxia button{font-family:inherit;text-transform:none;letter-spacing:normal}
html body .mxia .mxia-kopf{text-align:center;margin:0 0 28px}
html body .mxia .mxia-kopf small{display:block;color:var(--g);font-size:.86rem;font-weight:700;letter-spacing:.12em;text-transform:uppercase;margin:0 0 8px}
html body .mxia .mxia-kopf h1{margin:0;color:#fff;font-size:clamp(1.8rem,4.6vw,2.9rem);line-height:1.15;font-weight:700}
html body .mxia .mxia-kopf p{margin:10px 0 0;color:#eadfc6;font-size:1.05rem}
html body .mxia .mxia-t{margin:0 0 14px;color:var(--h);font-size:1.2rem;font-weight:700;line-height:1.3}
.mxia-heute{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px;margin:0 0 32px}
html body .mxia .mxia-h{display:grid;grid-template-columns:92px minmax(0,1fr);gap:14px;align-items:center;min-height:116px;padding:12px;border-radius:18px;border:1px solid rgba(217,185,95,.5);background:linear-gradient(160deg,#1a1610,#0c0a0d);color:#fff;text-align:left;cursor:pointer;box-shadow:inset 0 1px 0 rgba(255,236,190,.14);white-space:normal}
html body .mxia .mxia-h:hover,html body .mxia .mxia-h:focus-visible{border-color:var(--h);background:linear-gradient(160deg,#241d12,#100d10);box-shadow:0 0 18px rgba(217,185,95,.3)}
.mxia-h img{width:92px;height:92px;object-fit:cover;border-radius:14px;display:block}
.mxia-h span,.mxia-h small,.mxia-h b,.mxia-h i{display:block}
.mxia-h small{color:var(--g);font-size:.84rem;font-weight:700;line-height:1.3}
.mxia-h b{color:#fff;font-size:1.02rem;line-height:1.3;margin:3px 0 5px;overflow-wrap:break-word}
.mxia-h i{color:#eadfc6;font-style:normal;font-size:.9rem;line-height:1.3;font-weight:400}
.mxia-h i:after{content:" ›";color:var(--g)}.mxia-h.ok i:after{content:""}
.mxia-ring{width:92px;height:92px;border-radius:50%;display:grid;place-items:center;font-style:normal;background:conic-gradient(var(--h) calc(var(--p)*1%),rgba(217,185,95,.2) 0)}
.mxia-ring u{width:76px;height:76px;border-radius:50%;background:#0c0a0d;display:grid;place-items:center;text-decoration:none;color:var(--h);font-size:1.9rem;font-weight:700;line-height:1}
.mxia-karten{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px}
html body .mxia .mxia-bk{position:relative;display:block;width:100%;aspect-ratio:4/3;padding:0;border:1px solid rgba(217,185,95,.5);border-radius:20px;overflow:hidden;background:#0c0a0d;cursor:pointer}
.mxia-bk img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;transition:transform .5s}
html body .mxia .mxia-bk:hover,html body .mxia .mxia-bk:focus-visible{border-color:var(--h);box-shadow:0 0 22px rgba(217,185,95,.35);background:#0c0a0d}
.mxia-bk:hover img{transform:scale(1.04)}
.mxia-bk span{position:absolute;left:0;right:0;bottom:0;padding:52px 14px 14px;background:linear-gradient(transparent,rgba(5,4,6,.92) 62%);text-align:center;white-space:normal}
.mxia-bk b{display:block;color:#fff;font-size:1.22rem;line-height:1.25}
.mxia-bk i{display:block;font-style:normal;font-weight:400;color:var(--h);font-size:.92rem;line-height:1.3;margin-top:3px}
.mxia-knoepfe{display:flex;flex-wrap:wrap;justify-content:center;gap:10px;margin:22px 0 0}
html body .mxia .mxia-kn,html body .mxia .mxia-r,html body .mxia .mxia-zur{min-height:44px;padding:9px 18px;border-radius:999px;border:1px solid rgba(217,185,95,.55);background:#141013;color:var(--h);font-size:.96rem;font-weight:700;line-height:1.2;cursor:pointer}
html body .mxia .mxia-kn:hover,html body .mxia .mxia-r:hover,html body .mxia .mxia-zur:hover{background:#241d12;color:#fff}
html body .mxia .mxia-r.an{background:linear-gradient(135deg,#f0d88f,#c9a44a);color:#241800;border-color:#f0d88f}
.mxia-gitter{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:18px;align-items:start;margin:0 0 18px}
.mxia-leiste{display:flex;align-items:center;gap:16px;margin:0 0 16px}
.mxia-leiste .mxia-zur{flex:0 0 auto}
html body .mxia .mxia-name{margin:0;color:#fff;font-size:clamp(1.25rem,3vw,1.8rem);line-height:1.2;outline:0}
.mxia-reihe{display:flex;flex-wrap:wrap;gap:6px;margin:0 0 22px}
html body .mxia .mxia-r{padding:8px 11px;font-size:.84rem;min-height:40px}
html body .mxia .mxia-gitter>.mxia-k{display:flex;flex-direction:column}
html body .mxia .mxia-gitter>.mxia-k>.mxia-text{flex:1;display:flex;flex-direction:column}
html body .mxia .mxia-gitter>.mxia-k>.mxia-text>.mxip-formel{margin-top:auto}
@media(min-width:761px){.mxia-gitter>.mxia-k:last-child:nth-child(odd){grid-column:1/-1;justify-self:center;width:calc(50% - 9px)}}
@media(min-width:1000px){.mxia-gitter:has(>:nth-child(3):last-child){grid-template-columns:repeat(3,minmax(0,1fr))}.mxia-gitter>.mxia-k:nth-child(3):last-child{grid-column:auto;width:100%}}
html body .mxia .mxfq .mxfq-kopf h3{display:none}
html body .mxia .mxia-k{background:var(--s);color:var(--t);border-radius:20px;padding:22px;border:1px solid var(--g)}
html body .mxia .mxia-k>h3{margin:0 0 6px;color:var(--t);font-size:1.28rem;line-height:1.3;font-weight:700}
html body .mxia .mxia-k>.kl{margin:0 0 12px;color:#6a5220;font-size:.92rem;line-height:1.4;font-weight:600}
html body .mxia .mxia-text,html body .mxia .mxia-text :is(p,li,span,em,strong,h1,h2,h3,h4){color:var(--t);background:none}
html body .mxia .mxia-text{font-size:1rem;line-height:1.6;overflow-wrap:break-word}
html body .mxia .mxia-text p{margin:0 0 10px}
html body .mxia .mxia-text :is(h1,h2,h3){font-size:1.12rem;line-height:1.35;margin:18px 0 8px;font-weight:700}
html body .mxia .mxia-text>:first-child{margin-top:0}
html body .mxia .mxia-text :is(ul,ol){margin:0 0 10px;padding:0 0 0 20px}
html body .mxia .mxia-gitter .mxia-k>.mxia-text>ul{list-style:none;padding:0}
html body .mxia .mxia-text li{margin:0 0 6px}
html body .mxia .mxia-text hr{border:0;border-top:1px solid #d6c295;margin:18px 0;height:0;background:none}
html body .mxia .mxia-text blockquote{margin:12px 0;padding:14px 18px;border:0;border-radius:14px;background:#15110d;text-align:center;font-size:1.08rem;line-height:1.5}
html body .mxia .mxia-text blockquote,html body .mxia .mxia-text blockquote :is(p,em,span,strong){color:var(--h)}
html body .mxia .mxia-text blockquote p:last-child{margin:0}
html body .mxia .mxip-formel{background:#15110d;color:var(--h);border:1px solid var(--g)}
html body .mxia .mxip-formel small,html body .mxip-dlg .mxip-formel small{color:#eadfc6}
html body .mxia .mxia-hin,html body .mxia .mxip-d{background:#e8dabb;border:1px solid #cfb677;border-radius:14px;margin:12px 0 0}
html body .mxia .mxia-p>.mxia-hin{background:var(--s);border-color:var(--g);border-radius:18px;margin:4px 0 0}
html body .mxia .mxia-hin>summary,html body .mxia .mxip-d>summary{cursor:pointer;padding:13px 16px;font-weight:700;color:#4a3710}
html body .mxia .mxia-hin>div{padding:2px 16px 14px}
html body .mxia .mxip-d{margin:0 0 14px}
html body .mxia .mxip-sp{background:#e8dabb;border-color:#cfb677}
html body .mxia .mxip-sp p{color:var(--t)}html body .mxia .mxip-sp p span{color:#5a4718}
html body .mxia .mxfq,html body .mxia .mxfq>p{color:#f3ead6}
html body .mxia .mxfq .mxfq-kopf{background:linear-gradient(160deg,#1d1810,#0c0a0d);border:1px solid rgba(217,185,95,.5)}
html body .mxia .mxfq .mxfq-kopf p{color:#eadfc6}html body .mxia .mxfq .mxfq-kopf p.mxfq-nicht{color:var(--h)}
html body .mxia .mxfq .mxfq-sec{--c1:#4a3710;--c2:#cfb677;--c3:#e8dabb;background:var(--s);border-color:var(--g);color:var(--t)}
html body .mxia .mxfq .mxfq-sec .sh{background:#15110d;color:var(--h);border-color:var(--g)}
html body .mxia .mxfq .mxfq-sec .sb,html body .mxia .mxfq .mxfq-sec .sb :is(p,label,h4,li){color:var(--t)}
html body .mxia .mxfq .mxfq-q{background:#fffaf0}
html body .mxia .mxip-l{color:var(--t)}html body .mxia .mxip-pulse>.mxip-l{color:var(--h)}
html body .mxia :is(.mxip-in,.mxfq-ta){background:#fffaf0;border:1px solid #cfb677;color:var(--t)}
html body .mxia :is(.mxip-btn,.mxfi-btn),html body .mxip-dlg .mxip-btn{background:linear-gradient(135deg,#f0d88f,#c9a44a);color:#241800!important;border:1px solid #f3dc9a}
html body .mxia :is(.mxip-btn,.mxfi-btn):hover,html body .mxip-dlg .mxip-btn:hover{background:linear-gradient(135deg,#f7e4a8,#d9b55a)}
html body .mxia .mxip-link{color:#4a3710!important}
html body .mxia .mxip-n{border-color:#cfb677}html body .mxia .mxip-n b{color:#4a3710}
html body .mxia .mxip-t blockquote{background:#15110d;color:var(--h);border:0;border-radius:14px;text-align:center}html body .mxia .mxfq .mxip-t blockquote :is(p,em,strong){color:var(--h)}html body .mxia .mxip-t blockquote p{margin:0}
html body .mxia .mxip-k,html body .mxia .mxip-k:hover{border:1px solid rgba(217,185,95,.5);background:#0c0a0d}
html body .mxia .mxip-punkte i.ok{background:var(--g)}html body .mxia .mxip-punkte i.jetzt{background:#fff}
body.mxia-seite .mxip-dlg{background:#f1e7d2;color:#2b2210}body.mxia-seite .mxip-dlg :is(h4,p){color:#2b2210}body.mxia-seite .mxip-dlg .mxip-formel{background:#15110d;color:#f3dc9a}body.mxia-seite .mxip-dlg .zu{background:#15110d;color:#f3dc9a}
.mxia :is(button,summary,select,input,textarea):focus-visible{outline:2px solid #f3dc9a;outline-offset:2px}
@media(max-width:1000px){.mxia-heute{grid-template-columns:minmax(0,1fr);gap:12px}.mxia-karten{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:760px){.mxia{padding:24px 14px;border-radius:20px}.mxia-karten{gap:10px}.mxia-bk b{font-size:1rem;hyphens:auto}.mxia-bk i{font-size:.82rem}.mxia-bk span{padding:44px 8px 10px}html body .mxia .mxia-bk{aspect-ratio:1/1;border-radius:16px}.mxia-gitter{grid-template-columns:minmax(0,1fr);gap:14px}.mxia-reihe{display:none}html body .mxia .mxia-k{padding:18px 16px}}
@media(prefers-reduced-motion:reduce){.mxia-bk img{transition:none}}
CSS;
	return '<style>' . $c . '</style>';
}
