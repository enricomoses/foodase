<?php
declare(strict_types=1);

use App\Core\Auth;
use App\Core\Config;

$currentRole = (string) (Auth::role() ?? 'cashier');
$active      = (string) ($activeMenu ?? '');
$appName     = (string) Config::get('app.name', 'FooDase');
$initial     = strtoupper(mb_substr($appName, 0, 1));
$roleSub     = $currentRole === 'admin' ? 'Admin Console' : 'Cashier POS';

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
    <a href="<?= e($currentRole === 'admin' ? url('admin/index.php') : url('cashier/index.php')) ?>" class="fe-sidebar-brand">
      <span class="fe-sidebar-brand-mark"><?= e($initial) ?></span>
      <span class="fe-sidebar-brand-text">
        <span class="fe-sidebar-brand-name"><?= e($appName) ?></span>
        <span class="fe-sidebar-brand-sub"><?= e($roleSub) ?></span>
      </span>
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

  <!-- Sidebar Footer -->
  <div class="fe-sidebar-footer">
    <a
      href="<?= e(url()) ?>"
      class="fe-sidebar-store-link"
      data-nav-tooltip="Lihat Katalog Publik"
      title="Lihat Katalog Publik"
    >
      <span class="fe-nav-icon"><?= icon('store', 'h-[17px] w-[17px]') ?></span>
      <span class="fe-nav-label">Katalog Publik</span>
      <span class="fe-sidebar-ext-arrow text-subtle shrink-0"><?= icon('arrow-up-right', 'h-3.5 w-3.5') ?></span>
    </a>
    <div class="fe-sidebar-version flex items-center justify-between px-2 pt-1 text-[10.5px] font-mono text-[#6E6E68]">
      <span><?= e($appName) ?></span>
      <span>v1.0</span>
    </div>
  </div>
</aside>
