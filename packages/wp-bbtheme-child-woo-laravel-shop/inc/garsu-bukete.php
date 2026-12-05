<?php
/** Garšu buķete storefront and brand presentation. */
defined('ABSPATH') || exit;

function garsu_bukete_asset(string $name): string {
    return get_stylesheet_directory_uri() . '/assets/brand/' . $name;
}

function garsu_bukete_option(string $key, string $default = ''): string {
    return (string) (function_exists('wpbbshop_get_theme_option') ? wpbbshop_get_theme_option('gb_' . $key, $default) : $default);
}

function garsu_bukete_text(string $lv, string $en, string $ru, string $option = ''): string {
    $language = function_exists('pll_current_language') ? pll_current_language('slug') : 'lv';
    $language = in_array($language, ['en', 'ru'], true) ? $language : 'lv';
    if ($option !== '') {
        $custom = garsu_bukete_option($option . '_' . $language);
        if ($custom !== '') {
            return $custom;
        }
    }
    return ['en' => $en, 'ru' => $ru, 'lv' => $lv][$language];
}

function garsu_bukete_two_tone_heading(string $title): string {
    $words = preg_split('/\s+/u', trim($title), 2);
    if (!$words || count($words) < 2) {
        return esc_html($title);
    }
    return '<span class="gb-heading-prefix">' . esc_html($words[0]) . '</span> ' . esc_html($words[1]);
}

function garsu_bukete_home_url(): string {
    return function_exists('pll_home_url') ? pll_home_url() : home_url('/');
}

function garsu_bukete_post_url(int $post_id): string {
    $language = function_exists('pll_current_language') ? pll_current_language('slug') : '';
    if ($language && function_exists('pll_get_post')) {
        $translated_id = absint(pll_get_post($post_id, $language));
        if ($translated_id) {
            $post_id = $translated_id;
        }
    }
    return (string) get_permalink($post_id);
}

function garsu_bukete_wc_page_url(string $page): string {
    if (!function_exists('wc_get_page_permalink')) {
        return home_url('/');
    }
    $language = function_exists('pll_current_language') ? pll_current_language('slug') : '';
    $page_id = function_exists('wc_get_page_id') ? absint(wc_get_page_id($page)) : 0;
    if ($language && $page_id && function_exists('pll_get_post')) {
        $translated_id = absint(pll_get_post($page_id, $language));
        if ($translated_id) {
            return (string) get_permalink($translated_id);
        }
    }
    return $page_id ? (string) get_permalink($page_id) : home_url('/');
}

function garsu_bukete_categories(): array {
    $args = [
        'taxonomy' => 'product_cat',
        'hide_empty' => false,
        'parent' => 0,
        'number' => 0,
    ];
    if (function_exists('pll_current_language')) {
        $args['lang'] = pll_current_language('slug');
    }
    $terms = get_terms($args);
    if (is_wp_error($terms) || !is_array($terms)) {
        return [];
    }
    if (function_exists('pll_current_language') && function_exists('pll_get_term_language')) {
        $language = pll_current_language('slug');
        $terms = array_values(array_filter($terms, static function ($term) use ($language): bool {
            return pll_get_term_language($term->term_id) === $language;
        }));
    }
    $category_order = [
        'garsvielas' => 10, 'spices' => 10, 'specii' => 10,
        'garsvielu-maisijumi' => 20, 'spice-mixes' => 20, 'smesi-speciy' => 20,
        'austrumu-saldumi' => 30, 'eastern-sweets' => 30, 'vostochnye-sladosti' => 30,
        'teja' => 40, 'tea' => 40, 'chai' => 40,
        'rieksti' => 50, 'nuts' => 50, 'orehi' => 50,
        'zaveti-augli' => 60, 'dried-fruit' => 60, 'suhofrukty' => 60,
        'graudaugi' => 70, 'grains' => 70, 'krupy' => 70,
        'merces' => 80, 'sauces' => 80, 'sousy' => 80,
        'kafija' => 90, 'coffee' => 90, 'kofe' => 90,
    ];
    usort($terms, static function ($first, $second) use ($category_order): int {
        $first_rank = $category_order[$first->slug] ?? 1000;
        $second_rank = $category_order[$second->slug] ?? 1000;
        return $first_rank === $second_rank ? strnatcasecmp($first->name, $second->name) : $first_rank <=> $second_rank;
    });
    return array_slice($terms, 0, 6);
}

function garsu_bukete_logo(): string {
    $options = function_exists('wpbbshop_get_theme_options') ? wpbbshop_get_theme_options() : [];
    $logo = !empty($options['logo_id']) ? absint($options['logo_id']) : 0;
    $image = $logo ? wp_get_attachment_image($logo, 'full', false, ['class' => 'gb-logo-image', 'alt' => 'Garšu buķete']) : '';
    return $image ?: '<img class="gb-logo-image" src="' . esc_url(garsu_bukete_asset('garsu-bukete-logo-transparent.png')) . '" width="256" height="256" alt="Garšu buķete">';
}

