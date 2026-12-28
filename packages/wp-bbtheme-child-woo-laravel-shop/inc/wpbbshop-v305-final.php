<?php
/**
 * Garšu buķete 3.0.5 final storefront repairs.
 * Small runtime layer for bilingual information pages, search and sale filtering.
 */
defined('ABSPATH') || exit;

function wpbbshop_v305_is_english() {
    return function_exists('pll_current_language') && pll_current_language('slug') === 'en';
}

/** Sale links must always show discounted products only. */
function wpbbshop_v305_force_sale_query($query) {
    if (is_admin() || empty($_GET['onsale']) || !class_exists('WooCommerce')) { return; }
    $sale_ids = wc_get_product_ids_on_sale();
    $query->set('post__in', !empty($sale_ids) ? array_values(array_unique(array_map('absint', $sale_ids))) : array(0));
}
add_action('woocommerce_product_query', 'wpbbshop_v305_force_sale_query', 999);
add_action('pre_get_posts', function($query) {
    if (is_admin() || !$query->is_main_query() || empty($_GET['onsale']) || !class_exists('WooCommerce')) { return; }
    if ($query->get('post_type') === 'product' || (function_exists('is_shop') && (is_shop() || is_product_taxonomy()))) {
        wpbbshop_v305_force_sale_query($query);
    }
}, 999);

function wpbbshop_v305_demo_image_url($product) {
    if (!$product || !is_a($product, 'WC_Product')) { return ''; }
    if (function_exists('wpbbshop_v315_demo_asset_url')) {
        $forced_demo = wpbbshop_v315_demo_asset_url($product);
        if ($forced_demo) { return $forced_demo; }
    }
    $image_id = $product->get_image_id();
    if ($image_id) {
        $url = wp_get_attachment_image_url($image_id, 'woocommerce_thumbnail');
        if ($url) { return $url; }
    }
    $map = array(
        'LL-DEMO-D20'=>'drill-v46.webp','LL-DEMO-C50'=>'compressor.webp','LL-DEMO-W200'=>'welder-v43-v46.webp',
        'LL-DEMO-G3500'=>'generator.webp','LL-DEMO-J3T'=>'jack-v43-v46.webp','LL-DEMO-A1500'=>'impact-wrench.webp',
        'LL-DEMO-S108'=>'tool-set.webp','LL-DEMO-B26'=>'blower-v45-v46.webp','LL-DEMO-BC52'=>'brushcutter.webp',
        'LL-DEMO-H10'=>'trimmer-head-v43-v46.webp','LL-DEMO-HALU'=>'aluminum-head-v45-v46.webp','LL-DEMO-L24'=>'trimmer-line-v45-v46.webp',
        'LL-DEMO-CS85'=>'chain-sharpener-v43-v46.webp','LL-DEMO-OP12'=>'oil-pump-v43-v46.webp',
    );
    $sku = (string) $product->get_sku();
    if (!empty($map[$sku])) {
        $path = get_stylesheet_directory() . '/assets/demo-products/' . $map[$sku];
        if (file_exists($path)) { return get_stylesheet_directory_uri() . '/assets/demo-products/' . $map[$sku]; }
    }
    $demo_image = sanitize_file_name((string) get_post_meta($product->get_id(), '_wpbbshop_demo_image', true));
    if ($demo_image !== '') {
        $demo_path = get_stylesheet_directory() . '/assets/demo-products/' . $demo_image;
        if (file_exists($demo_path)) { return get_stylesheet_directory_uri() . '/assets/demo-products/' . rawurlencode($demo_image); }
    }
    return function_exists('wc_placeholder_img_src') ? wc_placeholder_img_src('woocommerce_thumbnail') : '';
}

