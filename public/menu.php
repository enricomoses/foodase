<?php
declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';

use App\Core\Request;
use App\Core\View;

$initialQuery    = trim((string) Request::get('q', ''));
$initialCategory = trim((string) Request::get('category', ''));

$menuPageUrl = full_url('menu');

echo View::render('customer/menu', [
    'title'           => __('nav_menu'),
    'metaDescription' => __('menu_page_subtitle'),
    'canonicalUrl'    => $menuPageUrl,
    'jsonLd'          => [
        [
            '@context'    => 'https://schema.org',
            '@type'       => 'CollectionPage',
            'name'        => __('nav_menu'),
            'description' => __('menu_page_subtitle'),
            'url'         => $menuPageUrl,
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
                    'item'     => $menuPageUrl,
                ],
            ],
        ],
    ],
    'initialQuery'    => $initialQuery,
    'initialCategory' => $initialCategory,
    'styles'          => ['css/pages/menu.css'],
    'scripts'         => ['js/pages/menu.js'],
], 'public');
