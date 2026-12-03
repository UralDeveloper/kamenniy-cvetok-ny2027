<?php defined('ABSPATH') || exit;
$mark = esc_url(KC_URI . '/assets/img/mark-color.png');
$p1 = kc('phone1');
?>
<!-- Закреплённая кнопка (телефон) -->
<div class="sticky-cta" id="stickyCta" aria-hidden="true">
  <div><b><?php kc_e('sticky_title'); ?></b><span><?php kc_e('sticky_sub'); ?></span></div>
  <a class="btn btn--gold" data-book="any" data-goal="ny_book_sticky" href="<?php echo esc_url(kc_booking_url('any')); ?>" tabindex="-1"><?php kc_e('hdr_cta'); ?></a>
</div>

<!-- Меню банкета -->
<div class="modal" id="menu-modal" role="dialog" aria-modal="true" aria-labelledby="menuTitle" hidden>
  <div class="modal__box">
    <button class="modal__close" type="button" data-close aria-label="Закрыть"><?php echo kc_icon('close'); ?></button>
    <p class="eyebrow"><img src="<?php echo $mark; ?>" alt="" width="22" height="16"><?php kc_e('menu_eyebrow'); ?></p>
    <h3 class="h3" id="menuTitle"><?php kc_e('menu_title'); ?></h3>
    <div class="modal__text"><?php echo kc_menu_has() ? kc_menu_html() : wp_kses_post(wpautop(kc('menu_text'))); // меню из «Меню банкета», экранируется внутри ?></div>
    <div class="modal__acts">
      <?php if (kc('menu_pdf')) : ?><a class="btn btn--gold" href="<?php echo esc_url(kc('menu_pdf')); ?>" target="_blank" rel="noopener"><?php echo kc_icon('menu-doc'); ?>Скачать меню (PDF)</a><?php endif; ?>
      <button class="btn btn--pine" type="button" data-close>Понятно</button>
    </div>
  </div>
</div>

<!-- Заявка на бронирование со скидкой -->
<div class="modal modal--lead" id="lead-modal" role="dialog" aria-modal="true" aria-labelledby="leadTitle" hidden>
  <div class="modal__box lead">
    <button class="modal__close" type="button" data-close aria-label="Закрыть"><?php echo kc_icon('close'); ?></button>
    <form class="lead__form" id="leadForm" novalidate>
      <p class="eyebrow"><img src="<?php echo $mark; ?>" alt="" width="22" height="16"><?php kc_e('lead_eyebrow'); ?></p>
      <h3 class="h3" id="leadTitle"><?php kc_e('lead_title'); ?></h3>
      <p class="lead__sub"><?php kc_e('lead_sub'); ?></p>
      <div class="lead__grid">
        <label class="fld"><span>Имя</span><input name="name" type="text" autocomplete="name" required maxlength="100" placeholder="Как к вам обращаться"></label>
        <label class="fld"><span>Телефон</span><input name="phone" type="tel" autocomplete="tel" inputmode="tel" required placeholder="+7 (___) ___-__-__"></label>
        <label class="fld"><span>Тариф</span><select name="tariff"><?php foreach (KC_TARIFFS as $v => $t) : ?><option value="<?php echo esc_attr($v); ?>"><?php echo esc_html($t); ?></option><?php endforeach; ?></select></label>
        <label class="fld"><span>Гостей</span><select name="guests"><?php for ($g = 1; $g <= 9; $g++) : ?><option<?php selected($g, 2); ?>><?php echo $g; ?></option><?php endfor; ?></select></label>
        <label class="fld fld--wide"><span>Номер</span><select name="room"><option value="">Помогите выбрать</option><?php foreach (kc_get_rooms() as $r) : ?><option value="<?php echo esc_attr($r['raw']); ?>"><?php echo esc_html($r['raw']); ?></option><?php endforeach; ?></select></label>
        <label class="fld fld--wide"><span>Комментарий</span><textarea name="comment" rows="2" maxlength="2000" placeholder="Дети, питомцы, удобное время для звонка"></textarea></label>
      </div>
      <label class="lead__hp" aria-hidden="true">Ваш сайт<input name="website" type="text" tabindex="-1" autocomplete="off"></label>
      <label class="lead__agree"><input name="agree" type="checkbox" required><span>Согласен на&nbsp;<a href="<?php echo esc_url(kc('privacy_url')); ?>" target="_blank" rel="noopener">обработку персональных данных</a></span></label>
      <p class="lead__err" id="leadErr" role="alert" hidden></p>
      <button class="btn btn--gold btn--block" type="submit"><span class="lead__btn-text">Отправить заявку</span><?php echo kc_icon('arrow'); ?></button>
    </form>
    <div class="lead__ok" id="leadOk" hidden>
      <span class="lead__ok-ico"><?php echo kc_icon('check'); ?></span>
      <h3 class="h3"><?php kc_e('lead_ok_title'); ?></h3>
      <p><?php kc_e('lead_ok_text'); ?></p>
      <p>Срочно? Позвоните: <a href="<?php echo esc_attr(kc_tel($p1)); ?>"><?php echo esc_html($p1); ?></a></p>
      <button class="btn btn--pine" type="button" data-close>Хорошо</button>
    </div>
  </div>
