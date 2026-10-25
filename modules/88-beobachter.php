<?php
/**
 * Matrixxer Core: Beobachter (Präfix mxbo_)
 * Kachel in der Community: Aspektwechsel zählen, Bewusstseinsbrüche, Realitätsbrüche und Realitätssprünge notieren,
 * dazu Wissen (Ego besteht aus Aspekten, der Beobachter) und Handwerkszeug. Nur die Person selbst sieht ihre Einträge.
 * Grundlage: Video "Die 12 Aspekte und Rollen" (Matrixxer) und Artikel von matrixblogger.de.
 */
defined( 'ABSPATH' ) || exit;

function mxbo_url() { return function_exists( 'mxco_url' ) ? mxco_url( array( 'ansicht' => 'beobachter' ) ) : home_url( '/community/?ansicht=beobachter' ); }
function mxbo_arten() {
	return array(
		'a' => array( '🎭', 'Aspektwechsel', 'Ich habe bemerkt, dass ich in eine andere Rolle gewechselt bin.' ),
		'b' => array( '🌀', 'Bewusstseinsbruch', 'Der Faden riss kurz: Zeitlücke, Fremdheit, Orientierungslosigkeit.' ),
		'r' => array( '⚡', 'Realitätsbruch', 'Etwas passte nicht ins Bild: Glitch, Déjà-vu, unmöglicher Zufall.' ),
		's' => array( '🔀', 'Realitätssprung', 'Etwas ist plötzlich anders als vorher: Ort, Ding, Erinnerung.' ),
	);
}
function mxbo_aspekte() {
	return array( 'Der Wütende', 'Der Ängstliche', 'Der Optimist', 'Der Pessimist', 'Der Tollpatsch', 'Der Verliebte', 'Der Streber', 'Der Clown', 'Der Schüchterne', 'Der Lügner', 'Der Helfer', 'Der Kontrollierende', 'Der Müde', 'Das Kind', 'Die Chef-Rolle', 'Die Partner-Rolle' );
}
function mxbo_alle( $uid ) { $e = get_user_meta( $uid, 'mxbo_e', true ); return is_array( $e ) ? $e : array(); }
function mxbo_speichern( $uid, $e ) { if ( count( $e ) > 800 ) { $e = array_slice( $e, -800 ); } update_user_meta( $uid, 'mxbo_e', array_values( $e ) ); }
function mxbo_tag( $ts ) { return wp_date( 'Y-m-d', (int) $ts ); }
function mxbo_zaehlen( $e, $von = '', $bis = '' ) {
	$z = array( 'a' => 0, 'b' => 0, 'r' => 0, 's' => 0 );
	foreach ( $e as $x ) { $d = mxbo_tag( $x['ts'] ); if ( ( '' !== $von && $d < $von ) || ( '' !== $bis && $d > $bis ) ) { continue; } if ( isset( $z[ $x['k'] ] ) ) { $z[ $x['k'] ]++; } }
	return $z;
}

// ---------------------------------------------------------------------------
// Eintragen und löschen (AJAX, nur eigene Daten)
// ---------------------------------------------------------------------------
add_action( 'wp_ajax_mxbo_add', function () {
	check_ajax_referer( 'mxbo', 'n' ); $uid = get_current_user_id(); if ( ! $uid ) { wp_send_json_error(); }
	$k = sanitize_key( $_POST['k'] ?? '' ); if ( ! isset( mxbo_arten()[ $k ] ) ) { wp_send_json_error(); }
	$w = mb_substr( trim( sanitize_text_field( wp_unslash( $_POST['w'] ?? '' ) ) ), 0, 60 ); $no = mb_substr( trim( sanitize_textarea_field( wp_unslash( $_POST['t'] ?? '' ) ) ), 0, 300 );
	$e = mxbo_alle( $uid ); $heute = mxbo_tag( time() ); $n = 0; foreach ( $e as $x ) { if ( mxbo_tag( $x['ts'] ) === $heute ) { $n++; } }
	if ( $n >= 150 ) { wp_send_json_error( 'Für heute reicht es. Bis morgen!' ); }
	$e[] = array( 'id' => substr( md5( $uid . microtime() ), 0, 10 ), 'ts' => time(), 'k' => $k, 'w' => $w, 't' => $no ); mxbo_speichern( $uid, $e );
	wp_send_json_success( array( 'heute' => mxbo_heute_html( $uid ), 'aus' => mxbo_auswertung_html( $uid ) ) );
} );
add_action( 'wp_ajax_mxbo_del', function () {
	check_ajax_referer( 'mxbo', 'n' ); $uid = get_current_user_id(); if ( ! $uid ) { wp_send_json_error(); }
	$id = preg_replace( '/[^a-f0-9]/', '', (string) ( $_POST['id'] ?? '' ) ); $e = array();
	foreach ( mxbo_alle( $uid ) as $x ) { if ( ( $x['id'] ?? '' ) !== $id ) { $e[] = $x; } }
	mxbo_speichern( $uid, $e ); wp_send_json_success( array( 'heute' => mxbo_heute_html( $uid ), 'aus' => mxbo_auswertung_html( $uid ) ) );
} );

