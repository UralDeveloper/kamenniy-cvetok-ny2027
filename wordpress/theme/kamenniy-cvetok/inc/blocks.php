<?php
/**
 * Блоки страницы для редактора WordPress (Страницы → Изменить).
 * Каждый раздел kc_fields() с ключом 'block' — отдельный блок «kc/<раздел>»:
 * поля раздела = атрибуты блока, правятся в панели справа, превью — настоящая вёрстка темы.
 */
defined('ABSPATH') || exit;

/** Блоки: имя → раздел настроек. */
function kc_blocks(): array {
	$out = [];
	foreach (kc_fields() as $sid => $sec) {
		if (!empty($sec['block'])) $out['kc/' . $sid] = $sid;
	}
	return $out;
}

/** Атрибуты блока из полей раздела. */
function kc_block_attributes(string $sid): array {
	$attrs = [];
	foreach (kc_fields()[$sid]['fields'] as $key => $f) {
		$attrs[$key] = match ($f[0]) {
			'checkbox' => ['type' => 'boolean', 'default' => (bool) $f[2]],
			'number'   => ['type' => 'number', 'default' => (int) $f[2]],
			default    => ['type' => 'string', 'default' => (string) $f[2]],
		};
	}
	return $attrs;
}

add_filter('block_categories_all', function ($cats) {
	array_unshift($cats, ['slug' => 'kc', 'title' => 'Каменный цветок — блоки страницы', 'icon' => null]);
	return $cats;
});

add_action('init', function () {
	wp_register_script('kc-blocks', KC_URI . '/assets/js/blocks.js',
		['wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-api-fetch', 'wp-data', 'wp-editor'],
		filemtime(KC_DIR . '/assets/js/blocks.js'), true);

	$meta = [];
	foreach (kc_blocks() as $name => $sid) {
		$sec = kc_fields()[$sid];
		register_block_type($name, [
			'api_version'     => 3,
			'title'           => $sec['title'],
			'description'     => $sec['desc'] ?? '',
			'category'        => 'kc',
			'icon'            => $sec['block'],
			'attributes'      => kc_block_attributes($sid),
			'supports'        => ['html' => false, 'className' => false, 'customClassName' => false],
			'editor_script'   => 'kc-blocks',
			'render_callback' => fn($attrs) => kc_render_block($sid, (array) $attrs),
		]);
		$fields = [];
		foreach ($sec['fields'] as $key => $f) {
			$fields[] = ['key' => $key, 'type' => $f[0], 'label' => $f[1], 'help' => wp_strip_all_tags($f[3] ?? '')];
		}
		$meta[] = [
			'name' => $name, 'title' => $sec['title'], 'desc' => $sec['desc'] ?? '', 'icon' => $sec['block'],
			'attributes' => kc_block_attributes($sid), 'fields' => $fields,
		];
	}
	wp_add_inline_script('kc-blocks', 'window.KC_BLOCKS=' . wp_json_encode([
		'blocks'  => $meta,
		'imgBase' => KC_URI . '/assets/img/',
		'links'   => [
			'rooms'  => admin_url('edit.php?post_type=kc_room'),
			'afisha' => admin_url('edit.php?post_type=kc_day'),
			'site'   => admin_url('customize.php?autofocus[panel]=kc_page'),
		],
	], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . ';', 'before');
});

/** Превью в редакторе (REST-запрос рендера блока)? */
function kc_is_editor_preview(): bool {
	return defined('REST_REQUEST') && REST_REQUEST;
}

/** Вывод блока: атрибуты → шаблон раздела. */
function kc_render_block(string $sid, array $attrs): string {
	$GLOBALS['kc_block_stack'][] = $attrs;
	ob_start();
	get_template_part('template-parts/sections/' . $sid);
	$html = trim(ob_get_clean());
	array_pop($GLOBALS['kc_block_stack']);
	// значения блока доступны модальным окнам, которые выводятся после содержимого
	$GLOBALS['kc_page_vals'] = array_merge($GLOBALS['kc_page_vals'], $attrs);

	if (kc_is_editor_preview()) {
		if ($html === '') {
			$why = [
				'rooms'  => 'Нет опубликованных номеров — добавьте их в разделе «Номера».',
				'afisha' => 'Нет дней афиши — добавьте их в разделе «Афиша».',
				'early'  => 'Акция выключена: Внешний вид → Настроить → Бронирование, акция… На сайте блок не показывается.',
			];
			return '<div class="kc-ph"><b>' . esc_html(kc_fields()[$sid]['title']) . '</b><br>' . esc_html($why[$sid] ?? 'Блок пуст.') . '</div>';
		}
		static $sprite = false;
		$pre = '';
		if (!$sprite) { $sprite = true; // иконки нужны превью: в редакторе нет шапки темы со спрайтом
			ob_start(); get_template_part('template-parts/icons'); $pre = ob_get_clean();
		}
		if ($sid === 'afisha') $html .= '<div class="kc-ph kc-ph--note">Календарь заполняется днями из раздела «Афиша» — на сайте здесь появятся вкладки дней.</div>';
		return $pre . $html;
	}
	return $html;
}

/* ---------- Стили темы внутри редактора ---------- */
// Только внутрь холста редактора (iframe): снаружи стили темы испортили бы интерфейс WordPress
add_action('enqueue_block_assets', function () {
	if (!is_admin() || wp_should_load_block_editor_scripts_and_styles()) return;
	wp_enqueue_style('kc-fonts', 'https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,500;0,600;0,700;1,500;1,600&family=Golos+Text:wght@400;500;600;700&display=swap', [], null);
	wp_enqueue_style('kc-main', KC_URI . '/assets/css/main.css', [], filemtime(KC_DIR . '/assets/css/main.css'));
	wp_enqueue_style('kc-editor', KC_URI . '/assets/css/editor.css', ['kc-main'], filemtime(KC_DIR . '/assets/css/editor.css'));
});

/* ---------- Лендинг: страница собрана из наших блоков ---------- */
function kc_is_landing($post = null): bool {
	if ($post === null && !is_singular()) return is_front_page(); // главная без статической страницы — набор по умолчанию
	$post = get_post($post);
	return $post && str_contains((string) $post->post_content, '<!-- wp:kc/');
}

/** Разметка страницы по умолчанию — все блоки по порядку. */
function kc_default_page_content(): string {
	return implode("\n\n", array_map(fn($n) => '<!-- wp:' . $n . ' /-->', array_keys(kc_blocks())));
}

/* Панель справа (вне холста): поле «фото» */
add_action('enqueue_block_editor_assets', function () {
	wp_add_inline_style('wp-edit-blocks', '
		.kc-imgfield{margin-bottom:20px}
		.kc-imgfield__label{margin:0 0 8px;font-size:11px;font-weight:500;text-transform:uppercase}
		.kc-imgfield__img{display:block;width:100%;max-height:160px;object-fit:cover;border-radius:2px;margin-bottom:8px;background:#eee}
		.kc-imgfield__none{margin:0 0 8px;color:#757575;font-style:italic}
		.kc-imgfield__btns{display:flex;flex-wrap:wrap;gap:6px}
		.kc-hint{margin:0;padding:12px 14px;border-radius:4px;background:#FBF3E2;border-left:3px solid #D4A24C;font-size:13px;line-height:1.5}
		.kc-hint b{display:block;margin-bottom:4px}
	');
});
