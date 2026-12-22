<?php
/* Matrixxer Core – Modul: FLUX Infinity Portal, Ausbau (Präfix mxip_).
   Shortcodes (nur mit Zugang zum Infinity Portal):
   [mx_infinity_weg]                              – 30 Tage mit FLUX: jeden Tag ein Inhalt aus den Reitern, abhaken, ein Satz als Notiz
   [mx_unity_pulse]…12 Monate…[/mx_unity_pulse]   – der Unity Pulse des Monats groß mit Bild und Stimme, andere Monate per Auswahl
   [mx_lichtcodes]…10 Lichtcodes…[/mx_lichtcodes] – Lichtcodes als Bild-Karten, dazu „Mein Lichtcode für heute“
   [mx_infinity_audio id="ursprungsfeld"]         – geführte Meditation mit Lea
   Die Texte selbst stehen nur in den Reitern auf der Website (Matrixxer Tabs) und werden von dort gelesen, nie im Code. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function mxip_url( $pfad ) { return plugins_url( $pfad, defined( 'MXC_FILE' ) ? MXC_FILE : dirname( __DIR__ ) . '/matrixxer-core.php' ); }
function mxip_darf( $uid = 0 ) { return function_exists( 'mxfi_darf' ) && mxfi_darf( $uid ? $uid : get_current_user_id() ); }
function mxip_persoenlich() { nocache_headers(); do_action( 'litespeed_control_set_nocache', 'FLUX Infinity Portal' ); if ( ! defined( 'DONOTCACHEPAGE' ) ) { define( 'DONOTCACHEPAGE', true ); } }
function mxip_heute( $uid = 0 ) { return function_exists( 'mxco_heute' ) ? mxco_heute( $uid ) : current_time( 'Y-m-d' ); } // Gerätezeit der Person
function mxip_monate() { return array( 1 => 'Januar', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember' ); }
function mxip_klar( $h ) { return trim( (string) preg_replace( '/[\s\x{200B}\x{A0}]+/u', ' ', html_entity_decode( wp_strip_all_tags( str_replace( array( '<br', '</p>', '</li>' ), array( ' <br', '</p> ', '</li> ' ), (string) $h ) ), ENT_QUOTES, 'UTF-8' ) ) ); }
function mxip_fein( $h ) { return trim( (string) preg_replace( '/^(?:\s*<br\s*\/?>)+/i', '', trim( wp_kses( (string) $h, array( 'br' => array(), 'em' => array(), 'strong' => array() ) ) ) ) ); }

// ---------------------------------------------------------------------------
// Inhalte aus den Reitern lesen
// ---------------------------------------------------------------------------
function mxip_gruppe() { // Tab-Gruppe des Infinity Portals
	$b = function_exists( 'mxfi_bereich' ) && mxfi_bereich() ? get_post( mxfi_bereich() ) : null;
	if ( ! $b || ! preg_match( '/\[(wptabs|mxtabs)[^\]]*id="?(\d+)/', (string) $b->post_content, $x ) ) { return 0; }
	return 'wptabs' === $x[1] ? ( function_exists( 'mxt_find_by_old_id' ) ? (int) mxt_find_by_old_id( (int) $x[2] ) : 0 ) : (int) $x[2];
}
function mxip_untergruppe( $tabs ) { foreach ( (array) $tabs as $t ) { if ( preg_match( '/\[mxtabs[^\]]*id="?(\d+)/', (string) ( $t['content'] ?? '' ), $m ) ) { return (int) $m[1]; } } return 0; }
function mxip_reiter() {
	static $c = null; if ( null !== $c ) { return $c; }
	$g = mxip_gruppe(); $t = $g ? get_post_meta( $g, 'mxt_tabs', true ) : array(); $t = is_array( $t ) ? array_values( $t ) : array();
	$u = mxip_untergruppe( $t ); $n = $u ? get_post_meta( $u, 'mxt_tabs', true ) : array();
	return $c = array_merge( $t, is_array( $n ) ? array_values( $n ) : array() );
}
function mxip_text( $was ) { // Inhalt des Reiters, der diese Stelle enthält (oder so heißt)
	foreach ( mxip_reiter() as $t ) { if ( false !== strpos( (string) ( $t['content'] ?? '' ), $was ) || 0 === strcasecmp( trim( (string) ( $t['title'] ?? '' ) ), $was ) ) { return (string) $t['content']; } }
	return '';
}
function mxip_abschnitte( $html ) { // „1. Überschrift“ (h3) samt Text darunter: Nummer => [Titel, Text]
	$o = array();
	foreach ( (array) preg_split( '/(?=<h3\b)/i', (string) $html ) as $s ) {
		if ( ! preg_match( '/^<h3\b[^>]*>(.*?)<\/h3>(.*)$/is', $s, $m ) || ! preg_match( '/^(\d+)\.\s*(.+)$/u', mxip_klar( $m[1] ), $k ) ) { continue; }
		$o[ (int) $k[1] ] = array( $k[2], trim( (string) preg_replace( array( '/<hr\b[^>]*>/i', '/\[\/?mx_[a-z_]+[^\]]*\]/' ), '', $m[2] ) ) );
	}
	return $o;
}
function mxip_codes( $html = null ) { // Nummer => [Name, Wirkung, Formel]
	$o = array();
	foreach ( mxip_abschnitte( null === $html ? mxip_text( '[mx_lichtcodes' ) : $html ) as $n => $a ) {
		$f = preg_match( '/<blockquote\b[^>]*>(.*?)<\/blockquote>/is', $a[1], $m ) ? (string) preg_replace( '/^[\s"„“”]+|[\s"„“”]+$/u', '', mxip_klar( $m[1] ) ) : '';
		$w = preg_replace( '/<blockquote\b.*$/is', '', $a[1] ); $w = trim( (string) preg_replace( array( '/^Wirkung:\s*/u', '/\s*Aktivierungsformel:?\s*$/u' ), '', mxip_klar( $w ) ) );
		$o[ $n ] = array( $a[0], $w, $f );
	}
	return $o;
}
function mxip_pulse( $html = null ) { // Monat 1–12 => [Thema, Text]
	$o = array(); $html = (string) ( null === $html ? mxip_text( '[mx_unity_pulse' ) : $html ); $mo = array_flip( mxip_monate() );
	if ( ! preg_match_all( '/➔\s*<strong\b[^>]*>(.*?)<\/strong>(.*?)(?=➔|\[\/mx_unity_pulse|$)/us', $html, $x, PREG_SET_ORDER ) ) { return $o; }
	foreach ( $x as $m ) { $t = preg_split( '/\s*[–-]\s*/u', mxip_klar( $m[1] ), 2 ); if ( isset( $mo[ $t[0] ] ) ) { $o[ $mo[ $t[0] ] ] = array( $t[1] ?? '', mxip_fein( $m[2] ) ); } }
	return $o;
}
function mxip_transmission( $name ) { // [Liste ohne Sprich-Zeile, Sprich-Zeile]
	if ( preg_match_all( '/<ul\b[^>]*>(.*?)<\/ul>/is', mxip_text( 'Transmissions' ), $x ) ) {
		foreach ( $x[1] as $ul ) {
			if ( ! preg_match_all( '/<li\b[^>]*>(.*?)<\/li>/is', $ul, $li ) ) { continue; }
			$sp = ''; $r = array();
			foreach ( $li[1] as $l ) { $k = mxip_klar( $l ); if ( 0 === strpos( $k, 'Sprich:' ) && false !== stripos( $k, $name ) ) { $sp = trim( substr( $k, 7 ) ); } else { $r[] = $k; } }
			if ( '' !== $sp ) { return array( $r, $sp ); }
		}
	}
	return array();
}

