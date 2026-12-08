<?php
/** Replace the original About copy with editable blocks. Run with WP-CLI. */
if (!defined('WP_CLI') || !WP_CLI) {
    exit;
}
if (!function_exists('pll_get_post_translations') || !current_user_can('edit_pages') || !current_user_can('upload_files')) {
    WP_CLI::error('Run as a user who can edit pages and upload media, with Polylang enabled.');
}

$about = get_page_by_path('par-mums');
$contact = get_page_by_path('kontakti');
if (!$about || !$contact) {
    WP_CLI::error('The About and Contact pages are required.');
}

$translations = pll_get_post_translations($about->ID);
$pages = [];
foreach (['lv', 'en', 'ru'] as $lang) {
    $page = isset($translations[$lang]) ? get_post($translations[$lang]) : null;
    if (!$page || !current_user_can('edit_post', $page->ID)) {
        WP_CLI::error('The About page is unavailable for ' . $lang . '.');
    }
    if (str_contains($page->post_content, '"className":"gb-about"')) {
        continue;
    }
    if (trim($page->post_content) !== wpbbshop_v305_info_content($lang, 'about')) {
        WP_CLI::warning('Preserved the custom About content for ' . $lang . '.');
        continue;
    }
    $pages[$lang] = $page;
}
if (!$pages) {
    WP_CLI::success('No About pages needed migration.');
    return;
}

require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

$images = [];
foreach (['spices' => 'veikala-garsvielas.avif', 'spice-packs' => 'garsvielas.avif'] as $image => $filename) {
    $slug = pathinfo($filename, PATHINFO_FILENAME);
    $ids = get_posts([
        'post_type' => 'attachment', 'post_status' => 'inherit', 'name' => $slug,
        'numberposts' => 1, 'fields' => 'ids', 'lang' => '',
    ]);
    $id = (int) ($ids[0] ?? 0);
    if (!$id) {
        $temp = wp_tempnam($filename);
        if (!$temp || !copy(dirname(__DIR__) . '/assets/brand/' . $filename, $temp)) {
            WP_CLI::error('Cannot prepare ' . $filename . '.');
        }
        $id = media_handle_sideload(['name' => $filename, 'tmp_name' => $temp], 0);
        if (is_wp_error($id)) {
            wp_delete_file($temp);
            WP_CLI::error($id->get_error_message());
        }
    }
    $url = wp_get_attachment_image_url($id, 'full');
    if (!$url) {
        WP_CLI::error('Cannot find the image for ' . $slug . '.');
    }
    if ($image === 'spice-packs') {
        update_post_meta($id, '_gb_guide_asset', $filename);
    }
    $images[$image] = ['id' => $id, 'url' => $url];
}

$heading = static fn (string $text): string => '<!-- wp:heading --><h2 class="wp-block-heading">' . esc_html($text) . '</h2><!-- /wp:heading -->';
$paragraph = static fn (string $text): string => '<!-- wp:paragraph --><p>' . esc_html($text) . '</p><!-- /wp:paragraph -->';
$button = static fn (string $label, string $url): string => '<!-- wp:buttons --><div class="wp-block-buttons">'
    . '<!-- wp:button --><div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="' . esc_url($url) . '">'
    . esc_html($label) . '</a></div><!-- /wp:button --></div><!-- /wp:buttons -->';

$media_text = static function (array $image, string $alt, string $class, string $content, bool $media_right = false): string {
    $attrs = ['mediaId' => $image['id'], 'mediaType' => 'image', 'mediaSizeSlug' => 'full', 'className' => $class];
    if ($media_right) {
        $attrs['mediaPosition'] = 'right';
    }
    $figure = '<figure class="wp-block-media-text__media"><img src="' . esc_url($image['url']) . '" alt="' . esc_attr($alt) . '" class="wp-image-' . $image['id'] . ' size-full"/></figure>';
    $copy = '<div class="wp-block-media-text__content">' . $content . '</div>';
    return '<!-- wp:media-text ' . serialize_block_attributes($attrs) . ' -->'
        . '<div class="wp-block-media-text' . ($media_right ? ' has-media-on-the-right' : '') . ' is-stacked-on-mobile ' . esc_attr($class) . '">'
        . ($media_right ? $copy . $figure : $figure . $copy) . '</div><!-- /wp:media-text -->';
};

