<?php
defined('ABSPATH') || exit;

function garsu_bukete_contact_cta_blocks(?string $language = null): string {
    $heading = garsu_bukete_text('Jautājumi par precēm vai pasūtījumu?', 'Questions about products or an order?', 'Есть вопросы о товарах или заказе?', '', $language);
    $button = garsu_bukete_text('Sazinieties ar mums', 'Contact us', 'Связаться с нами', '', $language);
    $url = garsu_bukete_post_url(9, $language);
    if ($url === '') {
        return '';
    }

    ob_start();
    ?>
<!-- wp:group {"tagName":"section","className":"gb-wrap gb-contact-cta","layout":{"type":"default"}} -->
<section class="wp-block-group gb-wrap gb-contact-cta">
<!-- wp:heading -->
<h2 class="wp-block-heading"><?php echo garsu_bukete_two_tone_heading($heading); ?></h2>
<!-- /wp:heading -->
<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url($url); ?>"><?php echo esc_html($button); ?></a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons -->
</section>
<!-- /wp:group -->
    <?php
    return trim(ob_get_clean());
}

function garsu_bukete_stores_heading_blocks(string $heading, ?string $language = null): string {
    $label = garsu_bukete_text('Par mums', 'About us', 'О нас', '', $language);
    $url = garsu_bukete_post_url(5, $language);

    return '<!-- wp:group {"className":"gb-stores-heading","layout":{"type":"default"}} -->' . "\n"
        . '<div class="wp-block-group gb-stores-heading">' . "\n"
        . $heading . "\n"
        . '<!-- wp:buttons -->' . "\n"
        . '<div class="wp-block-buttons"><!-- wp:button -->' . "\n"
        . '<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="'
        . esc_url($url) . '">' . esc_html($label) . '</a></div>' . "\n"
        . '<!-- /wp:button --></div>' . "\n"
        . '<!-- /wp:buttons -->' . "\n"
        . '</div><!-- /wp:group -->';
}

