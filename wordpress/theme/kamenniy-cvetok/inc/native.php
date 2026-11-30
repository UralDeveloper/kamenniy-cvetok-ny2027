<?php
/**
 * Страница из стандартных блоков Gutenberg.
 *
 * Каждый раздел лендинга — блок «Группа» (section) с классом-меткой kc-sec, внутри — обычные
 * Заголовки, Абзацы, Списки, Изображения, Кнопки, Таблица. Классы темы (h2, sec__lead, tariff…)
 * стоят в «Дополнительных CSS-классах», поэтому сайт выглядит как раньше.
 *
 * Перед выводом на сайт разметка раздела приводится к вёрстке темы (kc_native_section):
 * убираются обёртки и служебные классы WordPress, кнопки получают data-атрибуты, а пометки-классы
 * превращаются в иконки и т.п. Пометки (видны в «Дополнительно → Дополнительные CSS-классы»):
 *   ico-<имя>        иконка перед текстом;     ico-end-<имя> — после текста
 *   icobox-<класс>   иконка в обёртке <span class="класс">
 *   as-<тег>         заменить тег (dl, dt, dd, b, span, div, ul, li)
 *   goal-<цель>      цель Метрики (data-goal)
 *   fill-<N>         полоса заполненности N% (места на банкете)
 *   if-early / if-rooms / if-afisha — показывать, только если акция включена / есть номера / есть афиша
 *   kc-unwrap        вывести содержимое без обёртки;  kc-link — абзац-ссылка становится ссылкой
 * Ссылки кнопок: #search — прокрутка к поиску номеров и календарь дат; #book, #book:banquet, #book:base —
 * модуль бронирования; #lead:banquet — форма
 * заявки со скидкой; #menu — окно с меню банкета. Стили кнопок — панель «Стили» блока «Кнопка».
 */
defined('ABSPATH') || exit;

/* =====================================================================
 * Сборка разметки блоков (как её сохраняет редактор)
 * ===================================================================== */

function kcb(string $name, array $attrs = [], string $open = '', array $inner = [], string $close = ''): array {
	$inner = array_values(array_filter($inner));
	$content = [$open];
	foreach ($inner as $i => $b) {
		if ($i) $content[] = "\n\n";
		$content[] = null;
	}
	$content[] = $close;
	return [
		'blockName'    => $name,
		'attrs'        => array_filter($attrs, fn($v) => $v !== '' && $v !== null && $v !== []),
		'innerBlocks'  => $inner,
		'innerHTML'    => implode('', array_filter($content, 'is_string')),
		'innerContent' => $content,
	];
}

function kcb_cls(string ...$c): string {
	return trim(implode(' ', array_filter($c)));
}

function kcb_ca(string $cls): string {
	return $cls === '' ? '' : ' class="' . esc_attr($cls) . '"';
}

function kcb_p(string $html, string $cls = ''): array {
	return kcb('core/paragraph', ['className' => $cls], '<p' . kcb_ca($cls) . '>' . $html . '</p>');
}

function kcb_h(int $level, string $html, string $cls = ''): array {
	return kcb('core/heading', ['level' => $level === 2 ? null : $level, 'className' => $cls],
		"<h$level" . kcb_ca(kcb_cls('wp-block-heading', $cls)) . ">$html</h$level>");
}

/** Группа: $o = [tag, id, name] (name — подпись в «Обзоре списка»). */
function kcb_g(array $inner, string $cls = '', array $o = []): array {
	$tag = $o['tag'] ?? 'div';
	$id = $o['id'] ?? '';
	return kcb('core/group', [
		'tagName'   => $tag === 'div' ? null : $tag,
		'metadata'  => empty($o['name']) ? null : ['name' => $o['name']],
		'className' => $cls,
		'anchor'    => $id,
	], "<$tag" . ($id ? ' id="' . esc_attr($id) . '"' : '') . kcb_ca(kcb_cls('wp-block-group', $cls)) . '>', $inner, "</$tag>");
}

/** Список: пункты [[html, класс], …]. */
function kcb_list(array $items, string $cls = ''): array {
	$li = array_map(fn($it) => kcb('core/list-item', ['className' => $it[1] ?? ''], '<li' . kcb_ca($it[1] ?? '') . '>' . $it[0] . '</li>'), $items);
	return kcb('core/list', ['className' => $cls], '<ul' . kcb_ca(kcb_cls('wp-block-list', $cls)) . '>', $li, '</ul>');
}

/** Изображение: $img = [url, id] из kcn_img(). */
function kcb_img(array $img, string $alt = '', string $cls = '', string $caption = ''): ?array {
	if (empty($img['url'])) return null;
	$id = (int) ($img['id'] ?? 0);
	$tag = '<img src="' . esc_url($img['url']) . '" alt="' . esc_attr(wp_strip_all_tags($alt)) . '"' . ($id ? ' class="wp-image-' . $id . '"' : '') . '/>';
	if ($caption !== '') $tag .= '<figcaption class="wp-element-caption">' . $caption . '</figcaption>';
	return kcb('core/image', ['id' => $id ?: null, 'sizeSlug' => 'full', 'linkDestination' => 'none', 'className' => $cls],
		'<figure' . kcb_ca(kcb_cls('wp-block-image size-full', $cls)) . '>' . $tag . '</figure>');
}

/** Кнопки: [[текст, ссылка, класс], …]. */
function kcb_btns(array $btns, string $cls = ''): array {
	$b = array_map(fn($x) => kcb('core/button', ['className' => $x[2] ?? ''],
		'<div' . kcb_ca(kcb_cls('wp-block-button', $x[2] ?? '')) . '><a class="wp-block-button__link wp-element-button" href="' . esc_attr($x[1]) . '">' . $x[0] . '</a></div>'), $btns);
	return kcb('core/buttons', ['className' => $cls], '<div' . kcb_ca(kcb_cls('wp-block-buttons', $cls)) . '>', $b, '</div>');
}