// ---------------------------------------------------------------------------
// Stimme und Bilder
// ---------------------------------------------------------------------------
function mxip_audio( $id ) {
	static $d = null; if ( null === $d ) { $f = dirname( __DIR__ ) . '/data/infinity/dauer.json'; $d = is_readable( $f ) ? json_decode( (string) file_get_contents( $f ), true ) : array(); $d = is_array( $d ) ? $d : array(); }
	return isset( $d[ $id ]['datei'] ) ? array( mxip_url( 'data/infinity/' . $d[ $id ]['datei'] ), (int) $d[ $id ]['sek'] ) : array();
}
function mxip_spieler( $id, $titel ) {
	$a = mxip_audio( $id ); if ( ! $a ) { return ''; }
	$z = $a[1] < 90 ? 'etwa 1 Minute' : 'etwa ' . round( $a[1] / 60 ) . ' Minuten';
	return '<div class="mxip-sp"><p><b>🎧 ' . esc_html( $titel ) . '</b><span>Mit Leas Stimme, ' . esc_html( $z ) . '</span></p><audio controls preload="none" controlslist="nodownload" src="' . esc_url( $a[0] ) . '"></audio></div>';
}
add_shortcode( 'mx_infinity_audio', function ( $at ) {
	$at = shortcode_atts( array( 'id' => '' ), $at ); if ( ! mxip_darf() ) { return ''; }
	$s = mxip_spieler( sanitize_key( $at['id'] ), 'Geführte Meditation' ); return '' === $s ? '' : '<div class="mxfq mxip">' . mxip_css() . $s . '</div>';
} );
function mxip_css() {
	static $da = false; if ( $da ) { return ''; } $da = true;
	return ( function_exists( 'mxcb_fq_css' ) ? mxcb_fq_css() : '' ) . '<style>.mxip{scroll-margin-top:110px;text-align:left}.mxip p{margin:0 0 10px}.mxip [hidden]{display:none!important}'
		. '.mxip-sp{background:#f3effd;border:1px solid #d9cff6;border-radius:16px;padding:14px 16px;margin:0 0 16px}.mxip-sp p{margin:0 0 10px;color:#14112b;line-height:1.35}.mxip-sp p span{display:block;font-size:.9rem;color:#4a4468}.mxip-sp audio{display:block;width:100%;height:46px}'
		. '.mxip-btn{display:block;width:100%;min-height:50px;border:0;border-radius:999px;background:#5b34d1;color:#fff!important;font-size:1.05rem;font-weight:700;line-height:1.3;cursor:pointer;padding:12px 20px;text-align:center;text-decoration:none!important}.mxip-btn:hover,.mxip-btn:focus{background:#4726ad;color:#fff}.mxip-btn.zw{background:#fff;color:#4726ad!important;border:1px solid #b9a7ec}'
		. '.mxip-in{width:100%;border:1px solid #cfc6ec;border-radius:12px;padding:12px 14px;font-size:1rem;color:#14112b;background:#fff;margin:0 0 14px;min-height:48px;height:auto}.mxip-l{display:block;font-weight:700;margin:0 0 6px;color:#14112b}'
		. '.mxip-formel{background:#2a1670;color:#fff;border-radius:16px;padding:16px 18px;margin:12px 0 16px;text-align:center;font-size:1.12rem;font-weight:700;line-height:1.45}.mxip-formel small{display:block;font-size:.82rem;font-weight:600;color:#dcd2ff;margin:0 0 4px}'
		. '.mxip-punkte{display:grid;grid-template-columns:repeat(15,1fr);gap:6px;margin:16px 0 0}.mxip-punkte i{display:block;height:9px;border-radius:9px;background:rgba(255,255,255,.24)}.mxip-punkte i.ok{background:#8ff0b8}.mxip-punkte i.jetzt{background:#ffd873}'
		. '.mxip-tag{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:24px}.mxip-tag.ein{grid-template-columns:minmax(0,1fr)}.mxip-t h4{margin:0 0 10px;font-size:1.3rem;line-height:1.3;color:#14112b}.mxip-t img{display:block;width:100%;height:auto;border-radius:16px;margin:0 0 14px}.mxip-t blockquote{margin:0 0 14px;padding:14px 18px;border:0;border-left:4px solid #8f74e6;background:#f7f5fd;border-radius:0 14px 14px 0;color:#14112b;font-size:1.08rem;line-height:1.6}.mxip-t ul,.mxip-t ol{margin:0 0 14px 20px;padding:0}.mxip-t li{margin:0 0 6px}.mxip-t h1,.mxip-t h2,.mxip-t h3{font-size:1.1rem;margin:16px 0 8px}'
		. '.mxip-d{border:1px solid #ddd5f3;border-radius:14px;margin:0 0 14px;background:#fff}.mxip-d>summary{cursor:pointer;font-weight:700;padding:13px 16px;color:#3a2290}.mxip-d>div{padding:0 16px 14px}.mxip-n{border-top:1px solid #e5dff6;padding:10px 0 0;margin:10px 0 0}.mxip-n b{display:block;font-size:.88rem;color:#3a2290}.mxip-ok{background:#e7f6ec;border:1px solid #9bd3ad;color:#17652f;border-radius:14px;padding:14px 16px;font-weight:600;margin:0 0 14px}.mxip-ok p:last-child{margin:0}.mxip-link{background:none!important;border:0!important;padding:8px 0!important;color:#4726ad!important;text-decoration:underline;cursor:pointer;font-size:.95rem;min-height:0}'
		. '.mxip-puls{display:grid;grid-template-columns:minmax(0,1.1fr) minmax(0,1fr);gap:24px;align-items:start}.mxip-puls img{display:block;width:100%;height:auto;border-radius:16px}'
		. '.mxip-codes{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:14px;margin:0 0 18px}.mxip-k{position:relative;display:block;width:100%;aspect-ratio:4/5;padding:0;border:0;border-radius:18px;overflow:hidden;cursor:pointer;background:#1a0f45}.mxip-k img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;margin:0}.mxip-k span{position:absolute;left:0;right:0;bottom:0;padding:34px 8px 12px;background:linear-gradient(transparent,rgba(10,5,35,.88));color:#fff;font-weight:700;font-size:1rem;line-height:1.25;text-align:center}.mxip-k:focus-visible{outline:3px solid #ffd873;outline-offset:2px}'
		. '.mxip-dlg{border:0;border-radius:22px;padding:0;width:min(860px,calc(100vw - 24px));max-width:none;max-height:calc(100dvh - 24px);background:#fff;color:#14112b;overflow:auto;margin:auto}.mxip-dlg::backdrop{background:rgba(8,4,28,.8)}.mxip-dlg .in{display:grid;grid-template-columns:minmax(0,320px) minmax(0,1fr);gap:22px;padding:20px}.mxip-dlg .in>img{display:block;width:100%;height:auto;border-radius:16px}.mxip-dlg h4{margin:0 48px 10px 0;font-size:1.5rem;color:#14112b}.mxip-dlg .zu{position:absolute;top:12px;right:12px;width:44px;height:44px;border-radius:50%;border:0;background:#2a1670;color:#fff;font-size:20px;line-height:1;cursor:pointer;padding:0;z-index:2}'
		. '.mxip-heute>summary{list-style:none}.mxip-heute>summary::-webkit-details-marker{display:none}.mxip-heute[open]>summary{display:none}.mxip-hk{display:grid;grid-template-columns:200px minmax(0,1fr);gap:22px;align-items:center}'
		. '@media(max-width:760px){.mxip-tag,.mxip-puls{grid-template-columns:minmax(0,1fr);gap:14px}.mxip-codes{grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}.mxip-hk{grid-template-columns:minmax(0,1fr)}.mxip-hk .mxip-k{max-width:240px;margin:0 auto}.mxip-dlg .in{grid-template-columns:minmax(0,1fr);padding:14px}.mxip-dlg .in>img{max-height:48vh;object-fit:cover}.mxip-punkte{gap:4px}}</style>';
}
function mxip_sec( $kopf, $in, $cls = 's-fr' ) { return '<section class="mxfq-sec ' . $cls . '"><div class="sh">' . $kopf . '</div><div class="sb">' . $in . '</div></section>'; }