function garsu_bukete_featured_sale_slider(?string $language = null, ?array $selected_products = null, string $monthly_title = ''): string {
    if (!class_exists('WooCommerce') || !function_exists('wc_get_product')) {
        return '';
    }

    $text = static fn ($lv, $en, $ru) => garsu_bukete_text($lv, $en, $ru, '', $language);
    $products = $selected_products;
    if ($products === null) {
        $demo_ids = array_filter(array_map('absint', explode(',', (string) get_option('wpbbshop_demo_sale_product_ids', ''))));
        $popular_products = wc_get_products([
            'limit' => 8,
            'status' => 'publish',
            'orderby' => 'popularity',
            'order' => 'DESC',
            'return' => 'objects',
        ]);
        $popular_ids = array_map(static fn ($product) => $product->get_id(), $popular_products);
        $ids = array_slice(array_values(array_unique(array_merge($demo_ids, $popular_ids))), 0, 10);
        $products = [];
        foreach ($ids as $id) {
            $product = wc_get_product($id);
            if (!$product || !$product->is_visible() || ($monthly_title !== '' && (float) $product->get_price() <= 0)) {
                continue;
            }

            $products[] = $product;
        }
    }

    if (!$products) {
        return '';
    }

    $shop_url = garsu_bukete_wc_page_url('shop', $language);
    ob_start(); ?>
    <section class="gb-featured-slider<?php echo $monthly_title !== '' ? ' gb-monthly-offer' : ''; ?>" aria-labelledby="gb-featured-products-title">
        <div class="gb-wrap">
            <div class="gb-featured-slider__head">
                <?php if ($monthly_title !== '') : ?>
                    <h2 id="gb-featured-products-title"><?php echo garsu_bukete_two_tone_heading($monthly_title); ?></h2>
                <?php else : ?>
                    <!-- wp:heading {"anchor":"gb-featured-products-title"} -->
                    <h2 class="wp-block-heading" id="gb-featured-products-title"><?php echo garsu_bukete_two_tone_heading($text('Populārākās preces', 'Popular products', 'Популярные товары')); ?></h2>
                    <!-- /wp:heading -->
                <?php endif; ?>
                <a class="gb-featured-slider__all" href="<?php echo esc_url($shop_url); ?>"><?php echo esc_html($text('Visi produkti', 'All products', 'Все товары')); ?> <span aria-hidden="true">→</span></a>
            </div>
            <div class="gb-featured-products-swiper wpbb-swiper-block wpbb-swiper--cards" data-swiper="1" data-slides="4" data-slides-tablet="2" data-slides-mobile="1" data-space="16" data-loop="0" data-rewind="1" data-autoplay="0">
                <div class="swiper">
                    <div class="swiper-wrapper">
                        <?php foreach ($products as $product) :
                            $product_id = $product->get_id();
                            $image_id = absint($product->get_image_id());
                            $image = $image_id
                                ? wp_get_attachment_image($image_id, 'woocommerce_thumbnail', false, ['loading' => 'lazy'])
                                : '<img src="' . esc_url(garsu_bukete_asset('garsu-bukete-spices.webp')) . '" alt="' . esc_attr($product->get_name()) . '" loading="lazy">';
                            $current_price = (float) wc_get_price_to_display($product);
                            $regular_price = $product->is_type('variable')
                                ? (float) $product->get_variation_regular_price('min', true)
                                : (float) wc_get_price_to_display($product, ['price' => $product->get_regular_price()]);
                            ?>
                            <div class="swiper-slide">
                                <article class="gb-home-product-card">
                                    <a class="gb-home-product-card__image" href="<?php echo esc_url(get_permalink($product_id)); ?>">
                                        <?php if (function_exists('wpbbshop_sale_badge')) : ?><?php echo wpbbshop_sale_badge($product); ?><?php endif; ?>
                                        <?php echo $image; ?>
                                    </a>
                                    <div class="gb-home-product-card__body">
                                        <p class="gb-home-product-card__category"><?php echo wp_kses_post(wc_get_product_category_list($product_id, ', ')); ?></p>
                                        <h3><a href="<?php echo esc_url(get_permalink($product_id)); ?>"><?php echo esc_html($product->get_name()); ?></a></h3>
                                        <p class="gb-home-product-card__price">
                                            <?php if ($product->is_on_sale() && $regular_price > $current_price) : ?>
                                                <del><?php echo wp_kses_post(wc_price($regular_price)); ?></del>
                                                <ins><?php echo wp_kses_post(wc_price($current_price)); ?></ins>
                                            <?php else : ?>
                                                <?php echo wp_kses_post(wc_price($current_price)); ?>
                                            <?php endif; ?>
                                        </p>
                                        <a class="gb-home-product-card__button" href="<?php echo esc_url(get_permalink($product_id)); ?>"><?php echo esc_html($text('Apskatīt preci', 'View product', 'Посмотреть товар')); ?></a>
                                    </div>
                                </article>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="swiper-pagination" aria-label="<?php echo esc_attr($text('Produktu lapas', 'Product pages', 'Страницы товаров')); ?>"></div>
                    <button class="swiper-button-prev" type="button" aria-label="<?php echo esc_attr($text('Iepriekšējās preces', 'Previous products', 'Предыдущие товары')); ?>"></button>
                    <button class="swiper-button-next" type="button" aria-label="<?php echo esc_attr($text('Nākamās preces', 'Next products', 'Следующие товары')); ?>"></button>
                </div>
            </div>
        </div>
    </section>
    <?php return trim(ob_get_clean());
}

