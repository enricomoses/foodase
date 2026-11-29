<?php
declare(strict_types=1);

/**
 * View: Laporan Penjualan Admin (FR-RPT-01..07) — Dark Editorial FooDase.
 * Data dimuat via AJAX oleh admin-reports.js.
 */
?>
<div
  id="admin-reports-root"
  class="space-y-6"
  data-api-summary="<?= e(url('api/reports/summary.php')) ?>"
  data-api-best-sellers="<?= e(url('api/reports/best-sellers.php')) ?>"
  data-api-daily="<?= e(url('api/reports/daily.php')) ?>"
  data-export-url="<?= e(url('api/reports/export.php')) ?>"
>

  <!-- Page Header -->
  <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
    <div>
      <h2 class="font-ui text-2xl font-bold tracking-tight text-ink">Laporan Penjualan</h2>
      <p class="mt-1 text-sm text-subtle">Analisis pendapatan, performa menu terlaris, dan metode pembayaran per periode.</p>
    </div>

    <button
      id="btn-export-csv"
      type="button"
      class="fe-btn-secondary self-start sm:self-auto"
      title="Unduh laporan transaksi lunas dalam format CSV"
    >
      <?= icon('download', 'h-4 w-4') ?>
      <span>Ekspor CSV</span>
    </button>
  </div>

  <!-- Filter Bar -->
  <section class="fe-admin-card p-5 space-y-4">
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
      <div class="flex flex-wrap items-center gap-2" role="group" aria-label="Filter periode cepat">
        <button type="button" class="btn-quick-date fe-admin-tab" data-range="today">
          Hari Ini
        </button>
        <button type="button" class="btn-quick-date fe-admin-tab" data-range="7days">
          7 Hari Terakhir
        </button>
        <button type="button" class="btn-quick-date fe-admin-tab is-active" data-range="month">
          Bulan Ini
        </button>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-3 lg:flex lg:items-end gap-3">
        <div class="flex flex-col gap-1">
          <label for="report-from" class="text-[11px] font-mono uppercase tracking-wider text-subtle">Dari Tanggal</label>
          <?= \App\Core\View::partial('datepicker', [
              'id'        => 'report-from',
              'class'     => 'w-full sm:w-[168px]',
              'size'      => 'md',
              'clearable' => false,
          ]) ?>
        </div>

        <div class="flex flex-col gap-1">
          <label for="report-to" class="text-[11px] font-mono uppercase tracking-wider text-subtle">Sampai Tanggal</label>
          <?= \App\Core\View::partial('datepicker', [
              'id'        => 'report-to',
              'class'     => 'w-full sm:w-[168px]',
              'size'      => 'md',
              'clearable' => false,
          ]) ?>
        </div>

        <button id="btn-apply-report" type="button" class="fe-btn-primary h-10 sm:self-end">
          Terapkan
        </button>
      </div>
    </div>
  </section>

  <!-- State Error Alert -->
  <div id="report-error" class="hidden fe-alert-danger p-4 text-sm flex flex-col sm:flex-row sm:items-center justify-between gap-3" role="alert">
    <div class="flex items-center gap-2.5">
      <?= icon('alert-circle', 'h-4 w-4 shrink-0') ?>
      <span id="report-error-text">Gagal memuat data laporan.</span>
    </div>
    <button type="button" id="btn-report-retry" class="fe-btn-danger-solid fe-btn-sm self-start sm:self-auto">
      Coba Lagi
    </button>
  </div>

  <!-- 3 Kartu Ringkasan Penjualan (FR-RPT-02) -->
  <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
    <div class="fe-admin-kpi">
      <div class="flex items-start justify-between gap-3">
        <p class="text-[11px] font-mono font-semibold uppercase tracking-wider text-subtle">Total Pendapatan</p>
        <span class="fe-admin-kpi-icon fe-admin-kpi-icon--azure">
          <?= icon('wallet', 'h-[18px] w-[18px]') ?>
        </span>
      </div>
      <div>
        <div id="card-revenue" class="font-ui text-2xl lg:text-3xl font-bold tracking-tight text-ink tabular-nums">
          <span class="inline-block h-8 w-36 rounded-md fe-skeleton"></span>
        </div>
        <p class="mt-1 text-xs text-subtle">Hanya dari pembayaran berstatus lunas</p>
      </div>
    </div>

    <div class="fe-admin-kpi">
      <div class="flex items-start justify-between gap-3">
        <p class="text-[11px] font-mono font-semibold uppercase tracking-wider text-subtle">Jumlah Transaksi</p>
        <span class="fe-admin-kpi-icon fe-admin-kpi-icon--emerald">
          <?= icon('receipt', 'h-[18px] w-[18px]') ?>
        </span>
      </div>
      <div>
        <div id="card-count" class="font-ui text-2xl lg:text-3xl font-bold tracking-tight text-ink tabular-nums">
          <span class="inline-block h-8 w-28 rounded-md fe-skeleton"></span>
        </div>
        <p class="mt-1 text-xs text-subtle">Transaksi berhasil diselesaikan</p>
      </div>
    </div>

    <div class="fe-admin-kpi">
      <div class="flex items-start justify-between gap-3">
        <p class="text-[11px] font-mono font-semibold uppercase tracking-wider text-subtle">Rata-rata Transaksi</p>
        <span class="fe-admin-kpi-icon">
          <?= icon('trending-up', 'h-[18px] w-[18px]') ?>
        </span>
      </div>
      <div>
        <div id="card-average" class="font-ui text-2xl lg:text-3xl font-bold tracking-tight text-ink tabular-nums">
          <span class="inline-block h-8 w-32 rounded-md fe-skeleton"></span>
        </div>
        <p class="mt-1 text-xs text-subtle">Nilai rata-rata per pesanan (basket size)</p>
      </div>
    </div>
  </div>

  <!-- Grid 2 Kolom: 10 Menu Terlaris & Metode Pembayaran -->
  <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

    <!-- Kolom Kiri (7 Kolom): 10 Menu Terlaris -->
    <section class="lg:col-span-7 fe-admin-card overflow-hidden">
      <div class="px-5 sm:px-6 py-4 border-b border-white/[0.07]">
        <h3 class="font-ui text-base font-bold tracking-tight text-ink">10 Menu Terlaris</h3>
        <p class="text-xs text-subtle mt-0.5">Berdasarkan total kuantitas item pada pesanan yang sudah lunas</p>
      </div>

      <div id="bestsellers-loading" class="p-5 sm:p-6 space-y-3">
        <?php for ($i = 0; $i < 5; $i++): ?>
          <div class="h-10 rounded-lg fe-skeleton"></div>
        <?php endfor; ?>
      </div>

      <div id="bestsellers-empty" class="hidden py-14 px-6 text-center">
        <p class="text-sm font-medium text-ink">Tidak ada data penjualan menu</p>
        <p class="text-xs text-subtle mt-1">Coba pilih rentang tanggal lain untuk melihat performa menu.</p>
      </div>

      <div id="bestsellers-content" class="hidden fe-admin-table-wrap">
        <table class="fe-admin-table">
          <thead>
            <tr>
              <th class="w-12">#</th>
              <th>Menu</th>
              <th class="text-right">Terjual</th>
              <th class="text-right">Pendapatan</th>
            </tr>
          </thead>
          <tbody id="bestsellers-tbody"></tbody>
        </table>
      </div>
    </section>

    <!-- Kolom Kanan (5 Kolom): Metode Pembayaran -->
    <section class="lg:col-span-5 fe-admin-card p-5 sm:p-6 space-y-5">
      <div>
        <h3 class="font-ui text-base font-bold tracking-tight text-ink">Metode Pembayaran</h3>
        <p class="text-xs text-subtle mt-0.5">Kontribusi pendapatan Tunai dibandingkan QRIS</p>
      </div>

      <div id="methods-loading" class="space-y-3">
        <div class="h-20 rounded-xl fe-skeleton"></div>
        <div class="h-20 rounded-xl fe-skeleton"></div>
      </div>

      <div id="methods-empty" class="hidden py-10 text-center text-sm text-subtle border border-dashed border-white/[0.08] rounded-xl bg-[#151512]">
        Belum ada transaksi pada periode ini.
      </div>

      <div id="methods-content" class="hidden space-y-3"></div>

      <div class="pt-4 border-t border-white/[0.07] flex items-start gap-2.5 text-xs text-subtle leading-relaxed">
        <?= icon('info', 'h-4 w-4 text-[#93C5FD] shrink-0 mt-0.5') ?>
        <p>Transaksi yang dibatalkan atau di-void dikecualikan secara otomatis dari perhitungan pendapatan.</p>
      </div>
    </section>

  </div>

  <!-- Bagian Bawah: Tabel Pendapatan Harian (FR-RPT-05) -->
  <section class="fe-admin-card overflow-hidden">
    <div class="px-5 sm:px-6 py-4 border-b border-white/[0.07]">
      <h3 class="font-ui text-base font-bold tracking-tight text-ink">Rincian Pendapatan Harian</h3>
      <p class="text-xs text-subtle mt-0.5">Rekap jumlah transaksi dan total pendapatan per hari</p>
    </div>

    <div id="daily-loading" class="p-5 sm:p-6 space-y-3">
      <?php for ($i = 0; $i < 4; $i++): ?>
        <div class="h-10 rounded-lg fe-skeleton"></div>
      <?php endfor; ?>
    </div>

    <div id="daily-empty" class="hidden py-14 px-6 text-center">
      <p class="text-sm font-medium text-ink">Tidak ada transaksi pada periode ini</p>
      <p class="text-xs text-subtle mt-1">Ubah filter tanggal untuk melihat rincian harian lainnya.</p>
    </div>

    <div id="daily-table-wrap" class="hidden fe-admin-table-wrap">
      <table class="fe-admin-table">
        <thead>
          <tr>
            <th>Tanggal</th>
            <th class="text-right">Jumlah Transaksi</th>
            <th class="text-right">Total Pendapatan</th>
          </tr>
        </thead>
        <tbody id="daily-tbody"></tbody>
        <tfoot id="daily-tfoot">
          <tr>
            <td class="px-[18px] py-3.5 font-mono text-xs font-semibold uppercase tracking-wider text-subtle">Total Keseluruhan</td>
            <td id="daily-foot-count" class="px-[18px] py-3.5 text-right font-mono text-xs font-bold tabular-nums text-ink">0</td>
            <td id="daily-foot-total" class="px-[18px] py-3.5 text-right font-mono text-sm font-bold tabular-nums text-[#93C5FD]">Rp 0</td>
          </tr>
        </tfoot>
      </table>
    </div>
  </section>

</div>