/** Richer AJAX search response. */
remove_action('wp_ajax_wpbbshop_product_search', 'wpbbshop_ajax_product_search');
remove_action('wp_ajax_nopriv_wpbbshop_product_search', 'wpbbshop_ajax_product_search');
add_action('wp_ajax_wpbbshop_product_search', 'wpbbshop_v305_ajax_product_search');
add_action('wp_ajax_nopriv_wpbbshop_product_search', 'wpbbshop_v305_ajax_product_search');
function wpbbshop_v305_ajax_product_search() {
    check_ajax_referer('wpbbshop_ajax', 'nonce');
    $term = isset($_GET['term']) ? sanitize_text_field(wp_unslash($_GET['term'])) : '';
    $items = array();
    if ($term !== '' && class_exists('WooCommerce')) {
        global $wpdb;
        $ids = array();
        if (ctype_digit($term) && get_post_type(absint($term)) === 'product') { $ids[] = absint($term); }
        $sku_ids = $wpdb->get_col($wpdb->prepare(
            "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_sku' AND meta_value LIKE %s LIMIT 12",
            '%' . $wpdb->esc_like($term) . '%'
        ));
        $ids = array_merge($ids, array_map('absint', (array) $sku_ids));
        $q = new WP_Query(array('post_type'=>'product','post_status'=>'publish','s'=>$term,'posts_per_page'=>12,'fields'=>'ids','no_found_rows'=>true));
        $ids = array_slice(array_values(array_unique(array_merge($ids, array_map('absint', (array) $q->posts)))), 0, 8);
        foreach ($ids as $id) {
            $product = wc_get_product($id);
            if (!$product || $product->get_status() !== 'publish' || strpos((string)$product->get_sku(), 'DEMO-BUSINESS-') === 0) { continue; }
            $terms = get_the_terms($id, 'product_cat');
            $category = (!is_wp_error($terms) && !empty($terms)) ? $terms[0]->name : '';
            $items[] = array(
                'id'=>$id,
                'title'=>$product->get_name(),
                'sku'=>$product->get_sku(),
                'price'=>html_entity_decode(wp_strip_all_tags(wc_price((float) $product->get_price())), ENT_QUOTES, get_bloginfo('charset')),
                'regularPrice'=>($product->is_on_sale() && $product->get_regular_price() !== '') ? html_entity_decode(wp_strip_all_tags(wc_price((float) $product->get_regular_price())), ENT_QUOTES, get_bloginfo('charset')) : '',
                'url'=>get_permalink($id),
                'image'=>wpbbshop_v305_demo_image_url($product),
                'category'=>$category,
                'stock'=>$product->is_in_stock()
                    ? garsu_bukete_text('Ir noliktavā', 'In stock', 'В наличии')
                    : garsu_bukete_text('Nav noliktavā', 'Out of stock', 'Нет в наличии'),
                'sale'=>$product->is_on_sale(),
            );
        }
    }
    wp_send_json_success(array(
        'items'=>$items,
        'allUrl'=>add_query_arg(array('s'=>rawurlencode($term),'post_type'=>'product'), garsu_bukete_home_url()),
        'allLabel'=>garsu_bukete_text('Skatīt visus rezultātus', 'View all results', 'Все результаты'),
        'emptyLabel'=>garsu_bukete_text('Preces netika atrastas.', 'No products found.', 'Товары не найдены.'),
    ));
}

function wpbbshop_v305_info_content($lang, $type) {
    $copy = function($lv, $en, $ru) use ($lang) {
        return array('en'=>$en, 'ru'=>$ru)[$lang] ?? $lv;
    };
    if ($type === 'about') {
        $intro = $copy(
            'Garšu buķete piedāvā garšvielas, garšvielu maisījumus, tēju un gardumus ikdienai un svētku reizēm.',
            'Garšu buķete offers spices, spice blends, tea and treats for everyday meals and special occasions.',
            'Garšu buķete предлагает специи, смеси специй, чай и угощения на каждый день и для особых случаев.'
        );
        $items = array(
            array($copy('Mūsu sortiments','Our range','Наш ассортимент'), $copy('Atklāj garšvielas, maisījumus, tēju, saldumus un citas gardas preces.','Discover spices, blends, tea, sweets and other treats.','Откройте для себя специи, смеси, чай, сладости и другие вкусные товары.')),
            array($copy('Kur mūs atrast','Where to find us','Где нас найти'), $copy('Garšu buķetes veikali atrodas Jūrmalā un Rīgā. Aktuālās adreses ir norādītas šajā vietnē.','Garšu buķete shops are located in Jūrmala and Riga. Current addresses are listed on this site.','Магазины Garšu buķete находятся в Юрмале и Риге. Актуальные адреса указаны на сайте.')),
            array($copy('Sazinies ar mums','Get in touch','Свяжитесь с нами'), $copy('Jautājumu par sortimentu, pasūtījumu vai vairumtirdzniecību gadījumā sazinies ar Garšu buķete.','Contact Garšu buķete with questions about products, orders or wholesale.','Свяжитесь с Garšu buķete по вопросам ассортимента, заказов или оптовых продаж.'))
        );
        $heading = $copy('Par Garšu buķete','About Garšu buķete','О Garšu buķete');
    } else {
        $intro = $copy(
            'Pieejamie piegādes un saņemšanas veidi un to izmaksas tiek parādītas pasūtījuma noformēšanas laikā.',
            'Available delivery and collection methods and their costs are shown during checkout.',
            'Доступные способы доставки и получения заказа, а также их стоимость отображаются при оформлении заказа.'
        );
        $items = array(
            array($copy('Piegāde','Delivery','Доставка'), $copy('Pieejamie veidi ir atkarīgi no precēm un galamērķa. Pirms pasūtījuma apstiprināšanas pārbaudi noformēšanā norādīto cenu.','Available methods depend on the products and destination. Check the displayed cost before confirming your order.','Доступные способы зависят от товаров и адреса. Проверьте стоимость перед подтверждением заказа.')),
            array($copy('Piegādes laiks','Delivery time','Срок доставки'), garsu_bukete_delivery_time($lang)),
            array($copy('Saņemšana veikalā','Store collection','Получение в магазине'), $copy('Saņemšana veikalā ir pieejama tikai tad, ja tā tiek piedāvāta noformēšanas laikā vai iepriekš saskaņota ar Garšu buķete.','Store collection is available only when offered during checkout or arranged in advance with Garšu buķete.','Получение в магазине доступно, только если этот способ предложен при оформлении заказа или согласован заранее с Garšu buķete.')),
            array($copy('Apmaksa','Payment','Оплата'), $copy('Pasūtījumam pieejamie apmaksas veidi tiek parādīti noformēšanas laikā.','The payment methods available for your order are shown during checkout.','Доступные способы оплаты отображаются при оформлении заказа.'))
        );
        $heading = $copy('Piegāde un apmaksa','Delivery and payment','Доставка и оплата');
    }
    $html = '<section class="llg-info-pro"><div class="llg-info-intro"><span>GARŠU BUĶETE</span><h2>' . esc_html($heading) . '</h2><p>' . esc_html($intro) . '</p></div><div class="llg-info-cards">';
    foreach ($items as $item) {
        $html .= '<article><h3>' . esc_html($item[0]) . '</h3><p>' . esc_html($item[1]) . '</p></article>';
    }
    return $html . '</div></section>';
}