function garsu_bukete_image(string $option, string $fallback, string $size, string $alt, array $attributes = []): string {
    $id = absint(function_exists('wpbbshop_get_theme_option') ? wpbbshop_get_theme_option($option, '') : '');
    if ($id) {
        return (string) wp_get_attachment_image($id, $size, false, array_merge([
            'class' => 'gb-content-image',
            'alt' => $alt,
        ], $attributes));
    }
    return '<img class="gb-content-image" src="' . esc_url(garsu_bukete_asset($fallback)) . '" alt="' . esc_attr($alt) . '" loading="lazy">';
}

function garsu_bukete_header(): string {
    $search = garsu_bukete_text('Meklēt preces, SKU vai ID...', 'Search products, SKU or ID...', 'Поиск товаров, SKU или ID...');
    $account_url = garsu_bukete_wc_page_url('myaccount');
    $home = garsu_bukete_home_url();
    $cart_count = function_exists('WC') && WC()->cart ? WC()->cart->get_cart_contents_count() : 0;
    $cart_total = function_exists('WC') && WC()->cart ? WC()->cart->get_cart_total() : '';
    $category_terms = garsu_bukete_categories();
    $list_home = garsu_bukete_home_url();
    $wishlist_url = add_query_arg('wpbbshop_list', 'wishlist', $list_home);
    $compare_url = add_query_arg('wpbbshop_list', 'compare', $list_home);
    $wishlist_count = function_exists('wpbbshop_get_list_items') ? count(wpbbshop_get_list_items('wishlist')) : 0;
    $compare_count = function_exists('wpbbshop_get_list_items') ? count(wpbbshop_get_list_items('compare')) : 0;
    $language_options = function_exists('pll_the_languages') ? (array) pll_the_languages(['raw' => true, 'hide_if_empty' => false]) : [];
    $category_links = '';
    foreach ($category_terms as $term) {
        $url = get_term_link($term);
        if (!is_wp_error($url)) {
            $category_links .= '<a class="wpbbshop-cat-panel-item" href="' . esc_url($url) . '"><span>' . esc_html($term->name) . '</span></a>';
        }
    }
    ob_start(); ?>
    <header class="gb-header">
        <div class="gb-wrap gb-header-row">
            <a class="gb-logo" href="<?php echo esc_url($home); ?>"><?php echo garsu_bukete_logo(); ?></a>
            <button class="gb-menu-toggle" type="button" aria-expanded="false" aria-controls="gb-primary-navigation">
                <span class="gb-menu-toggle-icon" aria-hidden="true">☰</span>
                <span><?php echo esc_html(garsu_bukete_text('Izvēlne', 'Menu', 'Меню')); ?></span>
            </button>
            <nav class="gb-nav" id="gb-primary-navigation" aria-label="<?php echo esc_attr(garsu_bukete_text('Galvenā izvēlne', 'Main navigation', 'Главное меню')); ?>">
                <?php echo function_exists('wpbbshop_nav_menu') ? wpbbshop_nav_menu('primary', [
                    garsu_bukete_text('Sortiments', 'Range', 'Ассортимент') => $home . '#sortiments',
                    garsu_bukete_text('Veikali', 'Shops', 'Магазины') => $home . '#veikali',
                ]) : ''; ?>
                <?php if ($category_links) : ?>
                    <details class="gb-category-menu">
                        <summary><?php echo esc_html(garsu_bukete_text('Kategorijas', 'Categories', 'Категории')); ?></summary>
                        <div class="gb-category-menu-panel"><?php echo $category_links; ?></div>
                    </details>
                <?php endif; ?>
            </nav>
            <form class="gb-search wpbbshop-ajax-search" role="search" method="get" action="<?php echo esc_url($home); ?>" autocomplete="off">
                <div class="wpbbshop-search-field-wrap">
                    <input type="search" name="s" value="<?php echo esc_attr(get_search_query(false)); ?>" aria-label="<?php echo esc_attr($search); ?>" placeholder="<?php echo esc_attr($search); ?>">
                    <div class="wpbbshop-search-results" hidden></div>
                </div>
                <input type="hidden" name="post_type" value="product">
                <button type="submit" aria-label="<?php echo esc_attr($search); ?>"><?php echo wpbbshop_green_icon('search'); ?></button>
            </form>
            <div class="gb-header-tools">
                <a class="gb-account" href="<?php echo esc_url($account_url); ?>" aria-label="<?php echo esc_attr(garsu_bukete_text('Mans konts', 'My account', 'Мой аккаунт')); ?>" title="<?php echo esc_attr(garsu_bukete_text('Mans konts', 'My account', 'Мой аккаунт')); ?>">
                    <span class="gb-account-icon" aria-hidden="true"><?php echo function_exists('wpbbshop_header_icon_svg') ? wpbbshop_header_icon_svg('account') : '●'; ?></span>
                    <span class="gb-account-label"><?php echo esc_html(garsu_bukete_text('Mans konts', 'My account', 'Мой аккаунт')); ?></span>
                </a>
                <a class="gb-list-action" href="<?php echo esc_url($wishlist_url); ?>" aria-label="<?php echo esc_attr(garsu_bukete_text('Vēlmju saraksts', 'Wishlist', 'Список желаний')); ?>" title="<?php echo esc_attr(garsu_bukete_text('Vēlmju saraksts', 'Wishlist', 'Список желаний')); ?>">
                    <span class="gb-list-icon" aria-hidden="true"><?php echo function_exists('wpbbshop_header_icon_svg') ? wpbbshop_header_icon_svg('wishlist') : '♡'; ?></span>
                    <span class="gb-list-label"><?php echo esc_html(garsu_bukete_text('Vēlmes', 'Wishlist', 'Избранное')); ?></span>
                    <span class="wpbbshop-wishlist-count gb-list-count"><?php echo (int) $wishlist_count; ?></span>
                </a>
                <a class="gb-list-action" href="<?php echo esc_url($compare_url); ?>" aria-label="<?php echo esc_attr(garsu_bukete_text('Salīdzināt preces', 'Compare products', 'Сравнить товары')); ?>" title="<?php echo esc_attr(garsu_bukete_text('Salīdzināt preces', 'Compare products', 'Сравнить товары')); ?>">
                    <span class="gb-list-icon" aria-hidden="true"><?php echo function_exists('wpbbshop_header_icon_svg') ? wpbbshop_header_icon_svg('compare') : '⇄'; ?></span>
                    <span class="gb-list-label"><?php echo esc_html(garsu_bukete_text('Salīdzināt', 'Compare', 'Сравнить')); ?></span>
                    <span class="wpbbshop-compare-count gb-list-count"><?php echo (int) $compare_count; ?></span>
                </a>
                <?php if ($language_options) : ?>
                    <nav class="gb-languages" aria-label="<?php echo esc_attr(garsu_bukete_text('Valoda', 'Language', 'Язык')); ?>">
                        <details class="gb-language-menu">
                            <summary aria-label="<?php echo esc_attr(garsu_bukete_text('Izvēlēties valodu', 'Choose language', 'Выбрать язык')); ?>">
                                <?php echo esc_html(strtoupper(function_exists('pll_current_language') ? pll_current_language('slug') : 'lv')); ?>
                            </summary>
                            <div class="gb-language-menu-panel">
                                <?php foreach ($language_options as $language) : ?>
                                    <a lang="<?php echo esc_attr($language['slug']); ?>" hreflang="<?php echo esc_attr($language['slug']); ?>" href="<?php echo esc_url($language['url']); ?>"<?php if (!empty($language['current_lang'])) : ?> aria-current="page"<?php endif; ?>>
                                        <span class="gb-language-code"><?php echo esc_html(strtoupper($language['slug'])); ?></span>
                                        <span><?php echo esc_html($language['name'] ?? strtoupper($language['slug'])); ?></span>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </details>
                    </nav>
                <?php endif; ?>
                <?php if (function_exists('wc_get_cart_url')) : ?>
                    <button class="gb-cart wpbbshop-mini-cart-toggle" type="button" aria-expanded="false" aria-controls="wpbbshop-mini-cart-panel">
                        <?php echo esc_html(garsu_bukete_text('Grozs', 'Cart', 'Корзина')); ?>
                        <span class="wpbbshop-cart-count"><?php echo (int) $cart_count; ?></span>
                        <strong class="wpbbshop-cart-total"><?php echo wp_kses_post($cart_total); ?></strong>
                    </button>
                <?php endif; ?>
            </div>
        </div>
        <?php if (function_exists('wpbbshop_mini_cart_html')) { echo wpbbshop_mini_cart_html(); } ?>
    </header>
    <?php return ob_get_clean();
}

