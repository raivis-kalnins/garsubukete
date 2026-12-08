<?php
/**
 * WooCommerce product selection for the homepage monthly offer.
 */
defined('ABSPATH') || exit;

if (!defined('WPBBSHOP_MONTHLY_PICKS_OPTION')) {
    define('WPBBSHOP_MONTHLY_PICKS_OPTION', 'wpbbshop_monthly_picks_v333');
}

function wpbbshop_v333_monthly_current_month() {
    return wp_date('Y-m');
}

function wpbbshop_v333_month_name($month, $case_name = 'dative', $is_en = false) {
    $number = (int) substr((string) $month, 5, 2);
    if ($number < 1 || $number > 12) { $number = (int) wp_date('n', current_time('timestamp')); }

    if ($is_en) {
        $names = array(1=>'January',2=>'February',3=>'March',4=>'April',5=>'May',6=>'June',7=>'July',8=>'August',9=>'September',10=>'October',11=>'November',12=>'December');
        return $names[$number];
    }

    if ($case_name === 'locative') {
        $names = array(1=>'janvari',2=>'februari',3=>'marta',4=>'aprili',5=>'maija',6=>'junija',7=>'julija',8=>'augusta',9=>'septembri',10=>'oktobri',11=>'novembri',12=>'decembri');
    } else {
        $names = array(1=>'janvarim',2=>'februarim',3=>'martam',4=>'aprilim',5=>'maijam',6=>'junijam',7=>'julijam',8=>'augustam',9=>'septembrim',10=>'oktobrim',11=>'novembrim',12=>'decembrim');
    }

    // Restore Latvian diacritics without relying on locale packages.
    $replace = array(
        'janvari'=>'janvārī','februari'=>'februārī','marta'=>'martā','aprili'=>'aprīlī','maija'=>'maijā','junija'=>'jūnijā','julija'=>'jūlijā','augusta'=>'augustā','septembri'=>'septembrī','oktobri'=>'oktobrī','novembri'=>'novembrī','decembri'=>'decembrī',
        'janvarim'=>'janvārim','februarim'=>'februārim','martam'=>'martam','aprilim'=>'aprīlim','maijam'=>'maijam','junijam'=>'jūnijam','julijam'=>'jūlijam','augustam'=>'augustam','septembrim'=>'septembrim','oktobrim'=>'oktobrim','novembrim'=>'novembrim','decembrim'=>'decembrim',
    );
    return isset($replace[$names[$number]]) ? $replace[$names[$number]] : $names[$number];
}

function wpbbshop_v333_monthly_default_ids() {
    $ids = array();
    if (!function_exists('wc_get_product_id_by_sku')) { return $ids; }

    $preferred = array('LL-DEMO-H10','LL-DEMO-G3500','LL-DEMO-A1500');
    foreach ($preferred as $sku) {
        $id = absint(wc_get_product_id_by_sku($sku));
        if ($id && !in_array($id, $ids, true)) { $ids[] = $id; }
    }

    if (count($ids) < 3 && function_exists('wc_get_product_ids_on_sale')) {
        foreach ((array) wc_get_product_ids_on_sale() as $id) {
            $id = absint($id);
            if ($id && !in_array($id, $ids, true)) { $ids[] = $id; }
            if (count($ids) >= 3) { break; }
        }
    }
    return array_slice($ids, 0, 3);
}

function wpbbshop_v333_monthly_defaults() {
    $ids = wpbbshop_v333_monthly_default_ids();
    return array(
        'enabled' => '1',
        'month' => wpbbshop_v333_monthly_current_month(),
        'custom_title' => '',
        'product_1' => isset($ids[0]) ? (string) absint($ids[0]) : '',
        'product_2' => isset($ids[1]) ? (string) absint($ids[1]) : '',
        'product_3' => isset($ids[2]) ? (string) absint($ids[2]) : '',
    );
}

