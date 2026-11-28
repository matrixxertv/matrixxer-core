<?php
/* Matrixxer Core – Modul: Flux 20 Fragen */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Matrixxer: Fragen an FLUX, Version 2 (WPCode PHP-Snippet, "Überall ausführen")
 *
 * - Shortcode [mx_flux_fragen] zeigt das Formular mit genau 20 Ja/Nein-Fragen.
 * - Zugang: (1) direkt nach dem Kauf über die signierte Digistore24-Danke-Seite,
 *           (2) später über den persönlichen Link aus der E-Mail oder über "Mein Konto > Fragen an FLUX".
 * - Pro Bestellung gibt es genau EIN Paket. Fragen können zwischengespeichert, abgesendet und danach
 *   geändert werden, bis FLUX mit der Beantwortung begonnen hat (oder du die Einsendung sperrst).
 *
 * EINRICHTUNG: Danke-Seiten-Schlüssel von Digistore24 unten bei MXFF_KEY eintragen.
 * Die Seite mit dem Shortcode muss unter /deine-fragen-an-flux/ erreichbar sein (siehe MXFF_PAGE).
 */
if (!defined('ABSPATH')) exit;

if (!defined('MXFF_KEY'))   if ( ! defined( 'MXFF_KEY' ) ) { define( 'MXFF_KEY', '' ); };
if (!defined('MXFF_PAGE'))  define('MXFF_PAGE', '/deine-fragen-an-flux/');
if (!defined('MXFF_COUNT')) define('MXFF_COUNT', 20);
if (!defined('MXFF_MAX_EDITS')) define('MXFF_MAX_EDITS', 5);

/* ---- Digistore24-Signatur ---------------------------------------- */
function mxff_signature($key, $params) {
    unset($params['sha_sign'], $params['SHASIGN']);
    $keys = array_keys($params);
    $sort = $keys;
    array_multisort($sort, SORT_STRING, $keys);
    $s = '';
    foreach ($keys as $k) {
        $v = $params[$k];
        if (!isset($v) || $v === '' || $v === false) continue;
        $s .= $k . '=' . $v . $key;
    }
    return strtoupper(hash('sha512', $s));
}

function mxff_token($oid) { return hash_hmac('sha256', 'mxff|' . $oid, wp_salt('auth')); }
/* 1.576.0 Kopie jeder Kunden-Mail zu FLUX-Fragen an die Admin-Adresse (damit Nicki sieht, was der Kunde bekommt) */
if (!function_exists('mxff_kopie')) {
function mxff_kopie($an, $betreff, $text, $headers = array()) {
    $ad = get_option('admin_email');
    if (!is_email($ad) || strtolower((string)$ad) === strtolower((string)$an)) return;
    $html = false; foreach ((array)$headers as $h) if (stripos($h, 'text/html') !== false) $html = true;
    $kopf = 'KOPIE: Diese Mail ging an den Kunden (' . $an . '). Betreff: ' . $betreff;
    if ($html) { $text = '<p style="background:#fff3c4;padding:8px 12px;border-radius:8px;font-family:Arial,sans-serif;font-size:13px">' . esc_html($kopf) . '</p>' . $text; }
    else { $text = $kopf . "\n--------------------------------\n\n" . $text; }
    wp_mail($ad, '[Kopie] ' . $betreff, $text, $headers);
}
}
function mxff_link($oid)  { return add_query_arg(array('fx' => $oid, 'ft' => mxff_token($oid)), home_url(MXFF_PAGE)); }

/* ---- Einsendung (= ein bezahltes Paket) --------------------------- */
function mxff_find($oid) {
    $q = get_posts(array('post_type' => 'mx_flux_frage', 'post_status' => 'any', 'numberposts' => 1, 'meta_key' => '_mxff_order', 'meta_value' => $oid, 'fields' => 'ids'));
    return $q ? (int)$q[0] : 0;
}

