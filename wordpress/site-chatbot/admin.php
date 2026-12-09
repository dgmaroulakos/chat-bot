<?php
defined('ABSPATH') || exit;

add_action('admin_menu', function () {
    add_menu_page('Site Chatbot', 'Site Chatbot', 'manage_options', 'usc-chatbot', 'usc_dashboard', 'dashicons-format-chat');
});

function usc_parse_questions($input) {
    $questions = [];
    foreach (preg_split('/\R/u', $input) ?: [] as $line) {
        $question = wp_html_excerpt(sanitize_text_field($line), 120);
        if ($question !== '' && !in_array($question, $questions, true)) {
            $questions[] = $question;
        }
        if (count($questions) === 8) {
            break;
        }
    }
    return $questions;
}

add_action('admin_post_usc_manage', function () {
    if (!current_user_can('manage_options')) {
        wp_die('Η πρόσβαση περιορίζεται στους διαχειριστές.', '', ['response' => 403]);
    }
    check_admin_referer('usc_manage');
    $operation = usc_input('operation');
    $tab = 'settings';
    if ($operation === 'settings') {
        $topics = isset($_POST['topics']) && is_array($_POST['topics']) ? wp_unslash($_POST['topics']) : [];
        $topics = array_values(array_intersect(array_keys(usc_site_categories()), array_map('absint', array_filter($topics, 'is_string'))));
        $launcher = [];
        foreach (usc_launcher_choices() as $key => $choices) {
            $value = usc_input($key);
            $launcher[$key] = isset($choices[$value]) ? $value : array_key_first($choices);
        }
        update_option('usc_settings', $launcher + [
            'analytics' => (int) (usc_input('analytics') === '1'),
            'history' => (int) (usc_input('history') === '1'),
            'callback' => (int) (usc_input('callback') === '1'),
            'topics' => $topics,
            'questions' => usc_parse_questions(usc_input('questions')),
            'name' => sanitize_text_field(usc_input('name')),
            'logo' => esc_url_raw(usc_input('logo'), ['https', 'http']),
            'color' => sanitize_hex_color(usc_input('color')) ?: '#000f9f',
            'launcher_text' => wp_html_excerpt(sanitize_text_field(usc_input('launcher_text')), 60) ?: 'Τι ψάχνεις;',
            'launcher_background' => sanitize_hex_color(usc_input('launcher_background')) ?: '',
            'launcher_foreground' => sanitize_hex_color(usc_input('launcher_foreground')) ?: '',
            'contact' => esc_url_raw(usc_input('contact'), ['https', 'http']),
            'contact_phone' => sanitize_text_field(usc_input('contact_phone')),
            'contact_email' => sanitize_email(usc_input('contact_email')),
            'contact_address' => sanitize_text_field(usc_input('contact_address')),
            'contact_hours' => sanitize_text_field(usc_input('contact_hours')),
            'phone_mode' => usc_input('phone_mode') === 'international' ? 'international' : 'gr',
        ]);
    } elseif ($operation === 'index') {
        usc_index_site();
    } elseif ($operation === 'handle') {
        global $wpdb;
        $wpdb->update(usc_table(), ['handled' => 1], ['id' => absint(usc_input('id')), 'kind' => 'callback']);
        $tab = 'callbacks';
    } else {
        wp_die('Άγνωστη ενέργεια.', '', ['response' => 400]);
    }
    wp_safe_redirect(admin_url('admin.php?page=usc-chatbot&tab=' . $tab));
    exit;
});

function usc_form($operation) {
    echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
    wp_nonce_field('usc_manage');
    echo '<input type="hidden" name="action" value="usc_manage">';
    echo '<input type="hidden" name="operation" value="' . esc_attr($operation) . '">';
}

