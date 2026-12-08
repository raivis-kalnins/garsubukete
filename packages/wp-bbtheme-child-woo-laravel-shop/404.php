<?php
defined('ABSPATH') || exit;

$home = garsu_bukete_home_url();
$shop = garsu_bukete_wc_page_url('shop');
$search = garsu_bukete_text('Meklēt preces', 'Search products', 'Поиск товаров');

get_header();
?>
<main class="gb-404">
    <section class="gb-wrap gb-404-card" aria-labelledby="gb-404-title">
        <div class="gb-404-art" aria-hidden="true"><span>404</span></div>
        <div class="gb-404-content">
            <h1 id="gb-404-title"><?php echo esc_html(garsu_bukete_text('Lapa nav atrasta', 'Page not found', 'Страница не найдена')); ?></h1>
            <p><?php echo esc_html(garsu_bukete_text(
                'Šī lapa, iespējams, ir pārvietota vai vairs nepastāv. Atrodi vajadzīgo preci vai apskati sortimentu.',
                'This page may have moved or no longer exists. Search for a product or browse the shop.',
                'Возможно, эта страница была перемещена или удалена. Найдите нужный товар или откройте каталог.'
            )); ?></p>
            <form class="gb-search gb-404-search wpbbshop-ajax-search" role="search" aria-label="<?php echo esc_attr($search); ?>" method="get" action="<?php echo esc_url($home); ?>" autocomplete="off">
                <div class="wpbbshop-search-field-wrap">
                    <input type="search" name="s" aria-label="<?php echo esc_attr($search); ?>" placeholder="<?php echo esc_attr($search); ?>" required>
                    <div class="wpbbshop-search-results" hidden></div>
                </div>
                <input type="hidden" name="post_type" value="product">
                <button type="submit" aria-label="<?php echo esc_attr($search); ?>"><?php echo wpbbshop_green_icon('search'); ?></button>
            </form>
            <div class="gb-404-actions">
                <a class="gb-button" href="<?php echo esc_url($shop); ?>"><?php echo esc_html(garsu_bukete_text('Skatīt sortimentu', 'Browse the shop', 'В каталог')); ?></a>
                <a class="gb-404-home" href="<?php echo esc_url($home); ?>"><?php echo esc_html(garsu_bukete_text('Uz sākumu', 'Back to home', 'На главную')); ?></a>
            </div>
        </div>
    </section>
</main>
<?php get_footer(); ?>
