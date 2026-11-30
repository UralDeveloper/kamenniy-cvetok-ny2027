<?php
/**
 * Первичное наполнение сайта: номера с фото, афиша, страницы, меню, настройки.
 * Запуск (делает setup.sh): docker compose run --rm cli wp eval-file /import/import.php
 * Повторный запуск безопасен: существующие номера, дни и страницы не дублируются.
 */
if (!defined('ABSPATH')) exit(1);

require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

$dir = '/import';
$log = fn($m) => WP_CLI::log($m);

/* ---------- Общие настройки ---------- */
update_option('timezone_string', 'Asia/Yekaterinburg');
update_option('date_format', 'j F Y');
update_option('time_format', 'H:i');
update_option('default_comment_status', 'closed');
update_option('default_ping_status', 'closed');
update_option('blogdescription', 'Новогодний тур 31.12.2026–02.01.2027 у Завьялихи');
update_option('thumbnail_size_w', 200);
update_option('thumbnail_size_h', 140);
global $wp_rewrite;
$wp_rewrite->set_permalink_structure('/%postname%/');

/* ---------- Номера ---------- */
$rooms = json_decode(file_get_contents("$dir/rooms.json"), true);
foreach ($rooms as $r) {
	$existing = get_posts(['post_type' => 'kc_room', 'name' => $r['slug'], 'post_status' => 'any', 'numberposts' => 1]);
	if ($existing && get_post_meta($existing[0]->ID, 'kc_gallery', true)) {
		$log("Номер «{$r['title']}» уже есть — пропускаю");
		continue;
	}
	$id = $existing ? $existing[0]->ID : wp_insert_post([
		'post_type'   => 'kc_room',
		'post_status' => 'publish',
		'post_title'  => $r['title'],
		'post_name'   => $r['slug'],
		'menu_order'  => $r['order'],
	]);
	$meta = [
		'card_title' => $r['card_title'], 'type' => $r['type'], 'tl_id' => $r['tl_id'], 'guests' => (string) $r['guests'],
		'area' => $r['area'], 'rooms' => (string) $r['rooms'], 'short' => $r['short'], 'lead' => $r['lead'],
		'tags' => implode("\n", $r['tags']), 'specs' => implode("\n", $r['specs']), 'note' => $r['note'],
	];
	foreach ($meta as $k => $v) update_post_meta($id, 'kc_' . $k, $v);

	$ids = [];
	$cover = 0;
	for ($k = 1; $k <= $r['photos']; $k++) {
		$file = sprintf('/import-rooms/%s/%02d.webp', $r['slug'], $k);
		if (!file_exists($file)) { WP_CLI::warning("нет файла $file"); continue; }
		$tmp = wp_tempnam(basename($file));
		copy($file, $tmp);
		$att = media_handle_sideload(['name' => $r['slug'] . '-' . sprintf('%02d', $k) . '.webp', 'tmp_name' => $tmp], $id, $r['title'] . ', фото ' . $k);
		if (is_wp_error($att)) { WP_CLI::warning($att->get_error_message()); @unlink($tmp); continue; }
		update_post_meta($att, '_wp_attachment_image_alt', $r['title'] . ', фото ' . $k);
		$ids[] = $att;
		if ($k === (int) $r['cover']) $cover = $att;
	}
	update_post_meta($id, 'kc_gallery', implode(',', $ids));
	update_post_meta($id, 'kc_cover', $cover ?: ($ids[0] ?? 0));
	$log(sprintf('Номер «%s»: %d фото', $r['title'], count($ids)));
}

/* ---------- Афиша ---------- */
if (!get_posts(['post_type' => 'kc_day', 'post_status' => 'any', 'numberposts' => 1])) {
	foreach (json_decode(file_get_contents("$dir/afisha.json"), true) as $d) {
		$lines = array_map(fn($e) => implode(' | ', array_filter([$e['t'], $e['title'], $e['desc'], ($e['only'] ?? '') === 'banquet' ? 'банкет' : ''])), $d['events']);
		$id = wp_insert_post([
			'post_type'   => 'kc_day',
			'post_status' => 'publish',
			'post_title'  => wp_date('j F Y, l', strtotime($d['d'] . ' 12:00')),
			'post_name'   => $d['d'],
		]);
		update_post_meta($id, 'kc_date', $d['d']);
		update_post_meta($id, 'kc_daytype', $d['type']);
		update_post_meta($id, 'kc_stop', !empty($d['stop']) ? '1' : '');
		update_post_meta($id, 'kc_events', implode("\n", $lines));
	}
	$log('Афиша: добавлены дни');
}