// ---------------------------------------------------------------------------
// Darstellung
// ---------------------------------------------------------------------------
function mxbo_css() {
	static $f = false; if ( $f ) { return ''; } $f = true;
	return '<style>'
	. '.mxbo{color:#14112b;line-height:1.55;font-size:16px}.mxbo *{box-sizing:border-box}.mxbo h2{margin:0 0 4px;font-size:22px;color:#14112b}.mxbo h3{margin:0 0 8px;font-size:18px;color:#14112b}.mxbo h4{margin:12px 0 4px;font-size:16px;color:#14112b}.mxbo p{margin:0 0 10px}'
	. '.mxbo-lead{color:#5a567a;margin:0 0 14px!important}'
	. '.mxbo-nav{display:flex;gap:6px;margin:0 0 14px;padding:6px;border-radius:18px;background:linear-gradient(135deg,#2a1670,#5b34d1)}.mxbo-nav button{flex:1 1 0;min-width:0;min-height:44px;border:0;border-radius:13px;background:transparent;color:#e6e1ff;font-weight:700;font-size:14px;cursor:pointer;padding:6px 4px;line-height:1.15;box-shadow:none}.mxbo-nav button.on{background:#fff;color:#2a1670}'
	. '.mxbo-pane{display:none}.mxbo-pane.on{display:block}'
	. '.mxbo-card{background:#f5f3fb;border:1px solid #ddd5f6;border-radius:18px;padding:16px 16px 8px;margin:0 0 14px;color:#14112b}.mxbo-card.hell{background:#fff}'
	. '.mxbo-z{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:8px;margin:0 0 10px}.mxbo-z div{background:#fff;border:1px solid #ddd5f6;border-radius:14px;padding:8px 4px;text-align:center}.mxbo-z b{display:block;font-size:26px;line-height:1.1;color:#4b2fd0}.mxbo-z span{display:block;font-size:11.5px;color:#5a567a;line-height:1.2}.mxbo-z i{font-style:normal;font-size:18px}@media(max-width:560px){.mxbo-z{grid-template-columns:repeat(2,minmax(0,1fr))}.mxbo-z div{padding:8px 6px}}'
	. '.mxbo-chips{display:flex;flex-wrap:wrap;gap:6px;margin:0 0 10px}.mxbo-chips button{border:1px solid #b9a6f5;background:#fff;color:#4b2fd0;border-radius:999px;padding:7px 12px;font-size:14px;font-weight:600;cursor:pointer;min-height:36px;box-shadow:none}.mxbo-chips button.on{background:#7c4dff;color:#fff;border-color:#7c4dff}'
	. '.mxbo input[type=text],.mxbo textarea{width:100%;border:1px solid #cfc6f0;border-radius:12px;padding:10px 12px;font-size:16px;background:#fff;color:#14112b;margin:0 0 10px;font-family:inherit}.mxbo textarea{min-height:64px}'
	. '.mxbo-go{display:block;width:100%;min-height:48px;border:0;border-radius:14px;background:linear-gradient(135deg,#7c4dff,#4b2fd0);color:#fff;font-size:17px;font-weight:800;cursor:pointer;margin:0 0 12px;box-shadow:none}.mxbo-go.rot{background:linear-gradient(135deg,#d03a38,#a62523)}.mxbo-go.gold{background:linear-gradient(135deg,#c9a13b,#a47f1f)}'
	. '.mxbo-art{border-top:1px solid #ddd5f6;padding:12px 0 4px}.mxbo-art:first-child{border-top:0;padding-top:0}.mxbo-art small{display:block;color:#5a567a;margin:-4px 0 8px}'
	. '.mxbo-liste{list-style:none;margin:0 0 6px;padding:0}.mxbo-liste li{display:flex;gap:8px;align-items:flex-start;border-top:1px solid #e6e0fa;padding:9px 0}.mxbo-liste li:first-child{border-top:0}.mxbo-liste .ic{flex:none;font-size:20px;line-height:1.2}.mxbo-liste .tx{flex:1;min-width:0;overflow-wrap:anywhere}.mxbo-liste .tx small{display:block;color:#5a567a}.mxbo-liste .x{flex:none;width:34px;min-height:34px;border:0;border-radius:10px;background:#ece9f6;color:#6b6585;font-size:16px;cursor:pointer;padding:0;box-shadow:none}'
	. '.mxbo-tip{background:#fff7e0;border:1px solid #ecd48a;border-radius:14px;padding:10px 12px;margin:0 0 12px;font-size:15px;color:#4a3b05}.mxbo-warn{background:#eef4ff;border:1px solid #bcd0f5;border-radius:14px;padding:10px 12px;margin:0 0 12px;font-size:15px;color:#1c2f57}'
	. '.mxbo-steps{margin:0 0 10px;padding-left:20px}.mxbo-steps li{margin:0 0 6px}'
	. '.mxbo-tab{width:100%;border-collapse:collapse;font-size:14px;margin:0 0 10px}.mxbo-tab th,.mxbo-tab td{padding:6px 4px;text-align:center;border-bottom:1px solid #e6e0fa}.mxbo-tab th:first-child,.mxbo-tab td:first-child{text-align:left}'
	. '.mxbo-bar{display:flex;align-items:center;gap:8px;margin:0 0 6px}.mxbo-bar span{flex:0 0 46%;min-width:0;font-size:14px;overflow-wrap:anywhere}.mxbo-bar i{display:block;height:10px;border-radius:99px;background:linear-gradient(90deg,#7c4dff,#c9a13b)}.mxbo-bar b{font-size:13px;color:#4b2fd0}'
	. '.mxbo details{background:#fff;border:1px solid #ddd5f6;border-radius:14px;margin:0 0 10px;padding:0}.mxbo summary{cursor:pointer;padding:13px 14px;font-weight:700;list-style:none}.mxbo summary::-webkit-details-marker{display:none}.mxbo summary:after{content:"+";float:right;font-size:20px;line-height:1;color:#7c4dff}.mxbo details[open] summary:after{content:"\2212"}.mxbo details>div{padding:0 14px 8px}'
	. '.mxbo a{color:#4b2fd0}.mxbo-q{font-size:14px;color:#5a567a}'
	. '</style>';
}

