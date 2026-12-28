<?php
/** Garšu buķete commerce/content fixes: footer pages, delivery, checkout customer type. PHP 7.4 compatible. */
defined('ABSPATH') || exit;

function wpbbshop_information_page_definitions() {
    return array(
        'par-mums' => array(
            'title'=>'Par mums',
            'lead'=>'Garšu buķete piedāvā garšvielas, garšvielu maisījumus, tēju un gardumus ikdienai un svētku reizēm.',
            'sections'=>array(
                'Mūsu sortiments'=>'Atklāj garšvielas, maisījumus, tēju, saldumus un citas gardas preces.',
                'Kur mūs atrast'=>'Garšu buķetes veikali atrodas Jūrmalā un Rīgā. Aktuālās adreses un kontaktinformācija ir norādīta šajā vietnē.',
                'Sazinies ar mums'=>'Jautājumu par sortimentu, pasūtījumu vai vairumtirdzniecību gadījumā sazinies ar Garšu buķete.'
            )
        ),
        'piegade' => array(
            'title'=>'Piegāde',
            'lead'=>'Pieejamie piegādes un saņemšanas veidi ir atkarīgi no precēm un adreses.',
            'sections'=>array(
                'Piegādes izvēle'=>'Pasūtījuma noformēšanas laikā redzēsi konkrētajam pasūtījumam pieejamos piegādes veidus un to izmaksas.',
                'Piegādes laiks'=>garsu_bukete_delivery_time('lv'),
                'Saņemšana veikalā'=>'Saņemšana veikalā ir pieejama tikai tad, ja tā tiek piedāvāta pasūtījuma noformēšanas laikā vai iepriekš saskaņota ar Garšu buķete.'
            )
        ),
        'apmaksa' => array(
            'title'=>'Apmaksa',
            'lead'=>'Pasūtījuma noformēšanas laikā tiek parādīti konkrētajam pasūtījumam pieejamie apmaksas veidi.',
            'sections'=>array(
                'Bankas pārskaitījums'=>'Ja šis veids ir pieejams, maksājuma informācija un rekvizīti tiks norādīti pēc pasūtījuma noformēšanas.',
                'Skaidrā naudā'=>'Skaidras naudas norēķins var būt pieejams, izvēloties saņemšanu un ja šī iespēja tiek parādīta noformēšanas laikā.'
            )
        ),
        'atgriesana' => array(
            'title'=>'Atgriešana un maiņa',
            'lead'=>'Preču atgriešana un maiņa tiek veikta saskaņā ar Latvijas normatīvajiem aktiem un veikala noteikumiem.',
            'sections'=>array(
                'Atgriešana'=>'Sazinies ar mums pirms preces nosūtīšanas atpakaļ. Precei jābūt atbilstošā stāvoklī un, ja iespējams, oriģinālajā iepakojumā.',
                'Bojājums vai neatbilstība'=>'Ja saņemta bojāta vai pasūtījumam neatbilstoša prece, sazinies ar klientu servisu pēc iespējas ātrāk.'
            )
        ),
        'kontakti' => array(
            'title'=>'Kontakti',
            'lead'=>'Sazinies ar Garšu buķete par precēm, piegādi, pasūtījumiem un garantiju.',
            'contact'=>true,
            'sections'=>array()
        ),
        'biezak-uzdotie-jautajumi' => array(
            'title'=>'Biežāk uzdotie jautājumi',
            'lead'=>'Atbildes uz biežākajiem jautājumiem par pasūtījumiem un piegādi.',
            'sections'=>array(
                'Kā izvēlēties pakomātu?'=>'Noformējot pasūtījumu, izvēlies Omniva, Unisend vai Latvijas Pasts pakomātu un pēc tam konkrēto pakomātu.',
                'Kā uzzināt piegādes cenu?'=>'Pieejamie piegādes veidi un izmaksas tiek parādītas pasūtījuma noformēšanas laikā.',
                'Vai varu saņemt rēķinu uzņēmumam?'=>'Jā. Norēķinu informācijā izvēlies “Juridiska persona” un aizpildi uzņēmuma rekvizītus.'
            )
        ),
        'garantija' => array(
            'title'=>'Garantija',
            'lead'=>'Garantijas nosacījumi ir atkarīgi no preces un ražotāja.',
            'sections'=>array(
                'Garantijas pieteikums'=>'Sagatavo pasūtījuma informāciju, preces nosaukumu un īsu problēmas aprakstu, pēc tam sazinies ar klientu servisu.',
                'Izskatīšana'=>'Pēc preces un informācijas saņemšanas tiks precizēts tālākais garantijas risinājums.'
            )
        ),
        'sudzibu-iesniegsana' => array(
            'title'=>'Sūdzību iesniegšana',
            'lead'=>'Sūdzību vai ierosinājumu vari iesniegt rakstiski vai sazinoties ar klientu servisu.',
            'sections'=>array(
                'Kā iesniegt'=>'Nosūti aprakstu uz , norādot pasūtījuma numuru, kontaktinformāciju un situācijas aprakstu.',
                'Atbilde'=>'Sazinies, izmantojot kontaktinformāciju vai kontaktformu, un norādi pasūtījuma numuru un situācijas aprakstu.'
            )
        ),
    );
}

function wpbbshop_contact_form_block_markup() {
    // Keep the page content Gutenberg/BBuilder-friendly, while rendering the
    // actual contact form through a shortcode so old/new BBuilder block schemas
    // cannot silently fall back to the English demo fields.
    return '<!-- wp:shortcode -->[wpbbshop_contact_form]<!-- /wp:shortcode -->';
}

/**
 * Garšu buķete contact form that uses BBuilder's AJAX form handler and hCaptcha
 * configuration. This avoids block-attribute version mismatches while keeping
 * submissions, spam checks and captcha verification inside BBuilder.
 */