/* ---------- Картинки разделов → Медиатека (чтобы менять их в редакторе страницы) ---------- */
$n = kcn_import_media();
if ($n) $log("Медиатека: загружено картинок темы — $n");

/* ---------- Страницы ---------- */
kses_remove_filters(); // разметка блоков — как есть (импорт запускает администратор)
function kc_import_page(string $slug, string $title, string $content = '', string $template = ''): int {
	$p = get_page_by_path($slug);
	if ($p) return $p->ID;
	$id = wp_insert_post(['post_type' => 'page', 'post_status' => 'publish', 'post_name' => $slug, 'post_title' => $title, 'post_content' => wp_slash($content)]);
	if ($template) update_post_meta($id, '_wp_page_template', $template);
	return $id;
}
$front = kc_import_page('new-year', 'Новый год 2027', kc_default_page_content());
$content = (string) get_post_field('post_content', $front);
if (trim($content) === '') {
	// Страница из прошлой версии темы — пустая: заполняем разделами по умолчанию
	wp_update_post(['ID' => $front, 'post_content' => wp_slash(kc_default_page_content())]);
	$log('Главная: добавлены разделы страницы');
} elseif (str_contains($content, '<!-- wp:kc/') && !str_contains($content, 'kc-sec')) {
	// Страница на блоках прошлой версии (kc/hero, kc/rooms…) → стандартные блоки Gutenberg с теми же текстами
	foreach (parse_blocks($content) as $b) {
		foreach (['menu_title' => 'menu_title', 'menu_text' => 'menu_text', 'menu_pdf' => 'menu_pdf', 'rooms_tour' => 'rooms_tour', 'bq_date' => 'menu_eyebrow'] as $from => $to) {
			if (isset($b['attrs'][$from]) && get_theme_mod('kc_' . $to, null) === null) set_theme_mod('kc_' . $to, $b['attrs'][$from]);
		}
	}
	update_post_meta($front, '_kc_blocks_v1', wp_slash($content)); // копия на всякий случай
	wp_update_post(['ID' => $front, 'post_content' => wp_slash(kc_native_convert($content))]);
	$log('Главная: блоки прошлой версии переведены на стандартные блоки Gutenberg');
}
// Форма поиска TravelLine под первым экраном — на странице, собранной до её появления (один раз)
if (kc_native_add_search($front)) $log('Главная: добавлен раздел «Поиск номеров (TravelLine)»');
// Страница модуля бронирования: сюда ведёт форма поиска TravelLine («Найти номер» → /booking/?date=…)
kc_import_page('booking', 'Бронирование', '<!-- wp:kc/tl-form {"mode":"booking"} /-->');
kc_import_page('credits', 'Источники фото',
	'<!-- wp:paragraph --><p>Фото номеров и логотип — отеля «Каменный цветок». Часть остальных кадров — временные фото с Wikimedia Commons под свободными лицензиями (CC BY / CC BY-SA); ниже — авторы и лицензии.</p><!-- /wp:paragraph -->',
	'page-credits.php');
update_option('show_on_front', 'page');
update_option('page_on_front', $front);

// Стандартные «Привет, мир!» и «Пример страницы» свежей установки
foreach ([get_page_by_path('hello-world', OBJECT, 'post'), get_page_by_path('sample-page')] as $p) {
	if ($p && strtotime($p->post_modified_gmt) - strtotime($p->post_date_gmt) < 5) wp_delete_post($p->ID, true);
}

/* ---------- Меню в шапке ---------- */
$menu_name = 'Разделы страницы';
$menu = wp_get_nav_menu_object($menu_name);
if (!$menu) {
	$menu_id = wp_create_nav_menu($menu_name);
	foreach (kc_default_menu() as $i => [$t, $anchor]) {
		wp_update_nav_menu_item($menu_id, 0, [
			'menu-item-title' => $t, 'menu-item-url' => '#' . $anchor, 'menu-item-status' => 'publish',
			'menu-item-type' => 'custom', 'menu-item-position' => $i + 1,
		]);
	}
	$loc = get_theme_mod('nav_menu_locations', []);
	$loc['primary'] = $menu_id;
	set_theme_mod('nav_menu_locations', $loc);
	$log('Меню «Разделы страницы» создано');
}

flush_rewrite_rules(false);
WP_CLI::success('Наполнение завершено');