function kcb_table(array $head, array $rows, string $cls = ''): array {
	$h = '<thead><tr>' . implode('', array_map(fn($c) => "<th>$c</th>", $head)) . '</tr></thead>';
	$b = '<tbody>' . implode('', array_map(fn($r) => '<tr>' . implode('', array_map(fn($c) => "<td>$c</td>", $r)) . '</tr>', $rows)) . '</tbody>';
	return kcb('core/table', ['className' => $cls], '<figure' . kcb_ca(kcb_cls('wp-block-table', $cls)) . '><table class="has-fixed-layout">' . $h . $b . '</table></figure>');
}

/** Надзаголовок с маркой (марка добавляется при выводе по классу eyebrow). */
function kcb_eyebrow(string $key, bool $light = false): ?array {
	$v = kc($key);
	return $v === '' ? null : kcb_p($v, 'eyebrow' . ($light ? ' eyebrow--light' : ''));
}

function kcb_txt(string $key): string {
	return wp_strip_all_tags(kc($key));
}

/* =====================================================================
 * Картинки: файлы темы, загруженные в Медиатеку (карта «файл темы → вложение»)
 * ===================================================================== */

function kcn_img_rel(string $v): array {
	if ($v === '') return ['url' => '', 'id' => 0];
	if (preg_match('~^(https?:)?//|^/~', $v)) return ['url' => $v, 'id' => (int) attachment_url_to_postid($v)];
	$id = (int) (get_option('kc_media', [])[$v] ?? 0);
	if ($id && get_post_type($id) === 'attachment') return ['url' => wp_get_attachment_url($id), 'id' => $id];
	return ['url' => KC_URI . '/assets/img/' . $v, 'id' => 0];
}

function kcn_img(string $key): array {
	$v = kc_raw($key);
	if ($v === null || $v === false || $v === '') $v = kc_field($key)[2] ?? '';
	return kcn_img_rel((string) $v);
}

/** Загрузить картинки темы в Медиатеку (один раз; повторный вызов ничего не дублирует). */
function kcn_import_media(): int {
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$map = get_option('kc_media', []);
	$files = ['mark-color.png'];
	foreach (kc_fields() as $sec) {
		if (empty($sec['block'])) continue;
		foreach ($sec['fields'] as $f) if ($f[0] === 'image' && $f[2] !== '') $files[] = $f[2];
	}
	$n = 0;
	foreach (array_unique($files) as $rel) {
		if (!empty($map[$rel]) && get_post_type($map[$rel]) === 'attachment') continue;
		$src = KC_DIR . '/assets/img/' . $rel;
		if (!is_file($src)) continue;
		$tmp = wp_tempnam(basename($src));
		copy($src, $tmp);
		$name = str_replace('/', '-', $rel);
		$id = media_handle_sideload(['name' => $name, 'tmp_name' => $tmp], 0, pathinfo($name, PATHINFO_FILENAME));
		if (is_wp_error($id)) { @unlink($tmp); continue; }
		update_post_meta($id, '_kc_src', $rel);
		$map[$rel] = $id;
		$n++;
	}
	update_option('kc_media', $map, false);
	return $n;
}

/* =====================================================================
 * Разделы страницы
 * ===================================================================== */

function kcs_hero(): array {
	$ico = ['bed', 'cup', 'fire', 'layers', 'glass']; // порядок — чтобы значки уложились в 2 ряда
	$chips = [];
	foreach (kc_lines('hero_chips') as $i => $c) $chips[] = [$c, 'ico-' . ($ico[$i] ?? 'star')];
	return kcb_g([
		kcb_g([
			kcb_img(kcn_img('hero_img'), kc('hero_alt'), 'hero__img'),
			kcb_img(kcn_img('hero_img_s'), kc('hero_alt'), 'hero__img-s'),
			kcb_img(kcn_img('hero_img_m'), kc('hero_alt'), 'hero__img-m'),
			kcb_g([
				kcb_p(kc('hero_dates'), 'hero__dates ico-cal'),
				kcb_h(1, kc('hero_title'), 'hero__title'),
				kcb_p(kc('hero_lead'), 'hero__lead'),
			], 'hero__over', ['name' => 'Текст на баннере']),
		], 'hero__poster', ['name' => 'Баннер: компьютер, планшет, телефон']),
		kcb_g([
			kcb_list($chips, 'hero__chips'),
			kcb_btns([
				[kc('hero_btn1'), '#tariffs', 'is-style-gold btn--lg ico-end-arrow goal-ny_hero_choose'],
				[kc('hero_btn2'), '#search', 'is-style-glass btn--lg goal-ny_book_hero'],
			], 'hero__actions'),
			kcb_p('<a href="#early"><b>' . kc('promo_big') . '</b><span>' . kc('promo_text') . '</span></a>', 'hero__promo kc-link ico-end-arrow if-early'),
		], 'wrap hero__in'),
	], 'kc-sec hero hero--banner', ['tag' => 'section', 'id' => 'top', 'name' => 'Первый экран']);
}

function kcs_search(): array {
	return kcb_g([kcb_g([
		kcb_g([kcb('kc/tl-form', ['mode' => 'search'])], 'tl-search__card'),
	], 'wrap')], 'kc-sec tl-search', ['tag' => 'section', 'id' => 'search', 'name' => 'Поиск номеров (TravelLine)']);
}

