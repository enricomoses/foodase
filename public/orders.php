<?php
declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';

use App\Core\View;

echo View::render('customer/history', [
    'title'   => 'Riwayat Pesanan',
    'styles'  => ['css/pages/orders.css'],
    'scripts' => ['js/pages/history.js?v=8'],
], 'public');