// ---------------------------------------------------------------------------
// Unity Pulse
// ---------------------------------------------------------------------------
function mxip_puls_karte( $m, $p ) {
	return '<div class="mxip-puls"><img src="' . esc_url( mxip_url( sprintf( 'img/infinity/monat-%02d.jpg', $m ) ) ) . '" alt="" loading="lazy" width="1280" height="670"><div class="mxip-t"><h4>' . esc_html( mxip_monate()[ $m ] . ': ' . $p[0] ) . '</h4>' . mxip_spieler( sprintf( 'puls-%02d', $m ), 'Unity Pulse ' . mxip_monate()[ $m ] ) . '<p>' . $p[1] . '</p></div></div>';
}
add_shortcode( 'mx_unity_pulse', function ( $at, $inhalt = '' ) {
	if ( ! mxip_darf() ) { return ''; } mxip_persoenlich();
	$pu = mxip_pulse( $inhalt ); if ( ! $pu ) { return (string) $inhalt; }
	$jetzt = (int) substr( mxip_heute( get_current_user_id() ), 5, 2 ); if ( ! isset( $pu[ $jetzt ] ) ) { $jetzt = (int) key( $pu ); } ksort( $pu ); $op = ''; $k = '';
	foreach ( $pu as $m => $p ) { $op .= '<option value="' . $m . '"' . ( $m === $jetzt ? ' selected' : '' ) . '>' . esc_html( mxip_monate()[ $m ] . ( $m === $jetzt ? ' (jetzt)' : '' ) ) . '</option>'; $k .= '<div data-m="' . $m . '"' . ( $m === $jetzt ? '' : ' hidden' ) . '>' . mxip_puls_karte( $m, $p ) . '</div>'; }
	return '<div class="mxfq mxip mxip-pulse">' . mxip_css() . mxip_sec( '🌙 Dein Unity Pulse im ' . esc_html( mxip_monate()[ $jetzt ] ), $k )
		. '<label class="mxip-l" for="mxip-mon">Einen anderen Monat ansehen</label><select id="mxip-mon" class="mxip-in" onchange="var w=this.closest(\'.mxip-pulse\'),v=this.value;w.querySelectorAll(\'[data-m]\').forEach(function(e){e.hidden=e.dataset.m!==v;if(e.hidden){var a=e.querySelector(\'audio\');if(a)a.pause()}});w.querySelector(\'.sh\').textContent=\'🌙 Unity Pulse \'+this.selectedOptions[0].text;w.scrollIntoView({behavior:\'smooth\'})">' . $op . '</select></div>';
} );

