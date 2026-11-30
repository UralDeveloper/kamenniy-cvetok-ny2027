<?php defined('ABSPATH') || exit;
if (!kc_afisha_for_js()) return;
?>
<section class="sec sec--snow" id="afisha">
  <div class="wrap">
    <div class="sec__head sec__head--split">
      <div>
        <?php kc_eyebrow('afi_eyebrow'); ?>
        <h2 class="h2"><?php kc_e('afi_title'); ?></h2>
      </div>
      <ul class="legend">
        <li><i class="lg lg--tour"></i><?php kc_e('afi_tour'); ?></li>
        <li><i class="lg lg--base"></i><?php kc_e('afi_base'); ?></li>
      </ul>
    </div>
    <div class="days" role="tablist" aria-label="Дни афиши" id="days"></div>
    <div class="day-panel" id="dayPanel" role="tabpanel" aria-live="polite"></div>
  </div>
</section>
