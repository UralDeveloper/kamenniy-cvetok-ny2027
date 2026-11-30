<?php
/**
 * Редактор страниц (Gutenberg): стили темы на холсте, стили кнопок, паттерны разделов
 * и два своих блока — «Карусель номеров» и «Календарь афиши» (их содержимое — из разделов админки).
 * Сама страница собирается из стандартных блоков — см. inc/native.php.
 */
defined('ABSPATH') || exit;

add_filter('block_categories_all', function ($cats) {
	array_unshift($cats, ['slug' => 'kc', 'title' => 'Каменный цветок', 'icon' => null]);
	return $cats;
});

/* ---------- Свои блоки: данные из «Номера» и «Афиша» ---------- */
add_action('init', function () {
	wp_register_script('kc-blocks', KC_URI . '/assets/js/blocks.js',
		['wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-server-side-render', 'wp-hooks', 'wp-dom-ready'],
		filemtime(KC_DIR . '/assets/js/blocks.js'), true);
	wp_add_inline_script('kc-blocks', 'window.KC_ED=' . wp_json_encode([
		'rooms'  => admin_url('edit.php?post_type=kc_room'),
		'afisha' => admin_url('edit.php?post_type=kc_day'),
		'site'   => admin_url('customize.php?autofocus[panel]=kc_page'),
		'tl'     => admin_url('customize.php?autofocus[section]=kc_booking'),
	], JSON_UNESCAPED_SLASHES) . ';', 'before');

	$common = ['api_version' => 3, 'category' => 'kc', 'editor_script' => 'kc-blocks',
		'supports' => ['html' => false, 'multiple' => false, 'reusable' => false, 'className' => false, 'customClassName' => false]];
	register_block_type('kc/rooms', $common + [
		'title'           => 'Карусель номеров',
		'description'     => 'Карточки номеров из раздела «Номера» админки.',
		'icon'            => 'admin-home',
		'attributes'      => [
			'btnMore' => ['type' => 'string', 'default' => 'Подробнее'],
			'btnBook' => ['type' => 'string', 'default' => 'Выбрать номер'],
		],
		'render_callback' => fn($a) => kc_rooms_block((array) $a),
	]);
	register_block_type('kc/afisha', $common + [
		'title'           => 'Календарь афиши',
		'description'     => 'Вкладки дней и события из раздела «Афиша» админки.',
		'icon'            => 'calendar-alt',
		'render_callback' => fn() => kc_afisha_block(),
	]);

	register_block_type('kc/tl-form', $common + [
		'title'           => 'Форма TravelLine',
		'description'     => 'Строка поиска в стиле сайта (даты, гости, «Найти номер») — ведёт в модуль TravelLine; или модуль бронирования TravelLine целиком.',
		'icon'            => 'search',
		'attributes'      => ['mode' => ['type' => 'string', 'default' => 'search']],
		'render_callback' => fn($a) => kc_tl_block((array) $a),
	]);

	// Стили кнопки (панель «Стили»): классы темы btn--gold, btn--glass, btn--outline, btn--pine
	foreach (['gold' => 'Золотая', 'glass' => 'Прозрачная', 'line' => 'Контурная', 'pine' => 'Тёмная'] as $name => $label) {
		register_block_style('core/button', ['name' => $name, 'label' => $label, 'is_default' => $name === 'pine']);
	}
});

function kc_is_rest(): bool {
	return defined('REST_REQUEST') && REST_REQUEST;
}

