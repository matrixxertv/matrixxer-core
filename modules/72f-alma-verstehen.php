<?php
/* Matrixxer Core – Modul: Alma, Verstehen-Karte und „Wie ist es gerade da?“ (seit 1.755.0)
   1) Verstehen-Karte: Vor und in jeder Sitzung kann man „Erst verstehen“ aufklappen: Was ist das? Wie entsteht es? Wozu ist es da? Was passiert, wenn man es wegdrückt?
      Für die Gefühlsthemen sind die Texte fest geschrieben. Für alle anderen Themen schreibt Alma sie einmal (nach der Lehre: nichts wird bekämpft, alles wird integriert)
      und sie bleiben gespeichert (Option mxav_v_<Thema>), damit jede Person denselben Text sieht.
   2) Auswahl „Wie ist es gerade da?“ in den Schritten, in denen eine Situation und das Gefühl angeschaut werden: gerade spürbar, an eine Situation erinnern oder selten/gar nicht spürbar.
      Bei „selten oder gar nicht“ führt Alma einen ruhigen Weg: kennenlernen, was weggedrückt wurde, statt etwas herbeizuzwingen. Gespeichert in der Sitzung (Feld modus).
   3) Fragt jemand im Gespräch, was etwas ist oder wie es entsteht, erklärt Alma es kurz und kehrt zur Frage zurück. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

// Die vier Teile der Karte
function mxav_teile() { return array( 'was' => 'Was ist das?', 'wie' => 'Wie entsteht es?', 'wozu' => 'Wozu ist es da?', 'weg' => 'Wenn man es wegdrückt' ); }

// Fest geschriebene Texte für die Gefühlsthemen
function mxav_fest() {
	return array(
		'wut' => array(
			'was' => 'Wut ist eine Kraft im Körper, die sich meldet, wenn etwas, das dir wichtig ist, übergangen oder verletzt wird: eine Grenze, ein Bedürfnis, dein Wert. Sie ist kein Fehler, sondern ein Signal mit Energie.',
			'wie' => 'Etwas geschieht, und ein Teil in dir erlebt es als Angriff oder Übergehen. Der Körper macht sofort Kraft frei: Hitze, Druck, Anspannung, der Impuls zu handeln. Darunter liegt oft eine Verletzung oder Angst, vor der die Wut wie ein Schutz steht.',
			'wozu' => 'Wut zeigt dir, wo deine Grenze ist, und gibt dir die Kraft, sie zu halten. Ihre andere Seite ist Entschlossenheit: klar sein, ohne zu verletzen.',
			'weg' => 'Wenn Wut nie sein durfte, geht sie nicht weg. Sie richtet sich nach innen (Anspannung, Selbstkritik, Erschöpfung) oder bricht später ungesteuert aus. Oft hat ein Aspekt gelernt, dass Wut gefährlich ist, zum Beispiel der Brave oder die Gefällige. Integrieren heißt: Die Wut darf da sein und eine Stimme bekommen, ohne dass sie das Steuer übernimmt.',
		),
		'trauer' => array(
			'was' => 'Trauer ist die natürliche Antwort auf einen Verlust: eines Menschen, einer Zeit, einer Hoffnung oder eines Teils von dir. Sie ist die Form, in der Liebe weiterlebt, wenn etwas fehlt.',
			'wie' => 'Etwas, woran dein Herz hing, ist nicht mehr da. Der Körper wird schwer, die Energie sinkt, Tränen oder Leere kommen. Auch alte, nie betrauerte Verluste melden sich später, oft ohne erkennbaren Anlass.',
			'wozu' => 'Trauer verarbeitet Abschied und macht Platz, ohne dass du vergessen musst. Ihre andere Seite ist Verbundenheit: Du darfst fühlen, was dir wichtig war.',
			'weg' => 'Nicht gefühlte Trauer wird schwer und bleibt im Körper hängen, manchmal als Müdigkeit, Härte oder Leere. Oft hält ein Aspekt sie zurück, der stark sein muss. Integrieren heißt: Sie darf in kleinen Portionen kommen und wieder gehen, ohne dass du darin verschwindest.',
		),
		'eifersucht' => array(
			'was' => 'Eifersucht und Neid zeigen dir, was du dir wünschst und dir selbst noch nicht zugestehst. Eifersucht fürchtet, etwas zu verlieren, Neid wünscht sich, was ein anderer hat.',
			'wie' => 'Du siehst, dass jemand etwas hat oder bekommt, und ein alter Satz springt an: Ich bekomme das nicht, ich bin weniger wert, ich werde verlassen. Der Körper antwortet mit Enge, Druck oder Unruhe.',
			'wozu' => 'Beide zeigen dir ein Bedürfnis: nach Nähe, Anerkennung, Sicherheit oder Raum. Ihre andere Seite ist das Zugestehen: Was du beim anderen siehst, darf auch zu dir gehören.',
			'weg' => 'Weggedrückt wird daraus oft Abwertung, Rückzug oder Kontrolle. Dahinter steht meist ein Aspekt, der Verlust fürchtet. Integrieren heißt: das Gefühl als Wegweiser lesen und fragen, was du dir eigentlich wünschst.',
		),
		'taubheit' => array(
			'was' => 'Nichts zu fühlen ist kein Mangel, sondern ein Schutz: Der Körper schaltet ab, wenn Fühlen früher zu viel war.',
			'wie' => 'Wenn Gefühle zu stark oder zu gefährlich waren, lernt das System, die Lautstärke herunterzudrehen. Das geschieht von selbst, oft sehr früh, und bleibt, bis es sich wieder sicher anfühlt.',
			'wozu' => 'Die Taubheit hat dich geschützt und dir geholfen zu funktionieren. Ihre andere Seite ist Lebendigkeit, die in kleinen Schritten zurückkommen kann.',
			'weg' => 'Wird Taubheit bekämpft, verstärkt sie sich meist. Sie öffnet sich eher, wenn du sie freundlich ansiehst und ganz klein anfängst: den Körper von außen beschreiben, Farbe, Form, Ort. Integrieren heißt: Der Teil, der abgeschaltet hat, bestimmt die Geschwindigkeit.',
		),
		'koerper' => array(
			'was' => 'Der Körper antwortet auf das, was wir erleben, bevor wir es in Worte fassen: mit Enge, Druck, Hitze, Anspannung. Diese Reaktionen sind eine Sprache.',
			'wie' => 'Ein Reiz trifft auf eine alte Erfahrung, das Nervensystem schaltet auf Schutz, und Muskeln und Atem folgen. Wiederholt sich das oft, bleibt die Spannung an einem Ort hängen.',
			'wozu' => 'Der Körper zeigt dir früher als der Kopf, dass etwas berührt wurde. Wer ihn lesen lernt, hat ein Messgerät für den Alltag. Seine andere Seite ist Entspannung und Weite.',
			'weg' => 'Überhörte Signale werden lauter, und Spannung, die nie beachtet wurde, wird zum Dauerzustand. Integrieren heißt: hinspüren, beschreiben und atmen, ohne sofort etwas wegmachen zu wollen.',
		),
		'ueberforderung' => array(
			'was' => 'Überforderung entsteht, wenn zu viel gleichzeitig von dir verlangt wird, von außen oder von den Stimmen in dir. Der Körper meldet es als Anspannung, Hektik oder Leere im Kopf.',
			'wie' => 'Mehrere Aspekte stellen gleichzeitig Forderungen: Pflicht, Perfektion, Helfen, Nicht-Nein-sagen-Können. Das System hat keine Wahl mehr, bleibt im Alarm oder schaltet ab.',
			'wozu' => 'Überforderung zeigt, dass Grenzen überschritten sind. Ihre andere Seite ist Priorität: eine Sache wählen und die anderen warten lassen.',
			'weg' => 'Wer sie überhört, läuft auf Reserve, bis nichts mehr geht. Integrieren heißt: zuerst den Körper beruhigen, dann hören, welche Stimmen gerade laut sind, und eine einzige wählen.',
		),
	);
}

// Text zu einem Thema: fest geschrieben, sonst der gespeicherte von Alma, sonst null
function mxav_text( $slug ) {
	$f = mxav_fest(); if ( isset( $f[ $slug ] ) ) { return $f[ $slug ]; }
	$g = get_option( 'mxav_v_' . $slug, null );
	if ( is_array( $g ) ) { foreach ( array_keys( mxav_teile() ) as $k ) { if ( '' === trim( (string) ( $g[ $k ] ?? '' ) ) ) { return null; } } return $g; }
	return null;
}
function mxav_gilt( $s ) {  if ( ! empty( $s['eigen'] ) || 'werkzeug' === ( $s['typ'] ?? '' ) ) { return false; } /* eigene Themen sind privat, ihr Text darf nicht für alle gespeichert werden */ return is_array( $s ) && ! empty( $s['id'] ) && in_array( (string) ( $s['typ'] ?? '' ), array( 'sitzung', 'positiv' ), true ); }

