<?php
/**
 * Matrixxer Core: Modul YouTube-Beiträge (früher eigenes Plugin "YouTube Auto Blogger", Version 1.20).
 *
 * Neu: Einmal täglich wird geprüft, ob es ein neues YouTube-Video gibt. Daraus entsteht ein deutscher Entwurf
 * (Transkript -> Artikel, Rank Math komplett, Kategorie, Beitragsbild). Der englische Entwurf entsteht danach
 * über das Modul EN-Übersetzer. Einzelne Videos lassen sich per URL von Hand hinzufügen.
 * Einstellungen, Schlüssel und YouTube-Anmeldung bleiben unverändert (Option ytab_settings, Seite Einstellungen > YouTube Auto Blogger).
 * Ist das alte Plugin noch aktiv, tut dieses Modul nichts (Schutz durch class_exists) und zeigt einen Hinweis.
 */
if (!defined('ABSPATH')) exit;

// Anzahl offener Entwürfe aus diesem Modul (für Seitenmenü-Zahl und Kachel "Täglich")
if (!function_exists('mxyb_open_count')) {
    function mxyb_open_count() {
        global $wpdb;
        return (int) $wpdb->get_var("SELECT COUNT(DISTINCT p.ID) FROM {$wpdb->posts} p INNER JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = 'mxyb_neu' AND m.meta_value = '1' WHERE p.post_type = 'post' AND p.post_status IN ('draft','pending')");
    }
}