function wpbbshop_v333_monthly_product_ids($settings) {
    $values = $settings['product_ids'] ?? [
        $settings['product_1'] ?? 0,
        $settings['product_2'] ?? 0,
        $settings['product_3'] ?? 0,
    ];
    return array_values(array_unique(array_filter(array_map('absint', (array) $values))));
}

function wpbbshop_v333_monthly_get_settings() {
    $saved = get_option(WPBBSHOP_MONTHLY_PICKS_OPTION, []);
    return is_array($saved) ? wp_parse_args($saved, [
        'enabled' => '1',
        'month' => wpbbshop_v333_monthly_current_month(),
        'custom_title' => '',
        'titles' => [],
    ]) : wpbbshop_v333_monthly_defaults();
}

function wpbbshop_v333_monthly_title(array $settings, string $language): string {
    $title = $settings['titles'][$language] ?? ($language === 'lv' ? ($settings['custom_title'] ?? '') : '');
    if ($title !== '' && !preg_match('/^\s*3\s*(izvēles|picks|things)\b/ui', $title)) {
        return $title;
    }
    return garsu_bukete_text('Mēneša piedāvājums', 'Monthly offer', 'Предложение месяца', '', $language);
}

function wpbbshop_v333_monthly_is_active(array $settings): bool {
    return !empty($settings['enabled']) && $settings['month'] === wpbbshop_v333_monthly_current_month();
}

function wpbbshop_v333_monthly_seed_once() {
    if (!class_exists('WooCommerce')) { return; }
    if (get_option(WPBBSHOP_MONTHLY_PICKS_OPTION, false) !== false) { return; }
    update_option(WPBBSHOP_MONTHLY_PICKS_OPTION, wpbbshop_v333_monthly_defaults(), false);
}
add_action('init', 'wpbbshop_v333_monthly_seed_once', 40);

function wpbbshop_v333_monthly_sanitize($input) {
    $input = is_array($input) ? $input : array();
    $out = array();
    $out['enabled'] = !empty($input['enabled']) ? '1' : '0';

    $month = isset($input['month']) ? sanitize_text_field(wp_unslash($input['month'])) : '';
    if (!preg_match('/^[0-9]{4}-(0[1-9]|1[0-2])$/', $month)) {
        $month = wpbbshop_v333_monthly_current_month();
    }
    $out['month'] = $month;
    $out['titles'] = [];
    foreach (['lv', 'en', 'ru'] as $language) {
        $out['titles'][$language] = sanitize_text_field($input['titles'][$language] ?? ($language === 'lv' ? ($input['custom_title'] ?? '') : ''));
    }
    $out['product_ids'] = array_values(array_filter(
        wpbbshop_v333_monthly_product_ids($input),
        static fn ($id) => get_post_type($id) === 'product'
    ));
    return $out;
}

add_action('admin_init', function() {
    register_setting('wpbbshop_monthly_picks_group', WPBBSHOP_MONTHLY_PICKS_OPTION, array('sanitize_callback'=>'wpbbshop_v333_monthly_sanitize'));
});

add_action('admin_menu', function () {
    $title = wpbbshop_v333_monthly_title([], strtolower(strtok(get_user_locale(), '_-')));
    add_theme_page($title, $title, 'manage_options', 'wpbbshop-monthly-picks', 'wpbbshop_v333_monthly_admin_page');
}, 30);

