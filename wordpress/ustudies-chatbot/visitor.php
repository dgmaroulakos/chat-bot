<?php
defined('ABSPATH') || exit;

add_action('wp_enqueue_scripts', function () {
    wp_enqueue_style('usc-launcher', plugins_url('launcher.css', __FILE__), [], USC_VERSION);
    wp_enqueue_script('usc-launcher', plugins_url('launcher.js', __FILE__), [], USC_VERSION, true);
});

add_action('wp_footer', function () {
    $url = add_query_arg('action', 'usc_frame', admin_url('admin-ajax.php', 'relative'));
    echo '<details class="usc-launcher"><summary>Τι ψάχνεις;</summary>';
    echo '<iframe title="Βοηθός U Studies" data-src="' . esc_url($url) . '"></iframe></details>';
});

foreach (['usc_frame', 'usc_request'] as $action) {
    add_action('wp_ajax_' . $action, $action);
    add_action('wp_ajax_nopriv_' . $action, $action);
}

function usc_frame() {
    nocache_headers();
    header('Content-Type: text/html; charset=UTF-8');
    $assets = plugins_url('assets/', __FILE__);
    $version = '?ver=' . USC_VERSION;
    $settings = usc_settings();
    $config = [
        'endpoint' => admin_url('admin-ajax.php', 'relative'),
        'nonce' => wp_create_nonce('usc_visitor'),
        'topics' => $settings['topics'],
        'analytics' => (bool) $settings['analytics'],
        'history' => (bool) $settings['history'],
    ];
    ?>
    <!doctype html>
    <html lang="el">
    <head>
      <meta charset="utf-8">
      <meta name="viewport" content="width=device-width, initial-scale=1">
      <title>Βοηθός U Studies</title>
      <link rel="stylesheet" href="<?php echo esc_url($assets . 'style.css' . $version); ?>">
      <script id="usc-config" type="application/json"><?php
        echo wp_json_encode($config, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
      ?></script>
      <script type="module" src="<?php echo esc_url($assets . 'chat.js' . $version); ?>"></script>
    </head>
    <body class="usc-embedded">
      <main>
        <header>
          <div>
            <img class="brand-logo" src="<?php echo esc_url($assets . 'ustudies-logo.svg'); ?>" alt="U Studies" width="190" height="40">
            <h1>Βοηθός U Studies</h1>
          </div>
          <button id="reset" type="button">Νέα συνομιλία</button>
        </header>
        <section class="conversation" aria-label="Συνομιλία">
          <div id="messages" role="log" aria-label="Μηνύματα" tabindex="0"></div>
          <div id="options" aria-label="Επιλογές θέματος"></div>
          <button id="contact" type="button">Μίλησε με τη γραμματεία</button>
        </section>
        <form id="chat-form">
          <label for="message">Η ερώτησή σου</label>
          <div class="compose">
            <input id="message" maxlength="400" autocomplete="off" required>
            <button type="submit">Αποστολή</button>
          </div>
          <?php if ($settings['history']) : ?>
            <label class="usc-consent"><input id="usc-history" type="checkbox">
              Συμφωνώ να αποθηκευτούν τα μηνύματα που στέλνω μετά την επιλογή αυτή για έως 30 ημέρες.
            </label>
            <p class="usc-note" id="usc-history-status" role="status"></p>
          <?php endif; ?>
        </form>
        <?php if ($settings['callback']) : ?>
          <details class="usc-callback">
            <summary>Ζήτησε να σε καλέσουμε</summary>
            <form id="usc-callback">
              <label for="usc-phone">Τηλέφωνο</label>
              <input id="usc-phone" type="tel" autocomplete="tel" placeholder="+30 69…" maxlength="32" required>
              <label class="usc-consent"><input id="usc-phone-consent" type="checkbox" required>
                Συμφωνώ να χρησιμοποιηθεί ο αριθμός για επανάκληση και να διατηρηθεί για έως 30 ημέρες.
              </label>
              <input id="usc-website" type="text" hidden tabindex="-1" autocomplete="off" aria-hidden="true">
              <button type="submit">Αποστολή αιτήματος</button>
              <p class="usc-note" id="usc-callback-status" role="status"></p>
            </form>
          </details>
        <?php endif; ?>
      </main>
    </body>
    </html>
    <?php
    exit;
}

function usc_phone($raw) {
    $number = preg_replace('/[\s().-]+/', '', $raw);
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
                $topic = $operation === 'topic' ? sanitize_key(usc_input('topic')) : '';
                if ($operation === 'open' || isset(USC_MENU[$topic])) {
                    usc_record($operation, $topic);
                }
            }
            break;
        case 'search':
            usc_rate_limit($operation, 90, HOUR_IN_SECONDS);
            $query = wp_html_excerpt(sanitize_text_field(usc_input('question')), 400);
            wp_send_json_success(usc_search($query));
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
            $phone = usc_phone(substr(usc_input('phone'), 0, 64));
            if (!$phone) {
                wp_send_json_error(['message' => 'Πληκτρολόγησε ελληνικό κινητό ή σταθερό με 10 ψηφία, προαιρετικά με +30.'], 400);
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
