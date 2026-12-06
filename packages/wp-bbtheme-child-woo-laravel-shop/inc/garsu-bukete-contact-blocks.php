<?php
defined('ABSPATH') || exit;

function garsu_bukete_contact_page_blocks(string $language): string {
    $text = static fn ($lv, $en, $ru) => garsu_bukete_text($lv, $en, $ru, '', $language);
    $heading = $text('Sazinies ar mums', 'Contact us', 'Свяжитесь с нами');
    $intro = $text(
        'Jautājumi par sortimentu vai pasūtījumu? Uzraksti mums.',
        'Questions about our products or your order? Send us a message.',
        'Есть вопросы о товарах или заказе? Напишите нам.'
    );
    $form_heading = $text('Raksti mums', 'Write to us', 'Напишите нам');
    $form = [
        'formTitle' => $form_heading,
        'showTitle' => false,
        'emailSubject' => $text('Jauns ziņojums no Garšu buķete kontaktu formas', 'New message from the Garšu buķete contact form', 'Новое сообщение из контактной формы Garšu buķete'),
        'successMessage' => $text('Paldies! Ziņa ir nosūtīta. Mēs ar jums sazināsimies.', 'Thank you! Your message has been sent. We will be in touch.', 'Спасибо! Ваше сообщение отправлено. Мы свяжемся с вами.'),
        'submitText' => $text('Nosūtīt ziņu', 'Send message', 'Отправить сообщение'),
        'formClass' => 'wpbb-form wpbbshop-contact-form',
        'buttonClass' => 'btn btn-primary wpbbshop-contact-submit',
        'stylePreset' => 'soft',
        'className' => 'wpbbshop-contact-form-wrap',
        'fields' => [
            ['type' => 'text', 'name' => 'name', 'label' => $text('Vārds, uzvārds', 'Full name', 'Имя и фамилия'), 'required' => true, 'width' => 6, 'breakpoint' => 'md'],
            ['type' => 'email', 'name' => 'email', 'label' => $text('E-pasts', 'Email', 'Электронная почта'), 'required' => true, 'width' => 6, 'breakpoint' => 'md'],
            ['type' => 'phone', 'name' => 'phone', 'label' => $text('Tālruņa numurs', 'Phone number', 'Номер телефона'), 'required' => false, 'width' => 6, 'breakpoint' => 'md'],
            ['type' => 'text', 'name' => 'subject', 'label' => $text('Temats', 'Subject', 'Тема'), 'required' => true, 'width' => 6, 'breakpoint' => 'md'],
            ['type' => 'textarea', 'name' => 'message', 'label' => $text('Ziņa', 'Message', 'Сообщение'), 'required' => true, 'width' => 12, 'breakpoint' => 'md'],
        ],
    ];

    ob_start();
    ?>
<!-- wp:group {"tagName":"section","className":"llg-info-pro","layout":{"type":"default"}} -->
<section class="wp-block-group llg-info-pro">
<!-- wp:group {"className":"llg-info-intro","layout":{"type":"default"}} -->
<div class="wp-block-group llg-info-intro">
<!-- wp:paragraph {"className":"gb-contact-kicker"} -->
<p class="gb-contact-kicker">Garšu buķete</p>
<!-- /wp:paragraph -->
<!-- wp:heading -->
<h2 class="wp-block-heading"><?php echo esc_html($heading); ?></h2>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p><?php echo esc_html($intro); ?></p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->

<!-- wp:group {"className":"llg-contact-managed","layout":{"type":"default"}} -->
<div class="wp-block-group llg-contact-managed">
<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading"><?php echo esc_html($form_heading); ?></h3>
<!-- /wp:heading -->
<?php
    if (WP_Block_Type_Registry::get_instance()->is_registered('wpbb/dynamic-form')) {
        echo serialize_block(['blockName' => 'wpbb/dynamic-form', 'attrs' => $form, 'innerBlocks' => [], 'innerContent' => []]);
    } else {
        echo wpbbshop_contact_form_block_markup();
    }
    ?>
</div>
<!-- /wp:group -->

<!-- wp:shortcode -->
[garsu_bukete_business_details]
<!-- /wp:shortcode -->
</section>
<!-- /wp:group -->
    <?php
    return trim(ob_get_clean());
}

function garsu_bukete_migrate_contact_page(int $id) {
    $translations = function_exists('pll_get_post_translations') ? pll_get_post_translations(9) : [];
    $translations = array_merge(['lv' => 9], $translations);
    $language = array_search($id, array_map('absint', $translations), true);
    $post = get_post($id);
    if (!$language || !$post || !current_user_can('edit_post', $id) ||
        $post->post_content !== wpbbshop_v313_page_content('contact', $language, false)) {
        return null;
    }
    return wp_update_post([
        'ID' => $id,
        'post_content' => wp_slash(garsu_bukete_contact_page_blocks($language)),
    ], true);
}

add_action('load-post.php', static function (): void {
    garsu_bukete_migrate_contact_page(absint($_GET['post'] ?? 0));
});
