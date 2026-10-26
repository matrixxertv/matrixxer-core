<?php
/* Matrixxer Core – Modul: "Funktionen &amp; Neues" – Aufklappfeld mit zwei Reitern.
   Reiter "Funktionen": was jede Kachel kann (mxnw_funktionen).
   Reiter "Neu": kurze Roadmap-Einträge nach Datum (mxnw_liste), Status: neu | test | bald.
   Kommt etwas Neues dazu: oben in mxnw_liste() eintragen UND die Kachel in mxnw_funktionen() ergänzen oder anpassen.
   Kurz und für alle lesbar halten, keine Technik, keine Kosten. Nur der Admin-Bereich bleibt ungenannt. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

// Reiter "Funktionen": icon, name, text, status (leer | test)
function mxnw_funktionen() {
	$f = array(
		array( '✅', 'Heute für dich', 'Deine Liste für den Tag auf der Startseite. Alles lässt sich abhaken, Dinge mit Zähler zählst du direkt mit Plus hoch. Tippst du auf den Namen, springst du in den passenden Bereich. Meditation, Atmen und die Arbeit mit Alma und Luna haken sich selbst ab, wenn du sie gemacht hast.', '' ),
		array( '🔮', 'Tageskarte', 'Jeden Tag eine andere Karte mit Impuls und einer kleinen Übung. Du findest sie als Knopf in der Hallo-Kachel. Sie öffnet sich als Fenster, nichts verschiebt sich.', '' ),
		array( '🤝', 'Wochenchallenge', 'Jede Woche zählt die ganze Community gemeinsam auf ein Ziel, zum Beispiel bewusste Momente. Jedes Plus von dir füllt den Balken auf der Startseite.', '' ),
		array( '🎭', 'Beobachter', 'Werde zum Beobachter deiner selbst. Reiter Aspekte: zähle, wie oft du deine Rollen wechselst (mit Aspekt und Ort), lerne Ego, Aspekte und den Beobachter kennen und übe mit zehn kleinen Werkzeugen. Reiter Realitätssprünge: halte Bewusstseinsbrüche (Mikro-Filmrisse), Realitätsbrüche und Realitätssprünge fest, erfahre mehr dazu und werte deine Einträge nach Mustern aus. Die vier Zähler stehen auch auf der Startseite zum Antippen.', 'neu' ),
		array( '📅', '52 Wochen Programm', 'Impuls, Aufgabe und Frage der Woche aus dem 52-Wochen-Programm, dazu dein Journal und die Community-Beiträge. Hier startest du auch das Programm. Ganz unten steht das ganze Programm zum Aufklappen.', '' ),
		array( '👤', 'Mein Fortschritt', 'Woche, Übungen, Level, Abzeichen und deine Reise auf einen Blick.', '' ),
		array( '📖', 'Beiträge', 'Lies, was andere aus der Community geteilt haben, sortiert nach Woche.', '' ),
		array( '🌬', 'Atmen', 'Sechs Atemübungen mit Atemball und Erklärungen: Ruhige Atmung 4-6 und Tiefe Ruhe 4-8-3 für Ruhe, Entspannung und Erdung, die Atempause nach Buteyko und drei Stufen-Trainings, die Schritt für Schritt Stressresistenz und CO₂-Toleranz steigern.', '' ),
		array( '🔬', 'Nachtlabor', 'Klartraum üben: Reality-Check- und Austrittszähler, Tagesschritte, Wecker-Plan fürs Traumfenster, das komplette Traumjournal, die Intention für die Nacht, ein hypnotischer Entspannungs-Bildschirm mit Klang und deinem Satz, Traumzeichen, deine 28-Tage-Kurve und ein Lehrplan mit einer Lektion und Übung pro Woche.', '' ),
		array( '🔢', 'Zähler', 'Sechs Zähler für den Alltag: Reality Check, Bewusst geworden, Dankbarkeit, Meditation, Austritts-Versuche und Atemübung.', '' ),
		array( '🔮', 'FLUX', 'Die Frage der Woche an FLUX: Stelle hier deine persönliche Frage.', '' ),
		array( '🎬', 'Mediathek', 'Onlinekongress, Interviews, Live-Meetings, Frequenzen und binaurale Beats zum Anschauen und Anhören, für alle ohne Anmeldung. Du findest sie im Menü der Website.', '' ),
		array( '🤝', 'Buddy', 'Üben zu zweit: Die Kachel ist immer da. Sobald das Buddy-System startet, findest du hier deinen Buddy.', 'bald' ),
		array( '🎁', 'Geschenke', 'Deine Willkommens-Geschenke für den Start.', '' ),
		array( '🔒', 'Logbuch', 'Dein privates Tagebuch für Stimmung, Körper, Zyklus (auch, ob du intim warst), Ernährung und Muster. Es zeigt dir, was zusammenhängt.', '' ),
		array( '🧭', 'Portal', 'Der Bereich für Tiefgänger, kommt ab 2027 und gehört nicht zur kostenlosen Community: AI-Mind, Wandel, Klartraum-Unterricht und Übungsreihen.', 'portal' ),
		array( '🧠', 'AI-Mind', 'Fragen an das Wissen aus Blog und Videos von Nicki und Jonathan.', 'portal' ),
		array( '🦋', 'Wandel', 'Innere Arbeit mit Alma für Ego-Transformation: geführte Sitzungen und Gespräche zum Nachlesen. Themen: Selbstwert und Selbstbild, Kindheit und Familie, Ängste und Blockaden, Glaubenssätze, Ego, Anteile und Schatten, Gefühle und Körper, Weiblichkeit, Loslassen und Verlustangst, Beziehungen und Grenzen, Arbeit, Erfolg und Geld, spirituelle Entwicklung, Vertrauen und Versorgtsein, Identität und Sinn, Neu verankern.', 'portal' ),
		array( '🌌', 'Klartraum-Unterricht', 'Einzelunterricht mit Luna, deiner persönlichen Traumlehrerin, Schritt für Schritt bis zum Klartraum. Erst eine Bestandsaufnahme: Was bremst dich? Dann Lektionen und Trainings zu Traumerinnerung (10 Methoden), 16 Reality Checks, Auslösern und Einschlaf-Sätzen, 10 Klartraum-Techniken und Klarträume halten. Jede Übung trainierst du mehrere Tage mit täglichem Check-in, Ranglisten zeigen, was bei dir wirkt. Dazu das Nachtlabor mit Tagesplan „Mein Tag im Kloster“, Reality-Check-Zähler, Wecker-Plan, Fortschrittskurve, Traumzeichen und Wochenrückblick mit Luna.', 'portal' ),
	);
	return $f;
}
// Reiter "Neu": Datum => Liste von array( Status, Text ). Status: neu | test | bald | leer
function mxnw_liste() {
	return array(
		'2026-10-26' => array(
			array( 'neu', '<b>Beobachter, Aspekte</b>: zwei neue Reiter. „Glaubenssätze“: eigene Glaubenssätze sammeln, einem Aspekt zuordnen und einen neuen Satz dazu formulieren. „Versöhnung &amp; Führung“: ein geführtes Gespräch mit dem Aspekt, der quer schießt, mit Vereinbarung am Ende. Beides ist nur für dich sichtbar.' ),
			array( 'neu', '<b>Beobachter, Aspekte: Trigger</b>: Neuer Reiter „⚡ Trigger“ mit Erklärung (was ist ein Trigger, warum reagiert das Ego, wie kommst du in den Beobachter), Eintragen mit Auslöser, Reaktion, Aspekt und Stärke, Liste nach Jahr, Monat, Woche und Tag und Auswertung. Trigger stehen nicht mehr im Logbuch, bisherige Einträge bleiben erhalten und erscheinen hier.' ),
			array( 'neu', '<b>Meine Analyse</b> für alle: Eine KI schreibt dir einmal alle 7 Tage eine Auswertung aus deinen eigenen Daten, kein Chat, mit Wunsch-Profil. Unter Einstellungen → KI-Analyse hakst du jede Datenquelle einzeln an. Ohne Haken liest und sendet sie nichts. Eigene Kachel in Mein Fortschritt.' ),
			array( 'neu', '<b>Mein Fortschritt</b>: Die Beobachter-Auswertungen sind jetzt vollständig dabei (Tageszeit der Wechsel, Glaubenssätze, Gespräche, eigene Beobachtungen, letzte Brüche und Sprünge).' ),
			array( 'neu', '<b>Traumjournal</b>: neuer Bereich „Schlaf“ mit Dropdowns: wie lange geschlafen, Schlafunterbrechung (wie oft, nach welcher Zeit, freiwillig oder von selbst) und wie ausgeruht. Der Kopfbereich ist kompakter.' ),
			array( 'neu', '<b>Beobachter</b>: Selbstbeobachtung („In welchem Aspekt bin ich gerade?“) mit Wechsel-Eintrag, Erfahrung teilen im Austausch (neue Kategorien Aspekte und Realitätssprünge), eigene Beobachtungen nur für dich, neues Wissen „Jeder Aspekt verhält sich anders“.' ),
		),
		'2026-10-25' => array(
			array( 'neu', '<b>Beobachter</b>: neue Kachel mit zwei Reitern. Aspekte: Rollenwechsel zählen, Wissen und Werkzeug. Realitätssprünge: Bewusstseinsbrüche, Realitätsbrüche und Realitätssprünge festhalten und auswerten.' ),
			array( 'neu', '<b>Startseite</b>: die vier Beobachter-Zähler zum Antippen stehen neben den Aufgaben, die Wochenchallenge darunter. Am Computer erscheinen sie auch oben auf jeder Unterseite.' ),
			array( 'neu', '<b>Tageskarte</b>: jetzt ein Knopf in der Hallo-Kachel, die Karte öffnet sich als Fenster.' ),
			array( 'neu', '<b>Heute für dich</b>: alles abhakbar, Zähler mit Plus, Tipp auf den Namen führt in den Bereich. Meditation, Atmen, Alma und Luna haken sich selbst ab.' ),
			array( 'neu', '<b>Mein Fortschritt</b>: die Wochenchallenge steht direkt unter den Kacheln, und in der Statistik (Heute, 7 Tage, Insgesamt) sind mehr Zahlen zu sehen.' ),
			array( 'neu', '<b>Logbuch</b>: im Zyklus lässt sich für jeden Tag eintragen, ob du intim warst.' ),
			array( 'neu', '<b>Kacheln</b>: neue Reihenfolge, Buddy ist immer sichtbar und Mein Fortschritt steht direkt vor den Einstellungen.' ),
		),
		'2026-10-23' => array(
			array( 'neu', '<b>Nachtlabor</b>: die Reiter laden ihren Inhalt direkt darunter, ohne neue Seite.' ),
			array( 'neu', '<b>Mediathek</b>: jetzt eine öffentliche Seite für alle, ohne Anmeldung, mit Kongress, Interviews, Live-Meetings, Frequenzen und binauralen Beats.' ),
			array( 'neu', '<b>Logbuch</b>: alles in kleinen Kacheln (Tagebuch, Stimmung, Körper, Zyklus, Ernährung und mehr, dazu Verlauf, Was fällt auf? und Einstellungen). Tippst du eine an, öffnet sie sich direkt darunter.' ),
			array( 'neu', '<b>Erinnerung nach einer Pause</b>: in Mein Fortschritt einschaltbar. Nach 3 Tagen ohne Besuch kommt eine freundliche Mail, nur eine pro Pause.' ),
			array( 'neu', '<b>52 Wochen Programm</b>: Start und Programm stehen jetzt an einer Stelle, die doppelte Kachel entfällt.' ),
			array( 'neu', '<b>Wochenchallenge</b>: jede Woche ein gemeinsames Ziel für die ganze Community, der Balken füllt sich sofort, wenn du zählst.' ),
			array( 'neu', '<b>52 Wochen Programm</b> (vorher Woche &amp; Journal): drei Reiter auf einer Seite: Meine Woche, Mein Journal und Community-Beiträge, ohne Seitenwechsel.' ),
			array( 'neu', '<b>Zähler</b>: Kacheln zum Hochzählen mit Plus, Reiter für Meditation, Entspannen und Atmen auf einer Seite.' ),
			array( 'neu', '<b>Mein Fortschritt</b>: Reiter für Heute, letzte 7 Tage und Insgesamt.' ),
			array( 'neu', '<b>Atmen</b>: in Stufe 3 beginnt das normale Atmen früher, nach etwa 12 Minuten.' ),
			array( 'portal', '<b>Wandel</b>: Fortschrittsbalken zeigt, wo du im Thema stehst.' ),
			array( 'portal', '<b>Klartraum-Unterricht</b>: Fortschrittsbalken, kürzere Antworten und Luna merkt sich deine Erkenntnisse und Sätze.' ),
		),
		'2026-10-22' => array(
			array( 'neu', '<b>Nachtlabor</b>: Klartraum üben mit Zählern, Entspannungs-Bildschirm, Traumjournal und Intention (die Träume-Kachel ist hier aufgegangen), Wecker-Plan, Kurve und Wochen-Lehrplan.' ),
			array( 'portal', '<b>Portal</b>: der Bereich für Tiefgänger mit AI-Mind, Wandel, Klartraum und Übungsreihen.' ),
			array( 'portal', '<b>Klartraum-Unterricht</b>: Einzelunterricht mit Luna bis zum Klartraum, mit eigenem Nachtlabor.' ),
			array( 'portal', '<b>Wandel</b>: innere Arbeit mit Alma, Schritt für Schritt.' ),
			array( 'neu', '<b>Logbuch</b>: dein privates Tagebuch für Körper, Zyklus, Ernährung und Muster.' ),
			array( 'neu', '<b>52 Wochen Programm</b>: das ganze Programm steht jetzt unten zum Aufklappen.' ),
			array( 'neu', '<b>Geschenke</b>: mit Zählern, Leveln und Abzeichen.' ),
		),
		'2026-10-21' => array(
			array( 'neu', '<b>52-Wochen-Programm</b> als eigener Bereich.' ),
			array( 'neu', '<b>Mein Fortschritt</b> mit Leveln, Abzeichen und Reise.' ),
			array( 'neu', '<b>Mediathek</b> mit Onlinekongress, Interviews und Frequenzen.' ),
			array( 'neu', '<b>Aktivierungscodes</b> für Essenzen und Transmissionen.' ),
		),
		'2026-10-20' => array(
			array( 'neu', '<b>Traumprotokoll</b> und <b>Einschlaf-Ritual</b>.' ),
			array( 'neu', '<b>Atemübungen</b> in drei Stufen.' ),
			array( 'neu', '<b>Dankbarkeit</b> als dritter Zähler.' ),
			array( 'portal', '<b>AI-Mind</b>: Fragen an Blog und Videos.' ),
		),
	);
}
function mxnw_neuester() { $k = array_keys( mxnw_liste() ); rsort( $k ); return $k ? $k[0] : ''; }
function mxnw_ungesehen() { return is_user_logged_in() && ( $n = mxnw_neuester() ) && (string) get_user_meta( get_current_user_id(), 'mxnw_gesehen', true ) < $n; }
function mxnw_css() {
	return '<style>.mxnw-in{color:#14112b!important;line-height:1.5;font-size:15.5px}.mxnw-in *{color:#14112b!important}.mxnw-in .mxnw-neu{color:#fff!important}'
		. '.mxnw-tabs{display:flex;gap:8px;margin:0 0 12px}.mxnw-tabs button{flex:1;position:relative;padding:11px 10px;border-radius:12px;border:1px solid #b9a6f5;background:#fff;color:#14112b!important;font:inherit;font-weight:800;font-size:15px;cursor:pointer}'
		. '.mxnw-tabs button[aria-selected=true]{background:#5b34d1;border-color:#5b34d1;color:#fff!important}.mxnw-in .mxnw-tabs button[aria-selected=true]{color:#fff!important}'
		. '.mxnw-in .mxnw-neu{display:inline-block;margin-left:6px;padding:1px 8px;border-radius:999px;background:#d03a38;font-size:11.5px;font-weight:800;vertical-align:middle}'
		. '.mxnw-in .mxnw-zu{display:block;box-sizing:border-box;max-width:100%;width:100%;margin:0 0 12px;padding:12px 14px;border-radius:12px;border:2px solid #c9a13b;background:#fff3d0;color:#14112b!important;font:inherit;font-weight:800;font-size:15px;cursor:pointer;box-shadow:none}.mxnw-in .mxnw-zu2{margin:14px 0 0}.mxnw-in h4{margin:14px 0 6px;font-size:15px;opacity:.85;font-weight:800}.mxnw-in ul{margin:0;padding-left:20px}.mxnw-in li{margin:0 0 7px}'
		. '.mxnw-f{display:flex;gap:12px;padding:9px 0;border-top:1px solid #d9cffa}.mxnw-f:first-child{border-top:0}.mxnw-f>span{font-size:22px;line-height:1.3}.mxnw-f b{display:block}.mxnw-f small{font-size:14.5px;display:block;opacity:.9}'
		. '.mxnw-in .mxnw-st{display:inline-block;margin-left:6px;padding:1px 8px;border-radius:999px;font-size:11.5px;font-weight:800;vertical-align:middle;background:#e5d9ff}.mxnw-in .mxnw-st.neu{background:#d8f0dc}.mxnw-in .mxnw-st.bald{background:#fdeccb}'
		. '</style>';
}
function mxnw_status( $s ) { $t = array( 'neu' => 'neu', 'test' => 'in Erprobung', 'bald' => 'bald', 'portal' => 'Portal · ab 2027' ); return isset( $t[ $s ] ) ? ' <span class="mxnw-st ' . esc_attr( $s ) . '">' . esc_html( $t[ $s ] ) . '</span>' : ''; }
function mxnw_funktionen_liste() {
	$h = '';
	foreach ( mxnw_funktionen() as $f ) { $h .= '<div class="mxnw-f"><span>' . $f[0] . '</span><div><b>' . wp_kses( $f[1], array() ) . mxnw_status( $f[3] ) . '</b><small>' . esc_html( $f[2] ) . '</small></div></div>'; }
	return $h;
}
// Startseite fuer Besucher ohne Anmeldung: alle Kacheln als Vorschau (nicht anklickbar) und die Funktionsliste zum Aufklappen
function mxnw_gate_html() {
	$h = mxnw_css() . '<style>.mxnw-vg{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px;margin:12px 0 0;pointer-events:none;user-select:none;-webkit-user-select:none}@media(max-width:900px){.mxnw-vg{grid-template-columns:repeat(3,minmax(0,1fr))}}@media(max-width:560px){.mxnw-pb{padding:16px}.mxnw-pk h3{font-size:19px}.mxnw-vg3 .mxnw-vk{align-items:flex-start;text-align:left}.mxnw-vg3 .mxnw-vk span{font-size:11.5px}.mxnw-vg{grid-template-columns:repeat(3,minmax(0,1fr));gap:8px}.mxnw-vk{min-height:0!important;padding:10px 6px!important;border-radius:14px!important;align-items:center;text-align:center}.mxnw-vk .i{font-size:22px!important;margin-bottom:4px!important}.mxnw-vk b{font-size:12.5px!important}.mxnw-vk small{font-size:9.5px!important;margin-top:4px!important;padding:1px 6px!important;align-self:center!important}}'
		. '.mxnw-vk{display:flex;flex-direction:column;justify-content:space-between;min-height:96px;padding:12px 12px;border-radius:18px;background:#120c2e;border:1px solid rgba(255,255,255,.14);cursor:default}.mxnw-vk .i{font-size:28px;line-height:1;margin-bottom:8px}.mxnw-vk b{display:block;font-size:15.5px;line-height:1.25;color:#fff!important}.mxnw-vk small{display:inline-block;align-self:flex-start;margin-top:8px;padding:2px 8px;border-radius:999px;background:rgba(255,255,255,.14);color:#e6e1ff!important;font-size:11.5px;font-weight:700}'
		. '.mxnw-vp{background:linear-gradient(160deg,#2a1560,#120c2e)!important;border-color:rgba(243,210,122,.55)!important}.mxnw-vp span{display:block;margin-top:6px;font-size:13px;color:#e6e1ff!important;line-height:1.35}.mxnw-vg3{grid-template-columns:repeat(3,minmax(0,1fr))}.mxnw-pb{margin:22px 0 0;padding:22px;border-radius:22px;border:2px solid #e0a93a;background:linear-gradient(135deg,#1a1048,#0b0720);color:#fff}.mxnw-pk{display:flex;gap:16px;justify-content:space-between;align-items:flex-start;flex-wrap:wrap}.mxnw-pk h3{margin:0 0 6px;color:#fff!important;font-size:22px}.mxnw-pk p{margin:0;max-width:640px;color:#d9d3f5!important;line-height:1.5}.mxnw-pz{padding:7px 14px;border-radius:999px;background:linear-gradient(135deg,#f3d27a,#e0a93a);color:#2a1c00;font-weight:800;font-size:14px;white-space:nowrap}.mxnw-vh{margin:28px 0 0}.mxnw-vh h2{margin:0 0 4px}.mxnw-fa{margin:18px 0 0;border-radius:18px;border:2px solid #7c4dff;background:#efe9ff;color:#14112b}.mxnw-fa>summary{cursor:pointer;list-style:none;display:flex;justify-content:space-between;align-items:center;gap:10px;padding:18px 20px;font-weight:700;font-size:20px;color:#14112b!important}.mxnw-fa>summary small{display:block;margin-top:4px;font-size:15px;font-weight:400}.mxnw-fa>summary::-webkit-details-marker{display:none}.mxnw-fa>summary::after{content:"\25BE";transition:transform .2s}.mxnw-fa[open]>summary::after{transform:rotate(180deg)}.mxnw-fa>.mxnw-in{padding:0 18px 14px}</style>';
	$h .= '<div class="mxnw-vh"><h2>Das erwartet dich in der Community</h2><p>So sieht dein Bereich nach der Anmeldung aus. Jede Kachel ist ein Teil davon.</p></div><div class="mxnw-vg" aria-label="Vorschau der Bereiche">';
	foreach ( mxnw_funktionen() as $f ) { if ( 'portal' === $f[3] ) { continue; } $h .= '<div class="mxnw-vk"><div><div class="i">' . $f[0] . '</div><b>' . wp_kses( $f[1], array() ) . '</b></div></div>'; }
	$h .= '</div>'
		. '<div class="mxnw-pb"><div class="mxnw-pk"><div><h3>&#129517; Portal: für Tiefgänger</h3><p>Der vertiefende Bereich für alle, die noch tiefer gehen wollen. Er gehört nicht zur kostenlosen Community und ist für jeden sichtbar, damit du weißt, was kommt.</p></div><span class="mxnw-pz">Kommt ab 2027</span></div><div class="mxnw-vg mxnw-vg3">';
	foreach ( array( array( '🧠', 'AI-Mind', 'Fragen an das Wissen von Nicki und Jonathan' ), array( '🦋', 'Wandel', 'Innere Arbeit mit Alma' ), array( '🌌', 'Klartraum-Unterricht', 'Einzelunterricht mit Luna' ) ) as $x ) { $h .= '<div class="mxnw-vk mxnw-vp"><div><div class="i">' . $x[0] . '</div><b>' . esc_html( $x[1] ) . '</b><span>' . esc_html( $x[2] ) . '</span></div></div>'; }
	$h .= '</div></div>';
	$h .= '<details class="mxnw-fa"><summary><span><b>Hier findest du alle Funktionen der Community</b><small>Tippe hier: Du siehst zu jeder Kachel, was sie kann und was du damit machen kannst.</small></span></summary><div class="mxnw-in">' . mxnw_funktionen_liste() . '</div></details>';
	return $h;
}
// Inhalt mit zwei Reitern
function mxnw_inhalt() {
	$ung = mxnw_ungesehen();
	$h = '<div class="mxnw-in" data-n="' . esc_attr( wp_create_nonce( 'mxnw' ) ) . '" data-u="' . esc_url( admin_url( 'admin-ajax.php' ) ) . '" data-ung="' . ( $ung ? '1' : '0' ) . '">'
		. '<button type="button" class="mxnw-zu">▴ Zuklappen</button>'
		. '<div class="mxnw-tabs" role="tablist"><button type="button" role="tab" aria-selected="true" data-t="f">Funktionen</button><button type="button" role="tab" aria-selected="false" data-t="n">Neu' . ( $ung ? '<span class="mxnw-neu">&#9679;</span>' : '' ) . '</button></div>'
		. '<div data-p="f">';
	$h .= mxnw_funktionen_liste();
	$h .= '</div><div data-p="n" hidden>';
	$l = mxnw_liste(); krsort( $l );
	foreach ( $l as $d => $items ) {
		$h .= '<h4>' . esc_html( date_i18n( 'j. F Y', strtotime( $d . ' 12:00' ) ) ) . '</h4><ul>';
		foreach ( $items as $x ) { $h .= '<li>' . wp_kses( $x[1], array( 'b' => array() ) ) . mxnw_status( $x[0] ) . '</li>'; }
		$h .= '</ul>';
	}
	$h .= '</div><button type="button" class="mxnw-zu mxnw-zu2">▴ Liste zuklappen</button></div>';
	static $js = false;
	if ( ! $js ) {
		$js = true;
		$h .= '<script>(function(){document.addEventListener("click",function(e){var z=e.target.closest&&e.target.closest(".mxnw-zu");if(z){var pp=z.closest("#mxnw-p"),kk=document.getElementById("mxnw-k");if(pp){pp.hidden=true;if(kk){kk.setAttribute("aria-expanded","false");var sm=kk.querySelector("small");if(sm)sm.textContent="Antippen";kk.scrollIntoView({behavior:"smooth",block:"center"})}}else{var dd=z.closest("details.mxnw");if(dd){dd.open=false;dd.scrollIntoView({behavior:"smooth",block:"center"})}}return}var b=e.target.closest&&e.target.closest(".mxnw-tabs button");if(!b)return;var r=b.closest(".mxnw-in");r.querySelectorAll(".mxnw-tabs button").forEach(function(x){x.setAttribute("aria-selected",x===b?"true":"false")});r.querySelectorAll("[data-p]").forEach(function(p){p.hidden=p.getAttribute("data-p")!==b.getAttribute("data-t")});'
			. 'if(b.getAttribute("data-t")==="n"&&r.getAttribute("data-ung")==="1"){r.setAttribute("data-ung","0");document.querySelectorAll(".mxnw-neu,.mxnw-badge").forEach(function(x){x.remove()});var f=new FormData();f.append("action","mxnw_gesehen");f.append("n",r.getAttribute("data-n"));try{fetch(r.getAttribute("data-u"),{method:"POST",credentials:"same-origin",body:f})}catch(x){}}});})();</script>';
	}
	return $h;
}

// Kachel neben "Hallo" (App und Handy): kleine Kachel, das Feld klappt darunter über die ganze Breite auf
function mxnw_kachel() {
	if ( ! is_user_logged_in() ) { return array( '', '' ); }
	$ung = mxnw_ungesehen();
	$css = '<style>.mxa-top{display:grid;grid-template-columns:minmax(0,2fr) minmax(0,1fr);gap:10px;margin-bottom:14px;align-items:stretch}.mxa-top>.mxa-kopf{margin:0!important}'
		. '.mxa button.mxnw-k{position:relative;display:flex;flex-direction:column;justify-content:center;align-items:flex-start;gap:6px;padding:14px 12px;border-radius:22px;border:1px solid rgba(255,255,255,.14);background:radial-gradient(160px 120px at 90% 0,rgba(243,210,122,.28),transparent 70%),#0b0720;color:#fff;font:inherit;text-align:left;cursor:pointer;width:100%}'
		. '.mxa button.mxnw-k .i{font-size:26px;line-height:1}.mxa button.mxnw-k b{font-size:15.5px;line-height:1.2;color:#fff}.mxa button.mxnw-k small{font-size:12.5px;color:#cfc8ff}.mxa button.mxnw-k[aria-expanded=true]{border-color:#f3d27a}'
		. '.mxa .mxnw-k .mxnw-badge{position:absolute;top:10px;right:10px;padding:2px 8px;border-radius:999px;background:#d03a38;color:#fff;font-size:11px;font-weight:800}'
		. '.mxa .mxnw-p{margin:0 0 14px;padding:14px 16px 16px;border-radius:20px;border:1px solid #b9a6f5;background:#efe9ff}</style>';
	$k = '<button type="button" class="mxnw-k" id="mxnw-k" aria-expanded="false" aria-controls="mxnw-p"><span class="i">&#10024;</span><b>Funktionen &amp; Neues</b><small>Antippen</small>' . ( $ung ? '<span class="mxnw-badge">Neu</span>' : '' ) . '</button>';
	$p = mxnw_css() . '<div class="mxnw-p" id="mxnw-p" hidden>' . mxnw_inhalt() . '</div><script>(function(){var k=document.getElementById("mxnw-k"),p=document.getElementById("mxnw-p");if(!k||!p)return;k.addEventListener("click",function(){var o=p.hidden;p.hidden=!o;k.setAttribute("aria-expanded",o?"true":"false");k.querySelector("small").textContent=o?"Schließen":"Antippen";if(o){p.scrollIntoView({behavior:"smooth",block:"nearest"});}});})();</script>';
	return array( $css . $k, $p );
}
// Computer: ausklappbare Zeile unter den Kacheln
function mxnw_html() {
	if ( ! is_user_logged_in() ) { return ''; }
	$ung = mxnw_ungesehen();
	return mxnw_css() . '<style>.mxnw{margin:0 0 14px;border-radius:16px;border:1px solid #b9a6f5;background:#efe9ff!important;color:#14112b!important;line-height:1.5}.mxnw summary{cursor:pointer;list-style:none;display:flex;align-items:center;justify-content:space-between;gap:10px;padding:14px 18px;font-weight:700;font-size:17px;color:#14112b!important}'
		. '.mxnw summary::-webkit-details-marker{display:none}.mxnw summary::after{content:"\25BE";font-size:16px;transition:transform .2s}.mxnw[open] summary::after{transform:rotate(180deg)}.mxnw .mxnw-badge{display:inline-block;margin-left:8px;padding:2px 9px;border-radius:999px;background:#d03a38;color:#fff;font-size:12px;font-weight:800;vertical-align:middle}.mxnw>.mxnw-wrap{padding:0 18px 16px}</style>'
		. '<details class="mxnw" id="mxnw"><summary><span>&#10024; Funktionen der Community &amp; was neu ist' . ( $ung ? '<span class="mxnw-badge">Neu</span>' : '' ) . '</span></summary><div class="mxnw-wrap">' . mxnw_inhalt() . '</div></details>';
}
add_action( 'wp_ajax_mxnw_gesehen', function () {
	check_ajax_referer( 'mxnw', 'n' ); update_user_meta( get_current_user_id(), 'mxnw_gesehen', mxnw_neuester() ); wp_send_json_success();
} );
// Community-Startseite: unter der letzten Kachel, über dem Ideen-Kasten (Priorität 98, der Ideen-Kasten hängt bei 99 an)
add_filter( 'the_content', function ( $c ) {
	if ( ! function_exists( 'mxco_is_page' ) || ! mxco_is_page() || ! in_the_loop() || ! is_main_query() || ! is_user_logged_in() ) { return $c; }
	if ( ! empty( $_GET['ansicht'] ) || ! empty( $_GET['bereich'] ) ) { return $c; }
	return $c . '<div style="max-width:1040px;margin:26px auto 0">' . mxnw_html() . '</div>';
}, 98 );
