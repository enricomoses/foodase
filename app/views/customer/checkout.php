<?php
declare(strict_types=1);

/**
 * View Halaman Checkout Pelanggan — FooDase.
 * FR-CHK-01..04, selaras dengan sistem desain Dark Editorial FooDase.
 */
$maxTable   = (int) ($max_table ?? 30);
$serviceFee = (int) ($service_fee ?? 5000);
$taxRate    = (float) ($tax_rate ?? 0.10);
?>

<div id="checkout-page" class="w-full max-w-[1180px] mx-auto" data-max-table="<?= e((string) $maxTable) ?>" data-service-fee="<?= e((string) $serviceFee) ?>" data-tax-rate="<?= e((string) $taxRate) ?>">

  <!-- ==================== FORM CHECKOUT ==================== -->
  <div id="checkout-form-section">

    <!-- Breadcrumb -->
    <nav class="flex items-center gap-2 text-xs font-mono text-subtle mb-5 sm:mb-6" aria-label="Breadcrumb">
      <a href="<?= e(url()) ?>" class="hover:text-ink transition-colors" data-i18n="nav_home"><?= e(__('nav_home')) ?></a>
      <span class="opacity-40" aria-hidden="true">/</span>
      <a href="<?= e(url('cart.php')) ?>" class="hover:text-ink transition-colors" data-i18n="nav_cart"><?= e(__('nav_cart')) ?></a>
      <span class="opacity-40" aria-hidden="true">/</span>
      <span class="text-ink font-semibold" aria-current="page" data-i18n="checkout_btn"><?= e(__('checkout_btn')) ?></span>
    </nav>

    <!-- Header Halaman Editorial + Progress Stepper -->
    <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-5 mb-6 sm:mb-8">
      <div>
        <p class="lp-k mb-1.5">&mdash; <span data-i18n="checkout_kicker"><?= e(__('checkout_kicker')) ?></span></p>
        <h1 class="font-ui text-3xl sm:text-4xl font-bold tracking-tight text-ink" data-i18n="checkout_title">
          <?= e(__('checkout_title')) ?>
        </h1>
        <p class="mt-2 text-sm text-subtle max-w-xl leading-relaxed" data-i18n="checkout_subtitle">
          <?= e(__('checkout_subtitle')) ?>
        </p>
      </div>

      <!-- Checkout Progress Stepper (Desktop & Tablet) -->
      <ol class="checkout-stepper hidden sm:inline-flex items-center gap-2 shrink-0" aria-label="Tahapan checkout">
        <li class="checkout-step is-done">
          <a href="<?= e(url('cart.php')) ?>" class="inline-flex items-center gap-2">
            <span class="checkout-step-dot" aria-hidden="true">
              <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                <polyline points="20 6 9 17 4 12"/>
              </svg>
            </span>
            <span class="text-xs font-medium" data-i18n="checkout_step_cart"><?= e(__('checkout_step_cart')) ?></span>
          </a>
        </li>
        <li class="checkout-step-sep" aria-hidden="true"></li>
        <li class="checkout-step is-current" aria-current="step">
          <span class="checkout-step-dot font-mono" aria-hidden="true">2</span>
          <span class="text-xs font-semibold" data-i18n="checkout_step_details"><?= e(__('checkout_step_details')) ?></span>
        </li>
        <li class="checkout-step-sep" aria-hidden="true"></li>
        <li class="checkout-step">
          <span class="checkout-step-dot font-mono" aria-hidden="true">3</span>
          <span class="text-xs font-medium" data-i18n="checkout_step_done"><?= e(__('checkout_step_done')) ?></span>
        </li>
      </ol>
    </div>

    <!-- Error global server -->
    <div id="checkout-server-error" class="hidden mb-6 flex items-start gap-3 rounded-2xl border border-danger-light bg-danger-light/40 px-4 py-3.5" role="alert">
      <svg class="h-4 w-4 text-danger shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
        <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>
      </svg>
      <p id="checkout-server-error-text" class="text-xs sm:text-sm text-danger leading-relaxed"></p>
    </div>

    <!-- Grid 2 Kolom Editorial: Kiri Form (7), Kanan Ringkasan Sticky (5) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-8 items-start">

      <!-- ==================== KOLOM KIRI: FORM CHECKOUT ==================== -->
      <div class="lg:col-span-7 space-y-5 min-w-0">

        <!-- ── Bagian 01: Tipe Pesanan ── -->
        <section class="checkout-card rounded-2xl p-5 sm:p-6" aria-labelledby="heading-order-type">
          <div class="flex items-center justify-between gap-3 mb-4">
            <div class="flex items-center gap-3">
              <span class="checkout-section-num font-mono" aria-hidden="true">01</span>
              <div>
                <h2 id="heading-order-type" class="font-ui text-base sm:text-lg font-bold tracking-tight text-ink" data-i18n="order_type">
                  <?= e(__('order_type')) ?>
                </h2>
              </div>
            </div>
          </div>

          <!-- Selectable Radio Cards -->
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3" id="order-type-toggle" role="radiogroup" aria-label="<?= e(__('order_type')) ?>">
            <!-- Makan di Tempat -->
            <button
              type="button"
              id="btn-type-dine"
              role="radio"
              aria-checked="true"
              data-value="dine_in"
              class="order-type-btn checkout-mode-card is-active text-left cursor-pointer"
            >
              <span class="checkout-mode-icon" aria-hidden="true">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2"/>
                  <path d="M7 2v20"/>
                  <path d="M21 15V2a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3"/>
                  <path d="M21 15v7"/>
                </svg>
              </span>
              <span class="checkout-mode-body">
                <span class="checkout-mode-title" data-i18n="dine_in"><?= e(__('dine_in')) ?></span>
                <span class="checkout-mode-desc" data-i18n="checkout_dine_in_desc"><?= e(__('checkout_dine_in_desc')) ?></span>
              </span>
              <span class="checkout-mode-check" aria-hidden="true">
                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                  <polyline points="20 6 9 17 4 12"/>
                </svg>
              </span>
            </button>

            <!-- Bawa Pulang -->
            <button
              type="button"
              id="btn-type-takeaway"
              role="radio"
              aria-checked="false"
              data-value="takeaway"
              class="order-type-btn checkout-mode-card text-left cursor-pointer"
            >
              <span class="checkout-mode-icon" aria-hidden="true">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/>
                  <line x1="3" y1="6" x2="21" y2="6"/>
                  <path d="M16 10a4 4 0 0 1-8 0"/>
                </svg>
              </span>
              <span class="checkout-mode-body">
                <span class="checkout-mode-title" data-i18n="takeaway"><?= e(__('takeaway')) ?></span>
                <span class="checkout-mode-desc" data-i18n="checkout_takeaway_desc"><?= e(__('checkout_takeaway_desc')) ?></span>
              </span>
              <span class="checkout-mode-check" aria-hidden="true">
                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                  <polyline points="20 6 9 17 4 12"/>
                </svg>
              </span>
            </button>
          </div>

          <p id="error-order-type" class="hidden mt-2 text-xs text-danger"></p>
        </section>

        <!-- ── Bagian 02: Detail Pelanggan ── -->
        <section class="checkout-card rounded-2xl p-5 sm:p-6 space-y-5" aria-labelledby="heading-customer-details">
          <div class="flex items-center justify-between gap-3">
            <div class="flex items-center gap-3">
              <span class="checkout-section-num font-mono" aria-hidden="true">02</span>
              <h2 id="heading-customer-details" class="font-ui text-base sm:text-lg font-bold tracking-tight text-ink" data-i18n="checkout_customer_section">
                <?= e(__('checkout_customer_section')) ?>
              </h2>
            </div>
            <span class="text-[11px] font-mono text-subtle">
              <span class="text-danger">*</span> <span data-i18n="checkout_required_note"><?= e(__('checkout_required_note')) ?></span>
            </span>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <!-- Nama Pelanggan -->
            <div id="customer-name-group" class="sm:col-span-1">
              <label for="input-customer-name" class="block text-xs font-medium text-subtle mb-2">
                <span data-i18n="customer_name"><?= e(__('customer_name')) ?></span> <span class="text-danger">*</span>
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
                  id="input-customer-name"
                  name="customer_name"
                  maxlength="50"
                  placeholder="<?= e(__('name_placeholder')) ?>"
                  data-i18n-placeholder="name_placeholder"
                  autocomplete="name"
                  class="checkout-input h-12 w-full rounded-xl pl-10 pr-4 text-sm transition-all focus:outline-none"
                >
              </div>
              <p id="error-customer-name" class="hidden mt-1.5 text-xs text-danger"></p>
            </div>

            <!-- Nomor Meja (tampil hanya dine-in) -->
            <div id="table-number-group" class="sm:col-span-1">
              <label for="input-table-number" class="block text-xs font-medium text-subtle mb-2">
                <span data-i18n="table_number"><?= e(__('table_number')) ?></span> <span class="text-danger">*</span>
              </label>
              <div class="relative">
                <span class="pointer-events-none absolute inset-y-0 left-3.5 z-10 flex items-center text-subtle" aria-hidden="true">
                  <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                    <line x1="4" y1="9" x2="20" y2="9"/>
                    <line x1="4" y1="15" x2="20" y2="15"/>
                    <line x1="10" y1="3" x2="8" y2="21"/>
                    <line x1="16" y1="3" x2="14" y2="21"/>
                  </svg>
                </span>
                <?php
                  $tableOptions = [];
                  for ($t = 1; $t <= $maxTable; $t++) {
                      $tableOptions[(string) $t] = __('table_number') . ' ' . $t;
                  }
                  echo \App\Core\View::partial('dropdown', [
                      'id'                => 'input-table-number',
                      'name'              => 'table_number',
                      'class'             => 'checkout-input h-12 w-full pl-10',
                      'size'              => 'lg',
                      'variant'           => 'checkout',
                      'placeholder'       => __('table_placeholder'),
                      'placeholderI18n'   => 'table_placeholder',
                      'searchable'        => true,
                      'searchPlaceholder' => __('table_number') . '...',
                      'options'           => $tableOptions,
                  ]);
                ?>
              </div>
              <p id="error-table-number" class="hidden mt-1.5 text-xs text-danger"></p>
            </div>
          </div>

          <!-- Catatan Pesanan -->
          <div>
            <div class="flex items-center justify-between gap-2 mb-2">
              <label for="input-notes" class="block text-xs font-medium text-subtle">
                <span data-i18n="notes_label"><?= e(__('notes_label')) ?></span>
                <span class="ml-1 font-normal opacity-75">(<span data-i18n="optional"><?= e(__('optional')) ?></span>)</span>
              </label>
              <span id="notes-char-count" class="font-mono text-[11px] text-subtle tabular-nums">0 / 255</span>
            </div>
            <textarea
              id="input-notes"
              name="notes"
              rows="3"
              maxlength="255"
              placeholder="<?= e(__('notes_placeholder')) ?>"
              data-i18n-placeholder="notes_placeholder"
              class="checkout-input w-full rounded-xl px-4 py-3 text-sm transition-all resize-none focus:outline-none"
            ></textarea>
            <p id="error-notes" class="hidden mt-1.5 text-xs text-danger"></p>
          </div>
        </section>

        <!-- ── Bagian 03: Info Pembayaran di Kasir ── -->
        <section class="checkout-info-strip rounded-2xl p-4 sm:p-5 flex items-start gap-3.5" aria-label="<?= e(__('checkout_payment_title')) ?>">
          <div class="checkout-info-icon shrink-0" aria-hidden="true">
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
              <rect x="2" y="5" width="20" height="14" rx="2"/>
              <line x1="2" y1="10" x2="22" y2="10"/>
            </svg>
          </div>
          <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2 mb-1">
              <h3 class="font-ui text-sm font-bold text-ink" data-i18n="checkout_payment_title">
                <?= e(__('checkout_payment_title')) ?>
              </h3>
              <span class="checkout-pay-tag font-mono">TUNAI</span>
              <span class="checkout-pay-tag font-mono">QRIS</span>
            </div>
            <p class="text-xs text-subtle leading-relaxed" data-i18n="checkout_payment_desc">
              <?= e(__('checkout_payment_desc')) ?>
            </p>
          </div>
        </section>

      </div>

      <!-- ==================== KOLOM KANAN: RINGKASAN STICKY ==================== -->
      <aside class="lg:col-span-5 lg:sticky lg:top-24 min-w-0">
        <div class="checkout-summary-card rounded-2xl p-5 sm:p-6">

          <!-- Header Ringkasan -->
          <div class="flex items-center justify-between gap-3 pb-4 border-b border-white/10">
            <div class="flex items-center gap-2.5 min-w-0">
              <h2 class="font-ui text-base sm:text-lg font-bold tracking-tight text-ink truncate" data-i18n="cart_summary_title">
                <?= e(__('cart_summary_title')) ?>
              </h2>
              <span id="checkout-item-count-badge" class="checkout-count-pill font-mono text-[11px] font-semibold tabular-nums">0 item</span>
            </div>
            <a
              href="<?= e(url('cart.php')) ?>"
              class="checkout-edit-link inline-flex items-center gap-1 text-xs font-semibold shrink-0"
            >
              <span data-i18n="checkout_edit_cart"><?= e(__('checkout_edit_cart')) ?></span>
            </a>
          </div>

          <!-- State Kosong -->
          <div id="checkout-cart-empty" class="hidden py-8 text-center">
            <p class="text-sm text-subtle mb-3">Keranjang kosong.</p>
            <a href="<?= e(url('menu')) ?>" class="lp-btn sm inline-flex items-center justify-center">
              <span data-i18n="back_to_menu"><?= e(__('back_to_menu')) ?></span>
            </a>
          </div>

          <!-- State Loading Skeleton -->
          <div id="checkout-cart-loading" class="space-y-3.5 py-5" aria-busy="true" aria-label="Memuat ringkasan pesanan">
            <?php for ($i = 0; $i < 3; $i++): ?>
            <div class="flex items-center gap-3">
              <div class="w-12 h-12 rounded-xl checkout-skeleton shrink-0"></div>
              <div class="flex-1 space-y-2">
                <div class="h-3.5 w-3/4 rounded-full checkout-skeleton-soft"></div>
                <div class="h-3 w-1/3 rounded-full checkout-skeleton"></div>
              </div>
              <div class="h-4 w-16 rounded-full checkout-skeleton-soft shrink-0"></div>
            </div>
            <?php endfor; ?>
          </div>

          <!-- Daftar Item Pesanan -->
          <div id="checkout-cart-items" class="hidden checkout-items-scroll py-2 divide-y divide-white/5">
            <!-- Diisi oleh checkout.js -->
          </div>

          <!-- Banner item tidak tersedia -->
          <div id="checkout-unavailable-banner" class="hidden mt-3 flex items-start gap-2.5 rounded-xl border border-danger-light bg-danger-light/40 px-3.5 py-3" role="alert">
            <svg class="h-4 w-4 text-danger shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
              <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>
            </svg>
            <p class="text-xs text-danger leading-relaxed">
              Beberapa item tidak lagi tersedia.
              <a href="<?= e(url('cart.php')) ?>" class="underline font-semibold">Kembali ke keranjang</a> untuk menghapusnya.
            </p>
          </div>

          <!-- Rincian Biaya & Total -->
          <div id="checkout-cart-total" class="hidden mt-4 pt-4 border-t border-white/10 space-y-3">
            <div class="flex items-center justify-between text-xs sm:text-sm">
              <span class="text-subtle" data-i18n="checkout_order_mode"><?= e(__('checkout_order_mode')) ?></span>
              <span id="checkout-summary-mode" class="checkout-mode-pill font-mono text-xs font-medium"><?= e(__('dine_in')) ?></span>
            </div>
            <div class="flex items-center justify-between text-xs sm:text-sm">
              <span class="text-subtle" data-i18n="cart_subtotal"><?= e(__('cart_subtotal')) ?></span>
              <span id="checkout-subtotal-amount" class="font-mono font-semibold text-ink tabular-nums">Rp 0</span>
            </div>
            <div class="flex items-center justify-between text-xs sm:text-sm">
              <span class="text-subtle" data-i18n="cart_service_fee"><?= e(__('cart_service_fee')) ?></span>
              <span id="checkout-service-fee-amount" class="font-mono font-semibold text-ink tabular-nums">Rp 0</span>
            </div>
            <div class="flex items-center justify-between text-xs sm:text-sm">
              <span class="text-subtle" data-i18n="cart_tax"><?= e(__('cart_tax')) ?></span>
              <span id="checkout-tax-amount" class="font-mono font-semibold text-ink tabular-nums">Rp 0</span>
            </div>

            <div class="flex items-baseline justify-between pt-3 border-t border-white/10">
              <span class="text-sm font-semibold text-ink" data-i18n="cart_total"><?= e(__('cart_total')) ?></span>
              <span id="checkout-total-amount" class="font-mono text-2xl font-bold text-ink tabular-nums tracking-tight">Rp 0</span>
            </div>
          </div>

          <!-- Tombol Aksi Utama -->
          <div class="mt-6 space-y-3">
            <button
              type="button"
              id="btn-submit-order"
              class="lp-btn w-full justify-center h-[52px] text-sm font-bold cursor-pointer"
            >
              <span id="btn-submit-text" data-i18n="btn_submit_order"><?= e(__('btn_submit_order')) ?></span>
              <span id="btn-submit-arrow" class="lp-arrow" aria-hidden="true">&rarr;</span>
              <svg id="btn-submit-spinner" class="hidden h-4 w-4 animate-spin text-white" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"/>
              </svg>
            </button>

            <a
              href="<?= e(url('cart.php')) ?>"
              class="lp-btn ghost w-full justify-center h-11 text-xs sm:text-sm font-medium"
            >
              <span aria-hidden="true">&larr;</span>
              <span data-i18n="checkout_back_to_cart"><?= e(__('checkout_back_to_cart')) ?></span>
            </a>
          </div>

          <!-- Catatan Kepercayaan -->
          <div class="mt-4 pt-4 border-t border-white/5 flex items-start gap-2 text-[11px] text-subtle leading-relaxed">
            <svg class="h-3.5 w-3.5 shrink-0 mt-0.5 text-subtle" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
              <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
            </svg>
            <span data-i18n="checkout_trust_note"><?= e(__('checkout_trust_note')) ?></span>
          </div>

        </div>
      </aside>

    </div><!-- /grid -->

  </div><!-- /checkout-form-section -->


  <!-- ==================== LAYAR SUKSES (Fit 1 Layar / h-screen) ==================== -->
  <div id="checkout-success-section" class="hidden min-h-[calc(100svh-10rem)] sm:min-h-[calc(100svh-11rem)] flex items-center justify-center py-2">
    <div class="checkout-success-card w-full max-w-lg mx-auto rounded-2xl p-5 sm:p-6 text-center">

      <!-- Ikon Centang -->
      <div class="checkout-success-badge mx-auto mb-3.5 flex h-12 w-12 items-center justify-center rounded-full" aria-hidden="true">
        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
          <polyline points="20 6 9 17 4 12"/>
        </svg>
      </div>

      <p class="lp-k justify-center mb-1">&mdash; <span data-i18n="checkout_success_kicker"><?= e(__('checkout_success_kicker')) ?></span></p>
      <h1 class="font-ui text-2xl sm:text-3xl font-bold tracking-tight text-ink" data-i18n="order_success_title">
        <?= e(__('order_success_title')) ?>
      </h1>
      <p class="mt-1.5 text-xs sm:text-sm text-subtle leading-relaxed max-w-sm mx-auto" data-i18n="checkout_success_desc">
        <?= e(__('checkout_success_desc')) ?>
      </p>

      <!-- Tiket Kode Pesanan -->
      <div class="checkout-code-card mt-4 rounded-2xl py-4 px-5">
        <p class="text-[11px] font-mono font-semibold tracking-widest uppercase mb-1.5" data-i18n="order_code">
          <?= e(__('order_code')) ?>
        </p>
        <p id="success-order-code" class="font-mono text-2xl sm:text-3xl font-bold tracking-wider tabular-nums">—</p>
        <button
          type="button"
          id="btn-copy-order-code"
          class="checkout-copy-btn mt-3 inline-flex items-center gap-1.5 min-h-[36px] px-4 rounded-full text-xs font-semibold transition-all cursor-pointer"
        >
          <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <rect x="9" y="9" width="13" height="13" rx="2" ry="2"/>
            <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/>
          </svg>
          <span id="copy-code-label" data-i18n="checkout_copy_code"><?= e(__('checkout_copy_code')) ?></span>
        </button>
      </div>

      <!-- Ringkasan Meta Pesanan -->
      <div class="checkout-success-meta mt-4 rounded-xl px-4 py-3 text-left space-y-2 text-sm">
        <div class="flex items-center justify-between gap-3">
          <span class="text-subtle text-xs" data-i18n="customer_name"><?= e(__('customer_name')) ?></span>
          <span id="success-customer-name" class="font-semibold text-ink truncate">—</span>
        </div>
        <div class="flex items-center justify-between gap-3">
          <span class="text-subtle text-xs" data-i18n="checkout_order_mode"><?= e(__('checkout_order_mode')) ?></span>
          <span id="success-order-mode" class="font-mono text-xs font-semibold text-ink">—</span>
        </div>
        <div class="flex items-center justify-between gap-3 pt-2 border-t border-white/10">
          <span class="text-subtle text-xs font-medium" data-i18n="cart_total"><?= e(__('cart_total')) ?></span>
          <span id="success-total" class="font-mono text-base font-bold text-[#93C5FD] tabular-nums">Rp 0</span>
        </div>
      </div>

      <!-- Tombol Lacak & Kembali (Sejajar di sm+) -->
      <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-2.5">
        <a
          href="<?= e(url('menu')) ?>"
          class="lp-btn ghost w-full justify-center h-11 text-sm font-medium order-2 sm:order-1"
          data-i18n="back_to_menu"
        >
          <?= e(__('back_to_menu')) ?>
        </a>
        <a
          href="#"
          id="btn-track-order"
          class="lp-btn w-full justify-center h-11 text-sm font-semibold order-1 sm:order-2"
        >
          <span data-i18n="history_track_order"><?= e(__('history_track_order')) ?></span>
          <span class="lp-arrow" aria-hidden="true">&rarr;</span>
        </a>
      </div>

    </div>
  </div><!-- /checkout-success-section -->

</div><!-- /checkout-page -->