/** Карусель номеров: карточки + точки. На сайте вставляется в раздел как есть. */
function kc_rooms_block(array $a): string {
	$rooms = kc_get_rooms();
	if (!$rooms) {
		return kc_is_rest() ? '<div class="kc-ph"><b>Карусель номеров</b><br>Нет опубликованных номеров — добавьте их в разделе «Номера». На сайте раздел скрыт.</div>' : '';
	}
	$more = wp_kses_post($a['btnMore'] ?? 'Подробнее');
	$book = wp_kses_post($a['btnBook'] ?? 'Выбрать номер');
	ob_start(); ?>
<div class="carousel" id="roomsCarousel" tabindex="0" aria-label="Карусель номеров">
      <ul class="carousel__track">
        <?php foreach ($rooms as $r) :
          $slug = esc_attr($r['slug']);
          $cover = $r['photos'][$r['cover']]['s'] ?? '';
          $np = count($r['photos']);
        ?>
        <li class="room">
          <button class="room__media" type="button" data-room="<?php echo $slug; ?>" aria-label="<?php echo esc_attr(wp_strip_all_tags($r['name'])); ?>: фото и описание">
            <?php if ($cover) : ?><img src="<?php echo esc_url($cover); ?>" alt="<?php echo esc_attr(wp_strip_all_tags($r['name'])); ?>" loading="lazy" width="640" height="427"><?php endif; ?>
            <?php if ($np) : ?><span class="room__count"><?php echo (int) $np; ?> фото</span><?php endif; ?>
          </button>
          <div class="room__body"><h3><?php echo wp_kses_post($r['cardTitle']); ?></h3>
          <p class="room__desc"><?php echo wp_kses_post($r['short']); ?></p>
          <p class="room__meta">
            <?php if ($r['guests']) : ?><span><?php echo kc_icon('users'); ?>до&nbsp;<?php echo (int) $r['guests'] . ' ' . kc_plural($r['guests'], 'гостя', 'гостей', 'гостей'); ?></span><?php endif; ?>
            <?php if ($r['area'] !== '') : ?><span><?php echo kc_icon('area'); ?><?php echo esc_html($r['area']); ?>&nbsp;м²</span><?php endif; ?>
            <?php if ($r['rooms']) : ?><span><?php echo kc_icon('bed'); ?><?php echo (int) $r['rooms']; ?>&nbsp;<?php echo esc_html($r['roomsWord']); ?></span><?php endif; ?>
          </p>
          <div class="room__acts">
            <button class="btn btn--outline" type="button" data-room="<?php echo $slug; ?>" data-goal="ny_room_view"><?php echo $more; ?></button>
            <a class="btn btn--pine" data-book="room:<?php echo $slug; ?>" data-goal="ny_book_room" href="<?php echo esc_url(kc_booking_url('room:' . $r['slug'])); ?>"><?php echo $book; ?></a>
          </div></div>
        </li>
        <?php endforeach; ?>
      </ul>
    </div>
    <div class="carousel__dots" id="roomsDots" aria-hidden="true"></div>
<?php
	$html = trim(ob_get_clean());
	if (kc_is_rest()) return kc_editor_sprite() . '<div class="kc-dyn">' . $html . '</div>';
	return '<!--kc-raw-->' . $html . '<!--/kc-raw-->';
}

/** Календарь афиши: вкладки дней строит main.js из данных раздела «Афиша». */
function kc_afisha_block(): string {
	if (kc_is_rest()) {
		$n = count(kc_afisha_for_js());
		return '<div class="kc-ph"><b>Календарь афиши</b><br>' . ($n
			? esc_html("Дней в афише: $n. Вкладки дней и события появятся здесь на сайте; правятся в разделе «Афиша».")
			: 'Нет дней афиши — добавьте их в разделе «Афиша». На сайте раздел скрыт.') . '</div>';
	}
	return '<!--kc-raw--><div class="days" role="tablist" aria-label="Дни афиши" id="days"></div>
    <div class="day-panel" id="dayPanel" role="tabpanel" aria-live="polite"></div><!--/kc-raw-->';
}

/* ---------- TravelLine: форма поиска / бронирования ---------- */
/**
 * Контейнер для модуля TravelLine. Сам модуль (iframe) подгружает их скрипт loader.js —
 * тот же код установки, что на kamenniy-cvetok.ru; код интеграции — в настройках «Бронирование».
 */
