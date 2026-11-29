<?php
declare(strict_types=1);

/**
 * View Halaman Keranjang Belanja Pelanggan — FooDase.
 * FR-CART-01..04, selaras dengan tema & tipografi homepage.
 */
?>
<div id="cart-page" class="w-full max-w-[1180px] mx-auto">

  <!-- Breadcrumb -->
  <nav class="flex items-center gap-2 text-xs font-mono text-subtle mb-5 sm:mb-6" aria-label="Breadcrumb">
    <a href="<?= e(url()) ?>" class="hover:text-ink transition-colors" data-i18n="nav_home"><?= e(__('nav_home')) ?></a>
    <span class="opacity-40" aria-hidden="true">/</span>
    <span class="text-ink font-semibold" aria-current="page" data-i18n="nav_cart"><?= e(__('nav_cart')) ?></span>
  </nav>

  <!-- ==================== STATE: LOADING ==================== -->
  <div id="cart-loading" class="space-y-6" aria-busy="true" aria-label="Memuat keranjang">
    <div class="space-y-2">
      <div class="h-3 w-28 rounded-full bg-surface animate-pulse"></div>
      <div class="h-9 w-56 rounded-xl bg-surface animate-pulse"></div>
    </div>
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-8 items-start">
      <div class="lg:col-span-8 space-y-3.5">
        <?php for ($i = 0; $i < 3; $i++): ?>
        <div class="flex items-center gap-4 p-4 sm:p-5 rounded-2xl border border-line bg-white animate-pulse">
          <div class="w-20 h-20 rounded-xl bg-surface shrink-0"></div>
          <div class="flex-1 space-y-2.5">
            <div class="h-4 w-2/3 rounded-full bg-surface"></div>
            <div class="h-3 w-1/3 rounded-full bg-surface"></div>
            <div class="h-4 w-1/4 rounded-full bg-surface"></div>
          </div>
          <div class="w-28 h-10 rounded-full bg-surface shrink-0"></div>
        </div>
        <?php endfor; ?>
      </div>
      <div class="lg:col-span-4 rounded-2xl border border-line bg-white p-6 space-y-4 animate-pulse">
        <div class="h-5 w-40 rounded-full bg-surface"></div>
        <div class="h-4 w-full rounded-full bg-surface"></div>
        <div class="h-4 w-full rounded-full bg-surface"></div>
        <div class="h-12 w-full rounded-full bg-surface mt-4"></div>
      </div>
    </div>
  </div>

  <!-- ==================== STATE: KOSONG ==================== -->
  <div id="cart-empty" class="hidden py-8 sm:py-14">
    <div class="cart-empty-card max-w-lg mx-auto rounded-2xl border border-line bg-white px-6 py-12 sm:px-10 sm:py-16 text-center">
      <div class="mx-auto mb-6 flex h-16 w-16 items-center justify-center rounded-full bg-surface border border-line text-subtle" aria-hidden="true">
        <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
          <circle cx="9" cy="21" r="1"></circle>
          <circle cx="20" cy="21" r="1"></circle>
          <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path>
        </svg>
      </div>

      <p class="lp-k justify-center mb-2">&mdash; <span data-i18n="nav_cart"><?= e(__('nav_cart')) ?></span></p>
      <h1 class="font-ui text-2xl sm:text-3xl font-bold tracking-tight text-ink" data-i18n="cart_empty_title">
        <?= e(__('cart_empty_title')) ?>
      </h1>
      <p class="mt-2.5 text-sm text-subtle max-w-sm mx-auto leading-relaxed" data-i18n="cart_empty_desc">
        <?= e(__('cart_empty_desc')) ?>
      </p>

      <div class="mt-7">
        <a
          href="<?= e(url('menu')) ?>"
          class="lp-btn lg inline-flex items-center justify-center"
        >
          <span data-i18n="cart_btn_explore"><?= e(__('cart_btn_explore')) ?></span>
          <span class="lp-arrow" aria-hidden="true">&rarr;</span>
        </a>
      </div>
    </div>
  </div>

  <!-- ==================== KONTEN UTAMA ==================== -->
  <div id="cart-content" class="hidden">

    <!-- Header Halaman -->
    <div class="flex flex-wrap items-end justify-between gap-4 mb-6 sm:mb-8">
      <div>
        <p class="lp-k mb-1.5">&mdash; <span data-i18n="cart_summary_title"><?= e(__('cart_summary_title')) ?></span></p>
        <div class="flex items-center gap-3 flex-wrap">
          <h1 class="font-ui text-3xl sm:text-4xl font-bold tracking-tight text-ink" data-i18n="cart_title">
            <?= e(__('cart_title')) ?>
          </h1>
          <span id="cart-item-count-badge" class="cart-count-pill font-mono text-xs font-semibold">0 item</span>
        </div>
      </div>

      <button
        type="button"
        id="btn-clear-cart"
        class="cart-clear-btn inline-flex items-center gap-2 min-h-[44px] px-4 rounded-full border border-line text-xs font-semibold text-danger transition-colors cursor-pointer"
      >
        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
          <polyline points="3 6 5 6 21 6"/>
          <path d="M19 6l-1 14H6L5 6"/>
          <path d="M10 11v6"/>
          <path d="M14 11v6"/>
          <path d="M9 6V4h6v2"/>
        </svg>
        <span data-i18n="cart_btn_clear"><?= e(__('cart_btn_clear')) ?></span>
      </button>
    </div>

    <!-- Banner item tidak tersedia (tersembunyi secara default) -->
    <div id="cart-unavailable-banner" class="hidden mb-5 flex items-start gap-3 rounded-2xl border border-danger-light bg-danger-light/40 px-4 py-3.5" role="alert">
      <svg class="h-4 w-4 text-danger shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
        <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>
      </svg>
      <p class="text-xs sm:text-sm text-danger leading-relaxed">
        Beberapa item sudah tidak tersedia dan ditandai. Hapus item tersebut untuk melanjutkan checkout.
      </p>
    </div>

    <!-- Grid 2 Kolom Editorial: Kiri Daftar Item, Kanan Ringkasan Sticky -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-8 items-start">

      <!-- Daftar Item Keranjang -->
      <div id="cart-items" class="lg:col-span-8 space-y-3.5">
        <!-- Diisi oleh cart.js -->
      </div>

      <!-- Ringkasan & Tombol Checkout -->
      <aside id="cart-summary" class="lg:col-span-4 lg:sticky lg:top-24">
        <div class="cart-summary-card rounded-2xl border border-line bg-white p-5 sm:p-6">
          <div class="flex items-center justify-between pb-4 border-b border-line">
            <h2 class="font-ui text-base font-bold tracking-tight text-ink" data-i18n="cart_summary_title">
              <?= e(__('cart_summary_title')) ?>
            </h2>
            <span id="cart-summary-qty" class="font-mono text-xs text-subtle tabular-nums">0 item</span>
          </div>

          <div class="space-y-3 py-4 border-b border-line">
            <div class="flex items-center justify-between text-sm">
              <span class="text-subtle" data-i18n="cart_subtotal"><?= e(__('cart_subtotal')) ?></span>
              <span id="cart-subtotal" class="font-mono font-semibold text-ink tabular-nums">Rp 0</span>
            </div>
            <div class="flex items-center justify-between text-sm">
              <span class="text-subtle" data-i18n="cart_service_fee"><?= e(__('cart_service_fee')) ?></span>
              <span id="cart-service-fee" class="font-mono font-semibold text-ink tabular-nums">Rp 0</span>
            </div>
            <div class="flex items-center justify-between text-sm">
              <span class="text-subtle" data-i18n="cart_tax"><?= e(__('cart_tax')) ?></span>
              <span id="cart-tax" class="font-mono font-semibold text-ink tabular-nums">Rp 0</span>
            </div>
          </div>

          <div class="flex items-baseline justify-between pt-4 pb-6">
            <span class="text-sm font-semibold text-ink" data-i18n="cart_total"><?= e(__('cart_total')) ?></span>
            <span id="cart-total" class="font-mono text-xl font-bold text-ink tabular-nums tracking-tight">Rp 0</span>
          </div>

          <!-- Tombol Aksi -->
          <div class="space-y-3">
            <a
              href="<?= e(url('checkout.php')) ?>"
              id="btn-checkout"
              class="lp-btn w-full justify-center h-12 text-sm font-semibold"
            >
              <span data-i18n="cart_btn_checkout"><?= e(__('cart_btn_checkout')) ?></span>
              <span class="lp-arrow" aria-hidden="true">&rarr;</span>
            </a>

            <a
              href="<?= e(url('menu')) ?>"
              class="lp-btn ghost w-full justify-center h-11 text-sm font-medium"
              data-i18n="checkout_back"
            >
              <?= e(__('checkout_back')) ?>
            </a>
          </div>
        </div>
      </aside>

    </div>

  </div><!-- /cart-content -->

