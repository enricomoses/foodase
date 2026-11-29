<?php
declare(strict_types=1);

/**
 * View Login Portal Staf & Administrator — Dark Editorial FooDase.
 * Ditampilkan di dalam layouts/auth.php.
 */
$flashError = \App\Core\Session::get('auth_flash_error');
if ($flashError) {
    \App\Core\Session::forget('auth_flash_error');
}
?>
<div class="space-y-6">
  <!-- Tautan Kembali & Label Portal -->
  <div class="flex items-center justify-between gap-3">
    <a
      href="<?= e(url()) ?>"
      class="inline-flex items-center gap-1.5 text-xs font-medium text-subtle hover:text-ink transition-colors"
    >
      <?= icon('arrow-left', 'h-4 w-4') ?>
      <span data-i18n="back_to_menu"><?= e(__('back_to_menu')) ?></span>
    </a>
    <span class="fe-badge fe-badge--info font-mono uppercase tracking-wider text-[10.5px]" data-i18n="admin_portal_badge">
      <?= e(__('admin_portal_badge')) ?>
    </span>
  </div>

  <!-- Header Portal -->
  <div>
    <h1 class="font-ui text-2xl font-bold tracking-tight text-ink" style="text-transform:none;letter-spacing:-0.025em;" data-i18n="admin_login_title">
      <?= e(__('admin_login_title')) ?>
    </h1>
    <p class="mt-1.5 text-sm text-subtle" data-i18n="admin_login_subtitle">
      <?= e(__('admin_login_subtitle')) ?>
    </p>
  </div>

  <?php if ($flashError): ?>
    <div class="fe-alert-danger p-3.5 text-xs font-medium" role="alert">
      <div class="flex items-start gap-2.5">
        <?= icon('alert-circle', 'h-4 w-4 shrink-0 mt-0.5') ?>
        <span class="leading-snug"><?= e($flashError) ?></span>
      </div>
    </div>
  <?php endif; ?>

  <!-- Alert Error Dinamis -->
  <div id="admin-login-alert" class="hidden fe-alert-danger p-3.5 text-xs font-medium" role="alert">
    <div class="flex items-start gap-2.5">
      <?= icon('alert-circle', 'h-4 w-4 shrink-0 mt-0.5') ?>
      <span id="admin-login-alert-message" class="leading-snug"></span>
    </div>
  </div>

  <!-- Form Login Staf -->
  <form id="form-admin-login" action="<?= e(url('api/auth/login.php')) ?>" method="POST" novalidate autocomplete="off" class="space-y-4">
    <?= csrf_field() ?>
    <input type="hidden" name="scope" value="staff">

    <!-- Pilihan Peran Staf -->
    <div>
      <label class="block text-xs font-medium text-[#BCBCB6] mb-1.5" data-i18n="admin_login_role">
        <?= e(__('admin_login_role')) ?>
      </label>
      <input type="hidden" name="role" id="admin-login-role" value="cashier">
      <div class="grid grid-cols-2 gap-1.5 p-1 rounded-xl bg-[#151512] border border-white/[0.08]" id="staff-role-pill-group">
        <button
          type="button"
          class="staff-role-btn h-9 rounded-lg text-xs font-semibold transition-all bg-[#2563EB] text-white cursor-pointer"
          data-role="cashier"
          data-i18n="staff_cashier"
        >
          <?= e(__('staff_cashier')) ?>
        </button>
        <button
          type="button"
          class="staff-role-btn h-9 rounded-lg text-xs font-semibold text-subtle hover:text-ink transition-all cursor-pointer"
          data-role="admin"
          data-i18n="staff_admin"
        >
          <?= e(__('staff_admin')) ?>
        </button>
      </div>
    </div>

    <!-- Username -->
    <div>
      <label for="admin-username" class="block text-xs font-medium text-[#BCBCB6] mb-1.5" data-i18n="login_username">
        <?= e(__('login_username')) ?>
      </label>
      <input
        type="text"
        id="admin-username"
        name="username"
        autocomplete="off"
        autofocus
        class="fe-admin-input h-11 w-full px-3.5"
        placeholder="<?= e(__('login_username')) ?>"
        data-i18n-placeholder="login_username"
      >
      <p id="error-admin-username" class="hidden mt-1 text-xs font-medium text-danger"></p>
    </div>

    <!-- Password -->
    <div>
      <label for="admin-password" class="block text-xs font-medium text-[#BCBCB6] mb-1.5" data-i18n="login_password">
        <?= e(__('login_password')) ?>
      </label>
      <div class="relative">
        <input
          type="password"
          id="admin-password"
          name="password"
          autocomplete="current-password"
          class="fe-admin-input h-11 w-full px-3.5 pr-11"
          placeholder="<?= e(__('login_password')) ?>"
          data-i18n-placeholder="login_password"
        >
        <button
          type="button"
          class="btn-toggle-pw absolute right-2 top-1/2 -translate-y-1/2 h-8 w-8 rounded-md flex items-center justify-center text-subtle hover:text-ink hover:bg-white/[0.06] focus:outline-none cursor-pointer transition-colors"
          data-target="#admin-password"
          title="Tampilkan / Sembunyikan Password"
        >
          <span class="icon-eye"><?= icon('eye', 'h-4 w-4') ?></span>
          <span class="icon-eye-off hidden"><?= icon('eye-off', 'h-4 w-4') ?></span>
        </button>
      </div>
      <p id="error-admin-password" class="hidden mt-1 text-xs font-medium text-danger"></p>
    </div>

    <!-- Tombol Submit -->
    <div class="pt-2">
      <button
        type="submit"
        id="btn-admin-login"
        class="fe-btn-primary h-11 w-full"
        data-i18n="admin_login_btn"
      >
        <?= e(__('admin_login_btn')) ?>
      </button>
    </div>
  </form>

  <div class="border-t border-white/[0.08] pt-4 text-center text-xs text-subtle">
    Butuh bantuan akun? Hubungi administrator kafe.
  </div>
</div>
