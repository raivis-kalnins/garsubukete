<?php
/** Garšu buķete storefront and brand presentation. */
defined('ABSPATH') || exit;

add_action('admin_menu', static function () {
    remove_submenu_page('themes.php', 'wpbbshop-garden-demo-312');
    remove_submenu_page('themes.php', 'wpbbshop-green-demo');
}, 99);

function garsu_bukete_asset(string $name): string {
    return get_stylesheet_directory_uri() . '/assets/brand/' . $name;
}

function garsu_bukete_option(string $key, string $default = ''): string {
    $value = (string) (function_exists('wpbbshop_get_theme_option') ? wpbbshop_get_theme_option('gb_' . $key, $default) : $default);
    return trim($value) !== '' ? $value : $default;
}

/** Older settings separated phone numbers with a slash instead of a line break. */
function garsu_bukete_phones(string $key = 'phone'): array {
    $numbers = preg_split('~[\r\n/,]+~', (string) wpbbshop_get_theme_option($key));
    return array_values(array_filter(array_map('trim', $numbers)));
}

function garsu_bukete_phone_link(string $phone): string {
    $number = preg_replace('/[^0-9+]/', '', $phone);
    return '<a href="tel:' . esc_attr($number) . '">' . esc_html($phone) . '</a>';
}

function garsu_bukete_text(string $lv, string $en, string $ru, string $option = '', ?string $language = null): string {
    $language ??= function_exists('pll_current_language') ? pll_current_language('slug') : 'lv';
    $language = in_array($language, ['en', 'ru'], true) ? $language : 'lv';
    if ($option !== '') {
        $custom = garsu_bukete_option($option . '_' . $language);
        if ($custom !== '') {
            return $custom;
        }
    }
    return ['en' => $en, 'ru' => $ru, 'lv' => $lv][$language];
}

add_filter('wpbb_cookie_consent_text', static function ($text): string {
    if ((string) $text !== 'We use cookies to improve your experience.') {
        return (string) $text;
    }

    return garsu_bukete_text(
        'Analītikas sīkdatnes tiek izmantotas tikai ar jūsu piekrišanu, lai saprastu, kā apmeklētāji lieto vietni.',
        'Analytics cookies are used only with your permission to understand how visitors use this website.',
        'Аналитические файлы cookie используются только с вашего согласия, чтобы понять, как посетители пользуются сайтом.'
    );
});
add_filter('wpbb_cookie_accept_text', static function ($text): string {
    return (string) $text === 'Accept' ? garsu_bukete_text('Piekrist', 'Accept', 'Принять') : (string) $text;
});
add_filter('wpbb_cookie_reject_text', static function ($text): string {
    return (string) $text === 'Reject' ? garsu_bukete_text('Noraidīt', 'Reject', 'Отклонить') : (string) $text;
});
add_filter('wpbb_cookie_policy_label', static function ($label): string {
    return (string) $label === 'Policy'
        ? garsu_bukete_text('Privātuma politika', 'Privacy policy', 'Политика конфиденциальности')
        : (string) $label;
});
add_filter('wpbb_cookie_policy_url', static function ($url): string {
    $url = (string) $url;
    if ($url === '') {
        return get_privacy_policy_url();
    }
    if (!function_exists('pll_get_post') || !function_exists('pll_current_language')) {
        return $url;
    }

    $page_id = url_to_postid($url);
    if (!$page_id) {
        $query = wp_parse_url($url, PHP_URL_QUERY);
        if (is_string($query)) {
            parse_str($query, $parameters);
            $page_id = absint($parameters['page_id'] ?? 0);
        }
    }

    $language = pll_current_language('slug');
    $translated_id = $page_id && is_string($language) ? absint(pll_get_post($page_id, $language)) : 0;
    return $translated_id ? get_permalink($translated_id) : $url;
});

add_filter('privacy_policy_url', static function ($url, $page_id): string {
    $language = function_exists('pll_current_language') ? pll_current_language('slug') : '';
    if ($url && $language && function_exists('pll_get_post')) {
        $translated_id = pll_get_post((int) $page_id, $language);
        if ($translated_id && get_post_status($translated_id) === 'publish') {
            return (string) get_permalink($translated_id);
        }
    }
    return (string) $url;
}, 10, 2);

function garsu_bukete_share_block(string $title, string $class_name): string {
    $attributes = [
        'title' => $title,
        'iconSize' => 'sm',
        'iconBgColor' => '#ed3038',
        'iconTextColor' => '#ffffff',
        'className' => $class_name,
    ];
    return '<!-- wp:wpbb/soc-share ' . serialize_block_attributes($attributes) . ' /-->';
}

