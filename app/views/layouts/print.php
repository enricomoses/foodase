<?php
declare(strict_types=1);

use App\Core\Seo;

if (!headers_sent()) {
    header('X-Robots-Tag: noindex, nofollow', true);
}

$pageTitle   = Seo::formatTitle(isset($title) ? (string) $title : 'Cetak Struk');
$cssFile     = PUBLIC_PATH . '/assets/css/receipt.css';
$cssVer      = is_file($cssFile) ? (string) filemtime($cssFile) : '1';
$faviconFile = PUBLIC_PATH . '/favicon.ico';
$faviconVer  = is_file($faviconFile) ? (string) filemtime($faviconFile) : '1';
?>
<!DOCTYPE html>
<html lang="<?= e(current_lang()) ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow">
  <title><?= e($pageTitle) ?></title>
  <link rel="icon" href="<?= e(url('favicon.ico')) ?>?v=<?= e($faviconVer) ?>" type="image/x-icon" sizes="any">
  <link rel="stylesheet" href="<?= e(asset('css/receipt.css')) ?>?v=<?= e($cssVer) ?>">
</head>
<body>
  <?= $content ?? '' ?>
  <script src="<?= e(asset('js/pages/receipt.js')) ?>"></script>
</body>
</html>
