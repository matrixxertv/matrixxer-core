<?php
/* Matrixxer Core – Modul: Transformation (nur Admin) – persönliche Arbeit an Ego, Glaubenssätzen, Ängsten und Kindheitsthemen */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function mxtf_ok() { return is_user_logged_in() && current_user_can( 'manage_options' ); }
function mxtf_url( $a = array() ) { return mxco_url( array_merge( array( 'ansicht' => 'transformation' ), $a ) ); }

// Bereiche und Unterthemen: Titel => Impuls (kurze Einstiegsfrage)
function mxtf_themen() {
	return array(
		'selbstwert' => array( '🪞 Selbstwert und Selbstbild', array(
			'kein-selbstbewusstsein' => array( 'Kein Selbstbewusstsein', 'Wo traue ich mir nichts zu, und seit wann?' ),
			'nicht-gut-genug' => array( 'Nicht gut genug', 'Wann fühle ich mich ungenügend, und an wem messe ich mich?' ),
			'innerer-kritiker' => array( 'Der innere Kritiker', 'Was sagt die strenge Stimme in mir, und wessen Stimme ist das ursprünglich?' ),
			'perfektionismus' => array( 'Perfektionismus', 'Was passiert, wenn etwas nicht perfekt ist? Wovor schützt mich das?' ),
			'vergleichen' => array( 'Mich mit anderen vergleichen', 'Mit wem vergleiche ich mich, und was glaube ich dann über mich?' ),
			'lob-annehmen' => array( 'Lob und Komplimente nicht annehmen können', 'Was geschieht in mir, wenn mich jemand lobt?' ),
			'sichtbarkeit' => array( 'Mich zeigen und sichtbar sein', 'Was könnte passieren, wenn ich mich ganz zeige?' ),
			'scham-schuld' => array( 'Scham und Schuld', 'Wofür schäme ich mich, und wem gehört dieses Gefühl eigentlich?' ),
		) ),
		'kindheit' => array( '🧒 Kindheit und Familie', array(
			'mutter' => array( 'Mutter', 'Was habe ich von meiner Mutter gebraucht und nicht bekommen? Was habe ich übernommen?' ),
			'vater' => array( 'Vater', 'Was habe ich von meinem Vater gebraucht und nicht bekommen? Was habe ich übernommen?' ),
			'geschwister' => array( 'Geschwister und Familienrolle', 'Welche Rolle hatte ich in der Familie (Brave, Starke, Unsichtbare, Rebellin)?' ),
			'erziehung' => array( 'Erziehung, Strafen und Regeln', 'Welche Sätze und Regeln habe ich als Kind gelernt?' ),
			'nicht-gesehen' => array( 'Nicht gesehen und nicht gehört worden', 'Wann habe ich mich als Kind allein oder unwichtig gefühlt?' ),
			'verlassen' => array( 'Verlassenheit und fehlende Sicherheit', 'Wann war niemand für mich da? Was habe ich daraus geschlossen?' ),
			'zu-frueh-erwachsen' => array( 'Zu früh erwachsen sein müssen', 'Für wen oder was habe ich als Kind Verantwortung getragen?' ),
			'familienregeln' => array( 'Unausgesprochene Familienregeln und Loyalitäten', 'Was durfte man bei uns nicht sagen, zeigen oder fühlen?' ),
			'schule' => array( 'Schule und Lehrer', 'Welche Erfahrungen in der Schule prägen mich bis heute?' ),
			'ausgrenzung' => array( 'Mobbing und Ausgrenzung', 'Wann habe ich mich nicht zugehörig gefühlt?' ),
		) ),
		'aengste' => array( '🌑 Ängste und Blockaden', array(
			'ablehnung' => array( 'Angst vor Ablehnung', 'Wovor genau habe ich Angst, wenn ich abgelehnt werde?' ),
			'fehler' => array( 'Angst vor Fehlern und Scheitern', 'Was wäre das Schlimmste, das passieren könnte?' ),
			'erfolg' => array( 'Angst vor Erfolg', 'Was würde sich verändern, wenn ich wirklich erfolgreich wäre?' ),
			'naehe' => array( 'Angst vor Nähe', 'Was passiert, wenn mir jemand wirklich nahe kommt?' ),
			'verlust' => array( 'Verlustangst', 'Wen oder was fürchte ich zu verlieren, und wann war das schon einmal so?' ),
			'kontrolle' => array( 'Kontrollbedürfnis', 'Was passiert in mir, wenn ich nicht kontrollieren kann?' ),
			'zukunft' => array( 'Zukunftsangst', 'Welches Bild von der Zukunft macht mir Angst?' ),
			'konflikt' => array( 'Angst vor Konflikten', 'Was habe ich als Kind bei Streit erlebt?' ),
			'existenz' => array( 'Existenzangst und Geld', 'Welche Sätze über Geld und Sicherheit habe ich übernommen?' ),
			'blockade' => array( 'Eine Blockade, die ich nicht benennen kann', 'Wo komme ich nicht weiter, ohne zu wissen warum? Was spüre ich im Körper?' ),
		) ),
		'glauben' => array( '💭 Glaubenssätze', array(
			'ueber-mich' => array( 'Über mich', 'Ich bin … (Schreibe spontan auf, was dir kommt.)' ),
			'ueber-andere' => array( 'Über andere Menschen', 'Menschen sind … / Man kann niemandem trauen …' ),
			'ueber-geld' => array( 'Über Geld', 'Geld ist … / Wer Geld hat, ist …' ),
			'ueber-liebe' => array( 'Über Liebe und Beziehungen', 'Liebe bedeutet … / Ich muss … damit man mich liebt.' ),
			'ueber-erfolg' => array( 'Über Erfolg und Arbeit', 'Erfolg ist … / Ich darf nur … wenn …' ),
			'ueber-koerper' => array( 'Über meinen Körper', 'Mein Körper ist … / Ich darf mich … nicht zeigen.' ),
			'ueber-gaben' => array( 'Über meine Fähigkeiten und Gaben', 'Wenn ich meine Gaben zeige, dann …' ),
			'ueber-welt' => array( 'Über die Welt und das Leben', 'Das Leben ist … / Die Welt ist …' ),
		) ),
		'anteile' => array( '🎭 Ego, Anteile und Schatten', array(
			'inneres-kind' => array( 'Das verletzte innere Kind', 'Wie alt ist das Kind, das gerade reagiert? Was braucht es?' ),
			'beschuetzer' => array( 'Der Beschützer und Kontrolleur', 'Wovor beschützt dieser Teil mich? Wie macht er das?' ),
			'antreiber' => array( 'Der Antreiber', 'Was muss ich unbedingt leisten, damit ich okay bin?' ),
			'rebell' => array( 'Der Rebell', 'Wogegen wehre ich mich, und was will ich dadurch beweisen?' ),
			'helfer' => array( 'Der Retter und Helfer', 'Wann helfe ich, obwohl ich eigentlich nicht kann oder will?' ),
			'schatten' => array( 'Schattenanteile', 'Was kann ich an anderen nicht ertragen, und was hat das mit mir zu tun?' ),
			'ego-stolz' => array( 'Stolz und Ego-Identifikation', 'Womit identifiziere ich mich (Rolle, Leistung, Titel), und was wäre ich ohne das?' ),
			'spirituelles-ego' => array( 'Das spirituelle Ego', 'Wo benutze ich Spiritualität, um etwas nicht fühlen zu müssen?' ),
		) ),
		'gefuehle' => array( '🌊 Gefühle und Körper', array(
			'wut' => array( 'Wut', 'Wann werde ich wütend, und was darf ich nicht ausdrücken?' ),
			'trauer' => array( 'Trauer', 'Was habe ich nie betrauert?' ),
			'eifersucht' => array( 'Eifersucht und Neid', 'Was zeigt mir mein Neid darüber, was ich mir selbst nicht erlaube?' ),
			'taubheit' => array( 'Nichts fühlen und Taubheit', 'Wann schalte ich ab, und was ist der Auslöser?' ),
			'koerper' => array( 'Körperreaktionen und Spannungen', 'Wo sitzt das Gefühl im Körper? Wie sieht es aus, hat es eine Farbe, eine Form?' ),
			'ueberforderung' => array( 'Überforderung und Anspannung', 'Was überfordert mich, und was würde mir jetzt Ruhe geben?' ),
		) ),
		'beziehungen' => array( '🤝 Beziehungen und Grenzen', array(
			'grenzen' => array( 'Grenzen setzen und Nein sagen', 'Wo sage ich Ja, obwohl ich Nein meine?' ),
			'recht-machen' => array( 'Es allen recht machen', 'Was befürchte ich, wenn ich jemanden enttäusche?' ),
			'co-abhaengigkeit' => array( 'Co-Abhängigkeit', 'Wo mache ich mein Wohlbefinden vom anderen abhängig?' ),
			'beziehungsmuster' => array( 'Wiederkehrende Beziehungsmuster', 'Was wiederholt sich in meinen Beziehungen immer wieder?' ),
			'vertrauen' => array( 'Vertrauen', 'Wem vertraue ich nicht, und was war der Anlass?' ),
			'verzeihen' => array( 'Verzeihen und Loslassen', 'Was trage ich noch mit mir herum? Wem möchte ich etwas sagen?' ),
		) ),
		'arbeit' => array( '💼 Arbeit, Erfolg und Geld', array(
			'hochstapler' => array( 'Hochstapler-Gefühl', 'Wann habe ich Angst, dass andere merken, dass ich nicht genug kann?' ),
			'wert-preis' => array( 'Meinen Wert und meine Preise vertreten', 'Wann rechtfertige ich meinen Wert?' ),
			'erfolg-zulassen' => array( 'Erfolg und Fülle zulassen', 'Was erlaube ich mir nicht zu haben?' ),
			'kritik' => array( 'Kritik annehmen', 'Was löst Kritik in mir aus?' ),
			'verantwortung' => array( 'Verantwortung abgeben', 'Warum mache ich lieber alles selbst?' ),
		) ),
		'identitaet' => array( '🔭 Identität und Sinn', array(
			'wer-bin-ich' => array( 'Wer bin ich ohne meine Rolle?', 'Wenn ich nichts leisten und niemand sein müsste, wer wäre ich dann?' ),
			'anerkennung' => array( 'Anerkennung und Bedeutung brauchen', 'Von wem brauche ich Anerkennung?' ),
			'loslassen' => array( 'Kontrolle und Pläne loslassen', 'Was halte ich fest, und was würde passieren, wenn ich losließe?' ),
			'vergaenglichkeit' => array( 'Vergänglichkeit und Tod', 'Was bedeutet es für mich, dass alles endet?' ),
		) ),
		'verankern' => array( '🌱 Neu verankern', array(
			'neue-saetze' => array( 'Meine neuen Sätze', 'Welche Sätze möchte ich mir täglich sagen?' ),
			'rituale' => array( 'Rituale und kleine Handlungen', 'Was tue ich konkret anders, wenn das alte Muster kommt?' ),
			'rueckfaelle' => array( 'Trigger und Rückfälle', 'Wann ist das alte Muster zurückgekommen, und was hat mir geholfen?' ),
			'erfolge' => array( 'Erfolge und Beobachtungen', 'Was hat sich verändert? Wo habe ich es diesmal anders gemacht?' ),
		) ),
	);
}
function mxtf_felder() {
	return array(
		'sit' => array( '1. Situation', 'Wann zeigt sich das? Beschreibe eine konkrete Situation.' ),
		'gef' => array( '2. Gefühl und Körper', 'Was fühle ich dabei, und wo im Körper?' ),
		'gedanke' => array( '3. Gedanke und Glaubenssatz', 'Welcher Satz steckt dahinter? Hilfsfrage: „Und was würde das über mich bedeuten?“' ),
		'herkunft' => array( '4. Herkunft', 'Woher kenne ich das? Wann habe ich es zum ersten Mal gefühlt? Wer hat das gesagt oder vorgelebt?' ),
		'schutz' => array( '5. Der Teil in mir', 'Was wollte dieser Teil von mir damals schützen? Was hat das Kind gebraucht?' ),
		'wahr' => array( '6. Ist es wahr?', 'Ist der Satz wirklich wahr? Was spricht dagegen? Welche Belege gibt es?' ),
		'neu' => array( '7. Neuer Satz', 'Welcher neue, stimmigere Satz fühlt sich ehrlich an?' ),
		'tun' => array( '8. Kleine Handlung', 'Was tue ich diese Woche konkret, das zum neuen Satz passt?' ),
		'frei' => array( 'Freie Gedanken', 'Alles, was sonst noch da ist.' ),
	);
}
function mxtf_eigene() { $e = get_user_meta( get_current_user_id(), 'mxtf_eigen', true ); return is_array( $e ) ? $e : array(); }
function mxtf_thema( $slug ) {
	foreach ( mxtf_themen() as $b ) { if ( isset( $b[1][ $slug ] ) ) { return $b[1][ $slug ]; } }
	$e = mxtf_eigene(); if ( isset( $e[ $slug ] ) ) { return array( $e[ $slug ], 'Was beschäftigt mich dabei? Schreibe einfach los.' ); }
	return null;
}
function mxtf_daten() { $d = get_user_meta( get_current_user_id(), 'mxtf_d', true ); return is_array( $d ) ? $d : array(); }
function mxtf_save_daten( $d ) { update_user_meta( get_current_user_id(), 'mxtf_d', $d ); }
function mxtf_zahl( $slug ) { $n = 0; foreach ( mxtf_daten() as $x ) { if ( $x['t'] === $slug ) { $n++; } } return $n; }