/** Добавить раздел «Поиск номеров» под первый экран страницы, где его ещё нет (один раз на страницу). */
function kc_native_add_search(int $post_id): bool {
	$post = get_post($post_id);
	if (!$post || get_post_meta($post_id, '_kc_tl_search_added', true)) return false;
	$c = (string) $post->post_content;
	if (!str_contains($c, 'kc-sec') || str_contains($c, 'wp:kc/tl-form')) return false;
	$blocks = parse_blocks($c);
	$out = []; $done = false;
	foreach ($blocks as $b) {
		$out[] = $b;
		if (!$done && $b['blockName'] === 'core/group' && preg_match('/(^|\s)hero(\s|$)/', (string) ($b['attrs']['className'] ?? ''))) {
			$out[] = ['blockName' => null, 'attrs' => [], 'innerBlocks' => [], 'innerHTML' => "\n\n", 'innerContent' => ["\n\n"]];
			$out[] = kcs_search();
			$done = true;
		}
	}
	if (!$done) return false;
	kses_remove_filters();
	$r = wp_update_post(['ID' => $post_id, 'post_content' => wp_slash(serialize_blocks($out))], true);
	update_post_meta($post_id, '_kc_tl_search_added', 1);
	return !is_wp_error($r);
}

function kcs_rooms(): array {
	$lead = kc('rooms_lead');
	$lead = mb_strtolower(mb_substr($lead, 0, 1)) . mb_substr($lead, 1);
	return kcb_g([kcb_g([
		kcb_g([
			kcb_g([kcb_eyebrow('rooms_eyebrow'), kcb_h(2, kc('rooms_title'), 'h2'), kcb_p($lead, 'sec__lead kc-rooms-count')]),
		], 'sec__head sec__head--split kc-carnav'),
		kcb('kc/rooms', ['btnMore' => kc('rooms_btn_more'), 'btnBook' => kc('rooms_btn_book')]),
	], 'wrap')], 'kc-sec sec sec--paper if-rooms', ['tag' => 'section', 'id' => 'rooms', 'name' => 'Номера']);
}

function kcs_mood(): array {
	$items = [];
	foreach (['a', 'b', 'c', 'd'] as $i => $m) {
		$n = $i + 1;
		$items[] = kcb_img(kcn_img("mood{$n}_img"), kc("mood{$n}_title"), "mood__item mood__item--$m reveal",
			'<strong>' . kc("mood{$n}_title") . '</strong>' . kc("mood{$n}_text"));
	}
	return kcb_g([kcb_g([
		kcb_g([kcb_eyebrow('mood_eyebrow'), kcb_h(2, kc('mood_title'), 'h2')], 'sec__head'),
		kcb_g($items, 'mood', ['name' => 'Фото с подписями']),
	], 'wrap')], 'kc-sec sec sec--snow', ['tag' => 'section', 'id' => 'mood', 'name' => 'Атмосфера']);
}

function kcs_tariffs(): array {
	$list = function (string $key): array {
		$out = [];
		foreach (kc_lines($key) as $line) {
			[$mod, $text] = kc_list_item($line);
			$out[] = [$text, match ($mod) { 'off' => 'is-off ico-minus', 'extra' => 'is-extra ico-check', default => 'ico-check' }];
		}
		return $out;
	};
	$tariff = function (int $n) use ($list): array {
		$btn = $n === 1
			? [kc('t1_btn'), '#lead:banquet', 'is-style-gold btn--block ico-end-arrow goal-ny_book_tariff_banquet']
			: [kc('t2_btn'), '#book:base', 'is-style-pine btn--block ico-end-arrow goal-ny_book_tariff_base'];
		$note = $n === 1 && kc('t1_note') !== '' ? kc('t1_note') : '&nbsp;';
		return kcb_g([
			kcb_g([
				kcb_img(kcn_img("t{$n}_img"), kc("t{$n}_kicker") . ' ' . kc("t{$n}_name")),
				$n === 1 && kc('t1_badge') !== '' ? kcb_p(kc('t1_badge'), 'tariff__badge as-span if-early') : null,
			], 'tariff__media'),
			kcb_g([
				kcb_p(kc("t{$n}_kicker"), 'tariff__kicker'),
				kcb_h(3, kc("t{$n}_name"), 'tariff__name'),
				kcb_p(kc("t{$n}_desc"), 'tariff__desc'),
				kcb_list($list("t{$n}_list"), 'tariff__list'),
				kcb_g([kcb_p(kc("t{$n}_price"), 'tariff__price'), kcb_btns([$btn], 'kc-unwrap'), kcb_p($note, 'tariff__note')], 'tariff__foot'),
			], 'tariff__body'),
		], $n === 1 ? 'tariff tariff--main reveal' : 'tariff reveal', ['tag' => 'article', 'name' => 'Тариф ' . kcb_txt("t{$n}_name")]);
	};
	$rows = [];
	foreach (kc_lines('cmp_rows') as $row) {
		$hl = str_starts_with($row, '!');
		$c = array_pad(kc_split(ltrim($row, '! ')), 3, '');
		$rows[] = [$hl ? '<strong>' . $c[0] . '</strong>' : $c[0], $c[1] === '+' ? '+' : '−', $c[2] === '+' ? '+' : '−'];
	}
	return kcb_g([kcb_g([
		kcb_g([kcb_eyebrow('tar_eyebrow'), kcb_h(2, kc('tar_title'), 'h2'), kcb_p(kc('tar_lead'), 'sec__lead')], 'sec__head sec__head--center'),
		kcb_g([$tariff(1), $tariff(2)], 'tariffs'),
		$rows ? kcb_table(array_pad(kc_split(kc('cmp_head')), 3, ''), $rows, 'compare reveal') : null,
	], 'wrap')], 'kc-sec sec sec--paper', ['tag' => 'section', 'id' => 'tariffs', 'name' => 'Тарифы и сравнение']);
}

