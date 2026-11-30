<?php
/**
 * Template Name: Источники фото
 * Список авторов и лицензий временных фото (assets/img/stock/CREDITS.json).
 */
defined('ABSPATH') || exit;
get_header();
$list = json_decode((string) file_get_contents(KC_DIR . '/assets/img/stock/CREDITS.json'), true) ?: [];
?>
<main class="page-main">
  <div class="wrap">
    <?php while (have_posts()) : the_post(); ?>
    <h1 class="h2"><?php the_title(); ?></h1>
    <div class="entry">
      <?php the_content(); ?>
      <div class="credits-wrap">
      <table>
        <thead><tr><th></th><th>Фото</th><th>Автор</th><th>Лицензия</th></tr></thead>
        <tbody>
        <?php foreach ($list as $c) :
          $file = basename($c['file'] ?? '');
          if (!$file || !file_exists(KC_DIR . '/assets/img/stock/' . $file)) continue; // только фото, которые есть в теме
        ?>
          <tr>
            <td><img src="<?php echo esc_url(KC_URI . '/assets/img/stock/' . $file); ?>" alt="" loading="lazy"></td>
            <td><a href="<?php echo esc_url($c['source'] ?? ''); ?>" target="_blank" rel="noopener"><?php echo esc_html($c['title'] ?? $file); ?></a></td>
            <td><?php echo esc_html($c['author'] ?? ''); ?></td>
            <td><?php echo esc_html($c['license'] ?? ''); ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      </div>
    </div>
    <?php endwhile; ?>
  </div>
</main>
<?php get_footer();
