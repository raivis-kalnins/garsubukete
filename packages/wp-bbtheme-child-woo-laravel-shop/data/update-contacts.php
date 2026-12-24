<?php
/**
 * Preview with wp eval-file .../data/update-contacts.php --user=<admin>.
 * Add the positional argument "apply" to save the changes.
 */
if (!defined('WP_CLI') || !WP_CLI) {
    exit;
}
if (!current_user_can('manage_options') || !current_user_can('unfiltered_html') ||
    !function_exists('pll_get_post_translations') || !function_exists('garsu_bukete_home_page_ids')) {
    WP_CLI::error('Run as an administrator with Polylang and the Garšu buķete theme active.');
}

$apply = ($args[0] ?? '') === 'apply';
$defaults = wpbbshop_default_options();
$theme = get_option('wpbbshop_theme_options', []);
$social = get_option('wpseo_social', []);
$titles = get_option('wpseo_titles', []);
$connections = get_option('wpbb_soc_feed_connections', []);

// Replace only the old shop defaults. Leave unrelated editor and plugin settings intact.
foreach (['phone', 'gb_wholesale_phones'] as $key) {
    $digits = preg_replace('/\D/', '', $theme[$key] ?? '');
    if (in_array($digits, ['', '37129130053', '37127310555', '3712913005337127310555'], true)) {
        $theme[$key] = $defaults[$key];
    }
}
if (preg_replace('/\D/', '', $titles['org-phone'] ?? '') === '37129130053') {
    $titles['org-phone'] = explode("\n", $theme['phone'])[0];
}
$old_profile = static fn (string $url): bool => preg_match(
    '~^https?://(?:www\.)?(?:facebook|instagram)\.com/garsubukete/?(?:\?.*)?$~i', $url
) === 1;
foreach (['social_facebook' => 'facebook_site', 'social_instagram' => 'instagram_url'] as $key => $seo_key) {
    if (empty($theme[$key]) || $old_profile($theme[$key])) {
        $theme[$key] = $defaults[$key];
    }
    if ($old_profile($social[$seo_key] ?? '')) {
        $social[$seo_key] = $theme[$key];
    }
}
if (isset($connections['instagram']) && empty($connections['instagram']['accessToken']) &&
    in_array($connections['instagram']['username'] ?? '', ['', 'garsubukete'], true)) {
    $connections['instagram']['username'] = trim(wp_parse_url($theme['social_instagram'], PHP_URL_PATH), '/');
}
// The supplied Facebook share link is a public URL, not an API page ID or username.
if (empty($connections['facebook']['accessToken']) && ($connections['facebook']['username'] ?? '') === 'garsubukete' &&
    in_array((string) ($connections['facebook']['pageId'] ?? ''), ['', '101537822085440'], true)) {
    $connections['facebook']['username'] = '';
    $connections['facebook']['pageId'] = '';
}

$home_ids = garsu_bukete_home_page_ids();
$about = get_page_by_path('par-mums');
$about_ids = $about ? pll_get_post_translations($about->ID) : [];
$pages = [];
foreach (array_merge($home_ids, array_values($about_ids)) as $id) {
    $post = get_post($id);
    if (!$post || !current_user_can('edit_post', $id)) {
        WP_CLI::error("Cannot update page $id.");
    }
    if (in_array($id, $home_ids, true)) {
        // Keep the hand-edited address, email, product selections and all other blocks.
        $content = preg_replace(
            '~(<div class="gb-wholesale-contact">[^<]*<span>[^<]*</span>\s*)'
            . '<a href="tel:\+37129130053">\+371 29130053</a>\s*<a href="tel:\+37127310555">\+371 27310555</a>~',
            '$1[garsu_bukete_wholesale_phones]',
            $post->post_content
        );
    } else {
        $content = preg_replace_callback('~<!-- wp:wpbb/soc-feed (\{.*?\}) /-->~', static function ($match) use ($theme, $old_profile) {
            $attrs = json_decode($match[1], true);
            if (($attrs['platform'] ?? '') !== 'facebook' || ($attrs['customClasses'] ?? '') !== 'gb-about-facebook' ||
                (!empty($attrs['buttonUrl']) && !$old_profile($attrs['buttonUrl']))) {
                return $match[0];
            }
            $attrs['buttonUrl'] = $theme['social_facebook'];
            return '<!-- wp:wpbb/soc-feed ' . serialize_block_attributes($attrs) . ' /-->';
        }, $post->post_content);
    }
    if ($content === null || str_contains($content, '27310555')) {
        WP_CLI::error("Unrecognized contact markup on page $id. Review before migrating.");
    }
    if ($content !== $post->post_content) {
        $pages[$id] = [$post->post_content, $content];
    }
}

foreach (['wpbbshop_theme_options' => $theme, 'wpseo_titles' => $titles, 'wpseo_social' => $social,
          'wpbb_soc_feed_connections' => $connections] as $name => $values) {
    if (get_option($name, []) === $values) {
        continue;
    }
    WP_CLI::log("Update option $name");
    if ($apply && !update_option($name, $values)) {
        WP_CLI::error("Could not save $name.");
    }
}
foreach ($pages as $id => [$original, $content]) {
    WP_CLI::log("Update page $id " . get_permalink($id));
    if (!$apply) {
        continue;
    }
    if (get_post_field('post_content', $id, 'raw') !== $original) {
        WP_CLI::error("Page $id changed during migration.");
    }
    $saved = wp_update_post(wp_slash(['ID' => $id, 'post_content' => $content]), true);
    if (is_wp_error($saved) || get_post_field('post_content', $id, 'raw') !== $content) {
        WP_CLI::error("Could not save and verify page $id.");
    }
}
WP_CLI::success($apply ? 'Contact migration complete.' : 'Preview complete. No changes saved.');
