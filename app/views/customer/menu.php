<?php
declare(strict_types=1);

use App\Core\Config;

/**
 * View Halaman Katalog Menu (/menu) — FooDase.
 * FR-CMENU-01 s.d. FR-CMENU-03, clean URL /menu dengan filter & pencarian sinkron URL.
 */

$appName         = (string) Config::get('app.name', 'FooDase');
$initialQuery    = (string) ($initialQuery ?? '');
$initialCategory = (string) ($initialCategory ?? '');
?>
<div
  id="menu-catalog-page"
  class="w-full max-w-[1440px] mx-auto space-y-6 sm:space-y-8"
  data-initial-q="<?= e($initialQuery) ?>"
  data-initial-category="<?= e($initialCategory) ?>"
>
  <!-- Breadcrumb & Header Halaman -->
  <div class="space-y-3">
    <nav class="flex items-center gap-2 text-xs font-mono text-subtle" aria-label="Breadcrumb">
      <a href="<?= e(url()) ?>" class="hover:text-ink transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 rounded" data-i18n="nav_home"><?= e(__('nav_home')) ?></a>
      <span class="opacity-40" aria-hidden="true">/</span>
      <span class="text-ink font-semibold" aria-current="page" data-i18n="nav_menu"><?= e(__('nav_menu')) ?></span>
    </nav>

    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
      <div>
        <p class="lp-k mb-2">&mdash; <span data-i18n="lp_nav_catalog"><?= e(__('lp_nav_catalog')) ?></span></p>
        <h1 class="font-ui text-3xl sm:text-4xl lg:text-[2.6rem] font-bold tracking-tight text-ink leading-tight">
          <span data-i18n="menu_page_title"><?= e(__('menu_page_title')) ?></span>
        </h1>
        <p class="mt-2 text-sm sm:text-[15px] text-subtle max-w-xl leading-relaxed" data-i18n="menu_page_subtitle">
          <?= e(__('menu_page_subtitle')) ?>
        </p>
      </div>
    </div>
  </div>

  <!-- Baris Chip Kategori & Kolom Pencarian -->
  <div id="category-chips-bar" class="py-3.5 border-y border-white/[0.08] flex flex-col lg:flex-row lg:items-center justify-between gap-3.5 lg:gap-5">
    <!-- Container Kategori dengan Scroll Fade & Arrow Navigation -->
    <div class="category-chips-wrapper relative flex-1 min-w-0 flex items-center">
      <button
        type="button"
        id="btn-chips-scroll-left"
        class="chips-scroll-btn hidden md:inline-flex left-0"
        aria-label="Scroll kategori ke kiri"
        aria-hidden="true"
        tabindex="-1"
      >
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><polyline points="15 18 9 12 15 6"></polyline></svg>
      </button>

      <div id="category-chips-scroll-area" class="category-chips-scroll-area w-full overflow-x-auto no-scrollbar">
        <div id="category-chips" class="flex items-center gap-2 w-max" role="tablist" aria-label="Kategori Menu">
          <button
            type="button"
            class="category-chip is-active"
            data-category-id=""
            role="tab"
            aria-selected="true"
            tabindex="0"
          >
            <span data-i18n="cat_all"><?= e(__('cat_all')) ?></span>
          </button>
          <!-- Chip kategori lainnya dimuat dinamis oleh menu.js -->
        </div>
      </div>

      <button
        type="button"
        id="btn-chips-scroll-right"
        class="chips-scroll-btn hidden md:inline-flex right-0"
        aria-label="Scroll kategori ke kanan"
        aria-hidden="true"
        tabindex="-1"
      >
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><polyline points="9 18 15 12 9 6"></polyline></svg>
      </button>
    </div>

    <div class="hidden lg:block w-px h-6 bg-white/10 shrink-0" aria-hidden="true"></div>

    <!-- Kolom Pencarian -->
    <div class="w-full lg:w-72 xl:w-80 shrink-0">
      <div class="relative w-full">
        <span class="absolute inset-y-0 left-0 flex items-center pl-4 text-subtle pointer-events-none" aria-hidden="true">
          <?= icon('search', 'h-4 w-4') ?>
        </span>
        <input
          type="search"
          id="global-search-input"
          value="<?= e($initialQuery) ?>"
          data-i18n-placeholder="nav_search_placeholder"
          placeholder="<?= e(__('nav_search_placeholder')) ?>"
          aria-label="Cari menu makanan atau minuman"
          class="h-11 w-full rounded-full pl-11 pr-10 text-sm focus:outline-none"
        >
        <button
          type="button"
          id="btn-clear-search"
          class="absolute inset-y-0 right-1.5 flex items-center justify-center w-8 h-8 my-auto rounded-full text-subtle hover:text-ink hover:bg-white/10 <?= $initialQuery === '' ? 'hidden ' : '' ?>cursor-pointer transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500"
          aria-label="Hapus pencarian"
        >
          <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
        </button>
      </div>
    </div>
  </div>

  <!-- Bar Notifikasi Pesanan Aktif -->
  <div id="active-order-banner" class="hidden rounded-2xl border border-blue-500/30 bg-[#182032] p-4 flex flex-wrap sm:flex-nowrap items-center justify-between gap-3 text-xs sm:text-sm" role="status">
    <div class="flex items-center gap-3 min-w-0">
      <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-blue-600/20 border border-blue-500/40 text-blue-300" aria-hidden="true">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
          <circle cx="12" cy="12" r="10"></circle>
          <polyline points="12 6 12 12 16 14"></polyline>
        </svg>
      </span>
      <p class="truncate text-ink font-medium">
        <span data-i18n="active_order_prefix"><?= e(__('active_order_prefix')) ?></span>
        <span id="active-order-code" class="font-bold font-mono text-blue-300"></span>
        <span id="active-order-status-desc" class="text-subtle"><?= e(__('status_processing')) ?></span>.
      </p>
    </div>
    <div class="flex items-center gap-2.5 shrink-0 ml-auto">
      <a
        id="active-order-link"
        href="<?= e(url('orders.php')) ?>"
        class="inline-flex items-center min-h-[36px] px-3.5 rounded-full bg-blue-600 hover:bg-blue-700 text-white font-semibold text-xs transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-400"
        data-i18n="track_status"
      >
        <?= e(__('track_status')) ?>
      </a>
      <button
        type="button"
        id="btn-dismiss-active-order"
        class="h-9 w-9 rounded-full hover:bg-white/10 flex items-center justify-center text-subtle hover:text-ink transition-colors cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500"
        title="Tutup notifikasi"
        aria-label="Tutup notifikasi pesanan aktif"
      >
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
          <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
        </svg>
      </button>
    </div>
  </div>

  <!-- State Loading (Skeleton Cards Responsive Grid) -->
  <div id="menu-loading" class="space-y-8" aria-busy="true" aria-label="Memuat menu">
    <div class="space-y-5">
      <div class="space-y-2">
        <div class="h-3.5 w-28 rounded-full skeleton-bar"></div>
        <div class="h-8 w-56 rounded-xl skeleton-bar-soft"></div>
      </div>
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-5 sm:gap-6">
        <?php for ($i = 0; $i < 4; $i++): ?>
        <div class="skeleton-card rounded-[20px] overflow-hidden flex flex-col<?= $i === 3 ? ' hidden xl:flex' : '' ?>">
          <div class="w-full aspect-[4/3] skeleton-img"></div>
          <div class="p-5 space-y-3">
            <div class="h-5 w-3/4 rounded-full skeleton-bar-soft"></div>
            <div class="h-3.5 w-full rounded-full skeleton-bar"></div>
            <div class="h-3.5 w-2/3 rounded-full skeleton-bar"></div>
            <div class="pt-4 mt-2 border-t border-white/5 flex items-center justify-between">
              <div class="h-5 w-24 rounded-full skeleton-bar-soft"></div>
              <div class="h-10 w-10 rounded-full skeleton-bar"></div>
            </div>
          </div>
        </div>
        <?php endfor; ?>
      </div>
    </div>
  </div>

  <!-- State Error -->
  <div id="menu-error" class="hidden py-12 sm:py-16">
    <div class="max-w-md mx-auto rounded-2xl border border-danger-light bg-white px-6 py-10 text-center" role="alert">
      <div class="mx-auto mb-4 flex h-12 w-12 items-center justify-center rounded-full bg-danger-light text-danger" aria-hidden="true">
        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
          <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>
        </svg>
      </div>
      <p class="text-sm font-medium text-ink" id="menu-error-message"><?= e(__('err_load_menu')) ?></p>
      <button
        type="button"
        id="btn-retry-menu"
        class="lp-btn sm mt-5 inline-flex items-center justify-center cursor-pointer"
      >
        Coba Lagi
      </button>
    </div>
  </div>

  <!-- State Kosong -->
  <div id="menu-empty" class="hidden py-12 sm:py-16">
    <div class="max-w-md mx-auto rounded-2xl border border-line bg-white px-6 py-12 text-center">
      <div class="mx-auto w-14 h-14 rounded-full bg-surface border border-line flex items-center justify-center text-subtle mb-4" aria-hidden="true">
        <?= icon('search', 'h-6 w-6') ?>
      </div>
      <h2 class="text-lg font-bold text-ink font-ui tracking-tight">Menu tidak ditemukan</h2>
      <p class="mt-1.5 text-sm text-subtle max-w-xs mx-auto leading-relaxed" id="menu-empty-message">Coba gunakan kata kunci pencarian atau kategori lain.</p>
      <button
        type="button"
        id="btn-reset-filter"
        class="lp-btn sm mt-6 inline-flex items-center justify-center cursor-pointer"
      >
        Tampilkan Semua Menu
      </button>
    </div>
  </div>

  <!-- Kontainer Daftar Menu (Dikelompokkan per Kategori) -->
  <div id="menu-container" class="hidden space-y-12 sm:space-y-14">
    <!-- Diisi dinamis oleh menu.js -->
  </div>
</div>
