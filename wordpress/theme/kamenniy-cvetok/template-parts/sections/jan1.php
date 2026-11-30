<?php defined('ABSPATH') || exit; ?>
<section class="jan1" id="jan1">
  <?php if (kc_img('j1_bg')) : ?><div class="jan1__bg" aria-hidden="true"><img src="<?php echo esc_url(kc_img('j1_bg')); ?>" alt="" loading="lazy"></div><?php endif; ?>
  <div class="wrap jan1__in">
    <div class="jan1__text reveal">
      <p class="jan1__date"><?php kc_e('j1_date'); ?></p>
      <h2 class="h2 h2--light"><?php kc_e('j1_title'); ?></h2>
      <p class="sec__lead sec__lead--light"><?php kc_e('j1_lead'); ?></p>
      <?php if (kc('j1_pill')) : ?><p class="pill pill--gold"><?php echo kc_icon('check'); ?><?php kc_e('j1_pill'); ?></p><?php endif; ?>
    </div>
    <div class="jan1__cards">
      <?php foreach ([1, 2] as $n) : if (!kc_img("j1_img{$n}")) continue; ?>
      <figure class="reveal"><img src="<?php echo esc_url(kc_img("j1_img{$n}")); ?>" alt="<?php echo esc_attr(wp_strip_all_tags(kc("j1_cap{$n}"))); ?>" loading="lazy"><figcaption><?php kc_e("j1_cap{$n}"); ?></figcaption></figure>
      <?php endforeach; ?>
    </div>
  </div>
</section>
