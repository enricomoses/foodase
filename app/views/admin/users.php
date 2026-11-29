<?php
declare(strict_types=1);

/**
 * View kelola akun kasir untuk administrator (FR-USER-01..04, BR-15) — Dark Editorial FooDase.
 */
?>
<div class="space-y-6">
  <!-- Header Halaman -->
  <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
    <div>
      <h2 class="font-ui text-2xl font-bold tracking-tight text-ink">Kelola Akun Kasir</h2>
      <p class="mt-1 text-sm text-subtle">Atur akun staf kasir, kredensial login, serta kontrol status akses aktif.</p>
    </div>

    <button type="button" id="btn-add-user" class="fe-btn-primary self-start sm:self-auto">
      <?= icon('plus', 'h-4 w-4') ?>
      <span>Tambah Kasir</span>
    </button>
  </div>

  <!-- Ringkasan Akun -->
  <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
    <div class="fe-admin-kpi">
      <div class="flex items-start justify-between gap-3">
        <p class="text-[11px] font-mono font-semibold uppercase tracking-wider text-subtle">Total Kasir</p>
        <span class="fe-admin-kpi-icon fe-admin-kpi-icon--azure"><?= icon('users', 'h-[18px] w-[18px]') ?></span>
      </div>
      <div id="user-stat-total" class="font-ui text-2xl font-bold tracking-tight text-ink tabular-nums">—</div>
    </div>

    <div class="fe-admin-kpi">
      <div class="flex items-start justify-between gap-3">
        <p class="text-[11px] font-mono font-semibold uppercase tracking-wider text-subtle">Akun Aktif</p>
        <span class="fe-admin-kpi-icon fe-admin-kpi-icon--emerald"><?= icon('check', 'h-[18px] w-[18px]') ?></span>
      </div>
      <div id="user-stat-active" class="font-ui text-2xl font-bold tracking-tight text-ink tabular-nums">—</div>
    </div>

    <div class="fe-admin-kpi">
      <div class="flex items-start justify-between gap-3">
        <p class="text-[11px] font-mono font-semibold uppercase tracking-wider text-subtle">Akun Nonaktif</p>
        <span class="fe-admin-kpi-icon"><?= icon('shield', 'h-[18px] w-[18px]') ?></span>
      </div>
      <div id="user-stat-inactive" class="font-ui text-2xl font-bold tracking-tight text-ink tabular-nums">—</div>
    </div>
  </div>

  <!-- Kontainer Tabel Kasir -->
  <div class="fe-admin-card overflow-hidden">
    <!-- State Loading -->
    <div id="users-loading" class="p-5 sm:p-6">
      <div class="space-y-3">
        <div class="h-10 rounded-lg fe-skeleton"></div>
        <div class="h-12 rounded-lg fe-skeleton"></div>
        <div class="h-12 rounded-lg fe-skeleton"></div>
        <div class="h-12 rounded-lg fe-skeleton"></div>
      </div>
    </div>

    <!-- State Error -->
    <div id="users-error" class="hidden py-14 px-6 text-center space-y-3">
      <p class="text-sm font-medium text-danger" id="users-error-message">Gagal memuat daftar kasir.</p>
      <button type="button" id="btn-retry-users" class="fe-btn-secondary fe-btn-sm">
        Coba Lagi
      </button>
    </div>

    <!-- State Kosong -->
    <div id="users-empty" class="hidden py-16 px-6 text-center space-y-3">
      <span class="fe-admin-kpi-icon mx-auto"><?= icon('users', 'h-5 w-5') ?></span>
      <div>
        <p class="text-sm font-semibold text-ink">Belum ada akun kasir terdaftar</p>
        <p class="text-xs text-subtle mt-1">Tambahkan akun kasir pertama untuk mengoperasikan POS dan antrean pesanan.</p>
      </div>
      <button type="button" id="btn-empty-add-user" class="fe-btn-primary fe-btn-sm">
        <?= icon('plus', 'h-3.5 w-3.5') ?>
        <span>Tambah Kasir Pertama</span>
      </button>
    </div>

    <!-- Tabel Data -->
    <div id="users-table-wrapper" class="hidden fe-admin-table-wrap">
      <table class="fe-admin-table">
        <thead>
          <tr>
            <th>Nama Lengkap</th>
            <th class="w-44">Username</th>
            <th class="w-40 text-center">Status Akses</th>
            <th class="w-48">Login Terakhir</th>
            <th class="w-56 text-right">Aksi</th>
          </tr>
        </thead>
        <tbody id="users-table-body"></tbody>
      </table>
    </div>
  </div>
