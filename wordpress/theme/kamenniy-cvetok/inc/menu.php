<?php
/**
 * Меню банкета: раздел админки «Меню банкета» → окно «Посмотреть меню» на лендинге.
 *
 * Хранится в опции kc_menu: плашка, разделы, примечание. Раздел — вкладка, заголовок, подпись, вид и блюда
 * строками «Название | Вес или цена | Описание». Разделы с одинаковой вкладкой — одна вкладка.
 * Надзаголовок, заголовок окна и PDF — те же поля, что в Настроить → «Окна» (theme_mod kc_menu_*).
 * Если разделов нет — окно показывает текст «Окно меню: текст» из Настроить → «Окна».
 */
defined('ABSPATH') || exit;

const KC_MENU_KINDS = [
	'list'  => 'Список блюд',
	'pick'  => 'На выбор (с ромбиками)',
	'extra' => 'Выделенный блок (допы)',
	'text'  => 'Текст абзацем',
];

/** Меню по умолчанию — то, что прислал отель 03.12.2026. */
function kc_menu_default(): array {
	return [
		'pill' => 'Входит в оба новогодних тарифа',
		'note' => 'За 14 дней до заезда сотрудник ресторана позвонит вам, чтобы согласовать блюда и рассадку.',
		'sections' => [
			['tab' => 'Холодные закуски', 'title' => 'Холодные закуски', 'sub' => 'на общий стол на 4 персоны', 'kind' => 'list', 'items' =>
				'Оливье из печеных овощей | Общий вес — 400 г' . "\n"
				. 'Сельдь под шубой | Общий вес — 400 г | Сельдь пряного посола, печёные свёкла, картофель и морковь с маринованным луком, яйцом и домашним майонезом.' . "\n"
				. 'Мясное ассорти | Общий вес — 400 г | Домашний куриный рулет, ростбиф из телятины, буженина по-уральски, томлённая в вине, грудинка домашняя подкопчённая.' . "\n"
				. 'Тарелка свежих овощей | Общий вес — 400 г' . "\n"
				. 'Фруктовое ассорти | Общий вес — 400 г | Сезонные фрукты (яблоко, виноград, апельсин, мандарин) посыпаются сахарной пудрой и украшаются листиками мяты.' . "\n"
				. 'Томаты конкассе | 250 г | Бланшированные томаты, нарезанные дольками, с базиликом, оливковым маслом, лимонным соком и чесночной пастой, подаются со сметаной и пылью из пармезана.' . "\n"
				. 'Бочковая сельдь с печеным картофелем в травах с чесноком | 200/150 г | Филе сельди пряного посола с печёным картофелем в травах с чесноком, зелёным луком и укропом.'],
			['tab' => 'Горячее и салаты', 'title' => 'Горячие закуски', 'sub' => '', 'kind' => 'list', 'items' =>
				'Тарталетки «Жюльен» с грибами и цыплёнком | 4 шт | Хрустящие тарталетки с цыплёнком, обжаренными шампиньонами, куриным филе в сливочном соусе.' . "\n"
				. 'Мини-пирожки | 4 шт'],
			['tab' => 'Горячее и салаты', 'title' => 'Салат', 'sub' => '1 на выбор', 'kind' => 'pick', 'items' =>
				'Цезарь с курицей' . "\n"
				. 'Салат с печёной свёклой, рукколой, сыром бри, цитрусовой заправкой посыпается дроблёным грецким орехом' . "\n"
				. 'Салат со слабосоленым лососем, миксом салата, печеным беби-картофелем, огурцом и соусом на основе греческого йогурта' . "\n"
				. 'Салат с ростбифом из телятины и печёным перцем'],
			['tab' => 'Горячее и салаты', 'title' => 'Горячее', 'sub' => '1 на выбор', 'kind' => 'pick', 'items' =>
				'Филе цыпленка в цитрусовом маринаде с тимьяном и овощами' . "\n"
				. 'Стейк из свиной шеи с картофельными дольками и авторским соусом' . "\n"
				. 'Особукко, томлённое с травами, с картофельным пюре'],
			['tab' => 'Напитки', 'title' => 'Напитки', 'sub' => '', 'kind' => 'text', 'items' =>
				'Бутылочка игристого, клюквенный морс 1 литр, узвар с мёдом 1 литр, лимонад 1 литр.' . "\n"
				. 'Можно принести свой крепкий алкоголь.'],
			['tab' => 'Дополнительно', 'title' => 'Дополнительно к 2-му пакету', 'sub' => '', 'kind' => 'extra', 'items' =>
				'Рыбная тарелка | +300 ₽ / чел | Ассорти из слабосолёного лосося, маринованного апельсином и укропом, филе масляной рыбы и копчёной форелью, с миксом зелени, прованскими оливками и лимоном.' . "\n"
				. 'Винетто тоннато | +230 ₽ / чел | Тонкие слайсы ростбифа из телятины, под кремовым соусом тоннато, печёным перцем, зернистой горчицей, розовым перцем, микрозеленью.' . "\n"
				. 'Сет брускет | 300 ₽ / чел | С ростбифом, запеченным перцем и томатами черри; с лососем и свежим огурцом; с рваной говядиной и маринованным луком; с томатной сальсой и гуакамоле.' . "\n"
				. 'Сырная палитра | +300 ₽ / чел | С виноградом, грецкими орехами, мёдом.' . "\n"
				. 'Севиче из креветок | +250 ₽ / чел | С томатами черри, виноградом в соусе унаги.' . "\n"
				. 'Тарталетки с красной икрой | 5 шт. 550 ₽'],
		],
	];
}