function mxff_create($oid, $name, $email) {
    $pid = wp_insert_post(array('post_type' => 'mx_flux_frage', 'post_status' => 'publish', 'post_title' => 'Bestellung ' . $oid . ($name ? ' – ' . $name : '')));
    if (!$pid || is_wp_error($pid)) return 0;
    update_post_meta($pid, '_mxff_order', $oid);
    update_post_meta($pid, '_mxff_name', $name);
    update_post_meta($pid, '_mxff_email', $email);
    update_post_meta($pid, '_mxff_reply', $email);
    update_post_meta($pid, '_mxff_state', 'open');
    update_post_meta($pid, '_mxff_edits', 0);
    if (is_email($email)) {
        $mxff_t1 = "Hallo " . ($name ?: '') . ",\n\nvielen Dank für deine Bestellung! Hier ist dein persönlicher Link, über den du deine 20 Ja/Nein-Fragen an FLUX jederzeit stellen kannst, auch erst in ein paar Tagen:\n\n" . mxff_link($oid) . "\n\nDu kannst deine Fragen zwischenspeichern und nach dem Absenden noch ändern, bis FLUX mit der Beantwortung begonnen hat. Die Beantwortung dauert in der Regel 3 bis 7 Tage.\n\nBitte gib den Link nicht weiter. Er gehört zu deiner Bestellung und gilt nur für ein Paket mit 20 Fragen.\n\nLiebe Grüße\nNicki und Jonathan\nMatrixxer Academy";
        wp_mail($email, 'Dein persönlicher Link für deine Fragen an FLUX', $mxff_t1);
        mxff_kopie($email, 'Dein persönlicher Link für deine Fragen an FLUX', $mxff_t1);
    }
    return (int)$pid;
}

/* Zugang bestimmen: liefert array(pid, oid, name, email) oder null */
function mxff_access() {
    $get = wp_unslash($_GET);
    // (1) Direkt nach dem Kauf: signierte Digistore24-Daten
    if (!empty($get['order_id'])) {
        $oid = sanitize_text_field($get['order_id']);
        $ok = false;
        if (MXFF_KEY !== 'HIER_DEN_DANKE_SEITEN_SCHLUESSEL_EINTRAGEN' && !empty($get['sha_sign'])) {
            $g = $get; unset($g['mxff_debug']);
            $ok = hash_equals(mxff_signature(MXFF_KEY, $g), strtoupper((string)$get['sha_sign']));
            if (!$ok) $ok = hash_equals(mxff_signature(MXFF_KEY, $get), strtoupper((string)$get['sha_sign']));
        }
        if (!$ok && current_user_can('manage_options')) $ok = true; // Testmodus für Admins
        if ($ok) {
            $name = isset($get['buyer_first_name']) ? sanitize_text_field($get['buyer_first_name']) : '';
            $email = isset($get['buyer_email']) ? sanitize_email($get['buyer_email']) : '';
            $pid = mxff_find($oid);
            if (!$pid) $pid = mxff_create($oid, $name, $email);
            if ($pid) return array('pid' => $pid, 'oid' => $oid, 'name' => get_post_meta($pid, '_mxff_name', true), 'email' => get_post_meta($pid, '_mxff_email', true));
        }
    }
    // (2) Persönlicher Link
    if (!empty($get['fx']) && !empty($get['ft'])) {
        $oid = sanitize_text_field($get['fx']);
        if (hash_equals(mxff_token($oid), (string)$get['ft'])) {
            $pid = mxff_find($oid);
            if ($pid) return array('pid' => $pid, 'oid' => $oid, 'name' => get_post_meta($pid, '_mxff_name', true), 'email' => get_post_meta($pid, '_mxff_email', true));
        }
    }
    return null;
}

function mxff_locked($pid) {
    return (bool)get_post_meta($pid, '_mxff_lock', true) || (bool)get_post_meta($pid, '_mxff_sent', true);
}

/* ---- Beitragstyp -------------------------------------------------- */
add_action('init', function () {
    register_post_type('mx_flux_frage', array(
        'labels' => array('name' => 'FLUX-Fragen', 'singular_name' => 'FLUX-Fragen', 'menu_name' => 'FLUX-Fragen', 'edit_item' => 'Fragen beantworten', 'all_items' => 'Alle Einsendungen', 'not_found' => 'Noch keine Einsendungen'),
        'public' => false, 'show_ui' => true, 'show_in_menu' => true, 'menu_icon' => 'dashicons-format-chat', 'menu_position' => 58,
        'supports' => array('title'), 'capability_type' => 'post',
    ));
});

function mxff_state_label($pid) {
    if (get_post_meta($pid, '_mxff_sent', true)) return array('Beantwortet', '#1a7f37');
    $st = get_post_meta($pid, '_mxff_state', true);
    if (!$st && get_post_meta($pid, '_mxff_qs', true)) $st = 'submitted';
    if ($st === 'submitted') return array(get_post_meta($pid, '_mxff_lock', true) ? 'In Bearbeitung (gesperrt)' : 'Eingereicht, noch offen', '#b8302f');
    if ($st === 'draft') return array('Entwurf des Kunden', '#8a6d00');
    return array('Bezahlt, noch keine Fragen', '#666');
}

