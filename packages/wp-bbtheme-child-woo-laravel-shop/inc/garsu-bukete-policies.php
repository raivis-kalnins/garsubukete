<?php
/** Purchase terms and privacy policy for the classic WooCommerce checkout and order payment. */
defined('ABSPATH') || exit;

/** Shared copy for the editable delivery, purchase terms and privacy pages. */
function garsu_bukete_delivery_time(string $language): string {
    $hours = garsu_bukete_text(
        'Pasūtījumus piegādājam plkst. 7:00–22:00.',
        'Delivery hours are 7:00–22:00.',
        'Часы доставки — 7:00–22:00.',
        '', $language
    );
    return $hours . ' ' . garsu_bukete_delivery_terms($language);
}

function garsu_bukete_delivery_terms(string $language): string {
    return garsu_bukete_text(
        'Standarta piegāde Latvijā uz pakomātu vai ar kurjeru aizņem līdz 3 darbdienām pēc pasūtījuma apstiprināšanas. Saņemšanas laiku veikalā un lielgabarīta sūtījumu piegādes laiku saskaņojam atsevišķi.',
        'Standard delivery to a parcel locker or by courier in Latvia takes up to 3 business days after we confirm your order. We arrange times for store collection and oversized deliveries separately.',
        'Срок стандартной доставки по Латвии в постамат или курьером — до 3 рабочих дней после подтверждения заказа. Время самовывоза из магазина и доставки крупногабаритных товаров согласуем отдельно.',
        '', $language
    );
}

/** Used when installing or restoring pages. Normal requests show the editor's content. */
function garsu_bukete_policy_content(string $type, string $language): string {
    static $templates;
    $templates ??= require dirname(__DIR__) . '/data/policies.php';
    $email = sanitize_email(garsu_bukete_option('wholesale_email', 'pasutijumi@garsubukete.lv'));
    $privacy_id = (int) get_option('wp_page_for_privacy_policy');
    $privacy_paths = ['lv' => '/privatuma-politika/', 'en' => '/en/privacy-policy-en/', 'ru' => '/ru/politika-konfidentsialnosti/'];
    $privacy_url = $privacy_id ? garsu_bukete_post_url($privacy_id, $language) : '';
    return strtr($templates[$type][$language] ?? '', [
        '{{company}}' => esc_html(garsu_bukete_option('company_name')),
        '{{registration}}' => esc_html(garsu_bukete_option('registration_number')),
        '{{address}}' => esc_html(garsu_bukete_option('legal_address')),
        '{{delivery_time}}' => esc_html(garsu_bukete_delivery_time($language)),
        '{{mail}}' => '<a href="mailto:' . esc_attr($email) . '">' . esc_html($email) . '</a>',
        '{{privacy}}' => esc_url($privacy_url ? wp_make_link_relative($privacy_url) : ($privacy_paths[$language] ?? '')),
    ]);
}

// Keep the consent field visible on older installs awaiting the settings migration.
add_filter('woocommerce_get_terms_page_id', static function ($id) {
    return $id ?: (get_page_by_path('pirksanas-noteikumi')->ID ?? 0);
});
add_filter('woocommerce_privacy_policy_page_id', 'wpbbshop_polylang_translate_woo_page_id_312', 20);

// Polylang determines the language from the request path. Keep it when WooCommerce
// replaces the payment panel, updates shipping or submits an order via AJAX.
add_filter('woocommerce_ajax_get_endpoint', static function (string $url): string {
    if (!wpbbshop_polylang_current_slug_312() || !str_starts_with($url, home_url('/', 'relative') . '?wc-ajax=')) {
        return $url;
    }
    return wp_make_link_relative(garsu_bukete_home_url()) . strstr($url, '?');
});

