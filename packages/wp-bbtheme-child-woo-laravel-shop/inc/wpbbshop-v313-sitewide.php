<?php
/**
 * Garšu buķete 3.0.13 — site-wide commerce/content hardening.
 * Fixes inherited Bootstrap widths, product/archive layouts, managed pages,
 * direct XML routes, new-arrivals routing and Latvian quote strings.
 */
defined('ABSPATH') || exit;

function wpbbshop_v313_is_en() {
    return function_exists('pll_current_language') && pll_current_language('slug') === 'en';
}
function wpbbshop_v313_t($lv, $en) { return wpbbshop_v313_is_en() ? $en : $lv; }

/** Always use the child-theme product/archive templates after parent/plugin filters. */
add_filter('template_include', function($template) {
    if (function_exists('is_product') && is_product()) {
        $custom = get_stylesheet_directory() . '/woocommerce/single-product.php';
        if (file_exists($custom)) { return $custom; }
    }
    if (function_exists('is_shop') && (is_shop() || is_product_taxonomy())) {
        $custom = get_stylesheet_directory() . '/woocommerce/archive-product.php';
        if (file_exists($custom)) { return $custom; }
    }
    $path = isset($_SERVER['REQUEST_URI']) ? (string) parse_url(wp_unslash($_SERVER['REQUEST_URI']), PHP_URL_PATH) : '';
    if (trim($path, '/') === '' && isset($_GET['orderby']) && sanitize_key(wp_unslash($_GET['orderby'])) === 'date') {
        $custom = get_stylesheet_directory() . '/catalog-date.php';
        if (file_exists($custom)) { return $custom; }
    }
    return $template;
}, PHP_INT_MAX);

/** Direct feed routing so /kurpirkt.xml and /salidzini.xml work even before rewrite rules are flushed. */
function wpbbshop_v313_direct_feed_route() {
    if (is_admin()) { return; }
    $path = isset($_SERVER['REQUEST_URI']) ? (string) parse_url(wp_unslash($_SERVER['REQUEST_URI']), PHP_URL_PATH) : '';
    if (!preg_match('#/(kurpirkt|salidzini)\.xml/?$#i', $path, $m)) { return; }
    wpbbshop_compare_feed_serve(strtolower($m[1]));
}
add_action('template_redirect', 'wpbbshop_v313_direct_feed_route', 0);

