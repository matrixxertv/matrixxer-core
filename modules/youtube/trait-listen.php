<?php
if (!defined('ABSPATH')) exit;

trait Mxyb_Listen {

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

}
