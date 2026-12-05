<?php
defined('ABSPATH') || exit;

function garsu_bukete_quote_language(): ?string {
    if (wp_doing_ajax() && in_array($_POST['action'] ?? '', ['wp_theme_woo_quote_add', 'wp_theme_woo_quote_remove'], true)) {
        $language = $_POST['lang'] ?? '';
        if (in_array($language, ['lv', 'en', 'ru'], true)) {
            return $language;
        }
    }
    return null;
}

function garsu_bukete_quote_text(string $lv, string $en, string $ru): string {
    return garsu_bukete_text($lv, $en, $ru, '', garsu_bukete_quote_language());
}

add_filter('wp_theme_woo_quote_page_id', static function (int $id): int {
    if (!$id || !function_exists('pll_get_post')) {
        return $id;
    }
    return (int) (pll_get_post($id, garsu_bukete_quote_language() ?? '') ?: $id);
});

add_filter('gettext_wp-theme-woo-support', static function (string $translated, string $original): string {
    if (is_admin() && !garsu_bukete_quote_language()) {
        return $translated;
    }

    $strings = [
        'My Quote' => ['Cenu pieprasījums', 'Запрос цены'],
        'Request a Quote' => ['Pieprasīt cenu', 'Запросить цену'],
        'Product enquiry' => ['Pieprasījums par precēm', 'Запрос по товарам'],
        'Add to Quote' => ['Pievienot cenu pieprasījumam', 'Добавить в запрос'],
        'Select options for quote' => ['Izvēlēties preces variantu', 'Выбрать вариант товара'],
        'Build a quote list without affecting your shopping cart. Product variations and selected options are kept with the request.' => [
            'Izveidojiet cenu pieprasījumu. Izvēlētie preču varianti tiks saglabāti, un iepirkumu grozs nemainīsies.',
            'Составьте запрос цены. Выбранные варианты товаров сохранятся, а корзина останется без изменений.',
        ],
        'Your quote list is empty.' => ['Cenu pieprasījuma saraksts ir tukšs.', 'Список запроса цены пуст.'],
        'Browse the shop and choose Add to Quote on any product you would like us to price or discuss.' => [
            'Atrodiet preci veikalā un izvēlieties “Pievienot cenu pieprasījumam”.',
            'Найдите товар в магазине и нажмите «Добавить в запрос».',
        ],
        'Browse products' => ['Skatīt preces', 'Смотреть товары'],
        'Quantity' => ['Daudzums', 'Количество'],
        'Remove' => ['Noņemt', 'Удалить'],
        'Update quote list' => ['Atjaunināt sarakstu', 'Обновить список'],
        'Your details' => ['Jūsu kontaktinformācija', 'Ваши контактные данные'],
        'Name' => ['Vārds', 'Имя'],
        'Email' => ['E-pasts', 'Эл. почта'],
        'Company' => ['Uzņēmums', 'Компания'],
        'Phone' => ['Tālrunis', 'Телефон'],
        'Message or project details' => ['Ziņa vai informācija par projektu', 'Сообщение или сведения о проекте'],
        'I have read the <a href="%1$s">Privacy Policy</a> and understand the <a href="%2$s">Terms & Conditions</a>.' => [
            'Esmu izlasījis <a href="%1$s">Privātuma politiku</a> un iepazinies ar <a href="%2$s">Noteikumiem</a>.',
            'Я прочитал(а) <a href="%1$s">Политику конфиденциальности</a> и ознакомился(-ась) с <a href="%2$s">Условиями</a>.',
        ],
        'Send quote request' => ['Nosūtīt cenu pieprasījumu', 'Отправить запрос цены'],
        'Thank you. Your quote request has been sent.' => ['Paldies! Jūsu cenu pieprasījums ir nosūtīts.', 'Спасибо! Ваш запрос цены отправлен.'],
        'Please enter your name and a valid email address.' => ['Ievadiet vārdu un derīgu e-pasta adresi.', 'Укажите имя и действительный адрес электронной почты.'],
        'Please confirm you have read the privacy information.' => ['Apstipriniet, ka esat iepazinies ar privātuma informāciju.', 'Подтвердите, что ознакомились с информацией о конфиденциальности.'],
        'That product could not be added to the quote.' => ['Preci nevarēja pievienot cenu pieprasījumam.', 'Не удалось добавить товар в запрос.'],
        'Please select a valid product variation.' => ['Izvēlieties pieejamu preces variantu.', 'Выберите доступный вариант товара.'],
        'The selected product options do not match that variation. Please choose the options again.' => [
            'Izvēlētās opcijas neatbilst preces variantam. Izvēlieties tās vēlreiz.',
            'Выбранные параметры не соответствуют варианту товара. Выберите их ещё раз.',
        ],
        'Please choose all product options before adding this item to your quote.' => [
            'Pirms pievienošanas izvēlieties visas preces opcijas.',
            'Перед добавлением выберите все параметры товара.',
        ],
        'Please choose all product options first.' => ['Vispirms izvēlieties visas preces opcijas.', 'Сначала выберите все параметры товара.'],
        'Choose at least one grouped product before adding it to your quote.' => ['Izvēlieties vismaz vienu preci no grupas.', 'Выберите хотя бы один товар из группы.'],
        'Added to your quote.' => ['Pievienots cenu pieprasījumam.', 'Добавлено в запрос цены.'],
        'Removed from your quote.' => ['Noņemts no cenu pieprasījuma.', 'Удалено из запроса цены.'],
        'Adding…' => ['Pievieno…', 'Добавление…'],
        'Could not update your quote list.' => ['Neizdevās atjaunināt cenu pieprasījumu.', 'Не удалось обновить запрос цены.'],
    ];

    return isset($strings[$original]) ? garsu_bukete_quote_text($strings[$original][0], $original, $strings[$original][1]) : $translated;
}, 20, 2);

