<?php
/** Purchase terms and privacy policy for the classic WooCommerce checkout and order payment. */
defined('ABSPATH') || exit;

add_filter('woocommerce_privacy_policy_page_id', 'wpbbshop_polylang_translate_woo_page_id_312', 20);

// Polylang determines the language from the request path. Keep it when WooCommerce
// replaces the payment panel, updates shipping or submits an order via AJAX.
add_filter('woocommerce_get_script_data', static function ($params, $handle) {
    if (!is_array($params) || !in_array($handle, ['wc-checkout', 'wc-cart'], true) || !function_exists('pll_home_url')) {
        return $params;
    }
    $home = wp_make_link_relative(pll_home_url());
    foreach (['wc_ajax_url', 'checkout_url'] as $key) {
        if (isset($params[$key]) && str_starts_with($params[$key], home_url('/', 'relative') . '?wc-ajax=')) {
            $params[$key] = $home . strstr($params[$key], '?');
        }
    }
    return $params;
}, 20, 2);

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
        'Piekrītu [terms] un [privacy_policy].',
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

add_filter('woocommerce_get_privacy_policy_text', static function ($text, $type) {
    if ($type === 'checkout') {
        return garsu_bukete_text(
            'Jūsu datus izmantojam pasūtījuma izpildei, maksājuma apstrādei un piegādei.',
            'We use your details to fulfil your order, process your payment and arrange delivery.',
            'Мы используем ваши данные для выполнения заказа, обработки платежа и доставки.'
        );
    }
    if ($type === 'registration') {
        return garsu_bukete_text(
            'Jūsu datus izmantojam konta izveidei un pārvaldībai. Plašāk par to, kā apstrādājam datus, skaidro [privacy_policy].',
            'We use your details to create and manage your account. See our [privacy_policy] for details.',
            'Мы используем ваши данные для создания и управления учётной записью. Подробнее о защите данных см. [privacy_policy].'
        );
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