function wpbbshop_render_contact_form_shortcode() {
    $language = function_exists('pll_current_language') ? pll_current_language('slug') : 'lv';
    $text = function($lv, $en, $ru) use ($language) {
        return array('en'=>$en, 'ru'=>$ru)[$language] ?? $lv;
    };
    $recipient = sanitize_email(get_option('admin_email'));
    $success = $text('Paldies! Ziņa ir nosūtīta. Mēs ar jums sazināsimies.', 'Thank you! Your message has been sent. We will be in touch.', 'Спасибо! Ваше сообщение отправлено. Мы свяжемся с вами.');
    $validation = $text('Lūdzu, aizpildi visus obligātos laukus pareizi.', 'Please complete all required fields correctly.', 'Пожалуйста, корректно заполните все обязательные поля.');
    $captcha_provider = '';
    $hcaptcha_site_key = '';
    $hcaptcha_secret_key = '';

    if (function_exists('wpbb_get_option')) {
        $recipient = sanitize_email(wpbb_get_option('default_recipient_email', $recipient));
        if (!$recipient) { $recipient = sanitize_email(get_option('admin_email')); }
        $hcaptcha_site_key = sanitize_text_field((string) wpbb_get_option('hcaptcha_site_key', ''));
        $hcaptcha_secret_key = sanitize_text_field((string) wpbb_get_option('hcaptcha_secret_key', ''));
        $hcaptcha_enabled = (bool) wpbb_get_option('hcaptcha_enabled', 0);
        if ($hcaptcha_enabled && $hcaptcha_site_key !== '' && $hcaptcha_secret_key !== '') {
            $captcha_provider = 'hcaptcha';
        }
    }

    // BBuilder normally registers this globally. Register a safe fallback so
    // the contact form cannot lose its AJAX behaviour if script registration
    // order changes between BBuilder versions.
    if (!wp_script_is('wpbb-form-view', 'registered') && defined('WPBB_PLUGIN_URL')) {
        wp_register_script(
            'wpbb-form-view',
            WPBB_PLUGIN_URL . 'assets/form.js',
            array(),
            defined('WPBB_VERSION') ? WPBB_VERSION : null,
            true
        );
    }
    if (wp_script_is('wpbb-form-view', 'registered')) {
        wp_enqueue_script('wpbb-form-view');
        wp_localize_script('wpbb-form-view', 'wpbbForm', array(
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('wpbb_form_nonce'),
            'error' => $text('Ziņu neizdevās nosūtīt. Lūdzu, mēģini vēlreiz.', 'The message could not be sent. Please try again.', 'Не удалось отправить сообщение. Попробуйте ещё раз.'),
            'validationText' => $validation,
        ));
    }
    if ($captcha_provider === 'hcaptcha') {
        wp_enqueue_script('hcaptcha-api', 'https://js.hcaptcha.com/1/api.js', array(), null, true);
    }

    $honeypot_id = 'wpbbshop-website-' . wp_unique_id();
    ob_start();
    ?>
    <div class="wpbb-dynamic-form-wrap style-soft labels-top wpbbshop-contact-form-wrap">
        <form class="wpbb-form wpbb-dynamic-form wpbbshop-contact-form" data-recipient="<?php echo esc_attr($recipient); ?>" data-subject="<?php echo esc_attr($text('Jauns ziņojums no Garšu buķete kontaktu formas', 'New message from the Garšu buķete contact form', 'Новое сообщение из контактной формы Garšu buķete')); ?>" data-success="<?php echo esc_attr($success); ?>" data-validation="<?php echo esc_attr($validation); ?>" data-steps="0" data-conditional="0" data-honeypot="1" data-captcha-provider="<?php echo esc_attr($captcha_provider); ?>" enctype="multipart/form-data">
            <div class="wpbb-form-bot-field" hidden aria-hidden="true">
                <label for="<?php echo esc_attr($honeypot_id); ?>"><?php echo esc_html($text('Atstāj šo lauku tukšu', 'Leave this field empty', 'Оставьте это поле пустым')); ?></label>
                <input id="<?php echo esc_attr($honeypot_id); ?>" type="text" name="website" value="" tabindex="-1" autocomplete="off">
                <input type="hidden" name="started_at" value="<?php echo esc_attr(time()); ?>">
            </div>

            <div class="wpbbshop-contact-form-grid">
                <div class="wpbb-field wpbbshop-contact-field">
                    <label class="form-label" for="wpbbshop-contact-name"><?php echo esc_html($text('Vārds, uzvārds', 'Full name', 'Имя и фамилия')); ?> <span aria-hidden="true">*</span></label>
                    <input id="wpbbshop-contact-name" class="form-control" type="text" name="name" autocomplete="name" placeholder="<?php echo esc_attr($text('Jūsu vārds un uzvārds', 'Your full name', 'Ваше имя и фамилия')); ?>" required>
                </div>
                <div class="wpbb-field wpbbshop-contact-field">
                    <label class="form-label" for="wpbbshop-contact-email"><?php echo esc_html($text('E-pasts', 'Email', 'Электронная почта')); ?> <span aria-hidden="true">*</span></label>
                    <input id="wpbbshop-contact-email" class="form-control" type="email" name="email" autocomplete="email" placeholder="jusu@epasts.lv" required>
                </div>
                <div class="wpbb-field wpbbshop-contact-field">
                    <label class="form-label" for="wpbbshop-contact-phone"><?php echo esc_html($text('Tālruņa numurs', 'Phone number', 'Номер телефона')); ?></label>
                    <input id="wpbbshop-contact-phone" class="form-control" type="tel" name="phone" autocomplete="tel" placeholder="+371 ...">
                </div>
                <div class="wpbb-field wpbbshop-contact-field">
                    <label class="form-label" for="wpbbshop-contact-subject"><?php echo esc_html($text('Temats', 'Subject', 'Тема')); ?> <span aria-hidden="true">*</span></label>
                    <input id="wpbbshop-contact-subject" class="form-control" type="text" name="subject" placeholder="<?php echo esc_attr($text('Par ko vēlaties jautāt?', 'What would you like to ask?', 'О чём вы хотели бы спросить?')); ?>" required>
                </div>
                <div class="wpbb-field wpbbshop-contact-field wpbbshop-contact-field--full">
                    <label class="form-label" for="wpbbshop-contact-message"><?php echo esc_html($text('Ziņa', 'Message', 'Сообщение')); ?> <span aria-hidden="true">*</span></label>
                    <textarea id="wpbbshop-contact-message" class="form-control" name="message" rows="6" placeholder="<?php echo esc_attr($text('Aprakstiet jautājumu, preci vai pasūtījumu.', 'Describe your question, product or order.', 'Опишите ваш вопрос, товар или заказ.')); ?>" required></textarea>
                </div>

                <?php if ($captcha_provider === 'hcaptcha') : ?>
                    <div class="wpbb-field wpbb-field--captcha wpbbshop-contact-field wpbbshop-contact-field--full">
                        <div class="h-captcha" data-sitekey="<?php echo esc_attr($hcaptcha_site_key); ?>"></div>
                        <input type="hidden" name="wpbb_captcha_enabled" value="1">
                        <input type="hidden" name="wpbb_captcha_provider" value="hcaptcha">
                    </div>
                <?php elseif (current_user_can('manage_options')) : ?>
                    <div class="wpbbshop-captcha-admin-note wpbbshop-contact-field wpbbshop-contact-field--full">
                        <strong><?php echo esc_html($text('hCaptcha ir integrēts ar BBuilder.', 'hCaptcha is integrated with BBuilder.', 'hCaptcha интегрирована с BBuilder.')); ?></strong>
                        <?php echo esc_html($text('Lai izaicinājums parādītos publiski, BBuilder iestatījumos ieslēdz hCaptcha un ievadi site key un secret key.', 'To show the challenge publicly, enable hCaptcha in BBuilder settings and enter the site key and secret key.', 'Чтобы проверка отображалась посетителям, включите hCaptcha в настройках BBuilder и укажите site key и secret key.')); ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="wpbb-form-message wpbbshop-contact-form-message" aria-live="polite"></div>
            <div class="wpbb-form-actions wpbbshop-contact-form-actions">
                <button type="submit" class="btn btn-primary wpbbshop-contact-submit"><?php echo esc_html($text('Nosūtīt ziņu', 'Send message', 'Отправить сообщение')); ?></button>
            </div>
        </form>
    </div>
    <?php
    return ob_get_clean();
}
add_shortcode('wpbbshop_contact_form', 'wpbbshop_render_contact_form_shortcode');

