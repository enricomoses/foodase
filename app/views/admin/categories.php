<?php
declare(strict_types=1);

/**
 * View kelola kategori untuk administrator — Dark Editorial FooDase.
 */
?>
<div class="space-y-6">
  <!-- Header Halaman -->
  <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
    <div>
      <h2 class="font-ui text-2xl font-bold tracking-tight text-ink">Kelola Kategori</h2>
      <p class="mt-1 text-sm text-subtle">Atur pengelompokan kategori menu dan urutan tampilannya di katalog pelanggan.</p>
    </div>

    <button type="button" id="btn-add-category" class="fe-btn-primary self-start sm:self-auto">
      <?= icon('plus', 'h-4 w-4') ?>
      <span>Tambah Kategori</span>
    </button>
  </div>

  <!-- Ringkasan Singkat Kategori -->
  <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
    <div class="fe-admin-kpi">
      <div class="flex items-start justify-between gap-3">
        <p class="text-[11px] font-mono font-semibold uppercase tracking-wider text-subtle">Total Kategori</p>
        <span class="fe-admin-kpi-icon fe-admin-kpi-icon--azure"><?= icon('categories', 'h-[18px] w-[18px]') ?></span>
      </div>
      <div id="cat-stat-total" class="font-ui text-2xl font-bold tracking-tight text-ink tabular-nums">—</div>
    </div>

    <div class="fe-admin-kpi">
      <div class="flex items-start justify-between gap-3">
        <p class="text-[11px] font-mono font-semibold uppercase tracking-wider text-subtle">Menu Terhubung</p>
        <span class="fe-admin-kpi-icon"><?= icon('menus', 'h-[18px] w-[18px]') ?></span>
      </div>
      <div id="cat-stat-menus" class="font-ui text-2xl font-bold tracking-tight text-ink tabular-nums">—</div>
    </div>
  </div>

  <!-- Kontainer Tabel Kategori -->
  <div class="fe-admin-card overflow-hidden">
    <!-- State Loading -->
    <div id="category-loading" class="p-5 sm:p-6">
      <div class="space-y-3">
        <div class="h-10 rounded-lg fe-skeleton"></div>
        <div class="h-12 rounded-lg fe-skeleton"></div>
        <div class="h-12 rounded-lg fe-skeleton"></div>
        <div class="h-12 rounded-lg fe-skeleton"></div>
      </div>
    </div>

    <!-- State Error -->
    <div id="category-error" class="hidden py-14 px-6 text-center space-y-3">
      <p class="text-sm font-medium text-danger" id="category-error-message">Gagal memuat daftar kategori.</p>
      <button type="button" id="btn-retry-load" class="fe-btn-secondary fe-btn-sm">
        Coba Lagi
      </button>
    </div>

    <!-- State Kosong -->
    <div id="category-empty" class="hidden py-16 px-6 text-center space-y-3">
      <span class="fe-admin-kpi-icon mx-auto"><?= icon('categories', 'h-5 w-5') ?></span>
      <div>
        <p class="text-sm font-semibold text-ink">Belum ada kategori yang dibuat</p>
        <p class="text-xs text-subtle mt-1">Buat kategori pertama untuk mulai mengelompokkan daftar menu kafe.</p>
      </div>
      <button type="button" class="btn-trigger-add fe-btn-primary fe-btn-sm">
        <?= icon('plus', 'h-3.5 w-3.5') ?>
        <span>Tambah Kategori Pertama</span>
      </button>
    </div>

    <!-- Tabel Data -->
    <div id="category-table-wrapper" class="hidden fe-admin-table-wrap">
      <table class="fe-admin-table">
        <thead>
          <tr>
            <th class="w-28">Urutan</th>
            <th>Nama Kategori</th>
            <th class="w-40 text-center">Jumlah Menu</th>
            <th class="w-44 text-right">Aksi</th>
          </tr>
        </thead>
        <tbody id="category-table-body"></tbody>
      </table>
    </div>
  </div>
</div>

<!-- Modal Form Tambah / Edit Kategori -->
<div id="modal-category-form" class="fixed inset-0 z-50 hidden overflow-y-auto" role="dialog" aria-modal="true">
  <div class="fe-admin-modal-backdrop" data-modal-dismiss></div>

  <div class="flex min-h-full items-end sm:items-center justify-center p-0 sm:p-4">
    <div class="fe-admin-modal-panel sm:max-w-md rounded-t-2xl sm:rounded-2xl max-h-[90vh] overflow-y-auto">
      <div class="w-10 h-1 bg-white/15 rounded-full mx-auto mt-3 mb-1 sm:hidden"></div>

      <div class="flex items-center justify-between px-6 py-4 border-b border-white/[0.08]">
        <h3 id="modal-category-title" class="font-ui text-lg font-bold tracking-tight text-ink">Tambah Kategori</h3>
        <button type="button" class="fe-sidebar-toggle-btn" data-modal-dismiss aria-label="Tutup">
          <?= icon('close', 'h-4 w-4') ?>
        </button>
      </div>

      <form id="form-category" novalidate class="px-6 py-5 space-y-4">
        <input type="hidden" id="category-id" name="id" value="">

        <div id="form-category-alert" class="hidden fe-alert-danger p-3 text-xs font-medium flex items-center gap-2">
          <?= icon('alert-circle', 'h-4 w-4 shrink-0') ?>
          <span id="form-category-alert-message"></span>
        </div>

        <div>
          <label for="category-name" class="block text-xs font-medium text-[#BCBCB6] mb-1.5">
            Nama Kategori <span class="text-danger">*</span>
          </label>
          <input
            type="text"
            id="category-name"
            name="name"
            required
            maxlength="60"
            class="fe-admin-input h-11 w-full px-3.5"
            placeholder="Contoh: Kopi, Non-Kopi, Camilan"
          >
          <p id="error-category-name" class="hidden mt-1 text-xs font-medium text-danger"></p>
        </div>

        <div>
          <label for="category-sort-order" class="block text-xs font-medium text-[#BCBCB6] mb-1.5">
            Urutan Tampilan
          </label>
          <input
            type="number"
            id="category-sort-order"
            name="sort_order"
            min="0"
            step="1"
            value="0"
            class="fe-admin-input h-11 w-full px-3.5 font-mono tabular-nums"
            placeholder="0"
          >
          <p class="mt-1.5 text-xs text-subtle">Angka lebih kecil akan tampil lebih awal pada katalog.</p>
          <p id="error-category-sort-order" class="hidden mt-1 text-xs font-medium text-danger"></p>
        </div>

        <div class="pt-3 border-t border-white/[0.08] flex flex-col-reverse sm:flex-row sm:justify-end gap-2.5">
          <button type="button" class="fe-btn-secondary h-11 px-5" data-modal-dismiss>
            Batal
          </button>
          <button type="submit" id="btn-save-category" class="fe-btn-primary h-11 px-6">
            Simpan Kategori
          </button>
        </div>
      </form>
    </div>
  </div>
</div>