function wpbbshop_v305_upsert_page($slug, $title, $content, $excerpt, $lang) {
    $page = get_page_by_path($slug, OBJECT, 'page');
    if ($page && in_array($slug, ['par-mums', 'about-us'], true) && has_blocks($page->post_content)) {
        return (int) $page->ID;
    }
    $data = array('post_type'=>'page','post_status'=>'publish','post_title'=>$title,'post_name'=>$slug,'post_content'=>$content,'post_excerpt'=>$excerpt,'comment_status'=>'closed','ping_status'=>'closed');
    if ($page) { $data['ID'] = $page->ID; $id = wp_update_post($data, true); }
    else { $id = wp_insert_post($data, true); }
    if (is_wp_error($id) || !$id) { return 0; }
    if (function_exists('pll_set_post_language')) { pll_set_post_language($id, $lang); }
    return absint($id);
}

function wpbbshop_v305_ensure_bilingual_pages() {
    if (!current_user_can('edit_theme_options')) { return; }
    $version = '3.0.6';
    if (get_option('wpbbshop_v305_pages') === $version && get_page_by_path('par-mums') && get_page_by_path('piegade-un-apmaksa')) { return; }
    $about_lv = wpbbshop_v305_upsert_page('par-mums','Par mums',wpbbshop_v305_info_content('lv','about'),'Garšu buķete garšvielas, garšvielu maisījumi, tēja un gardumi.','lv');
    $about_en = wpbbshop_v305_upsert_page('about-us','About us',wpbbshop_v305_info_content('en','about'),'Spices, spice blends, tea and treats from Garšu buķete.','en');
    $delivery_lv = wpbbshop_v305_upsert_page('piegade-un-apmaksa','Piegāde un apmaksa',wpbbshop_v305_info_content('lv','delivery'),'Piegādes un apmaksas iespējas tiek parādītas pasūtījuma noformēšanas laikā.','lv');
    $delivery_en = wpbbshop_v305_upsert_page('delivery-payment','Delivery and payment',wpbbshop_v305_info_content('en','delivery'),'Available delivery and payment methods are shown during checkout.','en');
    if (function_exists('pll_save_post_translations')) {
        foreach (array(array($about_lv,$about_en),array($delivery_lv,$delivery_en)) as $pair) {
            if (!$pair[0] || !$pair[1]) { continue; }
            $translations = function_exists('pll_get_post_translations') ? pll_get_post_translations($pair[0]) : array();
            if (!is_array($translations)) { $translations = array(); }
            $translations['lv'] = $pair[0];
            $translations['en'] = $pair[1];
            pll_save_post_translations($translations);
        }
    }
    update_option('wpbbshop_v305_pages', $version, false);
}
add_action('admin_init', 'wpbbshop_v305_ensure_bilingual_pages', 45);
add_action('after_switch_theme', 'wpbbshop_v305_ensure_bilingual_pages', 45);

add_filter('body_class', function($classes) {
    if (is_page(array('par-mums','about-us','piegade-un-apmaksa','delivery-payment'))) { $classes[] = 'llg-pro-info-page'; }
    return $classes;
}, 90);

/** Small repair pass: correct page/menu URLs and clear sale/search transients without touching orders. */
function wpbbshop_v305_runtime_repair() {
    update_option('woocommerce_coming_soon', 'no', false);
    update_option('woocommerce_store_pages_only', 'no', false);
    delete_transient('wc_products_onsale');
    if (function_exists('wc_delete_product_transients')) { wc_delete_product_transients(); }
}
add_action('after_switch_theme', 'wpbbshop_v305_runtime_repair', 80);
