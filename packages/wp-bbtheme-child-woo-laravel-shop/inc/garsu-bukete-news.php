<?php
defined('ABSPATH') || exit;

function garsu_bukete_news_slug(string $language): string {
    return ['lv' => 'jaunumi', 'en' => 'news', 'ru' => 'novosti'][$language] ?? 'jaunumi';
}

function garsu_bukete_news_url(?string $language = null): string {
    if ($language === null) {
        $language = garsu_bukete_text('lv', 'en', 'ru');
    }
    $page = get_page_by_path(garsu_bukete_news_slug($language));
    return $page && $page->post_status === 'publish' ? (string) get_permalink($page) : '';
}

function garsu_bukete_news_query(array $args = []): WP_Query {
    $defaults = [
        'post_type' => 'post',
        'post_status' => 'publish',
        'posts_per_page' => 6,
        'ignore_sticky_posts' => true,
        'orderby' => ['date' => 'DESC', 'ID' => 'DESC'],
    ];
    if (function_exists('pll_current_language')) {
        $defaults['lang'] = pll_current_language('slug');
    }
    return new WP_Query($args + $defaults);
}

function garsu_bukete_news_archive(): string {
    $page = max(1, absint($_GET['news_page'] ?? 1));
    $query = garsu_bukete_news_query(['paged' => $page]);
    ob_start();
    ?>
    <?php if (!$query->posts) : ?>
        <p><?php echo esc_html(garsu_bukete_text('Rakstu vēl nav.', 'No articles yet.', 'Статей пока нет.')); ?></p>
    <?php else : ?>
        <div class="gb-news-grid">
            <?php foreach ($query->posts as $post) : ?>
                <article class="gb-news-card">
                    <?php if (has_post_thumbnail($post)) : ?>
                        <a class="gb-news-card-image" href="<?php echo esc_url(get_permalink($post)); ?>" tabindex="-1" aria-hidden="true"><?php echo get_the_post_thumbnail($post, 'large', ['loading' => 'lazy', 'alt' => '']); ?></a>
                    <?php endif; ?>
                    <div class="gb-news-card-content">
                        <h2><a href="<?php echo esc_url(get_permalink($post)); ?>"><?php echo esc_html(get_the_title($post)); ?></a></h2>
                        <p><?php echo esc_html(get_the_excerpt($post)); ?></p>
                        <a class="gb-news-read" href="<?php echo esc_url(get_permalink($post)); ?>" aria-label="<?php echo esc_attr(get_the_title($post)); ?>"><?php echo esc_html(garsu_bukete_text('Lasīt ceļvedi', 'Read the guide', 'Читать статью')); ?> <span aria-hidden="true">→</span></a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
        <?php if ($query->max_num_pages > 1) : ?>
            <nav class="gb-news-pagination" aria-label="<?php echo esc_attr(garsu_bukete_text('Rakstu lapas', 'Article pages', 'Страницы статей')); ?>">
                <?php
                $placeholder = 987654321;
                echo wp_kses_post(paginate_links([
                    'base' => str_replace((string) $placeholder, '%#%', esc_url_raw(add_query_arg('news_page', $placeholder, garsu_bukete_news_url()))),
                    'format' => '',
                    'current' => $page,
                    'total' => $query->max_num_pages,
                ]));
                ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
    <?php
    return ob_get_clean();
}

function garsu_bukete_news_slider(): string {
    if (!WP_Block_Type_Registry::get_instance()->is_registered('wpbb/swiper')) {
        return garsu_bukete_news_archive();
    }
    $query = garsu_bukete_news_query();
    if (!$query->posts) {
        return '';
    }
    $slides = [];
    foreach ($query->posts as $post) {
        $slides[] = [
            'type' => 'card',
            'image' => get_the_post_thumbnail_url($post, 'large') ?: '',
            'title' => get_the_title($post),
            'text' => esc_html(get_the_excerpt($post)),
            'buttonText' => garsu_bukete_text('Lasīt ceļvedi', 'Read the guide', 'Читать статью'),
            'buttonUrl' => get_permalink($post),
        ];
    }
    return render_block([
        'blockName' => 'wpbb/swiper',
        'attrs' => [
            'demoStyle' => 'cards',
            'slidesPerView' => 3,
            'slidesTablet' => 2,
            'slidesMobile' => 1,
            'spaceBetween' => 18,
            'autoplay' => false,
            'slides' => $slides,
        ],
        'innerBlocks' => [],
        'innerHTML' => '',
        'innerContent' => [],
    ]);
}

function garsu_bukete_news_swiper_block(?string $language = null): string {
    return serialize_block([
        'blockName' => 'wpbb/swiper',
        'attrs' => [
            'slideSource' => 'posts',
            'postCount' => 6,
            'postButtonText' => garsu_bukete_text('Lasīt ceļvedi', 'Read the guide', 'Читать статью', '', $language),
            'slidesPerView' => 3,
            'slidesTablet' => 2,
            'slidesMobile' => 1,
            'spaceBetween' => 18,
        ],
        'innerBlocks' => [],
        'innerContent' => [],
    ]);
}

