/**
 * Script Halaman Katalog Menu Pelanggan (/menu) — FooDase.
 * FR-CMENU-01 s.d. FR-CMENU-03, sinkronisasi URL query params, dan navigasi ke /menu/[slug].
 */
$(function () {
  'use strict';

  const SVG_PLUS = '<svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>';

  function t(key, fallback) {
    return (window.I18n && typeof window.I18n.t === 'function') ? window.I18n.t(key, fallback) : (fallback || key);
  }

  function formatRupiah(amount) {
    if (window.Fmt && typeof window.Fmt.rupiah === 'function') {
      return window.Fmt.rupiah(amount);
    }
    return 'Rp ' + (parseInt(amount, 10) || 0).toLocaleString('id-ID');
  }

  const $page = $('#menu-catalog-page');
  const urlParams = new URLSearchParams(window.location.search);

  let allCategories = [];
  let allMenus = [];
  let currentSearchQuery = $.trim(urlParams.get('q') || $page.attr('data-initial-q') || '');
  let currentCategoryId = $.trim(urlParams.get('category') || $page.attr('data-initial-category') || '');
  let searchDebounceTimer = null;

  const defaultPlaceholder = Api.resolveUrl('assets/img/placeholder-menu.svg');

  if (currentSearchQuery) {
    $('#global-search-input').val(currentSearchQuery);
    $('#btn-clear-search').removeClass('hidden');
  }

  function syncUrlState() {
    if (!window.history || typeof window.history.replaceState !== 'function') return;
    const params = new URLSearchParams();
    if (currentCategoryId) params.set('category', currentCategoryId);
    if (currentSearchQuery) params.set('q', currentSearchQuery);
    const qs = params.toString();
    const targetUrl = Api.resolveUrl('menu') + (qs ? '?' + qs : '');
    window.history.replaceState(null, '', targetUrl);
  }

  function buildDetailUrl(menu) {
    if (menu && menu.detail_url) {
      return menu.detail_url;
    }
    const slug = (menu && menu.slug) ? String(menu.slug) : String(menu ? menu.id : '');
    return Api.resolveUrl('menu/' + encodeURIComponent(slug));
  }

  function setActiveCategoryChip(catId) {
    const targetId = catId ? String(catId) : '';
    $('#category-chips .category-chip').each(function () {
      const $chip = $(this);
      const chipId = $chip.attr('data-category-id') || '';
      const isSelected = chipId === targetId;
      $chip
        .attr('aria-selected', isSelected ? 'true' : 'false')
        .attr('tabindex', isSelected ? '0' : '-1')
        .toggleClass('is-active', isSelected);
    });
  }

  // ============================================================
  // LOAD & RENDER KATEGORI (CHIPS)
  // ============================================================
  function loadCategories() {
    Api.get('api/categories/list.php')
      .then(function (res) {
        allCategories = (res && res.data) ? res.data : [];
        renderCategoryChips();
      })
      .catch(function () {
        // Fallback: tampilkan chip "Semua" saja
      });
  }

  function renderCategoryChips() {
    const $chipsContainer = $('#category-chips');
    $chipsContainer.find('.category-chip:not([data-category-id=""])').remove();

    const chipsHtml = allCategories.map(function (cat) {
      const catDisplayName = window.I18n ? window.I18n.translateCategory(cat.name) : cat.name;
      const isActive = String(cat.id) === String(currentCategoryId);
      return (
        '<button type="button"' +
          ' class="category-chip' + (isActive ? ' is-active' : '') + '"' +
          ' data-category-id="' + UI.escape(String(cat.id)) + '"' +
          ' role="tab"' +
          ' aria-selected="' + (isActive ? 'true' : 'false') + '"' +
          ' tabindex="' + (isActive ? '0' : '-1') + '">' +
          '<span>' + UI.escape(catDisplayName) + '</span>' +
        '</button>'
      );
    }).join('');

    if (chipsHtml) {
      $chipsContainer.append(chipsHtml);
    }

    setActiveCategoryChip(currentCategoryId);
    scheduleChipsScrollUpdate();
  }

  let chipsScrollRafId = null;
  function scheduleChipsScrollUpdate() {
    if (chipsScrollRafId !== null) return;
    chipsScrollRafId = window.requestAnimationFrame(function () {
      chipsScrollRafId = null;
      updateChipsScrollButtons();
    });
  }

  function updateChipsScrollButtons() {
    const $area = $('#category-chips-scroll-area');
    if (!$area.length) return;
    const el = $area[0];
    const scrollLeft = el.scrollLeft;
    const maxScroll = el.scrollWidth - el.clientWidth;
    const hasOverflow = maxScroll > 4;

    const $wrapper = $('.category-chips-wrapper');
    const canScrollLeft = hasOverflow && scrollLeft > 8;
    const canScrollRight = hasOverflow && (maxScroll - scrollLeft) > 8;

    $wrapper.toggleClass('has-scroll-left', canScrollLeft);
    $wrapper.toggleClass('has-scroll-right', canScrollRight);

    $('#btn-chips-scroll-left')
      .toggleClass('is-visible', canScrollLeft)
      .attr('aria-hidden', canScrollLeft ? 'false' : 'true');
    $('#btn-chips-scroll-right')
      .toggleClass('is-visible', canScrollRight)
      .attr('aria-hidden', canScrollRight ? 'false' : 'true');
  }

  function scrollChipsBy(delta) {
    const el = document.getElementById('category-chips-scroll-area');
    if (!el) return;
    if (typeof el.scrollBy === 'function') {
      el.scrollBy({ left: delta, behavior: 'smooth' });
    } else {
      el.scrollLeft += delta;
    }
  }

  $('#btn-chips-scroll-left').on('click', function () {
    scrollChipsBy(-240);
  });

  $('#btn-chips-scroll-right').on('click', function () {
    scrollChipsBy(240);
  });

  $('#category-chips-scroll-area').on('scroll', scheduleChipsScrollUpdate);
  if (typeof window.ResizeObserver === 'function') {
    const scrollAreaEl = document.getElementById('category-chips-scroll-area');
    if (scrollAreaEl) {
      new window.ResizeObserver(scheduleChipsScrollUpdate).observe(scrollAreaEl);
    }
  } else {
    $(window).on('resize', scheduleChipsScrollUpdate);
  }

  $('#category-chips').on('click', '.category-chip', function () {
    const catId = $(this).attr('data-category-id') || '';
    currentCategoryId = catId ? String(catId) : '';

    setActiveCategoryChip(currentCategoryId);

    if (this.scrollIntoView) {
      this.scrollIntoView({ behavior: 'smooth', inline: 'center', block: 'nearest' });
    }

    syncUrlState();
    loadMenus();
  });

  $('#category-chips').on('keydown', '.category-chip', function (e) {
    const $chips = $('#category-chips .category-chip');
    const idx = $chips.index(this);
    if (idx === -1) return;

    let nextIdx = -1;
    if (e.key === 'ArrowRight') {
      nextIdx = (idx + 1) % $chips.length;
    } else if (e.key === 'ArrowLeft') {
      nextIdx = (idx - 1 + $chips.length) % $chips.length;
    } else if (e.key === 'Home') {
      nextIdx = 0;
    } else if (e.key === 'End') {
      nextIdx = $chips.length - 1;
    }

    if (nextIdx !== -1) {
      e.preventDefault();
      $chips.eq(nextIdx).trigger('focus').trigger('click');
    }
  });

  // ============================================================
  // PENCARIAN DENGAN DEBOUNCE 300 MS
  // ============================================================
  function handleSearchInput(val) {
    clearTimeout(searchDebounceTimer);
    searchDebounceTimer = setTimeout(function () {
      currentSearchQuery = $.trim(val);
      syncUrlState();
      loadMenus();
    }, 300);
  }

  $('#global-search-input').on('input', function () {
    const val = $(this).val();
    $('#btn-clear-search').toggleClass('hidden', !val);
    handleSearchInput(val);
  });

  $('#btn-clear-search').on('click', function () {
    $('#global-search-input').val('');
    $(this).addClass('hidden');
    handleSearchInput('');
    $('#global-search-input').focus();
  });

  $('#btn-reset-filter').on('click', function () {
    currentSearchQuery = '';
    currentCategoryId = '';
    $('#global-search-input').val('');
    $('#btn-clear-search').addClass('hidden');

    setActiveCategoryChip('');
    syncUrlState();
    loadMenus();
  });

  // ============================================================
  // LOAD & RENDER KATALOG MENU
  // ============================================================
  function loadMenus() {
    $('#menu-loading').removeClass('hidden');
    $('#menu-error').addClass('hidden');
    $('#menu-empty').addClass('hidden');
    $('#menu-container').addClass('hidden');

    const params = {
      include_unavailable: 1,
      per_page: 100
    };
    if (currentSearchQuery) {
      params.q = currentSearchQuery;
    }
    if (currentCategoryId) {
      params.category_id = currentCategoryId;
    }

    Api.get('api/menus/list.php', params)
      .then(function (res) {
        $('#menu-loading').addClass('hidden');
        allMenus = (res && res.data && res.data.data) ? res.data.data : [];
        renderMenuCatalog();
      })
      .catch(function (err) {
        $('#menu-loading').addClass('hidden');
        $('#menu-error-message').text(err.message || t('err_load_menu', 'Gagal memuat katalog menu.'));
        $('#menu-error').removeClass('hidden');
      });
  }

  function resolveServingTag(m) {
    let itemTag = (m.serving_tag && m.serving_tag !== '') ? m.serving_tag : 'Iced';
    if (!m.serving_tag || m.serving_tag === '') {
      const nameLower = (m.name || '').toLowerCase();
      if (nameLower.includes('hot') || nameLower.includes('panas')) {
        itemTag = 'Hot';
      } else if (nameLower.includes('toast') || nameLower.includes('croissant') || nameLower.includes('pastry') || nameLower.includes('kentang') || nameLower.includes('dimsum') || nameLower.includes('brownies') || nameLower.includes('roti')) {
        itemTag = 'Dish';
      }
    }

    let tagClass = 'bg-sky-500/15 text-sky-300 border-sky-400/20';
    if (itemTag === 'Hot') tagClass = 'bg-orange-500/15 text-orange-300 border-orange-400/20';
    if (itemTag === 'Dish') tagClass = 'bg-emerald-500/15 text-emerald-300 border-emerald-400/20';
    if (itemTag === 'Snack') tagClass = 'bg-amber-500/15 text-amber-300 border-amber-400/20';
    if (itemTag === 'Bottle') tagClass = 'bg-purple-500/15 text-purple-300 border-purple-400/20';

    return { label: itemTag, className: tagClass };
  }

  function renderMenuCatalog() {
    if (!allMenus.length) {
      if (currentSearchQuery) {
        $('#menu-empty-message').text(`Tidak ada menu yang sesuai dengan kata kunci "${currentSearchQuery}".`);
      } else {
        $('#menu-empty-message').text(t('empty_category', 'Belum ada menu yang tersedia untuk kategori ini.'));
      }
      $('#menu-empty').removeClass('hidden');
      $('#menu-container').addClass('hidden');
      return;
    }

    const grouped = {};
    allMenus.forEach(function (m) {
      const catName = m.category_name || t('cat_other', 'Lainnya');
      if (!grouped[catName]) {
        grouped[catName] = [];
      }
      grouped[catName].push(m);
    });

    const $container = $('#menu-container');
    $container.empty();

    // Carousel Menu Favorit saat tidak ada filter aktif
    if (!currentSearchQuery && !currentCategoryId) {
      const popularItems = allMenus.filter(function (m) { return !!m.is_available; }).slice(0, 8);
      if (popularItems.length > 0) {
        let slidesHtml = '';
        popularItems.forEach(function (m, idx) {
          const imgSrc = m.image_url || defaultPlaceholder;
          const detailUrl = buildDetailUrl(m);
          const menuName = window.I18n ? window.I18n.translateMenuName(m.name) : m.name;
          const menuCategory = window.I18n ? window.I18n.translateCategory(m.category_name || 'Kafe') : (m.category_name || 'Kafe');
          const menuDesc = window.I18n ? window.I18n.translateMenuDesc(m.description, m.name) : m.description;

          const tag = resolveServingTag(m);

          slidesHtml += `
            <article class="carousel-slide menu-card fe-menu-card card-entering relative w-[264px] sm:w-[280px] overflow-hidden group flex flex-col justify-between shrink-0">
              <a href="${UI.escape(detailUrl)}" class="block flex-1 flex flex-col focus-visible:outline-none">
                <div class="fe-card-media">
                  <span class="absolute top-3 left-3 z-10 inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-[#131311]/80 backdrop-blur-md border border-white/12 text-[11px] font-mono font-semibold text-white/95">
                    <span class="text-blue-400">#</span>${idx + 1}
                  </span>
                  <span class="absolute top-3 right-3 z-10 px-2.5 py-0.5 rounded-full border backdrop-blur-md text-[10.5px] font-mono font-medium ${tag.className}">
                    ${UI.escape(tag.label)}
                  </span>
                  <img
                    src="${UI.escape(imgSrc)}"
                    alt="${UI.escape(menuName)}"
                    onerror="this.src='${UI.escape(defaultPlaceholder)}'"
                    loading="lazy"
                    decoding="async"
                  >
                </div>
                <div class="p-4 pb-3 flex-1 flex flex-col">
                  <span class="font-mono text-[10.5px] font-medium text-blue-300/85 uppercase tracking-[0.08em]">${UI.escape(menuCategory)}</span>
                  <h3 class="font-ui font-bold text-[#FBFBFA] text-[15.5px] tracking-[-0.015em] leading-snug line-clamp-1 mt-1 group-hover:text-blue-300 transition-colors">
                    ${UI.escape(menuName)}
                  </h3>
                  <p class="mt-1.5 text-xs text-[#9B9B94] line-clamp-2 leading-relaxed min-h-[2.25rem]">
                    ${menuDesc ? UI.escape(menuDesc) : 'Racikan istimewa khas kafe.'}
                  </p>
                </div>
              </a>

              <div class="mx-4 py-3.5 border-t border-white/[0.07] flex items-center justify-between gap-3">
                <span class="menu-price text-[15px] tabular-nums tracking-tight leading-none">
                  ${formatRupiah(m.price)}
                </span>
                <button
                  type="button"
                  class="btn-card-add h-9 px-3.5 rounded-full text-xs font-semibold flex items-center gap-1.5 cursor-pointer shrink-0 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-400 focus-visible:ring-offset-2 focus-visible:ring-offset-[#1A1A17]"
                  data-id="${m.id}"
                  title="${UI.escape(t('btn_add', 'Tambah'))}"
                  aria-label="${UI.escape(t('btn_add', 'Tambah'))} ${UI.escape(menuName)}"
                >
                  ${SVG_PLUS}
                  <span>${UI.escape(t('btn_add', 'Tambah').replace(/^\+\s*/, ''))}</span>
                </button>
              </div>
            </article>
          `;
        });

        const carouselSectionHtml = `
          <section class="favorite-carousel-section space-y-5">
            <div class="flex items-end justify-between gap-4">
              <div>
                <p class="lp-k mb-1.5">&mdash; PILIHAN TERATAS</p>
                <h2 class="font-ui tracking-tight">
                  ${UI.escape(t('favorite_title', 'Menu Favorit & Paling Laris'))}
                </h2>
                <p class="section-desc text-xs sm:text-sm mt-1">
                  ${UI.escape(t('favorite_desc', 'Paling sering dipesan oleh pelanggan'))}
                </p>
              </div>

              <div class="flex items-center gap-2 shrink-0">
                <button
                  type="button"
                  id="btn-carousel-prev"
                  class="carousel-nav-btn focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500"
                  title="Sebelumnya"
                  aria-label="Geser ke produk sebelumnya"
                >
                  <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                    <polyline points="15 18 9 12 15 6"></polyline>
                  </svg>
                </button>
                <button
                  type="button"
                  id="btn-carousel-next"
                  class="carousel-nav-btn focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500"
                  title="Selanjutnya"
                  aria-label="Geser ke produk selanjutnya"
                >
                  <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                    <polyline points="9 18 15 12 9 6"></polyline>
                  </svg>
                </button>
              </div>
            </div>

            <div id="favorite-carousel-track" class="carousel-track flex gap-4 sm:gap-5 overflow-x-auto no-scrollbar py-2">
              ${slidesHtml}
            </div>
          </section>
        `;
        $container.append(carouselSectionHtml);
      }
    }

    // Grid per Kategori
    Object.keys(grouped).forEach(function (categoryName) {
      const items = grouped[categoryName] || [];
      let displayCategoryName = categoryName;
      if (window.I18n && typeof window.I18n.translateCategory === 'function') {
        try {
          displayCategoryName = window.I18n.translateCategory(categoryName) || categoryName;
        } catch (e) {
          displayCategoryName = categoryName;
        }
      }

      const catSubtitle = (items[0] && items[0].category_subtitle) ? items[0].category_subtitle : 'UNGGULAN';

      let cardsHtml = '';
      items.forEach(function (m) {
        const isAvail = !!m.is_available;
        const imgSrc = m.image_url || defaultPlaceholder;
        const detailUrl = buildDetailUrl(m);
        const cardOpacityClass = !isAvail ? 'opacity-70' : '';
        const menuName = window.I18n ? window.I18n.translateMenuName(m.name) : m.name;
        const menuDesc = window.I18n ? window.I18n.translateMenuDesc(m.description, m.name) : m.description;

        const badgeText = (m.badge && m.badge !== '') ? m.badge : null;
        const tag = resolveServingTag(m);

        let badgeClass = 'bg-blue-600/90 text-white border-blue-400/30';
        if (badgeText === 'Recommended') badgeClass = 'bg-emerald-600/90 text-white border-emerald-400/30';
        if (badgeText === 'Signature') badgeClass = 'bg-purple-600/90 text-white border-purple-400/30';

        cardsHtml += `
          <article
            class="menu-card fe-menu-card card-entering group relative overflow-hidden flex flex-col ${cardOpacityClass}"
          >
            <a href="${UI.escape(detailUrl)}" class="block flex-1 flex flex-col focus-visible:outline-none">
              <div class="fe-card-media">
                <img
                  src="${UI.escape(imgSrc)}"
                  alt="${UI.escape(menuName)}"
                  loading="lazy"
                  decoding="async"
                  onerror="this.src='${UI.escape(defaultPlaceholder)}'"
                >

                ${badgeText ? `
                  <span class="absolute top-3 left-3 z-10 px-2.5 py-1 rounded-full border backdrop-blur-md text-[11px] font-semibold tracking-wide ${badgeClass}">
                    ${UI.escape(badgeText)}
                  </span>
                ` : ''}

                <span class="absolute top-3 right-3 z-10 px-2.5 py-0.5 rounded-full border backdrop-blur-md text-[10.5px] font-mono font-medium ${tag.className}">
                  ${UI.escape(tag.label)}
                </span>

                ${!isAvail ? `
                  <div class="absolute inset-0 z-20 bg-black/65 backdrop-blur-[2px] flex items-center justify-center">
                    <span class="px-3.5 py-1.5 rounded-full text-xs font-bold bg-red-600 text-white shadow-md">
                      ${UI.escape(t('badge_out_of_stock', 'Habis'))}
                    </span>
                  </div>
                ` : ''}
              </div>

              <div class="p-4 sm:p-5 pb-3 flex-1 flex flex-col">
                <h3 class="font-ui font-bold text-[#FBFBFA] text-[15.5px] sm:text-[16.5px] tracking-[-0.015em] leading-snug group-hover:text-blue-300 transition-colors line-clamp-1">
                  ${UI.escape(menuName)}
                </h3>
                <p class="mt-1.5 text-xs sm:text-[13px] text-[#9B9B94] line-clamp-2 leading-relaxed min-h-[2.4rem]">
                  ${menuDesc ? UI.escape(menuDesc) : 'Racikan istimewa khas kafe.'}
                </p>
              </div>
            </a>

            <div class="mx-4 sm:mx-5 py-3.5 border-t border-white/[0.07] flex items-center justify-between gap-3">
              <a href="${UI.escape(detailUrl)}" class="menu-price text-[15.5px] sm:text-[16px] tracking-tight tabular-nums leading-none">
                ${formatRupiah(m.price)}
              </a>

              ${isAvail ? `
                <button
                  type="button"
                  class="btn-card-add h-9 px-3.5 rounded-full text-xs font-semibold flex items-center justify-center gap-1.5 cursor-pointer shrink-0 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-400 focus-visible:ring-offset-2 focus-visible:ring-offset-[#1A1A17]"
                  data-id="${m.id}"
                  title="${UI.escape(t('btn_add_to_cart', 'Tambah ke keranjang'))}"
                  aria-label="${UI.escape(t('btn_add_to_cart', 'Tambah ke keranjang'))} ${UI.escape(menuName)}"
                >
                  ${SVG_PLUS}
                  <span>${UI.escape(t('btn_add', 'Tambah').replace(/^\+\s*/, ''))}</span>
                </button>
              ` : ''}
            </div>
          </article>
        `;
      });

      const sectionHtml = `
        <section class="category-section space-y-5" data-category="${UI.escape(categoryName)}">
          <div class="flex items-end justify-between gap-4 border-b border-white/[0.08] pb-3.5">
            <div>
              <p class="lp-k mb-1.5">&mdash; ${UI.escape(catSubtitle)}</p>
              <h2 class="font-ui tracking-tight">
                ${UI.escape(displayCategoryName)}
              </h2>
            </div>
            <span class="font-mono text-xs text-subtle px-3 py-1 rounded-full bg-[#1E1E1A] border border-white/10 shrink-0 tabular-nums">
              ${items.length} menu
            </span>
          </div>
          <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-5 sm:gap-6">
            ${cardsHtml}
          </div>
        </section>
      `;

      $container.append(sectionHtml);
    });

    $container.removeClass('hidden');

    const $cards = $container.find('.menu-card');
    $cards.each(function (i) {
      const $card = $(this);
      setTimeout(function () {
        $card.removeClass('card-entering').addClass('card-entered');
      }, Math.min(i, 12) * 30);
    });
  }

  $('#btn-retry-menu').on('click', loadMenus);

  // Quick add (+1 ke keranjang tanpa pindah halaman)
  $('#menu-container').on('click', '.btn-card-add', function (e) {
    e.preventDefault();
    e.stopPropagation();

    const id = parseInt($(this).data('id'), 10);
    const menu = allMenus.find(function (it) {
      return parseInt(it.id, 10) === id;
    });

    if (!menu || !menu.is_available) {
      UI.toast('warning', t('toast_unavailable', 'Menu ini sedang tidak tersedia.'));
      return;
    }

    const updatedCart = CartStore.add(menu, 1);
    const currentItem = updatedCart.find(function (it) {
      return parseInt(it.id, 10) === id;
    });
    const totalQty = currentItem ? currentItem.qty : 1;
    const menuName = window.I18n ? window.I18n.translateMenuName(menu.name) : menu.name;

    UI.toast('success', `${menuName} × ${totalQty}`, 'Berhasil Ditambahkan');
  });

  // Carousel Prev & Next
  $(document).on('click', '#btn-carousel-prev', function (e) {
    e.preventDefault();
    const $track = $('#favorite-carousel-track');
    const scrollAmount = ($track.width() || 300) * 0.75;
    $track.stop().animate({ scrollLeft: $track.scrollLeft() - scrollAmount }, 300);
  });

  $(document).on('click', '#btn-carousel-next', function (e) {
    e.preventDefault();
    const $track = $('#favorite-carousel-track');
    const scrollAmount = ($track.width() || 300) * 0.75;
    $track.stop().animate({ scrollLeft: $track.scrollLeft() + scrollAmount }, 300);
  });

  // ============================================================
  // PESANAN AKTIF REAL-TIME BANNER
  // ============================================================
  function clearLastOrderStorage() {
    try {
      localStorage.removeItem('foodease_last_order');
      localStorage.removeItem('nola_last_order');
      localStorage.removeItem('kopinusa_last_order');
    } catch (e) {}
  }

  function checkActiveOrder() {
    try {
      const lastOrderCode = localStorage.getItem('foodease_last_order')
        || localStorage.getItem('nola_last_order')
        || localStorage.getItem('kopinusa_last_order');
      if (!lastOrderCode) {
        $('#active-order-banner').addClass('hidden');
        return;
      }

      Api.get('api/orders/track.php', { code: lastOrderCode })
        .then(function (res) {
          const order = (res && res.data) ? (res.data.order || res.data) : null;
          if (!order || !order.status) {
            clearLastOrderStorage();
            $('#active-order-banner').addClass('hidden');
            return;
          }

          const status = String(order.status || '').toLowerCase();
          if (status === 'pending' || status === 'processing' || status === 'ready') {
            $('#active-order-code').text('#' + (order.order_code || lastOrderCode));
            $('#active-order-link').attr('href', Api.resolveUrl('track.php?code=' + encodeURIComponent(order.order_code || lastOrderCode)));

            let statusDesc = t('status_processing', 'sedang disiapkan');
            if (status === 'pending') {
              statusDesc = t('status_pending', 'menunggu pembayaran');
            } else if (status === 'ready') {
              statusDesc = t('status_ready', 'siap diambil');
            }
            $('#active-order-status-desc').text(statusDesc);
            $('#active-order-banner').removeClass('hidden');
          } else {
            clearLastOrderStorage();
            $('#active-order-banner').addClass('hidden');
          }
        })
        .catch(function () {
          clearLastOrderStorage();
          $('#active-order-banner').addClass('hidden');
        });
    } catch (e) {
      $('#active-order-banner').addClass('hidden');
    }
  }

  $(document).on('click', '#btn-dismiss-active-order', function (e) {
    e.preventDefault();
    clearLastOrderStorage();
    $('#active-order-banner').addClass('hidden');
  });

  $(document).on('app:lang-changed', function () {
    loadCategories();
    loadMenus();
    checkActiveOrder();
  });

  checkActiveOrder();
  loadCategories();
  loadMenus();
});
