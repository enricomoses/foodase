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

echo View::render('customer/home', [
    'title'           => __('nav_home'),
    'metaDescription' => __('lp_desc'),
    'canonicalUrl'    => url(),
    'immersive'       => true,
    'signatureItems'  => $signatureItems,
    'styles'          => ['css/pages/home.css'],
    'scripts'         => ['js/pages/home.js'],
], 'public');
