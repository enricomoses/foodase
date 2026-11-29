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
$workspaceHome = $role === 'admin' ? 'admin/' : 'cashier/';
$fallbackTitle = $workspaceName;
$breadcrumbItems = is_array($breadcrumbs ?? null) && !empty($breadcrumbs)
    ? $breadcrumbs
    : [
        ['label' => $workspaceName, 'url' => url($workspaceHome)],
        ['label' => (string) ($title ?? $fallbackTitle)],
    ];
$userInitial   = strtoupper(mb_substr(trim($userName) !== '' ? $userName : 'A', 0, 1));
$metaRobots    = 'noindex, nofollow';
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
  <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:left-3 focus:top-3 focus:z-[100] focus:rounded-lg focus:bg-white focus:px-4 focus:py-2 focus:text-sm focus:font-bold focus:text-black">Lewati ke konten utama</a>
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

        <nav aria-label="Breadcrumb" class="min-w-0">
          <ol class="flex items-center gap-1.5 font-ui text-sm sm:text-base leading-tight text-subtle min-w-0">
            <?php
            $lastIndex = count($breadcrumbItems) - 1;
            foreach ($breadcrumbItems as $index => $crumb):
                $isLast = $index === $lastIndex;
                $crumbLabel = (string) ($crumb['label'] ?? '');
                $crumbUrl = isset($crumb['url']) && is_string($crumb['url']) ? $crumb['url'] : '';
            ?>
              <?php if ($index > 0): ?>
                <li aria-hidden="true" class="flex items-center text-subtle/50 shrink-0">
                  <?= icon('chevron-right', 'h-4 w-4') ?>
                </li>
              <?php endif; ?>
              <?php if (!$isLast && $crumbUrl !== ''): ?>
                <li class="shrink-0">
                  <a
                    href="<?= e($crumbUrl) ?>"
                    class="inline-flex items-center font-medium text-subtle hover:text-ink transition-colors rounded px-1 -mx-1 py-0.5 focus-visible:outline-none focus-visible:underline"
                  ><?= e($crumbLabel) ?></a>
                </li>
              <?php else: ?>
                <li class="min-w-0" aria-current="page">
                  <h1 class="font-bold tracking-tight text-ink truncate">
                    <?= e($crumbLabel) ?>
                  </h1>
                </li>
              <?php endif; ?>
            <?php endforeach; ?>
          </ol>
        </nav>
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

        <a
          href="<?= e(url()) ?>"
          class="fe-admin-store-btn"
          title="Lihat Katalog Publik"
          aria-label="Lihat Katalog Publik"
        >
          <?= icon('store', 'h-4 w-4 shrink-0') ?>
          <span class="hidden sm:inline">Katalog Publik</span>
          <?= icon('arrow-up-right', 'h-3.5 w-3.5 shrink-0 opacity-60 hidden sm:inline') ?>
        </a>
      </div>
    </header>

    <?php $isLockedViewport = !empty($lockViewport); ?>
    <main id="main-content" class="fe-admin-main<?= $isLockedViewport ? ' fe-admin-main--locked' : '' ?>" tabindex="-1">
      <div class="mx-auto w-full max-w-[1380px]<?= $isLockedViewport ? ' lg:flex-1 lg:min-h-0 lg:flex lg:flex-col' : '' ?>">
        <?= $content ?? '' ?>
      </div>
    </main>
  </div>

  <?php require APP_PATH . '/views/partials/modal.php'; ?>
  <?php require APP_PATH . '/views/partials/toast.php'; ?>
  <?= View::partial('scripts-core', ['scripts' => array_merge(['js/core/responsive-table.js'], $scripts ?? []), 'includeCart' => false]) ?>
</body>
</html>
