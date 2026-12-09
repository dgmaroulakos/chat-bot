<?php
defined('ABSPATH') || exit;

function usc_table() {
    global $wpdb;
    return $wpdb->prefix . 'usc_events';
}

function usc_activate() {
    global $wpdb;
    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    $table = usc_table();
    $charset = $wpdb->get_charset_collate();
    dbDelta("CREATE TABLE $table (
        id bigint unsigned NOT NULL AUTO_INCREMENT,
        kind varchar(16) NOT NULL,
        session char(36) NOT NULL DEFAULT '',
        payload text NOT NULL,
        created datetime NOT NULL,
        handled tinyint unsigned NOT NULL DEFAULT 0,
        PRIMARY KEY  (id),
        KEY kind_created (kind,created),
        KEY session (session)
    ) $charset;");
    if (!wp_next_scheduled('usc_cleanup')) {
        wp_schedule_event(time() + HOUR_IN_SECONDS, 'daily', 'usc_cleanup');
    }
}
register_activation_hook(__DIR__ . '/site-chatbot.php', 'usc_activate');
register_deactivation_hook(__DIR__ . '/site-chatbot.php', function () {
    wp_clear_scheduled_hook('usc_cleanup');
});

function usc_cutoff() {
    return gmdate('Y-m-d H:i:s', time() - 30 * DAY_IN_SECONDS);
}

add_action('usc_cleanup', function () {
    global $wpdb;
    $table = usc_table();
    $wpdb->query($wpdb->prepare("DELETE FROM $table WHERE created < %s", usc_cutoff()));
});

function usc_record($kind, $payload = '', $session = '') {
    global $wpdb;
    return $wpdb->insert(usc_table(), [
        'kind' => $kind,
        'session' => $session,
        'payload' => $payload,
        'created' => gmdate('Y-m-d H:i:s'),
    ]) !== false;
}

function usc_launcher_choices() {
    return [
        'launcher_icon' => ['none' => 'Χωρίς εικονίδιο', 'chat' => 'Συνομιλία', 'help' => 'Βοήθεια', 'message' => 'Μήνυμα'],
        'launcher_position' => ['right' => 'Κάτω δεξιά', 'left' => 'Κάτω αριστερά'],
        'launcher_effect' => ['none' => 'Χωρίς εφέ', 'lift' => 'Ανύψωση', 'pulse' => 'Παλλόμενο περίγραμμα'],
    ];
}

function usc_settings() {
    return wp_parse_args(get_option('usc_settings', []), [
        'analytics' => 1,
        'history' => 0,
        'callback' => 1,
        'topics' => [],
        'questions' => [],
        'name' => '',
        'logo' => '',
        'color' => '#000f9f',
        'launcher_text' => 'Τι ψάχνεις;',
        'launcher_background' => '',
        'launcher_foreground' => '',
        'launcher_icon' => 'none',
        'launcher_position' => 'right',
        'launcher_effect' => 'none',
        'contact' => '',
        'contact_phone' => '',
        'contact_email' => '',
        'contact_address' => '',
        'contact_hours' => '',
        'phone_mode' => 'gr',
    ]);
}

function usc_site_categories($ids = []) {
    $args = ['hide_empty' => false, 'number' => $ids ? 0 : 100];
    if ($ids) {
        $args['include'] = $ids;
        $args['orderby'] = 'include';
    }
    $categories = [];
    foreach (get_categories($args) as $category) {
        $categories[$category->term_id] = [
            'id' => (int) $category->term_id,
            'text' => $category->name,
        ];
    }
    return $categories;
}

function usc_index_site() {
    $query = new WP_Query([
        'post_type' => array_values(get_post_types(['public' => true])),
        'post_status' => 'publish',
        'has_password' => false,
        'posts_per_page' => 201,
        'no_found_rows' => true,
        'orderby' => 'ID',
        'order' => 'DESC',
    ]);
    $entries = [];
    foreach (array_slice($query->posts, 0, 200) as $post) {
        if (!is_post_publicly_viewable($post)) {
            continue;
        }
        $title = sanitize_text_field(get_the_title($post));
        $content = preg_replace('/<\/(?:p|div|h[1-6]|li)>|<br\s*\/?>/i', ' ', strip_shortcodes($post->post_content));
        $content = html_entity_decode(wp_strip_all_tags($content), ENT_QUOTES, 'UTF-8');
        $entries[] = [
            'id' => $post->ID,
            'title' => $title ?: 'Σελίδα',
            'excerpt' => wp_html_excerpt($content, 280, '…'),
            'terms' => array_values(array_unique(usc_words(wp_html_excerpt($content, 5000)))),
        ];
    }
    update_option('usc_index', [
        'entries' => $entries,
        'updated' => gmdate('Y-m-d H:i:s'),
        'limited' => count($query->posts) > 200,
    ], false);
}

