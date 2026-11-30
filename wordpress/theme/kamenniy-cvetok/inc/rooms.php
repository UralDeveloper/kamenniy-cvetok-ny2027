<?php
/**
 * Номера: тип записей kc_room. Порядок в карусели — поле «Порядок» (атрибуты записи).
 */
defined('ABSPATH') || exit;

const KC_ROOM_META = [
	// ключ => [подпись, тип, подсказка]
	'card_title' => ['Название в карточке', 'text', 'Короче полного, если нужно. Пусто — как заголовок.'],
	'type'       => ['Тип номера', 'text', 'Например: Однокомнатный номер'],
	'tl_id'      => ['ID категории в TravelLine', 'text', 'Нужен для кнопки «Выбрать номер».'],
	'guests'     => ['Гостей, до', 'number', ''],
	'area'       => ['Площадь, м²', 'text', ''],
	'rooms'      => ['Комнат', 'number', ''],
	'short'      => ['Коротко (в карточке)', 'textarea', 'Одно предложение.'],
	'lead'       => ['Описание (в окне номера)', 'textarea', ''],
	'tags'       => ['Главное (галочки)', 'textarea', 'Каждый пункт с новой строки.'],
	'specs'      => ['Параметры', 'textarea', 'Каждый с новой строки в формате «Заголовок: текст». Например: Кухня: Варочная панель, чайник, посуда.'],
	'note'       => ['Внутренняя пометка', 'textarea', 'На сайте не выводится — для себя.'],
];

add_action('init', function () {
	register_post_type('kc_room', [
		'labels' => [
			'name' => 'Номера', 'singular_name' => 'Номер', 'add_new' => 'Добавить номер', 'add_new_item' => 'Новый номер',
			'edit_item' => 'Редактировать номер', 'all_items' => 'Все номера', 'menu_name' => 'Номера',
			'search_items' => 'Найти номер', 'not_found' => 'Номеров нет',
		],
		'public'        => false,
		'show_ui'       => true,
		'menu_position' => 21,
		'menu_icon'     => 'dashicons-admin-home',
		'supports'      => ['title', 'page-attributes'],
		'hierarchical'  => false,
	]);
});

/* ---------- Поля ---------- */
add_action('add_meta_boxes_kc_room', function () {
	add_meta_box('kc_room_gallery', 'Фото номера', 'kc_room_gallery_box', 'kc_room', 'normal', 'high');
	add_meta_box('kc_room_fields', 'Параметры номера', 'kc_room_fields_box', 'kc_room', 'normal', 'default');
});

function kc_room_fields_box(WP_Post $p): void {
	wp_nonce_field('kc_room_save', 'kc_room_nonce');
	echo '<table class="form-table" role="presentation"><tbody>';
	foreach (KC_ROOM_META as $k => [$label, $type, $hint]) {
		$v = get_post_meta($p->ID, 'kc_' . $k, true);
		echo '<tr><th scope="row"><label for="kc_' . esc_attr($k) . '">' . esc_html($label) . '</label></th><td>';
		if ($type === 'textarea') {
			printf('<textarea class="large-text" rows="%d" id="kc_%s" name="kc_room[%s]">%s</textarea>', $k === 'specs' ? 8 : 3, esc_attr($k), esc_attr($k), esc_textarea($v));
		} else {
			printf('<input class="%s" type="%s" id="kc_%s" name="kc_room[%s]" value="%s">', $type === 'number' ? 'small-text' : 'regular-text', $type, esc_attr($k), esc_attr($k), esc_attr($v));
		}
		if ($hint) echo '<p class="description">' . esc_html($hint) . '</p>';
		echo '</td></tr>';
	}
	echo '</tbody></table>';
}

