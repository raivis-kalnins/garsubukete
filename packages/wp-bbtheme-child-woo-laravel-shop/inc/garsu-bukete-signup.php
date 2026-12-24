<?php
/** hCaptcha protection for public storefront forms. */
defined('ABSPATH') || exit;

add_filter('wpbb_option', static function ($value, string $key, $default, $settings) {
    $test_keys = [
        'hcaptcha_site_key' => '10000000-ffff-ffff-ffff-000000000001',
        'hcaptcha_secret_key' => '0x0000000000000000000000000000000000000000',
    ];
    if (!isset($test_keys[$key]) || empty($settings['hcaptcha_enabled']) ||
        empty($settings['hcaptcha_site_key']) || empty($settings['hcaptcha_secret_key'])) {
        return $value;
    }

    $host = trim(strtolower((string) wp_parse_url(home_url('/'), PHP_URL_HOST)), '[]');
    $local = $host === 'localhost' || str_ends_with($host, '.localhost') || $host === '::1' ||
        (filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) && str_starts_with($host, '127.'));
    // Use the public test pair on loopback without changing the saved credentials.
    if ($local) {
        return $test_keys[$key];
    }
    return $value === $test_keys[$key] ? '' : $value;
}, 20, 4);

function garsu_bukete_hcaptcha_settings(): array {
    if (!function_exists('wpbb_get_option') || !wpbb_get_option('hcaptcha_enabled')) {
        return [];
    }

    $site_key = trim((string) wpbb_get_option('hcaptcha_site_key'));
    $secret = trim((string) wpbb_get_option('hcaptcha_secret_key'));
    if ($site_key === '' || $secret === '') {
        return [];
    }

    return ['site_key' => $site_key, 'secret' => $secret];
}

function garsu_bukete_captcha_unavailable(): string {
    return garsu_bukete_text('Drošības pārbaude pašlaik nav pieejama. Lūdzu, mēģiniet vēlāk.', 'Verification is temporarily unavailable. Please try again later.', 'Проверка временно недоступна. Попробуйте позже.');
}

function garsu_bukete_captcha_required(): string {
    return garsu_bukete_text('Lūdzu, pabeidziet hCaptcha pārbaudi.', 'Please complete the hCaptcha check.', 'Пройдите проверку hCaptcha.');
}

function garsu_bukete_validate_hcaptcha(WP_Error $errors): WP_Error {
    if ($errors->has_errors()) {
        return $errors;
    }
    if (!garsu_bukete_hcaptcha_settings() || !function_exists('wpbb_verify_hcaptcha_token')) {
        $errors->add('gb_hcaptcha_unavailable', garsu_bukete_captcha_unavailable());
        return $errors;
    }

    $token = isset($_POST['h-captcha-response']) && is_string($_POST['h-captcha-response'])
        ? sanitize_text_field(wp_unslash($_POST['h-captcha-response'])) : '';
    $result = wpbb_verify_hcaptcha_token($token);
    if (is_wp_error($result)) {
        $message = match ($result->get_error_code()) {
            'wpbb_hcaptcha_missing_token' => garsu_bukete_captcha_required(),
            'wpbb_hcaptcha_failed' => garsu_bukete_text('Pārbaude neizdevās. Lūdzu, mēģiniet vēlreiz.', 'Verification failed. Please try again.', 'Проверка не пройдена. Попробуйте ещё раз.'),
            default => garsu_bukete_captcha_unavailable(),
        };
        $errors->add($result->get_error_code(), $message);
    }
    return $errors;
}
add_filter('woocommerce_process_registration_errors', 'garsu_bukete_validate_hcaptcha', 100);
add_filter('wp_theme_woo_quote_submission_errors', 'garsu_bukete_validate_hcaptcha', 100);
add_action('lostpassword_post', static function (WP_Error $errors): void {
    if (isset($_POST['wc_reset_password'], $_POST['user_login'])) {
        garsu_bukete_validate_hcaptcha($errors);
    }
}, 100);
add_action('validate_password_reset', static function (WP_Error $errors): void {
    if (isset($_POST['wc_reset_password'], $_POST['reset_key'], $_POST['reset_login'])) {
        garsu_bukete_validate_hcaptcha($errors);
    }
}, 100);