function garsu_bukete_two_tone_heading(string $title): string {
    $words = preg_split('/\s+/u', trim($title), 2);
    if (!$words || count($words) < 2) {
        return esc_html($title);
    }
    return '<span class="gb-heading-prefix">' . esc_html($words[0]) . '</span> ' . esc_html($words[1]);
}

function garsu_bukete_hero_heading(string $title): string {
    $words = preg_split('/\s+/u', trim($title), 2);
    if (!$words || count($words) < 2) {
        return esc_html($title);
    }
    return '<span class="gb-heading-prefix">' . esc_html($words[0]) . '</span><br><span class="gb-heading-accent">' . esc_html($words[1]) . '</span>';
}

function garsu_bukete_home_url(): string {
    return function_exists('pll_home_url') ? pll_home_url() : home_url('/');
}

function garsu_bukete_post_url(int $post_id, ?string $language = null): string {
    $language ??= function_exists('pll_current_language') ? pll_current_language('slug') : '';
    if ($language && function_exists('pll_get_post')) {
        $translated_id = absint(pll_get_post($post_id, $language));
        if ($translated_id) {
            $post_id = $translated_id;
        }
    }
    return (string) get_permalink($post_id);
}

function garsu_bukete_product_ui_language(): string {
    foreach (['gb_ui_lang', 'lang'] as $key) {
        if (!isset($_GET[$key]) || !is_scalar($_GET[$key])) {
            continue;
        }

        $language = sanitize_key(wp_unslash((string) $_GET[$key]));
        if (in_array($language, ['en', 'ru'], true)) {
            return $language;
        }
    }

    return '';
}

add_filter('post_type_link', static function (string $url, WP_Post $post): string {
    if (is_admin() || is_feed() || $post->post_type !== 'product' || !function_exists('pll_current_language') || !function_exists('pll_get_post')) {
        return $url;
    }

    $language = pll_current_language('slug');
    if (!in_array($language, ['en', 'ru'], true)) {
        return $url;
    }

    $translated_id = absint(pll_get_post($post->ID, $language));
    if ($translated_id && get_post_status($translated_id) === 'publish') {
        return $translated_id !== $post->ID ? (string) get_permalink($translated_id) : $url;
    }

    if (function_exists('pll_get_post_language') && pll_get_post_language($post->ID, 'slug') === $language) {
        return $url;
    }

    return add_query_arg('gb_ui_lang', $language, $url);
}, 100, 2);

// Untranslated products retain one inventory record while their storefront UI follows the shop language.
function garsu_bukete_apply_product_ui_language(): void {
    if (!function_exists('PLL') || !function_exists('pll_get_post')) {
        return;
    }

    $language = garsu_bukete_product_ui_language();
    $product_id = absint(get_queried_object_id());
    if (!$language || !$product_id || get_post_type($product_id) !== 'product') {
        return;
    }

    $translated_id = absint(pll_get_post($product_id, $language));
    if (($translated_id && get_post_status($translated_id) === 'publish')
        || (function_exists('pll_get_post_language') && pll_get_post_language($product_id, 'slug') === $language)) {
        return;
    }

    $polylang = PLL();
    if (!is_object($polylang) || !isset($polylang->model) || !is_callable([$polylang->model, 'get_language'])) {
        return;
    }

    $language_object = $polylang->model->get_language($language);
    if (!$language_object) {
        return;
    }

    $locale = $language_object->get_prop('locale');
    if (is_string($locale) && $locale !== '' && function_exists('switch_to_locale') && switch_to_locale($locale)) {
        add_action('shutdown', 'restore_previous_locale', PHP_INT_MAX);
    }
    $polylang->curlang = $language_object;
}
add_filter('template_include', static function (string $template): string {
    garsu_bukete_apply_product_ui_language();
    return $template;
}, PHP_INT_MAX);

/**
 * Keep the storefront's primary navigation consistently ordered across Polylang
 * languages: home icon, About us, then the existing WP-admin menu items.
 */
