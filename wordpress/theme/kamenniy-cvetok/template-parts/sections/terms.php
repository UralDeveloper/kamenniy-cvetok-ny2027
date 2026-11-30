<?php defined('ABSPATH') || exit;
$ico = [1 => 'cal', 2 => 'alert', 3 => 'swap', 4 => 'card', 5 => 'users', 6 => 'layers'];
?>
<section class="sec sec--snow" id="terms">
  <div class="wrap terms">
    <div class="terms__head">
      <?php kc_eyebrow('trm_eyebrow'); ?>
      <h2 class="h2"><?php kc_e('trm_title'); ?></h2>
      <p class="sec__lead"><?php kc_e('trm_lead'); ?></p>
      <?php $days = kc_lines('trm_line'); if ($days) : ?>
      <div class="tour-line" aria-label="Схема дат тура">
        <?php foreach ($days as $di => $d) : $stop = str_starts_with($d, '!'); [$date, $label] = array_pad(kc_split(ltrim($d, '! ')), 2, ''); ?>
        <div class="tour-line__day <?php echo $stop ? 'is-stop' : 'is-ok'; ?>"><b><?php echo kc_ed('trm_line', esc_html($date), $di, 0); ?></b><span><?php echo kc_line('trm_line', $di, $label, 1); ?></span></div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>
    <ul class="terms__list">
      <?php for ($n = 1; $n <= 6; $n++) : if (kc("trm{$n}_title") === '') continue; ?>
      <li class="term<?php echo kc("trm{$n}_warn") ? ' term--warn' : ''; ?>">
        <span class="term__ico"><?php echo kc_icon($ico[$n]); ?></span>
        <div><h3><?php kc_e("trm{$n}_title"); ?></h3><p><?php kc_e("trm{$n}_text"); ?></p></div>
      </li>
      <?php endfor; ?>
    </ul>
  </div>
</section>