function wpbbshop_information_page_content($definition, $slug = '') {
    $lead = isset($definition['lead']) ? $definition['lead'] : '';
    $sections = isset($definition['sections']) && is_array($definition['sections']) ? $definition['sections'] : array();
    $html = '<!-- wpbbshop-managed-page:v6 -->';

    if ($slug === 'kontakti' || !empty($definition['contact'])) {
        $html .= '<!-- wp:wpbb/row {"className":"wpbbshop-info-row wpbbshop-contact-row"} -->';
        $html .= '<!-- wp:wpbb/column {"lg":5,"className":"wpbbshop-contact-details-col"} -->';
        $html .= '<!-- wp:paragraph {"className":"wpbbshop-info-lead"} --><p class="wpbbshop-info-lead">' . esc_html($lead) . '</p><!-- /wp:paragraph -->';
        $html .= '<!-- wp:shortcode -->[garsu_bukete_business_details]<!-- /wp:shortcode -->';
        $html .= '<!-- /wp:wpbb/column -->';
        $html .= '<!-- wp:wpbb/column {"lg":7,"className":"wpbbshop-contact-form-col"} -->';
        $html .= '<!-- wp:heading {"level":2} --><h2 class="wp-block-heading">Raksti mums</h2><!-- /wp:heading -->';
        $html .= '<!-- wp:paragraph --><p>Aizpildi formu, un ziņa tiks nosūtīta Garšu buķete. Forma izmanto BBuilder sūtīšanu, aizsardzību pret spamu un konfigurēto hCaptcha.</p><!-- /wp:paragraph -->';
        $html .= wpbbshop_contact_form_block_markup();
        $html .= '<!-- /wp:wpbb/column -->';
        $html .= '<!-- /wp:wpbb/row -->';
        return $html;
    }

    $html .= '<!-- wp:wpbb/row {"className":"wpbbshop-info-row"} -->';
    $html .= '<!-- wp:wpbb/column {"lg":12} -->';
    $html .= '<!-- wp:paragraph {"className":"wpbbshop-info-lead"} --><p class="wpbbshop-info-lead">' . esc_html($lead) . '</p><!-- /wp:paragraph -->';
    $html .= '<!-- wp:group {"className":"wpbbshop-info-grid"} --><div class="wp-block-group wpbbshop-info-grid">';
    foreach ($sections as $heading => $text) {
        $html .= '<!-- wp:group {"className":"wpbbshop-info-section"} --><div class="wp-block-group wpbbshop-info-section">';
        $html .= '<!-- wp:heading {"level":2} --><h2 class="wp-block-heading">' . esc_html($heading) . '</h2><!-- /wp:heading -->';
        $html .= '<!-- wp:paragraph --><p>' . esc_html($text) . '</p><!-- /wp:paragraph -->';
        $html .= '</div><!-- /wp:group -->';
    }
    $html .= '</div><!-- /wp:group -->';
    $html .= '<!-- /wp:wpbb/column --><!-- /wp:wpbb/row -->';
    return $html;
}

function wpbbshop_ensure_information_pages() {
    if (!current_user_can('manage_options') || !function_exists('get_page_by_path')) { return; }
    $version = '2026-12-04-8';
    if (get_option('wpbbshop_info_pages_version') === $version) { return; }
    foreach (wpbbshop_information_page_definitions() as $slug => $definition) {
        $page = get_page_by_path($slug, OBJECT, 'page');
        $content = wpbbshop_information_page_content($definition, $slug);
        if (!$page) {
            wp_insert_post(array(
                'post_type'=>'page','post_status'=>'publish','post_title'=>$definition['title'],'post_name'=>$slug,
                'post_content'=>$content,'post_excerpt'=>$definition['lead'],'comment_status'=>'closed','ping_status'=>'closed'
            ));
            continue;
        }
        $update = array('ID'=>$page->ID);
        $changed = false;
        if ($page->post_status !== 'publish') { $update['post_status'] = 'publish'; $changed = true; }
        $existing = (string)$page->post_content;
        $is_managed = trim($existing) === '' || strpos($existing, 'wpbbshop-info-row') !== false || strpos($existing, 'wpbbshop-contact-row') !== false || strpos($existing, 'wpbbshop-managed-page:') !== false;
        if ($is_managed && $existing !== $content) { $update['post_content'] = $content; $changed = true; }
        if ((string)$page->post_excerpt !== (string)$definition['lead']) { $update['post_excerpt'] = $definition['lead']; $changed = true; }
        if ($changed) { wp_update_post($update); }
    }
    $opts = get_option('wpbbshop_theme_options', array());
    if (!is_array($opts)) { $opts = array(); }
    $opts['footer_delivery_partners'] = 'Unisend,Omniva,Latvijas Pasts,Kurjers';
    update_option('wpbbshop_theme_options', $opts, false);
    update_option('wpbbshop_info_pages_version', $version, false);
}
add_action('admin_init', 'wpbbshop_ensure_information_pages', 25);
add_action('after_switch_theme', 'wpbbshop_ensure_information_pages', 25);

/** Front-end safety net for sites that have not yet visited wp-admin after the update. */
add_filter('the_content', function($content) {
    if (!is_page() || !in_the_loop() || !is_main_query()) { return $content; }
    $post = get_post();
    $defs = wpbbshop_information_page_definitions();
    if (!$post || !array_key_exists($post->post_name, $defs)) { return $content; }

    // Render the newest managed content immediately even before an admin page
    // is visited. The admin migration will persist the same content later.
    $stored = (string) $post->post_content;
    $is_managed = strpos($stored, 'wpbbshop-managed-page:') !== false || strpos($stored, 'wpbbshop-info-row') !== false || strpos($stored, 'wpbbshop-contact-row') !== false;
    if ($is_managed && strpos($stored, 'wpbbshop-managed-page:v6') === false) {
        $content = do_blocks(wpbbshop_information_page_content($defs[$post->post_name], $post->post_name));
    }

    // The page template owns the single H1.
    return preg_replace('/<h1\b[^>]*>.*?<\/h1>/is', '', $content, 1);
}, 99);

add_filter('body_class', function($classes) {
    if (is_page(array_keys(wpbbshop_information_page_definitions()))) { $classes[] = 'wpbbshop-info-page'; }
    return $classes;
});

/** Lightweight descriptions for the managed content pages when no SEO plugin is supplying one. */
add_action('wp_head', function() {
    if (!is_page() || (function_exists('wpbbshop_yoast_active_235') && wpbbshop_yoast_active_235()) || defined('WPSEO_VERSION') || defined('RANK_MATH_VERSION') || defined('AIOSEO_VERSION')) { return; }
    $post = get_post();
    if (!$post) { return; }
    $defs = wpbbshop_information_page_definitions();
    if (!isset($defs[$post->post_name]['lead'])) { return; }
    echo '<meta name="description" content="' . esc_attr(wp_strip_all_tags($defs[$post->post_name]['lead'])) . '">' . "\n";
}, 3);

add_action('wp', function() {
    if (!class_exists('WPBBuilder_Bootstrap')) { return; }
    $slugs = array_keys(wpbbshop_information_page_definitions());
    if (is_page($slugs) || (function_exists('is_checkout') && is_checkout()) || (function_exists('is_cart') && is_cart())) {
        WPBBuilder_Bootstrap::needs(array('forms','card','buttons','helpers'));
    }
});

/** Read a weight mentioned in legacy product copy when the WooCommerce weight field is empty. */
function wpbbshop_product_declared_weight_kg($product) {
    if (!$product || !is_a($product, 'WC_Product')) { return 0.0; }
    $text = wp_strip_all_tags((string)$product->get_description() . ' ' . (string)$product->get_short_description());
    if (preg_match('/(?:svars|weight)\s*:?\s*([0-9]+(?:[,.][0-9]+)?)\s*(?:kg|kilogram(?:i|s)?)?/iu', $text, $m)) {
        return (float)str_replace(',', '.', $m[1]);
    }
    return 0.0;
}

function wpbbshop_product_is_oversize($product) {
    if (!$product || !is_a($product, 'WC_Product')) { return false; }
    if ($product->get_meta('_wpbbshop_shipping_quote') === 'yes') { return true; }
    $name = (string)$product->get_name();
    return (bool)preg_match('/\b(prese|preses)\b/iu', $name);
}

/** Return cart weight in kilograms, with product-copy fallback for legacy products. */
function wpbbshop_cart_weight_kg($package = array()) {
    $weight = 0.0;
    $contents = !empty($package['contents']) ? $package['contents'] : ((function_exists('WC') && WC()->cart) ? WC()->cart->get_cart() : array());
    foreach ((array)$contents as $item) {
        $product = isset($item['data']) && is_a($item['data'], 'WC_Product') ? $item['data'] : null;
        if (!$product) { continue; }
        $qty = isset($item['quantity']) ? max(1, (int)$item['quantity']) : 1;
        $w = (float)$product->get_weight();
        if ($w > 0) {
            $weight += (float)wc_get_weight($w * $qty, 'kg');
        } else {
            $weight += wpbbshop_product_declared_weight_kg($product) * $qty;
        }
    }
    return $weight;
}