// ---------------------------------------------------------------------------
// Lichtcodes
// ---------------------------------------------------------------------------
function mxip_code_heute( $uid, $anz ) { // jeden Tag ein anderer, in 10 Tagen kommt jeder genau einmal
	$tag = (int) floor( strtotime( mxip_heute( $uid ) . ' 12:00:00 UTC' ) / 86400 ); $block = intdiv( $tag, $anz ); $r = range( 1, $anz );
	usort( $r, function ( $a, $b ) use ( $uid, $block ) { return strcmp( md5( $uid . '|' . $block . '|' . $a ), md5( $uid . '|' . $block . '|' . $b ) ); } );
	return $r[ $tag % $anz ];
}
function mxip_code_karte( $n, $c ) {
	return '<button type="button" class="mxip-k" data-n="' . esc_attr( $c[0] ) . '" data-w="' . esc_attr( $c[1] ) . '" data-f="' . esc_attr( $c[2] ) . '" data-b="' . esc_url( mxip_url( sprintf( 'img/infinity/code-%02d.jpg', $n ) ) ) . '"><img src="' . esc_url( mxip_url( sprintf( 'img/infinity/code-%02d-k.jpg', $n ) ) ) . '" alt="" loading="lazy" width="480" height="600"><span>' . esc_html( $c[0] ) . '</span></button>';
}
function mxip_code_js() { // Karte öffnen; „Bild sichern“ schreibt Name und Formel auf das Bild und teilt oder lädt es
	static $da = false; if ( $da ) { return ''; } $da = true;
	return '<dialog class="mxip-dlg" id="mxip-dlg" aria-labelledby="mxip-dn"><button type="button" class="zu" aria-label="Schließen">✕</button><div class="in"><img alt=""><div><h4 id="mxip-dn"></h4><p class="w"></p><div class="mxip-formel"><small>Aktivierungsformel</small><span class="f"></span></div><button type="button" class="mxip-btn sich">⬇ Bild sichern</button><p class="hin" role="status" style="margin:10px 0 0"></p></div></div></dialog>'
		. '<script>(function(){var d=document.getElementById("mxip-dlg");if(!d||d.dataset.ok)return;d.dataset.ok=1;document.body.appendChild(d);var q=function(s){return d.querySelector(s)},k=null;'
		. 'document.addEventListener("click",function(e){var b=e.target.closest(".mxip-k");if(!b)return;k=b.dataset;q(".in>img").src=k.b;q("h4").textContent=k.n;q(".w").textContent=k.w;q(".f").textContent=k.f;q(".hin").textContent="";d.showModal?d.showModal():d.setAttribute("open","");d.scrollTop=0});'
		. 'var zu=function(){d.close?d.close():d.removeAttribute("open")};q(".zu").onclick=zu;d.addEventListener("click",function(e){if(e.target===d)zu()});'
		. 'var umbruch=function(x,t,w){var z=[],a="";t.split(" ").forEach(function(s){var p=a?a+" "+s:s;if(a&&x.measureText(p).width>w){z.push(a);a=s}else a=p});z.push(a);return z};'
		. 'q(".sich").onclick=function(){var b=this,m=k,h=q(".hin"),i=new Image();b.disabled=true;h.textContent="";var ende=function(t){b.disabled=false;h.textContent=t||""};i.onerror=function(){ende("Das Bild lässt sich gerade nicht laden. Versuch es gleich noch einmal.")};'
		. 'i.onload=function(){try{var c=document.createElement("canvas"),x=c.getContext("2d");c.width=1080;c.height=1920;x.drawImage(i,0,0,1080,1920);var g=x.createLinearGradient(0,1280,0,1920);g.addColorStop(0,"rgba(10,5,35,0)");g.addColorStop(.6,"rgba(10,5,35,.8)");g.addColorStop(1,"rgba(10,5,35,.92)");x.fillStyle=g;x.fillRect(0,1280,1080,640);x.textAlign="center";x.fillStyle="#fff";x.font="700 92px Georgia,serif";x.fillText(m.n,540,1630);x.font="italic 50px Georgia,serif";x.fillStyle="#ffe6a3";umbruch(x,m.f,900).forEach(function(z,n){x.fillText(z,540,1720+n*64)});'
		. 'var name="FLUX-Lichtcode-"+m.n.replace(/[^A-Za-z]+/g,"-")+".jpg";c.toBlob(function(o){if(!o)return ende("Das hat nicht geklappt.");var lade=function(){var a=document.createElement("a"),u=URL.createObjectURL(o);a.href=u;a.download=name;document.body.appendChild(a);a.click();a.remove();q(".in>img").src=u;ende("Falls nichts gespeichert wurde: Halte das Bild gedrückt und wähle Sichern.")};'
		. 'var f=null;try{f=new File([o],name,{type:"image/jpeg"})}catch(e){}if(f&&matchMedia("(pointer:coarse)").matches&&navigator.canShare&&navigator.canShare({files:[f]})){navigator.share({files:[f]}).then(function(){ende("")},function(e){e&&e.name==="AbortError"?ende(""):lade()})}else lade()},"image/jpeg",.92)}catch(e){ende("Das hat nicht geklappt.")}};i.src=m.b}})();</script>';
}
add_shortcode( 'mx_lichtcodes', function ( $at, $inhalt = '' ) {
	if ( ! mxip_darf() ) { return ''; } mxip_persoenlich();
	$co = mxip_codes( $inhalt ); if ( ! $co ) { return (string) $inhalt; }
	$n = mxip_code_heute( get_current_user_id(), count( $co ) ); $h = $co[ $n ] ?? null; $k = ''; foreach ( $co as $i => $c ) { $k .= mxip_code_karte( $i, $c ); }
	$ht = $h ? mxip_sec( '✨ Mein Lichtcode für heute', '<details class="mxip-heute"><summary class="mxip-btn">Meinen Lichtcode für heute ziehen</summary><div class="mxip-hk">' . mxip_code_karte( $n, $h ) . '<div class="mxip-t"><h4>' . esc_html( $h[0] ) . '</h4><p>' . esc_html( $h[1] ) . '</p><div class="mxip-formel"><small>Aktivierungsformel</small>' . esc_html( $h[2] ) . '</div><p>Morgen wartet ein neuer auf dich.</p></div></div></details>' ) : '';
	return '<div class="mxfq mxip">' . mxip_css() . $ht . '<div class="mxip-codes">' . $k . '</div><p>Tippe auf eine Karte: Dort stehen Wirkung und Aktivierungsformel, und du kannst das Bild sichern.</p>' . mxip_code_js() . '</div>';
} );

