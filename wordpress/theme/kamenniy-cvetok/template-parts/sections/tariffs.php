<?php defined('ABSPATH') || exit;
$kc_tariff_list = function (string $key) {
	foreach (kc_lines($key) as $i => $line) {
		[$mod, $text] = kc_list_item($line);
		if ($mod === 'off') {
			echo '<li class="is-off">' . kc_icon('minus') . kc_line($key, $i, $text) . '</li>';
		} elseif ($mod === 'extra') {
			echo '<li class="is-extra">' . kc_icon('check') . '<span>' . kc_line($key, $i, $text) . '</span></li>';
		} else {
			echo '<li>' . kc_icon('check') . kc_line($key, $i, $text) . '</li>';
		}
	}
};
$cmp_head = kc_split(kc('cmp_head'));
?>
<section class="sec sec--paper" id="tariffs">
  <div class="wrap">
    <div class="sec__head sec__head--center">
      <?php kc_eyebrow('tar_eyebrow'); ?>
      <h2 class="h2"><?php kc_e('tar_title'); ?></h2>
      <p class="sec__lead"><?php kc_e('tar_lead'); ?></p>
    </div>

    <div class="tariffs">
      <article class="tariff tariff--main reveal">
        <div class="tariff__media">
          <?php if (kc_img('t1_img')) : ?><img src="<?php echo esc_url(kc_img('t1_img')); ?>" alt="<?php echo esc_attr(wp_strip_all_tags(kc('t1_kicker') . ' ' . kc('t1_name'))); ?>" loading="lazy"><?php endif; ?>
          <?php if (kc('t1_badge') && kc('early_on')) : ?><span class="tariff__badge"><?php kc_e('t1_badge'); ?></span><?php endif; ?>
        </div>
        <div class="tariff__body">
          <p class="tariff__kicker"><?php kc_e('t1_kicker'); ?></p>
          <h3 class="tariff__name"><?php kc_e('t1_name'); ?></h3>
          <p class="tariff__desc"><?php kc_e('t1_desc'); ?></p>
          <ul class="tariff__list"><?php $kc_tariff_list('t1_list'); ?></ul>
          <div class="tariff__foot">
            <p class="tariff__price"><?php kc_e('t1_price'); ?></p>
            <button class="btn btn--gold btn--block" type="button" data-open="lead-modal" data-lead="banquet" data-goal="ny_book_tariff_banquet"><?php kc_e('t1_btn'); ?><?php echo kc_icon('arrow'); ?></button>
            <p class="tariff__note"><?php echo kc('t1_note') !== '' ? kc_ed('t1_note', wp_kses_post(kc('t1_note'))) : '&nbsp;'; ?></p>
          </div>
        </div>
      </article>

      <article class="tariff reveal">
        <div class="tariff__media">
          <?php if (kc_img('t2_img')) : ?><img src="<?php echo esc_url(kc_img('t2_img')); ?>" alt="<?php echo esc_attr(wp_strip_all_tags(kc('t2_kicker') . ' ' . kc('t2_name'))); ?>" loading="lazy"><?php endif; ?>
        </div>
        <div class="tariff__body">
          <p class="tariff__kicker"><?php kc_e('t2_kicker'); ?></p>
          <h3 class="tariff__name"><?php kc_e('t2_name'); ?></h3>
          <p class="tariff__desc"><?php kc_e('t2_desc'); ?></p>
          <ul class="tariff__list"><?php $kc_tariff_list('t2_list'); ?></ul>
          <div class="tariff__foot">
            <p class="tariff__price"><?php kc_e('t2_price'); ?></p>
            <a class="btn btn--pine btn--block" data-book="base" data-goal="ny_book_tariff_base" href="<?php echo esc_url(kc_booking_url('base')); ?>"><?php kc_e('t2_btn'); ?><?php echo kc_icon('arrow'); ?></a>
            <p class="tariff__note">&nbsp;</p>
          </div>
        </div>
      </article>
    </div>

    <?php $rows = kc_lines('cmp_rows'); if ($rows) : ?>
    <div class="compare reveal" role="table" aria-label="Сравнение тарифов">
      <div class="compare__row compare__row--head" role="row">
        <?php foreach (array_pad($cmp_head, 3, '') as $k => $h) : ?><span role="columnheader"><?php echo kc_line('cmp_head', 0, $h, $k); ?></span><?php endforeach; ?>
      </div>
      <?php foreach ($rows as $ri => $row) :
        $hl = str_starts_with($row, '!');
        $c = array_pad(kc_split(ltrim($row, '! ')), 3, '');
      ?>
      <div class="compare__row<?php echo $hl ? ' compare__row--hl' : ''; ?>" role="row"><span role="cell"><?php echo kc_line('cmp_rows', $ri, $c[0], 0); ?></span><?php foreach ([1, 2] as $k) : $yes = $c[$k] === '+'; ?><span role="cell" class="<?php echo $yes ? 'y' : 'n'; ?>"><?php echo kc_icon($yes ? 'check' : 'minus'); ?><span class="screen-reader-text"><?php echo $yes ? 'входит' : 'не входит'; ?></span></span><?php endforeach; ?></div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</section>
