<?php
/**
 * Заявки с формы «Забронировать со скидкой»: REST POST /wp-json/kc/v1/lead →
 * запись kc_lead (раздел «Заявки» в админке) + письмо.
 * Куда письмо: «Почта для заявок» у страницы с формой (боковая панель редактора страницы),
 * если пусто — «Куда присылать заявки с формы» в общих настройках, если и там пусто — почта администратора.
 * Защита: ловушка-поле, подписанная метка времени формы (не раньше 3 с после загрузки, не старше 7 дней),
 * проверка Origin, не больше 5 заявок за 10 минут с адреса и 30 в час на весь сайт.
 */
defined('ABSPATH') || exit;

const KC_TARIFFS = ['banquet' => 'Тариф «Новогодняя ночь»', 'base' => 'Тариф «Новогодний»'];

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

	// Запрос из браузера с чужого сайта — отказ
	$origin = (string) $r->get_header('origin');
	if ($origin !== '' && strcasecmp((string) wp_parse_url($origin, PHP_URL_HOST), (string) wp_parse_url(home_url(), PHP_URL_HOST)) !== 0) {
		return kc_lead_err('Запрос не с сайта отеля.', '', 403);
	}
	// Подписанная метка формы: страница, время загрузки
	$page_id = (int) ($p['page_id'] ?? 0);
	$tok = kc_lead_token_check((string) ($p['token'] ?? ''), $page_id);
	if ($tok === 'fast') return kc_lead_err('Секунду — и отправьте ещё раз.', '', 400);
	if ($tok !== 'ok') return kc_lead_err('Страница устарела. Обновите её и отправьте заявку ещё раз.', '', 400);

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
	// И не больше 30 заявок в час на весь сайт (защита почты от рассылки с разных адресов)
	$all = (int) get_transient('kc_lead_all');
	if ($all >= 30) return kc_lead_err('Сейчас форма перегружена. Позвоните нам, пожалуйста.', '', 429);
	set_transient('kc_lead_all', $all + 1, HOUR_IN_SECONDS);

	$id = wp_insert_post([
		'post_type'   => 'kc_lead',
		'post_status' => 'publish',
		'post_title'  => $name . ' · ' . $phone,
	], true);
	if (is_wp_error($id)) return kc_lead_err('Не удалось сохранить заявку. Позвоните нам, пожалуйста.', '', 500);

	$data = ['name' => $name, 'phone' => $phone, 'tariff' => $tariff, 'guests' => $guests, 'room' => $room, 'comment' => $comment];
	foreach ($data as $k => $v) update_post_meta($id, 'kc_' . $k, $v);
	$page_url = $page_id ? get_permalink($page_id) : '';
	update_post_meta($id, 'kc_page', esc_url_raw($page_url ?: (wp_get_referer() ?: ($p['page'] ?? ''))));
	update_post_meta($id, 'kc_page_id', $page_id);

	$to = kc_lead_recipients($page_id);
	update_post_meta($id, 'kc_mailto', implode(', ', $to));
	$body = "Новая заявка на «Новый год 2027»\n\n"
		. "Имя: {$name}\nТелефон: {$phone}\nТариф: " . KC_TARIFFS[$tariff] . "\nГостей: {$guests}\n"
		. 'Номер: ' . ($room ?: 'помогите выбрать') . "\n"
		. ($comment !== '' ? "Комментарий: {$comment}\n" : '')
		. ($page_url ? "\nСтраница: " . get_the_title($page_id) . ' — ' . $page_url . "\n" : '')
		. "\nВсе заявки: " . admin_url('edit.php?post_type=kc_lead') . "\n";
	$sent = wp_mail($to, 'Заявка НГ-2027: ' . $name . ', ' . $phone, $body);
	update_post_meta($id, 'kc_mailed', $sent ? '1' : '0');

	return new WP_REST_Response(['ok' => true], 200);
}

/* ---------- Метка формы: «страница|время» с подписью ключом сайта ---------- */
function kc_lead_token(int $page_id): string {
	$ts = time();
	return $ts . '.' . substr(hash_hmac('sha256', $ts . '|' . $page_id, wp_salt('nonce')), 0, 32);
}

/** ok | fast (отправлено быстрее, чем человек успел бы заполнить) | bad (подделка или старше 7 дней). */
function kc_lead_token_check(string $token, int $page_id): string {
	if (!preg_match('/^(\d{9,11})\.([a-f0-9]{32})$/', $token, $m)) return 'bad';
	$good = substr(hash_hmac('sha256', $m[1] . '|' . $page_id, wp_salt('nonce')), 0, 32);
	if (!hash_equals($good, $m[2])) return 'bad';
	$age = time() - (int) $m[1];
	if ($age < 3) return 'fast';
	return $age > 7 * DAY_IN_SECONDS ? 'bad' : 'ok';
}

/* ---------- Куда слать: почта страницы → общая настройка → администратор ---------- */
function kc_emails_clean($v): string {
	$out = [];
	foreach (preg_split('/[\s,;]+/', (string) $v, -1, PREG_SPLIT_NO_EMPTY) as $e) {
		$e = sanitize_email($e);
		if ($e && is_email($e)) $out[strtolower($e)] = $e;
	}
	return implode(', ', array_slice(array_values($out), 0, 5));
}

function kc_lead_recipients(int $page_id): array {
	$own = '';
	if ($page_id && get_post_status($page_id) === 'publish') $own = kc_emails_clean(get_post_meta($page_id, 'kc_lead_to', true));
	$list = $own ?: kc_emails_clean(kc('lead_to'));
	return $list !== '' ? explode(', ', $list) : [get_option('admin_email')];
}

add_action('add_meta_boxes_page', function () {
	add_meta_box('kc_lead_to', 'Почта для заявок', function (WP_Post $p) {
		wp_nonce_field('kc_lead_to_save', 'kc_lead_to_nonce');
		$fallback = kc_emails_clean(kc('lead_to')) ?: get_option('admin_email');
		echo '<p><input type="text" name="kc_lead_to" class="widefat" value="' . esc_attr(get_post_meta($p->ID, 'kc_lead_to', true)) . '" placeholder="' . esc_attr($fallback) . '"></p>';
		echo '<p class="description">Сюда придут заявки с формы на этой странице. Несколько адресов — через запятую. Пусто — общий адрес из настроек: ' . esc_html($fallback) . '.</p>';
	}, 'page', 'side');
});

add_action('save_post_page', function (int $id) {
	if (!isset($_POST['kc_lead_to_nonce']) || !wp_verify_nonce(sanitize_key($_POST['kc_lead_to_nonce']), 'kc_lead_to_save')) return;
	if ((defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) || wp_is_post_revision($id) || !current_user_can('edit_page', $id)) return;
	$v = kc_emails_clean(wp_unslash($_POST['kc_lead_to'] ?? ''));
	$v !== '' ? update_post_meta($id, 'kc_lead_to', $v) : delete_post_meta($id, 'kc_lead_to');
});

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
			'Страница' => $m('page') ? '<a href="' . esc_url($m('page')) . '" target="_blank">' . esc_html($m('page')) . '</a>' : '—',
			'Письмо' => ($m('mailed') === '1' ? 'отправлено' : 'не отправилось — проверьте настройки почты') . ($m('mailto') ? ' · ' . esc_html($m('mailto')) : ''),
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