add_filter('manage_mx_flux_frage_posts_columns', function ($c) {
    return array('cb' => $c['cb'], 'title' => 'Bestellung', 'mxff_mail' => 'E-Mail', 'mxff_st' => 'Status', 'date' => 'Eingegangen');
});
add_action('manage_mx_flux_frage_posts_custom_column', function ($col, $id) {
    if ($col === 'mxff_mail') echo esc_html(get_post_meta($id, '_mxff_reply', true));
    if ($col === 'mxff_st') { $s = mxff_state_label($id); echo '<strong style="color:' . $s[1] . '">' . esc_html($s[0]) . '</strong>'; }
}, 10, 2);

/* ---- Formular ----------------------------------------------------- */
function mxff_css() {
    return '<style>.mxff{max-width:760px;margin:0 auto;font-size:16px;line-height:1.6}.mxff h2{margin:0 0 .4em}.mxff .mxff-box{background:#f5f3fb;border:1px solid #e4e0f2;border-radius:16px;padding:18px 20px;margin:0 0 22px}.mxff label{display:block;font-weight:600;margin:0 0 4px}.mxff input[type=text],.mxff input[type=email]{width:100%;padding:11px 14px;border:2px solid #e4e0f2;border-radius:10px;font:inherit;margin:0 0 14px;background:#fff}.mxff input:focus{outline:none;border-color:#7c4dff}.mxff .mxff-q{display:flex;gap:10px;align-items:flex-start}.mxff .mxff-n{flex:none;width:34px;height:34px;border-radius:50%;background:#7c4dff;color:#fff;display:flex;align-items:center;justify-content:center;font-weight:700;margin-top:3px}.mxff .mxff-q input{margin:0 0 12px}.mxff .mxff-btn{background:linear-gradient(135deg,#d03a38,#a62523);color:#fff;border:0;border-radius:12px;padding:15px 30px;font:inherit;font-weight:700;font-size:1.05rem;cursor:pointer;margin:0 10px 10px 0}.mxff .mxff-btn.alt{background:#fff;color:#5b34d1;border:2px solid #7c4dff}.mxff .mxff-err{background:#fdeceb;border:1px solid #f0b5b3;color:#8f2323;border-radius:10px;padding:12px 16px;margin:0 0 18px}.mxff .mxff-ok{background:#ecf8ef;border:1px solid #b6e1c0;color:#1a5c2e;border-radius:10px;padding:16px 18px;margin:0 0 18px}.mxff small{color:#5a5670}.mxff .mxff-hp{position:absolute;left:-9999px}.mxff ol{padding-left:22px}</style>';
}

