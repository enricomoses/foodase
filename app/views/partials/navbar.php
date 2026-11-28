<?php
declare(strict_types=1);

use App\Core\Config;

$appName       = (string) Config::get('app.name', 'FooDase');
$currentScript = basename((string) ($_SERVER['SCRIPT_NAME'] ?? ''));
$isHome        = !empty($isHomeNav) || $currentScript === 'index.php';
$isMenuActive  = in_array($currentScript, ['menu.php', 'menu-detail.php'], true);
$isTrackActive = in_array($currentScript, ['orders.php', 'track.php'], true);
$sectionPrefix = $isHome ? '' : url('index.php');
?>
<nav class="lp-nav<?= $isHome ? '' : ' solid' ?>" id="lp-nav" aria-label="Navigasi utama">
  <div class="lp-nav-in">
    <a href="<?= e(url()) ?>" class="lp-logo focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 rounded-full" aria-label="<?= e($appName) ?>">
      <span class="lp-logo-text"><?= e($appName) ?></span>
    </a>

    <!-- Nav Links -->
    <div class="lp-nav-links">
      <a href="<?= e(url('menu')) ?>" class="<?= $isMenuActive ? 'on ' : '' ?>focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 rounded" <?= $isMenuActive ? 'aria-current="page" ' : '' ?>data-i18n="nav_menu"><?= e(__('nav_menu')) ?></a>
      <a href="<?= e($sectionPrefix . '#lp-menu') ?>" class="focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 rounded" data-i18n="lp_nav_featured"><?= e(__('lp_nav_featured')) ?></a>
      <a href="<?= e($sectionPrefix . '#lp-steps') ?>" class="focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 rounded" data-i18n="lp_nav_service"><?= e(__('lp_nav_service')) ?></a>
      <a href="<?= e($sectionPrefix . '#lp-outlets') ?>" class="focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 rounded" data-i18n="lp_nav_outlet"><?= e(__('lp_nav_outlet')) ?></a>
      <a href="<?= e(url('orders.php')) ?>" class="<?= $isTrackActive ? 'on ' : '' ?>focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 rounded" <?= $isTrackActive ? 'aria-current="page" ' : '' ?>data-i18n="nav_track"><?= e(__('nav_track')) ?></a>
      <a href="#lp-contact" class="focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 rounded" data-i18n="lp_nav_contact"><?= e(__('lp_nav_contact')) ?></a>
    </div>

    <!-- Language Pill + Cart + Primary CTA -->
    <div class="lp-nav-actions">
      <div class="lang" data-lang-switch aria-label="Bahasa / Language">
        <button type="button" data-l="id" aria-pressed="<?= current_lang() === 'id' ? 'true' : 'false' ?>">ID</button>
        <button type="button" data-l="en" aria-pressed="<?= current_lang() === 'en' ? 'true' : 'false' ?>">EN</button>
      </div>

      <a
        href="<?= e(url('cart.php')) ?>"
        id="navbar-cart-btn"
        class="lp-nav-cart<?= $currentScript === 'cart.php' ? ' is-active' : '' ?>"
        title="<?= e(__('nav_cart')) ?>"
        aria-label="<?= e(__('nav_cart')) ?>"
        <?= $currentScript === 'cart.php' ? 'aria-current="page"' : '' ?>
      >
        <svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
          <circle cx="9" cy="21" r="1"></circle><circle cx="20" cy="21" r="1"></circle>
          <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path>
        </svg>
        <span id="cart-count" class="cart-badge-count">0</span>
      </a>

      <a href="<?= e(url('menu')) ?>" class="lp-btn lp-nav-cta">
        <span data-i18n="lp_tour_cta"><?= e(__('lp_tour_cta')) ?></span>
        <span class="lp-arrow" aria-hidden="true">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" focusable="false">
            <path d="M5 12h14"></path>
            <path d="m13 5 7 7-7 7"></path>
          </svg>
        </span>
      </a>
    </div>
  </div>
</nav>