function mxav_inner( $t ) {
	$h = '';
	foreach ( mxav_teile() as $k => $titel ) { $h .= '<p style="margin:10px 0 2px"><b>' . esc_html( $titel ) . '</b></p><p style="margin:0">' . esc_html( (string) ( $t[ $k ] ?? '' ) ) . '</p>'; }
	return $h . '<p class="mxk-small" style="margin:12px 0 0">Nichts davon muss weg. Es geht darum, es zu erkennen, zu verstehen und dazugehören zu lassen.</p>';
}

// Die aufklappbare Karte „Erst verstehen“ (Start der Sitzung und Sitzungsansicht)
function mxav_html( $id, $s ) {
	if ( ! mxav_gilt( $s ) ) { return ''; }
	$st = 'background:#fff;color:#241800;border:1px solid #dcd2f3;border-radius:14px;padding:10px 14px;margin:10px 0';
	$t = mxav_text( (string) $id ); $kopf = '<summary style="cursor:pointer;font-weight:700;color:#241800">📖 Erst verstehen: ' . esc_html( (string) $s['titel'] ) . '</summary>';
	if ( $t ) { return '<details class="mxav" style="' . $st . '">' . $kopf . '<div style="color:#241800">' . mxav_inner( $t ) . '</div></details>'; }
	$u = admin_url( 'admin-ajax.php' ); $n = wp_create_nonce( 'mxtf_chat' );
	return '<details class="mxav" style="' . $st . '">' . $kopf . '<div style="color:#241800"><p style="margin:10px 0">Möchtest du erst kurz verstehen, worum es hier geht? Alma erklärt es dir in vier kleinen Abschnitten.</p><button type="button" class="mxk-btn" id="mxav-go">📖 Alma erklärt es mir</button><div id="mxav-out"></div></div></details>'
		. '<script>(function(){var b=document.getElementById("mxav-go"),o=document.getElementById("mxav-out");if(!b)return;b.addEventListener("click",function(){if(b.disabled)return;b.disabled=true;b.textContent="Einen Moment …";var f=new FormData();f.append("action","mxav_verstehen");f.append("_ajax_nonce",' . wp_json_encode( $n ) . ');f.append("s",' . wp_json_encode( (string) $id ) . ');fetch(' . wp_json_encode( $u ) . ',{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){if(j&&j.success){b.style.display="none";o.innerHTML=j.data.html}else{b.disabled=false;b.textContent="📖 Alma erklärt es mir";o.innerHTML="<p class=\"mxk-small\">"+((j&&j.data)||"Das hat gerade nicht geklappt.")+"</p>"}}).catch(function(){b.disabled=false;b.textContent="📖 Alma erklärt es mir";o.innerHTML="<p class=\"mxk-small\">Die Verbindung ist abgebrochen. Tippe nochmal.</p>"})})})();</script>';
}

