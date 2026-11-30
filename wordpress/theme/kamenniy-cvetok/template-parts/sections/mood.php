<?php defined('ABSPATH') || exit; ?>
<section class="sec sec--snow" id="mood">
  <div class="wrap">
    <div class="sec__head">
      <?php kc_eyebrow('mood_eyebrow'); ?>
      <h2 class="h2"><?php kc_e('mood_title'); ?></h2>
    </div>
    <div class="mood">
      <?php foreach (['a', 'b', 'c', 'd'] as $i => $mod) : $n = $i + 1; if (!kc_img("mood{$n}_img")) continue; ?>
      <figure class="mood__item mood__item--<?php echo $mod; ?> reveal">
        <img src="<?php echo esc_url(kc_img("mood{$n}_img")); ?>" alt="<?php echo esc_attr(wp_strip_all_tags(kc("mood{$n}_title"))); ?>" loading="lazy">
        <figcaption><b><?php kc_e("mood{$n}_title"); ?></b><?php kc_e("mood{$n}_text"); ?></figcaption>
      </figure>
      <?php endforeach; ?>
    </div>
  </div>
</section>
