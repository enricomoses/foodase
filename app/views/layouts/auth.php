<?php
declare(strict_types=1);

use App\Core\Config;
use App\Core\View;

$appName      = (string) Config::get('app.name', 'FooDase');
$initial      = strtoupper(mb_substr($appName, 0, 1));
$metaRobots   = 'noindex, nofollow';
$layoutStyles = [
    'css/layouts/admin.css',
    'css/pages/auth.css',
    'css/layouts/admin-light.css',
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
      } catch (e) {}
    })();
  </script>
  <?php require APP_PATH . '/views/partials/head.php'; ?>
</head>
<body class="fe-auth fe-admin-body min-h-screen font-sans antialiased">
  <div class="fe-auth-shell">
    <aside class="fe-auth-aside">
      <div class="p-8 lg:p-12">
        <a href="<?= e(url()) ?>" class="inline-flex items-center gap-3 group">
          <span class="fe-sidebar-brand-mark"><?= e($initial) ?></span>
          <span class="wordmark text-xl text-white group-hover:text-[#93C5FD] transition-colors">
            <?= e($appName) ?>
          </span>
        </a>
      </div>

      <div class="p-8 lg:p-12 space-y-4">
        <p class="fe-auth-kicker">Coffee, Kitchen &amp; Milk Bar</p>
        <h2 class="font-ui font-bold text-3xl lg:text-4xl leading-tight text-white tracking-tight">
          Diracik Segar.<br><span class="text-[#93C5FD]">Nikmati Momen.</span><br>Tanpa Antre.
        </h2>
        <p class="max-w-sm text-sm leading-relaxed text-[#AEAEA8]">
          Kelola antrean pesanan, transaksi POS, katalog menu, dan laporan pendapatan harian kafe dalam satu konsol terpadu.
        </p>
      </div>

      <div class="p-8 lg:p-12 text-[11px] font-mono tracking-wider text-[#70706A] uppercase">
        &copy; <?= date('Y') ?> &mdash; <?= e($appName) ?>
      </div>
    </aside>

    <main class="fe-auth-main relative">
      <div class="fixed top-4 right-4 z-40 flex items-center gap-2">
        <?= View::partial('lang-switcher', ['variant' => 'dark']) ?>
        <button
          type="button"
          id="btn-admin-theme-toggle"
          class="btn-admin-theme-toggle fe-admin-icon-btn h-9 w-9"
          title="Beralih ke Mode Terang"
          aria-label="Ganti tema tampilan"
          aria-pressed="false"
        >
          <span class="icon-sun"><?= icon('sun', 'h-4 w-4') ?></span>
          <span class="icon-moon"><?= icon('moon', 'h-4 w-4') ?></span>
        </button>
      </div>

      <div class="fe-auth-card">
        <?= $content ?? '' ?>
      </div>

      <p class="mt-8 text-center text-[10.5px] font-mono uppercase tracking-[0.18em] text-[#70706A]">
        &copy; <?= date('Y') ?> <?= e($appName) ?> &mdash; Staff Portal
      </p>
    </main>
  </div>

  <?php require APP_PATH . '/views/partials/modal.php'; ?>
  <?php require APP_PATH . '/views/partials/toast.php'; ?>
  <?= View::partial('scripts-core', ['scripts' => $scripts ?? [], 'includeCart' => false]) ?>
</body>
</html>