// ---------------------------------------------------------------------------
// 30 Tage mit FLUX
// ---------------------------------------------------------------------------
// t = Transmission (Name), r = Ritual, l = Lichtcode, x = Aktivierungstext (Nummer im Reiter), m = Meditation, p = Unity Pulse des Monats
function mxip_plan() {
	return array( 1 => array( 't', 'Tages Reset' ), array( 'r', 2 ), array( 't', 'Light Reset' ), array( 'l', 1 ), array( 'x', 1 ), array( 'l', 7 ), array( 'm', 'ursprungsfeld' ),
		array( 't', 'Instant Release' ), array( 'r', 3 ), array( 'l', 4 ), array( 'x', 3 ), array( 't', 'Selbstsabotage entkoppeln' ), array( 'l', 8 ), array( 'x', 5 ),
		array( 't', 'Herzchakra Deep Healing' ), array( 'r', 1 ), array( 'l', 2 ), array( 'm', 'herzbefreiung' ), array( 'l', 6 ), array( 'l', 5 ), array( 'm', 'herzheilungsreise' ),
		array( 't', 'Solarplexus Deep Cleanse' ), array( 'l', 9 ), array( 'r', 4 ), array( 'x', 2 ), array( 'l', 3 ), array( 'x', 4 ), array( 'r', 5 ), array( 'l', 10 ), array( 'p', 0 ) );
}
function mxip_woche( $t ) { return $t < 8 ? 'Ankommen' : ( $t < 15 ? 'Loslassen' : ( $t < 22 ? 'Herz' : 'Kraft und Verbindung' ) ); }
function mxip_med() { return array( 'ursprungsfeld' => 'Initiation deines Ursprungsfeldes', 'herzbefreiung' => 'Herzbefreiung', 'herzheilungsreise' => 'Herzheilungsreise' ); }
function mxip_tag( $t, $uid ) { // [Art, Titel, Inhalt]
	list( $a, $w ) = mxip_plan()[ $t ]; $leer = '<p>Diesen Inhalt findest du oben in den Reitern.</p>'; $sauber = function ( $h ) { return wp_kses_post( (string) preg_replace( '/\[\/?(?:mx|wp)[^\]]*\]/', '', $h ) ); };
	if ( 't' === $a ) {
		$x = mxip_transmission( $w ); $n = 'Tages Reset' === $w ? 'Tages-Reset' : $w; if ( ! $x ) { return array( 'Transmission', $n, $leer ); }
		$rest = implode( '', array_map( function ( $s ) { return '<li>' . esc_html( $s ) . '</li>'; }, array_slice( $x[0], 1 ) ) );
		return array( 'Transmission', $n, '<p>' . esc_html( $x[0][0] ?? '' ) . '</p><div class="mxip-formel"><small>Sprich laut oder innerlich</small>' . esc_html( $x[1] ) . '</div>' . ( $rest ? '<details class="mxip-d"><summary>Mehr zu dieser Transmission</summary><div><ul>' . $rest . '</ul></div></details>' : '' ) );
	}
	if ( 'l' === $a ) {
		$c = mxip_codes()[ $w ] ?? null; if ( ! $c ) { return array( 'Lichtcode', 'Lichtcode ' . $w, $leer ); }
		return array( 'Lichtcode', $c[0], '<div class="mxip-hk">' . mxip_code_karte( $w, $c ) . '<div><p>' . esc_html( $c[1] ) . '</p><div class="mxip-formel"><small>Aktivierungsformel</small>' . esc_html( $c[2] ) . '</div></div></div>' . mxip_code_js() );
	}
	if ( 'r' === $a || 'x' === $a ) {
		$s = mxip_abschnitte( mxip_text( 'r' === $a ? 'Rituale' : 'Aktivierungstexte' ) )[ $w ] ?? null; $art = 'r' === $a ? 'Ritual' : 'Aktivierungstext';
		return $s ? array( $art, $s[0], $sauber( $s[1] ) ) : array( $art, $art . ' ' . $w, $leer );
	}
	if ( 'm' === $a ) {
		$x = mxip_text( '[mx_infinity_audio id="' . $w . '"' );
		return array( 'Meditation', mxip_med()[ $w ], mxip_spieler( $w, 'Geführte Meditation' ) . ( $x ? '<details class="mxip-d"><summary>Text zum Mitlesen</summary><div>' . $sauber( $x ) . '</div></details>' : '' ) );
	}
	$m = (int) substr( mxip_heute( $uid ), 5, 2 ); $p = mxip_pulse()[ $m ] ?? null;
	return array( 'Unity Pulse', 'Unity Pulse im ' . mxip_monate()[ $m ], $p ? mxip_puls_karte( $m, $p ) : $leer );
}
function mxip_titel( $t ) { return 0 === strpos( $t[1], $t[0] ) || 0 === strpos( $t[1], 'Text ' ) ? $t[1] : $t[0] . ': ' . $t[1]; } // kein „Ritual: Ritual der …“
// Stand: d = [Tag => am (Datum), n (Notiz)], alt = frühere Runden
function mxip_stand( $uid ) { $s = get_user_meta( $uid, 'mxip_weg', true ); $s = is_array( $s ) ? $s : array(); return array( 'd' => (array) ( $s['d'] ?? array() ), 'alt' => (array) ( $s['alt'] ?? array() ) ); }
function mxip_dran( $s ) { for ( $t = 1; $t <= 30; $t++ ) { if ( empty( $s['d'][ $t ]['am'] ) ) { return $t; } } return 31; }
function mxip_setzen( $uid, $was, $tag, $notiz ) { // gibt die Meldung zurück
	$s = mxip_stand( $uid ); $dran = mxip_dran( $s ); $heute = mxip_heute( $uid );
	if ( 'fertig' === $was ) {
		$letzte = $dran > 1 ? (string) $s['d'][ $dran - 1 ]['am'] : '';
		if ( $tag !== $dran || $dran > 30 || $letzte >= $heute ) { return ''; } // schon abgehakt (doppelt getippt) oder der nächste Tag ist erst morgen dran
		$s['d'][ $tag ] = array( 'am' => $heute, 'n' => $notiz );
	} elseif ( 'zurueck' === $was ) {
		if ( $tag !== $dran - 1 || empty( $s['d'][ $tag ]['am'] ) || $s['d'][ $tag ]['am'] < $heute ) { return ''; } $s['d'][ $tag ]['am'] = '';
	} elseif ( 'neu' === $was ) {
		if ( $dran < 31 ) { return ''; } $s['alt'][] = $s['d']; $s['alt'] = array_slice( $s['alt'], -12 ); $s['d'] = array();
	} else { return ''; }
	update_user_meta( $uid, 'mxip_weg', wp_slash( $s ) ); return $was;
}
add_action( 'admin_post_nopriv_mxip_weg', function () { wp_safe_redirect( mxfi_ziel() ); exit; } );
add_action( 'admin_post_mxip_weg', function () {
	$uid = get_current_user_id(); if ( ! mxip_darf( $uid ) ) { wp_die( 'Dafür brauchst du das FLUX Infinity Portal.' ); }
	$ok = wp_verify_nonce( (string) ( $_POST['_wpnonce'] ?? '' ), 'mxip_weg' );
	$n = isset( $_POST['notiz'] ) && is_string( $_POST['notiz'] ) ? mxfi_kurz( trim( sanitize_text_field( wp_unslash( $_POST['notiz'] ) ) ), 300 ) : '';
	if ( $ok ) { mxip_setzen( $uid, sanitize_key( $_POST['was'] ?? '' ), (int) ( $_POST['tag'] ?? 0 ), $n ); } elseif ( '' !== $n ) { set_transient( 'mxip_txt_' . $uid, $n, 900 ); }
	wp_safe_redirect( ( $ok ? mxfi_ziel() : add_query_arg( 'mxip', 'abgelaufen', mxfi_ziel() ) ) . '#mxip' ); exit;
} );
function mxip_form( $was, $tag, $in ) {
	return '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxip_weg"><input type="hidden" name="was" value="' . $was . '"><input type="hidden" name="tag" value="' . (int) $tag . '"><input type="hidden" name="zurueck" value="' . esc_url( (string) get_permalink() ) . '">' . wp_nonce_field( 'mxip_weg', '_wpnonce', true, false ) . $in . '</form>';
}
function mxip_weg_html() {
	mxip_persoenlich(); $uid = get_current_user_id(); if ( ! mxip_darf( $uid ) ) { return '<p>Die 30 Tage mit FLUX gehören zum FLUX Infinity Portal.</p>'; }
	$s = mxip_stand( $uid ); $dran = mxip_dran( $s ); $heute = mxip_heute( $uid ); $fertig = $dran > 1 && (string) $s['d'][ $dran - 1 ]['am'] >= $heute; $zeig = $fertig ? $dran - 1 : $dran;
	$pk = ''; for ( $t = 1; $t <= 30; $t++ ) { $pk .= '<i class="' . ( $t < $dran ? 'ok' : ( $t === $dran && ! $fertig ? 'jetzt' : '' ) ) . '"></i>'; }
	$h = '<div class="mxfq mxip" id="mxip">' . mxip_css() . '<div class="mxfq-kopf"><h3>🌟 30 Tage mit FLUX</h3><p style="margin:0">Jeden Tag ein Impuls aus deinem Portal. Lässt du einen Tag aus, geht es einfach dort weiter, wo du warst.</p><div class="mxip-punkte" role="img" aria-label="' . ( $dran - 1 ) . ' von 30 Tagen geschafft">' . $pk . '</div></div>';
	if ( 'abgelaufen' === ( $_GET['mxip'] ?? '' ) ) { $h .= '<div class="mxip-ok" style="background:#fff0ee;border-color:#eeb4ad;color:#8c1f1c" role="status">Die Seite war zu lange offen. Bitte tippe noch einmal auf „Geschafft“.</div>'; }
	if ( $dran > 30 ) { $h .= mxip_sec( '🌟 Du hast alle 30 Tage geschafft', '<p>Wir freuen uns mit dir. Wenn du magst, gehst du den Weg noch einmal. Deine Notizen bleiben erhalten.</p>' . mxip_form( 'neu', 0, '<button class="mxip-btn">Noch einmal beginnen</button>' ) . ( $fertig ? mxip_form( 'zurueck', 30, '<button class="mxip-link">Tag 30 doch noch nicht fertig</button>' ) : '' ) ); }
	elseif ( $fertig ) {
		$m = mxip_tag( $dran, $uid );
		$h .= mxip_sec( '✅ Tag ' . $zeig . ' ist geschafft', '<div class="mxip-ok"><p>Für heute bist du fertig. Morgen wartet Tag ' . $dran . ': ' . esc_html( mxip_titel( $m ) ) . '.</p></div>' . mxip_form( 'zurueck', $zeig, '<button class="mxip-link">Doch noch nicht fertig</button>' ) );
	} else {
		$t = mxip_tag( $dran, $uid ); $alt = (string) ( $s['d'][ $dran ]['n'] ?? '' ); $tr = get_transient( 'mxip_txt_' . $uid ); if ( is_string( $tr ) && '' !== $tr ) { $alt = $tr; delete_transient( 'mxip_txt_' . $uid ); }
		$tr = $dran > 1 ? mxip_transmission( 'Tages Reset' ) : array();
		$re = ( $tr ? '<details class="mxip-d"><summary>Dein täglicher Begleiter: Tages-Reset</summary><div><div class="mxip-formel" style="margin:0"><small>Sprich laut oder innerlich</small>' . esc_html( $tr[1] ) . '</div></div></details>' : '' )
			. mxip_form( 'fertig', $dran, '<label class="mxip-l" for="mxip-n">Was nimmst du mit? (optional)</label><input id="mxip-n" class="mxip-in" name="notiz" maxlength="300" placeholder="Ein Satz genügt" value="' . esc_attr( $alt ) . '"><button class="mxip-btn">Geschafft</button>' );
		$h .= mxip_sec( '✨ Tag ' . $dran . ' von 30 · ' . esc_html( mxip_woche( $dran ) ), '<div class="mxip-tag' . ( 'Unity Pulse' === $t[0] ? ' ein' : '' ) . '"><div class="mxip-t"><h4>' . esc_html( mxip_titel( $t ) ) . '</h4>' . $t[2] . ( 1 === $dran ? '<p>Der Tages-Reset begleitet dich ab jetzt durch alle 30 Tage.</p>' : '' ) . '</div><div>' . $re . '</div></div>' );
	}
	// Vergangene Tage noch einmal ansehen, Notizen
	$op = ''; $no = ''; $v = (int) ( $_GET['mxtag'] ?? 0 ); $v = $v > 0 && $v < $dran ? $v : 0; $plan = array();
	for ( $t = 1; $t < $dran; $t++ ) { $plan[ $t ] = mxip_tag( $t, $uid ); $op .= '<option value="' . $t . '"' . ( $v === $t ? ' selected' : '' ) . '>Tag ' . $t . ': ' . esc_html( $plan[ $t ][1] ) . '</option>'; }
	$zeile = function ( $d, $vor ) use ( $uid ) { $o = ''; foreach ( $d as $t => $x ) { if ( ! empty( $x['am'] ) && '' !== (string) ( $x['n'] ?? '' ) && isset( mxip_plan()[ $t ] ) ) { $o .= '<div class="mxip-n"><b>' . esc_html( $vor . 'Tag ' . $t . ', ' . date( 'd.m.Y', strtotime( $x['am'] ) ) ) . '</b>' . esc_html( $x['n'] ) . '</div>'; } } return $o; };
	$no = $zeile( $s['d'], '' ); foreach ( array_reverse( $s['alt'], true ) as $i => $d ) { $no .= $zeile( $d, 'Runde ' . ( $i + 1 ) . ', ' ); }
	if ( $op ) {
		$in = '<form method="get" action="' . esc_url( (string) get_permalink() ) . '#mxip-alt"><label class="mxip-l" for="mxip-v">Einen Tag noch einmal öffnen</label><select id="mxip-v" name="mxtag" class="mxip-in" onchange="this.form.submit()"><option value="">Tag wählen</option>' . $op . '</select><noscript><button class="mxip-btn zw">Öffnen</button></noscript></form>';
		if ( $v ) { $in .= '<div class="mxip-t"><h4>Tag ' . $v . ', ' . esc_html( mxip_titel( $plan[ $v ] ) ) . '</h4>' . $plan[ $v ][2] . '</div>'; }
		if ( $no ) { $in .= '<details class="mxip-d"><summary>Meine Notizen</summary><div>' . $no . '</div></details>'; }
		$h .= '<div id="mxip-alt" style="scroll-margin-top:110px">' . mxip_sec( '📖 Deine vergangenen Tage', $in, 's-eig' ) . '</div>';
	}
	return $h . '</div>';
}
add_shortcode( 'mx_infinity_weg', 'mxip_weg_html' );