function kc_menu_data(): array {
	$v = get_option('kc_menu', null);
	$d = is_array($v) ? $v : kc_menu_default();
	$d += ['pill' => '', 'note' => '', 'sections' => []];
	return $d;
}

function kc_menu_has(): bool {
	return (bool) kc_menu_data()['sections'];
}

/** Неразрывные пробелы после коротких слов и между числом и единицей (как в остальных текстах сайта). */
function kc_menu_typo(string $s): string {
	$s = esc_html($s);
	$s = preg_replace('/(?<=^|[\s(«;])(в|во|с|со|и|из|на|по|к|у|о|а|за|до|от|под|без)\s+/iu', '$1&nbsp;', $s);
	$s = preg_replace('/(\d)\s+(?=(г|кг|мл|л|шт|чел|персон\p{L}*|литр\p{L}*|₽)(?!\p{L}))/u', '$1&nbsp;', $s);
	$s = preg_replace('/\s+—\s+/u', '&nbsp;— ', $s);
	return $s;
}

/** Строка блюда → [название, вес/цена, описание]. */
function kc_menu_item(string $line): array {
	$p = array_map('trim', explode('|', $line, 3));
	return [$p[0] ?? '', $p[1] ?? '', $p[2] ?? ''];
}

function kc_menu_section_html(array $s): string {
	$h = '';
	$kind = array_key_exists($s['kind'] ?? '', KC_MENU_KINDS) ? $s['kind'] : 'list';
	$h .= '<div class="kc-menu__sec' . ($kind === 'extra' ? ' kc-menu__sec--extra' : '') . '">';
	if (trim($s['title'] ?? '') !== '') $h .= '<h4 class="kc-menu__h">' . kc_menu_typo(trim($s['title'])) . '</h4>';
	if (trim($s['sub'] ?? '') !== '') $h .= '<p class="kc-menu__note">' . kc_menu_typo(trim($s['sub'])) . '</p>';
	$lines = array_values(array_filter(array_map('trim', preg_split('/\R/u', (string) ($s['items'] ?? ''))), 'strlen'));
	if ($kind === 'text') {
		if ($lines) $h .= '<p class="kc-menu__drinks">' . implode('<br>', array_map('kc_menu_typo', $lines)) . '</p>';
	} elseif ($lines) {
		$h .= '<ul class="kc-menu__list' . ($kind === 'pick' ? ' kc-menu__list--pick' : '') . '">';
		foreach ($lines as $line) {
			[$n, $w, $ds] = kc_menu_item($line);
			$h .= '<li><b>' . kc_menu_typo($n) . '</b>'
				. ($w !== '' ? '<span class="kc-menu__w">' . kc_menu_typo($w) . '</span>' : '')
				. ($ds !== '' ? '<i>' . kc_menu_typo($ds) . '</i>' : '') . '</li>';
		}
		$h .= '</ul>';
	}
	$h .= '</div>';
	return $h;
}

function kc_menu_html(): string {
	$d = kc_menu_data();
	$h = '<div class="kc-menu">';
	if ($d['pill'] !== '') $h .= '<p class="kc-menu__pill">' . kc_menu_typo($d['pill']) . '</p>';
	// Разделы с одной вкладкой собираются вместе (порядок вкладок — по первому разделу)
	$tabs = [];
	foreach ($d['sections'] as $s) {
		$tab = trim($s['tab'] ?? '') !== '' ? trim($s['tab']) : trim($s['title'] ?? '');
		$tabs[$tab][] = $s;
	}
	foreach ($tabs as $tab => $secs) {
		$h .= '<div class="kc-menu__tab" data-tab="' . esc_attr($tab) . '">';
		foreach ($secs as $s) $h .= kc_menu_section_html($s);
		$h .= '</div>';
	}
	$h .= '</div>';
	if ($d['note'] !== '') $h .= '<p>' . kc_menu_typo($d['note']) . '</p>';
	return $h;
}

