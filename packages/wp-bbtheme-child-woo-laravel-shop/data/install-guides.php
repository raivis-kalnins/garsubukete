<?php
if (!defined('WP_CLI') || !WP_CLI) {
    exit;
}
if (!function_exists('pll_save_post_translations') || !current_user_can('publish_posts') ||
    !current_user_can('publish_pages') || !current_user_can('edit_theme_options')) {
    WP_CLI::error('Run as an administrator with Polylang enabled.');
}

$languages = ['lv', 'en', 'ru'];
if (array_diff($languages, pll_languages_list())) {
    WP_CLI::error('Latvian, English and Russian must be configured before installing guides.');
}

$guides = require __DIR__ . '/guide-articles.php';
$theme_dir = dirname(__DIR__);
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

$archive_pages = [];
foreach ($languages as $lang) {
    $slug = garsu_bukete_news_slug($lang);
    $existing = get_page_by_path($slug);
    if ($existing) {
        $content = $existing->post_content;
        $old = '<!-- wp:shortcode -->' . "\n[garsu_bukete_news_archive]\n" . '<!-- /wp:shortcode -->';
        if (str_contains($content, $old)) {
            $content = str_replace($old, garsu_bukete_news_query_blocks($lang), $content);
        } elseif (str_contains($content, 'gb-news-query')) {
            $content = str_replace('<!-- wp:query-pagination-next /-->', garsu_bukete_news_next_block($lang), $content);
        } else {
            WP_CLI::error('The ' . $slug . ' page already exists with different content.');
        }
        if ($content !== $existing->post_content) {
            $result = wp_update_post(wp_slash([
                'ID' => $existing->ID,
                'post_content' => $content,
            ]), true);
            if (is_wp_error($result)) { WP_CLI::error($result->get_error_message()); }
        }
        $archive_pages[$lang] = $existing->ID;
        continue;
    }
    $title = garsu_bukete_text('Jaunumi', 'News', 'Новости', '', $lang);
    $intro = garsu_bukete_text(
        'Garšvielu un produktu ceļveži ar praktiskiem padomiem ikdienas gatavošanai.',
        'Spice and product guides with practical tips for everyday cooking.',
        'Гиды по специям и продуктам с практическими советами для повседневной готовки.',
        '',
        $lang
    );
    $content = '<!-- wp:paragraph {"className":"gb-news-intro"} --><p class="gb-news-intro">' . esc_html($intro)
        . '</p><!-- /wp:paragraph -->' . "\n\n" . garsu_bukete_news_query_blocks($lang);
    $id = wp_insert_post(wp_slash([
        'post_type' => 'page',
        'post_status' => 'publish',
        'post_title' => $title,
        'post_name' => $slug,
        'post_content' => $content,
        'comment_status' => 'closed',
    ]), true);
    if (is_wp_error($id)) { WP_CLI::error($id->get_error_message()); }
    pll_set_post_language($id, $lang);
    $archive_pages[$lang] = $id;
}
pll_save_post_translations($archive_pages);

