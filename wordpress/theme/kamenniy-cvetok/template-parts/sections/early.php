<?php defined('ABSPATH') || exit;
if (!kc('early_on')) return;
?>
<section class="early" id="early">
  <?php if (kc_img('early_bg')) : ?><div class="early__bg" aria-hidden="true"><img src="<?php echo esc_url(kc_img('early_bg')); ?>" alt="" loading="lazy"></div><?php endif; ?>
  <div class="wrap early__in reveal">
    <div class="early__num" aria-hidden="true"><?php kc_e('early_num'); ?></div>
    <div class="early__text">
      <?php kc_eyebrow('early_eyebrow', true); ?>
      <h2 class="h2 h2--light"><?php kc_e('early_title'); ?></h2>
      <ul class="early__terms">
        <?php foreach (kc_lines('early_terms') as $i => $t) : ?><li><?php echo kc_icon('check'); ?><?php echo kc_line('early_terms', $i, $t); ?></li><?php endforeach; ?>
      </ul>
      <button class="btn btn--gold btn--lg" type="button" data-open="lead-modal" data-lead="banquet" data-goal="ny_book_early"><?php kc_e('early_btn'); ?><?php echo kc_icon('arrow'); ?></button>
    </div>
  </div>
</section>
