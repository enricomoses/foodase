<?php
declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';

use App\Core\View;
use App\Services\MenuService;

$signatureTemplates = [
    ['rank' => '#1', 'name' => 'Es Kopi Susu Premium', 'cat' => 'KOPI SUSU',    'price' => 24000, 'red' => false],
    ['rank' => '#2', 'name' => 'Es Kopi Susu Regular', 'cat' => 'KOPI SUSU',    'price' => 22000, 'red' => true],
    ['rank' => '#3', 'name' => 'New Matcha Latte',     'cat' => 'MILK SERIES',  'price' => 25000, 'red' => false],
    ['rank' => '#4', 'name' => 'Iced Chocolate',       'cat' => 'MILK SERIES',  'price' => 25000, 'red' => false],
    ['rank' => '#5', 'name' => 'Magic Cheese Cream',   'cat' => 'MAGIC CREAM',  'price' => 27000, 'red' => true],
    ['rank' => '#6', 'name' => 'Smooth Pistachio',     'cat' => 'SMOOTH SERIES','price' => 29000, 'red' => false],
    ['rank' => '#7', 'name' => 'Dimsum Mentai',        'cat' => 'DIMSUM',       'price' => 25000, 'red' => true],
    ['rank' => '#8', 'name' => 'Brownies Fudgy',       'cat' => 'BAKERY',       'price' => 10000, 'red' => false],
];

$dbMap = [];
try {
    $dbMap = MenuService::findByNames(array_column($signatureTemplates, 'name'));
} catch (\Throwable $e) {
    log_error($e);
}

$placeholderImg = asset('img/placeholder-menu.svg');
$signatureItems = [];

foreach ($signatureTemplates as $tpl) {
    $row = $dbMap[$tpl['name']] ?? null;
    $signatureItems[] = [
        'rank'  => $tpl['rank'],
        'cat'   => $row ? strtoupper((string) ($row['category_name'] ?? $tpl['cat'])) : $tpl['cat'],
        'name'  => $row ? (string) $row['name'] : $tpl['name'],
        'price' => $row ? (int) $row['price'] : $tpl['price'],
        'image' => ($row && !empty($row['image_url'])) ? (string) $row['image_url'] : $placeholderImg,
        'href'  => ($row && !empty($row['slug']))
            ? menu_url((string) $row['slug'])
            : url('menu?q=' . rawurlencode($tpl['name'])),
        'red'   => $tpl['red'],
    ];
}

$siteName  = (string) \App\Core\Config::get('app.name', 'Foodase');
$homeUrl   = full_url();
$homeImage = !empty($signatureItems[0]['image'])
    ? full_url((string) $signatureItems[0]['image'])
    : full_url(asset('img/placeholder-menu.svg'));

$heroWebpPath = PUBLIC_PATH . '/assets/img/hero/panel-1.webp';
$heroJpgPath  = PUBLIC_PATH . '/assets/img/hero/panel-1.jpg';
$preloadImages = [];
if (is_file($heroWebpPath)) {
    $preloadImages[] = [
        'href' => asset('img/hero/panel-1.webp') . '?v=' . filemtime($heroWebpPath),
        'type' => 'image/webp',
    ];
} elseif (is_file($heroJpgPath)) {
    $preloadImages[] = [
        'href' => asset('img/hero/panel-1.jpg') . '?v=' . filemtime($heroJpgPath),
        'type' => 'image/jpeg',
    ];
}

echo View::render('customer/home', [
    'title'           => '',
    'metaDescription' => __('lp_desc'),
    'canonicalUrl'    => $homeUrl,
    'metaImage'       => $homeImage,
    'preloadImages'   => $preloadImages,
    'jsonLd'          => [
        [
            '@context' => 'https://schema.org',
            '@type'    => 'WebSite',
            'name'     => $siteName,
            'url'      => $homeUrl,
            'potentialAction' => [
                '@type'       => 'SearchAction',
                'target'      => full_url('menu') . '?q={search_term_string}',
                'query-input' => 'required name=search_term_string',
            ],
        ],
        [
            '@context'    => 'https://schema.org',
            '@type'       => 'CafeOrCoffeeShop',
            'name'        => $siteName,
            'url'         => $homeUrl,
            'description' => __('lp_desc'),
            'image'       => $homeImage,
            'hasMenu'     => full_url('menu'),
            'servesCuisine' => ['Coffee', 'Beverages', 'Bakery', 'Snacks'],
        ],
    ],
    'immersive'       => true,
    'signatureItems'  => $signatureItems,
    'styles'          => ['css/pages/home.css'],
    'scripts'         => ['js/pages/home.js'],
], 'public');
