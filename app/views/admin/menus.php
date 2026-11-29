<?php
declare(strict_types=1);

/**
 * View kelola menu untuk administrator (FR-MENU-01..06) — Dark Editorial FooDase.
 * Variabel tersedia: $categories (array)
 */
?>
<div class="space-y-6">
  <!-- Header Halaman -->
  <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
    <div>
      <h2 class="font-ui text-2xl font-bold tracking-tight text-ink">Kelola Menu</h2>
      <p class="mt-1 text-sm text-subtle">Atur daftar produk, harga, foto, kategori, serta status ketersediaan menu.</p>
    </div>

    <button type="button" id="btn-add-menu" class="fe-btn-primary self-start sm:self-auto">
      <?= icon('plus', 'h-4 w-4') ?>
      <span>Tambah Menu</span>
    </button>
  </div>

  <!-- Toolbar Filter & Pencarian -->
  <div class="fe-admin-card p-4">
    <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
      <div class="relative flex-1">
        <span class="absolute inset-y-0 left-3.5 flex items-center pointer-events-none text-subtle">
          <?= icon('search', 'h-4 w-4') ?>
        </span>
        <input
          type="search"
          id="menu-search"
          placeholder="Cari nama menu atau deskripsi..."
          autocomplete="off"
          class="fe-admin-input h-10 w-full pl-10 pr-4"
        >
      </div>

      <div class="flex items-center gap-3">
        <?php
          $filterCatOptions = ['' => 'Semua Kategori'];
          foreach ($categories as $cat) {
              $filterCatOptions[(string) $cat['id']] = (string) $cat['name'];
          }
          echo \App\Core\View::partial('dropdown', [
              'id'      => 'menu-filter-category',
              'class'   => 'flex-1 sm:w-52',
              'size'    => 'md',
              'options' => $filterCatOptions,
          ]);
        ?>

        <span id="menu-total-pill" class="hidden sm:inline-flex fe-badge fe-badge--neutral font-mono">0 item</span>
      </div>
    </div>
  </div>

  <!-- Kontainer Tabel Menu -->
  <div class="fe-admin-card overflow-hidden">
    <!-- State Loading -->
    <div id="menu-loading" class="p-5 sm:p-6">
      <div class="space-y-3">
        <div class="h-10 rounded-lg fe-skeleton"></div>
        <div class="h-16 rounded-lg fe-skeleton"></div>
        <div class="h-16 rounded-lg fe-skeleton"></div>
        <div class="h-16 rounded-lg fe-skeleton"></div>
        <div class="h-16 rounded-lg fe-skeleton"></div>
      </div>
    </div>

    <!-- State Error -->
    <div id="menu-error" class="hidden py-14 px-6 text-center space-y-3">
      <p class="text-sm font-medium text-danger" id="menu-error-message">Gagal memuat daftar menu.</p>
      <button type="button" id="btn-retry-menu" class="fe-btn-secondary fe-btn-sm">
        Coba Lagi
      </button>
    </div>

    <!-- State Kosong -->
    <div id="menu-empty" class="hidden py-16 px-6 text-center space-y-3">
      <span class="fe-admin-kpi-icon mx-auto"><?= icon('menus', 'h-5 w-5') ?></span>
      <div>
        <p class="text-sm font-semibold text-ink">Belum ada menu yang ditemukan</p>
        <p class="text-xs text-subtle mt-1">Tambahkan menu baru atau ubah kata kunci pencarian Anda.</p>
      </div>
      <button type="button" id="btn-empty-add" class="fe-btn-primary fe-btn-sm">
        <?= icon('plus', 'h-3.5 w-3.5') ?>
        <span>Tambah Menu Pertama</span>
      </button>
    </div>

    <!-- Tabel Data -->
    <div id="menu-table-wrapper" class="hidden fe-admin-table-wrap">
      <table class="fe-admin-table">
        <thead>
          <tr>
            <th class="w-20">Foto</th>
            <th>Nama Menu</th>
            <th class="w-40">Kategori</th>
            <th class="w-36 text-right">Harga</th>
            <th class="w-36 text-center">Ketersediaan</th>
            <th class="w-44 text-right">Aksi</th>
          </tr>
        </thead>
        <tbody id="menu-table-body"></tbody>
      </table>
    </div>

    <!-- Paginasi -->
    <div id="menu-pagination" class="hidden border-t border-white/[0.07] px-5 py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
      <span id="menu-pagination-info" class="text-xs font-mono text-subtle"></span>
      <div class="flex flex-wrap items-center gap-1.5" id="menu-pagination-btns"></div>
    </div>
  </div>
</div>

