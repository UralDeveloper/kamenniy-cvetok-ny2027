<?php defined('ABSPATH') || exit;
$ico = [1 => 'mountain', 2 => 'ski', 3 => 'child', 4 => 'sauna', 5 => 'hands', 6 => 'bus'];
?>
<section class="sec sec--paper" id="active">
  <div class="wrap">
    <div class="sec__head sec__head--split">
      <div>
        <?php kc_eyebrow('act_eyebrow'); ?>
        <h2 class="h2"><?php kc_e('act_title'); ?></h2>
      </div>
      <p class="sec__lead"><?php kc_e('act_lead'); ?></p>
    </div>
    <div class="infra">
      <?php for ($n = 1; $n <= 6; $n++) : if (kc("inf{$n}_title") === '') continue; $img = kc_img("inf{$n}_img"); ?>
      <article class="infra__item<?php echo $n === 3 ? ' infra__item--accent' : ''; ?> reveal">
        <?php if ($img) : ?><div class="infra__img"><img src="<?php echo esc_url($img); ?>" alt="<?php echo esc_attr(wp_strip_all_tags(kc("inf{$n}_title"))); ?>" loading="lazy"></div><?php endif; ?>
        <div class="infra__body"><span class="ico"><?php echo kc_icon($ico[$n]); ?></span><h3><?php kc_e("inf{$n}_title"); ?></h3><p><?php kc_e("inf{$n}_text"); ?></p></div>
      </article>
      <?php endfor; ?>
    </div>
  </div>
</section>