function kcs_program(): array {
	$ico = [1 => 'headphones', 2 => 'hosts', 3 => 'gift', 4 => 'mic', 5 => 'disco'];
	$acts = [];
	for ($n = 1; $n <= 5; $n++) {
		if (kc("act{$n}_title") === '') continue;
		$img = kc_img("act{$n}_img");
		$acts[] = kcb_g([
			$img ? kcb_img(kcn_img("act{$n}_img"), kc("act{$n}_title")) : null,
			kcb_g([kcb_h(3, kc("act{$n}_title")), kcb_p(kc("act{$n}_text"))], 'act__body ico-' . $ico[$n]),
		], 'act' . ($img ? '' : ' act--plain') . ($n === 3 ? ' act--wide' : '') . ' reveal', ['tag' => 'article', 'name' => kcb_txt("act{$n}_title")]);
	}
	return kcb_g([
		kc_img('prg_bg') ? kcb_g([kcb_img(kcn_img('prg_bg'))], 'program__bg', ['name' => 'Фон']) : null,
		kcb_g([
			kcb_g([kcb_eyebrow('prg_eyebrow', true), kcb_h(2, kc('prg_title'), 'h2 h2--light'), kcb_p(kc('prg_lead'), 'sec__lead sec__lead--light')], 'sec__head'),
			kcb_g($acts, 'acts', ['name' => 'Карточки']),
		], 'wrap'),
	], 'kc-sec sec sec--night program', ['tag' => 'section', 'id' => 'program', 'name' => 'Новогодняя программа']);
}

function kcs_banquet(): array {
	$fact = fn(string $ico, string $label, string $key) => kcb_g([kcb_p($label, 'as-dt ico-' . $ico), kcb_p(kc($key), 'as-dd')]);
	return kcb_g([kcb_g([
		kcb_g([
			kcb_img(kcn_img('bq_img'), 'Банкетный зал', 'banquet__main'),
			kcb_img(kcn_img('bq_inset'), '', 'banquet__inset'),
		], 'banquet__media reveal', ['name' => 'Фото']),
		kcb_g([
			kcb_eyebrow('bq_eyebrow'),
			kcb_h(2, kc('bq_title'), 'h2'),
			kcb_p(kc('bq_lead'), 'sec__lead'),
			kcb_g([$fact('cal', 'Дата', 'bq_date'), $fact('users', 'Вместимость', 'bq_cap'), $fact('star', 'Тариф', 'bq_tariff')], 'facts as-dl', ['name' => 'Дата, вместимость, тариф']),
			kc('bq_callout') !== '' ? kcb_g([kcb_p(kc('bq_callout'))], 'callout ico-phone') : null,
			kcb_btns([
				['Посмотреть меню', '#menu', 'is-style-line ico-menu-doc goal-ny_menu_view'],
				[kc('bq_btn'), '#lead:banquet', 'is-style-gold ico-end-arrow goal-ny_book_banquet'],
			], 'banquet__actions'),
			kc('bq_seats') !== '' ? kcb_p(kc('bq_seats'), 'seats fill-' . min(100, (int) kc('bq_fill'))) : null,
		], 'banquet__text'),
	], 'wrap banquet')], 'kc-sec sec sec--snow', ['tag' => 'section', 'id' => 'banquet', 'name' => 'Банкет']);
}

function kcs_jan1(): array {
	$cards = [];
	foreach ([1, 2] as $n) $cards[] = kcb_img(kcn_img("j1_img{$n}"), kc("j1_cap{$n}"), 'reveal', kc("j1_cap{$n}"));
	return kcb_g([
		kc_img('j1_bg') ? kcb_g([kcb_img(kcn_img('j1_bg'))], 'jan1__bg', ['name' => 'Фон']) : null,
		kcb_g([
			kcb_g([
				kcb_p(kc('j1_date'), 'jan1__date'),
				kcb_h(2, kc('j1_title'), 'h2 h2--light'),
				kcb_p(kc('j1_lead'), 'sec__lead sec__lead--light'),
				kc('j1_pill') !== '' ? kcb_p(kc('j1_pill'), 'pill pill--gold ico-check') : null,
			], 'jan1__text reveal'),
			kcb_g($cards, 'jan1__cards', ['name' => 'Фото']),
		], 'wrap jan1__in'),
	], 'kc-sec jan1', ['tag' => 'section', 'id' => 'jan1', 'name' => '1 января']);
}

function kcs_active(): array {
	$ico = [1 => 'mountain', 2 => 'ski', 3 => 'child', 4 => 'sauna', 5 => 'hands', 6 => 'bus'];
	$items = [];
	for ($n = 1; $n <= 6; $n++) {
		if (kc("inf{$n}_title") === '') continue;
		$img = kcb_img(kcn_img("inf{$n}_img"), kc("inf{$n}_title"));
		$items[] = kcb_g([
			$img ? kcb_g([$img], 'infra__img') : null,
			kcb_g([kcb_h(3, kc("inf{$n}_title")), kcb_p(kc("inf{$n}_text"))], 'infra__body ico-' . $ico[$n] . ' icobox-ico'),
		], 'infra__item' . ($n === 3 ? ' infra__item--accent' : '') . ' reveal', ['tag' => 'article', 'name' => kcb_txt("inf{$n}_title")]);
	}
	return kcb_g([kcb_g([
		kcb_g([kcb_g([kcb_eyebrow('act_eyebrow'), kcb_h(2, kc('act_title'), 'h2')]), kcb_p(kc('act_lead'), 'sec__lead')], 'sec__head sec__head--split'),
		kcb_g($items, 'infra', ['name' => 'Карточки']),
	], 'wrap')], 'kc-sec sec sec--paper', ['tag' => 'section', 'id' => 'active', 'name' => 'Активный отдых']);
}