function garsu_bukete_enqueue_hcaptcha(): void {
    static $loaded = false;
    if ($loaded || !garsu_bukete_hcaptcha_settings()) {
        return;
    }
    $loaded = true;

    if (!wp_script_is('hcaptcha-api', 'enqueued')) {
        wp_enqueue_script('hcaptcha-api', 'https://js.hcaptcha.com/1/api.js?render=explicit&onload=gbStoreCaptchaReady&recaptchacompat=off', [], null, true);
    }
    // Reuse the newsletter's explicit renderer when the forms share a page.
    wp_add_inline_script('hcaptcha-api', <<<'JS'
window.gbStoreCaptchaReady = function () {
    window.gbStoreCaptchaLoaded = true;
    document.dispatchEvent(new Event('gb-store-captcha-ready'));
};
if (typeof window.wpncNewsletterCaptchaReady === 'function') {
    const newsletterCaptchaReady = window.wpncNewsletterCaptchaReady;
    window.wpncNewsletterCaptchaReady = function () {
        newsletterCaptchaReady();
        window.gbStoreCaptchaReady();
    };
}
JS, 'before');
}
add_action('wp_enqueue_scripts', static function (): void {
    if (wp_script_is('hcaptcha-api', 'enqueued')) {
        garsu_bukete_enqueue_hcaptcha();
    }
}, 30);

function garsu_bukete_render_hcaptcha(): void {
    $captcha = garsu_bukete_hcaptcha_settings();
    if (!$captcha) {
        echo '<p class="gb-captcha-status" role="status">' . esc_html(garsu_bukete_captcha_unavailable()) . '</p>';
        return;
    }

    garsu_bukete_enqueue_hcaptcha();
    ?>
    <div class="gb-form-captcha" data-gb-form-captcha="<?php echo esc_attr($captcha['site_key']); ?>"
        data-unavailable="<?php echo esc_attr(garsu_bukete_captcha_unavailable()); ?>"
        data-required="<?php echo esc_attr(garsu_bukete_captcha_required()); ?>"></div>
    <p class="gb-captcha-status" role="status" hidden></p>
    <noscript><p><?php echo esc_html(garsu_bukete_text('Ieslēdziet JavaScript, lai pabeigtu drošības pārbaudi.', 'Enable JavaScript to complete the security check.', 'Включите JavaScript, чтобы пройти проверку безопасности.')); ?></p></noscript>
    <?php
}
foreach (['woocommerce_register_form', 'woocommerce_lostpassword_form',
    'woocommerce_resetpassword_form', 'wp_theme_woo_quote_before_submit_button'] as $hook) {
    add_action($hook, 'garsu_bukete_render_hcaptcha', 30);
}

function garsu_bukete_comment_hcaptcha(): void {
    if (in_array(get_post_type(), ['post', 'product'], true)) {
        garsu_bukete_render_hcaptcha();
    }
}
add_action('comment_form_after_fields', 'garsu_bukete_comment_hcaptcha');
add_action('comment_form_logged_in_after', 'garsu_bukete_comment_hcaptcha');
add_action('pre_comment_on_post', static function (int $post_id): void {
    if (in_array(get_post_type($post_id), ['post', 'product'], true)) {
        $errors = garsu_bukete_validate_hcaptcha(new WP_Error());
        if ($errors->has_errors()) {
            wp_die(esc_html($errors->get_error_message()), '', ['response' => 400, 'back_link' => true]);
        }
    }
});

function garsu_bukete_require_newsletter_hcaptcha(): void {
    $configured = garsu_bukete_hcaptcha_settings();
    if ($configured && ($_POST['wpbb_captcha_provider'] ?? '') === 'hcaptcha') {
        return; // The newsletter plugin checks the nonce and verifies the token.
    }

    $message = $configured ? garsu_bukete_captcha_required() : garsu_bukete_captcha_unavailable();
    if (wp_doing_ajax()) {
        wp_send_json_error(['message' => $message]);
    }
    $return = wp_get_referer() ?: garsu_bukete_home_url();
    wp_safe_redirect(add_query_arg(['newsletter' => 'error', 'newsletter_message' => rawurlencode($message)], $return) . '#gb-newsletter');
    exit;
}
foreach (['admin_post_', 'admin_post_nopriv_', 'wp_ajax_', 'wp_ajax_nopriv_'] as $hook) {
    $action = str_starts_with($hook, 'wp_ajax_') ? 'wp_newslatter_campaigns_ajax_subscribe' : 'wp_newslatter_campaigns_subscribe';
    add_action($hook . $action, 'garsu_bukete_require_newsletter_hcaptcha', 5);
}

