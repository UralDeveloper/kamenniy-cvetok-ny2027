<?php
/** Обычная страница (источники фото, политика и т.п.). */
defined('ABSPATH') || exit;
get_header();
?>
<main class="page-main">
  <div class="wrap">
    <?php while (have_posts()) : the_post(); ?>
    <h1 class="h2"><?php the_title(); ?></h1>
    <div class="entry"><?php the_content(); ?></div>
    <?php endwhile; ?>
  </div>
</main>
<?php get_footer();
