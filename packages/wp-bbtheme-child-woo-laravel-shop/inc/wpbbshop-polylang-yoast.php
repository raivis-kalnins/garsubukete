<?php
/**
 * WP BB HOME & GARDEN Polylang + Yoast integration.
 * Bootstraps the storefront languages and avoids duplicate SEO output.
 */
defined('ABSPATH') || exit;

function wpbbshop_polylang_active_235() {
    return function_exists('PLL') && function_exists('pll_get_post_language') && function_exists('pll_set_post_language');
}

function wpbbshop_polylang_language_model_235() {
    if (!function_exists('PLL')) { return null; }
    $pll = PLL();
    if (!is_object($pll) || empty($pll->model) || !is_object($pll->model)) { return null; }
    if (isset($pll->model->languages) && is_object($pll->model->languages)) { return $pll->model->languages; }
    return $pll->model;
}

function wpbbshop_polylang_language_slug_235($language) {
    if (is_object($language) && isset($language->slug)) { return sanitize_key((string)$language->slug); }
    if (is_array($language) && isset($language['slug'])) { return sanitize_key((string)$language['slug']); }
    return '';
}

function wpbbshop_polylang_list_235() {
    $model = wpbbshop_polylang_language_model_235();
    if (!$model) { return array(); }
    try {
        if (method_exists($model, 'get_list')) { return (array)$model->get_list(); }
        $pll = PLL();
        if (is_object($pll) && !empty($pll->model) && is_callable(array($pll->model, 'get_languages_list'))) {
            return (array)$pll->model->get_languages_list();
        }
    } catch (Throwable $e) {}
    return array();
}

function wpbbshop_polylang_ensure_language_235($slug, $name, $locale, $flag, $order) {
    foreach (wpbbshop_polylang_list_235() as $lang) {
        if (wpbbshop_polylang_language_slug_235($lang) === $slug) { return true; }
    }
    $model = wpbbshop_polylang_language_model_235();
    if (!$model) { return false; }
    $data = array(
        'name'=>$name,
        'slug'=>$slug,
        'locale'=>$locale,
        'rtl'=>false,
        'flag'=>$flag,
        'no_default_cat'=>false,
        'term_group'=>(int)$order,
    );
    try {
        if (method_exists($model, 'add')) {
            $result = $model->add($data);
        } else {
            $pll = PLL();
            $result = is_object($pll) && !empty($pll->model) && is_callable(array($pll->model, 'add_language')) ? $pll->model->add_language($data) : false;
        }
        return (bool)($result && !is_wp_error($result));
    } catch (Throwable $e) { return false; }
}

function wpbbshop_polylang_sync_lv_en_235($force = false) {
    if (!wpbbshop_polylang_active_235()) { return array('configured'=>false,'reason'=>'polylang_inactive'); }
    if (!$force && get_option('wpbbshop_polylang_sync_235') === 'done') {
        return array('configured'=>true,'removed'=>array());
    }
    $english = wpbbshop_polylang_ensure_language_235('en','English','en_GB','gb',0);
    $latvian = wpbbshop_polylang_ensure_language_235('lv','Latviešu','lv','lv',1);
    if (!$english || !$latvian) {
        return array('configured'=>false,'reason'=>'language_setup_failed');
    }
    update_option('wp_theme_language_switcher_enabled', '1', false);
    update_option('wp_theme_demo_language_bar_enabled', '1', false);
    update_option('wpbbshop_polylang_sync_235', 'done', false);
    return array('configured'=>true,'removed'=>array());
}

// Run once late in admin after Polylang and widgets have initialized. It is lightweight and does no media work.
add_action('admin_init', function() {
    if (!current_user_can('manage_options')) { return; }
    wpbbshop_polylang_sync_lv_en_235(false);
}, 999);

/** Yoast SEO ***************************************************************/
function wpbbshop_yoast_active_235() {
    return defined('WPSEO_VERSION') || class_exists('WPSEO_Options') || class_exists('Yoast\\WP\\SEO\\Main');
}

add_filter('wpseo_frontend_presenters', static function (array $presenters): array {
    if (!is_front_page() || !current_theme_supports('title-tag')) {
        return $presenters;
    }

    return array_values(array_filter($presenters, static function ($presenter): bool {
        return !is_a($presenter, 'Yoast\WP\SEO\Presenters\Title_Presenter');
    }));
}, 20);

function wpbbshop_seo_breadcrumbs_235() {
    if (wpbbshop_yoast_active_235() && function_exists('yoast_breadcrumb')) {
        return yoast_breadcrumb('<nav class="wpbbshop-breadcrumbs yoast-breadcrumbs" aria-label="Breadcrumbs">','</nav>', false);
    }
    if (function_exists('woocommerce_breadcrumb') && (function_exists('is_woocommerce') && is_woocommerce())) {
        ob_start();
        woocommerce_breadcrumb(array('wrap_before'=>'<nav class="wpbbshop-breadcrumbs" aria-label="Breadcrumbs">','wrap_after'=>'</nav>'));
        return ob_get_clean();
    }
    return '';
}