function mxbo_heute_html( $uid ) {
	$e = mxbo_alle( $uid ); $heute = mxbo_tag( time() ); $z = mxbo_zaehlen( $e, $heute, $heute ); $arten = mxbo_arten();
	$h = '<div class="mxbo-z">';
	foreach ( $arten as $k => $a ) { $h .= '<div><i>' . $a[0] . '</i><b>' . (int) $z[ $k ] . '</b><span>' . esc_html( $a[1] ) . '</span></div>'; }
	$h .= '</div>';
	$heut = array_reverse( array_filter( $e, function ( $x ) use ( $heute ) { return mxbo_tag( $x['ts'] ) === $heute; } ) );
	if ( ! $heut ) { return $h . '<p class="mxbo-q">Heute ist noch nichts eingetragen. Ein Eintrag dauert nur ein paar Sekunden.</p>'; }
	$h .= '<ul class="mxbo-liste">';
	foreach ( $heut as $x ) {
		$a = $arten[ $x['k'] ] ?? array( '•', '' );
		$h .= '<li><span class="ic">' . $a[0] . '</span><span class="tx"><b>' . esc_html( $a[1] ) . '</b>' . ( '' !== $x['w'] ? ': ' . esc_html( $x['w'] ) : '' ) . '<small>' . esc_html( wp_date( 'H:i', (int) $x['ts'] ) ) . ' Uhr' . ( '' !== $x['t'] ? ' · ' . esc_html( $x['t'] ) : '' ) . '</small></span><button type="button" class="x" data-id="' . esc_attr( $x['id'] ) . '" aria-label="Eintrag löschen">✕</button></li>';
	}
	return $h . '</ul>';
}