function kc_tl_block(array $a): string {
	$mode = in_array($a['mode'] ?? '', ['booking', 'search-tl'], true) ? $a['mode'] : 'search';
	$ctx = trim((string) kc('tl_context'));
	if ($mode === 'search') {
		// Своя форма: на сайте и в редакторе одна и та же разметка
		if (!kc_is_rest() && $ctx !== '') $GLOBALS['kc_tl_embeds']['context'] = true;
		return '<!--kc-raw-->' . kc_tl_search_form() . '<!--/kc-raw-->';
	}
	if (kc_is_rest()) {
		if ($ctx === '') {
			return '<div class="kc-ph"><b>Форма TravelLine</b><br>Не указан код интеграции: Внешний вид → Настроить → «Бронирование, акция, заявки». На сайте форма не выводится.</div>';
		}
		if ($mode === 'booking') {
			return '<div class="kc-ph"><b>Форма бронирования TravelLine</b><br>Здесь на сайте откроется модуль бронирования целиком: номера, тарифы, цены и оплата.</div>';
		}
		return '<div class="kc-ph"><b>Строка поиска TravelLine (оригинальный вид)</b><br>На сайте здесь будет виджет TravelLine в его собственном оформлении.</div>';
	}
	if ($ctx === '') return '';
	$embed = $mode === 'booking' ? 'booking' : 'search';
	$GLOBALS['kc_tl_embeds'][$embed] = true;
	$id = $embed === 'booking' ? 'tl-booking-form' : 'tl-search-form';
	$cls = $embed === 'booking' ? '' : ' class="tl-container"';
	return '<!--kc-raw--><div id="' . $id . '"' . $cls . '><noindex><a href="https://www.travelline.ru/products/tl-hotel/" rel="nofollow" target="_blank">TravelLine</a></noindex></div><!--/kc-raw-->';
}

/** Адрес, куда ведёт поиск: своя страница с модулем бронирования TravelLine, иначе — адрес модуля из настроек. */
function kc_tl_booking_url(): string {
	$page = get_page_by_path('booking');
	if ($page && $page->post_status === 'publish' && has_block('kc/tl-form', $page)) return (string) get_permalink($page);
	return (string) kc('bk_base');
}

/**
 * Даты, на которые можно бронировать с сайта: дни из «Афиши» (первый — самый ранний заезд,
 * последний — самый поздний выезд). Дни с отметкой «Заезд и выезд невозможны» — в stop.
 * Нет афиши — пустой массив (ограничений нет, кроме прошедших дат).
 */
function kc_tl_window(): array {
	$days = function_exists('kc_afisha_for_js') ? kc_afisha_for_js() : [];
	$ds = array_values(array_filter(array_column($days, 'd'), fn($d) => preg_match('/^\d{4}-\d{2}-\d{2}$/', $d)));
	sort($ds);
	if (count($ds) < 2) return [];
	$stop = array_values(array_column(array_filter($days, fn($d) => !empty($d['stop'])), 'd'));
	return ['from' => $ds[0], 'to' => end($ds), 'stop' => $stop];
}

/** «31 декабря, чт» */
function kc_tl_date_label(string $ymd): string {
	static $m = ['января', 'февраля', 'марта', 'апреля', 'мая', 'июня', 'июля', 'августа', 'сентября', 'октября', 'ноября', 'декабря'];
	static $w = ['вс', 'пн', 'вт', 'ср', 'чт', 'пт', 'сб'];
	$t = strtotime($ymd . ' 12:00:00 UTC');
	return (int) gmdate('j', $t) . ' ' . $m[(int) gmdate('n', $t) - 1] . ', ' . $w[(int) gmdate('w', $t)];
}

function kc_tl_plural(int $n, string $one, string $few, string $many): string {
	$n10 = $n % 10; $n100 = $n % 100;
	return $n . ' ' . ($n10 === 1 && $n100 !== 11 ? $one : ($n10 >= 2 && $n10 <= 4 && ($n100 < 10 || $n100 >= 20) ? $few : $many));
}

/**
 * Строка поиска номеров в стиле сайта. Переходит в модуль бронирования TravelLine с теми же
 * параметрами, что и их виджет: ?date=ГГГГ-ММ-ДД&nights=N&adults=N&children-age=5;7.
 * Без JS форма тоже работает (уходят дата заезда, ночи и взрослые).
 */
