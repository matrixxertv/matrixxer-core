<?php
/**
 * Matrixxer Core: Android-Hinweis "Als App installieren" (Praefix mxan_).
 * Ersetzt den Play-Store-Knopf (solange die App dort nicht verfuegbar ist) durch eine Anleitung, bietet Chrome die Installation an
 * (Web-App-Manifest + kleiner Service Worker) und stellt den Kurzcode [mx_android] bereit.
 * Schalter: Einstellungen > Android-App.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function mxan_an() { return (bool) get_option( 'mxan_an', 1 ); }
function mxan_start() { return function_exists( 'mxa_start_url' ) ? mxa_start_url() : home_url( '/' ); }
function mxan_en() { return function_exists( 'mx_is_english_page' ) ? (bool) mx_is_english_page() : ( 0 === strpos( (string) get_locale(), 'en' ) ); }

function mxan_block() {
	$en = mxan_en(); $u = esc_url( mxan_start() );
	$t = $en ? array( 'h' => 'Get the app on Android', 'p' => 'Install it straight from your browser. It takes ten seconds and works like an app.', 's1' => 'On your Android phone, open <b>' . $u . '</b> in Chrome (not needed on a computer).', 's2' => 'Tap the three dots at the top right.', 's3' => 'Choose <b>Install app</b> (or <b>Add to home screen</b>).', 'b' => 'Install now', 'o' => 'Open the app page' )
		: array( 'h' => 'So bekommst du die App auf Android', 'p' => 'Du installierst sie direkt aus dem Browser. Das dauert zehn Sekunden und fühlt sich an wie eine App.', 's1' => 'Öffne <b>auf deinem Android-Handy</b> in Chrome diese Adresse: <b>' . $u . '</b> (am Computer brauchst du das nicht).', 's2' => 'Tippe oben rechts auf die drei Punkte.', 's3' => 'Wähle <b>App installieren</b> (oder <b>Zum Startbildschirm hinzufügen</b>).', 'b' => 'Jetzt installieren', 'o' => 'Zur App-Seite öffnen' );
	return '<div class="mxan-box" style="margin:16px 0;padding:18px;border-radius:16px;background:#f3efff;color:#1b1533;line-height:1.5"><h3 style="margin:0 0 6px;color:#1b1533">' . esc_html( $t['h'] ) . '</h3><p style="margin:0 0 10px">' . esc_html( $t['p'] ) . '</p>'
		. '<ol style="margin:0 0 12px 20px;padding:0"><li>' . $t['s1'] . '</li><li>' . esc_html( $t['s2'] ) . '</li><li>' . $t['s3'] . '</li></ol>'
		. '<button type="button" class="mxanh-inst" style="display:none;padding:12px 20px;border:0;border-radius:12px;background:#6a3df0;color:#fff;font-weight:700;font-size:16px;cursor:pointer">' . esc_html( $t['b'] ) . '</button> '
		. '<a href="' . $u . '" style="display:inline-block;padding:12px 20px;border-radius:12px;background:#fff;color:#4b2fd0;font-weight:700;text-decoration:none">' . esc_html( $t['o'] ) . '</a></div>';
}
add_shortcode( 'mx_android', function () { return mxan_block(); } );

// Manifest und Service Worker
add_action( 'template_redirect', function () {
	$m = isset( $_GET['mxan'] ) ? sanitize_key( wp_unslash( $_GET['mxan'] ) ) : ''; if ( ! $m || ! mxan_an() ) { return; }
	if ( 'sw' === $m ) {
		header( 'Content-Type: application/javascript; charset=utf-8' ); header( 'Service-Worker-Allowed: /' ); header( 'Cache-Control: max-age=3600' );
		echo "self.addEventListener('install',function(){self.skipWaiting()});self.addEventListener('activate',function(e){e.waitUntil(self.clients.claim())});self.addEventListener('fetch',function(){});"; exit;
	}
	if ( 'manifest' === $m ) {
		$ic = array(); foreach ( array( 192, 512 ) as $sz ) { $i = get_site_icon_url( $sz ); if ( $i ) { $ic[] = array( 'src' => $i, 'sizes' => $sz . 'x' . $sz, 'type' => 'image/png', 'purpose' => 'any' ); } }
		header( 'Content-Type: application/manifest+json; charset=utf-8' ); header( 'Cache-Control: max-age=3600' );
		echo wp_json_encode( array( 'name' => 'Matrixxer', 'short_name' => 'Matrixxer', 'lang' => 'de', 'start_url' => mxan_start(), 'scope' => home_url( '/' ), 'display' => 'standalone', 'background_color' => '#1b1533', 'theme_color' => '#6a3df0', 'icons' => $ic ), JSON_UNESCAPED_SLASHES ); exit;
	}
}, 0 );
add_action( 'wp_head', function () { if ( mxan_an() && ! is_admin() ) { echo '<link rel="manifest" href="' . esc_url( home_url( '/?mxan=manifest' ) ) . '"><meta name="theme-color" content="#6a3df0">' . "\n"; } }, 3 );
// iPhone/iPad: Seite als Web-App auf dem Home-Bildschirm (ohne Browserleiste), Name und Symbol
add_action( 'wp_head', function () {
	if ( ! mxan_an() || is_admin() ) { return; }
	$i = get_site_icon_url( 180 );
	echo '<meta name="apple-mobile-web-app-capable" content="yes"><meta name="mobile-web-app-capable" content="yes"><meta name="apple-mobile-web-app-title" content="Matrixxer"><meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">' . ( $i ? '<link rel="apple-touch-icon" href="' . esc_url( $i ) . '">' : '' ) . "\n";
}, 4 );

// Kleine Karte in der Übersicht (nur Handy-Browser, nicht in der App): "Als App auf den Home-Bildschirm", Hinweis lässt sich schließen
function mxan_karte() {
	if ( ! mxan_an() || ! is_user_logged_in() ) { return ''; }
	// Gerät und App-Modus erkennt das Skript im Browser (nicht der Server), damit es auch mit Seiten-Zwischenspeicher und iPhone-Desktop-Modus klappt
	return '<style>.mxanh-k{display:none;margin:14px 0;padding:14px 16px;border-radius:18px;border:1px solid #cfc3f5;background:#f3efff;color:#1b1533;line-height:1.45;position:relative}.mxanh-k h3{margin:0 0 4px!important;font-size:17px!important;color:#1b1533!important}.mxanh-k p{margin:0 0 6px!important;font-size:14px;color:#1b1533!important}.mxanh-k ol{margin:0 0 8px 20px;padding:0;font-size:14px;color:#1b1533}.mxanh-k li{color:#1b1533}.mxanh-k [data-g]{display:none}.mxanh-k .mxanh-inst{padding:10px 16px;border:0;border-radius:12px;background:#6a3df0;color:#fff;font-weight:700;font-size:15px}.mxanh-k .mxanh-x{position:absolute;top:6px;right:8px;border:0;background:transparent;color:#4b2fd0;font-size:22px;line-height:1;padding:6px 10px;cursor:pointer}</style>'
		. '<div class="mxanh-k" id="mxanh-k"><button type="button" class="mxanh-x" aria-label="Schließen">&times;</button><h3>📲 Als App auf den Home-Bildschirm</h3><p>So öffnet sich Matrixxer wie eine App, ohne Browserleiste.</p>'
		. '<ol data-g="ios"><li>Tippe auf das Symbol <b>Teilen</b> (Quadrat mit Pfeil, unten oder oben im Browser).</li><li>Wähle <b>Zum Home-Bildschirm</b>.</li><li>Tippe auf <b>Hinzufügen</b>.</li></ol>'
		. '<div data-g="android"><ol><li>Tippe oben rechts im Browser auf die <b>drei Punkte</b>.</li><li>Wähle <b>App installieren</b> oder <b>Zum Startbildschirm hinzufügen</b>.</li></ol><button type="button" class="mxanh-inst" style="display:none">Jetzt installieren</button></div></div>'
		. '<script>(function(){var k=document.getElementById("mxanh-k");if(!k)return;var u=navigator.userAgent||"",ios=/iPhone|iPad|iPod/.test(u)||(navigator.platform==="MacIntel"&&navigator.maxTouchPoints>1),an=/Android/.test(u);if(!ios&&!an)return;if(/wpmobile|wpmobileapp|; wv\\)/i.test(u))return;try{if(window.navigator.standalone===true||(window.matchMedia&&matchMedia("(display-mode: standalone)").matches)||/(^|\\s)mxapp(\\s|$)/.test(document.documentElement.className)||localStorage.getItem("mxan_zu")==="1")return}catch(e){}var g=k.querySelector("[data-g="+(ios?"ios":"android")+"]");if(g)g.style.display="block";k.style.display="block";k.querySelector(".mxanh-x").addEventListener("click",function(){k.style.display="none";try{localStorage.setItem("mxan_zu","1")}catch(e){}})})();</script>';
}

// Footer-Skript: Service Worker anmelden, Installieren-Knopf, Play-Store-Knopf ersetzen
add_action( 'wp_footer', function () {
	if ( ! mxan_an() || is_admin() ) { return; }
	if ( preg_match( '/wpmobile|wpmobileapp|; wv\\)/i', isset( $_SERVER['HTTP_USER_AGENT'] ) ? (string) $_SERVER['HTTP_USER_AGENT'] : '' ) ) { return; } // in der App: keine Installations-Hilfe, kein Service Worker
	$box = wp_json_encode( mxan_block() );
	?>
<script>(function(){var dp=null,box=<?php echo $box; ?>;
if("serviceWorker" in navigator){try{navigator.serviceWorker.register(<?php echo wp_json_encode( home_url( '/?mxan=sw' ) ); ?>,{scope:"/"}).catch(function(){})}catch(e){}}
function zeig(){document.querySelectorAll(".mxanh-inst").forEach(function(b){b.style.display=dp?"inline-block":"none"})}
window.addEventListener("beforeinstallprompt",function(e){e.preventDefault();dp=e;zeig()});
document.addEventListener("click",function(e){var b=e.target.closest&&e.target.closest(".mxanh-inst");if(b&&dp){dp.prompt();dp=null;zeig()}});
function ersetze(){document.querySelectorAll('a[href*="play.google.com/store/apps/details?id=appmatrixxercom"]').forEach(function(a){if(a.getAttribute("data-mxan"))return;a.setAttribute("data-mxan","1");a.style.display="none";var d=document.createElement("div");d.innerHTML=box;a.parentNode.insertBefore(d,a.nextSibling)});zeig()}
ersetze();setTimeout(ersetze,1500)})();</script>
	<?php
}, 99 );

add_action( 'admin_menu', function () {
	add_options_page( 'Android-App', 'Android-App', 'manage_options', 'mxan', function () {
		if ( isset( $_POST['mxan_s'] ) && check_admin_referer( 'mxan_s' ) ) { update_option( 'mxan_an', empty( $_POST['an'] ) ? 0 : 1 ); echo '<div class="updated"><p>Gespeichert.</p></div>'; }
		echo '<div class="wrap"><h1>Android-App</h1><form method="post">'; wp_nonce_field( 'mxan_s' );
		echo '<p><label><input type="checkbox" name="an" value="1"' . checked( mxan_an(), true, false ) . '> Anleitung „Als App installieren“ anzeigen, den Play-Store-Knopf ausblenden und die Installation über Chrome anbieten</label></p>'
			. '<p class="description">Wenn die App wieder im Play Store ist: Haken entfernen. Der Kurzcode [mx_android] zeigt die Anleitung auch an einer beliebigen Stelle.</p><p><button class="button button-primary" name="mxan_s" value="1">Speichern</button></p></form></div>';
	} );
} );
