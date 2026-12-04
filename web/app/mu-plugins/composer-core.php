<?php
/**
 * Plugin Name: Composer-managed updates
 * Description: Keeps core and Composer-installed plugin updates in the project's Composer workflow.
 */

defined('ABSPATH') || exit;

add_filter('map_meta_cap', static function (array $caps, string $cap): array {
    if ($cap === 'update_core') {
        return ['do_not_allow'];
    }
    return $caps;
}, 10, 2);

add_filter('site_transient_update_plugins', static function ($updates) {
    if (!is_admin() || empty($updates->response)) {
        return $updates;
    }

    $managed = [];
    foreach (\Composer\InstalledVersions::getInstalledPackagesByType('wordpress-plugin') as $package) {
        $path = \Composer\InstalledVersions::getInstallPath($package);
        if ($path !== null) {
            $managed[basename($path)] = true;
        }
    }

    // Keep the stored update response available to WordPress and CLI tools.
    $updates = clone $updates;
    foreach (array_keys($updates->response) as $plugin) {
        if (isset($managed[dirname($plugin)])) {
            unset($updates->response[$plugin]);
        }
    }
    return $updates;
});

add_action('admin_notices', static function (): void {
    $screen = get_current_screen();
    if (!current_user_can('update_plugins') || !in_array($screen->base ?? '', ['plugins', 'update-core'], true)) {
        return;
    }
    echo '<div class="notice notice-info"><p>Use Composer to update plugins managed by this project.</p></div>';
});