</div>

<!-- Окно номера -->
<div class="modal modal--room" id="room-modal" role="dialog" aria-modal="true" aria-labelledby="rmTitle" hidden>
  <div class="modal__box rm">
    <button class="modal__close" type="button" data-close aria-label="Закрыть"><?php echo kc_icon('close'); ?></button>
    <div class="rm__gallery">
      <div class="rm__stage">
        <img class="rm__bg" id="rmBg" alt="" aria-hidden="true">
        <img class="rm__photo" id="rmPhoto" alt="">
        <button class="rm__nav rm__nav--prev" type="button" data-rm="prev" aria-label="Предыдущее фото"><?php echo kc_icon('left'); ?></button>
        <button class="rm__nav rm__nav--next" type="button" data-rm="next" aria-label="Следующее фото"><?php echo kc_icon('right'); ?></button>
        <span class="rm__count" id="rmCount" aria-live="polite"></span>
      </div>
      <div class="rm__thumbs" id="rmThumbs"></div>
    </div>
    <div class="rm__info">
      <p class="eyebrow"><img src="<?php echo $mark; ?>" alt="" width="22" height="16"><span id="rmType"></span></p>
      <h3 class="rm__title" id="rmTitle"></h3>
      <p class="rm__lead" id="rmLead"></p>
      <ul class="rm__facts" id="rmFacts"></ul>
      <ul class="rm__tags" id="rmTags"></ul>
      <dl class="rm__specs" id="rmSpecs"></dl>
      <div class="rm__cta">
        <a class="btn btn--gold" id="rmBook" data-book="" data-goal="ny_book_room" href="<?php echo esc_url(kc_booking_url('any')); ?>">Выбрать этот номер<?php echo kc_icon('arrow'); ?></a>
        <p class="rm__tour"><?php kc_e('rooms_tour'); ?></p>
      </div>
    </div>
  </div>
</div>
<?php if ($tl_src = kc_tl_embed_url()) : ?>

<!-- Бронирование TravelLine: модуль открывается в окне, параметры — из строки поиска или карточки номера -->
<div class="modal modal--tl" id="tl-modal" role="dialog" aria-modal="true" aria-labelledby="tlmTitle" data-src="<?php echo esc_url($tl_src); ?>" hidden>
  <div class="modal__box tlm">
    <div class="tlm__head">
      <div class="tlm__hgroup">
        <p class="eyebrow"><img src="<?php echo $mark; ?>" alt="" width="22" height="16">Онлайн-бронирование</p>
        <h3 class="tlm__title" id="tlmTitle">Свободные номера</h3>
        <p class="tlm__meta"><span id="tlmMeta"></span><button class="tlm__edit" type="button" id="tlmEdit">Изменить</button></p>
      </div>
      <button class="modal__close" type="button" data-close aria-label="Закрыть"><?php echo kc_icon('close'); ?></button>
    </div>
    <div class="tlm__body">
      <div class="tlm__load" id="tlmLoad" role="status"><span class="tlm__spin" aria-hidden="true"></span>Загружаем цены и свободные номера…</div>
      <iframe class="tlm__frame" id="tlmFrame" title="Модуль бронирования TravelLine" allow="payment"></iframe>
    </div>
  </div>
</div>
<?php endif; ?>