function kc_room_gallery_box(WP_Post $p): void {
	$ids = array_filter(array_map('intval', explode(',', (string) get_post_meta($p->ID, 'kc_gallery', true))));
	$cover = (int) get_post_meta($p->ID, 'kc_cover', true);
	echo '<div class="kc-gal" data-cover="' . esc_attr($cover) . '">';
	echo '<input type="hidden" name="kc_gallery" value="' . esc_attr(implode(',', $ids)) . '">';
	echo '<input type="hidden" name="kc_cover" value="' . esc_attr($cover) . '">';
	echo '<ul class="kc-gal__list">';
	foreach ($ids as $id) {
		$src = wp_get_attachment_image_url($id, 'thumbnail');
		if (!$src) continue;
		printf('<li data-id="%d" class="%s"><img src="%s" alt=""><button type="button" class="kc-gal__cover" title="Сделать обложкой">★</button><button type="button" class="kc-gal__del" title="Убрать из галереи">×</button></li>',
			$id, $id === $cover ? 'is-cover' : '', esc_url($src));
	}
	echo '</ul>';
	echo '<p><button type="button" class="button kc-gal__add">Добавить фото</button> <span class="description">Перетаскивайте, чтобы поменять порядок. ★ — обложка карточки (с неё открывается окно номера).</span></p>';
	echo '</div>';
}

