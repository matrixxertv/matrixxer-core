<?php
/**
 * Matrixxer Core: Modul YouTube-Beiträge.
 * Die Klasse liegt in modules/youtube/ (Admin, Listen, Transkript, Frontend, Beitrag).
 */
if (!defined('ABSPATH')) exit;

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

require_once __DIR__ . '/youtube/trait-admin.php';
require_once __DIR__ . '/youtube/trait-listen.php';
require_once __DIR__ . '/youtube/trait-transkript.php';
require_once __DIR__ . '/youtube/trait-frontend.php';
require_once __DIR__ . '/youtube/trait-beitrag.php';

class YT_Auto_Blogger {
    use Mxyb_Admin, Mxyb_Listen, Mxyb_Transkript, Mxyb_Frontend, Mxyb_Beitrag;

    const OPTION_KEY    = 'ytab_settings';
    const DAILY_HOOK    = 'mxyb_daily_check';
    const OLD_CRON_HOOK = 'ytab_check_new_videos';

    private $last_playlist_error = '';
    private $last_transcript_error = '';
    private $official_error = '';
    private $last_oauth_error = '';
    private $run_started = 0;
    private $quota_hit = false;
    private $perm_fail = false;
    private $last_api_error = '';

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


}

new YT_Auto_Blogger();

} // class_exists
