<?php
/**
 * Тема: поддержка, стили/скрипты, меню, SEO-теги, аналитика, почта.
 */
defined('ABSPATH') || exit;

add_action('after_setup_theme', function () {
	add_theme_support('title-tag');
	add_theme_support('post-thumbnails');
	add_theme_support('html5', ['script', 'style', 'gallery', 'caption', 'search-form']);
	add_image_size('kc-room-s', 640, 427, true); // карточки и миниатюры номеров
	register_nav_menus(['primary' => 'Меню в шапке (разделы страницы)']);
});

/* ---------- Стили и скрипты ---------- */
add_action('wp_enqueue_scripts', function () {
	wp_enqueue_style('kc-fonts', 'https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,500;0,600;0,700;1,500;1,600&family=Golos+Text:wght@400;500;600;700&display=swap', [], null);
	wp_enqueue_style('kc-main', KC_URI . '/assets/css/main.css', [], filemtime(KC_DIR . '/assets/css/main.css'));
	wp_enqueue_script('kc-main', KC_URI . '/assets/js/main.js', [], filemtime(KC_DIR . '/assets/js/main.js'), ['strategy' => 'defer', 'in_footer' => true]);

	$data = [
		'booking'   => kc_booking_config(),
		'analytics' => ['ymId' => kc('ym_id') !== '' ? (int) kc('ym_id') : null, 'debug' => wp_get_environment_type() !== 'production'],
		'leadUrl'   => esc_url_raw(rest_url('kc/v1/lead')),
		'lead'      => ['page' => (int) get_queried_object_id(), 'token' => kc_lead_token((int) get_queried_object_id())],
	];
	if (kc_is_landing()) {
		$data['rooms']  = kc_rooms_for_js();
		$data['afisha'] = kc_afisha_for_js();
	}
	wp_add_inline_script('kc-main', 'window.KC=' . wp_json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . ';', 'before');

	// Стили стандартных блоков WordPress — только если на странице есть такие блоки (абзац, картинка…)
	if (!kc_has_core_blocks()) wp_dequeue_style('wp-block-library');
	wp_dequeue_style('wp-block-library-theme');
	wp_dequeue_style('global-styles');
	wp_dequeue_style('classic-theme-styles');
}, 20);

// Стили стандартных блоков, которые WordPress подключает по ходу вывода: разделы лендинга
// оформлены стилями темы, поэтому на лендинге они не нужны (если нет блоков вне разделов)
add_action('wp_footer', function () {
	if (!kc_is_landing() || kc_has_core_blocks()) return;
	foreach (wp_styles()->queue as $h) {
		if (str_starts_with($h, 'wp-block-')) wp_dequeue_style($h);
	}
}, 1);

/** На странице есть стандартные блоки вне разделов лендинга (разделы оформлены стилями темы)? */
function kc_has_core_blocks(): bool {
	if (!is_singular()) return false;
	foreach (parse_blocks((string) get_post()->post_content) as $b) {
		if (!$b['blockName'] || str_starts_with($b['blockName'], 'kc/')) continue;
		if (!str_contains(' ' . ($b['attrs']['className'] ?? '') . ' ', ' kc-sec ')) return true;
	}
	return false;
}

add_action('init', function () {
	remove_action('wp_head', 'print_emoji_detection_script', 7);
	remove_action('wp_print_styles', 'print_emoji_styles');
	remove_action('wp_head', 'wp_generator');
});

/* ---------- Предзагрузка шрифтов и баннера ---------- */
add_filter('wp_resource_hints', function ($urls, $type) {
	if ($type === 'preconnect') {
		$urls[] = 'https://fonts.googleapis.com';
		$urls[] = ['href' => 'https://fonts.gstatic.com', 'crossorigin'];
	}
	return $urls;
}, 10, 2);

/* ---------- Title, description, Open Graph ---------- */
add_filter('pre_get_document_title', function ($t) {
	return is_front_page() ? wp_strip_all_tags(kc('seo_title')) : $t;
});