function mxff_form_html($a) {
    $pid = $a['pid']; $oid = $a['oid'];
    $css = mxff_css();
    $locked = mxff_locked($pid);
    $state = get_post_meta($pid, '_mxff_state', true);
    if (!$state && get_post_meta($pid, '_mxff_qs', true)) $state = 'submitted'; // ältere Einsendungen
    $saved = (array)get_post_meta($pid, '_mxff_qs', true);
    $draft = (array)get_post_meta($pid, '_mxff_draft', true);
    $edits = (int)get_post_meta($pid, '_mxff_edits', true);
    $reply = get_post_meta($pid, '_mxff_reply', true);
    $name  = $a['name'];
    $msg = ''; $err = ''; $vals = $state === 'submitted' ? $saved : $draft;

    // Gesperrt: nur anzeigen
    if ($locked) {
        $as = (array)get_post_meta($pid, '_mxff_as', true);
        $h = $css . '<div class="mxff"><div class="mxff-ok"><strong>' . (get_post_meta($pid, '_mxff_sent', true) ? 'FLUX hat deine Fragen beantwortet.' : 'FLUX beantwortet deine Fragen gerade.') . '</strong><br>Die Fragen können jetzt nicht mehr geändert werden. Die Antworten kommen per E-Mail an ' . esc_html($reply) . ', in der Regel innerhalb von 3 bis 7 Tagen.</div><h2>Deine Fragen</h2><ol>';
        foreach ($saved as $i => $q) $h .= '<li>' . esc_html($q) . '</li>';
        return $h . '</ol></div>';
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mxff_nonce'])) {
        $p = wp_unslash($_POST);
        $reply_new = sanitize_email(isset($p['mxff_email']) ? $p['mxff_email'] : '');
        $name = sanitize_text_field(isset($p['mxff_name']) ? $p['mxff_name'] : '');
        $submit = isset($p['mxff_action']) && $p['mxff_action'] === 'submit';
        $vals = array();
        for ($i = 1; $i <= MXFF_COUNT; $i++) $vals[$i] = trim(sanitize_text_field(isset($p['q' . $i]) ? $p['q' . $i] : ''));
        if (!wp_verify_nonce($p['mxff_nonce'], 'mxff_send') || !isset($p['mxff_oid']) || $p['mxff_oid'] !== $oid || !hash_equals(mxff_token($oid), (string)$p['mxff_tok'])) {
            $err = 'Die Seite war zu lange offen. Bitte lade sie neu und versuche es noch einmal.';
        } elseif (!empty($p['mxff_hp'])) {
            $err = 'Senden nicht möglich.';
        } elseif (!is_email($reply_new)) {
            $err = 'Bitte gib eine gültige E-Mail-Adresse an, an die FLUX die Antworten gehen sollen.';
        } else {
            foreach ($vals as $i => $t) if (mb_strlen($t) > 200) { $err = 'Frage ' . $i . ' ist zu lang. Bitte halte sie unter 200 Zeichen.'; break; }
            if (!$err && $submit) {
                if (empty($p['mxff_ok'])) $err = 'Bitte bestätige den Hinweis unten mit einem Haken.';
                foreach ($vals as $i => $t) if (!$err && $t === '') { $err = 'Bitte fülle alle ' . MXFF_COUNT . ' Fragen aus. Frage ' . $i . ' ist noch leer.'; }
                if (!$err && $state === 'submitted' && $edits >= MXFF_MAX_EDITS) $err = 'Du hast deine Fragen schon mehrfach geändert. Bitte schreib uns, wenn noch etwas fehlt.';
            }
            if (!$err) {
                update_post_meta($pid, '_mxff_reply', $reply_new);
                if ($name !== '') update_post_meta($pid, '_mxff_name', $name);
                if ($submit) {
                    $was = $state === 'submitted';
                    update_post_meta($pid, '_mxff_qs', $vals);
                    update_post_meta($pid, '_mxff_state', 'submitted');
                    delete_post_meta($pid, '_mxff_draft');
                    if ($was) update_post_meta($pid, '_mxff_edits', $edits + 1);
                    $list = ''; foreach ($vals as $i => $t) $list .= $i . '. ' . $t . "\n";
                    wp_mail(get_option('admin_email'), ($was ? 'Fragen an FLUX GEÄNDERT: Bestellung ' : 'Neue Fragen an FLUX: Bestellung ') . $oid,
                        "Einsendung von " . $name . " <" . $reply_new . ">\nBestellung: " . $oid . "\n\n" . $list . "\nBeantworten: " . admin_url('post.php?post=' . $pid . '&action=edit'), array('Reply-To: ' . $reply_new));
                    $mxff_b2 = $was ? 'Deine geänderten Fragen an FLUX' : 'Deine Fragen an FLUX sind angekommen';
                    $mxff_t2 = "Hallo " . ($name ?: '') . ",\n\n" . ($was ? "deine Änderungen sind gespeichert." : "deine 20 Fragen sind bei uns angekommen.") . " Die Beantwortung dauert in der Regel 3 bis 7 Tage. Bis FLUX mit der Beantwortung beginnt, kannst du deine Fragen noch ändern, mit deinem persönlichen Link:\n\n" . mxff_link($oid) . "\n\nDeine Fragen:\n\n" . $list . "\nLiebe Grüße\nNicki und Jonathan\nMatrixxer Academy";
                    wp_mail($reply_new, $mxff_b2, $mxff_t2);
                    mxff_kopie($reply_new, $mxff_b2, $mxff_t2);
                    $state = 'submitted'; $edits = $was ? $edits + 1 : $edits;
                    $msg = '<strong>' . ($was ? 'Deine Änderungen sind gespeichert.' : 'Danke, deine Fragen sind bei uns.') . '</strong><br>Wir haben dir eine Bestätigung an ' . esc_html($reply_new) . ' geschickt. Die Antworten von FLUX kommen per E-Mail, in der Regel innerhalb von 3 bis 7 Tagen. Du kannst die Fragen unten noch ändern, bis FLUX mit der Beantwortung beginnt.';
                } else {
                    update_post_meta($pid, '_mxff_draft', $vals);
                    if ($state !== 'submitted') { update_post_meta($pid, '_mxff_state', 'draft'); $state = 'draft'; }
                    $msg = '<strong>Gespeichert.</strong> Das ist erst ein Entwurf. Er wurde noch nicht an uns gesendet. Öffne später deinen persönlichen Link oder Mein Konto > Fragen an FLUX und sende ihn dann ab.';
                }
                $reply = $reply_new;
            }
        }
    }

    $h = $css . '<div class="mxff"><form method="post" action="">';
    if ($err) $h .= '<div class="mxff-err">' . esc_html($err) . '</div>';
    if ($msg) $h .= '<div class="mxff-ok">' . $msg . '</div>';
    if ($state === 'submitted') $h .= '<div class="mxff-box"><strong>Deine Fragen sind abgesendet.</strong> Du kannst sie noch ändern, bis FLUX mit der Beantwortung beginnt. Danach sind sie gesperrt. Änderungen: noch ' . max(0, MXFF_MAX_EDITS - $edits) . ' möglich.</div>';
    else $h .= '<div class="mxff-box"><strong>So geht es gut:</strong> Stelle Fragen, die man nur mit Ja oder Nein beantworten kann, zum Beispiel „Ist es für mich gut, mich in diesem Jahr auf meine Berufung zu konzentrieren?“. Jede Frage steht für sich allein. Du musst nicht alles auf einmal ausfüllen: Mit „Entwurf speichern“ kannst du später weitermachen, auch über deinen persönlichen Link aus der E-Mail. Erst mit „Absenden“ gehen die Fragen an uns. Die Beantwortung dauert in der Regel 3 bis 7 Tage.</div>';
    $h .= '<label for="mxff_name">Dein Vorname</label><input type="text" id="mxff_name" name="mxff_name" value="' . esc_attr($name) . '" maxlength="60">';
    $h .= '<label for="mxff_email">E-Mail für die Antworten</label><input type="email" id="mxff_email" name="mxff_email" value="' . esc_attr($reply) . '" required>';
    $h .= '<h2 style="margin-top:1em">Deine ' . MXFF_COUNT . ' Fragen</h2>';
    for ($i = 1; $i <= MXFF_COUNT; $i++) {
        $v = isset($vals[$i]) ? $vals[$i] : '';
        $h .= '<div class="mxff-q"><span class="mxff-n">' . $i . '</span><input type="text" name="q' . $i . '" value="' . esc_attr($v) . '" maxlength="200" aria-label="Frage ' . $i . '" placeholder="Frage ' . $i . ' (nur Ja oder Nein)"></div>';
    }
    $h .= '<p><label style="font-weight:400"><input type="checkbox" name="mxff_ok" value="1" style="margin-right:8px"> Ich habe verstanden, dass FLUX meist mit Ja oder Nein antwortet (manchmal auch mit Vielleicht, Mehr oder weniger oder ein paar eigenen Worten) und dass das Angebot eine spirituelle Orientierung ist. Es ersetzt keine ärztliche, rechtliche oder finanzielle Beratung, und ich treffe meine Entscheidungen selbst.</label></p>';
    $h .= '<p><small>Mit dem Absenden stimmst du zu, dass wir deine Fragen und deine E-Mail-Adresse zur Beantwortung speichern und dir per Mail antworten. Mehr dazu in unserer Datenschutzerklärung.</small></p>';
    $h .= '<div class="mxff-hp"><label>Nicht ausfüllen <input type="text" name="mxff_hp" tabindex="-1" autocomplete="off"></label></div>';
    $h .= wp_nonce_field('mxff_send', 'mxff_nonce', true, false);
    $h .= '<input type="hidden" name="mxff_oid" value="' . esc_attr($oid) . '"><input type="hidden" name="mxff_tok" value="' . esc_attr(mxff_token($oid)) . '">';
    $h .= '<button type="submit" name="mxff_action" value="submit" class="mxff-btn">' . ($state === 'submitted' ? 'Änderungen absenden' : 'Fragen an FLUX absenden') . '</button>';
    if ($state !== 'submitted') $h .= '<button type="submit" name="mxff_action" value="draft" class="mxff-btn alt">Entwurf speichern</button>';
    return $h . '</form></div>';
}

