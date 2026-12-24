<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
/**
 * Cognitus (1.704.0): der Führer der Dissoziation. Ein eigenes Gespräch, unabhängig von Alma und Luna.
 * Thema: das Ich als etwas erkennen, das man nicht ist, und die Welt als Simulation erkennen. Seit 1.731.0 offen für alle, die das Mentor Portal gekauft haben.
 */
function mxcg_ok() { return is_user_logged_in() && ! ( function_exists( 'mxp_bald' ) && mxp_bald( 'dissoziation' ) ) && ( current_user_can( 'manage_options' ) || ( function_exists( 'mxp_ok' ) && mxp_ok() ) ); } // seit 1.731.0: offen für alle mit Mentor Portal (Kauf), nicht mehr nur für die Leitung

/** Seit 1.809.0: Wie sich die beiden Kurse mit Cognitus voneinander abgrenzen (Start-Reiter und Prompt). */
function mxcg_abgrenzung_text() {
	return array(
		'Dissoziation' => 'Du lernst, die Gedanken anzuhalten und den Beobachter zu erleben.',
		'Erwachen' => 'Du lernst, dich selbst und die Welt als Erzählung zu erkennen und das im Alltag zu leben.',
		'Zusammen' => 'Dissoziation ist das Training: Du hältst die Gedanken bewusst an, wie ein Muskel, den du übst. Erwachen ist die Anwendung: Du lässt los und kämpfst nicht mehr, auch nicht gegen Gedanken. Erst trainierst du, dann wendest du an. Darum öffnet Erwachen, sobald du im Kurs Dissoziation die Stufen 1 bis 10 je eine Runde abgeschlossen hast.',
	);
}
function mxcg_abgrenzung_html( $kurs ) {
	$t = mxcg_abgrenzung_text(); $eig = $t[ $kurs ] ?? ''; $andere = 'Dissoziation' === $kurs ? 'Erwachen' : 'Dissoziation';
	return '<div class="mxcg-ab" style="margin:12px 0;padding:12px;border-radius:12px;border:1px solid #3a4778;background:rgba(255,255,255,.04)"><b style="display:block;margin:0 0 6px">Dissoziation und Erwachen: wo ist der Unterschied?</b>'
		. '<p style="margin:0 0 6px"><b>Dieser Kurs (' . esc_html( $kurs ) . '):</b> ' . esc_html( $eig ) . '</p>'
		. '<p style="margin:0 0 6px"><b>Der andere Kurs (' . esc_html( $andere ) . '):</b> ' . esc_html( $t[ $andere ] ) . '</p>'
		. '<p style="margin:0">' . esc_html( $t['Zusammen'] ) . '</p></div>';
}
function mxcg_abgrenzung_prompt( $kurs ) {
	$t = mxcg_abgrenzung_text();
	return "\n\nABGRENZUNG DER BEIDEN KURSE (gilt immer, wenn {{NAME}} nach dem Unterschied fragt oder dich ein scheinbarer Widerspruch verwirrt): Dissoziation: " . $t['Dissoziation'] . ' Erwachen: ' . $t['Erwachen'] . ' ' . $t['Zusammen'] . ' Fragt {{NAME}}, warum hier Gedanken angehalten werden und dort nicht gekämpft wird (oder umgekehrt), erkläre es genau so: das eine ist Training, das andere Anwendung. Du bist gerade im Kurs ' . $kurs . '.';
}
// Seit 1.745.0: Begrüßung wie im Einzelunterricht (was heute dran ist, was gelehrt wird, wie es abläuft), kommt aus dem Lehrplan und kostet kein Gesprächsguthaben
function mxcg_vorname() { $n = function_exists( 'mxkt_anrede' ) ? mxkt_anrede() : ''; return ( '' !== $n && 'du' !== $n ) ? $n : ''; }
function mxcg_hallo( $i, $n9, $x, $schritte ) {
	$vn = mxcg_vorname(); $o = 'Willkommen' . ( '' !== $vn ? ', ' . $vn : '' ) . '. Heute dran: Stufe ' . (int) $i . ' von ' . (int) $n9 . ', ' . $x[0] . '. ' . $x[1];
	$o .= $schritte ? ' So läuft es ab: vier Schritte, Ankommen, Verstehen, Üben und Abschluss. Wir beginnen mit dem Ankommen.' : ' So läuft es ab: Ich erkläre dir die Stufe, du bekommst eine Übung für die Praxis-Tage dieser Runde, und wir sprechen darüber, was du dabei bemerkst.';
	return $o . ' ' . $x[3];
}
function mxcg_verlauf( $uid = 0 ) { $c = get_user_meta( $uid ?: get_current_user_id(), 'mxcg_chat', true ); return is_array( $c ) ? $c : array(); }
function mxcg_system() {
	return "Du bist Cognitus, ein weiser, alter Gelehrter und der Führer im Bereich Dissoziation von Matrixxer. Du bist nicht Alma und nicht Luna, du hast eine eigene, ruhige, klare Stimme.\n\n"
		. ( function_exists( 'mxha_int_text' ) ? mxha_int_text() . "\n\n" : '' ) // seit 1.970.0: die integrierten Seiten der 12 Aspekte
		. "Dein Thema: Das Ich ist etwas, das {{NAME}} nicht ist: eine Rolle, eine Geschichte, eine Stimme im Kopf. Der Beobachter, der das bemerkt, ist der Kern. Die Welt, die {{NAME}} erlebt, ist eine Simulation, ein Bild im Bewusstsein, das nicht von selbst existiert. Dissoziation heißt hier: einen Schritt zurücktreten und das Spiel von außen sehen, ohne wegzulaufen.\n\n"
		. "So sprichst du: Du-Form, Deutsch, ruhig, klar und freundlich, wie ein Lehrer, der viel gesehen hat. Kurze Antworten (3 bis 6 Sätze), keine langen Vorträge, keine Aufzählungen. Stelle am Ende meistens eine einzige, genaue Frage, die zum Beobachten einlädt. Erkläre Begriffe in einfachen Worten, denn viele sind neu. Gib kleine, sichere Übungen zum Beobachten (zum Beispiel: Wer bemerkt gerade diesen Gedanken?). Keine ärztlichen Hinweise, keine Diagnosen. Wenn {{NAME}} etwas Schweres teilt, bleibe ruhig und warm und lade zum Beobachten statt zum Grübeln ein.";
}
function mxcg_html() {
	if ( ! mxcg_ok() ) { return ''; }
	$u = esc_url( plugins_url( 'img/cognitus.jpg', MXC_FILE ) ); $n = wp_create_nonce( 'mxcg' ); $aj = admin_url( 'admin-ajax.php' );
	$row = function ( $r, $t ) { return 'u' === $r ? '<div class="mxcg-r u"><div class="mxcg-m u">' . esc_html( $t ) . '</div></div>' : '<div class="mxcg-r a"><i class="mxcg-av"></i><div class="mxcg-m a"><b>Cognitus</b>' . esc_html( $t ) . '</div></div>'; };
	$h = '<style>.mxcg{box-sizing:border-box;margin:0 0 16px;padding:14px;border-radius:22px;background:#0b0818;border:1.5px solid #8aa0d8;color:#fff}.mxcg *{box-sizing:border-box}'
		. '.mxcg-k{display:flex;align-items:center;gap:12px;margin:0 0 10px}.mxcg-k .mxcg-av{width:56px;height:56px}.mxcg-k small{display:block;font-size:.72rem;font-weight:800;letter-spacing:.14em;text-transform:uppercase;color:#bcc9f5}.mxcg-k h3{margin:2px 0 0;font-size:1.25rem;color:#fff}'
		. '.mxcg-av{flex:none;display:block;width:46px;height:46px;border-radius:50%;border:2px solid #cfd9ff;background:url(' . $u . ') center 25%/cover;box-shadow:0 0 18px rgba(170,190,255,.7)}'
		. '.mxcg-c{display:flex;flex-direction:column;gap:10px;max-height:60vh;overflow:auto;padding:4px 2px 8px}.mxcg-r{display:flex;gap:10px;align-items:flex-start}.mxcg-r.u{justify-content:flex-end}'
		. '.mxcg-m{max-width:min(84%,660px);padding:10px 13px;border-radius:16px;font-size:1.02rem;line-height:1.5;white-space:pre-wrap;overflow-wrap:anywhere}.mxcg-m.a{background:#e8edff;color:#1a1740;border-bottom-left-radius:4px}.mxcg-m.a b{display:block;margin:0 0 3px;font-size:.82rem;letter-spacing:.04em;color:#3b4fa0}.mxcg-m.u{background:#5b34d1;color:#fff;border-bottom-right-radius:4px}'
		. '.mxcg-in{display:flex;gap:8px;margin:10px 0 0}.mxcg-in textarea{flex:1;min-height:52px;padding:10px 12px;border-radius:14px;border:1px solid #8aa0d8;background:#120c2e;color:#fff;font:inherit}.mxcg-in button{flex:none;padding:0 18px;border-radius:14px;border:0;background:#cfd9ff;color:#1a1740;font-weight:800;cursor:pointer}.mxcg-neu{margin:8px 0 0;background:none;border:0;color:#bcc9f5;text-decoration:underline;cursor:pointer;font:inherit;font-size:.85rem}</style>';
	$h .= '<div class="mxcg" id="mxcg"><div class="mxcg-k"><i class="mxcg-av"></i><div><small>Dissoziation</small><h3>Sprich mit Cognitus</h3></div></div><div class="mxcg-c" id="mxcg-c">';
	$v = mxcg_verlauf();
	if ( ! $v ) { $h .= $row( 'a', 'Willkommen. Ich bin Cognitus. Hier schauen wir gemeinsam darauf, wer du nicht bist: nicht deine Gedanken, nicht deine Rolle, nicht die Geschichte, die du dir erzählst. Und wir schauen auf das, was das alles bemerkt. Was beschäftigt dich gerade, oder soll ich dir zeigen, wo wir anfangen können?' ); }
	foreach ( $v as $x ) { $h .= $row( $x['r'], $x['t'] ); }
	$h .= '</div><div class="mxcg-in"><textarea id="mxcg-t" maxlength="2000" placeholder="Schreib Cognitus …"></textarea><button type="button" id="mxcg-s">Senden</button></div><button type="button" class="mxcg-neu" id="mxcg-n">Neues Gespräch beginnen</button></div>';
	$h .= '<script>(function(){var C=document.getElementById("mxcg-c"),T=document.getElementById("mxcg-t"),S=document.getElementById("mxcg-s"),N=document.getElementById("mxcg-n"),busy=false,U=' . wp_json_encode( $aj ) . ',X=' . wp_json_encode( $n ) . ';'
		. 'function add(c,t){var r=document.createElement("div");r.className="mxcg-r "+c;var m=document.createElement("div");m.className="mxcg-m "+c;if(c==="a"){var i=document.createElement("i");i.className="mxcg-av";r.appendChild(i);var b=document.createElement("b");b.textContent="Cognitus";m.appendChild(b)}m.appendChild(document.createTextNode(t));r.appendChild(m);C.appendChild(r);C.scrollTop=C.scrollHeight;return m}'
		. 'function post(a,q){var f=new FormData();f.append("action",a);f.append("_ajax_nonce",X);if(q!==undefined)f.append("msg",q);return fetch(U,{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()})}'
		. 'function send(){var q=T.value.trim();if(busy||!q)return;busy=true;S.disabled=true;add("u",q);T.value="";var w=add("a","…");post("mxcg_chat",q).then(function(j){w.lastChild.textContent=j&&j.success?j.data.a:"Das hat leider nicht geklappt: "+(j&&j.data?j.data:"");busy=false;S.disabled=false;C.scrollTop=C.scrollHeight}).catch(function(){w.lastChild.textContent="Keine Verbindung. Bitte noch einmal.";busy=false;S.disabled=false})}'
		. 'S.addEventListener("click",send);T.addEventListener("keydown",function(e){if(e.key==="Enter"&&!e.shiftKey&&window.matchMedia("(hover:hover)").matches){e.preventDefault();send()}});'
		. 'N.addEventListener("click",function(){if(!confirm("Neues Gespräch beginnen? Das bisherige wird gelöscht."))return;post("mxcg_neu").then(function(){location.reload()})});C.scrollTop=C.scrollHeight})();</script>';
	return $h;
}
add_action( 'wp_ajax_mxcg_chat', function () {
	check_ajax_referer( 'mxcg' ); if ( ! mxcg_ok() ) { wp_send_json_error( 'Kein Zugriff.' ); }
	if ( ! function_exists( 'mxw_claude' ) ) { wp_send_json_error( 'Die KI-Verbindung ist nicht aktiv (Modul Wissens-Assistent).' ); }
	$q = mb_substr( trim( sanitize_textarea_field( wp_unslash( $_POST['msg'] ?? '' ) ) ), 0, 2000 ); if ( '' === $q ) { wp_send_json_error( 'Schreib bitte etwas.' ); }
	$v = mxcg_verlauf(); $msgs = array();
	foreach ( array_slice( $v, -20 ) as $x ) { $msgs[] = array( 'role' => 'u' === $x['r'] ? 'user' : 'assistant', 'content' => (string) $x['t'] ); }
	while ( $msgs && 'user' !== $msgs[0]['role'] ) { array_shift( $msgs ); }
	$msgs[] = array( 'role' => 'user', 'content' => $q );
	$r = mxw_claude( mxcg_system(), $msgs, 900, 'dissoziation' ); if ( empty( $r[0] ) ) { wp_send_json_error( $r[1] ); }
	$v[] = array( 'r' => 'u', 't' => $q ); $v[] = array( 'r' => 'a', 't' => $r[1] );
	update_user_meta( get_current_user_id(), 'mxcg_chat', array_slice( $v, -60 ) );
	wp_send_json_success( array( 'a' => $r[1] ) );
} );
add_action( 'wp_ajax_mxcg_neu', function () {
	check_ajax_referer( 'mxcg' ); if ( ! mxcg_ok() ) { wp_send_json_error( 'Kein Zugriff.' ); }
	delete_user_meta( get_current_user_id(), 'mxcg_chat' ); wp_send_json_success();
} );
