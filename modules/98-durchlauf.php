<?php
/**
 * Matrixxer Core: Durchlauf (Präfix mxdl_), Test, nur für Administratoren.
 * Dritter Reiter in der Kachel Beobachter (neben Aspekte und Realitätssprünge): ein geführter Weg durch
 * 1 Eintragen (Aspektwechsel), 2 Glaubenssatz, 3 Trigger, 4 Integration (Gespräch mit dem Aspekt) und 5 Auswertung mit den KI-Hilfen.
 * Jeder Schritt speichert sofort und über dieselben Wege wie die einzelnen Reiter (mxbo_add, mxbo_gadd, mxbo_tadd, mxbo_vadd),
 * mit denselben Feldern. Es gibt kein Zwischenlager: was gespeichert ist, steht in den normalen Reitern. Nichts geht verloren.
 * Die KI-Hilfen sind die vorhandenen: Standardaspekt-Vorschlag, Reaktions-Vorschlag, Selbsterkenntnis (Modul 97).
 */
defined( 'ABSPATH' ) || exit;

function mxdl_ok() {
	return is_user_logged_in() && current_user_can( 'manage_options' ) && function_exists( 'mxbo_alle' ) && function_exists( 'mxbo_select' ) && function_exists( 'mxbo_sit_kacheln' )
		&& function_exists( 'mxbo_gruppen_kacheln' ) && function_exists( 'mxbo_glaub_themen' ) && function_exists( 'mxbo_fuehr_blk' ) && function_exists( 'mxbo_t_optionen' );
}
// Reihenfolge der Schritte (Schlüssel = data-s im Reiter)
function mxdl_schritte() {
	return array( 'eintragen' => array( '🎭', 'Eintragen' ), 'glaub' => array( '💭', 'Glaubenssatz' ), 'trigger' => array( '⚡', 'Trigger' ), 'fuehr' => array( '🤝', 'Integration' ), 'ende' => array( '🔎', 'Auswertung' ) );
}
function mxdl_kopf( $k ) {
	$s = mxdl_schritte(); $i = 0; foreach ( $s as $key => $d ) { $i++; if ( $key === $k ) { break; } }
	return '<div class="mxdl-kopf"><span>Schritt ' . (int) $i . ' von ' . count( $s ) . '</span><b>' . $s[ $k ][0] . ' ' . esc_html( $s[ $k ][1] ) . '</b></div><div class="mxdl-bar"><i style="width:' . (int) round( 100 * $i / count( $s ) ) . '%"></i></div>';
}
function mxdl_q( $t, $frei = false ) { return '<p class="mxbo-q" style="margin:8px 0 4px"><b>' . esc_html( $t ) . '</b>' . ( $frei ? ' <span style="font-weight:400">(freiwillig)</span>' : '' ) . '</p>'; }
function mxdl_h( $t ) { return '<p class="mxdl-hint">' . $t . '</p>'; }
function mxdl_nav( $zurueck, $weiter, $skip = '' ) {
	return '<div class="mxdl-nav">' . ( $zurueck ? '<button type="button" class="mxdl-go zw" data-dl="to" data-to="' . esc_attr( $zurueck ) . '">← Zurück</button>' : '' ) . ( $skip ? '<button type="button" class="mxdl-go zw" data-dl="to" data-to="' . esc_attr( $weiter ) . '">' . esc_html( $skip ) . ' →</button>' : '' ) . '</div>';
}