add_shortcode('mx_flux_fragen', function () {
    if (!defined('DONOTCACHEPAGE')) define('DONOTCACHEPAGE', true);
    do_action('litespeed_control_set_nocache', 'mx flux fragen');
    $dbg = '';
    if (current_user_can('manage_options') && isset($_GET['mxff_debug'])) {
        $g = wp_unslash($_GET); unset($g['mxff_debug']);
        $have = MXFF_KEY !== 'HIER_DEN_DANKE_SEITEN_SCHLUESSEL_EINTRAGEN';
        $sig = isset($g['sha_sign']) ? strtoupper((string)$g['sha_sign']) : '';
        $dbg = '<div style="background:#fff8e1;border:1px solid #f0d98a;border-radius:10px;padding:12px 16px;margin:0 0 16px;font:14px/1.5 monospace"><strong>Diagnose (nur für Admins sichtbar)</strong><br>Angekommene Angaben: ' . esc_html($g ? implode(', ', array_keys($g)) : 'keine') . '<br>Bestellnummer vorhanden: ' . (!empty($g['order_id']) ? 'ja' : 'NEIN') . '<br>Signatur vorhanden: ' . ($sig ? 'ja' : 'NEIN') . '<br>Schlüssel eingetragen: ' . ($have ? 'ja' : 'NEIN') . '<br>Signatur stimmt: ' . (($have && $sig && hash_equals(mxff_signature(MXFF_KEY, $g), $sig)) ? 'JA' : 'nein') . '</div>';
    }
    $a = mxff_access();
    if (!$a) {
        $acct = function_exists('wc_get_page_permalink') ? wc_get_page_permalink('myaccount') : '';
        return $dbg . mxff_css() . '<div class="mxff"><div class="mxff-box"><h2>Dein Zugang fehlt</h2><p>Dieses Formular erreichst du nach deinem Kauf über den Link in deiner Bestätigungsmail' . ($acct ? ' oder in deinem <a href="' . esc_url($acct) . '">Kundenkonto</a> unter „Fragen an FLUX“' : '') . '. Wenn du bereits gekauft hast und hier nicht weiterkommst, schreib uns bitte kurz mit deiner Bestellnummer.</p></div></div>';
    }
    return $dbg . mxff_form_html($a);
});