function mxbo_auswertung_html( $uid ) {
	$e = mxbo_alle( $uid ); $arten = mxbo_arten(); $t0 = strtotime( mxbo_tag( time() ) . ' 12:00:00 UTC' );
	$h = '<h3>Letzte 7 Tage</h3><table class="mxbo-tab"><tr><th>Tag</th>';
	foreach ( $arten as $a ) { $h .= '<th title="' . esc_attr( $a[1] ) . '">' . $a[0] . '</th>'; }
	$h .= '</tr>';
	for ( $i = 0; $i < 7; $i++ ) { $d = gmdate( 'Y-m-d', $t0 - $i * DAY_IN_SECONDS ); $z = mxbo_zaehlen( $e, $d, $d ); $h .= '<tr><td>' . esc_html( 0 === $i ? 'Heute' : wp_date( 'D j.n.', strtotime( $d . ' 12:00:00 UTC' ) ) ) . '</td>'; foreach ( $arten as $k => $a ) { $h .= '<td>' . ( $z[ $k ] ? '<b>' . (int) $z[ $k ] . '</b>' : '·' ) . '</td>'; } $h .= '</tr>'; }
	$h .= '</table>';
	$ges = mxbo_zaehlen( $e ); $h .= '<p><b>Insgesamt:</b> ' . (int) $ges['a'] . ' Aspektwechsel · ' . (int) $ges['b'] . ' Bewusstseinsbrüche · ' . (int) $ges['r'] . ' Realitätsbrüche · ' . (int) $ges['s'] . ' Realitätssprünge</p>';
	$von = gmdate( 'Y-m-d', $t0 - 29 * DAY_IN_SECONDS ); $top = array();
	foreach ( $e as $x ) { if ( 'a' === $x['k'] && '' !== $x['w'] && mxbo_tag( $x['ts'] ) >= $von ) { $top[ $x['w'] ] = ( $top[ $x['w'] ] ?? 0 ) + 1; } }
	arsort( $top ); $top = array_slice( $top, 0, 6, true );
	if ( $top ) {
		$h .= '<h3>Deine häufigsten Aspekte (30 Tage)</h3><p class="mxbo-q">Das sind die Kammern deines Rades, die du am meisten anwählst.</p>'; $max = max( $top );
		foreach ( $top as $nm => $n ) { $h .= '<div class="mxbo-bar"><span>' . esc_html( $nm ) . '</span><i style="width:' . (int) round( 40 * $n / $max ) . '%"></i><b>' . (int) $n . '</b></div>'; }
	} else { $h .= '<p class="mxbo-q">Sobald du Aspekte mit Namen einträgst, siehst du hier, welche du am häufigsten anwählst.</p>'; }
	$bru = array_filter( $e, function ( $x ) { return in_array( $x['k'], array( 'b', 'r', 's' ), true ); } );
	if ( $bru ) {
		$h .= '<h3>Letzte Brüche und Sprünge</h3><ul class="mxbo-liste">'; $n = 0;
		foreach ( array_reverse( $bru ) as $x ) { if ( ++$n > 8 ) { break; } $a = $arten[ $x['k'] ]; $h .= '<li><span class="ic">' . $a[0] . '</span><span class="tx"><b>' . esc_html( $a[1] ) . '</b> · ' . esc_html( wp_date( 'j.n. H:i', (int) $x['ts'] ) ) . ( '' !== $x['w'] ? '<small>' . esc_html( $x['w'] ) . '</small>' : '' ) . ( '' !== $x['t'] ? '<small>' . esc_html( $x['t'] ) . '</small>' : '' ) . '</span></li>'; }
		$h .= '</ul>';
	}
	return $h;
}

function mxbo_beobachten_html( $uid ) {
	$chips = ''; foreach ( mxbo_aspekte() as $a ) { $chips .= '<button type="button" data-w="' . esc_attr( $a ) . '">' . esc_html( $a ) . '</button>'; }
	$h = '<div class="mxbo-card"><div class="mxbo-art"><h3>🎭 Aspekt gewechselt</h3><small>Du bemerkst, dass du gerade eine andere Rolle trägst: andere Stimme, anderer Ausdruck, andere Stimmung. Wähle den Aspekt aus, wenn du ihn benennen kannst. Wenn nicht, trage einfach +1 ein.</small>'
		. '<div class="mxbo-chips" id="mxbo-chips">' . $chips . '</div><input type="text" id="mxbo-eigen" maxlength="60" placeholder="Anderer Aspekt (zum Beispiel: Die Perfektionistin)" aria-label="Anderer Aspekt"><button type="button" class="mxbo-go" data-k="a">+1 Aspektwechsel eintragen</button></div></div>';
	$h .= '<div class="mxbo-card"><h3>Brüche und Sprünge</h3><p class="mxbo-q">Schreib kurz dazu, was genau war. Das hilft dir später, Muster zu erkennen. Nichts muss gedeutet werden.</p><textarea id="mxbo-notiz" maxlength="300" placeholder="Was war los? (Ort, Uhrzeit, was war vorher anders?)" aria-label="Notiz"></textarea>';
	foreach ( array( 'b' => '', 'r' => 'rot', 's' => 'gold' ) as $k => $cl ) { $a = mxbo_arten()[ $k ]; $h .= '<button type="button" class="mxbo-go ' . $cl . '" data-k="' . $k . '">' . $a[0] . ' ' . esc_html( $a[1] ) . ' eintragen</button><p class="mxbo-q" style="margin:-6px 0 12px">' . esc_html( $a[2] ) . '</p>'; }
	$h .= '</div>';
	$h .= '<div class="mxbo-card hell"><h3>Heute beobachtet</h3><div id="mxbo-heute">' . mxbo_heute_html( $uid ) . '</div></div>';
	return $h;
}

