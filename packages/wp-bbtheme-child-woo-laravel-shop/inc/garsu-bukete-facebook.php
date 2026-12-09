<?php
/** Storefront styling for the About page's BBuilder Facebook feed. */
defined('ABSPATH') || exit;

function garsu_bukete_about_facebook_block(array $block): bool {
    return !is_admin() && is_page(['par-mums', 'about-us', 'o-kompanii'])
        && ($block['blockName'] ?? '') === 'wpbb/soc-feed'
        && ($block['attrs']['platform'] ?? '') === 'facebook'
        && in_array($block['attrs']['sourceMode'] ?? 'facebook_api', ['manual', 'facebook_api'], true);
}

/**
 * Keep the manually curated About feed scrollable on a three-card desktop.
 * Supplement short lists with existing storefront artwork, not invented post URLs.
 * Editorial supplements are explicitly labeled and link to the shop profile.
 */
function garsu_bukete_about_facebook_fill(array $items, string $profile = 'https://www.facebook.com/garsubukete/'): array {
    if (count($items) >= 5) {
        return $items;
    }
    $used = [];
    foreach ($items as $item) {
        if (!is_array($item)) {
            continue;
        }
        foreach (['mediaUrl', 'media_url', 'image', 'imageUrl', 'thumbnail_url', 'thumbnailUrl', 'url'] as $key) {
            if (!empty($item[$key]) && is_string($item[$key])) {
                $used[] = basename((string) parse_url($item[$key], PHP_URL_PATH));
                break;
            }
        }
    }
    $suggestions = [
        ['garsu-bukete-spices.webp', garsu_bukete_text('Iedvesma: garšvielas ikdienas maltītēm', 'Inspiration: spices for everyday meals', 'Вдохновение: специи для повседневных блюд')],
        ['garsu-bukete-tea.webp', garsu_bukete_text('Iedvesma: tējas baudīšanas mirkļi', 'Inspiration: moments to enjoy tea', 'Вдохновение: моменты за чашкой чая')],
        ['garsu-bukete-nuts.webp', garsu_bukete_text('Iedvesma: rieksti un gardumi', 'Inspiration: nuts and treats', 'Вдохновение: орехи и лакомства')],
        ['garsu-bukete-sweets.webp', garsu_bukete_text('Iedvesma: Austrumu saldumi', 'Inspiration: Eastern sweets', 'Вдохновение: восточные сладости')],
        ['garsu-bukete-grains.webp', garsu_bukete_text('Iedvesma: graudaugi un pākšaugi', 'Inspiration: grains and pulses', 'Вдохновение: крупы и бобовые')],
    ];
    foreach ($suggestions as [$file, $caption]) {
        if (count($items) >= 5) {
            break;
        }
        if (in_array($file, $used, true) || !is_file(get_stylesheet_directory() . '/assets/brand/' . $file)) {
            continue;
        }
        $items[] = [
            'mediaUrl' => get_stylesheet_directory_uri() . '/assets/brand/' . $file,
            'caption' => $caption,
            'permalink' => $profile,
        ];
        $used[] = $file;
    }
    return $items;
}

add_filter('render_block_data', static function (array $block): array {
    if (garsu_bukete_about_facebook_block($block)) {
        $block['attrs'] = array_replace($block['attrs'], [
            'slidesDesktop' => 3, 'slidesTablet' => 2, 'slidesMobile' => 1,
            'spaceBetween' => 18, 'centered' => false, 'loop' => false,
            'autoplay' => false, 'mobileStack' => false, 'navigation' => true,
            'pagination' => true, 'showCaptions' => true,
            'imageRatio' => '16 / 10', 'cardRadius' => '12px',
        ]);
        $block['attrs']['limit'] = max(5, min(24, (int) ($block['attrs']['limit'] ?? 8)));
        if (($block['attrs']['sourceMode'] ?? '') === 'manual') {
            $items = json_decode((string) ($block['attrs']['itemsJson'] ?? ''), true);
            if (is_array($items) && $items && array_is_list($items)) {
                $items = garsu_bukete_about_facebook_fill($items);
                $json = wp_json_encode($items);
                if (is_string($json)) {
                    $block['attrs']['itemsJson'] = $json;
                }
            }
        }
    }
    return $block;
}, 20);

