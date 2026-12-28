<?php
/**
 * Preview using wp eval-file .../data/update-policies.php --user=<admin>.
 * Add "apply" after the filename to save the changes.
 */
if (!defined('WP_CLI') || !WP_CLI) {
    exit;
}
if (!current_user_can('manage_options') || !function_exists('pll_get_post_translations') ||
    !function_exists('garsu_bukete_policy_content') || !class_exists('WooCommerce')) {
    WP_CLI::error('Run as a site administrator with Polylang, WooCommerce and the shop theme active.');
}

$apply = ($args[0] ?? '') === 'apply';
// Only upgrade the original shop copy and the reviewed December editor revision.
// Any later edits must remain in the editor, including when re-running the script.
$known = [
    'terms' => [
        'lv' => ['17517bf4d82188c622767148ed6d798afe90c213e5c902aa63e4bc38124def51', '41285b446f64c79db36e4d2a311a54e91c3632046fecce6411e8bf43bcabbf85'],
        'en' => ['cabf361e60fae32b6d83c1c8a2c67e2d5440dec25493a12ae83a7efc890f5876', '5ae63544c89bdd36195ee3391768882fdb881cefc450dacb2967c4627c865a11'],
        'ru' => ['ecfe39ca2b0bce389ba409ecbb6c589cb5c4f975f7086a229194a1adfdc4b870', '6e65370b7e3a95813f36e4bf2bcc6ace1df43c61405e618b92df137ebf2694db'],
    ],
    'privacy' => [
        'lv' => ['34456bd39bedc55737b0a9f14591bd925b64aec695f3ec8c2d2c2fd78588230e', 'cb4b1cf82d06c48e8855b35a2124a40d8563b80d029dbcd3f41504202f9d3737'],
        'en' => ['d92982225f74aa73194270299f89505505784bf67bc5ee371393709ef8527503', '3244d5efc5e17ca80a5fa8ed24724ea354f833d3a471ef594d477c42c54c40ca'],
        'ru' => ['87bbcd73023c67493ea05968f979d4b2b20ca1ad2d7800d1029351da7f095295', '424811b6350b66b2a2b85e4bebd120382e4930ca5099c54d2535a6f5a909c41d'],
    ],
];

$pages = [];
$options = [];
foreach (['terms' => 'pirksanas-noteikumi', 'privacy' => 'privatuma-politika'] as $type => $slug) {
    $root = get_page_by_path($slug);
    if (!$root) {
        WP_CLI::error("Missing page $slug.");
    }
    $translations = pll_get_post_translations($root->ID);
    $option = $type === 'terms' ? 'woocommerce_terms_page_id' : 'wp_page_for_privacy_policy';
    $configured = (int) get_option($option);
    if ($configured && !in_array($configured, array_map('intval', $translations), true)) {
        WP_CLI::error("Preserved the different page assigned to $option.");
    }
    if (!$configured) {
        $options[$option] = $root->ID;
    }
    foreach ($known[$type] as $lang => $versions) {
        $page = isset($translations[$lang]) ? get_post($translations[$lang]) : null;
        if (!$page || $page->post_status !== 'publish' || !current_user_can('edit_post', $page->ID)) {
            WP_CLI::error("Check the $lang translation of $slug.");
        }
        $content = garsu_bukete_policy_content($type, $lang);
        $old = trim($page->post_content);
        if ($old === $content) {
            continue;
        }
        // Recognize the previous templates and the reviewed copy after update-delivery.php.
        $delivery = '<p>' . esc_html(garsu_bukete_delivery_time($lang)) . "</p>\n";
        $versions[] = hash('sha256', str_replace($delivery, '', $content));
        $estimate = '<p>' . esc_html(garsu_bukete_delivery_terms($lang)) . "</p>\n";
        $old = str_replace([$delivery, $estimate], '', $old);
        if ($old !== '' && !in_array(hash('sha256', $old), $versions, true)) {
            WP_CLI::error("Preserved custom content on page $page->ID. Review the text before migration.");
        }
        $pages[$page->ID] = [$page->post_content, $content];
    }
}

$checkbox = 'woocommerce_checkout_terms_and_conditions_checkbox_text';
if (!get_option($checkbox)) {
    $options[$checkbox] = 'Piekrītu [terms] un [privacy_policy].';
}
foreach (['checkout', 'registration'] as $type) {
    $key = "woocommerce_{$type}_privacy_policy_text";
    if (str_starts_with((string) get_option($key), 'Your personal data will be used to ')) {
        $options[$key] = garsu_bukete_privacy_notice($type, 'lv');
    }
}

foreach ($pages as $id => [$previous, $content]) {
    WP_CLI::log("Update page $id " . get_permalink($id));
    if (!$apply) {
        continue;
    }
    if (get_post_field('post_content', $id, 'raw') !== $previous) {
        WP_CLI::error("Page $id changed during migration.");
    }
    $result = wp_update_post(wp_slash(['ID' => $id, 'post_content' => $content]), true);
    if (is_wp_error($result) || get_post_field('post_content', $id, 'raw') !== $content) {
        WP_CLI::error("Could not save and verify page $id.");
    }
}
foreach ($options as $name => $value) {
    WP_CLI::log("Update option $name");
    if ($apply && !update_option($name, $value)) {
        WP_CLI::error("Could not save $name.");
    }
}
WP_CLI::success($apply ? 'Policy migration complete.' : 'Preview complete. No changes saved.');