<!-- ===== MODAL FORM TAMBAH / EDIT MENU ===== -->
<div id="modal-menu-form" class="fixed inset-0 z-50 hidden overflow-y-auto" role="dialog" aria-modal="true">
  <div class="fe-admin-modal-backdrop" data-modal-dismiss></div>

  <div class="flex min-h-full items-end sm:items-center justify-center p-0 sm:p-4">
    <div class="fe-admin-modal-panel sm:max-w-lg rounded-t-2xl sm:rounded-2xl max-h-[92vh] overflow-y-auto">
      <div class="w-10 h-1 bg-white/15 rounded-full mx-auto mt-3 mb-1 sm:hidden"></div>

      <!-- Header Modal -->
      <div class="flex items-center justify-between px-6 py-4 border-b border-white/[0.08]">
        <h3 id="modal-menu-title" class="font-ui text-lg font-bold tracking-tight text-ink">Tambah Menu</h3>
        <button
          type="button"
          class="fe-sidebar-toggle-btn"
          data-modal-dismiss
          aria-label="Tutup"
        >
          <?= icon('close', 'h-4 w-4') ?>
        </button>
      </div>

      <!-- Form -->
      <form id="form-menu" novalidate enctype="multipart/form-data" class="px-6 py-5 space-y-4">
        <input type="hidden" id="menu-id" name="id" value="">

        <!-- Alert Error Global -->
        <div id="form-menu-alert" class="hidden fe-alert-danger p-3 text-xs font-medium flex items-center gap-2">
          <?= icon('alert-circle', 'h-4 w-4 shrink-0') ?>
          <span id="form-menu-alert-message"></span>
        </div>

        <!-- Preview Foto -->
        <div>
          <label class="block text-xs font-medium text-[#BCBCB6] mb-2">
            Foto Menu <span class="text-subtle font-normal">(opsional, JPG/PNG/WebP maks. 2 MB)</span>
          </label>
          <div class="flex items-center gap-4 p-3 rounded-xl bg-[#151512] border border-white/[0.07]">
            <div class="w-20 h-20 rounded-xl overflow-hidden border border-white/[0.1] shrink-0 bg-[#1C1C18]">
              <img
                id="menu-img-preview"
                src="<?= e(url('assets/img/placeholder-menu.svg')) ?>"
                alt="Preview foto menu"
                class="w-full h-full object-cover"
              >
            </div>
            <div class="flex-1 min-w-0">
              <label for="menu-image" class="fe-btn-secondary fe-btn-sm inline-flex">
                <?= icon('image', 'h-3.5 w-3.5') ?>
                <span>Pilih Foto</span>
              </label>
              <input
                type="file"
                id="menu-image"
                name="image"
                accept="image/jpeg,image/png,image/webp"
                class="sr-only"
              >
              <p id="menu-image-name" class="mt-2 text-xs text-subtle truncate">Belum ada foto dipilih</p>
              <p id="error-menu-image" class="hidden mt-1 text-xs font-medium text-danger"></p>
            </div>
          </div>
        </div>

        <!-- Nama Menu -->
        <div>
          <label for="menu-name" class="block text-xs font-medium text-[#BCBCB6] mb-1.5">
            Nama Menu <span class="text-danger">*</span>
          </label>
          <input
            type="text"
            id="menu-name"
            name="name"
            maxlength="100"
            class="fe-admin-input h-11 w-full px-3.5"
            placeholder="Contoh: Es Kopi Susu Gula Aren"
          >
          <p id="error-menu-name" class="hidden mt-1 text-xs font-medium text-danger"></p>
        </div>

        <!-- Grid Kategori & Harga -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div>
            <label for="menu-category" class="block text-xs font-medium text-[#BCBCB6] mb-1.5">
              Kategori <span class="text-danger">*</span>
            </label>
            <?php
              $formCatOptions = ['' => '-- Pilih Kategori --'];
              foreach ($categories as $cat) {
                  $formCatOptions[(string) $cat['id']] = (string) $cat['name'];
              }
              echo \App\Core\View::partial('dropdown', [
                  'id'      => 'menu-category',
                  'name'    => 'category_id',
                  'class'   => 'w-full',
                  'size'    => 'md-lg',
                  'options' => $formCatOptions,
              ]);
            ?>
            <p id="error-menu-category" class="hidden mt-1 text-xs font-medium text-danger"></p>
          </div>

          <div>
            <label for="menu-price" class="block text-xs font-medium text-[#BCBCB6] mb-1.5">
              Harga (Rp) <span class="text-danger">*</span>
            </label>
            <input
              type="number"
              id="menu-price"
              name="price"
              min="1"
              max="10000000"
              step="500"
              class="fe-admin-input h-11 w-full px-3.5 font-mono tabular-nums"
              placeholder="25000"
            >
            <p id="error-menu-price" class="hidden mt-1 text-xs font-medium text-danger"></p>
          </div>
        </div>

        <!-- Deskripsi -->
        <div>
          <label for="menu-description" class="block text-xs font-medium text-[#BCBCB6] mb-1.5">
            Deskripsi <span class="text-subtle font-normal">(opsional, maks. 500 karakter)</span>
          </label>
          <textarea
            id="menu-description"
            name="description"
            rows="3"
            maxlength="500"
            class="fe-admin-input w-full px-3.5 py-2.5 resize-none"
            placeholder="Deskripsi singkat cita rasa atau komposisi menu..."
          ></textarea>
          <p id="error-menu-description" class="hidden mt-1 text-xs font-medium text-danger"></p>
        </div>

        <!-- Status Tersedia -->
        <div class="flex items-center justify-between gap-4 rounded-xl bg-[#151512] border border-white/[0.07] px-4 py-3">
          <div>
            <p class="text-sm font-medium text-ink">Tersedia untuk dipesan</p>
            <p class="text-xs text-subtle">Nonaktifkan sementara apabila stok bahan habis</p>
          </div>
          <label class="fe-switch">
            <input type="checkbox" id="menu-available" aria-label="Menu tersedia" name="is_available" value="1" checked class="sr-only">
            <span class="fe-switch-track"></span>
            <span class="fe-switch-thumb"></span>
          </label>
        </div>

        <!-- Tombol Aksi -->
        <div class="pt-3 border-t border-white/[0.08] flex flex-col-reverse sm:flex-row sm:justify-end gap-2.5">
          <button type="button" class="fe-btn-secondary h-11 px-5" data-modal-dismiss>
            Batal
          </button>
          <button type="submit" id="btn-save-menu" class="fe-btn-primary h-11 px-6">
            Simpan Menu
          </button>
        </div>
      </form>
    </div>
  </div>
</div>
