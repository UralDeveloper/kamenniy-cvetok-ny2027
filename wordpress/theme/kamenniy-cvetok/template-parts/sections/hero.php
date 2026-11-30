<?php defined('ABSPATH') || exit;
$chips_ico = ['bed', 'cup', 'layers', 'glass', 'fire'];
?>
<section class="hero hero--banner" id="top">
  <canvas class="hero__snow" id="snow" aria-hidden="true"></canvas>
  <div class="hero__poster">
    <picture>
      <?php if (kc_img('hero_img_m')) : ?><source media="(max-width:640px)" srcset="<?php echo esc_url(kc_img('hero_img_m')); ?>" width="1073" height="744"><?php endif; ?>
      <img src="<?php echo esc_url(kc_img('hero_img')); ?>"<?php if (kc_img('hero_img_s')) : ?> srcset="<?php echo esc_url(kc_img('hero_img_s')); ?> 1200w, <?php echo esc_url(kc_img('hero_img')); ?> 2113w" sizes="(max-width:1440px) 100vw, 1392px"<?php endif; ?> width="2113" height="744" alt="<?php echo esc_attr(kc('hero_alt')); ?>" fetchpriority="high">
    </picture>
    <div class="hero__over">
      <p class="hero__dates"><?php echo kc_icon('cal'); ?><?php kc_e('hero_dates'); ?></p>
      <h1 class="hero__title"><?php kc_e('hero_title'); ?></h1>
      <p class="hero__lead"><?php kc_e('hero_lead'); ?></p>
    </div>
  </div>
  <div class="wrap hero__in">
    <ul class="hero__chips">
      <?php foreach (kc_lines('hero_chips') as $i => $chip) : ?>
      <li><?php echo kc_icon($chips_ico[$i] ?? 'star'); ?><?php echo kc_line('hero_chips', $i, $chip); ?></li>
      <?php endforeach; ?>
    </ul>
    <div class="hero__actions">
      <a class="btn btn--gold btn--lg" href="#tariffs" data-goal="ny_hero_choose"><?php kc_e('hero_btn1'); ?><?php echo kc_icon('arrow'); ?></a>
      <a class="btn btn--glass btn--lg" data-book="any" data-goal="ny_book_hero" href="<?php echo esc_url(kc_booking_url('any')); ?>"><?php kc_e('hero_btn2'); ?></a>
    </div>
    <?php if (kc('early_on')) : ?>
    <a class="hero__promo" href="#early">
      <b><?php kc_e('promo_big'); ?></b><span><?php kc_e('promo_text'); ?></span><?php echo kc_icon('arrow'); ?>
    </a>
    <?php endif; ?>
  </div>
</section>