function garsu_bukete_home_blocks(?string $language = null): string {
    $text = static fn ($lv, $en, $ru, $option = '') => garsu_bukete_text($lv, $en, $ru, $option, $language);
    $shop = garsu_bukete_wc_page_url('shop', $language);
    $range_title = $text('Mūsu sortiments', 'Our range', 'Наш ассортимент', 'range_title');
    $range_button = $text('Apskatīt sortimentu', 'Explore the range', 'Посмотреть ассортимент', 'hero_button');
    $hero_id = absint(garsu_bukete_option('hero_image_id'));
    $hero_image = ($hero_id ? wp_get_attachment_image_url($hero_id, 'full') : false) ?: garsu_bukete_asset('garsu-bukete-spices.webp');
    $hero_alt = $text('Garšvielu plaukts veikalā Garšu buķete', 'Spice shelves at Garšu buķete', 'Полки со специями в Garšu buķete');
    $meal_id = absint(garsu_bukete_option('feature_image_id'));
    $meal_image = ($meal_id ? wp_get_attachment_image_url($meal_id, 'full') : false) ?: garsu_bukete_asset('garsu-bukete-meal.webp');
    $meal_alt = $text('Grilēta gaļa ar tomātiem un sparģeļiem', 'Grilled meat with tomatoes and asparagus', 'Мясо на гриле с томатами и спаржей');
    $badges = [
        'no-salt' => $text('Bez sāls', 'No salt', 'Без соли'),
        'no-additives' => $text('Bez E vielām', 'No E-number additives', 'Без Е-добавок'),
        'naturally-grown' => $text('Audzēts dabīgi', 'Naturally grown', 'Выращено естественным путём'),
    ];
    $swiper = [
        'className' => 'gb-home-swiper',
        'demoStyle' => 'hero',
        'spaceBetween' => 0,
        'effect' => 'fade',
        'speed' => 1100,
        'autoplay' => false,
        'slides' => [
            [
                'type' => 'packaging',
                'image' => garsu_bukete_asset('garsu-bukete-chef.webp'),
                'title' => $text('Garšu buķete — garšvielu maisījums gaļas ēdieniem', 'Garšu buķete — seasoning blend for meat dishes', 'Garšu buķete — смесь приправ для мясных блюд'),
                'text' => $text('Izgatavots pēc senas uzbeku receptes.', 'Made using an old Uzbek recipe.', 'Изготовлено по старинному узбекскому рецепту.'),
            ],
            [
                'type' => 'hero',
                'image' => garsu_bukete_asset('garsu-bukete-spices.webp'),
                'title' => $text('Mūsu veikala preču sortiments', 'Our shop’s full range', 'Наш ассортимент специй и лакомств'),
                'text' => $text('Garšvielas, tēja, rieksti un citi gardumi.', 'Spices, teas, nuts and other treats.', 'Специи, чай, орехи и другие лакомства.'),
                'buttonText' => $range_button,
            ],
        ],
    ];

    ob_start();
    ?>
<!-- wp:group {"tagName":"main","className":"gb-home","layout":{"type":"default"}} -->
<main class="wp-block-group gb-home">
<!-- wp:group {"className":"gb-home-banner","layout":{"type":"default"}} -->
<div class="wp-block-group gb-home-banner">
<?php echo serialize_block(['blockName' => 'wpbb/swiper', 'attrs' => $swiper, 'innerBlocks' => [], 'innerContent' => []]); ?>
</div>
<!-- /wp:group -->

<!-- wp:media-text {"mediaPosition":"right","mediaType":"image","className":"gb-wrap gb-hero"} -->
<div class="wp-block-media-text has-media-on-the-right is-stacked-on-mobile gb-wrap gb-hero"><div class="wp-block-media-text__content">
<!-- wp:paragraph {"className":"gb-kicker"} -->
<p class="gb-kicker">Garšu buķete</p>
<!-- /wp:paragraph -->
<!-- wp:heading {"level":1} -->
<h1 class="wp-block-heading"><?php echo garsu_bukete_hero_heading($text('Garšvielas, kas iedvesmo gatavot', 'Spices that inspire you to cook', 'Специи, которые вдохновляют готовить', 'hero_title')); ?></h1>
<!-- /wp:heading -->
<!-- wp:paragraph {"className":"gb-lead"} -->
<p class="gb-lead"><?php echo esc_html($text('Garšvielas, maisījumi, tēja un gardumi ikdienas maltītēm un īpašiem brīžiem.', 'Spices, blends, tea and treats for everyday meals and special occasions.', 'Специи, смеси, чай и лакомства для повседневных блюд и особых случаев.', 'hero_subtitle')); ?></p>
<!-- /wp:paragraph -->
<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button {"className":"gb-intro-button"} -->
<div class="wp-block-button gb-intro-button"><a class="wp-block-button__link wp-element-button" href="#sortiments"><?php echo esc_html($range_button); ?></a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons -->
</div><figure class="wp-block-media-text__media"><img src="<?php echo esc_url($hero_image); ?>" alt="<?php echo esc_attr($hero_alt); ?>"/></figure></div>
<!-- /wp:media-text -->

<!-- wp:media-text {"mediaType":"image","className":"gb-wrap gb-feature"} -->
<div class="wp-block-media-text is-stacked-on-mobile gb-wrap gb-feature"><figure class="wp-block-media-text__media"><img src="<?php echo esc_url($meal_image); ?>" alt="<?php echo esc_attr($meal_alt); ?>"/></figure><div class="wp-block-media-text__content">
<!-- wp:paragraph {"className":"gb-kicker"} -->
<p class="gb-kicker">Garšu buķete</p>
<!-- /wp:paragraph -->
<!-- wp:heading -->
<h2 class="wp-block-heading"><?php echo garsu_bukete_two_tone_heading($text('Garšvielas ikvienai maltītei', 'The right spice for every meal', 'Специи для каждого блюда', 'feature_title')); ?></h2>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p><?php echo esc_html($text('Atklājiet rūpīgi atlasītus garšvielu maisījumus un iedvesmu jaunām garšām.', 'Discover carefully selected spice blends and inspiration for new flavours.', 'Откройте для себя тщательно подобранные смеси специй и новые вкусы.', 'feature_text')); ?></p>
<!-- /wp:paragraph -->
<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button {"className":"gb-feature-button"} -->
<div class="wp-block-button gb-feature-button"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url($shop); ?>"><?php echo esc_html($text('Skatīt katalogu', 'Browse the catalogue', 'Перейти в каталог')); ?></a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons -->
</div></div>
<!-- /wp:media-text -->

<!-- wp:group {"className":"gb-wrap gb-quality-badges","layout":{"type":"default"}} -->
<div class="wp-block-group gb-wrap gb-quality-badges">
<?php foreach ($badges as $file => $label) : ?>
<!-- wp:image -->
<figure class="wp-block-image"><img src="<?php echo esc_url(garsu_bukete_asset('garsu-bukete-' . $file . '.webp')); ?>" alt=""/><figcaption class="wp-element-caption"><?php echo esc_html($label); ?></figcaption></figure>
<!-- /wp:image -->
<?php endforeach; ?>
</div>
<!-- /wp:group -->

<!-- wp:group {"tagName":"section","anchor":"sortiments","className":"gb-range","layout":{"type":"default"}} -->
<section class="wp-block-group gb-range" id="sortiments">
<!-- wp:group {"className":"gb-wrap","layout":{"type":"default"}} -->
<div class="wp-block-group gb-wrap">
<!-- wp:group {"className":"gb-section-head","layout":{"type":"default"}} -->
<div class="wp-block-group gb-section-head">
<!-- wp:heading -->
<h2 class="wp-block-heading"><?php echo garsu_bukete_two_tone_heading($range_title); ?></h2>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p><a href="<?php echo esc_url($shop); ?>"><?php echo esc_html($text('Preču katalogs', 'Product catalogue', 'Каталог товаров')); ?> →</a></p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
<!-- wp:shortcode -->
[garsu_bukete_category_grid]
<!-- /wp:shortcode -->
</div>
<!-- /wp:group -->
</section>
<!-- /wp:group -->

<?php echo garsu_bukete_featured_sale_slider($language); ?>

<!-- wp:group {"tagName":"section","anchor":"veikali","className":"gb-wrap gb-stores","layout":{"type":"default"}} -->
<section class="wp-block-group gb-wrap gb-stores" id="veikali">
<?php
$stores_heading = '<!-- wp:heading -->' . "\n" . '<h2 class="wp-block-heading">'
    . garsu_bukete_two_tone_heading($text('Mūsu veikali', 'Our shops', 'Наши магазины', 'stores_title'))
    . '</h2>' . "\n" . '<!-- /wp:heading -->';
echo garsu_bukete_stores_heading_blocks($stores_heading, $language);
?>
<!-- wp:group {"className":"gb-store-grid","layout":{"type":"default"}} -->
<div class="wp-block-group gb-store-grid">
<?php for ($number = 1; $number <= 3; $number++) :
    $name = garsu_bukete_option('store_' . $number . '_name');
    $address = garsu_bukete_option('store_' . $number . '_address');
    if ($name === '' && $address === '') {
        continue;
    }
    ?>
<!-- wp:paragraph -->
<p><strong><?php echo esc_html($name); ?></strong><br><?php echo esc_html($address); ?></p>
<!-- /wp:paragraph -->
<?php endfor; ?>
</div>
<!-- /wp:group -->
<?php
$address = garsu_bukete_option('wholesale_address');
$phones = garsu_bukete_phones('gb_wholesale_phones');
$email = sanitize_email(garsu_bukete_option('wholesale_email'));
if ($address || $phones || $email) :
    ?>
<!-- wp:group {"className":"gb-wholesale","layout":{"type":"default"}} -->
<div class="wp-block-group gb-wholesale">
<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading"><?php echo esc_html($text('Vairumtirdzniecība', 'Wholesale', 'Оптовые продажи')); ?></h3>
<!-- /wp:heading -->
<div class="gb-wholesale-contact">
    <?php if ($address) : ?><span><?php echo esc_html($address); ?></span><?php endif; ?>
    [garsu_bukete_wholesale_phones]
    <?php if ($email) : ?><a href="mailto:<?php echo esc_attr($email); ?>"><?php echo esc_html($email); ?></a><?php endif; ?>
</div>
</div>
<!-- /wp:group -->
<?php endif; ?>
</section>
<!-- /wp:group -->
</main>
<!-- /wp:group -->
    <?php
    return trim(ob_get_clean()) . "\n\n" . garsu_bukete_home_news_blocks($language) . "\n\n" . garsu_bukete_contact_cta_blocks($language);
}