function wpbbshop_package_requires_quote($package = array()) {
    if (wpbbshop_cart_weight_kg($package) > 30) { return true; }
    $contents = !empty($package['contents']) ? $package['contents'] : ((function_exists('WC') && WC()->cart) ? WC()->cart->get_cart() : array());
    foreach ((array)$contents as $item) {
        $product = isset($item['data']) && is_a($item['data'], 'WC_Product') ? $item['data'] : null;
        if (!$product) { continue; }
        if (wpbbshop_product_is_oversize($product)) { return true; }
    }
    return false;
}

function wpbbshop_package_allows_parcel($package = array()) {
    if (wpbbshop_package_requires_quote($package)) { return false; }
    $contents = !empty($package['contents']) ? $package['contents'] : ((function_exists('WC') && WC()->cart) ? WC()->cart->get_cart() : array());
    foreach ((array)$contents as $item) {
        $product = isset($item['data']) && is_a($item['data'], 'WC_Product') ? $item['data'] : null;
        if ($product && $product->get_meta('_wpbbshop_no_parcel') === 'yes') { return false; }
    }
    return true;
}

add_action('woocommerce_shipping_init', function() {
    if (!class_exists('WC_Shipping_Method') || class_exists('WC_Shipping_Wpbbshop_Method')) { return; }

    abstract class WC_Shipping_Wpbbshop_Method extends WC_Shipping_Method {
        protected function configure($id, $instance_id, $title, $description, $cost = null) {
            $this->id = $id;
            $this->instance_id = absint($instance_id);
            $this->method_title = $title;
            $this->method_description = $description;
            $this->supports = array('shipping-zones', 'instance-settings', 'instance-settings-modal');
            $this->instance_form_fields = array(
                'title' => array('title' => 'Nosaukums pircējam', 'type' => 'text', 'default' => $title),
            );

            if ($cost !== null) {
                $this->instance_form_fields['cost'] = array(
                    'title' => sprintf('Piegādes cena (%s)', get_woocommerce_currency()),
                    'type' => 'price',
                    'default' => $cost,
                    'description' => 'Fiksēta maksa par sūtījumu. Ievadi 0 bezmaksas piegādei.',
                    'desc_tip' => true,
                );
            }

            $this->title = $this->instance_id ? $this->get_instance_option('title', $title) : $title;
            add_action('woocommerce_update_options_shipping_' . $this->id, array($this, 'process_admin_options'));
        }

        public function validate_cost_field($key, $value) {
            $cost = wc_format_decimal($value);
            if ($cost === '' || !is_numeric($cost) || (float) $cost < 0) {
                throw new Exception('Ievadi derīgu piegādes cenu, kas nav mazāka par 0.');
            }
            return $cost;
        }

        protected function add_delivery_rate($package, $suffix = '', $meta_data = array()) {
            $cost = isset($this->instance_form_fields['cost']) ? (float) $this->get_instance_option('cost') : 0;
            $this->add_rate(array(
                'id' => $this->get_rate_id(),
                'label' => $this->title . $suffix,
                'cost' => $cost,
                'package' => $package,
                'meta_data' => $meta_data,
            ));
        }
    }

    class WC_Shipping_Wpbbshop_Pickup extends WC_Shipping_Wpbbshop_Method {
        public function __construct($instance_id = 0) {
            $this->configure('wpbbshop_pickup', $instance_id, 'Saņemšana pēc vienošanās', 'Saņemšanas vietu un laiku saskaņo ar Garšu buķete pēc pasūtījuma.');
        }

        public function calculate_shipping($package = array()) {
            $this->add_delivery_rate($package, ' — Bezmaksas');
        }
    }

    abstract class WC_Shipping_Wpbbshop_Parcel extends WC_Shipping_Wpbbshop_Method {
        public function calculate_shipping($package = array()) {
            if (wpbbshop_package_allows_parcel($package)) {
                $this->add_delivery_rate($package);
            }
        }
    }

    class WC_Shipping_Wpbbshop_Omniva extends WC_Shipping_Wpbbshop_Parcel {
        public function __construct($instance_id = 0) {
            $this->configure('wpbbshop_omniva', $instance_id, 'Omniva pakomāts', 'Omniva pakomāta piegāde Latvijā.', '3.90');
        }
    }

    class WC_Shipping_Wpbbshop_Unisend_Parcel extends WC_Shipping_Wpbbshop_Parcel {
        public function __construct($instance_id = 0) {
            $this->configure('wpbbshop_unisend_parcel', $instance_id, 'Unisend pakomāts', 'Unisend pakomāta piegāde Latvijā.', '3.90');
        }
    }

    class WC_Shipping_Wpbbshop_Latvijas_Pasts extends WC_Shipping_Wpbbshop_Parcel {
        public function __construct($instance_id = 0) {
            $this->configure('wpbbshop_latvijas_pasts', $instance_id, 'Latvijas Pasts pakomāts', 'Latvijas Pasta pakomāta piegāde Latvijā.', '3.90');
        }
    }

    class WC_Shipping_Wpbbshop_Unisend_Courier extends WC_Shipping_Wpbbshop_Method {
        public function __construct($instance_id = 0) {
            $this->configure('wpbbshop_unisend_courier', $instance_id, 'UNISEND Kurjers (līdz 30 kg)', 'UNISEND kurjera piegāde sūtījumiem līdz 30 kg.', '10.00');
        }

        public function calculate_shipping($package = array()) {
            if (!wpbbshop_package_requires_quote($package)) {
                $this->add_delivery_rate($package);
            }
        }
    }

    class WC_Shipping_Wpbbshop_Oversize_Courier extends WC_Shipping_Wpbbshop_Method {
        public function __construct($instance_id = 0) {
            $this->configure('wpbbshop_oversize_courier', $instance_id, 'Lielgabarīta piegāde', 'Lielgabarīta piegādes izmaksas saskaņo atsevišķi.');
        }

        public function calculate_shipping($package = array()) {
            if (wpbbshop_package_requires_quote($package)) {
                $this->add_delivery_rate($package, ' — Pēc vienošanās', array('wpbbshop_quote' => 'yes'));
            }
        }
    }
});

add_filter('woocommerce_shipping_package_name', function($name) {
    return garsu_bukete_text('Piegāde', 'Delivery', 'Доставка');
}, 20);

// Rates are cached in the cart session across language switches. Translate the
// theme defaults on display, keeping any merchant-defined method names intact.
add_filter('woocommerce_shipping_rate_label', static function ($label, $rate) {
    $method = $rate->get_method_id();
    $names = [
        'wpbbshop_pickup'           => ['Saņemšana pēc vienošanās', 'Collection by arrangement', 'Самовывоз по договорённости'],
        'wpbbshop_omniva'           => ['Omniva pakomāts', 'Omniva parcel locker', 'Постамат Omniva'],
        'wpbbshop_unisend_parcel'   => ['Unisend pakomāts', 'Unisend parcel locker', 'Постамат Unisend'],
        'wpbbshop_latvijas_pasts'   => ['Latvijas Pasts pakomāts', 'Latvijas Pasts parcel locker', 'Постамат Latvijas Pasts'],
        'wpbbshop_unisend_courier'  => ['UNISEND Kurjers (līdz 30 kg)', 'UNISEND courier (up to 30 kg)', 'Курьер UNISEND (до 30 кг)'],
        'wpbbshop_oversize_courier' => ['Lielgabarīta piegāde', 'Oversized delivery', 'Доставка крупногабаритных товаров'],
    ];
    if (!isset($names[$method])) {
        return $label;
    }
    $suffix = '';
    if ($method === 'wpbbshop_pickup') {
        $label = preg_replace('/ — (Bezmaksas|Free|Бесплатно)$/u', '', $label);
        $suffix = garsu_bukete_text(' — Bezmaksas', ' — Free', ' — Бесплатно');
    } elseif ($method === 'wpbbshop_oversize_courier') {
        $label = preg_replace('/ — (Pēc vienošanās|By arrangement|По согласованию)$/u', '', $label);
        $suffix = garsu_bukete_text(' — Pēc vienošanās', ' — By arrangement', ' — По согласованию');
    }
    return ($label === $names[$method][0] ? garsu_bukete_text(...$names[$method]) : $label) . $suffix;
}, 20, 2);