function usc_dashboard() {
    if (!current_user_can('manage_options')) {
        return;
    }
    $tabs = ['settings'=>'Ρυθμίσεις', 'analytics'=>'Στατιστικά', 'history'=>'Συνομιλίες', 'callbacks'=>'Επανακλήσεις'];
    $tab = isset($_GET['tab']) && is_string($_GET['tab']) ? sanitize_key($_GET['tab']) : 'settings';
    if (!isset($tabs[$tab])) {
        $tab = 'settings';
    }
    echo '<div class="wrap"><h1>Site Chatbot</h1><nav class="nav-tab-wrapper" aria-label="Διαχείριση chatbot">';
    foreach ($tabs as $id => $label) {
        $class = $tab === $id ? 'nav-tab nav-tab-active' : 'nav-tab';
        printf('<a class="%s" href="%s">%s</a>', esc_attr($class),
            esc_url(admin_url('admin.php?page=usc-chatbot&tab=' . $id)), esc_html($label));
    }
    echo '</nav>';
    if ($tab === 'settings') {
        usc_render_settings();
    } elseif ($tab === 'analytics') {
        usc_render_analytics();
    } else {
        usc_render_events($tab);
    }
    echo '</div>';
}

function usc_render_settings() {
    $settings = usc_settings();
    echo '<h2>Λειτουργίες</h2>';
    usc_form('settings');
    $labels = [
        'analytics' => 'Καταγραφή ανοιγμάτων και επιλογών κατηγορίας',
        'history' => 'Αποθήκευση συνομιλιών μόνο όταν συμφωνεί ο επισκέπτης',
        'callback' => 'Εμφάνιση φόρμας επανάκλησης',
    ];
    foreach ($labels as $key => $label) {
        printf('<p><label><input type="checkbox" name="%s" value="1" %s> %s</label></p>',
            esc_attr($key), checked($settings[$key], 1, false), esc_html($label));
    }
    foreach (['name' => 'Όνομα βοηθού', 'logo' => 'URL λογοτύπου (προαιρετικό)', 'color' => 'Χρώμα κουμπιών'] as $key => $label) {
        printf('<p><label>%s <input class="regular-text" name="%s" value="%s"></label></p>',
            esc_html($label), esc_attr($key), esc_attr($settings[$key]));
    }
    echo '<fieldset><legend><strong>Σταθερό κουμπί συνομιλίας</strong></legend>';
    printf('<p><label>Κείμενο κουμπιού <input class="regular-text" name="launcher_text" maxlength="60" value="%s"></label></p>',
        esc_attr($settings['launcher_text']));
    foreach (['launcher_background' => 'Χρώμα φόντου', 'launcher_foreground' => 'Χρώμα κειμένου και εικονιδίου'] as $key => $label) {
        printf('<p><label>%s <input class="regular-text" name="%s" placeholder="#000f9f" value="%s"></label></p>',
            esc_html($label), esc_attr($key), esc_attr($settings[$key]));
    }
    echo '<p class="description">Κενό φόντου: χρήση του βασικού χρώματος. Κενό κειμένου: αυτόματη αντίθεση.</p>';
    $launcher_labels = ['launcher_icon' => 'Εικονίδιο', 'launcher_position' => 'Θέση', 'launcher_effect' => 'Εφέ στο πέρασμα του δείκτη'];
    foreach (usc_launcher_choices() as $key => $choices) {
        printf('<p><label>%s <select name="%s">', esc_html($launcher_labels[$key]), esc_attr($key));
        foreach ($choices as $value => $label) {
            printf('<option value="%s" %s>%s</option>', esc_attr($value), selected($settings[$key], $value, false), esc_html($label));
        }
        echo '</select></label></p>';
    }
    echo '</fieldset>';
    echo '<fieldset><legend><strong>Στοιχεία επικοινωνίας</strong></legend>';
    $contact_fields = [
        'contact_phone' => ['Τηλέφωνο', 'tel'],
        'contact_email' => ['Email', 'email'],
        'contact_address' => ['Διεύθυνση', 'text'],
        'contact_hours' => ['Ωράριο', 'text'],
        'contact' => ['Σύνδεσμος σελίδας επικοινωνίας', 'text'],
    ];
    foreach ($contact_fields as $key => [$label, $type]) {
        printf('<p><label>%s <input class="regular-text" type="%s" name="%s" value="%s"></label></p>',
            esc_html($label), esc_attr($type), esc_attr($key), esc_attr($settings[$key]));
    }
    echo '<p class="description">Συμπλήρωσε μόνο όσα θέλεις να φαίνονται στο chat. Για διεθνές τηλέφωνο, χρησιμοποίησε + και κωδικό χώρας.</p></fieldset>';
    printf('<p><label>Μορφή τηλεφώνου <select name="phone_mode"><option value="gr" %s>Ελληνική</option><option value="international" %s>Διεθνής (+κωδικός χώρας)</option></select></label></p>',
        selected($settings['phone_mode'], 'gr', false), selected($settings['phone_mode'], 'international', false));
    echo '<fieldset><legend><strong>Κατηγορίες WordPress στην έναρξη</strong></legend>';
    foreach (usc_site_categories() as $key => $category) {
        printf('<p><label><input type="checkbox" name="topics[]" value="%d" %s> %s</label></p>',
            $key, checked(in_array($key, $settings['topics'], true), true, false), esc_html($category['text']));
    }
    echo '<p class="description">Διάλεξε τις κατηγορίες που θέλεις να φαίνονται στο chat. Αν μείνουν κενές, ο επισκέπτης μπορεί να γράψει την ερώτησή του.</p></fieldset>';
    echo '<p><label for="usc-questions"><strong>Έτοιμες ερωτήσεις</strong></label></p>';
    printf('<textarea id="usc-questions" name="questions" class="large-text" rows="5" aria-describedby="usc-questions-help">%s</textarea>',
        esc_textarea(implode("\n", $settings['questions'])));
    echo '<p class="description" id="usc-questions-help">Μία ερώτηση ανά γραμμή, έως 8 ερωτήσεις και 120 χαρακτήρες ανά ερώτηση. Κενό πεδίο: απόκρυψη επιλογών.</p>';
    submit_button('Αποθήκευση ρυθμίσεων');
    echo '</form><h2>Σάρωση περιεχομένου</h2>';
    echo '<p>Ευρετηριάζει έως 200 δημοσιευμένες εγγραφές του WordPress. Εκτέλεσέ την ξανά μετά από αλλαγές στο περιεχόμενο.</p>';
    $index = get_option('usc_index', []);
    if (!empty($index['updated'])) {
        printf('<p>Τελευταία σάρωση: %s UTC · %d αποτελέσματα%s</p>', esc_html($index['updated']),
            count($index['entries']), $index['limited'] ? ' · Το ευρετήριο έφτασε το όριο των 200.' : '');
    }
    usc_form('index');
    submit_button('Σάρωση ιστοτόπου', 'secondary');
    echo '</form><p>Τα στοιχεία συνομιλιών, επανάκλησης και στατιστικών διατηρούνται για 30 ημέρες. Η διαγραφή εκτελείται από το WP-Cron.</p>';
}