// Alma schreibt die Karte einmal und speichert sie
function mxav_prompt_erkl( $s ) {
	return 'Du schreibst für die Matrixxer Academy eine kurze, verständliche Erklärung zum Thema „' . $s['titel'] . "“.\n"
		. 'Hintergrund zum Thema: ' . trim( (string) ( $s['erkl'] ?? '' ) . ' ' . (string) ( $s['impuls'] ?? '' ) ) . "\n\n"
		. "Regeln: Deutsch, per Du, warm, klar, ohne Fachsprache. Neutral formuliert, ohne Angaben zu einer bestimmten Person, damit sich jede und jeder darin wiederfindet. Keine Diagnosen, keine Hinweise auf Ärzte oder Therapie, keine Heilversprechen. Sicht der Matrixxer Lehre: Alles, was in uns ist, ist ein Anteil (Aspekt), der früher geschützt hat. Nichts wird bekämpft oder aufgelöst, es wird erkannt, verstanden und integriert. Der Beobachter schaut von außen darauf.\n\n"
		. "Gib genau vier Zeilen in dieser Form, jede mit zwei bis drei Sätzen (höchstens 60 Wörter):\n"
		. "WAS: Was ist das, kurz und verständlich erklärt.\nWIE: Wie entsteht es, was passiert im Körper und in den Gedanken.\nWOZU: Wozu ist oder war es gut (Schutz, Vorteil) und was ist seine andere Seite (Gegenpol).\nWEG: Was passiert, wenn man es wegdrückt oder nicht anschaut, und wie sieht Integrieren stattdessen aus.\n"
		. 'Keine Einleitung, keine Aufzählungszeichen, nichts anderes als diese vier Zeilen.';
}
add_action( 'wp_ajax_mxav_verstehen', function () {
	check_ajax_referer( 'mxtf_chat' ); if ( ! function_exists( 'mxtf_ok' ) || ! mxtf_ok() ) { wp_send_json_error( 'Kein Zugriff.' ); }
	$slug = sanitize_key( wp_unslash( $_POST['s'] ?? '' ) ); $alle = function_exists( 'mxtf_sitzungen' ) ? mxtf_sitzungen() : array();
	if ( ! isset( $alle[ $slug ] ) || ! mxav_gilt( $alle[ $slug ] ) ) { wp_send_json_error( 'Dazu gibt es keine Erklärung.' ); }
	$t = mxav_text( $slug );
	if ( ! $t ) {
		if ( ! function_exists( 'mxw_claude' ) ) { wp_send_json_error( 'Alma ist gerade nicht erreichbar.' ); }
		$r = mxw_claude( mxav_prompt_erkl( $alle[ $slug ] ), array( array( 'role' => 'user', 'content' => 'Schreibe die vier Zeilen jetzt.' ) ), 700, 'wandel' );
		if ( empty( $r[0] ) ) { wp_send_json_error( 'Alma konnte gerade nicht antworten. Versuch es später noch einmal.' ); }
		$t = array(); foreach ( array( 'was' => 'WAS', 'wie' => 'WIE', 'wozu' => 'WOZU', 'weg' => 'WEG' ) as $k => $m ) { if ( preg_match( '/^\s*' . $m . '\s*:\s*(.+)$/mu', (string) $r[1], $x ) ) { $t[ $k ] = mb_substr( trim( wp_strip_all_tags( $x[1] ) ), 0, 600 ); } }
		foreach ( array( 'was', 'wie', 'wozu', 'weg' ) as $k ) { if ( mb_strlen( (string) ( $t[ $k ] ?? '' ) ) < 20 ) { wp_send_json_error( 'Das hat leider nicht geklappt. Tippe bitte noch einmal.' ); } }
		update_option( 'mxav_v_' . $slug, $t, false );
	}
	wp_send_json_success( array( 'html' => mxav_inner( $t ) ) );
} );

