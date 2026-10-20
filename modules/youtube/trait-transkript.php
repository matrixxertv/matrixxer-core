<?php
if (!defined('ABSPATH')) exit;

trait Mxyb_Transkript {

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
                $err .= ' (Die YouTube-Anmeldung ist abgelaufen oder wurde widerrufen. Bitte unter "Keys & Verbindung" die Verbindung trennen und neu anmelden.)';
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
            $t .= 'Keine YouTube-Anmeldung hinterlegt (Reiter "Keys & Verbindung"). | ';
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

}
