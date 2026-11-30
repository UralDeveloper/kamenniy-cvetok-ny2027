<?php defined('ABSPATH') || exit;
$p1 = kc('phone1'); $p2 = kc('phone2');
?>
<section class="final">
  <?php if (kc_img('fin_bg')) : ?><div class="final__bg" aria-hidden="true"><img src="<?php echo esc_url(kc_img('fin_bg')); ?>" alt="" loading="lazy"></div><?php endif; ?>
  <div class="wrap final__in reveal">
    <img src="<?php echo esc_url(KC_URI . '/assets/img/mark-color.png'); ?>" alt="" width="64" height="46" class="final__mark">
    <h2 class="h2 h2--light"><?php kc_e('fin_title'); ?></h2>
    <p class="sec__lead sec__lead--light"><?php kc_e('fin_lead'); ?></p>
    <div class="hero__actions hero__actions--center">
      <a class="btn btn--gold btn--lg" data-book="banquet" data-goal="ny_book_final_banquet" href="<?php echo esc_url(kc_booking_url('banquet')); ?>"><?php kc_e('fin_btn1'); ?><?php echo kc_icon('arrow'); ?></a>
      <a class="btn btn--glass btn--lg" data-book="base" data-goal="ny_book_final_base" href="<?php echo esc_url(kc_booking_url('base')); ?>"><?php kc_e('fin_btn2'); ?></a>
    </div>
    <p class="final__phones"><?php kc_e('fin_q'); ?> <a href="<?php echo esc_attr(kc_tel($p1)); ?>"><?php echo esc_html($p1); ?></a><?php if ($p2) : ?> · <a href="<?php echo esc_attr(kc_tel($p2)); ?>"><?php echo esc_html($p2); ?></a><?php endif; ?></p>
  </div>
</section>
