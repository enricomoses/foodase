<?php
declare(strict_types=1);

use App\Core\Config;

/**
 * View Halaman Detail Menu (/menu/[slug-menu]) — FooDase.
 * SSR untuk performa FCP, SEO, dan HTTP 404 yang akurat.
 */

$menu           = is_array($menu ?? null) ? $menu : [];
$relatedMenus   = is_array($relatedMenus ?? null) ? $relatedMenus : [];
$placeholderImg = asset('img/placeholder-menu.svg');
$maxQty         = (int) Config::get('order.max_qty', 99);

$menuId       = (int) ($menu['id'] ?? 0);
$menuSlug     = (string) ($menu['slug'] ?? '');
$menuName     = (string) ($menu['name'] ?? '');
$menuPrice    = (int) ($menu['price'] ?? 0);
$menuDesc     = trim((string) ($menu['description'] ?? ''));
$menuImg      = !empty($menu['image_url']) ? (string) $menu['image_url'] : $placeholderImg;
$catId        = (int) ($menu['category_id'] ?? 0);
$catName      = (string) ($menu['category_name'] ?? __('cat_other'));
$isAvail      = !empty($menu['is_available']);
$badgeText    = trim((string) ($menu['badge'] ?? ''));
$servingTag   = trim((string) ($menu['serving_tag'] ?? 'Iced'));

$badgeClass = 'bg-blue-600 text-white';
if ($badgeText === 'Recommended') {
    $badgeClass = 'bg-green-600 text-white';
} elseif ($badgeText === 'Signature') {
    $badgeClass = 'bg-purple-600 text-white';
}

$tagClass = 'bg-sky-50 text-sky-600';
if ($servingTag === 'Hot') {
    $tagClass = 'bg-orange-50 text-orange-600';
} elseif ($servingTag === 'Dish') {
    $tagClass = 'bg-green-50 text-green-700';
} elseif ($servingTag === 'Snack') {
    $tagClass = 'bg-amber-50 text-amber-700';
} elseif ($servingTag === 'Bottle') {
    $tagClass = 'bg-purple-50 text-purple-700';
}
?>
<div
  id="menu-detail-page"
  class="w-full max-w-[1180px] mx-auto space-y-10 sm:space-y-12"
  data-menu-id="<?= e((string) $menuId) ?>"
  data-menu-slug="<?= e($menuSlug) ?>"
  data-menu-name="<?= e($menuName) ?>"
  data-menu-price="<?= e((string) $menuPrice) ?>"
  data-menu-image="<?= e($menuImg) ?>"
  data-menu-category="<?= e($catName) ?>"
  data-menu-available="<?= $isAvail ? '1' : '0' ?>"
  data-max-qty="<?= e((string) $maxQty) ?>"