add_action('wp_head', function () {
	echo '<meta name="theme-color" content="#0F2A24">' . "\n";
	if (!has_site_icon()) {
		echo '<link rel="icon" href="' . esc_url(KC_URI . '/assets/img/mark-color.png') . '">' . "\n";
	}
	if (!is_front_page()) return;
	printf('<meta name="description" content="%s">' . "\n", esc_attr(wp_strip_all_tags(kc('seo_desc'))));
	printf('<meta property="og:type" content="website">' . "\n");
	printf('<meta property="og:url" content="%s">' . "\n", esc_url(home_url('/')));
	printf('<meta property="og:title" content="%s">' . "\n", esc_attr(wp_strip_all_tags(kc('og_title'))));
	printf('<meta property="og:description" content="%s">' . "\n", esc_attr(wp_strip_all_tags(kc('og_desc'))));
	if (kc_img('og_image')) printf('<meta property="og:image" content="%s">' . "\n", esc_url(kc_img('og_image')));
	printf('<link rel="preload" as="image" href="%s" fetchpriority="high">' . "\n", esc_url(kc_img('hero_img')));
}, 2);

/* ---------- Аналитика ---------- */
add_action('wp_head', function () {
	$ym = preg_replace('/\D/', '', (string) kc('ym_id'));
	if ($ym) { ?>
<script>(function(m,e,t,r,i,k,a){m[i]=m[i]||function(){(m[i].a=m[i].a||[]).push(arguments)};m[i].l=1*new Date();for(var j=0;j<document.scripts.length;j++){if(document.scripts[j].src===r){return;}}k=e.createElement(t),a=e.getElementsByTagName(t)[0],k.async=1,k.src=r,a.parentNode.insertBefore(k,a)})(window,document,"script","https://mc.yandex.ru/metrika/tag.js","ym");ym(<?php echo (int) $ym; ?>,"init",{clickmap:true,trackLinks:true,accurateTrackBounce:true,webvisor:true});</script>
<noscript><div><img src="https://mc.yandex.ru/watch/<?php echo (int) $ym; ?>" style="position:absolute;left:-9999px" alt=""></div></noscript>
<?php }
	$ga = preg_replace('/[^A-Z0-9\-]/', '', strtoupper((string) kc('ga_id')));
	if ($ga) { ?>
<script async src="https://www.googletagmanager.com/gtag/js?id=<?php echo esc_attr($ga); ?>"></script>
<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('config','<?php echo esc_js($ga); ?>');</script>
<?php }
}, 5);

/* ---------- Почта через SMTP (настройки — в wp-config / .env) ---------- */
add_action('phpmailer_init', function ($m) {
	if (!defined('KC_SMTP_HOST') || !KC_SMTP_HOST) return;
	$m->isSMTP();
	$m->Host = KC_SMTP_HOST;
	$m->Port = defined('KC_SMTP_PORT') ? (int) KC_SMTP_PORT : 25;
	if (defined('KC_SMTP_USER') && KC_SMTP_USER) {
		$m->SMTPAuth = true;
		$m->Username = KC_SMTP_USER;
		$m->Password = defined('KC_SMTP_PASS') ? KC_SMTP_PASS : '';
	}
	$m->SMTPSecure = defined('KC_SMTP_SECURE') ? (string) KC_SMTP_SECURE : '';
	$m->SMTPAutoTLS = (bool) $m->SMTPSecure;
});
add_filter('wp_mail_from', fn($f) => defined('KC_MAIL_FROM') && KC_MAIL_FROM ? KC_MAIL_FROM : $f);
add_filter('wp_mail_from_name', fn() => 'Каменный цветок');

/* ---------- Меню: пункт-якорь подсвечивается скриптом ---------- */
function kc_default_menu(): array {
	return [
		['Номера', 'rooms'], ['Тарифы', 'tariffs'], ['Программа', 'program'], ['Банкет', 'banquet'],
		['1 января', 'jan1'], ['Отдых', 'active'], ['Условия', 'terms'], ['Афиша', 'afisha'],
	];
}

/** Пункты меню в шапке: из «Внешний вид → Меню» или стандартный набор разделов. */
function kc_menu_items(): array {
	$out = [];
	$loc = get_nav_menu_locations();
	if (!empty($loc['primary'])) {
		foreach ((array) wp_get_nav_menu_items($loc['primary']) as $it) {
			if ($it->menu_item_parent) continue;
			$url = $it->url;
			// Якорь «#раздел» или «/#раздел»: на главной — короткий, на других страницах — с адресом главной
			if (preg_match('~^(?:' . preg_quote(home_url('/'), '~') . '|/)?#([\w-]+)$~', $url, $mm)) $url = kc_anchor($mm[1]);
			$out[] = [$it->title, $url];
		}
	}
	if (!$out) foreach (kc_default_menu() as [$t, $id]) $out[] = [$t, kc_anchor($id)];
	return $out;
}