// ---------------------------------------------------------------------------
// „Wie ist es gerade da?“ in den Schritten mit Situation und Gefühl
// ---------------------------------------------------------------------------
function mxav_schritte() { return array( 's2', 'g1', 'g2', 'ph2' ); }
function mxav_modi() {
	return array(
		'jetzt' => array( 'Ich spüre es gerade', 'Wir arbeiten jetzt im Körper, hier und heute.' ),
		'erinnern' => array( 'Ich erinnere mich an eine Situation', 'Wir gehen noch einmal in eine Situation aus letzter Zeit.' ),
		'selten' => array( 'Ich spüre es selten oder gar nicht', 'Wir lernen den Anteil ruhig kennen. Du musst nichts herbeiholen.' ),
	);
}
function mxav_modus_html( $id, $key, $z ) {
	if ( ! in_array( $key, mxav_schritte(), true ) ) { return ''; }
	$m = (string) ( $z['modus'] ?? '' ); $o = '<option value="">Bitte wählen</option>'; $hint = '';
	foreach ( mxav_modi() as $k => $x ) { $o .= '<option value="' . esc_attr( $k ) . '"' . selected( $m, $k, false ) . '>' . esc_html( $x[0] . ' – ' . $x[1] ) . '</option>'; if ( $k === $m ) { $hint = $x[1]; } }
	$u = admin_url( 'admin-ajax.php' ); $n = wp_create_nonce( 'mxtf_chat' );
	return '<div class="mxav-m" style="margin:10px 0 4px"><label for="mxav-md" style="display:block;font-weight:700;margin:0 0 4px">Wie ist das Gefühl gerade da?</label><select id="mxav-md" style="width:100%;max-width:100%;background:#fff!important;color:#241800!important;border:1px solid #cfc4ee;border-radius:10px;padding:8px">' . $o . '</select><p class="mxk-small" id="mxav-hint" style="margin:4px 0 0">' . esc_html( $hint ) . '</p></div>'
		. '<script>(function(){var s=document.getElementById("mxav-md"),h=document.getElementById("mxav-hint");if(!s)return;var T=' . wp_json_encode( array_map( function ( $x ) { return $x[1]; }, mxav_modi() ) ) . ';s.addEventListener("change",function(){h.textContent=T[s.value]||"";var f=new FormData();f.append("action","mxav_modus");f.append("_ajax_nonce",' . wp_json_encode( $n ) . ');f.append("s",' . wp_json_encode( (string) $id ) . ');f.append("m",s.value);fetch(' . wp_json_encode( $u ) . ',{method:"POST",body:f,credentials:"same-origin"}).catch(function(){})})})();</script>';
}
add_action( 'wp_ajax_mxav_modus', function () {
	check_ajax_referer( 'mxtf_chat' ); if ( ! function_exists( 'mxtf_ok' ) || ! mxtf_ok() || ! function_exists( 'mxtf_sess' ) ) { wp_send_json_error( 'Kein Zugriff.' ); }
	$id = sanitize_key( wp_unslash( $_POST['s'] ?? '' ) ); $m = sanitize_key( wp_unslash( $_POST['m'] ?? '' ) ); $all = mxtf_sess();
	if ( ! isset( $all[ $id ] ) || ( '' !== $m && ! isset( mxav_modi()[ $m ] ) ) ) { wp_send_json_error( 'Nicht gefunden.' ); }
	$all[ $id ]['modus'] = $m; mxtf_sess_save( $all ); wp_send_json_success( 1 );
} );

