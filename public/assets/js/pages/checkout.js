/**
 * Script Halaman Checkout Pelanggan — FooDase.
 * FR-CHK-01..04, prd.md §6.7, BR-01..05.
 *
 * Alur:
 * 1. Baca CartStore — jika kosong redirect ke cart.php.
 * 2. Sinkronkan harga & ketersediaan dengan server (api/menus/list.php?ids[]=...).
 * 3. Render ringkasan pesanan di panel kanan sticky.
 * 4. Toggle tipe pesanan (dine_in/takeaway) menampilkan/menyembunyikan field meja & memperbarui ringkasan.
 * 5. Validasi client sebelum submit + clear error otomatis saat input diubah.
 * 6. Kirim JSON ke api/orders/create.php (CSRF di header).
 * 7. Sukses → tampilkan layar sukses, kosongkan CartStore, aktifkan salin kode.
 * 8. Gagal → tampilkan error per-field dari server.
 */
$(function () {
  'use strict';

  /* ============================================================
     HELPERS
     ============================================================ */
  function t(key, fallback) {
    return (window.I18n && typeof window.I18n.t === 'function')
      ? window.I18n.t(key, fallback)
      : (fallback !== undefined ? fallback : key);
  }

  function formatRupiah(amount) {
    return (window.Fmt && typeof window.Fmt.rupiah === 'function')
      ? window.Fmt.rupiah(amount)
      : 'Rp ' + (parseInt(amount, 10) || 0).toLocaleString('id-ID');
  }

  const PLACEHOLDER = 'assets/img/placeholder-menu.svg';
  const $pageEl     = $('#checkout-page');
  const MAX_TABLE   = parseInt($pageEl.data('max-table'), 10) || 30;
  const SERVICE_FEE = parseInt($pageEl.data('service-fee'), 10);
  const TAX_RATE    = parseFloat($pageEl.data('tax-rate'));

  /* ============================================================
     STATE
     ============================================================ */
  let cartItems    = [];   // Item yang sudah disinkron dengan server
  let orderType    = 'dine_in';
  let isSubmitting = false;
  let lastOrderCode = '';

  /* ============================================================
     INISIALISASI
     ============================================================ */
  function init() {
    const stored = CartStore.getItems();

    if (!stored || stored.length === 0) {
      window.location.href = 'cart.php';
      return;
    }

    cartItems = stored.map(function (it) { return $.extend({}, it); });
    updateOrderModePreview();
    updateNotesCounter();
    syncWithServer();
  }

  /* ============================================================
     SINKRONISASI SERVER
     ============================================================ */
  function syncWithServer() {
    showCartLoading(true);

    const ids    = cartItems.map(function (it) { return it.id; });
    const params = ids.map(function (id) { return 'ids[]=' + encodeURIComponent(id); }).join('&');

    window.Api.get('api/menus/list.php?' + params + '&include_unavailable=1&per_page=100')
      .then(function (res) {
        if (res && res.data && res.data.data) {
          const serverMap = {};
          res.data.data.forEach(function (m) {
            serverMap[parseInt(m.id, 10)] = m;
          });

          cartItems.forEach(function (item) {
            const sm = serverMap[parseInt(item.id, 10)];
            if (sm) {
              item.name        = sm.name;
              item.price       = parseInt(sm.price, 10) || item.price;
              item.image_url   = sm.image_url || item.image_url || null;
              item.unavailable = !sm.is_available;
            } else {
              item.unavailable = true;
            }
          });
        }
        renderCartSummary();
      })
      .catch(function () {
        renderCartSummary();
      });
  }

  /* ============================================================
     RENDER RINGKASAN PESANAN
     ============================================================ */
  function renderCartSummary() {
    showCartLoading(false);

    if (!cartItems.length) {
      $('#checkout-cart-empty').removeClass('hidden');
      $('#checkout-cart-items').addClass('hidden');
      $('#checkout-cart-total').addClass('hidden');
      $('#checkout-item-count-badge').text('0 ' + t('history_items', 'item'));
      $('#btn-submit-order').prop('disabled', true);
      return;
    }

    const $itemsEl = $('#checkout-cart-items').empty();
    let total      = 0;
    let totalQty   = 0;
    let hasUnavail = false;

    cartItems.forEach(function (item) {
      if (item.unavailable) {
        hasUnavail = true;
        return;
      }

      const qty       = parseInt(item.qty, 10) || 1;
      const price     = parseInt(item.price, 10) || 0;
      const lineTotal = price * qty;
      total    += lineTotal;
      totalQty += qty;

      const imgSrc = item.image_url || item.image || PLACEHOLDER;

      const $row = $(`
        <div class="flex items-center gap-3.5 py-3">
          <div class="relative shrink-0">
            <img
              src="${window.UI.escape(imgSrc)}"
              alt="${window.UI.escape(item.name)}"
              class="checkout-item-thumb"
              onerror="this.src='${PLACEHOLDER}'"
            >
            <span class="checkout-item-qty-badge font-mono tabular-nums">${qty}</span>
          </div>
          <div class="flex-1 min-w-0">
            <p class="text-sm font-semibold text-ink line-clamp-1">${window.UI.escape(item.name)}</p>
            <p class="text-xs font-mono text-subtle tabular-nums mt-0.5">${formatRupiah(price)} &times; ${qty}</p>
          </div>
          <p class="checkout-item-total text-sm font-mono font-bold tabular-nums shrink-0">${formatRupiah(lineTotal)}</p>
        </div>
      `);

      $itemsEl.append($row);
    });

    const pricing = window.Fmt.calculateTotals(
      total,
      isNaN(SERVICE_FEE) ? 5000 : SERVICE_FEE,
      isNaN(TAX_RATE) ? 0.10 : TAX_RATE
    );

    $itemsEl.removeClass('hidden');
    $('#checkout-cart-total').removeClass('hidden');
    $('#checkout-subtotal-amount').text(formatRupiah(pricing.subtotal));
    $('#checkout-service-fee-amount').text(formatRupiah(pricing.service_fee));
    $('#checkout-tax-amount').text(formatRupiah(pricing.tax));
    $('#checkout-total-amount').text(formatRupiah(pricing.total));
    $('#checkout-item-count-badge').text(totalQty + ' ' + t('history_items', 'item'));

    if (hasUnavail) {
      $('#checkout-unavailable-banner').removeClass('hidden');
      $('#btn-submit-order').prop('disabled', true);
    } else {
      $('#checkout-unavailable-banner').addClass('hidden');
      $('#btn-submit-order').prop('disabled', false);
    }
  }

  function showCartLoading(show) {
    if (show) {
      $('#checkout-cart-loading').removeClass('hidden');
      $('#checkout-cart-items').addClass('hidden');
      $('#checkout-cart-total').addClass('hidden');
    } else {
      $('#checkout-cart-loading').addClass('hidden');
    }
  }

  /* ============================================================
     RINGKASAN MODE PESANAN (LIVE PREVIEW)
     ============================================================ */
  function getOrderModeLabel() {
    if (orderType === 'takeaway') {
      return t('takeaway', 'Bawa Pulang');
    }
    const tn = $('#input-table-number').val();
    const base = t('dine_in', 'Makan di Tempat');
    if (tn) {
      return base + ' · ' + t('history_table', 'Meja') + ' ' + tn;
    }
    return base;
  }

  function updateOrderModePreview() {
    $('#checkout-summary-mode').text(getOrderModeLabel());
  }

  function updateNotesCounter() {
    const len = ($('#input-notes').val() || '').length;
    $('#notes-char-count').text(len + ' / 255');
  }

  /* ============================================================
     TOGGLE TIPE PESANAN & LIVE INPUT EVENTS
     ============================================================ */
  $('#order-type-toggle').on('click', '.order-type-btn', function (e) {
    e.preventDefault();
    const val = $(this).attr('data-value') || $(this).data('value');
    orderType = val;

    $('.order-type-btn').removeClass('is-active').attr('aria-checked', 'false');
    $(this).addClass('is-active').attr('aria-checked', 'true');

    if (val === 'dine_in') {
      $('#table-number-group').removeClass('hidden');
      $('#customer-name-group').removeClass('sm:col-span-2').addClass('sm:col-span-1');
    } else {
      $('#table-number-group').addClass('hidden');
      $('#customer-name-group').removeClass('sm:col-span-1').addClass('sm:col-span-2');
      $('#input-table-number').val('');
      clearFieldError('table-number');
    }

    updateOrderModePreview();
  });

  $('#input-customer-name').on('input', function () {
    clearFieldError('customer-name');
  });

  $('#input-table-number').on('change', function () {
    clearFieldError('table-number');
    updateOrderModePreview();
  });

  $('#input-notes').on('input', function () {
    clearFieldError('notes');
    updateNotesCounter();
  });

  $(document).on('app:lang-changed', function () {
    updateOrderModePreview();
    if (cartItems.length) {
      const totalQty = cartItems.reduce(function (sum, it) {
        return it.unavailable ? sum : sum + (parseInt(it.qty, 10) || 1);
      }, 0);
      $('#checkout-item-count-badge').text(totalQty + ' ' + t('history_items', 'item'));
    }
  });

  /* ============================================================
     VALIDASI CLIENT
     ============================================================ */
  function clearFieldError(field) {
    $('#error-' + field).addClass('hidden').text('');
    $('#input-' + field).removeClass('is-invalid');
  }

  function showFieldError(field, msg) {
    $('#error-' + field).removeClass('hidden').text(msg);
    $('#input-' + field).addClass('is-invalid');
  }

  function validateForm() {
    let valid = true;
    let firstInvalidSelector = null;

    ['order-type', 'customer-name', 'table-number', 'notes'].forEach(clearFieldError);
    $('#checkout-server-error').addClass('hidden');

    const name = $('#input-customer-name').val().trim();
    if (name === '') {
      showFieldError('customer-name', 'Nama pelanggan wajib diisi.');
      firstInvalidSelector = firstInvalidSelector || '#input-customer-name';
      valid = false;
    } else if (name.length < 2) {
      showFieldError('customer-name', 'Nama minimal 2 karakter.');
      firstInvalidSelector = firstInvalidSelector || '#input-customer-name';
      valid = false;
    } else if (name.length > 50) {
      showFieldError('customer-name', 'Nama maksimal 50 karakter.');
      firstInvalidSelector = firstInvalidSelector || '#input-customer-name';
      valid = false;
    }

    if (orderType === 'dine_in') {
      const tn = parseInt($('#input-table-number').val(), 10);
      if (!tn || tn < 1 || tn > MAX_TABLE) {
        showFieldError('table-number', 'Pilih nomor meja yang valid.');
        firstInvalidSelector = firstInvalidSelector || '#input-table-number';
        valid = false;
      }
    }

    const notes = $('#input-notes').val().trim();
    if (notes.length > 255) {
      showFieldError('notes', 'Catatan maksimal 255 karakter.');
      firstInvalidSelector = firstInvalidSelector || '#input-notes';
      valid = false;
    }

    const validItems = cartItems.filter(function (it) { return !it.unavailable; });
    if (validItems.length === 0) {
      valid = false;
    }

    if (!valid && firstInvalidSelector) {
      $(firstInvalidSelector).trigger('focus');
    }

    return valid;
  }

  /* ============================================================
     SUBMIT PESANAN
     ============================================================ */
  $('#btn-submit-order').on('click', function () {
    if (isSubmitting) return;
    if (!validateForm()) return;

    isSubmitting = true;
    setSubmitting(true);

    const customerName = $('#input-customer-name').val().trim();
    const orderModeStr = getOrderModeLabel();

    // Bangun payload: hanya menu_id dan qty (tidak ada price/total — BR-01)
    const validItems = cartItems.filter(function (it) { return !it.unavailable; });
    const items = validItems.map(function (it) {
      return { menu_id: parseInt(it.id, 10), qty: parseInt(it.qty, 10) };
    });

    const payload = {
      customer_name: customerName,
      order_type:    orderType,
      notes:         $('#input-notes').val().trim() || null,
      items:         items
    };

    if (orderType === 'dine_in') {
      payload.table_number = parseInt($('#input-table-number').val(), 10);
    }

    window.Api.post('api/orders/create.php', payload)
      .then(function (res) {
        if (res && res.success && res.data) {
          onOrderSuccess(res.data.order_code, res.data.total, customerName, orderModeStr);
        } else {
          showServerError((res && res.message) || 'Terjadi kesalahan. Coba lagi.');
          setSubmitting(false);
          isSubmitting = false;
        }
      })
      .catch(function (err) {
        if (err) {
          showServerError(err.message || 'Terjadi kesalahan.');
          if (err.errors && typeof err.errors === 'object') {
            const fieldMap = {
              customer_name: 'customer-name',
              order_type:    'order-type',
              table_number:  'table-number',
              notes:         'notes',
              items:         'customer-name'
            };
            $.each(err.errors, function (field, msg) {
              const htmlField = fieldMap[field] || field;
              showFieldError(htmlField, msg);
            });
          }
        } else {
          showServerError('Gagal terhubung ke server. Periksa koneksi Anda.');
        }
        setSubmitting(false);
        isSubmitting = false;
      });
  });

  function setSubmitting(state) {
    $('#btn-submit-order').prop('disabled', state);
    $('#btn-submit-text').text(
      state
        ? t('checkout_processing', 'Memproses pesanan...')
        : t('btn_submit_order', 'Buat Pesanan Sekarang')
    );
    $('#btn-submit-arrow').toggleClass('hidden', state);
    $('#btn-submit-spinner').toggleClass('hidden', !state);
  }

  function showServerError(msg) {
    $('#checkout-server-error-text').text(msg);
    $('#checkout-server-error').removeClass('hidden');
    $('html, body').animate({ scrollTop: 0 }, 300);
  }

  /* ============================================================
     LAYAR SUKSES (FR-CHK-04) & SALIN KODE
     ============================================================ */
  function onOrderSuccess(orderCode, total, customerName, orderModeStr) {
    lastOrderCode = orderCode;

    CartStore.clear();
    try {
      localStorage.setItem('foodease_last_order', orderCode);
    } catch (e) {}

    $('#success-order-code').text(orderCode);
    $('#success-customer-name').text(customerName || '—');
    $('#success-order-mode').text(orderModeStr || '—');
    $('#success-total').text(formatRupiah(total));

    $('#btn-track-order').attr('href', window.Api.baseUrl() + 'track.php?code=' + encodeURIComponent(orderCode));

    $('#checkout-form-section').addClass('hidden');
    $('#checkout-success-section').removeClass('hidden');

    $('html, body').scrollTop(0);
  }

  $('#btn-copy-order-code').on('click', function () {
    if (!lastOrderCode) return;

    const $label = $('#copy-code-label');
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
      navigator.clipboard.writeText(lastOrderCode).then(doneCopy).catch(function () {});
    } else {
      const $tmp = $('<input>').val(lastOrderCode).appendTo('body').select();
      try {
        document.execCommand('copy');
        doneCopy();
      } catch (e) {}
      $tmp.remove();
    }
  });

  /* ============================================================
     INISIALISASI
     ============================================================ */
  init();
});
