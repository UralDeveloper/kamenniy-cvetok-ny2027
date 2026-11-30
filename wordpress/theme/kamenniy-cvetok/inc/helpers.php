<?php
/**
 * Мелкие помощники шаблонов.
 */
defined('ABSPATH') || exit;

/** SVG-иконка из спрайта (template-parts/icons.php). */
function kc_icon(string $name): string {
	return '<svg aria-hidden="true"><use href="#i-' . esc_attr($name) . '"/></svg>';
}

/** Вывод HTML из настроек (уже очищен wp_kses_post при сохранении — чистим ещё раз на выводе). */
function kc_e(string $key): void {
	echo kc_ed($key, wp_kses_post(kc($key))); // phpcs:ignore WordPress.Security.EscapeOutput
}

/** Строка многострочного поля (пункт списка, ячейка «a | b») — с пометкой для правки на странице. */
function kc_line(string $key, int $line, string $html, ?int $part = null): string {
	return kc_ed($key, wp_kses_post($html), $line, $part);
}

/**
 * Правка прямо на превью в редакторе: поле текущего блока оборачивается в <kc-t data-f="ключ">.
 * На сайте ничего не добавляется — разметка как была.
 */
function kc_ed(string $key, string $html, ?int $line = null, ?int $part = null): string {
	if (!function_exists('kc_is_editor_preview') || !kc_is_editor_preview()) return $html;
	$top = end($GLOBALS['kc_block_stack']);
	if (!is_array($top) || !array_key_exists($key, $top)) return $html; // общее поле сайта — правится в «Настроить»
	$a = ' data-f="' . esc_attr($key) . '" data-t="' . esc_attr(kc_field($key)[0] ?? 'text') . '"';
	if ($line !== null) $a .= ' data-i="' . $line . '"';
	if ($part !== null) $a .= ' data-p="' . $part . '"';
	return '<kc-t' . $a . '>' . $html . '</kc-t>';
}

/** tel:-ссылка из номера. */
function kc_tel(string $phone): string {
	$d = preg_replace('/\D+/', '', $phone);
	if (strlen($d) === 11 && $d[0] === '8') $d = '7' . substr($d, 1);
	return 'tel:+' . $d;
}

/** Ссылка в модуль TravelLine: kind = any | banquet | base | room:<slug>. */
function kc_booking_url(string $kind = 'any'): string {
	$q = [
		kc('bk_p_date')   => kc('bk_tour_date'),
		kc('bk_p_nights') => (int) kc('bk_nights'),
		kc('bk_p_adults') => (int) kc('bk_adults'),
	];
	if ($kind === 'banquet' || $kind === 'base') {
		$q[kc('bk_p_rate')] = kc('bk_rate_' . $kind);
	} elseif (str_starts_with($kind, 'room:')) {
		$id = kc_room_tl_id(substr($kind, 5));
		if ($id) $q[kc('bk_p_room')] = $id;
	}
	return add_query_arg(array_map('rawurlencode', array_filter($q, fn($v) => $v !== '' && $v !== null)), kc('bk_base'));
}

/** Настройки TravelLine для JS (окно номера собирает ссылку само). */
function kc_booking_config(): array {
	$rooms = [];
	foreach (kc_get_rooms() as $r) $rooms[$r['slug']] = $r['tl_id'];
	return [
		'base'   => kc('bk_base'),
		'params' => [
			'date' => kc('bk_p_date'), 'nights' => kc('bk_p_nights'), 'adults' => kc('bk_p_adults'),
			'rate' => kc('bk_p_rate'), 'room' => kc('bk_p_room'),
		],
		'tour'   => ['date' => kc('bk_tour_date'), 'nights' => (int) kc('bk_nights'), 'adults' => (int) kc('bk_adults')],
		'rates'  => ['banquet' => kc('bk_rate_banquet'), 'base' => kc('bk_rate_base')],
		'rooms'  => $rooms,
	];
}

/** Надзаголовок с маркой. */
function kc_eyebrow(string $key, bool $light = false): void {
	$v = kc($key);
	if ($v === '') return;
	printf(
		'<p class="eyebrow%s"><img src="%s" alt="" width="22" height="16">%s</p>',
		$light ? ' eyebrow--light' : '',
		esc_url(KC_URI . '/assets/img/mark-color.png'),
		kc_ed($key, wp_kses_post($v))
	);
}

/** Пункты списка: «+ » — подсвечен, «- » — не входит. */
function kc_list_item(string $line): array {
	if (str_starts_with($line, '+ ')) return ['extra', trim(substr($line, 2))];
	if (str_starts_with($line, '- ')) return ['off', trim(substr($line, 2))];
	return ['', $line];
}

/** Разбор строки «a | b | c». */
function kc_split(string $line): array {
	return array_map('trim', explode('|', $line));
}

/** Склонение: 1 фото / 2 фото … (фото не склоняется), гостей и т.п. */
function kc_plural(int $n, string $one, string $few, string $many): string {
	$n10 = $n % 10; $n100 = $n % 100;
	if ($n10 === 1 && $n100 !== 11) return $one;
	if ($n10 >= 2 && $n10 <= 4 && ($n100 < 12 || $n100 > 14)) return $few;
	return $many;
}

/** Ссылки разделов меню: на главной — якорь, на других страницах — главная + якорь. */
function kc_anchor(string $id): string {
	return kc_is_landing() ? '#' . $id : home_url('/#' . $id);
}
