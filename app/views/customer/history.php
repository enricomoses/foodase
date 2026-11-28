<?php
declare(strict_types=1);

/**
 * View Halaman Status & Riwayat Pesanan Pelanggan (Session) — FooDase.
 * FR-TRK-03, selaras dengan sistem desain Dark Editorial FooDase.
 */
?>

<div id="history-page" class="w-full max-w-[1180px] mx-auto">

  <!-- Breadcrumb -->
  <nav class="flex items-center gap-2 text-xs font-mono text-subtle mb-5 sm:mb-6" aria-label="Breadcrumb">
    <a href="<?= e(url()) ?>" class="hover:text-ink transition-colors" data-i18n="nav_home"><?= e(__('nav_home')) ?></a>
    <span class="opacity-40" aria-hidden="true">/</span>
    <span class="text-ink font-semibold" aria-current="page" data-i18n="orders_title"><?= e(__('orders_title')) ?></span>
  </nav>

  <!-- Header Halaman Editorial -->
  <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-6 sm:mb-8">
    <div>
      <p class="lp-k mb-1.5">&mdash; <span data-i18n="history_kicker"><?= e(__('history_kicker')) ?></span></p>
      <div class="flex items-center gap-3 flex-wrap">
        <h1 class="font-ui text-3xl sm:text-4xl font-bold tracking-tight text-ink" data-i18n="orders_title">
          <?= e(__('orders_title')) ?>
        </h1>
        <span id="history-count-pill" class="orders-count-pill hidden font-mono text-xs font-semibold tabular-nums">
          0 <?= e(__('history_count_unit')) ?>
        </span>
      </div>
      <p class="mt-2 text-sm text-subtle max-w-xl leading-relaxed" data-i18n="history_subtitle">
        <?= e(__('history_subtitle')) ?>
      </p>
    </div>

    <!-- Aksi Header: Segarkan -->
    <div class="flex items-center gap-2.5 shrink-0">
      <button
        type="button"
        id="btn-history-refresh"
        class="orders-refresh-btn inline-flex items-center gap-2 min-h-[44px] px-4 rounded-full text-xs font-semibold transition-all cursor-pointer"
        aria-label="<?= e(__('history_refresh')) ?>"
      >
        <svg id="history-refresh-icon" class="h-3.5 w-3.5 transition-transform" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
          <polyline points="23 4 23 10 17 10"/>
          <path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/>
        </svg>
        <span data-i18n="history_refresh"><?= e(__('history_refresh')) ?></span>
      </button>
    </div>
  </div>

  <!-- Grid 2 Kolom Editorial: Kiri Daftar Pesanan, Kanan Panel Lacak Cepat -->
  <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-8 items-start">

    <!-- ==================== KOLOM UTAMA (8 KOLOM) ==================== -->
    <section class="lg:col-span-8 min-w-0" aria-label="<?= e(__('orders_title')) ?>">

      <!-- STATE: LOADING (Skeleton Dark Editorial) -->
      <div id="history-loading" class="space-y-4" aria-busy="true" aria-label="Memuat riwayat pesanan">
        <div class="flex items-center gap-2 pb-1 overflow-hidden">
          <div class="h-10 w-24 rounded-full skeleton-bar-soft"></div>
          <div class="h-10 w-20 rounded-full skeleton-bar"></div>
          <div class="h-10 w-24 rounded-full skeleton-bar"></div>
        </div>
        <?php for ($i = 0; $i < 2; $i++): ?>
        <div class="orders-skeleton-card rounded-2xl p-5 sm:p-6 space-y-5">
          <div class="flex items-start justify-between gap-4">
            <div class="space-y-2.5 flex-1">
              <div class="h-5 w-40 rounded-lg skeleton-bar-soft"></div>
              <div class="h-3.5 w-56 rounded-full skeleton-bar"></div>
            </div>
            <div class="h-7 w-32 rounded-full skeleton-bar-soft shrink-0"></div>
          </div>
          <div class="space-y-3 pt-4 border-t border-white/5">
            <div class="flex items-center gap-3">
              <div class="h-11 w-11 rounded-xl skeleton-bar shrink-0"></div>
              <div class="flex-1 space-y-2">
                <div class="h-3.5 w-44 rounded-full skeleton-bar-soft"></div>
                <div class="h-3 w-20 rounded-full skeleton-bar"></div>
              </div>
              <div class="h-4 w-20 rounded-full skeleton-bar"></div>
            </div>
            <div class="flex items-center gap-3">
              <div class="h-11 w-11 rounded-xl skeleton-bar shrink-0"></div>
              <div class="flex-1 space-y-2">
                <div class="h-3.5 w-36 rounded-full skeleton-bar-soft"></div>
                <div class="h-3 w-16 rounded-full skeleton-bar"></div>
              </div>
              <div class="h-4 w-16 rounded-full skeleton-bar"></div>
            </div>
          </div>
          <div class="flex items-center justify-between pt-4 border-t border-white/5">
            <div class="space-y-2">
              <div class="h-3 w-20 rounded-full skeleton-bar"></div>
              <div class="h-5 w-28 rounded-lg skeleton-bar-soft"></div>
            </div>
            <div class="h-11 w-36 rounded-full skeleton-bar-soft"></div>
          </div>
        </div>
        <?php endfor; ?>
      </div>

      <!-- STATE: ERROR -->
      <div id="history-error" class="hidden" role="alert">
        <div class="orders-state-card orders-state-error rounded-2xl px-6 py-12 sm:px-10 text-center">
          <div class="mx-auto mb-5 flex h-14 w-14 items-center justify-center rounded-full bg-danger-light border border-danger-light text-danger" aria-hidden="true">
            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <circle cx="12" cy="12" r="10"/>
              <line x1="12" y1="8" x2="12" y2="12"/>
              <line x1="12" y1="16" x2="12.01" y2="16"/>
            </svg>
          </div>
          <h2 class="font-ui text-lg font-bold tracking-tight text-ink" data-i18n="history_err_load">
            <?= e(__('history_err_load')) ?>
          </h2>
          <p id="history-error-text" class="mt-1.5 text-sm text-subtle max-w-sm mx-auto leading-relaxed"></p>
          <div class="mt-6">
            <button
              type="button"
              id="btn-history-retry"
              class="lp-btn sm inline-flex items-center justify-center cursor-pointer"
            >
              <span data-i18n="history_btn_retry"><?= e(__('history_btn_retry')) ?></span>
            </button>
          </div>
        </div>
      </div>

      <!-- STATE: KOSONG (Belum ada pesanan di perangkat ini) -->
      <div id="history-empty" class="hidden">
        <div class="orders-state-card rounded-2xl px-6 py-12 sm:px-10 sm:py-16 text-center">
          <div class="mx-auto mb-6 flex h-16 w-16 items-center justify-center rounded-full orders-state-icon text-subtle" aria-hidden="true">
            <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.65">
              <path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/>
              <rect x="9" y="3" width="6" height="4" rx="2"/>
              <line x1="9" y1="12" x2="15" y2="12"/>
              <line x1="9" y1="16" x2="13" y2="16"/>
            </svg>
          </div>
          <h2 class="font-ui text-2xl sm:text-3xl font-bold tracking-tight text-ink" data-i18n="history_empty_title">
            <?= e(__('history_empty_title')) ?>
          </h2>
          <p class="mt-2.5 text-sm text-subtle max-w-md mx-auto leading-relaxed" data-i18n="history_empty_desc">
            <?= e(__('history_empty_desc')) ?>
          </p>
          <div class="mt-7 flex flex-col sm:flex-row items-center justify-center gap-3">
            <a
              href="<?= e(url('menu')) ?>"
              class="lp-btn w-full sm:w-auto justify-center"
            >
              <span data-i18n="history_btn_start"><?= e(__('history_btn_start')) ?></span>
              <span class="lp-arrow" aria-hidden="true">&rarr;</span>
            </a>
            <a
              href="<?= e(url('track.php')) ?>"
              class="lp-btn ghost w-full sm:w-auto justify-center"
            >
              <span data-i18n="history_btn_track"><?= e(__('history_btn_track')) ?></span>
            </a>
          </div>
        </div>
      </div>

      <!-- STATE: KONTEN DAFTAR PESANAN -->
      <div id="history-content" class="hidden space-y-5">

        <!-- Filter Status Tabs -->
        <div
          id="history-filters"
          class="flex items-center gap-2 overflow-x-auto no-scrollbar"
          role="tablist"
          aria-label="Filter status pesanan"
        >
          <button
            type="button"
            class="orders-filter-chip is-active"
            data-filter="all"
            role="tab"
            aria-selected="true"
          >
            <span data-i18n="history_filter_all"><?= e(__('history_filter_all')) ?></span>
            <span class="orders-filter-count font-mono" data-count-for="all">0</span>
          </button>
          <button
            type="button"
            class="orders-filter-chip"
            data-filter="active"
            role="tab"
            aria-selected="false"
          >
            <span data-i18n="history_filter_active"><?= e(__('history_filter_active')) ?></span>
            <span class="orders-filter-count font-mono" data-count-for="active">0</span>
          </button>
          <button
            type="button"
            class="orders-filter-chip"
            data-filter="completed"
            role="tab"
            aria-selected="false"
          >
            <span data-i18n="history_filter_completed"><?= e(__('history_filter_completed')) ?></span>
            <span class="orders-filter-count font-mono" data-count-for="completed">0</span>
          </button>
          <button
            type="button"
            class="orders-filter-chip"
            data-filter="cancelled"
            role="tab"
            aria-selected="false"
          >
            <span data-i18n="history_filter_cancelled"><?= e(__('history_filter_cancelled')) ?></span>
            <span class="orders-filter-count font-mono" data-count-for="cancelled">0</span>
          </button>
        </div>

        <!-- State Kosong untuk Filter Aktif -->
        <div id="history-filter-empty" class="hidden">
          <div class="orders-state-card rounded-2xl px-6 py-12 text-center">
            <div class="mx-auto mb-4 flex h-12 w-12 items-center justify-center rounded-full orders-state-icon text-subtle" aria-hidden="true">
              <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
              </svg>
            </div>
            <h3 class="font-ui text-base font-bold tracking-tight text-ink" data-i18n="history_filter_empty_title">
              <?= e(__('history_filter_empty_title')) ?>
            </h3>
            <p class="mt-1.5 text-xs sm:text-sm text-subtle max-w-xs mx-auto leading-relaxed" data-i18n="history_filter_empty_desc">
              <?= e(__('history_filter_empty_desc')) ?>
            </p>
            <button
              type="button"
              id="btn-history-filter-reset"
              class="lp-btn ghost sm mt-5 inline-flex items-center justify-center cursor-pointer"
            >
              <span data-i18n="history_filter_reset"><?= e(__('history_filter_reset')) ?></span>
            </button>
          </div>
        </div>

        <!-- Daftar Kartu Pesanan -->
        <div id="history-list" class="space-y-4" aria-live="polite">
          <!-- Diisi dinamis oleh history.js -->
        </div>

      </div><!-- /history-content -->

    </section>

    <!-- ==================== PANEL KANAN: LACAK CEPAT (4 KOLOM) ==================== -->
    <aside class="lg:col-span-4 lg:sticky lg:top-24 space-y-4" aria-label="<?= e(__('history_quick_track_title')) ?>">
      <div class="orders-aside-card rounded-2xl p-5 sm:p-6">
        <div class="flex items-center gap-2.5 mb-2">
          <span class="orders-aside-icon flex h-9 w-9 shrink-0 items-center justify-center rounded-xl" aria-hidden="true">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <circle cx="11" cy="11" r="8"/>
              <line x1="21" y1="21" x2="16.65" y2="16.65"/>
            </svg>
          </span>
          <h2 class="font-ui text-base font-bold tracking-tight text-ink" data-i18n="history_quick_track_title">
            <?= e(__('history_quick_track_title')) ?>
          </h2>
        </div>

        <p class="text-xs sm:text-[13px] text-subtle leading-relaxed mb-5" data-i18n="history_quick_track_desc">
          <?= e(__('history_quick_track_desc')) ?>
        </p>

        <form id="form-quick-track" class="space-y-3.5" novalidate>
          <div>
            <label for="quick-track-code" class="block text-xs font-medium text-subtle mb-1.5">
              <span data-i18n="order_code"><?= e(__('order_code')) ?></span>
              <span class="text-danger" aria-hidden="true">*</span>
            </label>
            <input
              type="text"
              id="quick-track-code"
              name="code"
              autocomplete="off"
              placeholder="<?= e(__('history_quick_track_code_ph')) ?>"
              data-i18n-placeholder="history_quick_track_code_ph"
              class="orders-input min-h-[44px] w-full rounded-xl px-3.5 text-sm font-mono uppercase tracking-wide focus:outline-none transition-all"
              required
            >
          </div>

          <div>
            <label for="quick-track-name" class="block text-xs font-medium text-subtle mb-1.5">
              <span data-i18n="customer_name"><?= e(__('customer_name')) ?></span>
              <span class="text-subtle/70 font-normal">(<span data-i18n="optional"><?= e(__('optional')) ?></span>)</span>
            </label>
            <input
              type="text"
              id="quick-track-name"
              name="name"
              autocomplete="name"
              placeholder="<?= e(__('name_placeholder')) ?>"
              data-i18n-placeholder="name_placeholder"
              class="orders-input min-h-[44px] w-full rounded-xl px-3.5 text-sm focus:outline-none transition-all"
            >
          </div>

          <p id="quick-track-error" class="hidden text-xs text-danger leading-relaxed" role="alert"></p>

          <button
            type="submit"
            class="lp-btn w-full justify-center min-h-[44px] text-sm font-semibold cursor-pointer mt-1"
          >
            <span data-i18n="history_quick_track_btn"><?= e(__('history_quick_track_btn')) ?></span>
            <span class="lp-arrow" aria-hidden="true">&rarr;</span>
          </button>
        </form>

        <div class="mt-5 pt-4 border-t border-white/10 flex items-start gap-2.5 text-xs text-subtle leading-relaxed">
          <svg class="h-4 w-4 shrink-0 mt-0.5 text-subtle/80" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
            <circle cx="12" cy="12" r="10"/>
            <line x1="12" y1="16" x2="12" y2="12"/>
            <line x1="12" y1="8" x2="12.01" y2="8"/>
          </svg>
          <span data-i18n="history_device_note"><?= e(__('history_device_note')) ?></span>
        </div>
      </div>
    </aside>

  </div><!-- /grid -->

</div><!-- /history-page -->