function mxbo_verstehen_html() {
	return '<div class="mxbo-card hell"><h3>Du bist nicht dein Ego</h3>'
	. '<p>Jeder kennt das Ego. Aus unserer Sicht besteht es aus vielen <b>Aspekten</b>, also Rollen und Charakterzügen: der Wütende, der Ängstliche, der Optimist, der Tollpatsch, der Verliebte. Je nach Situation wählt dein Ego einen davon an. Das geschieht meist, ohne dass du es merkst.</p>'
	. '<p>Du kennst das: Mit deinem Partner sprichst du anders als mit deinem Chef, bei einer Behörde wieder anders. Die Stimme, der Gesichtsausdruck, die Haltung und sogar das Gefühl ändern sich. Du trägst dann eine andere Rolle, als wärst du kurz ein anderer Mensch.</p></div>'
	. '<div class="mxbo-card hell"><h3>Das Rad mit den 12 Kammern</h3>'
	. '<p>Stell dir ein Roulette-Rad mit 12 Kammern vor. Aus diesen wählst du im Alltag ständig die Rolle, die du gerade brauchst. Meist sind es <b>vier Hauptaspekte</b> und <b>acht Nebenaspekte</b>. Mit den vier Hauptaspekten meisterst du den Alltag. In Wahrheit gibt es viel mehr: Nicki hat in der Dissoziation eine riesige „Halle der Aspekte“ mit Hunderten Aspekten gesehen. Jeder bringt eine eigene Fähigkeit mit.</p>'
	. '<h4>Wie kommen die Aspekte aufs Rad?</h4><p>Schon als Kind lernst du, welcher Aspekt bei anderen etwas auslöst, was dir Vorteile bringt. Wer mit dem Schüchternen oder dem Tollpatsch Sympathie bekam, nimmt diesen Aspekt mit ins Erwachsenenleben. Das Ego wählt, was den größten Vorteil verspricht.</p>'
	. '<h4>Jeder Aspekt hat zwei Seiten</h4><p>Wut gibt dir Energie, kann aber andere abschrecken. Der Optimist beflügelt andere, wirkt aber manchmal naiv. Der Pessimist wirkt klug, trägt aber oft eine versteckte Hoffnung. Es geht nicht darum, Aspekte zu bewerten oder wegzumachen. Es geht darum, sie kennenzulernen und bewusst zu wählen.</p></div>'
	. '<div class="mxbo-card hell"><h3>Der Beobachter</h3>'
	. '<p>Der <b>Beobachter</b> ist der Teil in dir, der zusieht, ohne zu bewerten. Er identifiziert sich nicht mit dem, was gerade läuft: nicht mit der Wut, nicht mit der Angst, nicht mit dem Gedanken. Er bemerkt nur: „Aha, jetzt ist der Wütende am Steuer.“</p>'
	. '<p>In der spirituellen Dissoziation ist es das Ziel, diesen Beobachter zu erreichen. Von dort aus siehst du die Welt, wie sie ist, jenseits aller Vorurteile und Erwartungen, die dir von Kindheit an beigebracht wurden. Das üben wir hier in klein: im Alltag, ohne Technik, ohne Vorkenntnisse.</p>'
	. '<div class="mxbo-tip"><b>Der erste Schritt:</b> Mach dir bewusst, welchen Aspekt du in welcher Situation anwählst. Das reicht. Zählen hilft dabei, denn was du zählst, bemerkst du.</div></div>'
	. '<div class="mxbo-card hell"><h3>Bewusstseinsbrüche, Realitätsbrüche und Realitätssprünge</h3>'
	. '<p>Wer beobachtet, bemerkt irgendwann Momente, in denen etwas nicht ganz glatt läuft. Wir unterscheiden drei Arten. Das ist unsere persönliche Sicht und Erfahrung, kein Anspruch auf absolute Wahrheit.</p>'
	. '<details><summary>🌀 Bewusstseinsbruch</summary><div><p>Dein Bewusstsein „reißt“ für einen Moment. Typisch: eine <b>Zeitlücke</b> („Wo ist die Zeit hin?“), ein Augenblick plötzlicher <b>Fremdheit oder Orientierungslosigkeit</b>, ein Aussetzer nach dem Aufwachen, in dem du nicht weißt, wo oder wer du gerade bist.</p><p>Solche Momente sind für den Beobachter wertvoll, denn der Autopilot ist kurz aus. Statt sie zu übergehen, halte kurz inne und notiere sie.</p></div></details>'
	. '<details><summary>⚡ Realitätsbruch</summary><div><p>Etwas passt nicht ins Bild, es wirkt wie ein <b>Fehler in der Matrix</b>: ein starkes <b>Déjà-vu</b>, ein <b>unmöglicher Zufall</b>, mehrere Menschen in derselben Kleidung, Menschen, die sich auf einmal sonderbar verhalten, oder plötzlich reden alle um dich herum über dasselbe Thema.</p></div></details>'
	. '<details><summary>🔀 Realitätssprung</summary><div><p>Du merkst, dass etwas <b>anders ist als vorher</b>: ein Gegenstand, ein Ort, eine Aussage, an die du dich anders erinnerst. Aus unserer Sicht kann das ein Wechsel der Zeitlinie sein, ein „Reality Shift“. Bekannt ist der Mandela-Effekt: Viele erinnern sich an etwas anders, als es heute ist.</p><p>Bei kollektiven Wechseln fällt es kaum auf, weil die neue Version sofort selbstverständlich wirkt. Darum gilt: <b>sofort aufschreiben</b>, mit Datum, und wenn möglich mit Beleg (Foto, Nachricht).</p></div></details>'
	. '<div class="mxbo-warn"><b>Nüchtern bleiben:</b> Unsere Erinnerung kann uns täuschen. Deshalb sammeln wir erst, ohne zu deuten. Nach ein paar Wochen siehst du in der Auswertung, ob sich ein Muster zeigt. Wenn dich solche Erlebnisse ängstigen oder du dich im Alltag beeinträchtigt fühlst, sprich bitte mit einer Ärztin, einem Arzt oder einer Therapeutin. Das ist kein Widerspruch zu Spiritualität.</div></div>'
	. '<div class="mxbo-card hell"><h3>Mehr dazu</h3><p>Hintergründe von Jonathan und Nicki:</p><ul class="mxbo-steps">'
	. '<li><a href="https://youtu.be/biazZrY5FJQ" target="_blank" rel="noopener">Video: Die 12 Aspekte und Rollen (Teil 1)</a></li>'
	. '<li><a href="https://www.matrixblogger.de/die-dissoziation/" target="_blank" rel="noopener">Technik: Die Dissoziation und der Beobachter</a></li>'
	. '<li><a href="https://www.matrixblogger.de/zeitlinienwechsel-und-realitaet-veraendern-mit-dissoziation/" target="_blank" rel="noopener">Zeitlinienwechsel und Realität verändern</a></li>'
	. '<li><a href="https://www.matrixblogger.de/verblueffende-fehler-in-der-matrix-anomalien/" target="_blank" rel="noopener">Fehler und Anomalien in der Matrix</a></li>'
	. '<li><a href="https://www.matrixblogger.de/fuer-anfaenger-was-ist-dissoziation-was-ist-spirituelle-dissoziation/" target="_blank" rel="noopener">Für Anfänger: Was ist spirituelle Dissoziation?</a></li></ul></div>';
}

