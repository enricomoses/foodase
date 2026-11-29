<?php
declare(strict_types=1);

use App\Core\Auth;
use App\Core\Config;

$currentRole = (string) (Auth::role() ?? 'cashier');
$authUser    = Auth::user() ?? [];
$userName    = trim((string) ($authUser['name'] ?? ($currentRole === 'admin' ? 'Administrator' : 'Kasir')));
$userHandle  = trim((string) ($authUser['username'] ?? ''));
$roleLabel   = $currentRole === 'admin' ? 'Administrator' : 'Kasir';
$nameParts   = preg_split('/\s+/', $userName !== '' ? $userName : 'A') ?: ['A'];
$userInitial = count($nameParts) >= 2
    ? strtoupper(mb_substr($nameParts[0], 0, 1) . mb_substr($nameParts[1], 0, 1))
    : strtoupper(mb_substr($nameParts[0], 0, 1));
$active      = (string) ($activeMenu ?? '');
$appName     = (string) Config::get('app.name', 'FooDase');

if ($currentRole === 'admin') {
    $navGroups = [
        [
            'label' => 'Ringkasan',
            'items' => [
                ['key' => 'dashboard', 'icon' => 'dashboard', 'label' => __('sidebar_dashboard'), 'url' => url('admin/index.php')],
            ],
        ],
        [
            'label' => 'Operasional',
            'items' => [
                ['key' => 'orders',  'icon' => 'orders',  'label' => __('sidebar_orders'),  'url' => url('admin/orders.php')],
                ['key' => 'pos',     'icon' => 'pos',     'label' => __('sidebar_pos'),     'url' => url('cashier/pos.php')],
                ['key' => 'history', 'icon' => 'history', 'label' => __('sidebar_history'), 'url' => url('cashier/history.php')],
            ],
        ],
        [
            'label' => 'Katalog & Tim',
            'items' => [
                ['key' => 'menus',      'icon' => 'menus',      'label' => __('sidebar_menus'),      'url' => url('admin/menus.php')],
                ['key' => 'categories', 'icon' => 'categories', 'label' => __('sidebar_categories'), 'url' => url('admin/categories.php')],
                ['key' => 'users',      'icon' => 'users',      'label' => __('sidebar_users'),      'url' => url('admin/users.php')],
            ],
        ],
        [
            'label' => 'Analitik',
            'items' => [
                ['key' => 'reports', 'icon' => 'reports', 'label' => __('sidebar_reports'), 'url' => url('admin/reports.php')],
            ],
        ],
    ];
} else {
    $navGroups = [
        [
            'label' => 'Operasional',
            'items' => [
                ['key' => 'cashier', 'icon' => 'cashier', 'label' => __('sidebar_cashier'), 'url' => url('cashier/index.php')],
                ['key' => 'pos',     'icon' => 'pos',     'label' => __('sidebar_pos'),     'url' => url('cashier/pos.php')],
                ['key' => 'history', 'icon' => 'history', 'label' => __('sidebar_history'), 'url' => url('cashier/history.php')],
            ],
        ],
    ];
}
?>
<aside id="admin-sidebar" class="fe-admin-sidebar h-screen" aria-label="Navigasi utama">
  <!-- Brand & Collapse Controls -->
  <div class="fe-sidebar-header">
    <a href="<?= e($currentRole === 'admin' ? url('admin/index.php') : url('cashier/index.php')) ?>" class="fe-sidebar-brand" aria-label="<?= e($appName) ?>">
      <span class="fe-sidebar-brand-name"><?= e($appName) ?></span>
    </a>

    <!-- Collapse Toggle (Desktop lg+) -->
    <button
      type="button"
      id="btn-sidebar-collapse"
      class="fe-sidebar-toggle-btn hidden lg:inline-flex"
      aria-label="Ciutkan atau perluas sidebar"
      aria-expanded="true"
      title="Ciutkan sidebar"
    >
      <span class="icon-collapse inline-flex"><?= icon('panel-collapse', 'h-[18px] w-[18px]') ?></span>
      <span class="icon-expand inline-flex"><?= icon('panel-expand', 'h-[18px] w-[18px]') ?></span>
    </button>

    <!-- Close Drawer (Mobile/Tablet < lg) -->
    <button
      type="button"
      id="btn-sidebar-mobile-close"
      class="fe-sidebar-toggle-btn lg:hidden"
      aria-label="Tutup menu navigasi"
    >
      <?= icon('close', 'h-[18px] w-[18px]') ?>
    </button>
  </div>

  <!-- Grouped Navigation -->
  <nav class="fe-sidebar-nav" aria-label="Menu portal">
    <?php foreach ($navGroups as $group): ?>
      <div class="fe-nav-group">
        <p class="fe-nav-group-label"><?= e($group['label']) ?></p>
        <?php foreach ($group['items'] as $item): ?>
          <?php $isActive = ($active === $item['key']); ?>
          <a
            href="<?= e($item['url']) ?>"
            class="fe-nav-item<?= $isActive ? ' is-active' : '' ?>"
            data-nav-tooltip="<?= e($item['label']) ?>"
            title="<?= e($item['label']) ?>"
            <?= $isActive ? 'aria-current="page"' : '' ?>
          >
            <span class="fe-nav-icon"><?= icon($item['icon'], 'h-[18px] w-[18px]') ?></span>
            <span class="fe-nav-label" data-i18n="sidebar_<?= e($item['key']) ?>"><?= e($item['label']) ?></span>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endforeach; ?>
  </nav>

  <!-- Sidebar Footer: User Profile & Account Menu -->
  <div class="fe-sidebar-footer">
    <div id="sidebar-profile" class="fe-sidebar-profile">
      <button
        type="button"
        id="btn-sidebar-profile"
        class="fe-sidebar-profile-trigger"
        aria-haspopup="menu"
        aria-expanded="false"
        aria-controls="sidebar-profile-menu"
        data-nav-tooltip="<?= e($userName) ?> (<?= e($roleLabel) ?>)"
        title="<?= e($userName) ?> — <?= e($roleLabel) ?>"
      >
        <span class="fe-sidebar-profile-avatar" aria-hidden="true"><?= e($userInitial) ?></span>
        <span class="fe-sidebar-profile-meta">
          <span class="fe-sidebar-profile-name"><?= e($userName) ?></span>
          <span class="fe-sidebar-profile-sub"><?= e($userHandle !== '' ? '@' . $userHandle : $roleLabel) ?></span>
        </span>
        <span class="fe-sidebar-profile-chevron" aria-hidden="true"><?= icon('chevrons-up-down', 'h-4 w-4') ?></span>
      </button>

      <!-- Popover Menu -->
      <div
        id="sidebar-profile-menu"
        class="fe-sidebar-profile-menu"
        role="menu"
        aria-labelledby="btn-sidebar-profile"
        hidden
      >
        <div class="fe-profile-menu-header">
          <span class="fe-sidebar-profile-avatar fe-sidebar-profile-avatar--lg" aria-hidden="true"><?= e($userInitial) ?></span>
          <div class="min-w-0 flex-1">
            <p class="fe-profile-menu-name"><?= e($userName) ?></p>
            <?php if ($userHandle !== ''): ?>
              <p class="fe-profile-menu-handle">@<?= e($userHandle) ?></p>
            <?php endif; ?>
            <span class="fe-profile-role-badge"><?= e($roleLabel) ?></span>
          </div>
        </div>

        <div class="fe-profile-menu-divider" role="separator"></div>

        <div class="fe-profile-menu-actions">
          <form id="form-logout" action="<?= e(url('logout.php')) ?>" method="POST" class="w-full">
            <?= csrf_field() ?>
            <button
              type="button"
              id="btn-sidebar-logout"
              role="menuitem"
              data-action="logout"
              class="fe-profile-menu-item fe-profile-menu-item--danger"
            >
              <?= icon('logout', 'h-4 w-4 shrink-0') ?>
              <span data-i18n="nav_logout"><?= e(__('nav_logout')) ?></span>
            </button>
          </form>
        </div>
      </div>
    </div>
  </div>
</aside>
