<?php
defined('ABSPATH') || exit;

add_action('wp_enqueue_scripts', function () {
    wp_enqueue_style('usc-launcher', plugins_url('launcher.css', __FILE__), [], USC_VERSION);
    wp_enqueue_script('usc-launcher', plugins_url('launcher.js', __FILE__), [], USC_VERSION, true);
});

add_action('wp_footer', function () {
    $url = add_query_arg('action', 'usc_frame', admin_url('admin-ajax.php', 'relative'));
    $settings = usc_settings();
    $primary = $settings['launcher_background'] ?: $settings['color'];
    $ink = $settings['launcher_foreground'] ?: usc_button_color($primary);
    $name = $settings['name'] ?: 'Βοηθός ιστοτόπου';
    $paths = [
        'chat' => 'M5 5h14a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H9l-5 3v-4a2 2 0 0 1-1-2V7a2 2 0 0 1 2-2Z M8 10h8 M8 14h5',
        'help' => 'M12 22a10 10 0 1 0 0-20 10 10 0 0 0 0 20Z M9 9a3 3 0 1 1 5 2c-1.3 1-2 1.4-2 3 M12 17h.01',
        'message' => 'M5 5h14a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2Z M3 7l9 6 9-6',
    ];
    ?>
    <details class="usc-launcher usc-launcher--<?php echo esc_attr($settings['launcher_position']); ?>"
        data-effect="<?php echo esc_attr($settings['launcher_effect']); ?>"
        style="--brand-primary:<?php echo esc_attr($primary); ?>;--brand-ink:<?php echo esc_attr($ink); ?>">
      <summary>
        <?php if (isset($paths[$settings['launcher_icon']])) : ?>
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor"
              stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
            <path d="<?php echo esc_attr($paths[$settings['launcher_icon']]); ?>"/>
          </svg>
        <?php endif; ?>
        <span><?php echo esc_html($settings['launcher_text']); ?></span>
      </summary>
      <iframe title="<?php echo esc_attr($name); ?>" data-src="<?php echo esc_url($url); ?>"></iframe>
    </details>
    <?php
});

foreach (['usc_frame', 'usc_request'] as $action) {
    add_action('wp_ajax_' . $action, $action);
    add_action('wp_ajax_nopriv_' . $action, $action);
}

function usc_button_color($color) {
    $hex = ltrim($color, '#');
    if (strlen($hex) === 3) {
        $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
    }
    $rgb = array_map(function ($channel) {
        $value = hexdec($channel) / 255;
        return $value <= 0.04045 ? $value / 12.92 : pow(($value + 0.055) / 1.055, 2.4);
    }, str_split($hex, 2));
    return $rgb[0] * 0.2126 + $rgb[1] * 0.7152 + $rgb[2] * 0.0722 > 0.179 ? '#000000' : '#ffffff';
}