function usc_words($text) {
    $text = preg_replace('/\p{M}+/u', '', $text) ?? $text;
    $words = preg_split('/[^\p{L}\p{N}]+/u', $text, -1, PREG_SPLIT_NO_EMPTY);
    $fold = [
        'Ά'=>'Α', 'ά'=>'α', 'Έ'=>'Ε', 'έ'=>'ε', 'Ή'=>'Η', 'ή'=>'η', 'Ί'=>'Ι', 'ί'=>'ι',
        'Ό'=>'Ο', 'ό'=>'ο', 'Ύ'=>'Υ', 'ύ'=>'υ', 'Ώ'=>'Ω', 'ώ'=>'ω', 'ς'=>'σ', 'Ϊ'=>'Ι', 'ϊ'=>'ι', 'ΐ'=>'ι', 'Ϋ'=>'Υ', 'ϋ'=>'υ', 'ΰ'=>'υ',
    ];
    $greek = array_combine(preg_split('//u', 'ΑΒΓΔΕΖΗΘΙΚΛΜΝΞΟΠΡΣΤΥΦΧΨΩ', -1, PREG_SPLIT_NO_EMPTY),
        preg_split('//u', 'αβγδεζηθικλμνξοπρστυφχψω', -1, PREG_SPLIT_NO_EMPTY));
    return array_values(array_filter(array_map(function ($word) use ($fold, $greek) {
        return strtolower(strtr(strtr($word, $fold), $greek));
    }, $words ?: []), function ($word) {
        return preg_match('/^.{3,}$/u', $word) && !in_array($word, ['και','για','στη','στην','απο','μου','μπορω','θελω','που','πωσ','ποιεσ','ειναι','εχετε','εχει'], true);
    }));
}

function usc_search($question, $category = 0) {
    $words = array_slice(array_values(array_unique(usc_words($question))), 0, 12);
    if (!$words && !$category) {
        return [];
    }
    $query = array_map('usc_query_variants', $words);
    // The semicolon key types a tonos when the Greek layout is active.
    preg_match_all('/[a-z]+(?:;[aehiovy][a-z]*)+/i', $question, $with_tonos);
    foreach (array_slice(array_unique($with_tonos[0]), 0, 12) as $typed) {
        $joined = usc_query_variants(strtolower(str_replace(';', '', $typed)));
        if ($joined['keyboard'] !== '') {
            $query[] = ['word' => '', 'keyboard' => $joined['keyboard'], 'greeklish' => []];
        }
    }
    $use_greeklish = (bool) array_filter(array_column($query, 'greeklish'));
    $index = get_option('usc_index', []);
    $ranked = [];
    foreach ($index['entries'] ?? [] as $entry) {
        $title_words = usc_words($entry['title']);
        $score = 4 * usc_match_score($query, $title_words, $use_greeklish) + usc_match_score($query, $entry['terms'], $use_greeklish);
        if ($score || $category) {
            $ranked[] = [$score, $entry];
        }
    }
    usort($ranked, function ($a, $b) { return $b[0] <=> $a[0]; });
    $results = [];
    foreach ($ranked as [, $entry]) {
        $post = get_post((int) $entry['id']);
        if (!$post || !is_post_publicly_viewable($post) || !empty($post->post_password)) {
            continue;
        }
        if ($category && !has_category($category, $post)) {
            continue;
        }
        $url = get_permalink($post);
        if (!$url) {
            continue;
        }
        $results[] = [
            'text' => $entry['title'],
            'href' => esc_url_raw($url, ['http', 'https']),
            'excerpt' => $entry['excerpt'],
        ];
        if (count($results) === 3) {
            break;
        }
    }
    return $results;
}
