<?php
/**
 * Заявки с формы «Забронировать со скидкой»: REST POST /wp-json/kc/v1/lead →
 * запись kc_lead (раздел «Заявки» в админке) + письмо на адрес из настроек.
 */
defined('ABSPATH') || exit;

const KC_TARIFFS = ['banquet' => 'С банкетом, −10%', 'base' => 'Без банкета'];

add_action('init', function () {
	register_post_type('kc_lead', [
		'labels' => [
			'name' => 'Заявки', 'singular_name' => 'Заявка', 'all_items' => 'Все заявки', 'menu_name' => 'Заявки',
			'edit_item' => 'Заявка', 'not_found' => 'Заявок пока нет', 'search_items' => 'Найти заявку',
		],
		'public'        => false,
		'show_ui'       => true,
		'menu_position' => 23,
		'menu_icon'     => 'dashicons-email-alt',
		'supports'      => ['title'],
		'capability_type' => 'post',
		'capabilities'  => ['create_posts' => 'do_not_allow'],
		'map_meta_cap'  => true,
	]);
});

/* ---------- Приём заявки ---------- */
add_action('rest_api_init', function () {
	register_rest_route('kc/v1', '/lead', [
		'methods'             => 'POST',
		'permission_callback' => '__return_true',
		'callback'            => 'kc_lead_receive',
	]);
});

function kc_lead_receive(WP_REST_Request $r) {
	$p = $r->get_params();
	// Ловушка для ботов: скрытое поле должно остаться пустым
	if (!empty($p['website'])) return new WP_REST_Response(['ok' => true], 200);

	$name    = sanitize_text_field($p['name'] ?? '');
	$phone   = sanitize_text_field($p['phone'] ?? '');
	$digits  = preg_replace('/\D/', '', $phone);
	$tariff  = array_key_exists($p['tariff'] ?? '', KC_TARIFFS) ? $p['tariff'] : 'banquet';
	$guests  = max(1, min(20, (int) ($p['guests'] ?? 2)));
	$room    = sanitize_text_field($p['room'] ?? '');
	$comment = sanitize_textarea_field($p['comment'] ?? '');
	$agree   = !empty($p['agree']);

	if ($name === '' || mb_strlen($name) > 100) return kc_lead_err('Укажите имя', 'name');
	if (strlen($digits) < 11 || strlen($digits) > 15) return kc_lead_err('Укажите телефон полностью', 'phone');
	if (!$agree) return kc_lead_err('Нужно согласие на обработку данных', 'agree');
	if (mb_strlen($comment) > 2000) $comment = mb_substr($comment, 0, 2000);
	if ($room !== '' && !in_array($room, array_column(kc_get_rooms(), 'raw'), true)) $room = '';

	// Не чаще 5 заявок за 10 минут с одного адреса
	$ipkey = 'kc_lead_' . md5(($_SERVER['REMOTE_ADDR'] ?? '') . wp_salt('nonce'));
	$cnt = (int) get_transient($ipkey);
	if ($cnt >= 5) return kc_lead_err('Слишком много заявок подряд. Позвоните нам, пожалуйста.', '', 429);
	set_transient($ipkey, $cnt + 1, 10 * MINUTE_IN_SECONDS);

	$id = wp_insert_post([
		'post_type'   => 'kc_lead',
		'post_status' => 'publish',
		'post_title'  => $name . ' · ' . $phone,
	], true);
	if (is_wp_error($id)) return kc_lead_err('Не удалось сохранить заявку. Позвоните нам, пожалуйста.', '', 500);

	$data = ['name' => $name, 'phone' => $phone, 'tariff' => $tariff, 'guests' => $guests, 'room' => $room, 'comment' => $comment];
	foreach ($data as $k => $v) update_post_meta($id, 'kc_' . $k, $v);
	update_post_meta($id, 'kc_page', esc_url_raw(wp_get_referer() ?: ($p['page'] ?? '')));

	$to = kc('lead_to') ?: get_option('admin_email');
	$body = "Новая заявка на «Новый год 2027»\n\n"
		. "Имя: {$name}\nТелефон: {$phone}\nТариф: " . KC_TARIFFS[$tariff] . "\nГостей: {$guests}\n"
		. 'Номер: ' . ($room ?: 'помогите выбрать') . "\n"
		. ($comment !== '' ? "Комментарий: {$comment}\n" : '')
		. "\nВсе заявки: " . admin_url('edit.php?post_type=kc_lead') . "\n";
	$sent = wp_mail($to, 'Заявка НГ-2027: ' . $name . ', ' . $phone, $body);
	update_post_meta($id, 'kc_mailed', $sent ? '1' : '0');

	return new WP_REST_Response(['ok' => true], 200);
}

function kc_lead_err(string $msg, string $field = '', int $status = 400): WP_REST_Response {
	return new WP_REST_Response(['ok' => false, 'message' => $msg, 'field' => $field], $status);
}

/* ---------- Админка: список и карточка ---------- */
add_filter('manage_kc_lead_posts_columns', function ($c) {
	return ['cb' => $c['cb'], 'title' => 'Имя · телефон', 'kc_tariff' => 'Тариф', 'kc_guests' => 'Гостей', 'kc_room' => 'Номер', 'kc_comment' => 'Комментарий', 'date' => 'Получена'];
});
add_action('manage_kc_lead_posts_custom_column', function ($col, $id) {
	$m = fn($k) => get_post_meta($id, 'kc_' . $k, true);
	if ($col === 'kc_tariff') echo esc_html(KC_TARIFFS[$m('tariff')] ?? '');
	if ($col === 'kc_guests') echo (int) $m('guests');
	if ($col === 'kc_room') echo esc_html($m('room') ?: '—');
	if ($col === 'kc_comment') echo esc_html(wp_trim_words($m('comment'), 12));
}, 10, 2);

add_action('add_meta_boxes_kc_lead', function () {
	add_meta_box('kc_lead_data', 'Данные заявки', function (WP_Post $p) {
		$m = fn($k) => get_post_meta($p->ID, 'kc_' . $k, true);
		$rows = [
			'Имя' => esc_html($m('name')),
			'Телефон' => '<a href="' . esc_attr(kc_tel($m('phone'))) . '">' . esc_html($m('phone')) . '</a>',
			'Тариф' => esc_html(KC_TARIFFS[$m('tariff')] ?? ''),
			'Гостей' => (int) $m('guests'),
			'Номер' => esc_html($m('room') ?: 'Помогите выбрать'),
			'Комментарий' => nl2br(esc_html($m('comment'))),
			'Письмо' => $m('mailed') === '1' ? 'отправлено' : 'не отправилось — проверьте настройки почты',
			'Получена' => esc_html(get_the_date('j F Y, H:i', $p)),
		];
		echo '<table class="form-table"><tbody>';
		foreach ($rows as $k => $v) echo '<tr><th>' . esc_html($k) . '</th><td>' . $v . '</td></tr>';
		echo '</tbody></table>';
	}, 'kc_lead', 'normal', 'high');
});

// Счётчик новых заявок за сутки в меню
add_action('admin_menu', function () {
	global $menu;
	$n = count(get_posts(['post_type' => 'kc_lead', 'numberposts' => 99, 'fields' => 'ids', 'date_query' => [['after' => '24 hours ago']]]));
	if (!$n) return;
	foreach ($menu as &$it) {
		if (($it[2] ?? '') === 'edit.php?post_type=kc_lead') { $it[0] .= ' <span class="awaiting-mod">' . $n . '</span>'; break; }
	}
}, 99);
