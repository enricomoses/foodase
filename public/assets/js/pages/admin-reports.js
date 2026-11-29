/**
 * Script Halaman Laporan Penjualan Admin (FR-RPT-01..07) — Dark Editorial FooDase.
 */
$(function () {
  'use strict';

  const $root = $('#admin-reports-root');
  const cfg = {
    apiSummary:     $root.data('api-summary') || window.Api.resolveUrl('api/reports/summary.php'),
    apiBestSellers: $root.data('api-best-sellers') || window.Api.resolveUrl('api/reports/best-sellers.php'),
    apiDaily:       $root.data('api-daily') || window.Api.resolveUrl('api/reports/daily.php'),
    exportUrl:      $root.data('export-url') || window.Api.resolveUrl('api/reports/export.php')
  };

  function formatDate(d) {
    const year  = d.getFullYear();
    const month = String(d.getMonth() + 1).padStart(2, '0');
    const day   = String(d.getDate()).padStart(2, '0');
    return `${year}-${month}-${day}`;
  }

  function fmtRupiah(amount) {
    if (window.Fmt && typeof window.Fmt.rupiah === 'function') {
      return window.Fmt.rupiah(amount);
    }
    return 'Rp ' + Number(amount || 0).toLocaleString('id-ID');
  }

  function fmtDisplayDate(dateStr) {
    if (!dateStr) return '-';
    const parts = dateStr.split('-');
    if (parts.length !== 3) return dateStr;
    const months = [
      'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
      'Jul', 'Agt', 'Sep', 'Okt', 'Nov', 'Des'
    ];
    const mIdx = parseInt(parts[1], 10) - 1;
    return `${parseInt(parts[2], 10)} ${months[mIdx] || parts[1]} ${parts[0]}`;
  }

  function initDates() {
    const now = new Date();
    const today = formatDate(now);
    const firstOfMonth = new Date(now.getFullYear(), now.getMonth(), 1);
    const startMonth = formatDate(firstOfMonth);

    $('#report-from').val(startMonth);
    $('#report-to').val(today);
    $('.btn-quick-date').removeClass('is-active');
    $('.btn-quick-date[data-range="month"]').addClass('is-active');
  }

  function bindEvents() {
    $('.btn-quick-date').on('click', function () {
      const range = $(this).data('range');
      const now = new Date();
      const today = formatDate(now);

      $('.btn-quick-date').removeClass('is-active');
      $(this).addClass('is-active');

      if (range === 'today') {
        $('#report-from').val(today);
        $('#report-to').val(today);
      } else if (range === '7days') {
        const past7 = new Date();
        past7.setDate(now.getDate() - 6);
        $('#report-from').val(formatDate(past7));
        $('#report-to').val(today);
      } else if (range === 'month') {
        const firstOfMonth = new Date(now.getFullYear(), now.getMonth(), 1);
        $('#report-from').val(formatDate(firstOfMonth));
        $('#report-to').val(today);
      }

      loadAllReports();
    });

    $('#btn-apply-report').on('click', function () {
      $('.btn-quick-date').removeClass('is-active');
      loadAllReports();
    });

    $('#report-from, #report-to').on('keydown', function (e) {
      if (e.key === 'Enter') {
        $('.btn-quick-date').removeClass('is-active');
        loadAllReports();
      }
    });

    $('#btn-report-retry').on('click', function () {
      loadAllReports();
    });

    $('#btn-export-csv').on('click', function () {
      const from = $('#report-from').val().trim();
      const to   = $('#report-to').val().trim();
      if (!from || !to) {
        if (window.UI && typeof window.UI.toast === 'function') {
          window.UI.toast('warning', 'Silakan pilih rentang tanggal awal dan akhir terlebih dahulu.', 'Rentang Tanggal Wajib');
        }
        return;
      }
      const exportUrl = cfg.exportUrl + '?from=' + encodeURIComponent(from) + '&to=' + encodeURIComponent(to);
      window.location.href = exportUrl;
    });
  }

  function loadAllReports() {
    const from = $('#report-from').val().trim();
    const to   = $('#report-to').val().trim();

    if (!from || !to) {
      showError('Tanggal awal dan akhir harus diisi.');
      return;
    }

    if (from > to) {
      showError('Tanggal awal tidak boleh lebih besar dari tanggal akhir.');
      return;
    }

    hideError();
    setLoadingState(true);

    const params = { from: from, to: to };

    const p1 = Api.get(cfg.apiSummary, params)
      .then(function (res) {
        renderSummary(res.data?.summary || {});
        renderMethods(res.data?.by_method || [], res.data?.summary?.total_revenue || 0);
      });

    const p2 = Api.get(cfg.apiBestSellers, Object.assign({}, params, { limit: 10 }))
      .then(function (res) {
        renderBestSellers(res.data?.items || []);
      });

    const p3 = Api.get(cfg.apiDaily, params)
      .then(function (res) {
        renderDaily(res.data?.daily || []);
      });

    Promise.all([p1, p2, p3])
      .catch(function (err) {
        showError(err.message || 'Gagal memuat laporan penjualan.');
      })
      .finally(function () {
        setLoadingState(false);
      });
  }

  function renderSummary(summary) {
    const rev   = summary.total_revenue || 0;
    const count = summary.transaction_count || 0;
    const avg   = summary.average_per_transaction || 0;

    $('#card-revenue').text(fmtRupiah(rev));
    $('#card-count').text(Number(count).toLocaleString('id-ID') + ' transaksi');
    $('#card-average').text(fmtRupiah(avg));
  }

  function renderBestSellers(items) {
    const $tbody = $('#bestsellers-tbody').empty();

    if (!items || items.length === 0) {
      $('#bestsellers-empty').removeClass('hidden');
      $('#bestsellers-content').addClass('hidden');
      return;
    }

    $('#bestsellers-empty').addClass('hidden');
    $('#bestsellers-content').removeClass('hidden');

    const maxQty = Math.max(...items.map(function (it) { return it.total_qty; }), 1);

    items.forEach(function (item, index) {
      const percent = Math.min(Math.round((item.total_qty / maxQty) * 100), 100);
      const $tr = $('<tr>');

      $('<td>')
        .addClass('font-mono text-xs font-semibold text-subtle')
        .text(String(index + 1).padStart(2, '0'))
        .appendTo($tr);

      const $tdMenu = $('<td>');
      $('<div>').addClass('text-sm font-medium text-ink').text(item.menu_name).appendTo($tdMenu);
      const $barWrap = $('<div>').addClass('h-1.5 w-full rounded-full overflow-hidden mt-2').css('background', 'rgba(255,255,255,0.06)');
      $('<div>')
        .addClass('h-full rounded-full transition-all duration-300')
        .css({ width: percent + '%', background: index === 0 ? '#3B82F6' : '#2563EB' })
        .appendTo($barWrap);
      $barWrap.appendTo($tdMenu);
      $tdMenu.appendTo($tr);

      $('<td>')
        .addClass('text-right font-mono text-xs text-[#BCBCB6] tabular-nums whitespace-nowrap')
        .text(Number(item.total_qty).toLocaleString('id-ID') + ' porsi')
        .appendTo($tr);

      $('<td>')
        .addClass('text-right font-mono text-xs font-semibold text-ink tabular-nums whitespace-nowrap')
        .text(fmtRupiah(item.total_revenue))
        .appendTo($tr);

      $tbody.append($tr);
    });
  }

  function renderMethods(methods, totalRevenue) {
    const $container = $('#methods-content').empty();

    if (!methods || methods.length === 0) {
      $('#methods-empty').removeClass('hidden');
      $('#methods-content').addClass('hidden');
      return;
    }

    $('#methods-empty').addClass('hidden');
    $('#methods-content').removeClass('hidden');

    methods.forEach(function (m) {
      const isCash  = m.method === 'cash';
      const label   = isCash ? 'Tunai (Cash)' : 'QRIS Digital';
      const percent = totalRevenue > 0 ? Math.round((m.total_revenue / totalRevenue) * 100) : 0;
      const barColor = isCash ? '#2563EB' : '#10B981';

      const $card = $('<div>').addClass('p-4 rounded-xl border border-white/[0.08] bg-[#151512] space-y-3');

      const $top = $('<div>').addClass('flex items-center justify-between gap-2');
      $('<span>').addClass('text-sm font-semibold text-ink').text(label).appendTo($top);
      $('<span>').addClass('font-mono text-sm font-bold text-ink tabular-nums').text(fmtRupiah(m.total_revenue)).appendTo($top);
      $top.appendTo($card);

      const $barWrap = $('<div>').addClass('h-2 w-full rounded-full overflow-hidden').css('background', 'rgba(255,255,255,0.06)');
      $('<div>')
        .addClass('h-full rounded-full transition-all duration-300')
        .css({ width: percent + '%', background: barColor })
        .appendTo($barWrap);
      $barWrap.appendTo($card);

      const $bot = $('<div>').addClass('flex items-center justify-between text-xs text-subtle font-mono');
      $('<span>').text(Number(m.transaction_count).toLocaleString('id-ID') + ' transaksi').appendTo($bot);
      $('<span>').text(percent + '% kontribusi').appendTo($bot);
      $bot.appendTo($card);

      $container.append($card);
    });
  }

  function renderDaily(dailyList) {
    const $tbody = $('#daily-tbody').empty();

    if (!dailyList || dailyList.length === 0) {
      $('#daily-empty').removeClass('hidden');
      $('#daily-table-wrap').addClass('hidden');
      return;
    }

    $('#daily-empty').addClass('hidden');
    $('#daily-table-wrap').removeClass('hidden');

    let sumCount = 0;
    let sumRev   = 0;

    dailyList.forEach(function (row) {
      sumCount += row.transaction_count;
      sumRev   += row.total_revenue;

      const $tr = $('<tr>');

      $('<td>')
        .addClass('text-sm font-medium text-ink whitespace-nowrap')
        .text(fmtDisplayDate(row.date))
        .appendTo($tr);

      $('<td>')
        .addClass('text-right font-mono text-xs tabular-nums text-[#BCBCB6] whitespace-nowrap')
        .text(Number(row.transaction_count).toLocaleString('id-ID') + ' transaksi')
        .appendTo($tr);

      $('<td>')
        .addClass('text-right font-mono text-xs font-semibold tabular-nums text-ink whitespace-nowrap')
        .text(fmtRupiah(row.total_revenue))
        .appendTo($tr);

      $tbody.append($tr);
    });

    $('#daily-foot-count').text(Number(sumCount).toLocaleString('id-ID') + ' transaksi');
    $('#daily-foot-total').text(fmtRupiah(sumRev));
  }

  function setLoadingState(isLoading) {
    if (isLoading) {
      $('#bestsellers-loading, #methods-loading, #daily-loading').removeClass('hidden');
      $('#bestsellers-content, #bestsellers-empty, #methods-content, #methods-empty, #daily-table-wrap, #daily-empty').addClass('hidden');
    } else {
      $('#bestsellers-loading, #methods-loading, #daily-loading').addClass('hidden');
    }
  }

  function showError(msg) {
    $('#report-error-text').text(msg);
    $('#report-error').removeClass('hidden');
  }

  function hideError() {
    $('#report-error').addClass('hidden');
  }

  initDates();
  bindEvents();
  loadAllReports();
});
