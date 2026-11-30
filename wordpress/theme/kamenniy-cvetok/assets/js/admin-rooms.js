/* Галерея номера в админке: добавить из медиатеки, порядок перетаскиванием, обложка ★ */
jQuery(function ($) {
  var $box = $('.kc-gal');
  if (!$box.length) return;
  var $list = $box.find('.kc-gal__list');
  var $ids = $box.find('input[name="kc_gallery"]');
  var $cover = $box.find('input[name="kc_cover"]');
  var frame;

  function sync() {
    var ids = $list.children().map(function () { return $(this).data('id'); }).get();
    $ids.val(ids.join(','));
    var c = +$cover.val();
    if (ids.length && ids.indexOf(c) === -1) { c = ids[0]; $cover.val(c); }
    if (!ids.length) $cover.val('');
    $list.children().each(function () { $(this).toggleClass('is-cover', $(this).data('id') === +$cover.val()); });
  }

  $list.sortable({ update: sync });

  $box.on('click', '.kc-gal__add', function (e) {
    e.preventDefault();
    if (!frame) {
      frame = wp.media({ title: 'Фото номера', button: { text: 'Добавить в галерею' }, library: { type: 'image' }, multiple: 'add' });
      frame.on('select', function () {
        frame.state().get('selection').each(function (a) {
          var id = a.get('id');
          if ($list.children('[data-id="' + id + '"]').length) return;
          var s = a.get('sizes') || {};
          var url = (s.thumbnail || s.medium || s.full || { url: a.get('url') }).url;
          $('<li>').attr('data-id', id).data('id', id)
            .append($('<img alt="">').attr('src', url))
            .append('<button type="button" class="kc-gal__cover" title="Сделать обложкой">★</button>')
            .append('<button type="button" class="kc-gal__del" title="Убрать из галереи">×</button>')
            .appendTo($list);
        });
        sync();
      });
    }
    frame.open();
  });

  $box.on('click', '.kc-gal__del', function () { $(this).closest('li').remove(); sync(); });
  $box.on('click', '.kc-gal__cover', function () { $cover.val($(this).closest('li').data('id')); sync(); });
});