/** Managed contact + terms pages. Do not overwrite an existing editor-created page. */
function wpbbshop_v313_page_content($key, $lang, bool $editable = true) {
    $brand = 'Garšu buķete';
    $copy = function($lv, $en, $ru) use ($lang) {
        return array('en'=>$en, 'ru'=>$ru)[$lang] ?? $lv;
    };
    if ($key === 'contact') {
        if ($editable) {
            return garsu_bukete_contact_page_blocks($lang);
        }
        return '<section class="llg-info-pro"><div class="llg-info-intro"><span>Garšu buķete</span><h2>' . esc_html($copy('Sazinies ar mums', 'Contact us', 'Свяжитесь с нами')) . '</h2><p>' . esc_html($copy('Jautājumi par sortimentu vai pasūtījumu? Sazinies, izmantojot zemāk norādīto kontaktinformāciju.', 'Questions about our products or your order? Get in touch using the business details below.', 'Есть вопросы о товарах или заказе? Свяжитесь с нами, используя указанные ниже данные.')) . '</p></div><div class="llg-contact-managed"><h3>' . esc_html($copy('Raksti mums', 'Write to us', 'Напишите нам')) . '</h3>[wpbbshop_contact_form]</div>[garsu_bukete_business_details]</section>';
    }
    $cards = array(
        array(
            $copy('Pasūtījumi un cenas', 'Orders and prices', 'Заказы и цены'),
            $copy('Preces cena un pieejamība ir norādīta tās lapā. Ja pirms pasūtījuma izpildes nepieciešamas izmaiņas, tās tiek saskaņotas ar klientu.', 'The product page shows its price and availability. Any necessary changes are confirmed with the customer before fulfilment.', 'Цена и наличие товара указаны на его странице. Необходимые изменения перед выполнением заказа согласуются с покупателем.')
        ),
        array(
            $copy('Apmaksa', 'Payment', 'Оплата'),
            $copy('Pasūtījumam pieejamie apmaksas veidi tiek parādīti noformēšanas laikā.', 'The payment methods available for your order are shown during checkout.', 'Доступные способы оплаты отображаются при оформлении заказа.')
        ),
        array(
            $copy('Piegāde', 'Delivery', 'Доставка'),
            $copy('Piegādes veidi un izmaksas ir atkarīgas no precēm un galamērķa un tiek parādītas noformēšanas laikā.', 'Delivery methods and costs depend on the products and destination and are shown during checkout.', 'Способы и стоимость доставки зависят от товаров и адреса и отображаются при оформлении заказа.')
        ),
        array(
            $copy('Atgriešana un garantija', 'Returns and warranty', 'Возврат и гарантия'),
            $copy('Atgriešana, pretenzijas un garantijas pieteikumi tiek izskatīti saskaņā ar piemērojamajiem Latvijas normatīvajiem aktiem.', 'Returns, complaints and warranty claims are handled in accordance with applicable Latvian law.', 'Возвраты, претензии и гарантийные обращения рассматриваются в соответствии с законодательством Латвии.')
        ),
    );
    $html = '<section class="llg-info-pro"><div class="llg-info-intro"><span>' . esc_html($copy('PIRKŠANAS NOTEIKUMI', 'PURCHASE TERMS', 'УСЛОВИЯ ПОКУПКИ')) . '</span><h2>' . esc_html($copy('Informācija par pirkumiem internetā', 'Online purchase information', 'Информация о покупках онлайн')) . '</h2><p>' . esc_html($copy('Galvenā informācija par pasūtīšanu, apmaksu, piegādi un atgriešanu veikalā Garšu buķete.', 'Key information about ordering, payment, delivery and returns from Garšu buķete.', 'Основная информация о заказе, оплате, доставке и возврате товаров ' . $brand . '.')) . '</p></div><div class="llg-info-cards">';
    foreach ($cards as $card) {
        $html .= '<article><h3>' . esc_html($card[0]) . '</h3><p>' . esc_html($card[1]) . '</p></article>';
    }
    $html .= '</div><div class="llg-info-split"><div><h3>' . esc_html($copy('Pirms pasūtījuma', 'Before placing an order', 'Перед оформлением заказа')) . '</h3><ul><li>' . esc_html($copy('Pārbaudi preces aprakstu un cenu.', 'Check the product description and price.', 'Проверьте описание и цену товара.')) . '</li><li>' . esc_html($copy('Izvēlies pieejamo piegādes un apmaksas veidu.', 'Choose an available delivery and payment method.', 'Выберите доступный способ доставки и оплаты.')) . '</li><li>' . esc_html($copy('Pārbaudi kontaktinformāciju un piegādes adresi.', 'Check your contact and delivery details.', 'Проверьте контактные данные и адрес доставки.')) . '</li></ul></div><div><h3>' . esc_html($copy('Nepieciešama palīdzība?', 'Need help?', 'Нужна помощь?')) . '</h3><p>' . esc_html($copy('Jautājumu gadījumā sazinies ar Garšu buķete, izmantojot kontaktinformāciju šajā vietnē.', 'Contact Garšu buķete using the details on this site if you need help.', 'Если нужна помощь, свяжитесь с ' . $brand . ' по контактам, указанным на сайте.')) . '</p></div></div></section>';
    return $html;
}

function wpbbshop_v313_upsert_missing_page($slug, $title, $content, $excerpt, $lang) {
    $page = get_page_by_path($slug, OBJECT, 'page');
    if ($page) {
        if ($page->post_status !== 'publish') { wp_update_post(array('ID'=>$page->ID,'post_status'=>'publish')); }
        if (function_exists('pll_set_post_language')) { pll_set_post_language($page->ID, $lang); }
        return (int) $page->ID;
    }
    $id = wp_insert_post(array('post_type'=>'page','post_status'=>'publish','post_title'=>$title,'post_name'=>$slug,'post_content'=>$content,'post_excerpt'=>$excerpt,'comment_status'=>'closed','ping_status'=>'closed'), true);
    if (is_wp_error($id) || !$id) { return 0; }
    if (function_exists('pll_set_post_language')) { pll_set_post_language($id, $lang); }
    return (int) $id;
}
function wpbbshop_v313_ensure_pages() {
    if (!current_user_can('edit_theme_options')) { return; }
    $contact_lv = wpbbshop_v313_upsert_missing_page('kontakti','Kontakti',wpbbshop_v313_page_content('contact','lv'),'Sazinies ar Garšu buķete par precēm, piegādi un pasūtījumiem.','lv');
    $contact_en = wpbbshop_v313_upsert_missing_page('contact','Contact',wpbbshop_v313_page_content('contact','en'),'Contact Garšu buķete about products, delivery and orders.','en');
    $terms_lv = wpbbshop_v313_upsert_missing_page('pirksanas-noteikumi','Pirkšanas noteikumi',wpbbshop_v313_page_content('terms','lv'),'Garšu buķete pasūtīšanas, apmaksas, piegādes un atgriešanas informācija.','lv');
    $terms_en = wpbbshop_v313_upsert_missing_page('terms-and-conditions','Purchase terms',wpbbshop_v313_page_content('terms','en'),'Garšu buķete ordering, payment, delivery and returns information.','en');
    if (function_exists('pll_save_post_translations')) {
        foreach (array(array($contact_lv,$contact_en),array($terms_lv,$terms_en)) as $pair) {
            if (!$pair[0] || !$pair[1]) { continue; }
            $translations = function_exists('pll_get_post_translations') ? pll_get_post_translations($pair[0]) : array();
            if (!is_array($translations)) { $translations = array(); }
            $translations['lv'] = $pair[0];
            $translations['en'] = $pair[1];
            pll_save_post_translations($translations);
        }
    }
    if (get_option('wpbbshop_v313_rewrite_version') !== '3.0.13') {
        if (function_exists('wpbbshop_compare_feed_register_rewrites')) { wpbbshop_compare_feed_register_rewrites(); }
        flush_rewrite_rules(false);
        update_option('wpbbshop_v313_rewrite_version','3.0.13',false);
    }
}
add_action('after_switch_theme','wpbbshop_v313_ensure_pages',120);
add_action('admin_init','wpbbshop_v313_ensure_pages',120);