function usc_frame() {
    nocache_headers();
    header('Content-Type: text/html; charset=UTF-8');
    $assets = plugins_url('assets/', __FILE__);
    $version = '?ver=' . USC_VERSION;
    $settings = usc_settings();
    $has_contact_details = $settings['contact_phone'] || $settings['contact_email'] || $settings['contact_address'] || $settings['contact_hours'];
    $site = get_bloginfo('name') ?: 'στον ιστότοπό μας';
    $name = $settings['name'] ?: 'Βοηθός ιστοτόπου';
    $logo = $settings['logo'] ?: wp_get_attachment_image_url((int) get_theme_mod('custom_logo'), 'medium');
    $ink = usc_button_color($settings['color']);
    $config = [
        'name' => $name,
        'site' => $site,
        'phoneMode' => $settings['phone_mode'],
        'endpoint' => admin_url('admin-ajax.php', 'relative'),
        'nonce' => wp_create_nonce('usc_visitor'),
        'topics' => $settings['topics'] ? array_values(usc_site_categories($settings['topics'])) : [],
        'questions' => $settings['questions'],
        'analytics' => (bool) $settings['analytics'],
        'history' => (bool) $settings['history'],
    ];
    ?>
    <!doctype html>
    <html lang="el">
    <head>
      <meta charset="utf-8">
      <meta name="viewport" content="width=device-width, initial-scale=1">
      <title><?php echo esc_html($name); ?></title>
      <link rel="stylesheet" href="<?php echo esc_url($assets . 'style.css' . $version); ?>">
      <script id="usc-config" type="application/json"><?php
        echo wp_json_encode($config, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
      ?></script>
      <script type="module" src="<?php echo esc_url(plugins_url('chat.js', __FILE__) . $version); ?>"></script>
    </head>
    <body class="usc-embedded" style="--brand-primary:<?php echo esc_attr($settings['color']); ?>;--brand-ink:<?php echo esc_attr($ink); ?>">
      <main>
        <header>
          <div>
            <?php if ($logo) : ?><img class="brand-logo" src="<?php echo esc_url($logo); ?>" alt="<?php echo esc_attr($site); ?>"><?php endif; ?>
            <h1><?php echo esc_html($name); ?></h1>
          </div>
          <div class="usc-header-actions">
            <button id="reset" type="button">Νέα συνομιλία</button>
            <button id="usc-close" type="button" aria-label="Κλείσιμο συνομιλίας" hidden><span aria-hidden="true">×</span></button>
          </div>
        </header>
        <section class="conversation" aria-label="Συνομιλία">
          <div id="messages" role="log" aria-label="Μηνύματα" tabindex="0"></div>
          <div id="options" class="usc-options" role="group" aria-label="Επιλογές θέματος"></div>
          <div class="usc-search-feedback">
            <p id="usc-search-status" role="status"></p>
            <button id="usc-search-retry" type="button" hidden>Δοκίμασε ξανά</button>
          </div>
          <?php if ($settings['questions']) : ?>
            <div id="usc-question-suggestions">
              <p class="usc-questions-title" id="usc-questions-title">Έτοιμες ερωτήσεις</p>
              <div class="usc-options" id="usc-questions-list" role="group" aria-labelledby="usc-questions-title"></div>
            </div>
          <?php endif; ?>
        </section>
        <footer class="usc-composer">
          <?php if ($settings['callback'] || $has_contact_details || $settings['contact']) : ?>
            <div class="usc-composer-actions">
              <?php if ($settings['callback']) : ?>
                <details class="usc-callback">
                  <summary>Ζήτησε να σε καλέσουμε</summary>
                  <form id="usc-callback">
                    <label for="usc-phone">Τηλέφωνο</label>
                    <input id="usc-phone" type="tel" autocomplete="tel" placeholder="<?php echo $settings['phone_mode'] === 'gr' ? '+30 69…' : '+…'; ?>" maxlength="32" required>
                    <label class="usc-consent"><input id="usc-phone-consent" type="checkbox" required>
                      Συμφωνώ να χρησιμοποιηθεί ο αριθμός για επανάκληση και να διατηρηθεί για έως 30 ημέρες.
                    </label>
                    <input id="usc-website" type="text" hidden tabindex="-1" autocomplete="off" aria-hidden="true">
                    <button type="submit">Αποστολή αιτήματος</button>
                    <p class="usc-note" id="usc-callback-status" role="status"></p>
                  </form>
                </details>
              <?php endif; ?>
              <?php if ($has_contact_details) : ?>
                <details class="usc-contact">
                  <summary>Στοιχεία επικοινωνίας</summary>
                  <dl>
                    <?php if ($settings['contact_phone']) :
                        $number = usc_phone($settings['contact_phone'], 'gr') ?: usc_phone($settings['contact_phone'], 'international');
                        ?>
                      <dt>Τηλέφωνο</dt>
                      <dd><?php if ($number) : ?>
                        <a href="<?php echo esc_url('tel:' . $number); ?>" target="_top"><?php echo esc_html($settings['contact_phone']); ?></a>
                      <?php else : ?>
                        <?php echo esc_html($settings['contact_phone']); ?>
                      <?php endif; ?></dd>
                    <?php endif; ?>
                    <?php if ($settings['contact_email']) : ?>
                      <dt>Email</dt>
                      <dd><a href="<?php echo esc_url('mailto:' . $settings['contact_email']); ?>" target="_top"><?php echo esc_html($settings['contact_email']); ?></a></dd>
                    <?php endif; ?>
                    <?php if ($settings['contact_address']) : ?>
                      <dt>Διεύθυνση</dt>
                      <dd><?php echo esc_html($settings['contact_address']); ?></dd>
                    <?php endif; ?>
                    <?php if ($settings['contact_hours']) : ?>
                      <dt>Ωράριο</dt>
                      <dd><?php echo esc_html($settings['contact_hours']); ?></dd>
                    <?php endif; ?>
                  </dl>
                  <?php if ($settings['contact']) : ?>
                    <p><a href="<?php echo esc_url($settings['contact']); ?>" target="_top">Σελίδα επικοινωνίας</a></p>
                  <?php endif; ?>
                </details>
              <?php elseif ($settings['contact']) : ?>
                <a class="usc-contact-link" href="<?php echo esc_url($settings['contact']); ?>" target="_top">Επικοινωνία</a>
              <?php endif; ?>
            </div>
          <?php endif; ?>
          <form id="chat-form">
            <label class="usc-input-label" for="message">Η ερώτησή σου</label>
            <div class="compose">
              <input id="message" placeholder="Γράψε ένα μήνυμα…" maxlength="400" autocomplete="off" required>
              <button type="submit" aria-label="Αποστολή μηνύματος">
                <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                  <path d="M3.3 5.2c-.5-1.6 1-2.7 2.4-2l14.2 7.1a1.9 1.9 0 0 1 0 3.4L5.7 20.8c-1.4.7-2.9-.4-2.4-2L5.6 12 3.3 5.2Z"/>
                  <path d="M5.6 12H11"/>
                </svg>
              </button>
            </div>
            <?php if ($settings['history']) : ?>
              <label class="usc-consent"><input id="usc-history" type="checkbox">
                Συμφωνώ να αποθηκευτούν τα μηνύματα που στέλνω μετά την επιλογή αυτή για έως 30 ημέρες.
              </label>
              <p class="usc-note" id="usc-history-status" role="status"></p>
            <?php endif; ?>
          </form>
        </footer>
      </main>
    </body>
    </html>
    <?php
    exit;
}

function usc_phone($raw, $mode = 'gr') {
    $number = preg_replace('/[\s().-]+/', '', $raw);
    if ($mode === 'international') {
        return preg_match('/^\+[1-9][0-9]{6,14}$/D', $number) ? $number : '';
    }
    if (!preg_match('/^(?:\+30|0030)?(2[0-9]{9}|69[0-9]{8})$/D', $number, $parts)) {
        return '';
    }
    return '+30' . $parts[1];
}

function usc_input($key) {
    return isset($_POST[$key]) && is_string($_POST[$key]) ? wp_unslash($_POST[$key]) : '';
}

function usc_rate_limit($operation, $limit, $seconds) {
    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
    $key = 'usc_' . $operation . '_' . substr(hash_hmac('sha256', $ip, wp_salt('nonce')), 0, 32);
    $count = (int) get_transient($key);
    if ($count >= $limit) {
        wp_send_json_error(['message' => 'Δοκίμασε ξανά σε λίγο.'], 429);
    }
    set_transient($key, $count + 1, $seconds);
}

function usc_request() {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !check_ajax_referer('usc_visitor', 'nonce', false)) {
        wp_send_json_error(['message' => 'Ανανέωσε τη σελίδα και δοκίμασε ξανά.'], 403);
    }
    $operation = usc_input('operation');
    $settings = usc_settings();
    switch ($operation) {
        case 'open':
        case 'topic':
            if ($settings['analytics']) {
                usc_rate_limit($operation, 120, HOUR_IN_SECONDS);
                $topic = $operation === 'topic' ? (string) absint(usc_input('topic')) : '';
                if ($operation === 'open' || in_array((int) $topic, $settings['topics'], true)) {
                    usc_record($operation, $topic);
                }
            }
            break;
        case 'search':
            usc_rate_limit($operation, 90, HOUR_IN_SECONDS);
            $query = wp_html_excerpt(sanitize_text_field(usc_input('question')), 400);
            $category = absint(usc_input('category'));
            if ($category && !in_array($category, $settings['topics'], true)) {
                wp_send_json_error(['message' => 'Η κατηγορία δεν είναι διαθέσιμη.'], 400);
            }
            wp_send_json_success(usc_search($query, $category));
            break;
        case 'turn':
            if ($settings['history'] && usc_input('consent') === '1') {
                usc_rate_limit($operation, 120, HOUR_IN_SECONDS);
                $session = usc_input('session');
                $question = wp_html_excerpt(sanitize_text_field(usc_input('question')), 400);
                $answer = wp_html_excerpt(sanitize_textarea_field(usc_input('answer')), 1800);
                if (!preg_match('/^[a-f0-9]{8}(?:-[a-f0-9]{4}){3}-[a-f0-9]{12}$/D', $session) || !$question || !$answer) {
                    wp_send_json_error(['message' => 'Το μήνυμα δεν αποθηκεύτηκε.'], 400);
                }
                if (!usc_record('turn', wp_json_encode([$question, $answer]), $session)) {
                    wp_send_json_error(['message' => 'Το μήνυμα δεν αποθηκεύτηκε.'], 500);
                }
            }
            break;
        case 'callback':
            if (!$settings['callback'] || usc_input('consent') !== '1' || usc_input('website') !== '') {
                wp_send_json_error(['message' => 'Το αίτημα δεν μπορεί να καταχωριστεί.'], 400);
            }
            $phone = usc_phone(substr(usc_input('phone'), 0, 64), $settings['phone_mode']);
            if (!$phone) {
                $message = $settings['phone_mode'] === 'gr'
                    ? 'Πληκτρολόγησε ελληνικό κινητό ή σταθερό με 10 ψηφία, προαιρετικά με +30.'
                    : 'Πληκτρολόγησε τον αριθμό σε διεθνή μορφή, με + και κωδικό χώρας.';
                wp_send_json_error(['message' => $message], 400);
            }
            usc_rate_limit($operation, 5, HOUR_IN_SECONDS);
            if (!usc_record('callback', $phone)) {
                wp_send_json_error(['message' => 'Το αίτημα δεν αποθηκεύτηκε. Δοκίμασε ξανά.'], 500);
            }
            break;
        default:
            wp_send_json_error(['message' => 'Άγνωστη ενέργεια.'], 400);
    }
    wp_send_json_success();
}