function kcs_terms(): array {
	$ico = [1 => 'cal', 2 => 'alert', 3 => 'swap', 4 => 'card', 5 => 'users', 6 => 'layers'];
	$days = [];
	foreach (kc_lines('trm_line') as $d) {
		$stop = str_starts_with($d, '!');
		[$date, $label] = array_pad(kc_split(ltrim($d, '! ')), 2, '');
		$days[] = kcb_g([kcb_p($date, 'as-b'), kcb_p($label, 'as-span')], 'tour-line__day ' . ($stop ? 'is-stop' : 'is-ok'));
	}
	$items = [];
	for ($n = 1; $n <= 6; $n++) {
		if (kc("trm{$n}_title") === '') continue;
		$items[] = kcb_g([kcb_g([kcb_h(3, kc("trm{$n}_title")), kcb_p(kc("trm{$n}_text"))])],
			'term' . (kc("trm{$n}_warn") ? ' term--warn' : '') . ' as-li ico-' . $ico[$n] . ' icobox-term__ico', ['name' => kcb_txt("trm{$n}_title")]);
	}
	return kcb_g([kcb_g([
		kcb_g([
			kcb_eyebrow('trm_eyebrow'), kcb_h(2, kc('trm_title'), 'h2'), kcb_p(kc('trm_lead'), 'sec__lead'),
			$days ? kcb_g($days, 'tour-line', ['name' => 'Схема дат']) : null,
		], 'terms__head'),
		kcb_g($items, 'terms__list as-ul', ['name' => 'Условия']),
	], 'wrap terms')], 'kc-sec sec sec--snow', ['tag' => 'section', 'id' => 'terms', 'name' => 'Условия бронирования']);
}

function kcs_early(): array {
	$terms = array_map(fn($t) => [$t, 'ico-check'], kc_lines('early_terms'));
	return kcb_g([
		kc_img('early_bg') ? kcb_g([kcb_img(kcn_img('early_bg'))], 'early__bg', ['name' => 'Фон']) : null,
		kcb_g([
			kcb_p(kc('early_num'), 'early__num as-div'),
			kcb_g([
				kcb_eyebrow('early_eyebrow', true),
				kcb_h(2, kc('early_title'), 'h2 h2--light'),
				kcb_list($terms, 'early__terms'),
				kcb_btns([[kc('early_btn'), '#lead:banquet', 'is-style-gold btn--lg ico-end-arrow goal-ny_book_early']], 'kc-unwrap'),
			], 'early__text'),
		], 'wrap early__in reveal'),
	], 'kc-sec early if-early', ['tag' => 'section', 'id' => 'early', 'name' => 'Раннее бронирование −10%']);
}

function kcs_afisha(): array {
	return kcb_g([kcb_g([
		kcb_g([
			kcb_g([kcb_eyebrow('afi_eyebrow'), kcb_h(2, kc('afi_title'), 'h2')]),
			kcb_list([[kc('afi_tour'), 'lg--tour'], [kc('afi_base'), 'lg--base']], 'legend'),
		], 'sec__head sec__head--split'),
		kcb('kc/afisha'),
	], 'wrap')], 'kc-sec sec sec--snow if-afisha', ['tag' => 'section', 'id' => 'afisha', 'name' => 'Афиша']);
}

function kcs_final(): array {
	return kcb_g([
		kc_img('fin_bg') ? kcb_g([kcb_img(kcn_img('fin_bg'))], 'final__bg', ['name' => 'Фон']) : null,
		kcb_g([
			kcb_img(kcn_img_rel('mark-color.png'), '', 'final__mark'),
			kcb_h(2, kc('fin_title'), 'h2 h2--light'),
			kcb_p(kc('fin_lead'), 'sec__lead sec__lead--light'),
			kcb_btns([
				[kc('fin_btn1'), '#book:banquet', 'is-style-gold btn--lg ico-end-arrow goal-ny_book_final_banquet'],
				[kc('fin_btn2'), '#book:base', 'is-style-glass btn--lg goal-ny_book_final_base'],
			], 'hero__actions hero__actions--center'),
			kcb_p(kc('fin_q'), 'final__phones'),
		], 'wrap final__in reveal'),
	], 'kc-sec final', ['tag' => 'section', 'name' => 'Финальный призыв']);
}

/** Разделы по порядку: ключ → функция. */
function kc_native_sections(): array {
	$out = [];
	foreach (kc_fields() as $sid => $sec) {
		if (!empty($sec['block']) && function_exists('kcs_' . $sid)) $out[$sid] = 'kcs_' . $sid;
	}
	return $out;
}

/** Разметка раздела (значения — из $vals, иначе по умолчанию). */
function kc_native_section_markup(string $sid, array $vals = []): string {
	$GLOBALS['kc_block_stack'][] = $vals;
	$html = serialize_block(call_user_func('kcs_' . $sid));
	array_pop($GLOBALS['kc_block_stack']);
	return $html;
}

/** Страница целиком. */
function kc_default_page_content(array $vals = []): string {
	return implode("\n\n", array_map(fn($sid) => kc_native_section_markup($sid, $vals), array_keys(kc_native_sections())));
}

/**
 * Перевод страницы со старых блоков kc/<раздел> на стандартные: тексты и картинки берутся из блоков,
 * порядок разделов сохраняется, другие блоки остаются как были.
 */
function kc_native_convert(string $content): string {
	$blocks = parse_blocks($content);
	$vals = [];
	foreach ($blocks as $b) if (str_starts_with((string) $b['blockName'], 'kc/')) $vals += (array) $b['attrs'];
	$out = [];
	foreach ($blocks as $b) {
		$name = (string) $b['blockName'];
		if (str_starts_with($name, 'kc/') && isset(kc_native_sections()[substr($name, 3)])) {
			$out[] = kc_native_section_markup(substr($name, 3), $vals);
		} elseif ($name !== '' || trim($b['innerHTML']) !== '') {
			$out[] = serialize_block($b);
		}
	}
	return implode("\n\n", $out);
}

