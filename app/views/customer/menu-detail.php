<?php
declare(strict_types=1);

use App\Core\Config;

/**
 * View Halaman Detail Menu (/menu/[slug-menu]) — FooDase.
 * SSR untuk performa FCP, SEO, dan HTTP 404 yang akurat.
 * Tampilan selaras dengan tema Dark Editorial katalog /menu.
 */

$menu           = is_array($menu ?? null) ? $menu : [];
$relatedMenus   = is_array($relatedMenus ?? null) ? $relatedMenus : [];
$placeholderImg = asset('img/placeholder-menu.svg');
$maxQty         = (int) Config::get('order.max_qty', 99);

$menuId     = (int) ($menu['id'] ?? 0);
$menuSlug   = (string) ($menu['slug'] ?? '');
$menuName   = (string) ($menu['name'] ?? '');
$menuPrice  = (int) ($menu['price'] ?? 0);
$menuDesc   = trim((string) ($menu['description'] ?? ''));
$menuImg    = !empty($menu['image_url']) ? (string) $menu['image_url'] : $placeholderImg;
$catId      = (int) ($menu['category_id'] ?? 0);
$catName    = (string) ($menu['category_name'] ?? __('cat_other'));
$isAvail    = !empty($menu['is_available']);
$badgeText  = trim((string) ($menu['badge'] ?? ''));
$servingTag = trim((string) ($menu['serving_tag'] ?? ''));
$servingTag = $servingTag !== '' ? $servingTag : 'Iced';
$catUrl     = url('menu?category=' . $catId);

/**
 * Kelas warna tag penyajian — identik dengan resolveServingTag() di menu.js
 * agar kartu "Menu Lainnya" sama persis dengan kartu di katalog /menu.
 */
$servingTagClass = static function (string $tag): string {
    return match ($tag) {
        'Hot'    => 'bg-orange-500/15 text-orange-300 border-orange-400/20',
        'Dish'   => 'bg-emerald-500/15 text-emerald-300 border-emerald-400/20',
        'Snack'  => 'bg-amber-500/15 text-amber-300 border-amber-400/20',
        'Bottle' => 'bg-purple-500/15 text-purple-300 border-purple-400/20',
        default  => 'bg-sky-500/15 text-sky-300 border-sky-400/20',
    };
};

$badgeTagClass = static function (string $badge): string {
    return match ($badge) {
        'Recommended' => 'bg-emerald-600/90 text-white border-emerald-400/30',
        'Signature'   => 'bg-purple-600/90 text-white border-purple-400/30',
        default       => 'bg-blue-600/90 text-white border-blue-400/30',
    };
};
?>
<div
  id="menu-detail-page"
  class="w-full max-w-[1180px] mx-auto space-y-12 sm:space-y-16"
  data-menu-id="<?= e((string) $menuId) ?>"
  data-menu-slug="<?= e($menuSlug) ?>"
  data-menu-name="<?= e($menuName) ?>"
  data-menu-price="<?= e((string) $menuPrice) ?>"
  data-menu-image="<?= e($menuImg) ?>"
  data-menu-category="<?= e($catName) ?>"
  data-menu-available="<?= $isAvail ? '1' : '0' ?>"
  data-max-qty="<?= e((string) $maxQty) ?>"