function garsu_bukete_primary_home_item(): string {
    $label = garsu_bukete_text('Sākums', 'Home', 'Главная');
    $icon = '<svg viewBox="0 0 24 24" width="19" height="19" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-5v-7H9v7H4a1 1 0 0 1-1-1z"/></svg>';
    return '<li class="menu-item gb-nav-home-item"><a class="gb-nav-home-link" href="' . esc_url(garsu_bukete_home_url()) . '" aria-label="' . esc_attr($label) . '" title="' . esc_attr($label) . '">' . $icon . '<span class="screen-reader-text">' . esc_html($label) . '</span></a></li>';
}
function garsu_bukete_primary_about_item(): string {
    return '<li class="menu-item gb-nav-about-item"><a href="' . esc_url(garsu_bukete_post_url(5)) . '">' . esc_html(garsu_bukete_text('Par mums', 'About us', 'О нас')) . '</a></li>';
}
add_filter('wp_nav_menu_objects', static function ($items, $args) {
    if (($args->theme_location ?? '') !== 'primary') return $items;
    $home = untrailingslashit(garsu_bukete_home_url());
    $about = untrailingslashit(garsu_bukete_post_url(5));
    return array_values(array_filter($items, static function ($item) use ($home, $about) {
        if (!empty($item->menu_item_parent)) return true;
        $url = untrailingslashit((string)($item->url ?? ''));
        return $url !== $home && $url !== $about;
    }));
}, 20, 2);
add_filter('wp_nav_menu_items', static function ($items, $args) {
    if (($args->theme_location ?? '') !== 'primary') return $items;
    return garsu_bukete_primary_home_item() . garsu_bukete_primary_about_item() . $items;
}, 20, 2);

