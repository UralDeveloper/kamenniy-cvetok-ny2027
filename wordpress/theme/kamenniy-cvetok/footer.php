<?php defined('ABSPATH') || exit;
$p1 = kc('phone1'); $p2 = kc('phone2');
?>
<footer class="ftr">
  <div class="wrap ftr__in">
    <a href="<?php echo esc_url(kc('main_url')); ?>" class="ftr__logo"><img src="<?php echo esc_url(KC_URI . '/assets/img/logo-light.png'); ?>" alt="Каменный цветок" width="70" height="80" loading="lazy"></a>
    <div class="ftr__col">
      <p><?php echo kc_icon('pin'); ?><span><?php kc_e('address'); ?></span></p>
      <p><?php echo kc_icon('phone'); ?><span><a href="<?php echo esc_attr(kc_tel($p1)); ?>"><?php echo esc_html($p1); ?></a><?php if ($p2) : ?>, <a href="<?php echo esc_attr(kc_tel($p2)); ?>"><?php echo esc_html($p2); ?></a><?php endif; ?></span></p>
      <?php if (kc('email')) : ?><p><?php echo kc_icon('mail'); ?><span><a href="mailto:<?php echo esc_attr(antispambot(kc('email'))); ?>"><?php echo esc_html(antispambot(kc('email'))); ?></a></span></p><?php endif; ?>
    </div>
    <nav class="ftr__col ftr__links" aria-label="Ссылки сайта">
      <?php foreach (kc_lines('footer_links') as $line) : [$t, $u] = array_pad(kc_split($line), 2, ''); if (!$u) continue; ?>
      <a href="<?php echo esc_url($u); ?>"><?php echo esc_html($t); ?></a>
      <?php endforeach; ?>
    </nav>
  </div>
  <?php if (kc_is_landing()) : ?>
  <div class="wrap ftr__map">
    <div class="ftr__map-frame" id="ftrMap" data-ll="<?php echo esc_attr(kc('map_ll')); ?>" data-addr="<?php echo esc_attr(wp_strip_all_tags(kc('address'))); ?>" role="region" aria-label="Отель «Каменный цветок» на карте"></div>
    <div class="ftr__map-card">
      <p class="ftr__map-title"><?php kc_e('map_title'); ?></p>
      <p><?php kc_e('map_text'); ?></p>
      <a class="btn btn--gold" href="<?php echo esc_url('https://yandex.ru/maps/?rtext=~' . rawurlencode(kc('map_ll')) . '&rtt=auto'); ?>" target="_blank" rel="noopener" data-goal="ny_route">Построить маршрут<?php echo kc_icon('arrow'); ?></a>
    </div>
  </div>
  <?php endif; ?>
  <div class="wrap ftr__bottom">
    <p><?php kc_e('copyright'); ?></p>
    <p class="ftr__legal"><?php kc_e('legal'); ?></p>
    <?php if (kc('credits_note')) : ?><p class="ftr__credits"><?php kc_e('credits_note'); ?></p><?php endif; ?>
    <p class="ftr__dev"><a href="https://dolinger-web.ru/" target="_blank" rel="noopener">© <?php echo esc_html(wp_date('Y')); ?> Разработка сайта<img src="<?php echo esc_url(KC_URI . '/assets/img/dolinger-web.svg'); ?>" alt="Dolinger-Web" width="146" height="14" loading="lazy"></a></p>
  </div>
</footer>

<?php wp_footer(); ?>
</body>
</html>
