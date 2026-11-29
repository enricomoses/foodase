<?php
declare(strict_types=1);

use App\Core\Auth;
use App\Core\View;

/**
 * Layout terpadu untuk portal staf (Admin & Kasir) — Dark Editorial FooDase.
 * Variabel yang didukung: $title, $content, $activeMenu, $scripts (array).
 */
$authUser      = Auth::user();
$role          = (string) (Auth::role() ?? 'cashier');
$userName      = (string) ($authUser['name'] ?? ($role === 'admin' ? 'Administrator' : 'Kasir'));
$roleLabel     = $role === 'admin' ? 'Administrator' : 'Kasir';
$workspaceName = $role === 'admin' ? 'Panel Admin' : 'Panel Kasir';
$fallbackTitle = $workspaceName;
$userInitial   = strtoupper(mb_substr(trim($userName) !== '' ? $userName : 'A', 0, 1));
$layoutStyles  = [
    'css/layouts/admin.css',
    'css/layouts/admin-light.css',
    'css/components/dropdown.css',
    'css/components/datepicker.css',
];
?>
<!DOCTYPE html>
<html lang="<?= e(current_lang()) ?>">
<head>
  <script>
    (function () {
      try {
        var theme = localStorage.getItem('foodease_admin_theme');
        if (theme !== 'light' && theme !== 'dark') theme = 'dark';
        document.documentElement.setAttribute('data-admin-theme', theme);
        if (window.innerWidth >= 1024 && localStorage.getItem('foodease_sidebar_collapsed') === '1') {
          document.documentElement.setAttribute('data-sidebar-collapsed', 'true');
        }
      } catch (e) {}
    })();
  </script>
  <?php require APP_PATH . '/views/partials/head.php'; ?>
</head>
<body class="fe-admin-body h-screen overflow-hidden flex font-sans antialiased">
  <?php require APP_PATH . '/views/partials/sidebar.php'; ?>

  <!-- Backdrop Mobile Drawer -->
  <div id="sidebar-backdrop" class="fe-sidebar-backdrop" aria-hidden="true"></div>

  <div class="flex-1 flex flex-col min-w-0 h-screen overflow-hidden">
    <header class="fe-admin-header">
      <div class="flex items-center gap-3 min-w-0">
        <!-- Tombol Buka Sidebar di Mobile / Tablet -->
        <button
          type="button"
          id="btn-sidebar-mobile-open"
          class="fe-admin-icon-btn lg:hidden shrink-0"
          aria-label="Buka menu navigasi"
          aria-controls="admin-sidebar"
          aria-expanded="false"
        >
          <?= icon('menu', 'h-5 w-5') ?>
        </button>

        <div class="min-w-0">
          <div class="hidden sm:flex items-center gap-1.5 text-[11px] font-mono uppercase tracking-wider text-subtle">
            <span><?= e($workspaceName) ?></span>
            <span class="opacity-40">/</span>
            <span class="text-[#BCBCB6] truncate"><?= e($title ?? $fallbackTitle) ?></span>
          </div>
          <h1 class="font-ui text-base sm:text-lg font-bold tracking-tight text-ink truncate leading-tight">
            <?= e($title ?? $fallbackTitle) ?>
          </h1>
        </div>
      </div>

      <div class="flex items-center gap-2 sm:gap-2.5 shrink-0">
        <?= View::partial('lang-switcher', ['variant' => 'dark']) ?>

        <button
          type="button"
          id="btn-admin-theme-toggle"
          class="btn-admin-theme-toggle fe-admin-icon-btn h-[38px] w-[38px]"
          title="Beralih ke Mode Terang"
          aria-label="Ganti tema tampilan"
          aria-pressed="false"
        >
          <span class="icon-sun"><?= icon('sun', 'h-[17px] w-[17px]') ?></span>
          <span class="icon-moon"><?= icon('moon', 'h-[17px] w-[17px]') ?></span>
        </button>

        <div class="fe-admin-user-chip hidden md:inline-flex" title="<?= e($userName) ?> — <?= e($roleLabel) ?>">
          <span class="fe-admin-avatar" aria-hidden="true"><?= e($userInitial) ?></span>
          <div class="flex flex-col leading-tight pr-1">
            <span class="text-xs font-semibold text-ink max-w-[130px] truncate"><?= e($userName) ?></span>
            <span class="text-[10px] font-mono uppercase tracking-wider text-subtle"><?= e($roleLabel) ?></span>
          </div>
        </div>

        <form id="form-logout" action="<?= e(url('logout.php')) ?>" method="POST" class="inline">
          <?= csrf_field() ?>
          <button
            type="button"
            id="btn-header-logout"
            class="fe-admin-logout-btn"
            title="<?= e(__('nav_logout')) ?>"
          >
            <?= icon('logout', 'h-4 w-4 shrink-0') ?>
            <span class="hidden sm:inline" data-i18n="nav_logout"><?= e(__('nav_logout')) ?></span>
          </button>
        </form>
      </div>
    </header>

    <main class="fe-admin-main">
      <div class="mx-auto w-full max-w-[1380px]">
        <?= $content ?? '' ?>
      </div>
    </main>
  </div>

  <?php require APP_PATH . '/views/partials/modal.php'; ?>
  <?php require APP_PATH . '/views/partials/toast.php'; ?>
  <?= View::partial('scripts-core', ['scripts' => $scripts ?? [], 'includeCart' => false]) ?>
</body>
</html>