function wpbbshop_v333_monthly_admin_page() {
    if (!current_user_can('manage_options')) { return; }

    $settings = wpbbshop_v333_monthly_get_settings();
    $language = strtolower(strtok(get_user_locale(), '_-'));
    $text = static fn ($lv, $en, $ru) => garsu_bukete_text($lv, $en, $ru, '', $language);
    $option = WPBBSHOP_MONTHLY_PICKS_OPTION;
    ?>
    <div class="wrap">
        <h1><?php echo esc_html(wpbbshop_v333_monthly_title([], $language)); ?></h1>
        <p><?php echo esc_html($text('Izvēlētajā mēnesī piedāvājums aizstāj sākumlapas sadaļu “Populārākās preces”.', 'During the selected month, the offer replaces the Popular products section on the homepage.', 'В выбранном месяце предложение заменяет раздел «Популярные товары» на главной странице.')); ?></p>
        <?php settings_errors(); ?>
        <form method="post" action="<?php echo esc_url(admin_url('options.php')); ?>">
            <?php settings_fields('wpbbshop_monthly_picks_group'); ?>
            <table class="form-table">
                <tr>
                    <th scope="row"><?php echo esc_html($text('Rādīšana', 'Visibility', 'Отображение')); ?></th>
                    <td><label>
                        <input type="checkbox" name="<?php echo esc_attr($option); ?>[enabled]" value="1" <?php checked(!empty($settings['enabled'])); ?>>
                        <?php echo esc_html($text('Ieslēgt mēneša piedāvājumu', 'Enable monthly offer', 'Включить предложение месяца')); ?>
                    </label></td>
                </tr>
                <tr>
                    <th scope="row"><label for="ll-monthly-month"><?php echo esc_html($text('Mēnesis', 'Month', 'Месяц')); ?></label></th>
                    <td><input id="ll-monthly-month" type="month" name="<?php echo esc_attr($option); ?>[month]" value="<?php echo esc_attr($settings['month']); ?>"></td>
                </tr>
                <tr>
                    <th scope="row"><label for="ll-monthly-products"><?php echo esc_html($text('Preces', 'Products', 'Товары')); ?></label></th>
                    <td>
                        <input type="hidden" name="<?php echo esc_attr($option); ?>[product_ids][]" value="0">
                        <select id="ll-monthly-products" class="wc-product-search" multiple style="width:100%;max-width:520px"
                            name="<?php echo esc_attr($option); ?>[product_ids][]"
                            data-action="woocommerce_json_search_products"
                            data-placeholder="<?php echo esc_attr($text('Meklēt pēc nosaukuma vai SKU', 'Search by name or SKU', 'Поиск по названию или артикулу')); ?>">
                            <?php foreach (wpbbshop_v333_monthly_product_ids($settings) as $id) :
                                $product = function_exists('wc_get_product') ? wc_get_product($id) : false;
                                if (!$product) { continue; } ?>
                                <option value="<?php echo esc_attr($id); ?>" selected><?php echo esc_html(wp_strip_all_tags($product->get_formatted_name())); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <p class="description"><?php echo esc_html($text('Var pievienot vairākas preces. Ja saraksts ir tukšs, piedāvājumā izmanto populārās preces ar cenu. Cenas nosaka WooCommerce.', 'Select multiple products. An empty list uses priced popular products. Prices come from WooCommerce.', 'Можно выбрать несколько товаров. Если список пуст, используются популярные товары с ценой. Цены берутся из WooCommerce.')); ?></p>
                    </td>
                </tr>
                <?php foreach (['lv' => 'Latviešu', 'en' => 'English', 'ru' => 'Русский'] as $slug => $name) : ?>
                    <tr>
                        <th scope="row"><label for="ll-monthly-title-<?php echo esc_attr($slug); ?>"><?php echo esc_html($text('Virsraksts', 'Title', 'Заголовок') . ' (' . $name . ')'); ?></label></th>
                        <td><input id="ll-monthly-title-<?php echo esc_attr($slug); ?>" class="regular-text" type="text"
                            name="<?php echo esc_attr($option); ?>[titles][<?php echo esc_attr($slug); ?>]"
                            value="<?php echo esc_attr($settings['titles'][$slug] ?? ($slug === 'lv' ? ($settings['custom_title'] ?? '') : '')); ?>"
                            placeholder="<?php echo esc_attr(wpbbshop_v333_monthly_title([], $slug)); ?>"></td>
                    </tr>
                <?php endforeach; ?>
            </table>
            <?php submit_button($text('Saglabāt mēneša piedāvājumu', 'Save monthly offer', 'Сохранить предложение месяца')); ?>
        </form>
    </div>
    <?php
}