// ---------------------------------------------------------------------------
// Mail am Monatsanfang: der neue Unity Pulse (nur Käufer, Schalter wie bei den FLUX-Mails)
// ---------------------------------------------------------------------------
add_action( 'init', function () { if ( ! wp_next_scheduled( 'mxip_cron' ) ) { wp_schedule_event( time() + 900, 'hourly', 'mxip_cron' ); } } );
function mxip_puls_mails() {
	$tag = (int) current_time( 'j' ); if ( $tag > 5 || (int) current_time( 'G' ) < 9 || ! function_exists( 'mxfi_bereich' ) || ! mxfi_bereich() || ! function_exists( 'mxk_t' ) ) { return 0; }
	$mon = current_time( 'Y-m' ); $m = (int) current_time( 'n' ); $p = mxip_pulse()[ $m ] ?? null; if ( ! $p ) { return 0; }
	global $wpdb; $z = 0; $link = (string) get_permalink( mxfi_bereich() ) . '#tab-flux-unity-pulse';
	foreach ( (array) $wpdb->get_col( $wpdb->prepare( 'SELECT DISTINCT user_id FROM ' . mxk_t( 'zugang' ) . ' WHERE kurs_id=%d', mxfi_bereich() ) ) as $id ) {
		$id = (int) $id; $u = get_userdata( $id ); if ( ! $u || ! is_email( $u->user_email ) || '0' === (string) get_user_meta( $id, 'mxse_mail_flux', true ) || $mon === (string) get_user_meta( $id, 'mxip_puls_mail', true ) ) { continue; }
		if ( $z >= 50 ) { break; } update_user_meta( $id, 'mxip_puls_mail', $mon ); $z++; // zuerst merken, damit nie zwei Mails kommen
		wp_mail( $u->user_email, 'Dein Unity Pulse im ' . mxip_monate()[ $m ] . ' ist da', '<div style="max-width:560px;margin:0 auto;font-family:Arial,Helvetica,sans-serif;color:#14112b;line-height:1.6"><p>Hallo ' . esc_html( function_exists( 'mxco_name' ) ? mxco_name( $id ) : $u->display_name ) . ',</p><p>ein neuer Monat beginnt, und mit ihm dein neuer FLUX Unity Pulse:</p><p style="font-size:20px"><b>' . esc_html( $p[0] ) . '</b></p><p><img src="' . esc_url( mxip_url( sprintf( 'img/infinity/monat-%02d.jpg', $m ) ) ) . '" alt="" width="560" style="width:100%;height:auto;border-radius:14px"></p><p>Such dir einen ruhigen Moment, hör die Übertragung mit Leas Stimme und lass sie wirken.</p><p><a href="' . esc_url( $link ) . '" style="display:inline-block;background:#5b34d1;color:#fff;text-decoration:none;font-weight:700;padding:12px 22px;border-radius:10px">Unity Pulse öffnen</a></p><p>Herzlich,<br>Nicki &amp; Jonathan</p><p style="font-size:13px;color:#5d5876">Diese Mail kannst du in deinem Konto unter Einstellungen bei den E-Mails abstellen.</p></div>', array( 'Content-Type: text/html; charset=UTF-8' ) );
	}
	return $z;
}
add_action( 'mxip_cron', 'mxip_puls_mails' );