function garsu_bukete_render_monthly_offer(string $content): string {
    $section = '~<section class="gb-featured-slider" aria-labelledby="gb-featured-products-title">.*?</section>~s';
    if (!preg_match($section, $content)) {
        return $content;
    }

    $settings = wpbbshop_v333_monthly_get_settings();
    if (!wpbbshop_v333_monthly_is_active($settings)) {
        return $content;
    }

    $language = function_exists('pll_current_language') ? pll_current_language('slug') : '';
    $language = $language ?: 'lv';
    $products = wpbbshop_v333_monthly_product_ids($settings)
        ? wpbbshop_v333_monthly_selected_products($settings, $language)
        : null;
    $offer = garsu_bukete_featured_sale_slider($language, $products, wpbbshop_v333_monthly_title($settings, $language));
    return $offer === '' ? $content : preg_replace_callback($section, static fn () => $offer, $content, 1);
}

add_filter('the_content', static function (string $content): string {
    return is_front_page() && is_main_query() && in_the_loop() && !doing_filter('get_the_excerpt')
        ? garsu_bukete_render_monthly_offer($content)
        : $content;
}, 7);

add_action('init', static function () {
    add_shortcode('garsu_bukete_category_grid', 'garsu_bukete_category_grid');
    add_shortcode('garsu_bukete_wholesale_phones', static function (): string {
        return implode('', array_map('garsu_bukete_phone_link', garsu_bukete_phones('gb_wholesale_phones')));
    });
});