add_action('admin_enqueue_scripts', function($hook) {
    if ($hook !== 'appearance_page_wpbbshop-monthly-picks') { return; }
    if (wp_script_is('wc-enhanced-select', 'registered')) { wp_enqueue_script('wc-enhanced-select'); }
    if (wp_style_is('woocommerce_admin_styles', 'registered')) { wp_enqueue_style('woocommerce_admin_styles'); }
});

function wpbbshop_v333_monthly_selected_products(array $settings, string $language = ''): array {
    $products = [];
    if (!function_exists('wc_get_product')) { return $products; }

    foreach (wpbbshop_v333_monthly_product_ids($settings) as $id) {
        $translated = $language && function_exists('pll_get_post') ? absint(pll_get_post($id, $language)) : 0;
        if ($translated && get_post_status($translated) === 'publish') {
            $id = $translated;
        }
        if (isset($products[$id])) { continue; }
        $product = wc_get_product($id);
        if ($product && $product->get_status() === 'publish' && $product->is_visible() && (float) $product->get_price() > 0) {
            $products[$id] = $product;
        }
    }
    return array_values($products);
}

function wpbbshop_v333_discount_percent($product) {
    if (!$product || !is_a($product, 'WC_Product') || $product->is_type('variable')) { return 0; }
    $regular = (float) $product->get_regular_price();
    $sale = (float) $product->get_sale_price();
    if ($regular <= 0 || $sale <= 0 || $sale >= $regular) { return 0; }
    return max(1, (int) round((($regular - $sale) / $regular) * 100));
}

function wpbbshop_v333_month_number($month) {
    $number = (int) substr((string) $month, 5, 2);
    if ($number < 1 || $number > 12) { $number = (int) wp_date('n', current_time('timestamp')); }
    return $number;
}

function wpbbshop_v333_monthly_season($month) {
    $number = wpbbshop_v333_month_number($month);
    if (in_array($number, array(12, 1, 2), true)) { return 'winter'; }
    if (in_array($number, array(3, 4, 5), true)) { return 'spring'; }
    if (in_array($number, array(6, 7, 8), true)) { return 'summer'; }
    return 'autumn';
}

function wpbbshop_v333_monthly_season_label($season, $is_en = false) {
    $labels = $is_en
        ? array(
            'winter' => 'Winter mood',
            'spring' => 'Spring bloom',
            'summer' => 'Midsummer mood',
            'autumn' => 'Autumn picks',
        )
        : array(
            'winter' => 'Ziemas noskaņa',
            'spring' => 'Pavasara ziedi',
            'summer' => 'Jāņu noskaņa',
            'autumn' => 'Rudens izlase',
        );
    return isset($labels[$season]) ? $labels[$season] : ($is_en ? 'Special offers' : 'Īpašie piedāvājumi');
}