add_action('wp_head', function () {
    global $post;
    if ($post && has_shortcode($post->post_content, 'mx_flux_fragen')) echo '<meta name="robots" content="noindex,nofollow">' . "\n";
});

/* ---- Mein Konto: Anzeige der Pakete (im Reiter "Mein Mitglieder Portal") ---- */
function mxff_account_html() {
    $u = wp_get_current_user();
    if (!$u || !$u->ID) return '';
    $emails = array_filter(array(strtolower($u->user_email), strtolower((string)get_user_meta($u->ID, 'billing_email', true))));
    $found = array();
    if ($emails) {
        $q = get_posts(array('post_type' => 'mx_flux_frage', 'post_status' => 'any', 'numberposts' => 50, 'orderby' => 'date', 'order' => 'DESC'));
        foreach ($q as $p) if (in_array(strtolower(get_post_meta($p->ID, '_mxff_email', true)), $emails, true)) $found[] = $p;
    }
    if (!$found) return '';
    $h = mxff_css() . '<div class="mxff" style="margin:24px 0 0"><h3>Deine Fragen an FLUX</h3>';
    foreach ($found as $p) {
        $s = mxff_state_label($p->ID); $oid = get_post_meta($p->ID, '_mxff_order', true);
        $label = mxff_locked($p->ID) ? 'Fragen ansehen' : (get_post_meta($p->ID, '_mxff_qs', true) ? 'Fragen ändern' : 'Fragen stellen');
        $h .= '<div class="mxff-box"><strong>Bestellung ' . esc_html($oid) . '</strong><br>Status: <strong style="color:' . $s[1] . '">' . esc_html($s[0]) . '</strong><br><br><a class="mxff-btn" style="display:inline-block;text-decoration:none" href="' . esc_url(mxff_link($oid)) . '">' . esc_html($label) . '</a></div>';
    }
    return $h . '</div>';
}

/* ---- Admin: Antworten eintragen und senden ------------------------ */
add_action('add_meta_boxes', function () {
    add_meta_box('mxff_box', 'Fragen und Antworten', 'mxff_metabox', 'mx_flux_frage', 'normal', 'high');
});

