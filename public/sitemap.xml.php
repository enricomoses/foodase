<?php
declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';

use App\Services\MenuService;

header('Content-Type: application/xml; charset=UTF-8');

$urls = [
    [
        'loc'        => full_url(),
        'changefreq' => 'daily',
        'priority'   => '1.0',
        'lastmod'    => date('Y-m-d'),
    ],
    [
        'loc'        => full_url('menu'),
        'changefreq' => 'daily',
        'priority'   => '0.9',
        'lastmod'    => date('Y-m-d'),
    ],
];

try {
    $result = MenuService::list([
        'available' => 1,
        'page'      => 1,
        'per_page'  => 1000,
    ], false);

    foreach ($result['data'] as $menu) {
        $slug = trim((string) ($menu['slug'] ?? ''));
        if ($slug === '') {
            continue;
        }

        $updatedAt = (string) ($menu['updated_at'] ?? $menu['created_at'] ?? '');
        $lastmod   = $updatedAt !== '' ? date('Y-m-d', strtotime($updatedAt)) : date('Y-m-d');

        $urls[] = [
            'loc'        => full_url(menu_url($slug)),
            'changefreq' => 'weekly',
            'priority'   => '0.8',
            'lastmod'    => $lastmod,
        ];
    }
} catch (\Throwable $e) {
    log_error($e);
}

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach ($urls as $item) {
    echo "  <url>\n";
    echo '    <loc>' . htmlspecialchars($item['loc'], ENT_XML1 | ENT_QUOTES, 'UTF-8') . "</loc>\n";
    echo '    <lastmod>' . htmlspecialchars($item['lastmod'], ENT_XML1 | ENT_QUOTES, 'UTF-8') . "</lastmod>\n";
    echo '    <changefreq>' . htmlspecialchars($item['changefreq'], ENT_XML1 | ENT_QUOTES, 'UTF-8') . "</changefreq>\n";
    echo '    <priority>' . htmlspecialchars($item['priority'], ENT_XML1 | ENT_QUOTES, 'UTF-8') . "</priority>\n";
    echo "  </url>\n";
}
echo "</urlset>\n";
