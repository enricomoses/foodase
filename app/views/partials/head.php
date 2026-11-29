<?php
declare(strict_types=1);

use App\Core\Config;
use App\Core\I18n;
use App\Core\Seo;

$seo = Seo::resolve([
    'title'           => $title ?? null,
    'metaDescription' => $metaDescription ?? null,
    'metaRobots'      => $metaRobots ?? null,
    'canonicalUrl'    => $canonicalUrl ?? null,
    'ogType'          => $ogType ?? null,
    'metaImage'       => $metaImage ?? null,
    'jsonLd'          => $jsonLd ?? null,
]);

if (!$seo['isIndexable'] && !headers_sent()) {
    header('X-Robots-Tag: noindex, nofollow', true);
}

$appName   = $seo['siteName'];
$pageTitle = e($seo['title']);

/**
 * Modular CSS Loader (ITCSS Order: base -> components -> layouts -> pages).
 * Menggunakan parallel <link> tags (bukan @import) agar tidak membuat waterfall request.
 */
$coreStyles = [
    'css/base/tokens.css',
    'css/base/reset.css',
    'css/base/tailwind-bridge.css',
    'css/components/feedback.css',
];
$resolvedLayoutStyles = is_array($layoutStyles ?? null) ? $layoutStyles : [];
$resolvedPageStyles   = is_array($styles ?? null) ? $styles : [];
$stylesheets = array_values(array_unique(array_filter(
    array_merge($coreStyles, $resolvedLayoutStyles, $resolvedPageStyles),
    static fn ($item): bool => is_string($item) && $item !== ''
)));
$i18nPayload = json_encode([
    'lang'         => current_lang(),
    'translations' => I18n::all(),
], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
$faviconPath = PUBLIC_PATH . '/favicon.ico';
$faviconVer  = is_file($faviconPath) ? (string) filemtime($faviconPath) : '1';
?>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
<meta name="csrf-token" content="<?= e(csrf_token()) ?>">
<meta name="app-base-url" content="<?= e(rtrim(url(), '/')) ?>">
<base href="<?= e(rtrim(url(), '/')) ?>/">
<title><?= $pageTitle ?></title>
<link rel="icon" href="<?= e(url('favicon.ico')) ?>?v=<?= e($faviconVer) ?>" type="image/x-icon" sizes="any">
<link rel="shortcut icon" href="<?= e(url('favicon.ico')) ?>?v=<?= e($faviconVer) ?>" type="image/x-icon">
<meta name="theme-color" content="#131311">
<meta name="robots" content="<?= e($seo['robots']) ?>">
<meta name="description" content="<?= e($seo['description']) ?>">
<?php if ($seo['canonical'] !== ''): ?>
<link rel="canonical" href="<?= e($seo['canonical']) ?>">
<?php endif; ?>
<?php if ($seo['isIndexable']): ?>
<meta property="og:type" content="<?= e($seo['ogType']) ?>">
<meta property="og:site_name" content="<?= e($seo['siteName']) ?>">
<meta property="og:title" content="<?= e($seo['title']) ?>">
<meta property="og:description" content="<?= e($seo['description']) ?>">
<meta property="og:locale" content="<?= e($seo['ogLocale']) ?>">
<?php if ($seo['canonical'] !== ''): ?>
<meta property="og:url" content="<?= e($seo['canonical']) ?>">
<?php endif; ?>
<?php if ($seo['ogImage'] !== ''): ?>
<meta property="og:image" content="<?= e($seo['ogImage']) ?>">
<?php endif; ?>
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="<?= e($seo['title']) ?>">
<meta name="twitter:description" content="<?= e($seo['description']) ?>">
<?php if ($seo['ogImage'] !== ''): ?>
<meta name="twitter:image" content="<?= e($seo['ogImage']) ?>">
<?php endif; ?>
<?php endif; ?>
<?php foreach ($seo['jsonLd'] as $schema):
    $schemaJson = json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    if ($schemaJson !== false):
?>
<script type="application/ld+json"><?= $schemaJson ?></script>
<?php endif; endforeach; ?>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,400;0,9..40,500;0,9..40,600;0,9..40,700;1,9..40,400&family=Inter+Tight:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@500;600;700&display=swap" rel="stylesheet">
<?php if (!empty($preloadImages) && is_array($preloadImages)): ?>
<?php foreach ($preloadImages as $img):
    $href = is_array($img) ? (string) ($img['href'] ?? '') : (string) $img;
    $type = is_array($img) ? (string) ($img['type'] ?? '') : '';
    if ($href === '') continue;
?>
<link rel="preload" as="image" href="<?= e($href) ?>"<?= $type !== '' ? ' type="' . e($type) . '"' : '' ?> fetchpriority="high">
<?php endforeach; ?>
<?php endif; ?>

<script id="app-i18n" type="application/json"><?= $i18nPayload ?></script>

<script>
  (function () {
    try {
      var stored = localStorage.getItem('foodease_theme');
      if (stored === 'dark') {
        document.documentElement.classList.add('dark');
      } else {
        document.documentElement.classList.remove('dark');
      }
    } catch (e) {
      document.documentElement.classList.remove('dark');
    }
  })();
</script>

<script>
  tailwind = { config: {
    darkMode: 'class',
    theme: {
      extend: {
        colors: {
          azure: {
            50: '#ECEEFE',
            100: '#CDD2FC',
            200: '#9AA3F8',
            300: '#5B68F3',
            DEFAULT: '#000EE9',
            500: '#000EE9',
            600: '#0009B8',
            700: '#00078A',
          },
          ember: {
            50: '#FFECEC',
            300: '#FF5C5C',
            DEFAULT: '#FF0000',
            500: '#FF0000',
            700: '#990000',
          },
          n: {
            0: '#FFFFFF',
            25: '#FBFBFA',
            50: '#F5F5F3',
            100: '#EAEAE6',
            200: '#D9D9D3',
            300: '#BCBCB6',
            400: '#93938D',
            500: '#6E6E68',
            600: '#4C4C47',
            700: '#343430',
            800: '#20201D',
            900: '#131311',
          },
          ink: '#131311',
          surface: '#F5F5F3',
          line: '#EAEAE6',
          subtle: '#6E6E68',
          accent: { DEFAULT: '#06C167', dark: '#048848', light: '#E6F8EF' },
          danger: { DEFAULT: '#E11900', light: '#FDECEA' },
        },
        fontFamily: {
          sans: ['"DM Sans"', 'system-ui', '-apple-system', 'sans-serif'],
          ui: ['"Inter Tight"', 'system-ui', '-apple-system', 'sans-serif'],
          mono: ['"JetBrains Mono"', 'ui-monospace', 'monospace'],
        },
      },
    },
  }};
</script>

<script src="https://cdn.tailwindcss.com"></script>
<?php foreach ($stylesheets as $sheet):
    $sheetPath = PUBLIC_PATH . '/assets/' . ltrim($sheet, '/');
    $sheetVer  = is_file($sheetPath) ? (string) filemtime($sheetPath) : '1';
?>
<link rel="stylesheet" href="<?= e(asset($sheet)) ?>?v=<?= e($sheetVer) ?>">
<?php endforeach; ?>