// ---- Schritt 1: Eintragen (Aspektwechsel), dieselben Felder wie im Reiter Eintragen ----------------
function mxdl_s1() {
	$asp = array_merge( array( '👁 Beobachter (Oberaspekt)' ), mxbo_aspekte() );
	return '<div class="mxbo-card mxdl-k1">' . mxdl_kopf( 'eintragen' )
		. mxdl_h( 'Der Durchlauf führt dich Schritt für Schritt durch das, was zusammengehört: Aspekt, Glaubenssatz, Trigger und das Gespräch mit dem Aspekt. Jeder Schritt wird sofort gespeichert und steht danach auch in den normalen Reitern. Du kannst jeden Schritt überspringen und jederzeit aufhören.' )
		. mxdl_q( 'In welchem Aspekt bist du gerade oder in welchen hast du gewechselt?' ) . mxbo_select( 'mxdl-asp', $asp, 'Aspekt auswählen …' )
		. mxdl_h( '<b>👁 Beobachter (Oberaspekt):</b> Wähle ihn, wenn du das Erlebte aus der übergeordneten Position wahrnimmst, also zusiehst, ohne dich mit einem Aspekt zu identifizieren.' )
		. '<input type="text" id="mxdl-eigen" maxlength="200" placeholder="Oder selbst eintragen (zum Beispiel: Die Perfektionistin)" aria-label="Anderer Aspekt">'
		. '<div id="mxdl-oa-w" style="display:none;margin:6px 0 0">' . mxdl_h( 'Zu welchem Standardaspekt gehört dein eigener Aspekt? Dein Name bleibt, die Auswertung kann ihn so zusammenfassen.' ) . mxbo_select( 'mxdl-oa', mxbo_aspekte(), 'Standardaspekt (freiwillig)' )
		. '<button type="button" class="mxdl-go zw mxdl-sm" data-dl="oavor">✨ KI-Vorschlag holen</button> <span class="mxbo-q" id="mxdl-oa-m"></span></div>'
		. mxdl_q( 'Wo, mit wem oder wann?', true ) . mxbo_sit_kacheln( 'mxdl-sit' ) . '<input type="text" id="mxdl-sit-e" maxlength="200" placeholder="Oder selbst eintragen: Ort, Person, Zeitpunkt" aria-label="Oder selbst eintragen">'
		. mxdl_q( '📝 Meine Beobachtung', true ) . '<textarea id="mxdl-note" maxlength="1000" rows="4" placeholder="Was ist dir aufgefallen, bei dir oder bei anderen Menschen?"></textarea>'
		. '<details class="mxbo-nach" style="margin:6px 0 10px"><summary style="cursor:pointer;font-weight:700;color:#4b2fd0;padding:6px 0">🕐 Von einem früheren Tag nachtragen</summary>' . mxdl_h( 'Hast du an einem anderen Tag einen Wechsel bemerkt und nicht eingetragen? Wähle hier den Tag. Leer lassen = jetzt.' )
		. '<div style="display:flex;gap:8px"><input type="date" id="mxdl-d" max="' . esc_attr( wp_date( 'Y-m-d' ) ) . '" aria-label="Datum" style="flex:1.4"><input type="time" id="mxdl-z" aria-label="Uhrzeit" style="flex:1"></div></details>'
		. '<button type="button" class="mxdl-go" data-dl="s1">Speichern und weiter →</button><p class="mxdl-m" id="mxdl-m1"></p></div>';
}
// ---- Schritt 2: Glaubenssatz, dieselben Felder wie im Reiter Glaubenssätze --------------------------
function mxdl_s2() {
	return '<div class="mxbo-card mxdl-k2">' . mxdl_kopf( 'glaub' )
		. mxdl_h( 'Welchen Satz glaubt dieser Aspekt? Schreib ihn so auf, wie er ihn sagen würde, zum Beispiel „Geld ist schwer zu verdienen“. Du kannst mehrere Sätze nacheinander eintragen oder den Schritt überspringen.' )
		. mxdl_q( 'Zu welchem Thema?' ) . mxbo_select( 'mxdl-g-th', mxbo_glaub_themen(), 'Thema auswählen …' ) . '<input type="text" id="mxdl-g-th-e" maxlength="200" placeholder="Oder eigenes Thema eintragen" aria-label="Eigenes Thema">'
		. '<textarea id="mxdl-g-t" maxlength="300" rows="3" placeholder="Mein Glaubenssatz …" aria-label="Glaubenssatz"></textarea>'
		. mxdl_q( 'Welcher Aspekt sagt das?' ) . mxbo_select( 'mxdl-g-w', mxbo_aspekte(), 'Aspekt auswählen …' ) . '<input type="text" id="mxdl-g-we" maxlength="200" placeholder="Oder anderer Aspekt" aria-label="Anderer Aspekt">'
		. '<div class="mxbo-duo" style="gap:0 12px"><div>' . mxdl_q( 'Woher kenne ich ihn?', true ) . mxbo_select( 'mxdl-g-q', mxbo_glaub_quellen(), 'Auswählen …' ) . '<input type="text" id="mxdl-g-q-e" maxlength="200" placeholder="Oder selbst eintragen" aria-label="Oder selbst eintragen"></div>'
		. '<div>' . mxdl_q( 'Wie stark glaube ich ihn? (1 bis 5)', true ) . mxbo_select( 'mxdl-g-s', array( '1', '2', '3', '4', '5' ), 'Auswählen …' ) . '</div></div>'
		. '<input type="text" id="mxdl-g-n" maxlength="300" placeholder="Neuer, hilfreicher Satz (freiwillig)" aria-label="Neuer Satz">'
		. '<button type="button" class="mxdl-go gold" data-dl="gadd">Glaubenssatz speichern</button><p class="mxdl-m" id="mxdl-m2"></p>'
		. '<div class="mxdl-nav"><button type="button" class="mxdl-go zw" data-dl="to" data-to="eintragen">← Zurück</button><button type="button" class="mxdl-go zw" data-dl="to" data-to="trigger">Weiter zum Trigger →</button></div></div>';
}
// ---- Schritt 3: Trigger, dieselben Felder wie im Reiter Trigger --------------------------------------
function mxdl_s3() {
	if ( ! function_exists( 'mxbo_t_ok' ) || ! mxbo_t_ok() ) { return '<div class="mxbo-card mxdl-k3">' . mxdl_kopf( 'trigger' ) . '<p>Der Trigger-Bereich ist gerade nicht verfügbar.</p>' . mxdl_nav( 'glaub', 'fuehr', 'Weiter' ) . '</div>'; }
	return '<div class="mxbo-card mxdl-k3">' . mxdl_kopf( 'trigger' )
		. mxdl_h( 'Was hat die Reaktion ausgelöst? Der Tag und die Uhrzeit kommen aus Schritt 1, damit es zu demselben Moment gehört. Du kannst sie ändern.' ) . '<p class="mxdl-hint" id="mxdl-t-hint"></p>'
		. '<div class="mxbo-duo" style="gap:0 12px"><div>' . mxdl_q( 'Tag' ) . '<input type="date" id="mxdl-t-d" value="' . esc_attr( wp_date( 'Y-m-d' ) ) . '" data-h="' . esc_attr( wp_date( 'Y-m-d' ) ) . '" max="' . esc_attr( wp_date( 'Y-m-d' ) ) . '" class="mxbo-sel"></div><div>' . mxdl_q( 'Uhrzeit' ) . '<input type="time" id="mxdl-t-z" value="' . esc_attr( wp_date( 'H:i' ) ) . '" data-h="' . esc_attr( wp_date( 'H:i' ) ) . '" class="mxbo-sel"></div></div>'
		. mxdl_q( 'Was hat mich getriggert?' ) . '<textarea id="mxdl-t-was" maxlength="600" rows="3" placeholder="Was ist passiert?" aria-label="Was hat mich getriggert"></textarea>'
		. mxdl_q( 'Auslöser' ) . mxbo_gruppen_kacheln( mxbo_t_optionen(), 'id="mxdl-t-a"' ) . '<input type="text" id="mxdl-t-ae" maxlength="200" placeholder="Oder selbst eintragen" aria-label="Oder selbst eintragen">'
		. mxdl_q( 'Wie habe ich reagiert?' ) . '<textarea id="mxdl-t-re" maxlength="600" rows="2" placeholder="Was habe ich gedacht, gesagt oder getan?" aria-label="Meine Reaktion"></textarea>'
		. mxdl_q( 'Was lag darunter?', true ) . '<textarea id="mxdl-t-da" maxlength="600" rows="2" placeholder="Angst, Verletzung, ein Bedürfnis …" aria-label="Was lag darunter"></textarea>'
		. '<div class="mxbo-duo" style="gap:0 12px"><div>' . mxdl_q( 'Welcher Aspekt hat reagiert?', true ) . mxbo_select( 'mxdl-t-p', mxbo_aspekte(), 'Auswählen …' ) . '<input type="text" id="mxdl-t-pe" maxlength="200" placeholder="Oder anderer Aspekt" aria-label="Anderer Aspekt"></div>'
		. '<div>' . mxdl_q( 'Wie stark war es? (1 bis 5)', true ) . mxbo_select( 'mxdl-t-s', array( '1', '2', '3', '4', '5' ), 'Auswählen …' ) . '</div></div>'
		. mxdl_q( 'Wie hätte ich gern reagiert? Wie würde ich reagieren, wenn ich mein wahres Selbst wäre?', true ) . '<textarea id="mxdl-t-wu" maxlength="600" rows="3" placeholder="Ruhig, klar, liebevoll … was würde ich sagen oder tun?" aria-label="Reaktion als wahres Selbst"></textarea>'
		. '<button type="button" class="mxdl-go rot" data-dl="tadd">Trigger speichern und weiter →</button><p class="mxdl-m" id="mxdl-m3"></p>' . mxdl_nav( 'glaub', 'fuehr', 'Überspringen' ) . '</div>';
}
// ---- Schritt 4: Integration (Gespräch mit dem Aspekt), dieselben Felder wie im Reiter Integration --------
function mxdl_s4() {
	$q = function ( $id, $frage, $ph ) { return '<div>' . mxdl_q( $frage ) . '<textarea id="' . esc_attr( $id ) . '" maxlength="600" rows="4" placeholder="' . esc_attr( $ph ) . '"></textarea></div>'; };
	return '<div class="mxbo-card mxdl-k4">' . mxdl_kopf( 'fuehr' )
		. mxdl_h( 'Für den Aspekt, der gegen deine Wünsche arbeitet oder dein Leben blockiert. Du führst ein Gespräch mit ihm, schreibst seine Antworten auf und übernimmst danach die Führung.' )
		. mxdl_q( '1. Welcher Aspekt schießt quer?' ) . mxbo_select( 'mxdl-v-w', mxbo_aspekte(), 'Aspekt auswählen …' ) . '<input type="text" id="mxdl-v-we" maxlength="200" placeholder="Oder anderer Aspekt" aria-label="Anderer Aspekt">'
		. mxdl_q( '2. Was blockiert er?' ) . mxbo_select( 'mxdl-v-was', mxbo_fuehr_blk(), 'Auswählen …' ) . '<input type="text" id="mxdl-v-was-e" maxlength="200" placeholder="Oder eigene Angabe: Was blockiert er?" aria-label="Oder eigene Angabe: Was blockiert er?">'
		. mxdl_q( '3. Wann taucht er auf? (Ort, Person oder Zeitpunkt)', true ) . mxbo_sit_kacheln( 'mxdl-v-wann' ) . '<input type="text" id="mxdl-v-wann-e" maxlength="200" placeholder="Oder eigene Angabe: Ort, Person, Zeitpunkt" aria-label="Oder eigene Angabe: Ort, Person, Zeitpunkt">'
		. mxdl_h( '<b>4. Stell ihm die Fragen und schreib auf, was er antwortet.</b> Bleib freundlich und neugierig. Er hat eine Absicht, auch wenn die Wirkung stört.' )
		. '<div class="mxbo-duo">' . $q( 'mxdl-v-a1', 'Was willst du für mich erreichen?', 'Seine Antwort …' ) . $q( 'mxdl-v-a2', 'Wovor hast du Angst?', 'Seine Antwort …' ) . '</div>'
		. '<div class="mxbo-duo">' . $q( 'mxdl-v-a3', 'Was brauchst du von mir?', 'Seine Antwort …' ) . $q( 'mxdl-v-ang', '5. Meine Vereinbarung mit ihm', 'Zum Beispiel: Ich danke dir, dass du mich schützen willst. Ich übernehme jetzt die Führung, und du bekommst …' ) . '</div>'
		. mxdl_q( '6. Wie fühlst du dich danach?' ) . mxbo_select( 'mxdl-v-gef', mxbo_fuehr_gef(), 'Auswählen …' ) . '<input type="text" id="mxdl-v-gef-e" maxlength="200" placeholder="Oder eigene Angabe: Wie fühlst du dich?" aria-label="Oder eigene Angabe: Wie fühlst du dich?">'
		. '<button type="button" class="mxdl-go blau" data-dl="vadd">Gespräch speichern und weiter →</button><p class="mxdl-m" id="mxdl-m4"></p>' . mxdl_nav( 'trigger', 'ende', 'Überspringen' ) . '</div>';
}
// ---- Schritt 5: Auswertung (wird beim Öffnen vom Server geholt) -----------------------------------------
function mxdl_s5() {
	return '<div class="mxbo-card mxdl-k5">' . mxdl_kopf( 'ende' ) . '<div id="mxdl-ende">' . mxdl_h( 'Hier siehst du, was du in diesem Durchlauf festgehalten hast, und die KI-Hilfen dazu. Es erscheint, sobald du diesen Schritt öffnest.' ) . '</div></div>';
}

