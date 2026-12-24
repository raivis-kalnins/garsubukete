<?php
/** Generic WP BB HOME & GARDEN page template with WooCommerce core page fallbacks. */
defined('ABSPATH') || exit;
if (function_exists('is_cart') && is_cart()) { get_template_part('page', 'cart'); return; }
if (function_exists('is_checkout') && is_checkout() && !is_wc_endpoint_url()) { get_template_part('page', 'checkout'); return; }
get_header(); ?>
<main class="wpbbshop-page-shell wpbbshop-container">
<?php if (function_exists('wpbbshop_seo_breadcrumbs_235')) { echo wpbbshop_seo_breadcrumbs_235(); } ?>
<?php while (have_posts()) : the_post();
    $slug = get_post_field('post_name', get_the_ID());
    $is_info = (function_exists('wpbbshop_information_page_definitions') && array_key_exists($slug, wpbbshop_information_page_definitions())) || in_array($slug, ['about-us', 'o-kompanii', 'piegade-un-apmaksa', 'delivery-payment'], true);
    $is_policy = get_privacy_policy_url() === get_permalink()
        || in_array($slug, ['pirksanas-noteikumi', 'terms-and-conditions', 'usloviya-pokupki'], true);
    $brand_heading = $is_policy || in_array($slug, [
        'par-mums', 'about-us', 'o-kompanii',
        'piegade-un-apmaksa', 'delivery-payment', 'dostavka-oplata',
    ], true);
?>
  <header class="wpbbshop-page-heading<?php echo $is_info ? ' wpbbshop-info-heading' : ''; ?><?php echo $brand_heading ? ' gb-brand-info-heading' : ''; ?>">
    <?php if ($is_info) : ?><span class="wpbbshop-page-kicker">Garšu buķete</span><?php endif; ?>
    <?php
    $heading = '<h1>' . get_the_title() . '</h1>';
    echo class_exists('WPBB_Frontend_Editor') ? WPBB_Frontend_Editor::instance()->wrap_page_title($heading) : $heading;
    ?>
  </header>
  <article <?php post_class('wpbbshop-page-card'); ?>>
    <div class="entry-content<?php echo $is_policy ? ' gb-policy' : ''; ?>"><?php the_content(); ?></div>
  </article>
<?php endwhile; ?>
</main>
<?php get_footer();
