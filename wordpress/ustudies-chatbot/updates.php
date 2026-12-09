<?php
defined('ABSPATH') || exit;

add_filter('update_plugins_github.com', 'usc_github_update', 10, 3);

function usc_github_update($update, $plugin, $file) {
    if ($file !== plugin_basename(__DIR__ . '/ustudies-chatbot.php')) {
        return $update;
    }
    $release = get_site_transient('usc_github_release');
    if ($release === false) {
        $response = wp_safe_remote_get('https://api.github.com/repos/dgmaroulakos/chat-bot/releases/latest', [
            'timeout' => 8,
            'limit_response_size' => 262144,
            'headers' => ['Accept' => 'application/vnd.github+json'],
        ]);
        if (is_wp_error($response) || wp_remote_retrieve_response_code($response) !== 200) {
            set_site_transient('usc_github_release', [], HOUR_IN_SECONDS);
            return $update;
        }
        $release = json_decode(wp_remote_retrieve_body($response), true);
        $release = is_array($release) ? $release : [];
        set_site_transient('usc_github_release', $release, HOUR_IN_SECONDS);
    }
    $tag = $release['tag_name'] ?? '';
    if (!is_string($tag) || !preg_match('/^v?([0-9]+\.[0-9]+\.[0-9]+)$/D', $tag, $parts)
        || !empty($release['draft']) || !empty($release['prerelease'])
        || version_compare($parts[1], $plugin['Version'], '<=')) {
        return $update;
    }
    $url = 'https://github.com/dgmaroulakos/chat-bot/releases';
    $package = $url . '/download/' . $tag . '/ustudies-chatbot.zip';
    foreach ($release['assets'] ?? [] as $asset) {
        if (($asset['browser_download_url'] ?? '') === $package) {
            return [
                'slug' => 'ustudies-chatbot',
                'version' => $parts[1],
                'url' => $url . '/tag/' . $tag,
                'package' => $package,
                'requires' => '6.2',
                'requires_php' => '7.4',
            ];
        }
    }
    return $update;
}
