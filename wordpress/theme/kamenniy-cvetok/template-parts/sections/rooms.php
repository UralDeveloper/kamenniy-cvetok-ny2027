<?php defined('ABSPATH') || exit;
$rooms = kc_get_rooms();
if (!$rooms) return;
$n = count($rooms);
?>
<section class="sec sec--paper" id="rooms">
  <div class="wrap">
    <div class="sec__head sec__head--split">
      <div>
        <?php kc_eyebrow('rooms_eyebrow'); ?>
        <h2 class="h2"><?php kc_e('rooms_title'); ?></h2>
        <p class="sec__lead"><?php echo esc_html($n . "\u{00A0}" . kc_plural($n, 'категория', 'категории', 'категорий') . ' номеров'); ?>&nbsp;— <?php echo kc_ed('rooms_lead', wp_kses_post(mb_strtolower(mb_substr(kc('rooms_lead'), 0, 1)) . mb_substr(kc('rooms_lead'), 1))); ?></p>
      </div>
      <div class="carousel__nav">
        <button class="round" type="button" data-car="prev" aria-label="Предыдущие номера"><?php echo kc_icon('left'); ?></button>
        <button class="round" type="button" data-car="next" aria-label="Следующие номера"><?php echo kc_icon('right'); ?></button>
      </div>
    </div>
    <div class="carousel" id="roomsCarousel" tabindex="0" aria-label="Карусель номеров">
      <ul class="carousel__track">
        <?php foreach ($rooms as $r) :
          $slug = esc_attr($r['slug']);
          $cover = $r['photos'][$r['cover']]['s'] ?? '';
          $np = count($r['photos']);
        ?>
        <li class="room">
          <button class="room__media" type="button" data-room="<?php echo $slug; ?>" aria-label="<?php echo esc_attr(wp_strip_all_tags($r['name'])); ?>: фото и описание">
            <?php if ($cover) : ?><img src="<?php echo esc_url($cover); ?>" alt="<?php echo esc_attr(wp_strip_all_tags($r['name'])); ?>" loading="lazy" width="640" height="427"><?php endif; ?>
            <?php if ($np) : ?><span class="room__count"><?php echo (int) $np; ?> фото</span><?php endif; ?>
          </button>
          <div class="room__body"><h3><?php echo wp_kses_post($r['cardTitle']); ?></h3>
          <p class="room__desc"><?php echo wp_kses_post($r['short']); ?></p>
          <p class="room__meta">
            <?php if ($r['guests']) : ?><span><?php echo kc_icon('users'); ?>до&nbsp;<?php echo (int) $r['guests'] . ' ' . kc_plural($r['guests'], 'гостя', 'гостей', 'гостей'); ?></span><?php endif; ?>
            <?php if ($r['area'] !== '') : ?><span><?php echo kc_icon('area'); ?><?php echo esc_html($r['area']); ?>&nbsp;м²</span><?php endif; ?>
            <?php if ($r['rooms']) : ?><span><?php echo kc_icon('bed'); ?><?php echo (int) $r['rooms']; ?>&nbsp;<?php echo esc_html($r['roomsWord']); ?></span><?php endif; ?>
          </p>
          <div class="room__acts">
            <button class="btn btn--outline" type="button" data-room="<?php echo $slug; ?>" data-goal="ny_room_view"><?php kc_e('rooms_btn_more'); ?></button>
            <a class="btn btn--pine" data-book="room:<?php echo $slug; ?>" data-goal="ny_book_room" href="<?php echo esc_url(kc_booking_url('room:' . $r['slug'])); ?>"><?php kc_e('rooms_btn_book'); ?></a>
          </div></div>
        </li>
        <?php endforeach; ?>
      </ul>
    </div>
    <div class="carousel__dots" id="roomsDots" aria-hidden="true"></div>
  </div>
</section>