</div>

<!-- Modal Konfirmasi Kosongkan (Bottom Sheet di Mobile) -->
<div id="modal-clear-confirm" class="fixed inset-0 z-50 hidden overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="modal-clear-title">
  <div class="fixed inset-0 bg-black/70 backdrop-blur-sm transition-opacity" data-modal-dismiss></div>
  <div class="flex min-h-full items-end sm:items-center justify-center p-0 sm:p-4">
    <div class="relative w-full sm:max-w-sm rounded-t-2xl sm:rounded-2xl bg-white border border-line shadow-xl p-6">
      <div class="w-10 h-1 bg-line rounded-full mx-auto mb-5 sm:hidden" aria-hidden="true"></div>
      <h3 id="modal-clear-title" class="font-ui text-lg font-bold tracking-tight text-ink">Kosongkan keranjang?</h3>
      <p class="mt-1.5 text-sm text-subtle leading-relaxed">Semua item yang sudah dipilih akan dihapus dari keranjang pesanan.</p>
      <div class="flex gap-3 mt-6">
        <button
          type="button"
          id="btn-clear-cancel"
          data-modal-dismiss
          class="flex-1 min-h-[44px] rounded-full bg-surface border border-line text-ink text-sm font-semibold hover:bg-neutral-200 transition-colors cursor-pointer"
        >
          Batal
        </button>
        <button
          type="button"
          id="btn-clear-confirm"
          class="flex-1 min-h-[44px] rounded-full bg-danger text-white text-sm font-semibold hover:bg-red-700 transition-colors cursor-pointer"
        >
          Kosongkan
        </button>
      </div>
    </div>
  </div>
</div>