>
  <div class="space-y-6 sm:space-y-8">
    <!-- Breadcrumb -->
    <nav class="md-crumb" aria-label="Breadcrumb">
      <ol class="flex items-center flex-wrap gap-2">
        <li><a href="<?= e(url()) ?>" data-i18n="nav_home"><?= e(__('nav_home')) ?></a></li>
        <li aria-hidden="true" class="md-crumb-sep">/</li>
        <li><a href="<?= e(url('menu')) ?>" data-i18n="nav_menu"><?= e(__('nav_menu')) ?></a></li>
        <li aria-hidden="true" class="md-crumb-sep">/</li>
        <li><a href="<?= e($catUrl) ?>" id="detail-breadcrumb-cat"><?= e($catName) ?></a></li>
        <li aria-hidden="true" class="md-crumb-sep">/</li>
        <li><span id="detail-breadcrumb-name" class="md-crumb-current" aria-current="page"><?= e($menuName) ?></span></li>
      </ol>
    </nav>

    <!-- Detail Utama -->
    <section class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-14 items-start">
      <!-- Foto Produk -->
      <div class="lg:col-span-7">
        <figure class="md-media">
          <img
            id="detail-image"
            src="<?= e($menuImg) ?>"
            alt="<?= e($menuName) ?>"
            fetchpriority="high"
            decoding="async"
            onerror="this.src='<?= e($placeholderImg) ?>'"
          >
          <?php if (!$isAvail): ?>
          <div class="md-media-out">
            <span data-i18n="badge_out_of_stock"><?= e(__('badge_out_of_stock')) ?></span>
          </div>
          <?php endif; ?>
        </figure>
      </div>

      <!-- Info & Aksi -->
      <div class="lg:col-span-5 lg:sticky lg:top-28 space-y-7">
        <header class="space-y-3">
          <p class="md-kicker">
            <a href="<?= e($catUrl) ?>" id="detail-category"><?= e($catName) ?></a>
            <?php if ($badgeText !== ''): ?>
            <span class="md-kicker-sep" aria-hidden="true">/</span>
            <span class="md-kicker-muted"><?= e($badgeText) ?></span>
            <?php endif; ?>
          </p>
          <h1 id="detail-name" class="md-title"><?= e($menuName) ?></h1>
          <p id="detail-price" class="md-price"><?= e(rupiah($menuPrice)) ?></p>
        </header>

        <p id="detail-description" class="md-desc">
          <?= e($menuDesc !== '' ? $menuDesc : __('no_description')) ?>
        </p>

        <!-- Spesifikasi -->
        <dl class="md-specs" aria-label="<?= e(__('menu_detail_info')) ?>">
          <div class="md-spec-row">
            <dt data-i18n="menu_detail_category"><?= e(__('menu_detail_category')) ?></dt>
            <dd id="detail-spec-category"><?= e($catName) ?></dd>
          </div>
          <div class="md-spec-row">
            <dt data-i18n="menu_detail_serving"><?= e(__('menu_detail_serving')) ?></dt>
            <dd><?= e($servingTag) ?></dd>
          </div>
          <div class="md-spec-row">
            <dt data-i18n="menu_detail_status"><?= e(__('menu_detail_status')) ?></dt>
            <dd id="detail-spec-status" class="<?= $isAvail ? '' : 'is-danger' ?>">
              <?php if ($isAvail): ?>
              <span data-i18n="menu_available"><?= e(__('menu_available')) ?></span>
              <?php else: ?>
              <span data-i18n="badge_out_of_stock"><?= e(__('badge_out_of_stock')) ?></span>
              <?php endif; ?>
            </dd>
          </div>
        </dl>

        <!-- Aksi Pemesanan -->
        <div class="space-y-4">
          <?php if (!$isAvail): ?>
          <p class="md-alert" role="status" data-i18n="menu_detail_unavailable_note">
            <?= e(__('menu_detail_unavailable_note')) ?>
          </p>
          <?php endif; ?>

          <div class="flex items-stretch gap-3">
            <div class="md-stepper" role="group" aria-label="<?= e(__('qty_label')) ?>">
              <button
                type="button"
                id="btn-stepper-minus"
                aria-label="Kurangi jumlah pesanan"
                disabled
              >
                <?= icon('minus', 'h-4 w-4') ?>
              </button>
              <output id="detail-qty" aria-live="polite">1</output>
              <button
                type="button"
                id="btn-stepper-plus"
                aria-label="Tambah jumlah pesanan"
                <?= !$isAvail ? 'disabled' : '' ?>
              >
                <?= icon('plus', 'h-4 w-4') ?>
              </button>
            </div>

            <button
              type="button"
              id="btn-detail-add"
              class="md-add-btn"
              <?= !$isAvail ? 'disabled' : '' ?>
            >
              <span id="detail-add-text">
                <?= $isAvail ? e(__('btn_add_detail') . ' · ' . rupiah($menuPrice)) : e(__('badge_out_of_stock')) ?>
              </span>
            </button>
          </div>

          <div class="grid grid-cols-2 gap-3 pt-1">
            <button type="button" id="btn-share-menu" class="md-sec-btn">
              <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"></path>
                <path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"></path>
              </svg>
              <span data-i18n="menu_share_link"><?= e(__('menu_share_link')) ?></span>
            </button>
            <a href="<?= e(url('cart.php')) ?>" class="md-sec-btn">
              <?= icon('cart', 'h-4 w-4 shrink-0') ?>
              <span data-i18n="nav_cart"><?= e(__('nav_cart')) ?></span>
            </a>
          </div>
        </div>
      </div>
    </section>
  </div>

  <!-- Menu Lainnya di Kategori yang Sama (kartu identik dengan katalog /menu) -->
  <?php if (!empty($relatedMenus)): ?>
  <section class="category-section space-y-5" aria-labelledby="related-title">
    <div class="flex items-end justify-between gap-4 border-b border-white/[0.08] pb-3.5">
      <h2 id="related-title" class="font-ui tracking-tight" data-i18n="menu_related_title">
        <?= e(__('menu_related_title')) ?>
      </h2>
      <a href="<?= e($catUrl) ?>" class="md-link-btn shrink-0">
        <span data-i18n="menu_view_all"><?= e(__('menu_view_all')) ?></span>
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <polyline points="9 18 15 12 9 6"></polyline>
        </svg>
      </a>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-5 sm:gap-6">
      <?php foreach ($relatedMenus as $rel): ?>
      <?php
        $relId     = (int) ($rel['id'] ?? 0);
        $relName   = (string) ($rel['name'] ?? '');
        $relPrice  = (int) ($rel['price'] ?? 0);
        $relDesc   = trim((string) ($rel['description'] ?? ''));
        $relImg    = !empty($rel['image_url']) ? (string) $rel['image_url'] : $placeholderImg;
        $relHref   = menu_url((string) ($rel['slug'] ?? ''));
        $relBadge  = trim((string) ($rel['badge'] ?? ''));
        $relTag    = trim((string) ($rel['serving_tag'] ?? ''));
        $relTag    = $relTag !== '' ? $relTag : 'Iced';
      ?>
      <article class="menu-card fe-menu-card group relative overflow-hidden flex flex-col">
        <a href="<?= e($relHref) ?>" class="block flex-1 flex flex-col focus-visible:outline-none">
          <div class="fe-card-media">
            <img
              src="<?= e($relImg) ?>"
              alt="<?= e($relName) ?>"
              loading="lazy"
              decoding="async"
              onerror="this.src='<?= e($placeholderImg) ?>'"
            >
            <?php if ($relBadge !== ''): ?>
            <span class="absolute top-3 left-3 z-10 px-2.5 py-1 rounded-full border backdrop-blur-md text-[11px] font-semibold tracking-wide <?= e($badgeTagClass($relBadge)) ?>">
              <?= e($relBadge) ?>
            </span>
            <?php endif; ?>
            <span class="absolute top-3 right-3 z-10 px-2.5 py-0.5 rounded-full border backdrop-blur-md text-[10.5px] font-mono font-medium <?= e($servingTagClass($relTag)) ?>">
              <?= e($relTag) ?>
            </span>
          </div>

          <div class="p-4 sm:p-5 pb-3 flex-1 flex flex-col">
            <h3 class="font-ui font-bold text-[#FBFBFA] text-[15.5px] sm:text-[16.5px] tracking-[-0.015em] leading-snug group-hover:text-blue-300 transition-colors line-clamp-1">
              <?= e($relName) ?>
            </h3>
            <p class="mt-1.5 text-xs sm:text-[13px] text-[#9B9B94] line-clamp-2 leading-relaxed min-h-[2.4rem]">
              <?= e($relDesc !== '' ? $relDesc : __('no_description')) ?>
            </p>
          </div>
        </a>

        <div class="mx-4 sm:mx-5 py-3.5 border-t border-white/[0.07] flex items-center justify-between gap-3">
          <a href="<?= e($relHref) ?>" class="menu-price text-[15.5px] sm:text-[16px] tracking-tight tabular-nums leading-none">
            <?= e(rupiah($relPrice)) ?>
          </a>
          <button
            type="button"
            class="btn-card-add h-9 px-3.5 rounded-full text-xs font-semibold flex items-center justify-center gap-1.5 cursor-pointer shrink-0 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-400 focus-visible:ring-offset-2 focus-visible:ring-offset-[#1A1A17]"
            data-id="<?= e((string) $relId) ?>"
            data-name="<?= e($relName) ?>"
            data-price="<?= e((string) $relPrice) ?>"
            data-image="<?= e($relImg) ?>"
            data-category="<?= e($catName) ?>"
            title="<?= e(__('btn_add_to_cart')) ?>"
            aria-label="<?= e(__('btn_add_to_cart') . ' ' . $relName) ?>"
          >
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <line x1="12" y1="5" x2="12" y2="19"></line>
              <line x1="5" y1="12" x2="19" y2="12"></line>
            </svg>
            <span><?= e(ltrim(preg_replace('/^\+\s*/', '', __('btn_add')) ?? '')) ?></span>
          </button>
        </div>
      </article>
      <?php endforeach; ?>
    </div>
  </section>
  <?php endif; ?>
</div>