add_filter('woocommerce_rate_label', static function ($label) {
    return $label === 'Nodokļi' ? garsu_bukete_text('Nodokļi', 'Tax', 'Налог') : $label;
});

add_filter('woocommerce_shipping_methods', function($methods) {
    $methods['wpbbshop_pickup'] = 'WC_Shipping_Wpbbshop_Pickup';
    $methods['wpbbshop_omniva'] = 'WC_Shipping_Wpbbshop_Omniva';
    $methods['wpbbshop_unisend_parcel'] = 'WC_Shipping_Wpbbshop_Unisend_Parcel';
    $methods['wpbbshop_latvijas_pasts'] = 'WC_Shipping_Wpbbshop_Latvijas_Pasts';
    $methods['wpbbshop_unisend_courier'] = 'WC_Shipping_Wpbbshop_Unisend_Courier';
    $methods['wpbbshop_oversize_courier'] = 'WC_Shipping_Wpbbshop_Oversize_Courier';
    return $methods;
});

function wpbbshop_shipping_method_base_id($method) {
    $method = (string)$method;
    $pos = strpos($method, ':');
    return $pos === false ? $method : substr($method, 0, $pos);
}

function wpbbshop_locker_provider_for_shipping($method) {
    $map = array(
        'wpbbshop_omniva'=>'omniva',
        'wpbbshop_unisend_parcel'=>'unisend',
        'wpbbshop_latvijas_pasts'=>'latvijas-pasts',
        // Backward compatibility for orders/checkouts created with the previous combined method.
        'wpbbshop_parcel'=>'',
    );
    $base = wpbbshop_shipping_method_base_id($method);
    return isset($map[$base]) ? $map[$base] : '';
}

function wpbbshop_is_parcel_shipping($method) {
    return in_array(wpbbshop_shipping_method_base_id($method), array('wpbbshop_omniva','wpbbshop_unisend_parcel','wpbbshop_latvijas_pasts','wpbbshop_parcel'), true);
}

function wpbbshop_is_courier_shipping($method) {
    return in_array(wpbbshop_shipping_method_base_id($method), array('wpbbshop_unisend_courier','wpbbshop_oversize_courier','wpbbshop_courier'), true);
}

/**
 * Garšu buķete sells and delivers only inside Latvia.
 *
 * Keep this enforced in WooCommerce data/rate calculation rather than only
 * hiding the country selector. That prevents stale customer sessions or a
 * crafted request from moving the cart into another shipping zone.
 */
function wpbbshop_latvia_only_country_list($countries) {
    $label = (is_array($countries) && isset($countries['LV'])) ? $countries['LV'] : 'Latvija';
    return array('LV' => $label);
}
add_filter('woocommerce_countries_allowed_countries', 'wpbbshop_latvia_only_country_list', 999);
add_filter('woocommerce_countries_shipping_countries', 'wpbbshop_latvia_only_country_list', 999);

function wpbbshop_force_latvia_customer_country($country, $customer = null) {
    if (is_admin() && !(function_exists('wp_doing_ajax') && wp_doing_ajax())) { return $country; }
    return 'LV';
}
add_filter('woocommerce_customer_get_billing_country', 'wpbbshop_force_latvia_customer_country', 999, 2);
add_filter('woocommerce_customer_get_shipping_country', 'wpbbshop_force_latvia_customer_country', 999, 2);

add_filter('woocommerce_cart_shipping_packages', function($packages) {
    foreach ((array)$packages as $index => $package) {
        if (!is_array($package)) { continue; }
        if (!isset($package['destination']) || !is_array($package['destination'])) { $package['destination'] = array(); }
        $package['destination']['country'] = 'LV';
        $packages[$index] = $package;
    }
    return $packages;
}, 999);

/** Keep WooCommerce's own country/shipping settings synchronized with the Latvia-only storefront. */
function wpbbshop_ensure_latvia_only_shipping_settings() {
    if (!current_user_can('manage_woocommerce') && !current_user_can('manage_options')) { return; }
    $version = '2026-09-20-1';
    if (get_option('wpbbshop_latvia_only_shipping_version') === $version) { return; }

    update_option('woocommerce_allowed_countries', 'specific', false);
    update_option('woocommerce_specific_allowed_countries', array('LV'), false);
    update_option('woocommerce_ship_to_countries', 'specific', false);
    update_option('woocommerce_specific_ship_to_countries', array('LV'), false);
    update_option('wpbbshop_latvia_only_shipping_version', $version, false);

    if (function_exists('WC') && WC()->session) {
        WC()->session->__unset('shipping_for_package_0');
    }
    if (function_exists('wc_delete_product_transients')) { wc_delete_product_transients(); }
}
add_action('admin_init', 'wpbbshop_ensure_latvia_only_shipping_settings', 68);
add_action('after_switch_theme', 'wpbbshop_ensure_latvia_only_shipping_settings', 68);

/** Force the current frontend customer/session back to Latvia before cart/checkout calculations. */
function wpbbshop_force_latvia_customer_session() {
    if (!function_exists('WC') || !WC()->customer) { return; }
    $changed = false;
    if (WC()->customer->get_billing_country('edit') !== 'LV') {
        WC()->customer->set_billing_country('LV');
        $changed = true;
    }
    if (WC()->customer->get_shipping_country('edit') !== 'LV') {
        WC()->customer->set_shipping_country('LV');
        $changed = true;
    }
    if ($changed && method_exists(WC()->customer, 'save')) { WC()->customer->save(); }
}
add_action('woocommerce_before_cart', 'wpbbshop_force_latvia_customer_session', 1);
add_action('woocommerce_before_checkout_form', 'wpbbshop_force_latvia_customer_session', 1);

/** Ensure Latvia has the requested Garšu buķete shipping methods after activation or database restore. */
function wpbbshop_ensure_shipping_zone_methods() {
    if (!current_user_can('manage_options') || !class_exists('WC_Shipping_Zones') || !class_exists('WC_Shipping_Zone')) { return; }
    $version = '2026-09-20-1';
    if (get_option('wpbbshop_shipping_setup_version') === $version) { return; }

    $zone = null;
    $zones = WC_Shipping_Zones::get_zones();
    foreach ((array)$zones as $zone_data) {
        if (empty($zone_data['zone_id']) || empty($zone_data['zone_locations'])) { continue; }
        foreach ((array)$zone_data['zone_locations'] as $location) {
            if (isset($location->type, $location->code) && $location->type === 'country' && strtoupper($location->code) === 'LV') {
                $zone = new WC_Shipping_Zone((int)$zone_data['zone_id']);
                break 2;
            }
        }
    }
    if (!$zone) {
        $zone = new WC_Shipping_Zone();
        $zone->set_zone_name('Latvija');
        $zone->set_zone_order(0);
        $zone->add_location('LV', 'country');
        $zone->save();
    }

    $wanted = array('wpbbshop_pickup','wpbbshop_omniva','wpbbshop_unisend_parcel','wpbbshop_latvijas_pasts','wpbbshop_unisend_courier','wpbbshop_oversize_courier');
    $present = array();
    foreach ((array)$zone->get_shipping_methods(false) as $method) {
        if (!isset($method->id)) { continue; }
        if (in_array($method->id, array('wpbbshop_parcel','wpbbshop_courier'), true) && !empty($method->instance_id)) {
            if (method_exists($zone, 'delete_shipping_method')) { $zone->delete_shipping_method((int)$method->instance_id); }
            continue;
        }
        $present[$method->id] = true;
    }
    foreach ($wanted as $method_id) {
        if (empty($present[$method_id])) { $zone->add_shipping_method($method_id); }
    }

    update_option('wpbbshop_shipping_setup_version', $version, false);
    if (function_exists('wc_delete_product_transients')) { wc_delete_product_transients(); }
}
add_action('admin_init', 'wpbbshop_ensure_shipping_zone_methods', 70);
add_action('after_switch_theme', 'wpbbshop_ensure_shipping_zone_methods', 70);

