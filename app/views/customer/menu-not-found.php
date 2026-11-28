<?php
declare(strict_types=1);

/**
 * View 404 saat slug menu tidak ditemukan (/menu/[slug-tidak-ada]).
 */
?>
<div class="w-full max-w-lg mx-auto py-12 sm:py-20 text-center">
  <div class="rounded-3xl border border-line bg-white px-6 py-12 sm:px-10 sm:py-16 shadow-sm">
    <div class="mx-auto mb-5 flex h-16 w-16 items-center justify-center rounded-full bg-surface border border-line text-subtle font-mono font-bold text-lg" aria-hidden="true">
      404
    </div>

    <p class="lp-k justify-center mb-2">&mdash; <span data-i18n="nav_menu"><?= e(__('nav_menu')) ?></span></p>
    <h1 class="font-ui text-2xl sm:text-3xl font-bold tracking-tight text-ink" data-i18n="menu_not_found_title">
      <?= e(__('menu_not_found_title')) ?>
    </h1>
    <p class="mt-2.5 text-sm text-subtle leading-relaxed max-w-sm mx-auto" data-i18n="menu_not_found_desc">
      <?= e(__('menu_not_found_desc')) ?>
    </p>

    <div class="mt-7 flex flex-col sm:flex-row items-center justify-center gap-3">
      <a href="<?= e(url('menu')) ?>" class="lp-btn lg w-full sm:w-auto justify-center">
        <span data-i18n="menu_back_to_catalog"><?= e(__('menu_back_to_catalog')) ?></span>
        <span class="lp-arrow" aria-hidden="true">&rarr;</span>
      </a>
      <a href="<?= e(url()) ?>" class="min-h-[44px] px-6 rounded-full bg-surface hover:bg-line text-ink text-sm font-semibold inline-flex items-center justify-center transition-colors w-full sm:w-auto" data-i18n="nav_home">
        <?= e(__('nav_home')) ?>
      </a>
    </div>
  </div>
</div>
