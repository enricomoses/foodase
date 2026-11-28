/**
 * Script Halaman Pelacakan Pesanan Pelanggan — FooDase.
 * FR-TRK-01, FR-TRK-02, FR-TRK-04, prd.md §6.8, §12.3, §12.4.
 *
 * Fitur:
 * 1. Menampilkan status pesanan dengan judul dinamis, pill semantik & progress bar 4 segmen.
 * 2. Tampilan khusus bila pesanan dibatalkan (banner merah).
 * 3. Polling status otomatis tiap 10 detik, berhenti saat document.hidden dan status selesai/batal.
 * 4. Form pencarian kode + nama pemesan + shortcut pesanan terakhir dari perangkat ini.
 * 5. Salin kode pesanan satu klik.
 */
$(function () {
  'use strict';

  /* ============================================================
     HELPERS & STATE
     ============================================================ */
  const PLACEHOLDER = 'assets/img/placeholder-menu.svg';
  const SEARCH_MODAL_ID = 'modal-track-search';
  const FOCUSABLE_SELECTOR = 'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';

  function t(key, fallback) {
    return (window.I18n && typeof window.I18n.t === 'function')
      ? window.I18n.t(key, fallback)
      : (fallback !== undefined ? fallback : key);
  }

  let currentCode        = '';
  let currentName        = '';
  let pollTimer          = null;
  let isPollingActive    = false;
  let lastStatus         = null;
  let cachedOrderData    = null;
  let lastFocusedTrigger = null;

  /* ============================================================
     MODAL PENCARIAN (ACCESSIBLE DIALOG + FOCUS TRAP)
     ============================================================ */
  function isSearchModalOpen() {
    return !$('#' + SEARCH_MODAL_ID).hasClass('hidden');
  }

  function openSearchModal(triggerEl) {
    lastFocusedTrigger = triggerEl || document.activeElement;
    $('#search-error-msg').addClass('hidden').text('');

    if (window.UI && typeof window.UI.openModal === 'function') {
      window.UI.openModal(SEARCH_MODAL_ID);
    } else {
      $('#' + SEARCH_MODAL_ID).removeClass('hidden');
      $('body').addClass('overflow-hidden');
    }

    window.requestAnimationFrame(function () {
      const $input = $('#input-search-code');
      $input.trigger('focus');
      if ($input.val()) {
        $input[0].select();
      }
    });
  }

  function restoreTriggerFocus() {
    const trigger = lastFocusedTrigger;
    lastFocusedTrigger = null;
    if (trigger && typeof trigger.focus === 'function' && document.body.contains(trigger)) {
      const $t = $(trigger);
      if ($t.is(':visible')) {
        trigger.focus();
      }
    }
  }

  function closeSearchModal(shouldRestoreFocus) {
    if (window.UI && typeof window.UI.closeModal === 'function') {
      window.UI.closeModal(SEARCH_MODAL_ID);
    } else {
      $('#' + SEARCH_MODAL_ID).addClass('hidden');
      $('body').removeClass('overflow-hidden');
    }

    if (shouldRestoreFocus !== false) {
      restoreTriggerFocus();
    } else {
      lastFocusedTrigger = null;
    }
  }

  /* ============================================================
     INISIALISASI
     ============================================================ */
  function init() {
    bindEvents();
    setupVisibilityWatcher();

    const urlParams = new URLSearchParams(window.location.search);
    const codeParam = urlParams.get('code') || $('#track-page').data('initial-code') || '';
    const nameParam = urlParams.get('name') || '';

    if (codeParam) {
      currentCode = codeParam.trim();
      currentName = nameParam.trim();
      $('#input-search-code').val(currentCode);
      if (currentName) {
        $('#input-search-name').val(currentName);
      }
      fetchOrderStatus(currentCode, currentName, false);
    } else {
      openSearchModal(document.getElementById('btn-open-search-empty'));
    }
  }

  /* ============================================================
     EVENT LISTENERS
     ============================================================ */
  function bindEvents() {
    $(document).on('app:lang-changed', function () {
      if (currentCode) {
        fetchOrderStatus(currentCode, currentName, true);
      }
    });

    // Submit form cari pesanan di dalam modal
    $('#form-track-search').on('submit', function (e) {
      e.preventDefault();
      const code = $('#input-search-code').val().trim();
      const name = $('#input-search-name').val().trim();

      $('#search-error-msg').addClass('hidden').text('');

      if (!code) {
        $('#search-error-msg').removeClass('hidden').text(t('history_quick_track_err', 'Masukkan kode pesanan terlebih dahulu.'));
        $('#input-search-code').trigger('focus');
        return;
      }

      closeSearchModal(false);
      submitTrackLookup(code, name);
    });

    // Tombol pemicu buka modal pencarian (toolbar, empty state, & error state)
    $('#btn-toggle-search, #btn-open-search-empty, #btn-retry-search').on('click', function () {
      openSearchModal(this);
    });

    // Pulihkan fokus saat modal ditutup lewat tombol close / backdrop atau tombol Escape
    $('#' + SEARCH_MODAL_ID).on('click', '[data-modal-dismiss]', function () {
      window.requestAnimationFrame(restoreTriggerFocus);
    });

    $(document).on('keydown.trackSearchModal', function (e) {
      if (!isSearchModalOpen()) return;

      if (e.key === 'Escape' || e.keyCode === 27) {
        window.requestAnimationFrame(restoreTriggerFocus);
        return;
      }

      if (e.key === 'Tab' || e.keyCode === 9) {
        const $focusables = $('#' + SEARCH_MODAL_ID)
          .find(FOCUSABLE_SELECTOR)
          .filter(':visible');
        if (!$focusables.length) return;

        const firstEl = $focusables.first()[0];
        const lastEl  = $focusables.last()[0];

        if (e.shiftKey && document.activeElement === firstEl) {
          e.preventDefault();
          lastEl.focus();
        } else if (!e.shiftKey && document.activeElement === lastEl) {
          e.preventDefault();
          firstEl.focus();
        }
      }
    });

    // Sinkronkan state saat pengguna memakai tombol Back/Forward browser
    window.addEventListener('popstate', function () {
      const params = new URLSearchParams(window.location.search);
      const code = (params.get('code') || '').trim();
      const name = (params.get('name') || '').trim();

      if (code) {
        currentCode = code;
        currentName = name;
        $('#input-search-code').val(code);
        $('#input-search-name').val(name);
        fetchOrderStatus(code, name, false);
      } else {
        stopPolling();
        currentCode = '';
        currentName = '';
        lastStatus = null;
        $('#track-result-section').addClass('hidden');
        $('#track-empty-state').removeClass('hidden');
      }
    });

    // Tombol refresh manual
    $('#btn-manual-refresh').on('click', function () {
      if (!currentCode) return;
      const $btn = $(this);
      const $icon = $btn.find('.track-refresh-icon');
      $btn.prop('disabled', true);
      $icon.addClass('animate-spin');
      fetchOrderStatus(currentCode, currentName, true);
      setTimeout(function () {
        $icon.removeClass('animate-spin');
        $btn.prop('disabled', false);
      }, 600);
    });

    // Tombol salin kode pesanan
    $('#btn-track-copy-code').on('click', function () {
      if (!currentCode) return;
      const $label = $('#track-copy-label');
      const doneCopy = function () {
        $label.text(t('checkout_code_copied', 'Kode disalin!'));
        if (window.UI && typeof window.UI.toast === 'function') {
          window.UI.toast(t('checkout_code_copied', 'Kode disalin!'), 'success');
        }
        setTimeout(function () {
          $label.text(t('checkout_copy_code', 'Salin Kode'));
        }, 2000);
      };

      if (navigator.clipboard && typeof navigator.clipboard.writeText === 'function') {
        navigator.clipboard.writeText(currentCode).then(doneCopy).catch(function () {});
      } else {
        const $tmp = $('<input>').val(currentCode).appendTo('body').select();
        try {
          document.execCommand('copy');
          doneCopy();
        } catch (e) {}
        $tmp.remove();
      }
    });
  }

  function submitTrackLookup(code, name) {
    currentCode = code;
    currentName = name;

    const newUrl = 'track.php?code=' + encodeURIComponent(code) +
      (name ? '&name=' + encodeURIComponent(name) : '');
    window.history.pushState({ code: code, name: name }, '', newUrl);

    fetchOrderStatus(currentCode, currentName, false);
  }

  /* ============================================================
     PENGAMBILAN DATA STATUS (AJAX)
     ============================================================ */
  function fetchOrderStatus(code, name, isBackground) {
    if (!isBackground) {
      $('#track-empty-state').addClass('hidden');
      $('#track-result-section').removeClass('hidden');
      showLoading(true);
      $('#track-error').addClass('hidden');
    }

    const params = { code: code };
    if (name) {
      params.name = name;
    }

    window.Api.get('api/orders/track.php', params)
      .then(function (res) {
        showLoading(false);
        if (res && res.success && res.data) {
          renderOrderData(res.data);
        } else {
          showError((res && res.message) || 'Pesanan tidak ditemukan.');
        }
      })
      .catch(function (err) {
        showLoading(false);
        showError((err && err.message) ? err.message : 'Pesanan tidak ditemukan.');
      });
  }

  /* ============================================================
     RENDER TAMPILAN STATUS
     ============================================================ */
  function renderOrderData(order) {
    lastStatus = order.status;
    cachedOrderData = order;
    currentCode = order.order_code || currentCode;

    $('#track-empty-state').addClass('hidden');
    $('#track-result-section').removeClass('hidden');
    $('#track-error').addClass('hidden');
    $('#track-content').removeClass('hidden');

    // 1. Judul dan Subtitle Dinamis
    applyDynamicHeaders(order.status, order.payment_status);

    // 2. Kode Pesanan & Badge Status Semantik
    $('#track-order-code').text(order.order_code);
    $('#track-status-badge-container').html(buildStatusPill(order.status));

    // 3. Progress Bar 4 Segmen
    renderProgressBar(order.status);

    // 4. Banner Pembatalan jika status 'cancelled'
    if (order.status === 'cancelled') {
      $('#track-cancelled-banner').removeClass('hidden');
      const reason = order.cancel_reason ? order.cancel_reason : 'Tidak ada keterangan';
      $('#track-cancel-reason').text('Alasan: ' + reason);
    } else {
      $('#track-cancelled-banner').addClass('hidden');
    }

    // 5. Info Pesanan
    $('#track-customer-name').text(order.customer_name || '—');

    let typeText = order.order_type === 'dine_in'
      ? t('dine_in', 'Makan di Tempat')
      : t('takeaway', 'Bawa Pulang');
    if (order.order_type === 'dine_in' && order.table_number) {
      typeText += ' · ' + t('history_table', 'Meja') + ' ' + order.table_number;
    }
    $('#track-order-type').text(typeText);

    $('#track-created-at').text(window.Fmt.datetime(order.created_at));
    $('#track-pay-badge').html(buildPayPill(order.payment_status));

    if (order.notes && order.notes.trim() !== '') {
      $('#track-notes').text(order.notes);
      $('#track-notes-container').removeClass('hidden');
    } else {
      $('#track-notes-container').addClass('hidden');
    }

    // 6. Rincian Item
    renderItemsList(order.items || []);

    // 7. Total Pembayaran
    $('#track-total-amount').text(window.Fmt.rupiah(order.total));

    // 8. Kelola Auto-Refresh Polling (10 detik)
    managePolling(order.status);
  }

  function buildStatusPill(status) {
    const key = String(status || '').toLowerCase();
    const map = {
      pending:    { cls: 'track-status-badge--pending',    label: t('status_pending', 'Menunggu Pembayaran') },
      processing: { cls: 'track-status-badge--processing', label: t('status_processing', 'Sedang Diproses') },
      ready:      { cls: 'track-status-badge--ready',      label: t('status_ready', 'Siap Disajikan') },
      completed:  { cls: 'track-status-badge--completed',  label: t('status_completed', 'Selesai') },
      cancelled:  { cls: 'track-status-badge--cancelled',  label: t('status_cancelled', 'Dibatalkan') }
    };
    const icons = {
      pending:    '<svg class="h-3.5 w-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><polyline points="12 7 12 12 15 14"/></svg>',
      processing: '<svg class="h-3.5 w-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 2v4M12 18v4M4.93 4.93l2.83 2.83M16.24 16.24l2.83 2.83M2 12h4M18 12h4M4.93 19.07l2.83-2.83M16.24 7.76l2.83-2.83"/></svg>',
      ready:      '<svg class="h-3.5 w-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>',
      completed:  '<svg class="h-3.5 w-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>',
      cancelled:  '<svg class="h-3.5 w-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>'
    };
    const info = map[key] || { cls: 'track-status-badge--pending', label: status || 'Status' };
    const icon = icons[key] || icons.pending;
    return `<span class="track-status-badge ${info.cls}">${icon}<span>${window.UI.escape(info.label)}</span></span>`;
  }

  function buildPayPill(payStatus) {
    const key = String(payStatus || 'unpaid').toLowerCase();
    const map = {
      unpaid:   { cls: 'track-pay-badge--unpaid', label: t('status_unpaid', 'Belum bayar') },
      paid:     { cls: 'track-pay-badge--paid',   label: t('status_paid', 'Lunas') },
      refunded: { cls: 'track-pay-badge--void',   label: t('status_refunded', 'Dikembalikan') }
    };
    const info = map[key] || { cls: 'track-pay-badge--unpaid', label: payStatus || '—' };
    return `<span class="track-pay-badge ${info.cls}">${window.UI.escape(info.label)}</span>`;
  }

  /* ============================================================
     JUDUL & SUBTITLE DINAMIS
     ============================================================ */
  function applyDynamicHeaders(status, payStatus) {
    let title = '';
    let subtitle = '';

    switch (status) {
      case 'pending':
        if (payStatus === 'unpaid') {
          title = 'Menunggu pembayaran di kasir';
          subtitle = 'Tunjukkan kode pesanan kepada kasir untuk melakukan pembayaran.';
        } else {
          title = 'Menunggu konfirmasi';
          subtitle = 'Pesanan Anda sedang dalam antrean.';
        }
        break;

      case 'processing':
        title = 'Pesanan sedang disiapkan';
        subtitle = 'Pesanan Anda sudah dibayar dan sedang dipersiapkan oleh barista & tim dapur kami.';
        break;

      case 'ready':
        title = 'Pesanan siap diambil';
        subtitle = 'Pesanan Anda telah selesai disiapkan! Silakan ambil di konter atau tunggu diantar.';
        break;

      case 'completed':
        title = 'Pesanan telah selesai';
        subtitle = 'Terima kasih telah berkunjung dan menikmati sajian FooDase.';
        break;

      case 'cancelled':
        title = 'Pesanan dibatalkan';
        subtitle = 'Pesanan ini telah dibatalkan.';
        break;

      default:
        title = 'Status Pesanan';
        subtitle = 'Memantau perkembangan pesanan Anda.';
    }

    $('#track-main-title').text(title);
    $('#track-subtitle').text(subtitle);
  }

  /* ============================================================
     PROGRESS BAR 4 SEGMEN (FR-TRK-01)
     ============================================================ */
  function renderProgressBar(status) {
    if (status === 'cancelled') {
      $('#track-progress-wrapper').addClass('hidden');
      return;
    }

    $('#track-progress-wrapper').removeClass('hidden');

    let fillLevel = 1;
    if (status === 'pending') {
      fillLevel = 1;
    } else if (status === 'processing') {
      fillLevel = 2;
    } else if (status === 'ready') {
      fillLevel = 3;
    } else if (status === 'completed') {
      fillLevel = 4;
    }

    const useGreen = (status === 'ready' || status === 'completed');

    for (let i = 1; i <= 4; i++) {
      const $bar   = $('#p-bar-' + i);
      const $label = $('#p-label-' + i);

      $bar.removeClass('is-active is-ready');
      if (i <= fillLevel) {
        $bar.addClass(useGreen ? 'is-ready' : 'is-active');
        $label.removeClass('text-subtle font-medium').addClass('text-ink font-semibold');
      } else {
        $label.removeClass('text-ink font-semibold').addClass('text-subtle font-medium');
      }
    }
  }

  /* ============================================================
     RENDER ITEM DAFTAR MENU
     ============================================================ */
  function renderItemsList(items) {
    const $container = $('#track-items-list').empty();

    const totalQty = items.reduce(function (sum, it) {
      return sum + (parseInt(it.qty, 10) || 1);
    }, 0);
    $('#track-item-count-badge').text(totalQty + ' ' + t('history_items', 'item'));

    if (!items.length) {
      $container.html('<p class="text-xs text-subtle py-3">Tidak ada item.</p>');
      return;
    }

    items.forEach(function (item) {
      const imgSrc    = item.image_url || PLACEHOLDER;
      const qty       = parseInt(item.qty, 10) || 1;
      const itemTitle = window.I18n ? window.I18n.translateMenuName(item.menu_name) : item.menu_name;

      const $row = $(`
        <div class="flex items-center gap-3.5 py-3">
          <div class="relative shrink-0">
            <img
              src="${window.UI.escape(imgSrc)}"
              alt="${window.UI.escape(itemTitle)}"
              class="track-item-thumb"
              onerror="this.src='${PLACEHOLDER}'"
            >
            <span class="track-item-qty-badge font-mono tabular-nums">${qty}</span>
          </div>
          <div class="flex-1 min-w-0">
            <p class="text-sm font-semibold text-ink line-clamp-1">${window.UI.escape(itemTitle)}</p>
            <p class="text-xs font-mono text-subtle tabular-nums mt-0.5">${window.Fmt.rupiah(item.price)} &times; ${qty}</p>
          </div>
          <p class="track-item-total text-sm font-mono font-bold tabular-nums shrink-0">${window.Fmt.rupiah(item.subtotal)}</p>
        </div>
      `);
      $container.append($row);
    });
  }

  /* ============================================================
     AUTO-REFRESH POLLING (FR-TRK-02)
     ============================================================ */
  function managePolling(status) {
    stopPolling();

    if (status === 'completed' || status === 'cancelled') {
      $('#poll-indicator').addClass('hidden').removeClass('flex');
      return;
    }

    $('#poll-indicator').removeClass('hidden').addClass('flex');
    startPolling();
  }

  function startPolling() {
    if (pollTimer) clearInterval(pollTimer);
    isPollingActive = true;

    pollTimer = setInterval(function () {
      if (document.hidden) return;
      if (currentCode) {
        fetchOrderStatus(currentCode, currentName, true);
      }
    }, 10000);
  }

  function stopPolling() {
    if (pollTimer) {
      clearInterval(pollTimer);
      pollTimer = null;
    }
    isPollingActive = false;
  }

  /* ============================================================
     VISIBILITY CHANGE WATCHER
     ============================================================ */
  function setupVisibilityWatcher() {
    document.addEventListener('visibilitychange', function () {
      if (!document.hidden && currentCode && lastStatus !== 'completed' && lastStatus !== 'cancelled') {
        fetchOrderStatus(currentCode, currentName, true);
        startPolling();
      } else if (document.hidden) {
        stopPolling();
      }
    });
  }

  /* ============================================================
     STATE UI (LOADING & ERROR)
     ============================================================ */
  function showLoading(show) {
    if (show) {
      $('#track-loading').removeClass('hidden');
      $('#track-content').addClass('hidden');
      $('#track-error').addClass('hidden');
    } else {
      $('#track-loading').addClass('hidden');
    }
  }

  function showError(msg) {
    stopPolling();
    $('#poll-indicator').addClass('hidden').removeClass('flex');
    $('#track-content').addClass('hidden');
    $('#track-result-section').removeClass('hidden');
    $('#track-error-title').text('Pesanan tidak ditemukan');
    $('#track-error-desc').text(msg || 'Periksa kembali kode pesanan atau nama pemesan Anda.');
    $('#track-error').removeClass('hidden');
  }

  /* Inisialisasi halaman */
  init();
});
