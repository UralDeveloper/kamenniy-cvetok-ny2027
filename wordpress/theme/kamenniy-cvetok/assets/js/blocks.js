/* Редактор страниц: свои блоки «Карусель номеров», «Календарь афиши», «Форма TravelLine», стили кнопки. */
(function (wp) {
  var el = wp.element.createElement;
  var be = wp.blockEditor;
  var C = wp.components;
  var SSR = wp.serverSideRender;
  var links = window.KC_ED || {};

  // У кнопки — только стили темы (панель «Стили»): стандартные «Заливка»/«Контур» убираем
  wp.hooks.addFilter('blocks.registerBlockType', 'kc/button-styles', function (settings, name) {
    if (name === 'core/button' && settings.styles) {
      settings = Object.assign({}, settings, { styles: settings.styles.filter(function (s) { return s.name !== 'fill' && s.name !== 'outline'; }) });
    }
    return settings;
  });

  function linkPanel(title, text, href, btn) {
    return el(C.PanelBody, { title: title, initialOpen: true },
      el('p', null, text),
      el(C.Button, { variant: 'secondary', href: href, target: '_blank' }, btn));
  }

  wp.blocks.registerBlockType('kc/rooms', {
    edit: function (p) {
      var a = p.attributes;
      return el('div', be.useBlockProps({ className: 'kc-dynblock' }),
        el(be.InspectorControls, null,
          el(C.PanelBody, { title: 'Кнопки карточек' },
            el(C.TextControl, { label: 'Кнопка «Подробнее»', value: a.btnMore, onChange: function (v) { p.setAttributes({ btnMore: v }); }, __nextHasNoMarginBottom: true }),
            el('div', { style: { height: 12 } }),
            el(C.TextControl, { label: 'Кнопка бронирования', value: a.btnBook, onChange: function (v) { p.setAttributes({ btnBook: v }); }, __nextHasNoMarginBottom: true })),
          linkPanel('Номера', 'Фото, описания, гости, площадь — у каждого номера в разделе «Номера».', links.rooms, 'Открыть «Номера»')),
        el(SSR, { block: 'kc/rooms', attributes: a }));
    },
    save: function () { return null; }
  });

  wp.blocks.registerBlockType('kc/afisha', {
    edit: function () {
      return el('div', be.useBlockProps({ className: 'kc-dynblock' }),
        el(be.InspectorControls, null,
          linkPanel('Дни и события', 'Календарь строится из дней в разделе «Афиша».', links.afisha, 'Открыть «Афишу»')),
        el(SSR, { block: 'kc/afisha' }));
    },
    save: function () { return null; }
  });
  wp.blocks.registerBlockType('kc/tl-form', {
    edit: function (p) {
      var a = p.attributes;
      return el('div', be.useBlockProps({ className: 'kc-dynblock' }),
        el(be.InspectorControls, null,
          el(C.PanelBody, { title: 'Форма' },
            el(C.SelectControl, {
              label: 'Что показать', value: a.mode, __nextHasNoMarginBottom: true,
              options: [{ label: 'Строка поиска в стиле сайта', value: 'search' }, { label: 'Строка поиска TravelLine (их оформление)', value: 'search-tl' }, { label: 'Форма бронирования целиком', value: 'booking' }],
              help: a.mode === 'search' ? 'Даты и гости уходят в модуль бронирования TravelLine — на страницу «Бронирование».' : undefined,
              onChange: function (v) { p.setAttributes({ mode: v }); }
            })),
          linkPanel('TravelLine', 'Код интеграции, адрес модуля и ID тарифов — в настройках «Бронирование, акция, заявки».', links.tl, 'Открыть настройки')),
        el(SSR, { block: 'kc/tl-form', attributes: a }));
    },
    save: function () { return null; }
  });
})(window.wp);