add_filter('render_block_wpbb/soc-feed', static function (string $html, array $block): string {
    $instagram = ($block['attrs']['platform'] ?? '') === 'instagram'
        && ($block['attrs']['customClasses'] ?? '') === 'gb-about-instagram-feed';
    if ((!$instagram && !garsu_bukete_about_facebook_block($block)) || !class_exists('WP_HTML_Tag_Processor')) {
        return $html;
    }
    // Preserve the feed renderer, its live/manual data, image attributes and actual URLs.
    // If a future BBuilder version changes its markup, keep its original output.
    $expected = substr_count($html, '<article class="wpbb-soc-feed__card">');
    if (!$expected) {
        return $html;
    }
    $read = $instagram
        ? garsu_bukete_text('Atvērt Instagram', 'Open Instagram', 'Открыть Instagram')
        : garsu_bukete_text('Lasīt Facebook', 'Read on Facebook', 'Читать в Facebook');
    $rendered = [];
    $updated = preg_replace_callback(
        '~<article class="wpbb-soc-feed__card">(?:<a\b([^>]*)>)?(<img\b[^>]*>)(?:<span class="wpbb-soc-feed__caption">(.*?)</span>)?(?(1)</a>)</article>~s',
        static function (array $m) use ($read, &$rendered): string {
            $image = new WP_HTML_Tag_Processor($m[2]);
            $image->next_tag('IMG');
            $rendered[] = ['mediaUrl' => (string) $image->get_attribute('src')];
            $title = $m[3] ?? '';
            $link = trim($m[1] ?? '');
            $body = $title !== '' ? '<h3 class="wpbb-swiper-slide__title">' . $title . '</h3>' : '';
            if ($link !== '') {
                $label = preg_match('~href="https://(?:www\.)?facebook\.com/garsubukete/?(?:\?[^"]*)?"~i', $link)
                    ? garsu_bukete_text('Atvērt Facebook', 'Open Facebook', 'Открыть Facebook') : $read;
                $body .= '<div class="wpbb-swiper-slide__actions"><a class="btn btn-primary" ' . $link . '>' . esc_html($label) . '</a></div>';
            }
            return '<article class="wpbb-swiper-slide wpbb-swiper-slide--card">'
                . '<div class="wpbb-swiper-slide__media">' . $m[2] . '</div>'
                . '<div class="wpbb-swiper-slide__content">' . $body . '</div></article>';
        }, $html, -1, $count
    );
    if ($updated === null || $count !== $expected) {
        return $html;
    }
    // Gutenberg may prepare nested block attributes before render_block_data.
    // Count the actual cards and supplement only if the rendered feed is short.
    $cards = $instagram ? $rendered : garsu_bukete_about_facebook_fill($rendered);
    $extra = '';
    foreach (array_slice($cards, count($rendered)) as $item) {
        $extra .= '<div class="swiper-slide"><article class="wpbb-swiper-slide wpbb-swiper-slide--card">'
            . '<div class="wpbb-swiper-slide__media"><img src="' . esc_url($item['mediaUrl']) . '" alt="" loading="lazy" decoding="async"></div>'
            . '<div class="wpbb-swiper-slide__content"><h3 class="wpbb-swiper-slide__title">' . esc_html($item['caption']) . '</h3>'
            . '<div class="wpbb-swiper-slide__actions"><a class="btn btn-primary" href="' . esc_url($item['permalink']) . '" target="_blank" rel="noopener noreferrer">'
            . esc_html(garsu_bukete_text('Atvērt Facebook', 'Open Facebook', 'Открыть Facebook')) . '</a></div></div></article></div>';
    }
    if ($extra !== '') {
        $end = '</article></div>';
        $position = strrpos($updated, $end);
        if ($position === false) { return $html; }
        $updated = substr_replace($updated, $extra, $position + strlen($end), 0);
    }
    $updated = preg_replace_callback(
        '~<(h[234]|div) class="wpbb-soc-feed__title">(.*?)</\1>~s',
        static function (array $m): string {
            $title = html_entity_decode(wp_strip_all_tags($m[2]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            return '<h2 class="wp-block-heading">' . garsu_bukete_two_tone_heading($title) . '</h2>';
        }, $updated, 1
    );
    if ($updated === null) { return $html; }
    $updated = preg_replace(
        '~<p class="wpbb-soc-feed__cta"><a class="btn btn-primary"([^>]*)>(.*?)</a></p>~s',
        '<div class="wp-block-buttons gb-news-all"><div class="wp-block-button"><a class="wp-block-button__link wp-element-button"$1>$2</a></div></div>',
        $updated, 1
    );
    if ($updated === null) { return $html; }
    $processor = new WP_HTML_Tag_Processor($updated);
    if (!$processor->next_tag(['tag_name' => 'SECTION', 'class_name' => 'wpbb-soc-feed'])) {
        return $html;
    }
    // Use the existing blog slider skin, not the social feed's conflicting arrow CSS.
    $processor->remove_class('wpbb-soc-feed');
    $processor->add_class('gb-about-facebook');
    $processor->add_class('gb-home-news');
    $processor->add_class('gb-about-facebook-news');
    $processor->add_class('wpbb-swiper--cards');
    $processor->add_class('wpbb-swiper--effect-slide');
    // Native scroll-snap is isolated from BBuilder's shared Swiper initializer.
    $processor->remove_attribute('data-swiper');
    $processor->set_attribute('data-gb-facebook-prev', garsu_bukete_text('Iepriekšējais', 'Previous', 'Назад'));
    $processor->set_attribute('data-gb-facebook-next', garsu_bukete_text('Nākamais', 'Next', 'Вперёд'));
    $processor->set_attribute('data-gb-facebook-page', garsu_bukete_text('Karuseļa pozīcija', 'Carousel position', 'Позиция карусели'));
    $processor->set_attribute('data-gb-facebook-track', garsu_bukete_text('Jaunumu karuselis', 'News carousel', 'Карусель новостей'));
    return $processor->get_updated_html();
}, 20, 2);

add_action('wp_enqueue_scripts', static function (): void {
    if (!is_page(['par-mums', 'about-us', 'o-kompanii'])) { return; }
    $css = '/assets/css/garsu-bukete-facebook.css';
    wp_enqueue_style('garsu-bukete-facebook', get_stylesheet_directory_uri() . $css,
        ['garsu-bukete'], (string) filemtime(get_stylesheet_directory() . $css));
    $js = '/assets/js/garsu-bukete-facebook.js';
    wp_enqueue_script('garsu-bukete-facebook', get_stylesheet_directory_uri() . $js,
        [], (string) filemtime(get_stylesheet_directory() . $js), true);
}, PHP_INT_MAX);

add_filter('render_block_wpbb/soc-feed', static function (string $html, array $block): string {
    if (!garsu_bukete_about_facebook_block($block)) {
        return $html;
    }

    $connections = (array) get_option('wpbb_soc_feed_connections', []);
    $username = ltrim(trim((string) ($connections['instagram']['username'] ?? '')), '@');
    if (!preg_match('/\A[a-z0-9._]{1,30}\z/i', $username)) {
        $username = 'garsubukete';
    }
    $profile = 'https://www.instagram.com/' . rawurlencode($username) . '/';
    $title = garsu_bukete_text('Jaunumi Instagram', 'News on Instagram', 'Новости в Instagram');
    $button = garsu_bukete_text('Atvērt Instagram', 'Open Instagram', 'Открыть Instagram');

    $feed_block = [
        'blockName' => 'wpbb/soc-feed',
        'attrs' => [
            'platform' => 'instagram',
            'sourceMode' => 'instagram_api',
            'customClasses' => 'gb-about-instagram-feed',
            'username' => $username,
            'title' => $title,
            'buttonText' => $button,
            'buttonUrl' => $profile,
            'slidesDesktop' => 3,
            'slidesTablet' => 2,
            'slidesMobile' => 1,
            'spaceBetween' => 18,
            'navigation' => true,
            'pagination' => true,
            'showCaptions' => true,
            'imageRatio' => '16 / 10',
            'cardRadius' => '12px',
        ],
        'innerBlocks' => [],
        'innerHTML' => '',
        'innerContent' => [],
    ];
    $feed = render_block($feed_block);
    if (strpos($feed, 'wpbb-swiper-slide--card') === false && strpos($feed, 'wpbb-soc-feed__card') === false) {
        $feed_block['attrs']['sourceMode'] = 'manual';
        $feed_block['attrs']['title'] = garsu_bukete_text('Iedvesma Instagram', 'Instagram inspiration', 'Вдохновение в Instagram');
        $feed_block['attrs']['itemsJson'] = wp_json_encode(garsu_bukete_about_facebook_fill([], $profile));
        $feed = render_block($feed_block);
    }

    return $html . '<div id="jaunumi-instagram">' . $feed . '</div>';
}, 30, 2);
