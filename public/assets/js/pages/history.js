/**
 * Script Halaman Status & Riwayat Pesanan Pelanggan (/orders.php) — FooDase.
 * FR-TRK-03, Dark Editorial FooDase.
 *
 * Fitur:
 * 1. Mengambil daftar pesanan sesi perangkat lewat api/orders/mine.php.
 * 2. Filter status (Semua / Aktif / Selesai / Dibatalkan) dengan jumlah langsung.
 * 3. Kartu pesanan dengan badge semantik kontras tinggi, mini progress bar untuk pesanan aktif,
 *    daftar item bergambar + tombol ekspansi jika item > 3, dan tautan pelacakan langsung.
 * 4. Panel Lacak Cepat (kode + nama opsional) yang langsung mengarah ke track.php.
 */
$(function () {
  'use strict';

  const ACTIVE_STATUSES = ['pending', 'processing', 'ready'];
  const VISIBLE_ITEMS_LIMIT = 3;

  let cachedOrders = [];
  let activeFilter = 'all';
  let isLoading = false;

  function getBaseUrl() {
    return window.Api.baseUrl();
  }

  function getPlaceholderUrl() {
    return getBaseUrl() + 'assets/img/placeholder-menu.svg';
  }

  function t(key, fallback) {
    return (window.I18n && typeof window.I18n.t === 'function')
      ? window.I18n.t(key, fallback)
      : (fallback || key);
  }

  function esc(val) {
    return window.UI ? window.UI.escape(val) : String(val ?? '');
  }

  function isActiveOrder(status) {
    return ACTIVE_STATUSES.indexOf(String(status || '').toLowerCase()) !== -1;
  }

  /* ============================================================
     INISIALISASI & EVENT LISTENERS
     ============================================================ */
  function init() {
    bindEvents();
    loadMyOrders(false);
  }

  function bindEvents() {
    $('#btn-history-retry').on('click', function () {
      loadMyOrders(false);
    });

    $('#btn-history-refresh').on('click', function () {
      if (isLoading) return;
      loadMyOrders(true);
    });

    $('#history-filters').on('click', '.orders-filter-chip', function () {
      const nextFilter = $(this).data('filter') || 'all';
      if (nextFilter === activeFilter) return;
      setFilter(nextFilter);
    });

    $('#btn-history-filter-reset').on('click', function () {
      setFilter('all');
    });

    // Toggle lihat semua item pada kartu pesanan
    $('#history-list').on('click', '.order-items-toggle', function () {
      const $btn = $(this);
      const $card = $btn.closest('.order-history-card');
      const $extra = $card.find('.order-items-extra');
      const expanded = $btn.attr('aria-expanded') === 'true';

      if (expanded) {
        $extra.addClass('hidden');
        $btn.attr('aria-expanded', 'false');
        $btn.find('.toggle-label').text($btn.data('label-more'));
        $btn.find('.toggle-chevron').removeClass('rotate-180');
      } else {
        $extra.removeClass('hidden');
        $btn.attr('aria-expanded', 'true');
        $btn.find('.toggle-label').text(t('history_show_less', 'Tampilkan lebih sedikit'));
        $btn.find('.toggle-chevron').addClass('rotate-180');
      }
    });

    // Form Lacak Cepat di sidebar
    $('#form-quick-track').on('submit', function (e) {
      e.preventDefault();
      const code = ($('#quick-track-code').val() || '').trim().toUpperCase();
      const name = ($('#quick-track-name').val() || '').trim();
      const $err = $('#quick-track-error');

      if (!code) {
        $err.text(t('history_quick_track_err', 'Masukkan kode pesanan terlebih dahulu.')).removeClass('hidden');
        $('#quick-track-code').trigger('focus');
        return;
      }

      $err.addClass('hidden').text('');
      let target = getBaseUrl() + 'track.php?code=' + encodeURIComponent(code);
      if (name) {
        target += '&name=' + encodeURIComponent(name);
      }
      window.location.href = target;
    });

    $('#quick-track-code').on('input', function () {
      $('#quick-track-error').addClass('hidden').text('');
    });

    $(document).on('app:lang-changed', function () {
      loadMyOrders(true);
    });
  }

  /* ============================================================
     DATA FETCHING
     ============================================================ */
  function loadMyOrders(isRefresh) {
    isLoading = true;
    const $refreshBtn = $('#btn-history-refresh');
    $refreshBtn.prop('disabled', true).addClass('is-loading');

    if (!isRefresh || !cachedOrders.length) {
      showState('loading');
    }

    window.Api.get('api/orders/mine.php')
      .then(function (res) {
        const orders = (res && res.data && Array.isArray(res.data)) ? res.data : [];
        cachedOrders = orders;
        updateHeaderCount(orders.length);

        if (!orders.length) {
          showState('empty');
          return;
        }

        updateFilterCounts(orders);
        showState('content');
        renderFilteredOrders();
      })
      .catch(function (err) {
        const msg = (err && err.message) ? err.message : t('history_err_load', 'Gagal memuat riwayat pesanan.');
        $('#history-error-text').text(msg);
        updateHeaderCount(0);
        showState('error');
      })
      .finally(function () {
        isLoading = false;
        $refreshBtn.prop('disabled', false).removeClass('is-loading');
      });
  }

  /* ============================================================
     STATE & FILTER MANAGEMENT
     ============================================================ */
  function showState(state) {
    $('#history-loading').toggleClass('hidden', state !== 'loading');
    $('#history-error').toggleClass('hidden', state !== 'error');
    $('#history-empty').toggleClass('hidden', state !== 'empty');
    $('#history-content').toggleClass('hidden', state !== 'content');
  }

  function updateHeaderCount(count) {
    const $pill = $('#history-count-pill');
    if (count > 0) {
      $pill.text(count + ' ' + t('history_count_unit', 'pesanan')).removeClass('hidden');
    } else {
      $pill.addClass('hidden');
    }
  }

  function updateFilterCounts(orders) {
    const counts = { all: orders.length, active: 0, completed: 0, cancelled: 0 };
    orders.forEach(function (o) {
      const st = String(o.status || '').toLowerCase();
      if (isActiveOrder(st)) {
        counts.active += 1;
      } else if (st === 'completed') {
        counts.completed += 1;
      } else if (st === 'cancelled') {
        counts.cancelled += 1;
      }
    });

    Object.keys(counts).forEach(function (key) {
      $('#history-filters').find('[data-count-for="' + key + '"]').text(counts[key]);
    });
  }

  function setFilter(filter) {
    activeFilter = filter;
    $('#history-filters .orders-filter-chip').each(function () {
      const isSelected = $(this).data('filter') === filter;
      $(this)
        .toggleClass('is-active', isSelected)
        .attr('aria-selected', isSelected ? 'true' : 'false');
    });
    renderFilteredOrders();
  }

  function getFilteredOrders() {
    if (activeFilter === 'all') return cachedOrders;
    return cachedOrders.filter(function (o) {
      const st = String(o.status || '').toLowerCase();
      if (activeFilter === 'active') return isActiveOrder(st);
      return st === activeFilter;
    });
  }

  /* ============================================================
     RENDERERS
     ============================================================ */
  function renderStatusBadge(status) {
    const key = String(status || '').toLowerCase();
    const labels = {
      pending: t('status_pending', 'Menunggu Pembayaran'),
      processing: t('status_processing', 'Sedang Diproses'),
      ready: t('status_ready', 'Siap Disajikan'),
      completed: t('status_completed', 'Selesai'),
      cancelled: t('status_cancelled', 'Dibatalkan')
    };
    const label = esc(labels[key] || status || '-');

    const icons = {
      pending: '<svg class="h-3.5 w-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><polyline points="12 7 12 12 15 14"/></svg>',
      processing: '<svg class="h-3.5 w-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 2v4M12 18v4M4.93 4.93l2.83 2.83M16.24 16.24l2.83 2.83M2 12h4M18 12h4M4.93 19.07l2.83-2.83M16.24 7.76l2.83-2.83"/></svg>',
      ready: '<svg class="h-3.5 w-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>',
      completed: '<svg class="h-3.5 w-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>',
      cancelled: '<svg class="h-3.5 w-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>'
    };
    const icon = icons[key] || icons.completed;

    const mod = ['pending', 'processing', 'ready', 'completed', 'cancelled'].indexOf(key) !== -1
      ? 'order-status-badge--' + key
      : 'order-status-badge--completed';

    return `<span class="order-status-badge ${mod}">${icon}<span>${label}</span></span>`;
  }

  function renderPaymentInline(paymentStatus, orderStatus) {
    const payKey = String(paymentStatus || 'unpaid').toLowerCase();
    const ordKey = String(orderStatus || '').toLowerCase();

    // Hindari redundansi: jika status pesanan sudah 'cancelled' & pembayaran 'void'/'unpaid', tidak perlu diulang
    if (ordKey === 'cancelled' && (payKey === 'void' || payKey === 'unpaid')) {
      return '';
    }

    const labels = {
      unpaid: t('status_unpaid', 'Belum bayar'),
      paid: t('status_paid', 'Lunas'),
      void: t('status_cancelled', 'Batal'),
      refunded: t('status_refunded', 'Dikembalikan')
    };
    const label = esc(labels[payKey] || paymentStatus || '-');
    const mod = payKey === 'paid'
      ? 'order-pay-text--paid'
      : (payKey === 'void' || payKey === 'refunded' ? 'order-pay-text--void' : 'order-pay-text--unpaid');

    return `<span class="opacity-35" aria-hidden="true">&middot;</span><span class="order-pay-text ${mod}">${label}</span>`;
  }

  function renderMiniProgress(status) {
    const key = String(status || '').toLowerCase();
    if (!isActiveOrder(key)) return '';

    const stepMap = { pending: 1, processing: 2, ready: 3 };
    const step = stepMap[key] || 1;
    const doneCls = key === 'ready' ? 'is-done-ready' : 'is-done';

    const labels = [
      t('history_step_pay', 'Bayar'),
      t('history_step_process', 'Diproses'),
      t('history_step_ready', 'Siap'),
      t('history_step_done', 'Selesai')
    ];

    let segsHtml = '';
    let labelsHtml = '';
    for (let i = 1; i <= 4; i++) {
      const filled = i <= step ? doneCls : '';
      const activeLabelCls = i === step ? 'text-ink font-semibold' : (i < step ? 'text-subtle' : 'text-subtle/50');
      segsHtml += `<div class="order-progress-seg flex-1 ${filled}"></div>`;
      labelsHtml += `<span class="truncate text-[11px] ${activeLabelCls}">${esc(labels[i - 1])}</span>`;
    }

    return `
      <div class="mt-4 pt-3.5 border-t border-white/5" aria-label="Progres pesanan">
        <div class="flex items-center gap-1.5">${segsHtml}</div>
        <div class="grid grid-cols-4 gap-1 mt-1.5">${labelsHtml}</div>
      </div>
    `;
  }

  function renderItemRow(item) {
    const rawName = item.menu_name || '';
    const menuTitle = (window.I18n && typeof window.I18n.translateMenuName === 'function')
      ? window.I18n.translateMenuName(rawName)
      : rawName;
    const qty = Number(item.qty) || 1;
    const price = Number(item.price) || 0;
    const subtotal = Number(item.subtotal) || (price * qty);
    const imgSrc = esc(item.image_url || getPlaceholderUrl());

    return `
      <div class="order-item-row flex items-center gap-3 py-2.5 first:pt-0 last:pb-0">
        <img
          src="${imgSrc}"
          alt="${esc(menuTitle)}"
          loading="lazy"
          class="order-item-thumb"
        >
        <div class="min-w-0 flex-1">
          <p class="text-sm font-medium text-ink truncate">${esc(menuTitle)}</p>
          <p class="text-xs text-subtle font-mono tabular-nums mt-0.5">
            ${qty} &times; ${window.Fmt.rupiah(price)}
          </p>
        </div>
        <div class="text-right shrink-0">
          <span class="text-xs sm:text-sm font-mono font-semibold text-ink/90 tabular-nums">
            ${window.Fmt.rupiah(subtotal)}
          </span>
        </div>
      </div>
    `;
  }

  function renderItemsBlock(order) {
    const items = Array.isArray(order.items) ? order.items : [];
    if (!items.length) {
      const count = Number(order.items_count) || 1;
      return `
        <div class="order-items-box px-4 py-3 text-xs text-subtle">
          ${count} ${esc(t('history_items', 'item'))}
        </div>
      `;
    }

    const visibleItems = items.slice(0, VISIBLE_ITEMS_LIMIT);
    const extraItems = items.slice(VISIBLE_ITEMS_LIMIT);

    let html = '<div class="order-items-box px-4 py-3.5">';
    html += '<div class="divide-y divide-white/5">';
    visibleItems.forEach(function (it) {
      html += renderItemRow(it);
    });
    html += '</div>';

    if (extraItems.length > 0) {
      const moreLabel = '+' + extraItems.length + ' ' + t('history_more_items', 'menu lainnya');
      html += '<div class="order-items-extra hidden divide-y divide-white/5 border-t border-white/5 mt-2.5 pt-2.5">';
      extraItems.forEach(function (it) {
        html += renderItemRow(it);
      });
      html += '</div>';
      html += `
        <button
          type="button"
          class="order-items-toggle mt-2.5 w-full min-h-[36px] rounded-lg px-2 text-xs font-semibold inline-flex items-center justify-center gap-1.5 cursor-pointer"
          aria-expanded="false"
          data-label-more="${esc(moreLabel)}"
        >
          <span class="toggle-label">${esc(moreLabel)}</span>
          <svg class="toggle-chevron h-3.5 w-3.5 transition-transform" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <polyline points="6 9 12 15 18 9"/>
          </svg>
        </button>
      `;
    }

    html += '</div>';
    return html;
  }

  function renderFilteredOrders() {
    const filtered = getFilteredOrders();
    const $list = $('#history-list').empty();
    const $filterEmpty = $('#history-filter-empty');

    if (!filtered.length) {
      $list.addClass('hidden');
      $filterEmpty.removeClass('hidden');
      return;
    }

    $filterEmpty.addClass('hidden');
    $list.removeClass('hidden');

    const placeholderUrl = getPlaceholderUrl();

    filtered.forEach(function (order) {
      const code = esc(order.order_code);
      const name = esc(order.customer_name);
      const dateStr = esc(window.Fmt.datetime(order.created_at));
      const totalStr = esc(window.Fmt.rupiah(order.total));
      const active = isActiveOrder(order.status);

      let typeText = order.order_type === 'dine_in'
        ? t('dine_in', 'Makan di Tempat')
        : t('takeaway', 'Bawa Pulang');
      if (order.order_type === 'dine_in' && order.table_number) {
        typeText += ' · ' + t('history_table', 'Meja') + ' ' + order.table_number;
      }

      const trackUrl = getBaseUrl() + 'track.php?code=' + encodeURIComponent(order.order_code);
      const ctaCls = active ? 'lp-btn sm' : 'lp-btn ghost sm';
      const ctaText = active
        ? t('history_track_order', 'Lacak Pesanan')
        : t('history_view_detail', 'Lihat Detail');

      const $card = $(`
        <article class="order-history-card ${active ? 'is-active-order' : ''} p-5 sm:p-6">
          <!-- Header Kartu: Kode, Metadata, Status -->
          <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
            <div class="min-w-0">
              <div class="flex items-center gap-2.5 flex-wrap">
                <a
                  href="${trackUrl}"
                  class="font-mono text-base sm:text-lg font-bold tracking-tight text-ink hover:text-[#93C5FD] transition-colors tabular-nums"
                >
                  ${code}
                </a>
              </div>
              <div class="mt-1.5 flex items-center gap-2 flex-wrap text-xs text-subtle">
                <span class="font-medium text-ink/80">${esc(typeText)}</span>
                <span class="opacity-35" aria-hidden="true">&middot;</span>
                <span class="font-mono tabular-nums">${dateStr}</span>
                <span class="opacity-35" aria-hidden="true">&middot;</span>
                <span class="truncate max-w-[180px]">${name}</span>
              </div>
            </div>
            <div class="shrink-0 self-start">
              ${renderStatusBadge(order.status)}
            </div>
          </div>

          <!-- Mini Progress Bar (khusus pesanan aktif) -->
          ${renderMiniProgress(order.status)}

          <!-- Daftar Item Pesanan -->
          <div class="mt-4">
            ${renderItemsBlock(order)}
          </div>

          <!-- Footer Kartu: Total & CTA -->
          <div class="mt-4 pt-4 border-t border-white/10 flex flex-wrap items-center justify-between gap-3">
            <div>
              <div class="flex items-center gap-1.5 text-[11px] font-medium text-subtle uppercase tracking-wider font-mono">
                <span>${esc(t('history_total_label', 'Total Pembayaran'))}</span>
                ${renderPaymentInline(order.payment_status, order.status)}
              </div>
              <p class="order-total-value font-mono text-lg sm:text-xl font-bold tabular-nums tracking-tight mt-0.5">
                ${totalStr}
              </p>
            </div>
            <a href="${trackUrl}" class="${ctaCls} min-h-[44px] px-5">
              <span>${esc(ctaText)}</span>
              <span class="lp-arrow" aria-hidden="true">&rarr;</span>
            </a>
          </div>
        </article>
      `);

      // Fallback gambar aman tanpa inline onerror
      $card.find('img.order-item-thumb').on('error', function () {
        if ($(this).attr('src') !== placeholderUrl) {
          $(this).attr('src', placeholderUrl);
        }
      });

      $list.append($card);
    });
  }

  init();
});
