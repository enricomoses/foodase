/**
 * Responsive Table Labels — memberi atribut data-label pada setiap <td>
 * berdasarkan teks <th> kolom, agar CSS dapat menampilkan tabel sebagai
 * kartu bertumpuk di layar kecil. Mengamati baris yang dirender via AJAX.
 */
(function ($) {
  'use strict';

  function labelTable(table) {
    var labels = [];
    $(table).find('thead tr').first().children('th').each(function () {
      labels.push($.trim($(this).text()));
    });
    if (!labels.length) return;

    $(table).find('tbody tr, tfoot tr').each(function () {
      var col = 0;
      $(this).children('td').each(function () {
        var span = parseInt(this.getAttribute('colspan'), 10) || 1;
        if (span === 1 && !this.hasAttribute('data-label')) {
          this.setAttribute('data-label', labels[col] || '');
        }
        col += span;
      });
    });
  }

  function labelAll(root) {
    $(root || document).find('table.fe-admin-table').each(function () {
      labelTable(this);
    });
  }

  $(function () {
    labelAll(document);

    if (typeof MutationObserver !== 'function') return;

    var timer = null;
    var observer = new MutationObserver(function () {
      clearTimeout(timer);
      timer = setTimeout(function () { labelAll(document); }, 30);
    });

    $('table.fe-admin-table').each(function () {
      observer.observe(this, { childList: true, subtree: true });
    });
  });
})(jQuery);
