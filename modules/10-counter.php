<?php
/* Matrixxer Core – Modul: Besucherzähler */
if ( ! defined( 'ABSPATH' ) ) { exit; }
/**
 * Matrixxer Besucher-Zähler v2
 * Ersetzt das bisherige Snippet "Matrixxer Besucher-Zähler" (bitte das alte deaktivieren/ersetzen).
 * - eigene Tabelle: pro Tag und Besucher (anonymer Hash) die Anzahl Seitenaufrufe
 * - zählt getrennt: Besucher (eindeutig pro Tag) und Seitenaufrufe
 * - Backend: heute, gestern, letzte 7 Tage, Gerade online
 */

// ---------- Tabelle anlegen (einmalig) + Altlasten übernehmen ----------
function mtx_table() {
    global $wpdb;
    return $wpdb->prefix . 'mtx_daily';
}

function mtx_ensure_table($force = false) {
    global $wpdb;
    $t = mtx_table();
    if (!$force && get_option('mtx_db_version') === '2') return;
    $charset = $wpdb->get_charset_collate();
    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    dbDelta("CREATE TABLE {$t} (
        day date NOT NULL,
        vid char(32) NOT NULL,
        views int(10) unsigned NOT NULL DEFAULT 1,
        last_seen int(10) unsigned NOT NULL,
        PRIMARY KEY  (day, vid),
        KEY last_seen (last_seen)
    ) {$charset};");
    $exists = ($wpdb->get_var("SHOW TABLES LIKE '{$t}'") === $t);
    update_option('mtx_db_version', $exists ? '2' : '0', false);
    if (!$exists) update_option('mtx_last_error', 'Tabelle konnte nicht angelegt werden: ' . $wpdb->last_error, false);
}

add_action('init', function () {
    add_option('mtx_visits_total', 51303);
    mtx_ensure_table();

    if (get_option('mtx_hits_migrated_v2')) return;
    global $wpdb;
    $rows = $wpdb->get_results("SELECT post_id, meta_value FROM {$wpdb->postmeta} WHERE meta_key = 'hits'");
    foreach ($rows as $row) {
        update_post_meta($row->post_id, '_mtx_views', (int) $row->meta_value);
    }
    update_option('mtx_hits_migrated_v2', 1, false);
});

// ---------- Hilfsfunktionen ----------
function mtx_is_bot() {
    $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
    return $ua === '' || preg_match('/bot|crawl|slurp|spider|facebookexternalhit|lighthouse|pagespeed|uptime|headless|preview/i', $ua);
}

function mtx_client_ip() {
    if (!empty($_SERVER['HTTP_CF_CONNECTING_IP'])) return trim($_SERVER['HTTP_CF_CONNECTING_IP']);
    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $parts = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
        return trim($parts[0]);
    }
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

// Anonymer Hash, stabil über mehrere Tage (damit "7 Tage eindeutig" möglich ist)
function mtx_visitor_id() {
    $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
    return md5(mtx_client_ip() . '|' . $ua . '|' . wp_salt('auth'));
}

function mtx_day($offset = 0) {
    return wp_date('Y-m-d', time() + $offset * DAY_IN_SECONDS);
}

function mtx_stats() {
    global $wpdb;
    $t   = mtx_table();
    $day = mtx_day();
    $row = $wpdb->get_row($wpdb->prepare("SELECT COUNT(*) AS v, COALESCE(SUM(views),0) AS p FROM {$t} WHERE day = %s", $day));
    $online = (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$t} WHERE last_seen >= %d", time() - 5 * MINUTE_IN_SECONDS));
    return [
        'total'  => (int) get_option('mtx_visits_total', 0),
        'today'  => (int) ($row->v ?? 0),
        'views'  => (int) ($row->p ?? 0),
        'online' => $online,
    ];
}