/* ---------- Админка: «Меню банкета» ---------- */
add_action('admin_menu', function () {
	add_menu_page('Меню банкета', 'Меню банкета', 'edit_theme_options', 'kc-menu', 'kc_menu_admin_page', 'dashicons-food', 24);
});

function kc_menu_admin_section(string $i, array $s): void {
	$f = fn($k) => esc_attr('kc_menu[sections][' . $i . '][' . $k . ']');
	$v = fn($k) => (string) ($s[$k] ?? '');
	?>
	<fieldset class="kcm-sec">
		<div class="kcm-sec__bar">
			<strong class="kcm-sec__name"><?php echo esc_html($v('title') ?: 'Новый раздел'); ?></strong>
			<span>
				<button type="button" class="button kcm-up" title="Выше">↑</button>
				<button type="button" class="button kcm-down" title="Ниже">↓</button>
				<button type="button" class="button-link-delete kcm-del">Удалить раздел</button>
			</span>
		</div>
		<div class="kcm-grid">
			<label>Вкладка<input type="text" name="<?php echo $f('tab'); ?>" value="<?php echo esc_attr($v('tab')); ?>" placeholder="Как заголовок"></label>
			<label>Заголовок раздела<input type="text" class="kcm-title" name="<?php echo $f('title'); ?>" value="<?php echo esc_attr($v('title')); ?>"></label>
			<label>Подпись под заголовком<input type="text" name="<?php echo $f('sub'); ?>" value="<?php echo esc_attr($v('sub')); ?>" placeholder="Например: 1 на выбор"></label>
			<label>Вид<select name="<?php echo $f('kind'); ?>"><?php foreach (KC_MENU_KINDS as $k => $t) : ?><option value="<?php echo esc_attr($k); ?>"<?php selected($v('kind') ?: 'list', $k); ?>><?php echo esc_html($t); ?></option><?php endforeach; ?></select></label>
		</div>
		<label class="kcm-items">Блюда — по одному в строке: <code>Название | Вес или цена | Описание</code>
			<textarea name="<?php echo $f('items'); ?>" rows="<?php echo max(3, min(14, substr_count($v('items'), "\n") + 2)); ?>"><?php echo esc_textarea($v('items')); ?></textarea>
		</label>
	</fieldset>
	<?php
}

