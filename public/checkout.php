<?php
declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';

use App\Core\Config;
use App\Core\View;

$maxTable   = (int) Config::get('order.max_table', 30);
$serviceFee = (int) Config::get('order.service_fee', 5000);
$taxRate    = (float) Config::get('order.tax_rate', 0.10);

echo View::render('customer/checkout', [
    'title'       => 'Checkout',
    'max_table'   => $maxTable,
    'service_fee' => $serviceFee,
    'tax_rate'    => $taxRate,
    'styles'      => ['css/pages/checkout.css', 'css/components/dropdown.css'],
    'scripts'     => ['js/pages/checkout.js?v=14'],
], 'public');
