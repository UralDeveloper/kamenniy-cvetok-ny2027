<?php
/**
 * Афиша: тип записей kc_day — один день календаря, события строками.
 */
defined('ABSPATH') || exit;

add_action('init', function () {
	register_post_type('kc_day', [
		'labels' => [
			'name' => 'Афиша', 'singular_name' => 'День афиши', 'add_new' => 'Добавить день', 'add_new_item' => 'Новый день афиши',
			'edit_item' => 'Редактировать день', 'all_items' => 'Все дни', 'menu_name' => 'Афиша', 'not_found' => 'Дней нет',
		],
		'public'        => false,
		'show_ui'       => true,
		'menu_position' => 22,
		'menu_icon'     => 'dashicons-calendar-alt',
		'supports'      => false,
	]);
});

add_action('add_meta_boxes_kc_day', function () {
	add_meta_box('kc_day_fields', 'День афиши', 'kc_day_box', 'kc_day', 'normal', 'high');
});

function kc_day_box(WP_Post $p): void {
	wp_nonce_field('kc_day_save', 'kc_day_nonce');
	$date = get_post_meta($p->ID, 'kc_date', true);
	$type = get_post_meta($p->ID, 'kc_daytype', true) ?: 'tour';
	$stop = get_post_meta($p->ID, 'kc_stop', true);
	$ev   = get_post_meta($p->ID, 'kc_events', true);
	?>
	<table class="form-table" role="presentation"><tbody>
		<tr><th><label for="kc_date">Дата</label></th><td><input type="date" id="kc_date" name="kc_date" value="<?php echo esc_attr($date); ?>" required></td></tr>
		<tr><th>Тип дня</th><td>
			<label><input type="radio" name="kc_daytype" value="tour" <?php checked($type, 'tour'); ?>> Новогодний тур</label><br>
			<label><input type="radio" name="kc_daytype" value="base" <?php checked($type, 'base'); ?>> Продление по основному тарифу</label>
		</td></tr>
		<tr><th>Ограничение</th><td><label><input type="checkbox" name="kc_stop" value="1" <?php checked($stop, '1'); ?>> Заезд и выезд в этот день невозможны</label></td></tr>
		<tr><th><label for="kc_events">События</label></th><td>
			<textarea class="large-text code" rows="8" id="kc_events" name="kc_events"><?php echo esc_textarea($ev); ?></textarea>
			<p class="description">Каждое событие с новой строки: <code>Время | Название | Описание</code>.<br>
			Если событие только для тарифа с банкетом — добавьте в конце <code>| банкет</code>.<br>
			Пример: <code>Вечер | Новогодний банкет | Праздничный ужин и шоу-программа | банкет</code></p>
		</td></tr>
	</tbody></table>
	<?php
}

add_action('save_post_kc_day', function ($id, $post) {
	if (!isset($_POST['kc_day_nonce']) || !wp_verify_nonce($_POST['kc_day_nonce'], 'kc_day_save')) return;
	if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
	if (!current_user_can('edit_post', $id)) return;
	$date = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_POST['kc_date'] ?? '') ? $_POST['kc_date'] : '';
	update_post_meta($id, 'kc_date', $date);
	update_post_meta($id, 'kc_daytype', ($_POST['kc_daytype'] ?? '') === 'base' ? 'base' : 'tour');
	update_post_meta($id, 'kc_stop', !empty($_POST['kc_stop']) ? '1' : '');
	update_post_meta($id, 'kc_events', sanitize_textarea_field(wp_unslash($_POST['kc_events'] ?? '')));
	// Заголовок записи = дата, чтобы в списке было понятно
	static $busy = false;
	if ($date && !$busy) {
		$busy = true;
		$title = wp_date('j F Y, l', strtotime($date . ' 12:00'));
		if ($post->post_title !== $title) wp_update_post(['ID' => $id, 'post_title' => $title, 'post_name' => $date]);
		$busy = false;
	}
}, 10, 2);

add_filter('manage_kc_day_posts_columns', function ($c) {
	return ['cb' => $c['cb'], 'title' => 'День', 'kc_type' => 'Тип', 'kc_events' => 'События'];
});
add_action('manage_kc_day_posts_custom_column', function ($col, $id) {
	if ($col === 'kc_type') echo get_post_meta($id, 'kc_daytype', true) === 'base' ? 'Основной тариф' : '<b>Новогодний тур</b>' . (get_post_meta($id, 'kc_stop', true) ? ' · без заезда/выезда' : '');
	if ($col === 'kc_events') echo (int) count(kc_parse_events((string) get_post_meta($id, 'kc_events', true)));
}, 10, 2);
add_action('pre_get_posts', function ($q) {
	if (is_admin() && $q->is_main_query() && $q->get('post_type') === 'kc_day' && !$q->get('orderby')) {
		$q->set('meta_key', 'kc_date'); $q->set('orderby', 'meta_value'); $q->set('order', 'ASC');
	}
});

function kc_parse_events(string $raw): array {
	$out = [];
	foreach (preg_split('/\R/u', $raw) as $line) {
		$line = trim($line);
		if ($line === '') continue;
		$p = kc_split($line);
		$out[] = [
			't'     => $p[0] ?? '',
			'title' => $p[1] ?? '',
			'desc'  => $p[2] ?? '',
			'only'  => isset($p[3]) && mb_strtolower($p[3]) === 'банкет' ? 'banquet' : '',
		];
	}
	return $out;
}

/** Дни афиши по дате — для JS. */
function kc_afisha_for_js(): array {
	$posts = get_posts(['post_type' => 'kc_day', 'post_status' => 'publish', 'numberposts' => -1, 'meta_key' => 'kc_date', 'orderby' => 'meta_value', 'order' => 'ASC']);
	$out = [];
	foreach ($posts as $p) {
		$d = get_post_meta($p->ID, 'kc_date', true);
		if (!$d) continue;
		$out[] = [
			'd'      => $d,
			'type'   => get_post_meta($p->ID, 'kc_daytype', true) === 'base' ? 'base' : 'tour',
			'stop'   => (bool) get_post_meta($p->ID, 'kc_stop', true),
			'events' => kc_parse_events((string) get_post_meta($p->ID, 'kc_events', true)),
		];
	}
	return $out;
}
