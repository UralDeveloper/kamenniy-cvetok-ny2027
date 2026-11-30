/* Блоки страницы «Каменный цветок» для редактора WordPress.
 * Описание блоков и полей приходит из PHP (inc/blocks.php → window.KC_BLOCKS).
 * Превью — настоящая вёрстка темы (рендер на сервере), поля — в панели справа, сгруппированы по карточкам. */
(function (wp) {
  'use strict';
  var cfg = window.KC_BLOCKS || { blocks: [] };
  var el = wp.element.createElement, Fragment = wp.element.Fragment;
  var be = wp.blockEditor, c = wp.components;
  var SSR = wp.serverSideRender;

  function imgUrl(v) {
    if (!v) return '';
    return /^(https?:)?\/\/|^\//.test(v) ? v : cfg.imgBase + v;
  }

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

        var panels = groups(b.fields).map(function (g, i) {
          return el(c.PanelBody, { key: g.title, title: g.title, initialOpen: i === 0 },
            g.fields.map(function (f) { return control(f, props.attributes, props.setAttributes, defs); }));
        });

        return el(Fragment, null,
          el(be.InspectorControls, null, extra, panels),
          el('div', blockProps,
            el(SSR, { block: b.name, attributes: props.attributes, httpMethod: 'POST' })
          )
        );
      },
      save: function () { return null; }
    });
  });
})(window.wp);
