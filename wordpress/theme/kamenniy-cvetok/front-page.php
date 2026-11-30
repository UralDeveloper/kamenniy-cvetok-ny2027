<?php
/**
 * Главная. Если на главной — страница из блоков «Каменный цветок» (Страницы → Новый год 2027),
 * выводим её как лендинг; если главная — лента записей, показываем набор блоков по умолчанию.
 */
defined('ABSPATH') || exit;

if (is_singular() && !kc_is_landing()) { // статическая главная без наших блоков — как обычная страница
	get_template_part('page');
	return;
}
get_header();
?>
<main class="kc-landing">
<?php
if (is_singular()) {
	while (have_posts()) { the_post(); the_content(); }
} else {
	echo do_blocks(kc_default_page_content()); // phpcs:ignore WordPress.Security.EscapeOutput
}
?>
</main>
<?php
get_template_part('template-parts/modals');
get_footer();
