<?php defined('ABSPATH') || exit; ?>
<section class="sec sec--snow" id="banquet">
  <div class="wrap banquet">
    <div class="banquet__media reveal">
      <?php if (kc_img('bq_img')) : ?><img class="banquet__main" src="<?php echo esc_url(kc_img('bq_img')); ?>" alt="Банкетный зал" loading="lazy"><?php endif; ?>
      <?php if (kc_img('bq_inset')) : ?><img class="banquet__inset" src="<?php echo esc_url(kc_img('bq_inset')); ?>" alt="" loading="lazy"><?php endif; ?>
    </div>
    <div class="banquet__text">
      <?php kc_eyebrow('bq_eyebrow'); ?>
      <h2 class="h2"><?php kc_e('bq_title'); ?></h2>
      <p class="sec__lead"><?php kc_e('bq_lead'); ?></p>
      <dl class="facts">
        <div><dt><?php echo kc_icon('cal'); ?>Дата</dt><dd><?php kc_e('bq_date'); ?></dd></div>
        <div><dt><?php echo kc_icon('users'); ?>Вместимость</dt><dd><?php kc_e('bq_cap'); ?></dd></div>
        <div><dt><?php echo kc_icon('star'); ?>Тариф</dt><dd><?php kc_e('bq_tariff'); ?></dd></div>
      </dl>
      <?php if (kc('bq_callout')) : ?>
      <div class="callout">
        <?php echo kc_icon('phone'); ?>
        <p><?php kc_e('bq_callout'); ?></p>
      </div>
      <?php endif; ?>
      <div class="banquet__actions">
        <button class="btn btn--outline" type="button" data-open="menu-modal" data-goal="ny_menu_view"><?php echo kc_icon('menu-doc'); ?>Посмотреть меню</button>
        <button class="btn btn--gold" type="button" data-open="lead-modal" data-lead="banquet" data-goal="ny_book_banquet"><?php kc_e('bq_btn'); ?><?php echo kc_icon('arrow'); ?></button>
      </div>
      <?php if (kc('bq_seats')) : ?>
      <p class="seats">
        <span class="seats__bar" aria-hidden="true"><i style="--fill:<?php echo min(100, (int) kc('bq_fill')); ?>%"></i></span>
        <?php kc_e('bq_seats'); ?>
      </p>
      <?php endif; ?>
    </div>
  </div>
</section>
