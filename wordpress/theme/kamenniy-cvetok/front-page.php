<?php
/**
 * Промостраница «Новый год 2027». Блоки — template-parts/sections/*.php.
 */
defined('ABSPATH') || exit;
get_header();
?>
<main>
<?php
foreach (['hero', 'rooms', 'mood', 'tariffs', 'program', 'banquet', 'jan1', 'active', 'terms', 'early', 'afisha', 'final'] as $kc_section) {
	get_template_part('template-parts/sections/' . $kc_section);
}
?>
</main>
<?php
get_template_part('template-parts/modals');
get_footer();