function garsu_bukete_home_banner(string $shop): string {
    if (!WP_Block_Type_Registry::get_instance()->is_registered('wpbb/swiper')) {
        return '';
    }

    $slides = [
        [
            'type' => 'hero',
            'image' => garsu_bukete_asset('garsu-bukete-chef.webp'),
            'title' => garsu_bukete_text('Garšvielu maisījums', 'Seasoning blend', 'Смесь приправ'),
            'titleAccent' => garsu_bukete_text('gaļas ēdieniem', 'for meat dishes', 'для мясных блюд'),
            'text' => garsu_bukete_text('Garšvielu maisījums cepšanai, grilēšanai un marinādēm.', 'A spice blend for roasting, grilling and marinades.', 'Смесь специй для запекания, гриля и маринадов.'),
            'buttonText' => garsu_bukete_text('Preču katalogs', 'Product catalogue', 'Каталог товаров'),
            'buttonUrl' => $shop,
        ],
        [
            'type' => 'hero',
            'image' => garsu_bukete_asset('garsu-bukete-spices.webp'),
            'title' => garsu_bukete_text('Mūsu veikala', 'Our shop’s', 'Наш ассортимент'),
            'titleAccent' => garsu_bukete_text('preču sortiments', 'full range', 'специй и лакомств'),
            'text' => garsu_bukete_text('Garšvielas, tēja, rieksti un citi gardumi.', 'Spices, teas, nuts and other treats.', 'Специи, чай, орехи и другие лакомства.'),
            'buttonText' => garsu_bukete_text('Apskatīt sortimentu', 'Explore the range', 'Посмотреть ассортимент', 'hero_button'),
            'buttonUrl' => '#sortiments',
        ],
    ];
    $headings = [];
    $opening_tag = '<h2 class="wpbb-swiper-slide__title">';
    foreach ($slides as &$slide) {
        $title = esc_html($slide['title']);
        $accent = esc_html($slide['titleAccent']);
        $slide['title'] .= ' ' . $slide['titleAccent'];
        unset($slide['titleAccent']);

        $headings[$opening_tag . $title . ' ' . $accent . '</h2>'] = $opening_tag
            . $title . ' <span class="wpbb-swiper-slide__title-accent">' . $accent . '</span></h2>';
    }
    unset($slide);

    $script = '/assets/js/garsu-bukete-banner.js';
    wp_enqueue_script('garsu-bukete-banner', get_stylesheet_directory_uri() . $script, ['wpbb-swiper-init'], (string) filemtime(get_stylesheet_directory() . $script), true);

    $banner = render_block([
        'blockName' => 'wpbb/swiper',
        'attrs' => [
            'demoStyle' => 'hero',
            'spaceBetween' => 0,
            'effect' => 'fade',
            'speed' => 1100,
            'autoplay' => true,
            'autoplayDelay' => 8500,
            'slides' => $slides,
        ],
        'innerBlocks' => [],
        'innerHTML' => '',
        'innerContent' => [],
    ]);

    return strtr($banner, $headings) . '<div class="wpbb-swiper-progress" aria-hidden="true"></div>';
}