function garsu_bukete_news_next_block(string $language): string {
    $label = garsu_bukete_text('Ielādēt vairāk', 'Load more', 'Загрузить ещё', '', $language);
    return '<!-- wp:query-pagination-next ' . serialize_block_attributes(['label' => $label]) . ' /-->';
}

function garsu_bukete_news_query_blocks(string $language): string {
    $read = garsu_bukete_text('Lasīt ceļvedi', 'Read the guide', 'Читать статью', '', $language);
    $empty = garsu_bukete_text('Rakstu vēl nav.', 'No articles yet.', 'Статей пока нет.', '', $language);
    ob_start();
    ?>
<!-- wp:query {"queryId":1,"query":{"perPage":6,"pages":0,"offset":0,"postType":"post","order":"desc","orderBy":"date","inherit":false},"className":"gb-news-query"} -->
<div class="wp-block-query gb-news-query">
<!-- wp:post-template {"className":"gb-news-grid","layout":{"type":"grid","columnCount":3}} -->
<!-- wp:group {"tagName":"article","className":"gb-news-card","layout":{"type":"default"}} -->
<article class="wp-block-group gb-news-card">
<!-- wp:post-featured-image {"isLink":true,"sizeSlug":"large","className":"gb-news-card-image"} /-->
<!-- wp:group {"className":"gb-news-card-content","layout":{"type":"default"}} -->
<div class="wp-block-group gb-news-card-content">
<!-- wp:post-title {"isLink":true} /-->
<!-- wp:post-excerpt /-->
<!-- wp:read-more <?php echo serialize_block_attributes(['content' => $read . ' →', 'className' => 'gb-news-read']); ?> /-->
</div>
<!-- /wp:group -->
</article>
<!-- /wp:group -->
<!-- /wp:post-template -->

<!-- wp:query-pagination {"className":"gb-news-pagination","layout":{"type":"flex","justifyContent":"center"}} -->
<!-- wp:query-pagination-previous /-->
<!-- wp:query-pagination-numbers /-->
<?php echo garsu_bukete_news_next_block($language); ?>
<!-- /wp:query-pagination -->

<!-- wp:query-no-results -->
<!-- wp:paragraph -->
<p><?php echo esc_html($empty); ?></p>
<!-- /wp:paragraph -->
<!-- /wp:query-no-results -->
</div>
<!-- /wp:query -->
    <?php
    return trim(ob_get_clean());
}

function garsu_bukete_home_news_blocks(?string $language = null): string {
    $url = garsu_bukete_news_url($language);
    if (!$url) {
        return '';
    }
    $heading = garsu_bukete_text('Preču ceļveži', 'Product guides', 'Гиды по продуктам', '', $language);
    $label = garsu_bukete_text('Visi jaunumi', 'All news', 'Все новости', '', $language);
    ob_start();
    ?>
<!-- wp:group {"tagName":"section","className":"gb-wrap gb-home-news","layout":{"type":"default"}} -->
<section class="wp-block-group gb-wrap gb-home-news">
<!-- wp:heading -->
<h2 class="wp-block-heading"><?php echo garsu_bukete_two_tone_heading($heading); ?></h2>
<!-- /wp:heading -->
<?php echo garsu_bukete_news_swiper_block($language); ?>
<!-- wp:buttons {"className":"gb-news-all","layout":{"type":"flex","justifyContent":"center"}} -->
<div class="wp-block-buttons gb-news-all"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url($url); ?>"><?php echo esc_html($label); ?></a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons -->
</section>
<!-- /wp:group -->
    <?php
    return trim(ob_get_clean());
}

function garsu_bukete_guide_buttons(string $language): string {
    $shop = garsu_bukete_wc_page_url('shop', $language);
    $archive = garsu_bukete_news_url($language);
    $buttons = [
        [$shop, garsu_bukete_text('Skatīt sortimentu', 'Browse products', 'Смотреть ассортимент', '', $language)],
        [$archive, garsu_bukete_text('Visi jaunumi', 'All news', 'Все новости', '', $language)],
    ];
    ob_start();
    ?>
<!-- wp:buttons {"className":"gb-guide-links"} -->
<div class="wp-block-buttons gb-guide-links">
<?php foreach ($buttons as [$url, $label]) : ?>
<!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url($url); ?>"><?php echo esc_html($label); ?></a></div>
<!-- /wp:button -->
<?php endforeach; ?>
</div>
<!-- /wp:buttons -->
    <?php
    return trim(ob_get_clean());
}

function garsu_bukete_guide_share_block(string $language): string {
    return garsu_bukete_share_block(
        garsu_bukete_text('Dalīties ar rakstu', 'Share this article', 'Поделиться статьёй', '', $language),
        'gb-guide-share'
    );
}

add_action('init', static function (): void {
    add_shortcode('garsu_bukete_news_archive', 'garsu_bukete_news_archive');
    add_shortcode('garsu_bukete_news_slider', 'garsu_bukete_news_slider');
});

add_filter('nav_menu_link_attributes', static function (array $attributes, WP_Post $item, object $args): array {
    if (($args->theme_location ?? '') === 'primary_actions' && in_array('gb-contact-menu-item', (array) $item->classes, true)) {
        $attributes['class'] = trim(($attributes['class'] ?? '') . ' gb-nav-contact');
    }
    return $attributes;
}, 10, 3);