function kc_menu_admin_page(): void {
	if (!current_user_can('edit_theme_options')) return;
	$d = kc_menu_data();
	?>
	<div class="wrap kcm">
		<h1>Меню банкета</h1>
		<?php if (isset($_GET['saved'])) : ?><div class="notice notice-success is-dismissible"><p>Меню сохранено. <a href="<?php echo esc_url(home_url('/#banquet')); ?>" target="_blank">Открыть сайт</a> → «Посмотреть меню».</p></div><?php endif; ?>
		<p class="description">Это окно «Посмотреть меню» на лендинге. Разделы с одинаковой «Вкладкой» попадают на одну вкладку (порядок — как у разделов ниже).
			Вес или цену можно не указывать: <code>Цезарь с курицей</code>. Без веса, но с описанием: <code>Мини-пирожки | | Описание</code>.
			Вид «Текст абзацем» — строки выводятся абзацем по центру (как «Напитки»).</p>
		<form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
			<input type="hidden" name="action" value="kc_menu_save">
			<?php wp_nonce_field('kc_menu_save'); ?>
			<table class="form-table" role="presentation"><tbody>
				<tr><th><label for="kcm-eyebrow">Надзаголовок окна</label></th><td><input id="kcm-eyebrow" class="regular-text" type="text" name="kc_menu[eyebrow]" value="<?php echo esc_attr(wp_strip_all_tags(kc('menu_eyebrow'))); ?>"></td></tr>
				<tr><th><label for="kcm-title">Заголовок окна</label></th><td><input id="kcm-title" class="regular-text" type="text" name="kc_menu[title]" value="<?php echo esc_attr(wp_strip_all_tags(kc('menu_title'))); ?>"></td></tr>
				<tr><th><label for="kcm-pill">Плашка над меню</label></th><td><input id="kcm-pill" class="regular-text" type="text" name="kc_menu[pill]" value="<?php echo esc_attr($d['pill']); ?>"><p class="description">Пусто — плашки нет.</p></td></tr>
			</tbody></table>
			<h2>Разделы</h2>
			<div id="kcm-list">
				<?php foreach (array_values($d['sections']) as $i => $s) kc_menu_admin_section((string) $i, $s); ?>
			</div>
			<p><button type="button" class="button" id="kcm-add">+ Добавить раздел</button></p>
			<template id="kcm-tpl"><?php kc_menu_admin_section('__i__', ['kind' => 'list']); ?></template>
			<table class="form-table" role="presentation"><tbody>
				<tr><th><label for="kcm-note">Примечание под меню</label></th><td><textarea id="kcm-note" class="large-text" rows="2" name="kc_menu[note]"><?php echo esc_textarea($d['note']); ?></textarea></td></tr>
				<tr><th><label for="kcm-pdf">Ссылка на PDF меню</label></th><td><input id="kcm-pdf" class="regular-text" type="url" name="kc_menu[pdf]" value="<?php echo esc_attr(kc('menu_pdf')); ?>"><p class="description">Загрузите PDF в «Медиафайлы» и вставьте ссылку — в окне появится кнопка «Скачать меню». Пусто — кнопки нет.</p></td></tr>
			</tbody></table>
			<?php submit_button('Сохранить меню'); ?>
		</form>
	</div>
	<style>
		.kcm .kcm-sec{background:#fff;border:1px solid #dcdcde;border-radius:6px;padding:12px 16px 16px;margin:0 0 14px;max-width:980px}
		.kcm .kcm-sec__bar{display:flex;justify-content:space-between;align-items:center;gap:12px;margin-bottom:10px}
		.kcm .kcm-sec__name{font-size:15px}
		.kcm .kcm-sec__bar .button{min-width:32px}
		.kcm .kcm-sec__bar .kcm-del{margin-left:10px}
		.kcm .kcm-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:10px;margin-bottom:10px}
		.kcm label{display:flex;flex-direction:column;gap:4px;font-weight:600}
		.kcm .kcm-grid input,.kcm .kcm-grid select{width:100%;max-width:none;font-weight:400}
		.kcm .kcm-items textarea{width:100%;font-family:inherit;font-weight:400;line-height:1.5}
		.kcm .kcm-items code{font-weight:400}
		@media (max-width:900px){.kcm .kcm-grid{grid-template-columns:1fr 1fr}}
	</style>
	<script>
	(function () {
		var list = document.getElementById('kcm-list'), tpl = document.getElementById('kcm-tpl'), n = Date.now();
		document.getElementById('kcm-add').addEventListener('click', function () {
			var div = document.createElement('div');
			div.innerHTML = tpl.innerHTML.replace(/__i__/g, 'n' + (n++));
			var sec = div.firstElementChild; list.appendChild(sec);
			sec.querySelector('input').focus();
		});
		list.addEventListener('click', function (e) {
			var sec = e.target.closest('.kcm-sec'); if (!sec) return;
			if (e.target.classList.contains('kcm-del')) { if (confirm('Удалить раздел «' + (sec.querySelector('.kcm-title').value || 'без названия') + '»?')) sec.remove(); }
			if (e.target.classList.contains('kcm-up') && sec.previousElementSibling) list.insertBefore(sec, sec.previousElementSibling);
			if (e.target.classList.contains('kcm-down') && sec.nextElementSibling) list.insertBefore(sec.nextElementSibling, sec);
		});
		list.addEventListener('input', function (e) {
			if (e.target.classList.contains('kcm-title')) e.target.closest('.kcm-sec').querySelector('.kcm-sec__name').textContent = e.target.value || 'Новый раздел';
		});
	})();
	</script>
	<?php
}

add_action('admin_post_kc_menu_save', function () {
	if (!current_user_can('edit_theme_options')) wp_die('Нет прав.', 403);
	check_admin_referer('kc_menu_save');
	$in = wp_unslash($_POST['kc_menu'] ?? []);
	$in = is_array($in) ? $in : [];
	$sections = [];
	foreach ((array) ($in['sections'] ?? []) as $s) {
		if (!is_array($s)) continue;
		$row = [
			'tab'   => sanitize_text_field($s['tab'] ?? ''),
			'title' => sanitize_text_field($s['title'] ?? ''),
			'sub'   => sanitize_text_field($s['sub'] ?? ''),
			'kind'  => array_key_exists($s['kind'] ?? '', KC_MENU_KINDS) ? $s['kind'] : 'list',
			'items' => trim(sanitize_textarea_field($s['items'] ?? '')),
		];
		if ($row['title'] === '' && $row['items'] === '') continue; // пустой раздел не сохраняем
		$sections[] = $row;
	}
	update_option('kc_menu', [
		'pill'     => sanitize_text_field($in['pill'] ?? ''),
		'note'     => sanitize_textarea_field($in['note'] ?? ''),
		'sections' => $sections,
	], false);
	set_theme_mod('kc_menu_eyebrow', sanitize_text_field($in['eyebrow'] ?? ''));
	set_theme_mod('kc_menu_title', sanitize_text_field($in['title'] ?? ''));
	set_theme_mod('kc_menu_pdf', esc_url_raw($in['pdf'] ?? ''));
	wp_safe_redirect(admin_url('admin.php?page=kc-menu&saved=1'));
	exit;
});