foreach ($guides as $key => $guide) {
    $stored_image = get_posts([
        'post_type' => 'attachment', 'post_status' => 'inherit', 'numberposts' => 1, 'fields' => 'ids',
        'meta_key' => '_gb_guide_asset', 'meta_value' => $guide['image'], 'lang' => '',
    ]);
    if ($stored_image) {
        $image_id = (int) $stored_image[0];
    } else {
        $temp = wp_tempnam($guide['image']);
        $asset = $theme_dir . '/assets/brand/' . $guide['image'];
        if (!$temp || !copy($asset, $temp)) {
            WP_CLI::error('Cannot prepare the image for ' . $key);
        }
        $image_id = media_handle_sideload(['name' => $guide['image'], 'tmp_name' => $temp], 0);
        if (is_wp_error($image_id)) {
            wp_delete_file($temp);
            WP_CLI::error($image_id->get_error_message());
        }
        update_post_meta($image_id, '_gb_guide_asset', $guide['image']);
    }

    $translations = [];
    foreach ($languages as $lang) {
        $guide_key = $key . ':' . $lang;
        $existing = get_posts([
            'post_type' => 'post', 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids',
            'meta_key' => '_gb_guide_key', 'meta_value' => $guide_key, 'lang' => '',
        ]);
        if ($existing) {
            $id = (int) $existing[0];
            $translations[$lang] = $id;
            if ($key === 'spice-storage' && get_post_meta(get_post_thumbnail_id($id), '_gb_guide_asset', true) === 'garsu-bukete-spice-packs.webp') {
                set_post_thumbnail($id, $image_id);
            }
            $original_content = get_post_field('post_content', $id);
            $content = $original_content;
            $add_buttons = !get_post_meta($id, '_gb_guide_buttons_added', true) && !str_contains($content, 'gb-guide-links');
            $add_share = !get_post_meta($id, '_gb_guide_share_added', true) && !has_block('wpbb/soc-share', $content);
            if ($add_buttons) {
                $content .= "\n\n" . garsu_bukete_guide_buttons($lang);
            }
            if ($add_share) {
                $content .= "\n\n" . garsu_bukete_guide_share_block($lang);
            } else {
                $content = preg_replace_callback('/<!-- wp:wpbb\/soc-share \{[^\r\n]*?\} \/-->/', static function (array $match): string {
                    $block = parse_blocks($match[0])[0];
                    $classes = preg_split('/\s+/', $block['attrs']['className'] ?? '');
                    if (!in_array('gb-guide-share', $classes, true) || isset($block['attrs']['iconSize'])) {
                        return $match[0];
                    }
                    $block['attrs']['iconSize'] = 'sm';
                    return serialize_block($block);
                }, $content) ?? $content;
            }
            if ($content !== $original_content) {
                $result = wp_update_post(wp_slash([
                    'ID' => $id,
                    'post_content' => $content,
                ]), true);
                if (is_wp_error($result)) { WP_CLI::error($result->get_error_message()); }
                if ($add_buttons) { update_post_meta($id, '_gb_guide_buttons_added', 1); }
                if ($add_share) { update_post_meta($id, '_gb_guide_share_added', 1); }
            }
            continue;
        }
        [$title, $excerpt, $paragraphs] = $guide[$lang];
        $tips_heading = garsu_bukete_text('Praktiski padomi', 'Practical tips', 'Практические советы', '', $lang);
        $content = '<!-- wp:heading --><h2 class="wp-block-heading">' . esc_html($tips_heading) . '</h2><!-- /wp:heading -->';
        foreach ($paragraphs as $paragraph) {
            $content .= "\n\n<!-- wp:paragraph --><p>" . esc_html($paragraph) . '</p><!-- /wp:paragraph -->';
        }
        $id = wp_insert_post(wp_slash([
            'post_type' => 'post',
            'post_status' => 'publish',
            'post_title' => $title,
            'post_name' => sanitize_title($title),
            'post_excerpt' => $excerpt,
            'post_content' => $content . "\n\n" . garsu_bukete_guide_buttons($lang) . "\n\n" . garsu_bukete_guide_share_block($lang),
            'comment_status' => 'closed',
            'meta_input' => ['_gb_guide_key' => $guide_key, '_thumbnail_id' => $image_id, '_gb_guide_buttons_added' => 1, '_gb_guide_share_added' => 1],
        ]), true);
        if (is_wp_error($id)) { WP_CLI::error($id->get_error_message()); }
        pll_set_post_language($id, $lang);
        $translations[$lang] = $id;
    }
    pll_save_post_translations($translations);
}

