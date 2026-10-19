<?php
/* Matrixxer Core – Modul: Einmalwerkzeug: Datum 11.10. */
if ( ! defined( 'ABSPATH' ) ) { exit; }
/**
 * Datumsänderung für veröffentlichte Beiträge vom 11.10.2026.
 * WPCode: PHP-Snippet, Überall ausführen.
 * Vorher ein Datenbank-Backup erstellen.
 */

add_action('admin_menu', function () {
    add_management_page(
        'Beiträge vom 11.10.2026',
        'Beiträge vom 11.10.2026',
        'manage_options',
        'mx-fix-oct11',
        'mx_fix_oct11_page'
    );
});

add_action('admin_post_mx_fix_oct11', function () {
    if (!current_user_can('manage_options')) {
        wp_die('Keine Berechtigung.');
    }

    check_admin_referer('mx_fix_oct11');

    $ids = isset($_POST['post_ids'])
        ? array_map('absint', (array) $_POST['post_ids'])
        : [];

    $ids = array_values(array_unique(array_filter($ids)));

    if (!$ids) {
        wp_die('Keine Beitrags-IDs übermittelt.');
    }

    $tz = wp_timezone();
    $end = new DateTime('yesterday 23:59:59', $tz);
    $start = (clone $end)->modify('-3 years');
    $start->setTime(0, 0, 0);

    $days = [];
    $cursor = clone $start;

    while ($cursor <= $end) {
        $days[] = $cursor->format('Y-m-d');
        $cursor->modify('+1 day');
    }

    if (count($ids) > count($days)) {
        wp_die('Nicht genügend unterschiedliche Tage.');
    }

    // IDs validieren: nur veröffentlichte Beiträge vom 11.10.2026.
    $valid = [];

    foreach ($ids as $id) {
        $p = get_post($id);

        if (
            $p &&
            $p->post_type === 'post' &&
            $p->post_status === 'publish' &&
            substr($p->post_date, 0, 10) === '2026-10-11'
        ) {
            $valid[] = $p;
        }
    }

    if (count($valid) !== count($ids)) {
        wp_die('Abbruch: Mindestens ein Beitrag ist nicht mehr gültig oder hat ein anderes Datum.');
    }

    shuffle($days);
    $days = array_slice($days, 0, count($valid));
    sort($days);

    $updated = 0;
    $errors = [];

    foreach ($valid as $i => $p) {
        $dt = new DateTime(
            $days[$i] . sprintf(
                ' %02d:%02d:%02d',
                random_int(8, 21),
                random_int(0, 59),
                random_int(0, 59)
            ),
            $tz
        );

        $local = $dt->format('Y-m-d H:i:s');
        $gmt = (clone $dt)
            ->setTimezone(new DateTimeZone('UTC'))
            ->format('Y-m-d H:i:s');

        $result = wp_update_post([
            'ID'                => $p->ID,
            'post_date'         => $local,
            'post_date_gmt'     => $gmt,
            'post_modified'     => $local,
            'post_modified_gmt' => $gmt,
        ], true);

        if (is_wp_error($result)) {
            $errors[] = $p->ID . ': ' . $result->get_error_message();
            continue;
        }

        clean_post_cache($p->ID);
        $saved = get_post($p->ID);

        if ($saved && $saved->post_date === $local) {
            $updated++;
        } else {
            $errors[] = $p->ID . ': gespeichertes Datum stimmt nicht überein';
        }
    }

    $message = sprintf(
        '%d von %d Beiträgen geändert. Fehler: %d.',
        $updated,
        count($valid),
        count($errors)
    );

    set_transient(
        'mx_fix_oct11_result_' . get_current_user_id(),
        $message . ($errors ? ' ' . implode(' | ', $errors) : ''),
        60
    );

    wp_safe_redirect(admin_url('tools.php?page=mx-fix-oct11&done=1'));
    exit;
});

function mx_fix_oct11_page() {
    if (!current_user_can('manage_options')) {
        wp_die('Keine Berechtigung.');
    }

    $posts = get_posts([
        'post_type' => 'post',
        'post_status' => 'publish',
        'numberposts' => -1,
        'date_query' => [[
            'after' => '2026-10-11 00:00:00',
            'before' => '2026-10-11 23:59:59',
            'inclusive' => true,
            'column' => 'post_date',
        ]],
        'orderby' => 'ID',
        'order' => 'ASC',
        'suppress_filters' => true,
    ]);

    echo '<div class="wrap"><h1>Beiträge vom 11.10.2026</h1>';

    if (isset($_GET['done'])) {
        $key = 'mx_fix_oct11_result_' . get_current_user_id();
        $message = get_transient($key);
        delete_transient($key);

        echo '<div class="notice notice-info"><p>'
            . esc_html($message ?: 'Keine Ergebnisdetails gefunden.')
            . '</p></div>';
    }

    echo '<p>Gefundene Beiträge: <strong>' . count($posts) . '</strong></p>';

    if (!$posts) {
        echo '</div>';
        return;
    }

    echo '<ul>';

    foreach ($posts as $p) {
        echo '<li>' . esc_html($p->post_date . ' — ' . $p->post_title) . '</li>';
    }

    echo '</ul>';

    echo '<form method="post" action="'
        . esc_url(admin_url('admin-post.php')) . '">';

    echo '<input type="hidden" name="action" value="mx_fix_oct11">';

    wp_nonce_field('mx_fix_oct11');

    foreach ($posts as $p) {
        echo '<input type="hidden" name="post_ids[]" value="'
            . (int) $p->ID . '">';
    }

    echo '<p><label><input type="checkbox" name="backup_confirm" value="1" required> '
        . 'Ich habe ein Datenbank-Backup erstellt.</label></p>';

    echo '<p><button type="submit" class="button button-primary" '
        . 'onclick="return confirm(\'Die Datumswerte werden geändert. Fortfahren?\')">'
        . 'Beiträge neu datieren</button></p>';

    echo '</form></div>';
}
