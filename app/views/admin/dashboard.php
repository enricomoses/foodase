<?php
declare(strict_types=1);

/**
 * View: Dashboard Admin (FR-RPT-06) — Dark Editorial FooDase.
 * Data hari ini dimuat via AJAX oleh admin-dashboard.js.
 * Variabel: $name.
 */
?>
<div
  id="admin-dashboard-root"
  class="space-y-6"
  data-api-summary="<?= e(url('api/reports/summary.php')) ?>"
  data-api-best-sellers="<?= e(url('api/reports/best-sellers.php')) ?>"
  data-api-daily="<?= e(url('api/reports/daily.php')) ?>"
>

  <!-- Page Header -->
  <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
    <div class="space-y-1">
      <div class="inline-flex items-center gap-2 text-xs font-mono text-subtle">
        <?= icon('calendar', 'h-3.5 w-3.5 text-[#93C5FD]') ?>
        <span id="dash-date-text">—</span>
      </div>
      <h2 class="font-ui text-2xl sm:text-[28px] font-bold tracking-tight text-ink leading-tight">
        Halo, <?= e($name ?? 'Administrator') ?>
      </h2>
      <p class="text-sm text-subtle">
        Ringkasan performa penjualan dan antrean operasional kafe hari ini.
      </p>
    </div>

    <div class="flex flex-wrap items-center gap-2.5 shrink-0">
      <a href="<?= e(url('cashier/pos.php')) ?>" class="fe-btn-secondary">
        <?= icon('pos', 'h-4 w-4') ?>
        <span>Buka POS</span>
      </a>
      <a href="<?= e(url('admin/reports.php')) ?>" class="fe-btn-primary">
        <?= icon('reports', 'h-4 w-4') ?>
        <span>Laporan Lengkap</span>
      </a>
    </div>
  </div>

  <!-- State Error Alert -->
  <div id="dash-error" class="hidden fe-alert-danger p-4 text-sm flex flex-col sm:flex-row sm:items-center justify-between gap-3" role="alert">
    <div class="flex items-center gap-2.5">
      <?= icon('alert-circle', 'h-4 w-4 shrink-0') ?>
      <span id="dash-error-text">Gagal memuat data dashboard.</span>
    </div>
    <button type="button" id="btn-dash-retry" class="fe-btn-danger-solid fe-btn-sm self-start sm:self-auto">
      Coba Lagi
    </button>
  </div>

  <!-- 4 KPI Ringkasan Hari Ini -->
  <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
    <!-- KPI 1: Pendapatan Hari Ini -->
    <div class="fe-admin-kpi">
      <div class="flex items-start justify-between gap-3">
        <p class="text-[11px] font-mono font-semibold uppercase tracking-wider text-subtle">Pendapatan Hari Ini</p>
        <span class="fe-admin-kpi-icon fe-admin-kpi-icon--azure">
          <?= icon('wallet', 'h-[18px] w-[18px]') ?>
        </span>
      </div>
      <div>
        <div id="dash-today-revenue" class="font-ui text-2xl font-bold tracking-tight text-ink tabular-nums">
          <span class="inline-block h-7 w-32 rounded-md fe-skeleton"></span>
        </div>
        <p class="mt-1 text-xs text-subtle">Total transaksi lunas hari ini</p>
      </div>
    </div>

    <!-- KPI 2: Transaksi Lunas -->
    <div class="fe-admin-kpi">
      <div class="flex items-start justify-between gap-3">
        <p class="text-[11px] font-mono font-semibold uppercase tracking-wider text-subtle">Transaksi Lunas</p>
        <span class="fe-admin-kpi-icon fe-admin-kpi-icon--emerald">
          <?= icon('receipt', 'h-[18px] w-[18px]') ?>
        </span>
      </div>
      <div>
        <div id="dash-today-count" class="font-ui text-2xl font-bold tracking-tight text-ink tabular-nums">
          <span class="inline-block h-7 w-24 rounded-md fe-skeleton"></span>
        </div>
        <p class="mt-1 text-xs text-subtle">Pembayaran terkonfirmasi</p>
      </div>
    </div>

    <!-- KPI 3: Belum Dibayar -->
    <div class="fe-admin-kpi">
      <div class="flex items-start justify-between gap-3">
        <p class="text-[11px] font-mono font-semibold uppercase tracking-wider text-subtle">Belum Dibayar</p>
        <span class="fe-admin-kpi-icon fe-admin-kpi-icon--amber">
          <?= icon('clock', 'h-[18px] w-[18px]') ?>
        </span>
      </div>
      <div>
        <div id="dash-today-unpaid" class="font-ui text-2xl font-bold tracking-tight text-ink tabular-nums">
          <span class="inline-block h-7 w-20 rounded-md fe-skeleton"></span>
        </div>
        <p class="mt-1 text-xs text-subtle">Menunggu pembayaran kasir</p>
      </div>
    </div>

    <!-- KPI 4: Sedang Diproses -->
    <div class="fe-admin-kpi">
      <div class="flex items-start justify-between gap-3">
        <p class="text-[11px] font-mono font-semibold uppercase tracking-wider text-subtle">Sedang Diproses</p>
        <span class="fe-admin-kpi-icon">
          <?= icon('orders', 'h-[18px] w-[18px]') ?>
        </span>
      </div>
      <div>
        <div id="dash-today-processing" class="font-ui text-2xl font-bold tracking-tight text-ink tabular-nums">
          <span class="inline-block h-7 w-20 rounded-md fe-skeleton"></span>
        </div>
        <p class="mt-1 text-xs text-subtle">Sedang disiapkan dapur</p>
      </div>
    </div>
  </div>

  <!-- Chart Pendapatan 7 Hari Terakhir -->
  <section class="fe-admin-card p-5 sm:p-6 space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
      <div>
        <h3 class="font-ui text-base sm:text-lg font-bold tracking-tight text-ink">Pendapatan 7 Hari Terakhir</h3>
        <p class="text-xs text-subtle mt-0.5">Tren pendapatan harian dari seluruh pembayaran berstatus lunas</p>
      </div>
      <div id="dash-chart-total" class="hidden sm:text-right px-3.5 py-2 rounded-lg bg-[#151512] border border-white/[0.07]">
        <p class="text-[10.5px] font-mono uppercase tracking-wider text-subtle">Akumulasi 7 Hari</p>
        <p class="font-mono text-base font-bold text-[#93C5FD] tabular-nums mt-0.5" id="dash-chart-total-val">—</p>
      </div>
    </div>

    <!-- Skeleton Chart -->
    <div id="dash-chart-loading" class="h-56 rounded-xl fe-skeleton"></div>

    <!-- State Kosong Chart -->
    <div id="dash-chart-empty" class="hidden h-56 rounded-xl border border-dashed border-white/[0.08] bg-[#151512] flex flex-col items-center justify-center text-center px-4">
      <span class="fe-admin-kpi-icon mb-2.5"><?= icon('reports', 'h-5 w-5') ?></span>
      <p class="text-sm font-semibold text-ink">Belum ada transaksi 7 hari terakhir</p>
      <p class="text-xs text-subtle mt-1">Grafik pendapatan harian akan muncul otomatis setelah pembayaran dicatat.</p>
    </div>

    <!-- Canvas Chart -->
    <div id="dash-chart-wrap" class="hidden revenue-chart-wrap relative" style="height:230px">
      <canvas id="dash-revenue-chart"></canvas>
      <div id="dash-chart-tooltip" class="fe-chart-tooltip hidden"></div>
    </div>
  </section>

  <!-- Grid Bawah: 5 Menu Terlaris & Aksi Cepat -->
  <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

    <!-- Kolom Kiri (7 Kolom): 5 Menu Terlaris Hari Ini -->
    <section class="lg:col-span-7 fe-admin-card overflow-hidden">
      <div class="px-5 sm:px-6 py-4 border-b border-white/[0.07] flex items-center justify-between gap-3">
        <div>
          <h3 class="font-ui text-base font-bold tracking-tight text-ink">5 Menu Terlaris Hari Ini</h3>
          <p class="text-xs text-subtle mt-0.5">Peringkat item berdasarkan kuantitas terjual</p>
        </div>
        <a href="<?= e(url('admin/menus.php')) ?>" class="text-xs font-medium text-[#93C5FD] hover:text-white transition-colors shrink-0">
          Kelola Menu
        </a>
      </div>

      <!-- Loading Skeleton 5 Menu -->
      <div id="dash-bestsellers-loading" class="p-5 sm:p-6 space-y-3">
        <?php for ($i = 0; $i < 5; $i++): ?>
          <div class="h-10 rounded-lg fe-skeleton"></div>
        <?php endfor; ?>
      </div>

      <!-- State Kosong -->
      <div id="dash-bestsellers-empty" class="hidden py-14 px-6 text-center">
        <p class="text-sm font-medium text-ink">Belum ada penjualan hari ini</p>
        <p class="text-xs text-subtle mt-1">Daftar menu terlaris akan tampil setelah pesanan hari ini dibayar.</p>
      </div>

      <!-- Tabel 5 Menu -->
      <div id="dash-bestsellers-content" class="hidden fe-admin-table-wrap">
        <table class="fe-admin-table">
          <thead>
            <tr>
              <th class="w-12">#</th>
              <th>Menu</th>
              <th class="text-right">Terjual</th>
              <th class="text-right">Pendapatan</th>
            </tr>
          </thead>
          <tbody id="dash-bestsellers-tbody"></tbody>
        </table>
      </div>
    </section>

    <!-- Kolom Kanan (5 Kolom): Aksi Cepat -->
    <section class="lg:col-span-5 fe-admin-card p-5 sm:p-6 space-y-4">
      <div>
        <h3 class="font-ui text-base font-bold tracking-tight text-ink">Aksi Cepat</h3>
        <p class="text-xs text-subtle mt-0.5">Pintasan langsung ke modul operasional kafe</p>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-1 gap-2.5">
        <a href="<?= e(url('cashier/pos.php')) ?>" class="fe-quick-link group">
          <div class="flex items-center gap-3 min-w-0">
            <span class="fe-quick-link-icon"><?= icon('pos', 'h-[18px] w-[18px]') ?></span>
            <div class="min-w-0">
              <p class="text-sm font-semibold text-ink truncate">Buka POS Kasir</p>
              <p class="text-xs text-subtle truncate">Input pesanan langsung di konter</p>
            </div>
          </div>
          <span class="text-subtle group-hover:text-ink group-hover:translate-x-0.5 transition-all shrink-0">
            <?= icon('chevron-right', 'h-4 w-4') ?>
          </span>
        </a>

        <a href="<?= e(url('admin/orders.php')) ?>" class="fe-quick-link group">
          <div class="flex items-center gap-3 min-w-0">
            <span class="fe-quick-link-icon"><?= icon('orders', 'h-[18px] w-[18px]') ?></span>
            <div class="min-w-0">
              <p class="text-sm font-semibold text-ink truncate">Antrean Pesanan</p>
              <p class="text-xs text-subtle truncate">Pantau pembayaran & status dapur</p>
            </div>
          </div>
          <span class="text-subtle group-hover:text-ink group-hover:translate-x-0.5 transition-all shrink-0">
            <?= icon('chevron-right', 'h-4 w-4') ?>
          </span>
        </a>

        <a href="<?= e(url('admin/menus.php')) ?>" class="fe-quick-link group">
          <div class="flex items-center gap-3 min-w-0">
            <span class="fe-quick-link-icon"><?= icon('menus', 'h-[18px] w-[18px]') ?></span>
            <div class="min-w-0">
              <p class="text-sm font-semibold text-ink truncate">Kelola Katalog Menu</p>
              <p class="text-xs text-subtle truncate">Tambah menu, ubah harga & stok</p>
            </div>
          </div>
          <span class="text-subtle group-hover:text-ink group-hover:translate-x-0.5 transition-all shrink-0">
            <?= icon('chevron-right', 'h-4 w-4') ?>
          </span>
        </a>

        <a href="<?= e(url('cashier/history.php')) ?>" class="fe-quick-link group">
          <div class="flex items-center gap-3 min-w-0">
            <span class="fe-quick-link-icon"><?= icon('history', 'h-[18px] w-[18px]') ?></span>
            <div class="min-w-0">
              <p class="text-sm font-semibold text-ink truncate">Riwayat Transaksi</p>
              <p class="text-xs text-subtle truncate">Cetak ulang struk & kelola void</p>
            </div>
          </div>
          <span class="text-subtle group-hover:text-ink group-hover:translate-x-0.5 transition-all shrink-0">
            <?= icon('chevron-right', 'h-4 w-4') ?>
          </span>
        </a>
      </div>
    </section>

  </div>

</div>
