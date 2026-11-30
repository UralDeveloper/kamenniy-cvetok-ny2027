/* Каменный цветок — «Новый год 2027». Данные приходят из WordPress в window.KC */
(function () {
  'use strict';

  /* ===================== НАСТРОЙКИ (из админки) ===================== */
  var KC = window.KC || {};
  var BOOKING = KC.booking || { base: '', params: {}, tour: {}, rates: {}, rooms: {} };
  var ANALYTICS = KC.analytics || { ymId: null, debug: false };

  /* ===================== БРОНИРОВАНИЕ ===================== */
  function bookingUrl(kind) {
    var p = BOOKING.params, q = new URLSearchParams();
    if (p.date && BOOKING.tour.date) q.set(p.date, BOOKING.tour.date);
    if (p.nights && BOOKING.tour.nights) q.set(p.nights, BOOKING.tour.nights);
    if (p.adults && BOOKING.tour.adults) q.set(p.adults, BOOKING.tour.adults);
    if (kind === 'banquet' || kind === 'base') {
      if (BOOKING.rates[kind]) q.set(p.rate, BOOKING.rates[kind]);
    } else if (kind && kind.indexOf('room:') === 0) {
      var id = BOOKING.rooms[kind.slice(5)];
      if (id) q.set(p.room, id);
    }
    var qs = q.toString();
    return BOOKING.base + (qs ? (BOOKING.base.indexOf('?') === -1 ? '?' : '&') + qs : '');
  }
  // Ссылки уже собраны на сервере; здесь — только окно номера (см. ниже).

  /* ===================== ЦЕЛИ ===================== */
  function reachGoal(name, params) {
    try {
      if (ANALYTICS.ymId && typeof window.ym === 'function') window.ym(ANALYTICS.ymId, 'reachGoal', name, params);
      if (typeof window.gtag === 'function') window.gtag('event', name, params || {});
      window.dataLayer = window.dataLayer || [];
      window.dataLayer.push(Object.assign({ event: name }, params || {}));
    } catch (e) { /* аналитика не должна ломать переход */ }
    if (ANALYTICS.debug && window.console) console.info('[goal]', name, params || '');
  }
  document.addEventListener('click', function (e) {
    var el = e.target.closest('[data-goal]');
    if (!el) return;
    var params = {};
    var book = el.getAttribute('data-book');
    if (book) params.target = book;
    reachGoal(el.getAttribute('data-goal'), params);
  });

  /* ===================== ШАПКА + МЕНЮ ===================== */
  var hdr = document.getElementById('hdr');
  var burger = document.getElementById('burger');
  var hero = document.querySelector('.hero');
  var pageHdr = hdr.classList.contains('hdr--page'); // на обычных страницах шапка всегда плотная
  function onScroll() {
    if (pageHdr) return;
    hdr.classList.toggle('is-solid', window.scrollY > 40);
  }
  window.addEventListener('scroll', onScroll, { passive: true });
  onScroll();

  function closeMenu() {
    hdr.classList.remove('is-open');
    burger.setAttribute('aria-expanded', 'false');
    burger.setAttribute('aria-label', 'Открыть меню');
    burger.querySelector('use').setAttribute('href', '#i-menu');
  }
  burger.addEventListener('click', function () {
    var open = !hdr.classList.contains('is-open');
    hdr.classList.toggle('is-open', open);
    burger.setAttribute('aria-expanded', String(open));
    burger.setAttribute('aria-label', open ? 'Закрыть меню' : 'Открыть меню');
    burger.querySelector('use').setAttribute('href', open ? '#i-close' : '#i-menu');
  });
  document.querySelectorAll('#nav a').forEach(function (a) { a.addEventListener('click', closeMenu); });

  // Подсветка активного раздела
  var navLinks = Array.prototype.filter.call(document.querySelectorAll('#nav a'), function (a) {
    return a.hash && a.pathname === location.pathname && document.getElementById(a.hash.slice(1));
  });
  if ('IntersectionObserver' in window && navLinks.length) {
    var secObs = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        if (!en.isIntersecting) return;
        navLinks.forEach(function (l) { l.classList.toggle('is-active', l.hash === '#' + en.target.id); });
      });
    }, { rootMargin: '-45% 0px -50% 0px' });
    navLinks.forEach(function (l) { secObs.observe(document.getElementById(l.hash.slice(1))); });
    if (hero) secObs.observe(hero); // на первом экране ничего не подсвечиваем
  }

  /* ===================== ПОЯВЛЕНИЕ БЛОКОВ ===================== */
  var reveals = document.querySelectorAll('.reveal');
  if ('IntersectionObserver' in window) {
    var rObs = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        if (en.isIntersecting) { en.target.classList.add('is-in'); rObs.unobserve(en.target); }
      });
    }, { rootMargin: '0px 0px -8% 0px', threshold: 0.08 });
    reveals.forEach(function (el, i) {
      el.style.transitionDelay = (i % 3) * 80 + 'ms';
      rObs.observe(el);
    });
  } else {
    reveals.forEach(function (el) { el.classList.add('is-in'); });
  }

  /* ===================== СНЕГ (hero) ===================== */
  (function snow() {
    var cv = document.getElementById('snow');
    if (!cv || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    var ctx = cv.getContext('2d'), flakes = [], w, h, dpr, running = true, raf;
    function size() {
      dpr = Math.min(window.devicePixelRatio || 1, 2);
      w = cv.clientWidth; h = cv.clientHeight;
      cv.width = w * dpr; cv.height = h * dpr; ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
      var n = Math.round(Math.min(110, w / 12));
      flakes = [];
      for (var i = 0; i < n; i++) flakes.push(mk(true));
    }
    function mk(any) {
      return { x: Math.random() * w, y: any ? Math.random() * h : -10, r: Math.random() * 2.2 + .6, s: Math.random() * .6 + .25, d: Math.random() * Math.PI * 2, o: Math.random() * .5 + .35 };
    }
    function tick() {
      ctx.clearRect(0, 0, w, h);
      for (var i = 0; i < flakes.length; i++) {
        var f = flakes[i];
        f.d += .01; f.y += f.s * (f.r * .55 + .4); f.x += Math.sin(f.d) * .35;
        if (f.y > h + 5) flakes[i] = mk(false);
        ctx.beginPath(); ctx.arc(f.x, f.y, f.r, 0, Math.PI * 2);
        ctx.fillStyle = 'rgba(255,255,255,' + f.o + ')'; ctx.fill();
      }
      if (running) raf = requestAnimationFrame(tick);
    }
    size(); tick();
    window.addEventListener('resize', size);
    if ('IntersectionObserver' in window) {
      new IntersectionObserver(function (en) {
        running = en[0].isIntersecting;
        if (running) { cancelAnimationFrame(raf); tick(); }
      }).observe(cv);
    }
  })();

  /* ===================== КАРУСЕЛЬ НОМЕРОВ ===================== */
  (function carousel() {
    var box = document.getElementById('roomsCarousel');
    if (!box) return;
    var track = box.querySelector('.carousel__track');
    var items = track.children;
    var prev = document.querySelector('[data-car="prev"]');
    var next = document.querySelector('[data-car="next"]');
    var dotsBox = document.getElementById('roomsDots');
    function step() { return items[0].getBoundingClientRect().width + parseFloat(getComputedStyle(track).columnGap || 24); }
    function perView() { return Math.max(1, Math.round(box.clientWidth / step())); }
    function pages() { return Math.max(1, items.length - perView() + 1); }
    function buildDots() {
      dotsBox.innerHTML = '';
      for (var i = 0; i < pages(); i++) dotsBox.appendChild(document.createElement('i'));
      update();
    }
    function update() {
      var idx = Math.round(box.scrollLeft / step());
      Array.prototype.forEach.call(dotsBox.children, function (d, i) { d.classList.toggle('is-on', i === idx); });
      prev.disabled = box.scrollLeft < 5;
      next.disabled = box.scrollLeft + box.clientWidth >= box.scrollWidth - 5;
    }
    prev.addEventListener('click', function () { box.scrollBy({ left: -step(), behavior: 'smooth' }); });
    next.addEventListener('click', function () { box.scrollBy({ left: step(), behavior: 'smooth' }); });
    box.addEventListener('scroll', function () { window.requestAnimationFrame(update); }, { passive: true });
    box.addEventListener('keydown', function (e) {
      if (e.key === 'ArrowRight') { e.preventDefault(); next.click(); }
      if (e.key === 'ArrowLeft') { e.preventDefault(); prev.click(); }
    });
    window.addEventListener('resize', buildDots);
    buildDots();
  })();

  /* ===================== АФИША ===================== */
  // type: 'tour' — дни новогоднего тура, 'base' — продление по основному тарифу.
  // only: 'banquet' — только для тарифа с банкетом.
  var AFISHA = KC.afisha || [];
  var WD = ['вс', 'пн', 'вт', 'ср', 'чт', 'пт', 'сб'];
  var MON = ['января', 'февраля', 'марта', 'апреля', 'мая', 'июня', 'июля', 'августа', 'сентября', 'октября', 'ноября', 'декабря'];
  var MON_SHORT = ['янв', 'фев', 'мар', 'апр', 'мая', 'июн', 'июл', 'авг', 'сен', 'окт', 'ноя', 'дек'];
  var WD_FULL = ['воскресенье', 'понедельник', 'вторник', 'среда', 'четверг', 'пятница', 'суббота'];

  function parse(s) { var p = s.split('-'); return new Date(+p[0], +p[1] - 1, +p[2]); }
  function esc(s) { return String(s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }

  var daysBox = document.getElementById('days');
  var panel = document.getElementById('dayPanel');
  if (daysBox && panel && AFISHA.length) {
    AFISHA.forEach(function (day, i) {
      var dt = parse(day.d);
      var b = document.createElement('button');
      b.type = 'button';
      b.className = 'day' + (day.type === 'tour' ? ' is-tour' : '');
      b.setAttribute('role', 'tab');
      b.setAttribute('aria-controls', 'dayPanel');
      b.id = 'day-' + i;
      b.innerHTML = '<span class="day__wd">' + WD[dt.getDay()] + '</span><span class="day__d">' + dt.getDate() + '</span><span class="day__m">' + MON_SHORT[dt.getMonth()] + '</span>' + (day.stop ? '<i class="day__flag" title="Заезд и выезд невозможны"></i>' : '');
      b.addEventListener('click', function () { select(i, true); });
      daysBox.appendChild(b);
    });
    daysBox.addEventListener('keydown', function (e) {
      var cur = AFISHA.findIndex(function (_, i) { return daysBox.children[i].classList.contains('is-selected'); });
      if (e.key === 'ArrowRight' && cur < AFISHA.length - 1) { select(cur + 1, true); daysBox.children[cur + 1].focus(); }
      if (e.key === 'ArrowLeft' && cur > 0) { select(cur - 1, true); daysBox.children[cur - 1].focus(); }
    });
    select(0, false);
  }
  function select(i, anim) {
    var day = AFISHA[i], dt = parse(day.d);
    Array.prototype.forEach.call(daysBox.children, function (b, j) {
      b.classList.toggle('is-selected', j === i);
      b.setAttribute('aria-selected', String(j === i));
      b.tabIndex = j === i ? 0 : -1;
    });
    panel.setAttribute('aria-labelledby', 'day-' + i);
    var tag = day.type === 'tour'
      ? '<span class="day-panel__tag day-panel__tag--tour">Новогодний тур</span>'
      : '<span class="day-panel__tag day-panel__tag--base">По основному тарифу</span>';
    var warn = day.stop ? '<p class="day-panel__warn"><svg><use href="#i-alert"/></svg>Заезд и выезд в этот день невозможны</p>' : '';
    var ev = day.events.map(function (e) {
      return '<li class="event"><span class="event__time">' + esc(e.t) + '</span><div><p class="event__title">' + esc(e.title) +
        (e.only === 'banquet' ? '<span class="event__tag">тариф с банкетом</span>' : '') + '</p><p class="event__desc">' + esc(e.desc) + '</p></div></li>';
    }).join('');
    panel.innerHTML = '<div><p class="day-panel__date">' + dt.getDate() + ' ' + MON[dt.getMonth()] + '</p><p style="color:var(--ink-3);margin-top:6px">' + WD_FULL[dt.getDay()] + '</p>' + tag + warn + '</div><ul class="events">' + ev + '</ul>';
    if (anim) { panel.classList.remove('is-anim'); void panel.offsetWidth; panel.classList.add('is-anim'); }
  }

  /* ===================== STICKY CTA (mobile) ===================== */
  var sticky = document.getElementById('stickyCta');
  var footer = document.querySelector('.final');
  if (sticky && hero && 'IntersectionObserver' in window) {
    var heroVisible = true, finalVisible = false;
    function syncSticky() {
      var on = !heroVisible && !finalVisible;
      sticky.classList.toggle('is-on', on);
      sticky.setAttribute('aria-hidden', String(!on));
      sticky.querySelector('a').tabIndex = on ? 0 : -1;
    }
    new IntersectionObserver(function (en) { heroVisible = en[0].isIntersecting; syncSticky(); }, { threshold: 0.15 }).observe(hero);
    if (footer) new IntersectionObserver(function (en) { finalVisible = en[0].isIntersecting; syncSticky(); }).observe(footer);
  }

  /* ===================== МОДАЛКА ===================== */
  var lastFocus = null;
  function openModal(m, trigger) {
    lastFocus = trigger || document.activeElement;
    m.hidden = false; document.body.style.overflow = 'hidden';
    var f = m.querySelector('[data-close]'); if (f) f.focus();
  }
  document.querySelectorAll('[data-open]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var m = document.getElementById(btn.getAttribute('data-open'));
      if (m) openModal(m, btn);
    });
  });
  function closeModal(m) { m.hidden = true; document.body.style.overflow = ''; if (lastFocus) lastFocus.focus(); }
  document.querySelectorAll('.modal').forEach(function (m) {
    m.addEventListener('click', function (e) { if (e.target === m || e.target.closest('[data-close]')) closeModal(m); });
  });
  document.addEventListener('keydown', function (e) {
    var open = document.querySelector('.modal:not([hidden])');
    if (e.key === 'Tab' && open) { // фокус не уходит из открытого окна
      var f = Array.prototype.filter.call(open.querySelectorAll('a[href],button:not([disabled]),input,select,textarea'), function (el) { return el.offsetParent !== null; });
      if (!f.length) return;
      if (e.shiftKey && document.activeElement === f[0]) { e.preventDefault(); f[f.length - 1].focus(); }
      else if (!e.shiftKey && document.activeElement === f[f.length - 1]) { e.preventDefault(); f[0].focus(); }
      return;
    }
    if (e.key !== 'Escape') return;
    document.querySelectorAll('.modal:not([hidden])').forEach(closeModal);
    if (hdr.classList.contains('is-open')) closeMenu();
  });

  /* ===================== ЗАЯВКА СО СКИДКОЙ ===================== */
  (function () {
    var m = document.getElementById('lead-modal'), form = document.getElementById('leadForm');
    if (!m || !form) return;
    var ok = document.getElementById('leadOk'), err = document.getElementById('leadErr');
    var fName = form.elements.namedItem('name'); // form.name — это атрибут формы, не поле
    document.querySelectorAll('[data-open="lead-modal"]').forEach(function (b) {
      b.addEventListener('click', function () {
        form.hidden = false; ok.hidden = true; err.hidden = true;
        if (b.getAttribute('data-lead')) form.tariff.value = b.getAttribute('data-lead');
        setTimeout(function () { fName.focus(); }, 30);
      });
    });
    form.phone.addEventListener('input', function () { // +7 (XXX) XXX-XX-XX
      var d = this.value.replace(/\D/g, '');
      if (d[0] === '8' || d[0] === '7') d = d.slice(1);
      d = d.slice(0, 10);
      var r = '+7';
      if (d.length) r += ' (' + d.slice(0, 3);
      if (d.length >= 3) r += ')';
      if (d.length > 3) r += ' ' + d.slice(3, 6);
      if (d.length > 6) r += '-' + d.slice(6, 8);
      if (d.length > 8) r += '-' + d.slice(8, 10);
      this.value = d.length ? r : '';
    });
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var bad = null, msg = '';
      [fName, form.phone].forEach(function (i) { i.classList.remove('is-bad'); i.removeAttribute('aria-invalid'); });
      if (!fName.value.trim()) { bad = fName; msg = 'Укажите имя'; }
      else if (form.phone.value.replace(/\D/g, '').length < 11) { bad = form.phone; msg = 'Укажите телефон полностью'; }
      else if (!form.agree.checked) { bad = form.agree; msg = 'Нужно согласие на обработку данных'; }
      if (bad) {
        err.textContent = msg; err.hidden = false;
        if (bad !== form.agree) { bad.classList.add('is-bad'); bad.setAttribute('aria-invalid', 'true'); }
        bad.focus(); return;
      }
      err.hidden = true;
      var data = {};
      Array.prototype.forEach.call(form.elements, function (el) {
        if (!el.name) return;
        data[el.name] = el.type === 'checkbox' ? (el.checked ? 1 : '') : el.value;
      });
      data.page = location.href;
      form.classList.add('is-busy');
      var btnText = form.querySelector('.lead__btn-text'), btnWas = btnText ? btnText.textContent : '';
      if (btnText) btnText.textContent = 'Отправляем…';
      function done() { form.classList.remove('is-busy'); if (btnText) btnText.textContent = btnWas; }
      function fail(msg, field) {
        done();
        err.textContent = msg || 'Не удалось отправить заявку. Попробуйте ещё раз или позвоните нам.';
        err.hidden = false;
        var f = field && form.elements.namedItem(field);
        if (f && f !== form.agree) { f.classList.add('is-bad'); f.setAttribute('aria-invalid', 'true'); f.focus(); }
      }
      fetch(KC.leadUrl, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(data), credentials: 'omit' })
        .then(function (r) { return r.json().catch(function () { return { ok: false }; }); })
        .then(function (res) {
          if (!res || !res.ok) return fail(res && res.message, res && res.field);
          done();
          reachGoal('ny_lead_send', { tariff: data.tariff, guests: data.guests, room: data.room || 'help' });
          form.hidden = true; ok.hidden = false;
          ok.querySelector('[data-close]').focus();
          form.reset();
        })
        .catch(function () { fail(); });
    });
  })();

  /* ===================== КАРТА В ПОДВАЛЕ ===================== */
  // Яндекс Карты JS API 2.1 (как на kamenniy-cvetok.ru) грузится, только когда подвал близко.
  // Если API недоступен — подставляем виджет-iframe.
  (function () {
    var box = document.getElementById('ftrMap');
    if (!box) return;
    var ll = box.getAttribute('data-ll').split(',').map(Number), started = false;
    function fallback() {
      if (box.querySelector('iframe')) return;
      box.innerHTML = '<iframe src="https://yandex.ru/map-widget/v1/?ll=' + ll[1] + '%2C' + ll[0] + '&z=13&pt=' + ll[1] + '%2C' + ll[0] +
        '%2Cpm2rdm" title="Отель «Каменный цветок» на карте" loading="lazy" allowfullscreen></iframe>';
    }
    function draw() {
      window.ymaps.ready(function () {
        var map = new window.ymaps.Map(box, { center: ll, zoom: 13, controls: ['fullscreenControl'] }, { suppressMapOpenBlock: false });
        map.controls.add('zoomControl', { position: { right: 10, top: 56 } }); // слева карточка «Как добраться»
        map.behaviors.disable('scrollZoom');
        map.geoObjects.add(new window.ymaps.Placemark(ll,
          { hintContent: 'Отель «Каменный цветок»', balloonContent: '<b>Отель «Каменный цветок»</b><br>' + esc(box.getAttribute('data-addr') || '') },
          { preset: 'islands#redDotIcon' }));
      });
    }
    function start() {
      if (started) return; started = true;
      if (window.ymaps) return draw();
      var s = document.createElement('script');
      s.src = 'https://api-maps.yandex.ru/2.1/?lang=ru_RU';
      s.onload = function () { window.ymaps ? draw() : fallback(); };
      s.onerror = fallback;
      document.head.appendChild(s);
      setTimeout(function () { if (!box.children.length) fallback(); }, 8000);
    }
    if ('IntersectionObserver' in window) {
      var io = new IntersectionObserver(function (en) { if (en[0].isIntersecting) { io.disconnect(); start(); } }, { rootMargin: '400px 0px' });
      io.observe(box);
    } else start();
  })();

  /* ===================== НОМЕРА: ОКНО С ПАРАМЕТРАМИ ===================== */
  // Данные — раздел «Номера» админки. photos: [{src, s}], cover — индекс обложки.
  var ROOMS = KC.rooms || {};

  (function roomModal() {
    var m = document.getElementById('room-modal');
    if (!m) return;
    var $ = function (id) { return document.getElementById(id); };
    var bg = $('rmBg'), photo = $('rmPhoto'), thumbs = $('rmThumbs'), count = $('rmCount');
    var cur = { slug: null, i: 0, n: 0, name: '' };
    function src(slug, k, small) { var p = ROOMS[slug].photos[k - 1]; return p ? (small ? p.s : p.src) : ''; }

    function show(i) {
      cur.i = (i + cur.n) % cur.n;
      photo.src = src(cur.slug, cur.i + 1);
      bg.src = src(cur.slug, cur.i + 1, true);
      photo.alt = cur.name + ', фото ' + (cur.i + 1) + ' из ' + cur.n;
      count.textContent = (cur.i + 1) + ' / ' + cur.n;
      var on = null;
      thumbs.querySelectorAll('button').forEach(function (b, k) {
        if (k === cur.i) { b.setAttribute('aria-current', 'true'); on = b; } else b.removeAttribute('aria-current');
      });
      if (on) thumbs.scrollTo({ left: on.offsetLeft - (thumbs.clientWidth - on.offsetWidth) / 2, behavior: 'smooth' });
      // подгружаем соседние фото заранее
      [cur.i + 2, cur.i].forEach(function (k) { var im = new Image(); im.src = src(cur.slug, (k % cur.n) + 1); });
    }

    function open(slug, trigger) {
      var r = ROOMS[slug]; if (!r) return;
      var tmp = document.createElement('span'); tmp.innerHTML = r.name;
      cur.slug = slug; cur.name = tmp.textContent; cur.n = r.photos.length;
      if (!cur.n) return;
      $('rmType').textContent = r.type;
      $('rmTitle').innerHTML = r.name;
      $('rmLead').innerHTML = r.lead;
      $('rmFacts').innerHTML =
        '<li><b>до&nbsp;' + r.guests + '</b><span>гостей</span></li>' +
        '<li><b>' + r.area + '</b><span>м²</span></li>' +
        '<li><b>' + r.rooms + '</b><span>' + r.roomsWord + '</span></li>';
      $('rmTags').innerHTML = r.tags.map(function (t) { return '<li><svg><use href="#i-check"/></svg>' + esc(t) + '</li>'; }).join('');
      $('rmSpecs').innerHTML = r.specs.map(function (s) { return '<div>' + (s[0] ? '<dt>' + s[0] + '</dt>' : '') + '<dd>' + s[1] + '</dd></div>'; }).join('');
      var book = $('rmBook');
      book.setAttribute('data-book', 'room:' + slug);
      book.href = bookingUrl('room:' + slug);
      var t = '';
      for (var k = 1; k <= cur.n; k++) {
        t += '<button type="button" data-rm-i="' + (k - 1) + '" aria-label="Фото ' + k + ' из ' + cur.n + '"><img src="' + src(slug, k, true) + '" alt="" loading="lazy"></button>';
      }
      thumbs.innerHTML = t;
      openModal(m, trigger);
      m.querySelector('.rm__info').scrollTop = 0; m.querySelector('.rm').scrollTop = 0;
      show(r.cover || 0);
    }

    document.querySelectorAll('[data-room]').forEach(function (b) {
      b.addEventListener('click', function () { open(b.getAttribute('data-room'), b); });
    });
    m.addEventListener('click', function (e) {
      var nav = e.target.closest('[data-rm]');
      if (nav) { show(cur.i + (nav.getAttribute('data-rm') === 'next' ? 1 : -1)); return; }
      var th = e.target.closest('[data-rm-i]');
      if (th) show(+th.getAttribute('data-rm-i'));
    });
    m.addEventListener('keydown', function (e) {
      if (m.hidden || e.target.closest('.rm__info')) return;
      if (e.key === 'ArrowLeft' || e.key === 'ArrowRight') { e.preventDefault(); show(cur.i + (e.key === 'ArrowRight' ? 1 : -1)); }
    });
    // свайп по фото на телефоне
    var x0 = null, stage = photo.parentNode;
    stage.addEventListener('touchstart', function (e) { x0 = e.touches[0].clientX; }, { passive: true });
    stage.addEventListener('touchend', function (e) {
      if (x0 === null) return;
      var dx = e.changedTouches[0].clientX - x0; x0 = null;
      if (Math.abs(dx) > 40) show(cur.i + (dx < 0 ? 1 : -1));
    });
  })();

  /* ===================== ПОИСК НОМЕРОВ (→ модуль TravelLine) ===================== */
  document.querySelectorAll('[data-tls]').forEach(function (f) {
    var P = {};
    try { P = JSON.parse(f.getAttribute('data-p')) || {}; } catch (e) { /* параметры по умолчанию */ }
    var DAY = 864e5;
    var MON = ['января', 'февраля', 'марта', 'апреля', 'мая', 'июня', 'июля', 'августа', 'сентября', 'октября', 'ноября', 'декабря'];
    var WD = ['вс', 'пн', 'вт', 'ср', 'чт', 'пт', 'сб'];
    var inp = f.querySelector('[data-in]'), outp = f.querySelector('[data-out]');
    var hN = f.querySelector('[data-nights]'), hA = f.querySelector('[data-adults]'), hC = f.querySelector('[data-children]');
    var gbtn = f.querySelector('.tls__gbtn'), pop = f.querySelector('.tls__pop'), agesBox = f.querySelector('[data-ages]');
    var st = { adults: +hA.value || 2, kids: [] };

    function parse(v) { var m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(v || ''); return m ? Date.UTC(+m[1], +m[2] - 1, +m[3]) : NaN; }
    function iso(t) { return new Date(t).toISOString().slice(0, 10); }
    function label(t) { var d = new Date(t); return d.getUTCDate() + ' ' + MON[d.getUTCMonth()] + ', ' + WD[d.getUTCDay()]; }
    function plural(n, a, b, c) { var n10 = n % 10, n100 = n % 100; return n + ' ' + (n10 === 1 && n100 !== 11 ? a : (n10 >= 2 && n10 <= 4 && (n100 < 10 || n100 >= 20) ? b : c)); }
    function show(k, v) { var el = f.querySelector('[data-show="' + k + '"]'); if (el) el.textContent = v; }

    function syncDates(changed) {
      var a = parse(inp.value), b = parse(outp.value), min = parse(inp.min);
      if (isNaN(a) || a < min) a = min;
      var keep = +hN.value || 1;
      if (isNaN(b) || b <= a) b = changed === 'out' ? a + DAY : a + keep * DAY;
      inp.value = iso(a); outp.value = iso(b); outp.min = iso(a + DAY);
      var n = Math.round((b - a) / DAY);
      hN.value = n;
      show('in', label(a)); show('out', label(b)); show('nights', plural(n, 'ночь', 'ночи', 'ночей'));
    }
    inp.addEventListener('change', function () { syncDates('in'); });
    outp.addEventListener('change', function () { syncDates('out'); });
    // Клик по любому месту поля открывает календарь браузера
    [inp, outp].forEach(function (el) {
      el.closest('.tls__f').addEventListener('click', function (e) {
        if (e.target !== el && typeof el.showPicker === 'function') { e.preventDefault(); try { el.showPicker(); } catch (er) { el.focus(); } }
      });
      el.addEventListener('click', function () { if (typeof el.showPicker === 'function') { try { el.showPicker(); } catch (er) { /* уже открыт */ } } });
    });

    function ageSelect(i) {
      var s = document.createElement('select');
      s.setAttribute('aria-label', 'Возраст ' + (i + 1) + '-го ребёнка');
      s.innerHTML = '<option value="">Возраст</option>' + Array.apply(null, Array(12)).map(function (_, a) {
        return '<option value="' + a + '">' + (a === 0 ? 'до 1 года' : plural(a, 'год', 'года', 'лет')) + '</option>';
      }).join('');
      if (st.kids[i] !== null && st.kids[i] !== undefined) s.value = st.kids[i];
      s.addEventListener('change', function () { st.kids[i] = s.value === '' ? null : +s.value; s.classList.remove('is-err'); syncGuests(); });
      var w = document.createElement('label');
      w.className = 'tls__age';
      w.innerHTML = '<span>' + (i + 1) + '-й ребёнок</span>';
      w.appendChild(s);
      return w;
    }
    function syncGuests(rebuild) {
      f.querySelector('[data-count="adults"]').textContent = st.adults;
      f.querySelector('[data-count="kids"]').textContent = st.kids.length;
      f.querySelector('[data-step="adults"][data-d="-1"]').disabled = st.adults <= 1;
      f.querySelector('[data-step="adults"][data-d="1"]').disabled = st.adults >= 9;
      f.querySelector('[data-step="kids"][data-d="-1"]').disabled = st.kids.length <= 0;
      f.querySelector('[data-step="kids"][data-d="1"]').disabled = st.kids.length >= 8;
      if (rebuild) {
        agesBox.innerHTML = '';
        st.kids.forEach(function (_, i) { agesBox.appendChild(ageSelect(i)); });
        agesBox.hidden = !st.kids.length;
      }
      hA.value = st.adults;
      var ages = st.kids.filter(function (a) { return a !== null; });
      hC.value = ages.join(';');
      hC.disabled = !st.kids.length;
      show('guests', plural(st.adults, 'взрослый', 'взрослых', 'взрослых') + (st.kids.length ? ', ' + plural(st.kids.length, 'ребёнок', 'ребёнка', 'детей') : ''));
    }
    function missingAge() {
      var bad = null;
      agesBox.querySelectorAll('select').forEach(function (s) { if (s.value === '') { s.classList.add('is-err'); bad = bad || s; } });
      return bad;
    }
    function openPop(on) {
      if (on === !pop.hidden) return;
      if (!on && missingAge()) { agesBox.querySelector('select.is-err').focus(); return; }
      pop.hidden = !on;
      gbtn.setAttribute('aria-expanded', on ? 'true' : 'false');
      f.classList.toggle('is-open', on);
      if (!on) gbtn.focus({ preventScroll: true });
      if (on && pop.getBoundingClientRect().bottom > window.innerHeight) pop.scrollIntoView({ block: 'end', behavior: 'smooth' });
    }
    gbtn.addEventListener('click', function () { openPop(pop.hidden); });
    f.querySelector('.tls__done').addEventListener('click', function () { openPop(false); });
    pop.addEventListener('click', function (e) {
      var b = e.target.closest('[data-step]');
      if (!b || b.disabled) return;
      var d = +b.getAttribute('data-d');
      if (b.getAttribute('data-step') === 'adults') st.adults = Math.max(1, Math.min(9, st.adults + d));
      else if (d > 0 && st.kids.length < 8) st.kids.push(null);
      else if (d < 0) st.kids.pop();
      syncGuests(b.getAttribute('data-step') === 'kids');
      if (d > 0 && b.getAttribute('data-step') === 'kids') { var ss = agesBox.querySelectorAll('select'); ss[ss.length - 1].focus(); }
    });
    document.addEventListener('click', function (e) { if (!pop.hidden && !e.target.closest('.tls__f--g')) openPop(false); });
    f.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !pop.hidden) { e.preventDefault(); openPop(false); } });

    f.addEventListener('submit', function (e) {
      e.preventDefault();
      if (missingAge()) { openPop(true); agesBox.querySelector('select.is-err').focus(); return; }
      syncDates();
      var q = new URLSearchParams();
      q.set(P.date || 'date', inp.value);
      q.set(P.nights || 'nights', hN.value);
      q.set(P.adults || 'adults', hA.value);
      if (st.kids.length) q.set(P.children || 'children-age', hC.value);
      reachGoal(f.getAttribute('data-goal-submit') || 'ny_search', { date: inp.value, nights: +hN.value, adults: st.adults, children: st.kids.length });
      // «;» в возрастах детей оставляем как есть — так передаёт и виджет TravelLine
      var url = f.action + (f.action.indexOf('?') === -1 ? '?' : '&') + q.toString().replace(/%3B/g, ';');
      window.location.href = url;
    });

    var now = new Date();
    inp.min = iso(Date.UTC(now.getFullYear(), now.getMonth(), now.getDate()));
    syncDates();
    syncGuests(true);
  });

})();