function garsu_bukete_newsletter_form(): string {
    if (!shortcode_exists('wp_newslatter_campaigns') || !garsu_bukete_hcaptcha_settings()) {
        return '';
    }
    $form = do_shortcode(sprintf(
        '[wp_newslatter_campaigns class="gb-newsletter-form" name="no" placeholder="%s" button="%s"]',
        garsu_bukete_text('E-pasta adrese', 'Email address', 'Электронная почта'),
        garsu_bukete_text('Abonēt', 'Subscribe', 'Подписаться')
    ));
    // These labels are plain HTML in the newsletter shortcode.
    return strtr($form, [
        '>Email</label>' => '>' . esc_html(garsu_bukete_text('E-pasta adrese', 'Email address', 'Электронная почта')) . '</label>',
        'I agree to receive email updates and can unsubscribe at any time.' => esc_html(garsu_bukete_text('Piekrītu saņemt jaunumus. Varu atteikties.', 'I agree to receive email updates. I can unsubscribe.', 'Согласен получать новости. Могу отписаться.')),
        'Choose your updates</legend>' => esc_html(garsu_bukete_text('Izvēlieties jaunumus', 'Choose your updates', 'Выберите рассылки')) . '</legend>',
    ]);
}

add_filter('gettext_wp-newslatter-campaigns', static function (string $translation, string $original): string {
    if (is_admin() && !wp_doing_ajax()) {
        return $translation;
    }

    return match ($original) {
        'Send me WordPress newsletter updates by email.' => garsu_bukete_text('Saņemt Garšu buķete jaunumus e-pastā.', 'Receive Garšu buķete news by email.', 'Хочу получать новости Garšu buķete по электронной почте.'),
        'Verify you are human' => garsu_bukete_text('Drošības pārbaude', 'Security check', 'Проверка безопасности'),
        'Complete the hCaptcha check to subscribe.' => garsu_bukete_text('Pabeidziet hCaptcha pārbaudi, lai abonētu jaunumus.', $original, 'Пройдите проверку hCaptcha, чтобы подписаться.'),
        'Close verification' => garsu_bukete_text('Aizvērt pārbaudi', $original, 'Закрыть проверку'),
        'Please complete the captcha check.', 'Please complete the hCaptcha challenge.' => garsu_bukete_captcha_required(),
        'Captcha verification is temporarily unavailable. Please try again.' => garsu_bukete_captcha_unavailable(),
        'Please enter a valid email address.', 'Invalid email address.' => garsu_bukete_text('Norādiet derīgu e-pasta adresi.', 'Enter a valid email address.', 'Введите действительный адрес электронной почты.'),
        'Please accept the privacy consent.' => garsu_bukete_text('Apstipriniet, ka piekrītat saņemt jaunumus.', 'Please agree to receive email updates.', 'Подтвердите согласие на получение рассылки.'),
        "Thank you for subscribing! You're officially on the WordPress newsletter list." => garsu_bukete_text('Paldies par pieteikšanos Garšu buķetes jaunumiem!', 'Thanks for signing up for Garšu buķete news!', 'Спасибо, что подписались на новости Garšu buķete!'),
        "You're already subscribed. Thanks for being part of the WordPress newsletter list!" => garsu_bukete_text('Šī e-pasta adrese jau ir abonēta.', 'This email address is already subscribed.', 'Этот адрес уже подписан на рассылку.'),
        default => $translation,
    };
}, 10, 2);

/** Keep shared frontend hCaptcha scripts in the active storefront language. */
add_filter('script_loader_src', static function ($src, $handle) {
    if (is_admin() || !is_string($src)) return $src;
    $host = strtolower((string) wp_parse_url($src, PHP_URL_HOST));
    if (!in_array($host, ['js.hcaptcha.com', 'hcaptcha.com', 'www.hcaptcha.com'], true) ||
        wp_parse_url($src, PHP_URL_PATH) !== '/1/api.js') return $src;
    $lang = function_exists('pll_current_language') ? pll_current_language('slug') : '';
    if (!in_array($lang, ['lv', 'ru', 'en'], true)) {
        $lang = substr(strtolower(get_locale()), 0, 2);
    }
    return add_query_arg('hl', in_array($lang, ['lv', 'ru', 'en'], true) ? $lang : 'lv', $src);
}, 100, 2);