// Zusatz für Almas Anweisung in jedem Schritt der Sitzung
function mxav_prompt( $step, $z ) {
	$o = "\nFRAGT SIE, WAS ETWAS IST ODER WIE ES ENTSTEHT: Erkläre es in drei bis fünf verständlichen Sätzen (was es ist, wie es im Körper und in den Gedanken entsteht, wozu es da ist, was seine andere Seite ist, was passiert, wenn man es wegdrückt) und kehre danach zur Frage des Schritts zurück. Ohne Diagnosen und ohne Hinweise auf Ärzte.";
	$m = (string) ( $z['modus'] ?? '' ); if ( '' === $m ) { return $o; }
	if ( 'selten' === $m ) {
		if ( in_array( (string) ( $step[0] ?? '' ), mxav_schritte(), true ) ) {
			return $o . "\nSIE SPÜRT ES SELTEN ODER GAR NICHT: Das ist kein Mangel. Oft ist es weggedrückt oder ein Aspekt hält es zurück. Zwinge nichts herbei, frage nie „Warum fühlst du nichts?“ und bitte sie nicht, sich in ein Gefühl hineinzusteigern. Führe ruhig und immer nur mit einer Frage: (1) Wo hat sie es zuletzt weggedrückt, umgangen oder runtergeschluckt? (2) Was wäre passiert, wenn sie es gezeigt hätte? (3) Wenn dieser Anteil sprechen dürfte, was würde er sagen? (4) Was ist seine andere Seite, seine Stärke? (5) Eine kleine Erlaubnis für den Alltag, die zu ihr passt. Es wird nichts bekämpft oder aufgelöst: Der Anteil wird kennengelernt und darf dazugehören. Der Schritt ist erledigt, wenn sie ihn ein Stück kennengelernt hat, nicht erst, wenn sie ihn spürt.";
		}
		return $o . "\nSIE HAT GESAGT, DASS SIE DAS GEFÜHL SELTEN ODER GAR NICHT SPÜRT: Arbeite nicht mit einer akuten Situation, sondern mit dem, was ruhig erkennbar ist (Gedanken, Bilder, kleine Hinweise im Körper). Zwinge nichts.";
	}
	if ( 'jetzt' === $m && in_array( (string) ( $step[0] ?? '' ), mxav_schritte(), true ) ) { return $o . "\nSIE SPÜRT ES GERADE JETZT: Arbeite im Hier und Jetzt. Wo im Körper, wie stark (0 bis 10), dann atmen und hinschauen. Erkläre vorab nur das Nötigste."; }
	if ( 'erinnern' === $m && in_array( (string) ( $step[0] ?? '' ), mxav_schritte(), true ) ) { return $o . "\nSIE ERINNERT SICH AN EINE SITUATION: Lass sie die Situation kurz beschreiben und dann nachspüren, was damals im Körper war."; }
	return $o;
}