// Yoast owns description/canonical/OpenGraph/schema. The theme only supplies a description fallback when Yoast has none.
add_filter('wpseo_metadesc', function($description) {
    if (is_string($description) && trim($description) !== '') { return $description; }
    if (function_exists('is_product') && is_product()) {
        global $product;
        if ($product instanceof WC_Product) {
            $text = wp_strip_all_tags($product->get_short_description());
            if (!$text) { $text = wp_strip_all_tags($product->get_description()); }
            return wp_trim_words($text, 28, '…');
        }
    }
    if (function_exists('is_product_category') && is_product_category()) {
        $term = get_queried_object();
        if ($term instanceof WP_Term && !empty($term->description)) { return wp_trim_words(wp_strip_all_tags($term->description), 28, '…'); }
    }
    if (is_page() && function_exists('wpbbshop_information_page_definitions')) {
        $post = get_post();
        $defs = wpbbshop_information_page_definitions();
        if ($post && isset($defs[$post->post_name]['lead'])) { return wp_strip_all_tags($defs[$post->post_name]['lead']); }
    }
    return $description;
}, 20);

// If an individual product has no Yoast social image, use its WooCommerce featured image.
add_filter('wpseo_opengraph_image', function($url) {
    if ($url) { return $url; }
    if (function_exists('is_product') && is_product()) {
        global $product;
        if ($product instanceof WC_Product && $product->get_image_id()) {
            $src = wp_get_attachment_image_url($product->get_image_id(), 'full');
            if ($src) { return $src; }
        }
    }
    return $url;
}, 20);

add_filter('wpseo_twitter_image', function($url) {
    if ($url) { return $url; }
    if (function_exists('is_product') && is_product()) {
        global $product;
        if ($product instanceof WC_Product && $product->get_image_id()) {
            $src = wp_get_attachment_image_url($product->get_image_id(), 'full');
            if ($src) { return $src; }
        }
    }
    return $url;
}, 20);

// Keep Yoast's schema for products and organisation intact; do not print competing theme schema.
add_filter('wpseo_breadcrumb_separator', function() { return '›'; });


/** Polylang + WooCommerce fallback compatibility *****************************
 *
 * This is intentionally a lightweight theme-side bridge. It keeps WooCommerce
 * core pages language-aware when Polylang is active, while leaving complex
 * product/variation/stock synchronisation to the official Polylang for
 * WooCommerce add-on when that plugin is installed.
 */
function wpbbshop_polylang_woo_official_active_312() {
    return defined('PLLWC_VERSION') || class_exists('PLLWC') || class_exists('Polylang_Woocommerce');
}

function wpbbshop_polylang_current_slug_312() {
    if (!function_exists('pll_current_language')) { return ''; }
    $slug = pll_current_language('slug');
    return is_string($slug) ? sanitize_key($slug) : '';
}

function wpbbshop_polylang_translate_woo_page_id_312($page_id) {
    $page_id = absint($page_id);
    if (!$page_id || !function_exists('pll_get_post')) { return $page_id; }
    $lang = wpbbshop_polylang_current_slug_312();
    if (!$lang) { return $page_id; }
    $translated = absint(pll_get_post($page_id, $lang));
    return $translated ?: $page_id;
}

// WooCommerce obtains its special page IDs through these filters. Translating
// them here keeps Shop, Cart, Checkout, My Account and Terms links in the
// current Polylang language when translated pages exist.
foreach (array('shop', 'cart', 'checkout', 'myaccount', 'terms') as $wpbbshop_wc_page_312) {
    add_filter(
        'woocommerce_get_' . $wpbbshop_wc_page_312 . '_page_id',
        'wpbbshop_polylang_translate_woo_page_id_312',
        20
    );
}
unset($wpbbshop_wc_page_312);

// Keep the standard WooCommerce URLs language-aware as a second safety net.
add_filter('woocommerce_get_cart_url', function($url) {
    if (!function_exists('pll_get_post') || !function_exists('wc_get_page_id')) { return $url; }
    $id = wpbbshop_polylang_translate_woo_page_id_312(wc_get_page_id('cart'));
    return $id > 0 ? get_permalink($id) : $url;
}, 20);

add_filter('woocommerce_get_checkout_url', function($url) {
    if (!function_exists('pll_get_post') || !function_exists('wc_get_page_id')) { return $url; }
    $id = wpbbshop_polylang_translate_woo_page_id_312(wc_get_page_id('checkout'));
    return $id > 0 ? get_permalink($id) : $url;
}, 20);

// The free Polylang plugin displays an upsell warning when WooCommerce is
// active. This project provides a deliberate theme-side compatibility bridge,
// so hide only that specific admin notice. Other Polylang notices remain.
function wpbbshop_hide_polylang_woo_upsell_312() {
    if (!is_admin() || !current_user_can('manage_options')) { return; }
    if (!class_exists('WooCommerce') || !function_exists('PLL')) { return; }
    if (wpbbshop_polylang_woo_official_active_312()) { return; }
    ?>
    <style id="wpbbshop-polylang-woo-notice-css">
      .notice:has(a[href*="polylang.pro/pricing/polylang-for-woocommerce"]),
      .updated:has(a[href*="polylang.pro/pricing/polylang-for-woocommerce"]),
      .error:has(a[href*="polylang.pro/pricing/polylang-for-woocommerce"]) { display:none !important; }
    </style>
    <script id="wpbbshop-polylang-woo-notice-js">
    document.addEventListener('DOMContentLoaded', function () {
      document.querySelectorAll('.notice, .updated, .error').forEach(function (node) {
        var link = node.querySelector('a[href*="polylang.pro/pricing/polylang-for-woocommerce"]');
        if (link && /Polylang for WooCommerce|using Polylang with WooCommerce/i.test(node.textContent || '')) {
          node.remove();
        }
      });
    });
    </script>
    <?php
}
add_action('admin_head', 'wpbbshop_hide_polylang_woo_upsell_312', 999);