add_action('woocommerce_product_options_shipping', function() {
    woocommerce_wp_checkbox(array('id'=>'_wpbbshop_no_parcel','label'=>'Nevar sūtīt ar pakomātu','description'=>'Atzīmē lielām vai nestandarta precēm.'));
    woocommerce_wp_checkbox(array('id'=>'_wpbbshop_shipping_quote','label'=>'Piegādes cenu precizēt','description'=>'Kurjera cena netiek pieskaitīta automātiski; klientam tiek parādīts, ka cena tiks precizēta.'));
});
add_action('woocommerce_process_product_meta', function($post_id) {
    update_post_meta($post_id, '_wpbbshop_no_parcel', isset($_POST['_wpbbshop_no_parcel']) ? 'yes' : 'no');
    update_post_meta($post_id, '_wpbbshop_shipping_quote', isset($_POST['_wpbbshop_shipping_quote']) ? 'yes' : 'no');
});

add_filter('woocommerce_checkout_fields', function($fields) {
    if (!isset($fields['billing'])) { $fields['billing'] = array(); }
    $fields['billing']['billing_customer_type'] = array(
        'type'=>'select','label'=>garsu_bukete_text('Pircēja veids', 'Customer type', 'Тип покупателя'),'required'=>true,'priority'=>5,
        'options'=>array(
            'physical'=>garsu_bukete_text('Fiziska persona', 'Individual', 'Физическое лицо'),
            'company'=>garsu_bukete_text('Juridiska persona', 'Company', 'Юридическое лицо'),
        ), 'class'=>array('form-row-wide')
    );
    if (isset($fields['billing']['billing_first_name'])) { $fields['billing']['billing_first_name']['required']=false; $fields['billing']['billing_first_name']['priority']=10; $fields['billing']['billing_first_name']['class']=array('form-row-first','wpbbshop-physical-field'); }
    if (isset($fields['billing']['billing_last_name'])) { $fields['billing']['billing_last_name']['required']=false; $fields['billing']['billing_last_name']['priority']=20; $fields['billing']['billing_last_name']['class']=array('form-row-last','wpbbshop-physical-field'); }
    if (isset($fields['billing']['billing_company'])) {
        $fields['billing']['billing_company']['required'] = false;
        $fields['billing']['billing_company']['label'] = garsu_bukete_text('Uzņēmuma nosaukums', 'Company name', 'Название компании');
        $fields['billing']['billing_company']['priority'] = 30;
        $fields['billing']['billing_company']['class'] = array('form-row-wide','wpbbshop-company-field');
    }
    $fields['billing']['billing_company_id'] = array(
        'type'=>'text','label'=>garsu_bukete_text('Reģ. nr. / PVN nr.', 'Registration or VAT number', 'Регистрационный номер или номер НДС'),
        'required'=>false,'priority'=>31,'class'=>array('form-row-wide','wpbbshop-company-field'),
    );
    $fields['billing']['billing_legal_address'] = array(
        'type'=>'textarea','label'=>garsu_bukete_text('Juridiskā adrese', 'Registered address', 'Юридический адрес'),
        'required'=>false,'priority'=>32,'class'=>array('form-row-wide','wpbbshop-company-field'),'custom_attributes'=>array('rows'=>2),
    );
    foreach (array('billing_address_1','billing_address_2','billing_city','billing_state','billing_postcode') as $key) { unset($fields['billing'][$key]); }
    $fields['billing']['billing_country'] = array('type'=>'hidden','required'=>true,'priority'=>39,'default'=>'LV','class'=>array('wpbbshop-country-fixed'));
    if (isset($fields['shipping']['shipping_country'])) {
        $fields['shipping']['shipping_country']['type'] = 'hidden';
        $fields['shipping']['shipping_country']['required'] = true;
        $fields['shipping']['shipping_country']['default'] = 'LV';
        $fields['shipping']['shipping_country']['class'] = array('wpbbshop-country-fixed');
    }
    if (isset($fields['billing']['billing_phone'])) {
        $fields['billing']['billing_phone']['priority'] = 40;
        $fields['billing']['billing_phone']['required'] = true;
        $fields['billing']['billing_phone']['label'] = garsu_bukete_text('Tālruņa numurs', 'Phone number', 'Номер телефона');
    }
    if (isset($fields['billing']['billing_email'])) {
        $fields['billing']['billing_email']['priority'] = 50;
        $fields['billing']['billing_email']['required'] = true;
        $fields['billing']['billing_email']['label'] = garsu_bukete_text('E-pasts', 'Email address', 'Электронная почта');
    }
    return $fields;
}, 50);

// The checkout hides and disables the inactive customer fields. Mark the
// visible ones as required without making both sets mandatory on the server.
add_filter('woocommerce_form_field_args', static function ($args, $key) {
    if ($key !== 'billing_company_id' && array_intersect(['wpbbshop-physical-field', 'wpbbshop-company-field'], (array) $args['class'])) {
        $args['required'] = true;
    }
    return $args;
}, 10, 2);

function wpbbshop_lines_to_locker_list($value) {
    $lines = preg_split('/\r\n|\r|\n/', (string)$value);
    $out = array();
    foreach ((array)$lines as $line) {
        $line = trim(wp_strip_all_tags($line));
        if ($line !== '') { $out[] = $line; }
    }
    return array_values(array_unique($out));
}

/** Public Omniva location feed, cached for 12 hours. Checkout still works if the feed is unavailable. */
function wpbbshop_omniva_locker_locations() {
    $cache_key = 'wpbbshop_omniva_lv_lockers_v2';
    $cached = get_transient($cache_key);
    if (is_array($cached) && !empty($cached)) { return $cached; }
    if (!function_exists('wp_remote_get')) { return array(); }
    $response = wp_remote_get('https://www.omniva.ee/locations.json', array('timeout'=>8, 'redirection'=>3, 'user-agent'=>'Garšu buķete WooCommerce/1.2.0'));
    if (is_wp_error($response) || (int)wp_remote_retrieve_response_code($response) !== 200) { return array(); }
    $rows = json_decode((string)wp_remote_retrieve_body($response), true);
    if (!is_array($rows)) { return array(); }
    $out = array();
    foreach ($rows as $row) {
        if (!is_array($row) || strtoupper(isset($row['A0_NAME']) ? $row['A0_NAME'] : '') !== 'LV') { continue; }
        $name = trim(isset($row['NAME']) ? $row['NAME'] : '');
        if ($name === '') { continue; }
        $street = trim(trim(isset($row['A5_NAME']) ? $row['A5_NAME'] : '') . ' ' . trim(isset($row['A7_NAME']) ? $row['A7_NAME'] : ''));
        $city = trim(isset($row['A3_NAME']) ? $row['A3_NAME'] : '');
        if ($city === '') { $city = trim(isset($row['A2_NAME']) ? $row['A2_NAME'] : ''); }
        $extra = implode(', ', array_filter(array($street, $city)));
        $out[] = $extra ? $name . ' — ' . $extra : $name;
    }
    $out = array_values(array_unique($out));
    natcasesort($out);
    $out = array_values($out);
    if (!empty($out)) { set_transient($cache_key, $out, 12 * HOUR_IN_SECONDS); }
    return $out;
}

