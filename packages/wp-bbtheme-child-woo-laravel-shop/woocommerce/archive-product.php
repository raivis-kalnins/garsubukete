<?php
/**
 * WP BB HOME & GARDEN WooCommerce archive/category template.
 * Uses the green storefront cards and avoids empty sidebar columns.
 */
defined('ABSPATH') || exit;
get_header();
$sidebar_enabled = wpbbshop_get_theme_option('archive_sidebar', '1') === '1';
$sidebar_html = $sidebar_enabled && function_exists('wpbbshop_wc_archive_sidebar') ? trim((string) wpbbshop_wc_archive_sidebar()) : '';
$show_sidebar = $sidebar_enabled && $sidebar_html !== '';
$sale_preview = [];
$catalog_controls = [
    'orderby', 'min_price', 'max_price', 'instock', 'onsale', 'wpbbshop_filter_search',
    'product_search', 'in_stock', 'on_sale', 'min_rating', 'product_brand', 'product_cat',
];
if (is_shop() && !is_paged() && !is_search() && !is_filtered()
    && !array_intersect($catalog_controls, array_keys($_GET))) {
    $sale_ids = wc_get_product_ids_on_sale();
    if ($sale_ids) {
        $sale_preview = wc_get_products([
            'include' => $sale_ids,
            'status' => 'publish',
            'visibility' => 'catalog',
            'stock_status' => ['instock', 'onbackorder'],
            'orderby' => 'modified',
            'order' => 'DESC',
            'limit' => 4,
        ]);
    }
}
?>
<main class="wpbbshop-archive-page wpbbshop-archive-v27 llg-archive-page">
    <div class="wpbbshop-container">
        <?php woocommerce_output_all_notices(); ?>
        <section class="wpbbshop-archive-hero llg-archive-hero card border-0 shadow-sm">
            <div>
                <?php echo function_exists('wpbbshop_seo_breadcrumbs_235') ? wpbbshop_seo_breadcrumbs_235() : ''; ?>
                <h1><?php echo esc_html(wpbbshop_wc_archive_title()); ?></h1>
                <?php echo wpbbshop_wc_archive_description(); ?>
            </div>
        </section>

        <?php if ($sale_preview) : ?>
            <section class="gb-shop-sale" aria-labelledby="gb-shop-sale-title">
                <div class="gb-shop-sale__heading">
                    <h2 id="gb-shop-sale-title"><?php echo esc_html(garsu_bukete_text('Akcijas preces', 'Products on sale', 'Товары со скидкой')); ?></h2>
                    <a class="gb-featured-slider__all" href="<?php echo esc_url(add_query_arg('onsale', '1', garsu_bukete_wc_page_url('shop'))); ?>">
                        <?php echo esc_html(garsu_bukete_text('Skatīt visas akcijas', 'View all offers', 'Все акции')); ?> <span aria-hidden="true">→</span>
                    </a>
                </div>
                <div class="gb-shop-sale__products">
                    <?php foreach ($sale_preview as $sale_product) : ?>
                        <?php echo wpbbshop_green_product_card($sale_product); ?>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

        <?php if ($show_sidebar) : ?>
            <button class="wpbbshop-mobile-filter-toggle" type="button" aria-expanded="false" aria-controls="wpbbshop-archive-filter">
                <?php echo esc_html(function_exists('garsu_bukete_text') ? garsu_bukete_text('Filtri', 'Filters', 'Фильтры') : __('Filters', 'wpbbshop')); ?>
            </button>
        <?php endif; ?>

        <div class="wpbbshop-archive-layout <?php echo $show_sidebar ? '' : 'wpbbshop-no-sidebar'; ?>">
            <?php if ($show_sidebar) : ?>
            <aside class="wpbbshop-archive-filter-col" id="wpbbshop-archive-filter">
                <button class="wpbbshop-mobile-filter-close" type="button" aria-label="<?php echo esc_attr(function_exists('garsu_bukete_text') ? garsu_bukete_text('Aizvērt filtrus', 'Close filters', 'Закрыть фильтры') : __('Close filters', 'wpbbshop')); ?>">×</button>
                <?php echo $sidebar_html; ?>
            </aside>
            <?php endif; ?>

            <section class="wpbbshop-archive-products-col">
                <div class="wpbbshop-archive-toolbar card border-0 shadow-sm d-flex flex-column flex-md-row align-items-md-center justify-content-md-between gap-3">
                    <div class="wpbbshop-result-count"><?php woocommerce_result_count(); ?></div>
                    <div class="wpbbshop-ordering"><?php woocommerce_catalog_ordering(); ?></div>
                </div>

                <?php if (woocommerce_product_loop()) : ?>
                    <div class="wpbbshop-bootstrap-products" id="wpbbshop-archive-products">
                    <?php while (have_posts()) : the_post(); global $product; ?>
                        <div class="wpbbshop-bs-product-col">
                            <?php
                            if (function_exists('wpbbshop_green_product_card')) {
                                echo wpbbshop_green_product_card($product);
                            } else {
                                echo wpbbshop_product_card($product);
                            }
                            ?>
                        </div>
                    <?php endwhile; ?>
                    </div>
                    <?php if (function_exists('wpbbshop_v27_archive_load_more_button')) { echo wpbbshop_v27_archive_load_more_button(); } ?>
                    <div class="wpbbshop-archive-pagination"><?php woocommerce_pagination(); ?></div>
                <?php else : ?>
                    <div class="wpbbshop-no-products card border-0 shadow-sm"><?php wc_get_template('loop/no-products-found.php'); ?></div>
                <?php endif; ?>
            </section>
            <?php if ($show_sidebar) : ?>
                <button class="wpbbshop-filter-overlay" type="button" aria-label="<?php echo esc_attr(function_exists('garsu_bukete_text') ? garsu_bukete_text('Aizvērt filtrus', 'Close filters', 'Закрыть фильтры') : __('Close filters', 'wpbbshop')); ?>"></button>
            <?php endif; ?>
        </div>
    </div>
</main>
<?php get_footer(); ?>