function garsu_bukete_home(): string {
    $shop = garsu_bukete_wc_page_url('shop');
    $terms = garsu_bukete_categories();
    $stores = [];
    foreach ([1, 2, 3] as $number) {
        $name = garsu_bukete_option('store_' . $number . '_name');
        $address = garsu_bukete_option('store_' . $number . '_address');
        if ($name !== '' || $address !== '') {
            $stores[] = [$name, $address];
        }
    }
    $phones = preg_split('/\r\n|\r|\n/', garsu_bukete_option('wholesale_phones'));
    ob_start(); ?>
    <main class="gb-home">
        <div class="gb-home-banner"><?php echo garsu_bukete_home_banner($shop); ?></div>
        <section class="gb-wrap gb-hero">
            <div class="gb-hero-copy">
                <p class="gb-kicker">Garšu buķete</p>
                <h1><?php echo esc_html(garsu_bukete_text('Garšvielas, kas iedvesmo gatavot', 'Spices that inspire you to cook', 'Специи, которые вдохновляют готовить', 'hero_title')); ?></h1>
                <p class="gb-lead"><?php echo esc_html(garsu_bukete_text('Garšvielas, maisījumi, tēja un gardumi ikdienas maltītēm un īpašiem brīžiem.', 'Spices, blends, tea and treats for everyday meals and special occasions.', 'Специи, смеси, чай и лакомства для повседневных блюд и особых случаев.', 'hero_subtitle')); ?></p>
                <a class="gb-button" href="#sortiments"><?php echo esc_html(garsu_bukete_text('Apskatīt sortimentu', 'Explore the range', 'Посмотреть ассортимент', 'hero_button')); ?></a>
            </div>
            <figure class="gb-hero-media">
                <?php echo garsu_bukete_image('hero_image_id', 'garsu-bukete-spices.webp', 'full', garsu_bukete_text('Garšvielu plaukts veikalā Garšu buķete', 'Spice shelves at Garšu buķete', 'Полки со специями в Garšu buķete'), ['fetchpriority' => 'high', 'loading' => 'eager', 'class' => 'gb-content-image gb-hero-image']); ?>
            </figure>
        </section>
        <section class="gb-wrap gb-feature">
            <figure class="gb-feature-media">
                <?php echo garsu_bukete_image('feature_image_id', 'garsu-bukete-spices.webp', 'large', garsu_bukete_text('Garšu buķetes garšvielu maisījumi', 'Garšu buķete spice blends', 'Смеси специй Garšu buķete'), ['class' => 'gb-content-image']); ?>
            </figure>
            <div class="gb-feature-copy">
                <p class="gb-kicker"><?php echo esc_html(garsu_bukete_text('Garšu buķete', 'Garšu buķete', 'Garšu buķete')); ?></p>
                <h2><?php echo esc_html(garsu_bukete_text('Garšvielas ikvienai maltītei', 'The right spice for every meal', 'Специи для каждого блюда', 'feature_title')); ?></h2>
                <p><?php echo esc_html(garsu_bukete_text('Atklājiet rūpīgi atlasītus garšvielu maisījumus un iedvesmu jaunām garšām.', 'Discover carefully selected spice blends and inspiration for new flavours.', 'Откройте для себя тщательно подобранные смеси специй и новые вкусы.', 'feature_text')); ?></p>
                <a class="gb-text-link" href="<?php echo esc_url($shop); ?>"><?php echo esc_html(garsu_bukete_text('Skatīt katalogu', 'Browse the catalogue', 'Перейти в каталог')); ?> <span aria-hidden="true">→</span></a>
            </div>
        </section>
        <section class="gb-range" id="sortiments">
            <div class="gb-wrap">
                <div class="gb-section-head">
                    <h2><?php echo garsu_bukete_two_tone_heading(garsu_bukete_text('Mūsu sortiments', 'Our range', 'Наш ассортимент', 'range_title')); ?></h2>
                    <?php if ($shop) : ?><a href="<?php echo esc_url($shop); ?>"><?php echo esc_html(garsu_bukete_text('Preču katalogs', 'Product catalogue', 'Каталог товаров')); ?> <span aria-hidden="true">→</span></a><?php endif; ?>
                </div>
                <div class="gb-category-grid">
                    <?php foreach ($terms as $term) :
                        $url = get_term_link($term);
                        $category_photo = match ($term->slug) {
                            'teja', 'tea', 'chai' => 'garsu-bukete-tea.webp',
                            'rieksti', 'nuts', 'orehi' => 'garsu-bukete-nuts.webp',
                            'graudaugi', 'grains', 'krupy' => 'garsu-bukete-grains.webp',
                            default => '',
                        };
                        $category_image = $category_photo
                            ? '<img class="gb-category-image" src="' . esc_url(garsu_bukete_asset($category_photo)) . '" width="480" height="480" alt="" loading="lazy">'
                            : wp_get_attachment_image(absint(get_term_meta($term->term_id, 'thumbnail_id', true)), 'medium_large', false, ['class' => 'gb-category-image', 'alt' => '', 'loading' => 'lazy']);
                        ?>
                        <article class="gb-category">
                            <?php if ($category_image) : ?><a class="gb-category-media" href="<?php echo esc_url($url); ?>" tabindex="-1" aria-hidden="true"><?php echo $category_image; ?></a><?php else : ?><div class="gb-category-placeholder" aria-hidden="true"><?php echo function_exists('wpbbshop_category_icon_html') ? wpbbshop_category_icon_html($term) : ''; ?></div><?php endif; ?>
                            <h3><?php if (!is_wp_error($url)) : ?><a href="<?php echo esc_url($url); ?>"><?php echo esc_html($term->name); ?></a><?php else : echo esc_html($term->name); endif; ?></h3>
                            <?php if (trim((string) $term->description) !== '') : ?><p><?php echo wp_kses_post(wpautop($term->description)); ?></p><?php endif; ?>
                            <?php if (!is_wp_error($url)) : ?><a class="gb-category-link" href="<?php echo esc_url($url); ?>"><?php echo esc_html(garsu_bukete_text('Apskatīt kategoriju', 'Browse category', 'Посмотреть категорию')); ?> <span aria-hidden="true">→</span></a><?php endif; ?>
                        </article>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
        <section class="gb-wrap gb-stores" id="veikali">
            <h2><?php echo garsu_bukete_two_tone_heading(garsu_bukete_text('Mūsu veikali', 'Our shops', 'Наши магазины', 'stores_title')); ?></h2>
            <div class="gb-store-grid">
                <?php foreach ($stores as [$name, $address]) : ?>
                    <div><strong><?php echo esc_html($name); ?></strong><p><?php echo esc_html($address); ?></p></div>
                <?php endforeach; ?>
            </div>
            <?php if (garsu_bukete_option('wholesale_address') || garsu_bukete_option('wholesale_phones') || garsu_bukete_option('wholesale_email')) : ?>
                <div class="gb-wholesale">
                    <h3><?php echo esc_html(garsu_bukete_text('Vairumtirdzniecība', 'Wholesale', 'Оптовые продажи')); ?></h3>
                    <?php if (garsu_bukete_option('wholesale_address')) : ?><p><?php echo esc_html(garsu_bukete_option('wholesale_address')); ?></p><?php endif; ?>
                    <?php foreach (array_filter(array_map('trim', $phones)) as $phone) : ?><a href="tel:<?php echo esc_attr(preg_replace('/[^0-9+]/', '', $phone)); ?>"><?php echo esc_html($phone); ?></a><?php endforeach; ?>
                    <?php if (garsu_bukete_option('wholesale_email')) : ?><a href="mailto:<?php echo esc_attr(sanitize_email(garsu_bukete_option('wholesale_email'))); ?>"><?php echo esc_html(garsu_bukete_option('wholesale_email')); ?></a><?php endif; ?>
                </div>
            <?php endif; ?>
        </section>
    </main>
    <?php return ob_get_clean();
}