function mtx_report($days = 7) {
    global $wpdb;
    $t = mtx_table();
    $from = mtx_day(-($days - 1));
    $rows = $wpdb->get_results($wpdb->prepare(
        "SELECT day, COUNT(*) AS v, SUM(views) AS p FROM {$t} WHERE day >= %s GROUP BY day ORDER BY day DESC", $from
    ), OBJECT_K);
    $unique = (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(DISTINCT vid) FROM {$t} WHERE day >= %s", $from));
    $out = [];
    for ($i = 0; $i < $days; $i++) {
        $d = mtx_day(-$i);
        $out[$d] = [(int) ($rows[$d]->v ?? 0), (int) ($rows[$d]->p ?? 0)];
    }
    return ['days' => $out, 'unique' => $unique];
}

// ---------- Zählung per Hintergrund-Ping (funktioniert mit Seiten-Cache) ----------
function mtx_handle_ping() {
    nocache_headers();
    $count = !isset($_POST['count']) || $_POST['count'] !== '0';

    if (mtx_is_bot()) wp_send_json_success(['skipped' => true]);

    if ($count) {
        global $wpdb;
        $t = mtx_table();
        // atomar: neue Zeile (= neuer Besucher heute) oder Aufrufe +1
        $sql = $wpdb->prepare(
            "INSERT INTO {$t} (day, vid, views, last_seen) VALUES (%s, %s, 1, %d)
             ON DUPLICATE KEY UPDATE views = views + 1, last_seen = VALUES(last_seen)",
            mtx_day(), mtx_visitor_id(), time()
        );
        $res = $wpdb->query($sql);
        if ($res === false) {
            update_option('mtx_last_error', 'Schreibfehler: ' . $wpdb->last_error, false);
            mtx_ensure_table(true);
            $res = $wpdb->query($sql);
        } else {
            update_option('mtx_last_write', time(), false);
        }
        if ($res === 1) { // 1 = neu eingefügt
            $wpdb->query($wpdb->prepare(
                "UPDATE {$wpdb->options} SET option_value = option_value + 1 WHERE option_name = %s", 'mtx_visits_total'
            ));
            wp_cache_delete('mtx_visits_total', 'options');
            wp_cache_delete('alloptions', 'options');
        }

        $post_id = isset($_POST['post_id']) ? (int) $_POST['post_id'] : 0;
        if ($post_id) {
            $views = (int) get_post_meta($post_id, '_mtx_views', true);
            update_post_meta($post_id, '_mtx_views', $views + 1);
        }
    }
    wp_send_json_success(mtx_stats());
}
add_action('wp_ajax_mtx_ping', 'mtx_handle_ping');
add_action('wp_ajax_nopriv_mtx_ping', 'mtx_handle_ping');

// ---------- JS im Footer ----------
add_action('wp_footer', function () {
    if (is_admin()) return;
    $post_id = is_singular() ? get_the_ID() : 0;
    $count   = current_user_can('edit_posts') ? '0' : '1';
    ?>
    <script>
    (function(){
      var d = new FormData();
      d.append('action','mtx_ping');
      d.append('count','<?php echo esc_js($count); ?>');
      <?php if ($post_id): ?>d.append('post_id','<?php echo esc_js($post_id); ?>');<?php endif; ?>
      fetch('<?php echo esc_url(admin_url('admin-ajax.php')); ?>', {method:'POST', body:d, keepalive:true, credentials:'omit', cache:'no-store'})
        .then(function(r){ return r.json(); })
        .then(function(j){
          if (!j || !j.success || !j.data || j.data.skipped) return;
          document.querySelectorAll('[data-mtx]').forEach(function(el){
            var k = el.getAttribute('data-mtx');
            if (j.data[k] !== undefined) el.textContent = Number(j.data[k]).toLocaleString('de-DE');
          });
        })
        .catch(function(){});
    })();
    </script>
    <?php
});

// ---------- Anzeige (Shortcode unverändert) ----------
add_shortcode('mtx_visitor_counter', function () {
    $GLOBALS['mtx_counter_used'] = true;
    $s = mtx_stats();
    return '<div class="mtx-counter">'
        . '<div class="mtx-counter-row"><span>Besucher gesamt</span><strong data-mtx="total">' . number_format_i18n($s['total']) . '</strong></div>'
        . '<div class="mtx-counter-row"><span>Besucher heute</span><strong data-mtx="today">' . number_format_i18n($s['today']) . '</strong></div>'
        . '<div class="mtx-counter-row"><span>Gerade online</span><strong data-mtx="online">' . number_format_i18n($s['online']) . '</strong></div>'
        . '</div>';
});

add_action('wp_footer', function () {
    if (empty($GLOBALS['mtx_counter_used'])) return;
    ?>
    <style>
    .mtx-counter{font-family:monospace;font-size:13px;line-height:1.7;}
    .mtx-counter-row{display:flex;justify-content:space-between;gap:14px;max-width:220px;}
    .mtx-counter-row strong{font-weight:700;}
    </style>
    <?php
}, 20);

// ---------- Admin: Aufrufe-Spalte ----------
foreach (['posts', 'pages'] as $type) {
    add_filter("manage_{$type}_columns", function ($cols) { $cols['mtx_views'] = 'Aufrufe'; return $cols; });
    add_action("manage_{$type}_custom_column", function ($col, $post_id) {
        if ($col === 'mtx_views') echo (int) get_post_meta($post_id, '_mtx_views', true);
    }, 10, 2);
}
add_filter('manage_edit-product_columns', function ($cols) { $cols['mtx_views'] = 'Aufrufe'; return $cols; });
add_action('manage_product_posts_custom_column', function ($col, $post_id) {
    if ($col === 'mtx_views') echo (int) get_post_meta($post_id, '_mtx_views', true);
}, 10, 2);

// ---------- Dashboard-Widget: heute, gestern, 7 Tage ----------
add_action('wp_dashboard_setup', function () {
    wp_add_dashboard_widget('mtx_dashboard_counter', 'Besucher (Matrixxer)', function () {
        $s = mtx_stats();
        $r = mtx_report(7);
        $names = ['Mo','Di','Mi','Do','Fr','Sa','So'];
        echo '<p><strong>Gerade online:</strong> ' . number_format_i18n($s['online']) . ' &nbsp;|&nbsp; <strong>Gesamt:</strong> ' . number_format_i18n($s['total']) . '</p>';
        echo '<table class="widefat striped" style="margin-bottom:10px"><thead><tr><th>Tag</th><th>Besucher</th><th>Seitenaufrufe</th></tr></thead><tbody>';
        $sum_v = 0; $sum_p = 0; $i = 0;
        foreach ($r['days'] as $d => $vals) {
            $label = $i === 0 ? 'Heute' : ($i === 1 ? 'Gestern' : $names[(int) wp_date('N', strtotime($d)) - 1] . ' ' . wp_date('d.m.', strtotime($d)));
            echo '<tr><td>' . esc_html($label) . '</td><td>' . number_format_i18n($vals[0]) . '</td><td>' . number_format_i18n($vals[1]) . '</td></tr>';
            $sum_v += $vals[0]; $sum_p += $vals[1]; $i++;
        }
        echo '</tbody><tfoot><tr><th>7 Tage</th><th>' . number_format_i18n($sum_v) . '</th><th>' . number_format_i18n($sum_p) . '</th></tr></tfoot></table>';
        echo '<p><strong>Verschiedene Personen in 7 Tagen:</strong> ' . number_format_i18n($r['unique']) . '</p>';
        $err = get_option('mtx_last_error', '');
        $lw  = (int) get_option('mtx_last_write', 0);
        echo '<p style="font-size:12px;color:#777;">Letzte Zählung: ' . ($lw ? esc_html(wp_date('d.m.Y H:i:s', $lw)) : 'noch keine') . '</p>';
        if ($err) echo '<p style="font-size:12px;color:#b32d2e;">Letzter Fehler: ' . esc_html($err) . '</p>';
        echo '<p style="color:#777;font-size:12px;">Besucher = eindeutige Person pro Tag (anonymer Hash aus IP und Browser). Seitenaufrufe = jeder geladene Seitenaufruf. Online = in den letzten 5 Minuten aktiv. Eigene Besuche (eingeloggt) und Bots zählen nicht.</p>';
    });
});

// ---------- Aufräumen (täglich): Daten älter als 120 Tage löschen ----------
add_action('wp_scheduled_delete', function () {
    global $wpdb;
    $wpdb->query($wpdb->prepare("DELETE FROM " . mtx_table() . " WHERE day < %s", mtx_day(-120)));
    $wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE 'mtx_visits_today_%' OR option_name = 'mtx_sessions'");
});