function garsu_bukete_wc_page_url(string $page, ?string $language = null): string {
    if (!function_exists('wc_get_page_permalink')) {
        return home_url('/');
    }
    $language ??= function_exists('pll_current_language') ? pll_current_language('slug') : '';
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

add_filter('wp_nav_menu_objects', static function (array $items, object $args): array {
    if (!in_array($args->theme_location ?? '', ['primary', 'footer'], true)) {
        return $items;
    }

    $contact_path = untrailingslashit((string) wp_parse_url(garsu_bukete_post_url(9), PHP_URL_PATH));
    return array_values(array_filter($items, static function ($item) use ($args, $contact_path): bool {
        if (wp_parse_url($item->url, PHP_URL_FRAGMENT) === 'veikali') {
            return false;
        }
        return $args->theme_location !== 'primary' || $contact_path === '' ||
            untrailingslashit((string) wp_parse_url($item->url, PHP_URL_PATH)) !== $contact_path;
    }));
}, 20, 2);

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
                <?php if (function_exists('wpbbshop_nav_menu')) : ?>
                    <?php if (has_nav_menu('primary')) : ?>
                        <?php echo wpbbshop_nav_menu('primary'); ?>
                    <?php else : ?>
                        <ul class="wpbbshop-menu wpbbshop-menu-primary">
                            <?php echo garsu_bukete_primary_home_item(); ?>
                            <?php echo garsu_bukete_primary_about_item(); ?>
                            <li><a href="<?php echo esc_url($home . '#sortiments'); ?>"><?php echo esc_html(garsu_bukete_text('Sortiments', 'Range', 'Ассортимент')); ?></a></li>
                        </ul>
                    <?php endif; ?>
                <?php endif; ?>
                <?php if ($category_links) : ?>
                    <details class="gb-category-menu">
                        <summary><?php echo esc_html(garsu_bukete_text('Kategorijas', 'Categories', 'Категории')); ?></summary>
                        <div class="gb-category-menu-panel"><?php echo $category_links; ?></div>
                    </details>
                <?php endif; ?>
                <?php if (has_nav_menu('primary_actions')) : ?>
                    <?php wp_nav_menu(['theme_location' => 'primary_actions', 'container' => false, 'menu_class' => 'wpbbshop-menu gb-nav-actions', 'fallback_cb' => false]); ?>
                <?php else : ?>
                    <a class="gb-nav-contact" href="<?php echo esc_url(garsu_bukete_post_url(9)); ?>"><?php echo esc_html(garsu_bukete_text('Kontakti', 'Contact', 'Контакты')); ?></a>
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
                <button class="gb-header-install" type="button" data-gb-install="auto" aria-haspopup="dialog"
                    aria-label="<?php echo esc_attr(garsu_bukete_text('Pievienot sākuma ekrānam', 'Add to home screen', 'Добавить на главный экран')); ?>" hidden>
                    <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12m-4-4 4 4 4-4M5 15v5h14v-5"/></svg>
                </button>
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
                        <span class="gb-cart-icon" aria-hidden="true"><?php echo wpbbshop_green_icon('cart'); ?></span>
                        <span class="screen-reader-text"><?php echo esc_html(garsu_bukete_text('Grozs', 'Cart', 'Корзина')); ?></span>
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

function garsu_bukete_category_grid(): string {
    $terms = garsu_bukete_categories();
    ob_start(); ?>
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
    <?php return ob_get_clean();
}

add_filter('request', static function (array $query): array {
    if (!function_exists('wc_get_page_id') || empty($query['pagename'])) {
        return $query;
    }

    $shop_id = wc_get_page_id('shop');
    if ($shop_id <= 0) {
        return $query;
    }

    $shop_pages = function_exists('pll_get_post_translations') ? pll_get_post_translations($shop_id) : [];
    foreach (array_unique(array_merge([$shop_id], $shop_pages)) as $id) {
        if (get_page_uri($id) !== $query['pagename']) {
            continue;
        }

        // WooCommerce only builds its catalogue query for product archives.
        unset($query['pagename'], $query['page'], $query['page_id']);
        $query['post_type'] = 'product';
        break;
    }

    return $query;
}, 20);

add_filter('post_type_archive_link', static function ($url, string $post_type) {
    if ($post_type !== 'product' || !function_exists('wc_get_page_id') || wc_get_page_id('shop') <= 0) {
        return $url;
    }

    return garsu_bukete_wc_page_url('shop');
}, 20, 2);

require_once __DIR__ . '/garsu-bukete-news.php';
require_once __DIR__ . '/garsu-bukete-home-blocks.php';
require_once __DIR__ . '/garsu-bukete-contact-blocks.php';
require_once __DIR__ . '/garsu-bukete-quotes.php';
require_once __DIR__ . '/garsu-bukete-signup.php';
require_once __DIR__ . '/garsu-bukete-install.php';

function garsu_bukete_home(): string {
    $page = get_queried_object();
    if ($page instanceof WP_Post && $page->post_type === 'page' &&
        !garsu_bukete_is_legacy_home($page->post_content) &&
        !has_block('garsu-bukete/home', $page->post_content) &&
        !has_shortcode($page->post_content, 'wpbbshop_home')) {
        return apply_filters('the_content', $page->post_content);
    }

    return do_shortcode(do_blocks(garsu_bukete_render_monthly_offer(garsu_bukete_home_blocks())));
}

function garsu_bukete_footer_badges(string $option, string $heading): void {
    $labels = array_unique(array_filter(array_map('trim', preg_split('/[,\r\n]+/', wpbbshop_get_theme_option($option)))));
    if (!$labels) {
        return;
    }
    ?>
    <div class="gb-footer-methods">
        <strong><?php echo esc_html($heading); ?></strong>
        <ul class="gb-footer-method-badges">
            <?php foreach ($labels as $label) : ?>
                <li><?php echo esc_html(match ($label) {
                    'Bank transfer' => garsu_bukete_text('Bankas pārskaitījums', 'Bank transfer', 'Банковский перевод'),
                    'Cash on pickup' => garsu_bukete_text('Skaidrā naudā saņemot', 'Cash on pickup', 'Наличными при получении'),
                    'Courier', 'Kurjers' => garsu_bukete_text('Kurjers', 'Courier', 'Курьер'),
                    default => $label,
                }); ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
    <?php
}

function garsu_bukete_footer(): string {
    $details = [
        'registration_number' => garsu_bukete_option('registration_number', '40203002684'),
        'vat_number' => garsu_bukete_option('vat_number', 'LV40203002684'),
        'board_member' => garsu_bukete_option('board_member'),
        'bank_details' => garsu_bukete_option('bank_details', "Banka: AS Swedbank\nSWIFT/BIC: HABALV22"),
        'legal_address' => garsu_bukete_option('legal_address', 'Ķemeru iela 1A, Jūrmala, LV-2015, Latvija'),
        'manufacturer_address' => garsu_bukete_option('manufacturer_address', 'Ķemeru iela 1A, Jūrmala, LV-2015, Latvija'),
        'contact_persons' => garsu_bukete_option('contact_persons'),
        'damme_hours' => garsu_bukete_option('store_3_hours'),
    ];
    $footer_socials = function_exists('wpbbshop_footer_socials_html') ? wpbbshop_footer_socials_html() : '';
    $comparison_badges = function_exists('wpbbshop_compare_badges') ? wpbbshop_compare_badges() : [];
    $newsletter_form = garsu_bukete_newsletter_form();
    $comparison_feeds = [
        'kurpirkt' => 'KurPirkt XML',
        'salidzini' => 'Salidzini XML',
    ];
    ob_start(); ?>
    <footer class="gb-footer">
        <div class="gb-wrap gb-footer-row">
            <a class="gb-logo" href="<?php echo esc_url(garsu_bukete_home_url()); ?>"><?php echo garsu_bukete_logo(); ?></a>
            <div class="gb-footer-brand">
                <strong><?php echo esc_html(garsu_bukete_option('company_name', 'Garšu buķete SIA')); ?></strong>
                <p><?php echo esc_html(garsu_bukete_text('Garšvielas, maisījumi, tēja un gardumi.', 'Spices, blends, tea and delicacies.', 'Специи, смеси, чай и лакомства.', 'footer_text')); ?></p>
                <?php if ($details['legal_address']) : ?>
                    <dl class="gb-footer-brand-address">
                        <div><dt><?php echo esc_html(garsu_bukete_text('Juridiskā adrese', 'Legal address', 'Юридический адрес')); ?></dt><dd><?php echo esc_html($details['legal_address']); ?></dd></div>
                    </dl>
                <?php endif; ?>
                <?php if ($footer_socials) : ?><div class="gb-footer-socials" aria-label="<?php echo esc_attr(garsu_bukete_text('Sociālie tīkli', 'Social media', 'Социальные сети')); ?>"><?php echo $footer_socials; ?></div><?php endif; ?>
            </div>
            <div class="gb-footer-contact">
                <strong><?php echo esc_html(garsu_bukete_text('Kontakti', 'Contact', 'Контакты')); ?></strong>
                <?php if (garsu_bukete_option('wholesale_address')) : ?><p><?php echo esc_html(garsu_bukete_option('wholesale_address')); ?></p><?php endif; ?>
                <?php foreach (garsu_bukete_phones() as $phone) : ?><?php echo garsu_bukete_phone_link($phone); ?><?php endforeach; ?>
                <?php if (garsu_bukete_option('wholesale_email')) : ?><a href="mailto:<?php echo esc_attr(sanitize_email(garsu_bukete_option('wholesale_email'))); ?>"><?php echo esc_html(garsu_bukete_option('wholesale_email')); ?></a><?php endif; ?>
            </div>
            <div class="gb-footer-legal">
                <strong><?php echo esc_html(garsu_bukete_text('Uzņēmuma rekvizīti', 'Company details', 'Реквизиты компании')); ?></strong>
                <dl class="gb-footer-legal-list">
                    <?php if ($details['registration_number']) : ?><div><dt><?php echo esc_html(garsu_bukete_text('Reģistrācijas Nr.', 'Registration No.', 'Регистрационный №')); ?></dt><dd><?php echo esc_html($details['registration_number']); ?></dd></div><?php endif; ?>
                    <?php if ($details['vat_number']) : ?><div><dt><?php echo esc_html(garsu_bukete_text('PVN Nr.', 'VAT No.', 'НДС №')); ?></dt><dd><?php echo esc_html($details['vat_number']); ?></dd></div><?php endif; ?>
                    <?php if ($details['bank_details']) : ?><div class="gb-footer-bank-details" style="grid-template-columns:minmax(0,1fr);gap:4px;"><dt><?php echo esc_html(garsu_bukete_text('Bankas rekvizīti', 'Bank details', 'Банковские реквизиты')); ?></dt><dd><?php echo nl2br(esc_html($details['bank_details'])); ?></dd></div><?php endif; ?>
                </dl>
            </div>
        </div>
        <div class="gb-wrap gb-footer-resources">
            <?php if ($newsletter_form !== '') : ?>
                <section class="gb-footer-newsletter" id="gb-newsletter" aria-labelledby="gb-newsletter-heading">
                    <h2 id="gb-newsletter-heading"><?php echo esc_html(garsu_bukete_text('Jaunumi e-pastā', 'News by email', 'Новости по почте')); ?></h2>
                    <p><?php echo esc_html(garsu_bukete_text('Saņemiet ziņas par jaunumiem sortimentā un garšvielu ceļvežus.', 'Get new product updates and spice guides.', 'Получайте новости об ассортименте и гиды по специям.')); ?></p>
                    <?php echo $newsletter_form; ?>
                </section>
            <?php endif; ?>
            <div class="gb-footer-stores">
                <strong><?php echo esc_html(garsu_bukete_text('Informācija', 'Information', 'Информация')); ?></strong>
                <div class="gb-footer-links">
                    <?php echo function_exists('wpbbshop_nav_menu') ? wpbbshop_nav_menu('footer', [
                        garsu_bukete_text('Par mums', 'About us', 'О нас') => garsu_bukete_post_url(5),
                        garsu_bukete_text('Piegāde un apmaksa', 'Delivery and payment', 'Доставка и оплата') => garsu_bukete_post_url(16),
                        garsu_bukete_text('Pirkšanas noteikumi', 'Purchase terms', 'Условия покупки') => garsu_bukete_post_url(19),
                        garsu_bukete_text('Kontakti', 'Contact', 'Контакты') => garsu_bukete_post_url(9),
                    ]) : ''; ?>
                    <?php if ($privacy_url = get_privacy_policy_url()) : ?>
                        <a class="privacy-policy-link" rel="privacy-policy" href="<?php echo esc_url($privacy_url); ?>"><?php echo esc_html(garsu_bukete_text('Privātuma politika', 'Privacy Policy', 'Политика конфиденциальности')); ?></a>
                    <?php endif; ?>
                </div>
            </div>
            <?php garsu_bukete_install_controls(); ?>
            <div class="gb-footer-comparison">
                <strong><?php echo esc_html(garsu_bukete_text('Cenu salīdzināšana', 'Price comparison', 'Сравнение цен')); ?></strong>
                <div class="gb-footer-comparison-links">
                    <?php foreach ($comparison_feeds as $feed => $label) : ?>
                        <?php
                        $badge = $comparison_badges[$feed] ?? '';
                        $feed_enabled = !function_exists('wpbbshop_compare_feed_enabled') || wpbbshop_compare_feed_enabled($feed);
                        ?>
                        <?php if ($badge || $feed_enabled) : ?>
                            <div class="gb-footer-comparison-partner">
                                <?php echo $badge; ?>
                                <?php if ($feed_enabled) : ?>
                                    <a class="gb-footer-feed-link" href="<?php echo esc_url(function_exists('wpbbshop_compare_feed_url') ? wpbbshop_compare_feed_url($feed) : home_url('/' . $feed . '.xml')); ?>"><?php echo esc_html($label); ?></a>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <div class="gb-wrap gb-footer-bottom" style="position:relative;">
            <a href="<?php echo esc_url(garsu_bukete_text('https://digitalpulse.click/lv/', 'https://digitalpulse.click/', 'https://digitalpulse.click/ru/')); ?>" target="_blank" rel="noopener noreferrer" aria-label="<?php echo esc_attr(garsu_bukete_text('Izstrādātājs DigitalPulse', 'Developer DigitalPulse', 'Разработчик DigitalPulse')); ?>" title="DigitalPulse" style="position:absolute;right:0;top:24px;transform:translateY(-50%);display:inline-flex;align-items:center;justify-content:flex-end;gap:7px;min-height:28px;white-space:nowrap;text-decoration:none;opacity:.85;">
                <span style="color:#c5c5c5;font-size:11px;font-weight:500;line-height:1;"><?php echo esc_html(garsu_bukete_text('Izstrādātājs', 'Developer', 'Разработчик')); ?></span>
                <svg width="20" height="20" viewBox="0 0 220 220" aria-hidden="true" focusable="false"><path fill="#ff591f" fill-rule="evenodd" d="M42 33h69a78 78 0 0 1 0 156H42z M80 70v82h31a41 41 0 0 0 0-82z"/><path d="M20 118h38l16-27 16 54 18-38 16 24h31l15-24 15 28h20" fill="none" stroke="#101827" stroke-width="13" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </a>

            <span>© <?php echo esc_html(wp_date('Y')); ?> <?php echo esc_html(garsu_bukete_option('company_name', 'Garšu buķete SIA')); ?></span>
            <?php garsu_bukete_footer_badges('footer_payment_methods', garsu_bukete_text('Maksājumu metodes', 'Payment methods', 'Способы оплаты')); ?>
            <?php garsu_bukete_footer_badges('footer_delivery_partners', garsu_bukete_text('Piegādes partneri', 'Delivery partners', 'Партнёры по доставке')); ?>
        </div>
    </footer>
    <button class="llg-scroll-top gb-scroll-top" type="button" aria-label="<?php echo esc_attr(garsu_bukete_text('Uz lapas augšu', 'Back to top', 'Наверх')); ?>">
        <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 19V5m-6 6 6-6 6 6" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>
    </button>
    <?php return ob_get_clean();
}

function garsu_bukete_contact_map(string $address, array $labels): string {
    $label = implode(' / ', array_filter($labels));
    $query = rawurlencode($address);
    $map_label = garsu_bukete_text('Atvērt Google Maps', 'Open in Google Maps', 'Открыть в Google Картах');
    $map_language = garsu_bukete_text('lv', 'en', 'ru');
    ob_start(); ?>
    <article class="gb-contact-map">
        <h3><?php echo esc_html($label ?: $address); ?></h3>
        <?php if ($label) : ?><p><?php echo esc_html($address); ?></p><?php endif; ?>
        <iframe src="<?php echo esc_url('https://maps.google.com/maps?q=' . $query . '&hl=' . $map_language . '&output=embed'); ?>" title="<?php echo esc_attr('Google Maps — ' . $address); ?>" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
        <a href="<?php echo esc_url('https://www.google.com/maps/search/?api=1&query=' . $query); ?>"><?php echo esc_html($map_label); ?> <span aria-hidden="true">↗</span></a>
    </article>
    <?php return ob_get_clean();
}

function garsu_bukete_business_details(): string {
    $stores = [];
    foreach ([1, 2, 3] as $number) {
        $name = garsu_bukete_option('store_' . $number . '_name');
        $address = garsu_bukete_option('store_' . $number . '_address');
        if ($name !== '' || $address !== '') {
            $stores[] = [$name, $address];
        }
    }
    $manufacturer_address = trim(garsu_bukete_option('manufacturer_address'));
    $locations = array_merge($stores, [
        [garsu_bukete_text('Vairumtirdzniecība', 'Wholesale', 'Оптовая торговля'), garsu_bukete_option('wholesale_address')],
        [garsu_bukete_text('Ražotāja adrese', 'Manufacturer location', 'Адрес производителя'), $manufacturer_address],
        [garsu_bukete_text('Juridiskā adrese', 'Legal address', 'Юридический адрес'), garsu_bukete_option('legal_address')],
    ]);
    $maps = [];
    foreach ($locations as [$name, $address]) {
        $address = trim($address);
        if ($address !== '') {
            $maps[$address][] = $name;
        }
    }
    $manufacturer_labels = $maps[$manufacturer_address] ?? [];
    unset($maps[$manufacturer_address]);
    ob_start(); ?>
    <section class="gb-business-details">
        <h2><?php echo esc_html(garsu_bukete_option('company_name')); ?></h2>
        <?php foreach (garsu_bukete_phones() as $phone) : ?>
            <p><strong><?php echo esc_html(garsu_bukete_text('Tālrunis', 'Phone', 'Телефон')); ?>:</strong> <?php echo garsu_bukete_phone_link($phone); ?></p>
        <?php endforeach; ?>
        <?php if (garsu_bukete_option('wholesale_address')) : ?><p><strong><?php echo esc_html(garsu_bukete_text('Vairumtirdzniecības adrese', 'Wholesale address', 'Адрес оптовой торговли')); ?>:</strong> <?php echo esc_html(garsu_bukete_option('wholesale_address')); ?></p><?php endif; ?>
        <?php foreach (garsu_bukete_phones('gb_wholesale_phones') as $phone) : ?>
            <p><strong><?php echo esc_html(garsu_bukete_text('Vairumtirdzniecības tālrunis', 'Wholesale phone', 'Телефон для оптовых заказов')); ?>:</strong> <?php echo garsu_bukete_phone_link($phone); ?></p>
        <?php endforeach; ?>
        <?php if (garsu_bukete_option('wholesale_email')) : ?><p><strong><?php echo esc_html(garsu_bukete_text('E-pasts', 'Email', 'Эл. почта')); ?>:</strong> <a href="mailto:<?php echo esc_attr(sanitize_email(garsu_bukete_option('wholesale_email'))); ?>"><?php echo esc_html(garsu_bukete_option('wholesale_email')); ?></a></p><?php endif; ?>
        <?php foreach ($stores as [$name, $address]) : ?><p><strong><?php echo esc_html($name); ?>:</strong> <?php echo esc_html($address); ?></p><?php endforeach; ?>
        <?php if (garsu_bukete_option('legal_address')) : ?><p><strong><?php echo esc_html(garsu_bukete_text('Juridiskā adrese', 'Legal address', 'Юридический адрес')); ?>:</strong> <?php echo esc_html(garsu_bukete_option('legal_address')); ?></p><?php endif; ?>
        <?php if (garsu_bukete_option('registration_number')) : ?><p><strong><?php echo esc_html(garsu_bukete_text('Reģistrācijas Nr.', 'Registration No.', 'Регистрационный №')); ?>:</strong> <?php echo esc_html(garsu_bukete_option('registration_number')); ?></p><?php endif; ?>
        <?php if (garsu_bukete_option('vat_number')) : ?><p><strong><?php echo esc_html(garsu_bukete_text('PVN Nr.', 'VAT No.', 'НДС №')); ?>:</strong> <?php echo esc_html(garsu_bukete_option('vat_number')); ?></p><?php endif; ?>
        <?php if (garsu_bukete_option('bank_details')) : ?><p><strong><?php echo esc_html(garsu_bukete_text('Bankas rekvizīti', 'Bank details', 'Банковские реквизиты')); ?>:</strong><br><?php echo nl2br(esc_html(garsu_bukete_option('bank_details'))); ?></p><?php endif; ?>
        <?php if ($manufacturer_labels) : ?>
            <?php echo garsu_bukete_contact_map($manufacturer_address, $manufacturer_labels); ?>
        <?php endif; ?>
    </section>
    <?php if ($maps) : ?>
        <section class="gb-contact-maps">
            <h2><?php echo esc_html(garsu_bukete_text('Atrašanās vietas', 'Locations', 'Адреса на карте')); ?></h2>
            <div class="gb-contact-maps-grid">
                <?php foreach ($maps as $address => $labels) : ?>
                    <?php echo garsu_bukete_contact_map($address, $labels); ?>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>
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

add_filter('gettext_woocommerce', static function (string $translated, string $original): string {
    if (!did_action('wp') || !in_array($original, [
        'Confirm email address',
        'Confirm your email address to check for past orders and link them to your account.',
        'Confirm your email address to check for past orders. A confirmation link was sent recently — please check your inbox.',
        'This will be how your name will be displayed in the account section and in reviews',
        'This will be how your name will be displayed in the account section',
    ], true) || !is_account_page()) {
        return $translated;
    }
    return match ($original) {
        'Confirm email address' => garsu_bukete_text('Apstiprināt e-pasta adresi', $original, 'Подтвердить адрес электронной почты'),
        'This will be how your name will be displayed in the account section and in reviews' => garsu_bukete_text(
            'Šis vārds būs redzams jūsu kontā un atsauksmēs.',
            $original,
            'Это имя будет отображаться в вашем аккаунте и в отзывах.'
        ),
        'This will be how your name will be displayed in the account section' => garsu_bukete_text(
            'Šis vārds būs redzams jūsu kontā.',
            $original,
            'Это имя будет отображаться в вашем аккаунте.'
        ),
        'Confirm your email address to check for past orders and link them to your account.' => garsu_bukete_text(
            'Apstipriniet e-pasta adresi, lai atrastu iepriekšējos pasūtījumus un piesaistītu tos savam kontam.',
            $original,
            'Подтвердите адрес электронной почты, чтобы найти предыдущие заказы и привязать их к аккаунту.'
        ),
        'Confirm your email address to check for past orders. A confirmation link was sent recently — please check your inbox.' => garsu_bukete_text(
            'Lai atrastu iepriekšējos pasūtījumus, apstipriniet e-pasta adresi. Apstiprinājuma saite nesen tika nosūtīta. Pārbaudiet iesūtni.',
            $original,
            'Подтвердите адрес электронной почты, чтобы найти предыдущие заказы. Ссылка для подтверждения уже отправлена. Проверьте входящие.'
        ),
        default => $translated,
    };
}, 20, 2);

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
function garsu_bukete_404_title(): string {
    return garsu_bukete_text('Lapa nav atrasta', 'Page not found', 'Страница не найдена');
}

add_filter('wpseo_title', static function ($title) {
    return is_404() ? garsu_bukete_404_title() . ' - ' . get_bloginfo('name') : $title;
});

add_filter('document_title_parts', static function (array $parts): array {
    if (is_404()) {
        $parts['title'] = garsu_bukete_404_title();
    }
    return $parts;
});

add_filter('pre_get_document_title', static function (string $title): string {
    if (defined('WPSEO_VERSION') || defined('RANK_MATH_VERSION') || defined('AIOSEO_VERSION')) {
        return $title;
    }
    return is_front_page() ? get_bloginfo('name') : $title;
}, 100);

add_filter('woocommerce_placeholder_img_src', static function (): string {
    return garsu_bukete_asset('garsu-bukete-wordmark.png');
});

add_action('admin_head', static function () {
    $logo = garsu_bukete_asset('garsu-bukete-logo.png');
    printf('<style>#wpadminbar #wp-admin-bar-site-name>.ab-item:before{content:"";width:18px;height:18px;background:white url(%s) center/contain no-repeat;border-radius:50%%;margin:7px 6px 0 0;padding:0}</style>', esc_url($logo));
});