foreach (garsu_bukete_home_page_ids() as $id) {
    $lang = pll_get_post_language($id, 'slug');
    $post = get_post($id);
    if (!$post || !in_array($lang, $languages, true) || get_post_meta($id, '_gb_home_news_blocks_added', true)) {
        continue;
    }
    if (!current_user_can('edit_post', $id) || !has_blocks($post->post_content) || garsu_bukete_is_legacy_home($post->post_content)) {
        WP_CLI::warning('Skipped unrecognised or unavailable homepage ' . $id);
        continue;
    }
    $content = $post->post_content;
    $old = '<!-- wp:shortcode -->' . "\n[garsu_bukete_news_slider]\n" . '<!-- /wp:shortcode -->';
    if (str_contains($content, $old)) {
        $content = str_replace($old, garsu_bukete_news_swiper_block($lang), $content);
    } elseif (!str_contains($content, 'gb-home-news')) {
        $news = garsu_bukete_home_news_blocks($lang);
        if ($news === '') {
            WP_CLI::error('News archive missing for ' . $lang);
        }
        $offset = strlen($content);
        if (preg_match('/<!-- wp:group \{[^\n]*"className":"[^"]*\bgb-contact-cta\b[^"]*"[^\n]*-->/', $content, $match, PREG_OFFSET_CAPTURE)) {
            $offset = $match[0][1];
        }
        $content = substr_replace($content, "\n\n" . $news . "\n\n", $offset, 0);
    }
    $content = preg_replace_callback('/<!-- wp:wpbb\/swiper [^\r\n]*? \/-->/', static function (array $match) use ($lang): string {
        $block = parse_blocks($match[0])[0];
        if (($block['attrs']['className'] ?? '') !== 'gb-home-swiper' || !isset($block['attrs']['slides'][1]) ||
            array_key_exists('secondaryUrl', $block['attrs']['slides'][1])) {
            return $match[0];
        }
        $block['attrs']['slides'][1]['secondaryText'] = garsu_bukete_text('Jaunumi', 'News', 'Новости', '', $lang);
        $block['attrs']['slides'][1]['secondaryUrl'] = garsu_bukete_news_url($lang);
        return serialize_block($block);
    }, $content);
    if ($content !== $post->post_content) {
        $result = wp_update_post(wp_slash(['ID' => $id, 'post_content' => $content]), true);
        if (is_wp_error($result) || get_post_field('post_content', $id) !== $content) {
            WP_CLI::error('Could not verify the homepage block changes for ' . $lang);
        }
    }
    update_post_meta($id, '_gb_home_news_blocks_added', 1);
}

$options = get_option('polylang', []);
$stylesheet = get_stylesheet();
$location = 'primary_actions';
$menus = $options['nav_menus'][$stylesheet][$location] ?? [];
foreach ($languages as $lang) {
    if (!empty($menus[$lang])) {
        continue;
    }
    $name = 'Garšu buķete · ' . strtoupper($lang) . ' · Header links';
    $existing = wp_get_nav_menu_object($name);
    $menu_id = $existing ? $existing->term_id : wp_create_nav_menu($name);
    if (is_wp_error($menu_id)) { WP_CLI::error($menu_id->get_error_message()); }
    pll_set_term_language($menu_id, $lang);
    $contact = pll_get_post(9, $lang);
    $targets = [
        [$archive_pages[$lang], garsu_bukete_text('Jaunumi', 'News', 'Новости', '', $lang), ''],
        [$contact, garsu_bukete_text('Kontakti', 'Contact', 'Контакты', '', $lang), 'gb-contact-menu-item'],
    ];
    $current_items = wp_get_nav_menu_items($menu_id) ?: [];
    $current_pages = array_map('intval', wp_list_pluck($current_items, 'object_id'));
    foreach ($targets as [$page_id, $label, $class]) {
        if (!$page_id || in_array($page_id, $current_pages, true)) {
            continue;
        }
        $result = wp_update_nav_menu_item($menu_id, 0, [
            'menu-item-title' => $label,
            'menu-item-type' => 'post_type',
            'menu-item-object' => 'page',
            'menu-item-object-id' => $page_id,
            'menu-item-classes' => $class,
            'menu-item-status' => 'publish',
        ]);
        if (is_wp_error($result)) { WP_CLI::error($result->get_error_message()); }
    }
    $menus[$lang] = $menu_id;
}
pll_save_term_translations($menus);
$options = get_option('polylang', []);
$options['nav_menus'][$stylesheet][$location] = $menus;
update_option('polylang', $options);
$locations = get_theme_mod('nav_menu_locations', []);
$locations[$location] = $menus[pll_default_language()] ?? $menus['lv'];
set_theme_mod('nav_menu_locations', $locations);
WP_CLI::success('Verified the guide translations and editable archive, slider and navigation blocks.');