function wpbbshop_locker_suggestions() {
    $options = function_exists('wpbbshop_get_theme_options') ? wpbbshop_get_theme_options() : array();
    $defaults = array(
        'unisend'=>wpbbshop_lines_to_locker_list(isset($options['locker_locations_unisend']) ? $options['locker_locations_unisend'] : ''),
        'omniva'=>wpbbshop_omniva_locker_locations(),
        'latvijas-pasts'=>wpbbshop_lines_to_locker_list(isset($options['locker_locations_latvijas_pasts']) ? $options['locker_locations_latvijas_pasts'] : ''),
    );
    return apply_filters('wpbbshop_locker_suggestions', $defaults);
}


add_action('woocommerce_after_checkout_billing_form', function($checkout) {
    echo '<section class="wpbbshop-delivery-fields"><h3>' . esc_html(garsu_bukete_text('Piegādes informācija', 'Delivery details', 'Данные для доставки')) . '</h3>';
    echo '<div class="wpbbshop-parcel-fields">';
    echo '<input type="hidden" id="wpbbshop_locker_provider" name="wpbbshop_locker_provider" value="' . esc_attr($checkout->get_value('wpbbshop_locker_provider')) . '">';
    woocommerce_form_field('wpbbshop_locker_location', array(
        'type'=>'text',
        'label'=>garsu_bukete_text('Pakomāts / adrese', 'Parcel locker and address', 'Постамат и адрес'),
        'required'=>true,
        'class'=>array('form-row-wide'),
        'custom_attributes'=>array('list'=>'wpbbshop-locker-options','autocomplete'=>'off'),
        'placeholder'=>garsu_bukete_text('Sāc rakstīt vai izvēlies no saraksta', 'Type or choose from the list', 'Введите данные или выберите из списка')
    ), $checkout->get_value('wpbbshop_locker_location'));
    echo '<datalist id="wpbbshop-locker-options"></datalist><p class="wpbbshop-field-help">' . esc_html(garsu_bukete_text(
        'Izvēlies pakomātu. Ja saraksts nav ielādēts, ieraksti precīzu pakomāta nosaukumu un adresi.',
        'Choose a parcel locker. If the list does not load, enter the exact locker name and address.',
        'Выберите постамат. Если список не загружается, укажите точное название и адрес постамата.'
    )) . '</p></div>';

    echo '<div class="wpbbshop-courier-fields">';
    woocommerce_form_field('wpbbshop_delivery_address', array(
        'type'=>'text','label'=>garsu_bukete_text('Piegādes adrese', 'Delivery address', 'Адрес доставки'),
        'required'=>true,'class'=>array('form-row-wide'),
        'placeholder'=>garsu_bukete_text('Iela, mājas numurs, dzīvoklis', 'Street, house number, flat', 'Улица, номер дома, квартира'),
    ), $checkout->get_value('wpbbshop_delivery_address'));
    woocommerce_form_field('wpbbshop_delivery_city', array(
        'type'=>'text','label'=>garsu_bukete_text('Pilsēta / apdzīvota vieta', 'Town or city', 'Город или населённый пункт'),
        'required'=>true,'class'=>array('form-row-first'),
    ), $checkout->get_value('wpbbshop_delivery_city'));
    woocommerce_form_field('wpbbshop_delivery_postcode', array(
        'type'=>'text','label'=>garsu_bukete_text('Pasta indekss', 'Postcode', 'Почтовый индекс'),
        'required'=>true,'class'=>array('form-row-last'),'placeholder'=>'LV-5001',
    ), $checkout->get_value('wpbbshop_delivery_postcode'));
    echo '<p class="wpbbshop-field-help wpbbshop-courier-help">' . esc_html(garsu_bukete_text(
        'Piegādes maksa redzama pasūtījuma kopsavilkumā. Lielgabarīta piegādes cenu saskaņo ar Garšu buķete.',
        'The order summary shows the delivery charge. Contact Garšu buķete to agree on the cost of oversized delivery.',
        'Стоимость доставки указана в итогах заказа. Стоимость доставки крупногабаритных товаров согласуйте с Garšu buķete.'
    )) . '</p></div>';
    echo '</section>';
});

add_filter('woocommerce_checkout_posted_data', function($data) {
    $data['billing_country'] = 'LV';
    $data['shipping_country'] = 'LV';
    return $data;
});

add_action('woocommerce_after_checkout_validation', function($data, $errors) {
    $type = isset($_POST['billing_customer_type']) ? wc_clean(wp_unslash($_POST['billing_customer_type'])) : 'physical';
    if ($type === 'company') {
        $required = [
            'billing_company' => garsu_bukete_text('Lūdzu, ievadi uzņēmuma nosaukumu.', 'Enter the company name.', 'Укажите название компании.'),
            'billing_legal_address' => garsu_bukete_text('Lūdzu, ievadi juridisko adresi.', 'Enter the registered address.', 'Укажите юридический адрес.'),
        ];
    } else {
        $required = [
            'billing_first_name' => garsu_bukete_text('Lūdzu, ievadi vārdu.', 'Enter your first name.', 'Укажите имя.'),
            'billing_last_name' => garsu_bukete_text('Lūdzu, ievadi uzvārdu.', 'Enter your last name.', 'Укажите фамилию.'),
        ];
    }

    $method = '';
    if (!empty($_POST['shipping_method']) && is_array($_POST['shipping_method'])) { $method = wc_clean(reset($_POST['shipping_method'])); }
    if (wpbbshop_is_parcel_shipping($method)) {
        $required['wpbbshop_locker_location'] = garsu_bukete_text('Lūdzu, izvēlies vai ievadi pakomātu.', 'Choose or enter a parcel locker.', 'Выберите или укажите постамат.');
    }
    if (wpbbshop_is_courier_shipping($method)) {
        $required['wpbbshop_delivery_address'] = garsu_bukete_text('Lūdzu, ievadi kurjera piegādes adresi.', 'Enter the courier delivery address.', 'Укажите адрес для курьерской доставки.');
        $required['wpbbshop_delivery_city'] = garsu_bukete_text('Lūdzu, ievadi pilsētu vai apdzīvoto vietu.', 'Enter your town or city.', 'Укажите город или населённый пункт.');
        $required['wpbbshop_delivery_postcode'] = garsu_bukete_text('Lūdzu, ievadi pasta indeksu.', 'Enter your postcode.', 'Укажите почтовый индекс.');
    }
    foreach ($required as $key => $message) {
        if (empty($_POST[$key])) {
            $errors->add($key, $message, ['id' => $key]);
        }
    }
}, 10, 2);

add_action('woocommerce_checkout_create_order', function($order, $data) {
    $order->set_billing_country('LV');
    $order->set_shipping_country('LV');
    $keys = array('billing_customer_type','billing_company_id','billing_legal_address','wpbbshop_locker_location','wpbbshop_delivery_address','wpbbshop_delivery_city','wpbbshop_delivery_postcode');
    foreach ($keys as $key) {
        if (isset($_POST[$key])) { $order->update_meta_data('_'.$key, sanitize_textarea_field(wp_unslash($_POST[$key]))); }
    }

    $method = '';
    if (!empty($_POST['shipping_method']) && is_array($_POST['shipping_method'])) { $method = wc_clean(reset($_POST['shipping_method'])); }
    $provider = wpbbshop_locker_provider_for_shipping($method);
    // Preserve the old combined parcel method if an in-flight checkout still posts it.
    if ($provider === '' && wpbbshop_shipping_method_base_id($method) === 'wpbbshop_parcel' && isset($_POST['wpbbshop_locker_provider'])) {
        $provider = sanitize_key(wp_unslash($_POST['wpbbshop_locker_provider']));
    }
    if ($provider !== '') { $order->update_meta_data('_wpbbshop_locker_provider', $provider); }

    if (wpbbshop_is_courier_shipping($method)) {
        $order->set_shipping_country('LV');
        $order->set_shipping_address_1(isset($_POST['wpbbshop_delivery_address']) ? sanitize_text_field(wp_unslash($_POST['wpbbshop_delivery_address'])) : '');
        $order->set_shipping_city(isset($_POST['wpbbshop_delivery_city']) ? sanitize_text_field(wp_unslash($_POST['wpbbshop_delivery_city'])) : '');
        $order->set_shipping_postcode(isset($_POST['wpbbshop_delivery_postcode']) ? sanitize_text_field(wp_unslash($_POST['wpbbshop_delivery_postcode'])) : '');
    } elseif (wpbbshop_is_parcel_shipping($method)) {
        $order->set_shipping_country('LV');
        $order->set_shipping_address_1(isset($_POST['wpbbshop_locker_location']) ? sanitize_text_field(wp_unslash($_POST['wpbbshop_locker_location'])) : '');
    }
}, 10, 2);

