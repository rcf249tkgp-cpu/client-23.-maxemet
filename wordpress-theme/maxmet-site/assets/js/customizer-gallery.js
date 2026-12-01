/* Appearance → Customize → Maxmet: Photos → Gallery photos.
   Uses the Media Library's own gallery editor (select, drag to reorder) and stores the
   attachment IDs as "12,5,9" in the maxmet_gallery setting. Empty = built-in photos. */
(function ($, api) {
  'use strict';

  api.controlConstructor.maxmet_gallery = api.Control.extend({
    ready: function () {
      var control = this;
      var box = control.container;
      var list = box.find('.maxmet-gallery-thumbs');
      var status = box.find('.maxmet-gallery-status');
      var reset = box.find('.maxmet-gallery-reset');
      var defaults = list.data('defaults') || [];

      function ids() {
        return String(control.setting.get() || '').split(',').map(function (v) { return parseInt(v, 10); }).filter(Boolean);
      }

      function render(thumbs) {
        var custom = ids().length > 0;
        if (!thumbs) thumbs = custom ? null : defaults;
        if (thumbs) {
          list.empty();
          thumbs.forEach(function (url) { $('<li>').append($('<img alt="">').attr('src', url)).appendTo(list); });
        }
        status.text(custom
          ? ids().length + (ids().length === 1 ? ' photo from the Media Library.' : ' photos from the Media Library.')
          : 'Using the ' + defaults.length + ' built-in photos.');
        reset.toggle(custom);
      }

      function thumbOf(att) {
        var s = att.sizes || {};
        return (s.thumbnail || s.medium || s.full || {}).url || att.url;
      }

      function save(selection) {
        var models = selection.models.filter(function (m) { return m.get('type') === 'image'; });
        control.setting.set(models.map(function (m) { return m.id; }).join(','));
        render(models.map(function (m) { return thumbOf(m.toJSON()); }));
      }

      box.on('click', '.maxmet-gallery-edit', function (e) {
        e.preventDefault();
        var current = ids();
        var frame;
        if (current.length) {
          // Edit the current gallery: reorder, add or remove photos
          frame = wp.media.gallery.edit('[gallery ids="' + current.join(',') + '"]');
        } else {
          // New gallery: pick photos → "Create a new gallery" → "Insert gallery"
          frame = wp.media({ frame: 'post', state: 'gallery', multiple: true, library: { type: 'image' } });
          frame.open();
        }
        frame.state('gallery-edit').on('update', save);
      });

      reset.on('click', function (e) {
        e.preventDefault();
        control.setting.set('');
        render(defaults);
      });

      render(ids().length ? null : defaults);
    }
  });
})(jQuery, wp.customize);
