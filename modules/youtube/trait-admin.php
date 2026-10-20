<?php
if (!defined('ABSPATH')) exit;

trait Mxyb_Admin {

    public function add_pages() {
        $n = mxyb_open_count();
        add_menu_page('YouTube-Beiträge', 'YouTube-Beiträge' . ($n ? ' <span class="awaiting-mod">' . (int) $n . '</span>' : ''), 'manage_options', 'mxyb-admin', [$this, 'render_main'], 'dashicons-video-alt3', 26);
        add_submenu_page('mxyb-admin', 'Keys & Verbindung', 'Keys & Verbindung', 'manage_options', 'ytab-settings', [$this, 'render_settings_page']);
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
        $s = wp_parse_args(get_option(self::OPTION_KEY, []), $defaults);
        if ($s['youtube_api_key'] === '' && defined('MX_YOUTUBE_API_KEY') && MX_YOUTUBE_API_KEY) $s['youtube_api_key'] = MX_YOUTUBE_API_KEY;
        if ($s['claude_api_key'] === '' && defined('MX_CLAUDE_API_KEY') && MX_CLAUDE_API_KEY) $s['claude_api_key'] = MX_CLAUDE_API_KEY;
        return $s;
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
            echo '<div class="notice notice-error"><p>Es fehlen Angaben (Channel-ID oder API-Keys). Bitte unter <a href="' . esc_url(admin_url('admin.php?page=ytab-settings&tab=einstellungen')) . '">Keys &amp; Verbindung</a> eintragen.</p></div>';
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
        echo '<p><a class="button" href="' . esc_url(admin_url('admin.php?page=ytab-settings&tab=einstellungen')) . '">Keys &amp; Verbindung</a> <a class="button" href="' . esc_url(admin_url('admin.php?page=ytab-settings&tab=struktur')) . '">Kategorien &amp; Struktur</a></p>';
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
        $redirect_uri = admin_url('admin.php?page=ytab-settings');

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
        $ytab_base = admin_url('admin.php?page=ytab-settings');
        $ytab_uncat = $this->count_uncategorized_plugin_posts();
        $ytab_tabs = [
            'einstellungen' => ['Keys & Verbindung', 0],
            'struktur'      => ['Kategorien & Struktur', $ytab_uncat],
        ];
        ?>
        <div class="wrap">
            <h1>YouTube-Beiträge &ndash; Keys &amp; Verbindung</h1>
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

}