add_filter('render_block_core/button', static function (string $html, array $block): string {
    $classes = preg_split('/\s+/', $block['attrs']['className'] ?? '', -1, PREG_SPLIT_NO_EMPTY);
    if (in_array('gb-feature-button', $classes, true)) {
        // Older homepages stored the arrow in the label. CSS supplies the button icon.
        $html = preg_replace('/\s*(?:→|&rarr;|&#8594;)(?=\s*<\/a>)/u', '', $html);
    }
    return $html;
}, 10, 2);

add_filter('render_block_core/media-text', static function (string $html, array $block): string {
    $classes = explode(' ', $block['attrs']['className'] ?? '');
    if (!in_array('gb-hero', $classes, true)) {
        return $html;
    }

    $ring = '<svg class="gb-intro-ring" viewBox="0 0 100 100" aria-hidden="true" focusable="false">'
        . '<circle class="gb-intro-ring-track" cx="50" cy="50" r="50" vector-effect="non-scaling-stroke"/>'
        . '<circle class="gb-intro-ring-progress" cx="50" cy="50" r="50" pathLength="100" vector-effect="non-scaling-stroke"/>'
        . '</svg>';

    return str_replace('</figure>', $ring . '</figure>', $html);
}, 10, 2);

add_filter('render_block_data', static function (array $block): array {
    if ($block['blockName'] !== 'wpbb/swiper' || ($block['attrs']['className'] ?? '') !== 'gb-home-swiper') {
        return $block;
    }

    foreach ($block['attrs']['slides'] ?? [] as $index => $slide) {
        if (($slide['type'] ?? '') !== 'hero') {
            continue;
        }

        if (!empty($slide['buttonText']) && empty($slide['buttonUrl'])) {
            $slide['buttonUrl'] = garsu_bukete_wc_page_url('shop');
        }
        unset($slide['secondaryText'], $slide['secondaryUrl']);
        $block['attrs']['slides'][$index] = $slide;
    }
    return $block;
});

