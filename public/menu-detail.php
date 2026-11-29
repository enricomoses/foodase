<?php
declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';

use App\Core\Exceptions\NotFoundException;
use App\Core\Request;
use App\Core\View;
use App\Services\MenuService;

$slug = trim((string) Request::get('slug', ''));

try {
    $menu         = MenuService::detailBySlug($slug, true);
    $relatedMenus = MenuService::related((int) $menu['category_id'], (int) $menu['id'], 4);
} catch (NotFoundException $e) {
    http_response_code(404);
    echo View::render('customer/menu-not-found', [
        'title'      => __('menu_not_found_title'),
        'metaRobots' => 'noindex, nofollow',
        'slug'       => $slug,
    ], 'public');
    exit;
}

$menuName     = (string) $menu['name'];
$categoryName = (string) ($menu['category_name'] ?? '');
$menuPrice    = (int) ($menu['price'] ?? 0);
$isAvailable  = !empty($menu['is_available']);
$canonicalUrl = full_url(menu_url((string) $menu['slug']));
$menuImage    = !empty($menu['image_url'])
    ? full_url((string) $menu['image_url'])
    : full_url(asset('img/placeholder-menu.svg'));

$description = trim((string) ($menu['description'] ?? ''));
$metaDesc    = $description !== ''
    ? $description
    : sprintf(
        'Pesan %s%s hanya %s di %s.',
        $menuName,
        $categoryName !== '' ? ' (' . $categoryName . ')' : '',
        rupiah($menuPrice),
        (string) \App\Core\Config::get('app.name', 'Foodase')
    );

echo View::render('customer/menu-detail', [
    'title'           => $menuName,
    'metaDescription' => $metaDesc,
    'canonicalUrl'    => $canonicalUrl,
    'ogType'          => 'product',
    'metaImage'       => $menuImage,
    'jsonLd'          => [
        [
            '@context'    => 'https://schema.org',
            '@type'       => 'MenuItem',
            'name'        => $menuName,
            'description' => $metaDesc,
            'image'       => $menuImage,
            'url'         => $canonicalUrl,
            'offers'      => [
                '@type'         => 'Offer',
                'priceCurrency' => 'IDR',
                'price'         => $menuPrice,
                'availability'  => $isAvailable
                    ? 'https://schema.org/InStock'
                    : 'https://schema.org/OutOfStock',
                'url'           => $canonicalUrl,
            ],
        ],
        [
            '@context'        => 'https://schema.org',
            '@type'           => 'BreadcrumbList',
            'itemListElement' => [
                [
                    '@type'    => 'ListItem',
                    'position' => 1,
                    'name'     => (string) \App\Core\Config::get('app.name', 'Foodase'),
                    'item'     => full_url(),
                ],
                [
                    '@type'    => 'ListItem',
                    'position' => 2,
                    'name'     => __('nav_menu'),
                    'item'     => full_url('menu'),
                ],
                [
                    '@type'    => 'ListItem',
                    'position' => 3,
                    'name'     => $menuName,
                    'item'     => $canonicalUrl,
                ],
            ],
        ],
    ],
    'menu'            => $menu,
    'relatedMenus'    => $relatedMenus,
    'styles'          => ['css/pages/menu.css'],
    'scripts'         => ['js/pages/menu-detail.js'],
], 'public');