// ---------------------------------------------------------------------------
// Einmaliger Umbau der vorhandenen Texte (danach frei bearbeitbar). Die alten Texte liegen in der Option mxip_sicherung.
// ---------------------------------------------------------------------------
function mxip_aufraeumen( $h ) {
	$h = str_replace( '\u00fc', 'ü', (string) $h );
	$weg = function ( $re, $h ) { $x = preg_replace( $re, '', $h ); return is_string( $x ) ? $x : $h; }; // bei einem Fehler bleibt der Text, wie er ist
	$h = $weg( '/(?:<hr\b[^>]*>\s*)?<h2\b[^>]*>(?:(?!<\/h2>).)*🔒(?:(?!<\/h2>).)*<\/h2>\s*<ul\b[^>]*>.*?<\/ul>\s*/su', $h ); // „Zugang & wichtige Hinweise“
	$h = $weg( '/<li\b[^>]*>(?:(?!<\/li>).)*aktive FLUX-Übertragung \(LifeTime(?:(?!<\/li>).)*<\/li>\s*/su', $h );
	return strtr( $h, array( 'Exklusiver Zugang ausschliesslich für LifeTimer' => 'Willkommen im FLUX Infinity Portal', 'die LifeTime-Verbindung' => 'das FLUX Infinity Portal', ' für LifeTimer' => '', 'nach der Aktivierung deines Kristallanhängers' => 'nach der Aktivierung deiner FLUX-Verbindung',
		'die Infinity PortalVerbindung' => 'das FLUX Infinity Portal', 'Infinty' => 'Infinity', 'deiner Flux Infinity Portal Seite' => 'deiner FLUX Infinity Portal Seite', 'Dauer: ca. 15–20 Minuten' => 'Dauer: ca. 6 bis 15 Minuten' ) );
}
function mxip_umbau( $tabs ) { // Hauptreiter
	$neu = array();
	foreach ( array_values( $tabs ) as $t ) {
		$h = mxip_aufraeumen( $t['content'] ?? '' ); $ti = trim( (string) ( $t['title'] ?? '' ) );
		if ( 'Einführung & Zugang' === html_entity_decode( $ti ) ) {
			$t['title'] = 'Einführung';
			$plus = '<p>🔹 <strong>30 Tage mit FLUX: </strong>Dein täglicher Begleiter durch das Portal, jeden Tag ein Impuls.</p>' . "\n" . '<p>🔹 <strong>Fragen an FLUX: </strong>Jede Woche stellst du FLUX deine Fragen und bekommst persönlich Antwort.</p>' . "\n";
			if ( preg_match( '/<p\b[^>]*>🔹/u', $h, $x, PREG_OFFSET_CAPTURE ) || preg_match( '/<p\b[^>]*><strong\b[^>]*>🔹/u', $h, $x, PREG_OFFSET_CAPTURE ) ) { $h = substr_replace( $h, $plus, $x[0][1], 0 ); }
		} elseif ( false === strpos( $h, '[mx_unity_pulse' ) && 12 === count( mxip_pulse( $h ) ) && preg_match( '/^(.*?)(<h1\b(?:(?!<h1\b).)*Monatsthemen.*?)(<h1\b(?:(?!<h1\b).)*)$/su', $h, $x ) ) {
			// Der Monat kommt direkt nach der Begrüßung, die Anwendungsempfehlung darunter
			$mo = (string) preg_replace( '/^<h1\b[^>]*>.*?<\/h1>\s*/s', '', $x[2] ); $kopf = $x[1]; $rest = '';
			if ( preg_match( '/^(.*?)(<hr\b.*)$/s', $kopf, $y ) ) { $kopf = $y[1]; $rest = $y[2]; }
			$h = trim( $kopf ) . "\n\n[mx_unity_pulse]\n" . trim( $mo ) . "\n[/mx_unity_pulse]\n\n" . trim( $rest ) . "\n" . $x[3];
		} elseif ( false === strpos( $h, '[mx_lichtcodes' ) && 'Lichtcodes' === $ti && 10 === count( mxip_codes( $h ) ) ) {
			$p = strpos( $h, '<h3' ); $h = substr( $h, 0, $p ) . "[mx_lichtcodes]\n" . trim( substr( $h, $p ) ) . "\n[/mx_lichtcodes]";
		}
		$t['content'] = $h; $neu[] = $t;
		if ( 1 === count( $neu ) ) { $neu[] = array_merge( array_fill_keys( array_keys( $t ), '' ), array( 'title' => '30 Tage mit FLUX', 'content' => '[mx_infinity_weg]' ) ); }
	}
	return $neu;
}
function mxip_umbau_med( $tabs ) { // Unterreiter Meditationen: Stimme unter die Überschrift
	$id = array( 'Ursprungsfeld' => 'ursprungsfeld', 'Herzöffnung' => 'herzbefreiung', 'Herzheilungsreise' => 'herzheilungsreise' );
	foreach ( $tabs as $i => $t ) {
		$h = mxip_aufraeumen( $t['content'] ?? '' ); $k = $id[ trim( (string) ( $t['title'] ?? '' ) ) ] ?? '';
		if ( $k && false === strpos( $h, '[mx_infinity_audio' ) ) { $h = (string) preg_replace( '/^(.*?<\/h[12]>)/s', '$1' . "\n" . '[mx_infinity_audio id="' . $k . '"]' . "\n", $h, 1 ); }
		$tabs[ $i ]['content'] = $h;
	}
	return $tabs;
}
add_action( 'init', function () {
	if ( get_option( 'mxip_umbau' ) || ! get_option( 'mxfi_reiter' ) || ! ( $g = mxip_gruppe() ) ) { return; }
	$tabs = get_post_meta( $g, 'mxt_tabs', true ); if ( ! is_array( $tabs ) || ! $tabs || ! add_option( 'mxip_umbau', time(), '', 'yes' ) ) { return; }
	$u = mxip_untergruppe( $tabs ); $ut = $u ? get_post_meta( $u, 'mxt_tabs', true ) : null; $b = get_post( mxfi_bereich() );
	add_option( 'mxip_sicherung', array( 'gruppe' => $g, 'tabs' => $tabs, 'unter' => $u, 'untertabs' => $ut, 'titel' => $b->post_title, 'text' => $b->post_content, 'gruppentitel' => get_the_title( $g ) ), '', 'no' );
	foreach ( $tabs as $t ) { if ( false !== strpos( (string) ( $t['content'] ?? '' ), '[mx_infinity_weg' ) ) { return; } }
	update_post_meta( $g, 'mxt_tabs', wp_slash( mxip_umbau( $tabs ) ) );
	if ( is_array( $ut ) && $ut ) { update_post_meta( $u, 'mxt_tabs', wp_slash( mxip_umbau_med( $ut ) ) ); }
	// Direkt schreiben: Beim normalen Speichern würde WordPress für Besucher ohne Rechte Teile des Textes herausfiltern
	global $wpdb; $wpdb->update( $wpdb->posts, array( 'post_title' => 'FLUX Infinity Portal', 'post_content' => mxip_aufraeumen( $b->post_content ) ), array( 'ID' => $b->ID ) ); clean_post_cache( $b->ID );
	if ( 'LifeTime' === get_the_title( $g ) ) { $wpdb->update( $wpdb->posts, array( 'post_title' => 'FLUX Infinity Portal' ), array( 'ID' => $g ) ); clean_post_cache( $g ); }
	do_action( 'litespeed_purge_post', $b->ID );
}, 130 );