add_action('admin_enqueue_scripts', function ($hook) {
	$s = get_current_screen();
	if (!$s || $s->post_type !== 'kc_room' || !in_array($hook, ['post.php', 'post-new.php'], true)) return;
	wp_enqueue_media();
	wp_enqueue_script('kc-admin-rooms', KC_URI . '/assets/js/admin-rooms.js', ['jquery', 'jquery-ui-sortable'], filemtime(KC_DIR . '/assets/js/admin-rooms.js'), true);
	wp_add_inline_style('wp-admin', '
		.kc-gal__list{display:flex;flex-wrap:wrap;gap:8px;margin:0}
		.kc-gal__list li{position:relative;width:110px;height:80px;margin:0;cursor:move;border:2px solid transparent;border-radius:4px;overflow:hidden}
		.kc-gal__list li.is-cover{border-color:#d4a24c}
		.kc-gal__list img{width:100%;height:100%;object-fit:cover;display:block}
		.kc-gal__list button{position:absolute;top:3px;width:22px;height:22px;border:0;border-radius:50%;background:rgba(0,0,0,.6);color:#fff;cursor:pointer;line-height:22px;padding:0}
		.kc-gal__cover{left:3px}.kc-gal__del{right:3px}
		.kc-gal__list li.is-cover .kc-gal__cover{background:#d4a24c}
	');
});

add_action('save_post_kc_room', function ($id) {
	if (!isset($_POST['kc_room_nonce']) || !wp_verify_nonce($_POST['kc_room_nonce'], 'kc_room_save')) return;
	if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
	if (!current_user_can('edit_post', $id)) return;
	$in = (array) ($_POST['kc_room'] ?? []);
	foreach (KC_ROOM_META as $k => [, $type]) {
		$v = wp_unslash($in[$k] ?? '');
		$v = match ($type) {
			'number'   => $v === '' ? '' : (string) absint($v),
			'textarea' => wp_kses_post($v),
			default    => wp_kses_post($v),
		};
		update_post_meta($id, 'kc_' . $k, $v);
	}
	$gal = implode(',', array_filter(array_map('absint', explode(',', (string) ($_POST['kc_gallery'] ?? '')))));
	update_post_meta($id, 'kc_gallery', $gal);
	update_post_meta($id, 'kc_cover', absint($_POST['kc_cover'] ?? 0));
});

/* ---------- Колонки в списке ---------- */
add_filter('manage_kc_room_posts_columns', function ($c) {
	return ['cb' => $c['cb'], 'kc_thumb' => '', 'title' => $c['title'], 'kc_info' => 'Гостей · м² · фото', 'kc_tl' => 'TravelLine', 'menu_order' => 'Порядок'];
});
add_action('manage_kc_room_posts_custom_column', function ($col, $id) {
	$r = kc_room_data(get_post($id));
	if ($col === 'kc_thumb' && $r['photos']) echo '<img src="' . esc_url($r['photos'][$r['cover']]['s']) . '" width="72" height="48" style="object-fit:cover;border-radius:4px" alt="">';
	if ($col === 'kc_info') echo esc_html("до {$r['guests']} · {$r['area']} м² · " . count($r['photos']) . ' фото');
	if ($col === 'kc_tl') echo esc_html($r['tl_id']);
	if ($col === 'menu_order') echo (int) get_post_field('menu_order', $id);
}, 10, 2);
add_action('pre_get_posts', function ($q) {
	if (is_admin() && $q->is_main_query() && $q->get('post_type') === 'kc_room' && !$q->get('orderby')) {
		$q->set('orderby', 'menu_order'); $q->set('order', 'ASC');
	}
});

/* ---------- Данные для шаблонов ---------- */
function kc_room_data(WP_Post $p): array {
	$m = fn($k) => (string) get_post_meta($p->ID, 'kc_' . $k, true);
	$ids = array_filter(array_map('intval', explode(',', $m('gallery'))));
	$photos = [];
	$cover = 0;
	foreach ($ids as $id) {
		$full = wp_get_attachment_image_src($id, 'full');
		if (!$full) continue;
		$small = wp_get_attachment_image_src($id, 'kc-room-s') ?: $full;
		if ($id === (int) $m('cover')) $cover = count($photos);
		$photos[] = ['src' => $full[0], 's' => $small[0]];
	}
	$rooms = (int) $m('rooms');
	$specs = [];
	foreach (preg_split('/\R/u', $m('specs')) as $line) {
		$line = trim($line);
		if ($line === '') continue;
		$pos = mb_strpos($line, ':');
		$specs[] = $pos === false ? ['', $line] : [trim(mb_substr($line, 0, $pos)), trim(mb_substr($line, $pos + 1))];
	}
	return [
		'id'        => $p->ID,
		'slug'      => $p->post_name ?: 'room-' . $p->ID,
		'name'      => get_the_title($p),
		'raw'       => $p->post_title,
		'cardTitle' => $m('card_title') ?: get_the_title($p),
		'type'      => $m('type'),
		'tl_id'     => $m('tl_id'),
		'guests'    => (int) $m('guests'),
		'area'      => $m('area'),
		'rooms'     => $rooms,
		'roomsWord' => kc_plural($rooms, 'комната', 'комнаты', 'комнат'),
		'short'     => $m('short'),
		'lead'      => $m('lead'),
		'tags'      => array_values(array_filter(array_map('trim', preg_split('/\R/u', $m('tags'))))),
		'specs'     => $specs,
		'photos'    => $photos,
		'cover'     => $cover,
	];
}

function kc_get_rooms(): array {
	static $cache = null;
	if ($cache !== null) return $cache;
	$posts = get_posts(['post_type' => 'kc_room', 'post_status' => 'publish', 'numberposts' => -1, 'orderby' => ['menu_order' => 'ASC', 'ID' => 'ASC']]);
	return $cache = array_map('kc_room_data', $posts);
}

function kc_room_tl_id(string $slug): string {
	foreach (kc_get_rooms() as $r) if ($r['slug'] === $slug) return $r['tl_id'];
	return '';
}

/** Данные для окна номера в JS. */
function kc_rooms_for_js(): array {
	$out = [];
	foreach (kc_get_rooms() as $r) {
		$out[$r['slug']] = [
			'name' => $r['name'], 'type' => $r['type'], 'guests' => $r['guests'], 'area' => $r['area'],
			'rooms' => $r['rooms'], 'roomsWord' => $r['roomsWord'], 'lead' => wp_kses_post($r['lead']),
			'tags' => array_map('wp_strip_all_tags', $r['tags']),
			'specs' => array_map(fn($s) => [wp_kses_post($s[0]), wp_kses_post($s[1])], $r['specs']),
			'photos' => $r['photos'], 'cover' => $r['cover'],
		];
	}
	return $out;
}
