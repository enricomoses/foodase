<?php
declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';

use App\Core\Request;
use App\Core\View;

$initialQuery    = trim((string) Request::get('q', ''));
$initialCategory = trim((string) Request::get('category', ''));

echo View::render('customer/menu', [
    'title'           => __('nav_menu'),
    'metaDescription' => __('menu_page_subtitle'),
    'canonicalUrl'    => url('menu'),
    'initialQuery'    => $initialQuery,
    'initialCategory' => $initialCategory,
    'styles'          => ['css/pages/menu.css'],
    'scripts'         => ['js/pages/menu.js'],
], 'public');