function usc_render_analytics() {
    global $wpdb;
    $table = usc_table();
    $rows = $wpdb->get_results($wpdb->prepare(
        "SELECT kind, CASE WHEN kind = 'topic' THEN payload ELSE '' END AS category, COUNT(*) AS total FROM $table
         WHERE created >= %s AND kind IN ('open','topic','callback')
         GROUP BY kind,category ORDER BY total DESC", usc_cutoff()
    ));
    echo '<h2>Τελευταίες 30 ημέρες</h2>';
    echo '<p>Τα ανοίγματα μετρούν φορτώσεις του chat ανά επίσκεψη στη σελίδα. Οι επιλογές θέματος προέρχονται από τα κουμπιά του chat.</p>';
    echo '<table class="widefat striped"><thead><tr><th>Γεγονός</th><th>Σύνολο</th></tr></thead><tbody>';
    $categories = usc_site_categories(array_map('intval', array_column(array_filter($rows, function ($row) {
        return $row->kind === 'topic';
    }), 'category')));
    foreach ($rows as $row) {
        $label = ['open' => 'Ανοίγματα', 'callback' => 'Αιτήματα επανάκλησης'][$row->kind]
            ?? ('Επιλογή: ' . ($categories[(int) $row->category]['text'] ?? $row->category));
        printf('<tr><td>%s</td><td>%d</td></tr>', esc_html($label), (int) $row->total);
    }
    if (!$rows) {
        echo '<tr><td colspan="2">Δεν υπάρχουν ακόμη καταγραφές.</td></tr>';
    }
    echo '</tbody></table>';
}