function garsu_bukete_footer(): string {
    $details = [
        'registration_number' => garsu_bukete_option('registration_number'),
        'vat_number' => garsu_bukete_option('vat_number'),
        'bank_details' => garsu_bukete_option('bank_details'),
        'legal_address' => garsu_bukete_option('legal_address'),
        'manufacturer_address' => garsu_bukete_option('manufacturer_address'),
        'contact_persons' => garsu_bukete_option('contact_persons'),
        'damme_hours' => garsu_bukete_option('store_3_hours'),
    ];
    $footer_socials = function_exists('wpbbshop_footer_socials_html') ? wpbbshop_footer_socials_html() : '';
    $comparison_badges = function_exists('wpbbshop_compare_badges_html') ? wpbbshop_compare_badges_html() : '';
    $comparison_feeds = [
        'kurpirkt' => 'KurPirkt XML',
        'salidzini' => 'Salidzini XML',
        'ceno' => 'Ceno XML',
    ];
    ob_start(); ?>
    <footer class="gb-footer">
        <div class="gb-wrap gb-footer-row">
            <a class="gb-logo" href="<?php echo esc_url(garsu_bukete_home_url()); ?>"><?php echo garsu_bukete_logo(); ?></a>
            <div class="gb-footer-brand"><strong><?php echo esc_html(garsu_bukete_option('company_name', 'Garšu buķete SIA')); ?></strong><p><?php echo esc_html(garsu_bukete_text('Garšvielu maisījumu ražošana un tirdzniecība, austrumu saldumi un Basmati 1121 gargraudu rīsi.', 'Spice-blend production and sales, oriental sweets, and Basmati 1121 extra-long-grain rice.', 'Производство и продажа смесей специй, восточные сладости и длиннозёрный рис басмати 1121.', 'footer_text')); ?></p><?php if ($footer_socials) : ?><div class="gb-footer-socials" aria-label="<?php echo esc_attr(garsu_bukete_text('Sociālie tīkli', 'Social media', 'Социальные сети')); ?>"><?php echo $footer_socials; ?></div><?php endif; ?></div>
            <div class="gb-footer-contact">
                <strong><?php echo esc_html(garsu_bukete_text('Kontakti', 'Contact', 'Контакты')); ?></strong>
                <?php if (garsu_bukete_option('wholesale_address')) : ?><p><?php echo esc_html(garsu_bukete_option('wholesale_address')); ?></p><?php endif; ?>
                <?php foreach (array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', garsu_bukete_option('wholesale_phones')))) as $phone) : ?><a href="tel:<?php echo esc_attr(preg_replace('/[^0-9+]/', '', $phone)); ?>"><?php echo esc_html($phone); ?></a><?php endforeach; ?>
                <?php if (garsu_bukete_option('wholesale_email')) : ?><a href="mailto:<?php echo esc_attr(sanitize_email(garsu_bukete_option('wholesale_email'))); ?>"><?php echo esc_html(garsu_bukete_option('wholesale_email')); ?></a><?php endif; ?>
            </div>
            <div class="gb-footer-legal">
                <strong><?php echo esc_html(garsu_bukete_text('Uzņēmuma rekvizīti', 'Company details', 'Реквизиты компании')); ?></strong>
                <?php if ($details['manufacturer_address']) : ?><p><?php echo esc_html(garsu_bukete_text('Ražotāja / kontaktadrese', 'Manufacturer / contact address', 'Адрес производителя / для связи')); ?>: <?php echo esc_html($details['manufacturer_address']); ?></p><?php endif; ?>
                <?php if ($details['contact_persons']) : ?><p><?php echo esc_html(garsu_bukete_text('Kontaktpersonas', 'Contact persons', 'Контактные лица')); ?>: <?php echo nl2br(esc_html($details['contact_persons'])); ?></p><?php endif; ?>
                <?php if ($details['damme_hours']) : ?><p><?php echo esc_html(garsu_bukete_option('store_3_name', 'T/C Damme')); ?> — <?php echo esc_html(garsu_bukete_text('darba laiks', 'opening hours', 'часы работы')); ?>: <?php echo esc_html($details['damme_hours']); ?></p><?php endif; ?>
                <?php if ($details['legal_address']) : ?><p><?php echo esc_html(garsu_bukete_text('Juridiskā adrese', 'Legal address', 'Юридический адрес')); ?>: <?php echo esc_html($details['legal_address']); ?></p><?php endif; ?>
                <?php if ($details['registration_number']) : ?><p><?php echo esc_html(garsu_bukete_text('Reģistrācijas Nr.', 'Registration No.', 'Регистрационный №')); ?>: <?php echo esc_html($details['registration_number']); ?></p><?php endif; ?>
                <?php if ($details['vat_number']) : ?><p><?php echo esc_html(garsu_bukete_text('PVN Nr.', 'VAT No.', 'НДС №')); ?>: <?php echo esc_html($details['vat_number']); ?></p><?php endif; ?>
                <?php if ($details['bank_details']) : ?><p><?php echo nl2br(esc_html($details['bank_details'])); ?></p><?php endif; ?>
            </div>
        </div>
        <div class="gb-wrap gb-footer-resources">
            <div class="gb-footer-stores">
                <strong><?php echo esc_html(garsu_bukete_text('Informācija', 'Information', 'Информация')); ?></strong>
                <div class="gb-footer-links">
                    <?php echo function_exists('wpbbshop_nav_menu') ? wpbbshop_nav_menu('footer', [
                        garsu_bukete_text('Par mums', 'About us', 'О нас') => garsu_bukete_post_url(5),
                        garsu_bukete_text('Piegāde un apmaksa', 'Delivery and payment', 'Доставка и оплата') => garsu_bukete_post_url(16),
                        garsu_bukete_text('Pirkšanas noteikumi', 'Purchase terms', 'Условия покупки') => garsu_bukete_post_url(19),
                        garsu_bukete_text('Kontakti', 'Contact', 'Контакты') => garsu_bukete_post_url(9),
                    ]) : ''; ?>
                    <a href="<?php echo esc_url(garsu_bukete_home_url() . '#veikali'); ?>"><?php echo esc_html(garsu_bukete_text('Mūsu veikali', 'Our shops', 'Наши магазины')); ?></a>
                </div>
            </div>
            <div class="gb-footer-comparison">
                <strong><?php echo esc_html(garsu_bukete_text('Cenu salīdzināšana', 'Price comparison', 'Сравнение цен')); ?></strong>
                <?php if ($comparison_badges) : ?><div class="wpbbshop-compare-badges"><?php echo $comparison_badges; ?></div><?php endif; ?>
                <div class="gb-footer-feed-links">
                    <?php foreach ($comparison_feeds as $feed => $label) : ?>
                        <?php if (!function_exists('wpbbshop_compare_feed_enabled') || wpbbshop_compare_feed_enabled($feed)) : ?>
                            <a href="<?php echo esc_url(function_exists('wpbbshop_compare_feed_url') ? wpbbshop_compare_feed_url($feed) : home_url('/' . $feed . '.xml')); ?>"><?php echo esc_html($label); ?></a>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <div class="gb-wrap gb-footer-bottom">© <?php echo esc_html(wp_date('Y')); ?> <?php echo esc_html(garsu_bukete_option('company_name', 'Garšu buķete SIA')); ?></div>
    </footer>
    <?php return ob_get_clean();
}

function garsu_bukete_business_details(): string {
    $phones = array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', garsu_bukete_option('wholesale_phones'))));
    $stores = [];
    foreach ([1, 2, 3] as $number) {
        $name = garsu_bukete_option('store_' . $number . '_name');
        $address = garsu_bukete_option('store_' . $number . '_address');
        if ($name !== '' || $address !== '') {
            $stores[] = [$name, $address];
        }
    }
    ob_start(); ?>
    <section class="gb-business-details">
        <h2><?php echo esc_html(garsu_bukete_text('Garšu buķete SIA', 'Garšu buķete SIA', 'Garšu buķete SIA', 'company_name')); ?></h2>
        <?php if (garsu_bukete_option('wholesale_address')) : ?><p><strong><?php echo esc_html(garsu_bukete_text('Vairumtirdzniecības adrese', 'Wholesale address', 'Адрес оптовой торговли')); ?>:</strong> <?php echo esc_html(garsu_bukete_option('wholesale_address')); ?></p><?php endif; ?>
        <?php if (garsu_bukete_option('manufacturer_address')) : ?><p><strong><?php echo esc_html(garsu_bukete_text('Ražotāja adrese', 'Manufacturer location', 'Адрес производителя')); ?>:</strong> <?php echo esc_html(garsu_bukete_option('manufacturer_address')); ?></p><?php endif; ?>
        <?php foreach ($phones as $phone) : ?><p><strong><?php echo esc_html(garsu_bukete_text('Tālrunis', 'Phone', 'Телефон')); ?>:</strong> <a href="tel:<?php echo esc_attr(preg_replace('/[^0-9+]/', '', $phone)); ?>"><?php echo esc_html($phone); ?></a></p><?php endforeach; ?>
        <?php if (garsu_bukete_option('wholesale_email')) : ?><p><strong><?php echo esc_html(garsu_bukete_text('E-pasts', 'Email', 'Эл. почта')); ?>:</strong> <a href="mailto:<?php echo esc_attr(sanitize_email(garsu_bukete_option('wholesale_email'))); ?>"><?php echo esc_html(garsu_bukete_option('wholesale_email')); ?></a></p><?php endif; ?>
        <?php foreach ($stores as [$name, $address]) : ?><p><strong><?php echo esc_html($name); ?>:</strong> <?php echo esc_html($address); ?></p><?php endforeach; ?>
        <?php if (garsu_bukete_option('legal_address')) : ?><p><strong><?php echo esc_html(garsu_bukete_text('Juridiskā adrese', 'Legal address', 'Юридический адрес')); ?>:</strong> <?php echo esc_html(garsu_bukete_option('legal_address')); ?></p><?php endif; ?>
        <?php if (garsu_bukete_option('registration_number')) : ?><p><strong><?php echo esc_html(garsu_bukete_text('Reģistrācijas Nr.', 'Registration No.', 'Регистрационный №')); ?>:</strong> <?php echo esc_html(garsu_bukete_option('registration_number')); ?></p><?php endif; ?>
        <?php if (garsu_bukete_option('vat_number')) : ?><p><strong><?php echo esc_html(garsu_bukete_text('PVN Nr.', 'VAT No.', 'НДС №')); ?>:</strong> <?php echo esc_html(garsu_bukete_option('vat_number')); ?></p><?php endif; ?>
        <?php if (garsu_bukete_option('bank_details')) : ?><p><strong><?php echo esc_html(garsu_bukete_text('Bankas rekvizīti', 'Bank details', 'Банковские реквизиты')); ?>:</strong><br><?php echo nl2br(esc_html(garsu_bukete_option('bank_details'))); ?></p><?php endif; ?>
    </section>
    <?php return ob_get_clean();
}

add_action('init', static function () {
    foreach (['header', 'home', 'footer', 'business_details'] as $part) {
        add_shortcode('wpbbshop_' . $part, 'garsu_bukete_' . $part);
        if ($part === 'business_details') {
            add_shortcode('garsu_bukete_business_details', 'garsu_bukete_business_details');
            register_block_type('garsu-bukete/business-details', [
                'api_version' => 3,
                'render_callback' => 'garsu_bukete_business_details',
                'supports' => ['inserter' => false],
            ]);
        } else {
            register_block_type('garsu-bukete/' . $part, [
                'api_version' => 3,
                'render_callback' => 'garsu_bukete_' . $part,
                'supports' => ['inserter' => false],
            ]);
        }
    }
}, 99);

add_filter('woocommerce_get_cart_url', static function (): string {
    return garsu_bukete_wc_page_url('cart');
}, 99);
add_filter('woocommerce_get_checkout_url', static function (): string {
    return garsu_bukete_wc_page_url('checkout');
}, 99);
add_filter('woocommerce_get_myaccount_page_permalink', static function (): string {
    return garsu_bukete_wc_page_url('myaccount');
}, 99);

add_action('wp_enqueue_scripts', static function () {
    $css = '/assets/css/garsu-bukete.css';
    wp_enqueue_style('garsu-bukete', get_stylesheet_directory_uri() . $css, ['wpbbshop-theme'], (string) filemtime(get_stylesheet_directory() . $css));
    $accent = function_exists('wpbbshop_get_theme_option') ? sanitize_hex_color(wpbbshop_get_theme_option('accent_color', '#be1822')) : '#be1822';
    if ($accent) {
        wp_add_inline_style('garsu-bukete', ':root{--gb-red:' . $accent . '}');
    }
}, PHP_INT_MAX);

add_filter('body_class', static function (array $classes): array {
    $classes[] = 'gb-store';
    return $classes;
});
add_filter('pre_get_document_title', static function (string $title): string {
    return is_front_page() ? get_bloginfo('name') : $title;
}, 100);

add_filter('woocommerce_placeholder_img_src', static function (): string {
    return garsu_bukete_asset('garsu-bukete-logo-transparent.png');
});

add_action('admin_head', static function () {
    $logo = garsu_bukete_asset('garsu-bukete-logo.png');
    printf('<style>#wpadminbar #wp-admin-bar-site-name>.ab-item:before{content:"";width:18px;height:18px;background:white url(%s) center/contain no-repeat;border-radius:50%%;margin:7px 6px 0 0;padding:0}</style>', esc_url($logo));
});
