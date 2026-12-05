<?php
get_header();
while (have_posts()) {
    the_post();
    if (is_page() && !garsu_bukete_is_legacy_home(get_post_field('post_content', get_the_ID()))) {
        the_content();
    } else {
        echo garsu_bukete_home();
    }
}
get_footer();
