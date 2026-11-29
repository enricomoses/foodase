<?php
declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';

use App\Core\View;

echo View::render('customer/cart', [
    'title'   => 'Keranjang',
    'styles'  => ['css/pages/cart.css'],
    'scripts' => ['js/pages/cart.js?v=12'],
], 'public');