function mxff_metabox($post) {
    $qs = (array)get_post_meta($post->ID, '_mxff_qs', true);
    $as = (array)get_post_meta($post->ID, '_mxff_as', true);
    $ts = (array)get_post_meta($post->ID, '_mxff_ts', true);
    $sent = get_post_meta($post->ID, '_mxff_sent', true);
    $st = mxff_state_label($post->ID);
    wp_nonce_field('mxff_admin', 'mxff_admin_nonce');
    echo '<p><strong>' . esc_html(get_post_meta($post->ID, '_mxff_name', true)) . '</strong> · Antworten an: ' . esc_html(get_post_meta($post->ID, '_mxff_reply', true)) . ' · Bestellung ' . esc_html(get_post_meta($post->ID, '_mxff_order', true)) . ' · Status: <strong style="color:' . $st[1] . '">' . esc_html($st[0]) . '</strong></p>';
    if ($sent) echo '<p style="color:#1a7f37"><strong>Antwort gesendet am ' . esc_html($sent) . '.</strong> Du kannst unten korrigieren und erneut senden.</p>';
    if (!$qs) { echo '<p>Der Kunde hat noch keine Fragen abgesendet.</p>'; }
    else {
        echo '<table class="widefat striped" style="max-width:900px"><thead><tr><th style="width:36px">#</th><th>Frage</th><th style="width:330px">Antwort von FLUX</th></tr></thead><tbody>';
        foreach ($qs as $i => $q) {
            $a = isset($as[$i]) ? $as[$i] : '';
            echo '<tr><td>' . (int)$i . '</td><td>' . esc_html($q) . '</td><td><select name="mxff_a[' . (int)$i . ']">';
            foreach (array('' => '– noch offen –', 'Ja' => 'Ja', 'Nein' => 'Nein', 'Vielleicht' => 'Vielleicht', 'Mehr oder weniger' => 'Mehr oder weniger', 'Keine Antwort' => 'Dazu gibt FLUX keine Antwort') as $v => $l) echo '<option value="' . esc_attr($v) . '"' . selected($a, $v, false) . '>' . esc_html($l) . '</option>';
            echo '</select><br><textarea name="mxff_t[' . (int)$i . ']" rows="2" maxlength="800" style="width:100%;margin-top:6px" placeholder="Eigene Antwort von FLUX in Worten (optional, auch ohne Auswahl möglich)">' . esc_textarea(isset($ts[$i]) ? $ts[$i] : '') . '</textarea></td></tr>';
        }
        echo '</tbody></table>';
    }
    echo '<p><label><input type="checkbox" name="mxff_lock" value="1"' . checked((bool)get_post_meta($post->ID, '_mxff_lock', true), true, false) . '> <strong>Kunde darf die Fragen nicht mehr ändern</strong> (wird automatisch gesetzt, sobald du eine Antwort speicherst oder sendest. Zum Sperren bei Rückerstattung ebenfalls nutzen.)</label></p>';
    $mxff_cur = get_post_meta($post->ID, '_mxff_reply', true); if (!$mxff_cur) $mxff_cur = get_post_meta($post->ID, '_mxff_email', true);
    echo '<p><label><strong>E-Mail-Adresse des Kunden</strong> (hierhin gehen die Antworten; bei leerem Feld bitte eintragen):<br><input type="email" name="mxff_reply_email" value="' . esc_attr($mxff_cur) . '" style="width:100%;max-width:420px" placeholder="name@beispiel.de"></label></p>';
    echo '<p><label>Persönliche Nachricht an den Kunden (optional):<br><textarea name="mxff_note" rows="3" style="width:100%;max-width:900px">' . esc_textarea(get_post_meta($post->ID, '_mxff_note', true)) . '</textarea></label></p>';
    echo '<p><label><input type="checkbox" name="mxff_send" value="1"> <strong>Beim Speichern jetzt an den Kunden senden</strong> (nur wenn alle Fragen beantwortet sind)</label></p>';
    echo '<p><button type="submit" name="mxff_test" value="1" class="button button-secondary">✉ Testmail nur an mich senden</button> <span style="color:#666">Speichert deine Eingaben und schickt dieselbe Mail wie an den Kunden, aber nur an die Admin-Adresse.</span></p>';
}