/** Latvian front-end strings for the quote/cart helper supplied by the parent/plugin. */
add_filter('gettext', function($translated, $text, $domain) {
    if (is_admin() || wpbbshop_v313_is_en() || ($domain === 'woocommerce' && function_exists('pll_current_language') && pll_current_language('slug') === 'ru')) { return $translated; }
    $map = array(
        'My Quote' => 'Cenu pieprasījums',
        'Add to Quote' => 'Pieprasīt cenu',
        'Request a Quote' => 'Pieprasīt cenu',
        'Your selection' => 'Jūsu izvēle',
        'Shopping cart' => 'Izvēlētās preces',
        'Your cart is ready when you are.' => 'Jūsu izvēlētās preces ir gatavas.',
        'Browse the catalogue and add products to compare your choices here.' => 'Pievienojiet preces, lai sagatavotu cenu pieprasījumu.',
        'Continue shopping' => 'Turpināt iepirkties',
        'View cart' => 'Apskatīt grozu',
        'Checkout' => 'Noformēt pasūtījumu',
    );
    return isset($map[$text]) ? $map[$text] : $translated;
}, 9999, 3);

/** Nicer wishlist/compare route before the legacy anonymous renderer runs. */
function wpbbshop_v313_render_list_route() {
    if (!isset($_GET['wpbbshop_list']) || !class_exists('WooCommerce')) { return; }
    $list = sanitize_key(wp_unslash($_GET['wpbbshop_list']));
    if (!in_array($list, array('wishlist','compare'), true)) { return; }
    status_header(200);
    get_header();
    $products = function_exists('wpbbshop_get_products_from_ids') ? wpbbshop_get_products_from_ids(wpbbshop_get_list_items($list)) : array();
    $is_compare = ($list === 'compare');
    $title = $is_compare ? wpbbshop_v313_t('Salīdzināt preces','Compare products') : wpbbshop_v313_t('Vēlmju saraksts','Wishlist');
    echo '<main class="llg-v313-catalog-page"><div class="wpbbshop-container"><section class="llg-v313-page-hero"><span>Garšu buķete</span><h1>'.esc_html($title).'</h1><p>'.esc_html(wpbbshop_v313_t('Saglabātās preces no šīs ierīces vai konta.','Products saved on this device or account.')).'</p></section>';
    if (!$products) {
        echo '<section class="llg-v313-empty"><h2>'.esc_html(wpbbshop_v313_t('Saraksts ir tukšs','The list is empty')).'</h2><p>'.esc_html(wpbbshop_v313_t('Pievieno preces no veikala, lai tās parādītos šeit.','Add products from the shop and they will appear here.')).'</p><a class="llg-v313-btn" href="'.esc_url(wc_get_page_permalink('shop')).'">'.esc_html(wpbbshop_v313_t('Skatīt preces','Browse products')).'</a></section>';
    } elseif ($is_compare) {
        echo '<div class="llg-v313-compare">';
        foreach ($products as $product) { echo function_exists('wpbbshop_green_product_card') ? wpbbshop_green_product_card($product) : wpbbshop_product_card($product); }
        echo '</div>';
    } else {
        echo '<div class="wpbbshop-bootstrap-products llg-v313-list-grid">';
        foreach ($products as $product) { echo '<div class="wpbbshop-bs-product-col">'.(function_exists('wpbbshop_green_product_card') ? wpbbshop_green_product_card($product) : wpbbshop_product_card($product)).'</div>'; }
        echo '</div>';
    }
    echo '</div></main>';
    get_footer();
    exit;
}
add_action('template_redirect','wpbbshop_v313_render_list_route',1);