add_filter('render_block_wpbb/swiper', static function (string $html, array $block): string {
    $is_home_hero = ($block['attrs']['className'] ?? '') === 'gb-home-swiper';

    foreach ($block['attrs']['slides'] ?? [] as $index => $slide) {
        $image = esc_url($slide['image'] ?? '');
        if ($image !== '') {
            $alt = sanitize_text_field($slide['imageAlt'] ?? $slide['alt'] ?? '');
            if ($is_home_hero && $alt === '') {
                $alt = $index === 0
                    ? garsu_bukete_text('Šefpavāre gatavo ar garšvielām', 'A chef prepares food with spices', 'Повар готовит блюдо со специями')
                    : garsu_bukete_text('Garšvielas un garšvielu maisījumi', 'Spices and seasoning blends', 'Специи и смеси приправ');
            } elseif ($alt === '') {
                $alt = sanitize_text_field($slide['title'] ?? '');
            }

            if ($alt !== '') {
                $loading = $index === 0 ? 'eager' : 'lazy';
                $attributes = ' src="' . $image . '" alt="' . esc_attr($alt) . '" loading="' . $loading . '" decoding="async"';
                if ($is_home_hero && $index === 0) {
                    $attributes .= ' fetchpriority="high"';
                    $theme_uri = trailingslashit(get_stylesheet_directory_uri());
                    if (strpos($image, $theme_uri) === 0) {
                        $relative_path = rawurldecode(substr($image, strlen($theme_uri)));
                        $image_path = get_stylesheet_directory() . '/' . ltrim($relative_path, '/');
                        if (is_file($image_path)) {
                            $dimensions = getimagesize($image_path);
                            if (is_array($dimensions) && !empty($dimensions[0]) && !empty($dimensions[1])) {
                                $attributes .= ' width="' . absint($dimensions[0]) . '" height="' . absint($dimensions[1]) . '"';
                            }
                        }
                    }
                }

                $existing = '<img src="' . $image . '" alt="" loading="' . $loading . '" decoding="async">';
                $html = str_replace($existing, '<img' . $attributes . '>', $html);
            }
        }

        if (!$is_home_hero) {
            continue;
        }
        if (($slide['type'] ?? '') !== 'hero') {
            continue;
        }
        $title = sanitize_text_field($slide['title'] ?? '');
        $parts = preg_split('/\s+/u', $title, 3);
        if (count($parts) === 3) {
            $heading = '<h2 class="wpbb-swiper-slide__title">';
            $html = str_replace(
                $heading . esc_html($title) . '</h2>',
                $heading . esc_html($parts[0] . ' ' . $parts[1]) . ' <span class="wpbb-swiper-slide__title-accent">' . esc_html($parts[2]) . '</span></h2>',
                $html
            );
        }
    }

    return $html;
}, 10, 2);