add_filter( 'mxco_tabs', function ( $t ) { if ( mxtf_ok() ) { $t['transformation'] = array( 'Transformation', mxtf_url() ); } return $t; }, 102 );
add_filter( 'mxco_ansicht', function ( $x, $ans, $uid ) { return 'transformation' === $ans && mxtf_ok() ? mxtf_html( $uid ) : $x; }, 10, 3 );

function mxtf_post_ok() { if ( ! mxtf_ok() ) { wp_die( 'Kein Zugriff.' ); } check_admin_referer( 'mxtf' ); }
function mxtf_back( $a = array() ) { wp_safe_redirect( mxtf_url( $a ) ); exit; }

add_action( 'admin_post_mxtf_save', function () {
	mxtf_post_ok(); $t = sanitize_key( $_POST['t'] ?? '' ); if ( ! mxtf_thema( $t ) ) { mxtf_back(); }
	$f = array(); $any = false;
	foreach ( array_keys( mxtf_felder() ) as $k ) { $v = trim( sanitize_textarea_field( wp_unslash( $_POST[ 'f_' . $k ] ?? '' ) ) ); if ( '' !== $v ) { $any = true; } $f[ $k ] = $v; }
	if ( ! $any ) { mxtf_back( array( 't' => $t, 'm' => 'leer' ) ); }
	$d = mxtf_daten(); $d[] = array( 'id' => wp_generate_password( 8, false ), 't' => $t, 'ts' => current_time( 'timestamp' ), 'f' => $f );
	mxtf_save_daten( $d ); mxtf_back( array( 't' => $t, 'm' => 'ok' ) );
} );
add_action( 'admin_post_mxtf_del', function () {
	mxtf_post_ok(); $id = sanitize_text_field( $_POST['id'] ?? '' ); $t = sanitize_key( $_POST['t'] ?? '' );
	$d = array_values( array_filter( mxtf_daten(), function ( $x ) use ( $id ) { return $x['id'] !== $id; } ) ); mxtf_save_daten( $d );
	mxtf_back( $t ? array( 't' => $t, 'm' => 'weg' ) : array( 'v' => 'glauben' ) );
} );
add_action( 'admin_post_mxtf_eigen', function () {
	mxtf_post_ok(); $n = trim( sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) ) );
	if ( '' === $n ) { mxtf_back(); }
	$e = mxtf_eigene(); $slug = 'eigen-' . substr( md5( $n . microtime() ), 0, 6 ); $e[ $slug ] = mb_substr( $n, 0, 80 ); update_user_meta( get_current_user_id(), 'mxtf_eigen', $e );
	mxtf_back( array( 't' => $slug ) );
} );
add_action( 'admin_post_mxtf_export', function () {
	mxtf_post_ok(); $felder = mxtf_felder(); $o = "Meine Transformation\n====================\n\n";
	$d = mxtf_daten(); usort( $d, function ( $a, $b ) { return $a['ts'] <=> $b['ts']; } );
	foreach ( $d as $x ) {
		$th = mxtf_thema( $x['t'] ); $o .= '## ' . ( $th ? $th[0] : $x['t'] ) . ' · ' . wp_date( 'j.n.Y H:i', $x['ts'] ) . "\n";
		foreach ( $felder as $k => $fl ) { if ( ! empty( $x['f'][ $k ] ) ) { $o .= $fl[0] . ': ' . $x['f'][ $k ] . "\n"; } }
		$o .= "\n";
	}
	nocache_headers(); header( 'Content-Type: text/plain; charset=utf-8' ); header( 'Content-Disposition: attachment; filename="transformation-' . gmdate( 'Y-m-d' ) . '.txt"' ); echo $o; exit;
} );

