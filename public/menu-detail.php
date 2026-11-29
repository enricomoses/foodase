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
        'title' => __('menu_not_found_title'),
        'slug'  => $slug,
    ], 'public');
    exit;
}

$description = trim((string) ($menu['description'] ?? ''));
$metaDesc    = $description !== ''
    ? mb_substr($description, 0, 155)
    : __('menu_page_subtitle');

echo View::render('customer/menu-detail', [
    'title'           => (string) $menu['name'],
    'metaDescription' => $metaDesc,
    'canonicalUrl'    => menu_url((string) $menu['slug']),
    'menu'            => $menu,
    'relatedMenus'    => $relatedMenus,
    'styles'          => ['css/pages/menu.css'],
    'scripts'         => ['js/pages/menu-detail.js'],
], 'public');