>
  <!-- Breadcrumb & Back Link -->
  <div class="flex flex-wrap items-center justify-between gap-3">
    <nav class="flex items-center flex-wrap gap-2 text-xs font-mono text-subtle" aria-label="Breadcrumb">
      <a href="<?= e(url()) ?>" class="hover:text-ink transition-colors" data-i18n="nav_home"><?= e(__('nav_home')) ?></a>
      <span class="opacity-40" aria-hidden="true">/</span>
      <a href="<?= e(url('menu')) ?>" class="hover:text-ink transition-colors" data-i18n="nav_menu"><?= e(__('nav_menu')) ?></a>
      <span class="opacity-40" aria-hidden="true">/</span>
      <a href="<?= e(url('menu?category=' . $catId)) ?>" id="detail-breadcrumb-cat" class="hover:text-ink transition-colors"><?= e($catName) ?></a>
      <span class="opacity-40" aria-hidden="true">/</span>
      <span id="detail-breadcrumb-name" class="text-ink font-semibold" aria-current="page"><?= e($menuName) ?></span>
    </nav>

    <a
      href="<?= e(url('menu')) ?>"
      class="inline-flex items-center gap-1.5 text-xs font-semibold text-subtle hover:text-ink transition-colors min-h-[36px]"
    >
      <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
        <polyline points="15 18 9 12 15 6"></polyline>
      </svg>
      <span data-i18n="menu_back_to_catalog"><?= e(__('menu_back_to_catalog')) ?></span>
    </a>
  </div>

  <!-- Detail Utama (2 Kolom di Desktop) -->
  <section class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-start">
    <!-- Kolom Kiri: Foto Produk -->
    <div class="lg:col-span-6">
      <div class="relative w-full aspect-[4/3] rounded-3xl overflow-hidden bg-surface border border-line shadow-sm">
        <img
          id="detail-image"
          src="<?= e($menuImg) ?>"
          alt="<?= e($menuName) ?>"
          class="w-full h-full object-cover"
          onerror="this.src='<?= e($placeholderImg) ?>'"
        >

        <?php if ($badgeText !== ''): ?>
        <span class="absolute top-4 left-4 z-10 px-3.5 py-1.5 rounded-full text-xs font-bold tracking-wide shadow-md <?= e($badgeClass) ?>">
          <?= e($badgeText) ?>
        </span>
        <?php endif; ?>

        <?php if (!$isAvail): ?>
        <div id="detail-out-overlay" class="absolute inset-0 bg-black/50 backdrop-blur-[2px] flex items-center justify-center">
          <span class="px-4 py-2 rounded-full text-sm font-bold bg-red-600 text-white shadow-md" data-i18n="badge_out_of_stock">
            <?= e(__('badge_out_of_stock')) ?>
          </span>
        </div>
        <?php endif; ?>
      </div>
    </div>

    <!-- Kolom Kanan: Info, Stepper & Aksi -->
    <div class="lg:col-span-6 flex flex-col justify-between space-y-6">
      <div class="space-y-4">
        <div class="flex items-center flex-wrap gap-2">
          <a
            href="<?= e(url('menu?category=' . $catId)) ?>"
            id="detail-category"
            class="text-xs font-bold text-blue-600 uppercase tracking-widest font-mono hover:underline"
          >
            <?= e($catName) ?>
          </a>
          <span class="text-line" aria-hidden="true">&middot;</span>
          <span class="px-3 py-1 rounded-full text-xs font-bold <?= e($tagClass) ?>">
            <?= e($servingTag) ?>
          </span>
          <?php if ($isAvail): ?>
          <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-accent-light text-accent-dark">
            <span class="w-1.5 h-1.5 rounded-full bg-accent" aria-hidden="true"></span>
            <span data-i18n="menu_available"><?= e(__('menu_available')) ?></span>
          </span>
          <?php else: ?>
          <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-danger-light text-danger">
            <span data-i18n="badge_out_of_stock"><?= e(__('badge_out_of_stock')) ?></span>
          </span>
          <?php endif; ?>
        </div>

        <h1 id="detail-name" class="font-ui text-3xl sm:text-4xl font-bold tracking-tight text-ink leading-tight">
          <?= e($menuName) ?>
        </h1>

        <div id="detail-price" class="font-mono text-2xl sm:text-3xl font-bold text-blue-600 tabular-nums tracking-tight">
          <?= e(rupiah($menuPrice)) ?>
        </div>

        <p id="detail-description" class="text-sm sm:text-base text-subtle leading-relaxed max-w-prose">
          <?= e($menuDesc !== '' ? $menuDesc : __('no_description')) ?>
        </p>
      </div>

      <!-- Panel Aksi Pemesanan -->
      <div class="rounded-2xl border border-line bg-white p-5 sm:p-6 space-y-5 shadow-sm">
        <div class="flex items-center justify-between gap-4">
          <span class="text-sm font-semibold text-ink" data-i18n="qty_label"><?= e(__('qty_label')) ?></span>

          <div class="flex items-center gap-3 bg-surface p-1.5 rounded-full border border-line">
            <button
              type="button"
              id="btn-stepper-minus"
              class="w-10 h-10 rounded-full bg-white text-ink flex items-center justify-center shadow-sm hover:bg-gray-50 active:scale-95 disabled:opacity-35 disabled:cursor-not-allowed transition-all cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600"
              title="Kurangi jumlah"
              aria-label="Kurangi jumlah pesanan"
              disabled
            >
              <?= icon('minus', 'h-4 w-4') ?>
            </button>
            <span id="detail-qty" class="w-9 text-center font-bold text-base text-ink font-mono tabular-nums" aria-live="polite">1</span>
            <button
              type="button"
              id="btn-stepper-plus"
              class="w-10 h-10 rounded-full bg-white text-ink flex items-center justify-center shadow-sm hover:bg-gray-50 active:scale-95 disabled:opacity-35 disabled:cursor-not-allowed transition-all cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600"
              title="Tambah jumlah"
              aria-label="Tambah jumlah pesanan"
              <?= !$isAvail ? 'disabled' : '' ?>
            >
              <?= icon('plus', 'h-4 w-4') ?>
            </button>
          </div>
        </div>

        <div class="flex flex-col sm:flex-row gap-3">
          <button
            type="button"
            id="btn-detail-add"
            class="flex-1 min-h-[48px] px-6 rounded-full bg-blue-600 hover:bg-blue-700 active:scale-[0.99] text-white font-ui font-bold text-sm sm:text-base transition-all cursor-pointer flex items-center justify-center gap-2 shadow-md hover:shadow-lg disabled:opacity-40 disabled:cursor-not-allowed focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:ring-offset-2"
            <?= !$isAvail ? 'disabled' : '' ?>
          >
            <span id="detail-add-text">
              <?= $isAvail ? e(__('btn_add_detail') . ' · ' . rupiah($menuPrice)) : e(__('badge_out_of_stock')) ?>
            </span>
          </button>

          <button
            type="button"
            id="btn-share-menu"
            class="min-h-[48px] px-5 rounded-full bg-surface hover:bg-line text-ink font-semibold text-sm transition-colors cursor-pointer inline-flex items-center justify-center gap-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600"
            title="<?= e(__('menu_share_link')) ?>"
          >
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
              <circle cx="18" cy="5" r="3"></circle>
              <circle cx="6" cy="12" r="3"></circle>
              <circle cx="18" cy="19" r="3"></circle>
              <line x1="8.59" y1="13.51" x2="15.42" y2="17.49"></line>
              <line x1="15.41" y1="6.51" x2="8.59" y2="10.49"></line>
            </svg>
            <span data-i18n="menu_share_link"><?= e(__('menu_share_link')) ?></span>
          </button>
        </div>

        <div class="pt-3 border-t border-line flex items-center justify-between text-xs text-subtle">
          <span data-i18n="menu_detail_pay_note"><?= e(__('menu_detail_pay_note')) ?></span>
          <a href="<?= e(url('cart.php')) ?>" class="font-semibold text-blue-600 hover:underline whitespace-nowrap" data-i18n="nav_cart">
            <?= e(__('nav_cart')) ?> &rarr;
          </a>
        </div>
      </div>
    </div>
  </section>

  <!-- Menu Terkait dalam Kategori yang Sama -->
  <?php if (!empty($relatedMenus)): ?>
  <section class="pt-6 border-t border-line space-y-5">
    <div class="flex items-end justify-between gap-4">
      <div>
        <p class="lp-k mb-1">&mdash; <?= e($catName) ?></p>
        <h2 class="font-ui text-xl sm:text-2xl font-bold tracking-tight text-ink" data-i18n="menu_related_title">
          <?= e(__('menu_related_title')) ?>
        </h2>
      </div>
      <a
        href="<?= e(url('menu?category=' . $catId)) ?>"
        class="text-xs sm:text-sm font-semibold text-blue-600 hover:underline whitespace-nowrap"
      >
        <span data-i18n="menu_view_all"><?= e(__('menu_view_all')) ?></span> &rarr;
      </a>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
      <?php foreach ($relatedMenus as $rel): ?>
      <?php
        $relImg  = !empty($rel['image_url']) ? (string) $rel['image_url'] : $placeholderImg;
        $relHref = menu_url((string) $rel['slug']);
      ?>
      <article class="group bg-white rounded-3xl border border-gray-100 shadow-sm overflow-hidden flex flex-col hover:border-blue-500/30 transition-all">
        <a href="<?= e($relHref) ?>" class="block flex-1 flex flex-col focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600 rounded-3xl">
          <div class="relative w-full aspect-[4/3] bg-gray-100 overflow-hidden">
            <img
              src="<?= e($relImg) ?>"
              alt="<?= e((string) $rel['name']) ?>"
              loading="lazy"
              decoding="async"
              class="w-full h-full object-cover transition-transform duration-500 ease-out group-hover:scale-105"
              onerror="this.src='<?= e($placeholderImg) ?>'"
            >
          </div>
          <div class="p-4 flex-1 flex flex-col justify-between">
            <div>
              <h3 class="font-ui font-bold text-ink text-sm sm:text-base leading-snug group-hover:text-blue-600 transition-colors line-clamp-1">
                <?= e((string) $rel['name']) ?>
              </h3>
              <p class="mt-1 text-xs text-subtle line-clamp-2 leading-relaxed">
                <?= e(!empty($rel['description']) ? (string) $rel['description'] : __('no_description')) ?>
              </p>
            </div>
            <div class="mt-3 pt-2.5 border-t border-gray-100 font-mono font-bold text-sm text-blue-600 tabular-nums">
              <?= e(rupiah((int) $rel['price'])) ?>
            </div>
          </div>
        </a>
      </article>
      <?php endforeach; ?>
    </div>
  </section>
  <?php endif; ?>
</div>
