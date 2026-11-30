<?php defined('ABSPATH') || exit; ?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<?php get_template_part('template-parts/icons'); ?>

<a class="skip" href="<?php echo esc_url(kc_anchor('tariffs')); ?>">Перейти к тарифам</a>

<header class="hdr<?php echo is_front_page() ? '' : ' is-solid hdr--page'; ?>" id="hdr">
  <div class="wrap hdr__in">
    <a class="hdr__logo" href="<?php echo esc_url(is_front_page() ? kc('main_url') : home_url('/')); ?>" aria-label="Каменный цветок — на главную">
      <img class="hdr__logo-light" src="<?php echo esc_url(KC_URI . '/assets/img/logo-light.png'); ?>" alt="Каменный цветок" width="44" height="50">
      <img class="hdr__logo-dark" src="<?php echo esc_url(KC_URI . '/assets/img/logo-color.png'); ?>" alt="" width="44" height="50" aria-hidden="true">
      <span class="hdr__brand"><?php kc_e('brand'); ?></span>
    </a>
    <nav class="hdr__nav" id="nav" aria-label="Разделы страницы">
      <?php foreach (kc_menu_items() as [$title, $url]) : ?>
      <a href="<?php echo esc_url($url); ?>"><?php echo esc_html($title); ?></a>
      <?php endforeach; ?>
      <a class="hdr__nav-phone" href="<?php echo esc_attr(kc_tel(kc('phone1'))); ?>"><?php echo kc_icon('phone'); ?><?php echo esc_html(kc('phone1')); ?></a>
    </nav>
    <a class="hdr__phone" href="<?php echo esc_attr(kc_tel(kc('phone1'))); ?>"><?php echo kc_icon('phone'); ?><span><?php echo esc_html(kc('phone1')); ?></span></a>
    <a class="btn btn--gold btn--sm hdr__cta" data-book="any" data-goal="ny_book_header" href="<?php echo esc_url(kc_booking_url('any')); ?>"><?php kc_e('hdr_cta'); ?></a>
    <button class="hdr__burger" id="burger" type="button" aria-label="Открыть меню" aria-expanded="false" aria-controls="nav"><?php echo kc_icon('menu'); ?></button>
  </div>
</header>