/** Add page/body markers used by the last CSS layer. */
add_filter('body_class', function($classes) {
    if (isset($_GET['orderby']) && sanitize_key(wp_unslash($_GET['orderby'])) === 'date') { $classes[] = 'llg-v313-new-arrivals'; }
    if (is_page(array('kontakti','contact','pirksanas-noteikumi','terms-and-conditions'))) { $classes[] = 'llg-v313-managed-info'; }
    return $classes;
}, 999);

/** Final layout layer. Loaded after old parent/theme rules. */
function wpbbshop_v313_css() {
    if (is_admin()) { return; }
    ?>
    <style id="wpbbshop-v313-sitewide-css">
    body.wpbbshop-theme .wpbbshop-container,
    body.wpbbshop-theme .wpbbshop-container.container,
    body.wpbbshop-theme .llg-single-container,
    body.wpbbshop-theme .llg-account-shell>.wpbbshop-container,
    body.wpbbshop-theme .llg-woo-page{
      width:min(1480px,calc(100% - 48px))!important;max-width:1480px!important;margin-left:auto!important;margin-right:auto!important;padding-left:0!important;padding-right:0!important;transform:none!important;
    }
    body.wpbbshop-theme .llg-archive-page,body.wpbbshop-theme .llg-commerce-shell,body.wpbbshop-theme .wpbbshop-page-shell,body.wpbbshop-theme .wpbbshop-search-page,body.wpbbshop-theme .llg-v313-catalog-page{margin-left:0!important;padding-left:0!important;width:100%!important;max-width:none!important}

    /* Header search: quiet light-grey, centered icon at the far right. */
    body.wpbbshop-theme .llg-search-extended{padding-right:54px!important;grid-template-columns:175px minmax(0,1fr)!important;position:relative!important;overflow:visible!important}
    body.wpbbshop-theme .llg-search-submit,body.wpbbshop-theme .llg-search-extended>.llg-search-submit,body.wpbbshop-theme .llg-mobile-search>.llg-search-submit{
      position:absolute!important;right:0!important;top:0!important;bottom:0!important;left:auto!important;width:54px!important;min-width:54px!important;max-width:54px!important;height:52px!important;min-height:52px!important;margin:0!important;padding:0!important;border:0!important;border-left:1px solid #d7e0e5!important;border-radius:0 9px 9px 0!important;background:#eef2f4!important;color:#4d5d69!important;box-shadow:none!important;display:block!important;appearance:none!important;-webkit-appearance:none!important;
    }
    body.wpbbshop-theme .llg-search-submit:hover,body.wpbbshop-theme .llg-search-submit:focus-visible{background:#e3e9ec!important;color:#243846!important}
    body.wpbbshop-theme .llg-search-submit .wpbbshop-green-icon{display:none!important}
    body.wpbbshop-theme .llg-search-submit:before{content:""!important;position:absolute!important;width:16px!important;height:16px!important;border:2px solid currentColor!important;border-radius:50%!important;left:50%!important;top:50%!important;transform:translate(-58%,-58%)!important;box-sizing:border-box!important}
    body.wpbbshop-theme .llg-search-submit:after{content:""!important;position:absolute!important;width:8px!important;height:2px!important;background:currentColor!important;border:0!important;border-radius:2px!important;left:50%!important;top:50%!important;transform:translate(4px,5px) rotate(45deg)!important;transform-origin:left center!important}
    body.wpbbshop-theme .wpbbshop-search-results{padding:6px!important}
    body.wpbbshop-theme .wpbbshop-search-results-list{display:flex!important;flex-direction:column!important;grid-template-columns:none!important;gap:0!important;width:100%!important}
    body.wpbbshop-theme .wpbbshop-search-result{display:grid!important;grid-template-columns:72px minmax(0,1fr)!important;width:100%!important;gap:12px!important;padding:10px!important;border:0!important;border-bottom:1px solid #edf1f3!important;border-radius:0!important;background:#fff!important}
    body.wpbbshop-theme .wpbbshop-search-result:first-child{border-radius:9px 9px 0 0!important}body.wpbbshop-theme .wpbbshop-search-result:last-child{border-bottom:0!important}

    /* Category/archive pages: no Bootstrap .container side gap and consistent cards. */
    body.wpbbshop-theme .llg-archive-page{padding:28px 0 54px!important;background:#f5f7f9!important}
    body.wpbbshop-theme .llg-archive-page .wpbbshop-container{width:min(1480px,calc(100% - 48px))!important;max-width:1480px!important}
    body.wpbbshop-theme .wpbbshop-archive-layout{display:grid!important;grid-template-columns:280px minmax(0,1fr)!important;gap:24px!important;align-items:start!important;margin-top:18px!important}
    body.wpbbshop-theme .wpbbshop-archive-layout.wpbbshop-no-sidebar{grid-template-columns:minmax(0,1fr)!important}
    body.wpbbshop-theme .wpbbshop-archive-filter-col{display:block!important;position:relative!important;min-width:0!important;max-width:none!important}
    body.wpbbshop-theme .wpbbshop-archive-products-col{width:auto!important;min-width:0!important;max-width:none!important;margin:0!important;padding:0!important;float:none!important}
    body.wpbbshop-theme .wpbbshop-mobile-filter-toggle,body.wpbbshop-theme .wpbbshop-mobile-filter-close,body.wpbbshop-theme .wpbbshop-filter-overlay{display:none!important}
    body.wpbbshop-theme .wpbbshop-archive-sidebar{display:grid!important;gap:16px!important;padding:18px!important;border:1px solid #e4e8e9!important;border-radius:12px!important;background:#fff!important;box-shadow:0 6px 24px rgba(34,34,35,.06)!important}
    body.wpbbshop-theme .wpbbshop-filter-block{display:grid!important;gap:10px!important;padding-bottom:15px!important;border-bottom:1px solid #ece9e7!important}
    body.wpbbshop-theme .wpbbshop-filter-block:last-child{padding-bottom:0!important;border:0!important}
    body.wpbbshop-theme .wpbbshop-filter-block h3{margin:0!important;color:#222223!important;font-size:14px!important;font-weight:800!important}
    body.wpbbshop-theme .wpbbshop-filter-link{display:flex!important;align-items:center!important;justify-content:space-between!important;gap:10px!important;padding:7px 8px!important;border-radius:7px!important;color:#4f5053!important;font-size:13px!important;text-decoration:none!important}
    body.wpbbshop-theme .wpbbshop-filter-link:hover,body.wpbbshop-theme .wpbbshop-filter-link.is-active{background:#fff3f1!important;color:#c5222d!important}
    body.wpbbshop-theme .wpbbshop-filter-link em{color:#858080!important;font-size:11px!important;font-style:normal!important}
    body.wpbbshop-theme .wpbbshop-filter-block label{display:grid!important;gap:6px!important;color:#55565a!important;font-size:11px!important;font-weight:700!important}
    body.wpbbshop-theme .wpbbshop-filter-block input:not([type=checkbox]):not([type=range]),body.wpbbshop-theme .wpbbshop-filter-block select{box-sizing:border-box!important;width:100%!important;min-width:0!important;height:40px!important;padding:0 10px!important;border:1px solid #ddd9d7!important;border-radius:7px!important;background:#fff!important;color:#29292b!important;font-size:12px!important}
    body.wpbbshop-theme .wpbbshop-range-fields{display:grid!important;grid-template-columns:repeat(2,minmax(0,1fr))!important;gap:8px!important}
    body.wpbbshop-theme .wpbbshop-range-sliders input{width:100%!important;accent-color:#ed3038!important}
    body.wpbbshop-theme .wpbbshop-filter-block label.wpbbshop-check{display:flex!important;flex-direction:row!important;align-items:center!important;justify-content:flex-start!important;gap:8px!important;width:100%!important;text-align:left!important}
    body.wpbbshop-theme .wpbbshop-filter-block label.wpbbshop-check input[type=checkbox]{display:inline-block!important;flex:0 0 16px!important;width:16px!important;height:16px!important;min-width:16px!important;margin:0!important;accent-color:#ed3038!important}
    body.wpbbshop-theme .wpbbshop-price-filter button{min-height:42px!important;padding:0 14px!important;border:0!important;border-radius:7px!important;background:#ed3038!important;color:#fff!important;font-size:12px!important;font-weight:800!important;cursor:pointer!important}
    body.wpbbshop-theme .wpbbshop-filter-reset{color:#6e6c6b!important;font-size:12px!important;text-align:center!important}
    body.wpbbshop-theme .wpbbshop-filter-quick-grid{display:flex!important;flex-wrap:wrap!important;gap:7px!important}
    body.wpbbshop-theme .wpbbshop-filter-chip{display:inline-flex!important;align-items:center!important;min-height:32px!important;padding:0 10px!important;border:1px solid #e6dfdc!important;border-radius:999px!important;color:#57575b!important;font-size:11px!important;font-weight:700!important;text-decoration:none!important}
    body.wpbbshop-theme .wpbbshop-filter-chip:hover,body.wpbbshop-theme .wpbbshop-filter-chip.is-active{border-color:#ed3038!important;background:#ed3038!important;color:#fff!important}
    body.wpbbshop-theme .wpbbshop-trust-mini p{margin:0!important;color:#6b6867!important;font-size:12px!important}
    body.wpbbshop-theme .wpbbshop-trust-mini a{color:#c5222d!important;text-decoration:none!important}
    body.wpbbshop-theme .wpbbshop-bootstrap-products,body.wpbbshop-theme .llg-v313-list-grid{display:grid!important;grid-template-columns:repeat(4,minmax(0,1fr))!important;gap:18px!important;width:100%!important;margin:0!important;padding:0!important}
    body.wpbbshop-theme .wpbbshop-bs-product-col{width:100%!important;min-width:0!important;max-width:none!important;margin:0!important;padding:0!important;float:none!important}
    body.wpbbshop-theme .llg-archive-page .llg-product-card{width:100%!important;height:100%!important;min-width:0!important;max-width:100%!important;overflow:hidden!important}
    body.wpbbshop-theme .llg-archive-page .llg-card-image{height:230px!important}
    body.wpbbshop-theme .wpbbshop-archive-toolbar{width:100%!important;margin:0 0 18px!important}
    body.wpbbshop-theme .wpbbshop-no-products{min-width:0!important;max-width:100%!important;overflow-wrap:anywhere!important}

    @media(max-width:1100px){
      body.wpbbshop-theme .wpbbshop-archive-layout:not(.wpbbshop-no-sidebar){grid-template-columns:230px minmax(0,1fr)!important;gap:18px!important}
      body.wpbbshop-theme .wpbbshop-bootstrap-products{grid-template-columns:repeat(3,minmax(0,1fr))!important}
    }
    @media(max-width:980px){
      body.wpbbshop-theme .wpbbshop-archive-layout:not(.wpbbshop-no-sidebar){grid-template-columns:minmax(0,1fr)!important}
      body.wpbbshop-theme .wpbbshop-mobile-filter-toggle{display:inline-flex!important;align-items:center!important;justify-content:center!important;gap:8px!important;min-height:42px!important;margin:16px 0 0!important;padding:0 15px!important;border:1px solid #ed3038!important;border-radius:7px!important;background:#fff!important;color:#b91e28!important;font-size:13px!important;font-weight:800!important;cursor:pointer!important}
      body.wpbbshop-theme .wpbbshop-archive-filter-col{position:fixed!important;z-index:100001!important;top:0!important;right:auto!important;bottom:0!important;left:0!important;width:min(360px,calc(100vw - 36px))!important;max-width:none!important;padding:68px 18px 22px!important;background:#fff!important;box-shadow:12px 0 42px rgba(0,0,0,.18)!important;overflow-x:hidden!important;overflow-y:auto!important;transform:translateX(-110%)!important;visibility:hidden!important;transition:transform .22s ease,visibility .22s ease!important}
      body.wpbbshop-theme .wpbbshop-archive-filter-col.is-open{transform:translateX(0)!important;visibility:visible!important}
      body.wpbbshop-theme .wpbbshop-archive-filter-col .wpbbshop-archive-sidebar{padding:0!important;border:0!important;border-radius:0!important;box-shadow:none!important}
      body.wpbbshop-theme .wpbbshop-mobile-filter-close{display:inline-flex!important;position:absolute!important;top:15px!important;right:17px!important;align-items:center!important;justify-content:center!important;width:36px!important;height:36px!important;padding:0!important;border:1px solid #e7e1df!important;border-radius:50%!important;background:#fff!important;color:#262527!important;font-size:23px!important;line-height:1!important;cursor:pointer!important}
      body.wpbbshop-theme .wpbbshop-filter-overlay{display:none!important}
      body.wpbbshop-theme.wpbbshop-filters-open .wpbbshop-filter-overlay{display:block!important;position:fixed!important;z-index:100000!important;inset:0!important;width:100vw!important;height:100vh!important;padding:0!important;border:0!important;background:rgba(18,19,20,.48)!important}
      body.wpbbshop-theme.wpbbshop-filters-open{overflow:hidden!important}
      body.wpbbshop-theme .wpbbshop-bootstrap-products{grid-template-columns:repeat(2,minmax(0,1fr))!important;gap:14px!important}
    }
    @media(max-width:420px){
      body.wpbbshop-theme .wpbbshop-bootstrap-products{grid-template-columns:1fr!important}
    }

    /* Single product: one title, reliable image, balanced two-column layout. */
    body.single-product.wpbbshop-theme .llg-single-page{padding:30px 0 60px!important;background:#f5f7f9!important}
    body.single-product.wpbbshop-theme .llg-single-product-card{display:grid!important;grid-template-columns:minmax(0,1.08fr) minmax(390px,.92fr)!important;gap:28px!important;width:100%!important;margin:0!important;align-items:start!important}
    body.single-product.wpbbshop-theme .llg-single-gallery-panel,body.single-product.wpbbshop-theme .llg-single-summary-panel{width:100%!important;max-width:none!important;min-width:0!important}
    body.single-product.wpbbshop-theme .m38gallery-stage{height:520px!important;display:flex!important;align-items:center!important;justify-content:center!important;background:#fff!important;border-radius:12px!important;overflow:hidden!important}
    body.single-product.wpbbshop-theme .m38gallery-stage img{width:100%!important;height:100%!important;object-fit:contain!important;object-position:center!important;padding:14px!important}
    body.single-product.wpbbshop-theme .m38gallery-thumbs{display:flex!important;gap:8px!important;margin-top:10px!important;overflow-x:auto!important}
    body.single-product.wpbbshop-theme .m38gallery-thumb{flex:0 0 74px!important;width:74px!important;height:74px!important;border:1px solid #dfe7ec!important;border-radius:9px!important;background:#fff!important;padding:4px!important}
    body.single-product.wpbbshop-theme .m38gallery-thumb img{width:100%!important;height:100%!important;object-fit:contain!important}
    body.single-product.wpbbshop-theme .llg-single-summary-panel .product_title{font-size:clamp(30px,3vw,44px)!important;max-width:900px!important}
    body.single-product.wpbbshop-theme .llg-single-buybox{margin-top:18px!important}
    body.single-product.wpbbshop-theme .llg-single-tabs,body.single-product.wpbbshop-theme .wpbbshop-single-products-section{width:100%!important;max-width:none!important}
    body.single-product.wpbbshop-theme .woocommerce-tabs .panel{padding:24px!important;background:#fff!important;border:1px solid #e0e8ed!important;border-radius:0 12px 12px 12px!important}

    /* Account: neutralise WooCommerce float/width defaults. */
    body.woocommerce-account .llg-account-shell>.wpbbshop-container{width:min(1480px,calc(100% - 48px))!important;max-width:1480px!important}
    body.woocommerce-account .llg-myaccount-layout{display:grid!important;grid-template-columns:270px minmax(0,1fr)!important;gap:24px!important;width:100%!important;max-width:none!important}
    body.woocommerce-account .woocommerce-MyAccount-navigation,body.woocommerce-account .woocommerce-MyAccount-content{float:none!important;width:100%!important;max-width:none!important;margin:0!important}
    body.woocommerce-account .llg-myaccount-nav-card,body.woocommerce-account .llg-myaccount-content-card{width:100%!important;max-width:none!important;min-width:0!important}
    body.woocommerce-account .llg-myaccount-content-card>*{max-width:none!important}
    body.woocommerce-account .llg-dashboard-welcome p{max-width:900px!important}

    /* Search / wishlist / info pages share the archive proportions. */
    body.wpbbshop-theme .wpbbshop-search-page,body.wpbbshop-theme .llg-v313-catalog-page{background:#f5f7f9!important;padding:28px 0 56px!important;min-height:55vh!important}
    body.wpbbshop-theme .wpbbshop-search-hero,body.wpbbshop-theme .llg-v313-page-hero{margin:0 0 18px!important;padding:26px 28px!important;border:1px solid #dfe7ec!important;border-radius:14px!important;background:linear-gradient(120deg,#fff,#eef7f0)!important;box-shadow:0 7px 20px rgba(18,51,74,.04)!important}
    body.wpbbshop-theme .wpbbshop-search-hero h1,body.wpbbshop-theme .llg-v313-page-hero h1{margin:0!important;color:#12334a!important;font-size:38px!important;line-height:1.08!important}
    body.wpbbshop-theme .llg-v313-page-hero>span{display:block!important;margin-bottom:6px!important;color:#2b9748!important;font-size:10px!important;font-weight:900!important;letter-spacing:.12em!important}
    body.wpbbshop-theme .llg-v313-page-hero p{margin:8px 0 0!important;color:#687985!important}
    body.wpbbshop-theme .llg-v313-empty{padding:36px!important;border:1px solid #dfe7ec!important;border-radius:14px!important;background:#fff!important;text-align:center!important}
    body.wpbbshop-theme .llg-v313-btn{display:inline-flex!important;min-height:44px!important;align-items:center!important;padding:0 18px!important;border-radius:8px!important;background:#2b9748!important;color:#fff!important;font-weight:800!important;margin-top:10px!important}
    body.wpbbshop-theme .llg-v313-compare{display:grid!important;grid-template-columns:repeat(4,minmax(0,1fr))!important;gap:18px!important}

    /* Generic managed pages use the same content width and card rhythm. */
    body.wpbbshop-theme .wpbbshop-page-shell{width:min(1480px,calc(100% - 48px))!important;max-width:1480px!important;padding-top:28px!important;padding-bottom:56px!important}
    body.wpbbshop-theme .wpbbshop-page-heading{margin:0 0 18px!important;padding:24px 28px!important;border:1px solid #dfe7ec!important;border-radius:14px!important;background:linear-gradient(120deg,#fff,#eef7f0)!important}
    body.wpbbshop-theme .wpbbshop-page-heading h1{margin:0!important;font-size:38px!important;line-height:1.08!important;color:#12334a!important}
    body.wpbbshop-theme .wpbbshop-page-card{padding:28px!important;border:1px solid #dfe7ec!important;border-radius:14px!important;background:#fff!important;box-shadow:0 8px 28px rgba(18,51,74,.04)!important}
    body.wpbbshop-theme .llg-contact-managed{margin-top:20px!important;padding:22px!important;border:1px solid #e0e8ed!important;border-radius:12px!important;background:#fff!important}

    @media(max-width:1180px){
      body.wpbbshop-theme .wpbbshop-bootstrap-products,body.wpbbshop-theme .llg-v313-list-grid,body.wpbbshop-theme .llg-v313-compare{grid-template-columns:repeat(3,minmax(0,1fr))!important}
      body.single-product.wpbbshop-theme .llg-single-product-card{grid-template-columns:1fr!important}
      body.single-product.wpbbshop-theme .m38gallery-stage{height:460px!important}
    }
    @media(max-width:820px){
      body.wpbbshop-theme .wpbbshop-container,body.wpbbshop-theme .wpbbshop-container.container,body.wpbbshop-theme .llg-single-container,body.wpbbshop-theme .llg-account-shell>.wpbbshop-container,body.wpbbshop-theme .llg-woo-page,body.wpbbshop-theme .wpbbshop-page-shell{width:calc(100% - 20px)!important;max-width:none!important}
      body.wpbbshop-theme .llg-mobile-search{padding-right:46px!important;grid-template-columns:112px minmax(0,1fr)!important}
      body.wpbbshop-theme .llg-mobile-search>.llg-search-submit{width:46px!important;min-width:46px!important;max-width:46px!important;height:44px!important;min-height:44px!important;border-radius:0 8px 8px 0!important}
      body.wpbbshop-theme .wpbbshop-bootstrap-products,body.wpbbshop-theme .llg-v313-list-grid,body.wpbbshop-theme .llg-v313-compare{grid-template-columns:repeat(2,minmax(0,1fr))!important;gap:10px!important}
      body.single-product.wpbbshop-theme .m38gallery-stage{height:360px!important}
      body.woocommerce-account .llg-myaccount-layout{grid-template-columns:1fr!important}
      body.woocommerce-account .woocommerce-MyAccount-navigation ul{display:flex!important;gap:5px!important;overflow-x:auto!important;white-space:nowrap!important}
      body.woocommerce-account .woocommerce-MyAccount-navigation li{flex:0 0 auto!important}
      body.wpbbshop-theme .wpbbshop-search-hero h1,body.wpbbshop-theme .llg-v313-page-hero h1,body.wpbbshop-theme .wpbbshop-page-heading h1{font-size:30px!important}
    }
    @media(max-width:540px){
      body.wpbbshop-theme .wpbbshop-bootstrap-products,body.wpbbshop-theme .llg-v313-list-grid,body.wpbbshop-theme .llg-v313-compare{grid-template-columns:1fr!important}
      body.single-product.wpbbshop-theme .m38gallery-stage{height:300px!important}
      body.single-product.wpbbshop-theme .llg-single-summary-panel,body.single-product.wpbbshop-theme .llg-single-gallery-panel{padding:16px!important}
    }
    </style>
    <?php
}
add_action('wp_head','wpbbshop_v313_css',PHP_INT_MAX);