function wpbbshop_v333_monthly_art_svg($season) {
    ob_start();
    switch ($season) {
        case 'winter': ?>
            <svg class="ll33-art-svg ll33-art-svg--winter" viewBox="0 0 260 170" xmlns="http://www.w3.org/2000/svg" role="img" aria-hidden="true">
              <g class="ll33-art-float ll33-art-float--slow">
                <circle class="ll33-art-soft" cx="130" cy="138" r="56"/>
                <polygon class="ll33-art-accent" points="130,38 165,84 148,84 178,120 82,120 112,84 95,84"/>
                <rect class="ll33-art-detail" x="121" y="120" width="18" height="20" rx="4"/>
                <circle class="ll33-art-highlight" cx="112" cy="88" r="4"/>
                <circle class="ll33-art-highlight" cx="130" cy="72" r="4"/>
                <circle class="ll33-art-highlight" cx="147" cy="94" r="4"/>
              </g>
              <g class="ll33-art-spin ll33-art-spin--soft">
                <path class="ll33-art-line-shape" d="M130 22 L130 38"/>
                <path class="ll33-art-line-shape" d="M118 30 L142 30"/>
                <path class="ll33-art-line-shape" d="M121 23 L139 37"/>
                <path class="ll33-art-line-shape" d="M139 23 L121 37"/>
              </g>
              <g class="ll33-art-drift ll33-art-drift--1"><circle class="ll33-art-spark" cx="72" cy="50" r="5"/></g>
              <g class="ll33-art-drift ll33-art-drift--2"><circle class="ll33-art-spark" cx="190" cy="44" r="4"/></g>
              <g class="ll33-art-drift ll33-art-drift--3"><circle class="ll33-art-spark" cx="205" cy="98" r="5"/></g>
              <g class="ll33-art-drift ll33-art-drift--4"><circle class="ll33-art-spark" cx="56" cy="108" r="4"/></g>
            </svg>
        <?php break;
        case 'spring': ?>
            <svg class="ll33-art-svg ll33-art-svg--spring" viewBox="0 0 260 170" xmlns="http://www.w3.org/2000/svg" role="img" aria-hidden="true">
              <path class="ll33-art-branch" d="M72 124 C110 98 130 84 178 58"/>
              <path class="ll33-art-branch ll33-art-branch--two" d="M98 132 C126 110 152 98 194 90"/>
              <g class="ll33-art-float ll33-art-float--slow">
                <g class="ll33-art-flower ll33-art-flower--1" transform="translate(112 88)">
                  <circle class="ll33-art-petal" cx="0" cy="-13" r="10"/><circle class="ll33-art-petal" cx="12" cy="-4" r="10"/><circle class="ll33-art-petal" cx="8" cy="11" r="10"/><circle class="ll33-art-petal" cx="-8" cy="11" r="10"/><circle class="ll33-art-petal" cx="-12" cy="-4" r="10"/><circle class="ll33-art-core" cx="0" cy="0" r="6"/>
                </g>
                <g class="ll33-art-flower ll33-art-flower--2" transform="translate(156 66)">
                  <circle class="ll33-art-petal" cx="0" cy="-11" r="9"/><circle class="ll33-art-petal" cx="11" cy="-2" r="9"/><circle class="ll33-art-petal" cx="7" cy="10" r="9"/><circle class="ll33-art-petal" cx="-7" cy="10" r="9"/><circle class="ll33-art-petal" cx="-11" cy="-2" r="9"/><circle class="ll33-art-core" cx="0" cy="0" r="5"/>
                </g>
              </g>
              <g class="ll33-art-drift ll33-art-drift--1"><ellipse class="ll33-art-petal-fall" cx="78" cy="56" rx="8" ry="5" transform="rotate(-12 78 56)"/></g>
              <g class="ll33-art-drift ll33-art-drift--2"><ellipse class="ll33-art-petal-fall" cx="188" cy="44" rx="7" ry="5" transform="rotate(24 188 44)"/></g>
              <g class="ll33-art-drift ll33-art-drift--3"><ellipse class="ll33-art-petal-fall" cx="210" cy="106" rx="8" ry="5" transform="rotate(-28 210 106)"/></g>
            </svg>
        <?php break;
        case 'summer': ?>
            <svg class="ll33-art-svg ll33-art-svg--summer" viewBox="0 0 260 170" xmlns="http://www.w3.org/2000/svg" role="img" aria-hidden="true">
              <g class="ll33-art-float ll33-art-float--slow">
                <circle class="ll33-art-ring-shape" cx="128" cy="88" r="44"/>
                <circle class="ll33-art-ring-center" cx="128" cy="88" r="16"/>
              </g>
              <g class="ll33-art-spin">
                <ellipse class="ll33-art-leaf" cx="128" cy="34" rx="11" ry="23"/>
                <ellipse class="ll33-art-leaf" cx="171" cy="49" rx="11" ry="23" transform="rotate(45 171 49)"/>
                <ellipse class="ll33-art-leaf" cx="192" cy="88" rx="11" ry="23" transform="rotate(90 192 88)"/>
                <ellipse class="ll33-art-leaf" cx="171" cy="127" rx="11" ry="23" transform="rotate(135 171 127)"/>
                <ellipse class="ll33-art-leaf" cx="128" cy="142" rx="11" ry="23"/>
                <ellipse class="ll33-art-leaf" cx="85" cy="127" rx="11" ry="23" transform="rotate(-135 85 127)"/>
                <ellipse class="ll33-art-leaf" cx="64" cy="88" rx="11" ry="23" transform="rotate(90 64 88)"/>
                <ellipse class="ll33-art-leaf" cx="85" cy="49" rx="11" ry="23" transform="rotate(-45 85 49)"/>
              </g>
              <circle class="ll33-art-sun" cx="210" cy="42" r="15"/>
              <g class="ll33-art-drift ll33-art-drift--4"><circle class="ll33-art-spark" cx="56" cy="112" r="4"/></g>
            </svg>
        <?php break;
        default: ?>
            <svg class="ll33-art-svg ll33-art-svg--autumn" viewBox="0 0 260 170" xmlns="http://www.w3.org/2000/svg" role="img" aria-hidden="true">
              <g class="ll33-art-float ll33-art-float--slow">
                <path class="ll33-art-leaf-shape ll33-art-leaf-shape--1" d="M92 56 C116 38 138 48 138 74 C138 103 115 116 92 118 C79 96 76 75 92 56 Z"/>
                <path class="ll33-art-leaf-shape ll33-art-leaf-shape--2" d="M152 52 C174 40 194 48 198 73 C203 99 187 115 166 121 C149 103 142 79 152 52 Z"/>
                <path class="ll33-art-leaf-shape ll33-art-leaf-shape--3" d="M126 76 C145 67 161 75 164 95 C167 112 156 126 139 132 C123 117 118 97 126 76 Z"/>
              </g>
              <path class="ll33-art-vein" d="M108 58 C112 78 111 95 103 114"/>
              <path class="ll33-art-vein" d="M170 56 C176 78 177 97 169 118"/>
              <path class="ll33-art-vein" d="M143 79 C146 94 145 108 140 125"/>
              <g class="ll33-art-drift ll33-art-drift--1"><circle class="ll33-art-spark" cx="64" cy="54" r="5"/></g>
              <g class="ll33-art-drift ll33-art-drift--2"><circle class="ll33-art-spark" cx="206" cy="48" r="4"/></g>
              <g class="ll33-art-drift ll33-art-drift--3"><circle class="ll33-art-spark" cx="214" cy="112" r="5"/></g>
            </svg>
        <?php break;
    }
    return ob_get_clean();
}

