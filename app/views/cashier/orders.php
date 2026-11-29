<?php
declare(strict_types=1);

/**
 * View Halaman Pesanan Masuk Kasir / Admin — Dual-Pane POS Terminal Workspace.
 * Dark Editorial FooDase (FR-COR-01..04, FR-PAY-01..04).
 */
?>

<div id="cashier-orders-page" class="space-y-5" data-user-role="<?= e(\App\Core\Auth::role() ?? 'cashier') ?>">

  <!-- Header Halaman & Kontrol Segarkan -->
  <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
    <div>
      <h2 class="font-ui text-2xl font-bold tracking-tight text-ink">Pesanan Masuk</h2>
      <p class="mt-1 text-sm text-subtle">Kelola antrean pesanan, konfirmasi pembayaran, dan perbarui status dapur secara real-time.</p>
    </div>

    <div class="flex flex-wrap items-center gap-2.5 shrink-0">
      <!-- Banner Notifikasi Pesanan Baru (tanpa dot AI slop) -->
      <button
        type="button"
        id="btn-new-orders-alert"
        class="hidden h-9 px-3.5 rounded-lg bg-emerald-500/15 border border-emerald-400/30 text-[#6EE7B7] text-xs font-semibold items-center gap-2 hover:bg-emerald-500/25 transition-colors cursor-pointer"
      >
        <?= icon('bell', 'h-3.5 w-3.5 shrink-0') ?>
        <span id="new-orders-text">1 pesanan baru</span>
        <span class="underline font-normal">Muat</span>
      </button>

      <div class="inline-flex items-center gap-2 px-3 h-9 rounded-lg bg-[#1C1C18] border border-white/[0.08] text-xs font-mono text-subtle">
        <?= icon('clock', 'h-3.5 w-3.5 text-[#93C5FD]') ?>
        <span id="auto-refresh-status">Auto-refresh 8s</span>
      </div>

      <button
        type="button"
        id="btn-refresh-orders"
        title="Segarkan daftar pesanan"
        class="fe-btn-secondary h-9 px-3.5 text-xs"
      >
        <?= icon('refresh', 'h-3.5 w-3.5') ?>
        <span>Segarkan</span>
      </button>
    </div>
  </div>

  <!-- Tab Status (FR-COR-01) -->
  <div class="flex items-center gap-2 overflow-x-auto no-scrollbar pb-1" id="status-tabs" role="tablist">
    <button type="button" data-status="pending" class="status-tab fe-admin-tab is-active">
      <span>Belum dibayar</span>
      <span id="tab-count-pending" class="fe-admin-tab-count">0</span>
    </button>
    <button type="button" data-status="processing" class="status-tab fe-admin-tab">
      <span>Diproses</span>
      <span id="tab-count-processing" class="fe-admin-tab-count">0</span>
    </button>
    <button type="button" data-status="ready" class="status-tab fe-admin-tab">
      <span>Siap</span>
      <span id="tab-count-ready" class="fe-admin-tab-count">0</span>
    </button>
    <button type="button" data-status="completed" class="status-tab fe-admin-tab">
      <span>Selesai</span>
      <span id="tab-count-completed" class="fe-admin-tab-count">0</span>
    </button>
    <button type="button" data-status="cancelled" class="status-tab fe-admin-tab">
      <span>Batal</span>
      <span id="tab-count-cancelled" class="fe-admin-tab-count">0</span>
    </button>
  </div>

  <!-- Filter & Pencarian (FR-COR-02) -->
  <div class="fe-admin-card p-4">
    <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-center">
      <div class="sm:col-span-5 relative">
        <span class="absolute inset-y-0 left-3.5 flex items-center text-subtle pointer-events-none">
          <?= icon('search', 'h-4 w-4') ?>
        </span>
        <input
          type="search"
          id="input-search"
          placeholder="Cari kode pesanan atau nama pemesan..."
          autocomplete="off"
          class="fe-admin-input h-10 w-full pl-10 pr-4"
        >
      </div>

      <div class="sm:col-span-3">
        <?= \App\Core\View::partial('dropdown', [
            'id'         => 'select-type',
            'class'      => 'w-full',
            'size'       => 'md',
            'searchable' => false,
            'options'    => [
                ''         => 'Semua Tipe',
                'dine_in'  => 'Makan di tempat',
                'takeaway' => 'Bawa pulang',
            ],
        ]) ?>
      </div>

      <div class="sm:col-span-4 flex items-center gap-2">
        <?= \App\Core\View::partial('datepicker', [
            'id'          => 'input-date',
            'value'       => date('Y-m-d'),
            'placeholder' => 'Semua tanggal',
            'class'       => 'flex-1',
            'size'        => 'md',
            'clearable'   => true,
        ]) ?>
        <button
          type="button"
          id="btn-clear-date"
          title="Tampilkan semua tanggal"
          class="fe-btn-secondary h-10 px-3.5 text-xs shrink-0"
        >
          Semua
        </button>
      </div>
    </div>
  </div>

  <!-- Dual-Pane POS Workspace -->
  <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

    <!-- Kolom Kiri: Daftar Antrean Pesanan -->
    <div class="lg:col-span-7 space-y-3 min-w-0">
      <div class="fe-admin-card overflow-hidden">
        <div class="fe-admin-table-wrap">
          <table class="fe-admin-table">
            <thead>
              <tr>
                <th>Kode</th>
                <th>Pelanggan</th>
                <th class="text-right">Total</th>
                <th>Waktu</th>
                <th>Status</th>
                <th class="text-right">Aksi</th>
              </tr>
            </thead>
            <tbody id="orders-table-body"></tbody>
          </table>
        </div>

        <!-- State Loading Skeleton -->
        <div id="table-loading" class="p-5 space-y-3">
          <div class="h-11 rounded-lg fe-skeleton"></div>
          <div class="h-11 rounded-lg fe-skeleton"></div>
          <div class="h-11 rounded-lg fe-skeleton"></div>
          <div class="h-11 rounded-lg fe-skeleton"></div>
        </div>

        <!-- State Kosong -->
        <div id="table-empty" class="hidden py-16 px-6 text-center space-y-2">
          <span class="fe-admin-kpi-icon mx-auto"><?= icon('orders', 'h-5 w-5') ?></span>
          <p class="text-sm font-semibold text-ink">Tidak ada pesanan</p>
          <p class="text-xs text-subtle">Tidak ditemukan pesanan pada status atau filter tanggal ini.</p>
        </div>

        <!-- State Error -->
        <div id="table-error" class="hidden py-12 px-6 text-center space-y-3">
          <p class="text-sm text-danger" id="table-error-text">Gagal memuat daftar pesanan.</p>
          <button type="button" id="btn-retry-orders" class="fe-btn-primary fe-btn-sm">
            Coba Lagi
          </button>
        </div>

        <!-- Paginasi -->
        <div id="table-pagination" class="hidden border-t border-white/[0.07] px-5 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs text-subtle">
          <span id="pagination-info" class="font-mono">Menampilkan 0 pesanan</span>
          <div class="flex items-center gap-2">
            <button type="button" id="btn-prev-page" class="fe-btn-secondary fe-btn-sm">
              Sebelumnya
            </button>
            <span id="current-page-text" class="font-mono font-semibold text-ink px-2">1</span>
            <button type="button" id="btn-next-page" class="fe-btn-secondary fe-btn-sm">
              Berikutnya
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Kolom Kanan: Terminal Detail & Pembayaran Langsung -->
    <div id="pos-terminal-wrapper" class="lg:col-span-5 lg:sticky lg:top-4 z-10 min-w-0">

      <!-- Mobile Backdrop Drawer -->
      <div id="pos-terminal-backdrop" class="fixed inset-0 bg-black/70 backdrop-blur-xs z-40 hidden lg:hidden"></div>

      <!-- State Kosong -->
      <div id="pos-terminal-empty" class="fe-admin-card border-dashed p-8 text-center flex flex-col items-center justify-center min-h-[380px]">
        <span class="fe-admin-kpi-icon mb-3"><?= icon('pos', 'h-5 w-5') ?></span>
        <p class="font-ui text-base font-bold text-ink">Pilih Pesanan</p>
        <p class="text-xs text-subtle mt-1.5 max-w-xs leading-relaxed">
          Klik salah satu baris pesanan di sebelah kiri untuk melihat rincian item dan memproses pembayaran langsung.
        </p>
      </div>

      <!-- Kartu Terminal Pesanan -->
      <div id="pos-terminal-panel" class="hidden fe-admin-card overflow-hidden flex flex-col transition-all">

        <!-- Header Panel -->
        <div class="px-5 py-4 border-b border-white/[0.08] bg-[#161613] flex items-center justify-between gap-3 shrink-0">
          <div class="min-w-0">
            <div class="flex items-center gap-2 flex-wrap">
              <span id="terminal-order-code" class="font-mono text-sm font-bold text-ink tracking-tight"></span>
              <span id="terminal-order-type-badge"></span>
            </div>
            <p id="terminal-order-time" class="text-[11px] font-mono text-subtle mt-0.5"></p>
          </div>
          <button
            type="button"
            id="btn-terminal-close"
            title="Tutup rincian"
            class="fe-sidebar-toggle-btn shrink-0"
            aria-label="Tutup panel pesanan"
          >
            <?= icon('close', 'h-4 w-4') ?>
          </button>
        </div>

        <!-- Body Scrollable -->
        <div class="p-5 space-y-4 max-h-[calc(100vh-220px)] overflow-y-auto">

          <!-- Ringkasan Pelanggan & Status -->
          <div class="grid grid-cols-2 gap-3 p-3.5 rounded-xl bg-[#151512] border border-white/[0.07]">
            <div class="min-w-0">
              <span class="text-[10.5px] font-mono uppercase tracking-wider text-subtle">Pelanggan</span>
              <p id="terminal-customer-name" class="font-semibold text-ink text-sm mt-1 truncate">—</p>
            </div>
            <div>
              <span class="text-[10.5px] font-mono uppercase tracking-wider text-subtle">Pembayaran</span>
              <div id="terminal-payment-badge" class="mt-1"></div>
            </div>
          </div>

          <!-- Catatan Khusus -->
          <div id="terminal-notes-box" class="hidden rounded-xl border border-amber-500/30 bg-amber-500/10 p-3 text-xs text-[#FDE68A]">
            <div class="flex items-start gap-2">
              <?= icon('info', 'h-4 w-4 text-[#FBBF24] shrink-0 mt-0.5') ?>
              <div>
                <span class="font-mono font-semibold text-[10.5px] uppercase tracking-wider text-[#FBBF24]">Catatan Khusus</span>
                <p id="terminal-notes" class="mt-0.5 text-[#FBFBFA]"></p>
              </div>
            </div>
          </div>

          <!-- Daftar Item -->
          <div>
            <div class="flex items-center justify-between mb-2">
              <span class="text-[10.5px] font-mono font-semibold text-subtle uppercase tracking-wider">Rincian Item</span>
              <span id="terminal-items-count" class="text-[11px] font-mono text-subtle">0 item</span>
            </div>
            <div id="terminal-items-list" class="divide-y divide-white/[0.06] border border-white/[0.07] rounded-xl px-3.5 py-1 bg-[#151512] max-h-48 overflow-y-auto"></div>
          </div>

          <!-- Grand Total -->
          <div class="flex items-center justify-between py-3 border-t border-b border-white/[0.08]">
            <span class="text-xs font-mono uppercase tracking-wider text-subtle">Total Pembayaran</span>
            <span id="terminal-total-amount" class="font-mono text-xl font-bold text-[#93C5FD] tabular-nums tracking-tight">Rp 0</span>
          </div>

          <!-- Terminal Aksi -->
          <div id="terminal-action-container">

            <!-- 1. MODE BAYAR -->
            <div id="terminal-pay-mode" class="space-y-4 hidden">
              <!-- Segmented Metode Bayar -->
              <div class="grid grid-cols-2 gap-1.5 p-1 rounded-xl bg-[#151512] border border-white/[0.08] text-xs font-semibold">
                <button
                  type="button"
                  id="terminal-method-cash"
                  class="h-9 rounded-lg transition-all flex items-center justify-center gap-1.5 cursor-pointer bg-[#2563EB] text-white"
                >
                  <?= icon('wallet', 'h-3.5 w-3.5') ?>
                  <span>Tunai</span>
                </button>
                <button
                  type="button"
                  id="terminal-method-qris"
                  class="h-9 rounded-lg transition-all flex items-center justify-center gap-1.5 cursor-pointer text-subtle hover:text-ink"
                >
                  <?= icon('pos', 'h-3.5 w-3.5') ?>
                  <span>QRIS</span>
                </button>
              </div>

              <!-- Pembayaran Tunai -->
              <div id="terminal-cash-section" class="space-y-3">
                <div>
                  <label class="block text-[11px] font-mono uppercase tracking-wider text-subtle mb-2">Nominal Cepat</label>
                  <div id="terminal-quick-amounts" class="flex flex-wrap gap-1.5"></div>
                </div>

                <div>
                  <label for="terminal-cash-input" class="block text-xs font-medium text-[#BCBCB6] mb-1.5">
                    Uang Diterima (Rp)
                  </label>
                  <div class="relative">
                    <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-xs font-mono font-semibold text-subtle pointer-events-none">Rp</span>
                    <input
                      type="text"
                      id="terminal-cash-input"
                      inputmode="numeric"
                      autocomplete="off"
                      placeholder="0"
                      class="fe-admin-input h-11 w-full pl-10 pr-4 font-mono text-base font-bold tabular-nums"
                    >
                  </div>
                </div>

                <div id="terminal-change-box" class="p-3 rounded-xl bg-[#151512] border border-white/[0.08] flex items-center justify-between text-xs">
                  <span class="text-subtle font-medium" id="terminal-change-label">Kembalian:</span>
                  <span id="terminal-change-amount" class="font-mono text-sm font-bold text-ink tabular-nums">Rp 0</span>
                </div>

                <button type="button" id="btn-terminal-submit-cash" class="fe-btn-primary w-full h-11">
                  <?= icon('check', 'h-4 w-4') ?>
                  <span>Konfirmasi Pembayaran Tunai</span>
                </button>
              </div>

              <!-- Pembayaran QRIS -->
              <div id="terminal-qris-section" class="hidden space-y-3 text-center">
                <div class="p-4 rounded-xl border border-white/[0.08] bg-[#151512] flex flex-col items-center justify-center">
                  <div class="qr-mockup w-36 h-36 bg-white p-2.5 rounded-xl flex items-center justify-center">
                    <svg class="w-full h-full" viewBox="0 0 24 24" fill="currentColor">
                      <path d="M2 2h8v8H2V2zm2 2v4h4V4H4zm10-2h8v8h-8V2zm2 2v4h4V4h-4zM2 14h8v8H2v-8zm2 2v4h4v-4H4zm14-2h4v2h-4v-2zm-4 0h2v4h-2v-4zm2 2h2v2h-2v-2zm2 2h2v4h-2v-4zm-4 2h2v2h-2v-2zm-2-2h2v2h-2v-2zm8 0h2v2h-2v-2z"/>
                    </svg>
                  </div>
                  <p class="text-sm font-semibold text-ink mt-3">Scan QRIS Kafe</p>
                  <p class="text-xs text-subtle mt-0.5">Tunjukkan kode QR kepada pelanggan untuk menyelesaikan pembayaran.</p>
                </div>

                <button type="button" id="btn-terminal-submit-qris" class="fe-btn-primary w-full h-11">
                  <?= icon('check', 'h-4 w-4') ?>
                  <span>Konfirmasi Pembayaran QRIS</span>
                </button>
              </div>

              <!-- Batalkan Pesanan -->
              <div class="pt-1">
                <button type="button" id="btn-terminal-open-cancel" class="fe-btn-danger w-full h-10">
                  <?= icon('close', 'h-3.5 w-3.5') ?>
                  <span>Batalkan Pesanan</span>
                </button>
              </div>
            </div>

            <!-- 2. MODE STATUS: DIPROSES -->
            <div id="terminal-processing-mode" class="space-y-3 hidden">
              <div class="p-3 rounded-xl bg-[#151512] border border-white/[0.07] text-xs text-subtle text-center">
                Pesanan sudah lunas dan sedang disiapkan di dapur.
              </div>
              <button type="button" id="btn-terminal-mark-ready" class="fe-btn-primary w-full h-11">
                <?= icon('check', 'h-4 w-4') ?>
                <span>Tandai Siap Saji</span>
              </button>
              <div class="flex gap-2">
                <a
                  id="btn-terminal-print-receipt-proc"
                  href="#"
                  target="_blank"
                  class="fe-btn-secondary flex-1 h-10 text-xs"
                >
                  <?= icon('printer', 'h-3.5 w-3.5') ?>
                  <span>Cetak Struk</span>
                </a>
                <button
                  type="button"
                  id="btn-terminal-cancel-admin-proc"
                  class="hidden fe-btn-danger h-10 px-4"
                >
                  Void &amp; Batal
                </button>
              </div>
            </div>

            <!-- 3. MODE STATUS: SIAP SAJI -->
            <div id="terminal-ready-mode" class="space-y-3 hidden">
              <div class="p-3 rounded-xl bg-[#151512] border border-white/[0.07] text-xs text-subtle text-center">
                Pesanan siap disajikan ke meja atau diambil di konter.
              </div>
              <button type="button" id="btn-terminal-mark-completed" class="fe-btn-primary w-full h-11">
                <?= icon('check', 'h-4 w-4') ?>
                <span>Tandai Selesai</span>
              </button>
              <a
                id="btn-terminal-print-receipt-ready"
                href="#"
                target="_blank"
                class="fe-btn-secondary w-full h-10 text-xs"
              >
                <?= icon('printer', 'h-3.5 w-3.5') ?>
                <span>Cetak Struk</span>
              </a>
            </div>

            <!-- 4. MODE STATUS: SELESAI -->
            <div id="terminal-completed-mode" class="space-y-3 hidden">
              <div class="p-3 rounded-xl bg-emerald-500/10 border border-emerald-400/25 text-xs text-[#6EE7B7] text-center font-medium flex items-center justify-center gap-2">
                <?= icon('check', 'h-4 w-4') ?>
                <span>Pesanan telah selesai dan lunas.</span>
              </div>
              <a
                id="btn-terminal-print-receipt-done"
                href="#"
                target="_blank"
                class="fe-btn-secondary w-full h-10 text-xs"
              >
                <?= icon('printer', 'h-4 w-4') ?>
                <span>Cetak Ulang Struk</span>
              </a>
            </div>

            <!-- 5. MODE STATUS: DIBATALKAN -->
            <div id="terminal-cancelled-mode" class="hidden fe-alert-danger p-3.5 text-xs space-y-1">
              <p class="font-semibold">Pesanan Dibatalkan</p>
              <p id="terminal-cancel-reason" class="text-[#FCA5A5]/90"></p>
            </div>

          </div>

        </div>

      </div>

    </div>

  </div>

