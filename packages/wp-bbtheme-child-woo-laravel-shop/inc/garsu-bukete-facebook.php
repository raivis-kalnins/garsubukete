<?php
/** Storefront styling for the About page's BBuilder Facebook feed. */
defined('ABSPATH') || exit;

function garsu_bukete_about_facebook_block(array $block): bool {
    return !is_admin() && is_page(['par-mums', 'about-us', 'o-kompanii'])
        && ($block['blockName'] ?? '') === 'wpbb/soc-feed'
        && ($block['attrs']['platform'] ?? '') === 'facebook'
        && in_array($block['attrs']['sourceMode'] ?? 'facebook_api', ['manual', 'facebook_api'], true);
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
    }
    return $block;
}, 20);

add_filter('render_block_wpbb/soc-feed', static function (string $html, array $block): string {
    if (!garsu_bukete_about_facebook_block($block) || !class_exists('WP_HTML_Tag_Processor')) {
        return $html;
    }
    // Preserve the feed renderer, its live/manual data, image attributes and actual URLs.
    // If a future BBuilder version changes its markup, keep its original output.
    $expected = substr_count($html, '<article class="wpbb-soc-feed__card">');
    if (!$expected) {
        return $html;
    }
    $read = garsu_bukete_text('Lasīt Facebook', 'Read on Facebook', 'Читать в Facebook');
    $updated = preg_replace_callback(
        '~<article class="wpbb-soc-feed__card">(?:<a\b([^>]*)>)?(<img\b[^>]*>)(?:<span class="wpbb-soc-feed__caption">(.*?)</span>)?(?(1)</a>)</article>~s',
        static function (array $m) use ($read): string {
            $title = $m[3] ?? '';
            $link = trim($m[1] ?? '');
            $body = $title !== '' ? '<h3 class="wpbb-swiper-slide__title">' . $title . '</h3>' : '';
            if ($link !== '') {
                $body .= '<div class="wpbb-swiper-slide__actions"><a class="btn btn-primary" ' . $link . '>' . esc_html($read) . '</a></div>';
            }
            return '<article class="wpbb-swiper-slide wpbb-swiper-slide--card">'
                . '<div class="wpbb-swiper-slide__media">' . $m[2] . '</div>'
                . '<div class="wpbb-swiper-slide__content">' . $body . '</div></article>';
        }, $html, -1, $count
    );
    if ($updated === null || $count !== $expected) {
        return $html;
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
    return $processor->get_updated_html();
}, 20, 2);

add_action('wp_enqueue_scripts', static function (): void {
    if (!is_page(['par-mums', 'about-us', 'o-kompanii'])) { return; }
    $css = '/assets/css/garsu-bukete-facebook.css';
    wp_enqueue_style('garsu-bukete-facebook', get_stylesheet_directory_uri() . $css,
        ['garsu-bukete'], (string) filemtime(get_stylesheet_directory() . $css));
}, PHP_INT_MAX);