function wpbbshop_v333_monthly_promo_html($is_en = false) {
    if (!class_exists('WooCommerce')) { return ''; }
    $settings = wpbbshop_v333_monthly_get_settings();
    if (empty($settings['enabled']) || $settings['enabled'] !== '1') { return ''; }
    if ((string) $settings['month'] !== wpbbshop_v333_monthly_current_month()) { return ''; }

    $products = wpbbshop_v333_monthly_selected_products($settings);
    if (count($products) < 1) { return ''; }

    $month_locative = wpbbshop_v333_month_name($settings['month'], 'locative', $is_en);
    $season = wpbbshop_v333_monthly_season($settings['month']);
    $season_class = 'll33-season-' . $season;
    $season_label = wpbbshop_v333_monthly_season_label($season, $is_en);
    $language = function_exists('pll_current_language') ? pll_current_language('slug') : ($is_en ? 'en' : 'lv');
    $title = wpbbshop_v333_monthly_title($settings, $language ?: 'lv');
    $eyebrow = $is_en ? ('Only in ' . $month_locative) : ('Tikai ' . $month_locative);
    $sub = $is_en ? 'Selected products for this month.' : 'Šī mēneša izvēlētās preces.';

    ob_start(); ?>
    <section class="ll33-monthly-promo <?php echo esc_attr($season_class); ?>" aria-label="<?php echo esc_attr($title); ?>">
      <div class="ll33-monthly-head">
        <div class="ll33-monthly-head-copy">
          <span class="ll33-monthly-kicker"><?php echo esc_html($eyebrow); ?></span>
          <h1><?php echo esc_html($title); ?></h1>
          <p><?php echo esc_html($sub); ?></p>
        </div>
        <div class="ll33-monthly-art" aria-hidden="true">
          <span class="ll33-monthly-art-pill"><?php echo esc_html($is_en ? 'Monthly offer' : 'Mēneša piedāvājums'); ?></span>
          <span class="ll33-monthly-art-caption"><?php echo esc_html($season_label); ?></span>
          <span class="ll33-monthly-art-ring"></span>
          <span class="ll33-monthly-art-line"></span>
          <span class="ll33-monthly-art-line ll33-monthly-art-line--two"></span>
          <div class="ll33-monthly-art-visual"><?php echo wpbbshop_v333_monthly_art_svg($season); ?></div>
          <span class="ll33-monthly-art-dot ll33-monthly-art-dot--one"></span>
          <span class="ll33-monthly-art-dot ll33-monthly-art-dot--two"></span>
        </div>
      </div>
      <div class="ll33-monthly-grid">
        <?php foreach ($products as $product) :
            $id = $product->get_id();
            $link = get_permalink($id);
            $name = function_exists('wpbbshop_green_demo_name_309') ? wpbbshop_green_demo_name_309($product) : $product->get_name();
            $discount = wpbbshop_v333_discount_percent($product);
            ?>
          <article class="ll33-monthly-card product">
            <a class="ll33-monthly-image" href="<?php echo esc_url($link); ?>" aria-label="<?php echo esc_attr($name); ?>">
              <span class="ll33-monthly-sale"><?php echo $discount ? esc_html('-' . $discount . '%') : ''; ?></span>
              <?php echo function_exists('wpbbshop_green_product_image_html') ? wpbbshop_green_product_image_html($product) : $product->get_image('woocommerce_thumbnail'); ?>
            </a>
            <div class="ll33-monthly-copy">
              <h2><a href="<?php echo esc_url($link); ?>"><?php echo esc_html($name); ?></a></h2>
              <div class="ll33-monthly-price"><?php echo wp_kses_post($product->get_price_html()); ?></div>
              <a class="ll33-monthly-link" href="<?php echo esc_url($link); ?>"><?php echo esc_html($is_en ? 'View product' : 'Skatīt preci'); ?> <?php echo function_exists('wpbbshop_green_icon') ? wpbbshop_green_icon('arrow') : '&rarr;'; ?></a>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    </section>
    <?php
    return ob_get_clean();
}

