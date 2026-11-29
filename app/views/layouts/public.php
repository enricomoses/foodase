<?php
declare(strict_types=1);

use App\Core\Config;
use App\Core\View;

$appName      = (string) Config::get('app.name', 'FooDase');
$layoutStyles = ['css/layouts/public.css'];
?>
<!DOCTYPE html>
<html lang="<?= e(current_lang()) ?>">
<head>
  <?php require APP_PATH . '/views/partials/head.php'; ?>
</head>
<body class="<?= !empty($immersive) ? 'page-immersive' : 'bg-white' ?> text-ink min-h-screen flex flex-col font-sans antialiased">
  <?php if (empty($immersive)): ?>
    <?php require APP_PATH . '/views/partials/navbar.php'; ?>
  <?php endif; ?>

  <main class="<?= !empty($immersive) ? 'p-0 w-full' : 'pt-24 sm:pt-28 pb-12 sm:pb-16 mx-auto w-full px-4 sm:px-8 lg:px-12 xl:px-16 2xl:px-20' ?> flex-1">
    <?= $content ?? '' ?>
  </main>

  <?php require APP_PATH . '/views/partials/footer.php'; ?>

  <?php require APP_PATH . '/views/partials/modal.php'; ?>
  <?php require APP_PATH . '/views/partials/toast.php'; ?>
  <?= View::partial('scripts-core', ['scripts' => $scripts ?? [], 'includeCart' => true]) ?>
</body>
</html>