function kc_tl_search_form(): string {
	$today  = wp_date('Y-m-d');
	$tour   = (string) kc('bk_tour_date');
	$nights = max(1, min(30, (int) kc('bk_nights') ?: 1));
	$adults = max(1, min(9, (int) kc('bk_adults') ?: 2));
	$day    = fn(string $d, int $n) => gmdate('Y-m-d', strtotime($d . ' 12:00:00 UTC') + $n * DAY_IN_SECONDS);
	$win    = kc_tl_window();
	if ($win && $win['to'] <= $today) $win = []; // даты афиши прошли — без ограничений
	$min_in = $win ? max($today, $win['from']) : $today;
	$max_in = $win ? $day($win['to'], -1) : '';
	$stop   = $win ? $win['stop'] : [];
	$can_in = fn(string $d) => $d >= $min_in && (!$max_in || $d <= $max_in) && !in_array($d, $stop, true);
	$tour_ok = preg_match('/^\d{4}-\d{2}-\d{2}$/', $tour) && $can_in($tour);
	$in = $tour_ok ? $tour : $min_in;
	while (!$can_in($in) && $max_in && $in < $max_in) $in = $day($in, 1);
	$out = $day($in, $nights);
	if ($win && $out > $win['to']) $out = $win['to'];
	while (in_array($out, $stop, true) && $win && $out < $win['to']) $out = $day($out, 1);
	$nights = (int) round((strtotime($out) - strtotime($in)) / DAY_IN_SECONDS);
	$p = [
		'date'     => (string) kc('bk_p_date') ?: 'date',
		'nights'   => (string) kc('bk_p_nights') ?: 'nights',
		'adults'   => (string) kc('bk_p_adults') ?: 'adults',
		'children' => (string) kc('bk_p_children') ?: 'children-age',
	];
	$min_out = $day($min_in, 1);
	$cal = kc_icon('cal');
	ob_start(); ?>
<form class="tls" action="<?php echo esc_url(kc_tl_booking_url()); ?>" method="get" data-tls data-p="<?php echo esc_attr(wp_json_encode($p)); ?>" data-goal-submit="ny_search" data-tour="<?php echo esc_attr(wp_json_encode(['date' => $tour_ok ? $tour : '', 'nights' => max(1, (int) kc('bk_nights'))])); ?>" data-win="<?php echo esc_attr(wp_json_encode($win ?: new stdClass())); ?>">
	<div class="tls__head">
		<p class="tls__title">Найдите свой номер</p>
		<p class="tls__sub">Цены и свободные номера — онлайн, без посредников</p>
	</div>
	<div class="tls__f tls__f--in">
		<button type="button" class="tls__dbtn" data-cal="in" aria-haspopup="dialog" aria-expanded="false" aria-controls="tls-cal">
			<span class="tls__lbl">Заезд</span>
			<span class="tls__val" data-show="in"><?php echo esc_html(kc_tl_date_label($in)); ?></span>
			<?php echo $cal; // phpcs:ignore ?>
		</button>
		<input class="tls__date" type="date" name="<?php echo esc_attr($p['date']); ?>" value="<?php echo esc_attr($in); ?>" min="<?php echo esc_attr($min_in); ?>"<?php echo $max_in ? ' max="' . esc_attr($max_in) . '"' : ''; ?> required aria-label="Дата заезда" data-in>
	</div>
	<div class="tls__f tls__f--out">
		<button type="button" class="tls__dbtn" data-cal="out" aria-haspopup="dialog" aria-expanded="false" aria-controls="tls-cal">
			<span class="tls__lbl">Выезд <i data-show="nights"><?php echo esc_html(kc_tl_plural($nights, 'ночь', 'ночи', 'ночей')); ?></i></span>
			<span class="tls__val" data-show="out"><?php echo esc_html(kc_tl_date_label($out)); ?></span>
			<?php echo $cal; // phpcs:ignore ?>
		</button>
		<input class="tls__date" type="date" value="<?php echo esc_attr($out); ?>" min="<?php echo esc_attr($min_out); ?>"<?php echo $win ? ' max="' . esc_attr($win['to']) . '"' : ''; ?> required aria-label="Дата выезда" data-out>
	</div>
	<div class="tls__cal" id="tls-cal" role="dialog" aria-label="Даты заезда и выезда" hidden></div>
	<input type="hidden" name="<?php echo esc_attr($p['nights']); ?>" value="<?php echo esc_attr((string) $nights); ?>" data-nights>
	<input type="hidden" name="<?php echo esc_attr($p['adults']); ?>" value="<?php echo esc_attr((string) $adults); ?>" data-adults>
	<input type="hidden" name="<?php echo esc_attr($p['children']); ?>" value="" disabled data-children>
	<div class="tls__f tls__f--g">
		<button type="button" class="tls__gbtn" aria-haspopup="dialog" aria-expanded="false" aria-controls="tls-guests">
			<span class="tls__lbl">Гости</span>
			<span class="tls__val" data-show="guests"><?php echo esc_html(kc_tl_plural($adults, 'взрослый', 'взрослых', 'взрослых')); ?></span>
			<?php echo kc_icon('users'); // phpcs:ignore ?>
		</button>
		<div class="tls__pop" id="tls-guests" role="dialog" aria-label="Гости" hidden>
			<div class="tls__row">
				<span class="tls__rl">Взрослые</span>
				<span class="tls__step">
					<button type="button" data-step="adults" data-d="-1" aria-label="Меньше взрослых"></button>
					<output data-count="adults"><?php echo (int) $adults; ?></output>
					<button type="button" data-step="adults" data-d="1" aria-label="Больше взрослых" class="is-plus"></button>
				</span>
			</div>
			<div class="tls__row">
				<span class="tls__rl">Дети <small>до 12 лет</small></span>
				<span class="tls__step">
					<button type="button" data-step="kids" data-d="-1" aria-label="Меньше детей" disabled></button>
					<output data-count="kids">0</output>
					<button type="button" data-step="kids" data-d="1" aria-label="Больше детей" class="is-plus"></button>
				</span>
			</div>
			<div class="tls__ages" data-ages></div>
			<button type="button" class="btn btn--pine btn--sm btn--block tls__done">Готово</button>
		</div>
	</div>
	<button type="submit" class="btn btn--gold btn--lg tls__go">Найти номер <?php echo kc_icon('arrow'); // phpcs:ignore ?></button>
</form>
<?php
	return (string) ob_get_clean();
}

