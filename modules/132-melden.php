<?php
/**
 * Matrixxer Core: Fehler und Falschaussagen melden (Präfix mxmd_), seit 1.732.0.
 * An jeder KI-Antwort im Mentor Portal (Deep Dive, Wandel, Klartraum, Traumdeutung, Matrixxer AI Mind, Meine Analyse, Ruhepol,
 * Astralreisen, Dissoziation, Erwachen) sitzt ein kleines „Falsch?“-Zeichen. Es öffnet auf der Seite eine Karte mit Auswahl und
 * optionalem Satz. Mitgeschickt werden die gemeldete Antwort, die Frage davor, der Bereich und die Seite.
 * Die Meldung landet im Admin unter Posteingang → Meldungen (rote Zahl für offene) und kommt per E-Mail an dieselbe Adresse wie der Support.
 * Gemeldete Fälle dienen dazu, Alma, Luna, Cognitus und Matrixxer AI Mind zu verbessern.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function mxmd_arten() {
	return array(
		'falsch'  => array( 'Sachlich falsch', 'Die Antwort enthält eine falsche oder erfundene Aussage.' ),
		'lehre'   => array( 'Passt nicht zu dem, was wir vermitteln', 'Das widerspricht dem, was Nicki & Jonathan vermitteln.' ),
		'technik' => array( 'Technischer Fehler', 'Etwas wird falsch angezeigt, bricht ab oder funktioniert nicht.' ),
		'sonst'   => array( 'Etwas anderes', 'Alles, was in keine der anderen Auswahlen passt.' ),
	);
}
function mxmd_darf() { return is_user_logged_in() && ( current_user_can( 'manage_options' ) || ( function_exists( 'mxp_ok' ) && mxp_ok() ) ); }

add_action( 'init', function () {
	register_post_type( 'mx_meldung', array( 'labels' => array( 'name' => 'Meldungen', 'singular_name' => 'Meldung' ), 'public' => false, 'show_ui' => false, 'supports' => array( 'title', 'editor' ) ) );
} );

// Meldungen eines Administrators enthalten eigene, private Gespräche: Nur er selbst sieht sie, auch andere Administratoren nicht (seit 1.994.0)
function mxmd_verborgen( $id ) { $u = (int) get_post_meta( $id, 'mxmd_uid', true ); return $u > 0 && $u !== get_current_user_id() && user_can( $u, 'manage_options' ); }
// Anzahl offener Meldungen (rote Zahl im Posteingang)
function mxmd_offen() {
	$q = new WP_Query( array( 'post_type' => 'mx_meldung', 'post_status' => 'publish', 'posts_per_page' => 200, 'fields' => 'ids', 'no_found_rows' => true, 'meta_query' => array( array( 'key' => 'mxmd_status', 'value' => 'offen' ) ) ) );
	return count( array_filter( (array) $q->posts, function ( $i ) { return ! mxmd_verborgen( $i ); } ) );
}

// Speichern (nur eingeloggte Mitglieder mit Zugang)
add_action( 'wp_ajax_mxmd_senden', function () {
	check_ajax_referer( 'mxmd', 'n' );
	if ( ! mxmd_darf() ) { wp_send_json_error( 'Kein Zugang.' ); }
	$uid = get_current_user_id();
	$k = 'mxmd_z_' . $uid . '_' . gmdate( 'Ymd' ); $z = (int) get_transient( $k );
	if ( $z >= 30 ) { wp_send_json_error( 'Für heute sind es genug Meldungen. Danke! Morgen kannst du wieder melden.' ); }
	set_transient( $k, $z + 1, DAY_IN_SECONDS );
	$art = sanitize_key( wp_unslash( $_POST['art'] ?? '' ) ); if ( ! isset( mxmd_arten()[ $art ] ) ) { $art = 'sonst'; }
	$bereich = sanitize_text_field( mb_substr( wp_unslash( $_POST['bereich'] ?? '' ), 0, 80 ) );
	$text = sanitize_textarea_field( mb_substr( wp_unslash( $_POST['text'] ?? '' ), 0, 1500 ) );
	$antwort = sanitize_textarea_field( mb_substr( wp_unslash( $_POST['antwort'] ?? '' ), 0, 6000 ) );
	$frage = sanitize_textarea_field( mb_substr( wp_unslash( $_POST['frage'] ?? '' ), 0, 2000 ) );
	$url = esc_url_raw( wp_unslash( $_POST['url'] ?? '' ) ); if ( 0 !== strpos( $url, home_url() ) ) { $url = ''; }
	$u = get_userdata( $uid );
	$id = wp_insert_post( array( 'post_type' => 'mx_meldung', 'post_status' => 'publish', 'post_title' => ( $bereich ?: 'Portal' ) . ': ' . mb_substr( $antwort, 0, 70 ), 'post_content' => $antwort ), true );
	if ( is_wp_error( $id ) || ! $id ) { wp_send_json_error( 'Das hat leider nicht geklappt. Bitte versuche es noch einmal.' ); }
	foreach ( array( 'mxmd_status' => 'offen', 'mxmd_art' => $art, 'mxmd_bereich' => $bereich, 'mxmd_text' => $text, 'mxmd_frage' => $frage, 'mxmd_url' => $url, 'mxmd_uid' => $uid, 'mxmd_name' => $u ? $u->display_name : '' ) as $m => $v ) { update_post_meta( $id, $m, $v ); }
	$an = function_exists( 'mxsp_empfaenger' ) ? mxsp_empfaenger() : get_option( 'admin_email' );
	if ( $u && user_can( $uid, 'manage_options' ) ) { $an = $u->user_email; } // nicht ins gemeinsame Postfach
	$body = "Neue Meldung aus dem Mentor Portal\n\nBereich: " . $bereich . "\nArt: " . mxmd_arten()[ $art ][0] . "\nVon: " . ( $u ? $u->display_name . ' (' . $u->user_email . ')' : '' ) . "\nSeite: " . $url . "\n\nSatz der Person:\n" . ( $text ?: '(keiner)' ) . "\n\nFrage davor:\n" . ( $frage ?: '(keine)' ) . "\n\nGemeldete Antwort:\n" . $antwort . "\n\nIm Admin: " . ( function_exists( 'mxap_url' ) ? mxap_url( array( 'bereich' => 'meldung', 'id' => $id ) ) : admin_url() ) . "\n";
	wp_mail( $an, '[Matrixxer Meldung] ' . ( $bereich ?: 'Portal' ) . ': ' . mxmd_arten()[ $art ][0], $body );
	wp_send_json_success( 'Danke, wir schauen uns das an.' );
} );

// Oberfläche: Zeichen an KI-Antworten, Karte zum Melden (nur für Mitglieder mit Portal-Zugang)
add_action( 'wp_footer', function () {
	if ( is_admin() || ! mxmd_darf() ) { return; }
	$arten = array(); foreach ( mxmd_arten() as $k => $a ) { $arten[] = array( $k, $a[0], $a[1] ); }
	$cfg = array( 'aj' => admin_url( 'admin-ajax.php' ), 'n' => wp_create_nonce( 'mxmd' ), 'arten' => $arten );
	?>
<style id="mxmd-css">
.mxmd-b{display:inline-flex;align-items:center;gap:4px;margin:3px 0 7px;padding:3px 9px;flex:none;width:max-content;max-width:100%;min-height:28px;border:1px solid #8a6a1c;border-radius:999px;background:#fff6dc;color:#5a4208;font-family:inherit;font-size:12px;font-weight:600;line-height:1.3;cursor:pointer;-webkit-text-fill-color:currentColor}
.mxmd-b:hover,.mxmd-b:focus{background:#ffe9b0;color:#5a4208}
.mxmd-ov{position:fixed;inset:0;z-index:2147483000;display:flex;align-items:center;justify-content:center;padding:14px;background:rgba(8,6,20,.72)}
.mxmd-k{width:min(520px,100%);max-height:92vh;overflow:auto;background:#fbf6e8;color:#1c1a2e;border:1px solid #c9a24b;border-radius:18px;padding:20px 20px 16px;box-shadow:0 10px 40px rgba(0,0,0,.5);font-size:15px;line-height:1.5;-webkit-text-fill-color:#1c1a2e}
.mxmd-k h3{margin:0 0 4px;font-size:1.15rem;color:#1c1a2e!important;-webkit-text-fill-color:#1c1a2e!important}
.mxmd-k p{margin:0 0 10px;color:#4a4560!important;-webkit-text-fill-color:#4a4560!important}
.mxmd-k .mxmd-z{padding:8px 10px;border-left:3px solid #c9a24b;background:#fff;border-radius:6px;font-size:13px;max-height:84px;overflow:hidden;color:#3a3550!important;-webkit-text-fill-color:#3a3550!important}
.mxmd-k select,.mxmd-k textarea{width:100%;box-sizing:border-box;padding:10px;border:1px solid #d9d0b8;border-radius:10px;font-size:16px;background:#fff;color:#1c1a2e;-webkit-text-fill-color:#1c1a2e;margin:0 0 6px}
.mxmd-k small{display:block;margin:0 0 10px;color:#6a6580;-webkit-text-fill-color:#6a6580}
.mxmd-k .mxmd-bt{display:flex;gap:8px;margin-top:6px}
.mxmd-k button{flex:1;padding:11px 12px;border-radius:10px;border:1px solid #c9a24b;font-size:15px;font-weight:700;cursor:pointer}
.mxmd-k .mxmd-go{background:#c9a24b;color:#1c1a2e;-webkit-text-fill-color:#1c1a2e}.mxmd-k .mxmd-no{background:#fff;color:#1c1a2e;-webkit-text-fill-color:#1c1a2e}
.mxmd-k .mxmd-ok{padding:14px 4px;text-align:center;font-weight:700;color:#1a7f37!important;-webkit-text-fill-color:#1a7f37!important}
</style>
<script id="mxmd-js">
(function(){
var C=<?php echo wp_json_encode( $cfg ); ?>;
// Selektor der KI-Antworten => Bereich (Funktion für Bereiche, die sich nur am Umfeld erkennen lassen)
var S=[
 ['.mxdl-b.a','Deep Dive mit Alma'],
 ['.mxtf-m.a',function(b){var r=b.closest('.mxtf-row');return r&&r.querySelector('.mxtf-alma')?'Wandel mit Alma':'Klartraum mit Luna'}],
 ['.mxtd-m.mxtd-a','Traumdeutung mit Luna'],
 ['.mxw-b.mxw-in .mxw-a','Matrixxer AI Mind'],
 ['.mxas-x.a','Astralreisen mit Luna'],
 ['.mxdz-x.a','Dissoziation mit Cognitus'],
 ['.mxcg-m.a','Dissoziation mit Cognitus'],
 ['.mxew-x.a','Erwachen mit Cognitus'],
 ['details.mxan-k','Meine Analyse mit Alma'],
 ['[data-mxmd]',function(b){return b.getAttribute('data-mxmd')}]
];
var ROW='.mxcg-r,.mxew-r,.mxdz-r,.mxas-r,.mxtf-row,.mxdl-b';
function txt(e){return (e&&e.textContent||'').replace(/\s+/g,' ').trim()}
function frage(b){var r=b.closest('.mxcg-r,.mxew-r,.mxdz-r,.mxas-r,.mxtf-row')||b,p=r.previousElementSibling,n=0;while(p&&n<6){if(/(^|[\s-])u(\s|$)/.test(p.className||'')||p.querySelector('[class$=" u"],[class*="-u "]')){return txt(p)}p=p.previousElementSibling;n++}return ''}
function bereich(b,s){return typeof s[1]==='function'?s[1](b):s[1]}
function fertig(b){if(b.classList.contains('typ'))return false;var t=txt(b);return t.length>=40&&!/^(…|\.\.\.)/.test(t)}
function setze(){
 var ru=document.getElementById('mxst');
 if(ru&&!ru.__mxmd){var rk=document.createElement('button');rk.type='button';rk.className='mxmd-b';rk.textContent='⚑ Fehler melden';rk.title='In Ruhepol etwas falsch oder fehlerhaft? Hier melden';rk.style.margin='6px 0 8px 10px';rk.addEventListener('click',function(e){e.preventDefault();e.stopPropagation();oeffne(ru,'Ruhepol',500)});ru.__mxmd=rk;ru.insertBefore(rk,ru.firstChild)}
 S.forEach(function(s){document.querySelectorAll(s[0]).forEach(function(b){
  if(!fertig(b))return;
  var nx=b.nextElementSibling;if(nx&&nx.classList&&nx.classList.contains('mxmd-b')&&nx.__b===b)return;
  if(b.__mxmd&&b.__mxmd.parentNode)return;
  if(b.closest('.mxtd-an'))return;
  var k=document.createElement('button');k.type='button';k.className='mxmd-b';k.textContent='⚑ Falsch?';k.title='Etwas stimmt nicht? Hier melden';k.__b=b;
  k.addEventListener('click',function(e){e.preventDefault();e.stopPropagation();oeffne(b,bereich(b,s))});
  b.__mxmd=k;
  if(b.tagName==='DETAILS'){b.appendChild(k)}else{b.insertAdjacentElement('afterend',k)}
 })});
}
function oeffne(b,ber,max){
 var clone=b.cloneNode(true);clone.querySelectorAll('.mxmd-b,button,small.mxdl-an,.mxtf-av,i').forEach(function(x){x.remove()});
 var antwort=txt(clone).slice(0,max||6000),q=max?'':frage(b).slice(0,2000);
 var ov=document.createElement('div');ov.className='mxmd-ov';
 var h='<div class="mxmd-k" role="dialog" aria-modal="true"><h3>Etwas stimmt nicht?</h3><p>Danke, dass du hilfst, das Portal besser zu machen.</p><div class="mxmd-z"></div><p style="margin:10px 0 4px"><b>Was trifft zu?</b></p><select id="mxmd-art">';
 C.arten.forEach(function(a){h+='<option value="'+a[0]+'">'+a[1]+'</option>'});
 h+='</select><small id="mxmd-er"></small><textarea id="mxmd-tx" rows="3" maxlength="1500" placeholder="Was stimmt nicht? Ein Satz genügt (freiwillig)"></textarea><small>Mit „Melden“ schickst du uns diese Antwort und deine Frage davor. Sonst wird nichts übertragen.</small><div class="mxmd-bt"><button type="button" class="mxmd-no">Abbrechen</button><button type="button" class="mxmd-go">Melden</button></div></div>';
 ov.innerHTML=h;document.body.appendChild(ov);
 var k=ov.querySelector('.mxmd-k'),sel=ov.querySelector('#mxmd-art'),er=ov.querySelector('#mxmd-er');
 ov.querySelector('.mxmd-z').textContent=(antwort.length>170?antwort.slice(0,170)+' …':antwort);
 function erkl(){C.arten.forEach(function(a){if(a[0]===sel.value)er.textContent=a[2]})}erkl();sel.addEventListener('change',erkl);
 function zu(){if(ov.parentNode)ov.parentNode.removeChild(ov)}
 ov.addEventListener('click',function(e){if(e.target===ov)zu()});
 ov.querySelector('.mxmd-no').addEventListener('click',zu);
 ov.querySelector('.mxmd-go').addEventListener('click',function(){
  var go=this;go.disabled=true;go.textContent='Sende …';
  var f=new FormData();f.append('action','mxmd_senden');f.append('n',C.n);f.append('art',sel.value);f.append('text',ov.querySelector('#mxmd-tx').value);f.append('bereich',ber);f.append('antwort',antwort);f.append('frage',q);f.append('url',location.href);
  fetch(C.aj,{method:'POST',body:f,credentials:'same-origin'}).then(function(r){return r.json()}).then(function(j){
   if(j&&j.success){k.innerHTML='<div class="mxmd-ok">✅ '+j.data+'</div>';setTimeout(zu,2600)}
   else{go.disabled=false;go.textContent='Melden';er.textContent=(j&&j.data)||'Das hat nicht geklappt.'}
  }).catch(function(){go.disabled=false;go.textContent='Melden';er.textContent='Verbindung unterbrochen. Bitte noch einmal versuchen.'});
 });
}
var t=null;function plan(){if(t)return;t=setTimeout(function(){t=null;setze()},250)}
new MutationObserver(plan).observe(document.body,{childList:true,subtree:true,characterData:true});
setze();
})();
</script>
	<?php
} );

// Admin-App (Posteingang → Meldungen)
function mxmd_admin_liste() {
	$q = get_posts( array( 'post_type' => 'mx_meldung', 'post_status' => 'publish', 'numberposts' => 100, 'orderby' => 'date', 'order' => 'DESC' ) );
	$q = array_filter( $q, function ( $p ) { return ! mxmd_verborgen( $p->ID ); } );
	$o = array(); $f = array(); foreach ( $q as $p ) { if ( 'offen' === get_post_meta( $p->ID, 'mxmd_status', true ) ) { $o[] = $p; } else { $f[] = $p; } }
	$h = '<div class="mxk-card"><h3>Meldungen aus dem Mentor Portal</h3><p class="mxk-small" style="margin:0">Offen: ' . count( $o ) . '. Hier melden Mitglieder falsche Aussagen und Fehler direkt an der KI-Antwort. Damit verbesserst du Alma, Luna, Cognitus und Matrixxer AI Mind.</p></div>';
	if ( ! $q ) { return $h . '<p class="mxk-small">Noch keine Meldungen.</p>'; }
	$art = mxmd_arten();
	foreach ( array_merge( $o, $f ) as $p ) {
		$fertig = 'offen' !== get_post_meta( $p->ID, 'mxmd_status', true ); $a = get_post_meta( $p->ID, 'mxmd_art', true );
		$h .= '<a class="mxap-k" style="margin:0 0 10px" href="' . esc_url( mxap_url( array( 'bereich' => 'meldung', 'id' => $p->ID ) ) ) . '"><b>' . esc_html( (string) get_post_meta( $p->ID, 'mxmd_bereich', true ) ) . ' <span class="mxap-b' . ( $fertig ? ' n' : '' ) . '">' . ( $fertig ? 'erledigt' : 'offen' ) . '</span></b><small>' . esc_html( ( $art[ $a ][0] ?? '' ) . ' · ' . get_the_date( 'j. F Y', $p ) . ' · ' . mb_substr( wp_strip_all_tags( $p->post_content ), 0, 80 ) ) . '</small></a>';
	}
	return $h;
}
function mxmd_admin_detail( $id, $n ) {
	$p = get_post( $id ); if ( ! $p || 'mx_meldung' !== $p->post_type || mxmd_verborgen( $id ) ) { return '<p>Nicht gefunden.</p>'; }
	$art = mxmd_arten(); $a = get_post_meta( $id, 'mxmd_art', true ); $fertig = 'offen' !== get_post_meta( $id, 'mxmd_status', true );
	$url = (string) get_post_meta( $id, 'mxmd_url', true ); $notiz = (string) get_post_meta( $id, 'mxmd_notiz', true );
	$h = '<div class="mxk-card"><p class="mxk-small">' . esc_html( (string) get_post_meta( $id, 'mxmd_bereich', true ) . ' · ' . ( $art[ $a ][0] ?? '' ) . ' · ' . get_post_meta( $id, 'mxmd_name', true ) . ' · ' . get_the_date( 'j. F Y', $p ) ) . ' <span class="mxap-b' . ( $fertig ? ' n' : '' ) . '">' . ( $fertig ? 'erledigt' : 'offen' ) . '</span></p>';
	$t = (string) get_post_meta( $id, 'mxmd_text', true );
	$h .= '<p style="margin:0 0 6px"><b>Satz der Person</b></p><p style="white-space:pre-wrap;margin:0 0 12px">' . esc_html( $t ?: '(keiner)' ) . '</p>';
	$h .= '<p style="margin:0 0 6px"><b>Frage davor</b></p><p style="white-space:pre-wrap;margin:0 0 12px">' . esc_html( (string) get_post_meta( $id, 'mxmd_frage', true ) ?: '(keine)' ) . '</p>';
	$h .= '<p style="margin:0 0 6px"><b>Gemeldete Antwort</b></p><p style="white-space:pre-wrap;margin:0">' . esc_html( wp_strip_all_tags( $p->post_content ) ) . '</p>';
	if ( $url ) { $h .= '<p class="mxk-small" style="margin:12px 0 0"><a href="' . esc_url( $url ) . '" target="_blank" rel="noopener">Seite öffnen</a></p>'; }
	$h .= '</div>';
	$h .= '<div class="mxk-card">' . mxap_form_kopf( 'mxmd', $id, $n ) . '<textarea name="notiz" rows="4" placeholder="Deine Notiz: was ist richtig, was soll die KI künftig wissen oder anders sagen?">' . esc_textarea( $notiz ) . '</textarea><button class="mxap-btn" name="modus" value="' . ( $fertig ? 'offen' : 'erledigt' ) . '">' . ( $fertig ? 'Wieder öffnen' : 'Notiz speichern und erledigt' ) . '</button><button class="mxap-btn zw" name="modus" value="notiz">Nur Notiz speichern</button></form>'
		. mxap_form_kopf( 'mxmddel', $id, $n ) . '<button class="mxap-btn rot" onclick="return confirm(\'Diese Meldung wirklich löschen?\')">🗑 Meldung löschen</button></form></div>';
	return $h;
}
add_action( 'init', function () {
	if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || empty( $_POST['mxap_fe'] ) || is_admin() || ! function_exists( 'mxap_ok' ) || ! mxap_ok() ) { return; }
	$P = wp_unslash( $_POST ); $akt = sanitize_key( $P['akt'] ?? '' ); $id = (int) ( $P['id'] ?? 0 );
	if ( ! in_array( $akt, array( 'mxmd', 'mxmddel' ), true ) || ! $id || 'mx_meldung' !== get_post_type( $id ) || mxmd_verborgen( $id ) ) { return; }
	if ( empty( $P['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( $P['_wpnonce'] ), 'mxap' ) ) { return; }
	$uid = get_current_user_id();
	if ( 'mxmddel' === $akt ) { wp_trash_post( $id ); mxap_melde( $uid, 'Meldung gelöscht.' ); wp_safe_redirect( mxap_url( array( 'bereich' => 'meldung' ) ) ); exit; }
	update_post_meta( $id, 'mxmd_notiz', sanitize_textarea_field( (string) ( $P['notiz'] ?? '' ) ) );
	$m = (string) ( $P['modus'] ?? '' );
	if ( 'erledigt' === $m ) { update_post_meta( $id, 'mxmd_status', 'erledigt' ); }
	if ( 'offen' === $m ) { update_post_meta( $id, 'mxmd_status', 'offen' ); }
	mxap_melde( $uid, 'Gespeichert.' );
	wp_safe_redirect( mxap_url( array( 'bereich' => 'meldung', 'id' => $id ) ) ); exit;
}, 9 );
