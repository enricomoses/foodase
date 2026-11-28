<?php
declare(strict_types=1);

/**
 * View Halaman Pelacakan Pesanan Pelanggan — FooDase.
 * FR-TRK-01, FR-TRK-02, FR-TRK-04, selaras dengan sistem desain Dark Editorial FooDase.
 */
$initialCode = (string) ($code ?? '');
?>

<div id="track-page" class="w-full max-w-[1180px] mx-auto" data-initial-code="<?= e($initialCode) ?>">

  <!-- Breadcrumb -->
  <nav class="flex items-center gap-2 text-xs font-mono text-subtle mb-5 sm:mb-6" aria-label="Breadcrumb">
    <a href="<?= e(url()) ?>" class="hover:text-ink transition-colors" data-i18n="nav_home"><?= e(__('nav_home')) ?></a>
    <span class="opacity-40" aria-hidden="true">/</span>
    <span class="text-ink font-semibold" aria-current="page" data-i18n="track_page_title"><?= e(__('track_page_title')) ?></span>
  </nav>

  <!-- Header Halaman Editorial -->
  <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-6 sm:mb-8">
    <div>
      <p class="lp-k mb-1.5">&mdash; <span data-i18n="track_kicker"><?= e(__('track_kicker')) ?></span></p>
      <h1 class="font-ui text-3xl sm:text-4xl font-bold tracking-tight text-ink" data-i18n="track_page_title">
        <?= e(__('track_page_title')) ?>
      </h1>
      <p class="mt-2 text-sm text-subtle max-w-xl leading-relaxed" data-i18n="track_page_subtitle">
        <?= e(__('track_page_subtitle')) ?>
      </p>
    </div>

    <div class="flex items-center gap-2.5 shrink-0">
      <a
        href="<?= e(url('orders.php')) ?>"
        class="track-pill-btn inline-flex items-center gap-2 min-h-[44px] px-4 rounded-full text-xs font-semibold transition-all"
      >
        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
          <path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/>
          <rect x="9" y="3" width="6" height="4" rx="2"/>
          <line x1="9" y1="12" x2="15" y2="12"/>
          <line x1="9" y1="16" x2="13" y2="16"/>
        </svg>
        <span data-i18n="orders_title"><?= e(__('orders_title')) ?></span>
      </a>
    </div>
  </div>

  <!-- ==================== EMPTY STATE (SAAT BELUM ADA KODE) ==================== -->
  <div id="track-empty-state" class="<?= $initialCode !== '' ? 'hidden' : '' ?> mb-8">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-8 items-start">

      <!-- Kolom Kiri: Ajakan Buka Modal Pencarian -->
      <section class="lg:col-span-7 track-card rounded-2xl p-6 sm:p-8" aria-labelledby="track-empty-heading">
        <div class="flex items-start gap-3.5 mb-5">
          <div class="track-icon-badge shrink-0" aria-hidden="true">
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
            </svg>
          </div>
          <div>
            <h2 id="track-empty-heading" class="font-ui text-lg sm:text-xl font-bold tracking-tight text-ink" data-i18n="track_search_title">
              <?= e(__('track_search_title')) ?>
            </h2>
            <p class="mt-1 text-xs sm:text-sm text-subtle leading-relaxed" data-i18n="track_search_desc">
              <?= e(__('track_search_desc')) ?>
            </p>
          </div>
        </div>

        <button
          type="button"
          id="btn-open-search-empty"
          aria-haspopup="dialog"
          aria-controls="modal-track-search"
          class="lp-btn w-full justify-center h-12 text-sm font-bold cursor-pointer"
        >
          <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
          </svg>
          <span data-i18n="track_search_title"><?= e(__('track_search_title')) ?></span>
          <span class="lp-arrow" aria-hidden="true">&rarr;</span>
        </button>
      </section>

      <!-- Kolom Kanan: Panduan Alur Status -->
      <aside class="lg:col-span-5 track-card rounded-2xl p-5 sm:p-6">
        <h2 class="font-ui text-base font-bold tracking-tight text-ink mb-1" data-i18n="track_guide_title">
          <?= e(__('track_guide_title')) ?>
        </h2>
        <p class="text-xs text-subtle leading-relaxed mb-5" data-i18n="track_guide_desc">
          <?= e(__('track_guide_desc')) ?>
        </p>

        <ol class="space-y-4">
          <li class="flex items-start gap-3">
            <span class="track-guide-num font-mono" aria-hidden="true">01</span>
            <div class="min-w-0">
              <p class="text-sm font-semibold text-ink" data-i18n="track_step_1_title"><?= e(__('track_step_1_title')) ?></p>
              <p class="text-xs text-subtle leading-relaxed mt-0.5" data-i18n="track_step_1_desc"><?= e(__('track_step_1_desc')) ?></p>
            </div>
          </li>
          <li class="flex items-start gap-3">
            <span class="track-guide-num font-mono" aria-hidden="true">02</span>
            <div class="min-w-0">
              <p class="text-sm font-semibold text-ink" data-i18n="track_step_2_title"><?= e(__('track_step_2_title')) ?></p>
              <p class="text-xs text-subtle leading-relaxed mt-0.5" data-i18n="track_step_2_desc"><?= e(__('track_step_2_desc')) ?></p>
            </div>
          </li>
          <li class="flex items-start gap-3">
            <span class="track-guide-num font-mono" aria-hidden="true">03</span>
            <div class="min-w-0">
              <p class="text-sm font-semibold text-ink" data-i18n="track_step_3_title"><?= e(__('track_step_3_title')) ?></p>
              <p class="text-xs text-subtle leading-relaxed mt-0.5" data-i18n="track_step_3_desc"><?= e(__('track_step_3_desc')) ?></p>
            </div>
          </li>
          <li class="flex items-start gap-3">
            <span class="track-guide-num font-mono" aria-hidden="true">04</span>
            <div class="min-w-0">
              <p class="text-sm font-semibold text-ink" data-i18n="track_step_4_title"><?= e(__('track_step_4_title')) ?></p>
              <p class="text-xs text-subtle leading-relaxed mt-0.5" data-i18n="track_step_4_desc"><?= e(__('track_step_4_desc')) ?></p>
            </div>
          </li>
        </ol>
      </aside>

    </div>
  </div><!-- /track-empty-state -->


  <!-- ==================== PANEL HASIL PELACAKAN ==================== -->
  <div id="track-result-section" class="<?= $initialCode === '' ? 'hidden' : '' ?>">

    <!-- Bar Utilitas: Lacak Lain & Segarkan -->
    <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
      <button
        type="button"
        id="btn-toggle-search"
        aria-haspopup="dialog"
        aria-controls="modal-track-search"
        class="track-toolbar-btn inline-flex items-center gap-2 min-h-[40px] px-3.5 rounded-lg text-xs font-medium cursor-pointer"
      >
        <svg class="h-3.5 w-3.5 shrink-0 opacity-75" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
        </svg>
        <span data-i18n="track_other_order"><?= e(__('track_other_order')) ?></span>
      </button>

      <!-- Tombol Segarkan (tampil saat pesanan aktif; polling tetap berjalan di latar belakang) -->
      <div id="poll-indicator" class="hidden items-center">
        <button
          type="button"
          id="btn-manual-refresh"
          title="Segarkan status pesanan"
          aria-label="Segarkan status pesanan"
          class="track-toolbar-btn inline-flex items-center gap-2 min-h-[40px] px-3.5 rounded-lg text-xs font-medium cursor-pointer"
        >
          <svg class="track-refresh-icon h-3.5 w-3.5 shrink-0 opacity-75" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <polyline points="23 4 23 10 17 10"/><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/>
          </svg>
          <span>Segarkan</span>
        </button>
      </div>
    </div>

    <!-- STATE: LOADING SKELETON (2 Kolom Dark Editorial) -->
    <div id="track-loading" class="grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-8 items-start" aria-busy="true" aria-label="Memuat status pesanan">
      <div class="lg:col-span-7 space-y-5">
        <div class="track-card rounded-2xl p-6 space-y-5">
          <div class="flex items-center justify-between gap-4">
            <div class="h-7 w-36 rounded-full track-skeleton-soft"></div>
            <div class="h-7 w-32 rounded-full track-skeleton"></div>
          </div>
          <div class="space-y-2.5">
            <div class="h-8 w-3/4 rounded-xl track-skeleton-soft"></div>
            <div class="h-4 w-2/3 rounded-full track-skeleton"></div>
          </div>
          <div class="h-20 w-full rounded-xl track-skeleton"></div>
          <div class="grid grid-cols-4 gap-2 pt-2">
            <div class="h-2 rounded-full track-skeleton-soft"></div>
            <div class="h-2 rounded-full track-skeleton"></div>
            <div class="h-2 rounded-full track-skeleton"></div>
            <div class="h-2 rounded-full track-skeleton"></div>
          </div>
        </div>
        <div class="track-card rounded-2xl p-6 space-y-4">
          <div class="h-5 w-40 rounded-full track-skeleton-soft"></div>
          <div class="grid grid-cols-2 gap-3">
            <div class="h-16 rounded-xl track-skeleton"></div>
            <div class="h-16 rounded-xl track-skeleton"></div>
            <div class="h-16 rounded-xl track-skeleton"></div>
            <div class="h-16 rounded-xl track-skeleton"></div>
          </div>
        </div>
      </div>
      <div class="lg:col-span-5 track-card rounded-2xl p-6 space-y-4">
        <div class="h-5 w-36 rounded-full track-skeleton-soft"></div>
        <?php for ($i = 0; $i < 3; $i++): ?>
        <div class="flex items-center gap-3">
          <div class="w-12 h-12 rounded-xl track-skeleton shrink-0"></div>
          <div class="flex-1 space-y-2">
            <div class="h-3.5 w-2/3 rounded-full track-skeleton-soft"></div>
            <div class="h-3 w-1/3 rounded-full track-skeleton"></div>
          </div>
          <div class="h-4 w-16 rounded-full track-skeleton-soft"></div>
        </div>
        <?php endfor; ?>
        <div class="h-12 w-full rounded-full track-skeleton-soft mt-4"></div>
      </div>
    </div>

    <!-- STATE: ERROR NOT FOUND -->
    <div id="track-error" class="hidden py-4" role="alert">
      <div class="track-card track-error-card max-w-lg mx-auto rounded-2xl px-6 py-12 sm:px-10 text-center">
        <div class="mx-auto mb-5 flex h-14 w-14 items-center justify-center rounded-full bg-danger-light border border-danger-light text-danger" aria-hidden="true">
          <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>
          </svg>
        </div>
        <h2 class="font-ui text-xl font-bold tracking-tight text-ink mb-2" id="track-error-title">Pesanan tidak ditemukan</h2>
        <p class="text-sm text-subtle max-w-sm mx-auto leading-relaxed mb-7" id="track-error-desc">
          Periksa kembali kode pesanan Anda atau pastikan nama pemesan sesuai dengan data saat pemesanan.
        </p>
        <button
          type="button"
          id="btn-retry-search"
          aria-haspopup="dialog"
          aria-controls="modal-track-search"
          class="lp-btn inline-flex items-center justify-center cursor-pointer"
        >
          <span data-i18n="track_retry_btn"><?= e(__('track_retry_btn')) ?></span>
        </button>
      </div>
    </div>

    <!-- STATE: KONTEN DETAIL PELACAKAN (2 Kolom Editorial) -->
    <div id="track-content" class="hidden grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-8 items-start">

      <!-- ==================== KOLOM KIRI: STATUS & INFO (7) ==================== -->
      <div class="lg:col-span-7 space-y-5 min-w-0">

        <!-- ── Kartu Hero Status Utama ── -->
        <section class="track-card rounded-2xl p-5 sm:p-7" aria-label="Status pesanan saat ini">
          <!-- Bar Atas: Badge Status -->
          <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
            <div id="track-status-badge-container">
              <!-- Diisi JS -->
            </div>
            <span class="font-mono text-[11px] uppercase tracking-widest text-subtle" data-i18n="order_code">
              <?= e(__('order_code')) ?>
            </span>
          </div>

          <!-- Judul & Subtitle Dinamis -->
          <h2 id="track-main-title" class="font-ui text-2xl sm:text-3xl font-bold tracking-tight text-ink mb-1.5">
            <!-- Diisi JS -->
          </h2>
          <p id="track-subtitle" class="text-sm text-subtle leading-relaxed mb-6">
            <!-- Diisi JS -->
          </p>

          <!-- Tiket Kode Pesanan + Salin -->
          <div class="track-code-box rounded-2xl p-4 sm:p-5 flex flex-wrap items-center justify-between gap-4 mb-6">
            <div class="min-w-0">
              <p class="text-[11px] font-mono font-semibold text-subtle tracking-widest uppercase mb-1" data-i18n="order_code">
                <?= e(__('order_code')) ?>
              </p>
              <p id="track-order-code" class="font-mono text-2xl sm:text-3xl font-bold tracking-wider text-[#93C5FD] tabular-nums">
                —
              </p>
            </div>
            <button
              type="button"
              id="btn-track-copy-code"
              class="track-copy-btn inline-flex items-center gap-1.5 min-h-[40px] px-4 rounded-full text-xs font-semibold transition-all cursor-pointer shrink-0"
            >
              <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <rect x="9" y="9" width="13" height="13" rx="2" ry="2"/>
                <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/>
              </svg>
              <span id="track-copy-label" data-i18n="checkout_copy_code"><?= e(__('checkout_copy_code')) ?></span>
            </button>
          </div>

          <!-- ── Progress Bar 4 Segmen + Label Tahapan (FR-TRK-01) ── -->
          <div id="track-progress-wrapper" class="space-y-3">
            <div class="grid grid-cols-4 gap-2" id="progress-bars">
              <div id="p-bar-1" class="track-prog-bar"></div>
              <div id="p-bar-2" class="track-prog-bar"></div>
              <div id="p-bar-3" class="track-prog-bar"></div>
              <div id="p-bar-4" class="track-prog-bar"></div>
            </div>

            <div class="grid grid-cols-4 gap-2 text-center text-[11px] sm:text-xs font-medium text-subtle">
              <span id="p-label-1" class="truncate" data-i18n="history_step_pay"><?= e(__('history_step_pay')) ?></span>
              <span id="p-label-2" class="truncate" data-i18n="history_step_process"><?= e(__('history_step_process')) ?></span>
              <span id="p-label-3" class="truncate" data-i18n="history_step_ready"><?= e(__('history_step_ready')) ?></span>
              <span id="p-label-4" class="truncate" data-i18n="history_step_done"><?= e(__('history_step_done')) ?></span>
            </div>
          </div>

          <!-- Banner Khusus untuk Dibatalkan -->
          <div id="track-cancelled-banner" class="hidden mt-4 rounded-xl border border-danger-light bg-danger-light/40 p-4" role="alert">
            <div class="flex items-start gap-3">
              <svg class="h-5 w-5 text-danger shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/>
              </svg>
              <div>
                <p class="text-xs sm:text-sm font-bold text-danger">Pesanan ini telah dibatalkan</p>
                <p id="track-cancel-reason" class="text-xs text-danger/90 mt-0.5 leading-relaxed">
                  Alasan: Tidak ada keterangan
                </p>
              </div>
            </div>
          </div>
        </section>

        <!-- ── Kartu Informasi Pesanan ── -->
        <section class="track-card rounded-2xl p-5 sm:p-6 space-y-4" aria-labelledby="track-info-heading">
          <h3 id="track-info-heading" class="font-ui text-base font-bold tracking-tight text-ink" data-i18n="track_info_title">
            <?= e(__('track_info_title')) ?>
          </h3>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div class="track-meta-tile rounded-xl p-3.5">
              <p class="text-[11px] font-mono uppercase tracking-wider text-subtle" data-i18n="customer_name"><?= e(__('customer_name')) ?></p>
              <p id="track-customer-name" class="font-semibold text-ink text-sm mt-1 truncate">—</p>
            </div>
            <div class="track-meta-tile rounded-xl p-3.5">
              <p class="text-[11px] font-mono uppercase tracking-wider text-subtle" data-i18n="order_type"><?= e(__('order_type')) ?></p>
              <p id="track-order-type" class="font-semibold text-ink text-sm mt-1 truncate">—</p>
            </div>
            <div class="track-meta-tile rounded-xl p-3.5">
              <p class="text-[11px] font-mono uppercase tracking-wider text-subtle" data-i18n="track_order_time"><?= e(__('track_order_time')) ?></p>
              <p id="track-created-at" class="font-mono font-medium text-ink text-xs sm:text-sm mt-1 tabular-nums">—</p>
            </div>
            <div class="track-meta-tile rounded-xl p-3.5">
              <p class="text-[11px] font-mono uppercase tracking-wider text-subtle" data-i18n="track_payment_status"><?= e(__('track_payment_status')) ?></p>
              <div id="track-pay-badge" class="mt-1.5">—</div>
            </div>
          </div>

          <!-- Catatan Pemesan -->
          <div id="track-notes-container" class="hidden track-notes-box rounded-xl p-3.5 flex items-start gap-2.5">
            <svg class="h-4 w-4 text-subtle shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
              <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
              <polyline points="14 2 14 8 20 8"/>
              <line x1="16" y1="13" x2="8" y2="13"/>
              <line x1="16" y1="17" x2="8" y2="17"/>
            </svg>
            <div class="min-w-0">
              <p class="text-[11px] font-mono uppercase tracking-wider text-subtle" data-i18n="notes_label"><?= e(__('notes_label')) ?></p>
              <p id="track-notes" class="text-xs sm:text-sm text-ink mt-0.5 leading-relaxed"></p>
            </div>
          </div>
        </section>

      </div>

      <!-- ==================== KOLOM KANAN: RINCIAN MENU STICKY (5) ==================== -->
      <aside class="lg:col-span-5 lg:sticky lg:top-24 min-w-0">
        <div class="track-card rounded-2xl p-5 sm:p-6">
          <div class="flex items-center justify-between gap-3 pb-4 border-b border-white/10">
            <h3 class="font-ui text-base sm:text-lg font-bold tracking-tight text-ink" data-i18n="track_items_title">
              <?= e(__('track_items_title')) ?>
            </h3>
            <span id="track-item-count-badge" class="track-count-pill font-mono text-[11px] font-semibold tabular-nums">0 item</span>
          </div>

          <div id="track-items-list" class="track-items-scroll py-2 divide-y divide-white/5">
            <!-- Diisi JS -->
          </div>

          <div class="border-t border-white/10 mt-3 pt-4 flex items-baseline justify-between">
            <span class="text-sm font-semibold text-ink" data-i18n="cart_total"><?= e(__('cart_total')) ?></span>
            <span id="track-total-amount" class="font-mono text-2xl font-bold text-ink tabular-nums tracking-tight">Rp 0</span>
          </div>

          <!-- Tombol Aksi -->
          <div class="mt-6 space-y-3">
            <a
              href="<?= e(url('menu')) ?>"
              class="lp-btn w-full justify-center h-12 text-sm font-semibold"
            >
              <span data-i18n="track_btn_order_again"><?= e(__('track_btn_order_again')) ?></span>
              <span class="lp-arrow" aria-hidden="true">&rarr;</span>
            </a>
            <a
              href="<?= e(url('orders.php')) ?>"
              class="lp-btn ghost w-full justify-center h-11 text-xs sm:text-sm font-medium"
              data-i18n="track_btn_history"
            >
              <?= e(__('track_btn_history')) ?>
            </a>
          </div>
        </div>
      </aside>

    </div><!-- /track-content -->

  </div><!-- /track-result-section -->

  <!-- ==================== MODAL CARI KODE PESANAN ==================== -->
  <div
    id="modal-track-search"
    class="track-search-modal fixed inset-0 z-50 hidden overflow-y-auto"
    role="dialog"
    aria-modal="true"
    aria-labelledby="modal-track-search-title"
    aria-describedby="modal-track-search-desc"
  >
    <!-- Backdrop gelap -->
    <div
      class="track-search-backdrop fixed inset-0 bg-black/75 backdrop-blur-sm"
      data-modal-dismiss
      aria-hidden="true"
    ></div>

    <!-- Container dialog: bottom sheet di mobile, modal tengah di sm+ -->
    <div class="flex min-h-full items-end sm:items-center justify-center p-0 sm:p-4">
      <div class="track-search-panel track-card relative w-full sm:max-w-lg rounded-t-2xl sm:rounded-2xl p-5 sm:p-7 max-h-[92vh] overflow-y-auto">
        <!-- Drag indicator (mobile bottom sheet) -->
        <div class="w-10 h-1 bg-white/15 rounded-full mx-auto mb-4 sm:hidden" aria-hidden="true"></div>

        <!-- Header Modal -->
        <div class="flex items-start justify-between gap-3 mb-6">
          <div class="flex items-start gap-3.5 min-w-0">
            <div class="track-icon-badge shrink-0" aria-hidden="true">
              <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
              </svg>
            </div>
            <div class="min-w-0">
              <h2 id="modal-track-search-title" class="font-ui text-lg sm:text-xl font-bold tracking-tight text-ink" data-i18n="track_search_title">
                <?= e(__('track_search_title')) ?>
              </h2>
              <p id="modal-track-search-desc" class="mt-1 text-xs sm:text-sm text-subtle leading-relaxed" data-i18n="track_search_desc">
                <?= e(__('track_search_desc')) ?>
              </p>
            </div>
          </div>

          <button
            type="button"
            id="btn-close-search-modal"
            data-modal-dismiss
            aria-label="Tutup dialog pencarian"
            class="track-modal-close -mt-1 -mr-1 inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-full text-subtle transition-colors cursor-pointer"
          >
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
            </svg>
          </button>
        </div>

        <!-- Form Pencarian -->
        <form id="form-track-search" class="space-y-4">
          <!-- Kode Pesanan -->
          <div>
            <label for="input-search-code" class="block text-xs font-medium text-subtle mb-2">
              <span data-i18n="order_code"><?= e(__('order_code')) ?></span> <span class="text-danger">*</span>
            </label>
            <div class="relative">
              <span class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-subtle" aria-hidden="true">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                  <line x1="4" y1="9" x2="20" y2="9"/>
                  <line x1="4" y1="15" x2="20" y2="15"/>
                  <line x1="10" y1="3" x2="8" y2="21"/>
                  <line x1="16" y1="3" x2="14" y2="21"/>
                </svg>
              </span>
              <input
                type="text"
                id="input-search-code"
                name="code"
                placeholder="<?= e(__('history_quick_track_code_ph')) ?>"
                data-i18n-placeholder="history_quick_track_code_ph"
                autocomplete="off"
                class="track-input h-12 w-full rounded-xl pl-10 pr-4 text-sm font-mono uppercase tracking-wide transition-all focus:outline-none"
                value="<?= e($initialCode) ?>"
                required
              >
            </div>
          </div>

          <!-- Nama Pelanggan (opsional) -->
          <div>
            <label for="input-search-name" class="block text-xs font-medium text-subtle mb-2">
              <span data-i18n="customer_name"><?= e(__('customer_name')) ?></span>
              <span class="ml-1 font-normal opacity-75">(<span data-i18n="optional"><?= e(__('optional')) ?></span>)</span>
            </label>
            <div class="relative">
              <span class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-subtle" aria-hidden="true">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                  <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                  <circle cx="12" cy="7" r="4"/>
                </svg>
              </span>
              <input
                type="text"
                id="input-search-name"
                name="name"
                placeholder="<?= e(__('name_placeholder')) ?>"
                data-i18n-placeholder="name_placeholder"
                autocomplete="name"
                class="track-input h-12 w-full rounded-xl pl-10 pr-4 text-sm transition-all focus:outline-none"
              >
            </div>
          </div>

          <!-- Pesan Error Validasi -->
          <div id="search-error-msg" class="hidden flex items-center gap-2 rounded-xl border border-danger-light bg-danger-light/40 px-3.5 py-2.5 text-xs text-danger" role="alert"></div>

          <button
            type="submit"
            id="btn-search-submit"
            class="lp-btn w-full justify-center h-12 text-sm font-bold cursor-pointer mt-1"
          >
            <span data-i18n="track_search_btn"><?= e(__('track_search_btn')) ?></span>
            <span class="lp-arrow" aria-hidden="true">&rarr;</span>
          </button>
        </form>
      </div>
    </div>
  </div><!-- /modal-track-search -->

</div><!-- /track-page -->