</div>

<!-- MODAL KONFIRMASI PEMBATALAN PESANAN -->
<div id="modal-cancel-order" class="fixed inset-0 z-50 hidden overflow-y-auto" role="dialog" aria-modal="true">
  <div class="fe-admin-modal-backdrop" data-modal-dismiss></div>

  <div class="flex min-h-full items-end sm:items-center justify-center p-0 sm:p-4">
    <div class="fe-admin-modal-panel sm:max-w-md rounded-t-2xl sm:rounded-2xl p-6 space-y-4">
      <div class="flex items-start justify-between gap-3 pb-3 border-b border-white/[0.08]">
        <div>
          <h3 class="font-ui text-base font-bold text-ink flex items-center gap-2 flex-wrap">
            <span>Batalkan Pesanan</span>
            <span id="cancel-modal-order-code" class="font-mono text-[#FCA5A5]"></span>
          </h3>
          <p id="cancel-modal-description" class="text-xs text-subtle mt-1"></p>
        </div>
        <button type="button" data-modal-dismiss class="fe-sidebar-toggle-btn shrink-0" aria-label="Tutup">
          <?= icon('close', 'h-4 w-4') ?>
        </button>
      </div>

      <div id="cancel-modal-void-warning" class="hidden fe-alert-danger p-3 text-xs space-y-0.5">
        <p class="font-semibold">Perhatian: Pembayaran akan di-void</p>
        <p class="opacity-90">Pesanan ini sudah dibayar. Pembayaran akan dibatalkan/void dan pesanan tidak dapat diproses lagi.</p>
      </div>

      <div id="cancel-reason-container" class="space-y-1.5">
        <label for="cancel-reason-input" class="block text-xs font-medium text-[#BCBCB6]">
          Alasan Pembatalan <span id="cancel-reason-required-badge" class="text-danger font-semibold">*</span>
        </label>
        <textarea
          id="cancel-reason-input"
          rows="3"
          placeholder="Tulis alasan pembatalan..."
          class="fe-admin-input w-full p-3 text-xs resize-none"
        ></textarea>
        <p id="cancel-reason-error" class="hidden text-xs text-danger"></p>
      </div>

      <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2 pt-3 border-t border-white/[0.08]">
        <button type="button" data-modal-dismiss class="fe-btn-secondary h-10 px-4">
          Kembali
        </button>
        <button type="button" id="btn-confirm-cancel-submit" class="fe-btn-danger-solid h-10 px-5">
          Konfirmasi Batalkan
        </button>
      </div>
    </div>
  </div>
</div>
