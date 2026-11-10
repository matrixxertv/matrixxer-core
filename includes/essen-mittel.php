<?php
/**
 * Logbuch „Essen & Mittel“: Ernährung und Mittel in einem Bereich, bedient wie eine App.
 * Oben die Tagesübersicht (rechnet beim Tippen mit), darunter je Tageszeit eine Karte mit Lebensmitteln und Mitteln.
 * Jede Änderung wird von selbst gespeichert (wp_ajax_mxem_save). Feldnamen und gespeicherte Daten bleiben wie bisher
 * (ern_m, mi_z, mi_n, mi_inh), das Speichern des ganzen Tages funktioniert unverändert.
 * Gestaltung und Skript kommen über den Lader der Nährwerte (includes/naehrwerte.php).
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

// Welche Mahlzeit gehört zu welcher Tageszeit (Schlüssel aus mxtb_zeiten() => Mahlzeit-Nummer)
function mxem_mahl_zeit() { return array( 'frueh' => 0, 'mittag' => 1, 'abendbrot' => 2 ); }
function mxem_symbole() { return array( 'vorfrueh' => '🌄', 'frueh' => '🌅', 'zw1' => '☕', 'mittag' => '☀️', 'zw2' => '🍎', 'abendbrot' => '🌇', 'abends' => '🌙', 'nacht' => '😴' ); }
function mxem_zahl( $v ) { $v = round( (float) $v, 2 ); return rtrim( rtrim( number_format( $v, 2, ',', '' ), '0' ), ',' ); }

// Eine Mahlzeit: Lebensmittel mit Menge, darunter zugeklappt Stichworte, Reaktion und eigene Nährwerte
function mxem_meal( $j, $k, $x, $tags, $rl, $weg = false ) {
	$x += array( 'tx' => '', 't' => array(), 'r' => array(), 'kc' => '', 'kh' => '', 'ep' => '', 'fe' => '', 'z' => '' );
	$p = 'ml[' . $j . ']';
	$z = in_array( $x['z'], array( 'morgen', 'mittag', 'abend' ), true ) ? $x['z'] : '';

	return '<div class="mxem-ml">' . ( $weg ? '<button type="button" class="mxem-mlx" aria-label="Snack entfernen">×</button>' : '' )
		. '<input type="hidden" name="' . esc_attr( $p ) . '[k]" value="' . (int) $k . '"><input type="hidden" name="' . esc_attr( $p ) . '[z]" value="' . esc_attr( $z ) . '">'
		. mxlm_block_html( $p, $x, mxlm_vorlagen() )
		. '<details class="mxem-mehr"><summary>Stichworte, Reaktion, eigene Werte</summary>'
		. '<p class="mxem-ml-t">Stichworte</p>' . mxtb_chips_html( $p . '[t]', $tags, $x['t'] ) . mxtb_anderes_html( $p . '[an]' )
		. '<p class="mxem-ml-t">Wie hat mein Körper reagiert?</p>' . mxtb_dd_html( $p . '[r]', $rl, $x['r'], $p . '[ran]', 'ern_reakt' )
		. '<p class="mxem-ml-t">Nährwerte selbst eintragen</p><div class="mxtb-nw">' . mxtb_num_feld( $p . '[kc]', 'kcal', $x['kc'], '' ) . mxtb_num_feld( $p . '[kh]', 'Kohlenhydrate (g)', $x['kh'], '' )
		. mxtb_num_feld( $p . '[ep]', 'Eiweiß (g)', $x['ep'], '' ) . mxtb_num_feld( $p . '[fe]', 'Fett (g)', $x['fe'], '' ) . '</div></details></div>';
}

// Ein Mittel als Knopf: antippen = genommen, dann mit Minus und Plus die Anzahl
function mxem_pille( $zk, $i, $n, $v, $hat ) {
	$on = $v > 0;
	$dis = $on ? '' : ' disabled';
	$b = 'mzn[' . $zk . '][' . $i . ']';

	return '<span class="mxem-p' . ( $on ? ' on' : '' ) . ( $hat ? ' hat' : '' ) . '" data-n="' . esc_attr( $n ) . '" data-v="' . esc_attr( (string) ( $on ? $v : 0 ) ) . '">'
		. '<button type="button" class="mxem-pn">' . esc_html( $n ) . '</button><button type="button" class="mxem-pm" aria-label="Eins weniger">−</button><b class="mxem-pv">' . esc_html( mxem_zahl( $on ? $v : 1 ) )
		. '</b><button type="button" class="mxem-pp" aria-label="Eins mehr">＋</button>'
		. '<input type="hidden" name="mz[' . esc_attr( $zk ) . '][]" value="' . esc_attr( $n ) . '"' . $dis . '><input type="hidden" name="' . esc_attr( $b ) . '[n]" value="' . esc_attr( $n ) . '"' . $dis
		. '><input type="hidden" name="' . esc_attr( $b ) . '[v]" value="' . esc_attr( (string) ( $on ? $v : 1 ) ) . '"' . $dis . '></span>';
}
function mxem_mittel( $zk, $f, $s ) {
	$sel = isset( $f['mi_z'][ $zk ] ) && is_array( $f['mi_z'][ $zk ] ) ? $f['mi_z'][ $zk ] : array();
	$liste = array_values( array_unique( array_filter( array_map( 'strval', array_merge( mxtb_mittel_liste( $zk, $s ), $sel ) ), 'strlen' ) ) );
	$inh = isset( $s['mi_inh'] ) && is_array( $s['mi_inh'] ) ? $s['mi_inh'] : array();
	$h = '';
	foreach ( $liste as $i => $n ) {
		$v = in_array( $n, $sel, true ) ? (float) ( $f['mi_n'][ $zk ][ $n ] ?? 1 ) : 0;
		$h .= mxem_pille( $zk, $i, $n, $v, ! empty( $inh[ $n ] ) );
	}

	return '<div class="mxem-mi" data-k="' . esc_attr( $zk ) . '"><div class="mxem-mh"><b>💊 Mittel</b>' . ( $liste ? '<button type="button" class="mxem-all">alle</button>' : '' ) . '</div><div class="mxem-pl">' . $h
		. '<button type="button" class="mxem-neu">＋ Neu</button></div><p class="mxem-hi" hidden>● Namen antippen und einmal eintragen, was in einer Kapsel steckt.</p><input type="hidden" class="mxem-an" name="mz_an[' . esc_attr( $zk ) . ']" value=""></div>';
}

// Der ganze Bereich
function mxem_html( $f, $s, $d ) {
	$ern = mxtb_ein( 'ernaehrung', $s );
	$mit = mxtb_ein( 'mittel', $s ) && ! empty( $s['mz'] );
	$def = mxtb_bausteine()['ernaehrung'][3];
	$tags = mxtb_liste( 'ern_tags', $def['ern_tags'][2], $s );
	$rl = mxtb_liste( 'ern_reakt', $def['ern_reakt'][2] );
	$nach = array();
	foreach ( (array) ( $f['ern_m'] ?? array() ) as $i => $z ) {
		if ( ! is_array( $z ) ) { continue; }
		$nach[ max( 0, min( 3, isset( $z['k'] ) ? (int) $z['k'] : (int) $i ) ) ][] = $z;
	}
	$st = mxlm_stoffe();
	$o = mxlm_kopf_html() . '<div class="mxem" data-d="' . esc_attr( $d ) . '">';
	if ( $ern ) {
		$o .= '<div class="mxem-top"><div class="mxem-ring" data-b="' . esc_attr( (string) $st['en'][2] ) . '"><svg viewBox="0 0 120 120" aria-hidden="true"><circle class="bg" cx="60" cy="60" r="52"/><circle class="fg" cx="60" cy="60" r="52" stroke-dasharray="326.7" stroke-dashoffset="326.7"/></svg>'
			. '<div><b class="mxem-kc">0</b><small>von ' . esc_html( number_format( (float) $st['en'][2], 0, ',', '.' ) ) . ' kcal</small></div></div><div class="mxem-mk">';
		foreach ( array( 'pr' => 'Eiweiß', 'kh' => 'Kohlenhydrate', 'ft' => 'Fett' ) as $k => $l ) {
			$o .= '<div data-k="' . $k . '" data-b="' . esc_attr( (string) $st[ $k ][2] ) . '"><span>' . esc_html( $l ) . '</span><b>0 g</b><i><u></u></i></div>';
		}
		$o .= '<span class="mxem-st" aria-live="polite">Speichert von selbst</span></div></div>';
	} else {
		$o .= '<p class="mxem-st mxem-st2" aria-live="polite">Speichert von selbst</p>';
	}
	$j = 0;
	$sym = mxem_symbole();
	$mzk = mxem_mahl_zeit();
	foreach ( mxtb_zeiten() as $zk => $nm ) {
		$hm = $ern && isset( $mzk[ $zk ] );
		$hi = $mit && in_array( $zk, (array) $s['mz'], true );
		if ( ! $hm && ! $hi ) { continue; }
		$b = '';
		if ( $hm ) {
			foreach ( ( ! empty( $nach[ $mzk[ $zk ] ] ) ? $nach[ $mzk[ $zk ] ] : array( array() ) ) as $z ) { $b .= mxem_meal( $j++, $mzk[ $zk ], $z, $tags, $rl ); }
		}
		if ( $hi ) { $b .= mxem_mittel( $zk, $f, $s ); }
		$o .= '<div class="mxem-c" data-zk="' . esc_attr( $zk ) . '"><div class="mxem-ch"><span class="ic">' . ( $sym[ $zk ] ?? '🍽️' ) . '</span><b>' . esc_html( $nm ) . '</b><small class="mxem-cs"></small></div>' . $b . '</div>';
	}
	if ( $ern ) {
		$b = '';
		foreach ( (array) ( $nach[3] ?? array() ) as $z ) { $b .= mxem_meal( $j++, 3, $z, $tags, $rl, true ); }
		$o .= '<div class="mxem-c" data-zk="snack"><div class="mxem-ch"><span class="ic">🍪</span><b>Snacks</b><small class="mxem-cs"></small></div><div class="mxem-snl">' . $b . '</div>'
			. '<template class="mxem-snt">' . mxem_meal( '__J__', 3, array(), $tags, $rl, true ) . '</template><button type="button" class="mxem-sn">＋ Snack</button></div>';
		$o .= mxlm_tag_details( $d );
	}
	$o .= '<div class="mxem-sh mxlm-inh" hidden><div class="mxem-shb" role="dialog" aria-modal="true"><div class="mxem-sht"><b class="mxem-shn"></b><button type="button" class="mxem-shx" aria-label="Schließen">×</button></div>'
		. '<p class="mxk-small">Was steckt in <b>einer</b> Kapsel, Tablette oder Portion? Steht auf dem Etikett. Einmal eintragen, dann zählt das Mittel bei den Nährwerten mit. Vitamin D: 1 µg = 40 IE.</p>'
		. '<input type="hidden" class="mxlm-im" value=""><div class="mxlm-ir"></div><p class="mxk-small mxlm-imsg"></p>'
		. '<div class="mxem-shk"><button type="button" class="mxem-b2 mxlm-iadd">＋ Stoff</button><button type="button" class="mxem-b1 mxlm-isave">Speichern</button></div>'
		. '<button type="button" class="mxem-aus">Heute nicht genommen</button></div></div>';

	return $o . '</div>';
}

function mxem_css() {
	return <<<'HTML'
<style>
.mxtb .mxem{margin:4px 0 0}
.mxtb .mxem-top{display:grid;grid-template-columns:108px minmax(0,1fr);gap:14px;align-items:center;padding:14px;border-radius:22px;background:linear-gradient(135deg,#241457,#5b34d1);color:#fff;box-shadow:0 6px 18px rgba(36,20,87,.28);margin:0 0 14px}
.mxtb .mxem-ring{position:relative;width:108px;height:108px}
.mxtb .mxem-ring svg{display:block;width:108px;height:108px;transform:rotate(-90deg)}
.mxtb .mxem-ring circle{fill:none;stroke-width:10}
.mxtb .mxem-ring .bg{stroke:rgba(255,255,255,.18)}
.mxtb .mxem-ring .fg{stroke:#e0b040;stroke-linecap:round;transition:stroke-dashoffset .35s}
.mxtb .mxem-ring>div{position:absolute;left:0;top:0;right:0;bottom:0;display:flex;flex-direction:column;align-items:center;justify-content:center;line-height:1.15}
.mxtb .mxem-kc{font-size:25px;font-weight:800;color:#fff}
.mxtb .mxem-ring small{font-size:10.5px;color:#fff;opacity:.85}
.mxtb .mxem-mk>div{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:3px 8px;font-size:13px;margin:0 0 8px;color:#fff}
.mxtb .mxem-mk>div b{font-weight:800;color:#fff;white-space:nowrap}.mxtb .mxem-mk>div b em{font-style:normal;font-weight:400;opacity:.85}.mxtb .mxem-mk>div span{min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.mxtb .mxem-mk i{grid-column:1/3;height:7px;border-radius:99px;background:rgba(255,255,255,.2);overflow:hidden;display:block}
.mxtb .mxem-mk u{display:block;height:100%;width:0;border-radius:99px;background:#e0b040;transition:width .35s;text-decoration:none}
.mxtb .mxem-st{display:block;text-align:right;font-size:11.5px;color:#fff;opacity:.85}
.mxtb .mxem-st2{color:#5b34d1;opacity:1;margin:0 0 8px}
.mxtb .mxem-c{position:relative;background:#fff;border:1px solid #e6defc;border-radius:20px;padding:12px;margin:0 0 12px;box-shadow:0 2px 10px rgba(60,30,140,.08)}
.mxtb .mxem-ch{display:flex;align-items:center;gap:10px;margin:0 0 10px}
.mxtb .mxem-ch .ic{flex:0 0 40px;height:40px;border-radius:14px;background:#f1ebff;display:flex;align-items:center;justify-content:center;font-size:21px;line-height:1}
.mxtb .mxem-ch>b{flex:1 1 auto;min-width:0;font-size:17px;color:#241457}
.mxtb .mxem-cs{font-size:12.5px;font-weight:700;color:#5b34d1;white-space:nowrap}
.mxtb .mxem-ml{position:relative}
.mxtb .mxem-snl .mxem-ml{padding:0 0 10px;margin:0 0 10px;border-bottom:1px dashed #e3ddf7}
.mxtb .mxem-snl .mxem-ml .mxlm-in{margin-right:44px}
.mxtb .mxem-mlx{position:absolute;right:0;top:6px;width:36px;height:36px;border-radius:50%!important;border:0!important;background:#f3eefe!important;color:#4b2fd0!important;font-size:20px;line-height:1;padding:0!important;cursor:pointer;box-shadow:none!important}
.mxtb .mxem .mxlm{margin:0}
.mxtb .mxem .mxlm-in{max-width:none;grid-template-columns:minmax(0,1fr) 48px}
.mxtb .mxem .mxlm-in input{border-radius:99px!important;background:#f6f3ff!important;border:1px solid #e3ddf7!important;padding:0 16px!important;min-height:48px;box-shadow:none!important}
.mxtb .mxem .mxlm-add{width:48px;height:48px;border-radius:50%!important;padding:0!important;background:linear-gradient(135deg,#7c4dff,#4b2fd0)!important;color:#fff!important;border:0!important}
.mxtb .mxem .mxlm-sum{font-size:13px;margin:0 0 8px}
.mxtb .mxem .mxlm-vl{max-width:none;margin:0 0 4px;grid-template-columns:1fr}
.mxtb .mxem .mxlm-vl select,.mxtb .mxem .mxlm-vl button{min-height:40px;font-size:13px;border-radius:99px!important;padding:0 12px!important}
.mxtb details.mxem-mehr{margin:6px 0 0;border:0;background:none;padding:0}
.mxtb details.mxem-mehr>summary{cursor:pointer;font-size:13px;font-weight:700;color:#5b34d1;padding:6px 0;list-style:none}
.mxtb details.mxem-mehr>summary::-webkit-details-marker{display:none}
.mxtb details.mxem-mehr>summary::before{content:"＋ "}
.mxtb details.mxem-mehr[open]>summary::before{content:"− "}
.mxtb .mxem-ml-t{margin:10px 0 6px;font-size:13.5px;font-weight:700;color:#241457}
.mxtb .mxem-mi{margin:0}
.mxtb .mxem-ml+.mxem-mi{margin-top:10px;padding-top:10px;border-top:1px dashed #e3ddf7}
.mxtb .mxem-mh{display:flex;justify-content:space-between;align-items:center;margin:0 0 8px}
.mxtb .mxem-mh b{font-size:14px;color:#241457}
.mxtb .mxem-all,.mxtb .mxem-neu,.mxtb .mxem-sn,.mxtb .mxem-b2{border:1.5px solid #cfc2fb!important;background:#fff!important;color:#4b2fd0!important;border-radius:99px!important;font-weight:700;cursor:pointer;box-shadow:none!important}
.mxtb .mxem-all{padding:0 14px!important;font-size:13px;min-height:32px}
.mxtb .mxem-neu{padding:0 14px!important;font-size:14px;min-height:42px;border-style:dashed!important}
.mxtb .mxem-sn{display:block;width:100%;min-height:46px;font-size:15px;padding:0!important}
.mxtb .mxem-pl{display:flex;flex-wrap:wrap;gap:8px;align-items:center}
.mxtb .mxem-p{display:inline-flex;align-items:center;border:1.5px solid #cfc2fb;border-radius:99px;background:#fff;min-height:42px;max-width:100%;box-sizing:border-box}
.mxtb .mxem-p button{border:0!important;background:none!important;font-family:inherit;cursor:pointer;color:#3a2594!important;padding:0!important;margin:0!important;box-shadow:none!important;min-width:0;line-height:1.2}
.mxtb .mxem-p .mxem-pn{padding:0 14px!important;font-weight:700;font-size:14.5px;min-height:40px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.mxtb .mxem-pm,.mxtb .mxem-pp,.mxtb .mxem-pv{display:none}
.mxtb .mxem-p.on{background:linear-gradient(135deg,#6c43e6,#4b2fd0);border-color:transparent}
.mxtb .mxem-p.on button{color:#fff!important}
.mxtb .mxem-p.on .mxem-pn{padding:0 8px 0 14px!important}
.mxtb .mxem-p.on .mxem-pm,.mxtb .mxem-p.on .mxem-pp{display:inline-flex;flex:0 0 32px;width:32px;height:32px;border-radius:50%!important;background:rgba(255,255,255,.22)!important;align-items:center;justify-content:center;font-size:18px;font-weight:700}
.mxtb .mxem-p.on .mxem-pv{display:inline-block;min-width:24px;text-align:center;color:#fff;font-weight:800;font-size:15px}
.mxtb .mxem-p.on .mxem-pp{margin-right:4px!important}
.mxtb .mxem-p.on.kann:not(.hat) .mxem-pn::after{content:"";display:inline-block;width:7px;height:7px;border-radius:50%;background:#f0c24a;margin-left:6px;vertical-align:middle}
.mxtb .mxem-hi{margin:8px 0 0;font-size:12px;color:#8a6a12}
.mxtb .mxem-ni{min-height:42px;border-radius:99px!important;border:1.5px solid #7c4dff!important;padding:0 14px!important;font-size:15px;width:170px;max-width:100%;box-sizing:border-box}
.mxtb .mxem details.mxlm-tag{margin-top:4px}
.mxtb .mxem-sh{position:fixed;left:0;top:0;right:0;bottom:0;z-index:999999;background:rgba(20,12,50,.55);display:flex;align-items:flex-end;justify-content:center}
.mxtb .mxem-sh[hidden]{display:none}
.mxtb .mxem-shb{width:100%;max-width:520px;box-sizing:border-box;background:#fff;border-radius:22px 22px 0 0;padding:16px 16px 22px;max-height:86vh;overflow:auto;box-shadow:0 -8px 30px rgba(0,0,0,.25);color:#14112b}
.mxtb .mxem-sht{display:flex;align-items:center;justify-content:space-between;gap:10px;margin:0 0 6px}
.mxtb .mxem-shn{font-size:19px;color:#241457}
.mxtb .mxem-shx{width:38px;height:38px;border-radius:50%!important;border:0!important;background:#f3eefe!important;color:#4b2fd0!important;font-size:22px;line-height:1;padding:0!important;cursor:pointer;box-shadow:none!important}
.mxtb .mxem-shk{display:grid;grid-template-columns:1fr 1.4fr;gap:8px;margin:10px 0 0}
.mxtb .mxem-b1,.mxtb .mxem-b2{min-height:48px;font-size:16px;padding:0 12px!important}
.mxtb .mxem-b1{border:0!important;border-radius:99px!important;background:linear-gradient(135deg,#7c4dff,#4b2fd0)!important;color:#fff!important;font-weight:800;cursor:pointer;box-shadow:none!important}
.mxtb .mxem-aus{display:block;width:100%;margin:10px 0 0!important;min-height:40px;border:0!important;background:none!important;color:#6b6786!important;font-size:14px;text-decoration:underline;cursor:pointer;box-shadow:none!important;padding:0!important}
.mxtb .mxem-sh .mxlm-imsg:empty{display:none}
@media (min-width:700px){.mxtb .mxem-sh{align-items:center}.mxtb .mxem-shb{border-radius:22px}.mxtb .mxem-top{grid-template-columns:120px minmax(0,1fr);padding:18px 22px;gap:22px}.mxtb .mxem-mk{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:0 18px}.mxtb .mxem-mk .mxem-st{grid-column:1/4}.mxtb .mxem-c{padding:16px}}
</style>
HTML;
}

// Skript: läuft im selben Rahmen wie das Skript der Nährwerte (nutzt dessen Daten und Helfer DB, INH, ST, C, esc, gramm, upd, irow, rat)
function mxem_js_inner() {
	return <<<'HTML'
var emT=null,emB=false,emA=false,emN=0,emP=null;
function emW(){return document.querySelector(".mxem")}
function emF(v){return String(Math.round(v*100)/100).replace(".",",")}
function emZ(v){return Math.round(v).toLocaleString("de-DE")}
function emSt(t){var w=emW();if(w)w.querySelectorAll(".mxem-st").forEach(function(e){e.textContent=t})}
function emTag(){var w=emW();if(!w)return;var s=[0,0,0,0];
w.querySelectorAll(".mxem-c").forEach(function(c){var kc=0,nm=0,hi=false;
c.querySelectorAll(".mxem-ml").forEach(function(ml){var rows=ml.querySelectorAll(".mxlm-r");
if(rows.length){rows.forEach(function(r){var id=r.getAttribute("data-id"),gs=r.querySelector(".mxlm-gr"),g=gramm(id,r.querySelector("input[type=number]").value,r.querySelector("select").value,gs&&!gs.disabled?gs.value:"");if(id&&DB[id]&&g>0){var v=DB[id][4],i;for(i=0;i<4;i++)s[i]+=(v[i]||0)*g/100;kc+=(v[0]||0)*g/100}})}
else{[["kc",0],["ep",1],["fe",2],["kh",3]].forEach(function(a){var e=ml.querySelector("input[name$=\"["+a[0]+"]\"]"),v=e?parseFloat(String(e.value).replace(",",".")):0;if(v>0){s[a[1]]+=v;if(!a[1])kc+=v}})}});
c.querySelectorAll(".mxem-p").forEach(function(p){var n=p.getAttribute("data-n"),w1=INH[n];p.classList.toggle("hat",!!w1);p.classList.toggle("kann",rat(n).length>0);if(!p.classList.contains("on"))return;nm++;if(!w1&&p.classList.contains("kann"))hi=true;if(w1&&w1.pr)s[1]+=w1.pr*(parseFloat(p.getAttribute("data-v"))||1)});
var cs=c.querySelector(".mxem-cs"),t=[],h=c.querySelector(".mxem-hi");if(kc>0)t.push(emZ(kc)+" kcal");if(nm)t.push(nm+" Mittel");if(cs)cs.textContent=t.join(" · ");if(h)h.hidden=!hi});
var rg=w.querySelector(".mxem-ring");if(!rg)return;var b=parseFloat(rg.getAttribute("data-b"))||2000,q=Math.min(1,s[0]/b);rg.querySelector(".fg").setAttribute("stroke-dashoffset",(326.7*(1-q)).toFixed(1));w.querySelector(".mxem-kc").textContent=emZ(s[0]);
w.querySelectorAll(".mxem-mk>div[data-k]").forEach(function(d){var k=d.getAttribute("data-k"),v=k==="pr"?s[1]:(k==="ft"?s[2]:s[3]),bd=parseFloat(d.getAttribute("data-b"))||0;d.querySelector("b").innerHTML=emZ(v)+" g"+(bd?"<em> · "+Math.round(100*v/bd)+" %</em>":"");d.querySelector("u").style.width=(bd?Math.min(100,100*v/bd):0)+"%"})}
function emPlan(){if(!emW())return;emSt("Speichert …");clearTimeout(emT);emT=setTimeout(emSave,700)}
function emSave(){var w=emW();if(!w)return;if(emB){emA=true;return}emB=true;var fd=new FormData(),fm=w.closest("form"),di=fm?fm.querySelector("input[name=d]"):null;
w.querySelectorAll("input[name],select[name],textarea[name]").forEach(function(e){if(e.disabled)return;if((e.type==="checkbox"||e.type==="radio")&&!e.checked)return;fd.append(e.name,e.value)});
fd.append("action","mxem_save");fd.append("d",di&&di.value?di.value:w.getAttribute("data-d"));fd.append("_ajax_nonce",C.n);
var fin=function(ok,d){emB=false;emSt(ok?"✓ Gespeichert":"⚠ Nicht gespeichert, bitte unten auf Speichern tippen");if(ok){w.querySelectorAll(".mxem-an").forEach(function(a){a.value=""});var tb=w.querySelector(".mxlm-tag");if(tb&&tb.open&&d&&d.html)tb.querySelector(".mxlm-tb").innerHTML=d.html}if(emA){emA=false;emSave()}};
fetch(C.u,{method:"POST",body:fd,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){fin(!!(j&&j.success),j?j.data:null)}).catch(function(){fin(false)})}
function emSet(p,v){v=Math.max(0,Math.min(50,v));p.setAttribute("data-v",v);p.classList.toggle("on",v>0);p.querySelector(".mxem-pv").textContent=emF(v||1);p.querySelectorAll("input").forEach(function(i){i.disabled=!(v>0)});var h=p.querySelector("input[name$=\"[v]\"]");if(h)h.value=v||1}
function emPill(zk,n){var i="x"+(emN++),b="mzn["+zk+"]["+i+"]";return "<span class=\"mxem-p on\" data-n=\""+esc(n)+"\" data-v=\"1\"><button type=\"button\" class=\"mxem-pn\">"+esc(n)+"</button><button type=\"button\" class=\"mxem-pm\" aria-label=\"Eins weniger\">−</button><b class=\"mxem-pv\">1</b><button type=\"button\" class=\"mxem-pp\" aria-label=\"Eins mehr\">＋</button><input type=\"hidden\" name=\"mz["+zk+"][]\" value=\""+esc(n)+"\"><input type=\"hidden\" name=\""+b+"[n]\" value=\""+esc(n)+"\"><input type=\"hidden\" name=\""+b+"[v]\" value=\"1\"></span>"}
function emNeu(inp){if(!inp||!inp.parentNode)return;var n=inp.value.replace(/[,;\n]/g," ").trim().slice(0,40),mi=inp.closest(".mxem-mi"),bt=mi.querySelector(".mxem-neu");inp.parentNode.removeChild(inp);bt.hidden=false;if(!n)return;var da=null;mi.querySelectorAll(".mxem-p").forEach(function(p){if(p.getAttribute("data-n").toLowerCase()===n.toLowerCase())da=p});
if(da){if(!da.classList.contains("on"))emSet(da,1)}else{bt.insertAdjacentHTML("beforebegin",emPill(mi.getAttribute("data-k"),n));var a=mi.querySelector(".mxem-an");a.value=(a.value?a.value+",":"")+n}emTag();emPlan()}
function emSheet(p){var w=emW(),sh=w.querySelector(".mxem-sh"),n=p.getAttribute("data-n"),d=INH[n]||{},k,h="";emP=p;for(k in d)h+=irow(k,d[k]);if(!h)rat(n).forEach(function(x){h+=irow(x,"")});
sh.querySelector(".mxem-shn").textContent=n;sh.querySelector(".mxlm-im").value=n;sh.querySelector(".mxlm-ir").innerHTML=h;sh.querySelector(".mxlm-imsg").textContent=h?"":"Für dieses Mittel ist kein Stoff bekannt. Mit ＋ Stoff fügst du einen hinzu.";sh.hidden=false;var fi=sh.querySelector(".mxlm-ir input");if(fi&&!fi.value)setTimeout(function(){fi.focus()},60)}
function emZu(){var w=emW();if(w)w.querySelector(".mxem-sh").hidden=true;emP=null}
function emInh(){emZu();emTag();emPlan()}
document.addEventListener("click",function(e){var t=e.target;if(!t.closest)return;var sb=t.closest(".mxlm-s");
if(sb){e.preventDefault();var r=sb.closest(".mxlm-r"),inp=r.querySelector("input[type=number]"),ee=r.querySelector("select").value,st=(ee==="g"||ee==="ml")?10:0.5,v=parseFloat(String(inp.value).replace(",","."))||0,nv=Math.round((v+(sb.getAttribute("data-s")==="-"?-st:st))*100)/100;if(nv>0){inp.value=nv;var bx=r.closest(".mxlm");if(bx)upd(bx);emTag();emPlan()}return}
var w=t.closest(".mxem");if(!w)return;var p=t.closest(".mxem-p");
if(t.closest(".mxem-sh")){if(t.classList.contains("mxem-sh")||t.closest(".mxem-shx")){emZu()}else if(t.closest(".mxem-aus")){if(emP)emSet(emP,0);emZu();emTag();emPlan()}return}
if(p){e.preventDefault();var v2=parseFloat(p.getAttribute("data-v"))||0;if(t.closest(".mxem-pm"))emSet(p,v2-1);else if(t.closest(".mxem-pp"))emSet(p,v2+1);else if(v2>0){emSheet(p);return}else emSet(p,1);emTag();emPlan();return}
if(t.closest(".mxem-all")){var ps=t.closest(".mxem-mi").querySelectorAll(".mxem-p"),alle=true;ps.forEach(function(x){if(!x.classList.contains("on"))alle=false});ps.forEach(function(x){if(alle)emSet(x,0);else if(!x.classList.contains("on"))emSet(x,1)});emTag();emPlan();return}
if(t.closest(".mxem-neu")){var bt=t.closest(".mxem-neu");bt.insertAdjacentHTML("beforebegin","<input type=\"text\" class=\"mxem-ni\" maxlength=\"40\" placeholder=\"Name des Mittels\" aria-label=\"Name des Mittels\">");bt.hidden=true;bt.previousElementSibling.focus();return}
if(t.closest(".mxem-sn")){var c=t.closest(".mxem-c"),tp=c.querySelector(".mxem-snt"),d=document.createElement("div");d.innerHTML=tp.innerHTML.replace(/__J__/g,"s"+(emN++));var el=d.firstElementChild;c.querySelector(".mxem-snl").appendChild(el);var i2=el.querySelector(".mxlm-n");if(i2)i2.focus();return}
if(t.closest(".mxem-mlx")){var ml=t.closest(".mxem-ml");ml.parentNode.removeChild(ml);emTag();emPlan();return}
if(t.closest(".mxlm-x")||t.closest(".mxlm-add")){setTimeout(function(){emTag();emPlan()},30)}});
document.addEventListener("keydown",function(e){var t=e.target;if(e.key!=="Enter"||!t.closest)return;if(t.classList.contains("mxem-ni")){e.preventDefault();emNeu(t)}else if(t.closest(".mxem-sh")){e.preventDefault();var b=t.closest(".mxem-sh").querySelector(".mxlm-isave");if(b)b.click()}else if(t.closest(".mxem")&&t.tagName==="INPUT"&&t.type==="number"){e.preventDefault();t.blur()}});
document.addEventListener("focusout",function(e){var t=e.target;if(t.classList&&t.classList.contains("mxem-ni"))setTimeout(function(){emNeu(t)},120)});
function emCh(e){var t=e.target;if(!t.closest||!t.closest(".mxem")||t.closest(".mxem-sh")||t.classList.contains("mxem-ni")||t.classList.contains("mxlm-n")||t.classList.contains("mxlm-vs"))return;emTag();emPlan()}
document.addEventListener("input",emCh);document.addEventListener("change",emCh);
function emInit(){var w=emW();if(!w||w.getAttribute("data-i"))return;w.setAttribute("data-i","1");emTag();if(window.MutationObserver){new MutationObserver(function(ms){var a=false;ms.forEach(function(m){if(m.target.classList&&m.target.classList.contains("mxlm-l"))a=true});if(a){emTag();emPlan()}}).observe(w,{childList:true,subtree:true})}}
emInit();document.addEventListener("DOMContentLoaded",emInit);setTimeout(emInit,800);
HTML;
}

if ( function_exists( 'add_action' ) ) {
	// Selbsttätiges Speichern: nur Mahlzeiten und Mittel des Tages, alles andere im Eintrag bleibt unberührt
	add_action( 'wp_ajax_mxem_save', function () {
		check_ajax_referer( 'mxlm' );
		if ( ! is_user_logged_in() || ! function_exists( 'mxtb_save_ern' ) ) { wp_send_json_error( 'Kein Zugriff.' ); }
		wp_send_json_success( array( 'html' => mxem_speichern() ) );
	} );
}
// Mahlzeiten und Mittel des Tages aus $_POST übernehmen. Rückgabe: Tabelle „Nährwerte des Tages“
function mxem_speichern() {
	$s = mxtb_set();
	$d = mxtb_datum( $_POST['d'] ?? '' );
	$fe = mxtb_felder( $s );
	$e = mxtb_eintraege();
	$neu = ! isset( $e[ $d ] ) || ! is_array( $e[ $d ] );
	$x = $neu ? array( 'st' => 0, 'en' => 0, 'tx' => '', 'f' => array(), 'ts' => current_time( 'timestamp' ), 'txl' => array() ) : $e[ $d ];
	if ( ! isset( $x['f'] ) || ! is_array( $x['f'] ) ) { $x['f'] = array(); }
	$x_alt = isset( $x['f']['mi_z'] ) && is_array( $x['f']['mi_z'] ) ? $x['f']['mi_z'] : array();
	if ( mxtb_ein( 'ernaehrung', $s ) ) { unset( $x['f']['ern_m'], $x['f']['ern_tags'], $x['f']['ern_reakt'], $x['f']['ern_anz'], $x['f']['ern_snack'] ); }
	if ( mxtb_ein( 'mittel', $s ) && ! empty( $s['mz'] ) ) { unset( $x['f']['mi_z'], $x['f']['mi_tags'], $x['f']['mi_n'] ); }
	mxtb_save_ern( $x, $s, $fe );
	mxtb_save_mittel( $x, $s, $x_alt );
	mxtb_set_save( $s );
	if ( ! $neu || $x['f'] ) {
		$e[ $d ] = $x;
		mxtb_eintraege_save( $e );
	}

	return mxlm_tag_html( $x['f'], $s );
}