function mxbo_werkzeug_html() {
	return '<p class="mxbo-lead">Kleine Übungen, mit denen du zum Beobachter wirst. Such dir eine aus und bleib eine Woche dabei.</p>'
	. '<div class="mxbo-card hell"><details open><summary>1. Der 3-Sekunden-Stopp</summary><div><ol class="mxbo-steps"><li>Halte mehrmals am Tag kurz inne, zum Beispiel beim Türöffnen, vor einem Gespräch oder beim Griff zum Handy.</li><li>Frage dich: <b>„Wer ist gerade am Steuer?“</b></li><li>Prüfe: Wie klingt meine Stimme? Wie ist meine Haltung? Welche Stimmung ist da?</li><li>Benenne den Aspekt, wenn du kannst, und trage ihn unter „Beobachten“ ein.</li></ol></div></details>'
	. '<details><summary>2. „Ich bemerke, dass …“</summary><div><p>Sag dir innerlich: <b>„Ich bemerke, dass ich wütend werde.“</b> oder <b>„Ich bemerke, dass ich denke …“</b>. Dieser kleine Zusatz schafft Abstand. Du bist nicht die Wut, du siehst sie.</p></div></details>'
	. '<details><summary>3. Gedanken wie Wolken (5 Minuten)</summary><div><ol class="mxbo-steps"><li>Setz dich ruhig hin und atme ein paar Mal tief durch.</li><li>Beobachte deine Gedanken wie Wolken, die vorbeiziehen.</li><li>Du musst nichts stoppen und nichts bewerten. Sag dir nur: „Ich bemerke, dass ich denke …“.</li><li>Geräusche, Müdigkeit oder Unruhe sind normal. Bewerte auch sie nicht und mach einfach weiter.</li></ol></div></details>'
	. '<details><summary>4. Einen Menschen beobachten (der leichteste Einstieg)</summary><div><p>Im Außen ist es oft leichter als bei dir selbst. Such dir <b>einen</b> Menschen aus: Partner, Mutter, Bruder, Kollege. Achte einen Tag lang darauf, wie er sich verändert, wenn er mit verschiedenen Menschen spricht oder wenn er wütend, verliebt oder müde ist: die Stimme, das Gesicht, die Haltung. Du erkennst im Außen, was du in dir trägst.</p></div></details>'
	. '<details><summary>5. Sich beim Sprechen zuhören</summary><div><p>Hör dir in einem Gespräch selbst zu und versuch, dich von außen zu sehen. Wie klingt deine Stimme gerade? Dadurch gerät der automatische Fluss ins Stocken, und du bist für einen Moment im Beobachter.</p></div></details>'
	. '<details><summary>6. Die Wechselstellen finden</summary><div><p>Aspekte wechseln oft an Schwellen: wenn du zur Arbeit kommst, nach Hause kommst, das Telefon klingelt oder jemand den Raum betritt. Wähle zwei Schwellen aus und achte nur auf diese. Zähle dort deine Wechsel.</p></div></details>'
	. '<details><summary>7. Der Abend-Rückblick (3 Minuten)</summary><div><ol class="mxbo-steps"><li>Welche drei Aspekte waren heute am häufigsten am Steuer?</li><li>Was haben sie dir gebracht (Vorteil) und was gekostet (Nachteil)?</li><li>Welchen Aspekt möchtest du morgen bewusst anwählen?</li></ol><p>Schau danach in die Auswertung. So wird aus dem Gefühl ein Bild.</p></div></details>'
	. '<details><summary>8. Momente der Fremdheit nutzen</summary><div><p>Wenn du kurz orientierungslos bist (zum Beispiel nach dem Aufwachen), geh nicht gleich weiter. Schließe die Augen und versuche dich zu erinnern, was gerade eben war. Bleib einen Atemzug lang in diesem Zwischenraum und trage ihn danach als Bewusstseinsbruch ein.</p></div></details>'
	. '<details><summary>9. Brüche und Sprünge richtig notieren</summary><div><ol class="mxbo-steps"><li>Sofort eintragen, solange du dich genau erinnerst.</li><li>Was genau? Ort, Uhrzeit, wer war dabei?</li><li>Was war vorher anders (oder woran erinnerst du dich anders)?</li><li>Wenn möglich: Foto, Nachricht oder eine Person fragen, ob sie es auch so kennt.</li><li>Noch nicht deuten. Lies deine Einträge nach einer Woche noch einmal.</li></ol></div></details>'
	. '<details><summary>10. Wenn es unangenehm wird</summary><div><ol class="mxbo-steps"><li>Öffne die Augen und spüre deine Füße am Boden.</li><li>Benenne fünf Dinge, die du siehst.</li><li>Trink ein Glas Wasser und atme langsam aus.</li><li>Bleib in der Gegenwart. Der Zustand geht vorüber.</li><li>Wenn Angst oder Verwirrung bleiben, sprich mit einer Vertrauensperson oder einer Fachperson.</li></ol></div></details></div>';
}

