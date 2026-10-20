<?php
if (!defined('ABSPATH')) exit;

trait Mxyb_Frontend {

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

}