/** Загрузчик TravelLine — только на страницах, где есть форма. */
add_action('wp_footer', function () {
	$embeds = $GLOBALS['kc_tl_embeds'] ?? [];
	if ($embeds) kc_tl_loader($embeds);
}, 30);

/** Скрипт-загрузчик TravelLine (код из личного кабинета) с очередью команд. */
function kc_tl_loader(array $embeds): void {
	$ctx = trim((string) kc('tl_context'));
	if ($ctx === '') return;
	$q = [['setContext', $ctx, 'ru']];
	if (!empty($embeds['booking'])) $q[] = ['embed', 'booking-form', ['container' => 'tl-booking-form']];
	if (!empty($embeds['search'])) $q[] = ['embed', 'search-form', ['container' => 'tl-search-form']];
	?>
<script>
(function (w) {
  var q = <?php echo wp_json_encode($q, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
  var h = ["ru-ibe.tlintegration.ru", "ibe.tlintegration.ru", "ibe.tlintegration.com"];
  var t = w.travelline = (w.travelline || {}), ti = t.integration = (t.integration || {});
  ti.__cq = ti.__cq ? ti.__cq.concat(q) : q;
  if (!ti.__loader) {
    ti.__loader = true;
    var d = w.document, c = d.getElementsByTagName("head")[0] || d.getElementsByTagName("body")[0];
    function e(s, f) { return function () { w.TL || (c.removeChild(s), f()); }; }
    (function l(h) {
      if (0 === h.length) return;
      var s = d.createElement("script");
      s.async = true; s.src = "https://" + h[0] + "/integration/loader.js";
      s.onerror = s.onload = e(s, function () { l(h.slice(1, h.length)); });
      c.appendChild(s);
    })(h);
  }
})(window);
</script>
	<?php
}

/**
 * Адрес модуля бронирования для окна на лендинге: страница «Бронирование» в режиме ?kc_embed=1
 * (только модуль TravelLine, без шапки и подвала). Пусто — окна нет, кнопки ведут по ссылкам как раньше.
 */
function kc_tl_embed_url(): string {
	if (trim((string) kc('tl_context')) === '') return '';
	$page = get_page_by_path('booking');
	if (!$page || $page->post_status !== 'publish' || !has_block('kc/tl-form', $page)) return '';
	return add_query_arg('kc_embed', '1', get_permalink($page));
}

/** Страница «Бронирование» с ?kc_embed=1 — голый документ с модулем TravelLine для окна на лендинге. */
add_action('template_redirect', function () {
	if (empty($_GET['kc_embed']) || !is_page()) return; // phpcs:ignore WordPress.Security.NonceVerification
	$page = get_page_by_path('booking');
	if (!$page || get_queried_object_id() !== $page->ID || trim((string) kc('tl_context')) === '') return;
	header('X-Robots-Tag: noindex, nofollow');
	?><!doctype html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title><?php echo esc_html(get_the_title($page)); ?></title>
<style>
html,body{margin:0;background:#fff}
body{padding:8px 0 24px}
/* Плашки акций TravelLine уже есть на основной странице — в окне не дублируем */
.tl-widgets-container,.x-tl-booking-widget-container{display:none!important}
</style>
</head>
<body>
<div id="tl-booking-form"><noindex><a href="https://www.travelline.ru/products/tl-hotel/" rel="nofollow" target="_blank">TravelLine</a></noindex></div>
<script>
/* Сообщаем окну на лендинге, что модуль загрузился, — оно убирает заставку */
(function () {
  var box = document.getElementById('tl-booking-form'), done = false;
  function ready() { if (done) return; done = true; try { parent.postMessage('kc-tl-ready', location.origin); } catch (e) {} }
  new MutationObserver(function () {
    var f = box.querySelector('iframe');
    if (f && !f.kcSeen) { f.kcSeen = true; f.addEventListener('load', ready); setTimeout(ready, 4000); }
  }).observe(box, { childList: true, subtree: true });
  setTimeout(ready, 12000);
})();
</script>
<?php kc_tl_loader(['booking' => true]); ?>
</body>
</html>
<?php
	exit;
});

/** Спрайт иконок для превью карусели в редакторе (на сайте он в шапке). */
function kc_editor_sprite(): string {
	static $done = false;
	if ($done) return '';
	$done = true;
	ob_start();
	get_template_part('template-parts/icons');
	return ob_get_clean();
}

/* ---------- Паттерны: каждый раздел и страница целиком ---------- */
add_action('init', function () {
	// паттерны нужны только редактору (админка и REST-запросы)
	$uri = (string) ($_SERVER['REQUEST_URI'] ?? '');
	if (!is_admin() && !str_contains($uri, '/wp-json/') && !isset($_GET['rest_route']) && !(defined('WP_CLI') && WP_CLI)) return;
	register_block_pattern_category('kc', ['label' => 'Каменный цветок']);
	foreach (kc_native_sections() as $sid => $fn) {
		$sec = kc_fields()[$sid];
		register_block_pattern('kc/' . $sid, [
			'title'       => 'Раздел: ' . $sec['title'],
			'description' => $sec['desc'] ?? '',
			'categories'  => ['kc'],
			'content'     => kc_native_section_markup($sid),
		]);
	}
	register_block_pattern('kc/landing', [
		'title'       => 'Лендинг «Новый год 2027» целиком',
		'description' => 'Все разделы страницы по порядку.',
		'categories'  => ['kc'],
		'postTypes'   => ['page'],
		'blockTypes'  => ['core/post-content'],
		'content'     => kc_default_page_content(),
	]);
}, 20);

/* ---------- Стили темы внутри холста редактора ---------- */
// Только внутрь холста (iframe): снаружи стили темы испортили бы интерфейс WordPress
add_action('enqueue_block_assets', function () {
	if (!is_admin() || wp_should_load_block_editor_scripts_and_styles()) return;
	wp_enqueue_style('kc-fonts', 'https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,500;0,600;0,700;1,500;1,600&family=Golos+Text:wght@400;500;600;700&display=swap', [], null);
	wp_enqueue_style('kc-main', KC_URI . '/assets/css/main.css', [], filemtime(KC_DIR . '/assets/css/main.css'));
	wp_enqueue_style('kc-editor', KC_URI . '/assets/css/editor.css', ['kc-main'], filemtime(KC_DIR . '/assets/css/editor.css'));
	wp_add_inline_style('kc-editor', kc_editor_dynamic_css());
});

/**
 * CSS холста, который выводится из файлов темы: значки-пометки ico-* (маски из спрайта)
 * и стили кнопок (правила .btn/.btn--* из main.css для обёртки блока «Кнопка»).
 */
function kc_editor_dynamic_css(): string {
	$key = 'kc_editor_css_' . md5(filemtime(KC_DIR . '/assets/css/main.css') . filemtime(KC_DIR . '/template-parts/icons.php') . filemtime(__FILE__) . count(kc_get_rooms()) . kc('phone1') . kc('phone2'));
	$css = get_transient($key);
	if ($css !== false) return $css;

	// Иконки: базовый вид значка-пометки, затем форма каждого значка из спрайта
	// значок в конце кнопки рисуется на её ссылке: ::after обёртки блока занят рамкой выделения редактора
	$css = '.editor-styles-wrapper [class*="ico-"]::before,.editor-styles-wrapper :not(.wp-block-button)[class*="ico-end-"]::after,.editor-styles-wrapper .wp-block-button[class*="ico-end-"]>.wp-block-button__link::after{display:inline-block;flex:none;width:1.15em;height:1.15em;vertical-align:-.2em;background-color:currentColor}' . "\n";
	$sprite = (string) file_get_contents(KC_DIR . '/template-parts/icons.php');
	preg_match_all('~<symbol id="i-([\w-]+)" viewBox="([^"]+)">(.*?)</symbol>~s', $sprite, $mm, PREG_SET_ORDER);
	foreach ($mm as [, $name, $vb, $body]) {
		$svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="' . $vb . '">' . str_replace('currentColor', '#000', $body) . '</svg>';
		$url = 'url("data:image/svg+xml,' . rawurlencode($svg) . '")';
		$css .= ".editor-styles-wrapper .ico-$name::before,.editor-styles-wrapper :not(.wp-block-button).ico-end-$name::after,.editor-styles-wrapper .wp-block-button.ico-end-$name>.wp-block-button__link::after{content:\"\";-webkit-mask:$url center/contain no-repeat;mask:$url center/contain no-repeat}\n";
	}
	// Правила main.css, переписанные под разметку блоков в редакторе:
	//   .btn → обёртка блока «Кнопка», .btn--gold → стиль «Золотая»…;
	//   dt/dd/b/span/li… → также элементы с пометкой as-dt, as-dd…;
	//   svg → значок-пометка ico-* (псевдоэлемент; цвет значка = цвет фона маски).
	$map = ['gold' => 'gold', 'glass' => 'glass', 'outline' => 'line', 'pine' => 'pine'];
	$ico = ':is([class*="ico-"])';
	$rewrite = function (string $sel) use ($map, $ico): array {
		$out = []; $is_svg = false;
		foreach (explode(',', $sel) as $s) {
			$s = trim($s);
			if (preg_match('/^(dl|dt|dd|b|span|li|ul|div)$/', $s)) { // сброс по тегу — без веса, чтобы не перебивать правила разделов
				$out[] = '~:where(.editor-styles-wrapper) :where(' . $s . ($s === 'b' ? ',strong' : '') . ',.as-' . $s . ')';
				continue;
			}
			$o = preg_replace_callback('/\.btn--(gold|glass|outline|pine)(?![\w-])/', fn($m) => '.is-style-' . $map[$m[1]], $s);
			$o = preg_replace('/\.btn(?![\w-])/', '.wp-block-button', $o);
			$o = preg_replace_callback('/(?<![\w.#:\[(-])(dl|dt|dd|b|span|li|ul|div)(?![\w-])/', fn($m) => ':is(' . $m[1] . ($m[1] === 'b' ? ',strong' : '') . ',.as-' . $m[1] . ')', $o);
			if (preg_match('/^(.*?)(\s+|>)svg(:\w+)?$/', $o, $m)) {
				$is_svg = true;
				$pre = $m[1] . ($m[3] ?? '');
				foreach (['::before', '::after'] as $pe) { $out[] = "$pre $ico$pe"; $out[] = "$pre$ico$pe"; }
				continue;
			}
			if (str_contains($o, 'svg')) continue;
			if ($o !== $s) $out[] = $o;
		}
		return [array_map(fn($x) => $x[0] === '~' ? substr($x, 1) : '.editor-styles-wrapper ' . $x, $out), $is_svg];
	};
	$walk = function (string $chunk) use ($rewrite): string {
		$o = '';
		preg_match_all('~([^{}]+)\{([^{}]*)\}~', $chunk, $rr, PREG_SET_ORDER);
		foreach ($rr as [, $sel, $body]) {
			$sel = trim($sel);
			if ($sel === '' || $sel[0] === '@' || str_contains($sel, '::')) continue;
			// редактор ставит каждому блоку position:relative — возвращаем позиционирование из темы
			if (preg_match('/(?:^|;)\s*position:\s*(absolute|sticky|static)/', $body, $pm)) {
				$o .= '.editor-styles-wrapper :is(' . $sel . ').block-editor-block-list__block{position:' . $pm[1] . "}\n";
			}
			[$sels, $is_svg] = $rewrite($sel);
			if (!$sels) continue;
			if ($is_svg) { // у значка-маски цвет — это фон; рамки, фон и отступы значка не переносим
				$decl = [];
				foreach (explode(';', $body) as $d) {
					if (!str_contains($d, ':')) continue;
					[$k, $v] = array_map('trim', explode(':', $d, 2));
					if ($k === 'color') $decl[] = "background-color:$v";
					elseif (in_array($k, ['width', 'height', 'margin-top', 'margin-bottom', 'margin-right', 'margin-left', 'transform', 'transition', 'opacity'], true)) $decl[] = "$k:$v";
				}
				if (!$decl) continue;
				$body = implode(';', $decl);
			}
			$o .= implode(',', $sels) . "{{$body}}\n";
		}
		return $o;
	};
	$main = (string) file_get_contents(KC_DIR . '/assets/css/main.css');
	$media = '';
	$rest = preg_replace_callback('~@media([^{]+)\{((?:[^{}]*\{[^{}]*\})*\s*)\}~', function ($m) use ($walk, &$media) {
		$in = $walk($m[2]);
		if ($in !== '') $media .= '@media' . $m[1] . "{\n$in}\n";
		return '';
	}, $main);
	$css .= $walk($rest) . $media;
	// телефоны после «Остались вопросы?» в финальном разделе
	$ph = trim(kc('phone1') . (kc('phone2') ? ' · ' . kc('phone2') : ''));
	$css .= '.editor-styles-wrapper .final__phones::after{content:" ' . addcslashes($ph, '"\\') . '";color:var(--gold-2)}' . "\n";
	// подпись «N категорий номеров —» перед текстом в разделе «Номера»
	$n = count(kc_get_rooms());
	$css .= '.editor-styles-wrapper .kc-rooms-count::before{content:"' . $n . '\00a0' . kc_plural($n, 'категория', 'категории', 'категорий') . ' номеров\00a0— "}' . "\n";
	set_transient($key, $css, DAY_IN_SECONDS);
	return $css;
}

/* ---------- Лендинг: страница из разделов «Каменный цветок» ---------- */
function kc_is_landing($post = null): bool {
	if ($post === null && !is_singular()) return is_front_page(); // главная без статической страницы — набор по умолчанию
	$post = get_post($post);
	return $post && str_contains((string) $post->post_content, 'kc-sec');
}
