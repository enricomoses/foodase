/**
 * Script Halaman Detail Menu (/menu/[slug-menu]) — FooDase.
 * Menangani quantity stepper, tambah ke keranjang, salin tautan, dan sinkronisasi bahasa.
 */
$(function () {
  'use strict';

  document.documentElement.classList.remove('dark');
  try {
    localStorage.setItem('foodease_theme', 'light');
  } catch (e) {}

  const $page = $('#menu-detail-page');
  if (!$page.length) return;

  function t(key, fallback) {
    return (window.I18n && typeof window.I18n.t === 'function') ? window.I18n.t(key, fallback) : (fallback || key);
  }

  function formatRupiah(amount) {
    if (window.Fmt && typeof window.Fmt.rupiah === 'function') {
      return window.Fmt.rupiah(amount);
    }
    return 'Rp ' + (parseInt(amount, 10) || 0).toLocaleString('id-ID');
  }

  const maxQty = parseInt($page.attr('data-max-qty'), 10) || 99;
  const menuState = {
    id: parseInt($page.attr('data-menu-id'), 10) || 0,
    slug: String($page.attr('data-menu-slug') || ''),
    name: String($page.attr('data-menu-name') || ''),
    price: parseInt($page.attr('data-menu-price'), 10) || 0,
    image_url: String($page.attr('data-menu-image') || ''),
    category_name: String($page.attr('data-menu-category') || ''),
    is_available: $page.attr('data-menu-available') === '1'
  };

  let qty = 1;

  function renderStepper() {
    $('#detail-qty').text(qty);
    $('#btn-stepper-minus').prop('disabled', !menuState.is_available || qty <= 1);
    $('#btn-stepper-plus').prop('disabled', !menuState.is_available || qty >= maxQty);

    if (menuState.is_available) {
      const total = menuState.price * qty;
      $('#detail-add-text').text(`${t('btn_add_detail', 'Tambah')} · ${formatRupiah(total)}`);
      $('#btn-detail-add').prop('disabled', false);
    } else {
      $('#detail-add-text').text(t('badge_out_of_stock', 'Habis'));
      $('#btn-detail-add').prop('disabled', true);
    }
  }

  $('#btn-stepper-minus').on('click', function () {
    if (qty > 1) {
      qty--;
      renderStepper();
    }
  });

  $('#btn-stepper-plus').on('click', function () {
    if (qty < maxQty) {
      qty++;
      renderStepper();
    }
  });

  $('#btn-detail-add').on('click', function () {
    if (!menuState.id || !menuState.is_available) {
      UI.toast('warning', t('toast_unavailable', 'Menu ini sedang tidak tersedia.'));
      return;
    }

    const updatedCart = CartStore.add(menuState, qty);
    const currentItem = updatedCart.find(function (it) {
      return parseInt(it.id, 10) === menuState.id;
    });
    const totalQty = currentItem ? currentItem.qty : qty;

    UI.toast('success', `${menuState.name} × ${totalQty}`, t('toast_added', 'Berhasil Ditambahkan'));
  });

  // Quick add (+1) dari kartu "Menu Lainnya" — perilaku sama dengan katalog /menu
  $page.on('click', '.btn-card-add', function (e) {
    e.preventDefault();
    e.stopPropagation();

    const $btn = $(this);
    const item = {
      id: parseInt($btn.attr('data-id'), 10) || 0,
      name: String($btn.attr('data-name') || ''),
      price: parseInt($btn.attr('data-price'), 10) || 0,
      image_url: String($btn.attr('data-image') || ''),
      category_name: String($btn.attr('data-category') || '')
    };
    if (!item.id) return;

    const updatedCart = CartStore.add(item, 1);
    const currentItem = updatedCart.find(function (it) {
      return parseInt(it.id, 10) === item.id;
    });
    const totalQty = currentItem ? currentItem.qty : 1;

    UI.toast('success', `${item.name} × ${totalQty}`, t('toast_added', 'Berhasil Ditambahkan'));
  });

  $('#btn-share-menu').on('click', function () {
    const shareUrl = window.location.href;
    if (navigator.clipboard && typeof navigator.clipboard.writeText === 'function') {
      navigator.clipboard.writeText(shareUrl)
        .then(function () {
          UI.toast('success', t('menu_link_copied', 'Tautan menu berhasil disalin!'));
        })
        .catch(function () {
          UI.toast('info', shareUrl);
        });
    } else {
      UI.toast('info', shareUrl);
    }
  });

  // Muat ulang terjemahan detail dari API saat bahasa diganti
  $(document).on('app:lang-changed', function () {
    if (!menuState.slug) return;
    Api.get('api/menus/detail.php', { slug: menuState.slug })
      .then(function (res) {
        const data = res && res.data ? res.data : null;
        if (!data) return;

        menuState.name = data.name || menuState.name;
        menuState.category_name = data.category_name || menuState.category_name;
        menuState.price = parseInt(data.price, 10) || menuState.price;
        menuState.is_available = !!data.is_available;

        $('#detail-name, #detail-breadcrumb-name').text(menuState.name);
        $('#detail-category, #detail-breadcrumb-cat, #detail-spec-category').text(menuState.category_name);
        $('#detail-price').text(formatRupiah(menuState.price));
        $('#detail-description').text(data.description || t('no_description', 'Tidak ada deskripsi.'));
        renderStepper();
      })
      .catch(function () {
        renderStepper();
      });
  });

  renderStepper();
});
