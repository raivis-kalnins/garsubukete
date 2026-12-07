<?php
get_header();
$is_news_post = is_singular('post');
?>
<main class="wpbbshop-container <?php echo $is_news_post ? 'wpbbshop-page-shell gb-guide-page' : 'wpbbshop-content'; ?>">
    <?php if (function_exists('wpbbshop_seo_breadcrumbs_235')) { echo wpbbshop_seo_breadcrumbs_235(); } ?>
    <?php while (have_posts()) : the_post(); ?>
        <article <?php post_class($is_news_post ? 'wpbbshop-entry gb-guide' : 'wpbbshop-entry'); ?>>
            <?php if ($is_news_post) : ?>
                <header class="gb-guide-header">
                    <h1><?php the_title(); ?></h1>
                    <?php if (has_excerpt()) : ?><p><?php echo esc_html(get_the_excerpt()); ?></p><?php endif; ?>
                </header>
                <div class="gb-guide-body">
                    <?php if (has_post_thumbnail()) : ?>
                        <figure class="gb-guide-image"><?php the_post_thumbnail('large', ['loading' => 'eager', 'fetchpriority' => 'high']); ?></figure>
                    <?php endif; ?>
                    <div class="gb-guide-content"><?php the_content(); ?></div>
                </div>
            <?php else : ?>
                <h1><?php the_title(); ?></h1>
                <?php the_content(); ?>
            <?php endif; ?>
        </article>
    <?php endwhile; ?>
</main>
<?php get_footer(); ?>
