<?php
/**
 * WP BB Home & Garden My Account wrapper.
 * Keeps WooCommerce endpoint logic intact while enforcing a stable two-column layout.
 */
defined('ABSPATH') || exit;
?>
<div class="llg-myaccount-layout">
    <aside class="llg-myaccount-nav-card" aria-label="<?php echo esc_attr__('Account navigation', 'woocommerce'); ?>">
        <?php do_action('woocommerce_account_navigation'); ?>
    </aside>
    <section class="llg-myaccount-content-card">
        <div class="woocommerce-MyAccount-content">
            <?php do_action('woocommerce_account_content'); ?>
        </div>
    </section>
</div>