/* =====================================================================
 * Вывод на сайт: разметка раздела → вёрстка темы
 * ===================================================================== */

add_filter('render_block_core/group', function (string $html, array $block): string {
	$cls = ' ' . ($block['attrs']['className'] ?? '') . ' ';
	if (!str_contains($cls, ' kc-sec ') || is_admin() || (defined('REST_REQUEST') && REST_REQUEST)) return $html;
	return kc_native_section($html);
}, 20, 2);

function kc_native_cond(string $what): bool {
	return match ($what) {
		'early'  => (bool) kc('early_on'),
		'rooms'  => (bool) kc_get_rooms(),
		'afisha' => (bool) kc_afisha_for_js(),
		default  => true,
	};
}

function kc_native_section(string $html): string {
	$raw = [];
	$stash = function (string $h) use (&$raw): string {
		$raw[] = $h;
		return '<kc-raw i="' . (count($raw) - 1) . '"></kc-raw>';
	};
	// готовая вёрстка динамических блоков и SVG — мимо разбора
	$html = preg_replace_callback('~<!--kc-raw-->(.*?)<!--/kc-raw-->~s', fn($m) => $stash($m[1]), $html);
	$html = preg_replace_callback('~<svg\b.*?</svg>~s', fn($m) => $stash($m[0]), $html);

	$doc = new DOMDocument('1.0', 'UTF-8');
	$prev = libxml_use_internal_errors(true);
	$doc->loadHTML('<?xml encoding="UTF-8"?><div id="kc-root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
	libxml_clear_errors();
	libxml_use_internal_errors($prev);
	$xp = new DOMXPath($doc);
	$root = $xp->query('//div[@id="kc-root"]')->item(0);
	if (!$root) return $html;

	$q = fn(string $cls, ?DOMNode $ctx = null) => iterator_to_array($xp->query(($ctx ? './/' : '//') . "*[contains(concat(' ', normalize-space(@class), ' '), ' $cls ')]", $ctx));
	$classes = fn(DOMElement $e) => preg_split('/\s+/', trim($e->getAttribute('class')), -1, PREG_SPLIT_NO_EMPTY);
	$ico = function (string $name) use ($doc, $stash): DOMNode {
		$f = $doc->createDocumentFragment();
		$f->appendXML($stash(kc_icon($name)));
		return $f;
	};
	$raw_node = function (string $h) use ($doc, $stash): DOMNode {
		$f = $doc->createDocumentFragment();
		$f->appendXML($stash($h));
		return $f;
	};
	$rename = function (DOMElement $el, string $tag) use ($doc): DOMElement {
		$new = $doc->createElement($tag);
		foreach (iterator_to_array($el->attributes) as $a) $new->setAttribute($a->name, $a->value);
		while ($el->firstChild) $new->appendChild($el->firstChild);
		$el->parentNode->replaceChild($new, $el);
		return $new;
	};
	$unwrap = function (DOMElement $el): void {
		while ($el->firstChild) $el->parentNode->insertBefore($el->firstChild, $el);
		$el->parentNode->removeChild($el);
	};
	$first_el = function (DOMNode $n): ?DOMElement {
		foreach ($n->childNodes as $c) if ($c instanceof DOMElement) return $c;
		return null;
	};

	/* 0. Внутренняя обёртка групп (у тем без theme.json) */
	foreach ($q('wp-block-group__inner-container') as $w) $unwrap($w);

	/* 1. Кнопки: обёртка .wp-block-button → сама ссылка/кнопка с классами темы */
	foreach ($q('wp-block-button') as $w) {
		$a = $first_el($w);
		if (!$a) { $w->parentNode->removeChild($w); continue; }
		$href = $a->getAttribute('href');
		$cls = array_values(array_diff($classes($w), ['wp-block-button']));
		$style = null;
		foreach ($cls as $i => $c) if (preg_match('/^is-style-(gold|glass|line|pine)$/', $c, $m)) { $style = $m[1]; unset($cls[$i]); }
		$style = ['line' => 'outline'][$style ?? 'pine'] ?? ($style ?? 'pine');
		array_unshift($cls, 'btn', 'btn--' . $style);
		if (preg_match('~^#(menu|lead)(?::([\w-]+))?$~', $href, $m)) {
			$el = $doc->createElement('button');
			$el->setAttribute('class', implode(' ', $cls));
			$el->setAttribute('type', 'button');
			$el->setAttribute('data-open', $m[1] === 'menu' ? 'menu-modal' : 'lead-modal');
			if ($m[1] === 'lead' && !empty($m[2])) $el->setAttribute('data-lead', $m[2]);
		} else {
			$el = $doc->createElement('a');
			$el->setAttribute('class', implode(' ', $cls));
			if (preg_match('~^#book(?::([\w:-]+))?$~', $href, $m)) {
				$kind = $m[1] ?? 'any';
				$el->setAttribute('data-book', $kind);
				$href = kc_booking_url($kind);
			}
			$el->setAttribute('href', $href);
			foreach (['target', 'rel', 'title', 'download'] as $at) if ($a->hasAttribute($at)) $el->setAttribute($at, $a->getAttribute($at));
		}
		while ($a->firstChild) $el->appendChild($a->firstChild);
		$w->parentNode->replaceChild($el, $w);
	}

	/* 2. Абзац-ссылка (kc-link) → ссылка с классами абзаца */
	foreach ($q('kc-link') as $p) {
		$a = $first_el($p);
		if (!$a || $a->tagName !== 'a') continue;
		$a->setAttribute('class', $p->getAttribute('class'));
		$p->parentNode->replaceChild($a, $p);
	}

	/* 3. Изображения: figure без подписи → просто <img> с классами блока */
	foreach ($q('wp-block-image') as $fig) {
		$img = $fig->getElementsByTagName('img')->item(0);
		if (!$img) continue;
		if (preg_match('/wp-image-(\d+)/', $img->getAttribute('class'), $m)) $img->setAttribute('data-kcid', $m[1]);
		$img->removeAttribute('class');
		if (!$img->hasAttribute('loading')) $img->setAttribute('loading', 'lazy');
		$cap = null;
		foreach ($fig->childNodes as $c) if ($c instanceof DOMElement && $c->tagName === 'figcaption') $cap = $c;
		if ($cap) {
			$cap->removeAttribute('class');
			continue;
		}
		$top = $img->parentNode->nodeName === 'a' ? $img->parentNode : $img;
		$img->setAttribute('class', $fig->getAttribute('class'));
		$fig->parentNode->replaceChild($top, $fig);
	}

	/* 4. Таблица сравнения → строки-div, «+» — входит */
	foreach ($q('wp-block-table') as $fig) {
		if (!in_array('compare', $classes($fig), true)) continue;
		$div = $doc->createElement('div');
		$div->setAttribute('class', $fig->getAttribute('class'));
		$div->setAttribute('role', 'table');
		$div->setAttribute('aria-label', 'Сравнение тарифов');
		foreach ($fig->getElementsByTagName('tr') as $tr) {
			$head = $tr->parentNode->nodeName === 'thead';
			$row = $doc->createElement('div');
			$cells = [];
			foreach ($tr->childNodes as $c) if ($c instanceof DOMElement) $cells[] = $c;
			$hl = false;
			if (!$head && $cells) {
				$f = $first_el($cells[0]);
				if ($f && in_array($f->tagName, ['strong', 'b'], true) && trim($cells[0]->textContent) === trim($f->textContent)) {
					$hl = true;
					$unwrap($f);
				}
			}
			$row->setAttribute('class', 'compare__row' . ($head ? ' compare__row--head' : '') . ($hl ? ' compare__row--hl' : ''));
			$row->setAttribute('role', 'row');
			foreach ($cells as $k => $c) {
				$span = $doc->createElement('span');
				if ($head) {
					$span->setAttribute('role', 'columnheader');
				} elseif ($k === 0) {
					$span->setAttribute('role', 'cell');
				} else {
					$yes = in_array(trim($c->textContent), ['+', '✓', '✔', 'да', 'Да'], true);
					$span->setAttribute('role', 'cell');
					$span->setAttribute('class', $yes ? 'y' : 'n');
					$span->appendChild($ico($yes ? 'check' : 'minus'));
					$sr = $doc->createElement('span', $yes ? 'входит' : 'не входит');
					$sr->setAttribute('class', 'screen-reader-text');
					$span->appendChild($sr);
					$row->appendChild($span);
					continue;
				}
				while ($c->firstChild) $span->appendChild($c->firstChild);
				$row->appendChild($span);
			}
			$div->appendChild($row);
		}
		$fig->parentNode->replaceChild($div, $fig);
	}

	/* 5. Баннер первого экрана: три картинки → <picture> */
	foreach ($q('hero__poster') as $poster) {
		$get = fn(string $c) => ($q($c, $poster)[0] ?? null);
		$main = $get('hero__img');
		if (!$main) continue;
		$s = $get('hero__img-s');
		$m = $get('hero__img-m');
		$dim = function (?DOMElement $img, int $w, int $h): array {
			$meta = $img && $img->getAttribute('data-kcid') ? wp_get_attachment_metadata((int) $img->getAttribute('data-kcid')) : null;
			return [(int) ($meta['width'] ?? $w), (int) ($meta['height'] ?? $h)];
		};
		[$mw, $mh] = $dim($main, 2113, 744);
		$pic = '<picture>' . "\n      ";
		if ($m) {
			[$w, $h] = $dim($m, 1073, 744);
			$pic .= '<source media="(max-width:640px)" srcset="' . esc_url($m->getAttribute('src')) . '" width="' . $w . '" height="' . $h . '">' . "\n      ";
		}
		$pic .= '<img src="' . esc_url($main->getAttribute('src')) . '"';
		if ($s) {
			[$sw] = $dim($s, 1200, 0);
			$pic .= ' srcset="' . esc_url($s->getAttribute('src')) . ' ' . $sw . 'w, ' . esc_url($main->getAttribute('src')) . ' ' . $mw . 'w" sizes="(max-width:1440px) 100vw, 1344px"';
		}
		$pic .= ' width="' . $mw . '" height="' . $mh . '" alt="' . esc_attr($main->getAttribute('alt')) . '" fetchpriority="high">' . "\n    </picture>";
		$main->parentNode->replaceChild($raw_node($pic), $main);
		foreach ([$s, $m] as $x) if ($x) $x->parentNode->removeChild($x);
	}

	/* 6. Пометки-классы и правила по классам темы */
	$attr_rules = [
		'program__bg' => ['aria-hidden' => 'true'], 'jan1__bg' => ['aria-hidden' => 'true'],
		'early__bg'   => ['aria-hidden' => 'true'], 'final__bg' => ['aria-hidden' => 'true'],
		'early__num'  => ['aria-hidden' => 'true'], 'tour-line' => ['aria-label' => 'Схема дат тура'],
		'final__mark' => ['width' => '64', 'height' => '46', 'loading' => null],
	];
	$strip = '/^(wp-block-.+|wp-element-.+|wp-image-\d+|size-[\w-]+|is-layout-.+|has-fixed-layout|is-content-justification-.+|is-nowrap|is-vertical|kc-sec|kc-link|kc-unwrap|kc-rooms-count|kc-carnav|as-\w+|ico-[\w-]+|icobox-[\w-]+|goal-[\w-]+|fill-\d+|if-\w+|hero__img(-[sm])?)$/';
	$later_unwrap = [];
	foreach (iterator_to_array($xp->query('.//*[@class]', $root)) as $el) {
		if (!$el->parentNode) continue;
		$cls = $classes($el);
		$drop = false;
		$tag = null; $pre = null; $end = null; $box = null; $goal = null; $fill = null; $flags = [];
		foreach ($cls as $c) {
			if (preg_match('/^if-(\w+)$/', $c, $m) && !kc_native_cond($m[1])) $drop = true;
			elseif (preg_match('/^as-(dl|dt|dd|b|span|div|ul|li)$/', $c, $m)) $tag = $m[1];
			elseif (preg_match('/^ico-end-([\w-]+)$/', $c, $m)) $end = $m[1];
			elseif (preg_match('/^icobox-([\w-]+)$/', $c, $m)) $box = $m[1];
			elseif (preg_match('/^ico-([\w-]+)$/', $c, $m)) $pre = $m[1];
			elseif (preg_match('/^goal-([\w-]+)$/', $c, $m)) $goal = $m[1];
			elseif (preg_match('/^fill-(\d+)$/', $c, $m)) $fill = min(100, (int) $m[1]);
			else $flags[$c] = true;
		}
		if ($drop) { $el->parentNode->removeChild($el); continue; }
		if (isset($flags['kc-unwrap'])) $later_unwrap[] = $el;
		if ($tag && $tag !== $el->tagName) $el = $rename($el, $tag);

		if (isset($flags['is-extra']) && $el->tagName === 'li') { // текст подсвеченного пункта — в <span>
			$span = $doc->createElement('span');
			while ($el->firstChild) $span->appendChild($el->firstChild);
			$el->appendChild($span);
		}
		if (isset($flags['kc-rooms-count'])) {
			$n = count(kc_get_rooms());
			$t = $el->firstChild;
			if ($t instanceof DOMText) $t->data = mb_strtolower(mb_substr($t->data, 0, 1)) . mb_substr($t->data, 1);
			$el->insertBefore($doc->createTextNode($n . "\u{00A0}" . kc_plural($n, 'категория', 'категории', 'категорий') . " номеров\u{00A0}— "), $el->firstChild);
		}
		if ($pre) {
			$node = $ico($pre);
			if ($box) {
				$span = $doc->createElement('span');
				$span->setAttribute('class', $box);
				$span->appendChild($node);
				$node = $span;
			}
			$el->insertBefore($node, $el->firstChild);
		}
		if ($fill !== null) {
			$el->insertBefore($raw_node('<span class="seats__bar" aria-hidden="true"><i style="--fill:' . $fill . '%"></i></span>' . "\n        "), $el->firstChild);
		}
		foreach (['lg--tour', 'lg--base'] as $lg) {
			if (isset($flags[$lg])) { $el->insertBefore($raw_node('<i class="lg ' . $lg . '"></i>'), $el->firstChild); unset($flags[$lg]); }
		}
		if (isset($flags['eyebrow'])) {
			$img = $doc->createElement('img');
			$img->setAttribute('src', KC_URI . '/assets/img/mark-color.png');
			$img->setAttribute('alt', '');
			$img->setAttribute('width', '22');
			$img->setAttribute('height', '16');
			$el->insertBefore($img, $el->firstChild);
		}
		if (isset($flags['final__phones'])) {
			$p1 = kc('phone1'); $p2 = kc('phone2');
			$el->appendChild($raw_node(' <a href="' . esc_attr(kc_tel($p1)) . '">' . esc_html($p1) . '</a>' . ($p2 ? ' · <a href="' . esc_attr(kc_tel($p2)) . '">' . esc_html($p2) . '</a>' : '')));
		}
		if (isset($flags['kc-carnav'])) {
			$el->appendChild($raw_node('<div class="carousel__nav">'
				. '<button class="round" type="button" data-car="prev" aria-label="Предыдущие номера">' . kc_icon('left') . '</button>'
				. '<button class="round" type="button" data-car="next" aria-label="Следующие номера">' . kc_icon('right') . '</button></div>'));
		}
		if (isset($flags['hero']) && $el->tagName === 'section') {
			$el->insertBefore($raw_node('<canvas class="hero__snow" id="snow" aria-hidden="true"></canvas>'), $el->firstChild);
		}
		if ($end) $el->appendChild($ico($end));
		if ($goal) $el->setAttribute('data-goal', $goal);

		$keep = array_values(array_filter(array_keys($flags), fn($c) => !preg_match($strip, $c)));
		// пометки lg-- уже стали значками; остальные классы темы — на месте
		if ($keep) $el->setAttribute('class', implode(' ', $keep)); else $el->removeAttribute('class');
		foreach ($keep as $c) {
			foreach ($attr_rules[$c] ?? [] as $an => $av) {
				if ($av === null) $el->removeAttribute($an); else $el->setAttribute($an, $av);
			}
		}
	}
	foreach ($later_unwrap as $el) if ($el->parentNode) $unwrap($el);
	foreach (iterator_to_array($xp->query('.//strong', $root)) as $s) $rename($s, 'b');
	foreach (iterator_to_array($xp->query('.//*[@data-kcid]', $root)) as $e) $e->removeAttribute('data-kcid');

	$out = '';
	foreach ($root->childNodes as $n) $out .= $doc->saveHTML($n);
	for ($i = 0; $i < 3 && str_contains($out, '<kc-raw'); $i++) { // вложенные вставки
		$out = preg_replace_callback('~<kc-raw i="(\d+)"></kc-raw>~', fn($m) => $raw[(int) $m[1]], $out);
	}
	return $out;
}