// Open both policies in full without replacing the customer's checkout form.
remove_action('woocommerce_checkout_terms_and_conditions', 'wc_terms_and_conditions_page_content', 30);
add_filter('woocommerce_terms_is_checked_default', '__return_false');
add_filter('woocommerce_get_terms_and_conditions_checkbox_text', static function ($text) {
    $terms = wc_terms_and_conditions_page_id();
    $privacy = wc_privacy_policy_page_id();
    if (!$terms || !$privacy) {
        return $text;
    }

    $label = garsu_bukete_text(
        str_contains($text, '[terms]') && str_contains($text, '[privacy_policy]') ? $text : 'Piekrītu [terms] un [privacy_policy].',
        'I agree to the [terms] and the [privacy_policy].',
        'Я принимаю [terms] и [privacy_policy].'
    );
    return strtr($label, [
        '[terms]' => '<a class="woocommerce-terms-and-conditions-link" target="_blank" rel="noopener" href="' . esc_url(get_permalink($terms)) . '">'
            . esc_html(garsu_bukete_text('pirkšanas noteikumiem', 'Purchase Terms', 'условия покупки')) . '</a>',
        '[privacy_policy]' => '<a class="woocommerce-privacy-policy-link" target="_blank" rel="noopener" href="' . esc_url(get_permalink($privacy)) . '">'
            . esc_html(garsu_bukete_text('privātuma politikai', 'Privacy Policy', 'политику конфиденциальности')) . '</a>',
    ]);
});

function garsu_bukete_privacy_notice(string $type, ?string $language = null): string {
    if ($type === 'checkout') {
        return garsu_bukete_text(
            'Jūsu datus izmantojam pasūtījuma izpildei, maksājuma apstrādei un piegādei.',
            'We use your details to fulfil your order, process your payment and arrange delivery.',
            'Мы используем ваши данные для выполнения заказа, обработки платежа и доставки.',
            '', $language
        );
    }
    if ($type === 'registration') {
        return garsu_bukete_text(
            'Jūsu datus izmantojam konta izveidei un pārvaldībai. Plašāk par to, kā apstrādājam datus, skaidro [privacy_policy].',
            'We use your details to create and manage your account. See our [privacy_policy] for details.',
            'Мы используем ваши данные для создания и управления учётной записью. Подробнее о защите данных см. [privacy_policy].',
            '', $language
        );
    }
    return '';
}

add_filter('woocommerce_get_privacy_policy_text', static function ($text, $type) {
    $default = garsu_bukete_privacy_notice($type, 'lv');
    if ($default && ($text === $default || str_starts_with($text, 'Your personal data will be used to '))) {
        return garsu_bukete_privacy_notice($type);
    }
    return $text;
}, 10, 2);

// WooCommerce normally checks consent only when the browser sends the hidden
// terms-field marker. Enforce it even if that marker is omitted from a request.
function garsu_bukete_accepted_policies(): bool {
    return in_array($_POST['terms'] ?? '', ['on', '1'], true);
}

add_filter('woocommerce_checkout_posted_data', static function (array $data): array {
    if (wc_terms_and_conditions_checkbox_enabled()) {
        $data['terms-field'] = 1;
        $data['terms'] = (int) garsu_bukete_accepted_policies();
    }
    return $data;
});

function garsu_bukete_consent_error(): string {
    return garsu_bukete_text(
        'Lai turpinātu, iepazīstieties ar pirkšanas noteikumiem un privātuma politiku un atzīmējiet piekrišanas rūtiņu.',
        'Please read the purchase terms and privacy policy and tick the box to continue.',
        'Чтобы продолжить, прочитайте условия покупки и политику конфиденциальности и отметьте своё согласие.'
    );
}

add_filter('gettext_woocommerce', static function ($translated, $original) {
    return $original === 'Please read and accept the terms and conditions to proceed with your order.'
        ? garsu_bukete_consent_error() : $translated;
}, 20, 2);

add_action('woocommerce_before_pay_action', static function () {
    // The order-pay handler already rejects an empty checkbox with the marker.
    if (wc_terms_and_conditions_checkbox_enabled() && !garsu_bukete_accepted_policies()
        && (empty($_POST['terms-field']) || !empty($_POST['terms']))) {
        wc_add_notice(garsu_bukete_consent_error(), 'error');
    }
});

add_filter('woocommerce_order_button_text', static function () {
    return garsu_bukete_text('Pasūtīt ar pienākumu maksāt', 'Place order and pay', 'Заказать с обязательством оплаты');
});