function usc_render_events($tab) {
    global $wpdb;
    $table = usc_table();
    $kind = $tab === 'history' ? 'turn' : 'callback';
    $page = max(1, min(100000, isset($_GET['pnum']) ? absint($_GET['pnum']) : 1));
    $session = $kind === 'turn' && isset($_GET['session']) && is_string($_GET['session']) ? sanitize_text_field(wp_unslash($_GET['session'])) : '';
    $url = admin_url('admin.php?page=usc-chatbot&tab=' . $tab);
    if ($kind === 'turn' && $session === '') {
        $rows = $wpdb->get_results($wpdb->prepare(
            "SELECT session, MAX(created) AS latest, COUNT(*) AS total FROM $table
             WHERE kind = 'turn' AND created >= %s GROUP BY session ORDER BY latest DESC, session ASC LIMIT 51 OFFSET %d",
            usc_cutoff(), ($page - 1) * 50
        ));
        echo '<h2>Συνομιλίες με συγκατάθεση</h2><table class="widefat striped"><tbody>';
        foreach (array_slice($rows, 0, 50) as $row) {
            printf('<tr><td><a href="%s">%s UTC</a></td><td>%d καταγραφές</td></tr>',
                esc_url(add_query_arg('session', $row->session, $url)), esc_html($row->latest), (int) $row->total);
        }
    } else {
        if ($kind === 'turn') {
            $rows = $wpdb->get_results($wpdb->prepare(
                "SELECT * FROM $table WHERE kind = 'turn' AND session = %s AND created >= %s ORDER BY id ASC LIMIT 51 OFFSET %d",
                $session, usc_cutoff(), ($page - 1) * 50
            ));
            printf('<h2>Μηνύματα συνομιλίας</h2><p><a href="%s">Όλες οι συνομιλίες</a></p>', esc_url($url));
            $url = add_query_arg('session', $session, $url);
        } else {
            $rows = $wpdb->get_results($wpdb->prepare(
                "SELECT * FROM $table WHERE kind = 'callback' AND created >= %s ORDER BY handled ASC, id DESC LIMIT 51 OFFSET %d",
                usc_cutoff(), ($page - 1) * 50
            ));
            echo '<h2>Αιτήματα επανάκλησης</h2>';
        }
        echo '<table class="widefat striped"><tbody>';
        foreach (array_slice($rows, 0, 50) as $row) {
            printf('<tr><td>%s UTC</td><td>', esc_html($row->created));
            if ($kind === 'turn') {
                $turn = json_decode($row->payload, true) ?: [];
                printf('<strong>Επισκέπτης</strong><p>%s</p><strong>Βοηθός</strong><p>%s</p>',
                    esc_html($turn[0] ?? ''), nl2br(esc_html($turn[1] ?? '')));
            } else {
                printf('<a href="%s">%s</a>', esc_attr('tel:' . $row->payload), esc_html($row->payload));
            }
            echo '</td>';
            if ($kind === 'callback') {
                echo '<td>';
                if ($row->handled) {
                    echo 'Ολοκληρώθηκε';
                } else {
                    usc_form('handle');
                    printf('<input type="hidden" name="id" value="%d">', (int) $row->id);
                    submit_button('Σήμανση ως ολοκληρωμένο', 'secondary', 'submit', false);
                    echo '</form>';
                }
                echo '</td>';
            }
            echo '</tr>';
        }
    }
    if (!$rows) {
        echo '<tr><td colspan="3">Δεν υπάρχουν καταγραφές.</td></tr>';
    }
    echo '</tbody></table><p>';
    if ($page > 1) {
        printf('<a class="button" href="%s">Προηγούμενη</a> ', esc_url(add_query_arg('pnum', $page - 1, $url)));
    }
    if (count($rows) > 50) {
        printf('<a class="button" href="%s">Επόμενη</a>', esc_url(add_query_arg('pnum', $page + 1, $url)));
    }
    echo '</p>';
}
