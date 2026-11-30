/* Блоки страницы «Каменный цветок» для редактора WordPress.
 * Описание блоков и полей приходит из PHP (inc/blocks.php → window.KC_BLOCKS).
 * Превью — настоящая вёрстка темы (рендер на сервере). Тексты правятся прямо на превью: сервер помечает
 * поля блока тегом <kc-t data-f="ключ">, здесь они становятся редактируемыми. Фото — клик по картинке.
 * Панель справа — для того, чего на экране не видно (alt, баннеры для телефона, окно меню…). */
(function (wp) {
  'use strict';
  var cfg = window.KC_BLOCKS || { blocks: [] };
  var el = wp.element.createElement, Fragment = wp.element.Fragment;
  var useState = wp.element.useState, useEffect = wp.element.useEffect, useRef = wp.element.useRef;
  var be = wp.blockEditor, c = wp.components;

  function imgUrl(v) {
    if (!v) return '';
    return /^(https?:)?\/\/|^\//.test(v) ? v : cfg.imgBase + v;
  }

  /* ---------- Строки многострочных полей ---------- */
  // Как kc_lines() в PHP: номер среди непустых строк → номер в исходном тексте
  function rawIndex(raw, i) {
    for (var k = 0, n = -1; k < raw.length; k++) if (raw[k].trim() !== '' && ++n === i) return k;
    return -1;
  }
  var PREFIX = /^(\+ |- |!\s*)/; // «+ » подсвечен, «- » не входит, «! » строка выделена
  function setLine(value, i, p, text) {
    var raw = String(value || '').split(/\r?\n/), k = rawIndex(raw, i);
    if (k < 0) return value;
    var line = raw[k].trim(), m = line.match(PREFIX), pre = m ? m[0] : '', rest = line.slice(pre.length);
    if (p === null) rest = text;
    else {
      var parts = rest.split('|').map(function (s) { return s.trim(); });
      while (parts.length <= p) parts.push('');
      parts[p] = text;
      rest = parts.join(' | ');
    }
    raw[k] = pre + rest;
    return raw.join('\n');
  }
  function insertLine(value, i, text) {
    var raw = String(value || '').split(/\r?\n/), k = rawIndex(raw, i);
    raw.splice(k < 0 ? raw.length : k + 1, 0, text);
    return raw.join('\n');
  }
  function removeLine(value, i) {
    var raw = String(value || '').split(/\r?\n/), k = rawIndex(raw, i);
    if (k >= 0) raw.splice(k, 1);
    return raw.join('\n');
  }

  // HTML из редактируемого элемента → значение поля
  function readHtml(node) {
    return node.innerHTML
      .replace(/<br\s*\/?>\s*$/i, '')          // хвостовой <br>, который добавляет браузер
      .replace(/&nbsp;/g, '\u00a0')
      .replace(/&amp;/g, '&')
      .replace(/<div>/gi, '<br>').replace(/<\/div>/gi, '')
      .trim();
  }

  /* ---------- Выбор фото в медиатеке ---------- */
  function pickImage(title, onSelect) {
    if (!wp.media) return;
    var frame = wp.media({ title: title, library: { type: 'image' }, multiple: false, button: { text: 'Поставить это фото' } });
    frame.on('select', function () { onSelect(frame.state().get('selection').first().toJSON().url); });
    frame.open();
  }

  /* ---------- Превью с правкой на месте ---------- */
  function Preview(props) {
    var b = props.block, attrs = props.attributes, setAttributes = props.setAttributes;
    var st = useState(null), html = st[0], setHtml = st[1];
    var ld = useState(false), loading = ld[0], setLoading = ld[1];
    var box = useRef(null);
    var shown = useRef(null);     // атрибуты, которым соответствует то, что сейчас на экране
    var focusNext = useRef(null); // после перерисовки поставить курсор в этот пункт
    var latest = useRef(attrs);
    latest.current = attrs;

    var key = JSON.stringify(attrs);
    useEffect(function () {
      if (shown.current && JSON.stringify(shown.current) === key) return; // правка уже видна (набрана на превью)
      var snap = attrs, alive = true;
      setLoading(true);
      var t = setTimeout(function () {
        wp.apiFetch({
          path: '/wp/v2/block-renderer/' + b.name + '?context=edit',
          method: 'POST',
          data: { attributes: snap, post_id: wp.data.select('core/editor').getCurrentPostId() }
        }).then(function (r) {
          if (!alive) return;
          shown.current = Object.assign({}, snap);
          setHtml({ h: r.rendered || '', n: Date.now() }); // новый ключ — элемент пересоздаётся, даже если HTML тот же (после отмены)
          setLoading(false);
        }).catch(function () { if (alive) { setLoading(false); setHtml({ h: '<div class="kc-ph">Не удалось показать превью блока. Сохраните страницу и обновите редактор.</div>', n: Date.now() }); } });
      }, html === null ? 0 : 350);
      return function () { alive = false; clearTimeout(t); };
    }, [key]);

    // Оживить превью: тексты — редактируемые, фото — по клику
    useEffect(function () {
      var root = box.current;
      if (!root || html === null) return;
      var doc = root.ownerDocument;
      var defs = {};
      b.fields.forEach(function (f) { defs[f.key] = f; });

      function commit(node) {
        var f = node.getAttribute('data-f'), cur = latest.current[f];
        var v = readHtml(node);
        var i = node.hasAttribute('data-i') ? +node.getAttribute('data-i') : null;
        var p = node.hasAttribute('data-p') ? +node.getAttribute('data-p') : null;
        var nv = i === null ? v : setLine(cur, i, p, v);
        if (nv === cur) return;
        var o = {}; o[f] = nv;
        shown.current = Object.assign({}, latest.current, o); // текст уже на экране — сервер не дёргаем
        setAttributes(o);
      }

      root.querySelectorAll('kc-t[data-f]').forEach(function (node) {
        var f = defs[node.getAttribute('data-f')];
        if (!f) return;
        var isLine = node.hasAttribute('data-i'), isPart = node.hasAttribute('data-p');
        node.setAttribute('contenteditable', f.type === 'text' || isPart ? 'plaintext-only' : 'true');
        // Обёртка внутри flex/grid-родителя с вложенными тегами (плашка «<b>−10%</b>текст») — раскладка как у родителя
        var pcs = doc.defaultView.getComputedStyle(node.parentElement);
        if (/flex|grid/.test(pcs.display) && node.querySelector('*:not(br)')) {
          ['display', 'flexDirection', 'flexWrap', 'alignItems', 'justifyContent', 'gap', 'gridAutoFlow'].forEach(function (k) { node.style[k] = pcs[k]; });
          if (/^inline-/.test(pcs.display)) node.style.display = pcs.display.replace('inline-', '');
        }
        node.setAttribute('spellcheck', 'true');
        node.setAttribute('title', f.label.replace(/^[^:]+:\s*/, '') + ' — кликните и печатайте');
        node.addEventListener('input', function () { commit(node); });
        node.addEventListener('paste', function (e) { // вставка — только текстом, без чужих стилей
          e.preventDefault();
          doc.execCommand('insertText', false, (e.clipboardData || window.clipboardData).getData('text/plain').replace(/\s*\n\s*/g, ' '));
        });
        node.addEventListener('keydown', function (e) {
          if (e.key === 'Escape') { node.blur(); return; }
          if (e.key === 'Enter') {
            e.preventDefault();
            var k = node.getAttribute('data-f');
            if (isLine && !isPart) { // новый пункт списка после текущего
              commit(node);
              var i = +node.getAttribute('data-i');
              focusNext.current = { f: k, i: i + 1, select: true };
              var o = {}; o[k] = insertLine(latest.current[k], i, 'Новый пункт');
              setAttributes(o);
            } else if (f.type === 'textarea' && !isLine) {
              doc.execCommand('insertLineBreak'); // перенос строки внутри текста
            } else node.blur();
          }
          if (e.key === 'Backspace' && isLine && !isPart && node.textContent.trim() === '') { // пустой пункт — удалить
            e.preventDefault();
            var k2 = node.getAttribute('data-f'), i2 = +node.getAttribute('data-i');
            focusNext.current = i2 > 0 ? { f: k2, i: i2 - 1, end: true } : null;
            var o2 = {}; o2[k2] = removeLine(latest.current[k2], i2);
            setAttributes(o2);
          }
        });
      });

      // Фото: ищем картинки полей блока по адресу; у каждой — кнопка «Заменить фото» (у фона — в углу раздела)
      var hosts = [], pickers = [];
      b.fields.forEach(function (f) {
        if (f.type !== 'image') return;
        var url = imgUrl(latest.current[f.key]);
        if (!url) return;
        var img = Array.prototype.find.call(root.querySelectorAll('img:not([data-kc-img])'), function (im) { return im.getAttribute('src') === url; });
        if (!img) return;
        img.setAttribute('data-kc-img', f.key);
        var label = f.label.replace(/^[^:]+:\s*/, '');
        var pick = function (e) {
          if (e) { e.preventDefault(); e.stopPropagation(); }
          pickImage(label, function (u) { var o = {}; o[f.key] = u; setAttributes(o); });
        };
        pickers.push({ img: img, pick: pick });
        var bg = img.closest('[aria-hidden="true"]');
        var host = bg ? (img.closest('section') || root) : (img.parentElement.tagName === 'PICTURE' ? img.parentElement.parentElement : img.parentElement);
        if (hosts.indexOf(host) > -1) return;
        hosts.push(host);
        host.classList.add('kc-imghost');
        if (doc.defaultView.getComputedStyle(host).position === 'static') host.style.position = 'relative';
        var btn = doc.createElement('button');
        btn.type = 'button';
        btn.className = 'kc-imgbtn' + (bg ? ' kc-imgbtn--bg' : '');
        btn.textContent = bg ? 'Заменить фон' : 'Заменить фото';
        btn.title = label;
        btn.addEventListener('click', pick);
        host.appendChild(btn);
      });

      // Клик по самой картинке (даже если сверху подпись или затемнение) — тоже замена
      var onImgClick = function (e) {
        if (e.target.closest && (e.target.closest('kc-t') || e.target.closest('.kc-imgbtn'))) return;
        var hit = pickers.find(function (x) {
          if (x.img.closest('[aria-hidden="true"]')) return false; // фон — только кнопкой, по нему кликают ради текста
          var r = x.img.getBoundingClientRect();
          return e.clientX >= r.left && e.clientX <= r.right && e.clientY >= r.top && e.clientY <= r.bottom;
        });
        if (hit) hit.pick(e);
      };
      root.addEventListener('dblclick', onImgClick);

      // ссылки в превью никуда не ведут
      var stop = function (e) { if (e.target.closest && e.target.closest('a')) e.preventDefault(); };
      root.addEventListener('click', stop);

      var fn = focusNext.current;
      if (fn) {
        focusNext.current = null;
        var t = root.querySelector('kc-t[data-f="' + fn.f + '"][data-i="' + fn.i + '"]');
        if (t) {
          t.focus();
          var r = doc.createRange(); r.selectNodeContents(t); if (fn.end) r.collapse(false);
          var s = doc.getSelection(); s.removeAllRanges(); s.addRange(r);
        }
      }
      return function () { root.removeEventListener('click', stop); root.removeEventListener('dblclick', onImgClick); };
    }, [html]);

    if (html === null) return el('div', { className: 'kc-loading' }, el(c.Spinner));
    return el('div', { key: html.n, ref: box, className: 'kc-preview' + (loading ? ' is-loading' : ''), dangerouslySetInnerHTML: { __html: html.h } });
  }

  /* ---------- Панель справа ---------- */
  function ImageField(props) {
    var f = props.field, value = props.value, def = props.def;
    return el('div', { className: 'kc-imgfield' },
      el('p', { className: 'kc-imgfield__label' }, f.label),
      value ? el('img', { src: imgUrl(value), alt: '', className: 'kc-imgfield__img' }) : el('p', { className: 'kc-imgfield__none' }, 'Без фото'),
      el('div', { className: 'kc-imgfield__btns' },
        el(be.MediaUploadCheck, null,
          el(be.MediaUpload, {
            allowedTypes: ['image'],
            onSelect: function (m) { props.onChange(m.url); },
            render: function (o) { return el(c.Button, { variant: 'secondary', onClick: o.open }, value ? 'Заменить' : 'Выбрать фото'); }
          })
        ),
        value ? el(c.Button, { variant: 'tertiary', isDestructive: true, onClick: function () { props.onChange(''); } }, 'Убрать') : null,
        value !== def && def ? el(c.Button, { variant: 'tertiary', onClick: function () { props.onChange(def); } }, 'Как было') : null
      ),
      f.help ? el('p', { className: 'components-base-control__help' }, f.help) : null
    );
  }

  function control(f, attrs, setAttributes, defs) {
    var v = attrs[f.key];
    var set = function (nv) { var o = {}; o[f.key] = nv; setAttributes(o); };
    // в панели подпись без префикса группы: «Тариф 1: фото» → «Фото»
    var label = f.label.indexOf(':') > -1 ? f.label.split(':').slice(1).join(':').trim() : f.label;
    label = label.charAt(0).toUpperCase() + label.slice(1);
    var common = { key: f.key, label: label, help: f.help || undefined, __nextHasNoMarginBottom: true };
    switch (f.type) {
      case 'image':
        return el(ImageField, { key: f.key, field: Object.assign({}, f, { label: label }), value: v, def: defs[f.key], onChange: set });
      case 'checkbox':
        return el(c.ToggleControl, Object.assign(common, { checked: !!v, onChange: set }));
      case 'number':
        return el(c.TextControl, Object.assign(common, { type: 'number', value: v, onChange: function (x) { set(parseInt(x, 10) || 0); }, __next40pxDefaultSize: true }));
      case 'textarea':
        var rows = Math.min(10, Math.max(3, String(v || '').split('\n').length + 1));
        return el(c.TextareaControl, Object.assign(common, { rows: rows, value: v, onChange: set }));
      default:
        return el(c.TextControl, Object.assign(common, { value: v, onChange: set, __next40pxDefaultSize: true }));
    }
  }

  // Группы панели: по префиксу подписи до «:» («Карточка 1», «Тариф 2», «Окно меню»), остальное — «Заголовок и тексты»
  function groups(fields) {
    var out = [], idx = {};
    fields.forEach(function (f) {
      var g = f.label.indexOf(':') > -1 ? f.label.split(':')[0].trim() : 'Заголовок и тексты';
      if (!(g in idx)) { idx[g] = out.length; out.push({ title: g, fields: [] }); }
      out[idx[g]].fields.push(f);
    });
    return out;
  }

  cfg.blocks.forEach(function (b) {
    var defs = {};
    Object.keys(b.attributes).forEach(function (k) { defs[k] = b.attributes[k]['default']; });
    var slug = b.name.split('/')[1];

    wp.blocks.registerBlockType(b.name, {
      apiVersion: 3,
      title: b.title,
      description: b.desc,
      category: 'kc',
      icon: b.icon,
      attributes: b.attributes,
      supports: { html: false, className: false, customClassName: false },
      example: { attributes: {} },
      edit: function (props) {
        var blockProps = be.useBlockProps({ className: 'kc-block kc-block--' + slug });
        var extra = null;
        if (slug === 'rooms') extra = el(c.PanelBody, { title: 'Сами номера', initialOpen: true },
          el('p', null, 'Фото, описание и параметры номеров редактируются в разделе «Номера».'),
          el(c.Button, { variant: 'secondary', href: cfg.links.rooms, target: '_blank' }, 'Открыть «Номера»'));
        if (slug === 'afisha') extra = el(c.PanelBody, { title: 'Дни и события', initialOpen: true },
          el('p', null, 'Дни календаря и события — в разделе «Афиша».'),
          el(c.Button, { variant: 'secondary', href: cfg.links.afisha, target: '_blank' }, 'Открыть «Афишу»'));
        if (slug === 'early') extra = el(c.PanelBody, { title: 'Включение акции', initialOpen: true },
          el('p', null, 'Акция включается и выключается для всего сайта в общих настройках.'),
          el(c.Button, { variant: 'secondary', href: cfg.links.site, target: '_blank' }, 'Общие настройки'));

        var hint = el('div', { className: 'kc-hint' },
          el('b', null, 'Тексты и фото правьте прямо на странице.'),
          ' Кликните по тексту и печатайте; Enter в списке — новый пункт, Backspace в пустом — удалить. Фото — кнопка «Заменить фото» на картинке или двойной клик по ней. ',
          'Здесь, справа, — всё то же полями плюс то, чего на экране не видно.');

        var panels = groups(b.fields).map(function (g) {
          return el(c.PanelBody, { key: g.title, title: g.title, initialOpen: false },
            g.fields.map(function (f) { return control(f, props.attributes, props.setAttributes, defs); }));
        });

        return el(Fragment, null,
          el(be.InspectorControls, null, el(c.PanelBody, null, hint), extra, panels),
          el('div', blockProps,
            el(Preview, { block: b, attributes: props.attributes, setAttributes: props.setAttributes })
          )
        );
      },
      save: function () { return null; }
    });
  });
})(window.wp);
