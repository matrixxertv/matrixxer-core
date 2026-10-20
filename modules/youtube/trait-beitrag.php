<?php
if (!defined('ABSPATH')) exit;

trait Mxyb_Beitrag {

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

        $woerter = max(1, str_word_count(wp_strip_all_tags($transcript)));
        $min_woerter = max(800, (int) round($woerter * 0.7));

        $rules_text = "\n\nPFLICHT-REGELN FUER DEN ARTIKEL:\n"
            . "1. Du schreibst als Nicki und Jonathan (wir/uns). Der Artikel soll klingen wie wir im Video, nur lesbar gemacht: gesprochene Sprache glätten, Fülllaute und Wiederholungen streichen, ALLE Aussagen und Beispiele behalten.\n"
            . "2. VOLLSTAENDIGKEIT: Das ist kein Kurzbeitrag und keine Zusammenfassung. Ein langes Video ergibt einen langen Artikel. Zielgroesse mindestens {$min_woerter} Woerter. Jeder Gedanke, jede Technik, jedes Beispiel, jede FLUX-Aussage und jede Meinung aus dem Transkript kommt vor. Nichts weglassen, nichts entschärfen, nichts „aus Sicherheitsgründen“ streichen. Keine Schulmeinung, keine Disclaimer, keine Warnschilder, die wir so nicht gesagt haben.\n"
            . "3. Erfinde keine Fakten, Namen, Zahlen, Zitate oder Erlebnisse, die nicht im Transkript stehen. Formuliere nah am Original, nicht als SEO-Aufsatz in anderen Worten, der den Inhalt ersetzt.\n"
            . "4. STRUKTUR: (a) kurzer Einstieg in <p> mit dem FOCUS_KEYWORD im ersten Satz; "
            . "(b) Hauptteil chronologisch bzw. nach den Themenbloecken des Videos, mit <h2>/<h3> (mindestens eine Ueberschrift enthaelt das FOCUS_KEYWORD); "
            . "(c) optional <h2>Haeufige Fragen zum Thema</h2> mit 3 Fragen aus dem Video als <h3> plus <p>; "
            . "(d) kurzer Schluss mit den Links unten. Kein Abschnitt „Das Wichtigste in Kuerze“, der den Rest ersetzt.\n"
            . "5. Das FOCUS_KEYWORD wortwoertlich im ersten Satz und in einer Zwischenueberschrift. Im langen Text darf es oefter vorkommen, aber nicht in jedem Absatz.\n";

        $prompt = "Du bekommst das vollstaendige Transkript unseres neuesten YouTube-Videos mit dem Titel \"{$title}\" ({$woerter} Woerter Transkript).\n\n"
            . "Schreib daraus EINEN vollstaendigen Blogartikel: so nah am Original wie moeglich, unzensiert, mit allen unseren Aussagen. "
            . "Antworte GENAU in diesem Format, ohne Text davor oder danach:\n\n"
            . "FOCUS_KEYWORD: (2-4 Woerter, Sprache '{$lang}', kommt natuerlich im Video vor)\n"
            . "SEO_TITLE: (maximal 60 Zeichen, FOCUS_KEYWORD wortwoertlich, moeglichst am Anfang. Keine Jahreszahl, kein 'schockierend/enthuellt')\n"
            . "SEO_DESCRIPTION: (120-155 Zeichen, FOCUS_KEYWORD wortwoertlich)\n"
            . "ARTICLE_HTML_START\n"
            . "(Vollstaendiger Artikel als HTML: <p>, <h2>, <h3>. Laenge richtet sich nach dem Video, mindestens {$min_woerter} Woerter. Nicht kuerzen.)\n"
            . "ARTICLE_HTML_END"
            . $rules_text
            . $links_text
            . "\n\nTRANSKRIPT:\n{$transcript}";

        $messages = [['role' => 'user', 'content' => $prompt]];
        $text = '';
        $stop = '';
        for ($round = 0; $round < 4; $round++) {
            $response = wp_remote_post('https://api.anthropic.com/v1/messages', [
                'timeout' => 240,
                'headers' => [
                    'x-api-key'         => $settings['claude_api_key'],
                    'anthropic-version' => '2023-06-01',
                    'content-type'      => 'application/json',
                ],
                'body' => wp_json_encode([
                    'model'      => 'claude-sonnet-5',
                    'max_tokens' => 16000,
                    'messages'   => $messages,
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
            $piece = '';
            foreach (($body['content'] ?? []) as $block) {
                if (($block['type'] ?? '') === 'text') { $piece = (string) $block['text']; break; }
            }
            if ($piece === '') {
                $raw = wp_remote_retrieve_body($response);
                $this->last_api_error = 'Claude-API lieferte HTTP 200, aber keinen Text-Inhalt. Rohe Antwort (erste 400 Zeichen): ' . substr($raw, 0, 400);
                return false;
            }
            $text .= $piece;
            $stop = (string) ($body['stop_reason'] ?? '');
            if ($stop !== 'max_tokens') { break; }
            $messages[] = ['role' => 'assistant', 'content' => $piece];
            $messages[] = ['role' => 'user', 'content' => 'Setze den Artikel genau dort fort, wo du aufgehoert hast. Keine Wiederholung, keine neuen Marker, einfach weiter im HTML bis ARTICLE_HTML_END.'];
        }

        // Marker-Format parsen statt JSON - robuster, da article_html rohes HTML mit
        // Zeilenumbruechen/Anfuehrungszeichen enthaelt, was in strengem JSON leicht bricht.
        $data = [];

        if (preg_match('/FOCUS_KEYWORD:\s*(.+)/', $text, $m)) $data['focus_keyword'] = trim($m[1]);
        if (preg_match('/SEO_TITLE:\s*(.+)/', $text, $m)) $data['seo_title'] = trim($m[1]);
        if (preg_match('/SEO_DESCRIPTION:\s*(.+)/', $text, $m)) $data['seo_description'] = trim($m[1]);
        if (preg_match('/ARTICLE_HTML_START(.*?)ARTICLE_HTML_END/s', $text, $m)) $data['article_html'] = trim($m[1]);
        elseif (preg_match('/ARTICLE_HTML_START(.*)$/s', $text, $m)) $data['article_html'] = trim($m[1]);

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
        update_post_meta($post_id, 'ytab_transcript', $transcript);
        update_post_meta($post_id, 'mxyb_neu', '1');
        if (function_exists('mxw_yt_einlesen')) {
            mxw_yt_einlesen($post_id, $post_title, get_permalink($post_id), $transcript);
            $log .= "  -> Transkript in den Wissens-Index gelegt.\n";
        }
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
            $log = "Fehler: Bitte Channel-ID und beide API-Keys unter YouTube-Beiträge → Keys & Verbindung eintragen.\n";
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
            $log = "Fehler: Bitte YouTube-API-Key und Claude-API-Key unter YouTube-Beiträge → Keys & Verbindung eintragen.\n";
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