function garsu_bukete_quote_product_action(WC_Product $product): void {
    if (!function_exists('wp_theme_woo_quote_page_url')) {
        return;
    }

    if ($product->is_type(['variable', 'grouped', 'subscription_variation', 'variable-subscription'])) {
        printf(
            '<a class="gb-product-quote" href="%s">%s</a>',
            esc_url(get_permalink($product->get_id())),
            esc_html__('Select options for quote', 'wp-theme-woo-support')
        );
        return;
    }

    printf(
        '<button class="gb-product-quote" type="button" data-quote-loop data-product-id="%d">%s</button>',
        $product->get_id(),
        esc_html__('Add to Quote', 'wp-theme-woo-support')
    );
}

function garsu_bukete_quote_drawer_content(): string {
    $items = wp_theme_woo_quote_items();
    ob_start();
    ?>
    <div class="gb-quote-drawer-items">
        <?php if (!$items) : ?>
            <p><?php esc_html_e('Your quote list is empty.', 'wp-theme-woo-support'); ?></p>
        <?php else : ?>
            <ul>
                <?php foreach ($items as $key => $item) :
                    $product = wp_theme_woo_quote_item_product($item);
                    if (!$product) {
                        continue;
                    }
                    $url = get_permalink($item['product_id']);
                    ?>
                    <li>
                        <?php echo $product->get_image('woocommerce_thumbnail', ['alt' => '']); ?>
                        <div>
                            <a class="gb-quote-item-name" href="<?php echo esc_url($url); ?>"><?php echo esc_html($product->get_name()); ?></a>
                            <?php echo wp_theme_woo_quote_item_meta($item); ?>
                            <span><?php esc_html_e('Quantity', 'wp-theme-woo-support'); ?>: <?php echo esc_html($item['quantity']); ?></span>
                            <button type="button" data-quote-remove="<?php echo esc_attr($key); ?>"><?php esc_html_e('Remove', 'wp-theme-woo-support'); ?><span class="screen-reader-text"> <?php echo esc_html($product->get_name()); ?></span></button>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
    <div class="gb-quote-drawer-actions">
        <?php if ($items) : ?>
            <a class="gb-quote-primary" href="<?php echo esc_url(wp_theme_woo_quote_page_url()); ?>">
                <?php echo esc_html(garsu_bukete_quote_text('Pārskatīt un nosūtīt pieprasījumu', 'Review and send quote request', 'Проверить и отправить запрос')); ?>
            </a>
        <?php else : ?>
            <a class="gb-quote-primary" href="<?php echo esc_url(garsu_bukete_wc_page_url('shop', garsu_bukete_quote_language())); ?>"><?php esc_html_e('Browse products', 'wp-theme-woo-support'); ?></a>
        <?php endif; ?>
        <button type="button" data-quote-close><?php echo esc_html(garsu_bukete_quote_text('Turpināt iepirkties', 'Continue shopping', 'Продолжить покупки')); ?></button>
    </div>
    <?php
    return ob_get_clean();
}

add_filter('wp_theme_woo_quote_response', static function (array $response): array {
    $response['drawer'] = garsu_bukete_quote_drawer_content();
    return $response;
});

add_action('wp_footer', static function (): void {
    if (!function_exists('wp_theme_woo_quote_items')) {
        return;
    }
    ?>
    <dialog class="gb-quote-drawer" aria-labelledby="gb-quote-drawer-title">
        <header>
            <h2 id="gb-quote-drawer-title"><?php esc_html_e('My Quote', 'wp-theme-woo-support'); ?> <span data-quote-count><?php echo esc_html(wp_theme_woo_quote_count()); ?></span></h2>
            <button type="button" data-quote-close autofocus aria-label="<?php echo esc_attr(garsu_bukete_quote_text('Aizvērt', 'Close', 'Закрыть')); ?>">×</button>
        </header>
        <p class="gb-quote-drawer-status" role="status" aria-live="polite"></p>
        <div class="gb-quote-drawer-content"><?php echo garsu_bukete_quote_drawer_content(); ?></div>
    </dialog>
    <?php
}, 34);

add_action('wp_enqueue_scripts', static function (): void {
    if (!function_exists('wp_theme_woo_quote_items')) {
        return;
    }
    $script = '/assets/js/garsu-bukete-quotes.js';
    wp_enqueue_script('garsu-bukete-quotes', get_stylesheet_directory_uri() . $script, ['wp-theme-woo-quote'], (string) filemtime(get_stylesheet_directory() . $script), true);
}, 31);

add_filter('woocommerce_get_shop_page_permalink', static function (string $url): string {
    return wc_get_page_id('shop') > 0 ? garsu_bukete_wc_page_url('shop') : $url;
});
