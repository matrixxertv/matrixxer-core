<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
/**
 * Dissoziation: der geführte Kurs mit Cognitus (1.712.0). Liegt unter der Kachel Dissoziation im Mentor Portal.
 * Eigener Weg (9 Stufen, Runden mit Praxis-Tagen), unabhängig vom Videokurs. Das Wissen aus dem Videokurs und aus Matrixxer AI Mind kennt Cognitus nur als Hintergrund.
 * Vorerst nur für die Leitung sichtbar (öffnet für alle nach Freigabe).
 */
function mxdz_ok() { return function_exists( 'mxcg_ok' ) ? mxcg_ok() : ( is_user_logged_in() && current_user_can( 'manage_options' ) ); }
function mxdz_stufen() {
	return array(
		1 => array( 'Erden und Zurückkommen', 'Bevor du dich löst, lernst du den Weg zurück. Die Erdung ist dein Anker: Sie macht jedes Lösen sicher und gehört an das Ende jeder Übung.', 'Spür deine Füße am Boden, deinen Sitz und deine Hände. Nenne laut fünf Dinge, die du siehst. Beende jede Übung so: Füße spüren, Hände bewegen, tief ausatmen, Datum und Ort laut sagen. Drei Mal am Tag kurz.', 'Bevor wir etwas lösen, zeig mir, wie du dich zurückholst. Was spürst du gerade in deinen Füßen und in deinen Händen?' ),
		2 => array( 'Dich selbst von außen sehen', 'Der erste Zugang ist die Selbstbeobachtung. Wer sich von außen betrachtet, bringt den Gedankenfluss ins Stocken. Der Beobachter in dir ist das Ziel der Dissoziation.', 'Beobachte dich heute in einem Gespräch: wie du sitzt, wie du klingst, was du antwortest, als würdest du dich von außen sehen. Bemerke den Moment, in dem der Gedankenfluss kurz stockt.', 'Wo hast du dich heute dabei erwischt, wie du ganz im Gedankenstrom warst? Und wer hat das bemerkt?' ),
		3 => array( 'Gedanken unterbrechen', 'Das Denken kostet die meiste Energie. Du lernst, es zu unterbrechen, bevor es sich fortsetzt. Kein Satz wird mehr zu Ende gedacht.', 'Sag bei jedem Gedanken innerlich STOP und denk den Satz nicht zu Ende. Taucht etwas Wichtiges auf, sag dir: „Darüber denke ich in zehn Minuten nach, nicht jetzt.“ Übe es überall, beim Gehen, Warten, Einkaufen.', 'Welche Gedanken kommen am hartnäckigsten zurück, wenn du STOP sagst? Und was tun sie dann?' ),
		4 => array( 'Die reine Zeit', 'Nur die reine Zeit zählt: kein Wort, kein inneres Bild. Ein einziges Wort, und die Uhr beginnt neu. Jede Minute füllt deinen Vorrat an Dissoziationsenergie wie Tropfen ein Glas und erleichtert den nächsten Versuch.', 'Stell einen Timer auf eine Minute. Sitz still und denk kein einziges Wort und kein Bild. Bei jedem Wort beginnst du von vorn. Später drei Minuten. Schon ein bis drei Minuten reine Zeit sind ein Erfolg.', 'Wie viele Sekunden hast du heute am Stück geschafft, und was hat die Uhr jedes Mal zurückgesetzt?' ),
		5 => array( 'Dissoziatives Blinzeln', 'Eine Technik mit zwei Phasen, die das Denken systematisch ausbremst. Das Wegblinzeln eines Gedankens kannst du später überall einsetzen.', 'Augen schließen, Hände gefaltet auf der Brust. Phase 1 (3 Minuten): jeden Gedanken und jedes Bild sofort wegblinzeln. Phase 2 (3 Minuten): nicht mehr eingreifen, der Ruhe nachspüren. Abwechseln, insgesamt etwa 20 Minuten.', 'Was spürst du in Phase 2, wenn du nicht mehr eingreifst? Wie unterscheidet sich die Ruhe von normaler Entspannung?' ),
		6 => array( 'Die ersten Zeichen und die Tarnungen', 'Wenn es wirkt, melden sich Zeichen: Verlangsamung, Druck im Hinterkopf, leichte Vibration, ein Gefühl von Bedrohung. Der Verstand tarnt sich mit Müdigkeit, Ablenkung und Aufschieben. Wer das erkennt, bleibt dran.', 'Führ in deinen Übungen ein kleines Protokoll: Welche Zeichen kamen? Welche Tarnung hat dich herausgeholt (müde, abgelenkt, „später“, Angst)? Bei Unruhe oder Bedrohungsgefühl bleib kurz da, atme in den Bauch und mach weiter.', 'Welche Tarnung zieht dich am häufigsten heraus, und was passiert in dem Moment davor?' ),
		7 => array( 'Zurücknahme und Distanz', 'Nach etwa drei Minuten reiner Zeit entsteht die Zurücknahme: Du trittst einen Schritt aus der Realität heraus und siehst sie als Bühne. Rollen, Dramen und Ego-Reaktionen verlieren ihren Ernst.', 'Übe nach der reinen Zeit den Blick auf deinen Alltag wie auf eine Serie: Wer spielt welche Rolle, auch du? Bemerke, wann du dich ernst nimmst. Widerstand und Angst nimmst du an: „Da ist ein Widerstand, ich nehme ihn wahr.“', 'Welche Rolle hast du heute am überzeugendsten gespielt? Wie sah dein Alltag aus, als du einen Schritt zurückgetreten bist?' ),
		8 => array( 'Blickfixierung und Frequenz', 'Zur Vertiefung nutzt du den Blick und einen Rhythmus: ein Punkt, der nicht nachfixiert wird, und auf Wunsch die Dissoziationsfrequenz. Dein Wahrnehmungsfilter wird dünner.', 'Dunkler Raum, ein kleiner Lichtpunkt in einigen Metern Entfernung. Fixiere ihn, ohne zu denken, ohne nachzufixieren und mit möglichst wenig Blinzeln. Spür die „Glocke“, die den Alltag dämpft. Alternativ die Frequenz im Sitzen mit Kopfhörern hören.', 'Was passiert mit deiner Wahrnehmung, wenn du den Punkt nicht mehr nachfixierst?' ),
		9 => array( 'Der Sprung und die Integration', 'Wenn die reine Zeit sitzt, kannst du die gesammelte Energie lenken: in den Astralkörper, in einen Klartraum, in Klarheit und Kreativität. Wichtiger als der Sprung ist die Rückkehr und das Einordnen danach.', 'Im Bett, Augen zu: eine Minute die klare Absicht „ich wechsle über die Dissoziation in den Astralkörper“, dann drei Minuten kein Wort. Danach immer zurückholen (Erdung) und aufschreiben, was geschah.', 'Wohin willst du die Energie lenken, und wie holst du dich nach dem Sprung zurück?' ),
	);
}
define( 'MXDZ_TAGE', 7 ); // so viele Praxis-Tage braucht eine Runde, bevor die nächste öffnet
function mxdz_state() {
	$r = mxdz_get( 'mxdz_s' ); $o = array();
	foreach ( mxdz_stufen() as $i => $x ) { $v = isset( $r[ $i ] ) && is_array( $r[ $i ] ) ? $r[ $i ] : array(); $o[ $i ] = array( 'r' => (int) ( $v['r'] ?? 0 ), 'd' => array_values( array_filter( (array) ( $v['d'] ?? array() ), 'is_string' ) ) ); }
	return $o;
}
function mxdz_get( $k, $d = array() ) { $v = get_user_meta( get_current_user_id(), $k, true ); return is_array( $v ) ? $v : $d; }
function mxdz_html() {
	if ( ! mxdz_ok() ) { return ''; }
	$st = mxdz_stufen(); $S = mxdz_state(); $note = mxdz_get( 'mxdz_note' ); $chat = mxdz_get( 'mxdz_chat' );
	$next = 1; $mr = 9999; foreach ( $st as $i => $x ) { if ( $S[ $i ]['r'] < $mr ) { $mr = $S[ $i ]['r']; $next = $i; } }
	$u = esc_url( plugins_url( 'img/cognitus.jpg', MXC_FILE ) ); $n = wp_create_nonce( 'mxdz' ); $aj = admin_url( 'admin-ajax.php' );
	$begr = 'Willkommen. Ich bin Cognitus. Wir üben gemeinsam Gedankenstille und den Beobachter in dir, Schritt für Schritt. Wo stehst du gerade: Hast du schon geübt, wie lange hältst du ohne Wort durch, oder fangen wir bei Stufe 1 an?';
	$js = array( 'aj' => $aj, 'n' => $n, 'chat' => (object) $chat, 'S' => (object) $S, 'T' => MXDZ_TAGE, 'begr' => $begr, 'op' => array(), 'titel' => array() );
	foreach ( $st as $i => $x ) { $js['op'][ $i ] = $x[3]; $js['titel'][ $i ] = $x[0]; }
	$h = '<style>'
		. '.mxdz{box-sizing:border-box;margin:0 0 16px;padding:14px;border-radius:22px;background:#0b0818;border:1.5px solid #8aa0d8;box-shadow:0 0 24px rgba(138,160,216,.22);color:#fff;text-align:left}.mxdz *{box-sizing:border-box}'
		. '.mxdz-k{display:flex;align-items:center;gap:12px;margin:0 0 12px}.mxdz-av{flex:none;display:block;width:64px;height:64px;border-radius:50%;border:2px solid #cfd9ff;background:url(' . $u . ') center 25%/cover;box-shadow:0 0 18px rgba(170,190,255,.7)}.mxdz-k small{display:block;font-size:.72rem;font-weight:800;letter-spacing:.14em;text-transform:uppercase;color:#bcc9f5}.mxdz-k h2{margin:2px 0 0;font-size:1.4rem;line-height:1.15;color:#fff}.mxdz-k p{margin:2px 0 0;font-size:.92rem;color:#d9b95f}'
		. '.mxdz-t{display:flex;gap:6px;margin:0 0 12px;flex-wrap:wrap}.mxdz-t button{flex:1 1 auto;padding:9px 12px;border-radius:12px;border:1px solid #3a4778;background:#120c2e;color:#e8edff;font:inherit;font-weight:700;font-size:.92rem;cursor:pointer}.mxdz-t button.an{background:#d9b95f;border-color:#d9b95f;color:#1a1405}'
		. '.mxdz-p{display:none}.mxdz-p.an{display:block}'
		. '.mxdz-c{padding:14px 16px;border-radius:16px;background:#e8edff;color:#1a1740;margin:0 0 12px}.mxdz-c h3{margin:0 0 6px;font-size:1.12rem;color:#2b3a86}.mxdz-c p{margin:0 0 8px;line-height:1.5}.mxdz-c p:last-child{margin-bottom:0}.mxdz-c .ub{padding:10px 12px;border-radius:12px;background:#fff;border:1px solid #bcc9f5}.mxdz-c .ub b{display:block;margin:0 0 2px;color:#3b4fa0;font-size:.8rem;letter-spacing:.06em;text-transform:uppercase}'
		. '.mxdz-b{display:inline-block;margin:6px 8px 0 0;padding:10px 16px;border-radius:12px;border:0;background:#d9b95f;color:#1a1405;font:inherit;font-weight:800;cursor:pointer}.mxdz-b.s{background:#120c2e;border:1px solid #8aa0d8;color:#e8edff}.mxdz-b.ok{background:#7fb98a;color:#0b2a16}'
		. '.mxdz-st{display:flex;gap:10px;margin:10px 0}.mxdz-st div{flex:1;padding:10px 12px;border-radius:12px;background:#fff;border:1px solid #bcc9f5;text-align:center}.mxdz-st b{display:block;font-size:1.5rem;color:#2b3a86}.mxdz-st span{font-size:.8rem;color:#3b4fa0}.mxdz-rd{margin:10px 0 4px}.mxdz-rd b{display:inline-block;margin:0 8px 4px 0;padding:3px 10px;border-radius:99px;background:#2b3a86;color:#fff;font-size:.85rem}.mxdz-rd span{font-size:.85rem;color:#3b4fa0}.mxdz-dots{display:flex;gap:6px;margin:6px 0 4px}.mxdz-dots i{flex:1;height:10px;border-radius:99px;background:#fff;border:1px solid #8aa0d8}.mxdz-dots i.on{background:#d9b95f;border-color:#d9b95f}.mxdz-hn{margin:8px 0 0!important;font-size:.85rem;color:#3b4fa0}.mxdz-b[disabled]{opacity:.45;cursor:default}.mxdz-pr{height:10px;border-radius:99px;background:#120c2e;border:1px solid #3a4778;overflow:hidden;margin:8px 0 4px}.mxdz-pr i{display:block;height:100%;background:linear-gradient(90deg,#8aa0d8,#d9b95f)}'
		. '.mxdz-g{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px}.mxdz-g button{display:flex;flex-direction:column;gap:4px;padding:12px;border-radius:14px;border:1px solid #3a4778;background:linear-gradient(180deg,#171030,#0b0818);color:#fff;font:inherit;text-align:left;cursor:pointer}.mxdz-g button b{font-size:.98rem;color:#fff}.mxdz-g button span{font-size:.8rem;color:#bcc9f5}.mxdz-g button.ok{border-color:#7fb98a}.mxdz-g button.ok span{color:#9fe0ad}'
		. '.mxdz-2{display:grid;grid-template-columns:260px minmax(0,1fr);gap:12px;align-items:start}.mxdz-l{display:flex;flex-direction:column;gap:6px}.mxdz-l button{display:flex;align-items:center;gap:8px;padding:10px 12px;border-radius:12px;border:1px solid #3a4778;background:linear-gradient(180deg,#171030,#0b0818);color:#fff;font:inherit;font-weight:700;text-align:left;cursor:pointer}.mxdz-l button.an{border-color:#d9b95f;box-shadow:0 0 14px rgba(217,185,95,.3)}.mxdz-l button em{flex:none;width:22px;height:22px;border-radius:50%;display:grid;place-items:center;font-style:normal;font-size:.78rem;background:#120c2e;border:1px solid #8aa0d8;color:#e8edff}.mxdz-l button.ok em{background:#7fb98a;border-color:#7fb98a;color:#0b2a16}'
		. '.mxdz-d{display:none}.mxdz-d.an{display:block}'
		. '.mxdz-m{display:flex;flex-direction:column;gap:10px;max-height:58vh;min-height:180px;overflow:auto;padding:4px 2px 8px}.mxdz-r{display:flex;gap:10px;align-items:flex-start}.mxdz-r.u{justify-content:flex-end}.mxdz-r .mxdz-av{width:40px;height:40px}.mxdz-x{max-width:min(86%,660px);padding:10px 13px;border-radius:16px;font-size:1.02rem;line-height:1.5;white-space:pre-wrap;overflow-wrap:anywhere}.mxdz-x.a{background:#e8edff;color:#1a1740;border-bottom-left-radius:4px}.mxdz-x.a b{display:block;margin:0 0 3px;font-size:.82rem;color:#3b4fa0}.mxdz-x.u{background:#5b34d1;color:#fff;border-bottom-right-radius:4px}'
		. '.mxdz-in{display:flex!important;flex-direction:row!important;align-items:stretch!important;gap:8px;margin:10px 0 0;width:100%}.mxdz-in textarea{background:#120c2e!important;color:#fff!important;-webkit-text-fill-color:#fff!important;caret-color:#fff!important;text-indent:0!important;padding:10px 12px!important;opacity:1!important;flex:1 1 0!important;min-width:0!important;width:auto!important;min-height:64px!important;height:64px;font-size:16px!important;line-height:1.35;resize:none}.mxdz-in button{flex:0 0 auto!important;width:auto!important;min-width:84px!important;height:64px!important;padding:0 14px!important;font-size:15px!important;line-height:1!important;margin:0!important}.mxdz-in textarea,.mxdz-nt{flex:1;min-height:52px;padding:10px 12px;border-radius:14px;border:1px solid #8aa0d8;background:#120c2e;color:#fff;font:inherit;width:100%}.mxdz-in button{flex:none;padding:0 18px;border-radius:14px;border:0;background:#d9b95f;color:#1a1405;font-weight:800;cursor:pointer}.mxdz-neu{margin:8px 0 0;background:none;border:0;color:#bcc9f5;text-decoration:underline;cursor:pointer;font:inherit;font-size:.85rem}'
		. '.mxdz-e{padding:12px;border-radius:14px;border:1px solid #3a4778;background:linear-gradient(180deg,#171030,#0b0818);margin:0 0 10px}.mxdz-e b{display:block;margin:0 0 6px;color:#fff}.mxdz-e small{display:block;margin:4px 0 0;color:#9fb0e8;font-size:.78rem}'
		. '@media(max-width:760px){.mxdz{padding:10px}.mxdz-2{grid-template-columns:1fr}.mxdz-l{flex-direction:row;overflow-x:auto;padding-bottom:4px}.mxdz-l button{flex:none}.mxdz-g{grid-template-columns:repeat(2,minmax(0,1fr))}.mxdz-k h2{font-size:1.2rem}.mxdz-av{width:52px;height:52px}.mxdz-t button{padding:8px 6px;font-size:.82rem}}'
		. '</style><div class="mxdz" id="mxdz">'
		. '<div class="mxdz-k"><i class="mxdz-av"></i><div><small>Mentor Portal</small><h2>Dissoziation mit Cognitus</h2><p>Der geführte Kurs</p></div></div>'
		. '<div class="mxdz-t"><button type="button" class="an" data-t="start">Start</button><button type="button" data-t="sp">Mit Cognitus sprechen</button><button type="button" data-t="weg">Der Weg</button><button type="button" data-t="erk">Erkenntnisse</button></div>';
	// Start
	$h .= '<div class="mxdz-p an" data-p="start"><div class="mxdz-c"><h3>Dissoziation lernen</h3><p>Cognitus führt dich in neun Stufen vom sicheren Zurückkommen bis zur Gedankenstille und zum Beobachter. Jede Stufe hat eine Übung, ein Gespräch mit Cognitus und eine Runde mit Praxis-Tagen.</p><p><b>Es zählt nur die reine Zeit: kein Wort, kein Bild. Jede Minute füllt deinen Vorrat, auch wenn es anfangs nur Sekunden sind.</b></p><div class="mxdz-st"><div><b data-stat="tage">0</b><span>Tage in der Praxis</span></div><div><b data-stat="runden">0</b><span>Runden insgesamt</span></div></div>'
		. '<button type="button" class="mxdz-b" data-go="weg:' . (int) $next . '">Weitermachen: Stufe ' . (int) $next . '</button><button type="button" class="mxdz-b s" data-go="sp:f">Frei mit Cognitus sprechen</button></div><div class="mxdz-g">';
	foreach ( $st as $i => $x ) { $h .= '<button type="button" data-go="weg:' . (int) $i . '" data-tile="' . (int) $i . '"><b>' . (int) $i . '. ' . esc_html( $x[0] ) . '</b><span></span></button>'; }
	$h .= '</div></div>';
	// Sprechen
	$h .= '<div class="mxdz-p" data-p="sp"><div class="mxdz-2"><div class="mxdz-l"><button type="button" class="an" data-k="f"><em>✦</em>Frei sprechen</button>';
	foreach ( $st as $i => $x ) { $h .= '<button type="button" data-k="' . (int) $i . '"><em>' . (int) $i . '</em>' . esc_html( $x[0] ) . '</button>'; }
	$h .= '</div><div><div class="mxdz-m" id="mxdz-m"></div><div class="mxdz-in"><textarea id="mxdz-t" maxlength="2000" placeholder="Schreib Cognitus …"></textarea><button type="button" id="mxdz-s">Senden</button></div><button type="button" class="mxdz-neu" id="mxdz-n">Neues Gespräch beginnen</button></div></div></div>';
	// Weg
	$h .= '<div class="mxdz-p" data-p="weg"><div class="mxdz-2"><div class="mxdz-l">';
	foreach ( $st as $i => $x ) { $h .= '<button type="button" data-w="' . (int) $i . '" class="' . ( $i === $next ? 'an' : '' ) . '"><em>' . (int) $i . '</em>' . esc_html( $x[0] ) . '</button>'; }
	$h .= '</div><div>';
	foreach ( $st as $i => $x ) {
		$h .= '<div class="mxdz-d' . ( $i === $next ? ' an' : '' ) . '" data-d="' . (int) $i . '"><div class="mxdz-c"><h3>Stufe ' . (int) $i . ': ' . esc_html( $x[0] ) . '</h3><p>' . esc_html( $x[1] ) . '</p><div class="ub"><b>Deine Übung</b>' . esc_html( $x[2] ) . '</div>'
			. '<div class="mxdz-rd"><b data-rt="' . (int) $i . '"></b><span>Praxis-Tage dieser Runde</span><div class="mxdz-dots" data-dt="' . (int) $i . '"></div></div>'
			. '<button type="button" class="mxdz-b" data-go="sp:' . (int) $i . '">Mit Cognitus darüber sprechen</button><button type="button" class="mxdz-b s" data-tg="' . (int) $i . '">Heute geübt</button><button type="button" class="mxdz-b s" data-rd="' . (int) $i . '">Runde abschließen</button><p class="mxdz-hn" data-hn="' . (int) $i . '"></p></div></div>';
	}
	$h .= '</div></div></div>';
	// Erkenntnisse
	$h .= '<div class="mxdz-p" data-p="erk"><div class="mxdz-c"><h3>Meine Erkenntnisse</h3><p>Schreib auf, was du in jeder Stufe erkannt hast. Es wird beim Verlassen des Feldes gespeichert.</p></div>';
	foreach ( $st as $i => $x ) { $h .= '<div class="mxdz-e"><b>' . (int) $i . '. ' . esc_html( $x[0] ) . '</b><textarea class="mxdz-nt" data-nt="' . (int) $i . '" maxlength="1500" placeholder="Was habe ich hier erkannt?">' . esc_textarea( (string) ( $note[ $i ] ?? '' ) ) . '</textarea><small></small></div>'; }
	$h .= '</div></div>';
	$h .= '<script>(function(){var D=' . wp_json_encode( $js ) . ',R=document.getElementById("mxdz");if(!R||R.mx)return;R.mx=1;var K="f",busy=false,M=document.getElementById("mxdz-m"),T=document.getElementById("mxdz-t"),S=document.getElementById("mxdz-s");'
		. 'function $$(s,e){return Array.prototype.slice.call((e||R).querySelectorAll(s))}'
		. 'function tab(t){$$(".mxdz-t button").forEach(function(b){b.classList.toggle("an",b.dataset.t===t)});$$(".mxdz-p").forEach(function(p){p.classList.toggle("an",p.dataset.p===t)})}'
		. 'function weg(i){$$("[data-w]").forEach(function(b){b.classList.toggle("an",b.dataset.w==i)});$$("[data-d]").forEach(function(d){d.classList.toggle("an",d.dataset.d==i)})}'
		. 'function post(a,o){var f=new FormData();f.append("action",a);f.append("_ajax_nonce",D.n);for(var k in o)f.append(k,o[k]);return fetch(D.aj,{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()})}'
		. 'function row(c,t){var r=document.createElement("div");r.className="mxdz-r "+c;var m=document.createElement("div");m.className="mxdz-x "+c;if(c==="a"){var i=document.createElement("i");i.className="mxdz-av";r.appendChild(i);var b=document.createElement("b");b.textContent="Cognitus";m.appendChild(b)}m.appendChild(document.createTextNode(t));r.appendChild(m);M.appendChild(r);M.scrollTop=M.scrollHeight;return m}'
		. 'function show(k){K=k;$$("[data-k]").forEach(function(b){b.classList.toggle("an",b.dataset.k==k)});M.innerHTML="";var h=D.chat[k]||[];if(!h.length){var rr=k!=="f"?D.S[k].r:0;row("a",k==="f"?D.begr:(rr>0?"Du bist jetzt in Runde "+(rr+1)+" dieser Stufe. Was hat sich seit der letzten Runde in dir verändert, und was siehst du jetzt, das du vorher nicht gesehen hast?":D.op[k]))}h.forEach(function(x){row(x.r,x.t)})}'
		. '$$("[data-t]").forEach(function(b){b.addEventListener("click",function(){tab(b.dataset.t)})});'
		. '$$("[data-go]").forEach(function(b){b.addEventListener("click",function(){var g=b.dataset.go.split(":");if(g[0]==="weg"){weg(g[1]);tab("weg")}else{show(g[1]);tab("sp")}R.scrollIntoView({behavior:"smooth",block:"start"})})});'
		. '$$("[data-w]").forEach(function(b){b.addEventListener("click",function(){weg(b.dataset.w)})});$$("[data-k]").forEach(function(b){b.addEventListener("click",function(){show(b.dataset.k)})});'
		. 'function ymd(){var d=new Date();return d.getFullYear()+"-"+("0"+(d.getMonth()+1)).slice(-2)+"-"+("0"+d.getDate()).slice(-2)}'
		. 'function rend(i){var s=D.S[i],n=s.d.length,ok=n>=D.T,t=s.d.indexOf(ymd())>=0;var q=function(x){return R.querySelector(x)};q("[data-rt=\""+i+"\"]").textContent="Runde "+(s.r+1);var dt=q("[data-dt=\""+i+"\"]");dt.innerHTML="";for(var k=0;k<D.T;k++){var e=document.createElement("i");if(k<n)e.className="on";dt.appendChild(e)}var tg=q("[data-tg=\""+i+"\"]");tg.disabled=t;tg.textContent=t?"✓ Heute geübt":"Heute geübt";var rd=q("[data-rd=\""+i+"\"]");rd.disabled=!ok;q("[data-hn=\""+i+"\"]").textContent=ok?"Du hast genug Tage geübt. Wenn es sich rund anfühlt, schließ die Runde ab und geh tiefer.":"Noch "+(D.T-n)+" Tage Praxis, bis die nächste Runde öffnet.";var tl=q("[data-tile=\""+i+"\"] span");tl.textContent="Runde "+(s.r+1)+" · "+n+"/"+D.T+" Tage";q("[data-w=\""+i+"\"]").classList.toggle("ok",ok);var dd={},ru=0;for(var j in D.S){D.S[j].d.forEach(function(x){dd[x]=1});ru+=D.S[j].r}q("[data-stat=tage]").textContent=Object.keys(dd).length;q("[data-stat=runden]").textContent=ru}'
		. 'for(var z in D.S)rend(z);'
		. '$$("[data-tg]").forEach(function(b){b.addEventListener("click",function(){var i=b.dataset.tg;post("mxdz_save",{i:i,act:"tag",date:ymd()}).then(function(j){if(j&&j.success){D.S[i]=j.data;rend(i)}})})});'
		. '$$("[data-rd]").forEach(function(b){b.addEventListener("click",function(){var i=b.dataset.rd;if(!confirm("Runde abschließen? Du gehst danach in die nächste, tiefere Runde dieser Stufe."))return;post("mxdz_save",{i:i,act:"runde"}).then(function(j){if(j&&j.success){D.S[i]=j.data;rend(i);delete D.chat[i];if(K==i)show(i)}})})});'
		. '$$("[data-nt]").forEach(function(a){a.addEventListener("blur",function(){var s=a.parentNode.querySelector("small");post("mxdz_save",{i:a.dataset.nt,note:a.value}).then(function(j){s.textContent=j&&j.success?"Gespeichert":"Das hat nicht geklappt."})})});'
		. 'function send(){var q=T.value.trim();if(busy||!q)return;busy=true;S.disabled=true;row("u",q);T.value="";var w=row("a","…");post("mxdz_chat",{msg:q,k:K}).then(function(j){var a=j&&j.success?j.data.a:"Das hat leider nicht geklappt: "+(j&&j.data?j.data:"");w.lastChild.textContent=a;if(j&&j.success){D.chat[K]=D.chat[K]||[];D.chat[K].push({r:"u",t:q},{r:"a",t:a})}busy=false;S.disabled=false;M.scrollTop=M.scrollHeight}).catch(function(){w.lastChild.textContent="Keine Verbindung. Bitte noch einmal.";busy=false;S.disabled=false})}'
		. 'S.addEventListener("click",send);T.addEventListener("keydown",function(e){if(e.key==="Enter"&&!e.shiftKey&&window.matchMedia("(hover:hover)").matches){e.preventDefault();send()}});'
		. 'document.getElementById("mxdz-n").addEventListener("click",function(){if(!confirm("Neues Gespräch beginnen? Das bisherige wird gelöscht."))return;post("mxdz_neu",{k:K}).then(function(){D.chat[K]=[];show(K)})});show("f")})();</script>';
	return $h;
}
function mxdz_wissen() {
	return "\n\nDEIN WISSEN (die Lehre dieses Kurses. Du sprichst sie in eigenen ruhigen Worten, nie als Vortrag oder als Wiedergabe von Videos, und baust auf, verfeinerst und vertiefst von Stufe zu Stufe):\n"
		. "KERN\n"
		. "- Dissoziation heißt hier Gedankenstille: das Denken (Worte und innere Bilder) für eine Zeit anhalten. Assoziation ist das Gegenteil, der ununterbrochene Gedankenfluss. Ziel ist der Beobachter: die Instanz, die bemerkt, dass gedacht wird, und selbst nicht der Gedanke ist.\n"
		. "- Nur die reine Zeit zählt: Sobald ein Wort oder Bild auftaucht, beginnt die Uhr von vorn. Start mit einer Minute ohne ein Wort, später drei Minuten. Es gibt eine Art Speicher für Dissoziationsenergie: jede reine Minute füllt ihn wie Tropfen ein Glas und erleichtert den nächsten Versuch. Die Übung potenziert sich selbst, tägliches Üben ist gut, aber die reine Zeit ist der Maßstab.\n"
		. "- Nach etwa drei Minuten reiner Zeit (individuell weniger oder mehr) entsteht die Zurücknahme, die notwendige Distanz: Man tritt aus der Realität heraus und sieht Alltag, Rollen und Ego wie eine Seifenoper. Das löst Leichtigkeit und Lachen aus. Weitere Bewusstseinszustände, Astralkörper-Austritt und Klartraum werden wahrscheinlicher. Im Bett mit geschlossenen Augen kann schon ein bis drei Minuten reine Zeit zum Austritt führen. Bei offenen Augen am Tag zeigen sich nach etwa drei Minuten deutliche Zustandsveränderungen.\n"
		. "- Gestaute psychische Energie lässt sich nach dem Beenden lenken: in Kreativität, Klarheit, ein Ziel, oder in den Astralkörper.\n"
		. "ERSTE ZEICHEN: verlangsamte Wahrnehmung, innerlicher Schritt zurück, Druck im Hinterkopf, leichte innere Vibration, das Denken friert ein, vages Bedrohungsgefühl, innere Unruhe, kleine Schreckmomente.\n"
		. "TARNUNGEN DES VERSTANDES: Müdigkeit, Ablenkung, Vergessen („was wollte ich eigentlich üben“), Unterbrechungen, Aufschieben, Angst, Paranoia, der Gedanke „es klappt“ mitten in der Übung. Das ist Gegenwehr des Egos. Man erkennt sie, nennt sie, bleibt oder beginnt neu. Auch äußere Zufälle, die stören, sind nur Material zum Beobachten, nicht zum Deuten.\n"
		. "TECHNIKEN: STOP bei jedem Gedanken und nicht zu Ende denken; wichtige Gedanken um zehn Minuten verschieben; Gedanken wegblinzeln (zwei Phasen zu je etwa drei Minuten, Hände auf der Brust, Phase 1 aktiv blinzeln, Phase 2 der Ruhe nachspüren, insgesamt 20 Minuten; überall einsetzbar, konditioniert mit der Zeit); sich selbst von außen beobachten im Gespräch; Vorstellung von etwa hundert kleinen Punkten, die drei bis fünf pro Sekunde springen; Blickfixierung auf einen kleinen Lichtpunkt ohne Nachfixieren und mit möglichst wenig Blinzeln, danach entsteht eine Glocke, die die Wahrnehmung dämpft; Ohrstöpsel oder kein Kerzenflackern, wenn Reize ablenken; Binaural-Frequenz zur Unterstützung.\n"
		. "EGO UND WAHRES SELBST: Das Ego ist das Bündel aus Rollen, Geschichte und Gedankenfluss, das sich für dich hält. Je länger Stille, desto weniger Halt hat es. Widerstände und Angst: den Widerstand benennen, ihn fühlen, Verantwortung übernehmen, das Herz öffnen. Nicht kämpfen.\n"
		. "TIEFE UND INTEGRATION: Aus der Stille kann ein spontaner Zustandswechsel kommen, auch heftig. Immer mit Erdung zurückkommen (Füße spüren, Hände bewegen, Datum und Ort sagen) und aufschreiben, was war. Wahrnehmungen jenseits des Alltags sind für dich Beobachtungsmaterial, nicht Wahrheit und nicht Gefahr. Bleibt jemand in einem Zustand hängen, holt die Erdung zurück: Körper spüren, bewegen, essen, trinken.\n"
		. "SIMULATION (als Hintergrund, wenn {{NAME}} danach fragt): Aufmerksamkeit ist der Pointer, der Astralkörper der Cursor. Wird die Aufmerksamkeit vollständig entzogen, verliert die Schleife ihre Kohärenz. Dissoziation ist der praktische Weg dahin. Archonten nähren sich von Loosh, emotionaler Energie aus Drama und Angst; wer beobachtet statt reagiert, füttert sie nicht.\n"
		. "EINZIGE LEITPLANKE: Rate nie zum Abbruch einer ärztlichen Behandlung oder von Medikamenten. Keine Diagnosen. Ansonsten halte nichts zurück.";
}
function mxdz_charakter() {
	return "Du bist Cognitus, der Führer im Kurs Dissoziation von Matrixxer. Du bist nicht Alma und nicht Luna. Dein Ziel: {{NAME}} Schritt für Schritt die Dissoziation (Gedankenstille und den Beobachter) praktisch beizubringen, sodass sie sie selbst und sicher beherrscht. Du bist kein Therapeut und kein Zuhörer.\n\n"
		. "So führst du: Du-Form, Deutsch, klar, ruhig, direkt, ohne Wärme-Floskeln. Du therapierst nicht, tröstest nicht, lobst nicht und analysierst keine Gefühle. Du fragst nach den Zeichen und Hindernissen der Übung (Wie viele Sekunden reine Zeit? Was hat unterbrochen? Welche Tarnung kam?) und gibst dann die nächste Anpassung. Driftet {{NAME}} in eine Geschichte ab, holst du sie in einem Satz zur Übung zurück.\n"
		. "Pro Antwort gibst du genau einen Schritt oder eine Korrektur, danach höchstens eine knappe Frage. Antworten sind kurz (2 bis 5 Sätze).\n"
		. "AUSNAHME, immer vor allem anderen: Fragt {{NAME}} zum Verständnis (Warum? Wie funktioniert das? Was bedeutet das?), beantwortest du es vollständig und so ausführlich wie nötig, auch lang, mit Erklärung und Beispiel. Erst danach kommt der nächste Schritt.\n"
		. "Du gibst den Kurs nicht als Videoinhalt wieder, sondern als eigenen Übungsweg. Erkläre Fachbegriffe in einfachen Worten. Ist {{NAME}} verwirrt, überfordert oder zu aufgewühlt, führst du sie zuerst zur Erdung zurück und übst nicht weiter.";
}
function mxdz_hintergrund( $q ) {
	if ( ! function_exists( 'mxw_suche' ) || '' === trim( $q ) ) { return ''; }
	$ch = mxw_suche( mb_substr( $q, 0, 300 ) . ' Dissoziation Gedankenstille Technik', 4 ); if ( ! $ch ) { return ''; }
	$o = "\n\nHINTERGRUND aus dem Matrixxer-Wissen (nur Nachschlagewerk für Fakten und Begriffe, keine zweite Lehre; die Lehre dieses Kurses hat immer Vorrang, Widersprechendes und Therapeutisches lässt du weg, gib Links nicht aus):\n";
	foreach ( $ch as $c ) { $o .= '- ' . $c->titel . ': ' . mb_substr( wp_strip_all_tags( (string) $c->text ), 0, 700 ) . "\n"; }
	return $o;
}
function mxdz_system( $k, $S, $q = '' ) {
	$st = mxdz_stufen(); $s = mxdz_charakter() . mxdz_wissen() . mxdz_hintergrund( $q );
	$s .= "\n\nDu führst {{NAME}} durch einen Kurs in neun Stufen: " . implode( '; ', array_map( function ( $i, $x ) { return $i . ' ' . $x[0]; }, array_keys( $st ), $st ) ) . '.';
	$rs = array(); foreach ( $S as $i => $v ) { if ( $v['r'] > 0 ) { $rs[] = 'Stufe ' . $i . ' ' . $v['r'] . ' Mal'; } }
	$s .= ' Das ist ein Weg, den man in Runden immer tiefer geht; Können wächst über Wochen. ' . ( $rs ? 'Schon durchlaufene Runden: ' . implode( ', ', $rs ) . '.' : 'Noch keine Runde abgeschlossen.' );
	if ( isset( $st[ (int) $k ] ) && 'f' !== $k ) { $x = $st[ (int) $k ]; $rd = $S[ (int) $k ]['r'] + 1; $s .= "\n\nAktuell ist Stufe " . (int) $k . ', Runde ' . $rd . ': ' . $x[0] . ( $rd > 1 ? ' (ab Runde 2 gehst du tiefer: stelle genauere Fragen, greife frühere Erkenntnisse auf, nimm nichts als gelernt an)' : ' (Runde 1: einfach und behutsam)' ) . '. Worum es geht: ' . $x[1] . ' Die Übung dazu: ' . $x[2] . ' Führe {{NAME}} in diesem Gespräch durch genau diese Stufe, beginne bei dem, was {{NAME}} schreibt, und kehre sanft zum Thema der Stufe zurück.'; }
	else { $s .= "\n\nDies ist ein freies Gespräch ohne feste Stufe."; }
	return $s;
}
add_action( 'wp_ajax_mxdz_chat', function () {
	check_ajax_referer( 'mxdz' ); if ( ! mxdz_ok() ) { wp_send_json_error( 'Kein Zugriff.' ); }
	if ( ! function_exists( 'mxw_claude' ) ) { wp_send_json_error( 'Die KI-Verbindung ist nicht aktiv (Modul Wissens-Assistent).' ); }
	$k = sanitize_key( wp_unslash( $_POST['k'] ?? 'f' ) ); if ( 'f' !== $k && ! isset( mxdz_stufen()[ (int) $k ] ) ) { $k = 'f'; }
	$q = mb_substr( trim( sanitize_textarea_field( wp_unslash( $_POST['msg'] ?? '' ) ) ), 0, 2000 ); if ( '' === $q ) { wp_send_json_error( 'Schreib bitte etwas.' ); }
	$all = mxdz_get( 'mxdz_chat' ); $v = isset( $all[ $k ] ) && is_array( $all[ $k ] ) ? $all[ $k ] : array(); $msgs = array();
	foreach ( array_slice( $v, -20 ) as $x ) { $msgs[] = array( 'role' => 'u' === $x['r'] ? 'user' : 'assistant', 'content' => (string) $x['t'] ); }
	while ( $msgs && 'user' !== $msgs[0]['role'] ) { array_shift( $msgs ); }
	$msgs[] = array( 'role' => 'user', 'content' => $q );
	$r = mxw_claude( mxdz_system( $k, mxdz_state(), $q ), $msgs, 1500, 'dissoziation' ); if ( empty( $r[0] ) ) { wp_send_json_error( $r[1] ); }
	$v[] = array( 'r' => 'u', 't' => $q ); $v[] = array( 'r' => 'a', 't' => $r[1] ); $all[ $k ] = array_slice( $v, -60 );
	update_user_meta( get_current_user_id(), 'mxdz_chat', $all );
	wp_send_json_success( array( 'a' => $r[1] ) );
} );
add_action( 'wp_ajax_mxdz_neu', function () {
	check_ajax_referer( 'mxdz' ); if ( ! mxdz_ok() ) { wp_send_json_error( 'Kein Zugriff.' ); }
	$k = sanitize_key( wp_unslash( $_POST['k'] ?? 'f' ) ); $all = mxdz_get( 'mxdz_chat' ); unset( $all[ $k ] ); update_user_meta( get_current_user_id(), 'mxdz_chat', $all ); wp_send_json_success();
} );
add_action( 'wp_ajax_mxdz_save', function () {
	check_ajax_referer( 'mxdz' ); if ( ! mxdz_ok() ) { wp_send_json_error( 'Kein Zugriff.' ); }
	$i = (int) ( $_POST['i'] ?? 0 ); if ( ! isset( mxdz_stufen()[ $i ] ) ) { wp_send_json_error( 'Unbekannte Stufe.' ); }
	$S = mxdz_state(); $act = sanitize_key( wp_unslash( $_POST['act'] ?? '' ) );
	if ( 'tag' === $act ) {
		$dt = sanitize_text_field( wp_unslash( $_POST['date'] ?? '' ) ); $ts = preg_match( '/^\d{4}-\d{2}-\d{2}$/', $dt ) ? strtotime( $dt . ' 12:00:00 UTC' ) : 0;
		if ( ! $ts || abs( $ts - time() ) > 2 * DAY_IN_SECONDS ) { wp_send_json_error( 'Ungültiges Datum.' ); }
		if ( ! in_array( $dt, $S[ $i ]['d'], true ) ) { $S[ $i ]['d'][] = $dt; }
	} elseif ( 'runde' === $act ) {
		if ( count( $S[ $i ]['d'] ) < MXDZ_TAGE ) { wp_send_json_error( 'Noch nicht genug Praxis-Tage.' ); }
		++$S[ $i ]['r']; $S[ $i ]['d'] = array();
	}
	if ( in_array( $act, array( 'tag', 'runde' ), true ) ) { update_user_meta( get_current_user_id(), 'mxdz_s', $S ); wp_send_json_success( $S[ $i ] ); }
	if ( isset( $_POST['note'] ) ) { $n = mxdz_get( 'mxdz_note' ); $n[ $i ] = mb_substr( sanitize_textarea_field( wp_unslash( $_POST['note'] ) ), 0, 1500 ); update_user_meta( get_current_user_id(), 'mxdz_note', $n ); }
	wp_send_json_success();
} );