function mxbo_html() {
	$uid = get_current_user_id(); if ( ! $uid ) { return ''; }
	$js = '<script>(function(){var R=document.getElementById("mxbo");if(!R||R.getAttribute("data-js"))return;R.setAttribute("data-js","1");var U=' . wp_json_encode( admin_url( 'admin-ajax.php' ) ) . ',N=' . wp_json_encode( wp_create_nonce( 'mxbo' ) ) . ';'
		. 'function tab(n){R.querySelectorAll(".mxbo-nav button").forEach(function(b){b.classList.toggle("on",b.getAttribute("data-t")===n)});R.querySelectorAll(".mxbo-pane").forEach(function(p){p.classList.toggle("on",p.getAttribute("data-t")===n)});try{sessionStorage.setItem("mxbo_tab",n)}catch(e){}}'
		. 'R.querySelector(".mxbo-nav").addEventListener("click",function(e){var b=e.target.closest("button[data-t]");if(b)tab(b.getAttribute("data-t"))});'
		. 'var t0="beobachten";try{t0=sessionStorage.getItem("mxbo_tab")||t0}catch(e){}tab(t0);'
		. 'var sel="";var ch=document.getElementById("mxbo-chips");if(ch)ch.addEventListener("click",function(e){var b=e.target.closest("button");if(!b)return;var on=b.classList.contains("on");ch.querySelectorAll("button").forEach(function(x){x.classList.remove("on")});if(!on){b.classList.add("on");sel=b.getAttribute("data-w")}else sel="";var eg=document.getElementById("mxbo-eigen");if(eg&&!on)eg.value=""});'
		. 'function send(f){var x=new FormData();for(var k in f)x.append(k,f[k]);x.append("n",N);return fetch(U,{method:"POST",body:x,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){if(j&&j.success){document.getElementById("mxbo-heute").innerHTML=j.data.heute;var a=document.getElementById("mxbo-aus");if(a)a.innerHTML=j.data.aus;return true}alert(j&&j.data?j.data:"Das hat leider nicht geklappt. Bitte lade die Seite neu.");return false}).catch(function(){alert("Keine Verbindung. Bitte versuche es gleich noch einmal.");return false})}'
		. 'R.addEventListener("click",function(e){var g=e.target.closest(".mxbo-go");if(g){e.preventDefault();var k=g.getAttribute("data-k"),w="",t="";if(k==="a"){var eg=document.getElementById("mxbo-eigen");w=(eg&&eg.value.trim())||sel}else{var nt=document.getElementById("mxbo-notiz");t=nt?nt.value.trim():""}g.disabled=true;send({action:"mxbo_add",k:k,w:w,t:t}).then(function(ok){g.disabled=false;if(ok){if(k==="a"){sel="";var eg2=document.getElementById("mxbo-eigen");if(eg2)eg2.value="";R.querySelectorAll("#mxbo-chips button").forEach(function(x){x.classList.remove("on")})}else{var n2=document.getElementById("mxbo-notiz");if(n2)n2.value=""}var o=g.textContent;g.textContent="✅ Eingetragen";setTimeout(function(){g.textContent=o},1400)}});return}'
		. 'var d=e.target.closest(".x[data-id]");if(d){e.preventDefault();if(confirm("Eintrag löschen?"))send({action:"mxbo_del",id:d.getAttribute("data-id")})}});'
		. '})();</script>';
	return mxbo_css() . '<div class="mxbo" id="mxbo"><h2>🎭 Beobachter</h2><p class="mxbo-lead">Werde zum Beobachter deiner selbst: Wie oft wechselst du deine Aspekte? Wann reißt der Faden oder springt die Realität? Nur du siehst deine Einträge.</p>'
		. '<div class="mxbo-nav" role="tablist"><button type="button" data-t="beobachten">Beobachten</button><button type="button" data-t="verstehen">Verstehen</button><button type="button" data-t="werkzeug">Werkzeug</button><button type="button" data-t="auswertung">Auswertung</button></div>'
		. '<div class="mxbo-pane" data-t="beobachten">' . mxbo_beobachten_html( $uid ) . '</div>'
		. '<div class="mxbo-pane" data-t="verstehen">' . mxbo_verstehen_html() . '</div>'
		. '<div class="mxbo-pane" data-t="werkzeug">' . mxbo_werkzeug_html() . '</div>'
		. '<div class="mxbo-pane" data-t="auswertung"><div class="mxbo-card hell" id="mxbo-aus">' . mxbo_auswertung_html( $uid ) . '</div></div>'
		. '<p class="mxk-small" style="text-align:center;margin:14px 0 4px">🔒 Nur du siehst deine Einträge.</p></div>' . $js;
}

// In die Community einhängen (Reiter/Kachel hinter dem Nachtlabor)
add_filter( 'mxco_tabs', function ( $t ) {
	$e = array( 'Beobachter', mxbo_url() ); $n = array();
	foreach ( $t as $k => $x ) { $n[ $k ] = $x; if ( 'nachtlabor' === $k ) { $n['beobachter'] = $e; } }
	return isset( $n['beobachter'] ) ? $n : $t + array( 'beobachter' => $e );
}, 25 );
add_filter( 'mxco_ansicht', function ( $x, $ans, $uid ) { return 'beobachter' === $ans ? mxbo_html() : $x; }, 10, 3 );
add_action( 'delete_user', function ( $uid ) { delete_user_meta( $uid, 'mxbo_e' ); } );