</div>

<!-- ========================================== -->
<!-- MODAL TAMBAH KASIR                         -->
<!-- ========================================== -->
<div id="modal-create-user" class="fixed inset-0 z-50 hidden overflow-y-auto" role="dialog" aria-modal="true">
  <div class="fe-admin-modal-backdrop" data-modal-dismiss></div>

  <div class="flex min-h-full items-end sm:items-center justify-center p-0 sm:p-4">
    <div class="fe-admin-modal-panel sm:max-w-md rounded-t-2xl sm:rounded-2xl max-h-[92vh] overflow-y-auto">
      <div class="w-10 h-1 bg-white/15 rounded-full mx-auto mt-3 mb-1 sm:hidden"></div>

      <div class="flex items-center justify-between px-6 py-4 border-b border-white/[0.08]">
        <h3 class="font-ui text-lg font-bold tracking-tight text-ink">Tambah Akun Kasir</h3>
        <button type="button" class="fe-sidebar-toggle-btn" data-modal-dismiss aria-label="Tutup">
          <?= icon('close', 'h-4 w-4') ?>
        </button>
      </div>

      <form id="form-create-user" novalidate class="px-6 py-5 space-y-4">
        <div id="create-user-alert" class="hidden fe-alert-danger p-3 text-xs font-medium flex items-center gap-2">
          <?= icon('alert-circle', 'h-4 w-4 shrink-0') ?>
          <span id="create-user-alert-message"></span>
        </div>

        <div>
          <label for="create-name" class="block text-xs font-medium text-[#BCBCB6] mb-1.5">
            Nama Lengkap <span class="text-danger">*</span>
          </label>
          <input
            type="text"
            id="create-name"
            name="name"
            required
            maxlength="100"
            class="fe-admin-input h-11 w-full px-3.5"
            placeholder="Contoh: Budi Santoso"
          >
          <p id="error-create-name" class="hidden mt-1 text-xs font-medium text-danger"></p>
        </div>

        <div>
          <label for="create-username" class="block text-xs font-medium text-[#BCBCB6] mb-1.5">
            Username <span class="text-danger">*</span>
          </label>
          <input
            type="text"
            id="create-username"
            name="username"
            required
            maxlength="30"
            class="fe-admin-input h-11 w-full px-3.5 font-mono"
            placeholder="budi_kasir"
          >
          <p class="mt-1.5 text-xs text-subtle">4–30 karakter, hanya huruf, angka, dan underscore (_).</p>
          <p id="error-create-username" class="hidden mt-1 text-xs font-medium text-danger"></p>
        </div>

        <?= \App\Core\View::partial('password-checklist', ['prefix' => 'create', 'inputId' => 'create-password']) ?>

        <div class="pt-3 border-t border-white/[0.08] flex flex-col-reverse sm:flex-row sm:justify-end gap-2.5">
          <button type="button" class="fe-btn-secondary h-11 px-5" data-modal-dismiss>
            Batal
          </button>
          <button type="submit" id="btn-submit-create" disabled class="fe-btn-primary h-11 px-6">
            Simpan Kasir
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- ========================================== -->
<!-- MODAL EDIT KASIR (Nama & Status Aktif)     -->
<!-- ========================================== -->
<div id="modal-edit-user" class="fixed inset-0 z-50 hidden overflow-y-auto" role="dialog" aria-modal="true">
  <div class="fe-admin-modal-backdrop" data-modal-dismiss></div>

  <div class="flex min-h-full items-end sm:items-center justify-center p-0 sm:p-4">
    <div class="fe-admin-modal-panel sm:max-w-md rounded-t-2xl sm:rounded-2xl max-h-[92vh] overflow-y-auto">
      <div class="w-10 h-1 bg-white/15 rounded-full mx-auto mt-3 mb-1 sm:hidden"></div>

      <div class="flex items-center justify-between px-6 py-4 border-b border-white/[0.08]">
        <h3 class="font-ui text-lg font-bold tracking-tight text-ink">Edit Akun Kasir</h3>
        <button type="button" class="fe-sidebar-toggle-btn" data-modal-dismiss aria-label="Tutup">
          <?= icon('close', 'h-4 w-4') ?>
        </button>
      </div>

      <form id="form-edit-user" novalidate class="px-6 py-5 space-y-4">
        <input type="hidden" id="edit-id" name="id" value="">

        <div id="edit-user-alert" class="hidden fe-alert-danger p-3 text-xs font-medium flex items-center gap-2">
          <?= icon('alert-circle', 'h-4 w-4 shrink-0') ?>
          <span id="edit-user-alert-message"></span>
        </div>

        <div>
          <label class="block text-xs font-medium text-[#BCBCB6] mb-1.5">Username</label>
          <input
            type="text"
            id="edit-username"
            disabled
            class="fe-admin-input h-11 w-full px-3.5 font-mono"
          >
        </div>

        <div>
          <label for="edit-name" class="block text-xs font-medium text-[#BCBCB6] mb-1.5">
            Nama Lengkap <span class="text-danger">*</span>
          </label>
          <input
            type="text"
            id="edit-name"
            name="name"
            required
            maxlength="100"
            class="fe-admin-input h-11 w-full px-3.5"
          >
          <p id="error-edit-name" class="hidden mt-1 text-xs font-medium text-danger"></p>
        </div>

        <div class="pt-1">
          <div class="flex items-center justify-between gap-4 rounded-xl border border-white/[0.08] bg-[#151512] p-3.5">
            <div>
              <p class="text-sm font-medium text-ink">Status Akun Aktif</p>
              <p class="text-xs text-subtle">Izinkan akun kasir ini masuk ke portal staf.</p>
            </div>
            <label class="fe-switch">
              <input type="checkbox" id="edit-is-active" aria-label="Status akun aktif" name="is_active" class="sr-only">
              <span class="fe-switch-track fe-switch-track--emerald"></span>
              <span class="fe-switch-thumb"></span>
            </label>
          </div>
        </div>

        <div class="pt-3 border-t border-white/[0.08] flex flex-col-reverse sm:flex-row sm:justify-end gap-2.5">
          <button type="button" class="fe-btn-secondary h-11 px-5" data-modal-dismiss>
            Batal
          </button>
          <button type="submit" id="btn-submit-edit" class="fe-btn-primary h-11 px-6">
            Simpan Perubahan
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- ========================================== -->
<!-- MODAL RESET PASSWORD                       -->
<!-- ========================================== -->
<div id="modal-reset-password" class="fixed inset-0 z-50 hidden overflow-y-auto" role="dialog" aria-modal="true">
  <div class="fe-admin-modal-backdrop" data-modal-dismiss></div>

  <div class="flex min-h-full items-end sm:items-center justify-center p-0 sm:p-4">
    <div class="fe-admin-modal-panel sm:max-w-md rounded-t-2xl sm:rounded-2xl max-h-[92vh] overflow-y-auto">
      <div class="w-10 h-1 bg-white/15 rounded-full mx-auto mt-3 mb-1 sm:hidden"></div>

      <div class="flex items-center justify-between px-6 py-4 border-b border-white/[0.08]">
        <div>
          <h3 class="font-ui text-lg font-bold tracking-tight text-ink">Reset Password</h3>
          <p id="reset-target-info" class="text-xs font-mono text-subtle mt-0.5"></p>
        </div>
        <button type="button" class="fe-sidebar-toggle-btn" data-modal-dismiss aria-label="Tutup">
          <?= icon('close', 'h-4 w-4') ?>
        </button>
      </div>

      <form id="form-reset-password" novalidate class="px-6 py-5 space-y-4">
        <input type="hidden" id="reset-id" name="id" value="">

        <div id="reset-user-alert" class="hidden fe-alert-danger p-3 text-xs font-medium flex items-center gap-2">
          <?= icon('alert-circle', 'h-4 w-4 shrink-0') ?>
          <span id="reset-user-alert-message"></span>
        </div>

        <?= \App\Core\View::partial('password-checklist', ['prefix' => 'reset', 'inputId' => 'reset-password-input']) ?>

        <div class="pt-3 border-t border-white/[0.08] flex flex-col-reverse sm:flex-row sm:justify-end gap-2.5">
          <button type="button" class="fe-btn-secondary h-11 px-5" data-modal-dismiss>
            Batal
          </button>
          <button type="submit" id="btn-submit-reset" disabled class="fe-btn-primary h-11 px-6">
            Reset Password
          </button>
        </div>
      </form>
    </div>
  </div>
</div>