// Zusammenfassung und KI-Hilfen am Ende: nur Einträge dieses Durchlaufs (Nummern aus Schritt 1 und 3, Zeitpunkt für Glaubenssätze und Gespräche)
function mxdl_f( $label, $wert ) { $wert = trim( (string) $wert ); return '' === $wert ? '' : $label . ': ' . $wert; }
function mxdl_zeile( $ic, $kopf, $kl ) { $kl = array_filter( $kl, function ( $v ) { return '' !== trim( (string) $v ); } ); return '<li><span class="ic">' . $ic . '</span><span class="tx">' . $kopf . ( $kl ? '<small>' . implode( '</small><small>', array_map( 'esc_html', $kl ) ) . '</small>' : '' ) . '</span></li>'; }
function mxdl_ende_html( $uid, $aid, $tid, $since ) {
	$a = null; if ( '' !== $aid ) { foreach ( mxbo_alle( $uid ) as $x ) { if ( ( $x['id'] ?? '' ) === $aid && 'a' === ( $x['k'] ?? '' ) ) { $a = $x; break; } } }
	$t = null; if ( '' !== $tid && function_exists( 'mxbo_t_alle' ) ) { foreach ( mxbo_t_alle() as $r ) { if ( $r['d'] . '|' . mxbo_t_id( $r['d'], $r['t'] ) === $tid ) { $t = $r['t']; break; } } }
	$gs = array(); $vs = array();
	if ( $since > 0 ) { foreach ( mxbo_liste( 'mxbo_gs' ) as $x ) { if ( (int) ( $x['ts'] ?? 0 ) >= $since ) { $gs[] = $x; } } foreach ( mxbo_liste( 'mxbo_v' ) as $x ) { if ( (int) ( $x['ts'] ?? 0 ) >= $since ) { $vs[] = $x; } } }
	$li = '';
	if ( $a ) { $li .= mxdl_zeile( '🎭', '<b>Aspektwechsel</b>: ' . esc_html( $a['w'] ) . mxbo_oa_zusatz( $a ), array( wp_date( 'j.n.Y, H:i', (int) $a['ts'] ) . ' Uhr', mxdl_f( 'Wo, mit wem, wann', $a['o'] ?? '' ), mxdl_f( 'Beobachtung', $a['t'] ?? '' ) ) ); }
	foreach ( $gs as $x ) { $li .= mxdl_zeile( '💭', '<b>Glaubenssatz</b>: „' . esc_html( $x['t'] ) . '“', array( mxdl_f( 'Thema', $x['th'] ?? '' ), mxdl_f( 'Aspekt', $x['w'] ?? '' ), mxdl_f( 'Woher', $x['q'] ?? '' ), '' !== (string) ( $x['s'] ?? '' ) ? 'Wie stark geglaubt: ' . $x['s'] . ' von 5' : '', mxdl_f( 'Neuer Satz', $x['n'] ?? '' ) ) ); }
	if ( $t ) { $li .= mxdl_zeile( '⚡', '<b>Trigger</b>: ' . esc_html( $t['was'] ), array( ! empty( $t['a'] ) ? 'Auslöser: ' . implode( ', ', (array) $t['a'] ) : '', mxdl_f( 'Meine Reaktion', $t['re'] ), mxdl_f( 'Darunter lag', $t['da'] ), mxdl_f( 'Reagiert hat der Aspekt', $t['asp'] ), ! empty( $t['st'] ) ? 'Stärke: ' . (int) $t['st'] . ' von 5' : '', mxdl_f( 'So wäre ich als wahres Selbst', $t['wu'] ) ) ); }
	foreach ( $vs as $x ) { $li .= mxdl_zeile( '🤝', '<b>Gespräch mit</b>: ' . esc_html( $x['w'] ), array( mxdl_f( 'Was er blockiert', $x['was'] ?? '' ), mxdl_f( 'Wann er auftaucht', $x['wann'] ?? '' ), mxdl_f( 'Was er erreichen will', $x['a1'] ?? '' ), mxdl_f( 'Wovor er Angst hat', $x['a2'] ?? '' ), mxdl_f( 'Was er braucht', $x['a3'] ?? '' ), mxdl_f( 'Meine Vereinbarung', $x['ang'] ?? '' ), mxdl_f( 'Danach fühle ich mich', $x['gef'] ?? '' ) ) ); }
	if ( '' === $li ) { return mxdl_h( 'In diesem Durchlauf ist noch nichts gespeichert. Starte mit Schritt 1.' ) . '<button type="button" class="mxdl-go" data-dl="to" data-to="eintragen">Zu Schritt 1</button>'; }
	$h = '<h4 style="margin:0 0 6px">Das hast du festgehalten</h4><ul class="mxbo-liste">' . $li . '</ul>';
	$ki = '';
	if ( $a && function_exists( 'mxse_inner' ) ) { $ki .= '<h4>🎭 Selbsterkenntnis zum Aspektwechsel</h4><div class="mxse" data-ref="a:' . esc_attr( $aid ) . '">' . mxse_inner( 'a', $a, is_array( $a['se'] ?? null ) ? $a['se'] : array(), true ) . '</div>'; }
	if ( $t ) {
		$tk = is_array( $t['ki'] ?? null ) ? $t['ki'] : array();
		if ( ! empty( $tk['du'] ) ) { $ki .= '<div class="mxbo-tip"><b>💡 Aus deiner Sicht</b> wäre die optimale Reaktion gewesen: ' . esc_html( $tk['du'] ) . '<br><b>✨ Aus Sicht deines wahren Selbst</b> wäre die optimale Reaktion gewesen: ' . esc_html( $tk['ws'] ?? '' ) . '</div>'; }
		else { $ki .= '<button type="button" class="mxdl-go zw" data-dl="tki" data-tid="' . esc_attr( $tid ) . '">💡 Reaktions-Vorschlag zum Trigger</button>'; }
		if ( function_exists( 'mxse_inner' ) ) { $ki .= '<h4>⚡ Selbsterkenntnis zum Trigger</h4><div class="mxse" data-ref="t:' . esc_attr( $tid ) . '">' . mxse_inner( 't', $t, is_array( $t['se'] ?? null ) ? $t['se'] : array(), true ) . '</div>'; }
	}
	if ( '' !== $ki ) { $h .= '<h3 style="margin:14px 0 4px">KI-Hilfen</h3>' . mxdl_h( 'Erst schreibst du selbst, dann kommt die KI. Die KI wird nur gefragt, wenn du den jeweiligen Knopf drückst.' ) . $ki; }
	return $h . '<div class="mxdl-nav" style="margin-top:12px"><button type="button" class="mxdl-go zw" data-dl="goto" data-t="aspekte" data-s="auswertung">📊 Zur Auswertung</button><button type="button" class="mxdl-go gruen" data-dl="neu">🔄 Neuer Durchlauf</button></div>';
}
add_action( 'wp_ajax_mxdl_ende', function () {
	check_ajax_referer( 'mxbo', 'n' ); if ( ! mxdl_ok() ) { wp_send_json_error( 'Kein Zugriff.' ); }
	$uid = get_current_user_id();
	$aid = preg_replace( '/[^a-f0-9]/', '', (string) wp_unslash( $_POST['aid'] ?? '' ) ); $tid = preg_replace( '/[^0-9a-f|\-]/', '', (string) wp_unslash( $_POST['tid'] ?? '' ) ); $since = (int) ( $_POST['since'] ?? 0 );
	wp_send_json_success( array( 'html' => mxdl_ende_html( $uid, $aid, $tid, $since ) ) );
} );