add_filter('the_content', static function (string $content): string {
    if (!is_front_page() || !class_exists('WP_HTML_Tag_Processor')) {
        return $content;
    }

    $alts = [
        'garsu-bukete-chef.webp' => garsu_bukete_text('Šefpavāre gatavo ar garšvielām', 'A chef prepares food with spices', 'Повар готовит блюдо со специями'),
        'garsu-bukete-spices.webp' => garsu_bukete_text('Garšvielas un garšvielu maisījumi', 'Spices and seasoning blends', 'Специи и смеси приправ'),
        'galas-ediens.jpg' => garsu_bukete_text('Garšvielu maisījumi gaļas ēdieniem', 'Seasoning blends for meat dishes', 'Смеси приправ для мясных блюд'),
        'garsu-bukete-no-salt.webp' => garsu_bukete_text('Garšvielu maisījums bez sāls', 'Salt-free seasoning blend', 'Смесь приправ без соли'),
        'garsu-bukete-no-additives.webp' => garsu_bukete_text('Garšvielas bez E vielām', 'Spices without E-number additives', 'Специи без Е-добавок'),
        'garsu-bukete-naturally-grown.webp' => garsu_bukete_text('Dabīgi audzētas garšvielas', 'Naturally grown spices', 'Специи, выращенные естественным путём'),
        'hero-garsvielu-plaukts-768x576.webp' => garsu_bukete_text('Garšvielu plaukts Garšu buķetes veikalā', 'Spice shelves at Garšu buķete', 'Полки со специями в магазине Garšu buķete'),
        'austrumu-saldumi.jpg' => garsu_bukete_text('Austrumu saldumi un gardumi', 'Eastern sweets and treats', 'Восточные сладости и лакомства'),
        'garsu-bukete-tea.webp' => garsu_bukete_text('Tēja ikdienai un nesteidzīgai baudīšanai', 'Tea for everyday moments', 'Чай на каждый день'),
        'garsu-bukete-nuts.webp' => garsu_bukete_text('Rieksti un žāvēti augļi', 'Nuts and dried fruit', 'Орехи и сухофрукты'),
        'sudzuks.jpg' => garsu_bukete_text('Sudžuks un austrumu gardumi', 'Sudzhuk and Eastern treats', 'Суджук и восточные лакомства'),
        'garsu-bukete-grains.webp' => garsu_bukete_text('Pākšaugi un graudaugi', 'Pulses and grains', 'Бобовые и крупы'),
        'garsu-bukete-sweets.jpg' => garsu_bukete_text('Halva, lukums un citi austrumu saldumi', 'Halva, lokum and other Eastern sweets', 'Халва, лукум и другие восточные сладости'),
        'garsu-bukete-nuts.jpg' => garsu_bukete_text('Rieksti ar garšvielām', 'Nuts with spices', 'Орехи со специями'),
        'garsu-bukete-tea.jpg' => garsu_bukete_text('Tējas izlase Garšu buķetē', 'Tea selection at Garšu buķete', 'Ассортимент чая Garšu buķете'),
        'garsu-bukete-spice-packs-1024x683.webp' => garsu_bukete_text('Garšvielu maisījumi ēdienu pagatavošanai', 'Seasoning blends for cooking', 'Смеси приправ для приготовления блюд'),
        'garsu-bukete-meal.jpg' => garsu_bukete_text('Grilēta gaļa ar tomātiem un sparģeļiem', 'Grilled meat with tomatoes and asparagus', 'Мясо на гриле с томатами и спаржей'),
        'garsu-bukete-spices-1024x682.webp' => garsu_bukete_text('Garšvielas un garšvielu maisījumi', 'Spices and seasoning blends', 'Специи и смеси приправ'),
        'garsu-bukete-logo-300x300.png' => 'Garšu buķete',
    ];

    $processor = new WP_HTML_Tag_Processor($content);
    while ($processor->next_tag('IMG')) {
        $alt = trim((string) $processor->get_attribute('alt'));
        $path = wp_parse_url((string) $processor->get_attribute('src'), PHP_URL_PATH);
        $filename = $path ? strtolower(wp_basename($path)) : '';
        if ($alt === '' && isset($alts[$filename])) {
            $alt = $alts[$filename];
            $processor->set_attribute('alt', $alt);
        }
        if ($alt !== '' && !$processor->get_attribute('title')) {
            $processor->set_attribute('title', $alt);
        }
    }

    return $processor->get_updated_html();
}, 20);