add_action('woocommerce_admin_order_data_after_shipping_address', function($order) {
    $provider = $order->get_meta('_wpbbshop_locker_provider'); $locker = $order->get_meta('_wpbbshop_locker_location');
    if ($provider || $locker) { echo '<p><strong>Pakomāts:</strong><br>' . esc_html(ucwords(str_replace('-', ' ', $provider))) . '<br>' . esc_html($locker) . '</p>'; }
    $legal = $order->get_meta('_billing_legal_address'); $reg = $order->get_meta('_billing_company_id');
    if ($reg || $legal) { echo '<p><strong>Uzņēmuma rekvizīti:</strong><br>' . esc_html($reg) . ($legal ? '<br>'.esc_html($legal) : '') . '</p>'; }
});

add_filter('woocommerce_email_order_meta_fields', function($fields, $sent_to_admin, $order) {
    $provider = $order->get_meta('_wpbbshop_locker_provider'); $locker = $order->get_meta('_wpbbshop_locker_location');
    if ($provider || $locker) { $fields['wpbbshop_locker'] = array('label'=>garsu_bukete_text('Pakomāts', 'Parcel locker', 'Постамат'),'value'=>trim(ucwords(str_replace('-', ' ', $provider)).' '.$locker)); }
    $reg = $order->get_meta('_billing_company_id');
    $legal = $order->get_meta('_billing_legal_address');
    if ($reg) { $fields['wpbbshop_company_id'] = array('label'=>garsu_bukete_text('Reģ. nr. / PVN nr.', 'Registration or VAT number', 'Регистрационный номер или номер НДС'),'value'=>$reg); }
    if ($legal) { $fields['wpbbshop_legal_address'] = array('label'=>garsu_bukete_text('Juridiskā adrese', 'Registered address', 'Юридический адрес'),'value'=>$legal); }
    return $fields;
}, 10, 3);

add_action('wp_enqueue_scripts', function() {
    if (!(function_exists('is_checkout') && is_checkout())) { return; }
    wp_add_inline_script('wpbbshop-theme', 'window.WpbbshopTheme=window.WpbbshopTheme||{};window.WpbbshopTheme.lockers=' . wp_json_encode(wpbbshop_locker_suggestions()) . ';', 'before');
}, 30);


function wpbbshop_current_shipping_method() {
    if (!empty($_POST['shipping_method']) && is_array($_POST['shipping_method'])) {
        return wc_clean(reset($_POST['shipping_method']));
    }
    if (!empty($_POST['post_data'])) {
        $posted = array();
        parse_str(wp_unslash($_POST['post_data']), $posted);
        if (!empty($posted['shipping_method']) && is_array($posted['shipping_method'])) {
            return wc_clean(reset($posted['shipping_method']));
        }
    }
    if (function_exists('WC') && WC()->session) {
        $chosen = WC()->session->get('chosen_shipping_methods');
        if (is_array($chosen) && !empty($chosen)) { return (string)reset($chosen); }
    }
    return '';
}

/** Seed WooCommerce's pickup restriction without replacing saved titles, instructions or bank details. */
function wpbbshop_ensure_native_payment_methods() {
    if (!current_user_can('manage_woocommerce') && !current_user_can('manage_options')) { return; }
    $version = '2026-12-07-1';
    if (get_option('wpbbshop_payment_setup_version') === $version) { return; }

    $cod = (array) get_option('woocommerce_cod_settings', array());
    $cod += array(
        'enabled' => 'yes',
        'title' => 'Skaidrā naudā, saņemot pasūtījumu',
        'description' => 'Pieejams tikai, izvēloties saņemšanu pēc vienošanās.',
        'instructions' => 'Apmaksa skaidrā naudā pasūtījuma saņemšanas brīdī.',
        'enable_for_virtual' => 'no',
    );
    if (empty($cod['enable_for_methods'])) {
        $cod['enable_for_methods'] = array('wpbbshop_pickup');
    }
    update_option('woocommerce_cod_settings', $cod, false);

    $bacs = (array) get_option('woocommerce_bacs_settings', array());
    $bacs += array(
        'enabled' => 'yes',
        'title' => 'Bankas pārskaitījums',
        'description' => 'Apmaksa pēc rēķina saņemšanas. Maksājuma uzdevumā lūdzam norādīt rēķina numuru.',
        'instructions' => 'Pēc pasūtījuma saņemšanas Garšu buķete sagatavos rēķinu apmaksai.',
    );
    update_option('woocommerce_bacs_settings', $bacs, false);
    update_option('wpbbshop_payment_setup_version', $version, false);
}
add_action('admin_init', 'wpbbshop_ensure_native_payment_methods', 75);
add_action('after_switch_theme', 'wpbbshop_ensure_native_payment_methods', 75);

// Keep the previous pickup restriction until the administrator's WooCommerce settings are migrated.
add_filter('woocommerce_available_payment_gateways', function($gateways) {
    if (isset($gateways['cod']) && get_option('wpbbshop_payment_setup_version') !== '2026-12-07-1' &&
        wpbbshop_shipping_method_base_id(wpbbshop_current_shipping_method()) !== 'wpbbshop_pickup') {
        unset($gateways['cod']);
    }
    return $gateways;
}, 50);

// Translate the original checkout defaults only. Custom gateway settings stay in effect.
add_filter('woocommerce_gateway_title', static function ($title, $id) {
    if ($id === 'bacs' && $title === 'Bankas pārskaitījums') {
        return garsu_bukete_text($title, 'Bank transfer', 'Банковский перевод');
    }
    if ($id === 'cod' && $title === 'Skaidrā naudā, saņemot pasūtījumu') {
        return garsu_bukete_text($title, 'Cash on collection', 'Наличными при получении');
    }
    if ($id === 'makecommerce' && $title === 'Bank-links or credit card') {
        return garsu_bukete_text('Internetbanka vai maksājumu karte', 'Online banking or card', 'Интернет-банк или карта');
    }
    return $title;
}, 10, 2);

add_filter('woocommerce_gateway_description', static function ($description, $id) {
    if ($id === 'bacs' && $description === 'Apmaksa pēc rēķina saņemšanas. Maksājuma uzdevumā lūdzam norādīt rēķina numuru.') {
        return garsu_bukete_text(
            $description,
            'Pay when you receive the invoice. Use the invoice number as the payment reference.',
            'Оплатите заказ после получения счёта. В назначении платежа укажите номер счёта.'
        );
    }
    if ($id === 'cod' && $description === 'Pieejams tikai, izvēloties saņemšanu pēc vienošanās.') {
        return garsu_bukete_text($description, 'Only available for collection by arrangement.', 'Доступно только при самовывозе по договорённости.');
    }
    return $description;
}, 10, 2);

add_filter('woocommerce_no_available_payment_methods_message', function($message) {
    return garsu_bukete_text(
        'Pašlaik nav pieejama neviena maksājuma metode. Lūdzu, sazinies ar Garšu buķete, lai vienotos par apmaksu.',
        'No payment methods are currently available. Please contact Garšu buķete to arrange payment.',
        'В данный момент способы оплаты недоступны. Свяжитесь с Garšu buķete, чтобы согласовать оплату.'
    );
});
