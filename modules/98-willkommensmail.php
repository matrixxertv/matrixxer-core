<?php
/**
 * Matrixxer Core: Willkommensmail nach der Anmeldung (Präfix mxwm_).
 * Wer sich über das Formular auf /community (kostenloser Kurs) registriert, bekommt eine kurze Mail mit der Anmeldung (E-Mail-Adresse, Links, "Passwort vergessen").
 * Das Passwort steht aus Sicherheitsgründen nie in der Mail. Jede Person bekommt die Mail nur einmal.
 * Im Admin-Bereich (Kachel "Willkommensmail"): Mail an alle der letzten 24 Stunden nachsenden und Probemail an dich selbst.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function mxwm_text( $u ) {
	$v = function_exists( 'mxco_anzeige' ) ? mxco_anzeige( $u->ID ) : ''; if ( '' === $v ) { $v = trim( (string) $u->first_name ); } if ( '' === $v ) { $v = trim( (string) $u->display_name ); } if ( '' === $v ) { $v = 'du'; }
	$t = "Hallo " . $v . ",\n\nschön, dass du da bist! Dein kostenloses Konto bei Matrixxer ist angelegt.\n\n"
		. "So meldest du dich an:\n"
		. "E-Mail-Adresse: " . $u->user_email . "\n"
		. "Passwort: das Passwort, das du bei der Anmeldung gewählt hast\n\n"
		. "Dein BaseCamp: " . home_url( '/community/' ) . "\n"
		. "Die Matrixxer App fürs Handy: https://matrixxer.com/matrixxer-mobile-app/\n\n"
		. "Passwort vergessen? Hier kannst du dir ein neues setzen:\n" . wp_lostpassword_url() . "\n\n"
		. "Wir wünschen dir viel Freude und spannende Erkenntnisse.\n\nHerzliche Grüße\nNicki & Jonathan";
	return array( 'Willkommen bei Matrixxer, ' . ( 'du' === $v ? 'schön, dass du da bist' : $v ), $t );
}
function mxwm_fehler( $e = null ) { static $l = array(); if ( $e instanceof WP_Error ) { $l[] = $e->get_error_message(); return; } $r = $l; $l = array(); return $r; }
add_action( 'wp_mail_failed', function ( $e ) { mxwm_fehler( $e ); } );
function mxwm_senden( $uid, $immer = false, $merken = true ) {
	$u = get_userdata( $uid ); if ( ! $u || ! is_email( $u->user_email ) ) { return false; }
	if ( ! $immer && get_user_meta( $uid, 'mxwm_gesendet', true ) ) { return false; }
	list( $b, $t ) = mxwm_text( $u );
	mxwm_fehler();
	$hd = array(); $fe = array(); $ok = false;
	// Absender: erst die gemerkte Adresse, dann das SMTP-Postfach, dann Admin-Adresse. Sagt der Server "gehört info@...", wird genau diese Adresse gemerkt und noch einmal gesendet.
	for ( $v = 0; $v < 2 && ! $ok; $v++ ) {
		$von = sanitize_email( (string) get_option( 'mxwm_von' ) );
		$cb = function ( $m ) use ( $von ) { $a = is_email( $von ) ? $von : ( ! empty( $m->Username ) && is_email( $m->Username ) ? $m->Username : sanitize_email( (string) get_option( 'admin_email' ) ) ); if ( is_email( $a ) ) { $m->setFrom( $a, 'Matrixxer', false ); $m->Sender = $a; } };
		add_action( 'phpmailer_init', $cb, 999 );
		$ok = (bool) wp_mail( $u->user_email, $b, $t, $hd ); remove_action( 'phpmailer_init', $cb, 999 );
		$f2 = mxwm_fehler(); $fe = array_merge( $fe, $f2 );
		if ( ! $ok && preg_match( '/owned by user\s+([^\s,;<>]+@[^\s,;<>]+)/i', implode( ' ', $f2 ), $mm ) && is_email( $mm[1] ) && strtolower( $mm[1] ) !== strtolower( $von ) ) { update_option( 'mxwm_von', strtolower( $mm[1] ), false ); } else { break; }
	}
	if ( $ok ) { $fe = array(); }
	$GLOBALS['mxwm_last'] = array_merge( (array) ( $GLOBALS['mxwm_last'] ?? array() ), $fe );
	update_user_meta( $uid, 'mxwm_log', wp_date( 'j.n. H:i:s' ) . ( $ok ? ' Server hat die Mail angenommen' : ' Server hat abgelehnt' ) . ( $fe ? ': ' . implode( ' | ', array_slice( $fe, 0, 2 ) ) : '' ) . ' [' . 'Versand: ' . ( mxsm_cfg() ? 'eigenes SMTP' : 'Server-Einstellung' ) . ']' );
	if ( $ok && $merken ) { update_user_meta( $uid, 'mxwm_gesendet', time() ); }
	return $ok;
}
// Alle Neuanmeldungen der letzten 24 Stunden mit Stand: ok = bekommt die Mail, sonst Grund
function mxwm_neue() {
	$von = gmdate( 'Y-m-d H:i:s', time() - DAY_IN_SECONDS ); $r = array();
	foreach ( get_users( array( 'number' => 300, 'orderby' => 'registered', 'order' => 'DESC', 'date_query' => array( array( 'after' => $von, 'inclusive' => true, 'column' => 'user_registered' ) ) ) ) as $u ) {
		$g = '';
		if ( user_can( $u, 'manage_options' ) ) { $g = 'Administrator'; }
		elseif ( ! is_email( $u->user_email ) ) { $g = 'keine gültige E-Mail-Adresse'; }
		elseif ( $gz = (int) get_user_meta( $u->ID, 'mxwm_gesendet', true ) ) { $g = 'Mail schon gesendet am ' . wp_date( 'j.n. H:i', $gz ) . ' Uhr' . ( $gz < strtotime( $u->user_registered . ' UTC' ) + 120 ? ' (automatisch bei der Anmeldung)' : ' (nachgesendet)' ); }
		elseif ( function_exists( 'wc_get_orders' ) && wc_get_orders( array( 'customer_id' => $u->ID, 'limit' => 1, 'return' => 'ids' ) ) ) { $g = 'Käufer:in, bekommt die Mail aus dem Shop'; }
		$r[] = array( $u, $g );
	}
	return $r;
}
function mxwm_kandidaten() { $k = array(); foreach ( mxwm_neue() as $x ) { if ( '' === $x[1] ) { $k[] = $x[0]; } } return $k; }
function mxwm_html( $n ) {
	$k = mxwm_kandidaten(); $u = wp_get_current_user(); list( $b, $t ) = mxwm_text( $u );
	$h = '<div class="mxk-card"><h3>Willkommensmail</h3><p class="mxk-small" style="margin:0 0 8px">Neue Mitglieder, die sich über das Formular auf der BaseCamp-Seite anmelden, bekommen die Mail jetzt automatisch (nur einmal). Hier kannst du sie für die letzten 24 Stunden nachsenden. Wer im Shop gekauft hat, bekommt die Mail aus dem Shop und wird hier ausgelassen.</p>';
	$alle = mxwm_neue();
	$h .= '<p><b>' . count( $alle ) . '</b> ' . ( 1 === count( $alle ) ? 'Person hat' : 'Personen haben' ) . ' sich in den letzten 24 Stunden registriert, davon bekommen <b>' . count( $k ) . '</b> die Mail.</p>';
	if ( $alle ) { $h .= '<ul style="margin:0 0 10px;padding-left:20px">'; foreach ( array_slice( $alle, 0, 40 ) as $x ) { $u2 = $x[0]; $h .= '<li>' . ( '' === $x[1] ? '&#9993;&#65039; ' : '&#9899; ' ) . esc_html( trim( $u2->first_name . ' ' . $u2->last_name ) ?: $u2->display_name ) . ' <small>' . esc_html( $u2->user_email ) . ( '' === $x[1] ? '' : ' · ' . esc_html( $x[1] ) ) . ( ( $lg = get_user_meta( $u2->ID, 'mxwm_log', true ) ) ? '<br>Protokoll: ' . esc_html( $lg ) : '' ) . '</small></li>'; } $h .= '</ul>'; }
	elseif ( ! $k ) { $h .= '<p class="mxk-small">Niemand hat sich in den letzten 24 Stunden registriert.</p>'; }
	$f = function ( $akt, $knopf, $cl = '', $conf = '' ) { return '<button type="button" class="mxap-btn ' . $cl . '" data-mxwm="' . esc_attr( $akt ) . '"' . ( $conf ? ' data-conf="' . esc_attr( $conf ) . '"' : '' ) . '>' . esc_html( $knopf ) . '</button> '; };
	$offen = 0; foreach ( $alle as $x ) { if ( 0 === strpos( $x[1], 'Mail schon gesendet' ) && false !== strpos( (string) get_user_meta( $x[0]->ID, 'mxwm_log', true ), 'abgelehnt' ) ) { $offen++; } }
	$erneut = 0; foreach ( $alle as $x ) { if ( '' === $x[1] || 0 === strpos( $x[1], 'Mail schon gesendet' ) ) { $erneut++; } }
	$h .= '<div id="mxwm" data-n="' . esc_attr( wp_create_nonce( 'mxwm' ) ) . '" data-u="' . esc_url( admin_url( 'admin-ajax.php' ) ) . '">'
		. $f( 'test', 'Probemail an mich', 'zw' ) . ( $k ? $f( 'alle', 'Jetzt an ' . count( $k ) . ' senden', '', 'Die Willkommensmail jetzt an ' . count( $k ) . ' Person(en) senden?' ) : '' )
		. ( $offen ? $f( 'offen', 'Nur an die ' . $offen . ' offenen senden', '', 'Die Mail jetzt nur an die ' . $offen . ' Person(en) senden, bei denen der letzte Versand abgelehnt wurde?' ) : '' )
		. ( $erneut ? $f( 'nochmal', 'Allen ' . $erneut . ' noch einmal senden', 'zw', 'Die Mail jetzt an ' . $erneut . ' Person(en) noch einmal senden, auch an die, die sie schon bekommen haben? Manche bekommen sie dann doppelt.' ) : '' )
		. '<p class="mxk-small" id="mxwm-st" style="margin:10px 0 0;font-weight:700"></p></div>'
		. '<script>(function(){if(window.mxwmJ)return;window.mxwmJ=1;var busy=false;document.addEventListener("click",function(e){var b=e.target.closest?e.target.closest("[data-mxwm]"):null;if(!b||busy)return;var R=document.getElementById("mxwm");if(!R)return;var m=b.getAttribute("data-mxwm"),c=b.getAttribute("data-conf");if(c&&!confirm(c))return;busy=true;var st=document.getElementById("mxwm-st"),run=String(Date.now()),ok=0,bad=0,fe=[],tot=0;R.querySelectorAll("[data-mxwm]").forEach(function(x){x.disabled=true});st.textContent="Wird gesendet …";'
		. 'function ende(t){busy=false;R.querySelectorAll("[data-mxwm]").forEach(function(x){x.disabled=false});st.innerHTML=t}'
		. 'function schritt(){var f=new FormData();f.append("action","mxwm_senden");f.append("n",R.getAttribute("data-n"));f.append("modus",m);f.append("lauf",run);fetch(R.getAttribute("data-u"),{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){if(!j||!j.success){ende("Das hat leider nicht geklappt. "+(j&&j.data?j.data:"Bitte noch einmal versuchen."));return}var d=j.data;ok+=d.ok;bad+=d.bad;(d.fehler||[]).forEach(function(x){if(fe.indexOf(x)<0)fe.push(x)});tot=Math.max(tot,ok+bad+d.rest);st.textContent="Gesendet: "+(ok+bad)+" von "+tot+" …";if(d.rest>0&&(d.ok+d.bad)>0){schritt()}else{ende("Fertig: "+ok+" Mail(s) gesendet"+(bad?", "+bad+" konnten nicht gesendet werden":"")+"."+(fe.length?" Fehler: "+fe.slice(0,2).join(" | "):"")+" <a href=\""+location.pathname+location.search+"\">Liste aktualisieren</a>")}}).catch(function(){ende("Keine Verbindung. Bitte noch einmal versuchen. Schon gesendete Mails werden nicht doppelt gesendet.")})}schritt()})})();</script>';
	$h .= mxsm_html();
	$h .= '</div><div class="mxk-card"><h3>So sieht die Mail aus</h3><p class="mxk-small" style="margin:0 0 4px"><b>Betreff:</b> ' . esc_html( $b ) . '</p><pre style="white-space:pre-wrap;font:inherit;margin:0;font-size:14px">' . esc_html( $t ) . '</pre></div>';
	return $h;
}
// Senden in kleinen Päckchen (3 pro Anfrage), damit nichts hängen bleibt oder abbricht
add_action( 'wp_ajax_mxwm_senden', function () {
	check_ajax_referer( 'mxwm', 'n' ); if ( ! function_exists( 'mxap_ok' ) || ! mxap_ok() ) { wp_send_json_error( 'Kein Zugriff.' ); }
	if ( function_exists( 'set_time_limit' ) ) { @set_time_limit( 120 ); }
	$modus = sanitize_key( wp_unslash( $_POST['modus'] ?? '' ) ); $lauf = sanitize_key( wp_unslash( $_POST['lauf'] ?? '' ) ); $uid = get_current_user_id(); $ok = 0; $bad = 0;
	if ( 'test' === $modus ) {
		$r = mxwm_senden( $uid, true, false ); $fe = (array) ( $GLOBALS['mxwm_last'] ?? array() );
		wp_send_json_success( array( 'ok' => $r ? 1 : 0, 'bad' => $r ? 0 : 1, 'rest' => 0, 'fehler' => $fe ) );
	}
	$ziele = array();
	foreach ( mxwm_neue() as $x ) {
		if ( get_user_meta( $x[0]->ID, 'mxwm_lauf', true ) === $lauf ) { continue; }
		if ( 'alle' === $modus && '' === $x[1] ) { $ziele[] = $x[0]; }
		elseif ( 'offen' === $modus && 0 === strpos( $x[1], 'Mail schon gesendet' ) && false !== strpos( (string) get_user_meta( $x[0]->ID, 'mxwm_log', true ), 'abgelehnt' ) ) { $ziele[] = $x[0]; }
		elseif ( 'nochmal' === $modus && ( '' === $x[1] || 0 === strpos( $x[1], 'Mail schon gesendet' ) ) ) { $ziele[] = $x[0]; }
	}
	foreach ( array_slice( $ziele, 0, 3 ) as $u ) {
		update_user_meta( $u->ID, 'mxwm_lauf', $lauf );
		if ( mxwm_senden( $u->ID, in_array( $modus, array( 'nochmal', 'offen' ), true ), true ) ) { $ok++; } else { $bad++; }
	}
	wp_send_json_success( array( 'ok' => $ok, 'bad' => $bad, 'rest' => max( 0, count( $ziele ) - 3 ), 'fehler' => array_values( array_unique( (array) ( $GLOBALS['mxwm_last'] ?? array() ) ) ) ) );
} );

// Richtiger Mail-Versand (SMTP) über das eigene Postfach, damit Mails zuverlässig ankommen. Aus, solange nichts eingetragen ist.
function mxsm_cfg() { $c = get_option( 'mxsm_cfg' ); return ( is_array( $c ) && ! empty( $c['user'] ) && ! empty( $c['pass'] ) && ! empty( $c['host'] ) ) ? $c : null; }
add_action( 'phpmailer_init', function ( $m ) {
	$c = mxsm_cfg(); if ( ! $c ) { return; }
	$m->isSMTP(); $m->Host = $c['host']; $m->Port = (int) $c['port']; $m->SMTPAuth = true; $m->Username = $c['user']; $m->Password = $c['pass']; $m->SMTPSecure = ( 587 === (int) $c['port'] ) ? 'tls' : 'ssl';
} );
add_filter( 'wp_mail_from', function ( $f ) { $c = mxsm_cfg(); return $c ? $c['user'] : $f; }, 99 );
add_filter( 'wp_mail_from_name', function ( $n ) { return mxsm_cfg() ? 'Matrixxer' : $n; }, 99 );
function mxsm_html() {
	$c = get_option( 'mxsm_cfg' ); $c = is_array( $c ) ? $c : array(); $an = mxsm_cfg();
	$i = function ( $id, $ph, $v, $t = 'text' ) { return '<input type="' . $t . '" id="mxsm-' . $id . '" value="' . esc_attr( $v ) . '" placeholder="' . esc_attr( $ph ) . '" autocomplete="off" style="display:block;width:100%;max-width:360px;margin:0 0 8px;padding:10px;border:1px solid #cfcde0;border-radius:8px;font-size:16px">'; };
	return '<div class="mxk-card" style="border-left:4px solid #7a5cc9"><h3>Zuverlässiger Mail-Versand (SMTP)</h3><p class="mxk-small">Status: <b>' . ( $an ? 'AN, Mails gehen über ' . esc_html( $an['user'] ) : 'aus (Standard-Versand)' ) . '</b><br>Trage hier das Postfach ein, von dem die Mails kommen sollen (bei Hostinger: hPanel &rarr; E-Mails &rarr; Postfach, z. B. info@matrixxer.com). Server bei Hostinger: smtp.hostinger.com, Port 465.</p>'
		. '<div id="mxsm" data-n="' . esc_attr( wp_create_nonce( 'mxsm' ) ) . '" data-u="' . esc_url( admin_url( 'admin-ajax.php' ) ) . '">'
		. $i( 'host', 'Server', $c['host'] ?? 'smtp.hostinger.com' ) . $i( 'port', 'Port', $c['port'] ?? '465' ) . $i( 'user', 'E-Mail-Adresse des Postfachs', $c['user'] ?? '' ) . $i( 'pass', $an ? 'Passwort (leer lassen = bleibt gleich)' : 'Passwort des Postfachs', '', 'password' )
		. '<button type="button" class="mxap-btn" id="mxsm-go">Speichern und Testmail an mich</button>' . ( $an ? ' <button type="button" class="mxap-btn zw" id="mxsm-off">Ausschalten</button>' : '' )
		. '<p class="mxk-small" id="mxsm-st" style="margin:10px 0 0;font-weight:700"></p></div>'
		. '<script>(function(){var R=document.getElementById("mxsm");if(!R||R.getAttribute("data-i"))return;R.setAttribute("data-i","1");var st=document.getElementById("mxsm-st");function go(aus){var f=new FormData();f.append("action","mxsm_speichern");f.append("n",R.getAttribute("data-n"));f.append("aus",aus?"1":"");["host","port","user","pass"].forEach(function(k){f.append(k,document.getElementById("mxsm-"+k).value)});st.textContent="Einen Moment …";fetch(R.getAttribute("data-u"),{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){st.textContent=(j&&j.data)?j.data:"Das hat nicht geklappt."}).catch(function(){st.textContent="Keine Verbindung. Bitte noch einmal versuchen."})}document.getElementById("mxsm-go").addEventListener("click",function(e){e.preventDefault();e.stopPropagation();go(0)},true);var o=document.getElementById("mxsm-off");if(o)o.addEventListener("click",function(e){e.preventDefault();e.stopPropagation();go(1)},true)})();</script></div>';
}
add_action( 'wp_ajax_mxsm_speichern', function () {
	check_ajax_referer( 'mxsm', 'n' ); if ( ! function_exists( 'mxap_ok' ) || ! mxap_ok() ) { wp_send_json_error( 'Kein Zugriff.' ); }
	if ( ! empty( $_POST['aus'] ) ) { delete_option( 'mxsm_cfg' ); wp_send_json_success( 'Ausgeschaltet. Es gilt wieder der Standard-Versand.' ); }
	$alt = get_option( 'mxsm_cfg' ); $alt = is_array( $alt ) ? $alt : array();
	$pw = (string) wp_unslash( $_POST['pass'] ?? '' ); if ( '' === $pw ) { $pw = $alt['pass'] ?? ''; }
	$c = array( 'host' => sanitize_text_field( wp_unslash( $_POST['host'] ?? '' ) ), 'port' => (int) ( $_POST['port'] ?? 465 ), 'user' => sanitize_email( wp_unslash( $_POST['user'] ?? '' ) ), 'pass' => $pw );
	if ( ! $c['host'] || ! is_email( $c['user'] ) || '' === $pw ) { wp_send_json_error( 'Bitte Server, E-Mail-Adresse und Passwort ausfüllen.' ); }
	update_option( 'mxsm_cfg', $c, false );
	mxwm_fehler(); $u = wp_get_current_user();
	$ok = wp_mail( $u->user_email, 'Matrixxer Testmail', "Wenn du diese Mail liest, funktioniert der Mail-Versand über " . $c['user'] . "." ); $fe = mxwm_fehler();
	if ( $ok ) { wp_send_json_success( 'Gespeichert. Testmail an ' . $u->user_email . ' wurde gesendet. Bitte Postfach (und Spam) prüfen.' ); }
	delete_option( 'mxsm_cfg' ); wp_send_json_error( 'Hat nicht geklappt, nichts gespeichert. ' . implode( ' | ', array_slice( $fe, 0, 2 ) ) );
} );

// Hat der Mail-Server uns einmal gesagt, welche Absenderadresse erlaubt ist (siehe mxwm_senden), gilt sie für alle Mails der Seite
// (Shop-Bestätigung, "Passwort festlegen" nach einem Kauf usw.), sonst lehnt der Server sie ab.
add_filter( 'wp_mail_from', function ( $f ) { $v = sanitize_email( (string) get_option( 'mxwm_von' ) ); return is_email( $v ) ? $v : $f; }, 98 );
add_filter( 'woocommerce_email_from_address', function ( $f ) { $v = sanitize_email( (string) get_option( 'mxwm_von' ) ); return is_email( $v ) ? $v : $f; }, 98 );
