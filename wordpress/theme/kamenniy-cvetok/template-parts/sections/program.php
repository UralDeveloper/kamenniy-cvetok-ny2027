<?php defined('ABSPATH') || exit;
$ico = [1 => 'headphones', 2 => 'hosts', 3 => 'gift', 4 => 'mic', 5 => 'disco'];
?>
<section class="sec sec--night program" id="program">
  <?php if (kc_img('prg_bg')) : ?><div class="program__bg" aria-hidden="true"><img src="<?php echo esc_url(kc_img('prg_bg')); ?>" alt="" loading="lazy"></div><?php endif; ?>
  <div class="wrap">
    <div class="sec__head">
      <?php kc_eyebrow('prg_eyebrow', true); ?>
      <h2 class="h2 h2--light"><?php kc_e('prg_title'); ?></h2>
      <p class="sec__lead sec__lead--light"><?php kc_e('prg_lead'); ?></p>
    </div>
    <div class="acts">
      <?php for ($n = 1; $n <= 5; $n++) :
        if (kc("act{$n}_title") === '') continue;
        $img = kc_img("act{$n}_img");
        $cls = 'act' . ($img ? '' : ' act--plain') . ($n === 3 ? ' act--wide' : '');
      ?>
      <article class="<?php echo esc_attr($cls); ?> reveal">
        <?php if ($img) : ?><img src="<?php echo esc_url($img); ?>" alt="<?php echo esc_attr(wp_strip_all_tags(kc("act{$n}_title"))); ?>" loading="lazy"><?php endif; ?>
        <div class="act__body"><?php echo kc_icon($ico[$n]); ?><h3><?php kc_e("act{$n}_title"); ?></h3><p><?php kc_e("act{$n}_text"); ?></p></div>
      </article>
      <?php endfor; ?>
    </div>
  </div>
</section>