if (class_exists('YT_Auto_Blogger')) {
    add_action('admin_notices', function () {
        if (current_user_can('manage_options')) {
            echo '<div class="notice notice-warning"><p><strong>YouTube-Beiträge (Matrixxer Core):</strong> Das alte Plugin „YouTube Auto Blogger“ ist noch aktiv und hat Vorrang. Bitte unter Plugins deaktivieren, dann übernimmt dieses Modul.</p></div>';
        }
    });
} else {

class YT_Auto_Blogger {
    const OPTION_KEY    = 'ytab_settings';
    const DAILY_HOOK    = 'mxyb_daily_check';
    const OLD_CRON_HOOK = 'ytab_check_new_videos';

    public function __construct() {
        add_action('admin_menu', [$this, 'add_pages']);
        add_action('admin_menu', [$this, 'move_menu'], 1000);
        add_action('init', [$this, 'ensure_cron']);
        add_action(self::DAILY_HOOK, [$this, 'daily_check']);
        add_action('admin_post_mxyb_check', [$this, 'handle_check']);
        add_action('admin_post_mxyb_done', [$this, 'handle_done']);
        add_shortcode('matrixxer_youtube', [$this, 'shortcode_youtube']);
        add_filter('body_class', [$this, 'add_video_body_class']);
        add_action('wp_head', [$this, 'print_hide_featured_css']);
        add_action('wp_head', [$this, 'print_faq_schema'], 20);
    }

    // ------------------------------------------------------------------
    // Menü und Zeitplan
    // ------------------------------------------------------------------
    public function add_pages() {
        $n = mxyb_open_count();
        add_menu_page('YouTube-Beiträge', 'YouTube-Beiträge' . ($n ? ' <span class="awaiting-mod">' . (int) $n . '</span>' : ''), 'manage_options', 'mxyb-admin', [$this, 'render_main'], 'dashicons-video-alt3', 26);
        add_options_page('YouTube Auto Blogger', 'YouTube Auto Blogger', 'manage_options', 'ytab-settings', [$this, 'render_settings_page']);
    }

    // Menüpunkt direkt hinter "Community" einsortieren (sonst bleibt er bei Position 26)
    public function move_menu() {
        global $menu;
        $mine = null; $ck = null;
        foreach ((array) $menu as $k => $m) {
            if (($m[2] ?? '') === 'mxyb-admin') $mine = $k;
            if (($m[2] ?? '') === 'edit.php?post_type=mx_woche') $ck = $k;
        }
        if ($mine === null || $ck === null) return;
        $entry = $menu[$mine];
        unset($menu[$mine]);
        $pos = (string) ((float) $ck + 0.5);
        while (isset($menu[$pos])) $pos = (string) ((float) $pos + 0.001);
        $menu[$pos] = $entry;
    }

    // Einmal täglich gegen 6:30 Uhr (Zeit der Website). Der alte stündliche Lauf entfällt.
    public function ensure_cron() {
        if (wp_next_scheduled(self::OLD_CRON_HOOK)) wp_clear_scheduled_hook(self::OLD_CRON_HOOK);
        if (!wp_next_scheduled(self::DAILY_HOOK)) {
            try { $t = new DateTime('tomorrow 06:30', wp_timezone()); $ts = $t->getTimestamp(); }
            catch (Exception $e) { $ts = time() + DAY_IN_SECONDS; }
            wp_schedule_event($ts, 'daily', self::DAILY_HOOK);
        }
    }

    // Beiträge sollen dem gemeinsamen Benutzer "Matrixxer" gehören (auch wenn der Lauf per Cron ohne Anmeldung startet)
    private function author_id() {
        $u = get_user_by('login', 'Matrixxer');
        if (!$u) {
            $f = get_users(['search' => 'Matrixxer', 'search_columns' => ['user_login', 'user_nicename', 'display_name'], 'number' => 1]);
            $u = $f ? $f[0] : null;
        }
        if ($u) return (int) $u->ID;
        $a = get_users(['role' => 'administrator', 'number' => 1, 'orderby' => 'ID', 'fields' => 'ID']);
        return $a ? (int) $a[0] : 1;
    }

    // ------------------------------------------------------------------
    // Hilfsfunktionen (Video-Seite, FAQ-Schema)
    // ------------------------------------------------------------------
    private function current_post_has_video() {
        if (!is_singular('post')) return false;
        $post = get_post();
        return $post && has_shortcode($post->post_content, 'matrixxer_youtube');
    }

    public function add_video_body_class($classes) {
        if ($this->current_post_has_video()) {
            $classes[] = 'ytab-has-video';
        }
        return $classes;
    }

    public function print_hide_featured_css() {
        if ($this->current_post_has_video()) {
            echo '<style>body.ytab-has-video header.entry-header .post-thumb{display:none!important}</style>' . "\n";
        }
    }


    // Liest den Abschnitt "Haeufige Fragen" (H2) mit Fragen (H3) und Antworten aus einem Artikel-HTML.
    private function parse_faq_items($html) {
        if (!preg_match('/<h2\b[^>]*>(?:(?!<\/h2>).)*?H(?:ä|ae|&auml;|&#228;|&#xe4;)ufige\s+Fragen(?:(?!<\/h2>).)*<\/h2>(.*?)(?=<h2\b|$)/isu', $html, $m)) {
            return [];
        }
        $parts = preg_split('/(<h3\b[^>]*>.*?<\/h3>)/is', $m[1], -1, PREG_SPLIT_DELIM_CAPTURE);
        $items = [];
        for ($i = 1; $i < count($parts); $i += 2) {
            $q = trim(html_entity_decode(wp_strip_all_tags($parts[$i]), ENT_QUOTES, 'UTF-8'));
            $a = trim(html_entity_decode(wp_strip_all_tags(strip_shortcodes($parts[$i + 1] ?? '')), ENT_QUOTES, 'UTF-8'));
            $a = preg_replace('/\s+/u', ' ', $a);
            if ($q !== '' && mb_strlen($a) >= 20) {
                $items[] = [
                    '@type'          => 'Question',
                    'name'           => $q,
                    'acceptedAnswer' => ['@type' => 'Answer', 'text' => $a],
                ];
            }
        }
        return count($items) >= 2 ? $items : [];
    }

    // FAQ-Schema (schema.org/FAQPage) aus dem Abschnitt "Haeufige Fragen" jedes Einzelartikels.
    public function print_faq_schema() {
        if (!is_singular('post')) return;
        $post = get_queried_object();
        if (!$post || empty($post->post_content)) return;
        $items = $this->parse_faq_items($post->post_content);
        if (!$items) return;
        $schema = [
            '@context'   => 'https://schema.org',
            '@type'      => 'FAQPage',
            'mainEntity' => $items,
        ];
        echo '<script type="application/ld+json">' . wp_json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "</script>\n";
    }

    // Diagnose: welche Plugin-Artikel haben einen auswertbaren FAQ-Abschnitt?
    private function faq_diagnose() {
        $posts = get_posts([
            'post_type'   => 'post',
            'post_status' => 'publish',
            'numberposts' => -1,
            'meta_key'    => 'ytab_video_id',
        ]);
        $with = 0;
        $without = [];
        foreach ($posts as $p) {
            if ($this->parse_faq_items($p->post_content)) {
                $with++;
            } else {
                $without[] = $p;
            }
        }
        return ['with' => $with, 'without' => $without, 'total' => count($posts)];
    }



    // ------------------------------------------------------------------
    // Einstellungen (gleiche Option wie früher, damit Schlüssel und YouTube-Anmeldung erhalten bleiben)
    // ------------------------------------------------------------------
    public function get_settings() {
        $defaults = [
            'channel_id'          => '',
            'youtube_api_key'     => '',
            'claude_api_key'      => '',
            'oauth_client_id'     => '',
            'oauth_client_secret' => '',
            'language'            => 'de',
            'exclude_playlists'   => 'https://www.youtube.com/playlist?list=PLFPRHrtaxvMQ
https://www.youtube.com/playlist?list=PLBFZ7Gjg0eIc
https://www.youtube.com/playlist?list=PLW7HE_PB2hJSgsjQE3hc-4_7GSYqotRrf
https://www.youtube.com/playlist?list=PLW7HE_PB2hJR3ozoWYLcxbbF3M3uXDrAf
https://www.youtube.com/playlist?list=PLW7HE_PB2hJRmO4v36OQKMhtNoUAnl1Pi
https://www.youtube.com/playlist?list=PLW7HE_PB2hJSZljPRNSArjnda6pvte1ul',
            'min_seconds'         => 180,
            'title_exclude'       => 'Livestream, Live Stream, Musikvideo, Katzen, Danke für, Outtakes',
            'new_days'            => 21,
        ];
        return wp_parse_args(get_option(self::OPTION_KEY, []), $defaults);
    }

    // ------------------------------------------------------------------
    // Seite im Seitenmenü: YouTube-Beiträge (täglich genutzt)
    // ------------------------------------------------------------------
    public function handle_check() {
        if (!current_user_can('manage_options')) wp_die('Keine Berechtigung.');
        check_admin_referer('mxyb_check');
        wp_schedule_single_event(time(), self::DAILY_HOOK);
        if (function_exists('spawn_cron')) spawn_cron();
        wp_safe_redirect(admin_url('admin.php?page=mxyb-admin&mxyb=bg'));
        exit;
    }

    public function handle_done() {
        if (!current_user_can('manage_options')) wp_die('Keine Berechtigung.');
        check_admin_referer('mxyb_done');
        $id = intval($_POST['post_id'] ?? 0);
        if ($id && get_post_meta($id, 'mxyb_neu', true)) delete_post_meta($id, 'mxyb_neu');
        wp_safe_redirect(admin_url('admin.php?page=mxyb-admin&mxyb=done'));
        exit;
    }

    private function translator_status() {
        if (!class_exists('MX_Translator')) return 'Das Modul „EN-Übersetzer“ ist ausgeschaltet. Es entstehen keine englischen Entwürfe.';
        $p = get_option('mxtr_paused');
        if ($p) return 'Der EN-Übersetzer ist pausiert: ' . (is_string($p) && $p !== '1' ? $p : 'Pausiert') . ' (Werkzeuge → EN-Übersetzer).';
        return '';
    }

    public function render_main() {
        if (!current_user_can('manage_options')) return;
        $s = $this->get_settings();
        $msg = isset($_GET['mxyb']) ? sanitize_key($_GET['mxyb']) : '';
        echo '<div class="wrap"><h1>YouTube-Beiträge</h1>';
        echo '<style>.ytab-box{background:#fff;border:1px solid #ccd0d4;border-radius:6px;padding:4px 22px 18px;margin:16px 0;max-width:1000px;box-shadow:0 1px 1px rgba(0,0,0,.04)}.ytab-box h2{margin-top:18px}.ytab-box pre{max-height:420px;overflow:auto;background:#fff;padding:12px;border:1px solid #ccd0d4;white-space:pre-wrap}</style>';
        if ($msg === 'bg') echo '<div class="notice notice-success"><p>Die Prüfung läuft im Hintergrund. In ein bis zwei Minuten diese Seite neu laden, das Ergebnis steht unten unter „Letzter Durchlauf“.</p></div>';
        if ($msg === 'done') echo '<div class="notice notice-success"><p>Als erledigt markiert.</p></div>';
        $ts = $this->translator_status();
        if ($ts) echo '<div class="notice notice-warning"><p>' . esc_html($ts) . '</p></div>';
        if (!$s['channel_id'] || !$s['youtube_api_key'] || !$s['claude_api_key']) {
            echo '<div class="notice notice-error"><p>Es fehlen Angaben (Channel-ID oder API-Keys). Bitte unter <a href="' . esc_url(admin_url('options-general.php?page=ytab-settings&tab=einstellungen')) . '">Einstellungen &amp; Verbindung</a> eintragen.</p></div>';
        }

        // 1) Offene Entwürfe
        echo '<div class="ytab-box"><h2>Neue Beiträge zur Prüfung</h2>';
        $q = new WP_Query([
            'post_type' => 'post', 'post_status' => ['draft', 'pending'], 'posts_per_page' => 30, 'orderby' => 'date', 'order' => 'DESC',
            'meta_query' => [['key' => 'mxyb_neu', 'value' => '1']],
        ]);
        if (!$q->have_posts()) {
            echo '<p><strong style="color:#1a7f37">Alles erledigt.</strong> Es wartet kein neuer Beitrag auf Prüfung.</p>';
        } else {
            echo '<p>Bitte lesen, bei Bedarf anpassen und veröffentlichen. Mit dem Veröffentlichen verschwindet der Beitrag aus dieser Liste.</p>';
            echo '<table class="widefat striped"><thead><tr><th style="width:60px">Sprache</th><th>Beitrag</th><th style="width:120px">Status</th><th style="width:150px"></th></tr></thead><tbody>';
            foreach ($q->posts as $p) {
                $en = (bool) get_post_meta($p->ID, '_mxtr_source', true);
                echo '<tr><td>' . ($en ? 'EN' : 'DE') . '</td><td><a href="' . esc_url(get_edit_post_link($p->ID)) . '"><strong>' . esc_html($p->post_title ?: '(ohne Titel)') . '</strong></a></td><td>' . esc_html($p->post_status === 'pending' ? 'Zur Prüfung' : 'Entwurf') . '</td><td>';
                echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
                wp_nonce_field('mxyb_done');
                echo '<input type="hidden" name="action" value="mxyb_done"><input type="hidden" name="post_id" value="' . (int) $p->ID . '"><button class="button button-small">Als erledigt markieren</button></form></td></tr>';
            }
            echo '</tbody></table>';
        }
        echo '</div>';

        // 2) Automatische Prüfung
        echo '<div class="ytab-box"><h2>Automatische Prüfung</h2>';
        $next = wp_next_scheduled(self::DAILY_HOOK);
        echo '<p>Einmal täglich gegen 6:30 Uhr wird geprüft, ob es ein neues Video gibt (Videos der letzten ' . (int) $s['new_days'] . ' Tage). Daraus entsteht ein deutscher Entwurf, danach der englische.' . ($next ? ' Nächste Prüfung: <strong>' . esc_html(wp_date('d.m.Y H:i', $next)) . '</strong>.' : '') . '</p>';
        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
        wp_nonce_field('mxyb_check');
        echo '<input type="hidden" name="action" value="mxyb_check"><button class="button">Jetzt prüfen (im Hintergrund)</button></form>';
        echo '</div>';

        // 3) Einzelnes Video von Hand
        echo '<div class="ytab-box"><h2>Einzelnes Video per URL hinzufügen</h2>';
        echo '<p>YouTube-Video-URL einfügen. Transkript, Artikel, Rank-Math-Felder, Kategorie und der englische Entwurf entstehen automatisch. Das dauert etwa ein bis zwei Minuten, bitte auf der Seite bleiben.</p>';
        echo '<form method="post"><input type="hidden" name="mxyb_single_go" value="1">';
        wp_nonce_field('mxyb_single_video');
        echo '<input type="text" name="video_url" class="regular-text" placeholder="https://www.youtube.com/watch?v=..." style="width:500px;max-width:100%"> <button type="submit" class="button button-primary">Artikel aus diesem Video erstellen</button></form>';
        if (isset($_POST['mxyb_single_go'])) {
            check_admin_referer('mxyb_single_video');
            echo '<pre>' . esc_html($this->process_single_video(sanitize_text_field(wp_unslash($_POST['video_url'] ?? '')))) . '</pre>';
        }
        echo '</div>';

        // 4) Letzter Durchlauf
        $last = get_option('ytab_last_run');
        if (!empty($last['log'])) {
            echo '<div class="ytab-box"><h2>Letzter Durchlauf</h2><p>' . esc_html($last['time'] ?? '') . '</p><pre>' . esc_html($last['log']) . '</pre></div>';
        }
        echo '<p><a class="button" href="' . esc_url(admin_url('options-general.php?page=ytab-settings&tab=einstellungen')) . '">Einstellungen &amp; Verbindung</a> <a class="button" href="' . esc_url(admin_url('options-general.php?page=ytab-settings&tab=struktur')) . '">Kategorien &amp; Struktur</a></p>';
        echo '</div>';
    }

    // ------------------------------------------------------------------
    // Einstellungsseite (Einstellungen > YouTube Auto Blogger): Verbindung und Struktur
    // ------------------------------------------------------------------
    public function render_settings_page() {
        if (!current_user_can('manage_options')) return;
        if (isset($_POST['ytab_save'])) {
            check_admin_referer('ytab_save_settings');
            $old = get_option(self::OPTION_KEY, []);
            update_option(self::OPTION_KEY, array_merge(is_array($old) ? $old : [], [
                'channel_id'          => sanitize_text_field($_POST['channel_id'] ?? ''),
                'youtube_api_key'     => sanitize_text_field($_POST['youtube_api_key'] ?? ''),
                'claude_api_key'      => sanitize_text_field($_POST['claude_api_key'] ?? ''),
                'oauth_client_id'     => sanitize_text_field($_POST['oauth_client_id'] ?? ''),
                'oauth_client_secret' => sanitize_text_field($_POST['oauth_client_secret'] ?? ''),
                'language'            => sanitize_text_field($_POST['language'] ?? 'de'),
                'exclude_playlists'   => sanitize_textarea_field($_POST['exclude_playlists'] ?? ''),
                'min_seconds'         => max(0, intval($_POST['min_seconds'] ?? 180)),
                'title_exclude'       => sanitize_text_field($_POST['title_exclude'] ?? ''),
                'new_days'            => max(1, min(120, intval($_POST['new_days'] ?? 21))),
            ]));
            delete_transient('mxyb_exc');
            echo '<div class="updated"><p>Einstellungen gespeichert.</p></div>';
        }

        $s = $this->get_settings();
        $redirect_uri = admin_url('options-general.php?page=ytab-settings');

        // OAuth-Rueckkehr von Google verarbeiten: Code gegen Tokens tauschen.
        if (isset($_GET['code'], $_GET['state']) && wp_verify_nonce($_GET['state'], 'ytab_oauth')) {
            if (get_option('ytab_oauth_refresh_token')) {
                // Bereits verbunden - das ist nur ein alter Code aus der URL beim Neuladen, ignorieren.
            } else {
                $token_response = wp_remote_post('https://oauth2.googleapis.com/token', [
                    'timeout' => 30,
                    'body' => [
                        'code'          => sanitize_text_field($_GET['code']),
                        'client_id'     => $s['oauth_client_id'],
                        'client_secret' => $s['oauth_client_secret'],
                        'redirect_uri'  => $redirect_uri,
                        'grant_type'    => 'authorization_code',
                    ],
                ]);
                $token_body = json_decode(wp_remote_retrieve_body($token_response), true);
                if (!empty($token_body['refresh_token'])) {
                    update_option('ytab_oauth_refresh_token', $token_body['refresh_token']);
                    delete_option('ytab_failed');
                    echo '<div class="updated"><p>Erfolgreich mit YouTube verbunden.</p></div>';
                } else {
                    echo '<div class="error"><p>YouTube-Verbindung fehlgeschlagen: ' . esc_html($token_body['error_description'] ?? wp_json_encode($token_body)) . '</p></div>';
                }
            }
        }
        if (isset($_GET['error'])) {
            echo '<div class="error"><p>YouTube-Anmeldung abgebrochen oder fehlgeschlagen: ' . esc_html($_GET['error']) . '</p></div>';
        }
        if (isset($_POST['ytab_oauth_disconnect'])) {
            check_admin_referer('ytab_oauth_disconnect');
            delete_option('ytab_oauth_refresh_token');
            delete_transient('ytab_access_token');
            echo '<div class="updated"><p>YouTube-Verbindung getrennt.</p></div>';
        }
        $tab = isset($_GET['tab']) ? sanitize_key($_GET['tab']) : 'einstellungen';
        if (!in_array($tab, ['struktur', 'einstellungen'], true)) { $tab = 'einstellungen'; }
        $ytab_base = admin_url('options-general.php?page=ytab-settings');
        $ytab_uncat = $this->count_uncategorized_plugin_posts();
        $ytab_tabs = [
            'einstellungen' => ['Einstellungen & Verbindung', 0],
            'struktur'      => ['Kategorien & Struktur', $ytab_uncat],
        ];
        ?>
        <div class="wrap">
            <h1>YouTube Auto Blogger &ndash; Einstellungen</h1>
            <p><a href="<?php echo esc_url(admin_url('admin.php?page=mxyb-admin')); ?>">&larr; Zu YouTube-Beiträge (neue Beiträge, Einzelvideo)</a></p>
<style>
.ytab-box{background:#fff;border:1px solid #ccd0d4;border-radius:6px;padding:4px 22px 18px;margin:16px 0;max-width:1000px;box-shadow:0 1px 1px rgba(0,0,0,.04)}
.ytab-box h2{margin-top:18px}
.ytab-badge{display:inline-block;background:#d63638;color:#fff;border-radius:10px;font-size:11px;line-height:1;padding:3px 7px;margin-left:6px;vertical-align:middle}
.ytab-box pre{max-height:420px;overflow:auto}
</style>
<h2 class="nav-tab-wrapper" style="margin-bottom:6px;">
<?php foreach ($ytab_tabs as $key => $info): ?>
    <a href="<?php echo esc_url(add_query_arg('tab', $key, $ytab_base)); ?>" class="nav-tab <?php echo $tab === $key ? 'nav-tab-active' : ''; ?>"><?php echo esc_html($info[0]); ?><?php if ($info[1] > 0): ?><span class="ytab-badge"><?php echo intval($info[1]); ?></span><?php endif; ?></a>
<?php endforeach; ?>
</h2>
<?php if ($tab === 'struktur'): ?>
<div class="ytab-box">
            <h2>Artikel automatisch in Themen-Kategorien einsortieren</h2>
            <p>Ordnet jeden vom Plugin erstellten Artikel einer von 8 Themen-Kategorien zu und vergibt 2 bis 3 Schlagwoerter. Fehlende Kategorien werden angelegt (mit Beschreibung), vorhandene mit gleichem Namen werden verwendet. Alte Kategorien wie "Matrixxer YouTube Blog" werden bei diesen Artikeln ersetzt. Neue Artikel werden kuenftig automatisch einsortiert. Vorher ein Backup (UpdraftPlus) machen.</p>
            <?php
            if (isset($_POST['ytab_cat_reset'])) {
                check_admin_referer('ytab_cat_reset');
                global $wpdb;
                $wpdb->query("DELETE FROM {$wpdb->postmeta} WHERE meta_key = 'ytab_cat_done'");
                delete_option('ytab_cat_proposals');
                echo '<div class="updated"><p>Alle vom Plugin erstellten Artikel gelten wieder als "noch nicht einsortiert". Jetzt Schritt 1 ausfuehren.</p></div>';
            }
            ?>
            <p><strong>Noch nicht einsortiert:</strong> <?php echo intval($this->count_uncategorized_plugin_posts()); ?> Artikel</p>
            <form method="post" style="margin-bottom:10px;">
                <?php wp_nonce_field('ytab_cat_reset'); ?>
                <button type="submit" name="ytab_cat_reset" class="button" onclick="return confirm('Alle Artikel zur neuen Einordnung freigeben? Es wird noch nichts geaendert, erst nach Schritt 2.');">Alle Artikel neu einordnen lassen (neue Kategorien)</button>
            </form>
            <form method="post">
                <?php wp_nonce_field('ytab_cat_propose'); ?>
                Anzahl pro Durchgang: <input type="number" name="cat_count" value="8" min="1" max="15" style="width:70px;">
                <button type="submit" name="ytab_cat_propose" class="button button-primary">Schritt 1: Vorschlaege erzeugen</button>
            </form>
            <?php
            if (isset($_POST['ytab_cat_propose'])) {
                check_admin_referer('ytab_cat_propose');
                @set_time_limit(300);
                echo '<pre style="background:#fff;padding:12px;border:1px solid #ccd0d4;white-space:pre-wrap;">' . esc_html($this->propose_categories(intval($_POST['cat_count']))) . '</pre>';
            }
            if (isset($_POST['ytab_cat_apply'])) {
                check_admin_referer('ytab_cat_apply');
                @set_time_limit(300);
                echo '<div class="updated"><p>' . esc_html($this->apply_category_proposals()) . '</p></div>';
            }
            if (isset($_POST['ytab_cat_discard'])) {
                check_admin_referer('ytab_cat_discard');
                delete_option('ytab_cat_proposals');
                echo '<div class="updated"><p>Vorschlaege verworfen.</p></div>';
            }
            $cp = get_option('ytab_cat_proposals', []);
            if (is_array($cp) && $cp) {
                echo '<h3>Vorschlaege (' . count($cp) . ') - bitte pruefen</h3><table class="widefat striped" style="max-width:1000px;"><thead><tr><th>Artikel</th><th>Kategorie</th><th>Schlagwoerter</th></tr></thead><tbody>';
                foreach ($cp as $id => $r) {
                    $pt = get_the_title($id);
                    echo '<tr><td><a href="' . esc_url(get_edit_post_link($id)) . '">' . esc_html($pt) . '</a></td><td>' . esc_html($r['category']) . '</td><td>' . esc_html(implode(', ', $r['tags'])) . '</td></tr>';
                }
                echo '</tbody></table>';
                ?>
                <form method="post" style="margin-top:10px;display:inline-block;">
                    <?php wp_nonce_field('ytab_cat_apply'); ?>
                    <button type="submit" name="ytab_cat_apply" class="button button-primary">Schritt 2: Alle Vorschlaege uebernehmen</button>
                </form>
                <form method="post" style="margin-top:10px;display:inline-block;margin-left:8px;">
                    <?php wp_nonce_field('ytab_cat_discard'); ?>
                    <button type="submit" name="ytab_cat_discard" class="button">Vorschlaege verwerfen</button>
                </form>
                <?php
            }
            ?>
</div>
<div class="ytab-box">
            <h2>Pillar-Beitraege erzeugen (Themen-Hauptseiten in &bdquo;Matrix Wissen&ldquo;)</h2>
            <p>Erzeugt aus den <strong>veroeffentlichten Artikeln einer Kategorie</strong> einen Entwurf fuer eine ausfuehrliche Themen-Hauptseite (Pillar-Seite) mit Links auf diese Artikel. Es werden nur Inhalte aus euren Artikeln verwendet, nichts dazu erfunden. Das Ergebnis ist ein <strong>Beitrag im Entwurf in der Kategorie &bdquo;Matrix Wissen&ldquo;</strong>: bitte lesen, mit eigenen Worten ergaenzen und erst dann veroeffentlichen. Vorher sollten die Artikel einsortiert sein (Kategorien-Bereich oben).</p>
            <?php
            if (isset($_POST['ytab_pillar_make'])) {
                check_admin_referer('ytab_pillar_make');
                @set_time_limit(300);
                $res = $this->create_pillar_draft(sanitize_text_field(wp_unslash($_POST['pillar_cat'] ?? '')), esc_url_raw(wp_unslash($_POST['pillar_course'] ?? '')));
                echo '<div class="' . (is_array($res) ? 'updated' : 'error') . '"><p>' . (is_array($res)
                    ? 'Entwurf erstellt: <a href="' . esc_url(get_edit_post_link($res['id'])) . '">' . esc_html($res['title']) . '</a> (' . intval($res['count']) . ' Artikel verlinkt). Bitte pruefen und ergaenzen.' . (!empty($res['note']) ? '<br>' . esc_html($res['note']) : '')
                    : esc_html($res)) . '</p></div>';
            }
            ?>
            <form method="post">
                <?php wp_nonce_field('ytab_pillar_make'); ?>
                <p>Kategorie:
                <select name="pillar_cat">
                    <?php foreach (array_keys($this->category_defs()) as $cn) echo '<option value="' . esc_attr($cn) . '">' . esc_html($cn) . '</option>'; ?>
                </select></p>
                <p>Link zum passenden Kurs (optional, wird am Ende des Beitrags eingebaut):<br>
                <input type="url" name="pillar_course" class="regular-text" placeholder="https://matrixxer.com/..."></p>
                <button type="submit" name="ytab_pillar_make" class="button button-primary">Pillar-Beitrag als Entwurf erzeugen</button>
            </form>
</div>
<div class="ytab-box">
            <h2>Bestehende Artikel auf den neuen Video-Player umstellen</h2>
            <p>Ersetzt in bereits erstellten Artikeln die alte graue Video-Box ("Video auf YouTube ansehen") durch den neuen eingebetteten Video-Player (Klick zum Abspielen, mit Video-Schema fuer Google). Nur Artikel, die dieses Plugin erstellt hat. Der uebrige Text bleibt unveraendert. Sicherheitshalber vorher ein Backup (UpdraftPlus) machen.</p>
            <form method="post">
                <?php wp_nonce_field('ytab_upgrade_boxes'); ?>
                <button type="submit" name="ytab_upgrade_boxes" class="button">Video-Box in bestehenden Artikeln ersetzen</button>
            </form>
            <?php
            if (isset($_POST['ytab_upgrade_boxes'])) {
                check_admin_referer('ytab_upgrade_boxes');
                echo '<div class="updated"><p>' . esc_html($this->upgrade_old_video_boxes()) . '</p></div>';
            }
            ?>
</div>
<div class="ytab-box">
            <h2>FAQ-Schema: Diagnose</h2>
            <?php $fd = $this->faq_diagnose(); ?>
            <p><?php echo intval($fd['with']); ?> von <?php echo intval($fd['total']); ?> veroeffentlichten Plugin-Artikeln haben einen auswertbaren Abschnitt "Haeufige Fragen" (mindestens 2 Fragen mit Antwort) und bekommen damit FAQ-Schema. Bei den uebrigen fehlt dieser Abschnitt im Text.</p>
            <?php if ($fd['without']): ?>
                <details><summary>Artikel ohne FAQ-Abschnitt anzeigen (<?php echo count($fd['without']); ?>)</summary>
                <ul style="list-style:disc;margin-left:20px;">
                <?php foreach (array_slice($fd['without'], 0, 120) as $wp_): ?>
                    <li><a href="<?php echo esc_url(get_edit_post_link($wp_->ID)); ?>"><?php echo esc_html($wp_->post_title); ?></a></li>
                <?php endforeach; ?>
                </ul></details>
            <?php endif; ?>
</div>
<?php endif; ?>
<?php if ($tab === 'einstellungen'): ?>
<div class="ytab-box">
            <form method="post">
                <?php wp_nonce_field('ytab_save_settings'); ?>
                <table class="form-table">
                    <tr><th>YouTube Channel ID</th>
                        <td><input type="text" name="channel_id" value="<?php echo esc_attr($s['channel_id']); ?>" class="regular-text" placeholder="z.B. UCxxxxxxxxxxxxxxxx"></td></tr>
                    <tr><th>YouTube Data API Key</th>
                        <td><input type="text" name="youtube_api_key" value="<?php echo esc_attr($s['youtube_api_key']); ?>" class="regular-text"></td></tr>
                    <tr><th>Anthropic (Claude) API Key</th>
                        <td><input type="text" name="claude_api_key" value="<?php echo esc_attr($s['claude_api_key']); ?>" class="regular-text"></td></tr>
                    <tr><th colspan="2"><hr></th></tr>
                    <tr><th>Google OAuth Client ID</th>
                        <td><input type="text" name="oauth_client_id" value="<?php echo esc_attr($s['oauth_client_id']); ?>" class="regular-text"></td></tr>
                    <tr><th>Google OAuth Client Secret</th>
                        <td><input type="text" name="oauth_client_secret" value="<?php echo esc_attr($s['oauth_client_secret']); ?>" class="regular-text"></td></tr>
                    <tr><th>Neu = jünger als</th>
                        <td><input type="number" name="new_days" value="<?php echo esc_attr($s['new_days']); ?>" min="1" max="90" class="small-text"> Tage
                        <br><small>Nur Videos, die in den letzten Tagen veröffentlicht wurden, gelten als neu. Ältere Videos werden nie automatisch zu Artikeln (dafür gibt es das Feld „Einzelnes Video per URL“).</small></td></tr>
                    <tr><th>Sprache der Artikel</th>
                        <td><input type="text" name="language" value="<?php echo esc_attr($s['language']); ?>" class="small-text"> (z.B. de, en)</td></tr>
                    <tr><th colspan="2"><hr><strong>Welche neuen Videos werden zu Artikeln?</strong></th></tr>
                    <tr><th>Playlists zum Ignorieren</th>
                        <td><textarea name="exclude_playlists" rows="6" class="large-text code" placeholder="Eine Playlist pro Zeile (Link oder ID)"><?php echo esc_textarea($s['exclude_playlists']); ?></textarea>
                        <br><small>Videos, die in diesen Playlists liegen, werden uebersprungen (z.B. Livestreams, Musikvideos).</small></td></tr>
                    <tr><th>Mindestlaenge der Videos</th>
                        <td><input type="number" name="min_seconds" value="<?php echo esc_attr($s['min_seconds']); ?>" min="0" max="3600" class="small-text"> Sekunden
                        <br><small>Kuerzere Videos werden uebersprungen (Standard 180 = 3 Minuten, wie bei YouTube Shorts). </small></td></tr>
                    <tr><th>Titel-Woerter zum Ausschliessen</th>
                        <td><input type="text" name="title_exclude" value="<?php echo esc_attr($s['title_exclude']); ?>" class="large-text">
                        <br><small>Durch Komma getrennt. Videos mit einem dieser Woerter im Titel werden uebersprungen.</small></td></tr>
                </table>
                <p><button type="submit" name="ytab_save" class="button button-primary">Speichern</button></p>
            </form>

</div>
<div class="ytab-box">
            <h2>YouTube-Anmeldung (fuer offizielle, zuverlaessige Untertitel-Abfrage)</h2>
            <?php $connected = (bool) get_option('ytab_oauth_refresh_token'); ?>
            <?php if ($connected): ?>
                <p>Status: <strong>verbunden</strong>. Untertitel werden jetzt ueber die offizielle YouTube-API geholt statt gescraped.</p>
                <form method="post" style="display:inline-block;margin-right:8px;">
                    <?php wp_nonce_field('ytab_oauth_test'); ?>
                    <button type="submit" name="ytab_oauth_test" class="button button-primary">Verbindung pruefen</button>
                </form>
                <?php
                if (isset($_POST['ytab_oauth_test'])) {
                    check_admin_referer('ytab_oauth_test');
                    $tr = $this->test_oauth_connection();
                    echo '<div class="' . (strpos($tr, 'OK') === 0 ? 'updated' : 'error') . '"><p>' . esc_html($tr) . '</p></div>';
                }
                ?>
                <form method="post">
                    <?php wp_nonce_field('ytab_oauth_disconnect'); ?>
                    <button type="submit" name="ytab_oauth_disconnect" class="button">Verbindung trennen</button>
                </form>
            <?php else: ?>
                <p>Status: <strong>nicht verbunden</strong>. Erst Client-ID und Client-Secret oben eintragen und speichern, dann hier anmelden.</p>
                <?php if ($s['oauth_client_id']): ?>
                    <?php
                    $auth_url = 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query([
                        'client_id'     => $s['oauth_client_id'],
                        'redirect_uri'  => $redirect_uri,
                        'response_type' => 'code',
                        'scope'         => 'https://www.googleapis.com/auth/youtube.force-ssl',
                        'access_type'   => 'offline',
                        'prompt'        => 'consent',
                        'state'         => wp_create_nonce('ytab_oauth'),
                    ]);
                    ?>
                    <a href="<?php echo esc_url($auth_url); ?>" class="button button-primary">Bei YouTube anmelden</a>
                <?php else: ?>
                    <p><em>Bitte zuerst Client-ID und Client-Secret eintragen und speichern.</em></p>
                <?php endif; ?>
            <?php endif; ?>

</div>
<?php endif; ?>
        </div>
        <?php
    }


    // ------------------------------------------------------------------
    // Hilfsfunktionen YouTube, Transkript, Artikel, Kategorien
    // ------------------------------------------------------------------
    private function time_budget_exceeded() {
        // Der Webserver (LiteSpeed/Hostinger) bricht Anfragen nach ca. 120 s mit "Request Timeout" ab,
        // egal was max_execution_time sagt. Darum bewusst kurzes Zeitbudget: kein neues Video mehr
        // starten, wenn schon viel Zeit vergangen ist (ein Video braucht je nach KI-Antwort bis zu ~45 s).
        // Der Rest wird automatisch per Cron-Folgelauf erledigt.
        $max = (int) ini_get('max_execution_time');
        $web = !(function_exists('wp_doing_cron') && wp_doing_cron());
        $budget = $web ? 40 : 70;
        if ($max > 0) $budget = min($budget, max(20, $max - 60));
        return (microtime(true) - $this->run_started) > $budget;
    }

    // Videos, bei denen das Transkript fehlschlug, fuer 12 Stunden nicht erneut versuchen (sonst blockieren sie die Warteschlange).
    private function get_failed_map() {
        $map = get_option('ytab_failed', []);
        if (!is_array($map)) $map = [];
        $now = time();
        foreach ($map as $id => $t) { if ($now - intval($t) > 12 * HOUR_IN_SECONDS) unset($map[$id]); }
        return $map;
    }

    private function mark_failed($video_id, $long = false) {
        $map = $this->get_failed_map();
        // $long: dauerhaft ohne Untertitel -> 7 Tage Pause statt 12 Stunden (Karte rechnet ab "Zeit + 12 Std.").
        $map[$video_id] = $long ? time() + (7 * 24 - 12) * HOUR_IN_SECONDS : time();
        update_option('ytab_failed', $map, false);
    }

    private function get_daily_progress() {
        $progress = get_option('ytab_daily_progress', ['date' => '', 'count' => 0]);
        $today = current_time('Y-m-d');
        if ($progress['date'] !== $today) {
            $progress = ['date' => $today, 'count' => 0];
        }
        return $progress;
    }

    private function increment_daily_progress() {
        $progress = $this->get_daily_progress();
        $progress['count']++;
        update_option('ytab_daily_progress', $progress);
        return $progress['count'];
    }

    private $last_playlist_error = '';

    private function get_uploads_playlist_id($channel_id, $api_key) {
        $this->last_playlist_error = '';
        $url = "https://www.googleapis.com/youtube/v3/channels?part=contentDetails&id={$channel_id}&key={$api_key}";
        $response = wp_remote_get($url, ['timeout' => 30]);
        if (is_wp_error($response)) {
            $this->last_playlist_error = 'Verbindung zur YouTube-API fehlgeschlagen: ' . $response->get_error_message();
            return false;
        }
        $http_code = wp_remote_retrieve_response_code($response);
        $body = json_decode(wp_remote_retrieve_body($response), true);

        if (!empty($body['error'])) {
            $reason = $body['error']['errors'][0]['reason'] ?? '';
            $msg = $body['error']['message'] ?? '';
            $this->last_playlist_error = "YouTube-API antwortete mit HTTP {$http_code}" . ($reason ? " ({$reason})" : '') . ": {$msg}";
            return false;
        }

        $playlist_id = $body['items'][0]['contentDetails']['relatedPlaylists']['uploads'] ?? false;
        if (!$playlist_id) {
            $this->last_playlist_error = "YouTube-API lieferte HTTP {$http_code}, aber keinen Kanal fuer diese Channel-ID gefunden. Rohe Antwort (200 Zeichen): " . substr(wp_remote_retrieve_body($response), 0, 200);
        }
        return $playlist_id;
    }

    // Shorts duerfen laut YouTube seit Oktober 2024 bis zu 3 Minuten (180s) lang sein
    // (vorher 60s) - das ist die verlaesslichste Erkennung ohne eigenes "ist ein Short"-Flag der API.
    const SHORT_MAX_SECONDS = 180; // Standardwert, einstellbar ("Mindestlaenge")

    private function min_video_seconds() {
        $s = $this->get_settings();
        return max(0, intval($s['min_seconds']));
    }

    private function parse_iso8601_duration($duration) {
        if (!preg_match('/^PT(?:(\d+)H)?(?:(\d+)M)?(?:(\d+)S)?$/', (string) $duration, $m)) return null;
        $h = intval($m[1] ?? 0);
        $min = intval($m[2] ?? 0);
        $s = intval($m[3] ?? 0);
        return $h * 3600 + $min * 60 + $s;
    }

    private function get_all_video_ids($playlist_id, $api_key) {
        $videos = [];
        $page_token = '';
        do {
            $url = "https://www.googleapis.com/youtube/v3/playlistItems?part=snippet&maxResults=50&playlistId={$playlist_id}&key={$api_key}"
                 . ($page_token ? "&pageToken={$page_token}" : '');
            $response = wp_remote_get($url, ['timeout' => 30]);
            if (is_wp_error($response)) break;
            $body = json_decode(wp_remote_retrieve_body($response), true);
            foreach (($body['items'] ?? []) as $item) {
                $videos[] = [
                    'id'        => $item['snippet']['resourceId']['videoId'],
                    'title'     => $item['snippet']['title'],
                    'published' => $item['snippet']['publishedAt'] ?? '',
                ];
            }
            $page_token = $body['nextPageToken'] ?? '';
        } while ($page_token);

        // Dauer nachladen (in 50er-Bloecken) und Shorts herausfiltern.
        $durations = [];
        $chunks = array_chunk($videos, 50);
        foreach ($chunks as $chunk) {
            $ids = implode(',', array_column($chunk, 'id'));
            $resp = wp_remote_get("https://www.googleapis.com/youtube/v3/videos?part=contentDetails&id={$ids}&key={$api_key}", ['timeout' => 30]);
            if (is_wp_error($resp)) continue;
            $data = json_decode(wp_remote_retrieve_body($resp), true);
            foreach (($data['items'] ?? []) as $item) {
                $durations[$item['id']] = $this->parse_iso8601_duration($item['contentDetails']['duration'] ?? '');
            }
        }

        $min = $this->min_video_seconds();
        $kept = [];
        $removed = [];
        foreach ($videos as $v) {
            $d = $durations[$v['id']] ?? null;
            if ($d !== null && $d <= $min) {
                $removed[] = ['title' => $v['title'], 'sec' => $d];
            } else {
                $kept[] = $v;
            }
        }
        set_transient('ytab_list_meta', ['fetched' => count($videos), 'removed' => $removed, 'min' => $min], 3 * HOUR_IN_SECONDS);
        return $kept;
    }

    private function get_internal_link_candidates() {
        $posts = get_posts([
            'post_type'      => 'post',
            'post_status'    => 'publish',
            'numberposts'    => 3,
            'orderby'        => 'rand',
            'meta_key'       => 'ytab_video_id',
        ]);
        $links = [];
        foreach ($posts as $p) {
            $links[] = ['title' => get_the_title($p), 'url' => get_permalink($p)];
        }
        return $links;
    }

    // Laedt das YouTube-Thumbnail herunter und setzt es als Beitragsbild (mit Alt-Text = Fokus-Keyword fuer Rank Math).
    private function set_featured_image_from_youtube($post_id, $video_id, $alt_text) {
        require_once ABSPATH . 'wp-admin/includes/media.php';
        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/image.php';

        $candidate_urls = [
            "https://img.youtube.com/vi/{$video_id}/maxresdefault.jpg",
            "https://img.youtube.com/vi/{$video_id}/hqdefault.jpg",
        ];

        foreach ($candidate_urls as $url) {
            $response = wp_remote_get($url, ['timeout' => 30]);
            if (is_wp_error($response)) continue;
            if (wp_remote_retrieve_response_code($response) !== 200) continue;

            $body = wp_remote_retrieve_body($response);
            if (strlen($body) < 2000) continue; // vermutlich Platzhalterbild, existiert in dieser Aufloesung nicht

            $upload = wp_upload_bits($video_id . '.jpg', null, $body);
            if (!empty($upload['error'])) continue;

            $filetype   = wp_check_filetype($upload['file'], null);
            $attach_id  = wp_insert_attachment([
                'post_mime_type' => $filetype['type'],
                'post_title'     => sanitize_file_name($video_id),
                'post_content'   => '',
                'post_status'    => 'inherit',
            ], $upload['file'], $post_id);

            $attach_data = wp_generate_attachment_metadata($attach_id, $upload['file']);
            wp_update_attachment_metadata($attach_id, $attach_data);

            if ($alt_text) {
                update_post_meta($attach_id, '_wp_attachment_image_alt', sanitize_text_field($alt_text));
            }

            set_post_thumbnail($post_id, $attach_id);
            return true;
        }
        return false;
    }

    private function get_posted_video_ids() {
        global $wpdb;
        $ids = $wpdb->get_col("SELECT meta_value FROM {$wpdb->postmeta} WHERE meta_key = 'ytab_video_id'");
        return array_flip($ids);
    }

    // Video-Liste wird 3 Stunden zwischengespeichert, um bei jedem Durchlauf nicht
    // erneut alle Seiten des Kanals (bei 430 Videos: ~9 API-Aufrufe) abfragen zu muessen.
    private function get_cached_video_list_raw($playlist_id, $api_key) {
        $cached = get_transient('ytab_video_list_cache');
        if ($cached !== false) {
            return $cached;
        }
        $videos = $this->get_all_video_ids($playlist_id, $api_key);
        set_transient('ytab_video_list_cache', $videos, 3 * HOUR_IN_SECONDS);
        return $videos;
    }

    // Liste aller Kanal-Videos, gefiltert nach den Playlist-/Titel-Regeln aus den Einstellungen.
    private function get_cached_video_list($playlist_id, $api_key) {
        $videos = $this->get_cached_video_list_raw($playlist_id, $api_key);
        if (!is_array($videos)) return $videos;
        $res = $this->apply_video_rules($videos, $api_key);
        return $res['videos'];
    }

    private function parse_playlist_ids($text) {
        $ids = [];
        foreach (preg_split('/\r\n|\r|\n|,|\s+/', (string) $text, -1, PREG_SPLIT_NO_EMPTY) as $line) {
            $line = trim($line);
            if (preg_match('/[?&]list=([A-Za-z0-9_-]+)/', $line, $m)) {
                $ids[] = $m[1];
            } elseif (preg_match('/^[A-Za-z0-9_-]{10,}$/', $line)) {
                $ids[] = $line;
            }
        }
        return array_values(array_unique($ids));
    }

    // Holt alle Video-IDs einer Playlist. Gibt ['ok'=>bool, 'ids'=>[...], 'error'=>string] zurueck.
    private function fetch_playlist_video_ids($pid, $api_key) {
        $ids = [];
        $page = '';
        do {
            $url = "https://www.googleapis.com/youtube/v3/playlistItems?part=contentDetails&maxResults=50&playlistId={$pid}&key={$api_key}" . ($page ? "&pageToken={$page}" : '');
            $resp = wp_remote_get($url, ['timeout' => 30]);
            if (is_wp_error($resp)) return ['ok' => false, 'ids' => [], 'error' => $resp->get_error_message()];
            $code = wp_remote_retrieve_response_code($resp);
            $body = json_decode(wp_remote_retrieve_body($resp), true);
            if ($code !== 200) {
                return ['ok' => false, 'ids' => [], 'error' => "HTTP {$code}: " . ($body['error']['message'] ?? 'unbekannt')];
            }
            foreach (($body['items'] ?? []) as $it) {
                if (!empty($it['contentDetails']['videoId'])) $ids[] = $it['contentDetails']['videoId'];
            }
            $page = $body['nextPageToken'] ?? '';
        } while ($page);
        return ['ok' => true, 'ids' => $ids, 'error' => ''];
    }

    // Playlist-Mengen (3 Stunden zwischengespeichert).
    private function get_playlist_rules($api_key) {
        $cached = get_transient('ytab_playlist_rules');
        if (is_array($cached)) return $cached;
        $s = $this->get_settings();
        $out = ['include' => [], 'exclude' => [], 'inc_names' => [], 'errors' => [], 'inc_defined' => false, 'exc_failed' => false, 'counts' => []];
        $inc_ids = $this->parse_playlist_ids($s['include_playlists']);
        $exc_ids = $this->parse_playlist_ids($s['exclude_playlists']);
        $out['inc_defined'] = !empty($inc_ids);
        foreach ($inc_ids as $pid) {
            $r = $this->fetch_playlist_video_ids($pid, $api_key);
            if ($r['ok']) {
                foreach ($r['ids'] as $v) $out['include'][$v] = true;
                $out['counts'][$pid] = ['abarbeiten', count($r['ids'])];
            } else {
                $out['errors'][$pid] = 'Abarbeiten-Playlist nicht ladbar: ' . $r['error'];
            }
        }
        foreach ($exc_ids as $pid) {
            $r = $this->fetch_playlist_video_ids($pid, $api_key);
            if ($r['ok']) {
                foreach ($r['ids'] as $v) $out['exclude'][$v] = true;
                $out['counts'][$pid] = ['ignorieren', count($r['ids'])];
            } else {
                $out['errors'][$pid] = 'Ignorieren-Playlist nicht ladbar: ' . $r['error'];
                $out['exc_failed'] = true;
            }
        }
        set_transient('ytab_playlist_rules', $out, 3 * HOUR_IN_SECONDS);
        return $out;
    }

    // Wendet die Regeln an. Gibt ['videos'=>[...], 'skipped'=>n, 'errors'=>[...], 'blocked'=>bool] zurueck.
    private function apply_video_rules($videos, $api_key) {
        $s = $this->get_settings();
        $rules = $this->get_playlist_rules($api_key);
        // Sicherheit: Konnte eine Ignorieren-Playlist nicht geladen werden, wird NICHTS verarbeitet,
        // damit nicht versehentlich ausgeschlossene Videos zu Artikeln werden.
        if ($rules['exc_failed'] && (!$rules['inc_defined'] || $s['no_playlist_mode'] === 'process')) {
            return ['videos' => [], 'skipped' => count($videos), 'errors' => $rules['errors'], 'blocked' => true];
        }
        $words = array_filter(array_map('trim', explode(',', (string) $s['title_exclude'])), 'strlen');
        $out = [];
        $skipped = 0;
        foreach ($videos as $v) {
            $id = $v['id'];
            $in_inc = isset($rules['include'][$id]);
            $in_exc = isset($rules['exclude'][$id]);
            if (!$in_inc) {
                $title_hit = false;
                foreach ($words as $w) {
                    if (mb_stripos($v['title'], $w) !== false) { $title_hit = true; break; }
                }
                if ($title_hit) { $skipped++; continue; }
                if ($rules['inc_defined']) {
                    if ($in_exc) { $skipped++; continue; }
                    if ($s['no_playlist_mode'] !== 'process') { $skipped++; continue; }
                } else {
                    if ($in_exc) { $skipped++; continue; }
                }
            }
            $out[] = $v;
        }
        return ['videos' => $out, 'skipped' => $skipped, 'errors' => $rules['errors'], 'blocked' => false];
    }

    private $last_transcript_error = '';
    private $official_error = '';
    private $last_oauth_error = '';
    private $run_started = 0;
    private $quota_hit = false;
    private $perm_fail = false;

    // ---- Einheiten-Zaehler fuer das YouTube-Tageskontingent (10.000 Einheiten, Reset Mitternacht US-Pazifik) ----
    private function quota_day() {
        try { $d = new DateTime('now', new DateTimeZone('America/Los_Angeles')); return $d->format('Y-m-d'); }
        catch (Exception $e) { return gmdate('Y-m-d'); }
    }
    private function quota_units() {
        $q = get_option('ytab_quota', []);
        if (!is_array($q) || ($q['day'] ?? '') !== $this->quota_day()) return 0;
        return intval($q['units'] ?? 0);
    }
    private function quota_add($n) {
        update_option('ytab_quota', ['day' => $this->quota_day(), 'units' => $this->quota_units() + intval($n)], false);
    }
    private function quota_set_full() {
        update_option('ytab_quota', ['day' => $this->quota_day(), 'units' => 10000], false);
    }
    // Ein Video kostet 250 Einheiten (Liste 50 + Download 200). Gestartet wird nur, wenn das noch voll passt.
    private function quota_can_afford() { return ($this->quota_units() + 250) <= 9900; }
    private function quota_note() { return 'Verbrauchte YouTube-API-Einheiten heute (geschaetzt): ' . $this->quota_units() . ' von 10.000.'; }
    private function noofficial_map() {
        $m = get_option('ytab_noofficial', []);
        if (!is_array($m)) $m = [];
        foreach ($m as $id => $t) { if (time() - intval($t) > 30 * DAY_IN_SECONDS) unset($m[$id]); }
        return $m;
    }
    private function mark_noofficial($video_id) {
        $m = $this->noofficial_map(); $m[$video_id] = time();
        update_option('ytab_noofficial', $m, false);
    }

    private function get_access_token() {
        $settings = $this->get_settings();
        $refresh_token = get_option('ytab_oauth_refresh_token');
        if (!$refresh_token || !$settings['oauth_client_id'] || !$settings['oauth_client_secret']) {
            return false;
        }

        $cached = get_transient('ytab_access_token');
        if ($cached) return $cached;

        $response = wp_remote_post('https://oauth2.googleapis.com/token', [
            'timeout' => 30,
            'body' => [
                'client_id'     => $settings['oauth_client_id'],
                'client_secret' => $settings['oauth_client_secret'],
                'refresh_token' => $refresh_token,
                'grant_type'    => 'refresh_token',
            ],
        ]);
        if (is_wp_error($response)) {
            $this->last_oauth_error = 'Keine Verbindung zu Google: ' . $response->get_error_message();
            return false;
        }

        $body = json_decode(wp_remote_retrieve_body($response), true);
        if (empty($body['access_token'])) {
            $err = ($body['error'] ?? 'unbekannt') . (!empty($body['error_description']) ? ' - ' . $body['error_description'] : '');
            if (($body['error'] ?? '') === 'invalid_grant') {
                $err .= ' (Die YouTube-Anmeldung ist abgelaufen oder wurde widerrufen. Bitte unter "Einstellungen & Verbindung" die Verbindung trennen und neu anmelden.)';
            }
            $this->last_oauth_error = 'Google hat die Anmeldung abgelehnt: ' . $err;
            return false;
        }

        $expires_in = intval($body['expires_in'] ?? 3600);
        set_transient('ytab_access_token', $body['access_token'], max(60, $expires_in - 120));
        return $body['access_token'];
    }

    // Offizieller Weg ueber die YouTube Data API (captions.list / captions.download).
    // Braucht eine OAuth-Anmeldung des Kanalinhabers, ist dann aber nicht von Blockaden betroffen.
    private function get_transcript_official($video_id, $lang = 'de') {
        $token = $this->get_access_token();
        if (!$token) {
            $this->last_transcript_error = 'Keine gueltige YouTube-Anmeldung (OAuth) vorhanden. ' . $this->last_oauth_error;
            return false;
        }
        $nom = $this->noofficial_map();
        if (isset($nom[$video_id])) {
            $this->perm_fail = true;
            $this->last_transcript_error = 'Offizielle API uebersprungen: bei diesem Video hat sie schon einmal keine abrufbaren Untertitel geliefert (spart 250 Einheiten).';
            return false;
        }
        if (!$this->quota_can_afford()) {
            $this->quota_hit = true;
            $this->last_transcript_error = 'Tageskontingent fast aufgebraucht (' . $this->quota_units() . ' von 10.000 Einheiten) - das naechste Video wuerde es sprengen. Es geht nach dem Reset weiter.';
            return false;
        }

        $list_response = wp_remote_get("https://www.googleapis.com/youtube/v3/captions?part=snippet&videoId={$video_id}", [
            'timeout' => 30,
            'headers' => ['Authorization' => 'Bearer ' . $token],
        ]);
        $this->quota_add(50);
        if (is_wp_error($list_response)) {
            $this->last_transcript_error = 'Untertitel-Liste (offizielle API) konnte nicht geladen werden: ' . $list_response->get_error_message();
            return false;
        }

        $list_body = json_decode(wp_remote_retrieve_body($list_response), true);
        if (!empty($list_body['error'])) {
            $reason = $list_body['error']['errors'][0]['reason'] ?? '';
            $this->last_transcript_error = 'YouTube-API-Fehler bei der Untertitel-Liste: ' . ($list_body['error']['message'] ?? 'unbekannt') . ($reason ? " ({$reason})" : '');
            if ($reason === 'quotaExceeded' || $reason === 'dailyLimitExceeded') {
                $this->quota_hit = true; $this->quota_set_full();
            } elseif ($reason === 'rateLimitExceeded') {
                $this->quota_hit = true;
            } elseif (in_array($reason, ['forbidden', 'videoNotFound', 'notFound'], true)) {
                $this->perm_fail = true; $this->mark_noofficial($video_id);
            }
            return false;
        }
        $items = $list_body['items'] ?? [];
        if (empty($items)) {
            $this->last_transcript_error = 'Laut offizieller API hat dieses Video keine Untertitel-Spuren.';
            $this->perm_fail = true; $this->mark_noofficial($video_id);
            return false;
        }

        $caption_id = null;
        foreach ($items as $item) {
            if (strpos($item['snippet']['language'], $lang) === 0) {
                $caption_id = $item['id'];
                break;
            }
        }
        if (!$caption_id) $caption_id = $items[0]['id'];

        $download_response = wp_remote_get("https://www.googleapis.com/youtube/v3/captions/{$caption_id}?tfmt=srt", [
            'timeout' => 30,
            'headers' => ['Authorization' => 'Bearer ' . $token],
        ]);
        $this->quota_add(200);
        if (is_wp_error($download_response)) {
            $this->last_transcript_error = 'Untertitel-Datei (offizielle API) konnte nicht geladen werden.';
            return false;
        }

        $srt = wp_remote_retrieve_body($download_response);
        if (substr(ltrim($srt), 0, 1) === '{' && strpos($srt, '"error"') !== false) {
            $eb = json_decode($srt, true);
            $reason = $eb['error']['errors'][0]['reason'] ?? '';
            $this->last_transcript_error = 'YouTube-API-Fehler beim Herunterladen der Untertitel: ' . ($eb['error']['message'] ?? 'unbekannt') . ($reason ? " ({$reason})" : '');
            if ($reason === 'quotaExceeded' || $reason === 'dailyLimitExceeded') {
                $this->quota_hit = true; $this->quota_set_full();
            } elseif ($reason === 'rateLimitExceeded') {
                $this->quota_hit = true;
            } elseif (in_array($reason, ['forbidden', 'captionNotFound', 'notFound'], true)) {
                $this->perm_fail = true; $this->mark_noofficial($video_id);
            }
            return false;
        }
        $lines = preg_split('/\r\n|\r|\n/', $srt);
        $text = '';
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || is_numeric($line) || preg_match('/^\d{2}:\d{2}:\d{2}[,.]\d{3}\s*-->/', $line)) {
                continue;
            }
            $text .= $line . ' ';
        }
        $text = trim($text);
        if (!$text) {
            $this->last_transcript_error = 'Untertitel-Datei (offizielle API) war leer oder in unerwartetem Format.';
            return false;
        }
        return $text;
    }

    // Inoffizielle Methode: Transkript ueber die YouTube-Videoseite auslesen.
    // Kann gelegentlich fehlschlagen, falls YouTube die Seitenstruktur aendert,
    // eine Cookie-Consent-Seite zeigt (haeufig bei EU-Servern) oder das Video keine Untertitel hat.
    private function transcript_error_text() {
        $t = '';
        if ($this->official_error !== '') {
            $t .= 'OFFIZIELLER WEG (YouTube-Anmeldung) fehlgeschlagen: ' . $this->official_error . ' | ';
        } elseif (!get_option('ytab_oauth_refresh_token')) {
            $t .= 'Keine YouTube-Anmeldung hinterlegt (Reiter "Einstellungen & Verbindung"). | ';
        }
        return $t . 'Fallback: ' . $this->last_transcript_error;
    }

    // Prueft die YouTube-Anmeldung (fuer den Button im Reiter Einstellungen).
    private function test_oauth_connection() {
        if (!get_option('ytab_oauth_refresh_token')) return 'Nicht verbunden: keine Anmeldung gespeichert.';
        delete_transient('ytab_access_token');
        $tok = $this->get_access_token();
        if (!$tok) return 'FEHLER: ' . ($this->last_oauth_error ?: 'Zugriffstoken konnte nicht geholt werden.');
        $r = wp_remote_get('https://www.googleapis.com/youtube/v3/channels?part=id&mine=true', [
            'timeout' => 30,
            'headers' => ['Authorization' => 'Bearer ' . $tok],
        ]);
        if (is_wp_error($r)) return 'FEHLER: ' . $r->get_error_message();
        $code = wp_remote_retrieve_response_code($r);
        $b = json_decode(wp_remote_retrieve_body($r), true);
        if ($code === 200) return 'OK: Die YouTube-Anmeldung funktioniert.';
        return "FEHLER (HTTP {$code}): " . ($b['error']['message'] ?? wp_remote_retrieve_body($r));
    }

    // Mit Zwischenspeicher: ein einmal geladenes Transkript wird 3 Tage behalten, damit ein spaeterer
    // Wiederholungsversuch (z.B. nach Fehler bei der Artikel-Erstellung) keine API-Einheiten mehr kostet.
    private function get_transcript($video_id, $lang = 'de') {
        $this->perm_fail = false;
        $key = 'ytab_tr_' . md5($video_id . '|' . $lang);
        $cached = get_transient($key);
        if (is_string($cached) && $cached !== '') return $cached;
        $text = $this->get_transcript_raw($video_id, $lang);
        if ($text) set_transient($key, $text, 3 * DAY_IN_SECONDS);
        return $text;
    }

    private function get_transcript_raw($video_id, $lang = 'de') {
        $this->last_transcript_error = '';
        $this->official_error = '';

        // Wenn eine offizielle YouTube-Anmeldung vorhanden ist, diese zuerst versuchen -
        // zuverlaessiger und nicht von Bot-Blockaden betroffen.
        if (get_option('ytab_oauth_refresh_token')) {
            $this->official_error = '';
            $text = $this->get_transcript_official($video_id, $lang);
            if ($text) return $text;
            $this->official_error = $this->last_transcript_error;
            // Bei Fehler zur Sicherheit trotzdem den Scraping-Weg als Fallback versuchen.
        }

        $headers = [
            'Accept-Language' => $lang . ',en;q=0.8',
            'User-Agent'      => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36',
            'Cookie'          => 'CONSENT=YES+cb.20240101-00-p0.de+FX+000',
        ];

        $page = wp_remote_get("https://www.youtube.com/watch?v={$video_id}", [
            'timeout' => 30,
            'headers' => $headers,
        ]);

        if (is_wp_error($page)) {
            $this->last_transcript_error = 'Videoseite konnte nicht geladen werden: ' . $page->get_error_message();
            return $this->get_transcript_via_timedtext_list($video_id, $lang);
        }

        $html = wp_remote_retrieve_body($page);
        $http_code = wp_remote_retrieve_response_code($page);

        if (strpos($html, 'consent.youtube.com') !== false || strpos($html, 'Before you continue') !== false) {
            $this->last_transcript_error = "YouTube hat eine Cookie-Consent-Seite statt der Videoseite geliefert (HTTP {$http_code}).";
            return $this->get_transcript_via_timedtext_list($video_id, $lang);
        }

        if (!preg_match('/"captionTracks":(\[.*?\])/', $html, $matches)) {
            $diag = "HTTP {$http_code}, Seitenlaenge: " . strlen($html) . " Zeichen. ";
            if (stripos($html, 'unusual traffic') !== false || stripos($html, 'g-recaptcha') !== false || stripos($html, 'captcha') !== false) {
                $diag .= 'YouTube hat vermutlich eine Bot-Abwehr-/Captcha-Seite ausgeliefert statt der echten Videoseite (haeufig bei Shared-Hosting-IPs).';
            } elseif (strpos($html, 'ytInitialPlayerResponse') === false) {
                $diag .= 'Die Seite enthielt nicht die erwarteten Video-Daten (ytInitialPlayerResponse fehlt) - vermutlich eine andere Seite als erwartet erhalten.';
            } else {
                $diag .= 'Die Video-Daten waren zwar da, aber ohne captionTracks - YouTube liefert Untertitel in diesem Fall evtl. anders aus.';
            }
            $this->last_transcript_error = 'Auf der Videoseite wurden keine Untertitel-Spuren gefunden. ' . $diag;
            return $this->get_transcript_via_timedtext_list($video_id, $lang);
        }

        $tracks = json_decode($matches[1], true);
        if (empty($tracks)) {
            $this->last_transcript_error = 'Untertitel-Liste konnte nicht gelesen werden.';
            return $this->get_transcript_via_timedtext_list($video_id, $lang);
        }

        $track_url = null;
        foreach ($tracks as $track) {
            if (strpos($track['languageCode'], $lang) === 0) {
                $track_url = $track['baseUrl'];
                break;
            }
        }
        if (!$track_url) $track_url = $tracks[0]['baseUrl'];

        $xml_response = wp_remote_get($track_url, ['timeout' => 30, 'headers' => $headers]);
        if (is_wp_error($xml_response)) {
            $this->last_transcript_error = 'Untertitel-Datei konnte nicht geladen werden.';
            return false;
        }

        $xml = simplexml_load_string(wp_remote_retrieve_body($xml_response));
        if (!$xml) {
            $this->last_transcript_error = 'Untertitel-Datei war nicht lesbar.';
            return false;
        }

        $text = '';
        foreach ($xml->text as $line) {
            $text .= html_entity_decode((string) $line) . ' ';
        }
        $text = trim($text);
        if (!$text) {
            $this->last_transcript_error = 'Untertitel-Datei war leer.';
            return false;
        }
        return $text;
    }

    // Fallback-Weg ueber die klassische timedtext-Liste, falls das Auslesen der Videoseite
    // (z.B. wegen Cookie-Consent-Wall) nicht funktioniert hat.
    private function get_transcript_via_timedtext_list($video_id, $lang) {
        $response = wp_remote_get("https://video.google.com/timedtext?type=list&v={$video_id}", ['timeout' => 30]);
        if (is_wp_error($response)) {
            $this->last_transcript_error .= ' Alternativer Weg (timedtext-Liste) ebenfalls fehlgeschlagen: ' . $response->get_error_message();
            return false;
        }

        $list_body = wp_remote_retrieve_body($response);
        $xml = simplexml_load_string($list_body);
        if (!$xml || !isset($xml->track) || count($xml->track) === 0) {
            $this->last_transcript_error .= ' Auch der alternative Weg (timedtext-Liste, Antwortlaenge ' . strlen($list_body) . ' Zeichen) fand keine Untertitel-Spuren. Das legt nahe, dass der Server bei YouTube blockiert wird, statt dass dem Video wirklich Untertitel fehlen.';
            return false;
        }

        $chosen = null;
        foreach ($xml->track as $track) {
            if (strpos((string) $track['lang_code'], $lang) === 0) {
                $chosen = $track;
                break;
            }
        }
        if (!$chosen) $chosen = $xml->track[0];

        $lang_code  = (string) $chosen['lang_code'];
        $track_name = (string) $chosen['name'];
        $track_url  = "https://video.google.com/timedtext?lang={$lang_code}&v={$video_id}" . ($track_name ? '&name=' . rawurlencode($track_name) : '');

        $track_response = wp_remote_get($track_url, ['timeout' => 30]);
        if (is_wp_error($track_response)) return false;

        $track_xml = simplexml_load_string(wp_remote_retrieve_body($track_response));
        if (!$track_xml) return false;

        $text = '';
        foreach ($track_xml->text as $line) {
            $text .= html_entity_decode((string) $line) . ' ';
        }
        $text = trim($text);
        if ($text) {
            $this->last_transcript_error = '';
        }
        return $text ?: false;
    }

    // Liefert ein Array mit: focus_keyword, seo_title, seo_description, article_html
    private $last_api_error = '';

    private function generate_seo_article($title, $transcript, $lang = 'de', $internal_links = []) {
        $settings = $this->get_settings();
        $this->last_api_error = '';

        $links_text = "\n\nBaue IMMER natuerlich in den Fliesstext ein (nicht erzwungen aneinandergereiht, sondern an einer inhaltlich passenden Stelle):\n"
            . "- Einen internen Link zu unseren Onlinekursen: <a href=\"https://matrixxer.com/produkt-kategorie/onlinekurse/\">passender Ankertext</a>\n"
            . "- Einen internen Link zu unseren Energie-Essenzen: <a href=\"https://matrixxer.com/produkt-kategorie/energie-essenzen/\">passender Ankertext</a>\n"
            . "- Einen externen Link (normaler Link, kein rel=\"nofollow\") zu gehirnkicker.de, unserem Partner-Shop fuer binaurale Beats und Brainwave-Entrainment: <a href=\"https://gehirnkicker.de\">passender Ankertext</a>\n";
        if (!empty($internal_links)) {
            $links_text .= "\nZusaetzlich kannst du (musst aber nicht) 1-2 der folgenden bestehenden Blogartikel als weitere interne Links einbauen, wenn es passt (niemals andere URLs erfinden, nur diese hier):\n";
            foreach ($internal_links as $link) {
                $links_text .= "- {$link['title']}: {$link['url']}\n";
            }
        }

        // Inhaltliche Qualitaets- und Rechtsregeln (Mehrwert, Perspektive, keine Heilversprechen, kein Clickbait).
        $rules_text = "\n\nWEITERE PFLICHT-REGELN FUER DEN ARTIKEL:\n"
            . "1. PERSPEKTIVE: Schreibe in der Wir-Form aus Sicht von Nicki und Jonathan (den Matrixxern). Aussagen aus dem Video sind persoenliche Erfahrungen und ihr Weltbild und KEINE bewiesenen Tatsachen. "
            . "Formuliere deshalb z.B. 'nach unserer Erfahrung', 'wir berichten', 'laut Flux', 'aus unserer Sicht' statt 'es ist bewiesen' oder 'die Wahrheit ist'. Behaupte nie, etwas sei wissenschaftlich belegt.\n"
            . "2. KEINE HEIL- ODER GESUNDHEITSVERSPRECHEN: Verwende nicht die Begriffe Heilung, heilen, Linderung, Therapie, Krankheit(en), Schmerzen, Selbstheilung, Immunsystem, Stoffwechsel oder aehnliche medizinische Aussagen und versprich keine Wirkung auf den Koerper. "
            . "Kommen solche Aussagen im Transkript vor, lasse sie weg oder formuliere sie neutral als persoenliche Erfahrung zu Bewusstsein, Wahrnehmung oder innerer Ruhe. Bei Energie-Essenzen oder Kursen nie Wirkungen versprechen, nur zum Interesse einladen.\n"
            . "3. SACHLICHER, RUHIGER TON: Keine reisserischen Woerter wie 'schockierend', 'enthuellt', 'unglaublich', 'geheime Wahrheit(en)' und keine Floskeln. Erfinde keine Fakten, Namen, Zahlen oder Zitate, die nicht im Transkript stehen.\n"
            . "4. STRUKTUR DES ARTIKELS (in dieser Reihenfolge): (a) Einleitungsabsatz in <p>, der das FOCUS_KEYWORD im ersten Satz enthaelt; "
            . "(b) <h2>Das Wichtigste in Kuerze</h2> gefolgt von einer <ul> mit 3 bis 4 <li>-Kernaussagen aus dem Video; "
            . "(c) der Hauptteil mit passenden <h2>/<h3>-Zwischenueberschriften (mindestens eine davon enthaelt das FOCUS_KEYWORD); "
            . "(d) <h2>Haeufige Fragen zum Thema</h2> mit genau 3 Fragen, jeweils als <h3>Frage?</h3> und darunter ein <p> mit einer kurzen Antwort, die sich NUR auf den Inhalt des Videos stuetzt; "
            . "(e) ein kurzer Schlussabsatz in <p> mit Hinweis auf weiterfuehrende Angebote (die Links unten). Das FOCUS_KEYWORD wird dabei insgesamt weiterhin nur 4 bis 6 Mal verwendet.\n"
            . "5. LAENGE UND ECHTHEIT: Mindestens 600 Woerter. Formuliere eigenstaendig statt das Transkript nachzuerzaehlen und wiederhole nicht dieselben Saetze oder Ueberschriftenmuster. Gib dem Artikel einen klaren, individuellen Fokus auf genau dieses eine Video.\n";

        $prompt = "Du bekommst das Transkript eines YouTube-Videos mit dem Titel \"{$title}\".\n\n"
            . "Erstelle daraus SEO-optimierten Blog-Content fuer Rank Math SEO. Antworte GENAU in diesem Format, "
            . "ohne zusaetzlichen Text, Erklaerungen oder Markdown-Codebloecke davor, dazwischen oder danach:\n\n"
            . "FOCUS_KEYWORD: (ein SEO-Fokus-Keyword, 2-4 Woerter, Sprache '{$lang}'. Waehle es so, dass es natuerlich und wortwoertlich mehrfach im Artikeltext vorkommen kann - keine sehr spezielle/lange Wortkombination, die man im Fliesstext nie so schreiben wuerde)\n"
            . "SEO_TITLE: (SEO-Titel, maximal 60 Zeichen. MUSS das FOCUS_KEYWORD WORTWOERTLICH (exakt derselbe Wortlaut, nicht umformuliert oder synonym ersetzt) enthalten, moeglichst am Anfang des Titels. "
            . "Der Titel beschreibt das konkrete Thema genau dieses Videos sachlich und individuell. VERBOTEN sind Jahreszahlen (z.B. 2024, 2025, 2026), reisserische Woerter wie 'schockierend', 'enthuellt', 'unglaublich', 'Geheimnis', 'geheime Wahrheiten' sowie Titelschablonen der Form 'N geheime/ueberraschende ...'. "
            . "Eine Zahl oder ein Power-Word ist nur erlaubt, wenn es sich ganz natuerlich aus dem Inhalt des Videos ergibt, z.B. eine echte Anzahl von Schritten oder Techniken.)\n"
            . "SEO_DESCRIPTION: (Meta-Description, 120-155 Zeichen, klickfreundlich und sachlich. MUSS das FOCUS_KEYWORD WORTWOERTLICH (exakt derselbe Wortlaut) enthalten)\n"
            . "ARTICLE_HTML_START\n"
            . "(Der vollstaendige Blogartikel als HTML - Absaetze in <p>, Zwischenueberschriften in <h2>/<h3> - ca. 600-1000 Woerter, Aufbau gemaess den Pflicht-Regeln unten. "
            . "Kein Wort-fuer-Wort-Abschreiben des Transkripts und keine reine Zusammenfassung, sondern ein eigenstaendig geschriebener, "
            . "gut lesbarer Artikel in eigenen Worten. WICHTIG fuer SEO: Das FOCUS_KEYWORD muss WORTWOERTLICH (exakt derselbe Wortlaut wie oben, keine Synonyme oder Umformulierungen) an mindestens diesen Stellen vorkommen: "
            . "(1) im allerersten Satz des Artikels, (2) in mindestens einer Zwischenueberschrift (H2 oder H3). "
            . "Verwende das FOCUS_KEYWORD im GESAMTEN Artikel INSGESAMT NUR 4 bis 6 Mal (nicht mehr!) - bei ca. 700 Woertern ergibt das eine gesunde Keyword-Dichte von rund 1%. "
            . "Eine hoehere Wiederholung wird von Suchmaschinen als Keyword-Ueberladung abgewertet und schadet dem Ranking, also lieber zu wenig als zu oft.)\n"
            . "ARTICLE_HTML_END"
            . $rules_text
            . $links_text
            . "\n\nTRANSKRIPT:\n{$transcript}";

        $response = wp_remote_post('https://api.anthropic.com/v1/messages', [
            'timeout' => 90,
            'headers' => [
                'x-api-key'         => $settings['claude_api_key'],
                'anthropic-version' => '2023-06-01',
                'content-type'      => 'application/json',
            ],
            'body' => wp_json_encode([
                'model'      => 'claude-sonnet-5',
                'max_tokens' => 6000,
                'messages'   => [['role' => 'user', 'content' => $prompt]],
            ]),
        ]);

        if (is_wp_error($response)) {
            $this->last_api_error = 'Verbindung zur Claude-API fehlgeschlagen: ' . $response->get_error_message();
            return false;
        }

        $http_code = wp_remote_retrieve_response_code($response);
        $body = json_decode(wp_remote_retrieve_body($response), true);

        if ($http_code !== 200) {
            $msg = $body['error']['message'] ?? wp_remote_retrieve_body($response);
            $this->last_api_error = "Claude-API antwortete mit HTTP {$http_code}: {$msg}";
            return false;
        }

        $text = false;
        foreach (($body['content'] ?? []) as $block) {
            if (($block['type'] ?? '') === 'text') {
                $text = $block['text'];
                break;
            }
        }
        if (!$text) {
            $raw = wp_remote_retrieve_body($response);
            $this->last_api_error = 'Claude-API lieferte HTTP 200, aber keinen Text-Inhalt. Rohe Antwort (erste 400 Zeichen): ' . substr($raw, 0, 400);
            return false;
        }

        // Marker-Format parsen statt JSON - robuster, da article_html rohes HTML mit
        // Zeilenumbruechen/Anfuehrungszeichen enthaelt, was in strengem JSON leicht bricht.
        $data = [];

        if (preg_match('/FOCUS_KEYWORD:\s*(.+)/', $text, $m)) $data['focus_keyword'] = trim($m[1]);
        if (preg_match('/SEO_TITLE:\s*(.+)/', $text, $m)) $data['seo_title'] = trim($m[1]);
        if (preg_match('/SEO_DESCRIPTION:\s*(.+)/', $text, $m)) $data['seo_description'] = trim($m[1]);
        if (preg_match('/ARTICLE_HTML_START(.*?)ARTICLE_HTML_END/s', $text, $m)) $data['article_html'] = trim($m[1]);

        if (empty($data['article_html'])) {
            $this->last_api_error = 'Antwort der Claude-API enthielt kein ARTICLE_HTML_START/END-Feld. Anfang der Antwort: ' . substr($text, 0, 300);
            return false;
        }

        // Sicherheitsnetz: Jahreszahlen im SEO-Titel entfernen, falls das Modell trotz Verbot eine einbaut
        // (Jahreszahlen veralten schnell und wirken bei vielen Artikeln wie eine Schablone).
        if (!empty($data['seo_title'])) {
            $clean = preg_replace('/\s*[\(\[]?\b20[0-9]{2}\b[\)\]]?/u', '', $data['seo_title']);
            $clean = trim(preg_replace('/\s{2,}/u', ' ', $clean), " \t\n\r\0\x0B-|:,");
            if ($clean !== '' && mb_strlen($clean) >= 15) {
                $data['seo_title'] = $clean;
            }
        }

        // Weiche Konsistenzpruefung: taucht das Keyword wirklich wortwoertlich in Titel/Text auf?
        // Blockiert nichts (Beitrag wird trotzdem angelegt), vermerkt es aber im Log fuer die Kontrolle.
        $data['keyword_warning'] = '';
        if (!empty($data['focus_keyword'])) {
            $kw = mb_strtolower($data['focus_keyword']);
            $checks = [
                'Titel'       => mb_strtolower($data['seo_title'] ?? ''),
                'Beschreibung' => mb_strtolower($data['seo_description'] ?? ''),
                'Artikeltext' => mb_strtolower($data['article_html']),
            ];
            $missing = [];
            foreach ($checks as $label => $haystack) {
                if (strpos($haystack, $kw) === false) $missing[] = $label;
            }
            if (!empty($missing)) {
                $data['keyword_warning'] = 'Achtung: Fokus-Keyword "' . $data['focus_keyword'] . '" fehlt wortwoertlich in: ' . implode(', ', $missing) . '.';
            }
        }

        return $data;
    }

    // Wird von PHP beim Skriptende aufgerufen - auch bei Timeout oder abgebrochener Verbindung.
    // So landet die eigentliche Fehlerursache im Log, selbst wenn der Browser die Antwort nie bekommt.
    public function handle_fatal_shutdown() {
        $error = error_get_last();
        if ($error && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
            $log = "FEHLER: Der Durchlauf wurde vom Server abgebrochen: {$error['message']} (Zeile {$error['line']} in {$error['file']}). "
                 . "Das ist meistens ein Zeitlimit (max_execution_time) auf dem Server.\n";
            update_option('ytab_last_run', ['time' => current_time('mysql'), 'log' => $log]);
        }
    }

    private function extract_video_id($url) {
        if (preg_match('/(?:v=|\/shorts\/|youtu\.be\/)([A-Za-z0-9_-]{11})/', $url, $m)) {
            return $m[1];
        }
        return false;
    }

    // Qualitaets-Schranke: zu kurze Artikel werden nie automatisch veroeffentlicht, sondern bleiben Entwurf.
    private function build_video_box($video_id, $video_title, $short_description) {
        return '[matrixxer_youtube id="' . preg_replace('/[^A-Za-z0-9_-]/', '', (string) $video_id) . '"]';
    }

    // Holt Titel, Beschreibung, Datum, Dauer und Thumbnail eines Videos (30 Tage zwischengespeichert).
    // Nutzt den bereits eingetragenen YouTube-API-Key aus den Plugin-Einstellungen.
    private function get_video_meta_cached($video_id) {
        $cache_key = 'ytab_vmeta_' . $video_id;
        $meta = get_transient($cache_key);
        if ($meta !== false) {
            return $meta;
        }
        $meta = [];

        $settings = $this->get_settings();
        if (!empty($settings['youtube_api_key'])) {
            $url = add_query_arg([
                'part' => 'snippet,contentDetails',
                'id'   => $video_id,
                'key'  => $settings['youtube_api_key'],
            ], 'https://www.googleapis.com/youtube/v3/videos');
            $response = wp_remote_get($url, ['timeout' => 10]);
            if (!is_wp_error($response)) {
                $body = json_decode(wp_remote_retrieve_body($response), true);
                $item = $body['items'][0] ?? null;
                if ($item && !empty($item['snippet'])) {
                    $sn = $item['snippet'];
                    $meta = [
                        'title'       => $sn['title'] ?? '',
                        'description' => wp_trim_words(wp_strip_all_tags($sn['description'] ?? ''), 50, '...'),
                        'uploaded'    => $sn['publishedAt'] ?? '',
                        'duration'    => $item['contentDetails']['duration'] ?? '',
                        'thumb'       => $sn['thumbnails']['high']['url'] ?? ($sn['thumbnails']['medium']['url'] ?? ''),
                    ];
                }
            }
        }
        set_transient($cache_key, $meta, $meta ? 30 * DAY_IN_SECONDS : 15 * MINUTE_IN_SECONDS);
        return $meta;
    }

    // Shortcode [matrixxer_youtube id="VIDEO_ID"]: Vorschaubild mit Play-Button, das Video (youtube-nocookie)
    // wird erst beim Klick geladen. Dazu wird ein VideoObject-Schema fuer Google ausgegeben.
    public function shortcode_youtube($atts) {
        static $assets_printed = false;

        $atts = shortcode_atts(['id' => '', 'title' => ''], $atts);
        $id = preg_replace('/[^A-Za-z0-9_-]/', '', $atts['id']);
        if (!$id) {
            return '';
        }

        $meta  = $this->get_video_meta_cached($id);
        $title = $atts['title'] ? $atts['title'] : (!empty($meta['title']) ? $meta['title'] : 'Matrixxer Video');
        $thumb = !empty($meta['thumb']) ? $meta['thumb'] : 'https://i.ytimg.com/vi/' . $id . '/hqdefault.jpg';

        ob_start();
        ?>
        <div class="ytab-yt" data-video-id="<?php echo esc_attr($id); ?>">
            <button type="button" class="ytab-yt-poster" aria-label="<?php echo esc_attr('Video abspielen: ' . $title); ?>">
                <img src="<?php echo esc_url($thumb); ?>" alt="<?php echo esc_attr($title); ?>" loading="lazy">
                <span class="ytab-yt-play">&#9654;</span>
            </button>
        </div>
        <?php
        if (!empty($meta['uploaded'])) {
            $schema = [
                '@context'     => 'https://schema.org',
                '@type'        => 'VideoObject',
                'name'         => $title,
                'description'  => !empty($meta['description']) ? $meta['description'] : $title,
                'thumbnailUrl' => [$thumb],
                'uploadDate'   => $meta['uploaded'],
                'embedUrl'     => 'https://www.youtube.com/embed/' . $id,
                'contentUrl'   => 'https://www.youtube.com/watch?v=' . $id,
            ];
            if (!empty($meta['duration'])) {
                $schema['duration'] = $meta['duration'];
            }
            echo '<script type="application/ld+json">' . wp_json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . '</script>';
        }

        if (!$assets_printed) {
            $assets_printed = true;
            ?>
            <style>
                .ytab-yt{position:relative;width:100%;aspect-ratio:16/9;margin:0 0 20px;background:#000;border-radius:10px;overflow:hidden}
                .ytab-yt-poster{position:absolute;inset:0;width:100%;height:100%;padding:0;margin:0;border:0;cursor:pointer;background:#000}
                .ytab-yt-poster img{width:100%;height:100%;display:block;object-fit:cover}
                .ytab-yt-play{position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);width:64px;height:64px;background:rgba(0,0,0,.6);border-radius:50%;color:#fff;display:flex;align-items:center;justify-content:center;font-size:22px}
                .ytab-yt iframe{position:absolute;inset:0;width:100%;height:100%;border:0}
            </style>
            <script>
            document.addEventListener('click', function(e){
                var btn = e.target.closest('.ytab-yt-poster');
                if(!btn) return;
                var wrap = btn.parentNode;
                var f = document.createElement('iframe');
                f.src = 'https://www.youtube-nocookie.com/embed/' + wrap.getAttribute('data-video-id') + '?autoplay=1&rel=0';
                f.allow = 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share';
                f.allowFullscreen = true;
                f.title = 'YouTube-Player';
                wrap.innerHTML = '';
                wrap.appendChild(f);
            });
            </script>
            <?php
        }
        return ob_get_clean();
    }

    // Ersetzt in bestehenden, vom Plugin erstellten Artikeln die alte graue Video-Box durch den Shortcode.
    private function upgrade_old_video_boxes() {
        $posts = get_posts([
            'post_type'   => 'post',
            'post_status' => ['publish', 'draft', 'pending', 'future', 'private'],
            'numberposts' => -1,
            'meta_key'    => 'ytab_video_id',
        ]);
        $done = 0;
        $skipped = 0;
        foreach ($posts as $p) {
            $vid = get_post_meta($p->ID, 'ytab_video_id', true);
            if (!$vid || strpos($p->post_content, '[matrixxer_youtube') !== false) {
                $skipped++;
                continue;
            }
            $new = preg_replace(
                '/^\s*<div\b[^>]*>(?:(?!<\/div>).)*Video auf YouTube ansehen(?:(?!<\/div>).)*<\/div>/s',
                '[matrixxer_youtube id="' . preg_replace('/[^A-Za-z0-9_-]/', '', $vid) . '"]',
                $p->post_content,
                1,
                $count
            );
            if ($count && $new !== null) {
                wp_update_post(['ID' => $p->ID, 'post_content' => wp_slash($new)]);
                $done++;
            } else {
                $skipped++;
            }
        }
        return "Fertig: {$done} Artikel umgestellt, {$skipped} uebersprungen (bereits umgestellt oder alte Box nicht gefunden).";
    }


    private function category_defs() {
        return [
            'Matrix verlassen'            => 'Wie wir die Matrix, die Simulation, NPCs, Glitches und Reinkarnationszyklen verstehen - und was es aus unserer Sicht bedeutet, sich davon zu loesen. Unser Weltbild und unsere Erfahrungen.',
            'UFOs & Aliens'               => 'UFOs, ausserirdische Intelligenz und Begegnungen mit anderen Wesen - Themen, Theorien und unsere Sicht darauf.',
            'Geheimnisse der Erde'        => 'Verlorene Zivilisationen, Mythen, Kraftorte und Vortexe wie Sedona oder der Untersberg - Mysterien der Erde, Reiseberichte und Eindruecke der Matrixxer.',
            'Spirituelle Dissoziation'    => 'Dissoziative und ausserkoerperliche Zustaende aus spiritueller Sicht - Erfahrungen und Einordnungen von Nicki und Jonathan (keine medizinischen Aussagen).',
            'Astralreisen'                => 'Astralreisen, Ausserkoerpererfahrungen, Schlafparalyse und Vibrationen: Erfahrungen und Techniken der Matrixxer.',
            'Luzides Träumen'             => 'Luzides Traeumen, Traumarbeit und Klartraeume: Erfahrungen und Techniken der Matrixxer.',
            'Flux & Channeling'           => 'Kontakt zu Flux, Channeling, Hellsehen und Kommunikation mit der geistigen Welt - Erfahrungen von Nicki und Jonathan.',
            'Erwachen & Bewusstsein'      => 'Spirituelles Erwachen, Ego, Chakren, Zirbeldruese, Bewusstseinserweiterung und Realitaet erschaffen - praktische Impulse und Erfahrungen. Auffangkategorie fuer allgemeine Bewusstseinsthemen.',
        ];
    }

    private function ensure_category_term($name) {
        $defs = $this->category_defs();
        $term = get_term_by('name', $name, 'category');
        if (!$term) {
            // Auch die ASCII-Schreibweise erkennen
            $alt = str_replace('ä', 'ae', $name);
            $term = get_term_by('name', $alt, 'category');
        }
        if ($term) return (int) $term->term_id;
        $res = wp_insert_term($name, 'category', ['description' => $defs[$name] ?? '']);
        return is_wp_error($res) ? 0 : (int) $res['term_id'];
    }

    // Fragt Claude nach Kategorie + Schlagwoertern. Gibt Array oder String (Fehler) zurueck.
    private function classify_post_via_claude($title, $content) {
        $settings = $this->get_settings();
        if (empty($settings['claude_api_key'])) return 'Kein Claude-API-Key.';
        $names = array_keys($this->category_defs());
        $existing = get_terms(['taxonomy' => 'post_tag', 'orderby' => 'count', 'order' => 'DESC', 'number' => 60, 'hide_empty' => true]);
        $existing_names = (!is_wp_error($existing) && $existing) ? implode(', ', wp_list_pluck($existing, 'name')) : '';
        $text = mb_substr(trim(wp_strip_all_tags(strip_shortcodes($content))), 0, 3000);

        $prompt = "Ordne diesen Blogartikel genau EINER Kategorie zu und vergib 2 bis 3 Schlagwoerter.\n\n"
            . "KATEGORIEN (exakt einen dieser Namen waehlen):\n- " . implode("\n- ", $names) . "\n\n"
            . "REGELN: Waehle die Kategorie, in der das HAUPTTHEMA des Artikels liegt. 'Erwachen & Bewusstsein' ist nur fuer allgemeine Themen (z.B. Ego, Chakren, Zirbeldruese, Bewusstseinserweiterung), die zu keiner spezifischeren Kategorie passen. Kraftorte, Mythen und verlorene Zivilisationen gehoeren zu 'Geheimnisse der Erde'.\n\n"
            . "SCHLAGWOERTER: kurz (1-3 Woerter), deutsch, konkret (z.B. Ortsname, Technik, Begriff). Bevorzuge bereits vorhandene Schlagwoerter, wenn sie passen: {$existing_names}\n\n"
            . "ANTWORTE EXAKT so, sonst nichts:\nCATEGORY: <Kategoriename>\nTAGS: <Tag1>, <Tag2>, <Tag3>\n\n"
            . "TITEL: {$title}\n\nTEXT (Auszug):\n{$text}";

        $response = wp_remote_post('https://api.anthropic.com/v1/messages', [
            'timeout' => 60,
            'headers' => [
                'x-api-key'         => $settings['claude_api_key'],
                'anthropic-version' => '2023-06-01',
                'content-type'      => 'application/json',
            ],
            'body' => wp_json_encode([
                'model'      => 'claude-sonnet-5',
                'max_tokens' => 200,
                'messages'   => [['role' => 'user', 'content' => $prompt]],
            ]),
        ]);
        if (is_wp_error($response)) return 'Verbindung fehlgeschlagen: ' . $response->get_error_message();
        $code = wp_remote_retrieve_response_code($response);
        $body = json_decode(wp_remote_retrieve_body($response), true);
        if ($code !== 200) return "Claude-API HTTP {$code}: " . ($body['error']['message'] ?? '');
        $out = '';
        foreach (($body['content'] ?? []) as $block) {
            if (($block['type'] ?? '') === 'text') { $out = $block['text']; break; }
        }
        if (!preg_match('/CATEGORY:\s*(.+)/', $out, $m)) return 'Antwort ohne CATEGORY.';
        $cat = trim($m[1], " \t\n\r\0\x0B\"'");
        $match = '';
        foreach ($names as $n) {
            if (mb_strtolower($n) === mb_strtolower($cat)) { $match = $n; break; }
        }
        if ($match === '') return 'Unbekannte Kategorie: ' . $cat;
        $tags = [];
        if (preg_match('/TAGS:\s*(.+)/', $out, $t)) {
            foreach (explode(',', $t[1]) as $tg) {
                $tg = trim($tg, " \t\n\r\0\x0B\"'#");
                if ($tg !== '' && mb_strlen($tg) <= 40) $tags[] = $tg;
            }
        }
        return ['category' => $match, 'tags' => array_slice(array_unique($tags), 0, 3)];
    }

    private function apply_category($post_id, $category, $tags) {
        $term_id = $this->ensure_category_term($category);
        if ($term_id) {
            // Ersetzt alle bisherigen Kategorien (auch "Matrixxer YouTube Blog") durch die Themenkategorie.
            wp_set_post_terms($post_id, [$term_id], 'category', false);
        }
        if ($tags) {
            wp_set_post_terms($post_id, $tags, 'post_tag', true);
        }
    }

    // Fuer NEUE Artikel: direkt beim Erstellen einsortieren (Fehler werden ignoriert, der Artikel bleibt dann wie er ist).
    private function auto_categorize($post_id) {
        try {
            $p = get_post($post_id);
            if (!$p) return;
            update_post_meta($post_id, 'ytab_title_v2', 'neu'); // neue Titel sind schon sachlich
            $res = $this->classify_post_via_claude($p->post_title, $p->post_content);
            if (is_array($res)) {
                $this->apply_category($post_id, $res['category'], $res['tags']);
                update_post_meta($post_id, 'ytab_cat_done', '1');
            }
        } catch (\Throwable $e) {
            // bewusst ignoriert
        }
    }

    private function count_uncategorized_plugin_posts() {
        $q = new WP_Query([
            'post_type'      => 'post',
            'post_status'    => ['publish', 'draft', 'pending', 'future', 'private'],
            'posts_per_page' => 1,
            'fields'         => 'ids',
            'meta_query'     => [
                'relation' => 'AND',
                ['key' => 'ytab_video_id', 'compare' => 'EXISTS'],
                ['key' => 'ytab_cat_done', 'compare' => 'NOT EXISTS'],
            ],
        ]);
        return (int) $q->found_posts;
    }

    // Schritt 1: Vorschlaege fuer N Artikel erzeugen (noch nichts aendern).
    private function propose_categories($limit) {
        $props = get_option('ytab_cat_proposals', []);
        if (!is_array($props)) $props = [];
        $posts = get_posts([
            'post_type'   => 'post',
            'post_status' => ['publish', 'draft', 'pending', 'future', 'private'],
            'numberposts' => 400,
            'orderby'     => 'ID',
            'order'       => 'ASC',
            'meta_query'  => [
                'relation' => 'AND',
                ['key' => 'ytab_video_id', 'compare' => 'EXISTS'],
                ['key' => 'ytab_cat_done', 'compare' => 'NOT EXISTS'],
            ],
        ]);
        $log = [];
        $done = 0;
        foreach ($posts as $p) {
            if (isset($props[$p->ID])) continue;
            if ($done >= max(1, min(15, intval($limit)))) break;
            $res = $this->classify_post_via_claude($p->post_title, $p->post_content);
            if (is_string($res)) {
                $log[] = "#{$p->ID} UEBERSPRUNGEN: {$res}";
                continue;
            }
            $props[$p->ID] = $res;
            $done++;
        }
        update_option('ytab_cat_proposals', $props, false);
        $log[] = "{$done} Vorschlaege erzeugt. Insgesamt vorgeschlagen: " . count($props) . ", noch ohne Vorschlag: " . max(0, $this->count_uncategorized_plugin_posts() - count($props));
        return implode("\n", $log);
    }

    // Pillar-Seite: Entwurf aus den Artikeln einer Kategorie. Gibt Array (Erfolg) oder String (Fehler) zurueck.
    private function create_pillar_draft($category_name, $course_url) {
        $settings = $this->get_settings();
        if (empty($settings['claude_api_key'])) return 'Kein Claude-API-Key in den Einstellungen.';
        $defs = $this->category_defs();
        if (!isset($defs[$category_name])) return 'Unbekannte Kategorie.';
        $term = get_term_by('name', $category_name, 'category');
        if (!$term) return 'Die Kategorie "' . $category_name . '" existiert noch nicht in WordPress.';
        $posts = get_posts([
            'post_type' => 'post', 'post_status' => ['publish', 'future'], 'numberposts' => 60,
            'orderby' => 'date', 'order' => 'DESC', 'category' => $term->term_id,
        ]);
        if (count($posts) < 3) return 'In dieser Kategorie gibt es erst ' . count($posts) . ' veroeffentlichte Artikel. Fuer eine Pillar-Seite bitte mindestens 3 (besser 8 oder mehr).';

        $allowed = [];
        $list = '';
        foreach ($posts as $i => $p) {
            $url = get_permalink($p);
            $allowed[$url] = true;
            $desc = get_post_meta($p->ID, 'rank_math_description', true);
            if (!$desc) {
                $txt = trim(preg_replace('/\s+/', ' ', wp_strip_all_tags(strip_shortcodes($p->post_content))));
                $desc = mb_substr($txt, 0, 350);
            }
            $list .= ($i + 1) . ". TITEL: {$p->post_title}\n   URL: {$url}\n   INHALT: " . mb_substr($desc, 0, 350) . "\n";
        }
        global $wpdb;
        $used = $wpdb->get_col("SELECT DISTINCT meta_value FROM {$wpdb->postmeta} WHERE meta_key = 'rank_math_focus_keyword' AND meta_value <> '' LIMIT 300");
        $used_txt = $used ? implode(', ', array_slice($used, 0, 150)) : '-';
        $cat_url = get_category_link($term->term_id);
        $course_hint = $course_url ? "Am Ende einen kurzen Absatz mit Link zum passenden Kurs: {$course_url}" : "Keinen Kurs-Link einbauen.";

        $prompt = "Du schreibst fuer die Matrixxer Academy (Nicki und Jonathan) eine ausfuehrliche Themen-Hauptseite (Pillar-Seite) zum Thema: {$category_name}.\n"
            . "Themenbeschreibung: {$defs[$category_name]}\n\n"
            . "QUELLE: Unten stehen die bereits veroeffentlichten Artikel zu diesem Thema (Titel, URL, Kurzinhalt). Schreibe NUR auf Basis dieser Angaben. Erfinde keine Erlebnisse, Zahlen, Studien, Zitate oder Aussagen dazu. Wenn etwas nicht aus den Angaben hervorgeht, lass es weg.\n\n"
            . "REGELN:\n"
            . "- Sprache: Deutsch, persoenlich, wir-Form (Nicki und Jonathan), klar und gut lesbar, kurze Absaetze.\n"
            . "- Umfang etwa 1200 bis 1800 Woerter.\n"
            . "- Aufbau: Einleitung (2-3 Absaetze, was das Thema ist und worum es hier geht), danach 4 bis 7 Abschnitte mit <h2>, in die du die Artikel thematisch sinnvoll gruppierst. In jedem Abschnitt 1-3 Absaetze, die auf passende Artikel verweisen.\n"
            . "- Verlinke jeden Artikel hoechstens einmal im Fliesstext, mit natuerlichem, beschreibendem Ankertext (nicht 'hier klicken'). Verwende ausschliesslich die oben angegebenen URLs. Nicht jeder Artikel muss vorkommen, waehle die wichtigsten (mindestens die Haelfte).\n"
            . "- Am Ende ein Abschnitt <h2>Alle Artikel zu diesem Thema</h2> mit Link auf die Kategorie-Seite: {$cat_url}\n"
            . "- {$course_hint}\n"
            . "- KEINE Gesundheits-, Heil- oder Wirkversprechen, keine Garantien, keine medizinischen Aussagen. Formuliere als Erfahrung/Sichtweise ('in unserer Erfahrung', 'wir erleben').\n"
            . "- Kein <h1> (der Seitentitel wird vom Theme gesetzt). Nur HTML-Tags p, h2, h3, ul, li, a, strong, em.\n"
            . "- Kein Fazit mit leeren Werbefloskeln.\n"
            . "- SEO: Waehle ein Haupt-Keyword (1-3 Woerter), das das ganze Thema abdeckt und NICHT in dieser Liste bereits vergebener Keywords vorkommt: {$used_txt}. Der erste Satz der Einleitung muss mit dem Keyword beginnen oder es gleich zu Beginn enthalten. Verwende das Keyword (oder eine nahe Variante) zusaetzlich in mindestens zwei Ueberschriften (h2/h3) und insgesamt etwa 6 bis 10 Mal natuerlich im Text verteilt. Mindestens 1300 Woerter. Schreibe den Text IMMER vollstaendig bis zum Schlussabschnitt (letzte Ueberschrift 'Alle Artikel zu diesem Thema' mit Link) - kein Abbrechen mitten im Text.\n\n"
            . "ANTWORTE EXAKT in diesem Format, sonst nichts:\nSEITENTITEL: <max 60 Zeichen, mit Hauptkeyword>\nKEYWORD: <Hauptkeyword>\nBESCHREIBUNG: <Meta-Beschreibung, max 155 Zeichen>\nHTML:\n<der Seiteninhalt>\n\n"
            . "ARTIKEL:\n{$list}";

        $response = wp_remote_post('https://api.anthropic.com/v1/messages', [
            'timeout' => 200,
            'headers' => [
                'x-api-key' => $settings['claude_api_key'],
                'anthropic-version' => '2023-06-01',
                'content-type' => 'application/json',
            ],
            'body' => wp_json_encode([
                'model' => 'claude-sonnet-5',
                'max_tokens' => 16000,
                'messages' => [['role' => 'user', 'content' => $prompt]],
            ]),
        ]);
        if (is_wp_error($response)) return 'Verbindung zur Claude-API fehlgeschlagen: ' . $response->get_error_message();
        $code = wp_remote_retrieve_response_code($response);
        $body = json_decode(wp_remote_retrieve_body($response), true);
        if ($code !== 200) return "Claude-API HTTP {$code}: " . ($body['error']['message'] ?? '');
        $cut_off = (($body['stop_reason'] ?? '') === 'max_tokens');
        $out = '';
        foreach (($body['content'] ?? []) as $block) {
            if (($block['type'] ?? '') === 'text') { $out = $block['text']; break; }
        }
        if (!preg_match('/SEITENTITEL:\s*(.+)/', $out, $mt) || !preg_match('/HTML:\s*(.+)$/s', $out, $mh)) return 'Antwort in unerwartetem Format. Bitte noch einmal versuchen.';
        $title = trim($mt[1]);
        $keyword = preg_match('/KEYWORD:\s*(.+)/', $out, $mk) ? trim($mk[1]) : '';
        $desc = preg_match('/BESCHREIBUNG:\s*(.+)/', $out, $md) ? trim($md[1]) : '';
        $html = wp_kses_post(trim($mh[1]));
        $html = preg_replace('#</?h1[^>]*>#i', '', $html);

        // Nur erlaubte Links behalten (Artikel, Kategorie, Kurs); alle anderen Links werden zu normalem Text.
        $allowed[$cat_url] = true;
        if ($course_url) $allowed[$course_url] = true;
        $removed = 0;
        $html = preg_replace_callback('#<a\s[^>]*href=["\']([^"\']+)["\'][^>]*>(.*?)</a>#is', function ($m) use ($allowed, &$removed) {
            if (isset($allowed[$m[1]]) || isset($allowed[trailingslashit($m[1])]) || isset($allowed[untrailingslashit($m[1])])) return $m[0];
            $removed++;
            return $m[2];
        }, $html);
        $count = preg_match_all('#<a\s[^>]*href=["\']([^"\']+)["\']#i', $html, $mm);

        // Bild: Titelbild eines Artikels der Kategorie nach dem ersten Absatz einsetzen (Alt-Text mit Keyword).
        $thumb_id = 0;
        foreach ($posts as $p) { $t = get_post_thumbnail_id($p->ID); if ($t) { $thumb_id = (int) $t; break; } }
        $img_html = '';
        if ($thumb_id) {
            $alt = ($keyword ? $keyword . ': ' : '') . 'Ueberblick zum Thema ' . $category_name;
            $img = wp_get_attachment_image($thumb_id, 'large', false, ['alt' => $alt, 'loading' => 'lazy']);
            if ($img) $img_html = '<figure class="wp-block-image">' . $img . '</figure>';
        }
        if ($img_html) {
            $pos = stripos($html, '</p>');
            $html = $pos !== false ? substr($html, 0, $pos + 4) . "\n" . $img_html . substr($html, $pos + 4) : $img_html . $html;
        }

        // Pillar-Seiten sind Beitraege in der Kategorie "Matrix Wissen" (nicht in der Quellkategorie, damit sie nicht in sich selbst verlinkt werden)
        $mw = term_exists('Matrix Wissen', 'category');
        if (!$mw) $mw = wp_insert_term('Matrix Wissen', 'category', ['slug' => 'matrix-wissen']);
        $mw_id = is_wp_error($mw) ? 0 : (int) (is_array($mw) ? $mw['term_id'] : $mw);
        $id = wp_insert_post([
            'post_type' => 'post', 'post_status' => 'draft',
            'post_title' => $title, 'post_content' => $html,
            'post_category' => $mw_id ? [$mw_id] : [],
        ]);
        if (!$id || is_wp_error($id)) return 'Beitrag konnte nicht angelegt werden.';
        update_post_meta($id, 'ytab_pillar_cat', $category_name);
        if ($thumb_id) set_post_thumbnail($id, $thumb_id);
        if ($keyword) update_post_meta($id, 'rank_math_focus_keyword', sanitize_text_field($keyword));
        update_post_meta($id, 'rank_math_title', sanitize_text_field($title));
        if ($desc) update_post_meta($id, 'rank_math_description', sanitize_textarea_field($desc));
        $note = $removed ? $removed . ' Link(s) mit unbekannter Adresse wurden entfernt.' : '';
        if ($cut_off) $note .= ' ACHTUNG: Der Text wurde von der KI abgebrochen und ist vermutlich unvollstaendig (Ende fehlt). Bitte nochmal erzeugen.';
        if (!preg_match('#Alle Artikel zu diesem Thema#u', $html)) $note .= ' HINWEIS: Der Schlussabschnitt "Alle Artikel zu diesem Thema" fehlt - der Text ist vermutlich nicht vollstaendig.';
        if ($keyword && in_array(mb_strtolower($keyword), array_map('mb_strtolower', $used), true)) {
            $note .= ' ACHTUNG: Das Fokus-Keyword "' . $keyword . '" wird schon von einem anderen Beitrag verwendet. Bitte in Rank Math eine Variante waehlen (z. B. mit "Ueberblick" oder "Guide"), damit sich Seite und Artikel nicht gegenseitig Konkurrenz machen.';
        }
        return ['id' => $id, 'title' => $title, 'count' => $count, 'note' => $note];
    }

    // Schritt 2: alle Vorschlaege uebernehmen.
    private function apply_category_proposals() {
        $props = get_option('ytab_cat_proposals', []);
        if (!is_array($props) || !$props) return 'Keine Vorschlaege vorhanden.';
        $n = 0;
        foreach ($props as $id => $r) {
            if (!get_post($id)) continue;
            $this->apply_category($id, $r['category'], $r['tags']);
            update_post_meta($id, 'ytab_cat_done', '1');
            $n++;
        }
        delete_option('ytab_cat_proposals');
        return "{$n} Artikel einsortiert.";
    }


    // ------------------------------------------------------------------
    // Gesundheitsaussagen: nur die betroffenen Satzteile minimal anpassen (Rest bleibt unveraendert)
    // ------------------------------------------------------------------

    private function get_video_title($video_id, $api_key) {
        $url = "https://www.googleapis.com/youtube/v3/videos?part=snippet,contentDetails&id={$video_id}&key={$api_key}";
        $response = wp_remote_get($url, ['timeout' => 30]);
        if (is_wp_error($response)) return false;
        $body = json_decode(wp_remote_retrieve_body($response), true);
        $item = $body['items'][0] ?? null;
        if (!$item) return false;
        return [
            'title'            => $item['snippet']['title'] ?? false,
            'duration_seconds' => $this->parse_iso8601_duration($item['contentDetails']['duration'] ?? ''),
        ];
    }

    // Verarbeitet genau EIN Video anhand einer eingefuegten URL - kein Kanal-Scan, kein Tageslimit,

    // ------------------------------------------------------------------
    // Neue Videos finden (nur Videos der letzten Tage, nur der Kanal-Upload-Liste)
    // ------------------------------------------------------------------

    // Videos in "Playlists zum Ignorieren" (6 Stunden zwischengespeichert). Gibt [ids, Fehlertext] zurueck.
    private function excluded_video_ids($api_key) {
        $s = $this->get_settings();
        $pids = $this->parse_playlist_ids($s['exclude_playlists']);
        if (!$pids) return [[], ''];
        $c = get_transient('mxyb_exc');
        if (is_array($c)) return [$c, ''];
        $ids = [];
        foreach ($pids as $pid) {
            $r = $this->fetch_playlist_video_ids($pid, $api_key);
            if (!$r['ok']) return [[], "Ignorieren-Playlist {$pid} nicht ladbar: " . $r['error']];
            foreach ($r['ids'] as $v) $ids[$v] = true;
        }
        set_transient('mxyb_exc', $ids, 6 * HOUR_IN_SECONDS);
        return [$ids, ''];
    }

    // Liefert die noch nicht verarbeiteten, passenden neuen Videos (neueste zuerst).
    private function recent_candidates($s, &$log) {
        $key = $s['youtube_api_key'];
        $pl = $this->get_uploads_playlist_id($s['channel_id'], $key);
        if (!$pl) { $log .= "Fehler: Uploads-Playlist konnte nicht ermittelt werden. " . $this->last_playlist_error . "\n"; return []; }
        $resp = wp_remote_get("https://www.googleapis.com/youtube/v3/playlistItems?part=snippet&maxResults=15&playlistId={$pl}&key={$key}", ['timeout' => 30]);
        if (is_wp_error($resp)) { $log .= "Fehler: Video-Liste konnte nicht geladen werden: " . $resp->get_error_message() . "\n"; return []; }
        $body = json_decode(wp_remote_retrieve_body($resp), true);
        if (!empty($body['error'])) { $log .= "Fehler: YouTube-API: " . ($body['error']['message'] ?? 'unbekannt') . "\n"; return []; }
        $videos = [];
        foreach (($body['items'] ?? []) as $it) {
            $vid = $it['snippet']['resourceId']['videoId'] ?? '';
            if ($vid) $videos[$vid] = ['id' => $vid, 'title' => $it['snippet']['title'] ?? '', 'published' => $it['snippet']['publishedAt'] ?? ''];
        }
        $log .= count($videos) . " letzte Uploads gefunden.\n";
        if (!$videos) return [];

        $dr = wp_remote_get("https://www.googleapis.com/youtube/v3/videos?part=contentDetails&id=" . implode(',', array_keys($videos)) . "&key={$key}", ['timeout' => 30]);
        $dur = [];
        if (!is_wp_error($dr)) {
            $db = json_decode(wp_remote_retrieve_body($dr), true);
            foreach (($db['items'] ?? []) as $it) $dur[$it['id']] = $this->parse_iso8601_duration($it['contentDetails']['duration'] ?? '');
        }

        $min     = $this->min_video_seconds();
        $words   = array_filter(array_map('trim', explode(',', (string) $s['title_exclude'])), 'strlen');
        $limit   = time() - max(1, intval($s['new_days'])) * DAY_IN_SECONDS;
        $posted  = $this->get_posted_video_ids();
        $failed  = $this->get_failed_map();
        $out = [];
        foreach ($videos as $v) {
            $t = $v['title'];
            $ts = strtotime($v['published']);
            if (!$ts || $ts < $limit) continue;
            if (isset($posted[$v['id']])) continue;
            if (!isset($dur[$v['id']]) || $dur[$v['id']] === null) { $log .= "Übersprungen (keine Laufzeit, evtl. noch nicht veröffentlicht): {$t}\n"; continue; }
            if ($dur[$v['id']] <= $min) { $log .= "Übersprungen (zu kurz, {$dur[$v['id']]} s): {$t}\n"; continue; }
            $hit = false;
            foreach ($words as $w) { if (mb_stripos($t, $w) !== false) { $hit = true; break; } }
            if ($hit) { $log .= "Übersprungen (Titelwort-Filter): {$t}\n"; continue; }
            if (isset($failed[$v['id']])) { $log .= "Pausiert nach Fehler (später neuer Versuch): {$t}\n"; continue; }
            $out[] = $v;
        }
        if ($out) {
            list($exc, $err) = $this->excluded_video_ids($key);
            if ($err) { $log .= "STOPP: {$err}. Es wird nichts verarbeitet, damit keine ausgeschlossenen Videos zu Artikeln werden.\n"; return []; }
            $keep = [];
            foreach ($out as $v) {
                if (isset($exc[$v['id']])) { $log .= "Übersprungen (nur in einer Ignorieren-Playlist): {$v['title']}\n"; continue; }
                $keep[] = $v;
            }
            $out = $keep;
        }
        return $out;
    }

    // ------------------------------------------------------------------
    // Beitrag aus einem Video erstellen (deutscher Entwurf) und englische Fassung anstossen
    // ------------------------------------------------------------------

    private function enqueue_translation($post_id, &$log) {
        if (!class_exists('MX_Translator')) {
            $log .= "  -> EN: Das Modul EN-Übersetzer ist ausgeschaltet, deshalb gibt es keinen englischen Entwurf.\n";
            return;
        }
        $ids = get_option('mxtr_queue_ids');
        if (!is_array($ids)) $ids = [];
        update_option('mxtr_qs_' . (int) $post_id, ['st' => 'wait', 'i' => 0, 'total' => 0, 'attempts' => 0, 'msg' => ''], false);
        if (!in_array($post_id, $ids, true)) $ids[] = $post_id;
        update_option('mxtr_queue_ids', array_values($ids), false);
        delete_option('mxtr_paused');
        if (!wp_next_scheduled('mxtr_cron_tick')) wp_schedule_event(time() + 20, 'mxtr_minute', 'mxtr_cron_tick');
        if (function_exists('spawn_cron') && !(function_exists('wp_doing_cron') && wp_doing_cron())) spawn_cron();
        $log .= "  -> EN: In die Warteschlange des EN-Übersetzers gelegt. Der englische Entwurf erscheint in wenigen Minuten.\n";
    }

    // Gibt die Beitrags-ID zurueck, bei Fehler 0 (Grund steht im Log).
    private function create_post_from_video($video_id, $title, &$log) {
        $settings = $this->get_settings();
        $log .= "Verarbeite: {$title} ({$video_id})\n";

        $transcript = $this->get_transcript($video_id, $settings['language']);
        if (!$transcript) {
            $log .= "  -> Kein Transkript verfügbar. " . $this->transcript_error_text() . "\n";
            if (!$this->quota_hit) $this->mark_failed($video_id, $this->perm_fail);
            return 0;
        }
        $log .= "  -> Transkript geladen (" . strlen($transcript) . " Zeichen).\n";

        $seo = $this->generate_seo_article($title, $transcript, $settings['language'], $this->get_internal_link_candidates());
        if (!$seo) {
            $log .= "  -> Artikel-Generierung fehlgeschlagen. " . $this->last_api_error . "\n";
            $this->mark_failed($video_id, false);
            return 0;
        }

        $embed      = $this->build_video_box($video_id, $title, $seo['seo_description'] ?? '');
        $post_title = !empty($seo['seo_title']) ? $seo['seo_title'] : $title;
        $post_slug  = !empty($seo['focus_keyword']) ? sanitize_title($seo['focus_keyword']) : sanitize_title($post_title);

        $post_id = wp_insert_post([
            'post_title'   => $post_title,
            'post_name'    => $post_slug,
            'post_content' => $embed . "\n\n" . wp_kses_post($seo['article_html']),
            'post_status'  => 'draft',
            'post_type'    => 'post',
            'post_author'  => $this->author_id(),
        ]);
        if (!$post_id || is_wp_error($post_id)) {
            $log .= "  -> Fehler beim Erstellen des Beitrags.\n";
            return 0;
        }
        update_post_meta($post_id, 'ytab_video_id', $video_id);
        update_post_meta($post_id, 'mxyb_neu', '1');
        $this->auto_categorize($post_id);
        if (!empty($seo['focus_keyword']))    update_post_meta($post_id, 'rank_math_focus_keyword', sanitize_text_field($seo['focus_keyword']));
        if (!empty($seo['seo_title']))        update_post_meta($post_id, 'rank_math_title', sanitize_text_field($seo['seo_title']));
        if (!empty($seo['seo_description']))  update_post_meta($post_id, 'rank_math_description', sanitize_textarea_field($seo['seo_description']));
        $this->set_featured_image_from_youtube($post_id, $video_id, $seo['focus_keyword'] ?? $title);

        $log .= "  -> Deutscher Entwurf erstellt (ID {$post_id}, Keyword: " . ($seo['focus_keyword'] ?? '-') . ").\n";
        if (!empty($seo['keyword_warning'])) $log .= "  " . $seo['keyword_warning'] . "\n";
        $this->enqueue_translation($post_id, $log);
        return (int) $post_id;
    }

    // Taeglicher Lauf (Cron oder Knopf "Jetzt prüfen")
    public function daily_check() {
        ignore_user_abort(true);
        @set_time_limit(300);
        register_shutdown_function([$this, 'handle_fatal_shutdown']);
        $s = $this->get_settings();
        $log = '';
        if (!$s['channel_id'] || !$s['youtube_api_key'] || !$s['claude_api_key']) {
            $log = "Fehler: Bitte Channel-ID und beide API-Keys unter Einstellungen > YouTube Auto Blogger eintragen.\n";
        } else {
            $cands = $this->recent_candidates($s, $log);
            if (!$cands) {
                $log .= "Kein neues Video zu verarbeiten.\n";
            } else {
                $made = 0;
                foreach ($cands as $v) {
                    if ($made >= 2) { $log .= "Weitere Videos kommen beim nächsten Lauf.\n"; break; }
                    if ($this->create_post_from_video($v['id'], $v['title'], $log)) $made++;
                }
                $log .= "Fertig. {$made} neue(r) Beitrag/Beiträge erstellt.\n";
            }
        }
        update_option('ytab_last_run', ['time' => current_time('mysql'), 'log' => $log]);
        return $log;
    }

    // Einzelnes Video von Hand (URL)
    public function process_single_video($url) {
        ignore_user_abort(true);
        @set_time_limit(300);
        register_shutdown_function([$this, 'handle_fatal_shutdown']);
        $settings = $this->get_settings();
        $log = '';
        if (!$settings['youtube_api_key'] || !$settings['claude_api_key']) {
            $log = "Fehler: Bitte YouTube-API-Key und Claude-API-Key unter Einstellungen > YouTube Auto Blogger eintragen.\n";
        } elseif (!($video_id = $this->extract_video_id($url))) {
            $log = "Fehler: Konnte keine Video-ID aus der URL lesen. Bitte eine normale YouTube-Video-URL einfügen (z.B. https://www.youtube.com/watch?v=...).\n";
        } elseif (isset($this->get_posted_video_ids()[$video_id])) {
            $log = "Dieses Video wurde bereits als Beitrag angelegt (Video-ID {$video_id}).\n";
        } else {
            $info = $this->get_video_title($video_id, $settings['youtube_api_key']);
            if (!$info || !$info['title']) {
                $log = "Fehler: Video-Titel konnte nicht von YouTube geladen werden (Video-ID oder YouTube-API-Key prüfen).\n";
            } else {
                $this->create_post_from_video($video_id, $info['title'], $log);
            }
        }
        update_option('ytab_last_run', ['time' => current_time('mysql'), 'log' => $log]);
        return $log;
    }
}

new YT_Auto_Blogger();

} // class_exists