/** Clear common caches once after v3.0.46 is installed. */
function wpbbshop_v333_cache_purge_once() {
    if ((string) get_option('wpbbshop_v333_cache_purged', '') === '3.0.46') { return; }
    if (is_admin() && !current_user_can('manage_options')) { return; }

    if (function_exists('wp_theme_purge_all_theme_cache')) { wp_theme_purge_all_theme_cache(); }
    if (function_exists('wp_cache_flush')) { wp_cache_flush(); }
    if (function_exists('wc_delete_product_transients')) { wc_delete_product_transients(); }
    if (function_exists('rocket_clean_domain')) { rocket_clean_domain(); }
    if (function_exists('w3tc_flush_all')) { w3tc_flush_all(); }
    if (function_exists('wp_cache_clear_cache')) { wp_cache_clear_cache(); }
    if (function_exists('sg_cachepress_purge_cache')) { sg_cachepress_purge_cache(); }
    if (class_exists('autoptimizeCache') && is_callable(array('autoptimizeCache', 'clearall'))) { autoptimizeCache::clearall(); }
    if (class_exists('LiteSpeed\\Purge') && is_callable(array('LiteSpeed\\Purge', 'purge_all'))) { LiteSpeed\Purge::purge_all(); }
    delete_transient('wc_products_onsale');
    update_option('wpbbshop_v333_cache_purged', '3.0.46', false);
}
add_action('admin_init', 'wpbbshop_v333_cache_purge_once', 1017);