function mxtf_form( $aktion, $felder, $knopf, $cls = 'mxk-btn mxk-btn2' ) {
	$h = '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:inline"><input type="hidden" name="action" value="' . esc_attr( $aktion ) . '">' . wp_nonce_field( 'mxtf', '_wpnonce', true, false );
	foreach ( $felder as $k => $v ) { $h .= '<input type="hidden" name="' . esc_attr( $k ) . '" value="' . esc_attr( $v ) . '">'; }
	return $h . '<button class="' . esc_attr( $cls ) . '">' . esc_html( $knopf ) . '</button></form>';
}
function mxtf_css() {
	return '<style>.mxtf-b{margin:10px 0;border:1px solid #d9d2f5;border-radius:16px;background:#faf8ff;color:#14112b}.mxtf-b>summary{cursor:pointer;list-style:none;padding:14px 16px;font-weight:700;font-size:1.05rem;display:flex;justify-content:space-between;align-items:center;gap:10px}.mxtf-b>summary::-webkit-details-marker{display:none}.mxtf-b>summary::after{content:"";width:9px;height:9px;border-right:2.5px solid #5b34d1;border-bottom:2.5px solid #5b34d1;transform:rotate(45deg);flex:none}.mxtf-b[open]>summary::after{transform:rotate(-135deg)}.mxtf-b a.mxtf-t{display:flex;justify-content:space-between;gap:10px;padding:11px 16px;border-top:1px solid #e6e0fa;color:#14112b!important;text-decoration:none!important}.mxtf-b a.mxtf-t em{font-style:normal;color:#5b34d1;font-weight:700;white-space:nowrap}.mxtf-f label{display:block;margin:14px 0 4px;font-weight:700}.mxtf-f label small{display:block;font-weight:400;color:#5a567a}.mxtf-f textarea{width:100%;min-height:76px;box-sizing:border-box}.mxtf-e{border-left:4px solid #5b34d1}.mxtf-e dt{font-weight:700;margin-top:8px}.mxtf-e dd{margin:2px 0 0;white-space:pre-wrap}</style>';
}
function mxtf_html( $uid ) {
	$h = mxtf_css(); $felder = mxtf_felder(); $t = isset( $_GET['t'] ) ? sanitize_key( wp_unslash( $_GET['t'] ) ) : ''; $v = isset( $_GET['v'] ) ? sanitize_key( wp_unslash( $_GET['v'] ) ) : '';
	$m = isset( $_GET['m'] ) ? sanitize_key( wp_unslash( $_GET['m'] ) ) : '';
	$msg = array( 'ok' => 'Gespeichert.', 'leer' => 'Schreib bitte in mindestens ein Feld etwas.', 'weg' => 'Eintrag gelöscht.' );
	if ( isset( $msg[ $m ] ) ) { $h .= '<div class="mxk-card"><p>' . esc_html( $msg[ $m ] ) . '</p></div>'; }
	$zur = '<p><a class="mxk-btn mxk-btn2 mxco-sm" href="' . esc_url( mxtf_url() ) . '">&larr; Alle Themen</a></p>';

	if ( 'glauben' === $v ) {
		$h .= $zur . '<div class="mxk-card"><h3>Meine Glaubenssätze</h3><p class="mxk-small">Der alte Satz und, wenn du ihn gefunden hast, der neue.</p></div>';
		$d = array_reverse( mxtf_daten() ); $n = 0;
		foreach ( $d as $x ) {
			if ( empty( $x['f']['gedanke'] ) && empty( $x['f']['neu'] ) ) { continue; } $n++; $th = mxtf_thema( $x['t'] );
			$h .= '<div class="mxk-card mxtf-e"><p class="mxk-small">' . esc_html( ( $th ? $th[0] : '' ) . ' · ' . wp_date( 'j.n.Y', $x['ts'] ) ) . '</p>'
				. ( ! empty( $x['f']['gedanke'] ) ? '<p><b>Alt:</b> ' . esc_html( $x['f']['gedanke'] ) . '</p>' : '' ) . ( ! empty( $x['f']['neu'] ) ? '<p><b>Neu:</b> ' . esc_html( $x['f']['neu'] ) . '</p>' : '' ) . '<p><a href="' . esc_url( mxtf_url( array( 't' => $x['t'] ) ) ) . '">Zum Thema</a></p></div>';
		}
		if ( ! $n ) { $h .= '<div class="mxk-card"><p>Noch keine Glaubenssätze eingetragen.</p></div>'; }
		return $h;
	}

	if ( $t && ( $th = mxtf_thema( $t ) ) ) {
		$h .= $zur . '<div class="mxk-card"><h3>' . esc_html( $th[0] ) . '</h3><p>' . esc_html( $th[1] ) . '</p><p class="mxk-small">Du musst nicht alle Felder ausfüllen. Schreibe, was kommt. Nur du siehst das.</p></div>';
		$h .= '<div class="mxk-card mxtf-f"><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mxtf_save"><input type="hidden" name="t" value="' . esc_attr( $t ) . '">' . wp_nonce_field( 'mxtf', '_wpnonce', true, false );
		foreach ( $felder as $k => $f ) { $h .= '<label for="mxtf-' . esc_attr( $k ) . '">' . esc_html( $f[0] ) . '<small>' . esc_html( $f[1] ) . '</small></label><textarea id="mxtf-' . esc_attr( $k ) . '" name="f_' . esc_attr( $k ) . '" maxlength="4000"></textarea>'; }
		$h .= '<p><button class="mxk-btn">Eintrag speichern</button></p></form></div>';
		$rows = array_reverse( array_filter( mxtf_daten(), function ( $x ) use ( $t ) { return $x['t'] === $t; } ) );
		if ( $rows ) {
			$h .= '<h3 class="mxco-h">Meine Einträge zu diesem Thema</h3>';
			foreach ( $rows as $x ) {
				$h .= '<div class="mxk-card mxtf-e"><p class="mxk-small">' . esc_html( wp_date( 'j. F Y, H:i', $x['ts'] ) ) . '</p><dl style="margin:0">';
				foreach ( $felder as $k => $f ) { if ( ! empty( $x['f'][ $k ] ) ) { $h .= '<dt>' . esc_html( $f[0] ) . '</dt><dd>' . esc_html( $x['f'][ $k ] ) . '</dd>'; } }
				$h .= '</dl><p style="margin-top:12px">' . mxtf_form( 'mxtf_del', array( 'id' => $x['id'], 't' => $t ), 'Löschen' ) . '</p></div>';
			}
		}
		return $h;
	}

	$h .= '<div class="mxk-card"><h3>Transformation</h3><p>Dein persönlicher Arbeitsbereich für Ego, Glaubenssätze, Ängste und alte Prägungen. Wähle einen Bereich, dann ein Thema. Jedes Thema führt dich in Schritten von der Situation bis zum neuen Satz. Nur du siehst das.</p><p>'
		. '<a class="mxk-btn mxk-btn2" href="' . esc_url( mxtf_url( array( 'v' => 'glauben' ) ) ) . '">Meine Glaubenssätze</a> ' . mxtf_form( 'mxtf_export', array(), 'Alles als Text laden' ) . '</p></div>';
	foreach ( mxtf_themen() as $key => $b ) {
		$h .= '<details class="mxtf-b"><summary>' . esc_html( $b[0] ) . '</summary>';
		foreach ( $b[1] as $slug => $x ) { $n = mxtf_zahl( $slug ); $h .= '<a class="mxtf-t" href="' . esc_url( mxtf_url( array( 't' => $slug ) ) ) . '"><span>' . esc_html( $x[0] ) . '</span>' . ( $n ? '<em>' . $n . ( 1 === $n ? ' Eintrag' : ' Einträge' ) . '</em>' : '' ) . '</a>'; }
		$h .= '</details>';
	}
	$e = mxtf_eigene();
	$h .= '<details class="mxtf-b"' . ( $e ? ' open' : '' ) . '><summary>✍️ Eigene Themen</summary>';
	foreach ( $e as $slug => $name ) { $n = mxtf_zahl( $slug ); $h .= '<a class="mxtf-t" href="' . esc_url( mxtf_url( array( 't' => $slug ) ) ) . '"><span>' . esc_html( $name ) . '</span>' . ( $n ? '<em>' . $n . '</em>' : '' ) . '</a>'; }
	$h .= '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="padding:12px 16px;border-top:1px solid #e6e0fa"><input type="hidden" name="action" value="mxtf_eigen">' . wp_nonce_field( 'mxtf', '_wpnonce', true, false ) . '<input type="text" name="name" maxlength="80" placeholder="Neues Thema, zum Beispiel: Mein Umgang mit Ärger" style="width:100%;box-sizing:border-box;margin-bottom:8px"><button class="mxk-btn mxk-btn2">Thema anlegen</button></form></details>';
	return $h;
}