// ---- Darstellung: Stil, Reiter, Skript ------------------------------------------------------------------------
function mxdl_css() {
	return '<style>.mxdl-sub button.mxdl-ok:after{content:" ✓";color:#2e9d5f}.mxdl-kopf{display:flex;justify-content:space-between;align-items:baseline;gap:8px;margin:0 0 6px}.mxdl-kopf b{font-size:18px;color:#14112b}.mxdl-kopf span{font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:.04em;color:#5a567a}'
		. '.mxdl-bar{height:6px;border-radius:99px;background:#e6e0fa;margin:0 0 12px;overflow:hidden}.mxdl-bar i{display:block;height:100%;border-radius:99px;background:linear-gradient(90deg,#7c4dff,#c9a13b)}'
		. '.mxdl-k1{border-left:6px solid #7c4dff}.mxdl-k2{border-left:6px solid #c9a13b}.mxdl-k3{border-left:6px solid #d03a38}.mxdl-k4{border-left:6px solid #2e9fc4}.mxdl-k5{border-left:6px solid #2e9d5f}'
		. '.mxdl-hint{font-size:14px;color:#5a567a;margin:0 0 8px!important}.mxdl-m{font-size:14px;margin:0 0 8px;color:#2d1b69}.mxdl-badge{display:inline-block;margin:0 0 10px;padding:4px 10px;border-radius:999px;background:#fff7e0;border:1px solid #ecd48a;color:#4a3b05;font-size:12.5px;font-weight:700}'
		. '.mxdl-go{display:block;width:100%;min-height:48px;border:0;border-radius:14px;background:linear-gradient(135deg,#7c4dff,#4b2fd0);color:#fff;font-size:17px;font-weight:800;cursor:pointer;margin:0 0 10px;box-shadow:none;padding:6px 10px;line-height:1.2}.mxdl-go.zw{background:#efe9ff;color:#4b2fd0}.mxdl-go.gold{background:linear-gradient(135deg,#c9a13b,#a47f1f)}.mxdl-go.rot{background:linear-gradient(135deg,#d03a38,#a62523)}.mxdl-go.blau{background:linear-gradient(135deg,#2e9fc4,#1b6f8f)}.mxdl-go.gruen{background:linear-gradient(135deg,#2e9d5f,#1f7344)}.mxdl-go:disabled{opacity:.6}'
		. '.mxdl-go.mxdl-sm{display:inline-block;width:auto;min-height:40px;font-size:15px;padding:8px 14px;margin:6px 0 0}.mxdl-nav{display:flex;gap:8px;flex-wrap:wrap}.mxdl-nav .mxdl-go{flex:1 1 140px;font-size:15px;min-height:44px;margin:0 0 6px}@media(max-width:480px){.mxbo-nav button{font-size:13px;overflow-wrap:anywhere;hyphens:auto}}</style>';
}
function mxdl_js() {
	$js = <<<'JS'
<script>(function(){if(window.mxdlJ)return;window.mxdlJ=1;var U=__U__,N=__N__,KEY="mxdl_s";
function $(i){return document.getElementById(i)}
function V(i){var e=$(i);return e?e.value.trim():""}
function P(){return document.querySelector('.mxbo-pane[data-t="durchlauf"]')}
var S={};try{S=JSON.parse(sessionStorage.getItem(KEY)||"{}")||{}}catch(e){S={}}
function sv(){try{sessionStorage.setItem(KEY,JSON.stringify(S))}catch(e){}}
function put(id,h){var el=$(id);if(el&&h!==undefined)el.innerHTML=h}
function ax(f,cb,er){var x=new FormData();for(var k in f)x.append(k,f[k]);x.append("n",N);fetch(U,{method:"POST",body:x,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){if(j&&j.success){cb(j.data)}else{if(er)er();alert(j&&j.data?j.data:"Das hat leider nicht geklappt. Bitte lade die Seite neu.")}}).catch(function(){if(er)er();alert("Keine Verbindung. Bitte versuche es gleich noch einmal.")})}
function mk(){var p=P();if(!p)return;p.querySelectorAll(".mxdl-sub button[data-s]").forEach(function(b){b.classList.toggle("mxdl-ok",!!(S.done&&S.done[b.getAttribute("data-s")]))})}
function ok(s){S.done=S.done||{};S.done[s]=1;sv();mk()}
function go(s){var p=P(),b=p&&p.querySelector('.mxdl-sub button[data-s="'+s+'"]');if(b){b.click();try{p.scrollIntoView({behavior:"smooth",block:"start"})}catch(e){}}}
function msg(i,t){var e=$(i);if(e)e.textContent=t}
function busy(b,on){if(b)b.disabled=on}
function asp(sid,tid,v){if(!v||v.indexOf("👁")===0||/beobachter|wahres selbst/i.test(v))return;var s=$(sid),t=$(tid);if(!s||!t||s.value||t.value)return;for(var i=0;i<s.options.length;i++){if(s.options[i].value===v){s.value=v;return}}t.value=v}
function clr(s){var p=P();if(!p)return;var sp=p.querySelector('.mxbo-sp[data-s="'+s+'"]');if(!sp)return;sp.querySelectorAll(".mxbo-sk button.on").forEach(function(x){x.classList.remove("on")});sp.querySelectorAll(".mxbo-ddt").forEach(function(x){x.textContent="Auswählen …"});sp.querySelectorAll("input,textarea,select").forEach(function(x){x.value=x.getAttribute("data-h")||"";x.removeAttribute("data-u")})}
function load(){var e=$("mxdl-ende");if(!e)return;e.innerHTML='<p class="mxdl-hint">Wird geladen …</p>';ax({action:"mxdl_ende",aid:S.aid||"",tid:S.tid||"",since:S.since||0},function(d){e.innerHTML=d.html},function(){e.innerHTML=""})}
function enter(s){
if(s==="glaub"){asp("mxdl-g-w","mxdl-g-we",S.asp)}
else if(s==="trigger"){var a=$("mxdl-t-d"),z=$("mxdl-t-z"),h=$("mxdl-t-hint");if(a&&S.d&&!a.getAttribute("data-u"))a.value=S.d;if(z&&S.z&&!z.getAttribute("data-u"))z.value=S.z;asp("mxdl-t-p","mxdl-t-pe",S.asp);if(h)h.textContent=S.note?"Deine Beobachtung aus Schritt 1: „"+S.note+"“":""}
else if(s==="fuehr"){asp("mxdl-v-w","mxdl-v-we",S.asp)}
else if(s==="ende"){load()}
mk()}
function neu(){var p=P();S={};sv();["eintragen","glaub","trigger","fuehr"].forEach(clr);var oaw=$("mxdl-oa-w");if(oaw)oaw.style.display="none";["mxdl-m1","mxdl-m2","mxdl-m3","mxdl-m4","mxdl-oa-m"].forEach(function(i){msg(i,"")});var e=$("mxdl-ende");if(e)e.innerHTML="";mk();go("eintragen")}
document.addEventListener("input",function(e){var t=e.target;if(!t||!t.id)return;if(t.id==="mxdl-eigen"){var w=$("mxdl-oa-w");if(w)w.style.display=t.value.trim()?"block":"none"}if(t.id==="mxdl-t-d"||t.id==="mxdl-t-z")t.setAttribute("data-u","1")});
document.addEventListener("click",function(e){var t=e.target;if(!t||!t.closest)return;var p=P();if(!p)return;
var sb=t.closest(".mxdl-sub button[data-s]");if(sb&&p.contains(sb)){var st=sb.getAttribute("data-s");setTimeout(function(){enter(st)},0);return}
var b=t.closest("[data-dl]");if(!b||!p.contains(b))return;e.preventDefault();var a=b.getAttribute("data-dl");
if(a==="to"){go(b.getAttribute("data-to"))}
else if(a==="goto"){var nb=document.querySelector('.mxbo-nav button[data-t="'+b.getAttribute("data-t")+'"]');if(nb)nb.click();var ss=b.getAttribute("data-s");setTimeout(function(){var x=document.querySelector('.mxbo-pane[data-t="'+b.getAttribute("data-t")+'"] .mxbo-sub button[data-s="'+ss+'"]');if(x)x.click()},0)}
else if(a==="neu"){neu()}
else if(a==="oavor"){var nm=V("mxdl-eigen"),om=$("mxdl-oa-m");if(!nm){if(om)om.textContent="Schreib zuerst deinen Aspekt oben hinein.";return}if(om)om.textContent="Die KI überlegt …";busy(b,true);ax({action:"mxbo_oavor",name:nm},function(d){busy(b,false);var os=$("mxdl-oa");if(d.oa&&os){os.value=d.oa;if(om)om.textContent="Vorschlag: "+d.oa+". Du kannst ihn ändern."}else if(om){om.textContent=d.msg||"Dazu passt kein Standardaspekt."}},function(){busy(b,false);if(om)om.textContent=""})}
else if(a==="s1"){var eg=V("mxdl-eigen"),w=eg||V("mxdl-asp");if(!w){alert("Bitte wähle zuerst einen Aspekt aus oder trag einen ein.");return}var o=[V("mxdl-sit"),V("mxdl-sit-e")].filter(Boolean).join(" · "),tx=V("mxdl-note"),f={action:"mxbo_add",k:"a",w:w,t:tx,o:o},oa=V("mxdl-oa");if(oa&&eg)f.oa=oa;var da=V("mxdl-d");if(da){f.d=da;f.z=V("mxdl-z")}busy(b,true);ax(f,function(d){busy(b,false);S.asp=w;S.note=tx;S.aid=d.nid||"";S.d=d.nd||"";S.z=d.nz||"";S.since=(d.now||0)-5;S.g=0;S.tid="";sv();ok("eintragen");put("mxbo-heute-a",d.ha);put("mxbo-heute-s",d.hs);put("mxbo-aus-a",d.aa);put("mxbo-aus-s",d.as);put("mxbo-hk",d.hk);put("mxbo-vl-a",d.vl);clr("eintragen");var oaw=$("mxdl-oa-w");if(oaw)oaw.style.display="none";msg("mxdl-m1","");go("glaub")},function(){busy(b,false)})}
else if(a==="gadd"){var g={action:"mxbo_gadd",th:V("mxdl-g-th-e")||V("mxdl-g-th"),t:V("mxdl-g-t"),w:V("mxdl-g-we")||V("mxdl-g-w"),q:V("mxdl-g-q-e")||V("mxdl-g-q"),s:V("mxdl-g-s"),neu:V("mxdl-g-n")},gt=g.t;busy(b,true);ax(g,function(d){busy(b,false);S.g=(S.g||0)+1;sv();ok("glaub");put("mxbo-g-liste",d.html);clr("glaub");asp("mxdl-g-w","mxdl-g-we",S.asp);msg("mxdl-m2","✅ Gespeichert: „"+gt+"“. Du kannst noch einen Satz eintragen oder weitergehen.")},function(){busy(b,false)})}
else if(a==="tadd"){var tf={action:"mxbo_tadd",td:V("mxdl-t-d"),tz:V("mxdl-t-z"),tw:V("mxdl-t-was"),ta:[V("mxdl-t-a"),V("mxdl-t-ae")].filter(Boolean).join(" · "),tr:V("mxdl-t-re"),tu:V("mxdl-t-da"),tp:V("mxdl-t-pe")||V("mxdl-t-p"),ts:V("mxdl-t-s"),tx:V("mxdl-t-wu")};busy(b,true);ax(tf,function(d){busy(b,false);S.tid=d.tid||"";sv();ok("trigger");put("mxbo-t-liste",d.html);put("mxbo-t-aus",d.aus);clr("trigger");msg("mxdl-m3","");go("fuehr")},function(){busy(b,false)})}
else if(a==="vadd"){var vf={action:"mxbo_vadd",w:V("mxdl-v-we")||V("mxdl-v-w"),was:V("mxdl-v-was-e")||V("mxdl-v-was"),wann:[V("mxdl-v-wann"),V("mxdl-v-wann-e")].filter(Boolean).join(" · "),a1:V("mxdl-v-a1"),a2:V("mxdl-v-a2"),a3:V("mxdl-v-a3"),ang:V("mxdl-v-ang"),gef:V("mxdl-v-gef-e")||V("mxdl-v-gef")};busy(b,true);ax(vf,function(d){busy(b,false);ok("fuehr");put("mxbo-v-liste",d.html);clr("fuehr");msg("mxdl-m4","");go("ende")},function(){busy(b,false)})}
else if(a==="tki"){b.textContent="Die KI überlegt …";busy(b,true);ax({action:"mxbo_tki",tid:b.getAttribute("data-tid")},function(d){put("mxbo-t-liste",d.html);put("mxbo-t-aus",d.aus);load()},function(){b.textContent="💡 Reaktions-Vorschlag zum Trigger";busy(b,false)})}
});
document.addEventListener("DOMContentLoaded",mk);mk();
})();</script>
JS;
	return str_replace( array( '__U__', '__N__' ), array( wp_json_encode( admin_url( 'admin-ajax.php' ) ), wp_json_encode( wp_create_nonce( 'mxbo' ) ) ), $js );
}
function mxdl_pane( $uid ) {
	$sub = '<div class="mxbo-sub mxdl-sub">';
	$i = 0; foreach ( mxdl_schritte() as $k => $d ) { $i++; $sub .= '<button type="button" data-s="' . esc_attr( $k ) . '">' . $d[0] . ' ' . (int) $i . ' ' . esc_html( $d[1] ) . '</button>'; }
	$sub .= '</div>';
	$sp = array( 'eintragen' => mxdl_s1(), 'glaub' => mxdl_s2(), 'trigger' => mxdl_s3(), 'fuehr' => mxdl_s4(), 'ende' => mxdl_s5() );
	$h = mxdl_css() . '<div class="mxbo-pane" data-t="durchlauf"><span class="mxdl-badge">🔒 Test: nur für Administratoren sichtbar</span>' . $sub;
	foreach ( $sp as $k => $x ) { $h .= '<div class="mxbo-sp" data-s="' . esc_attr( $k ) . '">' . mxbo_bal( $x ) . '</div>'; }
	return $h . '</div>' . mxdl_js();
}
add_filter( 'mxbo_nav_extra', function ( $h, $uid = 0 ) { return mxdl_ok() ? $h . '<button type="button" data-t="durchlauf">🧭 Durchlauf</button>' : $h; }, 10, 2 );
add_filter( 'mxbo_panes_extra', function ( $h, $uid = 0 ) { return mxdl_ok() ? $h . mxdl_pane( (int) $uid ) : $h; }, 10, 2 );