add_filter('wp_get_attachment_image_attributes', static function (array $attr): array {
    if (is_admin() || !is_front_page() || !empty($attr['title']) || empty($attr['alt'])) {
        return $attr;
    }
    $attr['title'] = $attr['alt'];
    return $attr;
}, 20);

function garsu_bukete_is_legacy_home(string $content): bool {
    foreach (parse_blocks($content) as $block) {
        if (!in_array($block['blockName'], [null, 'core/shortcode'], true) ||
            !in_array(trim($block['innerHTML']), ['', '[wpbbshop_home]'], true)) {
            return false;
        }
    }

    return true;
}

function garsu_bukete_home_page_ids(): array {
    $front_id = absint(get_option('page_on_front'));
    if (!$front_id) {
        return [];
    }
    $translations = function_exists('pll_get_post_translations') ? pll_get_post_translations($front_id) : [];
    return array_unique(array_map('absint', array_merge([$front_id], array_values($translations))));
}

function garsu_bukete_migrate_home_pages(int $post_id): array {
    $home_pages = garsu_bukete_home_page_ids();
    if (!in_array($post_id, $home_pages, true)) {
        return [];
    }

    $updated = [];
    foreach ($home_pages as $id) {
        $post = get_post($id);
        if (!$post || !current_user_can('edit_post', $id) || !garsu_bukete_is_legacy_home($post->post_content)) {
            continue;
        }
        $language = function_exists('pll_get_post_language') ? (pll_get_post_language($id, 'slug') ?: null) : null;
        $result = wp_update_post([
            'ID' => $id,
            'post_content' => wp_slash(garsu_bukete_home_blocks($language)),
        ], true);
        $updated[$id] = $result;
    }

    return $updated;
}

function garsu_bukete_append_home_contact_cta(int $id) {
    $post = get_post($id);
    if (!$post || !in_array($id, garsu_bukete_home_page_ids(), true) || !current_user_can('edit_post', $id) ||
        garsu_bukete_is_legacy_home($post->post_content) || str_contains($post->post_content, 'gb-contact-cta') ||
        get_post_meta($id, '_gb_contact_cta_added', true)) {
        return null;
    }

    $language = function_exists('pll_get_post_language') ? (pll_get_post_language($id, 'slug') ?: null) : null;
    $cta = garsu_bukete_contact_cta_blocks($language);
    if ($cta === '') {
        return null;
    }
    $result = wp_update_post(['ID' => $id, 'post_content' => wp_slash($post->post_content . "\n\n" . $cta)], true);
    if (!is_wp_error($result)) {
        update_post_meta($id, '_gb_contact_cta_added', 1);
    }
    return $result;
}

add_action('load-post.php', static function () {
    $id = absint($_GET['post'] ?? 0);
    garsu_bukete_migrate_home_pages($id);
    garsu_bukete_append_home_contact_cta($id);
});