foreach ($pages as $lang => $page) {
    $text = static fn (string $lv, string $en, string $ru): string => garsu_bukete_text($lv, $en, $ru, '', $lang);
    $intro = $heading($text('Garšas ikdienai un svētkiem', 'Flavours for everyday meals and special occasions', 'Вкусы для будней и праздников'))
        . $paragraph($text(
            'Garšu buķete ir garšvielu un gardumu veikals Rīgā un Jūrmalā. Piedāvājam garšvielas ikdienas maltītēm un svētku galdam.',
            'Garšu buķete is a spice and specialty food shop with locations in Riga and Jūrmala. Our range is for everyday cooking as well as special occasions.',
            'Garšu buķete — магазин специй и лакомств в Риге и Юрмале. У нас есть приправы для повседневных блюд и праздничного стола.'
        ))
        . $paragraph($text(
            'Izvēlies atsevišķas garšvielas savai receptei vai gatavu maisījumu grilēšanai, cepšanai vai marinādei.',
            'Choose individual spices for your recipe or a ready-made blend for grilling, roasting or marinating.',
            'Выбирайте отдельные специи для своего рецепта или готовые смеси для гриля, запекания и маринадов.'
        ));
    $range = $heading($text('Mūsu sortiments', 'Our range', 'Наш ассортимент'))
        . $paragraph($text(
            'Līdzās garšvielām un maisījumiem katalogā atradīsi tēju, riekstus, žāvētus augļus un Austrumu saldumus.',
            'Alongside spices and blends, the catalogue includes tea, nuts, dried fruit and Eastern sweets.',
            'Помимо специй и смесей, в каталоге есть чай, орехи, сухофрукты и восточные сладости.'
        ))
        . $button($text('Skatīt sortimentu', 'Browse the range', 'Смотреть ассортимент'), garsu_bukete_wc_page_url('shop', $lang));
    $visit = $heading($text('Kur mūs atrast', 'Where to find us', 'Где нас найти'))
        . $paragraph($text(
            'Kontaktu lapā atradīsi veikalu adreses un kontaktinformāciju jautājumiem par pasūtījumiem un vairumtirdzniecību.',
            'Visit our contact page for shop addresses or to ask about orders and wholesale enquiries.',
            'На странице контактов указаны адреса магазинов и способы связи по вопросам заказов и оптовых продаж.'
        ));

    $content = '<!-- wp:group {"tagName":"section","className":"gb-about"} --><section class="wp-block-group gb-about">'
        . $media_text($images['spices'], $text('Garšvielu burciņas Garšu buķetes veikalā', 'Jars of spices in the Garšu buķete shop', 'Баночки со специями в магазине Garšu buķete'), 'gb-about-intro', $intro, true)
        . $media_text($images['spice-packs'], $text('Garšu buķetes garšvielu maisījumu iepakojumi', 'Garšu buķete spice blend packets', 'Упаковки смесей специй Garšu buķete'), 'gb-about-range', $range)
        . '<!-- wp:group {"className":"gb-about-visit"} --><div class="wp-block-group gb-about-visit">'
        . '<!-- wp:group --><div class="wp-block-group">' . $visit . '</div><!-- /wp:group -->'
        . $button($text('Veikalu adreses un kontakti', 'Shop addresses and contact', 'Адреса магазинов и контакты'), garsu_bukete_post_url($contact->ID, $lang))
        . '</div><!-- /wp:group --></section><!-- /wp:group -->';

    if (get_post_field('post_content', $page->ID, 'raw') !== $page->post_content) {
        WP_CLI::error('The About page changed during migration for ' . $lang . '.');
    }
    $result = wp_update_post(wp_slash(['ID' => $page->ID, 'post_content' => $content]), true);
    if (is_wp_error($result) || get_post_field('post_content', $page->ID, 'raw') !== $content) {
        WP_CLI::error('Could not save and verify the About blocks for ' . $lang . '.');
    }
    WP_CLI::log('Updated ' . get_permalink($page->ID));
}
