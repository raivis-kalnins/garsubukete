<?php
/**
 * Preview with wp eval-file .../data/update-delivery.php --user=<admin>.
 * Add "apply" after the filename to save the changes.
 */
if (!defined('WP_CLI') || !WP_CLI) {
    exit;
}
if (!current_user_can('manage_options') || !current_user_can('unfiltered_html') ||
    !function_exists('pll_get_post_translations') || !function_exists('garsu_bukete_delivery_time')) {
    WP_CLI::error('Run as an administrator with Polylang and the Garšu buķete theme active.');
}

$apply = ($args[0] ?? '') === 'apply';
$pages = [];
$delivery = get_page_by_path('piegade-un-apmaksa');
$terms = get_page_by_path('pirksanas-noteikumi');
$privacy = get_page_by_path('privatuma-politika');
if (!$delivery || !$terms || !$privacy) {
    WP_CLI::error('Missing delivery, purchase terms or privacy page.');
}
$deliveryIds = pll_get_post_translations($delivery->ID);
$termsIds = pll_get_post_translations($terms->ID);
$privacyIds = pll_get_post_translations($privacy->ID);
if (!in_array((int) get_option('woocommerce_terms_page_id'), array_map('intval', $termsIds), true)) {
    WP_CLI::error('Check the purchase terms page assigned to checkout.');
}
if (!in_array((int) get_option('wp_page_for_privacy_policy'), array_map('intval', $privacyIds), true)) {
    WP_CLI::error('Check the assigned privacy policy page.');
}

// Upgrade just the existing paragraph on sites that already have the three-day estimate.
$updateHours = static function (WP_Post $page, string $lang) use (&$pages): bool {
    $time = esc_html(garsu_bukete_delivery_time($lang));
    if (str_contains($page->post_content, $time)) {
        return true;
    }
    $previous = '<p>' . esc_html(garsu_bukete_delivery_terms($lang)) . '</p>';
    $content = str_replace($previous, "<p>$time</p>", $page->post_content, $count);
    if ($count !== 1) {
        return false;
    }
    $pages[] = [$page, ['post_content' => $content]];
    return true;
};

// Check only the existing delivery paragraph in the editor's terms, leaving all other sections intact.
$paragraphs = [
    'lv' => 'a183febee107695ce75b4879971eff3ec88652947d63f1e458ff28e7f98cbe3e',
    'en' => 'a424a0ef78eb2e20d2d8aacdb71c4337bd3a8f8d49cd6c17884619a05c28cff4',
    'ru' => '1ccdc44dad45beb567595648713c31a8a6e8e1a28961b5bc37c4502a61619cb7',
];
foreach (['lv' => 'Piegāde', 'en' => 'Delivery', 'ru' => 'Доставка'] as $lang => $heading) {
    $info = isset($deliveryIds[$lang]) ? get_post($deliveryIds[$lang]) : null;
    $policy = isset($termsIds[$lang]) ? get_post($termsIds[$lang]) : null;
    $notice = isset($privacyIds[$lang]) ? get_post($privacyIds[$lang]) : null;
    foreach ([$info, $policy, $notice] as $page) {
        if (!$page || $page->post_status !== 'publish' || !current_user_can('edit_post', $page->ID)) {
            WP_CLI::error("Check the $lang delivery, purchase terms and privacy pages.");
        }
    }

    $time = esc_html(garsu_bukete_delivery_time($lang));
    if (!$updateHours($info, $lang)) {
        $content = wpbbshop_v305_info_content($lang, 'delivery');
        $previous = preg_replace('~<article><h3>[^<]+</h3><p>' . preg_quote($time, '~') . '</p></article>~', '', $content, 1, $count);
        if ($count !== 1 || trim($info->post_content) !== $previous) {
            WP_CLI::error("Preserved custom delivery content on page $info->ID.");
        }
        $pages[] = [$info, ['post_content' => $content]];
    }

    $old = $policy->post_content;
    if (!$updateHours($policy, $lang)) {
        $title = "<h2>$heading</h2>";
        $paragraph = "<p>$time</p>";
        $template = garsu_bukete_policy_content('terms', $lang);
        if (trim($old) !== str_replace("$paragraph\n", '', $template) &&
            (!preg_match("~$title\\s*<p>([^<]+)</p>\\s*<h2>~", $old, $match) || hash('sha256', $match[1]) !== $paragraphs[$lang])) {
            WP_CLI::error("Preserved custom delivery terms on page $policy->ID.");
        }
        $content = str_replace($title, "$title\n$paragraph", $old, $count);
        if ($count !== 1) {
            WP_CLI::error("Expected one delivery heading on page $policy->ID.");
        }
        $pages[] = [$policy, ['post_content' => $content]];
    }

    if (!$updateHours($notice, $lang)) {
        // In the editor the delivery provider sentence shares a paragraph with the payment notice.
        $template = garsu_bukete_policy_content('privacy', $lang);
        $paragraph = "<p>$time</p>";
        if (!preg_match('~<p>([^<]+</p>)\s*' . preg_quote($paragraph, '~') . '~', $template, $match)) {
            WP_CLI::error("Check the $lang privacy template.");
        }
        $anchor = $match[1] . "\n<h2>";
        $content = str_replace($anchor, $match[1] . "\n$paragraph\n<h2>", $notice->post_content, $count);
        if ($count !== 1) {
            WP_CLI::error("Preserved custom delivery information on privacy page $notice->ID.");
        }
        $pages[] = [$notice, ['post_content' => $content]];
    }
}

// The standalone Latvian page may still contain the original demo warehouse and prices.
$legacy = get_page_by_path('piegade');
if ($legacy && $legacy->post_status === 'publish' && current_user_can('edit_post', $legacy->ID) && !$updateHours($legacy, 'lv')) {
    $definition = wpbbshop_information_page_definitions()['piegade'];
    $previous = $definition;
    unset($previous['sections']['Piegādes laiks']);
    if (hash('sha256', trim($legacy->post_content)) !== '88edd3de8383c9b46627c3b923cc71cbe7c4ce8deeda31ea78c5906f3020f7ef' &&
        trim($legacy->post_content) !== wpbbshop_information_page_content($previous, 'piegade')) {
        WP_CLI::warning("Preserved standalone page $legacy->ID. Review its delivery times separately.");
    } else {
        $changes = ['post_content' => wpbbshop_information_page_content($definition, 'piegade')];
        if ($legacy->post_excerpt === 'Izvēlies saņemšanu WP BB Home & Garden noliktavā, pakomātā vai ar kurjeru visā Latvijā.') {
            $changes['post_excerpt'] = $definition['lead'];
        }
        $pages[] = [$legacy, $changes];
    }
}

foreach ($pages as [$page, $changes]) {
    WP_CLI::log("Update page $page->ID " . get_permalink($page));
    if (!$apply) {
        continue;
    }
    foreach ($changes as $field => $value) {
        if (get_post_field($field, $page->ID, 'raw') !== $page->$field) {
            WP_CLI::error("Page $page->ID changed during migration.");
        }
    }
    $result = wp_update_post(wp_slash(['ID' => $page->ID] + $changes), true);
    if (is_wp_error($result)) {
        WP_CLI::error($result->get_error_message());
    }
    foreach ($changes as $field => $value) {
        if (get_post_field($field, $page->ID, 'raw') !== $value) {
            WP_CLI::error("Could not verify $field on page $page->ID.");
        }
    }
}
WP_CLI::success(($apply ? 'Updated ' : 'Would update ') . count($pages) . ' pages.');