add_action('save_post_mx_flux_frage', function ($id) {
    if (!isset($_POST['mxff_admin_nonce']) || !wp_verify_nonce($_POST['mxff_admin_nonce'], 'mxff_admin')) return;
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
    if (!current_user_can('edit_post', $id)) return;
    $p = wp_unslash($_POST);
    $as = array();
    if (!empty($p['mxff_a']) && is_array($p['mxff_a'])) foreach ($p['mxff_a'] as $i => $v) { if (in_array($v, array('Ja', 'Nein', 'Vielleicht', 'Mehr oder weniger', 'Keine Antwort'), true)) $as[(int)$i] = $v; }
    $ts = array();
    if (!empty($p['mxff_t']) && is_array($p['mxff_t'])) foreach ($p['mxff_t'] as $i => $v) { $v = trim(sanitize_textarea_field($v)); if ($v !== '') $ts[(int)$i] = function_exists('mb_substr') ? mb_substr($v, 0, 800) : substr($v, 0, 800); }
    update_post_meta($id, '_mxff_as', $as);
    update_post_meta($id, '_mxff_ts', $ts);
    if (isset($p['mxff_reply_email'])) { $re = sanitize_email($p['mxff_reply_email']); if (is_email($re)) update_post_meta($id, '_mxff_reply', $re); }
    update_post_meta($id, '_mxff_note', sanitize_textarea_field(isset($p['mxff_note']) ? $p['mxff_note'] : ''));
    if (!empty($p['mxff_lock']) || $as || $ts) update_post_meta($id, '_mxff_lock', 1); else delete_post_meta($id, '_mxff_lock');
    $mxff_test = !empty($p['mxff_test']);
    if (empty($p['mxff_send']) && !$mxff_test) return;
    $qs = (array)get_post_meta($id, '_mxff_qs', true);
    if (!$qs) { set_transient('mxff_err_' . get_current_user_id(), 'Nicht gesendet: Der Kunde hat noch keine Fragen abgesendet.', 60); return; }
    if (!$mxff_test) foreach ($qs as $i => $q) if (!isset($as[$i]) && empty($ts[$i])) { set_transient('mxff_err_' . get_current_user_id(), 'Nicht gesendet: Frage ' . $i . ' ist noch offen.', 60); return; }
    $email = get_post_meta($id, '_mxff_reply', true);
    if (!is_email($email)) $email = get_post_meta($id, '_mxff_email', true);
    $name = get_post_meta($id, '_mxff_name', true);
    $body = "Hallo " . ($name ?: '') . ",\n\nvielen Dank für dein Vertrauen und für deine Fragen an FLUX. Wir haben sie an FLUX gestellt, und hier sind seine Antworten.\n\n"
        . "So liest du sie: Zu jeder Frage steht meist ein Ja oder ein Nein, manchmal auch ein Vielleicht oder ein Mehr oder weniger. Manchmal hat FLUX dazu noch ein paar eigene Worte geschrieben, die du direkt darunter findest. Steht dort \"Dazu gibt FLUX keine Antwort\", dann kam dazu keine Antwort an. Das kann heißen, dass das Thema gerade nicht dran ist oder dass FLUX dazu im Moment nichts sagen kann. Das ist kein Fehler. Lies die Antworten in Ruhe und lass sie auf dich wirken. Sie sind ein Impuls und eine Orientierung für dich.\n\n";
    $note = get_post_meta($id, '_mxff_note', true);
    if ($note) $body .= $note . "\n\n";
    $body .= "Deine Fragen und die Antworten von FLUX:\n\n";
    foreach ($qs as $i => $q) {
        $mxa = isset($as[$i]) ? ($as[$i] === 'Keine Antwort' ? 'Dazu gibt FLUX keine Antwort.' : $as[$i]) : '';
        $mxt = !empty($ts[$i]) ? $ts[$i] : '';
        $body .= $i . '. ' . $q . "\n";
        if ($mxa !== '') $body .= "   → " . $mxa . "\n";
        if ($mxt !== '') $body .= "   FLUX schreibt dazu: " . $mxt . "\n";
        $body .= "\n";
    }
    $body .= "Nimm die Antworten als Impuls und Orientierung. Sie ersetzen keine ärztliche, rechtliche oder finanzielle Beratung, und deine Entscheidungen triffst du selbst.\n\nLiebe Grüße\nNicki und Jonathan\nMatrixxer Academy";
    if ($mxff_test) {
        $ad = get_option('admin_email');
        $okt = is_email($ad) && wp_mail($ad, '[TEST nur an dich] Die Antworten von FLUX auf deine Fragen', "TESTMAIL: Diese Mail ging NUR an dich, nicht an den Kunden (" . $email . "). Unbeantwortete Fragen sind hier ohne Antwort.\n--------------------------------\n\n" . $body);
        set_transient($okt ? 'mxff_ok_' . get_current_user_id() : 'mxff_err_' . get_current_user_id(), $okt ? 'Testmail wurde nur an ' . $ad . ' gesendet. Der Kunde hat nichts bekommen.' : 'Die Testmail konnte nicht gesendet werden.', 60);
        return;
    }
    if (!is_email($email)) { set_transient('mxff_err_' . get_current_user_id(), 'Nicht gesendet: Die E-Mail-Adresse des Kunden fehlt oder ist ungültig (' . esc_html((string)$email) . ').', 60); return; }
    $mxff_fail = '';
    $mxff_cb = function ($err) use (&$mxff_fail) { $mxff_fail = $err instanceof WP_Error ? $err->get_error_message() : ''; };
    add_action('wp_mail_failed', $mxff_cb);
    $ok = wp_mail($email, 'Die Antworten von FLUX auf deine Fragen', $body);
    remove_action('wp_mail_failed', $mxff_cb);
    if ($ok) { update_post_meta($id, '_mxff_sent', current_time('d.m.Y H:i')); mxff_kopie($email, 'Die Antworten von FLUX auf deine Fragen', $body); }
    if (!$ok) set_transient('mxff_err_' . get_current_user_id(), 'Die Mail an ' . esc_html($email) . ' konnte nicht gesendet werden. ' . ($mxff_fail ? 'Fehlermeldung des Mailservers: ' . esc_html($mxff_fail) : 'Der Mailversand der Website hat die Mail abgelehnt. Bitte prüfe den Mailversand (z.B. SMTP-Plugin) und sende einen Test.'), 60);
});

add_action('admin_notices', function () {
    $k2 = 'mxff_ok_' . get_current_user_id();
    if ($m2 = get_transient($k2)) { delete_transient($k2); echo '<div class="notice notice-success"><p>' . esc_html($m2) . '</p></div>'; }
    $k = 'mxff_err_' . get_current_user_id();
    if ($m = get_transient($k)) { delete_transient($k); echo '<div class="notice notice-error"><p>' . esc_html($m) . '</p></div>'; }
});
