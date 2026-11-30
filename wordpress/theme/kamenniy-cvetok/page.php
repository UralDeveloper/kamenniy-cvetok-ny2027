<?php
/**
 * Страница. Собранная из блоков «Каменный цветок» — выводится как лендинг (шапка, разделы, окна);
 * обычная (источники фото, политика и т.п.) — заголовок и текст.
 */
defined('ABSPATH') || exit;
get_header();

if (kc_is_landing()) : ?>
<main class="kc-landing">
  <?php while (have_posts()) { the_post(); the_content(); } ?>
</main>
<?php
	get_template_part('template-parts/modals');
else : ?>
<main class="page-main">
  <div class="wrap">
    <?php while (have_posts()) : the_post(); ?>
    <h1 class="h2"><?php the_title(); ?></h1>
    <div class="entry"><?php the_content(); ?></div>
    <?php endwhile; ?>
  </div>
</main>
<?php endif;
get_footer();
